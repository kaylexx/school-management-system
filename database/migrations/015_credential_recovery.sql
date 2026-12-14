-- Credential recovery, shared-session invalidation and bounded recovery attempts.
-- migrate:up
ALTER TABLE usertable ADD COLUMN auth_epoch INT UNSIGNED NOT NULL DEFAULT 0;
CREATE TABLE credential_recovery (
 recovery_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 email VARCHAR(255) NOT NULL,
 auth_epoch INT UNSIGNED NOT NULL,
 token_digest BINARY(32) NOT NULL UNIQUE,
 issued_at DATETIME(6) NOT NULL,
 expires_at DATETIME(6) NOT NULL,
 consumed_at DATETIME(6) NULL,
 superseded_at DATETIME(6) NULL,
 KEY ix_recovery_target (user_id,issued_at),
 FOREIGN KEY (user_id) REFERENCES usertable(userID) ON DELETE RESTRICT,
 CHECK (expires_at>issued_at),
 CHECK (consumed_at IS NULL OR (consumed_at>=issued_at AND consumed_at<expires_at AND superseded_at IS NULL)),
 CHECK (superseded_at IS NULL OR superseded_at>=issued_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE recovery_rate_bucket (
 bucket_key BINARY(32) PRIMARY KEY,
 window_start BIGINT UNSIGNED NOT NULL,
 attempts INT UNSIGNED NOT NULL,
 KEY ix_rrb_window (window_start)
) ENGINE=InnoDB;

-- migrate:down
DROP TABLE recovery_rate_bucket;
DROP TABLE credential_recovery;
ALTER TABLE usertable DROP COLUMN auth_epoch;
