<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

const ACCOUNT_CSRF_ACTIONS = ['sign-in', 'sign-out', 'register', 'verify-email', 'resend-email', 'activate-staff', 'recover-staff'];

function account_csrf_token(string $action): string
{
    if (!in_array($action, ACCOUNT_CSRF_ACTIONS, true)) {
        throw new InvalidArgumentException('Unknown account form action.');
    }
    session_bootstrap();
    $_SESSION['account_csrf'][$action] ??= bin2hex(random_bytes(32));
    return $_SESSION['account_csrf'][$action];
}

function account_csrf_valid(string $action, mixed $token): bool
{
    if (!in_array($action, ACCOUNT_CSRF_ACTIONS, true)
        || !is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token)) {
        return false;
    }
    session_bootstrap();
    $expected = $_SESSION['account_csrf'][$action] ?? null;
    return is_string($expected) && hash_equals($expected, $token);
}

/** Apply only to newly created passwords. Existing sign-in keeps its compatibility rules. */
function account_new_password_valid(mixed $password): bool
{
    return is_string($password)
        && strlen($password) <= 72
        && !str_contains($password, "\0")
        && mb_check_encoding($password, 'UTF-8')
        && mb_strlen($password, 'UTF-8') >= 8;
}

/** Until a reviewed V2 portal is activated, show the protected account or unavailable state. */
function account_landing(array $identity): string
{
    $role = $identity['categoryID'] ?? null;
    $scopedStaff = ($identity['scoped_staff_only'] ?? false) === true;
    if ($scopedStaff && in_array($role, [ROLE_ADMIN, ROLE_PRINCIPAL, ROLE_TEACHER], true)) {
        return 'staff_account.php';
    }
    return 'v2/account-home.php';
}
