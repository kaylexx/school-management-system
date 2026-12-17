-- Integrate the new district grade catalogue with the school subject catalogue.
-- Retain existing subject records and their legacy grade references.
-- migrate:up
ALTER TABLE academic_subject_catalogue
    MODIFY grade_id INT NULL,
    ADD COLUMN catalogue_grade_id INT NULL,
    ADD CONSTRAINT fk_academic_subject_catalogue_grade FOREIGN KEY (catalogue_grade_id) REFERENCES academic_grade(grade_id),
    ADD CONSTRAINT ck_academic_subject_single_grade CHECK ((grade_id IS NULL) <> (catalogue_grade_id IS NULL));

-- migrate:down
ALTER TABLE academic_subject_catalogue
    DROP CONSTRAINT ck_academic_subject_single_grade,
    DROP FOREIGN KEY fk_academic_subject_catalogue_grade,
    MODIFY grade_id INT NOT NULL,
    DROP COLUMN catalogue_grade_id;