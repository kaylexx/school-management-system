-- Audit contact changes without storing personal values.
-- migrate:up
ALTER TABLE account_security_event
    MODIFY COLUMN event_kind ENUM('disabled','enabled','password_changed','profile_changed') NOT NULL;

-- migrate:down
ALTER TABLE account_security_event
    MODIFY COLUMN event_kind ENUM('disabled','enabled','password_changed') NOT NULL;
