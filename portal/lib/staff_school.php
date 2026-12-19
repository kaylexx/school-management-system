<?php

declare(strict_types=1);

require_once __DIR__ . '/academic_setup.php';

/** Internal dated staffing source. Callers authorize the requesting actor separately. */
function verified_teacher_schools(PDO $db, int $teacher, string $day): array
{
    academic_date(['day'=>$day],'day');
    return array_map('intval',school_query($db,'SELECT DISTINCT s.school_id
        FROM verified_staff_school m JOIN organization_school_scope s ON s.scope_id=m.scope_id
        JOIN usertable t ON t.userID=m.teacher_id AND t.categoryID=? AND t.email_verified=1
        JOIN usertable reviewer ON reviewer.userID=m.confirmed_by AND reviewer.categoryID=?
        WHERE m.teacher_id=? AND s.current_school_id=s.school_id AND s.confirmed_at<=m.confirmed_at
          AND m.confirmed_at<=UTC_TIMESTAMP(6) AND m.revoked_at IS NULL
          AND m.starts_on<=? AND (m.ends_before IS NULL OR m.ends_before>?)
        ORDER BY s.school_id',[ROLE_TEACHER,ROLE_ADMIN,$teacher,$day,$day])->fetchAll(PDO::FETCH_COLUMN));
}

function principal_verified_staff(PDO $db, int $principal, int $epoch, string $day): array
{
    academic_date(['day'=>$day],'day');
    return school_transaction($db,[$principal],static function () use ($db,$principal,$epoch,$day): array {
        $period = school_current_period($db,'principal',$principal);
        if (!$period || !school_query($db,'SELECT 1 FROM usertable WHERE userID=? AND categoryID=? AND auth_epoch=? AND account_disabled=0',
            [$principal,ROLE_PRINCIPAL,$epoch])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
        return school_query($db,'SELECT DISTINCT u.userID,u.firstName,u.surName,u.account_disabled
            FROM verified_staff_school m JOIN organization_school_scope s ON s.scope_id=m.scope_id
            JOIN usertable u ON u.userID=m.teacher_id AND u.categoryID=? AND u.email_verified=1
            JOIN usertable reviewer ON reviewer.userID=m.confirmed_by AND reviewer.categoryID=?
            WHERE s.current_school_id=? AND s.confirmed_at<=m.confirmed_at
              AND m.confirmed_at<=UTC_TIMESTAMP(6) AND m.revoked_at IS NULL
              AND m.starts_on<=? AND (m.ends_before IS NULL OR m.ends_before>?)
            ORDER BY u.surName,u.firstName,u.userID',[ROLE_TEACHER,ROLE_ADMIN,$period['school_id'],$day,$day])->fetchAll(PDO::FETCH_ASSOC);
    });
}

/** Confirm a school-specific staffing fact from independently reviewed institutional evidence. */
function confirm_teacher_school_membership(PDO $db, int $actor, int $school, int $teacher, string $start, ?string $end, string $reference): int
{
    academic_date(['start'=>$start],'start');
    if ($end !== null) {
        academic_date(['end'=>$end],'end');
        if ($end <= $start) throw new InvalidArgumentException('Enter a membership end after its start.');
    }
    $reference = academic_approval_reference(['approval'=>$reference]);
    return school_transaction($db,[$actor,$teacher],static function () use ($db,$actor,$school,$teacher,$start,$end,$reference): int {
        $initial = academic_scope($db,$actor,$school);
        if (!$initial) throw new SchoolScopeDenied();
        school_query($db,'SELECT organization_id FROM authority_organization WHERE organization_id=? FOR UPDATE',
            [$initial['organization_id']]);
        $grant = academic_scope($db,$actor,$school,true);
        if (!$grant || (int)$grant['organization_id'] !== (int)$initial['organization_id'] || !school_query($db,'SELECT 1 FROM usertable WHERE userID=? AND categoryID=? AND email_verified=1 AND account_disabled=0',
            [$teacher,ROLE_TEACHER])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
        $scope = school_query($db,'SELECT scope_id FROM organization_school_scope WHERE current_school_id=? AND organization_id=? FOR UPDATE',
            [$school,$grant['organization_id']])->fetchColumn();
        if (!$scope) throw new SchoolScopeDenied();
        if (school_query($db,'SELECT 1 FROM verified_staff_school
            WHERE teacher_id=? AND scope_id=? AND revoked_at IS NULL AND (? IS NULL OR starts_on<?)
              AND (ends_before IS NULL OR ends_before>?) LIMIT 1',[$teacher,$scope,$end,$end,$start])->fetchColumn()) {
            throw new SchoolStateConflict('A verified membership already overlaps these dates.');
        }
        school_query($db,'INSERT INTO verified_staff_school(teacher_id,scope_id,confirmed_by,confirmed_at,starts_on,ends_before,evidence_ref)
            VALUES (?,?,?,UTC_TIMESTAMP(6),?,?,?)',[$teacher,$scope,$actor,$start,$end,$reference]);
        $id = (int)$db->lastInsertId();
        academic_audit($db,(int)$grant['organization_id'],$school,$actor,'staff-membership-confirm',$id,[
            'teacher_id'=>$teacher,'starts_on'=>$start,'ends_before'=>$end,'evidence_ref'=>$reference,
        ]);
        return $id;
    });
}

/** End an existing verified period without changing its historical authority. */
function end_teacher_school_membership(PDO $db, int $actor, int $school, int $teacher, int $membership,
    string $end, string $reference): void
{
    academic_date(['end'=>$end],'end');
    if ($end <= date('Y-m-d')) {
        throw new InvalidArgumentException('The membership can end tomorrow or later.');
    }
    $reference = academic_approval_reference(['approval'=>$reference]);
    school_transaction($db,[$actor,$teacher],static function () use ($db,$actor,$school,$teacher,$membership,$end,$reference): void {
        $grant = academic_scope($db,$actor,$school,true);
        if (!$grant) {
            throw new SchoolScopeDenied();
        }
        $scope = school_query($db,'SELECT scope_id FROM organization_school_scope WHERE current_school_id=? AND organization_id=? FOR UPDATE',
            [$school,$grant['organization_id']])->fetchColumn();
        $period = $scope ? school_query($db,'SELECT starts_on,ends_before FROM verified_staff_school
            WHERE membership_id=? AND teacher_id=? AND scope_id=? AND revoked_at IS NULL FOR UPDATE',
            [$membership,$teacher,$scope])->fetch(PDO::FETCH_ASSOC) : false;
        if (!$period) {
            throw new SchoolScopeDenied();
        }
        if ($end <= $period['starts_on'] || ($period['ends_before'] !== null && $end >= $period['ends_before'])) {
            throw new SchoolStateConflict('Choose a date after the start that shortens this membership.');
        }
        if (school_query($db,'SELECT 1 FROM teacher_assignment WHERE school_id=? AND teacher_id=?
            AND (last_day IS NULL OR last_day>=?) LIMIT 1',[$school,$teacher,$end])->fetchColumn()
            || school_query($db,'SELECT 1 FROM verified_class_session WHERE scope_id=? AND teacher_id=?
                AND school_day>=? AND revoked_at IS NULL LIMIT 1',[$scope,$teacher,$end])->fetchColumn()) {
            throw new SchoolStateConflict('Resolve teaching assignments and scheduled lessons before shortening this membership.');
        }
        school_query($db,'UPDATE verified_staff_school SET ends_before=? WHERE membership_id=?',[$end,$membership]);
        academic_audit($db,(int)$grant['organization_id'],$school,$actor,'staff-membership-end',$membership,
            ['teacher_id'=>$teacher,'old_end'=>$period['ends_before'],'ends_before'=>$end,'evidence_ref'=>$reference]);
    });
}

function teacher_has_future_lesson_outside_schools(PDO $db, int $teacher, array $schools): bool
{
    if (!$schools) return true;
    $placeholders = implode(',',array_fill(0,count($schools),'?'));
    if (school_query($db,"SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()
        AND TABLE_NAME='teacher_assignment'",[])->fetchColumn()
        && school_query($db,"SELECT 1 FROM teacher_assignment WHERE teacher_id=? AND (last_day IS NULL OR last_day>=?)
            AND school_id NOT IN ($placeholders) LIMIT 1",[$teacher,date('Y-m-d'),...$schools])->fetchColumn()) {
        return true;
    }
    return (bool)school_query($db,"SELECT 1 FROM verified_class_session v JOIN organization_school_scope s ON s.scope_id=v.scope_id
        WHERE v.teacher_id=? AND v.revoked_at IS NULL AND v.reviewed_at<=UTC_TIMESTAMP(6)
          AND v.ends_at>UTC_TIMESTAMP(6) AND s.school_id NOT IN ($placeholders) LIMIT 1",[$teacher,...$schools])->fetchColumn();
}
