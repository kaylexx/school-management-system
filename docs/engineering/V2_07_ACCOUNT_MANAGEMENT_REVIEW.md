# V2-07 account management checkpoint

## Local scope

- Branch: `v2/codex/07-account-management`, stacked on the local V2-06 revision `03233ba`. Independent review and owner acceptance remain pending. Use the Codex loopback preview at `http://127.0.0.1:8082/pgcps/`.
- Migration 031 adds a reversible disabled flag to existing accounts and a security event table. Apply it before serving this checkout. Status changes and password rotation update the authentication epoch and write the audit event in the same transaction. The original database is excluded.
- A-01 has school selection and authorized academic setup entry points. Dashboard totals use verified school relationships and exclude unresolved assignments. Visual parity remains pending.
- A-02 supports search and role filters for verified Administrator, Principal, Teacher, Parent and Student relationships. Teacher visibility requires a reviewed, non-revoked session under current school scope. Status changes are limited to verified Principal accounts, and enforce same-school authority and controlled audit reasons. Scoped account details are available from search results. Principal invitations use the existing rate-limited activation service with simulated delivery. Wider lifecycle actions and Teacher invitation remain pending. The V2-11 recovery action stays outside this batch.
- A-04 supports current-password verification, confirmation, an audit record and revocation of other authenticated sessions. The current session rotates on success.

## Review procedure

1. Reserve the canonical synthetic database fixture lock for writes and use simulated notifications. Migration 040 belongs to Claude. Use a checkout-specific disposable synthetic snapshot for exact schema and fresh date-relative fixture assertions. Leave the shared schema and persistent QA accounts intact.
2. Run `tests/cli/admin_account_lifecycle_test.php`, `tests/cli/login_hardening_test.php` and `tests/cli/route_guards_test.php`.
3. Sign in using the Git-ignored QA credentials. Review `portal/v2/admin/accounts.php`, `portal/v2/admin/accounts.php?view=users` and `portal/v2/admin/change-password.php`. Check wrong-role and cross-school access. Use a disposable Principal fixture for disable, open-session denial, sign-in denial, recovery denial and restore.
4. Review desktop and mobile against the frozen Figma baseline. References: [A-01](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-7710), [A-02](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-8643), [A-04](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-13247). Screenshots and authenticated visual verification remain pending.

## Evidence and outstanding work

- The lifecycle test passed nine checks. Login regression passed 12 checks and the route-guard suite passed 174 checks. Authenticated HTTP smoke verification returned 200 for all three Admin preview routes after CSRF-protected synthetic sign-in.
- The shared dataset suite reported 37 passed and four failed. Its exact ledger and table count also include Claude's migration 040. The other failures were stale 30-day attendance fixtures and missing upcoming ungraded assignments.
- Broader status actions require agreed authority rules for accounts that can span schools. P-10 rooms remain Claude-owned. No integration or publication is authorized for this checkpoint.

## Follow-up review and browser verification

- Teacher invitations now require an already approved two-officer activation reference. The issuer and the selected school's organization are checked under lock. Delivery is simulated. Issuance does not create a timetable or a school assignment.
- A-01, A-02 and A-04 passed authenticated Chromium checks at 1440 and 390 pixels after correcting a shared icon name. [Desktop and mobile screenshots](evidence/v2-07/) document the current build. These checks established route rendering, labels, a single H1 and no horizontal overflow. Full Figma visual parity remains open.
- A-07 S-1 to S-5 changes are already present in the stacked Academic Setup revision. The count omits a teacher-assignment subtotal until verified assignment data is available. S-6 is in Claude's shell branch.
- The shared schema has 76 expected tables when using `--with-principal-040`. The two age-sensitive fixture assertions remain open. The Teacher invitation regression covers an unauthorized school and success using simulated delivery.
- Wider deactivation remains unavailable for accounts whose complete institutional scope cannot be established. Administrator/last-Administrator policy, user edit workflows, and P-10 remain open. A-08 follows the prerequisites in the approved roadmap.
