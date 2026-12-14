-- Reviewed reporting inputs only. No inferred schedules, duplicate policy or legacy backfill.
-- migrate:up
CREATE TABLE verified_attendance_period (
 period_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 school_id INT NOT NULL,
 timezone VARCHAR(64) NOT NULL,
 start_day DATE NOT NULL,
 end_day DATE NOT NULL,
 academic_calendar_ref VARCHAR(96) NOT NULL,
 opportunity_source_ref VARCHAR(96) NOT NULL,
 reviewed_by INT NOT NULL,
 reviewed_at DATETIME(6) NULL,
 revoked_at DATETIME(6) NULL,
 KEY ix_vap_school (school_id,period_id),
 FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
 FOREIGN KEY (reviewed_by) REFERENCES usertable(userID),
 CHECK (end_day>=start_day AND CHAR_LENGTH(TRIM(academic_calendar_ref))>0
    AND CHAR_LENGTH(TRIM(opportunity_source_ref))>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE verified_attendance_opportunity (
 period_id BIGINT UNSIGNED NOT NULL,
 opportunity_key VARCHAR(96) NOT NULL,
 student_id INT NOT NULL,
 school_day DATE NOT NULL,
 elapsed_at DATETIME(6) NOT NULL,
 attendance_id INT NULL,
 PRIMARY KEY (period_id,opportunity_key),
 UNIQUE KEY uq_vao_mark (period_id,attendance_id),
 FOREIGN KEY (period_id) REFERENCES verified_attendance_period(period_id),
 FOREIGN KEY (student_id) REFERENCES usertable(userID),
 FOREIGN KEY (attendance_id) REFERENCES attendance_record_provenance(attendance_id),
 CHECK (CHAR_LENGTH(TRIM(opportunity_key))>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE verified_attendance_opportunity;
DROP TABLE verified_attendance_period;
