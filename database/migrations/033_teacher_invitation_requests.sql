-- Principal requests are separate from two-officer credential approval.
-- migrate:up
CREATE TABLE teacher_invitation_request (
 request_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 school_id INT NOT NULL,
 principal_id INT NOT NULL,
 first_name VARCHAR(50) NOT NULL,
 last_name VARCHAR(50) NOT NULL,
 email VARCHAR(254) NOT NULL,
 requested_at DATETIME(6) NOT NULL,
 state ENUM('pending','issued','declined') NOT NULL DEFAULT 'pending',
 decided_by INT NULL,
 decided_at DATETIME(6) NULL,
 authority_id BIGINT UNSIGNED NULL UNIQUE,
 pending_email VARCHAR(254) GENERATED ALWAYS AS (CASE WHEN state='pending' THEN email ELSE NULL END) PERSISTENT,
 UNIQUE KEY uq_teacher_invitation_pending (school_id,pending_email),
 FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
 FOREIGN KEY (principal_id) REFERENCES usertable(userID),
 FOREIGN KEY (decided_by) REFERENCES usertable(userID),
 FOREIGN KEY (authority_id) REFERENCES staff_credential_authority(authority_id),
 CHECK ((state='pending' AND decided_by IS NULL AND decided_at IS NULL AND authority_id IS NULL)
   OR (state='declined' AND decided_by IS NOT NULL AND decided_at IS NOT NULL AND authority_id IS NULL)
   OR (state='issued' AND decided_by IS NOT NULL AND decided_at IS NOT NULL AND authority_id IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE teacher_invitation_request;
