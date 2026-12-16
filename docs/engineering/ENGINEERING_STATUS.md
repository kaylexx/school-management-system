# Engineering status

**Current checkpoint · D-045.** The owner accepted V2-01 after independent recheck of all three corrections. V2-02 account and shell slices and V2-03 are authorized for local parallel implementation. [Task board](TASKS.md#current-checkpoint)

**2026-12-12 | Codex | Owner review | Planning only**

**Update · 2026-12-15 (V2-01).** The owner authorized Batch V2-01. Claude built it:
- the shared public foundation;
- W-01 Homepage at the site root;
- W-06 Page not found, with a real HTTP 404.

State: **implementation-complete, awaiting independent review by Codex and the owner's acceptance.** Nothing is accepted yet.
- Registration, recovery, Help and the legal pages stay gated, so they are not linked. Ten deviations and exceptions wait for the owner.
- All CLI suites pass, including the new `public_site_test.php` (159 checks).
- No migration, no change to `portal/` or the authentication services, nothing pushed.

[Review package](V2_01_REVIEW_PACKAGE.md). The next batch starts only after review and acceptance.

**Update · 2026-12-14 (D-038 to D-040).** The owner assigned the building of Version 2.0 to Claude and the independent review to Codex, and decided the product rules. The [roadmap](ENGINEERING_DELIVERY_ROADMAP.md) has 18 batches for 60 screens. None is authorized yet, and the building has not started. It stays on hold until the points of the [readiness checklist](READINESS_CHECKLIST.md) are met, beginning with the independent review by Codex ([review package](CODEX_REVIEW_PACKAGE.md), D-042). All 60 screens are approved (D-043). Operational acceptance and production stay open. Where the text below says that ownership waits for the owner, this update applies.

**Status before D-038 · 2026-12-14.** The owner accepted Batch 01B as development-complete for the verified scoped workflows. [Engineering handoff](BATCH_01B_ENGINEERING_HANDOFF.md) is complete. Operational acceptance remains pending, broader product implementation is frozen, implementation ownership awaits the owner, and production deployment is unauthorized. The December 12 assessment below is retained as historical context.

Baltimore Schools 2.0 has a verified synthetic development environment and stronger sign-in and registration. It still lacks the rules that determine which staff member or guardian may access a particular Student's records. Migration 010 stores school authority history. The application cannot yet issue or enforce those grants. The redesign is progressing in Figma and has not been integrated into the application.

The assessment reconciles the original technical, feature, information architecture, database, security and UI audits against the current route inventory, implementation plan, engineering contracts, decision log, task board and checkpoint reports. This is a repository and evidence review. No new behavioral browser run, real-data review or production validation was performed. D-028 controls ownership where older task-board headings disagree. Codex owns engineering. Claude owns design and design handoff. [Original audit](../audit/PROJECT_AUDIT.md) · [Remediation](SECURITY_REMEDIATION_PLAN.md) · [Task board](TASKS.md) · [Decisions](DECISIONS.md) · [Progress](PROGRESS.md)

## Delivered and verified

| Area | Delivered application or engineering capability | Boundary |
| --- | --- | --- |
| Batch 01A, B1-01–06 | Local and web-root isolation rules, separate config and DB access shim, simulated notification gateway, OTP/log redaction, legacy tooling/file-transfer denies and route inventory. Owner accepted 01A. | Production configuration, external secret rotation and repository history remediation remain separate. |
| B1-07 and 010 | Synthetic database, seed and migration tooling. Migrations 001–010 add reconciled columns, indexes, FKs and school authority history. Fixture locking and sequential suites. | 010 applied, rolled back empty and reapplied locally. New authority tables empty. No certification, production migration or live-schema certification. |
| B1-08–09 | Shared authentication/session/role helpers and 27 route integrations at B1-09. Parent profile later added a shared guard and legacy Principal Parent management was blocked. Current static counts are 28 shared, 29 legacy, 19 blocked, 10 public and 6 unclassified. | Guard classification alone cannot prove object ownership or safe subactions. [Guard report](B1_09_GUARD_VERIFICATION.md) |
| B1-10 | Local sign-in jQuery, generic feedback, modern and legacy password verification, conditional hash upgrades and session rotation. | Legacy unverified MD5 compatibility remains temporary. Browser idle expiry remains unverified. [Login verification](B1_10_LOGIN_VERIFICATION.md) |
| B1-11 | Parent/Student-only signup, fresh Student records, modern hashes, email verification, pending relationship intake. | School 1 defaults do not certify enrollment. Unmatched claims are discarded with generic public feedback. [Registration verification](B1_11_REGISTRATION_VERIFICATION.md) |
| B1-12 containment | Parent self-profile without child disclosure, legacy Principal Parents route blocked and Student deletion disabled to protect linked records. | Approval, rejection, reconciliation, revocation and Parent resource checks remain incomplete. [Prerequisites](B1_12_PREREQUISITES.md) |
| Functional evidence | Baseline covered guarded Admin and selected Principal pages. It recorded 22 pass, 6 fail, 3 blocked, 2 skipped. Later login checks addressed A01/A03. Migration 010 checkpoint passed 336 checks including rollback refusal, with two weekday-only skips. | The baseline exposed Principal sidebar and asset defects. No all-portal authenticated end-to-end baseline or production release trial. [Browser baseline](AUTHENTICATED_BROWSER_BASELINE.md) · [010 verification](MIGRATION_010_VERIFICATION.md) |

The original audit, C-04 proposals, staff activation proposal, historical access proposal and Figma handoff work are planning or design outputs. They add evidence and requirements. No product functionality is counted from them.

## Current work and dependencies

| Work | State | Exact dependency or remaining work |
| --- | --- | --- |
| Scoped school authority and enrollment | Partial | The model is installed. Needs a verified organizational scope source and a restricted assignment/certification path, authorized enrollment evidence, explicit placement writes and safe reconciliation. Nobody certifies by role/default alone. |
| B1-12 Parent links | Intake delivered, decision workflow blocked | Needs the authority path, guardian evidence rules implemented in the workflow, legacy link reconciliation and per-child authorization before staff decisions are enabled. Retain containment. |
| B1-13 password writers | Not started, held | Batch approval covering Principal profile and Admin provisioning. Approve how new provisioned credentials work without granting verification or creating a new lockout. |
| Batch 01B closure | Blocked | Complete the above and run synthetic integration including authorization, rollback, absence/grade regressions where safely exposed, and authenticated browser tests. Browser-expiry and logout coverage still needed for the routes opened by the batch. |
| Pilot data correctness | Partial legacy, redesigned pilots not started | Confirm T-O-11 business definitions, C-01–08 and UD-01/02, while honoring D-030. Attendance needs a scoped roster, upsert/retry semantics and provenance. Dashboard needs scoped, defined aggregates and fixes CD-01–05 where applicable. |
| Wider backend remediation | Not started or partial as above | Release-scope C-04, remaining guard migration, per-action CSRF, staff activation/recovery, rate limits, OTP controls, webhook verification, safe errors and production log/audit policy. External notifications stay simulated locally. |
| Design integration | Design work active, app integration not started | Phases 0–2 accepted; Phase 3 delivered for review per task board. Approved token-to-code, component mapping, screen states and breakpoints, then build authorized portal slices. Provisional navigation requires design sign-off. |
| Test infrastructure | Partial | Existing PHP/CGI and Playwright available. Optional runner/tool installation T-O-08 needs approval. Dedicated databases for concurrent workers and staging remain future. Sequential fixture lock is interim. |
| Production readiness | Not started as a release | Owner T-O-01/04/09 for credential and repository decisions, approved schema metadata or data provenance, deployment target, staging, migration/recovery rehearsal and authorization gates. No production access requested or implied. |

## Legacy functionality and debt

| Entry point | Existing utility and evidence limits |
| --- | --- |
| Public and authentication | Local site/sign-in accessible. Public Parent/Student signup and verification tested via HTTP. Complete interactive registration, recovery, legacy link redemption and staff-provisioned activation remain unverified or incomplete. |
| Administrator | Guarded landing, School navigation, aggregate and sign-out verified. Legacy schools/users and catalog tools exist. Asset paths, dashboard values, safe scoped provisioning and mutating workflow validation remain. Legacy file upload/download is blocked. |
| Principal | Five reviewed pages rendered in browser. Main landing remains legacy and school/district totals are not enforced. School roster, analytics, attendance, reports, communication and administration exist in varying states. Principal Parents management and Student deletion are intentionally unavailable. Other staff mutations and reports need testing before exposure. |
| Teacher | Source shows timetable, roster, attendance, grade entry and SMS reply operations. Authenticated workflow still gated. Attendance has retry/duplicate and roster scope defects; assignment creation is missing and reports/profile contain placeholders. |
| Student | Source shows own grade, attendance, course and assignment views. Timetable includes sample logic. Authenticated journey and per-record authorization are unverified. |
| Parent | Own profile contained and tested. Child grade/attendance/schedule and other legacy views exist, but legacy projections are not sufficient proof of guardianship and portal-wide record enforcement remains unverified. Documents/messages contain placeholders. Old registration route remains unclassified. |
| Infrastructure | Local-only runtime, simulation and storage blocks hold for measured cases. Remaining debt includes localizing CDN assets, Bootstrap/AdminLTE version seams, chart compatibility, duplication, hard-coded UI data, legacy include/logout classification and responsive/accessibility coverage. |

## Priority and release risk

- **P0.** Fix or contain cross-school/district, roster and child access, guards and CSRF before enabling affected actions. Protect critical login/OTP and session flows, production activation, webhook authenticity, notification recipient authority and safe audit logs. Resolve exposed-secret rotation, personal data in repository/history and deployment isolation with the owner. Cover attendance writes that can duplicate records/notifications before enabling the pilot.
- **P1.** Close eligible password writers and registration/Parent workflow contracts, fix enrollment/scheduling and report data, deliver design system integration, responsive accessibility and redesigned essential journeys across all five portals. Verify every enabled feature with negative and positive tests.
- **P2.** Broader cleanup of unused UI, noncritical legacy code, expanded visual baselines and test-worker parallelization. Move any accessibility, dependency or performance issue into the earlier milestone if it blocks an agreed core journey.
- **P3.** Optional new analytics, speculative communication/document features and cosmetic expansion. Placeholders require an explicit scope decision before they become deliverables.

[Batch 01B completion plan](BATCH_01B_COMPLETION_PLAN.md) · [Delivery roadmap](ENGINEERING_DELIVERY_ROADMAP.md)
