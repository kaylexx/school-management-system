<?php
declare(strict_types=1);

require_once __DIR__.'/lib/record_authority.php';
require_once __DIR__.'/lib/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$viewer = require_role_json(ROLE_ADMIN,ROLE_PRINCIPAL,ROLE_TEACHER,ROLE_PARENT,ROLE_STUDENT);
if (!isset($_SESSION['auth_epoch'])) {
    auth_deny('session_expired','json');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo '{"error":"method_not_allowed"}';
    exit;
}

$grade = auth_positive_id($_GET['id'] ?? null);
try {
    if (!$grade) {
        throw new SchoolScopeDenied();
    }
    $db = db();
    $id = $viewer['userID'];
    $record = school_transaction($db,[$id],static function () use ($db,$grade,$id,$viewer): array {
        $row = school_query($db, 'SELECT p.grade_id,p.school_id,p.student_id,p.reviewed_label AS assignment,
                p.points_earned,p.percentage,p.letter_grade,p.graded_day,
                (p.published_at IS NOT NULL AND p.published_at<=UTC_TIMESTAMP(6)
                    AND p.published_by IS NOT NULL AND p.publication_ref IS NOT NULL) AS released
            FROM verified_grade_record p
            JOIN student_grades g ON g.gradeID=p.grade_id AND g.studentID=p.student_id AND g.assignmentID=p.assignment_id
            JOIN usertable viewer ON viewer.userID=? AND viewer.categoryID=? AND viewer.email_verified=1
            JOIN usertable child ON child.userID=p.student_id AND child.categoryID=5
            WHERE p.grade_id=? AND p.withdrawn_at IS NULL AND p.verified_at<=UTC_TIMESTAMP(6)
            AND g.gradedDate=p.graded_day AND (g.pointsEarned <=> p.points_earned)
            AND (g.percentage <=> p.percentage) AND (BINARY g.letterGrade <=> BINARY p.letter_grade)',
            [$id,$viewer['categoryID'],$grade])->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new SchoolScopeDenied();
        }
        $student = (int)$row['student_id'];
        $scope = match ($viewer['categoryID']) {
            ROLE_ADMIN,ROLE_PRINCIPAL,ROLE_TEACHER
                => verified_record_scope($db,$id,$viewer['categoryID'],(int)$row['school_id'],$grade,'grade'),
            ROLE_PARENT => $row['released'] && school_parent_children($db,$id,$student)
                ? 'verified-parent-pair' : throw new SchoolScopeDenied(),
            ROLE_STUDENT => $row['released'] && $student===$id
                ? 'student-self' : throw new SchoolScopeDenied(),
        };
        school_query($db, 'INSERT INTO grade_record_access(grade_id,viewer_id,scope_ref,accessed_at)
            VALUES (?,?,?,UTC_TIMESTAMP(6))',[$grade,$id,$scope]);
        unset($row['released']);
        return $row;
    });
    echo json_encode(['grade'=>$record],JSON_INVALID_UTF8_SUBSTITUTE);
} catch (SchoolScopeDenied) {
    auth_deny('forbidden','json');
} catch (Throwable) {
    error_log('[grades] Verified grade read unavailable.');
    http_response_code(503);
    echo '{"error":"unavailable"}';
}
