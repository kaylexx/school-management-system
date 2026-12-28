<?php
declare(strict_types=1);

// S-04 Assignments: Figma Notes 122:27552, desktop 122:26639, mobile 122:27379.
require_once __DIR__.'/../../lib/account_flow.php';
require_once __DIR__.'/../../lib/db.php';
require_once __DIR__.'/../../lib/family_overview.php';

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
$search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 120) : '';
$subjectChoice = $_GET['subject'] ?? '';
$subject = auth_positive_id($subjectChoice);
$statusOptions = [''=>'All work', 'todo'=>'To do', 'due'=>'Due today', 'waiting'=>'Waiting for a grade', 'graded'=>'Graded'];
$statusChoice = $_GET['status'] ?? '';
$validStatus = is_string($statusChoice) && (isset($statusOptions[$statusChoice]) || $statusChoice === 'unscored');
$status = $validStatus ? $statusChoice : '';
$requestedWork = $_GET['work'] ?? null;
$workId = auth_positive_id($requestedWork);
$rows = $classes = [];
$detail = $teacher = $schoolName = $error = null;
try {
    $database = db();
    [$rows, $classes, $schoolName, $detail, $teacher] = school_transaction($database, [$student],
        static function () use ($database, $student, $epoch, $today, $workId): array {
            $scope = family_record_scope($database, $student, ROLE_STUDENT, $student, $epoch);
            $rows = grade_published_for_student($database, $student, null, $scope['school']);
            $name = school_query($database, 'SELECT schoolName FROM schooltable WHERE schoolID=?', [$scope['school']])->fetchColumn();
            $detail = $workId === null ? null : (array_column($rows, null, 'work_id')[$workId] ?? null);
            $teacher = $detail === null ? null : (family_work_teachers($database, [$workId])[$workId] ?? null);
            return [$rows, family_class_names($database, $student, $today), $name ?: null, $detail, $teacher];
        }
    );
    if ($requestedWork !== null && $detail === null) {
        http_response_code(404);
        $error = 'work';
    }
} catch (SchoolScopeDenied) {
    http_response_code(404);
    $error = 'placement';
} catch (Throwable) {
    http_response_code(503);
    error_log('[student assignments] Released work unavailable.');
    $error = 'unavailable';
}

$subjects = array_column($rows, 'subject_name', 'subject_id');
asort($subjects, SORT_NATURAL | SORT_FLAG_CASE);
$validSubject = $subjectChoice === '' || ($subject !== null && isset($subjects[$subject]));
$toDo = 0;
$shown = [];
foreach ($rows as $row) {
    $row['badge'] = family_work_status($row, $today);
    $unfinished = $row['points'] === null;
    $upcoming = $unfinished && $row['due_day'] >= $today;
    $toDo += (int) $upcoming;

    $matchesStatus = match ($status) {
        'todo' => $upcoming,
        'due' => $unfinished && $row['due_day'] === $today,
        'waiting' => $unfinished && $row['due_day'] < $today,
        'graded' => !$unfinished,
        'unscored' => $unfinished,
        default => true,
    };
    if ($validSubject && $validStatus && ($subject === null || (int) $row['subject_id'] === $subject)
        && $matchesStatus && ($search === '' || mb_stripos($row['title'], $search) !== false)) {
        $shown[] = $row;
    }
}
$hasFilters = $subjectChoice !== '' || $statusChoice !== '' || $search !== '';

define('BS2_TEMPLATE', true);
require dirname(__DIR__, 3).'/templates/shell/app.php';
require_once dirname(__DIR__, 3).'/templates/ui/portal.php';
$base = bs2_url('portal/v2/student/');
$address = $base.'assignments.php';
$filters = array_filter(['q'=>$search, 'subject'=>$validSubject ? $subject : null, 'status'=>$status],
    static fn($value): bool => $value !== null && $value !== '');
$link = static fn(array $extra): string => $address.'?'.http_build_query($filters + $extra);
$return = $filters ? $link([]) : $address;
$description = $error === null ? implode(' · ', [...$classes, $toDo.($toDo === 1 ? ' piece of work to do' : ' pieces of work to do')]) : '';
shell_start([
    'title'=>'Assignments', 'portal'=>'student', 'home'=>$base.'index.php',
    'css'=>['css/bs2-portal.css','css/bs2-student-assignments.css'],
    'header'=>['description'=>$description],
    'person'=>['name'=>trim($viewer['firstName'].' '.$viewer['surName']), 'role_label'=>'Student',
        'school_label'=>$schoolName, 'account_href'=>$base.'profile.php'],
    'nav'=>family_portal_nav('student', $student, 'assignments'),
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
]);
$badge = static function (array $row): void {
    [$tone, $label, $icon] = $row['badge'];
    if ($tone === 'neutral') {
        echo '<span class="ui-status ui-status--neutral">'.bs2_icon_svg($icon, null, 16).'<span>'.bs2_e($label).'</span></span>';
    } else {
        ui_status(['kind'=>$tone,'label'=>$label]);
    }
};
?>
<div data-student-assignments>
    <template data-assignments-loading>
        <?php ui_state(['kind'=>'loading','title'=>'Loading your work','text'=>'Fetching assignments.']); ?>
        <div class="student-assignments__skeleton" aria-hidden="true"><span></span><span></span></div>
    </template>
    <div data-assignments-pending hidden></div>
    <div data-assignments-content>
    <?php if ($error !== null): ?>
        <?php shell_state(match ($error) {
            'work' => ['kind'=>'not_found','title'=>'Assignment unavailable','text'=>'This work is not available to your account.',
                'action'=>['href'=>$return,'label'=>'Back to assignments']],
            'placement' => ['kind'=>'unavailable','title'=>'Assignments not available',
                'text'=>'Your school must confirm your placement before assignments can appear.'],
            default => ['kind'=>'unavailable','title'=>'Assignments not available','text'=>'Try again in a few minutes.',
                'action'=>['href'=>$requestedWork === null ? $return : $link(['work'=>$workId]),'label'=>'Try again']],
        }); ?>
    <?php else: ?>
        <form class="student-assignments__filters" method="get" action="<?= bs2_e($address) ?>" aria-label="Filter assignments">
            <div class="student-assignments__search">
                <?php ui_field(['id'=>'assignments-search','name'=>'q','label'=>'Search assignments','type'=>'search',
                    'placeholder'=>'Title','value'=>$search,'maxlength'=>120]); ?>
                <span aria-hidden="true"><?= bs2_icon_svg('search', null, 18) ?></span>
            </div>
            <button type="button" class="ui-btn ui-btn--secondary student-assignments__toggle" aria-expanded="false"
                aria-controls="assignment-filter-fields" data-assignments-toggle hidden><?= bs2_icon_svg('filter', null, 18) ?> Filters</button>
            <div id="assignment-filter-fields" class="student-assignments__fields">
                <?php
                ui_select(['id'=>'assignments-subject','name'=>'subject','label'=>'Subject','options'=>[''=>'All subjects'] + $subjects,
                    'selected'=>$validSubject && $subject !== null ? (string) $subject : '']);
                $displayStatuses = $status === 'unscored' ? $statusOptions + ['unscored'=>'No score published'] : $statusOptions;
                ui_select(['id'=>'assignments-status','name'=>'status','label'=>'Show','options'=>$displayStatuses,'selected'=>$status]);
                ?>
            </div>
            <span data-assignments-submit><?php ui_button(['type'=>'submit','label'=>'Apply filters','variant'=>'secondary']); ?></span>
        </form>

        <?php if ($shown === []): ?>
            <?php ui_state($hasFilters
                ? ['kind'=>'no_results','title'=>'No work for this choice','text'=>'Clear the filters to see all.',
                    'action'=>['href'=>$address,'label'=>'Clear filters']]
                : ['kind'=>'empty','title'=>'Nothing to do','text'=>'New work appears here after your school releases it.']); ?>
        <?php else: ?>
            <p class="student-assignments__summary"><?= count($shown) ?> <?= count($shown) === 1 ? 'piece' : 'pieces' ?> of work, newest due date first</p>
            <div class="ui-table-wrap student-assignments__desktop">
                <table class="ui-table student-assignments__table">
                    <caption class="bs2-visually-hidden">Released assignments, newest due date first</caption>
                    <thead><tr><th scope="col">Work</th><th scope="col">Due</th><th scope="col" class="ui-num">Points</th><th scope="col">Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($shown as $row): ?>
                        <tr>
                            <th scope="row">
                                <a data-assignment-open="<?= (int)$row['work_id'] ?>" href="<?= bs2_e($link(['work'=>(int)$row['work_id']])) ?>"><?= bs2_e($row['title']) ?></a>
                                <small><?= bs2_e($row['subject_name'].' · '.(GRADE_WORK_TYPES[$row['work_type']] ?? 'Work')) ?></small>
                            </th>
                            <td><?= bs2_e(grade_day_label($row['due_day'])) ?></td>
                            <td class="ui-num"><?= bs2_e(grade_points_label((string)$row['max_points'])) ?></td>
                            <td><?php $badge($row); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <ul class="ui-list student-assignments__mobile">
                <?php foreach ($shown as $row): ?>
                    <li class="ui-list__row">
                        <a class="ui-list__link" data-assignment-open="<?= (int)$row['work_id'] ?>" href="<?= bs2_e($link(['work'=>(int)$row['work_id']])) ?>">
                            <span class="ui-list__text"><strong><?= bs2_e($row['title']) ?></strong>
                                <small><?= bs2_e($row['subject_name'].' · due '.grade_day_label($row['due_day'])) ?></small></span>
                            <?php $badge($row); ?>
                            <?= bs2_icon_svg('chevron-right', null, 16) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php endif; ?>
    </div>
    <div data-assignment-panel data-work-id="<?= $detail === null ? '' : (int)$detail['work_id'] ?>">
        <?php if ($detail !== null): ?>
            <?php ui_dialog_start(['id'=>'assignment-detail','title'=>$detail['title'],'return'=>$return]); ?>
            <?php ui_facts([
                'Subject'=>$detail['subject_name'].($teacher ? ' · '.$teacher : ''),
                'Due'=>($detail['due_day'] === $today ? 'Today, ' : '').grade_day_label($detail['due_day'], true),
                'Points'=>grade_points_label((string)$detail['max_points']),
            ], 'student-assignments__facts'); ?>
            <?php if (trim((string)$detail['instructions']) !== ''): ?>
                <p class="student-assignments__instructions"><?= bs2_e((string)$detail['instructions']) ?></p>
            <?php else: ?>
                <p>No instructions were published for this work.</p>
            <?php endif; ?>
            <?php if ($detail['points'] !== null): ?>
                <p>Score <?= bs2_e(grade_points_label($detail['points']).' / '.grade_points_label((string)$detail['max_points'])
                    .' · '.grade_percent_label($detail['percent']).($detail['letter'] !== null ? ' '.$detail['letter'] : '')) ?></p>
            <?php endif; ?>
            <?php ui_dialog_end(); ?>
        <?php endif; ?>
    </div>
</div>
<script src="<?= bs2_e(bs2_asset('js/bs2-student-assignments.js')) ?>" defer></script>
<?php shell_end(); ?>