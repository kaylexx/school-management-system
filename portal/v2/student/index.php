<?php
declare(strict_types=1);

require_once __DIR__.'/../../lib/account_flow.php';
require_once __DIR__.'/../../lib/db.php';
require_once __DIR__.'/../../lib/family_attendance.php';
require_once __DIR__.'/../../lib/grade_work.php';

$viewer = require_role(ROLE_STUDENT);
if (!isset($_SESSION['auth_epoch'])) {
    auth_deny('session_expired','html');
}
if (!in_array($_SERVER['REQUEST_METHOD'] ?? '',['GET','HEAD'],true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}

$student = (int)$viewer['userID'];
$epoch = (int)$_SESSION['auth_epoch'];
$grades = [];
$state = null;
try {
    $database = db();
    $grades = school_transaction($database,[$student],static function () use ($database,$student,$epoch): array {
        $scope = family_record_scope($database,$student,ROLE_STUDENT,$student,$epoch);
        return array_slice(grade_published_for_student($database,$student,null,$scope['school']),0,3);
    });
} catch (SchoolScopeDenied) {
    $state = ['kind'=>'unavailable','title'=>'School records unavailable','text'=>'Your school must confirm your placement before records can appear.'];
} catch (Throwable) {
    error_log('[student overview] Released grades unavailable.');
    $state = ['kind'=>'error','title'=>'Grades temporarily unavailable','text'=>'Try again later.'];
}

define('BS2_TEMPLATE',true);
require dirname(__DIR__,3).'/templates/shell/app.php';
require_once dirname(__DIR__,3).'/templates/ui/portal.php';
$base = bs2_url('portal/v2/student/');
shell_start([
    'title'=>'Hello, '.$viewer['firstName'],'portal'=>'student','css'=>['css/bs2-portal.css'],
    'person'=>['name'=>trim($viewer['firstName'].' '.$viewer['surName']),'role_label'=>'Student','account_href'=>bs2_url('portal/v2/student/profile.php')],
    'nav'=>[['label'=>'My school','items'=>[
        ['label'=>'Overview','href'=>$base.'index.php','icon'=>'home','current'=>true],
        ['label'=>'Grades','href'=>$base.'grades.php'],
        ['label'=>'Attendance','href'=>$base.'attendance.php','icon'=>'calendar'],
        ['label'=>'Schedule','href'=>$base.'schedule.php'],
        ['label'=>'Documents','href'=>$base.'documents.php'],
        ['label'=>'Reports','href'=>$base.'reports.php'],
    ]]],
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
]);
ui_card_start(['title'=>'Latest grades']);
if ($state !== null) {
    shell_state($state);
} elseif (!$grades) {
    echo '<p>Your latest grades appear here after the school publishes them.</p>';
} else {
    echo '<ul class="ui-list">';
    foreach ($grades as $row) {
        $score = $row['percent'] === null ? 'Not scored' : $row['percent'].'%';
        ui_list_row(['title'=>$row['subject_name'].' ? '.$row['title'],'detail'=>$score]);
    }
    echo '</ul>';
    ui_link_button(['label'=>'View grades','href'=>$base.'grades.php','variant'=>'secondary']);
}
ui_card_end();
shell_end();
