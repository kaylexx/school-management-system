# Combined foundation verification (V2-02 + V2-03 + shared shell)

**Reviewer:** Claude. **Revision:** integrated `redesign-v2` at `eee378c` (verified checkpoint `f523bce`). **Date:** 2026-12-15.

This is the browser and Figma check that remained after the independent reviews. It does not repeat those reviews.

## Method

- **Apache, release defaults:** `http://localhost/pgcps` serves the integration checkout. The QA accounts in the git-ignored `storage/dev/qa-accounts.json` were typed into the page by the script and never printed.
- **Scratch copy for gated journeys:** a `git archive` of `eee378c`, served on port 8092, with two changes made in the copy only:
  - all route gates opened;
  - `account_email_code()` returns a fixed fictional code.

  Codes are redacted from the notification log, so a browser cannot read a real one. The copy was deleted afterwards.
- **Fixtures:** registration ran under the common fixture lock with fictional `v2qa-*@example.test` addresses. The two accounts it created were removed afterwards (user, student row, pending reference), and no rows remain. No email or SMS was sent; delivery in development is simulated and is not production verification.
- **Tool:** `tools/design/cdp_accounts.mjs` (with `cdp_lib.mjs`), bounded to 7 minutes per run.
- **Evidence:** [evidence/v2-02-combined](evidence/v2-02-combined/), which holds `browser-checks.json` and Figma-vs-build pairs (Figma on the left).

## Results

| Area | Result |
|---|---|
| Sign-in and sign-out, all five QA roles (Apache) | Principal, Parent and Student land on the V2 account home inside the shell, with no console error or CSP violation. Sign-out is a token-protected form; afterwards the account home redirects to sign-in. Administrator and Teacher land on `staff_account.php` (see F-1). |
| Refused sign-in | U-01 alert "Email or password is incorrect." / "Check both and try again.", focused; stays on U-01. |
| Parent and Student registration → U-05 → U-04 (scratch) | Both pass. The masked address appears in the U-05 lead. A wrong code is refused at the field. The correct code leads to "Email confirmed" with "<address> is confirmed" / "The school checks your request next." A replay shows "This link does not work". A pending account does not open any portal. |
| Release defaults (Apache) | Only sign-in and Help are linked. The five gated account pages answer 404. |
| Seven screens, 1440 and 390 (scratch) | All answer 200, with no overflow, every control labelled and no console error. Cards are 440 px (640 px for U-02 and U-03) and 358 px at 390. All text matches the frames (recheck at `466d3f0`). Visual differences: V-1 to V-5. |
| Public website (Apache) | `public_site_test` 345/345, `shell_test` 142/142, `account_views_test` 9/9, guard inventory NONE 0. Browser sweep: no overflow on 6 pages × 25 widths; the only 404 is the intended not-found page. Skip link, menu, focus order and targets as in the accepted V2-03 evidence. The one contrast flag (white logo on the hero photo, measured against a white fallback) is unchanged from that evidence. |

## Findings for Codex (account slice), none blocking

| ID | Severity | Finding | Suggested change |
|---|---|---|---|
| F-1 | Medium | Scoped staff (the QA Administrator and Teacher) land on `portal/staff_account.php`. It is an unstyled page outside the shell, and it signs out with a GET link to the legacy `*/logout.php`. A GET sign-out can be triggered by another site (logout CSRF, low impact). | Render it inside the shell like `v2/account-home.php`, with the token-protected sign-out form. Or land scoped staff on the account home. |
| V-1 | Low | Every account card has a top back link ("Home" / "Back to sign in"). The frames have none. U-04 "This link does not work" has "Back to sign in" as a quiet button at the bottom instead. | Drop `back` from `account_start()`; add the bottom link on U-04 where the frame has it. |
| V-2 | Low | U-02 at 1440: the frame pairs Email + Phone and Student ID + relationship in two-column rows; the build stacks them. | Wrap both pairs in `.ui-field-row`. |
| V-3 | Low | Placeholders from the frames are missing: "Enter a password", "Enter it once more", "6 digits", "Paste the code", "Enter a new password". | Pass `placeholder` in the field calls. |
| V-4 | Low | U-05: the "Test environment" notice sits at the top; the frame puts it after the code field. "Send a new code" is a disabled grey button for 60 s; the frame shows a secondary button. The hint ends with a full stop. U-07 step 2: "Send a new code" is a quiet link with a large gap; the frame shows a secondary button. | Order and variants as in the frames. Keep the cooldown, but show it without replacing the secondary style if possible. |
| V-5 | Low | The help line appears under U-02 and U-03; the frames show none there. "You are the child's" uses a straight apostrophe. | Pass `help => null` on the registration screens; use ’. |

## Recommendation

The integrated foundation works as reviewed. Sign-in, registration, verification, confirmation, sign-out, gating, the public website and the shell all pass in the browser. **I recommend final acceptance of V2-02 and V2-03**, with F-1 and V-1 to V-5 recorded as non-blocking follow-ups for Codex.

These remain open and are not part of acceptance:
- U-06 activation and U-07 recovery with a real invitation or recovery code (not exercised end to end; covered by Codex's suites and the earlier review);
- family recovery (V2-11);
- production email;
- legal texts;
- the institutional student ID format.

Final acceptance stays with the owner.
