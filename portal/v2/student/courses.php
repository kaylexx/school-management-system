<?php
declare(strict_types=1);

// S-06 Courses and Course detail: Figma Notes 122:30501.
require_once __DIR__.'/../../lib/account_flow.php';
require_once __DIR__.'/../../lib/db.php';
require_once __DIR__.'/../../lib/documents.php';
require_once __DIR__.'/../../lib/family_overview.php';
require_once __DIR__.'/../../lib/principal_portal.php';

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
// Student pages that Back may return to (D-049, D-051: Back goes to the previous screen of the same portal).
const S06_PAGES = [
    'index' => 'portal/v2/student/index.php', 'grades' => 'portal/v2/student/grades.php',
    'attendance' => 'portal/v2/student/attendance.php', 'assignments' => 'portal/v2/student/assignments.php',
    'schedule' => 'portal/v2/student/schedule.php', 'courses' => 'portal/v2/student/courses.php',
    'documents' => 'portal/v2/student/documents.php', 'profile' => 'portal/v2/student/profile.php',
];

$requested = $_GET['subject'] ?? null;
$subject = auth_positive_id($requested);
$today = grade_today();
[$monday] = family_week($today);
$sunday = (new DateTimeImmutable($monday))->modify('+6 days')->format('Y-m-d');
$state = $schoolName = $year = null;
$courses = $work = $recentLessons = $weeklyMarks = [];
try {
    $database = db();
    [$scope, $schoolName, $year, $courses, $work, $subjectNames] = school_transaction($database, [$student],
        static function () use ($database, $student, $epoch, $today): array {
            $scope = family_record_scope($database, $student, ROLE_STUDENT, $student, $epoch);
            $school = $scope['school'];
            $name = school_query($database, 'SELECT schoolName FROM schooltable WHERE schoolID=?', [$school])->fetchColumn();
            $year = timetable_year($database, $school, $today);
            $facts = document_student_facts($database, $student);
            $courses = [];
            if ($year !== null && !empty($facts['classes'])) {
                foreach (timetable_assignments($database, $school, $today) as $assignment) {
                    if ($assignment['first_day'] > $today || !in_array((int)$assignment['class_id'], $facts['classes'], true)) {
                        continue;
                    }
                    $id = (int)$assignment['subject_id'];
                    $courses[$id] ??= ['name'=>$assignment['subject_name'], 'teachers'=>[], 'rooms'=>[], 'work'=>[]];
                    if ($assignment['teacher_name'] !== '') {
                        $courses[$id]['teachers'][$assignment['teacher_name']] = true;
                    }
                }
            }
            $work = $year === null ? [] : grade_published_for_student($database, $student, (int)$year['year_id'], $school);
            $names = $year === null ? [] : school_query($database,
                'SELECT subject_id, subject_name FROM academic_subject_catalogue WHERE school_id=?', [$school])->fetchAll(PDO::FETCH_KEY_PAIR);
            return [$scope, $name ?: null, $year, $courses, $work, $names];
        }
    );
    if ($year !== null) {
        // Courses are all subjects of this year (S-06), so membership looks back eight weeks, not only at this week:
        // a holiday week has no lessons, and the list must not shrink to the verified assignments then.
        $from = max($year['begins'], (new DateTimeImmutable($monday))->modify('-8 weeks')->format('Y-m-d'));
        $recentLessons = family_lesson_releases($database, $student, ROLE_STUDENT, $student, $epoch, 'timetable', $from, $sunday, 500);
        // A published lesson on the student's verified roster is independent evidence of course membership.
        foreach ($recentLessons as $lesson) {
            if ($lesson['date'] < $year['begins'] || $lesson['date'] > $year['ends']
                || !preg_match('/^academic-subject:([1-9][0-9]*)$/D', $lesson['subject_ref'], $match)) {
                continue;
            }
            $id = (int)$match[1];
            if (!isset($subjectNames[$id])) {
                continue;
            }
            $courses[$id] ??= ['name'=>$subjectNames[$id], 'teachers'=>[], 'rooms'=>[], 'work'=>[]];
            if ($lesson['teacher'] !== '') {
                $courses[$id]['teachers'][$lesson['teacher']] = true;
            }
        }
        // Published work is released to the student's own class, so its subject is a course of this year too.
        foreach ($work as $item) {
            $id = (int) ($item['subject_id'] ?? 0);
            if ($id > 0 && isset($subjectNames[$id])) {
                $courses[$id] ??= ['name'=>$subjectNames[$id], 'teachers'=>[], 'rooms'=>[], 'work'=>[]];
            }
        }
        if ($subject !== null && isset($courses[$subject])) {
            $weeklyMarks = family_lesson_releases($database, $student, ROLE_STUDENT, $student, $epoch, 'attendance', $monday, $sunday, 500);
        }
        // If the student changed placement between releases, discard all data from this request.
        school_transaction($database, [$student], static function () use ($database, $student, $epoch, $scope): void {
            if (family_record_scope($database, $student, ROLE_STUDENT, $student, $epoch) !== $scope) {
                throw new SchoolScopeDenied();
            }
        });
    }
    if ($requested !== null && ($subject === null || !isset($courses[$subject]))) {
        throw new SchoolScopeDenied();
    }
} catch (SchoolScopeDenied) {
    http_response_code(404);
    $state = $requested === null ? 'placement' : 'denied';
} catch (Throwable) {
    http_response_code(503);
    error_log('[student courses] Released course information unavailable.');
    $state = 'unavailable';
}

$lessons = $marks = [];
$attended = 0;
if ($state === null) {
    foreach ($work as $item) {
        $id = (int)$item['subject_id'];
        if (isset($courses[$id])) {
            $courses[$id]['work'][] = $item;
        }
    }
    // Releases already prove school, roster, placement, and publication. Match the canonical subject.
    $subjectRefs = [];
    foreach (array_keys($courses) as $id) {
        $subjectRefs['academic-subject:'.$id] = $id;
    }
    // Room: the latest published lesson of the course in the last eight weeks (newest first).
    foreach ($recentLessons as $lesson) {
        $id = $subjectRefs[$lesson['subject_ref']] ?? null;
        if ($id !== null && $courses[$id]['rooms'] === [] && !empty($lesson['room'])) {
            $courses[$id]['rooms'][$lesson['room']] = true;
        }
    }
    // Lessons a week (S-06): the course's lessons in its latest published week of the last eight, so a
    // holiday week does not read as "no lessons". Oldest first, as the Lessons card lists them.
    $latestWeek = null;
    foreach ($recentLessons as $lesson) {
        // School days are Monday to Friday (D-053), as on Schedule.
        if (($subjectRefs[$lesson['subject_ref']] ?? null) !== $subject || (int) (new DateTimeImmutable($lesson['date']))->format('N') > 5) {
            continue;
        }
        $week = family_week($lesson['date'])[0];
        if ($latestWeek === null || $week > $latestWeek) {
            $latestWeek = $week;
            $lessons = [];
        }
        if ($week === $latestWeek) {
            $lessons[] = $lesson;
        }
    }
    usort($lessons, static fn(array $a, array $b): int => [$a['date'], $a['period']] <=> [$b['date'], $b['period']]);
    foreach ($weeklyMarks as $mark) {
        if (($subjectRefs[$mark['subject_ref']] ?? null) !== $subject || !in_array($mark['status'], ['present','late','absent'], true)) {
            continue;
        }
        $marks[] = $mark;
        $attended += (int)($mark['status'] !== 'absent');
    }
    foreach ($courses as &$course) {
        $course['graded'] = array_filter($course['work'], static fn(array $item): bool => $item['percent'] !== null);
        $course['average'] = family_mean(array_column($course['graded'], 'percent'));
        $course['teacher'] = implode(', ', array_keys($course['teachers']));
        $course['room'] = implode(', ', array_keys($course['rooms']));
    }
    unset($course);
    uasort($courses, static fn(array $a, array $b): int => strnatcasecmp($a['name'], $b['name']));
}

define('BS2_TEMPLATE', true);
require dirname(__DIR__, 3).'/templates/shell/app.php';
require_once dirname(__DIR__, 3).'/templates/ui/portal.php';
$base = bs2_url('portal/v2/student/');
$address = $base.'courses.php';
$detail = $state === null && $subject !== null ? $courses[$subject] : null;
$description = [count($courses).(count($courses) === 1 ? ' course' : ' courses')];
if ($year !== null) {
    $start = substr($year['begins'], 0, 4);
    $end = substr($year['ends'], 0, 4);
    $description[] = 'School year '.$start.($start !== $end ? '–'.substr($end, -2) : '');
}
shell_start([
    'title'=>$detail['name'] ?? 'Courses', 'portal'=>'student', 'home'=>$base.'index.php',
    'css'=>['css/bs2-portal.css','css/bs2-student-courses.css'],
    'header'=>$detail === null ? ['description'=>$state === null ? implode(' · ', $description) : ''] : [
        'hidden'=>true, 'breadcrumbs'=>[
            ['label'=>'Overview','href'=>$base.'index.php'],
            ['label'=>'Courses','href'=>$address],
            ['label'=>$detail['name']],
        ],
    ],
    'person'=>['name'=>trim($viewer['firstName'].' '.$viewer['surName']), 'role_label'=>'Student',
        'school_label'=>$schoolName, 'account_href'=>$base.'profile.php'],
    'nav'=>family_portal_nav('student', $student, 'courses'),
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
]);
?>
<div data-student-courses>
    <template data-course-loading>
        <?php ui_state(['kind'=>'loading','title'=>'Loading your courses','text'=>'Fetching this school year.']); ?>
        <div class="student-courses__skeleton" aria-hidden="true"><span></span><span></span></div>
    </template>
    <div data-courses-pending hidden></div>
    <div data-courses-content>
    <?php if ($state !== null): ?>
        <?php shell_state(match ($state) {
            'denied' => ['kind'=>'denied','title'=>'You cannot open this course','text'=>'It may belong to another class.',
                'action'=>['href'=>$base.'index.php','label'=>'Go to overview']],
            'placement' => ['kind'=>'unavailable','title'=>'Courses not available',
                'text'=>'Your school must confirm your placement before courses can appear.'],
            default => ['kind'=>'unavailable','title'=>'Courses not available','text'=>'Try again in a few minutes.',
                'action'=>['href'=>$address.($subject === null ? '' : '?subject='.$subject),'label'=>'Try again']],
        }); ?>
    <?php elseif ($courses === []): ?>
        <?php shell_state(['kind'=>'empty','title'=>'No courses yet','text'=>'Ask the school office if this is not right.']); ?>
    <?php elseif ($detail === null): ?>
        <div class="ui-table-wrap student-courses__desktop">
            <table class="ui-table student-courses__table">
                <caption class="bs2-visually-hidden">Your courses this school year</caption>
                <thead><tr><th scope="col">Course</th><th scope="col">Room</th><th scope="col" class="ui-num">Average</th>
                    <th scope="col" class="ui-end">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($courses as $id => $course): ?>
                    <?php $href = $address.'?subject='.$id; ?>
                    <tr><th scope="row">
                        <a class="student-courses__name" href="<?= bs2_e($href) ?>"><?= bs2_e($course['name']) ?></a>
                        <?php if ($course['teacher'] !== ''): ?><small><?= bs2_e($course['teacher']) ?></small><?php endif; ?>
                    </th>
                    <td><?= bs2_e($course['room'] ?: 'Not recorded') ?></td>
                    <td class="ui-num"><strong><?= bs2_e(grade_percent_label($course['average']) ?: 'No grade yet') ?></strong></td>
                    <td class="ui-end"><a class="student-courses__open" href="<?= bs2_e($href) ?>" aria-label="<?= bs2_e('Open '.$course['name']) ?>">Open</a></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <ul class="ui-workcards student-courses__list" aria-label="Your courses this school year">
            <?php foreach ($courses as $id => $course): ?>
                <li><a class="ui-workcards__link" href="<?= bs2_e($address.'?subject='.$id) ?>">
                    <span class="ui-workcards__text"><strong><?= bs2_e($course['name']) ?></strong><span><?= bs2_e(implode(' · ',
                        array_filter([$course['teacher'], grade_percent_label($course['average']) ?: 'No grade yet']))) ?></span></span>
                    <?= bs2_icon_svg('chevron-right', null, 18) ?></a></li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <?php // On a phone the breadcrumbs give way to Back, to the previous Student screen (D-049, D-051). ?>
        <a class="ui-studentrec__back student-courses__back" href="<?= bs2_e(bs2_back_href(S06_PAGES, 'bs2_student_back', 'courses', $address, 'subject')) ?>"><?= bs2_icon_svg('chevron-left', null, 16) ?>Back</a>
        <section class="ui-card student-courses__summary" aria-labelledby="student-course-title">
            <div class="student-courses__identity">
                <span class="bs2-avatar" aria-hidden="true"><?= bs2_e(bs2_initials_text($detail['name'])) ?></span>
                <div>
                    <h1 id="student-course-title"><?= bs2_e($detail['name']) ?></h1>
                    <?php $context = implode(' · ', array_filter([$detail['teacher'], $detail['room']])); ?>
                    <?php if ($context !== ''): ?><p><?= bs2_e($context) ?></p><?php endif; ?>
                </div>
            </div>
            <?php ui_facts([
                'Average'=>grade_percent_label($detail['average']) ?: 'No grade yet',
                'Lessons a week'=>count($lessons),
                'Graded work'=>count($detail['graded']),
                'Attended this week'=>$marks === [] ? 'No released marks' : $attended.' of '.count($marks),
            ], 'ui-facts--row student-courses__facts'); ?>
        </section>
        <div class="ui-grid ui-grid--main-aside student-courses__detail">
            <?php ui_card_start(['title'=>'Your work','id'=>'student-course-work']); ?>
            <?php if ($detail['work'] === []): ?>
                <p>No work has been released for this course.</p>
            <?php else: ?>
                <div class="ui-table-wrap student-courses__desktop">
                    <table class="ui-table student-courses__work">
                        <caption class="bs2-visually-hidden">Your released work for <?= bs2_e($detail['name']) ?></caption>
                        <thead><tr><th scope="col">Work</th><th scope="col">Due</th><th scope="col" class="ui-num">Points</th>
                            <th scope="col" class="ui-num">Percentage</th></tr></thead>
                        <tbody>
                        <?php foreach ($detail['work'] as $item): ?>
                            <tr><th scope="row">
                                <a class="student-courses__name" href="<?= bs2_e($base.'assignments.php?work='.(int)$item['work_id']) ?>"><?= bs2_e($item['title']) ?></a>
                                <small><?= bs2_e(GRADE_WORK_TYPES[$item['work_type']] ?? 'Work') ?></small>
                            </th><td><?= bs2_e(grade_day_label($item['due_day'])) ?></td>
                            <td class="ui-num"><?= $item['points'] === null ? '—' : bs2_e(grade_points_label($item['points']).' / '.grade_points_label((string)$item['max_points'])) ?></td>
                            <td class="ui-num"><strong><?= bs2_e(grade_percent_label($item['percent']) ?: '—') ?></strong></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <ul class="ui-workcards student-courses__worklist" aria-label="<?= bs2_e('Your released work for '.$detail['name']) ?>">
                    <?php foreach ($detail['work'] as $item): ?>
                        <li><a class="ui-workcards__link" href="<?= bs2_e($base.'assignments.php?work='.(int)$item['work_id']) ?>">
                            <span class="ui-workcards__text"><strong><?= bs2_e($item['title']) ?></strong><span><?= bs2_e($item['points'] === null
                                ? 'Due '.grade_day_label($item['due_day']).' · not graded yet'
                                : grade_points_label($item['points']).' / '.grade_points_label((string)$item['max_points'])
                                    .' points · '.grade_percent_label($item['percent'])) ?></span></span>
                            <?= bs2_icon_svg('chevron-right', null, 18) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php ui_card_end(); ?>

            <div class="ui-stack">
                <?php ui_card_start(['title'=>'Lessons','id'=>'student-course-lessons']); ?>
                <?php if ($lessons === []): ?>
                    <p>No lessons have been published for this course yet.</p>
                <?php else: ?>
                    <dl class="ui-facts student-courses__lessons">
                        <?php foreach ($lessons as $lesson): ?>
                            <div><dt><?= bs2_e((new DateTimeImmutable($lesson['date']))->format('l')) ?></dt>
                                <dd><?= bs2_e(family_period_label($lesson['period'])) ?></dd></div>
                        <?php endforeach; ?>
                    </dl>
                <?php endif; ?>
                <?php ui_card_end(); ?>

                <?php ui_card_start(['title'=>'Attendance this week','id'=>'student-course-attendance']); ?>
                <?php if ($marks === []): ?>
                    <p>No attendance marks have been released for this course this week.</p>
                <?php else: ?>
                    <ul class="ui-list student-courses__marks">
                    <?php foreach ($marks as $mark): ?>
                        <li class="ui-list__row"><div class="ui-list__link">
                            <span class="ui-list__text"><strong><?= bs2_e((new DateTimeImmutable($mark['date']))->format('l j F')) ?></strong>
                                <small><?= bs2_e(family_period_label($mark['period'])) ?></small></span>
                            <?php ui_mark($mark['status']); ?>
                        </div></li>
                    <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <?php ui_card_end(); ?>
            </div>
        </div>
    <?php endif; ?>
    </div>
</div>
<script src="<?= bs2_e(bs2_asset('js/bs2-student-courses.js')) ?>" defer></script>
<?php shell_end(); ?>