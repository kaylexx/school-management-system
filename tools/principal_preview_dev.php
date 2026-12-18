<?php
declare(strict_types=1);

/*
 * V2-05 preview data for the Principal screens, in baltimoreschool_dev only, under the shared lock.
 *   C:\xampp\php\php.exe tools\principal_preview_dev.php up     add two fictional lessons, a reviewed period and a waiting request
 *   C:\xampp\php\php.exe tools\principal_preview_dev.php down   remove everything that "up" added
 * Uses the QA identities (qa-*@example.test) and the approved intake services; nothing else is written.
 * The ids are kept in storage/dev/principal-preview.json (ignored by Git) so "down" removes exactly them.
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
$state = app_root() . '/storage/dev/principal-preview.json';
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
    }
    if (!empty($s['period'])) {
        school_query($db, 'DELETE FROM verified_attendance_period_session WHERE period_id=?', [(int) $s['period']]);
        school_query($db, 'DELETE FROM verified_attendance_period WHERE period_id=?', [(int) $s['period']]);
    }
    foreach ($sessions as $session) {
        school_query($db, 'DELETE FROM attendance_session_mark WHERE session_id=?', [$session]);
        school_query($db, 'DELETE FROM attendance_session_revision WHERE session_id=?', [$session]);
        school_query($db, 'DELETE FROM verified_class_roster WHERE session_id=?', [$session]);
        school_query($db, 'DELETE FROM verified_class_session WHERE session_id=?', [$session]);
    }
    if (!empty($s['placement'])) {
        school_query($db, 'DELETE FROM student_school_placement WHERE period_id=?', [(int) $s['placement']]);
    }
    if (!empty($s['access_floor'])) {
        school_query($db, 'DELETE FROM student_directory_access WHERE access_id>? AND viewer_id=?', [(int) $s['access_floor'], (int) $s['principal']]);
    }
    if (isset($s['invite_floor'])) {
        // Invitation requests made in the preview (browser checks); a request the district office already decided is kept and reported.
        school_query($db, "DELETE FROM teacher_invitation_request WHERE request_id>? AND principal_id=? AND state='pending'", [(int) $s['invite_floor'], (int) $s['principal']]);
        $kept = (int) school_query($db, 'SELECT COUNT(*) FROM teacher_invitation_request WHERE request_id>? AND principal_id=?', [(int) $s['invite_floor'], (int) $s['principal']])->fetchColumn();
        if ($kept > 0) {
            echo "$kept decided invitation request(s) from the preview were kept; remove them with the Administrator flow.\n";
        }
    }
    if (isset($s['event_floor'])) {
        // Student turn-off and turn-on made in the preview (browser checks): put the account back on if the preview turned it off.
        $turnedOff = school_query($db, "SELECT DISTINCT account_id FROM account_security_event WHERE event_id>? AND actor_id=? AND event_kind='disabled'",
            [(int) $s['event_floor'], (int) $s['principal']])->fetchAll(PDO::FETCH_COLUMN);
        foreach ($turnedOff as $account) {
            school_query($db, 'UPDATE usertable SET account_disabled=0 WHERE userID=? AND categoryID=? AND account_disabled=1', [(int) $account, ROLE_STUDENT]);
        }
        school_query($db, 'DELETE FROM account_security_event WHERE event_id>? AND actor_id=?', [(int) $s['event_floor'], (int) $s['principal']]);
    }
    if (!empty($s['calendar_year'])) {
        bs2_fixture_drop_year($db, $s['calendar_year']);
    }
    unlink($state);
    echo "Preview data removed.\n";
    exit(0);
}
if ($command !== 'up') {
    fwrite(STDERR, "Usage: principal_preview_dev.php up|down\n");
    exit(2);
}
if (is_file($state)) {
    fwrite(STDERR, "Preview data exists already; run down first.\n");
    exit(1);
}

$principal = $id('qa-principal@example.test');
$teacher = $id('qa-teacher@example.test');
$student = $id('qa-student@example.test');
$other = $id('teacher1@example.test');
$placement = school_current_period($db, 'student', $student);
$assignment = school_current_period($db, 'principal', $principal);
if (!$principal || !$teacher || !$student || !$other || !$placement || (int) $assignment['school_id'] !== (int) $placement['school_id']) {
    fwrite(STDERR, "The QA identities must be provisioned and share a verified school.\n");
    exit(1);
}
$school = (int) $placement['school_id'];
$record = ['principal' => $principal, 'sessions' => [], 'access_floor' => (int) $db->query('SELECT COALESCE(MAX(access_id),0) FROM student_directory_access')->fetchColumn(),
    'invite_floor' => (int) $db->query('SELECT COALESCE(MAX(request_id),0) FROM teacher_invitation_request')->fetchColumn(),
    'event_floor' => (int) $db->query('SELECT COALESCE(MAX(event_id),0) FROM account_security_event')->fetchColumn()];
$save = static function () use (&$record, $state): void {
    file_put_contents($state, json_encode($record, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
};
$prefix = 'qa-preview';
$start = (new DateTimeImmutable((string) school_query($db, 'SELECT effective_from FROM student_school_placement WHERE period_id=?', [$placement['period_id']])->fetchColumn(), new DateTimeZone('UTC')))
    ->modify('-3 days')->setTime(14, 0);
$day = $start->setTimezone(new DateTimeZone('America/New_York'))->format('Y-m-d');
$from = $start->modify('-1 hour')->format('Y-m-d H:i:s');
school_query($db, "INSERT INTO student_school_placement(student_id,school_id,effective_from,confirmed_at,confirmed_by,
    confirmation_scope_ref,evidence_kind,evidence_ref,confirmation_reason,effective_to,closed_by,closure_scope_ref,closure_ref,closure_reason)
    VALUES (?,?,?,?,?,?,'enrollment_record',?,'initial',?,?,?,?,'superseded')",
    [$student, $school, $from, $from, $principal, $prefix, $prefix, $start->modify('+6 hours')->format('Y-m-d H:i:s'), $principal, $prefix, $prefix]);
$record['placement'] = (int) $db->lastInsertId();
// Final attendance needs a confirmed school day (calendar policy): a synthetic year that covers the lesson day.
$record['calendar_year'] = bs2_fixture_current_year($db, $school, $prefix, $day);
$save();
if ($record['calendar_year'] === null) {
    fwrite(STDERR, "A current school year that does not cover the preview day exists; run down, nothing more was added.\n");
    exit(1);
}
$lesson = static function (int $teacherId, string $class, string $label, string $slot, int $offset) use ($db, $principal, $school, $student, $start, $record): int {
    return intake_verified_session($db, $principal, ['school_id' => $school, 'teacher_id' => $teacherId, 'class_ref' => $class,
        'subject_ref' => $label, 'lesson_label' => $label, 'period_label' => $slot, 'timezone' => 'America/New_York',
        'starts_at' => $start->modify("+$offset hours")->format('Y-m-d\TH:i:s\Z'), 'ends_at' => $start->modify('+' . ($offset + 1) . ' hours')->format('Y-m-d\TH:i:s\Z'),
        'calendar_ref' => 'qa-fake-calendar', 'timetable_ref' => 'qa-preview-slot', 'assignment_ref' => 'qa-attested-assignment',
        'roster' => [['student_id' => $student, 'placement_period_id' => $record['placement'], 'enrollment_ref' => 'qa-preview']]]);
};
$record['sessions'][] = $saved = $lesson($teacher, '7B', 'Science', 'Period 2', 0);
$save();
$record['sessions'][] = $lesson($other, '7C', 'History', 'Period 4', 2);
$save();
school_transaction($db, [$teacher], static function () use ($db, $saved, $teacher, $student): void {
    $l = verified_attendance_session($db, $saved, $teacher, ROLE_TEACHER);
    write_attendance_revision($db, $l, $teacher, ROLE_TEACHER, 'finalized', 0, [$student => 'late'], null);
});
$record['period'] = intake_reviewed_period($db, $principal, ['school_id' => $school, 'timezone' => 'America/New_York', 'start_day' => $day,
    'end_day' => $day, 'calendar_ref' => 'qa-fake-calendar', 'opportunity_source_ref' => $prefix, 'session_ids' => $record['sessions']]);
$save();
teacher_request_correction($db, $teacher, $saved, $student, 'present', 'Arrived on time; the register was taken early.');
echo "Preview data added: period {$record['period']}, lessons " . implode(', ', $record['sessions']) . ".\n";
