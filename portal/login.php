<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/account_flow.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['response' => 'Method not allowed.']);
    exit;
}

$destinations = [
    ROLE_ADMIN => 'admin/index.php',
    ROLE_PRINCIPAL => 'principal/index.php',
    ROLE_TEACHER => 'teacher/index.php',
    ROLE_PARENT => 'parent/profile.php',
    ROLE_STUDENT => 'student/index.php',
];
$email = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

try {
    $v2 = ($_POST['account_flow'] ?? null) === 'v2';
    if ($v2 && !account_csrf_valid('sign-in', $_POST['csrf'] ?? null)) {
        http_response_code(403);
        echo json_encode(['response' => 'Refresh the form and try again.']);
        exit;
    }
    $identity = null;
    if (is_string($email) && is_string($password) && trim($email) !== '' && $password !== '') {
        @session_bootstrap();
        $identity = auth_sign_in(db(), trim($email), $password);
    }
    if ($identity === null) {
        http_response_code(401);
        echo json_encode(['response' => 'Unable to sign in with those credentials.']);
        exit;
    }

    echo json_encode([
        'userID' => $identity['userID'],
        'action' => $v2 ? account_landing($identity)
            : ($identity['scoped_staff_only'] ? 'staff_account.php' : $destinations[$identity['categoryID']]),
        'response' => 'Login Successful',
    ]);
} catch (Throwable $error) {
    error_log('[auth] Sign-in service failure (' . get_class($error) . ')');
    http_response_code(503);
    echo json_encode(['response' => 'The service is temporarily unavailable. Please try again later.']);
}
