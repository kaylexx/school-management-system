# Migration 010 school authority verification

**2026-12-12 | Codex | Applied to isolated synthetic development**

Migration 010 adds Principal review assignment periods, Student placement periods and a separate reconciliation case history. It inserts no application rows, grants no scope and leaves the legacy Parent and Student containment in place. B1-12 approval and rejection remain gated.

[Final migration](../../database/migrations/010_school_authority.sql) | [Architecture and reconciliation rationale](SCHOOL_AUTHORITY_MIGRATION_REVIEW.md) | [Separate historical-record and transfer proposal](C04_HISTORICAL_RECORD_ACCESS_PROPOSAL.md)

## Final schema and rules

| Table | Integrity guarantees |
| --- | --- |
| Principal review assignment | Period history with dated confirmation, authorized actor and scope references, evidence and reason, optional expiry and attributable closure. Generated unique key permits one open period per Principal. Checks reject self-confirmation/self-closure and malformed closure metadata. |
| Student placement | Same history and one-open-period invariant for Student profiles. A transfer, supersession, expiry or revocation can close a period. New placement requires an explicit confirmed period, never a legacy default. |
| School authority reconciliation | Separate records for unconfirmed and conflicting evidence. At most one open case per account and domain. Case evidence and actor/scope metadata stay outside the authoritative grant. |

The migration has 11 restrictive foreign keys, three unique generated-column indexes, scoped/history lookup indexes and lifecycle checks. There are no destructive cascades. An expired open period still occupies the uniqueness slot. A future authorized writer closes it before any replacement. Future enforcement must require current effective time, no expiry or a future expiry, no unresolved case, valid role and authoritative scope. Closed history never grants current authority.

For new writes, lock the subject row, re-read authority and conflicts under that lock, and close and replace current periods in one transaction. The unique index serializes attempts to hold two open periods even if a caller misses the lock. It does not, by itself, validate overlapping backdated history or actor authority. No writer supports backdating; any future historical correction needs its own reviewed operation.

Only Administrators with independently verified organizational scope may certify Principal assignments. A Principal may certify Student placement only within their verified school assignment under the enrollment workflow. Teachers, Parents and Students cannot certify authority. No role, supplied school ID, matching legacy fields or default value is sufficient. None of these certification actions are exposed yet.

## Execution and rollback evidence

- Target checks confirmed loopback configuration, simulated notification mode, fictional account addresses, the isolated development database, nine prior migrations, and compatible signed InnoDB primary keys. Runtime MariaDB version was 10.4.32.
- The first orchestration attempt stopped before applying DDL because the inline PHP harness lacked STDOUT. The second applied 010, but the output handoff did not report its post-apply assertions. After independently confirming the migration ledger and that the three tables were empty, a corrected harness verified the applied phase, ran a successful empty-table rollback, and reapplied 010. The final runner status showed all ten migrations applied.
- Eight existing-table checksums matched across the verified rollback/reapply cycle: accounts, Student profiles, schools, attendance, grades, assignments, Parent links and Parent requests.
- A separate populated-history test confirmed the runner refused rollback and left the synthetic case intact. The temporary case was cleaned up. Rollback support is for empty authority tables. Disable any future writers and preserve reviewed audit history before considering a rollback of populated data. The runner's explicitly destructive fresh command remains a separate operation and was not invoked.
- MariaDB commits DDL statements independently. A failed middle statement can leave partially created tables before the ledger is written. Inspect the actual schema and migration ledger before retrying. Do not use a destructive database reset to repair a populated environment.

## Reconciliation and fixture results

All three authority tables are empty after testing. No legacy school value was promoted or certified. The pre-existing audit identified 61 of 67 synthetic Student accounts carrying the legacy School 1 value. Their existing records and relationships are preserved for reconciliation without granting authority. Temporary synthetic periods used named evidence references, designated actors, timestamps and reasons. The fixtures were rolled back.

| Verification | Passed | Failed | Blocked | Skipped |
| --- | ---: | ---: | ---: | ---: |
| SQL integrity fixture | 18 | 0 | 0 | 0 |
| Login and shared authentication | 35 | 0 | 0 | 0 |
| Registration rules | 32 | 0 | 0 | 0 |
| Notification gateway | 30 | 0 | 0 | 0 |
| Route guards | 163 | 0 | 0 | 0 |
| Legacy relationship containment | 16 | 0 | 0 | 0 |
| Synthetic dataset | 41 | 0 | 0 | 2 weekday-only checks |
| Populated rollback refusal | 1 | 0 | 0 | 0 |

The database fixture verified explicit assignments, default non-certification, duplicate and concurrently contending open rows, evidence separation, revoked and expired states, restrictive deletes, recovery from a failed replacement, transfer history and preserved academic/relationship checksums. It did not implement the policy predicates in application routes. Cross-school and cross-district authorization, scoped certification, authorized transfers and historical release, and end-to-end Parent record access remain blocked. No authenticated browser or production test ran. Database suites used the shared fixture lock and ran sequentially. The separate migration-cycle verification and its initial harness failure are listed above outside the suite counts.

## Before resuming B1-12

1. Implement and verify authoritative organizational grants for scoped Administrator certification. Authorize Principal placement writes only after verified school scope and reviewed enrollment evidence are available.
2. Agree on reconciliation ownership, transfer coordination and historical release controls from the separate C-04 proposal. Do not backfill from matching legacy fields.
3. Implement and test child-record authorization against reviewed Parent pairs. Keep legacy containment active until scoped replacements pass. Authorize the B1-12 queue and decisions separately.

B1-13 and production rollout remain on hold.
