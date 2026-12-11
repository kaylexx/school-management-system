# Automated Testing Tools: Evaluation and Installation Proposal

| | |
|---|---|
| **Status** | Proposal. **Nothing has been installed.** |
| **Owner** | Claude Code (engineering tests); Codex (visual and accessibility QA) |
| **Constraint** | Dependencies need owner approval before installation |

## 1. Environment (verified 2026-12-11)

| Tool | Present | Notes |
|---|---|---|
| XAMPP PHP 8.2.12 | Yes | Same runtime as Apache; use `C:\xampp\php\php.exe` for all CLI checks |
| PHP 8.4.11 on PATH | Yes | A different version; avoid it for tests |
| Node.js 22 / npm 11 | Yes | Enables Playwright Test without new system software |
| Composer | **No** | PHP libraries would need Composer or self-contained `.phar` files |
| Playwright MCP | Yes (both agents) | Exploratory and scripted browser checks; not a repeatable test suite in the repository |
| PHP extensions | `pdo_mysql`, `curl`, `openssl`, `mbstring` | `sodium`/`intl` not listed; not required |

## 2. What Batch 01 needs: no installation

Batch 01 can be verified with what exists: `php -l`, custom CLI assertion scripts (`tests/cli/*.php`), `tools/check_guards.php`, `curl` access matrices and Playwright MCP flows. The proposals below are for **repeatable regression suites** from Batch 02 onward.

## 3. Candidates

| Tool | Purpose | Install footprint | Fit | Recommendation |
|---|---|---|---|---|
| **Playwright Test** (`@playwright/test`) | Repeatable end-to-end regression per role; traces and screenshots; the same engine as the MCP | `tests/e2e/package.json` + `node_modules` (dev only, git-ignored, web-denied) + browser binaries (Chromium only, about 150–300 MB in the user profile) | High: the app is server-rendered pages and AJAX, and e2e covers it best | **Approve (Phase 2)** |
| **@axe-core/playwright** | Automated WCAG checks inside the e2e runs | Small npm dev dependency | High, and shared with Codex visual/a11y QA | **Approve (Phase 2)**, owned jointly with Codex |
| **PHPUnit 11** (as a pinned `.phar`) | Unit and integration tests for `portal/lib/*` (auth, notify, repositories) and the migrations | One `.phar` in `tools/` (checksum-verified), no Composer | Medium–High as the shared library grows | **Approve (Phase 2)**; until then, plain CLI assertions |
| **PHPStan** (as a `.phar`) | Static analysis (undefined variables, wrong calls) at level 1–3 on `portal/lib` | One `.phar` | Medium; legacy pages will produce noise, so scope it to new code | Optional (Phase 3) |
| **Composer** | Package manager | System install | Needed only if several PHP libraries are adopted (Twilio request validator, mailer, dotenv) | Defer; revisit with D-MOD-05 |
| Pest, Codeception, Cypress, Selenium | — | — | Overlap with the above or add complexity | Not recommended |

## 4. Proposed installation plan (for approval)

| Phase | Install | Where | Approval |
|---|---|---|---|
| 1 (Batch 01) | Nothing | — | — |
| 2 (Batch 02) | `@playwright/test`, `@axe-core/playwright`, Chromium browser; `phpunit.phar` (pinned version + SHA-256) | `tests/e2e/` (npm, local only), `tools/phpunit.phar` | **Owner** |
| 3 | `phpstan.phar` (optional) | `tools/` | Owner |

Safeguards:
- All test paths are web-denied by `/.htaccess` and git-ignored where they hold binaries.
- Tests run **only** against `baltimoreschool_dev`; the test bootstrap aborts on any other DB name.
- Notifications are forced to the `log` driver during tests.
- No CI service is introduced without a separate decision.
