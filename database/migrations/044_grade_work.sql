-- V2-13 (Claude): class work, score revisions, Principal review and publication (owner decision 2026-12-18).
-- Built on the confirmed V2 setting only: academic_class, academic_subject_catalogue, academic_term and the
-- verified class roster. Legacy assignments / student_grades rows are not read, copied or recalculated.
-- Teachers prepare scores as append-only revisions (like attendance). A Principal returns or approves the
-- work; approval fixes the grading scale used (its id and a copy of the bands), and only published work is
-- readable by families (grade_published_for_student()). After approval a score changes only through a
-- Principal correction with a reason, as a new revision. grade_work_event is the audit trail.
-- migrate:up
CREATE TABLE grade_work (
 work_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 school_id INT NOT NULL,
 year_id INT NOT NULL,
 term_id INT NULL,
 class_id INT NOT NULL,
 subject_id INT NOT NULL,
 title VARCHAR(120) NOT NULL,
 work_type ENUM('homework','quiz','exam','project','challenge','review') NOT NULL,
 due_day DATE NOT NULL,
 max_points DECIMAL(6,2) NOT NULL,
 term_share DECIMAL(5,2) NULL,
 instructions VARCHAR(2000) NULL,
 created_by INT NOT NULL,
 created_at DATETIME(6) NOT NULL,
 closed_by INT NULL,
 closed_at DATETIME(6) NULL,
 review_state ENUM('draft','submitted','approved') NOT NULL DEFAULT 'draft',
 submitted_by INT NULL,
 submitted_at DATETIME(6) NULL,
 approved_by INT NULL,
 approved_at DATETIME(6) NULL,
 scale_id INT NULL,
 scale_bands JSON NULL,
 published_by INT NULL,
 published_at DATETIME(6) NULL,
 withdrawn_by INT NULL,
 withdrawn_at DATETIME(6) NULL,
 KEY ix_grade_work_class (class_id,subject_id,due_day),
 KEY ix_grade_work_review (school_id,review_state),
 FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
 FOREIGN KEY (year_id) REFERENCES academic_year(year_id),
 FOREIGN KEY (term_id) REFERENCES academic_term(term_id),
 FOREIGN KEY (class_id) REFERENCES academic_class(class_id),
 FOREIGN KEY (subject_id) REFERENCES academic_subject_catalogue(subject_id),
 FOREIGN KEY (created_by) REFERENCES usertable(userID),
 FOREIGN KEY (closed_by) REFERENCES usertable(userID),
 FOREIGN KEY (submitted_by) REFERENCES usertable(userID),
 FOREIGN KEY (approved_by) REFERENCES usertable(userID),
 FOREIGN KEY (scale_id) REFERENCES academic_grading_scale(scale_id),
 FOREIGN KEY (published_by) REFERENCES usertable(userID),
 FOREIGN KEY (withdrawn_by) REFERENCES usertable(userID),
 CHECK (TRIM(title)<>'' AND max_points>0 AND max_points<=1000 AND (term_share IS NULL OR term_share BETWEEN 0 AND 100)
   AND (closed_by IS NULL) = (closed_at IS NULL) AND (submitted_by IS NULL) = (submitted_at IS NULL)
   AND (approved_by IS NULL) = (approved_at IS NULL) AND (published_by IS NULL) = (published_at IS NULL)
   AND (withdrawn_by IS NULL) = (withdrawn_at IS NULL)
   AND (review_state<>'approved' OR approved_at IS NOT NULL)
   AND (published_at IS NULL OR review_state='approved')
   AND (scale_id IS NULL) = (scale_bands IS NULL)
   AND (withdrawn_at IS NULL OR published_at IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE grade_score_revision (
 revision_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 work_id BIGINT UNSIGNED NOT NULL,
 revision_no INT UNSIGNED NOT NULL,
 change_kind ENUM('draft','correction') NOT NULL,
 changed_by INT NOT NULL,
 changed_at DATETIME(6) NOT NULL,
 reason VARCHAR(240) NULL,
 UNIQUE KEY uq_grade_revision (work_id,revision_no),
 FOREIGN KEY (work_id) REFERENCES grade_work(work_id),
 FOREIGN KEY (changed_by) REFERENCES usertable(userID),
 CHECK (revision_no>=1 AND (change_kind='draft' OR TRIM(COALESCE(reason,''))<>''))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE grade_score (
 revision_id BIGINT UNSIGNED NOT NULL,
 work_id BIGINT UNSIGNED NOT NULL,
 student_id INT NOT NULL,
 points DECIMAL(6,2) NULL,
 PRIMARY KEY (revision_id,student_id),
 KEY ix_grade_score_student (student_id,work_id),
 FOREIGN KEY (revision_id) REFERENCES grade_score_revision(revision_id),
 FOREIGN KEY (work_id) REFERENCES grade_work(work_id),
 FOREIGN KEY (student_id) REFERENCES usertable(userID),
 CHECK (points IS NULL OR points>=0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE grade_work_event (
 event_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 work_id BIGINT UNSIGNED NOT NULL,
 actor_id INT NOT NULL,
 kind ENUM('create','change','close','save','submit','return','approve','publish','withdraw','correct') NOT NULL,
 detail JSON NOT NULL,
 occurred_at DATETIME(6) NOT NULL,
 KEY ix_grade_work_event (work_id,occurred_at),
 FOREIGN KEY (work_id) REFERENCES grade_work(work_id),
 FOREIGN KEY (actor_id) REFERENCES usertable(userID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE grade_work_event;
DROP TABLE grade_score;
DROP TABLE grade_score_revision;
DROP TABLE grade_work;
