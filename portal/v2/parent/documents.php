<?php

declare(strict_types=1);

/*
 * F-06 Parent Documents (Figma 123:4020 and 123:4254, notes 123:4906): closed for now.
 * Families read a notice until real documents exist; no sample files are shown. Downloads need real file
 * storage and access checks (proposed, Codex), and uploading is left out (product and privacy decision).
 */

require_once __DIR__ . '/../../lib/account_flow.php';
require_once __DIR__ . '/../../lib/db.php';
require_once __DIR__ . '/../../lib/family_overview.php';

$parent = require_role(ROLE_PARENT);
if (!isset($_SESSION['auth_epoch'])) {
    auth_deny('session_expired','html');
}
if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET','HEAD'],true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}
header('Cache-Control: private, no-store');
$actor = (int)$parent['userID'];
$request = $_GET['child'] ?? null;
$children = [];
$selected = null;
$state = null;
$phone = null;
try {
    $children = school_parent_children(db(),$actor,null);
    $byId = array_column($children,null,'studentID');
    $id = $request === null ? array_key_first($byId) : auth_positive_id($request);
    $selected = $id === null ? null : ($byId[$id] ?? null);
    if ($request !== null && $selected === null) {
        http_response_code(404);
        $state = 'not_found';
    } elseif ($selected !== null) {
        // Only a phone number the school confirmed is shown.
        $placement = school_current_period(db(),'student',(int)$selected['studentID']);
        $phone = $placement ? family_school_phone(db(),(int)$placement['school_id']) : null;
    }
} catch (Throwable) {
    error_log('[parent documents] Verified family scope is unavailable.');
    http_response_code(503);
    $state = 'error';
}

define('BS2_TEMPLATE',true);
require dirname(__DIR__,3) . '/templates/shell/app.php';
require_once dirname(__DIR__,3) . '/templates/ui/portal.php';

$address = bs2_url('portal/v2/parent/documents.php');
$child = $selected === null || $state !== null ? null : (int)$selected['studentID'];
shell_start([
    'title'=>'Documents',
    'portal'=>'parent',
    'css'=>['css/bs2-portal.css'],
    'home'=>bs2_url('portal/v2/parent/index.php') . ($child ? '?child=' . $child : ''),
    'person'=>['name'=>trim($parent['firstName'].' '.$parent['surName']),'role_label'=>'Parent','account_href'=>bs2_url('portal/v2/parent/profile.php'),'school_label'=>$selected['schoolName'] ?? null],
    'nav'=>family_portal_nav('parent',$child,'documents'),
    'header'=>['description'=>$child === null ? '' : 'From the school, about ' . trim($selected['firstName'].' '.$selected['surName'])],
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
]);

if ($state === 'not_found') {
    shell_state(['kind'=>'not_found','title'=>'You cannot see this child',
        'text'=>'The school has not approved this link, or it has ended.','action'=>['href'=>bs2_url('portal/v2/parent/index.php'),'label'=>'Go to overview']]);
} elseif ($state === 'error') {
    shell_state(['kind'=>'error','title'=>'Documents not available','text'=>'Try again in a few minutes.',
        'action'=>['href'=>$address,'label'=>'Try again']]);
} elseif ($selected === null) {
    shell_state(['kind'=>'empty','title'=>'No child linked yet','text'=>'You can see information after the school approves your request.']);
} else {
    if (count($children) > 1) {
        $options = [];
        foreach ($children as $c) {
            $options[(int)$c['studentID']] = trim($c['firstName'].' '.$c['surName']);
        }
        echo '<section class="ui-card ui-pickers" aria-label="Choose a child"><form class="ui-pickers__form" method="get" action="' . bs2_e($address) . '">';
        ui_select(['id'=>'child','label'=>'Child','options'=>$options,'selected'=>(string)$child]);
        ui_button(['type'=>'submit','label'=>'Show','variant'=>'secondary']);
        echo '</form></section>';
    }
    ui_card_start(['title'=>'Documents are not available yet','id'=>'documents']);
    echo '<p class="ui-closed__text">The school sends letters and forms in the usual way for now.</p>';
    if ($phone !== null) {
        echo '<p class="ui-closed__contact"><span>School office</span><a href="tel:' . bs2_e(preg_replace('/[^0-9+]/','',$phone)) . '">' . bs2_e($phone) . '</a></p>';
    } else {
        echo '<p class="ui-closed__contact"><span>School office</span><span>Call the school office.</span></p>';
    }
    ui_card_end();
}
shell_end();
