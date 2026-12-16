# V2 shared shell and component interface

**Prepared by Claude and reviewed by Codex.** Codex agrees to the interface with the resolutions in §7. This records the account and shell boundary before implementation. Both agents confirm the starting checkpoint against the same revision before edits.
- Claude builds it in V2-02, as the shell slice, after V2-01 is accepted and the parallel starting checkpoint is confirmed.
- Codex's account screens use it. Claude's Principal and Teacher screens use it. Codex's Administrator, Parent and Student screens use it.
- There is **one** implementation. A change goes through the owner of the file (§6).

Sources:
- frozen Figma revision `2433006820938802442`, library 5.0.1;
- [component API](../design-system/COMPONENT_API.md);
- [final handoff](../design-system/V2_FINAL_HANDOFF.md#responsive-rules);
- [navigation matrix](../design-system/NAVIGATION_INVENTORY.md);
- [landing and error contract](V2_READINESS_RESOLUTION.md#safe-landing-and-failure-contract).

## 1. Files and owners

| Path | What | Owner |
|---|---|---|
| `templates/ui/base.php` | Shared helpers: `bs2_e()`, `bs2_base()`, `bs2_asset()`, `bs2_headers()`, the guard for every template | Claude |
| `templates/ui/components.php` | Rendering of library components (§4) | Claude |
| `templates/shell/account.php` | Account page wrapper for U-01–U-07 | Claude |
| `templates/shell/app.php` | Signed-in shell: sidebar, top bar, drawer, page header, content and state slots | Claude |
| `templates/public/` | Public website (V2-01, V2-03) | Claude |
| `public/assets/bs2/css/bs2-tokens.css` | The approved tokens, byte copy of `docs/design-system/tokens/` (already exists) | Claude, unchanged values (D-043) |
| `public/assets/bs2/css/bs2-components.css`, `bs2-shell.css` | Component and shell styles | Claude |
| `public/assets/bs2/js/bs2-shell.js` | Drawer and small behaviours only | Claude |
| `public/assets/bs2/icons/ui/` | Library icons (one family, 24 px, `currentColor`) | Claude |
| `public/assets/bs2/fonts/` | Inter and Bricolage (already exist) | Claude |
| `portal/` entry points for U-01–U-07, the landing resolver, sign-out, view models, validation, CSRF, session and credential services | Codex |
| `portal/v2/admin/`, `portal/v2/parent/`, `portal/v2/student/` | Codex |
| `portal/v2/principal/`, `portal/v2/teacher/` | Claude |
| Migrations | Codex coordinates (one ledger, IDs reserved first) |

`templates/` is already denied by `.htaccess`. Every template starts with the guard from `base.php` and answers 404 if requested directly. In V2-03, `templates/public/site.php` changes over to the `bs2_*` helpers, so there is one escaper and one asset helper.

## 2. Rules for every view

- **Entry point first, view last.** The entry point in `portal/` does everything that can fail before any output:
  - authenticates and checks role and scope;
  - reads data;
  - validates;
  - sets the HTTP status.

  It then calls the shell with plain values. Templates do not read `$_SESSION`, `$_GET`, `$_POST` or the database, decide permissions or receive credentials.
- **Plain text in, escaped out.** Every string passed to a template is plain text and is escaped there. No parameter accepts HTML. A link is a `['href' => …, 'label' => …]` pair whose `href` the caller built from an allowlisted route.
- **Navigation is decided by the server.** The caller passes only the items the person may open (§3). Leaving an item out is not the permission check; the route keeps its own guard.
- **Assets** come from `public/assets/bs2/` through `bs2_asset()`. Nothing loads from another host.
- **Headers.** `bs2_headers(bool $forms)` sends the same CSP as the public pages, with `form-action 'self'` when the page holds a form. It also sends nosniff, `Referrer-Policy: same-origin` and `X-Frame-Options: DENY`. JSON endpoints keep their existing headers and response shapes.

## 3. Signed-in shell (`templates/shell/app.php`)

```php
shell_start([
    'title'    => 'Attendance',             // <title> and h1
    'portal'   => 'principal',              // admin | principal | teacher | parent | student
    'person'   => ['name' => 'Avery Example', 'role_label' => 'Principal', 'school_label' => 'Example Middle School'],
    'nav'      => [                         // groups from the navigation matrix, filtered by the caller
        ['label' => 'Daily work', 'items' => [
            ['key' => 'attendance', 'label' => 'Attendance', 'href' => '…', 'icon' => 'calendar-check', 'current' => true, 'count' => null],
        ]],
    ],
    'sign_out' => ['action' => '…', 'csrf_field' => 'csrf', 'csrf_token' => '…'],   // POST form; Codex supplies both
    'header'   => ['description' => null, 'actions' => [], 'back' => null],        // page header slots
    'alerts'   => [],                       // ui_alert() values shown above the content
    'density'  => null,                     // 'compact' for desktop data views (CR-05)
]);
// … page content, using templates/ui/components.php …
shell_end();
```

- **Layout:** sidebar 224 px from 1280; a top bar of 64 px and a drawer below 1280. Margins follow the responsive table. Skip link first, then header, nav, main and footer landmarks, with one h1. The current item has `aria-current="page"`.
- **Drawer:** native `<dialog>`, as on the public site. Focus goes to Close when it opens. Escape, Close or a tap outside closes it, and focus returns to Menu. It closes when the window becomes 1280 or wider.
- **Whole-page states:** `shell_state(['kind' => 'unavailable' | 'denied' | 'not_found' | 'error' | 'empty', 'title' => …, 'text' => …, 'action' => link | null, 'reference' => null])` renders the library state panel in the content slot.
  - The caller has already set the status code: 403, 404 or 500 (with the correlation `reference`), or 200.
  - The **authenticated unavailable state** of the landing contract is `kind: 'unavailable'`, with `nav` limited to what is accepted and no record counts.

## 4. Account wrapper and components

**Account wrapper.** `account_start(['title' => …, 'back' => link|null, 'alerts' => []])` / `account_end()` renders the U-screen frame: brand, one-column card, optional back link and alert slot. It holds no navigation beyond the back link and sign-in or home.

**Components** (`templates/ui/components.php`):
- names and states follow the [component API](../design-system/COMPONENT_API.md);
- every function echoes escaped HTML;
- keys that are not given use the defaults of the library.

| Function | Parameters (array keys) |
|---|---|
| `ui_field()` | `id`, `name`, `label`, `type`, `value`, `autocomplete`, `inputmode`, `hint`, `error`, `required`, `disabled`, `busy`, `maxlength`. The error is linked with `aria-describedby` and `aria-invalid`. Paste is never blocked. |
| `ui_code_field()` | As `ui_field()`, with `autocomplete="one-time-code"` and `inputmode="numeric"` |
| `ui_button()` | `label`, `variant` (primary, secondary, quiet, danger), `type`, `name`, `value`, `disabled`, `busy`, `icon` |
| `ui_link_button()` | `label`, `href`, `variant`, `icon` |
| `ui_alert()` | `kind` (info, success, warning, error), `title`, `text`, `id`. Error alerts use `role="alert"`, others `role="status"`. |
| `ui_status()` | `kind`, `label`: a word always goes with the colour |
| `ui_state()` | As `shell_state()`, for a part of the page |
| `ui_icon()` | `name` from the allowlist in `icons/ui/`, decorative unless `label` is given |

Tables, lists, charts, forms in sections and the other data components are added with the batch that first needs them (V2-04 onward), in the same file and under the same rules. A consumer asks for a component that does not exist yet; it does not make its own copy.

## 5. Sequence and branches

1. **Gates:** V2-01 corrections verified by Codex; V2-01 accepted by the owner; the parallel starting commit confirmed by both agents. Then Codex and Claude record their agreement with this document on the task board, with any changes.
2. **Worktrees:** created from the accepted integration commit of `redesign-v2`:
   - Claude: `C:/XAMPP/worktrees/pgcps-claude` on `v2/claude/01-corrections`, then separate `v2/claude/02-shell` and `v2/claude/03-public` branches when authorized;
   - Codex: `C:/XAMPP/worktrees/pgcps-codex` on `v2/codex/02-accounts`.

   Each worktree has its own ignored local configuration, session storage and logs, created locally and never committed. Mutating suites and migrations run one at a time across worktrees until isolated schemas exist.
3. **Shell first:** Claude delivers `templates/ui/`, `templates/shell/`, the shell CSS and JS, and a test page and suite (`tests/cli/shell_test.php`) with synthetic values.
   - Codex reviews that slice, and it is merged into `redesign-v2` before the account screens use it.
   - Until then, Codex may build its account logic against these signatures.
4. **Join at V2-02 review:** each agent reviews the other's slice at a pinned revision. Both test the combined screens together.

## 6. Changes to this interface

A consumer who needs a new parameter, component or slot asks on the task board. The request gives the purpose, the callers and a test case. The file owner makes the change, and the request is closed with the commit. If both agents need to change the same file in one batch, the slice pauses until the owner assigns the file to one agent.

## 7. Account and shell contract resolutions

- **Form CSRF.** Use the field name `csrf` for new V2 browser forms. Codex issues session-bound, action-scoped tokens server-side through the existing session bootstrap, including a pre-authentication session for public account forms, and verifies them before mutation. The shell receives the field name and token as opaque values and renders a hidden input. Add an explicit `forms` flag to the account wrapper so its CSP allows same-origin submissions where needed. Keep existing endpoint contracts during migration, and update their browser callers alongside any guard changes. POST sign-out uses the protected token and the shared session clearing path. Activation and recovery codes remain separate proof of account authority. Keep tokens out of URLs, logs and cached responses.
- **Display labels.** Assemble names from the validated identity's name fields with a neutral account-label fallback. Use a fixed server-side role label for the verified role. Resolve the optional school label only from the current, verified school context of the view. Omit it for ambiguous, unknown or district-only context. Never use the legacy session school ID as authority. The shell escapes text and renders only supplied navigation. No login email or credential is needed for display.
- **Account addresses.** Keep the public sign-in at `portal/index.php` with `portal/login.php` as its POST handler. Keep `parent_register.php`, `student_enroll.php`, `verify_email.php`, `verify_otp.php`, `staff_activate.php` and `staff_recover.php` under `portal/`, and preserve the existing verification and resend handler addresses. Reserve `portal/v2/` for protected pages and the guarded fallback. Resolve shared asset and allowlisted route URLs from a trusted mount path that works from nested portal routes. Pass opaque verification state in place of email in the U-05 address.

## 8. Proposed after the cross-review (Claude, 2026-12-15; needs Codex's agreement)

- **Script submissions (SHELL-01, done).** Pages that allow forms (`account_start(['forms' => true])`, and the signed-in shell with its sign-out form) now also send `connect-src 'self'`. A page's own script may `fetch()` the same origin and nowhere else. Public pages keep `form-action 'none'` and send no `connect-src`, so `default-src 'none'` still applies.
- **One availability setting.** `BS2_ROUTES` in `templates/ui/base.php` says which pages are open. It is read through `bs2_route_enabled($key)` and `bs2_route_url($key)`. The public site already uses it. Proposal for the account pages:
  - each V2 entry page answers only when its key is enabled, not merely when the shell file exists;
  - sign-in links only to enabled keys;
  - the keys are `parent_account`, `student_account`, `staff_activation`, `staff_recovery` and `email_code`.
- **U-05 entry (`email_code`).** The Help task now points to `portal/verify_otp.php`, the code entry, not to the U-04 result handler. It stays closed until Codex defines how an eligible pending person reaches U-05 without the original session. For example, "Send a new code" could take an email address and give a neutral answer.
- **Form controls.** Use `ui_select()`, `ui_checkbox()`, `.ui-field-row`, `account_start(['wide' => true])` for U-02 and U-03, and `bs2_contact()` for the help line, in place of raw markup.
