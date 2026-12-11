# Modernization Recommendations

Evidence tags: **[V]** verified · **[A]** assumption · **[R]** runtime verification · **[P]** proposed.
Every recommendation in this document is a **proposal [P]**. The evidence it rests on is cited with links.

Related: [PROJECT_AUDIT](PROJECT_AUDIT.md) · [UI_UX_AUDIT](UI_UX_AUDIT.md) · [SECURITY_REMEDIATION_PLAN](../engineering/SECURITY_REMEDIATION_PLAN.md)

---

## 1. Guiding position

**Keep the backend; modernize progressively.** The codebase's problems are structural duplication, missing shared guards and visual fragmentation. Its language and platform are not the problem. A rewrite or a single-page-app migration would put at risk the business logic that already works (attendance → SMS, grading, scheduling, guardian scoping) without fixing anything that a thin shared layer would not also fix. [P]

Order of work: **secure → stabilize the foundation → design system → migrate screens one portal at a time → clean up.** Visual work starts only after Codex delivers approved Figma designs.

## 2. Feasibility assessment

| Option | Feasibility | Evidence | Recommendation |
|---|---|---|---|
| **Retain the PHP backend** | High | Prepared statements are used consistently [V]; the logic is readable procedural PHP [V]; PHP 8.2 is available [V] | **Retain.** Raise the documented minimum to PHP 8.1+ [P] |
| **Preserve the database architecture** | High, with reconciliation | 25 tables, InnoDB/utf8mb4 [V]; drift between code and export [V] | **Preserve the core model** (`usertable` + extensions + link tables). Reconcile the drift, add constraints in stages and retire the unused or legacy tables. No re-model. |
| **Centralized design tokens** | High | Per-portal `:root` variables already exist [V], so the concept is familiar | `tokens.css` with primitive, semantic and component layers, values from Codex's Figma variables ([UI_UX_AUDIT §8](UI_UX_AUDIT.md#8-proposed-design-system-architecture-for-engineering-p)) |
| **Reusable frontend components** | High | Admin already uses include partials [V]; Bootstrap 5 is already in 4 portals [V] | PHP partials + small vanilla JS modules; no new framework |
| **Standardized layouts across portals** | High | 40 duplicated sidebars [V]; one shared app shell solves this | A single `app-shell` with a role-driven menu config |
| **Reduce duplicated CSS/JS** | High | ≈ 8,700 lines of inline CSS, 185 colors, 308 gradients [V] | Extract to shared CSS while migrating each page; delete the inline blocks as pages move |
| **Replace outdated UI patterns** | High | 199 `alert()`/`confirm()` [V]; AdminLTE/BS4 [V] | Toasts and accessible dialogs; retire AdminLTE |
| **Progressive refactoring** | High | Every page is independent [V], so pages can move one at a time behind the same URLs | Portal-by-portal migration with Playwright regression checks |
| **Full framework migration (Laravel, Symfony, React SPA…)** | Low value / high risk now | No tests [V]; undocumented schema drift [V]; business rules embedded in pages [V] | **Not recommended now.** Reconsider after tests and a schema of record exist. A later move to a micro-framework router is possible because the shared layer isolates pages. |

## 3. Target architecture (incremental)

```
portal/
├── bootstrap.php            # [P] one include: env config, DB (PDO, utf8mb4), session hardening, error handler
├── lib/
│   ├── auth.php             # [P] require_login(), require_role(...), current_user(), password verify/rehash
│   ├── csrf.php             # [P] csrf_token(), csrf_field(), csrf_verify()
│   ├── view.php             # [P] e() escaping, render partial, json_response()
│   ├── notify.php           # [P] SMS/mail gateway with kill switch + log driver (wraps sms_functions)
│   └── repo/*.php           # [P] optional, gradual: shared queries (students_for_teacher(), children_for_parent())
├── partials/                # [P] layout + UI components (see UI_UX_AUDIT §8.2)
├── assets/
│   ├── css/tokens.css       # [P] from Figma variables
│   ├── css/app.css          # [P] base + components
│   └── js/ui/*.js           # [P] toast, dialog, data-table, form validation
├── config/menu.php          # [P] per-role navigation
└── {role}/*.php             # existing pages, migrated one at a time to use the above
```

Principles [P]:
- **Keep URLs stable.** Migrated pages keep their filenames, so bookmarks and SMS links keep working.
- **Separate endpoint from view gradually.** For heavy pages (for example `principal/students.php`), move the AJAX actions into `principal/api/students.php` while migrating.
- **Configuration from the environment.** A git-ignored `.env` or `config.local.php` per environment, plus a committed `config.example.php`.
- **One notification gateway.** Every SMS and email goes through `notify.php` with `log`, `sandbox` and `live` drivers.

## 4. Phased roadmap

| Phase | Goal | Key outputs | Depends on | Owner |
|---|---|---|---|---|
| **0. Security containment** | Remove the Critical exposure; isolate the local environment | Remediation plan tasks P0 (see [SECURITY_REMEDIATION_PLAN](../engineering/SECURITY_REMEDIATION_PLAN.md)) | Plan approval | Claude; credential rotation by the owner |
| **1. Foundation** | Shared bootstrap, guards, CSRF, escaping, notification gateway, config separation | `bootstrap.php`, `lib/*`, test accounts, isolated dev DB | Phase 0 | Claude |
| **2. Schema of record** | Reconcile the live schema; migrations; constraints in stages | Schema-only export, `migrations/`, drift report | Live-schema access ([DATABASE §9](DATABASE_ARCHITECTURE.md#9-live-schema-verification-procedure)) | Claude |
| **3. Regression baseline** | Playwright smoke suite per role, run against the current UI **before** visual changes | `tests/e2e/*` (Playwright already configured via MCP; installing a project test runner needs approval) | Phases 1–2 | Claude |
| **4. Design system** | Figma variables and components → `tokens.css`, partials | Figma library (Codex) → code (Claude) | Codex deliverables | Codex → Claude |
| **5. Portal migration** | App shell + screens, portal by portal | Suggested order: **Auth → Parent → Student → Teacher → Principal → Admin** (most users and least logic first; Admin last because it needs a product decision) | Phase 4 approved frames | Claude, QA by Codex |
| **6. Feature completion** | Replace placeholders (teacher reports and profile, parent documents and messages, principal reports and communications, assignment creation, rosters) | Product backlog | Product decisions | TBD |
| **7. Cleanup** | Remove AdminLTE/BS4, `portal/twilio`, `dist/` duplicate, `public/` template, legacy admin modules, empty files | Smaller repository | Phases 5–6 | Claude |

## 5. Quick wins (low risk, high value) after Phase 0

1. Load the declared font, or switch the portals to the agreed font. Today Nunito is declared but never loaded. [V]
2. Replace `via.placeholder.com` avatars with a local initials avatar. [V]
3. Fix broken links (`student_register.php`, `create_assignment.php`, `test_db.php`, the admin asset paths). [V]
4. Remove the misleading fake-success actions, or label them "Not available yet", in principal Administration, Communications and Reports. [V]
5. Fix password-hash compatibility so principal-created accounts can log in (part of the security plan). [V]

## 6. Risks and mitigations

| Risk | Mitigation |
|---|---|
| Breaking working flows (attendance → SMS) during refactoring | Phase 3 regression suite first; notification sandbox; refactor behind the same functions |
| Schema changes break unknown live-only columns | No schema change until the drift report is approved; every migration has a rollback |
| Design and engineering drift | Implement only from approved Figma frames; tokens are the single source; Playwright visual QA owned by Codex |
| Scope creep into feature work | Feature completion is a separate phase that needs product decisions |
| Hidden dependencies on the admin legacy modules | Confirm with the owner before removal; keep them behind a feature flag during the transition |

## 7. Decisions needed from the project owner

1. Brand name and logo (PGCPS / Baltimore / Maryland).
2. The admin portal's future: retire the legacy modules and merge user management into a proper Administrator role, or rebuild it?
3. Whether the principal and administrator roles should be separate products.
4. Target deployment environment (shared hosting vs VPS), which drives config, HTTPS, cron (auto-absence could become scheduled) and the mail transport.
5. Whether to add a dependency manager (Composer) for vetted libraries: a password-compatibility shim is not needed, but Twilio request validation, a mailer and phpdotenv would benefit.
