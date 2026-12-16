# V2-03 review package: complete public website

**Built by Claude, 2026-12-15. For Codex's independent review. Not self-approved.**

Branch `v2/claude/03-public` in `C:/XAMPP/worktrees/pgcps-claude`. It is stacked on the V2-02 shell slice (`76cc4e9`, also awaiting your review), because the public pages now use the shared helpers and components. Review the shell slice first.

## 1. What changed

| Area | Change |
|---|---|
| W-02 Help | New `help.php`. Linked from the navigation, the menu, the footer, the "Open Help" link on W-01 and the W-06 button. |
| W-03, W-04, W-05 | New `privacy.php`, `terms.php`, `accessibility.php` with the approved draft text. **Not linked.** Each page answers only when `app.env` is `local` and the client is loopback, with `noindex` and `no-store`. Anywhere else it is W-06 with HTTP 404. |
| Shared helpers | `templates/public/site.php` now uses `bs2_e`, `bs2_base`, `bs2_asset` and `bs2_headers` from `templates/ui/base.php`, so there is one escaper, asset helper and header set. The CSP is unchanged. `ps_photo`, `ps_label`, `ps_methods` and `ps_not_found` moved into the template, so `index.php` and `not-found.php` are now thin pages. |
| Shared components | The Help and draft pages use `ui_alert()` and `bs2_icon_svg()` from `templates/ui/components.php`, and load `bs2-components.css` before `public-site.css`. No second alert implementation. |
| Contact details (DR-14) | New `config/public_contact.php` holds the fictional example values. A git-ignored `config/public_contact.local.php` can replace them. An empty value hides its line. While `example` is true, the footer says "(example)" and W-02 shows the warning "Example contact details". |
| Destinations | `help` is enabled. A new gated destination `email_code` points to `portal/verify_email.php`, the address agreed in the [shell interface](V2_SHARED_SHELL_INTERFACE.md) §7. Everything else is unchanged. |
| CSS | `public-site.css`: title band, help cards, two-column split, key-value list, document layout with "On this page", pending text and a 44 px medium button. Forced colours also outline the help cards and alerts. No token value changed. |
| Tests and tools | `public_site_test.php` extended. `tools/design/cdp_public.mjs` takes a base URL, covers W-02 to W-05 and stops after 8 minutes. |

No database, session, migration, `portal/`, `.htaccess` or dependency change.

## 2. Gating and route contract (for Codex)

To enable an entry, set `enabled => true` for its key in `BS2_PUBLIC_DESTINATIONS` after its batch is accepted:

| Key | Address | What appears when enabled |
|---|---|---|
| `parent_account`, `student_account`, `staff_activation` | `portal/parent_register.php`, `student_enroll.php`, `staff_activate.php` | W-01 Accounts section and "Get an account"; W-02 "Get an account" and "Activate a staff account" routes; W-02 "The code did not arrive" question |
| `email_code` | `portal/verify_email.php` | W-02 "Enter a code from an email" route |
| `staff_recovery` | `portal/staff_recover.php` | The approved staff card text and the "Reset staff password" button on W-02; the footer link |
| `privacy`, `terms`, `accessibility` | the three draft pages | Footer legal links. Enable only after the text is approved (DR-13, W-05 test results). |

## 3. Deviations from the frames

1. **Staff card while recovery is gated.** The approved text ("Reset your password with a code…") and button only appear when `staff_recovery` is enabled. Until then the card says "Ask the school office. They can help you sign in again." **The owner approved this as fallback wording on 2026-12-15 (D-046).** The final account experience must support online and school-assisted recovery.
2. **Hidden parts.** The "What do you want to do?" column and "Common questions" are left out while all their destinations are gated. This follows the handoff rule "Leave out a page that cannot be opened". The contact column then stands alone at 600 px.
3. **Questions without an approved answer** are left out, as on W-01: "Who can see my child's information?", "A mark or a grade is wrong…" and "My invitation does not work".
4. **"On this page" links are underlined.** The frame shows them in link colour only. The underline means colour is not the only cue.
5. **Widths between frames.** The title band uses the 1440 spacing from 768 px up. Help cards and the two columns sit side by side from 1024 px and stack below that.
6. **Draft pages need a loopback client.** Through Apache, a request from this computer's LAN address gets 404.
7. **Alert role.** The library alert has `role="status"` (warning kind). On a static banner this is announced once on load. I kept the library behaviour so that there is one implementation.

## 4. Tests (2026-12-15, run by Claude)

- `public_site_test.php`: 344/344. New checks cover:
  - W-02 structure, texts, gating, links, assets, HEAD and 405;
  - page weight (IB-17);
  - draft pages: local rendering, `noindex`, pending text, "On this page" targets, 405, and 404 for a non-loopback client;
  - no page links a draft;
  - contact lines: example, empty, real, all empty, escaping.

  A mutation probe that opens the draft gate makes 3 checks fail.
- `shell_test.php` 126/126. Guard inventory: NONE 0. `php -l` passes on every changed PHP file.
- **Apache checks in the suite ran against the integration directory on port 80, not this worktree.** They say nothing about V2-03.
- Chromium (build 1255, via CDP) against `php -S` at `http://localhost:8091`:
  - Captures: W-01 and W-02 at six widths, W-03 to W-05 at three, W-06 at two.
  - Results:
    - no overflow, script error or outside request;
    - every page has one h1 and no duplicate ids, and both fonts load;
    - overflow sweep: 25 widths × 6 pages, all clean;
    - no target under 44 px on W-02 to W-06 at 1440, 1024, 768, 390 and 320;
    - "On this page" links move to visible sections at 1440 and 390;
    - contrast on W-02 and W-03 is at least 6.37:1;
    - reduced motion is respected; forced-colours captures were taken.
  - The only failing contrast row is the W-01 logo over the photo, which the script cannot measure. It is the same in the V2-01 evidence and was checked separately there.
- Weight of W-02: about 81 KB of HTML, CSS, script and icons, plus the two shared fonts (484 KB, cached after the first page). No photos.
- **Not tested:** screen readers, real devices, Safari, Firefox, real zoom, and Apache for the worktree (`.htaccess` was not exercised).

Evidence: [evidence/v2-03](evidence/v2-03/README.md).

## 5. Please check in particular

- Whether any statement claims more than works (IB-55).
- That the draft gate cannot open outside local and loopback.
- That nothing implies real contact details.
- That `site.php` behaves like V2-01 after the helper switch (W-01 and W-06 output and headers).

## 6. Correction after the cross-review started (2026-12-15)

Codex's V2-02 account screens needed controls that the shell slice did not yet offer. Added to the shared library, with no change to token values:
- `ui_select()`: a native select with the library chevron.
- `ui_checkbox()`: a 20 px box, with a 44 px target around the 22 px line.
- `.ui-field-row`: two fields side by side from 768 px.
- `account_start(['wide' => true])`: the 640 px card of U-02 and U-03.

`shell_test.php` is now 136/136. The preview is `tools/design/shell_preview.php?view=account-form`.

## 7. Corrections after Codex's review (SHELL-01, SHELL-02)

- **SHELL-01 (high).** `bs2_headers()` now adds `connect-src 'self'` only on pages that allow forms. Public pages are unchanged.
  - The browser check `node tools/design/cdp_shell.mjs <dir> <preview URL> fetch` shows:
    - a same-origin `fetch()` submission answers 200;
    - a wrong form token still gets 403;
    - an outside host is blocked by `connect-src`;
    - a public page cannot `fetch()`.
  - Without the fix, the same check reports the submission as blocked.
  - Evidence: [shell-fetch-check.json](evidence/v2-03/shell-fetch-check.json).
- **SHELL-02 (low).** Navigation group ids come from their position (`array_values`), never from a caller's key. A test covers it.
- **Shared availability.** The route table moved to `templates/ui/base.php` (`BS2_ROUTES`, `bs2_route_enabled()`, `bs2_route_url()`). `email_code` now points to `portal/verify_otp.php` (U-05) and stays closed. The proposal for Codex is in the [interface](V2_SHARED_SHELL_INTERFACE.md) §8.
- **Compatibility.** I combined Codex's `bb48dff` with these files in a scratch tree:
  - all seven account screens answer 200 at 1440 and 390, with one h1, no overflow and no script error;
  - the six pages with forms send `connect-src 'self'`;
  - Codex's own `account-forms.js` submitted "Send a new code" through `fetch()` with no CSP violation, and the server accepted the form token (this path writes nothing).
- **Tests.** `shell_test.php` 142/142, `public_site_test.php` 345/345, guard inventory NONE 0.

## 8. Open dependencies (production only)

These are open; the code does not complete them:
- legal text (DR-13);
- real contact details (DR-14);
- own photos (DR-15);
- W-05 test results;
- answers for the remaining questions.

Account entries wait for V2-02 and V2-11 acceptance.
