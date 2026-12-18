-- Verified staffing authority is separate from invitations, lessons and legacy school values.
-- migrate:up
CREATE TABLE verified_staff_school (
 membership_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 teacher_id INT NOT NULL,
 scope_id BIGINT UNSIGNED NOT NULL,
 confirmed_by INT NOT NULL,
 confirmed_at DATETIME(6) NOT NULL,
 starts_on DATE NOT NULL,
 ends_before DATE NULL,
 evidence_ref VARCHAR(96) NOT NULL,
 revoked_at DATETIME(6) NULL,
 UNIQUE KEY uq_staff_school_start (teacher_id,scope_id,starts_on),
 KEY ix_staff_school_day (teacher_id,starts_on,ends_before,revoked_at),
 FOREIGN KEY (teacher_id) REFERENCES usertable(userID),
 FOREIGN KEY (scope_id) REFERENCES organization_school_scope(scope_id),
 FOREIGN KEY (confirmed_by) REFERENCES usertable(userID),
 CHECK (teacher_id<>confirmed_by AND CHAR_LENGTH(TRIM(evidence_ref))>0),
 CHECK (ends_before IS NULL OR ends_before>starts_on),
 CHECK (revoked_at IS NULL OR revoked_at>=confirmed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE verified_staff_school;
