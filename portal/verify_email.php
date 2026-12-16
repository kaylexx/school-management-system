<?php
declare(strict_types=1);
// @public
require_once __DIR__ . '/lib/account_views.php';
session_bootstrap();
$confirmed = $_SESSION['account_confirmation'] ?? null;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && is_string($confirmed) && account_view_available()) {
    unset($_SESSION['account_confirmation']);
    account_v2_entry('confirmed', null, $confirmed);
}
account_v2_entry('confirmation-failed');
