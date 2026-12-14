# B1-12 school authority and legacy containment

**2026-12-12 | Codex | Prerequisite review**

The legacy access paths are contained in isolated development. New approval and rejection actions remain gated. No schema or configuration values changed, and no school placements or reviewer assignments were inferred or written. The migration below is a proposal only.

## Existing assignment relationships

```mermaid
flowchart LR
    A["Admin account provisioning"] --> U["usertable.schoolID"]
    B["Admin school creation"] --> S["schooltable.principal"]
    S -. "Unconstrained account reference" .-> P["Principal account"]
    P --> U
    R["Public and Principal Student creation"] --> D["Migration 002 default is school 1"]
    D --> U
    T["Student profile"] -->|"studentID references userID"| U
    T --> G["Class, grade and year do not establish school"]
```

- The export stores a school-to-Principal integer and an account-to-school integer. Admin school creation and account provisioning write different fields. Migration 009 validates account-to-school existence, without constraining the Principal reference or synchronizing the two writers. Reassignment, default handling and separate writes can produce discrepancies. The original reason for both fields was not documented.
- The Student record is tied to its account. No authoritative school placement is recorded by the public form, Principal Student creation, class selection or legacy enrollment/schedule flows. The automatic value comes from migration 002's documented single-school assumption. A foreign-key match or school 1 value cannot convey authority.
- Aggregate audit of the synthetic database found 2 Principal accounts, zero orphan/wrong-role school-side references, zero missing school-side references, zero Principals named by multiple schools and zero disagreement between the two legacy fields. Of 67 Student accounts, 66 have Student profiles, 61 have the legacy school 1 value, all reference an existing school, and two legacy school values appear. The seed explicitly sets memberships, but the live columns contain no per-record provenance. These counts cannot distinguish a value set explicitly from the same value inherited by default. No original records were inspected.

Source: [export schema](../../database/migrations/001_base_schema_from_export.sql), [migration 002](../../database/migrations/002_reconcile_usertable.sql), [migration 009](../../database/migrations/009_integrity_constraints.sql), [school writer](../../portal/admin/schooldata.php), [account writer](../../portal/admin/userdata.php), [public signup](../../portal/register_handler.php), [Principal Student writer](../../portal/principal/students.php), [synthetic seed](../../database/seeds/seed_dev.php).

## Proposed source of truth and reconciliation

Use one explicit current assignment per Principal and one explicit current placement per Student for this checkpoint. The Principal ID and target Student ID are server-side identities. Require current correct roles and a matching school in both reviewed records, under the same transaction when eventually reading or deciding a relationship. Multiple Principals may have distinct explicit assignments to the same school. A missing assignment, missing placement, conflicting source evidence, wrong role or different schools yields no authority. Conflicting evidence stays out of the approved tables until resolved. A single row per subject prevents duplicate current entries. Administrator approval remains unavailable without district grants.

**Proposed migration 010, up SQL.** This is for approval only. Do not place in the runnable migration directory or apply yet.

```sql
CREATE TABLE principal_school_review_assignment (
    principalID INT NOT NULL,
    schoolID INT NOT NULL,
    confirmed_by INT NOT NULL,
    confirmed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (principalID),
    KEY idx_principal_review_school (schoolID),
    CONSTRAINT fk_review_assignment_principal
        FOREIGN KEY (principalID) REFERENCES usertable(userID) ON DELETE RESTRICT,
    CONSTRAINT fk_review_assignment_school
        FOREIGN KEY (schoolID) REFERENCES schooltable(schoolID) ON DELETE RESTRICT,
    CONSTRAINT fk_review_assignment_confirmer
        FOREIGN KEY (confirmed_by) REFERENCES usertable(userID) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE student_school_placement (
    studentID INT NOT NULL,
    schoolID INT NOT NULL,
    confirmed_by INT NOT NULL,
    confirmed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (studentID),
    KEY idx_student_placement_school (schoolID),
    CONSTRAINT fk_school_placement_student
        FOREIGN KEY (studentID) REFERENCES student(studentID) ON DELETE RESTRICT,
    CONSTRAINT fk_school_placement_school
        FOREIGN KEY (schoolID) REFERENCES schooltable(schoolID) ON DELETE RESTRICT,
    CONSTRAINT fk_school_placement_confirmer
        FOREIGN KEY (confirmed_by) REFERENCES usertable(userID) ON DELETE RESTRICT
) ENGINE=InnoDB;
```

The down SQL would be `DROP TABLE student_school_placement;` followed by `DROP TABLE principal_school_review_assignment;`. Do not run down against populated tables without approved preservation of assignments and history. MariaDB DDL is not transactional. Review row counts and table creation individually. No backfill SQL is proposed.

After schema approval, reconcile using independently established school assignments and enrollment records. Produce metadata-only exception counts, confirm subject roles and enrollment, and route missing or conflicting candidates to an authorized reconciler. Write only verified rows through an approved provisioner and log assignment changes. Provisioner identity, evidence source, transfer timing, and history/retention policy require approval. The role and evidence checks belong in the scoped write path, since the proposed foreign keys only validate existence. Do not activate authorization from legacy fields, even when they agree. Validate the new tables first with deliberate synthetic fixtures for two schools, missing and conflicting evidence, transfers and cross-school denials.

## Legacy containment and restoration

| Entry point | Containment | Restoration prerequisite |
| --- | --- | --- |
| Parent profile | Shared Parent guard. Removed the child lookup and the displayed child name, count, and sample relationship selector. The signed-in Parent's own profile still renders. | Show child data here only after a reviewed, current approved-pair authorization path exists. |
| Principal Parent management | Apache denies the complete legacy route before PHP runs. Existing source remains available for migration review. Listing, lookup, provisioning, linking, unlinking and Parent deletion through this page are temporarily unavailable. | Authoritative reviewer assignment and target placement, shared route and handler guards, scoped reads and audited relationship changes. |
| Principal Student deletion | Denied before database access. The former delete handler could remove pending and active relationships via FK cascades. Other Student route modes are outside this patch. | Student-scoped deletion authority and an approved policy for pending requests, active links, decision evidence and deletion audit. |

Existing Parent portal routes that use the legacy active-link projection were not changed or opened. The projection can still contain historical rows without verifiable approval provenance. This work does not certify child-level authorization elsewhere, or Principal authorization on other Student actions. Pending approval and rejection were not implemented. No notification behavior changed.

## Independent relationship verification and audit

Use established school enrollment or guardian records and approved administrative procedures. Authorized school personnel may use existing school contact channels to reconcile a discrepancy. Keep uncertain cases pending or refer them for further review. Public email verification and knowledge of an ID never establish a relationship. Unmatched claims stay unretained and the public guidance stays generic. No additional identity documents, biometrics or external verification services are required.

Minimum decision audit: request ID and pair, deciding staff account, decision and timestamp, school and authority used at decision time, and the approved verification source category or protected internal reference. Record an appropriate reason category for rejection or escalation. Limit evidence access and retain only what's needed. Do not log child contact details, document images, verification tokens, or sensitive case notes. Before approval actions, resolve a retained append-only history if actor deletion, revocation or a repeat review would otherwise overwrite evidence.

## Regression and fixture isolation

A checkout-local file lock now serializes the dataset, login, registration, route-guard and containment fixtures. Each fixture process acquires the lock before DB work and retains it through cleanup. The OS releases it on exit. Use sequential runs for checkpoint reporting and retain each suite's exit code and original failure output. Do not run seeding, migrations, ad hoc database writes, or mutating browser sessions alongside the suite. They do not take the fixture lock. A second checkout or another process that does not cooperate with this lock can still overlap. Use a separate disposable database and matching Apache config per worker for genuine parallel HTTP testing. No database or configuration was added for that option. The original interference reproduction remains recorded in the [B1-12 checkpoint](B1_12_PARENT_LINK_CHECKPOINT.md#initial-parallel-dataset-failure-reproduced).

## Verification

| Type | Passed | Failed | Blocked | Skipped |
| --- | ---: | ---: | ---: | ---: |
| New local authenticated and anonymous HTTP containment | 16 | 0 | 0 | 0 |
| Independent process fixture-lock probe | 1 | 0 | 0 | 0 |
| Registration, login, shared auth, route guards, notifications and dataset | 301 | 0 | 0 | 2 weekday-only dataset checks |
| Authoritative assignment and placement enforcement, including cross-school authorization | 0 | 0 | 4 scenario groups | 0 |

The four blocked groups are explicit Principal authority, missing or conflicting Principal evidence, explicit or unresolved Student placement, and cross-school reviewer authority. The new policy model has no runtime tables or unit implementation yet. The current denial of both same-school and different-school legacy attempts proves route containment only.

HTTP checks covered Parent self-profile with no, pending, rejected and existing active relationships. They exercised anonymous and wrong-role access, Principal legacy list and direct action denial, PATH_INFO handling, and preserving the synthetic active relationship from legacy mutations. The regressions passed 32 registration, 12 login, 23 shared auth, 163 guard, 30 notification and 41 applicable dataset checks. All touched PHP files passed lint. No authenticated browser run was performed. No actual reviewer decision was attempted.

### Changed files

- Runtime containment: [.htaccess](../../.htaccess), [Parent profile](../../portal/parent/profile.php), [Principal Student handler](../../portal/principal/students.php).
- Tests: [HTTP containment fixture](../../tests/cli/legacy_relationship_containment_test.php), [shared lock](../../tests/cli/fixtures/dev_database_lock.php), [registration](../../tests/cli/registration_rules_test.php), [login](../../tests/cli/login_hardening_test.php), [route guards](../../tests/cli/route_guards_test.php), [dataset](../../tests/cli/dev_dataset_test.php).
- Engineering records: this proposal, [prior checkpoint follow-up](B1_12_PARENT_LINK_CHECKPOINT.md), [tasks](TASKS.md), and [progress](PROGRESS.md).

## Before resuming B1-12

Approve or revise the two-table migration, the assigning authority and reconciliation process. Confirm the treatment of transfers and legacy approved-link evidence. Authorize a reviewed write path for the assignments and narrowly scoped Parent record checks. Review the containment, then separately authorize implementing the approval queue and decisions. B1-13 and district work remain out of scope.

Owner accepted this containment and the fixture-lock policy. The [revised exact migration proposal](SCHOOL_AUTHORITY_MIGRATION_REVIEW.md) supersedes the initial two-table sketch and remains unapplied.
