<?php
declare(strict_types=1);

/*
 * T-05 Assignments (frame 122:8567 at 1440; V2-13, owner decision 2026-12-18). The class work of the
 * classes and subjects this teacher is assigned to now (portal/lib/grade_work.php): search by title,
 * filter by class and type, Create assignment and Edit (?new=1 or ?edit=<work>, the panel #work-dialog).
 * Only drafts change; work sent for review or approved shows Grade (read only on T-04).
 * Statuses beyond the frame's Open / N to grade / Graded follow the review extension (owner decision
 * 2026-12-18; V2-13 handoff): Ready to send, In review, Returned, Approved, Published, Withdrawn.
 * Pixel pass 2026-12-21 from the notes 122:10358 and the phone frame 122:10125: one list sorted by what
 * still needs grading, a table at 1440 and record items on phones, Filters in a side panel on phones,
 * and Create and Edit in the 440 px side panel (#work-dialog) that slides from the right.
 */

require_once dirname(__DIR__, 3) . '/portal/lib/teacher_attendance.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_directory.php';
require_once dirname(__DIR__, 3) . '/portal/lib/grade_work.php';

teacher_precheck();
$context = teacher_context(require_role(ROLE_TEACHER));
$db = $context['db'];
$search = principal_search_term($_GET['q'] ?? null);
$classFilter = auth_positive_id($_GET['class'] ?? null);
$typeFilter = is_string($_GET['type'] ?? null) && isset(GRADE_WORK_TYPES[$_GET['type']]) ? $_GET['type'] : null;
$editId = auth_positive_id($_GET['edit'] ?? ($_POST['work'] ?? null));
$panel = $editId !== null ? 'edit' : (isset($_GET['new']) ? 'new' : null);
$errors = [];
$formError = null;
$form = null;
$self = teacher_url('assignments');

try {
    $list = grade_teacher_works($db, $context);
} catch (Throwable $error) {
    error_log('[teacher] Assignments unavailable (' . get_class($error) . ').');
    http_response_code(503);
    teacher_page_start($context, 'Assignments', 'assignments');
    shell_state(['kind' => 'error', 'title' => 'Assignments not available', 'text' => 'Try again in a few minutes.',
        'action' => ['href' => $self, 'label' => 'Try again']]);
    teacher_page_end();
    exit;
}
$pairs = [];
foreach ($list['classes'] as $p) {
    $pairs[$p['class_id'] . '-' . $p['subject_id']] = 'Class ' . $p['class_name'] . ' · ' . $p['subject_name'];
}
$editing = null;
if ($panel === 'edit') {
    foreach ($list['works'] as $w) {
        if ((int) $w['work_id'] === $editId) {
            $editing = $w;
        }
    }
    if ($editing === null) {
        $panel = null;
        $formError = 'This assignment is not one of your classes now.';
    } elseif ($editing['review_state'] !== 'draft') {
        $panel = null;
        $formError = 'This assignment was sent for review, so it cannot be changed.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = [];
    foreach (['title', 'type', 'pair', 'due', 'max', 'share', 'instructions'] as $k) {
        $form[$k] = is_string($_POST[$k] ?? null) ? mb_substr($_POST[$k], 0, 2400, 'UTF-8') : '';
    }
    $panel = $editing !== null ? 'edit' : 'new';
    if (($_POST['action'] ?? null) !== 'work' || !teacher_csrf_valid('work', $_POST['csrf'] ?? null)) {
        http_response_code(400);
        $formError = 'This form has expired. Repeat the change.';
    } elseif ($editId !== null && $editing === null) {
        http_response_code(403);
        $panel = null;
    } else {
        [$class, $subject] = array_pad(explode('-', $form['pair'], 2), 2, '');
        $input = ['title' => $form['title'], 'type' => $form['type'], 'due' => $form['due'], 'max' => $form['max'], 'share' => $form['share'],
            'instructions' => $form['instructions'], 'class' => $editing !== null ? (string) $editing['class_id'] : $class, 'subject' => $subject];
        try {
            if ($editing !== null) {
                grade_work_update($db, $context, (int) $editing['work_id'], $input);
                teacher_redirect($self . '#work-' . (int) $editing['work_id'], trim($form['title']) . ' was saved');
            }
            $work = grade_work_create($db, $context, $input);
            $made = '';
            foreach ($list['classes'] as $p) {
                if ((string) $p['class_id'] === $class) {
                    $made = 'Class ' . $p['class_name'];
                }
            }
            // The notes' "Class 7A can see it now" is not true here: families and students see work only
            // after the principal publishes it (V2-13), so the detail says that instead.
            teacher_redirect($self . '#work-' . (int) $work, trim($form['title']) . ' was created',
                ($made !== '' ? $made . ' sees it after the principal publishes it. ' : '') . 'Enter scores on Grades when the work is in.');
        } catch (GradeInputInvalid $error) {
            http_response_code(422);
            $errors[$error->field] = $error->getMessage();
        } catch (InvalidArgumentException $error) {
            http_response_code(422);
            $formError = $error->getMessage();
        } catch (SchoolStateConflict $error) {
            http_response_code(409);
            $formError = $error->getMessage();
        } catch (SchoolScopeDenied) {
            http_response_code(403);
            $formError = 'You no longer teach this class. Nothing was saved.';
        } catch (Throwable $error) {
            error_log('[teacher] Assignment not saved (' . get_class($error) . ').');
            http_response_code(503);
            $formError = 'Your text is still here. Try again.';
        }
    }
}
if ($form === null) {
    $form = $editing !== null ? [
        'title' => $editing['title'], 'type' => $editing['work_type'], 'pair' => $editing['class_id'] . '-' . $editing['subject_id'],
        'due' => (new DateTimeImmutable($editing['due_day']))->format('m/d/Y'), 'max' => grade_points_label((string) $editing['max_points']),
        'share' => $editing['term_share'] !== null ? rtrim(rtrim((string) $editing['term_share'], '0'), '.') : '', 'instructions' => (string) $editing['instructions'],
    ] : ['title' => '', 'type' => 'homework', 'pair' => count($pairs) === 1 ? (string) array_key_first($pairs) : '', 'due' => '', 'max' => '', 'share' => '', 'instructions' => ''];
}

// Filters, then one order: what still needs grading first (N to grade, Returned), then open work by due day,
// then work that is fully graded or in review, newest first (notes 122:10358).
$needle = mb_strtolower($search, 'UTF-8');
$classes = [];
foreach ($list['classes'] as $p) {
    $classes[(int) $p['class_id']] = 'Class ' . $p['class_name'];
}
$rows = array_values(array_filter($list['works'], static fn(array $w): bool =>
    ($needle === '' || str_contains(mb_strtolower($w['title'], 'UTF-8'), $needle))
    && ($classFilter === null || (int) $w['class_id'] === $classFilter)
    && ($typeFilter === null || $w['work_type'] === $typeFilter)));
$rank = static function (array $w): int {
    if ($w['review_state'] !== 'draft') {
        return 2;
    }
    if (($w['returned'] ?? null) !== null || ((int) $w['scored'] > 0 && (int) $w['missing'] > 0)) {
        return 0;
    }
    return (int) $w['scored'] === 0 ? 1 : 2;
};
usort($rows, static function (array $a, array $b) use ($rank): int {
    $order = $rank($a) <=> $rank($b);
    if ($order !== 0) {
        return $order;
    }
    $day = $rank($a) === 2 ? strcmp($b['due_day'], $a['due_day']) : strcmp($a['due_day'], $b['due_day']);
    return $day !== 0 ? $day : (int) $a['work_id'] <=> (int) $b['work_id'];
});
$subjects = array_values(array_unique(array_column($list['classes'], 'subject_name')));
$total = count($list['works']);
$filtered = $classFilter !== null || $typeFilter !== null;
$newHref = teacher_url('assignments', ['new' => 1]) . '#work-dialog';
$countLabel = static fn(int $n): string => $n . ($n === 1 ? ' assignment' : ' assignments');

teacher_page_start($context, 'Assignments', 'assignments', [
    'description' => $list['classes'] === [] ? 'Your classes at ' . $context['school_name']
        : implode(', ', $subjects) . ' · ' . count($classes) . (count($classes) === 1 ? ' class' : ' classes'),
    'actions' => $pairs !== [] ? [['label' => 'Create assignment', 'href' => $newHref, 'variant' => 'primary']] : [],
    'alerts' => array_values(array_filter([teacher_flash(), $formError !== null && $panel === null ? ['kind' => 'error', 'title' => 'Nothing was changed', 'text' => $formError] : null])),
]);

if ($list['classes'] === []) {
    ui_state(['kind' => 'unavailable', 'title' => 'No classes to grade yet', 'text' => 'Assignments start when the principal assigns you a subject in a class for this school year.']);
} else {
?>
<form class="ui-worktools" id="work-tools" data-bs2-autosubmit method="get" action="<?= bs2_e($self) ?>" role="search">
  <div class="ui-field ui-worktools__search">
    <label class="ui-field__label" for="q">Search assignments</label>
    <div class="ui-search"><?= bs2_icon_svg('search', null, 18) ?><input class="ui-field__control" id="q" name="q" type="search" placeholder="Title" maxlength="80" autocomplete="off" value="<?= bs2_e($search) ?>" aria-controls="work-list"></div>
  </div>
  <button type="button" class="ui-btn ui-btn--secondary ui-worktools__open" data-work-filters-open data-bs2-js hidden aria-haspopup="dialog" aria-controls="work-filters"><?= bs2_icon_svg('filter', null, 18) ?>Filters<?php if ($filtered): ?><span class="bs2-visually-hidden"> (on)</span><?php endif; ?></button>
  <dialog class="ui-worktools__filters" id="work-filters" aria-labelledby="work-filters-title">
    <div class="ui-sidepanel__head"><h2 class="ui-sidepanel__title" id="work-filters-title">Filters</h2><button type="button" class="bs2-icon-btn bs2-icon-btn--plain" data-work-close aria-label="Close"><?= bs2_icon_svg('close') ?></button></div>
    <div class="ui-worktools__fields">
<?php
    echo '<div class="ui-worktools__select">';
    ui_select(['id' => 'class', 'label' => 'Class', 'placeholder' => 'All classes', 'options' => $classes, 'selected' => $classFilter]);
    echo '</div><div class="ui-worktools__select">';
    ui_select(['id' => 'type', 'label' => 'Type', 'placeholder' => 'All types', 'options' => GRADE_WORK_TYPES, 'selected' => $typeFilter]);
    echo '</div>';
?>
    </div>
    <div class="ui-sidepanel__actions"><a class="ui-btn ui-btn--secondary" href="<?= bs2_e($self) ?>">Clear filters</a><button type="submit" class="ui-btn ui-btn--primary">Show assignments</button></div>
  </dialog>
  <button type="submit" class="ui-btn ui-btn--secondary ui-worktools__submit"><?= bs2_icon_svg('search', null, 18) ?>Search</button>
  <p class="ui-worktools__count" role="status" data-work-count data-total="<?= $total ?>"><?= bs2_e(count($rows) === $total ? $countLabel($total) : count($rows) . ' of ' . $countLabel($total)) ?></p>
</form>
<div class="ui-worklist__loading" data-work-loading hidden>
<?php ui_state(['kind' => 'loading', 'title' => 'Loading assignments', 'text' => 'Fetching your classes.']); ?>
</div>
<?php
    $noMatch = ['kind' => 'no_results', 'title' => 'No assignment matches', 'text' => 'Clear the filters to see all.', 'action' => ['href' => $self, 'label' => 'Clear filters']];
    if ($rows === []) {
        ui_state($total > 0 ? $noMatch
            : ['kind' => 'empty', 'title' => 'No assignments yet', 'text' => 'Create the first assignment for one of your classes.',
                'action' => ['href' => $newHref, 'label' => 'Create assignment']]);
    } else {
?>
<div class="ui-worklist" id="work-list" data-work-list>
  <div class="ui-worktable" role="table" aria-label="Assignments of your classes, what needs grading first">
    <div role="rowgroup">
      <div class="ui-worktable__row ui-worktable__head" role="row"><span role="columnheader">Assignment</span><span role="columnheader">Due</span><span role="columnheader" class="ui-num">Points</span><span role="columnheader" class="ui-num">Graded</span><span role="columnheader" class="ui-worktable__status">Status</span><span role="columnheader" class="ui-end">Actions</span></div>
    </div>
    <div role="rowgroup">
<?php foreach ($rows as $w):
        $edit = $w['review_state'] === 'draft' && (int) $w['scored'] === 0;
        $href = $edit ? teacher_url('assignments', ['edit' => $w['work_id']]) . '#work-dialog' : teacher_url('grades', ['work' => $w['work_id']]);
        $kind = GRADE_WORK_TYPES[$w['work_type']] . ' · Class ' . $w['class_name'] . (count($subjects) > 1 ? ' · ' . $w['subject_name'] : '');
?>
      <div class="ui-worktable__row" role="row" id="work-<?= (int) $w['work_id'] ?>" data-work-row data-title="<?= bs2_e(mb_strtolower($w['title'], 'UTF-8')) ?>">
        <span role="rowheader" class="ui-worktable__name"><strong><?= bs2_e($w['title']) ?></strong><small><?= bs2_e($kind) ?></small></span>
        <span role="cell"><?= bs2_e(grade_day_label($w['due_day'])) ?></span>
        <span role="cell" class="ui-num"><?= bs2_e(grade_points_label((string) $w['max_points'])) ?></span>
        <span role="cell" class="ui-num"><?= (int) $w['scored'] === 0 ? '<span aria-label="None yet">—</span>' : bs2_e($w['scored'] . ' of ' . $w['roster']) ?></span>
        <span role="cell" class="ui-worktable__status"><?php ui_status(grade_work_status($w)); ?></span>
        <span role="cell" class="ui-end"><a class="ui-btn ui-btn--quiet ui-worktable__action" href="<?= bs2_e($href) ?>" data-work-action><?= $edit ? 'Edit' : 'Grade' ?><span class="bs2-visually-hidden"> <?= bs2_e($w['title']) ?></span></a></span>
      </div>
<?php endforeach; ?>
    </div>
  </div>
  <ul class="ui-workcards" aria-label="Assignments of your classes, what needs grading first">
<?php foreach ($rows as $w):
        $edit = $w['review_state'] === 'draft' && (int) $w['scored'] === 0;
        $href = $edit ? teacher_url('assignments', ['edit' => $w['work_id']]) . '#work-dialog' : teacher_url('grades', ['work' => $w['work_id']]);
        $kind = GRADE_WORK_TYPES[$w['work_type']] . ' · Class ' . $w['class_name'] . (count($subjects) > 1 ? ' · ' . $w['subject_name'] : '');
?>
    <li data-work-row data-title="<?= bs2_e(mb_strtolower($w['title'], 'UTF-8')) ?>"><a class="ui-workcards__link" href="<?= bs2_e($href) ?>" data-work-action>
      <span class="ui-workcards__text"><strong><?= bs2_e($w['title']) ?><span class="bs2-visually-hidden">, <?= $edit ? 'edit' : 'grade' ?></span></strong><span><?= bs2_e($kind . ' · due ' . grade_day_label($w['due_day'])) ?></span></span>
      <?php ui_status(grade_work_status($w)); ?>
      <?= bs2_icon_svg('chevron-right', null, 18) ?>
    </a></li>
<?php endforeach; ?>
  </ul>
</div>
<div data-work-nomatch hidden>
<?php ui_state($noMatch); ?>
</div>
<?php
    }
}

if ($pairs !== []) {
    // The panel (notes 122:10358): rendered open for ?new=1, ?edit=<work> and a refused save, so it works
    // without script; otherwise kept closed in the page and opened by bs2-assignments.js from the button.
    $open = $panel !== null;
    $back = $self . ($editing !== null && $panel === 'edit' ? '#work-' . (int) $editing['work_id'] : '');
    $isEdit = $editing !== null && $panel === 'edit';
    if (!$open) {
        $form = ['title' => '', 'type' => 'homework', 'pair' => count($pairs) === 1 ? (string) array_key_first($pairs) : '', 'due' => '', 'max' => '', 'share' => '', 'instructions' => ''];
    }
    echo '<dialog class="ui-dialog ui-sidepanel" id="work-dialog" aria-labelledby="work-dialog-title"' . ($open ? ' open data-bs2-modal data-bs2-return="' . bs2_e(bs2_href($back)) . '"' : '') . '>';
    echo '<form method="post" action="' . bs2_e($self) . '" class="ui-sidepanel__form" novalidate>';
    echo '<div class="ui-sidepanel__head"><h2 class="ui-sidepanel__title" id="work-dialog-title">' . ($isEdit ? 'Edit assignment' : 'Create assignment') . '</h2>'
        . '<a class="bs2-icon-btn bs2-icon-btn--plain" href="' . bs2_e(bs2_href($back)) . '" data-work-close aria-label="Close">' . bs2_icon_svg('close') . '</a></div>';
    echo '<div class="ui-sidepanel__body">';
    if ($open && ($formError !== null || $errors !== [])) {
        ui_alert(['kind' => 'error', 'title' => $isEdit ? 'Assignment not saved' : 'Assignment not created',
            'text' => $formError ?? ('Your text is still here. ' . (count($errors) === 1 ? 'Check the field marked below.' : 'Check the ' . count($errors) . ' fields marked below.'))]);
    }
    ui_csrf_input('csrf', teacher_csrf_token('work'));
    echo '<input type="hidden" name="action" value="work">';
    if ($isEdit) {
        echo '<input type="hidden" name="work" value="' . (int) $editing['work_id'] . '"><input type="hidden" name="pair" value="' . bs2_e($form['pair']) . '">';
    }
    ui_field(['id' => 'title', 'label' => 'Title', 'required' => true, 'maxlength' => 120, 'value' => $form['title'], 'autocomplete' => 'off', 'error' => $errors['title'] ?? '']);
    echo '<div class="ui-sidepanel__pair">';
    ui_select(['id' => 'work_type', 'name' => 'type', 'label' => 'Type', 'required' => true, 'options' => GRADE_WORK_TYPES, 'selected' => $form['type'], 'error' => $errors['type'] ?? '']);
    if ($isEdit) {
        ui_select(['id' => 'pair-shown', 'name' => 'pair-shown', 'label' => 'Class', 'options' => $pairs, 'selected' => $form['pair'], 'disabled' => true,
            'hint' => 'The class stays. Create new work for another class.']);
    } else {
        ui_select(['id' => 'pair', 'label' => 'Class', 'required' => true, 'placeholder' => 'Choose a class', 'options' => $pairs, 'selected' => $form['pair'] !== '' ? $form['pair'] : null,
            'error' => $errors['class'] ?? '']);
    }
    echo '</div><div class="ui-sidepanel__pair">';
    ui_field(['id' => 'due', 'label' => 'Due date', 'required' => true, 'maxlength' => 10, 'inputmode' => 'numeric', 'placeholder' => 'MM/DD/YYYY', 'value' => $form['due'],
        'error' => $errors['due'] ?? '']);
    ui_field(['id' => 'max', 'label' => 'Maximum points', 'required' => true, 'maxlength' => 7, 'inputmode' => 'decimal', 'value' => $form['max'],
        'hint' => $isEdit && (int) $editing['scored'] > 0 ? 'The maximum score cannot change after grading starts.' : '', 'error' => $errors['max'] ?? '']);
    echo '</div>';
    ui_field(['id' => 'share', 'label' => 'Share of the term grade (optional)', 'maxlength' => 6, 'inputmode' => 'decimal', 'placeholder' => '0 to 100 %', 'value' => $form['share'],
        'hint' => 'Leave empty to count all work equally.', 'error' => $errors['share'] ?? '']);
    ui_textarea(['id' => 'instructions', 'label' => 'Instructions', 'maxlength' => 2000, 'placeholder' => 'What should students do?', 'value' => $form['instructions'], 'error' => $errors['instructions'] ?? '']);
    echo '</div><div class="ui-sidepanel__actions">';
    echo '<a class="ui-btn ui-btn--secondary" href="' . bs2_e(bs2_href($back)) . '" data-work-close>Cancel</a>';
    ui_button(['label' => $isEdit ? 'Save changes' : 'Create assignment']);
    echo '</div></form>';
    ui_dialog_end();
}
teacher_page_end(['bs2-assignments.js']);
