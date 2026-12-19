-- V2-15 Communications (DR-03, DR-04, DR-05, DR-07, DR-20): one conversation service and one notification
-- outbox for every role. Conversations are between the staff of a school and the verified parents of one
-- student; students never write or receive messages (DR-20). Only participants read a conversation; named
-- reviewers read with a recorded reason (DR-03). Retention and legal hold are settings (DR-04). Every
-- outgoing text goes through notify_outbox (one row per event, recipient and channel, so it is never sent
-- twice) and the CLI worker, which checks again just before sending and uses lib/notify.php (simulated
-- outside production). Absence notices exist only after a teacher confirms them (owner, 2026-12-19).
-- No existing table changes.
-- migrate:up
CREATE TABLE message_conversation (
 conversation_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 school_id INT NOT NULL,
 student_id INT NOT NULL,
 topic VARCHAR(24) NOT NULL,
 started_by INT NOT NULL,
 started_at DATETIME(6) NOT NULL,
 last_item_at DATETIME(6) NOT NULL,
 KEY ix_message_conversation_school (school_id, last_item_at),
 KEY ix_message_conversation_student (student_id),
 FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
 FOREIGN KEY (student_id) REFERENCES usertable(userID),
 FOREIGN KEY (started_by) REFERENCES usertable(userID),
 CHECK (topic IN ('question','absence','attendance','grades','correction','general'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE message_participant (
 conversation_id BIGINT UNSIGNED NOT NULL,
 user_id INT NOT NULL,
 role_id TINYINT NOT NULL,
 added_at DATETIME(6) NOT NULL,
 last_read_item_id BIGINT UNSIGNED NULL,
 PRIMARY KEY (conversation_id, user_id),
 KEY ix_message_participant_user (user_id),
 FOREIGN KEY (conversation_id) REFERENCES message_conversation(conversation_id) ON DELETE CASCADE,
 FOREIGN KEY (user_id) REFERENCES usertable(userID),
 CHECK (role_id IN (2,3,4))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE message_item (
 item_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 conversation_id BIGINT UNSIGNED NOT NULL,
 sender_id INT NOT NULL,
 body VARCHAR(1000) NOT NULL,
 sent_at DATETIME(6) NOT NULL,
 KEY ix_message_item_conversation (conversation_id, item_id),
 FOREIGN KEY (conversation_id) REFERENCES message_conversation(conversation_id) ON DELETE CASCADE,
 FOREIGN KEY (sender_id) REFERENCES usertable(userID),
 CHECK (CHAR_LENGTH(TRIM(body)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE message_hold (
 hold_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 conversation_id BIGINT UNSIGNED NOT NULL,
 placed_by INT NOT NULL,
 reason VARCHAR(500) NOT NULL,
 placed_at DATETIME(6) NOT NULL,
 released_by INT NULL,
 released_at DATETIME(6) NULL,
 KEY ix_message_hold (conversation_id, released_at),
 FOREIGN KEY (conversation_id) REFERENCES message_conversation(conversation_id),
 FOREIGN KEY (placed_by) REFERENCES usertable(userID),
 FOREIGN KEY (released_by) REFERENCES usertable(userID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE message_retention (
 organization_id INT NOT NULL PRIMARY KEY,
 keep_days INT NULL,
 changed_by INT NOT NULL,
 changed_at DATETIME(6) NOT NULL,
 FOREIGN KEY (organization_id) REFERENCES authority_organization(organization_id),
 FOREIGN KEY (changed_by) REFERENCES usertable(userID),
 CHECK (keep_days IS NULL OR keep_days >= 30)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE message_reviewer (
 reviewer_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 school_id INT NOT NULL,
 user_id INT NOT NULL,
 named_by INT NOT NULL,
 named_at DATETIME(6) NOT NULL,
 revoked_by INT NULL,
 revoked_at DATETIME(6) NULL,
 KEY ix_message_reviewer (school_id, user_id, revoked_at),
 FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
 FOREIGN KEY (user_id) REFERENCES usertable(userID),
 FOREIGN KEY (named_by) REFERENCES usertable(userID),
 FOREIGN KEY (revoked_by) REFERENCES usertable(userID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE message_review_access (
 access_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 reviewer_user_id INT NOT NULL,
 school_id INT NOT NULL,
 conversation_id BIGINT UNSIGNED NULL,
 reason_kind VARCHAR(24) NOT NULL,
 reason VARCHAR(500) NOT NULL,
 opened_at DATETIME(6) NOT NULL,
 expires_at DATETIME(6) NOT NULL,
 viewed_at DATETIME(6) NULL,
 KEY ix_message_review_access (conversation_id, opened_at),
 FOREIGN KEY (reviewer_user_id) REFERENCES usertable(userID),
 FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
 FOREIGN KEY (conversation_id) REFERENCES message_conversation(conversation_id) ON DELETE SET NULL,
 CHECK (reason_kind IN ('parent_request','staff_concern','safeguarding','legal','other'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE announcement (
 announcement_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 school_id INT NOT NULL,
 audience VARCHAR(10) NOT NULL,
 scope VARCHAR(10) NOT NULL,
 scope_id INT NULL,
 scope_label VARCHAR(120) NOT NULL,
 title VARCHAR(120) NOT NULL,
 body VARCHAR(480) NOT NULL,
 show_until DATE NULL,
 recipients INT NOT NULL,
 sent_by INT NOT NULL,
 sent_at DATETIME(6) NOT NULL,
 withdrawn_by INT NULL,
 withdrawn_at DATETIME(6) NULL,
 withdraw_reason VARCHAR(500) NULL,
 KEY ix_announcement_school (school_id, sent_at),
 FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
 FOREIGN KEY (sent_by) REFERENCES usertable(userID),
 FOREIGN KEY (withdrawn_by) REFERENCES usertable(userID),
 CHECK (audience IN ('families','students','teachers')),
 CHECK (scope IN ('school','grade','class')),
 CHECK ((scope = 'school') = (scope_id IS NULL)),
 CHECK (audience <> 'students' OR show_until IS NOT NULL),
 CHECK (audience <> 'teachers' OR scope = 'school'),
 CHECK (recipients > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE announcement_recipient (
 announcement_id BIGINT UNSIGNED NOT NULL,
 user_id INT NOT NULL,
 read_at DATETIME(6) NULL,
 PRIMARY KEY (announcement_id, user_id),
 KEY ix_announcement_recipient_user (user_id),
 FOREIGN KEY (announcement_id) REFERENCES announcement(announcement_id),
 FOREIGN KEY (user_id) REFERENCES usertable(userID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE family_message_choice (
 parent_id INT NOT NULL PRIMARY KEY,
 texts TINYINT(1) NOT NULL,
 absence_texts TINYINT(1) NOT NULL,
 changed_by INT NOT NULL,
 changed_at DATETIME(6) NOT NULL,
 FOREIGN KEY (parent_id) REFERENCES usertable(userID),
 FOREIGN KEY (changed_by) REFERENCES usertable(userID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE absence_notice (
 notice_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 session_id BIGINT UNSIGNED NOT NULL,
 student_id INT NOT NULL,
 confirmed_by INT NOT NULL,
 confirmed_at DATETIME(6) NOT NULL,
 UNIQUE KEY uq_absence_notice (session_id, student_id),
 FOREIGN KEY (session_id) REFERENCES verified_class_session(session_id),
 FOREIGN KEY (student_id) REFERENCES usertable(userID),
 FOREIGN KEY (confirmed_by) REFERENCES usertable(userID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE absence_suggestion (
 suggestion_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 session_id BIGINT UNSIGNED NOT NULL,
 student_id INT NOT NULL,
 revision_no INT NOT NULL,
 confirmed_by INT NOT NULL,
 confirmed_at DATETIME(6) NOT NULL,
 UNIQUE KEY uq_absence_suggestion (session_id, student_id, revision_no),
 KEY ix_absence_suggestion_teacher (confirmed_by, confirmed_at),
 FOREIGN KEY (session_id) REFERENCES verified_class_session(session_id),
 FOREIGN KEY (student_id) REFERENCES usertable(userID),
 FOREIGN KEY (confirmed_by) REFERENCES usertable(userID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE notify_outbox (
 outbox_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 school_id INT NOT NULL,
 event_kind VARCHAR(12) NOT NULL,
 event_id BIGINT UNSIGNED NOT NULL,
 recipient_id INT NOT NULL,
 channel VARCHAR(5) NOT NULL,
 not_before DATETIME(6) NOT NULL,
 state VARCHAR(10) NOT NULL,
 outcome VARCHAR(24) NULL,
 attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
 claim_token CHAR(32) NULL,
 claimed_at DATETIME(6) NULL,
 provider_ref VARCHAR(64) NULL,
 created_by INT NOT NULL,
 created_at DATETIME(6) NOT NULL,
 finished_at DATETIME(6) NULL,
 UNIQUE KEY uq_notify_outbox_event (event_kind, event_id, recipient_id, channel),
 KEY ix_notify_outbox_due (state, not_before),
 KEY ix_notify_outbox_claim (claim_token),
 FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
 FOREIGN KEY (recipient_id) REFERENCES usertable(userID),
 FOREIGN KEY (created_by) REFERENCES usertable(userID),
 CHECK (event_kind IN ('message','announcement','absence')),
 CHECK (channel IN ('sms')),
 CHECK (state IN ('waiting','claimed','simulated','accepted','delivered','failed','cancelled'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE comm_event (
 event_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 school_id INT NULL,
 actor_id INT NULL,
 action VARCHAR(32) NOT NULL,
 conversation_id BIGINT UNSIGNED NULL,
 announcement_id BIGINT UNSIGNED NULL,
 detail JSON NULL,
 occurred_at DATETIME(6) NOT NULL,
 KEY ix_comm_event_conversation (conversation_id, event_id),
 KEY ix_comm_event_school (school_id, event_id),
 FOREIGN KEY (actor_id) REFERENCES usertable(userID),
 CHECK (detail IS NULL OR JSON_VALID(detail))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE comm_event;
DROP TABLE notify_outbox;
DROP TABLE absence_suggestion;
DROP TABLE absence_notice;
DROP TABLE family_message_choice;
DROP TABLE announcement_recipient;
DROP TABLE announcement;
DROP TABLE message_review_access;
DROP TABLE message_reviewer;
DROP TABLE message_retention;
DROP TABLE message_hold;
DROP TABLE message_item;
DROP TABLE message_participant;
DROP TABLE message_conversation;
