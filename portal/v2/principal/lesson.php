<?php
declare(strict_types=1);

/*
 * P-03 lesson (frames 159:43624 at 1440, 159:44642 at 390): the saved marks of one lesson, the
 * waiting requests and the corrections. A correction adds a revision; nothing is overwritten.
 * ?correct=<student> opens "Correct this mark?"; ?request=<id> opens it with the teacher's request, and
 * ?request=<id>&keep=1 opens "Keep the saved mark?" (notes 159:44960). Reasons are 5 to 300 characters.
 * Deviations, recorded in PROGRESS.md: the second paragraph about families and messages is left out
 * until family notices exist (V2-09, V2-15); the student ID under the name has no source yet; a request
 * applies the mark the teacher asked for (the request service has no other mark), so another mark is
 * refused with a message.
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
$decided = null;
const LESSON_REASON_MIN = 5;
const LESSON_REASON_MAX = 300;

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
    // Spec P-03 (update): a reason of 5 to 300 characters for every decision on a mark.
    $reasonOf = static function (mixed $text): string {
        $text = is_string($text) ? trim($text) : '';
        if (mb_strlen($text, 'UTF-8') < LESSON_REASON_MIN || mb_strlen($text, 'UTF-8') > LESSON_REASON_MAX) {
            throw new InvalidArgumentException('Give a reason of ' . LESSON_REASON_MIN . ' to ' . LESSON_REASON_MAX . ' characters.');
        }
        return $text;
    };
    $nameIn = static function (int $student) use ($db, $context, $sessionId): ?array {
        foreach (principal_lesson($db, $context, $sessionId)['roster'] as $r) {
            if ((int) $r['student_id'] === $student) {
                return $r;
            }
        }
        return null;
    };
    try {
        if ($action === 'correct-mark') {
            $student = auth_positive_id($_POST['student'] ?? null) ?? throw new SchoolScopeDenied();
            $form = ['correct' => $student, 'mark' => $_POST['mark'] ?? null, 'reason' => $_POST['reason'] ?? ''];
            principal_correct_mark($db, $context, $sessionId, $student, $_POST['mark'] ?? null, $reasonOf($_POST['reason'] ?? null),
                (int) ($_POST['revision'] ?? -1));
            $r = $nameIn($student);
            principal_redirect($back, ($r === null ? 'The mark was corrected' : principal_person_name($r['first_name'], $r['last_name'])
                . ' is now ' . principal_mark_label($r['mark'])) . "\nThe old mark is kept in the history.");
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
        $form = ['request' => $request, 'mark' => $_POST['mark'] ?? null, 'reason' => $_POST['reason'] ?? '', 'keep' => $decision === 'decline'];
        $waiting = null;
        foreach (principal_lesson($db, $context, $sessionId)['waiting'] as $w) {
            $waiting = (int) $w['correction_id'] === $request ? $w : $waiting;
        }
        if ($waiting !== null && $decision === 'apply' && ($_POST['mark'] ?? null) !== $waiting['requested_mark']) {
            throw new InvalidArgumentException('This request asks for ' . principal_mark_label($waiting['requested_mark'])
                . '. For another mark, keep ' . principal_mark_label($waiting['previous_mark']) . ', then correct the mark.');
        }
        principal_decide_request($db, $context, $request, $decision, $reasonOf($_POST['reason'] ?? null));
        $name = $waiting === null ? 'The student' : principal_person_name($waiting['student_first'], $waiting['student_last']);
        principal_redirect($back, $decision === 'apply'
            ? $name . ' is now ' . principal_mark_label($waiting['requested_mark'] ?? null) . "\nThe old mark is kept in the history."
            : $name . ' stays ' . principal_mark_label($waiting['previous_mark'] ?? null) . "\nThe teacher sees your reason.");
    } catch (InvalidArgumentException $error) {
        http_response_code(422);
        $errors[match (true) {
            $action === 'allow-late' => 'late_reason',
            str_contains($error->getMessage(), 'reason') => 'reason',
            default => 'mark',
        }] = $error->getMessage();
    } catch (SchoolStateConflict $error) {
        http_response_code(409);
        if ($action === 'decide-request' && str_contains($error->getMessage(), 'already decided')) {
            $decided = (int) ($form['request'] ?? 0); // "Already decided": shown with the time, the dialog stays closed
            $form = [];
        } else {
            $errors['form'] = $error->getMessage() !== '' ? $error->getMessage() : 'The lesson changed. Open it again.';
        }
    } catch (SchoolScopeDenied) {
        $sessionId = null; // answered below as not found, without saying whether the lesson exists
    } catch (Throwable $error) {
        error_log('[principal] Correction failed (' . get_class($error) . ').');
        http_response_code(503);
        $errors['form'] = 'The mark was not corrected';
        $errors['form_text'] = 'Nothing was changed. Try again in a few minutes.';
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
$keep = $request !== null && (!empty($form['keep']) || isset($_GET['keep']));
$zone = new DateTimeZone($lesson['timezone']);
$localTime = static fn(string $utc, string $format): string => (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone($zone)->format($format);
$alerts = [];
if (($n = principal_flash()) !== null) {
    [$noticeTitle, $noticeText] = array_pad(explode("\n", $n, 2), 2, '');
    $alerts[] = ['kind' => 'success', 'title' => $noticeTitle, 'text' => $noticeText];
}
if ($decided !== null) {
    foreach ($lesson['history'] as $h) {
        if ((int) $h['correction_id'] === $decided && $h['decided_at'] !== null) {
            $alerts[] = ['kind' => 'info', 'title' => 'Already decided',
                'text' => 'This request was answered at ' . $localTime($h['decided_at'], 'g:i A') . '. The page is up to date now.'];
        }
    }
}
if (isset($errors['form']) && $correct === null && $request === null && !$askLate) {
    $alerts[] = ['kind' => 'error', 'title' => $errors['form'], 'text' => $errors['form_text'] ?? ''];
}

principal_page_start($context, $title, 'lesson', [
    'hidden' => true,
    'breadcrumbs' => [['label' => 'Dashboard', 'href' => principal_url('dashboard')], ['label' => 'Attendance', 'href' => principal_url('attendance')], ['label' => $title, 'href' => null]],
    'alerts' => $alerts,
    'css' => ['css/bs2-principal-lesson.css'],
]);
$marked = count(array_filter($lesson['roster'], static fn(array $r): bool => $r['mark'] !== null));
?>
<a class="ui-studentrec__back" href="<?= bs2_e(principal_back_href('lesson', principal_url('attendance'))) ?>"><?= bs2_icon_svg('chevron-left', null, 16) ?>Back</a>
<section class="p03l-summary" aria-labelledby="lesson-title">
  <div class="p03l-summary__head">
    <div class="p03l-summary__text">
      <h1 class="p03l-summary__title" id="lesson-title"><?= bs2_e(bs2_class_label($lesson['class_ref']) . ' · ' . $lesson['label']) ?></h1>
      <p class="p03l-summary__sub"><?= bs2_e(principal_day_label($lesson['school_day'], 'full') . ' · ' . $lesson['period'] . (($t = principal_lesson_time($lesson)) !== '' ? ', ' . $t : '')) ?></p>
    </div>
    <?php ui_status($saved ? ['kind' => 'success', 'label' => 'Saved'] : ['kind' => 'warning', 'label' => $lesson['state'] === 'draft' ? 'Draft, not saved' : 'Not recorded']); ?>
  </div>
  <dl class="p03l-summary__facts">
    <div><dt>Teacher</dt><dd><?= bs2_e($teacherName) ?></dd></div>
    <div><dt>Saved</dt><dd><?= $saved && !empty($lesson['saved_at']) ? bs2_e($localTime($lesson['saved_at'], 'g:i A')) : 'Not saved' ?></dd></div>
    <div><dt>Marks</dt><dd><?= $saved ? $marked . ' of ' . count($lesson['roster']) : 'Not recorded' ?></dd></div>
  </dl>
</section>

<div class="p03l-cols">
  <div class="p03l-main">
<?php ui_card_start(['title' => 'Marks', 'id' => 'marks', 'sub' => 'Saved marks. Every correction keeps the old mark', 'class' => 'p03l-marks']); ?>
    <div class="ui-table-wrap p03l-table">
      <table class="ui-table" aria-labelledby="marks-title" aria-describedby="marks-shown">
        <thead><tr><th scope="col">Student</th><th scope="col">Saved mark</th><th scope="col">Request</th><th scope="col" class="ui-end">Actions</th></tr></thead>
        <tbody>
<?php foreach ($rows as $r): $w = $lesson['waiting'][$r['student_id']] ?? null; $name = principal_person_name($r['first_name'], $r['last_name']); ?>
          <tr>
            <th scope="row"><?php ui_identity(['name' => $name, 'href' => principal_url('student', ['id' => $r['student_id']])]); ?></th>
            <td><?php ui_mark($saved ? $r['mark'] : null); ?></td>
            <td><?= $w !== null ? 'Asked: ' . bs2_e(principal_mark_label($w['requested_mark'])) : '' ?></td>
            <td class="ui-end">
<?php if ($w !== null): ?>
              <a class="ui-btn ui-btn--quiet" href="<?= bs2_e(principal_url('lesson', ['session' => $sessionId, 'request' => $w['correction_id']])) ?>#request-dialog">Review<span class="bs2-visually-hidden"> the request for <?= bs2_e($name) ?></span></a>
<?php elseif ($saved): ?>
              <a class="ui-btn ui-btn--quiet" href="<?= bs2_e(principal_url('lesson', ['session' => $sessionId, 'correct' => $r['student_id']])) ?>#correct-dialog">Correct<span class="bs2-visually-hidden"> the mark of <?= bs2_e($name) ?></span></a>
<?php else: ?>
              <span class="ui-text-muted">Not saved</span>
<?php endif; ?>
            </td>
          </tr>
<?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <ul class="p03l-cards" aria-labelledby="marks-title">
<?php foreach ($rows as $r): $w = $lesson['waiting'][$r['student_id']] ?? null; $name = principal_person_name($r['first_name'], $r['last_name']);
    // Phones (159:44642): each student is a record item that opens Review or Correct.
    $href = $w !== null ? principal_url('lesson', ['session' => $sessionId, 'request' => $w['correction_id']]) . '#request-dialog'
        : ($saved ? principal_url('lesson', ['session' => $sessionId, 'correct' => $r['student_id']]) . '#correct-dialog' : null); ?>
      <li><<?= $href !== null ? 'a class="p03l-card" href="' . bs2_e($href) . '"' : 'div class="p03l-card"' ?>>
        <span class="p03l-card__text"><strong><?= bs2_e($name) ?></strong><?php if ($w !== null): ?><small><?= bs2_e('Asked: ' . principal_mark_label($w['requested_mark'])) ?></small><?php endif; ?></span>
        <?php ui_mark($saved ? $r['mark'] : null); ?>
<?php if ($href !== null): ?>
        <span class="bs2-visually-hidden"><?= $w !== null ? 'Review the request' : 'Correct the mark' ?></span><?= bs2_icon_svg('chevron-right', null, 18) ?>
      </a></li>
<?php else: ?>
      </div></li>
<?php endif; ?>
<?php endforeach; ?>
    </ul>
    <p class="p03l-shown" id="marks-shown">Shown: <?= count($rows) ?> of <?= count($lesson['roster']) ?> students. Late, absent and requested marks come first.</p>
<?php ui_card_end(); ?>
  </div>
  <div class="p03l-side">
<?php
if ($pastOpen || $lateHistory !== []) {
    // Owner policy of 2026-12-18 (not drawn in the frames). Order: what applies now, earlier permissions, then the action.
    ui_card_start(['title' => 'Late finalization', 'id' => 'late', 'sub' => 'For a lesson of an earlier day that is not final']);
    if ($latePermission !== null) {
        ui_facts(['Allowed by' => principal_person_name($latePermission['granted_first'], $latePermission['granted_last']),
            'Until' => principal_day_label($latePermission['valid_until'], 'long'), 'Reason' => $latePermission['reason']]);
    } elseif ($dayOpen) {
        echo '<p class="p03l-text">' . bs2_e($teacherName . ' can complete these marks and make them final only with your permission. Your name, the time and the reason are recorded.') . '</p>';
    } elseif ($pastOpen) {
        echo '<p class="p03l-text">This day is not confirmed as an open school day in the calendar, so its attendance cannot be made final late.</p>';
    }
    $earlierPermissions = array_values(array_filter($lateHistory,
        static fn(array $h): bool => $latePermission === null || (int) $h['permission_id'] !== (int) $latePermission['permission_id']));
    if ($earlierPermissions !== []) {
        echo '<ul class="ui-list p03l-records">';
        foreach ($earlierPermissions as $h) {
            ui_list_row(['title' => 'Allowed by ' . principal_person_name($h['granted_first'], $h['granted_last']) . ', ' . $localTime($h['granted_at'], 'j F, g:i A'),
                'detail' => $h['reason'] . ($h['withdrawn_at'] !== null ? ' · Withdrawn by ' . principal_person_name($h['withdrawn_first'], $h['withdrawn_last']) . ', ' . $localTime($h['withdrawn_at'], 'j F, g:i A') : ''),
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
    echo '<p class="p03l-text">No mark of this lesson was corrected.</p>';
} else {
    // Waiting requests are reviewed from the Marks table; this list holds what was decided.
    echo '<ul class="ui-list p03l-records">';
    foreach ($applied as $h) {
        $outcome = ['applied' => '', 'declined' => ' (kept)', 'withdrawn' => ' (taken back)'][$h['status']];
        ui_list_row(['title' => principal_person_name($h['student_first'], $h['student_last']) . ': '
                . principal_mark_label($h['previous_mark']) . ' to ' . principal_mark_label($h['requested_mark']) . $outcome,
            'detail' => principal_person_name($h['decided_first'], $h['decided_last']) . ', ' . $localTime($h['decided_at'], 'j F, g:i A') . ' · ' . $h['reason']
                . ($h['decision_note'] !== null ? ' · ' . $h['decision_note'] : '')]);
    }
    echo '</ul>';
}
ui_card_end();

ui_card_start(['title' => 'What happens after a correction', 'id' => 'after']);
echo '<p class="p03l-text">The old mark, the new mark, your name, the time and the reason are kept.</p>';
ui_card_end();
?>
  </div>
</div>
<?php
/** The radio list of the dialog (notes 159:45116): Present, Absent, Late. */
$markRadios = static function (?string $chosen, bool $invalid) use ($errors): void {
    echo '<fieldset class="p03l-marks-choice"' . ($invalid ? ' aria-describedby="mark-error"' : '') . '><legend>New mark</legend>';
    foreach (['present', 'absent', 'late'] as $value) {
        $label = principal_mark_label($value);
        echo '<label class="ui-check__label" for="mark-' . $value . '"><span class="ui-check__box"><input class="ui-check__input" type="radio" id="mark-' . $value
            . '" name="mark" value="' . $value . '" required' . ($chosen === $value ? ' checked' : '') . '></span><span>' . $label . '</span></label>';
    }
    if ($invalid) {
        echo '<p class="ui-field__error" id="mark-error">' . bs2_e($errors['mark']) . '</p>';
    }
    echo '</fieldset>';
};
$reasonField = static function (string $label, string $placeholder, string $hint) use ($errors, $form): void {
    ui_textarea(['id' => 'reason', 'name' => 'reason', 'label' => $label, 'placeholder' => $placeholder, 'hint' => $hint,
        'maxlength' => LESSON_REASON_MAX, 'required' => true, 'value' => is_string($form['reason'] ?? null) ? $form['reason'] : '',
        'error' => $errors['reason'] ?? '']);
};
$formError = static function () use ($errors): void {
    if (isset($errors['form'])) {
        ui_alert(['kind' => 'error', 'title' => $errors['form'], 'text' => $errors['form_text'] ?? '']);
    }
};
$where = bs2_class_label($lesson['class_ref']) . ', ' . $lesson['period'] . ', ' . (new DateTimeImmutable($lesson['school_day']))->format('j F');

if ($correct !== null) {
    // "Correct this mark?" without a request (notes 159:45210).
    $r = $byStudent[$correct];
    $name = principal_person_name($r['first_name'], $r['last_name']);
    $savedLabel = principal_mark_label($r['mark']);
    ui_dialog_start(['id' => 'correct-dialog', 'title' => 'Correct this mark?', 'return' => $here, 'text' => $name . ' · ' . $where]);
    $formError();
    echo '<form method="post" action="' . bs2_e($here) . '" class="p03l-dialog">';
    ui_csrf_input('csrf', principal_csrf_token('correct-mark'));
    echo '<input type="hidden" name="action" value="correct-mark"><input type="hidden" name="student" value="' . (int) $correct . '">'
        . '<input type="hidden" name="revision" value="' . (int) $lesson['revision'] . '">';
    echo '<dl class="p03l-kv"><div><dt>Saved mark</dt><dd>' . bs2_e($savedLabel) . '</dd></div></dl>';
    $markRadios(is_string($form['mark'] ?? null) ? $form['mark'] : null, isset($errors['mark']));
    $reasonField('Your reason', 'Why is the mark wrong?', 'Kept in the history.');
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => $here, 'label' => 'Keep ' . $savedLabel, 'variant' => 'secondary']);
    ui_button(['label' => 'Correct mark']);
    echo '</div></form>';
    ui_dialog_end();
}

if ($request !== null && !$keep) {
    // "Correct this mark?" with the teacher's request (notes 159:45116).
    $name = principal_person_name($request['student_first'], $request['student_last']);
    $savedLabel = principal_mark_label($request['previous_mark']);
    $askedAt = !empty($request['requested_at']) ? ', ' . $localTime($request['requested_at'], 'g:i A') : '';
    ui_dialog_start(['id' => 'request-dialog', 'title' => 'Correct this mark?', 'return' => $here, 'text' => $name . ' · ' . $where]);
    $formError();
    echo '<form method="post" action="' . bs2_e($here) . '" class="p03l-dialog">';
    ui_csrf_input('csrf', principal_csrf_token('decide-request'));
    echo '<input type="hidden" name="action" value="decide-request"><input type="hidden" name="request" value="' . (int) $request['correction_id'] . '">';
    echo '<dl class="p03l-kv"><div><dt>Saved mark</dt><dd>' . bs2_e($savedLabel) . '</dd></div>'
        . '<div><dt>Asked by</dt><dd>' . bs2_e(principal_person_name($request['by_first'], $request['by_last']) . $askedAt) . '</dd></div></dl>';
    echo '<p class="p03l-quote">“' . bs2_e($request['reason']) . '”</p>';
    $markRadios(is_string($form['mark'] ?? null) ? $form['mark'] : $request['requested_mark'], isset($errors['mark']));
    $reasonField('Your reason', '', 'Kept in the history.');
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => principal_url('lesson', ['session' => $sessionId, 'request' => $request['correction_id'], 'keep' => 1]) . '#keep-dialog',
        'label' => 'Keep ' . $savedLabel, 'variant' => 'secondary']);
    ui_button(['label' => 'Correct mark', 'name' => 'decision', 'value' => 'apply']);
    echo '</div></form>';
    ui_dialog_end();
}

if ($keep) {
    // "Keep the saved mark?" (notes 159:45152): declines the request; the teacher reads the reason.
    $name = principal_person_name($request['student_first'], $request['student_last']);
    $savedLabel = principal_mark_label($request['previous_mark']);
    $back = principal_url('lesson', ['session' => $sessionId, 'request' => $request['correction_id']]) . '#request-dialog';
    ui_dialog_start(['id' => 'keep-dialog', 'title' => 'Keep the saved mark?', 'return' => $here, 'text' => $name . ' · ' . $savedLabel]);
    $formError();
    echo '<form method="post" action="' . bs2_e($here) . '" class="p03l-dialog">';
    ui_csrf_input('csrf', principal_csrf_token('decide-request'));
    echo '<input type="hidden" name="action" value="decide-request"><input type="hidden" name="request" value="' . (int) $request['correction_id'] . '">'
        . '<input type="hidden" name="decision" value="decline">';
    $reasonField('Reason', principal_person_name($request['by_first'], $request['by_last']) . ' sees this text.', '');
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => $back, 'label' => 'Back', 'variant' => 'secondary']);
    ui_button(['label' => 'Keep ' . $savedLabel]);
    echo '</div></form>';
    ui_dialog_end();
}

if ($askLate) {
    $until = (new DateTimeImmutable($lessonToday))->modify('+' . ATTENDANCE_LATE_DAYS . ' days')->format('Y-m-d');
    ui_dialog_start(['id' => 'late-dialog', 'title' => 'Allow late finalization?', 'return' => $here,
        'text' => $teacherName . ' can complete the marks of ' . principal_day_label($lesson['school_day'], 'long') . ' and make them final until '
            . principal_day_label($until, 'long') . '. Your name, the time and the reason are recorded. No message is sent.']);
    $formError();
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
