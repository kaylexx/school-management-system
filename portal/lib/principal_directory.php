<?php
declare(strict_types=1);

/*
 * V2-05 Students (P-07) and Teachers (P-08) of the principal's school.
 *
 * Students: only current verified placements at the school (as portal/student_directory.php), and
 * each list or record view is written to student_directory_access, as that service does.
 * Class: the class of the student's newest reviewed lesson at the school (verified roster).
 * Teachers: the teachers of reviewed lessons at the school. No other staff list is verified yet.
 * Grade: the grade of the class in the student's current verified class enrolment (V2-06, migration 034).
 * Family link (P-07): Approved when a verified, unrevoked approval exists (as school_parent_children());
 * Request waiting when a request for this student waits for a decision (as P-09 Parents); otherwise none.
 * Printed student and employee numbers, school year and sign-in times have no verified source: they are
 * returned as null and left out.
 */

require_once __DIR__ . '/school_authority.php';
require_once __DIR__ . '/record_authority.php';
require_once __DIR__ . '/school_teachers.php';

const PRINCIPAL_LIST_PAGE = 20;
/** P-07 frames 120:31561 and 120:32645: eight students a page. */
const PRINCIPAL_STUDENT_PAGE = 8;

/** SQL condition: the student row s has a current verified placement p at school ? */
function principal_placement_sql(): string
{
    return "p.school_id=? AND p.effective_from<=UTC_TIMESTAMP(6) AND (p.expires_at IS NULL OR p.expires_at>UTC_TIMESTAMP(6))
        AND NOT EXISTS (SELECT 1 FROM school_authority_reconciliation c WHERE c.open_subject_id=s.userID AND c.authority_kind='student_placement')";
}

/** SQL expression: the class of the student s from their newest reviewed lesson at school ?. */
function principal_class_sql(): string
{
    return "(SELECT v.class_ref FROM verified_class_roster r JOIN verified_class_session v ON v.session_id=r.session_id
        JOIN organization_school_scope o ON o.scope_id=v.scope_id AND o.school_id=? AND o.current_school_id=o.school_id
        WHERE r.student_id=s.userID AND v.revoked_at IS NULL AND v.reviewed_at<=UTC_TIMESTAMP(6)
        ORDER BY v.school_day DESC, v.starts_at DESC LIMIT 1)";
}

function principal_search_term(mixed $value): string
{
    $text = is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim(preg_replace('/\s+/u', ' ', $value)) : '';
    return mb_substr($text, 0, 80, 'UTF-8');
}

function principal_like(string $term): string
{
    return '%' . addcslashes($term, '\\%_') . '%';
}

function principal_log_directory_access(PDO $db, int $viewer, int $school, string $scope): void
{
    school_query($db, 'INSERT INTO student_directory_access(viewer_id,school_id,scope_ref,accessed_at) VALUES (?,?,?,UTC_TIMESTAMP(6))',
        [$viewer, $school, $scope]);
}

/** One page of students: ['rows', 'total', 'page', 'pages', 'classes']. */
function principal_students(PDO $db, array $context, string $search, ?string $class, int $page, ?int $grade = null): array
{
    $viewer = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$viewer], static function () use ($db, $viewer, $school, $search, $class, $page, $grade): array {
        $scope = verified_record_scope($db, $viewer, ROLE_PRINCIPAL, $school);
        $base = "FROM student_school_placement p JOIN usertable s ON s.userID=p.current_subject_id AND s.categoryID=5 WHERE " . principal_placement_sql();
        $rows = school_query($db, "SELECT s.userID AS student_id, s.firstName AS first_name, s.surName AS last_name, " . principal_class_sql() . " AS class_ref,
                (SELECT g.grade_id FROM verified_class_enrollment e JOIN academic_class c ON c.class_id=e.class_id AND c.school_id=p.school_id
                    JOIN academic_grade g ON g.grade_id=c.grade_id
                  WHERE e.placement_period_id=p.period_id AND e.revoked_at IS NULL AND e.begins_on<=CURDATE()
                    AND (e.ends_before IS NULL OR e.ends_before>CURDATE()) ORDER BY e.begins_on DESC, e.enrollment_id DESC LIMIT 1) AS grade_id,
                (SELECT 1 FROM parent_link_requests r
                    JOIN parent_relationship_verification v ON v.request_id=r.requestID AND v.decision='approved' AND v.revoked_at IS NULL
                    JOIN studentparenttable l ON l.parentid=r.parentID AND l.studentID=r.studentID
                    JOIN usertable guardian ON guardian.userID=r.parentID AND guardian.categoryID=4 AND guardian.email_verified=1
                  WHERE r.studentID=s.userID AND r.status='approved' LIMIT 1) AS family_approved,
                -- Waiting as on P-09 Parents (principal_waiting_sql()): undecided, from a guardian with a confirmed email.
                (SELECT 1 FROM parent_link_requests w JOIN usertable wg ON wg.userID=w.parentID AND wg.categoryID=4 AND wg.email_verified=1
                  WHERE w.studentID=s.userID AND w.status IN ('pending','approved')
                    AND NOT EXISTS (SELECT 1 FROM parent_relationship_verification wv WHERE wv.request_id=w.requestID) LIMIT 1) AS family_waiting
            $base ORDER BY s.surName, s.firstName, s.userID", [$school, $school])->fetchAll(PDO::FETCH_ASSOC);
        $gradeIds = array_values(array_unique(array_map('intval', array_filter(array_column($rows, 'grade_id'), static fn($g): bool => $g !== null))));
        $grades = [];
        if ($gradeIds !== []) {
            $in = implode(',', array_fill(0, count($gradeIds), '?'));
            foreach (school_query($db, "SELECT grade_id, grade_name FROM academic_grade WHERE grade_id IN ($in) ORDER BY display_order, grade_id", $gradeIds)->fetchAll(PDO::FETCH_ASSOC) as $g) {
                $grades[(int) $g['grade_id']] = (string) $g['grade_name'];
            }
        }
        foreach ($rows as &$r) {
            $r['grade_id'] = $r['grade_id'] === null ? null : (int) $r['grade_id'];
            $r['grade'] = $r['grade_id'] !== null ? ($grades[$r['grade_id']] ?? null) : null;
            $r['family'] = $r['family_approved'] ? 'approved' : ($r['family_waiting'] ? 'waiting' : 'none');
            unset($r['family_approved'], $r['family_waiting']);
        }
        unset($r);
        $classes = array_values(array_unique(array_filter(array_column($rows, 'class_ref'), 'is_string')));
        natsort($classes);
        $needle = mb_strtolower($search, 'UTF-8');
        $rows = array_values(array_filter($rows, static function (array $r) use ($needle, $class, $grade): bool {
            $name = mb_strtolower(trim($r['first_name'] . ' ' . $r['last_name']), 'UTF-8');
            return ($needle === '' || str_contains($name, $needle) || str_contains(mb_strtolower($r['last_name'] . ' ' . $r['first_name'], 'UTF-8'), $needle))
                && ($class === null || $r['class_ref'] === $class) && ($grade === null || $r['grade_id'] === $grade);
        }));
        $total = count($rows);
        $pages = max(1, (int) ceil($total / PRINCIPAL_STUDENT_PAGE));
        $page = max(1, min($pages, $page));
        principal_log_directory_access($db, $viewer, $school, $scope);
        return ['rows' => array_slice($rows, ($page - 1) * PRINCIPAL_STUDENT_PAGE, PRINCIPAL_STUDENT_PAGE), 'total' => $total,
            'page' => $page, 'pages' => $pages, 'classes' => array_values($classes), 'grades' => $grades];
    });
}

/** One student of the school with their attendance in the newest reviewed period, or SchoolScopeDenied. */
function principal_student(PDO $db, array $context, int $student): array
{
    $viewer = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$viewer], static function () use ($db, $viewer, $school, $student): array {
        $scope = verified_record_scope($db, $viewer, ROLE_PRINCIPAL, $school);
        $row = school_query($db, "SELECT s.userID AS student_id, s.firstName AS first_name, s.surName AS last_name, s.email, s.email_verified, s.account_disabled,
                p.period_id AS placement_period_id, " . principal_class_sql() . " AS class_ref
            FROM student_school_placement p JOIN usertable s ON s.userID=p.current_subject_id AND s.categoryID=5
            WHERE s.userID=? AND " . principal_placement_sql(), [$school, $student, $school])->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new SchoolScopeDenied();
        }
        principal_log_directory_access($db, $viewer, $school, $scope);
        // Saved marks of the student's reviewed lessons in the newest reviewed period of the school.
        $period = school_query($db, 'SELECT period_id, start_day, end_day FROM verified_attendance_period
            WHERE school_id=? AND revoked_at IS NULL AND reviewed_at<=UTC_TIMESTAMP(6) ORDER BY end_day DESC, period_id DESC LIMIT 1', [$school])->fetch(PDO::FETCH_ASSOC) ?: null;
        $lessons = [];
        if ($period !== null) {
            $sessions = school_query($db, 'SELECT link.session_id, v.subject_ref, t.firstName AS teacher_first, t.surName AS teacher_last
                FROM verified_attendance_period_session link
                JOIN verified_class_roster r ON r.session_id=link.session_id AND r.student_id=?
                JOIN verified_class_session v ON v.session_id=link.session_id
                LEFT JOIN usertable t ON t.userID=v.teacher_id
                WHERE link.period_id=? ORDER BY v.school_day, v.starts_at', [$student, $period['period_id']])->fetchAll(PDO::FETCH_ASSOC);
            $extra = [];
            foreach ($sessions as $x) {
                $extra[(int) $x['session_id']] = ['subject_ref' => $x['subject_ref'], 'teacher' => principal_person_name($x['teacher_first'], $x['teacher_last'])];
            }
            foreach (array_keys($extra) as $id) {
                try {
                    $lesson = verified_attendance_session($db, (int) $id, $viewer, ROLE_PRINCIPAL);
                } catch (SchoolScopeDenied | SchoolStateConflict) {
                    $lessons = null; // one lesson cannot be vouched for: show no figure at all
                    break;
                }
                $mark = null;
                foreach ($lesson['roster'] as $r) {
                    if ($r['student_id'] === $student) {
                        $mark = $lesson['state'] === 'finalized' ? $r['mark'] : null;
                    }
                }
                $lessons[] = ['session_id' => (int) $id, 'label' => $lesson['label'], 'period' => $lesson['period'], 'school_day' => $lesson['school_day'], 'mark' => $mark,
                    'subject_ref' => $extra[$id]['subject_ref'], 'teacher' => $extra[$id]['teacher']];
            }
        }
        $row['period'] = $period;
        $row['lessons'] = $lessons;
        $row += principal_student_class($db, $school, (int) $row['placement_period_id'], $student);
        return $row;
    });
}

/**
 * P-07 record (159:37096): the current verified class enrolment (grade, class, since), the school year,
 * the class teacher (class_teacher_designation) and this term's results per subject of the class
 * (report_results(): approved, open grade work). Missing sources give null; grades is null without a term.
 */
function principal_student_class(PDO $db, int $school, int $placement, int $student): array
{
    require_once __DIR__ . '/academic_reports.php';
    $out = ['grade' => null, 'class_id' => null, 'class_name' => null, 'since' => null, 'year' => null, 'class_teacher' => null, 'grades' => null, 'term' => null];
    $e = school_query($db, "SELECT c.class_id, c.class_name, e.begins_on, g.grade_name FROM verified_class_enrollment e
        JOIN academic_class c ON c.class_id=e.class_id AND c.school_id=? LEFT JOIN academic_grade g ON g.grade_id=c.grade_id
        WHERE e.placement_period_id=? AND e.revoked_at IS NULL AND e.begins_on<=CURDATE() AND (e.ends_before IS NULL OR e.ends_before>CURDATE())
        ORDER BY e.begins_on DESC, e.enrollment_id DESC LIMIT 1", [$school, $placement])->fetch(PDO::FETCH_ASSOC);
    if ($e) {
        $out['class_id'] = (int) $e['class_id'];
        $out['class_name'] = (string) $e['class_name'];
        $out['since'] = (string) $e['begins_on'];
        $out['grade'] = $e['grade_name'] !== null ? (string) $e['grade_name'] : null;
        $teacher = school_query($db, 'SELECT u.firstName, u.surName FROM class_teacher_designation d JOIN usertable u ON u.userID=d.teacher_id
            WHERE d.class_id=? AND d.ended_at IS NULL LIMIT 1', [$out['class_id']])->fetch(PDO::FETCH_ASSOC);
        $out['class_teacher'] = $teacher ? principal_person_name($teacher['firstName'], $teacher['surName']) : null;
    }
    $terms = report_terms($db, $school);
    if ($terms !== []) {
        $out['year'] = str_replace('-', '–', (string) $terms[0]['year_name']);
        $out['term'] = $terms[0];
        if ($out['class_id'] !== null) {
            $out['grades'] = [];
            foreach (report_class_subjects($db, $school, $out['class_id'], $terms[0]) as $subject) {
                $r = report_results($db, (int) $terms[0]['term_id'], $out['class_id'], (int) $subject['subject_id']);
                $result = $r['students'][$student]['result'] ?? null;
                $out['grades'][] = ['subject' => $subject['subject_name'], 'percent' => $result, 'letter' => $result !== null ? grade_letter((float) $result, $r['bands']) : null];
            }
        }
    }
    return $out;
}
/** Teachers of reviewed lessons at the school, with their subjects, classes and students. */
function principal_teachers(PDO $db, array $context, string $search, ?string $subject): array
{
    $viewer = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$viewer], static function () use ($db, $viewer, $school, $search, $subject): array {
        verified_record_scope($db, $viewer, ROLE_PRINCIPAL, $school);
        $rows = principal_teacher_rows($db, $school, null);
        $subjects = [];
        foreach ($rows as $r) {
            $subjects = array_merge($subjects, $r['subjects']);
        }
        $subjects = array_values(array_unique($subjects));
        natsort($subjects);
        $needle = mb_strtolower($search, 'UTF-8');
        $rows = array_values(array_filter($rows, static fn(array $r): bool =>
            ($needle === '' || str_contains(mb_strtolower($r['first_name'] . ' ' . $r['last_name'], 'UTF-8'), $needle))
            && ($subject === null || in_array($subject, $r['subjects'], true))));
        return ['rows' => $rows, 'subjects' => array_values($subjects)];
    });
}

/** One teacher of the school with their reviewed lessons, or SchoolScopeDenied. */
function principal_teacher(PDO $db, array $context, int $teacher): array
{
    $viewer = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$viewer], static function () use ($db, $viewer, $school, $teacher): array {
        verified_record_scope($db, $viewer, ROLE_PRINCIPAL, $school);
        $rows = principal_teacher_rows($db, $school, $teacher);
        if ($rows === []) {
            throw new SchoolScopeDenied();
        }
        $row = $rows[0];
        $row['lessons'] = school_query($db, "SELECT v.session_id, v.class_ref, v.subject_ref, v.lesson_label, v.period_label, v.school_day,
                (SELECT COUNT(*) FROM verified_class_roster r WHERE r.session_id=v.session_id) AS students,
                (SELECT change_kind FROM attendance_session_revision h WHERE h.session_id=v.session_id ORDER BY h.revision_no DESC LIMIT 1) AS head
            FROM verified_class_session v JOIN organization_school_scope o ON o.scope_id=v.scope_id AND o.school_id=? AND o.current_school_id=o.school_id
            WHERE v.teacher_id=? AND v.revoked_at IS NULL AND v.reviewed_at<=UTC_TIMESTAMP(6)
            ORDER BY v.school_day DESC, v.starts_at DESC LIMIT 20", [$school, $teacher])->fetchAll(PDO::FETCH_ASSOC);
        $phone = trim((string) school_query($db, 'SELECT phone FROM usertable WHERE userID=?', [$teacher])->fetchColumn());
        $row['phone'] = $phone !== '' ? $phone : null;
        return $row;
    });
}

/**
 * P-08 card Classes (161:21937): for each current assignment of the teacher (timetable_view() rows of
 * this school), the class, its subject, the students placed in the class today, the weekly lessons of
 * the assignment in force today, and the class average of this term for the subject: the mean of the
 * students' results from approved, open grade work (report_results()). Null where there is no term or
 * no graded work yet.
 */
function principal_teacher_classes(PDO $db, array $context, array $assignments): array
{
    require_once __DIR__ . '/academic_reports.php';
    require_once __DIR__ . '/principal_timetable.php';
    $viewer = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$viewer], static function () use ($db, $viewer, $school, $assignments): array {
        verified_record_scope($db, $viewer, ROLE_PRINCIPAL, $school);
        $today = timetable_today();
        $terms = report_terms($db, $school);
        $term = $terms[0] ?? null;
        $out = [];
        foreach ($assignments as $a) {
            $lessons = (int) school_query($db, 'SELECT COUNT(*) FROM timetable_slot WHERE school_id=? AND assignment_id=? AND first_day<=?
                AND (ends_before IS NULL OR ends_before>?)', [$school, (int) $a['assignment_id'], $today, $today])->fetchColumn();
            $average = null;
            if ($term !== null) {
                $results = array_filter(array_column(report_results($db, (int) $term['term_id'], (int) $a['class_id'], (int) $a['subject_id'])['students'], 'result'),
                    static fn($r): bool => $r !== null);
                $average = $results !== [] ? round(array_sum($results) / count($results)) : null;
            }
            $out[] = ['assignment_id' => (int) $a['assignment_id'], 'class_id' => (int) $a['class_id'], 'class_name' => (string) $a['class_name'],
                'subject_name' => (string) $a['subject_name'], 'students' => timetable_class_size($db, (int) $a['class_id'], $today),
                'lessons' => $lessons, 'average' => $average];
        }
        usort($out, static fn(array $x, array $y): int => strnatcmp($x['class_name'], $y['class_name']) ?: strcmp($x['subject_name'], $y['subject_name']));
        return $out;
    });
}

function principal_teacher_rows(PDO $db, int $school, ?int $teacher): array
{
    $rows = school_query($db, "SELECT t.userID AS teacher_id, t.firstName AS first_name, t.surName AS last_name, t.email, t.email_verified, t.account_disabled,
            GROUP_CONCAT(DISTINCT v.subject_ref ORDER BY v.subject_ref SEPARATOR '\n') AS subjects,
            GROUP_CONCAT(DISTINCT v.class_ref ORDER BY v.class_ref SEPARATOR '\n') AS classes,
            COUNT(DISTINCT r.student_id) AS students
        FROM verified_class_session v
        JOIN organization_school_scope o ON o.scope_id=v.scope_id AND o.school_id=? AND o.current_school_id=o.school_id
        JOIN usertable t ON t.userID=v.teacher_id AND t.categoryID=3
        LEFT JOIN verified_class_roster r ON r.session_id=v.session_id
        WHERE v.revoked_at IS NULL AND v.reviewed_at<=UTC_TIMESTAMP(6)" . ($teacher !== null ? ' AND v.teacher_id=?' : '') . "
        GROUP BY t.userID, t.firstName, t.surName, t.email, t.email_verified, t.account_disabled
        ORDER BY t.surName, t.firstName, t.userID", $teacher !== null ? [$school, $teacher] : [$school])->fetchAll(PDO::FETCH_ASSOC);
    // Verified staff of the school (Codex, 037) without a reviewed lesson yet are teachers of the school too.
    $today = (new DateTimeImmutable('now', new DateTimeZone(date_default_timezone_get())))->format('Y-m-d');
    $known = array_map('intval', array_column($rows, 'teacher_id'));
    $staff = school_query($db, 'SELECT u.userID AS teacher_id, u.firstName AS first_name, u.surName AS last_name, u.email, u.email_verified, u.account_disabled,
            NULL AS subjects, NULL AS classes, 0 AS students FROM usertable u WHERE ' . school_staff_sql() . ($teacher !== null ? ' AND u.userID=?' : ''),
        array_merge(timetable_teacher_params($school, $today), $teacher !== null ? [$teacher] : []))->fetchAll(PDO::FETCH_ASSOC);
    foreach ($staff as $member) {
        if (!in_array((int) $member['teacher_id'], $known, true)) {
            $rows[] = $member;
        }
    }
    usort($rows, static fn(array $a, array $b): int => [$a['last_name'], $a['first_name'], (int) $a['teacher_id']] <=> [$b['last_name'], $b['first_name'], (int) $b['teacher_id']]);
    return array_map(static fn(array $r): array => [
        'subjects' => $r['subjects'] !== null ? explode("\n", $r['subjects']) : [],
        'classes' => $r['classes'] !== null ? explode("\n", $r['classes']) : [],
        'students' => (int) $r['students'],
        'teacher_id' => (int) $r['teacher_id'],
    ] + $r, $rows);
}

/**
 * P-08: the teacher invitation requests this principal made for the own school, newest first, with
 * their state (pending, issued, declined). Requests are made and decided through Codex's
 * teacher_invitation_request service; this only reads them for the list.
 */
function principal_invitation_requests(PDO $db, array $context): array
{
    $viewer = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$viewer], static function () use ($db, $viewer, $school): array {
        verified_record_scope($db, $viewer, ROLE_PRINCIPAL, $school);
        return school_query($db, 'SELECT r.request_id, r.first_name, r.last_name, r.email, r.state, r.requested_at, r.decided_at, r.employee_reference, s.subject_name
            FROM teacher_invitation_request r LEFT JOIN academic_subject_catalogue s ON s.subject_id=r.requested_subject_id
            WHERE r.school_id=? AND r.principal_id=? ORDER BY r.requested_at DESC, r.request_id DESC LIMIT 20', [$school, $viewer])->fetchAll(PDO::FETCH_ASSOC);
    });
}

/** P-08 Invite teacher: the school's active catalogue subjects, the ones Codex's request accepts (038). */
function principal_invite_subjects(PDO $db, array $context): array
{
    $viewer = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$viewer], static function () use ($db, $viewer, $school): array {
        verified_record_scope($db, $viewer, ROLE_PRINCIPAL, $school);
        return school_query($db, 'SELECT subject_id, subject_name FROM academic_subject_catalogue WHERE school_id=? AND archived_at IS NULL
            ORDER BY subject_name, subject_id', [$school])->fetchAll(PDO::FETCH_KEY_PAIR);
    });
}

/**
 * P-10 Staff accounts: the sign-in email of staff that principal_verified_staff() already returned for the
 * principal's own school (frame 119:15878 shows it under the name). Reads usertable only; [userID => email].
 */
function principal_staff_emails(PDO $db, array $ids): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $i): bool => $i > 0)));
    if ($ids === []) {
        return [];
    }
    $in = implode(',', array_fill(0, count($ids), '?'));
    $out = [];
    foreach (school_query($db, "SELECT userID, email FROM usertable WHERE userID IN ($in)", $ids)->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $out[(int) $r['userID']] = (string) $r['email'];
    }
    return $out;
}
