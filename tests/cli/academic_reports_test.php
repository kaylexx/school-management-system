<?php
declare(strict_types=1);

/*
 * V2-14 academic reports (047): parts, comments, sending and versions, return, publishing many (all or none),
 * the fixed copy, a changed grade after sending and after publishing, withdrawal, family access and other
 * schools. Synthetic V2-08 fixture in baltimoreschool_dev only (shared lock); everything is removed at the end.
 */

require_once __DIR__ . '/fixtures/dev_database_lock.php';
require_once __DIR__ . '/../../portal/lib/db.php';
require_once __DIR__ . '/../../portal/lib/academic_reports.php';
require_once __DIR__ . '/fixtures/timetable_fixture.php';
require_once __DIR__ . '/fixtures/documents_fixture.php';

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
foreach (['timetable-preview.json', 'grades-preview.json', 'documents-preview.json', 'reports-preview.json'] as $state) {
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
    } catch (ReportInputInvalid $e) {
        return 'field:' . $e->field;
    } catch (GradeInputInvalid $e) {
        return 'grade:' . $e->field;
    } catch (SchoolStateConflict $e) {
        return $e->getMessage();
    } catch (Throwable $e) {
        return get_class($e);
    }
    return 'none';
};
$id = static fn(string $email): int => (int) school_query($db, 'SELECT userID FROM usertable WHERE email=?', [$email])->fetchColumn();

$f = null;
$family = [];
$exit = 0;
$floor = ['report' => (int) $db->query('SELECT COALESCE(MAX(report_id),0) FROM student_report')->fetchColumn()];
try {
    $principal = $id('qa-principal@example.test');
    $teacher = $id('qa-teacher@example.test');
    $other = $id('teacher1@example.test');
    $school = (int) (school_current_period($db, 'principal', $principal)['school_id'] ?? 0);
    if (!$principal || !$teacher || !$other || !$school) {
        throw new RuntimeException('Provision the persistent QA identities first.');
    }
    $tag = 'v214-' . bin2hex(random_bytes(4));
    $f = bs2_fixture_timetable($db, $school, $principal, [$teacher, $other], ['7A' => 3, '7B' => 2], $tag);
    if ($f === null) {
        echo "SKIP a current year without the fixture's day, or too few synthetic students\n";
        exit(0);
    }
    $today = grade_today();
    $term = null;
    foreach (report_terms($db, $school) as $t) {
        if ($t['begins'] <= $today && $t['ends'] >= $today) {
            $term = $t;
        }
    }
    if ($term === null) {
        echo "SKIP no term of the current year covers today\n";
        exit(0);
    }
    $termId = (int) $term['term_id'];
    $us = (new DateTimeImmutable($today))->format('m/d/Y');
    $c7a = $f['classes']['7A']['id'];
    $c7b = $f['classes']['7B']['id'];
    $science = $f['subjects']['Science'];
    $math = $f['subjects']['Math'];
    $pctx = ['viewer' => ['userID' => $principal], 'school' => $school];
    $tctx = ['viewer' => ['userID' => $teacher], 'school' => $school];
    $octx = ['viewer' => ['userID' => $other], 'school' => $school];
    timetable_assign($db, $pctx, $teacher, $science, [$c7a], $today, timetable_version($db, $school));
    timetable_assign($db, $pctx, $other, $math, [$c7a, $c7b], $today, timetable_version($db, $school));
    [$s0, $s1, $s2] = $f['classes']['7A']['students'];
    [$b0, $b1] = $f['classes']['7B']['students'];

    /** Approved work for a class and subject with the given points (null = no score). Returns the work id. */
    $work = static function (array $ctx, int $class, int $subject, string $max, ?string $share, array $points) use ($db, $pctx, $us): int {
        $w = grade_work_create($db, $ctx, ['title' => 'Quiz ' . bin2hex(random_bytes(2)), 'type' => 'quiz', 'class' => (string) $class, 'subject' => (string) $subject,
            'due' => $us, 'max' => $max, 'share' => $share ?? '', 'instructions' => '']);
        grade_save_scores($db, $ctx, $w, 0, array_map(static fn($p): string => $p ?? '', $points));
        grade_submit($db, $ctx, $w, 1);
        grade_review($db, $pctx, $w, 'approve', ['revision' => 1]);
        return $w;
    };

    // Results come from approved work only, never typed.
    $draft = grade_work_create($db, $tctx, ['title' => 'Draft work', 'type' => 'quiz', 'class' => (string) $c7a, 'subject' => (string) $science,
        'due' => $us, 'max' => '10', 'share' => '', 'instructions' => '']);
    grade_save_scores($db, $tctx, $draft, 0, [$s0 => '10', $s1 => '10', $s2 => '10']);
    $view = report_teacher_part($db, $tctx, $term, $c7a, $science);
    $check($view['state'] === 'draft' && $view['works'] === 0 && $view['counts'] === ['students' => 3, 'ready' => 0, 'no_result' => 3, 'no_comment' => 0],
        'draft grade work gives no result: only approved work counts');
    $w1 = $work($tctx, $c7a, $science, '50', '40', [$s0 => '45', $s1 => '30', $s2 => '20']);
    $w2 = $work($tctx, $c7a, $science, '20', '60', [$s0 => '20', $s1 => '10', $s2 => '0']);
    $r = report_results($db, $termId, $c7a, $science);
    // s0: 90% * 40 + 100% * 60 = 96; s1: 60*0.4+50*0.6 = 54; s2: 40*0.4 + 0 = 16.
    $check($r['works'] === 2 && $r['students'][$s0]['result'] === 96.0 && $r['students'][$s1]['result'] === 54.0 && $r['students'][$s2]['result'] === 16.0,
        'the result is weighted by term share when every piece has one (0 counts as a score)');
    $wm = $work($octx, $c7a, $math, '10', null, [$s0 => '8', $s1 => '5', $s2 => '5']);
    $wm2 = $work($octx, $c7a, $math, '40', '30', [$s0 => '20', $s1 => '20', $s2 => '40']);
    $rm = report_results($db, $termId, $c7a, $math);
    $check($rm['students'][$s0]['result'] === 65.0 && $rm['students'][$s1]['result'] === 50.0 && $rm['students'][$s2]['result'] === 75.0,
        'without a share on every piece the result is the plain mean of the percentages');

    // Who may prepare.
    $check($raises(static fn() => report_teacher_part($db, $octx, $term, $c7a, $science)) === SchoolScopeDenied::class
        && $raises(static fn() => report_teacher_part($db, $tctx, $term, $c7b, $science)) === SchoolScopeDenied::class
        && $raises(static fn() => report_save_comment($db, $octx, $term, $c7a, $science, $s0, 'x')) === SchoolScopeDenied::class,
        'only the teacher assigned to the class and subject prepares its part');
    $check($raises(static fn() => report_save_comment($db, $tctx, $term, $c7a, $science, $b0, 'x')) === SchoolScopeDenied::class,
        'a comment for a student outside the class is refused');
    $check($raises(static fn() => report_save_comment($db, $tctx, $term, $c7a, $science, $s0, str_repeat('a', 501))) === 'field:comment',
        'a comment longer than 500 characters is refused');
    report_save_comment($db, $tctx, $term, $c7a, $science, $s0, 'Works carefully in experiments (fictional).');
    report_save_comment($db, $tctx, $term, $c7a, $science, $s1, 'Asks good questions (fictional).');
    $view = report_teacher_part($db, $tctx, $term, $c7a, $science);
    $check($view['counts'] === ['students' => 3, 'ready' => 2, 'no_result' => 0, 'no_comment' => 1] && $view['rows'][$s2]['status']['key'] === 'no_comment',
        'a missing comment is a warning on the student, not a block');
    $parts = report_teacher_parts($db, $tctx, $term);
    $check(count($parts) === 1 && $parts[0]['ready'] === 2 && $parts[0]['students'] === 3 && $parts[0]['state'] === 'draft', 'the card lists the class with 2 of 3 ready');

    // Send: versions, revision check, read only.
    $check($raises(static fn() => report_send($db, $tctx, $term, $c7a, $science, $view['revision'] - 1)) === 'changed',
        'sending from an older page is refused as changed');
    $v1 = report_send($db, $tctx, $term, $c7a, $science, $view['revision']);
    $sent = report_teacher_part($db, $tctx, $term, $c7a, $science);
    $check($v1 === 1 && $sent['state'] === 'sent' && $sent['latest']['lines'][$s2]['comment'] === null && (float) $sent['latest']['lines'][$s0]['result'] === 96.0,
        'sending seals version 1 with results and comments of the whole class');
    $check($raises(static fn() => report_save_comment($db, $tctx, $term, $c7a, $science, $s2, 'Late comment')) === 'sent'
        && $raises(static fn() => report_send($db, $tctx, $term, $c7a, $science, $sent['revision'])) === 'sent',
        'after sending the part is read only');

    // Principal: class states and the missing subject.
    $classes = array_column(report_school_classes($db, $pctx, $term), null, 'class_id');
    $check($classes[$c7a]['state'] === 'missing' && $classes[$c7a]['missing'] === ['Math'] && $classes[$c7b]['state'] === 'not_started',
        'a class with a subject not sent shows it as missing; a class with nothing sent is not started');
    $check($raises(static fn() => report_school_classes($db, $tctx, $term)) === SchoolScopeDenied::class, 'a teacher cannot open the publishing page');
    $review = report_review_student($db, $pctx, $term, $c7a, $s0);
    $check(!$review['published'] && $review['lines'][$science]['result'] === 96.0 && $review['lines'][$math]['part_version_id'] === null
        && $review['lines'][$math]['result'] === null, 'review shows what families will read, with "No result" for the missing subject');
    $check($raises(static fn() => report_review_student($db, $pctx, $term, $c7a, $b0)) === SchoolScopeDenied::class,
        'a student of another class is not reached through this class');

    // Return, then send again: version 2.
    $check($raises(static fn() => report_return_part($db, $pctx, $term, $c7a, $science, ' ')) === 'field:reason'
        && $raises(static fn() => report_return_part($db, $pctx, $term, $c7a, $math, 'Why')) === 'not_sent',
        'returning needs a reason and a sent part');
    report_return_part($db, $pctx, $term, $c7a, $science, 'Please add a comment for the third student (fictional).');
    $ret = report_teacher_part($db, $tctx, $term, $c7a, $science);
    $check($ret['state'] === 'returned' && str_contains((string) $ret['part']['return_reason'], 'third student') && $ret['returned_by'] !== null,
        'the teacher sees Returned with the reason and who returned it');
    report_save_comment($db, $tctx, $term, $c7a, $science, $s2, 'Keeps trying; practise units (fictional).');
    $ret = report_teacher_part($db, $tctx, $term, $c7a, $science);
    $check(report_send($db, $tctx, $term, $c7a, $science, $ret['revision']) === 2
        && (int) $db->query("SELECT COUNT(*) FROM report_part_version v JOIN report_part p ON p.part_id=v.part_id WHERE p.class_id=$c7a AND p.subject_id=$science")->fetchColumn() === 2,
        'sending again makes version 2; version 1 stays');

    // Publish: missing warning, count, all or none.
    $preview = report_publish_preview($db, $pctx, $term, [$c7a]);
    $check($preview['reports'] === 3 && $preview['missing'] === [$classes[$c7a]['class_name'] => ['Math']] && $preview['no_result'] === 3,
        'the publish dialog counts reports and names the missing subject');
    $check($raises(static fn() => report_publish($db, $pctx, $term, [$c7a], 3, false)) === 'missing', 'a missing subject must be confirmed before publishing');
    $check($raises(static fn() => report_publish($db, $pctx, $term, [$c7a, $c7b], 5, true)) === 'not_ready'
        && (int) $db->query("SELECT COUNT(*) FROM student_report WHERE class_id IN ($c7a,$c7b)")->fetchColumn() === 0,
        'one class that cannot be published stops all: nothing is published');
    $check($raises(static fn() => report_publish($db, $pctx, $term, [$c7a], 4, true)) === 'count', 'a changed number of reports stops publishing');
    $check($raises(static fn() => report_publish($db, $tctx, $term, [$c7a], 3, true)) === SchoolScopeDenied::class, 'a teacher cannot publish');
    // Math is now sent too, so the class is complete.
    report_save_comment($db, $octx, $term, $c7a, $math, $s0, 'Solid algebra (fictional).');
    $mv = report_teacher_part($db, $octx, $term, $c7a, $math);
    report_send($db, $octx, $term, $c7a, $math, $mv['revision']);
    $classes = array_column(report_school_classes($db, $pctx, $term), null, 'class_id');
    $check($classes[$c7a]['state'] === 'ready', 'with every subject sent the class is ready');
    $one = report_publish($db, $pctx, $term, [$c7a], 1, false, [$s0]);
    $state = report_class_state($db, $school, $term, $c7a);
    $check($one['reports'] === 1 && $state['state'] === 'ready' && $state['up_to_date'] === 1 && array_diff($state['pending'], [$s1, $s2]) === [] && count($state['pending']) === 2
        && $raises(static fn() => report_publish($db, $pctx, $term, [$c7a], 1, false, [$s0])) === 'published'
        && $raises(static fn() => report_publish($db, $pctx, $term, [$c7a], 1, false, [$b0])) === SchoolScopeDenied::class,
        'one report can be published alone; it cannot be published twice, and a student of another class is refused');
    $check(report_review_student($db, $pctx, $term, $c7a, $s0)['published'] && !report_review_student($db, $pctx, $term, $c7a, $s1)['published'],
        'review shows the published copy for a published student and the prepared one for the others');
    $pub = report_publish($db, $pctx, $term, [$c7a], 2, false);
    $check($pub['reports'] === 2 && count(report_publications($db, $school, $termId)) >= 1, 'publishing the class publishes the remaining reports, gives their number and an entry in earlier publications');
    $classes = array_column(report_school_classes($db, $pctx, $term), null, 'class_id');
    $check($classes[$c7a]['state'] === 'published' && $raises(static fn() => report_publish($db, $pctx, $term, [$c7a], 3, false)) === 'published',
        'a published class cannot be published twice');
    $copy = school_query($db, 'SELECT r.report_id, r.version_no, l.result, l.letter, l.comment, l.teacher_name FROM student_report r JOIN student_report_line l ON l.report_id=r.report_id
        WHERE r.student_id=? AND r.term_id=? AND l.subject_id=?', [$s1, $termId, $math])->fetch(PDO::FETCH_ASSOC);
    $check((int) $copy['version_no'] === 1 && (float) $copy['result'] === 50.0 && $copy['comment'] === null && $copy['teacher_name'] !== null,
        'the fixed copy keeps the result, the teacher and an empty comment where none was written');

    // Families: student, linked parent, another family, other school.
    $family = bs2_fixture_family($db, $principal, $school, $s0, 'qa-doc-rep-' . bin2hex(random_bytes(3)) . '@example.test', 'qa-family:' . $tag);
    $parent = (int) $family[0];
    $mine = report_list_for_student($db, $s0);
    $check(count($mine) === 1 && (int) $mine[0]['version_no'] === 1, 'the student sees the own published report');
    $open = report_family_open($db, $s0, ROLE_STUDENT, (int) $mine[0]['report_id']);
    $check($open['lines'][$science]['result'] === 96.0 && $open['lines'][$science]['comment'] !== null
        && (int) $db->query('SELECT COUNT(*) FROM student_report_access WHERE report_id=' . (int) $mine[0]['report_id'])->fetchColumn() === 1,
        'opening the report shows results and comments and is logged');
    $check(count(report_list_for_parent($db, $parent)) === 1, 'the parent with an approved link sees the report');
    $check($raises(static fn() => report_family_open($db, $s1, ROLE_STUDENT, (int) $mine[0]['report_id'])) === SchoolScopeDenied::class
        && $raises(static fn() => report_family_open($db, $parent, ROLE_STUDENT, (int) $mine[0]['report_id'])) === SchoolScopeDenied::class
        && $raises(static fn() => report_family_open($db, $teacher, ROLE_TEACHER, (int) $mine[0]['report_id'])) === SchoolScopeDenied::class,
        'another student, a wrong role and staff cannot open it through the family read');
    $check(report_list_for_student($db, $b0) === [], 'a student of an unpublished class sees nothing');

    // A grade changed after publishing hides the report until it is published again.
    grade_correct($db, $pctx, $w2, $s2, '10', 'Re-marked (fictional).', 1);
    $check(report_list_for_student($db, $s0) === [] && report_list_for_parent($db, $parent) === [],
        'after a source grade changes families cannot open the class reports');
    $classes = array_column(report_school_classes($db, $pctx, $term), null, 'class_id');
    $check($classes[$c7a]['state'] === 'changed' && $classes[$c7a]['changed'] === ['Science'], 'the principal sees which subject changed');
    $check($raises(static fn() => report_publish($db, $pctx, $term, [$c7a], 3, false)) === 'changed', 'a class with a changed subject cannot be published');
    report_return_part($db, $pctx, $term, $c7a, $science, 'A grade was corrected; please check and send again (fictional).');
    $ret = report_teacher_part($db, $tctx, $term, $c7a, $science);
    $check($ret['rows'][$s2]['result'] === 46.0, 'the returned part shows the corrected result');
    report_send($db, $tctx, $term, $c7a, $science, $ret['revision']);
    report_publish($db, $pctx, $term, [$c7a], 3, false);
    $mine = report_list_for_student($db, $s0);
    $check(count($mine) === 1 && (int) $mine[0]['version_no'] === 2, 'publishing again makes version 2; families see the newest version');
    $check((int) $db->query("SELECT COUNT(*) FROM student_report WHERE student_id=$s0 AND term_id=$termId")->fetchColumn() === 2,
        'version 1 stays in the record');

    // Withdraw.
    $rid = (int) $mine[0]['report_id'];
    $check($raises(static fn() => report_withdraw($db, $pctx, $rid, '')) === 'field:reason', 'taking a report back needs a reason');
    $old = (int) $db->query("SELECT report_id FROM student_report WHERE student_id=$s0 AND term_id=$termId AND version_no=1")->fetchColumn();
    $check($raises(static fn() => report_withdraw($db, $pctx, $old, 'Old')) === 'decided', 'only the newest version can be taken back');
    report_withdraw($db, $pctx, $rid, 'Wrong student details (fictional).');
    $check(report_list_for_student($db, $s0) === [] && report_list_for_parent($db, $parent) === [], 'after taking back, families lose access at once (no older version shows)');
    $check($raises(static fn() => report_withdraw($db, $pctx, $rid, 'Again')) === 'decided', 'taking back twice is refused');
    $check($raises(static fn() => report_withdraw($db, $tctx, $rid, 'x')) === SchoolScopeDenied::class
        && $raises(static fn() => report_withdraw($db, ['viewer' => ['userID' => $principal], 'school' => 0], $rid, 'x')) !== 'none',
        'a teacher or another school cannot take a report back');
    $events = $db->query("SELECT action FROM report_event WHERE report_id=$rid OR part_id IN (SELECT part_id FROM report_part WHERE class_id=$c7a)
        OR publication_id IN (SELECT publication_id FROM student_report WHERE class_id=$c7a)")->fetchAll(PDO::FETCH_COLUMN);
    $check(array_diff(['sent', 'returned', 'published', 'withdrawn'], $events) === [], 'every step is in the audit trail');

    // Attendance counts are only what was recorded: no verified lessons in the fixture -> not available.
    $att = school_query($db, 'SELECT lessons FROM student_report WHERE report_id=?', [$rid])->fetchColumn();
    $check($att === null, 'without verified lessons attendance is stored as not available, not 0');

    // Teacher leaves the class: no more access to the part.
    $a = (int) school_query($db, 'SELECT assignment_id FROM teacher_assignment WHERE teacher_id=? AND class_id=? AND subject_id=?', [$teacher, $c7a, $science])->fetchColumn();
    school_query($db, 'UPDATE teacher_assignment SET first_day=?, last_day=? WHERE assignment_id=?',
        [(new DateTimeImmutable($today))->modify('-10 days')->format('Y-m-d'), (new DateTimeImmutable($today))->modify('-1 day')->format('Y-m-d'), $a]);
    $check($raises(static fn() => report_teacher_part($db, $tctx, $term, $c7a, $science)) === SchoolScopeDenied::class && report_teacher_parts($db, $tctx, $term) === [],
        'after the assignment ends the teacher no longer reaches the part');
} catch (Throwable $error) {
    $exit = 1;
    fwrite(STDERR, get_class($error) . ': ' . $error->getMessage() . ' (' . basename($error->getFile()) . ':' . $error->getLine() . ')' . PHP_EOL);
} finally {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    if ($family !== []) {
        bs2_fixture_documents_drop($db, PHP_INT_MAX, [(int) $family[0]], [(int) $family[1]], null, false);
    }
    bs2_fixture_timetable_drop($db, $f);
    $left = (int) school_query($db, 'SELECT COUNT(*) FROM student_report WHERE report_id>?', [$floor['report']])->fetchColumn();
    echo ($left === 0 ? 'PASS' : 'FAIL') . " report fixtures removed ($left left)" . PHP_EOL;
    $exit = $left === 0 ? $exit : 1;
}
echo ($exit === 0 ? "$passed checks passed" : 'Stopped after ' . $passed . ' passing checks') . PHP_EOL;
exit($exit);
