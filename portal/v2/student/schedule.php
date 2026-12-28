<?php
declare(strict_types=1);

// S-05 Schedule: Figma Notes 122:28515, desktop 122:27686, mobile 122:28338.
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
[$currentWeek] = family_week($today);
$parseDate = static function (mixed $value): ?DateTimeImmutable {
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) || $value < '2000-01-01' || $value > '2100-12-31') {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, timetable_zone());
    return $date && $date->format('Y-m-d') === $value ? $date : null;
};
$requestedWeek = $parseDate($_GET['week'] ?? null);
$weekStart = ($requestedWeek ?? new DateTimeImmutable($currentWeek, timetable_zone()))->modify('monday this week');
$monday = $weekStart->format('Y-m-d');
$friday = $weekStart->modify('+4 days')->format('Y-m-d');
$sunday = $weekStart->modify('+6 days')->format('Y-m-d');
$requestedDay = $parseDate($_GET['day'] ?? null)?->format('Y-m-d');
$selected = $requestedDay !== null && $requestedDay >= $monday && $requestedDay <= $sunday
    ? $requestedDay : ($monday === $currentWeek ? $today : $monday);
$invalidWeek = isset($_GET['week']) && $requestedWeek === null;

$state = $schoolName = $year = null;
$classes = $lessons = [];
try {
    $database = db();
    [$schoolName, $classes, $year] = school_transaction($database, [$student],
        static function () use ($database, $student, $epoch, $today, $monday): array {
            $scope = family_record_scope($database, $student, ROLE_STUDENT, $student, $epoch);
            $name = school_query($database, 'SELECT schoolName FROM schooltable WHERE schoolID=?', [$scope['school']])->fetchColumn();
            return [$name ?: null, family_class_names($database, $student, $today),
                timetable_year($database, $scope['school'], $monday)];
        }
    );
    $lessons = family_lessons_between($database, $student, ROLE_STUDENT, $student, $epoch, $monday, $sunday);
} catch (SchoolScopeDenied) {
    http_response_code(404);
    $state = 'placement';
} catch (Throwable) {
    http_response_code(503);
    error_log('[student schedule] Released timetable unavailable.');
    $state = 'unavailable';
}

$byDay = $periods = $grid = [];
$next = null;
foreach ($lessons as $lesson) {
    $date = $lesson['date'];
    $period = $lesson['period'];
    $byDay[$date][] = $lesson;
    $grid[$period][$date][] = $lesson;
    $periods[$period] ??= ['start'=>$lesson['clock'], 'times'=>[], 'now'=>false];
    $periods[$period]['start'] = min($periods[$period]['start'], $lesson['clock']);
    $periods[$period]['times'][$lesson['time']] = true;
    $periods[$period]['now'] = $periods[$period]['now'] || $lesson['now'];
    if ($next === null && $date > $selected) {
        $next = $lesson;
    }
}
uasort($periods, static fn(array $a, array $b): int => $a['start'] <=> $b['start']);
$days = $mobileDays = [];
for ($offset = 0; $offset < 7; $offset++) {
    $date = $weekStart->modify('+'.$offset.' days')->format('Y-m-d');
    if ($offset < 5 || isset($byDay[$date])) {
        $days[] = $date;
    }
    if ($offset < 5 || isset($byDay[$date]) || $date === $selected) {
        $mobileDays[] = $date;
    }
}
$selectedLessons = $byDay[$selected] ?? [];
if ($state === null && $selectedLessons === [] && $next === null) {
    try {
        $day = new DateTimeImmutable($selected, timetable_zone());
        $upcoming = family_lessons_between($database, $student, ROLE_STUDENT, $student, $epoch,
            $day->modify('+1 day')->format('Y-m-d'), $day->modify('+14 days')->format('Y-m-d'));
        $next = $upcoming[0] ?? null;
    } catch (Throwable) {
        error_log('[student schedule] Next published lesson unavailable.');
    }
}

define('BS2_TEMPLATE', true);
require dirname(__DIR__, 3).'/templates/shell/app.php';
require_once dirname(__DIR__, 3).'/templates/ui/portal.php';
$studentBase = bs2_url('portal/v2/student/');
$address = $studentBase.'schedule.php';
$url = static function (string $week, ?string $day = null) use ($address, $currentWeek): string {
    $query = array_filter(['week'=>$week === $currentWeek ? null : $week,'day'=>$day], static fn($v): bool => $v !== null);
    return $address.($query === [] ? '' : '?'.http_build_query($query));
};
$description = $classes;
if ($year !== null) {
    $startYear = (new DateTimeImmutable($year['begins']))->format('Y');
    $endYear = (new DateTimeImmutable($year['ends']))->format('Y');
    $description[] = 'School year '.$startYear.($startYear === $endYear ? '' : '–'.substr($endYear, -2));
}
$range = family_week_label($monday, max($friday, end($days)));
$weekTitle = $monday === $currentWeek ? 'This week' : 'Week of '.$weekStart->format('j F');
shell_start([
    'title'=>'Schedule', 'portal'=>'student', 'home'=>$studentBase.'index.php',
    'css'=>['css/bs2-portal.css','css/bs2-student-schedule.css'],
    'header'=>['description'=>implode(' · ', $description)],
    'person'=>['name'=>trim($viewer['firstName'].' '.$viewer['surName']), 'role_label'=>'Student',
        'school_label'=>$schoolName, 'account_href'=>$studentBase.'profile.php'],
    'nav'=>family_portal_nav('student', $student, 'schedule'),
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
]);

$weekLinks = static function () use ($weekStart, $monday, $currentWeek, $url): void {
    $previous = $weekStart->modify('-7 days')->format('Y-m-d');
    $following = $weekStart->modify('+7 days')->format('Y-m-d');
    echo '<nav class="student-schedule__weeks" aria-label="Schedule week">';
    if ($previous >= '2000-01-01') {
        ui_link_button(['label'=>'Previous week','href'=>$url($previous),'variant'=>'secondary','icon'=>'chevron-left']);
    }
    if ($monday !== $currentWeek) {
        ui_link_button(['label'=>'This week','href'=>$url($currentWeek),'variant'=>'secondary']);
    }
    if ($following <= '2100-12-31') {
        ui_link_button(['label'=>'Next week','href'=>$url($following),'variant'=>'secondary','icon'=>'chevron-right']);
    }
    echo '</nav>';
};
$lessonText = static function (array $lesson, bool $showTime = false): void {
    if ($lesson['now']) {
        echo '<span class="ui-lesson__now">'.bs2_icon_svg('clock', null, 14).'Now</span>';
    }
    echo '<strong>'.bs2_e($lesson['lesson']).'</strong>';
    if ($showTime) {
        echo '<small>'.bs2_e($lesson['time']).'</small>';
    }
    $detail = family_lesson_detail($lesson);
    if ($detail !== '') {
        echo '<small>'.bs2_e($detail).'</small>';
    }
};
?>
<div data-student-schedule>
    <template data-schedule-loading>
        <?php ui_state(['kind'=>'loading','title'=>'Loading your timetable','text'=>'Fetching lessons and rooms.']); ?>
        <div class="student-schedule__skeleton" aria-hidden="true"><span></span><span></span></div>
    </template>
    <div data-schedule-pending hidden></div>
    <div data-schedule-content>
    <?php if ($state !== null): ?>
        <?php shell_state($state === 'placement'
            ? ['kind'=>'unavailable','title'=>'Timetable not available','text'=>'Your school must confirm your placement before lessons can appear.']
            : ['kind'=>'unavailable','title'=>'Timetable not available','text'=>'Try again in a few minutes.',
                'action'=>['href'=>$url($monday, $selected),'label'=>'Try again']]); ?>
    <?php else: ?>
        <?php if ($invalidWeek): ?>
            <?php ui_alert(['kind'=>'info','title'=>'Showing the current week','text'=>'The week in the link was not recognised.']); ?>
        <?php endif; ?>
        <div class="student-schedule__desktop">
            <?php ui_card_start(['title'=>$weekTitle,'id'=>'student-schedule-week',
                'sub'=>$range.' · '.count($lessons).(count($lessons) === 1 ? ' lesson' : ' lessons')]); ?>
            <?php if ($lessons === []): ?>
                <?php ui_state(['kind'=>'empty','title'=>'No lessons in your timetable','heading_level'=>3,
                    'text'=>'No lessons have been published for this week. Ask the school office if this is not right.']); ?>
            <?php else: ?>
                <div class="ui-timetable">
                    <table class="ui-table ui-timetable__table student-schedule__table">
                        <caption class="bs2-visually-hidden">Published timetable, <?= bs2_e($range) ?></caption>
                        <thead><tr><th scope="col">Period<small>Time</small></th>
                        <?php foreach ($days as $date): ?>
                            <?php $day = new DateTimeImmutable($date); ?>
                            <th scope="col"<?= $date === $today ? ' class="ui-timetable__today" aria-current="date"' : '' ?>>
                                <?= bs2_e($day->format('l')) ?><small><?= $date === $today ? 'Today' : bs2_e($day->format('j M')) ?></small>
                            </th>
                        <?php endforeach; ?>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($periods as $period => $info): ?>
                            <?php $commonTime = count($info['times']) === 1 ? array_key_first($info['times']) : null; ?>
                            <tr><th scope="row"<?= $info['now'] ? ' class="ui-timetable__today"' : '' ?>>
                                <?= bs2_e((string) $period) ?><?php if ($commonTime !== null): ?><small><?= bs2_e($commonTime) ?></small><?php endif; ?>
                            </th>
                            <?php foreach ($days as $date): ?>
                                <td>
                                <?php if (!isset($grid[$period][$date])): ?>
                                    <span class="ui-slot ui-slot--free">No published lesson</span>
                                <?php else: ?>
                                    <?php foreach ($grid[$period][$date] as $lesson): ?>
                                        <div class="ui-slot<?= $lesson['now'] ? ' ui-slot--now' : '' ?>"<?= $lesson['now'] ? ' aria-current="time"' : '' ?>>
                                            <?php $lessonText($lesson, $commonTime === null); ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <?php ui_card_end(); ?>
            <?php $weekLinks(); ?>
        </div>
        <div class="student-schedule__mobile">
            <?php ui_tabs(['label'=>'Schedule days','items'=>array_map(static fn(string $date): array => [
                'label'=>(new DateTimeImmutable($date))->format('D'), 'href'=>$url($monday, $date), 'current'=>$date === $selected,
            ], $mobileDays)]); ?>
            <?php ui_card_start(['title'=>(new DateTimeImmutable($selected))->format('l, j F'),'id'=>'student-schedule-day',
                'sub'=>($selected === $today ? 'Today · ' : '').count($selectedLessons).(count($selectedLessons) === 1 ? ' lesson' : ' lessons')]); ?>
            <?php if ($selectedLessons === []): ?>
                <?php
                $nextText = $next === null ? 'There are no upcoming published lessons in the next two weeks.'
                    : 'Your next published lesson is on '.(new DateTimeImmutable($next['date']))->format('l, j F').' at '.$next['clock'].'.';
                ui_state($lessons === [] && $next === null
                    ? ['kind'=>'empty','title'=>'No lessons in your timetable','text'=>'Ask the school office if this is not right.','heading_level'=>3]
                    : ['kind'=>'empty','title'=>$selected === $today ? 'No lessons today' : 'No lessons on this day',
                        'text'=>$nextText,'heading_level'=>3]);
                ?>
            <?php else: ?>
                <ol class="ui-lessons">
                    <?php foreach ($selectedLessons as $lesson): ?>
                        <li class="ui-lesson<?= $lesson['now'] ? ' ui-lesson--now' : '' ?>"<?= $lesson['now'] ? ' aria-current="time"' : '' ?>>
                            <div class="ui-lesson__link">
                                <span class="ui-lesson__when"><strong><?= bs2_e($lesson['period']) ?></strong><small><?= bs2_e($lesson['time']) ?></small></span>
                                <span class="ui-lesson__what"><?php $lessonText($lesson); ?></span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
            <?php ui_card_end(); ?>
            <?php $weekLinks(); ?>
        </div>
    <?php endif; ?>
    </div>
</div>
<script src="<?= bs2_e(bs2_asset('js/bs2-student-schedule.js')) ?>" defer></script>
<?php shell_end(); ?>