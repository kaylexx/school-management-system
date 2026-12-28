<?php
declare(strict_types=1);

if (!defined('BS2_TEMPLATE')) {
    http_response_code(404);
    exit;
}
$search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']),0,100) : '';
$searchQuery = $search !== '' ? '&q='.rawurlencode($search) : '';
$directory = $base.'?view=schools'.$searchQuery;
$panel = is_string($_GET['panel'] ?? null) ? $_GET['panel'] : '';
$grading = in_array($_GET['scale'] ?? '',['district','school'],true) || isset($_GET['year']);
$exception = ($_GET['scale'] ?? '') === 'school';
$mayRegister = $scope && $district && admin_school_governance_enabled();
$records = $years = $versions = $eligible = $openYears = [];
$listFailed = $schoolLoadFailed;
$panelData = $year = $scale = $defaultScale = null;
$profileAction = $_POST['action'] ?? null;
if ($profileAction === 'school-exception-start' && $method === 'POST' && $error === null) {
    $exception = true;
    $panel = '';
}
if ($profileAction === 'school-register' || $panel === 'school-create') {
    $panel = 'add-school';
} elseif (in_array($profileAction,['school-save','school-identity','contact-confirm','school-details-save','principal-appoint'],true)
    || in_array($panel,['school-edit','school-identity','contact-confirm','principal-appoint'],true)) {
    $panel = 'edit-school';
}
try {
    if ($scope && $grading) {
        $years = admin_school_years($db,$org);
        $wanted = auth_positive_id($profileAction === 'school-exception-start' && !$error ? ($_POST['year'] ?? null) : ($_GET['year'] ?? null));
        foreach ($years as $entry) {
            if (!$year && (!$wanted || $wanted === (int)$entry['year_id'])) {
                $year = $entry;
            }
            if ($entry['status'] !== 'closed') {
                $openYears[(int)$entry['year_id']] = $entry['year_name'];
            }
        }
        if ($year) {
            $yearId = (int)$year['year_id'];
            $scaleUrl = $url.'&scale='.($exception?'school':'district').'&year='.$yearId;
            $defaultScale = admin_scale_read($db,$yearId,null);
            $scale = $exception ? admin_scale_read($db,$yearId,(int)$school) : $defaultScale;
            $versions = admin_scale_versions($db,$actor,$org,$yearId);
            $eligible = admin_scale_eligible($db,$actor,$org,$schools,$versions);
        }
    } elseif ($scope) {
        $records = admin_schools_list($db,$actor,$schools,$search);
        if ($panel === 'edit-school' || ($panel === 'add-school' && $mayRegister)) {
            $panelData = admin_school_panel($db,$actor,$scope,$panel==='add-school',$district);
        }
    }
} catch (SchoolScopeDenied) {
    http_response_code(403);
    $scope = null;
    $records = [];
} catch (PDOException) {
    error_log('[admin schools] Directory unavailable.');
    http_response_code(503);
    $listFailed = true;
}
$description = count($schools).' '.(count($schools)===1 ? 'school':'schools');
$actions = [];
$back = null;
if ($grading && $scope) {
    $back = ['label'=>'Back','href'=>admin_back_href('setup',$exception && $year ? $url.'&scale=district&year='.$year['year_id'] : $directory,'scale')];
    $description = ($exception ? $scope['schoolName'] : 'District scale').($year ? ' · School year '.$year['year_name'] : '');
} elseif ($mayRegister && !$listFailed) {
    $actions[] = ['label'=>'Add school','href'=>$url.'&panel=add-school'.$searchQuery,'variant'=>'primary'];
}
$header = ['description'=>$listFailed?null:$description,'actions'=>$actions,'back'=>$back];
