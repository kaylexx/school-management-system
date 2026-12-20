<?php
declare(strict_types=1);

/*
 * V2-15 shared view parts of T-08 Messages and the P-05 conversation pages. Markup only; every decision about who
 * may read or write is made in communications.php before these are called.
 */

require_once __DIR__ . '/communications.php';

/**
 * The messages of one conversation, oldest first. $viewer: the reader's id (their items read "You", on the right);
 * null for a reviewer, where staff items sit on the right as in frame 161:20214.
 */
function comm_thread_view(array $items, string $zone, ?int $viewer): void
{
    echo '<ol class="ui-thread" aria-label="Messages in this conversation">';
    foreach ($items as $item) {
        $right = $viewer !== null ? $item['mine'] : $item['sender_role'] !== ROLE_PARENT;
        $iso = str_replace(' ', 'T', substr($item['sent_at'], 0, 19)) . 'Z';
        echo '<li class="ui-thread__item' . ($right ? ' ui-thread__item--mine' : '') . '">'
            . '<p class="ui-thread__meta"><strong>' . bs2_e($viewer !== null && $item['mine'] ? 'You' : $item['sender_name']) . '</strong> '
            . '<time datetime="' . bs2_e($iso) . '">' . bs2_e(comm_when($item['sent_at'], $zone, true)) . '</time></p>'
            . '<p class="ui-thread__bubble">' . nl2br(bs2_e($item['body'])) . '</p></li>';
    }
    echo '</ol>';
}

/** "Goes to Sam Quinn as a text message." / "Goes to Lee Rowan in the portal. No text message is sent." */
function comm_reach_sentence(array $text, array $portal): string
{
    $parts = [];
    if ($text !== []) {
        $parts[] = 'Goes to ' . implode(' and ', $text) . ' as a text message.';
    }
    if ($portal !== []) {
        $parts[] = $text !== [] ? implode(' and ', $portal) . ' reads it in the portal.' : 'Goes to ' . implode(' and ', $portal) . ' in the portal. No text message is sent.';
    }
    return implode(' ', $parts);
}
