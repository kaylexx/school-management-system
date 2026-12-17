-- Reviewed enrollment is separate from verified school placement and legacy class IDs.
-- migrate:up
CREATE TABLE verified_class_enrollment (
 enrollment_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 class_id INT NOT NULL,
 placement_period_id BIGINT UNSIGNED NOT NULL,
 begins_on DATE NOT NULL,
 ends_before DATE NULL,
 reviewed_by INT NOT NULL,
 reviewed_at DATETIME(6) NOT NULL,
 evidence_ref VARCHAR(96) NOT NULL,
 revoked_at DATETIME(6) NULL,
 UNIQUE KEY uq_enrollment_start (class_id,placement_period_id,begins_on),
 KEY ix_class_enrollment_date (class_id,begins_on,ends_before,revoked_at),
 FOREIGN KEY (class_id) REFERENCES academic_class(class_id),
 FOREIGN KEY (placement_period_id) REFERENCES student_school_placement(period_id),
 FOREIGN KEY (reviewed_by) REFERENCES usertable(userID),
 CHECK (ends_before IS NULL OR ends_before>begins_on),
 CHECK (revoked_at IS NULL OR revoked_at>=reviewed_at),
 CHECK (CHAR_LENGTH(TRIM(evidence_ref))>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE verified_class_enrollment;
