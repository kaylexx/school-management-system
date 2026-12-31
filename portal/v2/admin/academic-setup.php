<?php

declare(strict_types=1);

require_once __DIR__ . '/../../lib/account_flow.php';
require_once __DIR__ . '/../../lib/db.php';
require_once __DIR__ . '/../../lib/academic_setup.php';
require_once __DIR__ . '/../../lib/bell_schedule.php';
require_once __DIR__ . '/../../lib/admin_bell_view.php';
require_once __DIR__.'/../../lib/admin_school_governance.php';

$viewer = require_role(ROLE_ADMIN);
require_once __DIR__.'/../../lib/admin_school_directory.php';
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
    'schools'=>['school-register','school-save','school-exception-start','school-create','school-identity','principal-appoint','school-details-save','contact-confirm','district-scale-save','district-scale-approve','school-scale-save','school-scale-approve'],
    'years'=>['year-add','year-current','year-delete','term-add','closed-day-add','calendar-exception-add'],
    'classes'=>['grade-add','class-add','class-save','class-archive'],
    'rooms'=>['room-add','room-save','room-archive'],
    'bell'=>['district-bell-save','district-bell-plan','district-bell-period','district-bell-cancel','bell-authorization-issue','bell-authorization-revoke'],
];
$view = $_GET['view'] ?? 'schools';
if (!is_string($view) || !isset($pages[$view])) {
    http_response_code(404);
    exit;
}
$schoolLoadFailed = false;
try {
    $schools = array_column(academic_subject_schools($db, $actor), 'schoolName', 'schoolID');
    $requested = $method === 'POST' ? ($_POST['school'] ?? null) : ($_GET['school'] ?? null);
    $school = $requested === null && $method !== 'POST' ? array_key_first($schools) : auth_positive_id($requested);
    $scope = $school !== null ? academic_scope($db, $actor, $school) : null;
    $org = $scope ? (int)$scope['organization_id'] : null;
    $district = $org !== null && academic_district_granted($db, $actor, $org);
} catch (PDOException $unavailable) {
    if ($view !== 'schools' || $method === 'POST') {
        throw $unavailable;
    }
    http_response_code(503);
    error_log('[admin schools] Directory not available.');
    $schools = [];
    $schoolLoadFailed = true;
    $requested = $school = $scope = $org = null;
    $district = false;
}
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
            if ($action === 'school-register' || $action === 'school-save') {
                admin_school_profile($db,$actor,$school,$action==='school-register',$_POST);
            } elseif ($action === 'school-exception-start') {
                admin_scale_target($db,$school,$org,$_POST);
            } elseif (in_array($action,['school-create','school-identity','principal-appoint'],true)) {
                admin_school_governance($db,(int)$actor,(int)$school,$action,$_POST);
            } elseif ($action === 'district-bell-save') {
                bell_save_district_schedule($db,$actor,$org,admin_bell_dates($_POST,['effective_from']));
            } elseif ($action === 'district-bell-plan') {
                // A-10 Plan a change: starts from the current district periods (D-057).
                $planned = bell_plan_district_from_current($db,$actor,$org,admin_bell_dates($_POST,['effective_from']));
                $bellReturn = '&schedule='.(int)$planned['schedule'];
            } elseif ($action === 'district-bell-period') {
                // A-10 Edit period of a planned change (D-057). Days come as one choice of the Days list.
                $schedule = auth_positive_id($_POST['schedule'] ?? null);
                $period = auth_positive_id($_POST['period'] ?? null);
                if (!$schedule || !$period) {
                    throw new SchoolScopeDenied();
                }
                $mask = is_string($_POST['days'] ?? null) && ctype_digit($_POST['days']) ? (int)$_POST['days'] : 0;
                $input = ['name'=>$_POST['name'] ?? '','kind'=>$_POST['kind'] ?? '','starts'=>$_POST['starts'] ?? '','ends'=>$_POST['ends'] ?? '',
                    'days'=>array_values(array_filter(array_keys(BELL_DAY_NAMES), static fn(int $d): bool => bell_has_day($mask,$d)))];
                $replaced = bell_replace_district_period($db,$actor,$org,$schedule,$period,$input);
                $bellReturn = '&schedule='.(int)$replaced['schedule'];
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
                bell_grant_school_authorization($db,$actor,$school,admin_bell_dates($_POST,['valid_from','valid_until']));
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
            if ($view === 'schools') {
                if ($action==='school-exception-start') {
                    unset($_SESSION['academic_setup_notice']);
                    // Only collect exception details here. The editor still needs a saved draft and a separate approval.
                    $error = null;
                } elseif (str_contains($action,'-scale-')) {
                    $kind = str_starts_with($action,'district-') ? 'district' : 'school';
                    $return = 'academic-setup.php?view=schools&school='.$school.'&scale='.$kind.'&year='.$year;
                    $_SESSION['academic_setup_notice'] = str_ends_with($action,'-approve') ? 'Scale approved.' : 'Draft saved. It is not in use yet.';
                    header('Location: '.$return,true,303);
                    exit;
                } else {
                    $message = match ($action) {
                        'school-register','school-create'=>'School registered. A separate verified grant is required before managing it.',
                        'school-save'=>trim((string)($_POST['confirmed_on'] ?? '')) === ''
                            ? 'School saved. Contact details are not confirmed.' : 'School saved. Contact details confirmed.',
                        default=>'School saved.',
                    };
                    $_SESSION['academic_setup_notice'] = $message;
                    $query = is_string($_GET['q'] ?? null) ? '&q='.rawurlencode(mb_substr($_GET['q'],0,100)) : '';
                    header('Location: academic-setup.php?view=schools'.$query,true,303);
                    exit;
                }
            } else {
                if ($view === 'rooms') {
                    $_SESSION['academic_setup_notice'] = match ($action) {
                        'room-add'=>'Room added', 'room-archive'=>'Room archived', default=>'Room saved',
                    };
                }
                if ($view === 'classes') {
                    $_SESSION['academic_setup_notice'] = match ($action) {
                        'class-add'=>'Class '.trim($_POST['name']).' was added',
                        'grade-add'=>'Grade added',
                        'class-archive'=>'Class archived',
                        default=>'Class saved',
                    };
                }
                $yearQuery = $year === null ? '' : '&year=' . $year;
                header('Location: academic-setup.php?view=' . $view . '&school=' . $school . $yearQuery . ($bellReturn ?? ''), true, 303);
                exit;
            }
        } catch (SchoolScopeDenied) {
            http_response_code(403);
            $error = 'Your verified grants do not cover this change.';
        } catch (TimetableConflict $issue) {
            http_response_code(409);
            $error = $issue->getMessage();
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
if ($view === 'schools') {
    require dirname(__DIR__,3).'/templates/ui/admin_school_state.php';
}
if ($view === 'classes' && $scope) {
    require_once __DIR__.'/../../lib/academic_enrollment.php';
    require_once __DIR__.'/../../lib/class_teacher_designation.php';
    $years = school_query($db,'SELECT year_id,year_name,status FROM academic_year WHERE organization_id=? ORDER BY begins DESC',[$org])->fetchAll(PDO::FETCH_ASSOC);
    $yearOptions = array_column($years,'year_name','year_id');
    $grades = school_query($db, 'SELECT grade_id,grade_name,display_order FROM academic_grade WHERE organization_id=? ORDER BY display_order', [$org])->fetchAll(PDO::FETCH_ASSOC);
    $classes = school_query($db, 'SELECT c.*,g.grade_name,y.year_name,y.status,y.begins,y.ends FROM academic_class c
        JOIN academic_grade g ON g.grade_id=c.grade_id JOIN academic_year y ON y.year_id=c.year_id
        WHERE c.school_id=? AND g.organization_id=? AND y.organization_id=? ORDER BY c.archived_at IS NOT NULL,y.begins DESC,g.display_order,c.class_name',
        [$school,$org,$org])->fetchAll(PDO::FETCH_ASSOC);
    $activeYears = array_column(array_filter($years, static fn(array $y):bool=>$y['status']!=='closed'),'year_name','year_id');
    $gradeOptions = array_column($grades,'grade_name','grade_id');
    $defaultYear = auth_positive_id(array_search('current',array_column($years,'status','year_id'),true) ?: array_key_first($yearOptions));
    $chosen = auth_positive_id($_GET['year_filter'] ?? $_GET['year'] ?? null);
    if (!isset($yearOptions[$chosen])) {
        $chosen = $defaultYear;
    }

    $yearLabel = $yearOptions[$chosen] ?? '';
    $header = ['description'=>$scope['schoolName'].($yearLabel ? ' · '.$yearLabel : ''),'actions'=>[]];
    if ($activeYears && $gradeOptions) {
        $prefill = array_filter(['year_filter'=>$chosen,'grade_filter'=>auth_positive_id($_GET['grade_filter'] ?? null)]);
        $header['actions'][] = ['label'=>'Add class','href'=>$url.'&panel=class-add'.($prefill ? '&'.http_build_query($prefill) : '')];
    }
}
if ($view === 'rooms' && $scope) {
    // A-09 (281:4673): the description names the school and counts its rooms; Add room is the one action.
    $rooms = academic_rooms($db,(int)$school,(int)$actor,ROLE_ADMIN);
    $header = ['description'=>$scope['schoolName'].' · '.count($rooms).(count($rooms) === 1 ? ' room' : ' rooms'),
        'actions'=>[['label'=>'Add room','href'=>$url.'&panel=room-add']]];
}
$yearRecord = null;
if ($view === 'years' && $org !== null && ($yearId = auth_positive_id($_GET['year'] ?? null)) !== null) {
    $yearRecord = school_query($db,'SELECT year_name FROM academic_year WHERE organization_id=? AND year_id=?',[$org,$yearId])->fetchColumn() ?: null;
}
$bellPanel = $view === 'bell' && is_string($_GET['panel'] ?? null) ? $_GET['panel'] : null;
if ($view === 'bell' && $scope && $district) {
    $bellData = admin_bell_data($db,(int)$org);
    $header = admin_bell_header($bellData,$url,$district);
}
if ($view === 'years' && $yearRecord === null) {
    // A-05 list (140:2624, 140:3552): district years, so the description counts the schools and the
    // one action sits in the header.
    $header = ['description'=>count($schools) === 1 ? 'Used by 1 school' : 'Used by all '.count($schools).' schools',
        'actions'=>$scope && $district ? [['label'=>'Add school year','href'=>$url.'&panel=year-add']] : []];
}
if ($yearRecord !== null) {
    $header = ['hidden'=>true,'description'=>$scope['schoolName'] ?? null,
        'back'=>['label'=>'Back','href'=>admin_back_href('setup',$url,'year')],
        'breadcrumbs'=>[['label'=>'Dashboard','href'=>bs2_url('portal/v2/admin/accounts.php?view=dashboard').($scope ? '&school='.$school : '')],
            ['label'=>'School years','href'=>$url],['label'=>(string)$yearRecord,'href'=>null]]];
}
shell_start([
    'title'=>$view==='schools' && $grading ? 'Grading scale' : ($yearRecord ?? $pages[$view]), 'portal'=>'admin',
    'css'=>$view==='schools' ? ['css/bs2-portal.css','css/bs2-admin-schools.css'] : ($view==='classes' ? ['css/bs2-portal.css','css/bs2-admin-classes.css'] : ($view === 'years' ? ['css/bs2-portal.css','css/bs2-admin-record.css','css/bs2-admin-years.css'] : ($view === 'bell' ? ['css/bs2-portal.css','css/bs2-admin-record.css','css/bs2-admin-bell.css'] : ($view === 'rooms' ? ['css/bs2-portal.css','css/bs2-admin-rooms.css'] : [])))),
    'person'=>['name'=>trim($viewer['firstName'].' '.$viewer['surName']) ?: 'Account',
        'role_label'=>'Administrator','school_label'=>null,'account_href'=>bs2_url('portal/v2/admin/change-password.php')],
    'account_links'=>admin_account_links($scope ? (int)$school : null),
    'nav'=>admin_portal_navigation($view,$scope ? (int)$school : null),
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
    'header'=>(in_array($view,['schools','classes','bell','years','rooms'],true) || $yearRecord !== null) && isset($header) ? $header : ['description'=>$scope['schoolName'] ?? null],
    'alerts'=>$error && $bellPanel === null ? [['kind'=>'error','title'=>$view==='schools' ? ($grading?'Scale not saved':'School not saved') : ($view==='classes' ? ($action==='grade-add' ? 'Grade not saved' : 'Class not saved') : ($view==='rooms' ? 'Room not saved' : 'Academic setup')),'text'=>$error]]
        : (is_string($notice) ? [['kind'=>'success','title'=>(in_array($view,['classes','rooms'],true) ? $notice : 'Academic setup'),'text'=>($view==='rooms' ? '' : ($view!=='classes' ? $notice : (str_starts_with($notice,'Class ') && str_ends_with($notice,' was added') ? 'The principal can now add students.' : '')))]] : []),
]);
if ($view === 'schools') {
    if ($listFailed || (!$scope && $requested === null)) {
        require dirname(__DIR__,3).'/templates/ui/admin_schools.php';
    } elseif (!$scope) {
        shell_state(['kind'=>'denied','title'=>'You cannot open this school','text'=>'A verified school grant is required.',
            'action'=>['label'=>'Back to schools','href'=>$directory]]);
    } else {
        require dirname(__DIR__,3).'/templates/ui/'.($grading ? 'admin_scale.php' : 'admin_schools.php');
    }
    echo '<script src="'.bs2_e(bs2_asset('js/bs2-portal.js')).'" defer></script>';
    echo '<script src="'.bs2_e(bs2_asset('js/bs2-admin-schools.js')).'" defer></script>';
    shell_end();
    exit;
}
if (!$scope) {
    if ($view === 'classes') {
        shell_state($listFailed
            ? ['kind'=>'unavailable','title'=>'Class list not available','text'=>'Nothing was changed. Try again in a few minutes.']
            : ['kind'=>'denied','title'=>'You cannot open this page','text'=>'A verified administrator grant for the school is required.']);
        shell_end();
        exit;
    }
    shell_state(['kind'=>$requested === null ? 'unavailable' : 'denied','title'=>'No school available',
        'text'=>'A verified school administration grant is required.']);
    shell_end();
    exit;
}
if ($view === 'rooms') {
    require dirname(__DIR__,3).'/templates/ui/admin_rooms.php';
    echo '<script src="'.bs2_e(bs2_asset('js/bs2-portal.js')).'" defer></script>';
    echo '<script src="'.bs2_e(bs2_asset('js/bs2-admin-rooms.js')).'" defer></script>';
    shell_end();
    exit;
}
if ($view === 'classes') {
    require dirname(__DIR__,3).'/templates/ui/admin_classes.php';
    echo '<script src="'.bs2_e(bs2_asset('js/bs2-portal.js')).'" defer></script>';
    echo '<script src="'.bs2_e(bs2_asset('js/bs2-admin-classes.js')).'" defer></script>';
    shell_end();
    exit;
}
?>
<link rel="stylesheet" href="<?= bs2_e(bs2_url('portal/v2/admin/academic-setup.css')) ?>">
<?php if ($yearRecord === null && !in_array($view,['bell','years'],true)): ?>
<section class="academic-panel" aria-label="School filter">
  <form method="get" action="<?= bs2_e($base) ?>" class="academic-toolbar">
    <input type="hidden" name="view" value="<?= bs2_e($view) ?>">
    <?php ui_select(['id'=>'selected-school','name'=>'school','label'=>'School','options'=>$schools,'selected'=>$school]); ?>
    <?php ui_button(['label'=>'Show school','type'=>'submit','variant'=>'secondary']); ?>
  </form>
</section>
<?php endif; ?>
<?php
$years = school_query($db, 'SELECT y.*,(SELECT COUNT(*) FROM academic_term t WHERE t.year_id=y.year_id) AS term_count FROM academic_year y WHERE organization_id=? ORDER BY begins DESC', [$org])->fetchAll(PDO::FETCH_ASSOC);
$selectedYear = auth_positive_id($_GET['year'] ?? $_POST['year'] ?? null);
$year = null;
foreach ($years as $entry) {
    if ((int)$entry['year_id'] === $selectedYear) {
        $year = $entry;
    }
}
if ($view === 'years') {
    $panel = is_string($_GET['panel'] ?? null) ? $_GET['panel'] : null;
    academic_calendar_view($db,$school,$years,$year,$district,$url,$panel,(string)($scope['schoolName'] ?? ''));
} elseif ($view === 'bell') {
    admin_bell_view($db,$school,$url,$district,$_POST,$bellData ?? [],$bellPanel,$error);
}
shell_end();
