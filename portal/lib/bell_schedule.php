<?php
declare(strict_types=1);

/*
 * Bell schedules (Claude, migration 043; owner decision 2026-12-18). Shared with Codex's Administrator
 * portal, which sets the district defaults through bell_save_district_schedule().
 *
 * A school follows its own schedule while one is in force (it needs a district authorization reference
 * and a reason), otherwise the district default of its organization. A schedule has named lesson periods
 * and breaks, each with times and weekdays, and applies from a date. A change is always a new schedule
 * from a later day: the previous schedule of the same scope ends that day, and weekly timetable lessons
 * move to the period with the same name (bell_move_lessons). When a lesson's period has no counterpart,
 * the change is refused and names the lessons, so no lesson silently disappears.
 */

require_once __DIR__ . '/principal_timetable.php';

const BELL_MAX_PERIODS = 16;
const BELL_DAY_NAMES = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday'];

/** A refused bell schedule form; $field names the input the message belongs to. */
final class BellScheduleInvalid extends InvalidArgumentException
{
    public function __construct(public readonly string $field, string $message)
    {
        parent::__construct($message);
    }
}

/** Weekday numbers 1-5 to the stored bit mask (Monday = 1, Friday = 16). */
function bell_days_mask(array $days): int
{
    $mask = 0;
    foreach ($days as $d) {
        $n = (int) $d;
        if ($n >= 1 && $n <= 5) {
            $mask |= 1 << ($n - 1);
        }
    }
    return $mask;
}

function bell_has_day(int $mask, int $weekday): bool
{
    return $weekday >= 1 && $weekday <= 5 && ($mask & (1 << ($weekday - 1))) !== 0;
}

/** "Monday to Friday", or the days in order ("Monday, Wednesday, Friday"). */
function bell_days_label(int $mask): string
{
    if ($mask === 31) {
        return 'Monday to Friday';
    }
    return implode(', ', array_values(array_filter(BELL_DAY_NAMES, static fn(int $n): bool => bell_has_day($mask, $n), ARRAY_FILTER_USE_KEY)));
}

/** "08:00:00" to "8:00 AM". */
function bell_time_label(string $time): string
{
    return (new DateTimeImmutable('2000-01-01 ' . $time))->format('g:i A');
}

/**
 * The schedule in force for a school on $day: its own first, then the district default, or null.
 * Adds 'source' ('school' or 'district').
 */
function bell_schedule_on(PDO $db, int $school, string $day): ?array
{
    $row = school_query($db, "SELECT b.* FROM bell_schedule b
        JOIN organization_school_scope s ON s.current_school_id=? AND s.organization_id=b.organization_id AND s.confirmed_at<=UTC_TIMESTAMP(6)
        JOIN academic_year y ON y.year_id=b.year_id AND y.status IN ('current','closed') AND ? BETWEEN y.begins AND y.ends
        WHERE (b.school_id=? OR b.school_id IS NULL) AND b.cancelled_at IS NULL AND b.effective_from<=? AND (b.ends_before IS NULL OR b.ends_before>?)
        ORDER BY b.school_id IS NULL, b.effective_from DESC LIMIT 1", [$school, $day, $school, $day, $day])->fetch(PDO::FETCH_ASSOC);
    return $row ? $row + ['source' => $row['school_id'] === null ? 'district' : 'school'] : null;
}

/** Periods and breaks of a schedule, in time order. */
function bell_periods(PDO $db, int $schedule): array
{
    return school_query($db, 'SELECT period_id, schedule_id, period_label, period_kind, starts_time, ends_time, weekdays FROM school_period
        WHERE schedule_id=? AND retired_at IS NULL ORDER BY starts_time, period_id', [$schedule])->fetchAll(PDO::FETCH_ASSOC);
}

/** Lesson periods in force for a school on $day (breaks excluded). */
function bell_lesson_periods_on(PDO $db, int $school, string $day): array
{
    $schedule = bell_schedule_on($db, $school, $day);
    return $schedule === null ? [] : array_values(array_filter(bell_periods($db, (int) $schedule['schedule_id']),
        static fn(array $p): bool => $p['period_kind'] === 'lesson'));
}

/** Schedules that start after $today for the school or its district, in date order. */
function bell_planned(PDO $db, int $school, string $today): array
{
    return school_query($db, "SELECT b.* FROM bell_schedule b
        JOIN organization_school_scope s ON s.current_school_id=? AND s.organization_id=b.organization_id
        WHERE (b.school_id=? OR b.school_id IS NULL) AND b.cancelled_at IS NULL AND b.effective_from>?
        ORDER BY b.effective_from, b.school_id IS NULL", [$school, $school, $today])->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Validate the form. Rows are $input['periods'][i] = ['name', 'kind', 'starts', 'ends', 'days' => [1..5]];
 * fully blank rows are ignored. Times are HH:MM (24-hour, as a time field sends them).
 * Returns ['name', 'from', 'approval', 'reason', 'periods' => [[label, kind, starts, ends, mask]]].
 */
function bell_schedule_input(array $input, string $today, array $year, bool $school): array
{
    $text = static function (string $key, int $max, string $message) use ($input): string {
        $v = $input[$key] ?? null;
        if (!is_string($v) || trim($v) === '' || mb_strlen(trim($v), 'UTF-8') > $max) {
            throw new BellScheduleInvalid($key, $message);
        }
        return trim($v);
    };
    $name = $text('schedule_name', 60, 'Give the bell schedule a name of up to 60 characters.');
    $rawFrom = $input['effective_from'] ?? null;
    $from = is_string($rawFrom) ? DateTimeImmutable::createFromFormat('!m/d/Y', trim($rawFrom)) : false;
    if ($from === false || $from->format('m/d/Y') !== trim((string) $rawFrom)) {
        throw new BellScheduleInvalid('effective_from', 'Enter the first day as MM/DD/YYYY.');
    }
    $from = $from->format('Y-m-d');
    if ($from <= $today || $from > $year['ends']) {
        throw new BellScheduleInvalid('effective_from', 'The first day is tomorrow or later, within the school year that ends on '
            . (new DateTimeImmutable($year['ends']))->format('m/d/Y') . '.');
    }
    $approval = $reason = null;
    if ($school) {
        // Registered mode (D-057): the save finds the district exception that covers the first day.
        // Only the local reference mode still takes a typed reference.
        $approval = bell_authorization_mode() === 'reference'
            ? $text('approval_ref', 96, 'Enter the reference of the district authorization, in up to 96 characters.') : null;
        $reason = $text('reason', 240, 'Say why the school needs its own bell periods, in up to 240 characters.');
    }
    $rows = is_array($input['periods'] ?? null) ? $input['periods'] : [];
    $periods = [];
    $time = static function (mixed $v): ?string {
        return is_string($v) && preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', trim($v)) === 1 ? trim($v) . ':00' : null;
    };
    foreach (array_values($rows) as $i => $row) {
        if (!is_array($row)) {
            continue;
        }
        $label = is_string($row['name'] ?? null) ? trim($row['name']) : '';
        $starts = $row['starts'] ?? '';
        $ends = $row['ends'] ?? '';
        if ($label === '' && trim((string) $starts) === '' && trim((string) $ends) === '') {
            continue;
        }
        $n = $i + 1;
        if ($label === '' || mb_strlen($label, 'UTF-8') > 32) {
            throw new BellScheduleInvalid("period_{$i}_name", "Row $n: give a name of up to 32 characters.");
        }
        $kind = $row['kind'] ?? 'lesson';
        if (!in_array($kind, ['lesson', 'break'], true)) {
            throw new BellScheduleInvalid("period_{$i}_kind", "Row $n: choose Lesson or Break.");
        }
        $s = $time($starts);
        $e = $time($ends);
        if ($s === null || $e === null) {
            throw new BellScheduleInvalid("period_{$i}_starts", "$label: enter the start and end as times.");
        }
        if ($e <= $s) {
            throw new BellScheduleInvalid("period_{$i}_ends", "$label: the end must be after the start.");
        }
        $mask = bell_days_mask(is_array($row['days'] ?? null) ? $row['days'] : []);
        if ($mask === 0) {
            throw new BellScheduleInvalid("period_{$i}_days", "$label: choose at least one day.");
        }
        foreach ($periods as $p) {
            if (mb_strtolower($p[0], 'UTF-8') === mb_strtolower($label, 'UTF-8')) {
                throw new BellScheduleInvalid("period_{$i}_name", "$label: each period needs its own name.");
            }
            $shared = $p[4] & $mask;
            if ($shared !== 0 && $s < $p[3] && $e > $p[2]) {
                $day = BELL_DAY_NAMES[(int) log($shared & -$shared, 2) + 1];
                throw new BellScheduleInvalid("period_{$i}_starts", "$label and {$p[0]} overlap on $day. Change the times or the days.");
            }
        }
        $periods[] = [$label, $kind, $s, $e, $mask];
    }
    if ($periods === []) {
        throw new BellScheduleInvalid('periods', 'Add at least one lesson period.');
    }
    if (count($periods) > BELL_MAX_PERIODS) {
        throw new BellScheduleInvalid('periods', 'A bell schedule has at most ' . BELL_MAX_PERIODS . ' periods and breaks.');
    }
    if (!in_array('lesson', array_column($periods, 1), true)) {
        throw new BellScheduleInvalid('periods', 'Add at least one lesson period; breaks alone have no lessons.');
    }
    usort($periods, static fn(array $a, array $b): int => [$a[2], $a[0]] <=> [$b[2], $b[0]]);
    return ['name' => $name, 'from' => $from, 'approval' => $approval, 'reason' => $reason, 'periods' => $periods];
}

/**
 * Weekly lessons of $school that use a period other than the schedule in force on $from move to the
 * period of the same name from $from: the old slot ends, a new one starts, shared-room approvals follow,
 * and future lessons are made again with the new times. Lessons that started or hold a record stay.
 * Refused (TimetableConflict 'bell_periods') when a lesson's period has no counterpart on its weekday.
 * Returns the number of weekly lessons moved.
 */
function bell_move_lessons(PDO $db, int $school, string $from, int $actor): int
{
    $schedule = bell_schedule_on($db, $school, $from);
    $target = $schedule === null ? [] : bell_periods($db, (int) $schedule['schedule_id']);
    $slots = school_query($db, 'SELECT t.*, p.period_label, p.schedule_id FROM timetable_slot t JOIN school_period p ON p.period_id=t.period_id
        WHERE t.school_id=? AND (t.ends_before IS NULL OR t.ends_before>?) FOR UPDATE', [$school, $from])->fetchAll(PDO::FETCH_ASSOC);
    $moves = $missing = [];
    foreach ($slots as $slot) {
        if ($schedule !== null && (int) $slot['schedule_id'] === (int) $schedule['schedule_id']) {
            continue;
        }
        $match = null;
        foreach ($target as $p) {
            if ($p['period_kind'] === 'lesson' && mb_strtolower($p['period_label'], 'UTF-8') === mb_strtolower($slot['period_label'], 'UTF-8')
                && bell_has_day((int) $p['weekdays'], (int) $slot['weekday'])) {
                $match = $p;
            }
        }
        if ($match === null) {
            $key = $slot['period_label'] . ' on ' . BELL_DAY_NAMES[(int) $slot['weekday']];
            $missing[$key] = ($missing[$key] ?? 0) + 1;
            continue;
        }
        $moves[] = [$slot, $match];
    }
    if ($missing !== []) {
        $list = implode('; ', array_map(static fn(string $k, int $n): string => $k . ' (' . ($n === 1 ? '1 weekly lesson' : "$n weekly lessons") . ')',
            array_keys($missing), $missing));
        throw new TimetableConflict('bell_periods', 'Some weekly lessons use periods that the new bell periods do not have on that day: '
            . $list . '. Keep those periods, or move the lessons in the timetable first.', ['missing' => $missing]);
    }
    $created = [];
    foreach ($moves as [$slot, $period]) {
        $old = (int) $slot['slot_id'];
        $start = max($from, $slot['first_day']);
        school_query($db, 'UPDATE timetable_slot SET ends_before=?, ended_by=?, ended_at=UTC_TIMESTAMP(6) WHERE slot_id=?', [$start, $actor, $old]);
        timetable_revoke_future($db, $old, $from);
        if ($slot['ends_before'] !== null && $slot['ends_before'] <= $start) {
            continue;
        }
        school_query($db, 'INSERT INTO timetable_slot(school_id,year_id,assignment_id,weekday,period_id,room_id,moved_from,first_day,ends_before,created_by,created_at)
            VALUES (?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP(6))', [$school, $slot['year_id'], $slot['assignment_id'], $slot['weekday'], $period['period_id'],
            $slot['room_id'], $old, $start, $slot['ends_before'], $actor]);
        $new = (int) $db->lastInsertId();
        foreach (school_query($db, 'SELECT * FROM timetable_room_share WHERE slot_id=? AND ended_at IS NULL AND last_day>=?', [$old, $from])->fetchAll(PDO::FETCH_ASSOC) as $share) {
            school_query($db, 'INSERT INTO timetable_room_share(school_id,room_id,slot_id,reason,first_day,last_day,approved_by,approved_at)
                VALUES (?,?,?,?,?,?,?,?)', [$school, $share['room_id'], $new, $share['reason'], max($from, $share['first_day']), $share['last_day'],
                $share['approved_by'], $share['approved_at']]);
            if ($share['first_day'] < $from) {
                school_query($db, 'UPDATE timetable_room_share SET last_day=? WHERE share_id=?',
                    [(new DateTimeImmutable($from))->modify('-1 day')->format('Y-m-d'), $share['share_id']]);
            } else {
                school_query($db, 'UPDATE timetable_room_share SET ended_by=?, ended_at=UTC_TIMESTAMP(6) WHERE share_id=?', [$actor, $share['share_id']]);
            }
        }
        timetable_audit($db, $school, $actor, 'move_lesson', $new, ['previous' => $old, 'period' => (int) $period['period_id'], 'from' => $from]);
        $created[] = [$new, $old];
    }
    // Lessons are made again only after every slot moved, so the new times are checked against each other.
    $scope = school_query($db, 'SELECT scope_id FROM organization_school_scope WHERE current_school_id=?', [$school])->fetchColumn();
    $year = timetable_year($db, $school, timetable_today());
    if ($scope !== false && $year !== null && $year['term'] !== null) {
        foreach ($created as [$new, $old]) {
            $kept = school_query($db, 'SELECT school_day FROM verified_class_session WHERE timetable_ref=? AND school_day>=? AND revoked_at IS NULL',
                ['timetable-slot:' . $old, $from])->fetchAll(PDO::FETCH_COLUMN);
            timetable_generate($db, ['scope_id' => (int) $scope, 'school' => $school], $year, $new, $actor, $from, $kept);
        }
    }
    return count($created);
}

/**
 * End the planned copies of a weekly lesson (made by bell_move_lessons) when the lesson itself is
 * changed or removed: their lessons that hold no record go, and their shared-room approvals end.
 */
function bell_end_moved_copies(PDO $db, int $slot, int $actor): void
{
    foreach (school_query($db, 'SELECT slot_id, first_day FROM timetable_slot WHERE moved_from=? AND ended_at IS NULL FOR UPDATE', [$slot])->fetchAll(PDO::FETCH_ASSOC) as $copy) {
        $id = (int) $copy['slot_id'];
        school_query($db, 'UPDATE timetable_slot SET ends_before=first_day, ended_by=?, ended_at=UTC_TIMESTAMP(6) WHERE slot_id=?', [$actor, $id]);
        school_query($db, 'UPDATE timetable_room_share SET ended_by=?, ended_at=UTC_TIMESTAMP(6) WHERE slot_id=? AND ended_at IS NULL', [$actor, $id]);
        timetable_revoke_future($db, $id, $copy['first_day']);
        bell_end_moved_copies($db, $id, $actor);
    }
}

/**
 * Create a schedule for $school (or the district default when null) of organization $org, from the
 * validated input. The same scope's schedule in force on that day ends then; one planned change per
 * scope at a time. Returns ['schedule' => id, 'from' => day, 'moved' => weekly lessons moved].
 */
function bell_schedule_write(PDO $db, int $actor, int $org, ?int $school, array $input): array
{
    $today = timetable_today();
    $locks = school_query($db, 'SELECT current_school_id FROM organization_school_scope WHERE organization_id=? AND confirmed_at<=UTC_TIMESTAMP(6)'
        . ($school !== null ? ' AND current_school_id=?' : '') . ' ORDER BY scope_id FOR UPDATE',
        $school !== null ? [$org, $school] : [$org])->fetchAll(PDO::FETCH_COLUMN);
    if ($locks === []) {
        throw new SchoolScopeDenied();
    }
    $year = school_query($db, "SELECT year_id, begins, ends FROM academic_year WHERE organization_id=? AND status='current' AND ? BETWEEN begins AND ends",
        [$org, $today])->fetch(PDO::FETCH_ASSOC);
    if (!$year) {
        throw new TimetableConflict('no_year', 'The school year is not set up yet, so bell periods cannot be set. The district office sets it up.');
    }
    $data = bell_schedule_input($input, $today, $year, $school !== null);
    $same = ($school === null ? 'school_id IS NULL' : 'school_id=?');
    $sameArgs = $school === null ? [] : [$school];
    if (school_query($db, "SELECT 1 FROM bell_schedule WHERE organization_id=? AND year_id=? AND $same AND cancelled_at IS NULL AND effective_from>?",
        array_merge([$org, $year['year_id']], $sameArgs, [$today]))->fetchColumn()) {
        throw new TimetableConflict('bell_planned', 'A change of these bell periods is already planned. Cancel it first, then plan the new one.');
    }
    $authorization = null;
    if ($school !== null && bell_authorization_mode() === 'registered') {
        [$authorization, $data['approval']] = bell_open_authorization($db, $school, $data['from'], $actor);
    }
    school_query($db, "UPDATE bell_schedule SET ends_before=? WHERE organization_id=? AND year_id=? AND $same AND cancelled_at IS NULL
        AND effective_from<? AND (ends_before IS NULL OR ends_before>?)", array_merge([$data['from'], $org, $year['year_id']], $sameArgs, [$data['from'], $data['from']]));
    school_query($db, 'INSERT INTO bell_schedule(organization_id,school_id,year_id,schedule_name,effective_from,approval_ref,reason,created_by,created_at)
        VALUES (?,?,?,?,?,?,?,?,UTC_TIMESTAMP(6))', [$org, $school, $year['year_id'], $data['name'], $data['from'], $data['approval'], $data['reason'], $actor]);
    $schedule = (int) $db->lastInsertId();
    if ($authorization !== null) {
        school_query($db, 'UPDATE bell_authorization SET used_schedule_id=? WHERE authorization_id=? AND used_schedule_id IS NULL', [$schedule, $authorization]);
    }
    foreach ($data['periods'] as [$label, $kind, $starts, $ends, $mask]) {
        school_query($db, 'INSERT INTO school_period(schedule_id,school_id,year_id,period_label,period_kind,starts_time,ends_time,weekdays,confirmed_by,confirmed_at,evidence_ref)
            VALUES (?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP(6),?)', [$schedule, $school, $year['year_id'], $label, $kind, $starts, $ends, $mask, $actor,
            $data['approval'] ?? 'district-default:' . $schedule]);
    }
    $moved = 0;
    foreach ($locks as $s) {
        $moved += bell_move_lessons($db, (int) $s, $data['from'], $actor);
        timetable_audit($db, (int) $s, $actor, 'bell_schedule', $schedule, ['from' => $data['from'], 'scope' => $school === null ? 'district' : 'school']);
    }
    return ['schedule' => $schedule, 'from' => $data['from'], 'moved' => $moved];
}

/**
 * A planned schedule that has not started is cancelled; the schedule it would have replaced continues,
 * and lessons that had moved to it move back. Refused once the schedule is in force.
 */
function bell_schedule_cancel(PDO $db, int $actor, int $org, ?int $school, int $schedule): void
{
    $today = timetable_today();
    $locks = school_query($db, 'SELECT current_school_id FROM organization_school_scope WHERE organization_id=? AND confirmed_at<=UTC_TIMESTAMP(6)'
        . ($school !== null ? ' AND current_school_id=?' : '') . ' ORDER BY scope_id FOR UPDATE',
        $school !== null ? [$org, $school] : [$org])->fetchAll(PDO::FETCH_COLUMN);
    $row = school_query($db, 'SELECT * FROM bell_schedule WHERE schedule_id=? AND organization_id=? AND ' . ($school === null ? 'school_id IS NULL' : 'school_id=?') . ' FOR UPDATE',
        $school === null ? [$schedule, $org] : [$schedule, $org, $school])->fetch(PDO::FETCH_ASSOC);
    if (!$row || $locks === []) {
        throw new SchoolScopeDenied();
    }
    if ($row['cancelled_at'] !== null || $row['effective_from'] <= $today) {
        throw new TimetableConflict('bell_started', 'Only a planned change that has not started can be cancelled. Plan a new change instead.');
    }
    $same = ($school === null ? 'school_id IS NULL' : 'school_id=?');
    school_query($db, 'UPDATE bell_schedule SET cancelled_by=?, cancelled_at=UTC_TIMESTAMP(6) WHERE schedule_id=?', [$actor, $schedule]);
    // The authorization it used is open again (unless revoked meanwhile).
    school_query($db, 'UPDATE bell_authorization SET used_schedule_id=NULL WHERE used_schedule_id=?', [$schedule]);
    school_query($db, "UPDATE bell_schedule SET ends_before=? WHERE organization_id=? AND year_id=? AND $same AND cancelled_at IS NULL AND ends_before=?",
        array_merge([$row['ends_before'], $org, $row['year_id']], $school === null ? [] : [$school], [$row['effective_from']]));
    foreach ($locks as $s) {
        bell_move_lessons($db, (int) $s, $row['effective_from'], $actor);
        timetable_audit($db, (int) $s, $actor, 'cancel_bell_schedule', $schedule, ['from' => $row['effective_from']]);
    }
}

/** P-10: the Principal sets the school's own bell periods (with the district authorization reference). */
function bell_save_school_schedule(PDO $db, array $context, array $input): array
{
    $actor = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$actor], static function () use ($db, $actor, $school, $input): array {
        verified_record_scope($db, $actor, ROLE_PRINCIPAL, $school);
        bell_assert_active($db, $actor);
        $org = (int) school_query($db, 'SELECT organization_id FROM organization_school_scope WHERE current_school_id=? AND confirmed_at<=UTC_TIMESTAMP(6)', [$school])->fetchColumn();
        return bell_schedule_write($db, $actor, $org, $school, $input);
    });
}

function bell_cancel_school_schedule(PDO $db, array $context, int $schedule): void
{
    $actor = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    school_transaction($db, [$actor], static function () use ($db, $actor, $school, $schedule): void {
        verified_record_scope($db, $actor, ROLE_PRINCIPAL, $school);
        bell_assert_active($db, $actor);
        $org = (int) school_query($db, 'SELECT organization_id FROM organization_school_scope WHERE current_school_id=? AND confirmed_at<=UTC_TIMESTAMP(6)', [$school])->fetchColumn();
        bell_schedule_cancel($db, $actor, $org, $school, $schedule);
    });
}

/**
 * District defaults require a verified district grant for the target organization.
 */
function bell_save_district_schedule(PDO $db, int $administrator, int $org, array $input): array
{
    return school_transaction($db, [$administrator], static function () use ($db, $administrator, $org, $input): array {
        bell_assert_active($db, $administrator, 1);
        if (!academic_district_granted($db,$administrator,$org)) {
            throw new SchoolScopeDenied();
        }
        return bell_schedule_write($db, $administrator, $org, null, $input);
    });
}

function bell_cancel_district_schedule(PDO $db, int $administrator, int $org, int $schedule): void
{
    school_transaction($db, [$administrator], static function () use ($db, $administrator, $org, $schedule): void {
        bell_assert_active($db, $administrator, 1);
        if (!academic_district_granted($db,$administrator,$org)) {
            throw new SchoolScopeDenied();
        }
        bell_schedule_cancel($db, $administrator, $org, null, $schedule);
    });
}

/** Periods of a schedule as form rows (name, kind, starts, ends, days), for bell_schedule_input(). */
function bell_period_rows(array $periods): array
{
    return array_map(static fn(array $p): array => ['name' => (string) $p['period_label'], 'kind' => (string) $p['period_kind'],
        'starts' => substr((string) $p['starts_time'], 0, 5), 'ends' => substr((string) $p['ends_time'], 0, 5),
        'days' => array_values(array_filter(array_keys(BELL_DAY_NAMES), static fn(int $d): bool => bell_has_day((int) $p['weekdays'], $d)))], $periods);
}

/**
 * A-10 Plan a change (D-057): a district change named $input['schedule_name'] from $input['effective_from'] that
 * starts with the periods of the district default in force today. Its periods are then edited one at a time.
 */
function bell_plan_district_from_current(PDO $db, int $administrator, int $org, array $input): array
{
    return school_transaction($db, [$administrator], static function () use ($db, $administrator, $org, $input): array {
        bell_assert_active($db, $administrator, 1);
        if (!academic_district_granted($db, $administrator, $org)) {
            throw new SchoolScopeDenied();
        }
        $today = timetable_today();
        $current = school_query($db, "SELECT b.schedule_id FROM bell_schedule b
            JOIN academic_year y ON y.year_id=b.year_id AND y.status IN ('current','closed') AND ? BETWEEN y.begins AND y.ends
            WHERE b.organization_id=? AND b.school_id IS NULL AND b.cancelled_at IS NULL AND b.effective_from<=?
            AND (b.ends_before IS NULL OR b.ends_before>?) ORDER BY b.effective_from DESC LIMIT 1", [$today, $org, $today, $today])->fetchColumn();
        if ($current === false) {
            throw new BellScheduleInvalid('start_from', 'There are no current district bell periods to start from. Fill in the periods instead.');
        }
        return bell_schedule_write($db, $administrator, $org, null, ['schedule_name' => $input['schedule_name'] ?? null,
            'effective_from' => $input['effective_from'] ?? null, 'periods' => bell_period_rows(bell_periods($db, (int) $current))]);
    });
}

/**
 * A-10 Edit period (D-057): one period of a planned district change that has not started gets new values
 * ($input: name, kind, starts, ends, days). The change is written again whole with the same name and first day,
 * through the same cancel and write rules, so every check (overlaps, names, lessons that move) applies, and
 * nothing changes when one fails. Returns the result of bell_schedule_write() (a new schedule id).
 */
function bell_replace_district_period(PDO $db, int $administrator, int $org, int $schedule, int $period, array $input): array
{
    return school_transaction($db, [$administrator], static function () use ($db, $administrator, $org, $schedule, $period, $input): array {
        bell_assert_active($db, $administrator, 1);
        if (!academic_district_granted($db, $administrator, $org)) {
            throw new SchoolScopeDenied();
        }
        $row = school_query($db, 'SELECT * FROM bell_schedule WHERE schedule_id=? AND organization_id=? AND school_id IS NULL FOR UPDATE',
            [$schedule, $org])->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new SchoolScopeDenied();
        }
        if ($row['cancelled_at'] !== null || $row['effective_from'] <= timetable_today()) {
            throw new TimetableConflict('bell_started', 'Only a planned change that has not started can be edited. Plan a new change instead.');
        }
        $periods = bell_periods($db, $schedule);
        $index = array_search($period, array_map('intval', array_column($periods, 'period_id')), true);
        if ($index === false) {
            throw new SchoolScopeDenied();
        }
        $rows = bell_period_rows($periods);
        $rows[$index] = ['name' => $input['name'] ?? '', 'kind' => $input['kind'] ?? 'lesson', 'starts' => $input['starts'] ?? '',
            'ends' => $input['ends'] ?? '', 'days' => is_array($input['days'] ?? null) ? $input['days'] : []];
        // A blank name, start and end would drop the row in bell_schedule_input(); editing never removes a period.
        if (trim((string) $rows[$index]['name']) === '') {
            throw new BellScheduleInvalid('name', 'Give the period a name of up to 32 characters.');
        }
        bell_schedule_cancel($db, $administrator, $org, null, $schedule);
        return bell_schedule_write($db, $administrator, $org, null, ['schedule_name' => $row['schedule_name'],
            'effective_from' => (new DateTimeImmutable((string) $row['effective_from']))->format('m/d/Y'), 'periods' => $rows]);
    });
}

function bell_assert_active(PDO $db, int $actor, ?int $category = null): void
{
    if (!school_query($db, 'SELECT 1 FROM usertable WHERE userID=? AND account_disabled=0' . ($category !== null ? ' AND categoryID=' . (int) $category : ''), [$actor])->fetchColumn()) {
        throw new SchoolScopeDenied();
    }
}

/* District authorizations for a school's own bell periods (migration 045). */

/** 'registered' (an issued authorization is required; always in production) or 'reference' (a reference alone; local only). */
function bell_authorization_mode(): string
{
    return app_env() !== 'production' && config('bell.authorization') === 'reference' ? 'reference' : 'registered';
}

/**
 * The open district exception of $school that covers $from (the earliest one), locked, as [id, reference];
 * refused otherwise. Its issuer cannot use it (D-057: the principal no longer types the reference).
 */
function bell_open_authorization(PDO $db, int $school, string $from, int $actor): array
{
    $row = school_query($db, 'SELECT authorization_id, reference FROM bell_authorization WHERE school_id=? AND revoked_at IS NULL
        AND used_schedule_id IS NULL AND valid_from<=? AND valid_until>=? AND granted_by<>? ORDER BY valid_from, authorization_id LIMIT 1 FOR UPDATE',
        [$school, $from, $from, $actor])->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new BellScheduleInvalid('approval_ref', 'The district office has not given your school an exception that covers this first day. Ask it for one, or choose a first day inside an exception. Each exception is used once.');
    }
    return [(int) $row['authorization_id'], (string) $row['reference']];
}

/** Open (unused, unrevoked, not ended) authorizations of a school, for the P-10 editor. */
function bell_school_authorizations(PDO $db, int $school): array
{
    return school_query($db, 'SELECT authorization_id, reference, valid_from, valid_until, reason FROM bell_authorization
        WHERE school_id=? AND revoked_at IS NULL AND used_schedule_id IS NULL AND valid_until>=? ORDER BY valid_from, authorization_id',
        [$school, timetable_today()])->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * A district Administrator with a verified grant for $school issues an authorization. $input: reference, valid_from and
 * valid_until (MM/DD/YYYY, from today, inside the current year), reason. Returns its id.
 */
function bell_grant_school_authorization(PDO $db, int $administrator, int $school, array $input): int
{
    // D-057: the Add exception panel asks only for the school and the days. A reference and a reason are
    // still accepted (and checked) when given; otherwise the reference is generated and the reason is fixed.
    $reference = is_string($input['reference'] ?? null) ? trim($input['reference']) : '';
    if ($reference === '') {
        $reference = 'exception-' . bin2hex(random_bytes(8));
    } elseif (preg_match('/\A[A-Za-z0-9._:-]{1,96}\z/', $reference) !== 1) {
        throw new BellScheduleInvalid('reference', 'Enter the reference using letters, numbers, dots, underscores, colons or hyphens.');
    }
    $reason = is_string($input['reason'] ?? null) ? trim($input['reason']) : '';
    if ($reason === '') {
        $reason = 'District exception: the school keeps its own bell periods between these days.';
    } elseif (mb_strlen($reason, 'UTF-8') > 240) {
        throw new BellScheduleInvalid('reason', 'Give the reason in up to 240 characters.');
    }
    $day = static function (string $field) use ($input): string {
        $raw = is_string($input[$field] ?? null) ? trim($input[$field]) : '';
        $d = DateTimeImmutable::createFromFormat('!m/d/Y', $raw);
        if ($d === false || $d->format('m/d/Y') !== $raw) {
            throw new BellScheduleInvalid($field, 'Enter the date as MM/DD/YYYY.');
        }
        return $d->format('Y-m-d');
    };
    $from = $day('valid_from');
    $until = $day('valid_until');
    return school_transaction($db, [$administrator], static function () use ($db, $administrator, $school, $reference, $reason, $from, $until): int {
        bell_assert_active($db, $administrator, 1);
        if (!school_query($db, 'SELECT 1 FROM active_verified_school_grant WHERE administrator_id=? AND school_id=? LIMIT 1', [$administrator, $school])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
        $org = school_query($db, 'SELECT organization_id FROM organization_school_scope WHERE current_school_id=? AND confirmed_at<=UTC_TIMESTAMP(6) FOR UPDATE', [$school])->fetchColumn();
        if ($org === false) {
            throw new SchoolScopeDenied();
        }
        $today = timetable_today();
        $year = school_query($db, "SELECT year_id, ends FROM academic_year WHERE organization_id=? AND status='current' AND ? BETWEEN begins AND ends", [$org, $today])->fetch(PDO::FETCH_ASSOC);
        if (!$year) {
            throw new TimetableConflict('no_year', 'The school year is not set up yet.');
        }
        if ($from < $today || $until < $from || $until > $year['ends']) {
            throw new BellScheduleInvalid('valid_from', 'The days must start today or later, end on or after the first day and stay inside this school year.');
        }
        try {
            school_query($db, 'INSERT INTO bell_authorization(organization_id,school_id,year_id,reference,valid_from,valid_until,reason,granted_by,granted_at)
                VALUES (?,?,?,?,?,?,?,?,UTC_TIMESTAMP(6))', [(int) $org, $school, (int) $year['year_id'], $reference, $from, $until, $reason, $administrator]);
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') {
                throw new BellScheduleInvalid('reference', 'This reference is already used for this school.');
            }
            throw $error;
        }
        $id = (int) $db->lastInsertId();
        timetable_audit($db, $school, $administrator, 'bell_authorization', $id, ['reference' => $reference, 'from' => $from, 'until' => $until]);
        return $id;
    });
}

/** The issuing district withdraws an authorization that no planned or running schedule uses. */
function bell_revoke_school_authorization(PDO $db, int $administrator, int $authorization, string $reason): void
{
    // A reason is optional since D-057; without one a fixed text is recorded (the column requires one).
    $reason = trim($reason);
    if ($reason === '') {
        $reason = 'Ended by the district office.';
    } elseif (mb_strlen($reason, 'UTF-8') > 240) {
        throw new BellScheduleInvalid('reason', 'Give the reason in up to 240 characters.');
    }
    school_transaction($db, [$administrator], static function () use ($db, $administrator, $authorization, $reason): void {
        bell_assert_active($db, $administrator, 1);
        $row = school_query($db, 'SELECT * FROM bell_authorization WHERE authorization_id=? FOR UPDATE', [$authorization])->fetch(PDO::FETCH_ASSOC);
        if (!$row || !school_query($db, 'SELECT 1 FROM active_verified_school_grant WHERE administrator_id=? AND school_id=? LIMIT 1', [$administrator, (int) $row['school_id']])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
        if ($row['revoked_at'] !== null || $row['used_schedule_id'] !== null) {
            throw new TimetableConflict('bell_authorization_used', 'This authorization is already used by a schedule or withdrawn. Cancel the planned schedule first.');
        }
        school_query($db, 'UPDATE bell_authorization SET revoked_by=?, revoked_at=UTC_TIMESTAMP(6), revoke_reason=? WHERE authorization_id=?', [$administrator, $reason, $authorization]);
        timetable_audit($db, (int) $row['school_id'], $administrator, 'revoke_bell_authorization', $authorization, ['reason' => $reason]);
    });
}