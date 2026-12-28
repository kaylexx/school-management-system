<?php
declare(strict_types=1);

/*
 * T-09 Prepare reports (frames 159:46072 at 1440, 159:47004 at 390; V2-14). The part of one class and subject
 * for one term: every student with the result (from approved grade work, never typed), the comment and the
 * status. Open (?student=N) shows the panel with the graded work and the comment (500 characters); saving
 * moves on to the next student. Send to principal (?ask=send) asks first and names the students who are not
 * ready; they are sent as "No result" or without a comment. After sending the part is read only until the
 * principal returns it with a reason. ?term=&class=&subject= name the part; another teacher's part answers 404.
 */

require_once dirname(__DIR__, 3) . '/portal/lib/teacher_attendance.php';
require_once dirname(__DIR__, 3) . '/portal/lib/academic_reports.php';

teacher_precheck();
$context = teacher_context(require_role(ROLE_TEACHER));
$db = $context['db'];
$termId = auth_positive_id($_GET['term'] ?? null);
$class = auth_positive_id($_GET['class'] ?? null);
$subject = auth_positive_id($_GET['subject'] ?? null);
$here = static fn(array $q = []): string => teacher_url('report', ['term' => $termId, 'class' => $class, 'subject' => $subject] + $q);
$open = auth_positive_id($_GET['student'] ?? null);
$ask = ($_GET['ask'] ?? null) === 'send' ? 'send' : null;
$focus = auth_positive_id($_GET['focus'] ?? null);
$error = null;
$fieldError = null;
$conflict = false;
$posted = null;

$load = static function () use ($db, $context, $termId, $class, $subject): ?array {
    if ($termId === null || $class === null || $subject === null) {
        return null;
    }
    try {
        $term = report_term_row($db, (int) $context['school'], $termId);
        $view = report_teacher_part($db, $context, $term, $class, $subject);
        $names = school_query($db, 'SELECT c.class_name, s.subject_name FROM academic_class c, academic_subject_catalogue s WHERE c.class_id=? AND s.subject_id=?', [$class, $subject])->fetch(PDO::FETCH_ASSOC);
        return ['term' => $term] + $view + $names;
    } catch (SchoolScopeDenied) {
        return null;
    }
};
try {
    $view = $load();
} catch (Throwable $e) {
    error_log('[teacher] Report part unavailable (' . get_class($e) . ').');
    http_response_code(503);
    teacher_page_start($context, 'Academic reports', 'reports');
    shell_state(['kind' => 'error', 'title' => 'Reports not available', 'text' => 'Your comments are saved. Try again in a few minutes.', 'action' => ['href' => $here(), 'label' => 'Try again']]);
    teacher_page_end();
    exit;
}
if ($view === null) {
    http_response_code(404);
    teacher_page_start($context, 'Report not found', 'reports');
    shell_state(['kind' => 'denied', 'title' => 'You cannot open this report', 'text' => 'You can prepare reports only for your own classes.',
        'action' => ['href' => teacher_url('overview'), 'label' => 'Go to overview']]);
    teacher_page_end();
    exit;
}
$term = $view['term'];
$principal = document_school_principal_name($db, (int) $context['school']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $op = $_POST['op'] ?? null;
    if (($_POST['action'] ?? null) !== 'report' || !teacher_csrf_valid('report', $_POST['csrf'] ?? null)) {
        http_response_code(400);
        $error = 'This form has expired. Repeat the change.';
    } else {
        try {
            if ($op === 'comment') {
                $student = (int) ($_POST['student'] ?? 0);
                $posted = is_string($_POST['comment'] ?? null) ? $_POST['comment'] : '';
                $open = $student;
                report_save_comment($db, $context, $term, (int) $class, (int) $subject, $student, $posted);
                $ids = array_keys($view['rows']);
                $pos = array_search($student, $ids, true);
                $next = $pos !== false && isset($ids[$pos + 1]) ? $ids[$pos + 1] : null;
                $name = report_person_name($view['rows'][$student]['first_name'] ?? null, $view['rows'][$student]['last_name'] ?? null);
                teacher_redirect($here(['focus' => $next ?? $student]), 'Comment saved for ' . $name, $next !== null ? 'Next: ' . report_person_name($view['rows'][$next]['first_name'], $view['rows'][$next]['last_name']) . '.' : '');
            }
            if ($op === 'send') {
                report_send($db, $context, $term, (int) $class, (int) $subject, (int) ($_POST['revision'] ?? -1));
                teacher_redirect($here(), 'Sent to ' . $principal, 'You can read it, but not change it.');
            }
            http_response_code(400);
            $error = 'This form has expired. Repeat the change.';
        } catch (ReportInputInvalid $e) {
            http_response_code(422);
            $fieldError = $e->getMessage();
        } catch (SchoolStateConflict $e) {
            http_response_code(409);
            $conflict = true;
            $open = null;
            $ask = null;
        } catch (SchoolScopeDenied) {
            http_response_code(403);
            $error = 'You no longer teach this class and subject. Nothing was changed.';
            $open = null;
        } catch (Throwable $e) {
            error_log('[teacher] Report action failed (' . get_class($e) . ').');
            http_response_code(503);
            $error = $op === 'send' ? 'Report not sent. Your comments are saved. Try again in a few minutes.' : 'Nothing was saved. Try again in a few minutes.';
            $ask = null;
        }
        $view = $load() ?? $view;
    }
}

$rows = $view['rows'];
$editable = $view['state'] !== 'sent';
$counts = $view['counts'];
$notReady = array_values(array_filter($rows, static fn(array $r): bool => $r['status']['key'] !== 'ready'));
$title = report_title($term);
$names = static function (array $list, string $key): array {
    return array_map(static fn(array $r): string => report_person_name($r['first_name'], $r['last_name']), array_values(array_filter($list, static fn(array $r): bool => $r['status']['key'] === $key)));
};
$join = static fn(array $n): string => count($n) <= 1 ? implode('', $n) : implode(', ', array_slice($n, 0, -1)) . ' and ' . end($n);
$notReadyText = trim(($names($rows, 'no_comment') !== [] ? $join($names($rows, 'no_comment')) . (count($names($rows, 'no_comment')) === 1 ? ' has' : ' have') . ' no comment. ' : '')
    . ($names($rows, 'no_result') !== [] ? $join($names($rows, 'no_result')) . (count($names($rows, 'no_result')) === 1 ? ' has' : ' have') . ' no result.' : ''));
if ($open !== null && !isset($rows[$open])) {
    $open = null;
}

$alerts = array_values(array_filter([
    teacher_flash(),
    $conflict ? ['kind' => 'warning', 'title' => 'Already decided', 'text' => $view['state'] === 'sent' ? 'This report was sent already. You can read it, but not change it.'
        : 'Something changed while you were working. The page is up to date now; check it and send again.'] : null,
    $error !== null ? ['kind' => 'error', 'title' => str_starts_with($error, 'Report not sent') ? 'Report not sent' : 'Nothing was changed', 'text' => $error] : null,
]));

teacher_page_start($context, 'Academic reports', 'reports', [
    'description' => 'Class ' . $view['class_name'] . ' · ' . $view['subject_name'] . ' · ' . $title,
    'actions' => $editable && $rows !== [] ? [['label' => 'Send to principal', 'href' => $here(['ask' => 'send']), 'variant' => 'primary']] : [],
    'css' => ['css/bs2-teacher-reports.css'],
    'alerts' => $alerts,
]);

if ($view['state'] === 'returned') {
    ui_alert(['kind' => 'warning', 'title' => ($view['returned_by'] ?? $principal) . ' returned this report', 'text' => '“' . $view['part']['return_reason'] . '”']);
} elseif ($view['state'] === 'sent') {
    ui_alert(['kind' => 'info', 'title' => 'Sent to ' . $principal, 'text' => 'You can read it, but not change it. Version ' . (int) $view['part']['version_no'] . '.']);
    if ($view['source_changed']) {
        ui_alert(['kind' => 'warning', 'title' => 'A grade changed after you sent this', 'text' => $principal . ' can return the report so that you send the new results.']);
    }
}
if ($editable && $notReady !== []) {
    ui_alert(['kind' => 'warning', 'title' => count($notReady) . ' of ' . $counts['students'] . ' students ' . (count($notReady) === 1 ? 'is' : 'are') . ' not ready', 'text' => $notReadyText]);
}
if ($rows === []) {
    ui_state(['kind' => 'empty', 'title' => 'No students in this class', 'text' => 'The class has no confirmed students on the last day of the term.']);
} else {
?>
<div class="t09-part">
<div class="ui-table-wrap">
  <table class="ui-table" id="report-rows">
    <caption class="bs2-visually-hidden"><?= bs2_e('Report of Class ' . $view['class_name'] . ', ' . $view['subject_name'] . ', ' . $title) ?></caption>
    <thead><tr><th scope="col">Student</th><th scope="col" class="ui-num">Result</th><th scope="col">Comment</th><th scope="col">Status</th><th scope="col" class="ui-end">Actions</th></tr></thead>
    <tbody>
<?php foreach ($rows as $sid => $r):
    $name = report_person_name($r['first_name'], $r['last_name']);
    $letter = grade_letter($r['result'], $view['bands']);
?>
      <tr id="student-<?= (int) $sid ?>">
        <th scope="row"><?php ui_identity(['name' => $name]); ?></th>
        <td class="ui-num" data-label="Result"><strong><?= bs2_e(report_result_label($r['result'])) ?></strong><?= $letter !== null ? ' ' . bs2_e($letter) : '' ?></td>
        <td data-label="Comment"><?= $r['comment'] !== null && trim($r['comment']) !== '' ? 'Written' : 'Missing' ?></td>
        <td data-label="Status"><?php ui_status($r['status']); ?></td>
        <td class="ui-end" data-label="Actions"><a class="ui-btn ui-btn--quiet" href="<?= bs2_e($here(['student' => $sid])) ?>"<?= $focus === $sid ? ' data-report-focus' : '' ?>>Open<span class="bs2-visually-hidden"> <?= bs2_e($name) ?></span></a></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
<ul class="ui-workcards" aria-label="<?= bs2_e('Report of Class ' . $view['class_name'] . ', ' . $view['subject_name']) ?>">
<?php foreach ($rows as $sid => $r):
    $name = report_person_name($r['first_name'], $r['last_name']);
    $letter = grade_letter($r['result'], $view['bands']);
    $result = $r['result'] === null ? 'No result yet' : report_result_label($r['result']) . ($letter !== null ? ' ' . $letter : '');
?>
  <li><a class="ui-workcards__link" href="<?= bs2_e($here(['student' => $sid])) ?>"<?= $focus === $sid ? ' data-report-focus' : '' ?>>
    <span class="ui-workcards__text"><strong><?= bs2_e($name) ?></strong><span><?= bs2_e($result . ' · ' . ($r['comment'] !== null && trim($r['comment']) !== '' ? 'comment written' : 'comment missing')) ?></span></span>
    <?php ui_status($r['status']); ?>
    <?= bs2_icon_svg('chevron-right', null, 18) ?>
  </a></li>
<?php endforeach; ?>
</ul>
<p class="ui-filters__count"><?= bs2_e('Shown: ' . count($rows) . ' of ' . $counts['students'] . ' students' . ($view['bands'] === null ? ' · percentages only: no approved grading scale' : '')) ?></p>
</div>
<?php
}

if ($view['history'] !== []) {
    ui_card_start(['title' => 'History', 'id' => 'history']);
    echo '<ul class="ui-list">';
    foreach ($view['history'] as $e) {
        $who = report_person_name($e['first_name'], $e['last_name']);
        ui_list_row(['title' => ($e['action'] === 'sent' ? 'Sent by ' : 'Returned by ') . $who . ($e['reason'] !== null ? ': “' . $e['reason'] . '”' : ''),
            'detail' => (new DateTimeImmutable((string) $e['occurred_at'], new DateTimeZone('UTC')))->setTimezone(timetable_zone())->format('j F Y, g:i A')]);
    }
    echo '</ul>';
    ui_card_end();
}

// Student panel.
if ($open !== null) {
    $r = $rows[$open];
    $name = report_person_name($r['first_name'], $r['last_name']);
    // Side panel (159:47358): header with Close, Key value rows 16 apart, the comment, Cancel and Save comment.
    $back = bs2_href($here(['focus' => $open]));
    echo '<dialog class="ui-dialog ui-sidepanel t09-panel" id="student-dialog" aria-labelledby="student-dialog-title" open data-bs2-modal data-bs2-return="' . bs2_e($back) . '">';
    $head = '<div class="ui-sidepanel__head"><h2 class="ui-sidepanel__title" id="student-dialog-title">' . bs2_e($name) . '</h2>'
        . '<a class="bs2-icon-btn bs2-icon-btn--plain" href="' . bs2_e($back) . '" aria-label="Close">' . bs2_icon_svg('close') . '</a></div>';
    $letter = grade_letter($r['result'], $view['bands']);
    $facts = static function () use ($r, $letter): void {
        ui_facts(['Result' => report_result_label($r['result']) . ($letter !== null ? ' ' . $letter : ''),
            'Graded work' => $r['works'] === 1 ? '1 piece' : $r['works'] . ' pieces']);
    };
    if ($editable) {
        echo '<form method="post" action="' . bs2_e($here()) . '" class="ui-sidepanel__form" data-bs2-guard>' . $head . '<div class="ui-sidepanel__body">';
        ui_csrf_input('csrf', teacher_csrf_token('report'));
        echo '<input type="hidden" name="action" value="report"><input type="hidden" name="op" value="comment"><input type="hidden" name="student" value="' . (int) $open . '">';
        $facts();
        ui_textarea(['id' => 'comment', 'label' => 'Comment', 'value' => $posted ?? (string) ($r['comment'] ?? ''), 'maxlength' => REPORT_COMMENT_MAX,
            'placeholder' => 'What went well, and what is the next step?',
            'hint' => 'Parents and the student read this text. ' . REPORT_COMMENT_MAX . ' characters at most.', 'error' => $fieldError]);
        echo '</div><div class="ui-sidepanel__actions">';
        echo '<a class="ui-btn ui-btn--secondary" href="' . bs2_e($back) . '">Cancel</a>';
        ui_button(['label' => 'Save comment']);
        echo '</div></form>';
    } else {
        echo $head . '<div class="ui-sidepanel__body">';
        $facts();
        echo '<div class="ui-field"><p class="ui-field__label">Comment</p><p>' . ($r['comment'] !== null ? nl2br(bs2_e($r['comment'])) : '<span class="ui-text-muted">No comment</span>') . '</p></div>';
        echo '</div><div class="ui-sidepanel__actions"><a class="ui-btn ui-btn--secondary" href="' . bs2_e($back) . '">Close</a></div>';
    }
    echo '</dialog>';
}

// Send dialog.
if ($ask === 'send' && $editable && $rows !== []) {
    // Dialog (159:47384): the part in the description; Students and Not ready as Key value rows; the alert; the buttons.
    ui_dialog_start(['id' => 'send-dialog', 'title' => 'Send to ' . $principal . '?', 'return' => $here(),
        'text' => 'Class ' . $view['class_name'] . ' · ' . $view['subject_name'] . ' · ' . $title]);
    echo '<div class="t09-send">';
    ui_facts(['Students' => (string) $counts['students'], 'Not ready' => (string) count($notReady)]);
    if ($notReady !== []) {
        ui_alert(['kind' => 'warning', 'title' => count($notReady) === 1 ? 'One student is not ready' : count($notReady) . ' students are not ready',
            'text' => trim($notReadyText . ' ' . ($names($rows, 'no_result') !== [] ? 'Students without a result are sent as “No result”.' : ''))]);
    }
    echo '<form method="post" action="' . bs2_e($here()) . '">';
    ui_csrf_input('csrf', teacher_csrf_token('report'));
    echo '<input type="hidden" name="action" value="report"><input type="hidden" name="op" value="send"><input type="hidden" name="revision" value="' . (int) $view['revision'] . '">';
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href' => $here(), 'label' => 'Keep working', 'variant' => 'secondary']);
    ui_button(['label' => 'Send report']);
    echo '</div></form></div>';
    ui_dialog_end();
}
teacher_page_end(['bs2-reports.js']);
