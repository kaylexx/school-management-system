-- Keep the printed institutional identifier as unverified intake.
-- migrate:up
CREATE TABLE pending_student_references (
    parent_id INT NOT NULL,
    student_reference VARCHAR(30) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    relationship VARCHAR(30) NOT NULL,
    PRIMARY KEY (parent_id),
    CONSTRAINT fk_pending_reference_parent FOREIGN KEY (parent_id) REFERENCES usertable(userID) ON DELETE CASCADE
) ENGINE=InnoDB;

-- migrate:down
DROP TABLE pending_student_references;