<?php
declare(strict_types=1);

require_once __DIR__.'/../../lib/account_flow.php';
require_once __DIR__.'/../../lib/db.php';
require_once __DIR__.'/../../lib/academic_reports.php';
require_once __DIR__.'/../../lib/admin_accounts.php';

$viewer = require_role(ROLE_ADMIN);
if (!in_array($_SERVER['REQUEST_METHOD'] ?? '',['GET','HEAD'],true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}
$db = db();
$actor = (int)$viewer['userID'];
$schools = array_column(academic_subject_schools($db,$actor),'schoolName','schoolID');
$school = auth_positive_id($_GET['school'] ?? array_key_first($schools));
$terms = $rows = [];
$term = null;
$summary = null;
$error = false;
try {
    [$terms,$term,$rows,$summary] = school_transaction($db,[$actor],static function () use ($db,$actor,$school): array {
        $scope = $school ? academic_scope($db,$actor,$school) : null;
        if (!$scope || !academic_district_granted($db,$actor,(int)$scope['organization_id'],true)) {
            throw new SchoolScopeDenied();
        }
        $summary = admin_dashboard_summary($db,$actor,(int)$scope['organization_id']);
        $terms = report_terms($db,$school);
        $term = report_pick_term($terms,$_GET['term'] ?? null);
        if ($term === null) {
            return [$terms,null,[],$summary];
        }
        $districtSchools = school_query($db,'SELECT s.schoolID,s.schoolName FROM organization_school_scope o
            JOIN schooltable s ON s.schoolID=o.current_school_id
            WHERE o.organization_id=? AND o.confirmed_at<=UTC_TIMESTAMP(6) ORDER BY s.schoolName',
            [$scope['organization_id']])->fetchAll(PDO::FETCH_KEY_PAIR);
        $rows = [];
        foreach ($districtSchools as $id=>$name) {
            $activity = report_publications($db,(int)$id,(int)$term['term_id'],1);
            $rows[] = ['name'=>$name,'published'=>$activity[0]['published_at'] ?? null];
        }
        return [$terms,$term,$rows,$summary];
    });
} catch (SchoolScopeDenied) {
    http_response_code(403);
    $error = true;
} catch (Throwable) {
    http_response_code(503);
    $error = true;
    error_log('[administrator reports] Publication activity unavailable.');
}
define('BS2_TEMPLATE',true);
require dirname(__DIR__,3).'/templates/shell/app.php';
require_once dirname(__DIR__,3).'/templates/ui/portal.php';
require_once __DIR__.'/../../lib/admin_navigation.php';
shell_start([
    'title'=>'District reports','portal'=>'admin','css'=>['css/bs2-portal.css'],
    'person'=>['name'=>trim($viewer['firstName'].' '.$viewer['surName']),'role_label'=>'Administrator'],
    'account_links'=>admin_account_links($error ? null : $school),
    'nav'=>admin_portal_navigation('reports',$error ? null : $school),
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
]);
?>
<form method="get">
    <?php ui_select(['id'=>'school','label'=>'School district','options'=>$schools,'selected'=>$school]); ?>
    <?php if ($terms) {
        ui_select(['id'=>'term','label'=>'Term','options'=>array_column($terms,'term_name','term_id'),'selected'=>$term['term_id'] ?? null]);
    } ?>
    <?php ui_button(['label'=>'Show publication activity','type'=>'submit','variant'=>'secondary']); ?>
</form>
<?php
if ($summary !== null) {
    $counts = $summary['counts'];
    ui_card_start(['title'=>'District schools and accounts','sub'=>'Accounts are counted once across the verified schools in this district.']);
    ui_facts(['Schools'=>(string)$summary['schools'],'Schools without an active Principal'=>(string)count($summary['missing']),
        'Staff accounts'=>(string)array_sum(array_intersect_key($counts,array_flip([ROLE_ADMIN,ROLE_PRINCIPAL,ROLE_TEACHER]))),
        'Family accounts'=>(string)($counts[ROLE_PARENT] ?? 0),'Student accounts'=>(string)($counts[ROLE_STUDENT] ?? 0)]);
    ui_card_end();
}
if ($error) {
    shell_state(['kind'=>'unavailable','title'=>'District reports unavailable','text'=>'Check that you have verified access to the full district.']);
} elseif (!$rows) {
    shell_state(['kind'=>'empty','title'=>'No confirmed term available','text'=>'Publication activity appears for confirmed terms.']);
} else {
    ui_card_start(['title'=>'Latest publication by school','sub'=>'Publication history does not indicate whether individual reports are still available to families.']);
    echo '<ul class="ui-list">';
    foreach ($rows as $row) {
        ui_list_row(['title'=>$row['name'],'detail'=>$row['published'] === null ? 'No recorded publication' : $row['published'].' UTC']);
    }
    echo '</ul>';
    ui_card_end();
}
shell_end();
