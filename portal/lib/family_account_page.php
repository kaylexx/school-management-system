<?php
declare(strict_types=1);

require_once __DIR__.'/account_flow.php';
require_once __DIR__.'/db.php';
require_once __DIR__.'/principal_account.php';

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
$notice = $_SESSION['family_account_saved'] ?? false;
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
            $_SESSION['family_account_saved'] = true;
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
        : ($notice ? [['kind'=>'success','title'=>'Details saved','text'=>'Your changes are in use now.']] : []),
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
<?php ui_card_end(); endif;
shell_end();
