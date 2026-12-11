-- 003: Columns on `student` written by register_handler.php (student registration) but absent
-- from the export. The same personal fields are also written to usertable (duplicated by the
-- legacy code; consolidation is an open decision, UD-04 in database/README.md).

-- migrate:up
ALTER TABLE `student`
  ADD COLUMN `dateOfBirth` date DEFAULT NULL AFTER `studentID`,
  ADD COLUMN `email` varchar(255) DEFAULT NULL AFTER `dateOfBirth`,
  ADD COLUMN `phone` varchar(30) DEFAULT NULL AFTER `address`,
  ADD COLUMN `parentName` varchar(100) DEFAULT NULL AFTER `phone`,
  ADD COLUMN `relationship` varchar(30) DEFAULT NULL AFTER `parentName`;

-- migrate:down
ALTER TABLE `student`
  DROP COLUMN `dateOfBirth`,
  DROP COLUMN `email`,
  DROP COLUMN `phone`,
  DROP COLUMN `parentName`,
  DROP COLUMN `relationship`;
