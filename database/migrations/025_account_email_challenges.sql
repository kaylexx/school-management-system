-- V2-02: verification challenges for Parent and Student enrollment.
-- Existing legacy and staff verification data is left intact.

-- migrate:up
CREATE TABLE account_email_challenges (
    user_id INT NOT NULL,
    email VARCHAR(254) NOT NULL,
    category_id INT NOT NULL,
    flow_digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    code_digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    attempts_remaining TINYINT UNSIGNED NOT NULL,
    expires_at DATETIME(6) NOT NULL,
    resend_after DATETIME(6) NOT NULL,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_account_email_challenge_flow (flow_digest),
    CONSTRAINT fk_account_email_challenge_user FOREIGN KEY (user_id) REFERENCES usertable(userID) ON DELETE CASCADE
) ENGINE=InnoDB;

-- migrate:down
DROP TABLE account_email_challenges;
