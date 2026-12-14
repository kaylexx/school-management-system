# Decision Register: Version 2.0

**Date:** 2026-12-14. **Decided by:** the project owner (D-038 to D-044). **For:** the owner, the school administration, Claude and Codex.

**All 24 questions, and the rule for documents that was added as DR-25, have an approved product rule.** An approved rule says how the product must work. It does not say that the institution has supplied its facts, that the rule is built, or that it is ready for production. The columns keep these apart.

| Column | Meaning |
|---|---|
| Approved rule | Decided by the owner. Build it this way. |
| Institution must still supply | A fact or a confirmation from a school, the district or a lawyer. **None of these is done.** |
| Exists in the code | A service that Codex tested in development with made-up records, or nothing |
| Batch | Where it is built, in the [roadmap](../engineering/ENGINEERING_DELIVERY_ROADMAP.md) |

The IDs start with DR, because R numbers belong to the engineering security plan.

## In Version 2.0

| ID | Topic | Approved rule | Institution must still supply | Exists in the code | Batch |
|---|---|---|---|---|---|
| DR-01 | Who builds | Claude builds. Codex reviews independently: code, security, permissions and tests. Codex may build when the owner assigns it; then Claude reviews. Nobody approves the own work as independent review. ([rules](../../AGENTS.md#implementation-rules)) | — | — | All |
| DR-02 | Grading scale | One default for the district, with approved exceptions for a school. Each school year has its own version. Old grades keep the meaning of their year. | **The official scale** | No. Three different scales in old pages. | V2-06, V2-13 |
| DR-03 | Who reads messages | Only the people in the conversation, and named reviewers. A reviewer needs a legitimate reason, and every access is recorded. | Who the reviewers are | No | V2-15 |
| DR-04 | Keeping messages | Retention, archive and legal hold are settings. | **The period**, confirmed by the institution and a lawyer, before production | No | V2-15 |
| DR-05 | Absence messages | 30 minutes after the final save. Just before sending, check the mark, the right to receive it, the confirmed contact and the family’s choice. Never send twice. Show the true delivery status. | — | Simulated sending only | V2-15 |
| DR-06 | Academic reports | Teachers prepare and submit. The authorized principal reviews and publishes one or many. All versions and publications are kept. | Content and dates of reports (DR-19) | Publishing one reviewed report. No submission, no publishing of many. | V2-14 |
| DR-07 | Automatic absence | Only a suggestion. The teacher confirms before an absence is saved. Unmarked never becomes absent by itself. | — | Old function closed. The new attendance service follows the rule. | V2-15 |
| DR-08 | Shared rooms | Clashes are prevented. The authorized principal may approve an exception with a reason, a period and a check of the places. | Rooms and number of places (DR-19) | No | V2-08 |
| DR-09 | What families see | Students and verified parents see final and released attendance, published academic records and the published timetable. Only the own records or those of a confirmed child. | — | Release of single checked old records. No release for new lessons or the timetable. | V2-09, V2-10 |
| DR-10 | Teacher assignments | The principal of the school. Administrators manage the subject list and settings of the district. | Confirmed assignments (DR-19) | Assignment per reviewed lesson only | V2-06, V2-08 |
| DR-11 | Academic calendar | One calendar for the district, with approved exceptions for a school. Old years and terms are kept. | **The official calendar** (DR-19) | Reference text on lessons only | V2-06 |
| DR-12 | Enrollment | Ask for as little as possible on the public page. Collect sensitive information later, in an authorized and secure way, only when needed. Registration gives no access to student records. | Which extra information a law or policy requires, if any | Partly. Registration gives no access. The form still asks for health information, and an address is required. | V2-02 |
| DR-16 | Account recovery | Parents and students can recover online, and with recorded help from the school. | How the office checks identity | Staff only | V2-11 |
| DR-17 | Former accounts | Access ends when the right to it ends. Records are kept by the approved retention rules. | **Rules and periods**, with a lawyer | Ending sessions exists. Turning an account off does not. | V2-07 |
| DR-18 | Attendance corrections | A teacher may ask to correct a final mark. The authorized principal makes the correction with a reason. The history is kept. | — | Correction by the principal exists. The request does not. | V2-05 |
| DR-21 | Online recovery for families | **Moved into Version 2.0.** Confirmed recovery channels, codes that end and work once, ending open sessions, and help from the school. | Same as DR-16 | Code table, limits and session end can be reused. Eligibility is staff only. | V2-11 |
| DR-24 | Documents for families | **Moved into Version 2.0.** Families open every document that the school has authorized and released to them, also about their confirmed children. Checked for each document: right to see it, school, release, safe file access. Never other students, confidential staff documents or internal documents. | Types of documents and how long they are kept | No. The old page shows sample files and is closed. | V2-12 |
| DR-25 | Who manages, releases and opens documents | Administrators manage documents and rules of the district. Principals manage, approve and release the documents of their own school. Teachers prepare documents and send them to the principal. Parents open what was released to them or about their confirmed children. **Students open what was released to them: they have their own Documents page.** A document for parents is not automatically visible to students. ([table](#documents-who-may-do-what)) | Same as DR-24 | No storage, no review, no release. The release of one academic report is a pattern to follow. | V2-12 |

## Documents: who may do what

Approved with DR-25 (D-041). “Own school” always means the current verified authority, never only the role or the school in the old user table.

| Action | Administrator | Principal | Teacher | Parent | Student |
|---|---|---|---|---|---|
| Rules: types, size, who may prepare | Set | Read through the form | Read through the form | — | — |
| District document: create, release, withdraw | Yes, for granted schools | Read, if it concerns the own school | — | Open, if released to them | Open, if released to them |
| School document: create | — | Yes, own school | Draft for own classes and their students | — | — |
| Send for review, take back | — | Not needed | Own drafts | — | — |
| Release, return, withdraw, new version | — | Yes, own school | — | — | — |
| Open a school document | **No** | Own school | Only those prepared by this teacher, while the class is assigned | Released, for parents, and about a confirmed child or its class, grade or school | Released, for students, and the own name, class, grade or school |
| Academic report | — | Publishes on P-06 | Prepares the own subject on T-09 | Published reports of a confirmed child | The own published report |

**Two separate choices for each document.** Neither is filled in beforehand, and without both a document cannot be released.

| Choice | Values |
|---|---|
| **For** (audience) | Chosen students · families of chosen students · one or more classes · one or more grades · the whole school. District documents: all or chosen schools, and all or chosen grades. |
| **Who can see it** (visibility) | Students and parents · only parents · only students. “Families of chosen students” always means only parents. |

**Every request is checked again** for role, school, relationship, audience, visibility and release. This is true for lists, details and each file. If one check fails, the answer is the same as for a document that does not exist. Internal staff documents are not part of Version 2.0.

**States:** Draft → Waiting for review → Released → Withdrawn. A returned document is a draft with a reason. A released document is never changed: a change makes a new version, and the old one is kept for the record.

## Needed before production

The rule is approved, and the facts are missing. None of these counts as done.

| ID | Approved rule | Missing | From | Blocks |
|---|---|---|---|---|
| DR-13 | No public registration without an approved privacy notice and terms | Both texts | Lawyer or district | Opening registration. W-03, W-04. |
| DR-14 | Contact details of schools and district are settings and must be confirmed | Phone, email, office hours | School office | W-01, W-02, every footer |
| DR-15 | Own, authorized photos in production. Temporary pictures are fine in development. | Photos with written permission, from parents for minors | Owner | W-01 |
| DR-19 | Independently checked school data before operational and production acceptance | Calendar, classes, lessons, enrollment, assignments, grades | Each school | Real use of every record |
| DR-04, DR-17 | See above | Retention and closing rules | Institution, lawyer | Messages, documents, accounts |

## Outside Version 2.0

| ID | Decision | In Version 2.0 |
|---|---|---|
| DR-20 | No messages from or to single students | Students can read authorized announcements and school information |
| DR-22 | Contact form: Version 3.0 | Confirmed phone and email |
| DR-23 | More languages: not in Version 2.0 | English only |

## Read before building

Details that the rules left open. **Points 1, 6 and 8 were confirmed by the owner one by one (D-044).** The other points are part of the screens and specifications that the owner approved (D-043); the owner can still correct them.

1. **DR-25 (confirmed, D-044):** an authorized administrator releases district documents without a second approver. Publication and withdrawal are audited: person, document, version, time, and the reason for a withdrawal. An administrator cannot open documents of a school. District documents never go to one single student.
2. **DR-25:** teachers address only their own classes and the students in them. Documents for a grade or the whole school come from the principal. Teachers cannot withdraw a released document.
3. **DR-05:** the 30 minutes start again after a correction, so a corrected mark is never sent too early.
4. **DR-09:** “released” attendance is proposed to happen automatically with the final save of a lesson. The release is still stored, so that it can be taken back.
5. **DR-06:** each subject teacher sends the own part for a class, with a comment of at most 500 characters. The principal publishes one or more classes. The report is a page that can be printed, not a file.
6. **DR-06 (confirmed, D-044):** when a source grade changes, the published report is not available to families until an authorized principal has checked it and published it again. Earlier versions stay in the internal audit history. The tested service already withholds the report today.
7. **DR-10:** one main teacher for a class and subject at the same time.
8. **DR-16 (confirmed, D-044):** only an authorized principal (own school) or administrator (granted schools) makes the code for help with sign-in, after the identity was verified. The code works once, expires and is shown once. Who made it, for whom and how identity was checked is audited, never the code itself.
9. **DR-18:** one open request for each mark. The teacher can take it back.
10. **DR-20:** announcements for students need an end date, at most 30 days later, and never go to one single student.
11. **DR-03:** a reviewer gives a reason for each look. Access ends when the page is left.
12. Example values in the designs (types of documents, PDF up to 10 MB, letters of the scale, ways to check identity, office hours) are settings. They are not decisions of the institution.

## Changing a rule

Name the ID and the new rule. It is recorded in [DECISIONS.md](../engineering/DECISIONS.md), and the affected batches and screens are updated. The questions and options that were open before are in the Git history of this file (`b913ecb`).
