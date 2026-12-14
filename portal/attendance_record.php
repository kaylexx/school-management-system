<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/record_authority.php';
require_once __DIR__ . '/lib/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$viewer = require_role_json(ROLE_ADMIN, ROLE_PRINCIPAL, ROLE_TEACHER, ROLE_PARENT, ROLE_STUDENT);
if (!isset($_SESSION['auth_epoch'])) {
    auth_deny('session_expired', 'json');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo '{"error":"method_not_allowed"}';
    exit;
}
$record = auth_positive_id($_GET['id'] ?? null);
$id = $viewer['userID'];
$role = $viewer['categoryID'];
try {
    if (!$record) {
        throw new SchoolScopeDenied();
    }
    $db = db();
    $result = school_transaction($db, [$id], static function () use ($db,$record,$id,$role): array {
        $boundaries = [
            ROLE_ADMIN => 'p.school_id=?',
            ROLE_PRINCIPAL => 'p.school_id=?',
            ROLE_TEACHER => 'p.school_id=?',
            ROLE_STUDENT => 'p.student_id=? AND p.family_released_at<=UTC_TIMESTAMP(6)',
            ROLE_PARENT => "p.family_released_at<=UTC_TIMESTAMP(6) AND EXISTS(
              SELECT 1 FROM parent_link_requests r
              JOIN parent_relationship_verification v ON v.request_id=r.requestID AND v.decision='approved' AND v.revoked_at IS NULL
              JOIN studentparenttable l ON l.parentid=r.parentID AND l.studentID=r.studentID
              WHERE r.parentID=? AND r.studentID=p.student_id AND r.status='approved')
              AND NOT EXISTS(SELECT 1 FROM school_authority_reconciliation c
                WHERE c.open_subject_id=p.student_id AND c.authority_kind='student_placement')",
        ];
        $scope = $id;
        $scopeRef = $role === ROLE_PARENT ? 'verified-parent-pair' : 'student-self';
        if (in_array($role,[ROLE_ADMIN,ROLE_PRINCIPAL,ROLE_TEACHER],true)) {
            $scope = auth_positive_id(school_query($db, 'SELECT school_id FROM attendance_record_provenance
                WHERE attendance_id=? AND revoked_at IS NULL', [$record])->fetchColumn());
            if (!$scope) {
                throw new SchoolScopeDenied();
            }
            $scopeRef = verified_record_scope($db,$id,$role,$scope,$record);
        }
        $row = school_query($db, "SELECT a.attendanceID, a.studentID, a.date, a.period, a.status, p.school_id
            FROM attendance a JOIN attendance_record_provenance p ON p.attendance_id=a.attendanceID
            JOIN usertable viewer ON viewer.userID=? AND viewer.categoryID=? AND viewer.email_verified=1
            JOIN usertable child ON child.userID=a.studentID AND child.categoryID=5
            WHERE a.attendanceID=? AND p.revoked_at IS NULL AND p.verified_at<=UTC_TIMESTAMP(6)
            AND p.student_id=a.studentID AND p.attendance_day=a.date
            AND BINARY p.recorded_period=BINARY a.period AND p.recorded_status=a.status
            AND {$boundaries[$role]}", [$id,$role,$record,$scope])->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new SchoolScopeDenied();
        }
        school_query($db, 'INSERT INTO attendance_record_access(attendance_id,viewer_id,scope_ref,accessed_at)
            VALUES (?,?,?,UTC_TIMESTAMP(6))', [$record,$id,$scopeRef]);
        return $row;
    });
    echo json_encode(['attendance'=>$result]);
} catch (SchoolScopeDenied) {
    auth_deny('forbidden','json');
} catch (Throwable) {
    error_log('[attendance] Authorized historical read unavailable.');
    http_response_code(503);
    echo '{"error":"unavailable"}';
}
