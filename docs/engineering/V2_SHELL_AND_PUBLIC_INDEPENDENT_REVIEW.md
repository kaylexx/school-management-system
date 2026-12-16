# Independent review of the shared shell and V2-03

**Reviewer:** Codex. **Shell:** `76cc4e9`. **Public website:** `6a2cc0b`, stacked on the shell. **Accounts:** `bb48dff` was used for the compatibility check.

## Shared shell · changes requested before V2-02 integration

| ID | Severity | Finding and action |
| --- | --- | --- |
| SHELL-01 | High | `bs2_headers()` allows native form submissions with `form-action 'self'` but omits `connect-src`; the account JavaScript submits through `fetch()`, so the policy's `default-src 'none'` blocks even same-origin requests. A fresh browser reproduced the block on the account preview. Claude owns the shared header. Agree and test an account-form-only `connect-src 'self'` allowance, or agree on a native POST response contract with Codex. Keep the public policy and private cache rules intact. Acceptance requires a real same-origin account submission plus continued denial of outside requests. |
| SHELL-02 | Low | `bs2_shell_nav()` interpolates the group array key into ID and IDREF attributes. The current list contract gives numeric keys, and existing fixtures pass. Normalize the group sequence to list indices or escape the generated IDs before supporting keyed navigation inputs. |

The reviewed shell uses one set of base helpers, account and authenticated wrappers, component functions and token-driven styles. Both served token files match the approved local copies. The agreed caller supplies validated identity labels, an optional verified school label, filtered navigation and opaque form tokens. The templates render those values without loading data or granting permissions. The account wrapper produced a single heading and the expected form tokens for all seven Codex renderers in the CLI composition check.

The shell suite passed **126/126**. Fresh Chromium sampled the account and application wrappers at 320, 390, 768, 1280 and 1440 px. The sampled pages retained one h1 and no horizontal overflow. The mobile drawer focused Close and returned focus to Menu on Escape. Captures were visually compared against the frozen sign-in export and reviewed alongside the Principal pilot evidence. The optional interface additions are compatible. The retained desktop back link, omitted footer, native drawer focus and approved denser desktop targets are acceptable for this slice. Final integrated account Figma comparison, keyboard journeys and functional checks remain due after SHELL-01.

## V2-03 · pass for the local public scope

Recommend acceptance of the public behavior, with owner confirmation of the interim W-02 staff wording. Integrate from the approved shell checkpoint because the current public commit is stacked on the shell. Production content and activation remain subject to their existing gates.

| Area | Independent result |
| --- | --- |
| Apache at port 8081 | Verified worktree root and Help returned 200. The former homepage filename returned 301 to the homepage. Public nested missing paths and missing portal paths returned 404. Template, contact configuration and tool paths returned 403. Public homepage, Help and W-06 exposed no draft links. |
| Draft routes | W-03, W-04 and W-05 returned 200 with `noindex` and `no-store` only in the local loopback preview. POST returned 405. Extensionless and wrong-directory privacy paths returned 404. The worktree Apache listener was bound to 127.0.0.1. Six isolated route invocations confirmed W-06 with HTTP 404 for each document under both local/non-loopback and production/loopback conditions, even with a forwarded loopback header. |
| Contact and gating | `public_site_test.php` passed **344/344**, including example, empty, real-format and escaped contact cases, gated destinations and non-loopback draft checks. Its own Apache subtests use the integration URL. The separate routing tests above targeted port 8081. The optional local contact override is ignored by Git and denied through Apache. |
| Browser and design | Sampled W-01–W-06 at 320, 390, 768 and 1440 px through the worktree Apache URL. Observed expected statuses, one h1 per page, no horizontal overflow and no outside requests. Compared fresh Help captures with approved exports. Interim gated content, underlined document anchors and responsive interpolation are acceptable adjustments. |

**Owner copy decision.** W-02's interim staff card says the school office can help people sign in again. This is truthful as generic contact guidance but is author-proposed wording. Approve it or supply the approved wording before final content acceptance.

**Future activation check.** The disabled Help action labelled “Enter a code from an email” currently points to the U-04 result handler. Before enabling it, Claude and Codex must verify it reaches an actual U-05 entry or resume route for an eligible pending user. The current public gate prevents a broken journey.

## V2-02 integration handoff

Claude owns the SHELL-01 correction. Codex independently repeats the submission and boundary check on the corrected revision before any integration, then records the approval required by the task board. After that, join the reviewed shell so account entries can use it without a legacy visual fallback. Exercise all seven approved states on desktop and mobile and run the sign-in, registration, verification, activation, recovery and sign-out journeys with fictional accounts. Claude independently reviews Codex's account changes. Browser testing in this review used bounded Chromium sessions. Screen readers, real zoom, Safari and Firefox were outside the sampled verification.

The builder evidence is available at `76cc4e9:docs/engineering/V2_02_SHELL_REVIEW_NOTE.md` and `6a2cc0b:docs/engineering/V2_03_REVIEW_PACKAGE.md`. [Approved interface](V2_SHARED_SHELL_INTERFACE.md)
