<?php

declare(strict_types=1);

/*
 * F-03 Parent Grades (Figma 122:16480 and 122:17423). One child, no comparison with other students.
 * Only work the school has published. Letters only from an approved scale; without one, percentage only (DR-02).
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
$work = $subjects = [];
$classesOf = [];
$yearName = $term = null;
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
    error_log('[parent grades] Verified family scope is unavailable.');
    http_response_code(503);
    $state = 'error';
}
if ($selected !== null && $state === null) {
    try {
        $child = (int)$selected['studentID'];
        $work = family_published_work(db(),$actor,ROLE_PARENT,$child,$epoch);
        $subjects = family_subjects(db(),$actor,ROLE_PARENT,$child,$epoch,$work);
        $years = array_count_values(array_map('intval',array_column($work,'year_id')));
        arsort($years);
        [$yearName,$term] = family_year_and_term(db(),$years === [] ? null : (int)array_key_first($years),$today);
    } catch (Throwable) {
        error_log('[parent grades] Published work unavailable.');
        http_response_code(503);
        $state = 'unavailable';
    }
}
$subject = auth_positive_id($_GET['subject'] ?? null);
if ($state === null && $selected !== null && isset($_GET['subject']) && $_GET['subject'] !== '' && ($subject === null || !isset($subjects[$subject]))) {
    http_response_code(404);
    $state = 'no_subject';
}

define('BS2_TEMPLATE',true);
require dirname(__DIR__,3) . '/templates/shell/app.php';
require_once dirname(__DIR__,3) . '/templates/ui/portal.php';

$address = bs2_url('portal/v2/parent/grades.php');
$child = $selected === null || in_array($state,['not_found','error'],true) ? null : (int)$selected['studentID'];
$classLabel = $child !== null && ($classesOf[$child] ?? []) !== [] ? implode(', ',$classesOf[$child]) : null;
shell_start([
    'title'=>'Grades',
    'portal'=>'parent',
    'css'=>['css/bs2-portal.css'],
    'home'=>bs2_url('portal/v2/parent/index.php') . ($child ? '?child=' . $child : ''),
    'person'=>['name'=>trim($parent['firstName'].' '.$parent['surName']),'role_label'=>'Parent','account_href'=>bs2_url('portal/v2/parent/profile.php'),'school_label'=>$selected['schoolName'] ?? null],
    'nav'=>family_portal_nav('parent',$child,'grades'),
    'header'=>['description'=>$child === null ? '' : implode(' · ',array_filter([trim($selected['firstName'].' '.$selected['surName']),$classLabel,
        $yearName !== null ? 'School year ' . $yearName : null]))],
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
]);

if ($state === 'not_found') {
    shell_state(['kind'=>'not_found','title'=>'You cannot see this child',
        'text'=>'The school has not approved this link, or it has ended.','action'=>['href'=>bs2_url('portal/v2/parent/index.php'),'label'=>'Go to overview']]);
} elseif ($state === 'error' || $state === 'unavailable') {
    shell_state(['kind'=>'error','title'=>'Grades not available','text'=>'Try again in a few minutes.',
        'action'=>['href'=>$address . ($child ? '?child=' . $child : ''),'label'=>'Try again']]);
} elseif ($state === 'no_subject') {
    shell_state(['kind'=>'not_found','title'=>'Subject not found','text'=>'Choose one of your child’s subjects.',
        'action'=>['href'=>$address . '?child=' . $child,'label'=>'All subjects']]);
} elseif ($selected === null) {
    shell_state(['kind'=>'empty','title'=>'No child linked yet','text'=>'You can see information after the school approves your request.']);
} else {
    // Child and subject.
    $childOptions = [];
    foreach ($children as $c) {
        $cid = (int)$c['studentID'];
        $childOptions[$cid] = trim($c['firstName'].' '.$c['surName']) . (($classesOf[$cid] ?? []) !== [] ? ' · ' . implode(', ',preg_replace('/^Class /','',$classesOf[$cid])) : '');
    }
    echo '<section class="ui-card ui-pickers" aria-label="Choose child and subject"><form class="ui-pickers__form" method="get" action="' . bs2_e($address) . '">';
    ui_select(['id'=>'child','label'=>'Child','options'=>$childOptions,'selected'=>(string)$child]);
    ui_select(['id'=>'subject','label'=>'Subject','options'=>[''=>'All subjects'] + $subjects,'selected'=>$subject === null ? '' : (string)$subject]);
    ui_button(['type'=>'submit','label'=>'Show','variant'=>'secondary']);
    echo '</form></section>';

    $mine = $subject === null ? $work : array_values(array_filter($work,static fn(array $w): bool => (int)$w['subject_id'] === $subject));
    $graded = array_values(array_filter($mine,static fn(array $w): bool => $w['percent'] !== null));
    $waiting = array_values(array_filter($mine,static fn(array $w): bool => $w['percent'] === null && (string)$w['due_day'] < $today));
    // Subject averages: the mean of the subject's graded work. The average is the mean of the subject averages.
    $bySubject = [];
    foreach ($work as $w) {
        if ($w['percent'] !== null) {
            $bySubject[(int)$w['subject_id']][] = (float)$w['percent'];
        }
    }
    $subjectMeans = array_map('family_mean',$bySubject);
    $shown = $subject === null ? $subjectMeans : array_intersect_key($subjectMeans,[$subject=>true]);
    $average = family_mean(array_values($shown));
    $inTerm = $term === null ? $graded : array_values(array_filter($graded,static fn(array $w): bool =>
        (string)$w['due_day'] >= $term['begins'] && (string)$w['due_day'] <= $term['ends']));
    $ungradedSubjects = array_diff_key($subjects,$subjectMeans);

    echo '<section class="ui-grid ui-grid--4 ui-family-week" aria-label="Grades in numbers">';
    ui_metric(['label'=>'Average','icon'=>'chart','value'=>$average === null ? BS2_NOT_AVAILABLE : (string)round($average) . '%',
        'detail'=>$average === null ? 'No graded work yet' : 'In ' . count($shown) . (count($shown) === 1 ? ' subject' : ' subjects')]);
    ui_metric(['label'=>'Graded','icon'=>'check-circle','value'=>(string)count($inTerm),
        'detail'=>(count($inTerm) === 1 ? 'Piece of work ' : 'Pieces of work ') . ($term === null ? 'this school year' : 'this term')]);
    ui_metric(['label'=>'Waiting for a grade','icon'=>'clock','value'=>(string)count($waiting),
        'detail'=>$waiting === [] ? 'Nothing waiting' : $waiting[0]['title'] . ', ' . $waiting[0]['subject_name'] . (count($waiting) > 1 ? ' and ' . (count($waiting) - 1) . ' more' : '')]);
    ui_metric(['label'=>'Subjects','icon'=>'file-text','value'=>(string)count($subjects),
        'detail'=>$ungradedSubjects === [] ? 'All have a grade' : count($ungradedSubjects) . ' with no grade yet']);
    echo '</section>';

    echo '<div class="ui-grid ui-grid--dashboard-bottom ui-family-attendance">';
    ui_card_start(['title'=>'Graded work','id'=>'graded']);
    if ($graded === []) {
        ui_state(['kind'=>'empty','title'=>'No grades yet','text'=>'Grades appear here when the school publishes them.','heading_level'=>3]);
    } else {
        usort($graded,static fn(array $a,array $b): int => strcmp((string)$b['published_at'],(string)$a['published_at']));
        $detail = static fn(array $w): string => bs2_url('portal/v2/parent/assignments.php') . '?child=' . $child . '&work=' . (int)$w['work_id'];
        // Wide screens: a table. Phones: a list, as in the 390 frame.
        echo '<div class="ui-table-wrap ui-wide-only"><table class="ui-table ui-grades-table"><caption class="bs2-visually-hidden">Graded work, newest first</caption>'
            . '<thead><tr><th scope="col">Work</th><th scope="col">Graded on</th><th scope="col" class="ui-num">Points</th><th scope="col" class="ui-num">Percentage</th></tr></thead><tbody>';
        foreach ($graded as $w) {
            $when = (new DateTimeImmutable((string)$w['published_at'],new DateTimeZone('UTC')))->setTimezone(timetable_zone())->format('j M');
            echo '<tr><th scope="row"><a href="' . bs2_e($detail($w)) . '">' . bs2_e($w['title']) . '</a><small>' . bs2_e($w['subject_name'] . ' · ' . ucfirst((string)$w['work_type'])) . '</small></th>'
                . '<td>' . bs2_e($when) . '</td><td class="ui-num">' . bs2_e(grade_points_label($w['points']) . ' / ' . grade_points_label((string)$w['max_points'])) . '</td>'
                . '<td class="ui-num"><strong>' . bs2_e(family_percent((float)$w['percent'])) . '%</strong>' . ($w['letter'] !== null ? ' <span class="ui-letter">' . bs2_e((string)$w['letter']) . '</span>' : '') . '</td></tr>';
        }
        echo '</tbody></table></div>';
        echo '<ul class="ui-list ui-narrow-block">';
        foreach ($graded as $w) {
            ui_list_row(['title'=>$w['title'],'href'=>$detail($w),'detail'=>$w['subject_name'] . ' · ' . grade_points_label($w['points']) . ' / '
                . grade_points_label((string)$w['max_points']) . ' points · ' . family_percent((float)$w['percent']) . '%' . ($w['letter'] !== null ? ' ' . $w['letter'] : '')]);
        }
        echo '</ul>';
    }
    ui_card_end();

    echo '<div class="ui-stack">';
    ui_card_start(['title'=>'By subject','id'=>'subjects']);
    if ($subjects === []) {
        echo '<p class="ui-muted">No subjects released yet.</p>';
    } else {
        // Graded subjects first, highest average first; then the subjects with no grade yet.
        $ordered = $subjects;
        uksort($ordered,static fn(int $a,int $b): int => [isset($subjectMeans[$a]) ? 0 : 1,-($subjectMeans[$a] ?? 0),$subjects[$a]]
            <=> [isset($subjectMeans[$b]) ? 0 : 1,-($subjectMeans[$b] ?? 0),$subjects[$b]]);
        echo '<ul class="ui-grades">';
        foreach ($ordered as $sid => $name) {
            echo '<li' . ($subject === $sid ? ' class="ui-grades--chosen"' : '') . '><span>' . bs2_e($name) . '</span>';
            if (isset($subjectMeans[$sid])) {
                echo '<span class="ui-grades__score"><strong>' . round($subjectMeans[$sid]) . '%</strong></span>';
            } else {
                echo '<span class="ui-grades__none">' . bs2_icon_svg('clock',null,16) . 'Not graded yet</span>';
            }
            echo '</li>';
        }
        echo '</ul>';
    }
    ui_card_end();
    $scaled = array_filter($work,static fn(array $w): bool => $w['letter'] !== null) !== [];
    ui_card_start(['title'=>'How this is counted','id'=>'counted']);
    ui_facts(['Average'=>'All graded work','Not graded'=>'Left out, never 0',
        'Scale'=>$scaled ? 'Letters from the school’s scale' : 'Percentage only']);
    ui_card_end();
    echo '</div></div>';
}
shell_end();
