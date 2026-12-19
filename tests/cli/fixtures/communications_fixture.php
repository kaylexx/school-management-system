<?php
declare(strict_types=1);

/*
 * Cleanup for V2-15 fixtures (communications_test.php, tools/communications_preview_dev.php): removes every
 * communication row above the given floors, the attendance rows of the given lessons and the message choices
 * of the given parents. Shared dev database only; callers hold the shared fixture lock.
 *   $floor: conversation, announcement, outbox, event, reviewer, access, hold (highest ids before the fixture).
 */
function bs2_comm_drop(PDO $db, array $floor, array $sessions, array $parents): void
{
    school_query($db, 'DELETE FROM notify_outbox WHERE outbox_id>?', [(int) $floor['outbox']]);
    school_query($db, 'DELETE FROM message_review_access WHERE access_id>?', [(int) $floor['access']]);
    school_query($db, 'DELETE FROM message_hold WHERE hold_id>?', [(int) $floor['hold']]);
    school_query($db, 'DELETE FROM message_reviewer WHERE reviewer_id>?', [(int) $floor['reviewer']]);
    school_query($db, 'DELETE r FROM announcement_recipient r WHERE r.announcement_id>?', [(int) $floor['announcement']]);
    school_query($db, 'DELETE FROM announcement WHERE announcement_id>?', [(int) $floor['announcement']]);
    school_query($db, 'DELETE FROM message_conversation WHERE conversation_id>?', [(int) $floor['conversation']]);
    foreach ($sessions as $session) {
        $session = (int) $session;
        school_query($db, 'DELETE FROM absence_notice WHERE session_id=?', [$session]);
        school_query($db, 'DELETE FROM absence_suggestion WHERE session_id=?', [$session]);
        school_query($db, 'DELETE FROM attendance_correction WHERE session_id=?', [$session]);
        school_query($db, 'DELETE FROM attendance_late_permission WHERE session_id=?', [$session]);
        school_query($db, 'DELETE FROM attendance_session_mark WHERE session_id=?', [$session]);
        school_query($db, 'DELETE FROM attendance_session_revision WHERE session_id=?', [$session]);
        school_query($db, 'DELETE FROM verified_class_roster WHERE session_id=?', [$session]);
        school_query($db, 'DELETE FROM verified_class_session WHERE session_id=?', [$session]);
    }
    foreach ($parents as $parent) {
        school_query($db, 'DELETE FROM family_message_choice WHERE parent_id=?', [(int) $parent]);
    }
    school_query($db, 'DELETE FROM comm_event WHERE event_id>?', [(int) $floor['event']]);
}
