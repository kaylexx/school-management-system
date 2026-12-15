# Independent pre-implementation readiness review

**Review date:** 2026-12-14 · **Baseline:** `50b089f`, `redesign-v2` · **Reviewer:** Codex

## 1. Executive summary

**CONDITIONALLY READY — SPECIFIC FINDINGS REQUIRE RESOLUTION.** The accepted design and verified synthetic engineering foundation are sufficient to plan the first narrow build. V2-01 is the right first batch after its safe role landing and error-route contracts are written down, the local-only repository boundary is confirmed, and the owner authorizes it. Institutional records, production credentials, legal text and approved photography are unnecessary for synthetic construction. Historical material already reachable in the public repository requires separate owner handling before any further public publication or release.

## 2. Verified baseline

| Item | Result and evidence |
| --- | --- |
| Branch and closure | HEAD `50b089f` on `redesign-v2`, containing the accepted engineering checkpoint `2b2ec91`. No application, migration or test changes between those commits. Pre-existing unrelated work remains unstaged. |
| Acceptance | D-043 freezes the final design. D-044 confirms district document release, assisted recovery and report republication following a source change. DR-01–25 is the complete register. DR-25 is additional to the DR-01–24 shorthand in the request. |
| Inventory | Independent set comparison found 60 distinct IDs in the final handoff, specifications and primary roadmap mapping, with no missing, duplicate or extra primary assignments. Counts are Principal 12, Teacher 11, Student 8, Parent 8, Administrator 8, sign-in 7 and website 6. The live Figma handoff index includes all 60 and W-00 as a supporting website board. |
| Figma | The acceptance record and handoff agree on 213 frames, named baseline `2433006820938802442`, and published library 5.0.1. The read-only Figma metadata review verified the current handoff index. It did not independently recount the frozen revision's 213 frames or inspect its revision and publication metadata. |
| Database | Local environment and `baltimoreschool_dev` confirmed. All 24 applied migration checksums matched all 24 files. Five expected QA emails were present and verified. Original database and real records were outside the review. |
| Planning | 18 batches and the independent builder/reviewer/owner gates are present. No batch is authorized. The earlier 450 CLI passes, two seed-date skips and eight browser passes are recorded Batch 01B evidence. |

Reviewed the [review package](CODEX_REVIEW_PACKAGE.md) first, then the [final handoff](../design-system/V2_FINAL_HANDOFF.md), [acceptance](../design-system/V2_DESIGN_ACCEPTANCE.md), [specifications](../design-system/SCREEN_SPECIFICATIONS.md), [additions](../design-system/V2_ADDITIONS.md), [decision register](../design-system/DECISION_REGISTER.md), [decisions](DECISIONS.md), [roadmap](ENGINEERING_DELIVERY_ROADMAP.md), [backlog](../design-system/IMPLEMENTATION_BACKLOG.md), [readiness checklist](READINESS_CHECKLIST.md), [engineering handoff](BATCH_01B_ENGINEERING_HANDOFF.md), [migration guide](../../database/README.md), [status](ENGINEERING_STATUS.md), [tasks](TASKS.md), [progress](PROGRESS.md), [AGENTS](../../AGENTS.md), and [CLAUDE](../../CLAUDE.md). Runtime verification below is narrower than the historical suite.

## 3. Engineering foundation

- **Authentication and revocation.** Sign-in, shared role guard, strict cookie sessions, idle checks, credential generation, scoped staff activation and assisted recovery are reusable. The code and accepted fixtures support recovery-driven invalidation and new staff separation. Prior scoped HTTP evidence covers transfer, revoked family links, recovery and wrong-role denial. Recovery is staff-only today. Registration is legacy until V2-02 hardens OTP, minimizes fields and applies the approved password rule.
- **Authority and data.** Verified school periods and distinct grants, dated roster membership, original-school record evidence, family release and rechecks are the right basis. Do not make role-only compatibility pages or a legacy default school an integration source. New verified timetable reads and session mutations enforce scope. A role check alone in e.g. `portal/principal/index.php` still permits global aggregates. The guard scanner's zero unguarded routes therefore does not prove record-level coverage.
- **Attendance.** The service distinguishes draft and final; only an assigned teacher finalizes, only a scoped Principal corrects after finalization, and stale revisions conflict. The reviewed-period adapter excludes drafts, preserves missing marks and follows corrections. Present and Late count as attended. Teacher correction requests, calendar administration, release of new attendance and timetable records to families, and delivery are separate work.
- **Academic reports and intake.** Scoped single-report publication, changed-grade withholding, retained versions and synthetic-only reviewed intake are verified by accepted Batch 01B tests and present in current code. No teacher submission pipeline, bulk publication or production import exists. A reviewed reference on a manually attested record is appropriate for intake; the interactive submission workflow should relate to an exact immutable submission/source version by key.
- **Independent tests.** Reran the CLI authentication suite (23) and attendance calculator (5). The static route inventory reported zero unclassified reachable routes. The fresh browser run and limitations are recorded below. Staff activation/recovery, mutations, publication and intake were checked against their service code and the accepted 28/76 scoped HTTP and four offline-identity checks; no new fixture writes or full suite replay were needed for this review.

- **Independent browser checks.** Nine passed in a fresh Playwright run on localhost with external page requests blocked. All five synthetic roles signed in and reached their expected landing pages, and one approved endpoint per role returned HTTP 200. The Teacher account also received HTTP 403 for a different school's timetable and for Principal attendance reporting. Four separate anonymous checks verified HTTP 401 for an attendance-session endpoint and HTTP 403 for the contained legacy Principal attendance and Teacher schedule routes and the private QA credential file. These checks cover login and sampled access decisions. Visual fidelity, assistive technology, session-expiry timing and full end-to-end mutation suites were outside this fresh run.

## 4. Design-to-engineering alignment

All 60 screens have canonical specs and one primary build owner by batch. The latest additions and explicit policy overrides take precedence over older notes such as “Works today.” Principal and Teacher pilots are fictional and have no live backend wiring. The library owns design tokens and components, V2-01 owns reusable app code, and the assigned batch builder owns its integration. V2-09/10 use released record services, V2-12 needs an actual document subsystem, V2-14 extends the reviewed report service, and V2-15 introduces a delivery and conversation subsystem. Their presence in the approved design is not runtime evidence.

The common screen/state and accessibility contracts are actionable: use approved loading, empty, error, success and no-access variants as applicable, keep keyboard order and focus restoration, validate 44 px touch targets, 200% text/320 px reflow, reduced motion and forced colors, preserve table equivalents and live announcements, and use the stated screen-reader matrix. UI states are not authorization controls. Add per-screen acceptance rows where a secondary action or deferred service can otherwise look available. T-07 must distinguish an explicit empty timetable for an authorized teacher from absent authority or unavailable data. W-02 must not promise family online recovery before V2-11. W-00 is a supporting board. No mapped V2 screen introduces direct student messaging, a public contact form or extra languages.

## 5. Product policy consistency

| Policy group | Fit and required implementation detail |
| --- | --- |
| DR-01 and D-038/D-042/D-043 | One builder, the other independent reviewer, owner alone authorizes and accepts. D-043 approves the design only. |
| DR-02, DR-08, DR-10, DR-11, DR-19 | Versioned district scale and calendar with authorized school exceptions; historic grades keep the original version. Distinguish the class/subject appointment from a lesson's reviewed assignment. Enforce temporal conflicts and room capacity at write time. Examples are fine locally; only reviewed institutional sources are operational. |
| DR-05, DR-07, DR-09, DR-18 | Suggestion is never a recorded absence. Correction requests do not mutate a mark. Release must be independently representable, versioned and withdrawable. Specify whether finalization issues release automatically; that detail is still called proposed. If released corrections change a pending notification, restart the delay on the corrected version and use an approved deduplication key with eligibility rechecked at sending. |
| DR-06 and D-044 | Preserve immutable academic report versions and exact source publications. Changed source grades withhold affected family reports. Add per-subject submission ownership and all-or-nothing school-scope bulk publication; explicit independent tests. |
| DR-24/25 and D-041/D-044 | Authorize every list, count, detail and file against school, audience, visibility, release and current relationship. District administrator release needs one authorized approver, is audited, and does not unlock school documents. Teacher drafts are assigned-roster only. Withdrawn and unauthorized files must be indistinguishable from absent files. |
| DR-16/21 and D-044; DR-17 | Family self-service and scoped assisted recovery are in V2, not existing services. Audit issue/use/replacement, exclude secrets, revoke all sessions on credential reset/offboarding, and deny recovery for a deactivated user. Keep records subject to authorized retention. Preserve staff-only protections and bind assisted recovery to school, current relationship and identity evidence. |
| DR-03/04/05, DR-14 | Conversation participants and individually named reason-bound reviewers are separate authorities. Reviewer access is revocable and read-only. Do not invent retention or purge while unset. Use confirmed channels and preferences for queued messages and record actual delivery outcomes. |
| DR-12/13/14/15 | Minimize enrollment fields and default to closed public registration until legal text is approved; use synthetic contacts and imagery locally. |
| DR-20/22/23 | Authorized student announcements only; direct messaging, contact forms and additional languages stay out of V2. |

## 6. Roadmap and sequence

| Batch | Independent assessment and gate |
| --- | --- |
| 01 | Correct first slice. Reuse same-origin assets, session/CSRF primitives and the scoped timetable; settle role landings and 403/404 handling first. No schema change. |
| 02 | Keep before public account links. Small migration for code digest, expiry/tries and account-enumeration response acceptance. |
| 03 | Approved public content against examples is safe in development. W-02 recovery claims and registration links must follow service and legal readiness. |
| 04 | Use lesson-scoped attendance now. General roster and no-contact indicators need their own contract or staged availability. Test lost response, stale revision, closed day and allowed roster changes. |
| 05 | Reuse reporting and directory, preserve audited corrections. Add correction-request lifecycle and cross-school list, ID and action checks. Gate real reporting on verified complete periods. |
| 06 | Establish school/year/term, calendar and grading version foundations before consumers. Synthetic year and scale are sufficient; preserve prior interpretations. |
| 07 | Build account state before family recovery and notification recipients. Test session invalidation, no recovery while deactivated, last privileged account and cross-school staff restrictions. |
| 08 | Decide source-to-reviewed lesson mapping first. Prove overlap/capacity/closure rules, immutable used slots, and concurrent edits before connecting school scheduling UI. |
| 09 | Implement verified family links and release on exact versions with contact/preference contracts. Verify withdrawn release, moved children and mixed-school sibling accounts. |
| 10 | Reuse family release predicates with Student-self authority. Defer grades, documents and announcements UI hooks until their owning batches are ready. |
| 11 | Keep after 02/07/09. Refactor common code mechanics while keeping policy eligibility and helper authority distinct. Test enumeration, replay, rate limiting, stale authority and session revocation. |
| 12 | Treat documents as a complete new subsystem. Reuse authority and common UI, never the legacy upload/download endpoints. Independent upload, download, audience, withdrawal and history review required. |
| 13 | Keep scale version and approved assignment dependencies. Establish immutable scoring history and use authoritative class/subject assignment rather than legacy links. |
| 14 | Make teacher submission version a first-class input. Test transactional bulk publication, changed-source withholding and historical version integrity. |
| 15 | Keep simulation until rollout. Check release, relationship, confirmed contact and preferences immediately before send; validate retry/dedupe, per-view reviewer records and holds. |
| 16 | Implement reproducible staged import, per-group validation and audit. Reject ambiguous data and separate reversible unused import staging from historical audit records. |
| 17 | Keep independent full role journeys, accessibility and rollback rehearsal on an isolated disposable schema. Cover negative scopes even when automated suites pass. |
| 18 | Separate production authorization, repository hygiene, credentials and backup/restore from development acceptance. Never treat a passing synthetic run as a release approval. |

Recommended sequence is 01, then 02/03 for entry flows, 04/05 for the verified attendance slice, then 06–08 for durable setup and timetables. Run 09–11 as the family authorization/recovery sequence, 12–15 for documents, grades, reports and communications, then 16–18 for onboarding, acceptance and production rehearsal. Design contracts for 06–08 can be clarified during early review without opening a second builder lane. Where work spans batch boundaries, assign the UI affordance and enablement separately rather than opening it against a legacy service.

## 7. Independent estimate

| Work | Sessions |
| --- | ---: |
| 01–03 shared frame and entry flows | 7–9 |
| 04–08 Teacher, Principal and setup workflows | 13–17 |
| 09–12 family, recovery and documents | 10–13 |
| 13–16 grades, reports, communications and intake | 10–14 |
| 17 integrated acceptance construction and fixes | 3–4 |
| Independent review across batches | 15–22 |
| 18 production preparation and rehearsal | 4–6 |
| **Total** | **62–85** |

This is a range for focused sessions, excluding institutional waiting. Relative to Claude's 68–95, savings come from using one shell and error contract, a common role/tenant test matrix with batch-specific cases, reusing reviewed fixtures across screens, and planning schema interfaces once across dependent batches. Keep each permission boundary and owner acceptance gate. Re-estimate after V2-01 and V2-04. If access or evidence remediation expands, carry Claude's upper range rather than compressing review.

## 8. Cross-agent workflow

D-038, AGENTS, CLAUDE, roadmap and task states agree on Claude as default builder, Codex as independent reviewer, owner-only reassignment and acceptance, and one builder at a time. The repository documents starting commit, approved batch, paths, applied migrations, tests, limitations and review status. It is enough to resume without chat if maintained. Clarify the Git isolation convention, reviewer immutable commit/rerun requirements, separation of mutable fixture databases, and ownership transfer with precise unfinished diff and migration checksums. No builder marks their own review as passed. Keep co-authored files and owner decisions out of unrelated diffs. No additional work may start while the review and authorization gates are open.

## 9. External dependencies

| Class | Requirement |
| --- | --- |
| A · Before development | Satisfy review checklist 1.9–1.12, resolve first-batch contracts and record a synthetic-only, no-publication workspace boundary. No missing institutional dataset is needed to code locally. |
| B · Batch gate | Safe scoped landing and error routes (01); new registration contract (02); accurate recovery affordances (03/11); authoritative API shapes for rosters and corrections (04/05); audited family release/recovery (09/11), document security (12), report submissions (14), delivery/reviewer rules (15), accessibility runner/devices (17). |
| C · Operational acceptance | Independently verified staff, organization, school, term, calendar, roster and grade data; signed identity/family proof processes; approved report content, document types and named reviewers; real-use acceptance of each role. |
| D · Production and publication | Owner response to public history exposure; rotation, vetted repository publication, legal text, approved imagery and contact details, retention/legal hold, private storage and scanning, HTTPS, hosting, backups, monitoring, tested migration/restore, approved providers and independent release checks. |
| E · V3.0 or later | Contact form, additional languages, and unrestricted or individual Student messaging stay outside V2. Family recovery and documents stay in V2. |

## 10. Findings and corrective actions

| ID | Severity | Evidence and affected area | Risk and smallest correction | Owner and checkpoint |
| --- | --- | --- | --- | --- |
| PR-01 | High · publication / production dependency | Public GitHub visibility verified. Stored remote histories for both branches retain an old database export commit with data statements after the file's deletion. Current remote-tracking tree also includes unrelated PDF/archive material that Apache blocks locally. Historical remediation is already tracked under R-00/R-08 and T-O-01/04/09. No values or document contents inspected. | Apache denial does not affect GitHub. Record local-only and no-publish constraints before starting. Owner to triage exposure, rotate any affected credentials and agree a sanitized publication path with security/privacy custodians before any push, sharing or deployment. Do not rewrite or change visibility during this review. | Owner/security; boundary before V2-01, remediation before public publication/deployment. |
| PR-02 | High | V2-01 expects safe landings and T-07. `portal/login.php` currently sends scoped staff to a generic account page, `auth.php` fences legacy role folders, and `teacher/schedule.php` is contained. Legacy Principal landing queries aggregate across schools. | Specify role-to-safe landing map and new protected T-07 route, including existing isolated preview preservation. Keep old routes contained or out of the new shell. Validate authenticated wrong-role, concealed-record and true 404 behavior. | Claude; contract before V2-01 and independent review before acceptance. |
| PR-03 | High | V2-02, DR-12 and legacy `register_handler.php`, `verify_otp_handler.php`, `resend_otp.php`. Server code accepts 6-byte passwords, requires Student address, stores an OTP value and can return identifiable verification/resend states. | Do not re-skin or expose legacy behavior. Define digest, retry, resend, generic response and retention contract, a single approved password boundary and minimum enrollment fields. Test every unknown, expired, reused and existing-account path. | Claude/Codex; before V2-02 opens routes. |
| PR-04 | Medium | V2-03 row 6 retains approved W-02 copy until V2-11, while row 8 prohibits overclaiming. U-07 and family-recovery affordances span V2-02/11. | Specify an owner-approved interim state for unsupported recovery and registration links/copy. Keep the accepted baseline. A missing backend cannot look successful. | Claude/owner; V2-03 acceptance and V2-11 enablement. |
| PR-05 | High | V2-04 assumes lesson-independent roster, closed-day enforcement and a no-contact indicator before school calendar, roster and preference sources in V2-06/08/09. Current `verified_class_roster` proves an individual reviewed lesson only. | Use authorized reviewed lessons first. Define an independently verified cross-lesson roster projection and explicit unavailable states; assign closure/contact capability to the owning source batch. Never infer from legacy membership. | Claude/Codex; before V2-04 contract sign-off. |
| PR-06 | High | DR-09 detail calls automatic release proposed, V2-09 acceptance expects corrected family marks, and the engineering handoff keeps new-session release unavailable until approved. | Confirm when a finalized/corrected revision becomes visible and how withdrawal/stale release works. Bind release to immutable revision and recheck family links. Align V2-15 timer reset/dedupe to the approved release and correction model. | Owner then Claude; before V2-09, recheck V2-15. |
| PR-07 | High | V2-11 plans reuse of credential-recovery mechanics; current `recoverable_staff()` and privileged-channel attestations are staff-specific. D-044 allows authorized local helpers, while V2-07 adds deactivation. | Define a separate family eligibility/attestation boundary with scoped helpers, active relationship and identity evidence, one-use/expiry, atomic replacement across channels, rate limits, no secrets in audit, and immediate deactivation/session denial. | Claude/Codex; before V2-11. |
| PR-08 | High | DR-25/D-041/D-044, `DECISION_REGISTER.md` document matrix and V2-12. Current generic Administrator record-read grant is intentionally broader than the document-specific rule. | Build one audience + visibility + current scope + release predicate across counts, lists and private download. Keep district and school document authority distinct. Enforce atomic withdrawal/release/version changes, generic missing/denied behavior, and a safe-file validation contract. | Claude/Codex; threat-model review before V2-12. Institution supplies types/retention before real use. |
| PR-09 | High | V2-14 teacher submission and bulk publication are new; `academic_report.php` publishes one report and rechecks grade versions. D-044 demands withholding after grade change. | Bind immutable submission and source version by key; recheck selected versions and scope in one publish transaction. Test changed source between review/publish, rollback on one invalid item and older version retention. | Claude/Codex; before V2-14 publication work. |
| PR-10 | High | V2-15 DR-03/04/05 and D-044-adjacent privacy requirements. Existing notification gateway simulates, and existing conversation/notification UI is incomplete. | Specify an audited, revocable per-view reviewer grant and a persistent idempotency/delivery state machine. Recheck confirmed contacts, preference, assignment and release at send time. Default unset retention or reviewer configuration to no purge/no access. | Claude/Codex; before V2-15. Institution/owner confirm review and retention policies before operational use. |
| PR-11 | Medium | AGENTS handover and roadmap contain ownership/test gates but no required isolated checkout or exclusive migration executor workflow. A dirty baseline exists. | Require named baseline and changed-path list, private/local isolated worktree or an explicitly preserved clean checkout for each batch, one migration writer or separate synthetic schemas, and a reviewer-owned test record pinned to a commit. Record rejected review changes and owner transfer. | Owner and both agents; write the convention before assigning V2-01. |
| PR-12 | Medium | V2-17 says rehearse migrations “and back”; the runner intentionally refuses rollback when authority evidence exists. | Test empty-schema migration down/up separately from evidence-preserving restore and forward remediation. Never remove guards to make a rehearsal pass. Add Safari/VoiceOver, zoom, forced colors and explicit disabled states to final acceptance evidence. | Claude/Codex; V2-17 plan and V2-18 rehearsal. |
| PR-13 | Low | DECISIONS D-041/044 add DR-25 beyond the request's DR-01–24 shorthand. The handoff metadata was available, but named revision and publication status were corroborated by acceptance artifacts only. | Carry DR-25 in the active baseline and pin the recorded version ID and published kit metadata at the first authorized checkpoint. No screen redesign needed. | Claude/Codex; baseline checkpoint. |
| PR-14 | Production dependency | Readiness checklist sections 2–3, DR-02/04/13–19/24. Approved directions exist, institutional facts and operational controls are open. | Obtain signed inputs, legal/retention, named reviewers, hosted safeguards, provider authorization and operational evidence without blocking synthetic development. | Institution/owner and appropriate custodians; V2-16/17/18 as applicable. |
| PR-15 | Version 3.0 | DR-20/22/23 and inventory cross-check. | Keep individual Student messaging, contact forms and additional languages outside V2. Keep documents and family recovery inside V2. | Owner; scope gate for each batch. |

## 11. Final readiness checklist

- [x] Checked branch, closure commit, approved decisions, 60-screen mapping, 18 batches and handoff coverage.
- [x] Checked 24/24 migration checksums, local synthetic configuration and QA identities.
- [x] Reviewed scoped engineering contracts and run targeted verification.
- [ ] Resolve PR-02 and record workspace/publication boundaries from PR-01/11 before the first assignment.
- [ ] Review later batch findings at their checkpoints. Record agreed treatment with owner before authorization where product behavior is affected.
- [ ] Confirm first-batch readiness independently and obtain explicit owner authorization under checklist 1.11–1.12.
- [ ] Obtain institutional evidence and production approval separately.

## 12. First authorized batch

Recommend **V2-01** after PR-02 and the working boundary are confirmed. Start with U-01, a shared safe error surface W-06, and a read-only T-07 on verified synthetic lessons. Reuse normal sign-in, cookie rotation, scoped timetable, shared tokens and preview assets. Keep both fictional pilots as references, and keep unfinished destinations absent from navigation. Require independent negative authorization tests and browser focus/reflow checks for the actual routes before the owner accepts the batch.

## 13. Verdict

**CONDITIONALLY READY — SPECIFIC FINDINGS REQUIRE RESOLUTION.** No technical blocker prevents synthetic development after the first-batch findings and authorization gates are addressed. Public publication, operational acceptance and production remain separate holds. No application code, database migration, Figma design, remote repository settings or deployment changed in this review.
