<?php
declare(strict_types=1);

/*
 * P-08 teacher record (frames 161:21937 at 1440, 161:22342 at 390): a teacher of reviewed lessons at
 * the principal's school, with those lessons. Any other id answers "not found".
 * Account: Turn off and Turn on (?status=off|on) through Codex's principal_change_school_teacher_status()
 * (7dab71b). It is refused unless the verified staffing is this school's alone and no lesson is ahead
 * elsewhere; the district office handles the rest. Reasons: Left the school, Teaching duty ended, Approved hold.
 * V2-08 (P-08 update "Teachers, subjects and classes"): the card Subjects and classes with the panel
 * ?assign=1&subject=<id> (subject, classes, from which day). Clearing a class asks for the last day in
 * the dialog "End <subject> in Class <name>?" before anything is saved (portal/lib/principal_timetable.php).
 */

require_once dirname(__DIR__, 3) . '/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_directory.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_attendance.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_timetable.php';
require_once dirname(__DIR__, 3) . '/portal/lib/admin_accounts.php';

principal_precheck();
$context = principal_context(require_role(ROLE_PRINCIPAL));
$id = auth_positive_id($_GET['id'] ?? null);
$teacher = null;
try {
    $teacher = $id !== null ? principal_teacher($context['db'], $context, $id) : null;
} catch (SchoolScopeDenied) {
    $teacher = null;
} catch (Throwable $error) {
    error_log('[principal] Teacher record unavailable (' . get_class($error) . ').');
    http_response_code(503);
    principal_page_start($context, 'Teacher', 'teacher');
    shell_state(['kind' => 'error', 'title' => 'This record is temporarily unavailable', 'text' => 'Try again later.']);
    principal_page_end();
    exit;
}
if ($teacher === null) {
    http_response_code(404);
    principal_page_start($context, 'Teacher not found', 'teacher');
    shell_state(['kind' => 'not_found', 'title' => 'This teacher is not available', 'text' => 'The teacher has no reviewed lesson at your school.',
        'action' => ['href' => principal_url('teachers'), 'label' => 'Back to teachers']]);
    principal_page_end();
    exit;
}

$name = principal_person_name($teacher['first_name'], $teacher['last_name']);
$db = $context['db'];
$here = principal_url('teacher', ['id' => $id]);
$panelSubject = auth_positive_id($_GET['subject'] ?? ($_POST['subject'] ?? null));
$assignPanel = isset($_GET['assign']) || $_SERVER['REQUEST_METHOD'] === 'POST';
$assignErrors = [];
$ending = null; // [assignment ids, class names] while the end dialog asks for the last day
$posted = ['classes' => [], 'from' => null, 'last_day' => null];
$disabled = (int) ($teacher['account_disabled'] ?? 0) === 1;
$statusAsk = in_array($_GET['status'] ?? null, ['off', 'on'], true) ? $_GET['status'] : null;
$statusError = null;
$reasons = ['left_school' => 'Left the school', 'duty_ended' => 'Teaching duty ended', 'approved_hold' => 'Approved hold'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? null) === 'teacher-status') {
    $assignPanel = false;
    $turnOff = ($_POST['turn'] ?? null) === 'off';
    $statusAsk = $turnOff ? 'off' : 'on';
    $reason = $turnOff ? (is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '') : 'approved_restore';
    if (!principal_csrf_valid('teacher-status', $_POST['csrf'] ?? null)) {
        http_response_code(400);
        $statusError = 'This form has expired. Repeat the change.';
    } elseif ($turnOff === $disabled) {
        http_response_code(409);
        $statusError = $disabled ? 'This account is already turned off.' : 'This account is already on.';
    } elseif ($turnOff && !isset($reasons[$reason])) {
        http_response_code(422);
        $statusError = 'Choose why the account is turned off.';
    } else {
        try {
            principal_change_school_teacher_status($db, (int) $context['viewer']['userID'], (int) ($_SESSION['auth_epoch'] ?? -1), $id, $turnOff, $reason);
            principal_redirect($here . '#account-title', $turnOff ? 'Account turned off. ' . $name . ' can no longer sign in.' : 'Account turned on. ' . $name . ' can sign in again.');
        } catch (SchoolStateConflict $error) {
            http_response_code(409);
            $statusError = $error->getMessage();
        } catch (SchoolScopeDenied) {
            http_response_code(403);
            $statusError = 'You can change this account only while the teacher works at your school alone and has no lessons at another school. Otherwise the district office changes it.';
        } catch (Throwable $error) {
            error_log('[principal] Teacher status not changed (' . get_class($error) . ').');
            http_response_code(503);
            $statusError = 'Nothing was changed. Try again in a few minutes.';
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? null) !== 'assignments' || !principal_csrf_valid('assignments', $_POST['csrf'] ?? null) || $panelSubject === null) {
        http_response_code(400);
        principal_page_start($context, $name, 'teacher');
        shell_state(['kind' => 'error', 'title' => 'This form has expired', 'text' => 'Open the teacher record again and repeat the change.']);
        principal_page_end();
        exit;
    }
    $posted['classes'] = array_values(array_filter(array_map(static fn($c): ?int => auth_positive_id($c), is_array($_POST['classes'] ?? null) ? $_POST['classes'] : [])));
    $posted['from'] = is_string($_POST['from'] ?? null) ? $_POST['from'] : '';
    $posted['last_day'] = is_string($_POST['last_day'] ?? null) ? $_POST['last_day'] : null;
    $version = (int) ($_POST['version'] ?? -1);
    try {
        $today = timetable_today();
        $held = array_values(array_filter(timetable_assignments($db, (int) $context['school'], $today, $id),
            static fn(array $a): bool => (int) $a['subject_id'] === $panelSubject));
        $cleared = array_values(array_filter($held, static fn(array $a): bool => !in_array((int) $a['class_id'], $posted['classes'], true)));
        if ($cleared !== [] && $posted['last_day'] === null) {
            // Saving asks again when access ends for a class.
            $ending = $cleared;
        } else {
            if ($cleared !== []) {
                timetable_end_assignments($db, $context, array_map(static fn(array $a): int => (int) $a['assignment_id'], $cleared), $posted['last_day'], $version);
                $version = timetable_version($db, (int) $context['school']);
            }
            $result = timetable_assign($db, $context, $id, $panelSubject, $posted['classes'], $posted['from'], $version);
            $subjectName = (string) school_query($db, 'SELECT subject_name FROM academic_subject_catalogue WHERE subject_id=?', [$panelSubject])->fetchColumn();
            principal_redirect($here . '#assignments', 'Assignments saved. ' . $name . ' teaches ' . $subjectName . ' in '
                . ($result['classes'] === 1 ? '1 class' : $result['classes'] . ' classes')
                . ($result['added'] > 0 ? ' from ' . (new DateTimeImmutable(timetable_input_day($posted['from'], '')))->format('j F') : '') . '.');
        }
    } catch (InvalidArgumentException $error) {
        http_response_code(422);
        $assignErrors['form'] = $error->getMessage();
    } catch (TimetableConflict $error) {
        http_response_code(409);
        $assignErrors['form'] = $error->getMessage();
    } catch (SchoolScopeDenied) {
        http_response_code(403);
        $assignErrors['form'] = 'This change is not available to you.';
    } catch (Throwable $error) {
        error_log('[principal] Assignment change failed (' . get_class($error) . ').');
        http_response_code(503);
        $assignErrors['form'] = 'Nothing was changed. Try again in a few minutes.';
    }
}

// The teacher's assignments and what the panel offers (current school year only).
$assignView = null;
try {
    $assignView = timetable_view($db, $context);
} catch (Throwable $error) {
    error_log('[principal] Assignments unavailable (' . get_class($error) . ').');
}
$mine = $assignView !== null && isset($assignView['assignments'])
    ? array_values(array_filter($assignView['assignments'], static fn(array $a): bool => (int) $a['teacher_id'] === $id)) : [];

principal_page_start($context, $name, 'teacher', [
    'hidden' => true,
    'alerts' => array_values(array_filter([($n = principal_flash()) !== null ? ['kind' => 'success', 'title' => $n] : null])),
    'breadcrumbs' => [['label' => 'Dashboard', 'href' => principal_url('dashboard')], ['label' => 'Teachers', 'href' => principal_url('teachers')], ['label' => $name, 'href' => null]],
]);
ui_card_start(['class' => 'ui-record']);
?>
<div class="ui-record__top">
  <div class="ui-identity">
    <span class="bs2-avatar" aria-hidden="true"><?= bs2_e(bs2_initials_text($name)) ?></span>
    <span class="ui-identity__text">
      <h1 class="ui-record__title"><?= bs2_e($name) ?></h1>
      <span class="ui-record__sub"><?= bs2_e($teacher['subjects'] !== [] ? 'Teacher · ' . implode(', ', array_map('bs2_subject_label', $teacher['subjects'])) : 'Teacher') ?></span>
    </span>
  </div>
  <?php ui_status($disabled ? ['kind' => 'neutral', 'label' => 'Turned off'] : ((int) $teacher['email_verified'] === 1 ? ['kind' => 'success', 'label' => 'Active'] : ['kind' => 'warning', 'label' => 'Not confirmed'])); ?>
</div>
<?php
ui_facts(['Employee ID' => null, 'Classes' => $teacher['classes'] !== [] ? implode(', ', array_map('bs2_class_name', $teacher['classes'])) : 'None yet', 'Students' => number_format($teacher['students']),
    'Email' => (string) $teacher['email'] !== '' ? $teacher['email'] : null], 'ui-facts--row');
ui_card_end();

// V2-08: Subjects and classes (P-08 update).
ui_card_start(['title' => 'Subjects and classes', 'id' => 'assignments', 'sub' => 'Access to attendance, grades, roster and documents of these classes',
    'aside' => $assignView !== null && ($assignView['state'] ?? '') !== 'no_year' ? static function () use ($id): void {
        ui_link_button(['label' => 'Change subjects and classes', 'variant' => 'secondary', 'href' => principal_url('teacher', ['id' => $id, 'assign' => 1]) . '#assign-dialog']);
    } : null]);
if ($assignView === null) {
    ui_state(['kind' => 'error', 'heading_level' => 3, 'title' => 'Assignments not available', 'text' => 'Try again in a few minutes.']);
} elseif ($assignView['state'] === 'no_year') {
    ui_state(['kind' => 'unavailable', 'heading_level' => 3, 'title' => 'The school year is not set up yet', 'text' => 'Assignments start when the district office sets up the year.']);
} elseif ($mine === []) {
    ui_state(['kind' => 'empty', 'heading_level' => 3, 'title' => 'No subjects and classes yet', 'text' => 'Assign this teacher to the subjects and classes they teach.']);
} else {
    echo '<ul class="ui-list">';
    foreach ($mine as $a) {
        ui_list_row(['title' => $a['subject_name'] . ' · Class ' . $a['class_name'],
            'detail' => 'From ' . (new DateTimeImmutable($a['first_day']))->format('j F Y') . ($a['last_day'] !== null ? ' to ' . (new DateTimeImmutable($a['last_day']))->format('j F Y') : '')]);
    }
    echo '</ul>';
}
ui_card_end();

if ($assignPanel && $assignView !== null && ($assignView['state'] ?? '') !== 'no_year') {
    $subjects = $assignView['subjects'];
    $subjectIds = array_map(static fn(array $s): int => (int) $s['subject_id'], $subjects);
    if ($panelSubject === null || !in_array($panelSubject, $subjectIds, true)) {
        $panelSubject = $mine !== [] && in_array((int) $mine[0]['subject_id'], $subjectIds, true) ? (int) $mine[0]['subject_id'] : ($subjectIds[0] ?? null);
    }
    $subject = null;
    foreach ($subjects as $s) {
        if ((int) $s['subject_id'] === $panelSubject) {
            $subject = $s;
        }
    }
    $hidden = static function () use ($assignView, $panelSubject): void {
        ui_csrf_input('csrf', principal_csrf_token('assignments'));
        echo '<input type="hidden" name="action" value="assignments"><input type="hidden" name="version" value="' . (int) $assignView['version'] . '">'
            . '<input type="hidden" name="subject" value="' . (int) $panelSubject . '">';
    };
    if ($ending !== null && $subject !== null) {
        $classNames = array_map(static fn(array $a): string => 'Class ' . $a['class_name'], $ending);
        $lessons = timetable_lessons_of($db, (int) $context['school'], array_map(static fn(array $a): int => (int) $a['assignment_id'], $ending), timetable_today());
        ui_dialog_start(['id' => 'assign-dialog', 'title' => 'End ' . $subject['subject_name'] . ' in ' . (count($classNames) === 1 ? $classNames[0] : count($classNames) . ' classes') . '?',
            'return' => $here . '#assignments', 'text' => $name . ' loses access to ' . implode(', ', $classNames) . ' after the last day.']);
        echo '<form method="post" action="' . bs2_e($here) . '" class="ui-stack">';
        $hidden();
        foreach ($posted['classes'] as $c) {
            echo '<input type="hidden" name="classes[]" value="' . (int) $c . '">';
        }
        echo '<input type="hidden" name="from" value="' . bs2_e((string) $posted['from']) . '">';
        ui_field(['id' => 'last_day', 'name' => 'last_day', 'label' => 'Last day', 'hint' => 'MM/DD/YYYY', 'required' => true, 'value' => (new DateTimeImmutable(timetable_today()))->format('m/d/Y')]);
        ui_alert(['kind' => $lessons > 0 ? 'warning' : 'info', 'title' => $lessons === 1 ? '1 lesson a week needs another teacher' : ($lessons > 0 ? $lessons . ' lessons a week need another teacher' : 'No weekly lessons are affected'),
            'text' => 'Saved marks and grades stay.']);
        echo '<div class="ui-dialog__actions">';
        ui_link_button(['href' => principal_url('teacher', ['id' => $id, 'assign' => 1, 'subject' => $panelSubject]) . '#assign-dialog', 'label' => 'Keep assignment', 'variant' => 'secondary']);
        ui_button(['label' => 'End assignment', 'variant' => 'danger']);
        echo '</div></form>';
        ui_dialog_end();
    } else {
        ui_dialog_start(['id' => 'assign-dialog', 'title' => 'Subjects and classes', 'return' => $here . '#assignments']);
        if (isset($assignErrors['form'])) {
            ui_alert(['kind' => 'error', 'title' => 'Assignments not saved', 'text' => $assignErrors['form']]);
        }
        ui_facts(['Teacher' => $name]);
        if ($subject === null) {
            ui_state(['kind' => 'empty', 'heading_level' => 3, 'title' => 'No subjects yet', 'text' => 'Subjects appear here when the school\'s subject list names their grade.']);
        } else {
            // Choosing the subject reloads the classes of its grade (a GET form; the select applies at once with script).
            echo '<form method="get" action="' . bs2_e(principal_url('teacher')) . '#assign-dialog" data-bs2-autosubmit class="ui-filters">';
            echo '<input type="hidden" name="id" value="' . (int) $id . '"><input type="hidden" name="assign" value="1"><div class="ui-filters__select">';
            ui_select(['id' => 'subject', 'name' => 'subject', 'label' => 'Subject', 'selected' => $panelSubject,
                'options' => array_combine($subjectIds, array_map(static fn(array $s): string => $s['subject_name'], $subjects))]);
            echo '</div>';
            ui_button(['label' => 'Show classes', 'variant' => 'secondary']);
            echo '</form>';
            $heldBy = [];
            foreach ($assignView['assignments'] as $a) {
                if ((int) $a['subject_id'] === $panelSubject) {
                    $heldBy[(int) $a['class_id']] = $a;
                }
            }
            $classes = array_values(array_filter($assignView['classes'], static fn(array $c): bool => (int) $c['grade_id'] === (int) $subject['catalogue_grade_id']));
            echo '<form method="post" action="' . bs2_e($here) . '" class="ui-stack">';
            $hidden();
            echo '<fieldset class="ui-stack ui-check-group"><legend class="ui-field__label">Classes</legend>';
            if ($classes === []) {
                echo '<p class="ui-text-muted">No classes of this grade in the school year.</p>';
            }
            $chosen = $_SERVER['REQUEST_METHOD'] === 'POST' ? $posted['classes'] : null;
            foreach ($classes as $c) {
                $owner = $heldBy[(int) $c['class_id']] ?? null;
                $own = $owner !== null && (int) $owner['teacher_id'] === $id;
                ui_checkbox(['id' => 'class-' . (int) $c['class_id'], 'name' => 'classes[]', 'value' => (string) $c['class_id'], 'label' => 'Class ' . $c['class_name'],
                    'checked' => $chosen !== null ? in_array((int) $c['class_id'], $chosen, true) : $own,
                    'disabled' => $owner !== null && !$own,
                    'description' => $owner === null ? 'New · ' . (int) $c['students'] . ' students'
                        : ($own ? 'Since ' . (new DateTimeImmutable($owner['first_day']))->format('j F Y') : 'Taught by ' . $owner['teacher_name'])]);
            }
            echo '</fieldset>';
            ui_field(['id' => 'from', 'name' => 'from', 'label' => 'From', 'hint' => 'MM/DD/YYYY. Applies to new classes.', 'required' => true,
                'value' => $posted['from'] ?: (new DateTimeImmutable(timetable_today()))->format('m/d/Y')]);
            ui_alert(['kind' => 'info', 'title' => 'The teacher gets access', 'text' => 'Attendance, grades, roster and documents of these classes, for ' . $subject['subject_name'] . '.']);
            echo '<div class="ui-dialog__actions">';
            ui_link_button(['href' => $here . '#assignments', 'label' => 'Cancel', 'variant' => 'secondary']);
            ui_button(['label' => 'Save']);
            echo '</div></form>';
        }
        ui_dialog_end();
    }
}

// Account (Codex's principal-scoped staff service).
ui_card_start(['title' => 'Account', 'id' => 'account', 'aside' => static fn() => ui_status($disabled ? ['kind' => 'neutral', 'label' => 'Turned off'] : ['kind' => 'success', 'label' => 'Active'])]);
echo '<p class="ui-text-muted">' . bs2_e($disabled ? 'The account is turned off. Records stay.' : 'Turn the account off when the teacher leaves the school or stops teaching here. Records stay.') . '</p>';
echo '<div class="ui-card__foot">';
ui_link_button($disabled
    ? ['href' => principal_url('teacher', ['id' => $id, 'status' => 'on']) . '#status-dialog', 'label' => 'Turn on account', 'variant' => 'secondary']
    : ['href' => principal_url('teacher', ['id' => $id, 'status' => 'off']) . '#status-dialog', 'label' => 'Turn off account', 'variant' => 'secondary']);
echo '</div>';
ui_card_end();
if ($statusAsk !== null) {
    $off = $statusAsk === 'off';
    ui_dialog_start(['id' => 'status-dialog', 'title' => $off ? 'Turn off this account?' : 'Turn on this account?', 'return' => $here . '#account-title',
        'text' => $off ? $name . ' can no longer sign in. Records stay.' : $name . ' can sign in again. Turn the account on only when the return is approved.']);
    if ($statusError !== null) {
        ui_alert(['kind' => 'error', 'title' => 'Nothing was changed', 'text' => $statusError]);
    }
    echo '<form method="post" action="' . bs2_e($here) . '" class="ui-stack" novalidate>';
    ui_csrf_input('csrf', principal_csrf_token('teacher-status'));
    echo '<input type="hidden" name="action" value="teacher-status"><input type="hidden" name="turn" value="' . ($off ? 'off' : 'on') . '">';
    if ($off) {
        ui_select(['id' => 'reason', 'label' => 'Reason', 'required' => true, 'options' => ['' => 'Choose a reason'] + $reasons,
            'selected' => is_string($_POST['reason'] ?? null) ? $_POST['reason'] : null]);
    }
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => $here . '#account-title', 'label' => $off ? 'Keep account' : 'Keep turned off', 'variant' => 'secondary']);
    ui_button(['label' => $off ? 'Turn off account' : 'Turn on account', 'variant' => $off ? 'danger' : 'primary']);
    echo '</div></form>';
    ui_dialog_end();
}

ui_card_start(['title' => 'Reviewed lessons', 'id' => 'lessons', 'sub' => 'The newest 20 lessons at ' . $context['school_name']]);
if ($teacher['lessons'] === []) {
    ui_state(['kind' => 'empty', 'heading_level' => 3, 'title' => 'No reviewed lessons yet', 'text' => 'Lessons appear here after they are planned and reviewed for this school.']);
} else {
?>
<div class="ui-table-wrap">
  <table class="ui-table ui-table--stack">
    <caption class="bs2-visually-hidden">Lessons of <?= bs2_e($name) ?></caption>
    <thead><tr><th scope="col">Lesson</th><th scope="col">School day</th><th scope="col" class="ui-num">Students</th><th scope="col">Marks</th></tr></thead>
    <tbody>
<?php foreach ($teacher['lessons'] as $l): ?>
      <tr>
        <th scope="row"><a href="<?= bs2_e(principal_url('lesson', ['session' => $l['session_id']])) ?>"><?= bs2_e(bs2_class_label($l['class_ref']) . ' · ' . $l['lesson_label'] . ', ' . $l['period_label']) ?></a></th>
        <td data-label="School day"><?= bs2_e(principal_day_label($l['school_day'])) ?></td>
        <td class="ui-num" data-label="Students"><?= bs2_e(number_format((int) $l['students'])) ?></td>
        <td data-label="Marks"><?php ui_status(match ($l['head']) {
            'finalized', 'correction' => ['kind' => 'success', 'label' => 'Saved'],
            'draft' => ['kind' => 'warning', 'label' => 'Draft'],
            default => ['kind' => 'neutral', 'label' => 'Not recorded'],
        }); ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php
}
ui_card_end();
principal_page_end();
