<?php
declare(strict_types=1);

/*
 * The teachers of a school: Codex's verified staff membership (migration 037, staff_school.php),
 * as one SQL predicate over usertable u for lists (V2-08 timetable, P-08 teachers, P-10 staff).
 */

function timetable_teacher_sql(): string
{
    // Same rule as Codex's verified_teacher_schools() (migration 037, staff_school.php): a dated, unrevoked
    // membership confirmed by an Administrator in the school's current scope. Kept as one predicate so the
    // lists stay one query; timetable_test checks that both give the same answer. Parameters:
    // timetable_teacher_params($school, $day).
    return 'u.account_disabled=0 AND ' . school_staff_sql();
}

/** Verified staff membership alone, turned-off accounts included (records and account status). Same parameters. */
function school_staff_sql(): string
{
    return "u.categoryID=3 AND u.email_verified=1 AND EXISTS(
        SELECT 1 FROM verified_staff_school m JOIN organization_school_scope s ON s.scope_id=m.scope_id
        JOIN usertable reviewer ON reviewer.userID=m.confirmed_by AND reviewer.categoryID=1
        WHERE m.teacher_id=u.userID AND s.current_school_id=s.school_id AND s.school_id=? AND s.confirmed_at<=m.confirmed_at
          AND m.confirmed_at<=UTC_TIMESTAMP(6) AND m.revoked_at IS NULL
          AND m.starts_on<=? AND (m.ends_before IS NULL OR m.ends_before>?))";
}

function timetable_teacher_params(int $school, string $day): array
{
    return [$school, $day, $day];
}
