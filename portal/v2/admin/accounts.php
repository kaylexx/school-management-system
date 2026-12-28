<?php

declare(strict_types=1);

require_once __DIR__ . '/../../lib/admin_accounts.php';
require_once __DIR__ . '/../../lib/academic_setup.php';
require_once __DIR__ . '/../../lib/staff_recovery.php';
require_once __DIR__ . '/../../lib/staff_credential_authority.php';
require_once __DIR__ . '/../../lib/teacher_invitation_request.php';
require_once __DIR__ . '/../../lib/staff_school.php';
require_once __DIR__ . '/../../lib/admin_family_reconciliation.php';

require_once __DIR__.'/../../lib/admin_users.php';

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
$loadFailed = false;
try {
    $schools = array_column(academic_subject_schools($db,$actor),'schoolName','schoolID');
} catch (PDOException $failure) {
    $schools = [];
    $loadFailed = true;
    http_response_code(503);
    error_log('[admin dashboard] School list unavailable.');
}
$allSchools = $view === 'users' && ($_GET['school'] ?? '') === '' && !isset($_GET['account']) && !isset($_GET['invite']) && $method !== 'POST';
$school = isset($_GET['school']) && $_GET['school'] !== '' ? auth_positive_id($_GET['school']) : array_key_first($schools);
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
if (isset($_GET['school']) && !$scope && !$loadFailed) {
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
} elseif ($method === 'POST' && in_array($_POST['action'] ?? null,['resend-invitation','cancel-invitation'],true)) {
    try {
        $id = auth_positive_id($_POST['invitation'] ?? null);
        if ($view !== 'users' || !$scope || !$account || !$id || !notify_is_simulated()
            || !account_csrf_valid('admin-staff-invite',$_POST['csrf'] ?? null)) {
            throw new SchoolScopeDenied();
        }
        if ($_POST['action'] === 'cancel-invitation') {
            admin_cancel_invitation($db,$actor,(int)$school,$account,$id);
            $_SESSION['admin_account_notice'] = 'Invitation canceled.';
            header('Location: accounts.php?view=users&school='.$school,true,303);
        } else {
            $issued = admin_current_invitation($db,$actor,(int)$school,$account);
            if (!$issued || (int)$issued['invitation_id'] !== $id) {
                throw new SchoolScopeDenied();
            }
            if (!recovery_budget($db,'invitation-issuer:'.$actor,20)) {
                throw new InvalidArgumentException('Too many invitations. Try again later.');
            }
            staff_invite_principal($db,$actor,(int)$school,$issued['email'],$issued['firstName'],$issued['surName'],
                null,['middle_name'=>$issued['middleName'] ?? '','phone'=>$issued['contact_phone'] ?? '']);
            $_SESSION['admin_account_notice'] = 'Invitation sent again. Email delivery was simulated.';
            header('Location: accounts.php?view=users&school='.$school.'&account='.$account,true,303);
        }
        exit;
    } catch (SchoolScopeDenied) {
        http_response_code(403);
        $error = 'This invitation is no longer available.';
    } catch (InvalidArgumentException $issue) {
        http_response_code(422);
        $error = $issue->getMessage();
    } catch (Throwable) {
        http_response_code(503);
        $error = 'The invitation could not be changed. Try again later.';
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
$invitation = null;
$rows = [];

$total = 0;
$dashboard = null;
$requests = [];
$currentPage = 1;
$lastPage = 1;
if ($scope && $view === 'users') {
    try {
        if ($account !== null) {
            [$rows,$invitation] = school_transaction($db,[$actor,$account],static function () use ($db,$actor,$school,$account): array {
                $record = admin_managed_accounts($db,$actor,(int)$school,'',null,false,$account);
                $invitation = admin_current_invitation($db,$actor,(int)$school,$account);
                if (!$record && $invitation) {
                    $record = [$invitation];
                }
                return [$record,$invitation];
            });
        } else {
            [$rows,$total,$currentPage,$lastPage] = admin_users_page($db,$actor,
                $allSchools ? array_keys($schools) : [(int)$school],$search,$filterRole,$disabledOnly,
                auth_positive_id($_GET['page'] ?? null) ?? 1);
        }
    } catch (SchoolScopeDenied) {
        $rows = [];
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
$inviteRole = (($_GET['staff_role'] ?? '') === 'principal' || ($_POST['action'] ?? '') === 'invite-principal') ? 'principal' : 'teacher';
$directoryParams = ['view'=>'users'];
if ($search !== '') {
    $directoryParams['q'] = $search;
}
if ($filterRole !== null) {
    $directoryParams['role'] = $filterRole;
}
if ($disabledOnly) {
    $directoryParams['status_filter'] = 'disabled';
}
$directoryUrl = $base.'?'.http_build_query($directoryParams);
if ($allSchools || isset($_GET['all'])) {
    $directoryUrl .= '&all=1';
}
$backUrl = $directoryUrl . ($allSchools || isset($_GET['all']) ? '' : $schoolQuery)
    . ($currentPage > 1 ? '&page='.$currentPage : '');
$pagerUrl = $directoryUrl . ($allSchools ? '' : $schoolQuery);
$directoryDescription = count($schools) === 1 ? 'All accounts in 1 school' : 'All accounts in '.count($schools).' schools';
$notice = $_SESSION['admin_account_notice'] ?? null;
unset($_SESSION['admin_account_notice']);
require_once __DIR__.'/../../lib/admin_navigation.php';
require_once dirname(__DIR__,3).'/templates/ui/portal.php';
shell_start([
    'title'=>$account !== null ? ($rows ? (trim($rows[0]['firstName'].' '.$rows[0]['surName']) ?: (string)$rows[0]['email']) : 'Account details')
        : ($view==='users' ? 'Users' : 'Dashboard'),
    'portal'=>'admin',
    'css'=>$view === 'dashboard' ? ['css/bs2-portal.css','css/bs2-admin-dashboard.css'] : ['css/bs2-portal.css','css/bs2-admin-users.css','css/bs2-admin-record.css'],
    'person'=>['name'=>trim($viewer['firstName'].' '.$viewer['surName']) ?: 'Account','role_label'=>'Administrator','school_label'=>null,'account_href'=>bs2_url('portal/v2/admin/change-password.php')],
    'account_links'=>admin_account_links($scope ? (int)$school : null),
    'nav'=>admin_portal_navigation($view,$scope ? (int)$school : null),
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
    'header'=>[
        // A-02 (123:10088): the name in the person summary is the page heading, so the record hides the page header.
        'hidden'=>$account !== null && $rows && !$loadFailed && $scope,
        'back'=>$account !== null ? ['label'=>'Back','href'=>admin_back_href('accounts',$backUrl,'account')] : null,
        'breadcrumbs'=>$account !== null && $rows ? [['label'=>'Dashboard','href'=>$base.'?view=dashboard'.$schoolQuery],
            ['label'=>'Users','href'=>$backUrl],
            ['label'=>trim($rows[0]['firstName'].' '.$rows[0]['surName']) ?: (string)$rows[0]['email'],'href'=>null]] : null,
        'description'=>$view === 'dashboard' ? 'Schools and accounts' : ($account === null && !$loadFailed && $scope ? $directoryDescription : null),
        'actions'=>$view === 'users' && $account === null && $scope && notify_is_simulated()
            ? [['label'=>'Invite staff','href'=>$url . '&invite=1','variant'=>'primary']] : [],
    ],
    'alerts'=>$error ? [['kind'=>'error','title'=>'Account status','text'=>$error]]
        : (is_string($notice) ? [['kind'=>'success','title'=>'Account status','text'=>$notice]] : []),
]);
?>

<?php if ($view === 'dashboard') {
    if ($scope) {
        echo '<div class="admin-loading">';
        ui_state(['kind'=>'loading','title'=>'Loading the dashboard','text'=>'Counting schools and accounts.']);
        echo '</div>';
        try {
            $dashboard = admin_dashboard_summary($db,$actor,attention:true);
        } catch (SchoolScopeDenied) {
            $scope = false;
        } catch (PDOException) {
            $loadFailed = true;
            error_log('[admin dashboard] Counts unavailable.');
        }
    }
    require dirname(__DIR__,3).'/templates/ui/admin_dashboard.php';
} else {
    require dirname(__DIR__,3).'/templates/ui/admin_users.php';
if ($scope && $account === null && notify_is_simulated() && ($_GET['invite'] ?? null) === '1') {
    // Invite staff as the 440 side panel (A-02 Notes 123:10739; D-056). Principals: the fields of the
    // frame. Teachers keep the two-officer approval (owner, 2026-12-28): the name and email come from
    // that approval, so the panel asks for its reference instead.
    $posted = static fn(string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    ui_dialog_start(['id'=>'invite-staff','title'=>'Invite staff','return'=>$url,'panel'=>true]);
    ?>
    <div class="ui-sidepanel__form">
    <div class="ui-sidepanel__body users-invite">
    <?php if ($error !== null) { ui_alert(['kind'=>'error','title'=>'Invitation not sent','text'=>$error]); } ?>
    <form method="get" action="<?= bs2_e($base) ?>" class="users-invite__choice">
        <input type="hidden" name="view" value="users">
        <input type="hidden" name="invite" value="1">
        <?php ui_select(['id'=>'invite-role','name'=>'staff_role','label'=>'Role','options'=>['teacher'=>'Teacher','principal'=>'Principal'],'selected'=>$inviteRole]);
        ui_select(['id'=>'invite-school','name'=>'school','label'=>'School','options'=>$schools,'selected'=>(string)$school]);
        ui_button(['label'=>'Show fields','type'=>'submit','variant'=>'secondary']); ?>
    </form>
    <form method="post" id="invite-staff-form" action="<?= bs2_e($url . '&invite=1&staff_role='.$inviteRole) ?>">
        <?php ui_csrf_input('csrf',account_csrf_token('admin-staff-invite')); ?>
        <input type="hidden" name="action" value="invite-<?= $inviteRole ?>">
        <?php if ($inviteRole === 'teacher') {
            ui_field(['id'=>'authority','label'=>'Approval reference','type'=>'text','inputmode'=>'numeric','required'=>true,'value'=>$posted('authority'),
                'hint'=>'The number of the approval by two district officers. The name and email come from it.']);
            $requests = [''=>'None'];
            foreach (teacher_invitation_pending($db,$actor,(int)$school) as $pending) {
                $requests[(int)$pending['request_id']] = $pending['first_name'] . ' ' . $pending['last_name'] . ' · ' . $pending['email'];
            }
            if (count($requests) > 1) {
                ui_select(['id'=>'teacher-request','name'=>'teacher_request','label'=>'Request from the principal (optional)','options'=>$requests,'selected'=>$posted('teacher_request')]);
            }
        } else {
            ui_field(['id'=>'first_name','label'=>'First name','type'=>'text','autocomplete'=>'off','required'=>true,'maxlength'=>50,'value'=>$posted('first_name')]);
            ui_field(['id'=>'last_name','label'=>'Last name','type'=>'text','autocomplete'=>'off','required'=>true,'maxlength'=>50,'value'=>$posted('last_name')]);
        }
        ui_field(['id'=>'invite-middle-name','name'=>'middle_name','label'=>'Middle name (optional)','maxlength'=>50,'value'=>$posted('middle_name')]);
        if ($inviteRole === 'principal') {
            ui_field(['id'=>'email','label'=>'Email address','type'=>'email','autocomplete'=>'off','required'=>true,'value'=>$posted('email'),
                'hint'=>'The invitation goes to this address.']);
        }
        ui_field(['id'=>'invite-phone','name'=>'phone','label'=>'Phone number (optional)','type'=>'tel','value'=>$posted('phone'),'hint'=>'For example 410-555-0142.']); ?>
    </form>
    <?php if ($inviteRole === 'teacher' && count($requests) > 1) { ?>
        <details class="users-invite__decline">
            <summary>Decline a request</summary>
            <form method="post" action="<?= bs2_e($url . '&invite=1&staff_role='.$inviteRole) ?>">
              <?php ui_csrf_input('csrf',account_csrf_token('admin-staff-invite')); ?>
              <input type="hidden" name="action" value="decline-teacher-request">
              <?php ui_select(['id'=>'decline-teacher-request','name'=>'teacher_request','label'=>'Request','placeholder'=>'Choose a request',
                  'options'=>array_diff_key($requests,[''=>true]),'required'=>true]);
              ui_button(['label'=>'Decline request','type'=>'submit','variant'=>'secondary']); ?>
            </form>
        </details>
    <?php } ?>
    <?php ui_alert(['kind'=>'info','title'=>'Test environment','text'=>'The email is simulated. No email is sent.']); ?>
    </div>
    <div class="ui-sidepanel__actions">
        <?php ui_link_button(['label'=>'Cancel','href'=>$url,'variant'=>'secondary']); ?>
        <button class="ui-btn ui-btn--primary" type="submit" form="invite-staff-form"><span class="ui-btn__label">Send invitation</span></button>
    </div>
    </div>
    <?php ui_dialog_end();
}
if ($account !== null && $rows && !$loadFailed && $scope) {
        $row = $rows[0];
        $canEditContact = in_array((int)$row['categoryID'],[ROLE_PRINCIPAL,ROLE_STUDENT,ROLE_TEACHER],true);
        $canManageStatus = $canEditContact || (int)$row['categoryID'] === ROLE_PARENT || ((int)$row['categoryID'] === ROLE_ADMIN && (int)$row['userID'] !== $actor);
        $disabled = (bool)$row['account_disabled'];
        $name = trim($row['firstName'].' '.$row['surName']);
        $target = (int)$row['userID'];
        $recordUrl = $backUrl.(isset($_GET['all']) ? $schoolQuery : '').'&account='.$target;
        $role = (int)$row['categoryID'];
        $canEditContact = $canEditContact && !$invitation;
        $canManageStatus = $canManageStatus && !$invitation;
        $fullName = $name ?: $row['email'];
        $staff = in_array($role,[ROLE_ADMIN,ROLE_PRINCIPAL,ROLE_TEACHER],true);
        $made = !empty($row['created_at']) ? (new DateTimeImmutable($row['created_at']))->format('j F Y') : null;
        // Facts of the person summary (123:10088 staff, 159:22475 parent). There is no employee ID in the
        // account record, so staff show the email first; the phone is read only for principals.
        $facts = ['Email'=>$row['email']];
        if ($role === ROLE_PRINCIPAL) {
            $facts['Phone'] = $row['contact_phone'] ?: 'Not recorded';
        }
        $facts['Account made'] = $made;
        if ($staff) {
            $facts['Last signed in'] = 'Not recorded';
        }
        ?>
      <article class="admin-record-page">
        <a class="bs2-back" href="<?= bs2_e(admin_back_href('accounts',$backUrl,'account')) ?>"><?= bs2_icon_svg('chevron-left') ?><span>Back</span></a>
        <section class="ui-card ui-record admin-record">
            <div class="ui-record__top">
                <div class="ui-identity">
                    <?php $renderUserAvatar($row); ?>
                    <span class="ui-identity__text">
                        <h1 class="ui-record__title"><?= bs2_e($fullName) ?></h1>
                        <span class="ui-record__sub"><?= bs2_e($roleLabels[$role].' · '.$schools[$school]) ?></span>
                    </span>
                </div>
                <div class="admin-record__side">
                    <?php $renderUserStatus($row);
                    if ($canEditContact) {
                        ui_link_button(['href'=>$recordUrl.'&edit=1','label'=>'Edit details','variant'=>'secondary']);
                    } ?>
                </div>
            </div>
            <?php ui_facts($facts,'ui-facts--row admin-record__facts'); ?>
        </section>
        <div class="ui-grid admin-columns">
        <div class="ui-stack">
        <?php if ($invitation): ?>
            <section class="ui-card admin-card">
                <h2 class="ui-card__title">Invitation</h2>
                <?php ui_facts(['Sent to'=>$row['email'],'Ends'=>(new DateTimeImmutable($row['expires_at']))->format('j F Y')],'admin-card__facts'); ?>
                <?php if (notify_is_simulated()):
                    ui_alert(['kind'=>'info','title'=>'Test environment','text'=>'The email is simulated. No email was sent.']); ?>
                    <?php foreach (['resend'=>'Send again','cancel'=>'Cancel invitation'] as $op=>$label): ?>
                        <form method="post" action="<?= bs2_e($recordUrl) ?>">
                            <?php ui_csrf_input('csrf',account_csrf_token('admin-staff-invite')); ?>
                            <input type="hidden" name="action" value="<?= $op ?>-invitation">
                            <input type="hidden" name="invitation" value="<?= (int)$invitation['invitation_id'] ?>">
                            <?php ui_button(['type'=>'submit','label'=>$label,'variant'=>'secondary']); ?>
                        </form>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        <?php else: ?>
            <section class="ui-card admin-card" aria-labelledby="account-access-help">
                <h2 class="ui-card__title" id="account-access-help">Sign-in</h2>
                <?php ui_facts(['Email address'=>$row['email_verified'] ? 'Confirmed' : 'Not confirmed','Last signed in'=>'Not recorded'],'admin-card__facts'); ?>
                <?php if ($staff): ?>
                    <p>Staff reset their password through account recovery.</p>
                    <?php ui_link_button(['href'=>bs2_url('portal/staff_recover.php'),'label'=>'Help with sign-in','variant'=>'secondary']); ?>
                    <?php if (!$disabled && in_array($role,[ROLE_PRINCIPAL,ROLE_TEACHER],true)
                        && app_env()==='local' && notify_is_simulated() && config('staff.assisted_recovery_mode','synthetic')==='synthetic'): ?>
                        <?php if ($assistedCode !== null): ?>
                            <p>One-time recovery code for private synthetic handoff. It expires within 15 minutes.</p>
                            <p><code><?= bs2_e($assistedCode) ?></code></p>
                        <?php else: ?>
                            <details><summary>Initiate assisted recovery</summary>
                            <form method="post" action="<?= bs2_e($recordUrl) ?>">
                                <?php ui_csrf_input('csrf',account_csrf_token('admin-assisted-recovery')); ?>
                                <input type="hidden" name="action" value="assisted-recovery">
                                <?php ui_field(['id'=>'recovery-authority','name'=>'authority','label'=>'Approved recovery reference','required'=>true]); ?>
                                <label><input type="checkbox" name="confirm" value="1" required> Identity check and private handoff are confirmed.</label>
                                <?php ui_button(['label'=>'Issue one-time code','type'=>'submit','variant'=>'secondary']); ?>
                            </form></details>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php else: ?>
                    <p>The school office can check who it is and help the person sign in.</p>
                    <?php ui_link_button(['label'=>'Help with sign-in','href'=>$recordUrl.'&help=1','variant'=>'secondary']);
                    if (($_GET['help'] ?? '') === '1') {
                        ui_dialog_start(['id'=>'family-help','title'=>'Help with sign-in','return'=>$recordUrl]);
                        if ($disabled) {
                            ui_state(['kind'=>'denied','title'=>'This account is turned off',
                                'text'=>'A code does not turn it on again. Ask the person who manages accounts.']);
                        } else {
                            ui_state(['kind'=>'unavailable','title'=>'Contact the school office',
                                'text'=>'The school office can verify the account holder and help them sign in.']);
                        }
                        echo '<div class="ui-dialog__actions">';
                        ui_link_button(['label'=>'Close','href'=>$recordUrl,'variant'=>'secondary']);
                        echo '</div>';
                        ui_dialog_end();
                    } ?>
                <?php endif; ?>
            </section>
        <?php endif; ?>
        <?php if ($role === ROLE_TEACHER) {
            $membership = school_query($db,'SELECT m.membership_id,m.starts_on,m.ends_before,m.revoked_at
                FROM verified_staff_school m JOIN organization_school_scope s ON s.scope_id=m.scope_id
                JOIN active_verified_school_grant g ON g.school_id=s.current_school_id
                WHERE m.teacher_id=? AND s.current_school_id=? AND g.administrator_id=?
                ORDER BY m.starts_on DESC',[$target,$school,$actor])->fetchAll(PDO::FETCH_ASSOC);
            ?>
            <section class="ui-card admin-card" aria-labelledby="staff-memberships">
                <h2 class="ui-card__title" id="staff-memberships">School membership</h2>
                <?php if (!$membership): ?><p>No verified membership at this school.</p><?php endif; ?>
                <?php if ($membership): ?><ul class="users-periods"><?php foreach ($membership as $period): ?>
                    <li><?= bs2_e((new DateTimeImmutable($period['starts_on']))->format('j F Y')) ?>
                        <?= $period['ends_before'] !== null ? ' to before '.bs2_e((new DateTimeImmutable($period['ends_before']))->format('j F Y')) : '' ?>
                        <?= $period['revoked_at'] !== null ? ' · Revoked' : '' ?>
                        <?php if ($period['revoked_at'] === null && ($period['ends_before'] === null || $period['ends_before'] > date('Y-m-d',strtotime('tomorrow')))): ?>
                            <details>
                                <summary>End membership</summary>
                                <form method="post" action="<?= bs2_e($recordUrl) ?>">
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
                <?php endforeach; ?></ul><?php endif; ?>
            </section>
        <?php } ?>
        <?php if ($role === ROLE_STUDENT): ?>
          <section class="ui-card admin-card">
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
          </section>
        <?php endif; ?>
        </div><div class="ui-stack">
        <?php if ($canManageStatus): ?>
        <section class="ui-card admin-card">
            <h2 class="ui-card__title">Account</h2>
            <p><?= $disabled ? 'Restore access to allow signing in again.' : 'Turning off stops signing in. Records stay.' ?></p>
            <?php ui_link_button(['label'=>$disabled ? 'Restore access' : 'Turn off account','href'=>$recordUrl . '&status=1',
                'variant'=>'secondary']); ?>
        </section>
        <?php endif; ?>
        </div></div>
        <?php
        if ($canEditContact && (isset($_GET['edit']) || ($_POST['action'] ?? '') === 'edit-contact')) {
            // Edit details as the 440 side panel (forms are panels, step 2).
            ui_dialog_start(['id'=>'edit-contact','title'=>'Edit details','return'=>$recordUrl,'panel'=>true]); ?>
            <form class="ui-sidepanel__form" method="post" action="<?= bs2_e($recordUrl) ?>">
              <?php ui_csrf_input('csrf',account_csrf_token('admin-contact-edit')); ?>
              <input type="hidden" name="action" value="edit-contact">
              <div class="ui-sidepanel__body">
              <?php if ($error !== null) { ui_alert(['kind'=>'error','title'=>'Edit details','text'=>$error]); }
              ui_field(['id'=>'edit-first-name','name'=>'first_name','label'=>'First name','value'=>$row['firstName'],'required'=>true,'maxlength'=>50]);
              ui_field(['id'=>'edit-last-name','name'=>'last_name','label'=>'Last name','value'=>$row['surName'],'required'=>true,'maxlength'=>50]);
              if ($role === ROLE_PRINCIPAL) {
                  ui_field(['id'=>'edit-phone','name'=>'phone','label'=>'Phone number','type'=>'tel','value'=>$row['contact_phone'] ?? '','hint'=>'For example 555-0142.']);
              } ?>
              <p class="users-panel__note">The role cannot change here.</p>
              </div>
              <div class="ui-sidepanel__actions">
                <?php ui_link_button(['label'=>'Cancel','href'=>$recordUrl,'variant'=>'secondary']);
                ui_button(['label'=>'Save','type'=>'submit']); ?>
              </div>
            </form>
            <?php ui_dialog_end();
        }
        if ($canManageStatus && (($_GET['status'] ?? null) === '1' || ($error && in_array($_POST['action'] ?? null,['disable','enable'],true)))) {
            ui_dialog_start(['id'=>'account-status','title'=>$disabled ? 'Restore access to this account?' : 'Turn off this account?','return'=>$recordUrl]);
            if ($error !== null) {
                ui_alert(['kind'=>'error','title'=>'Account status','text'=>$error]);
            } ?>
            <form class="users-confirm" method="post" action="<?= bs2_e($recordUrl . '&status=1') ?>">
              <?php ui_csrf_input('csrf',account_csrf_token('admin-account-status')); ?>
              <input type="hidden" name="target" value="<?= $target ?>">
              <input type="hidden" name="action" value="<?= $disabled ? 'enable' : 'disable' ?>">
              <p class="ui-dialog__text"><?= bs2_e($fullName) ?> <?= $disabled ? 'can sign in again after access is restored.' : 'can no longer sign in. Open sessions end. Records stay.' ?></p>
              <?php $reasons = $disabled ? ['approved_restore'=>'Approved restoration']
                  : ['left_school'=>'Left the school','approved_hold'=>'Approved hold'];
              if (!$disabled && $role === ROLE_PRINCIPAL) {
                  $reasons['duty_ended'] = 'Assignment ended';
              }
              ui_select(['id'=>'reason-'.$target,'name'=>'reason','label'=>'Reason','placeholder'=>'Choose a reason','options'=>$reasons,'required'=>true]); ?>
              <div class="ui-dialog__actions">
                <?php ui_link_button(['label'=>$disabled ? 'Cancel' : 'Keep account','href'=>$recordUrl,'variant'=>'secondary']);
                ui_button(['label'=>$disabled ? 'Restore access' : 'Turn off account','type'=>'submit','variant'=>$disabled ? 'primary' : 'danger']); ?>
              </div>
            </form>
            <?php ui_dialog_end();
        } ?>
      </article>
    <?php
}
if ($account === null && $scope && (!$allSchools || count($schools) === 1) && !isset($_GET['invite'])) { ?>
    <div class="ui-card users-membership">
        <details>
          <summary>Confirm Teacher school membership</summary>
          <p>School: <?= bs2_e($schools[$school]) ?></p>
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
    </div>
<?php }
    echo '<script src="'.bs2_e(bs2_asset('js/bs2-portal.js')).'" defer></script>';
    echo '<script src="'.bs2_e(bs2_asset('js/bs2-admin-users.js')).'" defer></script>';
}
shell_end();
