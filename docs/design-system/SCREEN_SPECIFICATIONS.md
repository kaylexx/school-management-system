# Screen Specifications: Version 2.0

**Date:** 2026-12-14. Exported from the notes beside each screen in Figma, so that building does not depend on reading them there. **Status:** approved and frozen (D-037).

Read this with the [final handoff](V2_FINAL_HANDOFF.md), which has the rules for all screens, the build order and the status of each screen.

**The status words in the tables below are from the design notes.** "Exists", "Works today" and "Page exists" describe the old code when each note was written, partly before Codex closed several old pages. "Proposed" means that nothing is built; the design itself is approved. For what is open, built or tested, use the [implementation matrix](V2_FINAL_HANDOFF.md#implementation-matrix).

## Where newer rules replace a note

| Screen | Note | Use instead |
|---|---|---|
| P-03 | "The teacher corrects it in Take attendance" | After the final save only a verified principal can correct a mark, with a reason. Whether teachers can ask for a correction is open (DR-18). |
| T-03 | Automatic absence and a message to families | Closed. Build nothing before DR-05 and DR-07 are decided. |
| P-02, P-10, T-04, S-02, F-03 | Grading scale, G-1 | DR-02 |
| A-01 | Reference data stays out of the menu | School years, Grades and classes, and Subjects are approved as A-05 to A-07. They appear in the menu when they are built. |
| P-04, P-10 | Shared rooms | DR-08 |
| A-07 | Only the administrator chooses the teacher | Open: DR-10 |
| P-05, T-08, F-07 | Message history and who reads messages | DR-03 and DR-04 |

In dialogs and states, the parts are in reading order: title, text, fields with example values, then buttons. All names and values are made up.

## Principal

### P-01 Dashboard

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=116-8197) · principal/index.php · visual baseline: Principal Dashboard Refined V2

Same layout, words and colours as the approved screen. New: the approved navigation groups and library components. For 1280 and 768, follow the approved frames on the Phase 6 page.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Change the reporting period | All figures on the page change together. The period stays in the page address. | Needs Codex: C-01 to C-03 |
| View attendance | Opens Attendance with the same period. | Exists |
| Choose a day in the table | Opens Attendance for that day. | Proposed |
| Account menu | Profile and Sign out. | Profile fails today (CD-01) |

**States**

- **Loading attendance**: Fetching attendance for the selected reporting period.
- **No recorded attendance**: There are no recorded marks for the selected period.
- **Attendance unavailable**: Reporting data is unavailable for the selected school and period. · Try again
- **You cannot open this page**: It may not exist, or your account may not have access. · Go to dashboard

**Accessibility**

Page title first, then one h2 for each card. The chart is a figure; the table gives the same numbers. A missing mark is never shown as 0.

### P-02 Analytics

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-30124) · principal/analytics.php

Grades for the whole school. Rank and risk level from the current page are left out until the rules behind them are agreed. Attendance has its own page.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Choose grade, class or subject | Every figure and the note under the filters change. | Exists |
| Open a subject | Shows its classes with the same columns. | Proposed |
| See all 9 students | Opens Students, filtered to an average below 70%. | Proposed. No average filter yet |
| Grading scale | Read only. Letters and limits come from the approved scale. | Needs Codex: G-1 |

**States**

- **Loading grades**: Counting scores for the selected classes.
- **No grades for this choice**: Choose another class or subject. · Clear filters
- **Analytics not available**: We could not load the grades. Try again in a few minutes. · Try again
- **Too few students to show a chart**: The distribution is hidden for fewer than 5 students, so nobody can be recognised.

**Accessibility**

Each bar has its label, count and share as text. The diagnostics strip and the external chart script of the current page are not part of the design (BL-04).

### P-03 Attendance

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=116-11373) · principal/attendance.php and principal/attendance_reporting.php

Read only. Teachers mark attendance; the principal reviews it and finds lessons that were not recorded.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Change period, grade or class | Everything on the page follows. The choice stays in the address. | Period exists. Grade and class: needs Codex |
| Open a class | Lessons of the class, then the marks of one lesson. Read only. | Says “coming soon” today |
| Open a student | Attendance tab of the student record. | Proposed |
| Correct a mark | Not here. The teacher corrects it in Take attendance. | Rule to confirm: C-07 |

**States**

- **Loading attendance**: Fetching marks for the selected period.
- **No recorded attendance**: Nobody has marked attendance in this period.
- **Attendance unavailable**: We could not load the report. Try again in a few minutes. · Try again
- **You cannot open this page**: You can only see the schools you are responsible for. · Go to dashboard

**Accessibility**

Rates always come with the two numbers behind them. Not recorded is a word and an icon, not only a colour.

### P-04 Schedule

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-3599) · principal/schedule.php

One timetable at a time: a teacher, a class or a room. Adding a lesson checks teacher, class and room before saving.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Switch Teacher, Class or Room | Shows that timetable. The choice stays in the address. | Exists as filters |
| Add lesson | Opens the panel. A clash is refused with the reason, unless shared use of the room is allowed. | Exists. Clash check: S-3 |
| Open a lesson | Same panel, with Change and Remove. | Exists |
| Allow a shared room | Only for people with scheduling permission. Needs a reason and is recorded. | Proposed. Policy to confirm |
| Students in a lesson | Follows the class. No separate assigning here. | Not working today (UD-01) |

**States**

- **Loading timetable**: Fetching lessons for Alex Rivera.
- **No lessons yet**: Add the first lesson for this teacher.
- **Timetable not available**: We could not load the lessons. Try again in a few minutes. · Try again
- **Lesson not saved**: Alex Rivera already teaches Class 7B in Period 2 on Monday. Choose another period.

**Dialogs and panels**

- **Add lesson**: Subject · Science · Teacher · Alex Rivera · Class · Class 8C · 29 students · Day · Wednesday · Period · Period 5 · Room · Lab 2 · 30 places · Lab 2 is already in use · Science, Class 8A, at the same time. · Cancel · Add lesson
- **Allow a shared room?**: Lab 2, Wednesday, Period 5 · 57 students, 30 places · Proposed · Only people with scheduling permission see this step. · Reason · For example: joint lab day · Your name, the time and the reason are recorded. · Choose another room · Allow shared use

**Accessibility**

The week is a real table with row and column headers. On phones the same lessons are a list by day. A clash is announced when the panel has checked the room.

### P-05 Communications

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-5052) · principal/communications.php

Messages from the school to families. Nothing is sent before the review step, and the page never reports a success that the server did not confirm.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Choose who receives it | All families, one grade, one class, or chosen families. The count updates. | Exists. Counts are always 0 today (UD-06) |
| Review message | Shows the text, the number of families and who is left out. | Proposed |
| Send | Button shows progress. The result lists Sent, Not sent and No phone number. | Needs Codex: M-3, M-5 |
| Open a sent message | Text, date, sender and the result for each family. | Needs Codex: no history yet |
| Private message to a student | Not offered. Outside the first release. | Release policy |

**States**

- **Loading messages**: Fetching sent messages.
- **No messages sent yet**: Messages you send appear here with their result.
- **Sent messages not available**: We could not load the list. You can still write a message. · Try again
- **Sent to 23 of 25 families**: 2 messages were not sent. You can try those again.

**Dialogs and panels**

- **Review message**: Families of Class 7B · Families · 25 · No phone number · 3, not included · Length · 1 text message · Class 7B visits the harbor museum on Friday 18 December. Please return the signed form by Wednesday. · Keep editing · Send to 25 families
- **Send to all families?**: 104 families get this message. A text message cannot be taken back. · Keep editing · Send to 104 families

**Accessibility**

After sending, focus moves to the result. The counter is announced at 140 and 160 characters, not on every key.

### P-06 Reports

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-13190) · principal/reports.php

Choose a report, set the period, read it on the page. Downloads and scheduled emails stay hidden until they really work.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Choose a report and period | The form keeps its values. Show report builds it on the same page. | Exists as a form |
| Show report | Table with totals and what is left out. | Needs Codex: “View all reports” says “coming soon” |
| Print | A plain print layout: title, period, table. No sidebar. | Proposed |
| Download Excel or CSV | Hidden until it works. | Proposed. Needs Codex |
| Email a report every week | Hidden. It would send personal data by email. | Product and privacy decision |

**States**

- **Making the report**: This can take up to 10 seconds.
- **Nothing in this period**: Choose other dates or another class. · Clear filters
- **Report not available**: We could not make the report. Your choices are still here. · Try again
- **The end date is before the start date**: Change one of the two dates.

**Accessibility**

After Show report, focus moves to the report title. The table has a caption with the period.

### P-07 Students

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-31560) · principal/students.php (closed) and student_directory.php (names and IDs only)

The list, one student’s record, and adding a student. Today only the read-only list of names and IDs is open; the other columns need Codex.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Search or filter | By name, student ID, grade or class. The result count updates. | Name and ID list exists. Filters: needs Codex |
| Open a student | Record with Summary, Attendance, Grades and Family. | Closed today (B1-09) |
| Add student | Panel with the fields below. The class list depends on the grade. | Code exists, closed for now |
| Change class | Asks from which date. Old attendance stays with the old class. | Needs Codex: UD-01 |
| Delete a student | Not offered. Use Not enrolled any more. | Deleting is off on purpose |
| Performance label | Left out. The rule behind it is not agreed. | Product decision |

**States**

- **Loading students**: Fetching the list for your school.
- **No students yet**: Add the first student, or ask the district office to import a list.
- **No student matches**: Check the spelling or clear the filters. · Clear filters
- **Student list not available**: We could not load the list. Try again in a few minutes. · Try again
- **You cannot open this student**: The record may not exist, or it belongs to another school. · Go to dashboard
- **Avery Quinn was added to Class 7B**: The family can now ask for a link with student ID S-20418.

**Dialogs and panels**

- **Add student**: First name · Avery · Last name · Quinn · Email · name@example.test · Used to sign in to the student portal. · Grade · Grade 7 · Class · Class 7B · School year · 2026–27 · Phone number (optional) · 555-0100 · Cancel · Add student
- **Move Avery to Class 7A?**: From Monday 14 December. Attendance and grades so far stay with Class 7B. · Keep Class 7B · Move to 7A

**Accessibility**

The student name is the row header and the link. Each View link includes the name. Closing the panel returns focus to Add student.

### P-08 Teachers

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-11627) · principal/teachers.php (closed) · staff accounts are open

Who teaches what, and how many students. Accounts are created by invitation; the school never sets a teacher’s password.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Search or filter | By name, employee ID, subject or account status. | Closed today (B1-09) |
| Invite teacher | Sends an invitation. The teacher chooses a password. | Activation exists. Invite from here: needs Codex |
| Help with sign-in | Starts the assisted recovery. The teacher gets a code. | Exists (Batch 01B) |
| Turn off account | Stops signing in. Lessons must move to another teacher first. | Needs Codex |
| Performance label | Left out. There is no agreed rule for judging a teacher. | Product decision |

**States**

- **Loading teachers**: Fetching staff for your school.
- **No teachers yet**: Invite the first teacher.
- **Teacher list not available**: This page is closed while access is being checked. · Try again
- **Invitation made for Priya Anand**: Test environment: the email is simulated. No email was sent.

**Dialogs and panels**

- **Invite teacher**: First name · Priya · Last name · Anand · Email address · priya.anand@example.test · The invitation goes to this address. · Subject · Art · Employee ID · T-1063 · Cancel · Send invitation
- **Turn off this account?**: Alex Rivera can no longer sign in. 15 lessons a week still need a teacher. · Keep account · Turn off account

**Accessibility**

Account status is always a word. The destructive button is last in the reading order, never first in focus.

### P-09 Parents

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-13935) · principal/parents.php (closed until family links can be checked, B1-12)

Family accounts, and requests to be linked to a child. No parent sees any information about a child before the school approves the link.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Review a request | Shows what the parent wrote beside the enrolment record. | Proposed. Approval by the principal is decided (D-004) |
| Approve | The parent sees this child only, from now on. | Needs Codex: B1-12 |
| Decline | Needs a reason for the record. The parent is told to call the school, not the reason. | Proposed |
| Remove a link | Stops access at once. The record of who and when stays. | Proposed |
| Message a family | Opens Communications with this family chosen. | Proposed |

**States**

- **Loading requests**: Fetching family links for your school.
- **No requests waiting**: New requests appear here when a parent registers.
- **Family links not available**: Nothing has changed. Try again in a few minutes. · Try again
- **Request already decided**: Another person approved it at 2:05 PM. The list is up to date now.

**Dialogs and panels**

- **Review request**: Lee Rowan asks for access to Casey Rowan · They say they are · Parent · Student ID given · S-20424 · matches · Name on enrolment record · Lee Rowan · matches · Phone on record · 555-0147 · different · One detail is different · Call the number on the enrolment record before you approve. · Decline · Approve link
- **Decline request?**: Lee Rowan will not see any information · Reason, for the school record only · Could not confirm the relationship · Keep request · Decline request

**Accessibility**

Matches and differences are written as words. Approve is never chosen in advance.

### P-10 Administration

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-15877) · principal/administration.php · staff_account.php

What a principal may set for one school. Grading scales are set by the district or school administration and are read only here.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Invite staff | Same panel as Invite teacher, with a role. Only roles below your own. | Activation exists. Role check: Codex |
| Manage an account | Help with sign-in, or turn the account off. | Recovery exists. Turning off: needs Codex |
| Change a room | Places, and whether shared use is allowed. | Proposed |
| Grading scale | Read only. | Release policy: set centrally |
| Backup, security, system health | Left out. A principal does not manage the system. | Shown today without working functions |

**States**

- **Loading settings**: Fetching settings for your school.
- **Staff accounts not available**: We could not load the accounts. The other settings still work. · Try again
- **You cannot change this setting**: Ask the district administration if it needs to change. · Go to dashboard
- **Room saved**: Lab 2 now has 30 places.

**Dialogs and panels**

- **Manage account**: Priya Anand · Teacher · Status · Invited 8 December 2026 · Invitation ends · 15 December 2026 · Test environment · The email is simulated. No email is sent. · Cancel invitation · Send again
- **Turn off this account?**: Noor Haddad can no longer sign in. Records stay. · Keep account · Turn off account

**Accessibility**

Read-only facts say who can change them. Status is a word beside the icon.

### P-11 Your account

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=118-22953) · principal/profile.php (fails to load today, CD-01)

Opened from the account menu. Same layout as every other portal. Two-step sign-in, time zone and notification settings are left out until they are saved and used.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Save details | Checks each field, saves, and says Saved in the bar. | Needs Codex: CD-01 |
| Change password | Own button. Asks for the current password first. | Exists in code, not tested |
| Leave with changes | Asks to save or leave. | Proposed |
| Sign out | Goes to Sign in. | Exists |

**States**

- **Loading your account**: Fetching your details.
- **Your account is not available**: We could not load your details. Nothing was changed. · Try again
- **Password changed**: Use the new password the next time you sign in.
- **Current password is not correct**: Your password was not changed. Try again.

**Dialogs and panels**

- **Leave without saving?**: 1 change to the personal details will be lost. · Keep editing · Leave

**Accessibility**

Every field has a visible label and the right autocomplete value. Pasting a password is allowed.

## Teacher

### T-01 Overview

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=119-17305) · teacher/index.php

What needs doing now, then the day. The time on this screen is 9:50 on Friday, during Period 2.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Take attendance | Opens the current lesson. Outside lesson time: the next lesson. | Page exists. Opening the right lesson: needs Codex (C-05) |
| Open a lesson | Goes to Take attendance for that class and period. | Proposed |
| Open a message | Goes to the conversation. | Exists |
| Open an assignment | Goes to Grades with the class and assignment chosen. | Proposed |

**States**

- **Loading your day**: Fetching lessons, messages and grades.
- **No lessons today**: Your next lesson is on Monday at 8:00.
- **Messages not available**: The rest of the page still works. · Try again
- **You are signed out**: Sign in again to continue. · Sign in

**Accessibility**

The warning is the first thing after the page title. Now and Free are words, not only colours.

### T-02 Take attendance

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-13104) · teacher/attendance.php · visual baseline: approved Teacher Attendance

Mark a whole class quickly and save once. All 28 students are shown on desktop. The phone frame shows the first 6; the other 22 follow in the same card.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Choose class and period | Opens on the current lesson. Changing it with unsaved marks asks first. | Needs Codex: C-05, UD-02 |
| Mark one student | Present, Absent or Late. The row says Unsaved change. | Exists |
| Mark all present | Fills only the students without a mark. Marks already chosen stay. | Needs Codex: D-030 |
| Reset | Back to the last saved marks. Asks first. | Exists |
| Search students | Filters rows. Counts and saving still cover the whole class. | Exists |
| Save attendance | One save for the whole class. Either all marks are saved, or none. Students without a mark stay without one. Saving sends no message. | New one-step save built by Codex, in development only. Telling families about an absence: decision and Codex work open (T-E-38) |
| Auto-marked student | Read only until changing it works. | Override fails today (CD-03) |

**States**

- **Loading the class**: Fetching students and saved marks.
- **No students in this class**: Ask the school office to add students to Class 7B.
- **Class list not available**: Nothing has been changed. Try again in a few minutes. · Try again
- **You cannot open this class**: You can take attendance only for your own lessons. · Go to overview
- **Attendance saved**: 25 students at 9:52 AM. 3 still have no mark. No message was sent.
- **Attendance not saved**: Your marks are still on this page. Check the connection and save again.
- **Attendance was already taken**: Saved by Alex Rivera at 9:20 AM. Ask the principal to correct a mark.
- **Saving attendance**: Class 7B · Period 2 · Saving…
- **All changes saved**: Class 7B · Period 2 · Save attendance

**Dialogs and panels**

- **Leave without saving?**: 3 marks are not saved and will be lost. · Keep marking · Leave
- **Reset the marks?**: 3 unsaved marks go back to the last saved ones. · Keep marks · Reset marks

**Accessibility**

Each student is a radio group named after the student. The save bar never covers the focused row. Counts are announced after marking stops, not on every change.

### T-03 Auto-absence

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-16797) · teacher/auto_absence.php

Marks students absent who have no mark 10 minutes after a lesson started. The teacher always sees the names before anything is written.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Mark students absent | Shows the names in a dialog, then writes Absent with the note “marked automatically”. | Writing exists. The confirmation step: needs Codex |
| Run by the clock | Not shown. The page only runs when a teacher starts it. | Works by hand only |
| Correct an automatic mark | Will use Take attendance. | Fails today: CD-03 |
| Message to families | A text for each student marked absent, if a phone number is known. The dialog says how many. | Sending exists (simulated in test). Saying it first: needs Codex |

**States**

- **Checking your lessons**: Looking for students without a mark.
- **Every student has a mark**: There is nothing to do for this lesson.
- **Auto-absence not available**: No mark was changed. Take attendance by hand. · Try again
- **Too early for auto-absence**: Period 3 starts at 10:30. It is possible from 10:40.
- **3 students marked absent**: Class 7B, Period 2. Text to 2 families: simulated, not sent.
- **No student was marked**: The attendance could not be saved. Try again.

**Dialogs and panels**

- **Mark 3 students absent?**: Lior Maddox, Remy Duquesne and Vesper Holloway. 2 families get a text message. Remy has no phone number. · Cancel · Mark absent

**Accessibility**

The button says how many students it changes. The result is announced with the number of students.

### T-04 Grades

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-18157) · teacher/grades.php

Enter the scores of one class for one assignment and save once. The second pair of frames shows the results of that assignment.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Choose class, subject, assignment | The table appears when all three are chosen. | Exists |
| Enter a score | Points, 0 up to the maximum. The percentage and letter come back from the server. | Exists, one row at a time (G-3) |
| Save grades | One save for the class. Families get no message. | Saving the whole class: needs Codex (G-3) |
| Open Results | Average and groups for this assignment. | Proposed layout. Data exists |
| Letters | From the approved scale. Without one, percentage only. | Differs between pages today (G-1) |

**States**

- **Loading scores**: Fetching Class 7B and Homework 2.
- **No assignments in this class**: Create an assignment first.
- **Scores not available**: Nothing has been changed. Try again in a few minutes. · Try again
- **You cannot open this class**: You can grade only your own classes. · Go to overview
- **Grades saved**: 1 score for Homework 2 at 3:12 PM.
- **Grades not saved**: Your scores are still on this page. Save again.

**Dialogs and panels**

- **Leave without saving?**: 1 score is not saved and will be lost. · Keep editing · Leave

**Accessibility**

Each field is named after the student, the assignment and the maximum. The number keyboard opens on phones. An error is linked to its field and counted in the bar.

### T-05 Assignments

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-8566) · teacher/assignments.php

One list, sorted by what still needs grading. The current card and list views become one layout.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Create assignment | Panel with the fields below. | Form exists; saving fails today. Needs Codex (G-2) |
| Grade | Opens Grades with this class and assignment. | Exists |
| Edit | Same panel. The maximum score cannot change after grading starts. | Proposed |
| Filter by type | Homework, Quiz, Exam, Project, Challenge, Review. | Exists |
| View submissions | Left out. Students cannot hand in work online today. | Product decision |

**States**

- **Loading assignments**: Fetching your classes.
- **No assignments yet**: Create the first assignment for one of your classes.
- **No assignment matches**: Clear the filters to see all. · Clear filters
- **Assignments not available**: Try again in a few minutes. · Try again
- **Homework 3 was created**: Class 7A can see it now.
- **Assignment not created**: Your text is still here. Try again.

**Dialogs and panels**

- **Create assignment**: Title · Homework 3 · Type · Homework · Class · Class 7A · Due date · 18 December 2026 · Maximum points · 50 · Share of the term grade (optional) · 0 to 100 % · Leave empty to count all work equally. · Instructions · What should students do? · Cancel · Create assignment

**Accessibility**

Grade and Edit include the title for screen readers. Opening the panel moves focus to Title; closing returns it to the button.

### T-06 Roster

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-10675) · teacher/students.php

The students of this teacher, and one student’s record for this teacher’s own subject. The labels Excellent, At risk and Needs attention are left out until the rule behind them is agreed.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Search, class, sort | The list and the count change. | Search exists. Class filter: proposed |
| Open a student | Grades and attendance in this teacher’s subject. | Exists as three pop-ups; here one page |
| Message family | Opens Messages with this family chosen. | Form only: sends nothing today. Needs Codex |
| Call family | The phone number is a link on phones. | Exists |
| Performance label | Left out. | Product decision |

**States**

- **Loading students**: Fetching your classes.
- **No students in your classes**: Ask the school office to add students.
- **No student matches**: Check the spelling or clear the filters. · Clear filters
- **Roster not available**: Try again in a few minutes. · Try again
- **You cannot open this student**: You can see only students in your own classes. · Go to overview

**Accessibility**

The student name is the row header and the link to the record. No phone number is written out, not shown as an empty cell.

### T-07 Schedule

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-8364) · teacher/schedule.php

The week on a large screen, one day at a time on a phone.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Open a lesson | Shows class, room and number of students. Take attendance only for today. | Proposed |
| Choose a day (phone) | Opens on today. | Proposed |
| Previous or next week | Not offered. The timetable is the same every week. | Product fact |
| Change a lesson | Not offered. The principal sets the timetable. | Exists in Principal |

**States**

- **Loading your timetable**: Fetching lessons and rooms.
- **No lessons in your timetable**: Ask the principal if this is not right.
- **No lessons today**: Your next lesson is on Monday at 8:00.
- **Timetable not available**: Try again in a few minutes. · Try again

**Dialogs and panels**

- **Science, Class 7B**: Friday, Period 2 · 9:15–10:15 · Room · Room 114 · Students · 28 · Attendance · Not saved yet · Open roster · Take attendance

**Accessibility**

One real table with day and period headers. Now and No class are words.

### T-08 Messages

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-9371) · teacher/messages.php

Replies from families, one answer to each, and writing to the family of one student. Not an open chat.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Open a message | Marks it as read. On a phone it opens its own page. | Exists |
| Send response | One answer to this reply. The status comes from the server. | Exists |
| Write to a family | Panel: student, reason, text. One family at a time. | Form only: it says sent but sends nothing. Needs Codex |
| Sent messages | Left out until the history is real. | Sample data today (M-3) |
| Message templates | A choice of reason fills a first draft in the panel. | Exists |

**States**

- **Loading messages**: Fetching replies from families.
- **No messages yet**: Replies from families appear here.
- **Messages not available**: Try again in a few minutes. · Try again
- **Response simulated**: Test environment. Nothing was sent to Sam Quinn.
- **Response not sent**: Your text is still here. Try again.
- **No phone number for this family**: Remy Duquesne has no family phone number. Call the school office.

**Dialogs and panels**

- **Write to a family**: Student · Jordan Vale · Class 7B · Reason · Attendance · Message · Jordan was marked absent on Thursday in Period 4. Please tell us if this is not right. · Goes to Jo Vale. 86 of 160 characters. · Test environment · Messages are simulated. No SMS or email is sent. · Cancel · Send message

**Accessibility**

Unread uses weight and the word New. On phones, focus moves to the conversation title. New messages are announced politely and never move focus.

### T-09 Reports

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-10479) · teacher/reports.php

The same page pattern as Principal Reports, for this teacher’s classes only. Behaviour reports, PDF and Excel are left out until they exist.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Choose report, class, dates | The form keeps its values. | Form exists with fixed example classes. Needs Codex |
| Show report | Table with totals and what is left out. | Needs Codex: placeholder content today |
| Print | Plain layout without the sidebar. | Proposed |
| PDF and Excel buttons | Hidden until they work. | Not built |
| Behaviour report | Left out. No behaviour records exist. | Product decision |

**States**

- **Making the report**: This can take up to 10 seconds.
- **Nothing in this period**: Choose other dates or another class. · Clear filters
- **Report not available**: Your choices are still here. · Try again
- **The end date is before the start date**: Change one of the two dates.

**Accessibility**

After Show report, focus moves to the report title.

### T-10 Your account

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=120-12073) · teacher/profile.php

Opened from the account menu. Same layout as every other portal. Placeholder sections of the current page are left out.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Save details | Checks each field, saves, and says Saved in the bar. | Page has placeholder content. Needs Codex |
| Change password | Own button. Asks for the current password first. | Exists in code, not tested |
| Leave with changes | Asks to save or leave. | Proposed |
| Sign out | Goes to Sign in. | Exists |

**States**

- **Loading your account**: Fetching your details.
- **Your account is not available**: We could not load your details. Nothing was changed. · Try again
- **Password changed**: Use the new password the next time you sign in.
- **Current password is not correct**: Your password was not changed. Try again.

**Dialogs and panels**

- **Leave without saving?**: 1 change to the personal details will be lost. · Keep editing · Leave

**Accessibility**

Every field has a visible label and the right autocomplete value. Pasting a password is allowed.

## Student

### S-01 Overview

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-22584) · student/index.php

Today first, then work that is due. No messages: direct messages to students are outside the first release.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Open a lesson | Goes to the course page. | Proposed |
| Open a piece of work | Instructions and points in a panel. | Proposed |
| View all work | Goes to Assignments. | Exists |

**States**

- **Loading your day**: Fetching lessons and work.
- **No lessons today**: Your next lesson is on Monday at 8:00.
- **Grades not available**: The rest of the page still works. · Try again
- **You are signed out**: Sign in again to continue. · Sign in

**Accessibility**

Short words and full sentences. Due today is a word, not only a colour.

### S-02 Grades

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-23605) · student/grades.php

The student’s own work only. No rank and no comparison with the class.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Filter by subject or type | The list and the numbers follow. | Subject exists. Type: proposed |
| Open a piece of work | Shows the teacher’s comment, if there is one. | Comments exist in the list |
| Letters | From the approved scale. Without one, percentage only. | Needs Codex: G-1 |

**States**

- **Loading your grades**: Fetching graded work.
- **No grades yet**: Grades appear here when a teacher saves them.
- **No grades for this choice**: Choose another subject. · Clear filters
- **Grades not available**: Try again in a few minutes. · Try again

**Accessibility**

Percentage comes before the letter, and both are text.

### S-03 Attendance

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-25065) · student/attendance.php

Read only. Same layout as for parents.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Choose week or subject | Counts and lists follow. | Month and subject filters exist |
| Correct a mark | Not offered. Tell the teacher or the school office. | By design |

**States**

- **Loading attendance**: Fetching this week.
- **No lessons recorded yet**: Marks appear here after the first lesson.
- **No lessons for this choice**: Choose another week or subject. · Clear filters
- **Attendance not available**: Try again in a few minutes. · Try again

**Accessibility**

Status is a word with an icon. The month table has a caption.

### S-04 Assignments

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-26638) · student/assignments.php

All work in one list, with a status in words.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Filter | Subject and status: To do, Due today, Overdue, Waiting for a grade, Graded. | Exists |
| Open a piece of work | Instructions, points and due date in a panel. | Details exist in the list |
| Hand in work | Not offered online. Bring it to class. | Product decision |

**States**

- **Loading your work**: Fetching assignments.
- **Nothing to do**: New work appears here when a teacher creates it.
- **No work for this choice**: Clear the filters to see all. · Clear filters
- **Assignments not available**: Try again in a few minutes. · Try again

**Dialogs and panels**

- **Science project**: Subject · Science · Alex Rivera · Due · Today, 11 December 2026 · Points · 100 · Build a model that shows how a force moves an object. Bring it to class with one page that explains it.

**Accessibility**

The panel title is the name of the work. Closing returns focus to the row.

### S-05 Schedule

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-27685) · student/schedule.php (contains sample lessons today, S-1)

The class timetable, with teacher and room.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Choose a day (phone) | Opens on today. | Proposed |
| Open a lesson | Goes to the course page. | Proposed |
| Real lessons | The page must read the class timetable, not sample lessons. | Needs Codex: S-1 |

**States**

- **Loading your timetable**: Fetching lessons and rooms.
- **No lessons in your timetable**: Ask the school office if this is not right.
- **No lessons today**: Your next lesson is on Monday at 8:00.
- **Timetable not available**: Try again in a few minutes. · Try again

**Accessibility**

One real table with day and period headers. On phones the same lessons are a list by day.

### S-06 Courses

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-28605) · student/courses.php

All subjects of this year. The second pair shows one course.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Open a course | Own page with work, lessons and attendance. | Exists as a pop-up |
| Grade distribution of the class | Left out. It compares students. | Product decision |

**States**

- **Loading your courses**: Fetching this school year.
- **No courses yet**: Ask the school office if this is not right.
- **Courses not available**: Try again in a few minutes. · Try again
- **You cannot open this course**: It may belong to another class. · Go to overview

**Accessibility**

The course name is the row header and the link.

### S-07 Your account

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-30587) · student/profile.php

Opened from the account menu. Students can change their phone number and password. The school keeps the rest.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Save details | Saves the phone number. | Today names and email can be changed too. Read-only is proposed |
| Change password | Own button. | Exists |
| Family | Read only. Shows who can see the information. | Parent name exists. Status: proposed |

**States**

- **Loading your account**: Fetching your details.
- **Your account is not available**: We could not load your details. Nothing was changed. · Try again
- **Details saved**: Your changes are in use now.
- **Current password is not correct**: Your password was not changed. Try again.

**Dialogs and panels**

- **Leave without saving?**: 1 change will be lost. · Keep editing · Leave

**Accessibility**

Read-only fields stay readable and say who can change them.

## Parent

### F-01 Overview

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-12988) · parent/index.php

One child at a time. The third and fourth frames show the first visit, before the school has approved the link: no child information at all.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Choose a child | All pages follow the choice. With one child, the name is shown without a list. | Proposed (C-04) |
| Open grades, work or attendance | Goes to that page for the same child. | Exists |
| Ask for another child | Student ID and relationship. The school decides. | Requests are stored (D-013). Page: proposed |
| Cancel request | Asks first, then removes the request. | Proposed |
| Emergency contacts | Moved to Your account. | Exists on both pages today |

**States**

- **Loading Avery’s week**: Fetching lessons, marks and grades.
- **No child linked yet**: You can see information after the school approves your request.
- **Grades not available**: The rest of the page still works. · Try again
- **Your request was not approved**: Call the school office on 555-0100. They can tell you what is needed.

**Dialogs and panels**

- **Ask for another child**: The school checks every request · Student ID · For example S-20418 · On letters from the school · You are the child’s · Parent · Cancel · Send request
- **Cancel this request?**: The school will not decide on it. You can ask again later. · Keep request · Cancel request

**Accessibility**

The child’s name is in the page title, so it is read first. The request status is a word.

### F-02 Attendance

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-14844) · parent/attendance.php

Read only. Late and absent lessons first, because that is what families look for.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Choose child or week | Counts, lists and months follow. | Page exists. Choosing a week: proposed |
| Correct a mark | Not offered. Call the school. | By design |
| Reply to an absence text | By text message, outside the portal. | Exists (simulated in test) |

**States**

- **Loading attendance**: Fetching this week.
- **No lessons recorded yet**: Marks appear here after the first lesson.
- **No child linked yet**: You can see information after the school approves your request.
- **Attendance not available**: Try again in a few minutes. · Try again
- **You cannot see this child**: The school has not approved this link, or it has ended. · Go to overview

**Accessibility**

Status is a word with an icon. The month table has a caption.

### F-03 Grades

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-16479) · parent/grades.php

One child, no comparison with other students. Strongest subjects and Areas for improvement are left out: the rule behind them is not agreed.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Choose child or subject | The numbers and the list follow. | Exists |
| Open a piece of work | Shows the teacher’s comment, if there is one. | Proposed |
| Letters | From the approved scale. Without one, percentage only. | Needs Codex: G-1 |

**States**

- **Loading grades**: Fetching graded work.
- **No grades yet**: Grades appear here when a teacher saves them.
- **No child linked yet**: You can see information after the school approves your request.
- **Grades not available**: Try again in a few minutes. · Try again

**Accessibility**

Percentage comes before the letter, and both are text. Not graded is written out.

### F-04 Assignments

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=122-17944) · parent/assignments.php

What is due, what waits for a grade, what is graded. Read only.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Filter by subject or status | All work, Due soon, Waiting for a grade, Graded. | Exists |
| Open a piece of work | Instructions and points in a panel. | Proposed |
| Hand in work | Not offered online. | Product decision |

**States**

- **Loading assignments**: Fetching work for Avery.
- **No assignments yet**: Work appears here when a teacher creates it.
- **No work for this choice**: Clear the filters to see all. · Clear filters
- **No child linked yet**: You can see information after the school approves your request.
- **Assignments not available**: Try again in a few minutes. · Try again

**Dialogs and panels**

- **Science project**: Subject · Science · Alex Rivera · Due · 11 December 2026 · Points · 100 · Build a model that shows how a force moves an object. Bring it to class with one page that explains it.

**Accessibility**

Due today is a word, not only a colour. The date is always written out in the panel.

### F-05 Schedule

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-2699) · parent/schedule.php

The class timetable, with teacher and room.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Choose a day (phone) | Opens on today. | Proposed |
| Contact a teacher | Not offered here. Call the school office. | Messages are not available yet |

**States**

- **Loading the timetable**: Fetching lessons and rooms.
- **No lessons in the timetable**: The school has not added lessons for Class 7B yet.
- **No child linked yet**: You can see information after the school approves your request.
- **Timetable not available**: Try again in a few minutes. · Try again

**Accessibility**

One real table with day and period headers. On phones the same lessons are a list by day.

### F-06 Documents

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-4019) · parent/documents.php (sample documents only today)

First pair: what families see until real documents exist. Second pair: the proposed page.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Read the notice | No sample files are shown. | Change needed: today the page shows sample data |
| Download | Opens the file after an access check. | Proposed. Needs Codex |
| Upload a document | Left out. | Product and privacy decision |

**States**

- **Loading documents**: Fetching files for Avery.
- **No documents yet**: The school has not shared any files.
- **No child linked yet**: You can see information after the school approves your request.
- **Documents not available**: Try again in a few minutes. · Try again

**Accessibility**

Download links include the document name, the type and the size.

### F-07 Messages

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-4996) · parent/messages.php (sample messages only today)

First pair: what families see until messaging is approved. Second pair: the proposed page, only with authorized school staff and only about an approved child.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Read the notice | No sample messages are shown. | Change needed: today the page shows sample data |
| Send message | Goes to one authorized member of staff. | Proposed. Policy to confirm |
| Report a concern | Goes to the school, not to the teacher concerned. | Proposed. Policy to confirm |
| How long messages are kept | A setting that follows the approved privacy policy. | Policy to confirm |

**States**

- **Loading messages**: Fetching messages about Avery.
- **No messages yet**: Write to the school with the form above.
- **No child linked yet**: You can see information after the school approves your request.
- **Messages not available**: Call the school office on 555-0100. · Try again
- **Message not sent**: Your text is still here. Try again.

**Accessibility**

The text that says who can read the message is linked to the field.

### F-08 Your account

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-6173) · parent/profile.php

Opened from the account menu. Two-step sign-in is left out until it exists.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Save details | One save for details, address, contact and choices. | Exists, tested by Codex |
| Text message choices | Absence, grades, school news. | Choices exist. Whether sending follows them: Codex to confirm |
| Email and phone call choices | Daily summary and urgent calls are left out until they work. | On the page today. Codex to confirm |
| Ask for another child | Same dialog as on Overview. | Proposed |
| Change password | Own button. | Exists |

**States**

- **Loading your account**: Fetching your details.
- **Your account is not available**: We could not load your details. Nothing was changed. · Try again
- **Details saved**: Your changes are in use now.
- **Current password is not correct**: Your password was not changed. Try again.

**Dialogs and panels**

- **Leave without saving?**: 1 change will be lost. · Keep editing · Leave

**Accessibility**

Each choice is a checkbox with its full sentence as the label, because it is saved with the form. Every field has the right autocomplete value.

## Administrator

### A-01 Dashboard

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-7710) · admin/index.php

Schools and accounts only. Every number is counted from real records. An administrator does not see grades, attendance or messages.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Open an item | Goes to the school or the account. | Proposed |
| Counts | From the server, with one definition for each role. | Wrong today: one figure is fixed at 53% (BL-03) |
| Reference data | Sessions, departments, levels and courses stay out of the menu. | On hold (D-005) |

**States**

- **Loading the dashboard**: Counting schools and accounts.
- **Nothing needs attention**: All schools have a principal.
- **Counts not available**: Users and Schools still work. · Try again
- **You cannot open this page**: Only administrators can open it. · Go to dashboard

**Accessibility**

Each count says what it counts. A count that cannot be read says Not available, never 0.

### A-02 Users

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-8643) · admin/user.php · staff_account.php

One list for all accounts. Staff choose their own password from an invitation. Deleting becomes Turn off, so records stay.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Search or filter | By name, email, role or school. | List exists. Filters: proposed |
| Invite staff | Makes the account and an invitation. Nobody else learns the password. | Activation exists (Batch 01B). This form: needs Codex |
| Parents and students | Not created here. They register themselves or the school adds them. | Today’s form allows every role. Codex to confirm |
| Edit details | Name, phone, school. The role cannot change here. | Update exists |
| Turn off account | Asks first. Replaces Delete. | Proposed. Delete exists today |
| Help with sign-in | Staff use account recovery. Others ask the school office. | Exists for staff |

**States**

- **Loading users**: Fetching accounts.
- **No account matches**: Check the spelling or clear the filters. · Clear filters
- **User list not available**: Try again in a few minutes. · Try again
- **Invitation made for Priya Anand**: Test environment: the email is simulated. No email was sent.
- **This email address is already in use**: Open the existing account or use another address.
- **You cannot open this account**: It may not exist, or your account may not have access. · Go to dashboard

**Dialogs and panels**

- **Invite staff**: Role · Teacher · School · North Harbor Middle School · First name · Priya · Last name · Anand · Middle name (optional) · Email address · priya.anand@example.test · The invitation goes to this address. · Phone number · 555-0161 · Cancel · Send invitation
- **Turn off this account?**: Theo Marchetti can no longer sign in. Records stay. · Keep account · Turn off account

**Accessibility**

Open includes the name for screen readers. Account status is a word with an icon.

### A-03 Schools

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-11062) · admin/school.php

The schools, their principal and contact details. The second pair is a proposed page: the grading scale, set centrally and read only for principals.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Add school | Panel with the fields below. | Exists |
| Open a school | Same panel, with Save. | Exists as View and Update |
| Choose a principal | Only active principal accounts are listed. | Exists. Checking authority: Codex (school_authority) |
| Delete a school | Not offered while the school has accounts. | Delete exists today. Change proposed |
| Grading scale | Opened from a school. Draft, then approval. | Proposed. Policy to confirm (G-1) |

**States**

- **Loading schools**: Fetching the list.
- **No schools yet**: Add the first school.
- **School list not available**: Try again in a few minutes. · Try again
- **Old Mill High School was saved**: It still needs a principal.
- **School not saved**: A school with this name already exists.

**Dialogs and panels**

- **Add school**: School name · Old Mill High School · Principal (optional) · Choose · Address · 8 Mill Example Street · Phone number · 555-0120 · Fax (optional) · 555-0100 · Web address (optional) · https://school.example.test · Cancel · Add school

**Accessibility**

No principal is written out and has a status, so it is not only an empty cell.

### A-04 Change password

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-13247) · No working page. admin/changepassword.php holds an unrelated upload form

The one account page an administrator needs now. Opened from the account menu. The menu entry Profile goes nowhere today (BL-07).

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Change password | Asks for the current password, then saves. | Proposed. Needs Codex |
| Other devices | Signed out after the change. | Proposed. Needs Codex |
| Forgot password | Staff recovery on the sign-in page. | Exists for staff. Administrators: Codex to confirm |

**States**

- **Password changed**: Use the new password the next time you sign in.
- **Current password is not correct**: Your password was not changed. Try again.
- **The two new passwords are different**: Type the new password again.
- **Password not changed**: We could not save it. Your old password still works. · Try again

**Accessibility**

Pasting is allowed. autocomplete: current-password and new-password. The result is announced and focus moves to it.

### A-05 School years

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-2623) · Replaces admin/session.php

The school year, its terms and the days without lessons. Attendance, grades and the timetable all need these dates. Today the year is fixed text in the code.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Add school year | Panel with name, first day and last day. The new year starts as Planned. | Proposed. Needs Codex |
| Open a year | Shows terms and days without lessons. | Proposed. Needs Codex |
| Add a term or days | Panel. Dates must be inside the year. | Proposed. Needs Codex |
| Make current | Asks first. The old current year becomes Closed. | Proposed. Needs Codex |
| Delete a year | Only a Planned year without any records. | Proposed. Needs Codex |

**Specification**

| Topic | Rule |
|---|---|
| Purpose | One source for the school year, terms and school calendar. |
| Who can use it | Administrator only. Principals and teachers see the year, but cannot change it. |
| Data needed | Year: name, first day, last day, status. Term: name, first day, last day. Day entry: name, first day, last day. |
| Validation | Name is required and unique. The last day is after the first day. Years do not overlap. Terms do not overlap and stay inside the year. Exactly one year is current. |
| Permission limits | Does not open attendance, grades or any student record. Every change is written to the audit log. |
| Depends on | New tables for year, term and calendar. Link to calendar_ref in the verified attendance work (migration 022). Remove the fixed “2024-2025”. |

**States**

- **Loading school years**: Fetching the list.
- **No school year yet**: Add the first school year. Attendance and grades need it.
- **School years not available**: Nothing was changed. Try again in a few minutes. · Try again
- **2027–28 was added**: It is Planned until you make it current.
- **School year not saved**: These dates overlap with 2026–27. Choose a later first day.
- **You cannot open this page**: Only administrators can open it. · Go to dashboard

**Dialogs and panels**

- **Add school year**: Name · 2027–28 · For example 2027–28. · First day · 08/30/2027 · Last day · 06/09/2028 · Starts as Planned · Nothing changes for teachers until you make it current. · Cancel · Add school year
- **Add days without lessons**: Name · Spring break · First day · 09/14/2027 · Choose a day inside 2026–27. · Last day · 04/02/2027 · Cancel · Add days
- **Make 2027–28 the current year?**: 2026–27 will be closed. Teachers can read it, but they cannot change its attendance or grades. · Keep 2026–27 · Make current

**Accessibility**

Dates are written in words in the list. Date fields accept typing and a date picker, and the format is in the label help. The status is a word with an icon.

### A-06 Grades and classes

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-5047) · Replaces admin/level.php

The grades and classes of each school. All four portals already read classes, but today no page can add one.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Add class | Panel with the fields below. | Proposed. Needs Codex |
| Open a class | Same panel, with Save and Archive. | Proposed. Needs Codex |
| Add grade | Panel with the grade name and its order. | Proposed. Needs Codex |
| Archive a class | Asks first. Replaces Delete. Records stay. | Proposed. Needs Codex |
| Student list | Not shown here. The principal sees the students. | Permission limit |

**Specification**

| Topic | Rule |
|---|---|
| Purpose | Keep the list of grades and classes that rosters, timetables and reports use. |
| Who can use it | Administrator only. Principals see the classes of their own school on their pages. |
| Data needed | Grade: name, order. Class: name, grade, school, school year, class teacher (optional), status. |
| Validation | Class name is required and unique in the same school and year. The class teacher must be an active teacher of that school. A class with students cannot be deleted, only archived. |
| Permission limits | Shows the number of students, not their names. Changing a class does not move students. |
| Depends on | classtable has no school, grade or year today. Codex must add these links first. classtable and gradetable hold the names now. |

**States**

- **Loading classes**: Fetching the list.
- **No classes in this school yet**: Add a grade first, then a class.
- **No class matches**: Check the name or clear the filters. · Clear filters
- **Class list not available**: Nothing was changed. Try again in a few minutes. · Try again
- **Class 8D was added**: The principal can now add students.
- **Class not saved**: North Harbor already has a class 8C in 2026–27.
- **You cannot open this page**: Only administrators can open it. · Go to dashboard

**Dialogs and panels**

- **Add class**: School · North Harbor Middle School · Grade · Grade 8 · Class name · 8D · School year · 2026–27 · Class teacher (optional) · Choose · Cancel · Add class
- **Add grade**: Grade name · Grade 9 · Place in the list · 4 · 1 is the lowest grade. · Cancel · Add grade
- **Archive class 8D?**: It will not be in lists for new work. Attendance and grades that are already saved stay. · Keep class · Archive class

**Accessibility**

The actions include the class name for screen readers, for example “Open class 7B”. Zero students is also written as “No students yet”.

### A-07 Subjects

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=140-6952) · Replaces admin/course.php

The subjects of each grade and who teaches them. Assignments, grades and timetables already read this list, but today no page can change it.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Add subject | Panel with the fields below. | Proposed. Needs Codex |
| Open a subject | Same panel, with Save and Archive. | Proposed. Needs Codex |
| Choose a teacher | Only active teachers of that school are listed. | Proposed. Who may do this: owner to confirm |
| Archive a subject | Asks first. Replaces Delete. Old grades stay. | Proposed. Needs Codex |

**Specification**

| Topic | Rule |
|---|---|
| Purpose | Keep the list of subjects for each grade, with the teacher who can mark attendance and grades. |
| Who can use it | Administrator only. Principals and teachers see subjects, but cannot change them here. |
| Data needed | Subject name, code, credits, grade, school, teacher (optional), status. |
| Validation | Name, code and grade are required. The code is unique in a school. Credits are from 0 to 10. The teacher is active and belongs to the school. |
| Permission limits | Choosing a teacher gives that person access to the subject’s attendance and grades. The panel says so, and the audit log keeps it. |
| Depends on | The subjects table has name, code, credits, grade and teacher. It needs a school link and a status. Codex must take access from reviewed assignments, not from this form alone. |

**States**

- **Loading subjects**: Fetching the list.
- **No subjects in this grade yet**: Add the first subject.
- **No subject matches**: Check the name or clear the filters. · Clear filters
- **Subject list not available**: Nothing was changed. Try again in a few minutes. · Try again
- **Geography was added**: It still needs a teacher.
- **Subject not saved**: The code GEO-7 is already in use in this school.
- **You cannot open this page**: Only administrators can open it. · Go to dashboard

**Dialogs and panels**

- **Add subject**: School · North Harbor Middle School · Subject name · Geography · Code · GEO-7 · Grade · Grade 7 · Credits · 0.5 · Teacher (optional) · Choose · The teacher gets access · The teacher you choose can mark attendance and grades for this subject. · Cancel · Add subject
- **Archive Geography?**: It will not be in lists for new work. Grades that are already saved stay. · Keep subject · Archive subject

**Accessibility**

“No teacher” is written out and the status says “Needs a teacher”. The table is a real table at 768 and up, and a list below.

## Sign-in and accounts

### U-01 Sign in

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-13900) · portal/login.php

One page for all five roles. The role decides which portal opens.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Sign in | Opens the portal of this account. | Exists |
| Wrong email or password | One message for both. The email stays, the password is cleared. | Codex to confirm (B1-10) |
| Forgot password? | Staff: recovery. Parents and students: the school office number. | Staff recovery exists |
| Remember me | Left out. Nothing reads the current checkbox. | Product decision |

**States**

- **You are signed out**: Sign in again to continue where you were.
- **Too many tries**: Wait 15 minutes, or call the school office.
- **This account is turned off**: Call the school office on 555-0100.
- **We cannot sign you in right now**: This is not about your password. Try again in a few minutes.

**Accessibility**

autocomplete: username and current-password. Pasting is allowed and the password can be shown. Focus moves to the error when signing in fails.

### U-02 Create a parent account

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-14238) · portal/parent_register.php · register_handler.php

Two parts on one page: who you are, and which child. The school checks every request before any child information is shown.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Create account | Checks the fields, makes the account and the request, then asks for the code. | Exists |
| Student ID not found | Same message as for a found one, so nobody can test student IDs. | Proposed. Needs Codex |
| Password length | 8 characters or more, the same as for staff. | The server accepts 6 today. Proposed change |
| Email already in use | Offers Sign in. The message goes by email, not on the page. | Codex to confirm |
| First visit | Parent Overview shows “Your request is with the school”. | Proposed (F-01) |

**States**

- **Check 2 fields**: Phone number and Password again.
- **Your request was received**: If the student ID is correct, the school will check it.
- **Account not created**: Your details are still here. Try again in a few minutes.

**Accessibility**

Each error is under its field and in a summary at the top. autocomplete: given-name, family-name, email, tel, new-password.

### U-03 Create a student account

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-14605) · portal/student_enroll.php

Only what the school needs to find the student. Medical information is never asked here: there is no rule for storing it.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Create account | Makes the account, then asks for the code. | Exists |
| School approval | The student waits until the school confirms the place. | Proposed. Placement rules: Codex (UD-01) |
| Medical information | Left out. | On the form today. Privacy decision |
| Address | Left out. The school already has it. | On the form today. Proposed change |

**States**

- **Check 1 field**: Parent phone number.
- **Your account is waiting for the school**: You can sign in after the school has confirmed your place.
- **Account not created**: Your details are still here. Try again in a few minutes.

**Accessibility**

Short labels and full sentences. Each error is under its field.

### U-04 Email confirmed

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-14980) · portal/verify_email.php

The page behind the link in the email. It has two results: confirmed, or the link no longer works.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Open the link | Confirms the address once. | Exists |
| Send a new code | Goes to Check your email. | Exists (resend) |
| Open the link again | Says the address is already confirmed. Not an error. | Proposed |

**States**

- **Already confirmed**: This address was confirmed before. Sign in to continue.
- **We cannot confirm it right now**: Try again in a few minutes. The link stays valid.

**Accessibility**

The result is the page title, so it is read first.

### U-05 Check your email

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15227) · portal/verify_otp.php · resend_otp.php

One field for the whole code, so pasting and screen readers work.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Confirm | Right code: Email confirmed. Wrong code: error under the field. | Exists |
| Send a new code | The button waits 60 seconds. The old code stops working. | Resend exists. Waiting time: Codex to confirm |
| Email address in the page address | Never. | Codex to confirm |

**States**

- **A new code is on its way**: The old code no longer works.
- **Too many wrong codes**: Ask for a new code.
- **We could not send a code**: Try again in a few minutes.

**Accessibility**

autocomplete=one-time-code, inputmode=numeric. The waiting time is announced once, not every second.

### U-06 Activate staff account

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15482) · portal/staff_activate.php

For principals, teachers and staff who got an invitation. They choose their own password.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Activate account | Checks the code, saves the password, then opens Sign in. | Exists (Batch 01B). Unstyled page today |
| New password again | A second field to avoid typing mistakes. | Proposed |
| Code from the link | Filled in by itself when the person opens the link. | Codex to confirm |

**States**

- **Your account is active**: Sign in with your email address and new password.
- **This invitation does not work**: It may be too old, used or cancelled. Ask your school for a new one.
- **Account not activated**: Try again in a few minutes. Your invitation stays valid.

**Accessibility**

One error text for too old, used and cancelled, so it does not reveal which.

### U-07 Staff account recovery

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=123-15703) · portal/staff_recover.php

Two steps, one task on each page. Today both forms are on one page.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Send a code | Always the same answer, so it does not reveal who has an account. | Exists |
| Set password | Saves the password, then opens Sign in. | Exists |
| Parents and students | Call the school office. | Online recovery for families: proposed, not designed |

**States**

- **Password changed**: Sign in with your new password.
- **This code does not work**: It may be wrong, used or too old. Ask for a new one.
- **Too many tries**: Wait a few minutes before you ask for another code.

**Accessibility**

Step 1 and step 2 have their own page titles. autocomplete: username, one-time-code, new-password.

## Public website

### W-01 Homepage

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-973) · Replaces index.html

Composition follows the Alteora Academy reference: photo hero, three solid cards over its edge, two-column About, dark band, half-page photo, portraits, full-width photo, questions and a photo call to action. Logo, colors, type, icons and buttons are from the Baltimore Schools library.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Links in the header | Move to a section. Help opens W-02. | Proposed |
| Sign in | Opens U-01. | Page exists |
| Get an account | Moves to the Accounts section. | Proposed |
| Choose who you are | Opens U-02, U-03 or U-06. No staff account can be created here. | Pages exist |
| Open a question | Shows one answer. Others stay as they are. | Proposed |
| Menu | Opens the mobile menu over the page. | Proposed |

**States**

- **No loading state**: The page is static. Photos have fixed sizes, so nothing moves while they load.
- **If a photo does not load**: The background is dark green, so the white text stays readable.
- **Sign-in is closed for maintenance**: Use the library System banner above the header. The rest of the website still works.

**Accessibility**

One h1. Each section has an h2. Add a “Skip to main content” link as the first stop. Photos have short alt text; the background photos are decoration. White text on photos always has the dark green layer behind it, at least 4.5:1. Animation is not used. The page works at 200% zoom and at 320 wide.

**Screen widths**

| Width | Behavior |
|---|---|
| 1440 | 12 columns, margin 80. Hero 720 high, heading 72/76. Three cards overlap the hero by 96. Photos in a row of 4. |
| 1280 | Margin 64, hero 680. Same layout. Text columns get narrower, not smaller. |
| 768 | Margin 32. Menu button replaces the links. Heading 44/52. Columns stack, text first, then photo. Photos 2 by 2. |
| 390 | Margin 16. Heading 36/40. The face stays at the top of the hero and the text is below it on dark green. All buttons are full width. |
| 320 | Same as 390 with one exception: the photo cards stay 2 by 2 and the caption can use two lines. No sideways scrolling. |

**Hover and focus**

| Part | Hover | Focus |
|---|---|---|
| Link or button | Underline on links. Buttons use the library hover colors. | Library focus ring on light. White 3 px outline on dark (Button on dark). |
| Account choice | Border becomes Border/Selected. The whole card is the target. | Library focus ring |
| Question | Background Surface/Hover when closed. | Library focus ring around the question row |

**Where account links go**

| Link | Approved screen | File today |
|---|---|---|
| Sign in | U-01 Sign in | portal/index.php |
| Parent or guardian | U-02 Create a parent account | portal/parent_register.php |
| Student | U-03 Create a student account | portal/student_enroll.php |
| School staff, Activate staff account | U-06 Activate staff account | portal/staff_activate.php |
| Reset staff password | U-07 Staff account recovery | portal/staff_recover.php |
| After an account is made | U-05 Check your email, then U-04 Email confirmed | verify_otp.php, verify_email.php |
| Parent or student forgot the password | W-02 Help: call the school office | No online recovery exists |

**What the website says, and what must be true first**

| Statement | Before publishing |
|---|---|
| Attendance for each lesson | Needs the new attendance work in production (migration 022) |
| Assignments and grades | Pages exist. Check them with real accounts before the website says it |
| Parent access after approval | Approval exists in the principal portal. Codex to verify the full path |
| Staff start with an invitation | Exists (Batch 01B) |
| Messages, reports, mobile app, SMS | Not on the website. They are not ready, so the website does not promise them |

**Temporary photos, made with AI for this design**

| Photo | Shows | Replace before production |
|---|---|---|
| hero | Student in a school hallway | Yes |
| about-tall, about-work | Teacher with students, students in a library | Yes |
| family | Parent and child with a laptop | Yes |
| role-principal, role-teacher, role-parent, role-student | Four portraits | Yes |
| campus | School building | Yes, with a real school |

### W-02 Help and contact

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-2781) · New page

Account help and contact on one page, sorted by who the person is. There is no contact form: a form would need a mailbox, spam protection and somebody who answers.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Reset staff password | Opens U-07. | Page exists |
| Get an account | Goes to Accounts on the homepage. | Proposed |
| Enter a code from an email | Opens U-05. | Page exists. Codex to confirm that it can be opened directly |
| Activate a staff account | Opens U-06. | Page exists |
| Phone and email | tel: and mailto: links. | Needs real details |

**States**

- **No loading state**: The page is static.
- **Contact details missing**: Leave a line out when the school has not given it. Do not show an example.

**Accessibility**

Phone and email are real links. The three cards are in reading order: parents, students, staff.

### W-03 Privacy notice

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-3243) · New page

Draft structure. The facts about the data come from the system. The rules come from the school and its lawyer.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Links in “On this page” | Move to that part. The browser address changes, so it can be shared. | Proposed |
| Lines in brackets | Missing decisions. They must not be on the published page. | Needs review |

**States**

- **No loading state**: The page is static text.
- **Not published yet**: Do not link the page in the footer until the text is approved.

**Accessibility**

One h1, then h2 for each part. Reading column is 720 wide at most. Links are underlined. At 1024 and wider the list stays on the left; below that it comes before the text.

### W-04 Terms of use

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-3549) · New page. U-02 asks parents to agree to it

Draft structure. The parent account page has a checkbox for these terms, so they must be published before registration opens.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Links in “On this page” | Move to that part. The browser address changes, so it can be shared. | Proposed |
| Lines in brackets | Missing decisions. They must not be on the published page. | Needs review |

**States**

- **No loading state**: The page is static text.
- **Not published yet**: Do not link the page in the footer until the text is approved.

**Accessibility**

One h1, then h2 for each part. Reading column is 720 wide at most. Links are underlined. At 1024 and wider the list stays on the left; below that it comes before the text.

### W-05 Accessibility information

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-3853) · New page

Says what the team aims for and how to report a problem. It does not say that the website meets a standard, because nobody has tested the finished website.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Links in “On this page” | Move to that part. The browser address changes, so it can be shared. | Proposed |
| Lines in brackets | Missing decisions. They must not be on the published page. | Needs review |

**States**

- **No loading state**: The page is static text.
- **Not published yet**: Do not link the page in the footer until the text is approved.

**Accessibility**

One h1, then h2 for each part. Reading column is 720 wide at most. Links are underlined. At 1024 and wider the list stays on the left; below that it comes before the text.

### W-06 Page not found

[Figma](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=144-4139) · public/404 template

For a wrong address on the public website. Inside the portals, the library state panel is used.

**What people can do**

| Action | What happens | Status |
|---|---|---|
| Go to the homepage | Opens W-01. | Proposed |
| Open Help | Opens W-02. | Proposed |

**States**

- **Server answer**: The server must send status 404, not 200.

**Accessibility**

The page title and the h1 say that the page was not found.
