# Decision Register: Version 2.0

**Date:** 2026-12-14. **For:** the project owner and the school administration.

These decisions are open. The designs show a proposal for some of them, but **a proposal is not a rule**. Approving the screens (D-037) did not decide these questions. The screens are listed in the [final handoff](V2_FINAL_HANDOFF.md). The IDs start with DR, because R numbers already belong to the engineering security plan.

| When | Decisions |
|---|---|
| Before building | DR-01 to DR-12. Each one stops only the screens named with it. |
| Before production | DR-13 to DR-19 |
| Can wait for Version 3.0 | DR-20 to DR-24 |

**Decide first:** DR-01 (who builds), then DR-02 (grading scale) and DR-09 (what families see). They affect the most screens.

## Before building

| ID | Question | Why it matters | Options | Recommended |
|---|---|---|---|---|
| DR-01 | Who builds the interface? | **On hold.** The owner will give a separate assignment. Nothing in the handoff can start without it. | Codex; someone else; a split by portal | One builder for the shared frame and steps 1 to 4. A split would create two versions of the same parts. |
| DR-02 | Who approves the grading scale, and which scale is used? | The old pages use three different scales. Blocks T-04, P-02, F-03, S-02 and part of A-03. | One scale for the district; one per school with district approval; each school alone | One district scale. A school may have its own only after approval. A new scale starts with a new school year, so old grades keep their meaning. |
| DR-03 | Who can read messages between families and staff? | Privacy and child protection. Blocks P-05, T-08 and the message page of F-07. | Only the two people; the two people and a named reviewer; every principal | The two people. A named reviewer can open a conversation only after a report or a legal request, and each opening is recorded. |
| DR-04 | How long are messages kept? | Storage must be designed with the rule. Same screens as DR-03. | Until the school year ends; a fixed number of years; the same rule as student records | The records rule of the district, confirmed by a lawyer. Do not choose a number in the software first. |
| DR-05 | When does a family get a message about an absence? | The new attendance save sends nothing. Affects T-02, T-03, P-05 and F-08. | No message; right after the final save; after a waiting time; only after staff review | After a waiting time of about 30 minutes, so that a mistake can be corrected. Only to verified contacts who agreed to it. The family's choice in F-08 is respected. |
| DR-06 | Who publishes academic reports, and what do families see? | A tested service lets only a verified principal publish. Affects P-06, F-03 and S-02. | Each report alone; a whole class after review; automatic on a date | The principal publishes a reviewed class at once. Families see nothing before that, and a changed grade hides the report until it is reviewed again. |
| DR-07 | Is automatic absence still needed? | The old function marked students absent and contacted families. It is closed. Blocks T-03. | Stop it; keep it as a suggestion; keep it automatic | Keep it as a suggestion that a teacher confirms. No mark and no message without a person. |
| DR-08 | Who can allow two classes in one room? | Affects P-04 and P-10. | Never allowed; the principal allows it; every scheduler allows it | Clashes are blocked. The principal can mark a room as shared, with a reason and an end date. |
| DR-09 | What do families see of attendance and the timetable, and when? | The staff timetable and new marks are not released to families. Affects F-01, F-02, F-05, S-03 and S-05. | Right away; after the final save; after a daily release | After the final save of a lesson. The timetable: the published version for the student's own class only. |
| DR-10 | Who assigns teachers to subjects and classes? | An assignment decides which students a teacher can see. Affects A-06 and A-07. | Administrator; principal of the school; both with a check | The principal of the school, for that school only. The administrator manages the list of subjects. |
| DR-11 | Is the school year the same for all schools? | A-05 is drawn with one year for all schools. | One for all; one for each school | One year and one set of terms for all. A school can add its own closed days. |
| DR-12 | Can enrollment leave out health information and the home address? | The old form asks for them. U-03 leaves them out. | Leave out; ask later by the school office; keep | Leave them out of the website. The school office collects them if a law or policy asks for it. |

## Before production

| ID | Needed | From | Affects |
|---|---|---|---|
| DR-13 | Final text of the privacy notice and the terms, checked by a lawyer or the district | Legal | W-03, W-04. U-02 asks parents to agree to the terms, so registration cannot open without them. |
| DR-14 | Real phone number, email, office hours, and who answers | School office | W-01, W-02, every footer |
| DR-15 | Own photos, with written permission from everyone shown and from the parents of minors | Owner | W-01 |
| DR-16 | How a parent or student without a password gets back in | School office | W-02 sends them to the office. The office needs a way to check identity. |
| DR-17 | When accounts of former students, parents and staff are closed | Administration, legal | W-04, A-02 |
| DR-18 | Who may change a final attendance mark, and how a teacher asks for it | Administration | T-02. In development only a verified principal can do it. |
| DR-19 | Reviewed school data: school year, calendar, classes, lessons, enrollment and grades | Each school | Every screen with real figures. Details are in the engineering handoff. |

An accessibility test by a person who did not build the website is also needed before W-05 can say what works.

## Can wait for Version 3.0

| ID | Question | Until then |
|---|---|---|
| DR-20 | Should students be able to send messages? | No. It needs safeguarding, moderation and reporting rules first (D-034, D-035). |
| DR-21 | Should families recover a password online? | They contact the school office |
| DR-22 | Should the website have a contact form? | Phone and email. A form needs an owner, spam protection and a rule for storing messages. |
| DR-23 | Should the website be in more languages? | English only |
| DR-24 | Which documents can families open? | F-06 shows that documents are not available yet |

## How to decide

Answer with the ID and an option, for example "DR-02: recommended". Claude records it in [DECISIONS.md](../engineering/DECISIONS.md) and updates the screens that depend on it. Until then, the screens keep the mark Proposed.
