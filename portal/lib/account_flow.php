<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/config.php';

const ACCOUNT_PARENT_RELATIONSHIPS = ['Parent' => 'Parent', 'Guardian' => 'Guardian', 'Other' => 'Other'];
const ACCOUNT_CSRF_ACTIONS = ['sign-in', 'sign-out', 'register', 'verify-email', 'resend-email', 'activate-staff', 'recover-staff', 'academic-subject', 'academic-setup', 'admin-own-password', 'admin-account-status', 'admin-staff-invite', 'admin-contact-edit', 'teacher-invitation-request', 'district-documents', 'family-account', 'admin-reference-reconcile', 'admin-assisted-recovery'];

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
function account_landing(array $identity, ?PDO $db = null): string
{
    $role = $identity['categoryID'] ?? null;
    $scopedStaff = ($identity['scoped_staff_only'] ?? false) === true;
    $portal = match ($role) {
        ROLE_PRINCIPAL => 'principal',
        ROLE_TEACHER => 'teacher',
        default => null,
    };
    $id = auth_positive_id($identity['userID'] ?? null);
    if ($portal !== null && $db !== null && $id !== null && app_env()==='local'
        && config('portal.' . $portal . '_landing',false) === true
        && is_file(__DIR__ . '/../v2/' . $portal . '/index.php')) {
        require_once __DIR__ . '/school_authority.php';
        try {
            $verified = $role === ROLE_PRINCIPAL
                ? school_current_period($db,'principal',$id) !== null
                : (bool)school_query($db,"SELECT 1 FROM verified_class_session v
                    JOIN organization_school_scope s ON s.scope_id=v.scope_id AND s.current_school_id=s.school_id
                    JOIN usertable u ON u.userID=v.teacher_id AND u.categoryID=3 AND u.email_verified=1 AND u.account_disabled=0
                    WHERE v.teacher_id=? AND v.revoked_at IS NULL AND v.reviewed_at<=UTC_TIMESTAMP(6)
                      AND s.confirmed_at<=v.reviewed_at LIMIT 1",[$id])->fetchColumn();
            if ($verified) {
                return 'v2/' . $portal . '/index.php';
            }
        } catch (Throwable) {
            error_log('[account] Portal landing authority unavailable.');
        }
    }

    if ($scopedStaff && in_array($role, [ROLE_ADMIN, ROLE_PRINCIPAL, ROLE_TEACHER], true)) {
        return 'staff_account.php';
    }
    return 'v2/account-home.php';
}

function account_mask_email(string $email): string
{
    [$local, $domain] = explode('@', $email, 2);
    return mb_substr($local, 0, 1, 'UTF-8') . '•••@' . $domain;
}

function account_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

function account_password_errors(): array
{
    $password = $_POST['password'] ?? null;
    if (!account_new_password_valid($password)) {
        return ['password' => 'Use at least 8 characters and at most 72 bytes.'];
    }
    return $password === ($_POST['confirm_password'] ?? null)
        ? [] : ['confirm_password' => 'The passwords must match.'];
}

/** Preserve institutional reference text. A reference alone never supplies authority. */
function account_student_reference(mixed $value): ?string
{
    if (!is_string($value)) {
        return null;
    }
    $value = trim($value);
    return preg_match('/\A[A-Za-z0-9][A-Za-z0-9-]{0,29}\z/', $value) === 1 ? $value : null;
}
