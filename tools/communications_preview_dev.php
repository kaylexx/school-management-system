<?php
declare(strict_types=1);

/*
 * V2-15 preview data for T-08, T-03, the T-02 "Tell families" card and P-05, in baltimoreschool_dev only, under
 * the shared lock. Fictional classes 9A and 9B taught by the QA teacher (Science), fictional verified families
 * (qa-doc-<tag>-N@example.test, phones 555-0142 to 555-0145), four family conversations with the QA teacher and
 * one with the QA principal, two announcements, the QA principal named as a reviewer, and two lessons today:
 * one started 20 minutes ago without marks (Auto-absence) and one finished with two students Absent (Tell
 * families). Notifications stay simulated; nothing leaves the machine.
 *   C:\xampp\php\php.exe tools\communications_preview_dev.php up
 *   C:\xampp\php\php.exe tools\communications_preview_dev.php down
 *   C:\xampp\php\php.exe tools\communications_preview_dev.php check <base> <outDir>
 *       up, then tools/design/cdp_communications.mjs, then down, all under the shared fixture lock, so another
 *       agent's fixture never starts or ends while this one is loaded. "up" alone is refused while another
 *       preview (a qa-bell schedule of another tag) is loaded at the school.
 * Ids are kept in storage/dev/communications-preview.json (ignored by Git) so "down" removes exactly them.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../tests/cli/fixtures/dev_database_lock.php';
require_once __DIR__ . '/../portal/lib/db.php';
require_once __DIR__ . '/../portal/lib/communications.php';
require_once __DIR__ . '/../portal/lib/reviewed_intake.php';
require_once __DIR__ . '/../tests/cli/fixtures/timetable_fixture.php';
require_once __DIR__ . '/../tests/cli/fixtures/documents_fixture.php';
require_once __DIR__ . '/../tests/cli/fixtures/communications_fixture.php';

if (app_env() !== 'local' || config('db.name') !== DEV_DATABASE_NAME || config('notify.live_enabled') !== false || !notify_is_simulated()) {
    fwrite(STDERR, "Synthetic local environment with simulated notifications required.\n");
    exit(1);
}
$db = db();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== DEV_DATABASE_NAME) {
    exit(1);
}
$state = app_root() . '/storage/dev/communications-preview.json';
is_dir(dirname($state)) || mkdir(dirname($state), 0700, true);
$command = $argv[1] ?? '';
$id = static fn(string $email): int => (int) school_query($db, 'SELECT userID FROM usertable WHERE email=?', [$email])->fetchColumn();

$drop = static function (array $s) use ($db): void {
    $ids = static fn(array $list): string => $list === [] ? '0' : implode(',', array_map('intval', $list));
    // Conversations made during a browser check include a preview parent; they go too.
    $made = $db->query('SELECT DISTINCT conversation_id FROM message_participant WHERE user_id IN (' . $ids($s['parents'] ?? []) . ')')->fetchAll(PDO::FETCH_COLUMN);
    $conversations = $ids(array_merge($s['conversations'] ?? [], $made));
    $announcements = $ids($s['announcements'] ?? []);
    $items = $db->query("SELECT item_id FROM message_item WHERE conversation_id IN ($conversations)")->fetchAll(PDO::FETCH_COLUMN);
    $notices = $db->query('SELECT notice_id FROM absence_notice WHERE session_id IN (' . $ids($s['sessions'] ?? []) . ')')->fetchAll(PDO::FETCH_COLUMN);
    $db->exec("DELETE FROM notify_outbox WHERE (event_kind='message' AND event_id IN (" . $ids($items) . "))
        OR (event_kind='announcement' AND event_id IN ($announcements)) OR (event_kind='absence' AND event_id IN (" . $ids($notices) . '))');
    $db->exec("DELETE FROM message_review_access WHERE conversation_id IN ($conversations)");
    $people = array_merge($s['parents'] ?? [], array_filter([$s['principal'] ?? null, $s['teacher'] ?? null]));
    school_query($db, 'DELETE FROM message_review_access WHERE reviewer_user_id=? AND access_id>?', [(int) ($s['principal'] ?? 0), (int) ($s['floor']['access'] ?? PHP_INT_MAX)]);
    school_query($db, "DELETE FROM comm_event WHERE event_id>? AND (conversation_id IN ($conversations) OR announcement_id IN ($announcements) OR actor_id IN (" . $ids($people) . '))',
        [(int) ($s['floor']['event'] ?? PHP_INT_MAX)]);
    $db->exec("DELETE FROM announcement_recipient WHERE announcement_id IN ($announcements)");
    $db->exec("DELETE FROM announcement WHERE announcement_id IN ($announcements)");
    $db->exec("DELETE FROM message_conversation WHERE conversation_id IN ($conversations)");
    if (!empty($s['reviewer'])) {
        school_query($db, 'DELETE FROM message_reviewer WHERE reviewer_id=?', [(int) $s['reviewer']]);
    }
    bs2_comm_drop($db, ['outbox' => PHP_INT_MAX, 'access' => PHP_INT_MAX, 'hold' => PHP_INT_MAX, 'reviewer' => PHP_INT_MAX, 'announcement' => PHP_INT_MAX,
        'conversation' => PHP_INT_MAX, 'event' => PHP_INT_MAX], $s['sessions'] ?? [], $s['parents'] ?? []);
    foreach ($s['links'] ?? [] as $l) {
        school_query($db, 'DELETE FROM studentparenttable WHERE (parentid, studentID) IN (SELECT parentID, studentID FROM parent_link_requests WHERE requestID=?)', [(int) $l]);
        school_query($db, 'DELETE FROM parent_relationship_verification WHERE request_id=?', [(int) $l]);
        school_query($db, 'DELETE FROM parent_link_requests WHERE requestID=?', [(int) $l]);
    }
    foreach ($s['parents'] ?? [] as $p) {
        school_query($db, "DELETE FROM usertable WHERE userID=? AND categoryID=4 AND email LIKE 'qa-doc-%@example.test'", [(int) $p]);
    }
    bs2_fixture_timetable_drop($db, $s['fixture'] ?? null);
};

if ($command === 'down') {
    if (!is_file($state)) {
        echo "Nothing to remove.\n";
        exit(0);
    }
    $drop(json_decode((string) file_get_contents($state), true, 16, JSON_THROW_ON_ERROR));
    unlink($state);
    echo "Communications preview removed.\n";
    exit(0);
}
$check = $command === 'check';
if ($check) {
    $command = 'up';
}
if ($command !== 'up') {
    fwrite(STDERR, "Usage: php tools/communications_preview_dev.php up|down|check [base outDir]\n");
    exit(1);
}
if (is_file($state)) {
    fwrite(STDERR, "The communications preview is already loaded. Run down first.\n");
    exit(1);
}
foreach (['teacher-preview.json', 'timetable-preview.json', 'grades-preview.json', 'reports-preview.json', 'documents-preview.json'] as $other) {
    if (is_file(app_root() . '/storage/dev/' . $other)) {
        fwrite(STDERR, "Take the $other preview down first: it uses the same QA teacher.\n");
        exit(1);
    }
}
$principal = $id('qa-principal@example.test');
$teacher = $id('qa-teacher@example.test');
$other = $id('teacher1@example.test');
$school = (int) (school_current_period($db, 'principal', $principal)['school_id'] ?? 0);
$admin = $school ? (int) school_query($db, 'SELECT administrator_id FROM active_verified_school_grant WHERE school_id=? ORDER BY grant_id LIMIT 1', [$school])->fetchColumn() : 0;
if (!$principal || !$teacher || !$other || !$school || !$admin) {
    fwrite(STDERR, "Provision the persistent QA identities and the synthetic grant first.\n");
    exit(1);
}
if (!$check && ($loaded = bs2_fixture_loaded_preview($db)) !== null) {
    fwrite(STDERR, "Another preview ($loaded) is loaded at the school. Use 'check', which holds the shared lock for the whole run, or wait until it is taken down.\n");
    exit(1);
}
$tag = 'comm-' . bin2hex(random_bytes(3));
$f = bs2_fixture_timetable($db, $school, $principal, [$teacher, $other], ['9A' => 6, '9B' => 5], $tag, ['Lab 4' => 30], false);
if ($f === null) {
    fwrite(STDERR, "No current school year covers today, or too few unplaced synthetic students are left.\n");
    exit(1);
}
$max = static fn(string $table, string $col): int => (int) $db->query("SELECT COALESCE(MAX($col),0) FROM $table")->fetchColumn();
$record = ['fixture' => $f, 'tag' => $tag, 'principal' => $principal, 'teacher' => $teacher, 'sessions' => [], 'parents' => [], 'links' => [],
    'conversations' => [], 'announcements' => [], 'reviewer' => null,
    'floor' => ['event' => $max('comm_event', 'event_id'), 'access' => $max('message_review_access', 'access_id')]];
$save = static function () use (&$record, $state): void {
    file_put_contents($state, json_encode($record, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    @chmod($state, 0600);
};
$save();
try {
    $today = grade_today();
    $c9a = $f['classes']['9A']['id'];
    $c9b = $f['classes']['9B']['id'];
    $pctx = ['viewer' => ['userID' => $principal], 'school' => $school];
    timetable_assign($db, $pctx, $teacher, $f['subjects']['Science'], [$c9a, $c9b], $today, timetable_version($db, $school));
    timetable_assign($db, $pctx, $other, $f['subjects']['Math'], [$c9a, $c9b], $today, timetable_version($db, $school));
    $a = $f['classes']['9A']['students'];
    $b = $f['classes']['9B']['students'];
    // The fixture places students from an hour ago; lessons earlier today need them placed before (preview rows only).
    $utc = new DateTimeZone('UTC');
    $since = (new DateTimeImmutable('now', $utc))->modify('-2 days')->format('Y-m-d H:i:s.u');
    foreach ($f['placements'] as $placement) {
        school_query($db, 'UPDATE student_school_placement SET effective_from=?, confirmed_at=? WHERE period_id=? AND evidence_ref=?', [$since, $since, $placement, 'qa-placement:' . $tag]);
    }

    // Fictional families: [student, first, last, phone, texts].
    $families = [[$a[0], 'Sam', 'Quinn', '555-0142', true], [$a[1], 'Jo', 'Vale', '555-0143', true], [$a[2], 'Lee', 'Rowan', '', false],
        [$a[3], 'Kai', 'Ellis', '555-0144', false], [$a[4], 'Noa', 'Brook', '555-0145', true], [$b[0], 'Ari', 'Moss', '555-0145', true], [$b[1], 'Remy', 'Lane', '', false]];
    $parent = [];
    foreach ($families as $n => [$student, $first, $last, $phone, $texts]) {
        [$p, $request] = bs2_fixture_family($db, $principal, $school, $student, 'qa-doc-' . $tag . '-' . $n . '@example.test', 'qa-family:' . $tag);
        school_query($db, 'UPDATE usertable SET firstName=?, surName=?, phone=? WHERE userID=?', [$first, $last, $phone, $p]);
        $record['parents'][] = $p;
        $record['links'][] = $request;
        $save();
        comm_family_choice_set($db, $p, $texts, $texts);
        $parent[$n] = $p;
    }
    $child = static fn(int $student): string => explode(' ', comm_person($db, $student)['name'])[0];
    $ago = static function (int $conversation, array $minutes) use ($db): void {
        $items = $db->query('SELECT item_id FROM message_item WHERE conversation_id=' . $conversation . ' ORDER BY item_id')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($items as $i => $item) {
            school_query($db, 'UPDATE message_item SET sent_at=UTC_TIMESTAMP(6) - INTERVAL ? MINUTE WHERE item_id=?', [$minutes[$i] ?? 0, $item]);
        }
        school_query($db, 'UPDATE message_conversation SET started_at=(SELECT MIN(sent_at) FROM message_item WHERE conversation_id=?), last_item_at=(SELECT MAX(sent_at) FROM message_item WHERE conversation_id=?) WHERE conversation_id=?',
            [$conversation, $conversation, $conversation]);
    };
    $conv = [];
    // 1. A question from Sam Quinn, not answered yet.
    $conv[] = $c = comm_start($db, $parent[0], ROLE_PARENT, $a[0], 'question', 'Can ' . $child($a[0]) . ' hand in the science project on Monday instead? (fictional)', $teacher);
    $ago($c, [35]);
    // 2. The teacher wrote to Jo Vale; Jo answered (new).
    $conv[] = $c = comm_start($db, $teacher, ROLE_TEACHER, $a[1], 'correction', $child($a[1]) . ' is marked absent on Thursday in Period 4. Please tell us if this is not right. (fictional)');
    comm_reply($db, $parent[1], $c, $child($a[1]) . ' was in school on Thursday. The message says absent. (fictional)');
    $ago($c, [190, 120]);
    // 3. Lee Rowan explained an absence; the teacher answered.
    $conv[] = $c = comm_start($db, $parent[2], ROLE_PARENT, $a[2], 'absence', $child($a[2]) . ' has a dentist appointment on Friday morning. (fictional)', $teacher);
    comm_reply($db, $teacher, $c, 'Thank you for telling us. I will note it. (fictional)');
    $ago($c, [1500, 1440]);
    // 4. Kai Ellis asked; the teacher answered.
    $conv[] = $c = comm_start($db, $parent[3], ROLE_PARENT, $a[3], 'question', 'What time does the science club finish? (fictional)', $teacher);
    comm_reply($db, $teacher, $c, 'It finishes at 4:15 PM. (fictional)');
    $ago($c, [14400, 14300]);
    // 5. Ari Moss wrote to the principal.
    $conv[] = $c = comm_start($db, $parent[5], ROLE_PARENT, $b[0], 'general', 'Could we talk about the bus stop change next week? (fictional)', $principal);
    $ago($c, [80]);
    $record['conversations'] = $conv;
    $save();
    comm_open($db, $teacher, $conv[2]);
    comm_open($db, $teacher, $conv[3]);

    // Announcements of the principal (families of 9A; all teachers), and the principal named as reviewer.
    foreach ([['families', 'class', $c9a, 'The science fair is on Thursday at 6 PM in the hall. Families are welcome. (fictional)', ''],
        ['teachers', 'school', null, 'Staff meeting moved to Wednesday at 3:30 PM in the library. (fictional)', '']] as [$aud, $scope, $sid, $body, $until]) {
        $pre = comm_announcement_preview($db, $principal, $aud, $scope, $sid, $body);
        $sent = comm_announcement_send($db, $principal, ['audience' => $aud, 'scope' => $scope, 'scope_id' => $sid, 'body' => $body, 'show_until' => $until, 'expected' => $pre['recipients']]);
        $record['announcements'][] = (int) $sent['announcement'];
        $save();
    }
    $record['reviewer'] = comm_reviewer_name($db, $admin, $school, $principal);
    $save();
    comm_worker_run($db);

    // Lessons today: one started 20 minutes ago without marks (Auto-absence), one finished with two absent (Tell families).
    $zone = timetable_zone();
    $lesson = static function (int $class, array $students, DateTimeImmutable $start, string $period) use ($db, $principal, $school, $teacher, $zone, $f, $tag, &$record, $save): int {
        $session = intake_verified_session($db, $principal, ['school_id' => $school, 'teacher_id' => $teacher, 'class_ref' => 'academic-class:' . $class,
            'subject_ref' => 'qa-comm-science', 'lesson_label' => 'Science', 'period_label' => $period, 'timezone' => $zone->getName(),
            'starts_at' => $start->format('Y-m-d\TH:i:s\Z'), 'ends_at' => $start->modify('+45 minutes')->format('Y-m-d\TH:i:s\Z'),
            'calendar_ref' => 'qa-comm-calendar', 'timetable_ref' => 'qa-comm-preview', 'assignment_ref' => 'qa-comm-preview',
            'roster' => array_map(static fn(int $s): array => ['student_id' => $s, 'placement_period_id' => $f['placements'][$s], 'enrollment_ref' => 'qa-comm:' . $tag], $students)]);
        $record['sessions'][] = $session;
        $save();
        return $session;
    };
    $now = new DateTimeImmutable('now', $utc);
    $tctx = ['viewer' => ['userID' => $teacher], 'db' => $db, 'school' => $school, 'timezone' => $zone->getName(), 'today' => $today, 'now' => $now];
    $done = $lesson($c9b, $b, $now->modify('-110 minutes'), 'Period 1');
    $marks = [];
    foreach ($b as $i => $s) {
        $marks[$s] = $i === 0 || $i === 1 ? 'absent' : ($i === 2 ? 'late' : 'present');
    }
    $r = teacher_save_attendance($db, $tctx, $done, 0, $marks);
    teacher_finalize_attendance($db, $tctx, $done, $r['revision']);
    $lesson($c9a, $a, $now->modify('-20 minutes'), 'Period 2');
    echo 'Communications preview loaded (' . count($conv) . " conversations, 2 announcements, 2 lessons today). Sign in as the QA teacher or the QA principal.\n";
    if ($check) {
        $base = $argv[2] ?? 'http://localhost:8091';
        $out = $argv[3] ?? app_root() . '/docs/engineering/evidence/v2-15-communications';
        passthru('node ' . escapeshellarg(app_root() . '/tools/design/cdp_communications.mjs') . ' ' . escapeshellarg($base) . ' ' . escapeshellarg($out), $code);
        $drop(json_decode((string) file_get_contents($state), true, 16, JSON_THROW_ON_ERROR));
        unlink($state);
        echo "Communications preview removed.\n";
        exit($code);
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Preview failed (' . get_class($e) . '): ' . $e->getMessage() . "\nRemoving what was made.\n");
    $drop($record);
    @unlink($state);
    exit(1);
}
