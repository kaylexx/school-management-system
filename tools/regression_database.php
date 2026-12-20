<?php
declare(strict_types=1);

/**
 * Explicit CLI bootstrap for isolation. Example:
 * php -d auto_prepend_file=tools/regression_database.php database/migrate.php status
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__.'/../portal/lib/config.php';
$regressionName = 'baltimoreschool_regression';
$local = app_config();
if (!app_config_present() || app_env() !== 'local'
    || ($local['db']['name'] ?? null) !== 'baltimoreschool_dev'
    || !in_array($local['db']['host'] ?? null,['localhost','127.0.0.1','::1'],true)
    || config('notify.driver') !== 'log' || config('notify.live_enabled') !== false) {
    fwrite(STDERR,"The regression bootstrap requires the loopback synthetic development configuration.\n");
    exit(1);
}
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $command = $argv[1] ?? '';
    if (!in_array($command,['create','identity'],true)) {
        fwrite(STDERR,"Use: php tools/regression_database.php create|identity\n");
        exit(1);
    }
    try {
        $server = new PDO(sprintf('mysql:host=%s;port=%d;charset=utf8mb4',$local['db']['host'],$local['db']['port']),
            $local['db']['user'],$local['db']['pass'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        if ($command === 'identity') {
            echo $server->query('SELECT CURRENT_USER()')->fetchColumn().PHP_EOL;
            exit;
        }
        $server->exec('CREATE DATABASE IF NOT EXISTS baltimoreschool_regression CHARACTER SET utf8mb4');
        echo "Synthetic regression schema available.\n";
    } catch (PDOException $failure) {
        $driver = (int)($failure->errorInfo[1] ?? 0);
        fwrite(STDERR,"Unable to create the isolated synthetic regression schema (MariaDB error $driver).\n");
        exit(1);
    }
    exit;
}
$lock = __DIR__.'/../storage/dev/regression-fixtures.lock';
putenv('BS2_DEV_FIXTURE_LOCK='.$lock);
$local['db']['name'] = $regressionName;
$local['documents']['storage'] = __DIR__.'/../storage/dev/regression-documents';
app_config_override_for_tests($local);
define('DEV_DATABASE_NAME',$regressionName);
