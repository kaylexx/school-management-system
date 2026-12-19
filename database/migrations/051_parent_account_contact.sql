-- Private contact details supplied by a Parent on their own account.
-- migrate:up
CREATE TABLE parent_account_contact (
 parent_id INT PRIMARY KEY,
 street VARCHAR(120) NOT NULL,
 city VARCHAR(80) NOT NULL,
 postal VARCHAR(16) NOT NULL,
 emergency_name VARCHAR(100) NOT NULL,
 emergency_phone VARCHAR(25) NOT NULL,
 emergency_relationship VARCHAR(50) NOT NULL,
 changed_at DATETIME(6) NOT NULL,
 FOREIGN KEY (parent_id) REFERENCES usertable(userID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE parent_account_contact;
