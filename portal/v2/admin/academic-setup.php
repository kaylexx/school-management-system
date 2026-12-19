<?php

declare(strict_types=1);

require_once __DIR__ . '/../../lib/account_flow.php';
require_once __DIR__ . '/../../lib/db.php';
require_once __DIR__ . '/../../lib/academic_setup.php';
require_once __DIR__ . '/../../lib/bell_schedule.php';
require_once __DIR__.'/../../lib/admin_school_governance.php';

$viewer = require_role(ROLE_ADMIN);
$actor = $viewer['userID'];
$db = db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET','HEAD','POST'], true)) {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit;
}

$pages = ['schools'=>'Schools','years'=>'School years','classes'=>'Grades and classes','rooms'=>'Rooms','bell'=>'Bell periods'];
$actions = [
    'schools'=>['school-create','school-identity','principal-appoint','school-details-save','contact-confirm','district-scale-save','district-scale-approve','school-scale-save','school-scale-approve'],
    'years'=>['year-add','year-current','year-delete','term-add','closed-day-add','calendar-exception-add'],
    'classes'=>['grade-add','class-add','class-save','class-archive'],
    'rooms'=>['room-add','room-save','room-archive'],
    'bell'=>['district-bell-save','district-bell-cancel','bell-authorization-issue','bell-authorization-revoke'],
];
$view = $_GET['view'] ?? 'schools';
if (!is_string($view) || !isset($pages[$view])) {
    http_response_code(404);
    exit;
}
$schools = array_column(academic_subject_schools($db, $actor), 'schoolName', 'schoolID');
$requested = $method === 'POST' ? ($_POST['school'] ?? null) : ($_GET['school'] ?? null);
$school = $requested === null && $method !== 'POST' ? array_key_first($schools) : auth_positive_id($requested);
$scope = $school !== null ? academic_scope($db, $actor, $school) : null;
$org = $scope ? (int)$scope['organization_id'] : null;
$district = $org !== null && academic_district_granted($db, $actor, $org);
$error = null;
if ($method === 'POST') {
    $action = $_POST['action'] ?? null;
    if (!$scope || !account_csrf_valid('academic-setup', $_POST['csrf'] ?? null)) {
        http_response_code(403);
        $error = 'This change is unavailable. Open an authorized school and try again.';
    } elseif (!in_array($action, $actions[$view], true)) {
        http_response_code(400);
        $error = 'Choose a valid action.';
    } else {
        try {
            if (in_array($action,['school-create','school-identity','principal-appoint'],true)) {
                admin_school_governance($db,(int)$actor,(int)$school,$action,$_POST);
            } elseif ($action === 'district-bell-save') {
                bell_save_district_schedule($db,$actor,$org,$_POST);
            } elseif ($action === 'district-bell-cancel') {
                $schedule = auth_positive_id($_POST['schedule'] ?? null);
                if (!$schedule) {
                    throw new InvalidArgumentException('Choose a planned district schedule.');
                }
                bell_cancel_district_schedule($db,$actor,$org,$schedule);
            } elseif ($action === 'bell-authorization-issue') {
                if (bell_authorization_mode() !== 'registered') {
                    throw new SchoolScopeDenied();
                }
                bell_grant_school_authorization($db,$actor,$school,$_POST);
            } elseif ($action === 'bell-authorization-revoke') {
                $authorization = auth_positive_id($_POST['authorization'] ?? null);
                if (bell_authorization_mode() !== 'registered' || $authorization === null
                    || !in_array($authorization,array_map('intval',array_column(bell_school_authorizations($db,$school),'authorization_id')),true)) {
                    throw new SchoolScopeDenied();
                }
                bell_revoke_school_authorization($db,$actor,$authorization,is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '');
            } else {
                academic_setup_change($db,$actor,$school,$action,$_POST);
            }
            $_SESSION['academic_setup_notice'] = $action === 'school-create'
                ? 'School registered. A separate verified grant is required before managing the new school.' : 'Change saved.';
            $year = auth_positive_id($_POST['year'] ?? null);
            $yearQuery = $year === null ? '' : '&year=' . $year;
            header('Location: academic-setup.php?view=' . $view . '&school=' . $school . $yearQuery, true, 303);
            exit;
        } catch (SchoolScopeDenied) {
            http_response_code(403);
            $error = 'Your verified grants do not cover this change.';
        } catch (InvalidArgumentException | SchoolStateConflict $issue) {
            http_response_code(422);
            $error = $issue->getMessage();
        } catch (PDOException $issue) {
            if (($issue->errorInfo[1] ?? null) === 1062) {
                http_response_code(409);
                $error = 'A record with those settings already exists.';
            } else {
                error_log('[academic setup] Database operation failed.');
                http_response_code(503);
                $error = 'The change could not be saved. Try again later.';
            }
        } catch (Throwable) {
            error_log('[academic setup] Academic setup operation failed.');
            http_response_code(503);
            $error = 'The change could not be saved. Try again later.';
        }
    }
} elseif ($requested !== null && !$scope) {
    http_response_code(403);
}

define('BS2_TEMPLATE', true);
require dirname(__DIR__, 3) . '/templates/shell/app.php';
require_once dirname(__DIR__,3).'/templates/ui/portal.php';
require __DIR__ . '/../../lib/academic_setup_views.php';
$base = bs2_url('portal/v2/admin/academic-setup.php');
$url = $base . '?view=' . $view . ($scope ? '&school=' . $school : '');
$notice = $_SESSION['academic_setup_notice'] ?? null;
unset($_SESSION['academic_setup_notice']);
require_once __DIR__.'/../../lib/admin_navigation.php';
shell_start([
    'title'=>$pages[$view], 'portal'=>'admin',
    'person'=>['name'=>trim($viewer['firstName'].' '.$viewer['surName']) ?: 'Account',
        'role_label'=>'Administrator','school_label'=>null],
    'nav'=>admin_portal_navigation($view,$scope ? (int)$school : null),
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
    'header'=>['description'=>$scope['schoolName'] ?? null],
    'alerts'=>$error ? [['kind'=>'error','title'=>'Academic setup','text'=>$error]]
        : (is_string($notice) ? [['kind'=>'success','title'=>'Academic setup','text'=>$notice]] : []),
]);
if (!$scope) {
    shell_state(['kind'=>$requested === null ? 'unavailable' : 'denied','title'=>'No school available',
        'text'=>'A verified school administration grant is required.']);
    shell_end();
    exit;
}
?>
<link rel="stylesheet" href="<?= bs2_e(bs2_url('portal/v2/admin/academic-setup.css')) ?>">
<section class="academic-panel" aria-label="School filter">
  <form method="get" action="<?= bs2_e($base) ?>" class="academic-toolbar">
    <input type="hidden" name="view" value="<?= bs2_e($view) ?>">
    <?php ui_select(['id'=>'selected-school','name'=>'school','label'=>'School','options'=>$schools,'selected'=>$school]); ?>
    <?php ui_button(['label'=>'Show school','type'=>'submit','variant'=>'secondary']); ?>
  </form>
</section>
<?php
$years = school_query($db, 'SELECT y.*,(SELECT COUNT(*) FROM academic_term t WHERE t.year_id=y.year_id) AS term_count FROM academic_year y WHERE organization_id=? ORDER BY begins DESC', [$org])->fetchAll(PDO::FETCH_ASSOC);
$selectedYear = auth_positive_id($_GET['year'] ?? $_POST['year'] ?? null);
$year = null;
foreach ($years as $entry) {
    if ((int)$entry['year_id'] === $selectedYear) {
        $year = $entry;
    }
}
if ($view === 'schools') {
    academic_school_directory($db,$actor,$schools,$base);
    academic_school_view($db,$school,$scope,$years,$year,$district,$url);
    admin_school_governance_view($db,$school,$scope,$district,$url);
} elseif ($view === 'years') {
    $panel = is_string($_GET['panel'] ?? null) ? $_GET['panel'] : null;
    academic_calendar_view($db,$school,$years,$year,$district,$url,$panel);
} elseif ($view === 'bell') {
    require __DIR__ . '/../../lib/admin_bell_view.php';
    admin_bell_view($db,$school,$url,$district,$_POST);
    if (bell_authorization_mode() === 'registered') {
        admin_bell_authorizations($db,$school,$url);
    }
} elseif ($view === 'rooms') {
    academic_rooms_view($db,$school,$actor,$url);
} else {
    academic_classes_view($db,(int)$actor,$org,$school,$years,$district,$url);
}
shell_end();