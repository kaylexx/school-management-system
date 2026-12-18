<?php

declare(strict_types=1);

require_once __DIR__ . '/account_flow.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/family_attendance.php';


$viewer = require_role($role);
if (!isset($_SESSION['auth_epoch'])) {
    auth_deny('session_expired','html');
}
if (!in_array($_SERVER['REQUEST_METHOD'] ?? '',['GET','HEAD'],true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}
$rows = [];
$failure = null;
$student = isset($_GET['child']) ? auth_positive_id($_GET['child']) : ($role===ROLE_STUDENT ? $viewer['userID'] : null);
try {
    if ($student === null) throw new SchoolScopeDenied();
    $rows = family_released_attendance(db(),$viewer['userID'],$role,$student,(int)$_SESSION['auth_epoch']);
} catch (SchoolScopeDenied) {
    http_response_code(404);
    $failure = 'not_found';
} catch (Throwable) {
    error_log('[family attendance] Released records unavailable.');
    http_response_code(503);
    $failure = 'error';
}

define('BS2_TEMPLATE',true);
require dirname(__DIR__,2) . '/templates/shell/app.php';
$portal = $role===ROLE_PARENT ? 'parent' : 'student';
$overview = $role===ROLE_PARENT ? bs2_url('portal/v2/parent/index.php') : null;
shell_start([
    'title'=>'Attendance','portal'=>$portal,
    'person'=>['name'=>trim($viewer['firstName'].' '.$viewer['surName']),'role_label'=>ucfirst($portal)],
    'nav'=>[['label'=>'School','items'=>array_values(array_filter([
        $overview ? ['label'=>'Overview','href'=>$overview,'icon'=>'home'] : null,
        ['label'=>'Attendance','href'=>bs2_url('portal/v2/'.$portal.'/attendance.php').($role===ROLE_PARENT && $student ? '?child='.$student : ''),'icon'=>'calendar','current'=>true],
    ]))]],
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
]);
if ($failure !== null) {
    shell_state(['kind'=>$failure,'title'=>'Attendance unavailable','text'=>'Choose a verified account and try again.']);
} elseif (!$rows) {
    shell_state(['kind'=>'empty','title'=>'No attendance released','text'=>'Attendance appears after the school releases it.']);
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
