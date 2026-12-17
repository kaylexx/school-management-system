-- One confirmed room catalogue for administration and timetable planning.
-- migrate:up
CREATE TABLE school_room (
 room_id INT AUTO_INCREMENT PRIMARY KEY,
 school_id INT NOT NULL,
 room_name VARCHAR(80) NOT NULL,
 places INT UNSIGNED NOT NULL,
 confirmation_ref VARCHAR(96) NOT NULL,
 confirmed_by INT NOT NULL,
 confirmed_at DATETIME(6) NOT NULL,
 archived_at DATETIME(6) NULL,
 UNIQUE KEY uq_school_room_name (school_id,room_name),
 UNIQUE KEY uq_school_room_scope (school_id,room_id),
 FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
 FOREIGN KEY (confirmed_by) REFERENCES usertable(userID),
 CHECK (places>0 AND CHAR_LENGTH(TRIM(confirmation_ref))>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE school_room;
