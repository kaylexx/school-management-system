-- V2-06: reviewed school-scoped subject settings, with no inferred legacy associations.
-- migrate:up
CREATE TABLE academic_subject_catalogue (
    subject_id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT NOT NULL,
    grade_id INT NOT NULL,
    subject_name VARCHAR(100) NOT NULL,
    subject_code VARCHAR(10) NOT NULL,
    credits DECIMAL(4,2) NOT NULL,
    archived_at DATETIME(6) NULL,
    UNIQUE KEY uq_academic_subject_code (school_id,subject_code),
    CONSTRAINT fk_academic_subject_school FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
    CONSTRAINT fk_academic_subject_grade FOREIGN KEY (grade_id) REFERENCES gradetable(gradeID),
    CHECK (credits BETWEEN 0 AND 10)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE academic_subject_audit (
    audit_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    subject_id INT NOT NULL,
    actor_id INT NOT NULL,
    school_id INT NOT NULL,
    action ENUM('create','update','archive') NOT NULL,
    previous_value JSON NULL,
    new_value JSON NOT NULL,
    occurred_at DATETIME(6) NOT NULL,
    CONSTRAINT fk_academic_subject_audit_subject FOREIGN KEY (subject_id) REFERENCES academic_subject_catalogue(subject_id),
    CONSTRAINT fk_academic_subject_audit_actor FOREIGN KEY (actor_id) REFERENCES usertable(userID),
    CONSTRAINT fk_academic_subject_audit_school FOREIGN KEY (school_id) REFERENCES schooltable(schoolID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE academic_subject_audit;
DROP TABLE academic_subject_catalogue;