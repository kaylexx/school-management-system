-- V2-12 Documents (DR-24, DR-25, D-044): one document service for every role.
-- A document belongs to one school (school_id) or to the district (school_id NULL). Every change to a
-- version that was sent or released makes a new version; sealed versions are never updated. The
-- released version alone is visible to families and students. Files live outside the public folders
-- under random names (storage_key); this schema holds only their metadata. No existing table changes.
-- migrate:up
CREATE TABLE document_rule (
 organization_id INT NOT NULL PRIMARY KEY,
 rule_value JSON NOT NULL,
 changed_by INT NOT NULL,
 changed_at DATETIME(6) NOT NULL,
 FOREIGN KEY (organization_id) REFERENCES authority_organization(organization_id),
 FOREIGN KEY (changed_by) REFERENCES usertable(userID),
 CHECK (JSON_VALID(rule_value))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE document_rule_change (
 change_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id INT NOT NULL,
 old_value JSON NULL,
 new_value JSON NOT NULL,
 changed_by INT NOT NULL,
 changed_at DATETIME(6) NOT NULL,
 KEY ix_document_rule_change (organization_id, change_id),
 FOREIGN KEY (organization_id) REFERENCES authority_organization(organization_id),
 FOREIGN KEY (changed_by) REFERENCES usertable(userID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE document (
 document_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id INT NOT NULL,
 school_id INT NULL,
 class_id INT NULL,
 prepared_by INT NOT NULL,
 prepared_role TINYINT UNSIGNED NOT NULL,
 state ENUM('draft','review','released','withdrawn') NOT NULL DEFAULT 'draft',
 current_version_id BIGINT UNSIGNED NULL,
 released_version_id BIGINT UNSIGNED NULL,
 sent_by INT NULL,
 sent_at DATETIME(6) NULL,
 returned_by INT NULL,
 returned_at DATETIME(6) NULL,
 return_reason VARCHAR(400) NULL,
 released_by INT NULL,
 released_at DATETIME(6) NULL,
 withdrawn_by INT NULL,
 withdrawn_at DATETIME(6) NULL,
 withdraw_reason VARCHAR(400) NULL,
 revision INT UNSIGNED NOT NULL DEFAULT 0,
 created_at DATETIME(6) NOT NULL,
 changed_at DATETIME(6) NOT NULL,
 KEY ix_document_school (school_id, state, changed_at),
 KEY ix_document_org (organization_id, school_id, state),
 KEY ix_document_preparer (prepared_by, class_id),
 FOREIGN KEY (organization_id) REFERENCES authority_organization(organization_id),
 FOREIGN KEY (school_id) REFERENCES schooltable(schoolID),
 FOREIGN KEY (class_id) REFERENCES academic_class(class_id),
 FOREIGN KEY (prepared_by) REFERENCES usertable(userID),
 FOREIGN KEY (sent_by) REFERENCES usertable(userID),
 FOREIGN KEY (returned_by) REFERENCES usertable(userID),
 FOREIGN KEY (released_by) REFERENCES usertable(userID),
 FOREIGN KEY (withdrawn_by) REFERENCES usertable(userID),
 CHECK (prepared_role IN (1,2,3)),
 CHECK ((school_id IS NULL) = (prepared_role = 1)),
 CHECK (class_id IS NULL OR school_id IS NOT NULL),
 CHECK ((state = 'released') = (released_version_id IS NOT NULL)),
 CHECK (state <> 'withdrawn' OR (withdrawn_at IS NOT NULL AND withdraw_reason IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE document_version (
 version_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 document_id BIGINT UNSIGNED NOT NULL,
 version_no INT UNSIGNED NOT NULL,
 title VARCHAR(120) NOT NULL,
 doc_type VARCHAR(40) NOT NULL,
 summary VARCHAR(500) NULL,
 audience ENUM('students','families','classes','grades','school','district') NULL,
 visibility ENUM('both','parents','students') NULL,
 all_schools TINYINT(1) NULL,
 all_grades TINYINT(1) NULL,
 file_name VARCHAR(160) NOT NULL,
 file_mime VARCHAR(100) NOT NULL,
 file_bytes INT UNSIGNED NOT NULL,
 file_sha256 CHAR(64) CHARACTER SET ascii NOT NULL,
 storage_key CHAR(64) CHARACTER SET ascii NOT NULL,
 created_by INT NOT NULL,
 created_at DATETIME(6) NOT NULL,
 sealed_at DATETIME(6) NULL,
 UNIQUE KEY uq_document_version (document_id, version_no),
 KEY ix_document_version_storage (storage_key),
 FOREIGN KEY (document_id) REFERENCES document(document_id),
 FOREIGN KEY (created_by) REFERENCES usertable(userID),
 CHECK (CHAR_LENGTH(TRIM(title)) BETWEEN 3 AND 120),
 CHECK (file_bytes > 0),
 CHECK (audience <> 'families' OR visibility = 'parents'),
 CHECK ((audience = 'district') = (all_schools IS NOT NULL AND all_grades IS NOT NULL)),
 CHECK (storage_key REGEXP '^[a-f0-9]{64}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE document
 ADD CONSTRAINT fk_document_current FOREIGN KEY (current_version_id) REFERENCES document_version(version_id),
 ADD CONSTRAINT fk_document_released FOREIGN KEY (released_version_id) REFERENCES document_version(version_id);

CREATE TABLE document_target (
 version_id BIGINT UNSIGNED NOT NULL,
 kind ENUM('student','class','grade','school') NOT NULL,
 target_id INT NOT NULL,
 PRIMARY KEY (version_id, kind, target_id),
 KEY ix_document_target (kind, target_id),
 FOREIGN KEY (version_id) REFERENCES document_version(version_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE document_event (
 event_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 document_id BIGINT UNSIGNED NOT NULL,
 version_id BIGINT UNSIGNED NULL,
 actor_id INT NOT NULL,
 action ENUM('created','changed','new_version','sent','taken_back','returned','released','withdrawn','file_replaced') NOT NULL,
 reason VARCHAR(400) NULL,
 occurred_at DATETIME(6) NOT NULL,
 KEY ix_document_event (document_id, event_id),
 FOREIGN KEY (document_id) REFERENCES document(document_id),
 FOREIGN KEY (version_id) REFERENCES document_version(version_id),
 FOREIGN KEY (actor_id) REFERENCES usertable(userID),
 CHECK (action NOT IN ('returned','withdrawn') OR CHAR_LENGTH(TRIM(reason)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE document_access (
 access_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 document_id BIGINT UNSIGNED NOT NULL,
 version_id BIGINT UNSIGNED NOT NULL,
 user_id INT NOT NULL,
 role TINYINT UNSIGNED NOT NULL,
 action ENUM('detail','file') NOT NULL,
 accessed_at DATETIME(6) NOT NULL,
 KEY ix_document_access (document_id, access_id),
 KEY ix_document_access_user (user_id, access_id),
 FOREIGN KEY (document_id) REFERENCES document(document_id),
 FOREIGN KEY (version_id) REFERENCES document_version(version_id),
 FOREIGN KEY (user_id) REFERENCES usertable(userID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- migrate:down
DROP TABLE document_access;
DROP TABLE document_event;
DROP TABLE document_target;
ALTER TABLE document DROP FOREIGN KEY fk_document_current, DROP FOREIGN KEY fk_document_released;
DROP TABLE document_version;
DROP TABLE document;
DROP TABLE document_rule_change;
DROP TABLE document_rule;
