# V2-01 review package: Public frontend foundation and landing

**State: implementation-complete, awaiting independent review.** Built by Claude on 2026-12-15 on `redesign-v2`. Codex reviews independently, then the owner decides. Claude has not reviewed or accepted its own work. This package is in the commit that contains the implementation (see [TASKS.md](TASKS.md#current-checkpoint) for the hash).

## Corrections after the independent review (2026-12-15, for Codex to verify)

These corrections answer the three findings of the [independent review](V2_01_INDEPENDENT_REVIEW.md), which the owner accepted. Where the original record below differs, this section supersedes it.

| Finding | Correction | Evidence |
|---|---|---|
| 1 · Former home address | `.htaccess`: GET and HEAD for `/pgcps/index.html` answer **301** to `/pgcps/`, keeping the query. Other methods, `INDEX.HTML`, `a/index.html`, `public/index.html` and `portal/index.html` still answer 404. The portal and private paths are unchanged. | `public_site_test.php` **169/169** (10 new checks). The enrollment page's own `../index.html` link is followed through Apache to W-01. With the rule removed, the new checks fail. |
| 2 · Hero contrast | From 768 to 1279 the darker overlay is held further across the text column. The darker-overlay allowance is approved; the 1280 and 1440 overlays and the phone overlay are unchanged. | Brightest background pixel behind each white text box at **nine widths** (320, 390, 768, 900, 1024, 1100, 1180, 1280, 1440): every box **≥ 4.5:1**, lowest 4.68:1 (name at 320). The 768 title rose from 3.47:1 to 7.69:1. See `evidence/v2-01/hero-text-contrast.txt`. |
| 3 · Targets | The logo link is 44 px high; the 40 px tile is unchanged and centred. Footer links are at least 44 × 44 px at every width. On desktop the gap between them is removed and the list is raised 11 px, so the first line stays level with the Contact column. Each desktop footer line moves 8 px further apart (36 → 44 px). That is the smallest change that allows 44 px without overlapping targets. | The target check at 1440, 1024, 768, 390 and 320 on W-01 and W-06 finds no target below 44 px. |

**Recheck results:**
- captures at all widths: correct statuses, no overflow, no broken image, no outside request;
- the overflow sweep at 25 widths is clean;
- skip link, menu focus and Escape unchanged;
- guard inventory NONE 0;
- the Apache status spot check of the portal, private paths and `.git` is unchanged.

The 12 database suites were not rerun. No PHP, database or portal code changed, and Codex was working in parallel, so mutating runs should not overlap.

Changed files: `.htaccess`, `public/assets/bs2/css/public-site.css`, `tests/cli/public_site_test.php`, `tools/design/cdp_public.mjs` (more widths), the evidence files and this document.

---

Scope: W-01 Homepage, W-06 Page not found and the shared public foundation, following the [V2-01 assignment](V2_01_PUBLIC_FOUNDATION_ASSIGNMENT.md). Nothing from V2-02 or later was started.

## 1. Starting checkpoint

| Check | Result |
|---|---|
| Codex checkpoint commit | `224456dc3aeaaa15f869da4e6936cc5e66d04e55` (from `git log -1 --format=%H -- docs/engineering/TASKS.md`) |
| HEAD at start | `7eaac94`, an owner-directed commit after the checkpoint with documents and screenshots only (`git diff --name-only 224456d 7eaac94` lists no file outside `docs/`) |
| Working tree at start | Clean, apart from the untracked third-party reference `docs/design/references/Alteora Academy.png`. The owner said it stays out of Git. |
| Migrations at start | 001–024 applied in `baltimoreschool_dev`, matching the checkpoint |

## 2. What was built

- **One shared foundation for public pages.** `templates/public/site.php` holds:
  - the destination list and the gating helper;
  - the security headers;
  - the page start and end, the skip link, the header with the menu dialog, and the footer.

  The template answers 404 when requested directly, and Apache denies `templates/`.
- **W-01** at the site root (`index.php`):
  - photo header;
  - three audience cards;
  - About;
  - What you can do;
  - Who it is for;
  - School community;
  - Common questions;
  - sign-in band;
  - footer.

  The Accounts section exists in the template but is left out while registration is gated (see §5).
- **W-06** (`not-found.php`): sends HTTP 404 and `Cache-Control: no-store`. Apache serves it for any public address that does not exist. `portal/` keeps its own behaviour.
- **Assets** in `public/assets/bs2/`:
  - one stylesheet;
  - byte copies of the approved token files;
  - two local OFL fonts (Inter 4.1, Bricolage Grotesque 5.2.5) with their licences;
  - 20 unedited Figma SVG icons;
  - 9 JPEG photos exported from the approved frames;
  - 56 lines of JavaScript for the menu dialog.

  The pages make no outside requests.
- **No framework, no package, no build step, no database, no session.** Plain PHP templates in the style of the existing application.

### Architecture notes for review

| Topic | Choice | Why |
|---|---|---|
| Destination gating | `BS2_PUBLIC_DESTINATIONS` lists every public destination with `enabled`. `ps_url()` returns null for a disabled one, and the caller **leaves the element out**. | The assignment and PR-03/PR-04 say that unavailable pages get no link. The flags can be switched on when V2-02 and V2-03 deliver the pages. |
| Not-found routing | New `.htaccess` rule after the existing denies: an address that is not a file or folder, outside `portal/`, is rewritten to `not-found.php` with `[END]`. | Real files and every existing deny rule are unchanged. `portal/` keeps Apache's own 404. |
| Security headers | `default-src 'none'`, with self-hosted images, fonts, styles and scripts; `base-uri 'none'`, `form-action 'none'`, `frame-ancestors 'none'`, nosniff, `Referrer-Policy: same-origin`, `X-Frame-Options: DENY`. Set only on the two public pages. | Nothing in the pages needs more. Browser checks confirmed that the CSP blocks an inline style. |
| Methods | W-01 allows GET and HEAD and answers 405 to other methods. | The pages hold no forms. |
| Menu | Native `<dialog>` with `showModal()`. | Focus containment, Escape and the inert background come from the browser. |
| `index.html` | Deleted. W-01 (`index.php`) replaces it, as the handoff says. `/index.html` now shows W-06 with 404. | The old page is in the Git history. |

## 3. Files

**Created**
- `index.php`, `not-found.php`, `templates/public/site.php`
- `public/assets/bs2/css/public-site.css`, `public/assets/bs2/css/bs2-tokens.css`, `public/assets/bs2/css/bs2-public-tokens.css`
- `public/assets/bs2/js/public-site.js`
- `public/assets/bs2/fonts/`: `Inter-4.1.woff2`, `Inter-4.1-OFL.txt`, `Bricolage-5.2.5-full.woff2`, `Bricolage-upstream-OFL.txt`
- `public/assets/bs2/icons/` (20 SVG) and `public/assets/bs2/img/` (9 JPEG)
- `tests/cli/public_site_test.php`
- `tools/design/cdp_public.mjs`: browser driver for screenshots and checks, using Node's built-in WebSocket and the installed Playwright Chromium. Nothing was installed.
- `tools/design/scrim_contrast.ps1`: contrast of text on photos.
- `docs/engineering/V2_01_REVIEW_PACKAGE.md` (this file)
- `docs/engineering/evidence/v2-01/` (screenshots, JSON results, README)

**Modified**
- `.htaccess`: added `templates` to the non-public folder rule, and the W-06 fallback rule.
- `docs/engineering/TASKS.md`, `PROGRESS.md`, `ENGINEERING_STATUS.md`.

**Deleted**
- `index.html`

**Not changed:**
- `portal/`, `database/`, `config/`, the authentication services, the migrations and the notification gateway;
- the legacy files `css/landing.css`, `js/landing.js` and `public/*.html`.

## 4. Local addresses

| Address | Expected |
|---|---|
| http://localhost/pgcps/ | W-01, 200 |
| http://localhost/pgcps/no-such-page | W-06, 404 |
| http://localhost/pgcps/index.html | W-06, 404 (file removed) |
| http://localhost/pgcps/portal/index.php | Existing sign-in, 200 (the only enabled destination) |

## 5. Deviations and exceptions for the owner

Each item below differs from the approved frames or needs a fact from the institution. None is approved yet.

| ID | What | Reason | How it ends |
|---|---|---|---|
| V2-01-X1 | Hidden while registration is gated:<br>• the Accounts section;<br>• the **Get an account** buttons in the header photo, menu and sign-in band;<br>• the **Accounts** menu item;<br>• the footer links Parent account, Student account, Activate staff account and Reset staff password. | Registration and recovery are not part of V2-01. The assignment, PR-03 and PR-04 forbid links to unavailable pages. | Enable the destinations in V2-02 (registration, activation) and V2-11 (recovery). |
| V2-01-X2 | **Help** menu item, **Open Help** (questions and W-06) and the footer Help link are left out. | W-02 Help is built in V2-03. | Enable `help` in V2-03. |
| V2-01-X3 | Footer legal links (Privacy notice, Terms of use, Accessibility) are left out. | The pages do not exist yet (PR-04). | V2-03, with texts approved by the institution. |
| V2-01-X4 | Only one question is shown: "Who can have an account?". Four are left out. | Questions 2–4 have the placeholder "Answer" in every Figma frame. Question 5 is about the account code. No answer was invented. | The owner supplies approved answers, or V2-03 adds them. |
| V2-01-X5 | The sign-in band says only "Sign in to open your pages." | Its second sentence sends people to accounts (X1). | Returns with X1. |
| V2-01-X6 | A visually hidden h2 "Who uses Baltimore Schools" above the three audience cards. | Otherwise the h3 cards would follow the h1 directly. No visible change. | Owner confirms. |
| V2-01-X7 | Below about 340 px the name "Baltimore Schools" wraps to two lines. | In the 320 frame the name overlaps the Menu button. The button keeps its size and stays fully visible. | Owner confirms, or a Version 3.0 item. |
| V2-01-X8 | From 1024 to 1279 px the photo header keeps the stronger 768 scrim. | There is no frame at 1024. With the lighter 1280 scrim, the lead text measured 2.62:1 at its worst pixel. With the 768 scrim it measures 9.16:1. | Owner confirms. |
| V2-01-X9 | Photos are JPEG (quality 80), with no WebP, AVIF or `srcset`. | PHP GD is not enabled here, so no other formats could be made without installing a tool. The 9 files total about 1.4 MB. While X1 applies, the homepage loads 8 of them; all below the header photo load lazily. `family.jpg` belongs to the gated Accounts section. | Owner approves an image tool (T-E-23), or accepts this. |
| V2-01-X10 | The photos are the temporary images from the approved frames. The contact details are the approved examples (555-0100, `office@example.test`, "Hours: to be confirmed"). | They are facts the institution must supply. | Institution. **Not done.** |

**Pre-existing item, not changed:** the old template pages `public/about.html`, `contact.html`, `courses.html`, `team.html`, `testimonial.html` and `404.html` still answer 200. They load outside fonts and scripts. Nothing in V2-01 links to them. Removing or denying them changes routing outside this assignment, so it waits for the owner or V2-03.

## 6. Visual comparison

References:
- Figma frames for W-01 at 1280 and 320, and the menu, fetched on 2026-12-15;
- approved previews `docs/design-system/previews/phase-8/W-01-1440.jpg`, `W-01-768.jpg`, `W-01-390.jpg` and `W-06.png` (1440 and 390).

There is no frame at 1024; it follows the 1280 rules.

| Width | Result after corrections |
|---|---|
| 1440, 1280 | Same sections, order, proportions, spacing, type and photos. The only differences are X1–X5. |
| 1024 | Follows 1280. The scrim is from X8. |
| 768 | Matches the preview, apart from X1–X5. |
| 390, 320 | Match, apart from X1–X5 and X7. |
| Menu, 390 | Matches the frame. Accounts, Help and Get an account are left out (X1, X2). |
| W-06, 1440 and 390 | Match, apart from Open Help and the gated footer links (X1–X3). |

**Corrected during comparison:**
- on phones the dark green continues behind the audience cards;
- on phones the role cards show the title only, with 24 px below the heading;
- on phones the School community title uses the 22/28 section heading;
- the Menu button was clipped at 320 (X7);
- the scrim at 1024 to 1279 (X8);
- full-width buttons on W-06 on phones.

**Remaining small differences:** in three or four places a line breaks one word earlier in Figma than in Chromium, always in the same direction. This comes from font rendering, not from layout, and was not changed.

The pixel regression tool was not used for the public pages: the frames have gated content and different heights, so a pixel diff would only measure X1–X5. The comparison was made by eye on crops of the same regions.

## 7. Tests (2026-12-15, run by Claude)

| Suite or check | Result |
|---|---|
| `php -l` on the three PHP files and the new test | No syntax errors |
| `tests/cli/public_site_test.php` (new) | **159 passed, 0 failed, 0 skipped.** Covers:<br>• status codes, headers, no cookie, landmarks, title and h1;<br>• gating of every disabled destination and every left-out question;<br>• no outside references; every asset exists; every in-page link has a target;<br>• HEAD, POST 405, and the W-06 404 with its title and h1;<br>• the template refuses direct requests;<br>• the token files are identical to the approved ones;<br>• no database, session or form input in the public files;<br>• no script in the icons;<br>• through Apache: 15 addresses with their statuses and the W-06 body. |
| Existing suites, one after another (`baltimoreschool_dev`) | All exit 0:<br>• auth 23/23<br>• route_guards 163/163<br>• login_hardening 12/12<br>• registration_rules 32/32<br>• notify_gateway 30/30<br>• attendance_reporting 5/5<br>• school_authority_integrity 18/18<br>• legacy_relationship_containment 18/18<br>• scoped_relationship_http 76/76<br>• staff_offline_identity 4/4<br>• verified_workflows_http 28/28<br>• dev_dataset 41/41 |
| `tools/check_guards.php --only=NONE` | LEGACY 0, PUBLIC 13, BLOCKED 44, NONE 0. The tool covers `portal/`, which did not change. |
| Migration status | 001–024 applied. The tool compares the stored checksum with each file, and none shows "FILE CHANGED SINCE". Nothing was applied. `database/` is unchanged. |
| Captures: W-01 at 1440, 1280, 1024, 768, 390 and 320; W-06 at 1440 and 390 | Status 200 or 404 as expected. No horizontal overflow and no box outside the page. Name and menu do not overlap. No broken image, no failed request, no outside request. Both fonts loaded. No console error on W-01. On W-06 the browser logs only the expected 404 of the page itself. |
| Overflow sweep | 25 widths from 320 to 1920, on both pages, including 640 and 720 (1280 and 1440 at 200% zoom): no overflow. |
| Keyboard | • The first Tab reaches the skip link, which moves focus to `main`.<br>• Menu: Enter opens it; focus is on Close; `aria-expanded` is true.<br>• Tab and Shift+Tab stay in the dialog. Between the last and first item focus visits the browser's own controls, which is native modal behaviour.<br>• Escape and Close return focus to Menu. A menu link closes the menu and goes to its section. Widening to 1100 px closes it.<br>• Every focus stop at 1440 has a visible ring: white 3 px on dark, the library ring on light. |
| Structure | One h1, one main; ordered headings; `lang="en"`; every image has alt; no duplicate ids. |
| Contrast, solid backgrounds | Every text passes. The one reported "fail" is the header name over the photo, which this method cannot measure; it is covered by the next row. |
| Contrast, text on photos | Text hidden, brightest background pixel behind each text box at six widths. Worst values:<br>• title 3.47:1 at 768 (large text, needs 3);<br>• name 4.68:1 at 320;<br>• lead 5.17:1 at 1280;<br>• header links 5.13:1 at 1280.<br>Results: `hero-text-contrast.txt`. |
| Targets | Below 44 px, as drawn: the logo link (40 high) and the footer links at desktop (32 high). Both are above the 24 px AA minimum (2.5.8). |
| Reduced motion, forced colours | No transitions remain with reduced motion. In forced colours, focus and the card borders are visible (screenshots). |

**Not tested:**
- screen readers;
- real browser zoom (it was simulated with widths);
- real phones, Safari and Firefox;
- slow networks.

**These results are not a claim of accessibility conformance.** A manual review is still needed.

The Playwright MCP stopped responding twice for 30 minutes. That is why the browser checks ran through `tools/design/cdp_public.mjs`, which uses the same locally installed Chromium. It blocks every host other than localhost.

## 8. For Codex to review

1. The `.htaccess` fallback: order, `[END]`, the `portal/` exclusion, and no path that turns a deny into a 404.
2. Gating: `BS2_PUBLIC_DESTINATIONS`, `ps_url()`, and every caller in the header, menu, footer, questions and W-06.
3. Template guard and headers: CSP, 405, HEAD.
4. No session, database or form input in the public pages; no outside requests.
5. The accessibility rows of §7 and the listed gaps.
6. Deviations X1–X10 against the frames: whether each is necessary.
7. Repeat:
   - `C:\xampp\php\php.exe tests/cli/public_site_test.php`
   - `node tools/design/cdp_public.mjs capture <dir>` and `node tools/design/cdp_public.mjs checks <dir>`
   - `node tools/design/cdp_public.mjs scrim <dir>`, then `powershell -File tools/design/scrim_contrast.ps1 -dir <dir>`

Nothing was pushed or deployed.
