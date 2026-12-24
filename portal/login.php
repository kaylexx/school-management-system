<?php
declare(strict_types=1);

require_once __DIR__ . '/lib/account_flow.php';
require_once __DIR__ . '/lib/db.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['response' => 'Method not allowed.']);
    exit;
}
try {
    if (!account_csrf_valid('sign-in', $_POST['csrf'] ?? null)) {
        http_response_code(403);
        echo json_encode(['response' => 'Refresh the form and try again.']);
        exit;
    }
    $email = $_POST['username'] ?? null;
    $password = $_POST['password'] ?? null;
    $identity = is_string($email) && trim($email) !== '' && is_string($password) && $password !== ''
        ? auth_sign_in(db(), trim($email), $password) : null;
    if ($identity === null) {
        http_response_code(401);
        echo json_encode(['response' => 'Email or password is incorrect.', 'detail' => 'Check both and try again.']);
        exit;
    }
    $destination = account_landing($identity, db());
    if (($_POST['return_to'] ?? null) === 'principal-analytics'
        && $destination === 'v2/principal/index.php'
        && is_file(__DIR__ . '/v2/principal/analytics.php')) {
        $destination = 'v2/principal/analytics.php';
    }
    echo json_encode(['userID' => $identity['userID'], 'action' => $destination, 'response' => 'Login Successful']);
} catch (Throwable $error) {
    error_log('[auth] Sign-in service failure (' . get_class($error) . ')');
    http_response_code(503);
    echo json_encode(['response' => 'The service is temporarily unavailable. Please try again later.']);
}
