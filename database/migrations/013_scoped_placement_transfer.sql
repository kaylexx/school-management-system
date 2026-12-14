-- Two-school placement transfer. Each school independently attests within its current scope.
-- migrate:up
CREATE TABLE student_placement_transfer (
    transfer_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    source_placement_id BIGINT UNSIGNED NOT NULL,
    sending_assignment_id BIGINT UNSIGNED NOT NULL,
    destination_school_id INT NOT NULL,
    sending_reference VARCHAR(96) NOT NULL,
    initiated_at DATETIME(6) NOT NULL,
    expires_at DATETIME(6) NOT NULL,
    receiving_assignment_id BIGINT UNSIGNED NULL,
    destination_placement_id BIGINT UNSIGNED NULL,
    receiving_reference VARCHAR(96) NULL,
    completed_at DATETIME(6) NULL,
    UNIQUE KEY uq_transfer_destination_period (destination_placement_id),
    KEY ix_transfer_student (student_id,initiated_at),
    FOREIGN KEY (student_id) REFERENCES student(studentID) ON DELETE RESTRICT,
    FOREIGN KEY (source_placement_id) REFERENCES student_school_placement(period_id) ON DELETE RESTRICT,
    FOREIGN KEY (sending_assignment_id) REFERENCES principal_school_review_assignment(period_id) ON DELETE RESTRICT,
    FOREIGN KEY (destination_school_id) REFERENCES schooltable(schoolID) ON DELETE RESTRICT,
    FOREIGN KEY (receiving_assignment_id) REFERENCES principal_school_review_assignment(period_id) ON DELETE RESTRICT,
    FOREIGN KEY (destination_placement_id) REFERENCES student_school_placement(period_id) ON DELETE RESTRICT,
    CHECK (expires_at > initiated_at),
    CHECK (CHAR_LENGTH(TRIM(sending_reference)) > 0),
    CHECK ((completed_at IS NULL AND receiving_assignment_id IS NULL AND destination_placement_id IS NULL AND receiving_reference IS NULL)
        OR (completed_at IS NOT NULL AND completed_at>=initiated_at AND completed_at<expires_at
        AND receiving_assignment_id IS NOT NULL AND receiving_assignment_id<>sending_assignment_id
        AND destination_placement_id IS NOT NULL AND destination_placement_id<>source_placement_id
        AND receiving_reference IS NOT NULL AND CHAR_LENGTH(TRIM(receiving_reference))>0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE student_placement_transfer;
