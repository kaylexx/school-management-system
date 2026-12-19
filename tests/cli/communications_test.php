<?php
declare(strict_types=1);

/*
 * V2-15 communications (048): conversations and who may write, read and reply; unread; a family link that
 * ends; announcements to families, students and teachers with their limits; withdrawal; named reviewers with
 * a reason, one look each; retention and legal hold; suggested absences confirmed by the teacher; absence
 * notices only after confirmation, waiting 30 minutes after the last save or correction and checked again;
 * the outbox never sends twice and a second worker claims nothing twice. Synthetic V2-08 fixture in
 * baltimoreschool_dev only (shared lock); notify.php is simulated; everything is removed at the end.
 */

require_once __DIR__ . '/fixtures/dev_database_lock.php';
require_once __DIR__ . '/../../portal/lib/db.php';
require_once __DIR__ . '/../../portal/lib/communications.php';
require_once __DIR__ . '/../../portal/lib/principal_attendance.php';
require_once __DIR__ . '/../../portal/lib/reviewed_intake.php';
require_once __DIR__ . '/fixtures/timetable_fixture.php';
require_once __DIR__ . '/fixtures/documents_fixture.php';
require_once __DIR__ . '/fixtures/communications_fixture.php';

if (app_env() !== 'local' || config('db.name') !== DEV_DATABASE_NAME
    || !in_array(config('db.host'), ['localhost', '127.0.0.1', '::1'], true)
    || config('notify.driver') !== 'log' || config('notify.live_enabled') !== false || !notify_is_simulated()) {
    fwrite(STDERR, 'Synthetic local environment with simulated notifications required.' . PHP_EOL);
    exit(1);
}
$db = db();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== DEV_DATABASE_NAME) {
    exit(1);
}
foreach (['timetable-preview.json', 'documents-preview.json', 'reports-preview.json', 'communications-preview.json'] as $state) {
    if (is_file(app_root() . '/storage/dev/' . $state)) {
        fwrite(STDERR, "Preview data is loaded ($state): take it down first." . PHP_EOL);
        exit(1);
    }
}

$passed = 0;
$check = static function (bool $ok, string $label) use (&$passed): void {
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . PHP_EOL;
    if (!$ok) {
        throw new RuntimeException('Test assertion failed.');
    }
    ++$passed;
};
$raises = static function (callable $fn): string {
    try {
        $fn();
    } catch (CommInputInvalid $e) {
        return 'field:' . implode(',', array_keys($e->fields));
    } catch (SchoolStateConflict $e) {
        return $e->getMessage();
    } catch (Throwable $e) {
        return get_class($e);
    }
    return 'none';
};
$id = static fn(string $email): int => (int) school_query($db, 'SELECT userID FROM usertable WHERE email=?', [$email])->fetchColumn();
$max = static fn(string $table, string $col): int => (int) $db->query("SELECT COALESCE(MAX($col),0) FROM $table")->fetchColumn();
$floor = ['conversation' => $max('message_conversation', 'conversation_id'), 'announcement' => $max('announcement', 'announcement_id'),
    'outbox' => $max('notify_outbox', 'outbox_id'), 'event' => $max('comm_event', 'event_id'), 'reviewer' => $max('message_reviewer', 'reviewer_id'),
    'access' => $max('message_review_access', 'access_id'), 'hold' => $max('message_hold', 'hold_id')];
$f = null;
$families = [];
$sessions = [];
$org = null;
$retentionMade = false;
$exit = 0;
try {
    $principal = $id('qa-principal@example.test');
    $teacher = $id('qa-teacher@example.test');
    $other = $id('teacher1@example.test');
    $school = (int) (school_current_period($db, 'principal', $principal)['school_id'] ?? 0);
    $admin = (int) school_query($db, 'SELECT administrator_id FROM active_verified_school_grant WHERE school_id=? ORDER BY grant_id LIMIT 1', [$school])->fetchColumn();
    if (!$principal || !$teacher || !$other || !$school || !$admin) {
        throw new RuntimeException('Provision the persistent QA identities and the synthetic grant first.');
    }
    $tag = 'v215-' . bin2hex(random_bytes(4));
    $f = bs2_fixture_timetable($db, $school, $principal, [$teacher, $other], ['7A' => 3, '7B' => 2], $tag);
    if ($f === null) {
        echo "SKIP a current year without the fixture's day, or too few synthetic students\n";
        exit(0);
    }
    $today = grade_today();
    $c7a = $f['classes']['7A']['id'];
    $c7b = $f['classes']['7B']['id'];
    $pctx = ['viewer' => ['userID' => $principal], 'school' => $school];
    timetable_assign($db, $pctx, $teacher, $f['subjects']['Science'], [$c7a], $today, timetable_version($db, $school));
    timetable_assign($db, $pctx, $other, $f['subjects']['Math'], [$c7b], $today, timetable_version($db, $school));
    [$s0, $s1, $s2] = $f['classes']['7A']['students'];
    [$b0, $b1] = $f['classes']['7B']['students'];
    $family = static function (int $student, string $phone) use ($db, $principal, $school, $tag, &$families): int {
        [$parent, $request] = bs2_fixture_family($db, $principal, $school, $student, 'qa-doc-' . $tag . '-' . count($families) . '@example.test', 'qa-family:' . $tag);
        school_query($db, 'UPDATE usertable SET phone=? WHERE userID=?', [$phone, $parent]);
        $families[] = [$parent, $request];
        return $parent;
    };
    $p0 = $family($s0, '555-0142');
    $p1 = $family($s1, '');
    $p2 = $family($s2, '555-0143');
    $pb = $family($b0, '555-0144');
    foreach ([$p0, $p2, $pb] as $p) {
        comm_family_choice_set($db, $p, true, true);
    }
    $outbox = static fn(string $kind, int $event): array => school_query($db, 'SELECT state, outcome, recipient_id FROM notify_outbox WHERE event_kind=? AND event_id=? ORDER BY outbox_id',
        [$kind, $event])->fetchAll(PDO::FETCH_ASSOC);
    $tctx = ['viewer' => ['userID' => $teacher], 'db' => $db, 'school' => $school, 'timezone' => timetable_zone()->getName(),
        'today' => $today, 'now' => new DateTimeImmutable('now', new DateTimeZone('UTC'))];

    // Who may write.
    $mine = comm_teacher_students($db, $teacher, $school);
    $check(isset($mine[$s0], $mine[$s2]) && !isset($mine[$b0]), 'a teacher reaches the students of the classes they teach now, not others');
    $check($raises(static fn() => comm_start($db, $teacher, ROLE_TEACHER, $b0, 'question', 'Hello')) === SchoolScopeDenied::class,
        'a teacher cannot write about a student of a class they do not teach');
    $check($raises(static fn() => comm_start($db, $s0, ROLE_STUDENT, $s0, 'question', 'Hello')) === SchoolScopeDenied::class
        && $raises(static fn() => comm_start($db, $p0, ROLE_PARENT, $s0, 'question', 'Hi', $s1)) === SchoolScopeDenied::class,
        'students never write (DR-20), and a parent cannot address a student as staff');
    $check($raises(static fn() => comm_start($db, $teacher, ROLE_TEACHER, $s0, 'question', '   ')) === 'field:body'
        && $raises(static fn() => comm_start($db, $teacher, ROLE_TEACHER, $s0, 'question', str_repeat('x', COMM_BODY_MAX + 1))) === 'field:body'
        && $raises(static fn() => comm_start($db, $teacher, ROLE_TEACHER, $s0, 'gossip', 'Hello')) === 'field:topic',
        'an empty or too long message and an unknown reason are refused on their fields');

    // A conversation with one family.
    $c1 = comm_start($db, $teacher, ROLE_TEACHER, $s0, 'attendance', 'Your child was marked absent in Period 4. Please tell us if this is not right. (fictional)');
    $people = school_query($db, 'SELECT user_id FROM message_participant WHERE conversation_id=? ORDER BY user_id', [$c1])->fetchAll(PDO::FETCH_COLUMN);
    $check(array_map('intval', $people) === array_values(array_unique([min($teacher, $p0), max($teacher, $p0)])), 'the conversation has the teacher and the verified parent only');
    $item1 = (int) school_query($db, 'SELECT MAX(item_id) FROM message_item WHERE conversation_id=?', [$c1])->fetchColumn();
    $check(count($outbox('message', $item1)) === 1 && $outbox('message', $item1)[0]['state'] === 'waiting', 'staff writing queues one text for a family who chose texts');
    $check($raises(static fn() => comm_start($db, $teacher, ROLE_TEACHER, $s1, 'question', 'Hello')) === 'none' && $outbox('message', $max('message_item', 'item_id')) === [],
        'a family without a phone gets the message in the portal only');
    $check(comm_unread_count($db, $p0) === 1 && comm_list($db, $p0)[0]['unread'] === 1, 'the parent sees one unread conversation');
    $open = comm_open($db, $p0, $c1);
    $check(count($open['items']) === 1 && $open['can_reply'] && comm_unread_count($db, $p0) === 0, 'opening marks it read');
    $check($raises(static fn() => comm_open($db, $p1, $c1)) === SchoolScopeDenied::class && $raises(static fn() => comm_open($db, $other, $c1)) === SchoolScopeDenied::class
        && $raises(static fn() => comm_open($db, $principal, $c1)) === SchoolScopeDenied::class, 'other parents, other teachers and the principal cannot open it (participants only)');
    $check(count(comm_list($db, $teacher, 'responded')) >= 1 && array_filter(comm_list($db, $teacher, 'new'), static fn($c) => $c['conversation_id'] === $c1) === [],
        'for the teacher it is under Responded, not New');
    comm_reply($db, $p0, $c1, 'Thank you. He was at the dentist. (fictional)');
    $check(comm_list($db, $teacher, 'new')[0]['conversation_id'] === $c1 && comm_list($db, $teacher, 'new')[0]['unread'] === 1
        && $outbox('message', $max('message_item', 'item_id')) === [], 'a family reply is New and unread for the teacher and sends no text');
    $check($raises(static fn() => comm_start($db, $p0, ROLE_PARENT, $s0, 'question', 'Hello', $other)) === SchoolScopeDenied::class
        && $raises(static fn() => comm_start($db, $p0, ROLE_PARENT, $s0, 'question', 'Is the project due Friday? (fictional)', $teacher)) === 'none',
        'a parent writes only to a teacher of the child now');

    // Worker: simulated, never twice, a second claim takes nothing.
    comm_enqueue($db, $school, 'message', $item1, $p0, $teacher, comm_now());
    $check(count($outbox('message', $item1)) === 1, 'the same event, recipient and channel is queued once');
    $run = comm_worker_run($db);
    $check($outbox('message', $item1)[0]['state'] === 'simulated' && $run['simulated'] >= 1, 'the worker sends through the simulated gateway: Simulated, not Delivered');
    $again = comm_worker_run($db);
    $check($again['claimed'] === 0 && $outbox('message', $item1)[0]['state'] === 'simulated', 'running the worker again sends nothing twice');
    $c2 = comm_start($db, $teacher, ROLE_TEACHER, $s0, 'grades', 'The science quiz is on Monday. (fictional)');
    $item2 = $max('message_item', 'item_id');
    school_query($db, "UPDATE notify_outbox SET state='claimed', claim_token=?, claimed_at=UTC_TIMESTAMP(6) WHERE event_kind='message' AND event_id=?", [str_repeat('a', 32), $item2]);
    $run = comm_worker_run($db);
    $check($outbox('message', $item2)[0]['state'] === 'claimed', 'a text claimed by another worker is not taken by a second one');
    school_query($db, "UPDATE notify_outbox SET state='waiting', claim_token=NULL, claimed_at=NULL WHERE event_kind='message' AND event_id=?", [$item2]);
    comm_family_choice_set($db, $p0, false, true);
    comm_worker_run($db);
    $check($outbox('message', $item2)[0]['state'] === 'cancelled' && $outbox('message', $item2)[0]['outcome'] === 'choice_off', 'a family who turned texts off before sending gets none: Not sent');
    comm_family_choice_set($db, $p0, true, true);

    // A family link that ends.
    comm_reply($db, $teacher, $c2, 'Bring a pencil. (fictional)');
    $item3 = $max('message_item', 'item_id');
    // The link ends (the family record is removed; it is put back below).
    $linkRow = school_query($db, 'SELECT recordID, studentID, parentid FROM studentparenttable WHERE parentid=? AND studentID=?', [$p0, $s0])->fetch(PDO::FETCH_ASSOC);
    school_query($db, 'DELETE FROM studentparenttable WHERE recordID=?', [(int) $linkRow['recordID']]);
    comm_worker_run($db);
    $check($outbox('message', $item3)[0]['outcome'] === 'link_ended' && $raises(static fn() => comm_open($db, $p0, $c2)) === SchoolScopeDenied::class
        && $raises(static fn() => comm_start($db, $teacher, ROLE_TEACHER, $s0, 'question', 'Hello')) === 'no_family',
        'when the link ends the parent loses the conversation and the waiting text is not sent');
    school_query($db, 'INSERT INTO studentparenttable(recordID,studentID,parentid) VALUES (?,?,?)', [(int) $linkRow['recordID'], $s0, $p0]);

    // Announcements.
    $check($raises(static fn() => comm_announcement_preview($db, $teacher, 'families', 'school', null)) === SchoolScopeDenied::class, 'teachers cannot send announcements');
    $pv = comm_announcement_preview($db, $principal, 'families', 'class', $c7a, 'Trip form reminder. (fictional)');
    $check($pv['recipients'] === 3 && $pv['texts'] === 2 && $pv['no_phone'] === 1, 'review: families of Class 7A, with texts and without a phone counted');
    $send = ['audience' => 'families', 'scope' => 'class', 'scope_id' => (string) $c7a, 'body' => 'Class 7A visits the museum on Friday. (fictional)'];
    $check($raises(static fn() => comm_announcement_send($db, $principal, $send + ['expected' => 2])) === 'count', 'a number different from the review step is refused');
    $a1 = comm_announcement_send($db, $principal, $send + ['expected' => 3]);
    $check($a1['recipients'] === 3 && $a1['texts'] === 2 && count($outbox('announcement', $a1['announcement'])) === 2, 'sent to 3 families, 2 texts queued');
    $seen = comm_announcements_for($db, $p1);
    $check(($seen[0]['announcement_id'] ?? 0) === $a1['announcement'] && $seen[0]['unread'] && comm_announcements_for($db, $s0) === [],
        'every family sees it in the portal; students do not see a family announcement');
    comm_announcement_read($db, $p1, $a1['announcement']);
    $check(!comm_announcements_for($db, $p1)[0]['unread'], 'reading marks it read');
    $stu = ['audience' => 'students', 'scope' => 'class', 'scope_id' => (string) $c7b, 'body' => 'Bring your library book on Monday. (fictional)', 'expected' => 2];
    $far = (new DateTimeImmutable($today))->modify('+31 days')->format('m/d/Y');
    $check($raises(static fn() => comm_announcement_send($db, $principal, $stu)) === 'field:show_until'
        && $raises(static fn() => comm_announcement_send($db, $principal, $stu + ['show_until' => $far])) === 'field:show_until',
        'students: show-until is required and at most 30 days');
    $a2 = comm_announcement_send($db, $principal, $stu + ['show_until' => (new DateTimeImmutable($today))->modify('+7 days')->format('m/d/Y')]);
    $check(count(comm_announcements_for($db, $b0)) === 1 && $outbox('announcement', $a2['announcement']) === [], 'students of Class 7B see it; no text is sent to students');
    school_query($db, 'UPDATE announcement SET show_until=? WHERE announcement_id=?', [(new DateTimeImmutable($today))->modify('-1 day')->format('Y-m-d'), $a2['announcement']]);
    $check(comm_announcements_for($db, $b0) === [], 'after its show-until date it disappears');
    school_query($db, 'UPDATE verified_class_enrollment SET revoked_at=UTC_TIMESTAMP(6) WHERE class_id=? AND evidence_ref LIKE ? AND placement_period_id=?',
        [$c7b, 'qa-enrol:' . $tag . '%', $f['placements'][$b1]]);
    $check($raises(static fn() => comm_announcement_send($db, $principal, ['expected' => 1, 'show_until' => (new DateTimeImmutable($today))->modify('+3 days')->format('m/d/Y')] + $stu)) === 'one_student'
        && count(document_class_students($db, $school, $c7b)) === 1, 'an announcement never goes to one single student');
    school_query($db, 'UPDATE verified_class_enrollment SET revoked_at=NULL WHERE class_id=? AND evidence_ref LIKE ? AND placement_period_id=?',
        [$c7b, 'qa-enrol:' . $tag . '%', $f['placements'][$b1]]);
    $staff = comm_announcement_preview($db, $principal, 'teachers', 'school', null);
    $a3 = comm_announcement_send($db, $principal, ['audience' => 'teachers', 'scope' => 'school', 'body' => 'Staff meeting on Thursday at 3:30 PM. (fictional)', 'expected' => $staff['recipients']]);
    $check(in_array($a3['announcement'], array_column(comm_announcements_for($db, $teacher), 'announcement_id'), true), 'teachers of the school see a staff announcement');
    comm_announcement_withdraw($db, $principal, $a1['announcement'], 'Wrong day. (fictional)');
    comm_worker_run($db);
    $states = array_column($outbox('announcement', $a1['announcement']), 'outcome');
    $check(comm_announcements_for($db, $p1) === [] && $states === ['withdrawn', 'withdrawn']
        && $raises(static fn() => comm_announcement_withdraw($db, $principal, $a1['announcement'], 'Again')) === 'decided',
        'taking it back hides it, cancels the waiting texts and cannot be repeated');

    // Reviewers (DR-03).
    $check(!comm_is_reviewer($db, $principal, $school) && $raises(static fn() => comm_review_search($db, $principal, $school, 'Fixture')) === SchoolScopeDenied::class,
        'being a principal is not enough to review conversations');
    $check($raises(static fn() => comm_reviewer_name($db, $teacher, $school, $principal)) === SchoolScopeDenied::class, 'only an administrator with a grant names reviewers');
    comm_reviewer_name($db, $admin, $school, $principal);
    $found = comm_review_search($db, $principal, $school, 'Fixture Parent');
    $check(in_array($c1, array_column($found, 'conversation_id'), true) && !isset($found[0]['items']), 'the reviewer finds conversations by a person in them, without content');
    $check($raises(static fn() => comm_review_request($db, $principal, $school, $c1, '', '')) === 'field:reason_kind,reason', 'a look needs a kind of reason and a reason');
    $access = comm_review_request($db, $principal, $school, $c1, 'parent_request', 'A parent asked the school to check this conversation. (fictional)');
    $view = comm_review_view($db, $principal, $school, $access);
    $check(count($view['items']) === 2 && $view['earlier'] === [], 'the look opens the conversation read only');
    $check($raises(static fn() => comm_review_view($db, $principal, $school, $access)) === SchoolScopeDenied::class, 'the same look does not open twice: a new look needs a new reason');
    $access2 = comm_review_request($db, $principal, $school, $c1, 'legal', 'Second look. (fictional)');
    school_query($db, 'UPDATE message_review_access SET expires_at=UTC_TIMESTAMP(6) - INTERVAL 1 MINUTE WHERE access_id=?', [$access2]);
    $check($raises(static fn() => comm_review_view($db, $principal, $school, $access2)) === SchoolScopeDenied::class, 'an expired look does not open');
    $access3 = comm_review_request($db, $principal, $school, $c1, 'other', 'Third look. (fictional)');
    $check(count(comm_review_view($db, $principal, $school, $access3)['earlier']) === 2, 'earlier looks are listed with the reviewer');
    $detail = school_query($db, "SELECT detail FROM comm_event WHERE action='review_opened' AND conversation_id=? ORDER BY event_id DESC LIMIT 1", [$c1])->fetchColumn();
    $check(is_string($detail) && !str_contains($detail, 'dentist') && !str_contains($detail, 'Third look'), 'the record names person, conversation, kind and time, never the content');
    comm_reviewer_revoke($db, $admin, $school, $principal);
    $check($raises(static fn() => comm_review_request($db, $principal, $school, $c1, 'other', 'After revoke')) === SchoolScopeDenied::class, 'after the naming ends there is no access');

    // Retention and legal hold (DR-04).
    $org = document_school_org($db, $school);
    if (comm_retention_days($db, $org) !== null || school_query($db, 'SELECT 1 FROM message_retention WHERE organization_id=?', [$org])->fetchColumn()) {
        echo "SKIP retention checks: the organization already has a retention setting\n";
    } else {
        $check(comm_purge($db, $org) === 0, 'while the period is not set nothing is removed');
        try {
            comm_retention_set($db, $admin, $org, 365);
        } catch (SchoolScopeDenied) {
            school_query($db, 'INSERT INTO message_retention(organization_id,keep_days,changed_by,changed_at) VALUES (?,365,?,UTC_TIMESTAMP(6))', [$org, $admin]);
        }
        $retentionMade = true;
        $check($raises(static fn() => comm_retention_set($db, $admin, $org, 10)) === 'field:keep_days', 'a period shorter than 30 days is refused');
        school_query($db, 'UPDATE message_conversation SET last_item_at=UTC_TIMESTAMP(6) - INTERVAL 400 DAY WHERE conversation_id=?', [$c2]);
        comm_hold_place($db, $admin, $c2, 'Legal request. (fictional)');
        $check(comm_purge($db, $org) === 0 && school_query($db, 'SELECT 1 FROM message_conversation WHERE conversation_id=?', [$c2])->fetchColumn(),
            'a conversation under legal hold is never removed');
        comm_hold_release($db, $admin, $c2);
        $check(comm_purge($db, $org) === 1 && !school_query($db, 'SELECT 1 FROM message_conversation WHERE conversation_id=?', [$c2])->fetchColumn()
            && school_query($db, 'SELECT 1 FROM message_conversation WHERE conversation_id=?', [$c1])->fetchColumn(),
            'after the hold ends an old conversation is removed; a recent one stays');
    }

    // Suggested absences (DR-07) and absence notices (DR-05, confirmed by the teacher).
    $start = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('-20 minutes');
    $session = intake_verified_session($db, $principal, ['school_id' => $school, 'teacher_id' => $teacher, 'class_ref' => 'academic-class:' . $c7a,
        'subject_ref' => 'qa-comm-science', 'lesson_label' => 'Science', 'period_label' => 'Period 2', 'timezone' => timetable_zone()->getName(),
        'starts_at' => $start->format('Y-m-d\TH:i:s\Z'), 'ends_at' => $start->modify('+45 minutes')->format('Y-m-d\TH:i:s\Z'),
        'calendar_ref' => 'qa-comm-calendar', 'timetable_ref' => 'qa-comm', 'assignment_ref' => 'qa-comm',
        'roster' => array_map(static fn(int $s): array => ['student_id' => $s, 'placement_period_id' => $f['placements'][$s], 'enrollment_ref' => 'qa-comm:' . $tag], [$s0, $s1, $s2])]);
    $sessions[] = $session;
    $sugg = comm_absence_suggestions($db, $tctx);
    $check(isset($sugg[$session]) && count($sugg[$session]['missing']) === 3, 'a lesson started 20 minutes ago suggests the 3 students without a mark');
    $check(school_query($db, 'SELECT COUNT(*) FROM attendance_session_revision WHERE session_id=?', [$session])->fetchColumn() == 0, 'nothing is written by the suggestion itself');
    $r1 = teacher_save_attendance($db, $tctx, $session, 0, [$s0 => '', $s1 => 'present', $s2 => '']);
    $check($raises(static fn() => comm_absence_suggestion_confirm($db, $tctx, $session, $r1['revision'], [$s1])) === 'marked'
        && $raises(static fn() => comm_absence_suggestion_confirm($db, $tctx, $session, 0, [$s0])) === 'changed', 'a student with a mark and an old draft are refused');
    $r2 = comm_absence_suggestion_confirm($db, $tctx, $session, $r1['revision'], [$s0, $s2]);
    $lesson = teacher_lesson($db, $tctx, $session);
    $marks = array_column($lesson['roster'], 'mark', 'student_id');
    $check($lesson['state'] === 'draft' && $marks[$s0] === 'absent' && $marks[$s2] === 'absent' && $marks[$s1] === 'present',
        'confirming writes Absent into the draft only; the lesson is not final');
    $check(count(comm_absence_suggested_today($db, $tctx)) === 2, 'Marked automatically today lists the 2 confirmed students');
    $check($raises(static fn() => comm_absence_confirm($db, $tctx, $session, [$s0])) === 'not_final', 'families cannot be told before the final save');
    teacher_finalize_attendance($db, $tctx, $session, $r2);
    $check(school_query($db, 'SELECT COUNT(*) FROM notify_outbox WHERE event_kind=? AND outbox_id>?', ['absence', $floor['outbox']])->fetchColumn() == 0,
        'the final save alone sends nothing: no message without the teacher');
    $cand = comm_absence_candidates($db, $tctx, $session);
    $check(array_keys($cand) == [$s0, $s2] || array_keys($cand) == [$s2, $s0], 'Tell families lists the absent students');
    $check($raises(static fn() => comm_absence_confirm($db, $tctx, $session, [$s1])) === 'not_absent', 'a student who is not Absent cannot be told');
    $queued = comm_absence_confirm($db, $tctx, $session, [$s0, $s2]);
    $check($queued === 2 && $raises(static fn() => comm_absence_confirm($db, $tctx, $session, [$s0])) === 'already', 'two texts are queued once each; a second confirmation is refused');
    $notices = school_query($db, 'SELECT student_id, notice_id FROM absence_notice WHERE session_id=?', [$session])->fetchAll(PDO::FETCH_KEY_PAIR);
    $run = comm_worker_run($db);
    $check($outbox('absence', (int) $notices[$s0])[0]['state'] === 'waiting', 'nothing goes before 30 minutes after the final save');
    principal_correct_mark($db, $pctx, $session, $s2, 'present', 'Arrived after the register. (fictional)', (int) verified_attendance_session($db, $session, $principal, ROLE_PRINCIPAL)['revision']);
    school_query($db, 'UPDATE attendance_session_revision SET changed_at=changed_at - INTERVAL 40 MINUTE WHERE session_id=? AND change_kind<>?', [$session, 'correction']);
    school_query($db, "UPDATE notify_outbox SET not_before=UTC_TIMESTAMP(6) - INTERVAL 1 MINUTE WHERE event_kind='absence' AND outbox_id>?", [$floor['outbox']]);
    $run = comm_worker_run($db);
    $check($run['later'] === 2 && $outbox('absence', (int) $notices[$s0])[0]['state'] === 'waiting', 'a correction starts the 30 minutes again');
    school_query($db, 'UPDATE attendance_session_revision SET changed_at=changed_at - INTERVAL 40 MINUTE WHERE session_id=?', [$session]);
    school_query($db, "UPDATE notify_outbox SET not_before=UTC_TIMESTAMP(6) - INTERVAL 1 MINUTE WHERE event_kind='absence' AND outbox_id>?", [$floor['outbox']]);
    comm_worker_run($db);
    $check($outbox('absence', (int) $notices[$s0])[0]['state'] === 'simulated' && $outbox('absence', (int) $notices[$s2])[0]['outcome'] === 'mark_changed',
        'after 30 minutes the still-absent student is told (simulated); the corrected one is not');
    $check(comm_delivery_label('simulated', null)['label'] === 'Simulated' && comm_delivery_label('waiting', null)['label'] === 'Waiting'
        && comm_delivery_label('accepted', null)['label'] === 'Accepted' && comm_delivery_label('delivered', null)['label'] === 'Delivered'
        && comm_delivery_label('failed', null)['label'] === 'Failed', 'Simulated, waiting, accepted, delivered and failed are different words');
    $actions = school_query($db, 'SELECT DISTINCT action FROM comm_event WHERE event_id>?', [$floor['event']])->fetchAll(PDO::FETCH_COLUMN);
    $check(array_diff(['conversation_started', 'replied', 'announcement_sent', 'announcement_withdrawn', 'review_opened', 'reviewer_named', 'suggestion_confirmed', 'absence_confirmed'], $actions) === [],
        'every step is in the audit history');
} catch (Throwable $error) {
    $exit = 1;
    fwrite(STDERR, get_class($error) . ': ' . $error->getMessage() . ' (' . basename($error->getFile()) . ':' . $error->getLine() . ')' . PHP_EOL);
} finally {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    bs2_comm_drop($db, $floor, $sessions, array_column($families, 0));
    if ($retentionMade && $org !== null) {
        school_query($db, 'DELETE FROM message_retention WHERE organization_id=?', [$org]);
    }
    foreach ($families as [$parent, $request]) {
        bs2_fixture_documents_drop($db, PHP_INT_MAX, [$parent], [$request], null, false);
    }
    bs2_fixture_timetable_drop($db, $f);
    $left = (int) school_query($db, 'SELECT (SELECT COUNT(*) FROM message_conversation WHERE conversation_id>?) + (SELECT COUNT(*) FROM announcement WHERE announcement_id>?)
        + (SELECT COUNT(*) FROM notify_outbox WHERE outbox_id>?)', [$floor['conversation'], $floor['announcement'], $floor['outbox']])->fetchColumn();
    echo ($left === 0 ? 'PASS' : 'FAIL') . " communication fixtures removed ($left left)" . PHP_EOL;
    $exit = $left === 0 ? $exit : 1;
}
echo ($exit === 0 ? "$passed checks passed" : 'Stopped after ' . $passed . ' passing checks') . PHP_EOL;
exit($exit);
