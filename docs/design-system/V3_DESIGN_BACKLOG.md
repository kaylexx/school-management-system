# Version 3.0 Design Backlog

**Date:** 2026-12-14. **Owner:** Claude.

Nothing here is part of Version 2.0, and nothing here is approved or started. Work that Version 2.0 still needs is in the [implementation backlog](IMPLEMENTATION_BACKLOG.md), not here. The list keeps good ideas out of the current build.

**Start Version 3.0 from evidence:** what people use, where they stop, what they ask the school office, accessibility tests and interviews with staff and families. An idea without that evidence stays in this list.

## Functions

| ID | Idea | Needs first |
|---|---|---|
| V3-01 | Student messages | Safeguarding rules (DR-20) |
| V3-02 | Online password recovery for families | Identity rule (DR-21) |
| V3-03 | Documents for families | File security, DR-24 |
| V3-04 | Downloads of reports and lists | Rules for files that leave the system |
| V3-05 | A teacher asks for a correction of a final mark | DR-18 and proof that it happens often |
| V3-06 | Textbooks, departments and program types for administrators | A screen that uses the data. Today nothing does. |
| V3-07 | Enter many classes or subjects from a file | Number of schools that use the system |

## Portals

| ID | Idea | Note |
|---|---|---|
| V3-10 | Choose which cards a dashboard shows | Only if people ask for it |
| V3-11 | Compare terms or years | Needs at least two complete years of data |
| V3-12 | Saved filters in long lists | Check how often filters are repeated |
| V3-13 | Quick search across the portal | Must respect every access rule |
| V3-14 | Other ways to navigate, for example a bottom bar on phones | Test against the current menu first |
| V3-15 | Dark mode | All color roles exist as variables, so it is possible. It needs a new contrast check. |
| V3-16 | Compact tables as a personal setting | Compact density exists for desktop (CR-05) |
| V3-17 | Short transitions and small animations, for example after saving | Must be off with reduced motion |

## Public website

| ID | Idea | Note |
|---|---|---|
| V3-20 | News and dates | Needs an editor and a person who keeps it current |
| V3-21 | More languages | DR-23. Check layouts with longer words. |
| V3-22 | Contact form | DR-22 |
| V3-23 | A page for each school | Needs real content |
| V3-24 | A short film or a tour with real screens | After the portals are live |
| V3-25 | Quotes from families or staff | Only real ones, with permission |

## Design system

| ID | Item | Source |
|---|---|---|
| V3-30 | Page title 36/44, sidebar 240, desktop margin 24, one shadow color | CR-01 to CR-04, deferred in D-032 |
| V3-31 | Give the selected sidebar item a named text style | Audit: the weight is right, but the style is not linked |
| V3-32 | Move the public website parts into the library, and remove "(proposed)" from their names | After they are built once |
| V3-33 | Remove the old BS2 V1 and exploration variables | Only after a check that nothing uses them |
| V3-34 | Draw the portal screens at 1280 and 768, and make clickable prototypes | Only if building shows that the templates are not enough |

## Small differences in the previews

These do not stop Version 2.0. Correct them when the file is open anyway.

| ID | Difference | Source |
|---|---|---|
| V3-40 | Principal: count next to coverage, day names in the table and the Retry label have a slightly different weight or size | QA P2-6 |
| V3-41 | Principal: table columns are up to 10 px wider than in the design | QA P3-5 |
| V3-42 | Attendance: position of the toolbar buttons on desktop | QA T2-3. Icons and fields are corrected with the screen (IB-04). |
