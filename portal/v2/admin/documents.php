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
$notice = $_SESSION['district_document_notice'] ?? null;
unset($_SESSION['district_document_notice']);
$mode = ($_GET['tab'] ?? null) === 'rules' ? 'rules' : 'documents';
$adding = ($_GET['add'] ?? null) === '1';
try {
    $scope = $school && isset($schools[$school]) ? academic_scope($db,$actor,$school) : null;
    if (!$scope) {
        throw new SchoolScopeDenied();
    }
    $org = (int)$scope['organization_id'];
    $district = document_admin_actor($db,$actor,$org);
    $rules = document_rules($db,$org);
    $rows = document_district_list($db,$district);
    $edit = auth_positive_id($_GET['edit'] ?? null);
    if ($edit !== null) {
        $opened = document_staff_open($db,$district,$edit);
        $editing = $opened['doc'];
        $history = $opened['history'];
        $available = $opened['actions'];
    }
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
            $types = is_array($_POST['types'] ?? null) ? $_POST['types'] : [];
            foreach (array_keys($types) as $key) {
                if (is_array($types[$key]) && ($types[$key]['remove'] ?? null) === '1') {
                    unset($types[$key]);
                }
            }
            $newKey = is_string($_POST['new_type_key'] ?? null) ? trim($_POST['new_type_key']) : '';
            $newLabel = is_string($_POST['new_type_label'] ?? null) ? trim($_POST['new_type_label']) : '';
            if ($newKey !== '' || $newLabel !== '') {
                if (!preg_match('/\A[a-z][a-z0-9_]{1,39}\z/', $newKey) || $newLabel === '' || array_key_exists($newKey,$rules['types'])) {
                    throw new InvalidArgumentException('Enter a new type key and label. Use letters, numbers or underscores in the key.');
                }
                $types[$newKey] = ['label'=>$newLabel,'teacher'=>($_POST['new_type_teacher'] ?? null) === '1'];
            }
            document_rules_save($db,$actor,$org,['types'=>$types,'file_types'=>$files,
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
        $_SESSION['district_document_notice'] = match ($action) {
            'create'=>'District draft saved.', 'update'=>'Changes saved.', 'release'=>'Document released.',
            'withdraw'=>'Document withdrawn.', 'rules'=>'Rules saved.', default=>'New document version prepared.',
        };
        header('Location: documents.php?school='.$school.($action === 'rules' ? '&tab=rules' : ''),true,303);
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
define('BS2_TEMPLATE',true);
require dirname(__DIR__,3).'/templates/shell/app.php';
require_once dirname(__DIR__,3).'/templates/ui/portal.php';
require __DIR__.'/../../lib/document_views.php';
require __DIR__.'/../../lib/academic_setup_views.php';
$token = bs2_e(account_csrf_token('district-documents'));
require_once __DIR__.'/../../lib/admin_navigation.php';
shell_start([
    'title'=>'Documents','portal'=>'admin','css'=>['css/bs2-portal.css','css/bs2-admin-documents.css'],
    'person'=>['name'=>trim($viewer['firstName'].' '.$viewer['surName']),'role_label'=>'Administrator'],
    'account_links'=>admin_account_links($rules !== null ? $school : null),
    'nav'=>admin_portal_navigation('documents',$rules !== null ? $school : null),
    'header'=>[
        'description'=>'District documents for all schools, or for chosen schools',
        'actions'=>$rules !== null && $mode === 'documents'
            ? [['label'=>'Add document','href'=>bs2_url('portal/v2/admin/documents.php').'?school='.(int)$school.'&add=1']] : [],
    ],
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
    'alerts'=>$error !== null ? [['kind'=>'error','title'=>'District documents','text'=>$error]]
        : (is_string($notice) ? [['kind'=>'success','title'=>'District documents','text'=>$notice]] : []),
]);
?>
<link rel="stylesheet" href="<?= bs2_e(bs2_url('portal/v2/admin/academic-setup.css')) ?>">
<?php if (count($schools) > 1 || $rules === null): ?>
<form method="get" class="academic-toolbar">
    <?php ui_select(['id'=>'school','label'=>'School','options'=>$schools,'selected'=>$school]); ?>
    <?php ui_button(['label'=>'Open district','type'=>'submit','variant'=>'secondary']); ?>
</form>
<?php endif; ?>
<?php if ($rules !== null): ?>
<?php
$districtSchools = school_query($db,'SELECT s.schoolID,s.schoolName FROM schooltable s
    JOIN organization_school_scope o ON o.current_school_id=s.schoolID
    WHERE o.organization_id=? AND o.confirmed_at<=UTC_TIMESTAMP(6) ORDER BY s.schoolName',[$org])->fetchAll(PDO::FETCH_KEY_PAIR);
$grades = school_query($db,'SELECT grade_id,grade_name FROM academic_grade WHERE organization_id=? ORDER BY grade_name',[$org])->fetchAll(PDO::FETCH_KEY_PAIR);
$base = bs2_url('portal/v2/admin/documents.php').'?school='.(int)$school;
ui_tabs(['items'=>[
    ['label'=>'District documents','href'=>$base,'current'=>$mode==='documents'],
    ['label'=>'Rules','href'=>$base.'&tab=rules','current'=>$mode==='rules'],
]]);
if ($mode === 'documents'):
    $search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']),0,120) : '';
    $target = auth_positive_id($_GET['target'] ?? null);
    $state = in_array($_GET['state'] ?? null,['draft','released','withdrawn'],true) ? $_GET['state'] : '';
    $visible = array_filter($rows,static fn(array $row): bool =>
        ($search === '' || mb_stripos($row['title'],$search)!==false)
        && ($state === '' || $row['state']===$state)
        && ($target === null || (isset($districtSchools[$target]) && ((bool)$row['all_schools']
            || in_array($target,array_map('intval',$row['targets']['school'] ?? []),true)))));
?>
<form method="get" class="document-filters">
    <input type="hidden" name="school" value="<?= (int)$school ?>">
    <?php ui_field(['id'=>'q','label'=>'Search documents','placeholder'=>'Title','type'=>'search','value'=>$search,'maxlength'=>120]); ?>
    <?php ui_select(['id'=>'target','label'=>'School','options'=>[''=>'All schools']+$districtSchools,'selected'=>$target]); ?>
    <?php ui_select(['id'=>'state','label'=>'Status','options'=>[''=>'All','draft'=>'Draft','released'=>'Released','withdrawn'=>'Withdrawn'],'selected'=>$state]); ?>
    <?php ui_button(['label'=>'Apply filters','type'=>'submit','variant'=>'secondary']); ?>
</form>
<?php
?>
<p class="document-count" role="status"><?= count($visible) ?> <?= count($visible) === 1 ? 'document' : 'documents' ?></p>
<?php if ($visible): ?>
<div class="document-list">
  <table aria-label="District documents" role="table">
    <thead role="rowgroup"><tr role="row">
      <?php foreach (['Document','For','Who can see it','Changed','Status','Actions'] as $heading): ?>
        <th scope="col" role="columnheader"><?= bs2_e($heading) ?></th>
      <?php endforeach; ?>
    </tr></thead>
    <tbody role="rowgroup">
    <?php foreach ($visible as $row): ?>
      <tr role="row">
        <th scope="row" role="rowheader"><?= bs2_e($row['title']) ?>
          <small><?= bs2_e($rules['types'][$row['doc_type']]['label'] ?? $row['doc_type']) ?></small>
        </th>
        <td role="cell" data-label="For"><?= bs2_e($row['for_label']) ?></td>
        <td role="cell" data-label="Who can see it"><?= bs2_e(DOCUMENT_VISIBILITY[$row['visibility']] ?? 'Confirmed on release') ?></td>
        <td role="cell" data-label="Changed"><?= bs2_e(document_day_label($row['changed_at'])) ?></td>
        <td role="cell" data-label="Status"><?php ui_status(['label'=>ucfirst($row['state']),'kind'=>$row['state']==='released' ? 'success' : 'neutral']); ?></td>
        <td role="cell" data-label="Actions"><a href="<?= bs2_e($base.'&edit='.(int)$row['document_id']) ?>" aria-label="Open <?= bs2_e($row['title']) ?>">Open</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php else:
    shell_state(['kind'=>'empty','title'=>$rows ? 'No documents match' : 'No district documents yet',
        'text'=>$rows ? 'Clear the filters to see other documents.' : 'Add a district document to get started.',
        'action'=>['href'=>$rows ? $base : $base.'&add=1','label'=>$rows ? 'Clear filters' : 'Add document']]);

endif;
if ($editing || $adding):
$selected = $editing['targets'] ?? [];
$canEdit = $editing === null || in_array('change',$available,true);
ui_dialog_start(['id'=>'district-document-detail','title'=>$editing ? $editing['title'] : 'Add document','return'=>$base,'panel'=>true]);
echo '<div class="ui-sidepanel__body">';
if ($error !== null) { ui_alert(['kind'=>'error','title'=>'Document not saved','text'=>$error]); }
?>
<?php if ($canEdit): ?>
<form method="post" enctype="multipart/form-data" id="district-document-form" class="ui-stack">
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
</form>
<?php endif; ?>
<?php if ($editing): ?>
    <h3>Version history</h3>
    <?php if (!$history): ?><p>No versions available.</p><?php endif; ?>
    <ul>
        <?php foreach ($history as $version): ?>
            <li><?= $version['version_no'] === null ? '' : 'Version '.(int)$version['version_no'].' · ' ?>
                <?= bs2_e(ucfirst(str_replace(['_','-'],' ',$version['action']))) ?>
                · <?= bs2_e(document_time_label($version['occurred_at'])) ?></li>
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
<?php if ($editing && array_intersect($available,['release','withdraw'])): ?>
    <details>
        <summary><?= in_array('release',$available,true) ? 'Release to district' : 'Withdraw document' ?></summary>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= $token ?>">
            <input type="hidden" name="document" value="<?= (int)$editing['document_id'] ?>">
            <input type="hidden" name="revision" value="<?= (int)$editing['revision'] ?>">
            <?php if (in_array('release',$available,true)): ?>
                <p>The document will be available to its selected district audience.</p>
                <input type="hidden" name="action" value="release">
                <?php ui_button(['label'=>'Confirm release','type'=>'submit']); ?>
            <?php else: ?>
                <input type="hidden" name="action" value="withdraw">
                <label>Withdrawal reason <textarea name="reason" maxlength="240" required></textarea></label>
                <?php ui_button(['label'=>'Confirm withdrawal','type'=>'submit','variant'=>'secondary']); ?>
            <?php endif; ?>
        </form>
    </details>
<?php endif; ?>
</div>
<div class="ui-sidepanel__actions">
    <?php ui_link_button(['label'=>'Cancel','href'=>$base,'variant'=>'secondary']); ?>
    <?php if ($canEdit): ?><button class="ui-btn ui-btn--primary" type="submit" form="district-document-form"><span class="ui-btn__label"><?= $editing ? 'Save changes' : 'Save draft' ?></span></button><?php endif; ?>
</div>
<?php ui_dialog_end(); ?>
<script src="<?= bs2_e(bs2_asset('js/bs2-portal.js')) ?>" defer></script>
<?php endif; ?>
<?php else: ?>
<section class="academic-panel" aria-labelledby="district-document-rules">
    <h2 id="district-document-rules">Document rules</h2>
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
        <fieldset>
            <legend>Add a document type</legend>
            <label>New type key <input name="new_type_key" maxlength="40"></label>
            <label>New type name <input name="new_type_label" maxlength="60"></label>
            <label><input type="checkbox" name="new_type_teacher" value="1"> Teachers may prepare this type</label>
        </fieldset>
        <label>File types (one MIME type and its extensions per line)
            <textarea name="accepted_files" required><?php foreach ($rules['file_types'] as $mime=>$types) {
                echo bs2_e($mime.'='.implode(',',$types))."\n";
            } ?></textarea>
        </label>
        <label>Maximum file size in bytes <input type="number" name="max_bytes" min="1024" max="41943040" required value="<?= (int)$rules['max_bytes'] ?>"></label>
        <?php ui_button(['label'=>'Save rules','type'=>'submit']); ?>
    </form>
</section>
<?php endif; endif;
shell_end();
