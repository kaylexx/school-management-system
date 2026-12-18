-- Bell schedules (Claude, owner decision 2026-12-18): district defaults and authorized school-specific
-- schedules, each with named periods, start and end times, breaks, weekdays and effective dates.
-- A schedule with school_id NULL is the district default of its organization for a school year; a school
-- schedule needs a district authorization reference and a reason, and takes precedence while in force.
-- Each period belongs to exactly one schedule. Periods of a schedule are never edited once lessons use
-- them: a change is a new schedule from a later day, and the timetable moves its lessons by period name.
-- Existing confirmed periods of 041 become one school schedule per school and year (reference 'pre-043').
-- migrate:up
CREATE TABLE bell_schedule (
 schedule_id INT AUTO_INCREMENT PRIMARY KEY,
 organization_id INT NOT NULL,
 school_id INT NULL,
 year_id INT NOT NULL,
 schedule_name VARCHAR(60) NOT NULL,
 effective_from DATE NOT NULL,
 ends_before DATE NULL,
 approval_ref VARCHAR(96) NULL,
 reason VARCHAR(240) NULL,
 created_by INT NOT NULL,
 created_at DATETIME(6) NOT NULL,
 cancelled_by INT NULL,
 cancelled_at DATETIME(6) NULL,
 KEY ix_bell_schedule_scope (organization_id,school_id,year_id,effective_from),
 FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
 FOREIGN KEY (year_id) REFERENCES academic_year(year_id),
 FOREIGN KEY (created_by) REFERENCES usertable(userID),
 FOREIGN KEY (cancelled_by) REFERENCES usertable(userID),
 CHECK (TRIM(schedule_name)<>'' AND (ends_before IS NULL OR ends_before>effective_from)
   AND (school_id IS NULL OR (TRIM(COALESCE(approval_ref,''))<>'' AND TRIM(COALESCE(reason,''))<>''))
   AND (cancelled_by IS NULL) = (cancelled_at IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE school_period
 ADD COLUMN schedule_id INT NULL AFTER period_id,
 ADD COLUMN period_kind ENUM('lesson','break') NOT NULL DEFAULT 'lesson' AFTER period_label,
 ADD COLUMN weekdays TINYINT UNSIGNED NOT NULL DEFAULT 31 AFTER ends_time,
 MODIFY school_id INT NULL,
 ADD CONSTRAINT fk_school_period_schedule FOREIGN KEY (schedule_id) REFERENCES bell_schedule(schedule_id),
 ADD CONSTRAINT ck_school_period_weekdays CHECK (weekdays BETWEEN 1 AND 31);

INSERT INTO bell_schedule(organization_id,school_id,year_id,schedule_name,effective_from,approval_ref,reason,created_by,created_at)
SELECT y.organization_id, p.school_id, p.year_id, 'Confirmed bell periods', y.begins, 'pre-043',
       'Bell periods confirmed before bell schedules (migration 041)', MIN(p.confirmed_by), MIN(p.confirmed_at)
FROM school_period p JOIN academic_year y ON y.year_id=p.year_id
GROUP BY p.school_id, p.year_id, y.organization_id, y.begins;

UPDATE school_period p JOIN bell_schedule b ON b.school_id=p.school_id AND b.year_id=p.year_id AND b.approval_ref='pre-043'
SET p.schedule_id=b.schedule_id;

-- The school foreign key keeps an index of its own once the per-school unique key goes.
ALTER TABLE school_period
 MODIFY schedule_id INT NOT NULL,
 ADD KEY ix_school_period_school (school_id,year_id),
 ADD UNIQUE KEY uq_school_period_schedule_label (schedule_id,period_label),
 DROP INDEX uq_school_period_label;

-- A weekly lesson moved to a planned bell schedule points to the lesson it continues, so a later change
-- or removal of that lesson ends the planned copy too.
ALTER TABLE timetable_slot
 ADD COLUMN moved_from BIGINT UNSIGNED NULL AFTER room_id,
 ADD CONSTRAINT fk_timetable_slot_moved_from FOREIGN KEY (moved_from) REFERENCES timetable_slot(slot_id);

ALTER TABLE timetable_audit
 MODIFY action ENUM('assign','end_assignment','add_lesson','change_lesson','remove_lesson','share_room','end_share','sync',
   'bell_schedule','cancel_bell_schedule','move_lesson') NOT NULL;

-- migrate:down
-- Refused (foreign key) while a timetable lesson uses a district period; remove those lessons first.
DELETE FROM timetable_audit WHERE action IN ('bell_schedule','cancel_bell_schedule','move_lesson');
ALTER TABLE timetable_audit
 MODIFY action ENUM('assign','end_assignment','add_lesson','change_lesson','remove_lesson','share_room','end_share','sync') NOT NULL;
ALTER TABLE timetable_slot DROP FOREIGN KEY fk_timetable_slot_moved_from;
ALTER TABLE timetable_slot DROP INDEX fk_timetable_slot_moved_from, DROP COLUMN moved_from;
DELETE FROM school_period WHERE school_id IS NULL;
-- Also refused when one school holds two schedules with the same period name in one year.
ALTER TABLE school_period DROP FOREIGN KEY fk_school_period_schedule;
ALTER TABLE school_period
 ADD UNIQUE KEY uq_school_period_label (school_id,year_id,period_label),
 DROP INDEX uq_school_period_schedule_label,
 DROP INDEX ix_school_period_school,
 DROP CONSTRAINT ck_school_period_weekdays,
 MODIFY school_id INT NOT NULL,
 DROP COLUMN weekdays,
 DROP COLUMN period_kind,
 DROP COLUMN schedule_id;
DROP TABLE bell_schedule;
