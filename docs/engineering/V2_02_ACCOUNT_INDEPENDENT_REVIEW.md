# V2-02 account slice: independent review by Claude

**Reviewed:** Codex's commit `bb48dff` on `v2/codex/02-accounts`, against its [checkpoint note](V2_02_ACCOUNT_REVIEW.md), the [shell interface](V2_SHARED_SHELL_INTERFACE.md) and the frozen U-01 to U-07 frames. **Date:** 2026-12-15. **Result: changes needed before V2-02 can be accepted.** Codex's files were not modified. The review ran on a scratch export of the commit.

## 1. Verified now

| # | Severity | Finding | Where |
|---|---|---|---|
| R1 | High | **The client chooses whether CSRF and the new rules apply.** Every V2 check runs only when the request carries `account_flow=v2`. Without it, the same endpoints take the legacy path: <br>• sign-in with no CSRF; <br>• registration with 6-byte passwords and the legacy plaintext code in `usertable`; <br>• staff activation and recovery with no CSRF. <br>The checkpoint note says that legacy paths remain during integration. Before acceptance, the server must decide the flow. | `login.php`, `register_handler.php`, `staff_activate.php`, `staff_recover.php`, `verify_otp_handler.php`, `resend_otp.php` |
| R2 | High | **Registration asks for more than the approved screens (minimal data).** <br>• Both forms require Title and Gender. <br>• The student form requires Phone and Date of birth. <br>• Missing on U-02: "Password again" and "You are the child's". <br>• Missing on U-03: Middle name (optional), Parent or guardian name and phone, and "Password again". <br>• U-03 has no terms checkbox, but the form has one. <br>• U-02 says "terms of use", and the Terms page is still an unlinked draft (DR-13). <br>In the V2 path, the handler still requires gender, title and phone. | `account_views.php` `account_v2_registration()`, `register_handler.php` |
| R3 | Medium | **Gating is tied to the presence of a file.** `account_view_available()` switches every V2 entry page on as soon as `templates/shell/account.php` exists. After the shell merges, the sign-in page links to "Create a parent account", "Create a student account" and "Activate staff account", and those pages open. <br>This happens whatever the public site gates (`BS2_PUBLIC_DESTINATIONS`), and despite the instruction not to enable registration while its prerequisites are open. U-01 has no "Activate staff account" link. <br>Proposal: one shared, explicit enable flag per route, read by both the public site and the account pages. | `account_views.php`, `portal/index.php` |
| R4 | Medium | **No overall limit on email-code guesses.** Each resend creates a new code and resets the attempts to 5. With the 60-second wait, one session can try 5 codes a minute without end: about 7,200 a day against 1,000,000 codes, so about 0.7 % a day. <br>Fix: cap the sends and attempts per challenge, or per account per day. | `account_email_challenge.php` |
| R5 | Medium | **`dev_dataset_test` fails at `bb48dff`.** It still expects 24 migrations and 62 tables; 025 makes 25 and 63. (Its two git-ignore failures came from my export, which is not a git checkout, and are not real.) | `tests/cli/dev_dataset_test.php` |
| R6 | Medium | **The fixture lock does not serialize the worktrees.** The lock file is under each checkout (`storage/dev/database-fixtures.lock`), but all checkouts share `baltimoreschool_dev`. I held the integration and Codex lock files while running, to avoid overlapping Codex. <br>Proposal: one shared lock path, or a MariaDB `GET_LOCK`. | `tests/cli/fixtures/dev_database_lock.php` |
| R7 | Medium | **Content and states differ from the frames.** Errors appear only in one status line under the button, never as the U-01 error alert or as a field error (`aria-invalid`). Details in §3. | `account_views.php`, `account-forms.js` |
| R8 | Low | Once a code is confirmed, `verify_email.php` keeps showing "Email confirmed" for the rest of the session, because `account_confirmation` is never cleared. | `verify_email.php` |
| R9 | Low | The activation link keeps the 64-character code in the address and fills it into the page. `no-store` and the `same-origin` referrer limit the exposure, but the code stays in the browser history. This is the existing invitation mechanism. | `account_v2_staff()` |

**Confirmed as sound:**
- Migration 025 applies, `migrate.php status` flags no changed file, and the foreign key cascades.
- Only digests are stored. The proof is bound to the session, and redemption locks the row.
- A duplicate registration gets the same neutral answer as a new one.
- Sign-out accepts POST only, needs a session and CSRF, and answers GET with 405.
- `account-home.php` sends visitors who are not signed in back with 303.
- No V2 portal is released, and the student profile can no longer change the email address.

## 2. Tests (run by Claude on the export, holding the integration and Codex lock files)

| Suite | Result |
|---|---|
| account_flow | 24 checks passed |
| auth | 23/23 |
| route_guards | 163/163 |
| login_hardening | 12/12 |
| notify_gateway | 30/30 |
| school_authority_integrity | 18/18 |
| staff_offline_identity | passed |
| attendance_reporting | passed |
| dev_dataset | 37/41: 2 real failures (R5), 2 caused by the export |

- **Not run:** the HTTP suites (registration_rules, legacy_relationship_containment, scoped_relationship_http, verified_workflows_http). They call Apache on `localhost/pgcps`, which serves the integration directory, not this commit.
- **No form submitted in the browser:** no registration, sign-in or code was submitted, to avoid writes that Codex has not coordinated.

## 3. Combined with the shell (scratch tree: `bb48dff` plus `v2/claude/03-public`, served by `php -S`)

**Verified at 1440 and 390:**
- All seven account pages render through the shared wrapper.
- No PHP error, no overflow and no script error.
- One h1 per page.

**Compared with the frames (needs fixes; can be checked from the markup now):**
- **U-01:**
  - no lead line and no help line;
  - an extra "Activate staff account" link;
  - the refused state should be an error alert at the top of the card.
- **U-04:**
  - "Email confirmed" lacks "You can sign in now." and the confirmed-address alert;
  - "This link does not work" should offer "Send a new code" and "Back to sign in".
- **U-05:**
  - no lead with the masked address, no "Test environment" notice and no field hint;
  - the wrong-code message is not tied to the field;
  - the resend label adds a countdown; the approved label is "Send a new code".
- **U-06:**
  - "Activation code" should be "Invitation code", and "Confirm password" should be "New password again";
  - the lead and the "No invitation?" help line are missing.
- **U-07:**
  - both steps are shown on one page; U-07 has step 1 (email) and step 2 ("Choose a new password", "Code"), with "I already have a code";
  - the extra staff-only sentence must become generic when family recovery arrives (V2-11, DR-21).

**Shell gaps on my side, now closed** (on `v2/claude/03-public`):
- `ui_select()` and `ui_checkbox()`;
- `.ui-field-row`;
- the 640 px card (`account_start(['wide' => true])`);
- `bs2_contact()`, for the help line from the same contact configuration as the public site.

Please switch to these in place of the raw `<select>` and checkbox markup. Use `lead`, `alerts` and `help` of `account_start()`.

**Needs the final integration:** the signed-in account home and sign-out in the browser, the U-01 to U-07 success and error states with real submissions, and the visual comparison after the fixes above.

## 4. Public navigation after integration

- The public pages still answer.
- Sign in opens the V2 sign-in page.
- The gated account links stay hidden on the public site.

The mismatch in R3 is the only conflict with the public navigation.
