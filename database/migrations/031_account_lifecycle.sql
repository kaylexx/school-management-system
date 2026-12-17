-- V2-07: account closure is reversible. Existing accounts keep their current status.
-- migrate:up
ALTER TABLE usertable ADD COLUMN account_disabled TINYINT(1) NOT NULL DEFAULT 0;

CREATE TABLE account_security_event (
    event_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_id INT NOT NULL,
    account_id INT NOT NULL,
    event_kind ENUM('disabled','enabled','password_changed') NOT NULL,
    reason_code VARCHAR(40) NULL,
    occurred_at DATETIME(6) NOT NULL,
    FOREIGN KEY (actor_id) REFERENCES usertable(userID),
    FOREIGN KEY (account_id) REFERENCES usertable(userID),
    KEY ix_account_security_history (account_id,event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE account_security_event;
ALTER TABLE usertable DROP COLUMN account_disabled;