<?php
declare(strict_types=1);

require_once __DIR__.'/../../lib/account_flow.php';
require_once __DIR__.'/../../lib/db.php';
require_once __DIR__.'/../../lib/family_overview.php';
require_once __DIR__.'/../../lib/communications.php';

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
$now = new DateTimeImmutable('now', timetable_zone());
$day = $now->format('Y-m-d');
[$monday, $friday] = family_week($day);
$identity = null;
$state = null;
try {
    $database = db();
    $identity = school_transaction($database, [$student], static function () use ($database, $student, $epoch, $day): array {
        $scope = family_record_scope($database, $student, ROLE_STUDENT, $student, $epoch);
        return [
            'school' => school_query($database, 'SELECT schoolName FROM schooltable WHERE schoolID=?', [$scope['school']])->fetchColumn(),
            'classes' => family_class_names($database, $student, $day),
            'year' => timetable_year($database, $scope['school'], $day)['year_id'] ?? null,
        ];
    });
} catch (SchoolScopeDenied) {
    $state = ['kind'=>'unavailable', 'title'=>'School records unavailable', 'text'=>'Your school must confirm your placement before records can appear.'];
} catch (Throwable) {
    error_log('[student overview] Verified school context unavailable.');
    http_response_code(503);
    $state = ['kind'=>'error', 'title'=>'Overview temporarily unavailable', 'text'=>'Try again later.'];
}

$read = ['schedule'=>null, 'work'=>null, 'attendance'=>null];
if ($identity !== null) {
    $readers = [
        'schedule' => static fn(): array => family_day_lessons($database, $student, ROLE_STUDENT, $student, $epoch, $day),
        'work' => static fn(): array => family_published_work($database, $student, ROLE_STUDENT, $student, $epoch),
        'attendance' => static fn(): array => family_week_attendance($database, $student, ROLE_STUDENT, $student, $epoch, $monday, $friday),
    ];
    foreach ($readers as $section => $reader) {
        try {
            $read[$section] = $reader();
        } catch (Throwable) {
            error_log('[student overview] Section unavailable: '.$section);
        }
    }
}
['schedule'=>$lessons, 'work'=>$work, 'attendance'=>$attendance] = $read;
$nextLesson = null;
if ($lessons === []) {
    try {
        $upcoming = family_lessons_between($database, $student, ROLE_STUDENT, $student, $epoch,
            $now->modify('+1 day')->format('Y-m-d'), $now->modify('+14 days')->format('Y-m-d'));
        $nextLesson = $upcoming[0] ?? null;
    } catch (Throwable) {
        error_log('[student overview] Next published lesson unavailable.');
    }
}

$todo = array_values(array_filter($work ?? [], static fn(array $row): bool =>
    $row['percent'] === null && $row['due_day'] >= $day));
usort($todo, static fn(array $a, array $b): int => [$a['due_day'], $a['work_id']] <=> [$b['due_day'], $b['work_id']]);
$dueToday = count(array_filter($todo, static fn(array $row): bool => $row['due_day'] === $day));
$graded = array_values(array_filter($work ?? [], static fn(array $row): bool => $row['percent'] !== null));
usort($graded, static fn(array $a, array $b): int => [$b['published_at'], $b['work_id']] <=> [$a['published_at'], $a['work_id']]);
$yearGrades = array_filter($graded, static fn(array $row): bool => (string) $row['year_id'] === (string) $identity['year']);
$average = family_mean(array_column($yearGrades, 'percent'));

// "From the school" (S-01 update, DR-20): at most 3 announcements, newest first, read only. A short text is
// read in the card; a longer one opens in a panel (?announcement=N). The card is left out when there are none.
const S01_SHORT = 250;
$news = [];
$panel = null;
if ($identity !== null) {
    try {
        $all = comm_announcements_for($database, $student);
        $news = array_slice($all, 0, 3);
        $asked = auth_positive_id($_GET['announcement'] ?? null);
        foreach ($asked === null ? [] : $all as $row) {
            if ($row['announcement_id'] === $asked) {
                $panel = $row;
            }
        }
        // Read once the whole text is on screen: in the card, or in the panel that was asked for.
        foreach ([...array_filter($news, static fn(array $row): bool => mb_strlen($row['body'], 'UTF-8') <= S01_SHORT), ...($panel ? [$panel] : [])] as $row) {
            if ($row['unread']) {
                comm_announcement_read($database, $student, $row['announcement_id']);
            }
        }
    } catch (Throwable $e) {
        error_log('[student overview] Announcements unavailable ('.get_class($e).').');
        $news = [];
        $panel = null;
    }
}
$excerpt = static function (string $body): string {
    if (mb_strlen($body, 'UTF-8') <= S01_SHORT) {
        return $body;
    }
    $cut = mb_substr($body, 0, 100, 'UTF-8'); // about two lines in the card; the panel has the rest
    $space = mb_strrpos($cut, ' ', 0, 'UTF-8');
    return rtrim($space > 40 ? mb_substr($cut, 0, $space, 'UTF-8') : $cut, " ,.;:").'…';
};

define('BS2_TEMPLATE', true);
require dirname(__DIR__, 3).'/templates/shell/app.php';
require_once dirname(__DIR__, 3).'/templates/ui/portal.php';

$page = static fn(string $route): string => bs2_url('portal/v2/student/'.$route.'.php');
$nav = family_portal_nav('student', $student, 'index');
shell_start([
    'title'=>'Hello, '.$viewer['firstName'],
    'portal'=>'student',
    'css'=>['css/bs2-portal.css', 'css/bs2-student-overview.css'],
    'home'=>$page('index'),
    'header'=>['description'=>implode(' · ', [$now->format('l, j F Y'), ...($identity['classes'] ?? [])])],
    'person'=>['name'=>trim($viewer['firstName'].' '.$viewer['surName']), 'role_label'=>'Student',
        'school_label'=>($identity['school'] ?? null) ?: null, 'account_href'=>$page('profile')],
    'nav'=>$nav,
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'), 'csrf_field'=>'csrf', 'csrf_token'=>account_csrf_token('sign-out')],
]);
if ($state !== null) {
    shell_state($state);
    shell_end();
    return;
}
?>
<div class="student-overview">
    <section class="student-overview__metrics" aria-label="School at a glance">
        <?php
        ui_metric(['label'=>'Lessons today', 'value'=>$lessons === null ? null : count($lessons), 'icon'=>'calendar',
            'detail'=>$lessons === null ? 'Schedule unavailable' : ($lessons ? 'On your published schedule' : 'No lessons published for today')]);
        ui_metric(['label'=>'Due today', 'value'=>$work === null ? null : $dueToday, 'icon'=>'clock', 'tone'=>'warning',
            'detail'=>$work === null ? 'Assignments unavailable' : ($dueToday ? 'Published work due today' : 'No published work due today')]);
        ui_metric(['label'=>'Average', 'value'=>$average === null ? null : family_percent($average).'%', 'icon'=>'chart',
            'detail'=>$work === null ? 'Grades unavailable' : ($average === null ? 'No released scores this school year' : 'Released scores this school year')]);
        ui_metric(['label'=>'Absent this week', 'value'=>empty($attendance['total']) ? null : count($attendance['by']['absent']),
            'icon'=>'calendar-check', 'detail'=>$attendance === null ? 'Attendance unavailable'
                : ($attendance['total'] ? 'Of '.$attendance['total'].' released marks' : 'No attendance released this week')]);
        ?>
    </section>
    <div class="student-overview__panels">
        <?php ui_card_start(['title'=>'Today’s lessons', 'id'=>'student-lessons']); ?>
        <?php if ($lessons === null): ?>
            <?php ui_state(['kind'=>'unavailable', 'title'=>'Schedule not available',
                'text'=>'Your lessons couldn’t be loaded right now.', 'heading_level'=>3,
                'action'=>['label'=>'Try again', 'href'=>$page('index')]]); ?>
        <?php elseif ($lessons === []): ?>
            <?php ui_state(['kind'=>'empty', 'title'=>'No lessons today', 'heading_level'=>3,
                'text'=>$nextLesson === null ? 'There are no upcoming lessons published in the next two weeks.'
                    : 'Your next lesson is on '.(new DateTimeImmutable($nextLesson['date']))->format('l, j F').' at '.$nextLesson['clock'].'.',
                'action'=>['label'=>'View schedule', 'href'=>$page('schedule')]]); ?>
        <?php else: ?>
            <ul class="student-overview__lessons">
                <?php foreach ($lessons as $lesson): ?>
                    <li class="student-overview__lesson<?= $lesson['now'] ? ' student-overview__lesson--current' : '' ?>">
                        <div><strong><?= bs2_e($lesson['period']) ?></strong><small><?= bs2_e($lesson['time']) ?></small></div>
                        <div><strong><?= bs2_e($lesson['lesson']) ?></strong>
                            <?php if ($detail = family_lesson_detail($lesson)): ?><small><?= bs2_e($detail) ?></small><?php endif; ?>
                        </div>
                        <?php if ($lesson['now']): ?><span class="student-overview__now"><?= bs2_icon_svg('clock', null, 14) ?> Now</span><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <?php ui_card_end(); ?>
        <div class="student-overview__aside">
            <?php ui_card_start(['title'=>'Work to do', 'id'=>'student-work']); ?>
            <?php if (!$todo): ?>
                <p class="student-overview__muted"><?= $work === null ? 'Your assignments couldn’t be loaded right now.' : 'No upcoming published work is due.' ?></p>
            <?php else: ?>
                <ul class="student-overview__work">
                    <?php foreach (array_slice($todo, 0, 3) as $item): ?>
                        <?php $due = $item['due_day'] === $day ? 'Due today' : 'Due '.(new DateTimeImmutable($item['due_day']))->format('j F'); ?>
                        <li><a href="<?= bs2_e($page('assignments').'?work='.(int) $item['work_id']) ?>">
                            <span><strong><?= bs2_e($item['title']) ?></strong><small><?= bs2_e($item['subject_name'].' · '.$due) ?></small></span>
                            <?= bs2_icon_svg('chevron-right', null, 16) ?>
                        </a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php ui_link_button(['label'=>'View all work', 'href'=>$page('assignments'), 'variant'=>'secondary']); ?>
            <?php ui_card_end(); ?>

            <div data-student-grades>
            <?php ui_card_start(['title'=>'Latest grades', 'id'=>'student-grades']); ?>
            <?php if ($work === null): ?>
                <div data-student-grades-retry>
                    <?php ui_state(['kind'=>'unavailable', 'title'=>'Grades not available', 'heading_level'=>3,
                        'text'=>'The rest of the page still works.', 'action'=>['label'=>'Try again', 'href'=>$page('index')]]); ?>
                </div>
                <template data-student-grades-loading>
                    <?php ui_state(['kind'=>'loading', 'title'=>'Loading your grades', 'heading_level'=>3,
                        'text'=>'Fetching your latest grades.']); ?>
                    <div class="student-overview__skeleton" aria-hidden="true"><span></span><span></span></div>
                </template>
            <?php elseif (!$graded): ?>
                <p class="student-overview__muted">Your grades will appear here once the school releases them.</p>
            <?php else: ?>
                <ul class="student-overview__grades">
                    <?php foreach (array_slice($graded, 0, 3) as $row): ?>
                        <li><span><?= bs2_e($row['subject_name'].' · '.$row['title']) ?></span>
                            <span><strong><?= bs2_e((string) $row['percent']) ?>%</strong><?php if ($row['letter'] !== null): ?> <span><?= bs2_e((string) $row['letter']) ?></span><?php endif; ?></span></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php if ($work !== null) { ui_link_button(['label'=>'View all grades', 'href'=>$page('grades'), 'variant'=>'secondary']); } ?>
            <?php ui_card_end(); ?>
            </div>

            <?php if ($news !== []): ?>
            <?php ui_card_start(['title'=>'From the school', 'id'=>'student-news', 'class'=>'s01-news',
                'sub'=>($identity['classes'][0] ?? null) ? 'Announcements for '.$identity['classes'][0] : 'Announcements from your school']); ?>
                <ul class="s01-news__list">
                    <?php foreach ($news as $row): ?>
                        <li class="s01-news__item">
                        <?php if (mb_strlen($row['body'], 'UTF-8') > S01_SHORT): ?>
                            <a class="s01-news__link" href="<?= bs2_e($page('index').'?announcement='.$row['announcement_id']) ?>"><span class="s01-news__text"><strong><?= bs2_e($row['title']) ?></strong><span><?= bs2_e($excerpt($row['body'])) ?></span></span><?= bs2_icon_svg('chevron-right', null, 18) ?></a>
                        <?php else: ?>
                            <strong><?= bs2_e($row['title']) ?></strong><span><?= bs2_e($row['body']) ?></span>
                        <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php ui_card_end(); ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php if ($panel !== null): ?>
<dialog class="ui-dialog ui-sidepanel s01-panel" id="news-panel" aria-labelledby="news-panel-title" open data-bs2-modal data-bs2-return="<?= bs2_e($page('index')) ?>">
    <div class="ui-sidepanel__head"><h2 class="ui-sidepanel__title" id="news-panel-title"><?= bs2_e($panel['title']) ?></h2>
        <a class="bs2-icon-btn bs2-icon-btn--plain" href="<?= bs2_e($page('index')) ?>" aria-label="Close"><?= bs2_icon_svg('close') ?></a></div>
    <div class="ui-sidepanel__body">
        <?php ui_facts(['From'=>$panel['sender'], 'Date'=>(new DateTimeImmutable($panel['sent_at'], new DateTimeZone('UTC')))->setTimezone(timetable_zone())->format('j F Y')], 's01-panel__facts'); ?>
        <p class="s01-panel__text"><?= nl2br(bs2_e($panel['body'])) ?></p>
    </div>
</dialog>
<?php endif; ?>
<script src="<?= bs2_e(bs2_asset('js/bs2-portal.js')) ?>" defer></script>
<script src="<?= bs2_e(bs2_asset('js/bs2-student-overview.js')) ?>" defer></script>
<?php shell_end(); ?>