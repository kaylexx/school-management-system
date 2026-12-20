<?php

declare(strict_types=1);

require_once __DIR__ . '/../../lib/admin_accounts.php';
require_once __DIR__ . '/../../lib/academic_setup.php';
require_once __DIR__ . '/../../lib/staff_recovery.php';
require_once __DIR__ . '/../../lib/staff_credential_authority.php';
require_once __DIR__ . '/../../lib/teacher_invitation_request.php';
require_once __DIR__ . '/../../lib/staff_school.php';
require_once __DIR__ . '/../../lib/admin_family_reconciliation.php';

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
$disabledOnly = ($_GET['status_filter'] ?? null) === 'disabled' ? true : null;
$account = $view === 'users' ? auth_positive_id($_GET['account'] ?? null) : null;
if ($view === 'users' && isset($_GET['account']) && $account === null) {
    http_response_code(404);
    exit;
}
$error = null;
$assistedCode = null;
if (isset($_GET['school']) && !$scope) {
    http_response_code(403);
}
if ($method === 'POST' && ($_POST['action'] ?? null) === 'assisted-recovery') {
    try {
        $approval = auth_positive_id($_POST['authority'] ?? null);
        if ($view !== 'users' || !$scope || !$account || !$approval || ($_POST['confirm'] ?? null) !== '1'
            || !account_csrf_valid('admin-assisted-recovery',$_POST['csrf'] ?? null)
            || !recovery_budget($db,'assisted-recovery-admin:'.(int)$actor,10)) {
            throw new SchoolScopeDenied();
        }
        $result = staff_issue_authorized_code($db,(int)$actor,$approval,assisted:['school'=>(int)$school,'target'=>$account]);
        $assistedCode = $result['code'];
        header('Cache-Control: private, no-store');
    } catch (SchoolScopeDenied) {
        http_response_code(403);
        $error = 'This approved recovery request is unavailable.';
    } catch (Throwable) {
        http_response_code(503);
        $error = 'Recovery could not be initiated.';
        error_log('[admin accounts] Assisted recovery unavailable.');
    }
} else if ($method === 'POST' && ($_POST['action'] ?? null) === 'reconcile-student-reference') {
    try {
        if ($view !== 'users' || !$scope || $account === null || !account_csrf_valid('admin-reference-reconcile',$_POST['csrf'] ?? null)) {
            throw new SchoolScopeDenied();
        }
        $parent = auth_positive_id($_POST['parent'] ?? null);
        $reference = account_student_reference($_POST['student_reference'] ?? null);
        if (!$parent || $reference === null) {
            throw new InvalidArgumentException('Enter the Parent account reference and the original Student ID.');
        }
        admin_reconcile_student_reference($db,(int)$actor,(int)$school,$parent,$account,$reference,academic_approval_reference($_POST));
        $_SESSION['admin_account_notice'] = 'Reference matched. The relationship is pending Principal review.';
        header('Location: accounts.php?view=users&school='.$school.'&account='.$account,true,303);
        exit;
    } catch (SchoolScopeDenied) {
        http_response_code(403);
        $error = 'This request is unavailable for the selected school and student.';
    } catch (InvalidArgumentException | SchoolStateConflict $issue) {
        http_response_code(422);
        $error = $issue->getMessage();
    } catch (Throwable) {
        http_response_code(503);
        $error = 'The reference could not be matched.';
        error_log('[admin accounts] Student reference reconciliation failed.');
    }
} else if ($method === 'POST' && in_array($_POST['action'] ?? null,['confirm-membership','end-membership','decline-teacher-request'],true)) {
    $action = $_POST['action'];
    try {
        if ($view !== 'users' || !$scope || !account_csrf_valid('admin-staff-invite',$_POST['csrf'] ?? null)) {
            throw new SchoolScopeDenied();
        }
        if ($action === 'end-membership') {
            $membership = auth_positive_id($_POST['membership'] ?? null);
            if (!$account || !$membership) {
                throw new SchoolScopeDenied();
            }
            end_teacher_school_membership($db,$actor,(int)$school,$account,$membership,academic_date($_POST,'end'),academic_approval_reference($_POST));
            $_SESSION['admin_account_notice'] = 'Verified Teacher school membership end saved.';
        } elseif ($action === 'confirm-membership') {
            $teacher = auth_positive_id($_POST['teacher'] ?? null);
            $start = academic_date($_POST,'start');
            $end = ($_POST['end'] ?? '') === '' ? null : academic_date($_POST,'end');
            if (!$teacher) {
                throw new InvalidArgumentException('Enter the verified Teacher account reference.');
            }
            confirm_teacher_school_membership($db,$actor,(int)$school,$teacher,$start,$end,academic_approval_reference($_POST));
            $_SESSION['admin_account_notice'] = 'Verified Teacher school membership saved.';
        } else {
            $request = auth_positive_id($_POST['teacher_request'] ?? null);
            if (!$request) {
                throw new InvalidArgumentException('Choose a pending request.');
            }
            teacher_invitation_decline($db,$actor,(int)$school,$request);
            $_SESSION['admin_account_notice'] = 'Teacher request declined.';
        }
        header('Location: accounts.php?view=users&school='.$school,true,303);
        exit;
    } catch (SchoolScopeDenied) {
        http_response_code(403);
        $error = 'The account or school is unavailable for this action.';
    } catch (InvalidArgumentException | SchoolStateConflict $issue) {
        http_response_code(422);
        $error = $issue->getMessage();
    } catch (Throwable) {
        http_response_code(503);
        $error = 'The staff change could not be saved.';
        error_log('[admin accounts] Staff action failed.');
    }
} else if ($method === 'POST' && ($_POST['action'] ?? null) === 'edit-contact') {
    if ($view !== 'users' || !$scope || $account === null || !account_csrf_valid('admin-contact-edit',$_POST['csrf'] ?? null)) {
        http_response_code(403);
        $error = 'Open an authorized account and try again.';
    } else {
        try {
            $changed = admin_edit_school_contact($db,$actor,(int)$school,$account,
                $_POST['first_name'] ?? null,$_POST['last_name'] ?? null,$_POST['phone'] ?? null);
            $_SESSION['admin_account_notice'] = $changed ? 'Contact details saved.' : 'No contact details changed.';
            header('Location: accounts.php?view=users&school=' . $school . '&account=' . $account,true,303);
            exit;
        } catch (SchoolScopeDenied) {
            http_response_code(403);
            $error = 'You do not have permission to edit this account.';
        } catch (InvalidArgumentException $issue) {
            http_response_code(422);
            $error = $issue->getMessage();
        } catch (Throwable) {
            error_log('[admin accounts] Contact update failed.');
            http_response_code(503);
            $error = 'Contact details could not be saved.';
        }
    }
} else if ($method === 'POST' && ($_POST['action'] ?? null) === 'invite-teacher') {
    $authority = auth_positive_id($_POST['authority'] ?? null);
    $requestId = auth_positive_id($_POST['teacher_request'] ?? null);
    $invalidRequest = ($_POST['teacher_request'] ?? '') !== '' && $requestId === null;
    if ($view !== 'users' || !$scope || $authority === null || $invalidRequest || !account_csrf_valid('admin-staff-invite',$_POST['csrf'] ?? null)) {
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
                $result = staff_issue_authorized_code($db,$actor,$authority,null,(int)$school,$requestId,$_POST);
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
        } catch (InvalidArgumentException $issue) {
            http_response_code(422);
            $error = $issue->getMessage();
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
                staff_invite_principal($db,$actor,(int)$school,$email,$first,$last,null,$_POST);
                $_SESSION['admin_account_notice'] = 'Invitation created. Test email delivery was simulated.';
                header('Location: accounts.php?view=users&school=' . $school,true,303);
                exit;
            }
        } catch (SchoolScopeDenied) {
            http_response_code(403);
            $error = 'An invitation cannot be created for this address and school.';
        } catch (InvalidArgumentException $issue) {
            http_response_code(422);
            $error = $issue->getMessage();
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
    if ($view !== 'users' || !$scope || $target === null || $account !== $target || !is_string($reason)
        || !in_array($action,['disable','enable'],true) || !account_csrf_valid('admin-account-status',$_POST['csrf'] ?? null)) {
        http_response_code(403);
        $error = 'Open an authorized school and try again.';
    } else {
        try {
            admin_change_school_account_status($db,$actor,(int)$school,$target,$action==='disable',$reason);
            $_SESSION['admin_account_notice'] = 'Account status updated.';
            header('Location: accounts.php?view=users&school=' . $school . '&account=' . $target,true,303);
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
$rows = [];
$linkedStudents = [];
$loadFailed = false;
$total = 0;
$dashboard = null;
$currentPage = 1;
$lastPage = 1;
if ($scope) {
    try {
        if ($view === 'dashboard') {
            $dashboard = admin_dashboard_summary($db,$actor);
            $rows = $dashboard['counts'];
        } elseif ($account !== null) {
            [$rows,$linkedStudents] = school_transaction($db,[$actor,$account],static function () use ($db,$actor,$school,$account): array {
                $record = admin_managed_accounts($db,$actor,(int)$school,'',null,false,$account);
                $links = (int)($record[0]['categoryID'] ?? 0) === ROLE_PARENT
                    ? school_parent_children($db,$account,null,(int)$school)
                    : [];
                return [$record,$links];
            });
        } else {
            $totals = admin_managed_accounts($db,$actor,(int)$school,$search,$filterRole,true,disabled:$disabledOnly);
            $total = (int)array_sum(array_column($totals,'total'));
            $lastPage = max(1,(int)ceil($total/ADMIN_USERS_PAGE_SIZE));
            $currentPage = min($lastPage,auth_positive_id($_GET['page'] ?? null) ?? 1);
            $rows = admin_managed_accounts($db,$actor,(int)$school,$search,$filterRole,false,null,$currentPage,disabled:$disabledOnly);
        }
    } catch (SchoolScopeDenied) {
        $rows = [];
        $linkedStudents = [];
        if ($account === null) {
            http_response_code(403);
            $scope = false;
        }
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
require_once __DIR__.'/../../lib/admin_navigation.php';
shell_start([
    'title'=>$account !== null ? 'Account details' : ($view==='users' ? 'Users' : 'Dashboard'),
    'portal'=>'admin',
    'person'=>['name'=>trim($viewer['firstName'].' '.$viewer['surName']) ?: 'Account','role_label'=>'Administrator','school_label'=>null],
    'nav'=>admin_portal_navigation($view,$scope ? (int)$school : null),
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
    'header'=>[
        'description'=>$view === 'dashboard' ? 'Schools and accounts' : ($scope ? $schools[$school] : null),
        'actions'=>$view === 'users' && $account === null && $scope && notify_is_simulated()
            ? [['label'=>'Invite staff','href'=>$url . '&invite=1','variant'=>'primary']] : [],
    ],
    'alerts'=>$error ? [['kind'=>'error','title'=>'Account status','text'=>$error]]
        : (is_string($notice) ? [['kind'=>'success','title'=>'Account status','text'=>$notice]] : []),
]);
?>
<link rel="stylesheet" href="<?= bs2_e(bs2_url('portal/v2/admin/academic-setup.css')) ?>">
<section class="academic-panel" aria-label="School and account filters">
  <form method="get" action="<?= bs2_e($base) ?>" class="academic-toolbar">
    <input type="hidden" name="view" value="<?= bs2_e($view) ?>">
    <?php if ($view === 'users') {
        ui_field(['id'=>'admin-search','name'=>'q','label'=>'Search users','type'=>'search',
            'placeholder'=>'Name or email','value'=>$search,'maxlength'=>100]);
        ui_select(['id'=>'admin-role','name'=>'role','label'=>'Role','options'=>[''=>'All roles']+$roleLabels,
            'selected'=>$filterRole === null ? '' : (string)$filterRole]);
    } ?>
    <?php if ($view === 'users' && $disabledOnly): ?>
        <input type="hidden" name="status_filter" value="disabled">
        <?php ui_link_button(['href'=>$base.'?view=users'.$schoolQuery,'label'=>'Show all accounts','variant'=>'secondary']); ?>
    <?php endif; ?>
    <?php ui_select(['id'=>'admin-school','name'=>'school','label'=>'School','required'=>true,
        'options'=>[''=>'Choose an authorized school']+$schools,'selected'=>$scope ? (string)$school : '']); ?>
    <?php ui_button(['label'=>$view==='users' ? 'Apply filters' : 'Open school','type'=>'submit','variant'=>'secondary']); ?>
  </form>
</section>
<?php if (!$scope) { ?>
  <section class="academic-panel"><h2>No verified school selected</h2><p>Select a school covered by your verified grants.</p></section>
<?php } elseif ($view === 'dashboard') { ?>
  <section aria-label="Account and school totals" class="admin-metric-grid">
    <?php
    $metrics = [
        ['Schools',$dashboard['schools'] ?? count($schools),'Covered by your verified grants'],
        ['Staff accounts',array_sum(array_intersect_key($rows,array_flip([ROLE_ADMIN,ROLE_PRINCIPAL,ROLE_TEACHER]))),'Administrators, principals and teachers'],
        ['Family accounts',(int)($rows[ROLE_PARENT] ?? 0),'Verified parent relationships'],
        ['Student accounts',(int)($rows[ROLE_STUDENT] ?? 0),'Verified student placements'],
    ];
    foreach ($metrics as [$label,$value,$description]) { ?>
      <article class="academic-panel admin-metric">
        <h2><?= bs2_e($label) ?></h2>
        <p class="admin-metric__value"><?= $loadFailed && $label !== 'Schools' ? 'Not available' : $value ?></p>
        <p><?= bs2_e($description) ?></p>
      </article>
    <?php } ?>
  </section>
  <div class="admin-dashboard-details">
  <section class="academic-panel">
    <h2>Needs attention</h2>
    <?php if ($dashboard === null) { ?>
      <p>Counts are unavailable. Users and Schools are still available.</p>
      <?php ui_link_button(['label'=>'Try again','href'=>$base.'?view=dashboard'.$schoolQuery,'variant'=>'secondary']); ?>
    <?php } elseif ($dashboard['missing'] === []) { ?>
      <p>All schools have an active Principal with a verified assignment.</p>
    <?php } else { ?>
      <ul><?php foreach ($dashboard['missing'] as $id=>$name) { ?>
        <li><a href="<?= bs2_e(bs2_url('portal/v2/admin/academic-setup.php?view=schools&school='.(int)$id)) ?>"><?= bs2_e($name) ?></a>
          <?php ui_status(['kind'=>'warning','label'=>'Needs a Principal']); ?></li>
      <?php } ?></ul>
    <?php } ?>
    <?php
    try {
        $disabledAccounts = admin_managed_accounts($db,$actor,(int)$school,page:1,disabled:true);
        if ($disabledAccounts) {
            echo '<h3>Turned-off accounts at '.bs2_e($schools[$school]).'</h3><ul>';
            foreach (array_slice($disabledAccounts,0,3) as $disabledAccount) {
                echo '<li><a href="'.bs2_e($base.'?view=users'.$schoolQuery.'&account='.(int)$disabledAccount['userID']).'">'
                    .bs2_e(trim($disabledAccount['firstName'].' '.$disabledAccount['surName'])).'</a></li>';
            }
            echo '</ul>';
            ui_link_button(['href'=>$base.'?view=users'.$schoolQuery.'&status_filter=disabled',
                'label'=>'View turned-off accounts','variant'=>'secondary']);
        }
        $attention = array_slice(teacher_invitation_pending($db,$actor,(int)$school),0,3);
        if ($attention) {
            echo '<h3>Teacher invitation requests</h3><ul>';
            foreach ($attention as $request) {
                echo '<li>'.bs2_e(trim($request['first_name'].' '.$request['last_name'])).' ? Pending district review</li>';
            }
            echo '</ul>';
            ui_link_button(['href'=>$base.'?view=users'.$schoolQuery.'&invite=1','label'=>'Review invitation requests','variant'=>'secondary']);
        } elseif ($dashboard !== null && $dashboard['missing'] === []) {
            echo '<p>No teacher invitation requests need review.</p>';
        }
    } catch (Throwable) {
        echo '<p>Teacher invitation requests could not be loaded.</p>';
        error_log('[Administrator dashboard] Invitation queue unavailable.');
    }
    ?>
</section>
<section class="academic-panel">
    <h3>School workflows</h3>
    <ul>
      <li><a href="<?= bs2_e($base . '?view=users' . $schoolQuery) ?>">Manage school accounts</a></li>
      <li><a href="<?= bs2_e(bs2_url('portal/v2/admin/academic-setup.php?view=schools' . $schoolQuery)) ?>">School settings and grading scales</a></li>
      <li><a href="<?= bs2_e(bs2_url('portal/v2/admin/academic-setup.php?view=years' . $schoolQuery)) ?>">School years and terms</a></li>
      <li><a href="<?= bs2_e(bs2_url('portal/v2/admin/academic-setup.php?view=classes' . $schoolQuery)) ?>">Grades and classes</a></li>
      <li><a href="<?= bs2_e(bs2_url('portal/v2/admin/reports.php?school='.(int)$school)) ?>">District publication activity</a></li>
    </ul>
  </section>
  </div>
<?php } else { ?>
  <section class="academic-panel">
    <?php if ($account !== null) { ?>
      <p><a href="<?= bs2_e($url) ?>">Back to users</a></p>
      <h2>Verified account</h2>
    <?php } else { ?>
      <h2>Verified school accounts</h2>
      <?php if ($scope): ?>
        <details>
          <summary>Confirm Teacher school membership</summary>
          <form method="post" action="<?= bs2_e($url) ?>">
            <?php ui_csrf_input('csrf',account_csrf_token('admin-staff-invite')); ?>
            <input type="hidden" name="action" value="confirm-membership">
            <p>Use the independently verified district staffing record for this school.</p>
            <?php ui_field(['id'=>'teacher-membership-id','name'=>'teacher','label'=>'Verified Teacher account reference','required'=>true]); ?>
            <label>Starts on <input id="membership-start" name="start" type="date" required></label>
            <label>Ends before <input id="membership-end" name="end" type="date"></label>
            <?php ui_field(['id'=>'membership-reference','name'=>'approval','label'=>'Staffing evidence reference','required'=>true]); ?>
            <?php ui_button(['label'=>'Confirm school membership','type'=>'submit']); ?>
          </form>
        </details>
      <?php endif; ?>
      <?php if (notify_is_simulated() && ($_GET['invite'] ?? null) === '1') { ?>
        <dialog open class="academic-panel academic-editor academic-dialog" aria-labelledby="invite-staff-title"
          data-academic-dialog-dismiss="<?= bs2_e($url) ?>">
        <h3 id="invite-staff-title">Invite staff</h3>
        <?php if ($error !== null) { ui_alert(['kind'=>'error','title'=>'Invitation','text'=>$error]); } ?>
        <details>
          <summary>Invite a Teacher</summary>
          <form method="post" action="<?= bs2_e($url . '&invite=1') ?>">
            <?php ui_csrf_input('csrf',account_csrf_token('admin-staff-invite')); ?>
            <input type="hidden" name="action" value="invite-teacher">
            <p>Use the activation reference approved by two district officers. School assignment is handled separately.</p>
            <?php
            $requests = [''=>'No Principal request'];
            foreach (teacher_invitation_pending($db,$actor,(int)$school) as $pending) {
                $requests[(int)$pending['request_id']] = $pending['first_name'] . ' ' . $pending['last_name'] . ' ? ' . $pending['email'];
            }
            ui_select(['id'=>'teacher-request','name'=>'teacher_request','label'=>'Principal request','options'=>$requests]);
            ?>
            <?php ui_field(['id'=>'authority','label'=>'Approved activation reference','type'=>'text','inputmode'=>'numeric','required'=>true]); ?>
            <?php ui_field(['id'=>'teacher-middle-name','name'=>'middle_name','label'=>'Middle name (optional)','maxlength'=>50]); ?>
            <?php ui_field(['id'=>'teacher-phone','name'=>'phone','label'=>'Fictional phone (optional)','type'=>'tel']); ?>
            <?php ui_button(['label'=>'Send teacher invitation','type'=>'submit']); ?>
          </form>
          <?php if (count($requests)>1) { ?>
            <form method="post" action="<?= bs2_e($url . '&invite=1') ?>">
              <?php ui_csrf_input('csrf',account_csrf_token('admin-staff-invite')); ?>
              <input type="hidden" name="action" value="decline-teacher-request">
              <?php ui_select(['id'=>'decline-teacher-request','name'=>'teacher_request','label'=>'Pending request to decline',
                  'options'=>[''=>'Choose a pending request']+array_diff_key($requests,[''=>true]),'required'=>true]); ?>
              <?php ui_button(['label'=>'Decline request','type'=>'submit','variant'=>'secondary']); ?>
            </form>
          <?php } ?>
        </details>
        <details>
          <summary>Invite a Principal</summary>
          <form method="post" action="<?= bs2_e($url . '&invite=1') ?>">
            <?php ui_csrf_input('csrf',account_csrf_token('admin-staff-invite')); ?>
            <input type="hidden" name="action" value="invite-principal">
            <p>School: <?= bs2_e($schools[$school]) ?>. Use a fictional email address.</p>
            <?php ui_field(['id'=>'first_name','label'=>'First name','type'=>'text','autocomplete'=>'given-name','required'=>true]); ?>
            <?php ui_field(['id'=>'last_name','label'=>'Last name','type'=>'text','autocomplete'=>'family-name','required'=>true]); ?>
            <?php ui_field(['id'=>'email','label'=>'Email address','type'=>'email','autocomplete'=>'email','required'=>true]); ?>
            <?php ui_field(['id'=>'principal-middle-name','name'=>'middle_name','label'=>'Middle name (optional)','maxlength'=>50]); ?>
            <?php ui_field(['id'=>'principal-phone','name'=>'phone','label'=>'Fictional phone (optional)','type'=>'tel']); ?>
            <?php ui_button(['label'=>'Send invitation','type'=>'submit']); ?>
          </form>
        </details>
        <?php ui_link_button(['label'=>'Cancel','href'=>$url,'variant'=>'secondary']); ?>
        </dialog>
        <script src="<?= bs2_e(bs2_url('portal/v2/admin/academic-setup.js')) ?>" defer></script>
      <?php } ?>
    <?php } ?>
    <?php if ($loadFailed) { ?>
      <?php ui_state(['kind'=>'error','title'=>'User list not available','text'=>'Try again in a few minutes.','action'=>['href'=>$url,'label'=>'Try again']]); ?>
    <?php } elseif (!$rows) { ?>
      <?php ui_state(['kind'=>$account === null ? 'empty' : 'denied',
          'title'=>$account === null ? 'No account matches' : 'You cannot open this account',
          'text'=>$account === null ? 'Check the spelling or clear the filters.' : 'It may not exist, or your account may not have access.',
          'action'=>['href'=>$url,'label'=>$account === null ? 'Clear filters' : 'Back to users']]); ?>
    <?php } elseif ($account === null) { ?>
      <div class="academic-table-wrap">
        <table class="academic-table" aria-label="Verified school accounts" role="table">
          <thead role="rowgroup"><tr role="row"><th scope="col">Name</th><th scope="col">Role</th>
            <th scope="col">School</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
          <tbody role="rowgroup">
          <?php foreach ($rows as $row) {
              $name = trim($row['firstName'].' '.$row['surName']);
              $disabled = (bool)$row['account_disabled'];
              ?>
            <tr role="row">
              <th scope="row" role="rowheader"><?= bs2_e($name) ?><small><?= bs2_e($row['email']) ?></small></th>
              <td role="cell" data-label="Role"><?= bs2_e($roleLabels[(int)$row['categoryID']]) ?></td>
              <td role="cell" data-label="School"><?= bs2_e($schools[$school]) ?></td>
              <td role="cell" data-label="Status"><?php ui_status(['kind'=>$disabled ? 'neutral' : (!(bool)$row['email_verified'] ? 'warning' : 'success'),
                  'label'=>$disabled ? 'Turned off' : (!(bool)$row['email_verified'] ? 'Verification pending' : 'Active')]); ?></td>
              <td role="cell" data-label="Actions"><a href="<?= bs2_e($url . '&account=' . (int)$row['userID']) ?>"
                aria-label="<?= bs2_e('Open ' . $name) ?>">Open</a></td>
            </tr>
          <?php } ?>
          </tbody>
        </table>
      </div>
      <nav aria-label="User directory pages">
        <p>Showing <?= ($currentPage-1)*ADMIN_USERS_PAGE_SIZE+1 ?>&ndash;<?= ($currentPage-1)*ADMIN_USERS_PAGE_SIZE+count($rows) ?>
          of <?= $total ?> <?= $total === 1 ? 'account' : 'accounts' ?></p>
        <?php $pageUrl = $url . ($disabledOnly ? '&status_filter=disabled' : '') . ($search !== '' ? '&q=' . rawurlencode($search) : '') . ($filterRole === null ? '' : '&role=' . $filterRole); ?>
        <?php if ($currentPage > 1) {
            ui_link_button(['label'=>'Previous page','href'=>$pageUrl . '&page=' . ($currentPage-1),'variant'=>'secondary']);
        } ?>
        <?php if ($currentPage < $lastPage) {
            ui_link_button(['label'=>'Next page','href'=>$pageUrl . '&page=' . ($currentPage+1),'variant'=>'secondary']);
        } ?>
      </nav>
    <?php } else { foreach ($rows as $row) {
        $canEditContact = in_array((int)$row['categoryID'],[ROLE_PRINCIPAL,ROLE_STUDENT,ROLE_TEACHER],true);
        $canManageStatus = $canEditContact || in_array((int)$row['categoryID'],[ROLE_PARENT,ROLE_TEACHER],true) || ((int)$row['categoryID'] === ROLE_ADMIN && (int)$row['userID'] !== $actor);
        $disabled = (bool)$row['account_disabled'];
        $name = trim($row['firstName'].' '.$row['surName']);
        $target = (int)$row['userID'];
        ?>
      <article class="academic-panel">
        <h3><?= bs2_e($name) ?></h3>
        <p><?= bs2_e($row['email']) ?> &middot; <?= bs2_e($roleLabels[(int)$row['categoryID']]) ?> &middot; <?= $disabled ? 'Turned off' : (!(bool)$row['email_verified'] ? 'Verification pending' : 'Active') ?></p>
        <?php if ((int)$row['categoryID'] === ROLE_PARENT) { ?>
          <section aria-labelledby="linked-student-heading">
            <h4 id="linked-student-heading">Linked students at <?= bs2_e($schools[$school]) ?></h4>
            <?php if (!$linkedStudents) { ?><p>No verified links at this school.</p><?php } ?>
            <ul>
              <?php foreach ($linkedStudents as $child) { ?>
                <li><a href="<?= bs2_e($url . '&account=' . (int)$child['studentID']) ?>"><?= bs2_e(trim($child['firstName'] . ' ' . $child['surName'])) ?></a></li>
              <?php } ?>
            </ul>
          </section>
        <?php } ?>
        <?php if ((int)$row['categoryID'] === ROLE_TEACHER) {
            $membership = school_query($db,'SELECT m.membership_id,m.starts_on,m.ends_before,m.revoked_at
                FROM verified_staff_school m JOIN organization_school_scope s ON s.scope_id=m.scope_id
                JOIN active_verified_school_grant g ON g.school_id=s.school_id
                WHERE m.teacher_id=? AND s.current_school_id=? AND g.administrator_id=?
                ORDER BY m.starts_on DESC',[$target,$school,$actor])->fetchAll(PDO::FETCH_ASSOC);
            ?>
            <section aria-labelledby="staff-memberships">
                <h4 id="staff-memberships">Verified school memberships</h4>
                <?php if (!$membership): ?><p>No verified memberships at this school.</p><?php endif; ?>
                <ul><?php foreach ($membership as $period): ?>
                    <li><?= bs2_e($period['starts_on']) ?>
                        <?= $period['ends_before'] !== null ? ' to before '.bs2_e($period['ends_before']) : '' ?>
                        <?= $period['revoked_at'] !== null ? ' ? Revoked' : '' ?>
                        <?php if ($period['revoked_at'] === null && ($period['ends_before'] === null || $period['ends_before'] > date('Y-m-d',strtotime('tomorrow')))): ?>
                            <details>
                                <summary>End membership</summary>
                                <form method="post" action="<?= bs2_e($url.'&account='.$target) ?>">
                                    <?php ui_csrf_input('csrf',account_csrf_token('admin-staff-invite')); ?>
                                    <input type="hidden" name="action" value="end-membership">
                                    <input type="hidden" name="membership" value="<?= (int)$period['membership_id'] ?>">
                                    <label>Ends before <input name="end" type="date" required></label>
                                    <label>Staffing evidence reference <input name="approval" maxlength="96" required></label>
                                    <?php ui_button(['label'=>'Save membership end','type'=>'submit','variant'=>'secondary']); ?>
                                </form>
                            </details>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?></ul>
            </section>
        <?php } ?>
        <?php if ($account !== null && (int)$row['categoryID'] === ROLE_STUDENT): ?>
          <details>
            <summary>Match a school-issued Student ID</summary>
            <p>Use the authorized enrollment and intake records. Matching sends the request for Principal review.</p>
            <form method="post" action="<?= bs2_e($url.'&account='.$account) ?>">
              <?php ui_csrf_input('csrf',account_csrf_token('admin-reference-reconcile')); ?>
              <input type="hidden" name="action" value="reconcile-student-reference">
              <?php ui_field(['id'=>'reference-parent','name'=>'parent','label'=>'Parent account reference','required'=>true]); ?>
              <?php ui_field(['id'=>'reference-student','name'=>'student_reference','label'=>'Original school-issued Student ID','required'=>true,'maxlength'=>30]); ?>
              <?php ui_field(['id'=>'reference-evidence','name'=>'approval','label'=>'Enrollment evidence reference','required'=>true,'maxlength'=>96]); ?>
              <?php ui_button(['label'=>'Send for Principal review','type'=>'submit']); ?>
            </form>
          </details>
        <?php endif; ?>
        <?php if ($account !== null && $canEditContact) { ?>
          <section aria-labelledby="principal-contact">
            <h4 id="principal-contact">Edit contact details</h4>
            <form method="post" action="<?= bs2_e($url . '&account=' . $account) ?>">
              <?php ui_csrf_input('csrf',account_csrf_token('admin-contact-edit')); ?>
              <input type="hidden" name="action" value="edit-contact">
              <?php ui_field(['id'=>'edit-first-name','name'=>'first_name','label'=>'First name','value'=>$row['firstName'],'required'=>true,'maxlength'=>50]); ?>
              <?php ui_field(['id'=>'edit-last-name','name'=>'last_name','label'=>'Last name','value'=>$row['surName'],'required'=>true,'maxlength'=>50]); ?>
              <?php if ((int)$row['categoryID'] === ROLE_PRINCIPAL) {
                  ui_field(['id'=>'edit-phone','name'=>'phone','label'=>'Phone number','type'=>'tel','value'=>$row['contact_phone'] ?? '','hint'=>'Fictional local number, for example 410-555-0142.']);
              } ?>
              <?php ui_button(['label'=>'Save contact details','type'=>'submit']); ?>
            </form>
          </section>
        <?php } ?>
        <section aria-labelledby="account-access-help">
            <h4 id="account-access-help">Help with sign-in</h4>
            <?php if (in_array((int)$row['categoryID'],[ROLE_ADMIN,ROLE_PRINCIPAL,ROLE_TEACHER],true)): ?>
                <p>Staff can request recovery through their verified sign-in channel.</p>
                <?php ui_link_button(['href'=>bs2_url('portal/staff_recover.php'),'label'=>'Open staff recovery','variant'=>'secondary']); ?>
                <?php if (!$disabled && in_array((int)$row['categoryID'],[ROLE_PRINCIPAL,ROLE_TEACHER],true)
                    && app_env()==='local' && notify_is_simulated() && config('staff.assisted_recovery_mode','synthetic')==='synthetic'): ?>
                    <?php if ($assistedCode !== null): ?>
                        <p>One-time recovery code for private synthetic handoff. It expires within 15 minutes.</p>
                        <p><code><?= bs2_e($assistedCode) ?></code></p>
                    <?php else: ?>
                        <details><summary>Initiate assisted recovery</summary>
                        <form method="post" action="<?= bs2_e($url.'&account='.$target) ?>">
                            <?php ui_csrf_input('csrf',account_csrf_token('admin-assisted-recovery')); ?>
                            <input type="hidden" name="action" value="assisted-recovery">
                            <?php ui_field(['id'=>'recovery-authority','name'=>'authority','label'=>'Approved recovery reference','required'=>true]); ?>
                            <label><input type="checkbox" name="confirm" value="1" required> Identity check and private handoff are confirmed.</label>
                            <?php ui_button(['label'=>'Issue one-time code','type'=>'submit','variant'=>'secondary']); ?>
                        </form></details>
                    <?php endif; ?>
                <?php endif; ?>
            <?php else: ?>
                <p>Refer the account holder to their school office for help.</p>
            <?php endif; ?>
        </section>
        <?php if ($canManageStatus) {
            $recordUrl = $url . '&account=' . $target;
            ui_link_button(['label'=>$disabled ? 'Restore access' : 'Turn off account','href'=>$recordUrl . '&status=1',
                'variant'=>'secondary']);
            if (($_GET['status'] ?? null) === '1') { ?>
          <dialog open class="academic-panel academic-editor academic-dialog"
            aria-labelledby="account-status-heading" data-academic-dialog-dismiss="<?= bs2_e($recordUrl) ?>">
            <h4 id="account-status-heading"><?= $disabled ? 'Restore access to this account?' : 'Turn off this account?' ?></h4>
            <?php if ($error !== null) {
                ui_alert(['kind'=>'error','title'=>'Account status','text'=>$error]);
            } ?>
            <form method="post" action="<?= bs2_e($recordUrl . '&status=1') ?>">
              <?php ui_csrf_input('csrf',account_csrf_token('admin-account-status')); ?>
              <input type="hidden" name="target" value="<?= $target ?>">
              <input type="hidden" name="action" value="<?= $disabled ? 'enable' : 'disable' ?>">
              <p><?= bs2_e($name) ?> <?= $disabled ? 'can sign in again after access is restored.' : 'will be signed out on all devices. Records stay.' ?></p>
              <label for="reason-<?= $target ?>">Reason</label>
              <select id="reason-<?= $target ?>" name="reason" required>
                <option value="">Choose a reason</option>
                <?php $reasons = $disabled ? ['approved_restore'=>'Approved restoration']
                    : ['left_school'=>'Left the school','approved_hold'=>'Approved hold'];
                if (!$disabled && (int)$row['categoryID'] === ROLE_PRINCIPAL) {
                    $reasons['duty_ended'] = 'Assignment ended';
                }
                foreach ($reasons as $value=>$label) { ?>
                  <option value="<?= bs2_e($value) ?>"><?= bs2_e($label) ?></option>
                <?php } ?>
              </select>
              <?php ui_link_button(['label'=>$disabled ? 'Cancel' : 'Keep account','href'=>$recordUrl,'variant'=>'secondary']); ?>
              <?php ui_button(['label'=>$disabled ? 'Restore access' : 'Turn off account','type'=>'submit',
                  'variant'=>$disabled ? 'primary' : 'danger']); ?>
            </form>
          </dialog>
          <script src="<?= bs2_e(bs2_url('portal/v2/admin/academic-setup.js')) ?>" defer></script>
        <?php }} ?>
      </article>
    <?php }} ?>
  </section>
<?php }
shell_end();
