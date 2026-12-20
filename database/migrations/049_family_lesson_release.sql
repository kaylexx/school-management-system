-- Explicit release of independently verified timetable and final attendance snapshots.
-- migrate:up
CREATE TABLE family_lesson_release (
    release_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    session_id BIGINT UNSIGNED NOT NULL,
    release_kind ENUM('timetable','attendance') NOT NULL,
    revision_id BIGINT UNSIGNED NULL,
    published_by INT NOT NULL,
    published_at DATETIME(6) NOT NULL,
    withdrawn_by INT NULL,
    withdrawn_at DATETIME(6) NULL,
    current_kind VARCHAR(16) AS (IF(withdrawn_at IS NULL,release_kind,NULL)) PERSISTENT,
    UNIQUE KEY uq_family_lesson_release (session_id,current_kind),
    FOREIGN KEY (session_id) REFERENCES verified_class_session(session_id),
    FOREIGN KEY (revision_id) REFERENCES attendance_session_revision(revision_id),
    FOREIGN KEY (published_by) REFERENCES usertable(userID),
    FOREIGN KEY (withdrawn_by) REFERENCES usertable(userID),
    CHECK ((release_kind='attendance') = (revision_id IS NOT NULL)),
    CHECK ((withdrawn_at IS NULL) = (withdrawn_by IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE family_lesson_release;
