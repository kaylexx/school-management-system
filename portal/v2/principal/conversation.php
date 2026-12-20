<?php
declare(strict_types=1);

/*
 * P-05 Conversation (frame 161:20214; V2-15, portal/lib/communications.php). Three uses:
 *   ?access=ID   a named reviewer reads one conversation once, read only, after giving a reason on P-05 (DR-03).
 *                The look is recorded; reloading the page or coming back later needs a new reason.
 *   ?c=ID        the principal's own conversation with a family: read (marks it read) and answer.
 *   ?student=ID  write to the verified family of one student of the school (from the P-07 student record).
 * The reviewer page follows the frame; the participant and new-conversation views reuse it (added for the owner's
 * V2-15 request "authorized communication with verified families"; recorded in the handoff).
 */

require_once dirname(__DIR__, 3) . '/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/communication_views.php';

principal_precheck();
$context = principal_context(require_role(ROLE_PRINCIPAL));
$db = $context['db'];
$me = (int) $context['viewer']['userID'];
$school = (int) $context['school'];
$zone = timetable_zone()->getName();
$access = auth_positive_id($_GET['access'] ?? null);
$conversation = auth_positive_id($_GET['c'] ?? $_POST['conversation'] ?? null);
$student = auth_positive_id($_GET['student'] ?? $_POST['student'] ?? null);
$crumbs = [['label' => 'Dashboard', 'href' => principal_url('dashboard')], ['label' => 'Communications', 'href' => principal_url('communications')], ['label' => 'Conversation', 'href' => null]];
$error = null;
$fieldErrors = [];
$text = is_string($_POST['body'] ?? null) ? $_POST['body'] : '';
$topic = is_string($_POST['topic'] ?? null) ? $_POST['topic'] : '';

$stop = static function (int $code, array $state) use ($context, $crumbs): never {
    http_response_code($code);
    principal_page_start($context, 'Conversation', 'conversation', ['breadcrumbs' => $crumbs]);
    shell_state($state + ['action' => ['href' => principal_url('communications'), 'label' => 'Back to communications']]);
    principal_page_end();
    exit;
};

// A reviewer's one recorded look.
if ($access !== null) {
    try {
        $view = comm_review_view($db, $me, $school, $access);
    } catch (SchoolScopeDenied) {
        $stop(403, ['kind' => 'denied', 'title' => 'This access has ended', 'text' => 'Each look is recorded once. To read the conversation again, open it from Communications with a reason.']);
    } catch (Throwable $e) {
        error_log('[principal] Review view failed (' . get_class($e) . ').');
        $stop(503, ['kind' => 'error', 'title' => 'Conversation not available', 'text' => 'Nothing was recorded as read. Try again in a few minutes.']);
    }
    $a = $view['access'];
    $opened = comm_when($a['opened_at'], $zone, true);
    principal_page_start($context, 'Conversation', 'conversation', ['hidden' => true, 'breadcrumbs' => $crumbs,
        'alerts' => [['kind' => 'info', 'title' => 'You read this as a reviewer',
            'text' => 'Reason: ' . (COMM_REVIEW_REASONS[$a['reason_kind']] ?? 'Other') . ': ' . $a['reason'] . '. Opened ' . $opened . '. You cannot write or delete.']]]);
    echo '<div class="ui-grid ui-grid--main-aside-wide"><section class="ui-card" aria-labelledby="conversation-title">';
    echo '<div class="ui-card__head"><div><h1 class="ui-card__title ui-card__title--page" id="conversation-title">' . bs2_e(implode(' and ', $view['people'])) . '</h1>'
        . '<p class="ui-card__sub">About ' . bs2_e($view['student_name'] . ' · ' . $view['topic_label']) . '</p></div></div>';
    comm_thread_view($view['items'], $zone, null);
    echo '</section><div class="ui-stack">';
    ui_card_start(['title' => 'This access', 'id' => 'access']);
    ui_facts(['Reviewer' => comm_person($db, $me)['name'], 'Opened' => $opened, 'Ends' => 'When you leave']);
    ui_card_end();
    ui_card_start(['title' => 'Earlier access', 'id' => 'earlier']);
    echo '<ul class="ui-list">';
    if ($view['earlier'] === []) {
        ui_list_row(['title' => 'Nobody before you', 'detail' => 'Every access is listed here']);
    }
    foreach ($view['earlier'] as $e) {
        ui_list_row(['title' => $e['who'], 'detail' => $e['reason_label'] . ' · ' . comm_when($e['opened_at'], $zone, true)]);
    }
    echo '</ul>';
    ui_card_end();
    echo '</div></div>';
    principal_page_end();
    exit;
}

// Write to the family of one student (a new conversation).
if ($student !== null && $conversation === null) {
    try {
        comm_relationship($db, $me, ROLE_PRINCIPAL, $student);
        $name = comm_person($db, $student)['name'];
        $family = comm_student_parents($db, $student);
    } catch (SchoolScopeDenied) {
        $stop(404, ['kind' => 'not_found', 'title' => 'Student not found', 'text' => 'Only students placed at your school are listed.']);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (($_POST['action'] ?? null) !== 'message' || !principal_csrf_valid('message', $_POST['csrf'] ?? null)) {
            http_response_code(400);
            $error = 'This form has expired. Your text is still here. Send it again.';
        } else {
            try {
                $new = comm_start($db, $me, ROLE_PRINCIPAL, $student, $topic, $text);
                principal_redirect(principal_url('conversation', ['c' => $new]), 'Message sent to ' . implode(' and ', $family) . (notify_is_simulated() ? '. Test environment: nothing was sent as a text.' : '.'));
            } catch (CommInputInvalid $e) {
                http_response_code(422);
                $fieldErrors = $e->fields;
            } catch (SchoolStateConflict) {
                http_response_code(409);
                $error = 'This student has no verified family account yet.';
            } catch (Throwable $e) {
                error_log('[principal] Message not sent (' . get_class($e) . ').');
                http_response_code(503);
                $error = 'Message not sent. Your text is still here. Try again.';
            }
        }
    }
    $here = principal_url('conversation', ['student' => $student]);
    principal_page_start($context, 'Write to the family', 'conversation', [
        'description' => 'About ' . $name,
        'breadcrumbs' => [['label' => 'Dashboard', 'href' => principal_url('dashboard')], ['label' => 'Students', 'href' => principal_url('students')],
            ['label' => $name, 'href' => principal_url('student', ['id' => $student])], ['label' => 'Write to the family', 'href' => null]],
        'alerts' => array_values(array_filter([$error !== null ? ['kind' => 'error', 'title' => 'Message not sent', 'text' => $error] : null,
            notify_is_simulated() ? ['kind' => 'info', 'title' => 'Test environment', 'text' => 'Messages are simulated. No SMS or email is sent.'] : null])),
    ]);
    if ($family === []) {
        ui_state(['kind' => 'unavailable', 'title' => 'No verified family account', 'text' => 'A family can be written to once the school verifies its link to ' . $name . '.',
            'action' => ['href' => principal_url('student', ['id' => $student]), 'label' => 'Back to the student']]);
    } else {
        $reach = comm_family_reach($db, $family);
        ui_card_start(['title' => 'Message', 'id' => 'write', 'sub' => 'The family can answer you. Only the people in the conversation and named reviewers can read it.']);
        echo '<form method="post" action="' . bs2_e($here) . '" class="ui-compose" data-bs2-guard data-bs2-count>';
        ui_csrf_input('csrf', principal_csrf_token('message'));
        echo '<input type="hidden" name="action" value="message"><input type="hidden" name="student" value="' . (int) $student . '">';
        ui_select(['id' => 'topic', 'label' => 'Reason', 'placeholder' => 'Choose a reason', 'options' => COMM_TOPICS, 'selected' => $topic !== '' ? $topic : null, 'error' => $fieldErrors['topic'] ?? '']);
        ui_textarea(['id' => 'body', 'name' => 'body', 'label' => 'Message', 'value' => $text, 'maxlength' => COMM_BODY_MAX, 'required' => true, 'error' => $fieldErrors['body'] ?? '',
            'hint' => comm_reach_sentence(array_values($reach['text']), array_values($reach['portal'])) . ' ' . COMM_TEXT_LENGTH . ' characters fit in one text.']);
        echo '<div class="ui-dialog__actions ui-dialog__actions--start">';
        ui_link_button(['href' => principal_url('student', ['id' => $student]), 'label' => 'Cancel', 'variant' => 'secondary']);
        ui_button(['label' => 'Send message', 'variant' => 'primary']);
        echo '</div></form>';
        ui_card_end();
    }
    principal_page_end(['bs2-messages.js']);
    exit;
}

// The principal's own conversation.
if ($conversation === null) {
    $stop(404, ['kind' => 'not_found', 'title' => 'Conversation not found', 'text' => 'Open a conversation from Communications.']);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? null) !== 'reply' || !principal_csrf_valid('reply', $_POST['csrf'] ?? null)) {
        http_response_code(400);
        $error = 'This form has expired. Your text is still here. Send it again.';
    } else {
        try {
            comm_reply($db, $me, $conversation, $text);
            principal_redirect(principal_url('conversation', ['c' => $conversation]), 'Response sent' . (notify_is_simulated() ? '. Test environment: nothing was sent as a text.' : '.'));
        } catch (CommInputInvalid $e) {
            http_response_code(422);
            $fieldErrors = $e->fields;
        } catch (SchoolStateConflict) {
            http_response_code(409);
            $error = 'You can no longer answer here: the family link has ended or the student left your school.';
        } catch (SchoolScopeDenied) {
            $stop(404, ['kind' => 'not_found', 'title' => 'Conversation not found', 'text' => 'Only the people in a conversation can open it.']);
        } catch (Throwable $e) {
            error_log('[principal] Reply not sent (' . get_class($e) . ').');
            http_response_code(503);
            $error = 'Response not sent. Your text is still here. Try again.';
        }
    }
}
try {
    $open = comm_open($db, $me, $conversation);
} catch (SchoolScopeDenied) {
    $stop(404, ['kind' => 'not_found', 'title' => 'Conversation not found', 'text' => 'Only the people in a conversation can open it.']);
}
$title = implode(' and ', $open['family']) ?: 'Family';
principal_page_start($context, 'Conversation', 'conversation', ['hidden' => true, 'breadcrumbs' => $crumbs,
    'alerts' => array_values(array_filter([($n = principal_flash()) !== null ? ['kind' => 'success', 'title' => $n] : null]))]);
echo '<div class="ui-grid ui-grid--main-aside-wide"><section class="ui-card" aria-labelledby="conversation-title">';
echo '<div class="ui-card__head"><div><h1 class="ui-card__title ui-card__title--page" id="conversation-title">' . bs2_e($title) . '</h1>'
    . '<p class="ui-card__sub">About ' . bs2_e(($open['student_name'] ?? '') . ($open['class_name'] !== null ? ' · Class ' . $open['class_name'] : '') . ' · ' . ($open['topic_label'] ?? '')) . '</p></div></div>';
comm_thread_view($open['items'], $zone, $me);
if ($open['can_reply']) {
    $reach = comm_family_reach($db, $open['family']);
    echo '<form method="post" action="' . bs2_e(principal_url('conversation', ['c' => $conversation])) . '" class="ui-thread__reply" data-bs2-guard>';
    ui_csrf_input('csrf', principal_csrf_token('reply'));
    echo '<input type="hidden" name="action" value="reply">';
    if ($error !== null) {
        ui_alert(['kind' => 'error', 'title' => 'Response not sent', 'text' => $error]);
    }
    ui_textarea(['id' => 'reply-body', 'name' => 'body', 'label' => 'Your response', 'value' => $text, 'maxlength' => COMM_BODY_MAX, 'required' => true, 'error' => $fieldErrors['body'] ?? '',
        'hint' => comm_reach_sentence(array_values($reach['text']), array_values($reach['portal'])) . ' ' . COMM_TEXT_LENGTH . ' characters fit in one text.']);
    if (notify_is_simulated()) {
        ui_alert(['kind' => 'info', 'title' => 'Test environment', 'text' => 'Messages are simulated. No SMS or email is sent.']);
    }
    ui_button(['label' => 'Send response', 'variant' => 'primary']);
    echo '</form>';
} else {
    ui_alert(['kind' => 'info', 'title' => 'You can read this conversation, not answer it', 'text' => 'The family link has ended or the student left your school.']);
}
echo '</section><div class="ui-stack">';
ui_card_start(['title' => 'Who can read it', 'id' => 'who']);
ui_facts(['People in it' => implode(', ', array_merge(array_values($open['family']), ['You'])), 'Also' => 'Named reviewers, with a recorded reason']);
ui_card_end();
echo '</div></div>';
principal_page_end(['bs2-messages.js']);
