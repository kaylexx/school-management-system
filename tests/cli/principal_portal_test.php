<?php
declare(strict_types=1);

/*
 * V2-05 Principal portal: attendance figures, correction requests and decisions, the school boundary
 * and the directory, on synthetic fixtures in baltimoreschool_dev only (held under the shared lock).
 * Fixtures follow verified_workflows_http_test.php: a historical placement of the QA student and two
 * lessons imported through the approved intake, removed again at the end.
 *
 * Optional HTTP checks: set BS2_PRINCIPAL_BASE to the site root that serves this checkout
 * (for example http://127.0.0.1:8091); without it those checks are reported as skipped.
 */

require_once __DIR__ . '/fixtures/dev_database_lock.php';
require_once __DIR__ . '/fixtures/academic_calendar_fixture.php';
require_once __DIR__ . '/../../portal/lib/db.php';
require_once __DIR__ . '/../../portal/lib/reviewed_intake.php';
require_once __DIR__ . '/../../portal/lib/principal_attendance.php';
require_once __DIR__ . '/../../portal/lib/principal_directory.php';
require_once __DIR__ . '/../../portal/lib/principal_account.php';
define('BS2_TEMPLATE', true);
require_once __DIR__ . '/../../templates/shell/app.php';
require_once __DIR__ . '/../../templates/ui/portal.php';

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
if (is_file(app_root() . '/storage/dev/principal-preview.json')) {
    fwrite(STDERR, 'Preview data occupies the same synthetic lesson slot: run tools/principal_preview_dev.php down first.' . PHP_EOL);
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
$throws = static function (callable $fn, string $class): bool {
    try {
        $fn();
    } catch (Throwable $error) {
        return $error instanceof $class;
    }
    return false;
};
$id = static fn(string $email): int => (int) school_query($db, 'SELECT userID FROM usertable WHERE email=?', [$email])->fetchColumn();

$sessions = [];
$period = $historical = $historicalClassmate = $calendarYear = null;
$accessFloor = (int) $db->query('SELECT COALESCE(MAX(access_id),0) FROM student_directory_access')->fetchColumn();
$exit = 0;
$phoneBefore = null;
$invited = [];
$touchedStudent = false;
$auditPrincipal = 0;
$eventFloor = 0;
try {
    $principal = $id('qa-principal@example.test');
    $teacher = $id('qa-teacher@example.test');
    $student = $id('qa-student@example.test');
    $otherTeacher = $id('teacher1@example.test');
    if (!$principal || !$teacher || !$student || !$otherTeacher) {
        throw new RuntimeException('Provision the persistent QA identities first.');
    }
    $assignment = school_current_period($db, 'principal', $principal);
    $placement = school_current_period($db, 'student', $student);
    $school = (int) ($assignment['school_id'] ?? 0);
    if (!$school || (int) ($placement['school_id'] ?? 0) !== $school) {
        throw new RuntimeException('The QA principal and student must share a verified school.');
    }
    $context = ['viewer' => ['userID' => $principal], 'school' => $school];
    $otherSchool = (int) school_query($db, 'SELECT MIN(schoolID) FROM schooltable WHERE schoolID<>?', [$school])->fetchColumn();
    $forged = ['viewer' => ['userID' => $principal], 'school' => $otherSchool];

    // Fixtures: two elapsed lessons on one day, in a placement window that closed before the current one.
    $prefix = 'qa-v205-' . bin2hex(random_bytes(5));
    $placementStart = school_query($db, 'SELECT effective_from FROM student_school_placement WHERE period_id=?', [$placement['period_id']])->fetchColumn();
    // A weekday before the placement, not closed and without lessons of the school, inside a synthetic
    // current year (finalized attendance needs a confirmed open day). Ported from Codex's promoted test.
    $seedStart = new DateTimeImmutable($placementStart, new DateTimeZone('UTC'));
    $zone = new DateTimeZone('America/New_York');
    $start = $day = null;
    for ($daysBack = 3; $daysBack <= 15; ++$daysBack) {
        $candidate = $seedStart->modify("-$daysBack days")->setTime(16, 0);
        $candidateDay = $candidate->setTimezone($zone)->format('Y-m-d');
        if ((int) $candidate->setTimezone($zone)->format('N') > 5 || academic_day_status($db, $school, $candidateDay) === 'closed'
            || school_query($db, 'SELECT 1 FROM verified_class_session v JOIN organization_school_scope s ON s.scope_id=v.scope_id
                WHERE s.school_id=? AND v.school_day=? AND v.revoked_at IS NULL LIMIT 1', [$school, $candidateDay])->fetchColumn()) {
            continue;
        }
        $calendarYear = bs2_fixture_current_year($db, $school, $prefix, $candidateDay);
        if ($calendarYear === null) {
            continue;
        }
        $start = $candidate;
        $day = $candidateDay;
        break;
    }
    if ($start === null || academic_day_status($db, $school, $day) !== 'open') {
        throw new RuntimeException('A free confirmed synthetic school day is required.');
    }
    $end = $start->modify('+1 hour');
    $from = $start->modify('-1 hour')->format('Y-m-d H:i:s');
    school_query($db, "INSERT INTO student_school_placement(student_id,school_id,effective_from,confirmed_at,confirmed_by,
        confirmation_scope_ref,evidence_kind,evidence_ref,confirmation_reason,effective_to,closed_by,closure_scope_ref,closure_ref,closure_reason)
        VALUES (?,?,?,?,?,?,'enrollment_record',?,'initial',?,?,?,?,'superseded')",
        [$student, $school, $from, $from, $principal, $prefix, $prefix, $end->modify('+3 hours')->format('Y-m-d H:i:s'), $principal, $prefix, $prefix]);
    $historical = (int) $db->lastInsertId();
    // A second synthetic student without a placement, in the same closed window, for competing corrections.
    $classmate = (int) $db->query("SELECT u.userID FROM usertable u JOIN student s ON s.studentID=u.userID
        WHERE u.categoryID=5 AND u.email LIKE '%@example.test' AND u.email<>'qa-student@example.test'
          AND NOT EXISTS (SELECT 1 FROM student_school_placement p WHERE p.student_id=u.userID)
          AND NOT EXISTS (SELECT 1 FROM school_authority_reconciliation c WHERE c.open_subject_id=u.userID)
        ORDER BY u.userID DESC LIMIT 1")->fetchColumn();
    if (!$classmate) {
        throw new RuntimeException('A synthetic student without a placement is needed.');
    }
    school_query($db, "INSERT INTO student_school_placement(student_id,school_id,effective_from,confirmed_at,confirmed_by,
        confirmation_scope_ref,evidence_kind,evidence_ref,confirmation_reason,effective_to,closed_by,closure_scope_ref,closure_ref,closure_reason)
        VALUES (?,?,?,?,?,?,'enrollment_record',?,'initial',?,?,?,?,'superseded')",
        [$classmate, $school, $from, $from, $principal, $prefix, $prefix, $end->modify('+3 hours')->format('Y-m-d H:i:s'), $principal, $prefix, $prefix]);
    $historicalClassmate = (int) $db->lastInsertId();
    $manifest = ['school_id' => $school, 'teacher_id' => $teacher, 'class_ref' => $prefix . '-7B', 'subject_ref' => 'qa-science',
        'lesson_label' => 'Fictional science', 'period_label' => 'Period 2', 'timezone' => 'America/New_York',
        'starts_at' => $start->format('Y-m-d\TH:i:s\Z'), 'ends_at' => $end->format('Y-m-d\TH:i:s\Z'),
        'calendar_ref' => 'qa-fake-calendar', 'timetable_ref' => 'qa-fake-slot', 'assignment_ref' => 'qa-attested-assignment',
        'roster' => [['student_id' => $student, 'placement_period_id' => $historical, 'enrollment_ref' => $prefix],
            ['student_id' => $classmate, 'placement_period_id' => $historicalClassmate, 'enrollment_ref' => $prefix]]];
    $sessions[] = $saved = intake_verified_session($db, $principal, $manifest);
    $sessions[] = $unsaved = intake_verified_session($db, $principal, array_replace($manifest, ['teacher_id' => $otherTeacher, 'class_ref' => $prefix . '-7C',
        'lesson_label' => 'Fictional history', 'starts_at' => $start->modify('+2 hours')->format('Y-m-d\TH:i:s\Z'), 'ends_at' => $end->modify('+2 hours')->format('Y-m-d\TH:i:s\Z'),
        'roster' => [$manifest['roster'][0]]]));
    school_transaction($db, [$teacher], static function () use ($db, $saved, $teacher, $student, $classmate): void {
        // Seed the historical finalized record these correction tests start from.
        school_query($db,"INSERT INTO attendance_session_revision(session_id,revision_no,changed_by,change_kind,changed_at)
            VALUES (?,1,?,'finalized',UTC_TIMESTAMP(6))",[$saved,$teacher]);
        $revision = (int)$db->lastInsertId();
        foreach ([$student=>'late',$classmate=>'present'] as $id=>$mark) {
            school_query($db,'INSERT INTO attendance_session_mark(session_id,revision_id,student_id,mark) VALUES (?,?,?,?)',
                [$saved,$revision,$id,$mark]);
        }
    });
    $markOf = static function (array $lesson, int $id): ?string {
        foreach ($lesson['roster'] as $row) {
            if ((int) $row['student_id'] === $id) {
                return $row['mark'];
            }
        }
        return null;
    };
    $period = intake_reviewed_period($db, $principal, ['school_id' => $school, 'timezone' => 'America/New_York', 'start_day' => $day,
        'end_day' => $day, 'calendar_ref' => 'qa-fake-calendar', 'opportunity_source_ref' => $prefix, 'session_ids' => [$saved, $unsaved]]);
    $periodRow = ['period_id' => $period, 'start_day' => $day, 'end_day' => $day];

    // Attendance figures (P-01, P-03).
    $periods = principal_periods($db, $school);
    $check(in_array($period, array_map('intval', array_column($periods, 'period_id')), true), 'reviewed periods of the school are listed');
    $check(principal_pick_period($periods, (string) $period)['period_id'] == $period && principal_pick_period($periods, '999999999') === ($periods[0] ?? null),
        'an unknown period falls back to the newest reviewed one');
    $view = principal_period_view($db, $context, $periodRow);
    $totals = $view['report']['totals'] ?? [];
    $check($view['state'] === 'ready' && $totals['expected'] === 3 && $totals['recorded'] === 2 && $totals['attended'] === 2 && $totals['missing'] === 1,
        'the dashboard reads the reviewed report: 3 expected, 2 recorded, Late counts as attending, 1 missing');
    $breakdown = principal_period_breakdown($view);
    $check($breakdown['late'] === 1 && $breakdown['absent'] === 0 && count($breakdown['classes']) === 2
        && count($breakdown['missing']) === 1 && $breakdown['missing'][0]['lesson']['session_id'] === $unsaved,
        'P-03 counts Late, lists both classes and names the lesson without saved marks');
    $check($breakdown['classes'][$prefix . '-7C']['rate'] === null, 'a class without saved marks has no rate, not 0%');
    $unavailable = principal_period_breakdown(['state' => 'unavailable', 'lessons' => [], 'report' => ['state' => 'unavailable']]);
    $check($unavailable['late'] === null && $unavailable['absent'] === null && bs2_count($unavailable['late']) === 'Not available'
        && bs2_percent(null) === 'Not available' && bs2_count(0) === '0', 'unknown figures read "Not available", never 0');
    $none = principal_period_view($db, $context, null);
    $check($none['state'] === 'none' && $none['lessons'] === [], 'with no reviewed period nothing is read or shown');

    // Teacher requests (T-02 service) and the school boundary.
    $request = teacher_request_correction($db, $teacher, $saved, $student, 'present', 'Arrived on time; the late mark was a slip.');
    $check($request > 0, 'the lesson teacher asks for a correction of a saved mark');
    $check($throws(fn() => teacher_request_correction($db, $teacher, $saved, $student, 'absent', 'Second request'), SchoolStateConflict::class),
        'only one request per mark can wait');
    $check($throws(fn() => teacher_request_correction($db, $otherTeacher, $saved, $student, 'present', 'Not my lesson'), SchoolScopeDenied::class),
        'a teacher of another class cannot ask for a correction');
    $check($throws(fn() => teacher_request_correction($db, $teacher, $saved, $student, 'late', 'Same mark'), InvalidArgumentException::class),
        'a request must change the mark');
    $check($throws(fn() => teacher_request_correction($db, $otherTeacher, $unsaved, $student, 'present', 'Unsaved'), SchoolStateConflict::class),
        'marks that were never saved cannot be corrected');
    $check($throws(fn() => principal_correct_mark($db, $context, $saved, $student, 'absent', 'Direct change', 1), SchoolStateConflict::class),
        'a direct correction waits for the open request to be decided');
    $waiting = principal_waiting_requests($db, $school);
    $check(in_array($request, array_map('intval', array_column($waiting, 'correction_id')), true) && principal_waiting_requests($db, $otherSchool) === [],
        'waiting requests are listed for the school only');
    foreach ([
        'period view' => fn() => principal_period_view($db, $forged, $periodRow),
        'lesson' => fn() => principal_lesson($db, $forged, $saved),
        'correction' => fn() => principal_correct_mark($db, $forged, $saved, $student, 'absent', 'Other school', 1),
        'decision' => fn() => principal_decide_request($db, $forged, $request, 'apply', null),
        'students' => fn() => principal_students($db, $forged, '', null, 1),
        'student record' => fn() => principal_student($db, $forged, $student),
        'teachers' => fn() => principal_teachers($db, $forged, '', null),
        'teacher record' => fn() => principal_teacher($db, $forged, $teacher),
    ] as $what => $call) {
        $check($throws($call, SchoolScopeDenied::class), "another school is refused: $what");
    }
    $check($throws(fn() => principal_lesson($db, ['viewer' => ['userID' => $teacher], 'school' => $school], $saved), SchoolScopeDenied::class),
        'a teacher account cannot use the principal lesson service');

    // Decision: applied as a new revision; the old mark, reason, person and time are kept.
    $lesson = principal_lesson($db, $context, $saved);
    $check(isset($lesson['waiting'][$student]) && $lesson['revision'] === 1, 'the lesson shows the waiting request on revision 1');
    principal_decide_request($db, $context, $request, 'apply', null);
    $row = school_query($db, 'SELECT * FROM attendance_correction WHERE correction_id=?', [$request])->fetch(PDO::FETCH_ASSOC);
    $revision = school_query($db, 'SELECT revision_no, change_kind, reason_ref, changed_by FROM attendance_session_revision WHERE revision_id=?', [$row['applied_revision_id']])->fetch(PDO::FETCH_ASSOC);
    $lesson = principal_lesson($db, $context, $saved);
    $check($row['status'] === 'applied' && $row['previous_mark'] === 'late' && $row['requested_mark'] === 'present'
        && (int) $row['requested_by'] === $teacher && (int) $row['decided_by'] === $principal && $row['decided_at'] !== null
        && $row['reason'] === 'Arrived on time; the late mark was a slip.',
        'the applied request keeps the old mark, the new mark, the reason, both people and the time');
    $check($revision['change_kind'] === 'correction' && (int) $revision['revision_no'] === 2 && $revision['reason_ref'] === 'correction:' . $request
        && (int) $revision['changed_by'] === $principal && $markOf($lesson, $student) === 'present' && $markOf($lesson, $classmate) === 'present'
        && (int) school_query($db, 'SELECT COUNT(*) FROM attendance_session_revision WHERE session_id=?', [$saved])->fetchColumn() === 2,
        'the correction is a new revision; the first revision is kept');
    $check($throws(fn() => principal_decide_request($db, $context, $request, 'apply', null), SchoolStateConflict::class)
        && $throws(fn() => principal_decide_request($db, $context, $request, 'decline', 'Late again'), SchoolStateConflict::class),
        'a decided request cannot be decided again');

    // A request made on an older revision is refused once a competing approved correction (to another
    // student's mark) has saved a newer revision.
    $stale = teacher_request_correction($db, $teacher, $saved, $student, 'absent', 'Left before the register.');
    $competing = principal_correct_mark($db, $context, $saved, $classmate, 'late', 'Arrived after the bell.', 2);
    $counts = static fn(): array => [
        (int) school_query($db, 'SELECT COUNT(*) FROM attendance_session_revision WHERE session_id=?', [$saved])->fetchColumn(),
        (int) school_query($db, "SELECT COUNT(*) FROM attendance_correction WHERE session_id=? AND status='applied'", [$saved])->fetchColumn(),
    ];
    $check(school_query($db, 'SELECT status FROM attendance_correction WHERE correction_id=?', [$competing])->fetchColumn() === 'applied'
        && $counts() === [3, 2], 'a competing correction to another mark is applied as revision 3 while the request waits');
    $check($throws(fn() => principal_decide_request($db, $context, $stale, 'apply', null), SchoolStateConflict::class)
        && $counts() === [3, 2] && $markOf(principal_lesson($db, $context, $saved), $student) === 'present',
        'a request on an old revision is refused and writes no revision, correction or mark');
    $check($throws(fn() => principal_decide_request($db, $context, $stale, 'decline', ''), InvalidArgumentException::class),
        'declining needs a note for the teacher');
    principal_decide_request($db, $context, $stale, 'decline', 'The mark was corrected after your request. Look again.');
    $check(school_query($db, 'SELECT status FROM attendance_correction WHERE correction_id=?', [$stale])->fetchColumn() === 'declined', 'the stale request is declined with a note');

    // Withdrawal by the requester only.
    $taken = teacher_request_correction($db, $teacher, $saved, $student, 'late', 'Checking the register again.');
    $check($throws(fn() => teacher_withdraw_correction($db, $otherTeacher, $taken), SchoolScopeDenied::class), 'only the requester can take a request back');
    teacher_withdraw_correction($db, $teacher, $taken);
    $check(school_query($db, 'SELECT status FROM attendance_correction WHERE correction_id=?', [$taken])->fetchColumn() === 'withdrawn'
        && $throws(fn() => teacher_withdraw_correction($db, $teacher, $taken), SchoolStateConflict::class), 'a request is taken back once');

    // Concurrency: every correction path locks the lesson before the request row. While this test holds
    // the lesson, a decision running in another process waits for it without holding the request row,
    // so a competing direct correction (which locks the lesson, then the request) cannot deadlock with it.
    $raced = teacher_request_correction($db, $teacher, $saved, $classmate, 'present', 'The bell rang early today.');
    $holder = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', config('db.host'), (int) config('db.port', 3306), config('db.name')),
        (string) config('db.user', ''), (string) config('db.pass', ''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $holder->exec('SET SESSION innodb_lock_wait_timeout=2');
    $holder->beginTransaction();
    $holder->prepare('SELECT session_id FROM verified_class_session WHERE session_id=? FOR UPDATE')->execute([$saved]);
    $child = proc_open([PHP_BINARY, __DIR__ . '/fixtures/principal_decide_child.php', (string) $principal, (string) $school, (string) $raced],
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $ready = trim((string) fgets($pipes[1]));
    usleep(800000); // the child takes the account lock and reads the request, then waits for the lesson
    $waiting = $ready === 'ready' && proc_get_status($child)['running'];
    try {
        $holder->prepare('SELECT status FROM attendance_correction WHERE correction_id=? FOR UPDATE')->execute([$raced]);
        $requestFree = true;
    } catch (PDOException) {
        $requestFree = false;
    }
    $holder->commit();
    $outcome = trim((string) stream_get_contents($pipes[1]));
    $childErrors = trim((string) stream_get_contents($pipes[2]));
    proc_close($child);
    $check($waiting && $requestFree, 'a decision waiting for the lesson holds no lock on the request row');
    $check($outcome === 'applied' && $childErrors === '' && $counts() === [4, 3]
        && $markOf(principal_lesson($db, $context, $saved), $classmate) === 'present',
        'after the lesson is released the decision applies once, as revision 4' . ($outcome !== 'applied' ? " ($outcome $childErrors)" : ''));

    // Direct correction by the principal.
    $check($throws(fn() => principal_correct_mark($db, $context, $saved, $student, 'absent', 'Old view', 3), SchoolStateConflict::class),
        'a direct correction made from an old view is refused');
    $check($throws(fn() => principal_correct_mark($db, $context, $saved, $student, 'present', 'Same', 4), InvalidArgumentException::class)
        && $throws(fn() => principal_correct_mark($db, $context, $saved, $student, 'excused', 'No such mark', 4), InvalidArgumentException::class)
        && $throws(fn() => principal_correct_mark($db, $context, $saved, $student, 'absent', str_repeat('x', 501), 4), InvalidArgumentException::class)
        && $throws(fn() => principal_correct_mark($db, $context, $saved, $student, 'absent', '   ', 4), InvalidArgumentException::class),
        'unchanged marks, unknown marks (no Excused) and empty or long reasons are refused');
    $direct = principal_correct_mark($db, $context, $saved, $student, 'absent', 'Seen leaving before the lesson.', 4);
    $row = school_query($db, 'SELECT * FROM attendance_correction WHERE correction_id=?', [$direct])->fetch(PDO::FETCH_ASSOC);
    $check($row['status'] === 'applied' && (int) $row['requested_by'] === $principal && $row['previous_mark'] === 'present' && $row['requested_mark'] === 'absent'
        && (int) $row['base_revision_no'] === 4 && $row['applied_revision_id'] !== null && $row['reason'] === 'Seen leaving before the lesson.',
        'a direct correction is kept with its reason, person, time and revision');
    $check($throws(fn() => principal_correct_mark($db, $context, $unsaved, $student, 'present', 'Unsaved', 0), SchoolStateConflict::class),
        'the principal cannot correct marks that were never saved');

    // Directory (P-07, P-08), viewed by a separate synthetic principal so the access log count is exact.
    $auditEmail = 'qa-principal-audit-' . bin2hex(random_bytes(8)) . '@example.test';
    school_query($db, "INSERT INTO usertable(email,password,email_verified,categoryID,firstName,surName,middleName,phone,gender,title,schoolID)
        VALUES (?,?,1,2,'Fixture','Audit','','','','',?)", [$auditEmail, hash_password(bin2hex(random_bytes(24))), $school]);
    $auditPrincipal = (int) $db->lastInsertId();
    $issuer = (int) school_query($db, 'SELECT administrator_id FROM active_verified_school_grant WHERE school_id=? ORDER BY grant_id LIMIT 1', [$school])->fetchColumn();
    if (!$issuer) {
        throw new RuntimeException('Verified synthetic school grant required.');
    }
    school_certify($db, 'principal', $issuer, $auditPrincipal, $school, 'qa-directory-audit');
    $auditContext = ['viewer' => ['userID' => $auditPrincipal], 'school' => $school];
    $list = principal_students($db, $auditContext, '', null, 1);
    $check(in_array($student, array_map('intval', array_column($list['rows'], 'student_id')), true) || $list['total'] > PRINCIPAL_LIST_PAGE,
        'the student list holds students placed at the school');
    $name = school_query($db, 'SELECT firstName FROM usertable WHERE userID=?', [$student])->fetchColumn();
    $found = principal_students($db, $auditContext, (string) $name, null, 1);
    $check(in_array($student, array_map('intval', array_column($found['rows'], 'student_id')), true), 'search finds a student by name');
    $check(principal_students($db, $auditContext, 'zz-no-such-person-zz', null, 1)['total'] === 0, 'a search without a match returns no rows');
    $record = principal_student($db, $auditContext, $student);
    $check((int) $record['student_id'] === $student && is_array($record['lessons']), 'the student record opens for a student of the school');
    $check($throws(fn() => principal_student($db, $auditContext, $teacher), SchoolScopeDenied::class)
        && $throws(fn() => principal_student($db, $auditContext, $principal), SchoolScopeDenied::class), 'a non-student id opens no student record');
    $logged = (int) school_query($db, 'SELECT COUNT(*) FROM student_directory_access WHERE viewer_id=? AND school_id=?', [$auditPrincipal, $school])->fetchColumn();
    $check($logged === 4, 'each list and record view is written to the directory access log');
    $teachers = principal_teachers($db, $context, '', null);
    $ids = array_column($teachers['rows'], 'teacher_id');
    $check(in_array($teacher, $ids, true) && in_array($otherTeacher, $ids, true) && in_array('qa-science', $teachers['subjects'], true),
        'teachers of reviewed lessons are listed with their subjects');
    $one = principal_teacher($db, $context, $teacher);
    $check(in_array($prefix . '-7B', $one['classes'], true) && in_array($saved, array_map('intval', array_column($one['lessons'], 'session_id')), true),
        'the teacher record lists their classes and reviewed lessons');
    $check($throws(fn() => principal_teacher($db, $context, $student), SchoolScopeDenied::class), 'a non-teacher id opens no teacher record');

    // Account (P-11).
    $check(principal_profile_errors('Ada', 'Example', '410-555-0142') === [] && principal_profile_errors('Ada', 'Example', '') === [],
        'valid names and fictional phone numbers pass');
    $errors = principal_profile_errors('', str_repeat('a', 51), '555-01');
    $check(isset($errors['first'], $errors['last'], $errors['phone']), 'empty or long names and short phone numbers are refused');
    $check(isset(principal_profile_errors('<b>', 'Example', '')['first']), 'markup in a name is refused');
    $profile = principal_profile($db, $principal);
    $phoneBefore = $profile['phone'];
    $epoch = (int) school_query($db, 'SELECT auth_epoch FROM usertable WHERE userID=?', [$principal])->fetchColumn();
    $here = principal_assigned_to($school);
    $save = static fn(mixed $first, mixed $last, mixed $phone, int $at = -1, ?callable $assigned = null, int $who = 0, int $role = ROLE_PRINCIPAL): bool
        => principal_update_profile($db, $who ?: $principal, $role, $at < 0 ? $epoch : $at, $assigned ?? $here, $first, $last, $phone);
    $check($save($profile['firstName'], $profile['surName'], '410-555-0199') === true
        && principal_profile($db, $principal)['phone'] === '410-555-0199'
        && $save($profile['firstName'], $profile['surName'], '410-555-0199') === false,
        'the principal saves their own phone number; an unchanged form writes nothing');
    $check($throws(fn() => $save('', 'Example', ''), InvalidArgumentException::class)
        && $throws(fn() => $save('<b>', 'Example', ''), InvalidArgumentException::class)
        && $throws(fn() => $save($profile['firstName'], $profile['surName'], '555-01'), InvalidArgumentException::class)
        && $throws(fn() => $save(['Ada'], $profile['surName'], ''), InvalidArgumentException::class)
        && $throws(fn() => $save($profile['firstName'], $profile['surName'], ['410-555-0142']), InvalidArgumentException::class)
        && principal_profile($db, $principal)['phone'] === '410-555-0199',
        'the service itself refuses invalid and array-shaped values, called directly; nothing is written');
    $check(principal_form_text(['Ada']) === '' && principal_form_text(null) === '' && principal_form_text(' Ada ') === ' Ada ',
        'a posted array is shown back as an empty field, never as "Array"');
    $check($throws(fn() => $save($profile['firstName'], $profile['surName'], '410-555-0142', $epoch + 1), SchoolScopeDenied::class)
        && $throws(fn() => $save($profile['firstName'], $profile['surName'], '410-555-0142', -1, principal_assigned_to($otherSchool)), SchoolScopeDenied::class)
        && $throws(fn() => $save($profile['firstName'], $profile['surName'], '410-555-0142', -1, static fn(): bool => false), SchoolScopeDenied::class)
        && principal_profile($db, $principal)['phone'] === '410-555-0199',
        'a session epoch or school assignment that changed after the page loaded refuses the save; nothing is written');
    $check($throws(fn() => $save('A', 'B', '', -1, null, $teacher), SchoolScopeDenied::class), 'the profile service is for principals only');

    // Invite teacher (P-08) through the district request service; the rows are removed in finally.
    require_once __DIR__ . '/../../portal/lib/teacher_invitation_request.php';
    $inviteEmail = 'invite-' . $prefix . '@example.test';
    $invited[] = teacher_invitation_request($db, $principal, 'Priya', 'Anand', $inviteEmail, $epoch);
    $listed = principal_invitation_requests($db, $context);
    $check(($listed[0]['email'] ?? null) === strtolower($inviteEmail) && $listed[0]['state'] === 'pending',
        'an invitation request is saved as waiting and listed for the principal who asked');
    $check($throws(fn() => teacher_invitation_request($db, $principal, 'Priya', 'Anand', strtoupper($inviteEmail), $epoch), SchoolStateConflict::class),
        'a second request for the same waiting address is refused');
    $check($throws(fn() => teacher_invitation_request($db, $principal, 'Priya', 'Anand', 'priya@school.example', $epoch), InvalidArgumentException::class)
        && $throws(fn() => teacher_invitation_request($db, $principal, '<b>', 'Anand', 'x-' . $inviteEmail, $epoch), InvalidArgumentException::class),
        'only fictional addresses and plain names are accepted');
    $check($throws(fn() => teacher_invitation_request($db, $principal, 'Priya', 'Anand', 'y-' . $inviteEmail, $epoch + 1), SchoolScopeDenied::class)
        && $throws(fn() => teacher_invitation_request($db, $teacher, 'Priya', 'Anand', 'z-' . $inviteEmail, $epoch), SchoolScopeDenied::class),
        'an old session or a non-principal cannot ask for an invitation');
    $check($throws(fn() => principal_invitation_requests($db, ['viewer' => ['userID' => $principal], 'school' => $otherSchool]), SchoolScopeDenied::class),
        'the request list of another school is refused');
    $check((int) school_query($db, 'SELECT COUNT(*) FROM teacher_invitation_request WHERE email LIKE ?', ['%' . $inviteEmail])->fetchColumn() === 1,
        'refused requests write nothing');

    // Student account status (P-07 record) through Codex's principal service; restored in finally.
    require_once __DIR__ . '/../../portal/lib/admin_accounts.php';
    $eventFloor = (int) $db->query('SELECT COALESCE(MAX(event_id),0) FROM account_security_event')->fetchColumn();
    $studentState = static fn(): array => school_query($db, 'SELECT account_disabled, auth_epoch FROM usertable WHERE userID=?', [$student])->fetch(PDO::FETCH_NUM);
    [$offBefore, $studentEpoch] = array_map('intval', $studentState());
    $check($offBefore === 0, 'the QA student account is on before the check');
    $touchedStudent = true;
    principal_change_school_student_status($db, $principal, $epoch, $student, true, 'left_school');
    [$offNow, $epochNow] = array_map('intval', $studentState());
    $check($offNow === 1 && $epochNow === $studentEpoch + 1 && (int) principal_student($db, $context, $student)['account_disabled'] === 1,
        'turning a student off ends their sessions, and the record still opens');
    $check($throws(fn() => principal_change_school_student_status($db, $principal, $epoch, $student, true, 'approved_hold'), SchoolStateConflict::class),
        'turning off an account that is off is refused');
    $check($throws(fn() => principal_change_school_student_status($db, $principal, $epoch, $student, false, 'left_school'), SchoolScopeDenied::class)
        && $throws(fn() => principal_change_school_student_status($db, $principal, $epoch + 1, $student, false, 'approved_restore'), SchoolScopeDenied::class)
        && $throws(fn() => principal_change_school_student_status($db, $principal, $epoch, $classmate, true, 'left_school'), SchoolScopeDenied::class),
        'a wrong reason, an old session or a student without a current placement here is refused');
    principal_change_school_student_status($db, $principal, $epoch, $student, false, 'approved_restore');
    $check((int) $studentState()[0] === 0, 'turning the account on again lets the student sign in');
    $kinds = school_query($db, 'SELECT CONCAT(event_kind, ":", reason_code) FROM account_security_event WHERE event_id>? AND account_id=? AND actor_id=? ORDER BY event_id',
        [$eventFloor, $student, $principal])->fetchAll(PDO::FETCH_COLUMN);
    $check($kinds === ['disabled:left_school', 'enabled:approved_restore'], 'both changes are in the account history with their reasons');

    // HTTP checks against a server of this checkout.
    $base = getenv('BS2_PRINCIPAL_BASE');
    if (is_string($base) && $base !== '') {
        $client = curl_init(rtrim($base, '/') . '/portal/v2/principal/teachers.php');
        curl_setopt_array($client, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 15, CURLOPT_PROXY => '',
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query(['action' => 'invite', 'first' => 'Ada', 'last' => 'Example', 'email' => 'signed-out-' . $inviteEmail])]);
        curl_exec($client);
        $check(in_array(curl_getinfo($client, CURLINFO_RESPONSE_CODE), [302, 303, 401, 403], true)
            && (int) school_query($db, 'SELECT COUNT(*) FROM teacher_invitation_request WHERE email=?', ['signed-out-' . $inviteEmail])->fetchColumn() === 0,
            'signed out, an invitation post is refused and writes nothing');
        foreach (['index.php', 'attendance.php', 'lesson.php?session=' . $saved, 'students.php', 'student.php?id=' . $student, 'teachers.php', 'teacher.php?id=' . $teacher, 'account.php', 'reports.php', 'academic.php', 'report.php?term=1&class=1&student=1', 'communications.php', 'conversation.php?c=1', 'conversation.php?access=1', 'conversation.php?student=1'] as $page) {
            $client = curl_init(rtrim($base, '/') . '/portal/v2/principal/' . $page);
            curl_setopt_array($client, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 15, CURLOPT_PROXY => '']);
            curl_exec($client);
            $code = curl_getinfo($client, CURLINFO_RESPONSE_CODE);
            $check(in_array($code, [302, 303, 401, 403], true), "signed out, $page answers $code and shows no record");
        }
    } else {
        echo 'SKIP HTTP checks (set BS2_PRINCIPAL_BASE to a server of this checkout)' . PHP_EOL;
    }
} catch (Throwable $error) {
    fwrite(STDERR, 'Principal portal test stopped (' . get_class($error) . ': ' . $error->getMessage() . ').' . PHP_EOL);
    if ($error instanceof PDOException) {
        fwrite(STDERR, 'Driver code: ' . ($error->errorInfo[1] ?? 'unknown') . PHP_EOL);
    }
    $exit = 1;
} finally {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    if ($touchedStudent) {
        school_query($db, 'UPDATE usertable SET account_disabled=0 WHERE userID=? AND account_disabled=1', [$student]);
        school_query($db, 'DELETE FROM account_security_event WHERE event_id>? AND account_id=? AND actor_id=?', [$eventFloor, $student, $principal]);
    }
    if ($invited !== []) {
        $db->exec('DELETE FROM teacher_invitation_request WHERE request_id IN (' . implode(',', array_map('intval', $invited)) . ')');
    }
    if ($phoneBefore !== null) {
        school_query($db, 'UPDATE usertable SET phone=? WHERE userID=?', [$phoneBefore, $principal]);
    }
    if ($sessions !== []) {
        $in = implode(',', array_map('intval', $sessions));
        $db->exec("DELETE FROM attendance_correction WHERE session_id IN ($in)");
    }
    if ($period !== null) {
        school_query($db, 'DELETE FROM verified_attendance_period_session WHERE period_id=?', [$period]);
        school_query($db, 'DELETE FROM verified_attendance_period WHERE period_id=?', [$period]);
    }
    foreach ($sessions as $session) {
        school_query($db, 'DELETE FROM attendance_session_mark WHERE session_id=?', [$session]);
        school_query($db, 'DELETE FROM attendance_session_revision WHERE session_id=?', [$session]);
        school_query($db, 'DELETE FROM verified_class_roster WHERE session_id=?', [$session]);
        school_query($db, 'DELETE FROM verified_class_session WHERE session_id=?', [$session]);
    }
    if ($historical !== null) {
        school_query($db, 'DELETE FROM student_school_placement WHERE period_id=?', [$historical]);
    }
    if ($historicalClassmate !== null) {
        school_query($db, 'DELETE FROM student_school_placement WHERE period_id=?', [$historicalClassmate]);
    }
    school_query($db, 'DELETE FROM student_directory_access WHERE access_id>? AND viewer_id=?', [$accessFloor, $principal ?? 0]);
    if ($auditPrincipal !== 0) {
        school_query($db, 'DELETE FROM student_directory_access WHERE viewer_id=?', [$auditPrincipal]);
        school_query($db, 'DELETE FROM principal_school_review_assignment WHERE principal_id=?', [$auditPrincipal]);
        school_query($db, 'DELETE FROM usertable WHERE userID=?', [$auditPrincipal]);
    }
    bs2_fixture_drop_year($db, $calendarYear);
}
echo ($exit === 0 ? "$passed checks passed" : 'Stopped after ' . $passed . ' passing checks') . PHP_EOL;
exit($exit);
