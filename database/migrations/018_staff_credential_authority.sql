-- Owner-attested, account-specific credential authority. No inferred authority or backfill.
-- migrate:up
CREATE TABLE staff_credential_authority (
 authority_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id INT NOT NULL,
 officer_id INT NOT NULL,
 witness_id INT NOT NULL,
 staff_role INT NOT NULL,
 purpose ENUM('activate','assisted_recovery') NOT NULL,
 email VARCHAR(255) NOT NULL,
 first_name VARCHAR(50) NOT NULL,
 last_name VARCHAR(50) NOT NULL,
 target_id INT NULL,
 identity_ref VARCHAR(96) NOT NULL,
 assignment_ref VARCHAR(96) NOT NULL,
 channel_ref VARCHAR(96) NOT NULL,
 confirmed_at DATETIME(6) NOT NULL,
 expires_at DATETIME(6) NOT NULL,
 revoked_at DATETIME(6) NULL,
 digest BINARY(32) UNIQUE,
 issued_at DATETIME(6) NULL,
 token_expires_at DATETIME(6) NULL,
 issued_epoch INT UNSIGNED NULL,
 superseded_at DATETIME(6) NULL,
 consumed_at DATETIME(6) NULL,
 FOREIGN KEY (organization_id) REFERENCES authority_organization(organization_id),
 FOREIGN KEY (officer_id) REFERENCES usertable(userID),
 FOREIGN KEY (witness_id) REFERENCES usertable(userID),
 FOREIGN KEY (target_id) REFERENCES usertable(userID),
 CHECK (officer_id<>witness_id AND (target_id IS NULL OR target_id NOT IN (officer_id,witness_id))),
 CHECK (staff_role IN (1,2,3)),
 CHECK (purpose='activate' OR target_id IS NOT NULL),
 CHECK (CHAR_LENGTH(TRIM(identity_ref))>0 AND CHAR_LENGTH(TRIM(assignment_ref))>0 AND CHAR_LENGTH(TRIM(channel_ref))>0),
 CHECK (expires_at>confirmed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE staff_credential_authority;
