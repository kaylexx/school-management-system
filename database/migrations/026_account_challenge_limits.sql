-- V2-02: keep an overall challenge budget and store guardian contact separately.
-- migrate:up
ALTER TABLE account_email_challenges
    ADD COLUMN total_attempts_remaining TINYINT UNSIGNED NOT NULL DEFAULT 15,
    ADD COLUMN resends_remaining TINYINT UNSIGNED NOT NULL DEFAULT 2;
ALTER TABLE student ADD COLUMN guardian_phone VARCHAR(30) DEFAULT NULL;

-- migrate:down
ALTER TABLE student DROP COLUMN guardian_phone;
ALTER TABLE account_email_challenges
    DROP COLUMN total_attempts_remaining,
    DROP COLUMN resends_remaining;
