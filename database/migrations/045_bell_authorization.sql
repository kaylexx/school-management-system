-- V2-08 bell periods (Claude): district authorizations for a school's own bell periods (owner decision
-- 2026-12-18, "configurable district-authorized approval workflow"). A district Administrator with a verified
-- grant for the school issues an authorization: a reference, the days it covers and a reason. With
-- config bell.authorization = 'registered' (the default, and always in production) a Principal's school
-- schedule must name an open authorization of that school whose days cover its first day; it is then used
-- by that schedule, and freed again if the planned schedule is cancelled. The institutional authority that
-- issues these is not confirmed yet; the Administrator role is the configurable placeholder.
-- migrate:up
CREATE TABLE bell_authorization (
    authorization_id INT AUTO_INCREMENT PRIMARY KEY,
    organization_id INT NOT NULL,
    school_id INT NOT NULL,
    year_id INT NOT NULL,
    reference VARCHAR(96) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    valid_from DATE NOT NULL,
    valid_until DATE NOT NULL,
    reason VARCHAR(240) NOT NULL,
    granted_by INT NOT NULL,
    granted_at DATETIME(6) NOT NULL,
    used_schedule_id INT NULL,
    revoked_by INT NULL,
    revoked_at DATETIME(6) NULL,
    revoke_reason VARCHAR(240) NULL,
    UNIQUE KEY uq_bell_authorization_reference (school_id, reference),
    KEY ix_bell_authorization_schedule (used_schedule_id),
    CONSTRAINT fk_bell_authorization_school FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
    CONSTRAINT fk_bell_authorization_year FOREIGN KEY (year_id) REFERENCES academic_year(year_id),
    CONSTRAINT fk_bell_authorization_granted FOREIGN KEY (granted_by) REFERENCES usertable(userID),
    CONSTRAINT fk_bell_authorization_schedule FOREIGN KEY (used_schedule_id) REFERENCES bell_schedule(schedule_id),
    CHECK (valid_from <= valid_until),
    CHECK (TRIM(reason) <> '' AND TRIM(reference) <> ''),
    CHECK ((revoked_by IS NULL) = (revoked_at IS NULL) AND (revoked_at IS NULL OR TRIM(COALESCE(revoke_reason,'')) <> ''))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE timetable_audit
 MODIFY action ENUM('assign','end_assignment','add_lesson','change_lesson','remove_lesson','share_room','end_share','sync',
   'bell_schedule','cancel_bell_schedule','move_lesson','bell_authorization','revoke_bell_authorization') NOT NULL;

-- migrate:down
DELETE FROM timetable_audit WHERE action IN ('bell_authorization','revoke_bell_authorization');
ALTER TABLE timetable_audit
 MODIFY action ENUM('assign','end_assignment','add_lesson','change_lesson','remove_lesson','share_room','end_share','sync',
   'bell_schedule','cancel_bell_schedule','move_lesson') NOT NULL;
DROP TABLE bell_authorization;
