<?php
declare(strict_types=1);
require_once __DIR__.'/lib/record_authority.php';
require_once __DIR__.'/lib/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$viewer = require_role_json(ROLE_ADMIN,ROLE_PRINCIPAL,ROLE_PARENT,ROLE_STUDENT);
if (!isset($_SESSION['auth_epoch'])) {
    auth_deny('session_expired','json');
}
$method = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($method,['GET','POST'],true)) {
    header('Allow: GET, POST');
    http_response_code(405);
    echo '{"error":"method_not_allowed"}';
    exit;
}
$reportId = auth_positive_id($_GET['id']??null);
try {
    if ($reportId === null) {
        throw new SchoolScopeDenied();
    }
    $id = $viewer['userID'];
    $role = $viewer['categoryID'];
    $reference = $_POST['reference']??null;
    if ($method==='POST') {
        $csrf = $_POST['csrf']??null;
        if ($role!==ROLE_PRINCIPAL || !is_string($csrf) || !isset($_SESSION['academic_report_csrf'])
            || !hash_equals($_SESSION['academic_report_csrf'],$csrf)) {
            throw new SchoolScopeDenied();
        }
        if (!is_string($reference) || !preg_match('/\A[A-Za-z0-9._:-]{1,96}\z/',$reference)) {
            throw new InvalidArgumentException();
        }
    }
    $db = db();
    $result = school_transaction($db,[$id],static function () use ($db,$reportId,$id,$role,$method,$reference): array {
        $report = school_query($db,'SELECT r.report_id,r.school_id,r.student_id,r.period_ref,r.version_no,r.title,r.published_at,
                    (r.published_at<=UTC_TIMESTAMP(6)) AS released
            FROM verified_academic_report r
            JOIN usertable viewer ON viewer.userID=? AND viewer.categoryID=? AND viewer.email_verified=1
            JOIN usertable child ON child.userID=r.student_id AND child.categoryID=5
            WHERE r.report_id=? AND r.reviewed_at<=UTC_TIMESTAMP(6) AND r.withdrawn_at IS NULL FOR UPDATE',
            [$id,$role,$reportId])->fetch(PDO::FETCH_ASSOC);
        if (!$report) {
            throw new SchoolScopeDenied();
        }
        $student = (int)$report['student_id'];
        $school = (int)$report['school_id'];
        $scope = match ($role) {
            ROLE_ADMIN,ROLE_PRINCIPAL => verified_record_scope($db,$id,$role,$school),
            ROLE_PARENT => $report['released'] && school_parent_children($db,$id,$student)
                ? 'verified-parent-pair' : throw new SchoolScopeDenied(),
            ROLE_STUDENT => $report['released'] && $student===$id
                ? 'student-self' : throw new SchoolScopeDenied(),
        };
        $grades = school_query($db,'SELECT g.reviewed_label AS assessment,g.points_earned,g.percentage,g.letter_grade
            FROM verified_academic_report_grade line JOIN verified_grade_record g ON g.grade_id=line.grade_id
            JOIN student_grades source ON source.gradeID=g.grade_id AND source.studentID=g.student_id AND source.assignmentID=g.assignment_id
            WHERE line.report_id=? AND g.school_id=? AND g.student_id=? AND g.withdrawn_at IS NULL
            AND g.published_at<=UTC_TIMESTAMP(6) AND BINARY g.publication_ref=BINARY line.grade_publication_ref
            AND source.gradedDate=g.graded_day AND (source.pointsEarned <=> g.points_earned)
            AND (source.percentage <=> g.percentage) AND (BINARY source.letterGrade <=> BINARY g.letter_grade)
            ORDER BY g.graded_day,g.grade_id',[$reportId,$school,$student])->fetchAll(PDO::FETCH_ASSOC);
        if ($grades === [] || count($grades)!==(int)school_query($db,
            'SELECT COUNT(*) FROM verified_academic_report_grade WHERE report_id=?',[$reportId])->fetchColumn()) {
            throw new SchoolStateConflict();
        }
        if ($method==='POST') {
            if ($report['published_at']!==null) {
                throw new SchoolStateConflict();
            }
            school_query($db,'UPDATE verified_academic_report SET published_by=?,published_at=UTC_TIMESTAMP(6),publication_ref=?
                WHERE report_id=?',[$id,$reference,$reportId]);
            $report['published_at'] = school_query($db,'SELECT published_at FROM verified_academic_report WHERE report_id=?',[$reportId])->fetchColumn();
        }
        school_query($db,'INSERT INTO academic_report_access(report_id,viewer_id,scope_ref,accessed_at) VALUES (?,?,?,UTC_TIMESTAMP(6))',
            [$reportId,$id,$scope]);
        unset($report['released']);
        return $report+['grades'=>$grades];
    });
    if ($role===ROLE_PRINCIPAL) {
        $_SESSION['academic_report_csrf'] ??= bin2hex(random_bytes(32));
        $result['csrf'] = $_SESSION['academic_report_csrf'];
    }
    echo json_encode($result,JSON_INVALID_UTF8_SUBSTITUTE);
} catch (SchoolScopeDenied) {
    auth_deny('forbidden','json');
} catch (SchoolStateConflict) {
    http_response_code(409);
    echo '{"error":"report_unavailable"}';
} catch (InvalidArgumentException) {
    http_response_code(400);
    echo '{"error":"invalid_request"}';
} catch (Throwable) {
    error_log('[academic report] Scoped report unavailable.');
    http_response_code(503);
    echo '{"error":"unavailable"}';
}
