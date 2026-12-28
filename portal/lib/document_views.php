<?php
declare(strict_types=1);

/*
 * V2-12 partials shared by T-11 and P-12 (and available to A-08, F-06, S-08): the Add / Change document
 * panel (frames T-11 and P-12 "Add document"), its radio group and file field, and reading the posted form.
 * Built from library parts (ui_field, ui_select, ui_textarea, the ui-check control, ui_alert) with existing
 * tokens; the radio and file looks are recorded as layout rules of V2-12 in the handoff.
 * bs2-documents.js shows only the choices of the chosen "For", the students of the chosen class, and the
 * name of the chosen file; without script every group stays visible and the server validates the same.
 */

require_once __DIR__ . '/documents.php';

const DOCUMENT_FIELD_LABELS = ['title' => 'Title', 'type' => 'Type', 'file' => 'File', 'class' => 'Class', 'audience' => 'For', 'classes' => 'Classes',
    'grades' => 'Grades', 'students' => 'Students', 'schools' => 'Schools', 'visibility' => 'Who can see it', 'summary' => 'Short text', 'reason' => 'Reason'];

/** The posted panel fields, bounded (the service validates them). */
function document_form_post(): array
{
    $text = static fn(string $k, int $max): string => is_string($_POST[$k] ?? null) ? mb_substr($_POST[$k], 0, $max, 'UTF-8') : '';
    $list = static fn(string $k): array => array_slice(array_values(array_filter((array) ($_POST[$k] ?? []), 'is_string')), 0, 2000);
    return ['title' => $text('title', 200), 'type' => $text('type', 40), 'audience' => $text('audience', 20), 'visibility' => $text('visibility', 20),
        'summary' => $text('summary', 600), 'class' => $text('class', 12), 'classes' => $list('classes'), 'grades' => $list('grades'), 'students' => $list('students')];
}

/** The panel values of a stored document row (document_staff_open()['doc']). */
function document_form_from(array $doc): array
{
    $t = $doc['targets'] ?? [];
    return ['title' => $doc['title'], 'type' => $doc['doc_type'], 'audience' => (string) $doc['audience'], 'visibility' => (string) $doc['visibility'],
        'summary' => (string) $doc['summary'], 'class' => (string) $doc['class_id'], 'classes' => array_map('strval', $t['class'] ?? []),
        'grades' => array_map('strval', $t['grade'] ?? []), 'students' => array_map('strval', $t['student'] ?? [])];
}

/** True when the request body was larger than PHP accepts (the form then arrives empty). */
function document_post_too_large(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $_POST === [] && $_FILES === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
}

/** "Check 2 fields" with "File, and Who can see it." as the frames write it. */
function document_error_summary(array $errors): array
{
    $names = array_values(array_map(static fn(string $k): string => DOCUMENT_FIELD_LABELS[$k] ?? ucfirst($k), array_keys($errors)));
    if (count($errors) === 1 && isset($errors['file'])) {
        [$title, $text] = array_pad(explode('. ', $errors['file'], 2), 2, '');
        return ['kind' => 'error', 'title' => $title, 'text' => $text];
    }
    $last = array_pop($names);
    $list = $names === [] ? $last : implode(', ', $names) . ', and ' . $last;
    return ['kind' => 'error', 'title' => count($errors) === 1 ? 'Check 1 field' : 'Check ' . count($errors) . ' fields', 'text' => $list . '.'];
}

/** "Who can see it": a radio group with its own label, nothing chosen in advance. */
function document_radio_group(string $name, string $legend, array $options, ?string $selected, string $error = '', string $hint = ''): void
{
    $id = 'g-' . $name;
    $described = $error !== '' ? $id . '-error' : ($hint !== '' ? $id . '-hint' : '');
    echo '<fieldset class="ui-check-group ui-doc-radios' . ($error !== '' ? ' ui-check--error' : '') . '" id="' . $id . '"'
        . ($described !== '' ? ' aria-describedby="' . $described . '"' : '') . '><legend class="ui-field__label">' . bs2_e($legend) . '</legend><div class="ui-stack">';
    foreach ($options as $value => $label) {
        $oid = $name . '-' . $value;
        echo '<div class="ui-check"><label class="ui-check__label" for="' . bs2_e($oid) . '"><span class="ui-check__box"><input class="ui-check__input" type="radio" id="'
            . bs2_e($oid) . '" name="' . bs2_e($name) . '" value="' . bs2_e((string) $value) . '"' . ($selected === (string) $value ? ' checked' : '')
            . ($error !== '' ? ' aria-invalid="true"' : '') . '></span><span class="ui-check__text">' . bs2_e((string) $label) . '</span></label></div>';
    }
    echo '</div>';
    if ($error !== '') {
        echo '<p class="ui-field__error" id="' . $id . '-error">' . bs2_icon_svg('alert-triangle', null, 16) . '<span>' . bs2_e($error) . '</span></p>';
    } elseif ($hint !== '') {
        echo '<p class="ui-field__hint" id="' . $id . '-hint">' . bs2_e($hint) . '</p>';
    }
    echo '</fieldset>';
}

/** File field: the native control (named "Choose file"), the current file, the rule hint; the chosen name is announced. */
function document_file_field(array $rules, ?array $current, string $error = '', bool $required = true): void
{
    $accept = [];
    foreach ($rules['file_types'] as $mime => $exts) {
        $accept[] = $mime;
        foreach ((array) $exts as $e) {
            $accept[] = '.' . $e;
        }
    }
    $described = 'file-name ' . ($error !== '' ? 'file-error' : 'file-hint');
    echo '<div class="ui-field' . ($error !== '' ? ' ui-field--error' : '') . '"><label class="ui-field__label" for="file">' . ($current !== null ? 'File (choose one only to replace it)' : 'File') . '</label>';
    echo '<div class="ui-file"><input class="ui-file__control" type="file" id="file" name="file" accept="' . bs2_e(implode(',', $accept)) . '"'
        . ($required && $current === null ? ' required' : '') . ($error !== '' ? ' aria-invalid="true"' : '') . ' aria-describedby="' . $described . '" data-doc-file>';
    echo '<span class="ui-file__name" id="file-name" aria-live="polite" data-doc-file-name>'
        . ($current !== null ? bs2_e($current['name'] . ' · ' . document_size_label((int) $current['bytes'])) : 'No file chosen') . '</span></div>';
    echo '<input type="hidden" name="MAX_FILE_SIZE" value="' . (int) $rules['max_bytes'] . '">';
    if ($error !== '') {
        echo '<p class="ui-field__error" id="file-error">' . bs2_icon_svg('alert-triangle', null, 16) . '<span>' . bs2_e($error) . '</span></p>';
    } else {
        echo '<p class="ui-field__hint" id="file-hint">' . bs2_e(document_rules_hint($rules)) . '</p>';
    }
    echo '</div>';
}

/** A group of checkboxes (classes, grades, students of one class) with its own legend. */
function document_check_group(string $id, string $name, string $legend, array $options, array $checked, string $error = '', array $data = [], bool $collapsible = false): void
{
    $attrs = '';
    foreach ($data as $k => $v) {
        $attrs .= ' data-' . $k . '="' . bs2_e((string) $v) . '"';
    }
    if ($collapsible) {
        echo '<details class="ui-doc-pick"' . $attrs . ($checked !== [] && array_intersect(array_map('strval', array_keys($options)), $checked) !== [] ? ' open' : '') . '><summary>'
            . bs2_e($legend . ' (' . count($options) . ')') . '</summary>';
        $attrs = '';
    }
    echo '<fieldset class="ui-check-group ui-doc-checks' . ($error !== '' ? ' ui-check--error' : '') . '" id="' . bs2_e($id) . '"' . $attrs . '><legend class="'
        . ($collapsible ? 'bs2-visually-hidden' : 'ui-field__label') . '">' . bs2_e($legend) . '</legend><div class="ui-stack">';
    foreach ($options as $value => $label) {
        ui_checkbox(['id' => $id . '-' . $value, 'name' => $name . '[]', 'value' => (string) $value, 'label' => (string) $label, 'checked' => in_array((string) $value, $checked, true)]);
    }
    echo '</div>';
    if ($error !== '') {
        echo '<p class="ui-field__error">' . bs2_icon_svg('alert-triangle', null, 16) . '<span>' . bs2_e($error) . '</span></p>';
    }
    echo '</fieldset>';
    if ($collapsible) {
        echo '</details>';
    }
}

/**
 * The Add / Change document panel. o: id, title, text, action (URL), return (URL), csrf [name, token],
 * hidden [name => value], role (ROLE_TEACHER|ROLE_PRINCIPAL), form, errors, error (form message), rules,
 * classes [id => label] (teacher: own classes; principal: classes of the year), grades [id => name],
 * groups [class id => [label, students [id => name]]], current (file [name, bytes] or null),
 * fixed_class (teacher: the class cannot change), buttons [[op, label, variant]].
 */
function document_panel(array $o): void
{
    $form = $o['form'];
    $errors = $o['errors'] ?? [];
    $teacher = $o['role'] === ROLE_TEACHER;
    // T-11 side panel (159:12582 at 1440, 159:12616 at 390): 440 px from the right, header with Close, the fields
    // 16 apart, and Save draft / Send for review at the foot. Rendered open, so it works without script.
    $return = bs2_href($o['return']);
    echo '<dialog class="ui-dialog ui-sidepanel t11-panel" id="' . bs2_e($o['id']) . '" aria-labelledby="' . bs2_e($o['id']) . '-title" open data-bs2-modal data-bs2-return="' . bs2_e($return) . '">';
    echo '<form method="post" action="' . bs2_e($o['action']) . '" class="ui-sidepanel__form" enctype="multipart/form-data" novalidate data-doc-form data-bs2-guard>';
    echo '<div class="ui-sidepanel__head"><h2 class="ui-sidepanel__title" id="' . bs2_e($o['id']) . '-title">' . bs2_e($o['title']) . '</h2>'
        . '<a class="bs2-icon-btn bs2-icon-btn--plain" href="' . bs2_e($return) . '" aria-label="Close">' . bs2_icon_svg('close') . '</a></div>';
    echo '<div class="ui-sidepanel__body">';
    if ($errors !== []) {
        ui_alert(document_error_summary($errors));
    } elseif (($o['error'] ?? null) !== null) {
        ui_alert(['kind' => 'error', 'title' => 'Nothing was saved', 'text' => $o['error']]);
    }
    ui_csrf_input('csrf', $o['csrf'][1]);
    foreach ($o['hidden'] as $k => $v) {
        echo '<input type="hidden" name="' . bs2_e($k) . '" value="' . bs2_e((string) $v) . '">';
    }
    ui_field(['id' => 'title', 'label' => 'Title', 'required' => true, 'maxlength' => 120, 'value' => $form['title'], 'autocomplete' => 'off',
        'hint' => 'People see this title.', 'error' => $errors['title'] ?? '']);
    $types = [];
    foreach ($o['rules']['types'] as $key => $t) {
        if (!$teacher || !empty($t['teacher'])) {
            $types[$key] = $t['label'];
        }
    }
    ui_select(['id' => 'doc_type', 'name' => 'type', 'label' => 'Type', 'required' => true, 'placeholder' => 'Choose a type', 'options' => $types,
        'selected' => $form['type'] !== '' ? $form['type'] : null, 'error' => $errors['type'] ?? '']);
    document_file_field($o['rules'], $o['current'] ?? null, $errors['file'] ?? '');
    $audiences = $teacher ? DOCUMENT_TEACHER_AUDIENCES : array_intersect_key(DOCUMENT_AUDIENCES, array_flip(['students', 'families', 'classes', 'grades', 'school']));
    echo '<div data-doc-audience>';
    ui_select(['id' => 'audience', 'label' => 'For', 'required' => true, 'placeholder' => $teacher ? '' : 'Choose who it is for', 'options' => $audiences,
        'selected' => $form['audience'] !== '' ? $form['audience'] : ($teacher ? 'classes' : null), 'error' => $errors['audience'] ?? '']);
    echo '</div>';
    if ($teacher) {
        if (!empty($o['fixed_class'])) {
            echo '<input type="hidden" name="class" value="' . bs2_e($form['class']) . '">';
            ui_select(['id' => 'class-shown', 'name' => 'class-shown', 'label' => 'Class', 'options' => $o['classes'], 'selected' => $form['class'], 'disabled' => true,
                'hint' => 'The class stays. Add a new document for another class.']);
        } else {
            echo '<div data-doc-class-select>';
            ui_select(['id' => 'doc_class', 'name' => 'class', 'label' => 'Class', 'required' => true, 'placeholder' => count($o['classes']) > 1 ? 'Choose a class' : '', 'options' => $o['classes'],
                'selected' => $form['class'] !== '' ? $form['class'] : (count($o['classes']) === 1 ? (string) array_key_first($o['classes']) : null), 'error' => $errors['class'] ?? '']);
            echo '</div>';
        }
    } else {
        if ($o['classes'] !== []) {
            echo '<div data-doc-for="classes">';
            document_check_group('pick-classes', 'classes', 'Classes', $o['classes'], $form['classes'], $errors['classes'] ?? '');
            echo '</div>';
        }
        if ($o['grades'] !== []) {
            echo '<div data-doc-for="grades">';
            document_check_group('pick-grades', 'grades', 'Grades', $o['grades'], $form['grades'], $errors['grades'] ?? '');
            echo '</div>';
        }
    }
    if ($o['groups'] !== []) {
        echo '<div class="ui-stack" data-doc-for="students families"><p class="ui-field__label" id="students-label">Students</p>';
        if (isset($errors['students'])) {
            echo '<p class="ui-field__error">' . bs2_icon_svg('alert-triangle', null, 16) . '<span>' . bs2_e($errors['students']) . '</span></p>';
        }
        foreach ($o['groups'] as $class => $g) {
            if ($g['students'] !== []) {
                document_check_group('pick-students-' . $class, 'students', 'Students of ' . $g['label'], $g['students'], $form['students'], '', ['doc-class' => $class], true);
            }
        }
        echo '</div>';
    }
    document_radio_group('visibility', 'Who can see it', DOCUMENT_VISIBILITY, $form['visibility'] !== '' ? $form['visibility'] : null, $errors['visibility'] ?? '',
        $teacher ? '' : 'Families of chosen students always means only parents.');
    ui_textarea(['id' => 'summary', 'label' => 'Short text (optional)', 'maxlength' => 500, 'value' => $form['summary'], 'placeholder' => 'What is this document about?',
        'error' => $errors['summary'] ?? '']);
    echo '</div><div class="ui-sidepanel__actions">';
    foreach ($o['buttons'] as [$op, $label, $variant]) {
        echo '<button class="' . bs2_e(bs2_button_class(['variant' => $variant])) . '" type="submit" name="op" value="' . bs2_e($op) . '">' . bs2_button_inner(['label' => $label]) . '</button>';
    }
    echo '</div></form></dialog>';
}

/** "10 December 2026, 1:40 PM" in the school's time zone. */
function document_time_label(?string $utc, bool $withTime = true): string
{
    if ($utc === null) {
        return '';
    }
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(timetable_zone())->format($withTime ? 'j F Y, g:i A' : 'j F Y');
}

/** "10 Dec 2026" for lists. */
function document_day_label(string $utc): string
{
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(timetable_zone())->format('j M Y');
}
