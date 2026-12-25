<?php
declare(strict_types=1);

/*
 * P-05 Communications (frame 161:19627; V2-15, portal/lib/communications.php). The principal sends one message
 * to families, students or teachers of the school, a grade or a class: Review message opens the review dialog with
 * the real recipient count, and Send records it with that count (a different count is refused). Sent messages show
 * the text results from the outbox (Simulated outside production). Families you can reach counts phones without
 * showing any number. Review a conversation is offered only to reviewers named by an administrator; every look
 * needs a reason and is recorded (DR-03). The principal's own conversations with families are listed too.
 *
 * Deviations, recorded in the V2-15 handoff: "Teachers of the school" is an added audience (principal to teachers);
 * the "Chosen families" scope of the frame is left out; the Recipients column replaces Families because the
 * audiences differ; "Your conversations" is added for the principal's own family conversations (the only place
 * where family replies are found, so it stays).
 * Review step (spec update, 161:20911): Show until is asked in Review announcement, not in the form; All families
 * gets the short confirm dialog (118:6205). Open a conversation keeps a Search button so it works without script.
 */

require_once dirname(__DIR__, 3) . '/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/communications.php';

principal_precheck();
$context = principal_context(require_role(ROLE_PRINCIPAL));
$db = $context['db'];
$me = (int) $context['viewer']['userID'];
$school = (int) $context['school'];
$self = principal_url('communications');

const P05_TO = [
    'families-school' => 'All families', 'families-grade' => 'Families of one grade', 'families-class' => 'Families of one class',
    'students-school' => 'All students', 'students-grade' => 'Students of one grade', 'students-class' => 'Students of one class',
    'teachers-school' => 'Teachers of the school',
];
const P05_TEMPLATES = [
    'general' => ['General announcement', ''],
    'event' => ['Event reminder', 'Reminder: [event] is on [day] at [time] in [place].'],
    'form' => ['Form reminder', 'Please return the signed [form] by [day].'],
    'closing' => ['Early closing', 'School closes early on [day] at [time].'],
];

$errors = [];
$formError = null;
$review = null;
$form = ['to' => 'families-class', 'class' => '', 'grade' => '', 'template' => 'general', 'body' => '', 'show_until' => ''];
$detailId = auth_positive_id($_GET['a'] ?? null);
$detailError = null;
$reviewOpen = isset($_GET['review']);
$reviewErrors = [];
$reviewForm = ['person' => is_string($_GET['person'] ?? null) ? trim($_GET['person']) : '', 'conversation' => null, 'kind' => '', 'reason' => ''];

/** [audience, scope, scope_id] from the form, or field errors. */
$target = static function (array $form, array &$errors): array {
    $to = isset(P05_TO[$form['to']]) ? $form['to'] : null;
    if ($to === null) {
        $errors['to'] = 'Choose who receives it.';
        return ['', '', null];
    }
    [$audience, $scope] = explode('-', $to);
    $id = $scope === 'class' ? auth_positive_id($form['class']) : ($scope === 'grade' ? auth_positive_id($form['grade']) : null);
    if ($scope !== 'school' && $id === null) {
        $errors[$scope] = $scope === 'class' ? 'Choose a class.' : 'Choose a grade.';
    }
    return [$audience, $scope, $id];
};

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && isset($_GET['reach'])) {
    header('Content-Type: application/json; charset=utf-8');
    $scope = $_GET['scope'] ?? null;
    $id = auth_positive_id($_GET['id'] ?? null);
    if (!is_string($scope) || !in_array($scope, ['school', 'class', 'grade'], true)
        || ($scope === 'school') !== ($id === null)) {
        http_response_code(400);
        echo '{}';
        exit;
    }
    try {
        $verifiedSchool = comm_principal_school($db, $me);
        if ($verifiedSchool !== $school) {
            throw new SchoolScopeDenied();
        }
        if (($_GET['who'] ?? '') === 'students') {
            // The text under the form title for students: how many see it (frame 161:19627).
            echo json_encode(['students' => count(comm_audience($db, $verifiedSchool, 'students', $scope, $id))], JSON_THROW_ON_ERROR);
            exit;
        }
        $people = comm_audience($db, $verifiedSchool, 'families', $scope, $id);
        $withPhone = count(comm_parents_with_phone($db, array_keys($people)));
        echo json_encode(['with_phone'=>$withPhone, 'without_phone'=>count($people)-$withPhone], JSON_THROW_ON_ERROR);
    } catch (SchoolScopeDenied) {
        http_response_code(403);
        echo '{}';
    } catch (Throwable $e) {
        http_response_code(503);
        error_log('[principal] Recipient counts unavailable (' . get_class($e) . ').');
        echo '{}';
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;
    if ($action === 'announce') {
        foreach (array_keys($form) as $k) {
            $form[$k] = is_string($_POST[$k] ?? null) ? $_POST[$k] : $form[$k];
        }
        $op = in_array($_POST['op'] ?? null, ['send', 'edit'], true) ? $_POST['op'] : 'review';
        if ($op === 'edit') {
            // Keep editing: back to the form with the text, nothing checked or sent.
        } elseif (!principal_csrf_valid('announce', $_POST['csrf'] ?? null)) {
            http_response_code(400);
            $formError = 'This form has expired. Your text is still here. Review it again.';
        } else {
            [$audience, $scope, $scopeId] = $target($form, $errors);
            try {
                comm_body($form['body']);
            } catch (CommInputInvalid $e) {
                $errors += $e->fields;
            }
            if (!isset($errors['body']) && preg_match('/\[[^\]]*\]/u', $form['body']) === 1) {
                $errors['body'] = 'Replace the words in square brackets with the real details.';
            }
            if ($audience === 'students' && $op === 'send') {
                comm_show_until($form['show_until'], $errors);
            }
            // A wrong Show until keeps the review dialog open with the error at the field.
            $untilOnly = array_keys($errors) === ['show_until'];
            if ($errors !== [] && !$untilOnly) {
                http_response_code(422);
            } else {
                try {
                    if ($op === 'send' && !$untilOnly) {
                        $sent = comm_announcement_send($db, $me, ['audience' => $audience, 'scope' => $scope, 'scope_id' => $scopeId, 'body' => $form['body'],
                            'show_until' => $form['show_until'], 'expected' => (int) ($_POST['expected'] ?? -1)]);
                        $who = ['families' => 'families', 'students' => 'students', 'teachers' => 'teachers'][$audience];
                        principal_redirect(principal_url('communications', ['a' => $sent['announcement']]),
                            'Sent to ' . $sent['recipients'] . ' ' . $who . ($audience === 'families' ? ': ' . $sent['texts'] . ($sent['texts'] === 1 ? ' text message queued' : ' text messages queued')
                                . (notify_is_simulated() ? '. Test environment: nothing is sent' : '') : '') . '.');
                    }
                    $review = comm_announcement_preview($db, $me, $audience, $scope, $scopeId, trim($form['body'])) + ['audience' => $audience];
                    if ($review['recipients'] === 0) {
                        $review = null;
                        $errors['to'] = 'Nobody is in this group yet. Choose another.';
                        http_response_code(422);
                    } elseif ($audience === 'students' && $review['recipients'] < COMM_MIN_STUDENTS) {
                        $review = null;
                        $errors['to'] = 'A message to students needs at least ' . COMM_MIN_STUDENTS . ' students. Write to one family instead.';
                        http_response_code(422);
                    } elseif ($untilOnly) {
                        http_response_code(422);
                    }
                } catch (SchoolStateConflict $e) {
                    http_response_code(409);
                    if ($e->getMessage() === 'count') {
                        $review = comm_announcement_preview($db, $me, $audience, $scope, $scopeId, trim($form['body'])) + ['audience' => $audience];
                        $formError = 'The number of recipients changed to ' . $review['recipients'] . '. Check it and send again.';
                    } else {
                        $errors['to'] = 'Nobody in this group can receive it now. Choose another.';
                    }
                } catch (CommInputInvalid $e) {
                    http_response_code(422);
                    $errors += $e->fields;
                } catch (SchoolScopeDenied) {
                    http_response_code(403);
                    $errors['to'] = 'This class or grade is not at your school.';
                } catch (Throwable $e) {
                    error_log('[principal] Announcement failed (' . get_class($e) . ').');
                    http_response_code(503);
                    $formError = 'Nothing was sent. Try again in a few minutes.';
                }
            }
        }
    } elseif ($action === 'withdraw-announcement') {
        $detailId = auth_positive_id($_POST['announcement'] ?? null);
        if (!principal_csrf_valid('withdraw-announcement', $_POST['csrf'] ?? null) || $detailId === null) {
            http_response_code(400);
            $detailError = 'This form has expired. Nothing was changed.';
        } else {
            try {
                comm_announcement_withdraw($db, $me, $detailId, $_POST['reason'] ?? null);
                principal_redirect(principal_url('communications', ['a' => $detailId]), 'Message taken back. Readers no longer see it; waiting text messages were cancelled.');
            } catch (CommInputInvalid) {
                http_response_code(422);
                $detailError = 'Write the reason for taking it back.';
            } catch (SchoolStateConflict) {
                http_response_code(409);
                $detailError = 'This message was already taken back.';
            } catch (Throwable $e) {
                if (!$e instanceof SchoolScopeDenied) {
                    error_log('[principal] Withdraw failed (' . get_class($e) . ').');
                }
                http_response_code($e instanceof SchoolScopeDenied ? 403 : 503);
                $detailError = 'Nothing was changed. Try again in a few minutes.';
            }
        }
    } elseif ($action === 'review-open') {
        $reviewOpen = true;
        $reviewForm = ['person' => is_string($_POST['person'] ?? null) ? trim($_POST['person']) : '', 'conversation' => auth_positive_id($_POST['conversation'] ?? null),
            'kind' => is_string($_POST['reason_kind'] ?? null) ? $_POST['reason_kind'] : '', 'reason' => is_string($_POST['reason'] ?? null) ? $_POST['reason'] : ''];
        if (!principal_csrf_valid('review-open', $_POST['csrf'] ?? null)) {
            http_response_code(400);
            $reviewErrors['form'] = 'This form has expired. Nothing was opened.';
        } elseif ($reviewForm['conversation'] === null) {
            http_response_code(422);
            $reviewErrors['conversation'] = 'Choose a conversation.';
        } else {
            try {
                $access = comm_review_request($db, $me, $school, $reviewForm['conversation'], $reviewForm['kind'], $reviewForm['reason']);
                header('Location: ' . principal_url('conversation', ['access' => $access]), true, 303);
                exit;
            } catch (CommInputInvalid $e) {
                http_response_code(422);
                $reviewErrors = $e->fields;
            } catch (SchoolScopeDenied) {
                http_response_code(403);
                $reviewErrors['form'] = 'You cannot open this conversation. Only named reviewers can, for a conversation of your school.';
            } catch (Throwable $e) {
                error_log('[principal] Review access failed (' . get_class($e) . ').');
                http_response_code(503);
                $reviewErrors['form'] = 'Nothing was opened. Try again in a few minutes.';
            }
        }
    }
}

try {
    $classes = document_school_classes($db, $school);
    $grades = document_school_grades($db, $school);

    $families = comm_audience($db, $school, 'families', 'school', null);
    $phones = comm_parents_with_phone($db, array_keys($families));
    $reviewer = comm_is_reviewer($db, $me, $school);
    $org = document_school_org($db, $school);
    $keep = $org !== null ? comm_retention_days($db, $org) : null;
    $mine = comm_list($db, $me);
    $detail = $detailId !== null ? comm_announcement_detail($db, $me, $detailId) : null;
} catch (Throwable $e) {
    if (!$e instanceof SchoolScopeDenied) {
        error_log('[principal] Communications unavailable (' . get_class($e) . ').');
    }
    http_response_code($e instanceof SchoolScopeDenied ? 404 : 503);
    principal_page_start($context, 'Communications', 'communications');
    shell_state($e instanceof SchoolScopeDenied
        ? ['kind' => 'not_found', 'title' => 'Message not found', 'text' => 'It may belong to another school.', 'action' => ['href' => $self, 'label' => 'Back to communications']]
        : ['kind' => 'error', 'title' => 'Communications not available', 'text' => 'Nothing was changed. Try again in a few minutes.', 'action' => ['href' => $self, 'label' => 'Try again']]);
    principal_page_end();
    exit;
}
$sent = null;
try {
    $sent = comm_announcements_sent($db, $me);
} catch (Throwable $e) {
    error_log('[principal] Sent messages unavailable (' . get_class($e) . ').');
}
$classOptions = [];
foreach ($classes as $id => $label) {
    $size = count(document_class_students($db, $school, (int) $id));
    $classOptions[$id] = $label . ' · ' . $size . ($size === 1 ? ' student' : ' students');
}
$withPhone = count($phones);
$allFamilies = count($families);
$unreadMine = count(array_filter($mine, static fn(array $c): bool => $c['unread'] > 0));
$audienceNow = explode('-', isset(P05_TO[$form['to']]) ? $form['to'] : 'families-class')[0];
$cardSub = match ($audienceNow) {
    'students' => 'Students see it on their Overview. They cannot answer.',
    'teachers' => 'Teachers see it in Messages. They cannot answer.',
    default => 'Families see it in the portal. Families who chose text messages also get a text.',
};
// Helper under Message (frame 161:19627): the character count, then what happens to the text.
$hint = static function (string $audience, string $body): string {
    $n = mb_strlen(trim($body));
    return $n . ($n === 1 ? ' character. ' : ' characters. ') . ($audience === 'families'
        ? COMM_TEXT_LENGTH . ' fit in one text message.'
        : 'Shown in the portal, not sent as a text message.');
};

principal_page_start($context, 'Communications', 'communications', [
    'description' => 'Messages from ' . $context['school_name'] . ' to families and students',
    'css' => ['css/bs2-principal-communications.css'],
    'alerts' => array_values(array_filter([
        ($n = principal_flash()) !== null ? ['kind' => 'success', 'title' => $n] : null,
        notify_is_simulated() ? ['kind' => 'info', 'title' => 'Test environment', 'text' => 'Messages are simulated. No SMS or email is sent.'] : null,
    ])),
]);
?>
<div class="ui-grid p05">
  <div class="ui-stack">
<?php
ui_card_start(['title' => 'Send a message', 'id' => 'send', 'class' => 'p05-compose']);
if ($formError !== null && $review === null) {
    ui_alert(['kind' => 'error', 'title' => 'Not sent', 'text' => $formError]);
}
?>
    <p class="p05-reach-summary" aria-live="polite" data-p05-reach
        data-students="Students see it on their Overview. They cannot answer."
        data-teachers="Teachers see it in Messages. They cannot answer."><?= bs2_e($cardSub) ?></p>
    <form method="post" action="<?= bs2_e($self) ?>#send-title" class="ui-compose" data-bs2-guard data-bs2-compose>
      <?php ui_csrf_input('csrf', principal_csrf_token('announce')); ?>
      <input type="hidden" name="action" value="announce">
      <input type="hidden" name="op" value="review">
      <div class="ui-form-pair">
<?php
ui_select(['id' => 'to', 'label' => 'To', 'options' => P05_TO, 'selected' => $form['to'], 'error' => $errors['to'] ?? '']);
echo '<div class="ui-stack">';
if ($classOptions !== []) {
    echo '<div data-scope="class"' . (str_ends_with($form['to'], '-class') ? '' : ' hidden') . '>';
    ui_select(['id' => 'class', 'label' => 'Class', 'placeholder' => 'Choose a class', 'options' => $classOptions, 'selected' => $form['class'] !== '' ? $form['class'] : null,
        'error' => $errors['class'] ?? '']);
    echo '</div>';
}
if ($grades !== []) {
    echo '<div data-scope="grade"' . (str_ends_with($form['to'], '-grade') ? '' : ' hidden') . '>';
    ui_select(['id' => 'grade', 'label' => 'Grade', 'placeholder' => 'Choose a grade', 'options' => $grades, 'selected' => $form['grade'] !== '' ? $form['grade'] : null,
        'error' => $errors['grade'] ?? '']);
    echo '</div>';
}
echo '</div>';
?>
      </div>
      <input type="hidden" name="show_until" value="<?= bs2_e($form['show_until']) ?>">
<?php
ui_select(['id' => 'template', 'label' => 'Start from', 'options' => array_map(static fn(array $t): string => $t[0], P05_TEMPLATES), 'selected' => $form['template']]);
ui_textarea(['id' => 'body', 'name' => 'body', 'label' => 'Message', 'value' => $form['body'], 'maxlength' => COMM_BODY_MAX, 'required' => true,
    'error' => $errors['body'] ?? '', 'hint' => $hint($audienceNow, $form['body'])]);
?>
      <script type="application/json" id="compose-templates"><?= json_encode(array_map(static fn(array $t): string => $t[1], P05_TEMPLATES), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?></script>
      <div><?php ui_button(['label' => 'Review message', 'variant' => 'primary']); ?></div>
    </form>
<?php
ui_card_end();

ui_card_start(['title' => 'Sent messages', 'id' => 'sent', 'class' => 'p05-sent']);
if ($sent === null) {
    ui_state(['kind'=>'unavailable','title'=>'Sent messages not available','text'=>'We could not load the list. You can still write a message.',
        'heading_level'=>3,'action'=>['href'=>$self.'#sent-title','label'=>'Try again']]);
} elseif ($sent === []) {
    ui_state(['kind'=>'empty','title'=>'No messages sent yet','text'=>'Messages you send appear here with their result.','heading_level'=>3]);
} else {
?>
    <div class="ui-table-wrap p05-sent-table">
      <table class="ui-table">
        <caption class="bs2-visually-hidden">Messages sent from your school, newest first</caption>
        <thead><tr><th scope="col">Message</th><th scope="col">Sent</th><th scope="col" class="ui-num"><?= count(array_filter($sent, static fn(array $row): bool => $row['audience'] !== 'families')) === 0 ? 'Families' : 'Recipients' ?></th><th scope="col">Result</th></tr></thead>
        <tbody>
<?php foreach ($sent as $a):
        $status = $a['withdrawn_at'] !== null ? ['kind' => 'neutral', 'label' => 'Taken back'] : ($a['audience'] === 'families' ? comm_counts_status($a['results']) : ['kind' => 'neutral', 'label' => 'Portal only']);
        ?>
          <tr>
            <th scope="row"><a class="ui-identity__text" href="<?= bs2_e(principal_url('communications', ['a' => (int) $a['announcement_id']])) ?>#detail-dialog"><strong><?= bs2_e($a['title']) ?></strong><small><?= bs2_e($a['scope_label']) ?></small></a></th>
            <td data-label="Sent" class="ui-nowrap"><?= bs2_e((new DateTimeImmutable($a['sent_at'], new DateTimeZone('UTC')))->setTimezone(timetable_zone())->format('j M')) ?></td>
            <td class="ui-num" data-label="Recipients"><?= (int) $a['recipients'] ?></td>
            <td data-label="Result"><?php ui_status($status); ?></td>
          </tr>
<?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <ul class="ui-list p05-sent-list">
<?php foreach ($sent as $a):
    $status = $a['withdrawn_at'] !== null ? ['kind'=>'neutral','label'=>'Taken back']
        : ($a['audience'] === 'families' ? comm_counts_status($a['results']) : ['kind'=>'neutral','label'=>'Portal only']);
    $date = (new DateTimeImmutable($a['sent_at'], new DateTimeZone('UTC')))->setTimezone(timetable_zone())->format('j M');
    ui_list_row(['title'=>$a['title'], 'detail'=>$a['scope_label'].' · '.$date.' · '.number_format((int)$a['recipients']).' recipients',
        'status'=>$status, 'href'=>principal_url('communications', ['a'=>(int)$a['announcement_id']]).'#detail-dialog']);
endforeach; ?>
    </ul>
<?php
}
ui_card_end();

echo '<details class="ui-card p05-conversations"><summary>Your conversations</summary>';
if ($mine === []) {
    echo '<p class="ui-text-muted">None yet. To write to the family of one student, open the student and choose Write to the family.</p>';
} else {
    echo '<ul class="ui-list">';
    foreach ($mine as $c) {
        ui_list_row(['href' => principal_url('conversation', ['c' => $c['conversation_id']]), 'title' => implode(', ', $c['others']) ?: 'Family',
            'detail' => 'About ' . $c['student_name'] . ' · ' . $c['topic_label'] . ' · ' . comm_when($c['last_at'], timetable_zone()->getName()),
            'status' => $c['unread'] > 0 ? ['kind' => 'info', 'label' => 'New'] : ($c['last_from_me'] ? ['kind' => 'success', 'label' => 'Responded'] : null)]);
    }
    echo '</ul>';
}
echo '</details>';
?>
  </div>
  <div class="ui-stack">
<?php
ui_card_start(['title' => 'Families you can reach', 'id' => 'reach', 'class' => 'p05-reach']);
ui_facts(['With a phone number' => $withPhone . ' of ' . $allFamilies, 'Without a phone number' => (string) ($allFamilies - $withPhone)]);
if ($allFamilies - $withPhone > 0) {
    echo '<div class="ui-card__actions">';
    ui_link_button(['href' => principal_url('communications', ['nophone' => 1]) . '#nophone-dialog', 'label' => 'See families without a number', 'variant' => 'secondary']);
    echo '</div>';
}
ui_card_end();

if ($reviewer) {
    ui_card_start(['title' => 'Review a conversation', 'id' => 'review', 'class' => 'p05-reviewer']);
    echo '<p class="p05-note">Only named reviewers see this card. Every access is recorded.</p><div class="ui-card__actions">';
    ui_link_button(['href' => principal_url('communications', ['review' => 1]) . '#review-dialog', 'label' => 'Open a conversation', 'variant' => 'secondary']);
    echo '</div>';
    ui_card_end();
}

ui_card_start(['title' => 'Message rules', 'id' => 'rules', 'class' => 'p05-rules',
    'sub' => 'Set by the approved policy']);
echo '<p class="p05-note">The people in a conversation can read it. Named reviewers need a reason.</p>';
ui_facts(['Kept for' => $keep === null ? 'Not set yet' : $keep . ' days', 'Who can read' => 'People in it, reviewers']);
ui_card_end();
?>
  </div>
</div>
<?php
// Review step (frames 118:6172, 118:6205, 161:20911): the real count, then Send. All families get the
// short confirm dialog; students choose Show until here; teachers read it in Messages.
if ($review !== null) {
    [$audience] = explode('-', $form['to']);
    $label = $review['label'];
    $n = $review['recipients'];
    $confirmAll = $form['to'] === 'families-school';
    $sendLabel = match ($audience) {
        'students' => 'Show to ' . $n . ($n === 1 ? ' student' : ' students'),
        'teachers' => 'Send to ' . $n . ($n === 1 ? ' teacher' : ' teachers'),
        default => 'Send to ' . $n . ($n === 1 ? ' family' : ' families'),
    };
    if ($confirmAll) {
        echo '<dialog class="ui-dialog p05-confirm" id="review-message" role="alertdialog" aria-labelledby="review-message-title" aria-describedby="review-message-text" open data-bs2-modal data-bs2-return="' . bs2_e(bs2_href($self)) . '">';
        echo '<h2 class="ui-dialog__title" id="review-message-title">Send to all families?</h2>';
        echo '<p class="ui-dialog__text" id="review-message-text">' . $n . ($n === 1 ? ' family gets' : ' families get') . ' this message. A text message cannot be taken back.</p>';
    } else {
        ui_dialog_start(['id' => 'review-message', 'title' => $audience === 'families' ? 'Review message' : 'Review announcement', 'return' => $self, 'text' => $label]);
    }
    echo '<div class="p05-review">';
    if ($formError !== null) {
        ui_alert(['kind' => 'warning', 'title' => 'Check before sending', 'text' => $formError]);
    }
?>
  <form method="post" action="<?= bs2_e($self) ?>" id="review-form">
    <?php ui_csrf_input('csrf', principal_csrf_token('announce')); ?>
    <input type="hidden" name="action" value="announce">
    <input type="hidden" name="op" value="send">
    <input type="hidden" name="expected" value="<?= (int) $n ?>">
<?php foreach (array_diff(['to', 'class', 'grade', 'template', 'body', 'show_until'], $audience === 'students' ? ['show_until'] : []) as $k): ?>
    <input type="hidden" name="<?= $k ?>" value="<?= bs2_e($form[$k]) ?>">
<?php endforeach;
    if (!$confirmAll) {
        if ($audience === 'families') {
            ui_facts(['Families' => (string) $n,
                'Text messages' => $review['texts'] . ($review['texts'] === 1 ? ' family' : ' families'),
                'No phone number' => $review['no_phone'] . ', portal only',
                'Length' => $review['text_count'] . ($review['text_count'] === 1 ? ' text message' : ' text messages')], 'p05-kv');
        } else {
            ui_facts([$audience === 'students' ? 'Students' : 'Teachers' => (string) $n], 'p05-kv');
        }
        if ($audience === 'students') {
            ui_field(['id' => 'show_until', 'name' => 'show_until', 'label' => 'Show until', 'value' => $form['show_until'], 'maxlength' => 10, 'required' => true,
                'error' => $errors['show_until'] ?? '', 'hint' => 'MM/DD/YYYY. At most ' . COMM_SHOW_DAYS_MAX . ' days']);
        }
        echo '<p class="p05-review__body">' . nl2br(bs2_e(trim($form['body']))) . '</p>';
        if ($audience !== 'families') {
            ui_alert($audience === 'students'
                ? ['kind' => 'info', 'title' => 'Only in the student portal', 'text' => 'No text message is sent. Students cannot answer.']
                : ['kind' => 'info', 'title' => 'Only in Messages', 'text' => 'No text message is sent. Teachers cannot answer.']);
        }
    }
?>
    <div class="ui-dialog__actions">
      <button class="ui-btn ui-btn--secondary" type="submit" name="op" value="edit" formaction="<?= bs2_e($self) ?>#send-title" formnovalidate><span class="ui-btn__label">Keep editing</span></button>
      <?php ui_button(['label' => $sendLabel, 'variant' => 'primary']); ?>
    </div>
  </form>
<?php
    echo '</div>';
    ui_dialog_end();
}

// One sent message: results per recipient (names only) and Take back.
if ($detail !== null) {
    ui_dialog_start(['id' => 'detail-dialog', 'title' => $detail['title'], 'return' => $self]);
    if ($detailError !== null) {
        ui_alert(['kind' => 'error', 'title' => 'Not changed', 'text' => $detailError]);
    }
    $r = $detail['results'];
    ui_facts(['To' => $detail['scope_label'], 'Sent by' => $detail['sender'], 'Sent' => comm_when($detail['sent_at'], timetable_zone()->getName(), true),
        'Recipients' => (string) $detail['recipients'], 'Read in the portal' => (string) (int) school_query($db, 'SELECT COUNT(*) FROM announcement_recipient WHERE announcement_id=? AND read_at IS NOT NULL', [$detailId])->fetchColumn(),
        'Text messages' => $r['total'] === 0 ? 'None' : implode(', ', array_filter([$r['waiting'] ? $r['waiting'] . ' waiting' : '', $r['simulated'] ? $r['simulated'] . ' simulated' : '',
            $r['accepted'] ? $r['accepted'] . ' accepted' : '', $r['delivered'] ? $r['delivered'] . ' delivered' : '', $r['failed'] ? $r['failed'] . ' failed' : '', $r['not_sent'] ? $r['not_sent'] . ' not sent' : '']))]
        + ($detail['show_until'] !== null ? ['Shown until' => (new DateTimeImmutable($detail['show_until']))->format('m/d/Y')] : [])
        + ($detail['withdrawn_at'] !== null ? ['Taken back' => comm_when($detail['withdrawn_at'], timetable_zone()->getName(), true) . ' · ' . $detail['withdraw_reason']] : []));
    echo '<blockquote class="ui-quote">' . nl2br(bs2_e($detail['body'])) . '</blockquote>';
    if ($detail['rows'] !== []) {
        echo '<h3 class="ui-dialog__subtitle">Text message results</h3><ul class="ui-list">';
        foreach ($detail['rows'] as $row) {
            ui_list_row(['title' => $row['name'], 'detail' => (string) ($row['detail'] ?? ''), 'status' => ['kind' => $row['kind'], 'label' => $row['label']]]);
        }
        echo '</ul>';
    }
    if ($detail['withdrawn_at'] === null) {
        echo '<form method="post" action="' . bs2_e($self) . '" class="ui-stack">';
        ui_csrf_input('csrf', principal_csrf_token('withdraw-announcement'));
        echo '<input type="hidden" name="action" value="withdraw-announcement"><input type="hidden" name="announcement" value="' . (int) $detailId . '">';
        ui_textarea(['id' => 'withdraw-reason', 'name' => 'reason', 'label' => 'Reason for taking it back', 'maxlength' => COMM_REASON_MAX,
            'hint' => 'Readers no longer see it. Text messages already sent cannot be taken back.']);
        echo '<div class="ui-dialog__actions">';
        ui_link_button(['href' => $self, 'label' => 'Close', 'variant' => 'secondary']);
        ui_button(['label' => 'Take back', 'variant' => 'danger']);
        echo '</div></form>';
    }
    ui_dialog_end();
}

// Families without a phone number: names and their children only.
if (isset($_GET['nophone'])) {
    $students = document_school_student_ids($db, $school);
    $links = $students === [] ? [] : document_linked_parents($db, $students);
    $rows = [];
    foreach ($links as $student => $parents) {
        foreach ($parents as $p) {
            if (!isset($phones[(int) $p])) {
                $rows[(int) $p][] = comm_person($db, (int) $student)['name'];
            }
        }
    }
    ui_dialog_start(['id' => 'nophone-dialog', 'title' => 'Families without a phone number', 'return' => $self,
        'text' => 'They read messages in the portal only. The school office can add a number with the family.']);
    echo '<ul class="ui-list">';
    foreach ($rows as $p => $children) {
        ui_list_row(['title' => comm_person($db, $p)['name'], 'detail' => 'Family of ' . implode(', ', $children)]);
    }
    echo '</ul><div class="ui-dialog__actions">';
    ui_link_button(['href' => $self, 'label' => 'Close', 'variant' => 'secondary']);
    echo '</div>';
    ui_dialog_end();
}

// Review a conversation (named reviewers only): find by a person's name, then a reason, then one recorded look.
if ($reviewOpen && $reviewer) {
    $matches = comm_review_search($db, $me, $school, $reviewForm['person']);
    ui_dialog_start(['id' => 'review-dialog', 'title' => 'Open a conversation', 'return' => $self,
        'text' => 'Your name, the reason and the time are recorded']);
    if (isset($reviewErrors['form'])) {
        ui_alert(['kind' => 'error', 'title' => 'Not opened', 'text' => $reviewErrors['form']]);
    }
    echo '<form method="get" action="' . bs2_e($self) . '#review-dialog" class="ui-filters" role="search"><input type="hidden" name="review" value="1"><div class="ui-filters__search">';
    ui_field(['id' => 'person', 'name' => 'person', 'type' => 'search', 'label' => 'Person in the conversation', 'value' => $reviewForm['person'], 'maxlength' => 80,
        'hint' => 'At least 2 letters of a name. Only names are searched, never the text.']);
    echo '</div>';
    ui_button(['label' => 'Search', 'variant' => 'secondary', 'icon' => 'search']);
    echo '</form>';
    if ($reviewForm['person'] !== '' && $matches === []) {
        echo '<p class="ui-text-muted" role="status">No conversation at your school includes this name.</p>';
    } elseif ($matches !== []) {
        echo '<form method="post" action="' . bs2_e($self) . '" class="ui-stack">';
        ui_csrf_input('csrf', principal_csrf_token('review-open'));
        echo '<input type="hidden" name="action" value="review-open"><input type="hidden" name="person" value="' . bs2_e($reviewForm['person']) . '">';
        $found = [];
        foreach ($matches as $m) {
            $found[(int) $m['conversation_id']] = implode(' and ', $m['people']) . ' · about ' . $m['student_name'] . ' · ' . $m['topic_label']
                . ' · ' . comm_when($m['started_at'], timetable_zone()->getName());
        }
        ui_select(['id' => 'conversation', 'label' => 'Conversation', 'options' => $found, 'required' => true,
            'placeholder' => count($found) === 1 ? '' : 'Choose a conversation',
            'selected' => $reviewForm['conversation'] !== null ? (string) $reviewForm['conversation'] : (count($found) === 1 ? (string) array_key_first($found) : null),
            'error' => $reviewErrors['conversation'] ?? '']);
        ui_select(['id' => 'reason_kind', 'label' => 'Kind of reason', 'placeholder' => 'Choose', 'options' => COMM_REVIEW_REASONS, 'selected' => $reviewForm['kind'] !== '' ? $reviewForm['kind'] : null,
            'error' => $reviewErrors['reason_kind'] ?? '']);
        ui_textarea(['id' => 'reason', 'name' => 'reason', 'label' => 'Reason', 'value' => $reviewForm['reason'], 'maxlength' => COMM_REASON_MAX, 'required' => true,
            'error' => $reviewErrors['reason'] ?? '', 'hint' => 'Recorded with your name. The access ends when you leave the conversation or after ' . COMM_REVIEW_MINUTES . ' minutes.']);
        echo '<div class="ui-dialog__actions">';
        ui_link_button(['href' => $self, 'label' => 'Cancel', 'variant' => 'secondary']);
        ui_button(['label' => 'Open conversation', 'variant' => 'primary']);
        echo '</div></form>';
    }
    ui_dialog_end();
}
principal_page_end(['bs2-messages.js','bs2-principal-communications.js']);
