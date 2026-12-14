-- Scoped Principal account invitation and activation.
-- migrate:up
CREATE TABLE staff_activation_invitation (
    invitation_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    target_id INT NOT NULL,
    issuer_id INT NOT NULL,
    school_id INT NOT NULL,
    grant_id BIGINT UNSIGNED NOT NULL,
    email VARCHAR(255) NOT NULL,
    token_digest BINARY(32) NOT NULL,
    issued_at DATETIME(6) NOT NULL,
    expires_at DATETIME(6) NOT NULL,
    consumed_at DATETIME(6) NULL,
    superseded_at DATETIME(6) NULL,
    UNIQUE KEY uq_sai_digest (token_digest),
    KEY ix_sai_target (target_id,school_id,issued_at),
    FOREIGN KEY (target_id) REFERENCES usertable(userID) ON DELETE RESTRICT,
    FOREIGN KEY (issuer_id) REFERENCES usertable(userID) ON DELETE RESTRICT,
    FOREIGN KEY (school_id) REFERENCES schooltable(schoolID) ON DELETE RESTRICT,
    FOREIGN KEY (grant_id) REFERENCES school_administration_grant(grant_id) ON DELETE RESTRICT,
    CHECK (target_id <> issuer_id),
    CHECK (expires_at > issued_at),
    CHECK (consumed_at IS NULL OR (consumed_at >= issued_at AND consumed_at < expires_at AND superseded_at IS NULL)),
    CHECK (superseded_at IS NULL OR superseded_at >= issued_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE staff_activation_invitation;
