<?php
declare(strict_types=1);

/*
 * P-06 Review one report (frames 159:49436 at 1440, 159:50176 at 390; V2-14). What the family will read for one
 * student: results by subject with the teacher, letters only from the approved scale, comments from teachers,
 * attendance this term (verified lessons only) and facts about the report. Previous and next student move
 * through the chosen classes (?classes=1,2). Actions by state:
 *   not published   Return a subject (?ask=return, reason) and Publish this report (?ask=publish; a missing
 *                   subject must be confirmed and is shown as "No result");
 *   published       Take back (?ask=withdraw, reason): families lose access at once; all versions stay.
 * A student of another school or class answers 404.
 */

require_once dirname(__DIR__, 3) . '/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/academic_reports.php';

principal_precheck();
$context = principal_context(require_role(ROLE_PRINCIPAL));
$db = $context['db'];
$school = (int) $context['school'];
$termId = auth_positive_id($_GET['term'] ?? null);
$class = auth_positive_id($_GET['class'] ?? null);
$student = auth_positive_id($_GET['student'] ?? null);
$chosen = array_values(array_filter(array_map(static fn(string $v): ?int => auth_positive_id($v), explode(',', is_string($_GET['classes'] ?? null) ? $_GET['classes'] : ''))));
$here = static fn(array $q = [], ?int $c = null, ?int $s = null): string => principal_url('report', ['term' => $termId, 'class' => $c ?? $class, 'student' => $s ?? $student,
    'classes' => $chosen !== [] ? implode(',', $chosen) : null] + $q);
$ask = is_string($_GET['ask'] ?? null) && in_array($_GET['ask'], ['return', 'publish', 'withdraw'], true) ? $_GET['ask'] : null;
$error = null;
$fieldErrors = [];
$conflict = null;

$load = static function () use ($db, $context, $school, $termId, $class, $student): ?array {
    if ($termId === null || $class === null || $student === null) {
        return null;
    }
    try {
        $term = report_term_row($db, $school, $termId);
        return ['term' => $term] + report_review_student($db, $context, $term, $class, $student);
    } catch (SchoolScopeDenied) {
        return null;
    }
};
try {
    $view = $load();
} catch (Throwable $e) {
    error_log('[principal] Report review unavailable (' . get_class($e) . ').');
    http_response_code(503);
    principal_page_start($context, 'Academic reports', 'report');
    shell_state(['kind' => 'error', 'title' => 'Reports not available', 'text' => 'Try again in a few minutes.', 'action' => ['href' => $here(), 'label' => 'Try again']]);
    principal_page_end();
    exit;
}
if ($view === null) {
    http_response_code(404);
    principal_page_start($context, 'Report not found', 'report');
    shell_state(['kind' => 'denied', 'title' => 'You cannot open these reports', 'text' => 'You can only see the schools you are responsible for.',
        'action' => ['href' => principal_url('dashboard'), 'label' => 'Go to dashboard']]);
    principal_page_end();
    exit;
}
$term = $view['term'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $op = $_POST['op'] ?? null;
    if (($_POST['action'] ?? null) !== 'report-review' || !principal_csrf_valid('report-review', $_POST['csrf'] ?? null)) {
        http_response_code(400);
        $error = 'This form has expired. Repeat the change.';
    } else {
        $name = report_person_name($view['student']['first_name'] ?? null, $view['student']['last_name'] ?? null);
        try {
            if ($op === 'return') {
                $subject = auth_positive_id($_POST['subject'] ?? null);
                if ($subject === null || !isset($view['compose']['subjects'][$subject])) {
                    throw new ReportInputInvalid('subject', 'Choose the subject to return.');
                }
                report_return_part($db, $context, $term, (int) $class, $subject, $_POST['reason'] ?? null);
                $teacher = $view['compose']['parts'][$subject]['latest']['teacher_name'] ?? 'The teacher';
                principal_redirect($here(), $view['compose']['subjects'][$subject]['subject_name'] . ' returned to ' . $teacher . "\n" . $teacher . ' can change it and send it again.');
            }
            if ($op === 'publish') {
                report_publish($db, $context, $term, [(int) $class], 1, ($_POST['missing_ok'] ?? null) === '1', [(int) $student]);
                principal_redirect($here(), 'Report published' . "\n" . $name . ' and approved parents can read it now.');
            }
            if ($op === 'withdraw') {
                report_withdraw($db, $context, (int) ($_POST['report'] ?? 0), $_POST['reason'] ?? null);
                principal_redirect($here(), 'Report taken back' . "\n" . 'Families can no longer open it. All versions stay in the record.');
            }
            http_response_code(400);
            $error = 'This form has expired. Repeat the change.';
        } catch (ReportInputInvalid $e) {
            http_response_code(422);
            $fieldErrors[$e->field] = $e->getMessage();
            $ask = $op === 'withdraw' ? 'withdraw' : ($op === 'return' ? 'return' : $ask);
        } catch (SchoolStateConflict $e) {
            http_response_code(409);
            $conflict = $e->getMessage();
            $ask = $conflict === 'missing' ? 'publish' : null;
        } catch (SchoolScopeDenied) {
            http_response_code(403);
            $error = 'You can only change reports of your own school.';
            $ask = null;
        } catch (Throwable $e) {
            error_log('[principal] Report action failed (' . get_class($e) . ').');
            http_response_code(503);
            $error = $op === 'publish' ? 'One report could not be checked. Nothing is visible to families. Try again.' : 'Nothing was changed. Try again in a few minutes.';
            $ask = null;
        }
        $view = $load() ?? $view;
    }
}

$s = $view['student'];
$name = report_person_name($s['first_name'], $s['last_name']);
$report = $view['report'];
$state = $view['class_state'];
$lines = $view['lines'];
$withResult = count(array_filter($lines, static fn(array $l): bool => $l['part_version_id'] !== null));
$missingHere = array_values(array_map(static fn(array $l): string => $l['subject_name'], array_filter($lines, static fn(array $l): bool => $l['part_version_id'] === null)));
$withdrawn = $report !== null && $report['withdrawn_at'] !== null && !$view['published'];
$status = match (true) {
    $view['published'] && $view['stale'] => ['kind' => 'warning', 'label' => 'Grades changed'],
    $view['published'] => ['kind' => 'success', 'label' => 'Published'],
    $state['changed'] !== [] => ['kind' => 'warning', 'label' => 'Grades changed'],
    $withResult === 0 => ['kind' => 'neutral', 'label' => 'Nothing sent yet'],
    $missingHere !== [] => ['kind' => 'warning', 'label' => count($missingHere) . ' missing'],
    default => ['kind' => 'info', 'label' => 'Ready'],
};
$canPublish = !$view['published'] && $state['publishable'] && isset($view['compose']['roster'][(int) $student]);
$canReturn = (!$view['published'] || $view['stale']) && array_filter($view['compose']['parts'], static fn(array $p): bool => $p['latest'] !== null) !== [];
$canWithdraw = $view['published'] && $report !== null && $report['withdrawn_at'] === null;
if (($ask === 'publish' && !$canPublish) || ($ask === 'return' && !$canReturn) || ($ask === 'withdraw' && !$canWithdraw)) {
    $ask = null;
}

// Previous and next through the chosen classes.
$order = $chosen !== [] && in_array((int) $class, $chosen, true) ? $chosen : [(int) $class];
$prevHref = $view['prev'] !== null ? $here([], null, $view['prev']) : null;
$nextHref = $view['next'] !== null ? $here([], null, $view['next']) : null;
$pos = array_search((int) $class, $order, true);
if ($nextHref === null && $pos !== false) {
    foreach (array_slice($order, $pos + 1) as $c) {
        $first = array_key_first(report_roster($db, $school, $c, $term));
        if ($first !== null) {
            $nextHref = $here([], $c, $first);
            break;
        }
    }
}

$notice = principal_flash();
$noticeParts = $notice !== null ? explode("\n", $notice, 2) : null;
$alerts = array_values(array_filter([
    $noticeParts !== null ? ['kind' => 'success', 'title' => $noticeParts[0], 'text' => $noticeParts[1] ?? ''] : null,
    $conflict !== null && $conflict !== 'missing' ? ['kind' => 'warning', 'title' => $conflict === 'published' || $conflict === 'decided' ? 'Already decided' : 'A report changed while you were reading',
        'text' => $conflict === 'published' || $conflict === 'decided' ? 'Someone else acted on this report first. The page is up to date now.'
            : 'A teacher sent a new version or a grade changed. Review this report again. Nothing was published.'] : null,
    $error !== null ? ['kind' => 'error', 'title' => 'Nothing was changed', 'text' => $error] : null,
]));

principal_page_start($context, $term['term_name'] . ' report: ' . $name, 'report', [
    'hidden' => true, 'css' => ['css/bs2-principal-academic.css'],
    'alerts' => $alerts,
    'breadcrumbs' => [['label' => 'Dashboard', 'href' => principal_url('dashboard')], ['label' => 'Academic reports', 'href' => principal_url('academic', ['term' => $term['term_id']])], ['label' => $name, 'href' => null]],
]);
// On a phone the breadcrumbs give way to a back link (159:50176).
echo '<a class="ui-studentrec__back" href="' . bs2_e(principal_back_href('report', principal_url('academic', ['term' => $term['term_id']]))) . '">' . bs2_icon_svg('chevron-left', null, 16) . 'Back</a>';
ui_card_start(['class' => 'ui-record p06-summary']);
?>
<div class="ui-record__top">
  <span class="ui-identity__text">
    <h1 class="ui-record__title"><?= bs2_e($term['term_name'] . ' report') ?></h1>
    <span class="ui-record__sub"><?= bs2_e($name . ' · Class ' . $view['class_name']) ?></span>
  </span>
  <span class="ui-record__actions">
<?php
ui_status($status);
if ($canReturn) {
    ui_link_button(['href' => $here(['ask' => 'return']), 'label' => 'Return a subject', 'variant' => 'secondary']);
}
if ($canPublish) {
    ui_link_button(['href' => $here(['ask' => 'publish']), 'label' => 'Publish this report']);
}
if ($canWithdraw) {
    ui_link_button(['href' => $here(['ask' => 'withdraw']), 'label' => 'Take back', 'variant' => 'secondary']);
}
?>
  </span>
</div>
<?php
// The frame shows Student ID; the institution has not supplied student numbers, so it reads Not available (as on the student record).
ui_facts(['Student ID' => null, 'Subjects' => $withResult . ' of ' . count($lines),
    'Version' => $view['published'] ? (string) $report['version_no'] : ($report !== null ? ((int) $report['version_no'] + 1) . ' (not published)' : '1 (not published)')], 'ui-facts--row');
ui_card_end();

// Alerts sit at the top of the main column, so they keep the column's spacing.
echo '<div class="ui-grid ui-grid--main-aside-wide p06 p06-report"><div class="ui-stack">';
if ($view['published'] && $view['stale']) {
    ui_alert(['kind' => 'warning', 'title' => 'A grade changed after publishing', 'text' => 'Families cannot open this report until you check it and publish again. Return the subject so the teacher can send the new results.']);
} elseif ($withdrawn) {
    ui_alert(['kind' => 'info', 'title' => 'Taken back', 'text' => 'Version ' . (int) $report['version_no'] . ' was taken back: “' . $report['withdraw_reason'] . '” Families cannot open it. Publishing again makes a new version.']);
} elseif ($state['changed'] !== []) {
    ui_alert(['kind' => 'warning', 'title' => 'A report changed while you were reading', 'text' => 'Grades of ' . implode(', ', $state['changed']) . ' changed after the teacher sent them. Return the subject before publishing.']);
}
ui_card_start(['title' => 'Results by subject', 'id' => 'results', 'sub' => $term['term_name'] . ' report, school year ' . str_replace('-', '–', (string) $term['year_name'])]);
?>
<div class="ui-table-wrap">
  <table class="ui-table ui-table--stack">
    <caption class="bs2-visually-hidden"><?= bs2_e('Results by subject for ' . $name . ', ' . report_title($term)) ?></caption>
    <thead><tr><th scope="col">Subject</th><th scope="col" class="ui-num">Result</th><th scope="col">Letter</th></tr></thead>
    <tbody>
<?php foreach ($lines as $l): ?>
      <tr><th scope="row"><span class="ui-identity__text"><strong><?= bs2_e($l['subject_name']) ?></strong><?= $l['teacher_name'] !== null ? '<small>' . bs2_e($l['teacher_name']) . '</small>' : '' ?></span></th>
        <td class="ui-num" data-label="Result"><strong><?= bs2_e(report_result_label($l['result'])) ?></strong></td>
        <td data-label="Letter"><?= $l['letter'] !== null ? bs2_e($l['letter']) : '<span class="ui-text-muted">–</span>' ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
<ul class="ui-list p06-records p06-results-phone">
<?php foreach ($lines as $l): ?>
  <li class="ui-list__row"><div class="ui-list__link"><span class="ui-list__text"><strong><?= bs2_e($l['subject_name']) ?></strong><small><?= bs2_e(implode(' · ', array_filter([$l['teacher_name'], report_result_label($l['result']), $l['letter']], static fn($v): bool => $v !== null && $v !== ''))) ?></small></span></div></li>
<?php endforeach; ?>
</ul>
<p class="p06-note">Letters come from the approved scale of the school year. Without an approved scale, only percentages are shown.</p>
<?php
ui_card_end();
ui_card_start(['title' => 'Comments from teachers', 'id' => 'comments']);
$comments = array_filter($lines, static fn(array $l): bool => $l['comment'] !== null && trim((string) $l['comment']) !== '');
if ($comments === []) {
    echo '<p class="p06-note">No comments yet.</p>';
} else {
    echo '<ul class="ui-list ui-report-comments p06-records">';
    foreach ($comments as $l) {
        echo '<li class="ui-list__row"><div class="ui-list__link"><span class="ui-list__text"><strong>' . bs2_e($l['subject_name'] . ($l['teacher_name'] !== null ? ' · ' . $l['teacher_name'] : ''))
            . '</strong><small>' . nl2br(bs2_e((string) $l['comment'])) . '</small></span></div></li>';
    }
    echo '</ul>';
}
ui_card_end();
if ($prevHref !== null || $nextHref !== null) {
    echo '<nav class="ui-report-steps" aria-label="Students of the chosen classes">';
    if ($prevHref !== null) {
        ui_link_button(['href' => $prevHref, 'label' => 'Previous student', 'variant' => 'secondary', 'icon' => 'chevron-left']);
    }
    if ($nextHref !== null) {
        ui_link_button(['href' => $nextHref, 'label' => 'Next student', 'variant' => 'secondary', 'icon' => 'chevron-right']);
    }
    echo '</nav>';
}
echo '</div><div class="ui-stack">';
ui_card_start(['title' => 'Attendance this term', 'id' => 'attendance']);
$a = $view['attendance'];
if ($a === null) {
    ui_facts(['Lessons' => null, 'Present' => null, 'Late' => null, 'Absent' => null], 'p06-kv');
    echo '<p class="p06-note">No recorded lessons for this student this term.</p>';
} else {
    ui_facts(['Lessons' => (string) $a['lessons'], 'Present' => (string) $a['present'], 'Late' => (string) $a['late'], 'Absent' => (string) $a['absent']]
        + ($a['not_recorded'] > 0 ? ['Not recorded' => (string) $a['not_recorded']] : []), 'p06-kv');
}
ui_card_end();
ui_card_start(['title' => 'About this report', 'id' => 'about']);
ui_facts(['Published by' => $view['published'] ? report_person_name(...array_values(school_query($db, 'SELECT firstName, surName FROM usertable WHERE userID=?', [$report['published_by']])->fetch(PDO::FETCH_NUM) ?: [null, null])) : 'Not published yet',
    'Parents who can read it' => (string) $view['parents'], 'Version' => $view['published'] ? (string) $report['version_no'] : 'Not published yet'], 'p06-kv');
ui_card_end();
if ($view['history'] !== []) {
    ui_card_start(['title' => 'Versions', 'id' => 'versions']);
    echo '<ul class="ui-list">';
    foreach ($view['history'] as $h) {
        $when = static fn(string $t): string => (new DateTimeImmutable($t, new DateTimeZone('UTC')))->setTimezone(timetable_zone())->format('j F Y');
        ui_list_row(['title' => 'Version ' . (int) $h['version_no'] . ($h['withdrawn_at'] !== null ? ', taken back' : ''),
            'detail' => 'Published by ' . report_person_name($h['pub_first'], $h['pub_last']) . ', ' . $when((string) $h['published_at'])
                . ($h['withdrawn_at'] !== null ? ' · taken back by ' . report_person_name($h['wd_first'], $h['wd_last']) . ', ' . $when((string) $h['withdrawn_at']) . ': “' . $h['withdraw_reason'] . '”' : '')]);
    }
    echo '</ul>';
    ui_card_end();
}
echo '</div></div>';

$form = static function (string $op, array $extra = []): void {
    ui_csrf_input('csrf', principal_csrf_token('report-review'));
    echo '<input type="hidden" name="action" value="report-review"><input type="hidden" name="op" value="' . bs2_e($op) . '">';
    foreach ($extra as $k => $v) {
        echo '<input type="hidden" name="' . bs2_e($k) . '" value="' . bs2_e((string) $v) . '">';
    }
};
if ($ask === 'return') {
    $sent = [];
    $teachers = [];
    foreach ($view['compose']['parts'] as $sid => $p) {
        if ($p['latest'] !== null) {
            $sent[$sid] = $view['compose']['subjects'][$sid]['subject_name'] . ' · ' . $p['latest']['teacher_name'];
            $teachers[$sid] = (string) $p['latest']['teacher_name'];
        }
    }
    ui_dialog_start(['id' => 'return-dialog', 'title' => 'Return a subject?', 'return' => $here(), 'text' => 'Class ' . $view['class_name'] . ' · ' . report_title($term)]);
    echo '<form method="post" action="' . bs2_e($here()) . '" class="ui-stack p06-return">';
    $form('return');
    $chosen = $_POST['subject'] ?? (count($sent) === 1 ? array_key_first($sent) : null);
    ui_select(['id' => 'subject', 'label' => 'Subject', 'options' => $sent, 'selected' => $chosen,
        'placeholder' => count($sent) > 1 ? 'Choose a subject' : '', 'error' => $fieldErrors['subject'] ?? null]);
    ui_textarea(['id' => 'reason', 'label' => 'Reason', 'value' => is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '', 'maxlength' => REPORT_REASON_MAX, 'placeholder' => 'What should change?',
        'hint' => ($teachers[$chosen] ?? 'The teacher') . ' sees this text.', 'error' => $fieldErrors['reason'] ?? null]);
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => $here(), 'label' => 'Cancel', 'variant' => 'secondary']);
    ui_button(['label' => 'Return subject']);
    echo '</div></form>';
    ui_dialog_end();
}
if ($ask === 'publish') {
    ui_dialog_start(['id' => 'publish-dialog', 'title' => 'Publish this report?', 'return' => $here()]);
    ui_facts(['Student' => $name, 'Class' => 'Class ' . $view['class_name'], 'Report' => report_title($term), 'Parents with an approved link' => (string) $view['parents']], 'ui-facts--row');
    echo '<p class="ui-dialog__text">They can read it at once. Print copies and downloads stay with them if you take the report back.</p>';
    echo '<form method="post" action="' . bs2_e($here()) . '" class="ui-stack">';
    $form('publish');
    if ($missingHere !== []) {
        ui_alert(['kind' => 'warning', 'title' => implode(', ', $missingHere) . (count($missingHere) === 1 ? ' is' : ' are') . ' missing', 'text' => 'The report will say “No result” for ' . (count($missingHere) === 1 ? 'it' : 'them') . '.']);
        ui_checkbox(['id' => 'missing_ok', 'name' => 'missing_ok', 'label' => 'Publish with the missing subjects', 'required' => true,
            'error' => $conflict === 'missing' ? 'Confirm the missing subjects first.' : null]);
    }
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => $here(), 'label' => 'Cancel', 'variant' => 'secondary']);
    ui_button(['label' => 'Publish report']);
    echo '</div></form>';
    ui_dialog_end();
}
if ($ask === 'withdraw') {
    ui_dialog_start(['id' => 'withdraw-dialog', 'title' => 'Take this report back?', 'return' => $here(), 'text' => $name . ' and approved parents lose access at once. All versions stay in the record.']);
    echo '<form method="post" action="' . bs2_e($here()) . '" class="ui-stack">';
    $form('withdraw', ['report' => (int) $report['report_id']]);
    ui_textarea(['id' => 'reason', 'label' => 'Reason', 'value' => is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '', 'maxlength' => REPORT_REASON_MAX,
        'hint' => 'Kept in the record with your name. Families do not see it.', 'error' => $fieldErrors['reason'] ?? null]);
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => $here(), 'label' => 'Cancel', 'variant' => 'secondary']);
    ui_button(['label' => 'Take back']);
    echo '</div></form>';
    ui_dialog_end();
}
principal_page_end(['bs2-reports.js']);
