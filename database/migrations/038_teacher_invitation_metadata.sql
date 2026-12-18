-- Submitted request metadata is not a verified employment or teaching credential.
-- migrate:up
ALTER TABLE teacher_invitation_request
    ADD COLUMN requested_subject_id INT NULL,
    ADD COLUMN employee_reference VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NULL,
    ADD CONSTRAINT fk_teacher_request_subject FOREIGN KEY (requested_subject_id) REFERENCES academic_subject_catalogue(subject_id);

-- migrate:down
ALTER TABLE teacher_invitation_request DROP FOREIGN KEY fk_teacher_request_subject,
    DROP COLUMN requested_subject_id, DROP COLUMN employee_reference;
