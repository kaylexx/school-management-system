<?php
declare(strict_types=1);

/*
 * V2-13 (Claude): class work and grades, with Principal review and controlled publication (migration 044;
 * owner decision 2026-12-18). Shared contract with Codex's Parent and Student portals:
 * grade_published_for_student() is the only read of grades for families, and it returns published work only.
 *
 * Workflow of one piece of work (an "assignment" on T-05):
 *   draft      the teacher of the class and subject creates it, changes it and saves scores (append-only
 *              revisions; a save based on an older revision is refused as "changed");
 *   submitted  the teacher sends complete scores for review; the teacher can no longer change them;
 *              the Principal returns it (with a reason, back to draft) or approves it;
 *   approved   final. The grading scale in force is fixed with the work (id and a copy of the bands);
 *              a score changes only through a Principal correction with a reason (a new revision);
 *   published  approved work the Principal released; families read it. Publication can be withdrawn.
 * Percentages and letters are calculated here, never stored per score. Without an approved scale only the
 * percentage is shown (IB-45). Nothing here sends a message.
 */

require_once __DIR__ . '/principal_timetable.php';
require_once __DIR__ . '/academic_setup.php';

const GRADE_WORK_TYPES = ['homework' => 'Homework', 'quiz' => 'Quiz', 'exam' => 'Exam', 'project' => 'Project', 'challenge' => 'Challenge', 'review' => 'Review'];

/** A refused grade form; $field names the input the message belongs to. */
final class GradeInputInvalid extends InvalidArgumentException
{
    public function __construct(public readonly string $field, string $message)
    {
        parent::__construct($message);
    }
}

function grade_today(): string
{
    return timetable_today();
}

/** "46.5" style points, without trailing zeros. */
function grade_points_label(?string $points): string
{
    return $points === null ? '' : rtrim(rtrim(number_format((float) $points, 2, '.', ''), '0'), '.');
}

/** Percentage (one decimal) of points out of max, or null without a score. */
function grade_percent(?string $points, string $max): ?float
{
    return $points === null ? null : round((float) $points / (float) $max * 100, 1);
}

/** Letter of a percentage on a scale (bands label => lowest percentage), highest band first; null without a scale. */
function grade_letter(?float $percent, ?array $bands): ?string
{
    if ($percent === null || $bands === null || $bands === []) {
        return null;
    }
    arsort($bands);
    foreach ($bands as $label => $from) {
        if ($percent >= (float) $from) {
            return (string) $label;
        }
    }
    return null;
}

/** The grading scale in force for the work's school and year on $day, or null (percentage only). */
function grade_scale_for(PDO $db, array $work, string $day): ?array
{
    $org = (int) school_query($db, 'SELECT organization_id FROM academic_year WHERE year_id=?', [$work['year_id']])->fetchColumn();
    $scale = academic_scale_for_scope($db, $org, (int) $work['school_id'], (int) $work['year_id'], $day);
    if ($scale === null) {
        return null;
    }
    $bands = json_decode((string) $scale['bands'], true);
    return is_array($bands) && $bands !== [] ? ['scale_id' => (int) $scale['scale_id'], 'bands' => $bands] : null;
}

/** Bands used for a work: fixed at approval, otherwise the scale in force today (a preview). */
function grade_bands(PDO $db, array $work): ?array
{
    if ($work['scale_bands'] !== null) {
        $bands = json_decode((string) $work['scale_bands'], true);
        return is_array($bands) ? $bands : null;
    }
    return grade_scale_for($db, $work, grade_today())['bands'] ?? null;
}

/** True when $teacher may grade $subject in $class at $school on $day (current assignment, verified active staff). */
function grade_teacher_may(PDO $db, int $teacher, int $school, int $class, int $subject, string $day): bool
{
    return (bool) school_query($db, 'SELECT 1 FROM teacher_assignment a JOIN usertable u ON u.userID=a.teacher_id
        WHERE a.teacher_id=? AND a.school_id=? AND a.class_id=? AND a.subject_id=? AND a.first_day<=? AND (a.last_day IS NULL OR a.last_day>=?)
          AND ' . timetable_teacher_sql(), [$teacher, $school, $class, $subject, $day, $day, ...timetable_teacher_params($school, $day)])->fetchColumn();
}

/** Classes and subjects the teacher grades today: [['class_id','class_name','subject_id','subject_name']]. */
function grade_teacher_classes(PDO $db, int $teacher, int $school): array
{
    $day = grade_today();
    return school_query($db, 'SELECT DISTINCT a.class_id, c.class_name, a.subject_id, s.subject_name
        FROM teacher_assignment a JOIN academic_class c ON c.class_id=a.class_id AND c.archived_at IS NULL
        JOIN academic_subject_catalogue s ON s.subject_id=a.subject_id JOIN usertable u ON u.userID=a.teacher_id
        WHERE a.teacher_id=? AND a.school_id=? AND a.first_day<=? AND (a.last_day IS NULL OR a.last_day>=?) AND ' . timetable_teacher_sql() . '
        ORDER BY c.class_name, s.subject_name', [$teacher, $school, $day, $day, ...timetable_teacher_params($school, $day)])->fetchAll(PDO::FETCH_ASSOC);
}

function grade_event(PDO $db, int $work, int $actor, string $kind, array $detail = []): void
{
    school_query($db, 'INSERT INTO grade_work_event(work_id,actor_id,kind,detail,occurred_at) VALUES (?,?,?,?,UTC_TIMESTAMP(6))',
        [$work, $actor, $kind, json_encode($detail, JSON_THROW_ON_ERROR)]);
}

/** The work row (locked when $lock), refused when it is not at $school. */
function grade_work_row(PDO $db, int $work, int $school, bool $lock = false): array
{
    $row = school_query($db, 'SELECT w.*, c.class_name, s.subject_name FROM grade_work w JOIN academic_class c ON c.class_id=w.class_id
        JOIN academic_subject_catalogue s ON s.subject_id=w.subject_id WHERE w.work_id=? AND w.school_id=?' . ($lock ? ' FOR UPDATE' : ''), [$work, $school])->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new SchoolScopeDenied();
    }
    return $row;
}

/** Teacher check for a work: active verified teacher with a current assignment to its class and subject. */
function grade_assert_teacher(PDO $db, array $context, array $work): void
{
    if (!grade_teacher_may($db, (int) $context['viewer']['userID'], (int) $context['school'], (int) $work['class_id'], (int) $work['subject_id'], grade_today())) {
        throw new SchoolScopeDenied();
    }
}

function grade_assert_principal(PDO $db, array $context): void
{
    verified_record_scope($db, (int) $context['viewer']['userID'], ROLE_PRINCIPAL, (int) $context['school']);
    if (!school_query($db, 'SELECT 1 FROM usertable WHERE userID=? AND account_disabled=0', [(int) $context['viewer']['userID']])->fetchColumn()) {
        throw new SchoolScopeDenied();
    }
}

/** Validated work fields from the T-05 panel. */
function grade_work_input(PDO $db, int $school, array $input): array
{
    $title = $input['title'] ?? null;
    if (!is_string($title) || trim($title) === '' || mb_strlen(trim($title), 'UTF-8') > 120) {
        throw new GradeInputInvalid('title', 'Give the assignment a title of up to 120 characters.');
    }
    $type = $input['type'] ?? null;
    if (!is_string($type) || !isset(GRADE_WORK_TYPES[$type])) {
        throw new GradeInputInvalid('type', 'Choose a type.');
    }
    $class = auth_positive_id($input['class'] ?? null);
    if ($class === null) {
        throw new GradeInputInvalid('class', 'Choose a class.');
    }
    $rawDue = $input['due'] ?? null;
    $due = is_string($rawDue) ? DateTimeImmutable::createFromFormat('!m/d/Y', trim($rawDue)) : false;
    if ($due === false || $due->format('m/d/Y') !== trim((string) $rawDue)) {
        throw new GradeInputInvalid('due', 'Enter the due date as MM/DD/YYYY.');
    }
    $due = $due->format('Y-m-d');
    $max = is_string($input['max'] ?? null) ? trim($input['max']) : '';
    if (preg_match('/^\d{1,4}(\.\d{1,2})?$/', $max) !== 1 || (float) $max <= 0 || (float) $max > 1000) {
        throw new GradeInputInvalid('max', 'Enter maximum points from 0.01 to 1,000.');
    }
    $share = is_string($input['share'] ?? null) ? trim($input['share']) : '';
    if ($share !== '' && (preg_match('/^\d{1,3}(\.\d{1,2})?$/', $share) !== 1 || (float) $share > 100)) {
        throw new GradeInputInvalid('share', 'Enter a share from 0 to 100 %, or leave it empty.');
    }
    $instructions = is_string($input['instructions'] ?? null) ? trim($input['instructions']) : '';
    if (mb_strlen($instructions, 'UTF-8') > 2000) {
        throw new GradeInputInvalid('instructions', 'Keep the instructions to 2,000 characters.');
    }
    $year = timetable_year($db, $school, grade_today());
    if ($year === null) {
        throw new SchoolStateConflict('The school year is not set up yet, so work cannot be created.');
    }
    if ($due < $year['begins'] || $due > $year['ends']) {
        throw new GradeInputInvalid('due', 'The due date must be inside this school year (' . (new DateTimeImmutable($year['begins']))->format('m/d/Y')
            . ' to ' . (new DateTimeImmutable($year['ends']))->format('m/d/Y') . ').');
    }
    $term = school_query($db, 'SELECT term_id FROM academic_term WHERE year_id=? AND ? BETWEEN begins AND ends ORDER BY begins LIMIT 1', [$year['year_id'], $due])->fetchColumn();
    return ['title' => trim($title), 'type' => $type, 'class' => $class, 'due' => $due, 'max' => $max, 'share' => $share === '' ? null : $share,
        'instructions' => $instructions === '' ? null : $instructions, 'year' => (int) $year['year_id'], 'term' => $term === false ? null : (int) $term];
}

/** T-05 Create assignment. $input['subject'] names the subject; the teacher must teach it in the class. Returns the work id. */
function grade_work_create(PDO $db, array $context, array $input): int
{
    $teacher = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$teacher], static function () use ($db, $teacher, $school, $input): int {
        $data = grade_work_input($db, $school, $input);
        $subject = auth_positive_id($input['subject'] ?? null);
        if ($subject === null || !grade_teacher_may($db, $teacher, $school, $data['class'], $subject, grade_today())) {
            throw new GradeInputInvalid('class', 'You can create work only for a class and subject you teach.');
        }
        school_query($db, 'INSERT INTO grade_work(school_id,year_id,term_id,class_id,subject_id,title,work_type,due_day,max_points,term_share,instructions,created_by,created_at)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP(6))', [$school, $data['year'], $data['term'], $data['class'], $subject, $data['title'], $data['type'],
            $data['due'], $data['max'], $data['share'], $data['instructions'], $teacher]);
        $work = (int) $db->lastInsertId();
        grade_event($db, $work, $teacher, 'create', ['title' => $data['title'], 'max' => $data['max']]);
        return $work;
    });
}

/** T-05 Edit: only while a draft; the class stays; the maximum cannot change once a score is saved. */
function grade_work_update(PDO $db, array $context, int $workId, array $input): void
{
    $teacher = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    school_transaction($db, [$teacher], static function () use ($db, $teacher, $school, $workId, $input): void {
        $work = grade_work_row($db, $workId, $school, true);
        grade_assert_teacher($db, ['viewer' => ['userID' => $teacher], 'school' => $school], $work);
        if ($work['review_state'] !== 'draft' || $work['closed_at'] !== null) {
            throw new SchoolStateConflict('This work was sent for review, so it cannot be changed.');
        }
        $data = grade_work_input($db, $school, $input + ['class' => (string) $work['class_id']]);
        if ($data['class'] !== (int) $work['class_id']) {
            throw new GradeInputInvalid('class', 'The class of existing work cannot change. Create new work for another class.');
        }
        $scored = (bool) school_query($db, 'SELECT 1 FROM grade_score WHERE work_id=? AND points IS NOT NULL LIMIT 1', [$workId])->fetchColumn();
        if ($scored && (float) $data['max'] !== (float) $work['max_points']) {
            throw new GradeInputInvalid('max', 'The maximum points cannot change after grading has started.');
        }
        school_query($db, 'UPDATE grade_work SET title=?, work_type=?, due_day=?, term_id=?, max_points=?, term_share=?, instructions=? WHERE work_id=?',
            [$data['title'], $data['type'], $data['due'], $data['term'], $data['max'], $data['share'], $data['instructions'], $workId]);
        grade_event($db, $workId, $teacher, 'change', ['title' => $data['title'], 'max' => $data['max']]);
    });
}

/** Students of the work: the verified class roster on the due day (or today, when the due day is later). */
function grade_work_roster(PDO $db, array $work): array
{
    $day = min($work['due_day'], grade_today());
    $zone = timetable_zone();
    try {
        // Today: who is in the class now; an earlier due day: who was in it at the end of that day.
        $at = $day === grade_today() ? new DateTimeImmutable('now', $zone) : new DateTimeImmutable($day . ' 23:59:59', $zone);
        $roster = academic_class_roster_on($db, (int) $work['school_id'], (int) $work['class_id'], $day, $at);
    } catch (Throwable) {
        $roster = [];
    }
    if ($roster === []) {
        return [];
    }
    $ids = array_map('intval', array_column($roster, 'student_id'));
    $marks = implode(',', array_fill(0, count($ids), '?'));
    return school_query($db, "SELECT userID AS student_id, firstName AS first_name, surName AS last_name FROM usertable WHERE userID IN ($marks)
        ORDER BY surName, firstName, userID", $ids)->fetchAll(PDO::FETCH_ASSOC);
}

/** Latest revision number and its points by student. */
function grade_current_scores(PDO $db, int $work): array
{
    $rev = school_query($db, 'SELECT revision_id, revision_no, change_kind, changed_at FROM grade_score_revision WHERE work_id=? ORDER BY revision_no DESC LIMIT 1', [$work])->fetch(PDO::FETCH_ASSOC);
    if (!$rev) {
        return ['revision' => 0, 'points' => [], 'saved_at' => null];
    }
    $points = school_query($db, 'SELECT student_id, points FROM grade_score WHERE revision_id=?', [$rev['revision_id']])->fetchAll(PDO::FETCH_KEY_PAIR);
    return ['revision' => (int) $rev['revision_no'], 'points' => array_map(static fn($p): ?string => $p === null ? null : (string) $p, $points), 'saved_at' => $rev['changed_at']];
}

/** One work with its roster and results, for the teacher (T-04) or the Principal review page. */
function grade_work_detail(PDO $db, array $work): array
{
    $scores = grade_current_scores($db, (int) $work['work_id']);
    $bands = grade_bands($db, $work);
    $rows = [];
    foreach (grade_work_roster($db, $work) as $s) {
        $id = (int) $s['student_id'];
        $points = $scores['points'][$id] ?? null;
        $percent = grade_percent($points, (string) $work['max_points']);
        $rows[] = $s + ['points' => $points, 'percent' => $percent, 'letter' => grade_letter($percent, $bands)];
    }
    $scored = array_values(array_filter($rows, static fn(array $r): bool => $r['points'] !== null));
    return ['work' => $work, 'rows' => $rows, 'revision' => $scores['revision'], 'saved_at' => $scores['saved_at'], 'bands' => $bands,
        'scored' => count($scored), 'missing' => count($rows) - count($scored),
        'average' => $scored === [] ? null : round(array_sum(array_column($scored, 'percent')) / count($scored), 1),
        'history' => school_query($db, 'SELECT e.kind, e.detail, e.occurred_at, u.firstName AS first_name, u.surName AS last_name FROM grade_work_event e
            JOIN usertable u ON u.userID=e.actor_id WHERE e.work_id=? ORDER BY e.event_id DESC', [$work['work_id']])->fetchAll(PDO::FETCH_ASSOC)];
}

/** T-05 list for the teacher: work of the classes and subjects they teach, newest due first, with counts. */
function grade_teacher_works(PDO $db, array $context): array
{
    $teacher = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$teacher], static function () use ($db, $teacher, $school): array {
        $pairs = grade_teacher_classes($db, $teacher, $school);
        $out = [];
        foreach ($pairs as $p) {
            foreach (school_query($db, 'SELECT w.*, c.class_name, s.subject_name FROM grade_work w JOIN academic_class c ON c.class_id=w.class_id
                JOIN academic_subject_catalogue s ON s.subject_id=w.subject_id WHERE w.school_id=? AND w.class_id=? AND w.subject_id=? AND w.closed_at IS NULL',
                [$school, $p['class_id'], $p['subject_id']])->fetchAll(PDO::FETCH_ASSOC) as $w) {
                $d = grade_work_detail($db, $w);
                $out[] = $w + ['roster' => count($d['rows']), 'scored' => $d['scored'], 'missing' => $d['missing'], 'revision' => $d['revision'],
                    'returned' => grade_return_reason($d), 'average' => $d['average']];
            }
        }
        usort($out, static fn(array $a, array $b): int => [$b['due_day'], $b['work_id']] <=> [$a['due_day'], $a['work_id']]);
        return ['works' => $out, 'classes' => $pairs];
    });
}

/** The Principal's reason when the work's latest review step was a return to the teacher, else null. */
function grade_return_reason(array $detail): ?string
{
    foreach ($detail['history'] as $e) {
        if (in_array($e['kind'], ['submit', 'approve', 'publish', 'withdraw', 'correct'], true)) {
            return null;
        }
        if ($e['kind'] === 'return') {
            $d = json_decode((string) $e['detail'], true);
            return is_array($d) && is_string($d['reason'] ?? null) ? $d['reason'] : '';
        }
    }
    return null;
}

/** T-04 for the teacher. */
function grade_teacher_work(PDO $db, array $context, int $workId): array
{
    $teacher = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$teacher], static function () use ($db, $teacher, $school, $workId): array {
        $work = grade_work_row($db, $workId, $school);
        grade_assert_teacher($db, ['viewer' => ['userID' => $teacher], 'school' => $school], $work);
        return grade_work_detail($db, $work);
    });
}

/**
 * Validate posted points against the roster: every student of the roster, nothing else; '' is no score;
 * otherwise 0 up to the maximum with at most two decimals. Returns [student => ?string].
 */
function grade_points_input(array $rows, string $max, array $posted): array
{
    $ids = array_map(static fn(array $r): int => (int) $r['student_id'], $rows);
    $keys = array_map('intval', array_keys($posted));
    sort($ids);
    sort($keys);
    if ($ids === [] || $ids !== $keys) {
        throw new GradeInputInvalid('scores', 'The class list changed. Reload the page to see the current students.');
    }
    $out = [];
    foreach ($posted as $student => $value) {
        $value = is_string($value) ? trim($value) : null;
        if ($value === null) {
            throw new GradeInputInvalid('score_' . (int) $student, 'Enter a number.');
        }
        if ($value === '') {
            $out[(int) $student] = null;
            continue;
        }
        if (preg_match('/^\d{1,4}(\.\d{1,2})?$/', $value) !== 1 || (float) $value > (float) $max) {
            throw new GradeInputInvalid('score_' . (int) $student, 'Enter 0 to ' . grade_points_label($max) . '.');
        }
        $out[(int) $student] = number_format((float) $value, 2, '.', '');
    }
    return $out;
}

function grade_write_revision(PDO $db, int $work, int $actor, string $kind, int $base, array $points, ?string $reason): int
{
    $current = grade_current_scores($db, $work)['revision'];
    if ($current !== $base) {
        throw new SchoolStateConflict('changed');
    }
    school_query($db, 'INSERT INTO grade_score_revision(work_id,revision_no,change_kind,changed_by,changed_at,reason) VALUES (?,?,?,?,UTC_TIMESTAMP(6),?)',
        [$work, $base + 1, $kind, $actor, $reason]);
    $revision = (int) $db->lastInsertId();
    foreach ($points as $student => $p) {
        school_query($db, 'INSERT INTO grade_score(revision_id,work_id,student_id,points) VALUES (?,?,?,?)', [$revision, $work, $student, $p]);
    }
    return $base + 1;
}

/** T-04 Save grades: one save for the class, as a new draft revision. Returns ['revision','scored','missing','changed']. */
function grade_save_scores(PDO $db, array $context, int $workId, int $base, array $posted): array
{
    $teacher = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$teacher], static function () use ($db, $teacher, $school, $workId, $base, $posted): array {
        $work = grade_work_row($db, $workId, $school, true);
        grade_assert_teacher($db, ['viewer' => ['userID' => $teacher], 'school' => $school], $work);
        if ($work['review_state'] !== 'draft' || $work['closed_at'] !== null) {
            throw new SchoolStateConflict($work['review_state'] === 'approved' ? 'approved' : 'submitted');
        }
        $before = grade_current_scores($db, $workId)['points'];
        $points = grade_points_input(grade_work_roster($db, $work), (string) $work['max_points'], $posted);
        $revision = grade_write_revision($db, $workId, $teacher, 'draft', $base, $points, null);
        $changed = count(array_filter($points, static fn(?string $p, int $s): bool => ($before[$s] ?? null) !== $p, ARRAY_FILTER_USE_BOTH));
        grade_event($db, $workId, $teacher, 'save', ['revision' => $revision, 'changed' => $changed]);
        $scored = count(array_filter($points, static fn(?string $p): bool => $p !== null));
        return ['revision' => $revision, 'scored' => $scored, 'missing' => count($points) - $scored, 'changed' => $changed];
    });
}

/** The teacher sends the saved scores for review: every student needs a score (0 counts). */
function grade_submit(PDO $db, array $context, int $workId, int $revision): void
{
    $teacher = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    school_transaction($db, [$teacher], static function () use ($db, $teacher, $school, $workId, $revision): void {
        $work = grade_work_row($db, $workId, $school, true);
        grade_assert_teacher($db, ['viewer' => ['userID' => $teacher], 'school' => $school], $work);
        if ($work['review_state'] !== 'draft') {
            throw new SchoolStateConflict('submitted');
        }
        $d = grade_work_detail($db, $work);
        if ($d['revision'] !== $revision) {
            throw new SchoolStateConflict('changed');
        }
        if ($d['rows'] === [] || $d['missing'] > 0) {
            throw new GradeInputInvalid('scores', $d['missing'] === 1 ? '1 student has no score yet. Every student needs a score (0 counts) before review.'
                : $d['missing'] . ' students have no score yet. Every student needs a score (0 counts) before review.');
        }
        school_query($db, "UPDATE grade_work SET review_state='submitted', submitted_by=?, submitted_at=UTC_TIMESTAMP(6) WHERE work_id=?", [$teacher, $workId]);
        grade_event($db, $workId, $teacher, 'submit', ['revision' => $revision]);
    });
}

/** Principal: work waiting for review, and approved work not yet published, at the school. */
function grade_review_list(PDO $db, array $context): array
{
    $actor = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$actor], static function () use ($db, $school, $context): array {
        grade_assert_principal($db, $context);
        $rows = school_query($db, "SELECT w.*, c.class_name, s.subject_name, u.firstName AS teacher_first, u.surName AS teacher_last
            FROM grade_work w JOIN academic_class c ON c.class_id=w.class_id JOIN academic_subject_catalogue s ON s.subject_id=w.subject_id
            LEFT JOIN usertable u ON u.userID=w.submitted_by
            WHERE w.school_id=? AND w.closed_at IS NULL AND w.review_state IN ('submitted','approved')
            ORDER BY w.review_state='approved', w.submitted_at, w.work_id", [$school])->fetchAll(PDO::FETCH_ASSOC);
        return array_map(static function (array $w) use ($db): array {
            $d = grade_work_detail($db, $w);
            return $w + ['stage' => grade_stage($w), 'roster' => count($d['rows']), 'scored' => $d['scored'], 'average' => $d['average']];
        }, $rows);
    });
}

/** 'draft', 'submitted', 'approved', 'published' or 'withdrawn'. */
function grade_stage(array $work): string
{
    if ($work['review_state'] !== 'approved') {
        return $work['review_state'];
    }
    return $work['published_at'] === null ? 'approved' : ($work['withdrawn_at'] === null ? 'published' : 'withdrawn');
}

/** Principal review page of one work. */
function grade_principal_work(PDO $db, array $context, int $workId): array
{
    $actor = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$actor], static function () use ($db, $school, $workId, $context): array {
        grade_assert_principal($db, $context);
        $work = grade_work_row($db, $workId, $school);
        if ($work['review_state'] === 'draft' && $work['submitted_at'] === null) {
            // Drafts that were never sent stay with the teacher.
            throw new SchoolScopeDenied();
        }
        return grade_work_detail($db, $work) + ['stage' => grade_stage($work)];
    });
}

/** Principal actions: 'return' (reason), 'approve' (revision), 'publish', 'withdraw' (reason). */
function grade_review(PDO $db, array $context, int $workId, string $action, array $input = []): void
{
    $actor = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    school_transaction($db, [$actor], static function () use ($db, $actor, $school, $workId, $action, $input, $context): void {
        grade_assert_principal($db, $context);
        $work = grade_work_row($db, $workId, $school, true);
        $reason = static function () use ($input): string {
            $r = $input['reason'] ?? null;
            if (!is_string($r) || trim($r) === '' || mb_strlen(trim($r), 'UTF-8') > 240) {
                throw new GradeInputInvalid('reason', 'Give a reason of up to 240 characters.');
            }
            return trim($r);
        };
        if ((int) $work['created_by'] === $actor || (int) ($work['submitted_by'] ?? 0) === $actor) {
            throw new SchoolScopeDenied();
        }
        switch ($action) {
            case 'return':
                if ($work['review_state'] !== 'submitted') {
                    throw new SchoolStateConflict('Only work waiting for review can be returned.');
                }
                $why = $reason();
                school_query($db, "UPDATE grade_work SET review_state='draft', submitted_by=NULL, submitted_at=NULL WHERE work_id=?", [$workId]);
                grade_event($db, $workId, $actor, 'return', ['reason' => $why]);
                return;
            case 'approve':
                if ($work['review_state'] !== 'submitted') {
                    throw new SchoolStateConflict('Only work waiting for review can be approved.');
                }
                if (grade_current_scores($db, $workId)['revision'] !== (int) ($input['revision'] ?? -1)) {
                    throw new SchoolStateConflict('changed');
                }
                $scale = grade_scale_for($db, $work, min($work['due_day'], grade_today()));
                school_query($db, "UPDATE grade_work SET review_state='approved', approved_by=?, approved_at=UTC_TIMESTAMP(6), scale_id=?, scale_bands=? WHERE work_id=?",
                    [$actor, $scale['scale_id'] ?? null, $scale === null ? null : json_encode($scale['bands'], JSON_THROW_ON_ERROR), $workId]);
                grade_event($db, $workId, $actor, 'approve', ['revision' => (int) $input['revision'], 'scale' => $scale['scale_id'] ?? null]);
                return;
            case 'publish':
                if ($work['review_state'] !== 'approved' || ($work['published_at'] !== null && $work['withdrawn_at'] === null)) {
                    throw new SchoolStateConflict('Only approved work that is not published can be published.');
                }
                school_query($db, 'UPDATE grade_work SET published_by=?, published_at=UTC_TIMESTAMP(6), withdrawn_by=NULL, withdrawn_at=NULL WHERE work_id=?', [$actor, $workId]);
                grade_event($db, $workId, $actor, 'publish', []);
                return;
            case 'withdraw':
                if (grade_stage($work) !== 'published') {
                    throw new SchoolStateConflict('Only published work can be withdrawn.');
                }
                $why = $reason();
                school_query($db, 'UPDATE grade_work SET withdrawn_by=?, withdrawn_at=UTC_TIMESTAMP(6) WHERE work_id=?', [$actor, $workId]);
                grade_event($db, $workId, $actor, 'withdraw', ['reason' => $why]);
                return;
        }
        throw new InvalidArgumentException('Unknown review action.');
    });
}

/** Principal correction of one score of approved work: a new revision with a reason; published work shows it at once. */
function grade_correct(PDO $db, array $context, int $workId, int $student, mixed $points, mixed $reason, int $revision): void
{
    $actor = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    school_transaction($db, [$actor], static function () use ($db, $actor, $school, $workId, $student, $points, $reason, $revision, $context): void {
        grade_assert_principal($db, $context);
        $work = grade_work_row($db, $workId, $school, true);
        if ($work['review_state'] !== 'approved') {
            throw new SchoolStateConflict('Only approved work is corrected here. Work in review is returned to the teacher instead.');
        }
        if (!is_string($reason) || trim($reason) === '' || mb_strlen(trim($reason), 'UTF-8') > 240) {
            throw new GradeInputInvalid('reason', 'Give a reason of up to 240 characters.');
        }
        $current = grade_current_scores($db, $workId);
        if (!array_key_exists($student, $current['points'])) {
            throw new SchoolScopeDenied();
        }
        $all = array_map(static fn(?string $p): string => $p ?? '', $current['points']);
        $all[$student] = is_string($points) ? $points : '';
        $rows = array_map(static fn(int $s): array => ['student_id' => $s], array_keys($current['points']));
        $new = grade_points_input($rows, (string) $work['max_points'], $all);
        if ($new[$student] === null) {
            throw new GradeInputInvalid('score_' . $student, 'Enter 0 to ' . grade_points_label((string) $work['max_points']) . '.');
        }
        if ($new[$student] === $current['points'][$student]) {
            throw new GradeInputInvalid('score_' . $student, 'The new score is the same as the saved one.');
        }
        $no = grade_write_revision($db, $workId, $actor, 'correction', $revision, $new, trim($reason));
        grade_event($db, $workId, $actor, 'correct', ['revision' => $no, 'student' => $student, 'from' => $current['points'][$student], 'to' => $new[$student], 'reason' => trim($reason)]);
    });
}

/**
 * Shared read for Codex's Parent and Student portals (F-04, S-04): published, not withdrawn work of the
 * student, with points, percentage and letter on the scale fixed at approval. The caller has already
 * checked that the viewer may read this student's released records (family authority, V2-09/V2-10);
 * this function adds no access of its own and returns nothing unpublished.
 */
function grade_published_for_student(PDO $db, int $student, ?int $year = null, ?int $school = null): array
{
    $rows = school_query($db, 'SELECT w.work_id, w.subject_id, w.title, w.instructions, w.work_type, w.due_day, w.max_points, w.term_share, w.term_id, w.year_id, w.scale_bands,
            w.published_at, c.class_name, s.subject_name, g.points
        FROM grade_work w JOIN academic_class c ON c.class_id=w.class_id JOIN academic_subject_catalogue s ON s.subject_id=w.subject_id
        JOIN grade_score_revision r ON r.work_id=w.work_id AND r.revision_no=(SELECT MAX(x.revision_no) FROM grade_score_revision x WHERE x.work_id=w.work_id)
        JOIN grade_score g ON g.revision_id=r.revision_id AND g.student_id=?
        WHERE w.review_state=\'approved\' AND w.published_at<=UTC_TIMESTAMP(6) AND w.withdrawn_at IS NULL AND w.closed_at IS NULL'
        . ($year !== null ? ' AND w.year_id=?' : '') . ($school !== null ? ' AND w.school_id=?' : '')
        . ' ORDER BY w.due_day DESC, w.work_id DESC',
        [$student, ...($year !== null ? [$year] : []), ...($school !== null ? [$school] : [])])->fetchAll(PDO::FETCH_ASSOC);
    return array_map(static function (array $r): array {
        $bands = $r['scale_bands'] !== null ? json_decode((string) $r['scale_bands'], true) : null;
        $points = $r['points'] === null ? null : (string) $r['points'];
        $percent = grade_percent($points, (string) $r['max_points']);
        unset($r['scale_bands']);
        return ['points' => $points, 'percent' => $percent, 'letter' => grade_letter($percent, is_array($bands) ? $bands : null)] + $r;
    }, $rows);
}

/**
 * The status chip of a work for lists (T-05, Principal Grades): kind and label. $w needs review_state,
 * published_at, withdrawn_at, and for drafts scored, missing and returned (from grade_teacher_works()).
 */
function grade_work_status(array $w): array
{
    return match (grade_stage($w)) {
        'published' => ['kind' => 'success', 'label' => 'Published'],
        'withdrawn' => ['kind' => 'neutral', 'label' => 'Withdrawn'],
        'approved' => ['kind' => 'success', 'label' => 'Approved'],
        'submitted' => ['kind' => 'info', 'label' => 'In review'],
        default => match (true) {
            ($w['returned'] ?? null) !== null => ['kind' => 'warning', 'label' => 'Returned'],
            (int) ($w['scored'] ?? 0) === 0 => ['kind' => 'info', 'label' => 'Open'],
            (int) ($w['missing'] ?? 0) > 0 => ['kind' => 'warning', 'label' => $w['missing'] . ' to grade'],
            default => ['kind' => 'neutral', 'label' => 'Ready to send'],
        },
    };
}

/** "4 Dec" as the frames write due days; "4 December 2026" with $long. */
function grade_day_label(string $day, bool $long = false): string
{
    return (new DateTimeImmutable($day))->format($long ? 'j F Y' : 'j M');
}

/** "92%" or "92.5%"; '' without a score. */
function grade_percent_label(?float $percent): string
{
    return $percent === null ? '' : rtrim(rtrim(number_format($percent, 1, '.', ''), '0'), '.') . '%';
}

/** What a history event says, for T-04 Results and the Principal review page. */
function grade_event_label(array $e): string
{
    $d = json_decode((string) $e['detail'], true);
    $d = is_array($d) ? $d : [];
    return match ($e['kind']) {
        'create' => 'Created',
        'change' => 'Details changed',
        'save' => 'Scores saved' . (isset($d['changed']) ? ' (' . (int) $d['changed'] . ((int) $d['changed'] === 1 ? ' change)' : ' changes)') : ''),
        'submit' => 'Sent for review',
        'return' => 'Returned to the teacher: ' . ($d['reason'] ?? ''),
        'approve' => 'Approved' . (($d['scale'] ?? null) === null ? ' without an approved grading scale' : ' on the approved grading scale'),
        'publish' => 'Published to families',
        'withdraw' => 'Publication withdrawn: ' . ($d['reason'] ?? ''),
        'correct' => 'Score corrected from ' . grade_points_label(isset($d['from']) ? (string) $d['from'] : null) . ' to ' . grade_points_label(isset($d['to']) ? (string) $d['to'] : null) . ': ' . ($d['reason'] ?? ''),
        'close' => 'Closed',
        default => ucfirst((string) $e['kind']),
    };
}
