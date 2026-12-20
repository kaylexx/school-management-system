<?php

declare(strict_types=1);

/*
 * F-06 Parent Documents (Figma 123:4309 and 123:4808, notes 123:4906): the documents the school released about one
 * verified child, newest first, through the V2-12 document service (documents.php). Download goes through
 * parent/document.php, which checks access again and logs it. Uploading is left out (product and privacy decision).
 * The frame's "Proposed page" banner is a design note and is not shown (owner, 2026-12-19: show the filled page).
 */

require_once __DIR__ . '/../../lib/account_flow.php';
require_once __DIR__ . '/../../lib/db.php';
require_once __DIR__ . '/../../lib/family_overview.php';
require_once __DIR__ . '/../../lib/documents.php';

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
$documents = [];
$from = [];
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
        $documents = document_list_for_parent(db(),$actor,(int)$selected['studentID']);
        // Who the family sees as the sender: the School office for the principal, the teacher by name, the District office.
        $ids = array_map(static fn(array $d): int => (int)$d['document_id'],$documents);
        if ($ids !== []) {
            $marks = implode(',',array_fill(0,count($ids),'?'));
            foreach (school_query(db(),"SELECT d.document_id, d.prepared_role, u.firstName, u.surName FROM document d JOIN usertable u ON u.userID=d.prepared_by WHERE d.document_id IN ($marks)",$ids)->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $from[(int)$r['document_id']] = match ((int)$r['prepared_role']) {
                    ROLE_TEACHER => trim($r['firstName'].' '.$r['surName']),
                    ROLE_ADMIN => 'District office',
                    default => 'School office',
                };
            }
        }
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
    if ($documents === []) {
        shell_state(['kind'=>'empty','title'=>'No documents yet','text'=>'The school has not shared any files.']);
    } else {
        $zone = timetable_zone();
        $rows = [];
        foreach ($documents as $d) {
            $type = $d['file_mime'] === 'application/pdf' ? 'PDF' : strtoupper(pathinfo((string)$d['file_name'],PATHINFO_EXTENSION) ?: 'File');
            $size = document_size_label((int)$d['file_bytes']);
            $rows[] = ['title'=>(string)$d['title'],'meta'=>$type . ' · ' . $size,'label'=>$d['title'] . ', ' . $type . ', ' . $size,
                'from'=>$from[(int)$d['document_id']] ?? 'School office',
                'added'=>(new DateTimeImmutable((string)$d['released_at'],new DateTimeZone('UTC')))->setTimezone($zone)->format('j M Y'),
                'href'=>bs2_url('portal/v2/parent/document.php') . '?id=' . (int)$d['document_id']];
        }
        echo '<div class="ui-table-wrap ui-wide-only"><table class="ui-table ui-docs-table"><caption class="bs2-visually-hidden">Documents from the school, newest first</caption>'
            . '<thead><tr><th scope="col">Document</th><th scope="col">From</th><th scope="col">Added</th><th scope="col" class="ui-num">Actions</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            echo '<tr><th scope="row"><span class="ui-docs-table__title">' . bs2_e($r['title']) . '</span><small>' . bs2_e($r['meta']) . '</small></th>'
                . '<td>' . bs2_e($r['from']) . '</td><td>' . bs2_e($r['added']) . '</td>'
                . '<td class="ui-num"><a class="ui-docs-table__download" href="' . bs2_e($r['href']) . '" download>Download<span class="bs2-visually-hidden"> ' . bs2_e($r['label']) . '</span></a></td></tr>';
        }
        echo '</tbody></table></div>';
        echo '<ul class="ui-work-list ui-docs-list ui-narrow-block" aria-label="Documents from the school, newest first">';
        foreach ($rows as $r) {
            echo '<li><a class="ui-work-list__link" href="' . bs2_e($r['href']) . '" download><span class="ui-list__text"><strong><span class="bs2-visually-hidden">Download </span>' . bs2_e($r['title']) . '</strong><small>'
                . bs2_e($r['meta'] . ' · ' . $r['added']) . '</small></span>'
                . '<span class="ui-list__chevron">' . bs2_icon_svg('chevron-right') . '</span></a></li>';
        }
        echo '</ul>';
    }
}
shell_end();
