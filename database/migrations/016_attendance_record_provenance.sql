-- Historical attendance ownership and explicit family release. No inferred provenance or backfill.
-- migrate:up
CREATE TABLE attendance_record_provenance (
 attendance_id INT PRIMARY KEY,
 school_id INT NOT NULL,
 student_id INT NOT NULL,
 attendance_day DATE NOT NULL,
 recorded_period VARCHAR(20) NOT NULL,
 recorded_status ENUM('present','absent','late') NOT NULL,
 verified_by INT NOT NULL,
 verified_at DATETIME(6) NOT NULL,
 evidence_ref VARCHAR(96) NOT NULL,
 family_released_at DATETIME(6) NULL,
 family_released_by INT NULL,
 family_release_ref VARCHAR(96) NULL,
 revoked_at DATETIME(6) NULL,
 revoked_by INT NULL,
 revocation_ref VARCHAR(96) NULL,
 KEY ix_attendance_origin_school (school_id,attendance_day),
 KEY ix_attendance_origin_student (student_id,attendance_day),
 FOREIGN KEY (attendance_id) REFERENCES attendance(attendanceID) ON DELETE RESTRICT,
 FOREIGN KEY (school_id) REFERENCES schooltable(schoolID) ON DELETE RESTRICT,
 FOREIGN KEY (student_id) REFERENCES usertable(userID) ON DELETE RESTRICT,
 FOREIGN KEY (verified_by) REFERENCES usertable(userID) ON DELETE RESTRICT,
 FOREIGN KEY (family_released_by) REFERENCES usertable(userID) ON DELETE RESTRICT,
 FOREIGN KEY (revoked_by) REFERENCES usertable(userID) ON DELETE RESTRICT,
 CHECK (CHAR_LENGTH(TRIM(evidence_ref))>0),
 CHECK ((family_released_at IS NULL AND family_released_by IS NULL AND family_release_ref IS NULL)
    OR (family_released_at IS NOT NULL AND family_released_at>=verified_at AND family_released_by IS NOT NULL
    AND family_release_ref IS NOT NULL AND CHAR_LENGTH(TRIM(family_release_ref))>0)),
 CHECK ((revoked_at IS NULL AND revoked_by IS NULL AND revocation_ref IS NULL)
    OR (revoked_at IS NOT NULL AND revoked_at>=verified_at AND revoked_by IS NOT NULL
    AND revocation_ref IS NOT NULL AND CHAR_LENGTH(TRIM(revocation_ref))>0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE attendance_record_access (
 access_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 attendance_id INT NOT NULL,
 viewer_id INT NOT NULL,
 scope_ref VARCHAR(96) NOT NULL,
 accessed_at DATETIME(6) NOT NULL,
 KEY ix_attendance_access_viewer (viewer_id,accessed_at),
 FOREIGN KEY (attendance_id) REFERENCES attendance_record_provenance(attendance_id) ON DELETE RESTRICT,
 FOREIGN KEY (viewer_id) REFERENCES usertable(userID) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE attendance_record_access;
DROP TABLE attendance_record_provenance;
