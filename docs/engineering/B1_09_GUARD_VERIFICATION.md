# B1-09 route guards and verification

The approved B1-08 library is now used before protected output, database work and action dispatch in the scoped routes. Existing page routes, styles and handler payloads remain in place. The Principal action mode is selected by POST with an action field, matching the existing branch.

| Route family | Protected entry points |
|---|---|
| Admin HTML | `changepassword`, `course`, `courseofstudy`, `dashboard`, `department`, `index`, `level`, `logout`, `programmetype`, `school`, `session`, `textbook`, `user` |
| Admin AJAX/data | `coursedata`, `courseofstudydata`, `dashboarddata`, `departmentdata`, `leveldata`, `programmetypedata`, `schooldata`, `sessiondata`, `userdata` |
| Principal HTML and JSON actions | `administration`, `communications`, `reports` |
| Principal HTML | `analytics`, `attendance` |
| Admin direct includes blocked by Apache | `LeftMenu`, `buttom`, `footer`, `head`, `header`. Existing blocks for `download`, `upload`, `uploaddata`, `functions` remain in effect. |

The names above are PHP files under `portal/admin/` or `portal/principal/`. Other changes are `.htaccess`, `tools/check_guards.php`, `tests/cli/route_guards_test.php`, and engineering documentation.

## Authorization matrix

| Route family | Anonymous, expired or malformed | Administrator | Principal | Teacher, Parent, Student |
|---|---|---|---|---|
| Admin HTML | 302 sign-in | Allowed | 302 sign-in | 302 sign-in |
| Admin AJAX | 401 JSON | Allowed | 403 JSON | 403 JSON |
| Principal HTML | 302 sign-in | 302 sign-in | Allowed | 302 sign-in |
| Principal action | 401 JSON | 403 JSON | Allowed | 403 JSON |
| Denied direct includes and legacy files | 403 Apache | 403 Apache | 403 Apache | 403 Apache |

## Evidence and remaining scope

- XAMPP CGI exercised 150 anonymous/wrong-role requests across 30 route/mode pairs, eight correct-role page renders, one read-only Admin dashboard count with its existing numeric response, and four malformed/expired page and data cases. All 163 passed. Denied HTML responses had no body, and denied JSON bodies contained only the expected failure object. Authorized writes and simulated Principal operations were excluded.
- Local Apache status spot checks confirmed anonymous 302 for guarded Admin and Principal pages, 401 for guarded AJAX branches and 403 for sampled blocked paths. The CGI tests use isolated synthetic session files and do not establish authenticated browser or Apache session continuity.
- All changed PHP files passed lint. Authentication fixture 23/23, notification fixture 30/30, synthetic dataset 41/41 applicable. No reseed or destructive operation performed.
- Static inventory reports 27 shared, 31 legacy, 10 intentional public, 18 blocked and six unclassified. The unclassified items are the OTP modal include, legacy Parent registration and four non-Admin logout routes. The public SMS webhook remains subject to its separate remediation. Classification is a source inventory, independent of HTTP enforcement.
- The existing Principal Administration query defects remain open. The role guards do not resolve CSRF, account lifecycle, school assignment, district membership or record ownership. [C-04 proposal](C04_RESOURCE_AUTHORIZATION_PROPOSAL.md)

The next review gate is approval for the authenticated browser baseline on guarded synthetic routes. B1-10 requires separate approval.
