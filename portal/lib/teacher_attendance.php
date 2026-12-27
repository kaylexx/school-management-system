<?php
declare(strict_types=1);

/*
 * V2-04 Teacher day: lessons, taking attendance, correction requests and the class roster.
 *
 * Sources: only reviewed lessons of this teacher (verified_class_session, teacher_lesson_sql()) and
 * their verified rosters. Marks are written only through write_attendance_revision(): one complete
 * roster snapshot per save, so all marks are saved or none, and a student without a mark stays
 * without one (never Absent). Owner policy of 2026-12-17: "Save attendance" always writes a draft;
 * a complete draft becomes final only through the explicit confirmation "Make attendance final"
 * (teacher_finalize_attendance()). A teacher cannot change a final mark (DR-18) and asks the
 * principal instead (teacher_request_correction(), V2-05). Attendance is taken on the day of the
 * lesson only (T-07 notes) and never on a day the verified calendar closes (teacher_day_status()).
 */

require_once __DIR__ . '/teacher_portal.php';
require_once __DIR__ . '/principal_attendance.php';
require_once __DIR__ . '/principal_directory.php';

const TEACHER_LIST_PAGE = 20;
/** Conflict codes of teacher_save_attendance() and teacher_finalize_attendance(), carried as the exception message. */
const TEACHER_SAVE_CONFLICTS = ['changed', 'finalized', 'not_started', 'not_today', 'closed', 'calendar_unconfirmed'];

/**
 * Calendar status of a school day: 'open', 'closed' or 'unknown', from Codex's academic_day_status()
 * (V2-06, contract of bcad3e8: a school's approved exception takes precedence over a district entry).
 * Approved calendar policy (owner, 2026-12-17): 'open' allows drafts and finalization; 'closed'
 * allows nothing (a school's approved exception makes the day 'open'); 'unknown' (no confirmed current
 * calendar) allows drafts but not finalization. Codex's service is integrated (V2-06), so it is required.
 */
function teacher_day_status(PDO $db, int $school, string $day): string
{
    require_once __DIR__ . '/academic_setup.php';
    return academic_day_status($db, $school, $day);
}

/** The checks every attendance write shares, in a fixed order; throws one of TEACHER_SAVE_CONFLICTS. */
function teacher_assert_writable(PDO $db, array $context, array $facts, array $lesson, int $expected): void
{
    if ($lesson['state'] === 'finalized') {
        throw new SchoolStateConflict('finalized');
    }
    if ($lesson['revision'] !== $expected) {
        throw new SchoolStateConflict('changed');
    }
    // Future lessons cannot be recorded. A previous day needs the Principal's open late-finalization
    // permission and a day the calendar confirms as open (owner policy of 2026-12-18, migration 042).
    if ($facts['school_day'] > $context['today']) {
        throw new SchoolStateConflict('not_started');
    }
    if ($facts['school_day'] < $context['today'] && (teacher_day_status($db, (int) $context['school'], $facts['school_day']) !== 'open'
        || attendance_late_permission($db, (int) $facts['session_id'], $context['today'], true) === null)) {
        throw new SchoolStateConflict('not_today');
    }
    if (teacher_day_status($db, (int) $context['school'], $facts['school_day']) === 'closed') {
        throw new SchoolStateConflict('closed');
    }
    if (!$lesson['started']) {
        throw new SchoolStateConflict('not_started');
    }
}

/** Reviewed lessons of the teacher between two school days (inclusive), in time order. */
function teacher_lessons(PDO $db, array $context, string $from, string $to): array
{
    $rows = school_query($db, 'SELECT v.session_id, v.class_ref, v.subject_ref, v.lesson_label, v.period_label, v.school_day, v.timezone,
            v.starts_at, v.ends_at,
            (SELECT COUNT(*) FROM verified_class_roster r WHERE r.session_id=v.session_id) AS students,
            (SELECT h.change_kind FROM attendance_session_revision h WHERE h.session_id=v.session_id ORDER BY h.revision_no DESC LIMIT 1) AS head_kind
        ' . teacher_lesson_sql() . ' AND v.school_day BETWEEN ? AND ? ORDER BY v.starts_at, v.session_id',
        [(int) $context['viewer']['userID'], $context['school'], $from, $to])->fetchAll(PDO::FETCH_ASSOC);
    $now = $context['now'];
    foreach ($rows as &$row) {
        $row['session_id'] = (int) $row['session_id'];
        $row['students'] = (int) $row['students'];
        $row['state'] = match ($row['head_kind']) { null => 'unmarked', 'draft' => 'draft', default => 'finalized' };
        $start = new DateTimeImmutable($row['starts_at'], new DateTimeZone('UTC'));
        $end = new DateTimeImmutable($row['ends_at'], new DateTimeZone('UTC'));
        $row['started'] = $start <= $now;
        $row['now'] = $start <= $now && $now < $end;
    }
    return $rows;
}

/** Room of a timetable lesson of the teacher's school (the slot's room, as on T-01), or null. */
function teacher_lesson_room(PDO $db, array $context, int $sessionId): ?string
{
    return teacher_lesson_rooms($db, $context, [$sessionId])[$sessionId] ?? null;
}

/** Rooms of several lessons in two queries, as [session_id => room name]; a lesson without a room is left out. */
function teacher_lesson_rooms(PDO $db, array $context, array $sessionIds): array
{
    $sessionIds = array_values(array_unique(array_map('intval', $sessionIds)));
    if ($sessionIds === []) {
        return [];
    }
    $slots = [];
    $in = implode(',', array_fill(0, count($sessionIds), '?'));
    foreach (school_query($db, "SELECT session_id, timetable_ref FROM verified_class_session WHERE session_id IN ($in)", $sessionIds)->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (preg_match('/\Atimetable-slot:([1-9][0-9]{0,9})\z/', (string) $row['timetable_ref'], $m) === 1) {
            $slots[(int) $m[1]][] = (int) $row['session_id'];
        }
    }
    if ($slots === []) {
        return [];
    }
    $rooms = [];
    $in = implode(',', array_fill(0, count($slots), '?'));
    foreach (school_query($db, "SELECT t.slot_id, r.room_name FROM timetable_slot t JOIN school_room r ON r.room_id=t.room_id AND r.school_id=t.school_id
        WHERE t.school_id=? AND t.slot_id IN ($in)", array_merge([$context['school']], array_keys($slots)))->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if ((string) $row['room_name'] !== '') {
            foreach ($slots[(int) $row['slot_id']] as $session) {
                $rooms[$session] = (string) $row['room_name'];
            }
        }
    }
    return $rooms;
}

/** Status chip of a lesson for lists: words, never colour alone. */
function teacher_lesson_status(array $lesson): array
{
    return match (true) {
        $lesson['state'] === 'finalized' => ['kind' => 'success', 'label' => 'Saved'],
        $lesson['state'] === 'draft' => ['kind' => 'warning', 'label' => 'Not finished'],
        !$lesson['started'] => ['kind' => 'neutral', 'label' => 'Later'],
        default => ['kind' => 'warning', 'label' => 'Not taken'],
    };
}

/**
 * Students with no verified family phone, as a set [student_id => true]. Only the answer leaves the
 * query: no number, name or link of a family is returned (roadmap V2-04: the sign, never the number).
 */
function teacher_no_sms(PDO $db, array $students): array
{
    $students = array_values(array_unique(array_map('intval', $students)));
    if ($students === []) {
        return [];
    }
    $in = implode(',', array_fill(0, count($students), '?'));
    $reachable = school_query($db, "SELECT DISTINCT r.studentID FROM parent_link_requests r
        JOIN parent_relationship_verification pv ON pv.request_id=r.requestID AND pv.decision='approved' AND pv.revoked_at IS NULL
        JOIN studentparenttable l ON l.parentid=r.parentID AND l.studentID=r.studentID
        JOIN usertable g ON g.userID=r.parentID AND g.categoryID=4 AND g.email_verified=1
        WHERE r.status='approved' AND TRIM(g.phone)<>'' AND r.studentID IN ($in)", $students)->fetchAll(PDO::FETCH_COLUMN);
    $reachable = array_flip(array_map('intval', $reachable));
    $none = [];
    foreach ($students as $id) {
        if (!isset($reachable[$id])) {
            $none[$id] = true;
        }
    }
    return $none;
}

/** Facts of one lesson of this teacher at their school; SchoolScopeDenied for any other lesson. */
function teacher_lesson_facts(PDO $db, array $context, int $sessionId): array
{
    $row = school_query($db, 'SELECT v.session_id, v.class_ref, v.subject_ref, v.lesson_label, v.period_label, v.school_day, v.timezone,
            v.starts_at, v.ends_at ' . teacher_lesson_sql() . ' AND v.session_id=?',
        [(int) $context['viewer']['userID'], $context['school'], $sessionId])->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new SchoolScopeDenied();
    }
    return $row;
}

/** Every request and correction of a lesson, newest first, with names (V2-05 attendance_correction). */
function teacher_corrections(PDO $db, int $sessionId): array
{
    return school_query($db, 'SELECT c.correction_id, c.student_id, c.previous_mark, c.requested_mark, c.reason, c.status, c.requested_by,
            c.requested_at, c.decided_at, c.decision_note,
            s.firstName AS student_first, s.surName AS student_last, d.firstName AS decided_first, d.surName AS decided_last,
            q.categoryID AS requested_role
        FROM attendance_correction c
        JOIN usertable s ON s.userID=c.student_id
        JOIN usertable q ON q.userID=c.requested_by
        LEFT JOIN usertable d ON d.userID=c.decided_by
        WHERE c.session_id=? ORDER BY c.requested_at DESC, c.correction_id DESC', [$sessionId])->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * One lesson for T-02: verified_attendance_session() as the teacher, plus class, times, who saved
 * last, requests and the No SMS set. Read inside a transaction because the service locks the lesson.
 */
function teacher_lesson(PDO $db, array $context, int $sessionId): array
{
    $teacher = (int) $context['viewer']['userID'];
    return school_transaction($db, [$teacher], static function () use ($db, $context, $teacher, $sessionId): array {
        $facts = teacher_lesson_facts($db, $context, $sessionId);
        $lesson = verified_attendance_session($db, $sessionId, $teacher, ROLE_TEACHER);
        $head = school_query($db, 'SELECT r.changed_at, r.change_kind, u.firstName, u.surName FROM attendance_session_revision r
            JOIN usertable u ON u.userID=r.changed_by WHERE r.session_id=? ORDER BY r.revision_no DESC LIMIT 1', [$sessionId])->fetch(PDO::FETCH_ASSOC) ?: null;
        $finalized = school_query($db, "SELECT r.changed_at, u.firstName, u.surName FROM attendance_session_revision r
            JOIN usertable u ON u.userID=r.changed_by WHERE r.session_id=? AND r.change_kind='finalized' ORDER BY r.revision_no LIMIT 1",
            [$sessionId])->fetch(PDO::FETCH_ASSOC) ?: null;
        $corrections = teacher_corrections($db, $sessionId);
        $waiting = [];
        foreach ($corrections as $c) {
            if ($c['status'] === 'waiting') {
                $waiting[(int) $c['student_id']] = $c;
            }
        }
        return $facts + $lesson + [
            'head' => $head,
            'finalized_by' => $finalized,
            'corrections' => $corrections,
            'waiting' => $waiting,
            'no_sms' => teacher_no_sms($db, array_column($lesson['roster'], 'student_id')),
            'auto' => teacher_auto_marked($db, $sessionId),
            'today' => $facts['school_day'] === $context['today'],
            'late' => $facts['school_day'] < $context['today'] ? attendance_late_permission($db, $sessionId, $context['today']) : null,
            'day_status' => teacher_day_status($db, (int) $context['school'], $facts['school_day']),
            'complete' => $lesson['roster'] !== [] && !in_array(null, array_column($lesson['roster'], 'mark'), true),
        ];
    });
}

/**
 * Students whose saved mark is an absence confirmed from a T-03 Auto-absence suggestion (absence_suggestion)
 * and still Absent in the latest revision: [student_id => true]. T-02 shows them as "Auto-marked", locked.
 */
function teacher_auto_marked(PDO $db, int $sessionId): array
{
    $ids = school_query($db, "SELECT DISTINCT a.student_id FROM absence_suggestion a
        JOIN attendance_session_mark m ON m.session_id=a.session_id AND m.student_id=a.student_id AND m.mark='absent'
        WHERE a.session_id=? AND m.revision_id=(SELECT r.revision_id FROM attendance_session_revision r WHERE r.session_id=a.session_id
            ORDER BY r.revision_no DESC LIMIT 1)", [$sessionId])->fetchAll(PDO::FETCH_COLUMN);
    return array_fill_keys(array_map('intval', $ids), true);
}

/**
 * One whole-class save. $posted: [student_id => 'present'|'late'|'absent'|''] for exactly the
 * students of the roster ('' keeps a student without a mark). Always a draft, even when every
 * student has a mark: only teacher_finalize_attendance() makes it final. SchoolStateConflict carries
 * one of TEACHER_SAVE_CONFLICTS; nothing is written then. Returns ['revision', 'state', 'marked', 'unmarked'].
 */
function teacher_save_attendance(PDO $db, array $context, int $sessionId, int $expected, array $posted): array
{
    $teacher = (int) $context['viewer']['userID'];
    return school_transaction($db, [$teacher], static function () use ($db, $context, $teacher, $sessionId, $expected, $posted): array {
        $facts = teacher_lesson_facts($db, $context, $sessionId);
        $lesson = verified_attendance_session($db, $sessionId, $teacher, ROLE_TEACHER);
        $marks = [];
        foreach ($lesson['roster'] as $row) {
            $id = $row['student_id'];
            $value = $posted[$id] ?? $posted[(string) $id] ?? null;
            if (!is_string($value) || ($value !== '' && !in_array($value, ATTENDANCE_MARKS, true))) {
                throw new InvalidArgumentException('Every student of the class needs Present, Late, Absent or no mark.');
            }
            $marks[$id] = $value === '' ? null : $value;
        }
        if (count($posted) !== count($marks)) {
            throw new InvalidArgumentException('The marks do not match the class.');
        }
        // An Auto-marked absence is read only on T-02 (frame 120:13105, notes: "Read only until changing it works").
        foreach (teacher_auto_marked($db, $sessionId) as $id => $_) {
            if (array_key_exists($id, $marks)) {
                $marks[$id] = 'absent';
            }
        }
        teacher_assert_writable($db, $context, $facts, $lesson, $expected);
        $unmarked = count(array_filter($marks, static fn(?string $m): bool => $m === null));
        $revision = write_attendance_revision($db, $lesson, $teacher, ROLE_TEACHER, 'draft', $expected, $marks, null);
        return ['revision' => $revision, 'state' => 'draft', 'marked' => count($marks) - $unmarked, 'unmarked' => $unmarked, 'school_day' => $facts['school_day']];
    });
}

/**
 * The explicit confirmation "Make attendance final": the saved draft at revision $expected becomes the
 * final revision with exactly the same marks. Refused while any student has no mark
 * (InvalidArgumentException) or when a save happened in between ('changed'). Returns the mark counts.
 */
function teacher_finalize_attendance(PDO $db, array $context, int $sessionId, int $expected): array
{
    $teacher = (int) $context['viewer']['userID'];
    return school_transaction($db, [$teacher], static function () use ($db, $context, $teacher, $sessionId, $expected): array {
        $facts = teacher_lesson_facts($db, $context, $sessionId);
        $lesson = verified_attendance_session($db, $sessionId, $teacher, ROLE_TEACHER);
        teacher_assert_writable($db, $context, $facts, $lesson, $expected);
        if ($lesson['state'] !== 'draft') {
            throw new SchoolStateConflict('changed');
        }
        if (teacher_day_status($db, (int) $context['school'], $facts['school_day']) !== 'open') {
            throw new SchoolStateConflict('calendar_unconfirmed');
        }
        $marks = array_column($lesson['roster'], 'mark', 'student_id');
        if ($marks === [] || in_array(null, $marks, true)) {
            throw new InvalidArgumentException('Every student needs a mark before attendance is final.');
        }
        $revision = write_attendance_revision($db, $lesson, $teacher, ROLE_TEACHER, 'finalized', $expected, $marks, null);
        $counts = array_count_values($marks);
        return ['revision' => $revision, 'state' => 'finalized', 'marked' => count($marks),
            'present' => $counts['present'] ?? 0, 'late' => $counts['late'] ?? 0, 'absent' => $counts['absent'] ?? 0];
    });
}

/** Classes the teacher has reviewed lessons for: [class_ref => subject label of the newest lesson]. */
function teacher_classes(PDO $db, array $context): array
{
    $rows = school_query($db, 'SELECT v.class_ref, v.lesson_label ' . teacher_lesson_sql() . ' ORDER BY v.class_ref, v.starts_at DESC, v.session_id DESC',
        [(int) $context['viewer']['userID'], $context['school']])->fetchAll(PDO::FETCH_ASSOC);
    $classes = [];
    foreach ($rows as $r) {
        $classes[$r['class_ref']] ??= $r['lesson_label'];
    }
    return $classes;
}

/** SQL: the student r.student_id has a current verified placement at school ? (IB-22: class list outside a lesson). */
function teacher_current_placement_sql(): string
{
    return "EXISTS (SELECT 1 FROM student_school_placement p WHERE p.current_subject_id=r.student_id AND p.school_id=?
            AND p.effective_from<=UTC_TIMESTAMP(6) AND (p.expires_at IS NULL OR p.expires_at>UTC_TIMESTAMP(6)))
        AND NOT EXISTS (SELECT 1 FROM school_authority_reconciliation c WHERE c.open_subject_id=r.student_id AND c.authority_kind='student_placement')";
}

/**
 * T-06: one page of students in the teacher's classes. A class list is the roster of the newest
 * reviewed lesson of that class, limited to students still placed at the school. Each list view is
 * written to student_directory_access. Returns ['rows', 'total', 'page', 'pages', 'class', 'classes'].
 */
function teacher_students(PDO $db, array $context, ?string $class, string $search, string $sort, int $page, string $weekFrom, string $weekTo): array
{
    $teacher = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$teacher], static function () use ($db, $context, $teacher, $school, $class, $search, $sort, $page, $weekFrom, $weekTo): array {
        $classes = teacher_classes($db, $context);
        if ($class !== null && !isset($classes[$class])) {
            $class = null;
        }
        // The newest reviewed lesson of each class (or of the chosen class).
        $latest = school_query($db, 'SELECT v.class_ref, MAX(v.session_id) AS session_id ' . teacher_lesson_sql()
            . ($class !== null ? ' AND v.class_ref=?' : '') . ' AND v.starts_at=(SELECT MAX(w.starts_at) FROM verified_class_session w
                WHERE w.teacher_id=v.teacher_id AND w.scope_id=v.scope_id AND w.class_ref=v.class_ref AND w.revoked_at IS NULL AND w.reviewed_at<=UTC_TIMESTAMP(6))
            GROUP BY v.class_ref', array_merge([$teacher, $school], $class !== null ? [$class] : []))->fetchAll(PDO::FETCH_KEY_PAIR);
        $empty = ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1, 'class' => $class, 'classes' => $classes];
        if ($latest === []) {
            return $empty;
        }
        $sessions = array_map('intval', array_values($latest));
        $in = implode(',', array_fill(0, count($sessions), '?'));
        $people = school_query($db, "SELECT r.student_id, u.firstName AS first_name, u.surName AS last_name, v.class_ref
            FROM verified_class_roster r JOIN verified_class_session v ON v.session_id=r.session_id
            JOIN usertable u ON u.userID=r.student_id AND u.categoryID=5
            WHERE r.session_id IN ($in) AND " . teacher_current_placement_sql(), array_merge($sessions, [$school]))->fetchAll(PDO::FETCH_ASSOC);
        // A student in two of the teacher's classes is one row, with both classes.
        $merged = [];
        foreach ($people as $p) {
            $key = (int) $p['student_id'];
            if (isset($merged[$key])) {
                $merged[$key]['classes'][] = $p['class_ref'];
                sort($merged[$key]['classes']);
                $merged[$key]['class_ref'] = $merged[$key]['classes'][0];
            } else {
                $merged[$key] = $p + ['classes' => [$p['class_ref']]];
            }
        }
        $people = array_values($merged);
        if ($search !== '') {
            $needle = mb_strtolower($search, 'UTF-8');
            $people = array_values(array_filter($people, static fn(array $p): bool =>
                str_contains(mb_strtolower($p['first_name'] . ' ' . $p['last_name'], 'UTF-8'), $needle)));
        }
        usort($people, $sort === 'class'
            ? static fn(array $a, array $b): int => [$a['class_ref'], $a['last_name'], $a['first_name']] <=> [$b['class_ref'], $b['last_name'], $b['first_name']]
            : static fn(array $a, array $b): int => [$a['last_name'], $a['first_name'], $a['class_ref']] <=> [$b['last_name'], $b['first_name'], $b['class_ref']]);
        $total = count($people);
        $pages = max(1, (int) ceil($total / TEACHER_LIST_PAGE));
        $page = min(max(1, $page), $pages);
        $rows = array_slice($people, ($page - 1) * TEACHER_LIST_PAGE, TEACHER_LIST_PAGE);
        $ids = array_map(static fn(array $p): int => (int) $p['student_id'], $rows);
        $week = teacher_week_marks($db, $context, $ids, $weekFrom, $weekTo);
        $noSms = teacher_no_sms($db, $ids);
        foreach ($rows as &$row) {
            $row['student_id'] = (int) $row['student_id'];
            $row['week'] = $week[$row['student_id']] ?? ['lessons' => 0, 'absent' => 0, 'late' => 0];
            $row['no_sms'] = isset($noSms[$row['student_id']]);
        }
        principal_log_directory_access($db, $teacher, $school, 'teacher-roster');
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages, 'class' => $class, 'classes' => $classes];
    });
}

/**
 * Saved marks of the teacher's own started lessons in a range, per student:
 * [student_id => ['lessons', 'absent', 'late']]. A draft counts its saved marks; an unmarked student is not absent.
 */
function teacher_week_marks(PDO $db, array $context, array $students, string $from, string $to): array
{
    if ($students === []) {
        return [];
    }
    $in = implode(',', array_fill(0, count($students), '?'));
    $sql = "SELECT r.student_id, COUNT(*) AS lessons, COALESCE(SUM(m.mark='absent'),0) AS absent, COALESCE(SUM(m.mark='late'),0) AS late
        FROM verified_class_session v
        JOIN organization_school_scope sc ON sc.scope_id=v.scope_id AND sc.current_school_id=sc.school_id AND sc.confirmed_at<=v.reviewed_at
        JOIN verified_class_roster r ON r.session_id=v.session_id AND r.student_id IN ($in)
        LEFT JOIN attendance_session_revision h ON h.session_id=v.session_id
            AND h.revision_no=(SELECT MAX(x.revision_no) FROM attendance_session_revision x WHERE x.session_id=v.session_id)
        LEFT JOIN attendance_session_mark m ON m.revision_id=h.revision_id AND m.student_id=r.student_id
        WHERE v.teacher_id=? AND sc.school_id=? AND v.revoked_at IS NULL AND v.reviewed_at<=UTC_TIMESTAMP(6)" . teacher_assignment_sql() . "
          AND v.school_day BETWEEN ? AND ? AND v.starts_at<=UTC_TIMESTAMP(6)
        GROUP BY r.student_id";
    $out = [];
    foreach (school_query($db, $sql, array_merge($students, [(int) $context['viewer']['userID'], $context['school'], $from, $to]))->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $out[(int) $r['student_id']] = ['lessons' => (int) $r['lessons'], 'absent' => (int) $r['absent'], 'late' => (int) $r['late']];
    }
    return $out;
}

/**
 * T-06 student record: only a student on a roster of this teacher's reviewed lessons who is still
 * placed at the school. Lessons are this teacher's own, in the given range. Logged as a record view.
 */
function teacher_student(PDO $db, array $context, int $student, string $from, string $to): array
{
    $teacher = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$teacher], static function () use ($db, $context, $teacher, $school, $student, $from, $to): array {
        $person = school_query($db, 'SELECT u.userID AS student_id, u.firstName AS first_name, u.surName AS last_name, v.class_ref, v.lesson_label
            FROM verified_class_roster r JOIN verified_class_session v ON v.session_id=r.session_id
            JOIN organization_school_scope sc ON sc.scope_id=v.scope_id AND sc.current_school_id=sc.school_id AND sc.confirmed_at<=v.reviewed_at
            JOIN usertable u ON u.userID=r.student_id AND u.categoryID=5
            WHERE r.student_id=? AND v.teacher_id=? AND sc.school_id=? AND v.revoked_at IS NULL AND v.reviewed_at<=UTC_TIMESTAMP(6)' . teacher_assignment_sql() . '
              AND ' . teacher_current_placement_sql() . '
            ORDER BY v.starts_at DESC, v.session_id DESC LIMIT 1', [$student, $teacher, $school, $school])->fetch(PDO::FETCH_ASSOC);
        if (!$person) {
            throw new SchoolScopeDenied();
        }
        $lessons = school_query($db, "SELECT v.session_id, v.class_ref, v.lesson_label, v.period_label, v.school_day, v.timezone, v.starts_at, v.ends_at,
                h.change_kind, m.mark
            FROM verified_class_session v
            JOIN organization_school_scope sc ON sc.scope_id=v.scope_id AND sc.current_school_id=sc.school_id AND sc.confirmed_at<=v.reviewed_at
            JOIN verified_class_roster r ON r.session_id=v.session_id AND r.student_id=?
            LEFT JOIN attendance_session_revision h ON h.session_id=v.session_id
                AND h.revision_no=(SELECT MAX(x.revision_no) FROM attendance_session_revision x WHERE x.session_id=v.session_id)
            LEFT JOIN attendance_session_mark m ON m.revision_id=h.revision_id AND m.student_id=r.student_id
            WHERE v.teacher_id=? AND sc.school_id=? AND v.revoked_at IS NULL AND v.reviewed_at<=UTC_TIMESTAMP(6)" . teacher_assignment_sql() . "
              AND v.school_day BETWEEN ? AND ? AND v.starts_at<=UTC_TIMESTAMP(6)
            ORDER BY v.starts_at DESC, v.session_id DESC", [$student, $teacher, $school, $from, $to])->fetchAll(PDO::FETCH_ASSOC);
        $counts = ['present' => 0, 'late' => 0, 'absent' => 0];
        foreach ($lessons as $l) {
            if ($l['change_kind'] === 'finalized' || $l['change_kind'] === 'correction') {
                if (isset($counts[$l['mark'] ?? ''])) {
                    ++$counts[$l['mark']];
                }
            }
        }
        $person['student_id'] = (int) $person['student_id'];
        $person['no_sms'] = teacher_no_sms($db, [$student]) !== [];
        principal_log_directory_access($db, $teacher, $school, 'teacher-student');
        return $person + ['lessons' => $lessons, 'counts' => $counts];
    });
}

/** Monday and Friday of the school week that holds $day. */
function teacher_week(string $day): array
{
    $d = new DateTimeImmutable($day);
    $monday = $d->modify('-' . ((int) $d->format('N') - 1) . ' days');
    return [$monday->format('Y-m-d'), $monday->modify('+4 days')->format('Y-m-d')];
}

/** T-01: distinct students and classes on the rosters of the teacher's lessons between two days. */
function teacher_reach(PDO $db, array $context, string $from, string $to): array
{
    $row = school_query($db, 'SELECT COUNT(DISTINCT r.student_id) AS students, COUNT(DISTINCT v.class_ref) AS classes
        FROM verified_class_session v
        JOIN organization_school_scope sc ON sc.scope_id=v.scope_id AND sc.current_school_id=sc.school_id AND sc.confirmed_at<=v.reviewed_at
        JOIN verified_class_roster r ON r.session_id=v.session_id
        WHERE v.teacher_id=? AND sc.school_id=? AND v.revoked_at IS NULL AND v.reviewed_at<=UTC_TIMESTAMP(6) AND v.school_day BETWEEN ? AND ?' . teacher_assignment_sql(),
        [(int) $context['viewer']['userID'], $context['school'], $from, $to])->fetch(PDO::FETCH_ASSOC);
    return ['students' => (int) ($row['students'] ?? 0), 'classes' => (int) ($row['classes'] ?? 0)];
}

/** The first reviewed lesson of the teacher after a school day, or null. */
function teacher_next_lesson(PDO $db, array $context, string $after): ?array
{
    $row = school_query($db, 'SELECT v.session_id, v.period_label, v.school_day, v.timezone, v.starts_at, v.ends_at '
        . teacher_lesson_sql() . ' AND v.school_day>? ORDER BY v.starts_at LIMIT 1',
        [(int) $context['viewer']['userID'], $context['school'], $after])->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * T-01 "Today's lessons, free periods are shown too": the day in period order. Each row is either
 * ['lesson' => $lesson, 'room' => ?string] or ['free' => ['period_label', 'time']]. The periods come from the bell
 * schedule of today's timetable lessons (their timetable slots), else from the school's schedule in force; a lesson
 * period of that schedule with no lesson of the teacher is free. Without a schedule only the lessons are listed.
 */
function teacher_day_plan(PDO $db, array $context, array $lessons): array
{
    require_once __DIR__ . '/bell_schedule.php';
    $slots = [];
    foreach ($lessons as $l) {
        $ref = (string) school_query($db, 'SELECT timetable_ref FROM verified_class_session WHERE session_id=?', [$l['session_id']])->fetchColumn();
        if (preg_match('/\Atimetable-slot:([1-9][0-9]{0,9})\z/', $ref, $m)) {
            $slots[$l['session_id']] = (int) $m[1];
        }
    }
    $rooms = [];
    $schedule = null;
    foreach ($slots as $session => $slot) {
        $row = school_query($db, 'SELECT r.room_name, p.schedule_id FROM timetable_slot t JOIN school_period p ON p.period_id=t.period_id
            LEFT JOIN school_room r ON r.room_id=t.room_id AND r.school_id=t.school_id WHERE t.slot_id=? AND t.school_id=?',
            [$slot, $context['school']])->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $rooms[$session] = $row['room_name'] !== null ? (string) $row['room_name'] : null;
            $schedule ??= (int) $row['schedule_id'];
        }
    }
    if ($schedule === null) {
        $schedule = (int) (bell_schedule_on($db, (int) $context['school'], $context['today'])['schedule_id'] ?? 0) ?: null;
    }
    $rows = array_map(static fn(array $l): array => ['lesson' => $l, 'room' => $rooms[$l['session_id']] ?? null, 'at' => $l['starts_at']], $lessons);
    if ($schedule !== null) {
        $zone = new DateTimeZone($context['timezone']);
        $utc = new DateTimeZone('UTC');
        $bit = 1 << (min(7, (int) (new DateTimeImmutable($context['today']))->format('N')) - 1);
        foreach (bell_periods($db, $schedule) as $p) {
            if ($p['period_kind'] !== 'lesson' || ((int) $p['weekdays'] & $bit) === 0) {
                continue;
            }
            $start = (new DateTimeImmutable($context['today'] . ' ' . $p['starts_time'], $zone))->setTimezone($utc);
            $end = (new DateTimeImmutable($context['today'] . ' ' . $p['ends_time'], $zone))->setTimezone($utc);
            $busy = array_filter($lessons, static fn(array $l): bool => new DateTimeImmutable($l['starts_at'], $utc) < $end
                && new DateTimeImmutable($l['ends_at'], $utc) > $start);
            if ($busy === []) {
                $rows[] = ['free' => ['period_label' => (string) $p['period_label'],
                    'time' => $start->setTimezone($zone)->format('g:i') . '–' . $end->setTimezone($zone)->format('g:i')],
                    'at' => $start->format('Y-m-d H:i:s')];
            }
        }
    }
    usort($rows, static fn(array $a, array $b): int => strcmp($a['at'], $b['at']));
    return $rows;
}
