<?php

declare(strict_types=1);

require_once __DIR__ . '/../../lib/admin_accounts.php';
require_once __DIR__ . '/../../lib/academic_setup.php';
require_once __DIR__ . '/../../lib/staff_recovery.php';
require_once __DIR__ . '/../../lib/staff_credential_authority.php';

$viewer = require_role(ROLE_ADMIN);
$db = db();
$actor = $viewer['userID'];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET','HEAD','POST'], true)) {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit;
}
$view = $_GET['view'] ?? 'dashboard';
if (!in_array($view, ['dashboard','users'], true)) {
    http_response_code(404);
    exit;
}
$schools = array_column(academic_subject_schools($db,$actor),'schoolName','schoolID');
$school = isset($_GET['school']) ? auth_positive_id($_GET['school']) : array_key_first($schools);
$scope = $school !== null && isset($schools[$school]);
$query = $_GET['q'] ?? '';
$search = is_string($query) ? substr(trim($query),0,100) : '';
$roleLabels = [ROLE_ADMIN=>'Administrator',ROLE_PRINCIPAL=>'Principal',ROLE_TEACHER=>'Teacher',ROLE_PARENT=>'Parent',ROLE_STUDENT=>'Student'];
$filterRole = auth_positive_id($_GET['role'] ?? null);
if (!isset($roleLabels[$filterRole])) {
    $filterRole = null;
}
$account = $view === 'users' ? auth_positive_id($_GET['account'] ?? null) : null;
if ($view === 'users' && isset($_GET['account']) && $account === null) {
    http_response_code(404);
    exit;
}
$error = null;
if (isset($_GET['school']) && !$scope) {
    http_response_code(403);
}
if ($method === 'POST' && ($_POST['action'] ?? null) === 'invite-teacher') {
    $authority = auth_positive_id($_POST['authority'] ?? null);
    if ($view !== 'users' || !$scope || $authority === null || !account_csrf_valid('admin-staff-invite',$_POST['csrf'] ?? null)) {
        http_response_code(403);
        $error = 'Open an authorized school and enter an approved invitation reference.';
    } else {
        try {
            if (!notify_is_simulated()) {
                throw new SchoolScopeDenied();
            }
            if (!recovery_budget($db,'invitation-issuer:' . $actor,20)) {
                http_response_code(429);
                $error = 'Too many invitations. Try again later.';
            } else {
                $result = staff_issue_authorized_code($db,$actor,$authority,null,(int)$school);
                if ($result['state'] !== 'simulated') {
                    throw new RuntimeException('Simulated delivery unavailable.');
                }
                $_SESSION['admin_account_notice'] = 'Teacher invitation created. Test email delivery was simulated.';
                header('Location: accounts.php?view=users&school=' . $school,true,303);
                exit;
            }
        } catch (SchoolScopeDenied) {
            http_response_code(403);
            $error = 'This approved invitation reference is unavailable.';
        } catch (Throwable) {
            error_log('[admin accounts] Teacher invitation could not be completed.');
            http_response_code(503);
            $error = 'The invitation could not be completed. Try again later.';
        }
    }
} else if ($method === 'POST' && ($_POST['action'] ?? null) === 'invite-principal') {
    $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
    $first = is_string($_POST['first_name'] ?? null) ? trim($_POST['first_name']) : '';
    $last = is_string($_POST['last_name'] ?? null) ? trim($_POST['last_name']) : '';
    if ($view !== 'users' || !$scope || !account_csrf_valid('admin-staff-invite',$_POST['csrf'] ?? null)) {
        http_response_code(403);
        $error = 'Open an authorized school and try again.';
    } elseif (!notify_is_simulated()) {
        http_response_code(503);
        $error = 'Invitations are unavailable in this environment.';
    } elseif (!str_ends_with($email,'@example.test') || strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL)
        || $first==='' || $last==='' || mb_strlen($first)>50 || mb_strlen($last)>50) {
        http_response_code(422);
        $error = 'Enter a valid fictional email address and both names.';
    } else {
        try {
            if (!recovery_budget($db,'invitation-issuer:' . $actor,20)) {
                http_response_code(429);
                $error = 'Too many invitations. Try again later.';
            } else {
                staff_invite_principal($db,$actor,(int)$school,$email,$first,$last);
                $_SESSION['admin_account_notice'] = 'Invitation created. Test email delivery was simulated.';
                header('Location: accounts.php?view=users&school=' . $school,true,303);
                exit;
            }
        } catch (SchoolScopeDenied) {
            http_response_code(403);
            $error = 'An invitation cannot be created for this address and school.';
        } catch (Throwable) {
            error_log('[admin accounts] Invitation could not be completed.');
            http_response_code(503);
            $error = 'The invitation could not be completed. Try again later.';
        }
    }
} elseif ($method === 'POST') {
    $target = auth_positive_id($_POST['target'] ?? null);
    $action = $_POST['action'] ?? null;
    $reason = $_POST['reason'] ?? null;
    if ($view !== 'users' || !$scope || $target === null || !is_string($reason)
        || !in_array($action,['disable','enable'],true) || !account_csrf_valid('admin-account-status',$_POST['csrf'] ?? null)) {
        http_response_code(403);
        $error = 'Open an authorized school and try again.';
    } else {
        try {
            admin_change_principal_status($db,$actor,(int)$school,$target,$action==='disable',$reason);
            $_SESSION['admin_account_notice'] = 'Account status updated.';
            header('Location: accounts.php?view=users&school=' . $school,true,303);
            exit;
        } catch (SchoolScopeDenied) {
            http_response_code(403);
            $error = 'You do not have permission to change this account.';
        } catch (SchoolStateConflict $issue) {
            http_response_code(409);
            $error = $issue->getMessage();
        } catch (Throwable) {
            error_log('[admin accounts] Status update failed.');
            http_response_code(503);
            $error = 'The change could not be saved. Try again later.';
        }
    }
}
$rows = []; $loadFailed = false;
if ($scope) {
    try {
        $rows = $view === 'users'
            ? admin_managed_accounts($db,$actor,(int)$school,$account === null ? $search : '',$account === null ? $filterRole : null,false,$account)
            : array_column(admin_managed_accounts($db,$actor,(int)$school,'',null,true),'total','categoryID');
    } catch (SchoolScopeDenied) {
        http_response_code(403);
        $scope = false;
    } catch (PDOException) {
        http_response_code(503);
        $loadFailed = true;
        error_log('[admin accounts] School directory unavailable.');
    }
}
if ($account !== null && !$rows && $scope && !$loadFailed && $error === null) {
    http_response_code(404);
}
define('BS2_TEMPLATE',true);
require dirname(__DIR__,3) . '/templates/shell/app.php';
$base = bs2_url('portal/v2/admin/accounts.php');
$schoolQuery = $scope ? '&school=' . $school : '';
$url = $base . '?view=' . $view . $schoolQuery;
$notice = $_SESSION['admin_account_notice'] ?? null;
unset($_SESSION['admin_account_notice']);
shell_start([
    'title'=>$account !== null ? 'Account details' : ($view==='users' ? 'Users' : 'Administrator dashboard'),
    'portal'=>'admin',
    'person'=>['name'=>trim($viewer['firstName'].' '.$viewer['surName']) ?: 'Account','role_label'=>'Administrator','school_label'=>null],
    'nav'=>[['label'=>'Administration','items'=>[
        ['label'=>'Dashboard','href'=>$base.'?view=dashboard'.$schoolQuery,'icon'=>'home','current'=>$view==='dashboard'],
        ['label'=>'Users','href'=>$base.'?view=users'.$schoolQuery,'icon'=>'people','current'=>$view==='users'],
        ['label'=>'Schools','href'=>bs2_url('portal/v2/admin/academic-setup.php?view=schools'),'icon'=>'school'],
        ['label'=>'Change password','href'=>bs2_url('portal/v2/admin/change-password.php'),'icon'=>'lock'],
    ]]],
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
    'alerts'=>$error ? [['kind'=>'error','title'=>'Account status','text'=>$error]]
        : (is_string($notice) ? [['kind'=>'success','title'=>'Account status','text'=>$notice]] : []),
]);
?>
<link rel="stylesheet" href="<?= bs2_e(bs2_url('portal/v2/admin/academic-setup.css')) ?>">
<section class="academic-panel academic-editor">
  <form method="get" action="<?= bs2_e($base) ?>">
    <input type="hidden" name="view" value="<?= bs2_e($view) ?>">
    <label for="admin-school">School</label>
    <select name="school" id="admin-school" required>
      <option value="">Choose an authorized school</option>
      <?php foreach ($schools as $id=>$name) { ?>
        <option value="<?= bs2_e((string)$id) ?>" <?= $scope && (int)$id===(int)$school ? 'selected' : '' ?>><?= bs2_e($name) ?></option>
      <?php } ?>
    </select>
    <?php if ($view === 'users') { ?>
      <label for="admin-role">Role</label>
      <select name="role" id="admin-role">
        <option value="">All supported roles</option>
        <?php foreach ($roleLabels as $id=>$label) { ?>
          <option value="<?= $id ?>" <?= $filterRole===$id ? 'selected' : '' ?>><?= bs2_e($label) ?></option>
        <?php } ?>
      </select>
      <label for="admin-search">Search by name or email</label>
      <input type="search" name="q" id="admin-search" value="<?= bs2_e($search) ?>" maxlength="100">
    <?php } ?>
    <?php ui_button(['label'=>$view==='users' ? 'Search' : 'Open school','type'=>'submit']); ?>
  </form>
</section>
<?php if (!$scope) { ?>
  <section class="academic-panel"><h2>No verified school selected</h2><p>Select a school covered by your verified grants.</p></section>
<?php } elseif ($view === 'dashboard') { ?>
  <section class="academic-panel">
    <h2><?= bs2_e($schools[$school]) ?></h2>
    <h3>Accounts with verified school relationships</h3>
    <dl>
      <?php foreach ($roleLabels as $id=>$label) { ?>
        <dt><?= bs2_e($label) ?></dt>
        <dd><?= $loadFailed ? 'Not available' : (int)($rows[$id] ?? 0) ?></dd>
      <?php } ?>
    </dl>
    <h3>School workflows</h3>
    <ul>
      <li><a href="<?= bs2_e($base . '?view=users' . $schoolQuery) ?>">Manage school accounts</a></li>
      <li><a href="<?= bs2_e(bs2_url('portal/v2/admin/academic-setup.php?view=schools' . $schoolQuery)) ?>">School settings and grading scales</a></li>
      <li><a href="<?= bs2_e(bs2_url('portal/v2/admin/academic-setup.php?view=years' . $schoolQuery)) ?>">School years and terms</a></li>
      <li><a href="<?= bs2_e(bs2_url('portal/v2/admin/academic-setup.php?view=classes' . $schoolQuery)) ?>">Grades and classes</a></li>
    </ul>
  </section>
<?php } else { ?>
  <section class="academic-panel">
    <?php if ($account !== null) { ?>
      <p><a href="<?= bs2_e($url) ?>">Back to users</a></p>
      <h2>Verified account</h2>
    <?php } else { ?>
      <h2>Verified school accounts</h2>
      <?php if (notify_is_simulated()) { ?>
        <details>
          <summary>Invite a Teacher</summary>
          <form method="post" action="<?= bs2_e($url) ?>">
            <?php ui_csrf_input('csrf',account_csrf_token('admin-staff-invite')); ?>
            <input type="hidden" name="action" value="invite-teacher">
            <p>Use the activation reference approved by two district officers. School assignment is handled separately.</p>
            <?php ui_field(['id'=>'authority','label'=>'Approved activation reference','type'=>'text','inputmode'=>'numeric','required'=>true]); ?>
            <?php ui_button(['label'=>'Send teacher invitation','type'=>'submit']); ?>
          </form>
        </details>
        <details>
          <summary>Invite a Principal</summary>
          <form method="post" action="<?= bs2_e($url) ?>">
            <?php ui_csrf_input('csrf',account_csrf_token('admin-staff-invite')); ?>
            <input type="hidden" name="action" value="invite-principal">
            <p>School: <?= bs2_e($schools[$school]) ?>. Use a fictional email address.</p>
            <?php ui_field(['id'=>'first_name','label'=>'First name','type'=>'text','autocomplete'=>'given-name','required'=>true]); ?>
            <?php ui_field(['id'=>'last_name','label'=>'Last name','type'=>'text','autocomplete'=>'family-name','required'=>true]); ?>
            <?php ui_field(['id'=>'email','label'=>'Email address','type'=>'email','autocomplete'=>'email','required'=>true]); ?>
            <?php ui_button(['label'=>'Send invitation','type'=>'submit']); ?>
          </form>
        </details>
      <?php } ?>
    <?php } ?>
    <?php if ($account === null) { ?><p>Showing up to 100 matches. Use search to find a specific account.</p><?php } ?>
    <?php if ($loadFailed) { ?><p>User list not available. Try again later.</p><?php } elseif (!$rows) { ?><p>No matching accounts.</p><?php } ?>
    <?php foreach ($rows as $row) {
        $principal = (int)$row['categoryID'] === ROLE_PRINCIPAL;
        $disabled = (bool)$row['account_disabled'];
        $name = trim($row['firstName'].' '.$row['surName']);
        $target = (int)$row['userID'];
        ?>
      <article class="academic-panel">
        <h3><?php if ($account === null) { ?>
          <a href="<?= bs2_e($url . '&account=' . $target) ?>"><?= bs2_e($name) ?></a>
        <?php } else { echo bs2_e($name); } ?></h3>
        <p><?= bs2_e($row['email']) ?> &middot; <?= bs2_e($roleLabels[(int)$row['categoryID']]) ?> &middot; <?= $disabled ? 'Disabled' : 'Active' ?></p>
        <?php if ($principal) { ?>
          <details>
            <summary><?= $disabled ? 'Restore access' : 'Disable access' ?> for <?= bs2_e($name) ?></summary>
            <form method="post" action="<?= bs2_e($url) ?>">
              <?php ui_csrf_input('csrf',account_csrf_token('admin-account-status')); ?>
              <input type="hidden" name="target" value="<?= $target ?>">
              <input type="hidden" name="action" value="<?= $disabled ? 'enable' : 'disable' ?>">
              <p><?= $disabled ? 'Restoring access allows this account to sign in again.' : 'Disabling access signs the account out on all devices.' ?></p>
              <label for="reason-<?= $target ?>">Reason</label>
              <select id="reason-<?= $target ?>" name="reason" required>
                <option value="">Choose a reason</option>
                <?php foreach ($disabled ? ['approved_restore'=>'Approved restoration'] : ['left_school'=>'Left the school','duty_ended'=>'Assignment ended','approved_hold'=>'Approved hold'] as $value=>$label) { ?>
                  <option value="<?= bs2_e($value) ?>"><?= bs2_e($label) ?></option>
                <?php } ?>
              </select>
              <?php ui_button(['label'=>$disabled ? 'Restore access' : 'Disable access','type'=>'submit']); ?>
            </form>
          </details>
        <?php } ?>
      </article>
    <?php } ?>
  </section>
<?php }
shell_end();
