<?php
declare(strict_types=1);
// @public
require_once __DIR__ . '/lib/account_views.php';
session_bootstrap();
account_v2_entry('verify', empty($_SESSION['account_email_pending']) ? 'email_code' : null);
