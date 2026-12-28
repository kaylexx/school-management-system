-- A-03. The public and family readers continue to use confirmed appointments and contacts only.
-- migrate:up
CREATE TABLE academic_school_office (
    school_id INT PRIMARY KEY,
    fax VARCHAR(30) NULL,
    phone VARCHAR(30) NULL,
    email VARCHAR(254) NULL,
    office_hours VARCHAR(120) NULL,
    confirmed_on DATE NULL,
    proposed_principal INT NULL,
    changed_by INT NOT NULL,
    changed_at DATETIME(6) NOT NULL,
    FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
    FOREIGN KEY (proposed_principal) REFERENCES usertable(userID),
    FOREIGN KEY (changed_by) REFERENCES usertable(userID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE academic_school_office;
