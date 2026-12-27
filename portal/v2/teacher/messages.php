<?php
declare(strict_types=1);

/*
 * T-08 Messages (frame 120:9372 at 1440; V2-15, portal/lib/communications.php). Conversations with the families
 * of students this teacher teaches now: New / Responded / All, open one (marks it read), answer it, and Write to a
 * family (one student's verified family at a time). A reason fills a first draft. Texts are simulated outside
 * production and go only to families who chose texts and have a phone; everyone else reads it in the portal.
 * On a phone an open conversation is its own view (the list is hidden, a link leads back).
 */

require_once dirname(__DIR__, 3) . '/portal/lib/teacher_attendance.php';
require_once dirname(__DIR__, 3) . '/portal/lib/communication_views.php';

teacher_precheck();
$context = teacher_context(require_role(ROLE_TEACHER));
$db = $context['db'];
$me = (int) $context['viewer']['userID'];
$tab = is_string($_GET['tab'] ?? null) && in_array($_GET['tab'], ['new', 'responded'], true) ? $_GET['tab'] : 'all';
$picked = auth_positive_id($_GET['c'] ?? null);
$writeOpen = isset($_GET['write']);
$self = teacher_url('messages', ['tab' => $tab === 'all' ? null : $tab]);
$errors = [];
$formError = null;
$replyError = null;
$form = ['student' => auth_positive_id($_GET['student'] ?? null), 'topic' => '', 'body' => ''];
$replyText = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;
    if ($action === 'reply') {
        $picked = auth_positive_id($_POST['conversation'] ?? null);
        $replyText = is_string($_POST['body'] ?? null) ? $_POST['body'] : '';
        if (!teacher_csrf_valid('reply', $_POST['csrf'] ?? null) || $picked === null) {
            http_response_code(400);
            $replyError = 'This form has expired. Your text is still here. Send it again.';
        } else {
            try {
                comm_reply($db, $me, $picked, $replyText);
                teacher_redirect(teacher_url('messages', ['tab' => $tab === 'all' ? null : $tab, 'c' => $picked]), 'Response sent',
                    notify_is_simulated() ? 'Test environment. Nothing was sent as a text message.' : '');
            } catch (CommInputInvalid $e) {
                http_response_code(422);
                $replyError = $e->fields['body'] ?? 'Check the response.';
            } catch (SchoolStateConflict) {
                http_response_code(409);
                $replyError = 'You can no longer answer here: you no longer teach this student, or the family link has ended.';
            } catch (SchoolScopeDenied) {
                http_response_code(403);
                $replyError = 'This conversation is not available to you.';
                $picked = null;
            } catch (Throwable $e) {
                error_log('[teacher] Reply not sent (' . get_class($e) . ').');
                http_response_code(503);
                $replyError = 'Response not sent. Your text is still here. Try again.';
            }
        }
    } elseif ($action === 'message') {
        $writeOpen = true;
        $form = ['student' => auth_positive_id($_POST['student'] ?? null), 'topic' => is_string($_POST['topic'] ?? null) ? $_POST['topic'] : '',
            'body' => is_string($_POST['body'] ?? null) ? $_POST['body'] : ''];
        if (!teacher_csrf_valid('message', $_POST['csrf'] ?? null)) {
            http_response_code(400);
            $formError = 'This form has expired. Your text is still here. Send it again.';
        } elseif ($form['student'] === null) {
            http_response_code(422);
            $errors['student'] = 'Choose a student.';
        } else {
            try {
                $conversation = comm_start($db, $me, ROLE_TEACHER, $form['student'], $form['topic'], $form['body']);
                $names = comm_conversation_people($db, $conversation, ROLE_PARENT);
                teacher_redirect(teacher_url('messages', ['c' => $conversation]), 'Message sent to ' . implode(' and ', $names),
                    notify_is_simulated() ? 'Test environment. Nothing was sent as a text message.' : '');
            } catch (CommInputInvalid $e) {
                http_response_code(422);
                $errors = $e->fields;
            } catch (SchoolStateConflict) {
                http_response_code(409);
                $errors['student'] = 'This student has no verified family account yet. Call the school office.';
            } catch (SchoolScopeDenied) {
                http_response_code(403);
                $errors['student'] = 'You do not teach this student now.';
            } catch (Throwable $e) {
                error_log('[teacher] Message not sent (' . get_class($e) . ').');
                http_response_code(503);
                $formError = 'Message not sent. Your text is still here. Try again.';
            }
        }
    }
}

try {
    $all = comm_list($db, $me);
    $students = $context['school'] !== null ? comm_teacher_students($db, $me, (int) $context['school']) : [];
} catch (Throwable $e) {
    error_log('[teacher] Messages unavailable (' . get_class($e) . ').');
    http_response_code(503);
    teacher_page_start($context, 'Messages', 'messages');
    shell_state(['kind' => 'error', 'title' => 'Messages not available', 'text' => 'Try again in a few minutes.', 'action' => ['href' => $self, 'label' => 'Try again']]);
    teacher_page_end();
    exit;
}
$newCount = count(array_filter($all, static fn(array $c): bool => !$c['last_from_me']));
$unreadCount = count(array_filter($all, static fn(array $c): bool => $c['unread'] > 0));
$shown = array_values(array_filter($all, static fn(array $c): bool => $tab === 'all' || ($tab === 'new' ? !$c['last_from_me'] : $c['last_from_me'])));
$explicit = $picked !== null;
$picked ??= $shown[0]['conversation_id'] ?? null;
$open = null;
if ($picked !== null) {
    try {
        // Only a conversation the teacher chose is marked read; the first one shown by default is not (on a phone it is not visible).
        $open = comm_open($db, $me, $picked, $explicit);
    } catch (SchoolScopeDenied) {
        $open = null;
    }
}

// The families each student can be written to, for the panel (names only; numbers never leave the server).
$reach = [];
$choices = [];
if ($writeOpen) {
    foreach ($students as $id => $s) {
        $parents = comm_student_parents($db, $id);
        if ($parents === []) {
            continue;
        }
        $r = comm_family_reach($db, $parents);
        $reach[$id] = ['first' => explode(' ', $s['name'])[0], 'text' => array_values($r['text']), 'portal' => array_values($r['portal'])];
        $choices[$id] = $s['name'] . ' · Class ' . $s['class_name'];
    }
}
$noFamily = count($students) - count($choices);


$tabLink = static fn(string $t): string => teacher_url('messages', ['tab' => $t === 'all' ? null : $t]);
teacher_page_start($context, 'Messages', 'messages', [
    'description' => 'Replies from the families of your students',
    'actions' => $students !== [] ? [['label' => 'Write to a family', 'href' => teacher_url('messages', ['write' => 1, 'tab' => $tab === 'all' ? null : $tab]), 'variant' => 'secondary']] : [],
    'alerts' => array_values(array_filter([teacher_flash()])),
    'css' => ['css/bs2-teacher-messages.css'],
]);
?>
<p class="bs2-visually-hidden" role="status" aria-live="polite"><?= bs2_e($unreadCount === 0 ? 'No new messages.' : $unreadCount . ($unreadCount === 1 ? ' conversation has' : ' conversations have') . ' new messages.') ?></p>
<?php
if ($all === []) {
    ui_state(['kind' => 'empty', 'title' => 'No messages yet', 'text' => 'Replies from families appear here.',
        'action' => $students !== [] ? ['href' => teacher_url('messages', ['write' => 1]), 'label' => 'Write to a family'] : null]);
} else {
?>
<div class="ui-grid ui-messages t08<?= $explicit && $open !== null ? ' ui-messages--open' : '' ?>">
  <div class="ui-messages__list">
    <nav class="ui-tabs" aria-label="Which messages">
      <ul>
        <li><a href="<?= bs2_e($tabLink('new')) ?>"<?= $tab === 'new' ? ' aria-current="page"' : '' ?>>New (<?= $newCount ?>)</a></li>
        <li><a href="<?= bs2_e($tabLink('responded')) ?>"<?= $tab === 'responded' ? ' aria-current="page"' : '' ?>>Responded</a></li>
        <li><a href="<?= bs2_e($tabLink('all')) ?>"<?= $tab === 'all' ? ' aria-current="page"' : '' ?>>All</a></li>
      </ul>
    </nav>
<?php if ($shown === []): ?>
    <?php ui_state(['kind' => 'empty', 'title' => $tab === 'new' ? 'Nothing new' : 'Nothing answered yet', 'text' => $tab === 'new' ? 'You have answered every message.' : 'Messages you answered appear here.', 'heading_level' => 2]); ?>
<?php else: ?>
    <ul class="ui-msglist" aria-label="Conversations">
<?php foreach ($shown as $c):
        $who = implode(', ', $c['others']) ?: 'Family';
        $isOpen = $open !== null && $c['conversation_id'] === $picked;
        $unread = $c['unread'] > 0 && !($isOpen && $explicit);
        ?>
      <li class="ui-msglist__row<?= $isOpen ? ' is-open' : '' ?><?= $unread ? ' is-unread' : '' ?>">
        <a class="ui-msglist__link" href="<?= bs2_e(teacher_url('messages', ['tab' => $tab === 'all' ? null : $tab, 'c' => $c['conversation_id']])) ?>"<?= $isOpen ? ' aria-current="true"' : '' ?>>
          <span class="bs2-avatar" aria-hidden="true"><?= bs2_e(bs2_initials_text($who)) ?></span>
          <span class="ui-msglist__text">
            <span class="ui-msglist__top"><strong><?= bs2_e($who) ?></strong><time datetime="<?= bs2_e(str_replace(' ', 'T', substr($c['last_at'], 0, 19)) . 'Z') ?>"><?= bs2_e(comm_when($c['last_at'], $context['timezone'])) ?></time></span>
            <small>About <?= bs2_e($c['student_name']) ?> · <?= bs2_e($c['topic_label']) ?></small>
            <span class="ui-msglist__preview"><?= $c['last_from_me'] ? '<span class="bs2-visually-hidden">You: </span>' : '' ?><?= bs2_e($c['last_body']) ?></span>
            <?php if ($unread) { echo '<span class="ui-msglist__new">New</span>'; } elseif ($c['last_from_me']) { ui_status(['kind' => 'success', 'label' => 'Responded']); } ?>
          </span>
        </a>
      </li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
  </div>
<?php if ($open !== null):
        $family = $open['family'];
        $reachNow = comm_family_reach($db, $family);
        $title = implode(' and ', $family) ?: 'Family';
        ?>
  <a class="ui-btn ui-btn--quiet ui-messages__back" href="<?= bs2_e($self) ?>"><?= bs2_icon_svg('chevron-left', null, 18) ?>Back</a>
  <section class="ui-card ui-messages__open" aria-labelledby="conversation-title" id="conversation">
    <div class="ui-card__head"><div>
      <h2 class="ui-card__title" id="conversation-title" tabindex="-1"><?= bs2_e($title) ?></h2>
      <p class="ui-card__sub">About <?= bs2_e($open['student_name'] ?? '') ?><?= $open['class_name'] !== null ? ' · Class ' . bs2_e($open['class_name']) : '' ?> · <?= bs2_e($open['topic_label'] ?? '') ?></p>
    </div></div>
<?php comm_thread_view($open['items'], $context['timezone'], $me); ?>
<?php if ($open['can_reply']): ?>
    <form method="post" action="<?= bs2_e($self) ?>" class="ui-thread__reply" data-bs2-guard>
      <?php ui_csrf_input('csrf', teacher_csrf_token('reply')); ?>
      <input type="hidden" name="action" value="reply">
      <input type="hidden" name="conversation" value="<?= (int) $picked ?>">
<?php
        if ($replyError !== null) {
            ui_alert(['kind' => 'error', 'title' => 'Response not sent', 'text' => $replyError]);
        }
        ui_textarea(['id' => 'reply-body', 'name' => 'body', 'label' => 'Your response', 'placeholder' => 'Write a short answer', 'value' => $replyText, 'maxlength' => COMM_BODY_MAX, 'required' => true,
            'hint' => comm_reach_sentence(array_values($reachNow['text']), array_values($reachNow['portal'])) . ' ' . COMM_TEXT_LENGTH . ' characters fit in one text.']);
        if (notify_is_simulated()) {
            ui_alert(['kind' => 'info', 'title' => 'Test environment', 'text' => 'Messages are simulated. No SMS or email is sent.']);
        }
        ui_button(['label' => 'Send response', 'variant' => 'primary']);
?>
    </form>
<?php else:
        ui_alert(['kind' => 'info', 'title' => 'You can read this conversation, not answer it', 'text' => 'You no longer teach this student, or the family link has ended.']);
      endif; ?>
  </section>
<?php endif; ?>
</div>
<?php
}

// Messages from the principal to the teachers of the school (V2-15 addition; teachers cannot answer them).
try {
    $notices = comm_announcements_for($db, $me);
} catch (Throwable $e) {
    error_log('[teacher] Announcements unavailable (' . get_class($e) . ').');
    $notices = [];
}
if ($notices !== []) {
    ui_card_start(['title' => 'From the principal', 'id' => 'notices', 'class' => 'ui-tell-card', 'sub' => 'Messages to the teachers of the school. You cannot answer them here.']);
    echo '<ul class="ui-list">';
    foreach ($notices as $n) {
        ui_list_row(['title' => $n['body'], 'detail' => $n['scope_label'] . ' · ' . comm_when($n['sent_at'], $context['timezone'], true),
            'status' => $n['unread'] ? ['kind' => 'info', 'label' => 'New'] : null]);
        if ($n['unread']) {
            comm_announcement_read($db, $me, $n['announcement_id']);
        }
    }
    echo '</ul>';
    ui_card_end();
}

if ($writeOpen && $students !== []) {
    // Write to a family: the Side panel of the notes (120:10438), 440 px from the right.
    echo '<dialog class="ui-dialog ui-sidepanel t08-write" id="write-dialog" aria-labelledby="write-dialog-title" open data-bs2-modal data-bs2-return="' . bs2_e(bs2_href($self)) . '">';
    echo '<div class="ui-sidepanel__head"><h2 class="ui-sidepanel__title" id="write-dialog-title">Write to a family</h2>'
        . '<a class="bs2-icon-btn bs2-icon-btn--plain" href="' . bs2_e(bs2_href($self)) . '" aria-label="Close">' . bs2_icon_svg('close') . '</a></div>';
    if ($choices === []) {
        echo '<div class="ui-sidepanel__body">';
        ui_state(['kind' => 'unavailable', 'title' => 'No family to write to', 'text' => 'None of your students has a verified family account yet. Call the school office.', 'heading_level' => 3]);
        echo '</div>';
    } else {
?>
  <form method="post" action="<?= bs2_e($self) ?>" class="ui-sidepanel__form" data-bs2-guard data-bs2-write>
    <div class="ui-sidepanel__body">
    <?php ui_csrf_input('csrf', teacher_csrf_token('message')); ?>
    <input type="hidden" name="action" value="message">
<?php
        if ($formError !== null) {
            ui_alert(['kind' => 'error', 'title' => 'Message not sent', 'text' => $formError]);
        }
        ui_select(['id' => 'write-student', 'name' => 'student', 'label' => 'Student', 'placeholder' => 'Choose a student', 'options' => $choices, 'selected' => $form['student'],
            'error' => $errors['student'] ?? '', 'hint' => $noFamily > 0 ? $noFamily . ($noFamily === 1 ? ' student has no verified family account and is not listed.' : ' students have no verified family account and are not listed.') : '']);
        ui_select(['id' => 'write-topic', 'name' => 'topic', 'label' => 'Reason', 'placeholder' => 'Choose a reason', 'options' => COMM_TOPICS, 'selected' => $form['topic'] !== '' ? $form['topic'] : null,
            'error' => $errors['topic'] ?? '']);
        $chosen = $form['student'] !== null && isset($reach[$form['student']]) ? $reach[$form['student']] : null;
        ui_textarea(['id' => 'write-body', 'name' => 'body', 'label' => 'Message', 'value' => $form['body'], 'maxlength' => COMM_BODY_MAX, 'required' => true, 'error' => $errors['body'] ?? '',
            'hint' => ($chosen !== null ? comm_reach_sentence($chosen['text'], $chosen['portal']) : 'Choose a student to see who it goes to.') . ' ' . COMM_TEXT_LENGTH . ' characters fit in one text.']);
        if (notify_is_simulated()) {
            ui_alert(['kind' => 'info', 'title' => 'Test environment', 'text' => 'Messages are simulated. No SMS or email is sent.']);
        }
?>
    <script type="application/json" id="write-reach"><?= json_encode($reach, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?></script>
    </div>
    <div class="ui-sidepanel__actions">
      <a class="ui-btn ui-btn--secondary" href="<?= bs2_e($self) ?>">Cancel</a>
      <?php ui_button(['label' => 'Send message', 'variant' => 'primary']); ?>
    </div>
  </form>
<?php
    }
    ui_dialog_end();
}
teacher_page_end(['bs2-messages.js']);
