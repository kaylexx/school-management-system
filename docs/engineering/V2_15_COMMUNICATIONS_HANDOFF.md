# V2-15 Messaging and notifications: handoff for review and shared contract

Written by Claude on 2026-12-19. **Not independently reviewed.** Branch `v2/claude/08-timetable`. Service and migration in commit `88750ff`; screens, checks and this note in the commit that adds this file. Not pushed. No real message is sent anywhere: outside production `notify.php` is simulated and the worker refuses to run otherwise.

## 1. What is built

- **Migration 048** (`database/migrations/048_communications.sql`), applied to `baltimoreschool_dev` (up, down and up again checked). Codex's migrations end at 045; 046 and 047 are mine, so 048 was free. Tables:
  - conversations: `message_conversation`, `message_participant`, `message_item`;
  - review and retention: `message_reviewer`, `message_review_access`, `message_hold`, `message_retention`;
  - announcements: `announcement`, `announcement_recipient`;
  - families and attendance: `family_message_choice`, `absence_notice`, `absence_suggestion`;
  - delivery and audit: `notify_outbox`, `comm_event`.
- **One communication service for every role**: `portal/lib/communications.php`. **One queue**: `notify_outbox`, drained by `tools/notify_worker.php` through the existing `notify_sms()`. Do not add a second message service or queue.
- Shared view parts: `portal/lib/communication_views.php` (thread, "Goes to … as a text message").
- **Teacher**
  - T-08 Messages (`portal/v2/teacher/messages.php`):
    - tabs New / Responded / All;
    - open a conversation (marks it read), Send response;
    - Write to a family: student, reason, message. The reason fills a first draft; only students with a verified family are offered;
    - menu count of conversations with unread messages, announced politely and never moving focus;
    - on a phone an open conversation is its own view, with focus on its title;
    - "From the principal": announcements to teachers.
  - T-03 Auto-absence (`auto-absence.php`): students still without a mark 10 minutes after the start. **Nothing is written until the teacher confirms**. Confirming writes Absent into the saved draft only; Make final stays in Take attendance. "Marked automatically today" and "Your lessons today".
  - T-02 Take attendance (`attendance.php`): a **Tell families** card on a final lesson of today with Absent students. **Only the students the teacher ticks are queued.** Each text waits until 30 minutes after the lesson's last save and is sent only if the mark is still Absent then.
- **Principal**
  - P-05 Communications (`portal/v2/principal/communications.php`):
    - Send a message to families, students or teachers of the school, a grade or a class. Review message shows the real count, who gets a text and who reads it in the portal; Send records it with that count;
    - Sent messages with results, and a detail dialog (text result per recipient by name, Take back with a reason);
    - Families you can reach (counts; names of families without a number, never a number);
    - Review a conversation (named reviewers only), Message rules, Your conversations.
  - P-05 Conversation (`conversation.php`): the reviewer's one recorded, read-only look (frame 161:20214); the principal's own conversation with a family; Write to the family of one student.
  - P-07 student record: a Family card with Write to the family.
  - Menu count of the principal's conversations with unread messages.

## 2. Rules the service enforces

| Rule | Where |
|---|---|
| Who may write about a student: the principal of the student's school, a teacher who teaches the student now, a parent with a verified link. Students never write (DR-20). | `comm_relationship` |
| Staff write to every verified parent of the student; a parent writes to one teacher of the child or the principal. | `comm_start` |
| Only participants read a conversation, rechecked on every read (a link or teaching assignment that ended removes access; answering then says it is closed). | `comm_participant`, `comm_reply` |
| A text goes only to a parent who chose texts and has a phone. Without a recorded choice the development default `communications.default_texts` applies (false: portal only). Numbers never leave the queries. | `comm_family_choice`, `comm_parents_with_phone` |
| Every text is checked again when the worker sends it: link ended, choice off, no phone, conversation removed, announcement withdrawn, absence mark changed. Those give "Not sent" with the reason. | `comm_recheck` |
| The worker claims rows atomically (MariaDB 10.4 has no SKIP LOCKED: claim token and LIMIT). A stale claim without a provider reference goes back to waiting. | `comm_worker_run` |
| Result words: Waiting, Simulated, Accepted (by the provider, not confirmed delivered), Delivered, Failed, Not sent. Simulated is never shown as delivered. | `comm_delivery_label` |
| Announcements: the count shown in review must match at send time. Students need at least 2 recipients and a Show until date of at most 30 days. Teachers only school-wide. Take back needs a reason and cancels waiting texts. | `comm_announcement_send`, `comm_announcement_withdraw` |
| Reviewers (DR-03): named by an administrator with a school grant. Searching covers names only, never text. Each look needs a kind of reason and a reason, opens once, ends after 15 minutes and is recorded. | `comm_reviewer_name`, `comm_review_*` |
| Retention and legal hold (DR-04): nothing is removed while the period is unset (currently "Not set yet"). Held conversations are never removed. | `comm_retention_*`, `comm_hold_*`, `comm_purge` |
| Suggested absences (DR-07) are suggestions: nothing is written until the teacher confirms, a student who has a mark or a changed draft is refused, and the lesson stays a draft. | `comm_absence_suggestion_confirm` |
| Absence texts are never sent automatically: only after the teacher's Tell families on a final lesson, 30 minutes after its last save, and only if the mark is still Absent then. A correction restarts the 30 minutes. | `comm_absence_confirm`, `comm_absence_due`, `comm_recheck` |
| Every start, reply, announcement, withdrawal, review look, hold, retention change and confirmation is written to `comm_event` (no message text in the audit). | `comm_event` |

## 3. Shared contract for Codex

Codex owns Parent messaging (F-07), Student announcements (S-01), the Parent and Student notification interfaces and the Administrator communication workflows. Please call these functions; do not write to the tables directly.

| Codex screen | Functions |
|---|---|
| F-07 Parent messages | `comm_list($db, $parent, 'all'\|'new'\|'responded')`, `comm_unread_count`, `comm_open($db, $parent, $conversation)`, `comm_reply`, `comm_start($db, $parent, ROLE_PARENT, $student, $topic, $body, $staffId)` (staff: a current teacher of the child or the principal), `COMM_TOPICS` |
| Parent message choice | `comm_family_choice($db, $parent)`, `comm_family_choice_set($db, $parent, $texts, $absenceTexts)` |
| F-07 / S-01 announcements | `comm_announcements_for($db, $user)` (role and show-until checked), `comm_announcement_read` |
| Administrator | `comm_reviewer_name` / `comm_reviewer_revoke` (school grant), `comm_hold_place` / `comm_hold_release`, `comm_retention_set` (district grant, at least 30 days or NULL), `comm_purge` (not scheduled yet) |
| Operations | `php tools/notify_worker.php` (counts only; refuses outside production unless notify is simulated) |

Exceptions: `CommInputInvalid->fields` (field errors), `SchoolScopeDenied` (not allowed), `SchoolStateConflict` with a code (`closed`, `no_family`, `count`, `nobody`, `one_student`, `decided`, `already`, `not_final`, `not_absent`, `marked`, `changed`, `too_early`).

## 4. Deviations and design extensions (existing components and tokens only)

- **Absence messages need the teacher's confirmation** (owner instruction for V2-15: "Do not automatically send messages based on attendance events"). The frozen T-02/T-03 text "Families are told 30 minutes after the final save" is therefore replaced by "Families are not told unless you choose Tell families after the final save". The Tell families card on T-02 is an addition.
- T-03 Families row reads "Only when you tell them" instead of "Told after 30 minutes".
- P-05: an added **Teachers of the school** audience (principal to teachers), shown on T-08 as "From the principal". The frame's **Chosen families** scope is left out. The Sent messages column reads **Recipients**, because audiences differ. **Your conversations** card added. The Send a message layout keeps the frame's fields and adds Grade and Show until, shown only for the chosen group (with script).
- P-05 Conversation also serves the principal's own conversations and Write to the family, which the frame does not cover. P-07 gains a Family card.
- T-08 New badge uses the primary action fill with its on-action text, as in the frame; the menu count uses the shell's existing count.
- New messages are announced on page load; there is no live polling.
- **Reviewer access is one look per reason**. "Ends: When you leave" is literal: reloading needs a new reason.
- **Not built**: delivery receipts (signed provider callbacks, R-12), a scheduled retention purge, staff-to-staff conversations (teachers receive announcements only), message attachments.

## 5. Evidence

- `tests/cli/communications_test.php`: 60 checks (service rules, worker, recheck, reviewer access, retention and hold, absence suggestions and notices). It leaves nothing behind.
- `php tools/communications_preview_dev.php check http://localhost:8091 docs/engineering/evidence/v2-15-communications`: loads the fictional preview, runs `tools/design/cdp_communications.mjs` and removes the preview. All three steps hold the shared fixture lock. **96/96** checks, with screens at 1440 and 390 in [evidence/v2-15-communications](evidence/v2-15-communications/) and the results in `cdp_communications.json`. The checks cover:
  - unread counts, read marking, field errors and the phone view;
  - auto-absence writes a draft only;
  - Tell families queues one waiting text;
  - the review count, Take back cancelling texts, and the student Show until date;
  - the reviewer's one look (a reload is refused), participants only, and a teacher refused on P-05;
  - no console error, no CSP violation, no request outside localhost, one h1, no overflow and labelled controls on every screen.
- Suites after the change: teacher_portal 61, principal_portal 84 (both now include signed-out checks of the new pages), shell 142, route guards 178, documents 56, academic_reports 48. timetable skips while Codex's grades preview (`grades-5a18f6`) is loaded.
- **Not run:** screen readers, real zoom, real devices, Safari and Firefox. Automated checks do not establish accessibility conformance.

## 5a. Incident during this work (shared dev database)

While my preview was loaded, Codex loaded its grades preview (`grades-5a18f6`) at the same school. When I took my preview down, the shared timetable fixture's cleanup removed every bell schedule, `qa-` district authorization and timetable audit row created at the school since my fixture started. It stopped at Codex's bell schedule 165 (a foreign key refused it, and the schedule is intact). But **Codex's timetable audit rows and any `qa-` bell authorization of school 3, year 219 created by its preview were probably removed**. I cannot restore them; Codex's preview "down" will find them already gone.

The fixture cleanup now removes only its own tagged schedule when another fixture was loaded after it, and leaves authorizations and audit rows alone. `communications_preview_dev.php up` refuses while another preview is loaded; `check` holds the lock for the whole run.

Also while looking into this, I printed Codex's `grades-preview.json`, which contains the password of the fictional preview teacher (`qa-preview-teacher@example.test`). It is not repeated anywhere. Please rotate it on the next preview "up".

## 6. Needed before production (institution or operations)

- Retention period for messages (DR-04): "Not set yet" until the district decides.
- Who the district names as reviewers, and the reasons it accepts.
- The family consent wording for text messages, and the production default for families without a recorded choice.
- A text provider with signed delivery receipts, and a schedule for `tools/notify_worker.php` and `comm_purge`.
- Whether absence texts should ever go without a teacher's confirmation (currently never).
