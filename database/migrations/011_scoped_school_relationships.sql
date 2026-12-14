-- Explicit school grants and independently verified Parent relationships.
-- migrate:up
CREATE TABLE school_administration_grant (
    grant_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    administrator_id INT NOT NULL,
    school_id INT NOT NULL,
    evidence_ref VARCHAR(96) NOT NULL,
    granted_at DATETIME(6) NOT NULL,
    expires_at DATETIME(6) NULL,
    revoked_at DATETIME(6) NULL,
    KEY ix_sag_actor_school (administrator_id, school_id, revoked_at),
    FOREIGN KEY (administrator_id) REFERENCES usertable(userID) ON DELETE RESTRICT,
    FOREIGN KEY (school_id) REFERENCES schooltable(schoolID) ON DELETE RESTRICT,
    CHECK (CHAR_LENGTH(TRIM(evidence_ref)) > 0),
    CHECK (expires_at IS NULL OR expires_at > granted_at),
    CHECK (revoked_at IS NULL OR revoked_at >= granted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE parent_relationship_verification (
    request_id INT PRIMARY KEY,
    reviewer_id INT NOT NULL,
    review_assignment_id BIGINT UNSIGNED NOT NULL,
    placement_id BIGINT UNSIGNED NOT NULL,
    decision ENUM('approved','rejected') NOT NULL,
    evidence_kind ENUM('enrollment_record','guardian_record','approved_school_procedure') NOT NULL,
    evidence_ref VARCHAR(96) NOT NULL,
    decided_at DATETIME(6) NOT NULL,
    revoked_at DATETIME(6) NULL,
    revoked_by INT NULL,
    revocation_assignment_id BIGINT UNSIGNED NULL,
    revocation_placement_id BIGINT UNSIGNED NULL,
    revocation_ref VARCHAR(96) NULL,
    FOREIGN KEY (request_id) REFERENCES parent_link_requests(requestID) ON DELETE RESTRICT,
    FOREIGN KEY (reviewer_id) REFERENCES usertable(userID) ON DELETE RESTRICT,
    FOREIGN KEY (review_assignment_id) REFERENCES principal_school_review_assignment(period_id) ON DELETE RESTRICT,
    FOREIGN KEY (placement_id) REFERENCES student_school_placement(period_id) ON DELETE RESTRICT,
    FOREIGN KEY (revoked_by) REFERENCES usertable(userID) ON DELETE RESTRICT,
    FOREIGN KEY (revocation_assignment_id) REFERENCES principal_school_review_assignment(period_id) ON DELETE RESTRICT,
    FOREIGN KEY (revocation_placement_id) REFERENCES student_school_placement(period_id) ON DELETE RESTRICT,
    CHECK (CHAR_LENGTH(TRIM(evidence_ref)) > 0),
    CHECK ((revoked_at IS NULL AND revoked_by IS NULL AND revocation_ref IS NULL
        AND revocation_assignment_id IS NULL AND revocation_placement_id IS NULL)
        OR (decision = 'approved' AND revoked_at IS NOT NULL AND revoked_at >= decided_at
        AND revoked_by IS NOT NULL AND revocation_assignment_id IS NOT NULL
        AND revocation_placement_id IS NOT NULL AND revocation_ref IS NOT NULL
        AND CHAR_LENGTH(TRIM(revocation_ref)) > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE parent_relationship_verification;
DROP TABLE school_administration_grant;
