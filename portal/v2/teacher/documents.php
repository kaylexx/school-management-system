<?php
declare(strict_types=1);

/*
 * T-11 Documents (frames 159:10292 at 1440, 159:11241 at 390; V2-12, portal/lib/documents.php). Documents this
 * teacher prepared for the classes taught now: search by title, filter by class and status, Add document
 * (?new=1, the panel #doc-dialog). Save draft or Send for review; nothing is visible to students or
 * parents before the principal releases it. Each row opens the document (T-11 returned document).
 */

require_once dirname(__DIR__, 3) . '/portal/lib/teacher_attendance.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_directory.php';
require_once dirname(__DIR__, 3) . '/portal/lib/document_views.php';

teacher_precheck();
$context = teacher_context(require_role(ROLE_TEACHER));
$db = $context['db'];
$self = teacher_url('documents');
$search = principal_search_term($_GET['q'] ?? null);
$classFilter = auth_positive_id($_GET['class'] ?? null);
$statusFilter = is_string($_GET['status'] ?? null) && in_array($_GET['status'], ['draft', 'returned', 'review', 'released', 'withdrawn'], true) ? $_GET['status'] : null;
$panel = isset($_GET['new']) || $_SERVER['REQUEST_METHOD'] === 'POST';
$errors = [];
$formError = null;
$form = null;

try {
    $actor = document_actor($db, $context, ROLE_TEACHER);
    $classes = document_teacher_classes($db, $actor);
    $rows = document_teacher_list($db, $actor);
    $rules = document_rules($db, $actor['org']);
} catch (Throwable $e) {
    if (!$e instanceof SchoolScopeDenied) {
        error_log('[teacher] Documents unavailable (' . get_class($e) . ').');
    }
    http_response_code($e instanceof SchoolScopeDenied ? 403 : 503);
    teacher_page_start($context, 'Documents', 'documents');
    shell_state(['kind' => 'error', 'title' => 'Documents not available', 'text' => 'Nothing was changed. Try again in a few minutes.',
        'action' => ['href' => $self, 'label' => 'Try again']]);
    teacher_page_end();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = document_form_post();
    $op = ($_POST['op'] ?? null) === 'send' ? 'send' : 'save';
    if (document_post_too_large()) {
        http_response_code(413);
        $form = null;
        $errors['file'] = 'This file is too large. Choose a file of ' . document_size_label((int) $rules['max_bytes']) . ' or less.';
    } elseif (($_POST['action'] ?? null) !== 'document' || !teacher_csrf_valid('document', $_POST['csrf'] ?? null)) {
        http_response_code(400);
        $formError = 'This form has expired. Choose the file again and repeat.';
    } else {
        try {
            $file = document_upload($_FILES['file'] ?? null, $rules);
            $doc = document_create($db, $actor, $form, $file, $op === 'send' ? 'send' : null);
            $title = trim($form['title']);
            $op === 'send'
                ? teacher_redirect(teacher_url('document', ['id' => $doc]), 'Sent to ' . document_school_principal_name($db, $actor['school']) . ' for review',
                    'Students and parents cannot see it yet.')
                : teacher_redirect(teacher_url('document', ['id' => $doc]), 'Draft saved: ' . $title, 'Nobody else can see it. Send it for review when it is ready.');
        } catch (DocumentInputInvalid $e) {
            http_response_code(422);
            $errors = $e->errors;
        } catch (SchoolScopeDenied) {
            http_response_code(403);
            $formError = 'You no longer teach this class. Nothing was saved.';
        } catch (Throwable $e) {
            error_log('[teacher] Document not saved (' . get_class($e) . ').');
            http_response_code(503);
            $formError = 'Nothing was saved. Try again in a few minutes.';
        }
    }
}
$form ??= ['title' => '', 'type' => '', 'audience' => 'classes', 'visibility' => '', 'summary' => '',
    'class' => $classFilter !== null && isset($classes[$classFilter]) ? (string) $classFilter : (count($classes) === 1 ? (string) array_key_first($classes) : ''),
    'classes' => [], 'grades' => [], 'students' => []];

// Filters.
$needle = mb_strtolower($search, 'UTF-8');
$status = static fn(array $r): string => $r['state'] === 'draft' && $r['returned_at'] !== null ? 'returned' : $r['state'];
$shown = array_values(array_filter($rows, static fn(array $r): bool =>
    ($needle === '' || str_contains(mb_strtolower($r['title'], 'UTF-8'), $needle))
    && ($classFilter === null || (int) $r['class_id'] === $classFilter)
    && ($statusFilter === null || $status($r) === $statusFilter)));
$total = count($rows);
$returned = count(array_filter($rows, static fn(array $r): bool => $status($r) === 'returned'));
$types = array_map(static fn(array $t): string => $t['label'], $rules['types']);
$countText = ($shown === $rows ? $total . ($total === 1 ? ' document' : ' documents') : count($shown) . ' of ' . $total . ' documents')
    . ($returned > 0 ? '. ' . $returned . ($returned === 1 ? ' was' : ' were') . ' returned to you' : '');

teacher_page_start($context, 'Documents', 'documents', [
    'css' => ['css/bs2-teacher-documents.css'],
    'description' => 'Documents you have prepared for your classes',
    'actions' => $classes !== [] ? [['label' => 'Add document', 'href' => teacher_url('documents', ['new' => 1]), 'variant' => 'primary']] : [],
    'alerts' => array_values(array_filter([teacher_flash()])),
]);

if ($classes === []) {
    ui_state(['kind' => 'unavailable', 'title' => 'No classes yet', 'text' => 'Documents start when the principal assigns you a subject in a class for this school year.']);
} else {
?>
<form class="ui-worktools" id="work-tools" data-bs2-autosubmit method="get" action="<?= bs2_e($self) ?>" role="search">
  <div class="ui-field ui-worktools__search">
    <label class="ui-field__label" for="q">Search documents</label>
    <div class="ui-search"><?= bs2_icon_svg('search', null, 18) ?><input class="ui-field__control" id="q" name="q" type="search" placeholder="Title" maxlength="80" autocomplete="off" value="<?= bs2_e($search) ?>"></div>
  </div>
  <button type="button" class="ui-btn ui-btn--secondary ui-worktools__open" data-work-filters-open data-bs2-js hidden aria-haspopup="dialog" aria-controls="work-filters"><?= bs2_icon_svg('filter', null, 18) ?>Filters<?php if ($classFilter !== null || $statusFilter !== null): ?><span class="bs2-visually-hidden"> (on)</span><?php endif; ?></button>
  <dialog class="ui-worktools__filters" id="work-filters" aria-labelledby="work-filters-title">
    <div class="ui-sidepanel__head"><h2 class="ui-sidepanel__title" id="work-filters-title">Filters</h2><button type="button" class="bs2-icon-btn bs2-icon-btn--plain" data-work-close aria-label="Close"><?= bs2_icon_svg('close') ?></button></div>
    <div class="ui-worktools__fields">
<?php
    echo '<div class="ui-worktools__select">';
    ui_select(['id' => 'class', 'label' => 'Class', 'placeholder' => 'All my classes', 'options' => $classes, 'selected' => $classFilter]);
    echo '</div><div class="ui-worktools__select">';
    ui_select(['id' => 'status', 'label' => 'Status', 'placeholder' => 'All', 'selected' => $statusFilter,
        'options' => ['draft' => 'Draft', 'returned' => 'Returned', 'review' => 'Waiting for review', 'released' => 'Released', 'withdrawn' => 'Withdrawn']]);
    echo '</div>';
?>
    </div>
    <div class="ui-sidepanel__actions"><a class="ui-btn ui-btn--secondary" href="<?= bs2_e(teacher_url('documents', $search !== '' ? ['q' => $search] : [])) ?>">Clear filters</a><button type="submit" class="ui-btn ui-btn--primary">Show documents</button></div>
  </dialog>
  <button type="submit" class="ui-btn ui-btn--secondary ui-worktools__submit"><?= bs2_icon_svg('search', null, 18) ?>Search</button>
  <p class="ui-worktools__count" role="status" data-work-count data-total="<?= $total ?>"><?= bs2_e($countText) ?></p>
</form>
<div class="ui-worklist__loading" data-work-loading hidden>
<?php ui_state(['kind' => 'loading', 'title' => 'Loading your documents', 'text' => 'Fetching drafts and sent documents.']); ?>
</div>
<?php
    if ($shown === []) {
        ui_state($total > 0
            ? ['kind' => 'no_results', 'title' => 'No document matches', 'text' => 'Check the title or clear the filters.', 'action' => ['href' => $self, 'label' => 'Clear filters']]
            : ['kind' => 'empty', 'title' => 'No documents yet', 'text' => 'Add the first document for one of your classes.',
                'action' => ['href' => teacher_url('documents', ['new' => 1]), 'label' => 'Add document']]);
    } else {
        $for = static fn(array $r): string => $r['audience'] === 'students' ? 'Class ' . $r['class_name'] . ' · ' . $r['for_label'] : 'Class ' . $r['class_name'];
?>
<div class="ui-worklist t11-docs" data-work-list>
  <div class="ui-worktable" role="table" aria-label="Documents you prepared, newest change first">
    <div role="rowgroup">
      <div class="ui-worktable__row ui-worktable__head" role="row"><span role="columnheader">Document</span><span role="columnheader">For</span><span role="columnheader">Who can see it</span><span role="columnheader">Changed</span><span role="columnheader">Status</span><span role="columnheader" class="ui-end">Actions</span></div>
    </div>
    <div role="rowgroup">
<?php foreach ($shown as $r): ?>
      <div class="ui-worktable__row" role="row" id="doc-<?= (int) $r['document_id'] ?>">
        <span role="rowheader" class="ui-worktable__name"><strong><?= bs2_e($r['title']) ?></strong><small><?= bs2_e($types[$r['doc_type']] ?? $r['doc_type']) ?></small></span>
        <span role="cell"><?= bs2_e($for($r)) ?></span>
        <span role="cell"><?= $r['visibility'] === null ? 'Not chosen yet' : bs2_e(DOCUMENT_VISIBILITY[$r['visibility']]) ?></span>
        <span role="cell"><?= bs2_e(document_day_label($r['changed_at'])) ?></span>
        <span role="cell"><?php ui_status(document_status($r)); ?></span>
        <span role="cell" class="ui-end"><a class="ui-btn ui-btn--quiet ui-worktable__action" href="<?= bs2_e(teacher_url('document', ['id' => $r['document_id']])) ?>">Open<span class="bs2-visually-hidden"> <?= bs2_e($r['title']) ?></span></a></span>
      </div>
<?php endforeach; ?>
    </div>
  </div>
  <ul class="ui-workcards" aria-label="Documents you prepared, newest change first">
<?php foreach ($shown as $r): ?>
    <li><a class="ui-workcards__link" href="<?= bs2_e(teacher_url('document', ['id' => $r['document_id']])) ?>">
      <span class="ui-workcards__text"><strong><?= bs2_e($r['title']) ?></strong><span><?= bs2_e($for($r) . ' · ' . ($r['visibility'] === null ? 'Not chosen yet' : DOCUMENT_VISIBILITY[$r['visibility']])) ?></span></span>
      <?php ui_status(document_status($r)); ?>
      <?= bs2_icon_svg('chevron-right', null, 18) ?>
    </a></li>
<?php endforeach; ?>
  </ul>
</div>
<?php
    }
}

if ($panel && $classes !== []) {
    $groups = [];
    foreach ($classes as $id => $label) {
        $students = document_class_students($db, $actor['school'], $id);
        $groups[$id] = ['label' => $label, 'students' => $students];
        $classes[$id] = $label . ' · ' . count($students) . (count($students) === 1 ? ' student' : ' students');
    }
    document_panel(['id' => 'doc-dialog', 'title' => 'Add document', 'return' => $self, 'action' => $self, 'csrf' => ['document', teacher_csrf_token('document')],
        'text' => 'Students and parents see nothing until the principal releases it.',
        'hidden' => ['action' => 'document'], 'role' => ROLE_TEACHER, 'form' => $form, 'errors' => $errors, 'error' => $formError, 'rules' => $rules,
        'classes' => $classes, 'grades' => [], 'groups' => $groups, 'current' => null,
        'buttons' => [['save', 'Save draft', 'secondary'], ['send', 'Send for review', 'primary']]]);
}
teacher_page_end($classes !== [] ? array_merge(['bs2-assignments.js'], $panel ? ['bs2-documents.js'] : []) : []);
