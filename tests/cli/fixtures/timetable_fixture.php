<?php
declare(strict_types=1);

/*
 * Synthetic V2-08 timetable setting for tests and the local preview, in baltimoreschool_dev only.
 * Builds, with the tag in every name and reference: a current year and term (when none covers today),
 * a grade, classes, subjects of that grade, a school bell schedule with six periods (043), a room, current placements for
 * synthetic students who have none, verified class enrollments, and one far-future reviewed lesson per
 * teacher so that each is a teacher of the school (no verified teacher-to-school link exists yet).
 * bs2_fixture_timetable_drop() removes all of it, and every lesson and record generated from it.
 * Callers hold the shared fixture lock.
 */

require_once __DIR__ . '/academic_calendar_fixture.php';
require_once dirname(__DIR__, 3) . '/portal/lib/reviewed_intake.php';
require_once dirname(__DIR__, 3) . '/portal/lib/staff_school.php';

/**
 * $classes: ['7A' => 28, '7B' => 26] class names with roster sizes. $teachers: user ids. Names carry the
 * tag unless $tagNames is false (the preview, which first checks that the plain names are free).
 * Returns the ids of everything created, for the test and for bs2_fixture_timetable_drop().
 */
function bs2_fixture_timetable(PDO $db, int $school, int $principal, array $teachers, array $classes, string $tag, array $roomPlaces = ['Lab 2' => 30, 'Room 114' => 32], bool $tagNames = true): ?array
{
    $today = (new DateTimeImmutable('now', new DateTimeZone(date_default_timezone_get())))->format('Y-m-d');
    $year = bs2_fixture_current_year($db, $school, $tag, $today);
    if ($year === null) {
        return null;
    }
    $f = ['year' => $year, 'school' => $school, 'tag' => $tag, 'grade' => null, 'classes' => [], 'subjects' => [], 'periods' => [],
        'rooms' => [], 'placements' => [], 'enrollments' => [], 'intake' => [], 'audit_floor' => 0, 'memberships' => [], 'schedule_floor' => 0, 'schedule' => null];
    // A failure part-way (for example a clash with a loaded preview) removes what was made so far.
    try {
    $f['schedule_floor'] = (int) $db->query('SELECT COALESCE(MAX(schedule_id),0) FROM bell_schedule')->fetchColumn();
    $f['audit_floor'] = (int) $db->query('SELECT COALESCE(MAX(audit_id),0) FROM timetable_audit')->fetchColumn();
    $order = (int) school_query($db, 'SELECT COALESCE(MAX(display_order),0)+1 FROM academic_grade WHERE organization_id=?', [$year['org']])->fetchColumn();
    school_query($db, 'INSERT INTO academic_grade(organization_id,grade_name,display_order) VALUES (?,?,?)', [$year['org'], substr('QA Grade ' . $tag, 0, 40), $order]);
    $f['grade'] = (int) $db->lastInsertId();
    $code = strtoupper(substr(preg_replace('/[^a-z0-9]/i', '', $tag), -6));
    foreach (['Science' => 'S', 'Math' => 'M', 'History' => 'H'] as $name => $letter) {
        school_query($db, 'INSERT INTO academic_subject_catalogue(school_id,grade_id,subject_name,subject_code,credits,catalogue_grade_id) VALUES (?,NULL,?,?,1,?)',
            [$school, $name, $letter . $code, $f['grade']]);
        $f['subjects'][$name] = (int) $db->lastInsertId();
    }
    $begins = (string) school_query($db, 'SELECT begins FROM academic_year WHERE year_id=?', [$year['year_id']])->fetchColumn();
    school_query($db, 'INSERT INTO bell_schedule(organization_id,school_id,year_id,schedule_name,effective_from,approval_ref,reason,created_by,created_at)
        VALUES (?,?,?,?,?,?,?,?,UTC_TIMESTAMP(6))', [$year['org'], $school, $year['year_id'], 'QA bell periods', $begins, 'qa-bell:' . $tag, 'Synthetic test schedule', $principal]);
    $f['schedule'] = (int) $db->lastInsertId();
    foreach ([['Period 1', '08:00', '08:50'], ['Period 2', '09:00', '09:50'], ['Period 3', '10:00', '10:50'], ['Period 4', '11:00', '11:50'],
        ['Period 5', '13:00', '13:50'], ['Period 6', '14:00', '14:50']] as [$label, $from, $to]) {
        school_query($db, 'INSERT INTO school_period(schedule_id,school_id,year_id,period_label,starts_time,ends_time,confirmed_by,confirmed_at,evidence_ref)
            VALUES (?,?,?,?,?,?,?,UTC_TIMESTAMP(6),?)', [$f['schedule'], $school, $year['year_id'], $label, $from, $to, $principal, 'qa-bell:' . $tag]);
        $f['periods'][$label] = (int) $db->lastInsertId();
    }
    foreach ($roomPlaces as $room => $places) {
        school_query($db, 'INSERT INTO school_room(school_id,room_name,places,confirmation_ref,confirmed_by,confirmed_at) VALUES (?,?,?,?,?,UTC_TIMESTAMP(6))',
            [$school, $tagNames ? $room . ' ' . $tag : $room, $places, 'qa-room:' . $tag, $principal]);
        $f['rooms'][$room] = (int) $db->lastInsertId();
    }
    $need = array_sum($classes);
    $students = $db->query("SELECT u.userID FROM usertable u JOIN student s ON s.studentID=u.userID
        WHERE u.categoryID=5 AND u.email LIKE '%@example.test' AND u.email<>'qa-student@example.test'
          AND NOT EXISTS (SELECT 1 FROM student_school_placement p WHERE p.student_id=u.userID)
          AND NOT EXISTS (SELECT 1 FROM school_authority_reconciliation c WHERE c.open_subject_id=u.userID)
        ORDER BY u.userID LIMIT " . (int) $need)->fetchAll(PDO::FETCH_COLUMN);
    if (count($students) < $need) {
        bs2_fixture_timetable_drop($db, $f);
        return null;
    }
    $from = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('-1 hour')->format('Y-m-d H:i:s.u');
    $placements = [];
    foreach ($students as $student) {
        school_query($db, "INSERT INTO student_school_placement(student_id,school_id,effective_from,confirmed_at,confirmed_by,
            confirmation_scope_ref,evidence_kind,evidence_ref,confirmation_reason) VALUES (?,?,?,?,?,?,'enrollment_record',?,'initial')",
            [$student, $school, $from, $from, $principal, 'qa-scope:' . $tag, 'qa-placement:' . $tag]);
        $placements[(int) $student] = (int) $db->lastInsertId();
    }
    $f['placements'] = $placements;
    $reviewed = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('-1 second')->format('Y-m-d H:i:s.u');
    $begins = (new DateTimeImmutable($today))->modify('-7 days')->format('Y-m-d');
    $queue = $placements;
    foreach ($classes as $name => $size) {
        school_query($db, 'INSERT INTO academic_class(school_id,year_id,grade_id,class_name) VALUES (?,?,?,?)', [$school, $year['year_id'], $f['grade'], $tagNames ? $name . ' ' . $tag : $name]);
        $class = (int) $db->lastInsertId();
        $f['classes'][$name] = ['id' => $class, 'students' => []];
        foreach (array_splice($queue, 0, $size, []) as $placement) {
            school_query($db, 'INSERT INTO verified_class_enrollment(class_id,placement_period_id,begins_on,reviewed_by,reviewed_at,evidence_ref) VALUES (?,?,?,?,?,?)',
                [$class, $placement, $begins, $principal, $reviewed, 'qa-enrol:' . $tag]);
            $f['enrollments'][] = (int) $db->lastInsertId();
            $f['classes'][$name]['students'][] = (int) array_search($placement, $placements, true);
        }
    }
    // One reviewed lesson per teacher, a year ahead at night, so each is a teacher of the school.
    $first = array_key_first($placements);
    foreach (array_values($teachers) as $i => $teacher) {
        $start = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('+' . (400 + crc32($tag) % 300) . ' days')->setTime(4 + $i, 0);
        $f['intake'][] = intake_verified_session($db, $principal, ['school_id' => $school, 'teacher_id' => $teacher, 'class_ref' => 'qa-link-' . $tag . '-' . $i,
            'subject_ref' => 'qa-link', 'lesson_label' => 'Fictional link lesson', 'period_label' => 'Link', 'timezone' => date_default_timezone_get(),
            'starts_at' => $start->format('Y-m-d\TH:i:s\Z'), 'ends_at' => $start->modify('+30 minutes')->format('Y-m-d\TH:i:s\Z'),
            'calendar_ref' => 'qa-calendar', 'timetable_ref' => 'qa-link', 'assignment_ref' => 'qa-link',
            'roster' => [['student_id' => $first, 'placement_period_id' => $placements[$first], 'enrollment_ref' => 'qa-link:' . $tag]]]);
    }
    // Verified staff membership (Codex, migration 037): confirmed by the school's verified Administrator.
    $admin = (int) school_query($db, 'SELECT administrator_id FROM active_verified_school_grant WHERE school_id=? ORDER BY grant_id LIMIT 1', [$school])->fetchColumn();
    if (!$admin) {
        throw new RuntimeException('A verified synthetic school grant is required for staff membership.');
    }
    foreach (array_values($teachers) as $teacher) {
        if (!in_array($school, verified_teacher_schools($db, (int) $teacher, $today), true)) {
            $f['memberships'][] = confirm_teacher_school_membership($db, $admin, $school, (int) $teacher, $today, null, 'qa-staff:' . $tag);
        }
    }
    } catch (Throwable $e) {
        bs2_fixture_timetable_drop($db, $f);
        throw $e;
    }
    return $f;
}

/**
 * The tag of fixture data that a preview loaded into the shared dev database (from any worktree), or null.
 * Tests that read whole-school state (bell periods in force, the review queue) skip while one is loaded.
 */
function bs2_fixture_loaded_preview(PDO $db): ?string
{
    $ref = $db->query("SELECT approval_ref FROM bell_schedule WHERE approval_ref LIKE 'qa-bell:%' AND cancelled_at IS NULL ORDER BY schedule_id LIMIT 1")->fetchColumn();
    return $ref === false ? null : substr((string) $ref, 8);
}

/** Remove a timetable fixture and every lesson, mark, correction and timetable row made from it. */
function bs2_fixture_timetable_drop(PDO $db, ?array $f): void
{
    if ($f === null) {
        return;
    }
    $school = (int) $f['school'];
    foreach ($f['memberships'] ?? [] as $membership) {
        school_query($db, "DELETE FROM academic_setup_audit WHERE action_code='staff-membership-confirm' AND entity_id=?", [$membership]);
        school_query($db, 'DELETE FROM verified_staff_school WHERE membership_id=?', [$membership]);
    }
    $classIds = array_values(array_map(static fn(array $c): int => $c['id'], $f['classes']));
    $sessions = array_values($f['intake']);
    if ($classIds !== []) {
        $refs = array_map(static fn(int $c): string => 'academic-class:' . $c, $classIds);
        $marks = implode(',', array_fill(0, count($refs), '?'));
        $sessions = array_merge($sessions, array_map('intval', school_query($db, "SELECT session_id FROM verified_class_session WHERE class_ref IN ($marks)", $refs)->fetchAll(PDO::FETCH_COLUMN)));
    }
    foreach (array_unique($sessions) as $session) {
        if (school_query($db,"SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()
            AND TABLE_NAME='family_lesson_release'",[])->fetchColumn()) {
            school_query($db,'DELETE FROM family_lesson_release WHERE session_id=?',[$session]);
        }
        school_query($db, 'DELETE FROM attendance_late_permission WHERE session_id=?', [$session]);
        school_query($db, 'DELETE FROM attendance_correction WHERE session_id=?', [$session]);
        school_query($db, 'DELETE FROM attendance_session_mark WHERE session_id=?', [$session]);
        school_query($db, 'DELETE FROM attendance_session_revision WHERE session_id=?', [$session]);
        school_query($db, 'DELETE FROM verified_class_roster WHERE session_id=?', [$session]);
        school_query($db, 'DELETE FROM verified_class_session WHERE session_id=?', [$session]);
    }
    if ($classIds !== []) {
        $marks = implode(',', array_fill(0, count($classIds), '?'));
        $slots = school_query($db, "SELECT t.slot_id FROM timetable_slot t JOIN teacher_assignment a ON a.assignment_id=t.assignment_id WHERE a.class_id IN ($marks)", $classIds)->fetchAll(PDO::FETCH_COLUMN);
        foreach ($slots as $slot) {
            school_query($db, 'UPDATE timetable_slot SET moved_from=NULL WHERE moved_from=?', [$slot]);
        }
        foreach ($slots as $slot) {
            school_query($db, 'DELETE FROM timetable_room_share WHERE slot_id=?', [$slot]);
            school_query($db, 'DELETE FROM timetable_slot WHERE slot_id=?', [$slot]);
        }
        // Academic reports (047) of the fixture classes: published copies, then parts and their versions.
        $reports = school_query($db, "SELECT report_id FROM student_report WHERE class_id IN ($marks)", $classIds)->fetchAll(PDO::FETCH_COLUMN);
        $publications = school_query($db, "SELECT DISTINCT publication_id FROM student_report WHERE class_id IN ($marks)", $classIds)->fetchAll(PDO::FETCH_COLUMN);
        $parts = school_query($db, "SELECT part_id FROM report_part WHERE class_id IN ($marks)", $classIds)->fetchAll(PDO::FETCH_COLUMN);
        foreach ($reports as $report) {
            school_query($db, 'DELETE FROM student_report_access WHERE report_id=?', [$report]);
            school_query($db, 'DELETE FROM report_event WHERE report_id=?', [$report]);
            school_query($db, 'DELETE FROM student_report_line WHERE report_id=?', [$report]);
        }
        school_query($db, "DELETE FROM student_report WHERE class_id IN ($marks)", $classIds);
        foreach ($publications as $publication) {
            school_query($db, 'DELETE FROM report_event WHERE publication_id=?', [$publication]);
            school_query($db, 'DELETE FROM report_publication WHERE publication_id=? AND NOT EXISTS(SELECT 1 FROM student_report r WHERE r.publication_id=?)', [$publication, $publication]);
        }
        foreach ($parts as $part) {
            school_query($db, 'DELETE FROM report_event WHERE part_id=?', [$part]);
            school_query($db, 'DELETE l FROM report_part_line l JOIN report_part_version v ON v.version_id=l.version_id WHERE v.part_id=?', [$part]);
            school_query($db, 'DELETE FROM report_part_version WHERE part_id=?', [$part]);
            school_query($db, 'DELETE FROM report_part_comment WHERE part_id=?', [$part]);
            school_query($db, 'DELETE FROM report_part WHERE part_id=?', [$part]);
        }
        // Grade work (044) of the fixture classes, with its revisions, scores and events.
        foreach (['grade_work_event', 'grade_score'] as $table) {
            school_query($db, "DELETE t FROM $table t JOIN grade_work w ON w.work_id=t.work_id WHERE w.class_id IN ($marks)", $classIds);
        }
        school_query($db, "DELETE r FROM grade_score_revision r JOIN grade_work w ON w.work_id=r.work_id WHERE w.class_id IN ($marks)", $classIds);
        school_query($db, "DELETE FROM grade_work WHERE class_id IN ($marks)", $classIds);
        school_query($db, "DELETE FROM teacher_assignment WHERE class_id IN ($marks)", $classIds);
        school_query($db, "DELETE FROM verified_class_enrollment WHERE class_id IN ($marks)", $classIds);
    }
    // Another fixture loaded at the same school after this one (a long-lived preview of another agent, for example)
    // owns the schedules, authorizations and audit rows made since: then only this fixture's own tagged rows go.
    $others = (bool) school_query($db, "SELECT 1 FROM bell_schedule WHERE schedule_id>? AND school_id=? AND approval_ref LIKE 'qa-bell:%' AND approval_ref<>? AND cancelled_at IS NULL",
        [$f['schedule_floor'], $school, 'qa-bell:' . $f['tag']])->fetchColumn();
    if (!$others) {
        school_query($db, 'DELETE FROM timetable_audit WHERE school_id=? AND audit_id>?', [$school, $f['audit_floor']]);
    }
    foreach ($f['periods'] as $period) {
        school_query($db, 'DELETE FROM school_period WHERE period_id=?', [$period]);
    }
    // Every bell schedule made during the run for this school or its district in the fixture's year (tests add some).
    $made = school_query($db, 'SELECT schedule_id FROM bell_schedule WHERE schedule_id>? AND year_id=? AND (school_id=? OR school_id IS NULL)' . ($others ? ' AND approval_ref=?' : ''),
        array_merge([$f['schedule_floor'], $f['year']['year_id'], $school], $others ? ['qa-bell:' . $f['tag']] : []))->fetchAll(PDO::FETCH_COLUMN);
    // District authorizations (045) issued for the school in the fixture's year, before the schedules that used them.
    $auths = $others ? [] : school_query($db, 'SELECT authorization_id FROM bell_authorization WHERE school_id=? AND year_id=? AND reference LIKE \'qa-%\'', [$school, $f['year']['year_id']])->fetchAll(PDO::FETCH_COLUMN);
    foreach ($auths as $auth) {
        school_query($db, "DELETE FROM timetable_audit WHERE action IN ('bell_authorization','revoke_bell_authorization') AND entity_id=?", [$auth]);
        school_query($db, 'DELETE FROM bell_authorization WHERE authorization_id=?', [$auth]);
    }
    foreach ($made as $schedule) {
        // A district schedule is audited for every school of the organization.
        school_query($db, "DELETE FROM timetable_audit WHERE action IN ('bell_schedule','cancel_bell_schedule') AND entity_id=?", [$schedule]);
        school_query($db, 'DELETE FROM school_period WHERE schedule_id=?', [$schedule]);
        school_query($db, 'DELETE FROM bell_schedule WHERE schedule_id=?', [$schedule]);
    }
    foreach ($f['rooms'] as $room) {
        // Room changes made through P-10 (principal_update_school_room) are audited by Codex's service.
        school_query($db, "DELETE FROM academic_setup_audit WHERE action_code='room-save' AND entity_id=?", [$room]);
        school_query($db, 'DELETE FROM school_room WHERE room_id=?', [$room]);
    }
    foreach ($f['placements'] as $placement) {
        school_query($db, 'DELETE FROM student_school_placement WHERE period_id=?', [$placement]);
    }
    if (school_query($db,'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',
        ['class_teacher_designation'])->fetchColumn()) {
        foreach ($classIds as $class) {
            school_query($db,'DELETE FROM class_teacher_designation WHERE class_id=?',[$class]);
        }
    }
    foreach ($classIds as $class) {
        school_query($db, 'DELETE FROM academic_class WHERE class_id=?', [$class]);
    }
    foreach ($f['subjects'] as $subject) {
        school_query($db, 'DELETE FROM academic_subject_audit WHERE subject_id=?', [$subject]);
        school_query($db, 'DELETE FROM academic_subject_catalogue WHERE subject_id=?', [$subject]);
    }
    if ($f['grade'] !== null) {
        school_query($db, 'DELETE FROM academic_grade WHERE grade_id=?', [$f['grade']]);
    }
    bs2_fixture_drop_year($db, $f['year']);
}
