# Staff-provisioned activation and account migration proposal

**2026-12-12 | Engineering proposal | Separate approval required**

Creation assigns a role and establishes a pending account. Email ownership, credential setup, account eligibility and resource grants require separate decisions. Existing B1-10 legacy access stays in place until a replacement activation and recovery path has been verified.

## Schema assessment and proposed implementation

The current `usertable` has an email verification flag, a shared verification token field and an expiry. It lacks durable provisioning provenance, activation status, invitation revocation and consumption history, and a separate account-status model. Public OTP and legacy email links share fields. These fields cannot safely distinguish every pending signup, staff invitation, or historical unverified account.

1. Specify the authoritative provisioning permission and role/school assignment per staff action. Agree on account states and transitions, verified email provenance, invitation expiry, reissue, revocation, and assisted recovery. Do not infer email ownership from role, staff creation, login history, or hash format.
2. Propose separate migrations for lifecycle/provenance and invitation records. Store a protected representation of a single-use secret, tied to the account and intended email, with expiry and auditable issuance and consumption. Avoid token values in diagnostics. Confirm retention and revocation rules.
3. An authorized staff member creates a pending account without assigning a usable shared password. Deliver the invitation through the approved gateway. Redemption verifies the recipient and establishes their password. Consume the invitation and update eligible account state atomically. Revocation, replacement and address changes invalidate older invitations. Test locally with simulation first.
4. Keep Parent–Student approval and all school, district and record grants separate. Activation does not imply those relationships.
5. Add bounded account and network attempt controls, generic outward failures and sanitized monitoring for login, invitation, OTP and resend. Verify legitimate access and recovery across shared school networks. Treat abuse protection, activation and C-04 as production-readiness gates.

## Existing-account migration

| Cohort | Proposed treatment |
| --- | --- |
| Existing verified | Preserve usable access and current verification. Review credible contradictory evidence individually. Upgrade eligible hashes at login or through the approved reset flow. |
| Unverified legacy credentials | Preserve current temporary login and hash behavior through the migration period. Offer verified activation or assisted recovery. Record completion from authoritative evidence. |
| Unverified modern credentials | Keep pending. Issue an authorized invitation or recovery link after identifying the correct recipient. |
| Staff-provisioned | Determine current eligibility and provenance individually. Preserve verified access and existing legacy compatibility during transition. Issue invitations to pending accounts. |
| Incomplete activation | Provide an authorized reissue flow, expire previous invitations and prove successful redemption cannot be replayed. |
| Ambiguous or missing verification information | Review metadata and authoritative school evidence through an approved privacy-preserving process. Offer assisted verification. No bulk marking of accounts as verified. |

Before removing the compatibility branch, verify invitations, recovery and cutoff behavior with synthetic accounts from every cohort. Require owner approval of data classification and rollout, a way to reach legitimate legacy users, a reviewed exception and assisted recovery queue, rollback and support procedures, and evidence that legitimate users have verified access or an agreed recovery path. Roll out in stages and monitor access failures before enforcing denial for remaining unverified accounts. Preserve verification evidence and the vocabulary of approved access decisions during rollback.

No account or schema migration is authorized by this proposal.
