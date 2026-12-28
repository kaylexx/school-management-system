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
        $summary = admin_dashboard_summary($db,$actor,(int)$scope['organization_id'],true);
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
$schoolCount = $summary['schools'] ?? null;
shell_start([
    'title'=>'District reports','portal'=>'admin',
    'css'=>['css/bs2-portal.css','css/bs2-admin-dashboard.css','css/bs2-admin-reports.css'],
    'header'=>['description'=>$schoolCount === null ? 'Report cards and accounts'
        : ($schoolCount === 1 ? '1 school' : 'All '.$schoolCount.' schools').' · Report cards and accounts'],
    'person'=>['name'=>trim($viewer['firstName'].' '.$viewer['surName']),'role_label'=>'Administrator'],
    'account_links'=>admin_account_links($error ? null : $school),
    'nav'=>admin_portal_navigation('reports',$error ? null : $school),
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
]);
/** A UTC publication time in words, in the school's time zone: "18 December 2026, 3:15 pm". */
$publishedLabel = static function (string $utc): string {
    $time = (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone(date_default_timezone_get()));
    return $time->format('j F Y, g:i a');
};
?>
<div class="ui-stack admin-overview admin-reports">
<?php
// Only an administrator with schools in more than one district chooses the district.
$chooseDistrict = count($schools) > (int)($summary["schools"] ?? 0);
if ($terms || $chooseDistrict) { ?>
    <form method="get" class="admin-reports__term">
        <?php
        if ($chooseDistrict) {
            ui_select(["id"=>"school","label"=>"School district","options"=>$schools,"selected"=>$school]);
        } else {
            echo "<input type=\"hidden\" name=\"school\" value=\"".(int)$school."\">";
        }
        $termOptions = [];
        foreach ($terms as $t) {
            $termOptions[$t['term_id']] = $t['term_name'].', '.$t['year_name'];
        }
        if ($terms) ui_select(['id'=>'term','label'=>'Term','options'=>$termOptions,'selected'=>$term['term_id'] ?? null]);
        ui_button(['label'=>'Show term','type'=>'submit','variant'=>'secondary']);
        ?>
    </form>
<?php }
if ($summary !== null) {
    $counts = $summary['counts'];
    $missing = count($summary['missing']);
    $studentSchools = (int)($summary['studentSchools'] ?? 0);
    $metrics = [
        ['Schools',$summary['schools'],$missing.' '.($missing === 1 ? 'needs' : 'need').' a principal','school'],
        ['Staff accounts',array_sum(array_intersect_key($counts,array_flip([ROLE_ADMIN,ROLE_PRINCIPAL,ROLE_TEACHER]))),'Principals, teachers, staff','people'],
        ['Family accounts',$counts[ROLE_PARENT] ?? 0,'Parents','people'],
        ['Student accounts',$counts[ROLE_STUDENT] ?? 0,'In '.$studentSchools.($studentSchools === 1 ? ' school' : ' schools'),'people'],
    ];
    echo '<section class="ui-grid admin-totals" aria-label="District schools and accounts">';
    foreach ($metrics as [$label,$value,$detail,$icon]) {
        ui_metric(['label'=>$label,'value'=>(string)$value,'detail'=>$detail,'icon'=>$icon]);
    }
    echo '</section>';
}
if ($error) {
    shell_state(['kind'=>'unavailable','title'=>'District reports unavailable','text'=>'Check that you have verified access to the full district.']);
} elseif (!$rows) {
    shell_state(['kind'=>'empty','title'=>'No term to show yet','text'=>'Report cards appear here once a term of the current school year has started.']);
} else { ?>
    <div class="ui-grid admin-columns">
        <?php
        ui_card_start(['title'=>'Report cards by school','sub'=>'When each school last published report cards for this term.']);
        echo '<ul class="ui-list">';
        foreach ($rows as $row) {
            $published = $row['published'] !== null;
            ui_list_row(['title'=>$row['name'],
                'detail'=>$published ? $publishedLabel((string)$row['published']) : 'No report cards published for this term',
                'status'=>$published ? ['kind'=>'success','label'=>'Published'] : ['kind'=>'warning','label'=>'Not published']]);
        }
        echo '</ul>';
        ui_card_end();
        ui_card_start(['title'=>'What this shows']); ?>
        <p class="ui-card__sub">Only when report cards were published. Grades stay with the school, and a published date does not show whether every family has read them.</p>
        <?php ui_card_end(); ?>
    </div>
<?php } ?>
</div>
<script src="<?= bs2_e(bs2_asset('js/bs2-admin-reports.js')) ?>" defer></script>
<?php
shell_end();
