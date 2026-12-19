<?php
declare(strict_types=1);

/*
 * V2-08 (Claude): the school timetable, teacher assignments and the lessons they generate.
 *
 * Sources, all shared and none duplicated here:
 *  - school year, term and calendar: Codex's academic setup (029, academic_day_status());
 *  - classes and grades: academic_class / academic_grade; subjects: academic_subject_catalogue with a
 *    canonical catalogue_grade_id (academic_timetable_grade_matches());
 *  - rosters: the verified class enrollment only (034, academic_class_roster_on());
 *  - rooms: Codex's confirmed room catalogue (035, academic_rooms()).
 * Claude's tables (041): school_period (confirmed bell periods), teacher_assignment, timetable_slot,
 * timetable_room_share and timetable_audit. Since 043 the periods belong to bell schedules (bell_schedule.php):
 * the school's own schedule or the district default in force on a day, with weekdays per period.
 *
 * A weekly slot generates verified_class_session rows from today through the end of the current term,
 * on every day that is not closed, and only when the class has a verified roster that day. A change
 * ends the slot (ends_before = today) and starts a new one; lessons that have started, or that hold
 * attendance or a correction, are never revoked. Every write serialises on the school's scope row and
 * checks the version the editor saw, so two editors cannot overwrite each other.
 */

require_once __DIR__ . '/attendance_session.php';
require_once __DIR__ . '/academic_enrollment.php';
require_once __DIR__ . '/school_teachers.php';
require_once __DIR__ . '/bell_schedule.php';

const TIMETABLE_DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday'];

/** A refused timetable change the editor can act on. $kind names the rule; the message is for people. */
final class TimetableConflict extends RuntimeException
{
    public function __construct(public readonly string $kind, string $message, public readonly array $detail = [])
    {
        parent::__construct($message);
    }
}

function timetable_zone(): DateTimeZone
{
    return new DateTimeZone(date_default_timezone_get());
}

function timetable_today(): string
{
    return (new DateTimeImmutable('now', timetable_zone()))->format('Y-m-d');
}

/** "Monday 21 December" style date for messages. */
function timetable_day_label(string $day): string
{
    return (new DateTimeImmutable($day))->format('l j F');
}

/** Newest timetable change of the school: the version an editor saw. */
function timetable_version(PDO $db, int $school): int
{
    return (int) school_query($db, 'SELECT COALESCE(MAX(audit_id),0) FROM timetable_audit WHERE school_id=?', [$school])->fetchColumn();
}

/** The current school year covering $day, with the term that holds it (term may be null). */
function timetable_year(PDO $db, int $school, string $day): ?array
{
    $year = school_query($db, "SELECT y.year_id, y.year_name, y.begins, y.ends, s.organization_id
        FROM organization_school_scope s
        JOIN academic_year y ON y.organization_id=s.organization_id AND y.status='current' AND ? BETWEEN y.begins AND y.ends
        WHERE s.current_school_id=? AND s.confirmed_at<=UTC_TIMESTAMP(6)", [$day, $school])->fetch(PDO::FETCH_ASSOC);
    if (!$year) {
        return null;
    }
    $term = school_query($db, 'SELECT term_id, term_name, begins, ends FROM academic_term WHERE year_id=? AND ? BETWEEN begins AND ends
        ORDER BY begins LIMIT 1', [$year['year_id'], $day])->fetch(PDO::FETCH_ASSOC);
    return $year + ['term' => $term ?: null];
}

/** Lesson periods of the bell schedule in force on $day (school's own or district default), in time order. */
function timetable_periods(PDO $db, int $school, string $day): array
{
    return bell_lesson_periods_on($db, $school, $day);
}

/** Teachers the principal may assign: verified, dated school membership only (school_teachers.php, Codex migration 037). */
function timetable_teachers(PDO $db, int $school, string $day): array
{
    return school_query($db, 'SELECT u.userID AS teacher_id, u.firstName AS first_name, u.surName AS last_name FROM usertable u
        WHERE ' . timetable_teacher_sql() . ' ORDER BY u.surName, u.firstName, u.userID', timetable_teacher_params($school, $day))->fetchAll(PDO::FETCH_ASSOC);
}

function timetable_teacher_name(array $row): string
{
    $name = trim(trim((string) ($row['first_name'] ?? '')) . ' ' . trim((string) ($row['last_name'] ?? '')));
    return $name !== '' ? $name : 'Name not recorded';
}

/** Classes of the current year with the number of students holding a verified class place on $day. */
function timetable_classes(PDO $db, int $school, int $year, string $day): array
{
    return school_query($db, 'SELECT c.class_id, c.class_name, c.grade_id, g.grade_name,
            (SELECT COUNT(DISTINCT e.placement_period_id) FROM verified_class_enrollment e WHERE e.class_id=c.class_id
               AND e.revoked_at IS NULL AND e.begins_on<=? AND (e.ends_before IS NULL OR e.ends_before>?)) AS students
        FROM academic_class c JOIN academic_grade g ON g.grade_id=c.grade_id
        WHERE c.school_id=? AND c.year_id=? AND c.archived_at IS NULL ORDER BY g.display_order, c.class_name, c.class_id',
        [$day, $day, $school, $year])->fetchAll(PDO::FETCH_ASSOC);
}

/** Subjects of the school that name a canonical grade; legacy-only subjects cannot be timetabled. */
function timetable_subjects(PDO $db, int $school): array
{
    return school_query($db, 'SELECT subject_id, subject_name, subject_code, catalogue_grade_id FROM academic_subject_catalogue
        WHERE school_id=? AND archived_at IS NULL AND catalogue_grade_id IS NOT NULL ORDER BY subject_name, subject_id',
        [$school])->fetchAll(PDO::FETCH_ASSOC);
}

/** Confirmed rooms in use, through Codex's school-scoped read. */
function timetable_rooms(PDO $db, int $school, int $actor): array
{
    return array_values(array_filter(academic_rooms($db, $school, $actor, ROLE_PRINCIPAL), static fn(array $r): bool => $r['archived_at'] === null));
}

/** Assignments in force on or after $day: teacher, subject and class names included. */
function timetable_assignments(PDO $db, int $school, string $day, ?int $teacher = null): array
{
    $rows = school_query($db, 'SELECT a.assignment_id, a.teacher_id, a.subject_id, a.class_id, a.first_day, a.last_day,
            s.subject_name, c.class_name, u.firstName AS first_name, u.surName AS last_name
        FROM teacher_assignment a JOIN academic_subject_catalogue s ON s.subject_id=a.subject_id
        JOIN academic_class c ON c.class_id=a.class_id JOIN usertable u ON u.userID=a.teacher_id
        WHERE a.school_id=? AND (a.last_day IS NULL OR a.last_day>=?)' . ($teacher !== null ? ' AND a.teacher_id=?' : '') . '
        ORDER BY s.subject_name, c.class_name, a.first_day', array_merge([$school, $day], $teacher !== null ? [$teacher] : []))->fetchAll(PDO::FETCH_ASSOC);
    return array_map(static fn(array $r): array => $r + ['teacher_name' => timetable_teacher_name($r)], $rows);
}

/** Slots in force on $day (or starting later), with everything a cell or the panel shows. */
function timetable_slots(PDO $db, int $school, string $day): array
{
    $rows = school_query($db, "SELECT t.slot_id, t.weekday, t.period_id, t.room_id, t.first_day, t.ends_before, t.assignment_id,
            a.teacher_id, a.subject_id, a.class_id, a.last_day AS assignment_last_day, s.subject_name, c.class_name,
            u.firstName AS first_name, u.surName AS last_name, p.period_label, p.starts_time, p.ends_time,
            r.room_name, r.places, r.archived_at AS room_archived_at,
            (SELECT h.share_id FROM timetable_room_share h WHERE h.slot_id=t.slot_id AND h.ended_at IS NULL AND h.last_day>=?
               ORDER BY h.share_id DESC LIMIT 1) AS share_id
        FROM timetable_slot t JOIN teacher_assignment a ON a.assignment_id=t.assignment_id
        JOIN academic_subject_catalogue s ON s.subject_id=a.subject_id JOIN academic_class c ON c.class_id=a.class_id
        JOIN usertable u ON u.userID=a.teacher_id JOIN school_period p ON p.period_id=t.period_id
        LEFT JOIN school_room r ON r.school_id=t.school_id AND r.room_id=t.room_id
        WHERE t.school_id=? AND t.first_day<=? AND (t.ends_before IS NULL OR t.ends_before>?) AND (a.last_day IS NULL OR a.last_day>=?)
        ORDER BY t.weekday, p.starts_time, c.class_name", [$day, $school, $day, $day, $day])->fetchAll(PDO::FETCH_ASSOC);
    return array_map(static fn(array $r): array => $r + ['teacher_name' => timetable_teacher_name($r)], $rows);
}

/**
 * Lessons that need a decision: a room that was archived, or two lessons in one room at one time
 * without a shared-use approval in force (for example after an approval ended).
 */
function timetable_decisions(array $slots): array
{
    $decisions = [];
    $byRoom = [];
    foreach ($slots as $s) {
        if ($s['room_id'] === null) {
            continue;
        }
        if ($s['room_archived_at'] !== null) {
            $decisions[$s['slot_id']] = ['slot' => $s, 'kind' => 'room_archived', 'text' => $s['room_name'] . ' is no longer in use.'];
            continue;
        }
        $byRoom[$s['room_id'] . ':' . $s['weekday'] . ':' . $s['period_id']][] = $s;
    }
    foreach ($byRoom as $group) {
        if (count($group) < 2) {
            continue;
        }
        // The lesson planned first holds the room; each later one needs a shared-use approval in force.
        usort($group, static fn(array $a, array $b): int => (int) $a['slot_id'] <=> (int) $b['slot_id']);
        foreach (array_slice($group, 1) as $s) {
            if ($s['share_id'] === null) {
                $decisions[$s['slot_id']] = ['slot' => $s, 'kind' => 'room_clash',
                    'text' => $s['room_name'] . ' holds ' . count($group) . ' lessons in ' . $s['period_label'] . ' on ' . TIMETABLE_DAYS[(int) $s['weekday']] . '.'];
            }
        }
    }
    return array_values($decisions);
}

/** Students of a class with a verified class place on $day. */
function timetable_class_size(PDO $db, int $class, string $day): int
{
    return (int) school_query($db, 'SELECT COUNT(DISTINCT placement_period_id) FROM verified_class_enrollment WHERE class_id=?
        AND revoked_at IS NULL AND begins_on<=? AND (ends_before IS NULL OR ends_before>?)', [$class, $day, $day])->fetchColumn();
}

/**
 * Run one timetable change: the principal's verified school, the scope row locked (one editor at a
 * time per school), the version they saw, and the current year. $op gets [scope, year, today, actor].
 */
function timetable_write(PDO $db, array $context, int $version, callable $op): mixed
{
    $actor = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$actor], static function () use ($db, $actor, $school, $version, $op): mixed {
        verified_record_scope($db, $actor, ROLE_PRINCIPAL, $school);
        if (!school_query($db, 'SELECT 1 FROM usertable WHERE userID=? AND account_disabled=0', [$actor])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
        $scope = school_query($db, 'SELECT scope_id, organization_id FROM organization_school_scope
            WHERE current_school_id=? AND confirmed_at<=UTC_TIMESTAMP(6) FOR UPDATE', [$school])->fetch(PDO::FETCH_ASSOC);
        if (!$scope) {
            throw new SchoolScopeDenied();
        }
        if (timetable_version($db, $school) !== $version) {
            throw new TimetableConflict('stale', 'The timetable changed while you were editing. Look at the latest timetable and make your change again.');
        }
        $today = timetable_today();
        $year = timetable_year($db, $school, $today);
        if ($year === null) {
            throw new TimetableConflict('no_year', 'The school year is not set up yet, so the timetable cannot change. The district office sets it up.');
        }
        return $op(['scope_id' => (int) $scope['scope_id'], 'school' => $school], $year, $today, $actor);
    });
}

function timetable_audit(PDO $db, int $school, int $actor, string $action, int $entity, array $detail): void
{
    school_query($db, 'INSERT INTO timetable_audit(school_id,actor_id,action,entity_id,detail,occurred_at) VALUES (?,?,?,?,?,UTC_TIMESTAMP(6))',
        [$school, $actor, $action, $entity, json_encode($detail, JSON_THROW_ON_ERROR)]);
}

function timetable_input_id(array $input, string $key, string $message): int
{
    $id = auth_positive_id($input[$key] ?? null);
    if ($id === null) {
        throw new InvalidArgumentException($message);
    }
    return $id;
}

function timetable_input_day(mixed $value, string $message): string
{
    if (is_string($value) && preg_match('#\A(\d{2})/(\d{2})/(\d{4})\z#', $value, $m)) {
        $value = $m[3] . '-' . $m[1] . '-' . $m[2];
    }
    $day = is_string($value) ? DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
    if (!$day || $day->format('Y-m-d') !== $value) {
        throw new InvalidArgumentException($message);
    }
    return $value;
}

/** Revoke lessons of a slot from $from on that have not started and hold no attendance or correction. */
function timetable_revoke_future(PDO $db, int $slot, string $from, ?string $onlyDay = null): int
{
    $stmt = school_query($db, "UPDATE verified_class_session v SET v.revoked_at=UTC_TIMESTAMP(6)
        WHERE v.timetable_ref=? AND v.school_day>=? AND v.revoked_at IS NULL AND v.starts_at>UTC_TIMESTAMP(6)"
        . ($onlyDay !== null ? ' AND v.school_day=?' : '') . "
          AND NOT EXISTS(SELECT 1 FROM attendance_session_revision h WHERE h.session_id=v.session_id)
          AND NOT EXISTS(SELECT 1 FROM attendance_correction c WHERE c.session_id=v.session_id)",
        array_merge(['timetable-slot:' . $slot, $from], $onlyDay !== null ? [$onlyDay] : []));
    return $stmt->rowCount();
}

/**
 * Generate the lessons of one slot from $from (except $skipDays) through the end of the current term (or the slot's or
 * assignment's end). Skips closed days and lessons that already exist or have started. Refuses when the
 * class has no verified roster on a lesson day, or when the teacher, class or any student already has
 * a lesson at that time. Returns the number of lessons created.
 */
function timetable_generate(PDO $db, array $scope, array $year, int $slotId, int $actor, string $from, array $skipDays = []): int
{
    $slot = school_query($db, 'SELECT t.*, a.teacher_id, a.class_id, a.subject_id, a.last_day AS assignment_last_day,
            p.period_label, p.starts_time, p.ends_time, p.weekdays, b.ends_before AS schedule_ends_before, s.subject_name, c.class_name
        FROM timetable_slot t JOIN teacher_assignment a ON a.assignment_id=t.assignment_id
        JOIN school_period p ON p.period_id=t.period_id JOIN bell_schedule b ON b.schedule_id=p.schedule_id JOIN academic_subject_catalogue s ON s.subject_id=a.subject_id
        JOIN academic_class c ON c.class_id=a.class_id WHERE t.slot_id=?', [$slotId])->fetch(PDO::FETCH_ASSOC);
    if (!$slot) {
        throw new SchoolScopeDenied();
    }
    if ($year['term'] === null) {
        throw new TimetableConflict('no_term', 'Today is not in a term of the school calendar, so no lessons can be planned. The district office sets the terms.');
    }
    $ends = [$year['term']['ends'], $year['ends']];
    if ($slot['ends_before'] !== null) {
        $ends[] = (new DateTimeImmutable($slot['ends_before']))->modify('-1 day')->format('Y-m-d');
    }
    if ($slot['assignment_last_day'] !== null) {
        $ends[] = $slot['assignment_last_day'];
    }
    if ($slot['schedule_ends_before'] !== null) {
        $ends[] = (new DateTimeImmutable($slot['schedule_ends_before']))->modify('-1 day')->format('Y-m-d');
    }
    $last = min($ends);
    $start = max($from, $slot['first_day']);
    $zone = timetable_zone();
    $utc = new DateTimeZone('UTC');
    $now = new DateTimeImmutable('now', $utc);
    $school = (int) $scope['school'];
    $classRef = 'academic-class:' . $slot['class_id'];
    $created = 0;
    for ($d = new DateTimeImmutable($start); $d->format('Y-m-d') <= $last; $d = $d->modify('+1 day')) {
        $day = $d->format('Y-m-d');
        if ((int) $d->format('N') !== (int) $slot['weekday'] || !bell_has_day((int) $slot['weekdays'], (int) $slot['weekday']) || in_array($day, $skipDays, true) || academic_day_status($db, $school, $day) === 'closed') {
            continue;
        }
        if (school_query($db, 'SELECT 1 FROM verified_class_session WHERE timetable_ref=? AND school_day=? AND revoked_at IS NULL',
            ['timetable-slot:' . $slotId, $day])->fetchColumn()) {
            continue;
        }
        $begins = new DateTimeImmutable($day . ' ' . $slot['starts_time'], $zone);
        $finish = new DateTimeImmutable($day . ' ' . $slot['ends_time'], $zone);
        if ($begins <= $now) {
            continue;
        }
        $roster = academic_class_roster_on($db, $school, (int) $slot['class_id'], $day, $begins);
        if ($roster === []) {
            throw new TimetableConflict('no_roster', 'Class ' . $slot['class_name'] . ' has no students with a verified class place on '
                . timetable_day_label($day) . ', so its lessons cannot be planned. The school office adds students to the class.');
        }
        $from6 = $begins->setTimezone($utc)->format('Y-m-d H:i:s');
        $to6 = $finish->setTimezone($utc)->format('Y-m-d H:i:s');
        $ids = array_column($roster, 'student_id');
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $clash = school_query($db, "SELECT v.teacher_id=? AS teacher, v.class_ref=? AS class FROM verified_class_session v
            WHERE v.scope_id=? AND v.revoked_at IS NULL AND v.reviewed_at IS NOT NULL AND v.starts_at<? AND v.ends_at>?
              AND (v.teacher_id=? OR v.class_ref=? OR EXISTS(SELECT 1 FROM verified_class_roster r WHERE r.session_id=v.session_id AND r.student_id IN ($marks)))
            LIMIT 1", array_merge([$slot['teacher_id'], $classRef, $scope['scope_id'], $to6, $from6, $slot['teacher_id'], $classRef], $ids))->fetch(PDO::FETCH_ASSOC);
        if ($clash) {
            $when = $slot['period_label'] . ' on ' . timetable_day_label($day);
            throw new TimetableConflict('lesson_clash', match (true) {
                (bool) $clash['teacher'] => 'The teacher already has a lesson in ' . $when . '. Choose another period.',
                (bool) $clash['class'] => 'Class ' . $slot['class_name'] . ' already has a lesson in ' . $when . '. Choose another period.',
                default => 'Some students of Class ' . $slot['class_name'] . ' already have a lesson in ' . $when . '. Choose another period.',
            });
        }
        try {
            school_query($db, 'INSERT INTO verified_class_session(scope_id,teacher_id,class_ref,subject_ref,lesson_label,period_label,
                school_day,timezone,starts_at,ends_at,calendar_ref,timetable_ref,assignment_ref,reviewed_by,reviewed_at)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP(6))', [$scope['scope_id'], $slot['teacher_id'], $classRef,
                'academic-subject:' . $slot['subject_id'], $slot['subject_name'], $slot['period_label'], $day, $zone->getName(),
                $from6, $to6, 'academic-year:' . $year['year_id'], 'timetable-slot:' . $slotId, 'teacher-assignment:' . $slot['assignment_id'], $actor]);
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') {
                throw new TimetableConflict('lesson_clash', 'Class ' . $slot['class_name'] . ' already has a lesson in '
                    . $slot['period_label'] . ' on ' . timetable_day_label($day) . '. Choose another period.');
            }
            throw $error;
        }
        $session = (int) $db->lastInsertId();
        foreach ($roster as $r) {
            school_query($db, 'INSERT INTO verified_class_roster(session_id,student_id,placement_period_id,enrollment_ref) VALUES (?,?,?,?)',
                [$session, $r['student_id'], $r['placement_period_id'], $r['enrollment_ref']]);
        }
        ++$created;
    }
    return $created;
}

/** Validate a lesson form against the year: [assignment row, period row, room row|null, weekday]. */
function timetable_lesson_input(PDO $db, int $school, array $year, string $today, array $input, int $actor): array
{
    $subject = timetable_input_id($input, 'subject', 'Choose a subject.');
    $teacher = timetable_input_id($input, 'teacher', 'Choose a teacher.');
    $class = timetable_input_id($input, 'class', 'Choose a class.');
    $period = timetable_input_id($input, 'period', 'Choose a period.');
    $weekday = auth_positive_id($input['day'] ?? null);
    if ($weekday === null || $weekday > 5) {
        throw new InvalidArgumentException('Choose a day from Monday to Friday.');
    }
    $room = null;
    if (($input['room'] ?? '') !== '') {
        $roomId = timetable_input_id($input, 'room', 'Choose a room from the list.');
        foreach (timetable_rooms($db, $school, $actor) as $r) {
            if ((int) $r['room_id'] === $roomId) {
                $room = $r;
            }
        }
        if ($room === null) {
            throw new InvalidArgumentException('Choose a room from the list.');
        }
    }
    $periodRow = null;
    foreach (timetable_periods($db, $school, $today) as $p) {
        if ((int) $p['period_id'] === $period) {
            $periodRow = $p;
        }
    }
    if ($periodRow === null) {
        throw new InvalidArgumentException('Choose a period from the list.');
    }
    if (!bell_has_day((int) $periodRow['weekdays'], $weekday)) {
        throw new InvalidArgumentException($periodRow['period_label'] . ' is not on ' . TIMETABLE_DAYS[$weekday] . ' in the bell periods. Choose another period or day.');
    }
    if (!school_query($db, 'SELECT 1 FROM academic_class WHERE class_id=? AND school_id=? AND year_id=? AND archived_at IS NULL',
        [$class, $school, $year['year_id']])->fetchColumn()) {
        throw new InvalidArgumentException('Choose a class from the list.');
    }
    if (!academic_timetable_grade_matches($db, $school, $class, $subject)) {
        throw new InvalidArgumentException('This subject is not taught in the grade of this class. Choose another subject or class.');
    }
    $assignment = school_query($db, 'SELECT a.*, s.subject_name, c.class_name, u.firstName AS first_name, u.surName AS last_name
        FROM teacher_assignment a JOIN academic_subject_catalogue s ON s.subject_id=a.subject_id JOIN academic_class c ON c.class_id=a.class_id
        JOIN usertable u ON u.userID=a.teacher_id
        WHERE a.school_id=? AND a.teacher_id=? AND a.subject_id=? AND a.class_id=? AND a.first_day<=? AND (a.last_day IS NULL OR a.last_day>=?)
        ORDER BY a.assignment_id DESC LIMIT 1', [$school, $teacher, $subject, $class, $today, $today])->fetch(PDO::FETCH_ASSOC);
    if (!$assignment || !school_query($db, 'SELECT 1 FROM usertable u WHERE u.userID=? AND ' . timetable_teacher_sql(), [$teacher, ...timetable_teacher_params($school, $today)])->fetchColumn()) {
        throw new TimetableConflict('not_assigned', 'This teacher is not assigned to this subject in this class. Assign it on the teacher\'s record first.');
    }
    return [$assignment, $periodRow, $room, $weekday];
}

/**
 * Refuse a teacher, class or room clash with another slot in force. A room clash may be shared only when
 * the room is confirmed for shared use and both classes fit (owner decision 2026-12-18). Returns true
 * when the lesson shares the room, so the shared-use approval is recorded only then.
 */
function timetable_slot_clash(PDO $db, int $school, string $today, array $assignment, array $period, ?array $room, int $weekday, ?int $except, bool $shareRoom): bool
{
    $others = array_filter(timetable_slots($db, $school, $today), static fn(array $s): bool =>
        (int) $s['weekday'] === $weekday && (int) $s['period_id'] === (int) $period['period_id'] && (int) $s['slot_id'] !== $except);
    $when = $period['period_label'] . ' on ' . TIMETABLE_DAYS[$weekday];
    foreach ($others as $s) {
        if ((int) $s['teacher_id'] === (int) $assignment['teacher_id']) {
            throw new TimetableConflict('teacher', timetable_teacher_name($assignment) . ' already teaches Class ' . $s['class_name'] . ' in ' . $when . '. Choose another period.');
        }
        if ((int) $s['class_id'] === (int) $assignment['class_id']) {
            throw new TimetableConflict('class', 'Class ' . $s['class_name'] . ' already has ' . $s['subject_name'] . ' in ' . $when . '. Choose another period.');
        }
    }
    if ($room === null) {
        return false;
    }
    $size = timetable_class_size($db, (int) $assignment['class_id'], $today);
    $inRoom = array_values(array_filter($others, static fn(array $s): bool => (int) $s['room_id'] === (int) $room['room_id']));
    if ($inRoom === []) {
        if ($size > (int) $room['places']) {
            throw new TimetableConflict('places', $room['room_name'] . ' has ' . $room['places'] . ' places, and Class ' . $assignment['class_name']
                . ' has ' . $size . ' students. Choose a larger room.');
        }
        return false;
    }
    $together = $size;
    foreach ($inRoom as $s) {
        $together += timetable_class_size($db, (int) $s['class_id'], $today);
    }
    if (!$shareRoom) {
        throw new TimetableConflict('room', $room['room_name'] . ' is already in use in ' . $when . ' by Class ' . $inRoom[0]['class_name'] . '.',
            ['room' => $room, 'with' => $inRoom[0], 'together' => $together]);
    }
    if ((int) ($room['shared_use_allowed'] ?? 0) !== 1) {
        // Eligibility is part of the confirmed room record (Codex, migration 036); a dated approval is still required on top.
        throw new TimetableConflict('room', $room['room_name'] . ' is not confirmed for shared use. Choose another room.');
    }
    if ($together > (int) $room['places']) {
        throw new TimetableConflict('places', $room['room_name'] . ' has ' . $room['places'] . ' places, and the classes together have '
            . $together . ' students. Choose another room.');
    }
    return true;
}

/** Shared-use approval from the dialog: reason, first day and last day. */
function timetable_share_input(array $input, string $today, string $yearEnds): array
{
    $reason = $input['share_reason'] ?? null;
    if (!is_string($reason) || trim($reason) === '' || mb_strlen(trim($reason)) > 240) {
        throw new InvalidArgumentException('Say why the room is shared, in up to 240 characters.');
    }
    $first = timetable_input_day($input['share_first'] ?? null, 'Enter the first day as MM/DD/YYYY.');
    $last = timetable_input_day($input['share_last'] ?? null, 'Enter the last day as MM/DD/YYYY.');
    if ($first < $today || $last < $first) {
        throw new InvalidArgumentException('The shared use starts today or later and ends on or after its first day.');
    }
    if ($last > $yearEnds) {
        throw new InvalidArgumentException('The last day must be inside the school year, which ends on ' . (new DateTimeImmutable($yearEnds))->format('m/d/Y') . '.');
    }
    return [trim($reason), $first, $last];
}

/**
 * Add a lesson ($slot null) or change one. With $input['share'] = '1' a room clash is allowed as
 * shared use, recorded with its reason and dates. Returns ['slot' => id, 'lessons' => created].
 */
function timetable_save_lesson(PDO $db, array $context, ?int $slot, array $input, int $version): array
{
    return timetable_write($db, $context, $version, static function (array $scope, array $year, string $today, int $actor) use ($db, $slot, $input): array {
        $school = $scope['school'];
        [$assignment, $period, $room, $weekday] = timetable_lesson_input($db, $school, $year, $today, $input, $actor);
        $share = ($input['share'] ?? null) === '1' && $room !== null;
        $shareFacts = $share ? timetable_share_input($input, $today, (string) $year['ends']) : null;
        $old = null;
        if ($slot !== null) {
            $old = school_query($db, 'SELECT * FROM timetable_slot WHERE slot_id=? AND school_id=? AND (ends_before IS NULL OR ends_before>?) FOR UPDATE',
                [$slot, $school, $today])->fetch(PDO::FETCH_ASSOC);
            if (!$old) {
                throw new TimetableConflict('gone', 'This lesson was already removed or changed. Look at the latest timetable.');
            }
        }
        $shared = timetable_slot_clash($db, $school, $today, $assignment, $period, $room, $weekday, $slot, $share);
        if ($old !== null) {
            // The old slot ends today: its lessons from today that have not started and hold no record go.
            school_query($db, 'UPDATE timetable_slot SET ends_before=?, ended_by=?, ended_at=UTC_TIMESTAMP(6) WHERE slot_id=?',
                [max($today, $old['first_day']), $actor, $slot]);
            timetable_revoke_future($db, $slot, $today);
            bell_end_moved_copies($db, $slot, $actor);
            // A day whose old lesson stays (started, or holding a record) keeps it instead of a second one.
            $keptDays = school_query($db, 'SELECT school_day FROM verified_class_session WHERE timetable_ref=? AND school_day>=? AND revoked_at IS NULL',
                ['timetable-slot:' . $slot, $today])->fetchAll(PDO::FETCH_COLUMN);
        }
        school_query($db, 'INSERT INTO timetable_slot(school_id,year_id,assignment_id,weekday,period_id,room_id,first_day,created_by,created_at)
            VALUES (?,?,?,?,?,?,?,?,UTC_TIMESTAMP(6))', [$school, $year['year_id'], $assignment['assignment_id'], $weekday,
            $period['period_id'], $room['room_id'] ?? null, $today, $actor]);
        $new = (int) $db->lastInsertId();
        if ($shareFacts !== null && $shared) {
            [$reason, $first, $last] = $shareFacts;
            school_query($db, 'INSERT INTO timetable_room_share(school_id,room_id,slot_id,reason,first_day,last_day,approved_by,approved_at)
                VALUES (?,?,?,?,?,?,?,UTC_TIMESTAMP(6))', [$school, $room['room_id'], $new, $reason, $first, $last, $actor]);
            timetable_audit($db, $school, $actor, 'share_room', (int) $db->lastInsertId(), ['slot' => $new, 'room' => (int) $room['room_id'],
                'first_day' => $first, 'last_day' => $last]);
        }
        $created = timetable_generate($db, $scope, $year, $new, $actor, $today, $keptDays ?? []);
        $scheduleEnds = school_query($db, 'SELECT b.ends_before FROM school_period p JOIN bell_schedule b ON b.schedule_id=p.schedule_id WHERE p.period_id=?',
            [$period['period_id']])->fetchColumn();
        if (is_string($scheduleEnds)) {
            bell_move_lessons($db, $school, $scheduleEnds, $actor);
        }
        timetable_audit($db, $school, $actor, $old === null ? 'add_lesson' : 'change_lesson', $new, ['previous' => $slot,
            'assignment' => (int) $assignment['assignment_id'], 'weekday' => $weekday, 'period' => (int) $period['period_id'],
            'room' => $room !== null ? (int) $room['room_id'] : null, 'lessons' => $created]);
        return ['slot' => $new, 'lessons' => $created, 'name' => $assignment['subject_name'] . ', Class ' . $assignment['class_name'],
            'when' => $period['period_label'] . ' on ' . TIMETABLE_DAYS[$weekday]];
    });
}

/** Remove a weekly lesson from today. Lessons that started or hold a record stay. */
function timetable_remove_lesson(PDO $db, array $context, int $slot, int $version): int
{
    return timetable_write($db, $context, $version, static function (array $scope, array $year, string $today, int $actor) use ($db, $slot): int {
        $old = school_query($db, 'SELECT * FROM timetable_slot WHERE slot_id=? AND school_id=? AND (ends_before IS NULL OR ends_before>?) FOR UPDATE',
            [$slot, $scope['school'], $today])->fetch(PDO::FETCH_ASSOC);
        if (!$old) {
            throw new TimetableConflict('gone', 'This lesson was already removed or changed. Look at the latest timetable.');
        }
        school_query($db, 'UPDATE timetable_slot SET ends_before=?, ended_by=?, ended_at=UTC_TIMESTAMP(6) WHERE slot_id=?',
            [max($today, $old['first_day']), $actor, $slot]);
        school_query($db, 'UPDATE timetable_room_share SET ended_by=?, ended_at=UTC_TIMESTAMP(6) WHERE slot_id=? AND ended_at IS NULL', [$actor, $slot]);
        $revoked = timetable_revoke_future($db, $slot, $today);
        bell_end_moved_copies($db, $slot, $actor);
        timetable_audit($db, $scope['school'], $actor, 'remove_lesson', $slot, ['revoked' => $revoked]);
        return $revoked;
    });
}

/** End a shared-use approval now; the lessons stay and the clash shows as needing a decision. */
function timetable_end_share(PDO $db, array $context, int $share, int $version): void
{
    timetable_write($db, $context, $version, static function (array $scope, array $year, string $today, int $actor) use ($db, $share): void {
        $done = school_query($db, 'UPDATE timetable_room_share SET ended_by=?, ended_at=UTC_TIMESTAMP(6), last_day=GREATEST(first_day,?)
            WHERE share_id=? AND school_id=? AND ended_at IS NULL', [$actor, $today, $share, $scope['school']])->rowCount();
        if ($done !== 1) {
            throw new TimetableConflict('gone', 'This shared use already ended.');
        }
        timetable_audit($db, $scope['school'], $actor, 'end_share', $share, []);
    });
}

/**
 * Bring generated lessons in line with the calendar: lessons on days that are now closed go (if
 * they hold no record), and missing lessons are added through the current term. Returns counts.
 */
function timetable_sync(PDO $db, array $context, int $version): array
{
    return timetable_write($db, $context, $version, static function (array $scope, array $year, string $today, int $actor) use ($db): array {
        $revoked = 0;
        $days = school_query($db, "SELECT DISTINCT v.school_day FROM verified_class_session v JOIN timetable_slot t
                ON v.timetable_ref=CONCAT('timetable-slot:',t.slot_id)
            WHERE t.school_id=? AND v.school_day>=? AND v.revoked_at IS NULL", [$scope['school'], $today])->fetchAll(PDO::FETCH_COLUMN);
        foreach ($days as $day) {
            if (academic_day_status($db, $scope['school'], $day) === 'closed') {
                foreach (school_query($db, 'SELECT slot_id FROM timetable_slot WHERE school_id=?', [$scope['school']])->fetchAll(PDO::FETCH_COLUMN) as $slot) {
                    $revoked += timetable_revoke_future($db, (int) $slot, $today, $day);
                }
            }
        }
        $created = 0;
        foreach (timetable_slots($db, $scope['school'], $today) as $s) {
            $created += timetable_generate($db, $scope, $year, (int) $s['slot_id'], $actor, $today);
        }
        timetable_audit($db, $scope['school'], $actor, 'sync', 0, ['revoked' => $revoked, 'created' => $created]);
        return ['revoked' => $revoked, 'created' => $created];
    });
}

/**
 * Lesson days the calendar reopened. Codex's calendar write revokes future lessons when a day closes
 * (7dab71b) but never adds them back when it opens again; those are revoked future lessons of a slot
 * still in force on a day that is not closed now and has no lesson in that slot. Returns the days, sorted.
 */
function timetable_calendar_gaps(PDO $db, int $school): array
{
    $rows = school_query($db, "SELECT DISTINCT v.school_day FROM verified_class_session v
        JOIN timetable_slot t ON v.timetable_ref=CONCAT('timetable-slot:',t.slot_id)
        JOIN teacher_assignment a ON a.assignment_id=t.assignment_id
        JOIN school_period p ON p.period_id=t.period_id JOIN bell_schedule b ON b.schedule_id=p.schedule_id
        WHERE t.school_id=? AND v.revoked_at IS NOT NULL AND v.starts_at>UTC_TIMESTAMP(6)
          AND t.first_day<=v.school_day AND (t.ends_before IS NULL OR t.ends_before>v.school_day)
          AND (a.last_day IS NULL OR a.last_day>=v.school_day) AND (b.ends_before IS NULL OR b.ends_before>v.school_day)
          AND b.cancelled_at IS NULL
          AND NOT EXISTS(SELECT 1 FROM attendance_session_revision r WHERE r.session_id=v.session_id)
          AND NOT EXISTS(SELECT 1 FROM verified_class_session w WHERE w.timetable_ref=v.timetable_ref AND w.school_day=v.school_day AND w.revoked_at IS NULL)
        ORDER BY v.school_day", [$school])->fetchAll(PDO::FETCH_COLUMN);
    return array_values(array_filter($rows, static fn(string $day): bool => academic_day_status($db, $school, $day) !== 'closed'));
}

/**
 * P-08 panel: assign $teacher to $subject in each of $classes from $from. Classes already assigned
 * to the same teacher are kept. Refuses when another teacher holds the class and subject then.
 * Returns ['added' => n, 'classes' => total classes now held for the subject].
 */
function timetable_assign(PDO $db, array $context, int $teacher, int $subject, array $classes, mixed $from, int $version): array
{
    $from = timetable_input_day($from, 'Enter the first day as MM/DD/YYYY.');
    $classes = array_values(array_unique(array_map(static fn($c): ?int => auth_positive_id($c), $classes)));
    if (in_array(null, $classes, true)) {
        throw new InvalidArgumentException('Choose classes from the list.');
    }
    return timetable_write($db, $context, $version, static function (array $scope, array $year, string $today, int $actor) use ($db, $teacher, $subject, $classes, $from): array {
        $school = $scope['school'];
        if ($from < $today || $from > $year['ends']) {
            throw new InvalidArgumentException('The first day is today or later, within this school year.');
        }
        if ($teacher === $actor || !school_query($db, 'SELECT 1 FROM usertable u WHERE u.userID=? AND ' . timetable_teacher_sql(), [$teacher, ...timetable_teacher_params($school, $today)])->fetchColumn()) {
            throw new TimetableConflict('teacher_unavailable', 'This teacher cannot be assigned at your school. Only active teachers of the school can teach classes.');
        }
        if (!school_query($db, 'SELECT 1 FROM academic_subject_catalogue WHERE subject_id=? AND school_id=? AND archived_at IS NULL AND catalogue_grade_id IS NOT NULL',
            [$subject, $school])->fetchColumn()) {
            throw new InvalidArgumentException('Choose a subject from the list.');
        }
        $added = 0;
        foreach ($classes as $class) {
            if (!academic_timetable_grade_matches($db, $school, $class, $subject)) {
                throw new InvalidArgumentException('Choose classes in the grade of this subject.');
            }
            school_query($db, 'SELECT class_id FROM academic_class WHERE class_id=? FOR UPDATE', [$class]);
            $held = school_query($db, 'SELECT a.teacher_id, a.first_day, u.firstName AS first_name, u.surName AS last_name, c.class_name, s.subject_name
                FROM teacher_assignment a JOIN usertable u ON u.userID=a.teacher_id JOIN academic_class c ON c.class_id=a.class_id
                JOIN academic_subject_catalogue s ON s.subject_id=a.subject_id
                WHERE a.class_id=? AND a.subject_id=? AND (a.last_day IS NULL OR a.last_day>=?) ORDER BY a.first_day LIMIT 1',
                [$class, $subject, $from])->fetch(PDO::FETCH_ASSOC);
            if ($held && (int) $held['teacher_id'] === $teacher) {
                continue;
            }
            if ($held) {
                throw new TimetableConflict('taken', 'Class ' . $held['class_name'] . ' already has a ' . $held['subject_name'] . ' teacher: '
                    . timetable_teacher_name($held) . ', since ' . (new DateTimeImmutable($held['first_day']))->format('j F Y') . '. End that assignment first.');
            }
            school_query($db, 'INSERT INTO teacher_assignment(school_id,teacher_id,subject_id,class_id,first_day,assigned_by,assigned_at)
                VALUES (?,?,?,?,?,?,UTC_TIMESTAMP(6))', [$school, $teacher, $subject, $class, $from, $actor]);
            timetable_audit($db, $school, $actor, 'assign', (int) $db->lastInsertId(), ['teacher' => $teacher, 'subject' => $subject, 'class' => $class, 'first_day' => $from]);
            ++$added;
        }
        $total = (int) school_query($db, 'SELECT COUNT(DISTINCT class_id) FROM teacher_assignment WHERE school_id=? AND teacher_id=? AND subject_id=?
            AND ended_at IS NULL AND (last_day IS NULL OR last_day>=?)', [$school, $teacher, $subject, $today])->fetchColumn();
        return ['added' => $added, 'classes' => $total];
    });
}

/** Weekly lessons that still use these assignments: the panel's "lessons a week need another teacher". */
function timetable_lessons_of(PDO $db, int $school, array $assignments, string $today): int
{
    if ($assignments === []) {
        return 0;
    }
    $marks = implode(',', array_fill(0, count($assignments), '?'));
    return (int) school_query($db, "SELECT COUNT(*) FROM timetable_slot WHERE school_id=? AND assignment_id IN ($marks)
        AND (ends_before IS NULL OR ends_before>?)", array_merge([$school], $assignments, [$today]))->fetchColumn();
}

/**
 * End assignments on $lastDay (today or later). Their weekly lessons end after that day; lessons
 * after it that hold no record are revoked. Saved marks and grades stay. Returns the lessons a week
 * that now need another teacher.
 */
function timetable_end_assignments(PDO $db, array $context, array $assignments, mixed $lastDay, int $version): int
{
    $lastDay = timetable_input_day($lastDay, 'Enter the last day as MM/DD/YYYY.');
    $assignments = array_values(array_unique(array_map(static fn($a): ?int => auth_positive_id($a), $assignments)));
    if ($assignments === [] || in_array(null, $assignments, true)) {
        throw new InvalidArgumentException('Choose the assignments to end.');
    }
    return timetable_write($db, $context, $version, static function (array $scope, array $year, string $today, int $actor) use ($db, $assignments, $lastDay): int {
        $school = $scope['school'];
        if ($lastDay < $today) {
            throw new InvalidArgumentException('The last day is today or later.');
        }
        $needs = 0;
        foreach ($assignments as $id) {
            $row = school_query($db, 'SELECT * FROM teacher_assignment WHERE assignment_id=? AND school_id=? AND ended_at IS NULL AND (last_day IS NULL OR last_day>=?) FOR UPDATE',
                [$id, $school, $today])->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                throw new TimetableConflict('gone', 'This assignment already ended. Look at the latest record.');
            }
            $end = max($lastDay, $row['first_day']);
            school_query($db, 'UPDATE teacher_assignment SET last_day=?, ended_by=?, ended_at=UTC_TIMESTAMP(6) WHERE assignment_id=?', [$end, $actor, $id]);
            $after = (new DateTimeImmutable($end))->modify('+1 day')->format('Y-m-d');
            foreach (school_query($db, 'SELECT slot_id, first_day FROM timetable_slot WHERE assignment_id=? AND (ends_before IS NULL OR ends_before>?)',
                [$id, $after])->fetchAll(PDO::FETCH_ASSOC) as $slot) {
                school_query($db, 'UPDATE timetable_slot SET ends_before=?, ended_by=?, ended_at=UTC_TIMESTAMP(6) WHERE slot_id=?',
                    [max($after, $slot['first_day']), $actor, $slot['slot_id']]);
                timetable_revoke_future($db, (int) $slot['slot_id'], $after);
                ++$needs;
            }
            timetable_audit($db, $school, $actor, 'end_assignment', $id, ['last_day' => $end]);
        }
        return $needs;
    });
}

/** Everything the P-04 page reads, in one consistent snapshot. */
function timetable_view(PDO $db, array $context): array
{
    $actor = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$actor], static function () use ($db, $actor, $school): array {
        verified_record_scope($db, $actor, ROLE_PRINCIPAL, $school);
        $today = timetable_today();
        $year = timetable_year($db, $school, $today);
        if ($year === null) {
            return ['state' => 'no_year', 'today' => $today];
        }
        $periods = timetable_periods($db, $school, $today);
        $slots = timetable_slots($db, $school, $today);
        return [
            'state' => $periods === [] ? 'no_periods' : 'ready',
            'today' => $today, 'year' => $year, 'periods' => $periods, 'slots' => $slots,
            'teachers' => timetable_teachers($db, $school, $today),
            'classes' => timetable_classes($db, $school, (int) $year['year_id'], $today),
            'subjects' => timetable_subjects($db, $school),
            'rooms' => timetable_rooms($db, $school, $actor),
            'assignments' => timetable_assignments($db, $school, $today),
            'decisions' => timetable_decisions($slots),
            'reopened' => timetable_calendar_gaps($db, $school),
            'version' => timetable_version($db, $school),
        ];
    });
}
