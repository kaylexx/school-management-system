-- V2-06: district calendar, school settings, class catalogue and grading scale versions.
-- No legacy school, grade, calendar or class rows are backfilled.
-- migrate:up
CREATE TABLE academic_year (
    year_id INT AUTO_INCREMENT PRIMARY KEY,
    organization_id INT NOT NULL,
    year_name VARCHAR(60) NOT NULL,
    begins DATE NOT NULL,
    ends DATE NOT NULL,
    status ENUM('planned','current','closed') NOT NULL DEFAULT 'planned',
    current_org INT AS (IF(status='current',organization_id,NULL)) PERSISTENT,
    UNIQUE KEY uq_academic_year_name (organization_id,year_name),
    UNIQUE KEY uq_academic_current_year (current_org),
    FOREIGN KEY (organization_id) REFERENCES authority_organization(organization_id),
    CHECK (begins<ends)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE academic_term (
    term_id INT AUTO_INCREMENT PRIMARY KEY,
    year_id INT NOT NULL,
    term_name VARCHAR(60) NOT NULL,
    begins DATE NOT NULL,
    ends DATE NOT NULL,
    UNIQUE KEY uq_academic_term_name (year_id,term_name),
    FOREIGN KEY (year_id) REFERENCES academic_year(year_id),
    CHECK (begins<=ends)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE academic_calendar_day (
    day_id INT AUTO_INCREMENT PRIMARY KEY,
    year_id INT NOT NULL,
    school_id INT NULL,
    event_name VARCHAR(100) NOT NULL,
    begins DATE NOT NULL,
    ends DATE NOT NULL,
    kind ENUM('closed','open') NOT NULL,
    approval_ref VARCHAR(96) NULL,
    reason VARCHAR(240) NULL,
    FOREIGN KEY (year_id) REFERENCES academic_year(year_id),
    FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
    CHECK (begins<=ends),
    CHECK ((school_id IS NULL AND kind='closed') OR (school_id IS NOT NULL AND approval_ref IS NOT NULL AND reason IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE academic_grade (
    grade_id INT AUTO_INCREMENT PRIMARY KEY,
    organization_id INT NOT NULL,
    grade_name VARCHAR(40) NOT NULL,
    display_order INT UNSIGNED NOT NULL,
    UNIQUE KEY uq_academic_grade_name (organization_id,grade_name),
    UNIQUE KEY uq_academic_grade_order (organization_id,display_order),
    FOREIGN KEY (organization_id) REFERENCES authority_organization(organization_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE academic_class (
    class_id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT NOT NULL,
    year_id INT NOT NULL,
    grade_id INT NOT NULL,
    class_name VARCHAR(60) NOT NULL,
    archived_at DATETIME(6) NULL,
    UNIQUE KEY uq_academic_class_name (school_id,year_id,class_name),
    FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
    FOREIGN KEY (year_id) REFERENCES academic_year(year_id),
    FOREIGN KEY (grade_id) REFERENCES academic_grade(grade_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE academic_school_contact (
    contact_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id INT NOT NULL,
    phone VARCHAR(30) NULL,
    email VARCHAR(254) NULL,
    office_hours VARCHAR(120) NULL,
    confirmed_on DATE NOT NULL,
    confirmed_by INT NOT NULL,
    confirmed_at DATETIME(6) NOT NULL,
    FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
    FOREIGN KEY (confirmed_by) REFERENCES usertable(userID),
    KEY ix_academic_contact_school (school_id,contact_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE academic_grading_scale (
    scale_id INT AUTO_INCREMENT PRIMARY KEY,
    year_id INT NOT NULL,
    school_id INT NULL,
    scope_school INT AS (COALESCE(school_id,0)) PERSISTENT,
    bands JSON NOT NULL,
    reason VARCHAR(240) NULL,
    approval_ref VARCHAR(96) NULL,
    effective_on DATE NULL,
    approved_at DATETIME(6) NULL,
    UNIQUE KEY uq_academic_scale_scope (year_id,scope_school),
    FOREIGN KEY (year_id) REFERENCES academic_year(year_id),
    FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
    CHECK (school_id IS NULL OR reason IS NOT NULL),
    CHECK ((approved_at IS NULL AND approval_ref IS NULL AND effective_on IS NULL) OR
           (approved_at IS NOT NULL AND approval_ref IS NOT NULL AND effective_on IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE academic_setup_audit (
    audit_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id INT NOT NULL,
    school_id INT NULL,
    actor_id INT NOT NULL,
    action_code VARCHAR(32) NOT NULL,
    entity_id BIGINT UNSIGNED NOT NULL,
    detail JSON NOT NULL,
    occurred_at DATETIME(6) NOT NULL,
    FOREIGN KEY (organization_id) REFERENCES authority_organization(organization_id),
    FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
    FOREIGN KEY (actor_id) REFERENCES usertable(userID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE academic_setup_audit;
DROP TABLE academic_grading_scale;
DROP TABLE academic_school_contact;
DROP TABLE academic_class;
DROP TABLE academic_grade;
DROP TABLE academic_calendar_day;
DROP TABLE academic_term;
DROP TABLE academic_year;