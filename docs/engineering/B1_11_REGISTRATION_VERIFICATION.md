# B1-11 registration rules and verification

**2026-12-12 | Codex | Approved at the isolated development checkpoint**

The owner approved B1-10 at the isolated checkpoint. Its login behavior remains in place. B1-11 limits public registration to Parent and Student, always allocates a fresh Student ID, uses modern password hashing, creates only pending Parent link requests and keeps new public accounts ineligible for sign-in until email verification.

## Creation and eligibility matrix

| Entry point | Caller and created roles | B1-11 treatment |
| --- | --- | --- |
| `portal/parent_register.php` and `register_handler.php` | Public, Parent only from this form | New Parent with unverified email, modern credential and simulated OTP. Deduplicated claims for existing Student accounts go to `parent_link_requests`. Email verification does not approve the claim. |
| `portal/student_enroll.php` and `register_handler.php` | Public, Student only from this form | New account and Student profile in one transaction. No overwrite or ID reuse. No grade or class granted. |
| Other or missing role at the public handler | Public | Rejected before DB access. Request-supplied user ID, school, verification state and category are not used for account assignment. |
| `portal/admin/userdata.php`, insert action | Shared Administrator JSON guard. Legacy admin path accepts a category from its catalog. | Reviewed, unchanged. Anonymous and Student POST probes denied. Default MD5 credential and provisioning authorizations need follow-up under activation, password-writer and C-04 work. |
| `portal/principal/teachers.php`, `parents.php`, `students.php` | Legacy Principal role and POST CSRF checks. Each creates its specific role using a generated credential. | Reviewed, unchanged. Anonymous POST probes denied; no authorized provisioning was exercised. These account inserts omit the verification flag and remain subject to B1-10 eligibility. |
| `portal/verify_otp_handler.php`, `resend_otp.php` | Public follow-up for Parent/Student | Normalize email and reject privileged roles. Resend requires existing public OTP fields and cannot initialize a code on an unverified provisioned account with no OTP. OTP verification consumes the current code with a conditional update. |
| `portal/verify_email.php` | Legacy Parent verification link | Longer legacy links remain supported. The route rejects six-digit OTPs, which require the email-and-role verification route. |
| `portal/parent/registration.php` | Legacy course registration, no account creation | Outside B1-11. Its auth and direct-route classification remain a separate issue. |

## Persistence and contract choices

- Reuse the existing email unique key for duplicate submissions, including overlapping requests. Return a generic registration failure with sign-in or verification guidance. The error remains distinguishable from successful registration. Enumeration and traffic controls remain follow-up work.
- Server-side validation covers field types, database lengths, email, phone, date, password representation, terms confirmation, and claimed ID syntax. The forms submit their existing terms confirmation. User input and verification codes are omitted from diagnostic logs. The OTP modal no longer logs email addresses or entered codes.
- No DDL, data migration, new grants or production operations. Student class and grade use zero for unassigned because the current columns are NOT NULL. The legacy enrollment year value and school default remain unchanged pending an assignment decision.
- Migration 006's request FK requires an existing account. B1-11 queues role-matching IDs and does not retain unmatched or non-Student claims. The public result discloses no claim counts, matching status or names. The owner confirmed that unmatched claims are not retained. The public response directs Parents to their school for help.
- Registration commits before sending through the notification gateway. Local delivery is simulated. An exception from the transport does not undo a committed account. The existing OTP fields are not sufficient to distinguish all historical provisioning and signup origins, and OTP storage and abuse protection remain open.
- Rollback must preserve a secure registration path. Re-enabling the previous handler would restore privileged self-registration, account overwrites and immediate Parent links. The review option is to correct forward or suspend public registration under separate approval. No existing account verification flag was changed by this batch.

## Verification

Run `C:\xampp\php\php.exe tests/cli/registration_rules_test.php` with the local Apache service and seeded synthetic database. The fixture creates unique synthetic accounts and cleans them up through existing foreign keys. It reads OTPs only into fixture process memory. Notifications remain in the existing masked local log.

| Suite | Executed | Passed | Failed | Blocked | Skipped |
| --- | ---: | ---: | ---: | ---: | ---: |
| Registration rules, live local HTTP and synthetic database | 32 | 32 | 0 | 0 | 0 |
| B1-10 login fixture | 12 | 12 | 0 | 0 | 0 |
| Shared auth | 23 | 23 | 0 | 0 | 0 |
| Route guards | 163 | 163 | 0 | 0 | 0 |
| Notification gateway | 30 | 30 | 0 | 0 | 0 |
| Synthetic dataset | 41 | 41 | 0 | 0 | 2 weekday-only assertions |
| **Final suite totals** | **301** | **301** | **0** | **0** | **2** |

An earlier parallel dataset run reported 40 passes and one failure while the login fixture held temporary accounts. The sequential dataset rerun passed all 41 applicable assertions after cleanup. The transient run is excluded from the final count. The exact seed-count failure mechanism was reproduced in the [B1-12 test isolation review](B1_12_PARENT_LINK_CHECKPOINT.md#initial-parallel-dataset-failure-reproduced).

Authenticated staff provisioning, interactive browser registration, legacy email-link redemption and a production rollout were not executed. Browser idle expiry and C-04 resource isolation remain unverified. All changed PHP files passed syntax checks.

## B1-12 proposal for review

1. Confirm whether only resolved Student IDs belong in the approval queue. If unmatched claims are needed, agree on retention, access and matching before proposing a schema change. Clarify whether Parent-side status is in scope. Use actual migration 006 column names, which differ from the original plan.
2. Review the Principal Parents page and its handlers before opening it for browser testing. Specify which authoritative school assignment allows a Principal to review a request and what to do when a school cannot be resolved. Deny ambiguous and out-of-scope access. C-04 remains a separate initiative.
3. Review every direct link creation entry point, including staff linking. Apply the approved relationship rules consistently. A review reads pending rows without granting Parent access.
4. Implement approval/rejection as server-side guarded POST actions with CSRF checks and a transaction. Revalidate role, scope, Parent/Student relationship candidate and current status. Approval inserts exactly one approved projection in `studentparenttable` with decision metadata. Rejection leaves no projection. Verify duplicate submissions, competing decisions, unverified or out-of-scope cases and public nondisclosure. Confirm the approved relationship is usable only after decision and gate any authenticated Parent browser coverage on its reviewed routes.
5. Use current component classes and approved handoff for the interim review screen. Coordinate UI decisions with Claude. Start implementation only after the owner authorizes B1-12.

[Activation and compatibility migration proposal](ACCOUNT_ACTIVATION_PROPOSAL.md) | [C-04 authorization proposal](C04_RESOURCE_AUTHORIZATION_PROPOSAL.md)
