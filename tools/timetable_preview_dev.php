<?php
declare(strict_types=1);

/*
 * V2-08 preview data for P-04 Schedule and the P-08 assignment panel, in baltimoreschool_dev only,
 * under the shared lock.
 *   C:\xampp\php\php.exe tools\timetable_preview_dev.php up     a fictional timetable at the QA school
 *   C:\xampp\php\php.exe tools\timetable_preview_dev.php down   remove everything that "up" added
 *
 * "up" builds the synthetic setting of tests/cli/fixtures/timetable_fixture.php (a current year and
 * term when none covers today, grade, Class 7A of 28 and Class 7B of 26 synthetic students, Science,
 * Math and History, six confirmed bell periods, Lab 2 and Room 114), then uses only the V2-08 services
 * as the QA principal: assignments, and weekly lessons that generate the term's lessons. The ids are
 * kept in storage/dev/timetable-preview.json (ignored by Git) so that "down" removes exactly them.
 * Sign in as the QA principal and open Schedule.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../tests/cli/fixtures/dev_database_lock.php';
require_once __DIR__ . '/../portal/lib/db.php';
require_once __DIR__ . '/../portal/lib/principal_timetable.php';
require_once __DIR__ . '/../tests/cli/fixtures/timetable_fixture.php';

if (app_env() !== 'local' || config('db.name') !== DEV_DATABASE_NAME || config('notify.live_enabled') !== false) {
    fwrite(STDERR, "Synthetic local environment required.\n");
    exit(1);
}
$db = db();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== DEV_DATABASE_NAME) {
    exit(1);
}
$state = app_root() . '/storage/dev/timetable-preview.json';
is_dir(dirname($state)) || mkdir(dirname($state), 0700, true);
$command = $argv[1] ?? '';
$id = static fn(string $email): int => (int) school_query($db, 'SELECT userID FROM usertable WHERE email=?', [$email])->fetchColumn();

if ($command === 'down') {
    if (!is_file($state)) {
        echo "Nothing to remove.\n";
        exit(0);
    }
    bs2_fixture_timetable_drop($db, json_decode((string) file_get_contents($state), true, 8, JSON_THROW_ON_ERROR));
    unlink($state);
    echo "Timetable preview removed.\n";
    exit(0);
}
if ($command !== 'up') {
    fwrite(STDERR, "Usage: timetable_preview_dev.php up|down\n");
    exit(1);
}
if (is_file($state)) {
    fwrite(STDERR, "Preview data exists already; run down first.\n");
    exit(1);
}
$principal = $id('qa-principal@example.test');
$teacher = $id('qa-teacher@example.test');
$other = $id('teacher1@example.test');
$school = (int) (school_current_period($db, 'principal', $principal)['school_id'] ?? 0);
if (!$principal || !$teacher || !$other || !$school) {
    fwrite(STDERR, "Provision the persistent QA identities first.\n");
    exit(1);
}
foreach (['SELECT 1 FROM school_room WHERE school_id=? AND room_name IN (\'Lab 2\',\'Room 114\')',
    'SELECT 1 FROM academic_class WHERE school_id=? AND class_name IN (\'7A\',\'7B\')'] as $sql) {
    if (school_query($db, $sql, [$school])->fetchColumn()) {
        fwrite(STDERR, "The preview names are in use at the QA school; nothing was added.\n");
        exit(1);
    }
}
$f = bs2_fixture_timetable($db, $school, $principal, [$teacher, $other], ['7A' => 28, '7B' => 26], 'preview-' . bin2hex(random_bytes(3)),
    ['Lab 2' => 30, 'Room 114' => 32], false);
if ($f === null) {
    fwrite(STDERR, "A current year that does not cover today exists, or too few synthetic students; nothing was added.\n");
    exit(1);
}
file_put_contents($state, json_encode($f, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
try {
    $context = ['viewer' => ['userID' => $principal], 'school' => $school];
    $today = timetable_today();
    $c = array_map(static fn(array $x): int => $x['id'], $f['classes']);
    $s = $f['subjects'];
    $p = $f['periods'];
    $r = $f['rooms'];
    timetable_assign($db, $context, $teacher, $s['Science'], [$c['7A'], $c['7B']], $today, timetable_version($db, $school));
    timetable_assign($db, $context, $other, $s['Math'], [$c['7A'], $c['7B']], $today, timetable_version($db, $school));
    $made = 0;
    foreach ([
        [$s['Science'], $teacher, $c['7A'], 1, 'Period 1', 'Room 114'], [$s['Science'], $teacher, $c['7B'], 1, 'Period 2', 'Room 114'],
        [$s['Science'], $teacher, $c['7A'], 2, 'Period 4', 'Lab 2'], [$s['Science'], $teacher, $c['7B'], 3, 'Period 2', 'Lab 2'],
        [$s['Science'], $teacher, $c['7A'], 3, 'Period 1', 'Room 114'], [$s['Science'], $teacher, $c['7B'], 4, 'Period 4', 'Room 114'],
        [$s['Science'], $teacher, $c['7A'], 5, 'Period 3', 'Lab 2'], [$s['Science'], $teacher, $c['7B'], 5, 'Period 5', 'Lab 2'],
        [$s['Math'], $other, $c['7A'], 1, 'Period 2', 'Lab 2'], [$s['Math'], $other, $c['7B'], 1, 'Period 1', 'Lab 2'],
        [$s['Math'], $other, $c['7A'], 2, 'Period 1', 'Room 114'], [$s['Math'], $other, $c['7B'], 2, 'Period 3', 'Room 114'],
        [$s['Math'], $other, $c['7A'], 4, 'Period 2', 'Lab 2'], [$s['Math'], $other, $c['7B'], 4, 'Period 1', 'Lab 2'],
    ] as [$subject, $who, $class, $day, $period, $room]) {
        $made += timetable_save_lesson($db, $context, null, ['subject' => (string) $subject, 'teacher' => (string) $who, 'class' => (string) $class,
            'day' => (string) $day, 'period' => (string) $p[$period], 'room' => (string) $r[$room]], timetable_version($db, $school))['lessons'];
    }
    // A district authorization for the school's own bell periods (045), issued through the service by an
    // Administrator with a verified grant for the school; P-10 lists it in the editor.
    $admin = (int) school_query($db, 'SELECT administrator_id FROM active_verified_school_grant WHERE school_id=? ORDER BY grant_id LIMIT 1', [$school])->fetchColumn();
    if ($admin) {
        $until = min((new DateTimeImmutable($today))->modify('+30 days')->format('Y-m-d'), (string) school_query($db, 'SELECT ends FROM academic_year WHERE year_id=?', [$f['year']['year_id']])->fetchColumn());
        bell_grant_school_authorization($db, $admin, $school, ['reference' => 'qa-district-approval-browser', 'valid_from' => (new DateTimeImmutable($today))->format('m/d/Y'),
            'valid_until' => (new DateTimeImmutable($until))->format('m/d/Y'), 'reason' => 'Fictional authorization for the local preview.']);
    }
    echo "Timetable preview added: 14 weekly lessons, $made planned lessons to the end of the term. Sign in as the QA principal and open Schedule.\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'Preview stopped (' . get_class($error) . ': ' . $error->getMessage() . '). Run down to remove it.' . PHP_EOL);
    exit(1);
}
