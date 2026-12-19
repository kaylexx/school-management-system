<?php
declare(strict_types=1);
require_once __DIR__.'/account_flow.php';
require_once __DIR__.'/db.php';
require_once __DIR__.'/family_lesson_release.php';
require_once __DIR__.'/documents.php';
require_once __DIR__.'/grade_work.php';

$viewer = require_role($role);
if (!isset($_SESSION['auth_epoch'])) {
    auth_deny('session_expired','html');
}
if (!in_array($_SERVER['REQUEST_METHOD'] ?? '',['GET','HEAD'],true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}
header('Cache-Control: private, no-store');
$actor = (int)$viewer['userID'];
$parent = $role === ROLE_PARENT;
$portal = $parent ? 'parent' : 'student';
$courses = ($workView ?? '') === 'courses';
$title = $courses ? 'Courses' : 'Assignments';
$child = $parent ? auth_positive_id($_GET['child'] ?? null) : $actor;
$subject = auth_positive_id($_GET['subject'] ?? null);
$work = auth_positive_id($_GET['work'] ?? null);
$epoch = (int)$_SESSION['auth_epoch'];
$search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']),0,120) : '';
$status = in_array($_GET['status'] ?? null,['graded','unscored'],true) ? $_GET['status'] : '';
$releasedCount = 0;
$state = null;
$rows = $subjects = $lessons = $attendance = [];
$item = null;
try {
    if (!$child || (isset($_GET['subject']) && !$subject) || (isset($_GET['work']) && (!$work || $courses))) {
        throw new SchoolScopeDenied();
    }
    $db = db();
    [$rows,$subjects] = school_transaction($db,[$actor,$child],static function () use ($db,$actor,$role,$child,$epoch,$courses): array {
        $scope = family_record_scope($db,$actor,$role,$child,$epoch);
        if (!$courses) {
            $rows = grade_published_for_student($db,$child,null,$scope['school']);
            return [$rows,array_column($rows,'subject_name','subject_id')];
        }
        $day = grade_today();
        $year = timetable_year($db,$scope['school'],$day);
        $facts = document_student_facts($db,$child);
        if ($year === null || $facts === null || $facts['classes'] === []) {
            return [[],[]];
        }
        $subjects = [];
        foreach (timetable_assignments($db,$scope['school'],$day) as $assignment) {
            if ($assignment['first_day'] <= $day && in_array((int)$assignment['class_id'],$facts['classes'],true)) {
                $subjects[(int)$assignment['subject_id']] = $assignment['subject_name'];
            }
        }
        return [grade_published_for_student($db,$child,(int)$year['year_id'],$scope['school']),$subjects];
    });
    $releasedCount = count($rows);
    if ($subject && !isset($subjects[$subject])) {
        throw new SchoolScopeDenied();
    }
    if ($subject) {
        $rows = array_values(array_filter($rows,static fn(array $row): bool => (int)$row['subject_id'] === $subject));
        if ($courses) {
            $matches = static fn(array $row): bool => $row['subject_ref'] === 'academic-subject:'.$subject;
            $lessons = array_filter(family_lesson_releases($db,$actor,$role,$child,$epoch,'timetable'),$matches);
            $attendance = array_filter(family_lesson_releases($db,$actor,$role,$child,$epoch,'attendance'),$matches);
        }
    }
    if ($work) {
        $item = array_column($rows,null,'work_id')[$work] ?? null;
        if (!$item) {
            throw new SchoolScopeDenied();
        }
    }
    if (!$courses && $item === null) {
        $rows = array_values(array_filter($rows,static fn(array $row): bool =>
            ($search === '' || mb_stripos($row['title'],$search) !== false)
            && ($status === '' || ($row['points'] === null ? 'unscored' : 'graded') === $status)));
    }
} catch (SchoolScopeDenied) {
    http_response_code(404);
    $state = 'not_found';
} catch (Throwable) {
    http_response_code(503);
    $state = 'error';
    error_log('[family assignments] Released work unavailable.');
}

define('BS2_TEMPLATE',true);
require dirname(__DIR__,2).'/templates/shell/app.php';
require_once dirname(__DIR__,2).'/templates/ui/portal.php';
$base = bs2_url('portal/v2/'.$portal.'/');
$query = $parent && $child && $state === null ? '?child='.$child : '';
$join = $query === '' ? '?' : '&';
$page = $base.($courses ? 'courses.php' : 'assignments.php').$query;
shell_start([
    'title'=>$title,'portal'=>$portal,'css'=>['css/bs2-portal.css'],
    'person'=>['name'=>trim($viewer['firstName'].' '.$viewer['surName']),'role_label'=>ucfirst($portal),'account_href'=>$base.'profile.php'],
    'nav'=>family_portal_nav($portal,$state === null ? $child : null,$workView),
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
]);
if ($state !== null) {
    shell_state(['kind'=>$state,'title'=>$title.' unavailable','text'=>'Return to Overview or try again later.']);
} else {
    if (!$courses && $item === null) {
        echo '<form method="get">';
        if ($parent) {
            echo '<input type="hidden" name="child" value="'.(int)$child.'">';
        }
        ui_field(['id'=>'q','label'=>'Search assignments','type'=>'search','value'=>$search,'maxlength'=>120]);
        ui_select(['id'=>'subject','label'=>'Subject','options'=>[''=>'All subjects']+$subjects,'selected'=>$subject]);
        ui_select(['id'=>'status','label'=>'Show','options'=>[''=>'All released work','graded'=>'Graded','unscored'=>'No score published'],'selected'=>$status]);
        ui_button(['label'=>'Apply filters','type'=>'submit','variant'=>'secondary']);
        ui_link_button(['label'=>'Clear filters','href'=>$page,'variant'=>'secondary']);
        echo '</form>';
    }
    if ($item !== null) {
    ui_dialog_start(['id'=>'assignment-detail','title'=>$item['title'],'text'=>$item['subject_name'],'return'=>$page]);
    echo '<p>Due '.bs2_e($item['due_day']).'</p><p>'.bs2_e((string)$item['instructions']).'</p>';
    echo '<p>'.bs2_e($item['points'] === null ? 'No score published' : $item['points'].' / '.$item['max_points']).'</p>';
    ui_dialog_end();
} elseif ((!$courses && $rows === []) || ($courses && $subjects === [])) {
    shell_state(['kind'=>'empty','title'=>$releasedCount ? 'No work for this choice' : ($courses ? 'No verified courses' : 'No released assignments'),
        'text'=>$releasedCount ? 'Clear the filters to see released work.' : 'Published work appears here after the school releases it.']);
} elseif ($courses && $subject === null) {
    ui_card_start(['title'=>'Your courses']);
    echo '<ul class="ui-list">';
    foreach ($subjects as $id=>$name) {
        ui_list_row(['title'=>$name,'href'=>$page.$join.'subject='.(int)$id]);
    }
    echo '</ul>';
    ui_card_end();
} else {
    if ($courses) {
        foreach (['Published lessons'=>$lessons,'Released attendance'=>$attendance] as $section=>$entries) {
            ui_card_start(['title'=>$section]);
            if ($entries) {
                echo '<ul class="ui-list">';
                foreach ($entries as $entry) {
                    ui_list_row(['title'=>$entry['lesson'],'detail'=>$entry['date'].' ? '.($entry['status'] ?? $entry['period'])]);
                }
                echo '</ul>';
            } else {
                echo '<p>No records released yet.</p>';
            }
            ui_card_end();
        }
    }
    ui_card_start(['title'=>$subject ? $subjects[$subject] : 'Released work']);
    if (!$rows) { echo '<p>No work released yet.</p>'; }
    echo '<ul class="ui-list">';
    foreach ($rows as $row) {
        ui_list_row(['title'=>$row['title'],'detail'=>$row['subject_name'].' ? Due '.$row['due_day'],
            'status'=>['kind'=>'neutral','label'=>$row['points'] === null ? 'No score published' : 'Graded'],
            'href'=>$base.'assignments.php'.$query.$join.'work='.(int)$row['work_id']]);
    }
    echo '</ul>';
    ui_card_end();
}
}
shell_end();
