<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__.'/../tests/cli/fixtures/dev_database_lock.php';
require_once __DIR__.'/../portal/lib/db.php';
require_once __DIR__.'/../portal/lib/reviewed_intake.php';

try {
    if (app_env()!=='local' || config('db.name')!==DEV_DATABASE_NAME
        || !in_array(config('db.host'),['localhost','127.0.0.1','::1'],true)
        || config('notify.driver')!=='log' || config('notify.live_enabled')!==false) {
        throw new RuntimeException('Synthetic local database required.');
    }
    $db = db();
    if ($db->query('SELECT DATABASE()')->fetchColumn()!==DEV_DATABASE_NAME
        || $db->query("SELECT EXISTS(SELECT 1 FROM usertable WHERE email NOT LIKE '%@example.test')")->fetchColumn()) {
        throw new RuntimeException('Synthetic data verification failed.');
    }
    $json = stream_get_contents(STDIN,65537);
    $manifest = is_string($json) && strlen($json)<=65536 ? json_decode($json,true,32,JSON_THROW_ON_ERROR) : null;
    if (!is_array($manifest) || !is_array($manifest['record']??null)) {
        throw new InvalidArgumentException('Provide one reviewed manifest on standard input.');
    }
    $reviewer = intake_id($manifest,'reviewer_id');
    $id = match ($manifest['kind']??null) {
        'session' => intake_verified_session($db,$reviewer,$manifest['record']),
        'report' => intake_verified_report($db,$reviewer,$manifest['record']),
        'period' => intake_reviewed_period($db,$reviewer,$manifest['record']),
        default => throw new InvalidArgumentException('Unsupported intake kind.'),
    };
    echo json_encode(['kind'=>$manifest['kind'],'id'=>$id],JSON_THROW_ON_ERROR).PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR,'Intake rejected ('.get_class($error).').'.PHP_EOL);
    exit(1);
}
