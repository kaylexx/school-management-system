<?php
declare(strict_types=1);

/*
 * F-07 Parent Messages: who a parent may write to about one verified child, and the earlier messages about
 * that child. Reading and writing go through the V2-15 communications service (communications.php); this file
 * only shapes its answers for the page. Nothing here sends a text: comm_add_item() queues one only when staff write.
 */

require_once __DIR__ . '/communications.php';

/** Reasons a parent can choose (COMM_TOPICS keys), labelled as in the frame. Correction is for staff. */
const FAMILY_MESSAGE_REASONS = ['question' => 'Question about school work', 'absence' => 'Reason for absence',
    'attendance' => 'Attendance', 'grades' => 'Grades', 'general' => 'Something else'];

/** The current principal of $school, who reads messages as the School office, or null. */
function family_message_principal(PDO $db, int $school): ?int
{
    $ids = school_query($db, 'SELECT p.principal_id FROM principal_school_review_assignment p
        WHERE p.school_id=? AND p.current_subject_id IS NOT NULL AND p.effective_from<=UTC_TIMESTAMP(6)
          AND (p.expires_at IS NULL OR p.expires_at>UTC_TIMESTAMP(6)) ORDER BY p.period_id', [$school])->fetchAll(PDO::FETCH_COLUMN);
    foreach ($ids as $id) {
        try {
            if (comm_principal_school($db, (int) $id) === $school) {
                return (int) $id;
            }
        } catch (SchoolScopeDenied) {
        }
    }
    return null;
}

/**
 * Who the parent may write to about $student now: ['school', 'class_name', 'principal', 'staff' => [id => label],
 * 'subjects' => [teacher id => subject names]]. Teachers who teach the child now (verified staff, current
 * assignment to one of the child's verified classes) come first as "Name · Subject teacher", then the
 * principal as "School office". comm_start() checks the same rule again when the message is sent.
 */
function family_message_recipients(PDO $db, int $student): array
{
    $facts = document_student_facts($db, $student);
    if ($facts === null) {
        return ['school' => null, 'class_name' => null, 'principal' => null, 'staff' => [], 'subjects' => []];
    }
    $school = (int) $facts['school'];
    $class = null;
    $teachers = [];
    $subjects = [];
    if ($facts['classes'] !== []) {
        $marks = implode(',', array_fill(0, count($facts['classes']), '?'));
        $class = school_query($db, "SELECT class_name FROM academic_class WHERE class_id IN ($marks) ORDER BY class_name LIMIT 1", $facts['classes'])->fetchColumn() ?: null;
        $day = grade_today();
        $rows = school_query($db, "SELECT DISTINCT u.userID, u.firstName, u.surName, s.subject_name FROM teacher_assignment a
            JOIN usertable u ON u.userID=a.teacher_id JOIN academic_subject_catalogue s ON s.subject_id=a.subject_id
            JOIN academic_class c ON c.class_id=a.class_id AND c.archived_at IS NULL
            WHERE a.school_id=? AND a.class_id IN ($marks) AND a.first_day<=? AND (a.last_day IS NULL OR a.last_day>=?) AND " . timetable_teacher_sql() . '
            ORDER BY u.firstName, u.surName, s.subject_name',
            [$school, ...$facts['classes'], $day, $day, ...timetable_teacher_params($school, $day)])->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $id = (int) $r['userID'];
            $teachers[$id] = comm_name($r['firstName'], $r['surName']);
            $subjects[$id][] = (string) $r['subject_name'];
        }
    }
    $staff = [];
    foreach ($teachers as $id => $name) {
        $staff[$id] = $name . ' · ' . implode(' and ', $subjects[$id]) . ' teacher';
    }
    $principal = family_message_principal($db, $school);
    if ($principal !== null) {
        $staff[$principal] = 'School office';
    }
    return ['school' => $school, 'class_name' => $class ? (string) $class : null, 'principal' => $principal, 'staff' => $staff, 'subjects' => $subjects];
}

/**
 * Earlier messages about $student that the parent takes part in, newest first: the latest item of each
 * conversation as ['from', 'about', 'body', 'at', 'mine']. The principal is shown as "School office"; a teacher's
 * message names the subject they teach the child, other messages the reason (the frame's "Documents" is not a
 * reason the service has; the School office's messages show theirs, for example "General").
 */
function family_message_history(PDO $db, int $parent, int $student, array $subjects): array
{
    $out = [];
    foreach (comm_list($db, $parent) as $c) {
        if ($c['student_id'] !== $student) {
            continue;
        }
        $items = comm_items($db, $c['conversation_id'], $parent);
        $last = end($items);
        if ($last === false) {
            continue;
        }
        $from = $last['mine'] ? 'You' : ($last['sender_role'] === ROLE_PRINCIPAL ? 'School office' : $last['sender_name']);
        $about = match (true) {
            $last['mine'] => FAMILY_MESSAGE_REASONS[$c['topic']] ?? $c['topic_label'],
            isset($subjects[$last['sender_id']]) => implode(' and ', $subjects[$last['sender_id']]),
            default => $c['topic_label'],
        };
        $out[] = ['from' => $from, 'about' => 'About ' . $c['student_name'] . ' · ' . $about, 'body' => $last['body'],
            'at' => $last['sent_at'], 'mine' => $last['mine']];
    }
    return $out;
}
