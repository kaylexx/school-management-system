<?php
/**
 * Legacy database include: credential-free shim (Batch 01A, B1-02, D-010).
 *
 * About 54 legacy pages include this file and expect a global PDO in $dbh. The connection
 * is now built by portal/lib/db.php from config/app.local.php (git-ignored).
 * See config/app.example.php and docs/engineering/LOCAL_ENVIRONMENT_PLAN.md.
 *
 * Do NOT put credentials in this file.
 */
require_once __DIR__ . '/../portal/lib/db.php';

$dbh = db();
