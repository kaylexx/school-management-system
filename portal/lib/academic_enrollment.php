<?php

declare(strict_types=1);

require_once __DIR__ . '/academic_setup.php';

/**
 * Internal roster projection for a publisher that has already proved its school authority.
 * Every result is tied to the dated class record and the student's placement at the lesson instant.
 */
function academic_class_roster_on(PDO $db, int $school, int $class, string $schoolDay, DateTimeImmutable $lessonStart): array
{
    academic_date(['day'=>$schoolDay],'day');
    $instant = $lessonStart->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $rows = school_query($db,"SELECT p.student_id,e.placement_period_id,e.enrollment_id
        FROM verified_class_enrollment e
        JOIN academic_class c ON c.class_id=e.class_id AND c.school_id=? AND c.archived_at IS NULL
        JOIN academic_year y ON y.year_id=c.year_id AND y.status='current' AND ? BETWEEN y.begins AND y.ends
        JOIN academic_grade g ON g.grade_id=c.grade_id AND g.organization_id=y.organization_id
        JOIN organization_school_scope s ON s.current_school_id=c.school_id AND s.organization_id=y.organization_id
        JOIN student_school_placement p ON p.period_id=e.placement_period_id AND p.school_id=c.school_id
        JOIN usertable u ON u.userID=p.student_id AND u.categoryID=?
        WHERE e.class_id=? AND e.begins_on<=? AND (e.ends_before IS NULL OR e.ends_before>?)
          AND e.revoked_at IS NULL AND e.reviewed_at<=UTC_TIMESTAMP(6)
          AND e.reviewed_by<>p.student_id AND s.confirmed_at<=e.reviewed_at
          AND p.effective_from<=? AND (p.effective_to IS NULL OR p.effective_to>?)
          AND (p.expires_at IS NULL OR p.expires_at>?)
          AND NOT EXISTS(SELECT 1 FROM school_authority_reconciliation r
            WHERE r.open_subject_id=p.student_id AND r.authority_kind='student_placement')
        ORDER BY p.student_id,e.enrollment_id",
        [$school,$schoolDay,ROLE_STUDENT,$class,$schoolDay,$schoolDay,$instant,$instant,$instant])->fetchAll(PDO::FETCH_ASSOC);
    if (count($rows) !== count(array_unique(array_column($rows,'student_id')))) {
        throw new SchoolStateConflict('Overlapping verified class enrollments need reconciliation.');
    }
    return array_map(static fn(array $row): array => [
        'student_id'=>(int)$row['student_id'],
        'placement_period_id'=>(int)$row['placement_period_id'],
        'enrollment_ref'=>'class-enrollment:' . $row['enrollment_id'],
    ],$rows);
}


/** A legacy-only subject grade cannot prove compatibility with a canonical timetable class. */
function academic_timetable_grade_matches(PDO $db, int $school, int $class, int $subject): bool
{
    return (bool)school_query($db, "SELECT 1 FROM academic_class c
        JOIN academic_year y ON y.year_id=c.year_id AND y.status='current'
        JOIN academic_grade g ON g.grade_id=c.grade_id AND g.organization_id=y.organization_id
        JOIN academic_subject_catalogue s ON s.school_id=c.school_id AND s.catalogue_grade_id=g.grade_id
        JOIN organization_school_scope os ON os.current_school_id=c.school_id AND os.organization_id=y.organization_id
        WHERE c.school_id=? AND c.class_id=? AND s.subject_id=?
          AND c.archived_at IS NULL AND s.archived_at IS NULL AND os.confirmed_at<=UTC_TIMESTAMP(6)",
        [$school,$class,$subject])->fetchColumn();
}
