<?php

declare(strict_types=1);

/*
 * F-01 Parent Overview (Figma 122:12989 and 122:13593; first visit 122:13923 and 122:14371).
 * One verified child at a time; every figure comes from records the school has released.
 */

require_once __DIR__ . '/../../lib/account_flow.php';
require_once __DIR__ . '/../../lib/db.php';
require_once __DIR__ . '/../../lib/family_overview.php';

$parent = require_role(ROLE_PARENT);
if (!isset($_SESSION['auth_epoch'])) {
    auth_deny('session_expired','html');
}
$method = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($method, ['GET','HEAD','POST'],true)) {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit;
}
header('Cache-Control: private, no-store');
$actor = (int)$parent['userID'];

// Ask for another child, or cancel the request that waits: the same store and rule as Your account (D-013).
// One request waits at a time; the school decides. Nothing here gives access by itself.
$askError = null;
$askValue = ['student_reference'=>'','relationship'=>'Parent'];
if ($method === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!account_csrf_valid('family-account',$_POST['csrf'] ?? null) || !in_array($action,['ask','cancel'],true)) {
        http_response_code(403);
        exit;
    }
    try {
        if ($action === 'cancel') {
            school_query(db(),'DELETE FROM pending_student_references WHERE parent_id=?',[$actor]);
            header('Location: index.php?request=cancelled',true,303);
            exit;
        }
        $askValue = ['student_reference'=>is_string($_POST['student_reference'] ?? null) ? trim($_POST['student_reference']) : '',
            'relationship'=>is_string($_POST['relationship'] ?? null) ? $_POST['relationship'] : 'Parent'];
        $reference = account_student_reference($_POST['student_reference'] ?? null);
        if ($reference === null) {
            $askError = 'Enter the Student ID as it is printed on letters from the school.';
        } elseif (!in_array($askValue['relationship'],ACCOUNT_PARENT_RELATIONSHIPS,true)) {
            $askError = 'Choose how you are related to the child.';
        } elseif (school_query(db(),'SELECT 1 FROM pending_student_references WHERE parent_id=?',[$actor])->fetchColumn()) {
            $askError = 'Your current request is still with the school. Cancel it first to ask for a different child.';
        } else {
            school_query(db(),'INSERT INTO pending_student_references(parent_id,student_reference,relationship) VALUES (?,?,?)',
                [$actor,$reference,$askValue['relationship']]);
            header('Location: index.php?request=sent',true,303);
            exit;
        }
        http_response_code(422);
    } catch (Throwable) {
        error_log('[parent overview] Child request could not be saved.');
        $askError = 'The request could not be sent. Try again in a few minutes.';
        http_response_code(503);
    }
}
$dialog = $askError !== null ? 'ask' : (in_array($_GET['dialog'] ?? null,['ask','cancel'],true) ? $_GET['dialog'] : null);
$notice = in_array($_GET['request'] ?? null,['sent','cancelled'],true) ? $_GET['request'] : null;
$epoch = (int)$_SESSION['auth_epoch'];
$request = $_GET['child'] ?? null;
$children = [];
$selected = null;
$pending = null;
$state = null;
try {
    $children = school_parent_children(db(),$actor,null);
    $byId = array_column($children,null,'studentID');
    $id = $request === null ? array_key_first($byId) : auth_positive_id($request);
    $selected = $id === null ? null : ($byId[$id] ?? null);
    if ($request !== null && $selected === null) {
        http_response_code(404);
        $state = 'not_found';
    }
    if ($state === null) {
        $pending = school_query(db(),'SELECT student_reference,relationship FROM pending_student_references WHERE parent_id=?',
            [$actor])->fetch(PDO::FETCH_ASSOC) ?: null;
    }
} catch (Throwable) {
    error_log('[parent overview] Verified family scope is unavailable.');
    http_response_code(503);
    $state = 'error';
}

// Each section is read on its own, so one failure leaves the rest of the page working.
$today = grade_today();
[$monday, $friday] = family_week($today);
$week = $lessons = $work = $classes = null;
if ($selected !== null && $state === null) {
    $child = (int)$selected['studentID'];
    $sections = [
        'attendance' => static fn(): array => family_week_attendance(db(),$actor,ROLE_PARENT,$child,$epoch,$monday,$friday),
        'lessons' => static fn(): array => family_day_lessons(db(),$actor,ROLE_PARENT,$child,$epoch,$today),
        'grades' => static fn(): array => family_published_work(db(),$actor,ROLE_PARENT,$child,$epoch),
        'classes' => static fn(): array => family_class_names(db(),$child,$today),
    ];
    $read = [];
    foreach ($sections as $key => $reader) {
        try {
            $read[$key] = $reader();
        } catch (Throwable) {
            error_log('[parent overview] Section unavailable: ' . $key);
            $read[$key] = null;
        }
    }
    ['attendance'=>$week,'lessons'=>$lessons,'grades'=>$work,'classes'=>$classes] = $read;
}

define('BS2_TEMPLATE',true);
require dirname(__DIR__,3) . '/templates/shell/app.php';
require_once dirname(__DIR__,3) . '/templates/ui/portal.php';

$address = bs2_url('portal/v2/parent/index.php');
$first = $selected === null ? null : trim((string)$selected['firstName']);
$query = $selected === null ? '' : '?child=' . (int)$selected['studentID'];
$page = static fn(string $route, string $extra = ''): string =>
    bs2_url('portal/v2/parent/' . $route . '.php') . $query . ($extra === '' ? '' : ($query === '' ? '?' : '&') . $extra);
$description = $selected === null ? ($pending !== null ? 'Your account is ready' : '')
    : implode(' · ',array_filter([$classes ? implode(', ',$classes) : null, family_week_label($monday,$friday)]));
shell_start([
    'title'=>$first === null ? 'Welcome' : $first . '’s week',
    'portal'=>'parent',
    'css'=>['css/bs2-portal.css'],
    'home'=>$address . $query,
    'person'=>['name'=>trim($parent['firstName'].' '.$parent['surName']),'role_label'=>'Parent','account_href'=>bs2_url('portal/v2/parent/profile.php'),'school_label'=>$selected['schoolName'] ?? null],
    'nav'=>family_portal_nav('parent',$selected === null || $state !== null ? null : (int)$selected['studentID'],'index'),
    'header'=>['description'=>$state === null ? $description : ''],
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
]);

if ($notice === 'sent' && $state === null) {
    ui_alert(['kind'=>'success','title'=>'Request sent','text'=>'The school checks every request. You see information after approval.']);
} elseif ($notice === 'cancelled' && $state === null) {
    ui_alert(['kind'=>'success','title'=>'Request cancelled','text'=>'The school will not decide on it. You can ask again later.']);
}
if ($state === 'not_found') {
    shell_state(['kind'=>'not_found','title'=>'Child overview unavailable',
        'text'=>'Choose a child whose link the school has confirmed.','action'=>['href'=>$address,'label'=>'Back to overview']]);
} elseif ($state === 'error') {
    shell_state(['kind'=>'error','title'=>'Overview temporarily unavailable','text'=>'Try again later.',
        'action'=>['href'=>$address,'label'=>'Try again']]);
} elseif ($selected === null && $pending !== null) {
    // First visit: the request is with the school, so no child information at all.
    echo '<div class="ui-grid ui-grid--main-aside"><div class="ui-stack">';
    ui_card_start(['title'=>'Your request is with the school','id'=>'request']);
    echo '<div class="ui-request"><p class="ui-request__who"><span>Student ID</span><strong>' . bs2_e((string)$pending['student_reference']) . '</strong>'
        . '<small>You asked as ' . bs2_e(strtolower((string)$pending['relationship'])) . '</small></p>';
    echo '<div class="ui-request__state">';
    ui_status(['kind'=>'info','label'=>'Waiting for approval']);
    ui_link_button(['label'=>'Cancel request','href'=>$address . '?dialog=cancel','variant'=>'secondary']);
    echo '</div></div>';
    ui_alert(['kind'=>'info','title'=>'What happens now','text'=>'The school compares your request with the enrolment record. You see information after approval.']);
    ui_card_end();
    ui_card_start(['title'=>'After approval you can see','id'=>'after']);
    echo '<ul class="ui-list">';
    ui_list_row(['title'=>'Attendance','detail'=>'Each lesson and each month']);
    ui_list_row(['title'=>'Grades and assignments','detail'=>'Work that is due and work that is graded']);
    ui_list_row(['title'=>'Schedule','detail'=>'Lessons, teachers and rooms']);
    echo '</ul>';
    ui_card_end();
    echo '</div>';
    ui_card_start(['title'=>'Questions?','id'=>'questions']);
    echo '<p>Call the school office. Have the student ID ready.</p>';
    echo '<p class="ui-request__more"><a href="' . bs2_e($address . '?dialog=ask') . '">Ask for another child</a></p>';
    ui_card_end();
    echo '</div>';
} elseif ($selected === null) {
    shell_state(['kind'=>'empty','title'=>'No child linked yet',
        'text'=>'You can see information after the school approves your request.',
        'action'=>['href'=>$address . '?dialog=ask','label'=>'Ask for a child']]);
} else {
    // Child: with one child the name is shown without a list (C-04).
    echo '<div class="ui-child">';
    if (count($children) > 1) {
        $options = [];
        foreach ($children as $c) {
            $options[(int)$c['studentID']] = trim($c['firstName'].' '.$c['surName']);
        }
        echo '<form class="ui-child__form" method="get" action="' . bs2_e($address) . '">';
        ui_select(['id'=>'child','label'=>'Child','options'=>$options,'selected'=>(string)$selected['studentID']]);
        ui_button(['type'=>'submit','label'=>'Show','variant'=>'secondary']);
        echo '</form>';
    } else {
        echo '<p class="ui-child__one"><span>Child</span><strong>' . bs2_e(trim($selected['firstName'].' '.$selected['surName'])) . '</strong></p>';
    }
    if ($pending === null) {
        echo '<a class="ui-child__ask" href="' . bs2_e($address . '?' . http_build_query(['child'=>(int)$selected['studentID'],'dialog'=>'ask'])) . '">Ask for another child</a>';
    }
    echo '</div>';

    // The week in four figures.
    $none = 'None this week';
    echo '<section class="ui-grid ui-grid--4 ui-family-week" aria-label="This week">';
    if ($week === null) {
        foreach (['Present'=>'calendar-check','Late'=>'clock','Absent'=>'calendar'] as $label => $icon) {
            ui_metric(['label'=>$label,'icon'=>$icon,'detail'=>'Attendance not available. Try again later.']);
        }
    } else {
        ui_metric(['label'=>'Present','icon'=>'calendar-check','value'=>(string)count($week['by']['present']),
            'detail'=>$week['total'] ? 'Of ' . $week['total'] . ($week['total'] === 1 ? ' lesson' : ' lessons') . ' released this week' : 'No lessons released yet']);
        ui_metric(['label'=>'Late','icon'=>'clock','value'=>(string)count($week['by']['late']),
            'detail'=>$week['by']['late'] ? family_mark_detail($week['by']['late']) : $none]);
        ui_metric(['label'=>'Absent','icon'=>'calendar','value'=>(string)count($week['by']['absent']),
            'detail'=>$week['by']['absent'] ? family_mark_detail($week['by']['absent']) : $none]);
    }
    if ($work === null) {
        ui_metric(['label'=>'New grades','icon'=>'file-text','detail'=>'Grades not available. Try again later.']);
    } else {
        $new = array_values(array_filter($work,static fn(array $w): bool =>
            $w['points'] !== null && substr((string)$w['published_at'],0,10) >= $monday));
        ui_metric(['label'=>'New grades','icon'=>'file-text','value'=>(string)count($new),
            'detail'=>$new ? family_join(array_column($new,'subject_name')) : $none]);
    }
    echo '</section>';

    echo '<div class="ui-grid ui-grid--dashboard-bottom">';
    ui_card_start(['title'=>'Today’s lessons','id'=>'today']);
    if ($lessons === null) {
        ui_alert(['kind'=>'warning','title'=>'Lessons not available','text'=>'The rest of the page still works.']);
        ui_link_button(['label'=>'Try again','href'=>$address . $query,'variant'=>'secondary']);
    } elseif ($lessons === []) {
        $weekend = in_array((new DateTimeImmutable($today))->format('N'),['6','7'],true);
        ui_state(['kind'=>'empty','title'=>$weekend ? 'No school today' : 'No lessons released for today',
            'text'=>$weekend ? 'Lessons for the week appear in Schedule once the school releases them.' : 'Lessons appear here after the school releases the timetable.',
            'action'=>['href'=>$page('schedule'),'label'=>'Open schedule'],'heading_level'=>3]);
    } else {
        echo '<ol class="ui-lessons">';
        foreach ($lessons as $l) {
            echo '<li class="ui-lesson' . ($l['now'] ? ' ui-lesson--now' : '') . '"' . ($l['now'] ? ' aria-current="time"' : '') . '>';
            // Each lesson opens its week in Schedule (F-05).
            echo '<a class="ui-lesson__link" href="' . bs2_e($page('schedule','week=' . $monday)) . '"><span class="ui-lesson__when"><strong>' . bs2_e($l['period']) . '</strong><small>' . bs2_e($l['time']) . '</small></span>';
            echo '<span class="ui-lesson__what">';
            if ($l['now']) {
                echo '<span class="ui-lesson__now">' . bs2_icon_svg('clock',null,14) . 'Now</span>';
            }
            echo '<strong>' . bs2_e($l['lesson']) . '</strong>';
            $detail = family_lesson_detail($l);
            if ($detail !== '') {
                echo '<small>' . bs2_e($detail) . '</small>';
            }
            echo '</span></a></li>';
        }
        echo '</ol>';
    }
    ui_card_end();

    echo '<div class="ui-stack">';
    ui_card_start(['title'=>'Latest grades','id'=>'latest']);
    if ($work === null) {
        ui_alert(['kind'=>'warning','title'=>'Grades not available','text'=>'The rest of the page still works.']);
        ui_link_button(['label'=>'Try again','href'=>$address . $query,'variant'=>'secondary']);
    } else {
        if ($work === []) {
            echo '<p class="ui-muted">No grades released yet.</p>';
        } else {
            $latest = $work;
            usort($latest,static fn(array $a,array $b): int => strcmp((string)$b['published_at'],(string)$a['published_at']));
            echo '<ul class="ui-grades">';
            foreach (array_slice($latest,0,3) as $w) {
                echo '<li><span>' . bs2_e($w['subject_name'] . ' · ' . $w['title']) . '</span>';
                if ($w['percent'] === null) {
                    echo '<span class="ui-grades__none">' . bs2_icon_svg('clock',null,16) . 'Not graded yet</span>';
                } else {
                    $percent = rtrim(rtrim(number_format((float)$w['percent'],1,'.',''),'0'),'.');
                    echo '<span class="ui-grades__score"><strong>' . bs2_e($percent) . '%</strong>'
                        . ($w['letter'] !== null ? '<span>' . bs2_e((string)$w['letter']) . '</span>' : '') . '</span>';
                }
                echo '</li>';
            }
            echo '</ul>';
        }
        ui_link_button(['label'=>'View all grades','href'=>$page('grades'),'variant'=>'secondary']);
    }
    ui_card_end();

    ui_card_start(['title'=>'Work due soon','id'=>'due']);
    if ($work === null) {
        echo '<p class="ui-muted">Work is not available right now.</p>';
    } else {
        $due = array_values(array_filter($work,static fn(array $w): bool => (string)$w['due_day'] >= $today));
        usort($due,static fn(array $a,array $b): int => strcmp((string)$a['due_day'],(string)$b['due_day']));
        if ($due === []) {
            echo '<p class="ui-muted">Nothing released is due.</p>';
        } else {
            echo '<ul class="ui-list">';
            foreach (array_slice($due,0,3) as $w) {
                $when = $w['due_day'] === $today ? 'Due today'
                    : $w['subject_name'] . ' · due ' . (new DateTimeImmutable((string)$w['due_day']))->format('j F');
                ui_list_row(['title'=>$w['title'],'detail'=>$when,'href'=>$page('assignments','work=' . (int)$w['work_id'])]);
            }
            echo '</ul>';
        }
    }
    ui_card_end();
    echo '</div></div>';
}
$back = $address . $query;
if ($dialog === 'ask' && $state === null) {
    ui_dialog_start(['id'=>'ask-child','title'=>'Ask for another child','text'=>'The school checks every request','return'=>$back]);
    if ($askError === null && $pending !== null) {
        ui_alert(['kind'=>'info','title'=>'One request at a time','text'=>'Your request for ' . $pending['student_reference'] . ' is still with the school. Cancel it first to ask for a different child.']);
        echo '<div class="ui-dialog__actions">';
        ui_link_button(['label'=>'Close','href'=>$back,'variant'=>'secondary']);
        echo '</div>';
    } else {
        echo '<form method="post" action="' . bs2_e($address) . '" class="ui-dialog__form" novalidate>';
        echo '<input type="hidden" name="csrf" value="' . bs2_e(account_csrf_token('family-account')) . '"><input type="hidden" name="action" value="ask">';
        ui_field(['id'=>'student_reference','label'=>'Student ID','placeholder'=>'For example S-20418','hint'=>'On letters from the school',
            'value'=>$askValue['student_reference'],'maxlength'=>30,'required'=>true,'autocomplete'=>'off','error'=>$askError ?? '']);
        ui_select(['id'=>'relationship','label'=>'You are the child’s','options'=>array_combine(ACCOUNT_PARENT_RELATIONSHIPS,ACCOUNT_PARENT_RELATIONSHIPS),
            'selected'=>$askValue['relationship']]);
        echo '<div class="ui-dialog__actions">';
        ui_link_button(['label'=>'Cancel','href'=>$back,'variant'=>'secondary']);
        ui_button(['type'=>'submit','label'=>'Send request']);
        echo '</div></form>';
    }
    ui_dialog_end();
} elseif ($dialog === 'cancel' && $state === null && $selected === null && $pending !== null) {
    ui_dialog_start(['id'=>'cancel-request','title'=>'Cancel this request?','text'=>'The school will not decide on it. You can ask again later.']);
    echo '<form method="post" action="' . bs2_e($address) . '">';
    echo '<input type="hidden" name="csrf" value="' . bs2_e(account_csrf_token('family-account')) . '"><input type="hidden" name="action" value="cancel"><div class="ui-dialog__actions">';
    ui_link_button(['label'=>'Keep request','href'=>$back,'variant'=>'secondary']);
    ui_button(['type'=>'submit','label'=>'Cancel request']);
    echo '</div></form>';
    ui_dialog_end();
}
if ($dialog !== null) {
    echo '<script src="' . bs2_e(bs2_asset('js/bs2-portal.js')) . '" defer></script>';
}
shell_end();
