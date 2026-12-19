<?php

declare(strict_types=1);

require_once __DIR__ . '/account_flow.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/family_lesson_release.php';


$viewer = require_role($role);
if (!isset($_SESSION['auth_epoch'])) {
    auth_deny('session_expired','html');
}
if (!in_array($_SERVER['REQUEST_METHOD'] ?? '',['GET','HEAD'],true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}
$grades = ($familyView ?? 'attendance') === 'grades';
$schedule = ($familyView ?? '') === 'schedule';
$title = $grades ? 'Grades' : ($schedule ? 'Schedule' : 'Attendance');
if ($grades) {
    require_once __DIR__ . '/grade_work.php';
}
$rows = [];
$failure = null;
$student = isset($_GET['child']) ? auth_positive_id($_GET['child']) : ($role===ROLE_STUDENT ? $viewer['userID'] : null);
try {
    if ($student === null) throw new SchoolScopeDenied();
    $database = db();
    $actor = (int)$viewer['userID'];
    $epoch = (int)$_SESSION['auth_epoch'];
    $rows = $grades
        ? school_transaction($database,[$actor,$student],static function () use ($database,$actor,$role,$student,$epoch): array {
            $scope = family_record_scope($database,$actor,$role,$student,$epoch);
            return grade_published_for_student($database,$student,null,$scope['school']);
        })
        : family_lesson_releases($database,$actor,$role,$student,$epoch,$schedule ? 'timetable' : 'attendance');
    if (!$grades && !$schedule) {
        $rows = array_merge($rows,family_released_attendance($database,$actor,$role,$student,$epoch));
        usort($rows,static fn(array $a,array $b): int => $b['date'] <=> $a['date']);
    }
} catch (SchoolScopeDenied) {
    http_response_code(404);
    $failure = 'not_found';
} catch (Throwable) {
    error_log('[family records] Released records unavailable.');
    http_response_code(503);
    $failure = 'error';
}

define('BS2_TEMPLATE',true);
require dirname(__DIR__,2) . '/templates/shell/app.php';
$portal = $role===ROLE_PARENT ? 'parent' : 'student';
$overview = bs2_url('portal/v2/'.$portal.'/index.php');
$query = $role === ROLE_PARENT && $student && $failure === null ? '?child='.$student : '';
shell_start([
    'title'=>$title,'portal'=>$portal,
    'person'=>['name'=>trim($viewer['firstName'].' '.$viewer['surName']),'role_label'=>ucfirst($portal)],
    'nav'=>[['label'=>'School','items'=>array_values(array_filter([
        ['label'=>'Overview','href'=>$overview.$query,'icon'=>'home'],
        ['label'=>'Attendance','href'=>bs2_url('portal/v2/'.$portal.'/attendance.php').$query,'icon'=>'calendar','current'=>!$grades && !$schedule],
        ['label'=>'Grades','href'=>bs2_url('portal/v2/'.$portal.'/grades.php').$query,'current'=>$grades],
        ['label'=>'Schedule','href'=>bs2_url('portal/v2/'.$portal.'/schedule.php').$query,'current'=>$schedule],
        ['label'=>'Documents','href'=>bs2_url('portal/v2/'.$portal.'/documents.php').$query],
        ['label'=>'Reports','href'=>bs2_url('portal/v2/'.$portal.'/reports.php').$query],
    ]))]],
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
]);
if ($failure !== null) {
    shell_state(['kind'=>$failure,'title'=>$title.' unavailable','text'=>'Choose a verified account and try again.']);
} elseif (!$rows) {
    shell_state(['kind'=>'empty','title'=>'No '.strtolower($title).' released','text'=>'Records appear after the school releases them.']);
} elseif ($grades) {
    echo '<section><table><caption>School-released grades</caption><thead><tr><th scope="col">Assignment</th><th scope="col">Subject</th><th scope="col">Score</th><th scope="col">Grade</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $score = $row['points'] === null ? 'Not scored' : $row['points'].' / '.$row['max_points'];
        echo '<tr><th scope="row">'.bs2_e($row['title']).'</th><td>'.bs2_e($row['subject_name'])
            .'</td><td>'.bs2_e($score).'</td><td>'.bs2_e($row['letter'] ?? 'Not available').'</td></tr>';
    }
    echo '</tbody></table></section>';
} elseif ($schedule) {
    echo '<ul>';
    foreach ($rows as $row) {
        $time = (new DateTimeImmutable($row['starts_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($row['timezone']));
        echo '<li>'.bs2_e($time->format('D, M j ? g:i a').' ? '.$row['period'].' ? '.$row['lesson']).'</li>';
    }
    echo '</ul>';
} else {
    echo '<section aria-labelledby="released-heading"><h2 id="released-heading">Released attendance</h2>';
    echo '<table><caption>Most recent school-released attendance</caption><thead><tr><th scope="col">Date</th><th scope="col">Period</th><th scope="col">Status</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr><th scope="row">' . bs2_e($row['date']) . '</th><td>' . bs2_e($row['period'])
            . '</td><td>' . bs2_e(ucfirst($row['status'])) . '</td></tr>';
    }
    echo '</tbody></table></section>';
}
shell_end();
