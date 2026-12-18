<?php
declare(strict_types=1);

/*
 * Principal grade review of one assignment: authorized design extension of V2-13 (owner decision
 * 2026-12-18; V2-13 handoff), built from the P-08 record pattern (record card with facts, table, history
 * list) and the library's dialogs. Actions by stage (portal/lib/grade_work.php):
 *   In review   Return to teacher (reason) or Approve (fixes the grading scale in force);
 *   Approved    Publish to families; Correct a score (reason, new revision);
 *   Published   Withdraw publication (reason); Correct a score (families see the correction at once);
 *   Withdrawn   Publish again; Correct a score.
 * ?ask=return|approve|publish|withdraw and ?correct=<student> open the dialogs. A principal who prepared
 * or sent the work cannot review it. Drafts never sent stay with the teacher (not found here).
 */

require_once dirname(__DIR__, 3) . '/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_directory.php';
require_once dirname(__DIR__, 3) . '/portal/lib/grade_work.php';

principal_precheck();
$context = principal_context(require_role(ROLE_PRINCIPAL));
$db = $context['db'];
$workId = auth_positive_id($_GET['work'] ?? null);
$here = static fn(array $q = []): string => principal_url('grade', ['work' => $workId] + $q);
$ask = in_array($_GET['ask'] ?? null, ['return', 'approve', 'publish', 'withdraw'], true) ? $_GET['ask'] : null;
$correct = auth_positive_id($_GET['correct'] ?? null);
$error = null;
$fieldErrors = [];
$form = ['reason' => '', 'points' => ''];

$load = static function () use ($db, $context, $workId): ?array {
    if ($workId === null) {
        return null;
    }
    try {
        return grade_principal_work($db, $context, $workId);
    } catch (SchoolScopeDenied) {
        return null;
    }
};
try {
    $detail = $load();
} catch (Throwable $e) {
    error_log('[principal] Grade review unavailable (' . get_class($e) . ').');
    http_response_code(503);
    principal_page_start($context, 'Grades', 'grade');
    shell_state(['kind' => 'error', 'title' => 'This assignment is temporarily unavailable', 'text' => 'Try again in a few minutes.']);
    principal_page_end();
    exit;
}
if ($detail === null) {
    http_response_code(404);
    principal_page_start($context, 'Assignment not found', 'grade');
    shell_state(['kind' => 'not_found', 'title' => 'Assignment not found', 'text' => 'It is not at your school, or the teacher has not sent it for review yet.',
        'action' => ['href' => principal_url('grades'), 'label' => 'Open Grades']]);
    principal_page_end();
    exit;
}
$work = $detail['work'];
$viewer = (int) $context['viewer']['userID'];
$own = (int) $work['created_by'] === $viewer || (int) ($work['submitted_by'] ?? 0) === $viewer;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;
    $form['reason'] = is_string($_POST['reason'] ?? null) ? mb_substr($_POST['reason'], 0, 400, 'UTF-8') : '';
    $form['points'] = is_string($_POST['points'] ?? null) ? mb_substr(trim($_POST['points']), 0, 12) : '';
    $op = is_string($_POST['op'] ?? null) && in_array($_POST['op'], ['return', 'approve', 'publish', 'withdraw'], true) ? $_POST['op'] : null;
    if ($action === 'grade-review') {
        $ask = $op;
    } else {
        $correct = auth_positive_id($_POST['student'] ?? null);
    }
    if (!in_array($action, ['grade-review', 'grade-correct'], true) || !principal_csrf_valid($action, $_POST['csrf'] ?? null) || ($action === 'grade-review' && $op === null)) {
        http_response_code(400);
        $error = 'This form has expired. Repeat the change.';
    } else {
        try {
            if ($action === 'grade-review') {
                grade_review($db, $context, (int) $workId, $op, ['reason' => $form['reason'], 'revision' => (int) ($_POST['revision'] ?? -1)]);
                $message = match ($op) {
                    'return' => 'Returned to the teacher: ' . $work['title'] . '. The teacher sees your reason.',
                    'approve' => 'Approved: ' . $work['title'] . '. The scores are final. Publish them when families may see them.',
                    'publish' => 'Published: ' . $work['title'] . '. Students and their families can see the scores.',
                    'withdraw' => 'Publication withdrawn: ' . $work['title'] . '. Families no longer see the scores.',
                };
                principal_redirect($op === 'return' ? principal_url('grades') : $here(), $message);
            }
            grade_correct($db, $context, (int) $workId, (int) $correct, $form['points'], $form['reason'], (int) ($_POST['revision'] ?? -1));
            principal_redirect($here() . '#scores-title', 'Score corrected. The earlier score and your reason stay in the history.');
        } catch (GradeInputInvalid $e) {
            http_response_code(422);
            $fieldErrors[str_starts_with($e->field, 'score_') ? 'points' : $e->field] = $e->getMessage();
        } catch (SchoolStateConflict $e) {
            http_response_code(409);
            $error = $e->getMessage() === 'changed' ? 'The scores changed while you were looking. Look at the latest scores and repeat the action.' : $e->getMessage();
        } catch (SchoolScopeDenied) {
            http_response_code(403);
            $error = $own ? 'You prepared or sent this work, so another principal reviews it.' : 'This action is not available to you. Sign in again.';
        } catch (Throwable $e) {
            error_log('[principal] Grade review action failed (' . get_class($e) . ').');
            http_response_code(503);
            $error = 'Nothing was changed. Try again in a few minutes.';
        }
        $detail = $load() ?? $detail;
        $work = $detail['work'];
    }
}

$stage = $detail['stage'];
$max = grade_points_label((string) $work['max_points']);
$teacher = school_query($db, 'SELECT firstName, surName FROM usertable WHERE userID=?', [(int) $work['created_by']])->fetch(PDO::FETCH_ASSOC) ?: ['firstName' => '', 'surName' => ''];
$at = static fn(?string $utc): ?string => $utc === null ? null : (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(timetable_zone())->format('j F Y, g:i A');
$mayCorrect = !$own && in_array($stage, ['approved', 'published', 'withdrawn'], true);
$students = [];
foreach ($detail['rows'] as $r) {
    $students[(int) $r['student_id']] = $r;
}
if ($correct !== null && (!isset($students[$correct]) || !$mayCorrect)) {
    $correct = null;
}
$allowed = $own ? [] : match ($stage) {
    'submitted' => ['return', 'approve'],
    'approved', 'withdrawn' => ['publish'],
    'published' => ['withdraw'],
    default => [],
};
if ($ask !== null && !in_array($ask, $allowed, true)) {
    $ask = null;
}

$chip = grade_work_status($work);
principal_page_start($context, $work['title'], 'grade', [
    'hidden' => true,
    'alerts' => array_values(array_filter([($n = principal_flash()) !== null ? ['kind' => 'success', 'title' => $n] : null,
        $error !== null && $ask === null && $correct === null ? ['kind' => 'error', 'title' => 'Nothing was changed', 'text' => $error] : null])),
    'breadcrumbs' => [['label' => 'Dashboard', 'href' => principal_url('dashboard')], ['label' => 'Grades', 'href' => principal_url('grades')], ['label' => $work['title'], 'href' => null]],
]);
ui_card_start(['class' => 'ui-record']);
?>
<div class="ui-record__top">
  <span class="ui-identity__text">
    <h1 class="ui-record__title"><?= bs2_e($work['title']) ?></h1>
    <span class="ui-record__sub"><?= bs2_e(GRADE_WORK_TYPES[$work['work_type']] . ' · Class ' . $work['class_name'] . ' · ' . $work['subject_name']) ?></span>
  </span>
  <?php ui_status($chip); ?>
</div>
<?php
ui_facts([
    'Teacher' => principal_person_name($teacher['firstName'], $teacher['surName']),
    'Due' => grade_day_label($work['due_day'], true),
    'Points' => 'Out of ' . $max,
    'Average' => $detail['average'] !== null ? grade_percent_label($detail['average']) : null,
    'Grading scale' => $detail['bands'] === null ? 'No approved scale: percentages only' : ($work['scale_bands'] !== null ? 'Fixed at approval' : 'Approved scale in force today'),
    'Families' => $stage === 'published' ? 'Can see the scores' : 'Cannot see the scores',
], 'ui-facts--row');
if ($allowed !== []) {
    echo '<div class="ui-card__foot">';
    foreach ($allowed as $a) {
        ui_link_button(['href' => $here(['ask' => $a]) . '#review-dialog', 'label' => match ($a) {
            'return' => 'Return to teacher', 'approve' => 'Approve', 'publish' => $stage === 'withdrawn' ? 'Publish again' : 'Publish to families', 'withdraw' => 'Withdraw publication',
        }, 'variant' => in_array($a, ['approve', 'publish'], true) ? 'primary' : 'secondary']);
    }
    echo '</div>';
}
ui_card_end();

if ($own) {
    ui_alert(['kind' => 'info', 'title' => 'You prepared or sent this work', 'text' => 'Another principal reviews, publishes and corrects it, so one person never approves their own grades.']);
} elseif ($stage === 'submitted') {
    ui_alert(['kind' => 'info', 'title' => 'Sent for review on ' . $at($work['submitted_at']), 'text' => 'Check the scores. Return them with a reason if something needs a change; approve them when they are right. Approval does not publish them.']);
}

ui_card_start(['title' => 'Scores', 'id' => 'scores', 'sub' => $detail['scored'] . ' of ' . count($detail['rows']) . ' students · revision ' . $detail['revision']]);
?>
<div class="ui-table-wrap">
  <table class="ui-table ui-table--stack">
    <caption class="bs2-visually-hidden"><?= bs2_e('Scores for ' . $work['title'] . ', out of ' . $max . ' points') ?></caption>
    <thead><tr><th scope="col">Student</th><th scope="col">Score</th><th scope="col">Result</th><?= $mayCorrect ? '<th scope="col" class="ui-end">Actions</th>' : '' ?></tr></thead>
    <tbody>
<?php foreach ($detail['rows'] as $r): $name = principal_person_name($r['first_name'], $r['last_name']); ?>
      <tr>
        <th scope="row"><?php ui_identity(['name' => $name]); ?></th>
        <td data-label="Score"><?= $r['points'] === null ? '<span class="ui-text-muted">Not graded</span>' : bs2_e(grade_points_label($r['points']) . ' of ' . $max) ?></td>
        <td data-label="Result"><?= $r['percent'] === null ? '<span class="ui-text-muted">' . BS2_NOT_AVAILABLE . '</span>' : '<strong>' . bs2_e(grade_percent_label($r['percent'])) . '</strong>' . ($r['letter'] !== null ? ' ' . bs2_e($r['letter']) : '') ?></td>
<?php if ($mayCorrect): ?>
        <td class="ui-end" data-label="Actions"><a class="ui-btn ui-btn--quiet" href="<?= bs2_e($here(['correct' => $r['student_id']])) ?>#correct-dialog">Correct<span class="bs2-visually-hidden"> the score of <?= bs2_e($name) ?></span></a></td>
<?php endif; ?>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php
if ($detail['rows'] === []) {
    ui_state(['kind' => 'unavailable', 'heading_level' => 3, 'title' => 'No students on the due day', 'text' => 'The class had no students with a verified class place on the due day.']);
}
ui_card_end();

ui_card_start(['title' => 'History', 'id' => 'history', 'sub' => 'Every step, with who took it and when']);
echo '<ul class="ui-list">';
foreach ($detail['history'] as $e) {
    ui_list_row(['title' => grade_event_label($e), 'detail' => principal_person_name($e['first_name'], $e['last_name']) . ' · ' . $at($e['occurred_at'])]);
}
echo '</ul>';
ui_card_end();

if ($ask !== null) {
    [$title, $text, $button, $variant] = match ($ask) {
        'return' => ['Return to the teacher?', 'The teacher can change the scores again and send them back. Say what needs a change; the teacher sees your reason.', 'Return to teacher', 'secondary'],
        'approve' => ['Approve these grades?', 'The scores become final and the grading scale in force is fixed with them' . ($detail['bands'] === null ? ' (there is no approved scale now, so only percentages are kept)' : '') . '. Families still see nothing until you publish.', 'Approve', 'primary'],
        'publish' => ['Publish to families?', 'Students and their families can then see these scores in their portals. You can withdraw the publication later.', $stage === 'withdrawn' ? 'Publish again' : 'Publish', 'primary'],
        'withdraw' => ['Withdraw the publication?', 'Students and families no longer see these scores. The scores stay approved and can be published again.', 'Withdraw publication', 'danger'],
    };
    ui_dialog_start(['id' => 'review-dialog', 'title' => $title, 'return' => $here(), 'text' => $text]);
    if ($error !== null) {
        ui_alert(['kind' => 'error', 'title' => 'Nothing was changed', 'text' => $error]);
    }
    echo '<form method="post" action="' . bs2_e($here()) . '" class="ui-stack" novalidate>';
    ui_csrf_input('csrf', principal_csrf_token('grade-review'));
    echo '<input type="hidden" name="action" value="grade-review"><input type="hidden" name="op" value="' . $ask . '"><input type="hidden" name="revision" value="' . (int) $detail['revision'] . '">';
    if (in_array($ask, ['return', 'withdraw'], true)) {
        ui_textarea(['id' => 'reason', 'label' => 'Reason', 'required' => true, 'maxlength' => 240, 'value' => $form['reason'], 'error' => $fieldErrors['reason'] ?? '',
            'hint' => 'Your name, the time and the reason are recorded.']);
    }
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => $here(), 'label' => 'Cancel', 'variant' => 'secondary']);
    ui_button(['label' => $button, 'variant' => $variant]);
    echo '</div></form>';
    ui_dialog_end();
}
if ($correct !== null) {
    $r = $students[$correct];
    $name = principal_person_name($r['first_name'], $r['last_name']);
    ui_dialog_start(['id' => 'correct-dialog', 'title' => 'Correct the score of ' . $name . '?', 'return' => $here() . '#scores-title',
        'text' => 'Saved score: ' . ($r['points'] === null ? 'none' : grade_points_label($r['points']) . ' of ' . $max) . '. The earlier score and your reason stay in the history'
            . ($stage === 'published' ? '; families see the new score at once.' : '.')]);
    if ($error !== null) {
        ui_alert(['kind' => 'error', 'title' => 'Nothing was changed', 'text' => $error]);
    }
    echo '<form method="post" action="' . bs2_e($here()) . '" class="ui-stack" novalidate>';
    ui_csrf_input('csrf', principal_csrf_token('grade-correct'));
    echo '<input type="hidden" name="action" value="grade-correct"><input type="hidden" name="student" value="' . $correct . '"><input type="hidden" name="revision" value="' . (int) $detail['revision'] . '">';
    ui_field(['id' => 'points', 'label' => 'New score, out of ' . $max, 'required' => true, 'maxlength' => 7, 'inputmode' => 'decimal', 'autocomplete' => 'off', 'value' => $form['points'],
        'error' => $fieldErrors['points'] ?? '']);
    ui_textarea(['id' => 'reason', 'label' => 'Reason', 'required' => true, 'maxlength' => 240, 'value' => $form['reason'], 'error' => $fieldErrors['reason'] ?? '',
        'hint' => 'For example: a page of the test was not marked.']);
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => $here() . '#scores-title', 'label' => 'Cancel', 'variant' => 'secondary']);
    ui_button(['label' => 'Correct score']);
    echo '</div></form>';
    ui_dialog_end();
}
principal_page_end();
