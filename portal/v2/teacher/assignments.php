<?php
declare(strict_types=1);

/*
 * T-05 Assignments (frame 122:8567 at 1440; V2-13, owner decision 2026-12-18). The class work of the
 * classes and subjects this teacher is assigned to now (portal/lib/grade_work.php): search by title,
 * filter by class and type, Create assignment and Edit (?new=1 or ?edit=<work>, the panel #work-dialog).
 * Only drafts change; work sent for review or approved shows Grade (read only on T-04).
 * Statuses beyond the frame's Open / N to grade / Graded follow the review extension (owner decision
 * 2026-12-18; V2-13 handoff): Ready to send, In review, Returned, Approved, Published, Withdrawn.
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
                teacher_redirect($self . '#work-' . (int) $editing['work_id'], 'Assignment saved: ' . trim($form['title']) . '.');
            }
            $work = grade_work_create($db, $context, $input);
            teacher_redirect(teacher_url('grades', ['work' => $work]), 'Assignment created: ' . trim($form['title']) . '.',
                'Enter scores here when the work is in. Families see nothing until the principal publishes it.');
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
            $formError = 'Nothing was saved. Try again in a few minutes.';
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

// Filters.
$needle = mb_strtolower($search, 'UTF-8');
$classes = [];
foreach ($list['classes'] as $p) {
    $classes[(int) $p['class_id']] = 'Class ' . $p['class_name'];
}
$rows = array_values(array_filter($list['works'], static fn(array $w): bool =>
    ($needle === '' || str_contains(mb_strtolower($w['title'], 'UTF-8'), $needle))
    && ($classFilter === null || (int) $w['class_id'] === $classFilter)
    && ($typeFilter === null || $w['work_type'] === $typeFilter)));
$subjects = array_values(array_unique(array_column($list['classes'], 'subject_name')));
$total = count($list['works']);

teacher_page_start($context, 'Assignments', 'assignments', [
    'description' => $list['classes'] === [] ? 'Your classes at ' . $context['school_name']
        : implode(', ', $subjects) . ' · ' . count($classes) . (count($classes) === 1 ? ' class' : ' classes'),
    'actions' => $pairs !== [] ? [['label' => 'Create assignment', 'href' => teacher_url('assignments', ['new' => 1]) . '#work-dialog', 'variant' => 'primary']] : [],
    'alerts' => array_values(array_filter([teacher_flash(), $formError !== null && $panel === null ? ['kind' => 'error', 'title' => 'Nothing was changed', 'text' => $formError] : null])),
]);

if ($list['classes'] === []) {
    ui_state(['kind' => 'unavailable', 'title' => 'No classes to grade yet', 'text' => 'Assignments start when the principal assigns you a subject in a class for this school year.']);
} else {
?>
<form class="ui-filters" data-bs2-autosubmit method="get" action="<?= bs2_e($self) ?>" role="search">
<?php
    echo '<div class="ui-filters__search">';
    ui_field(['id' => 'q', 'name' => 'q', 'type' => 'search', 'label' => 'Search assignments', 'placeholder' => 'Title', 'value' => $search, 'maxlength' => 80]);
    echo '</div><div class="ui-filters__select">';
    ui_select(['id' => 'class', 'label' => 'Class', 'placeholder' => 'All classes', 'options' => $classes, 'selected' => $classFilter]);
    echo '</div><div class="ui-filters__select">';
    ui_select(['id' => 'type', 'label' => 'Type', 'placeholder' => 'All types', 'options' => GRADE_WORK_TYPES, 'selected' => $typeFilter]);
    echo '</div>';
    ui_button(['label' => 'Search', 'variant' => 'secondary', 'icon' => 'search']);
?>
</form>
<p class="ui-filters__count" role="status"><?= bs2_e(count($rows) === $total ? $total . ($total === 1 ? ' assignment' : ' assignments')
    : count($rows) . ' of ' . $total . ' assignments') ?></p>
<?php
    if ($rows === []) {
        ui_state($total > 0
            ? ['kind' => 'no_results', 'title' => 'No assignment matches', 'text' => 'Check the spelling or clear the filters.', 'action' => ['href' => $self, 'label' => 'Clear filters']]
            : ['kind' => 'empty', 'title' => 'No assignments yet', 'text' => 'Create the first assignment for one of your classes.',
                'action' => ['href' => teacher_url('assignments', ['new' => 1]) . '#work-dialog', 'label' => 'Create assignment']]);
    } else {
?>
<div class="ui-table-wrap">
  <table class="ui-table ui-table--stack">
    <caption class="bs2-visually-hidden">Assignments of your classes, newest due day first</caption>
    <thead><tr><th scope="col">Assignment</th><th scope="col">Due</th><th scope="col" class="ui-num">Points</th><th scope="col" class="ui-num">Graded</th><th scope="col">Status</th><th scope="col" class="ui-end">Actions</th></tr></thead>
    <tbody>
<?php foreach ($rows as $w):
        $draft = $w['review_state'] === 'draft';
        $edit = $draft && (int) $w['scored'] === 0;
?>
      <tr id="work-<?= (int) $w['work_id'] ?>">
        <th scope="row"><span class="ui-identity__text"><strong><?= bs2_e($w['title']) ?></strong><small><?= bs2_e(GRADE_WORK_TYPES[$w['work_type']] . ' · Class ' . $w['class_name'] . (count($subjects) > 1 ? ' · ' . $w['subject_name'] : '')) ?></small></span></th>
        <td data-label="Due"><?= bs2_e(grade_day_label($w['due_day'])) ?></td>
        <td class="ui-num" data-label="Points"><?= bs2_e(grade_points_label((string) $w['max_points'])) ?></td>
        <td class="ui-num" data-label="Graded"><?= (int) $w['scored'] === 0 ? '<span aria-label="None yet">—</span>' : bs2_e($w['scored'] . ' of ' . $w['roster']) ?></td>
        <td data-label="Status"><?php ui_status(grade_work_status($w)); ?></td>
        <td class="ui-end" data-label="Actions"><a class="ui-btn ui-btn--quiet" href="<?= bs2_e($edit ? teacher_url('assignments', ['edit' => $w['work_id']]) . '#work-dialog' : teacher_url('grades', ['work' => $w['work_id']])) ?>"><?= $edit ? 'Edit' : 'Grade' ?><span class="bs2-visually-hidden"> <?= bs2_e($w['title']) ?></span></a></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php
    }
}

if ($panel !== null && $pairs !== []) {
    $back = $self . ($editing !== null ? '#work-' . (int) $editing['work_id'] : '');
    ui_dialog_start(['id' => 'work-dialog', 'title' => $editing !== null ? 'Edit assignment' : 'Create assignment', 'return' => $back,
        'text' => 'Families see the work and its scores only after the principal approves and publishes them.']);
    if ($formError !== null || $errors !== []) {
        ui_alert(['kind' => 'error', 'title' => 'Nothing was saved', 'text' => $formError ?? (count($errors) === 1 ? 'Check the field marked below.' : 'Check the ' . count($errors) . ' fields marked below.')]);
    }
    echo '<form method="post" action="' . bs2_e($self) . '" class="ui-stack" novalidate>';
    ui_csrf_input('csrf', teacher_csrf_token('work'));
    echo '<input type="hidden" name="action" value="work">';
    if ($editing !== null) {
        echo '<input type="hidden" name="work" value="' . (int) $editing['work_id'] . '"><input type="hidden" name="pair" value="' . bs2_e($form['pair']) . '">';
    }
    ui_field(['id' => 'title', 'label' => 'Title', 'required' => true, 'maxlength' => 120, 'value' => $form['title'], 'autocomplete' => 'off', 'error' => $errors['title'] ?? '']);
    echo '<div class="ui-form-pair">';
    ui_select(['id' => 'work_type', 'name' => 'type', 'label' => 'Type', 'required' => true, 'options' => GRADE_WORK_TYPES, 'selected' => $form['type'], 'error' => $errors['type'] ?? '']);
    if ($editing !== null) {
        ui_select(['id' => 'pair-shown', 'name' => 'pair-shown', 'label' => 'Class', 'options' => $pairs, 'selected' => $form['pair'], 'disabled' => true,
            'hint' => 'The class stays. Create new work for another class.']);
    } else {
        ui_select(['id' => 'pair', 'label' => 'Class', 'required' => true, 'placeholder' => 'Choose a class', 'options' => $pairs, 'selected' => $form['pair'] !== '' ? $form['pair'] : null,
            'error' => $errors['class'] ?? '']);
    }
    echo '</div><div class="ui-form-pair">';
    ui_field(['id' => 'due', 'label' => 'Due date', 'required' => true, 'maxlength' => 10, 'inputmode' => 'numeric', 'placeholder' => 'MM/DD/YYYY', 'value' => $form['due'],
        'error' => $errors['due'] ?? '']);
    ui_field(['id' => 'max', 'label' => 'Maximum points', 'required' => true, 'maxlength' => 7, 'inputmode' => 'decimal', 'value' => $form['max'],
        'hint' => $editing !== null && (int) $editing['scored'] > 0 ? 'Fixed once grading has started.' : '', 'error' => $errors['max'] ?? '']);
    echo '</div>';
    ui_field(['id' => 'share', 'label' => 'Share of the term grade, % (optional)', 'maxlength' => 6, 'inputmode' => 'decimal', 'value' => $form['share'],
        'hint' => 'For your planning. The official weighting is set by the school.', 'error' => $errors['share'] ?? '']);
    ui_textarea(['id' => 'instructions', 'label' => 'Instructions (optional)', 'maxlength' => 2000, 'value' => $form['instructions'], 'error' => $errors['instructions'] ?? '']);
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => $back, 'label' => 'Cancel', 'variant' => 'secondary']);
    ui_button(['label' => $editing !== null ? 'Save changes' : 'Create assignment']);
    echo '</div></form>';
    ui_dialog_end();
}
teacher_page_end();
