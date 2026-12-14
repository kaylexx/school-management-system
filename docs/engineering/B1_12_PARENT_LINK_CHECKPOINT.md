# B1-12 Parent-link approval checkpoint

**2026-12-12 | Codex | Approval actions blocked on authoritative school scope**

B1-11 is approved in isolated development. The Parent registration response now includes a generic school-assistance instruction. It uses the same wording for matching and unmatched claims. Unmatched claims remain unretained, per owner decision. Modern password storage, verification eligibility, fresh Student IDs and pending links remain in place.

No approval queue, new protected action, notification or migration was enabled. The existing school columns do not establish the authority required by the approved policy. An additional Parent-profile disclosure path was identified in source. No authenticated page or record was opened to confirm that path.

## Relationship architecture and source of authority

| Area | Existing evidence | Implication |
| --- | --- | --- |
| Student school | `student.studentID` is linked to the Student's `usertable.userID`. The Student profile has class, grade and year, without an independent school field. `usertable.schoolID` references a school but defaults to 1 under the single-school assumption. Public and Principal Student creation omit it. | The account field is a candidate, not authoritative placement for review. A valid FK or a match to school 1 is insufficient. Class and grade do not establish school authority. |
| Principal school | Both `schooltable.principal` and `usertable.schoolID` exist. The first has no FK or uniqueness guarantee. Admin school creation and account provisioning write those values separately. Synthetic seeds align the two, without proving the application keeps them aligned. | The Principal role, session school, browser school field or agreement of legacy values alone cannot authorize review. |
| Pending requests | Migration 006 uses `requestID`, `parentID`, `studentID`, `relationship`, `status`, `requested_at`, `decided_at`, `decided_by` and `decision_note`. This differs from the original plan's claimed-ID and review-field names. Request endpoints refer to existing accounts via FKs and the pair is unique. | Reuse for one unresolved or decided request per pair. The schema has pending, approved, rejected and cancelled, with no append-only decision history or explicit revoked state. A repeat after rejection or revocation needs a separately approved history/reopen rule. |
| Approved projection | Migration 009 uniquely indexes `studentparenttable(studentID, parentid)` and adds account FKs. It allows one Parent to have multiple students and one Student to have multiple guardians. The projection has no school restriction on the Parent account. | Scope decisions by the target Student's school and evaluate each pair independently. Cross-school family membership is compatible with the pair model. The indexes do not establish that any existing relationship was independently verified. |
| Legacy Principal management | `portal/principal/parents.php` has a legacy Principal role check and POST CSRF token. `assign_student` inserts directly into the projection, `remove_student_assignment` deletes directly, and Parent deletion removes links. The staff list/details and available-student queries are not scoped to an authoritative school. | These routes can bypass the proposed review state and audit trail. Retire or constrain them in the approved prerequisite work. Do not expose a new queue through this unscoped page. |
| Public registration and verification | Public Parent registration only writes pending rows for resolved Student IDs. Email verification changes account eligibility separately. | Public intake is the confirmed initial request on the newly created account. A recurring request endpoint, if approved, must use the authenticated Parent ID exclusively and return generic results. Email ownership provides no guardianship evidence. |
| Student access | The reviewed Student dashboard uses the Student ID from its own session in its queries. | Treat route coverage and underlying resource checks separately. A Student cannot obtain Parent-link approval authority. |

Source anchors: [migrations 002](../../database/migrations/002_reconcile_usertable.sql), [006](../../database/migrations/006_parent_link_requests.sql), [009](../../database/migrations/009_integrity_constraints.sql), [registration](../../portal/register_handler.php), [school provisioning](../../portal/admin/schooldata.php), [account provisioning](../../portal/admin/userdata.php), [Principal Student creation](../../portal/principal/students.php), [Principal Parent management](../../portal/principal/parents.php).

## Reviewer authorization matrix

| Caller | Target policy | At this checkpoint |
| --- | --- | --- |
| Principal | Read and decide only requests whose current authoritative Student placement matches the Principal's current authoritative assignment. Deny missing, conflicting or ambiguous assignments. | Queue and decision routes blocked. Existing legacy handlers remain an identified exposure and bypass. |
| Administrator | Decide only after an explicit current district grant covers the Student's school. | Approval unavailable. No district infrastructure in scope. |
| Teacher | No approval authority. | No new action enabled. |
| Parent | Submit on behalf of their own authenticated account for future requests. No decision authority. | No new recurring request endpoint. B1-11 public initial intake stays on the newly created Parent account. |
| Student | No approval authority. | No new action enabled. |
| Anonymous | No access to protected actions. | Existing public intake remains generic and does not return student or school information. |

## Lifecycle

```mermaid
flowchart LR
    I["Initial Parent registration with a matching Student ID"] --> P["Pending request only"]
    P -.->|"Authorized school review after prerequisites"| A["Approved: one active pair"]
    P -.->|"Authorized school review after prerequisites"| R["Rejected: no active pair"]
    A -.->|"Future revocation policy and audit"| V["Revoked: active pair removed"]
```

Only intake into pending is implemented. An unmatched claim is not retained. Cancellation exists as a schema value and has no approved action in this checkpoint. Repeating an existing pending claim should reuse its state internally and keep a generic outward response. Reconsideration after rejection and reapplication after revocation require approved history semantics. Never overwrite the original decision to reopen the pair.

## Prerequisite proposal for separate approval

1. Establish explicit, current Principal review assignments and Student school placements for this workflow. Recommended minimal model: separate constrained records for each, with account and school FKs and at most one current review school per Principal and one current placement per Student. Record provenance and changes through a reviewed provisioner. Confirm cardinality and who can create or change an assignment. Require reviewers to have the Principal role and an active explicit assignment. No inferred backfill from public default school IDs, matching legacy values or role alone. Seed synthetic placements deliberately.
2. Approve the independent verification evidence, who may confirm it, and how minimal audit references are retained. Reuse request decision fields for the current decision. Add an append-only event record if approvals, rejections, reversals or actor/account deletion must preserve stable history. The existing decider FK can be set to null on account deletion. Do not put verification evidence or personal details in general logs.
3. Approve containment of the Parent profile disclosure and the legacy direct-link writes before opening the workflow. Use a shared per-request approved-pair check for every child-scoped query and mutation. Review projection consumers, including attendance notifications and SMS replies, so they use current verified relationships. Keep full C-04 and district authorization separate.
4. After approval of these prerequisites, implement queue listing and POST-only decisions behind shared auth, request CSRF, fresh server-side scope and a uniform denial response. In one transaction lock the request and applicable scope records, recheck current status and account roles, validate the independently verified pair, and insert the active pair only on approval. Record the deciding actor and time. Use the same transition lock for rejection, and concurrency tests for replay, approval versus rejection, transfer of school scope and rollback. Do not adopt an existing unverified legacy projection as an approved decision.
5. Define revocation separately. Removing the active projection must invalidate all future reads for the pair and suppress relationship-based notices. Preserve the original approval, the revoking actor and time, and any review history. Decide whether Student transfer changes the authorization to manage a relationship separately from whether the relationship remains valid.

## Parent portal access and notification findings

- [Attendance](../../portal/parent/attendance.php), [grades](../../portal/parent/grades.php), [assignments](../../portal/parent/assignments.php), and [schedule](../../portal/parent/schedule.php) select an initial Student through the signed-in Parent's active pairs, then use that ID for downstream queries. [Documents](../../portal/parent/documents.php) and [messages](../../portal/parent/messages.php) also consume the active projection. Several pages choose the first child; multi-child data views and per-query checks need their own coverage.
- The [Parent profile](../../portal/parent/profile.php#L33) fetches a fixed Student ID without a Parent-link predicate and renders the name. This is a source-confirmed unscoped data path. Do not open it for authenticated testing or rely on it for a pending, rejected, unrelated or revoked access guarantee. The [Parent dashboard](../../portal/parent/index.php) also includes diagnostic identity logging that needs review before rollout.
- Read-only database assertions confirmed pending/rejected seed requests have no matching projection. This supports the storage contract and is not proof of portal-level authorization.
- The registration OTP remains the only notification exercised for intake. There is no new submission, approval, rejection or revocation notice. Propose generic, privacy-preserving notices to the verified Parent after a committed transition, with no child or school details in unverified channels. Confirm channels, templates, decision timing, and retry/deduplication rules before implementation. Use the shared gateway and simulation only in development.

## Verification and evidence

| Verification | Executed | Passed | Failed |
| --- | ---: | ---: | ---: |
| Registration rules, including pending intake, generic response and simulated delivery | 32 | 32 | 0 |
| Login hardening and shared auth | 35 | 35 | 0 |
| Existing route guards | 163 | 163 | 0 |
| Notification gateway | 30 | 30 | 0 |
| Synthetic dataset | 41 | 41 | 0 |
| Read-only schema/projection assertions | 11 | 11 | 0 |
| **Final executed total** | **312** | **312** | **0** |

The projection assertions covered Student accounts and approved pairs in two synthetic schools, pending and rejected requests without matching active pairs, an approved child alongside an independent pending child, multiple children and guardians, both pair uniqueness indexes, the default account school, and the absence of a Principal FK on the school field. They did not execute reviewer authorization. Two weekday-only dataset assertions were skipped. The controlled dataset-interference probe below is tracked separately.

Eight approval/access scenarios are blocked: authorized approval, authorized rejection, non-reviewer denial, cross-school denial, absent or ambiguous assignment denial, concurrent/replayed decisions, failed decision rollback, and authenticated Parent child-record denial across the pending/rejected/unrelated/revoked cases. Revocation and decision notifications are skipped because no active workflow exists. No authenticated Parent or Principal page was opened for B1-12. B1-11 browser registration, authorized staff provisioning and legacy email-link redemption remain unexecuted.

### Initial parallel dataset failure reproduced

The dataset suite asserts that exactly two unverified accounts exist across `usertable`. The B1-10 login fixture commits temporary rows in that same synthetic database, including unverified accounts, so a parallel dataset run can see them. Registration HTTP fixtures also create accounts visible to other connections. A controlled probe ran the dataset suite with clean state (41 pass), with one extra committed unverified synthetic fixture (40 pass, one failure labeled `unverified accounts exist`), and after deleting only that fixture (41 pass). The old run preserved only aggregate output, so its exact failing assertion cannot be recovered. The controlled reproduction distinguishes shared-state interference from an application regression.

Serialize database-mutating suites and seed-invariant suites now. Propose a single runner with an exclusive suite lock, unique tagged fixture runs and guaranteed cleanup; add a dedicated disposable database per worker if parallel HTTP testing is needed. Do not weaken the seed assertion to hide overlap. The checkpoint suites were run sequentially.

## B1-13 recommendation

Keep B1-13 gated. After authorization, inventory active password writers, convert the approved Principal profile change and Administrator provisioning writers to the shared helper, and require the current password for self-service changes. Do not introduce an unverified account activation bypass or silently change access for newly provisioned accounts. Resolve how the legacy fixed default password retires under the activation proposal. Test old credential rejection, new credential login, no mutation on bad current passwords, concurrency safety and role denials. Keep invitation, district and broader C-04 work separate.

The owner authorized containment and the school-assignment audit. The implementation and exact migration proposal are recorded in [B1-12 prerequisites](B1_12_PREREQUISITES.md). Approval and rejection actions remain gated.
