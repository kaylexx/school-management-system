-- 004: Schedule columns used by principal/schedule.php but absent from the export.
-- teacherschedule: room, status ('active' is the only value the code writes or filters on),
-- audit columns.
-- studentschedule: enrolledDate and status, written by principal/schedule.php
-- assignStudentsToSchedule(). NOTE UD-01: that code treats studentschedule.scheduleID as a
-- reference to teacherschedule.scheduleID, while the parent, student and teacher pages read
-- studentschedule as an independent timetable (its own class, subject, day and times). The two
-- models conflict; this migration only adds the missing columns and does not resolve it.

-- migrate:up
ALTER TABLE `teacherschedule`
  ADD COLUMN `room` varchar(50) DEFAULT NULL AFTER `endTime`,
  ADD COLUMN `status` varchar(20) NOT NULL DEFAULT 'active' AFTER `room`,
  ADD COLUMN `createdBy` int(11) DEFAULT NULL AFTER `status`,
  ADD COLUMN `createdDate` datetime DEFAULT NULL AFTER `createdBy`,
  ADD COLUMN `modifiedBy` int(11) DEFAULT NULL AFTER `createdDate`,
  ADD COLUMN `modifiedDate` datetime DEFAULT NULL AFTER `modifiedBy`;

ALTER TABLE `studentschedule`
  ADD COLUMN `enrolledDate` date DEFAULT NULL AFTER `endTime`,
  ADD COLUMN `status` varchar(20) NOT NULL DEFAULT 'enrolled' AFTER `enrolledDate`;

-- migrate:down
ALTER TABLE `studentschedule`
  DROP COLUMN `enrolledDate`,
  DROP COLUMN `status`;

ALTER TABLE `teacherschedule`
  DROP COLUMN `room`,
  DROP COLUMN `status`,
  DROP COLUMN `createdBy`,
  DROP COLUMN `createdDate`,
  DROP COLUMN `modifiedBy`,
  DROP COLUMN `modifiedDate`;
