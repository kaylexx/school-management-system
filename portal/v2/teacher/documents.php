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
    'description' => 'Documents you have prepared for your classes',
    'actions' => $classes !== [] ? [['label' => 'Add document', 'href' => teacher_url('documents', ['new' => 1]), 'variant' => 'primary']] : [],
    'alerts' => array_values(array_filter([teacher_flash()])),
]);

if ($classes === []) {
    ui_state(['kind' => 'unavailable', 'title' => 'No classes yet', 'text' => 'Documents start when the principal assigns you a subject in a class for this school year.']);
} else {
?>
<form class="ui-filters" data-bs2-autosubmit method="get" action="<?= bs2_e($self) ?>" role="search">
<?php
    echo '<div class="ui-filters__search">';
    ui_field(['id' => 'q', 'name' => 'q', 'type' => 'search', 'label' => 'Search documents', 'placeholder' => 'Title', 'value' => $search, 'maxlength' => 80]);
    echo '</div><div class="ui-filters__select">';
    ui_select(['id' => 'class', 'label' => 'Class', 'placeholder' => 'All my classes', 'options' => $classes, 'selected' => $classFilter]);
    echo '</div><div class="ui-filters__select">';
    ui_select(['id' => 'status', 'label' => 'Status', 'placeholder' => 'All', 'selected' => $statusFilter,
        'options' => ['draft' => 'Draft', 'returned' => 'Returned', 'review' => 'Waiting for review', 'released' => 'Released', 'withdrawn' => 'Withdrawn']]);
    echo '</div>';
    ui_button(['label' => 'Search', 'variant' => 'secondary', 'icon' => 'search']);
?>
</form>
<p class="ui-filters__count" role="status"><?= bs2_e($countText) ?></p>
<?php
    if ($shown === []) {
        ui_state($total > 0
            ? ['kind' => 'no_results', 'title' => 'No document matches', 'text' => 'Check the title or clear the filters.', 'action' => ['href' => $self, 'label' => 'Clear filters']]
            : ['kind' => 'empty', 'title' => 'No documents yet', 'text' => 'Add the first document for one of your classes.',
                'action' => ['href' => teacher_url('documents', ['new' => 1]), 'label' => 'Add document']]);
    } else {
?>
<div class="ui-table-wrap">
  <table class="ui-table ui-table--stack">
    <caption class="bs2-visually-hidden">Documents you prepared, newest change first</caption>
    <thead><tr><th scope="col">Document</th><th scope="col">For</th><th scope="col">Who can see it</th><th scope="col">Changed</th><th scope="col">Status</th><th scope="col" class="ui-end">Actions</th></tr></thead>
    <tbody>
<?php foreach ($shown as $r): ?>
      <tr id="doc-<?= (int) $r['document_id'] ?>">
        <th scope="row"><span class="ui-identity__text"><strong><?= bs2_e($r['title']) ?></strong><small><?= bs2_e($types[$r['doc_type']] ?? $r['doc_type']) ?></small></span></th>
        <td data-label="For"><?= bs2_e($r['audience'] === 'students' ? 'Class ' . $r['class_name'] . ' · ' . $r['for_label'] : 'Class ' . $r['class_name']) ?></td>
        <td data-label="Who can see it"><?= $r['visibility'] === null ? '<span class="ui-text-muted">Not chosen yet</span>' : bs2_e(DOCUMENT_VISIBILITY[$r['visibility']]) ?></td>
        <td data-label="Changed"><?= bs2_e(document_day_label($r['changed_at'])) ?></td>
        <td data-label="Status"><?php ui_status(document_status($r)); ?></td>
        <td class="ui-end" data-label="Actions"><a class="ui-btn ui-btn--quiet" href="<?= bs2_e(teacher_url('document', ['id' => $r['document_id']])) ?>">Open<span class="bs2-visually-hidden"> <?= bs2_e($r['title']) ?></span></a></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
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
teacher_page_end($panel ? ['bs2-documents.js'] : []);
