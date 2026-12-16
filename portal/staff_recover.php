<?php
declare(strict_types=1);
// @public
require_once __DIR__ . '/lib/account_views.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/staff_recovery.php';
require_once __DIR__ . '/lib/staff_credential_authority.php';

header('Cache-Control: no-store');
$method = $_SERVER['REQUEST_METHOD'] ?? '';
if ($method === 'GET') {
    account_v2_entry(($_GET['step'] ?? '') === 'code' ? 'recover-code' : 'recover', 'staff_recovery');
}
header('Content-Type: application/json; charset=utf-8');
if ($method !== 'POST') {
    header('Allow: GET, POST');
    account_response(['message' => 'Method unavailable.'], 405);
}
if (!account_csrf_valid('recover-staff', $_POST['csrf'] ?? null)) {
    account_response(['message' => 'Refresh the form and try again.'], 403);
}
if (!account_route_enabled('staff_recovery')) {
    account_response(['message' => 'Recovery is unavailable.'], 404);
}
$isRequest = ($_POST['action'] ?? null) === 'request';
$neutral = ['message' => 'If the account is eligible, a recovery code will be sent.', 'redirectUrl' => 'staff_recover.php?step=code'];
try {
    $db = db();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if ($isRequest) {
        $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
        if (recovery_budget($db, 'request-ip:' . $ip, 10) && strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL)
            && recovery_budget($db, 'request-email:' . $email, 3)) {
            request_staff_recovery($db, $email);
        }
        account_response($neutral);
    }
    $errors = account_password_errors();
    if ($errors !== []) {
        account_response(['status' => 'error', 'message' => 'Check the highlighted fields.', 'errors' => $errors], 422);
    }
    $code = $_POST['code'] ?? null;
    if (!recovery_budget($db, 'redeem-ip:' . $ip, 10) || !is_string($code) || !preg_match('/\A[a-f0-9]{64}\z/', $code)) {
        throw new SchoolScopeDenied();
    }
    if (!staff_redeem_authorized_code($db, $code, $_POST['password'], 'assisted_recovery')) {
        redeem_staff_recovery($db, $code, $_POST['password']);
    }
    account_response(['message' => 'Password updated.', 'redirectUrl' => 'index.php']);
} catch (SchoolScopeDenied) {
    account_response(['message' => 'Recovery could not be completed. Check your code or contact your school.'], 400);
} catch (Throwable) {
    error_log('[staff recovery] Request could not be completed.');
    if ($isRequest) {
        account_response($neutral);
    }
    account_response(['message' => 'Account recovery is temporarily unavailable.'], 503);
}
