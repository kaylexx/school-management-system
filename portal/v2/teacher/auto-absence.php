<?php
declare(strict_types=1);

/*
 * T-03 Auto-absence (frame 159:42062; V2-15, DR-07, portal/lib/communications.php). Ten minutes after a lesson
 * starts, the students still without a mark are suggested here. Nothing is written until the teacher confirms;
 * confirming writes Absent into the saved draft only (Make final stays in Take attendance). Nothing goes to
 * families from here: after the final save the teacher chooses "Tell families" in Take attendance (owner rule for
 * V2-15: no message is sent automatically because of an attendance event).
 */

require_once dirname(__DIR__, 3) . '/portal/lib/teacher_attendance.php';
require_once dirname(__DIR__, 3) . '/portal/lib/communications.php';

teacher_precheck();
$context = teacher_context(require_role(ROLE_TEACHER));
$db = $context['db'];
$self = teacher_url('auto-absence');
$confirm = auth_positive_id($_GET['confirm'] ?? null);
$formError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $session = auth_positive_id($_POST['session'] ?? null);
    $confirm = $session;
    $students = array_map('intval', array_filter((array) ($_POST['students'] ?? []), 'is_string'));
    if (($_POST['action'] ?? null) !== 'auto-absence' || !teacher_csrf_valid('auto-absence', $_POST['csrf'] ?? null) || $session === null) {
        http_response_code(400);
        $formError = 'This form has expired. Nothing was written. Check the list and confirm again.';
    } else {
        try {
            comm_absence_suggestion_confirm($db, $context, $session, (int) ($_POST['expected'] ?? -1), $students);
            $n = count($students);
            teacher_redirect($self, $n . ($n === 1 ? ' student marked absent' : ' students marked absent'),
                'Saved as a draft. Make the lesson final in Take attendance. Families are not told unless you choose Tell families after the final save.');
        } catch (SchoolStateConflict $e) {
            http_response_code(409);
            $formError = match ($e->getMessage()) {
                'changed' => 'Marks were saved for this lesson meanwhile. Nothing was written. Check the list again.',
                'marked' => 'A student already has a mark now. Nothing was written. Check the list again.',
                'too_early' => 'Auto-absence is possible 10 minutes after the lesson starts. Nothing was written.',
                default => 'This lesson cannot change now. Nothing was written.',
            };
        } catch (CommInputInvalid) {
            http_response_code(422);
            $formError = 'Choose at least one student.';
        } catch (SchoolScopeDenied) {
            http_response_code(403);
            $formError = 'This lesson is not one of yours. Nothing was written.';
        } catch (Throwable $e) {
            error_log('[teacher] Auto-absence not saved (' . get_class($e) . ').');
            http_response_code(503);
            $formError = 'Nothing was written. Try again in a few minutes.';
        }
    }
}

try {
    $lessons = $context['school'] !== null ? comm_absence_suggestions($db, $context) : [];
    $marked = $context['school'] !== null ? comm_absence_suggested_today($db, $context) : [];
} catch (Throwable $e) {
    error_log('[teacher] Auto-absence unavailable (' . get_class($e) . ').');
    http_response_code(503);
    teacher_page_start($context, 'Auto-absence', 'auto-absence');
    shell_state(['kind' => 'error', 'title' => 'Auto-absence not available', 'text' => 'Nothing was changed. Try again in a few minutes.', 'action' => ['href' => $self, 'label' => 'Try again']]);
    teacher_page_end();
    exit;
}
$zone = $context['timezone'];
$waiting = array_filter($lessons, static fn(array $l): bool => $l['missing'] !== []);
$noPhone = teacher_no_sms($db, array_merge([], ...array_map(static fn(array $l): array => array_keys($l['missing']), array_values($waiting))));
$day = (new DateTimeImmutable($context['today']))->format('l, j F Y');

/** A Record item (82:414) with an attendance Status chip (112:1781): Unmarked is the draft state with a minus-circle (D-030). */
$row = static function (string $title, string $detail, ?string $mark): void {
    echo '<li class="ui-list__row"><div class="ui-list__link"><span class="ui-list__text"><strong>' . bs2_e($title) . '</strong><small>' . bs2_e($detail) . '</small></span>';
    if ($mark === null) {
        echo '<span class="ui-mark ui-mark--unmarked">' . bs2_icon_svg('minus-circle', null, 16) . '<span>Unmarked</span></span>';
    } else {
        ui_mark($mark);
    }
    echo '</div></li>';
};

teacher_page_start($context, 'Auto-absence', 'auto-absence', [
    'description' => $day, 'css' => ['css/bs2-teacher-auto-absence.css'],
    'alerts' => array_values(array_filter([teacher_flash(), $formError !== null && ($confirm === null || !isset($waiting[$confirm])) ? ['kind' => 'error', 'title' => 'Nothing was written', 'text' => $formError] : null])),
]);
?>
<div class="ui-grid ui-grid--main-aside-wide t03">
  <div class="ui-stack">
<?php
if ($waiting === []) {
    ui_state(['kind' => 'empty', 'title' => 'Every student has a mark', 'text' => 'Students without a mark appear here 10 minutes after a lesson starts.']);
}
foreach ($waiting as $sid => $l) {
    $n = count($l['missing']);
    ui_card_start(['title' => $n . ($n === 1 ? ' student without a mark' : ' students without a mark'), 'id' => 'lesson-' . $sid,
        'sub' => $l['period_label'] . ' started at ' . teacher_clock($l['starts_at'], $zone) . '. Auto-absence is possible since ' . $l['possible_at']->setTimezone(new DateTimeZone($zone))->format('g:i A') . '.']);
    echo '<ul class="ui-list">';
    foreach ($l['missing'] as $student => $name) {
        $row($name, bs2_class_label($l['class_ref']) . ' · ' . (isset($noPhone[$student]) ? 'No phone number' : $l['period_label']), null);
    }
    echo '</ul>';
    ui_alert(['kind' => 'info', 'title' => 'Nothing is written until you confirm', 'text' => 'Check the room first. Take attendance for students who are here.']);
    echo '<div class="ui-card__actions">';
    ui_link_button(['href' => teacher_url('auto-absence', ['confirm' => $sid]) . '#confirm-dialog', 'label' => 'Mark ' . $n . ($n === 1 ? ' student absent' : ' students absent'), 'variant' => 'primary']);
    echo '</div>';
    ui_card_end();
}

ui_card_start(['title' => 'Your lessons today', 'id' => 'today']);
if ($lessons === []) {
    ui_state(['kind' => 'empty', 'title' => 'No lessons today', 'text' => 'Your reviewed lessons for today appear here.', 'heading_level' => 3]);
} else {
?>
<div class="ui-table-wrap ui-wide-only">
  <table class="ui-table ui-table--stack">
    <caption class="bs2-visually-hidden">Your lessons today with their marks</caption>
    <thead><tr><th scope="col">Period</th><th scope="col" class="ui-num">Present</th><th scope="col" class="ui-num">Late</th><th scope="col" class="ui-num">Absent</th><th scope="col">Status</th></tr></thead>
    <tbody>
<?php $narrow = [];
foreach ($lessons as $sid => $l):
        $counts = $l['counts'] ?? null;
        $started = new DateTimeImmutable($l['starts_at'], new DateTimeZone('UTC')) <= $context['now'];
        $status = match (true) {
            $l['state'] === 'finalized' => ['kind' => 'success', 'label' => 'Recorded'],
            $l['missing'] !== [] => ['kind' => 'warning', 'label' => count($l['missing']) . ' without a mark'],
            !$started => ['kind' => 'neutral', 'label' => 'Not started', 'icon' => 'info'],
            $l['state'] === 'draft' => ['kind' => 'warning', 'label' => 'Not final'],
            default => ['kind' => 'neutral', 'label' => 'Not taken yet', 'icon' => 'info'],
        };
        $cell = static fn(string $mark): string => $counts === null ? '<span aria-label="None yet">—</span>' : (string) (int) ($counts[$mark] ?? 0);
        $narrow[] = [$l['period_label'], teacher_clock($l['starts_at'], $zone) . '–' . teacher_clock($l['ends_at'], $zone) . ' · ' . bs2_class_label($l['class_ref']), $status];
        ?>
      <tr>
        <th scope="row"><span class="ui-identity__text"><strong><?= bs2_e($l['period_label']) ?></strong><small><?= bs2_e(teacher_clock($l['starts_at'], $zone) . '–' . teacher_clock($l['ends_at'], $zone) . ' · ' . bs2_class_label($l['class_ref'])) ?></small></span></th>
        <td class="ui-num" data-label="Present"><?= $cell('present') ?></td>
        <td class="ui-num" data-label="Late"><?= $cell('late') ?></td>
        <td class="ui-num" data-label="Absent"><?= $cell('absent') ?></td>
        <td data-label="Status"><?php ui_status($status); ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php
    // Phones show the lessons as Record items (Figma 159:42438), not a stacked table.
    echo '<ul class="ui-list t03-lessons ui-narrow-block" aria-label="Your lessons today">';
    foreach ($narrow as [$title, $detail, $status]) {
        echo '<li class="ui-list__row"><div class="ui-list__link"><span class="ui-list__text"><strong>' . bs2_e($title) . '</strong><small>' . bs2_e($detail) . '</small></span>';
        ui_status($status);
        echo '</div></li>';
    }
    echo '</ul>';
}
ui_card_end();
?>
  </div>
  <div class="ui-stack">
<?php
ui_card_start(['title' => 'How it works', 'id' => 'how']);
ui_facts(['Possible after' => '10 minutes', 'Applies to' => 'Students without a mark', 'Families' => 'Only when you tell them']);
echo '<p class="ui-card__foot">After the final save, Take attendance offers Tell families. A text goes 30 minutes later, and only if the mark is still Absent.'
    . (notify_is_simulated() ? ' In the test environment, messages are simulated.' : '') . '</p>';
ui_card_end();

ui_card_start(['title' => 'Marked automatically today', 'id' => 'marked']);
if ($marked === []) {
    echo '<p class="ui-text-muted">Nobody yet.</p>';
} else {
    echo '<ul class="ui-list">';
    foreach ($marked as $m) {
        $row($m['name'], bs2_class_label($m['class_ref']) . ' · ' . teacher_clock($m['confirmed_at'], $zone), in_array($m['mark_now'], ['present', 'late', 'absent'], true) ? $m['mark_now'] : null);
    }
    echo '</ul>';
}
echo '<p class="ui-card__foot">Before the final save, change the mark in Take attendance. After it, ask for a correction.</p>';
ui_card_end();
?>
  </div>
</div>
<?php
if ($confirm !== null && isset($waiting[$confirm])) {
    $l = $waiting[$confirm];
    $n = count($l['missing']);
    ui_dialog_start(['id' => 'confirm-dialog', 'title' => 'Mark ' . $n . ($n === 1 ? ' student absent?' : ' students absent?'), 'return' => $self]);
    if ($formError !== null) {
        ui_alert(['kind' => 'error', 'title' => 'Nothing was written', 'text' => $formError]);
    }
    echo '<ul class="ui-dialog__names">';
    foreach ($l['missing'] as $name) {
        echo '<li>' . bs2_e($name) . '</li>';
    }
    echo '</ul>';
    echo '<p class="ui-dialog__text">' . bs2_e(bs2_class_label($l['class_ref']) . ' · ' . $l['period_label'] . '. This saves a draft; Make final stays in Take attendance. Families are not told unless you choose Tell families after the final save.') . '</p>';
?>
  <form method="post" action="<?= bs2_e($self) ?>">
    <?php ui_csrf_input('csrf', teacher_csrf_token('auto-absence')); ?>
    <input type="hidden" name="action" value="auto-absence">
    <input type="hidden" name="session" value="<?= (int) $confirm ?>">
    <input type="hidden" name="expected" value="<?= (int) ($l['revision'] ?? 0) ?>">
<?php foreach (array_keys($l['missing']) as $student): ?>
    <input type="hidden" name="students[]" value="<?= (int) $student ?>">
<?php endforeach; ?>
    <div class="ui-dialog__actions">
      <a class="ui-btn ui-btn--secondary" href="<?= bs2_e($self) ?>">Cancel</a>
      <?php ui_button(['label' => 'Mark absent', 'variant' => 'primary']); ?>
    </div>
  </form>
<?php
    ui_dialog_end();
}
teacher_page_end();
