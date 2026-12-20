-- F-08 Your account (Parent): an optional second phone number, and the choice of a text when a new grade is saved.
-- The grade choice is stored only; no grade text is sent until a sender follows it (noted in PROGRESS, 2026-12-19).
-- migrate:up
ALTER TABLE parent_account_contact ADD COLUMN other_phone VARCHAR(25) NOT NULL DEFAULT '' AFTER postal;
ALTER TABLE family_message_choice ADD COLUMN grade_texts TINYINT(1) NOT NULL DEFAULT 0 AFTER absence_texts;

-- migrate:down
ALTER TABLE family_message_choice DROP COLUMN grade_texts;
ALTER TABLE parent_account_contact DROP COLUMN other_phone;
