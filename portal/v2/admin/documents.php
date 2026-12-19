<?php
declare(strict_types=1);

require_once __DIR__.'/../../lib/account_flow.php';
require_once __DIR__.'/../../lib/db.php';
require_once __DIR__.'/../../lib/documents.php';

$viewer = require_role(ROLE_ADMIN);
$method = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($method,['GET','HEAD','POST'],true)) {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit;
}
header('Cache-Control: private, no-store');
$db = db();
$actor = (int)$viewer['userID'];
$schools = array_column(academic_subject_schools($db,$actor),'schoolName','schoolID');
$school = auth_positive_id($_GET['school'] ?? array_key_first($schools));
$rows = [];
$rules = null;
$error = null;
try {
    $scope = $school && isset($schools[$school]) ? academic_scope($db,$actor,$school) : null;
    if (!$scope) {
        throw new SchoolScopeDenied();
    }
    $org = (int)$scope['organization_id'];
    $district = document_admin_actor($db,$actor,$org);
    $rules = document_rules($db,$org);
    if ($method === 'POST') {
        if (!account_csrf_valid('district-documents',$_POST['csrf'] ?? null)) {
            throw new SchoolScopeDenied();
        }
        $action = $_POST['action'] ?? '';
        if ($action === 'create') {
            $input = ['title'=>$_POST['title'] ?? null,'type'=>$_POST['type'] ?? null,'summary'=>$_POST['summary'] ?? '',
                'visibility'=>$_POST['visibility'] ?? null,'audience'=>'district','schools_all'=>'1','grades_all'=>'1'];
            $file = document_upload($_FILES['file'] ?? null,$rules);
            document_create($db,$district,$input,$file);
        } elseif ($action === 'release' || $action === 'withdraw') {
            $id = auth_positive_id($_POST['document'] ?? null);
            $revision = auth_positive_id($_POST['revision'] ?? null);
            if ($id === null || $revision === null) {
                throw new InvalidArgumentException('Choose a valid document revision.');
            }
            if ($action === 'release') {
                document_release($db,$district,$id,$revision);
            } else {
                document_withdraw($db,$district,$id,$revision,is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '');
            }
        } else {
            throw new InvalidArgumentException('Choose a valid action.');
        }
        header('Location: documents.php?school='.$school,true,303);
        exit;
    }
} catch (SchoolScopeDenied) {
    http_response_code(403);
    $error = 'A verified district grant is required.';
    $rules = null;
} catch (DocumentInputInvalid | InvalidArgumentException | SchoolStateConflict $issue) {
    http_response_code(422);
    $error = $issue->getMessage();
} catch (Throwable) {
    http_response_code(503);
    $error = 'District documents are temporarily unavailable.';
    $rules = null;
    error_log('[district documents] Request failed.');
}
if ($rules !== null) {
    $rows = document_district_list($db,$district);
}
define('BS2_TEMPLATE',true);
require dirname(__DIR__,3).'/templates/shell/app.php';
require_once dirname(__DIR__,3).'/templates/ui/portal.php';
require __DIR__.'/../../lib/document_views.php';
$token = bs2_e(account_csrf_token('district-documents'));
shell_start([
    'title'=>'District documents','portal'=>'admin','css'=>['css/bs2-portal.css'],
    'person'=>['name'=>trim($viewer['firstName'].' '.$viewer['surName']),'role_label'=>'Administrator'],
    'nav'=>[['label'=>'District','items'=>[
        ['label'=>'Academic setup','href'=>bs2_url('portal/v2/admin/academic-setup.php')],
        ['label'=>'Documents','href'=>bs2_url('portal/v2/admin/documents.php'),'current'=>true],
    ]]],
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
    'alerts'=>$error === null ? [] : [['kind'=>'error','title'=>'District documents','text'=>$error]],
]);
?>
<form method="get">
    <?php ui_select(['id'=>'school','label'=>'School','options'=>$schools,'selected'=>$school]); ?>
    <?php ui_button(['label'=>'Open district','type'=>'submit','variant'=>'secondary']); ?>
</form>
<?php if ($rules !== null): ?>
<?php ui_card_start(['title'=>'Add a district-wide draft']); ?>
<form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= $token ?>">
    <input type="hidden" name="action" value="create">
    <?php ui_field(['id'=>'title','label'=>'Title','required'=>true]); ?>
    <?php ui_select(['id'=>'type','label'=>'Document type','options'=>array_map(static fn(array $type): string => $type['label'],$rules['types']),'required'=>true]); ?>
    <?php ui_select(['id'=>'visibility','label'=>'Visibility','options'=>['both'=>'Parents and students','parents'=>'Parents','students'=>'Students']]); ?>
    <?php ui_field(['id'=>'summary','label'=>'Summary']); ?>
    <?php document_file_field($rules,null); ?>
    <?php ui_button(['label'=>'Save draft','type'=>'submit']); ?>
</form>
<?php ui_card_end(); ?>
<?php foreach ($rows as $row): ?>
    <?php ui_card_start(['title'=>$row['title'],'sub'=>ucfirst($row['state'])]); ?>
    <?php if (in_array($row['state'],['draft','released'],true)): ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= $token ?>">
            <input type="hidden" name="document" value="<?= (int)$row['document_id'] ?>">
            <input type="hidden" name="revision" value="<?= (int)$row['revision'] ?>">
            <?php if ($row['state'] === 'draft'): ?>
                <p>Release this document to the district audience shown above.</p>
                <input type="hidden" name="action" value="release">
                <?php ui_button(['label'=>'Release to district','type'=>'submit']); ?>
            <?php else: ?>
                <input type="hidden" name="action" value="withdraw">
                <label>Withdrawal reason <textarea name="reason" maxlength="240" required></textarea></label>
                <?php ui_button(['label'=>'Withdraw document','type'=>'submit','variant'=>'secondary']); ?>
            <?php endif; ?>
        </form>
    <?php endif; ?>
    <?php ui_card_end(); ?>
<?php endforeach; ?>
<?php endif;
shell_end();
