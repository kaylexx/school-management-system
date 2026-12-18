<?php
declare(strict_types=1);

/*
 * T-04 Enter grades (frame 120:18158 at 1440; V2-13, owner decision 2026-12-18). One assignment of a class
 * and subject this teacher teaches now (portal/lib/grade_work.php): pickers for class, subject and
 * assignment, a score per student "N of <max>", the result (percentage and the letter of the approved
 * scale, or the percentage alone), and one save for the class as a new draft revision. Tab Results
 * (?tab=results) shows the summary and the history.
 * Authorized design extension (owner decision 2026-12-18; V2-13 handoff): "Send for review" in the save
 * bar with its confirmation (?send=1, #send-dialog). After sending, the scores are read only; the
 * principal returns, approves and publishes them. Families see nothing before publication.
 * Without script the page is a plain form; bs2-grades.js adds search, live results and the change count.
 */

require_once dirname(__DIR__, 3) . '/portal/lib/teacher_attendance.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_directory.php';
require_once dirname(__DIR__, 3) . '/portal/lib/grade_work.php';

teacher_precheck();
$context = teacher_context(require_role(ROLE_TEACHER));
$db = $context['db'];
$tab = ($_GET['tab'] ?? null) === 'results' ? 'results' : 'scores';

$unavailable = static function (int $code, array $state) use ($context): never {
    http_response_code($code);
    teacher_page_start($context, 'Enter grades', 'grades');
    shell_state($state);
    teacher_page_end();
    exit;
};
try {
    $list = grade_teacher_works($db, $context);
} catch (Throwable $error) {
    error_log('[teacher] Grades unavailable (' . get_class($error) . ').');
    $unavailable(503, ['kind' => 'error', 'title' => 'Grades not available', 'text' => 'Try again in a few minutes.', 'action' => ['href' => teacher_url('grades'), 'label' => 'Try again']]);
}
if ($list['classes'] === []) {
    $unavailable(200, ['kind' => 'unavailable', 'title' => 'No classes to grade yet', 'text' => 'Grades start when the principal assigns you a subject in a class for this school year.']);
}

// The choice: an assignment, or the class and subject to pick one from.
$workId = auth_positive_id($_POST['work'] ?? $_GET['work'] ?? null);
$class = auth_positive_id($_GET['class'] ?? null);
$subject = auth_positive_id($_GET['subject'] ?? null);
$byId = [];
foreach ($list['works'] as $w) {
    $byId[(int) $w['work_id']] = $w;
}
if ($workId !== null && !isset($byId[$workId])) {
    $unavailable(404, ['kind' => 'not_found', 'title' => 'Assignment not found', 'text' => 'It is not one of the classes you teach now.',
        'action' => ['href' => teacher_url('grades'), 'label' => 'Open your grades']]);
}
if ($workId !== null && isset($byId[$workId]) && $_SERVER['REQUEST_METHOD'] !== 'POST'
    && (($class !== null && (int) $byId[$workId]['class_id'] !== $class) || ($subject !== null && (int) $byId[$workId]['subject_id'] !== $subject))) {
    $workId = null; // the class or subject changed in the pickers
}
if ($workId !== null && isset($byId[$workId])) {
    $class = (int) $byId[$workId]['class_id'];
    $subject = (int) $byId[$workId]['subject_id'];
}
$classes = [];
foreach ($list['classes'] as $p) {
    $classes[(int) $p['class_id']] = 'Class ' . $p['class_name'];
}
if ($class === null || !isset($classes[$class])) {
    $class = (int) ($workId === null && $list['works'] !== [] ? $list['works'][0]['class_id'] : array_key_first($classes));
}
$subjects = [];
foreach ($list['classes'] as $p) {
    if ((int) $p['class_id'] === $class) {
        $subjects[(int) $p['subject_id']] = $p['subject_name'];
    }
}
if ($subject === null || !isset($subjects[$subject])) {
    $subject = (int) array_key_first($subjects);
}
$works = array_values(array_filter($list['works'], static fn(array $w): bool => (int) $w['class_id'] === $class && (int) $w['subject_id'] === $subject));
if ($workId === null || !isset($byId[$workId])) {
    // A draft with scores to enter first, then the newest.
    $open = array_values(array_filter($works, static fn(array $w): bool => $w['review_state'] === 'draft'));
    $workId = $open !== [] ? (int) $open[0]['work_id'] : ($works !== [] ? (int) $works[0]['work_id'] : null);
}

$here = static fn(array $q = []): string => teacher_url('grades', ['work' => $workId] + $q);
$rowErrors = [];
$formError = null;
$formErrorTitle = 'Nothing was saved';
$posted = null;
$sendAsk = isset($_GET['send']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;
    if (!in_array($action, ['save-grades', 'submit-grades'], true) || !teacher_csrf_valid($action, $_POST['csrf'] ?? null) || $workId === null) {
        http_response_code(400);
        $formError = 'This form has expired. Repeat the change.';
    } elseif ($action === 'save-grades') {
        $posted = array_map(static fn($v): string => is_string($v) ? mb_substr(trim($v), 0, 12) : '', is_array($_POST['score'] ?? null) ? $_POST['score'] : []);
        try {
            $current = grade_teacher_work($db, $context, $workId);
            foreach ($posted as $sid => $value) {
                try {
                    grade_points_input([['student_id' => (int) $sid]], (string) $current['work']['max_points'], [(int) $sid => $value]);
                } catch (GradeInputInvalid $error) {
                    $rowErrors[(int) $sid] = $error->getMessage();
                }
            }
            if ($rowErrors !== []) {
                http_response_code(422);
                $formError = count($rowErrors) === 1 ? '1 score needs a correction.' : count($rowErrors) . ' scores need a correction.';
            } else {
                $saved = grade_save_scores($db, $context, $workId, (int) ($_POST['revision'] ?? -1), $posted);
                teacher_redirect($here(), 'Grades saved', ($saved['changed'] === 1 ? '1 score changed' : $saved['changed'] . ' scores changed')
                    . ($saved['missing'] > 0 ? ' · ' . $saved['missing'] . ' not graded yet.' : '. Every student has a score; you can send them for review.'));
            }
        } catch (GradeInputInvalid $error) {
            http_response_code(422);
            $formError = $error->getMessage();
        } catch (SchoolStateConflict $error) {
            http_response_code(409);
            $formErrorTitle = 'Not saved';
            $formError = match ($error->getMessage()) {
                'changed' => 'These grades were saved by someone else while you worked. The saved scores are shown now; your entries are kept as unsaved changes. Check them and save again.',
                'approved' => 'These grades are approved. A score changes only through a correction by the principal.',
                default => 'These grades were sent for review, so they cannot change now.',
            };
        } catch (SchoolScopeDenied) {
            http_response_code(403);
            $formError = 'You no longer teach this class. Nothing was saved.';
        } catch (Throwable $error) {
            error_log('[teacher] Grades not saved (' . get_class($error) . ').');
            http_response_code(503);
            $formError = 'Nothing was saved. Your entries are still on the page; try again in a few minutes.';
        }
    } else {
        $sendAsk = true;
        try {
            grade_submit($db, $context, $workId, (int) ($_POST['revision'] ?? -1));
            teacher_redirect($here(), 'Sent for review', 'The principal reviews the scores. You can no longer change them unless they are returned to you.');
        } catch (GradeInputInvalid $error) {
            http_response_code(422);
            $formError = $error->getMessage();
        } catch (SchoolStateConflict $error) {
            http_response_code(409);
            $formError = $error->getMessage() === 'changed' ? 'The scores changed since you opened the page. Look at the latest scores and send them again.'
                : 'These grades were already sent for review.';
        } catch (SchoolScopeDenied) {
            http_response_code(403);
            $formError = 'You no longer teach this class. Nothing was sent.';
        } catch (Throwable $error) {
            error_log('[teacher] Grades not sent (' . get_class($error) . ').');
            http_response_code(503);
            $formError = 'Nothing was sent. Try again in a few minutes.';
        }
        $formErrorTitle = 'Not sent for review';
    }
}

$detail = null;
if ($workId !== null) {
    try {
        $detail = grade_teacher_work($db, $context, $workId);
    } catch (SchoolScopeDenied) {
        $unavailable(404, ['kind' => 'not_found', 'title' => 'Assignment not found', 'text' => 'It is not one of the classes you teach now.',
            'action' => ['href' => teacher_url('grades'), 'label' => 'Open your grades']]);
    } catch (Throwable $error) {
        error_log('[teacher] Grades unavailable (' . get_class($error) . ').');
        $unavailable(503, ['kind' => 'error', 'title' => 'Grades not available', 'text' => 'Try again in a few minutes.', 'action' => ['href' => $here(), 'label' => 'Try again']]);
    }
}

$work = $detail['work'] ?? null;
$stage = $work !== null ? grade_stage($work) : null;
$editable = $stage === 'draft';
$returned = $work !== null && $editable ? grade_return_reason($detail) : null;
$max = $work !== null ? (string) $work['max_points'] : '0';
$maxLabel = grade_points_label($max);

// Rows as shown: posted entries win where they differ from the saved score.
$rows = [];
$dirty = 0;
foreach ($detail['rows'] ?? [] as $r) {
    $sid = (int) $r['student_id'];
    $saved = grade_points_label($r['points']);
    $value = $posted !== null && array_key_exists($sid, $posted) ? $posted[$sid] : $saved;
    $changed = $value !== $saved && !($value !== '' && $saved !== '' && (float) $value === (float) $saved && !isset($rowErrors[$sid]));
    $percent = $r['percent'];
    if ($changed && !isset($rowErrors[$sid])) {
        $percent = $value === '' ? null : grade_percent($value, $max);
    }
    $dirty += $changed ? 1 : 0;
    $rows[] = $r + ['value' => $value, 'changed' => $changed, 'error' => $rowErrors[$sid] ?? null, 'shown_percent' => $percent,
        'shown_letter' => grade_letter($percent, $detail['bands'])];
}
$scoreSaved = $detail['scored'] ?? 0;
$missing = $detail['missing'] ?? 0;
$canSend = $editable && $detail['revision'] > 0 && $missing === 0 && $rows !== [] && $dirty === 0 && $rowErrors === [];

$alerts = array_values(array_filter([teacher_flash()]));
if ($work !== null && $formError === null) {
    $when = static fn(?string $utc): string => $utc === null ? '' : (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(timetable_zone())->format('j F');
    if ($returned !== null) {
        $alerts[] = ['kind' => 'warning', 'title' => 'Returned by the principal', 'text' => ($returned !== '' ? $returned . ' ' : '') . 'Change the scores and send them for review again.'];
    } elseif ($stage === 'submitted') {
        $alerts[] = ['kind' => 'info', 'title' => 'Sent for review on ' . $when($work['submitted_at']), 'text' => 'The principal reviews the scores. You cannot change them unless they are returned to you.'];
    } elseif ($stage === 'approved' || $stage === 'withdrawn') {
        $alerts[] = ['kind' => 'success', 'title' => 'Approved on ' . $when($work['approved_at']), 'text' => 'The scores are final and not visible to families yet. If a score is wrong, ask the principal for a correction.'];
    } elseif ($stage === 'published') {
        $alerts[] = ['kind' => 'success', 'title' => 'Published to families on ' . $when($work['published_at']), 'text' => 'The scores are final. If a score is wrong, ask the principal for a correction.'];
    }
}

teacher_page_start($context, 'Enter grades', 'grades', [
    'description' => $work === null ? 'Your classes at ' . $context['school_name']
        : $work['title'] . ' · due ' . grade_day_label($work['due_day'], true) . ' · out of ' . $maxLabel . ' points',
    'alerts' => $alerts,
]);

if ($work !== null) {
    ui_tabs(['label' => 'Grades', 'items' => [
        ['label' => 'Enter scores', 'href' => $here(), 'current' => $tab === 'scores'],
        ['label' => 'Results', 'href' => $here(['tab' => 'results']), 'current' => $tab === 'results'],
    ]]);
}
?>
<form class="ui-filters ui-filters--card" data-bs2-autosubmit method="get" action="<?= bs2_e(teacher_url('grades')) ?>">
  <div class="ui-filters__fields">
<?php
ui_select(['id' => 'class', 'label' => 'Class', 'options' => $classes, 'selected' => $class]);
ui_select(['id' => 'subject', 'label' => 'Subject', 'options' => $subjects, 'selected' => $subject]);
if ($works !== []) {
    $options = [];
    foreach ($works as $w) {
        $options[(int) $w['work_id']] = $w['title'];
    }
    ui_select(['id' => 'work', 'label' => 'Assignment', 'options' => $options, 'selected' => $workId]);
} else {
    ui_select(['id' => 'work', 'label' => 'Assignment', 'options' => ['' => 'No assignments yet'], 'disabled' => true]);
}
?>
  </div>
<?php if ($tab === 'results'): ?>
  <input type="hidden" name="tab" value="results">
<?php endif; ?>
<?php ui_button(['label' => 'Show', 'variant' => 'secondary']); ?>
</form>
<?php
if ($work === null) {
    ui_state(['kind' => 'empty', 'title' => 'No assignments for ' . $classes[$class] . ' yet', 'text' => 'Create an assignment first, then enter the scores here.',
        'action' => ['href' => teacher_url('assignments', ['new' => 1]) . '#work-dialog', 'label' => 'Create assignment']]);
    teacher_page_end();
    exit;
}
if ($rows === []) {
    echo '<div class="ui-card">';
    ui_state(['kind' => 'unavailable', 'heading_level' => 2, 'title' => 'No students in ' . $classes[$class] . ' on the due day',
        'text' => 'Scores are entered for the students with a verified class place on ' . grade_day_label(min($work['due_day'], grade_today()), true) . '. The school office adds students to the class.']);
    echo '</div>';
    teacher_page_end();
    exit;
}

if ($tab === 'results') {
    $scored = array_values(array_filter($detail['rows'], static fn(array $r): bool => $r['percent'] !== null));
    $percents = array_column($scored, 'percent');
    ui_card_start(['title' => 'Results', 'id' => 'results', 'sub' => $stage === 'published' ? 'Published to families' : 'Not visible to families']);
    ui_facts([
        'Average' => $detail['average'] !== null ? grade_percent_label($detail['average']) : 'No scores yet',
        'Graded' => $detail['scored'] . ' of ' . count($detail['rows']),
        'Highest' => $percents !== [] ? grade_percent_label(max($percents)) : null,
        'Lowest' => $percents !== [] ? grade_percent_label(min($percents)) : null,
        'Grading scale' => $detail['bands'] === null ? 'No approved scale: percentages only' : ($work['scale_bands'] !== null ? 'Fixed at approval' : 'The approved scale in force today'),
    ], 'ui-facts--row');
    if ($detail['bands'] !== null && $scored !== []) {
        $bands = $detail['bands'];
        arsort($bands);
        $counts = array_fill_keys(array_map('strval', array_keys($bands)), 0);
        foreach ($scored as $r) {
            if ($r['letter'] !== null) {
                ++$counts[$r['letter']];
            }
        }
?>
<div class="ui-table-wrap">
  <table class="ui-table">
    <caption class="bs2-visually-hidden">Students by letter grade</caption>
    <thead><tr><th scope="col">Letter</th><th scope="col">From</th><th scope="col" class="ui-num">Students</th></tr></thead>
    <tbody>
<?php foreach ($bands as $label => $from): ?>
      <tr><th scope="row"><?= bs2_e((string) $label) ?></th><td><?= bs2_e(grade_percent_label((float) $from)) ?></td><td class="ui-num"><?= (int) $counts[(string) $label] ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php
    }
    ui_card_end();
    ui_card_start(['title' => 'History', 'id' => 'history']);
    echo '<ul class="ui-list">';
    foreach ($detail['history'] as $e) {
        ui_list_row(['title' => grade_event_label($e), 'detail' => principal_person_name($e['first_name'], $e['last_name']) . ' · '
            . (new DateTimeImmutable($e['occurred_at'], new DateTimeZone('UTC')))->setTimezone(timetable_zone())->format('j F, g:i A')]);
    }
    echo '</ul>';
    ui_card_end();
    teacher_page_end();
    exit;
}

$notGraded = count(array_filter($rows, static fn(array $r): bool => $r['points'] === null));
?>
<?php if ($formError !== null && !$sendAsk): ?>
<?php ui_alert(['kind' => 'error', 'title' => $formErrorTitle, 'text' => $formError]); ?>
<?php endif; ?>
<form method="post" action="<?= bs2_e($here()) ?>" class="ui-stack" novalidate<?= $editable ? ' data-bs2-grades' : '' ?>
  data-max="<?= bs2_e($max) ?>" data-bands="<?= bs2_e(json_encode($detail['bands'] ?? new stdClass(), JSON_THROW_ON_ERROR)) ?>">
<?php if ($editable): ?>
<?php ui_csrf_input('csrf', teacher_csrf_token('save-grades')); ?>
  <input type="hidden" name="action" value="save-grades"><input type="hidden" name="work" value="<?= (int) $workId ?>">
  <input type="hidden" name="revision" value="<?= (int) $detail['revision'] ?>">
<?php endif; ?>
  <div class="ui-roster-tools">
    <div class="ui-field ui-roster-tools__search" data-bs2-js hidden>
      <label class="ui-field__label" for="grade-search">Search students</label>
      <div class="ui-search"><?= bs2_icon_svg('search', null, 18) ?><input class="ui-field__control" id="grade-search" type="search" placeholder="Search by name" autocomplete="off" aria-controls="grade-rows"></div>
    </div>
  </div>
  <p class="ui-roster-note" data-grade-counts><?= bs2_e($scoreSaved . ' saved · ' . $notGraded . ' not graded yet' . ($rowErrors !== [] ? ' · ' . count($rowErrors) . ' to correct' : '')) ?></p>
  <div class="ui-table-wrap">
    <table class="ui-table ui-table--stack ui-grades" id="grade-rows">
      <caption class="bs2-visually-hidden"><?= bs2_e('Scores for ' . $work['title'] . ', ' . $classes[$class] . ', out of ' . $maxLabel . ' points') ?></caption>
      <thead><tr><th scope="col">Student</th><th scope="col">Score</th><th scope="col">Result</th><th scope="col">Status</th></tr></thead>
      <tbody>
<?php foreach ($rows as $r):
    $sid = (int) $r['student_id'];
    $name = principal_person_name($r['first_name'], $r['last_name']);
    $status = $r['error'] !== null ? 'Not saved' : ($r['changed'] ? 'Unsaved change' : ($r['points'] === null ? 'Not graded yet' : 'Saved'));
?>
        <tr class="<?= $r['error'] !== null ? 'ui-grades__row--error' : ($r['changed'] ? 'ui-grades__row--dirty' : '') ?>" data-grade-row data-name="<?= bs2_e(mb_strtolower($name, 'UTF-8')) ?>" data-saved="<?= bs2_e(grade_points_label($r['points'])) ?>">
          <th scope="row"><?php ui_identity(['name' => $name]); ?></th>
          <td data-label="Score">
<?php if ($editable): ?>
            <span class="ui-score"><input class="ui-field__control ui-score__input" id="score-<?= $sid ?>" name="score[<?= $sid ?>]" type="text" inputmode="decimal" maxlength="7" autocomplete="off"
              value="<?= bs2_e($r['value']) ?>" placeholder="–" aria-label="<?= bs2_e('Score of ' . $name . ', out of ' . $maxLabel) ?>"<?= $r['error'] !== null ? ' aria-invalid="true" aria-describedby="score-' . $sid . '-error"' : '' ?>><span class="ui-score__max" aria-hidden="true">of <?= bs2_e($maxLabel) ?></span></span>
<?php if ($r['error'] !== null): ?>
            <p class="ui-field__error" id="score-<?= $sid ?>-error"><?= bs2_icon_svg('alert-triangle', null, 16) ?><span><?= bs2_e($r['error']) ?></span></p>
<?php endif; ?>
<?php else: ?>
            <?= $r['points'] === null ? '<span class="ui-text-muted">Not graded</span>' : bs2_e(grade_points_label($r['points']) . ' of ' . $maxLabel) ?>
<?php endif; ?>
          </td>
          <td data-label="Result" data-result><?= $r['shown_percent'] === null
              ? '<span class="ui-grades__none">' . bs2_icon_svg('clock', null, 16) . 'Not graded yet</span>'
              : '<strong>' . bs2_e(grade_percent_label($r['shown_percent'])) . '</strong>' . ($r['shown_letter'] !== null ? ' ' . bs2_e($r['shown_letter']) : '') ?></td>
          <td data-label="Status" data-status><?= bs2_e($editable ? $status : ($r['points'] === null ? 'Not graded' : ($stage === 'published' ? 'Published' : ($stage === 'submitted' ? 'In review' : 'Final')))) ?></td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="ui-roster__empty" data-no-results hidden>No students match your search.</p>
<?php if ($editable): ?>
  <div class="ui-savebar ui-savebar--sticky" data-savebar>
    <p role="status"><strong data-dirty-count><?= bs2_e(($dirty === 0 ? 'No unsaved changes' : $dirty . ($dirty === 1 ? ' unsaved change' : ' unsaved changes')) . ($rowErrors !== [] ? ' · ' . count($rowErrors) . (count($rowErrors) === 1 ? ' score to correct' : ' scores to correct') : '')) ?></strong><small><?= bs2_e($work['title']) ?></small></p>
    <div class="ui-savebar__actions">
<?php if ($canSend): ?>
      <a class="ui-btn ui-btn--secondary" href="<?= bs2_e($here(['send' => 1])) ?>#send-dialog" data-send-link>Send for review</a>
<?php endif; ?>
      <button class="ui-btn ui-btn--primary" type="submit"><span class="ui-btn__label">Save grades</span></button>
    </div>
  </div>
<?php endif; ?>
</form>
<?php
if ($editable && $sendAsk) {
    ui_dialog_start(['id' => 'send-dialog', 'title' => 'Send ' . $work['title'] . ' for review?', 'return' => $here(),
        'text' => 'The principal reviews the scores of all ' . count($rows) . ' students and approves or returns them. You cannot change the scores while they are in review. Families see nothing until the principal publishes them.']);
    if ($formError !== null) {
        ui_alert(['kind' => 'error', 'title' => $formErrorTitle, 'text' => $formError]);
    } elseif (!$canSend) {
        ui_alert(['kind' => 'warning', 'title' => 'Not ready to send', 'text' => $missing > 0
            ? ($missing === 1 ? '1 student has no saved score yet.' : $missing . ' students have no saved score yet.') . ' Every student needs a score (0 counts).'
            : 'Save the scores first.']);
    }
    echo '<form method="post" action="' . bs2_e($here()) . '" class="ui-stack">';
    ui_csrf_input('csrf', teacher_csrf_token('submit-grades'));
    echo '<input type="hidden" name="action" value="submit-grades"><input type="hidden" name="work" value="' . (int) $workId . '"><input type="hidden" name="revision" value="' . (int) $detail['revision'] . '">';
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => $here(), 'label' => 'Keep editing', 'variant' => 'secondary']);
    if ($canSend) {
        ui_button(['label' => 'Send for review']);
    }
    echo '</div></form>';
    ui_dialog_end();
}
teacher_page_end($editable ? ['bs2-grades.js'] : []);
