<?php
/**
 * Child process for notify_gateway_test.php, section 6.
 * Configures local mode with the ORIGINAL database name and runs the real guard used by db().
 * Expected: exit code 1 with "refusing to connect", before any connection attempt.
 * Optional argument "dev" uses the dev database name instead (expected: exit code 0).
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
require_once dirname(__DIR__, 3) . '/portal/lib/db.php';

$dbName = ($argv[1] ?? '') === 'dev' ? 'baltimoreschool_dev' : 'baltimoreschool';
app_config_override_for_tests(['app' => ['env' => 'local'], 'db' => ['name' => $dbName, 'user' => 'nobody', 'pass' => '']]);

db_guard_target();   // exits(1) when refused
exit(0);
