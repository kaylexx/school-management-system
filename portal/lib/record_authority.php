<?php
declare(strict_types=1);

require_once __DIR__ . '/school_authority.php';

function verified_record_scope(PDO $db, int $actor, int $role, int $school, ?int $record = null, string $type = 'attendance'): string
{
    if ($role === ROLE_PRINCIPAL) {
        $assignment = school_current_period($db,'principal',$actor);
        if (!$assignment || (int)$assignment['school_id'] !== $school) {
            throw new SchoolScopeDenied();
        }
        return 'principal-period:'.$assignment['period_id'];
    }
    $relation = match ($role) {
        ROLE_ADMIN => ['administrator_record_read_authority','administrator_id','administrator'],
        ROLE_TEACHER => match ($type) {
            'attendance' => ['teacher_attendance_read_authority','teacher_id','teacher-attendance'],
            'grade' => ['teacher_grade_read_authority','teacher_id','teacher-grade'],
            default => throw new SchoolScopeDenied(),
        },
        default => throw new SchoolScopeDenied(),
    };
    [$table,$actorColumn,$label] = $relation;
    if ($role === ROLE_TEACHER && $record === null) {
        throw new SchoolScopeDenied();
    }
    $filter = '';
    if ($role === ROLE_TEACHER) {
        $filter = $type === 'grade' ? ' AND a.grade_id=?' : ' AND a.attendance_id=? AND EXISTS (
            SELECT 1 FROM attendance m WHERE m.attendanceID=a.attendance_id AND m.teacherID=a.teacher_id)';
    }
    $args = $role === ROLE_TEACHER ? [$role,$actor,$school,$record] : [$role,$actor,$school];
    $id = school_query($db, "SELECT a.authority_id FROM $table a
        JOIN organization_school_scope s ON s.scope_id=a.scope_id
        JOIN usertable viewer ON viewer.userID=a.$actorColumn AND viewer.categoryID=? AND viewer.email_verified=1
        JOIN usertable certifier ON certifier.userID=a.attested_by AND certifier.categoryID=1 AND certifier.email_verified=1
        WHERE a.$actorColumn=? AND s.current_school_id=? AND s.confirmed_at<=a.confirmed_at
          AND a.confirmed_at<=UTC_TIMESTAMP(6) AND a.expires_at>UTC_TIMESTAMP(6) AND a.revoked_at IS NULL
          $filter ORDER BY a.authority_id LIMIT 1", $args)->fetchColumn();
    if (!$id) {
        throw new SchoolScopeDenied();
    }
    return $label.':'.$id;
}
