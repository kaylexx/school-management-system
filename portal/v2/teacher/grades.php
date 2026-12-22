<?php
declare(strict_types=1);

/*
 * T-04 Enter grades (frames 120:18158 at 1440 and 120:20185 at 390) and Results (120:20514, 120:21488);
 * V2-13, owner decision 2026-12-18; notes 120:22023. One assignment of a class and subject this teacher
 * teaches now (portal/lib/grade_work.php): pickers for class, subject and assignment, a score per student
 * "N of <max>", the result (percentage and the letter of the approved scale, or the percentage alone, G-1),
 * and one save for the class as a new draft revision; families get no message. Tab Results (?tab=results)
 * shows the average, the groups of the scale, the scores from highest to lowest, who has no score and how
 * the figures are counted (proposed layout of the frame; the data exists).
 * Authorized design extension (owner decision 2026-12-18; V2-13 handoff): "Send for review" in the save
 * bar with its confirmation (?send=1, #send-dialog). After sending, the scores are read only; the
 * principal returns, approves and publishes them. Families see nothing before publication.
 * Without script the page is a plain form; bs2-grades.js adds search, live results and counts, the
 * loading state while a picker changes, and "Leave without saving?" before unsaved scores are lost.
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
$failed = static fn(string $retry): array => ['kind' => 'error', 'title' => 'Scores not available', 'text' => 'Nothing has been changed. Try again in a few minutes.',
    'action' => ['href' => $retry, 'label' => 'Try again']];
$locked = ['kind' => 'denied', 'title' => 'You cannot open this class', 'text' => 'You can grade only your own classes.',
    'action' => ['href' => teacher_url('overview'), 'label' => 'Go to overview']];
try {
    $list = grade_teacher_works($db, $context);
} catch (Throwable $error) {
    error_log('[teacher] Grades unavailable (' . get_class($error) . ').');
    $unavailable(503, $failed(teacher_url('grades')));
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
    $unavailable(404, $locked);
}
if ($workId === null && $class === null && $subject === null && $list['works'] !== []) {
    // Nothing chosen yet: the newest due work that still has scores to enter, then an open draft, then the newest.
    $today = grade_today();
    $pick = null;
    foreach ([
        static fn(array $w): bool => $w['review_state'] === 'draft' && (int) $w['missing'] > 0 && (int) $w['scored'] > 0 && $w['due_day'] <= $today,
        static fn(array $w): bool => $w['review_state'] === 'draft' && $w['due_day'] <= $today,
        static fn(array $w): bool => true,
    ] as $rule) {
        foreach ($list['works'] as $w) {
            if ($rule($w)) {
                $pick = $w;
                break 2;
            }
        }
    }
    $workId = (int) $pick['work_id'];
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
    $class = (int) array_key_first($classes);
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
$formErrorTitle = 'Grades not saved';
$posted = null;
$sendAsk = isset($_GET['send']);
$keptText = 'Your scores are still on this page. Save again.';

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
                $formError = $keptText;
            } else {
                $saved = grade_save_scores($db, $context, $workId, (int) ($_POST['revision'] ?? -1), $posted);
                $at = (new DateTimeImmutable('now', timetable_zone()))->format('g:i A');
                teacher_redirect($here(), 'Grades saved', ($saved['changed'] === 1 ? '1 score' : $saved['changed'] . ' scores') . ' for ' . $current['work']['title'] . ' at ' . $at . '.');
            }
        } catch (GradeInputInvalid $error) {
            http_response_code(422);
            $formError = $error->getMessage();
        } catch (SchoolStateConflict $error) {
            http_response_code(409);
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
            $formError = $keptText;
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
        $unavailable(404, $locked);
    } catch (Throwable $error) {
        error_log('[teacher] Grades unavailable (' . get_class($error) . ').');
        $unavailable(503, $failed($here()));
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

$results = $tab === 'results' && $work !== null;
teacher_page_start($context, $results ? 'Results' : 'Enter grades', 'grades', [
    'description' => $work === null ? 'Your classes at ' . $context['school_name']
        : ($results ? $work['title'] . ' · ' . $classes[$class] . ' · ' . $subjects[$subject]
            : $work['title'] . ' · due ' . grade_day_label($work['due_day'], true) . ' · out of ' . $maxLabel . ' points'),
    'alerts' => $alerts,
]);

if ($work !== null) {
    ui_tabs(['label' => 'Grades', 'items' => [
        ['label' => 'Enter scores', 'href' => $here(), 'current' => $tab === 'scores'],
        ['label' => 'Results', 'href' => $here(['tab' => 'results']), 'current' => $tab === 'results'],
    ]]);
}
?>
<form class="ui-grade-pick" data-bs2-autosubmit data-bs2-guard method="get" action="<?= bs2_e(teacher_url('grades')) ?>">
  <div class="ui-grade-pick__fields">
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
<div data-grade-loading hidden><?php ui_state(['kind' => 'loading', 'heading_level' => 2, 'title' => 'Loading scores', 'text' => 'Fetching the scores.']); ?></div>
<div data-grade-body>
<?php
$finish = static function (): never {
    echo '</div>';
    teacher_page_end(['bs2-grades.js']);
    exit;
};
if ($work === null) {
    ui_state(['kind' => 'empty', 'heading_level' => 2, 'title' => 'No assignments in this class', 'text' => 'Create an assignment first.',
        'action' => ['href' => teacher_url('assignments', ['new' => 1]) . '#work-dialog', 'label' => 'Create assignment']]);
    $finish();
}
if ($rows === []) {
    echo '<div class="ui-card">';
    ui_state(['kind' => 'unavailable', 'heading_level' => 2, 'title' => 'No students in ' . $classes[$class] . ' on the due day',
        'text' => 'Scores are entered for the students with a verified class place on ' . grade_day_label(min($work['due_day'], grade_today()), true) . '. The school office adds students to the class.']);
    echo '</div>';
    $finish();
}

if ($results) {
    $scored = array_values(array_filter($detail['rows'], static fn(array $r): bool => $r['percent'] !== null));
    usort($scored, static fn(array $a, array $b): int => [$b['percent'], $a['last_name'], $a['first_name']] <=> [$a['percent'], $b['last_name'], $b['first_name']]);
    $pending = array_values(array_filter($detail['rows'], static fn(array $r): bool => $r['percent'] === null));
    $total = count($detail['rows']);
    $top = $scored[0] ?? null;
    $below = count(array_filter($scored, static fn(array $r): bool => $r['percent'] < 70));
    $plural = static fn(int $n, string $one, string $many): string => $n . ' ' . ($n === 1 ? $one : $many);
    $nameOf = static fn(array $r): string => principal_person_name($r['first_name'], $r['last_name']);
    $points = static fn(array $r): string => grade_points_label($r['points']) . ' / ' . $maxLabel;
?>
<div class="ui-results">
  <div class="ui-results__metrics">
<?php
    ui_metric(['label' => 'Average score', 'icon' => 'chart', 'value' => $detail['average'] !== null ? grade_percent_label($detail['average']) : 'No scores yet',
        'detail' => $plural(count($scored), 'score', 'scores') . ', out of ' . $maxLabel]);
    ui_metric(['label' => 'Highest', 'icon' => 'check-circle', 'value' => $top !== null ? grade_percent_label($top['percent']) : 'No scores yet',
        'detail' => $top !== null ? grade_points_label($top['points']) . ' of ' . $maxLabel : '']);
    ui_metric(['label' => 'Not graded yet', 'icon' => 'note', 'value' => (string) count($pending), 'detail' => 'Of ' . $plural($total, 'student', 'students')]);
    ui_metric(['label' => 'Below 70%', 'icon' => 'alert-triangle', 'value' => (string) $below, 'detail' => 'Of ' . $plural(count($scored), 'student', 'students')]);
?>
  </div>
  <div class="ui-results__cols">
    <div class="ui-results__main">
<?php
    ui_card_start(['title' => 'Scores by group', 'id' => 'groups', 'sub' => $plural(count($scored), 'student', 'students') . ' with a score']);
    if ($detail['bands'] !== null && $scored !== []) {
        $bands = $detail['bands'];
        arsort($bands);
        $labels = array_map('strval', array_keys($bands));
        $froms = array_map('floatval', array_values($bands));
        $counts = array_fill_keys($labels, 0);
        foreach ($scored as $r) {
            if ($r['letter'] !== null && isset($counts[(string) $r['letter']])) {
                ++$counts[(string) $r['letter']];
            }
        }
        $num = static fn(float $n): string => rtrim(rtrim(number_format($n, 1, '.', ''), '0'), '.');
        echo '<ul class="ui-bars">';
        foreach ($labels as $i => $label) {
            $from = $froms[$i];
            $prev = $froms[$i - 1] ?? null;
            $whole = $prev !== null && floor($prev) == $prev && floor($from) == $from;
            $range = match (true) {
                $prev === null => $num($from) . ' and over',
                $from <= 0 => 'below ' . $num($prev),
                default => $num($from) . ' to ' . $num($whole ? $prev - 1 : $prev),
            };
            $n = $counts[$label];
            $share = (int) round($n / count($scored) * 100);
            echo '<li class="ui-bars__row"><span class="ui-bars__label">' . bs2_e($label . ' · ' . $range) . '</span>'
                . '<span class="ui-bars__track" aria-hidden="true">' . ($n > 0 ? '<span class="ui-bars__fill ui-pct-' . $share . '"></span>' : '') . '</span>'
                . '<span class="ui-bars__value">' . $n . '<span class="ui-bars__unit"> ' . ($n === 1 ? 'student' : 'students') . '</span> (' . $share . '%)</span></li>';
        }
        echo '</ul>';
    } else {
        echo '<p class="ui-results__note">' . bs2_e($scored === [] ? 'Groups appear once scores are saved.' : 'The school has no approved grading scale yet, so results show percentages only.') . '</p>';
    }
    ui_card_end();

    $all = isset($_GET['all']);
    $ranked = array_merge($scored, $pending);
    $shown = $all ? $ranked : array_slice($scored, 0, 5);
    ui_card_start(['title' => 'Highest to lowest', 'id' => 'ranking']);
    if ($scored === []) {
        echo '<p class="ui-results__note">No scores saved yet.</p>';
    } else {
?>
<div class="ui-rank">
  <table class="ui-rank__table">
    <caption class="bs2-visually-hidden"><?= bs2_e('Scores for ' . $work['title'] . ' from highest to lowest' . ($all ? '' : ', top ' . count($shown))) ?></caption>
    <thead><tr><th scope="col">Student</th><th scope="col">Points</th><th scope="col">Percentage</th></tr></thead>
    <tbody>
<?php foreach ($shown as $r): ?>
      <tr><th scope="row"><?php ui_identity(['name' => $nameOf($r)]); ?></th>
        <td><?= $r['points'] === null ? '<span class="ui-text-muted">Not graded yet</span>' : bs2_e($points($r)) ?></td>
        <td><?= $r['percent'] === null ? '' : '<strong>' . bs2_e(grade_percent_label($r['percent'])) . '</strong>' ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
<ul class="ui-recordlist ui-rank__list">
<?php foreach ($shown as $r): ?>
  <li class="ui-recordlist__item"><strong><?= bs2_e($nameOf($r)) ?></strong><span><?= bs2_e($r['points'] === null ? 'Not graded yet' : $points($r) . ' points · ' . grade_percent_label($r['percent'])) ?></span></li>
<?php endforeach; ?>
</ul>
<?php
        if (!$all && count($ranked) > count($shown)) {
            ui_link_button(['href' => $here(['tab' => 'results', 'all' => 1]) . '#ranking-title', 'label' => 'Show all ' . $plural($total, 'student', 'students'), 'variant' => 'secondary']);
        }
    }
    ui_card_end();
?>
    </div>
    <div class="ui-results__side">
<?php
    ui_card_start(['title' => 'Not graded yet', 'id' => 'pending']);
    if ($pending === []) {
        echo '<p class="ui-results__note">Every student has a score.</p>';
    } else {
        $due = $work['due_day'] <= grade_today() ? 'No score saved · due ' . grade_day_label($work['due_day'], true) : 'No score yet · due ' . grade_day_label($work['due_day'], true);
        echo '<ul class="ui-recordlist">';
        foreach ($pending as $r) {
            echo '<li class="ui-recordlist__item"><strong>' . bs2_e($nameOf($r)) . '</strong><span>' . bs2_e($due) . '</span></li>';
        }
        echo '</ul>';
    }
    ui_card_end();
    ui_card_start(['title' => 'How this is counted', 'id' => 'counted']);
    $bandsDesc = $detail['bands'];
    if ($bandsDesc !== null) {
        arsort($bandsDesc);
    }
    $letters = $bandsDesc === null || $bandsDesc === [] ? 'Percentages only' : 'Letters ' . array_key_first($bandsDesc) . ' to ' . array_key_last($bandsDesc);
    echo '<dl class="ui-kv">';
    foreach (['Average' => 'Scores entered only', 'Not graded' => 'Left out, never 0', 'Scale' => $letters] as $k => $v) {
        echo '<div><dt>' . bs2_e($k) . '</dt><dd>' . bs2_e((string) $v) . '</dd></div>';
    }
    echo '</dl>';
    ui_card_end();
?>
    </div>
  </div>
</div>
<?php
    $finish();
}

$notGraded = count(array_filter($rows, static fn(array $r): bool => $r['points'] === null));
$countText = $scoreSaved . ' saved · ' . $notGraded . ' not graded yet' . ($rowErrors !== [] ? ' · ' . count($rowErrors) . ' to correct' : '');
$range = 'Enter 0 to ' . $maxLabel . '.';
?>
<?php if ($formError !== null && !$sendAsk): ?>
<?php ui_alert(['kind' => 'error', 'title' => $formErrorTitle, 'text' => $formError]); ?>
<?php endif; ?>
<form method="post" action="<?= bs2_e($here()) ?>" class="ui-gradebook" novalidate<?= $editable ? ' data-bs2-grades' : '' ?>
  data-max="<?= bs2_e($max) ?>" data-max-label="<?= bs2_e($maxLabel) ?>" data-bands="<?= bs2_e(json_encode($detail['bands'] ?? new stdClass(), JSON_THROW_ON_ERROR)) ?>">
<?php if ($editable): ?>
<?php ui_csrf_input('csrf', teacher_csrf_token('save-grades')); ?>
  <input type="hidden" name="action" value="save-grades"><input type="hidden" name="work" value="<?= (int) $workId ?>">
  <input type="hidden" name="revision" value="<?= (int) $detail['revision'] ?>">
<?php endif; ?>
  <div class="ui-gradebook__tools">
    <div class="ui-field ui-gradebook__search" data-bs2-js hidden>
      <label class="ui-field__label" for="grade-search">Search students</label>
      <div class="ui-search"><?= bs2_icon_svg('search', null, 18) ?><input class="ui-field__control" id="grade-search" type="search" placeholder="Search by name or ID" autocomplete="off" aria-controls="grade-rows"></div>
    </div>
    <p class="ui-gradebook__count" role="status" data-grade-counts data-saved-count="<?= (int) $scoreSaved ?>"><?= bs2_e($countText) ?></p>
  </div>
  <div class="ui-scoresheet" role="table" id="grade-rows" aria-label="<?= bs2_e('Scores for ' . $work['title'] . ', ' . $classes[$class] . ', out of ' . $maxLabel . ' points') ?>">
    <div class="ui-scoresheet__head" role="rowgroup">
      <div class="ui-scoresheet__row" role="row"><span role="columnheader">Student</span><span role="columnheader">Score</span><span role="columnheader">Result</span><span role="columnheader">Status</span></div>
    </div>
    <div role="rowgroup">
<?php foreach ($rows as $r):
    $sid = (int) $r['student_id'];
    $name = principal_person_name($r['first_name'], $r['last_name']);
    $status = $r['error'] !== null ? 'Not saved' : ($r['changed'] ? 'Unsaved change' : ($r['points'] === null ? 'Not graded yet' : 'Saved'));
    if (!$editable) {
        $status = $r['points'] === null ? 'Not graded yet' : ($stage === 'published' ? 'Published' : ($stage === 'submitted' ? 'In review' : 'Final'));
    }
    $rowClass = $r['error'] !== null ? ' ui-scoresheet__row--error' : ($r['changed'] ? ' ui-scoresheet__row--dirty' : '');
?>
      <div class="ui-scoresheet__row<?= $rowClass ?>" role="row" data-grade-row data-name="<?= bs2_e(mb_strtolower($name, 'UTF-8') . ' ' . $sid) ?>" data-saved="<?= bs2_e(grade_points_label($r['points'])) ?>">
        <span class="ui-scoresheet__student" role="rowheader"><?php ui_identity(['name' => $name]); ?></span>
        <span class="ui-scoresheet__score" role="cell">
<?php if ($editable): ?>
          <span class="ui-score"><input class="ui-score__input" id="score-<?= $sid ?>" name="score[<?= $sid ?>]" type="text" inputmode="decimal" maxlength="7" autocomplete="off"
            value="<?= bs2_e($r['value']) ?>" placeholder="–" aria-label="<?= bs2_e('Score of ' . $name . ' for ' . $work['title'] . ', out of ' . $maxLabel) ?>"<?= $r['error'] !== null ? ' aria-invalid="true" aria-describedby="score-' . $sid . '-error"' : '' ?>><span class="ui-score__max" aria-hidden="true">of <?= bs2_e($maxLabel) ?></span></span>
          <span class="ui-score__error" id="score-<?= $sid ?>-error"<?= $r['error'] === null ? ' hidden' : '' ?>><?= bs2_e($r['error'] ?? $range) ?></span>
<?php else: ?>
          <span class="ui-score ui-score--read"><span class="ui-score__value"><?= bs2_e($r['points'] === null ? '–' : grade_points_label($r['points'])) ?></span><span class="ui-score__max">of <?= bs2_e($maxLabel) ?></span></span>
<?php endif; ?>
        </span>
        <span class="ui-scoresheet__result" role="cell" data-result><?= $r['shown_percent'] === null
            ? '<span class="ui-gv ui-gv--pending">' . bs2_icon_svg('clock', null, 16) . '<span>Not graded yet</span></span>'
            : '<span class="ui-gv"><strong>' . bs2_e(grade_percent_label($r['shown_percent'])) . '</strong>' . ($r['shown_letter'] !== null ? '<span>' . bs2_e($r['shown_letter']) . '</span>' : '') . '</span>' ?></span>
        <span class="ui-scoresheet__status<?= $status === 'Not graded yet' ? ' ui-scoresheet__status--pending' : '' ?>" role="cell" data-status><?= bs2_e($status) ?></span>
      </div>
<?php endforeach; ?>
    </div>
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
<template data-clock><?= bs2_icon_svg('clock', null, 16) ?></template>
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
if ($editable) {
?>
<dialog class="ui-dialog" id="leave-dialog" aria-labelledby="leave-dialog-title">
  <div class="ui-dialog__head"><h2 class="ui-dialog__title" id="leave-dialog-title">Leave without saving?</h2></div>
  <p class="ui-dialog__text" data-leave-text>Your scores are not saved and will be lost.</p>
  <div class="ui-dialog__actions"><button class="ui-btn ui-btn--secondary" type="button" data-close>Keep editing</button><button class="ui-btn ui-btn--primary" type="button" data-confirm-leave>Leave</button></div>
</dialog>
<?php
}
$finish();
