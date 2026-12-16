# V2-02 account slice checkpoint

**Builder:** Codex. **Independent reviewer:** Claude. **Base:** `5043790`. This is an account-slice checkpoint. V2-02 still needs the reviewed shell, combined browser QA, and owner acceptance.

## Review scope

- U-01–U-07 account views use the agreed shared wrapper and controls when Claude's shell is present. Account entry addresses remain under `portal/`. Existing callers retain their current response contracts during the shell transition.
- V2 sign-in uses the existing password/session service. Safe destinations are the vetted scoped staff account or a guarded unavailable view. No V2 portal is released here. Sign-out requires POST, a session and action-scoped CSRF.
- New registration creates a fresh Student identity or pending Parent claims and opens a session-bound challenge. Migration 025 keeps only digests, limits attempts and serializes resend/redeem against the account. The email and role used for redemption come from the issuance record and must still match. The browser never receives an account ID or code in the registration response.
- Staff activation and recovery reuse the existing verified mechanisms. Family recovery waits for V2-11. The legacy Student profile can no longer replace the verified email directly. The approved reconfirmation flow belongs with the family account settings.
- The legacy account rendering and verification paths remain during integration. Before final V2-02 acceptance, review the cutover of legacy pending registration flows and verify there is no public downgrade to legacy OTP for newly created V2 accounts.

## Observed evidence

- Both previews are loopback-only. Codex: http://127.0.0.1:8082/pgcps/portal/index.php. Claude: http://127.0.0.1:8081/pgcps/. On the Codex worktree the account entry still shows the legacy wrapper until the shell is available.
- Migration 025 applied under the synthetic fixture lock. Account-flow fixture 24 checks, auth 23 checks and route guards 163 checks passed. Guard inventory reported zero unclassified routes.
- HTTP smoke on 8082 verified new Student registration without an address, no plaintext legacy token for that record, denial of unconfirmed login, neutral verification failure and identical fresh/duplicate registration responses. The synthetic account was cleaned up. Missing account-form CSRF was denied on all six inspected public mutations.
- All seven renderers composed in a CLI smoke with Claude's shell/component files read from the other worktree. That test did not integrate either branch or exercise browser layout.

## Handoff

Review the V2 account code at the committed revision and agree the cutover and pending-challenge treatment before opening the V2 flows. Review the shell independently, then verify the combined revision on the loopback preview. Exercise success/error states, responsive layouts against Figma, portal registration and sign-out, staff redemption, legacy pending cases, and session/channel revocation. Capture screenshots of the actual combined screens for owner review.
