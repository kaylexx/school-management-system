-- 005: teacher/messages.php writes sms_replies.status = 'responded', which the export's enum
-- does not allow (non-strict mode silently stores ''). Adds the value; 'replied' is kept.
-- The runtime CREATE TABLE in teacher/handle_sms_replies.php defines different columns; the
-- code's INSERT/UPDATE statements use the export's columns, so the export definition is kept.

-- migrate:up
ALTER TABLE `sms_replies`
  MODIFY `status` enum('unread','read','replied','responded') DEFAULT 'unread';

-- migrate:down
UPDATE `sms_replies` SET `status` = 'replied' WHERE `status` = 'responded';
ALTER TABLE `sms_replies`
  MODIFY `status` enum('unread','read','replied') DEFAULT 'unread';
