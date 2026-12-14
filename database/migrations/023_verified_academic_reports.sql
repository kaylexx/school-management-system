-- Independently reviewed report versions. No automatic report generation or publication.
-- migrate:up
CREATE TABLE verified_academic_report (
 report_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 school_id INT NOT NULL,
 student_id INT NOT NULL,
 period_ref VARCHAR(96) NOT NULL,
 version_no INT UNSIGNED NOT NULL,
 title VARCHAR(160) NOT NULL,
 evidence_ref VARCHAR(96) NOT NULL,
 reviewed_by INT NOT NULL,
 reviewed_at DATETIME(6) NULL,
 published_by INT NULL,
 published_at DATETIME(6) NULL,
 publication_ref VARCHAR(96) NULL,
 withdrawn_at DATETIME(6) NULL,
 UNIQUE KEY uq_academic_report_version (school_id,student_id,period_ref,version_no),
 FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
 FOREIGN KEY (student_id) REFERENCES usertable(userID),
 FOREIGN KEY (reviewed_by) REFERENCES usertable(userID),
 FOREIGN KEY (published_by) REFERENCES usertable(userID),
 CHECK (version_no>0 AND TRIM(title)<>'' AND TRIM(period_ref)<>'' AND TRIM(evidence_ref)<>''),
 CHECK ((published_at IS NULL AND published_by IS NULL AND publication_ref IS NULL)
    OR (published_at IS NOT NULL AND reviewed_at IS NOT NULL AND published_at>=reviewed_at
        AND published_by IS NOT NULL AND publication_ref IS NOT NULL AND TRIM(publication_ref)<>''))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE verified_academic_report_grade (
 report_id BIGINT UNSIGNED NOT NULL,
 grade_id INT NOT NULL,
 grade_publication_ref VARCHAR(96) NOT NULL,
 PRIMARY KEY (report_id,grade_id),
 FOREIGN KEY (report_id) REFERENCES verified_academic_report(report_id),
 FOREIGN KEY (grade_id) REFERENCES verified_grade_record(grade_id),
 CHECK (TRIM(grade_publication_ref)<>'')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE academic_report_access (
 access_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 report_id BIGINT UNSIGNED NOT NULL,
 viewer_id INT NOT NULL,
 scope_ref VARCHAR(64) NOT NULL,
 accessed_at DATETIME(6) NOT NULL,
 FOREIGN KEY (report_id) REFERENCES verified_academic_report(report_id),
 FOREIGN KEY (viewer_id) REFERENCES usertable(userID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE academic_report_access;
DROP TABLE verified_academic_report_grade;
DROP TABLE verified_academic_report;
