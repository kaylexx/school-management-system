<?php
declare(strict_types=1);

/*
 * P-08 teacher record (frames 161:21937 at 1440, 161:22342 at 390): a teacher of reviewed lessons at
 * the principal's school. Any other id answers "not found". Cards as on the frame: Classes (current
 * assignments with students, lessons a week and the term average), Attendance to finish (lessons of the
 * newest reviewed week without saved marks), Contact and Account. Edit details, Help with sign-in (V2-11),
 * Employee ID, Department and Last signed in have no source yet and are left out or shown as Not available.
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
        // Only classes the panel lists (the subject's grade) can be cleared: an assignment of another grade is
        // not shown, so it is not sent, and must not end because of that.
        $cleared = array_values(array_filter($held, static fn(array $a): bool => !in_array((int) $a['class_id'], $posted['classes'], true)
            && academic_timetable_grade_matches($db, (int) $context['school'], (int) $a['class_id'], $panelSubject)));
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

// P-08 card Classes: the current assignments with students, weekly lessons and the term average.
$classRows = null;
if ($assignView !== null && ($assignView['state'] ?? '') !== 'no_year') {
    try {
        $classRows = principal_teacher_classes($db, $context, $mine);
    } catch (Throwable $error) {
        error_log('[principal] Teacher classes unavailable (' . get_class($error) . ').');
    }
}
$weekly = $classRows !== null ? array_sum(array_column($classRows, 'lessons')) : 0;
// Attendance to finish: this teacher's lessons of the newest reviewed week without a saved mark for every
// student (the rule of P-03 "Not recorded", principal_period_breakdown()).
$unfinished = null;
try {
    $newest = principal_periods($db, (int) $context['school'])[0] ?? null;
    $unfinished = [];
    if ($newest !== null) {
        $breakdown = principal_period_breakdown(principal_period_view($db, $context, $newest));
        $unfinished = array_reverse(array_values(array_filter($breakdown['missing'], static fn(array $m): bool => (int) ($m['lesson']['teacher_id'] ?? 0) === $id)));
    }
} catch (Throwable $error) {
    error_log('[principal] Teacher attendance unavailable (' . get_class($error) . ').');
    $unfinished = null;
}
$classCount = $classRows !== null && $classRows !== [] ? count(array_unique(array_column($classRows, 'class_id'))) : count($teacher['classes']);
$studentCount = $classRows !== null && $classRows !== []
    ? array_sum(array_map(static fn(array $c): int => $c['students'], array_values(array_column($classRows, null, 'class_id')))) : $teacher['students'];
$subjectNames = $classRows !== null && $classRows !== [] ? array_values(array_unique(array_column($classRows, 'subject_name'))) : array_map('bs2_subject_label', $teacher['subjects']);
$canAssign = $assignView !== null && ($assignView['state'] ?? '') !== 'no_year';
$na = '<span class="ui-text-muted">' . BS2_NOT_AVAILABLE . '</span>';

principal_page_start($context, $name, 'teacher', [
    'hidden' => true, 'css' => ['css/bs2-principal-record.css'],
    'alerts' => array_values(array_filter([($n = principal_flash()) !== null ? ['kind' => 'success', 'title' => $n] : null])),
    'breadcrumbs' => [['label' => 'Dashboard', 'href' => principal_url('dashboard')], ['label' => 'Teachers', 'href' => principal_url('teachers')], ['label' => $name, 'href' => null]],
]);
?>
<a class="ui-studentrec__back" href="<?= bs2_e(principal_back_href('teacher', principal_url('teachers'))) ?>"><?= bs2_icon_svg('chevron-left', null, 16) ?>Back</a>
<section class="ui-studentrec__summary p08-summary" aria-labelledby="teacher-title">
  <div class="ui-studentrec__head">
    <div class="ui-studentrec__identity"><span class="bs2-avatar" aria-hidden="true"><?= bs2_e(bs2_initials_text($name)) ?></span>
      <div><h1 class="ui-studentrec__title" id="teacher-title"><?= bs2_e($name) ?></h1><p class="ui-studentrec__sub"><?= bs2_e($subjectNames !== [] ? 'Teacher · ' . implode(', ', $subjectNames) : 'Teacher') ?></p></div></div>
    <?php ui_status($disabled ? ['kind' => 'neutral', 'label' => 'Turned off', 'icon' => 'info'] : ((int) $teacher['email_verified'] === 1 ? ['kind' => 'success', 'label' => 'Active'] : ['kind' => 'warning', 'label' => 'Not confirmed'])); ?>
  </div>
  <dl class="ui-studentrec__facts">
<?php foreach (['Employee ID' => null, 'Department' => null, 'Classes' => number_format($classCount), 'Students' => number_format($studentCount)] as $label => $value): ?>
    <div><dt><?= bs2_e($label) ?></dt><dd><?= $value === null ? $na : bs2_e($value) ?></dd></div>
<?php endforeach; ?>
  </dl>
</section>
<div class="ui-studentrec__cols p07-record p08-record">
  <div class="ui-studentrec__main">
    <section class="ui-studentrec__card" id="assignments" aria-labelledby="assignments-title">
      <h2 class="ui-studentrec__cardtitle" id="assignments-title">Classes</h2>
<?php if ($assignView === null || ($canAssign && $classRows === null)): ?>
      <?php ui_state(['kind' => 'error', 'heading_level' => 3, 'title' => 'Classes not available', 'text' => 'Try again in a few minutes.']); ?>
<?php elseif (!$canAssign): ?>
      <?php ui_state(['kind' => 'unavailable', 'heading_level' => 3, 'title' => 'The school year is not set up yet', 'text' => 'Assignments start when the district office sets up the year.']); ?>
<?php elseif ($classRows === []): ?>
      <?php ui_state(['kind' => 'empty', 'heading_level' => 3, 'title' => 'No subjects and classes yet', 'text' => 'Assign this teacher to the subjects and classes they teach.']); ?>
<?php else: ?>
      <div class="ui-worktable p08-classes" role="table" aria-label="Classes of <?= bs2_e($name) ?>">
        <div role="rowgroup"><div class="ui-worktable__row ui-worktable__head" role="row"><span role="columnheader">Class</span><span role="columnheader" class="ui-num">Students</span><span role="columnheader" class="ui-num">Lessons a week</span><span role="columnheader" class="ui-num">Average</span></div></div>
        <div role="rowgroup">
<?php foreach ($classRows as $c): ?>
          <div class="ui-worktable__row" role="row">
            <span role="rowheader" class="ui-worktable__name"><strong><?= bs2_e('Class ' . $c['class_name']) ?></strong><small><?= bs2_e($c['subject_name']) ?></small></span>
            <span role="cell" class="ui-num"><?= bs2_e(number_format($c['students'])) ?></span>
            <span role="cell" class="ui-num"><?= bs2_e(number_format($c['lessons'])) ?></span>
            <span role="cell" class="ui-num p08-average"><?= $c['average'] !== null ? bs2_e(number_format($c['average']) . '%') : '<span class="ui-text-muted">Not graded</span>' ?></span>
          </div>
<?php endforeach; ?>
        </div>
      </div>
      <ul class="ui-workcards p08-classcards" aria-label="Classes of <?= bs2_e($name) ?>">
<?php foreach ($classRows as $c):
        $detail = implode(' · ', array_filter([$c['students'] . ($c['students'] === 1 ? ' student' : ' students'), $c['lessons'] . ($c['lessons'] === 1 ? ' lesson a week' : ' lessons a week'),
            $c['average'] !== null ? number_format($c['average']) . '% average' : 'not graded yet'])); ?>
        <li><a class="ui-workcards__link" href="<?= bs2_e(principal_url('schedule', ['view' => 'class', 'id' => $c['class_id']])) ?>">
          <span class="ui-workcards__text"><strong><?= bs2_e('Class ' . $c['class_name']) ?></strong><span><?= bs2_e($detail) ?></span></span>
          <span class="ui-list__chevron"><?= bs2_icon_svg('chevron-right', null, 16) ?></span>
        </a></li>
<?php endforeach; ?>
      </ul>
<?php endif; ?>
<?php if ($canAssign): ?>
      <div class="ui-card__foot"><?php ui_link_button(['label' => 'Change subjects and classes', 'variant' => 'secondary', 'href' => principal_url('teacher', ['id' => $id, 'assign' => 1]) . '#assign-dialog']); ?></div>
<?php endif; ?>
    </section>
    <section class="ui-studentrec__card" id="unfinished" aria-labelledby="unfinished-title">
      <h2 class="ui-studentrec__cardtitle" id="unfinished-title">Attendance to finish</h2>
<?php if ($unfinished === null): ?>
      <p class="ui-studentrec__muted">Attendance is not available now. Try again in a few minutes.</p>
<?php elseif ($unfinished === []): ?>
      <p class="ui-studentrec__muted"><?= $newest === null ? 'Attendance appears after the district office reviews a week.' : 'Every lesson of the last reviewed week has saved marks.' ?></p>
<?php else: ?>
      <ul class="ui-studentrec__lessons p08-unfinished">
<?php foreach ($unfinished as $entry): $l = $entry['lesson']; $n = (int) $entry['count']; ?>
        <li><a href="<?= bs2_e(principal_url('lesson', ['session' => $l['session_id']])) ?>">
          <span class="ui-studentrec__lesson"><strong><?= bs2_e(bs2_class_label((string) $l['class_ref']) . ' · ' . $l['period']) ?></strong><span><?= bs2_e((new DateTimeImmutable($l['school_day']))->format('l j F') . ' · ' . $n . ($n === 1 ? ' student' : ' students') . ' without a mark') ?></span></span>
          <span class="p08-missing"><?= bs2_icon_svg('minus-circle', null, 16) ?><?= number_format($n) ?> missing</span>
          <span class="ui-list__chevron"><?= bs2_icon_svg('chevron-right', null, 16) ?></span>
        </a></li>
<?php endforeach; ?>
      </ul>
<?php endif; ?>
    </section>
  </div>
  <div class="ui-studentrec__aside">
    <section class="ui-studentrec__card" id="contact" aria-labelledby="contact-title">
      <h2 class="ui-studentrec__cardtitle" id="contact-title">Contact</h2>
      <?php ui_facts(['Email' => (string) $teacher['email'] !== '' ? $teacher['email'] : null, 'Phone' => $teacher['phone']], 'p07-facts p08-contact'); ?>
    </section>
    <section class="ui-studentrec__card" id="account" aria-labelledby="account-title">
      <h2 class="ui-studentrec__cardtitle" id="account-title">Account</h2>
      <p class="ui-studentrec__muted">Turning off keeps all records</p>
      <?php ui_facts(['Status' => $disabled ? 'Turned off' : ((int) $teacher['email_verified'] === 1 ? 'Active' : 'Not confirmed'), 'Last signed in' => null], 'p07-facts'); ?>
      <div class="ui-card__foot"><?php ui_link_button($disabled
          ? ['href' => principal_url('teacher', ['id' => $id, 'status' => 'on']) . '#status-dialog', 'label' => 'Turn on account', 'variant' => 'secondary']
          : ['href' => principal_url('teacher', ['id' => $id, 'status' => 'off']) . '#status-dialog', 'label' => 'Turn off account', 'variant' => 'secondary']); ?></div>
    </section>
  </div>
</div>
<?php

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
            'return' => $here . '#assignments', 'text' => $name . ' loses access after the last day']);
        echo '<form method="post" action="' . bs2_e($here) . '" class="ui-stack p08-end">';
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
        ui_button(['label' => 'End assignment', 'variant' => 'primary']);
        echo '</div></form>';
        ui_dialog_end();
    } else {
        // The side panel of the Notes (161:22747): header, body, actions. The subject select is a GET form
        // of its own; the class checkboxes and From belong to the save form through their form attribute.
        $back = $here . '#assignments';
        $toSave = static fn(string $html): string => str_replace(['<input class="ui-check__input"', '<input class="ui-field__control"'],
            ['<input form="assign-save" class="ui-check__input"', '<input form="assign-save" class="ui-field__control"'], $html);
        echo '<dialog class="ui-dialog ui-sidepanel p08-assign" id="assign-dialog" aria-labelledby="assign-dialog-title" open data-bs2-modal data-bs2-return="' . bs2_e(bs2_href($back)) . '">';
        echo '<div class="ui-sidepanel__form">';
        echo '<div class="ui-sidepanel__head"><h2 class="ui-sidepanel__title" id="assign-dialog-title">Subjects and classes</h2>'
            . '<a class="bs2-icon-btn bs2-icon-btn--plain" href="' . bs2_e(bs2_href($back)) . '" aria-label="Close">' . bs2_icon_svg('close') . '</a></div>';
        echo '<div class="ui-sidepanel__body">';
        if (isset($assignErrors['form'])) {
            ui_alert(['kind' => 'error', 'title' => 'Assignments not saved', 'text' => $assignErrors['form']]);
        }
        ui_facts(['Teacher' => $name]);
        if ($subject === null) {
            ui_state(['kind' => 'empty', 'heading_level' => 3, 'title' => 'No subjects yet', 'text' => 'Subjects appear here when the school\'s subject list names their grade.']);
        } else {
            // Choosing the subject reloads the classes of its grade (the select applies at once with script).
            echo '<form method="get" action="' . bs2_e(principal_url('teacher')) . '#assign-dialog" data-bs2-autosubmit class="p08-assign__subject">';
            echo '<input type="hidden" name="id" value="' . (int) $id . '"><input type="hidden" name="assign" value="1">';
            ui_select(['id' => 'subject', 'name' => 'subject', 'label' => 'Subject', 'selected' => $panelSubject,
                'options' => array_combine($subjectIds, array_map(static fn(array $s): string => $s['subject_name'], $subjects))]);
            ui_button(['label' => 'Show classes', 'variant' => 'secondary']);
            echo '</form>';
            $heldBy = [];
            foreach ($assignView['assignments'] as $a) {
                if ((int) $a['subject_id'] === $panelSubject) {
                    $heldBy[(int) $a['class_id']] = $a;
                }
            }
            $classes = array_values(array_filter($assignView['classes'], static fn(array $c): bool => (int) $c['grade_id'] === (int) $subject['catalogue_grade_id']));
            ob_start();
            echo '<fieldset class="ui-check-group p08-assign__classes"><legend class="ui-field__label">Classes</legend>';
            if ($classes === []) {
                echo '<p class="ui-text-muted">No classes of this grade in the school year.</p>';
            }
            $chosen = $_SERVER['REQUEST_METHOD'] === 'POST' ? $posted['classes'] : null;
            foreach ($classes as $c) {
                $owner = $heldBy[(int) $c['class_id']] ?? null;
                $own = $owner !== null && (int) $owner['teacher_id'] === $id;
                // "New" is text in the description (Accessibility); a class held by another teacher says so.
                ui_checkbox(['id' => 'class-' . (int) $c['class_id'], 'name' => 'classes[]', 'value' => (string) $c['class_id'], 'label' => 'Class ' . $c['class_name'],
                    'checked' => $chosen !== null ? in_array((int) $c['class_id'], $chosen, true) : $own,
                    'disabled' => $owner !== null && !$own,
                    'description' => $owner === null ? 'New' : ($own ? '' : 'Taught by ' . $owner['teacher_name'])]);
            }
            echo '</fieldset>';
            ui_field(['id' => 'from', 'name' => 'from', 'label' => 'From', 'required' => true,
                'value' => $posted['from'] ?: (new DateTimeImmutable(timetable_today()))->format('m/d/Y')]);
            echo $toSave((string) ob_get_clean());
            ui_alert(['kind' => 'info', 'title' => 'The teacher gets access', 'text' => 'Attendance, grades, roster and documents of these classes, for ' . $subject['subject_name'] . '.']);
        }
        echo '</div>';
        echo '<form method="post" action="' . bs2_e($here) . '" id="assign-save" class="ui-sidepanel__actions">';
        if ($subject !== null) {
            $hidden();
        }
        ui_link_button(['href' => $back, 'label' => 'Cancel', 'variant' => 'secondary']);
        if ($subject !== null) {
            ui_button(['label' => 'Save']);
        }
        echo '</form></div>';
        ui_dialog_end();
    }
}

if ($statusAsk !== null) {
    $off = $statusAsk === 'off';
    ui_dialog_start(['id' => 'status-dialog', 'title' => $off ? 'Turn off this account?' : 'Turn on this account?', 'return' => $here . '#account-title',
        'text' => $off ? $name . ' can no longer sign in. ' . ($weekly > 0 ? ($weekly === 1 ? '1 lesson a week still needs a teacher.' : $weekly . ' lessons a week still need a teacher.') : 'Records stay.') : $name . ' can sign in again. Turn the account on only when the return is approved.']);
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

principal_page_end();
