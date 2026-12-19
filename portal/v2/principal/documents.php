<?php
declare(strict_types=1);

/*
 * P-12 Documents (frames 159:12707 / 159:13531 at 1440, 159:13328 / 159:14444 at 390; V2-12,
 * portal/lib/documents.php). Tabs: To review (documents teachers sent, and Released lately), School documents
 * (search, For, Status) and From the district (released district documents for this school, read only).
 * Add document (?new=1, #doc-dialog) with every school audience: Save draft, or Release, which saves the draft
 * and opens the one confirmation on the document page (?ask=release) with the number of people.
 * Academic reports are not here: they are published on Reports (P-06).
 */

require_once dirname(__DIR__, 3) . '/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_directory.php';
require_once dirname(__DIR__, 3) . '/portal/lib/document_views.php';

principal_precheck();
$context = principal_context(require_role(ROLE_PRINCIPAL));
$db = $context['db'];
$tab = in_array($_GET['tab'] ?? null, ['review', 'school', 'district'], true) ? $_GET['tab'] : 'review';
$self = principal_url('documents', $tab !== 'review' ? ['tab' => $tab] : []);
$search = principal_search_term($_GET['q'] ?? null);
$forFilter = is_string($_GET['for'] ?? null) && isset(DOCUMENT_AUDIENCES[$_GET['for']]) && $_GET['for'] !== 'district' ? $_GET['for'] : null;
$statusFilter = is_string($_GET['status'] ?? null) && isset(DOCUMENT_STATES[$_GET['status']]) ? $_GET['status'] : null;
$panel = isset($_GET['new']) || $_SERVER['REQUEST_METHOD'] === 'POST';
$errors = [];
$formError = null;
$form = null;

try {
    $actor = document_actor($db, $context, ROLE_PRINCIPAL);
    $school = document_school_list($db, $actor);
    $district = document_district_for_school($db, $actor);
    $rules = document_rules($db, $actor['org']);
} catch (Throwable $e) {
    if (!$e instanceof SchoolScopeDenied) {
        error_log('[principal] Documents unavailable (' . get_class($e) . ').');
    }
    http_response_code($e instanceof SchoolScopeDenied ? 403 : 503);
    principal_page_start($context, 'Documents', 'documents');
    shell_state(['kind' => 'error', 'title' => 'Documents not available', 'text' => 'Nothing was changed. Try again in a few minutes.', 'action' => ['href' => $self, 'label' => 'Try again']]);
    principal_page_end();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = document_form_post();
    $op = ($_POST['op'] ?? null) === 'release' ? 'release' : 'save';
    if (document_post_too_large()) {
        http_response_code(413);
        $form = null;
        $errors['file'] = 'This file is too large. Choose a file of ' . document_size_label((int) $rules['max_bytes']) . ' or less.';
    } elseif (($_POST['action'] ?? null) !== 'document' || !principal_csrf_valid('document', $_POST['csrf'] ?? null)) {
        http_response_code(400);
        $formError = 'This form has expired. Choose the file again and repeat.';
    } else {
        try {
            $file = document_upload($_FILES['file'] ?? null, $rules);
            if ($op === 'release') {
                // Release needs the audience and visibility now; the confirmation follows on the document page.
                document_input($db, $actor, $form, $rules, true);
            }
            $doc = document_create($db, $actor, $form, $file);
            $op === 'release'
                ? principal_redirect(principal_url('document', ['id' => $doc, 'ask' => 'release']), 'Draft saved. Check who will see it, then release it.')
                : principal_redirect(principal_url('document', ['id' => $doc]), 'Draft saved: ' . trim($form['title']) . '. Nobody else can see it yet.');
        } catch (DocumentInputInvalid $e) {
            http_response_code(422);
            $errors = document_order_errors($e->errors + (($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE ? ['file' => 'Choose a file.'] : []));
        } catch (SchoolScopeDenied) {
            http_response_code(403);
            $formError = 'This action is not available to you. Sign in again.';
        } catch (Throwable $e) {
            error_log('[principal] Document not saved (' . get_class($e) . ').');
            http_response_code(503);
            $formError = 'Nothing was saved. Try again in a few minutes.';
        }
    }
}
$form ??= ['title' => '', 'type' => '', 'audience' => '', 'visibility' => '', 'summary' => '', 'class' => '', 'classes' => [], 'grades' => [], 'students' => []];

$types = array_map(static fn(array $t): string => $t['label'], $rules['types']);
$review = array_values(array_filter($school, static fn(array $r): bool => $r['state'] === 'review'));
$person = static fn(array $r): string => principal_person_name($r['preparer_first'], $r['preparer_last']);
$from = static fn(array $r): string => (int) $r['prepared_role'] === ROLE_TEACHER ? $person($r) : 'School office';

principal_page_start($context, 'Documents', 'documents', [
    'description' => $context['school_name'],
    'actions' => [['label' => 'Add document', 'href' => principal_url('documents', ['new' => 1] + ($tab !== 'review' ? ['tab' => $tab] : [])), 'variant' => 'primary']],
    'alerts' => array_values(array_filter([($n = principal_flash()) !== null ? ['kind' => 'success', 'title' => $n] : null])),
]);
ui_tabs(['label' => 'Documents', 'items' => [
    ['label' => 'To review (' . count($review) . ')', 'href' => principal_url('documents'), 'current' => $tab === 'review'],
    ['label' => 'School documents', 'href' => principal_url('documents', ['tab' => 'school']), 'current' => $tab === 'school'],
    ['label' => 'From the district', 'href' => principal_url('documents', ['tab' => 'district']), 'current' => $tab === 'district'],
]]);

if ($tab === 'review') {
    ui_card_start(['title' => 'Waiting for your review', 'id' => 'review', 'sub' => 'Students and parents see nothing before you release it']);
    if ($review === []) {
        ui_state(['kind' => 'empty', 'heading_level' => 3, 'title' => 'Nothing to review', 'text' => 'Documents from teachers appear here.']);
    } else {
?>
<div class="ui-table-wrap">
  <table class="ui-table ui-table--stack">
    <caption class="bs2-visually-hidden">Documents waiting for your review, oldest first</caption>
    <thead><tr><th scope="col">Document</th><th scope="col">From</th><th scope="col">For</th><th scope="col">Who can see it</th><th scope="col">Sent</th><th scope="col" class="ui-end">Actions</th></tr></thead>
    <tbody>
<?php foreach ($review as $r): ?>
      <tr>
        <th scope="row"><span class="ui-identity__text"><strong><?= bs2_e($r['title']) ?></strong><small><?= bs2_e(($types[$r['doc_type']] ?? $r['doc_type']) . ' · ' . document_size_label((int) $r['file_bytes'])) ?></small></span></th>
        <td data-label="From"><?= bs2_e($from($r)) ?></td>
        <td data-label="For"><?= bs2_e($r['for_label']) ?></td>
        <td data-label="Who can see it"><?= bs2_e(DOCUMENT_VISIBILITY[$r['visibility']] ?? 'Not chosen yet') ?></td>
        <td data-label="Sent"><?= bs2_e(document_day_label((string) $r['sent_at'])) ?></td>
        <td class="ui-end" data-label="Actions"><a class="ui-btn ui-btn--quiet" href="<?= bs2_e(principal_url('document', ['id' => $r['document_id']])) ?>">Review<span class="bs2-visually-hidden"> <?= bs2_e($r['title']) ?></span></a></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php
    }
    ui_card_end();
    $lately = array_slice(array_values(array_filter($school, static fn(array $r): bool => $r['state'] === 'released')), 0, 5);
    usort($lately, static fn(array $a, array $b): int => strcmp((string) $b['released_at'], (string) $a['released_at']));
    ui_card_start(['title' => 'Released lately', 'id' => 'lately']);
    if ($lately === []) {
        ui_state(['kind' => 'empty', 'heading_level' => 3, 'title' => 'Nothing released yet', 'text' => 'Released documents of your school appear here.']);
    } else {
        echo '<ul class="ui-list">';
        foreach ($lately as $r) {
            ui_list_row(['title' => $r['title'], 'href' => principal_url('document', ['id' => $r['document_id']]), 'status' => document_status($r),
                'detail' => $r['for_label'] . ' · ' . mb_strtolower(DOCUMENT_VISIBILITY[$r['visibility']]) . ' · ' . document_time_label($r['released_at'], false)]);
        }
        echo '</ul>';
    }
    ui_card_end();
} else {
    $source = $tab === 'school' ? $school : $district;
    $needle = mb_strtolower($search, 'UTF-8');
    $rows = array_values(array_filter($source, static fn(array $r): bool =>
        ($needle === '' || str_contains(mb_strtolower($r['title'], 'UTF-8'), $needle))
        && ($tab !== 'school' || $forFilter === null || $r['audience'] === $forFilter)
        && ($tab !== 'school' || $statusFilter === null || $r['state'] === $statusFilter)));
?>
<form class="ui-filters" data-bs2-autosubmit method="get" action="<?= bs2_e(principal_url('documents')) ?>" role="search">
  <input type="hidden" name="tab" value="<?= bs2_e($tab) ?>">
<?php
    echo '<div class="ui-filters__search">';
    ui_field(['id' => 'q', 'name' => 'q', 'type' => 'search', 'label' => 'Search documents', 'placeholder' => 'Title', 'value' => $search, 'maxlength' => 80]);
    echo '</div>';
    if ($tab === 'school') {
        echo '<div class="ui-filters__select">';
        ui_select(['id' => 'for', 'label' => 'For', 'placeholder' => 'Everyone', 'selected' => $forFilter,
            'options' => array_intersect_key(DOCUMENT_AUDIENCES, array_flip(['students', 'families', 'classes', 'grades', 'school']))]);
        echo '</div><div class="ui-filters__select">';
        ui_select(['id' => 'status', 'label' => 'Status', 'placeholder' => 'All', 'options' => DOCUMENT_STATES, 'selected' => $statusFilter]);
        echo '</div>';
    }
    ui_button(['label' => 'Search', 'variant' => 'secondary', 'icon' => 'search']);
?>
</form>
<p class="ui-filters__count" role="status"><?= bs2_e(count($rows) === count($source) ? count($source) . (count($source) === 1 ? ' document' : ' documents') : count($rows) . ' of ' . count($source) . ' documents') ?></p>
<?php
    if ($rows === []) {
        ui_state(match (true) {
            $source !== [] => ['kind' => 'no_results', 'title' => 'No document matches', 'text' => 'Check the title or clear the filters.', 'action' => ['href' => $self, 'label' => 'Clear filters']],
            $tab === 'school' => ['kind' => 'empty', 'title' => 'No documents yet', 'text' => 'Add the first document of your school.',
                'action' => ['href' => principal_url('documents', ['new' => 1, 'tab' => 'school']), 'label' => 'Add document']],
            default => ['kind' => 'empty', 'title' => 'No district documents', 'text' => 'Documents the district releases for your school appear here.'],
        });
    } else {
?>
<div class="ui-table-wrap">
  <table class="ui-table ui-table--stack">
    <caption class="bs2-visually-hidden"><?= $tab === 'school' ? 'Documents of your school, newest change first' : 'District documents for your school, newest first' ?></caption>
    <thead><tr><th scope="col">Document</th><th scope="col">For</th><th scope="col">Who can see it</th><th scope="col">Status</th><th scope="col" class="ui-end">Actions</th></tr></thead>
    <tbody>
<?php foreach ($rows as $r): ?>
      <tr>
        <th scope="row"><span class="ui-identity__text"><strong><?= bs2_e($r['title']) ?></strong><small><?= bs2_e(($types[$r['doc_type']] ?? $r['doc_type']) . ' · ' . ($tab === 'school' ? $from($r) : 'District office')) ?></small></span></th>
        <td data-label="For"><?= bs2_e($r['for_label']) ?></td>
        <td data-label="Who can see it"><?= $r['visibility'] === null ? '<span class="ui-text-muted">Not chosen yet</span>' : bs2_e(DOCUMENT_VISIBILITY[$r['visibility']]) ?></td>
        <td data-label="Status"><?php ui_status(document_status($r)); ?></td>
        <td class="ui-end" data-label="Actions"><a class="ui-btn ui-btn--quiet" href="<?= bs2_e(principal_url('document', ['id' => $r['document_id']])) ?>"><?= $r['state'] === 'review' ? 'Review' : 'Open' ?><span class="bs2-visually-hidden"> <?= bs2_e($r['title']) ?></span></a></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php
    }
}

if ($panel) {
    $classes = document_school_classes($db, $actor['school']);
    $groups = [];
    foreach ($classes as $cid => $label) {
        $groups[$cid] = ['label' => $label, 'students' => document_class_students($db, $actor['school'], $cid)];
    }
    document_panel(['id' => 'doc-dialog', 'title' => 'Add document', 'return' => $self, 'action' => $self, 'csrf' => ['document', principal_csrf_token('document')],
        'text' => 'Nobody else sees it until you release it.', 'hidden' => ['action' => 'document'], 'role' => ROLE_PRINCIPAL, 'form' => $form, 'errors' => $errors,
        'error' => $formError, 'rules' => $rules, 'classes' => $classes, 'grades' => document_school_grades($db, $actor['school']), 'groups' => $groups, 'current' => null,
        'buttons' => [['save', 'Save draft', 'secondary'], ['release', 'Release', 'primary']]]);
}
principal_page_end($panel ? ['bs2-documents.js'] : []);
