-- 002: Columns on usertable that the application already reads and writes but the export lacks
-- (DATABASE_ARCHITECTURE section 6.2). Sources: register_handler.php, verify_otp_handler.php,
-- resend_otp.php, verify_email.php, principal/teachers.php.
-- Also gives explicit defaults to NOT NULL columns that several INSERTs omit (middleName,
-- logincount, schoolID), so inserts behave the same in strict and non-strict SQL modes.
-- schoolID defaults to 1: ASSUMPTION A-02 (single-school deployment), see database/README.md.

-- migrate:up
ALTER TABLE `usertable`
  ADD COLUMN `dateOfBirth` date DEFAULT NULL AFTER `title`,
  ADD COLUMN `address` varchar(255) DEFAULT NULL AFTER `dateOfBirth`,
  ADD COLUMN `parentName` varchar(100) DEFAULT NULL AFTER `address`,
  ADD COLUMN `relationship` varchar(30) DEFAULT NULL AFTER `parentName`,
  ADD COLUMN `email_verified` tinyint(1) NOT NULL DEFAULT 0 AFTER `schoolID`,
  ADD COLUMN `verification_token` varchar(64) DEFAULT NULL AFTER `email_verified`,
  ADD COLUMN `verification_expiry` datetime DEFAULT NULL AFTER `verification_token`,
  ADD COLUMN `created_at` timestamp NOT NULL DEFAULT current_timestamp() AFTER `verification_expiry`,
  MODIFY `middleName` varchar(50) NOT NULL DEFAULT '',
  MODIFY `logincount` int(11) NOT NULL DEFAULT 0,
  MODIFY `schoolID` int(11) NOT NULL DEFAULT 1;

-- migrate:down
ALTER TABLE `usertable`
  DROP COLUMN `dateOfBirth`,
  DROP COLUMN `address`,
  DROP COLUMN `parentName`,
  DROP COLUMN `relationship`,
  DROP COLUMN `email_verified`,
  DROP COLUMN `verification_token`,
  DROP COLUMN `verification_expiry`,
  DROP COLUMN `created_at`,
  MODIFY `middleName` varchar(50) NOT NULL,
  MODIFY `logincount` int(11) NOT NULL,
  MODIFY `schoolID` int(11) NOT NULL;
