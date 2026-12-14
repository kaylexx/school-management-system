-- Independently reviewed timetable, roster and append-only attendance revisions.
-- migrate:up
CREATE TABLE verified_class_session (
 session_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 scope_id BIGINT UNSIGNED NOT NULL,
 teacher_id INT NOT NULL,
 class_ref VARCHAR(96) NOT NULL,
 subject_ref VARCHAR(96) NOT NULL,
 lesson_label VARCHAR(120) NOT NULL,
 period_label VARCHAR(32) NOT NULL,
 school_day DATE NOT NULL,
 timezone VARCHAR(64) NOT NULL,
 starts_at DATETIME(6) NOT NULL,
 ends_at DATETIME(6) NOT NULL,
 calendar_ref VARCHAR(96) NOT NULL,
 timetable_ref VARCHAR(96) NOT NULL,
 assignment_ref VARCHAR(96) NOT NULL,
 reviewed_by INT NOT NULL,
 reviewed_at DATETIME(6) NULL,
 revoked_at DATETIME(6) NULL,
 UNIQUE KEY uq_verified_timetable_slot (scope_id,class_ref,school_day,period_label),
 FOREIGN KEY (scope_id) REFERENCES organization_school_scope(scope_id),
 FOREIGN KEY (teacher_id) REFERENCES usertable(userID),
 FOREIGN KEY (reviewed_by) REFERENCES usertable(userID),
 CHECK (reviewed_by<>teacher_id AND ends_at>starts_at
       AND TRIM(class_ref)<>'' AND TRIM(subject_ref)<>'' AND TRIM(timetable_ref)<>''
       AND TRIM(calendar_ref)<>'' AND TRIM(assignment_ref)<>'')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE verified_class_roster (
 session_id BIGINT UNSIGNED NOT NULL,
 student_id INT NOT NULL,
 placement_period_id BIGINT UNSIGNED NOT NULL,
 enrollment_ref VARCHAR(96) NOT NULL,
 PRIMARY KEY (session_id,student_id),
 FOREIGN KEY (session_id) REFERENCES verified_class_session(session_id),
 FOREIGN KEY (student_id) REFERENCES usertable(userID),
 FOREIGN KEY (placement_period_id) REFERENCES student_school_placement(period_id),
 CHECK (TRIM(enrollment_ref)<>'')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE attendance_session_revision (
 revision_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 session_id BIGINT UNSIGNED NOT NULL,
 revision_no INT UNSIGNED NOT NULL,
 changed_by INT NOT NULL,
 change_kind ENUM('draft','finalized','correction') NOT NULL,
 reason_ref VARCHAR(96) NULL,
 changed_at DATETIME(6) NOT NULL,
 UNIQUE KEY uq_attendance_revision (session_id,revision_no),
 UNIQUE KEY uq_attendance_revision_scope (session_id,revision_id),
 FOREIGN KEY (session_id) REFERENCES verified_class_session(session_id),
 FOREIGN KEY (changed_by) REFERENCES usertable(userID),
 CHECK (revision_no>0 AND (change_kind<>'correction' OR (reason_ref IS NOT NULL AND TRIM(reason_ref)<>'')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE attendance_session_mark (
 session_id BIGINT UNSIGNED NOT NULL,
 revision_id BIGINT UNSIGNED NOT NULL,
 student_id INT NOT NULL,
 mark ENUM('present','absent','late') NOT NULL,
 PRIMARY KEY (revision_id,student_id),
 FOREIGN KEY (session_id,revision_id) REFERENCES attendance_session_revision(session_id,revision_id),
 FOREIGN KEY (session_id,student_id) REFERENCES verified_class_roster(session_id,student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE attendance_session_mark;
DROP TABLE attendance_session_revision;
DROP TABLE verified_class_roster;
DROP TABLE verified_class_session;
