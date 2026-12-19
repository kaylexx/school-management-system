<?php
declare(strict_types=1);

/*
 * V2-13 grades (044): class work, score revisions, Principal review, publication and corrections, on the
 * synthetic V2-08 timetable fixture in baltimoreschool_dev only (shared lock). Everything is removed at the end.
 */

require_once __DIR__ . '/fixtures/dev_database_lock.php';
require_once __DIR__ . '/../../portal/lib/db.php';
require_once __DIR__ . '/../../portal/lib/grade_work.php';
require_once __DIR__ . '/fixtures/timetable_fixture.php';

if (app_env() !== 'local' || config('db.name') !== DEV_DATABASE_NAME
    || !in_array(config('db.host'), ['localhost', '127.0.0.1', '::1'], true)
    || config('notify.driver') !== 'log' || config('notify.live_enabled') !== false) {
    fwrite(STDERR, 'Synthetic local environment required.' . PHP_EOL);
    exit(1);
}
$db = db();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== DEV_DATABASE_NAME) {
    exit(1);
}
if (is_file(app_root() . '/storage/dev/timetable-preview.json')) {
    fwrite(STDERR, 'Preview data is loaded: run tools/timetable_preview_dev.php down first.' . PHP_EOL);
    exit(1);
}
if (($loaded = bs2_fixture_loaded_preview($db)) !== null) {
    echo "SKIP preview data '$loaded' is loaded in the shared dev database (possibly from another worktree); its bell periods and review queue would change the results.\n";
    exit(0);
}
$passed = 0;
$check = static function (bool $ok, string $label) use (&$passed): void {
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . PHP_EOL;
    if (!$ok) {
        throw new RuntimeException('Test assertion failed.');
    }
    ++$passed;
};
/** 'field:<name>' for a form error, the conflict message for a state conflict, the class name otherwise, or 'none'. */
$raises = static function (callable $fn): string {
    try {
        $fn();
    } catch (GradeInputInvalid $e) {
        return 'field:' . $e->field;
    } catch (SchoolStateConflict $e) {
        return $e->getMessage();
    } catch (Throwable $e) {
        return get_class($e);
    }
    return 'none';
};
$id = static fn(string $email): int => (int) school_query($db, 'SELECT userID FROM usertable WHERE email=?', [$email])->fetchColumn();

$f = null;
$scale = null;
$exit = 0;
try {
    $principal = $id('qa-principal@example.test');
    $teacher = $id('qa-teacher@example.test');
    $other = $id('teacher1@example.test');
    $school = (int) (school_current_period($db, 'principal', $principal)['school_id'] ?? 0);
    if (!$principal || !$teacher || !$other || !$school) {
        throw new RuntimeException('Provision the persistent QA identities first.');
    }
    $tag = 'v213-' . bin2hex(random_bytes(4));
    $f = bs2_fixture_timetable($db, $school, $principal, [$teacher, $other], ['7A' => 3, '7B' => 2], $tag);
    if ($f === null) {
        echo "SKIP a current year without the fixture's day, or too few synthetic students\n";
        exit(0);
    }
    $today = grade_today();
    $us = static fn(string $day): string => (new DateTimeImmutable($day))->format('m/d/Y');
    $c7a = $f['classes']['7A']['id'];
    $c7b = $f['classes']['7B']['id'];
    $science = $f['subjects']['Science'];
    $math = $f['subjects']['Math'];
    $pctx = ['viewer' => ['userID' => $principal], 'school' => $school];
    $tctx = ['viewer' => ['userID' => $teacher], 'school' => $school];
    $octx = ['viewer' => ['userID' => $other], 'school' => $school];
    timetable_assign($db, $pctx, $teacher, $science, [$c7a], $today, timetable_version($db, $school));
    timetable_assign($db, $pctx, $other, $math, [$c7a, $c7b], $today, timetable_version($db, $school));
    $form = static fn(array $x = []): array => $x + ['title' => 'Homework 2', 'type' => 'homework', 'class' => (string) $c7a, 'subject' => (string) $science,
        'due' => $us($today), 'max' => '50', 'share' => '', 'instructions' => 'Read chapter 4 (fictional).'];

    // Work (T-05): only for a class and subject the teacher teaches; fields checked.
    $check($raises(static fn() => grade_work_create($db, $tctx, $form(['subject' => (string) $math]))) === 'field:class'
        && $raises(static fn() => grade_work_create($db, $tctx, $form(['class' => (string) $c7b]))) === 'field:class',
        'a teacher creates work only for a class and subject they teach');
    $check($raises(static fn() => grade_work_create($db, $tctx, $form(['title' => ' ']))) === 'field:title'
        && $raises(static fn() => grade_work_create($db, $tctx, $form(['max' => '0']))) === 'field:max'
        && $raises(static fn() => grade_work_create($db, $tctx, $form(['max' => '1001']))) === 'field:max'
        && $raises(static fn() => grade_work_create($db, $tctx, $form(['share' => '101']))) === 'field:share'
        && $raises(static fn() => grade_work_create($db, $tctx, $form(['due' => '2099-01-01']))) === 'field:due'
        && $raises(static fn() => grade_work_create($db, $tctx, $form(['type' => 'essay']))) === 'field:type',
        'title, type, due date, maximum points and share are checked');
    $work = grade_work_create($db, $tctx, $form());
    $list = grade_teacher_works($db, $tctx);
    $check(count($list['works']) === 1 && (int) $list['works'][0]['work_id'] === $work && $list['works'][0]['roster'] === 3 && $list['works'][0]['missing'] === 3,
        'the work is listed with its class roster and nothing graded yet');
    $check($raises(static fn() => grade_teacher_work($db, $octx, $work)) === SchoolScopeDenied::class
        && $raises(static fn() => grade_save_scores($db, $octx, $work, 0, [])) === SchoolScopeDenied::class,
        'another teacher (math in the same class) cannot open or grade science work');

    // Scores (T-04): one save for the class, revisions, limits.
    $view = grade_teacher_work($db, $tctx, $work);
    [$s0, $s1, $s2] = array_map(static fn(array $r): int => (int) $r['student_id'], $view['rows']);
    $check($raises(static fn() => grade_save_scores($db, $tctx, $work, 0, [$s0 => '51', $s1 => '', $s2 => ''])) === 'field:score_' . $s0
        && $raises(static fn() => grade_save_scores($db, $tctx, $work, 0, [$s0 => '-1', $s1 => '', $s2 => ''])) === 'field:score_' . $s0
        && $raises(static fn() => grade_save_scores($db, $tctx, $work, 0, [$s0 => '4.555', $s1 => '', $s2 => ''])) === 'field:score_' . $s0
        && $raises(static fn() => grade_save_scores($db, $tctx, $work, 0, [$s0 => '40', $s1 => ''])) === 'field:scores',
        'a score above the maximum, below zero or with three decimals, and a save without every student, are refused');
    $first = grade_save_scores($db, $tctx, $work, 0, [$s0 => '46', $s1 => '0', $s2 => '']);
    $check($first === ['revision' => 1, 'scored' => 2, 'missing' => 1, 'changed' => 2], 'a draft saves the class at once; zero is a score, empty is no score');
    $check($raises(static fn() => grade_save_scores($db, $tctx, $work, 0, [$s0 => '45', $s1 => '0', $s2 => ''])) === 'changed',
        'a save based on an older revision is refused as "changed"');
    $check($raises(static fn() => grade_submit($db, $tctx, $work, 1)) === 'field:scores', 'work with a student without a score cannot be sent for review');
    $check($raises(static fn() => grade_work_update($db, $tctx, $work, $form(['max' => '60']))) === 'field:max', 'the maximum cannot change once grading started');
    grade_work_update($db, $tctx, $work, $form(['title' => 'Homework 2b']));
    grade_save_scores($db, $tctx, $work, 1, [$s0 => '46', $s1 => '0', $s2 => '38.5']);
    $view = grade_teacher_work($db, $tctx, $work);
    $byStudent = array_column($view['rows'], null, 'student_id');
    $check($view['revision'] === 2 && $byStudent[$s0]['percent'] === 92.0 && $byStudent[$s2]['percent'] === 77.0 && $byStudent[$s1]['percent'] === 0.0,
        'the server calculates the percentage from the points and the maximum');
    $check($raises(static fn() => grade_principal_work($db, $pctx, $work)) === SchoolScopeDenied::class
        && grade_published_for_student($db, $s0) === [], 'a draft is not shown to the principal or to families');
    grade_submit($db, $tctx, $work, 2);
    $check($raises(static fn() => grade_save_scores($db, $tctx, $work, 2, [$s0 => '40', $s1 => '0', $s2 => '38.5'])) === 'submitted'
        && $raises(static fn() => grade_work_update($db, $tctx, $work, $form())) !== 'none', 'once sent for review the teacher can no longer change it');

    // Principal review: return, approve, publish, correct, withdraw.
    $queue = grade_review_list($db, $pctx);
    $check(count($queue) === 1 && $queue[0]['stage'] === 'submitted', 'the principal sees the work waiting for review');
    $check($raises(static fn() => grade_review($db, $tctx, $work, 'approve', ['revision' => 2])) === SchoolScopeDenied::class
        && $raises(static fn() => grade_review_list($db, $tctx)) === SchoolScopeDenied::class, 'a teacher cannot review or approve');
    $check($raises(static fn() => grade_review($db, $pctx, $work, 'return', ['reason' => ''])) === 'field:reason', 'returning needs a reason');
    grade_review($db, $pctx, $work, 'return', ['reason' => 'Check the score of the third student (fictional).']);
    $check(grade_teacher_work($db, $tctx, $work)['work']['review_state'] === 'draft', 'returned work is a draft again for the teacher');
    grade_save_scores($db, $tctx, $work, 2, [$s0 => '46', $s1 => '0', $s2 => '39']);
    grade_submit($db, $tctx, $work, 3);
    $check($raises(static fn() => grade_review($db, $pctx, $work, 'approve', ['revision' => 2])) === 'changed', 'approving an older revision is refused');
    $check($raises(static fn() => grade_review($db, $pctx, $work, 'publish')) !== 'none', 'work cannot be published before it is approved');
    // An approved scale, when the fixture made its own year (an existing year's scale is never touched).
    if ($f['year']['created']) {
        school_query($db, 'INSERT INTO academic_grading_scale(year_id,school_id,bands,approval_ref,effective_on,approved_at) VALUES (?,NULL,?,?,?,UTC_TIMESTAMP(6))',
            [$f['year']['year_id'], json_encode(['A' => 90, 'B' => 80, 'C' => 70, 'D' => 60, 'F' => 0]), 'qa-scale:' . $tag, (new DateTimeImmutable($today))->modify('-30 days')->format('Y-m-d')]);
        $scale = (int) $db->lastInsertId();
    }
    grade_review($db, $pctx, $work, 'approve', ['revision' => 3]);
    $approved = grade_principal_work($db, $pctx, $work);
    $letters = array_column($approved['rows'], 'letter', 'student_id');
    if ($scale !== null) {
        $check((int) $approved['work']['scale_id'] === $scale && $letters[$s0] === 'A' && $letters[$s2] === 'C' && $letters[$s1] === 'F',
            'approval fixes the scale in force; letters come from it (92% A, 78% C, 0% F)');
        school_query($db, 'UPDATE academic_grading_scale SET bands=? WHERE scale_id=?', [json_encode(['A' => 95, 'B' => 85, 'C' => 75, 'F' => 0]), $scale]);
        $check(array_column(grade_principal_work($db, $pctx, $work)['rows'], 'letter', 'student_id')[$s0] === 'A',
            'a later change of the scale does not recalculate approved work');
    } else {
        echo 'SKIP scale checks: an existing current year is not changed by this test' . PHP_EOL;
        $check($letters[$s0] === null, 'without an approved scale only the percentage is shown');
    }
    $check($raises(static fn() => grade_save_scores($db, $tctx, $work, 3, [$s0 => '40', $s1 => '0', $s2 => '39'])) === 'approved',
        'approved work is read only for the teacher');
    $check(grade_published_for_student($db, $s0) === [], 'approved but unpublished work is not shown to families');
    grade_review($db, $pctx, $work, 'publish');
    $published = grade_published_for_student($db, $s0);
    $check(count($published) === 1 && $published[0]['points'] === '46.00' && $published[0]['percent'] === 92.0 && $published[0]['title'] === 'Homework 2b',
        'published work is shown to families with points and percentage');
    $check(grade_published_for_student($db, $principal) === [], 'nothing is shown for someone without a score');
    $check(count(grade_published_for_student($db,$s0,null,$school)) === 1
        && grade_published_for_student($db,$s0,null,0) === [],
        'the family read is limited to the verified school');
    // Corrections: reason, limits, history.
    $check($raises(static fn() => grade_correct($db, $pctx, $work, $s2, '41', '', 3)) === 'field:reason'
        && $raises(static fn() => grade_correct($db, $pctx, $work, $s2, '51', 'Typo.', 3)) === 'field:score_' . $s2
        && $raises(static fn() => grade_correct($db, $pctx, $work, $s2, '41', 'Typo.', 2)) === 'changed'
        && $raises(static fn() => grade_correct($db, $tctx, $work, $s2, '41', 'Typo.', 3)) === SchoolScopeDenied::class,
        'a correction needs a reason, a score within the maximum, the current revision and the principal');
    grade_correct($db, $pctx, $work, $s2, '41', 'Re-marked the last question (fictional).', 3);
    $after = grade_principal_work($db, $pctx, $work);
    $kinds = array_column($after['history'], 'kind');
    $check($after['revision'] === 4 && array_column($after['rows'], 'points', 'student_id')[$s2] === '41.00'
        && (string) school_query($db, 'SELECT points FROM grade_score g JOIN grade_score_revision r ON r.revision_id=g.revision_id WHERE r.work_id=? AND r.revision_no=3 AND g.student_id=?', [$work, $s2])->fetchColumn() === '39.00',
        'the correction is a new revision; the old score stays in the history');
    $check(array_diff(['create', 'change', 'save', 'submit', 'return', 'approve', 'publish', 'correct'], $kinds) === [], 'every step is in the audit trail');
    $check(grade_published_for_student($db, $s2)[0]['points'] === '41.00', 'families see the corrected score');
    $check($raises(static fn() => grade_review($db, $pctx, $work, 'withdraw', ['reason' => ''])) === 'field:reason', 'withdrawing needs a reason');
    grade_review($db, $pctx, $work, 'withdraw', ['reason' => 'Published to the wrong class (fictional).']);
    $check(grade_published_for_student($db, $s0) === [], 'withdrawn work is no longer shown to families');
    grade_review($db, $pctx, $work, 'publish');
    $check(count(grade_published_for_student($db, $s0)) === 1, 'withdrawn work can be published again');

    // An ended assignment closes the teacher's access.
    $aSci = (int) school_query($db, 'SELECT assignment_id FROM teacher_assignment WHERE teacher_id=? AND class_id=? AND subject_id=?', [$teacher, $c7a, $science])->fetchColumn();
    school_query($db, 'UPDATE teacher_assignment SET first_day=?, last_day=? WHERE assignment_id=?',
        [(new DateTimeImmutable($today))->modify('-10 days')->format('Y-m-d'), (new DateTimeImmutable($today))->modify('-1 day')->format('Y-m-d'), $aSci]);
    $check($raises(static fn() => grade_teacher_work($db, $tctx, $work)) === SchoolScopeDenied::class && grade_teacher_works($db, $tctx)['works'] === [],
        'after the assignment ends the teacher no longer reaches the work');
} catch (Throwable $error) {
    $exit = 1;
    fwrite(STDERR, get_class($error) . ': ' . $error->getMessage() . ' (' . basename($error->getFile()) . ':' . $error->getLine() . ')' . PHP_EOL);
} finally {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    if ($scale !== null) {
        school_query($db, 'UPDATE grade_work SET scale_id=NULL, scale_bands=NULL WHERE scale_id=?', [$scale]);
        school_query($db, 'DELETE FROM academic_grading_scale WHERE scale_id=?', [$scale]);
    }
    bs2_fixture_timetable_drop($db, $f);
    $left = (int) $db->query('SELECT COUNT(*) FROM grade_work')->fetchColumn() + (int) $db->query('SELECT COUNT(*) FROM grade_score')->fetchColumn();
    echo ($left === 0 ? 'PASS' : 'FAIL') . " grade fixtures removed ($left left)" . PHP_EOL;
    $exit = $left === 0 ? $exit : 1;
}
echo ($exit === 0 ? "$passed checks passed" : 'Stopped after ' . $passed . ' passing checks') . PHP_EOL;
exit($exit);
