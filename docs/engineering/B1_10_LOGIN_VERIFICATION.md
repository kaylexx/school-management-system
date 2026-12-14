# B1-10 login hardening verification

**2026-12-12 | Codex | T-E-11 | Approved at the isolated development checkpoint**

B1-10 closes sign-in baseline findings A01 and A03. The sign-in page uses the existing same-origin jQuery 3.6.0 asset. A failed request stays on the form, announces generic feedback and restores the Continue button. The request has a 15-second timeout. The existing layout and success destinations remain in place.

## Authentication behavior

| Account or condition | Result | Password and session |
| --- | --- | --- |
| Verified account, correct legacy MD5 credential | HTTP 200. Same `userID`, `action` and `response` success fields. | Eligible hashes upgrade in place. Session rotates and starts the existing 30-minute idle clock. |
| Verified account, correct modern credential | Same HTTP 200 and role destination. | Rehash if needed and representable. Rotate the session. |
| Unverified account with a correct MD5 credential | Legacy access retained for now. | No verification flag or hash change. Rotate the session. |
| Unverified account with a modern credential | HTTP 401 and the same credential message as an unknown account or wrong password. | No hash change or new authenticated identity. |
| Unknown account, wrong password, invalid role or concurrent password replacement | HTTP 401 and generic credentials message. | No hash change or new authenticated identity. |
| Service failure | Generic HTTP 503. The sign-in form offers retry. | No credential details in client output. |
| Non-POST request | HTTP 405 with `Allow: POST`. | No work on the account. |

The lookup is by email. Verification takes place outside the database transaction. A second read locks the current account row and checks that the email and verified hash still match. Any upgrade uses a conditional, byte-exact update. A changed credential prevents both upgrade and authentication. Existing session identity keys are populated only after the authenticated account and transaction are accepted. On the tested PHP runtime, a legacy password longer than bcrypt's byte limit or containing a null byte keeps its legacy hash until a password reset can preserve semantics without truncation.

## Verification and rollback

| Check | Result |
| --- | --- |
| `tests/cli/login_hardening_test.php` | **12/12** on disposable synthetic MariaDB rows. Covered unknown and wrong credentials, pending modern denial, unverified MD5 compatibility, migration, next sign-in, regenerated session, rollback check, long legacy input, and separately committed password replacements during both legacy and modern login. Fixture rows were removed. |
| Local Playwright browser | **19/19** on Edge Chromium 159, 1440 x 900. Third-party browser requests blocked. No login asset substitution. A delayed request exercised the pending state and an intercepted 503 exercised service-error recovery. |
| Authentication and guard regressions | **23/23** shared authentication and **163/163** route guards, including anonymous, wrong-role, expired and malformed cases. |
| Environment regressions | **41/41** applicable synthetic dataset assertions and **30/30** notification checks. No live delivery. |
| PHP syntax | All changed PHP files passed XAMPP PHP 8.2 lint. |

The browser verified identical inline feedback for unknown and wrong credentials, an anonymous guard after failed login, successful Administrator client redirect, rotation with a previous anonymous session, denial using the previous ID, cookie attributes on localhost, guarded dashboard access and refresh, and Administrator sign-out. Browser-context requests verified the five role destinations, the verified bcrypt fixture, retained legacy unverified access and a Principal wrong-role JSON denial. Other portal landings were not opened. Successful synthetic sign-ins can upgrade verified seed account hashes. The browser expiry case remains open. The CGI expiry result is separate.

A rollback to the previous MD5-only endpoint cannot authenticate upgraded rows. The fixture checked this without writing any old hash back. In the synthetic database, a separately authorized reseed or fixture password reset can restore compatibility if a rollback is necessary. Retaining the dual-format reader is the compatible rollback option for a future rollout. No original database operation is in scope.

## Verification compatibility and future activation

Migration 002 sets `email_verified NOT NULL DEFAULT 0`. Administrator provisioning and Principal Parent and Teacher creation omit the field. Public enrollment and registration also write pending verification states. The previous login ignored the field, and code/schema inspection cannot reliably distinguish existing legitimate accounts from abandoned registrations. B1-10 therefore does not impose a blanket zero-state denial or promote anyone to verified. It requires verification for newly enabled modern hashes and preserves previously supported MD5 sign-ins and hashes for unverified accounts. This leaves a legacy verification gap and can leave existing provisioned modern accounts pending. The browser's verified bcrypt fixture does not establish activation coverage for those accounts.

Proposed follow-on sequence requires separate approval.

1. Inventory account provenance and verification state using approved metadata and synthetic test cases. Agree on which accounts need a fresh invitation and what constitutes independently verified evidence. Do not infer verification from role, creator or hash.
2. Create provisioned accounts in a pending state and issue a time-limited, single-use invitation. Store only a protected token representation, and keep token values out of logs.
3. Bind redemption to the intended account and email. Atomically consume the invitation, verify email and set the user's own password. Test expiry, revocation, replay rejection and reissue with simulated delivery.
4. Plan the migration of legitimate legacy accounts, including recovery and staged cutover. Remove the MD5 compatibility exception only after the approved migration path is available.

## Remaining safeguards and next checkpoint

No application-level rate limiter, progressive backoff or automated abuse challenge was found on the login route. The review did not establish an infrastructure-level control. The generic response handles message disclosure. It does not establish timing equivalence or request throttling. Add bounded account- and network-level attempt controls, sanitized monitoring and recovery behavior under T-E-15. Avoid a fixed account lockout that an unauthenticated caller could trigger indefinitely.

The task board separately tracks Principal landing and logout, sidebar resilience, local frontend assets, chart compatibility, browser idle expiry, staff-provisioned activation and C-04. Known portal asset failures remain. Route authorization does not establish school, district or record isolation. Review this checkpoint and confirm the provisioning follow-up before any rollout. B1-11 was authorized separately. See the [legacy compatibility removal criteria](ACCOUNT_ACTIVATION_PROPOSAL.md#existing-account-migration).
