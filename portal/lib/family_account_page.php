<?php
declare(strict_types=1);

require_once __DIR__.'/account_flow.php';
require_once __DIR__.'/db.php';
require_once __DIR__.'/principal_account.php';

function parent_private_contact_fields(): array
{
    return ['street'=>['Street address',120],'city'=>['City',80],'postal'=>['ZIP or postal code',16],
        'emergency_name'=>['Emergency contact name',100],'emergency_phone'=>['Emergency contact phone',25],
        'emergency_relationship'=>['Relationship',50]];
}

function parent_private_contact_input(array $input): array
{
    $values = [];
    foreach (parent_private_contact_fields() as $key=>[$label,$max]) {
        $raw = $input[$key] ?? '';
        if (!is_string($raw) || !mb_check_encoding($raw,'UTF-8') || mb_strlen(trim($raw))>$max
            || preg_match('/[\p{C}<>]/u',$raw)) {
            throw new InvalidArgumentException('Check the '.$label.' field.');
        }
        $values[$key] = trim($raw);
    }
    $phone = $values['emergency_phone'];
    if ($phone !== '' && (!preg_match('/\A\+?[0-9(). -]+\z/',$phone)
        || !preg_match('/\A[0-9]{10,15}\z/',preg_replace('/\D/','',$phone)))) {
        throw new InvalidArgumentException('Enter an emergency contact phone with 10 to 15 digits.');
    }
    return $values;
}

$viewer = require_role($role);
$epoch = $_SESSION['auth_epoch'] ?? null;
if (!is_int($epoch)) {
    auth_deny('session_expired','html');
}
$method = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($method,['GET','HEAD','POST'],true)) {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit;
}
header('Cache-Control: private, no-store');
$actor = (int)$viewer['userID'];
$parent = $role === ROLE_PARENT;
$portal = $parent ? 'parent' : 'student';
$db = db();
$notice = $_SESSION['family_account_saved'] ?? null;
unset($_SESSION['family_account_saved']);
$error = null;
$row = null;
try {
    $row = school_transaction($db,[$actor],static function () use ($db,$actor,$role,$epoch,$method,$parent): array {
        $account = school_query($db,'SELECT firstName,surName,phone,email,password FROM usertable
            WHERE userID=? AND categoryID=? AND account_disabled=0 AND email_verified=1 AND auth_epoch=? FOR UPDATE',
            [$actor,$role,$epoch])->fetch(PDO::FETCH_ASSOC);
        if (!$account) {
            throw new SchoolScopeDenied();
        }
        if ($method === 'POST') {
            if (!account_csrf_valid('family-account',$_POST['csrf'] ?? null)) {
                throw new SchoolScopeDenied();
            }
            if (($_POST['action'] ?? '') === 'password') {
                $current = $_POST['current'] ?? null;
                $replacement = $_POST['replacement'] ?? null;
                if (!account_new_password_valid($replacement) || $replacement !== ($_POST['confirmation'] ?? null)) {
                    throw new InvalidArgumentException('Enter matching new passwords with 8 to 72 bytes.');
                }
                if (!is_string($current) || !verify_password_and_upgrade($account,$current)['verified']) {
                    throw new InvalidArgumentException('Current password is not correct.');
                }
                school_query($db,'UPDATE usertable SET password=?,auth_epoch=auth_epoch+1 WHERE userID=?',
                    [hash_password($replacement),$actor]);
            } elseif (($_POST['action'] ?? '') === 'relationship' && $parent) {
                $reference = account_student_reference($_POST['student_reference'] ?? null);
                $relationship = $_POST['relationship'] ?? null;
                if ($reference === null || !in_array($relationship,ACCOUNT_PARENT_RELATIONSHIPS,true)) {
                    throw new InvalidArgumentException('Enter the school-issued Student ID and choose a relationship.');
                }
                if (school_query($db,'SELECT 1 FROM pending_student_references WHERE parent_id=?',[$actor])->fetchColumn()) {
                    throw new InvalidArgumentException('Your current request is still with the school.');
                }
                school_query($db,'INSERT INTO pending_student_references(parent_id,student_reference,relationship)
                    VALUES (?,?,?)',[$actor,$reference,$relationship]);
            } elseif (($_POST['action'] ?? '') === 'profile') {
                $first = $parent ? ($_POST['first'] ?? null) : $account['firstName'];
                $last = $parent ? ($_POST['last'] ?? null) : $account['surName'];
                $phone = $_POST['phone'] ?? null;
                $errors = principal_profile_errors($first,$last,$phone);
                if (!$parent) {
                    $errors = array_intersect_key($errors,['phone'=>true]);
                }
                if ($errors) {
                    throw new InvalidArgumentException(reset($errors));
                }
                if ($parent) {
                    school_query($db,'UPDATE usertable SET firstName=?,surName=?,phone=? WHERE userID=?',
                        [trim($first),trim($last),trim((string)$phone),$actor]);
                    $contact = parent_private_contact_input($_POST);
                    $previous = school_query($db,'SELECT street,city,postal,emergency_name,emergency_phone,emergency_relationship
                        FROM parent_account_contact WHERE parent_id=? FOR UPDATE',[$actor])->fetch(PDO::FETCH_ASSOC);
                    if (($previous ?: array_fill_keys(array_keys($contact),'')) !== $contact) {
                        school_query($db,'INSERT INTO parent_account_contact
                            (parent_id,street,city,postal,emergency_name,emergency_phone,emergency_relationship,changed_at)
                            VALUES (?,?,?,?,?,?,?,UTC_TIMESTAMP(6)) ON DUPLICATE KEY UPDATE
                            street=VALUES(street),city=VALUES(city),postal=VALUES(postal),emergency_name=VALUES(emergency_name),
                            emergency_phone=VALUES(emergency_phone),emergency_relationship=VALUES(emergency_relationship),changed_at=VALUES(changed_at)',
                            [$actor,...array_values($contact)]);
                        school_query($db,"INSERT INTO account_security_event(actor_id,account_id,event_kind,reason_code,occurred_at)
                            VALUES (?,?,'profile_changed','parent_private_contact',UTC_TIMESTAMP(6))",[$actor,$actor]);
                    }
                } else {
                    school_query($db,'UPDATE usertable SET phone=? WHERE userID=?',[trim((string)$phone),$actor]);
                }
            } else {
                throw new InvalidArgumentException('Choose an account action.');
            }
        }
        unset($account['password']);
        return $account;
    });
    if ($method === 'POST') {
        if ($_POST['action'] === 'password') {
            header('Location: '.bs2_url('portal/index.php'),true,303);
        } else {
            $_SESSION['family_account_saved'] = $_POST['action'] === 'relationship'
                ? 'Request recorded. The school must verify the relationship.' : 'Your changes are in use now.';
            header('Location: profile.php',true,303);
        }
        exit;
    }
} catch (SchoolScopeDenied) {
    auth_deny('forbidden','html');
} catch (InvalidArgumentException $issue) {
    http_response_code(422);
    $error = $issue->getMessage();
    $row = school_query($db,'SELECT firstName,surName,phone,email FROM usertable
        WHERE userID=? AND categoryID=? AND account_disabled=0 AND email_verified=1 AND auth_epoch=?',
        [$actor,$role,$epoch])->fetch(PDO::FETCH_ASSOC);
} catch (Throwable) {
    http_response_code(503);
    $error = 'Your account is temporarily unavailable.';
    error_log('[family account] Account operation unavailable.');
}

define('BS2_TEMPLATE',true);
require dirname(__DIR__,2).'/templates/shell/app.php';
require_once dirname(__DIR__,2).'/templates/ui/portal.php';
$base = bs2_url('portal/v2/'.$portal.'/');
$token = bs2_e(account_csrf_token('family-account'));
shell_start([
    'title'=>'Your account','portal'=>$portal,'css'=>['css/bs2-portal.css'],
    'person'=>['name'=>trim($viewer['firstName'].' '.$viewer['surName']),'role_label'=>ucfirst($portal)],
    'nav'=>[['label'=>'School','items'=>[
        ['label'=>'Overview','href'=>$base.'index.php'],
        ['label'=>'Your account','href'=>$base.'profile.php','current'=>true],
    ]]],
    'alerts'=>$error !== null ? [['kind'=>'error','title'=>'Account','text'=>$error]]
        : (is_string($notice) ? [['kind'=>'success','title'=>'Account updated','text'=>$notice]] : []),
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
]);
if ($row):
ui_card_start(['title'=>'Contact details']);
?>
<form method="post">
    <input type="hidden" name="csrf" value="<?= $token ?>">
    <input type="hidden" name="action" value="profile">
    <?php if ($parent): ?>
        <?php ui_field(['id'=>'first','label'=>'First name','required'=>true,'value'=>$row['firstName']]); ?>
        <?php ui_field(['id'=>'last','label'=>'Last name','required'=>true,'value'=>$row['surName']]); ?>
    <?php else: ?>
        <p>Name: <?= bs2_e($row['firstName'].' '.$row['surName']) ?></p>
    <?php endif; ?>
    <p>Email address: <?= bs2_e($row['email']) ?></p>
    <?php ui_field(['id'=>'phone','type'=>'tel','label'=>'Phone number','autocomplete'=>'tel','value'=>$row['phone']]); ?>
    <?php if ($parent):
        $contact = school_query($db,'SELECT street,city,postal,emergency_name,emergency_phone,emergency_relationship
            FROM parent_account_contact WHERE parent_id=?',[$actor])->fetch(PDO::FETCH_ASSOC) ?: [];
        foreach (['Address'=>['street','city','postal'],'Emergency contact'=>['emergency_name','emergency_phone','emergency_relationship']] as $section=>$fields): ?>
            <fieldset class="ui-stack"><legend><?= bs2_e($section) ?></legend>
                <?php foreach ($fields as $key) {
                    [$label,$max] = parent_private_contact_fields()[$key];
                    ui_field(['id'=>$key,'label'=>$label,'maxlength'=>$max,'value'=>$contact[$key] ?? '',
                        'type'=>$key==='emergency_phone' ? 'tel' : 'text']);
                } ?>
            </fieldset>
        <?php endforeach;
    endif; ?>
    <?php ui_button(['label'=>'Save details','type'=>'submit']); ?>
</form>
<?php ui_card_end(); ui_card_start(['title'=>'Change password']); ?>
<form method="post">
    <input type="hidden" name="csrf" value="<?= $token ?>">
    <input type="hidden" name="action" value="password">
    <?php ui_field(['id'=>'current','type'=>'password','label'=>'Current password','required'=>true,'autocomplete'=>'current-password']); ?>
    <?php ui_field(['id'=>'replacement','type'=>'password','label'=>'New password','required'=>true,'autocomplete'=>'new-password']); ?>
    <?php ui_field(['id'=>'confirmation','type'=>'password','label'=>'Re-enter new password','required'=>true,'autocomplete'=>'new-password']); ?>
    <?php ui_button(['label'=>'Change password','type'=>'submit']); ?>
</form>
<?php
ui_card_end();
if ($parent) {
    ui_card_start(['title'=>'Your children']);
    $children = school_parent_children($db,$actor,null);
    if (!$children) {
        echo '<p>No verified child links yet.</p>';
    } else {
        echo '<ul class="ui-list">';
        foreach ($children as $child) {
            ui_list_row(['title'=>trim($child['firstName'].' '.$child['surName']),
                'detail'=>$child['schoolName'],'status'=>['kind'=>'success','label'=>'Verified'],
                'href'=>$base.'index.php?child='.(int)$child['studentID']]);
        }
        echo '</ul>';
    }
    ui_card_end();
    $pending = school_query($db,'SELECT student_reference FROM pending_student_references WHERE parent_id=?',[$actor])->fetchColumn();
    ui_card_start(['title'=>'Ask to link another child']);
    $reviewCount = (int)school_query($db,"SELECT COUNT(*) FROM parent_link_requests WHERE parentID=? AND status='pending'",[$actor])->fetchColumn();
    if ($reviewCount > 0) {
        echo '<p>A matched request is waiting for Principal review. Access begins only after approval.</p>';
    }
    if ($pending !== false) {
        echo '<p>Request recorded. The school must verify the relationship.</p>';
    } else {
        ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= $token ?>">
            <input type="hidden" name="action" value="relationship">
            <?php ui_field(['id'=>'student_reference','label'=>'School-issued Student ID','maxlength'=>30,'required'=>true]); ?>
            <?php ui_select(['id'=>'relationship','label'=>'Relationship','options'=>array_combine(ACCOUNT_PARENT_RELATIONSHIPS,ACCOUNT_PARENT_RELATIONSHIPS)]); ?>
            <?php ui_button(['label'=>'Send request to school','type'=>'submit']); ?>
        </form>
        <?php
    }
    ui_card_end();
} else {
    ui_card_start(['title'=>'School information']);
    $placement = school_current_period($db,'student',$actor);
    if (!$placement) {
        echo '<p>Your school has not confirmed your placement.</p>';
    } else {
        $school = school_query($db,'SELECT schoolName FROM schooltable WHERE schoolID=?',[$placement['school_id']])->fetchColumn();
        echo '<p>'.bs2_e((string)$school).'</p>';
    }
    ui_card_end();
    ui_card_start(['title'=>'Family access']);
    $candidates = school_query($db,'SELECT DISTINCT u.userID,u.firstName,u.surName FROM parent_link_requests r
        JOIN usertable u ON u.userID=r.parentID AND u.categoryID=? AND u.account_disabled=0 AND u.email_verified=1
        WHERE r.studentID=? AND r.status=? ORDER BY u.surName,u.firstName',[ROLE_PARENT,$actor,'approved'])->fetchAll(PDO::FETCH_ASSOC);
    $verified = array_filter($candidates,static fn(array $person): bool =>
        school_parent_children($db,(int)$person['userID'],$actor) !== []);
    if (!$verified) {
        echo '<p>No verified family accounts have access.</p>';
    } else {
        echo '<ul>';
        foreach ($verified as $person) {
            echo '<li>'.bs2_e(trim($person['firstName'].' '.$person['surName'])).'</li>';
        }
        echo '</ul>';
    }
    ui_card_end();
}
endif;
shell_end();
