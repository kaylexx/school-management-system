<?php

declare(strict_types=1);

require_once __DIR__ . '/../../lib/account_flow.php';
require_once __DIR__ . '/../../lib/db.php';
require_once __DIR__ . '/../../lib/academic_subjects.php';

$viewer = require_role(ROLE_ADMIN);
$db = db();
$actor = $viewer['userID'];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit;
}
$schools = [];
foreach (academic_subject_schools($db, $actor) as $item) {
    $schools[(int)$item['schoolID']] = $item['schoolName'];
}
$submitted = $method === 'POST' ? ($_POST['school'] ?? null) : ($_GET['school'] ?? null);
$school = $submitted === null && $method !== 'POST' ? array_key_first($schools) : auth_positive_id($submitted);
$allowed = $school !== null && isset($schools[$school]);
$error = null;
if ($method === 'POST') {
    if (!$allowed || !account_csrf_valid('academic-subject', $_POST['csrf'] ?? null)) {
        http_response_code(403);
        $error = 'This change is unavailable. Open an authorized school and try again.';
    } else {
        try {
            $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
            $id = $action === 'create' ? null : auth_positive_id($_POST['subject'] ?? null);
            academic_subject_change($db, $actor, $school, $action, $id, $_POST);
            $_SESSION['academic_subject_notice'] = match ($action) {
                'create' => 'Subject added.', 'update' => 'Subject saved.', 'archive' => 'Subject archived.',
            };
            header('Location: subjects.php?school=' . $school, true, 303);
            exit;
        } catch (SchoolScopeDenied) {
            http_response_code(403);
            $error = 'This change is unavailable.';
        } catch (InvalidArgumentException | SchoolStateConflict $issue) {
            http_response_code(422);
            $error = $issue->getMessage();
        } catch (Throwable $issue) {
            error_log('[academic subjects] Subject change failed (' . get_class($issue) . ').');
            http_response_code(503);
            $error = 'The subject could not be saved. Try again later.';
        }
    }
}
if (!$allowed && $submitted !== null) {
    http_response_code(403);
}

define('BS2_TEMPLATE', true);
require dirname(__DIR__, 3) . '/templates/shell/app.php';
$actionUrl = bs2_url('portal/v2/admin/subjects.php');
$notice = $_SESSION['academic_subject_notice'] ?? null;
unset($_SESSION['academic_subject_notice']);
$yearName = $allowed ? school_query($db, "SELECT y.year_name FROM academic_year y
    JOIN active_verified_school_grant g ON g.organization_id=y.organization_id
    WHERE g.administrator_id=? AND g.school_id=? AND y.status='current' LIMIT 1", [$actor,$school])->fetchColumn() : null;
$alerts = $error !== null ? [['kind' => 'error', 'title' => 'Subject change', 'text' => $error]]
    : (is_string($notice) ? [['kind' => 'success', 'title' => 'Subjects', 'text' => $notice]] : []);
shell_start([
    'title' => 'Subjects',
    'portal' => 'admin',
    'person' => ['name' => trim($viewer['firstName'] . ' ' . $viewer['surName']) ?: 'Account',
        'role_label' => 'Administrator', 'school_label' => null],
    'nav' => [['label' => 'Academic setup', 'items' => [
        ['label'=>'Schools','href'=>bs2_url('portal/v2/admin/academic-setup.php?view=schools'),'icon'=>'school'],
        ['label'=>'School years','href'=>bs2_url('portal/v2/admin/academic-setup.php?view=years'),'icon'=>'calendar'],
        ['label'=>'Grades and classes','href'=>bs2_url('portal/v2/admin/academic-setup.php?view=classes'),'icon'=>'layers'],
        ['label'=>'Subjects','href'=>$actionUrl,'icon'=>'book','current'=>true],
    ]]],
    'sign_out' => ['action' => bs2_url('portal/v2/sign-out.php'), 'csrf_field' => 'csrf', 'csrf_token' => account_csrf_token('sign-out')],
    'header' => [
        'description' => $allowed ? $schools[$school] . ' · ' . ($yearName ?: 'School year not configured') : null,
        'actions' => $allowed ? [['label'=>'Add subject','href'=>$actionUrl.'?school='.$school.'&add=1','variant'=>'primary']] : [],
    ],
    'alerts' => $alerts,
]);
if (!$allowed) {
    shell_state(['kind' => $submitted === null ? 'unavailable' : 'denied', 'title' => 'No school available',
        'text' => 'A verified school administration grant is required to manage subjects.']);
    shell_end();
    exit;
}
$subjects = academic_subjects($db, $actor, $school);
$grades = school_query($db, 'SELECT grade.grade_id,grade.grade_name FROM academic_grade grade
    WHERE grade.organization_id IN (SELECT organization_id FROM active_verified_school_grant
        WHERE administrator_id=? AND school_id=?) ORDER BY grade.display_order', [$actor,$school])->fetchAll(PDO::FETCH_KEY_PAIR);
$editId = auth_positive_id($_GET['subject'] ?? $_POST['subject'] ?? null);
$editing = null;
foreach ($subjects as $subject) {
    if ((int)$subject['subject_id'] === $editId && $subject['archived_at'] === null) {
        $editing = $subject;
        break;
    }
}
$query = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']),0,100) : '';
$gradeFilter = auth_positive_id($_GET['grade'] ?? null);
$filtered = array_values(array_filter($subjects, static fn(array $s): bool =>
    ($gradeFilter === null || (int)$s['catalogue_grade_id'] === $gradeFilter)
    && ($query === '' || mb_stripos($s['subject_name'],$query) !== false || mb_stripos($s['subject_code'],$query) !== false)));
$archive = $editing !== null && isset($_GET['archive']);
$panel = isset($_GET['add']) || $editing !== null || ($error !== null && $method === 'POST' && http_response_code() === 422);
?>
<link rel="stylesheet" href="<?= bs2_e(bs2_url('portal/v2/admin/academic-setup.css')) ?>">
<section class="academic-panel" aria-label="Subject list">
  <form method="get" action="<?= bs2_e($actionUrl) ?>" class="academic-toolbar">
    <?php ui_field(['id'=>'q','label'=>'Search subjects','type'=>'search','placeholder'=>'Name or code','value'=>$query,'maxlength'=>100]); ?>
    <?php ui_select(['id'=>'school','label'=>'School','options'=>$schools,'selected'=>(string)$school]); ?>
    <?php ui_select(['id'=>'filter-grade','name'=>'grade','label'=>'Grade','options'=>['all'=>'All grades']+$grades,'selected'=>$gradeFilter ?? 'all']); ?>
    <?php ui_button(['label'=>'Apply filters','type'=>'submit','variant'=>'secondary']); ?>
  </form>
  <p><?= count($filtered) ?> <?= count($filtered) === 1 ? 'subject' : 'subjects' ?>.</p>
<?php if ($filtered === []): ?>
  <?php ui_state(['kind'=>'empty','title'=>$subjects === [] ? 'No subjects yet' : 'No matching subjects',
      'text'=>$subjects === [] ? 'Add the first subject for this school.' : 'Change the filters and try again.']); ?>
<?php else: ?>
  <div class="academic-table-wrap">
    <table class="academic-table" role="table">
      <thead role="rowgroup"><tr role="row"><th scope="col">Subject</th><th scope="col">Grade</th><th scope="col">Teacher</th><th scope="col" class="academic-number">Credits</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
      <tbody role="rowgroup">
      <?php foreach ($filtered as $subject): ?>
        <tr role="row">
          <th scope="row" role="rowheader"><?= bs2_e($subject['subject_name']) ?><small><?= bs2_e($subject['subject_code']) ?></small></th>
          <td role="cell" data-label="Grade"><?= bs2_e($subject['gradeName']) ?></td>
          <td role="cell" data-label="Teacher">Not available</td>
          <td role="cell" data-label="Credits" class="academic-number"><?= bs2_e(rtrim(rtrim($subject['credits'], '0'), '.')) ?></td>
          <td role="cell" data-label="Status"><?php ui_status(['kind'=>$subject['archived_at'] === null ? 'info' : 'neutral','label'=>$subject['archived_at'] === null ? 'Not available' : 'Archived']); ?></td>
          <td role="cell" data-label="Actions"><?php if ($subject['archived_at'] === null): ?>
            <a href="<?= bs2_e($actionUrl . '?school=' . $school . '&subject=' . $subject['subject_id']) ?>"
               aria-label="<?= bs2_e('Open ' . $subject['subject_name']) ?>">Open</a>
          <?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
</section>
<?php if ($panel): ?>
<dialog open class="academic-panel academic-editor academic-dialog" id="academic-subject-dialog" aria-labelledby="subject-editor">
  <h2 id="subject-editor"><?= $archive ? 'Archive subject' : ($editing === null ? 'Add subject' : 'Edit subject') ?></h2>
  <?php if ($error !== null): ?><?php ui_alert(['kind'=>'error','title'=>'Check the subject','text'=>$error]); ?><?php endif; ?>
  <?php if (!$archive): ?>
  <form method="post" action="<?= bs2_e($actionUrl) ?>">
    <?php ui_csrf_input('csrf', account_csrf_token('academic-subject')); ?>
    <input type="hidden" name="school" value="<?= $school ?>">
    <input type="hidden" name="action" value="<?= $editing === null ? 'create' : 'update' ?>">
    <?php if ($editing !== null): ?><input type="hidden" name="subject" value="<?= (int)$editing['subject_id'] ?>"><?php endif; ?>
    <div class="ui-field-row">
      <?php ui_field(['id' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 100, 'value' => is_string($_POST['name'] ?? null) ? $_POST['name'] : ($editing['subject_name'] ?? '')]); ?>
      <?php ui_field(['id' => 'code', 'label' => 'Code', 'required' => true, 'maxlength' => 10, 'value' => is_string($_POST['code'] ?? null) ? $_POST['code'] : ($editing['subject_code'] ?? '')]); ?>
      <?php if ($grades === []): ?>
        <p>Add a grade in Grades and classes before saving a subject.</p>
      <?php else: ?>
        <?php ui_select(['id'=>'grade','label'=>'Grade','required'=>true,'options'=>$grades,'placeholder'=>'Choose a grade','selected'=>auth_positive_id($_POST['grade'] ?? null) ?? ($editing['catalogue_grade_id'] ?? null)]); ?>
      <?php endif; ?>
      <?php ui_field(['id' => 'credits', 'label' => 'Credits', 'required' => true, 'inputmode' => 'decimal', 'value' => is_string($_POST['credits'] ?? null) ? $_POST['credits'] : ($editing['credits'] ?? '1')]); ?>
    </div>
    <?php ui_button(['type' => 'submit', 'label' => $editing === null ? 'Add subject' : 'Save', 'disabled' => $grades === []]); ?>
    <?php ui_link_button(['label' => 'Cancel', 'href' => $actionUrl . '?school=' . $school, 'variant' => 'quiet']); ?>
  </form>
  <?php if ($editing !== null): ?>
      <?php ui_link_button(['label'=>'Archive subject','href'=>$actionUrl.'?school='.$school.'&subject='.$editing['subject_id'].'&archive=1','variant'=>'quiet']); ?>
  <?php endif; ?>
  <?php else: ?>
    <p>Archiving keeps the subject and its history. Its code stays reserved.</p>
    <form method="post" action="<?= bs2_e($actionUrl) ?>">
      <?php ui_csrf_input('csrf', account_csrf_token('academic-subject')); ?>
      <input type="hidden" name="school" value="<?= $school ?>">
      <input type="hidden" name="subject" value="<?= (int)$editing['subject_id'] ?>">
      <input type="hidden" name="action" value="archive">
      <?php ui_button(['type' => 'submit', 'label' => 'Confirm archive', 'variant' => 'danger']); ?>
      <?php ui_link_button(['label'=>'Cancel','href'=>$actionUrl.'?school='.$school,'variant'=>'quiet']); ?>
    </form>
  <?php endif; ?>
</dialog>
<script src="<?= bs2_e(bs2_url('portal/v2/admin/academic-setup.js')) ?>" defer></script>
<?php endif; ?>
<?php shell_end(); ?>