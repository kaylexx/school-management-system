-- V2-04/05 late finalization (owner policy of 2026-12-18): attendance of a previous confirmed open day can
-- be completed and made final by the lesson teacher only with a Principal's recorded permission. The row is
-- the audit record: who allowed it, why, until when, and the revision that used it. One open permission
-- per lesson. The final revision itself stays in attendance_session_revision.
-- migrate:up
CREATE TABLE attendance_late_permission (
 permission_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 session_id BIGINT UNSIGNED NOT NULL,
 school_id INT NOT NULL,
 teacher_id INT NOT NULL,
 granted_by INT NOT NULL,
 reason VARCHAR(240) NOT NULL,
 granted_at DATETIME(6) NOT NULL,
 valid_until DATE NOT NULL,
 used_revision INT NULL,
 used_at DATETIME(6) NULL,
 withdrawn_by INT NULL,
 withdrawn_at DATETIME(6) NULL,
 open_permission TINYINT AS (IF(used_at IS NULL AND withdrawn_at IS NULL, 1, NULL)) PERSISTENT,
 UNIQUE KEY uq_late_permission_open (session_id, open_permission),
 KEY ix_late_permission_school (school_id, granted_at),
 FOREIGN KEY (session_id) REFERENCES verified_class_session(session_id),
 FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
 FOREIGN KEY (teacher_id) REFERENCES usertable(userID),
 FOREIGN KEY (granted_by) REFERENCES usertable(userID),
 FOREIGN KEY (withdrawn_by) REFERENCES usertable(userID),
 CHECK (granted_by <> teacher_id AND CHAR_LENGTH(TRIM(reason)) > 0),
 CHECK ((used_at IS NULL) = (used_revision IS NULL)),
 CHECK ((withdrawn_at IS NULL) = (withdrawn_by IS NULL)),
 CHECK (used_at IS NULL OR withdrawn_at IS NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE attendance_late_permission;
