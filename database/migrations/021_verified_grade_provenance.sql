-- Explicit original-school grade evidence and separate publication. No legacy backfill.
-- migrate:up
CREATE TABLE verified_grade_record (
 grade_id INT PRIMARY KEY,
 school_id INT NOT NULL,
 student_id INT NOT NULL,
 assignment_id INT NOT NULL,
 reviewed_label VARCHAR(200) NOT NULL,
 points_earned DECIMAL(5,2) NULL,
 percentage DECIMAL(5,2) NULL,
 letter_grade VARCHAR(3) NULL,
 graded_day DATE NOT NULL,
 verified_by INT NOT NULL,
 verified_at DATETIME(6) NOT NULL,
 evidence_ref VARCHAR(96) NOT NULL,
 published_by INT NULL,
 published_at DATETIME(6) NULL,
 publication_ref VARCHAR(96) NULL,
 withdrawn_at DATETIME(6) NULL,
 FOREIGN KEY (grade_id) REFERENCES student_grades(gradeID),
 FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
 FOREIGN KEY (student_id) REFERENCES usertable(userID),
 FOREIGN KEY (assignment_id) REFERENCES assignments(assignmentID),
 FOREIGN KEY (verified_by) REFERENCES usertable(userID),
 FOREIGN KEY (published_by) REFERENCES usertable(userID),
 CHECK (CHAR_LENGTH(TRIM(evidence_ref))>0 AND CHAR_LENGTH(TRIM(reviewed_label))>0),
 CHECK ((published_at IS NULL AND published_by IS NULL AND publication_ref IS NULL)
    OR (published_at>=verified_at AND published_by IS NOT NULL AND CHAR_LENGTH(TRIM(publication_ref))>0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE teacher_grade_read_authority (
 authority_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 grade_id INT NOT NULL,
 scope_id BIGINT UNSIGNED NOT NULL,
 teacher_id INT NOT NULL,
 attested_by INT NOT NULL,
 assignment_ref VARCHAR(96) NOT NULL,
 roster_ref VARCHAR(96) NOT NULL,
 confirmed_at DATETIME(6) NOT NULL,
 expires_at DATETIME(6) NOT NULL,
 revoked_at DATETIME(6) NULL,
 KEY ix_tgr_grade_teacher (grade_id,teacher_id),
 FOREIGN KEY (grade_id) REFERENCES verified_grade_record(grade_id),
 FOREIGN KEY (scope_id) REFERENCES organization_school_scope(scope_id),
 FOREIGN KEY (teacher_id) REFERENCES usertable(userID),
 FOREIGN KEY (attested_by) REFERENCES usertable(userID),
 CHECK (teacher_id<>attested_by AND expires_at>confirmed_at
    AND CHAR_LENGTH(TRIM(assignment_ref))>0 AND CHAR_LENGTH(TRIM(roster_ref))>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE grade_record_access (
 access_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 grade_id INT NOT NULL,
 viewer_id INT NOT NULL,
 scope_ref VARCHAR(64) NOT NULL,
 accessed_at DATETIME(6) NOT NULL,
 FOREIGN KEY (grade_id) REFERENCES verified_grade_record(grade_id),
 FOREIGN KEY (viewer_id) REFERENCES usertable(userID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE grade_record_access;
DROP TABLE teacher_grade_read_authority;
DROP TABLE verified_grade_record;
