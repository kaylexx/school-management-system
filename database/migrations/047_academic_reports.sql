-- V2-14 (Claude): academic reports for a term (DR-06, D-044). Built on the V2 setting only: academic_term,
-- academic_class, teacher_assignment, the verified class roster and approved V2-13 grade work. The legacy
-- verified_academic_report (023, intake of legacy grades) is not read or changed.
-- Each subject teacher prepares the part of a class (results from approved grade work, a comment per student)
-- and sends it; each sending is a sealed version. The Principal returns a part with a reason, or publishes one
-- or more classes in one transaction: every student gets a fixed copy (results, letters, comments, attendance
-- counts) as a new version. A published version never changes. Each line keeps the fingerprint of the grade
-- work it came from: when a source grade changes afterwards, families cannot open the report until a new
-- version is published. Withdrawal needs a reason. report_event is the audit trail.
-- migrate:up
CREATE TABLE report_part (
 part_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 school_id INT NOT NULL,
 term_id INT NOT NULL,
 class_id INT NOT NULL,
 subject_id INT NOT NULL,
 state ENUM('draft','sent','returned') NOT NULL DEFAULT 'draft',
 revision INT UNSIGNED NOT NULL DEFAULT 0,
 version_no INT UNSIGNED NOT NULL DEFAULT 0,
 sent_by INT NULL,
 sent_at DATETIME(6) NULL,
 returned_by INT NULL,
 returned_at DATETIME(6) NULL,
 return_reason VARCHAR(500) NULL,
 changed_at DATETIME(6) NOT NULL,
 UNIQUE KEY uq_report_part (term_id,class_id,subject_id),
 KEY ix_report_part_school (school_id,term_id),
 FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
 FOREIGN KEY (term_id) REFERENCES academic_term(term_id),
 FOREIGN KEY (class_id) REFERENCES academic_class(class_id),
 FOREIGN KEY (subject_id) REFERENCES academic_subject_catalogue(subject_id),
 FOREIGN KEY (sent_by) REFERENCES usertable(userID),
 FOREIGN KEY (returned_by) REFERENCES usertable(userID),
 CHECK ((sent_by IS NULL) = (sent_at IS NULL) AND (returned_by IS NULL) = (returned_at IS NULL)
   AND (state<>'sent' OR (sent_at IS NOT NULL AND version_no>0))
   AND (state<>'returned' OR (returned_at IS NOT NULL AND return_reason IS NOT NULL AND TRIM(return_reason)<>'')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE report_part_comment (
 part_id BIGINT UNSIGNED NOT NULL,
 student_id INT NOT NULL,
 comment VARCHAR(500) NOT NULL,
 changed_by INT NOT NULL,
 changed_at DATETIME(6) NOT NULL,
 PRIMARY KEY (part_id,student_id),
 FOREIGN KEY (part_id) REFERENCES report_part(part_id),
 FOREIGN KEY (student_id) REFERENCES usertable(userID),
 FOREIGN KEY (changed_by) REFERENCES usertable(userID),
 CHECK (TRIM(comment)<>'')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE report_part_version (
 version_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 part_id BIGINT UNSIGNED NOT NULL,
 version_no INT UNSIGNED NOT NULL,
 sent_by INT NOT NULL,
 sent_at DATETIME(6) NOT NULL,
 source_ref CHAR(64) NOT NULL,
 scale_bands JSON NULL,
 UNIQUE KEY uq_report_part_version (part_id,version_no),
 FOREIGN KEY (part_id) REFERENCES report_part(part_id),
 FOREIGN KEY (sent_by) REFERENCES usertable(userID),
 CHECK (version_no>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE report_part_line (
 version_id BIGINT UNSIGNED NOT NULL,
 student_id INT NOT NULL,
 result DECIMAL(5,1) NULL,
 works SMALLINT UNSIGNED NOT NULL,
 comment VARCHAR(500) NULL,
 PRIMARY KEY (version_id,student_id),
 FOREIGN KEY (version_id) REFERENCES report_part_version(version_id),
 FOREIGN KEY (student_id) REFERENCES usertable(userID),
 CHECK (result IS NULL OR result BETWEEN 0 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE report_publication (
 publication_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 school_id INT NOT NULL,
 term_id INT NOT NULL,
 published_by INT NOT NULL,
 published_at DATETIME(6) NOT NULL,
 class_names VARCHAR(500) NOT NULL,
 classes SMALLINT UNSIGNED NOT NULL,
 reports INT UNSIGNED NOT NULL,
 KEY ix_report_publication (school_id,term_id,published_at),
 FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
 FOREIGN KEY (term_id) REFERENCES academic_term(term_id),
 FOREIGN KEY (published_by) REFERENCES usertable(userID),
 CHECK (classes>0 AND reports>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE student_report (
 report_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 school_id INT NOT NULL,
 term_id INT NOT NULL,
 class_id INT NOT NULL,
 student_id INT NOT NULL,
 version_no INT UNSIGNED NOT NULL,
 publication_id BIGINT UNSIGNED NOT NULL,
 published_by INT NOT NULL,
 published_at DATETIME(6) NOT NULL,
 lessons INT UNSIGNED NULL,
 present INT UNSIGNED NULL,
 late INT UNSIGNED NULL,
 absent INT UNSIGNED NULL,
 not_recorded INT UNSIGNED NULL,
 withdrawn_by INT NULL,
 withdrawn_at DATETIME(6) NULL,
 withdraw_reason VARCHAR(500) NULL,
 UNIQUE KEY uq_student_report_version (term_id,student_id,version_no),
 KEY ix_student_report_class (term_id,class_id),
 FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
 FOREIGN KEY (term_id) REFERENCES academic_term(term_id),
 FOREIGN KEY (class_id) REFERENCES academic_class(class_id),
 FOREIGN KEY (student_id) REFERENCES usertable(userID),
 FOREIGN KEY (publication_id) REFERENCES report_publication(publication_id),
 FOREIGN KEY (published_by) REFERENCES usertable(userID),
 FOREIGN KEY (withdrawn_by) REFERENCES usertable(userID),
 CHECK (version_no>0 AND (withdrawn_by IS NULL) = (withdrawn_at IS NULL)
   AND (withdrawn_at IS NULL OR (withdraw_reason IS NOT NULL AND TRIM(withdraw_reason)<>''))
   AND ((lessons IS NULL) = (present IS NULL) AND (lessons IS NULL) = (late IS NULL) AND (lessons IS NULL) = (absent IS NULL)
     AND (lessons IS NULL) = (not_recorded IS NULL))
   AND (lessons IS NULL OR lessons = present + late + absent))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE student_report_line (
 report_id BIGINT UNSIGNED NOT NULL,
 subject_id INT NOT NULL,
 subject_name VARCHAR(120) NOT NULL,
 teacher_name VARCHAR(160) NULL,
 part_version_id BIGINT UNSIGNED NULL,
 result DECIMAL(5,1) NULL,
 letter VARCHAR(16) NULL,
 comment VARCHAR(500) NULL,
 source_ref CHAR(64) NULL,
 PRIMARY KEY (report_id,subject_id),
 FOREIGN KEY (report_id) REFERENCES student_report(report_id),
 FOREIGN KEY (subject_id) REFERENCES academic_subject_catalogue(subject_id),
 FOREIGN KEY (part_version_id) REFERENCES report_part_version(version_id),
 CHECK ((part_version_id IS NULL) = (source_ref IS NULL) AND (part_version_id IS NOT NULL OR (result IS NULL AND letter IS NULL AND comment IS NULL))
   AND (result IS NULL OR result BETWEEN 0 AND 100) AND (letter IS NULL OR result IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE report_event (
 event_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 part_id BIGINT UNSIGNED NULL,
 publication_id BIGINT UNSIGNED NULL,
 report_id BIGINT UNSIGNED NULL,
 actor_id INT NOT NULL,
 action ENUM('sent','returned','published','withdrawn') NOT NULL,
 reason VARCHAR(500) NULL,
 occurred_at DATETIME(6) NOT NULL,
 KEY ix_report_event_part (part_id),
 KEY ix_report_event_report (report_id),
 FOREIGN KEY (part_id) REFERENCES report_part(part_id),
 FOREIGN KEY (publication_id) REFERENCES report_publication(publication_id),
 FOREIGN KEY (report_id) REFERENCES student_report(report_id),
 FOREIGN KEY (actor_id) REFERENCES usertable(userID),
 CHECK ((action IN ('sent','returned')) = (part_id IS NOT NULL)
   AND (action<>'published' OR publication_id IS NOT NULL)
   AND (action<>'withdrawn' OR report_id IS NOT NULL)
   AND (action NOT IN ('returned','withdrawn') OR (reason IS NOT NULL AND TRIM(reason)<>'')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE student_report_access (
 access_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 report_id BIGINT UNSIGNED NOT NULL,
 user_id INT NOT NULL,
 role TINYINT UNSIGNED NOT NULL,
 accessed_at DATETIME(6) NOT NULL,
 KEY ix_student_report_access (report_id),
 FOREIGN KEY (report_id) REFERENCES student_report(report_id),
 FOREIGN KEY (user_id) REFERENCES usertable(userID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE student_report_access;
DROP TABLE report_event;
DROP TABLE student_report_line;
DROP TABLE student_report;
DROP TABLE report_publication;
DROP TABLE report_part_line;
DROP TABLE report_part_version;
DROP TABLE report_part_comment;
DROP TABLE report_part;
