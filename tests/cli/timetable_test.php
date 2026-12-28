<?php
declare(strict_types=1);

/*
 * V2-08 timetable service: assignments, weekly lessons, every clash rule, rooms and shared use, the
 * calendar, ended assignments, stale editors, the school boundary and teacher access, on synthetic
 * fixtures in baltimoreschool_dev only (held under the shared lock and removed at the end).
 */

require_once __DIR__ . '/fixtures/dev_database_lock.php';
require_once __DIR__ . '/../../portal/lib/db.php';
require_once __DIR__ . '/../../portal/lib/principal_timetable.php';
require_once __DIR__ . '/../../portal/lib/teacher_portal.php';
require_once __DIR__ . '/fixtures/timetable_fixture.php';

if (app_env() !== 'local' || config('db.name') !== DEV_DATABASE_NAME
    || !in_array(config('db.host'), ['localhost', '127.0.0.1', '::1'], true)
    || config('notify.driver') !== 'log' || config('notify.live_enabled') !== false) {
    fwrite(STDERR, 'Synthetic local environment required.' . PHP_EOL);
    exit(1);
}
$db = db();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== DEV_DATABASE_NAME) {
    exit(1);
}
if (is_file(app_root() . '/storage/dev/timetable-preview.json')) {
    fwrite(STDERR, 'Preview data is loaded: run tools/timetable_preview_dev.php down first.' . PHP_EOL);
    exit(1);
}
if (($loaded = bs2_fixture_loaded_preview($db)) !== null) {
    echo "SKIP preview data '$loaded' is loaded in the shared dev database (possibly from another worktree); its bell periods and review queue would change the results.\n";
    exit(0);
}
$passed = 0;
$check = static function (bool $ok, string $label) use (&$passed): void {
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . PHP_EOL;
    if (!$ok) {
        throw new RuntimeException('Test assertion failed.');
    }
    ++$passed;
};
/** The conflict kind a call raises, the class name for other errors, or 'none'. */
$raises = static function (callable $fn): string {
    try {
        $fn();
    } catch (TimetableConflict $c) {
        return $c->kind;
    } catch (Throwable $e) {
        return get_class($e);
    }
    return 'none';
};
$message = static function (callable $fn): string {
    try {
        $fn();
    } catch (Throwable $e) {
        return $e->getMessage();
    }
    return '';
};
$id = static fn(string $email): int => (int) school_query($db, 'SELECT userID FROM usertable WHERE email=?', [$email])->fetchColumn();

$f = null;
$days = [];
$exit = 0;
try {
    $principal = $id('qa-principal@example.test');
    $teacher = $id('qa-teacher@example.test');
    $other = $id('teacher1@example.test');
    $school = (int) (school_current_period($db, 'principal', $principal)['school_id'] ?? 0);
    if (!$principal || !$teacher || !$other || !$school) {
        throw new RuntimeException('Provision the persistent QA identities first.');
    }
    $tag = 'v208-' . bin2hex(random_bytes(4));
    $f = bs2_fixture_timetable($db, $school, $principal, [$teacher, $other], ['7A' => 4, '7B' => 3, '7C' => 0], $tag,
        ['Lab 2' => 30, 'Room 114' => 32, 'Closet' => 2]);
    if ($f === null) {
        echo "SKIP a current year without the fixture's day, or too few synthetic students\n";
        exit(0);
    }
    $context = ['viewer' => ['userID' => $principal], 'school' => $school];
    $c7a = $f['classes']['7A']['id'];
    $c7b = $f['classes']['7B']['id'];
    $c7c = $f['classes']['7C']['id'];
    $science = $f['subjects']['Science'];
    $math = $f['subjects']['Math'];
    $p = $f['periods'];
    $r = $f['rooms'];
    $today = timetable_today();
    $version = static fn(): int => timetable_version($db, $school);
    $lesson = static fn(int $subject, int $who, int $class, int $day, int $period, ?int $room = null, array $extra = []): array =>
        ['subject' => (string) $subject, 'teacher' => (string) $who, 'class' => (string) $class, 'day' => (string) $day,
            'period' => (string) $period, 'room' => $room !== null ? (string) $room : ''] + $extra;
    $sessionsOf = static fn(int $slot): array => school_query($db, 'SELECT session_id, school_day, class_ref, subject_ref, lesson_label, teacher_id, revoked_at
        FROM verified_class_session WHERE timetable_ref=? ORDER BY school_day', ['timetable-slot:' . $slot])->fetchAll(PDO::FETCH_ASSOC);
    $active = static fn(array $rows): array => array_values(array_filter($rows, static fn(array $s): bool => $s['revoked_at'] === null));

    // Reading the setting.
    $view = timetable_view($db, $context);
    $check($view['state'] === 'ready' && count($view['periods']) === 6, 'the page reads the confirmed bell periods of the current year');
    $teacherIds = array_map('intval', array_column($view['teachers'], 'teacher_id'));
    $check(in_array($teacher, $teacherIds, true) && in_array($other, $teacherIds, true) && !in_array($principal, $teacherIds, true),
        'only teachers of the school are offered');
    $sizes = array_column($view['classes'], 'students', 'class_id');
    $check((int) $sizes[$c7a] === 4 && (int) $sizes[$c7b] === 3 && (int) $sizes[$c7c] === 0, 'class sizes come from the verified class enrollment');
    $check(count(array_filter($view['rooms'], static fn(array $x): bool => in_array((int) $x['room_id'], $r, true))) === 3, 'rooms come from the confirmed room catalogue');
    $forged = ['viewer' => ['userID' => $principal], 'school' => (int) school_query($db, 'SELECT MIN(schoolID) FROM schooltable WHERE schoolID<>?', [$school])->fetchColumn()];
    $check($raises(static fn() => timetable_view($db, $forged)) === SchoolScopeDenied::class, 'another school is refused');
    $check($raises(static fn() => timetable_assign($db, ['viewer' => ['userID' => $teacher], 'school' => $school], $teacher, $science, [$c7a], $today, $version())) === SchoolScopeDenied::class,
        'a teacher cannot change the timetable');

    // Assignments (P-08 update).
    // Teachers of the school are those with a verified staff membership (Codex, 037): same answer as verified_teacher_schools().
    $listedTeachers = array_map('intval', array_column(timetable_teachers($db, $school, $today), 'teacher_id'));
    $byService = array_values(array_filter(array_map('intval', $db->query('SELECT userID FROM usertable WHERE categoryID=3')->fetchAll(PDO::FETCH_COLUMN)),
        static fn(int $id): bool => in_array($school, verified_teacher_schools($db, $id, $today), true)));
    sort($listedTeachers);
    sort($byService);
    $check($listedTeachers === $byService && in_array($teacher, $listedTeachers, true), 'the teacher list is exactly the verified staff of the school');
    $membership = (int) school_query($db, 'SELECT m.membership_id FROM verified_staff_school m JOIN organization_school_scope s ON s.scope_id=m.scope_id
        WHERE m.teacher_id=? AND s.school_id=? AND m.revoked_at IS NULL ORDER BY m.membership_id DESC LIMIT 1', [$other, $school])->fetchColumn();
    school_query($db, 'UPDATE verified_staff_school SET revoked_at=UTC_TIMESTAMP(6) WHERE membership_id=?', [$membership]);
    $check($raises(static fn() => timetable_assign($db, $context, $other, $math, [$c7a], $today, $version())) === 'teacher_unavailable',
        'a teacher whose staff membership was revoked cannot be assigned');
    school_query($db, 'UPDATE verified_staff_school SET revoked_at=NULL WHERE membership_id=?', [$membership]);
    $result = timetable_assign($db, $context, $teacher, $science, [$c7a, $c7b, $c7c], $today, $version());
    $check($result === ['added' => 3, 'classes' => 3], 'the principal assigns a teacher to a subject in three classes');
    $check(timetable_assign($db, $context, $teacher, $science, [$c7a], date('m/d/Y', strtotime($today)), $version())['added'] === 0,
        'saving the same assignment again changes nothing (MM/DD/YYYY accepted)');
    $taken = $message(static fn() => timetable_assign($db, $context, $other, $science, [$c7a], $today, $version()));
    $check(str_contains($taken, 'already has a Science teacher') && str_contains($taken, 'End that assignment first'), 'one main teacher for a class and subject at a time');
    $check($raises(static fn() => timetable_assign($db, $context, $principal, $math, [$c7a], $today, $version())) === 'teacher_unavailable', 'a principal is not a teacher of the school');
    $check($raises(static fn() => timetable_assign($db, $context, $other, $math, [$c7a], '2000-01-01', $version())) === InvalidArgumentException::class, 'an assignment cannot start in the past');
    timetable_assign($db, $context, $other, $math, [$c7a, $c7b], $today, $version());

    // Lessons and every clash rule.
    $check($raises(static fn() => timetable_save_lesson($db, $context, null, $lesson($science, $teacher, $c7a, 1, $p['Period 2']), $version() - 1)) === 'stale',
        'an editor who saw an older timetable is refused');
    $check($raises(static fn() => timetable_save_lesson($db, $context, null, $lesson($science, $other, $c7a, 1, $p['Period 2']), $version())) === 'not_assigned',
        'a lesson needs the teacher assignment for that subject and class');
    $check($raises(static fn() => timetable_save_lesson($db, $context, null, $lesson($science, $teacher, $c7a, 6, $p['Period 2']), $version())) === InvalidArgumentException::class,
        'lessons are on Monday to Friday');
    $first = timetable_save_lesson($db, $context, null, $lesson($science, $teacher, $c7a, 1, $p['Period 2'], $r['Room 114']), $version());
    $made = $active($sessionsOf($first['slot']));
    $check($first['lessons'] > 0 && count($made) === $first['lessons'], 'adding a lesson generates its lessons through the current term');
    $check(array_filter($made, static fn(array $s): bool => (int) (new DateTimeImmutable($s['school_day']))->format('N') !== 1) === [], 'every generated lesson is on its weekday');
    $check($made[0]['class_ref'] === 'academic-class:' . $c7a && $made[0]['subject_ref'] === 'academic-subject:' . $science
        && $made[0]['lesson_label'] === 'Science' && (int) $made[0]['teacher_id'] === $teacher, 'lessons carry canonical class, subject and teacher');
    $term = $view['year']['term']['ends'];
    $check(max(array_column($made, 'school_day')) <= $term && min(array_column($made, 'school_day')) >= $today, 'lessons run from today to the end of the term only');
    $roster = school_query($db, 'SELECT student_id FROM verified_class_roster WHERE session_id=? ORDER BY student_id', [$made[0]['session_id']])->fetchAll(PDO::FETCH_COLUMN);
    $expected = $f['classes']['7A']['students'];
    sort($expected);
    $check(array_map('intval', $roster) === $expected, 'the roster is the verified class enrollment');
    $check(bs2_class_label($made[0]['class_ref']) === 'Class 7A ' . $tag && bs2_subject_label($made[0]['subject_ref']) === 'Science', 'pages show names, not keys');

    $clash = $message(static fn() => timetable_save_lesson($db, $context, null, $lesson($science, $teacher, $c7b, 1, $p['Period 2']), $version()));
    $check(str_contains($clash, 'already teaches Class 7A') && str_contains($clash, 'Period 2 on Monday') && str_contains($clash, 'Choose another period'),
        'teacher clash: "already teaches Class 7A in Period 2 on Monday. Choose another period."');
    $check($raises(static fn() => timetable_save_lesson($db, $context, null, $lesson($math, $other, $c7a, 1, $p['Period 2']), $version())) === 'class',
        'class clash: a class has one lesson per period');
    $check($raises(static fn() => timetable_save_lesson($db, $context, null, $lesson($science, $teacher, $c7b, 1, $p['Period 3'], $r['Closet']), $version())) === 'places',
        'a room too small for the class is refused');
    $check($raises(static fn() => timetable_save_lesson($db, $context, null, $lesson($science, $teacher, $c7c, 2, $p['Period 1']), $version())) === 'no_roster',
        'a class without a verified roster cannot have lessons');

    // Rooms and shared use.
    $inLab = timetable_save_lesson($db, $context, null, $lesson($math, $other, $c7a, 2, $p['Period 3'], $r['Lab 2']), $version());
    $roomClash = $message(static fn() => timetable_save_lesson($db, $context, null, $lesson($science, $teacher, $c7b, 2, $p['Period 3'], $r['Lab 2']), $version()));
    $check(str_contains($roomClash, 'is already in use in Period 3 on Tuesday'), 'room clash: "Lab 2 is already in use"');
    $share = ['share' => '1', 'share_reason' => 'Fictional joint practical', 'share_first' => $today, 'share_last' => (new DateTimeImmutable($today))->modify('+14 days')->format('Y-m-d')];
    $check($raises(static fn() => timetable_save_lesson($db, $context, null, $lesson($science, $teacher, $c7b, 2, $p['Period 3'], $r['Lab 2'], ['share' => '1', 'share_reason' => ' ']), $version()))
        === InvalidArgumentException::class, 'shared use needs a reason');
    $check($raises(static fn() => timetable_save_lesson($db, $context, null, $lesson($science, $teacher, $c7b, 2, $p['Period 3'], $r['Lab 2'], $share), $version()))
        === 'room', 'a room not confirmed for shared use cannot be shared, even with an approval');
    school_query($db, 'UPDATE school_room SET shared_use_allowed=1 WHERE room_id=?', [(int) $r['Lab 2']]);
    $yearEnds = (string) school_query($db, 'SELECT ends FROM academic_year WHERE year_id=?', [$f['year']['year_id']])->fetchColumn();
    $late = ['share_last' => (new DateTimeImmutable($yearEnds))->modify('+1 day')->format('Y-m-d')] + $share;
    $check($raises(static fn() => timetable_save_lesson($db, $context, null, $lesson($science, $teacher, $c7b, 2, $p['Period 3'], $r['Lab 2'], $late), $version()))
        === InvalidArgumentException::class, 'a shared use must end inside the school year');
    $alone = timetable_save_lesson($db, $context, null, $lesson($science, $teacher, $c7b, 4, $p['Period 6'], $r['Lab 2'], $share), $version());
    $check(!school_query($db, 'SELECT 1 FROM timetable_room_share WHERE slot_id=?', [$alone['slot']])->fetchColumn(),
        'asking for shared use without a clash records no approval');
    timetable_remove_lesson($db, $context, $alone['slot'], $version());
    $shared = timetable_save_lesson($db, $context, null, $lesson($science, $teacher, $c7b, 2, $p['Period 3'], $r['Lab 2'], $share), $version());
    $check($shared['lessons'] > 0, 'an approved shared use lets two classes use one room');
    $check(timetable_decisions(timetable_slots($db, $school, $today)) === [], 'an approved shared use needs no decision');
    $shareId = (int) school_query($db, 'SELECT share_id FROM timetable_room_share WHERE slot_id=?', [$shared['slot']])->fetchColumn();
    timetable_end_share($db, $context, $shareId, $version());
    $decisions = timetable_decisions(timetable_slots($db, $school, $today));
    $check(count($decisions) === 1 && $decisions[0]['kind'] === 'room_clash', 'ending the shared use shows the lesson as needing a decision');
    timetable_remove_lesson($db, $context, $shared['slot'], $version());

    // Students in two classes.
    school_query($db, 'INSERT INTO verified_class_enrollment(class_id,placement_period_id,begins_on,reviewed_by,reviewed_at,evidence_ref) VALUES (?,?,?,?,?,?)',
        [$c7b, $f['placements'][$f['classes']['7A']['students'][0]], (new DateTimeImmutable($today))->modify('-7 days')->format('Y-m-d'), $principal,
            (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('-1 second')->format('Y-m-d H:i:s.u'), 'qa-enrol:' . $tag]);
    $f['enrollments'][] = (int) $db->lastInsertId();
    timetable_save_lesson($db, $context, null, $lesson($math, $other, $c7a, 3, $p['Period 1']), $version());
    $students = $message(static fn() => timetable_save_lesson($db, $context, null, $lesson($science, $teacher, $c7b, 3, $p['Period 1']), $version()));
    $check(str_contains($students, 'Some students of Class 7B') && str_contains($students, 'already have a lesson'), 'student clash: a student in two classes cannot be in two lessons');
    $check(count($active($sessionsOf($first['slot']))) === $first['lessons'], 'a refused change leaves the timetable as it was');

    // The calendar.
    $lessonDays = array_column($active($sessionsOf($first['slot'])), 'school_day');
    if ($f['year']['created'] && count($lessonDays) >= 2) {
        $closed = $lessonDays[1];
        $days[] = bs2_fixture_calendar_day($db, $f['year'], null, $closed, 'closed', $tag);
        $sync = timetable_sync($db, $context, $version());
        $after = array_column($active($sessionsOf($first['slot'])), 'school_day');
        $check(!in_array($closed, $after, true) && count($after) === count($lessonDays) - 1 && $sync['revoked'] >= 1,
            'a day that becomes closed loses its planned lessons');
        $added = timetable_save_lesson($db, $context, null, $lesson($science, $teacher, $c7b, (int) (new DateTimeImmutable($closed))->format('N'), $p['Period 6']), $version());
        $check(!in_array($closed, array_column($active($sessionsOf($added['slot'])), 'school_day'), true), 'no lesson is planned on a closed day');
        timetable_remove_lesson($db, $context, $added['slot'], $version());
        // Reopening: the closed entry goes, the gap is reported and Restore lessons plans the day again.
        $check(timetable_calendar_gaps($db, $f['school']) === [], 'no reopened day while the day is still closed');
        school_query($db, 'DELETE FROM academic_calendar_day WHERE day_id=?', [array_pop($days)]);
        $check(in_array($closed, timetable_calendar_gaps($db, $f['school']), true), 'a reopened day with lessons taken off is reported');
        $restored = timetable_sync($db, $context, $version());
        $check($restored['created'] >= 1 && in_array($closed, array_column($active($sessionsOf($first['slot'])), 'school_day'), true)
            && timetable_calendar_gaps($db, $f['school']) === [], 'Restore lessons plans the reopened day again and clears the notice');
    } else {
        echo "SKIP calendar checks: the current year was not created by this test\n";
    }

    // A lesson that holds a record is never removed; a change ends the old slot and starts a new one.
    $kept = $active($sessionsOf($first['slot']))[0];
    school_query($db, "INSERT INTO attendance_session_revision(session_id,revision_no,changed_by,change_kind,changed_at) VALUES (?,1,?,'draft',UTC_TIMESTAMP(6))",
        [$kept['session_id'], $teacher]);
    $before = count($active($sessionsOf($first['slot'])));
    $moved = timetable_save_lesson($db, $context, $first['slot'], $lesson($science, $teacher, $c7a, 1, $p['Period 4'], $r['Room 114']), $version());
    $left = $active($sessionsOf($first['slot']));
    $check(count($left) === 1 && (int) $left[0]['session_id'] === (int) $kept['session_id'], 'changing a lesson keeps the lesson that holds attendance and removes the others');
    $check($before > 1 && $moved['lessons'] === $before - 1, 'the changed lesson is planned again in its new period (the kept day stays as it was)');
    $slots = array_map('intval', array_column(timetable_slots($db, $school, $today), 'slot_id'));
    $check(!in_array($first['slot'], $slots, true) && in_array($moved['slot'], $slots, true), 'the old weekly lesson ends and stays as history');
    $check($raises(static fn() => timetable_remove_lesson($db, $context, $first['slot'], $version())) === 'gone', 'an ended lesson cannot be removed twice');

    // Teacher schedule integration and the end of an assignment.
    $visible = static fn(int $who): array => array_map('intval', school_query($db, 'SELECT v.session_id ' . teacher_lesson_sql() . " AND v.timetable_ref LIKE 'timetable-slot:%'",
        [$who, $school])->fetchAll(PDO::FETCH_COLUMN));
    $mine = array_map('intval', array_column($active($sessionsOf($moved['slot'])), 'session_id'));
    $check(array_diff($mine, $visible($teacher)) === [], 'the teacher sees the generated lessons in their schedule');
    $sevenB = (int) school_query($db, 'SELECT assignment_id FROM teacher_assignment WHERE teacher_id=? AND class_id=? AND subject_id=?', [$teacher, $c7b, $science])->fetchColumn();
    $bLesson = timetable_save_lesson($db, $context, null, $lesson($science, $teacher, $c7b, 4, $p['Period 5']), $version());
    $tomorrowOn = count(array_filter($active($sessionsOf($bLesson['slot'])), static fn(array $s): bool => $s['school_day'] > $today));
    $needs = timetable_end_assignments($db, $context, [$sevenB], $today, $version());
    $check($needs === 1 && $tomorrowOn > 0 && array_filter($active($sessionsOf($bLesson['slot'])), static fn(array $s): bool => $s['school_day'] > $today) === [],
        'ending an assignment ends its weekly lessons after the last day');
    $check($raises(static fn() => timetable_end_assignments($db, $context, [$sevenB], $today, $version())) === 'gone', 'an ended assignment cannot end twice');
    $aSci = (int) school_query($db, 'SELECT assignment_id FROM teacher_assignment WHERE teacher_id=? AND class_id=? AND subject_id=?', [$teacher, $c7a, $science])->fetchColumn();
    school_query($db, 'UPDATE teacher_assignment SET first_day=?, last_day=? WHERE assignment_id=?',
        [(new DateTimeImmutable($today))->modify('-10 days')->format('Y-m-d'), (new DateTimeImmutable($today))->modify('-1 day')->format('Y-m-d'), $aSci]);
    $check(array_intersect($mine, $visible($teacher)) === [], 'after the last day the teacher no longer reaches those lessons');
    $check((bool) school_query($db, 'SELECT 1 FROM attendance_session_revision WHERE session_id=?', [$kept['session_id']])->fetchColumn(), 'saved records stay');

    // Bell schedules (043, owner decision 2026-12-18): school-specific with an authorization, district defaults, planned changes.
    $bell = timetable_save_lesson($db, $context, null, $lesson($math, $other, $c7b, 4, $p['Period 2']), $version());
    $from = (new DateTimeImmutable($today))->modify('+7 days')->format('Y-m-d');
    $us = (new DateTimeImmutable($from))->format('m/d/Y');
    $row = static fn(string $name, string $s, string $e, string $kind = 'lesson', array $d = [1, 2, 3, 4, 5]): array => ['name' => $name, 'kind' => $kind, 'starts' => $s, 'ends' => $e, 'days' => $d];
    $full = [$row('Period 1', '08:10', '09:00'), $row('Morning break', '09:00', '09:15', 'break'), $row('Period 2', '09:15', '10:05'),
        $row('Period 3', '10:10', '11:00'), $row('Period 4', '11:05', '11:55'), $row('Period 5', '13:00', '13:50'), $row('Period 6', '14:00', '14:50'),
        $row('Clubs', '15:00', '15:50', 'lesson', [3])];
    $form = static fn(array $periods, array $extra = []): array => $extra + ['schedule_name' => 'Winter bell periods', 'effective_from' => $us,
        'approval_ref' => 'qa-district-approval-' . $tag, 'reason' => 'Later start in winter (fictional).', 'periods' => $periods];
    $invalid = static function (callable $fn): string {
        try {
            $fn();
        } catch (BellScheduleInvalid $e) {
            return $e->field;
        } catch (Throwable $e) {
            return get_class($e) . ': ' . $e->getMessage();
        }
        return 'none';
    };
    $schedules = static fn(): int => (int) school_query($db, 'SELECT COUNT(*) FROM bell_schedule WHERE schedule_id>? AND schedule_id<>?', [$f['schedule_floor'], $f['schedule']])->fetchColumn();
    // District authorization (045, registered mode): issued by an Administrator with a grant for the school.
    $admin = (int) school_query($db, 'SELECT administrator_id FROM active_verified_school_grant WHERE school_id=? ORDER BY grant_id LIMIT 1', [$school])->fetchColumn();
    $check(bell_authorization_mode() === 'registered', 'bell authorizations are registered by default');
    $check($invalid(static fn() => bell_save_school_schedule($db, $context, $form($full))) === 'approval_ref' && $schedules() === 0,
        'a reference the district has not issued is refused');
    $authUntil = min((new DateTimeImmutable($from))->modify('+14 days')->format('Y-m-d'), $f['year']['ends'] ?? (new DateTimeImmutable($from))->format('Y-m-d'));
    $authForm = ['reference' => 'qa-district-approval-' . $tag, 'valid_from' => (new DateTimeImmutable($today))->format('m/d/Y'),
        'valid_until' => (new DateTimeImmutable(max($from, $authUntil)))->format('m/d/Y'), 'reason' => 'Winter start (fictional).'];
    $check($raises(static fn() => bell_grant_school_authorization($db, $principal, $school, $authForm)) === SchoolScopeDenied::class,
        'a principal cannot issue a district authorization');
    $auth = bell_grant_school_authorization($db, $admin, $school, $authForm);
    $check($invalid(static fn() => bell_grant_school_authorization($db, $admin, $school, $authForm)) === 'reference'
        && count(bell_school_authorizations($db, $school)) >= 1, 'an authorization is issued once per reference and listed as open');
    // D-057: Add exception asks only for the days; the reference is generated and the reason is fixed. Ending it needs no reason.
    $plain = bell_grant_school_authorization($db, $admin, $school, ['valid_from' => $authForm['valid_from'], 'valid_until' => $authForm['valid_until']]);
    $plainRow = school_query($db, 'SELECT reference, reason FROM bell_authorization WHERE authorization_id=?', [$plain])->fetch(PDO::FETCH_ASSOC);
    bell_revoke_school_authorization($db, $admin, $plain, '');
    $check(str_starts_with((string) $plainRow['reference'], 'exception-') && trim((string) $plainRow['reason']) !== ''
        && school_query($db, 'SELECT revoke_reason FROM bell_authorization WHERE authorization_id=?', [$plain])->fetchColumn() !== '',
        'an exception needs only its days; it gets a reference and a reason, and ends without a typed reason');
    // Its generated reference is not tagged for the fixture cleanup, so it goes now.
    school_query($db, "DELETE FROM timetable_audit WHERE action IN ('bell_authorization','revoke_bell_authorization') AND entity_id=?", [$plain]);
    school_query($db, 'DELETE FROM bell_authorization WHERE authorization_id=?', [$plain]);
    $check($invalid(static fn() => bell_save_school_schedule($db, $context, $form($full, ['effective_from' => date('m/d/Y', strtotime($today))]))) === 'effective_from'
        && $invalid(static fn() => bell_save_school_schedule($db, $context, $form([$row('Period 1', '08:00', '09:00'), $row('Period 2', '08:30', '09:30')]))) === 'period_1_starts'
        && $invalid(static fn() => bell_save_school_schedule($db, $context, $form([$row('Period 1', '08:00', '09:00'), $row('period 1', '10:00', '11:00')]))) === 'period_1_name'
        && $invalid(static fn() => bell_save_school_schedule($db, $context, $form([$row('Lunch', '12:00', '12:30', 'break')]))) === 'periods'
        && $invalid(static fn() => bell_save_school_schedule($db, $context, $form([$row('Period 1', '09:00', '08:00')]))) === 'period_0_ends'
        && $schedules() === 0, 'a school schedule needs an authorization, a later first day, named periods that do not overlap, and a lesson; nothing is written otherwise');
    $check($invalid(static fn() => bell_save_school_schedule($db, $context, $form([$row('Period 1', '08:00', '08:50'), $row('Period 2', '08:30', '09:30', 'lesson', [2])]))) === 'period_1_starts'
        && $invalid(static fn() => bell_save_school_schedule($db, $context, $form([$row('Period 1', '08:00', '08:50', 'lesson', [1]), $row('Period 2', '08:30', '09:30', 'lesson', [2])]))) !== 'period_1_starts',
        'periods overlap only when they share a weekday');
    $without3 = array_values(array_filter($full, static fn(array $x): bool => $x['name'] !== 'Period 3'));
    $refused = $message(static fn() => bell_save_school_schedule($db, $context, $form($without3)));
    $check(str_contains($refused, 'Period 3 on Tuesday') && $schedules() === 0,
        'a schedule that drops a period that weekly lessons use is refused and names them');
    $check($raises(static fn() => bell_save_school_schedule($db, ['viewer' => ['userID' => $teacher], 'school' => $school], $form($full))) === SchoolScopeDenied::class,
        'a teacher cannot set bell periods');
    $saved = bell_save_school_schedule($db, $context, $form($full));
    $check((int) school_query($db, 'SELECT used_schedule_id FROM bell_authorization WHERE authorization_id=?', [$auth])->fetchColumn() === $saved['schedule']
        && $raises(static fn() => bell_revoke_school_authorization($db, $admin, $auth, 'No longer needed (fictional).')) === 'bell_authorization_used',
        'the schedule uses the authorization, which then cannot be withdrawn');
    $planned = bell_planned($db, $school, $today);
    $check($saved['from'] === $from && $saved['moved'] >= 3 && count($planned) === 1 && $planned[0]['schedule_name'] === 'Winter bell periods'
        && bell_schedule_on($db, $school, $today)['schedule_id'] == $f['schedule'] && bell_schedule_on($db, $school, $from)['source'] === 'school',
        'the school schedule is planned from its first day; until then the current periods stay');
    $check(count(timetable_periods($db, $school, $today)) === 6 && count(timetable_periods($db, $school, $from)) === 7,
        'the lesson periods of a day come from the schedule in force (breaks are not lesson periods)');
    $copy = school_query($db, 'SELECT slot_id, first_day, period_id FROM timetable_slot WHERE moved_from=? AND ended_at IS NULL', [$bell['slot']])->fetch(PDO::FETCH_ASSOC);
    $localStart = static fn(array $s): string => (new DateTimeImmutable((string) school_query($db, 'SELECT starts_at FROM verified_class_session WHERE session_id=?', [$s['session_id']])->fetchColumn(),
        new DateTimeZone('UTC')))->setTimezone(timetable_zone())->format('H:i');
    $oldLive = $active($sessionsOf($bell['slot']));
    $check($copy !== false && $copy['first_day'] === $from && array_filter($oldLive, static fn(array $s): bool => $s['school_day'] >= $from) === []
        && array_filter($oldLive, static fn(array $s): bool => $localStart($s) !== '09:00') === [],
        'the weekly lesson moves to Period 2 of the new schedule from its first day; earlier lessons keep their times');
    $newLive = $copy ? $active($sessionsOf((int) $copy['slot_id'])) : [];
    if ($newLive !== []) {
        $check(array_filter($newLive, static fn(array $s): bool => $s['school_day'] < $from || $localStart($s) !== '09:15') === [],
            'from the first day its lessons are made with the new times');
    } else {
        echo 'SKIP new-time lessons: the current term ends before the first day of the new schedule' . PHP_EOL;
    }
    $check($raises(static fn() => bell_save_school_schedule($db, $context, $form($full, ['effective_from' => (new DateTimeImmutable($from))->modify('+7 days')->format('m/d/Y')]))) === 'bell_planned',
        'only one planned change at a time');
    // A lesson changed while a change is planned takes its planned copy with it.
    $changed = timetable_save_lesson($db, $context, $bell['slot'], $lesson($math, $other, $c7b, 4, $p['Period 6']), $version());
    $copies = school_query($db, 'SELECT moved_from FROM timetable_slot t WHERE ended_at IS NULL AND first_day=? AND moved_from IN (?,?)', [$from, $bell['slot'], $changed['slot']])->fetchAll(PDO::FETCH_COLUMN);
    $check(array_map('intval', $copies) === [$changed['slot']], 'changing a lesson ends its planned copy and plans the changed lesson in the new schedule');
    // Cancel: the current schedule continues and the lessons move back.
    $check($raises(static fn() => bell_cancel_school_schedule($db, $context, (int) $f['schedule'])) === 'bell_started', 'a schedule in force cannot be cancelled');
    bell_cancel_school_schedule($db, $context, $saved['schedule']);
    $onOld = (int) school_query($db, 'SELECT COUNT(*) FROM timetable_slot t JOIN school_period p ON p.period_id=t.period_id
        WHERE t.school_id=? AND t.ended_at IS NULL AND p.schedule_id=?', [$school, $saved['schedule']])->fetchColumn();
    $check(bell_planned($db, $school, $today) === [] && bell_schedule_on($db, $school, $from)['schedule_id'] == $f['schedule'] && $onOld === 0,
        'cancelling the planned change keeps the current periods; no weekly lesson stays on the cancelled schedule');
    bell_revoke_school_authorization($db, $admin, $auth, 'No longer needed (fictional).');
    $check($invalid(static fn() => bell_save_school_schedule($db, $context, $form($full))) === 'approval_ref',
        'cancelling frees the authorization; once withdrawn it cannot be used');
    // District default (Codex's Administrator portal calls this service).
    $check($raises(static fn() => bell_save_district_schedule($db, $principal, (int) $f['year']['org'], $form($full))) === SchoolScopeDenied::class,
        'only an administrator sets the district default');
    $check($raises(static fn() => bell_save_district_schedule($db, $admin, 0, $form($full))) === SchoolScopeDenied::class,
        'an active administrator cannot change district defaults outside their verified organization');
    $district = bell_save_district_schedule($db, $admin, (int) $f['year']['org'], ['schedule_name' => 'District bell periods', 'effective_from' => $us, 'periods' => $full]);
    $check(bell_schedule_on($db, $school, $from)['source'] === 'school' && $district['moved'] === 0,
        "a school with its own schedule keeps it when the district default changes; none of its lessons move");
    school_query($db, 'UPDATE bell_schedule SET cancelled_by=?, cancelled_at=UTC_TIMESTAMP(6) WHERE schedule_id=?', [$principal, $f['schedule']]);
    $fallback = bell_schedule_on($db, $school, $from);
    school_query($db, 'UPDATE bell_schedule SET cancelled_by=NULL, cancelled_at=NULL WHERE schedule_id=?', [$f['schedule']]);
    $check($fallback !== null && $fallback['source'] === 'district' && (int) $fallback['schedule_id'] === $district['schedule'],
        'without its own schedule a school follows the district default');
    // D-057 Edit period: one period of the planned district change is changed; the change is written again whole.
    $org = (int) $f['year']['org'];
    $p1 = (int) school_query($db, "SELECT period_id FROM school_period WHERE schedule_id=? AND period_label='Period 1'", [$district['schedule']])->fetchColumn();
    $check($invalid(static fn() => bell_replace_district_period($db, $admin, $org, $district['schedule'], $p1,
            ['name' => 'Period 1', 'kind' => 'lesson', 'starts' => '08:10', 'ends' => '09:20', 'days' => [1, 2, 3, 4, 5]])) === 'period_1_starts'
        && school_query($db, 'SELECT cancelled_at FROM bell_schedule WHERE schedule_id=?', [$district['schedule']])->fetchColumn() === null,
        'an edited period that overlaps another is refused and the planned change stays as it was');
    $check($raises(static fn() => bell_replace_district_period($db, $principal, $org, $district['schedule'], $p1, [])) === SchoolScopeDenied::class,
        'only an administrator edits a period of the district change');
    $edited = bell_replace_district_period($db, $admin, $org, $district['schedule'], $p1,
        ['name' => 'First period', 'kind' => 'lesson', 'starts' => '08:05', 'ends' => '08:55', 'days' => [1, 2, 3, 4, 5]]);
    $editedRows = bell_periods($db, $edited['schedule']);
    $editedFirst = array_values(array_filter($editedRows, static fn(array $x): bool => $x['period_label'] === 'First period'))[0] ?? null;
    $check($edited['from'] === $from && count($editedRows) === count($full) && $editedFirst !== null && $editedFirst['starts_time'] === '08:05:00'
        && school_query($db, 'SELECT cancelled_at FROM bell_schedule WHERE schedule_id=?', [$district['schedule']])->fetchColumn() !== null
        && count(array_filter(bell_planned($db, $school, $today), static fn(array $x): bool => $x['school_id'] === null)) === 1,
        'editing a period keeps the name, the first day and the other periods, and leaves one planned district change');
    bell_cancel_district_schedule($db, $admin, $org, $edited['schedule']);
    // D-057 Plan a change starts from the district default in force today, or is refused when there is none.
    $hasDefault = (bool) school_query($db, 'SELECT 1 FROM bell_schedule WHERE organization_id=? AND school_id IS NULL AND cancelled_at IS NULL AND effective_from<=? AND (ends_before IS NULL OR ends_before>?)',
        [$org, $today, $today])->fetchColumn();
    if ($hasDefault) {
        $copied = bell_plan_district_from_current($db, $admin, $org, ['schedule_name' => 'Copied bell periods', 'effective_from' => $us]);
        $check(count(bell_periods($db, $copied['schedule'])) > 0, 'a planned change starts with the current district periods');
        bell_cancel_district_schedule($db, $admin, $org, $copied['schedule']);
    } else {
        $check($invalid(static fn() => bell_plan_district_from_current($db, $admin, $org, ['schedule_name' => 'Copied', 'effective_from' => $us])) === 'start_from',
            'without current district periods a change cannot start from them');
    }

    // Teacher account status (Codex's principal_change_school_teacher_status, consumed on the P-08 record).
    require_once dirname(__DIR__, 2) . '/portal/lib/admin_accounts.php';
    $epoch = (int) school_query($db, 'SELECT auth_epoch FROM usertable WHERE userID=?', [$principal])->fetchColumn();
    $inList = static fn(string $sql, int $who): bool => (bool) school_query($db, 'SELECT 1 FROM usertable u WHERE u.userID=? AND ' . $sql,
        [$who, ...timetable_teacher_params($school, $today)])->fetchColumn();
    if (verified_teacher_schools($db, $other, $today) === [$school] && !teacher_has_future_lesson_outside_schools($db, $other, [$school])) {
        principal_change_school_teacher_status($db, $principal, $epoch, $other, true, 'left_school');
        $check(!$inList(timetable_teacher_sql(), $other) && $inList(school_staff_sql(), $other)
            && (int) school_query($db, 'SELECT account_disabled FROM usertable WHERE userID=?', [$other])->fetchColumn() === 1,
            'a turned-off teacher cannot be assigned but stays on the record, so the account can be turned on');
        principal_change_school_teacher_status($db, $principal, $epoch, $other, false, 'approved_restore');
        $check($inList(timetable_teacher_sql(), $other), 'turning the account on makes the teacher assignable again');
    } else {
        echo "SKIP teacher status checks: the second QA teacher is staffed at more than this school\n";
    }
    $check($raises(static fn() => principal_change_school_teacher_status($db, $principal, $epoch + 1, $other, true, 'left_school')) === 'SchoolScopeDenied',
        'a stale sign-in cannot change a teacher account');

    // Audit trail.
    $actions = school_query($db, 'SELECT DISTINCT action FROM timetable_audit WHERE school_id=? AND audit_id>?', [$school, $f['audit_floor']])->fetchAll(PDO::FETCH_COLUMN);
    $check(array_diff(['assign', 'add_lesson', 'change_lesson', 'remove_lesson', 'share_room', 'end_share', 'end_assignment', 'bell_schedule', 'move_lesson', 'cancel_bell_schedule'], $actions) === [], 'every change is in the audit trail');

    // P-10 Administration: rooms through Codex's principal service, and the read-only facts.
    require_once __DIR__ . '/../../portal/lib/principal_administration.php';
    $epoch = (int) school_query($db, 'SELECT auth_epoch FROM usertable WHERE userID=?', [$principal])->fetchColumn();
    $listed = array_column(principal_rooms($db, $context), 'places', 'room_id');
    $check(isset($listed[(int) $r['Lab 2']], $listed[(int) $r['Room 114']]), 'P-10 lists the rooms of the school');
    $inUse = null;
    foreach ($r as $roomId) {
        if (academic_room_has_future_use($db, $school, (int) $roomId)) {
            $inUse = (int) $roomId;
        }
    }
    $check($inUse !== null, 'a room of the fixture has lessons ahead');
    $placesBefore = (int) $listed[$inUse];
    $check($raises(static fn() => principal_update_school_room($db, $principal, $epoch, $inUse, $placesBefore - 1, true, 'qa-room-check:1')) === SchoolStateConflict::class,
        'a room with lessons ahead cannot get fewer places');
    principal_update_school_room($db, $principal, $epoch, $inUse, $placesBefore + 2, true, 'qa-room-check:2');
    $check((int) school_query($db, 'SELECT places FROM school_room WHERE room_id=?', [$inUse])->fetchColumn() === $placesBefore + 2
        && (bool) school_query($db, "SELECT 1 FROM academic_setup_audit WHERE action_code='room-save' AND entity_id=? AND actor_id=?", [$inUse, $principal])->fetchColumn(),
        'the principal gives a room more places; the change is audited');
    $check($raises(static fn() => principal_update_school_room($db, $principal, $epoch, $inUse, $placesBefore + 2, false, 'qa-room-check:3')) === SchoolStateConflict::class,
        'shared use cannot be removed while lessons are ahead');
    $check($raises(static fn() => principal_update_school_room($db, $principal, $epoch, $inUse, 30, true, 'bad reference!')) === InvalidArgumentException::class
        && $raises(static fn() => principal_update_school_room($db, $principal, $epoch + 1, $inUse, 30, true, 'qa-room-check:4')) === SchoolScopeDenied::class
        && $raises(static fn() => principal_update_school_room($db, $teacher, $epoch, $inUse, 30, true, 'qa-room-check:5')) === SchoolScopeDenied::class
        && $raises(static fn() => principal_update_school_room($db, $principal, $epoch, PHP_INT_MAX, 30, true, 'qa-room-check:6')) === SchoolScopeDenied::class,
        'a bad reference, an old session, a teacher or an unknown room is refused');
    $facts = principal_administration_facts($db, $context, $epoch);
    $check($facts['year'] !== null && $facts['scale'] === null && $facts['school_name'] !== null,
        'the school facts show the current year, and no scale until one is approved');
    $check(principal_scale_text(['B' => 80, 'F' => 0, 'A' => 90]) === 'A from 90%, B from 80%, F from 0%', 'a scale reads from the highest band');
    $check($raises(static fn() => principal_administration_facts($db, ['viewer' => ['userID' => $principal], 'school' => $school + 100000], $epoch)) === SchoolScopeDenied::class,
        'the facts of another school are refused');
} catch (Throwable $error) {
    $exit = 1;
    fwrite(STDERR, get_class($error) . ': ' . $error->getMessage() . ' (' . basename($error->getFile()) . ':' . $error->getLine() . ')' . PHP_EOL);
} finally {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    bs2_fixture_timetable_drop($db, $f === null ? null : $f + ['days' => $days]);
    foreach ($days as $day) {
        school_query($db, 'DELETE FROM academic_calendar_day WHERE day_id=?', [$day]);
    }
}
echo ($exit === 0 ? "$passed checks passed" : 'Stopped after ' . $passed . ' passing checks') . PHP_EOL;
exit($exit);
