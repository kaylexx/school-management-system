<?php

declare(strict_types=1);

require_once __DIR__ . '/../../lib/account_flow.php';
require_once __DIR__ . '/../../lib/db.php';
require_once __DIR__ . '/../../lib/school_authority.php';

$parent = require_role(ROLE_PARENT);
if (!isset($_SESSION['auth_epoch'])) {
    auth_deny('session_expired','html');
}
if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET','HEAD'],true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}
$request = $_GET['child'] ?? null;
$children = [];
$selected = null;
$reference = null;
$state = null;
try {
    $children = school_parent_children(db(),$parent['userID'],null);
    $byId = array_column($children,null,'studentID');
    $id = $request === null ? array_key_first($byId) : auth_positive_id($request);
    $selected = $id === null ? null : ($byId[$id] ?? null);
    if ($request !== null && $selected === null) {
        http_response_code(404);
        $state = 'not_found';
    } elseif ($selected === null) {
        $reference = school_query(db(),'SELECT student_reference FROM pending_student_references WHERE parent_id=?',
            [$parent['userID']])->fetchColumn();
    }
} catch (Throwable) {
    error_log('[parent overview] Verified family scope is unavailable.');
    http_response_code(503);
    $state = 'error';
}
define('BS2_TEMPLATE',true);
require dirname(__DIR__,3) . '/templates/shell/app.php';

$address = bs2_url('portal/v2/parent/index.php');
$name = $selected === null ? null : trim($selected['firstName'] . ' ' . $selected['surName']);
shell_start([
    'title'=>$name === null ? 'Welcome' : $name . "’s week",
    'portal'=>'parent',
    'person'=>['name'=>trim($parent['firstName'].' '.$parent['surName']),'role_label'=>'Parent','account_href'=>bs2_url('portal/v2/parent/profile.php'),'school_label'=>$selected['schoolName'] ?? null],
    'nav'=>[['label'=>'Family','items'=>array_values(array_filter([
        ['label'=>'Overview','href'=>$address,'icon'=>'home','current'=>true],
        $selected !== null ? ['label'=>'Attendance','href'=>bs2_url('portal/v2/parent/attendance.php') . '?child=' . (int)$selected['studentID'],'icon'=>'calendar'] : null,
        $selected !== null ? ['label'=>'Schedule','href'=>bs2_url('portal/v2/parent/schedule.php').'?child='.(int)$selected['studentID']] : null,
        $selected !== null ? ['label'=>'Grades','href'=>bs2_url('portal/v2/parent/grades.php') . '?child=' . (int)$selected['studentID']] : null,
        $selected !== null ? ['label'=>'Documents','href'=>bs2_url('portal/v2/parent/documents.php').'?child='.(int)$selected['studentID']] : null,
        $selected !== null ? ['label'=>'Reports','href'=>bs2_url('portal/v2/parent/reports.php').'?child='.(int)$selected['studentID']] : null,
    ]))]],
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
]);
if ($state === 'not_found') {
    shell_state(['kind'=>'not_found','title'=>'Child overview unavailable',
        'text'=>'Choose a child whose link the school has confirmed.','action'=>['href'=>$address,'label'=>'Back to overview']]);
} elseif ($state === 'error') {
    shell_state(['kind'=>'error','title'=>'Overview temporarily unavailable','text'=>'Try again later.',
        'action'=>['href'=>$address,'label'=>'Try again']]);
} elseif ($selected === null && is_string($reference)) {
    echo '<section aria-labelledby="pending-link-heading"><h2 id="pending-link-heading">Your request is with the school</h2>';
    echo '<p>Student ID: ' . bs2_e($reference) . '</p>';
    ui_status(['kind'=>'info','label'=>'Waiting for approval']);
    echo '<p>The school checks the enrollment record. You can see information once the link is approved.</p></section>';
} elseif ($selected === null) {
    shell_state(['kind'=>'empty','title'=>'No child linked yet',
        'text'=>'You can see information after the school approves your request.']);
} else {
    if (count($children)>1) {
        $options = [];
        foreach ($children as $child) {
            $options[(int)$child['studentID']] = trim($child['firstName'].' '.$child['surName']);
        }
        echo '<form method="get" action="' . bs2_e($address) . '">';
        ui_select(['id'=>'child','label'=>'Choose a child','options'=>$options,'selected'=>(string)$selected['studentID']]);
        ui_button(['type'=>'submit','label'=>'Open overview']);
        echo '</form>';
    }
    echo '<section aria-label="Verified school"><h2>' . bs2_e($selected['schoolName']) . '</h2></section>';
    echo '<p>Open Attendance or Grades to see records released by the school.</p>';
}
shell_end();
