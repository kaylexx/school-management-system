# School authority architecture and migration 010 approval

**2026-12-12 | Codex | Exact SQL awaiting approval**

The owner accepted legacy containment and approved explicit Principal review assignments and Student school placements as the architectural direction. This checkpoint proposes the schema and verifies existing safeguards. The proposed SQL lives under engineering documentation. There is no runnable 010 migration, backfill, new grant or authorization endpoint.

[Exact up and down SQL](010_school_authority.proposed.sql) | [Accepted containment and synthetic audit](B1_12_PREREQUISITES.md)

## Existing and proposed relationships

```mermaid
flowchart LR
    U["Legacy account schoolID, often default 1"] -. "reconciliation input" .-> Q["Non-authorizing reconciliation cases"]
    S["Legacy school principal reference"] -. "reconciliation input" .-> Q
    E["Verified administrative assignment or enrollment evidence"] --> A["Scoped, auditable confirmation"]
    Q --> A
    A --> P["Principal review assignment periods"]
    A --> T["Student placement periods"]
    P --> R["Current school match for future B1-12 review"]
    T --> R
    Q -. "open case denies authority" .-> R
    T -. "does not rewrite" .-> H["Historical attendance and academic records"]
```

Migration 002 added the School 1 default. Public registration and Principal Student provisioning still omit the school column. Administrator school creation writes the school's Principal field separately from the school value written by Administrator account creation. Migration 009 supplies an account-to-school FK, without proving placement provenance or consistency with the school's Principal field. The synthetic audit counted 61 of 67 Student accounts carrying the default value and two Principal accounts whose legacy values align. Neither observation certifies any assignment.

[Legacy schema](../../database/migrations/001_base_schema_from_export.sql) | [Default](../../database/migrations/002_reconcile_usertable.sql) | [Integrity constraints](../../database/migrations/009_integrity_constraints.sql) | [School provisioning](../../portal/admin/schooldata.php) | [Account provisioning](../../portal/admin/userdata.php) | [Student provisioning](../../portal/principal/students.php)

## Schema and lifecycle

| Table | Keys and checks | Records |
| --- | --- | --- |
| Principal review assignment | Period PK. Unique generated key permits at most one open period per Principal. Subject/history and school/current indexes. Restricted FKs to account, school, confirmer and closing actor. Checks prevent self-confirmation and self-closure. | Verified school, effective start, confirming actor and timestamp, scope and evidence references, optional closure with actor, authorization, reason and reference. |
| Student school placement | Same period and current/history constraints. Student FK references the Student profile and inherits its account relationship. School and actor FKs restrict deletion. Closure distinguishes transfer, supersession and revocation. | Current and closed Student placements, with approval provenance. |
| Authority reconciliation | Separate PK, unique open case per account and authority kind, subject/history index, account and actor FKs, and paired resolution metadata. | Preserves unconfirmed legacy and conflicting evidence cases. References are opaque internal identifiers. No school field here grants access. |

Current periods are open and effective. Missing means no current confirmed period and no open reconciliation case. An open unconfirmed or conflicting case denies, even if a previously confirmed period remains open. Revocation closes the period with its own reason. Historical records retain school, dates, evidence and actors. Role, eligibility and organizational scope require server-side checks. Foreign keys establish record existence. They cannot establish review authority or enrollment evidence.

Use UTC microsecond timestamps. The initial version opens periods at confirmation time. Prior dates can be evidence, but do not backdate authority. Approved writers lock the stable account row even when no current period exists, require serialized per-subject transitions, and enforce non-overlapping periods. Closing records is one-way. For a transfer or supersession, close the outgoing period and open the replacement at the same effective time in one transaction, with a shared transfer or decision reference. Use the same lock order for competing confirmations, decisions, revocations and transfers and re-read current cases after acquiring locks. The unique generated indexes are a database backstop, not a substitute for transition checks. Runtime SQL and generated-key behavior remain to be verified on the development MariaDB version after approval. [MariaDB generated-column documentation](https://mariadb.com/docs/server/reference/sql-statements/data-definition/create/generated-columns)

## Authority matrix

| Actor | Principal assignment | Student placement and transfer |
| --- | --- | --- |
| Administrator with verified organizational scope | May explicitly certify, replace or revoke a Principal for a school in scope. Revalidate scope at commit. Cross-scope reassignment needs an approved coordination rule. | May act only if the separate enrollment/placement permission covers the target schools and action. Admin role alone conveys no placement power. |
| Authorized enrollment or school administrator | Cannot certify a Principal unless independently authorized as a scoped Administrator. | May initiate or confirm placement under the enrollment policy. A transfer requires verified authority at both sides or an approved scoped workflow coordinating two actors. |
| Principal | Cannot certify or change their own assignment. May eventually decide a relationship only for the Student's current confirmed school, after B1-12 approval. | Principal role alone conveys no placement authority. A verified school administration grant is required. |
| Teacher, Parent, Student, anonymous user, or Administrator without an explicit verified scope | None. | None. Public signup does not grant placement. A Parent may submit only for their own authenticated account when a future request route is approved, alongside the existing initial registration intake. |

Do not enable Administrator assignment writes until organizational scope has an authoritative representation and reviewed enforcement. The proposed reference columns capture which grant was used. They are not grants themselves.

## Reconciliation, transfer and historical records

1. Treat both legacy Principal sources and all Student school fields as candidates. For School 1, verify against independent evidence even if the value is plausible. Create an unconfirmed case when provenance is unavailable and a conflict case when sources disagree. A matching legacy value never clears a case on its own.
2. Verify the correct account, eligible role, school identity, authority of the confirming actor, and the independent evidence before creating the first period. Close the case in the same transaction, reference the evidence and keep unresolved cases out of authorization. Corrections retain earlier periods and cases. Upgrade a case classification by closing it as reclassified and creating a new open case atomically.
3. For transfers, record initiation and receiving confirmation through a future authorized workflow. A pending operational transfer must not grant the receiving school access. On confirmation, close and open the placement periods atomically. Resolve pending Parent-link requests against the new current school before any decision. Previous-school queue access ends at transfer. Receiving-school queue access depends on its own verified assignment and current placement.
4. Keep historical attendance, grades and their boundaries intact. Never update school or historical record ownership merely because placement changed. Which prior-school records remain visible to either school, what can be shared with receiving staff and how historical records resolve school scope remain C-04 decisions. Existing independently verified Parent relationships do not automatically terminate on transfer.

## Legacy Parent relationships

| Evidence status | Treatment |
| --- | --- |
| Reliable independent guardian evidence with an attributable authorized review | Reconcile the exact pair through an auditable staff review. Record reviewer, school, timing, authority used, outcome and an approved minimal evidence reference. After approval, only the reconciled pair can grant access. |
| Legacy active link with missing, ambiguous or conflicting evidence | Preserve the historical row and classify it as needing review. The future authorization layer must require reconciled verification before using it as a grant, including notification consumers. |
| Pending or rejected request, known Student ID, or verified Parent email alone | No verified relationship. Do not auto-approve or represent email verification as proof of guardianship. |
| Revoked or disputed relationship | Preserve decision history and close the effective access grant through a reviewed lifecycle. Define appeal, re-verification and historical access under C-04. |

No historical pair has been deleted or certified at this checkpoint. Unmatched public claims remain unretained and the response still offers generic school assistance without disclosing the match or child details.

## Migration, data preservation and rollback

- Stage the proposal only after owner approval. The repo runner scans numbered SQL in `database/migrations/`, parses ordered up/down sections, and checksums normalized files. The proposed file intentionally lives elsewhere. It adds three InnoDB tables, with no DML, permissions, triggers or existing-table changes. Foreign keys restrict deletion of referenced audit actors, schools and subjects. Keep these effects in the enrollment and archival plans.
- Before activation, validate on an empty disposable synthetic database running the development MariaDB version, then an isolated synthetic copy with migration history. Verify checks, index capabilities, foreign keys, preservation counts/checksums of existing tables, and the updated migration/dataset expectations. Plan for implicit DDL commits and verify each table if a run stops before the migration is logged. Never rerun blindly against a partially applied schema.
- Start with no reconciliation writes and no active consumers. Add assignments only from authorized reviewed evidence after the write path and provenance policy are approved. If the migration must be paused, leave the new tables inert. Drop only empty tables or after an approved validated backup, restore plan and audit retention disposition. Disable scoped consumers and writers first. Preserve existing roles, enrollment, grades, attendance and link history. Retain explicit route containment throughout rollback.

[Migration runner](../../database/migrate.php) | [Exact SQL and down order](010_school_authority.proposed.sql)

## Containment and restoration

| Workflow | Current behavior | Restore only after |
| --- | --- | --- |
| Parent self-profile | Own profile available. Child name, count and sample relationship removed. | Add child fields only once a current independently verified pair is required per read and tested against unrelated or inactive links. |
| Principal Parents management | Legacy page and direct actions blocked. | A scoped replacement validates Principal authority and Student placement, uses independent guardianship evidence and writes decisions atomically with audit history. |
| Student deletion | Disabled where it could cascade into links and requests. | Resolve record retention, archival, correction and exceptional deletion policy before enabling a reviewed Student-scoped action. |

Prefer evaluating account deactivation and enrollment archival before restoring destructive deletion. Archival can end portal access and placement while retaining academic and relationship evidence. Exceptional deletion requires explicit retention rules, authority and dependency review. No redesign was implemented.

## Synthetic fixture and verification matrix

Author separate named fixture evidence for two synthetic schools, two scoped Administrators, two Principals, three Students and two Parents. Do not derive evidence from the default or modify the shared seed to make cases pass. Once migration execution is approved, create disposable scenarios for confirmed, unconfirmed, missing, conflicting and revoked states. For a transfer, save pre/post fingerprints of academic data and the verified Parent pair. Assert that only placement periods and authorized request handling change. Use the accepted checkout-local fixture lock and sequential execution; other processes, checkouts, migrators and browser writes are outside the lock. For parallel runs use separate disposable databases and matching server environments.

| Scenario | Evidence now | Required before approval actions |
| --- | --- | --- |
| Confirmed, unconfirmed, missing, conflicting and revoked Principal | Legacy field audit only. | Exercise explicit periods, open cases, role changes, inability to self-certify and out-of-scope Admin denial. |
| Confirmed and unresolved Student placements | Synthetic metadata and source inspection. | Verify enrollment-backed issuance, default denial, missing profile denial and conflict blocking. |
| Cross-school reviewer attempt | Legacy route containment via HTTP. | Verify same-school allow and cross-school denial with confirmed authority, including stale assignment and concurrent changes. |
| Pending, rejected, unrelated and unverified legacy links | Existing intake and profile containment regression. | Verify denial from every exposed student-record and notification path. |
| Independently verified Parent relationships | Proposed workflow and fixture design. | Verify exact-pair access, multiple guardians and siblings, rechecks after revocation and preservation on transfer. |
| Transfer and historical records | Design and review only. | Two-school workflow, atomic period closure/opening, request re-scope, prior school denial for current workflow, unchanged history and pair state. |
| Unauthorized relationship changes | Local HTTP containment. | Test future scoped handlers, CSRF, replay and disallowed cross-school writes. |
| Authentication, registration and seed invariants | 124/124 sequential checks passed with zero failures or blocked checks in the executed suites. Two weekday-only dataset cases were skipped. | Preserve guards, generic public responses and simulated delivery. |

The rerun comprised 16 containment HTTP checks, 23 shared-auth checks, 32 registration checks, 12 login checks and 41 dataset checks. A separate static check passed using the migration runner's parser. It found three up statements and three down statements and confirmed the proposal is outside the runner. No DDL or authoritative assignment fixture ran. The earlier failed parallel dataset result and its controlled reproduction remain recorded in the B1-12 checkpoint.

## Remaining approvals and C-04 dependencies

Approve exact DDL and rollout/retention policy, identify who may reconcile confirmed assignments and placements and how their scopes are established, and resolve receiving/prior-school historical visibility and transfer coordination. C-04 must still define district authorization, explicit grant provenance, child-level authorization and revocation, historical record access and projected notification access. Restore affected workflows only after their own access tests. B1-12 approval and rejection, B1-13 and production deployment remain on hold.

The owner approved isolated implementation. See the [final SQL and migration results](MIGRATION_010_VERIFICATION.md) for expiry, confirmation reasons and the rollback guard added for this checkpoint. The proposed SQL linked above is retained as review history.
