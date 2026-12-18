-- V2-05 (DR-18): attendance correction requests and decisions. A correction never overwrites a mark:
-- the applied change is a new 'correction' revision whose reason_ref is 'correction:<correction_id>'.
-- Numbered 040 so it cannot collide with Codex's V2-06 migrations (029 to 039).
-- migrate:up
CREATE TABLE attendance_correction (
 correction_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 session_id BIGINT UNSIGNED NOT NULL,
 student_id INT NOT NULL,
 base_revision_no INT UNSIGNED NOT NULL,
 previous_mark ENUM('present','absent','late') NULL,
 requested_mark ENUM('present','absent','late') NOT NULL,
 reason VARCHAR(500) NOT NULL,
 requested_by INT NOT NULL,
 requested_at DATETIME(6) NOT NULL,
 status ENUM('waiting','applied','declined','withdrawn') NOT NULL,
 decided_by INT NULL,
 decided_at DATETIME(6) NULL,
 decision_note VARCHAR(500) NULL,
 applied_revision_id BIGINT UNSIGNED NULL,
 open_key VARCHAR(48) GENERATED ALWAYS AS (IF(status='waiting', CONCAT(session_id,':',student_id), NULL)) STORED,
 UNIQUE KEY uq_attendance_correction_open (open_key),
 KEY ix_attendance_correction_session (session_id,status),
 KEY ix_attendance_correction_waiting (status,requested_at),
 FOREIGN KEY (session_id,student_id) REFERENCES verified_class_roster(session_id,student_id),
 FOREIGN KEY (requested_by) REFERENCES usertable(userID),
 FOREIGN KEY (decided_by) REFERENCES usertable(userID),
 FOREIGN KEY (session_id,applied_revision_id) REFERENCES attendance_session_revision(session_id,revision_id),
 CHECK (TRIM(reason)<>'' AND (previous_mark IS NULL OR previous_mark<>requested_mark)
   AND (status='waiting') = (decided_at IS NULL)
   AND (status='waiting') = (decided_by IS NULL)
   AND (status='applied') = (applied_revision_id IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE attendance_correction;
