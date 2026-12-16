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
$alerts = $error !== null ? [['kind' => 'error', 'title' => 'Subject change', 'text' => $error]]
    : (is_string($notice) ? [['kind' => 'success', 'title' => 'Subjects', 'text' => $notice]] : []);
shell_start([
    'title' => 'Subjects',
    'portal' => 'admin',
    'person' => ['name' => trim($viewer['firstName'] . ' ' . $viewer['surName']) ?: 'Account',
        'role_label' => 'Administrator', 'school_label' => $allowed ? $schools[$school] : null],
    'nav' => [['label' => 'Academic setup', 'items' => [['label' => 'Subjects', 'href' => $actionUrl, 'icon' => 'book', 'current' => true]]]],
    'sign_out' => ['action' => bs2_url('portal/v2/sign-out.php'), 'csrf_field' => 'csrf', 'csrf_token' => account_csrf_token('sign-out')],
    'header' => ['description' => 'Manage the subjects offered by each school. Principals assign teachers.'],
    'alerts' => $alerts,
]);
if (!$allowed) {
    shell_state(['kind' => $submitted === null ? 'unavailable' : 'denied', 'title' => 'No school available',
        'text' => 'A verified school administration grant is required to manage subjects.']);
    shell_end();
    exit;
}
$subjects = academic_subjects($db, $actor, $school);
$grades = $db->query('SELECT gradeID, gradeName FROM gradetable ORDER BY gradeID')->fetchAll(PDO::FETCH_KEY_PAIR);
$editId = auth_positive_id($_GET['subject'] ?? $_POST['subject'] ?? null);
$editing = null;
foreach ($subjects as $subject) {
    if ((int)$subject['subject_id'] === $editId && $subject['archived_at'] === null) {
        $editing = $subject;
        break;
    }
}
$panel = isset($_GET['add']) || $editing !== null || ($error !== null && $method === 'POST' && http_response_code() === 422);
?>
<link rel="stylesheet" href="<?= bs2_e(bs2_url('portal/v2/admin/academic-setup.css')) ?>">
<section class="academic-panel" aria-label="Subject list">
  <form method="get" action="<?= bs2_e($actionUrl) ?>" class="academic-toolbar">
    <?php ui_select(['id' => 'school', 'label' => 'School', 'options' => $schools, 'selected' => (string)$school]); ?>
    <?php ui_button(['label' => 'Show subjects', 'type' => 'submit', 'variant' => 'secondary']); ?>
    <?php ui_link_button(['label' => 'Add subject', 'href' => $actionUrl . '?school=' . $school . '&add=1', 'variant' => 'primary']); ?>
  </form>
<?php if ($subjects === []): ?>
  <?php ui_state(['kind' => 'empty', 'title' => 'No subjects yet', 'text' => 'Add the first subject for this school.']); ?>
<?php else: ?>
  <div class="academic-table-wrap">
    <table class="academic-table" role="table">
      <thead role="rowgroup"><tr role="row"><th scope="col">Subject</th><th scope="col">Code</th><th scope="col">Grade</th><th scope="col">Credits</th><th scope="col">Teacher</th><th scope="col">Status</th></tr></thead>
      <tbody role="rowgroup">
      <?php foreach ($subjects as $subject): ?>
        <tr role="row">
          <th scope="row" role="rowheader"><?php if ($subject['archived_at'] === null): ?>
            <a href="<?= bs2_e($actionUrl . '?school=' . $school . '&subject=' . $subject['subject_id']) ?>"><?= bs2_e($subject['subject_name']) ?></a>
          <?php else: ?><?= bs2_e($subject['subject_name']) ?><?php endif; ?></th>
          <td role="cell" data-label="Code"><?= bs2_e($subject['subject_code']) ?></td>
          <td role="cell" data-label="Grade"><?= bs2_e($subject['gradeName']) ?></td>
          <td role="cell" data-label="Credits"><?= bs2_e(rtrim(rtrim($subject['credits'], '0'), '.')) ?></td>
          <td role="cell" data-label="Teacher">—</td>
          <td role="cell" data-label="Status"><?= $subject['archived_at'] === null ? 'Needs a teacher' : 'Archived' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
</section>
<?php if ($panel): ?>
<section class="academic-panel academic-editor" aria-labelledby="subject-editor">
  <h2 id="subject-editor"><?= $editing === null ? 'Add subject' : 'Edit subject' ?></h2>
  <form method="post" action="<?= bs2_e($actionUrl) ?>">
    <?php ui_csrf_input('csrf', account_csrf_token('academic-subject')); ?>
    <input type="hidden" name="school" value="<?= $school ?>">
    <input type="hidden" name="action" value="<?= $editing === null ? 'create' : 'update' ?>">
    <?php if ($editing !== null): ?><input type="hidden" name="subject" value="<?= (int)$editing['subject_id'] ?>"><?php endif; ?>
    <div class="ui-field-row">
      <?php ui_field(['id' => 'name', 'label' => 'Name', 'required' => true, 'maxlength' => 100, 'value' => is_string($_POST['name'] ?? null) ? $_POST['name'] : ($editing['subject_name'] ?? '')]); ?>
      <?php ui_field(['id' => 'code', 'label' => 'Code', 'required' => true, 'maxlength' => 10, 'value' => is_string($_POST['code'] ?? null) ? $_POST['code'] : ($editing['subject_code'] ?? '')]); ?>
      <?php ui_select(['id' => 'grade', 'label' => 'Grade', 'required' => true, 'options' => $grades, 'placeholder' => 'Choose a grade', 'selected' => auth_positive_id($_POST['grade'] ?? null) ?? ($editing['grade_id'] ?? null)]); ?>
      <?php ui_field(['id' => 'credits', 'label' => 'Credits', 'required' => true, 'inputmode' => 'decimal', 'value' => is_string($_POST['credits'] ?? null) ? $_POST['credits'] : ($editing['credits'] ?? '1')]); ?>
    </div>
    <?php ui_button(['type' => 'submit', 'label' => $editing === null ? 'Add subject' : 'Save']); ?>
    <?php ui_link_button(['label' => 'Cancel', 'href' => $actionUrl . '?school=' . $school, 'variant' => 'quiet']); ?>
  </form>
  <?php if ($editing !== null): ?>
  <details class="academic-archive">
    <summary>Archive subject</summary>
    <p>Archiving keeps the subject and its history.</p>
    <form method="post" action="<?= bs2_e($actionUrl) ?>">
      <?php ui_csrf_input('csrf', account_csrf_token('academic-subject')); ?>
      <input type="hidden" name="school" value="<?= $school ?>">
      <input type="hidden" name="subject" value="<?= (int)$editing['subject_id'] ?>">
      <input type="hidden" name="action" value="archive">
      <?php ui_button(['type' => 'submit', 'label' => 'Confirm archive', 'variant' => 'danger']); ?>
    </form>
  </details>
  <?php endif; ?>
</section>
<?php endif; ?>
<?php shell_end(); ?>