<?php
declare(strict_types=1);

/*
 * Fictional preview data for the Parent portal (F-01 to F-05), in baltimoreschool_dev only, under the shared lock.
 *   C:\xampp\php\php.exe tools\parent_preview_dev.php up     add the fictional family, lessons, marks and work
 *   C:\xampp\php\php.exe tools\parent_preview_dev.php down   remove exactly what "up" added
 *   ... up --qa-family / down --qa-family: the same lessons, marks and work for the child of the existing QA parent
 *   (qa-parent@example.test). It never creates, changes or removes that parent, child, placement or link; it only adds
 *   and removes its own rows. Lessons start after the child's placement began, and a slot that clashes with an
 *   existing lesson of the child is skipped, so the counts can be lower than in the frame.
 *
 * "up" adds, at the QA Principal's school and only there:
 *   - a second parent "Jordan Lee" (qa-preview-pending@example.test) whose request for student ID S-20418 is still with
 *     the school, for the F-01 first visit; password also only in the state file;
 *   - the parent "Sam Quinn" (qa-preview-parent@example.test, phone 555-0142) with a random password that is
 *     kept only in storage/dev/parent-preview.json (ignored by Git) and never printed;
 *   - the child "Avery Quinn", placed at the school from two weeks ago, enrolled in Class 7B, with a link
 *     the Principal approves through school_review();
 *   - five fictional teachers and a grade with five subjects (Mathematics, Science, English, History,
 *     Physical education);
 *   - reviewed lessons for last week and this week, Monday to Friday, five periods a day, through
 *     intake_verified_session(). On a weekend it also adds the five lessons of today, so that "Today's
 *     lessons" can be seen; that day is preview data only;
 *   - finalized attendance for every lesson that has ended (Present, Late and Absent only, D-030):
 *     this week 22 present, 2 late (Period 1, Monday and Tuesday), 1 absent (Period 3, Thursday);
 *   - releases to families through family_lesson_publication() (timetable for every lesson, attendance for
 *     every finalized one);
 *   - seven pieces of work, approved and published, without a grading scale (percentages only, DR-02).
 * Nothing here is an institutional record. Every name, email and reference carries the preview tag.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../tests/cli/fixtures/dev_database_lock.php';
require_once __DIR__ . '/../portal/lib/db.php';
require_once __DIR__ . '/../portal/lib/reviewed_intake.php';
require_once __DIR__ . '/../portal/lib/family_lesson_release.php';
require_once __DIR__ . '/../portal/lib/grade_work.php';
require_once __DIR__ . '/../tests/cli/fixtures/academic_calendar_fixture.php';

if (app_env() !== 'local' || config('db.name') !== DEV_DATABASE_NAME || config('notify.live_enabled') !== false) {
    fwrite(STDERR, "Synthetic local environment required.\n");
    exit(1);
}
$db = db();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== DEV_DATABASE_NAME) {
    exit(1);
}
$command = $argv[1] ?? '';
$qa = in_array('--qa-family', $argv, true);
$stateFile = app_root() . '/storage/dev/parent-preview' . ($qa ? '-qa' : '') . '.json';

/** Remove everything recorded in $s, children before parents. Safe to run on a partial state. */
function pp_drop(PDO $db, array $s): void
{
    $in = static fn(array $ids): string => $ids === [] ? '0' : implode(',', array_map('intval', $ids));
    $works = $in($s['works'] ?? []);
    $sessions = $in($s['sessions'] ?? []);
    // The QA family belongs to the shared dataset: only a family this tool made is ever removed.
    $own = ($s['own_family'] ?? true) === true;
    $users = $in(array_merge($own ? [$s['parent'] ?? 0, $s['child'] ?? 0, $s['pending_parent'] ?? 0] : [], array_values($s['teachers'] ?? [])));
    $db->exec("DELETE FROM pending_student_references WHERE parent_id IN ($users)");
    $db->exec("DELETE FROM grade_record_access WHERE viewer_id IN ($users)");
    $db->exec("DELETE FROM grade_work_event WHERE work_id IN ($works)");
    $db->exec("DELETE FROM grade_score WHERE work_id IN ($works)");
    $db->exec("DELETE FROM grade_score_revision WHERE work_id IN ($works)");
    $db->exec("DELETE FROM grade_work WHERE work_id IN ($works)");
    $db->exec("DELETE FROM family_lesson_release WHERE session_id IN ($sessions)");
    $db->exec("DELETE FROM attendance_session_mark WHERE session_id IN ($sessions)");
    $db->exec("DELETE FROM attendance_session_revision WHERE session_id IN ($sessions)");
    $db->exec("DELETE FROM absence_suggestion WHERE session_id IN ($sessions)");
    $db->exec("DELETE FROM verified_class_roster WHERE session_id IN ($sessions)");
    $db->exec("DELETE FROM verified_class_session WHERE session_id IN ($sessions)");
    // The fictional timetable: slots, assignments, periods and the never-in-force bell schedule; then any
    // room of this tool that no slot uses any more (rooms are shared by the two preview modes).
    $db->exec('DELETE FROM academic_school_contact WHERE contact_id IN (' . $in(array_filter([$s['contact'] ?? 0])) . ')');
    $db->exec('DELETE FROM timetable_slot WHERE slot_id IN (' . $in($s['slots'] ?? []) . ')');
    $db->exec('DELETE FROM teacher_assignment WHERE assignment_id IN (' . $in($s['assignments'] ?? []) . ')');
    $db->exec('DELETE FROM school_period WHERE period_id IN (' . $in($s['periods'] ?? []) . ')');
    $db->exec('DELETE FROM bell_schedule WHERE schedule_id IN (' . $in(array_filter([$s['bell'] ?? 0])) . ')');
    $db->exec("DELETE FROM school_room WHERE confirmation_ref LIKE 'qa-pp-room:%'
        AND NOT EXISTS (SELECT 1 FROM timetable_slot t WHERE t.school_id=school_room.school_id AND t.room_id=school_room.room_id)");
    $db->exec('DELETE FROM verified_class_enrollment WHERE enrollment_id IN (' . $in($s['enrollments'] ?? []) . ')');
    if (!empty($s['request'])) {
        $r = (int) $s['request'];
        $db->exec("DELETE FROM studentparenttable WHERE (parentid, studentID) IN (SELECT parentID, studentID FROM parent_link_requests WHERE requestID=$r)");
        $db->exec("DELETE FROM parent_relationship_verification WHERE request_id=$r");
        $db->exec("DELETE FROM parent_link_requests WHERE requestID=$r");
    }
    $db->exec('DELETE FROM student_school_placement WHERE period_id IN (' . $in($s['placements'] ?? []) . ')');
    $db->exec('DELETE FROM academic_class WHERE class_id IN (' . $in($s['classes'] ?? []) . ')');
    $db->exec('DELETE FROM academic_subject_catalogue WHERE subject_id IN (' . $in(array_values($s['subjects'] ?? [])) . ')');
    $db->exec('DELETE FROM academic_grade WHERE grade_id IN (' . $in(array_filter([$s['grade'] ?? 0])) . ')');
    foreach (['attendance_record_access' => 'viewer_id', 'account_security_event' => 'account_id', 'account_email_challenges' => 'user_id',
        'family_message_choice' => 'parent_id', 'parent_account_contact' => 'parent_id', 'message_participant' => 'user_id',
        'announcement_recipient' => 'user_id', 'document_access' => 'user_id', 'student_report_access' => 'user_id'] as $table => $column) {
        $db->exec("DELETE FROM $table WHERE $column IN ($users)");
    }
    if ($own) {
        $db->exec('DELETE FROM student WHERE studentID=' . (int) ($s['child'] ?? 0));
    }
    $db->exec("DELETE FROM usertable WHERE userID IN ($users) AND email LIKE 'qa-p%@example.test'");
    if (!empty($s['year']['created'])) {
        bs2_fixture_drop_year($db, $s['year']);
    }
}

if ($command === 'down') {
    if (!is_file($stateFile)) {
        echo "Nothing to remove.\n";
        exit(0);
    }
    pp_drop($db, json_decode((string) file_get_contents($stateFile), true, 16, JSON_THROW_ON_ERROR));
    unlink($stateFile);
    echo "Parent preview removed.\n";
    exit(0);
}
if ($command !== 'up') {
    fwrite(STDERR, "Usage: parent_preview_dev.php up | down\n");
    exit(1);
}
if (is_file($stateFile)) {
    fwrite(STDERR, "The parent preview is already loaded. Run down first.\n");
    exit(1);
}

$tag = 'pp-' . bin2hex(random_bytes(3));
$s = ['tag' => $tag, 'parent' => 0, 'child' => 0, 'teachers' => [], 'sessions' => [], 'works' => [], 'enrollments' => [],
    'placements' => [], 'classes' => [], 'subjects' => [], 'grade' => 0, 'request' => 0, 'year' => null, 'own_family' => !$qa];
$save = static function () use (&$s, $stateFile): void {
    if (!is_dir(dirname($stateFile))) {
        mkdir(dirname($stateFile), 0700, true);
    }
    file_put_contents($stateFile, json_encode($s, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
};

try {
    $principal = (int) school_query($db, 'SELECT userID FROM usertable WHERE email=? AND categoryID=2', ['qa-principal@example.test'])->fetchColumn();
    $assignment = $principal ? school_current_period($db, 'principal', $principal) : null;
    if (!$assignment) {
        throw new RuntimeException('The QA Principal needs a verified school.');
    }
    $school = (int) $assignment['school_id'];
    $epoch = (int) school_query($db, 'SELECT auth_epoch FROM usertable WHERE userID=?', [$principal])->fetchColumn();
    $zone = timetable_zone();
    $today = grade_today();
    $year = bs2_fixture_current_year($db, $school, $tag, $today);
    if ($year === null) {
        throw new RuntimeException('No current school year covers today at the QA school.');
    }
    $s['year'] = $year;
    $save();

    // People: all fictional.
    $user = static function (string $email, int $role, string $first, string $last, string $password, string $phone = '') use ($db, $school): int {
        school_query($db, "INSERT INTO usertable(email,password,email_verified,categoryID,firstName,surName,middleName,phone,gender,title,schoolID)
            VALUES (?,?,1,?,?,?,'',?,'','',?)", [$email, hash_password($password), $role, $first, $last, $phone, $school]);
        return (int) $db->lastInsertId();
    };
    $placementFrom = null;
    if ($qa) {
        $s['parent'] = (int) school_query($db, 'SELECT userID FROM usertable WHERE email=? AND categoryID=4', ['qa-parent@example.test'])->fetchColumn();
        $kids = $s['parent'] ? school_parent_children($db, $s['parent'], null, $school) : [];
        if (count($kids) !== 1) {
            throw new RuntimeException('The QA parent needs exactly one verified child at the QA school.');
        }
        $s['child'] = (int) $kids[0]['studentID'];
        $current = school_current_period($db, 'student', $s['child']);
        $placement = (int) $current['period_id'];
        $placementFrom = new DateTimeImmutable((string) school_query($db, 'SELECT effective_from FROM student_school_placement WHERE period_id=?',
            [$placement])->fetchColumn(), new DateTimeZone('UTC'));
    }
    $password = bin2hex(random_bytes(12));
    if (!$qa) {
    $s['password'] = $password;
    $s['email'] = 'qa-preview-parent@example.test';
    if (school_query($db, 'SELECT 1 FROM usertable WHERE email=?', [$s['email']])->fetchColumn()) {
        throw new RuntimeException('The preview parent email is already in use.');
    }
    $s['parent'] = $user($s['email'], ROLE_PARENT, 'Sam', 'Quinn', $password, '555-0142');
    // A second parent whose request is still with the school: the F-01 first visit.
    $s['pending_email'] = 'qa-preview-pending@example.test';
    $s['pending_password'] = bin2hex(random_bytes(12));
    if (school_query($db, 'SELECT 1 FROM usertable WHERE email=?', [$s['pending_email']])->fetchColumn()) {
        throw new RuntimeException('The pending preview parent email is already in use.');
    }
    $s['pending_parent'] = $user($s['pending_email'], ROLE_PARENT, 'Jordan', 'Lee', $s['pending_password'], '555-0143');
    $save();
    school_query($db, "INSERT INTO pending_student_references(parent_id,student_reference,relationship) VALUES (?,'S-20418','Parent')", [$s['pending_parent']]);
    $s['child'] = $user('qa-pp-child-' . $tag . '@example.test', ROLE_STUDENT, 'Avery', 'Quinn', bin2hex(random_bytes(12)));
    // Legacy student row (required by placements), copying the legacy class fields of another fictional student.
    $legacy = school_query($db, "SELECT s.classID,s.gradeID,s.schoolyear FROM student s JOIN usertable u ON u.userID=s.studentID
        WHERE u.email LIKE '%@example.test' ORDER BY s.studentID LIMIT 1", [])->fetch(PDO::FETCH_ASSOC);
    if (!$legacy) {
        throw new RuntimeException('No fictional student row to copy legacy class fields from.');
    }
    school_query($db, "INSERT INTO student(studentID,email,address,classID,gradeID,schoolyear) VALUES (?,?,'',?,?,?)",
        [$s['child'], 'qa-pp-child-' . $tag . '@example.test', $legacy['classID'], $legacy['gradeID'], $legacy['schoolyear']]);
    }
    $teachers = ['Mathematics' => ['Noor', 'Haddad'], 'Science' => ['Alex', 'Rivera'], 'English' => ['Theo', 'Marchetti'],
        'History' => ['Ines', 'Valcourt'], 'Physical education' => ['Juno', 'Hart'], 'Art' => ['Priya', 'Anand']];
    foreach ($teachers as $subject => [$first, $last]) {
        $s['teachers'][$subject] = $user('qa-pp-teacher-' . strtolower($last) . '-' . $tag . '@example.test', ROLE_TEACHER, $first, $last, bin2hex(random_bytes(12)));
    }
    $save();

    // History from the first of the month three months back (or the start of the school year), for the month table.
    $historyFrom = (new DateTimeImmutable($today))->modify('first day of -3 months')->format('Y-m-d');
    $yearBegins = (string) school_query($db, 'SELECT begins FROM academic_year WHERE year_id=?', [$year['year_id']])->fetchColumn();
    $historyFrom = max($historyFrom, $yearBegins);
    // Placement from the day before the history starts, so every lesson has a valid placement.
    if (!$qa) {
    $since = (new DateTimeImmutable($historyFrom . ' 00:00:00', new DateTimeZone('UTC')))->modify('-1 day')->format('Y-m-d H:i:s.u');
    school_query($db, "INSERT INTO student_school_placement(student_id,school_id,effective_from,confirmed_at,confirmed_by,
        confirmation_scope_ref,evidence_kind,evidence_ref,confirmation_reason) VALUES (?,?,?,?,?,?,'enrollment_record',?,'initial')",
        [$s['child'], $school, $since, $since, $principal, 'qa-scope:' . $tag, 'qa-placement:' . $tag]);
    $placement = (int) $db->lastInsertId();
    $s['placements'][] = $placement;
    $save();
    }

    // Grade, subjects and Class 7B.
    $order = (int) school_query($db, 'SELECT COALESCE(MAX(display_order),0)+1 FROM academic_grade WHERE organization_id=?', [$year['org']])->fetchColumn();
    school_query($db, 'INSERT INTO academic_grade(organization_id,grade_name,display_order) VALUES (?,?,?)', [$year['org'], substr('QA Grade ' . $tag, 0, 40), $order]);
    $s['grade'] = (int) $db->lastInsertId();
    $code = strtoupper(substr($tag, -4));
    // QA family: reuse a subject the child already has published work in, so one subject name appears once.
    $use = $qa ? array_flip(array_map('strval', array_column(grade_published_for_student($db, $s['child'], null, $school), 'subject_id', 'subject_name'))) : [];
    $use = array_map('intval', array_flip($use));
    foreach (array_keys($teachers) as $i => $name) {
        if (isset($use[$name])) {
            continue;
        }
        school_query($db, 'INSERT INTO academic_subject_catalogue(school_id,grade_id,subject_name,subject_code,credits,catalogue_grade_id) VALUES (?,NULL,?,?,1,?)',
            [$school, $name, 'P' . $i . $code, $s['grade']]);
        $s['subjects'][$name] = (int) $db->lastInsertId();
        $use[$name] = $s['subjects'][$name];
    }
    $className = '7B ' . $tag;
    foreach (['7B', '7C', '7D', '7E'] as $free) {
        if (!school_query($db, 'SELECT 1 FROM academic_class WHERE school_id=? AND year_id=? AND class_name=?', [$school, $year['year_id'], $free])->fetchColumn()) {
            $className = $free;
            break;
        }
    }
    school_query($db, 'INSERT INTO academic_class(school_id,year_id,grade_id,class_name) VALUES (?,?,?,?)', [$school, $year['year_id'], $s['grade'], $className]);
    $class = (int) $db->lastInsertId();
    $s['classes'][] = $class;
    // The QA child keeps its own class; the preview class only holds the preview work.
    if (!$qa) {
    $reviewed = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('-1 second')->format('Y-m-d H:i:s.u');
    school_query($db, 'INSERT INTO verified_class_enrollment(class_id,placement_period_id,begins_on,reviewed_by,reviewed_at,evidence_ref) VALUES (?,?,?,?,?,?)',
        [$class, $placement, substr($since, 0, 10), $principal, $reviewed, 'qa-enrol:' . $tag]);
    $s['enrollments'][] = (int) $db->lastInsertId();
    $save();

    // The verified link, approved by the Principal through the existing review service.
    school_query($db, "INSERT INTO parent_link_requests(parentID,studentID,relationship) VALUES (?,?,'Parent')", [$s['parent'], $s['child']]);
    $s['request'] = (int) $db->lastInsertId();
    $save();
    school_review($db, $principal, $s['request'], 'approved', 'school_record', 'qa-pp:' . $tag);
    }

    // Lessons: last week and this week, Monday to Friday, plus today on a weekend.
    $periods = [['Period 1', '08:00', '09:00', 'Mathematics'], ['Period 2', '09:15', '10:15', 'Science'], ['Period 3', '10:30', '11:30', 'English'],
        ['Period 4', '12:15', '13:15', 'History'], ['Period 5', '13:30', '14:30', 'Physical education']];
    $weekPlan = [
        1 => ['Mathematics', 'Science', 'English', 'History', 'Physical education'],
        2 => ['Mathematics', 'English', 'History', 'Mathematics', 'Art'],
        3 => ['Mathematics', 'Science', 'English', 'Art', 'Physical education'],
        4 => ['Mathematics', 'History', 'English', 'Science', 'Art'],
        5 => ['Mathematics', 'Science', 'English', 'History', 'Physical education'],
    ];
    $thisMonday = (new DateTimeImmutable($today, $zone))->modify('monday this week');
    // A fictional weekly timetable for the class, so lessons carry a teacher and a confirmed room (F-01, F-05).
    // Its periods belong to a bell schedule that is cancelled from the start: it is never in force, so the
    // school's own bell schedule is unchanged. Rooms are the tool's own; a room name already used by other
    // data is left without a room rather than shared.
    // The school office phone families are told to call (F-02, F-06, F-07), only when the school has none.
    if (!school_query($db, 'SELECT 1 FROM academic_school_contact WHERE school_id=?', [$school])->fetchColumn()) {
        school_query($db, "INSERT INTO academic_school_contact(school_id,phone,confirmed_on,confirmed_by,confirmed_at) VALUES (?,'555-0100',?,?,UTC_TIMESTAMP(6))",
            [$school, $today, $principal]);
        $s['contact'] = (int) $db->lastInsertId();
    }
    $roomOf = ['Mathematics' => 'Room 210', 'Science' => 'Room 116', 'English' => 'Room 105', 'History' => 'Room 203',
        'Physical education' => 'Gym', 'Art' => 'Room 108'];
    $rooms = [];
    foreach (array_unique($roomOf) as $roomName) {
        $room = school_query($db, "SELECT room_id FROM school_room WHERE school_id=? AND room_name=? AND confirmation_ref LIKE 'qa-pp-room:%'",
            [$school, $roomName])->fetchColumn();
        if ($room === false) {
            if (school_query($db, 'SELECT 1 FROM school_room WHERE school_id=? AND room_name=?', [$school, $roomName])->fetchColumn()) {
                $rooms[$roomName] = null;
                continue;
            }
            school_query($db, 'INSERT INTO school_room(school_id,room_name,places,confirmation_ref,confirmed_by,confirmed_at) VALUES (?,?,30,?,?,UTC_TIMESTAMP(6))',
                [$school, $roomName, 'qa-pp-room:' . $tag, $principal]);
            $room = (int) $db->lastInsertId();
            $s['rooms'][] = $room;
        }
        $rooms[$roomName] = (int) $room;
    }
    school_query($db, 'INSERT INTO bell_schedule(organization_id,school_id,year_id,schedule_name,effective_from,approval_ref,reason,created_by,created_at,cancelled_by,cancelled_at)
        VALUES (?,?,?,?,?,?,?,?,UTC_TIMESTAMP(6),?,UTC_TIMESTAMP(6))', [$year['org'], $school, $year['year_id'], substr('Preview periods ' . $tag, 0, 60),
        $yearBegins, 'qa-pp:' . $tag, 'Fictional parent preview. Never in force.', $principal, $principal]);
    $s['bell'] = (int) $db->lastInsertId();
    $periodIds = [];
    foreach ($periods as [$label, $from, $to]) {
        school_query($db, "INSERT INTO school_period(schedule_id,school_id,year_id,period_label,period_kind,starts_time,ends_time,weekdays,confirmed_by,confirmed_at,evidence_ref)
            VALUES (?,?,?,?,'lesson',?,?,31,?,UTC_TIMESTAMP(6),?)", [$s['bell'], $school, $year['year_id'], $label, $from . ':00', $to . ':00', $principal, 'qa-pp:' . $tag]);
        $periodIds[$label] = (int) $db->lastInsertId();
        $s['periods'][] = $periodIds[$label];
    }
    $assignmentOf = [];
    foreach (array_unique(array_merge(...array_values($weekPlan))) as $subject) {
        school_query($db, 'INSERT INTO teacher_assignment(school_id,teacher_id,subject_id,class_id,first_day,assigned_by,assigned_at) VALUES (?,?,?,?,?,?,UTC_TIMESTAMP(6))',
            [$school, $s['teachers'][$subject], $use[$subject], $class, $historyFrom, $principal]);
        $assignmentOf[$subject] = (int) $db->lastInsertId();
        $s['assignments'][] = $assignmentOf[$subject];
    }
    $slotOf = [];
    foreach ($weekPlan as $weekday => $plan) {
        foreach ($periods as $p => [$label]) {
            school_query($db, 'INSERT INTO timetable_slot(school_id,year_id,assignment_id,weekday,period_id,room_id,first_day,created_by,created_at) VALUES (?,?,?,?,?,?,?,?,UTC_TIMESTAMP(6))',
                [$school, $year['year_id'], $assignmentOf[$plan[$p]], $weekday, $periodIds[$label], $rooms[$roomOf[$plan[$p]]], $historyFrom, $principal]);
            $slotOf[$weekday][$p] = (int) $db->lastInsertId();
            $s['slots'][] = $slotOf[$weekday][$p];
        }
    }
    $save();
    // Own family: every weekday from the history start to this Friday. QA family: only this week.
    $days = [];
    $cursor = new DateTimeImmutable($qa ? $thisMonday->format('Y-m-d') : $historyFrom);
    $lastFriday = $thisMonday->modify('+4 days')->format('Y-m-d');
    while ($cursor->format('Y-m-d') <= $lastFriday) {
        if ((int) $cursor->format('N') <= 5) {
            $days[] = $cursor->format('Y-m-d');
        }
        $cursor = $cursor->modify('+1 day');
    }
    if (!in_array($today, $days, true)) {
        $days[] = $today;
    }
    // Marks of this week match the approved F-01 frame; last week has one late arrival.
    $late = $qa ? [[$thisMonday->modify('+1 day')->format('Y-m-d'), 'Period 1'], [$thisMonday->modify('+2 days')->format('Y-m-d'), 'Period 1']]
        : [[$thisMonday->format('Y-m-d'), 'Period 1'], [$thisMonday->modify('+1 day')->format('Y-m-d'), 'Period 1'],
        [$thisMonday->modify('-5 days')->format('Y-m-d'), 'Period 2']];
    $absent = [[$thisMonday->modify('+3 days')->format('Y-m-d'), 'Period 3']];
    $utc = new DateTimeZone('UTC');
    $now = new DateTimeImmutable('now', $utc);
    $finalized = 0;
    $skipped = 0;
    foreach ($days as $day) {
        foreach ($periods as $p => [$label, $from, $to]) {
            // The weekly plan of the approved F-05 frame; a weekend day follows Friday.
            $subject = $weekPlan[min(5, (int) (new DateTimeImmutable($day))->format('N'))][$p];
            $start = (new DateTimeImmutable($day . ' ' . $from, $zone))->setTimezone($utc);
            $end = (new DateTimeImmutable($day . ' ' . $to, $zone))->setTimezone($utc);
            if ($placementFrom !== null && $start <= $placementFrom) {
                continue;
            }
            try {
            $session = intake_verified_session($db, $principal, ['school_id' => $school, 'teacher_id' => $s['teachers'][$subject],
                'class_ref' => 'qa-pp:' . $tag . ':class', 'subject_ref' => 'academic-subject:' . $use[$subject],
                'lesson_label' => $subject, 'period_label' => $label, 'timezone' => $zone->getName(),
                'starts_at' => $start->format('Y-m-d\TH:i:s\Z'), 'ends_at' => $end->format('Y-m-d\TH:i:s\Z'),
                'calendar_ref' => 'qa-pp:' . $tag, 'timetable_ref' => 'timetable-slot:' . $slotOf[min(5, (int) (new DateTimeImmutable($day))->format('N'))][$p], 'assignment_ref' => 'qa-pp:' . $tag,
                'roster' => [['student_id' => $s['child'], 'placement_period_id' => $placement, 'enrollment_ref' => 'qa-pp:' . $tag]]]);
            } catch (SchoolStateConflict) {
                $skipped++;
                continue;
            }
            $s['sessions'][] = $session;
            $save();
            family_lesson_publication($db, $principal, $epoch, $session, 'timetable');
            if ($end < $now) {
                $mark = in_array([$day, $label], $late, true) ? 'late' : (in_array([$day, $label], $absent, true) ? 'absent' : 'present');
                if ($day < $thisMonday->modify('-7 days')->format('Y-m-d')) {
                    // Older weeks: a fixed, repeatable spread of about 2% absent and 3% late.
                    $roll = crc32($tag . $day . $label) % 100;
                    $mark = $roll < 2 ? 'absent' : ($roll < 5 ? 'late' : 'present');
                }
                school_query($db, "INSERT INTO attendance_session_revision(session_id,revision_no,changed_by,change_kind,changed_at)
                    VALUES (?,1,?,'finalized',?)", [$session, $s['teachers'][$subject], $end->format('Y-m-d H:i:s.u')]);
                $revision = (int) $db->lastInsertId();
                school_query($db, 'INSERT INTO attendance_session_mark(session_id,revision_id,student_id,mark) VALUES (?,?,?,?)',
                    [$session, $revision, $s['child'], $mark]);
                family_lesson_publication($db, $principal, $epoch, $session, 'attendance');
                $finalized++;
            }
        }
    }

    // Work: approved and published, percentages only (no grading scale until the district supplies one).
    $at = static fn(string $day, string $time = '15:00'): string =>
        (new DateTimeImmutable($day . ' ' . $time, $zone))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.u');
    $mon = $thisMonday->format('Y-m-d');
    $lastMon = $thisMonday->modify('-7 days')->format('Y-m-d');
    // The F-03 frame: six graded pieces (Science, Mathematics, English), Quiz 3 waiting for a grade, two pieces due soon.
    $work = [
        ['Science', 'Homework 2', 'homework', $thisMonday->modify('+1 days')->format('Y-m-d'), 50, 46, $thisMonday->modify('+2 days')->format('Y-m-d')],
        ['English', 'Essay 1', 'homework', $thisMonday->modify('+0 days')->format('Y-m-d'), 100, 76, $thisMonday->modify('+1 days')->format('Y-m-d')],
        ['Mathematics', 'Homework 4', 'homework', $thisMonday->modify('-6 days')->format('Y-m-d'), 50, 42, $thisMonday->modify('-5 days')->format('Y-m-d')],
        ['Science', 'Quiz 2', 'quiz', $thisMonday->modify('-18 days')->format('Y-m-d'), 20, 18, $thisMonday->modify('-17 days')->format('Y-m-d')],
        ['Mathematics', 'Test 1', 'exam', $thisMonday->modify('-25 days')->format('Y-m-d'), 100, 84, $thisMonday->modify('-24 days')->format('Y-m-d')],
        ['Science', 'Homework 1', 'homework', $thisMonday->modify('-32 days')->format('Y-m-d'), 50, 47, $thisMonday->modify('-31 days')->format('Y-m-d')],
        ['Mathematics', 'Quiz 3', 'quiz', $thisMonday->modify('+3 days')->format('Y-m-d'), 20, null, $thisMonday->modify('+3 days')->format('Y-m-d')],
        ['Science', 'Science project', 'project', $today, 100, null, $lastMon,
            "Build a model that shows how a force moves an object.\nBring it to class with one page that explains it."],
        ['Mathematics', 'Homework 5', 'homework', (new DateTimeImmutable($today))->modify('+4 days')->format('Y-m-d'), 50, null, $mon],
        ['English', 'Book report', 'project', (new DateTimeImmutable($today))->modify('+5 days')->format('Y-m-d'), 100, null, $mon],
        ['History', 'Timeline', 'project', (new DateTimeImmutable($today))->modify('+7 days')->format('Y-m-d'), 50, null, $mon],
    ];
    foreach ($work as $piece) {
        [$subject, $title, $type, $due, $max, $points, $published] = $piece;
        $instructions = $piece[7] ?? 'Fictional preview work for Class ' . $className . '. Complete it in your exercise book.';
        $teacher = $s['teachers'][$subject];
        $publishedAt = min($at($published), $now->modify('-1 minute')->format('Y-m-d H:i:s.u'));
        school_query($db, "INSERT INTO grade_work(school_id,year_id,term_id,class_id,subject_id,title,work_type,due_day,max_points,instructions,
            created_by,created_at,review_state,submitted_by,submitted_at,approved_by,approved_at,published_by,published_at)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,'approved',?,?,?,?,?,?)",
            [$school, $year['year_id'], $year['term_id'], $class, $use[$subject], $title, $type, $due, $max,
                $instructions, $teacher, $publishedAt, $teacher, $publishedAt, $principal, $publishedAt, $principal, $publishedAt]);
        $id = (int) $db->lastInsertId();
        $s['works'][] = $id;
        $save();
        school_query($db, "INSERT INTO grade_score_revision(work_id,revision_no,change_kind,changed_by,changed_at) VALUES (?,1,'draft',?,?)",
            [$id, $teacher, $publishedAt]);
        school_query($db, 'INSERT INTO grade_score(revision_id,work_id,student_id,points) VALUES (?,?,?,?)',
            [(int) $db->lastInsertId(), $id, $s['child'], $points]);
    }
    $save();
} catch (Throwable $e) {
    pp_drop($db, $s);
    if (is_file($stateFile)) {
        unlink($stateFile);
    }
    fwrite(STDERR, 'Parent preview not added: ' . $e->getMessage() . "\n");
    exit(1);
}
echo 'Parent preview added' . ($qa ? ' for the QA family: ' : ': Sam Quinn (qa-preview-parent@example.test) and Avery Quinn in Class ' . $className . ', ')
    . count($s['sessions']) . ' released lessons (' . $skipped . ' skipped for a clash), ' . $finalized . ' with released attendance, ' . count($s['works']) . " published pieces of work.\n"
    . ($qa ? '' : "The password is in storage/dev/parent-preview.json (not printed).\n");
