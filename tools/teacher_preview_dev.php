<?php
declare(strict_types=1);

/*
 * V2-04 preview data for the Teacher screens, in baltimoreschool_dev only, under the shared lock.
 *   C:\xampp\php\php.exe tools\teacher_preview_dev.php up     add a fictional week of lessons for qa-teacher
 *   C:\xampp\php\php.exe tools\teacher_preview_dev.php down   remove everything that "up" added
 *   C:\xampp\php\php.exe tools\teacher_preview_dev.php allow-late   the QA principal allows late finalization of
 *       the earlier unfinished lesson (Wednesday, Period 4), through principal_allow_late_finalization()
 *
 * Writes only through the approved services where they exist: intake_verified_session() for lessons,
 * write_attendance_revision() for marks, teacher_request_correction() and principal_correct_mark()
 * for requests. Synthetic students (@example.test) without a current placement get a current
 * placement at the QA school for the preview; the QA parent gets a fictional 555-01xx phone so one
 * family can be reached. Every id and the parent's previous phone are kept in
 * storage/dev/teacher-preview.json (ignored by Git), so "down" restores exactly what was there.
 *
 * Sign-in: the QA teacher was activated through the scoped staff service, and auth_require() keeps
 * scoped staff out of every route folder named "teacher" (V2-06 review R-6, Codex). Until that rule
 * admits portal/v2/, the preview uses its own synthetic teacher, qa-preview-teacher@example.test
 * ("Alex Rivera", the name of the frames), created here with a random password that is kept only
 * in the state file and never printed. "down" removes the account again.
 *
 * Lesson times follow the clock: today's second lesson is running when "up" runs, so the
 * "Now" states can be reviewed at any time of day between 04:00 and 19:00 in New York.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../tests/cli/fixtures/dev_database_lock.php';
require_once __DIR__ . '/../portal/lib/db.php';
require_once __DIR__ . '/../portal/lib/reviewed_intake.php';
require_once __DIR__ . '/../portal/lib/principal_attendance.php';
require_once __DIR__ . '/../tests/cli/fixtures/academic_calendar_fixture.php';

if (app_env() !== 'local' || config('db.name') !== DEV_DATABASE_NAME || config('notify.live_enabled') !== false) {
    fwrite(STDERR, "Synthetic local environment required.\n");
    exit(1);
}
$db = db();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== DEV_DATABASE_NAME) {
    exit(1);
}
$state = app_root() . '/storage/dev/teacher-preview.json';
is_dir(dirname($state)) || mkdir(dirname($state), 0700, true);
$command = $argv[1] ?? '';
$id = static fn(string $email): int => (int) school_query($db, 'SELECT userID FROM usertable WHERE email=?', [$email])->fetchColumn();

if ($command === 'down') {
    if (!is_file($state)) {
        echo "Nothing to remove.\n";
        exit(0);
    }
    $s = json_decode((string) file_get_contents($state), true, 8, JSON_THROW_ON_ERROR);
    $sessions = array_map('intval', $s['sessions'] ?? []);
    if ($sessions !== []) {
        $in = implode(',', $sessions);
        $db->exec("DELETE FROM attendance_late_permission WHERE session_id IN ($in)");
        $db->exec("DELETE FROM attendance_correction WHERE session_id IN ($in)");
        $db->exec("DELETE FROM attendance_session_mark WHERE session_id IN ($in)");
        $db->exec("DELETE FROM attendance_session_revision WHERE session_id IN ($in)");
        $db->exec("DELETE FROM verified_class_roster WHERE session_id IN ($in)");
        $db->exec("DELETE FROM verified_class_session WHERE session_id IN ($in)");
    }
    foreach (array_map('intval', $s['placements'] ?? []) as $placement) {
        school_query($db, 'DELETE FROM student_school_placement WHERE period_id=?', [$placement]);
    }
    if (isset($s['access_floor'])) {
        school_query($db, 'DELETE FROM student_directory_access WHERE access_id>? AND viewer_id IN (?,?)',
            [(int) $s['access_floor'], (int) ($s['teacher'] ?? 0), (int) ($s['principal'] ?? 0)]);
    }
    if (isset($s['parent'], $s['parent_phone'])) {
        school_query($db, 'UPDATE usertable SET phone=? WHERE userID=? AND email=?', [(string) $s['parent_phone'], (int) $s['parent'], 'qa-parent@example.test']);
    }
    if (!empty($s['preview_teacher'])) {
        school_query($db, "DELETE FROM usertable WHERE userID=? AND email='qa-preview-teacher@example.test'", [(int) $s['preview_teacher']]);
    }
    if (!empty($s['calendar_year'])) {
        bs2_fixture_drop_year($db, $s['calendar_year']);
    }
    unlink($state);
    echo "Preview data removed.\n";
    exit(0);
}
if ($command === 'allow-late') {
    $s = is_file($state) ? json_decode((string) file_get_contents($state), true, 8, JSON_THROW_ON_ERROR) : [];
    if (empty($s['late_demo'])) {
        fwrite(STDERR, "No earlier unfinished lesson in the preview (it needs a day after Wednesday).\n");
        exit(1);
    }
    $principal = $id('qa-principal@example.test');
    $school = (int) (school_current_period($db, 'principal', $principal)['school_id'] ?? 0);
    $grant = principal_allow_late_finalization($db, ['viewer' => ['userID' => $principal], 'db' => $db, 'school' => $school],
        (int) $s['late_demo'], 'Network outage during the lesson (preview).');
    echo "Late finalization allowed until {$grant['valid_until']}.\n";
    exit(0);
}
if ($command !== 'up') {
    fwrite(STDERR, "Usage: teacher_preview_dev.php up|down|allow-late\n");
    exit(2);
}
if (is_file($state) || is_file(app_root() . '/storage/dev/principal-preview.json')) {
    fwrite(STDERR, "Preview data exists already; run the matching down first.\n");
    exit(1);
}

$zone = new DateTimeZone('America/New_York');
$utc = new DateTimeZone('UTC');
$now = new DateTimeImmutable('now', $zone);
if ((int) $now->format('G') < 4 || (int) $now->format('G') >= 19) {
    fwrite(STDERR, "Run between 04:00 and 19:00 New York time, so every lesson stays on its school day.\n");
    exit(1);
}
$principal = $id('qa-principal@example.test');
$other = $id('teacher1@example.test');
$qaStudent = $id('qa-student@example.test');
$parent = $id('qa-parent@example.test');
$assignment = school_current_period($db, 'principal', $principal);
$qaPlacement = school_current_period($db, 'student', $qaStudent);
if (!$principal || !$other || !$assignment || !$qaPlacement || (int) $assignment['school_id'] !== (int) $qaPlacement['school_id']) {
    fwrite(STDERR, "The QA identities must be provisioned and share a verified school.\n");
    exit(1);
}
$school = (int) $assignment['school_id'];
$students = array_map('intval', $db->query("SELECT u.userID FROM usertable u JOIN student s ON s.studentID=u.userID
    WHERE u.categoryID=5 AND u.email LIKE '%@example.test' AND u.email<>'qa-student@example.test'
      AND NOT EXISTS (SELECT 1 FROM student_school_placement p WHERE p.current_subject_id=u.userID)
      AND NOT EXISTS (SELECT 1 FROM school_authority_reconciliation c WHERE c.open_subject_id=u.userID)
    ORDER BY u.userID LIMIT 60")->fetchAll(PDO::FETCH_COLUMN));
if (count($students) < 60) {
    fwrite(STDERR, "60 synthetic students without a placement are needed.\n");
    exit(1);
}

if ($id('qa-preview-teacher@example.test')) {
    fwrite(STDERR, "The preview teacher exists already; remove it first.\n");
    exit(1);
}
$password = bin2hex(random_bytes(12));
school_query($db, "INSERT INTO usertable(email,password,categoryID,firstName,surName,phone,gender,title,email_verified,schoolID)
    VALUES ('qa-preview-teacher@example.test',?,3,'Alex','Rivera','555-0134','0','',1,?)", [hash_password($password), $school]);
$teacher = (int) $db->lastInsertId();
$record = ['teacher' => $teacher, 'preview_teacher' => $teacher, 'email' => 'qa-preview-teacher@example.test', 'password' => $password,
    'principal' => $principal, 'sessions' => [], 'placements' => [],
    'access_floor' => (int) $db->query('SELECT COALESCE(MAX(access_id),0) FROM student_directory_access')->fetchColumn()];
$save = static function () use (&$record, $state): void {
    file_put_contents($state, json_encode($record, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    @chmod($state, 0600);
};
$save();
// Final attendance needs a confirmed school day (calendar policy): a synthetic year that covers this week.
$record['calendar_year'] = bs2_fixture_current_year($db, $school, 'teacher-preview-' . bin2hex(random_bytes(3)), (new DateTimeImmutable('now', new DateTimeZone('America/New_York')))->format('Y-m-d'));
$save();

// Monday to Friday of this week; the times of day are shifted so that Period 2 runs now.
$monday = $now->modify('-' . ((int) $now->format('N') - 1) . ' days')->setTime(0, 0);
$base = $now->setTime((int) $now->format('G'), intdiv((int) $now->format('i'), 5) * 5);
$slots = ['Period 1' => [-105, 60], 'Period 2' => [-25, 60], 'Period 3' => [50, 60], 'Period 4' => [150, 60]];
$from = $monday->modify('-7 days')->setTimezone($utc)->format('Y-m-d H:i:s');
foreach ($students as $student) {
    school_query($db, "INSERT INTO student_school_placement(student_id,school_id,effective_from,confirmed_at,confirmed_by,
        confirmation_scope_ref,evidence_kind,evidence_ref,confirmation_reason) VALUES (?,?,?,?,?,'qa-preview-teacher','enrollment_record','qa-preview-teacher','initial')",
        [$student, $school, $from, $from, $principal]);
    $record['placements'][] = (int) $db->lastInsertId();
}
$save();
$placementOf = array_combine($students, $record['placements']);
$qaFrom = new DateTimeImmutable((string) school_query($db, 'SELECT effective_from FROM student_school_placement WHERE period_id=?', [$qaPlacement['period_id']])->fetchColumn(), $utc);

$classes = ['7A' => array_slice($students, 0, 26), '7B' => array_slice($students, 26, 27), '8A' => array_slice($students, 35, 25)];
$week = [1 => ['Period 1' => '7A', 'Period 2' => '7B', 'Period 4' => '8A'], 2 => ['Period 2' => '8A', 'Period 4' => '7A'],
    3 => ['Period 1' => '7A', 'Period 2' => '7B', 'Period 4' => '8A'], 4 => ['Period 1' => '7A', 'Period 2' => '7B', 'Period 3' => '8A'],
    5 => ['Period 1' => '7A', 'Period 2' => '7B', 'Period 3' => '8A']];
$lessons = [];
foreach ($week as $dayNumber => $plan) {
    $day = $monday->modify('+' . ($dayNumber - 1) . ' days');
    foreach ($plan as $slot => $class) {
        [$offset, $length] = $slots[$slot];
        $start = $day->setTime((int) $base->format('G'), (int) $base->format('i'))->modify("$offset minutes")->setTimezone($utc);
        $end = $start->modify("+$length minutes");
        $roster = array_map(static fn(int $s): array => ['student_id' => $s, 'placement_period_id' => $placementOf[$s], 'enrollment_ref' => 'qa-preview-teacher'], $classes[$class]);
        if ($class === '7B' && $start >= $qaFrom) {
            $roster[] = ['student_id' => $qaStudent, 'placement_period_id' => (int) $qaPlacement['period_id'], 'enrollment_ref' => 'qa-preview-teacher'];
        }
        try {
            $session = intake_verified_session($db, $principal, ['school_id' => $school, 'teacher_id' => $teacher, 'class_ref' => $class,
                'subject_ref' => 'qa-science', 'lesson_label' => 'Science', 'period_label' => $slot, 'timezone' => 'America/New_York',
                'starts_at' => $start->format('Y-m-d\TH:i:s\Z'), 'ends_at' => $end->format('Y-m-d\TH:i:s\Z'),
                'calendar_ref' => 'qa-fake-calendar', 'timetable_ref' => 'qa-preview-teacher', 'assignment_ref' => 'qa-attested-assignment', 'roster' => $roster]);
        } catch (SchoolStateConflict) {
            echo "Skipped $slot on day $dayNumber: it overlaps an existing reviewed lesson.\n";
            continue;
        }
        $record['sessions'][] = $session;
        $save();
        $lessons[$dayNumber][$slot] = ['id' => $session, 'roster' => array_column($roster, 'student_id'), 'started' => $start <= new DateTimeImmutable('now', $utc)];
    }
}
// Another teacher's lesson today, for the denied state.
$today = (int) $now->format('N');
$start = $now->setTime((int) $base->format('G'), (int) $base->format('i'))->modify('-25 minutes')->setTimezone($utc);
$record['sessions'][] = intake_verified_session($db, $principal, ['school_id' => $school, 'teacher_id' => $other, 'class_ref' => '7C',
    'subject_ref' => 'qa-history', 'lesson_label' => 'History', 'period_label' => 'Period 2', 'timezone' => 'America/New_York',
    'starts_at' => $start->format('Y-m-d\TH:i:s\Z'), 'ends_at' => $start->modify('+60 minutes')->format('Y-m-d\TH:i:s\Z'),
    'calendar_ref' => 'qa-fake-calendar', 'timetable_ref' => 'qa-preview-teacher', 'assignment_ref' => 'qa-attested-assignment',
    'roster' => array_map(static fn(int $s): array => ['student_id' => $s, 'placement_period_id' => $placementOf[$s], 'enrollment_ref' => 'qa-preview-teacher'], array_slice($students, 0, 6))]);
$save();

// Marks: a fixed pattern, so every screen shows Present, Late and Absent.
$mark = static fn(int $i, int $salt): string => ($i * 7 + $salt) % 23 === 0 ? 'absent' : (($i * 5 + $salt) % 19 === 0 ? 'late' : 'present');
$write = static function (int $session, string $kind, array $roster, int $salt, int $unmarked = 0) use ($db, $teacher, $mark): void {
    school_transaction($db, [$teacher], static function () use ($db, $teacher, $session, $kind, $roster, $salt, $unmarked, $mark): void {
        $lesson = verified_attendance_session($db, $session, $teacher, ROLE_TEACHER);
        $marks = [];
        foreach (array_values($roster) as $i => $student) {
            $marks[$student] = $i >= count($roster) - $unmarked ? null : $mark($i, $salt);
        }
        write_attendance_revision($db, $lesson, $teacher, ROLE_TEACHER, $kind, $lesson['revision'], $marks, null);
    });
};
foreach ($lessons as $dayNumber => $plan) {
    foreach ($plan as $slot => $l) {
        if (!$l['started'] || $dayNumber > $today) {
            continue;
        }
        if ($dayNumber === $today && $slot === 'Period 2') {
            $write($l['id'], 'draft', $l['roster'], $dayNumber, 3);            // running now: a draft, 3 without a mark
        } elseif ($dayNumber === 3 && $slot === 'Period 4') {
            $write($l['id'], 'draft', $l['roster'], $dayNumber, 2);            // an earlier day left unfinished
            if ($today > 3) {
                $record['late_demo'] = $l['id'];
                $save();
            }
        } else {
            $write($l['id'], 'finalized', $l['roster'], $dayNumber + strlen($slot));
        }
    }
}
// Requests: one waiting request from the teacher, one direct correction by the principal.
$first = $lessons[1]['Period 2'] ?? null;
if ($first !== null) {
    teacher_request_correction($db, $teacher, $first['id'], $first['roster'][0], 'late', 'Arrived at 9:20 with a note from the front office.');
}
$todayFirst = $lessons[$today]['Period 1'] ?? null;
if ($todayFirst !== null && $todayFirst['started']) {
    $lesson = school_transaction($db, [$principal], static fn(): array => verified_attendance_session($db, $todayFirst['id'], $principal, ROLE_PRINCIPAL));
    $student = $todayFirst['roster'][1];
    $current = array_column($lesson['roster'], 'mark', 'student_id')[$student];
    principal_correct_mark($db, ['viewer' => ['userID' => $principal], 'school' => $school], $todayFirst['id'], $student,
        $current === 'absent' ? 'present' : 'absent', 'Office sign-in sheet checked.', $lesson['revision']);
}
// One reachable family: the QA parent gets a fictional phone number; "down" restores the old one.
$record['parent'] = $parent;
$record['parent_phone'] = (string) school_query($db, 'SELECT phone FROM usertable WHERE userID=?', [$parent])->fetchColumn();
$save();
school_query($db, 'UPDATE usertable SET phone=? WHERE userID=?', ['555-0142', $parent]);
echo 'Preview data added: ' . count($record['sessions']) . ' lessons, ' . count($record['placements']) . " placements.\n";
