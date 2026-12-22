<?php
declare(strict_types=1);

/*
 * Fictional preview data for the Teacher portal (T-01 to T-10), in baltimoreschool_dev only, under the shared lock.
 *   C:\xampp\php\php.exe tools\teacher_preview_dev.php up          add the fictional teacher, classes, lessons, work and messages
 *   C:\xampp\php\php.exe tools\teacher_preview_dev.php up --qa-teacher   the same data, taught by the shared QA teacher
 *       (qa-teacher@example.test) instead of a new "Alex Rivera"; purely additive: that account, its password and
 *       its earlier lessons are never changed, and "down" removes only what "up" added (the account stays)
 *   C:\xampp\php\php.exe tools\teacher_preview_dev.php down        remove exactly what "up" added
 *   C:\xampp\php\php.exe tools\teacher_preview_dev.php reload      down and up again in one step, in the same mode, so a
 *       signed-in QA teacher keeps the session (the account is never removed) and sees the new data on refresh
 *   C:\xampp\php\php.exe tools\teacher_preview_dev.php allow-late  the QA principal allows late finalization of the earlier
 *       unfinished lesson, through principal_allow_late_finalization()
 *
 * "up" adds, at the QA Principal's school and only there (every name, email and reference carries the preview tag):
 *   - the teacher "Alex Rivera" (qa-tp-teacher-<tag>@example.test) with a random password that is kept only in
 *     storage/dev/teacher-preview.json (ignored by Git) and never printed, made verified staff of the school by its
 *     verified Administrator; a second fictional teacher "Noor Haddad" whose lesson the first may not open;
 *   - 112 fictional students in four Science classes (7A 27, 7B 28, 8A 28, 8C 29; a name the school already uses
 *     gets the next free letter of the same grade), placed and enrolled from three weeks ago; every student but two
 *     has a fictional parent with a 555-01xx phone and a link the Principal approves through school_review(), so the
 *     "No SMS" sign shows for two students only;
 *   - a weekly timetable on its own bell schedule, cancelled from the start so it is never in force (the school's own
 *     schedule is unchanged), with its own rooms; lessons for last week and this week through intake_verified_session();
 *   - finalized attendance for every lesson that has ended (Present, Late and Absent only, D-030), written directly,
 *     so that no absence text is queued; the last lesson of the previous school day is left unfinished (allow-late);
 *     one waiting correction request through teacher_request_correction();
 *   - work: Homework 2 (7B, out of 50, spread as in the T-04 Results frame) and Quiz 3 (8C) with two scores missing each, and complete or open work;
 *   - two families write to the teacher through comm_start() as parents (a parent writing queues no text).
 *
 * Lesson times follow the clock: today's Period 2 is running when "up" runs (as in the frames, 9:50 during
 * 9:15–10:15). Late in the evening the later periods are shortened so that the day still ends before midnight.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../tests/cli/fixtures/dev_database_lock.php';
require_once __DIR__ . '/../portal/lib/db.php';
require_once __DIR__ . '/../portal/lib/reviewed_intake.php';
require_once __DIR__ . '/../portal/lib/principal_attendance.php';
require_once __DIR__ . '/../portal/lib/grade_work.php';
require_once __DIR__ . '/../portal/lib/staff_school.php';
require_once __DIR__ . '/../portal/lib/communications.php';
require_once __DIR__ . '/../tests/cli/fixtures/academic_calendar_fixture.php';

if (app_env() !== 'local' || config('db.name') !== DEV_DATABASE_NAME || config('notify.live_enabled') !== false) {
    fwrite(STDERR, "Synthetic local environment required.\n");
    exit(1);
}
$db = db();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== DEV_DATABASE_NAME) {
    exit(1);
}
$stateFile = app_root() . '/storage/dev/teacher-preview.json';
$command = $argv[1] ?? '';
$qaTeacher = in_array('--qa-teacher', array_slice($argv, 2), true);

/** Remove everything recorded in $s, children before parents. Safe to run on a partial state. */
function tp_drop(PDO $db, array $s): void
{
    $in = static fn(array $ids): string => $ids === [] ? '0' : implode(',', array_map('intval', $ids));
    $sessions = $in($s['sessions'] ?? []);
    // Work a tester created on T-05 in the preview's own classes goes with them (the classes are ours alone).
    $made = $db->query('SELECT work_id FROM grade_work WHERE class_id IN (' . $in($s['classes'] ?? []) . ')')->fetchAll(PDO::FETCH_COLUMN);
    $works = $in(array_merge($s['works'] ?? [], $made));
    $students = $in($s['students'] ?? []);
    // The shared QA teacher (--qa-teacher) is not ours: none of its rows is removed by user, only through what we added.
    $users = $in(array_merge($s['students'] ?? [], $s['parents'] ?? [], array_filter([empty($s['qa_teacher']) ? ($s['teacher'] ?? 0) : 0, $s['other_teacher'] ?? 0])));
    $db->exec("DELETE FROM comm_event WHERE conversation_id IN (SELECT conversation_id FROM message_conversation WHERE student_id IN ($students))");
    $db->exec("DELETE FROM message_hold WHERE conversation_id IN (SELECT conversation_id FROM message_conversation WHERE student_id IN ($students))");
    $db->exec("DELETE FROM message_conversation WHERE student_id IN ($students)");
    $db->exec("DELETE FROM notify_outbox WHERE recipient_id IN ($users) OR created_by IN ($users)");
    $db->exec("DELETE FROM comm_event WHERE actor_id IN ($users)");
    foreach ($s['memberships'] ?? [] as $membership) {
        $db->exec("DELETE FROM academic_setup_audit WHERE action_code='staff-membership-confirm' AND entity_id=" . (int) $membership);
        $db->exec('DELETE FROM verified_staff_school WHERE membership_id=' . (int) $membership);
    }
    $db->exec("DELETE FROM grade_record_access WHERE viewer_id IN ($users)");
    $db->exec("DELETE FROM grade_work_event WHERE work_id IN ($works)");
    $db->exec("DELETE FROM grade_score WHERE work_id IN ($works)");
    $db->exec("DELETE FROM grade_score_revision WHERE work_id IN ($works)");
    $db->exec("DELETE FROM grade_work WHERE work_id IN ($works)");
    $db->exec("DELETE FROM attendance_late_permission WHERE session_id IN ($sessions)");
    $db->exec("DELETE FROM attendance_correction WHERE session_id IN ($sessions)");
    $db->exec("DELETE FROM family_lesson_release WHERE session_id IN ($sessions)");
    $db->exec("DELETE FROM attendance_session_mark WHERE session_id IN ($sessions)");
    $db->exec("DELETE FROM attendance_session_revision WHERE session_id IN ($sessions)");
    $db->exec("DELETE FROM absence_suggestion WHERE session_id IN ($sessions)");
    $db->exec("DELETE FROM absence_notice WHERE session_id IN ($sessions)");
    // A reviewed attendance period that another tool built on these lessons only (same calendar reference, no
    // opportunities of its own) cannot outlive them: unlink our lessons, then drop it only if nothing else remains.
    $periods = $db->query("SELECT DISTINCT period_id FROM verified_attendance_period_session WHERE session_id IN ($sessions)")->fetchAll(PDO::FETCH_COLUMN);
    $db->exec("DELETE FROM verified_attendance_period_session WHERE session_id IN ($sessions)");
    foreach ($periods as $period) {
        $period = (int) $period;
        $db->exec("DELETE FROM verified_attendance_period WHERE period_id=$period AND academic_calendar_ref=" . $db->quote('qa-tp:' . ($s['tag'] ?? '-'))
            . " AND NOT EXISTS(SELECT 1 FROM verified_attendance_period_session x WHERE x.period_id=$period)"
            . " AND NOT EXISTS(SELECT 1 FROM verified_attendance_opportunity o WHERE o.period_id=$period)");
    }
    $db->exec("DELETE FROM verified_class_roster WHERE session_id IN ($sessions)");
    $db->exec("DELETE FROM verified_class_session WHERE session_id IN ($sessions)");
    $db->exec('DELETE FROM timetable_slot WHERE slot_id IN (' . $in($s['slots'] ?? []) . ')');
    $db->exec('DELETE FROM teacher_assignment WHERE assignment_id IN (' . $in($s['assignments'] ?? []) . ')');
    $db->exec('DELETE FROM school_period WHERE period_id IN (' . $in($s['periods'] ?? []) . ')');
    $db->exec('DELETE FROM bell_schedule WHERE schedule_id IN (' . $in(array_filter([$s['bell'] ?? 0])) . ')');
    $db->exec('DELETE FROM school_room WHERE room_id IN (' . $in($s['rooms'] ?? []) . ')');
    $db->exec('DELETE FROM verified_class_enrollment WHERE enrollment_id IN (' . $in($s['enrollments'] ?? []) . ')');
    foreach ($s['requests'] ?? [] as $r) {
        $r = (int) $r;
        $db->exec("DELETE FROM studentparenttable WHERE (parentid, studentID) IN (SELECT parentID, studentID FROM parent_link_requests WHERE requestID=$r)");
        $db->exec("DELETE FROM parent_relationship_verification WHERE request_id=$r");
        $db->exec("DELETE FROM parent_link_requests WHERE requestID=$r");
    }
    $db->exec('DELETE FROM student_school_placement WHERE period_id IN (' . $in($s['placements'] ?? []) . ')');
    $db->exec('DELETE FROM academic_class WHERE class_id IN (' . $in($s['classes'] ?? []) . ')');
    $db->exec('DELETE FROM academic_subject_catalogue WHERE subject_id IN (' . $in(array_filter([$s['subject'] ?? 0, $s['other_subject'] ?? 0])) . ')');
    $db->exec('DELETE FROM academic_grade WHERE grade_id IN (' . $in(array_values($s['grades'] ?? [])) . ')');
    foreach (['attendance_record_access' => 'viewer_id', 'student_directory_access' => 'viewer_id', 'account_security_event' => 'account_id',
        'account_email_challenges' => 'user_id', 'family_message_choice' => 'parent_id', 'parent_account_contact' => 'parent_id',
        'message_participant' => 'user_id', 'announcement_recipient' => 'user_id', 'document_access' => 'user_id',
        'student_report_access' => 'user_id'] as $table => $column) {
        $db->exec("DELETE FROM $table WHERE $column IN ($users)");
    }
    $db->exec("DELETE FROM student WHERE studentID IN ($students)");
    $db->exec("DELETE FROM usertable WHERE userID IN ($users) AND email LIKE 'qa-tp-%@example.test'");
    if (!empty($s['year']['created'])) {
        bs2_fixture_drop_year($db, $s['year']);
    }
}

if ($command === 'down' || $command === 'reload') {
    if (is_file($stateFile)) {
        $old = json_decode((string) file_get_contents($stateFile), true, 16, JSON_THROW_ON_ERROR);
        tp_drop($db, $old);
        unlink($stateFile);
        echo "Teacher preview removed.\n";
        $qaTeacher = $qaTeacher || !empty($old['qa_teacher']);
    } elseif ($command === 'down') {
        echo "Nothing to remove.\n";
    }
    if ($command === 'down') {
        exit(0);
    }
    $command = 'up';
}
if ($command === 'allow-late') {
    $s = is_file($stateFile) ? json_decode((string) file_get_contents($stateFile), true, 16, JSON_THROW_ON_ERROR) : [];
    if (empty($s['late_demo'])) {
        fwrite(STDERR, "No earlier unfinished lesson in the preview.\n");
        exit(1);
    }
    $principal = (int) school_query($db, 'SELECT userID FROM usertable WHERE email=?', ['qa-principal@example.test'])->fetchColumn();
    $grant = principal_allow_late_finalization($db, ['viewer' => ['userID' => $principal], 'db' => $db, 'school' => (int) $s['school']],
        (int) $s['late_demo'], 'Network outage during the lesson (preview).');
    echo "Late finalization allowed until {$grant['valid_until']}.\n";
    exit(0);
}
if ($command !== 'up') {
    fwrite(STDERR, "Usage: teacher_preview_dev.php up [--qa-teacher] | down | reload [--qa-teacher] | allow-late\n");
    exit(1);
}
if (is_file($stateFile)) {
    fwrite(STDERR, "The teacher preview is already loaded. Run down first.\n");
    exit(1);
}

$tag = 'tp-' . bin2hex(random_bytes(3));
$s = ['tag' => $tag, 'teacher' => 0, 'students' => [], 'parents' => [], 'requests' => [], 'placements' => [], 'enrollments' => [],
    'classes' => [], 'grades' => [], 'sessions' => [], 'works' => [], 'memberships' => [], 'slots' => [], 'assignments' => [],
    'periods' => [], 'rooms' => [], 'conversations' => [], 'year' => null];
$save = static function () use (&$s, $stateFile): void {
    if (!is_dir(dirname($stateFile))) {
        mkdir(dirname($stateFile), 0700, true);
    }
    file_put_contents($stateFile, json_encode($s, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    @chmod($stateFile, 0600);
};

try {
    $principal = (int) school_query($db, 'SELECT userID FROM usertable WHERE email=? AND categoryID=2', ['qa-principal@example.test'])->fetchColumn();
    $assignment = $principal ? school_current_period($db, 'principal', $principal) : null;
    if (!$assignment) {
        throw new RuntimeException('The QA Principal needs a verified school.');
    }
    $school = (int) $assignment['school_id'];
    $s['school'] = $school;
    $admin = (int) school_query($db, 'SELECT administrator_id FROM active_verified_school_grant WHERE school_id=? ORDER BY grant_id LIMIT 1', [$school])->fetchColumn();
    if (!$admin) {
        throw new RuntimeException('The QA school needs a verified Administrator (teacher membership).');
    }
    $zone = timetable_zone();
    $utc = new DateTimeZone('UTC');
    $now = new DateTimeImmutable('now', $zone);
    $today = $now->format('Y-m-d');
    $year = bs2_fixture_current_year($db, $school, $tag, $today);
    if ($year === null) {
        throw new RuntimeException('No current school year covers today at the QA school.');
    }
    $s['year'] = $year;
    $save();

    // The day's periods, shifted so that Period 2 runs now (frames: 9:50, Period 2 9:15–10:15). Minutes from now.
    $base = (int) $now->format('G') * 60 + intdiv((int) $now->format('i'), 5) * 5;
    $layout = [['Period 1', -110, 60], ['Period 2', -35, 60], ['Period 3', 40, 60], ['Period 4', 145, 60], ['Period 5', 220, 60]];
    if ($base - 110 < 5) {
        throw new RuntimeException('Run after 02:00 school time, so every lesson stays on its school day.');
    }
    if ($base + 280 > 23 * 60 + 55) {
        // Evening: shorten Periods 3 to 5 so that the day ends by 23:55.
        $room = 23 * 60 + 55 - ($base + 25);
        $length = max(10, min(60, intdiv($room - 15, 3)));
        foreach ([2, 3, 4] as $k => $p) {
            $layout[$p] = [$layout[$p][0], 25 + 5 + $k * ($length + 5), $length];
        }
    }
    $clock = static fn(int $minutes): string => sprintf('%02d:%02d:00', intdiv($minutes, 60), $minutes % 60);

    $user = static function (string $email, int $role, string $first, string $last, string $password, string $phone = '') use ($db, $school): int {
        if (school_query($db, 'SELECT 1 FROM usertable WHERE email=?', [$email])->fetchColumn()) {
            throw new RuntimeException('A preview email is already in use.');
        }
        school_query($db, "INSERT INTO usertable(email,password,email_verified,categoryID,firstName,surName,middleName,phone,gender,title,schoolID)
            VALUES (?,?,1,?,?,?,'',?,'','',?)", [$email, hash_password($password), $role, $first, $last, $phone, $school]);
        return (int) $db->lastInsertId();
    };
    if ($qaTeacher) {
        // The shared QA teacher made by tools/provision_qa_accounts.php; only a teacher of this school.
        $teacher = (int) school_query($db, 'SELECT userID FROM usertable WHERE email=? AND categoryID=? AND schoolID=?',
            ['qa-teacher@example.test', ROLE_TEACHER, $school])->fetchColumn();
        if ($teacher === 0) {
            throw new RuntimeException('The QA teacher account is missing or not a teacher of the QA school.');
        }
        $s['qa_teacher'] = true;
        $s['teacher'] = $teacher;
    } else {
        $s['password'] = bin2hex(random_bytes(12));
        $s['email'] = 'qa-tp-teacher-' . $tag . '@example.test';
        $s['teacher'] = $teacher = $user($s['email'], ROLE_TEACHER, 'Alex', 'Rivera', $s['password'], '555-0134');
    }
    $s['other_teacher'] = $user('qa-tp-teacher-haddad-' . $tag . '@example.test', ROLE_TEACHER, 'Noor', 'Haddad', bin2hex(random_bytes(12)));
    $save();

    // History: from the Monday of last week; placements, enrollments and memberships begin a week earlier.
    $thisMonday = (new DateTimeImmutable($today, $zone))->modify('monday this week');
    $lastMonday = $thisMonday->modify('-7 days');
    $since = $lastMonday->modify('-7 days')->format('Y-m-d');
    $yearBegins = (string) school_query($db, 'SELECT begins FROM academic_year WHERE year_id=?', [$year['year_id']])->fetchColumn();
    $since = max($since, $yearBegins);
    foreach ([$teacher, $s['other_teacher']] as $t) {
        if ($t === $teacher && $qaTeacher && verified_teacher_schools($db, $t, $today) !== []) {
            continue; // already verified staff: keep its own membership
        }
        $s['memberships'][] = confirm_teacher_school_membership($db, $admin, $school, $t, $since, null, 'qa-tp-staff:' . $tag);
        $save();
    }

    // Grades 7 and 8, Science, and the four classes.
    $order = (int) school_query($db, 'SELECT COALESCE(MAX(display_order),0)+1 FROM academic_grade WHERE organization_id=?', [$year['org']])->fetchColumn();
    foreach (['7', '8'] as $k => $g) {
        school_query($db, 'INSERT INTO academic_grade(organization_id,grade_name,display_order) VALUES (?,?,?)', [$year['org'], substr('QA Grade ' . $g . ' ' . $tag, 0, 40), $order + $k]);
        $s['grades'][$g] = (int) $db->lastInsertId();
    }
    $code = strtoupper(substr($tag, -4));
    school_query($db, 'INSERT INTO academic_subject_catalogue(school_id,grade_id,subject_name,subject_code,credits,catalogue_grade_id) VALUES (?,NULL,?,?,1,?)',
        [$school, 'Science', 'TS' . $code, $s['grades']['7']]);
    $s['subject'] = $subject = (int) $db->lastInsertId();
    school_query($db, 'INSERT INTO academic_subject_catalogue(school_id,grade_id,subject_name,subject_code,credits,catalogue_grade_id) VALUES (?,NULL,?,?,1,?)',
        [$school, 'History', 'TH' . $code, $s['grades']['8']]);
    $s['other_subject'] = (int) $db->lastInsertId();
    $save();
    $sizes = ['7A' => 27, '7B' => 28, '8A' => 28, '8C' => 29];
    $classOf = [];
    $nameOf = [];
    foreach ($sizes as $wanted => $size) {
        $name = null;
        foreach (array_merge([$wanted], array_map(static fn(string $l): string => $wanted[0] . $l, range('E', 'Z'))) as $candidate) {
            if (!school_query($db, 'SELECT 1 FROM academic_class WHERE school_id=? AND year_id=? AND class_name=?', [$school, $year['year_id'], $candidate])->fetchColumn()) {
                $name = $candidate;
                break;
            }
        }
        if ($name === null) {
            throw new RuntimeException('No free class name for ' . $wanted . '.');
        }
        school_query($db, 'INSERT INTO academic_class(school_id,year_id,grade_id,class_name) VALUES (?,?,?,?)', [$school, $year['year_id'], $s['grades'][$wanted[0]], $name]);
        $classOf[$wanted] = (int) $db->lastInsertId();
        $nameOf[$wanted] = $name;
        $s['classes'][] = $classOf[$wanted];
    }
    $save();

    // Students: fictional names; Avery Quinn in 7B and Jordan Vale in 8A, as in the frames.
    $firsts = ['Ada', 'Bram', 'Cleo', 'Dev', 'Elin', 'Femi', 'Gus', 'Hana', 'Ivo', 'Jun', 'Kira', 'Leo', 'Mina', 'Nico', 'Omar', 'Pia',
        'Rafe', 'Sana', 'Tomas', 'Uma', 'Vik', 'Wren', 'Yara', 'Zed', 'Ari', 'Bea', 'Cal', 'Dara'];
    $lasts = ['Abbot', 'Brook', 'Castell', 'Dorran', 'Ellery', 'Fenwick', 'Garnet', 'Holloway', 'Ingram', 'Jessop', 'Kestrel', 'Lorne',
        'Marlow', 'Northey', 'Orchard', 'Pellow', 'Quarry', 'Rowan', 'Selby', 'Thorne', 'Upton', 'Varley', 'Whitlow', 'Yelland'];
    $legacy = school_query($db, "SELECT s.classID,s.gradeID,s.schoolyear FROM student s JOIN usertable u ON u.userID=s.studentID
        WHERE u.email LIKE '%@example.test' ORDER BY s.studentID LIMIT 1", [])->fetch(PDO::FETCH_ASSOC);
    if (!$legacy) {
        throw new RuntimeException('No fictional student row to copy legacy class fields from.');
    }
    $sinceAt = (new DateTimeImmutable($since . ' 00:00:00', $utc))->format('Y-m-d H:i:s.u');
    $reviewed = (new DateTimeImmutable('now', $utc))->modify('-1 second')->format('Y-m-d H:i:s.u');
    $roster = [];
    $placementOf = [];
    $who = [];
    $named = ['7B' => [3 => ['Avery', 'Quinn']], '8A' => [5 => ['Jordan', 'Vale']]];
    $n = 0;
    foreach ($sizes as $class => $size) {
        for ($i = 0; $i < $size; $i++, $n++) {
            [$first, $last] = $named[$class][$i] ?? [$firsts[$n % count($firsts)], $lasts[($n * 5 + intdiv($n, count($firsts))) % count($lasts)]];
            $email = 'qa-tp-student-' . $n . '-' . $tag . '@example.test';
            $id = $user($email, ROLE_STUDENT, $first, $last, bin2hex(random_bytes(12)));
            $s['students'][] = $id;
            school_query($db, "INSERT INTO student(studentID,email,address,classID,gradeID,schoolyear) VALUES (?,?,'',?,?,?)",
                [$id, $email, $legacy['classID'], $legacy['gradeID'], $legacy['schoolyear']]);
            school_query($db, "INSERT INTO student_school_placement(student_id,school_id,effective_from,confirmed_at,confirmed_by,
                confirmation_scope_ref,evidence_kind,evidence_ref,confirmation_reason) VALUES (?,?,?,?,?,?,'enrollment_record',?,'initial')",
                [$id, $school, $sinceAt, $sinceAt, $principal, 'qa-scope:' . $tag, 'qa-placement:' . $tag]);
            $placementOf[$id] = (int) $db->lastInsertId();
            $s['placements'][] = $placementOf[$id];
            school_query($db, 'INSERT INTO verified_class_enrollment(class_id,placement_period_id,begins_on,reviewed_by,reviewed_at,evidence_ref) VALUES (?,?,?,?,?,?)',
                [$classOf[$class], $placementOf[$id], $since, $principal, $reviewed, 'qa-enrol:' . $tag]);
            $s['enrollments'][] = (int) $db->lastInsertId();
            $roster[$class][] = $id;
            $who[$first . ' ' . $last] = $id;
        }
        $save();
    }

    // Families: one fictional parent per student, linked and approved by the Principal, except two students of 7B
    // (the "No SMS" sign). Sam Quinn and Jo Vale write to the teacher below.
    $noSms = [$roster['7B'][10], $roster['7B'][21]];
    $parentOf = [];
    foreach ($s['students'] as $k => $student) {
        if (in_array($student, $noSms, true)) {
            continue;
        }
        $last = (string) school_query($db, 'SELECT surName FROM usertable WHERE userID=?', [$student])->fetchColumn();
        $first = match ($student) { $who['Avery Quinn'] => 'Sam', $who['Jordan Vale'] => 'Jo', default => $firsts[($k * 3 + 11) % count($firsts)] };
        $parent = $user('qa-tp-parent-' . $k . '-' . $tag . '@example.test', ROLE_PARENT, $first, $last, bin2hex(random_bytes(12)), sprintf('555-01%02d', $k % 100));
        $s['parents'][] = $parent;
        $parentOf[$student] = $parent;
        school_query($db, "INSERT INTO parent_link_requests(parentID,studentID,relationship) VALUES (?,?,'Parent')", [$parent, $student]);
        $request = (int) $db->lastInsertId();
        $s['requests'][] = $request;
        $save();
        school_review($db, $principal, $request, 'approved', 'school_record', 'qa-tp:' . $tag);
    }

    // Timetable: own bell schedule (cancelled, never in force), own rooms, one assignment per class.
    school_query($db, 'INSERT INTO bell_schedule(organization_id,school_id,year_id,schedule_name,effective_from,approval_ref,reason,created_by,created_at,cancelled_by,cancelled_at)
        VALUES (?,?,?,?,?,?,?,?,UTC_TIMESTAMP(6),?,UTC_TIMESTAMP(6))', [$year['org'], $school, $year['year_id'], substr('Teacher preview ' . $tag, 0, 60),
        $yearBegins, 'qa-tp:' . $tag, 'Fictional teacher preview. Never in force.', $principal, $principal]);
    $s['bell'] = (int) $db->lastInsertId();
    $periodIds = [];
    foreach ($layout as [$label, $offset, $length]) {
        school_query($db, "INSERT INTO school_period(schedule_id,school_id,year_id,period_label,period_kind,starts_time,ends_time,weekdays,confirmed_by,confirmed_at,evidence_ref)
            VALUES (?,?,?,?,'lesson',?,?,31,?,UTC_TIMESTAMP(6),?)", [$s['bell'], $school, $year['year_id'], $label, $clock($base + $offset), $clock($base + $offset + $length), $principal, 'qa-tp:' . $tag]);
        $periodIds[$label] = (int) $db->lastInsertId();
        $s['periods'][] = $periodIds[$label];
    }
    $rooms = [];
    foreach (['Room 117', 'Lab 3'] as $roomName) {
        if (school_query($db, 'SELECT 1 FROM school_room WHERE school_id=? AND room_name=?', [$school, $roomName])->fetchColumn()) {
            $rooms[$roomName] = null;
            continue;
        }
        school_query($db, 'INSERT INTO school_room(school_id,room_name,places,confirmation_ref,confirmed_by,confirmed_at) VALUES (?,?,30,?,?,UTC_TIMESTAMP(6))',
            [$school, $roomName, 'qa-tp-room:' . $tag, $principal]);
        $rooms[$roomName] = (int) $db->lastInsertId();
        $s['rooms'][] = $rooms[$roomName];
    }
    $roomOf = ['7A' => 'Room 117', '7B' => 'Room 117', '8A' => 'Lab 3', '8C' => 'Room 117'];
    $assignmentOf = [];
    foreach ($classOf as $class => $classId) {
        school_query($db, 'INSERT INTO teacher_assignment(school_id,teacher_id,subject_id,class_id,first_day,assigned_by,assigned_at) VALUES (?,?,?,?,?,?,UTC_TIMESTAMP(6))',
            [$school, $teacher, $subject, $classId, $since, $principal]);
        $assignmentOf[$class] = (int) $db->lastInsertId();
        $s['assignments'][] = $assignmentOf[$class];
    }
    // The week: today follows the frame (Periods 1 to 3, then two free periods); the other days vary.
    $todayN = min(5, (int) $now->format('N'));
    $plans = [1 => ['7A', '7B', '8A', null, '8C'], 2 => ['8C', '7A', '7B', '8A', null], 3 => ['7A', '7B', '8A', null, '8C'],
        4 => ['8C', null, '7A', '7B', '8A'], 5 => ['7A', '7B', '8A', '8C', null]];
    $plans[$todayN] = ['7A', '7B', '8A', null, null];
    $slotOf = [];
    foreach ($plans as $weekday => $plan) {
        foreach ($layout as $p => [$label]) {
            if ($plan[$p] === null) {
                continue;
            }
            school_query($db, 'INSERT INTO timetable_slot(school_id,year_id,assignment_id,weekday,period_id,room_id,first_day,created_by,created_at) VALUES (?,?,?,?,?,?,?,?,UTC_TIMESTAMP(6))',
                [$school, $year['year_id'], $assignmentOf[$plan[$p]], $weekday, $periodIds[$label], $rooms[$roomOf[$plan[$p]]], $since, $principal]);
            $slotOf[$weekday][$p] = (int) $db->lastInsertId();
            $s['slots'][] = $slotOf[$weekday][$p];
        }
    }
    $save();

    // Lessons: last week and this week, Monday to Friday, plus today on a weekend.
    $days = [];
    for ($d = $lastMonday; $d <= $thisMonday->modify('+4 days'); $d = $d->modify('+1 day')) {
        if ((int) $d->format('N') <= 5) {
            $days[] = $d->format('Y-m-d');
        }
    }
    if (!in_array($today, $days, true)) {
        $days[] = $today;
    }
    $previousDay = max(array_filter($days, static fn(string $d): bool => $d < $today));
    $nowUtc = new DateTimeImmutable('now', $utc);
    $lessons = [];
    foreach ($days as $day) {
        $weekday = $day === $today ? $todayN : min(5, (int) (new DateTimeImmutable($day))->format('N'));
        foreach ($layout as $p => [$label, $offset, $length]) {
            $class = $plans[$weekday][$p];
            if ($class === null) {
                continue;
            }
            $start = (new DateTimeImmutable($day . ' ' . $clock($base + $offset), $zone))->setTimezone($utc);
            $end = $start->modify('+' . $length . ' minutes');
            try {
                $session = intake_verified_session($db, $principal, ['school_id' => $school, 'teacher_id' => $teacher,
                    'class_ref' => 'academic-class:' . $classOf[$class], 'subject_ref' => 'academic-subject:' . $subject,
                    'lesson_label' => 'Science', 'period_label' => $label, 'timezone' => $zone->getName(),
                    'starts_at' => $start->format('Y-m-d\TH:i:s\Z'), 'ends_at' => $end->format('Y-m-d\TH:i:s\Z'),
                    'calendar_ref' => 'qa-tp:' . $tag, 'timetable_ref' => 'timetable-slot:' . $slotOf[$weekday][$p],
                    'assignment_ref' => 'teacher-assignment:' . $assignmentOf[$class],
                    'roster' => array_map(static fn(int $id): array => ['student_id' => $id, 'placement_period_id' => $placementOf[$id], 'enrollment_ref' => 'qa-enrol:' . $tag], $roster[$class])]);
            } catch (SchoolStateConflict) {
                echo "Skipped $label on $day: it overlaps an existing reviewed lesson.\n";
                continue;
            }
            $s['sessions'][] = $session;
            $lessons[] = ['id' => $session, 'day' => $day, 'label' => $label, 'class' => $class, 'end' => $end, 'start' => $start];
        }
        $save();
    }
    // Another teacher's lesson running now, for the "not your lesson" state (8C, History).
    $start = (new DateTimeImmutable($today . ' ' . $clock($base - 35), $zone))->setTimezone($utc);
    $s['sessions'][] = intake_verified_session($db, $principal, ['school_id' => $school, 'teacher_id' => $s['other_teacher'],
        'class_ref' => 'academic-class:' . $classOf['8C'], 'subject_ref' => 'academic-subject:' . $s['other_subject'],
        'lesson_label' => 'History', 'period_label' => 'Period 2', 'timezone' => $zone->getName(),
        'starts_at' => $start->format('Y-m-d\TH:i:s\Z'), 'ends_at' => $start->modify('+60 minutes')->format('Y-m-d\TH:i:s\Z'),
        'calendar_ref' => 'qa-tp:' . $tag, 'timetable_ref' => 'qa-tp:' . $tag, 'assignment_ref' => 'qa-tp:' . $tag,
        'roster' => array_map(static fn(int $id): array => ['student_id' => $id, 'placement_period_id' => $placementOf[$id], 'enrollment_ref' => 'qa-enrol:' . $tag], $roster['8C'])]);
    $save();

    // Attendance of lessons that have ended, written directly (no absence text is queued): a fixed spread of
    // about 3% absent and 4% late. The last lesson of the previous school day stays an unfinished draft.
    $pastLessons = array_values(array_filter($lessons, static fn(array $l): bool => $l['day'] === $previousDay));
    $lateDemo = $pastLessons === [] ? null : end($pastLessons)['id'];
    foreach ($lessons as $l) {
        if ($l['end'] >= $nowUtc) {
            continue;
        }
        $draft = $l['id'] === $lateDemo;
        school_query($db, 'INSERT INTO attendance_session_revision(session_id,revision_no,changed_by,change_kind,changed_at) VALUES (?,1,?,?,?)',
            [$l['id'], $teacher, $draft ? 'draft' : 'finalized', $l['end']->modify('-5 minutes')->format('Y-m-d H:i:s.u')]);
        $revision = (int) $db->lastInsertId();
        foreach ($roster[$l['class']] as $i => $student) {
            if ($draft && $i >= count($roster[$l['class']]) - 2) {
                continue;
            }
            $roll = crc32($tag . $l['day'] . $l['label'] . $student) % 100;
            school_query($db, 'INSERT INTO attendance_session_mark(session_id,revision_id,student_id,mark) VALUES (?,?,?,?)',
                [$l['id'], $revision, $student, $roll < 3 ? 'absent' : ($roll < 7 ? 'late' : 'present')]);
        }
    }
    if ($lateDemo !== null) {
        $s['late_demo'] = $lateDemo;
    }
    // The lesson running now has a saved draft, as in frame 120:13105: Manual marks, one absence confirmed from an
    // Auto-absence suggestion (absence_suggestion: "Auto-marked", read only), and six students not marked yet.
    foreach ($lessons as $l) {
        if ($l['start'] <= $nowUtc && $l['end'] > $nowUtc) {
            school_query($db, "INSERT INTO attendance_session_revision(session_id,revision_no,changed_by,change_kind,changed_at) VALUES (?,1,?,'draft',?)",
                [$l['id'], $teacher, min($l['start']->modify('+12 minutes'), $nowUtc)->format('Y-m-d H:i:s.u')]);
            $revision = (int) $db->lastInsertId();
            foreach ($roster[$l['class']] as $i => $student) {
                $mark = match (true) { in_array($i, [3, 13, 15, 19, 21, 26], true) => null, $i === 1 => 'late', in_array($i, [2, 10], true) => 'absent', default => 'present' };
                if ($mark !== null) {
                    school_query($db, 'INSERT INTO attendance_session_mark(session_id,revision_id,student_id,mark) VALUES (?,?,?,?)', [$l['id'], $revision, $student, $mark]);
                }
            }
            school_query($db, 'INSERT INTO absence_suggestion(session_id,student_id,revision_no,confirmed_by,confirmed_at) VALUES (?,?,1,?,UTC_TIMESTAMP(6))',
                [$l['id'], $roster[$l['class']][2], $teacher]);
            break;
        }
    }
    $save();
    // One waiting correction request: the first finalized lesson of this week, first student.
    foreach ($lessons as $l) {
        if ($l['day'] >= $thisMonday->format('Y-m-d') && $l['end'] < $nowUtc && $l['id'] !== $lateDemo) {
            $student = $roster[$l['class']][0];
            $mark = school_query($db, 'SELECT mark FROM attendance_session_mark WHERE session_id=? AND student_id=?', [$l['id'], $student])->fetchColumn();
            teacher_request_correction($db, $teacher, $l['id'], $student, $mark === 'late' ? 'present' : 'late', 'Arrived at 9:20 with a note from the front office.');
            break;
        }
    }

    // Work in the teacher's classes. Homework 2 and Quiz 3 each miss two scores (T-01 "Grades to finish").
    $at = static fn(string $day): string => (new DateTimeImmutable($day . ' 15:00:00', $zone))->setTimezone($utc)->format('Y-m-d H:i:s.u');
    $day = static fn(int $offset): string => (new DateTimeImmutable($today))->modify(($offset >= 0 ? '+' : '') . $offset . ' days')->format('Y-m-d');
    $work = [
        // class, title, type, due, max, missing scores (null: open, no scores), state
        ['7B', 'Homework 2', 'homework', $day(-3), 50, 2, 'draft'],
        ['8C', 'Quiz 3', 'quiz', $day(-4), 25, 2, 'draft'],
        ['7A', 'Homework 2', 'homework', $day(-3), 20, 0, 'draft'],
        ['8A', 'Lab report 1', 'project', $day(-10), 50, 0, 'published'],
        ['7B', 'Quiz 2', 'quiz', $day(-11), 25, 0, 'published'],
        ['7A', 'Homework 3', 'homework', $day(4), 20, null, 'draft'],
        ['8C', 'Lab report 1', 'project', $day(6), 50, null, 'draft'],
    ];
    foreach ($work as [$class, $title, $type, $due, $max, $missing, $state]) {
        $created = min($at($day(-14)), $nowUtc->format('Y-m-d H:i:s.u'));
        if ($state === 'published') {
            school_query($db, "INSERT INTO grade_work(school_id,year_id,term_id,class_id,subject_id,title,work_type,due_day,max_points,instructions,
                created_by,created_at,review_state,submitted_by,submitted_at,approved_by,approved_at,published_by,published_at)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,'approved',?,?,?,?,?,?)",
                [$school, $year['year_id'], $year['term_id'], $classOf[$class], $subject, $title, $type, $due, $max, 'Fictional preview work.',
                    $teacher, $created, $teacher, $at($due), $principal, $at($due), $principal, $at($due)]);
        } else {
            school_query($db, "INSERT INTO grade_work(school_id,year_id,term_id,class_id,subject_id,title,work_type,due_day,max_points,instructions,created_by,created_at,review_state)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,'draft')",
                [$school, $year['year_id'], $year['term_id'], $classOf[$class], $subject, $title, $type, $due, $max, 'Fictional preview work.', $teacher, $created]);
        }
        $id = (int) $db->lastInsertId();
        $s['works'][] = $id;
        $save();
        if ($missing === null) {
            continue;
        }
        school_query($db, "INSERT INTO grade_score_revision(work_id,revision_no,change_kind,changed_by,changed_at) VALUES (?,1,'draft',?,?)",
            [$id, $teacher, min($at($due), $nowUtc->format('Y-m-d H:i:s.u'))]);
        $revision = (int) $db->lastInsertId();
        // Homework 2 of 7B spreads as in the T-04 Results frame: 11 A, 9 B, 5 C, 1 D, from 100% down.
        $spread = $class === '7B' && $title === 'Homework 2' ? [100, 98, 98, 96, 94, 92, 92, 92, 90, 90, 90, 88, 88, 86, 86, 84, 84, 82, 82, 80, 78, 76, 76, 74, 72, 64] : null;
        foreach ($roster[$class] as $i => $student) {
            $points = $i >= count($roster[$class]) - $missing ? null
                : ($spread !== null ? $max * $spread[($i * 7 + 3) % count($spread)] / 100
                    : round($max * (0.55 + (crc32($tag . $title . $student) % 45) / 100), 1));
            school_query($db, 'INSERT INTO grade_score(revision_id,work_id,student_id,points) VALUES (?,?,?,?)', [$revision, $id, $student, $points]);
        }
    }

    // Two families write to the teacher (as in the frame), through the communications service as parents.
    $messages = [[$who['Avery Quinn'], 'question', 'Can Avery hand in the science project on Monday instead?', 8],
        [$who['Jordan Vale'], 'correction', 'Jordan was in school on Thursday. The message says absent.', 95]];
    foreach ($messages as [$student, $topic, $body, $ago]) {
        $conversation = comm_start($db, $parentOf[$student], ROLE_PARENT, $student, $topic, $body, $teacher);
        $s['conversations'][] = $conversation;
        $sent = $nowUtc->modify('-' . $ago . ' minutes')->format('Y-m-d H:i:s.u');
        school_query($db, 'UPDATE message_item SET sent_at=? WHERE conversation_id=?', [$sent, $conversation]);
        school_query($db, 'UPDATE message_conversation SET started_at=?, last_item_at=? WHERE conversation_id=?', [$sent, $sent, $conversation]);
        $save();
    }
    $queued = (int) school_query($db, 'SELECT COUNT(*) FROM notify_outbox WHERE recipient_id IN (' . implode(',', array_merge($s['parents'], [$teacher])) . ')', [])->fetchColumn();
    echo 'Teacher preview added: ' . count($s['students']) . ' students in classes ' . implode(', ', $nameOf) . ', ' . count($s['sessions'])
        . ' lessons, ' . count($s['works']) . ' pieces of work, ' . count($s['conversations']) . " messages; texts queued: $queued.\n";
    echo $qaTeacher ? "Sign in as the QA teacher (qa-teacher@example.test).\n" : "Sign in as {$s['email']} (password in storage/dev/teacher-preview.json).\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'Preview not added (' . get_class($error) . '): ' . $error->getMessage() . ' at line ' . $error->getLine() . "\nRemoving what was added.\n");
    tp_drop($db, $s);
    if (is_file($stateFile)) {
        unlink($stateFile);
    }
    exit(1);
}
