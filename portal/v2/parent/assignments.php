<?php

declare(strict_types=1);

/*
 * F-04 Parent Assignments (Figma 122:17945 and 122:18690). Read only: what is due, what waits for a grade,
 * what is graded. Only work the school has published. A piece opens in a panel with the date written out.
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
$work = $subjects = $teachers = [];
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
    error_log('[parent assignments] Verified family scope is unavailable.');
    http_response_code(503);
    $state = 'error';
}
if ($selected !== null && $state === null) {
    try {
        $work = family_published_work(db(),$actor,ROLE_PARENT,(int)$selected['studentID'],$epoch);
        $subjects = array_column($work,'subject_name','subject_id');
        asort($subjects,SORT_NATURAL | SORT_FLAG_CASE);
        $teachers = family_work_teachers(db(),array_column($work,'work_id'));
    } catch (Throwable) {
        error_log('[parent assignments] Published work unavailable.');
        http_response_code(503);
        $state = 'unavailable';
    }
}
$search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']),0,120) : '';
$subject = auth_positive_id($_GET['subject'] ?? null);
$subject = $subject !== null && isset($subjects[$subject]) ? $subject : null;
$show = in_array($_GET['show'] ?? '',['due','waiting','graded'],true) ? $_GET['show'] : '';
$open = null;
if ($state === null && isset($_GET['work'])) {
    $open = array_column($work,null,'work_id')[(int)auth_positive_id($_GET['work'])] ?? null;
    if ($open === null) {
        http_response_code(404);
        $state = 'no_work';
    }
}

define('BS2_TEMPLATE',true);
require dirname(__DIR__,3) . '/templates/shell/app.php';
require_once dirname(__DIR__,3) . '/templates/ui/portal.php';

$address = bs2_url('portal/v2/parent/assignments.php');
$child = $selected === null || in_array($state,['not_found','error'],true) ? null : (int)$selected['studentID'];
$classLabel = $child !== null && ($classesOf[$child] ?? []) !== [] ? implode(', ',$classesOf[$child]) : null;
$keep = array_filter(['child'=>$child,'q'=>$search,'subject'=>$subject,'show'=>$show],static fn($v): bool => $v !== null && $v !== '');
$listUrl = $address . ($keep ? '?' . http_build_query($keep) : '');
shell_start([
    'title'=>'Assignments',
    'portal'=>'parent',
    'css'=>['css/bs2-portal.css'],
    'home'=>bs2_url('portal/v2/parent/index.php') . ($child ? '?child=' . $child : ''),
    'person'=>['name'=>trim($parent['firstName'].' '.$parent['surName']),'role_label'=>'Parent','account_href'=>bs2_url('portal/v2/parent/profile.php'),'school_label'=>$selected['schoolName'] ?? null],
    'nav'=>family_portal_nav('parent',$child,'assignments'),
    'header'=>['description'=>$child === null ? '' : implode(' · ',array_filter([trim($selected['firstName'].' '.$selected['surName']),$classLabel]))],
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
]);

if ($state === 'not_found') {
    shell_state(['kind'=>'not_found','title'=>'You cannot see this child',
        'text'=>'The school has not approved this link, or it has ended.','action'=>['href'=>bs2_url('portal/v2/parent/index.php'),'label'=>'Go to overview']]);
} elseif ($state === 'error' || $state === 'unavailable') {
    shell_state(['kind'=>'error','title'=>'Assignments not available','text'=>'Try again in a few minutes.',
        'action'=>['href'=>$address . ($child ? '?child=' . $child : ''),'label'=>'Try again']]);
} elseif ($state === 'no_work') {
    shell_state(['kind'=>'not_found','title'=>'Work not found','text'=>'It may have been withdrawn by the school.',
        'action'=>['href'=>$address . '?child=' . $child,'label'=>'All assignments']]);
} elseif ($selected === null) {
    shell_state(['kind'=>'empty','title'=>'No child linked yet','text'=>'You can see information after the school approves your request.']);
} else {
    // Filters: apply at once with script; the Apply button stays for use without script. Phones fold Subject and Show away.
    $filtered = ($subject !== null || $show !== '');
    echo '<form class="ui-work-filters" method="get" action="' . bs2_e($address) . '" data-bs2-autosubmit>';
    echo '<input type="hidden" name="child" value="' . (int)$child . '">';
    ui_field(['id'=>'q','label'=>'Search assignments','type'=>'search','value'=>$search,'maxlength'=>120,'placeholder'=>'Title']);
    echo '<details class="ui-work-filters__more" open' . ($filtered ? ' data-bs2-keep-open' : '') . '><summary class="ui-btn ui-btn--secondary">' . bs2_icon_svg('filter') . '<span>Filters</span></summary><div class="ui-work-filters__fields">';
    ui_select(['id'=>'subject','label'=>'Subject','options'=>[''=>'All subjects'] + $subjects,'selected'=>$subject === null ? '' : (string)$subject]);
    ui_select(['id'=>'show','label'=>'Show','options'=>[''=>'All work','due'=>'Due soon','waiting'=>'Waiting for a grade','graded'=>'Graded'],'selected'=>$show]);
    echo '</div></details>';
    ui_button(['type'=>'submit','label'=>'Apply','variant'=>'secondary']);
    echo '</form>';

    $rows = array_values(array_filter($work,static function (array $w) use ($search,$subject,$show,$today): bool {
        return ($search === '' || mb_stripos((string)$w['title'],$search) !== false)
            && ($subject === null || (int)$w['subject_id'] === $subject)
            && ($show === '' || family_work_status($w,$today)[3] === $show);
    }));
    usort($rows,static fn(array $a,array $b): int => [(string)$b['due_day'],(int)$b['work_id']] <=> [(string)$a['due_day'],(int)$a['work_id']]);
    $chip = static function (array $w) use ($today): string {
        [$kind,$label,$icon] = family_work_status($w,$today);
        return '<span class="ui-status ui-status--' . $kind . '">' . bs2_icon_svg($icon,null,16) . '<span>' . bs2_e($label) . '</span></span>';
    };
    $openUrl = static fn(array $w): string => $address . '?' . http_build_query($keep + ['work'=>(int)$w['work_id']]);

    if ($work === []) {
        shell_state(['kind'=>'empty','title'=>'No assignments yet','text'=>'Work appears here when the school publishes it.']);
    } elseif ($rows === []) {
        shell_state(['kind'=>'no_results','title'=>'No work for this choice','text'=>'Clear the filters to see all.',
            'action'=>['href'=>$address . '?child=' . $child,'label'=>'Clear filters']]);
    } else {
        echo '<p class="ui-work-count" role="status">' . count($rows) . (count($rows) === 1 ? ' piece' : ' pieces') . ' of work, newest due date first</p>';
        echo '<div class="ui-table-wrap ui-wide-only"><table class="ui-table ui-grades-table ui-work-table"><caption class="bs2-visually-hidden">Published work, newest due date first</caption>'
            . '<thead><tr><th scope="col">Work</th><th scope="col">Due</th><th scope="col" class="ui-num">Points</th><th scope="col">Status</th></tr></thead><tbody>';
        foreach ($rows as $w) {
            echo '<tr><th scope="row"><a href="' . bs2_e($openUrl($w)) . '">' . bs2_e($w['title']) . '</a><small>' . bs2_e($w['subject_name'] . ' · ' . ucfirst((string)$w['work_type'])) . '</small></th>'
                . '<td>' . bs2_e((new DateTimeImmutable((string)$w['due_day']))->format('j M')) . '</td>'
                . '<td class="ui-num">' . bs2_e(grade_points_label((string)$w['max_points'])) . '</td><td>' . $chip($w) . '</td></tr>';
        }
        echo '</tbody></table></div>';
        echo '<ul class="ui-work-list ui-narrow-block">';
        foreach ($rows as $w) {
            echo '<li><a class="ui-work-list__link" href="' . bs2_e($openUrl($w)) . '"><span class="ui-list__text"><strong>' . bs2_e($w['title']) . '</strong><small>'
                . bs2_e($w['subject_name'] . ' · due ' . (new DateTimeImmutable((string)$w['due_day']))->format('j M')) . '</small></span>'
                . $chip($w) . '<span class="ui-list__chevron">' . bs2_icon_svg('chevron-right') . '</span></a></li>';
        }
        echo '</ul>';
    }

    if ($open !== null) {
        ui_dialog_start(['id'=>'work-panel','title'=>$open['title'],'return'=>$listUrl]);
        ui_facts(['Subject'=>implode(' · ',array_filter([$open['subject_name'],$teachers[(int)$open['work_id']] ?? ''])),
            'Due'=>(new DateTimeImmutable((string)$open['due_day']))->format('j F Y'),
            'Points'=>$open['points'] === null ? grade_points_label((string)$open['max_points'])
                : grade_points_label((string)$open['points']) . ' of ' . grade_points_label((string)$open['max_points']),
            'Status'=>family_work_status($open,$today)[1]]);
        if (trim((string)$open['instructions']) !== '') {
            echo '<p class="ui-work-panel__text">' . nl2br(bs2_e((string)$open['instructions'])) . '</p>';
        }
        ui_dialog_end();
    }
}
echo '<script src="' . bs2_e(bs2_asset('js/bs2-portal.js')) . '" defer></script><script src="' . bs2_e(bs2_asset('js/bs2-family.js')) . '" defer></script>';
shell_end();
