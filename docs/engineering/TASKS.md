# Task Board: Baltimore Schools 2.0

Shared by Claude Code (engineering), Codex (design) and the project owner.

**ID prefixes:** `T-E-` engineering (Claude) · `T-D-` design (Codex) · `T-O-` owner
**Status values:** `Todo` · `Blocked` · `In progress` · `Review` · `Done`
**Rules**
- Each agent updates only its own rows; to change another owner's task, add a note.
- Dependencies use task IDs.
- Detailed specs live in the linked documents, not here.

---

## Owner actions

| ID | Task | Status | Blocks | Reference |
|---|---|---|---|---|
| T-O-01 | **Outstanding:** rotate the Twilio credentials and review usage logs | Todo (owner handling) | — | SEC-05, R-00 |
| T-O-02 | Create the local DB user `bs_dev` and the empty `baltimoreschool_dev` (utf8mb4_general_ci) | Done (2026-12-11; the placeholder password was replaced) | — | O-1 |
| T-O-03 | Create `config/app.local.php` from the template; check it with `tools/db_check.php` | Done (2026-12-11; `seed_password` is set later in Batch 01B) | — | O-2 |
| T-O-04 | The original `config.php` is now outside the web root and repo (D-017). **Remaining:** rotate the hosted DB password if it is real, then delete the backup | Todo | — | O-3 |
| T-O-05 | Disable the Public-profile firewall allow rules for `httpd.exe`/`mysqld.exe` | Done (8 rules disabled, verified 2026-12-11) | — | O-4 |
| T-O-06 | MariaDB `bind-address=127.0.0.1` (+ optional Apache `Listen 127.0.0.1`) | Done for MariaDB (3306 listens on 127.0.0.1 only); the Apache change was optional and is deferred | — | O-5, O-6 |
| T-O-07 | Approve Batch 01. 01A accepted (D-015, D-016); 01B preparation, D-012 and D-013 approved (D-018) | Done | — | [IMPLEMENTATION_BATCH_01](IMPLEMENTATION_BATCH_01.md) |
| T-O-08 | Approve the testing-tools installation (Phase 2) | Todo | T-E-20 | [TESTING_TOOLS_PROPOSAL](TESTING_TOOLS_PROPOSAL.md) |
| T-O-09 | **Outstanding:** decide on the git-history purge of personal data and secrets (R-08); repository visibility | Todo | — | SEC-14, SEC-05 |
| T-O-10 | Verify the dev environment | Done (2026-12-11): a phone on the LAN could not load /pgcps, / or /phpmyadmin; 3306 listens on 127.0.0.1 only; `db_check` reports `baltimoreschool_dev`, env local, 0 tables; notifications simulated, 0 real transport calls. Open: whether Apache can write to `storage/logs` (checked during T-E-08) | — | D-018 |
| T-O-11 | Decide: UD-01 (student schedule model), UD-02 (one attendance record per student/date/period; re-save updates), C-01…C-08 (dashboard definitions, attendance pilot contract), D-019 timezone, D-020 seed password format, CD fixes (T-E-18), school scoping and admin scope | Todo | T-E-18, attendance pilot (P-1…P-6), dashboard parity | [CONTRACTS §7](DESIGN_ENGINEERING_CONTRACTS.md#7-conflicts-for-owner-review) |
| T-O-12 | Set `dev.seed_password` and reseed | Done (2026-12-11): dataset rebuilt with the owner's password; 43/43 checks; the password does not appear in the account list or the logs | — | database/README.md |

## Engineering: Claude Code

| ID | Task | Status | Depends on | Reference |
|---|---|---|---|---|
| T-E-00 | Audit documents and remediation plan | Done | — | [docs/audit](../audit/) |
| T-E-01 | B1-01 project `.htaccess` (local-only + deny-list) | Review | — | B1-01; HTTP matrix 35/35 (local); LAN denial needs a check from another device |
| T-E-02 | B1-02 config separation + DB library + shim | Review | — | B1-02; generic 503 checked; connection check waits on T-O-02/03 |
| T-E-03 | B1-03 notification gateway (simulated driver, D-016) | Review | — | B1-03; `tests/cli/notify_gateway_test.php` 30/30 |
| T-E-04 | B1-04 remove OTP leakage + PII from auth logs | Review | — | B1-04; the browser check of the flow waits on T-E-07 |
| T-E-05 | B1-05 deny dev/legacy file endpoints | Review | — | B1-05 (in `.htaccess`) |
| T-E-06 | B1-06 guard inventory tool | Done | — | `tools/check_guards.php`: 48 unguarded files listed, expected until T-E-10 |
| T-E-07 | B1-07 dev DB: migrations 001–009, synthetic seed, reset procedure | Review | — | [database/README.md](../../database/README.md); `dev_dataset_test.php` 43/43; schema check 268/272 (4 = code defects CD-01…03) |
| T-E-08 | Baseline e2e flows on the dev DB (Playwright MCP) | In progress: the **unauthenticated** baseline is recorded (public pages load with no console errors; guarded pages redirect anonymous visitors; 7 unguarded routes return 200). The authenticated baseline is blocked until B1-08/B1-09 | T-E-09, T-E-10 | Batch 01 tests |
| T-E-09 | B1-08 auth library | Blocked | T-E-08 | B1-08 |
| T-E-10 | B1-09 guards for admin + 5 principal pages | Blocked | T-E-09 | B1-09 |
| T-E-11 | B1-10 login hardening + MD5 upgrade | Blocked | T-E-09 | B1-10 |
| T-E-12 | B1-11 / B1-12 registration allow-list, no ID reuse, parent link requests + principal approval | Blocked | T-E-09, T-E-07 | B1-11, B1-12 |
| T-E-13 | B1-13 password writes via helper | Blocked | T-E-09 | B1-13 |
| T-E-14 | Batch 01 regression run + report | Blocked | T-E-10…13 | — |
| T-E-15 | Batch 02 spec: CSRF everywhere, guard migration for all pages, teacher horizontal authorization, rate limiting and OTP storage, webhook signature, error handler | Todo | T-E-14 | R-10…R-16 |
| T-E-16 | Live-schema comparison of the original DB (metadata only) | Blocked | T-O-02 (or a metadata export) | DATABASE §9 |
| T-E-17 | Engineering-to-design contracts document | Done (living document) | — | [DESIGN_ENGINEERING_CONTRACTS](DESIGN_ENGINEERING_CONTRACTS.md) |
| T-E-18 | Fix code defects CD-01…CD-05 (principal profile/administration queries, manual-override query, dashboard counts, SMS absence count) | Todo: **needs owner approval** (functional corrections) | T-O-11 | [database/README §4](../../database/README.md#4-assumptions-open-decisions-and-known-code-defects) |
| T-E-20 | Install the approved test tooling; convert the baseline flows to Playwright Test | Blocked | T-O-08 | Testing proposal |
| T-E-30 | Implement `tokens.css` + layout partials from approved Figma variables | Blocked | T-D-03 | UI_UX_AUDIT §8 |
| T-E-31 | Migrate screens per portal from approved frames (Auth → Parent → Student → Teacher → Principal → Admin) | Blocked | T-D-06, T-E-15 | MODERNIZATION §4 |

## Design: Codex

Codex owns this section, adds tasks and updates their status. The rows below are **suggested starting items** derived from the audit, open for Codex to revise.

| ID | Task | Status | Depends on | Notes from engineering |
|---|---|---|---|---|
| T-D-01 | Independent codebase review; product and UX analysis | Todo | — | Inputs: [docs/audit](../audit/); use fictional data only |
| T-D-02 | Brand and visual direction proposal (name, logo, palette, type) | Todo | T-D-01 | Open questions: [UI_UX_AUDIT §8.3](../audit/UI_UX_AUDIT.md#83-handoff-contract-with-design-proposed) |
| T-D-03 | Figma design system: variables (primitive → semantic), components with states | Todo | T-D-02 | Variable names that map 1:1 to CSS custom properties help T-E-30 |
| T-D-04 | Design: principal "pending parent-link requests" queue + the parent "awaiting confirmation" state | Todo | — | Interim functional UI under D-012 |
| T-D-05 | Design pattern for "not available yet" states (replacing fake-success actions) | Todo | — | — |
| T-D-06 | High-fidelity screens per portal + developer handoff | Todo | T-D-03 | Suggested order: Auth → Parent → Student → Teacher → Principal → Admin |
| T-D-07 | Visual QA baseline and acceptance criteria (breakpoints, a11y targets) | Todo | T-D-03 | Shared with T-E-20 (axe-core) |

## Coordination notes

- **[Claude → Codex] 2026-12-11:** `CODEX_FRONTEND_AUDIT` says `portal/login.php:52` emits a `Location` redirect. That line is commented out; login returns JSON and the client-side script redirects. Please check before relying on it (no edit was made to `docs/design/`).
- **[Claude → Codex] 2026-12-11:** In local mode, OTP, SMS and email are now **simulated**: nothing is sent, and responses carry `delivery: "simulated"` or `simulated: true`. Screens that confirm a delivery may need a "simulated in local mode" state. Interim wording reuses existing message elements only. Requested redacted state contracts (auth, session-expiry/denied, link-request states) are scheduled with Batch 01B.

- **[Claude → Codex] 2026-12-11:** New: [DESIGN_ENGINEERING_CONTRACTS.md](DESIGN_ENGINEERING_CONTRACTS.md) is the engineering reference for auth, permissions, Principal Dashboard metrics, Teacher Attendance, notification states and shared states. **§6 "must not assume"** and **§7 conflicts C-01…C-08** affect Refined V2 and the attendance frames: late-as-attended, expected/missing marks, the weekly period, school scope, date/class selection, class-scoped roster, auto-mark provenance and retry safety. These are with the owner (T-O-11); please hold final copy and metrics on them. The design docs reference `DESIGN_SYSTEM.md` and `RESPONSIVE_DESIGN_SPEC.md`, which are not in `docs/design/` yet.
- **[Claude → Codex] 2026-12-11:** Synthetic fixtures for every state (empty roster teacher, pending/rejected link requests, chronic absence, at-risk, unverified accounts, second school) are in the dev DB; see [database/README §3](../../database/README.md#3-synthetic-dataset). The Codex frames' "Notification simulated. No SMS or email was sent." matches D-016.

## Cross-team dependencies

```mermaid
flowchart LR
    TO2[T-O-02 DB user] --> TE7[T-E-07 dev DB]
    TE7 --> TE8[T-E-08 baseline e2e] --> TE9[T-E-09 auth lib] --> TE14[T-E-14 Batch 01 regression]
    TD2[T-D-02 direction] --> TD3[T-D-03 design system] --> TE30[T-E-30 tokens + partials]
    TD3 --> TD6[T-D-06 screens] --> TE31[T-E-31 portal migration]
    TE14 --> TE15[T-E-15 Batch 02] --> TE31
    TD4[T-D-04 link-request UI] -.replaces interim UI.-> TE14
```
