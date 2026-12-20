<?php

declare(strict_types=1);

/*
 * F-07 Parent Messages (Figma 123:5286 and 123:5764, notes 123:6050), built on the V2-15 communications service.
 * A parent writes about one verified child to one member of staff who works with that child now (a teacher of
 * the child, or the principal as the School office); "Report a concern" goes to the School office, never to the
 * teacher concerned. Messages are kept in the database; nothing here sends a text or an email.
 * The frame's "Proposed page" banner is a design note and is not shown.
 */

require_once __DIR__ . '/../../lib/account_flow.php';
require_once __DIR__ . '/../../lib/db.php';
require_once __DIR__ . '/../../lib/family_overview.php';
require_once __DIR__ . '/../../lib/family_messages.php';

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
$request = $_GET['child'] ?? ($method === 'POST' ? ($_POST['child'] ?? null) : null);
$children = [];
$selected = null;
$state = null;
$phone = null;
$who = ['school'=>null,'class_name'=>null,'principal'=>null,'staff'=>[],'subjects'=>[]];
$history = [];
try {
    $children = school_parent_children(db(),$actor,null);
    $byId = array_column($children,null,'studentID');
    $id = $request === null ? array_key_first($byId) : auth_positive_id($request);
    $selected = $id === null ? null : ($byId[$id] ?? null);
    if ($request !== null && $selected === null) {
        http_response_code(404);
        $state = 'not_found';
    } elseif ($selected !== null) {
        $placement = school_current_period(db(),'student',(int)$selected['studentID']);
        $phone = $placement ? family_school_phone(db(),(int)$placement['school_id']) : null;
        $who = family_message_recipients(db(),(int)$selected['studentID']);
    }
} catch (Throwable) {
    error_log('[parent messages] Verified family scope is unavailable.');
    http_response_code(503);
    $state = 'error';
}

// Send a message, or report a concern to the School office. The text stays in the form when it is not sent.
$form = ['to'=>'','topic'=>'question','body'=>''];
$concern = '';
$errors = [];
$concernError = '';
$failed = null;
$dialog = in_array($_GET['dialog'] ?? null,['concern'],true) ? 'concern' : null;
if ($method === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!account_csrf_valid('family-account',$_POST['csrf'] ?? null) || !in_array($action,['send','concern'],true)) {
        http_response_code(403);
        exit;
    }
    if ($state === null && $selected !== null) {
        $student = (int)$selected['studentID'];
        $text = is_string($_POST['body'] ?? null) ? $_POST['body'] : '';
        if ($action === 'concern') {
            $concern = $text;
            $dialog = 'concern';
            $to = $who['principal'];
            $topic = 'general';
        } else {
            $form = ['to'=>is_string($_POST['to'] ?? null) ? $_POST['to'] : '','topic'=>is_string($_POST['topic'] ?? null) ? $_POST['topic'] : '','body'=>$text];
            $to = ctype_digit($form['to']) && isset($who['staff'][(int)$form['to']]) ? (int)$form['to'] : null;
            $topic = $form['topic'];
            if ($to === null) {
                $errors['to'] = 'Choose who to write to.';
            }
            if (!isset(FAMILY_MESSAGE_REASONS[$topic])) {
                $errors['topic'] = 'Choose a reason.';
            }
        }
        try {
            if ($action === 'concern' && $to === null) {
                throw new SchoolScopeDenied();
            }
            comm_body($text);
            if ($errors === []) {
                comm_start(db(),$actor,ROLE_PARENT,$student,$topic,$text,$to);
                header('Location: messages.php?' . http_build_query(['child'=>$student,'sent'=>$action]),true,303);
                exit;
            }
        } catch (CommInputInvalid $e) {
            $errors['body'] = $e->fields['body'] ?? 'Write a message.';
        } catch (Throwable) {
            error_log('[parent messages] A message could not be sent.');
            $failed = $action;
        }
        http_response_code($failed !== null ? 503 : 422);
        if ($action === 'concern') {
            $concernError = $errors['body'] ?? '';
            $errors = [];
        }
    }
}
$sent = in_array($_GET['sent'] ?? null,['send','concern'],true) ? $_GET['sent'] : null;
if ($state === null && $selected !== null) {
    try {
        $history = family_message_history(db(),$actor,(int)$selected['studentID'],$who['subjects']);
    } catch (Throwable) {
        error_log('[parent messages] Earlier messages are unavailable.');
        http_response_code(503);
        $state = 'unavailable';
    }
}

define('BS2_TEMPLATE',true);
require dirname(__DIR__,3) . '/templates/shell/app.php';
require_once dirname(__DIR__,3) . '/templates/ui/portal.php';

$address = bs2_url('portal/v2/parent/messages.php');
$child = $selected === null || in_array($state,['not_found','error'],true) ? null : (int)$selected['studentID'];
$childName = $selected === null ? '' : trim($selected['firstName'].' '.$selected['surName']);
$query = count($children) > 1 && $child ? '?child=' . $child : '';
$callText = $phone !== null ? 'Call the school office on ' . $phone . '.' : 'Call the school office.';
shell_start([
    'title'=>'Messages',
    'portal'=>'parent',
    'css'=>['css/bs2-portal.css'],
    'home'=>bs2_url('portal/v2/parent/index.php') . ($child ? '?child=' . $child : ''),
    'person'=>['name'=>trim($parent['firstName'].' '.$parent['surName']),'role_label'=>'Parent','account_href'=>bs2_url('portal/v2/parent/profile.php'),'school_label'=>$selected['schoolName'] ?? null],
    'nav'=>family_portal_nav('parent',$child,'messages'),
    'header'=>['description'=>$child === null ? '' : 'With the school, about ' . $childName],
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
]);

if ($state === 'not_found') {
    shell_state(['kind'=>'not_found','title'=>'You cannot see this child',
        'text'=>'The school has not approved this link, or it has ended.','action'=>['href'=>bs2_url('portal/v2/parent/index.php'),'label'=>'Go to overview']]);
} elseif ($state === 'error' || $state === 'unavailable') {
    shell_state(['kind'=>'error','title'=>'Messages not available','text'=>$callText,
        'action'=>['href'=>$address . $query,'label'=>'Try again']]);
} elseif ($selected === null) {
    shell_state(['kind'=>'empty','title'=>'No child linked yet','text'=>'You can see information after the school approves your request.']);
} else {
    if ($sent === 'send') {
        ui_alert(['kind'=>'success','title'=>'Message sent','text'=>'Authorized school staff can read it. Replies appear here.']);
    } elseif ($sent === 'concern') {
        ui_alert(['kind'=>'success','title'=>'Concern sent to the school office','text'=>'The school reads it on school days. For anything urgent, call the school office.']);
    }
    if ($failed === 'send') {
        ui_alert(['kind'=>'error','title'=>'Message not sent','text'=>'Your text is still here. Try again.']);
    }
    if (count($children) > 1) {
        $options = [];
        foreach ($children as $c) {
            $options[(int)$c['studentID']] = trim($c['firstName'].' '.$c['surName']);
        }
        echo '<section class="ui-card ui-pickers" aria-label="Choose a child"><form class="ui-pickers__form" method="get" action="' . bs2_e($address) . '">';
        ui_select(['id'=>'pick-child','name'=>'child','label'=>'Child','options'=>$options,'selected'=>(string)$child]);
        ui_button(['type'=>'submit','label'=>'Show','variant'=>'secondary']);
        echo '</form></section>';
    }
    echo '<div class="ui-grid ui-grid--main-aside"><div class="ui-stack">';
    ui_card_start(['title'=>'Write to the school','id'=>'write','sub'=>'Only staff who work with this child are listed']);
    echo '<form method="post" action="' . bs2_e($address . $query) . '" class="ui-message-form" novalidate>';
    echo '<input type="hidden" name="csrf" value="' . bs2_e(account_csrf_token('family-account')) . '"><input type="hidden" name="action" value="send">';
    $about = [];
    foreach ($children as $c) {
        if ((int)$c['studentID'] === $child) {
            $about[$child] = $childName . ($who['class_name'] !== null ? ' · Class ' . $who['class_name'] : '');
        }
    }
    echo '<div class="ui-message-form__pair">';
    ui_select(['id'=>'child','label'=>'About','options'=>$about,'selected'=>(string)$child]);
    if ($who['staff'] === []) {
        ui_select(['id'=>'to','label'=>'To','options'=>[''=>'No one can be written to yet'],'disabled'=>true,'hint'=>$callText]);
    } else {
        ui_select(['id'=>'to','label'=>'To','options'=>$who['staff'],'selected'=>$form['to'] !== '' ? $form['to'] : (string)array_key_first($who['staff']),
            'required'=>true,'error'=>$errors['to'] ?? '']);
    }
    echo '</div>';
    ui_select(['id'=>'topic','label'=>'Reason','options'=>FAMILY_MESSAGE_REASONS,'selected'=>$form['topic'],'required'=>true,'error'=>$errors['topic'] ?? '']);
    ui_textarea(['id'=>'body','label'=>'Message','placeholder'=>'Write your question','maxlength'=>COMM_BODY_MAX,'required'=>true,
        'value'=>$form['body'],'hint'=>'Authorized school staff can read this message.','error'=>$errors['body'] ?? '','autocomplete'=>'off']);
    echo '<div class="ui-message-form__actions">';
    ui_button(['type'=>'submit','label'=>'Send message','disabled'=>$who['staff'] === []]);
    echo '</div></form>';
    ui_card_end();

    ui_card_start(['title'=>'Earlier messages','id'=>'earlier']);
    if ($history === []) {
        ui_state(['kind'=>'empty','title'=>'No messages yet','text'=>'Write to the school with the form above.']);
    } else {
        echo '<ul class="ui-msglist ui-msglist--family">';
        $zone = timetable_zone()->getName();
        foreach ($history as $m) {
            $when = (new DateTimeImmutable($m['at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($zone));
            echo '<li class="ui-msglist__row"><div class="ui-msglist__link">'
                . '<span class="bs2-avatar" aria-hidden="true">' . bs2_e(bs2_initials_text($m['from'])) . '</span>'
                . '<span class="ui-msglist__text"><span class="ui-msglist__top"><strong>' . bs2_e($m['from']) . '</strong>'
                . '<time datetime="' . bs2_e($when->format(DATE_ATOM)) . '">' . bs2_e(comm_when($m['at'],$zone)) . '</time></span>'
                . '<small>' . bs2_e($m['about']) . '</small>'
                . '<span class="ui-msglist__preview">' . nl2br(bs2_e($m['body'])) . '</span></span></div></li>';
        }
        echo '</ul>';
    }
    ui_card_end();
    echo '</div><div class="ui-stack">';

    ui_card_start(['title'=>'Urgent or worried?','id'=>'urgent']);
    echo '<p class="ui-closed__text">Messages are read on school days. For anything urgent, call the school office.</p>';
    if ($phone !== null) {
        echo '<p class="ui-closed__contact"><span>School office</span><a href="tel:' . bs2_e(preg_replace('/[^0-9+]/','',$phone)) . '">' . bs2_e($phone) . '</a></p>';
    } else {
        echo '<p class="ui-closed__contact"><span>School office</span><span>Call the school office.</span></p>';
    }
    if ($who['principal'] !== null) {
        echo '<div class="ui-urgent__action">';
        ui_link_button(['label'=>'Report a concern','href'=>$address . '?' . http_build_query(array_filter(['child'=>$query !== '' ? $child : null,'dialog'=>'concern'])),'variant'=>'secondary']);
        echo '</div>';
    }
    ui_card_end();
    echo '</div></div>';

    if ($dialog === 'concern' && $who['principal'] !== null) {
        ui_dialog_start(['id'=>'concern','title'=>'Report a concern','text'=>'It goes to the school office, not to the teacher concerned.','return'=>$address . $query]);
        if ($failed === 'concern') {
            ui_alert(['kind'=>'error','title'=>'Message not sent','text'=>'Your text is still here. Try again.']);
        }
        echo '<form method="post" action="' . bs2_e($address . $query) . '" class="ui-dialog__form" novalidate>';
        echo '<input type="hidden" name="csrf" value="' . bs2_e(account_csrf_token('family-account')) . '"><input type="hidden" name="action" value="concern">';
        echo '<input type="hidden" name="child" value="' . (int)$child . '">';
        ui_textarea(['id'=>'concern-body','name'=>'body','label'=>'What worries you','maxlength'=>COMM_BODY_MAX,'required'=>true,'value'=>$concern,
            'hint'=>'Authorized school staff can read this message.','error'=>$concernError,'autocomplete'=>'off']);
        echo '<div class="ui-dialog__actions">';
        ui_link_button(['label'=>'Cancel','href'=>$address . $query,'variant'=>'secondary']);
        ui_button(['type'=>'submit','label'=>'Send to the school office']);
        echo '</div></form>';
        ui_dialog_end();
        echo '<script src="' . bs2_e(bs2_asset('js/bs2-portal.js')) . '" defer></script>';
    }
}
shell_end();
