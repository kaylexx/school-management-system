-- Eligibility to request shared use. A dated timetable exception is still required.
-- migrate:up
ALTER TABLE school_room ADD COLUMN shared_use_allowed TINYINT(1) NOT NULL DEFAULT 0
    CHECK (shared_use_allowed IN (0,1));

-- migrate:down
ALTER TABLE school_room DROP COLUMN shared_use_allowed;
