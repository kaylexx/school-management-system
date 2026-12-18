<?php
declare(strict_types=1);

/*
 * Child process of principal_portal_test.php (concurrency check, V2-05 review finding 1).
 * Applies one waiting correction request as the given principal and prints the outcome:
 * "applied" or the exception class. It runs while the parent test holds the fixture lock and
 * a lock on the lesson, so it takes no fixture lock of its own. Synthetic development database only.
 */

require_once __DIR__ . '/../../../portal/lib/db.php';
require_once __DIR__ . '/../../../portal/lib/principal_attendance.php';

if (PHP_SAPI !== 'cli' || $argc !== 4 || app_env() !== 'local' || config('db.name') !== DEV_DATABASE_NAME
    || config('notify.driver') !== 'log' || config('notify.live_enabled') !== false) {
    fwrite(STDERR, 'Synthetic local environment required.' . PHP_EOL);
    exit(1);
}
[$principal, $school, $request] = array_map('intval', array_slice($argv, 1));
$db = db();
echo 'ready' . PHP_EOL;
flush();
try {
    principal_decide_request($db, ['viewer' => ['userID' => $principal], 'school' => $school], $request, 'apply', null);
    echo 'applied' . PHP_EOL;
} catch (Throwable $error) {
    echo get_class($error) . (($error instanceof PDOException) ? ':' . ($error->errorInfo[1] ?? '') : '') . PHP_EOL;
}
