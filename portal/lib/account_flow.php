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
    if ($db !== null && ($destination = account_unified_preview_landing($identity,$db)) !== null) {
        return $destination;
    }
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

/** The loopback preview can open the protected V2 entry points for named, verified demo identities. */
function account_unified_preview_landing(array $identity, PDO $db): ?string
{
    if (app_env() !== 'local' || config('db.name') !== 'baltimoreschool_dev'
        || config('notify.driver') !== 'log' || config('notify.live_enabled') !== false
        || !in_array($_SERVER['REMOTE_ADDR'] ?? null,['127.0.0.1','::1'],true)) {
        return null;
    }
    $role = $identity['categoryID'] ?? null;
    $port = (string) ($_SERVER['SERVER_PORT'] ?? '');
    if ($port !== '8082' && !($port === '8091' && in_array($role, [ROLE_ADMIN, ROLE_STUDENT, ROLE_PRINCIPAL], true))) {
        return null;
    }
    $id = auth_positive_id($identity['userID'] ?? null);
    $preview = [
        ROLE_ADMIN=>['qa-administrator@example.test','v2/admin/accounts.php?view=dashboard'],
        ROLE_PRINCIPAL=>['qa-principal@example.test','v2/principal/index.php'],
        ROLE_TEACHER=>['qa-preview-teacher@example.test','v2/teacher/index.php'],
        ROLE_PARENT=>['qa-parent@example.test','v2/parent/index.php'],
        ROLE_STUDENT=>['qa-student@example.test','v2/student/index.php'],
    ];
    if ($id === null || !isset($preview[$role])) {
        return null;
    }
    [$email,$path] = $preview[$role];
    require_once __DIR__.'/school_authority.php';
    try {
        if (!school_query($db,'SELECT 1 FROM usertable WHERE userID=? AND categoryID=? AND BINARY email=?
            AND email_verified=1 AND account_disabled=0',[$id,$role,$email])->fetchColumn()) {
            return null;
        }
        $authorized = match ($role) {
            ROLE_ADMIN => (bool)school_query($db,'SELECT 1 FROM active_verified_school_grant WHERE administrator_id=? LIMIT 1',[$id])->fetchColumn(),
            ROLE_PRINCIPAL => school_current_period($db,'principal',$id) !== null,
            ROLE_TEACHER => account_preview_teacher_has_school($db,$id),
            ROLE_PARENT => school_parent_children($db,$id,null) !== [],
            ROLE_STUDENT => school_current_period($db,'student',$id) !== null,
        };
        return $authorized && is_file(dirname(__DIR__).'/'.explode('?',$path,2)[0]) ? $path : null;
    } catch (Throwable) {
        error_log('[account] Unified preview landing authority unavailable.');
        return null;
    }
}

function account_preview_teacher_has_school(PDO $db, int $teacher): bool
{
    require_once __DIR__.'/teacher_portal.php';
    require_once __DIR__.'/staff_school.php';
    foreach (verified_teacher_schools($db,$teacher,date('Y-m-d')) as $school) {
        if (teacher_assigned_to($school)($db,$teacher)) {
            return true;
        }
    }
    return false;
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
