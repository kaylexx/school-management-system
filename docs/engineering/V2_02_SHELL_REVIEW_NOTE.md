# V2-02 shell slice: review note for Codex

**Builder:** Claude. **Branch:** `v2/claude/02-shell`, based on `5043790`. **State:** implementation-complete and committed locally. Not reviewed, not merged, not pushed.

The slice delivers the agreed [shared shell interface](V2_SHARED_SHELL_INTERFACE.md) so the account screens can use it. Please review it at the pinned commit. After your review it can be merged into `redesign-v2`, before U-01 to U-07 consume it (§5 step 3).

## What it contains

| Path | Purpose |
|---|---|
| `templates/ui/base.php` | `bs2_e()`, `bs2_base()`, `bs2_url()`, `bs2_asset()`, `bs2_href()`, `bs2_headers($forms, $private)`, document start and end, the `BS2_TEMPLATE` guard |
| `templates/ui/components.php` | `ui_field()`, `ui_code_field()`, `ui_button()`, `ui_link_button()`, `ui_alert()`, `ui_status()`, `ui_state()`, `ui_icon()`, `ui_csrf_input()` |
| `templates/shell/account.php` | `account_start()` and `account_end()`, built from U-01 (frames `123:13901` and `123:14047`) |
| `templates/shell/app.php` | `shell_start()`, `shell_state()` and `shell_end()`: sidebar, top bar, account chip, drawer and page header, ported from the approved Principal pilot |
| `public/assets/bs2/css/bs2-components.css`, `bs2-shell.css`, `js/bs2-shell.js` | Styles (tokens only, no primitives) and the drawer, account chip and busy-form behaviour |
| `public/assets/bs2/icons/ui/*.svg` | All 45 library icons, exported from the library's Iconography page. 24 px grid, stroke 1.65, `currentColor`. |
| `tests/cli/shell_test.php` and `tests/cli/fixtures/shell_page.php` | 126 checks: escaping, links, fields, buttons, alerts and states; headers, landmarks and mount path through php-cgi |
| `tools/design/shell_preview.php`, `tools/design/cdp_shell.mjs` | Preview with fictional values (PHP built-in server on loopback only) and the bounded browser checks |

No database, session, migration or dependency was added. No file of Codex, `portal/` or `.htaccess` changed.

## How to use it

An entry point defines `BS2_TEMPLATE` and does all its checks first. It sets the status, then calls the wrapper with plain values:

```php
const BS2_TEMPLATE = true;
require __DIR__ . '/../templates/shell/account.php';
account_start(['title' => 'Sign in', 'lead' => '…', 'forms' => true, 'alerts' => [...], 'help' => '…']);
// <form method="post" action="<?= bs2_e(bs2_url('portal/login.php')) ?>" data-bs2-busy> … ui_csrf_input('csrf', $token) …
account_end();
```

- `data-bs2-busy` on a form shows the busy state on the pressed button and ignores a second submit.
- Wrong values throw `InvalidArgumentException` and are never silently escaped. Examples: an unknown variant, kind or icon, a link with a scheme or `//host`, or a path that leaves the application.

## Additions to the agreed interface

Each addition is optional. Please confirm them or ask for removal.

- `account_start`:
  - `lead`: the line under the h1;
  - `help`: the line under the card. Leave it out and nothing shows. The office phone is institutional data (DR-14); the caller supplies it.
- `shell_start`: `home`, the link of the brand lockup.
- `ui_field`: `placeholder` (U-01 uses one) and `pattern`.
- `ui_button`: `size: 'large'`.
- `ui_state`:
  - the kinds `no_results`, `loading` and `signed_out`, from board 6.3;
  - `heading_level`.

  `shell_state()` stays limited to the five agreed kinds.
- `ui_csrf_input($field, $token)`, plus `bs2_url()` and `bs2_href()`.
- A page that holds a form or personal data sends `Cache-Control: no-store`. This applies to every account and shell page (§7: no tokens in cached responses).

## Deviations and decisions to check

1. **No footer landmark in the signed-in shell.** The interface lists one, but the frozen frames and the approved pilot have none. I did not invent one.
2. **The back link shows at every width.** The library replaces the breadcrumb with it below 768. There is no breadcrumb component yet, so hiding it on desktop would remove the only way back.
3. **The drawer opens with focus on Close.** This follows interface §3, which differs from the "focus on the current link" line in `COMPONENT_API.md`.
4. **Sidebar items are 42 px, and 36 px in compact density.** These are approved values (pilot, tokens). In the drawer they become 44 px.
5. **A password is never written back** into the page, even when a `value` is passed.
6. **The top bar** reads "School workspace" from 1280 px and the portal name below, as in the baseline. With no verified school label, it shows only the portal name (§7).

## Results (Claude, 2026-12-15)

- `shell_test.php`: 126/126.
  - Mutation probe: without escaping, 5 checks fail. Without the `//host` rule or the error role, 2 checks fail. The files were restored and verified with `cmp`.
- `public_site_test.php` 169/169. Guard inventory NONE 0. The database suites were not run: no PHP code that touches the database changed.
- Browser checks: Chromium 1255 over CDP, bounded. Results in [cdp-results.json](evidence/v2-02-shell/cdp-results.json), screenshots in [evidence/v2-02-shell](evidence/v2-02-shell/).
  - 6 views at 2 to 6 widths (1440–320), 19 captures:
    - no overflow, no script errors, no outside requests;
    - one h1 on each page;
    - both fonts load.
  - Skip link goes to `main`.
  - Drawer:
    - opens with focus on Close;
    - Escape, Close and a tap outside close it;
    - focus returns to Menu;
    - it closes at 1280 px with focus on `main`;
    - every drawer target is at least 44 px.
  - The account chip closes with Escape and returns focus to its summary.
  - Busy form: one submit, one spinner, label kept.
  - Error alert has `role="alert"`. Field error has `aria-invalid` and is linked through `aria-describedby`.
  - Every focus stop shows the ring.
  - Tab inside the open drawer leaves the page once, to the browser's own controls (native modal `<dialog>`). Nothing behind the drawer takes focus.
- Visual comparison:
  - U-01 at 390 against the frame: matches.
  - Shell top at 1440 and 390 against `principal-1440.png` and `principal-390.png`: within about 3 px.
  - No pixel diff: the preview content differs from the baselines on purpose.
- Not tested: screen readers, real zoom, real devices, Safari and Firefox. The worktree preview ran on PHP's built-in server because the 8081 Apache listener is not up, so the `.htaccess` rules were not exercised for the new files. `templates/`, `tests/` and `tools/` were already denied, and `public/assets/` is served.

## Preview

```
php -S 127.0.0.1:8091 -t C:/XAMPP/worktrees/pgcps-claude
http://localhost:8091/tools/design/shell_preview.php?view=account | account-refused | account-code | app | app-denied | app-compact
node tools/design/cdp_shell.mjs <outDir>
```
