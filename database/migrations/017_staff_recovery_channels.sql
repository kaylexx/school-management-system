-- Independently attested recovery channel for existing staff identities. No automatic enrollment.
-- migrate:up
CREATE TABLE verified_staff_recovery_channel (
 channel_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 staff_role INT NOT NULL,
 verified_email VARCHAR(255) NOT NULL,
 organization_id INT NOT NULL,
 attested_by INT NOT NULL,
 identity_evidence_ref VARCHAR(96) NOT NULL,
 channel_evidence_ref VARCHAR(96) NOT NULL,
 attested_at DATETIME(6) NOT NULL,
 expires_at DATETIME(6) NOT NULL,
 revoked_at DATETIME(6) NULL,
 current_user_id INT GENERATED ALWAYS AS (CASE WHEN revoked_at IS NULL THEN user_id END) PERSISTENT,
 UNIQUE KEY uq_verified_channel_current (current_user_id),
 FOREIGN KEY (user_id) REFERENCES usertable(userID) ON DELETE RESTRICT,
 FOREIGN KEY (attested_by) REFERENCES usertable(userID) ON DELETE RESTRICT,
 FOREIGN KEY (organization_id) REFERENCES authority_organization(organization_id) ON DELETE RESTRICT,
 CHECK (staff_role IN (1,2,3) AND user_id<>attested_by),
 CHECK (CHAR_LENGTH(TRIM(identity_evidence_ref))>0 AND CHAR_LENGTH(TRIM(channel_evidence_ref))>0),
 CHECK (expires_at>attested_at),
 CHECK (revoked_at IS NULL OR revoked_at>=attested_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE verified_staff_recovery_channel;
