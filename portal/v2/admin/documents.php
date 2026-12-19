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
$editing = null;
$history = [];
$available = [];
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
        if (in_array($action,['create','update'],true)) {
            $input = ['title'=>$_POST['title'] ?? null,'type'=>$_POST['type'] ?? null,'summary'=>$_POST['summary'] ?? '',
                'visibility'=>$_POST['visibility'] ?? null,'audience'=>'district','schools_all'=>$_POST['schools_all'] ?? '1','grades_all'=>$_POST['grades_all'] ?? '1',
                'schools'=>$_POST['schools'] ?? [],'grades'=>$_POST['grades'] ?? []];
            if ($action === 'create') {
                document_create($db,$district,$input,document_upload($_FILES['file'] ?? null,$rules));
            } else {
                $id = auth_positive_id($_POST['document'] ?? null);
                $revision = filter_var($_POST['revision'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
                if ($id === null || $revision === false) {
                    throw new InvalidArgumentException('Choose a valid document revision.');
                }
                $upload = $_FILES['file'] ?? null;
                $file = is_array($upload) && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
                    ? document_upload($upload,$rules) : null;
                document_update($db,$district,$id,$revision,$input,$file);
            }
        } elseif ($action === 'rules') {
            $files = [];
            foreach (preg_split('/\R/',(string)($_POST['accepted_files'] ?? '')) as $line) {
                if (trim($line) === '') {
                    continue;
                }
                $parts = explode('=',trim($line),2);
                if (count($parts) !== 2) {
                    throw new InvalidArgumentException('Enter file types as mime=extensions.');
                }
                $files[trim($parts[0])] = preg_split('/\s*,\s*/',trim($parts[1]));
            }
            document_rules_save($db,$actor,$org,['types'=>$_POST['types'] ?? [],'file_types'=>$files,
                'max_bytes'=>$_POST['max_bytes'] ?? null]);

        } elseif (in_array($action,['release','withdraw','replace','new-version'],true)) {
            $id = auth_positive_id($_POST['document'] ?? null);
            $revision = filter_var($_POST['revision'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
            if ($id === null || $revision === false) {
                throw new InvalidArgumentException('Choose a valid document revision.');
            }
            if ($action === 'release') {
                document_release($db,$district,$id,$revision);
            } elseif ($action === 'withdraw') {
                document_withdraw($db,$district,$id,$revision,is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '');
            } elseif ($action === 'replace') {
                document_replace_file($db,$district,$id,$revision,document_upload($_FILES['file'] ?? null,$rules));
            } else {
                document_new_version($db,$district,$id,$revision);
            }
        } else {
            throw new InvalidArgumentException('Choose a valid action.');
        }
        header('Location: documents.php?school='.$school,true,303);
        exit;
    }
    $rows = document_district_list($db,$district);
    $edit = auth_positive_id($_GET['edit'] ?? null);
    if ($edit !== null) {
        $opened = document_staff_open($db,$district,$edit);
        $editing = $opened['doc'];
        $history = $opened['history'];
        $available = $opened['actions'];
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
<?php
$districtSchools = school_query($db,'SELECT s.schoolID,s.schoolName FROM schooltable s
    JOIN organization_school_scope o ON o.current_school_id=s.schoolID
    WHERE o.organization_id=? AND o.confirmed_at<=UTC_TIMESTAMP(6) ORDER BY s.schoolName',[$org])->fetchAll(PDO::FETCH_KEY_PAIR);
$grades = school_query($db,'SELECT grade_id,grade_name FROM academic_grade WHERE organization_id=? ORDER BY grade_name',[$org])->fetchAll(PDO::FETCH_KEY_PAIR);
$selected = $editing['targets'] ?? [];
$canEdit = $editing === null || in_array('change',$available,true);
ui_card_start(['title'=>$editing ? $editing['title'] : 'Add a district document']);
?>
<?php if ($canEdit): ?>
<form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= $token ?>">
    <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
    <?php if ($editing): ?>
        <input type="hidden" name="document" value="<?= (int)$editing['document_id'] ?>">
        <input type="hidden" name="revision" value="<?= (int)$editing['revision'] ?>">
    <?php endif; ?>
    <?php ui_field(['id'=>'title','label'=>'Title','required'=>true,'value'=>$editing['title'] ?? '']); ?>
    <?php ui_select(['id'=>'type','label'=>'Document type','options'=>array_map(static fn(array $type): string => $type['label'],$rules['types']),'selected'=>$editing['doc_type'] ?? null,'required'=>true]); ?>
    <?php ui_select(['id'=>'visibility','label'=>'Visibility','options'=>['both'=>'Parents and students','parents'=>'Parents','students'=>'Students'],'selected'=>$editing['visibility'] ?? 'both']); ?>
    <?php ui_field(['id'=>'summary','label'=>'Summary','value'=>$editing['summary'] ?? '']); ?>
    <?php $currentFile = $editing === null ? null : ['name'=>$editing['file_name'],'bytes'=>$editing['file_bytes']];
    document_file_field($rules,$currentFile,'',$editing === null);
    foreach (['schools'=>[$districtSchools,'school'],'grades'=>[$grades,'grade']] as $group=>[$choices,$kind]): ?>
        <fieldset>
            <legend><?= ucfirst($group) ?></legend>
            <label><select name="<?= $group ?>_all" aria-label="<?= ucfirst($group) ?> audience">
                <option value="1">All <?= $group ?></option>
                <option value="0"<?= $editing && !(int)$editing['all_'.$group] ? ' selected' : '' ?>>Selected <?= $group ?></option>
            </select></label>
            <?php foreach ($choices as $id=>$name): ?>
                <label><input type="checkbox" name="<?= $group ?>[]" value="<?= (int)$id ?>"<?= in_array((int)$id,array_map('intval',$selected[$kind] ?? []),true) ? ' checked' : '' ?>><?= bs2_e($name) ?></label>
            <?php endforeach; ?>
        </fieldset>
    <?php endforeach; ?>
    <?php ui_button(['label'=>$editing ? 'Save changes' : 'Save draft','type'=>'submit']); ?>
</form>
<?php endif; ?>
<?php if ($editing): ?>
    <h3>Version history</h3>
    <?php if (!$history): ?><p>No versions available.</p><?php endif; ?>
    <ul>
        <?php foreach ($history as $version): ?>
            <li><?= $version['version_no'] === null ? '' : 'Version '.(int)$version['version_no'].' ? ' ?>
                <?= bs2_e(ucfirst(str_replace(['_','-'],' ',$version['action']))) ?>
                ? <?= bs2_e(document_time_label($version['occurred_at'])) ?></li>
        <?php endforeach; ?>
    </ul>
    <?php if (array_intersect($available,['replace','new_version'])): ?>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= $token ?>">
            <input type="hidden" name="document" value="<?= (int)$editing['document_id'] ?>">
            <input type="hidden" name="revision" value="<?= (int)$editing['revision'] ?>">
            <?php if (in_array('replace',$available,true)): ?>
                <input type="hidden" name="action" value="replace">
                <?php document_file_field($rules,null); ?>
                <?php ui_button(['label'=>'Prepare a replacement file','type'=>'submit']); ?>
            <?php else: ?>
                <input type="hidden" name="action" value="new-version">
                <?php ui_button(['label'=>'Prepare a new version','type'=>'submit']); ?>
            <?php endif; ?>
        </form>
    <?php endif; ?>
<?php endif; ?>
<?php ui_card_end(); ?>
<?php foreach ($rows as $row): ?>
    <?php ui_card_start(['title'=>$row['title'],'sub'=>ucfirst($row['state'])]); ?>
    <?php ui_link_button(['label'=>'Open document','href'=>'documents.php?school='.$school.'&edit='.(int)$row['document_id']]); ?>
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
<details>
    <summary>Document rules</summary>
    <?php if ($rules['example']): ?><p>Example settings are in use.</p><?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= $token ?>">
        <input type="hidden" name="action" value="rules">
        <?php foreach ($rules['types'] as $key=>$type): ?>
            <fieldset>
                <legend><?= bs2_e($key) ?></legend>
                <label>Name <input name="types[<?= bs2_e($key) ?>][label]" required maxlength="60" value="<?= bs2_e($type['label']) ?>"></label>
                <label><input type="checkbox" name="types[<?= bs2_e($key) ?>][teacher]" value="1"<?= $type['teacher'] ? ' checked' : '' ?>> Teachers may prepare</label>
            </fieldset>
        <?php endforeach; ?>
        <label>File types (one MIME type and its extensions per line)
            <textarea name="accepted_files" required><?php foreach ($rules['file_types'] as $mime=>$types) {
                echo bs2_e($mime.'='.implode(',',$types))."\n";
            } ?></textarea>
        </label>
        <label>Maximum file size in bytes <input type="number" name="max_bytes" min="1024" max="41943040" required value="<?= (int)$rules['max_bytes'] ?>"></label>
        <?php ui_button(['label'=>'Save rules','type'=>'submit']); ?>
    </form>
</details>
<?php endif;
shell_end();
