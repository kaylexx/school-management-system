-- Independent Principal designation, separate from subject teaching assignments.
-- migrate:up
CREATE TABLE class_teacher_designation (
 designation_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 class_id INT NOT NULL,
 teacher_id INT NOT NULL,
 principal_id INT NOT NULL,
 assigned_at DATETIME(6) NOT NULL,
 evidence_ref VARCHAR(96) NOT NULL,
 ended_at DATETIME(6) NULL,
 ended_by INT NULL,
 end_ref VARCHAR(96) NULL,
 current_class_id INT AS (IF(ended_at IS NULL,class_id,NULL)) PERSISTENT,
 UNIQUE KEY uq_class_teacher_current (current_class_id),
 FOREIGN KEY (class_id) REFERENCES academic_class(class_id),
 FOREIGN KEY (teacher_id) REFERENCES usertable(userID),
 FOREIGN KEY (principal_id) REFERENCES usertable(userID),
 FOREIGN KEY (ended_by) REFERENCES usertable(userID),
 CHECK ((ended_at IS NULL AND ended_by IS NULL AND end_ref IS NULL) OR
        (ended_at>=assigned_at AND ended_by IS NOT NULL AND end_ref IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE class_teacher_designation;
