<?php
declare(strict_types=1);
// @public
require_once __DIR__ . '/lib/account_views.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/staff_recovery.php';
require_once __DIR__ . '/lib/staff_credential_authority.php';

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
$method = $_SERVER['REQUEST_METHOD'] ?? '';
if ($method === 'GET') {
    if (account_route_enabled('staff_activation') && array_key_exists('code', $_GET)) {
        session_bootstrap();
        $code = $_GET['code'];
        unset($_SESSION['account_invitation']);
        if (is_string($code) && preg_match('/\A[a-f0-9]{64}\z/', $code)) {
            $_SESSION['account_invitation'] = ['code' => $code, 'expires' => time() + 300];
        }
        header('Location: staff_activate.php', true, 303);
        exit;
    }
    account_v2_entry('activate', 'staff_activation');
}
header('Content-Type: application/json; charset=utf-8');
if ($method !== 'POST') {
    header('Allow: GET, POST');
    account_response(['message' => 'Method unavailable.'], 405);
}
if (!account_csrf_valid('activate-staff', $_POST['csrf'] ?? null)) {
    account_response(['message' => 'Refresh the form and try again.'], 403);
}
if (!account_route_enabled('staff_activation')) {
    account_response(['message' => 'Activation is unavailable.'], 404);
}
$errors = account_password_errors();
if ($errors !== []) {
    account_response(['status' => 'error', 'message' => 'Check the highlighted fields.', 'errors' => $errors], 422);
}
$code = $_POST['code'] ?? null;
try {
    $db = db();
    if (!recovery_budget($db, 'activation-ip:' . ($_SERVER['REMOTE_ADDR'] ?? ''), 20)
        || !is_string($code) || !preg_match('/\A[a-f0-9]{64}\z/', $code)) {
        throw new SchoolScopeDenied();
    }
    if (!staff_redeem_authorized_code($db, $code, $_POST['password'], 'activate')) {
        staff_activate($db, $code, $_POST['password']);
    }
    unset($_SESSION['account_invitation']);
    account_response(['success' => true, 'message' => 'Account activated.', 'redirectUrl' => 'index.php']);
} catch (SchoolScopeDenied) {
    account_response(['error' => 'activation_unavailable', 'message' => 'The invitation could not be used.'], 400);
} catch (Throwable) {
    error_log('[staff activation] Activation unavailable.');
    account_response(['error' => 'service_unavailable', 'message' => 'Activation is temporarily unavailable.'], 503);
}
