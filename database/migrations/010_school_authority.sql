-- School authority history. Additive only; no backfill, grants or application entry points.
-- migrate:up
CREATE TABLE principal_school_review_assignment (
    period_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    principal_id INT NOT NULL,
    school_id INT NOT NULL,
    effective_from DATETIME(6) NOT NULL,
    confirmed_at DATETIME(6) NOT NULL,
    confirmed_by INT NOT NULL,
    confirmation_scope_ref VARCHAR(96) NOT NULL,
    evidence_kind ENUM('organizational_assignment','enrollment_record','authorized_reconciliation') NOT NULL,
    evidence_ref VARCHAR(96) NOT NULL,
    confirmation_reason ENUM('initial','reconciliation','reassignment','transfer') NOT NULL,
    expires_at DATETIME(6) NULL,
    effective_to DATETIME(6) NULL,
    closed_by INT NULL,
    closure_scope_ref VARCHAR(96) NULL,
    closure_ref VARCHAR(96) NULL,
    closure_reason ENUM('superseded','revoked','expired') NULL,
    current_subject_id INT GENERATED ALWAYS AS
        (CASE WHEN effective_to IS NULL THEN principal_id ELSE NULL END) PERSISTENT,
    PRIMARY KEY (period_id),
    UNIQUE KEY uq_psra_current (current_subject_id),
    KEY ix_psra_subject_history (principal_id, effective_from, period_id),
    KEY ix_psra_school_current (school_id, effective_to, principal_id),
    CONSTRAINT fk_psra_subject FOREIGN KEY (principal_id) REFERENCES usertable (userID) ON DELETE RESTRICT,
    CONSTRAINT fk_psra_school FOREIGN KEY (school_id) REFERENCES schooltable (schoolID) ON DELETE RESTRICT,
    CONSTRAINT fk_psra_confirm FOREIGN KEY (confirmed_by) REFERENCES usertable (userID) ON DELETE RESTRICT,
    CONSTRAINT fk_psra_close FOREIGN KEY (closed_by) REFERENCES usertable (userID) ON DELETE RESTRICT,
    CONSTRAINT ck_psra_confirmation CHECK (
        effective_from = confirmed_at AND (expires_at IS NULL OR expires_at > effective_from)
        AND CHAR_LENGTH(TRIM(confirmation_scope_ref)) > 0
        AND CHAR_LENGTH(TRIM(evidence_ref)) > 0 AND confirmed_by <> principal_id AND evidence_kind <> 'enrollment_record'
        AND confirmation_reason <> 'transfer'
    ),
    CONSTRAINT ck_psra_closure CHECK (
        (effective_to IS NULL AND closed_by IS NULL AND closure_scope_ref IS NULL
            AND closure_ref IS NULL AND closure_reason IS NULL)
        OR (effective_to IS NOT NULL AND effective_to > effective_from
            AND closed_by IS NOT NULL AND closure_scope_ref IS NOT NULL
            AND CHAR_LENGTH(TRIM(closure_scope_ref)) > 0 AND closure_ref IS NOT NULL
            AND CHAR_LENGTH(TRIM(closure_ref)) > 0 AND closure_reason IS NOT NULL
            AND (closure_reason <> 'expired' OR (expires_at IS NOT NULL AND effective_to >= expires_at)) AND closed_by <> principal_id)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE student_school_placement (
    period_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id INT NOT NULL,
    school_id INT NOT NULL,
    effective_from DATETIME(6) NOT NULL,
    confirmed_at DATETIME(6) NOT NULL,
    confirmed_by INT NOT NULL,
    confirmation_scope_ref VARCHAR(96) NOT NULL,
    evidence_kind ENUM('organizational_assignment','enrollment_record','authorized_reconciliation') NOT NULL,
    evidence_ref VARCHAR(96) NOT NULL,
    confirmation_reason ENUM('initial','reconciliation','reassignment','transfer') NOT NULL,
    expires_at DATETIME(6) NULL,
    effective_to DATETIME(6) NULL,
    closed_by INT NULL,
    closure_scope_ref VARCHAR(96) NULL,
    closure_ref VARCHAR(96) NULL,
    closure_reason ENUM('transferred','superseded','revoked','expired') NULL,
    current_subject_id INT GENERATED ALWAYS AS
        (CASE WHEN effective_to IS NULL THEN student_id ELSE NULL END) PERSISTENT,
    PRIMARY KEY (period_id),
    UNIQUE KEY uq_ssp_current (current_subject_id),
    KEY ix_ssp_subject_history (student_id, effective_from, period_id),
    KEY ix_ssp_school_current (school_id, effective_to, student_id),
    CONSTRAINT fk_ssp_subject FOREIGN KEY (student_id) REFERENCES student (studentID) ON DELETE RESTRICT,
    CONSTRAINT fk_ssp_school FOREIGN KEY (school_id) REFERENCES schooltable (schoolID) ON DELETE RESTRICT,
    CONSTRAINT fk_ssp_confirm FOREIGN KEY (confirmed_by) REFERENCES usertable (userID) ON DELETE RESTRICT,
    CONSTRAINT fk_ssp_close FOREIGN KEY (closed_by) REFERENCES usertable (userID) ON DELETE RESTRICT,
    CONSTRAINT ck_ssp_confirmation CHECK (
        effective_from = confirmed_at AND (expires_at IS NULL OR expires_at > effective_from)
        AND CHAR_LENGTH(TRIM(confirmation_scope_ref)) > 0
        AND CHAR_LENGTH(TRIM(evidence_ref)) > 0 AND evidence_kind <> 'organizational_assignment'
        AND confirmation_reason <> 'reassignment'
    ),
    CONSTRAINT ck_ssp_closure CHECK (
        (effective_to IS NULL AND closed_by IS NULL AND closure_scope_ref IS NULL
            AND closure_ref IS NULL AND closure_reason IS NULL)
        OR (effective_to IS NOT NULL AND effective_to > effective_from
            AND closed_by IS NOT NULL AND closure_scope_ref IS NOT NULL
            AND CHAR_LENGTH(TRIM(closure_scope_ref)) > 0 AND closure_ref IS NOT NULL
            AND CHAR_LENGTH(TRIM(closure_ref)) > 0 AND closure_reason IS NOT NULL
            AND (closure_reason <> 'expired' OR (expires_at IS NOT NULL AND effective_to >= expires_at)))
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE school_authority_reconciliation (
    case_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    subject_id INT NOT NULL,
    authority_kind ENUM('principal_review','student_placement') NOT NULL,
    issue_kind ENUM('unconfirmed_legacy','conflicting') NOT NULL,
    opened_at DATETIME(6) NOT NULL,
    opened_by INT NOT NULL,
    opening_scope_ref VARCHAR(96) NOT NULL,
    evidence_ref VARCHAR(96) NOT NULL,
    closed_at DATETIME(6) NULL,
    closed_by INT NULL,
    closure_scope_ref VARCHAR(96) NULL,
    resolution ENUM('confirmed','cleared','revoked','reclassified') NULL,
    resolution_ref VARCHAR(96) NULL,
    open_subject_id INT GENERATED ALWAYS AS
        (CASE WHEN closed_at IS NULL THEN subject_id ELSE NULL END) PERSISTENT,
    PRIMARY KEY (case_id),
    UNIQUE KEY uq_sar_open (authority_kind, open_subject_id),
    KEY ix_sar_subject_history (subject_id, authority_kind, opened_at, case_id),
    CONSTRAINT fk_sar_subject FOREIGN KEY (subject_id) REFERENCES usertable (userID) ON DELETE RESTRICT,
    CONSTRAINT fk_sar_opener FOREIGN KEY (opened_by) REFERENCES usertable (userID) ON DELETE RESTRICT,
    CONSTRAINT fk_sar_closer FOREIGN KEY (closed_by) REFERENCES usertable (userID) ON DELETE RESTRICT,
    CONSTRAINT ck_sar_evidence CHECK (
        CHAR_LENGTH(TRIM(evidence_ref)) > 0 AND CHAR_LENGTH(TRIM(opening_scope_ref)) > 0
    ),
    CONSTRAINT ck_sar_close CHECK (
        (closed_at IS NULL AND closed_by IS NULL AND closure_scope_ref IS NULL
            AND resolution IS NULL AND resolution_ref IS NULL)
        OR (closed_at IS NOT NULL AND closed_at >= opened_at AND closed_by IS NOT NULL
            AND closure_scope_ref IS NOT NULL AND CHAR_LENGTH(TRIM(closure_scope_ref)) > 0
            AND resolution IS NOT NULL AND resolution_ref IS NOT NULL AND CHAR_LENGTH(TRIM(resolution_ref)) > 0)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- migrate:down
-- Only after the workflow is disabled and approved preservation/empty-table checks are complete.
DROP TABLE school_authority_reconciliation;
DROP TABLE student_school_placement;
DROP TABLE principal_school_review_assignment;
