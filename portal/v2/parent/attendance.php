<?php

declare(strict_types=1);

/*
 * F-02 Parent Attendance (Figma 122:14845 and 122:15773). Read only: late and absent lessons first,
 * then the month totals. Every mark is one the school has released (D-030: Present, Late, Absent).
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
$epoch = (int)$_SESSION['auth_epoch'];
$request = $_GET['child'] ?? null;
$today = grade_today();
$children = [];
$selected = null;
$state = null;
$records = null;
$phone = null;
$classesOf = [];
try {
    $children = school_parent_children(db(),$actor,null);
    $byId = array_column($children,null,'studentID');
    $id = $request === null ? array_key_first($byId) : auth_positive_id($request);
    $selected = $id === null ? null : ($byId[$id] ?? null);
    if ($request !== null && $selected === null) {
        http_response_code(404);
        $state = 'not_found';
    }
    foreach ($children as $c) {
        $classesOf[(int)$c['studentID']] = family_class_names(db(),(int)$c['studentID'],$today);
    }
} catch (Throwable) {
    error_log('[parent attendance] Verified family scope is unavailable.');
    http_response_code(503);
    $state = 'error';
}
if ($selected !== null && $state === null) {
    try {
        $records = family_attendance_records(db(),$actor,ROLE_PARENT,(int)$selected['studentID'],$epoch);
    } catch (Throwable) {
        error_log('[parent attendance] Released attendance unavailable.');
        http_response_code(503);
        $state = 'unavailable';
    }
    try {
        $placement = school_current_period(db(),'student',(int)$selected['studentID']);
        $phone = $placement ? family_school_phone(db(),(int)$placement['school_id']) : null;
    } catch (Throwable) {
        $phone = null;
    }
}

// Weeks: the current school week and every week that holds a released mark, newest first.
[$monday] = family_week($today);
$weeks = [$monday => true];
foreach ($records ?? [] as $r) {
    $weeks[family_week($r['date'])[0]] = true;
}
krsort($weeks);
$weekOptions = [];
foreach (array_keys($weeks) as $w) {
    $weekOptions[$w] = family_week_label($w,family_week($w)[1]);
}
$askedWeek = is_string($_GET['week'] ?? null) ? $_GET['week'] : null;
$invalidWeek = $askedWeek !== null && !isset($weekOptions[$askedWeek]);
$week = $askedWeek !== null && !$invalidWeek ? $askedWeek : $monday;
$friday = family_week($week)[1];

define('BS2_TEMPLATE',true);
require dirname(__DIR__,3) . '/templates/shell/app.php';
require_once dirname(__DIR__,3) . '/templates/ui/portal.php';

$address = bs2_url('portal/v2/parent/attendance.php');
$child = $selected === null || $state === 'not_found' || $state === 'error' ? null : (int)$selected['studentID'];
$classLabel = $child !== null && ($classesOf[$child] ?? []) !== [] ? implode(', ',$classesOf[$child]) : null;
shell_start([
    'title'=>'Attendance',
    'portal'=>'parent',
    'css'=>['css/bs2-portal.css'],
    'home'=>bs2_url('portal/v2/parent/index.php') . ($child ? '?child=' . $child : ''),
    'person'=>['name'=>trim($parent['firstName'].' '.$parent['surName']),'role_label'=>'Parent','account_href'=>bs2_url('portal/v2/parent/profile.php'),'school_label'=>$selected['schoolName'] ?? null],
    'nav'=>family_portal_nav('parent',$child,'attendance'),
    'header'=>['description'=>$child === null ? '' : implode(' · ',array_filter([trim($selected['firstName'].' '.$selected['surName']),$classLabel]))],
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
]);

if ($state === 'not_found') {
    shell_state(['kind'=>'not_found','title'=>'You cannot see this child',
        'text'=>'The school has not approved this link, or it has ended.','action'=>['href'=>bs2_url('portal/v2/parent/index.php'),'label'=>'Go to overview']]);
} elseif ($state === 'error' || $state === 'unavailable') {
    shell_state(['kind'=>'error','title'=>'Attendance not available','text'=>'Try again in a few minutes.',
        'action'=>['href'=>$address . ($child ? '?child=' . $child : ''),'label'=>'Try again']]);
} elseif ($selected === null) {
    shell_state(['kind'=>'empty','title'=>'No child linked yet','text'=>'You can see information after the school approves your request.']);
} else {
    // Child and week. Without script a button applies the choice.
    $childOptions = [];
    foreach ($children as $c) {
        $cid = (int)$c['studentID'];
        $childOptions[$cid] = trim($c['firstName'].' '.$c['surName']) . (($classesOf[$cid] ?? []) !== [] ? ' · ' . implode(', ',preg_replace('/^Class /','',$classesOf[$cid])) : '');
    }
    echo '<section class="ui-card ui-pickers" aria-label="Choose child and week"><form class="ui-pickers__form" method="get" action="' . bs2_e($address) . '">';
    ui_select(['id'=>'child','label'=>'Child','options'=>$childOptions,'selected'=>(string)$child]);
    ui_select(['id'=>'week','label'=>'Week','options'=>$weekOptions,'selected'=>$week]);
    ui_button(['type'=>'submit','label'=>'Show','variant'=>'secondary']);
    echo '</form></section>';
    if ($invalidWeek) {
        ui_alert(['kind'=>'info','title'=>'Showing the current week','text'=>'The week you asked for has no released marks.']);
    }

    $inWeek = array_values(array_filter($records,static fn(array $r): bool => $r['date'] >= $week && $r['date'] <= $friday));
    $count = ['present'=>0,'late'=>0,'absent'=>0];
    foreach ($inWeek as $r) {
        $count[$r['status']]++;
    }
    echo '<div class="ui-counts ui-counts--three ui-family-counts" aria-label="Marks this week">';
    foreach (['present'=>'Present','late'=>'Late','absent'=>'Absent'] as $key=>$label) {
        echo '<div class="ui-count ui-count--' . $key . '"><p class="ui-count__value">' . $count[$key] . '</p><p class="ui-count__label">' . $label . '</p></div>';
    }
    echo '</div>';

    echo '<div class="ui-grid ui-grid--dashboard-bottom ui-family-attendance"><div class="ui-stack">';
    $total = count($inWeek);
    $sub = $total === 0 ? '' : $total . ($total === 1 ? ' lesson' : ' lessons') . ' this week. '
        . ($count['present'] === $total ? 'All were Present' : 'The other ' . $count['present'] . ($count['present'] === 1 ? ' was' : ' were') . ' Present');
    ui_card_start(['title'=>'Late and absent','id'=>'exceptions','sub'=>$sub]);
    $exceptions = array_values(array_filter($inWeek,static fn(array $r): bool => $r['status'] !== 'present'));
    if ($total === 0) {
        ui_state(['kind'=>'empty','title'=>'No lessons recorded yet','text'=>'Marks appear here after the first lesson.','heading_level'=>3]);
    } elseif ($exceptions === []) {
        echo '<p class="ui-muted">No late or absent lessons this week.</p>';
    } else {
        echo '<ul class="ui-list">';
        foreach ($exceptions as $r) {
            $day = (new DateTimeImmutable($r['date']))->format('l j F');
            echo '<li class="ui-list__row"><div class="ui-list__link"><span class="ui-list__text"><strong>' . bs2_e($day . ', ' . $r['period']) . '</strong>';
            $detail = implode(' · ',array_filter([$r['lesson'],$r['teacher']]));
            if ($detail !== '') {
                echo '<small>' . bs2_e($detail) . '</small>';
            }
            echo '</span>';
            ui_mark($r['status']);
            echo '</div></li>';
        }
        echo '</ul>';
    }
    ui_card_end();

    ui_card_start(['title'=>'By month','id'=>'months','sub'=>'Attended means Present or Late']);
    $months = family_attendance_months($records,$today);
    if ($months === []) {
        echo '<p class="ui-muted">No released marks yet.</p>';
    } else {
        echo '<div class="ui-table-wrap"><table class="ui-table ui-month-table"><caption class="bs2-visually-hidden">Released attendance by month</caption>'
            . '<thead><tr><th scope="col">Month</th><th scope="col" class="ui-num ui-wide-only">Lessons</th><th scope="col" class="ui-num ui-wide-only">Present</th>'
            . '<th scope="col" class="ui-num">Late</th><th scope="col" class="ui-num">Absent</th><th scope="col" class="ui-num">Attended</th></tr></thead><tbody>';
        foreach ($months as $m) {
            echo '<tr><th scope="row">' . bs2_e($m['label']) . '</th><td class="ui-num ui-wide-only">' . $m['lessons'] . '</td><td class="ui-num ui-wide-only">' . $m['present']
                . '</td><td class="ui-num">' . $m['late'] . '</td><td class="ui-num">' . $m['absent'] . '</td><td class="ui-num"><strong>' . $m['attended'] . '%</strong></td></tr>';
        }
        echo '</tbody></table></div>';
    }
    ui_card_end();
    echo '</div>';

    ui_card_start(['title'=>'Something not right?','id'=>'help']);
    echo '<p>' . bs2_e($phone !== null ? 'Call the school office on ' . $phone . '. Only the school can change a mark.'
        : 'Call the school office. Only the school can change a mark.') . '</p>';
    ui_card_end();
    echo '</div>';
}
shell_end();
