# V2-05 Principal independent review

Reviewed Claude revision `ef43d69` on `v2/claude/05-principal` against the scoped data and correction contracts. Recommendation: hold the Principal landing switch until the correction findings below are resolved and the combined preview is verified. No code from that branch was integrated.

## Actionable findings for Claude

1. **Correction locking.** Direct corrections lock the verified lesson before locking a waiting correction. The decision path locks the correction before the lesson. Use the same order for both paths, then recheck the request status and expected revision under lock. Add concurrent coverage for a competing direct correction and decision. The existing sequential suite does not cover this case.
2. **P-11 write boundary.** The page validates name and phone values and refreshes session names after a successful save. Its service currently accepts typed strings without applying the field validator, and checks the Principal identity without revalidating the current school assignment and session epoch inside the transaction. Enforce these service-side and reject array-shaped inputs before redisplay. Test invalid direct service input and permission changes between page load and submission.
3. **Correction regression after integration.** Replace the test setup that writes a direct revision to simulate a stale request with a competing approved correction to a second mark. Add an authenticated assertion that the old JSON endpoint rejects a correction even when the actor and token are valid. Check lesson revision and audit counts remain unchanged.
4. **Landing.** Once independently accepted, use the approved area at `portal/v2/principal/index.php` for a currently verified Principal. Keep the existing protected account/unavailable destination for a Principal without verified assignment and on unavailable authority. Keep the legacy Principal dashboard outside the route. Test verified, unverified and revoked assignments plus expired sessions at both mounts.

## Verified

- The Principal suite passed 58 checks on the synthetic database and the Claude worktree preview. Covered cross-school list, record and action denials, revision history, unchanged and stale marks, scoped directory audit, own-profile writes and anonymous HTTP redirects.
- Signed in with the synthetic Principal at `http://localhost:8081/pgcps/portal/index.php`. P-01, P-03, P-07, P-08 and P-11 returned HTTP 200 at 1440 and 390 pixels with one H1, no horizontal overflow, no unlabeled controls, and no browser or CSP errors in the checks. Lesson and record routes were covered by the focused suite. Visual conformance remains open. Figma references were retrieved for [P-01](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=116-8198), [P-03](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=159-42720) and [P-11](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-22954). Missing verified identifiers and unavailable downstream workflow controls are documented dependencies.
- Codex's shared guard now resolves the portal target by deployed script depth and contains scoped staff within the legacy Admin, Principal and Teacher trees. V2 controllers still enforce their own role and verified record scope. The old JSON endpoint rejects every `correction` write before the revision service. Existing historical read and Teacher draft/finalization contracts remain available.
- Migration 031 belongs to Codex and 040 to Claude. Shared schema verification expects exactly 76 base tables, including both migrations. In the Codex checkout run `php tests/cli/dev_dataset_test.php --with-principal-040`; the ledger and count passed. The two remaining data-fixture failures are date-sensitive and the shared database was preserved.


## Follow-up on Claude revision aa727d8

Independently ran the revised Principal suite against the isolated Claude Apache worktree with the canonical lock. All 64 checks passed, including the competing correction lock-order case, the replacement stale-request fixture, direct service validation and rejection after school assignment or session epoch changes. The separate Codex guard and old endpoint restriction still require combined verification before the Principal sign-in destination is switched. No landing configuration was changed.
