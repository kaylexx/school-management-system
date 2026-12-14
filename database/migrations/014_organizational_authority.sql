-- Organizational authority and credential recovery. No grants, backfill or account changes.
-- migrate:up
CREATE TABLE authority_organization (
 organization_id INT AUTO_INCREMENT PRIMARY KEY,
 label VARCHAR(120) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE organization_school_scope (
 scope_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id INT NOT NULL,
 school_id INT NOT NULL,
 evidence_ref VARCHAR(96) NOT NULL,
 confirmed_at DATETIME(6) NOT NULL,
 revoked_at DATETIME(6) NULL,
 current_school_id INT GENERATED ALWAYS AS (CASE WHEN revoked_at IS NULL THEN school_id END) PERSISTENT,
 UNIQUE KEY uq_oss_current_school (current_school_id),
 FOREIGN KEY (organization_id) REFERENCES authority_organization(organization_id) ON DELETE RESTRICT,
 FOREIGN KEY (school_id) REFERENCES schooltable(schoolID) ON DELETE RESTRICT,
 CHECK (CHAR_LENGTH(TRIM(evidence_ref)) > 0),
 CHECK (revoked_at IS NULL OR revoked_at >= confirmed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE organization_grant_issuer (
 delegation_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id INT NOT NULL,
 administrator_id INT NOT NULL,
 authority_ref VARCHAR(96) NOT NULL,
 confirmed_at DATETIME(6) NOT NULL,
 expires_at DATETIME(6) NOT NULL,
 revoked_at DATETIME(6) NULL,
 KEY ix_ogi_actor (administrator_id,organization_id),
 FOREIGN KEY (organization_id) REFERENCES authority_organization(organization_id) ON DELETE RESTRICT,
 FOREIGN KEY (administrator_id) REFERENCES usertable(userID) ON DELETE RESTRICT,
 CHECK (CHAR_LENGTH(TRIM(authority_ref)) > 0),
 CHECK (expires_at > confirmed_at),
 CHECK (revoked_at IS NULL OR revoked_at >= confirmed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE school_grant_provenance (
 grant_id BIGINT UNSIGNED PRIMARY KEY,
 scope_id BIGINT UNSIGNED NOT NULL,
 delegation_id BIGINT UNSIGNED NOT NULL,
 revoked_by INT NULL,
 revocation_delegation_id BIGINT UNSIGNED NULL,
 revocation_ref VARCHAR(96) NULL,
 FOREIGN KEY (grant_id) REFERENCES school_administration_grant(grant_id) ON DELETE RESTRICT,
 FOREIGN KEY (scope_id) REFERENCES organization_school_scope(scope_id) ON DELETE RESTRICT,
 FOREIGN KEY (delegation_id) REFERENCES organization_grant_issuer(delegation_id) ON DELETE RESTRICT,
 FOREIGN KEY (revoked_by) REFERENCES usertable(userID) ON DELETE RESTRICT,
 FOREIGN KEY (revocation_delegation_id) REFERENCES organization_grant_issuer(delegation_id) ON DELETE RESTRICT,
 CHECK ((revoked_by IS NULL AND revocation_delegation_id IS NULL AND revocation_ref IS NULL)
 OR (revoked_by IS NOT NULL AND revocation_delegation_id IS NOT NULL AND revocation_ref IS NOT NULL
     AND CHAR_LENGTH(TRIM(revocation_ref))>0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE VIEW active_verified_school_grant AS
 SELECT g.grant_id,g.administrator_id,g.school_id,s.organization_id FROM school_administration_grant g
 JOIN school_grant_provenance p ON p.grant_id=g.grant_id
 JOIN organization_school_scope s ON s.scope_id=p.scope_id AND s.school_id=g.school_id
 JOIN organization_grant_issuer d ON d.delegation_id=p.delegation_id AND d.organization_id=s.organization_id
 JOIN usertable issuer ON issuer.userID=d.administrator_id AND issuer.categoryID=1 AND issuer.email_verified=1
 JOIN usertable recipient ON recipient.userID=g.administrator_id AND recipient.categoryID=1 AND recipient.email_verified=1
 WHERE d.administrator_id<>g.administrator_id AND p.revoked_by IS NULL
 AND g.revoked_at IS NULL AND g.granted_at<=UTC_TIMESTAMP(6)
 AND (g.expires_at IS NULL OR g.expires_at>UTC_TIMESTAMP(6))
 AND s.revoked_at IS NULL AND s.confirmed_at<=UTC_TIMESTAMP(6)
 AND d.revoked_at IS NULL AND d.confirmed_at<=UTC_TIMESTAMP(6) AND d.expires_at>UTC_TIMESTAMP(6);

-- migrate:down
DROP VIEW active_verified_school_grant;
DROP TABLE school_grant_provenance;
DROP TABLE organization_grant_issuer;
DROP TABLE organization_school_scope;
DROP TABLE authority_organization;
