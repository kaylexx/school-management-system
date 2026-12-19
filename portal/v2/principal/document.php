<?php
declare(strict_types=1);

/*
 * P-12 Review document (frames 159:14660 at 1440, 159:15098 at 390; V2-12, portal/lib/documents.php).
 * Record card with the status and actions by state:
 *   Waiting for review  Return to teacher (reason), Release (asks once, with the number of people), Change who can see it;
 *   Draft (a principal's) Change, Release;
 *   Released            Withdraw (reason; access stops at once), Replace the file (a new version; the old one is kept);
 *   Withdrawn           Prepare a new version (a withdrawn document is released again only as a new version);
 *   From the district   read only.
 * Dialogs open with ?ask=release|return|withdraw|replace|new_version and ?change=1. Two people deciding at
 * once: the second gets "Already decided" and the current status. The file is sent only through ?file=1
 * after the same access check. Another school's document answers like a missing one.
 */

require_once dirname(__DIR__, 3) . '/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_directory.php';
require_once dirname(__DIR__, 3) . '/portal/lib/document_views.php';

principal_precheck();
$context = principal_context(require_role(ROLE_PRINCIPAL));
$db = $context['db'];
$id = auth_positive_id($_GET['id'] ?? null);
$here = static fn(array $q = []): string => principal_url('document', ['id' => $id] + $q);
$asks = ['release', 'return', 'withdraw', 'replace', 'new_version'];
$ask = in_array($_GET['ask'] ?? null, $asks, true) ? $_GET['ask'] : null;
$change = isset($_GET['change']);
$errors = [];
$error = null;
$conflict = false;
$form = null;
$reason = '';

$load = static function () use ($db, $context, $id): ?array {
    if ($id === null) {
        return null;
    }
    try {
        $actor = document_actor($db, $context, ROLE_PRINCIPAL);
        return ['actor' => $actor] + document_staff_open($db, $actor, $id);
    } catch (SchoolScopeDenied) {
        return null;
    }
};
try {
    $view = $load();
} catch (Throwable $e) {
    error_log('[principal] Document unavailable (' . get_class($e) . ').');
    http_response_code(503);
    principal_page_start($context, 'Documents', 'document');
    shell_state(['kind' => 'error', 'title' => 'Documents not available', 'text' => 'Nothing was changed. Try again in a few minutes.', 'action' => ['href' => $here(), 'label' => 'Try again']]);
    principal_page_end();
    exit;
}
if ($view === null && $_SERVER['REQUEST_METHOD'] === 'POST' && $id !== null) {
    // Decided by someone else meanwhile and now back with the teacher: say so instead of "not found".
    $gone = school_query($db, "SELECT d.returned_at FROM document d WHERE d.document_id=? AND d.school_id=? AND d.state='draft' AND d.prepared_role=3 AND d.returned_at IS NOT NULL",
        [$id, (int) $context['school']])->fetchColumn();
    if ($gone !== false) {
        http_response_code(409);
        principal_page_start($context, 'Already decided', 'document', ['alerts' => [['kind' => 'warning', 'title' => 'Already decided',
            'text' => 'This document was returned at ' . (new DateTimeImmutable((string) $gone, new DateTimeZone('UTC')))->setTimezone(timetable_zone())->format('g:i A') . '. It is with the teacher again.']]]);
        shell_state(['kind' => 'empty', 'title' => 'Nothing was changed', 'text' => 'The teacher can change the document and send it again.',
            'action' => ['href' => principal_url('documents'), 'label' => 'Back to documents']]);
        principal_page_end();
        exit;
    }
}
if ($view === null) {
    http_response_code(404);
    principal_page_start($context, 'Document not found', 'document');
    shell_state(['kind' => 'not_found', 'title' => 'You cannot open this document', 'text' => 'It may not exist, or it belongs to another school.',
        'action' => ['href' => principal_url('dashboard'), 'label' => 'Go to dashboard']]);
    principal_page_end();
    exit;
}
$actor = $view['actor'];
if (isset($_GET['file'])) {
    document_log_access($db, (int) $id, (int) $view['doc']['version_id'], $actor['id'], ROLE_PRINCIPAL, 'file');
    document_send_file($view['doc']);
}
$rules = document_rules($db, $actor['org']);
$peopleText = static function (?array $reach): string {
    if ($reach === null) {
        return BS2_NOT_AVAILABLE;
    }
    $parts = [];
    if ($reach['students'] !== null) {
        $parts[] = $reach['students'] . ($reach['students'] === 1 ? ' student' : ' students');
    }
    if ($reach['parents'] !== null) {
        $parts[] = $reach['parents'] . ($reach['parents'] === 1 ? ' parent' : ' parents');
    }
    return implode(' and ', $parts);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;
    $op = is_string($_POST['op'] ?? null) ? $_POST['op'] : null;
    $revision = (int) ($_POST['revision'] ?? -1);
    $reason = is_string($_POST['reason'] ?? null) ? mb_substr($_POST['reason'], 0, 500, 'UTF-8') : '';
    if ($action === 'document') {
        $change = true;
        $form = document_form_post();
    } elseif (in_array($op, $asks, true)) {
        $ask = $op;
    }
    if (document_post_too_large()) {
        http_response_code(413);
        $errors['file'] = 'This file is too large. Choose a file of ' . document_size_label((int) $rules['max_bytes']) . ' or less.';
        $ask = $action === 'document-file' ? 'replace' : $ask;
    } elseif (!in_array($action, ['document', 'document-review', 'document-file'], true) || !principal_csrf_valid($action, $_POST['csrf'] ?? null)) {
        http_response_code(400);
        $error = 'This form has expired. Repeat the change.';
    } else {
        $title = $view['doc']['title'];
        try {
            if ($action === 'document') {
                document_update($db, $actor, (int) $id, $revision, $form, document_upload($_FILES['file'] ?? null, $rules));
                principal_redirect($here(), 'Changes saved. Check who will see it before you release it.');
            }
            if ($action === 'document-file') {
                document_replace_file($db, $actor, (int) $id, $revision, document_upload($_FILES['file'] ?? null, $rules));
                principal_redirect($here(), 'File replaced: ' . $title . '. Only the new version can be opened; the old one is kept for the record.');
            }
            switch ($op) {
                case 'release':
                    document_release($db, $actor, (int) $id, $revision);
                    $fresh = $load();
                    principal_redirect($here(), $title . ' is released. ' . $peopleText($fresh !== null ? document_reach($db, $fresh['doc']) : null) . ' can open it now.');
                case 'return':
                    document_return($db, $actor, (int) $id, $revision, $reason);
                    principal_redirect(principal_url('documents'), 'Returned to ' . principal_person_name($view['doc']['preparer_first'], $view['doc']['preparer_last']) . ': ' . $title . '. The teacher sees your reason.');
                case 'withdraw':
                    document_withdraw($db, $actor, (int) $id, $revision, $reason);
                    principal_redirect($here(), 'Withdrawn: ' . $title . '. Nobody can open it any more; the record stays.');
                case 'new_version':
                    document_new_version($db, $actor, (int) $id, $revision);
                    principal_redirect($here(['change' => 1]), 'A new version was prepared as a draft. Change it, then release it.');
            }
            http_response_code(400);
            $error = 'This form has expired. Repeat the change.';
        } catch (DocumentInputInvalid $e) {
            http_response_code(422);
            $errors = $e->errors;
            if ($op === 'release') {
                $ask = null;
                $error = 'Choose ' . implode(' and ', array_map(static fn(string $k): string => mb_strtolower(DOCUMENT_FIELD_LABELS[$k] ?? $k), array_keys($errors))) . ' with Change who can see it, then release it.';
                $errors = [];
            }
        } catch (SchoolStateConflict) {
            http_response_code(409);
            $conflict = true;
            $ask = null;
            $change = false;
        } catch (SchoolScopeDenied) {
            http_response_code(403);
            $error = 'This action is not available to you. Sign in again.';
        } catch (Throwable $e) {
            error_log('[principal] Document action failed (' . get_class($e) . ').');
            http_response_code(503);
            $error = $op === 'release' ? 'The document was not released. Nobody can see it. Try again in a few minutes.' : 'Nothing was changed. Try again in a few minutes.';
        }
        $view = $load() ?? $view;
    }
}

$doc = $view['doc'];
$actions = $view['actions'];
if ($change && !in_array('change', $actions, true)) {
    $change = false;
}
if ($ask === 'replace' && !in_array('replace', $actions, true) || ($ask !== null && $ask !== 'replace' && !in_array($ask, $actions, true))) {
    $ask = null;
}
$types = array_map(static fn(array $t): string => $t['label'], $rules['types']);
$teacherDoc = (int) $doc['prepared_role'] === ROLE_TEACHER;
$preparer = principal_person_name($doc['preparer_first'], $doc['preparer_last']);
$reach = $view['readonly'] ? null : document_reach($db, $doc);
$decided = $view['history'][0] ?? null;
$stateWord = ['returned' => 'returned', 'released' => 'released', 'withdrawn' => 'withdrawn', 'taken_back' => 'taken back by the teacher', 'sent' => 'sent for review'];
$alerts = array_values(array_filter([
    ($n = principal_flash()) !== null ? ['kind' => 'success', 'title' => $n] : null,
    $conflict ? ['kind' => 'warning', 'title' => 'Already decided', 'text' => 'This document was ' . ($stateWord[$decided['action'] ?? ''] ?? 'changed')
        . ($decided !== null ? ' at ' . (new DateTimeImmutable($decided['occurred_at'], new DateTimeZone('UTC')))->setTimezone(timetable_zone())->format('g:i A') : '') . '. The page is up to date now.'] : null,
    $error !== null && $ask === null && !$change ? ['kind' => 'error', 'title' => str_starts_with($error, 'The document was not released') ? 'The document was not released' : 'Nothing was changed',
        'text' => str_starts_with($error, 'The document was not released') ? 'Nobody can see it. Try again in a few minutes.' : $error] : null,
]));

principal_page_start($context, $doc['title'], 'document', [
    'hidden' => true,
    'alerts' => $alerts,
    'breadcrumbs' => [['label' => 'Dashboard', 'href' => principal_url('dashboard')], ['label' => 'Documents', 'href' => principal_url('documents', $view['readonly'] ? ['tab' => 'district'] : [])],
        ['label' => $doc['title'], 'href' => null]],
]);
ui_card_start(['class' => 'ui-record']);
?>
<div class="ui-record__top">
  <span class="ui-identity__text">
    <h1 class="ui-record__title"><?= bs2_e($doc['title']) ?></h1>
    <span class="ui-record__sub"><?= bs2_e(($types[$doc['doc_type']] ?? $doc['doc_type']) . ' · ' . ($view['readonly'] ? 'from the district office' : ($teacherDoc ? 'from ' . $preparer : 'School office'))) ?></span>
  </span>
  <span class="ui-record__actions">
<?php
ui_status(document_status($doc));
$labels = ['return' => ['Return to teacher', 'secondary'], 'change' => [$teacherDoc ? null : 'Change', 'secondary'], 'release' => ['Release', 'primary'],
    'withdraw' => ['Withdraw', 'secondary'], 'replace' => ['Replace the file', 'secondary'], 'new_version' => ['Prepare a new version', 'primary']];
foreach (['change', 'return', 'withdraw', 'replace', 'new_version', 'release'] as $a) {
    if (in_array($a, $actions, true) && $labels[$a][0] !== null) {
        ui_link_button(['href' => $a === 'change' ? $here(['change' => 1]) : $here(['ask' => $a]), 'label' => $labels[$a][0], 'variant' => $labels[$a][1]]);
    }
}
?>
  </span>
</div>
<?php
$when = match ($doc['state']) {
    'review' => ['Sent', $doc['sent_at']],
    'released' => ['Released', $doc['released_at']],
    'withdrawn' => ['Withdrawn', $doc['withdrawn_at']],
    default => ['Changed', $doc['changed_at']],
};
ui_facts(['For' => $doc['for_label'], 'Who can see it' => $doc['visibility'] === null ? 'Not chosen yet' : DOCUMENT_VISIBILITY[$doc['visibility']],
    $when[0] => document_time_label($when[1], false)], 'ui-facts--row');
ui_card_end();

if ($view['readonly']) {
    ui_alert(['kind' => 'info', 'title' => 'From the district', 'text' => 'The district office released this document for your school. You can read it; the district changes or withdraws it.']);
} elseif ($doc['state'] === 'withdrawn') {
    ui_alert(['kind' => 'info', 'title' => 'Withdrawn', 'text' => 'Nobody can open it. Reason for the school record: “' . $doc['withdraw_reason'] . '” Release it again only as a new version.']);
}

echo '<div class="ui-grid ui-grid--main-aside-wide"><div class="ui-stack">';
if ($reach !== null) {
    $released = $doc['state'] === 'released';
    $studentsLabel = $doc['audience'] === 'classes' && count($doc['targets']['class'] ?? []) === 1 ? 'Students of ' . $doc['for_label'] : 'Students';
    ui_card_start(['title' => $released ? 'Who can open it' : 'Who will see it', 'id' => 'reach', 'sub' => 'Counted now. Access is checked again whenever somebody opens it']);
    ui_facts(array_filter([$studentsLabel . ($reach['students'] === null ? ' (cannot see it)' : '') => (string) ($reach['students'] ?? $reach['audience_students']),
        'Parents with an approved link' => $reach['parents'] !== null ? (string) $reach['parents'] : null], static fn($v): bool => $v !== null));
    if (($reach['without_link'] ?? 0) > 0) {
        ui_alert(['kind' => 'info', 'title' => $reach['without_link'] . ($reach['without_link'] === 1 ? ' student has' : ' students have') . ' no approved family link',
            'text' => 'Their parents do not see the document until a link is approved.']);
    }
    if (in_array('change', $actions, true)) {
        echo '<div class="ui-card__foot">';
        ui_link_button(['href' => $here(['change' => 1]), 'label' => 'Change who can see it', 'variant' => 'secondary']);
        echo '</div>';
    }
    ui_card_end();
}
ui_card_start(['title' => 'The file', 'id' => 'file-card']);
ui_facts(['Name' => $doc['file_name'], 'Size' => document_size_label((int) $doc['file_bytes']), 'Version' => (string) $doc['version_no']]);
echo '<div class="ui-card__foot">';
ui_link_button(['href' => $here(['file' => 1]), 'label' => 'Open the file', 'variant' => 'secondary']);
echo '</div>';
ui_card_end();
echo '</div><div class="ui-stack">';
if (in_array('release', $actions, true)) {
    ui_card_start(['title' => 'Check before you release', 'id' => 'check']);
    echo '<ul class="ui-stack ui-doc-checklist">';
    foreach (['No names or information about other students.', 'No confidential or internal staff information.', 'The right class, and the right people.'] as $line) {
        echo '<li>' . bs2_e($line) . '</li>';
    }
    echo '</ul>';
    ui_card_end();
}
if (!$view['readonly']) {
    ui_card_start(['title' => 'History', 'id' => 'history']);
    echo '<ul class="ui-list">';
    foreach ($view['history'] as $e) {
        ui_list_row(['title' => document_event_label($e), 'detail' => document_time_label($e['occurred_at']) . ($e['reason'] !== null ? ' · “' . $e['reason'] . '”' : '')]);
    }
    echo '</ul>';
    ui_card_end();
}
echo '</div></div>';

$reviewForm = static function (string $op, int $revision) use ($here): void {
    echo '<form method="post" action="' . bs2_e($here()) . '" class="ui-stack" novalidate>';
    ui_csrf_input('csrf', principal_csrf_token('document-review'));
    echo '<input type="hidden" name="action" value="document-review"><input type="hidden" name="op" value="' . $op . '"><input type="hidden" name="revision" value="' . $revision . '">';
};
if ($ask === 'release') {
    ui_dialog_start(['id' => 'release-dialog', 'title' => 'Release this document?', 'return' => $here(), 'text' => $doc['title']]);
    if ($error !== null) {
        ui_alert(['kind' => 'error', 'title' => 'The document was not released', 'text' => 'Nobody can see it. Try again in a few minutes.']);
    }
    ui_facts(['For' => $doc['for_label'], 'Who can see it' => $peopleText($reach)]);
    ui_alert(['kind' => 'info', 'title' => 'They can open it at once', 'text' => 'You can withdraw it later. Copies that people have downloaded stay with them.']);
    $reviewForm('release', (int) $doc['revision']);
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => $here(), 'label' => 'Cancel', 'variant' => 'secondary']);
    ui_button(['label' => 'Release']);
    echo '</div></form>';
    ui_dialog_end();
} elseif ($ask === 'return' || $ask === 'withdraw') {
    $return = $ask === 'return';
    ui_dialog_start(['id' => $ask . '-dialog', 'title' => $return ? 'Return to ' . $preparer . '?' : 'Withdraw this document?', 'return' => $here(), 'text' => $doc['title']]);
    if (!$return) {
        ui_alert(['kind' => 'warning', 'title' => $peopleText($reach) . ' lose access at once', 'text' => 'Copies that people have downloaded stay with them.']);
    }
    if ($error !== null) {
        ui_alert(['kind' => 'error', 'title' => 'Nothing was changed', 'text' => $error]);
    }
    $reviewForm($ask, (int) $doc['revision']);
    ui_textarea(['id' => 'reason', 'label' => 'Reason', 'required' => true, 'maxlength' => 400, 'value' => $reason, 'error' => $errors['reason'] ?? '',
        'hint' => $return ? $preparer . ' sees this text.' : 'For the school record only.']);
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => $here(), 'label' => $return ? 'Cancel' : 'Keep document', 'variant' => 'secondary']);
    ui_button(['label' => $return ? 'Return document' : 'Withdraw']);
    echo '</div></form>';
    ui_dialog_end();
} elseif ($ask === 'replace') {
    ui_dialog_start(['id' => 'replace-dialog', 'title' => 'Replace the file?', 'return' => $here(),
        'text' => 'This makes version ' . ((int) $doc['version_no'] + 1) . '. The people it is for can open only the new file at once; the old one is kept for the record.']);
    if ($error !== null) {
        ui_alert(['kind' => 'error', 'title' => 'Nothing was changed', 'text' => $error]);
    }
    echo '<form method="post" action="' . bs2_e($here()) . '" class="ui-stack" enctype="multipart/form-data" novalidate data-doc-form>';
    ui_csrf_input('csrf', principal_csrf_token('document-file'));
    echo '<input type="hidden" name="action" value="document-file"><input type="hidden" name="revision" value="' . (int) $doc['revision'] . '">';
    document_file_field($rules, null, $errors['file'] ?? '');
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => $here(), 'label' => 'Cancel', 'variant' => 'secondary']);
    ui_button(['label' => 'Replace the file']);
    echo '</div></form>';
    ui_dialog_end();
} elseif ($ask === 'new_version') {
    ui_dialog_start(['id' => 'new-version-dialog', 'title' => 'Prepare a new version?', 'return' => $here(),
        'text' => 'A copy of the last version becomes a draft. Nobody can open it until you release it. The withdrawn version stays in the record.']);
    $reviewForm('new_version', (int) $doc['revision']);
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => $here(), 'label' => 'Cancel', 'variant' => 'secondary']);
    ui_button(['label' => 'Prepare a new version']);
    echo '</div></form>';
    ui_dialog_end();
}
if ($change) {
    $classes = document_school_classes($db, $actor['school']);
    $groups = [];
    foreach ($classes as $cid => $label) {
        $groups[$cid] = ['label' => $label, 'students' => document_class_students($db, $actor['school'], $cid)];
    }
    document_panel(['id' => 'doc-dialog', 'title' => $teacherDoc ? 'Change who can see it' : 'Change document', 'return' => $here(), 'action' => $here(),
        'csrf' => ['document', principal_csrf_token('document')],
        'text' => $doc['state'] === 'review' ? 'This makes a new version. ' . ($teacherDoc ? $preparer . ' sees the change in the history.' : '') : 'Nobody else sees it until you release it.',
        'hidden' => ['action' => 'document', 'revision' => (int) $doc['revision']], 'role' => ROLE_PRINCIPAL, 'form' => $form ?? document_form_from($doc), 'errors' => $errors,
        'error' => $error, 'rules' => $rules, 'classes' => $classes, 'grades' => document_school_grades($db, $actor['school']), 'groups' => $groups,
        'current' => ['name' => $doc['file_name'], 'bytes' => $doc['file_bytes']], 'buttons' => [['save', 'Save changes', 'primary']]]);
}
principal_page_end($change || $ask === 'replace' ? ['bs2-documents.js'] : []);
