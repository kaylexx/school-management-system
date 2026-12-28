<?php
declare(strict_types=1);

// S-02 Grades: Figma Notes 122:24975, desktop 122:23606, mobile 122:24544.
require_once __DIR__.'/../../lib/account_flow.php';
require_once __DIR__.'/../../lib/db.php';
require_once __DIR__.'/../../lib/family_overview.php';
require_once __DIR__.'/../../lib/documents.php';

$viewer = require_role(ROLE_STUDENT);
if (!isset($_SESSION['auth_epoch'])) {
    auth_deny('session_expired', 'html');
}
if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}
header('Cache-Control: private, no-store');

$student = (int) $viewer['userID'];
$epoch = (int) $_SESSION['auth_epoch'];
$today = grade_today();
$selection = $_GET['subject'] ?? '';
$subject = auth_positive_id($selection);
$state = $year = $schoolName = null;
$rows = $subjects = $classes = [];
try {
    $database = db();
    [$rows, $subjects, $classes, $year, $schoolName] = school_transaction(
        $database, [$student], static function () use ($database, $student, $epoch, $today): array {
            $scope = family_record_scope($database, $student, ROLE_STUDENT, $student, $epoch);
            $school = $scope['school'];
            $year = timetable_year($database, $school, $today);
            $rows = grade_published_for_student($database, $student, isset($year['year_id']) ? (int) $year['year_id'] : null, $school);
            if (isset($year['term']['term_id'])) {
                $term = (int) $year['term']['term_id'];
                $rows = array_values(array_filter($rows, static fn(array $row): bool => (int) $row['term_id'] === $term));
            }

            $subjects = array_column($rows, 'subject_name', 'subject_id');
            $placement = document_student_facts($database, $student);
            if (!empty($placement['classes'])) {
                foreach (timetable_assignments($database, $school, $today) as $assignment) {
                    if ($assignment['first_day'] <= $today && in_array((int) $assignment['class_id'], $placement['classes'], true)) {
                        $subjects[(int) $assignment['subject_id']] = $assignment['subject_name'];
                    }
                }
            }
            asort($subjects, SORT_NATURAL | SORT_FLAG_CASE);
            $name = school_query($database, 'SELECT schoolName FROM schooltable WHERE schoolID=?', [$school])->fetchColumn();
            return [$rows, $subjects, family_class_names($database, $student, $today), $year, $name ?: null];
        }
    );
} catch (SchoolScopeDenied) {
    http_response_code(404);
    $state = 'placement';
} catch (Throwable) {
    http_response_code(503);
    error_log('[student grades] Released grades unavailable.');
    $state = 'unavailable';
}

// Type (S-02 "Filter by subject or type"): the kinds of work that occur in this term's released work.
$types = array_intersect_key(GRADE_WORK_TYPES, array_flip(array_column($rows, 'work_type')));
$typeSelection = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
$validSelection = ($selection === '' || ($subject !== null && isset($subjects[$subject])))
    && ($typeSelection === '' || isset($types[$typeSelection]));
$type = $validSelection && $typeSelection !== '' ? $typeSelection : null;
$shownSubjects = $validSelection ? ($subject === null ? $subjects : [$subject => $subjects[$subject]]) : [];
$shown = array_values(array_filter($rows, static fn(array $row): bool => isset($shownSubjects[(int) $row['subject_id']])
    && ($type === null || $row['work_type'] === $type)));
$graded = $waiting = $scores = [];
foreach ($shown as $row) {
    if ($row['percent'] === null) {
        $waiting[] = $row;
    } else {
        $graded[] = $row;
        $scores[(int) $row['subject_id']][] = $row['percent'];
    }
}
usort($graded, static fn(array $a, array $b): int => [$b['published_at'], $b['work_id']] <=> [$a['published_at'], $a['work_id']]);
$average = family_mean(array_column($graded, 'percent'));
$hasLetters = array_filter($graded, static fn(array $row): bool => $row['letter'] !== null) !== [];
$hasAnyGrade = array_filter($rows, static fn(array $row): bool => $row['percent'] !== null) !== [];

define('BS2_TEMPLATE', true);
require dirname(__DIR__, 3).'/templates/shell/app.php';
require_once dirname(__DIR__, 3).'/templates/ui/portal.php';
$address = bs2_url('portal/v2/student/grades.php');
$assignments = bs2_url('portal/v2/student/assignments.php');
$description = $classes;
if ($year !== null) {
    $description[] = 'School year '.$year['year_name'];
}
shell_start([
    'title'=>'Grades', 'portal'=>'student', 'home'=>bs2_url('portal/v2/student/index.php'),
    'css'=>['css/bs2-portal.css','css/bs2-student-grades.css'],
    'header'=>['description'=>implode(' · ', $description)],
    'person'=>['name'=>trim($viewer['firstName'].' '.$viewer['surName']), 'role_label'=>'Student',
        'school_label'=>$schoolName, 'account_href'=>bs2_url('portal/v2/student/profile.php')],
    'nav'=>family_portal_nav('student', $student, 'grades'),
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'), 'csrf_field'=>'csrf', 'csrf_token'=>account_csrf_token('sign-out')],
]);
$query = http_build_query(array_filter(['subject'=>$subject, 'type'=>$type], static fn($v): bool => $v !== null));
$retry = $address.($query !== '' ? '?'.$query : '');
?>
<div data-student-grades-page>
    <template data-student-grades-loading>
        <?php ui_state(['kind'=>'loading', 'title'=>'Loading your grades', 'text'=>'Fetching graded work.']); ?>
        <div class="student-grades__skeleton" aria-hidden="true"><span></span><span></span></div>
    </template>
    <div data-student-grades-pending hidden></div>
    <div data-student-grades-content>
<?php if ($state !== null): ?>
    <?php
    shell_state($state === 'placement'
        ? ['kind'=>'unavailable','title'=>'Grades not available','text'=>'Your school must confirm your placement before grades can appear.']
        : ['kind'=>'unavailable','title'=>'Grades not available','text'=>'Try again in a few minutes.',
            'action'=>['label'=>'Try again','href'=>$retry]]);
    ?>
<?php else: ?>
    <?php ui_card_start([]); ?>
    <form class="student-grades__filters" method="get" action="<?= bs2_e($address) ?>" aria-label="Filter grades">
        <?php ui_select(['id'=>'grades-subject','name'=>'subject','label'=>'Subject','options'=>[''=>'All subjects'] + $subjects,
            'selected'=>$validSelection && $subject !== null ? (string) $subject : '']); ?>
        <?php ui_select(['id'=>'grades-type','name'=>'type','label'=>'Type','options'=>[''=>'All types'] + $types,
            'selected'=>$type ?? '']); ?>
        <span data-student-grades-submit><?php ui_button(['type'=>'submit','label'=>'Apply filter','variant'=>'secondary']); ?></span>
    </form>
    <?php ui_card_end(); ?>
    <?php if ($validSelection): ?>
        <section class="ui-grid ui-grid--4 student-grades__metrics" aria-label="Grade summary">
            <?php
            ui_metric(['label'=>'Average','value'=>grade_percent_label($average) ?: null,'icon'=>'chart',
                'detail'=>$average === null ? 'No released scores' : 'In '.count($scores).' '.(count($scores) === 1 ? 'subject' : 'subjects')]);
            ui_metric(['label'=>'Graded','value'=>count($graded),'icon'=>'check-circle',
                'detail'=>isset($year['term']['term_id']) ? 'Pieces of work this term' : 'Pieces of released work']);
            ui_metric(['label'=>'Waiting for a grade','value'=>count($waiting),'icon'=>'clock',
                'detail'=>count($waiting) === 1 ? $waiting[0]['title'].', '.$waiting[0]['subject_name'] : 'Published work without a score']);
            ui_metric(['label'=>'Subjects','value'=>count($shownSubjects),'icon'=>'book',
                'detail'=>(count($shownSubjects) - count($scores)).' with no grade yet']);
            ?>
        </section>
    <?php endif; ?>
    <div class="ui-grid ui-grid--main-aside student-grades__layout">
        <?php ui_card_start(['title'=>'Graded work','id'=>'student-graded-work']); ?>
        <?php if (!$validSelection || (($subject !== null || $type !== null) && !$graded)): ?>
            <?php ui_state(['kind'=>'no_results','title'=>'No grades for this choice','text'=>$type !== null ? 'Choose another subject or type.' : 'Choose another subject.','heading_level'=>3,
                'action'=>['label'=>'Clear filters','href'=>$address]]); ?>
        <?php elseif (!$hasAnyGrade): ?>
            <?php ui_state(['kind'=>'empty','title'=>'No grades yet','text'=>'Grades appear here after your school releases them.','heading_level'=>3]); ?>
        <?php else: ?>
            <div class="ui-table-wrap student-grades__desktop">
                <table class="ui-table" aria-labelledby="student-graded-work-title">
                    <thead><tr><th scope="col">Work</th><th scope="col">Graded on</th><th scope="col" class="ui-num">Points</th><th scope="col" class="ui-num">Percentage</th></tr></thead>
                    <tbody>
                    <?php foreach ($graded as $row): ?>
                        <?php $released = new DateTimeImmutable($row['published_at'], new DateTimeZone('UTC')); ?>
                        <tr>
                            <th scope="row"><a href="<?= bs2_e($assignments.'?work='.(int) $row['work_id']) ?>"><?= bs2_e($row['title']) ?></a>
                                <small><?= bs2_e($row['subject_name'].' · '.(GRADE_WORK_TYPES[$row['work_type']] ?? 'Work')) ?></small></th>
                            <td><?= bs2_e($released->setTimezone(timetable_zone())->format('j M')) ?></td>
                            <td class="ui-num"><?= bs2_e(grade_points_label($row['points']).' / '.grade_points_label((string) $row['max_points'])) ?></td>
                            <td class="ui-num"><strong><?= bs2_e(grade_percent_label($row['percent'])) ?></strong>
                                <?php if ($row['letter'] !== null): ?><span class="student-grades__letter"><?= bs2_e($row['letter']) ?></span><?php endif; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <ul class="ui-workcards" aria-label="Graded work, newest first">
            <?php foreach ($graded as $row): ?>
                <li><a class="ui-workcards__link" href="<?= bs2_e($assignments.'?work='.(int) $row['work_id']) ?>">
                    <span class="ui-workcards__text"><strong><?= bs2_e($row['title']) ?></strong><span><?= bs2_e($row['subject_name'].' · '.grade_points_label($row['points']).' / '.grade_points_label((string) $row['max_points'])
                        .' points · '.grade_percent_label($row['percent']).($row['letter'] !== null ? ' '.$row['letter'] : '')) ?></span></span>
                    <?= bs2_icon_svg('chevron-right', null, 18) ?></a></li>
            <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <?php ui_card_end(); ?>
        <?php if ($validSelection): ?>
        <div class="ui-stack">
            <?php ui_card_start(['title'=>'By subject','id'=>'student-grades-subjects']); ?>
            <?php if ($shownSubjects === []): ?>
                <p>No subjects are available yet.</p>
            <?php else: ?>
                <dl class="student-grades__facts">
                    <?php foreach ($shownSubjects as $id => $label): ?>
                        <?php $mean = family_mean($scores[$id] ?? []); ?>
                        <div><dt><?= bs2_e($label) ?></dt><dd>
                            <?php if ($mean === null): ?><span class="student-grades__pending"><?= bs2_icon_svg('clock', null, 16) ?>Not graded yet</span>
                            <?php else: ?><strong><?= bs2_e(grade_percent_label($mean)) ?></strong><?php endif; ?>
                        </dd></div>
                    <?php endforeach; ?>
                </dl>
            <?php endif; ?>
            <?php ui_card_end(); ?>
            <?php ui_card_start(['title'=>'How this is counted','id'=>'student-grades-count']); ?>
            <dl class="student-grades__facts student-grades__facts--count">
                <div><dt>Average</dt><dd>All shown graded work</dd></div>
                <div><dt>Not graded</dt><dd>Left out, never 0</dd></div>
                <div><dt>Scale</dt><dd><?= $hasLetters ? 'Approved letters on graded work' : 'Percentages' ?></dd></div>
            </dl>
            <?php ui_card_end(); ?>
        </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
    </div>
</div>
<script src="<?= bs2_e(bs2_asset('js/bs2-student-grades.js')) ?>" defer></script>
<?php shell_end(); ?>