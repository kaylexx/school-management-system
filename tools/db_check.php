<?php
/**
 * Database connection check (Batch 01A). CLI only, web-denied.
 *
 * Confirms that config/app.local.php works and that the app is connected to the synthetic
 * development database. Prints ONLY the database name, server version and table count:
 * no rows, no credentials.
 *
 * Usage: C:\xampp\php\php.exe tools\db_check.php
 * Exit:  0 connected to baltimoreschool_dev · 1 not configured / refused / failed
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/portal/lib/db.php';

$pdo = db(); // exits 1 with a reason on stderr if config is missing, the DB name is refused or the connection fails

$database = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
$version  = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
$stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?');
$stmt->execute([$database]);
$tables = (int) $stmt->fetchColumn();

printf("Connected: database=%s, server=%s, environment=%s, tables=%d\n", $database, $version, app_env(), $tables);
printf("Notifications: %s\n", notify_mode_label());
exit($database === DEV_DATABASE_NAME ? 0 : 1);

function notify_mode_label(): string
{
    require_once dirname(__DIR__) . '/portal/lib/notify.php';
    return notify_is_simulated() ? 'simulated (nothing leaves this machine)' : 'LIVE';
}
