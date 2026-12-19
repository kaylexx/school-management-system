<?php
declare(strict_types=1);

/*
 * V2-14 (Claude): academic reports of a term (DR-06, D-044; migration 047). One service for every role.
 *
 *   Teacher (T-09)    prepares the part of one class and subject: results come from approved V2-13 grade
 *                     work of the term (never typed), one comment per student (500 characters). Sending
 *                     seals a version; the part is then read only until the Principal returns it.
 *   Principal (P-06)  reads each student's report as families will, returns a subject with a reason, and
 *                     publishes one or more classes in one transaction (all or none). Every student gets a
 *                     fixed copy as a new version. A report can be taken back with a reason.
 *   Families (Codex)  report_list_for_student(), report_list_for_parent(), report_family_open(): only the
 *                     newest version, only while it is not taken back and its source grades are unchanged.
 *
 * Results: the mean of the student's percentages over approved, unwithdrawn work of the term in that class
 * and subject; weighted by term share when every piece has one. Letters only when every piece carries the
 * same approved scale; otherwise the percentage alone (IB-45). The calculation rule must be confirmed by
 * the institution before production use (DR-02, DR-19). A figure that cannot be known is null and is shown
 * as "No result" or "Not available", never as 0. Nothing here sends a message.
 */

require_once __DIR__ . '/grade_work.php';
require_once __DIR__ . '/documents.php';

const REPORT_COMMENT_MAX = 500;
const REPORT_REASON_MAX = 500;

/** A refused report form; $field names the input the message belongs to. */
final class ReportInputInvalid extends InvalidArgumentException
{
    public function __construct(public readonly string $field, string $message)
    {
        parent::__construct($message);
    }
}

/* ---------------------------------------------------------------- terms, classes, subjects */

/** Terms of the school's current year that have begun, newest first (the reports that can exist). */
function report_terms(PDO $db, int $school): array
{
    $today = grade_today();
    $year = timetable_year($db, $school, $today);
    if ($year === null) {
        return [];
    }
    return school_query($db, 'SELECT t.term_id, t.term_name, t.begins, t.ends, y.year_id, y.year_name FROM academic_term t
        JOIN academic_year y ON y.year_id=t.year_id WHERE t.year_id=? AND t.begins<=? ORDER BY t.begins DESC, t.term_id DESC',
        [$year['year_id'], $today])->fetchAll(PDO::FETCH_ASSOC);
}

/** The requested term of the list, or the newest one, or null. */
function report_pick_term(array $terms, mixed $requested): ?array
{
    $id = auth_positive_id($requested);
    foreach ($terms as $t) {
        if ($id !== null && (int) $t['term_id'] === $id) {
            return $t;
        }
    }
    return $terms[0] ?? null;
}

/** "Term 1 report 2026–27". */
function report_title(array $term): string
{
    return $term['term_name'] . ' report ' . str_replace('-', '–', (string) $term['year_name']);
}

/** The term row at the school, or SchoolScopeDenied. */
function report_term_row(PDO $db, int $school, int $term): array
{
    foreach (report_terms($db, $school) as $t) {
        if ((int) $t['term_id'] === $term) {
            return $t;
        }
    }
    throw new SchoolScopeDenied();
}

/** The day whose roster counts for a term: its last day, or today while it runs. */
function report_roster_day(array $term): string
{
    return min((string) $term['ends'], grade_today());
}

/** Students of the class on the roster day: [student_id => ['student_id','first_name','last_name']], by name. */
function report_roster(PDO $db, int $school, int $class, array $term): array
{
    $day = report_roster_day($term);
    $at = $day === grade_today() ? new DateTimeImmutable('now', timetable_zone()) : new DateTimeImmutable($day . ' 23:59:59', timetable_zone());
    $ids = array_map(static fn(array $r): int => (int) $r['student_id'], academic_class_roster_on($db, $school, $class, $day, $at));
    if ($ids === []) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $out = [];
    foreach (school_query($db, "SELECT userID AS student_id, firstName AS first_name, surName AS last_name FROM usertable WHERE userID IN ($marks)
        ORDER BY surName, firstName, userID", $ids)->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $out[(int) $r['student_id']] = $r;
    }
    return $out;
}

/** Classes of the school in the term's year, by name: [class_id => class_name]. */
function report_school_class_names(PDO $db, int $school, array $term): array
{
    return school_query($db, 'SELECT class_id, class_name FROM academic_class WHERE school_id=? AND year_id=? AND archived_at IS NULL ORDER BY class_name',
        [$school, $term['year_id']])->fetchAll(PDO::FETCH_KEY_PAIR);
}

/**
 * Subjects of a class in the term: those with a teacher assignment during the term, and those that already
 * have a part. [subject_id => ['subject_id','subject_name','teacher_id','teacher_name']] by subject name.
 */
function report_class_subjects(PDO $db, int $school, int $class, array $term): array
{
    $rows = school_query($db, 'SELECT s.subject_id, s.subject_name, a.teacher_id, u.firstName AS first_name, u.surName AS last_name, a.first_day
        FROM teacher_assignment a JOIN academic_subject_catalogue s ON s.subject_id=a.subject_id JOIN usertable u ON u.userID=a.teacher_id
        WHERE a.school_id=? AND a.class_id=? AND a.first_day<=? AND (a.last_day IS NULL OR a.last_day>=?)
        ORDER BY s.subject_name, a.first_day DESC, a.assignment_id DESC', [$school, $class, $term['ends'], $term['begins']])->fetchAll(PDO::FETCH_ASSOC);
    $out = [];
    foreach ($rows as $r) {
        $out[(int) $r['subject_id']] ??= ['subject_id' => (int) $r['subject_id'], 'subject_name' => $r['subject_name'], 'teacher_id' => (int) $r['teacher_id'],
            'teacher_name' => report_person_name($r['first_name'], $r['last_name'])];
    }
    foreach (school_query($db, 'SELECT s.subject_id, s.subject_name FROM report_part p JOIN academic_subject_catalogue s ON s.subject_id=p.subject_id
        WHERE p.term_id=? AND p.class_id=? AND p.school_id=?', [$term['term_id'], $class, $school])->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $out[(int) $r['subject_id']] ??= ['subject_id' => (int) $r['subject_id'], 'subject_name' => $r['subject_name'], 'teacher_id' => null, 'teacher_name' => null];
    }
    uasort($out, static fn(array $a, array $b): int => strnatcasecmp($a['subject_name'], $b['subject_name']));
    return $out;
}

/* ---------------------------------------------------------------- results from approved grade work */

/**
 * Results of a class and subject in a term, from approved, unwithdrawn, open grade work.
 * Returns ['ref' => fingerprint of the source, 'works' => count, 'bands' => ?array,
 *          'students' => [student_id => ['result' => ?float, 'works' => int]]].
 */
function report_results(PDO $db, int $term, int $class, int $subject): array
{
    $works = school_query($db, "SELECT work_id, max_points, term_share, scale_bands FROM grade_work
        WHERE term_id=? AND class_id=? AND subject_id=? AND review_state='approved' AND withdrawn_at IS NULL AND closed_at IS NULL ORDER BY work_id",
        [$term, $class, $subject])->fetchAll(PDO::FETCH_ASSOC);
    $source = [];
    $scores = [];
    foreach ($works as $w) {
        $s = grade_current_scores($db, (int) $w['work_id']);
        $source[] = [(int) $w['work_id'], $s['revision']];
        $scores[(int) $w['work_id']] = $s['points'];
    }
    $weighted = $works !== [] && !in_array(null, array_column($works, 'term_share'), true) && array_sum(array_map('floatval', array_column($works, 'term_share'))) > 0;
    $bandSets = array_unique(array_map(static fn(array $w): string => (string) $w['scale_bands'], $works));
    $bands = count($bandSets) === 1 && $works[0]['scale_bands'] !== null ? json_decode((string) $works[0]['scale_bands'], true) : null;
    $students = [];
    foreach ($works as $w) {
        foreach ($scores[(int) $w['work_id']] as $student => $points) {
            if ($points === null) {
                continue;
            }
            $students[(int) $student][] = [grade_percent($points, (string) $w['max_points']), $weighted ? (float) $w['term_share'] : 1.0];
        }
    }
    $out = [];
    foreach ($students as $student => $list) {
        $weight = array_sum(array_column($list, 1));
        $out[$student] = ['result' => $weight > 0 ? round(array_sum(array_map(static fn(array $x): float => $x[0] * $x[1], $list)) / $weight, 1) : null,
            'works' => count($list)];
    }
    return ['ref' => hash('sha256', json_encode($source, JSON_THROW_ON_ERROR)), 'works' => count($works), 'bands' => is_array($bands) ? $bands : null, 'students' => $out];
}

/** Fingerprint of the current source of a class and subject (see report_results()). */
function report_source_ref(PDO $db, int $term, int $class, int $subject): string
{
    return report_results($db, $term, $class, $subject)['ref'];
}

/* ---------------------------------------------------------------- attendance counts */

/**
 * Attendance of students at the school between two days, from verified lessons that have ended:
 * [student_id => ['lessons','present','late','absent','not_recorded']]; a student without any such
 * lesson is missing from the result (shown as "Not available"). Only final marks count.
 */
function report_attendance(PDO $db, int $school, array $students, string $from, string $to): array
{
    if ($students === []) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($students), '?'));
    $rows = school_query($db, "SELECT r.student_id, h.change_kind, m.mark
        FROM verified_class_roster r
        JOIN verified_class_session v ON v.session_id=r.session_id
        JOIN organization_school_scope sc ON sc.scope_id=v.scope_id AND sc.school_id=?
        LEFT JOIN attendance_session_revision h ON h.session_id=v.session_id
          AND h.revision_no=(SELECT MAX(x.revision_no) FROM attendance_session_revision x WHERE x.session_id=v.session_id)
        LEFT JOIN attendance_session_mark m ON m.revision_id=h.revision_id AND m.student_id=r.student_id
        WHERE r.student_id IN ($marks) AND v.revoked_at IS NULL AND v.reviewed_at<=UTC_TIMESTAMP(6)
          AND v.school_day BETWEEN ? AND ? AND v.ends_at<=UTC_TIMESTAMP(6)",
        [$school, ...array_values($students), $from, $to])->fetchAll(PDO::FETCH_ASSOC);
    $out = [];
    foreach ($rows as $r) {
        $c = $out[(int) $r['student_id']] ?? ['lessons' => 0, 'present' => 0, 'late' => 0, 'absent' => 0, 'not_recorded' => 0];
        if ($r['change_kind'] === null || $r['change_kind'] === 'draft' || $r['mark'] === null) {
            ++$c['not_recorded'];
        } else {
            ++$c['lessons'];
            ++$c[$r['mark']];
        }
        $out[(int) $r['student_id']] = $c;
    }
    return $out;
}

/* ---------------------------------------------------------------- parts */

function report_part_row(PDO $db, int $school, int $term, int $class, int $subject, bool $lock = false): ?array
{
    $row = school_query($db, 'SELECT * FROM report_part WHERE term_id=? AND class_id=? AND subject_id=? AND school_id=?' . ($lock ? ' FOR UPDATE' : ''),
        [$term, $class, $subject, $school])->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/** The part, created as an empty draft when it does not exist yet (inside a transaction). */
function report_part_ensure(PDO $db, int $school, int $term, int $class, int $subject): array
{
    $row = report_part_row($db, $school, $term, $class, $subject, true);
    if ($row !== null) {
        return $row;
    }
    school_query($db, 'INSERT IGNORE INTO report_part(school_id,term_id,class_id,subject_id,changed_at) VALUES (?,?,?,?,UTC_TIMESTAMP(6))', [$school, $term, $class, $subject]);
    return report_part_row($db, $school, $term, $class, $subject, true) ?? throw new SchoolStateConflict('changed');
}

/** The newest sent version of a part with its lines [student_id => line], or null. */
function report_part_latest(PDO $db, int $part): ?array
{
    $v = school_query($db, 'SELECT v.*, u.firstName AS first_name, u.surName AS last_name FROM report_part_version v JOIN usertable u ON u.userID=v.sent_by
        WHERE v.part_id=? ORDER BY v.version_no DESC LIMIT 1', [$part])->fetch(PDO::FETCH_ASSOC);
    if (!$v) {
        return null;
    }
    $lines = [];
    foreach (school_query($db, 'SELECT student_id, result, works, comment FROM report_part_line WHERE version_id=?', [$v['version_id']])->fetchAll(PDO::FETCH_ASSOC) as $l) {
        $lines[(int) $l['student_id']] = $l;
    }
    return $v + ['lines' => $lines, 'teacher_name' => report_person_name($v['first_name'], $v['last_name'])];
}

function report_event(PDO $db, array $ids, int $actor, string $action, ?string $reason = null): void
{
    school_query($db, 'INSERT INTO report_event(part_id,publication_id,report_id,actor_id,action,reason,occurred_at) VALUES (?,?,?,?,?,?,UTC_TIMESTAMP(6))',
        [$ids['part'] ?? null, $ids['publication'] ?? null, $ids['report'] ?? null, $actor, $action, $reason]);
}

function report_reason(mixed $reason, string $field = 'reason'): string
{
    if (!is_string($reason) || trim($reason) === '') {
        throw new ReportInputInvalid($field, 'Write a reason.');
    }
    if (mb_strlen(trim($reason), 'UTF-8') > REPORT_REASON_MAX) {
        throw new ReportInputInvalid($field, 'Keep the reason to ' . REPORT_REASON_MAX . ' characters.');
    }
    return trim($reason);
}

/** Teacher check: an active verified teacher with a current assignment to the class and subject. */
function report_assert_teacher(PDO $db, array $context, int $class, int $subject): void
{
    if (!grade_teacher_may($db, (int) $context['viewer']['userID'], (int) $context['school'], $class, $subject, grade_today())) {
        throw new SchoolScopeDenied();
    }
}

/** Status of one student line of a part being prepared: ['key','label','kind']. */
function report_line_status(?float $result, ?string $comment): array
{
    return match (true) {
        $result === null => ['key' => 'no_result', 'label' => 'No result yet', 'kind' => 'warning'],
        $comment === null || trim($comment) === '' => ['key' => 'no_comment', 'label' => 'Comment missing', 'kind' => 'warning'],
        default => ['key' => 'ready', 'label' => 'Ready', 'kind' => 'success'],
    };
}

/**
 * T-09 card: every class and subject the teacher teaches now, with the part of the term.
 * Rows: class_id, class_name, subject_id, subject_name, state (draft|sent|returned), students, ready, sent_at, return_reason.
 */
function report_teacher_parts(PDO $db, array $context, array $term): array
{
    $teacher = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$teacher], static function () use ($db, $teacher, $school, $term): array {
        $out = [];
        foreach (grade_teacher_classes($db, $teacher, $school) as $p) {
            $class = (int) $p['class_id'];
            $subject = (int) $p['subject_id'];
            $part = report_part_row($db, $school, (int) $term['term_id'], $class, $subject);
            $roster = report_roster($db, $school, $class, $term);
            $ready = 0;
            if ($part === null || $part['state'] !== 'sent') {
                $results = report_results($db, (int) $term['term_id'], $class, $subject)['students'];
                $comments = $part === null ? [] : school_query($db, 'SELECT student_id, comment FROM report_part_comment WHERE part_id=?', [$part['part_id']])->fetchAll(PDO::FETCH_KEY_PAIR);
                foreach (array_keys($roster) as $sid) {
                    $ready += (int) (report_line_status($results[$sid]['result'] ?? null, $comments[$sid] ?? null)['key'] === 'ready');
                }
            }
            $out[] = ['class_id' => $class, 'class_name' => $p['class_name'], 'subject_id' => $subject, 'subject_name' => $p['subject_name'],
                'state' => $part['state'] ?? 'draft', 'students' => count($roster), 'ready' => $ready, 'sent_at' => $part['sent_at'] ?? null,
                'return_reason' => $part['return_reason'] ?? null, 'version_no' => (int) ($part['version_no'] ?? 0)];
        }
        return $out;
    });
}

/**
 * T-09 Prepare reports: the part of one class and subject. Returns ['part' => ?row, 'state', 'revision',
 * 'rows' => [student + result, works, comment, status], 'counts' => [...], 'bands', 'latest' => ?version,
 * 'returned_by' => name, 'history'].
 */
function report_teacher_part(PDO $db, array $context, array $term, int $class, int $subject): array
{
    $teacher = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$teacher], static function () use ($db, $context, $school, $term, $class, $subject): array {
        report_assert_teacher($db, $context, $class, $subject);
        return report_part_view($db, $school, $term, $class, $subject);
    });
}

/** The part as the teacher sees it (also used by tests). */
function report_part_view(PDO $db, int $school, array $term, int $class, int $subject): array
{
    $part = report_part_row($db, $school, (int) $term['term_id'], $class, $subject);
    $roster = report_roster($db, $school, $class, $term);
    $latest = $part !== null && (int) $part['version_no'] > 0 ? report_part_latest($db, (int) $part['part_id']) : null;
    $sent = $part !== null && $part['state'] === 'sent';
    $results = report_results($db, (int) $term['term_id'], $class, $subject);
    $comments = $part === null ? [] : school_query($db, 'SELECT student_id, comment FROM report_part_comment WHERE part_id=?', [$part['part_id']])->fetchAll(PDO::FETCH_KEY_PAIR);
    $rows = [];
    $counts = ['students' => 0, 'ready' => 0, 'no_result' => 0, 'no_comment' => 0];
    foreach ($roster as $sid => $s) {
        if ($sent) {
            $line = $latest['lines'][$sid] ?? null;
            $result = $line !== null && $line['result'] !== null ? (float) $line['result'] : null;
            $works = (int) ($line['works'] ?? 0);
            $comment = $line['comment'] ?? null;
        } else {
            $result = $results['students'][$sid]['result'] ?? null;
            $works = $results['students'][$sid]['works'] ?? 0;
            $comment = isset($comments[$sid]) ? (string) $comments[$sid] : null;
        }
        $status = report_line_status($result, $comment);
        ++$counts['students'];
        ++$counts[$status['key']];
        $rows[$sid] = $s + ['result' => $result, 'works' => $works, 'comment' => $comment, 'status' => $status];
    }
    $bands = $sent ? ($latest['scale_bands'] !== null ? json_decode((string) $latest['scale_bands'], true) : null) : $results['bands'];
    $returnedBy = $part !== null && $part['returned_by'] !== null
        ? school_query($db, 'SELECT firstName, surName FROM usertable WHERE userID=?', [$part['returned_by']])->fetch(PDO::FETCH_ASSOC) : null;
    return ['part' => $part, 'state' => $part['state'] ?? 'draft', 'revision' => (int) ($part['revision'] ?? 0), 'rows' => $rows, 'counts' => $counts,
        'bands' => is_array($bands) ? $bands : null, 'latest' => $latest, 'works' => $results['works'],
        'source_changed' => $sent && $latest !== null && $latest['source_ref'] !== $results['ref'],
        'returned_by' => $returnedBy ? report_person_name($returnedBy['firstName'], $returnedBy['surName']) : null,
        'history' => $part === null ? [] : report_part_history($db, (int) $part['part_id'])];
}

function report_part_history(PDO $db, int $part): array
{
    return school_query($db, 'SELECT e.action, e.reason, e.occurred_at, u.firstName AS first_name, u.surName AS last_name FROM report_event e
        JOIN usertable u ON u.userID=e.actor_id WHERE e.part_id=? ORDER BY e.event_id DESC', [$part])->fetchAll(PDO::FETCH_ASSOC);
}

/** Teacher: save (or clear) the comment of one student of the class. Refused once the part is sent. */
function report_save_comment(PDO $db, array $context, array $term, int $class, int $subject, int $student, mixed $comment): void
{
    $teacher = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    $text = is_string($comment) ? trim(str_replace("\r\n", "\n", $comment)) : '';
    if (mb_strlen($text, 'UTF-8') > REPORT_COMMENT_MAX) {
        throw new ReportInputInvalid('comment', 'Keep the comment to ' . REPORT_COMMENT_MAX . ' characters. It has ' . mb_strlen($text, 'UTF-8') . '.');
    }
    school_transaction($db, [$teacher], static function () use ($db, $context, $teacher, $school, $term, $class, $subject, $student, $text): void {
        report_assert_teacher($db, $context, $class, $subject);
        if (!isset(report_roster($db, $school, $class, $term)[$student])) {
            throw new SchoolScopeDenied();
        }
        $part = report_part_ensure($db, $school, (int) $term['term_id'], $class, $subject);
        if ($part['state'] === 'sent') {
            throw new SchoolStateConflict('sent');
        }
        if ($text === '') {
            school_query($db, 'DELETE FROM report_part_comment WHERE part_id=? AND student_id=?', [$part['part_id'], $student]);
        } else {
            school_query($db, 'INSERT INTO report_part_comment(part_id,student_id,comment,changed_by,changed_at) VALUES (?,?,?,?,UTC_TIMESTAMP(6))
                ON DUPLICATE KEY UPDATE comment=VALUES(comment), changed_by=VALUES(changed_by), changed_at=VALUES(changed_at)', [$part['part_id'], $student, $text, $teacher]);
        }
        school_query($db, 'UPDATE report_part SET revision=revision+1, changed_at=UTC_TIMESTAMP(6) WHERE part_id=?', [$part['part_id']]);
    });
}

/**
 * Teacher: send the whole class once, as a new sealed version. $revision is the part revision the page
 * showed (a later comment makes it 'changed'). Students without a result are sent as "No result".
 * Returns the version number.
 */
function report_send(PDO $db, array $context, array $term, int $class, int $subject, int $revision): int
{
    $teacher = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$teacher], static function () use ($db, $context, $teacher, $school, $term, $class, $subject, $revision): int {
        report_assert_teacher($db, $context, $class, $subject);
        $part = report_part_ensure($db, $school, (int) $term['term_id'], $class, $subject);
        if ($part['state'] === 'sent') {
            throw new SchoolStateConflict('sent');
        }
        if ((int) $part['revision'] !== $revision) {
            throw new SchoolStateConflict('changed');
        }
        $roster = report_roster($db, $school, $class, $term);
        if ($roster === []) {
            throw new SchoolStateConflict('empty');
        }
        $results = report_results($db, (int) $term['term_id'], $class, $subject);
        $comments = school_query($db, 'SELECT student_id, comment FROM report_part_comment WHERE part_id=?', [$part['part_id']])->fetchAll(PDO::FETCH_KEY_PAIR);
        $no = (int) $part['version_no'] + 1;
        school_query($db, 'INSERT INTO report_part_version(part_id,version_no,sent_by,sent_at,source_ref,scale_bands) VALUES (?,?,?,UTC_TIMESTAMP(6),?,?)',
            [$part['part_id'], $no, $teacher, $results['ref'], $results['bands'] === null ? null : json_encode($results['bands'], JSON_THROW_ON_ERROR)]);
        $version = (int) $db->lastInsertId();
        foreach (array_keys($roster) as $sid) {
            $r = $results['students'][$sid] ?? null;
            school_query($db, 'INSERT INTO report_part_line(version_id,student_id,result,works,comment) VALUES (?,?,?,?,?)',
                [$version, $sid, $r['result'] ?? null, $r['works'] ?? 0, isset($comments[$sid]) ? (string) $comments[$sid] : null]);
        }
        school_query($db, "UPDATE report_part SET state='sent', version_no=?, sent_by=?, sent_at=UTC_TIMESTAMP(6), revision=revision+1, changed_at=UTC_TIMESTAMP(6) WHERE part_id=?",
            [$no, $teacher, $part['part_id']]);
        report_event($db, ['part' => (int) $part['part_id']], $teacher, 'sent');
        return $no;
    });
}

/* ---------------------------------------------------------------- Principal */

/**
 * The report of each student of a class as it would be published now, from the newest sent parts.
 * Returns ['subjects','roster','parts' => [subject_id => ['part','latest','changed']], 'missing' => [names],
 * 'changed' => [names], 'attendance' => [...]].
 */
function report_class_compose(PDO $db, int $school, array $term, int $class): array
{
    $subjects = report_class_subjects($db, $school, $class, $term);
    $roster = report_roster($db, $school, $class, $term);
    $parts = [];
    $missing = $changed = [];
    foreach ($subjects as $sid => $s) {
        $part = report_part_row($db, $school, (int) $term['term_id'], $class, $sid);
        $latest = $part !== null && $part['state'] === 'sent' ? report_part_latest($db, (int) $part['part_id']) : null;
        $isChanged = $latest !== null && $latest['source_ref'] !== report_source_ref($db, (int) $term['term_id'], $class, $sid);
        $parts[$sid] = ['part' => $part, 'latest' => $latest, 'changed' => $isChanged];
        if ($latest === null) {
            $missing[] = $s['subject_name'];
        } elseif ($isChanged) {
            $changed[] = $s['subject_name'];
        }
    }
    return ['subjects' => $subjects, 'roster' => $roster, 'parts' => $parts, 'missing' => $missing, 'changed' => $changed];
}

/** Lines of one student's report from a composition: [subject_id => line] in subject order. */
function report_compose_lines(array $compose, int $student): array
{
    $lines = [];
    foreach ($compose['subjects'] as $sid => $s) {
        $latest = $compose['parts'][$sid]['latest'];
        $line = $latest['lines'][$student] ?? null;
        $bands = $latest !== null && $latest['scale_bands'] !== null ? json_decode((string) $latest['scale_bands'], true) : null;
        $result = $line !== null && $line['result'] !== null ? (float) $line['result'] : null;
        $lines[$sid] = ['subject_id' => $sid, 'subject_name' => $s['subject_name'],
            'teacher_name' => $latest['teacher_name'] ?? $s['teacher_name'],
            'part_version_id' => $latest !== null ? (int) $latest['version_id'] : null,
            'source_ref' => $latest['source_ref'] ?? null,
            'result' => $result, 'letter' => grade_letter($result, is_array($bands) ? $bands : null),
            'comment' => $line['comment'] ?? null];
    }
    return $lines;
}

/** The newest version of each student's report for a class and term: [student_id => row]. */
function report_class_current(PDO $db, int $term, int $class): array
{
    $out = [];
    foreach (school_query($db, 'SELECT r.* FROM student_report r WHERE r.term_id=? AND r.class_id=?
        AND r.version_no=(SELECT MAX(x.version_no) FROM student_report x WHERE x.term_id=r.term_id AND x.student_id=r.student_id)', [$term, $class])->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $out[(int) $r['student_id']] = $r;
    }
    return $out;
}

/**
 * P-06 Publish reports: each class of the school with its state for the term.
 * state: ready | missing | changed | published | not_started | empty. Rows also carry students, subjects,
 * missing, changed, published_at, publishable.
 */
function report_school_classes(PDO $db, array $context, array $term): array
{
    $actor = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$actor], static function () use ($db, $context, $school, $term): array {
        grade_assert_principal($db, $context);
        $out = [];
        foreach (report_school_class_names($db, $school, $term) as $class => $name) {
            $out[] = ['class_id' => (int) $class, 'class_name' => $name] + report_class_state($db, $school, $term, (int) $class);
        }
        return $out;
    });
}

function report_class_state(PDO $db, int $school, array $term, int $class): array
{
    $c = report_class_compose($db, $school, $term, $class);
    $current = report_class_current($db, (int) $term['term_id'], $class);
    $stale = array_flip(report_reports_stale($db, array_column($current, 'report_id')));
    $latest = array_map(static fn(array $p): ?int => $p['latest'] !== null ? (int) $p['latest']['version_id'] : null, $c['parts']);
    $sentCount = count(array_filter($latest));
    $publishedAt = null;
    $pending = [];
    foreach (array_keys($c['roster']) as $sid) {
        $r = $current[$sid] ?? null;
        $fresh = false;
        if ($r !== null && $r['withdrawn_at'] === null && !isset($stale[(int) $r['report_id']])) {
            $lines = school_query($db, 'SELECT subject_id, part_version_id FROM student_report_line WHERE report_id=?', [$r['report_id']])->fetchAll(PDO::FETCH_KEY_PAIR);
            $fresh = true;
            foreach ($latest as $subject => $version) {
                if (!array_key_exists($subject, $lines) || ($lines[$subject] === null ? null : (int) $lines[$subject]) !== $version) {
                    $fresh = false;
                }
            }
            $publishedAt = max($publishedAt ?? '', (string) $r['published_at']);
        }
        if (!$fresh) {
            $pending[] = $sid;
        }
    }
    $state = match (true) {
        $c['roster'] === [] || $c['subjects'] === [] => 'empty',
        $c['changed'] !== [] => 'changed',
        $pending === [] => 'published',
        $sentCount === 0 => 'not_started',
        $c['missing'] !== [] => 'missing',
        default => 'ready',
    };
    return ['state' => $state, 'students' => count($c['roster']), 'subjects' => count($c['subjects']), 'sent' => $sentCount,
        'missing' => $c['missing'], 'changed' => $c['changed'], 'published_at' => $publishedAt, 'stale' => array_intersect_key($stale, array_flip(array_map('intval', array_column($current, 'report_id')))) !== [],
        'pending' => $pending, 'up_to_date' => count($c['roster']) - count($pending),
        'publishable' => in_array($state, ['ready', 'missing'], true)];
}
/** Report ids (of $ids) whose source grades changed after publication. */
function report_reports_stale(PDO $db, array $ids): array
{
    if ($ids === []) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $refs = [];
    $stale = [];
    foreach (school_query($db, "SELECT r.report_id, r.term_id, r.class_id, l.subject_id, l.source_ref FROM student_report r
        JOIN student_report_line l ON l.report_id=r.report_id WHERE r.report_id IN ($marks) AND l.source_ref IS NOT NULL", array_values($ids))->fetchAll(PDO::FETCH_ASSOC) as $l) {
        $key = $l['term_id'] . ':' . $l['class_id'] . ':' . $l['subject_id'];
        $refs[$key] ??= report_source_ref($db, (int) $l['term_id'], (int) $l['class_id'], (int) $l['subject_id']);
        if ($refs[$key] !== $l['source_ref']) {
            $stale[(int) $l['report_id']] = true;
        }
    }
    return array_keys($stale);
}

/**
 * P-06 Review one report: what families will read for one student of a class. With a published, current
 * version the page shows it; otherwise the composition from the newest sent parts.
 * Returns ['student','class','lines','attendance','report' => ?row, 'parents', 'state', 'version', 'compose'].
 */
function report_review_student(PDO $db, array $context, array $term, int $class, int $student): array
{
    $actor = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$actor], static function () use ($db, $context, $school, $term, $class, $student): array {
        grade_assert_principal($db, $context);
        if (!isset(report_school_class_names($db, $school, $term)[$class])) {
            throw new SchoolScopeDenied();
        }
        $c = report_class_compose($db, $school, $term, $class);
        $current = report_class_current($db, (int) $term['term_id'], $class)[$student] ?? null;
        if (!isset($c['roster'][$student]) && $current === null) {
            throw new SchoolScopeDenied();
        }
        $state = report_class_state($db, $school, $term, $class);
        $usePublished = $current !== null && isset($c['roster'][$student]) && !in_array($student, $state['pending'], true);
        if ($usePublished || ($current !== null && !isset($c['roster'][$student]))) {
            $lines = report_published_lines($db, (int) $current['report_id']);
            $att = $current['lessons'] === null ? null : array_map('intval', array_intersect_key($current, array_flip(['lessons', 'present', 'late', 'absent', 'not_recorded'])));
        } else {
            $lines = report_compose_lines($c, $student);
            $att = report_attendance($db, $school, [$student], (string) $term['begins'], report_roster_day($term))[$student] ?? null;
        }
        $person = $c['roster'][$student] ?? school_query($db, 'SELECT userID AS student_id, firstName AS first_name, surName AS last_name FROM usertable WHERE userID=?', [$student])->fetch(PDO::FETCH_ASSOC);
        $ids = array_keys($c['roster']);
        $pos = array_search($student, $ids, true);
        return ['student' => $person, 'class_name' => report_school_class_names($db, $school, $term)[$class], 'lines' => $lines, 'attendance' => $att,
            'report' => $current, 'published' => $usePublished, 'stale' => $current !== null && report_reports_stale($db, [(int) $current['report_id']]) !== [],
            'parents' => count(document_linked_parents($db, [$student])[$student] ?? []), 'class_state' => $state, 'compose' => $c,
            'next' => $pos !== false && isset($ids[$pos + 1]) ? $ids[$pos + 1] : null, 'prev' => $pos !== false && $pos > 0 ? $ids[$pos - 1] : null,
            'history' => $current === null ? [] : report_student_history($db, (int) $term['term_id'], $student)];
    });
}

/** Lines of a published version, in subject order. */
function report_published_lines(PDO $db, int $report): array
{
    $out = [];
    foreach (school_query($db, 'SELECT subject_id, subject_name, teacher_name, part_version_id, result, letter, comment, source_ref FROM student_report_line
        WHERE report_id=? ORDER BY subject_name', [$report])->fetchAll(PDO::FETCH_ASSOC) as $l) {
        $l['result'] = $l['result'] === null ? null : (float) $l['result'];
        $out[(int) $l['subject_id']] = $l;
    }
    return $out;
}

/** Every version of one student's report for a term, newest first, with who published and withdrew it. */
function report_student_history(PDO $db, int $term, int $student): array
{
    return school_query($db, 'SELECT r.report_id, r.version_no, r.published_at, r.withdrawn_at, r.withdraw_reason, p.firstName AS pub_first, p.surName AS pub_last,
            w.firstName AS wd_first, w.surName AS wd_last
        FROM student_report r JOIN usertable p ON p.userID=r.published_by LEFT JOIN usertable w ON w.userID=r.withdrawn_by
        WHERE r.term_id=? AND r.student_id=? ORDER BY r.version_no DESC', [$term, $student])->fetchAll(PDO::FETCH_ASSOC);
}

/** Principal: return the part of one subject of a class to its teacher, with a reason. */
function report_return_part(PDO $db, array $context, array $term, int $class, int $subject, mixed $reason): void
{
    $actor = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    $why = report_reason($reason);
    school_transaction($db, [$actor], static function () use ($db, $context, $actor, $school, $term, $class, $subject, $why): void {
        grade_assert_principal($db, $context);
        $part = report_part_row($db, $school, (int) $term['term_id'], $class, $subject, true);
        if ($part === null || $part['state'] !== 'sent') {
            throw new SchoolStateConflict('not_sent');
        }
        school_query($db, "UPDATE report_part SET state='returned', returned_by=?, returned_at=UTC_TIMESTAMP(6), return_reason=?, revision=revision+1, changed_at=UTC_TIMESTAMP(6) WHERE part_id=?",
            [$actor, $why, $part['part_id']]);
        report_event($db, ['part' => (int) $part['part_id']], $actor, 'returned', $why);
    });
}

/**
 * The publish dialog figures for chosen classes: ['classes' => names, 'reports' => students,
 * 'parents' => parents with an approved link, 'no_result' => students with at least one "No result",
 * 'missing' => [class => subjects]].
 */
function report_publish_preview(PDO $db, array $context, array $term, array $classes): array
{
    $actor = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$actor], static function () use ($db, $context, $school, $term, $classes): array {
        grade_assert_principal($db, $context);
        $names = report_school_class_names($db, $school, $term);
        $out = ['classes' => [], 'reports' => 0, 'parents' => 0, 'no_result' => 0, 'missing' => [], 'refused' => []];
        $students = [];
        foreach ($classes as $class) {
            if (!isset($names[$class])) {
                throw new SchoolScopeDenied();
            }
            $state = report_class_state($db, $school, $term, $class);
            if (!$state['publishable']) {
                $out['refused'][$names[$class]] = $state['state'];
                continue;
            }
            $c = report_class_compose($db, $school, $term, $class);
            $out['classes'][$class] = $names[$class];
            if ($c['missing'] !== []) {
                $out['missing'][$names[$class]] = $c['missing'];
            }
            foreach ($state['pending'] as $sid) {
                $students[] = $sid;
                $out['no_result'] += (int) in_array(null, array_column(report_compose_lines($c, $sid), 'result'), true);
            }
        }
        $out['reports'] = count($students);
        $out['parents'] = $students === [] ? 0 : count(array_unique(array_merge([], ...array_values(document_linked_parents($db, $students)))));
        return $out;
    });
}

/**
 * Principal: publish the chosen classes in one transaction, all or none. $expected is the number of reports
 * the dialog showed; $missingOk confirms the warning about missing subjects. Returns
 * ['publication' => id, 'reports' => n, 'classes' => names].
 */
function report_publish(PDO $db, array $context, array $term, array $classes, int $expected, bool $missingOk, ?array $only = null): array
{
    $actor = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    $classes = array_values(array_unique(array_filter(array_map(static fn($c): ?int => auth_positive_id($c), $classes))));
    if ($classes === []) {
        throw new ReportInputInvalid('classes', 'Choose at least one class.');
    }
    return school_transaction($db, [$actor], static function () use ($db, $context, $actor, $school, $term, $classes, $expected, $missingOk, $only): array {
        grade_assert_principal($db, $context);
        $names = report_school_class_names($db, $school, $term);
        $plan = [];
        $total = 0;
        foreach ($classes as $class) {
            if (!isset($names[$class])) {
                throw new SchoolScopeDenied();
            }
            // Lock the parts of the class so nobody sends or returns while it is published.
            school_query($db, 'SELECT part_id FROM report_part WHERE term_id=? AND class_id=? FOR UPDATE', [$term['term_id'], $class]);
            $state = report_class_state($db, $school, $term, $class);
            if ($state['state'] === 'missing' && !$missingOk) {
                throw new SchoolStateConflict('missing');
            }
            if (!$state['publishable']) {
                throw new SchoolStateConflict($state['state'] === 'published' ? 'published' : ($state['state'] === 'changed' ? 'changed' : 'not_ready'));
            }
            $c = report_class_compose($db, $school, $term, $class);
            $students = $state['pending'];
            if ($only !== null) {
                $only = array_map('intval', $only);
                if (array_diff($only, array_keys($c['roster'])) !== []) {
                    throw new SchoolScopeDenied();
                }
                if (array_diff($only, $students) !== []) {
                    throw new SchoolStateConflict('published');
                }
                $students = $only;
            }
            $plan[$class] = $c + ['publish' => $students];
            $total += count($students);
        }
        if ($total !== $expected) {
            throw new SchoolStateConflict('count');
        }
        $label = implode(', ', array_map(static fn(int $c): string => $names[$c], array_keys($plan)));
        school_query($db, 'INSERT INTO report_publication(school_id,term_id,published_by,published_at,class_names,classes,reports) VALUES (?,?,?,UTC_TIMESTAMP(6),?,?,?)',
            [$school, $term['term_id'], $actor, mb_substr($label, 0, 500, 'UTF-8'), count($plan), $total]);
        $publication = (int) $db->lastInsertId();
        $to = report_roster_day($term);
        foreach ($plan as $class => $c) {
            $attendance = report_attendance($db, $school, $c['publish'], (string) $term['begins'], $to);
            foreach ($c['publish'] as $sid) {
                $no = (int) school_query($db, 'SELECT COALESCE(MAX(version_no),0) FROM student_report WHERE term_id=? AND student_id=? FOR UPDATE', [$term['term_id'], $sid])->fetchColumn() + 1;
                $a = $attendance[$sid] ?? null;
                school_query($db, 'INSERT INTO student_report(school_id,term_id,class_id,student_id,version_no,publication_id,published_by,published_at,lessons,present,late,absent,not_recorded)
                    VALUES (?,?,?,?,?,?,?,UTC_TIMESTAMP(6),?,?,?,?,?)', [$school, $term['term_id'], $class, $sid, $no, $publication, $actor,
                    $a['lessons'] ?? null, $a['present'] ?? null, $a['late'] ?? null, $a['absent'] ?? null, $a['not_recorded'] ?? null]);
                $report = (int) $db->lastInsertId();
                foreach (report_compose_lines($c, $sid) as $l) {
                    school_query($db, 'INSERT INTO student_report_line(report_id,subject_id,subject_name,teacher_name,part_version_id,result,letter,comment,source_ref) VALUES (?,?,?,?,?,?,?,?,?)',
                        [$report, $l['subject_id'], $l['subject_name'], $l['teacher_name'], $l['part_version_id'], $l['part_version_id'] === null ? null : $l['result'],
                            $l['part_version_id'] === null ? null : $l['letter'], $l['part_version_id'] === null ? null : $l['comment'], $l['source_ref']]);
                }
            }
        }
        report_event($db, ['publication' => $publication], $actor, 'published');
        return ['publication' => $publication, 'reports' => $total, 'classes' => array_values(array_map(static fn(int $c): string => $names[$c], array_keys($plan)))];
    });
}

/** Principal: take back the newest version of one student's report, with a reason. Families lose access at once. */
function report_withdraw(PDO $db, array $context, int $reportId, mixed $reason): void
{
    $actor = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    $why = report_reason($reason);
    school_transaction($db, [$actor], static function () use ($db, $context, $actor, $school, $reportId, $why): void {
        grade_assert_principal($db, $context);
        $r = school_query($db, 'SELECT * FROM student_report WHERE report_id=? AND school_id=? FOR UPDATE', [$reportId, $school])->fetch(PDO::FETCH_ASSOC);
        if (!$r) {
            throw new SchoolScopeDenied();
        }
        $newest = (int) school_query($db, 'SELECT MAX(version_no) FROM student_report WHERE term_id=? AND student_id=?', [$r['term_id'], $r['student_id']])->fetchColumn();
        if ($r['withdrawn_at'] !== null || (int) $r['version_no'] !== $newest) {
            throw new SchoolStateConflict('decided');
        }
        school_query($db, 'UPDATE student_report SET withdrawn_by=?, withdrawn_at=UTC_TIMESTAMP(6), withdraw_reason=? WHERE report_id=?', [$actor, $why, $reportId]);
        report_event($db, ['report' => $reportId], $actor, 'withdrawn', $why);
    });
}

/** Earlier publications of the school for the term, newest first. */
function report_publications(PDO $db, int $school, int $term, int $limit = 10): array
{
    return school_query($db, 'SELECT p.publication_id, p.published_at, p.class_names, p.classes, p.reports, u.firstName AS first_name, u.surName AS last_name
        FROM report_publication p JOIN usertable u ON u.userID=p.published_by WHERE p.school_id=? AND p.term_id=? ORDER BY p.published_at DESC, p.publication_id DESC LIMIT ' . max(1, $limit),
        [$school, $term])->fetchAll(PDO::FETCH_ASSOC);
}

/** P-06 card: counts for the term: ['classes','ready','published','missing','changed','sent_parts']. */
function report_term_summary(array $classes): array
{
    $count = static fn(string $s): int => count(array_filter($classes, static fn(array $c): bool => $c['state'] === $s));
    $active = array_filter($classes, static fn(array $c): bool => $c['state'] !== 'empty');
    return ['classes' => count($active), 'ready' => $count('ready'), 'published' => $count('published'), 'missing' => $count('missing'),
        'changed' => $count('changed'), 'not_started' => $count('not_started')];
}

/* ---------------------------------------------------------------- families and students (Codex: F-06, S-08) */

/** The school where a student is placed now, or null. */
function report_student_school(PDO $db, int $student): ?int
{
    $facts = document_student_facts($db, $student);
    return $facts === null ? null : (int) $facts['school'];
}

const REPORT_FAMILY_SQL = 'SELECT r.report_id, r.term_id, r.student_id, r.version_no, r.published_at, r.class_id, t.term_name, y.year_name, c.class_name, s.schoolName AS school_name
    FROM student_report r JOIN academic_term t ON t.term_id=r.term_id JOIN academic_year y ON y.year_id=t.year_id
    JOIN academic_class c ON c.class_id=r.class_id JOIN schooltable s ON s.schoolID=r.school_id
    WHERE r.student_id=? AND r.school_id=? AND r.withdrawn_at IS NULL
      AND r.version_no=(SELECT MAX(x.version_no) FROM student_report x WHERE x.term_id=r.term_id AND x.student_id=r.student_id)
    ORDER BY t.begins DESC, r.report_id DESC';

/** Readable reports of one student at the current school: newest version, not taken back, sources unchanged. */
function report_readable_for(PDO $db, int $student): array
{
    $school = report_student_school($db, $student);
    if ($school === null) {
        return [];
    }
    $rows = school_query($db, REPORT_FAMILY_SQL, [$student, $school])->fetchAll(PDO::FETCH_ASSOC);
    $stale = array_flip(report_reports_stale($db, array_column($rows, 'report_id')));
    return array_values(array_filter($rows, static fn(array $r): bool => !isset($stale[(int) $r['report_id']])));
}

/** S-08 (Codex): the student's own published reports, newest term first. */
function report_list_for_student(PDO $db, int $student): array
{
    return array_map(static fn(array $r): array => $r + ['title' => report_title($r)], report_readable_for($db, $student));
}

/** F-06 (Codex): published reports of each confirmed child (school_parent_children()), with student_id and first_name. */
function report_list_for_parent(PDO $db, int $parent, ?int $child = null): array
{
    $out = [];
    foreach (school_parent_children($db, $parent, $child) as $c) {
        foreach (report_readable_for($db, (int) $c['studentID']) as $r) {
            $out[] = $r + ['title' => report_title($r), 'first_name' => $c['firstName']];
        }
    }
    return $out;
}

/**
 * F-06 / S-08 report page (Codex): one readable report with its lines and attendance, logged. Refusal
 * (another child, taken back, older version, changed source, unknown id) throws SchoolScopeDenied.
 */
function report_family_open(PDO $db, int $user, int $role, int $reportId): array
{
    $rows = match ($role) {
        ROLE_STUDENT => report_list_for_student($db, $user),
        ROLE_PARENT => report_list_for_parent($db, $user),
        default => throw new SchoolScopeDenied(),
    };
    foreach ($rows as $r) {
        if ((int) $r['report_id'] === $reportId) {
            $full = school_query($db, 'SELECT lessons, present, late, absent, not_recorded FROM student_report WHERE report_id=?', [$reportId])->fetch(PDO::FETCH_ASSOC);
            school_query($db, 'INSERT INTO student_report_access(report_id,user_id,role,accessed_at) VALUES (?,?,?,UTC_TIMESTAMP(6))', [$reportId, $user, $role]);
            return $r + ['lines' => report_published_lines($db, $reportId),
                'attendance' => $full['lessons'] === null ? null : array_map('intval', $full)];
        }
    }
    throw new SchoolScopeDenied();
}

/* ---------------------------------------------------------------- labels */

function report_part_status(array $p): array
{
    return match ($p['state']) {
        'sent' => ['kind' => 'info', 'label' => 'Sent'],
        'returned' => ['kind' => 'error', 'label' => 'Returned'],
        default => ['kind' => 'warning', 'label' => 'Not sent'],
    };
}

function report_class_status(array $c): array
{
    return match ($c['state']) {
        'ready' => ['kind' => 'info', 'label' => 'Ready'],
        'missing' => ['kind' => 'warning', 'label' => count($c['missing']) . ' missing'],
        'changed' => ['kind' => 'warning', 'label' => 'Grades changed'],
        'published' => ['kind' => 'success', 'label' => 'Published'],
        'not_started' => ['kind' => 'neutral', 'label' => 'Nothing sent yet'],
        default => ['kind' => 'neutral', 'label' => 'No students'],
    };
}

function report_result_label(?float $result): string
{
    return $result === null ? 'No result' : grade_percent_label($result);
}

/** A person's name for reports (the same words as principal_person_name(), without loading the portal). */
function report_person_name(?string $first, ?string $last): string
{
    $name = trim(trim((string) $first) . ' ' . trim((string) $last));
    return $name !== '' ? $name : 'Name not recorded';
}

/* ---------------------------------------------------------------- figure reports (T-09, P-06) */

/** Smallest group whose figures are shown; smaller groups would reveal one student (V2-14 authorization). */
const REPORT_MIN_GROUP = 5;
/** Longest date range of a figure report, in days. */
const REPORT_MAX_DAYS = 92;

/** Parse an MM/DD/YYYY date of a report form: Y-m-d, or ReportInputInvalid on $field. */
function report_date(mixed $value, string $field): string
{
    $raw = is_string($value) ? trim($value) : '';
    $d = DateTimeImmutable::createFromFormat('!m/d/Y', $raw);
    if ($d === false || $d->format('m/d/Y') !== $raw) {
        throw new ReportInputInvalid($field, 'Enter the date as MM/DD/YYYY.');
    }
    return $d->format('Y-m-d');
}

/** Checked range [from, to] of a figure report. */
function report_range(mixed $from, mixed $to): array
{
    $a = report_date($from, 'from');
    $b = report_date($to, 'to');
    if ($b < $a) {
        throw new ReportInputInvalid('to', 'The end date is before the start date. Change one of the two dates.');
    }
    if ((new DateTimeImmutable($a))->diff(new DateTimeImmutable($b))->days > REPORT_MAX_DAYS) {
        throw new ReportInputInvalid('to', 'Choose at most ' . REPORT_MAX_DAYS . ' days.');
    }
    return [$a, $b];
}

/**
 * T-09 "Attendance of my lessons": the teacher's reviewed lessons that have ended between two days. Only
 * final marks count; a lesson without them counts as not recorded and is left out of the rate.
 * Returns ['lessons' => n, 'classes' => [label => ['class','expected','recorded','attended','rate']], 'totals' => [...]].
 */
function report_teacher_attendance(PDO $db, array $context, string $from, string $to, ?string $classRef = null): array
{
    $teacher = (int) $context['viewer']['userID'];
    $rows = school_query($db, 'SELECT v.session_id, v.class_ref,
            (SELECT COUNT(*) FROM verified_class_roster r WHERE r.session_id=v.session_id) AS expected,
            (SELECT h.revision_id FROM attendance_session_revision h WHERE h.session_id=v.session_id ORDER BY h.revision_no DESC LIMIT 1) AS head_id,
            (SELECT h.change_kind FROM attendance_session_revision h WHERE h.session_id=v.session_id ORDER BY h.revision_no DESC LIMIT 1) AS head_kind
        ' . teacher_lesson_sql() . ' AND v.school_day BETWEEN ? AND ? AND v.ends_at<=UTC_TIMESTAMP(6) ORDER BY v.starts_at, v.session_id',
        [$teacher, $context['school'], $from, $to])->fetchAll(PDO::FETCH_ASSOC);
    $classes = [];
    $lessons = 0;
    foreach ($rows as $r) {
        if ($classRef !== null && $r['class_ref'] !== $classRef) {
            continue;
        }
        ++$lessons;
        $label = bs2_class_label($r['class_ref']);
        $c = $classes[$label] ?? ['class' => $label, 'class_ref' => $r['class_ref'], 'expected' => 0, 'recorded' => 0, 'attended' => 0];
        $c['expected'] += (int) $r['expected'];
        if ($r['head_kind'] !== null && $r['head_kind'] !== 'draft') {
            $m = school_query($db, "SELECT COUNT(*) AS recorded, SUM(m.mark IN ('present','late')) AS attended FROM attendance_session_mark m
                JOIN verified_class_roster r ON r.session_id=m.session_id AND r.student_id=m.student_id WHERE m.revision_id=?", [$r['head_id']])->fetch(PDO::FETCH_ASSOC);
            $c['recorded'] += (int) $m['recorded'];
            $c['attended'] += (int) $m['attended'];
        }
        $classes[$label] = $c;
    }
    ksort($classes, SORT_NATURAL);
    $totals = ['expected' => 0, 'recorded' => 0, 'attended' => 0];
    foreach ($classes as &$c) {
        $c['rate'] = $c['recorded'] > 0 ? $c['attended'] / $c['recorded'] : null;
        foreach ($totals as $k => $_) {
            $totals[$k] += $c[$k];
        }
    }
    unset($c);
    $totals['rate'] = $totals['recorded'] > 0 ? $totals['attended'] / $totals['recorded'] : null;
    return ['lessons' => $lessons, 'classes' => $classes, 'totals' => $totals];
}

/**
 * T-09 "Grades by assignment": the teacher's open work with the class average and how many are not graded
 * yet. The average is hidden for fewer than REPORT_MIN_GROUP scored students.
 */
function report_teacher_grades(PDO $db, array $context, ?int $class = null): array
{
    $works = grade_teacher_works($db, $context)['works'] ?? [];
    $out = [];
    foreach ($works as $w) {
        if ($class !== null && (int) $w['class_id'] !== $class) {
            continue;
        }
        $out[] = ['title' => $w['title'], 'class_name' => $w['class_name'], 'subject_name' => $w['subject_name'], 'due_day' => $w['due_day'],
            'roster' => (int) $w['roster'], 'scored' => (int) $w['scored'], 'missing' => (int) $w['missing'], 'stage' => grade_stage($w),
            'average' => (int) $w['scored'] >= REPORT_MIN_GROUP ? $w['average'] : null, 'small' => (int) $w['scored'] > 0 && (int) $w['scored'] < REPORT_MIN_GROUP, 'status' => grade_work_status($w)];
    }
    usort($out, static fn(array $a, array $b): int => [$b['due_day'], $a['title']] <=> [$a['due_day'], $b['title']]);
    return $out;
}

/**
 * P-06 "Grades by subject": approved work of the school in the current year by subject (optionally one class):
 * pieces of work, the mean of all approved scores, and work not approved yet. Means of fewer than
 * REPORT_MIN_GROUP scores are hidden.
 */
function report_school_grades(PDO $db, array $context, ?int $class = null): array
{
    $actor = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$actor], static function () use ($db, $context, $school, $class): array {
        grade_assert_principal($db, $context);
        $year = timetable_year($db, $school, grade_today());
        if ($year === null) {
            return [];
        }
        $works = school_query($db, 'SELECT w.*, s.subject_name FROM grade_work w JOIN academic_subject_catalogue s ON s.subject_id=w.subject_id
            WHERE w.school_id=? AND w.year_id=? AND w.closed_at IS NULL' . ($class !== null ? ' AND w.class_id=?' : '') . ' ORDER BY s.subject_name, w.work_id',
            $class !== null ? [$school, $year['year_id'], $class] : [$school, $year['year_id']])->fetchAll(PDO::FETCH_ASSOC);
        $out = [];
        foreach ($works as $w) {
            $s = $out[(int) $w['subject_id']] ?? ['subject' => $w['subject_name'], 'approved' => 0, 'waiting' => 0, 'scores' => [], 'mean' => null];
            if ($w['review_state'] === 'approved') {
                ++$s['approved'];
                foreach (grade_current_scores($db, (int) $w['work_id'])['points'] as $points) {
                    if ($points !== null) {
                        $s['scores'][] = grade_percent($points, (string) $w['max_points']);
                    }
                }
            } else {
                ++$s['waiting'];
            }
            $out[(int) $w['subject_id']] = $s;
        }
        foreach ($out as &$s) {
            $n = count($s['scores']);
            $s['count'] = $n;
            $s['mean'] = $n >= REPORT_MIN_GROUP ? round(array_sum($s['scores']) / $n, 1) : null;
            $s['small'] = $n > 0 && $n < REPORT_MIN_GROUP;
            unset($s['scores']);
        }
        unset($s);
        return array_values($out);
    });
}

/** "97%" (whole percent) of a rate, or null. */
function report_rate_label(?float $rate): ?string
{
    return $rate === null ? null : (string) round($rate * 100) . '%';
}
