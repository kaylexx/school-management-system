-- Explicit session membership in an independently reviewed reporting period.
-- migrate:up
CREATE TABLE verified_attendance_period_session (
 period_id BIGINT UNSIGNED NOT NULL,
 session_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY (period_id,session_id),
 FOREIGN KEY (period_id) REFERENCES verified_attendance_period(period_id),
 FOREIGN KEY (session_id) REFERENCES verified_class_session(session_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE verified_attendance_period_session;
