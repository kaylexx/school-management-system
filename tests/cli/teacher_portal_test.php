<?php
declare(strict_types=1);

/*
 * V2-04 Teacher day: taking attendance, the save rules, correction requests, the roster boundary and
 * the teacher password change, on synthetic fixtures in baltimoreschool_dev only (shared lock).
 * The fixture is its own synthetic teacher and four synthetic students with a current placement,
 * three lessons imported through the approved intake, all removed again at the end.
 *
 * Optional HTTP checks: set BS2_TEACHER_BASE to the site root that serves this checkout
 * (for example http://127.0.0.1:8091); without it those checks are reported as skipped.
 */

require_once __DIR__ . '/fixtures/dev_database_lock.php';
require_once __DIR__ . '/../../portal/lib/db.php';
require_once __DIR__ . '/../../portal/lib/reviewed_intake.php';
require_once __DIR__ . '/../../portal/lib/teacher_attendance.php';
require_once __DIR__ . '/../../portal/lib/principal_account.php';
require_once __DIR__ . '/../../portal/lib/academic_setup.php';
require_once __DIR__ . '/fixtures/academic_calendar_fixture.php';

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
foreach (['teacher-preview.json', 'principal-preview.json'] as $preview) {
    if (is_file(app_root() . '/storage/dev/' . $preview)) {
        fwrite(STDERR, "Preview data is loaded ($preview): run its down command first." . PHP_EOL);
        exit(1);
    }
}
$zone = new DateTimeZone('America/New_York');
$utc = new DateTimeZone('UTC');
$nowLocal = new DateTimeImmutable('now', $zone);
if ((int) $nowLocal->format('G') < 2 || (int) $nowLocal->format('G') >= 21) {
    fwrite(STDERR, 'Run between 02:00 and 21:00 New York time, so the lessons stay on one school day.' . PHP_EOL);
    exit(1);
}

$passed = 0;
$check = static function (bool $ok, string $label) use (&$passed): void {
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . PHP_EOL;
    if (!$ok) {
        throw new RuntimeException('Test assertion failed.');
    }
    ++$passed;
};
$conflict = static function (callable $fn): ?string {
    try {
        $fn();
    } catch (SchoolStateConflict $e) {
        return $e->getMessage();
    } catch (Throwable) {
        return 'other';
    }
    return null;
};
$throws = static function (callable $fn, string $class): bool {
    try {
        $fn();
    } catch (Throwable $error) {
        return $error instanceof $class;
    }
    return false;
};
$id = static fn(string $email): int => (int) school_query($db, 'SELECT userID FROM usertable WHERE email=?', [$email])->fetchColumn();
$revisions = static fn(int $session): int => (int) school_query($db, 'SELECT COUNT(*) FROM attendance_session_revision WHERE session_id=?', [$session])->fetchColumn();

$tag = 'qa-v204-' . bin2hex(random_bytes(4));
$sessions = $placements = $accounts = $calendarDays = [];
$year = null;
$accessFloor = (int) $db->query('SELECT COALESCE(MAX(access_id),0) FROM student_directory_access')->fetchColumn();
$exit = 0;
try {
    $principal = $id('qa-principal@example.test');
    $other = $id('teacher1@example.test');
    $assignment = school_current_period($db, 'principal', $principal);
    $school = (int) ($assignment['school_id'] ?? 0);
    if (!$principal || !$other || !$school) {
        throw new RuntimeException('Provision the persistent QA identities first.');
    }
    $students = array_map('intval', $db->query("SELECT u.userID FROM usertable u JOIN student s ON s.studentID=u.userID
        WHERE u.categoryID=5 AND u.email LIKE '%@example.test' AND u.email<>'qa-student@example.test'
          AND NOT EXISTS (SELECT 1 FROM student_school_placement p WHERE p.current_subject_id=u.userID)
          AND NOT EXISTS (SELECT 1 FROM school_authority_reconciliation c WHERE c.open_subject_id=u.userID)
        ORDER BY u.userID DESC LIMIT 4")->fetchAll(PDO::FETCH_COLUMN));
    if (count($students) < 4) {
        throw new RuntimeException('Four synthetic students without a placement are needed.');
    }
    // A synthetic teacher of our own (and a second one for the boundary); the password is random.
    $secret = bin2hex(random_bytes(10));
    foreach (['a', 'b'] as $suffix) {
        school_query($db, "INSERT INTO usertable(email,password,categoryID,firstName,surName,phone,gender,title,email_verified,schoolID)
            VALUES (?,?,3,'Fictional','Teacher','','0','',1,?)", ["$tag-$suffix@example.test", hash_password($secret), $school]);
        $accounts[] = (int) $db->lastInsertId();
    }
    [$teacher, $teacherB] = $accounts;
    $from = $nowLocal->modify('-2 days')->setTimezone($utc)->format('Y-m-d H:i:s');
    foreach ($students as $student) {
        school_query($db, "INSERT INTO student_school_placement(student_id,school_id,effective_from,confirmed_at,confirmed_by,
            confirmation_scope_ref,evidence_kind,evidence_ref,confirmation_reason) VALUES (?,?,?,?,?,?,'enrollment_record',?,'initial')",
            [$student, $school, $from, $from, $principal, $tag, $tag]);
        $placements[$student] = (int) $db->lastInsertId();
    }
    $roster = static fn(array $ids): array => array_map(static fn(int $s): array => ['student_id' => $s, 'placement_period_id' => $placements[$s], 'enrollment_ref' => $tag], $ids);
    $lesson = static function (int $who, string $class, DateTimeImmutable $start, array $ids) use ($db, $principal, $school, $tag, $roster, $utc): int {
        return intake_verified_session($db, $principal, ['school_id' => $school, 'teacher_id' => $who, 'class_ref' => "$tag-$class",
            'subject_ref' => 'qa-science', 'lesson_label' => 'Fictional science', 'period_label' => $class, 'timezone' => 'America/New_York',
            'starts_at' => $start->setTimezone($utc)->format('Y-m-d\TH:i:s\Z'), 'ends_at' => $start->modify('+50 minutes')->setTimezone($utc)->format('Y-m-d\TH:i:s\Z'),
            'calendar_ref' => 'qa-fake-calendar', 'timetable_ref' => $tag, 'assignment_ref' => 'qa-attested-assignment', 'roster' => $roster($ids)]);
    };
    $sessions[] = $now = $lesson($teacher, 'P2', $nowLocal->modify('-10 minutes'), [$students[0], $students[1], $students[2]]);
    $sessions[] = $later = $lesson($teacher, 'P5', $nowLocal->modify('+150 minutes'), [$students[0], $students[1], $students[2]]);
    $sessions[] = $earlier = $lesson($teacher, 'P1', $nowLocal->modify('-1 day'), [$students[0], $students[1], $students[2]]);
    $sessions[] = $foreign = $lesson($teacherB, 'P3', $nowLocal->modify('+60 minutes'), [$students[3]]);

    $year = bs2_fixture_current_year($db, $school, $tag, $nowLocal->format('Y-m-d'));
    if ($year === null) {
        throw new RuntimeException('Another current academic year does not cover today; the calendar checks cannot run.');
    }
    $context = ['viewer' => ['userID' => $teacher], 'db' => $db, 'school' => $school, 'timezone' => 'America/New_York',
        'today' => $nowLocal->format('Y-m-d'), 'now' => new DateTimeImmutable('now', $utc)];
    $contextB = ['viewer' => ['userID' => $teacherB]] + $context;
    [$s0, $s1, $s2, $s3] = $students;

    // Lessons and the boundary between teachers.
    $today = teacher_lessons($db, $context, $context['today'], $context['today']);
    $check(array_column($today, 'session_id') === [$now, $later], "today's lessons are the teacher's own, in time order");
    $check($today[0]['now'] && $today[0]['state'] === 'unmarked' && !$today[1]['started'], 'the running lesson is Now and unmarked; the later one has not started');
    // T-01: the day lists each lesson once, in time order; a free period (from a bell schedule in force, if any) is never a lesson.
    $plan = teacher_day_plan($db, $context, $today);
    $planLessons = array_values(array_filter($plan, static fn(array $r): bool => isset($r['lesson'])));
    $ats = array_column($plan, 'at');
    $sorted = $ats;
    sort($sorted);
    $check(array_column(array_column($planLessons, 'lesson'), 'session_id') === [$now, $later] && $ats === $sorted
        && array_filter($plan, static fn(array $r): bool => isset($r['free']) && isset($r['lesson'])) === [],
        "today's plan lists each lesson once, in time order, with free periods apart");
    $check($throws(static fn() => teacher_lesson($db, $context, $foreign), SchoolScopeDenied::class), "another teacher's lesson is denied");
    $check($throws(static fn() => teacher_save_attendance($db, $context, $foreign, 0, [$s3 => 'present']), SchoolScopeDenied::class)
        && $revisions($foreign) === 0, "a save on another teacher's lesson is denied and writes nothing");
    $view = teacher_lesson($db, $context, $now);
    $check(count($view['roster']) === 3 && $view['revision'] === 0 && $view['today'] && count($view['no_sms']) === 3,
        'the lesson shows its dated roster; families without a verified phone are flagged No SMS (no number is read out)');

    // All or nothing; a student without a mark stays without one.
    $check($throws(static fn() => teacher_save_attendance($db, $context, $now, 0, [$s0 => 'present', $s1 => 'excused', $s2 => 'late']), InvalidArgumentException::class)
        && $revisions($now) === 0, 'an unknown mark (Excused) refuses the whole save; nothing is written');
    $check($throws(static fn() => teacher_save_attendance($db, $context, $now, 0, [$s0 => 'present', $s1 => 'late']), InvalidArgumentException::class)
        && $revisions($now) === 0, 'a save without every student of the roster is refused');
    $check($throws(static fn() => teacher_save_attendance($db, $context, $now, 0, [$s0 => 'present', $s1 => 'late', $s2 => '', $s3 => 'present']), InvalidArgumentException::class)
        && $revisions($now) === 0, 'a student from outside the roster is refused');
    $draft = teacher_save_attendance($db, $context, $now, 0, [$s0 => 'present', $s1 => 'late', $s2 => '']);
    $marks = school_query($db, 'SELECT student_id, mark FROM attendance_session_mark m JOIN attendance_session_revision r ON r.revision_id=m.revision_id
        WHERE r.session_id=? AND r.revision_no=1', [$now])->fetchAll(PDO::FETCH_KEY_PAIR);
    $check(array_diff_key($draft, ['school_day' => 1]) === ['revision' => 1, 'state' => 'draft', 'marked' => 2, 'unmarked' => 1], 'with one student unmarked the save is a draft');
    $check(count($marks) === 2 && !isset($marks[$s2]), 'the unmarked student has no mark at all: never recorded as Absent');

    // Two people at once: the second save is based on an old version.
    $check($conflict(static fn() => teacher_save_attendance($db, $context, $now, 0, [$s0 => 'absent', $s1 => 'late', $s2 => 'present'])) === 'changed'
        && $revisions($now) === 1, 'a save based on an older version is refused as "changed" and writes nothing');
    $fresh = teacher_lesson($db, $context, $now);
    $check($fresh['revision'] === 1 && array_column($fresh['roster'], 'mark', 'student_id')[$s1] === 'late',
        'after the conflict the newer saved marks are loaded (the page keeps the unsaved ones)');
    // Owner policy (2026-12-17): a complete save stays a draft; only the explicit confirmation makes it final.
    $check($throws(static fn() => teacher_finalize_attendance($db, $context, $now, 1), InvalidArgumentException::class)
        && $revisions($now) === 1, 'a draft with a student unmarked cannot be made final');
    $complete = teacher_save_attendance($db, $context, $now, 1, [$s0 => 'present', $s1 => 'late', $s2 => 'absent']);
    $check(array_diff_key($complete, ['school_day' => 1]) === ['revision' => 2, 'state' => 'draft', 'marked' => 3, 'unmarked' => 0] && teacher_lesson($db, $context, $now)['complete'],
        'when every student has a mark the save is still a draft, ready to be made final');
    $check($conflict(static fn() => teacher_finalize_attendance($db, $context, $now, 1)) === 'changed' && $revisions($now) === 2,
        'confirming an older version is refused as "changed"');
    if ($year['created']) {
        school_query($db, "UPDATE academic_year SET status='planned' WHERE year_id=?", [$year['year_id']]);
        $unknownDraft = teacher_save_attendance($db, $context, $now, 2, [$s0 => 'present', $s1 => 'late', $s2 => 'absent']);
        $check(teacher_day_status($db, $school, $context['today']) === 'unknown' && $unknownDraft['state'] === 'draft'
            && $conflict(static fn() => teacher_finalize_attendance($db, $context, $now, 3)) === 'calendar_unconfirmed' && $revisions($now) === 3,
            'without a confirmed calendar a draft can be saved, but making it final is refused with its reason');
        school_query($db, "UPDATE academic_year SET status='current' WHERE year_id=?", [$year['year_id']]);
    } else {
        echo 'SKIP unknown-calendar check: an existing current year is not changed by this test' . PHP_EOL;
        teacher_save_attendance($db, $context, $now, 2, [$s0 => 'present', $s1 => 'late', $s2 => 'absent']);
    }
    $check(teacher_day_status($db, $school, $context['today']) === 'open', 'with the confirmed calendar today is open');
    $final = teacher_finalize_attendance($db, $context, $now, 3);
    $finalMarks = school_query($db, 'SELECT m.student_id, m.mark FROM attendance_session_mark m JOIN attendance_session_revision r ON r.revision_id=m.revision_id
        WHERE r.session_id=? AND r.revision_no=4 AND r.change_kind=\'finalized\'', [$now])->fetchAll(PDO::FETCH_KEY_PAIR);
    $check($final['state'] === 'finalized' && $final['revision'] === 4 && [$final['present'], $final['late'], $final['absent']] === [1, 1, 1]
        && $finalMarks == [$s0 => 'present', $s1 => 'late', $s2 => 'absent'], '"Make attendance final" makes the saved draft final with the same marks');
    $check($conflict(static fn() => teacher_save_attendance($db, $context, $now, 4, [$s0 => 'absent', $s1 => 'late', $s2 => 'absent'])) === 'finalized'
        && $conflict(static fn() => teacher_finalize_attendance($db, $context, $now, 4)) === 'finalized'
        && $revisions($now) === 4, 'a final mark cannot be changed by the teacher (DR-18)');

    // Time rules.
    $check($conflict(static fn() => teacher_save_attendance($db, $context, $later, 0, [$s0 => 'present', $s1 => 'present', $s2 => 'present'])) === 'not_started'
        && $revisions($later) === 0, 'a lesson that has not started cannot be saved');
    $check($conflict(static fn() => teacher_save_attendance($db, $context, $earlier, 0, [$s0 => 'present', $s1 => 'present', $s2 => 'present'])) === 'not_today'
        && $revisions($earlier) === 0, 'attendance of an earlier day is not taken from this page');

    // Late finalization (owner policy 2026-12-18): a previous confirmed open day, with the Principal's permission.
    $yesterday = $nowLocal->modify('-1 day')->format('Y-m-d');
    $principalContext = ['viewer' => ['userID' => $principal], 'db' => $db, 'school' => $school];
    $permissions = static fn(int $session): int => (int) school_query($db, 'SELECT COUNT(*) FROM attendance_late_permission WHERE session_id=?', [$session])->fetchColumn();
    $check($conflict(static fn() => principal_allow_late_finalization($db, $principalContext, $later, 'Teacher was away.')) !== null
        && $permissions($later) === 0, 'late finalization cannot be allowed for a lesson of today or later');
    if (academic_day_status($db, $school, $yesterday) === 'open') {
        $calendarDays[] = $shut = bs2_fixture_calendar_day($db, $year, $school, $yesterday, 'closed', $tag);
        $check($conflict(static fn() => principal_allow_late_finalization($db, $principalContext, $earlier, 'Teacher was away.')) !== null
            && $permissions($earlier) === 0, 'late finalization cannot be allowed for a day the calendar closes');
        school_query($db, 'DELETE FROM academic_calendar_day WHERE day_id=?', [$shut]);
        $calendarDays = array_values(array_diff($calendarDays, [$shut]));
        $check($throws(static fn() => principal_allow_late_finalization($db, $principalContext, $earlier, ''), InvalidArgumentException::class)
            && $permissions($earlier) === 0, 'late finalization needs a reason');
        $grant = principal_allow_late_finalization($db, $principalContext, $earlier, 'Teacher was away on a trip.');
        $check($grant['valid_until'] === $nowLocal->modify('+' . ATTENDANCE_LATE_DAYS . ' days')->format('Y-m-d') && teacher_lesson($db, $context, $earlier)['late'] !== null,
            'the Principal allows late finalization for a week; the teacher sees the permission');
        $check($conflict(static fn() => principal_allow_late_finalization($db, $principalContext, $earlier, 'Again.')) !== null && $permissions($earlier) === 1,
            'only one open permission per lesson');
        $check($throws(static fn() => principal_allow_late_finalization($db, ['viewer' => ['userID' => $teacher]] + $principalContext, $earlier, 'Self.'), Throwable::class)
            && $permissions($earlier) === 1, 'a teacher cannot allow their own late finalization');
        principal_withdraw_late_finalization($db, $principalContext, $earlier);
        $check($conflict(static fn() => teacher_save_attendance($db, $context, $earlier, 0, [$s0 => 'present', $s1 => 'present', $s2 => 'present'])) === 'not_today'
            && $revisions($earlier) === 0, 'after the permission is withdrawn the earlier lesson is closed again');
        principal_allow_late_finalization($db, $principalContext, $earlier, 'Teacher was away on a trip.');
        school_query($db, 'UPDATE attendance_late_permission SET valid_until=? WHERE session_id=? AND open_permission=1', [$yesterday, $earlier]);
        $check($conflict(static fn() => teacher_save_attendance($db, $context, $earlier, 0, [$s0 => 'present', $s1 => 'present', $s2 => 'present'])) === 'not_today'
            && $revisions($earlier) === 0, 'an expired permission allows nothing');
        $again = principal_allow_late_finalization($db, $principalContext, $earlier, 'Second week for the trip.');
        $check($permissions($earlier) === 3 && (int) school_query($db, 'SELECT COUNT(*) FROM attendance_late_permission WHERE session_id=? AND withdrawn_at IS NOT NULL', [$earlier])->fetchColumn() === 2,
            'a new permission closes the expired one; the history keeps every permission');
        $lateDraft = teacher_save_attendance($db, $context, $earlier, 0, [$s0 => 'present', $s1 => 'absent', $s2 => 'late']);
        $check($lateDraft['state'] === 'draft' && $lateDraft['school_day'] === $yesterday, 'with the permission the teacher saves the earlier lesson as a draft');
        $check($conflict(static fn() => school_transaction($db,[$teacher],static fn() =>
            write_attendance_revision($db,['session_id'=>$earlier],$teacher,ROLE_TEACHER,'finalized',1,
                [$s0=>'absent',$s1=>'absent',$s2=>'late'],null))) !== null
            && $revisions($earlier) === 1, 'the shared writer refuses to finalize modified marks');
        $lateFinal = teacher_finalize_attendance($db, $context, $earlier, 1);
        $used = school_query($db, 'SELECT used_revision, used_at FROM attendance_late_permission WHERE permission_id=?', [$again['permission']])->fetch(PDO::FETCH_ASSOC);
        $check($lateFinal['state'] === 'finalized' && (int) $used['used_revision'] === $lateFinal['revision'] && $used['used_at'] !== null,
            'the teacher makes it final late; the permission records the final revision and is used up');
        $check($conflict(static fn() => teacher_save_attendance($db, $context, $earlier, 2, [$s0 => 'absent', $s1 => 'absent', $s2 => 'late'])) === 'finalized'
            && $conflict(static fn() => principal_allow_late_finalization($db, $principalContext, $earlier, 'Once more.')) !== null,
            'once final the lesson is read-only and no new permission can be given');
    } else {
        echo 'SKIP late finalization: yesterday is not an open day in the current calendar' . PHP_EOL;
    }

    // School closures through Codex's academic_day_status() (approved calendar policy, 2026-12-17).
    $calendarDays[] = $closure = bs2_fixture_calendar_day($db, $year, $school, $context['today'], 'closed', $tag);
    $check(teacher_day_status($db, $school, $context['today']) === 'closed'
        && $conflict(static fn() => teacher_save_attendance($db, $context, $later, 0, [$s0 => 'present', $s1 => 'present', $s2 => 'present'])) === 'closed'
        && $conflict(static fn() => teacher_finalize_attendance($db, $context, $later, 0)) === 'closed'
        && teacher_lesson($db, $context, $later)['day_status'] === 'closed' && $revisions($later) === 0,
        'on a day the school calendar closes nothing can be saved or made final');
    school_query($db, 'DELETE FROM academic_calendar_day WHERE day_id=?', [$closure]);
    $calendarDays = [bs2_fixture_calendar_day($db, $year, null, $context['today'], 'closed', $tag),
        bs2_fixture_calendar_day($db, $year, $school, $context['today'], 'open', $tag)];
    $check(teacher_day_status($db, $school, $context['today']) === 'open',
        "a school's approved exception opens a day the district closes");
    foreach ($calendarDays as $day) {
        school_query($db, 'DELETE FROM academic_calendar_day WHERE day_id=?', [$day]);
    }
    $calendarDays = [];
    // Correction requests (IB-36, DR-18) through the V2-05 service.
    $request = teacher_request_correction($db, $teacher, $now, $s2, 'late', 'Arrived late with a note.');
    $view = teacher_lesson($db, $context, $now);
    $check(isset($view['waiting'][$s2]) && $view['waiting'][$s2]['requested_mark'] === 'late'
        && array_column($view['roster'], 'mark', 'student_id')[$s2] === 'absent', 'a request waits; the saved mark stays until the principal decides');
    $check($conflict(static fn() => teacher_request_correction($db, $teacher, $now, $s2, 'present', 'Second try.')) !== null,
        'only one open request per mark');
    $check($throws(static fn() => teacher_request_correction($db, $teacherB, $now, $s1, 'present', 'Not my class.'), SchoolScopeDenied::class),
        "a teacher cannot ask about another teacher's lesson");
    $check($throws(static fn() => teacher_withdraw_correction($db, $teacherB, $request), SchoolScopeDenied::class),
        "a teacher cannot take back another teacher's request");
    teacher_withdraw_correction($db, $teacher, $request);
    $view = teacher_lesson($db, $context, $now);
    $check(!isset($view['waiting'][$s2]) && $view['corrections'][0]['status'] === 'withdrawn', 'the teacher takes the request back; the history keeps it');

    // Roster (IB-22) and the student record boundary.
    [$monday, $friday] = teacher_week($context['today']);
    $list = teacher_students($db, $context, null, '', 'name', 1, $monday, $friday);
    $ids = array_column($list['rows'], 'student_id');
    sort($ids);
    $expect = [$s0, $s1, $s2];
    sort($expect);
    $check($ids === $expect && !in_array($s3, $ids, true), "the roster holds the teacher's students only");
    $record = teacher_student($db, $context, $s1, $context['today'], $context['today']);
    $check($record['counts']['late'] === 1 && count($record['lessons']) >= 1, 'the record counts the final marks of the teacher\'s own lessons');
    $check($throws(static fn() => teacher_student($db, $context, $s3, $monday, $friday), SchoolScopeDenied::class),
        'a student of another class is denied');
    $check((int) school_query($db, "SELECT COUNT(*) FROM student_directory_access WHERE access_id>? AND viewer_id=? AND scope_ref IN ('teacher-roster','teacher-student')",
        [$accessFloor, $teacher])->fetchColumn() === 2, 'each roster and record view is written to the access log');

    // Changed roster: a placement that is no longer current closes the lesson rather than guessing.
    school_query($db, "UPDATE student_school_placement SET effective_to=UTC_TIMESTAMP(6), closed_by=?, closure_scope_ref=?, closure_ref=?, closure_reason='superseded' WHERE period_id=?",
        [$principal, $tag, $tag, $placements[$s3]]);
    $check($throws(static fn() => teacher_lesson($db, $contextB, $foreign), SchoolStateConflict::class),
        'a roster whose placement changed is not shown or saved (the class list is unavailable)');

    // Password change through Codex's shared staff_change_password() (Teacher role and session epoch).
    $epoch = (int) school_query($db, 'SELECT auth_epoch FROM usertable WHERE userID=?', [$teacherB])->fetchColumn();
    $check($throws(static fn() => staff_change_password($db, $teacherB, 'wrong-password', 'new-pass-123', ROLE_TEACHER, $epoch), SchoolScopeDenied::class),
        'a wrong current password changes nothing');
    $check($throws(static fn() => staff_change_password($db, $teacherB, $secret, 'new-pass-123', ROLE_TEACHER, $epoch + 1), SchoolScopeDenied::class),
        'a session epoch that changed after the page loaded refuses the change');
    $check($throws(static fn() => staff_change_password($db, $principal, $secret, 'new-pass-123', ROLE_TEACHER, $epoch), SchoolScopeDenied::class),
        'the Teacher role does not change a principal account');
    staff_change_password($db, $teacherB, $secret, 'new-pass-123', ROLE_TEACHER, $epoch);
    $row = school_query($db, 'SELECT password, auth_epoch FROM usertable WHERE userID=?', [$teacherB])->fetch(PDO::FETCH_ASSOC);
    $check(password_verify('new-pass-123', $row['password']) && (int) $row['auth_epoch'] === $epoch + 1,
        'the new password works and every session of the teacher ends');

    // HTTP boundary.
    $base = getenv('BS2_TEACHER_BASE');
    if (is_string($base) && $base !== '') {
        foreach (['index.php', 'attendance.php', 'students.php', 'student.php?id=1', 'schedule.php', 'account.php', 'reports.php', 'report.php?term=1&class=1&subject=1', 'messages.php', 'messages.php?c=1', 'auto-absence.php'] as $page) {
            $c = curl_init(rtrim($base, '/') . '/portal/v2/teacher/' . $page);
            curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 20]);
            $response = (string) curl_exec($c);
            $code = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
            curl_close($c);
            $check($code === 303 && preg_match('~^Location: .*/portal/index\.php\r?$~mi', $response) === 1
                && stripos($response, 'Cache-Control: no-store') !== false, "signed out, $page goes to sign-in (303, no-store)");
        }
        $c = curl_init(rtrim($base, '/') . '/portal/v2/teacher/attendance.php');
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => 'action=save-attendance&session=1&revision=0&mark[1]=present', CURLOPT_TIMEOUT => 20]);
        curl_exec($c);
        $code = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        curl_close($c);
        $check($code === 303, 'a signed-out save is refused before any record is read');
    } else {
        echo 'SKIP HTTP checks (set BS2_TEACHER_BASE)' . PHP_EOL;
    }
} catch (Throwable $error) {
    fwrite(STDERR, 'Stopped: ' . get_class($error) . ': ' . $error->getMessage() . PHP_EOL);
    $exit = 1;
} finally {
    if ($sessions !== []) {
        $in = implode(',', array_map('intval', $sessions));
        $db->exec("DELETE FROM attendance_late_permission WHERE session_id IN ($in)");
        $db->exec("DELETE FROM attendance_correction WHERE session_id IN ($in)");
        $db->exec("DELETE FROM attendance_session_mark WHERE session_id IN ($in)");
        $db->exec("DELETE FROM attendance_session_revision WHERE session_id IN ($in)");
        $db->exec("DELETE FROM verified_class_roster WHERE session_id IN ($in)");
        $db->exec("DELETE FROM verified_class_session WHERE session_id IN ($in)");
    }
    foreach ($placements as $placement) {
        school_query($db, 'DELETE FROM student_school_placement WHERE period_id=?', [$placement]);
    }
    if ($accounts !== []) {
        $in = implode(',', $accounts);
        $db->exec("DELETE FROM student_directory_access WHERE access_id>$accessFloor AND viewer_id IN ($in)");
        $db->exec("DELETE FROM usertable WHERE userID IN ($in)");
    }
    if ($year !== null && $year['created']) {
        school_query($db, "UPDATE academic_year SET status='current' WHERE year_id=?", [$year['year_id']]);
    }
    bs2_fixture_drop_year($db, $year, $calendarDays);
    $left = (int) school_query($db, 'SELECT COUNT(*) FROM usertable WHERE email LIKE ?', [$tag . '%'])->fetchColumn()
        + (int) school_query($db, 'SELECT COUNT(*) FROM academic_year WHERE year_name=?', [substr('QA ' . $tag, 0, 60)])->fetchColumn()
        + (int) school_query($db, 'SELECT COUNT(*) FROM verified_class_session WHERE timetable_ref=?', [$tag])->fetchColumn()
        + (int) school_query($db, 'SELECT COUNT(*) FROM student_school_placement WHERE evidence_ref=?', [$tag])->fetchColumn();
    echo ($left === 0 ? 'PASS' : 'FAIL') . " fixtures removed ($left left)" . PHP_EOL;
    $exit = $left === 0 ? $exit : 1;
}
echo $passed . ' checks passed' . PHP_EOL;
exit($exit);
