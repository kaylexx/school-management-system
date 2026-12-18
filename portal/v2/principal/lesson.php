<?php
declare(strict_types=1);

/*
 * P-03 lesson (frames 159:43624 at 1440, 159:44642 at 390): the saved marks of one lesson, the
 * waiting requests and the corrections. A correction adds a revision; nothing is overwritten.
 * ?correct=<student> opens the correction dialog; ?request=<id> opens the request decision.
 * Deviation, recorded in the handoff: the second paragraph about families and messages is left out
 * until family notices exist (V2-09, V2-15).
 */

require_once dirname(__DIR__, 3) . '/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_attendance.php';
require_once dirname(__DIR__, 3) . '/portal/lib/academic_setup.php';

principal_precheck();
$context = principal_context(require_role(ROLE_PRINCIPAL));
$db = $context['db'];
$sessionId = auth_positive_id($_GET['session'] ?? null);
$errors = [];
$form = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $token = in_array($action, ['allow-late', 'withdraw-late'], true) ? 'late' : $action;
    if (!in_array($action, ['correct-mark', 'decide-request', 'allow-late', 'withdraw-late'], true) || !principal_csrf_valid($token, $_POST['csrf'] ?? null) || $sessionId === null) {
        http_response_code(400);
        principal_page_start($context, 'Lesson', 'lesson');
        shell_state(['kind' => 'error', 'title' => 'This form has expired', 'text' => 'Open the lesson again and repeat the change.']);
        principal_page_end();
        exit;
    }
    $back = principal_url('lesson', ['session' => $sessionId]);
    try {
        if ($action === 'correct-mark') {
            $student = auth_positive_id($_POST['student'] ?? null) ?? throw new SchoolScopeDenied();
            $form = ['correct' => $student, 'mark' => $_POST['mark'] ?? null, 'reason' => $_POST['reason'] ?? ''];
            principal_correct_mark($db, $context, $sessionId, $student, $_POST['mark'] ?? null, $_POST['reason'] ?? null,
                (int) ($_POST['revision'] ?? -1));
            principal_redirect($back, 'The mark was corrected. The old mark and your reason are kept.');
        }
        if ($action === 'allow-late') {
            $form = ['late' => 1, 'late_reason' => $_POST['late_reason'] ?? ''];
            $allowed = principal_allow_late_finalization($db, $context, $sessionId, $_POST['late_reason'] ?? null);
            principal_redirect($back, 'Late finalization allowed until ' . principal_day_label($allowed['valid_until'], 'long')
                . '. The teacher can now complete the marks and make them final. No message was sent.');
        }
        if ($action === 'withdraw-late') {
            principal_withdraw_late_finalization($db, $context, $sessionId);
            principal_redirect($back, 'Late finalization withdrawn. Marks saved so far stay a draft.');
        }
        $request = auth_positive_id($_POST['request'] ?? null) ?? throw new SchoolScopeDenied();
        $decision = is_string($_POST['decision'] ?? null) ? $_POST['decision'] : '';
        $form = ['request' => $request, 'note' => $_POST['note'] ?? ''];
        principal_decide_request($db, $context, $request, $decision, $_POST['note'] ?? null);
        principal_redirect($back, $decision === 'apply' ? 'The request was applied. The old mark is kept.' : 'The request was declined.');
    } catch (InvalidArgumentException $error) {
        http_response_code(422);
        $errors[match (true) {
            $action === 'allow-late' => 'late_reason',
            $action === 'correct-mark' => str_contains($error->getMessage(), 'reason') ? 'reason' : 'mark',
            default => str_contains($error->getMessage(), 'Say why') ? 'note' : 'decision',
        }] = $error->getMessage();
    } catch (SchoolStateConflict $error) {
        http_response_code(409);
        $errors['form'] = $error->getMessage() !== '' ? $error->getMessage() : 'The lesson changed. Open it again.';
    } catch (SchoolScopeDenied) {
        $sessionId = null; // answered below as not found, without saying whether the lesson exists
    } catch (Throwable $error) {
        error_log('[principal] Correction failed (' . get_class($error) . ').');
        http_response_code(503);
        $errors['form'] = 'The change was not saved. Try again later.';
    }
}

$lesson = null;
if ($sessionId !== null) {
    try {
        $lesson = principal_lesson($db, $context, $sessionId);
    } catch (SchoolScopeDenied | SchoolStateConflict) {
        $lesson = null;
    } catch (Throwable $error) {
        error_log('[principal] Lesson unavailable (' . get_class($error) . ').');
        http_response_code(503);
        principal_page_start($context, 'Lesson', 'lesson');
        shell_state(['kind' => 'error', 'title' => 'This lesson is temporarily unavailable', 'text' => 'Try again later.']);
        principal_page_end();
        exit;
    }
}
if ($lesson === null) {
    http_response_code(404);
    principal_page_start($context, 'Lesson not found', 'lesson');
    shell_state(['kind' => 'not_found', 'title' => 'This lesson is not available', 'text' => 'It may belong to another school, or it was not reviewed.',
        'action' => ['href' => principal_url('attendance'), 'label' => 'Back to attendance']]);
    principal_page_end();
    exit;
}

$title = bs2_class_label($lesson['class_ref']) . ', ' . $lesson['period'];
$here = principal_url('lesson', ['session' => $sessionId]);
$saved = $lesson['state'] === 'finalized';
$byStudent = array_column($lesson['roster'], null, 'student_id');

// Late, absent and requested marks first, then the rest by name (frame caption).
$rows = $lesson['roster'];
usort($rows, static function (array $a, array $b) use ($lesson): int {
    $rank = static fn(array $r): int => isset($lesson['waiting'][$r['student_id']]) ? 0 : (in_array($r['mark'], ['absent', 'late', null], true) ? 1 : 2);
    return $rank($a) <=> $rank($b);
});

$correct = auth_positive_id($form['correct'] ?? $_GET['correct'] ?? null);
$correct = $saved && $correct !== null && isset($byStudent[$correct]) && !isset($lesson['waiting'][$correct]) ? $correct : null;
$requestId = auth_positive_id($form['request'] ?? $_GET['request'] ?? null);
$request = null;
foreach ($lesson['waiting'] as $w) {
    if ((int) $w['correction_id'] === $requestId) {
        $request = $w;
    }
}
$applied = array_values(array_filter($lesson['history'], static fn(array $h): bool => $h['status'] !== 'waiting'));
// Late finalization (owner policy 2026-12-18): a lesson of a previous confirmed open day that is not final.
$lessonToday = attendance_lesson_today($lesson['timezone']);
$pastOpen = !$saved && $lesson['school_day'] < $lessonToday;
$dayOpen = $pastOpen && academic_day_status($db, (int) $context['school'], $lesson['school_day']) === 'open';
$latePermission = $pastOpen ? attendance_late_permission($db, (int) $sessionId, $lessonToday) : null;
$lateHistory = attendance_late_history($db, (int) $sessionId);
$askLate = $dayOpen && $latePermission === null && (isset($form['late']) || isset($_GET['late']));
$teacherName = principal_person_name($lesson['teacher_first'], $lesson['teacher_last']);

principal_page_start($context, $title, 'lesson', [
    'hidden' => true,
    'breadcrumbs' => [['label' => 'Dashboard', 'href' => principal_url('dashboard')], ['label' => 'Attendance', 'href' => principal_url('attendance')], ['label' => $title, 'href' => null]],
    'alerts' => array_values(array_filter([
        ($n = principal_flash()) !== null ? ['kind' => 'success', 'title' => $n] : null,
        isset($errors['form']) && $correct === null && $request === null && !$askLate ? ['kind' => 'error', 'title' => $errors['form']] : null,
    ])),
]);
?>
<div class="ui-grid ui-grid--main-aside">
  <div class="ui-stack">
<?php ui_card_start(['class' => 'ui-record']); ?>
    <div class="ui-record__top">
      <div>
        <h1 class="ui-record__title"><?= bs2_e(bs2_class_label($lesson['class_ref']) . ' · ' . $lesson['label']) ?></h1>
        <p class="ui-record__sub"><?= bs2_e(principal_day_label($lesson['school_day'], 'full') . ' · ' . $lesson['period'] . (($t = principal_lesson_time($lesson)) !== '' ? ', ' . $t : '')) ?></p>
      </div>
      <?php ui_status($saved ? ['kind' => 'success', 'label' => 'Saved'] : ['kind' => 'warning', 'label' => $lesson['state'] === 'draft' ? 'Draft, not saved' : 'Not recorded']); ?>
    </div>
<?php
$marked = count(array_filter($lesson['roster'], static fn(array $r): bool => $r['mark'] !== null));
ui_facts([
    'Teacher' => principal_person_name($lesson['teacher_first'] ?? null, $lesson['teacher_last'] ?? null),
    'Saved' => $saved && !empty($lesson['saved_at']) ? (new DateTimeImmutable($lesson['saved_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($lesson['timezone']))->format('g:i A') : 'Not saved',
    'Marks' => $saved ? $marked . ' of ' . count($lesson['roster']) : 'Not recorded',
], 'ui-facts--row');
ui_card_end();

ui_card_start(['title' => 'Marks', 'id' => 'marks', 'sub' => 'Saved marks. Every correction keeps the old mark']);
?>
    <div class="ui-table-wrap">
      <table class="ui-table ui-table--stack">
        <caption class="ui-table__caption">Shown: <?= count($rows) ?> of <?= count($lesson['roster']) ?> students. Late, absent and requested marks come first.</caption>
        <thead><tr><th scope="col">Student</th><th scope="col">Saved mark</th><th scope="col">Request</th><th scope="col" class="ui-end">Actions</th></tr></thead>
        <tbody>
<?php foreach ($rows as $r): $w = $lesson['waiting'][$r['student_id']] ?? null; $name = principal_person_name($r['first_name'], $r['last_name']); ?>
          <tr<?= $w !== null ? ' class="ui-row--exception"' : '' ?>>
            <th scope="row"><?php ui_identity(['name' => $name, 'href' => principal_url('student', ['id' => $r['student_id']])]); ?></th>
            <td data-label="Saved mark"><?php ui_mark($saved ? $r['mark'] : null); ?></td>
            <td data-label="Request"><?= $w !== null ? 'Asked: ' . bs2_e(principal_mark_label($w['requested_mark'])) : '<span class="ui-text-muted">None</span>' ?></td>
            <td class="ui-end" data-label="Actions">
<?php if ($w !== null): ?>
              <a class="ui-btn ui-btn--secondary" href="<?= bs2_e(principal_url('lesson', ['session' => $sessionId, 'request' => $w['correction_id']])) ?>">Review<span class="bs2-visually-hidden"> request for <?= bs2_e($name) ?></span></a>
<?php elseif ($saved): ?>
              <a class="ui-btn ui-btn--quiet" href="<?= bs2_e(principal_url('lesson', ['session' => $sessionId, 'correct' => $r['student_id']])) ?>">Correct<span class="bs2-visually-hidden"> mark of <?= bs2_e($name) ?></span></a>
<?php else: ?>
              <span class="ui-text-muted">Not saved</span>
<?php endif; ?>
            </td>
          </tr>
<?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php ui_card_end(); ?>
  </div>
  <div class="ui-stack">
<?php
if ($pastOpen || $lateHistory !== []) {
    // Order: what applies now, then earlier permissions (the open one is already in the facts), then the action.
    ui_card_start(['title' => 'Late finalization', 'id' => 'late', 'sub' => 'For a lesson of an earlier day that is not final']);
    if ($latePermission !== null) {
        ui_facts(['Allowed by' => principal_person_name($latePermission['granted_first'], $latePermission['granted_last']),
            'Until' => principal_day_label($latePermission['valid_until'], 'long'), 'Reason' => $latePermission['reason']]);
    } elseif ($dayOpen) {
        echo '<p>' . bs2_e($teacherName . ' can complete these marks and make them final only with your permission. Your name, the time and the reason are recorded.') . '</p>';
    } elseif ($pastOpen) {
        echo '<p class="ui-text-muted">This day is not confirmed as an open school day in the calendar, so its attendance cannot be made final late.</p>';
    }
    $earlierPermissions = array_values(array_filter($lateHistory,
        static fn(array $h): bool => $latePermission === null || (int) $h['permission_id'] !== (int) $latePermission['permission_id']));
    if ($earlierPermissions !== []) {
        $at = static fn(string $t): string => (new DateTimeImmutable($t, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($lesson['timezone']))->format('j F, g:i A');
        echo '<ul class="ui-list">';
        foreach ($earlierPermissions as $h) {
            ui_list_row(['title' => 'Allowed by ' . principal_person_name($h['granted_first'], $h['granted_last']) . ', ' . $at($h['granted_at']),
                'detail' => $h['reason'] . ($h['withdrawn_at'] !== null ? ' · Withdrawn by ' . principal_person_name($h['withdrawn_first'], $h['withdrawn_last']) . ', ' . $at($h['withdrawn_at']) : ''),
                'status' => $h['used_at'] !== null ? ['kind' => 'success', 'label' => 'Made final'] : ($h['withdrawn_at'] !== null ? ['kind' => 'neutral', 'label' => 'Withdrawn']
                    : ($h['valid_until'] < $lessonToday ? ['kind' => 'neutral', 'label' => 'Expired'] : ['kind' => 'info', 'label' => 'Open']))]);
        }
        echo '</ul>';
    }
    if ($latePermission !== null) {
        echo '<form method="post" action="' . bs2_e($here) . '" class="ui-card__foot">';
        ui_csrf_input('csrf', principal_csrf_token('late'));
        echo '<input type="hidden" name="action" value="withdraw-late">';
        ui_button(['label' => 'Withdraw permission', 'variant' => 'secondary']);
        echo '</form>';
    } elseif ($dayOpen) {
        echo '<div class="ui-card__foot">';
        ui_link_button(['href' => principal_url('lesson', ['session' => $sessionId, 'late' => 1]) . '#late-dialog', 'label' => 'Allow late finalization', 'variant' => 'secondary']);
        echo '</div>';
    }
    ui_card_end();
}

ui_card_start(['title' => 'Corrections in this lesson', 'id' => 'corrections']);
if ($applied === []) {
    echo '<p class="ui-text-muted">No mark of this lesson was corrected.</p>';
} else {
    echo '<ul class="ui-list">';
    // Waiting requests are reviewed from the Marks table; this list holds what was decided.
    foreach ($applied as $h) {
        $when = (new DateTimeImmutable($h['decided_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($lesson['timezone']))->format('j F, g:i A');
        $outcome = ['applied' => '', 'declined' => ' (declined)', 'withdrawn' => ' (taken back)'][$h['status']];
        ui_list_row(['title' => principal_person_name($h['student_first'], $h['student_last']) . ': '
                . principal_mark_label($h['previous_mark']) . ' to ' . principal_mark_label($h['requested_mark']) . $outcome,
            'detail' => principal_person_name($h['decided_first'], $h['decided_last']) . ', ' . $when . ' · ' . $h['reason']
                . ($h['decision_note'] !== null ? ' · ' . $h['decision_note'] : '')]);
    }
    echo '</ul>';
}
ui_card_end();

ui_card_start(['title' => 'What happens after a correction', 'id' => 'after']);
echo '<p>The old mark, the new mark, your name, the time and the reason are kept.</p>';
ui_card_end();
?>
  </div>
</div>
<?php
if ($correct !== null) {
    $r = $byStudent[$correct];
    $name = principal_person_name($r['first_name'], $r['last_name']);
    ui_dialog_start(['id' => 'correct-dialog', 'title' => 'Correct the mark of ' . $name, 'return' => $here,
        'text' => 'Saved mark: ' . principal_mark_label($r['mark']) . '. Choose the right mark and say why.']);
    if (isset($errors['form'])) {
        ui_alert(['kind' => 'error', 'title' => $errors['form']]);
    }
    echo '<form method="post" action="' . bs2_e($here) . '" class="ui-stack">';
    ui_csrf_input('csrf', principal_csrf_token('correct-mark'));
    echo '<input type="hidden" name="action" value="correct-mark"><input type="hidden" name="student" value="' . (int) $correct . '">'
        . '<input type="hidden" name="revision" value="' . (int) $lesson['revision'] . '">';
    $chosen = is_string($form['mark'] ?? null) ? $form['mark'] : null;
    echo '<fieldset class="ui-choice"' . (isset($errors['mark']) ? ' aria-describedby="mark-error"' : '') . '><legend>New mark</legend><div class="ui-choice__options">';
    foreach (BS2_MARKS as $value => [$label]) {
        $off = $value === $r['mark'];
        echo '<label class="ui-choice__option"><input type="radio" name="mark" value="' . $value . '" required'
            . ($chosen === $value ? ' checked' : '') . ($off ? ' disabled' : '') . '><span>' . $label . ($off ? ' (saved)' : '') . '</span></label>';
    }
    echo '</div>' . (isset($errors['mark']) ? '<p class="ui-field__error" id="mark-error">' . bs2_e($errors['mark']) . '</p>' : '') . '</fieldset>';
    ui_textarea(['id' => 'reason', 'name' => 'reason', 'label' => 'Reason', 'hint' => 'Kept with the correction. Up to 500 characters.',
        'maxlength' => ATTENDANCE_REASON_MAX, 'required' => true, 'value' => is_string($form['reason'] ?? null) ? $form['reason'] : '', 'error' => $errors['reason'] ?? '']);
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => $here, 'label' => 'Cancel', 'variant' => 'secondary']);
    ui_button(['label' => 'Save correction']);
    echo '</div></form>';
    ui_dialog_end();
}

if ($request !== null) {
    $name = principal_person_name($request['student_first'], $request['student_last']);
    ui_dialog_start(['id' => 'request-dialog', 'title' => 'Review the request for ' . $name, 'return' => $here]);
    if (isset($errors['form'])) {
        ui_alert(['kind' => 'error', 'title' => $errors['form']]);
    }
    ui_facts([
        'Asked by' => principal_person_name($request['by_first'], $request['by_last']),
        'Change' => principal_mark_label($request['previous_mark']) . ' to ' . principal_mark_label($request['requested_mark']),
        'Reason' => $request['reason'],
    ]);
    echo '<form method="post" action="' . bs2_e($here) . '" class="ui-stack">';
    ui_csrf_input('csrf', principal_csrf_token('decide-request'));
    echo '<input type="hidden" name="action" value="decide-request"><input type="hidden" name="request" value="' . (int) $request['correction_id'] . '">';
    ui_textarea(['id' => 'note', 'name' => 'note', 'label' => 'Note to the teacher', 'hint' => 'Needed when you decline. Up to 500 characters.',
        'maxlength' => ATTENDANCE_REASON_MAX, 'value' => is_string($form['note'] ?? null) ? $form['note'] : '', 'error' => $errors['note'] ?? ($errors['decision'] ?? '')]);
    echo '<div class="ui-dialog__actions">';
    ui_button(['label' => 'Decline', 'variant' => 'secondary', 'name' => 'decision', 'value' => 'decline']);
    ui_button(['label' => 'Apply the change', 'name' => 'decision', 'value' => 'apply']);
    echo '</div></form>';
    ui_dialog_end();
}
if ($askLate) {
    $until = (new DateTimeImmutable($lessonToday))->modify('+' . ATTENDANCE_LATE_DAYS . ' days')->format('Y-m-d');
    ui_dialog_start(['id' => 'late-dialog', 'title' => 'Allow late finalization?', 'return' => $here,
        'text' => $teacherName . ' can complete the marks of ' . principal_day_label($lesson['school_day'], 'long') . ' and make them final until '
            . principal_day_label($until, 'long') . '. Your name, the time and the reason are recorded. No message is sent.']);
    if (isset($errors['form'])) {
        ui_alert(['kind' => 'error', 'title' => $errors['form']]);
    }
    echo '<form method="post" action="' . bs2_e($here) . '" class="ui-stack">';
    ui_csrf_input('csrf', principal_csrf_token('late'));
    echo '<input type="hidden" name="action" value="allow-late">';
    ui_field(['id' => 'late_reason', 'label' => 'Reason', 'required' => true, 'maxlength' => 240, 'value' => is_string($form['late_reason'] ?? null) ? $form['late_reason'] : '',
        'placeholder' => 'For example: network outage during the lesson', 'error' => $errors['late_reason'] ?? '']);
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => $here, 'label' => 'Cancel', 'variant' => 'secondary']);
    ui_button(['label' => 'Allow late finalization']);
    echo '</div></form>';
    ui_dialog_end();
}
principal_page_end();
