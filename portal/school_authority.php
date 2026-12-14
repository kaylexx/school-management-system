<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/staff_recovery.php';
require_once __DIR__ . '/lib/staff_credential_authority.php';
require_once __DIR__ . '/lib/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function authority_response(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body);
    exit;
}

$actor = require_role_json(ROLE_ADMIN, ROLE_PRINCIPAL, ROLE_PARENT);
if (!isset($_SESSION['auth_epoch'])) {
    auth_deny('session_expired', 'json');
}
$id = $actor['userID'];
$role = $actor['categoryID'];
$method = $_SERVER['REQUEST_METHOD'] ?? '';
try {
    if ($method === 'GET') {
        $_SESSION['school_authority_csrf'] ??= bin2hex(random_bytes(32));
        $body = ['csrf' => $_SESSION['school_authority_csrf']];
        if ($role === ROLE_PARENT) {
            $student = auth_positive_id($_GET['student'] ?? null);
            if (isset($_GET['student']) && $student === null) {
                throw new SchoolScopeDenied();
            }
            $body['children'] = school_parent_children(db(), $id, $student);
            if ($student !== null && !$body['children']) {
                throw new SchoolScopeDenied();
            }
        }
        if ($role === ROLE_PRINCIPAL) {
            $db = db();
            $body['requests'] = school_transaction($db, [$id], static function () use ($db, $id): array {
                $assignment = school_current_period($db, 'principal', $id);
                if (!$assignment) {
                    throw new SchoolScopeDenied();
                }
                return school_query($db, "SELECT r.requestID,r.status
                   FROM parent_link_requests r
                   JOIN usertable g ON g.userID=r.parentID AND g.categoryID=4 AND g.email_verified=1
                   JOIN usertable u ON u.userID=r.studentID AND u.categoryID=5
                   JOIN student_school_placement p ON p.current_subject_id=u.userID AND p.school_id=?
                       AND p.effective_from<=UTC_TIMESTAMP(6) AND (p.expires_at IS NULL OR p.expires_at>UTC_TIMESTAMP(6))
                   LEFT JOIN parent_relationship_verification v ON v.request_id=r.requestID
                   WHERE (v.request_id IS NULL AND r.status IN ('pending','approved')
                          OR v.decision='approved' AND v.revoked_at IS NULL)
                   AND NOT EXISTS(SELECT 1 FROM school_authority_reconciliation c
                       WHERE c.open_subject_id=u.userID AND c.authority_kind='student_placement')
                   ORDER BY r.requestID LIMIT 100", [$assignment['school_id']])->fetchAll(PDO::FETCH_ASSOC);
            });
        }
        authority_response(200, $body);
    }
    if ($method !== 'POST') {
        header('Allow: GET, POST');
        authority_response(405, ['error' => 'method_not_allowed']);
    }
    $csrf = $_POST['csrf'] ?? null;
    if (!is_string($csrf) || !isset($_SESSION['school_authority_csrf'])
        || !hash_equals($_SESSION['school_authority_csrf'], $csrf)) {
        throw new SchoolScopeDenied();
    }
    $action = $_POST['action'] ?? null;
    if ($action === 'issue_staff_credential' && $role === ROLE_ADMIN) {
        $authority = auth_positive_id($_POST['authority'] ?? null);
        if ($authority === null) {
            authority_response(400, ['error'=>'invalid_request']);
        }
        $db = db();
        if (!recovery_budget($db,'credential-officer:'.$id,20)) {
            authority_response(429, ['error'=>'try_again_later']);
        }
        $result = staff_issue_authorized_code($db,$id,$authority);
        authority_response($result['state'] === 'unavailable' ? 503 : 200, $result);
    }
    if ($action === 'invite_principal' && $role === ROLE_ADMIN) {
        $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
        $first = is_string($_POST['first_name'] ?? null) ? trim($_POST['first_name']) : '';
        $last = is_string($_POST['last_name'] ?? null) ? trim($_POST['last_name']) : '';
        $school = auth_positive_id($_POST['school'] ?? null);
        if (!$school || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || $first === '' || $last === '' || mb_strlen($first) > 50 || mb_strlen($last) > 50) {
            authority_response(400, ['error' => 'invalid_request']);
        }
        $db = db();
        if (!recovery_budget($db, 'invitation-issuer:' . $id, 20)) {
            authority_response(429, ['error' => 'try_again_later']);
        }
        staff_invite_principal($db, $id, $school, $email, $first, $last);
        authority_response(200, ['success' => true, 'delivery' => notify_is_simulated() ? 'simulated' : 'live']);
    }
    if ($action === 'queue_legacy_pair' && $role === ROLE_PRINCIPAL) {
        $parent = auth_positive_id($_POST['parent'] ?? null);
        $student = auth_positive_id($_POST['student'] ?? null);
        if (!$parent || !$student) {
            authority_response(400, ['error' => 'invalid_request']);
        }
        school_queue_legacy_pair(db(), $id, $parent, $student);
        authority_response(200, ['success' => true]);
    }
    $ref = $_POST['reference'] ?? null;
    if (!is_string($ref) || !preg_match('/\A[A-Za-z0-9][A-Za-z0-9._:-]{0,95}\z/', $ref)) {
        authority_response(400, ['error' => 'invalid_request']);
    }
    if ($role === ROLE_ADMIN && in_array($action, ['issue_school_grant', 'revoke_school_grant'], true)) {
        $subject = auth_positive_id($_POST['subject'] ?? null);
        $school = auth_positive_id($_POST['school'] ?? null);
        if (!$subject || !$school) {
            authority_response(400, ['error' => 'invalid_request']);
        }
        school_manage_grant(db(), $id, $subject, $school, $ref, $action === 'revoke_school_grant');
        authority_response(200, ['success' => true]);
    }
    if ($role === ROLE_PRINCIPAL && $action === 'start_transfer') {
        $student = auth_positive_id($_POST['student'] ?? null);
        $destination = auth_positive_id($_POST['destination'] ?? null);
        if (!$student || !$destination) {
            authority_response(400, ['error' => 'invalid_request']);
        }
        authority_response(200, ['transferID' => school_start_transfer(db(), $id, $student, $destination, $ref)]);
    }
    if ($role === ROLE_PRINCIPAL && $action === 'accept_transfer') {
        $transfer = auth_positive_id($_POST['transfer'] ?? null);
        if (!$transfer) {
            authority_response(400, ['error' => 'invalid_request']);
        }
        school_accept_transfer(db(), $id, $transfer, $ref);
        authority_response(200, ['success' => true]);
    }
    if (($action === 'certify_principal' && $role === ROLE_ADMIN)
        || ($action === 'certify_placement' && $role === ROLE_PRINCIPAL)) {
        $subject = auth_positive_id($_POST['subject'] ?? null);
        $school = auth_positive_id($_POST['school'] ?? null);
        if ($subject === null || $school === null) {
            authority_response(400, ['error' => 'invalid_request']);
        }
        school_certify(db(), $role === ROLE_ADMIN ? 'principal' : 'student', $id, $subject, $school, $ref);
    } elseif ($role === ROLE_PRINCIPAL && in_array($action, ['approved', 'rejected', 'revoked'], true)) {
        $request = auth_positive_id($_POST['request'] ?? null);
        $evidence = $_POST['evidence'] ?? null;
        if ($request === null || ($action !== 'revoked'
            && !in_array($evidence, ['enrollment_record', 'guardian_record', 'approved_school_procedure'], true))) {
            authority_response(400, ['error' => 'invalid_request']);
        }
        school_review(db(), $id, $request, $action, is_string($evidence) ? $evidence : '', $ref);
    } else {
        throw new SchoolScopeDenied();
    }
    authority_response(200, ['success' => true]);
} catch (SchoolScopeDenied) {
    authority_response(403, ['error' => 'forbidden']);
} catch (SchoolStateConflict) {
    authority_response(409, ['error' => 'unavailable_transition']);
} catch (Throwable) {
    error_log('[school authority] Request failed.');
    authority_response(503, ['error' => 'unavailable']);
}
