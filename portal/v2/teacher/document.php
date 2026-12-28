<?php
declare(strict_types=1);

/*
 * T-11 one document (frames 159:11395 at 1440, 159:11882 at 390: "Returned document"). Record card with the
 * status and actions by state (portal/lib/documents.php):
 *   Draft (also Returned)  Change (?change=1, the panel) and Send for review;
 *   Waiting for review     Take back (?ask=take_back), read only otherwise;
 *   Released, Withdrawn    read only: to change or withdraw it, ask the principal.
 * The file is sent only through ?id=N&file=1 after the same access check. A document of a class this
 * teacher no longer teaches, or of another teacher, answers like a missing one.
 */

require_once dirname(__DIR__, 3) . '/portal/lib/teacher_attendance.php';
require_once dirname(__DIR__, 3) . '/portal/lib/document_views.php';

teacher_precheck();
$context = teacher_context(require_role(ROLE_TEACHER));
$db = $context['db'];
$id = auth_positive_id($_GET['id'] ?? null);
$here = static fn(array $q = []): string => teacher_url('document', ['id' => $id] + $q);
$change = isset($_GET['change']);
$ask = ($_GET['ask'] ?? null) === 'take_back' ? 'take_back' : null;
$errors = [];
$error = null;
$conflict = null;
$form = null;

$load = static function () use ($db, $context, $id): ?array {
    if ($id === null) {
        return null;
    }
    try {
        $actor = document_actor($db, $context, ROLE_TEACHER);
        return ['actor' => $actor] + document_staff_open($db, $actor, $id);
    } catch (SchoolScopeDenied) {
        return null;
    }
};
try {
    $view = $load();
} catch (Throwable $e) {
    error_log('[teacher] Document unavailable (' . get_class($e) . ').');
    http_response_code(503);
    teacher_page_start($context, 'Documents', 'document');
    shell_state(['kind' => 'error', 'title' => 'Documents not available', 'text' => 'Nothing was changed. Try again in a few minutes.', 'action' => ['href' => $here(), 'label' => 'Try again']]);
    teacher_page_end();
    exit;
}
if ($view === null) {
    http_response_code(404);
    teacher_page_start($context, 'Document not found', 'document');
    shell_state(['kind' => 'not_found', 'title' => 'You cannot open this document', 'text' => 'It may not exist, or it belongs to a class that you do not teach.',
        'action' => ['href' => teacher_url('overview'), 'label' => 'Go to overview']]);
    teacher_page_end();
    exit;
}
$actor = $view['actor'];
if (isset($_GET['file'])) {
    document_log_access($db, (int) $id, (int) $view['doc']['version_id'], $actor['id'], ROLE_TEACHER, 'file');
    document_send_file($view['doc']);
}
$rules = document_rules($db, $actor['org']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;
    $revision = (int) ($_POST['revision'] ?? -1);
    if ($action === 'document') {
        $change = true;
        $form = document_form_post();
    }
    if (document_post_too_large()) {
        http_response_code(413);
        $change = true;
        $errors['file'] = 'This file is too large. Choose a file of ' . document_size_label((int) $rules['max_bytes']) . ' or less.';
    } elseif (!in_array($action, ['document', 'document-step'], true) || !teacher_csrf_valid($action, $_POST['csrf'] ?? null)) {
        http_response_code(400);
        $error = 'This form has expired. Repeat the change.';
    } else {
        $op = $_POST['op'] ?? null;
        try {
            if ($action === 'document') {
                document_update($db, $actor, (int) $id, $revision, $form, document_upload($_FILES['file'] ?? null, $rules));
                if ($op === 'send') {
                    document_send($db, $actor, (int) $id, (int) school_query($db, 'SELECT revision FROM document WHERE document_id=?', [$id])->fetchColumn());
                    teacher_redirect($here(), 'Sent to ' . document_school_principal_name($db, $actor['school']) . ' for review', 'Students and parents cannot see it yet.');
                }
                teacher_redirect($here(), 'Changes saved', 'Nobody else can see the document yet.');
            }
            if ($op === 'send') {
                document_send($db, $actor, (int) $id, $revision);
                teacher_redirect($here(), 'Sent to ' . document_school_principal_name($db, $actor['school']) . ' for review', 'Students and parents cannot see it yet.');
            }
            if ($op === 'take_back') {
                document_take_back($db, $actor, (int) $id, $revision);
                teacher_redirect($here(), 'Taken back', 'It is a draft again. The principal can no longer review it.');
            }
            http_response_code(400);
            $error = 'This form has expired. Repeat the change.';
        } catch (DocumentInputInvalid $e) {
            http_response_code(422);
            $errors = $e->errors;
            if ($action === 'document-step') {
                $error = 'Before sending, choose ' . implode(' and ', array_map(static fn(string $k): string => mb_strtolower(DOCUMENT_FIELD_LABELS[$k] ?? $k), array_keys($errors))) . ' with Change.';
                $errors = [];
            }
        } catch (SchoolStateConflict) {
            http_response_code(409);
            $conflict = true;
        } catch (SchoolScopeDenied) {
            http_response_code(403);
            $error = 'You no longer teach this class. Nothing was changed.';
        } catch (Throwable $e) {
            error_log('[teacher] Document action failed (' . get_class($e) . ').');
            http_response_code(503);
            $error = 'Nothing was changed. Try again in a few minutes.';
        }
        $view = $load() ?? $view;
        if ($conflict) {
            $change = false;
            $ask = null;
        }
    }
}

$doc = $view['doc'];
$actions = $view['actions'];
if ($change && !in_array('change', $actions, true)) {
    $change = false;
}
if ($ask !== null && !in_array($ask, $actions, true)) {
    $ask = null;
}
$types = array_map(static fn(array $t): string => $t['label'], $rules['types']);
$principal = document_school_principal_name($db, $actor['school']);
$returnedBy = null;
foreach ($view['history'] as $e) {
    if ($e['action'] === 'returned') {
        $returnedBy = trim($e['firstName'] . ' ' . $e['surName']);
        break;
    }
}
$alerts = array_values(array_filter([
    teacher_flash(),
    $conflict ? ['kind' => 'warning', 'title' => 'Already decided', 'text' => 'This document is now ' . mb_strtolower(document_status($doc)['label']) . '. The page is up to date now.'] : null,
    $error !== null && !$change ? ['kind' => 'error', 'title' => 'Nothing was changed', 'text' => $error] : null,
]));

teacher_page_start($context, $doc['title'], 'document', [
    'hidden' => true, 'css' => ['css/bs2-teacher-documents.css'],
    'alerts' => $alerts,
    'breadcrumbs' => [['label' => 'Overview', 'href' => teacher_url('overview')], ['label' => 'Documents', 'href' => teacher_url('documents')], ['label' => $doc['title'], 'href' => null]],
]);
// On a phone the breadcrumbs give way to a Back link to the previous screen (159:11882, D-049).
echo '<a class="ui-studentrec__back" href="' . bs2_e(teacher_back_href('document', teacher_url('documents'), 'id')) . '">' . bs2_icon_svg('chevron-left', null, 16) . 'Back</a>';
ui_card_start(['class' => 'ui-record t11-summary']);
?>
<div class="ui-record__top">
  <span class="ui-identity__text">
    <h1 class="ui-record__title"><?= bs2_e($doc['title']) ?></h1>
    <span class="ui-record__sub"><?= bs2_e($types[$doc['doc_type']] ?? $doc['doc_type']) ?></span>
  </span>
  <span class="ui-record__actions">
<?php
ui_status(document_status($doc));
if (in_array('change', $actions, true)) {
    ui_link_button(['href' => $here(['change' => 1]), 'label' => 'Change', 'variant' => 'secondary']);
}
if (in_array('send', $actions, true)) {
    echo '<form method="post" action="' . bs2_e($here()) . '" class="ui-inline-form">';
    ui_csrf_input('csrf', teacher_csrf_token('document-step'));
    echo '<input type="hidden" name="action" value="document-step"><input type="hidden" name="op" value="send"><input type="hidden" name="revision" value="' . (int) $doc['revision'] . '">';
    ui_button(['label' => 'Send for review']);
    echo '</form>';
}
if (in_array('take_back', $actions, true)) {
    ui_link_button(['href' => $here(['ask' => 'take_back']), 'label' => 'Take back', 'variant' => 'secondary']);
}
?>
  </span>
</div>
<?php
ui_facts([
    'For' => $doc['audience'] === 'students' ? 'Class ' . $doc['class_name'] . ' · ' . $doc['for_label'] : 'Class ' . $doc['class_name'],
    'Who can see it' => $doc['visibility'] === null ? 'Not chosen yet' : DOCUMENT_VISIBILITY[$doc['visibility']],
    $doc['state'] === 'review' ? 'Sent' : 'Changed' => document_time_label($doc['state'] === 'review' ? $doc['sent_at'] : $doc['changed_at'], false),
], 'ui-facts--row');
ui_card_end();

if ($doc['state'] === 'draft' && $doc['returned_at'] !== null) {
    ui_alert(['kind' => 'warning', 'title' => ($returnedBy ?? $principal) . ' returned this document', 'text' => '“' . $doc['return_reason'] . '”']);
} elseif ($doc['state'] === 'review') {
    ui_alert(['kind' => 'info', 'title' => 'Waiting for review by ' . $principal, 'text' => 'Students and parents cannot see it yet. Take it back to change it.']);
} elseif ($doc['state'] === 'released') {
    ui_alert(['kind' => 'success', 'title' => 'Released', 'text' => 'The people it is for can open it. To change or withdraw it, ask the principal.']);
} elseif ($doc['state'] === 'withdrawn') {
    ui_alert(['kind' => 'info', 'title' => 'Withdrawn by the principal', 'text' => 'Nobody can open it any more. The record stays with the school.']);
}

echo '<div class="ui-grid ui-grid--main-aside-wide t11-doc">';
ui_card_start(['title' => 'The file', 'id' => 'file-card']);
ui_facts(['Name' => $doc['file_name'], 'Size' => document_size_label((int) $doc['file_bytes']), 'Version' => (string) $doc['version_no']]);
echo '<div class="ui-card__foot">';
ui_link_button(['href' => $here(['file' => 1]), 'label' => 'Open the file', 'variant' => 'secondary']);
echo '</div>';
ui_card_end();
ui_card_start(['title' => 'History', 'id' => 'history']);
echo '<ul class="ui-list">';
foreach ($view['history'] as $e) {
    ui_list_row(['title' => document_event_label($e), 'detail' => document_time_label($e['occurred_at'])]);
}
echo '</ul>';
ui_card_end();
echo '</div>';

if ($change) {
    $classes = document_teacher_classes($db, $actor);
    $groups = [];
    foreach ($classes as $cid => $label) {
        if ($cid === (int) $doc['class_id']) {
            $students = document_class_students($db, $actor['school'], $cid);
            $groups[$cid] = ['label' => $label, 'students' => $students];
            $classes[$cid] = $label . ' · ' . count($students) . (count($students) === 1 ? ' student' : ' students');
        }
    }
    document_panel(['id' => 'doc-dialog', 'title' => 'Change document', 'return' => $here(), 'action' => $here(), 'csrf' => ['document', teacher_csrf_token('document')],
        'text' => $doc['returned_at'] !== null ? 'Sending it again makes a new version. The principal sees what changed in the history.' : 'Students and parents see nothing until the principal releases it.',
        'hidden' => ['action' => 'document', 'revision' => (int) $doc['revision']], 'role' => ROLE_TEACHER, 'form' => $form ?? document_form_from($doc), 'errors' => $errors,
        'error' => $error, 'rules' => $rules, 'classes' => $classes, 'grades' => [], 'groups' => $groups, 'fixed_class' => true,
        'current' => ['name' => $doc['file_name'], 'bytes' => $doc['file_bytes']],
        'buttons' => [['save', 'Save draft', 'secondary'], ['send', 'Send for review', 'primary']]]);
}
if ($ask === 'take_back') {
    ui_dialog_start(['id' => 'take-back-dialog', 'title' => 'Take this document back?', 'return' => $here(), 'text' => $principal . ' can no longer review it. It becomes a draft.']);
    echo '<form method="post" action="' . bs2_e($here()) . '" class="ui-stack">';
    ui_csrf_input('csrf', teacher_csrf_token('document-step'));
    echo '<input type="hidden" name="action" value="document-step"><input type="hidden" name="op" value="take_back"><input type="hidden" name="revision" value="' . (int) $doc['revision'] . '">';
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => $here(), 'label' => 'Leave it', 'variant' => 'secondary']);
    ui_button(['label' => 'Take back']);
    echo '</div></form>';
    ui_dialog_end();
}
teacher_page_end($change ? ['bs2-documents.js'] : []);
