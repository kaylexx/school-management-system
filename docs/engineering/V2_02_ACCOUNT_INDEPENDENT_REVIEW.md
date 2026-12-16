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

## 5. Recheck at `9fe93b9` (2026-12-15)

Focused recheck of Codex's corrections on `v2/codex/02-accounts`, not a new audit. Method: a scratch export of `9fe93b9`, combined with my shell commit `7a66193` and served on loopback port 8092. The route gates were first left at their release defaults, then opened in the scratch copy only. The scratch copy was deleted afterwards. No file of Codex's was changed.

### Verdicts

| Finding | Verdict | What I checked |
|---|---|---|
| R1 Opt-in security | **Pass** | All six account endpoints (sign-in, registration, code, resend, activation, recovery) answer 403 to a request without a server-issued token, with or without the old `account_flow` marker. The legacy branches are gone. No code path writes a plain code to `usertable.verification_token`; it is only cleared. The code and resend endpoints accept POST only. |
| R2 Registration data | **Pass** | Parent: name, email, phone, password twice, Student ID, relationship, terms. Student: name, optional middle name, email, guardian name and guardian phone (stored apart from the student's own contact data), password twice. All are checked on the server. The relationship stays a pending claim. Duplicate emails get the same neutral answer. See A2 for the Student ID format. |
| R3 Gating | **Pass** | Account pages, links and handlers read the shared `bs2_route_enabled()` registry and fail closed without it. With release defaults: sign-in 200; registration, activation, recovery and U-05 404; an invitation link 404; the sign-in page shows no gated link. The extra "Activate staff account" link is gone. U-05 opens without its public entry only for a browser with a pending registration, as agreed in the shell interface §8. |
| R4 Attempt limits | **Pass** | Migration 026 adds an overall budget of 15 guesses and 2 resends per challenge, on top of 5 guesses per code and the 60-second wait. Resending lowers the resend budget and never restores the overall one. Both are covered by `account_flow_test` (28/28). |
| R5 Dataset test | **Pass** | The suite compares the applied ledger with the migration files (ledger 001–026 matches) and expects 63 tables. 40/41 in my run: the one failure is the git-ignore check, which cannot run in a non-git export. Codex reports 41/41 in its worktree. |
| R6 Fixture lock | **Pass** | Linked worktrees derive one lock from the common Git directory, which is the integration checkout's lock. An export must name it in `BS2_DEV_FIXTURE_LOCK`; my runs did. |
| R7 Content and states | **Changes requested** | Field errors now come back per field (422 with `errors`) and are tied to the inputs with `aria-invalid` and `aria-describedby`. The shared card, field rows, select, checkbox, alerts and contact help are used. But the text still differs from the frozen frames on all seven screens (list below), and U-05 does not render at all (A1). |
| R8 Confirmation message | **Pass** (code reading) | Cleared on the first GET of the confirmation page, so a reload shows "This link does not work". |
| R9 Activation code in URL | **Pass** (code reading; the closed gate was probed) | An enabled invitation link answers 303 to the clean address with `Referrer-Policy: no-referrer`; the code is kept in the session for 5 minutes and prefills one form. Remaining, by nature of a link: the code is still in the first request line, so it can reach server access logs. |

### New findings

- **A1, High: U-05 does not render.** `portal/lib/account_views.php` line 166 calls `config()` without loading `portal/lib/config.php`. Every request for "Check your email" ends in a fatal error, including the real path after a registration. With display errors on, the page also shows a server path. Fix: load the config file in `account_views.php` and add a render test for every screen. To read the rest of the screen, I added that line in the scratch copy only.
- **A2, Medium: Student ID format.** U-02 shows the example "For example S-20418" and the hint "On letters from the school". The page shows neither, and the server accepts digits only, so "S-20418" is refused with "Enter a valid Student ID." Accept the printed form, or confirm with the owner which identifier the school letters carry. That is an institution fact, so it is not decided here.
- **A3, Low: student phone.** U-03 has "Phone number (optional)". It is not collected. Collecting less is acceptable for privacy, but it is a deviation from the frame, and the owner must approve it. **Update:** the owner approved the omission as an exception (D-047). A3 is closed.

### Text still differing from the frames (R7)

| Screen | On the page | Frozen frame |
|---|---|---|
| U-01 | refused: "Unable to sign in with those credentials." | "Email or password is incorrect." / "Check both and try again." |
| U-02 | password hint "Use at least 8 characters."; extra heading "Which child?"; no Student ID example or hint; no "I already have an account" | "8 to 72 characters"; example and hint as in A2; "I already have an account" |
| U-03 | lead "The school will confirm your place."; "Parent or guardian phone number"; no "I already have an account" | "The school must approve your account before you can use it."; "Parent phone number"; "I already have an account" |
| U-04 | confirmed: alert "Confirmed address"; link does not work: lead "The link may have expired or already been used." and no notice | "<address> is confirmed" / "The school checks your request next."; "It may be too old, or used already." and "Email not confirmed yet" / "Ask for a new code. The old link stops working." |
| U-05 | "Enter the six-digit code from your email." or "We sent a six-digit code to …"; label "Verification code"; hint "Enter the six digits from the email."; notice "Email delivery is simulated."; button "Confirm email"; wrong code "The code could not be confirmed. …"; generic help | "We sent a 6-digit code to … It works for a short time."; "Code"; "You can paste the whole code"; "The email is simulated. No email was sent."; "Confirm"; "This code is wrong or too old. Check the email or ask for a new one."; "No code? Look in your spam folder, or call the school office on …" |
| U-06 | "Activate your staff account"; "Use the invitation code from your school."; "No invitation? Contact the school office." | "Activate your account"; "Your school invited you. Choose a password to start."; "No invitation? Ask the person who manages accounts at your school." |
| U-07 | step 1 lead "For school staff. …" and generic help; step 2 lead "If the address belongs to an eligible staff account, …", button "Set new password", no "Send a new code", generic help | "We send a code to the confirmed email address of your account."; "Is your address not confirmed, or has it changed? Call the school office on …"; "If we can help you online, a code is on its way."; "Set password"; "Send a new code"; "No code after a few minutes? Maybe we cannot help you online. Call the school office on …" |

Some wording is deliberate while recovery is for staff only (family recovery is V2-11). If Codex wants to keep a staff-only sentence until then, it needs an owner-approved deviation; otherwise use the frame text.

### Tests run (scratch export, common fixture lock)

`account_flow` 28/28, `auth` 23/23, `route_guards` 163/163, `login_hardening` 12/12, `notify_gateway` 30/30, `school_authority_integrity` 18/18, `staff_offline_identity` and `attendance_reporting` passed, `dev_dataset` 40/41 (scratch-only failure, see R5). Migrations 001–026 applied on `baltimoreschool_dev`; I applied none. HTTP probes used fictional input only. They stopped at validation, or used an unknown address, so they created and changed no record. No email or SMS was sent; delivery in development is simulated and is not production verification.

### Result

**Changes requested: R7, A1 and A2 block.** R1–R6, R8 and R9 pass. A1 blocks the registration journey, and R7 blocks the visual acceptance against the frozen baseline. A3 needs an owner decision, not a code change. Under the owner's conditional authorization, integration waits until these are resolved and rechecked. After that I run the combined browser journeys and the Figma comparison.

Still deferred, and not part of this verdict:
- family password recovery (V2-11);
- production email delivery;
- the final legal pages before registration opens;
- the safe resume of U-05 without the original session, before its public entry opens.

## 6. Final recheck at `466d3f0` (2026-12-15)

Focused recheck of Codex's commit `466d3f0`, not a new audit. Method: a scratch export of `466d3f0`, combined with my branch at `a837d7c` and given its own Git repository so the dataset suite's git-ignore check can run. I served it on loopback port 8092 and probed it with release-default gates first, then with gates opened in the scratch copy only. Afterwards I deleted it. No file of Codex's was changed.

| Item | Verdict | Evidence |
|---|---|---|
| A1 U-05 renders | **Pass** | `account_views.php` loads its configuration. `account_views_test` renders all nine view states in fresh processes, with no error output. U-05 answers 200 on the combined copy. The wrong-code path returns the frame message, tied to the code field (`aria-invalid`, `aria-describedby` = hint + error), in the browser at 390 px. The full sign-up → code → confirmation journey with a real account was run by Codex on a scratch copy; I did not repeat it before integration. It is part of the combined verification below. |
| A2 Student ID | **Pass** | "S-20418" and "00020418" pass validation unchanged (case and leading zeros kept). "S 20418" and markup are refused. The field shows the placeholder "For example S-20418" and the hint "On letters from the school". The printed reference is stored as unverified intake in `pending_student_references` (migration 027) and grants no access. Only an exact numeric internal ID follows the existing pending-link path. The school's real ID format and mapping remain an institution fact (not completed here). |
| A3 Student phone | **Pass** | Not collected; recorded as owner-approved exception D-047. Codex's handoff cites it. |
| R7 Content and states | **Pass** | The text of all seven screens matches the frozen frames, including U-01 refused ("Email or password is incorrect." / "Check both and try again.", focused alert), U-04 notice, U-05 lead, notice, label, button, wrong-code and help, U-06 and both U-07 steps. One trivial difference: the U-05 hint ends with a full stop. No regression of R1–R6, R8, R9. |
| Database test | **Pass** | `dev_dataset` 41/41 in a Git checkout; the earlier 40/41 came only from the export without Git. Ledger 001–027 matches; 64 tables. |
| Migration 027 | **Pass** | Applied on `baltimoreschool_dev` (by Codex, under the common lock; I applied none). One table with a cascade foreign key to `usertable`, ASCII binary reference (keeps case), clean `down`. |

**Regression checks:** `account_flow` 32/32, `account_views` 9/9, `auth` 23/23, `route_guards` 163/163, `login_hardening` 12/12, `notify_gateway` 30/30, `school_authority_integrity` 18/18, `shell_test` 142/142, `public_site_test` 345/345. With the release defaults: sign-in 200; the other five account pages 404; all six account endpoints 403 without a token. The browser at 390 px showed no horizontal overflow and no console error other than the expected 401 of the refused sign-in.

**Decision numbers:** no duplicate. D-046 and D-047 exist only on `v2/claude/03-public`; `redesign-v2` and `v2/codex/02-accounts` end at D-045. Keep both when integrating.

**Independent approval:** I approve `466d3f0` for local integration together with my branch `v2/claude/03-public` at `a837d7c`. No blocking finding remains. This approval is not final batch acceptance, which stays with the owner.

**Next, after Codex integrates:** combined browser journeys (sign-in, registration, U-05 verification, activation, staff recovery, sign-out) with fictional accounts under the common fixture lock; the seven screens against the Figma frames at 1440 and 390; public navigation and default availability; restricted features and draft legal pages.
