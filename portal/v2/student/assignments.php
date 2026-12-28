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
// Status chip (112:1781): icon + words; the neutral "Waiting for a grade" chip keeps its info icon.
$chip = static function (array $row): void {
    [$tone, $label, $icon] = $row['badge'];
    ui_status(['kind'=>$tone, 'label'=>$label] + ($tone === 'neutral' ? ['icon'=>$icon] : []));
};
$filtersOn = ($validSubject && $subject !== null) || $status !== '';
$count = count($shown).(count($shown) === 1 ? ' piece' : ' pieces').' of work, newest due date first';
?>
<div class="student-assignments" data-student-assignments>
    <template data-assignments-loading>
        <?php ui_state(['kind'=>'loading','title'=>'Loading your work','text'=>'Fetching assignments.']); ?>
        <div class="student-assignments__skeleton" aria-hidden="true"><span></span><span></span></div>
    </template>
    <?php if ($error === null): ?>
    <form class="ui-worktools student-assignments__tools" method="get" action="<?= bs2_e($address) ?>" role="search" aria-label="Filter assignments">
        <div class="ui-field ui-worktools__search">
            <label class="ui-field__label" for="assignments-search">Search assignments</label>
            <div class="ui-search"><?= bs2_icon_svg('search', null, 18) ?><input class="ui-field__control" id="assignments-search" name="q" type="search" placeholder="Title" maxlength="120" autocomplete="off" value="<?= bs2_e($search) ?>"></div>
        </div>
        <button type="button" class="ui-btn ui-btn--secondary ui-worktools__open" id="assignments-filters-open" data-assignments-toggle hidden aria-haspopup="dialog" aria-controls="assignment-filters"><?= bs2_icon_svg('filter', null, 18) ?>Filters<?php if ($filtersOn): ?><span class="bs2-visually-hidden"> (on)</span><?php endif; ?></button>
        <dialog class="ui-worktools__filters" id="assignment-filters" aria-labelledby="assignment-filters-title">
            <div class="ui-sidepanel__head"><h2 class="ui-sidepanel__title" id="assignment-filters-title">Filters</h2><button type="button" class="bs2-icon-btn bs2-icon-btn--plain" data-assignments-close aria-label="Close"><?= bs2_icon_svg('close') ?></button></div>
            <div class="ui-worktools__fields" id="assignment-filter-fields">
                <div class="ui-worktools__select"><?php ui_select(['id'=>'assignments-subject','name'=>'subject','label'=>'Subject','options'=>[''=>'All subjects'] + $subjects,
                    'selected'=>$validSubject && $subject !== null ? (string) $subject : '']); ?></div>
                <div class="ui-worktools__select"><?php ui_select(['id'=>'assignments-status','name'=>'status','label'=>'Show',
                    'options'=>$status === 'unscored' ? $statusOptions + ['unscored'=>'No score published'] : $statusOptions,'selected'=>$status]); ?></div>
            </div>
            <div class="ui-sidepanel__actions"><a class="ui-btn ui-btn--secondary" data-assignments-clear href="<?= bs2_e($address.($search !== '' ? '?'.http_build_query(['q'=>$search]) : '')) ?>">Clear filters</a><button type="submit" class="ui-btn ui-btn--primary">Show work</button></div>
        </dialog>
        <button type="submit" class="ui-btn ui-btn--secondary ui-worktools__submit" data-assignments-submit>Apply filters</button>
        <p class="ui-worktools__count" role="status" data-assignments-count<?= $shown === [] ? ' hidden' : '' ?>><?= bs2_e($count) ?></p>
    </form>
    <?php endif; ?>
    <div data-assignments-pending hidden></div>
    <div data-assignments-content data-count="<?= bs2_e($shown === [] ? '' : $count) ?>">
    <?php if ($error !== null): ?>
        <?php shell_state(match ($error) {
            'work' => ['kind'=>'not_found','title'=>'Assignment unavailable','text'=>'This work is not available to your account.',
                'action'=>['href'=>$return,'label'=>'Back to assignments']],
            'placement' => ['kind'=>'unavailable','title'=>'Assignments not available',
                'text'=>'Your school must confirm your placement before assignments can appear.'],
            default => ['kind'=>'unavailable','title'=>'Assignments not available','text'=>'Try again in a few minutes.',
                'action'=>['href'=>$requestedWork === null ? $return : $link(['work'=>$workId]),'label'=>'Try again']],
        }); ?>
    <?php elseif ($shown === []): ?>
        <?php ui_state($hasFilters
            ? ['kind'=>'no_results','title'=>'No work for this choice','text'=>'Clear the filters to see all.',
                'action'=>['href'=>$address,'label'=>'Clear filters']]
            : ['kind'=>'empty','title'=>'Nothing to do','text'=>'New work appears here when a teacher creates it.']); ?>
    <?php else: ?>
        <div class="ui-table-wrap student-assignments__desktop">
            <table class="ui-table">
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
                        <td><?php $chip($row); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <ul class="ui-workcards" aria-label="Released assignments, newest due date first">
            <?php foreach ($shown as $row): ?>
                <li><a class="ui-workcards__link" data-assignment-open="<?= (int)$row['work_id'] ?>" href="<?= bs2_e($link(['work'=>(int)$row['work_id']])) ?>">
                    <span class="ui-workcards__text"><strong><?= bs2_e($row['title']) ?></strong><span><?= bs2_e($row['subject_name'].' · due '.grade_day_label($row['due_day'])) ?></span></span>
                    <?php $chip($row); ?>
                    <?= bs2_icon_svg('chevron-right', null, 18) ?></a></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    </div>
    <div data-assignment-panel data-work-id="<?= $detail === null ? '' : (int)$detail['work_id'] ?>">
        <?php if ($detail !== null): ?>
        <dialog class="ui-dialog ui-sidepanel student-assignments__panel" id="assignment-detail" aria-labelledby="assignment-detail-title" open data-bs2-modal data-bs2-return="<?= bs2_e($return) ?>">
            <div class="ui-sidepanel__head"><h2 class="ui-sidepanel__title" id="assignment-detail-title"><?= bs2_e($detail['title']) ?></h2>
                <a class="bs2-icon-btn bs2-icon-btn--plain" href="<?= bs2_e($return) ?>" aria-label="Close"><?= bs2_icon_svg('close') ?></a></div>
            <div class="ui-sidepanel__body">
                <?php ui_facts([
                    'Subject'=>$detail['subject_name'].($teacher ? ' · '.$teacher : ''),
                    'Due'=>($detail['due_day'] === $today ? 'Today, ' : '').grade_day_label($detail['due_day'], true),
                    'Points'=>grade_points_label((string)$detail['max_points']),
                ] + ($detail['points'] !== null ? ['Score'=>grade_points_label($detail['points']).' / '.grade_points_label((string)$detail['max_points'])
                    .' · '.grade_percent_label($detail['percent']).($detail['letter'] !== null ? ' '.$detail['letter'] : '')] : []), 'student-assignments__facts'); ?>
                <p class="student-assignments__instructions"><?= trim((string)$detail['instructions']) !== ''
                    ? nl2br(bs2_e((string)$detail['instructions'])) : 'No instructions were published for this work.' ?></p>
            </div>
        </dialog>
        <?php endif; ?>
    </div>
</div>
<script src="<?= bs2_e(bs2_asset('js/bs2-student-assignments.js')) ?>" defer></script>
<?php shell_end(); ?>
