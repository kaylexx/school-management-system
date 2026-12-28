<?php
declare(strict_types=1);

// S-03 Attendance: Figma Notes 122:26552, desktop 122:25066, mobile 122:25969.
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
[$monday, $friday] = family_week($today);
$weeks = [$monday => $friday];
$state = null;
$schoolName = null;
$classes = $subjectNames = $records = [];
try {
    $database = db();
    [$schoolName, $classes, $subjectNames] = school_transaction($database, [$student],
        static function () use ($database, $student, $epoch, $today): array {
            $scope = family_record_scope($database, $student, ROLE_STUDENT, $student, $epoch);
            $name = school_query($database, 'SELECT schoolName FROM schooltable WHERE schoolID=?', [$scope['school']])->fetchColumn();
            $names = school_query($database, 'SELECT subject_id, subject_name FROM academic_subject_catalogue WHERE school_id=?',
                [$scope['school']])->fetchAll(PDO::FETCH_KEY_PAIR);
            return [$name ?: null, family_class_names($database, $student, $today), $names];
        }
    );
    // The school week is Monday to Friday (owner, 2026-12-27): marks on a Saturday or Sunday are not shown or counted.
    $records = array_values(array_filter(family_attendance_records($database, $student, ROLE_STUDENT, $student, $epoch),
        static fn(array $row): bool => (int) (new DateTimeImmutable($row['date']))->format('N') <= 5));
} catch (SchoolScopeDenied) {
    http_response_code(404);
    $state = 'placement';
} catch (Throwable) {
    error_log('[student attendance] Released attendance unavailable.');
    http_response_code(503);
    $state = 'unavailable';
}

$subjectOf = static function (array $row): ?int {
    return preg_match('/^academic-subject:([1-9][0-9]*)$/D', (string) ($row['subject_ref'] ?? ''), $match)
        ? auth_positive_id($match[1]) : null;
};
$subjects = [];
foreach ($records as $record) {
    [$start, $end] = family_week($record['date']);
    $weeks[$start] = $end;
    $id = $subjectOf($record);
    if ($id !== null && isset($subjectNames[$id])) {
        $subjects[$id] = $subjectNames[$id];
    }
}
krsort($weeks);
asort($subjects, SORT_NATURAL | SORT_FLAG_CASE);
$weekOptions = [];
foreach ($weeks as $start => $end) {
    $weekOptions[$start] = family_week_label($start, $end);
}

$askedWeek = $_GET['week'] ?? '';
$askedSubject = $_GET['subject'] ?? '';
$subject = auth_positive_id($askedSubject);
$weekValid = $askedWeek === '' || (is_string($askedWeek) && isset($weeks[$askedWeek]));
$subjectValid = $askedSubject === '' || ($subject !== null && isset($subjects[$subject]));
// Without a choice the page opens on the latest week with released marks (this week when it has any), so a
// holiday or a week without released marks does not open on an empty page that blames a filter.
$latest = $records === [] ? $monday : family_week(max(array_column($records, 'date')))[0];
$week = $askedWeek !== '' && $weekValid ? $askedWeek : $latest;
$filtered = $subjectValid
    ? array_values(array_filter($records, static fn(array $row): bool => $subject === null || $subjectOf($row) === $subject))
    : [];
$weekRows = $weekValid ? array_values(array_filter($filtered, static fn(array $row): bool =>
    $row['date'] >= $week && $row['date'] <= $weeks[$week])) : [];
$counts = ['present'=>0, 'late'=>0, 'absent'=>0];
$exceptions = [];
foreach ($weekRows as $row) {
    $counts[$row['status']]++;
    if ($row['status'] !== 'present') {
        $exceptions[] = $row;
    }
}
$months = family_attendance_months($filtered, $today);
$total = count($weekRows);
$summary = $total === 0 ? null : $total.' released '.($total === 1 ? 'mark' : 'marks').' this week. '
    . ($counts['present'] === $total ? 'All were Present.' : $counts['present'].' marked Present.');

define('BS2_TEMPLATE', true);
require dirname(__DIR__, 3).'/templates/shell/app.php';
require_once dirname(__DIR__, 3).'/templates/ui/portal.php';

$address = bs2_url('portal/v2/student/attendance.php');
$description = $state === null ? implode(' · ', [...$classes, $weekOptions[$week]]) : '';
shell_start([
    'title'=>'Attendance', 'portal'=>'student', 'home'=>bs2_url('portal/v2/student/index.php'),
    'css'=>['css/bs2-portal.css','css/bs2-student-attendance.css'],
    'header'=>['description'=>$description],
    'person'=>['name'=>trim($viewer['firstName'].' '.$viewer['surName']), 'role_label'=>'Student',
        'school_label'=>$schoolName, 'account_href'=>bs2_url('portal/v2/student/profile.php')],
    'nav'=>family_portal_nav('student', $student, 'attendance'),
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
]);
$retry = $address.'?'.http_build_query(array_filter([
    'week'=>is_string($askedWeek) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $askedWeek) ? $askedWeek : null,
    'subject'=>$subject,
], static fn($value): bool => $value !== null));
?>
<div data-student-attendance>
    <template data-attendance-loading>
        <?php ui_state(['kind'=>'loading','title'=>'Loading attendance','text'=>'Fetching this week.']); ?>
        <div class="student-attendance__skeleton" aria-hidden="true"><span></span><span></span></div>
    </template>
    <div data-attendance-pending hidden></div>
    <div data-attendance-content>
<?php if ($state !== null): ?>
    <?php shell_state($state === 'placement'
        ? ['kind'=>'unavailable','title'=>'Attendance not available','text'=>'Your school must confirm your placement before marks can appear.']
        : ['kind'=>'unavailable','title'=>'Attendance not available','text'=>'Try again in a few minutes.',
            'action'=>['href'=>$retry,'label'=>'Try again']]); ?>
<?php else: ?>
    <?php ui_card_start([]); ?>
    <form class="student-attendance__filters" action="<?= bs2_e($address) ?>" method="get" aria-label="Filter attendance">
        <?php
        ui_select(['id'=>'attendance-week','name'=>'week','label'=>'Week','options'=>$weekOptions,'selected'=>$week]);
        ui_select(['id'=>'attendance-subject','name'=>'subject','label'=>'Subject','options'=>[''=>'All subjects'] + $subjects,
            'selected'=>$subjectValid && $subject !== null ? (string) $subject : '']);
        ?>
        <span data-attendance-submit><?php ui_button(['type'=>'submit','label'=>'Apply filters','variant'=>'secondary']); ?></span>
    </form>
    <?php ui_card_end(); ?>

    <section class="ui-counts ui-counts--three student-attendance__counts" aria-label="Released marks this week">
        <?php foreach (['present'=>'Present','late'=>'Late','absent'=>'Absent'] as $key => $label): ?>
            <div class="ui-count ui-count--<?= bs2_e($key) ?>">
                <p class="ui-count__value"><?= $counts[$key] ?></p>
                <p class="ui-count__label"><?= bs2_e($label) ?></p>
            </div>
        <?php endforeach; ?>
    </section>

    <div class="ui-grid ui-grid--main-aside student-attendance__layout">
        <div class="ui-stack">
            <?php ui_card_start(['title'=>'Late and absent','id'=>'attendance-exceptions','sub'=>$summary]); ?>
            <?php if (!$weekValid || !$subjectValid || ($records !== [] && $total === 0)): ?>
                <?php ui_state(['kind'=>'no_results','title'=>'No lessons for this choice','text'=>'Choose another week or subject.',
                    'heading_level'=>3,'action'=>['href'=>$address,'label'=>'Clear filters']]); ?>
            <?php elseif ($records === []): ?>
                <?php ui_state(['kind'=>'empty','title'=>'No lessons recorded yet','text'=>'Marks appear here after your school releases them.',
                    'heading_level'=>3]); ?>
            <?php elseif ($exceptions === []): ?>
                <p>No late or absent marks for this week.</p>
            <?php else: ?>
                <ul class="ui-list student-attendance__exceptions">
                    <?php foreach ($exceptions as $row): ?>
                        <?php $detail = implode(' · ', array_filter([$row['lesson'], $row['teacher']])); ?>
                        <li class="ui-list__row"><div class="ui-list__link">
                            <span class="ui-list__text">
                                <strong><?= bs2_e((new DateTimeImmutable($row['date']))->format('l j F').', '.$row['period']) ?></strong>
                                <?php if ($detail !== ''): ?><small><?= bs2_e($detail) ?></small><?php endif; ?>
                            </span>
                            <?php ui_mark($row['status']); ?>
                        </div></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php ui_card_end(); ?>

            <?php ui_card_start(['title'=>'By month','id'=>'attendance-months',
                'sub'=>'Attended means Present or Late, based on released marks.']); ?>
            <?php if ($months === []): ?>
                <p>No released marks for this selection.</p>
            <?php else: ?>
                <div class="ui-table-wrap">
                    <table class="ui-table student-attendance__months">
                        <caption class="bs2-visually-hidden">Released attendance by month</caption>
                        <thead><tr><th scope="col">Month</th><th scope="col" class="ui-num student-attendance__wide">Lessons</th>
                            <th scope="col" class="ui-num student-attendance__wide">Present</th><th scope="col" class="ui-num">Late</th>
                            <th scope="col" class="ui-num">Absent</th><th scope="col" class="ui-num">Attended</th></tr></thead>
                        <tbody>
                        <?php foreach ($months as $key => $month): ?>
                            <?php $label = $month['label'].(substr($key, 0, 4) === substr($today, 0, 4) ? '' : ' '.substr($key, 0, 4)); ?>
                            <tr><th scope="row"><?= bs2_e($label) ?></th>
                                <td class="ui-num student-attendance__wide"><?= $month['lessons'] ?></td>
                                <td class="ui-num student-attendance__wide"><?= $month['present'] ?></td>
                                <td class="ui-num"><?= $month['late'] ?></td><td class="ui-num"><?= $month['absent'] ?></td>
                                <td class="ui-num"><strong><?= $month['attended'] ?>%</strong></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <?php ui_card_end(); ?>
        </div>
        <?php ui_card_start(['title'=>'Something not right?','id'=>'attendance-help']); ?>
        <p>Tell your teacher or the school office. Only the school can change a mark.</p>
        <?php ui_card_end(); ?>
    </div>
<?php endif; ?>
    </div>
</div>
<script src="<?= bs2_e(bs2_asset('js/bs2-student-attendance.js')) ?>" defer></script>
<?php shell_end(); ?>