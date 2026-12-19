<?php
declare(strict_types=1);

require_once __DIR__.'/account_flow.php';
require_once __DIR__.'/db.php';
require_once __DIR__.'/family_attendance.php';
require_once __DIR__.'/documents.php';
require_once __DIR__.'/academic_reports.php';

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
$child = $parent ? auth_positive_id($_GET['child'] ?? null) : $actor;
$id = auth_positive_id($_GET['id'] ?? null);
$download = isset($_GET['download']);
$report = $releaseView === 'reports';
$key = $report ? 'report_id' : 'document_id';
$title = $report ? 'Reports' : 'Documents';
$rows = [];
$detail = null;
$failure = null;

try {
    if ($child === null || (isset($_GET['id']) && $id === null) || ($download && ($report || $id === null))) {
        throw new SchoolScopeDenied();
    }
    $db = db();
    $epoch = (int)$_SESSION['auth_epoch'];
    [$rows,$detail] = school_transaction($db,[$actor,$child],static function () use (
        $db,$actor,$role,$child,$epoch,$parent,$report,$key,$id,$download
    ): array {
        family_record_scope($db,$actor,$role,$child,$epoch);
        if ($report) {
            $list = $parent ? report_list_for_parent($db,$actor,$child) : report_list_for_student($db,$actor);
        } else {
            $list = $parent ? document_list_for_parent($db,$actor,$child) : document_list_for_student($db,$actor);
        }
        if ($id === null) {
            return [$list,null];
        }
        if (!in_array($id,array_map('intval',array_column($list,$key)),true)) {
            throw new SchoolScopeDenied();
        }
        return [$list,$report ? report_family_open($db,$actor,$role,$id)
            : document_family_open($db,$actor,$role,$id,$download ? 'file' : 'detail')];
    });
    if ($download) {
        document_send_file($detail);
    }
} catch (SchoolScopeDenied) {
    http_response_code(404);
    $failure = 'not_found';
} catch (Throwable) {
    error_log('[family releases] Document or report read unavailable.');
    http_response_code(503);
    $failure = 'error';
}

define('BS2_TEMPLATE',true);
require dirname(__DIR__,2).'/templates/shell/app.php';
require_once dirname(__DIR__,2).'/templates/ui/portal.php';
$base = bs2_url('portal/v2/'.$portal.'/');
$query = $parent && $child && $failure === null ? '?child='.$child : '';
$page = $base.$releaseView.'.php'.$query;
$nav = [];
foreach (['index'=>'Overview','attendance'=>'Attendance','grades'=>'Grades','documents'=>'Documents','reports'=>'Reports'] as $route=>$label) {
    $nav[] = ['label'=>$label,'href'=>$base.$route.'.php'.$query,'current'=>$route === $releaseView];
}
shell_start([
    'title'=>$title,'portal'=>$portal,'css'=>['css/bs2-portal.css'],
    'person'=>['name'=>trim($viewer['firstName'].' '.$viewer['surName']),'role_label'=>ucfirst($portal)],
    'nav'=>[['label'=>'School','items'=>$nav]],
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
]);
if ($failure !== null) {
    shell_state(['kind'=>$failure,'title'=>$title.' unavailable','text'=>'Return to Overview and choose a verified account.']);
} elseif ($detail !== null) {
    ui_link_button(['label'=>'Back to '.$title,'href'=>$page,'variant'=>'secondary']);
    ui_card_start(['title'=>$detail['title']]);
    if ($report) {
        echo '<dl>';
        foreach ($detail['lines'] as $line) {
            echo '<dt>'.bs2_e($line['subject_name']).'</dt><dd>'
                .bs2_e(report_result_label($line['result'] === null ? null : (float)$line['result']))
                .($line['letter'] === null ? '' : ' '.bs2_e($line['letter']))
                .'</dd>';
            if (!empty($line['comment'])) {
                echo '<dd>'.bs2_e($line['comment']).'</dd>';
            }
        }
        echo '</dl>';
        echo '<h3>Attendance</h3>';
        if ($detail['attendance'] === null) {
            echo '<p>Not available</p>';
        } else {
            echo '<dl>';
            foreach ($detail['attendance'] as $label=>$value) {
                echo '<dt>'.bs2_e(ucfirst(str_replace('_',' ',$label))).'</dt><dd>'.(int)$value.'</dd>';
            }
            echo '</dl>';
        }
    } else {
        echo '<p>'.bs2_e((string)$detail['summary']).'</p>';
        ui_link_button(['label'=>'Download '.$detail['file_name'],
            'href'=>$page.($query ? '&' : '?').'id='.$id.'&download=1']);
    }
    ui_card_end();
} elseif (!$rows) {
    shell_state(['kind'=>'empty','title'=>'No '.strtolower($title).' released',
        'text'=>'Items appear here after the school releases them.']);
} else {
    ui_card_start(['title'=>'Released '.strtolower($title)]);
    echo '<ul class="ui-list">';
    foreach ($rows as $row) {
        ui_list_row(['title'=>$row['title'],'detail'=>$row['school_name'],
            'href'=>$page.($query ? '&' : '?').'id='.(int)$row[$key]]);
    }
    echo '</ul>';
    ui_card_end();
}
shell_end();
