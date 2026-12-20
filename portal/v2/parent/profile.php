<?php

declare(strict_types=1);

/*
 * F-08 Parent Your account (Figma 123:6174 and 123:6962, notes 123:7560).
 * One "Save details" for personal details, address, emergency contact and text choices (the fields of every card
 * belong to one form through the form attribute); Change password has its own button and signs every session out.
 * Ask for another child is the same dialog as on Overview. Two-step sign-in, email summaries and phone calls are
 * left out until they exist. The Student account keeps Codex's family_account_page.php.
 */

require_once __DIR__ . '/../../lib/account_flow.php';
require_once __DIR__ . '/../../lib/db.php';
require_once __DIR__ . '/../../lib/family_overview.php';
require_once __DIR__ . '/../../lib/parent_account.php';

$parent = require_role(ROLE_PARENT);
$epoch = $_SESSION['auth_epoch'] ?? null;
if (!is_int($epoch)) {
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

$errors = [];
$passwordError = null;
$askError = null;
$askValue = ['student_reference'=>'','relationship'=>'Parent'];
$posted = null;
$failed = false;
if ($method === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!account_csrf_valid('family-account',$_POST['csrf'] ?? null) || !in_array($action,['details','password','ask','cancel'],true)) {
        http_response_code(403);
        exit;
    }
    try {
        if ($action === 'details') {
            $errors = parent_account_save(db(),$actor,$epoch,$_POST);
            if ($errors === []) {
                header('Location: profile.php?saved=1',true,303);
                exit;
            }
            $posted = $_POST;
        } elseif ($action === 'password') {
            $passwordError = parent_account_password(db(),$actor,$epoch,$_POST['current'] ?? null,$_POST['replacement'] ?? null,$_POST['confirmation'] ?? null);
            if ($passwordError === null) {
                // Every session ends with the old password; sign in again with the new one.
                header('Location: ../../index.php',true,303);
                exit;
            }
        } elseif ($action === 'cancel') {
            parent_child_request_cancel(db(),$actor);
            header('Location: profile.php?request=cancelled',true,303);
            exit;
        } else {
            $askValue = ['student_reference'=>is_string($_POST['student_reference'] ?? null) ? trim($_POST['student_reference']) : '',
                'relationship'=>is_string($_POST['relationship'] ?? null) ? $_POST['relationship'] : 'Parent'];
            $askError = parent_child_request_ask(db(),$actor,$_POST['student_reference'] ?? null,$askValue['relationship']);
            if ($askError === null) {
                header('Location: profile.php?request=sent',true,303);
                exit;
            }
        }
        http_response_code(422);
    } catch (SchoolScopeDenied) {
        auth_deny('session_expired','html');
    } catch (Throwable) {
        error_log('[parent account] An account change could not be saved.');
        http_response_code(503);
        $failed = true;
        $posted = $action === 'details' ? $_POST : null;
    }
}

$state = null;
$account = null;
$contact = [];
$choices = [];
$children = [];
$pending = null;
try {
    $account = school_query(db(),'SELECT firstName, surName, phone, email FROM usertable WHERE userID=? AND categoryID=? AND auth_epoch=?',
        [$actor,ROLE_PARENT,$epoch])->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($account === null) {
        auth_deny('session_expired','html');
    }
    $contact = parent_account_contact(db(),$actor);
    $choices = parent_account_choices(db(),$actor);
    foreach (school_parent_children(db(),$actor,null) as $c) {
        $facts = document_student_facts(db(),(int)$c['studentID']);
        $class = $facts !== null && $facts['classes'] !== []
            ? school_query(db(),'SELECT class_name FROM academic_class WHERE class_id=?',[$facts['classes'][0]])->fetchColumn() : false;
        $approved = school_query(db(),"SELECT MAX(v.decided_at) FROM parent_link_requests r JOIN parent_relationship_verification v
            ON v.request_id=r.requestID AND v.decision='approved' AND v.revoked_at IS NULL WHERE r.parentID=? AND r.studentID=?",
            [$actor,(int)$c['studentID']])->fetchColumn();
        $children[] = ['id'=>(int)$c['studentID'],'name'=>trim($c['firstName'].' '.$c['surName']),
            'class'=>$class !== false ? 'Class ' . $class : (string)$c['schoolName'],
            'school'=>(string)$c['schoolName'],
            // decided_at is written with the database clock (UTC here); shown on the school's calendar day.
            'approved'=>$approved ? (new DateTimeImmutable((string)$approved,new DateTimeZone('UTC')))->setTimezone(timetable_zone())->format('j F Y') : null];
    }
    $pending = school_query(db(),'SELECT student_reference FROM pending_student_references WHERE parent_id=?',[$actor])->fetchColumn() ?: null;
} catch (Throwable) {
    error_log('[parent account] The account could not be loaded.');
    http_response_code(503);
    $state = 'error';
}
$dialog = $askError !== null ? 'ask' : (in_array($_GET['dialog'] ?? null,['ask','cancel'],true) ? $_GET['dialog'] : null);

define('BS2_TEMPLATE',true);
require dirname(__DIR__,3) . '/templates/shell/app.php';
require_once dirname(__DIR__,3) . '/templates/ui/portal.php';

$address = bs2_url('portal/v2/parent/profile.php');
$first = $children[0]['id'] ?? null;
$who = trim($parent['firstName'].' '.$parent['surName']);
$names = array_column($children,'name');
$description = $who . ($names !== [] ? ' · Parent of ' . (count($names) > 1 ? implode(', ',array_slice($names,0,-1)) . ' and ' . end($names) : $names[0]) : '');
$signOut = ['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')];
shell_start([
    'title'=>'Your account',
    'portal'=>'parent',
    'css'=>['css/bs2-portal.css'],
    'home'=>bs2_url('portal/v2/parent/index.php'),
    'person'=>['name'=>$who,'role_label'=>'Parent','account_href'=>$address,'school_label'=>$children[0]['school'] ?? null],
    'nav'=>family_portal_nav('parent',$first,'profile'),
    'header'=>['description'=>$state === null ? $description : ''],
    'sign_out'=>$signOut,
]);

if ($state === 'error') {
    shell_state(['kind'=>'error','title'=>'Your account is not available','text'=>'We could not load your details. Nothing was changed.',
        'action'=>['href'=>$address,'label'=>'Try again']]);
    shell_end();
    exit;
}

$value = static fn(string $key, string $saved): string => $posted !== null && is_string($posted[$key] ?? null) ? $posted[$key] : $saved;
$checked = static fn(string $key, bool $saved): bool => $posted !== null ? isset($posted[$key]) : $saved;
if (isset($_GET['saved'])) {
    ui_alert(['kind'=>'success','title'=>'Details saved','text'=>'Your changes are in use now.']);
} elseif (($_GET['request'] ?? null) === 'sent') {
    ui_alert(['kind'=>'success','title'=>'Request sent','text'=>'The school checks every request. You can see the child here after the school approves it.']);
} elseif (($_GET['request'] ?? null) === 'cancelled') {
    ui_alert(['kind'=>'info','title'=>'Request cancelled','text'=>'You can ask again at any time.']);
}
if ($failed) {
    ui_alert(['kind'=>'error','title'=>'Details not saved','text'=>'Your changes are still here. Try again.']);
} elseif ($errors !== []) {
    ui_alert(['kind'=>'error','title'=>'Details not saved','text'=>'Check the fields marked below.']);
}
if ($passwordError === 'current') {
    ui_alert(['kind'=>'error','title'=>'Current password is not correct','text'=>'Your password was not changed. Try again.']);
}

$token = bs2_e(account_csrf_token('family-account'));
echo '<div class="ui-grid ui-grid--main-aside ui-account"><div class="ui-stack">';
echo '<form id="account-details" class="ui-stack" method="post" action="' . bs2_e($address) . '" novalidate data-bs2-account>';
echo '<input type="hidden" name="csrf" value="' . $token . '"><input type="hidden" name="action" value="details">';

ui_card_start(['title'=>'Personal details','id'=>'personal']);
echo '<div class="ui-account__pair">';
ui_field(['id'=>'first','label'=>'First name','value'=>$value('first',(string)$account['firstName']),'required'=>true,'maxlength'=>PRINCIPAL_NAME_MAX,
    'autocomplete'=>'given-name','error'=>$errors['first'] ?? '']);
ui_field(['id'=>'last','label'=>'Last name','value'=>$value('last',(string)$account['surName']),'required'=>true,'maxlength'=>PRINCIPAL_NAME_MAX,
    'autocomplete'=>'family-name','error'=>$errors['last'] ?? '']);
ui_field(['id'=>'phone','type'=>'tel','label'=>'Phone number','value'=>$value('phone',(string)$account['phone']),'maxlength'=>25,
    'autocomplete'=>'tel','hint'=>'For text messages from the school','error'=>$errors['phone'] ?? '']);
ui_field(['id'=>'other_phone','type'=>'tel','label'=>'Other phone number (optional)','value'=>$value('other_phone',$contact['other_phone']),
    'maxlength'=>25,'autocomplete'=>'tel','error'=>$errors['other_phone'] ?? '']);
echo '</div>';
ui_field(['id'=>'email','type'=>'email','label'=>'Email address','value'=>(string)$account['email'],'disabled'=>true,'autocomplete'=>'email',
    'hint'=>'Ask the school office to change it']);
ui_card_end();

ui_card_start(['title'=>'Address','id'=>'address']);
ui_field(['id'=>'street','label'=>'Street','value'=>$value('street',$contact['street']),'maxlength'=>120,'autocomplete'=>'street-address','error'=>$errors['street'] ?? '']);
echo '<div class="ui-account__pair">';
ui_field(['id'=>'city','label'=>'City','value'=>$value('city',$contact['city']),'maxlength'=>80,'autocomplete'=>'address-level2','error'=>$errors['city'] ?? '']);
ui_field(['id'=>'postal','label'=>'ZIP code','value'=>$value('postal',$contact['postal']),'maxlength'=>16,'autocomplete'=>'postal-code','inputmode'=>'numeric',
    'error'=>$errors['postal'] ?? '']);
echo '</div>';
ui_card_end();

ui_card_start(['title'=>'Emergency contact','id'=>'emergency']);
echo '<div class="ui-account__pair">';
// Someone else's details: the browser must not fill them from the parent's own.
ui_field(['id'=>'emergency_name','label'=>'Name','value'=>$value('emergency_name',$contact['emergency_name']),'maxlength'=>100,'autocomplete'=>'off',
    'error'=>$errors['emergency_name'] ?? '']);
ui_field(['id'=>'emergency_phone','type'=>'tel','label'=>'Phone number','value'=>$value('emergency_phone',$contact['emergency_phone']),'maxlength'=>25,
    'autocomplete'=>'off','error'=>$errors['emergency_phone'] ?? '']);
echo '</div>';
ui_field(['id'=>'emergency_relationship','label'=>'Relationship','value'=>$value('emergency_relationship',$contact['emergency_relationship']),'maxlength'=>50,
    'autocomplete'=>'off','error'=>$errors['emergency_relationship'] ?? '']);
ui_card_end();
echo '</form>';

ui_card_start(['title'=>'Change password','id'=>'password']);
echo '<form method="post" action="' . bs2_e($address) . '" class="ui-account__password" novalidate>';
echo '<input type="hidden" name="csrf" value="' . $token . '"><input type="hidden" name="action" value="password">';
// A hidden user name lets password managers file the new password under the right account.
echo '<input type="email" name="username" value="' . bs2_e((string)$account['email']) . '" autocomplete="username" hidden>';
ui_field(['id'=>'current','type'=>'password','label'=>'Current password','placeholder'=>'Enter your current password','required'=>true,
    'autocomplete'=>'current-password','error'=>$passwordError === 'current' ? 'Current password is not correct.' : '']);
echo '<div class="ui-account__pair">';
ui_field(['id'=>'replacement','type'=>'password','label'=>'New password','placeholder'=>'Enter a new password','required'=>true,'autocomplete'=>'new-password',
    'error'=>$passwordError === 'replacement' ? 'Enter matching new passwords with 8 to 72 bytes.' : '']);
ui_field(['id'=>'confirmation','type'=>'password','label'=>'New password again','placeholder'=>'Enter it once more','required'=>true,'autocomplete'=>'new-password']);
echo '</div><div>';
ui_button(['type'=>'submit','label'=>'Change password','variant'=>'secondary']);
echo '</div></form>';
ui_card_end();
echo '</div><div class="ui-stack">';

ui_card_start(['title'=>'Your children','id'=>'children']);
if ($children === []) {
    echo '<p class="ui-closed__text">No child is linked yet. The school checks every request.</p>';
}
foreach ($children as $c) {
    echo '<div class="ui-account__child"><div class="ui-account__who"><span class="bs2-avatar" aria-hidden="true">' . bs2_e(bs2_initials_text($c['name'])) . '</span>'
        . '<span><strong>' . bs2_e($c['name']) . '</strong><small>' . bs2_e($c['class']) . '</small></span></div>';
    if ($c['approved'] !== null) {
        echo '<p class="ui-account__approved">Approved ' . bs2_e($c['approved']) . '</p>';
    }
    ui_status(['kind'=>'success','label'=>'Approved']);
    echo '</div>';
}
if ($pending !== null) {
    echo '<div class="ui-account__child"><p class="ui-account__approved">Request for ' . bs2_e($pending) . '</p>';
    ui_status(['kind'=>'warning','label'=>'With the school']);
    echo '<p class="ui-request__more"><a href="' . bs2_e($address . '?dialog=cancel') . '">Cancel request</a></p></div>';
} else {
    echo '<p class="ui-request__more"><a href="' . bs2_e($address . '?dialog=ask') . '">Ask for another child</a></p>';
}
ui_card_end();

ui_card_start(['title'=>'Text messages from the school','id'=>'texts']);
$to = trim((string)$account['phone']);
echo '<fieldset class="ui-account__choices"><legend class="ui-account__to">' . bs2_e($to !== '' ? 'To ' . $to : 'Add a phone number to get texts') . '</legend>';
foreach ([['absence_texts','absence','When my child is marked absent'],['grade_texts','grades','When a new grade is saved'],['texts','news','School news and messages from staff']] as [$name,$key,$label]) {
    // The library checkbox (board 3.4), tied to the one details form through the form attribute.
    echo '<div class="ui-check"><label class="ui-check__label" for="' . $name . '"><span class="ui-check__box">'
        . '<input class="ui-check__input" type="checkbox" id="' . $name . '" name="' . $name . '" value="1" form="account-details"' . ($checked($name,$choices[$key]) ? ' checked' : '') . '>'
        . bs2_icon_svg('check', null, 16) . '</span><span class="ui-check__text">' . bs2_e($label) . '</span></label></div>';
}
echo '</fieldset>';
ui_card_end();

ui_card_start(['title'=>'Sign out','id'=>'sign-out']);
echo '<p class="ui-closed__text">Sign out when you use a shared computer.</p>';
echo '<form method="post" action="' . bs2_e($signOut['action']) . '" class="ui-urgent__action">';
echo '<input type="hidden" name="csrf" value="' . bs2_e($signOut['csrf_token']) . '">';
ui_button(['type'=>'submit','label'=>'Sign out','variant'=>'secondary']);
echo '</form>';
ui_card_end();
echo '</div></div>';

echo '<div class="ui-savebar ui-savebar--sticky ui-account__savebar"><p id="account-status" role="status"><strong>No unsaved changes</strong><small>Save details keeps every card on this page</small></p>'
    . '<button class="ui-btn ui-btn--primary" type="submit" form="account-details">Save details</button></div>';

// "Leave without saving?": the page script opens it when a link or another form is used with unsaved changes.
echo '<dialog class="ui-dialog ui-account__leave" id="leave-dialog" data-bs2-modal-ready aria-labelledby="leave-dialog-title" aria-describedby="leave-dialog-text"><div class="ui-dialog__head"><h2 class="ui-dialog__title" id="leave-dialog-title">Leave without saving?</h2></div>'
    . '<p class="ui-dialog__text" id="leave-dialog-text">Your changes will be lost.</p><div class="ui-dialog__actions">'
    . '<button class="ui-btn ui-btn--secondary" type="button" data-bs2-keep>Keep editing</button>'
    . '<button class="ui-btn ui-btn--primary" type="button" data-bs2-leave>Leave</button></div></dialog>';

$back = $address;
if ($dialog === 'ask') {
    ui_dialog_start(['id'=>'ask-child','title'=>'Ask for another child','text'=>'The school checks every request','return'=>$back]);
    if ($askError === null && $pending !== null) {
        ui_alert(['kind'=>'info','title'=>'One request at a time','text'=>'Your request for ' . $pending . ' is still with the school. Cancel it first to ask for a different child.']);
        echo '<div class="ui-dialog__actions">';
        ui_link_button(['label'=>'Close','href'=>$back,'variant'=>'secondary']);
        echo '</div>';
    } else {
        echo '<form method="post" action="' . bs2_e($address) . '" class="ui-dialog__form" novalidate>';
        echo '<input type="hidden" name="csrf" value="' . $token . '"><input type="hidden" name="action" value="ask">';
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
} elseif ($dialog === 'cancel' && $pending !== null) {
    ui_dialog_start(['id'=>'cancel-request','title'=>'Cancel this request?','text'=>'The school will not decide on it. You can ask again later.','return'=>$back]);
    echo '<form method="post" action="' . bs2_e($address) . '">';
    echo '<input type="hidden" name="csrf" value="' . $token . '"><input type="hidden" name="action" value="cancel"><div class="ui-dialog__actions">';
    ui_link_button(['label'=>'Keep request','href'=>$back,'variant'=>'secondary']);
    ui_button(['type'=>'submit','label'=>'Cancel request']);
    echo '</div></form>';
    ui_dialog_end();
}
echo '<script src="' . bs2_e(bs2_asset('js/bs2-portal.js')) . '" defer></script><script src="' . bs2_e(bs2_asset('js/bs2-family.js')) . '" defer></script>';
shell_end();
