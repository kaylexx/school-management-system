# Progress Log: Baltimore Schools 2.0

Reverse-chronological. Each agent appends its own entries, marked **[Claude]** or **[Codex]**. Keep entries factual: what changed, what was verified, what is blocked.

---

## 2026-12-15: V2-06 academic setup review checkpoint [Codex]

- Committed scoped school details and contacts, grading approval and exceptions, school years and terms, calendar exceptions, grade and class workflows, and A-07 review corrections at `03233ba`. Migrations 029–030 are branch-local and applied only to the shared synthetic database under the common lock.
- Browser-tested the school contact, year, term, grade, class and scale workflows plus revised A-07 search, filters and dialogs. Captured desktop and mobile evidence. Academic setup 18/18, subjects 9/9, route guards 174/174, auth 23/23 and dataset 41/41 passed. Confirmed school establishment, personnel assignment and official institutional and public publication inputs remain gated. No implementation was merged.

## 2026-12-15: Foundation closure and Administrator Subjects [Codex]

- Integrated the reviewed public website and shared shell in `cab790e` and reviewed authentication in `da8c4d5`. Kept both agents' decisions and progress and reconciled the shared task checkpoint. At `f523bce` the integrated public suite passed 345/345. Shell 142/142, nine account view states, account 32/32, dataset 41/41 and route guards 163/163 passed. All five synthetic roles signed in against the integration site. Claude retains the final combined browser and Figma comparison.
- Began V2-06 with A-07. The scoped subject catalogue supports add, edit and archive with audit history, verified school boundaries and no teacher assignment. Migration 028 was applied under the shared lock. The first slice is separate from the integration branch. A-03, A-05 and A-06 remain in the batch.

## 2026-12-15: Final account correction handoff [Codex]

- Committed A1/A2/R7 corrections as `466d3f0`. The U-05 configuration dependency is explicit. Printed Student references retain alphanumeric text and leading zeros in pending intake. The owner-approved Student phone omission is D-047.
- The combined scratch preview passed all nine view-state render cases, the Parent registration-to-verification journey and protected sign-out. Account 32/32, dataset 41/41, auth 23/23 and route guards 163/163 passed. The earlier 40/41 result came from a missing Git context in the scratch export. Claude's focused recheck remains the gate for the authorized integration.

## 2026-12-15: Foundation integration authorization and gate check [Codex]

- The owner authorized local integration once blocking independent findings are closed. Pinned the shell/public revision at `7a66193` and the account corrections at `9fe93b9`. The shared `BS2_ROUTES` registry controls public and account availability. U-05 uses `portal/verify_otp.php` for the pending browser flow, with direct public entry gated pending an approved resume flow. Account renderers use the shared form components.
- Confirmed the original independent account review covers `bb48dff`. No focused independent verdict for `9fe93b9` was present in the available repository refs or Claude worktree. Integration is held at that gate. A read-only merge preview identified overlapping task and progress documentation. The Claude preview still returned the homepage and Help, a genuine 404, and a 403 for private contact configuration. The standalone Codex sign-in returned 503 because the shell is on the other branch.

## 2026-12-15: V2-02 account corrections and shell recheck [Codex]

- Committed account corrections as `9fe93b9`. Verified the six CSRF boundaries and minimal synthetic registration. Account challenge 28/28, dataset 41/41, auth 23/23, login 12/12 and route guards 163/163. Migration 026 applied under the common fixture lock.
- Independently verified shell correction `7a66193`. Browser checks passed for same-origin submission, bad-token denial, continued public and outside-origin CSP boundaries and shared form controls. Claude account recheck and approved integration remain pending. [Shell correction recheck](V2_SHELL_AND_PUBLIC_INDEPENDENT_REVIEW.md#correction-recheck-at-7a66193)

## 2026-12-15: Shared shell and V2-03 independent review [Codex]

- Shell suite 126/126. Sampled Chromium and all seven CLI renderer compositions passed structural checks. Changes requested because the shell CSP blocked real same-origin account fetch requests in Chromium.
- V2-03 suite 344/344, independent Apache probes on port 8081, and production and non-loopback denial cases passed. Recommend acceptance of the local public slice subject to owner copy confirmation and the reviewed shell dependency. [Review](V2_SHELL_AND_PUBLIC_INDEPENDENT_REVIEW.md)

## 2026-12-15: V2-02 account implementation checkpoint [Codex]

- Recorded V2-01 owner acceptance and synchronized both worktrees to `5043790`. Verified the two separate loopback previews and their Apache private-path guards.
- Committed the Codex account slice as `bb48dff` on `v2/codex/02-accounts`, including its review package. Migration 025 was applied only to `baltimoreschool_dev` under the fixture lock. Focused account, auth and route checks passed. The agreed shell dependency and integrated visual review remain open.

## 2026-12-15: V2-01 correction verification and parallel release preparation [Codex]

- Verified Claude's `c8e692c` corrections. Public-site suite 169/169, five focused baseline suites passed, and fresh browser checks verified the 44 px targets and responsive text contrast. Recommend owner acceptance. [Independent recheck](V2_01_INDEPENDENT_REVIEW.md#final-correction-recheck)
- Confirmed the shared shell boundary and resolved CSRF, display labels and account entry paths. Recorded release scope, exclusive ownership, serialized synthetic database use and the per-worktree preview procedure. Both worktrees advance after owner acceptance. [Shell interface](V2_SHARED_SHELL_INTERFACE.md) · [Parallel workflow](V2_PARALLEL_IMPLEMENTATION_PLAN.md)

## 2026-12-12: B1-09 Admin and Principal guard integration [Codex]

- Added early server-side guards to 22 Admin routes and five Principal pages, including three mixed action branches. Admin layout includes are web-denied directly. Public ingress was classified without reclassifying it as secure.
- Synthetic CGI route suite 163/163. Anonymous Apache spot checks passed, changed PHP lint passed, authentication 23/23, gateway 30/30, synthetic dataset 41/41 applicable. No authenticated browser session was opened. [Inventory and limits](B1_09_GUARD_VERIFICATION.md)
- The owner approved C-04 as the target policy. No district, school, resource or schema changes were made. [Separate implementation proposal](C04_RESOURCE_AUTHORIZATION_PROPOSAL.md)

---

## 2026-12-12: B1-08 shared authentication library [Codex]

- Added `portal/lib/auth.php` and an isolated XAMPP CGI fixture suite in `tests/cli/auth_test.php`. The suite does not open application routes or connect to a database. Both files passed PHP lint. Authentication suite 23/23, notification suite 30/30, synthetic dataset checks 41/41 on Saturday. Two weekday-only checks did not run. All nine migrations are applied.
- T-O-12 is complete per the task board. The dev database has 147 synthetic accounts and 10,012 attendance rows. The private fixture configuration and account list were verified by presence/status only during takeover review.
- Separated the unauthenticated baseline prerequisite from the gated authenticated baseline. B1-09 and B1-10 remain gated. No existing portal or Figma files were modified.
- C-04 remains proposed. [B1-08 implementation and C-04 assessment](B1_08_AUTHORIZATION_REVIEW.md)

---

## 2026-12-12: Design System V2, Phase 0 (setup, ownership, library file, baselines) [Claude]

**Changed.** Design system and coordination docs only. No application code, database, environment configuration or safeguards were modified. Nothing was committed or pushed.

- **Figma (Website team, drafts):**
  - Created "Baltimore Schools — Design System" (`ztCormP5f8byyaVkJV1GZ2`) with 14 pages (00–12, 99), each with a scope and status header.
  - Created "Baltimore Schools — Explorations" (`slfX6SL63d5vlhXxdUfokS`) with Codex, Claude and Archive pages.
  - The product file `jyGwpHE6PT3YMphxNM8x0o` was read only and not modified.
- **New `docs/design-system/`:** README (files, pages, governance, component requests, owner actions), PHASE_1_PLAN, CODEX_HANDOFF, BASELINES, ATTENDANCE_SCOPE_FINDINGS, CHANGELOG (CR-01…CR-08 proposed, none applied).
- **New `tools/design/png_diff.mjs`:** dependency-free PNG pixel comparison (delta 8, 0.1%).
- **Updated:**
  - AGENTS.md (roles per D-022, Figma files, doc map, handoff protocol);
  - CLAUDE.md (current phase, design boundaries);
  - DECISIONS.md (appended D-021…D-027);
  - TASKS.md (T-O-13, T-O-14, T-DS-00…08, a Codex coordination note; Codex rows not edited);
  - my own proposal (revision 2: ten refinements, three files, revised migration) and a note in my UI_UX_AUDIT ("excused" was a proposal only).

**Verified.**
- Fresh exports of the 11 approved frames are byte-identical (sha256) to Codex's PNGs in `docs/design/design-system-v1/`, which are now the baselines.
- `png_diff.mjs` was tested on identical files, a re-encoded file, a size mismatch and a 5,000-pixel mutation.
- A usage census found that the approved frames bind 27 V1 semantic and 14 V1 primitive variables, **21 "Reference exploration" variables**, 18 exploration text styles, and 279 unbound strokes. The exploration collections are frozen until Phase 6.
- D-E research: Excused does not exist anywhere in attendance. Mark all present, Reset, search and the SMS indicator exist in legacy but are missing from the pilot.

**Assumptions / limits.**
- The product file's real title cannot be read through the plugin API.
- Renaming files, creating projects, publishing and saving named versions are owner actions (T-O-13).

**Blocked.** Phase 1 waits for owner approval (T-O-14).

---

## 2026-12-11: Independent design and design system audit (owner-requested, separate from engineering batches) [Claude]

**Changed.** Design only. No application code, database, environment configuration or safeguards were modified, and nothing was committed.
- Added [CLAUDE_DESIGN_AUDIT.md](../design/CLAUDE_DESIGN_AUDIT.md).
- Added [DESIGN_SYSTEM_ARCHITECTURE_PROPOSAL.md](../design/DESIGN_SYSTEM_ARCHITECTURE_PROPOSAL.md).
- Added 11 previews in `docs/design/claude-exploration/`.
- These are new files only. No Codex document was edited.

**Figma.** Created the isolated page *Design System — Claude Exploration* (`47:2`). It holds:
- 4 collections prefixed "Claude POC /", with 145 variables;
- 14 text styles and 5 effect styles;
- 8 component sets with 71 variants;
- 20 standalone components.

**Verified after the build.** These are all unchanged:
- Codex's 159 component nodes;
- the V1 variable counts (132 / 105 / 19);
- the 125 Codex text styles;
- the sizes of the eight pilot frames.

No POC component is instanced outside the POC page.

**Waiting on owner:**
- review of the audit and POC;
- the ownership decision;
- decisions D-A to D-F in the proposal (§16).

The full rebuild has not started. Engineering next steps are unchanged: B1-08/B1-09, then T-O-11, plus the outstanding T-O-01, T-O-04 and T-O-09.

## 2026-12-11: B1-07 dev database + design contracts [Claude]

**Changed (working tree only; nothing committed; only `baltimoreschool_dev` was touched):**
- New: `database/migrate.php` (dev-only runner: status/up/down/seed/fresh, checksums), `database/migrations/001…009`, `database/seeds/seed_dev.php`, `database/README.md`.
- New: `tools/sql_schema_check.php` (prepares every SQL string found in `portal/` against the dev DB, executes nothing), `tests/cli/dev_dataset_test.php`.
- New: [DESIGN_ENGINEERING_CONTRACTS](DESIGN_ENGINEERING_CONTRACTS.md).
- `portal/lib/config.php` and `db.php`: school timezone America/New_York for PHP and the SQL session (D-019, proposed). `config/app.example.php` gains `app.timezone`.
- `.gitignore`: adds `.playwright-mcp/`.

**Verified:**
- Migrations up → down 9 → up all succeed.
- Schema check: 268/272 statements prepare; the remaining 4 are code defects CD-01…03.
- Dataset test: 43/43.
- Gateway test: 30/30 after the timezone change.
- HTTP: `database/`, `storage/`, `tests/`, `tools/`, `.playwright-mcp/` and `config/app.local.php` all return 403.
- Unauthenticated browser baseline: sign-in, parent registration and student enrolment load with no console errors; an anonymous visit to `principal/index.php` redirects to sign-in.

**Found:**
- With data present, admin pages and 5 principal pages render to anonymous local visitors (200), so B1-08/B1-09 are next.
- Code defects CD-01…05.
- Schema-model conflict UD-01; attendance duplicate policy UD-02.
- 8 design/contract conflicts (C-01…C-08) for owner review.
- `parent/index.php` writes student names to the error log (privacy; T-E-15).

**Seeding:** run once with a random throwaway password for verification; the owner sets `dev.seed_password` and re-seeds (T-O-12).

**Outstanding owner items:** T-O-01 (Twilio rotation), T-O-04 (hosted DB password rotation, then delete the backup), T-O-09 (git-history remediation), T-O-11 (decisions), T-O-12 (seed password).

## 2026-12-11: Dev environment verified (owner-guided) [Claude]

- Firewall: the 8 inbound Public-profile allow rules (Apache HTTP Server, httpd.exe, mysqld, mysqld.exe) were disabled by the owner. Verified: none remain enabled for XAMPP programs or for ports 80/443/3306.
- MariaDB: the owner enabled `bind-address="127.0.0.1"`. Verified: 3306 listens on 127.0.0.1 only; the LAN address is refused. Apache still listens on all interfaces (an optional change, deferred).
- LAN test by the owner from a phone: `/pgcps/`, `/` and `/phpmyadmin/` all failed to load.
- The owner created the `bs_dev` account (localhost) and an empty `baltimoreschool_dev`; a placeholder password was used first and then replaced. Grants were verified: ALL on `baltimoreschool_dev` only.
- `config/app.local.php` was created from the template: git-ignored, 403 over HTTP. Its contents were never read into the conversation.
- `tools/db_check.php`: connected to `baltimoreschool_dev`, MariaDB 10.4.32, env local, 0 tables. Notifications are simulated.
- A CLI check of simulated SMS and email (synthetic recipients only): `simulated=true`, SIM- ids, 0 real transport calls. The log shows a masked recipient, `body: null`, `delivery: simulated`.
- Notes:
  - `bs_dev` can also see MariaDB's default `test` database, through the server-wide default grant. This is harmless and left as is.
  - PHP's timezone setting differs from Windows (log times are +01:00).

**Outcome:** DB-dependent Batch 01B work may begin (D-018). Outstanding owner items: T-O-01 (Twilio rotation), T-O-04 (hosted DB password rotation, then delete the backup), T-O-09 (git-history remediation).

## 2026-12-11: Batch 01A, isolation and safeguards [Claude]

**Changed (code and configuration in the working tree only; nothing committed; no database touched):**
- New: `.htaccess` (local-only access and a deny-list), `config/app.example.php`, `portal/lib/config.php`, `portal/lib/db.php`, `portal/lib/notify.php`, `tools/check_guards.php`, `tools/db_check.php`, `tests/cli/notify_gateway_test.php` and its fixture.
- `essentials/config.php` is now a credential-free shim. The original was moved out of the web root and the repo (D-017).
- `.gitignore` now ignores the local config and `storage/`.
- SMS and email go through the gateway: `sms_functions.php`, `attendance.php`, `auto_absence.php`, `messages.php`, `resend_otp.php`, `register_handler.php`.
- OTP leaks and personal data were removed from responses and logs: `resend_otp.php`, `register_handler.php`, `verify_otp_handler.php`, `handle_sms_replies.php`.

**Verified:**
- `php -l` (XAMPP 8.2) passes on all changed and new PHP files.
- Local HTTP matrix: 35/35 as expected. `.git`, the SQL export, docs, config, lib, tools, tests, vendor and the dev endpoints return 403; the public pages and assets return 200.
- Without `app.local.php`, pages return a generic 503 that leaks no details; the reason goes to the server log only.
- Gateway tests: 30/30 pass.
  - SMS and email are simulated and masked.
  - No bodies or codes are logged.
  - Live delivery cannot run in local mode.
  - The DB guard refuses `baltimoreschool`.
  - No direct `mail()`, cURL or Twilio calls remain outside the gateway.
- The guard inventory lists 48 unguarded files. This is expected until Batch 01B.
- A secret-pattern scan of the working tree found 0 hits.

**Not verified:**
- Denial of LAN clients (needs another device).
- A DB connection, which needs T-O-02 and T-O-03.
- Whether Apache can write to `storage/logs`.
- Browser flows, which need the dev DB.

**Blocked / waiting on owner:** T-O-02, T-O-03, T-O-04 (rotation, then delete the backup), T-O-05/06, T-O-07 (Batch 01B, D-012, D-013).

## 2026-12-11: Engineering foundation planning [Claude]

**Changed (documentation only; no application code, database or system configuration was modified, and nothing was committed):**
- Added [LOCAL_ENVIRONMENT_PLAN](LOCAL_ENVIRONMENT_PLAN.md), [IMPLEMENTATION_BATCH_01](IMPLEMENTATION_BATCH_01.md), [TESTING_TOOLS_PROPOSAL](TESTING_TOOLS_PROPOSAL.md), [TASKS](TASKS.md), [DECISIONS](DECISIONS.md), this log, [AGENTS.md](../../AGENTS.md) and [CLAUDE.md](../../CLAUDE.md).
- Updated [SECURITY_AND_ENVIRONMENT_AUDIT](../audit/SECURITY_AND_ENVIRONMENT_AUDIT.md) with **SEC-33 (Critical)** and the environment facts below.

**Verified (read-only inspection; local HTTP checks recorded status codes or string matches only):**
- The web application **cannot connect to the database**: the credentials in `essentials/config.php` are rejected from both the CLI and Apache.
- `/pgcps/.git/`, `/pgcps/portal/baltimoreschool.sql` and `/pgcps/docs/` are served over HTTP (200).
- Windows Firewall has inbound allow rules for `httpd.exe`/`mysqld.exe` (remote *Any*, Public profile); both services listen on all interfaces.
- MariaDB `sql_mode` is non-strict (`my.ini`).
- No other sites besides the XAMPP defaults live in `htdocs`; no virtual hosts.
- `AllowOverride All` + `mod_authz_host`/`mod_rewrite`/`mod_headers` are available, so project-level `.htaccess` isolation works without system changes.
- `mail()` cannot deliver (no SMTP listener); Twilio constants are placeholders in the working tree.
- Tooling: Node 22/npm 11 present; Composer absent; XAMPP PHP 8.2.12 (a PHP 8.4 on PATH must not be used for tests).

**Blocked / waiting on owner:** T-O-02 (DB user), T-O-03 (local config), T-O-04, T-O-07 (Batch 01 approval), T-O-05/06 (isolation), T-O-01 (Twilio rotation).

**Permission boundary noted:** connecting with the local DB administrator account was declined by policy on 2026-12-11. It will not be retried; the plan uses an owner-created, least-privilege dev account instead.

## 2026-12-11: Technical audit [Claude]

- Produced the seven audit documents in [docs/audit](../audit/) and [SECURITY_REMEDIATION_PLAN](SECURITY_REMEDIATION_PLAN.md).
- Corrected the SQL-export table count (25, not 24).

## 2026-12-12: Authenticated browser baseline [Codex]

- Recorded owner approval of B1-09 and completed the gated Playwright baseline against the synthetic local environment. Results were 22 pass, 6 fail, 3 blocked and 2 skipped.
- Published the [baseline report](AUTHENTICATED_BROWSER_BASELINE.md), sanitized screenshots, six remaining route classifications and the migration assessment for 31 legacy guards.
- Recorded CDN-dependent rendering and navigation, invalid-credential feedback, and existing Admin/Principal defects. C-04 resource-level guarantees remain separate. B1-10 awaits owner authorization.

## 2026-12-12: Design System Phase 1 Foundations delivered [Claude]

- Built the foundations in the library file (`ztCormP5f8byyaVkJV1GZ2`): 254 variables in 5 collections (Primitives, Semantic, Density with Comfortable and Compact, Layout with Desktop XL / Desktop / Tablet / Mobile, Component), 22 text styles, 7 effect styles, 4 grid styles, 1 gradient style, 17 icon components and a documentation kit. Added 16 boards (1.0–1.10b, 2.0, 11.0, 12.0, 99.0) and rebound all 14 page headers to variables.
- Validation: value parity of 279 V1 and approved-exploration values with 0 mismatches and 0 unmapped; design lint clean apart from documented exceptions; responsive overflow check passed at 1440, 1280, 768, 390 and 320 px; 46 contrast pairs with 0 fails; pixel regression 11 of 11 baselines `IDENTICAL`. The product file was only read.
- Handoff for Codex: `docs/design-system/tokens/bs2-tokens.css` and `.json` (input to T-E-30), plus `migration/v1-to-library.md`. Proposed tokens P1-01 to P1-04 are marked and must not ship before approval. CR-08 is still an approved design, not an implemented contract.
- Finding: the approved frames contain 166 unbound icon strokes with token-equal colours, in two stroke families (1.65 and 1.70). This was added to CR-07 for an owner decision.
- Stopped at the Phase 1 review checkpoint. The Phase 2 plan is proposed in [PHASE_2_PLAN.md](../design-system/PHASE_2_PLAN.md).

## 2026-12-12: B1-10 login hardening [Codex]

- Implemented same-origin jQuery and generic accessible sign-in feedback, row-locked credential revalidation and conditional upgrades, and shared session rotation.
- Verified 19/19 local browser checks, 12/12 login fixtures, 23/23 auth, 163/163 guards, 41/41 applicable dataset assertions and 30/30 notification checks.
- Preserved unverified legacy MD5 access to avoid a new lockout. Verified status is required for newly supported modern hashes. Recorded the remaining activation, browser idle-expiry and abuse-prevention work in the [verification report](B1_10_LOGIN_VERIFICATION.md). B1-11 awaits owner approval.

## 2026-12-12: B1-10 acceptance and B1-11 registration rules [Codex]

- Recorded owner acceptance of B1-10 and retained temporary legacy verification compatibility. Added an [activation and migration proposal](ACCOUNT_ACTIVATION_PROPOSAL.md) with removal criteria.
- Implemented public Parent/Student registration, modern password storage, new Student IDs and transactional pending Parent request intake. Hardened the public verification boundary and preserved simulated delivery. No schema change.
- Published [B1-11 verification and the B1-12 proposal](B1_11_REGISTRATION_VERIFICATION.md). Added production-readiness tasks and separated B1-12 approval from registration intake. B1-12 remains blocked pending owner authorization.

## 2026-12-12: B1-11 acceptance and B1-12 authority checkpoint [Codex]

- Recorded B1-11 owner approval and confirmed that unmatched claims are not retained. Added generic school assistance to the Parent registration response.
- Blocked B1-12 approval actions on authoritative school assignment and Student placement, plus an existing Parent profile disclosure and legacy link mutations. Published the [prerequisite proposal and lifecycle](B1_12_PARENT_LINK_CHECKPOINT.md). No schema changes or decisions enabled.
- Passed 312 final regression and read-only projection checks. Reproduced the parallel dataset failure using one committed synthetic unverified account and confirmed the suite passes after cleanup. Final fixture suites ran sequentially.

## 2026-12-12: Design System Phase 2 Core Components and Navigation delivered [Claude]

- Recorded the Phase 1 approval (D-031). Built 33 components (224 variants, 121 properties) in the library file, with 15 boards and the CR-06 proposal. The library now has 324 variables; no approved value changed.
- Validation: lint found 0 unbound paints and 0 unbound spacing values. The Principal sidebar and top bar rebuilt from components are pixel-identical to the approved frames. The Teacher field row differs by 0.1176% (limit 0.1%), only inside its three icons (CR-07). All 11 approved frames are still `IDENTICAL`. The product file was only read.
- For Codex (T-E-30): the Phase 1 `bs2-tokens.css` had an invalid focus-ring shadow and a Compact density that did not reach component tokens. Use the regenerated file. The element, state and accessibility contract is in [COMPONENT_API.md](../design-system/COMPONENT_API.md). Nothing was implemented in the application.
- Keyboard, focus movement and screen-reader behaviour are specified but need testing in code.
- Stopped at the Phase 2 review checkpoint. Phase 3 is proposed in [PHASE_3_PROPOSAL.md](../design-system/PHASE_3_PROPOSAL.md).

## 2026-12-12: B1-12 prerequisite containment [Codex]

- Audited synthetic Principal and Student school fields, identified the provenance gap, and proposed exact DDL and reconciliation without applying a migration or inferring assignments.
- Contained the Parent profile disclosure, legacy Principal Parent route and Student deletion cascade. The Parent self-profile remains available. Verified 16/16 local HTTP checks.
- Added a shared fixture lock, verified process contention, and passed all 301 applicable regressions. Approval and rejection remain gated. See the [prerequisite report](B1_12_PREREQUISITES.md).

## 2026-12-12: School authority migration approval checkpoint [Codex]

- Recorded acceptance of legacy containment and interim fixture isolation. Prepared [migration 010 review](SCHOOL_AUTHORITY_MIGRATION_REVIEW.md) with constrained authority periods, evidence reconciliation, transfers, rollback and test gates.
- Passed 124 sequential regression checks and one static parser check. Two weekday-only checks skipped. SQL remains outside the runner and unapplied. B1-12 decisions and B1-13 stay gated.

## 2026-12-12: Migration 010 school authority [Codex]

- Applied, rolled back and reapplied 010 in synthetic development. Verified restrictive FK rules, unique open periods, eight preserved existing-table checksums and refusal to roll back populated authority history. No backfill.
- Added conflict, expiry, concurrent insert, transfer integrity and preservation fixtures. Published the [verification](MIGRATION_010_VERIFICATION.md) and [separate C-04 historical record and transfer proposal](C04_HISTORICAL_RECORD_ACCESS_PROPOSAL.md). Legacy containment stays active. Scoped certification, B1-12 decisions and B1-13 remain gated.

## 2026-12-12: Design System Phase 3 Data Display, Feedback and Form Patterns delivered [Claude]

- Recorded the Phase 2 approval (D-032). Added 36 components (123 variants), 52 variables and 19 icons, and applied the D-032 refinements to navigation, avatars, tabs and buttons. The library has 69 components and 376 variables; no earlier variable changed value.
- Validation: all 11 approved frames are `IDENTICAL`. Seven of ten rebuilt areas pass the 0.1% limit. Two metric cards and the saved alert differ in one icon detail each and are raised as CR-09 and CR-10. The product file was only read.
- For Codex (T-E-30): use the 3.0.0 token files. They keep the focus-ring and Compact density corrections. New contracts for tables, charts, feedback, dialogs and forms are in [COMPONENT_API.md](../design-system/COMPONENT_API.md). Nothing was implemented in the application.
- Keyboard, focus and screen-reader behaviour is specified but needs testing in code.
- Stopped at the Phase 3 review checkpoint. See the [report](../design-system/PHASE_3_REPORT.md) and the [Phase 4 proposal](../design-system/PHASE_4_PROPOSAL.md).

## 2026-12-12: Batch 01B scoped vertical slice [Codex]

- Applied 011–013 in synthetic development. Added explicit school grant consumption, Principal and Student certification, independently verified Parent-link decisions and a scoped current Student summary. Implemented two-school placement transfer and preserved the Parent relationship across transfer.
- Added scoped Principal invitation and activation, reissue, and current-password protection. Legacy default Admin writer and historically unscoped Parent routes remain contained.
- Published the [scoped implementation and AI-assisted execution roadmap](BATCH_01B_SCOPED_EXECUTION.md) with test evidence, unresolved release requirements and an isolated approved-token controls preview. No production deployment or real notifications.

## 2026-12-12: Design System Phase 3 closeout and Phase 4 school-specific components delivered [Claude]

- Recorded the Phase 3 approval (D-033), applied the approved Teacher navigation and published the [navigation matrix](../design-system/NAVIGATION_INVENTORY.md). Phase 3 design files are in local commit `9acd4e0`; nothing was pushed.
- Added 14 components (90 variants) and 18 variables for attendance, grades, timetable, people and messages. The library has 83 components and 394 variables; no earlier variable changed value. Token files are 4.0.0.
- Validation: all 11 approved frames are `IDENTICAL`. The rebuilt Teacher roster is above the 0.1% limit at all three widths (icons, status label, 1 px of padding) and is raised as CR-11. The product file was only read.
- For Codex: new findings G-1 to G-4, S-1 to S-3, M-1 to M-5, R-1 and R-2 are in the [Phase 4 report](../design-system/PHASE_4_REPORT.md#depends-on-codex). The most important is M-5: the Principal message and absence-notification actions report success but send and store nothing (found by reading code).
- What can be built now, and after each approval, is in the [design roadmap](../design-system/DESIGN_ROADMAP.md). Nothing was implemented in the application. Keyboard, screen-reader and zoom behaviour still needs testing in code.
- Stopped at the Phase 4 review checkpoint. These files are not committed.

## 2026-12-12: Batch 01B organization, recovery and frontend foundation [Codex]

- Recorded owner acceptance of the scoped prior implementation and controls preview. Applied 014/015 in isolated development. Added audited organizational delegation and school-grant issuance/revocation.
- Added verified Principal recovery, scoped session invalidation and a guarded Parent current-summary HTML view. Historical routes stay contained.
- Built and verified a local responsive foundation against the approved Phase 1–3 handoff. Published [continuation, preview URLs and Principal pilot gates](BATCH_01B_CONTINUATION.md). Batch 01B remains open.

## 2026-12-12: Batch 01B historical attendance and Dashboard pilot [Codex]

- Applied migrations 016 and 017 in synthetic development. Added audited historical attendance release enforcement and independently attested recovery channels for existing staff.
- Built the isolated Refined V2 Principal Dashboard with approved tokens and Figma icons. The pilot uses fixed fictional data.
- See the [Batch checkpoint](BATCH_01B_CLOSEOUT_PILOT.md) for evidence, metric contracts and the remaining release gates.

## 2026-12-12: Batch 01B session hardening and Principal refinement [Codex]

- Migrated reachable legacy role guards and logout to shared session handling. Verified recovery invalidation on the former legacy Principal landing page. Contained the unscoped Principal Student and Teacher directories and removed their fixed-password account creation branches.
- Corrected false Principal notification success states, added a scoped reporting boundary and tested the attendance metric calculation. The runtime endpoint withholds aggregates while UD-01/02 remain unresolved.
- Refined the isolated Principal pilot with local approved fonts and exported icons. See the [acceptance checkpoint](BATCH_01B_FINAL_IMPLEMENTATION.md) for screenshots, tests and remaining gates.

## 2026-12-12: Batch 01B credential and record authorization implementation [Codex]

- Applied migrations 018–021 in synthetic development for staff credential authority, Administrator and Teacher read grants, reviewed attendance reporting and historical grade publication.
- Added account-specific activation and assisted recovery, a verified Student directory, scoped grade reads and reviewed-period aggregates. The Principal pilot remains fictional and separate from portal integration.
- Recorded [consolidated acceptance](BATCH_01B_CONSOLIDATED_CHECKPOINT.md) and separated actual notification delivery into T-E-38. Existing contained routes remain gated.

## 2026-12-12: Design System Phase 5, page templates and Principal design QA [Claude]

- Phase 4 is approved (D-034) and in local commit `fdf778a`; nothing was pushed.
- Built 11 page templates (75 frames), 2 components (Page header, Page shell) and boards 9.1 and 9.2 in the library file. Added 2 variables (396 in total). Token files are 5.0.0; no earlier variable changed value.
- Corrected the library's mobile top bar and phone page title to match the approved screens.
- Validation: all 11 approved frames are `IDENTICAL`. Keyboard, screen-reader and zoom behaviour is specified, not tested.
- Grading scales, shared rooms and messaging from D-034 are proposed requirements (board 9.2), not existing features.
- Reviewed the Principal dashboard pilot: fonts, gradient and menu icon are fixed; 3 P1, 9 P2 and 8 P3 items are open ([report](../design-system/PRINCIPAL_DASHBOARD_DESIGN_QA.md)). No application code was changed.
- Phase 6 is prepared ([readiness](../design-system/migration/PHASE_6_READINESS.md)). The product file now has the named version "Pre-migration baseline 2026-12-12". Library publishing is still an owner step.
- Stopped at the Phase 5 review checkpoint ([report](../design-system/PHASE_5_REPORT.md)). These files are not committed.

## 2026-12-14: Phase 6 migration, Phase 7 screens and Principal QA recheck [Claude]

- Phase 5 is approved (D-035) and in local commit `b84fe00`; nothing was pushed.
- Phase 6: copied the 11 approved screens to a migration page and connected them to the published library. Originals 11 of 11 `IDENTICAL`. Copies: 7 within 0.1%, 4 above it only through CR-07 and CR-11. No regressions ([report](../design-system/PHASE_6_REPORT.md)).
- Phase 7: designed all 47 screens in 123 layouts, with states, dialogs and interaction notes ([handoff](../design-system/PHASE_7_HANDOFF.md)). 1280 and 768 frames for the new screens and clickable prototypes are not made.
- Repeated the Principal pilot QA. The pilot files have not changed since 2026-12-12; 3 P1, 9 P2 and 8 P3 items are open.
- Found seven code issues by reading (D7-1 to D7-7). Corrected a wrong note in library template 10.4 and the Administrator "Change password" entry in the navigation matrix.
- No application code or database was changed. Keyboard, screen-reader and zoom behaviour is specified, not tested.
- Stopped at the Phase 7 review checkpoint. Committed and pushed to `redesign-v2` with the owner's approval.

## 2026-12-14: Verified attendance and Principal / Teacher previews [Codex]

- Applied migrations 022 and 023 in synthetic development. Verified timetable and roster authority, draft and final attendance revisions, audited corrections, and scoped academic report publication.
- Corrected the Principal QA findings and implemented the first fictional Phase 7 Teacher attendance slice using the shared responsive pilot shell.
- [Codex → Claude] Please perform final Principal Dashboard visual QA and review the T-02 implementation slice against the approved handoff. The [checkpoint](BATCH_01B_ATTENDANCE_AND_FRONTEND_CHECKPOINT.md) has the localhost links, screenshots, measurements and design-contract differences.

## 2026-12-14: Batch 01B development closure and handoff [Codex]

- Applied migration 024 to synthetic development. Added reviewed session, report and period intake, closed-period reporting from exact reviewed sessions, and denial of the remaining unscoped legacy Principal attendance and report entry points.
- Confirmed the five persistent QA identities and preserved both fictional previews. Product implementation remains on hold.
- The [engineering handoff](BATCH_01B_ENGINEERING_HANDOFF.md) records the source mapping, endpoint contracts, verification and institutional onboarding prerequisites.

## 2026-12-14: Owner acceptance and repository freeze [Codex]

- The owner accepted Batch 01B as development-complete for the verified scoped workflows. The engineering handoff is complete. Operational acceptance remains pending.
- Broader product implementation is on hold. Implementation ownership awaits the owner's decision. Production deployment and public publication are unauthorized.

## 2026-12-14: Phase 8, public website, Administrator setup and design closure [Claude]

- The owner approved the 47 product screens, Phase 6, Phase 7 and the design system for Version 2.0 (D-036). This covers the designs, not implementation or production.
- Designed the public website (W-01 to W-06) and three Administrator setup screens (A-05 to A-07). Both wait for owner review. Four other setup pages are deferred or no longer needed.
- Final QA of the Principal preview: 18 findings resolved, 2 small ones deferred, none open. The Take attendance preview needs three corrections.
- Audited the product file: no broken component links, unlinked colors or missing fonts. The 11 approved originals are `IDENTICAL`. Corrected the T-02 notes to match the new save rules.
- Wrote the [final handoff](../design-system/V2_FINAL_HANDOFF.md), [decision register](../design-system/DECISION_REGISTER.md), [Version 3.0 backlog](../design-system/V3_DESIGN_BACKLOG.md) and [Phase 8 report](../design-system/PHASE_8_REPORT.md).
- No application code or database was changed. Screen readers, zoom and other browsers are not tested. Nothing was pushed.

## 2026-12-14: Final design acceptance and Version 2.0 design freeze [Claude]

- The owner approved the public website and the Administrator setup. All 56 screens are accepted, and Phase 8 and the Version 2.0 design assignment are closed (D-037). This is acceptance of the design, not of an implementation.
- Added the [acceptance record](../design-system/V2_DESIGN_ACCEPTANCE.md), [implementation backlog](../design-system/IMPLEMENTATION_BACKLOG.md), [screen specifications](../design-system/SCREEN_SPECIFICATIONS.md) and [public website specification](../design-system/PUBLIC_WEBSITE_SPEC.md) with its token file. No page uses that file yet.
- Renamed the open design decisions to DR-01 to DR-24, because R numbers belong to the security plan.
- In Figma only the status text of the handoff index changed. No screen changed.
- No application code or database was changed, and nothing was pushed or deployed. The implementation waits for the owner's assignment.

## 2026-12-14: Product decisions and implementation plan [Claude]

- The owner decided DR-01 to DR-24. Recorded as D-038 (Claude builds, Codex reviews), D-039 (product rules) and D-040 (scope: recovery and documents for families are now in Version 2.0).
- Read Codex's engineering handoff, the migrations and the shared services. Wrote the [roadmap](ENGINEERING_DELIVERY_ROADMAP.md) with 18 batches, and the handover rules in [AGENTS.md](../../AGENTS.md#checkpoint-and-handover). The current checkpoint is in [TASKS.md](TASKS.md#current-checkpoint).
- Updated: AGENTS.md, CLAUDE.md, TASKS.md, DECISIONS.md, ENGINEERING_STATUS.md, the roadmap, and in `docs/design-system/` the decision register, final handoff, implementation backlog, Version 3.0 backlog, screen specifications, acceptance record, README and CODEX_HANDOFF.
- Listed the smallest missing design (DN-01 to DN-15). Nothing was designed, and no Figma file was changed.
- Correction: F-08 was marked ready to build. The old parent account page shows sample data and saves nothing, so a service is needed (IB-47).
- No application code, database or configuration was changed. No tests were run; the results in the plan are Codex's. Nothing was committed or pushed. Waiting for permission to start V2-01.

## 2026-12-14: Design additions and closure before implementation [Claude]

- The owner decided who manages, releases and opens documents (D-041, DR-25), added Student Documents to Version 2.0, and authorized the design of all outstanding items (D-042).
- Designed on a separate page in Figma: 4 new screens (S-08, T-11, P-12, A-08; 20 frames) and updates of 18 approved screens (46 frames). Version 2.0 now has 60 screens in 213 frames. The 56 approved screens were only copied. **The additions wait for the owner’s review.**
- Checks: 11 of 11 approved baselines are `IDENTICAL`. Page 13 has no color outside the variables, no other font and no real contact details. Keyboard, screen readers and zoom are not tested, because nothing is built.
- Every DN item is accounted for, and every change of an approved screen is listed in [V2_ADDITIONS.md](../design-system/V2_ADDITIONS.md).
- Updated the [roadmap](ENGINEERING_DELIVERY_ROADMAP.md): 60 screens, each in one batch; V2-12 covers five roles; together 68 to 95 sessions (before: 66 to 93).
- New: [readiness checklist](READINESS_CHECKLIST.md) and [review package for Codex](CODEX_REVIEW_PACKAGE.md).
- Reviewed the older uncommitted changes in AGENTS.md and CLAUDE.md. They match D-022, D-028 and D-038. The engineering conventions had been removed from CLAUDE.md when Codex owned the engineering; they are restored in AGENTS.md, because both agents may build now.
- Correction of a note in P-06: when a grade changes after publishing, the report is hidden until it is published again. This is what Codex’s service does (`portal/academic_report.php`).
- No application code, database or configuration was changed. No engineering tests were run. Nothing was pushed.

## 2026-12-14: Final design acceptance and permanent freeze [Claude]

- The owner approved all 60 screens in 213 frames, including the 4 new screens, the 18 updates and all ten outstanding items (D-043). The Version 2.0 design assignment is complete.
- The owner confirmed three policy choices: district documents without a second approver, recovery codes by principals and administrators, and withheld reports after a grade change (D-044).
- Saved the final Figma version `2433006820938802442`. In Figma only status texts of the handoff index changed. Counted again: 56 screens with 147 frames, and 22 sections with 66 frames on page 13.
- Finalized the [review package](CODEX_REVIEW_PACKAGE.md) and the [readiness checklist](READINESS_CHECKLIST.md). Open before building: independent review by Codex, its findings, the final readiness check, and the owner’s authorization.
- No application code, database or configuration was changed. Nothing was pushed or deployed.

## 2026-12-15: V2-01 Public frontend foundation and landing [Claude]

- Verified the starting checkpoint:
  - Codex's checkpoint `224456d` and HEAD `7eaac94` (owner-directed documents only);
  - clean working tree;
  - migrations 001–024.
- Built:
  - the shared public foundation (`templates/public/site.php`, `public/assets/bs2/`);
  - W-01 at the site root (`index.php`, which replaces `index.html`);
  - W-06 with a real HTTP 404, through a new `.htaccess` fallback outside `portal/`.

  No framework, package, database, session or migration was added.
- Gated, so not linked: registration, recovery, Help and the legal pages. Questions without approved answers are left out. The ten deviations and exceptions (X1–X10) wait for the owner.
- Compared with the Figma frames and the approved previews at 1440, 1280, 1024, 768, 390 and 320, plus the menu and W-06. Corrected six differences, among them the dark band behind the cards on phones, the clipped Menu button at 320 and the scrim at 1024.
- Tests:
  - new `public_site_test.php` 159/159;
  - all 12 existing suites pass;
  - guard inventory NONE 0;
  - browser checks (keyboard, menu, overflow at 25 widths, contrast on photos, reduced motion, forced colours).

  Not tested: screen readers, real zoom, real devices.
- The Playwright MCP hung twice, so the browser checks use `tools/design/cdp_public.mjs` with the installed Chromium. Nothing was installed.
- Committed locally. Not pushed or deployed. **Implementation-complete, awaiting Codex's independent review and the owner's acceptance.** No other batch was started. [Review package](V2_01_REVIEW_PACKAGE.md)

## 2026-12-15: V2-01 corrections and shared shell interface [Claude]

- The owner accepted Codex's [independent review](V2_01_INDEPENDENT_REVIEW.md) and approved parallel ownership. Corrected all three findings:
  - `/index.html` now answers 301 to the homepage (GET and HEAD);
  - white text over the header photo reaches at least 4.5:1 at nine widths;
  - logo and footer links are at least 44 px.

  Details: the corrections section of the [review package](V2_01_REVIEW_PACKAGE.md).
- Tests:
  - `public_site_test.php` 169/169; the new redirect checks fail without the fix;
  - browser captures and checks clean;
  - guard inventory NONE 0.

  The database suites were not rerun: no PHP or database code changed, and Codex was active in parallel.
- Proposed the [shared shell and component interface](V2_SHARED_SHELL_INTERFACE.md) for Codex's agreement. Nothing of it is built.
- `TASKS.md` was not changed in this commit, because it holds Codex's uncommitted edits. The checkpoint row for V2-01 should read "corrections committed, awaiting Codex's recheck".
- Committed locally, not pushed. V2-03 and the shell wait for Codex's recheck, the owner's acceptance of V2-01 and the parallel starting checkpoint.

## 2026-12-15: V2-02 shell slice [Claude]

- Built the agreed [shared shell interface](V2_SHARED_SHELL_INTERFACE.md) on branch `v2/claude/02-shell` from `5043790`:
  - helpers (`templates/ui/base.php`) and components (`templates/ui/components.php`);
  - the account wrapper for U-01 to U-07 and the signed-in shell;
  - shell CSS and JS;
  - the 45 library icons, exported from the Figma library.
- No database, session, migration, dependency, `portal/` or `.htaccess` change. Fictional preview values only.
- Tests:
  - new `shell_test.php` 126/126; a mutation probe shows it catches escaping, link and alert-role faults;
  - `public_site_test.php` 169/169;
  - guard inventory NONE 0;
  - bounded Chromium checks: 19 captures with no overflow, errors or outside requests, plus drawer, chip, focus and busy-form checks.

  Not tested: screen readers, real devices, Safari and Firefox, and Apache for the worktree (port 8081 is not up).
- Additions to the interface and six decisions are listed for Codex in the [review note](V2_02_SHELL_REVIEW_NOTE.md).
- Committed locally, not pushed. **Implementation-complete, awaiting Codex's review.** V2-03 public pages follow on `v2/claude/03-public`.

## 2026-12-15: V2-03 public website [Claude]

- Built on branch `v2/claude/03-public`, stacked on the shell slice `76cc4e9`:
  - W-02 Help, linked everywhere;
  - W-03 Privacy, W-04 Terms and W-05 Accessibility with their draft text, not linked, local and loopback only, otherwise 404;
  - the public template switched to the shared `bs2_*` helpers and `ui_alert()`;
  - contact details from `config/public_contact.php` (DR-14).
- No database, session, migration, `portal/`, `.htaccess` or dependency change.
- Tests:
  - `public_site_test.php` 344/344; a mutation probe of the draft gate fails 3 checks;
  - `shell_test.php` 126/126; guard inventory NONE 0;
  - bounded Chromium checks against `php -S`: no overflow at 25 widths on 6 pages, no target under 44 px, no errors or outside requests.

  The suite's Apache checks ran against the integration directory, not the worktree. Not tested: screen readers, real devices, Safari, Firefox, Apache for the worktree.
- One unapproved wording: the staff card text while recovery is gated. It and six other deviations are in the [review package](V2_03_REVIEW_PACKAGE.md).
- Committed locally, not pushed. **Implementation-complete, awaiting Codex's review** (after the shell slice).

## 2026-12-15: V2-02 account review and shell additions [Claude]

- Reviewed Codex's account slice `bb48dff` without changing its files: [review](V2_02_ACCOUNT_INDEPENDENT_REVIEW.md). **Changes needed**, 2 high and 5 medium findings:
  - CSRF and the new rules apply only when the client sends `account_flow=v2`;
  - registration collects more than U-02 and U-03;
  - entry pages switch on when the shell file exists, not by an explicit flag;
  - no overall limit on code guesses;
  - `dev_dataset_test` fails after 025;
  - the fixture lock is per worktree;
  - screens differ from the frames.
- Tests on an export of the commit, holding both lock files: account_flow 24, auth 23/23, route_guards 163/163, login_hardening 12/12, notify_gateway 30/30, school_authority_integrity 18/18, staff_offline_identity and attendance_reporting passed; dev_dataset 2 real failures. HTTP suites not run (they hit the integration directory).
- Combined preview of both branches: all seven account pages render through the shell at 1440 and 390 with no errors or overflow. Public navigation still works.
- Closed my own shell gaps that the account screens need: `ui_select()`, `ui_checkbox()`, `.ui-field-row`, the 640 px account card, and `bs2_contact()` as one contact source. `shell_test.php` 137/137, `public_site_test.php` 344/344, guard inventory NONE 0.
- Recorded the owner's approval of the Help page fallback wording (D-046).
- Committed locally, not pushed. Waiting for Codex's fixes and its review of the shell and V2-03.

## 2026-12-15: shell corrections after Codex's review [Claude]

- SHELL-01: account and signed-in pages with forms now allow same-origin `fetch()` (`connect-src 'self'`). Public pages are unchanged. A new focused browser check proves:
  - a same-origin submission answers 200, and a wrong token still gets 403;
  - outside hosts are blocked, and public pages cannot fetch;
  - without the fix, the check reports the submission as blocked.
- SHELL-02: navigation group ids are positional.
- The route availability table is now shared (`bs2_route_enabled()`). The Help code task points to U-05 and stays closed. A proposal for Codex is in the shell interface §8.
- With Codex's `bb48dff`: all seven account screens render through the shell, and its own script submitted through `fetch()` without a CSP violation.
- Tests: `shell_test.php` 142/142, `public_site_test.php` 345/345, guard inventory NONE 0.
- Committed locally, not pushed. Waiting for Codex's focused recheck and its V2-02 corrections.

## 2026-12-15 [Claude] V2-02 recheck at 9fe93b9

- Rechecked Codex's corrections R1–R9 on a scratch export combined with shell `7a66193`; release-default gates and opened gates (scratch only). Scratch copy deleted.
- Pass: R1–R6, R8, R9. Changes requested: R7 (text differs from the frozen frames on all seven screens). New: A1 high (U-05 fatal error, `config()` not loaded), A2 medium (Student ID example format refused), A3 low (student optional phone not collected; owner decision).
- Focused suites passed on the common fixture lock; dataset 40/41 with a scratch-only git-ignore failure. No records created, no messages sent.
- Integration not yet possible under the conditional authorization; waits for A1, A2 and R7. [Recheck](V2_02_ACCOUNT_INDEPENDENT_REVIEW.md#5-recheck-at-9fe93b9-2026-12-15)

## 2026-12-15 [Claude] V2-02 final recheck at 466d3f0

- Rechecked A1, A2, A3, R7, the dataset discrepancy and migration 027 on a scratch export with its own Git repository, combined with my branch. Scratch copy deleted.
- All pass. Dataset 41/41; account suites, guards, shell and public tests pass; release-default gates closed and tokens enforced.
- Independently approved `466d3f0` for local integration; Codex notified in TASKS. Decision numbers D-046/D-047 have no duplicate. Combined browser and Figma verification follows integration. [Recheck](V2_02_ACCOUNT_INDEPENDENT_REVIEW.md#6-final-recheck-at-466d3f0-2026-12-15)

## 2026-12-15 [Claude] Combined foundation verification and A-07 review

- Branch `v2/claude/05-principal` from integrated `eee378c`.
- Combined browser checks: all-role sign-in and sign-out (Apache), Parent and Student registration to U-05 and U-04 (scratch with gates open and a fixed fictional code; fixtures removed), seven screens at 1440 and 390 against Figma, public sweep. Recommends final acceptance of V2-02 and V2-03; follow-ups F-1 and V-1 to V-5 for Codex. [Record](V2_FOUNDATION_COMBINED_VERIFICATION.md)
- A-07 Subjects (`09f5987`): security and data pass; design deviations S-1 to S-6 requested, not blocking. [Review](V2_06_SUBJECTS_INDEPENDENT_REVIEW.md)
- New tools: `tools/design/cdp_lib.mjs`, `tools/design/cdp_accounts.mjs`.

## 2026-12-15 [Claude] V2-05 Principal daily work and corrections built

- Screens P-01, P-03 (with the lesson page), P-07, P-08 and P-11 under `portal/v2/principal/`, with shared portal components (`templates/ui/portal.php`, `bs2-portal.css`, `bs2-portal.js`) and shell options (breadcrumbs, tools slot, extra styles, account link; S-6 top bar fix).
- Corrections and requests (DR-18): migration 040 `attendance_correction`, numbered clear of Codex's 029–039 and applied to `baltimoreschool_dev` under the lock; every applied change is a new revision.
- Only verified sources: reviewed periods and lessons, verified placements and the directory access log. Facts without a verified source read "Not available" or are left out; deviations are listed in the handoff.
- Tests: `principal_portal_test` 58/58 (fixtures removed), `cdp_principal.mjs` 47/47 at 1440 and 390, shell 142/142, public 345/345, route guards 163/163, guard inventory NONE 0, account and authority suites pass; `dev_dataset_test` 39/41 because of the cross-branch ledger difference.
- Found and fixed in my own work before handoff: inline styles blocked by the CSP (meters and charts) and a signed-out redirect to a missing page (`auth_deny()` uses a relative address; reported to Codex).
- Requests to Codex in the [handoff](V2_05_PRINCIPAL_HANDOFF.md) §5. Not independently reviewed. Committed locally, not pushed.

## 2026-12-17 [Claude] V2-06 review and V2-04 Teacher day built

- V2-06 academic setup review of `03233ba`: not ready to integrate; R-1 to R-6 sent to Codex ([review](V2_06_ACADEMIC_SETUP_INDEPENDENT_REVIEW.md)).
- V2-04: T-01, T-02 with the correction request (V2-05 services), T-06 with the record, T-07 and T-10 under `portal/v2/teacher/`. Save writes a final revision when every student has a mark, a draft otherwise; today only; final marks read only (DR-18).
- Only verified sources: the teacher's reviewed lessons, current placements, verified family phones (a yes-or-no sign only). No messages sent. Deviations in the [handoff](V2_04_TEACHER_HANDOFF.md) §4.
- Blocker for Codex: the scoped-staff rule in `auth.php` keeps activated teachers out of `portal/v2/teacher/` (T-R2). Not bypassed; the preview uses a non-scoped synthetic teacher.
- Tests: `teacher_portal_test` 36/36, `cdp_teacher` 59/59 at 1440 and 390, Principal 58/58 and 47/47, shell, public, guards (NONE 0) and account suites pass. Three dataset-dependent suites fail identically on the clean base. Not independently reviewed. Committed locally, not pushed.

## 2026-12-17 [Claude] V2-05 review findings addressed

- Finding 1: every correction path now locks the lesson before the request row. A new concurrent check (child process plus a second connection) fails on the old code and passes now.
- Finding 2: the profile service validates values itself, refuses array input (a real gap: an array phone passed as empty), and re-checks the session epoch and the assignment inside the transaction; used by P-11 and T-10.
- Finding 3: the stale-request test uses a competing approved correction to a second synthetic student. The legacy JSON endpoint assertion waits for integration of Codex's `ff464c4`.
- Codex's `ff464c4` also fixes the containment rule that blocked scoped teachers (V2-04 T-R2), pending integration.
- Tests: `principal_portal_test` 64/64, `teacher_portal_test` 36/36, `cdp_principal` 47/47, `cdp_teacher` 59/59. Not independently reviewed. Committed locally, not pushed.
- V2-08: [data-model proposal](V2_08_TIMETABLE_DATA_MODEL_PROPOSAL.md) sent to Codex before any code. It found that no verified class membership exists and that subject and class grades reference different tables. P-08 Invite teacher stays out: Codex's teacher invitation needs Administrator authority; interface requested.

## 2026-12-17 [Claude] Owner attendance policy applied to T-02

- Every save is a draft. A complete draft becomes final only through "Make attendance final?" (approved dialog component, works without JavaScript); the save-bar button is hidden while marks are unsaved.
- Closed school days refuse every write through `teacher_day_status()`, which uses Codex's `academic_day_status()` once V2-06 is integrated; tested against a stub of its contract. The `unknown` policy is an open question.
- Preview fixtures removed from the shared dev database before shared verification.
- Tests: `teacher_portal_test` 41/41, `cdp_teacher` 63/63. Not independently reviewed. Committed locally, not pushed.
- P-10 needs a principal-scoped entry in Codex's V2-07 account service; requested in TASKS. V2-08 proposal Q2 updated: the roadmap puts rooms in V2-07.
## 2026-12-17 | Codex V2-07 account management slice

- On `v2/codex/07-account-management`, delivered verified school dashboard totals, account directory and detail views, Principal lifecycle controls, simulated Principal invitation and Administrator password rotation. V2-07 remains in progress.
- Migration 031 applied to the synthetic development database. Claude's migration 040 remains intact in the shared database. Use the canonical fixture lock for database writes.
- Focused review and test evidence: [V2-07 account management checkpoint](V2_07_ACCOUNT_MANAGEMENT_REVIEW.md). No integration, push or deployment.

- Follow-up: [Independent V2-05 review](V2_05_PRINCIPAL_INDEPENDENT_REVIEW.md) records the nested-route and legacy correction fixes on the Codex branch and the outstanding Principal service findings. Teacher invitation issuance and Administrator browser evidence are included in [V2-07](V2_07_ACCOUNT_MANAGEMENT_REVIEW.md).


- V2-07 follow-up: verified Student account status and name editing, Principal contact editing and audited profile events, scoped Parent linked students, paginated Users, dashboard metrics, and accessible staff invitation/status dialogs. The deterministic dataset checks now cover the original seed windows; the shared fixture still has one phone-format assertion failure. See the [V2-07 review package](V2_07_ACCOUNT_MANAGEMENT_REVIEW.md) for test evidence, role boundaries and A-08 dependencies.
- Follow-up for timetable consumers: `academic_day_status(PDO $db, int $school, string $day): string` returns `open`, `closed`, or `unknown` using the current year and school overrides. School-year rollover is guarded by the new year's dates. Calendar writes refuse closures that would affect verified scheduled lessons or saved attendance. The academic setup suite passed 21 checks. Applying day status in intake, attendance writes and reporting remains a combined integration requirement.


- Academic integration follow-up: closed days are enforced in shared intake and revision writes, school-year rollover remains date-guarded, and A-05 has structured list/detail and dialogs. Migration 033 is the simulated Principal-to-Administrator invitation request queue; 034 is the verified class enrollment schema. The Teacher 41-check and Principal 64-check independent results and coordinated merge gate are recorded in the [local checkpoint](V2_05_PRINCIPAL_INDEPENDENT_REVIEW.md#coordinated-local-integration-checkpoint).

## 2026-12-17 [Claude] V2-08 timetable and teacher assignments

- Merged Codex's `610aa07` (rooms catalogue 035, `attendance_check_day_status()`) into `v2/claude/08-timetable`, locally.
- Migration 041 (`school_period`, `teacher_assignment`, `timetable_slot`, `timetable_room_share`, `timetable_audit`, active-lesson key). Applied to `baltimoreschool_dev`; down and up checked.
- P-04 Schedule, the P-08 "Subjects and classes" panel, the timetable service, class and subject names on all pages, the teacher access rule after an assignment's last day, and the Segmented control (board 3.5) in code.
- Principal test and both preview tools now create a synthetic calendar year, as Codex's rule refuses final attendance on unconfirmed days.
- Results: timetable 43/43, teacher 44/44, principal 64/64, cdp_timetable 39/39, cdp_principal 47/47, cdp_teacher 63/63, guards and shared suites pass. `dev_dataset` (84 tables) and `verified_workflows_http` (Apache checkout) are not caused by this branch. T-R2 verified with the activated QA teacher.
- Not offered pending owner decisions: shared use of a room; bell periods have no screen and no confirming person. Handoff: `V2_08_TIMETABLE_HANDOFF.md`. Not independently reviewed.

## 2026-12-18 [Claude] P-08 Invite teacher

- On `v2/claude/08-timetable`: P-08 "Invite teacher" dialog and "Invitations you asked for" list, on Codex's `teacher_invitation_request()` (033). Requests only; the district office issues them. Subject and Employee ID left out (not stored by the service).
- Results: `principal_portal_test` 71/71, `cdp_principal` 55/55, `cdp_teacher` 63/63, `cdp_timetable` 39/39, route guards 178, shell 142, timetable 43/43. Previews down, leftover rows 0. Handoff: V2-05 §10. Not independently reviewed. Committed locally, not pushed.

## 2026-12-18 [Claude] P-10 Administration, student account status, room eligibility

- Merged Codex's `9c27c84` (room shared-use eligibility 036, room protection) into `v2/claude/08-timetable`. The timetable refuses a shared use of an ineligible room.
- P-10 Administration: rooms (places, shared use) on Codex's `principal_update_school_room()`; staff list, grading scale, school and rights read only. P-07 record: turn a student account off or on with Codex's `principal_change_school_student_status()`.
- Left out: staff Manage and Turn off (no principal service). Grading scale read uses Codex's rule under the principal scope until Codex offers an entry.
- Results: timetable 53/53, principal 77/77, teacher 44/44, cdp_timetable 49/49, cdp_principal 62/62, guards and shell pass. Previews down; QA student on; no leftover rows. Handoff: `V2_07_P10_PRINCIPAL_HANDOFF.md`. Not independently reviewed. Committed locally, not pushed.
## 2026-12-18 | Reviewed academic promotion

Promoted the reviewed Principal and Teacher portal slices from checkpoint cbf7d8d with their shared authentication, calendar, attendance, credential rotation and room-service dependencies. The release contains neither the unfinished Administrator account screens nor the V2-08 timetable or V2-09 Parent UI. Default sign-in landing switches remain opt-in and the existing loopback review checkpoint retains its verified local opt-ins.

The selective release passed the 64-check Principal run, 43 Teacher checks with the existing preview calendar, 163 route guards, 32 account-flow checks, the current closed-registration checks, and fresh synthetic authenticating-role and wrong-role HTTP probes. The Principal audit fixture now uses and cleans up only its own disposable actor. The original audit fixture could include or remove overlapping synthetic preview events for the persistent QA Principal.

- P-08 Principal teacher invitation request promoted as a verified local slice. The HTML form shares the rate-limit budget with the request endpoint. HTTP verification confirmed that a valid request creates a pending row only, while an invalid CSRF token and the wrong role are denied. Migration 033 is included. V2-08 publishing and P-10 Administration remain separate while the timetable consumes authoritative staff scope and P-10 adopts the shared grading and staff services.

- 2026-12-18: [Parent overview evidence](../engineering/evidence/v2-09/) covers the fictional linked Parent at 1440 and 390 pixels. The focused browser and HTTP tests verify the confirmed-link gate, no-link and pending states, and other-family denial. F-01 uses the frozen local reference export and shared shell. Attendance, grades, and timetable information remain unavailable until their current release checks are wired. V2-09 remains in progress.

## 2026-12-18 [Claude] Late finalization, bell periods, V2-13 grade service

- Late attendance finalization (042, `1a75b2a`): a previous confirmed open day can be completed and made final only with an open Principal permission (reason, 7 days, used once, withdrawable, audited). Future lessons cannot be recorded. Final attendance stays read only; corrections as before.
- Bell schedules (043, `f71593b`): district defaults and authorized school schedules with lesson periods, breaks, weekdays and dates. Weekly lessons move by period name or the change is refused and names them. P-10 card and editor are an authorized design extension, using existing components and tokens. District entry point for Codex: `bell_save_district_schedule()`.
- V2-13 (044, `ce6034a`): grade work, score revisions, Principal return/approve/publish/withdraw, corrections with reasons, scale fixed at approval. Family read contract for Codex: `grade_published_for_student()`. Screens T-04, T-05 and the Principal review page are next.
- Merged Codex's `56822be`. Results: timetable 72/72, grade_work 32/32, teacher 56/56, principal 77/77, cdp_principal 69/69, cdp_teacher 66/66, cdp_timetable 63/63, guards 178. Previews down, no leftover rows. Handoff: `V2_ACADEMIC_POLICY_HANDOFF.md`. Not independently reviewed. Committed locally, not pushed.

## 2026-12-18 [Claude] Codex services consumed, V2-13 screens, district bell authorizations

- Codex services consumed (`8521e03`): teacher account off/on on the P-08 record (`principal_change_school_teacher_status()`), Subject and Employee ID back in Invite teacher (038), P-04 "Restore lessons" after the calendar reopens days (closure reconciliation). Verified membership, scale reader and shared rooms were already in use.
- V2-13 screens (`5d8affa`): T-05 Assignments with the Create/Edit panel, T-04 Enter grades with Results, and design extensions Send for review, Principal Grades list and review page (return, approve, publish, withdraw, corrections). Preview `tools/grades_preview_dev.php` with a `SYNTHETIC-DEV-ONLY` scale.
- District-authorized bell periods (045, `3497c8d`): issued per school by an Administrator with a grant, used once, configurable (`bell.authorization`, registered in production). District default writes now need grants at every school of the district.
- Results: timetable 84/84, grade_work 32/32, teacher 56/56, principal 77/77, cdp_grades 73/73, cdp_principal 69/69, cdp_teacher 66/66, cdp_timetable 65/65, guards and shared suites pass. Previews down, no leftover rows. Handoff: `V2_ACADEMIC_POLICY_HANDOFF.md` §4–§7. Not independently reviewed. Committed locally, not pushed.

### 2026-12-19 ? Attendance, family grades and district bell defaults

Branch `v2/codex/academic-family-contracts` combines the local Claude academic handoff at `92c362d` with Codex's attendance and family grade slice at `02a7a34`. These changes are queued for independent review before promotion. The accepted `redesign-v2` release remains at its prior checkpoint.

- The legacy verified-session endpoint is read-only. The shared revision writer checks the stored lesson, calendar and revision, consumes late permission in the same transaction as finalization, and requires a matching pending request for corrections. Verify normal Teacher save and finalization and Principal correction on the combined branch.
- Parent and Student grades use the single published grade reader scoped to the verified school. Verify authorized access, a different child or student identifier, and the empty state with no published records.
- Administrator district bell defaults use the existing bell service and require a verified district grant at the service boundary. The Principal school exception interface remains Claude-owned. The existing school exception contract records the district authorization reference and reason.
- Local preview uses port 8082. CLI verification uses the shared synthetic database fixture lock. Authenticated browser verification and frozen-design comparison remain outstanding.


### Unified academic integration checkpoint

The local `v2/integration/unified-academic` checkpoint combines Claude's 042?045 academic services and grading UI with Codex's shared attendance enforcement, family reads and Administrator bell workflows. It includes the accepted `redesign-v2` invitation rate limit and the newer scoped metadata. Migration status reported 045 applied in `baltimoreschool_dev`. No new migration was introduced. Claude's separate worktree was left intact. Promotion awaits cross-agent review of the combined changes.

The unified demo is served by `http://localhost:8082/pgcps/`. Use the persistent Administrator, Principal, Parent and Student entries in the main worktree's ignored `storage/dev/qa-accounts.json`. For this grading demo, use the Teacher entry from the integration checkout's ignored `storage/dev/grades-preview.json`. The demo loads with `C:/xampp/php/php.exe tools/grades_preview_dev.php up --unified`. The loader takes the existing shared database fixture lock. The matching `down` command removes demo classes and enrollment while preserving persistent QA placement and family links. Coordinate removal before running overlapping fixture suites.

Open Teacher Assignments and Principal Grades. The verified QA Parent and Student can see **Fictional science walkthrough** once it is published. The seed also includes other review states and a timetable slot. The demo does not publish the timetable to families. DR-09 requires a distinct timetable publication contract. Documents, reports and notifications await the shared release services. Student overview uses the frozen S-01 latest-grades panel; other S-01 sections await their underlying services and visual acceptance.

## 2026-12-19 [Claude] V2-12 Documents (Teacher, Principal, shared service)

- Merged Codex's `5e5492e` (`061b010`): the bell service now uses Codex's `academic_district_granted()`; my duplicate check is removed.
- V2-12 (046, `0150f0d`): one document service for every role. Teachers prepare for their own class or chosen students and send for review; Principals return with a reason, release, withdraw, replace the file and prepare a new version. Families see only the released version, access is checked on every request, and files are type-checked, stored under random names and sent only through PHP. T-11, P-12 and the review page use existing components and tokens; extensions are listed in the handoff.
- Shared contract for Codex (F-06, S-08, A-08): `document_list_for_student`, `document_list_for_parent`, `document_family_open`, `document_send_file`, `document_admin_actor`, `document_district_list`, `document_rules_save`.
- Results: documents 56/56, cdp_documents 78/78, principal 77/77, teacher 56/56, guards 178, shell 142. timetable and grade_work skip while Codex's grades preview is loaded in the shared dev database. Documents preview down. Handoff: `V2_12_DOCUMENTS_HANDOFF.md`. Not independently reviewed. Committed locally, not pushed.

## 2026-12-19 [Claude] V2-14 Reports (Teacher, Principal, shared service)

- V2-14 (047, `5c49ad4`, `86a3a95`): one report service. Teachers write a comment for each student and send their part; the principal reviews one report, returns a subject with a reason, publishes one student or whole classes (all or none), and takes a report back with a reason. A published copy never changes; a changed grade hides it from families until it is published again as a new version.
- Figure reports: attendance of my lessons and grades by assignment (teacher); attendance by reviewed period, students absent often, lessons without attendance and grades by subject (principal). Unavailable figures are "Not available", unrecorded marks are counted and left out, groups below 5 show no average. Print layout only.
- Deviation: the P-06 From/To dates are a Reporting period select of reviewed periods. Shared contract for Codex: `report_list_for_student`, `report_list_for_parent`, `report_family_open`.
- Results: academic_reports 48, cdp_reports 76/76, principal 80, teacher 58, documents 56, guards 178, shell 142. timetable and grade_work skip while Codex's grades preview is loaded. Reports preview down. Handoff: `V2_14_REPORTS_HANDOFF.md`. Not independently reviewed. Committed locally, not pushed.

## 2026-12-19 [Claude] P-08 staff controls and academic integration

- P-08 (`97d301f`): browser checks for Invite teacher with Subject and Employee ID and for the teacher Account card, with `tools/staff_preview_dev.php` (one fictional teacher). They found and fixed three empty-record defects on the teacher record. cdp_staff_controls 37/37.
- Merged Codex's `v2/integration/unified-academic` (`6bb41b9`) into `v2/claude/08-timetable` (`f99d7ac`). The bell conflict keeps Codex's `academic_district_granted()`. Migrations 040–045 shared, 046–047 Claude's, no clash. Suites pass after the merge; grade_work and timetable skip while the grades preview is loaded.
- Not done: a browser check of P-04 Restore lessons (needs a fixture-created calendar year). V2-15 split proposed to Codex in TASKS notes; not started. Not independently reviewed. Committed locally, not pushed.

## 2026-12-19 [Claude] V2-15 Messaging, notifications and Principal/Teacher completion

- V2-15 (048, `88750ff` and the screens commit): one communication service and one queue (`notify_outbox`, `tools/notify_worker.php` on `notify_sms()`, simulated only). The screens:
  - T-08 Messages: tabs, read marking, reply, Write to a family with drafts, From the principal, phone view;
  - T-03 Auto-absence: a suggestion until the teacher confirms; it writes a draft only;
  - Tell families on T-02: only students the teacher ticks; each text waits 30 minutes and goes only if still Absent;
  - P-05 Communications: review count, results, Take back, families without a number, named reviewer access;
  - P-05 Conversation: the reviewer's one look, the principal's own conversations, Write to the family;
  - P-07 Family card, and unread counts in both menus.
- Deviations (handoff §4):
  - absence messages need the teacher's confirmation (owner rule), replacing the frozen "told after 30 minutes" text;
  - added a Teachers audience, Your conversations and the Recipients column; left out Chosen families;
  - not built: receipts, scheduled purge, staff-to-staff conversations, live polling.
- Results: communications 60, cdp_communications 96/96, teacher 61, principal 84, shell 142, guards 178, documents 56, academic_reports 48. timetable skips while Codex's `grades-5a18f6` is loaded.
- Incident (handoff §5a):
  - my preview teardown probably removed timetable audit rows and `qa-` bell authorizations of Codex's preview; the fixture cleanup is fixed and `check` holds the lock for the whole run;
  - I printed Codex's preview state file, including a fictional preview password; rotation was asked for in the TASKS note.
- Not done: P-04 Restore lessons browser check; screen readers and real devices. Not independently reviewed. Committed locally, not pushed.

### Unified document and report consumers

The unified preview fast-forwarded to Claude's `61bb15f`. Migration status confirmed 046 and 047 applied. Parent and Student consume the audited shared document and report services. District documents use the shared Administrator grant and audited release controls. The unified demo loads a fictional worksheet and an academic report for the existing verified QA family. Timetable publication, new attendance release and V2-15 services remain dependencies.

The synthetic demo was taken down, tests ran sequentially under the existing fixture lock, and the demo was restored. Timetable: 85, grading: 33, documents: 55, academic reports: 48. This is a coordinated fixture cycle on the development database. A separate regression database has not been provisioned.

See the [60-screen coverage inventory](V2_IMPLEMENTATION_COVERAGE.md) and the individual document and report handoffs for independent review. Production and promotion are pending.


### Family release and independent Administrator and account slices

Migration 049 adds the explicit timetable and final-attendance release register. The Principal-side integration contract is `family_lesson_publication($db, $principal, $epoch, $session, $kind, $withdraw)` in `portal/lib/family_lesson_release.php`. `$kind` is `timetable` or `attendance`. Authorization uses the live Principal school appointment and session epoch. Attendance publication requires an elapsed, finalized lesson with a verified roster and open calendar. A subsequent correction hides the released attendance until the new revision is explicitly released. A revoked lesson or no-longer-verified placement is excluded. Claude owns the Principal publication interface.

Administrator district document editing, targeting and rule changes use the existing V2-12 services. Teacher membership confirmation and invitation decline use the existing audit and grant boundaries. Parent and Student profile pages are own-account only. V2-15 migration 048 and its UI remain on Claude's branch. No separate regression database was provisioned because the existing migration and fixture entry points pin the approved synthetic schema name. The original database was untouched.


The synthetic demo refresh preserved the preview Teacher referenced by V2-15 and retained a shared QA year so another fixture's classes remained intact. The restored demo returned published timetable and released final attendance rows for both the verified Parent and Student. This checkpoint leaves the Principal publisher UI, district reporting and unapproved promotion open.


### Independent Administrator and family follow-up

Teacher name edits reuse the lifecycle grant check across the Teacher's verified school footprint. The scoped account record shows verified membership periods. District document history, file replacement and preparation of a new version reuse the existing audited services. Parent accounts show verified children and collect one unverified school-issued reference at a time. Student accounts show verified family viewers. Printed references still require institutional reconciliation. No V2-15 services were changed.

The isolated CLI bootstrap is `tools/regression_database.php`. It accepts only a loopback synthetic development configuration with simulated notifications, targets the fixed `baltimoreschool_regression` schema, and uses separate fixture locks and document storage. The configured database account could not create that schema. Once the local database owner provisions the schema and grants the development account access to it, initialize with `php -d auto_prepend_file=tools/regression_database.php database/migrate.php up` and the same command with `seed`. Never use the approved dev account against the institutional schema.

Profile form submissions and viewport checks passed for Parent and Student at 1440px and 390px. An existing synthetic attendance revision was corrected under the fixture lock. The old release stopped being visible until publication of the new revision. The original demonstration mark was restored and published as a subsequent revision. Parent account comparison with the frozen Figma reference leaves address, emergency contact, messaging preferences and layout parity outstanding.

District browser verification passed synthetic draft upload, revision-zero editing, version history, release and audited withdrawal after fixes at f3d270d and 5ddaeb4. The Teacher contact service accepted the authorized synthetic record and denied an out-of-scope school. The local MariaDB account returned error 1044 when asked to create the isolated regression schema. Provisioning and whole-suite regression runs remain open.

Frozen Figma references F-08 and S-07 were retrieved. The school information and verified family panels cover only available authoritative facts. Desktop and mobile visual acceptance remains open, including the approved account panel layout and the unimplemented preference controls.


### Portal continuation from 97c0b3b

- Administrator Student ID reconciliation matches the exact submitted reference against independently checked enrollment evidence and an already confirmed placement in the actor's granted school. It creates or reuses a pending relationship request, retains an audit event, and grants no family access. Principal approval remains in the existing review service.
- District reports shows the last publication event per school for an available term, with no names, individual records or outcome metrics. It requires verified grants for the full district. It does not count historical publication as current family availability.
- Bell periods lists upcoming district defaults and uses the shared audited cancellation service. Parent and Student schedules support scoped week navigation. A Parent can see that a matched request is awaiting Principal review.
- The synthetic reconciliation exercise denied the wrong school and an incorrect ID, preserved leading zeros, created the pending request without granting access, and verified the audit record before removing the disposable fixture. Existing preview data was retained.
- Account preferences depend on Claude's shared communications contract. Frozen Figma session creation returned a transport error; previous approved account references remain the reference. These additions have no visual acceptance or promotion yet.

#### MariaDB 1044 ? local DBA provisioning

Run `C:/xampp/php/php.exe tools/regression_database.php identity` from this checkout to identify the authenticated MariaDB `user@host` grant account. The command prints the identity only; it does not print a password. In local phpMyAdmin, connect to the same loopback MariaDB instance as a database administrator. Substitute that exact user and host in the grant. Keep the grant scoped to the new regression schema.

```sql
CREATE DATABASE IF NOT EXISTS `baltimoreschool_regression` CHARACTER SET utf8mb4;
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES, CREATE VIEW, SHOW VIEW
ON `baltimoreschool_regression`.* TO '<development-user>'@'<matched-host>';
```

Then, from the Codex worktree:

```powershell
& C:/xampp/php/php.exe -d auto_prepend_file=tools/regression_database.php database/migrate.php up
& C:/xampp/php/php.exe -d auto_prepend_file=tools/regression_database.php database/migrate.php seed
& C:/xampp/php/php.exe -d auto_prepend_file=tools/regression_database.php database/migrate.php status
```

This creates synthetic data from the seed, without copying the original or preview database. Suites requiring the persistent QA identities also need their own regression fixtures before use. No global grants and no changes to `baltimoreschool` or the preview schema are required. MariaDB refused schema creation with code 1044 using the current development account, so initialization and isolated suites are pending.


### Independent portal work from 8c3b4f1

- Administrator Teacher membership ending records evidence and an audit event, preserves earlier authority and refuses remaining teaching assignments or reviewed future lessons. Verified class counts, class filters and the dashboard attention panel use existing scoped services. Academic setup regression passed, including school-year rollover and closed-year restrictions.
- Parent and Student can filter released assignments and open only authorized detail. Draft and unreleased work remain excluded. Student courses derive from verified current enrollment and teaching assignments, and use the existing family release reader for course lessons and attendance.
- Figma connection succeeded and the frozen A-01 and S-04 references were retrieved. Functional desktop/mobile checks do not establish visual acceptance.
- Separate synthetic schema creation still returns MariaDB 1044. The prior scoped DBA grant instructions remain current. No migrations were added.

Unfinished cross-role dependencies include V2-15 preferences and messaging, Principal publication controls, early assignment visibility where there is no release contract, and an authoritative designation for the optional class teacher. Full district analytics and remaining Administrator design states are still open. The [coverage inventory](V2_IMPLEMENTATION_COVERAGE.md) distinguishes implementation from independent and visual acceptance.


### Administrator-only completion checkpoint

The five partial Administrator screens were compared with frozen Figma references, including separate mobile frames for Documents and Grading scale. The Administrator navigation now uses shared shell groups. Dashboard and District reports use deduplicated verified account and school counts. School search, contact dialogs, structured grading scales, class dialogs, document filters and Rules use the existing domain services.

Synthetic browser verification covered the document draft, edit, release and audited withdrawal path. The grading-band parser accepted valid rows and rejected duplicate thresholds. The district reporting role boundary remains restricted to verified full-district grants. No schema migration was added. A-02, A-03 and A-06 retain institutional and service dependencies recorded in the coverage inventory. No separate visual or independent acceptance is recorded.

The configured MariaDB account still returns 1044 for regression schema creation. The owner was asked for the scoped DBA grant. Claude's worktrees and the Parent, Student, Principal and Teacher portals were untouched.


### Administrator final independent checkpoint

A-02 validates optional middle name and synthetic phone, saves them when creating a new staff identity and audits the action without storing those values in the event. Assisted recovery accepts an independently attested authority entry for the selected Teacher or Principal. It checks current role and school authority, and presents only the newly issued code for private handoff. The code never enters the URL. The member must sign in after recovery; existing secrets are not returned.

A-03 synthetic provisioning requires a verified grant across the district and a recorded evidence reference. Adding a school creates its verified scope but does not grant access. A separate authorized issuer must grant school access through the existing authority process. A replacement closes the old appointment, retains its history, and invalidates affected Principal sessions. Unresolved or overlapping appointments fail closed.

A-06 migration 050 adds a single current designation per class and retained designation history. Claude can call `class_teacher_designate(PDO $db, int $principal, int $epoch, int $class, ?int $teacher, string $evidence)`. Null ends the designation; only an active Teacher with verified membership can be designated. Administrators use the read-only projection. No Principal portal files were changed.

Before real use, the owner must approve who certifies enrollment/school identity and Principal appointments, which evidence sources qualify, and the identity check and private recovery-code handoff procedure (especially for Administrator targets). Production school governance and assisted recovery remain gated. In the synthetic environment `staff.assisted_recovery_mode='synthetic'` enables the supported private handoff; another value disables it. Real notifications remain outside this checkpoint.

The disposable school test passed independent grant issuance, identity update and replacement. A-06 rejected Administrator and stale-epoch writes and displayed a verified synthetic designation. Authenticated browser checks passed at 1440 and 390 for the changed workflows. Visual acceptance and integration review remain open.


A focused synthetic invitation exercise persisted validated optional fields. Approved scoped assisted recovery issued a one-time reset code, rejected a mismatched target, and refused repeat issuance. The code was neither printed nor used to alter a demonstration password. Staff offline identity, Administrator lifecycle and academic setup regressions passed.

Parent work resumed with migration 051. The Parent can save optional address and emergency contact fields under the existing own-account transaction. Other roles have no consumer for the private record, and the profile audit event does not include the contact values. Communication preferences still use the existing V2-15 ownership and review boundary.

## 2026-12-19 [Claude] Parent portal: F-01 Overview

The owner moved the Parent portal to Claude and asked for F-01 Overview first. The page now follows Figma 122:12989 (1440) and 122:13593 (390): the child's week in the title, class and week dates, the child, four figures (Present, Late, Absent, New grades), Today's lessons with Now, Latest grades and Work due soon. Each section is read on its own through `family_record_scope()`, so a failing section leaves the rest of the page working. The first visit follows 122:13923 without the proposed Cancel request and Ask for another child actions, which have no service yet, and without the office phone number, which the institution must supply.

Deviations: the Present detail says "lessons released this week" (it counts released marks only); rooms are not shown, because released lessons carry no room; with one child the name is shown without a list (spec C-04); Reports stays in the School group until F-07 Messages exists; the child list uses a Show button instead of changing on selection.

Checks on the preview server (port 8091): parent_overview 19/19 (7 existing plus 12 new checks of the linked view), shell 142, route_guards 178. Screenshots: `docs/engineering/evidence/parent-f01/`. The dev QA child has few released records (one lesson mark, one grade) and today is a Saturday, so the screenshots show the empty Today's lessons state. Not independently reviewed.

## 2026-12-19 [Claude] Parent portal: fictional preview and landing

`tools/parent_preview_dev.php up|down` adds, in baltimoreschool_dev only and under the shared lock, the fictional parent Sam Quinn and child Avery Quinn at the QA school, five fictional teachers, two weeks of reviewed lessons (plus today on a weekend, preview only) released through `family_lesson_release`, finalized marks matching the F-01 frame (22 present, 2 late, 1 absent this week), and seven published pieces of work without a grading scale. The password is kept only in `storage/dev/parent-preview.json` and never printed. `down` removes exactly what `up` added; both were run. The class is 7C because a 7B already exists in the same year from another preview.

A signed-in Parent who reaches `v2/account-home.php` ("Your portal is unavailable") is now sent to the Parent Overview, which keeps its own guard. Sign-in code is unchanged. Checks: parent_overview 20/20, account_flow 32, shell 142, route_guards 178. Screenshots with the preview: `docs/engineering/evidence/parent-f01/f01-overview-preview-*.png`. Not independently reviewed.

## 2026-12-19 [Claude] Parent portal: F-02 Attendance and preview for the QA family

F-02 Attendance (`portal/v2/parent/attendance.php`) follows Figma 122:14845 and 122:15773: child and week choice, the week's Present, Late and Absent counts, Late and absent lessons first with subject and teacher, a month table with a caption (Attended means Present or Late), and Something not right?. The office phone is shown only when the school has confirmed one (`academic_school_contact`); otherwise the card says to call the office. The Student portal keeps the shared `family_attendance_page.php`. `family_lesson_releases()` gained an optional limit (default 50, unchanged for existing callers).

`tools/parent_preview_dev.php` now also has `up --qa-family` / `down --qa-family`: the same fictional lessons, marks and work for the child of the existing QA parent. It never creates, changes or removes that parent, child, placement or link. Lessons start after that child's placement began (Monday 14 December, afternoon) and one slot that clashes with an existing lesson is skipped, so the QA family shows 19 present, 2 late, 1 absent. The Sam Quinn preview now has history from the start of the school year (330 lessons) for the month table; down and up were both run for both modes.

Checks: parent_overview 27/27 (Overview and Attendance), shell 142, route_guards 178. Screenshots: `docs/engineering/evidence/parent-f02/`. Not independently reviewed.

## 2026-12-19 [Claude] Parent portal: Overview lessons, first visit preview, F-03 Grades

Overview lessons now open their week in Schedule. The Figma F-01 frame has no prototype link on lessons; the "Welcome / Your request is with the school" frame the owner pointed to is the first-visit state, which already existed. To make it visible, the preview adds a second fictional parent, Jordan Lee (qa-preview-pending@example.test), with a pending request for S-20418; password only in the state file.

F-03 Grades (`portal/v2/parent/grades.php`) follows Figma 122:16480 and 122:17423: child and subject choice, Average (mean of subject averages, whole percent), Graded this term, Waiting for a grade (published, past due, no score), Subjects with no grade yet, Graded work (table with caption; list on phones; each opens the existing assignment detail), By subject (graded first), How this is counted. Letters appear only where the work carries an approved scale; otherwise percentage only (DR-02). The school year is labelled from its dates. The Student portal keeps the shared page.

Preview work now matches the F-03 frame (six graded pieces, Quiz 3 waiting, Art on Friday afternoons). The QA-family mode reuses a subject the child already has published work in, so a name appears once. Checks: parent_overview 38/38, shell 142, route_guards 178. Screenshots: `docs/engineering/evidence/parent-f03/`. Not independently reviewed.

## 2026-12-19 [Claude] Parent portal: F-04 Assignments

F-04 Assignments (`portal/v2/parent/assignments.php`) follows Figma 122:17945 and 122:18690, and the panel in 122:18863. It has search, Subject and Show (All, Due, Waiting for a grade, Graded) filters that apply on change; Apply shows only without script. On phones the search sits beside a Filters toggle (`bs2-family.js` closes it unless a filter is set). The table (with caption) gives Work, Due, Points and a status chip: Open, Due today, Waiting for a grade, Graded: N. Phones get a list. `?work=ID` opens the work panel with subject and teacher, the full due date, points, status and instructions. There are states for an unknown work (404), no work yet and no results (Clear filters). The page heading stays "Assignments" while the panel is open.

The preview adds Science project (due today, with instructions), Homework 5, Book report and Timeline, for 11 pieces in each family. Checks: parent_overview 44/44, shell 142, route_guards 178. Screenshots: `docs/engineering/evidence/parent-f04/`. Not independently reviewed.

## 2026-12-19 [Claude] Parent portal: F-05 Schedule and the F-01 request dialogs

F-05 Schedule (`portal/v2/parent/schedule.php`) follows Figma 123:2700 and 123:3686. On a computer it is one real table with day and period headers and a caption: today's column and the period happening now are marked, and Now is a word. On phones it shows day tabs and that day's lessons, opening on today. It accepts `?week=` (Overview lessons link to their week); a week it does not recognise falls back to the current week with a notice. A weekend day appears only when the school released a lesson on it. States: no lessons in the timetable, no child, not found (404) and unavailable. The Student portal keeps the shared page.

Rooms: released lessons now carry the room of their timetable slot (`timetable_slot` → `school_room`, confirmed rooms only), and Overview and Schedule show "teacher · room". The preview lessons are imported without a timetable slot, so the preview shows no rooms. I did not fabricate slots because school 3's bell schedule, periods and rooms belong to other fictional data. The preview week now follows the F-05 frame (subjects vary by day; Art is taught by Priya Anand).

The F-01 dialogs from the notes frame 122:14636 are built. "Ask for another child" (Student ID, "You are the child's" Parent / Guardian / Other) stores the request in `pending_student_references`, with the same checks and the same CSRF action as Your account (D-013). "Cancel this request?" removes the waiting request after asking. Both dialogs work without script and open as modals with it. Only one request can wait at a time (the table's key), so while one waits the dialog says so instead of showing the form. Still missing from the first-visit frame: the asked date (the table has no time column) and the school phone (no school is known before approval).

Checks: parent_overview 51/51, route_guards 178, shell 142, account_flow 32. A walk-through as the fictional pending parent (cancel, then ask again) returned 303s and the expected notices, and left the data as it was. Screenshots: `docs/engineering/evidence/parent-f05/`. Not independently reviewed.

## 2026-12-19 [Claude] Parent portal: fictional timetable with rooms, F-06 Documents

Owner instruction, kept in my working notes: read each screen's Figma documentation frame (actions, states, dialogs and panels, accessibility) before building it.

Preview timetable (`tools/parent_preview_dev.php`). Each preview family now gets a real weekly timetable for its class:
- teacher assignments, plus one `timetable_slot` per weekday and period, with confirmed rooms: Room 210, 116, 105, 203, 108 and Gym;
- every preview lesson points to its slot, so Overview and Schedule show "teacher · room" as in the frames;
- the periods belong to the preview's own bell schedule, which is cancelled from the start, so it is never in force and school 3's bell schedule is unchanged;
- Science uses Room 116, not 114, because "Room 114" already belongs to other fictional data, and sharing it would tie the two previews' clean-up together;
- a weekend "today" lesson uses Friday's slot.

The preview also adds the fictional school office phone 555-0100, and only when the school has none. `down` removes slots, assignments, periods, the schedule, the phone and any preview room no slot uses. I checked this: after `down` only the earlier fictional rows were left (1 slot, 1 schedule, 6 periods, 2 assignments, no preview rooms).

F-06 Documents (`portal/v2/parent/documents.php`) follows Figma 123:4020 and 123:4254 and the notes 123:4906 ("Closed for now"):
- a notice ("Documents are not available yet") with the school office phone, and only a phone the school confirmed;
- no sample files, which was the change the notes asked for;
- the proposed page with downloads is not built, because it needs real file storage and access checks (Codex); uploading is left out (product and privacy decision);
- states: no child, not found (404) and unavailable. "Loading" and "No documents yet" only apply once documents exist.

The menu still shows Reports instead of Messages until F-07. The Student portal keeps the shared page.

Checks: parent_overview 55/55, route_guards 178, shell 142, account_flow 32. Screenshots: `docs/engineering/evidence/parent-f05/with-rooms-*` and `docs/engineering/evidence/parent-f06/`. Not independently reviewed.

## 2026-12-19 [Claude] Parent portal: Messages in the menu, F-07 Messages, F-06 Documents filled, F-08 Your account

Owner instructions (2026-12-19): put Messages in the Parent menu as in Figma; build Messages and save them in the dev database (no email or SMS); show the filled Documents page, with real downloads and an access check; remove Reports from the Parent portal ("Codex mistakenly substituted Reports for Messages"); build Your account. Each screen's notes frame was read and its states and dialogs are built.

Menu (`family_portal_nav`): the Parent School group is Schedule, Documents, Messages. `portal/v2/parent/reports.php` is deleted; the Student menu is unchanged.

F-07 Messages (`portal/v2/parent/messages.php`, `portal/lib/family_messages.php`; frames 123:5286 / 123:5764, notes 123:6050):
- "Write to the school": About (child · class), To (teachers who teach the child now, "Name · Subject teacher", and the principal as "School office"), Reason, Message (480 characters; "Authorized school staff can read this message." is linked to the field). Sending uses `comm_start()`, which checks the rule again.
- "Earlier messages": the latest item of each conversation about the child, newest first.
- "Urgent or worried?": office phone and "Report a concern", a dialog that sends to the School office only (never to the teacher concerned).
- States: no messages yet, no child, not found, Messages not available (with the office phone), "Message not sent — Your text is still here".
- Nothing is sent outside the database: a parent's message queues no text (texts are queued only when staff write). The "Proposed page" banner is a design note and is not shown.
- Deviation: the frame shows "About Avery Quinn · Documents" for the School office; the service has no such reason, so the reason it has is shown (for example "General").

F-06 Documents, filled (frames 123:4309 / 123:4808, notes 123:4906): a table with Document (title, "PDF · size"), From (School office for the principal, the teacher by name, District office), Added and Download; on phones a list. `portal/v2/parent/document.php` serves a file only through `document_family_open()` (access checked again and logged); anything else is 404. Download links carry name, type and size. States: no documents yet, no child, not found, unavailable.

F-08 Your account (`portal/v2/parent/profile.php`, `portal/lib/parent_account.php`; frames 123:6174 / 123:6962, notes 123:7560):
- One "Save details" for Personal details, Address, Emergency contact and the text choices (fields join one form through the form attribute), a sticky save bar counting unsaved changes by card, and "Leave without saving?" (Keep editing / Leave) when a link or another form is used with unsaved changes (`bs2-family.js`).
- Change password has its own button, the same rule as Codex's account page, and signs every session out. "Current password is not correct — Your password was not changed. Try again."
- Your children (class, "Approved <date>", Approved), and "Ask for another child" / "Cancel request" with the same dialogs as Overview; the request logic now lives in `parent_account.php` and Overview uses it.
- Every field has its autocomplete value; the emergency contact uses "off" so the browser does not fill the parent's own details.
- A phone number is checked only when it changes, so a number already on record in another format can be kept.
- Migration `052_parent_account_choices.sql` (applied to baltimoreschool_dev; down and up tested): `parent_account_contact.other_phone` and `family_message_choice.grade_texts`. The new-grade choice is stored only: nothing sends grade texts yet.
- Deviation: "School news" is labelled "School news and messages from staff", because that one stored choice (`texts`) also covers texts about staff messages.
- The Student account keeps Codex's `family_account_page.php`, which I did not change. Its helpers run the page when included, so `parent_account.php` repeats its limits rather than sharing them.

Shared template: `ui_textarea()` accepts `placeholder` and `autocomplete`.

Preview (`tools/parent_preview_dev.php`, own family only): verified staff memberships for the preview teachers (confirmed by the school's verified Administrator); two earlier messages (Alex Rivera, School office) written directly so that no text is queued; a fictional teacher Morgan Reed; three released documents with small real PDF files in document storage (to Avery or Avery's class only, never the whole school); Sam's fictional address, emergency contact and text choices. `down` removes all of it, files included.

Checks: parent_overview 82/82 (now with Documents download, Messages and Your account; the download check releases and removes its own file), route_guards 178, shell 142, account_flow 32, communications 60, documents 56. The documents test first failed because the preview calendar was released to the whole school; it is now released to the class only and the test passes. A direct check of the password change: mismatch and wrong current refused, change raises the session epoch, a stale session is refused, original restored. Screenshots: `docs/engineering/evidence/parent-f06/filled-*`, `parent-f07/`, `parent-f08/`. Not independently reviewed.

## 2026-12-21 — [Claude] Teacher T-01 Overview filled to the frames

T-01 Overview (`portal/v2/teacher/index.php`; frames 119:17306 / 119:18238, notes 119:18626):
- "Today's lessons — Free periods are shown too": lessons with class and room, and the free periods ("No class") of the bell schedule of today's timetable lessons, else the school's schedule in force (`teacher_day_plan()` in `teacher_attendance.php`). The lesson rows no longer carry a status chip (the frame has none); the warning above still names attendance that is not saved.
- Numbers: Not graded yet (scores missing in draft work that has some scores, from `grade_teacher_works()`), New messages (conversations with unread items, from `comm_list()`), Students "In N classes".
- Messages card: the newest conversations, unread first, with New, opening the conversation; "View all messages". "Messages not available — The rest of the page still works." with Try again.
- Grades to finish: "<work> · Class X · N of M without a score", opening Grades with class, subject and work chosen.
- Take attendance opens the current lesson, outside lesson time the next one (notes). Times are written as in the frames ("9:15", `teacher_time()`).
- Navigation: Overview stands alone at the top without a group label. At 390 the four numbers share two columns without icons.
- Not matched: lesson rows keep the approved 84px minimum height (D-034) where the T-01 frame draws about 66px. Documents stays in the Teacher menu although the T-01 frame does not list it; left for the owner to decide.
- Not checked in a browser: the "No lessons today" and "Messages not available" states (code paths only).

Preview (`tools/teacher_preview_dev.php`, rewritten): its own teacher Alex Rivera (`qa-tp-teacher-<tag>@example.test`; the older `qa-preview-teacher` account belongs to Codex's grades preview and is untouched), verified membership, 112 fictional students in four Science classes (7A/7B are taken by Codex's preview, so they are named 7E/7F), a parent with a 555-01xx phone for all but two students, a cancelled (never in force) bell schedule with own rooms, two weeks of lessons with Period 2 running at the time `up` runs, finalized attendance written directly (no text queued), one unfinished earlier lesson (allow-late), one waiting correction request, work with missing scores, and two family messages through `comm_start()` as parents (0 texts queued). `down` removes everything.

Checks: teacher_portal 62 (one new check on the day plan; HTTP checks on 8091), shell 142, route_guards 178. Links from the page checked in a browser: lessons → Take attendance for that lesson, messages → the conversation, work → Enter grades. Screenshots: `docs/engineering/evidence/teacher-t01/`. Not independently reviewed.

## 2026-12-21 — [Claude] Teacher T-01 Overview measured against the frames

Owner asked for every detail of frames 119:17306 / 119:18238 to be matched. Values were read from the frame (`get_design_context`) and the rendered boxes measured in the browser; at 1440 and 390 every box now has the frame's position and size (page header, alert, numbers, columns 752 / 392, lesson rows 66 / 82 / 60, message items 133, grade items 78, sidebar items).
- Teacher-only CSS (`.bs2-app--teacher`, T-01 classes in `bs2-portal.css`): sidebar sections 22 apart, page header actions aligned to the bottom, 16 px content gaps, 24 px top padding at 390, card heading / subtitle / content 8 apart, Lesson block, Message item and Record item values. The shared shell keeps the pilot values of the Principal baseline, so other portals are unchanged (the Principal pixel regression was not re-run; no shared rule changed).
- Teacher menu as in the frames: Documents removed (the page itself is unchanged and still opens by its address), no count on Messages, icons Assignments = note, Roster = school, Reports = file-text.
- The lesson rows of T-01 no longer use the 84 px minimum (D-034 stays for the timetable cells); the frame draws 66.
- "Today’s lessons" with the typographic apostrophe; chevrons 18 px.
Checks: shell 142, route_guards 178, teacher_portal 62. Screenshots replaced in `docs/engineering/evidence/teacher-t01/`. Not independently reviewed.

## 2026-12-21 [Claude] Teacher preview on the shared QA teacher

- `tools/teacher_preview_dev.php up --qa-teacher` loads the same fictional classes, lessons, attendance, work and family messages, taught by the shared QA teacher (qa-teacher@example.test) instead of a new account. Purely additive: that account, its password and its earlier lesson are not changed; `down` removes only what `up` added. It gives that teacher a verified membership only if it has none.
- Loaded in baltimoreschool_dev (112 students, 39 lessons, 7 pieces of work, 2 messages, 0 texts queued). Signed in as the QA teacher from the home page: landed on the Teacher Overview with full data (evidence `docs/engineering/evidence/teacher-t01/overview-qa-teacher-1440.png`). Class names show 7E/7F because 7A/7B are used by another preview. Not independently reviewed.

## 2026-12-21 [Claude] T-02 Take attendance measured against the frame; "portal unavailable" on refresh

- Cause of "Your portal is unavailable" after a refresh: each preview reload deleted the preview teacher account and made a new one, so a signed-in session no longer matched any account. Now the preview runs on the shared QA teacher (kept across reloads) and `teacher_preview_dev.php reload` swaps the data in one step. No authentication code was changed.
- T-02 (frames 120:13105 / 120:15703, notes 120:16495 read first): the existing page already had every listed action, state and dialog. Teacher-scoped CSS now matches the frame box for box at 1440 (picker 138, counts at 344, roster card 2184, roster header 42, rows 62 at 70 pitch, mark options 104, 13px source text, save bar radius 14) and 390 (picker 222, rows 186, full-width search, Mark all present 243 + Reset 73, save bar 120 with floating elevation). The phone frame has no "Mark all present fills…" note, so it is hidden below 768 px. Search also matches the student ID (frame placeholder "Search by name or ID"). With no unmarked students the note now says "Every student has a mark. Mark all present changes nothing."
- Checked in a browser as the QA teacher: marking updates counts and "Unsaved change"; Mark all present filled only the 3 unmarked rows (D-030); Reset asks first ("Reset the marks?"); search filters; save keeps marks after reload and sent no message. Tests: shell 142, route_guards 178, teacher_portal 62 pass. The preview cleanup now also removes a reviewed attendance period that another tool had built only on the preview lessons (no opportunities of its own). Evidence: `docs/engineering/evidence/teacher-t02/`. Not independently reviewed.

## 2026-12-21 [Claude] T-02 attendance mark and record source details

- Mark options as the Mark option component (112:3044): 8 px corners (were 10), Unmarked selected in Label/Strong 13/18, "Unsaved change" in Selection/Text.
- Auto-marked: a saved absence confirmed from a T-03 Auto-absence suggestion (absence_suggestion, still Absent in the latest revision) shows "Auto-marked" and Locked options (nested surface, secondary text, the Absent choice keeps its selected look), read only as the notes say. teacher_save_attendance() keeps that absence whatever is posted. This replaces the earlier deviation in which such marks showed as Manual.
- Preview: the lesson running now has a saved draft as in the frame (Manual marks, one Auto-marked absence, six not marked yet).
- Checked in a browser as the QA teacher: marking three rows gives the frame's 21/2/2/3 and "3 unsaved changes"; the locked row ignores clicks; a forced change to it was not saved. shell 142, route_guards 178, communications 60 pass. teacher_portal_test stopped before its first check at 19:44 local (it creates a lesson 150 minutes ahead, which crosses midnight in the school's time zone in the evening); it passed 62/62 earlier today and was not re-run after this change. Not independently reviewed.

## 2026-12-21 [Claude] T-04 Enter grades and Results: finishing pass against frames 120:18158, 120:20185, 120:20514, 120:21488

Built from the T-04 notes (120:22023). Not independently reviewed.
- Enter scores: full-width data table (Student fills, Score 150, Result 170, Status 190; header 38, rows 62, error row 73), Score field with "of 50" inside the box, Grade value (percentage then letter, or clock + "Not graded yet"), Exception and Changed rows, search "Search by name or ID", count line as a status region, phone cards (name in Heading/Section, field 112, result and status on the right). The old table shared the class `ui-grades` with a list style (display: grid), which squeezed it; it is now `ui-scoresheet`.
- Notes states and texts: Loading "Loading scores / Fetching …" while a picker changes; Empty "No assignments in this class / Create an assignment first."; Unavailable "Scores not available / Nothing has been changed. Try again in a few minutes."; Lock "You cannot open this class / You can grade only your own classes." + Go to overview; success "Grades saved / N score(s) for <assignment> at <time>."; error "Grades not saved / Your scores are still on this page. Save again."; dialog "Leave without saving? / N score(s) not saved and will be lost." (Keep editing, Leave) for links, tabs and pickers. Field names carry the student, the assignment and the maximum; an error is linked to its field and counted in the bar.
- Results: four metric cards, Scores by group (chart bar rows, inline from 768 px, stacked on phones), Highest to lowest (table; record items on phones; "Show all N students"), Not graded yet, How this is counted. With no approved scale the groups card says so (G-1).
- Default choice: with nothing chosen the page opens the newest due draft that still has scores to enter.
- Deviations (documented, not design changes): the phone frame has no search or count line, so they are hidden below 768 px; the frame's reasons ("Absent on 4 December", "Nothing handed in") are not recorded by the application, so Not graded yet reads "No score saved · due <day>"; the History card of the earlier build is not in the frame and was removed; at 390 the "Not graded yet" metric label wraps to two lines (library metric card, 2 px taller).
- Preview: Homework 2 of 7B is out of 50 with the frame's spread (11 A, 9 B, 5 C, 1 D, 0 F; 2 not graded).
- Checked in a browser as the QA teacher at 1440 and 390: boxes match the frames (picker 106/274, toolbar 104, table at +116, rows 62/73, phone cards 114, save bar 72/120, metric cards 278×156, cards 290/472/234/152); typing, errors, counts, search, the leave dialog (also restoring a picker), the 422 alert and a real save work. shell 142, route_guards 178 pass; grade_work_test skipped because other preview data ('grades-5a18f6') is loaded in the shared dev database; teacher_portal_test not run (refuses while the preview is loaded). Evidence: docs/engineering/evidence/teacher-t04/.

## 2026-12-21 [Claude] T-04 search kept on phones (owner request)

- The Grades search and count line now show below 768 px at the owner's request (the phone frame has none). This replaces the T-04 deviation that hid them. Evidence `docs/engineering/evidence/teacher-t04/grades-390-search.png`. Not independently reviewed.

## 2026-12-21 [Claude] T-05 Assignments: pixel pass against frames 122:8567 and 122:10125

Built from the T-05 notes (122:10358). Not independently reviewed.
- One list, sorted by what still needs grading: N to grade and Returned first, then Open by due day, then work that is fully graded or in review (newest first). The review-extension statuses (Ready to send, In review, Approved, Published, Withdrawn) stay, as decided on 2026-12-18.
- 1440: search "Search assignments" (320, search icon, placeholder "Title"), Class and Type selects (200 each), "N assignments", and a table at +116 (header 38, rows 62; Due 100, Points 90, Graded 120, Status 160 with 12 px inset, Actions 120), with 30 px status chips and the Grade / Edit text actions (the title is included for screen readers).
- 390: search plus a Filters button. Filters opens Class and Type in a side panel ("Show assignments", "Clear filters"). Each assignment is one link (78 tall, 98 when the text wraps) with the status chip and a chevron.
- Create and Edit in the 440 px side panel from the right (header 77, padding 24, fields 16 apart, Type and Class 188 each, Instructions 120 tall, an action bar with Cancel and the 161 px primary button). Labels and texts as in the notes: "Share of the term grade (optional)", "0 to 100 %", "Leave empty to count all work equally." (true: academic_reports weights only when every piece of work has a share), "Instructions", "What should students do?". Opening moves focus to Title; closing returns it to the button (or to the row's action after Edit or a save).
- States: Loading "Loading assignments / Fetching your classes." while a filter applies; Empty; No results "No assignment matches / Clear the filters to see all." (also live while typing); Unavailable with Try again; error alert "Assignment not created / Your text is still here. …".
- Deviations (documented, not design changes): the notes' success text "Class 7A can see it now" is not true in this application (families and students see work only after the principal publishes it), so the alert reads "<title> was created / Class X sees it after the principal publishes it. Enter scores on Grades when the work is in." After creating, the teacher stays on Assignments (it used to open Grades). Due date stays MM/DD/YYYY. The panel has no description line (the frame has none). Phone panels have square corners. The row reached after a save is lightly highlighted (selection fill).
- Preview tool: `down` also removes work a tester created in the preview's own classes (a test create stopped the reload before).
- Checked in a browser as the QA teacher: boxes match the frames (1440 search 320×72 at 190, selects 200, count at 274, table at 306, chip 105×30 at 1117; 390 search 244 + Filters 102×48, list at 342, items 78/98; panel 440, header 77, fields 188, textarea 120, button 161). Live search ("quiz" → 2 of 7), no match, the phone filter panel (a change waits for Show assignments), the desktop filter with the loading state, a refused create (focus on Title), a real create (alert, focus on the new row's Edit), Edit and close all work. The preview was reloaded afterwards (7 pieces of work, 0 texts queued). shell 142, route_guards 178 pass; grade_work_test skipped (other preview data 'grades-5a18f6'). Evidence: docs/engineering/evidence/teacher-t05/.

## 2026-12-23 [Claude] T-06 Roster and student record: finishing pass against frames 122:10676, 122:11773, 122:11956, 122:12512

Built from the T-06 notes (122:12864). Not independently reviewed.
- Fixed: the roster showed raw class references ("academic-class:450"); classes now read "Class 7E" in the list, the filter and the count line.
- Roster: T-05 toolbar (search with icon, Class and Sort by selects of 200; on phones a Filters button and side panel, applied with "Show students"), "Showing 1–20 of N students in Class X", a table as in the frame (Student with avatar, the name as row header and link to the record; Science average 140 right-aligned; Attendance this week 210; Family contact 210; Actions 110 "View"), phone record items "Average 92% · 1 absent" / "always present" with a chevron, pager. Loading "Loading students / Fetching your classes." while a filter applies; Empty, No results, Unavailable and the lock state as in the notes.
- Subject average and grades: new `portal/lib/teacher_roster.php` reads the teacher's own scores of open, unwithdrawn work in the classes and subjects they teach now (drafts included, as on T-04; families see scores only after the principal publishes them). The average uses the rule of report_results(): weighted by share of the term grade when every scored piece has one, otherwise equal. A student with no scores shows "—" (row) or "No scores yet".
- Student record: summary card (avatar 44, name, "Student · Class X", Active chip, Message family, four facts), Science grades (percentage and letter, or clock + "Not graded yet"), Attendance in Science (three count tiles, lesson record items 78 tall with the mark chip, still linked to the lesson), Family, What you see here; on phones "Back to roster" replaces the breadcrumb and facts are label/value rows. Message family opens Messages with this student chosen (messages.php?write=1&student=…).
- Deviations (documented, not design changes): no student ID (no verified source), so the class stands under the name, in the first fact and search is by name only ("Name" placeholder); no grade level; the family's name and number are never shown (roadmap V2-04: only the sign), so Family contact reads "Phone on file" or "No phone number" and the Family card says the office keeps names and numbers; lesson rows give class and time instead of a room; pages hold 20 students (the frame shows 8); the record's lesson rows have no chevron, as in the frame, but stay links.
- Checked in a browser as the QA teacher at 1440 and 390: header cells at the frame's x positions (average ends 831, attendance 843 + 12 inset, family 1065, actions 1287–1397), rows 62; phone search 244 + Filters 102, items 78; the phone filter panel applies on Show students ("28 students in Class 7F"); no results; lock state for a student outside the classes; Message family lands on Messages with the student chosen. shell 142, route_guards 178, legacy_relationship_containment 18, teacher_portal 62 (preview down for the run, then loaded again: 7 pieces of work, 0 texts queued). Evidence: docs/engineering/evidence/teacher-t06/.

## 2026-12-24 [Claude] T-02 attendance: lesson not started keeps the frame layout

- Owner report: before a lesson started, the page showed read-only "Not marked" chips without the mark buttons, Mark all present, Reset or the helper line, so it did not look like frame 120:13105.
- Change in `portal/v2/teacher/attendance.php`: every lesson that is not final (not started, a future day, an earlier unfinished day, a closed day) now shows the full mark buttons, Mark all present, Reset and the helper line, disabled, with the existing alert explaining why. Final lessons are unchanged (read only, Ask for a correction, DR-18). No server rule changed: a save before the start is still refused.
- The notes (120:16495) list no "not started" state; this is a documented deviation for the owner to confirm.
- The preview data was reloaded so that Period 2 is running now (its lesson times follow the clock at load).
- Tests: shell_test 142, route_guards 178, teacher_portal_test 62 pass (preview down during the run, reloaded after). Evidence: `docs/engineering/evidence/teacher-t02/attendance-*.png`. Not independently reviewed.

## 2026-12-24 [Claude] T-09 Reports finishing pass (frames 159:45311, 159:45760)

- Read first: SCREEN_SPECIFICATIONS T-09 and its approved update (D-043, academic reports), and V2_14_REPORTS_HANDOFF.
- The page opens with Attendance of my lessons shown for this school week (Monday to today), as the frame does. Dates show and are typed as "7 December 2026"; MM/DD/YYYY is still accepted; a wrong date says "Enter the date as day, month and year, for example 7 December 2026."
- New report "Replies from families" (in the select and in Reports you can make): conversations of this teacher (through comm_list()) about a student taught now with a parent message in the period, and how many the teacher answered after it. Counts only, no message text. The table (Class, Messages, Answered, Waiting) is not drawn in Figma: a design extension from existing components, for the owner to confirm. This closes the "left out until V2-15" note of the V2-14 handoff.
- Academic reports subtitle is the frame's "Prepare the part of your subject" (the term stays in each row). Record items 78 tall with a divider and 8 between; 30 px status chips; columns 752 / 392 with 16 between; report table rows 42 with a plain total row and the frame's column widths; on phones a compact Class, Present / recorded, Rate table instead of stacked cards.
- Menu: Documents added to My classes (approved update: "Entry Documents in My classes", DR-25). This changes every teacher page's sidebar.
- Tests: shell_test 142, route_guards 178, teacher_portal_test 62, academic_reports_test 48 pass (teacher preview down for the last two; with it loaded, academic_reports_test stops at "the card lists the class with 2 of 3 ready" because the preview's classes share the term). tools/design/cdp_reports.mjs not run (needs the reports preview). Evidence: docs/engineering/evidence/teacher-t09/. Not independently reviewed.

## 2026-12-24 [Claude] Principal portal takeover: P-01, P-03, P-04 fixes and P-09 Parents built

- Owner asked Claude to take over the Principal portal from Codex. Codex's uncommitted work was committed unchanged at the owner's request (39d1692); Claude's fixes are separate commits (e07456e, 4d6dc95 and this one).
- P-04 Schedule: "Allow a shared room?" now follows the update 161:18901 (room · day, period under the title; Classes and "Students and places"; first and last day with MM/DD/YYYY help; reason last; frame state titles; phone order). The grid could not be checked with lessons: the QA school's bell schedule in force (set by a grades preview) does not hold the periods of the existing lessons, so 69 lessons are outside it. Data, not code; not changed.
- P-09 Parents (frames 119:13936, 119:14563, 119:14836, 119:15467, notes 119:15631; family record update 159:19700, 159:20037), new `portal/v2/principal/parents.php`, `portal/lib/principal_families.php`, `bs2-principal-parents.css`:
  - Requests: "Waiting for your decision" (10 a page) with Review; "Review request" compares the relationship, the student reference typed at registration, the parent's name and phone with the enrolment record, in words (matches, different, Not given, Not on record), with "One detail is different" when needed; Approve link is never chosen in advance. "Decline request?" needs a reason for the school record. "Decided this month" as a table (phone: record items). "Request already decided" names who decided and when.
  - Families: search (parent or child name), Link filter, table and phone cards, View opens the family record.
  - Family record: guardian card (Email, Phone, Account made), Children (Remove link asks for a reason; waiting children have Review), Decisions about this family, Account (email confirmed, last signed in "Not available"). On phones "Back to parents" replaces the breadcrumbs.
  - Decisions and removals go through Codex's school_review() (B1-12) with evidence "enrollment_record" and the reason key as the reference. Waiting means undecided (pending, or a legacy "approved" never checked) from a guardian with a confirmed email; the Students list now uses the same rule for "Request waiting".
- Deviations for the owner: "Help with sign-in" for families and its two dialogs are left out (V2-11, no family code service); "Message a family" is not drawn and not built; no printed student ID exists, so the reference is compared with the internal id; a removed link shows the chip "Link ended" (Family link component note).
- Checked in a browser as the QA principal at 1440 and 390: both tabs, the family record, Review, Decline and Remove dialogs; refused paths that change nothing (expired form 400, decline without reason 422, opening a decided request, a family of another school 404). Not checked: an actual approve, decline or removal, because each would change the shared QA fixtures and cannot be undone; this needs the owner's go-ahead or a dedicated fixture.
- Tests: shell_test 142, route_guards 178 pass. principal_portal_test cannot run ("A free confirmed synthetic school day is required"; shared dev data from other previews). Evidence: docs/engineering/evidence/principal-p09/. Not independently reviewed.

## 2026-12-24 [Claude] Principal Documents removed (D-048)

- Owner decision: remove P-12 Documents from the Principal portal. Removed the menu entry, the routes and `portal/v2/principal/documents.php` and `document.php`; the document form actions of the principal are gone. Service, migration and the teacher, student, family and administrator pages are unchanged.
- Open for the owner: teacher documents waiting for a principal's release can no longer be released; cdp_documents.mjs principal checks no longer apply.
- Checked: the menu lists Dashboard to Administration without Documents; documents.php answers 404. shell_test 142, route_guards 178 pass. Not independently reviewed.

## 2026-12-24 [Claude] P-08 teacher record against the frames (161:21937, 161:22342, notes 161:22557)

- Read first: SCREEN_SPECIFICATIONS P-08 and its update "Teachers, subjects and classes" (D-043), and the Notes frame.
- `portal/v2/principal/teacher.php` now uses the record layout of P-07: header (avatar, "Teacher · <subject>", status chip, Employee ID, Department, Classes, Students), then Classes and Attendance to finish on the left, Contact and Account on the right. "Back to teachers" replaces the breadcrumbs on phones.
- Classes: a table (Class with subject, Students, Lessons a week, Average) of the teacher's current assignments, with "Change subjects and classes" below it; record items with a chevron on phones (they open the class schedule). Students = placed in the class today; Lessons a week = timetable lessons of the assignment in force today; Average = mean of the students' term results from approved, open grade work (report_results()); "Not graded" when there is none. New `principal_teacher_classes()` in principal_directory.php; principal_teacher() also returns the phone.
- Attendance to finish: this teacher's lessons of the newest reviewed week without a saved mark for every student (the P-03 "Not recorded" rule), "Class · Period", "Day date · N students without a mark", neutral "N missing" chip, opens the lesson.
- Subjects and classes is now the side panel of the Notes (440 px from the right, header, body, actions). Checkboxes say only "New" or "Taught by …" (own classes no longer show "Since …"); From has no help text, as drawn. "End <subject> in Class <name>?" says "<name> loses access after the last day"; End assignment is the primary button, as drawn. Turn off says how many lessons a week still need a teacher (spec text), or "Records stay." when none.
- Fixed a data-loss path in the save of the panel (Codex's code): an assignment of the same subject in a class of another grade is not listed in the panel, so it was not sent and counted as cleared; saving would have ended it. Only classes the panel lists can be cleared now. Found with the QA teacher (Science in 8A and 8C, a grade 7 subject); checked that clearing 7F now asks "End Science in Class 7F?" with 5 lessons.
- The Reviewed lessons table (not on the frame) is gone; lessons are reached from Attendance to finish, P-03 and the schedule.
- Deviations for the owner: Edit details and Help with sign-in (V2-11) are left out; Employee ID, Department and Last signed in have no source and show "Not available".
- Checked in a browser as the QA principal at 1440 and 390: record with classes (teacher 471), record with an unfinished lesson and no assignments (5817), the panel, the end dialog (reached without saving), the turn-off dialog, and that the save form carries the checked classes and From. Not checked: an actual save, end or turn-off (they change shared QA fixtures). tools/design/cdp_timetable.mjs and cdp_staff_controls.mjs were updated to the new markup but not run (both save changes).
- Tests: shell_test 142, route_guards 178 pass; principal_portal_test still cannot run (shared dev data). Evidence: docs/engineering/evidence/principal-p08/. Not independently reviewed.

## 2026-12-25 [Claude] P-02 Analytics against the frames (120:30125, 120:30965, notes 120:31466)

- Metric cards: 14 px inset, 6 px gap, 36 px heading row, proportional numerals (CR-06); 156 px on phones as drawn.
- Cards: 8 px between title, subtitle and content (was 12).
- Grade distribution: chart bar rows of 32 px, 8 px apart, 112 px label, 12 px gaps, 88 px value, 712 px wide; scale note in Caption 12/16 8 px below. Phones: label and "N students (share)" on one line with the track below, rows 12 px apart (91:4132).
- By subject: cell widths 120, 110 and 130 px with 12 px gaps and 14 px inset; subject in Label/Strong, teachers in Caption. Phones: record-item spacing.
- Students to support: record items of 78 px with an 18 px chevron, 8 px apart. How this is counted: key-value rows of 22 px, 8 px apart, halves of equal width.
- Deviation: the phone subject list has no chevron, because opening a subject is Proposed and not built; a chevron with no destination would mislead.
- Not verified: how a screen reader announces the distribution on phones, where the table rows are laid out as a grid.
- Evidence: `docs/engineering/evidence/principal-p02/`. Not independently reviewed.

## 2026-12-25 [Claude] P-03 lesson page against the frames (159:43624, 159:44642, notes 159:44960)

- Layout: the lesson summary spans the page (24 px inset, three facts of equal width), then Marks beside a 392 px side column.
- Marks table: Student, Saved mark and Request (150 px), Actions (110 px) with text actions Review and Correct; an empty Request cell when nothing was asked; no row highlight. Phones: record items with the mark chip and a chevron that open Review or Correct; "Back to attendance" instead of the breadcrumb.
- Dialogs as in the notes: "Correct this mark?" with the teacher's request (saved mark, asked by and time, the teacher's words, New mark Present/Absent/Late, Your reason, Keep [mark] / Correct mark); "Keep the saved mark?" (Reason, "[teacher] sees this text.", Back / Keep [mark]); "Correct this mark?" without a request. Phones: main action first, full width.
- Reasons are 5 to 300 characters (spec), checked on the page before any service call.
- States: "[Student] is now [mark]" / "The old mark is kept in the history."; "Already decided" with the decision time; "The mark was not corrected" / "Nothing was changed. Try again in a few minutes."
- Fix: the Reports lesson link used `id=` and opened "not found"; it now uses `session=`.
- Deviations: no student ID under the name (no source, as on P-07); the families paragraph stays out until family notices exist (Codex's earlier note); a request applies only the mark the teacher asked for, because the request service has no other mark, so choosing another mark shows "This request asks for Late. For another mark, keep Present, then correct the mark."; focus is not moved to the result message (the alert is announced as a status).
- Checked in the browser without writing: a 3-character reason is refused; another mark on a request is refused; the request stayed waiting. Not run: a real correction, apply or keep, and `tools/design/cdp_principal.mjs` (updated for the new notices and the required reason), because they change the shared QA data.
- Tests: shell 142 passed, route guards 178 passed. Evidence: `docs/engineering/evidence/principal-p03-lesson/`. Not independently reviewed.

## 2026-12-25 [Claude] P-04 Schedule page and lesson panel against the frames (118:3600, 118:4357, notes 118:4708)

- Header: Add lesson sits on the header's last line; 16 px to the first card; cards 8 px between title, subtitle and content; 16 px around the decision alert (it touched the timetable before).
- Week grid: Timetable header and row in Label/Strong with a Caption line, lesson blocks of at least 84 px in Body/Strong and Body/Small, free cells on the canvas colour; 8 px between the head and the first row (Chrome doubled it). The current day keeps its tint and now also says "Today", as the Timetable header component asks.
- Needs a decision: record items 8 px apart with the 30 px chip and an 18 px chevron.
- Add lesson / Change lesson is now the side panel of the notes (header and actions with dividers, 440 px), not a centred dialog. "Remove this lesson?" keeps the centred dialog (not drawn) with the title spacing of the drawn dialogs.
- Phones: day tabs between the alert and the card; the card shows the day; Lesson block rows (76 px time column, 12 px inset).
- Fix: the Change panel never showed its "Needs a decision" note (the lookup held lessons, not decisions, and missed lessons outside the bell schedule).
- Not changed: the phone shell starts the page title 8 px higher than the frames on every portal; the QA data has 69 lessons outside the bell schedule, so the decision list is long and the grid shows "No class" while the subtitle counts the lessons.
- Not run: saving, changing or removing a lesson, and `tools/design/cdp_timetable.mjs` (its selectors still fit), because they change the shared QA data.
- Tests: shell 142 passed, route guards 178 passed. Evidence: `docs/engineering/evidence/principal-p04/`. Not independently reviewed.

## 2026-12-25 [Claude] P-05 Communications page and review dialogs against the frames (161:19627, 161:20006, notes 161:20718 and 118:6060)

- Cards: 8 px between title, subtitle and content; form fields 8 px apart; Key value rows as the component (label Body/Small, value Body/Default on the right, 12 px apart, rows 8 px apart). Message rules always says "Set by the approved policy" (spec update: it says the approved rule; "Kept for" stays "Not set yet"). The reviewer card's text is content, not a subtitle. Measured at 1440: every field, button and card starts where the frame puts it (compose 454, reach 174, rules 198; subtitle 53, fields 81/161/241, button 393).
- Helper under Message: "[n] characters." then "160 fit in one text message." for families, or "Shown in the portal, not sent as a text message." for students and teachers, on the server and while typing. For students the text under the title counts them: "[n] students see it on their Overview. They cannot answer." (the count call answers students too).
- Review step as drawn: "Review message" with the group as the description, then Families, Text messages, No phone number and Length 16 px apart, then the text (118:6172); "Send to all families?" is the 400 px confirm dialog with the count (118:6205); "Review announcement" for students with Students, Show until (MM/DD/YYYY. At most 30 days), the text and the info alert "Only in the student portal" (161:20911); button "Show to [n] students". Teachers get the same dialog with "Only in Messages".
- Show until is asked in the review step (spec), not in the form; a wrong date keeps the dialog open with the error at the field, and nothing is sent.
- Open a conversation: description "Your name, the reason and the time are recorded", Conversation is a select (it was radio buttons); the Search button stays so the dialog works without script. Not seen in the browser: the QA principal is not a named reviewer, and naming one changes shared data.
- "1 students" in the class list now reads "1 student".
- Kept, as recorded by Codex in the V2-15 handoff: "Your conversations" (the only place where family replies are found), the Teachers audience and the Recipients column.
- Not run: sending, taking back, opening a conversation as a reviewer, and `tools/design/cdp_communications.mjs` (updated for the select, the review-step Show until and the new key values), because they change the shared QA data. The read-only conversation page (161:20214) was compared in code only for the same reason.
- Tests: shell 142 passed, route guards 178 passed. Evidence: `docs/engineering/evidence/principal-p05/`. Not independently reviewed.

## 2026-12-25 [Claude] P-06 Publish reports and Review one report against the frames (159:48769, 159:49162, 159:49436, 159:50176, dialogs 159:50734 and 159:50770)

- Academic reports: no breadcrumbs, the header button lines up with the bottom of the title, columns of 1fr and 392 px. Cards have 8 px between title, subtitle and content. Class rows are 62 px with the 30 px chip centred, 12 px apart. "Before you publish" uses the Key value rows, with the note in Body/Small. Earlier publications are record items 8 px apart. Measured at 1440: button 130, classes card 190 (752 wide), rows every 74 px from 271, the second card 200, earlier publications 406.
- Publish dialog: the description names the classes and the report, then the key values Students and "Parents with an approved link", then the info alert "They can read them at once" (16 px apart). The missing-subjects warning and its checkbox stay.
- Review one report: Person summary panel with 24 px padding. The facts are Student ID, Subjects and Version. Student ID reads "Not available": the institution has not supplied student numbers; the student record page does the same. Results table: Result column 110 px, Letter 90 px, rows 62 px, header 38 px; measured text edges at 870 and 894, as in the frame. Attendance and About this report use the Key value rows. Comments are record items.
- Return a subject: "What should change?" is now the placeholder, and the hint is "[teacher] sees this text." Measured positions match the frame within 2 px (actions 343 against 342, height 412 against 410). If several subjects can be returned, the hint says "The teacher sees this text.", because it is rendered before a subject is chosen.
- Phone: a back link "Back to academic reports" replaces the breadcrumbs. The chip sits on its own row above two equal buttons. The facts become key values, and the results become record items reading "Teacher · result · letter".
- Fix: "all 1 subjects are in" now reads "the 1 subject is in".
- Kept, not drawn: the Previous and Next student buttons (they move through the chosen classes one student at a time; not in the frames, needs an owner decision), the Versions card and the Take back dialog (states the frames do not draw).
- Not changed: the phone shell starts the page title 8 px higher than the frames on every portal.
- Not run: publishing, returning a subject and taking a report back, because they change the shared QA data. The dialogs were opened read-only through their links.
- Tests: shell 142 passed, route guards 178 passed. Evidence: `docs/engineering/evidence/principal-p06/`. Not independently reviewed.

## 2026-12-25 [Claude] P-11 Your account against the frames (118:22954, 118:23411)

- Columns of 1fr and 392 px, 16 px under the page header. Cards have 8 px between title, subtitle and content. Field rows are 8 px apart, with 16 px between the two columns and 4 px from label to control. The email field uses the read-only fill and the divider outline; it was green with the control outline. School information uses the Key value rows. In Sign out, the text and button are 8 px apart.
- Measured at 1440: cards 190 and 452, fields 267/347, password fields 529/609, Change password button 689, side card 190, save bar 766. These match the frame within 1 px. The Sign out card starts 30 px higher than in the frame, because the Employee ID row is left out (deviation already recorded: no verified source).
- Phone: paired fields stack 16 px apart; the save bar puts the status above a full-width Save details button.
- Checked without saving: editing a field turns the save bar status into "1 unsaved change / Personal details", as in the frame.
- Not built: "Leave without saving?" is Proposed in the spec, so it was not built. Nothing was saved and no password was changed (shared QA account). The page calls Codex's password service but does not change it.
- Not changed: the phone shell starts the page title 8 px higher than the frames on every portal.
- Tests: shell 142 passed, route guards 178 passed. Evidence: `docs/engineering/evidence/principal-p11/`. Not independently reviewed.

## 2026-12-26 [Claude] Principal phone pass: every screen at 390 against its frame

Covered this session: P-01 Dashboard (116:9065), P-06 Reports (159:48458), P-07 Students (120:32645) and Student record (159:37479), P-08 Teachers (119:12484) and Teacher record (161:22342), P-09 Parents (119:14563), Families (119:15467) and Family record (159:20037), and P-10 Administration (119:16758). P-02 to P-06 and P-11 had their phone check earlier in this session.

- Dashboard, phone only (the 1440 baseline is untouched):
  - the period select sits 16 px under the heading and 12 px above the first card;
  - the coverage panel follows the component: 22 px heading row and 5 px between parts, 106 px tall;
  - the metric cards are 156 px tall, with the label in Body/Strong, the value in Metric/Standard and the context in Body/Small; 13 px padding plus the border keeps Figma's 145 px text width;
  - the daily records have 42 px rows, 8 px under the heading;
  - the hero uses Gradient/Feature, as the 390 frame does. The 1440 baseline keeps Codex's flat colour.
  - Measured: every card starts where the frame puts it, within 1 px.
- Reports:
  - Attendance by class on phone has a one-line 38 px header and 42 px rows, with column positions as in the frame. The class `p06-att` keeps the Teacher report's 37 px rows.
  - The card subtitle and notes are in Body/Small, with heading, subtitle and content 8 px apart.
  - The page header is one gutter above the content. At 1440 the cards now start at 190 and 612, as in the frame; they were 196 and 618.
- Students, Teachers, Parents, Administration: the content starts one grid gutter under the page header (16 px at 1440, 12 px at 390). At 1440 it was 22 px (content at 196 instead of 190). The Parents tabs use the same gutter, and the Parents card subtitle is in Body/Small.
- Record pages: the back link has 12 px under it on phone (Principal only; the Teacher portal keeps its own). On the family record the status chip is 12 px under the name.
- Administration, phone: Staff accounts and Rooms use record items (78 px, 8 px apart, 12/12/25 inset, divider below), with the chip and chevron centred on the two-line text. The card spacing follows Card 116:812. Staff accounts is 486 px tall, as in the frame.
- Differences left, all from data or recorded deviations: longer QA names wrap to more lines; Rooms lists all ten rooms; Reports keeps the reviewed-period select instead of From/To dates. Edit details, Add student, student and employee IDs, the record tabs, Change class and Help with sign-in are recorded as deferred.
- Not changed: the phone shell starts the page title 8 px higher than the frames on every portal.
- Not seen: the read-only conversation page (161:20533), because it needs a named reviewer.
- Tests: shell 142 passed, route guards 178 passed. Evidence: `docs/engineering/evidence/principal-phone-pass/`. Not independently reviewed.

## 2026-12-26 [Claude] Back link returns to the previous screen (D-049)

- The owner asked that "Back to …" on record pages become "Back" and return to the screen the person came from. This is now done on the teacher, student, family, lesson and report pages, through `principal_back_href()` in `portal/lib/principal_portal.php`.
- Checked in the browser at 390, by clicking:
  - Administration → teacher: Back goes to Administration. After the Turn off dialog was opened (not confirmed), it still goes there.
  - Teachers → teacher: Back goes to Teachers.
  - Opening the URL directly: Back goes to Teachers.
  - Students page 2 → student: back to page 2.
  - Families page 2 → family: back to that page.
  - Family → student: back to the family.
  - Academic reports → Review chosen classes → Next student: Back goes to Academic reports.
- Only a same-host Principal page is accepted as the target. Anything else, or no referrer, falls back to the list.
- Tests: shell 142 passed, route guards 178 passed. Not independently reviewed.

## 2026-12-26 [Claude] Account menu and Leave without saving (D-050)

- Designed in Figma for owner review (page 13, section 262:18050: account menu at 1440 and 390, the dialog over P-11 at 1440 and 390, and notes). The owner approved, then Claude built both.
- Account menu: `templates/shell/app.php`, `bs2-shell.css`, `bs2-shell.js`. Menu with Your account, a divider and Sign out (a POST form with the sign-out token). Opening moves focus to the first item; arrow keys, Home and End move; Escape closes and returns focus to the chip; Tab or a click elsewhere closes it.
- Leave without saving: `portal/v2/principal/account.php`, `bs2-principal-account.css`, `bs2-portal.js` (opt-in `data-bs2-leave`). It asks before a link, the account menu or the Sign out button is used with unsaved changes. Keep editing has focus first. Reloading or closing the tab shows the browser warning.
- Measured against the frames: the desktop menu is at 1172, 62.5, 240 × 103 (frame: 1171, 63, 240 × 103); the phone menu right edge is at 374 (frame: 374). The dialog is 400 × 166 with the title 24 px from the top and the buttons 98 px down, as in the frame; on phone it is 358 × 206, with Leave above Keep editing.
- Checked by clicking: Keep editing keeps the change; Leave goes on without saving; with no changes nothing asks. Leave was not used on Sign out.
- Not checked: the other portals in the browser, where the menu also appears; the browser beforeunload warning (headless). Tests: shell 142 passed, route guards 178 passed. Evidence: `docs/engineering/evidence/principal-account-menu/`. Not independently reviewed.

## 2026-12-26 [Claude] Teacher portal walk-through and the three missing pieces

- Walk-through: 53 pages and dialogs reached by a crawler logged in as the QA teacher, no console errors. Report given to the owner.
- Built after the owner said yes:
  1. T-07 lesson dialog (notes 120:9315): ?lesson=<session> on Schedule. Title, day, period and time; Room (slot room, "Not recorded" without one), Students, Attendance (Saved, Not finished, Not saved yet); Open roster (roster filtered to the class) and Take attendance for today only. Every lesson in the week opens it. Measured at 1440: 400 × 276, with the text at 56, key values at 94/132/170 and the actions at 208, as in the frame. At 390: 358 wide, with the actions stacked. Escape returns to the same day.
  2. T-10 "Leave without saving?": the P-11 dialog. Its styles moved to `bs2-portal.css` as `.ui-dialog--leave`, for both account pages. Measured 400 × 166.
  3. Back (D-051): `bs2_back_href()` shared by both portals. Teacher student record: from roster page 2, Back goes to page 2; opened directly, it goes to the roster. Principal: Administration → teacher still goes back to Administration.
- Not checked: Take attendance in the dialog for a lesson today (the walk-through ran on a Saturday).
- Tests: shell 142 passed, route guards 178 passed. Evidence: `docs/engineering/evidence/teacher-walkthrough/`. Not independently reviewed.

## 2026-12-26 [Claude] Teacher pixel pass: T-07 Schedule

- 1440 (frame 120:8365):
  - The grid now starts at the card's inner edge, with cells 8 apart: period column 112, day columns 195, header 50, rows 84 high on a 92 pitch. This uses the same fixes as the P-04 grid.
  - Headers are in Label/Strong with a Caption line. Lesson titles are in Body/Strong in the text colour, not the link colour, with a Body/Small "Class · Room" line.
  - Now uses the selection colours. Free cells sit on the canvas. The card subtitle is in Body/Small, 8 px under the title.
- Data:
  - The cells show the room of each timetable slot instead of the student count. The rooms are read in one batch (`teacher_lesson_rooms()`; `teacher_lesson_room()` now uses it).
  - The description reads "Name · School year 2026–27". The year label is built from the current school year's dates, as on the Parent pages, because the QA year's stored name is a fixture label. When no year is current, the description shows the week instead. A failed room or year lookup leaves the timetable working.
- 390 (frame 120:9022):
  - The day tabs now sit under the page header, outside the card, with 4 px tab padding as in the frame.
  - The card is titled with the chosen day ("Friday, 25 December"), with "Today · N lessons" under it. The rows are T-01's Lesson block rows (66 high, 76 px period column), and a lesson row opens the lesson dialog.
  - The "This week" card shows from 768 px only.
- Measured against the frames: 1440 card and grid positions as above. At 390: tabs at 166, card at 223, title +17, subtitle +53, rows +81 on a 74 pitch.
- Now state: checked only by adding the class in the browser, because today is a Saturday.
- Tests: shell 142 passed, route guards 178 passed. `teacher_portal_test` did not run, because the shared preview data is loaded. Evidence: `docs/engineering/evidence/teacher-walkthrough/schedule-*.png`. Not independently reviewed.

## 2026-12-26 [Claude] Teacher pixel pass: T-08 Messages

- New page stylesheet: `bs2-teacher-messages.css`.
- List (frames 120:9372, 120:9902):
  - Tabs have 4 px side padding, and the list sits 12 px under them.
  - Message items follow 119:17959: 12/16 inset, 34 px avatar, lines 4 apart. The name is in Navigation/Item (Body/Strong when unread). The preview is in Body/Small, secondary when read, cut at two lines. The New badge and the Responded chip carry no extra margin.
  - The open item's avatar sits on the raised surface. The list corners are 18 px.
  - Measured: list at 247, rows 109 (133 with New, checked by adding the class in the browser). Phone: tabs at 226, list at 283.
- Conversation (1440):
  - Card head as on other cards. All gaps are 8 px.
  - Author and time sit 6 apart. The bubble is up to 400 wide, with 12/16 inset.
  - The field has 4 px gaps and a 7/11 textarea inset. The reply box has the frame's placeholder, "Write a short answer".
  - Measured: card 744 × 464, bubble 400 × 68 at 293, field 369/393/493, alert 521, button 593, as in the frame.
- Phone conversation (120:10083):
  - The page header is hidden.
  - Back is a tertiary button above the card (18 px chevron, labelled "Back" per D-049; the frame says "Back to messages"). The card is 12 px under it.
  - Measured: Back at 88, card 358 × 500 at 144.
  - The title takes focus on arrival and shows the shared focus ring (bs2-portal.css). The frame shows only the resting state.
- Write to a family is now the Side panel of the notes (120:10438), not a centred dialog:
  - 440 wide from the right; header 77; fields start 16 under the header and are 16 apart; the message box is 96 tall; actions 69.
  - The description line that was not in the frame is gone.
  - Checked: choosing a student and a reason fills the draft and the hint. Escape returns to the list. An empty student choice reopens the panel with "Choose a student." and keeps the text, and nothing is sent.
  - The Student hint ("N students have no verified family account") and the reach sentence are live data, so those fields can be taller than in the frame.
- Not checked: sending a reply or a message (no writes on the shared fixtures), the Responded chip on a real answered conversation, and `communications_test` (it writes to the shared dev database; the library did not change).
- Tests: shell 142 passed, route guards 178 passed. Evidence: `docs/engineering/evidence/teacher-walkthrough/messages-*.png`. Not independently reviewed.

## 2026-12-27 [Claude] Teacher pixel pass: T-10 Your account (and a P-11 phone fix)

- T-10 has the same layout as P-11 (spec: "same layout as every other portal"), and the markup was already a copy. The teacher page now uses the P-11 classes and `bs2-principal-account.css` instead of a second copy:
  - columns 752/392, card heads 8 apart;
  - fields 8 apart, columns 16 apart, label 4 above the control;
  - read-only email fill, Key value rows, the Sign out card.
- Phone fix for both pages: the frames (118:23411 and 120:12626) keep First/Last and Phone/Email as two groups, 8 px apart, with 16 px between the fields of a group. The app had 16 everywhere, so the Personal details card was 8 px too tall on P-11 too. That was missed in the P-11 pass and is fixed in the shared stylesheet.
- Measured T-10:
  - 1440: cards 752 × 246 and 752 × 298 at 190/452, labels 243/323/505/585, controls 267/347/529/609, save bar 766 × 72.
  - 390: cards 446/386 at 166/624, save bar 120.
  - P-11 at 390: first card now 446, as in its frame.
  - The save bar after one edit reads "1 unsaved change · Personal details", as in the frame.
- School information lists Role and School. The frame also shows Employee ID and Department, which have no verified source (as on P-11). That makes the card 30 px shorter and moves the Sign out card up by the same amount.
- Not checked: saving details or changing the password (no writes to the shared QA account).
- Tests: shell 142 passed, route guards 178 passed. Evidence: `docs/engineering/evidence/teacher-walkthrough/account-*.png`. Not independently reviewed.

## 2026-12-27 — T-03 Auto-absence pixel pass [Claude]

- Checked against the update frames 159:42062 (1440) and 159:42438 (390) and their Notes.
- New page stylesheet `bs2-teacher-auto-absence.css`:
  - columns 752/392, card heads 8 apart;
  - Record items (82:414) for the students without a mark and for Marked automatically today: 12 px inset, divider, 78 high;
  - status chips at the 30 px size; Unmarked is an outlined draft chip, not a status (D-030); Absent uses the attendance tone;
  - Key value rows 8 apart; table columns 214/102/82/102 with the frame's insets.
- Phones: Your lessons today is now a list of Record items with the status chip, as in the 390 frame. The stacked table is hidden under 768 px.
- Measured with an injected lesson-day preview (today is Sunday, so the QA teacher has no lessons; the markup was generated by the page's own PHP helpers and injected in the browser only):
  - 1440: cards 752 × 472 and 752 × 296, side cards 392 × 220 and 196; rows 78 at 271/357/443; alert 529; button 601; Unmarked chips 108 × 30; table header 38, rows 62.
  - 390: cards at 166 (508), 686 (320), 1018, 1314; lesson chips at x 243/199/233, as in the frame.
- Kept on purpose (owner rule of 2026-12-19, V2-15: nothing goes to families automatically): Families reads "Only when you tell them" and the note explains Tell families. The frame's text is shorter, so How it works is 42 px taller on phones and Marked automatically today sits that much lower.
- Not checked: Mark absent (no writes to the shared QA fixtures).
- Tests: shell 142 passed, route guards 178 passed. Evidence: `docs/engineering/evidence/teacher-walkthrough/auto-absence-*.png`. Not independently reviewed.

## 2026-12-27 — T-11 Documents, T-09 Prepare reports, T-02 saved lesson pixel pass [Claude]

One pass over the remaining Teacher screens, each checked against its update frames, its Notes frame and SCREEN_SPECIFICATIONS.md. No sends, saves, uploads or correction requests were made on the shared QA fixtures.

T-11 Documents (frames 159:10292 / 159:11241; document 159:11395 / 159:11882; Add document panel 159:12582):
- The list uses the T-05 toolbar (search, Class and Status, the phone Filters panel), a fixed table (columns 110/190/130/190/100) and phone cards. New stylesheet `bs2-teacher-documents.css`.
- One document: a person summary (status chip and buttons centred on the title, facts in three columns), the file card (752) and History (392). Phone: Back link, stacked facts.
- Add document is now a side panel (440, head, body, actions), as in the frame. It is rendered by `document_panel()` in `portal/lib/document_views.php`. The panel's intro text and its Cancel button are no longer rendered: the frame has neither, and Close is in the head.
- Measured with an injected preview (today is Sunday and the QA teacher has no documents). The rows were generated by the page's own PHP helpers and injected in the browser only. Columns, chips, cards, summary, file card, History and the panel's fields all match the frames to the pixel.
- Known difference: the browser's file button reads "Choose File", not "Choose another file". This is native browser text.
- Not built: live search on the list (the form submits).

T-09 Prepare reports (hub, report part 159:47358 panel, Send dialog):
- New stylesheet `bs2-teacher-reports.css`. Hub card heads, Make a report fields and the attendance table now use the frame's column widths, row heights and phone layout.
- Report part: breadcrumbs removed (hidden in the frames). The table has fixed columns; on phones it becomes a list of cards (name, result, comment state, status chip).
- The student comment is a side panel (Result, Graded work, comment, Cancel / Save comment), as in the frame.
- Send dialog: Students and Not ready facts, then Keep working / Send report. The "After sending…" paragraph was removed (not in the frame).
- Measured on real QA data (Class 7E). Opening the Send dialog sends nothing.
- Known gaps: no student ID under names (no source shown), no pager (all rows are listed).

T-02 saved lesson (frames 159:37847 / 159:40935, dialogs 159:41942 / 159:41970):
- A saved lesson now shows the "Attendance is saved" card (Saved by, Saved at, Corrections waiting, Ask for a correction) instead of the info alert. The roster shows the saved marks locked, with Record source "Saved", or "Waiting" for a mark with an open request. Search, Mark all present and the save bar are not shown, as in the frame.
- The locked marks are disabled, so Tab skips them. Screen readers hear the name and the saved mark as one text.
- Ask for a correction is now one dialog:
  - Student: only marks without an open request, each read as "Name · saved as Late";
  - Right mark: a Present / Absent / Late radio group with a label;
  - Reason, then Cancel / Send request.
  - On phones it is a bottom sheet with full-width buttons.
  - The existing V2-05 request service is unchanged; it still refuses the saved mark and a second open request.
- The per-row "Ask for a correction" / "Take back" buttons moved: Take back now sits on the waiting request in the Correction requests card. Request states read Waiting, Corrected, Not changed and Taken back (Notes "See the answer").
- Measured on a real saved lesson of the QA teacher:
  - 1440 page: card 344 (232 tall), counts 592, roster 686 (2072 tall), rows 62 at a 70 pitch, marks at x 504, source at 968.
  - 1440 dialog: fields at 95/119/183/213/247/281/343/443, actions 479. It is 548 tall vs the frame's 546 (the dialog's 1 px border).
  - 390: card 400, counts 644, roster 824, rows 186 at a 194 pitch; the sheet is 390 wide.
- Deviations kept:
  - The helper reads "Your principal reads this." instead of the principal's name, because the page has no verified principal name.
  - On phones the helper and the date in the description are still shown. The 390 frame omits them.
- A lesson that is not saved is unchanged (checked on a past draft lesson).

Tests: shell 142 passed, route guards 178 passed. No new entries in the PHP log. documents_test and teacher_portal_test were not run: the first writes to the shared dev DB, and the second refuses to run while the preview data is loaded. Evidence: `docs/engineering/evidence/teacher-walkthrough/documents-*`, `document-*`, `report*-*`, `saved-lesson-*`. Not independently reviewed.

## 2026-12-27 — Student portal audit and data fixes [Claude]

Owner decision (2026-12-27): Claude takes over Codex's Student and Administrator drafts. They were committed as found (ce17b86, 2445abf). The Student audit was reported to the owner; the data fixes come first.

- **Courses (S-06):** the list was built from verified teacher assignments plus this week's published lessons, so a holiday week showed only Science. Now:
  - membership looks at published lessons of the last eight weeks (capped at the start of the school year);
  - subjects of the student's published work count too;
  - the room is the latest published room of each course.
  - The QA student now sees 6 courses with rooms, and every course page opens.
- **Attendance (S-03):** without a chosen week the page opened on the calendar week, even when it had no released marks. It showed "—" counts and "No lessons for this choice · Clear filters" without any filter. It now opens on the latest week with released marks (this week when it has any). Counts show 0 when a chosen week has none.
- **Schedule (S-05):**
  - Owner decision: Monday to Friday only, on desktop and on the phone tabs. A weekend day in the link falls back to Monday.
  - An empty week no longer says "No lessons in your timetable". It reads "No lessons this week" with the next published weekday lesson (searched 3 weeks ahead).
  - The duplicate seen in the audit was the hidden phone copy, not a visible duplicate.
- Checked as the QA student at 1440 and 390. Tests: shell 142 passed, route guards 178 passed; no Student page has its own test. Not independently reviewed.

## 2026-12-27 — S-08 Documents for students [Claude]

Built from the S-08 frames (159:5991, 159:6936, 159:7094, 159:7426, 159:7570, 159:8351), the Notes frame 159:8723 and the S-08 specification. Codex's draft (a bare list, a details page with only Download, and a separate unstyled Reports page) is replaced.

- **Menu:** Documents is under Learning, below Courses, with Icon/File text. Two icons now match the frames: Assignments uses Icon/Note and Courses uses Icon/Book.
- **List** (`student/documents.php`):
  - Documents released to the student and the student's published reports, in one list, newest first.
  - Search by title (narrows as you type), Type (Academic report plus the district's document types). On phones, Filters opens the same choice in a side panel.
  - Columns: Document (link and row header, with file type and size, or "Report page"), Type, From, Added, Open. Phone rows are one link, 78 px high.
  - From is the teacher by name, the District office or the School office (as F-06). For a report it is the person who published it.
  - States: Loading documents, No documents yet, No document matches · Clear filters, Documents not available · Try again.
- **Document details** (`?id=N`):
  - Summary with Download and Open, which opens a PDF in a new tab. The facts are From, Added and File.
  - Two cards: About this document, and Cannot open it? with the school office phone.
  - A missing or not-yours document gives one answer: "This document is no longer available · Go to overview".
  - A missing stored file shows "The file did not open".
- **Academic report** (`?report=N`, reached from the list):
  - Summary with Print (the browser's print). The facts are Student ID, Class teacher and School year.
  - Results by subject, with the letter column only when the report has letters. On phones the results become record items.
  - Comments from teachers is shown only when there are comments.
  - Side cards: Attendance this term and About this report.
  - `student/reports.php` now redirects to Documents.
- **File access** (`document_send_file`): a new inline option for Open. It applies only to PDFs; any other type is still sent as an attachment. The inline response keeps nosniff, no-store, `default-src 'none'` and `frame-ancestors 'none'`, and drops `sandbox`, which stops browsers from showing PDFs. Download is unchanged.
- **Removed:** `portal/lib/family_release_page.php`, which only these two Student pages used.
- **Deviations:**
  - Back reads "Back" (D-052).
  - Student ID reads "Not available", because the institution has not supplied student numbers (as on P-06 and P-07).
  - A document without a description reads "Not recorded".
- **Measured** as the QA student:
  - 1440 list: title 96, toolbar 190, table 306, rows 62; columns at 762, 974, 1156.
  - 1440 details and report: breadcrumbs 96, summary 132 (162 tall), columns 310.
  - 390: list title 88, toolbar 166, count 250, rows 282. Details: Back 88, summary 144 (246 tall), cards 402 (frame 402).
  - No sideways scrolling at 390.
- **Interactions checked:**
  - live search with the count, and the no-match state;
  - Type on desktop and in the phone Filters panel;
  - the Download and Open response headers, tested with a temporary fictional PDF that was removed afterwards (the stored file of the QA document is not in this checkout);
  - the missing-file alert, Print, and Back to the referring page;
  - an unknown id and someone else's report both give a 404.
  - Opening a document records an access row in the dev database, by design.
- **Not verified:** that a real browser's PDF viewer shows the inline file (headless Chromium cannot show PDFs). The empty and unavailable states were not reproduced with data.

Tests: shell 142 passed, route guards 178 passed. No new PHP errors; the log has only the expected "stored file missing" line. documents_test was not run, because it writes to the shared dev DB. Evidence: `docs/engineering/evidence/student-walkthrough/`. Not independently reviewed.

## 2026-12-27 — S-01 "From the school" card for students [Claude]

- `portal/v2/student/index.php`: new last side card "From the school" (DR-20, S-01 update): at most 3 announcements, newest first, read only, subtitle "Announcements for {class}". Left out when there are none. A text up to 120 characters is read whole in the card; a longer one shows a shortened text and opens the side panel (`?announcement=N`, 440 px) with From, Date and the whole text. With script it opens in place (scroll kept, focus back to the link on close); without script the link loads the page with the panel open.
- Read receipts: an announcement is marked read (`comm_announcement_read`) once its whole text was shown — in the card, or in the panel that was opened — as the teacher page does.
- `portal/lib/communications.php`: `comm_announcements_for` also returns `sender` (name of the staff member who sent it), for the panel's "From".
- CSS in `bs2-student-overview.css`, panel script in `bs2-student-overview.js`; `bs2-portal.js` now loaded on the overview.
- Measured against 160:18736 / 160:19059 / panel 160:19338: card title +17, subtitle +53, list +81, items 78 (98 when the text wraps), 8 apart, card 16 below Latest grades; panel header 77, facts at 16 and 54, text at 92.
- Tested with three temporary fictional announcements in `baltimoreschool_dev`, removed afterwards (0 left). shell_test 142 PASS, route_guards_test 178 passed, communications_test 60 passed. Evidence: `evidence/student-walkthrough/overview-news-*.png`.
- Assumption to confirm: the 120-character limit for "longer texts" is my choice; the spec does not give one. Not independently reviewed.

## 2026-12-27 — S-01 card: limit and chevron (owner decision) [Claude]

- The owner set the limit to 250 characters: a text up to 250 characters is read whole in the card; a longer one shows about 100 characters and opens the panel.
- A longer announcement now shows the Record item's own chevron (18 px, at the frame's chevron position, text column 304/270 wide), so it reads as something to open. This differs from frame 160:18736, where the chevron is hidden; approved by the owner on 2026-12-27 ("add arrow or whatever you think is better").
- Tested again with temporary fictional announcements in `baltimoreschool_dev`, removed afterwards. shell_test PASS.

## 2026-12-27 — Student pixel pass: S-01 Overview [Claude]

- Measured against 160:18736 (1440) and 160:19059 (390). Fixed: header to metrics 16 (was 22); columns 752 / 392 (were 753 / 391, `2fr 1.04fr`); card heading to content 8 (was 12).
- Today's lessons now use the Lesson block styles already matched for the Teacher portal (`ui-lessons` + new alias `.ui-lesson-blocks` next to `.ui-teacher-day` in bs2-portal.css): time column 76, Now above the subject, selected colours. Lessons are not links (Lesson block is not interactive by default; "Open a lesson" is Proposed and the lesson rows carry no subject id).
- Work to do: Record items with chevron, 8 apart; supporting text "Due today" or "Subject · due 15 December" as in the frame.
- Latest grades: rows of 22, 12 apart, percentage then letter; the "View all grades" button is removed (not in the frame).
- Phone: content starts at 24, header to metrics 12, gaps 12, metric cards without icon tile (value at 41, detail at 87).
- Not seen with real data: lesson rows and due work (the QA student has none today). shell_test 142 PASS, route_guards_test 178 passed. Not independently reviewed.

## 2026-12-27 — Student pixel pass: S-02 Grades [Claude]

- Measured against 122:23606 (1440) and 122:24544 (390); now matches: filter card at 118 (106 / 190 high), metrics at 240, columns at 412 with 752 / 392, card heading to content 8.
- Class picker now has Subject and Type, side by side (stacked on phones). Type lists the kinds of work in this term's released work (`?type=`, validated against GRADE_WORK_TYPES); the list, metrics and By subject follow; live update keeps focus on the changed field. An unknown type or subject shows "No grades for this choice".
- Graded work table: Work fills, Graded on / Points / Percentage 110 each, 12 apart, rows 62, header 38, work title Label/Strong with Caption below, panel radius. Column "Released on" now reads "Graded on" as in the frame.
- Phone: Record items with chevron (`ui-workcards`), 78 high, 8 apart.
- By subject: rows 22, 12 apart; "Not graded yet" with a 16 px clock (Grade value, Pending). How this is counted: Key value rows 22, 8 apart; "Left out, never 0".
- Kept on purpose: "All shown graded work" and the scale text, because they follow the filters and the school's scale (G-1), not the frame's sample text; subjects stay in alphabetical order.
- shell_test 142 PASS, route_guards_test 178 passed. Not independently reviewed.

## 2026-12-27 — Student pixel pass: S-03 Attendance [Claude]

- CSS only (`bs2-student-attendance.css`), measured against 122:25066 (1440) and 122:25969 (390); now matches: filter card at 118, count tiles at 240 (78 high, 12 apart, 6 / 10 inset, radius 12, Label/Default), columns at 334 with 752 / 392, card heading 8 to subtitle and content.
- Late and absent: Record items with the status chip, 78 high (98 when the title wraps on phones), 8 apart.
- By month: Summary rows 42 (45 when the month wraps), columns 178 fill / 100 / 100 / 70 / 80 / 100, 12 apart; on phones Month 76, Late 44, Absent 60, Attended 78.
- Not changed: the week label still ends on the last day with a released mark (the QA data has Saturday marks, so it reads "14–19 December"); the frame shows Monday to Friday. Left for the owner to decide with the Saturday-marks note from the audit.
- shell_test 142 PASS. Not independently reviewed.

- 2026-12-27 [Claude] S-03 follow-up (D-053): the week stops at Friday; weekend marks are left out of the week, counts and months. QA student week now reads "14–18 December 2026" (19 Present, 2 Late, 1 Absent).

## 2026-12-27 [Claude] S-04 Assignments pixel pass

Frames 122:26639 (1440) and 122:27379 (390), Notes 122:27552, spec S-04. Measured against the frames with the preview server and the QA student (fictional data). Evidence: docs/engineering/evidence/student-walkthrough/assignments-*.png.

- Toolbar: the shared Table toolbar (ui-worktools), as on S-08. Search 320, Subject and Show 200 each, result count 84 below the toolbar's top, table 116 below. On phones Subject and Show move to the Filters side panel (Clear filters / Show work); the choice applies on Show work, and focus returns to Filters. The toolbar now sits outside the refreshed list, so the side panel survives a refresh; its fields are kept in step with the list that comes back.
- Table: white Data table, header 38, rows 62; Work fills (674 at 1440), Due 110, Points 90 end-aligned, Status 220 with a 12 inset, cells 12 apart. Work title in Label/Strong (Text/Primary), subject and type in Caption.
- Status chips 30 high with icon and words; "Waiting for a grade" is now the neutral chip with its fill (it had none).
- Phones: Record items (ui-workcards) 78 high (98 when the text wraps), 8 apart, chip and 18 px chevron at the frame's offsets. Page header 24 below the top bar, 12 above the toolbar.
- Side panel: the shared 440 side panel (was a centred dialog): header 77, Subject / Due / Points rows at 16, 54 and 92, instructions at 130. The score of graded work is a fourth row. Closing returns focus to the row (desktop and phone checked).
- "Nothing to do" text now matches the spec ("New work appears here when a teacher creates it.").
- Not done: the spec lists an "Overdue" status filter. Work is not handed in online, so the data cannot tell overdue work from work waiting for a grade. Left for the owner.
- shell_test 142 PASS, route_guards_test 178 passed. Not independently reviewed.

## 2026-12-27 [Claude] S-05 Schedule pixel pass

Frames 122:27686 (1440) and 122:28338 (390), Notes 122:28515, spec S-05. Measured with the QA student on the week of 14 December (fictional data). Evidence: docs/engineering/evidence/student-walkthrough/schedule-*.png.

- Card: subtitle 8 under the title (was 12), the grid 8 under the subtitle; card 608 high, as in the frame.
- Week grid: the T-07 fixes applied: the 8 px double spacing between the head and body rows removed (body rows at 329, 92 apart), headers in Label/Strong with a Caption line, lesson detail in Body/Small, Today and Now in the selection colours (were the success colours), free cells on the canvas.
- Phones: page header 24 under the top bar and 12 above the tabs; day tabs 24 apart with a 4 px inset; the day list uses the Lesson block rows (66 high, 82 with Now, 8 apart; was 84).
- Now was checked by adding the state in the browser (no lesson runs on the test day); it renders as in the frame.
- Deviation kept: the Previous week / This week / Next week links are not in the frames (they show a single week). They keep other weeks reachable; left in place for the owner to confirm.
- shell_test 142 PASS, route_guards_test 178 passed. Not independently reviewed.
- 2026-12-27 [Claude] Owner confirmed the S-05 week links stay (D-054).

## 2026-12-27 [Claude] S-06 Courses pixel pass

Frames 122:28606 / 122:29264 (list) and 122:29382 / 122:30147 (course), Notes 122:30501, spec S-06. Measured with the QA student (fictional data). Evidence: docs/engineering/evidence/student-walkthrough/courses-*.png and course-*.png.

- List: table 16 under the page header (was 22), rows 62 (were 65), columns Course fills / Room 150 / Average 150 / Actions 120 with the frame's 12 px cell gaps; course names in Label/Strong text colour with a Caption teacher line; "Open" is the 44 px text action with a 16 inset.
- List on phones: page header 24 under the top bar; the courses are Record items (78 high, 8 apart, 18 px chevron), as in the frame.
- Course: Person summary 162 high (identity 50, facts 16 below, Body/Small labels); columns main / 392 side, 16 apart, cards hug their content; the work table matches the frame (Work fills, Due 110, Points 120, Percentage 120); Lessons as Key value rows 22 high, 30 apart; attendance marks as Record items with the 30 px chip (checked with sample markup in the browser: no marks are released for the test week).
- Course on phones: "Back" goes to the previous Student screen (D-049, D-051), was "Back to courses"; work as Record items with chevrons; facts as rows 34 apart; cards 12 apart.
- "Lessons a week" (the frame's label, was "Lessons this week") counts the course's lessons in its latest published week of the last eight, Monday to Friday (D-053); the Lessons card lists the same week, so a holiday week no longer reads as no lessons.
- shell_test 142 PASS, route_guards_test 178 passed. Not independently reviewed.

## 2026-12-27 [Claude] S-07 Your account pixel pass

Frames 122:30588 (1440) and 122:31137 (390), Notes 122:31515, spec S-07. Measured with the QA student (fictional data). Evidence: docs/engineering/evidence/student-walkthrough/account-*.png.

- Columns main / 392 side (were 2:1); card heading, subtitle and content 8 apart (were 12 and 4).
- Fields: rows 8 apart, columns 16 apart, label 4 above the control; every card now sits at the frame's position and height (Personal details 246, Change password 298, School information 180, Family 238, Sign out 144; save bar at 800, 72 high).
- Read-only fields: the frame shows "Ask the school office to change it" under Last name only; First name and Email carry the same words for screen readers (S-07 accessibility: read-only fields say who can change them). The visible email hint is removed, as in the frame.
- Password hint "8 to 72 characters" (the frame's words; was "At least 8 characters, up to 72 bytes"). The server rule is unchanged (72 bytes), and its error message still says bytes.
- School information as Key value rows (Body/Small over Body/Default, 30 apart); Family link 140 high (avatar 34, date and status 12 apart, 30 px chip).
- Phones: page header 24 under the top bar and 12 above the first card; fields of a pair 16 apart, groups 8 apart; cards 12 apart; save bar 120 high with status in Body/Strong and Body/Small.
- Leave without saving? now uses the shared 400 px leave dialog (was 560) with role=alertdialog, as on P-11 and T-10. Keep editing keeps the change; Leave goes on; Current password is not correct shows the alert and changes nothing.
- Student ID still shows "Not recorded": no student ID is stored yet (an institution fact, not marked as done).
- shell_test 142 PASS, route_guards_test 178 passed. Not independently reviewed.

## 2026-12-28 [Claude] Administrator audit and navigation fixes

Audit of the Administrator portal (Codex draft, taken over) against the A-01 to A-08 frames and the specification, at 1440 and 390, as the QA administrator (fictional data). Reported to the owner; fixes go step by step.

Navigation fixes (owner-approved, D-055):
- `admin/index.php` (the A-01 address in the specification) opens the Dashboard; it returned 404.
- Sidebar icons as in the frames: Schools uses the school icon (was book), Documents the book icon (was file). Dashboard tiles: Family and Student accounts use the people icon, as in 123:7711.
- User record and School year record: desktop breadcrumb as in 123:10088 and 140:3691; on phones "Back", which returns to the previous Administrator screen (shared `bs2_back_href()` through `admin_back_href()`). The School year record heading is the year's name, as in the frame; its extra "Back to school years" button is removed.
- Grading scale: the back link reads "Back" (was "Schools" or "District scale") and returns to the previous screen.
- Invite staff: the owner set the seven-step flow (D-056), to be built as its own step.
- Seen while reading the code, not yet fixed: the Bell periods summaries show "?" where a separator belongs.
- shell_test 142 PASS, route_guards_test 178 passed. Not independently reviewed.

## 2026-12-28 [Claude] Proposed designs for Rooms, Bell periods and District reports

The owner asked for designs of the three Administrator pages that have no frames, for approval before building. Figma file jyGwpHE6PT3YMphxNM8x0o, new page "14 — Administrator additions (proposed)" (281:4672); no approved frame was changed.
- A-09 Rooms: 1440 (281:4673), 390 (281:5150), Add room panel (281:6370).
- A-10 Bell periods: 1440 (281:5704), 390 (281:6181), Plan a change panel (284:1772), Edit period panel (284:1892).
- A-11 District reports: 1440 (284:2190), 390 (281:5548).
- Notes (284:2751): sidebar entries, and the draft's reference fields left out (Rooms, school exceptions), which need rule changes when built.
- Built from copies of approved frames with library components only. Status: proposed, waiting for the owner's approval. Not independently reviewed.

## 2026-12-28 [Claude] Administrator forms as side panels, toolbars and phone header

Steps 2 and 3 of the Administrator fixes. Measured with the QA administrator (fictional data) at 1440 and 390.
- One form pattern, from the Notes (123:10739, 123:13015, 140:4613, 159:18370, 160:53399): Create and Edit forms are the 440 side panel; confirmations are dialogs. `ui_dialog_start()` takes `panel` for the shared side panel (head, scrolling body, actions at the foot).
- Add and Edit school: side panel (was a centred 560 dialog); fields one column, 16 apart.
- School years: Add school year, Add term, Add days without lessons and Add an exception are side panels (were a non-modal 640 block); First and Last day side by side; "Starts as Planned" note. Make current and Delete are dialogs with the frame's words (Keep 2026–27 / Make current); the dialog is the confirmation, so the checkbox is gone. Not seen in the browser: the QA year is not Planned, and making one would write data.
- Documents: Add and Edit are a modal side panel (the page did not load bs2-portal.js, so it showed below the table); Save in the footer. The fields themselves follow in the Documents pass.
- Invite staff stays as it is until the D-056 rebuild.
- Grades and classes, Subjects: the toolbar is one row (Search 320, School and Grade 200, 12 apart), as in 140:5048 and 140:6953; School sat on a row of its own because the filters were inside a details element. Classes also keeps School year and Status (not in the frame; Status 160 so the row fits). Phones: Filters beside the search opens the filters below it.
- Phone page header 24 under the top bar on every Administrator page (h1 at 88, was 80).
- "?" separators in Documents history, Bell periods and pending requests now read "·".
- The audit's "sidebar stops at 900 px" was a full-page screenshot effect: the sidebar is sticky and as tall as the window (owner, 2026-12-19). No change.
- shell_test 142 PASS, route_guards_test 178 passed. Not independently reviewed.

## 2026-12-28 [Claude] Administrator sidebar (D-057)

- Sidebar as the approved A-09 to A-11 frames: Workspace adds District reports (chart icon); Academic setup adds Rooms (key) and Bell periods (clock). The account menu keeps only Change password and Sign out. Checked at 1440: each page marks its own item as current.
- The page contents of Rooms, Bell periods and District reports are built in later steps. shell_test 142 PASS. Not independently reviewed.

## 2026-12-28 [Claude] Administrator user record (A-02)

Step 4, first part. Built from 123:10088 / 123:10507 (staff) and 159:22475 / 159:22836 (parent or student), with the Notes 123:10739 and 159:23000. Measured with the QA administrator (fictional data) at 1440 and 390.
- The page header is hidden on the record; the person's name in the summary card is the page heading (h1) and the window title. Breadcrumb Dashboard › Users › name on wider screens, "Back" on phones (D-055).
- Person summary: 44 avatar, role · school, status, Edit details, then the facts in equal columns (rows on phones). Summary to cards 16 at 1440, 12 on phones; side column 392.
- Cards: Invitation (Sent to, Ends, test-environment note, Send again, Cancel invitation) for an invited person; otherwise Sign-in (Email address Confirmed or Not confirmed, Last signed in) with Help with sign-in. Account card on the right.
- Edit details is the 440 side panel (Save in the footer); Turn off and Help with sign-in are centred modal dialogs.
- Kept, not in the frames (documented deviations, all existing behaviour): there is no employee ID, so staff show Email first; Phone shows only for principals, as before; "Last signed in" reads "Not recorded" because it is not stored; the Turn off dialog keeps its Reason list, which the save needs; staff Help with sign-in goes to staff recovery, and the local-only assisted recovery disclosure stays; teachers keep the School membership card (End membership); students keep "Match a school-issued Student ID". Help with sign-in for families still says to contact the school office (V2-11 not built).
- Not seen in the browser: the invited state (needs an invitation, which would write data) and saving Edit details (form fields and handler unchanged).
- shell_test 142 PASS, route_guards_test 178 passed. Not independently reviewed.

## 2026-12-28 [Claude] Administrator school year record (A-05)

Step 4, second part. Built from 140:3691 / 140:4249 and the update 160:52863 / 160:53172 (spec A-05 and its update). Measured with the QA administrator (fictional data) at 1440 and 390.
- The page header and the school picker are hidden on the record. The year name in the summary is the page heading (h1); breadcrumb on wider screens, "Back" on phones (D-055).
- Summary: name, "School year", status (Current, Planned or Closed), then First day, Last day, Terms and Days without lessons. Dates read "31 August 2026"; ranges "26 to 27 November 2026".
- Cards: Days without lessons (district days) with Add days; Terms with Add term; Exceptions for a school ("All other schools use these dates": the selected school's exceptions) with Add an exception; Where this is used. Each list is the record item of the library.
- Shared layout: the record styles moved from bs2-admin-users.css to the new bs2-admin-record.css, which the user record and the year record both load. The user record looks the same (checked at 1440).
- Deviations: there is no "Edit dates" action on the server, so the summary shows Make current and Delete year for a Planned year instead (no buttons for a Current or Closed year). Items have no chevron because there is no page or panel to open them. Panels and dialogs open as before (Add term, Add days without lessons, Add an exception: modal 440 side panels).
- Follow-up for the data-connection phase: Employee ID on the user record. The owner has the IDs in the real database; until that is connected the record shows no ID (no invented values on a working page).
- shell_test 142 PASS, route_guards_test 178 passed. Not independently reviewed.

## 2026-12-28 [Claude] Invite staff panel (D-056, D-058)

Step 5. Reviewed before the change: staff_invite_principal (staff_activation.php) and staff_issue_authorized_code (staff_credential_authority.php). Principal invitations already follow the owner's seven steps; teacher invitations need an approval by two district officers. The owner chose to keep that check (D-058). No service, rule or test changed.
- Invite staff is the 440 side panel (was a 560 dialog with two forms): Role, School, then for a principal First name, Last name, Middle name (optional), Email address ("The invitation goes to this address."), Phone number (optional); for a teacher Approval reference (with what it is), Middle name and Phone. Test-environment note; Cancel and Send invitation in the footer. Role and School reload the panel (the existing script submits on change).
- Teachers: "Request from the principal (optional)" and "Decline a request" appear only when a principal has a pending request.
- Checked at 1440 and 390: modal, 440 at x 1000, full width on phones. A principal invitation with a non-test address returns 422 and the panel reopens with the error and the typed values; no invitation was sent or created. A successful invitation was not run (it creates an account).
- shell_test 142 PASS, route_guards_test 178 passed. Not independently reviewed.

## 2026-12-28 [Claude] District reports (A-11) and Bell periods (A-10)

Step 7, first two pages (D-057). No save rule, service or test changed.

District reports (284:2190 / 281:5548, Notes 284:2751):
- Page header "All N schools · Report cards and accounts" (or "1 school"). Term select (320 wide) applies on change; its button stays for browsers without scripts. The "School district" select shows only for an administrator whose schools are in more than one district.
- The four Dashboard tiles (same markup and CSS as the Dashboard; "In N schools" now comes from the same summary). Report cards by school: the last publication in words ("19 December 2026, 4:15 pm", converted from UTC to the app time zone) with Published, or "No report cards published for this term" with Not published. What this shows, on the right.
- Checked at 1440 and 390 with the QA administrator (fictional data).

Bell periods (281:5704 / 281:6181, panels 284:1772 and 284:1892):
- Header "District default · Used by N schools" with Plan a change (only while no change is planned; the server allows one). The school picker is gone from this page.
- The district default in force as a table (Period, Type, Time with the days below, Minutes); on phones record items without chevrons, with the days named once in the summary when every period has the same days. Planned change card; a planned change opens in the same table with Back and Cancel planned change (confirm dialog).
- School exceptions list the district authorizations of every school in the district (Current or Planned, dates in words) with Add exception; each opens a side panel with the facts and End exception while the principal has not used it.
- Errors of a panel now show inside the reopened panel. A refused bell change now returns 409 with its message (it fell through to "could not be saved" before). Date fields send YYYY-MM-DD and are converted to the MM/DD/YYYY the save rules read.
- Deviations, waiting for the owner, because they need save-rule changes: (1) Plan a change sets the periods in the panel (filled in from the current ones) instead of Start from, and periods of a planned change cannot be edited one by one (no Edit period: the server only writes or cancels a whole change); (2) Add exception still asks for District reference and Reason, which the principal's save uses (D-057 leaves them out). Days are checkboxes, not a select.
- Checked: the empty dev state at 1440, Plan a change and Add exception panels (modal, 440 at x 1000); refused saves return 422 and reopen the panel with the message and values (nothing written). The table, planned change, cancel dialog and exception panel were checked with fictional rows rendered offline, because the dev database has no district bell periods and none was created.
- shell_test 142 PASS, route_guards_test 178 passed. timetable_test skipped (shared preview data) and principal_portal_test stopped before its first check (no free synthetic school day): both are environment preconditions, not results. Not independently reviewed.

## 2026-12-28 [Claude] Bell-period save rules (D-059)

The owner asked for both server changes after b6769ed (pushed).
- Plan a change is now the frame 284:1772: Name, First day, Start from "Current bell periods". The change is saved with the current district periods; each period of a planned change opens Edit period (284:1892: Name, Type, Starts, Ends, Days as one list: Monday to Friday or one day, plus the period's own mix when it is another). Only when there are no district periods yet does the panel still take the periods (the first change has nothing to start from).
- Edit period writes the planned change again whole (same name and first day) through bell_schedule_cancel and bell_schedule_write in one transaction, so overlaps, names and moving lessons are checked as before, and a refused edit changes nothing. The planned change gets a new id; the page follows it.
- Add exception asks only for School, First day and Last day (D-057). A reference ("exception-" and random hex) and a fixed reason are stored, because the columns require them. End exception takes an optional reason. The principal's Plan school bell periods (P-10) no longer has the reference field: it shows the open exception's days and the save finds the exception that covers the first day. A generated reference shows as "District exception" on the P-10 facts. The local reference mode is unchanged.
- Checked: Plan a change, Edit period and Add exception panels (the first two with fictional rows rendered offline; dev has no district periods); P-10 form as the QA principal; real refused requests: planning from current without district periods returns 422 with its message, editing a period of an unknown change returns 403; nothing written.
- timetable_test updated: an exception with only its days (generated reference and reason, ended without a reason, then removed), a refused overlapping edit that leaves the change as it was, a principal refused, an edit that keeps the name, first day and other periods, and Plan from current (or its refusal without district periods). The "empty reference" check is gone (there is no reference to type). Not run: the test skips while another worktree's preview data ("grades-5a18f6") is loaded in the shared dev database. It must be run before this is reviewed.
- shell_test 142 PASS, route_guards_test 178 passed. Not independently reviewed.

## 2026-12-28 [Claude] Administrator pixel passes (step 6): Users, Schools, School years, Documents

Compared with the frames at 1440 and 390 and fixed in place; fictional QA data only.
- Users (123:8644 / 123:9864) and Schools (123:11063 / 123:11713): table type and widths, Open as a text action with an 18 px chevron, header buttons hug their label; on phones the rows are separate 78 px record tiles. Commit 84e6e51.
- School years list (140:2624 / 140:3552): header "Used by all N schools" with Add school year; table School year, Dates, Terms, Status, Open; the "One year is current" card. The school picker is gone from this page, because school years belong to the district and the frame has none. Commit dae2661.
- Documents list (159:16040 / 159:16942): search with an icon button and the School and Status selects in one row; the filters apply on change, so Apply filters shows only without JavaScript; on phones the selects sit behind a Filters button. Rows show the type under the title; chips for drafts and withdrawn documents carry the info icon.
- Documents Rules (159:17109 / 159:17903): rebuilt from the frame. Types of documents is a read-only table (on phones record items) with Change types, which opens a side panel with the name and "Teachers may prepare it" of each type and Add a type. Who may prepare it reads "Teacher or principal" or "Principal" from the saved flag. Files has the Allowed files and Largest file selects and Save rules. Always on and Keeping documents ("Not set yet") are text, as the Notes ask.
- Deviations, waiting for the owner: (1) the Change types panel has no frame; it uses the standard side panel. (2) Allowed files offers only PDF (the example value); a saved value that is not PDF shows as "Current setting" and is kept. The free text field for MIME types is gone. (3) Largest file offers 2, 5, 10, 20 and 40 MB (the save accepts 1 KB to 40 MB). (4) The frame's "Academic report" row and "Principal or administrator" wording are not shown, because the saved rules have no such type or value.
- The rules save now sends its part only (files or types); the part not sent keeps its saved value. Not run against the database: no rules were saved to the shared dev database.
- shell_test 142 PASS, route_guards_test 178 passed after each page. Not independently reviewed.

## 2026-12-31 [Claude] A-09 Rooms (D-057, D-060)

The four step-6 commits were pushed (origin/main 3bef1ef). Rooms built from 281:4673 (1440), 281:5150 (390), the panel 281:6370 and Notes 284:2751.
- Page header "Rooms", "School · N rooms", Add room. Toolbar: Search rooms and Status (All, In use, Archived), applied on change; on phones Search and Filters. Count line "N rooms · N can be shared". Table Room (fills), Shared use 380, Places 110, Status 180, Actions 100 with Open; on phones record items (title, "N places · shared use", chip, chevron), 78 high, 8 apart.
- Add room and Open use the 440 side panel: Room name, Places ("How many students the room holds."), Shared use select (One class at a time, Up to two classes) with its helper. Edit adds Archive room (danger), which opens the usual confirm (Keep room, Archive room). Success messages: Room added, Room saved, Room archived; errors show as "Room not saved".
- Save rule (D-060): the Confirmation reference is gone; the server records `administrator`. The old room form in academic_setup_views.php is removed.
- Deviations, waiting for the owner: (1) a School select is in the filters only when the administrator has more than one school (the frame shows none; the Notes say one school at a time, as Grades and classes); (2) Open on an archived room shows a read-only panel (Places, Shared use, Status and a note, then Close) because an archived room cannot be changed and there is no frame for it; (3) the panel body keeps the shared side panel's 24 px top inset (frame 16), as on the other admin panels.
- Checked in the browser with the QA administrator: 1440 list against the frame (10 rows, 62 high, 18 radius), Add room and Edit room panels (modal, 440 at x 1000, values filled), the archive confirm (hidden fields school, action, room, confirm), an unknown room ("Room unavailable"), 390 with no sideways scroll and 78 px items. No room was saved through the page.
- academic_setup_test 35 PASS (new check: a room saved without a reference records the administrator confirmation), admin_account_lifecycle_test 38 PASS, shell_test 142 PASS, route_guards_test 178 passed. timetable_test still skips (shared preview data 'grades-5a18f6'); it must run before review. Not independently reviewed.


## 2026-12-31 [Claude] Administrator pixel passes: Dashboard, Change password, Grades and classes, Subjects

Rooms was pushed (origin/main ea6a796). Each page was compared with its frames at 1440 and 390, using the fictional QA data only, and fixed in place.
- Dashboard (123:7711 / 123:8272), commit 1bf4b96: the Invited chip is a warning; Turned off has the info icon; list rows 12/12/25 inset, 8 apart; body-small detail text; 30 px chips; on phones the text shrinks next to the chevron instead of wrapping under it. Card tops match the frame (heights +2 px for the drawn borders).
- Change password (123:13248 / 123:13617), commit 637dfe4: the card intro is body-default primary text; the phone field pair is 16 apart. The card positions match the frame exactly.
- Grades and classes (140:5048 / 140:6299), commit 79c1d60: table columns 110/120/fill/110/180/100, 38 px header on the nested surface, body type in the cells, Open as a text action; No students yet is an info chip. Phone rows are record items (78 high, divider below). Grades in this school uses record items: name, "N classes" and a chevron. The chevron shows that grade's classes (grade filter); the frame draws the chevron without saying where it goes. School year and Status filters stay, as before.
- Subjects (140:6953 / 140:8083), commit 5157062: table columns 400/110/180/90/190/100, 38 px header, body type, 30 px chips; phone rows are record items with body-strong titles and body-small details.
- shell_test 142 PASS, route_guards_test 178 passed after each page. Not independently reviewed.
