-- Independently attested read authority. Grants confer no provisioning or mutation rights.
-- migrate:up
CREATE TABLE administrator_record_read_authority (
 authority_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 scope_id BIGINT UNSIGNED NOT NULL,
 administrator_id INT NOT NULL,
 attested_by INT NOT NULL,
 evidence_ref VARCHAR(96) NOT NULL,
 confirmed_at DATETIME(6) NOT NULL,
 expires_at DATETIME(6) NOT NULL,
 revoked_at DATETIME(6) NULL,
 KEY ix_arr_actor (administrator_id,scope_id),
 FOREIGN KEY (scope_id) REFERENCES organization_school_scope(scope_id),
 FOREIGN KEY (administrator_id) REFERENCES usertable(userID),
 FOREIGN KEY (attested_by) REFERENCES usertable(userID),
 CHECK (administrator_id<>attested_by AND expires_at>confirmed_at AND CHAR_LENGTH(TRIM(evidence_ref))>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE teacher_attendance_read_authority (
 authority_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 attendance_id INT NOT NULL,
 scope_id BIGINT UNSIGNED NOT NULL,
 teacher_id INT NOT NULL,
 attested_by INT NOT NULL,
 assignment_ref VARCHAR(96) NOT NULL,
 roster_ref VARCHAR(96) NOT NULL,
 confirmed_at DATETIME(6) NOT NULL,
 expires_at DATETIME(6) NOT NULL,
 revoked_at DATETIME(6) NULL,
 KEY ix_tar_record_teacher (attendance_id,teacher_id),
 FOREIGN KEY (attendance_id) REFERENCES attendance_record_provenance(attendance_id),
 FOREIGN KEY (scope_id) REFERENCES organization_school_scope(scope_id),
 FOREIGN KEY (teacher_id) REFERENCES usertable(userID),
 FOREIGN KEY (attested_by) REFERENCES usertable(userID),
 CHECK (teacher_id<>attested_by AND expires_at>confirmed_at
    AND CHAR_LENGTH(TRIM(assignment_ref))>0 AND CHAR_LENGTH(TRIM(roster_ref))>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE student_directory_access (
 access_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 viewer_id INT NOT NULL,
 school_id INT NOT NULL,
 scope_ref VARCHAR(64) NOT NULL,
 accessed_at DATETIME(6) NOT NULL,
 FOREIGN KEY (viewer_id) REFERENCES usertable(userID),
 FOREIGN KEY (school_id) REFERENCES schooltable(schoolID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE student_directory_access;
DROP TABLE teacher_attendance_read_authority;
DROP TABLE administrator_record_read_authority;
