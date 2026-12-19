<?php
declare(strict_types=1);

require_once __DIR__.'/staff_school.php';

/** Principal-only mutation. A null teacher ends the designation without inventing a successor. */
function class_teacher_designate(PDO $db, int $principal, int $epoch, int $class, ?int $teacher, string $evidence): void
{
    $reference = academic_approval_reference(['approval'=>$evidence]);
    $locks = $teacher === null ? [$principal] : [$principal,$teacher];
    school_transaction($db,$locks,static function () use ($db,$principal,$epoch,$class,$teacher,$reference): void {
        $assignment = school_current_period($db,'principal',$principal);
        if (!$assignment || !school_query($db,'SELECT 1 FROM usertable WHERE userID=? AND categoryID=? AND auth_epoch=?
            AND account_disabled=0 AND email_verified=1',[$principal,ROLE_PRINCIPAL,$epoch])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
        $school = (int)$assignment['school_id'];
        $day = date('Y-m-d');
        $scope = school_query($db,'SELECT scope_id FROM organization_school_scope WHERE current_school_id=?
            AND confirmed_at<=UTC_TIMESTAMP(6) FOR UPDATE',[$school])->fetchColumn();
        if (!$scope || !school_query($db,"SELECT 1 FROM academic_class c JOIN academic_year y ON y.year_id=c.year_id
            WHERE c.class_id=? AND c.school_id=? AND c.archived_at IS NULL AND y.status='current'
            AND ? BETWEEN y.begins AND y.ends FOR UPDATE",[$class,$school,$day])->fetchColumn()
            || ($teacher !== null && (!in_array($school,verified_teacher_schools($db,$teacher,$day),true)
                || !school_query($db,'SELECT 1 FROM usertable WHERE userID=? AND account_disabled=0',[$teacher])->fetchColumn()))) {
            throw new SchoolScopeDenied();
        }
        $current = school_query($db,'SELECT teacher_id FROM class_teacher_designation WHERE current_class_id=? FOR UPDATE',
            [$class])->fetchColumn();
        if (($current === false ? null : (int)$current) === $teacher) {
            return;
        }
        if ($current !== false) {
            school_query($db,'UPDATE class_teacher_designation SET ended_at=UTC_TIMESTAMP(6),ended_by=?,end_ref=?
                WHERE current_class_id=?',[$principal,$reference,$class]);
        }
        if ($teacher !== null) {
            school_query($db,'INSERT INTO class_teacher_designation(class_id,teacher_id,principal_id,assigned_at,evidence_ref)
                VALUES (?,?,?,UTC_TIMESTAMP(6),?)',[$class,$teacher,$principal,$reference]);
        }
    });
}

/** Administrator-facing presentation uses only live, verified designations within the selected school. */
function admin_class_teachers(PDO $db, int $actor, int $school): array
{
    if (!academic_scope($db,$actor,$school)) {
        throw new SchoolScopeDenied();
    }
    $rows = school_query($db,"SELECT d.class_id,d.teacher_id,u.firstName,u.surName
        FROM class_teacher_designation d JOIN academic_class c ON c.class_id=d.current_class_id
        JOIN academic_year y ON y.year_id=c.year_id AND y.status='current' AND CURDATE() BETWEEN y.begins AND y.ends
        JOIN usertable u ON u.userID=d.teacher_id AND u.categoryID=? AND u.email_verified=1 AND u.account_disabled=0
        WHERE c.school_id=? AND c.archived_at IS NULL",[ROLE_TEACHER,$school])->fetchAll(PDO::FETCH_ASSOC);
    $result = [];
    foreach ($rows as $row) {
        if (in_array($school,verified_teacher_schools($db,(int)$row['teacher_id'],date('Y-m-d')),true)) {
            $result[(int)$row['class_id']] = trim($row['firstName'].' '.$row['surName']);
        }
    }
    return $result;
}
