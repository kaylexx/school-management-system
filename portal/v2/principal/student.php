<?php
declare(strict_types=1);

/*
 * P-07 student record (frames 159:37096 at 1440, 159:37479 at 390). Only a student with a current
 * verified placement at the principal's school opens; any other id answers "not found".
 * Summary as in the frame: Attendance (the newest reviewed week; the lessons not Present), Grades this term
 * (approved grade work, report_results()), Family (links as on P-09), Class and Account.
 * Deferred, recorded in the handoff: Edit details, Change class (UD-01), Help with sign-in (V2-11), the
 * Attendance, Grades and Family tabs. Kept beyond the frame: Turn off account and Write to the family.
 * Account: Turn off and Turn on (?status=off|on) through Codex's principal_change_school_student_status();
 * a reason is required by that service (Left the school, Approved hold; Approved return to turn on).
 * Turning off ends the student's sessions; records stay.
 */

require_once dirname(__DIR__, 3) . '/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_directory.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_attendance.php';
require_once dirname(__DIR__, 3) . '/portal/lib/admin_accounts.php';

principal_precheck();
$context = principal_context(require_role(ROLE_PRINCIPAL));
$id = auth_positive_id($_GET['id'] ?? null);
$student = null;
try {
    $student = $id !== null ? principal_student($context['db'], $context, $id) : null;
} catch (SchoolScopeDenied) {
    $student = null;
} catch (Throwable $error) {
    error_log('[principal] Student record unavailable (' . get_class($error) . ').');
    http_response_code(503);
    principal_page_start($context, 'Student', 'student');
    shell_state(['kind' => 'error', 'title' => 'This record is temporarily unavailable', 'text' => 'Try again later.']);
    principal_page_end();
    exit;
}
if ($student === null) {
    http_response_code(404);
    principal_page_start($context, 'Student not found', 'student');
    shell_state(['kind' => 'not_found', 'title' => 'This student is not available', 'text' => 'The student is not placed at your school.',
        'action' => ['href' => principal_url('students'), 'label' => 'Back to students']]);
    principal_page_end();
    exit;
}

$name = principal_person_name($student['first_name'], $student['last_name']);
$disabled = (int) $student['account_disabled'] === 1;
$statusAsk = in_array($_GET['status'] ?? null, ['off', 'on'], true) ? $_GET['status'] : null;
$statusError = null;
$reasons = ['left_school' => 'Left the school', 'approved_hold' => 'Approved hold'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $turnOff = ($_POST['turn'] ?? null) === 'off';
    $statusAsk = $turnOff ? 'off' : 'on';
    $reason = $turnOff ? (is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '') : 'approved_restore';
    if (($_POST['action'] ?? null) !== 'student-status' || !principal_csrf_valid('student-status', $_POST['csrf'] ?? null)) {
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
            principal_change_school_student_status($context['db'], (int) $context['viewer']['userID'], (int) ($_SESSION['auth_epoch'] ?? -1), (int) $student['student_id'], $turnOff, $reason);
            principal_redirect(principal_url('student', ['id' => $student['student_id']]) . '#account-title',
                $turnOff ? $name . ' can no longer sign in. Records stay.' : $name . ' can sign in again.');
        } catch (SchoolStateConflict $error) {
            http_response_code(409);
            $statusError = $error->getMessage();
        } catch (SchoolScopeDenied) {
            http_response_code(403);
            $statusError = 'You cannot change this account now. Sign in again, or ask the district office.';
        } catch (Throwable $error) {
            error_log('[principal] Student status not changed (' . get_class($error) . ').');
            http_response_code(503);
            $statusError = 'Nothing was changed. Try again in a few minutes.';
        }
    }
}
$lessons = $student['lessons'];
$counts = ['present' => 0, 'late' => 0, 'absent' => 0];
foreach ((array) $lessons as $l) {
    if ($l['mark'] !== null) {
        ++$counts[$l['mark']];
    }
}
$classLabel = $student['class_name'] !== null ? 'Class ' . $student['class_name'] : ($student['class_ref'] !== null ? bs2_class_label($student['class_ref']) : null);
$gradeLabel = $student['grade'] !== null ? (preg_match('/^\d{1,2}$/', $student['grade']) === 1 ? 'Grade ' . $student['grade'] : $student['grade']) : null;
try {
    require_once dirname(__DIR__, 3) . '/portal/lib/principal_families.php';
    $family = principal_student_family($context['db'], $context, (int) $student['student_id']);
} catch (Throwable $e) {
    error_log('[principal] Family unavailable (' . get_class($e) . ').');
    $family = null;
}

principal_page_start($context, $name, 'student', [
    'hidden' => true, 'css' => ['css/bs2-principal-record.css'],
    'breadcrumbs' => [['label' => 'Dashboard', 'href' => principal_url('dashboard')], ['label' => 'Students', 'href' => principal_url('students')], ['label' => $name, 'href' => null]],
    'alerts' => array_values(array_filter([($n = principal_flash()) !== null ? ['kind' => 'success', 'title' => $n] : null])),
]);
?>
<a class="ui-studentrec__back" href="<?= bs2_e(principal_back_href('student', principal_url('students'))) ?>"><?= bs2_icon_svg('chevron-left', null, 16) ?>Back</a>
<section class="ui-studentrec__summary" aria-labelledby="student-title">
  <div class="ui-studentrec__head">
    <div class="ui-studentrec__identity"><span class="bs2-avatar" aria-hidden="true"><?= bs2_e(bs2_initials_text($name)) ?></span>
      <div><h1 class="ui-studentrec__title" id="student-title"><?= bs2_e($name) ?></h1><p class="ui-studentrec__sub"><?= bs2_e(implode(' · ', array_filter(['Student', $gradeLabel, $classLabel]))) ?></p></div></div>
    <?php ui_status($disabled ? ['kind' => 'neutral', 'label' => 'Turned off', 'icon' => 'info'] : ['kind' => 'success', 'label' => 'Active']); ?>
  </div>
  <dl class="ui-studentrec__facts">
<?php foreach (['Student ID' => null, 'School year' => $student['year'], 'Class teacher' => $student['class_teacher'], 'Email' => (string) $student['email'] !== '' ? $student['email'] : null] as $label => $value): ?>
    <div><dt><?= bs2_e($label) ?></dt><dd><?= $value === null ? '<span class="ui-text-muted">' . BS2_NOT_AVAILABLE . '</span>' : bs2_e($value) ?></dd></div>
<?php endforeach; ?>
  </dl>
</section>
<?php ui_tabs(['label' => 'Student record', 'items' => [['label' => 'Summary', 'href' => principal_url('student', ['id' => $id]), 'current' => true]]]); ?>
<div class="ui-studentrec__cols p07-record">
  <div class="ui-studentrec__main">
<?php
$period = $student['period'];
$thisWeek = $period !== null && $period['start_day'] <= date('Y-m-d') && date('Y-m-d') <= $period['end_day'];
?>
    <section class="ui-studentrec__card" id="attendance" aria-labelledby="attendance-title">
      <h2 class="ui-studentrec__cardtitle" id="attendance-title"><?= $period === null || $thisWeek ? 'Attendance this week' : 'Attendance, last reviewed week' ?></h2>
<?php if ($period === null): ?>
      <p class="ui-studentrec__muted">Attendance appears after the district office reviews a week.</p>
<?php elseif ($lessons === null): ?>
      <?php ui_state(['kind' => 'unavailable', 'heading_level' => 3, 'title' => 'Attendance is not available', 'text' => 'A lesson of this week does not match its review.']); ?>
<?php else: ?>
      <p class="ui-studentrec__muted"><?= bs2_e(count($lessons) . (count($lessons) === 1 ? ' lesson, ' : ' lessons, ') . principal_range_label($period['start_day'], $period['end_day'])) ?></p>
      <div class="ui-studentrec__counts">
<?php foreach (['present' => 'Present', 'late' => 'Late', 'absent' => 'Absent'] as $key => $label): ?>
        <div class="ui-studentrec__count ui-studentrec__count--<?= $key ?>"><p><?= (int) $counts[$key] ?></p><p><?= $label ?></p></div>
<?php endforeach; ?>
      </div>
<?php
    // The frame lists the lessons that were not Present, newest first.
    $exceptions = array_reverse(array_values(array_filter($lessons, static fn(array $l): bool => in_array($l['mark'], ['late', 'absent'], true))));
    if ($exceptions === []):
?>
      <p class="ui-studentrec__muted"><?= $lessons === [] ? 'No reviewed lesson of this student in this week.' : 'Present or not yet recorded in every lesson.' ?></p>
<?php else: ?>
      <ul class="ui-studentrec__lessons">
<?php foreach ($exceptions as $l): ?>
        <li><a href="<?= bs2_e(principal_url('lesson', ['session' => $l['session_id']])) ?>">
          <span class="ui-studentrec__lesson"><strong><?= bs2_e((new DateTimeImmutable($l['school_day']))->format('l j F') . ', ' . $l['period']) ?></strong><span><?= bs2_e(implode(' · ', array_filter([bs2_subject_label($l['subject_ref']), $l['teacher']]))) ?></span></span>
          <?php ui_mark($l['mark']); ?>
        </a></li>
<?php endforeach; ?>
      </ul>
<?php endif; ?>
<?php endif; ?>
    </section>
    <section class="ui-studentrec__card" id="grades" aria-labelledby="grades-title">
      <h2 class="ui-studentrec__cardtitle" id="grades-title">Grades this term</h2>
<?php if ($student['grades'] === null || $student['grades'] === []): ?>
      <p class="ui-studentrec__muted"><?= $student['term'] === null ? 'Grades appear when the school year has a term.' : 'No subject of this class has grades yet.' ?></p>
<?php else: ?>
      <ul class="ui-studentrec__grades">
<?php foreach ($student['grades'] as $g): ?>
        <li><span><?= bs2_e($g['subject']) ?></span><?= $g['percent'] === null
            ? '<span class="ui-gv ui-gv--pending">' . bs2_icon_svg('clock', null, 16) . '<span>Not graded yet</span></span>'
            : '<span class="ui-gv"><strong>' . bs2_e(grade_percent_label(round((float) $g['percent']))) . '</strong>' . ($g['letter'] !== null ? '<span>' . bs2_e($g['letter']) . '</span>' : '') . '</span>' ?></li>
<?php endforeach; ?>
      </ul>
<?php endif; ?>
    </section>
  </div>
  <div class="ui-studentrec__aside">
    <section class="ui-studentrec__card" id="family" aria-labelledby="family-title">
      <h2 class="ui-studentrec__cardtitle" id="family-title">Family</h2>
<?php if ($family === null): ?>
      <p class="ui-studentrec__muted">Family links are not available now. Try again in a few minutes.</p>
<?php elseif ($family === []): ?>
      <p class="ui-studentrec__muted">No family is linked to this student yet.</p>
<?php else: ?>
<?php foreach ($family as $f):
        $parentName = principal_person_name($f['parent_first'], $f['parent_last']);
        $approved = $f['state'] === 'approved'; ?>
      <div class="ui-studentrec__family p07-family">
        <?php ui_identity(['name' => $parentName, 'sub' => principal_relationship_label($f['relationship']), 'href' => principal_url('parents', ['family' => $f['parent_id']])]); ?>
        <p class="ui-studentrec__muted"><?= bs2_e($approved && $f['decided_at'] !== null ? 'Approved ' . principal_local_time((string) $f['decided_at'])->format('j F Y') : 'Asked ' . (new DateTimeImmutable((string) $f['requested_at']))->format('j F Y')) ?></p>
        <?php ui_status($approved ? ['kind' => 'success', 'label' => 'Approved'] : ['kind' => 'info', 'label' => 'Waiting for approval']); ?>
      </div>
<?php endforeach; ?>
<?php if (in_array('approved', array_column($family, 'state'), true)): ?>
      <div class="ui-card__foot"><?php ui_link_button(['href' => principal_url('conversation', ['student' => $student['student_id']]), 'label' => 'Write to the family', 'variant' => 'secondary']); ?></div>
<?php endif; ?>
<?php endif; ?>
    </section>
    <section class="ui-studentrec__card" id="class" aria-labelledby="class-title">
      <h2 class="ui-studentrec__cardtitle" id="class-title">Class</h2>
      <?php ui_facts(['Now in' => $classLabel, 'Since' => $student['since'] !== null ? (new DateTimeImmutable($student['since']))->format('j F Y') : null], 'p07-facts'); ?>
    </section>
    <section class="ui-studentrec__card" id="account" aria-labelledby="account-title">
      <h2 class="ui-studentrec__cardtitle" id="account-title">Account</h2>
      <?php ui_facts(['Email address' => (int) $student['email_verified'] === 1 ? 'Confirmed' : 'Not confirmed', 'Last signed in' => null], 'p07-facts'); ?>
      <div class="ui-card__foot"><?php ui_link_button($disabled
          ? ['href' => principal_url('student', ['id' => $student['student_id'], 'status' => 'on']) . '#status-dialog', 'label' => 'Turn on account', 'variant' => 'secondary']
          : ['href' => principal_url('student', ['id' => $student['student_id'], 'status' => 'off']) . '#status-dialog', 'label' => 'Turn off account', 'variant' => 'secondary']); ?></div>
    </section>
  </div>
</div>
<?php
if ($statusAsk !== null) {
    $back = principal_url('student', ['id' => $student['student_id']]);
    $off = $statusAsk === 'off';
    ui_dialog_start(['id' => 'status-dialog', 'title' => $off ? 'Turn off this account?' : 'Turn on this account?', 'return' => $back,
        'text' => $off ? $name . ' can no longer sign in. Records stay.' : $name . ' can sign in again. Turn the account on only when the return is approved.']);
    if ($statusError !== null) {
        ui_alert(['kind' => 'error', 'title' => 'Nothing was changed', 'text' => $statusError]);
    }
    echo '<form method="post" action="' . bs2_e(principal_url('student', ['id' => $student['student_id']])) . '" class="ui-stack">';
    ui_csrf_input('csrf', principal_csrf_token('student-status'));
    echo '<input type="hidden" name="action" value="student-status"><input type="hidden" name="turn" value="' . ($off ? 'off' : 'on') . '">';
    if ($off) {
        ui_select(['id' => 'reason', 'label' => 'Reason', 'required' => true, 'options' => ['' => 'Choose a reason'] + $reasons,
            'selected' => is_string($_POST['reason'] ?? null) ? $_POST['reason'] : null]);
    }
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => $back, 'label' => $off ? 'Keep account' : 'Keep turned off', 'variant' => 'secondary']);
    ui_button(['label' => $off ? 'Turn off account' : 'Turn on account', 'variant' => $off ? 'danger' : 'primary']);
    echo '</div></form>';
    ui_dialog_end();
}
principal_page_end();
