-- V2-08 (Claude): teacher assignments, confirmed bell periods and the weekly timetable of a school.
-- Lessons stay in verified_class_session (022); a weekly slot only generates them, through the current
-- term, with the roster of the verified class enrollment (034). Nothing is backfilled from legacy tables.
-- Rooms come from Codex's confirmed catalogue (035, school_room). A shared room needs an explicit, dated approval.
-- migrate:up
CREATE TABLE school_period (
 period_id INT AUTO_INCREMENT PRIMARY KEY,
 school_id INT NOT NULL,
 year_id INT NOT NULL,
 period_label VARCHAR(32) NOT NULL,
 starts_time TIME NOT NULL,
 ends_time TIME NOT NULL,
 confirmed_by INT NOT NULL,
 confirmed_at DATETIME(6) NOT NULL,
 evidence_ref VARCHAR(96) NOT NULL,
 retired_at DATETIME(6) NULL,
 UNIQUE KEY uq_school_period_label (school_id,year_id,period_label),
 FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
 FOREIGN KEY (year_id) REFERENCES academic_year(year_id),
 FOREIGN KEY (confirmed_by) REFERENCES usertable(userID),
 CHECK (ends_time>starts_time AND TRIM(period_label)<>'' AND TRIM(evidence_ref)<>'')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE teacher_assignment (
 assignment_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 school_id INT NOT NULL,
 teacher_id INT NOT NULL,
 subject_id INT NOT NULL,
 class_id INT NOT NULL,
 first_day DATE NOT NULL,
 last_day DATE NULL,
 assigned_by INT NOT NULL,
 assigned_at DATETIME(6) NOT NULL,
 ended_by INT NULL,
 ended_at DATETIME(6) NULL,
 KEY ix_teacher_assignment_class (class_id,subject_id,first_day),
 KEY ix_teacher_assignment_teacher (teacher_id,school_id,first_day),
 FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
 FOREIGN KEY (teacher_id) REFERENCES usertable(userID),
 FOREIGN KEY (subject_id) REFERENCES academic_subject_catalogue(subject_id),
 FOREIGN KEY (class_id) REFERENCES academic_class(class_id),
 FOREIGN KEY (assigned_by) REFERENCES usertable(userID),
 FOREIGN KEY (ended_by) REFERENCES usertable(userID),
 CHECK (assigned_by<>teacher_id AND (last_day IS NULL OR last_day>=first_day)
   AND (ended_by IS NULL) = (ended_at IS NULL) AND (ended_at IS NULL OR last_day IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE timetable_slot (
 slot_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 school_id INT NOT NULL,
 year_id INT NOT NULL,
 assignment_id BIGINT UNSIGNED NOT NULL,
 weekday TINYINT UNSIGNED NOT NULL,
 period_id INT NOT NULL,
 room_id INT NULL,
 first_day DATE NOT NULL,
 ends_before DATE NULL,
 created_by INT NOT NULL,
 created_at DATETIME(6) NOT NULL,
 ended_by INT NULL,
 ended_at DATETIME(6) NULL,
 KEY ix_timetable_slot_period (school_id,weekday,period_id,first_day),
 KEY ix_timetable_slot_assignment (assignment_id),
 FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
 FOREIGN KEY (year_id) REFERENCES academic_year(year_id),
 FOREIGN KEY (assignment_id) REFERENCES teacher_assignment(assignment_id),
 FOREIGN KEY (period_id) REFERENCES school_period(period_id),
 FOREIGN KEY (school_id,room_id) REFERENCES school_room(school_id,room_id),
 FOREIGN KEY (created_by) REFERENCES usertable(userID),
 FOREIGN KEY (ended_by) REFERENCES usertable(userID),
 CHECK (weekday BETWEEN 1 AND 5 AND (ends_before IS NULL OR ends_before>=first_day)
   AND (ended_by IS NULL) = (ended_at IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE timetable_room_share (
 share_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 school_id INT NOT NULL,
 room_id INT NOT NULL,
 slot_id BIGINT UNSIGNED NOT NULL,
 reason VARCHAR(240) NOT NULL,
 first_day DATE NOT NULL,
 last_day DATE NOT NULL,
 approved_by INT NOT NULL,
 approved_at DATETIME(6) NOT NULL,
 ended_by INT NULL,
 ended_at DATETIME(6) NULL,
 KEY ix_timetable_room_share_slot (slot_id),
 FOREIGN KEY (school_id,room_id) REFERENCES school_room(school_id,room_id),
 FOREIGN KEY (slot_id) REFERENCES timetable_slot(slot_id),
 FOREIGN KEY (approved_by) REFERENCES usertable(userID),
 FOREIGN KEY (ended_by) REFERENCES usertable(userID),
 CHECK (last_day>=first_day AND TRIM(reason)<>'' AND (ended_by IS NULL) = (ended_at IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE timetable_audit (
 audit_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 school_id INT NOT NULL,
 actor_id INT NOT NULL,
 action ENUM('assign','end_assignment','add_lesson','change_lesson','remove_lesson','share_room','end_share','sync') NOT NULL,
 entity_id BIGINT UNSIGNED NOT NULL,
 detail JSON NOT NULL,
 occurred_at DATETIME(6) NOT NULL,
 KEY ix_timetable_audit_school (school_id,occurred_at),
 FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
 FOREIGN KEY (actor_id) REFERENCES usertable(userID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One active lesson per class, day and period; revoked lessons stay as history (022 stays intact).
ALTER TABLE verified_class_session
 ADD COLUMN active_slot TINYINT AS (IF(revoked_at IS NULL,1,NULL)) PERSISTENT,
 ADD UNIQUE KEY uq_verified_active_slot (scope_id,class_ref,school_day,period_label,active_slot),
 ADD KEY ix_verified_session_timetable (timetable_ref,school_day),
 DROP INDEX uq_verified_timetable_slot;

-- migrate:down
ALTER TABLE verified_class_session
 ADD UNIQUE KEY uq_verified_timetable_slot (scope_id,class_ref,school_day,period_label),
 DROP INDEX ix_verified_session_timetable,
 DROP INDEX uq_verified_active_slot,
 DROP COLUMN active_slot;
DROP TABLE timetable_audit;
DROP TABLE timetable_room_share;
DROP TABLE timetable_slot;
DROP TABLE teacher_assignment;
DROP TABLE school_period;
