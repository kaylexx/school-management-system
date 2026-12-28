<?php
declare(strict_types=1);

/*
 * V2-15 Communications: the ONE conversation, announcement and notification service for every role
 * (migration 048). Parent (F-07), Student (S-01) and Administrator screens of Codex call the functions
 * marked "contract"; do not add a second message service or queue.
 *
 * Rules
 *   Conversations    between the staff of one school (teacher or principal) and the verified parents of one
 *                    student, "about" that student. A teacher reaches only students of a class they teach
 *                    now; a principal any student placed at the school. Students never write or receive
 *                    messages (DR-20). Writing needs the relationship now; reading needs participation and
 *                    a current link (parent) or a current place at the school (staff).
 *   Reviewers        named per school (by an Administrator with a grant). Being a principal is not enough.
 *                    Each look needs a reason kind and a text, is recorded without content, opens once and
 *                    ends when the page is left or after COMM_REVIEW_MINUTES (DR-03).
 *   Retention        a setting per organization; "not set" keeps everything. A conversation under legal hold
 *                    is never removed (DR-04).
 *   Announcements    to families (portal, and a text when the family chose texts and has a phone), to students
 *                    of a class, a grade or the school (portal only, show-until at most 30 days, never fewer
 *                    than COMM_MIN_STUDENTS students) or to the teachers of the school (portal only) (DR-20).
 *   Absence notices  only after the teacher confirms them on a final lesson (owner, 2026-12-19). Each waits
 *                    30 minutes after the last save or correction; just before sending the worker checks the
 *                    mark is still Absent, the link, the phone and the family's choice (DR-05).
 *   Sending          every text is one notify_outbox row (unique per event, recipient and channel). The CLI
 *                    worker claims due rows atomically and sends through lib/notify.php, which is simulated
 *                    outside production. "delivered" is only set from a signed provider answer (not built).
 * Nothing here prints contact details: phones are read by the worker only and masked by notify.php.
 */

require_once __DIR__ . '/documents.php';
require_once __DIR__ . '/notify.php';
require_once __DIR__ . '/teacher_attendance.php';

const COMM_BODY_MAX = 480;
const COMM_REASON_MAX = 500;
const COMM_TEXT_LENGTH = 160;
const COMM_MIN_STUDENTS = 2;
const COMM_SHOW_DAYS_MAX = 30;
const COMM_ABSENCE_WAIT_MINUTES = 30;
const COMM_REVIEW_MINUTES = 15;
const COMM_CLAIM_STALE_MINUTES = 10;
const COMM_TOPICS = ['question' => 'Question', 'absence' => 'Reason for absence', 'attendance' => 'Attendance', 'grades' => 'Grades',
    'correction' => 'Correction', 'general' => 'General'];
const COMM_REVIEW_REASONS = ['parent_request' => 'Request of a parent', 'staff_concern' => 'Concern of a staff member',
    'safeguarding' => 'Safeguarding', 'legal' => 'Legal request', 'other' => 'Other'];

final class CommInputInvalid extends InvalidArgumentException
{
    public function __construct(public readonly array $fields)
    {
        parent::__construct(implode(' ', $fields));
    }
}

/* ---------------------------------------------------------------- small helpers */

function comm_now(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s.u');
}

function comm_event(PDO $db, ?int $school, ?int $actor, string $action, ?int $conversation = null, ?int $announcement = null, array $detail = []): void
{
    school_query($db, 'INSERT INTO comm_event(school_id,actor_id,action,conversation_id,announcement_id,detail,occurred_at) VALUES (?,?,?,?,?,?,UTC_TIMESTAMP(6))',
        [$school, $actor, $action, $conversation, $announcement, $detail === [] ? null : json_encode($detail, JSON_THROW_ON_ERROR)]);
}

function comm_body(mixed $body, string $field = 'body'): string
{
    $text = is_string($body) ? trim(str_replace("\r\n", "\n", $body)) : '';
    if ($text === '') {
        throw new CommInputInvalid([$field => 'Write a message.']);
    }
    if (mb_strlen($text, 'UTF-8') > COMM_BODY_MAX) {
        throw new CommInputInvalid([$field => 'Keep the message to ' . COMM_BODY_MAX . ' characters.']);
    }
    if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $text) === 1) {
        throw new CommInputInvalid([$field => 'Remove the special characters from the message.']);
    }
    return $text;
}

/** How many text messages a body needs (160 characters each, as the frames count). */
function comm_text_count(string $body): int
{
    return max(1, (int) ceil(mb_strlen($body, 'UTF-8') / COMM_TEXT_LENGTH));
}

function comm_person(PDO $db, int $user): array
{
    $r = school_query($db, 'SELECT userID, firstName, surName, categoryID FROM usertable WHERE userID=?', [$user])->fetch(PDO::FETCH_ASSOC);
    if (!$r) {
        throw new SchoolScopeDenied();
    }
    return ['id' => (int) $r['userID'], 'name' => comm_name($r['firstName'], $r['surName']), 'role' => (int) $r['categoryID']];
}

function comm_name(?string $first, ?string $last): string
{
    $name = trim(trim((string) $first) . ' ' . trim((string) $last));
    return $name !== '' ? $name : 'Name not recorded';
}

function comm_school_name(PDO $db, int $school): string
{
    return (string) (school_query($db, 'SELECT schoolName FROM schooltable WHERE schoolID=?', [$school])->fetchColumn() ?: 'The school');
}

/** The school of a principal now, or SchoolScopeDenied. */
function comm_principal_school(PDO $db, int $principal): int
{
    $p = school_current_period($db, 'principal', $principal);
    if (!$p || !school_query($db, 'SELECT 1 FROM usertable WHERE userID=? AND categoryID=? AND account_disabled=0', [$principal, ROLE_PRINCIPAL])->fetchColumn()) {
        throw new SchoolScopeDenied();
    }
    return (int) $p['school_id'];
}

/** True when the teacher is verified staff of the school today (same rule as the teacher portal). */
function comm_teacher_at(PDO $db, int $teacher, int $school): bool
{
    return (bool) school_query($db, 'SELECT 1 FROM usertable u WHERE u.userID=? AND ' . timetable_teacher_sql(),
        array_merge([$teacher], timetable_teacher_params($school, grade_today())))->fetchColumn();
}

/** Students a teacher teaches now: [student_id => ['name', 'class_id', 'class_name']], by name. */
function comm_teacher_students(PDO $db, int $teacher, int $school): array
{
    $out = [];
    foreach (grade_teacher_classes($db, $teacher, $school) as $pair) {
        foreach (document_class_students($db, $school, (int) $pair['class_id']) as $id => $name) {
            $out[$id] ??= ['name' => $name, 'class_id' => (int) $pair['class_id'], 'class_name' => (string) $pair['class_name']];
        }
    }
    uasort($out, static fn(array $a, array $b): int => strcmp($a['name'], $b['name']));
    return $out;
}

/** Verified parents of one student: [parent_id => name]. */
function comm_student_parents(PDO $db, int $student): array
{
    $ids = document_linked_parents($db, [$student])[$student] ?? [];
    if ($ids === []) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $out = [];
    foreach (school_query($db, "SELECT userID, firstName, surName FROM usertable WHERE userID IN ($marks) ORDER BY surName, firstName", $ids)->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $out[(int) $r['userID']] = comm_name($r['firstName'], $r['surName']);
    }
    return $out;
}

/** The family's choice: ['texts' => bool, 'absence_texts' => bool, 'set' => bool]. Without a choice the dev default applies. */
function comm_family_choice(PDO $db, int $parent): array
{
    $r = school_query($db, 'SELECT texts, absence_texts FROM family_message_choice WHERE parent_id=?', [$parent])->fetch(PDO::FETCH_ASSOC);
    if ($r) {
        return ['texts' => (bool) $r['texts'], 'absence_texts' => (bool) $r['absence_texts'], 'set' => true];
    }
    $default = config('communications.default_texts') === true;
    return ['texts' => $default, 'absence_texts' => $default, 'set' => false];
}

/** Contract (F-07, Codex): a parent sets their own choice. */
function comm_family_choice_set(PDO $db, int $parent, bool $texts, bool $absenceTexts): void
{
    if (!school_query($db, 'SELECT 1 FROM usertable WHERE userID=? AND categoryID=? AND account_disabled=0', [$parent, ROLE_PARENT])->fetchColumn()) {
        throw new SchoolScopeDenied();
    }
    school_query($db, 'INSERT INTO family_message_choice(parent_id,texts,absence_texts,changed_by,changed_at) VALUES (?,?,?,?,UTC_TIMESTAMP(6))
        ON DUPLICATE KEY UPDATE texts=VALUES(texts), absence_texts=VALUES(absence_texts), changed_by=VALUES(changed_by), changed_at=VALUES(changed_at)',
        [$parent, (int) $texts, (int) $absenceTexts, $parent]);
    comm_event($db, null, $parent, 'family_choice', null, null, ['texts' => $texts, 'absence_texts' => $absenceTexts]);
}

/** Parents among $parents with a phone on record: [parent_id => true]. The number never leaves the query. */
function comm_parents_with_phone(PDO $db, array $parents): array
{
    $parents = array_values(array_unique(array_map('intval', $parents)));
    if ($parents === []) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($parents), '?'));
    return array_fill_keys(array_map('intval', school_query($db, "SELECT userID FROM usertable WHERE userID IN ($marks) AND TRIM(COALESCE(phone,''))<>''",
        $parents)->fetchAll(PDO::FETCH_COLUMN)), true);
}

/**
 * How a message to these parents travels now: ['text' => [id => name], 'portal' => [id => name]]. A text needs the
 * family's choice of texts and a phone on record; everyone else reads it in the portal. Numbers are never returned.
 */
function comm_family_reach(PDO $db, array $parents): array
{
    $phones = comm_parents_with_phone($db, array_keys($parents));
    $out = ['text' => [], 'portal' => []];
    foreach ($parents as $id => $name) {
        $out[comm_family_choice($db, (int) $id)['texts'] && isset($phones[(int) $id]) ? 'text' : 'portal'][(int) $id] = $name;
    }
    return $out;
}

/** A stored UTC time for a list: "9:42 AM" today, "Yesterday", else "9 Dec" (local to the school). */
function comm_when(string $utc, string $zone, bool $long = false): string
{
    $tz = new DateTimeZone($zone);
    $at = (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone($tz);
    $today = new DateTimeImmutable('today', $tz);
    $day = $at->setTime(0, 0);
    $time = $at->format('g:i A');
    if ($day == $today) {
        return $long ? 'Today, ' . $time : $time;
    }
    if ($day == $today->modify('-1 day')) {
        return $long ? 'Yesterday, ' . $time : 'Yesterday';
    }
    return $long ? $at->format('j M, g:i A') : $at->format('j M');
}

/* ---------------------------------------------------------------- conversations */

/**
 * Who may write about $student as $user now. Returns ['school', 'staff' => bool]; SchoolScopeDenied otherwise.
 * Staff: a principal of the student's school, or a teacher who teaches the student now. Parent: a verified link.
 */
function comm_relationship(PDO $db, int $user, int $role, int $student): array
{
    $facts = document_student_facts($db, $student);
    if ($facts === null) {
        throw new SchoolScopeDenied();
    }
    $school = (int) $facts['school'];
    $ok = match ($role) {
        ROLE_PRINCIPAL => comm_principal_school($db, $user) === $school,
        ROLE_TEACHER => comm_teacher_at($db, $user, $school) && isset(comm_teacher_students($db, $user, $school)[$student]),
        ROLE_PARENT => isset(comm_student_parents($db, $student)[$user]),
        default => false,
    };
    if (!$ok) {
        throw new SchoolScopeDenied();
    }
    return ['school' => $school, 'staff' => $role !== ROLE_PARENT];
}

/**
 * Contract (T-08, F-07): start a conversation about one student.
 *   staff (teacher, principal): with every verified parent of the student;
 *   parent: with $staff, who must be a teacher of the child now or the principal of the child's school.
 * Returns the conversation id. A text goes to parents who chose texts (when staff write).
 */
function comm_start(PDO $db, int $user, int $role, int $student, string $topic, mixed $body, ?int $staff = null): int
{
    $errors = isset(COMM_TOPICS[$topic]) ? [] : ['topic' => 'Choose a reason.'];
    try {
        $text = comm_body($body);
    } catch (CommInputInvalid $e) {
        $errors += $e->fields;
    }
    if ($errors !== []) {
        throw new CommInputInvalid($errors);
    }
    return school_transaction($db, [$user], static function () use ($db, $user, $role, $student, $topic, $text, $staff): int {
        $rel = comm_relationship($db, $user, $role, $student);
        $parents = comm_student_parents($db, $student);
        if ($rel['staff']) {
            if ($parents === []) {
                throw new SchoolStateConflict('no_family');
            }
            $people = [$user => $role] + array_fill_keys(array_keys($parents), ROLE_PARENT);
        } else {
            $other = $staff !== null ? (int) school_query($db, 'SELECT categoryID FROM usertable WHERE userID=?', [$staff])->fetchColumn() : 0;
            if (!in_array($other, [ROLE_TEACHER, ROLE_PRINCIPAL], true)) {
                throw new SchoolScopeDenied();
            }
            comm_relationship($db, (int) $staff, $other, $student);
            $people = array_fill_keys(array_keys($parents), ROLE_PARENT) + [(int) $staff => $other];
        }
        school_query($db, 'INSERT INTO message_conversation(school_id,student_id,topic,started_by,started_at,last_item_at) VALUES (?,?,?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6))',
            [$rel['school'], $student, $topic, $user]);
        $conversation = (int) $db->lastInsertId();
        foreach ($people as $id => $r) {
            school_query($db, 'INSERT INTO message_participant(conversation_id,user_id,role_id,added_at) VALUES (?,?,?,UTC_TIMESTAMP(6))', [$conversation, $id, $r]);
        }
        comm_event($db, $rel['school'], $user, 'conversation_started', $conversation, null, ['topic' => $topic, 'participants' => count($people)]);
        comm_add_item($db, $conversation, $rel['school'], $user, $rel['staff'], $text);
        return $conversation;
    });
}

/** Write one item, mark it read for its sender and queue texts for parents when staff wrote. */
function comm_add_item(PDO $db, int $conversation, int $school, int $sender, bool $staff, string $text): int
{
    school_query($db, 'INSERT INTO message_item(conversation_id,sender_id,body,sent_at) VALUES (?,?,?,UTC_TIMESTAMP(6))', [$conversation, $sender, $text]);
    $item = (int) $db->lastInsertId();
    school_query($db, 'UPDATE message_conversation SET last_item_at=UTC_TIMESTAMP(6) WHERE conversation_id=?', [$conversation]);
    school_query($db, 'UPDATE message_participant SET last_read_item_id=? WHERE conversation_id=? AND user_id=?', [$item, $conversation, $sender]);
    if ($staff) {
        $parents = array_map('intval', school_query($db, 'SELECT user_id FROM message_participant WHERE conversation_id=? AND role_id=?', [$conversation, ROLE_PARENT])->fetchAll(PDO::FETCH_COLUMN));
        $phones = comm_parents_with_phone($db, $parents);
        foreach ($parents as $p) {
            if (comm_family_choice($db, $p)['texts'] && isset($phones[$p])) {
                comm_enqueue($db, $school, 'message', $item, $p, $sender, comm_now());
            }
        }
    }
    return $item;
}

/** The participant row of $user, with a current right to read; SchoolScopeDenied otherwise. */
function comm_participant(PDO $db, int $user, int $conversation): array
{
    $row = school_query($db, 'SELECT c.conversation_id, c.school_id, c.student_id, c.topic, c.started_at, p.role_id, p.last_read_item_id
        FROM message_conversation c JOIN message_participant p ON p.conversation_id=c.conversation_id AND p.user_id=?
        WHERE c.conversation_id=?', [$user, $conversation])->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new SchoolScopeDenied();
    }
    $role = (int) $row['role_id'];
    $school = (int) $row['school_id'];
    $current = match ($role) {
        ROLE_PARENT => isset(comm_student_parents($db, (int) $row['student_id'])[$user]),
        ROLE_TEACHER => comm_teacher_at($db, $user, $school),
        ROLE_PRINCIPAL => (school_current_period($db, 'principal', $user)['school_id'] ?? null) == $school,
        default => false,
    };
    if (!$current) {
        throw new SchoolScopeDenied();
    }
    return $row;
}

/** Contract (T-08, F-07): reply in a conversation. Needs the relationship now (a closed one answers 'closed'). */
function comm_reply(PDO $db, int $user, int $conversation, mixed $body): int
{
    $text = comm_body($body);
    return school_transaction($db, [$user], static function () use ($db, $user, $conversation, $text): int {
        $row = comm_participant($db, $user, $conversation);
        try {
            $rel = comm_relationship($db, $user, (int) $row['role_id'], (int) $row['student_id']);
        } catch (SchoolScopeDenied) {
            throw new SchoolStateConflict('closed');
        }
        comm_event($db, $rel['school'], $user, 'replied', $conversation);
        return comm_add_item($db, $conversation, $rel['school'], $user, $rel['staff'], $text);
    });
}

/**
 * Contract (T-08, F-07): conversations of $user, newest first. Each: conversation_id, student_id, student_name,
 * topic, topic_label, others (names), last_body, last_at, last_from_me, unread (items from others not read).
 * $tab: 'all' | 'new' (the last item is from someone else) | 'responded' (the last item is mine).
 */
function comm_list(PDO $db, int $user, string $tab = 'all'): array
{
    $rows = school_query($db, "SELECT c.conversation_id, c.school_id, c.student_id, c.topic, c.last_item_at, p.role_id,
            s.firstName AS s_first, s.surName AS s_last,
            (SELECT i.item_id FROM message_item i WHERE i.conversation_id=c.conversation_id ORDER BY i.item_id DESC LIMIT 1) AS last_id,
            (SELECT COUNT(*) FROM message_item i WHERE i.conversation_id=c.conversation_id AND i.sender_id<>p.user_id
                AND i.item_id>COALESCE(p.last_read_item_id,0)) AS unread
        FROM message_participant p JOIN message_conversation c ON c.conversation_id=p.conversation_id
        JOIN usertable s ON s.userID=c.student_id
        WHERE p.user_id=? ORDER BY c.last_item_at DESC, c.conversation_id DESC", [$user])->fetchAll(PDO::FETCH_ASSOC);
    $out = [];
    foreach ($rows as $r) {
        try {
            comm_participant($db, $user, (int) $r['conversation_id']);
        } catch (SchoolScopeDenied) {
            continue;
        }
        $last = school_query($db, 'SELECT sender_id, body, sent_at FROM message_item WHERE item_id=?', [(int) $r['last_id']])->fetch(PDO::FETCH_ASSOC);
        $fromMe = (int) $last['sender_id'] === $user;
        if (($tab === 'new' && $fromMe) || ($tab === 'responded' && !$fromMe)) {
            continue;
        }
        $others = school_query($db, 'SELECT u.userID, u.firstName, u.surName, p.role_id FROM message_participant p JOIN usertable u ON u.userID=p.user_id
            WHERE p.conversation_id=? AND p.user_id<>? ORDER BY p.role_id, u.surName', [(int) $r['conversation_id'], $user])->fetchAll(PDO::FETCH_ASSOC);
        $out[] = ['conversation_id' => (int) $r['conversation_id'], 'student_id' => (int) $r['student_id'], 'student_name' => comm_name($r['s_first'], $r['s_last']),
            'topic' => $r['topic'], 'topic_label' => COMM_TOPICS[$r['topic']] ?? 'General',
            'others' => array_map(static fn(array $o): string => comm_name($o['firstName'], $o['surName']), $others),
            'last_body' => $last['body'], 'last_at' => $last['sent_at'], 'last_from_me' => $fromMe, 'unread' => (int) $r['unread']];
    }
    return $out;
}

/** Contract: number of conversations with unread items for $user (for the menu indicator). */
function comm_unread_count(PDO $db, int $user): int
{
    return count(array_filter(comm_list($db, $user), static fn(array $c): bool => $c['unread'] > 0));
}

/**
 * Contract (T-08, F-07): open a conversation as a participant and mark it read (unless $markRead is false). Returns the summary (as in
 * comm_list), 'items' (item_id, sender_id, sender_name, body, sent_at, mine), 'can_reply' and 'class_name'.
 */
function comm_open(PDO $db, int $user, int $conversation, bool $markRead = true): array
{
    return school_transaction($db, [$user], static function () use ($db, $user, $conversation, $markRead): array {
        $row = comm_participant($db, $user, $conversation);
        $items = comm_items($db, $conversation, $user);
        if ($items !== [] && $markRead) {
            school_query($db, 'UPDATE message_participant SET last_read_item_id=? WHERE conversation_id=? AND user_id=?', [end($items)['item_id'], $conversation, $user]);
        }
        try {
            comm_relationship($db, $user, (int) $row['role_id'], (int) $row['student_id']);
            $canReply = true;
        } catch (SchoolScopeDenied) {
            $canReply = false;
        }
        $summary = array_values(array_filter(comm_list($db, $user), static fn(array $c): bool => $c['conversation_id'] === $conversation))[0] ?? null;
        $facts = document_student_facts($db, (int) $row['student_id']);
        $class = $facts !== null && $facts['classes'] !== [] ? school_query($db, 'SELECT class_name FROM academic_class WHERE class_id=?', [$facts['classes'][0]])->fetchColumn() : null;
        return ($summary ?? []) + ['items' => $items, 'can_reply' => $canReply, 'class_name' => $class ? (string) $class : null,
            'family' => comm_conversation_people($db, $conversation, ROLE_PARENT)];
    });
}

function comm_items(PDO $db, int $conversation, ?int $viewer): array
{
    return array_map(static fn(array $i): array => ['item_id' => (int) $i['item_id'], 'sender_id' => (int) $i['sender_id'],
        'sender_name' => comm_name($i['firstName'], $i['surName']), 'sender_role' => (int) $i['categoryID'], 'body' => $i['body'], 'sent_at' => $i['sent_at'],
        'mine' => $viewer !== null && (int) $i['sender_id'] === $viewer],
        school_query($db, 'SELECT i.item_id, i.sender_id, i.body, i.sent_at, u.firstName, u.surName, u.categoryID FROM message_item i
            JOIN usertable u ON u.userID=i.sender_id WHERE i.conversation_id=? ORDER BY i.item_id', [$conversation])->fetchAll(PDO::FETCH_ASSOC));
}

/** Names of the participants of a conversation with one role: [user_id => name]. */
function comm_conversation_people(PDO $db, int $conversation, int $role): array
{
    $out = [];
    foreach (school_query($db, 'SELECT u.userID, u.firstName, u.surName FROM message_participant p JOIN usertable u ON u.userID=p.user_id
        WHERE p.conversation_id=? AND p.role_id=? ORDER BY u.surName, u.firstName', [$conversation, $role])->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $out[(int) $r['userID']] = comm_name($r['firstName'], $r['surName']);
    }
    return $out;
}

/* ---------------------------------------------------------------- reviewers (DR-03) */

/** Contract (Administrator, Codex): name a reviewer of conversations at a school. Needs a grant at the school. */
function comm_reviewer_name(PDO $db, int $admin, int $school, int $user): int
{
    return school_transaction($db, [$admin, $user], static function () use ($db, $admin, $school, $user): int {
        if (!school_query($db, 'SELECT 1 FROM active_verified_school_grant WHERE administrator_id=? AND school_id=?', [$admin, $school])->fetchColumn()
            || !school_query($db, 'SELECT 1 FROM usertable WHERE userID=? AND categoryID IN (1,2) AND account_disabled=0', [$user])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
        if (comm_is_reviewer($db, $user, $school)) {
            throw new SchoolStateConflict('already');
        }
        school_query($db, 'INSERT INTO message_reviewer(school_id,user_id,named_by,named_at) VALUES (?,?,?,UTC_TIMESTAMP(6))', [$school, $user, $admin]);
        $id = (int) $db->lastInsertId();
        comm_event($db, $school, $admin, 'reviewer_named', null, null, ['user' => $user]);
        return $id;
    });
}

/** Contract (Administrator, Codex): end a reviewer's naming. */
function comm_reviewer_revoke(PDO $db, int $admin, int $school, int $user): void
{
    school_transaction($db, [$admin, $user], static function () use ($db, $admin, $school, $user): void {
        if (!school_query($db, 'SELECT 1 FROM active_verified_school_grant WHERE administrator_id=? AND school_id=?', [$admin, $school])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
        if (school_query($db, 'UPDATE message_reviewer SET revoked_by=?, revoked_at=UTC_TIMESTAMP(6) WHERE school_id=? AND user_id=? AND revoked_at IS NULL',
            [$admin, $school, $user])->rowCount() === 0) {
            throw new SchoolStateConflict('not_named');
        }
        comm_event($db, $school, $admin, 'reviewer_revoked', null, null, ['user' => $user]);
    });
}

function comm_is_reviewer(PDO $db, int $user, int $school): bool
{
    return (bool) school_query($db, 'SELECT 1 FROM message_reviewer r JOIN usertable u ON u.userID=r.user_id AND u.account_disabled=0
        WHERE r.school_id=? AND r.user_id=? AND r.revoked_at IS NULL', [$school, $user])->fetchColumn();
}

/** Conversations of the school whose participant names match $person (no content): for the reviewer's search. */
function comm_review_search(PDO $db, int $reviewer, int $school, string $person): array
{
    if (!comm_is_reviewer($db, $reviewer, $school)) {
        throw new SchoolScopeDenied();
    }
    $needle = '%' . str_replace(['%', '_'], ['\%', '\_'], trim($person)) . '%';
    if (mb_strlen(trim($person), 'UTF-8') < 2) {
        return [];
    }
    $rows = school_query($db, "SELECT DISTINCT c.conversation_id, c.student_id, c.topic, c.started_at, s.firstName AS s_first, s.surName AS s_last
        FROM message_conversation c JOIN message_participant p ON p.conversation_id=c.conversation_id JOIN usertable u ON u.userID=p.user_id
        JOIN usertable s ON s.userID=c.student_id
        WHERE c.school_id=? AND CONCAT(u.firstName,' ',u.surName) LIKE ? ORDER BY c.started_at DESC LIMIT 20", [$school, $needle])->fetchAll(PDO::FETCH_ASSOC);
    return array_map(static fn(array $r): array => ['conversation_id' => (int) $r['conversation_id'], 'student_name' => comm_name($r['s_first'], $r['s_last']),
        'topic_label' => COMM_TOPICS[$r['topic']] ?? 'General', 'started_at' => $r['started_at'],
        'people' => array_values(comm_conversation_people($db, (int) $r['conversation_id'], ROLE_PARENT) + comm_conversation_people($db, (int) $r['conversation_id'], ROLE_TEACHER)
            + comm_conversation_people($db, (int) $r['conversation_id'], ROLE_PRINCIPAL))], $rows);
}

/** Record a reviewer's look with its reason; returns the access id to open once (DR-03). */
function comm_review_request(PDO $db, int $reviewer, int $school, int $conversation, mixed $kind, mixed $reason): int
{
    $errors = [];
    if (!is_string($kind) || !isset(COMM_REVIEW_REASONS[$kind])) {
        $errors['reason_kind'] = 'Choose a kind of reason.';
    }
    $text = is_string($reason) ? trim($reason) : '';
    if ($text === '') {
        $errors['reason'] = 'Write the reason.';
    } elseif (mb_strlen($text, 'UTF-8') > COMM_REASON_MAX) {
        $errors['reason'] = 'Keep the reason to ' . COMM_REASON_MAX . ' characters.';
    }
    if ($errors !== []) {
        throw new CommInputInvalid($errors);
    }
    return school_transaction($db, [$reviewer], static function () use ($db, $reviewer, $school, $conversation, $kind, $text): int {
        if (!comm_is_reviewer($db, $reviewer, $school)
            || !school_query($db, 'SELECT 1 FROM message_conversation WHERE conversation_id=? AND school_id=?', [$conversation, $school])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
        school_query($db, 'INSERT INTO message_review_access(reviewer_user_id,school_id,conversation_id,reason_kind,reason,opened_at,expires_at)
            VALUES (?,?,?,?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6) + INTERVAL ' . COMM_REVIEW_MINUTES . ' MINUTE)', [$reviewer, $school, $conversation, $kind, $text]);
        $id = (int) $db->lastInsertId();
        comm_event($db, $school, $reviewer, 'review_opened', $conversation, null, ['access' => $id, 'reason_kind' => $kind]);
        return $id;
    });
}

/**
 * Open a recorded look once. Returns the access, the items (read only) and the earlier looks. A second
 * opening, another person, an expired look or a reviewer whose naming ended answers SchoolScopeDenied.
 */
function comm_review_view(PDO $db, int $reviewer, int $school, int $access): array
{
    return school_transaction($db, [$reviewer], static function () use ($db, $reviewer, $school, $access): array {
        $a = school_query($db, 'SELECT * FROM message_review_access WHERE access_id=? AND reviewer_user_id=? AND school_id=? FOR UPDATE', [$access, $reviewer, $school])->fetch(PDO::FETCH_ASSOC);
        if (!$a || $a['viewed_at'] !== null || $a['conversation_id'] === null || !comm_is_reviewer($db, $reviewer, $school)
            || !school_query($db, 'SELECT 1 FROM message_review_access WHERE access_id=? AND expires_at>UTC_TIMESTAMP(6)', [$access])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
        school_query($db, 'UPDATE message_review_access SET viewed_at=UTC_TIMESTAMP(6) WHERE access_id=?', [$access]);
        $conversation = (int) $a['conversation_id'];
        $c = school_query($db, 'SELECT c.topic, c.student_id, s.firstName, s.surName FROM message_conversation c JOIN usertable s ON s.userID=c.student_id WHERE c.conversation_id=?',
            [$conversation])->fetch(PDO::FETCH_ASSOC);
        $earlier = school_query($db, 'SELECT a.access_id, a.reason_kind, a.opened_at, u.firstName, u.surName FROM message_review_access a JOIN usertable u ON u.userID=a.reviewer_user_id
            WHERE a.conversation_id=? AND a.access_id<>? ORDER BY a.access_id DESC', [$conversation, $access])->fetchAll(PDO::FETCH_ASSOC);
        $people = comm_conversation_people($db, $conversation, ROLE_PARENT) + comm_conversation_people($db, $conversation, ROLE_TEACHER) + comm_conversation_people($db, $conversation, ROLE_PRINCIPAL);
        return ['access' => $a, 'conversation_id' => $conversation, 'student_name' => comm_name($c['firstName'], $c['surName']),
            'topic_label' => COMM_TOPICS[$c['topic']] ?? 'General', 'people' => array_values($people), 'items' => comm_items($db, $conversation, null),
            'earlier' => array_map(static fn(array $e): array => ['who' => comm_name($e['firstName'], $e['surName']),
                'reason_label' => COMM_REVIEW_REASONS[$e['reason_kind']] ?? 'Other', 'opened_at' => $e['opened_at']], $earlier)];
    });
}

/* ---------------------------------------------------------------- retention and legal hold (DR-04) */

function comm_on_hold(PDO $db, int $conversation): bool
{
    return (bool) school_query($db, 'SELECT 1 FROM message_hold WHERE conversation_id=? AND released_at IS NULL', [$conversation])->fetchColumn();
}

/** Contract (Administrator, Codex): place a legal hold on a conversation of a granted school. */
function comm_hold_place(PDO $db, int $admin, int $conversation, mixed $reason): int
{
    $text = is_string($reason) ? trim($reason) : '';
    if ($text === '' || mb_strlen($text, 'UTF-8') > COMM_REASON_MAX) {
        throw new CommInputInvalid(['reason' => 'Write the reason for the hold.']);
    }
    return school_transaction($db, [$admin], static function () use ($db, $admin, $conversation, $text): int {
        $school = school_query($db, 'SELECT school_id FROM message_conversation WHERE conversation_id=?', [$conversation])->fetchColumn();
        if ($school === false || !school_query($db, 'SELECT 1 FROM active_verified_school_grant WHERE administrator_id=? AND school_id=?', [$admin, (int) $school])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
        if (comm_on_hold($db, $conversation)) {
            throw new SchoolStateConflict('already');
        }
        school_query($db, 'INSERT INTO message_hold(conversation_id,placed_by,reason,placed_at) VALUES (?,?,?,UTC_TIMESTAMP(6))', [$conversation, $admin, $text]);
        $id = (int) $db->lastInsertId();
        comm_event($db, (int) $school, $admin, 'hold_placed', $conversation);
        return $id;
    });
}

/** Contract (Administrator, Codex): release a legal hold. */
function comm_hold_release(PDO $db, int $admin, int $conversation): void
{
    school_transaction($db, [$admin], static function () use ($db, $admin, $conversation): void {
        $school = school_query($db, 'SELECT school_id FROM message_conversation WHERE conversation_id=?', [$conversation])->fetchColumn();
        if ($school === false || !school_query($db, 'SELECT 1 FROM active_verified_school_grant WHERE administrator_id=? AND school_id=?', [$admin, (int) $school])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
        if (school_query($db, 'UPDATE message_hold SET released_by=?, released_at=UTC_TIMESTAMP(6) WHERE conversation_id=? AND released_at IS NULL', [$admin, $conversation])->rowCount() === 0) {
            throw new SchoolStateConflict('not_held');
        }
        comm_event($db, (int) $school, $admin, 'hold_released', $conversation);
    });
}

/** Days conversations are kept for an organization, or null when not set yet. */
function comm_retention_days(PDO $db, int $org): ?int
{
    $v = school_query($db, 'SELECT keep_days FROM message_retention WHERE organization_id=?', [$org])->fetchColumn();
    return $v === false || $v === null ? null : (int) $v;
}

/** Contract (Administrator, Codex): set or clear the retention period (at least 30 days) with a district grant. */
function comm_retention_set(PDO $db, int $admin, int $org, ?int $days): void
{
    if ($days !== null && $days < 30) {
        throw new CommInputInvalid(['keep_days' => 'Keep conversations for at least 30 days.']);
    }
    school_transaction($db, [$admin], static function () use ($db, $admin, $org, $days): void {
        if (!academic_district_granted($db, $admin, $org)) {
            throw new SchoolScopeDenied();
        }
        school_query($db, 'INSERT INTO message_retention(organization_id,keep_days,changed_by,changed_at) VALUES (?,?,?,UTC_TIMESTAMP(6))
            ON DUPLICATE KEY UPDATE keep_days=VALUES(keep_days), changed_by=VALUES(changed_by), changed_at=VALUES(changed_at)', [$org, $days, $admin]);
        comm_event($db, null, $admin, 'retention_set', null, null, ['organization' => $org, 'keep_days' => $days]);
    });
}

/**
 * Remove conversations of the organization whose last item is older than the retention period, except those
 * under hold. Does nothing while the period is not set. Returns the number removed. (CLI; not scheduled.)
 */
function comm_purge(PDO $db, int $org): int
{
    $days = comm_retention_days($db, $org);
    if ($days === null) {
        return 0;
    }
    $ids = array_map('intval', school_query($db, 'SELECT c.conversation_id FROM message_conversation c JOIN organization_school_scope s ON s.current_school_id=c.school_id AND s.organization_id=?
        WHERE c.last_item_at < UTC_TIMESTAMP(6) - INTERVAL ? DAY AND NOT EXISTS(SELECT 1 FROM message_hold h WHERE h.conversation_id=c.conversation_id AND h.released_at IS NULL)',
        [$org, $days])->fetchAll(PDO::FETCH_COLUMN));
    foreach ($ids as $id) {
        $items = array_map('intval', school_query($db, 'SELECT item_id FROM message_item WHERE conversation_id=?', [$id])->fetchAll(PDO::FETCH_COLUMN));
        if ($items !== []) {
            school_query($db, "UPDATE notify_outbox SET state='cancelled', outcome='removed', finished_at=UTC_TIMESTAMP(6) WHERE event_kind='message' AND state='waiting' AND event_id IN ("
                . implode(',', $items) . ')', []);
        }
        school_query($db, 'DELETE FROM message_hold WHERE conversation_id=? AND released_at IS NOT NULL', [$id]);
        school_query($db, 'DELETE FROM message_conversation WHERE conversation_id=?', [$id]);
        comm_event($db, null, null, 'conversation_removed', null, null, ['conversation' => $id, 'keep_days' => $days]);
    }
    return count($ids);
}

/* ---------------------------------------------------------------- announcements (P-05, S-01, DR-20) */

/** Recipients of an announcement: [user_id => true]. Students never fewer than COMM_MIN_STUDENTS. */
function comm_audience(PDO $db, int $school, string $audience, string $scope, ?int $scopeId): array
{
    if (!in_array($audience, ['families', 'students', 'teachers'], true) || !in_array($scope, ['school', 'grade', 'class'], true)
        || ($scope === 'school') !== ($scopeId === null) || ($audience === 'teachers' && $scope !== 'school')) {
        throw new CommInputInvalid(['to' => 'Choose who receives it.']);
    }
    if ($audience === 'teachers') {
        return array_fill_keys(array_map('intval', school_query($db, 'SELECT u.userID FROM usertable u WHERE ' . timetable_teacher_sql(),
            timetable_teacher_params($school, grade_today()))->fetchAll(PDO::FETCH_COLUMN)), true);
    }
    $students = match ($scope) {
        'school' => document_school_student_ids($db, $school),
        'class' => isset(document_school_classes($db, $school)[$scopeId]) ? array_keys(document_class_students($db, $school, (int) $scopeId)) : null,
        'grade' => isset(document_school_grades($db, $school)[$scopeId]) ? comm_grade_students($db, $school, (int) $scopeId) : null,
    };
    if ($students === null) {
        throw new SchoolScopeDenied();
    }
    if ($audience === 'students') {
        return array_fill_keys(array_map('intval', $students), true);
    }
    $parents = [];
    foreach ($students === [] ? [] : document_linked_parents($db, $students) as $list) {
        foreach ($list as $p) {
            $parents[(int) $p] = true;
        }
    }
    return $parents;
}

function comm_grade_students(PDO $db, int $school, int $grade): array
{
    $ids = [];
    foreach (school_query($db, "SELECT c.class_id FROM academic_class c JOIN academic_year y ON y.year_id=c.year_id AND y.status='current'
        WHERE c.school_id=? AND c.grade_id=? AND c.archived_at IS NULL", [$school, $grade])->fetchAll(PDO::FETCH_COLUMN) as $class) {
        $ids = array_merge($ids, array_keys(document_class_students($db, $school, (int) $class)));
    }
    return array_values(array_unique(array_map('intval', $ids)));
}

/**
 * What a principal would send: ['recipients', 'texts' (families who get a text), 'no_phone', 'portal_only',
 * 'label', 'text_count']. For the review step and the "Families you can reach" card.
 */
function comm_announcement_preview(PDO $db, int $principal, string $audience, string $scope, ?int $scopeId, string $body = ''): array
{
    $school = comm_principal_school($db, $principal);
    $people = array_keys(comm_audience($db, $school, $audience, $scope, $scopeId));
    $texts = $noPhone = 0;
    if ($audience === 'families') {
        $phones = comm_parents_with_phone($db, $people);
        foreach ($people as $p) {
            if (!isset($phones[$p])) {
                $noPhone++;
            } elseif (comm_family_choice($db, $p)['texts']) {
                $texts++;
            }
        }
    }
    return ['recipients' => count($people), 'texts' => $texts, 'no_phone' => $noPhone, 'portal_only' => count($people) - $texts,
        'label' => comm_scope_label($db, $school, $audience, $scope, $scopeId), 'text_count' => $body !== '' ? comm_text_count($body) : 1];
}

function comm_scope_label(PDO $db, int $school, string $audience, string $scope, ?int $scopeId): string
{
    $who = ['families' => 'Families', 'students' => 'Students', 'teachers' => 'Teachers'][$audience];
    return match ($scope) {
        'school' => $audience === 'teachers' ? 'Teachers of the school' : 'All ' . strtolower($who),
        'class' => $who . ' of ' . (document_school_classes($db, $school)[$scopeId] ?? 'a class'),
        'grade' => $who . ' of ' . (document_school_grades($db, $school)[$scopeId] ?? 'a grade'),
    };
}

/** A short title from the first sentence of the text (the frames show no title field). */
function comm_title(string $body): string
{
    $first = preg_split('/(?<=[.!?])\s/u', $body, 2)[0] ?? $body;
    $first = rtrim(trim($first), '.');
    return mb_strlen($first, 'UTF-8') > 60 ? rtrim(mb_substr($first, 0, 57, 'UTF-8')) . '…' : $first;
}

/**
 * Contract (P-05): send an announcement. $input: audience, scope, scope_id, body, show_until (MM/DD/YYYY,
 * students only), expected (the number shown in the review step; a different number answers 'count').
 * Returns ['announcement', 'recipients', 'texts'].
 */
function comm_announcement_send(PDO $db, int $principal, array $input): array
{
    $audience = (string) ($input['audience'] ?? '');
    $scope = (string) ($input['scope'] ?? '');
    $scopeId = $scope === 'school' ? null : auth_positive_id($input['scope_id'] ?? null);
    $errors = [];
    try {
        $body = comm_body($input['body'] ?? null);
    } catch (CommInputInvalid $e) {
        $errors += $e->fields;
        $body = '';
    }
    $until = null;
    if ($audience === 'students') {
        $until = comm_show_until($input['show_until'] ?? null, $errors);
    }
    if ($scope !== 'school' && $scopeId === null) {
        $errors['to'] = 'Choose the class or grade.';
    }
    if ($errors !== []) {
        throw new CommInputInvalid($errors);
    }
    return school_transaction($db, [$principal], static function () use ($db, $principal, $audience, $scope, $scopeId, $body, $until, $input): array {
        $school = comm_principal_school($db, $principal);
        $people = array_keys(comm_audience($db, $school, $audience, $scope, $scopeId));
        if ($people === []) {
            throw new SchoolStateConflict('nobody');
        }
        if ($audience === 'students' && count($people) < COMM_MIN_STUDENTS) {
            throw new SchoolStateConflict('one_student');
        }
        if ((int) ($input['expected'] ?? -1) !== count($people)) {
            throw new SchoolStateConflict('count');
        }
        school_query($db, 'INSERT INTO announcement(school_id,audience,scope,scope_id,scope_label,title,body,show_until,recipients,sent_by,sent_at)
            VALUES (?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP(6))', [$school, $audience, $scope, $scopeId, comm_scope_label($db, $school, $audience, $scope, $scopeId),
            comm_title($body), $body, $until, count($people), $principal]);
        $id = (int) $db->lastInsertId();
        $texts = 0;
        $phones = $audience === 'families' ? comm_parents_with_phone($db, $people) : [];
        foreach ($people as $p) {
            school_query($db, 'INSERT INTO announcement_recipient(announcement_id,user_id) VALUES (?,?)', [$id, $p]);
            if ($audience === 'families' && isset($phones[$p]) && comm_family_choice($db, $p)['texts']) {
                comm_enqueue($db, $school, 'announcement', $id, $p, $principal, comm_now());
                $texts++;
            }
        }
        comm_event($db, $school, $principal, 'announcement_sent', null, $id, ['audience' => $audience, 'scope' => $scope, 'recipients' => count($people), 'texts' => $texts]);
        return ['announcement' => $id, 'recipients' => count($people), 'texts' => $texts];
    });
}

/** MM/DD/YYYY to Y-m-d, from tomorrow to at most COMM_SHOW_DAYS_MAX days ahead; adds an error otherwise. */
function comm_show_until(mixed $raw, array &$errors): ?string
{
    $d = is_string($raw) ? DateTimeImmutable::createFromFormat('!m/d/Y', trim($raw), timetable_zone()) : false;
    if (!$d || $d->format('m/d/Y') !== trim((string) $raw)) {
        $errors['show_until'] = 'Enter the date as MM/DD/YYYY.';
        return null;
    }
    $today = new DateTimeImmutable(grade_today(), timetable_zone());
    if ($d < $today || $d > $today->modify('+' . COMM_SHOW_DAYS_MAX . ' days')) {
        $errors['show_until'] = 'Choose a date from today to ' . $today->modify('+' . COMM_SHOW_DAYS_MAX . ' days')->format('m/d/Y') . '. At most 30 days.';
        return null;
    }
    return $d->format('Y-m-d');
}

/** Contract (P-05): withdraw an announcement with a reason; waiting texts are cancelled; readers lose it. */
function comm_announcement_withdraw(PDO $db, int $principal, int $announcement, mixed $reason): void
{
    $text = is_string($reason) ? trim($reason) : '';
    if ($text === '' || mb_strlen($text, 'UTF-8') > COMM_REASON_MAX) {
        throw new CommInputInvalid(['reason' => 'Write the reason.']);
    }
    school_transaction($db, [$principal], static function () use ($db, $principal, $announcement, $text): void {
        $school = comm_principal_school($db, $principal);
        if (school_query($db, 'UPDATE announcement SET withdrawn_by=?, withdrawn_at=UTC_TIMESTAMP(6), withdraw_reason=? WHERE announcement_id=? AND school_id=? AND withdrawn_at IS NULL',
            [$principal, $text, $announcement, $school])->rowCount() === 0) {
            throw new SchoolStateConflict('decided');
        }
        school_query($db, "UPDATE notify_outbox SET state='cancelled', outcome='withdrawn', finished_at=UTC_TIMESTAMP(6) WHERE event_kind='announcement' AND event_id=? AND state='waiting'", [$announcement]);
        comm_event($db, $school, $principal, 'announcement_withdrawn', null, $announcement);
    });
}

/** Contract (P-05): announcements of the principal's school, newest first, with the text result counts. */
function comm_announcements_sent(PDO $db, int $principal, int $limit = 20): array
{
    $school = comm_principal_school($db, $principal);
    $rows = school_query($db, 'SELECT a.*, u.firstName, u.surName FROM announcement a JOIN usertable u ON u.userID=a.sent_by WHERE a.school_id=? ORDER BY a.announcement_id DESC LIMIT ' . (int) $limit,
        [$school])->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) {
        $r['results'] = comm_outbox_counts($db, 'announcement', (int) $r['announcement_id']);
        $r['sender'] = comm_name($r['firstName'], $r['surName']);
        $r['read'] = (int) school_query($db, 'SELECT COUNT(*) FROM announcement_recipient WHERE announcement_id=? AND read_at IS NOT NULL', [(int) $r['announcement_id']])->fetchColumn();
    }
    return $rows;
}

/** One announcement of the principal's school with each text result (recipient names, no contact details). */
function comm_announcement_detail(PDO $db, int $principal, int $announcement): array
{
    $school = comm_principal_school($db, $principal);
    $a = school_query($db, 'SELECT a.*, u.firstName, u.surName FROM announcement a JOIN usertable u ON u.userID=a.sent_by WHERE a.announcement_id=? AND a.school_id=?',
        [$announcement, $school])->fetch(PDO::FETCH_ASSOC);
    if (!$a) {
        throw new SchoolScopeDenied();
    }
    $a['sender'] = comm_name($a['firstName'], $a['surName']);
    $a['results'] = comm_outbox_counts($db, 'announcement', $announcement);
    $a['rows'] = array_map(static fn(array $r): array => ['name' => comm_name($r['firstName'], $r['surName'])] + comm_delivery_label($r['state'], $r['outcome']),
        school_query($db, "SELECT o.state, o.outcome, u.firstName, u.surName FROM notify_outbox o JOIN usertable u ON u.userID=o.recipient_id
            WHERE o.event_kind='announcement' AND o.event_id=? ORDER BY u.surName, u.firstName", [$announcement])->fetchAll(PDO::FETCH_ASSOC));
    return $a;
}

/**
 * Contract (S-01 students, F-07 parents, T-08 teachers): announcements $user may read now, newest first;
 * students only until show_until. Each: announcement_id, title, body, sent_at (UTC), scope_label, school_name, sender
 * (the name of the staff member who sent it), unread.
 */
function comm_announcements_for(PDO $db, int $user): array
{
    $role = (int) school_query($db, 'SELECT categoryID FROM usertable WHERE userID=?', [$user])->fetchColumn();
    $rows = school_query($db, 'SELECT a.announcement_id, a.school_id, a.title, a.body, a.sent_at, a.scope_label, a.audience, a.show_until, r.read_at, s.schoolName, u.firstName, u.surName
        FROM announcement_recipient r JOIN announcement a ON a.announcement_id=r.announcement_id JOIN schooltable s ON s.schoolID=a.school_id
        JOIN usertable u ON u.userID=a.sent_by
        WHERE r.user_id=? AND a.withdrawn_at IS NULL AND (a.show_until IS NULL OR a.show_until>=?) ORDER BY a.announcement_id DESC', [$user, grade_today()])->fetchAll(PDO::FETCH_ASSOC);
    $out = [];
    foreach ($rows as $r) {
        $school = (int) $r['school_id'];
        $still = match ($role) {
            ROLE_STUDENT => (document_student_facts($db, $user)['school'] ?? null) === $school,
            ROLE_PARENT => school_parent_children($db, $user, null, $school) !== [],
            ROLE_TEACHER => comm_teacher_at($db, $user, $school),
            default => false,
        };
        if ($still) {
            $out[] = ['announcement_id' => (int) $r['announcement_id'], 'title' => $r['title'], 'body' => $r['body'], 'sent_at' => $r['sent_at'],
                'scope_label' => $r['scope_label'], 'show_until' => $r['show_until'], 'school_name' => $r['schoolName'], 'sender' => comm_name($r['firstName'], $r['surName']), 'unread' => $r['read_at'] === null];
        }
    }
    return $out;
}

/** Contract: mark one announcement read for its recipient. */
function comm_announcement_read(PDO $db, int $user, int $announcement): void
{
    school_query($db, 'UPDATE announcement_recipient SET read_at=UTC_TIMESTAMP(6) WHERE announcement_id=? AND user_id=? AND read_at IS NULL', [$announcement, $user]);
}

/* ---------------------------------------------------------------- absence notices (T-02, DR-05) */

/**
 * Absent students of a final lesson of this teacher, for "Tell families": [student_id => name, families
 * (verified parents), with_phone, texts (would get a text now), notice (confirmed notice or null), results].
 */
function comm_absence_candidates(PDO $db, array $context, int $session): array
{
    $teacher = (int) $context['viewer']['userID'];
    return school_transaction($db, [$teacher], static function () use ($db, $context, $teacher, $session): array {
        teacher_lesson_facts($db, $context, $session);
        $lesson = verified_attendance_session($db, $session, $teacher, ROLE_TEACHER);
        if ($lesson['state'] === 'draft' || $lesson['revision'] === 0) {
            return [];
        }
        $out = [];
        foreach ($lesson['roster'] as $r) {
            if ($r['mark'] !== 'absent') {
                continue;
            }
            $id = (int) $r['student_id'];
            $parents = array_keys(comm_student_parents($db, $id));
            $phones = comm_parents_with_phone($db, $parents);
            $texts = count(array_filter($parents, static fn(int $p): bool => isset($phones[$p]) && comm_family_choice($db, $p)['absence_texts']));
            $notice = school_query($db, 'SELECT notice_id, confirmed_at FROM absence_notice WHERE session_id=? AND student_id=?', [$session, $id])->fetch(PDO::FETCH_ASSOC) ?: null;
            $out[$id] = ['name' => comm_name($r['first_name'], $r['last_name']), 'families' => count($parents), 'with_phone' => count($phones), 'texts' => $texts,
                'notice' => $notice, 'results' => $notice ? comm_outbox_counts($db, 'absence', (int) $notice['notice_id']) : null];
        }
        return $out;
    });
}

/**
 * The teacher confirms "Tell families" for chosen absent students of a final lesson. Each text waits until
 * 30 minutes after the last save or correction of the lesson. Returns the number of texts queued.
 * Refuses a draft lesson ('not_final'), a student who is not Absent ('not_absent') or one already told ('already').
 */
function comm_absence_confirm(PDO $db, array $context, int $session, array $students): int
{
    $teacher = (int) $context['viewer']['userID'];
    $students = array_values(array_unique(array_filter(array_map('intval', $students))));
    if ($students === []) {
        throw new CommInputInvalid(['students' => 'Choose at least one student.']);
    }
    return school_transaction($db, [$teacher], static function () use ($db, $context, $teacher, $session, $students): int {
        $facts = teacher_lesson_facts($db, $context, $session);
        $lesson = verified_attendance_session($db, $session, $teacher, ROLE_TEACHER);
        if ($lesson['state'] === 'draft' || $lesson['revision'] === 0) {
            throw new SchoolStateConflict('not_final');
        }
        $marks = array_column($lesson['roster'], 'mark', 'student_id');
        $after = comm_absence_due($db, $session);
        $queued = 0;
        foreach ($students as $s) {
            if (($marks[$s] ?? null) !== 'absent') {
                throw new SchoolStateConflict('not_absent');
            }
            if (school_query($db, 'SELECT 1 FROM absence_notice WHERE session_id=? AND student_id=?', [$session, $s])->fetchColumn()) {
                throw new SchoolStateConflict('already');
            }
            school_query($db, 'INSERT INTO absence_notice(session_id,student_id,confirmed_by,confirmed_at) VALUES (?,?,?,UTC_TIMESTAMP(6))', [$session, $s, $teacher]);
            $notice = (int) $db->lastInsertId();
            $parents = array_keys(comm_student_parents($db, $s));
            $phones = comm_parents_with_phone($db, $parents);
            foreach ($parents as $p) {
                if (isset($phones[$p]) && comm_family_choice($db, $p)['absence_texts']) {
                    comm_enqueue($db, (int) $context['school'], 'absence', $notice, $p, $teacher, $after);
                    $queued++;
                }
            }
            comm_event($db, (int) $context['school'], $teacher, 'absence_confirmed', null, null, ['session' => $session, 'student' => $s]);
        }
        return $queued;
    });
}

/** When an absence text of a lesson may go: 30 minutes after its last save or correction (UTC). */
function comm_absence_due(PDO $db, int $session): string
{
    $last = (string) school_query($db, 'SELECT MAX(changed_at) FROM attendance_session_revision WHERE session_id=?', [$session])->fetchColumn();
    return (new DateTimeImmutable($last !== '' ? $last : 'now', new DateTimeZone('UTC')))->modify('+' . COMM_ABSENCE_WAIT_MINUTES . ' minutes')->format('Y-m-d H:i:s.u');
}

/* ---------------------------------------------------------------- suggested absences (T-03, DR-07) */

/**
 * Lessons of this teacher today that started at least 10 minutes ago and are not final, with the students
 * who have no mark in the saved draft: [session => lesson + 'missing' => [student_id => name], 'possible_at'].
 */
function comm_absence_suggestions(PDO $db, array $context): array
{
    $out = [];
    foreach (teacher_lessons($db, $context, $context['today'], $context['today']) as $l) {
        $start = new DateTimeImmutable($l['starts_at'], new DateTimeZone('UTC'));
        $l['possible_at'] = $start->modify('+10 minutes');
        $l['missing'] = [];
        if ($l['state'] !== 'finalized' && $l['possible_at'] <= $context['now']) {
            $lesson = teacher_lesson($db, $context, (int) $l['session_id']);
            foreach ($lesson['roster'] as $r) {
                if ($r['mark'] === null) {
                    $l['missing'][(int) $r['student_id']] = comm_name($r['first_name'], $r['last_name']);
                }
            }
            $l['revision'] = (int) $lesson['revision'];
            $l['counts'] = array_count_values(array_filter(array_column($lesson['roster'], 'mark')));
        } elseif ($l['state'] === 'finalized') {
            $l['counts'] = school_query($db, 'SELECT m.mark, COUNT(*) FROM attendance_session_revision r JOIN attendance_session_mark m ON m.revision_id=r.revision_id
                WHERE r.session_id=? AND r.revision_no=(SELECT MAX(revision_no) FROM attendance_session_revision WHERE session_id=?) GROUP BY m.mark',
                [(int) $l['session_id'], (int) $l['session_id']])->fetchAll(PDO::FETCH_KEY_PAIR);
        }
        $out[(int) $l['session_id']] = $l;
    }
    return $out;
}

/**
 * The teacher confirms the suggested absences of one lesson: the saved draft keeps every mark and the chosen
 * students without a mark become Absent (still a draft; only Make final finishes the lesson). Returns the
 * new revision. Refuses a student who has a mark ('marked') and a draft that changed ('changed').
 */
function comm_absence_suggestion_confirm(PDO $db, array $context, int $session, int $expected, array $students): int
{
    $students = array_values(array_unique(array_filter(array_map('intval', $students))));
    if ($students === []) {
        throw new CommInputInvalid(['students' => 'Choose at least one student.']);
    }
    // No outer transaction: teacher_lesson() and teacher_save_attendance() open their own, and the save is
    // refused ('changed') when the draft changed after it was read, so a mark that arrived meanwhile is kept.
    $teacher = (int) $context['viewer']['userID'];
    $lesson = teacher_lesson($db, $context, $session);
    $start = new DateTimeImmutable($lesson['starts_at'], new DateTimeZone('UTC'));
    if ($start->modify('+10 minutes') > $context['now']) {
        throw new SchoolStateConflict('too_early');
    }
    if ((int) $lesson['revision'] !== $expected) {
        throw new SchoolStateConflict('changed');
    }
    $posted = [];
    foreach ($lesson['roster'] as $r) {
        $posted[(int) $r['student_id']] = $r['mark'] ?? '';
    }
    foreach ($students as $s) {
        if (!array_key_exists($s, $posted)) {
            throw new SchoolScopeDenied();
        }
        if ($posted[$s] !== '') {
            throw new SchoolStateConflict('marked');
        }
        $posted[$s] = 'absent';
    }
    $result = teacher_save_attendance($db, $context, $session, $expected, $posted);
    school_transaction($db, [$teacher], static function () use ($db, $context, $teacher, $session, $students, $result): void {
        foreach ($students as $s) {
            school_query($db, 'INSERT INTO absence_suggestion(session_id,student_id,revision_no,confirmed_by,confirmed_at) VALUES (?,?,?,?,UTC_TIMESTAMP(6))',
                [$session, $s, $result['revision'], $teacher]);
        }
        comm_event($db, (int) $context['school'], $teacher, 'suggestion_confirmed', null, null, ['session' => $session, 'students' => count($students)]);
    });
    return (int) $result['revision'];
}

/** Students this teacher marked absent from a suggestion today: list of name, class, period, at, mark_now. */
function comm_absence_suggested_today(PDO $db, array $context): array
{
    $from = (new DateTimeImmutable($context['today'] . ' 00:00', timetable_zone()))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $rows = school_query($db, 'SELECT a.session_id, a.student_id, a.confirmed_at, u.firstName, u.surName, v.class_ref, v.period_label FROM absence_suggestion a
        JOIN usertable u ON u.userID=a.student_id JOIN verified_class_session v ON v.session_id=a.session_id
        WHERE a.confirmed_by=? AND a.confirmed_at>=? ORDER BY a.confirmed_at DESC', [(int) $context['viewer']['userID'], $from])->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) {
        $r['mark_now'] = school_query($db, 'SELECT m.mark FROM attendance_session_revision r JOIN attendance_session_mark m ON m.revision_id=r.revision_id AND m.student_id=?
            WHERE r.session_id=? ORDER BY r.revision_no DESC LIMIT 1', [(int) $r['student_id'], (int) $r['session_id']])->fetchColumn() ?: null;
        $r['name'] = comm_name($r['firstName'], $r['surName']);
    }
    return $rows;
}

/* ---------------------------------------------------------------- outbox and worker */

function comm_enqueue(PDO $db, int $school, string $kind, int $event, int $recipient, int $by, string $notBefore): void
{
    school_query($db, "INSERT IGNORE INTO notify_outbox(school_id,event_kind,event_id,recipient_id,channel,not_before,state,created_by,created_at)
        VALUES (?,?,?,?,'sms',?,'waiting',?,UTC_TIMESTAMP(6))", [$school, $kind, $event, $recipient, $notBefore, $by]);
}

/** Counts of an event's texts: [waiting, simulated, accepted, delivered, failed, not_sent, total]. */
function comm_outbox_counts(PDO $db, string $kind, int $event): array
{
    $c = ['waiting' => 0, 'simulated' => 0, 'accepted' => 0, 'delivered' => 0, 'failed' => 0, 'not_sent' => 0, 'total' => 0];
    foreach (school_query($db, 'SELECT state, COUNT(*) FROM notify_outbox WHERE event_kind=? AND event_id=? GROUP BY state', [$kind, $event])->fetchAll(PDO::FETCH_KEY_PAIR) as $state => $n) {
        $key = match ($state) { 'waiting', 'claimed' => 'waiting', 'cancelled' => 'not_sent', default => $state };
        $c[$key] += (int) $n;
        $c['total'] += (int) $n;
    }
    return $c;
}

/** The words for one text result: ['kind', 'label', 'detail']. Simulated, waiting, accepted, delivered and failed differ. */
function comm_delivery_label(string $state, ?string $outcome): array
{
    $why = match ($outcome) {
        'mark_changed' => 'The mark is no longer Absent.',
        'link_ended' => 'The family link ended.',
        'no_phone' => 'No phone number.',
        'choice_off' => 'The family chose no text messages.',
        'withdrawn' => 'The announcement was taken back.',
        'removed' => 'The conversation was removed.',
        'not_configured' => 'Text messages are not set up.',
        default => null,
    };
    return match ($state) {
        'waiting', 'claimed' => ['kind' => 'neutral', 'label' => 'Waiting', 'detail' => null],
        'simulated' => ['kind' => 'info', 'label' => 'Simulated', 'detail' => 'Test environment: nothing was sent.'],
        'accepted' => ['kind' => 'info', 'label' => 'Accepted', 'detail' => 'The provider accepted it. Not confirmed as delivered.'],
        'delivered' => ['kind' => 'success', 'label' => 'Delivered', 'detail' => null],
        'failed' => ['kind' => 'error', 'label' => 'Failed', 'detail' => $why],
        default => ['kind' => 'warning', 'label' => 'Not sent', 'detail' => $why],
    };
}

/** A result summary chip for a counts array (comm_outbox_counts). */
function comm_counts_status(array $c): array
{
    return match (true) {
        $c['total'] === 0 => ['kind' => 'neutral', 'label' => 'Portal only'],
        $c['waiting'] > 0 => ['kind' => 'neutral', 'label' => $c['waiting'] . ' waiting'],
        ($c['failed'] + $c['not_sent']) > 0 => ['kind' => 'warning', 'label' => ($c['failed'] + $c['not_sent']) . ' not sent'],
        $c['simulated'] > 0 && $c['simulated'] === $c['total'] => ['kind' => 'info', 'label' => 'Simulated'],
        $c['delivered'] === $c['total'] => ['kind' => 'success', 'label' => 'Delivered'],
        default => ['kind' => 'info', 'label' => 'Accepted'],
    };
}

/**
 * Run the worker once: claim due texts atomically (a second worker claims nothing twice), check each again
 * and send through notify_sms(). Returns counts by result. Claims older than COMM_CLAIM_STALE_MINUTES without
 * a provider reference go back to waiting (the send never happened).
 */
function comm_worker_run(PDO $db, int $limit = 50): array
{
    school_query($db, "UPDATE notify_outbox SET state='waiting', claim_token=NULL, claimed_at=NULL WHERE state='claimed' AND provider_ref IS NULL
        AND claimed_at < UTC_TIMESTAMP(6) - INTERVAL " . COMM_CLAIM_STALE_MINUTES . ' MINUTE', []);
    $token = bin2hex(random_bytes(16));
    school_query($db, "UPDATE notify_outbox SET state='claimed', claim_token=?, claimed_at=UTC_TIMESTAMP(6), attempts=attempts+1
        WHERE state='waiting' AND not_before<=UTC_TIMESTAMP(6) ORDER BY outbox_id LIMIT " . max(1, $limit), [$token]);
    $rows = school_query($db, 'SELECT * FROM notify_outbox WHERE claim_token=? AND state=? ORDER BY outbox_id', [$token, 'claimed'])->fetchAll(PDO::FETCH_ASSOC);
    $done = ['claimed' => count($rows), 'simulated' => 0, 'accepted' => 0, 'failed' => 0, 'cancelled' => 0, 'later' => 0];
    foreach ($rows as $row) {
        $check = comm_recheck($db, $row);
        if ($check['later'] ?? null) {
            school_query($db, "UPDATE notify_outbox SET state='waiting', claim_token=NULL, claimed_at=NULL, not_before=? WHERE outbox_id=? AND claim_token=?",
                [$check['later'], (int) $row['outbox_id'], $token]);
            $done['later']++;
            continue;
        }
        if ($check['outcome'] ?? null) {
            school_query($db, "UPDATE notify_outbox SET state='cancelled', outcome=?, finished_at=UTC_TIMESTAMP(6) WHERE outbox_id=? AND claim_token=?",
                [$check['outcome'], (int) $row['outbox_id'], $token]);
            $done['cancelled']++;
            continue;
        }
        $result = notify_sms($check['phone'], $check['body'], ['purpose' => 'v2-' . $row['event_kind'], 'outbox' => (int) $row['outbox_id']]);
        [$state, $outcome] = match (true) {
            !empty($result['simulated']) => ['simulated', null],
            !empty($result['success']) => ['accepted', null],
            default => ['failed', ($result['code'] ?? '') === 'not_configured' ? 'not_configured' : 'provider_error'],
        };
        school_query($db, 'UPDATE notify_outbox SET state=?, outcome=?, provider_ref=?, finished_at=UTC_TIMESTAMP(6) WHERE outbox_id=? AND claim_token=?',
            [$state, $outcome, isset($result['message_sid']) ? substr((string) $result['message_sid'], 0, 64) : null, (int) $row['outbox_id'], $token]);
        $done[$state]++;
    }
    return $done;
}

/**
 * Check one claimed text again just before sending. Returns ['phone', 'body'] to send, ['outcome' => reason]
 * to cancel, or ['later' => UTC time] to wait (an absence corrected less than 30 minutes ago).
 */
function comm_recheck(PDO $db, array $row): array
{
    $recipient = (int) $row['recipient_id'];
    $phone = trim((string) school_query($db, 'SELECT phone FROM usertable WHERE userID=? AND account_disabled=0', [$recipient])->fetchColumn());
    $choice = comm_family_choice($db, $recipient);
    $school = comm_school_name($db, (int) $row['school_id']);
    switch ($row['event_kind']) {
        case 'message':
            $item = school_query($db, 'SELECT i.body, c.student_id, c.conversation_id FROM message_item i JOIN message_conversation c ON c.conversation_id=i.conversation_id
                WHERE i.item_id=?', [(int) $row['event_id']])->fetch(PDO::FETCH_ASSOC);
            if (!$item) {
                return ['outcome' => 'removed'];
            }
            if (!isset(comm_student_parents($db, (int) $item['student_id'])[$recipient])) {
                return ['outcome' => 'link_ended'];
            }
            if (!$choice['texts']) {
                return ['outcome' => 'choice_off'];
            }
            $body = $school . ': ' . $item['body'];
            break;
        case 'announcement':
            $a = school_query($db, 'SELECT body, withdrawn_at, school_id FROM announcement WHERE announcement_id=?', [(int) $row['event_id']])->fetch(PDO::FETCH_ASSOC);
            if (!$a || $a['withdrawn_at'] !== null) {
                return ['outcome' => 'withdrawn'];
            }
            if (school_parent_children($db, $recipient, null, (int) $a['school_id']) === []) {
                return ['outcome' => 'link_ended'];
            }
            if (!$choice['texts']) {
                return ['outcome' => 'choice_off'];
            }
            $body = $school . ': ' . $a['body'];
            break;
        case 'absence':
            $n = school_query($db, 'SELECT n.session_id, n.student_id, v.period_label, v.school_day, u.firstName FROM absence_notice n
                JOIN verified_class_session v ON v.session_id=n.session_id JOIN usertable u ON u.userID=n.student_id WHERE n.notice_id=?', [(int) $row['event_id']])->fetch(PDO::FETCH_ASSOC);
            if (!$n) {
                return ['outcome' => 'removed'];
            }
            $due = comm_absence_due($db, (int) $n['session_id']);
            if ($due > comm_now()) {
                return ['later' => $due];
            }
            $mark = school_query($db, 'SELECT r.change_kind, m.mark FROM attendance_session_revision r LEFT JOIN attendance_session_mark m ON m.revision_id=r.revision_id AND m.student_id=?
                WHERE r.session_id=? ORDER BY r.revision_no DESC LIMIT 1', [(int) $n['student_id'], (int) $n['session_id']])->fetch(PDO::FETCH_ASSOC);
            if (!$mark || $mark['change_kind'] === 'draft' || $mark['mark'] !== 'absent') {
                return ['outcome' => 'mark_changed'];
            }
            if (!isset(comm_student_parents($db, (int) $n['student_id'])[$recipient])) {
                return ['outcome' => 'link_ended'];
            }
            if (!$choice['absence_texts']) {
                return ['outcome' => 'choice_off'];
            }
            $day = (new DateTimeImmutable((string) $n['school_day']))->format('l j F');
            $body = $school . ': ' . trim((string) $n['firstName']) . ' was marked absent on ' . $day . ' in ' . $n['period_label'] . '. Please tell the school if this is not right.';
            break;
        default:
            return ['outcome' => 'removed'];
    }
    if ($phone === '') {
        return ['outcome' => 'no_phone'];
    }
    return ['phone' => $phone, 'body' => $body];
}
