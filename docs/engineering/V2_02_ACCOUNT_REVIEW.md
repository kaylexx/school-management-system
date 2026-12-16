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

## Corrections for Claude's R1–R9

| Finding | Correction |
| --- | --- |
| R1 | The account endpoints always validate server-issued CSRF. Removed the client-selected legacy login, enrollment, plaintext verification and staff form branches. |
| R2 | Parent and Student request only their approved fields. Student guardian phone is separate from Student contact data. The Parent relationship remains a pending claim. Both flows validate confirmation server-side. Terms acceptance applies to Parent only, and the gate remains closed. |
| R3 | Account routes, account links and submissions read Claude's `bs2_route_enabled()` registry shared with the website. Without that registry, gated routes fail closed. A browser that has a pending registration can use U-05 even while the public entry is disabled. |
| R4 | Migration 026 adds 15 total guesses and two resends per challenge, with at most five guesses per issued code and the existing 60-second cooldown. Resending does not reset the total. |
| R5 | The dataset suite checks the actual applied ledger against migration files and asserts the 63-table schema. It can locate the fixture account list in shared development storage. |
| R6 | Fixture tests derive the common lock from the linked Git repository. Scratch exports explicitly use the same absolute `BS2_DEV_FIXTURE_LOCK`. While agents run different revisions, use the integration checkout's existing lock file. |
| R7 | Account pages consume the shared card, wide form rows, select, checkbox, alerts and contact details. Server validation errors map to fields with `aria-invalid` and `aria-describedby`. The recovery request and redemption are separate steps. |
| R8 | The confirmation message is consumed on its first rendered GET. |
| R9 | An enabled invitation link immediately redirects to the clean route. Its short-lived session handoff prefills only the first rendered activation form. |

Independent shell recheck at `7a66193` passed. The seven corrected renderers also composed against that revision. No branch integration has been approved or performed. Leave the default route gates closed. Before enabling the direct W-02 U-05 action, add or agree a safe resume experience without the original session. Until then, broken confirmation links without a pending challenge direct users to school-office help. Staff family recovery stays in V2-11.

**Correction evidence.** Account challenge suite 28/28, dataset 41/41, auth 23/23, login hardening 12/12 and route guards 163/163. Migration 026 applied under the shared lock. The loopback HTTP probe rejected missing tokens with and without the old flow marker for six endpoints. An isolated controller fixture exercised the approved Parent and Student fields, field errors, neutral duplicate responses, distinct guardian storage and a pending relationship. No real personal data was involved.

**Before batch acceptance.** Independently review the corrected commit. Record integration authorization, then run the combined browser journeys and Figma comparisons from the approved local integration revision. Retarget legacy HTTP suites that still assume tokenless forms, prior destinations, the old enrollment markup or port 80. Retain regression coverage for school authority and record containment. Use local gated fixtures for enabled-route tests and check default-denied states with the release defaults. Do not enable registration links while legal prerequisites remain open.

## Final A1, A2, A3 and R7 follow-up

- **A1:** U-05 loads its configuration dependency explicitly. Run `php tests/cli/account_views_test.php` with the reviewed shell present. It invokes the full renderer in a fresh process for all seven screens, including the U-04 failure and U-07 second step. The U-05 check exercises the local simulated-email notice.
- **A2:** Public Parent signup accepts bounded ASCII letters, digits and hyphens. Case and leading zeros are preserved. Migration 027 stores the printed reference as unverified pending intake. Only an exact canonical numeric application ID follows the existing pending-link path. A printed ID supplies no access. The institution must confirm its actual ID grammar and authoritative reference-to-Student mapping before those pending references can be matched.
- **A3:** The owner approved omitting the optional Student phone under DR-12, recorded by Claude as D-047 at `a837d7c`. The approved guardian phone field remains.
- **R7:** Updated all seven screens to the review copy and retained the agreed shared controls and field-error behavior. U-04 offers a new code within an eligible pending flow. An unaffiliated visitor receives school-office guidance while direct public resume stays gated. U-07 retains staff-only eligibility until V2-11.

### Focused evidence for independent recheck

- Apply 027 only under the common synthetic fixture lock. `account_flow_test.php` 32/32, `dev_dataset_test.php` 41/41, auth 23/23 and route guards 163/163. The prior 40/41 result was from the scratch export, where the Git-ignore assertion cannot verify checkout rules.
- All nine full view-state renders passed in a scratch overlay with the reviewed Claude shell. A bounded Chromium test sampled the public account routes at 390 and 1440 px and ran a fictional Parent through signup, U-05, a linked wrong-code error, successful confirmation, confirmation replay denial, refused and successful login, safe account landing, and protected sign-out. The fixture reference `S-020418` was retained verbatim. The fixture account was cleaned up.
- The scratch browser exercise used local test-only route flags and a fixture verification code. Release route availability, secure OTP generation, and notification logging rules are preserved in the worktrees. The combined scratch run was outside Git integration.
- Independently review this correction revision, especially the new reference persistence boundary and the complete U-05 journey. After that recheck, use the already authorized local integration and run final Apache, all-role, Student enrollment and staff activation/recovery journeys against the integrated revision. The actual institutional ID format, legal content, contact details and live delivery remain external dependencies.
