# Baltimore Schools 2.0 product design foundation

**Status:** For owner review. Principal Dashboard and Teacher Attendance are approved pilots. Baltimore Schools 2.0 is the working name under D-002. The inventory describes source-backed behavior and planned work. Authenticated operation remains unverified.

**Evidence key:** [V] source-backed · [A] assumption to confirm · [R] runtime verification required · [P] proposed · [Approved] owner decision. [Shared instructions](../../AGENTS.md) · [Decisions](../engineering/DECISIONS.md) · [Task board](../engineering/TASKS.md)

## Vision and objectives

Give each school community member a clear place to complete daily work or understand progress. The principal should be able to interpret school attendance and know where to look next. The teacher should be able to mark the correct roster and tell whether changes saved. Students and families should be able to find current academic information in the correct context. Administrators should be able to distinguish school management from account administration.

Measure the pilots with fictional scenarios using task completion, selection mistakes, ability to explain status, and keyboard and mobile completion. Record the synthetic baseline before setting improvement targets. Keep established business behavior and routes where feasible under D-001 and D-003.

## Roles and navigation

Use a shared shell with a top bar, role menu, page title and explicit context. On wide layouts use a navigation rail with visible labels. On narrow layouts use a labelled drawer with an obvious close action and focus return. Group directory pages under People and keep routine working destinations near the top. Use account navigation for Profile and Sign out. Server data and permissions determine which links and controls appear. Proposed menus below leave capability-dependent destinations pending.

| Role | Responsibility and user need | Proposed primary navigation and persistent context |
|---|---|---|
| Principal | Monitor school operations and review attendance, people and schedules. Approve parent-child links under D-004. Needs interpretable school metrics and clear scope. | Overview · Attendance · People (Students, Teachers, Parents) · Schedule · Analytics when scoped. School and reporting window. |
| Teacher | Mark class attendance, record grades and consult roster and timetable. Needs quick selection, efficient entry and a clear save outcome. | Overview · Attendance · Grades · Assignments · Roster · Schedule · Messages when ready. Date, class and period as relevant. |
| Student | Check assignments, grades, attendance and enrolled courses. Needs current academic context and an understandable due date and status. | Overview · Assignments · Grades · Attendance · Courses · Schedule when verified. Course and time range where relevant. |
| Parent | Review a linked child's progress and attendance. Needs confidence about which child is selected and whether school approval is pending. | Overview · Attendance · Grades · Assignments · Schedule when verified. Active child on child-scoped pages. |
| Administrator | Maintain schools and accounts within approved scope. Needs clear role assignment and confidence about the scope of changes. | Overview · Schools · Accounts. Show school or district scope once authority is defined. |

## Screen inventory

Routes are relative to `portal/` unless shown otherwise. P0 is approved pilot scope. P1 and P2 are proposed design sequence. “Hold” requires readiness or a product decision. Sign out is a common action in each portal. Handler endpoints and shared includes are implementation interfaces rather than screen inventory entries.

| Surface | Screens | Evidence and priority |
|---|---|---|
| Public and shared account access | Public landing (`/index.html`), sign-in and role-labelled variants (`index.php`), parent registration (`parent_register.php`), student enrollment (`student_enroll.php`), OTP dialog and standalone verification (`verify_otp.php`), email verification arrival (`verify_email.php`) | [V/R] P1. Recovery is a stub. Pending approval, declined or needs-help, session expiry and access denied are required design states where relevant to approved policy, with copy and contracts pending. Hold the orphaned `public/` template pages and newsletter submission until their purpose is confirmed. |
| Principal | Overview (`index.php`); Students, Teachers and Parents lists with details and edit states (`students.php`, `teachers.php`, `parents.php`); Schedule (`schedule.php`); Analytics (`analytics.php`); Attendance (`attendance.php`); Profile (`profile.php`); Sign out | [V/R] Overview P0. Directories, timetable, analytics, attendance and profile P2 pending scope and data contracts. Link review is [Approved] policy with P1 design dependency. Attendance detail/reporting and activity include partial behavior. |
| Principal, held | Communications (`communications.php`), Reports (`reports.php`), Administration (`administration.php`) | [V] Simulated actions or missing persistence. Hold pending ownership and feature approval. |
| Teacher | Overview (`index.php`); Attendance (`attendance.php`); Auto-absence (`auto_absence.php`); Grades (`grades.php`); Roster (`students.php`); Schedule (`schedule.php`); Assignments (`assignments.php`); Messages (`messages.php`); Reports (`reports.php`); Profile (`profile.php`); Sign out | [V/R] Attendance P0. Overview, Grades, Roster, Schedule and assignment reading P2. Automation is an attendance dependency, with its full management page held from the pilot. Messaging is partial. Reports/Profile contain sample behavior. Hold missing assignment authoring and SMS test utility. |
| Student | Overview, Grades, Attendance, Assignments, Courses, Schedule, Profile and Sign out (`index.php`, `grades.php`, `attendance.php`, `assignments.php`, `courses.php`, `schedule.php`, `profile.php`, `logout.php`) | [V/R] P1. Publish a timetable only after its source is verified. Current student timetable is generated. |
| Parent | Overview, Attendance, Grades, Assignments, Schedule, Messages, Documents, Profile and Sign out (`index.php`, `attendance.php`, `grades.php`, `assignments.php`, `schedule.php`, `messages.php`, `documents.php`, `profile.php`, `logout.php`) | [V/R] P1 for child-scoped academic views and pending-link state. Confirm schedule data and profile field behavior. Hold sample Messages/Documents and broken legacy `registration.php`. |
| Administrator | Overview (`index.php`, with `dashboard.php` also referenced by login), Accounts (`user.php`), Schools (`school.php`), Change password (`changepassword.php`), profile menu stub and Sign out | [V/R] P2. Confirm canonical dashboard entry, password flow, account actions and authority. |
| Administrator, legacy | Courses, Course of study, Department, Level, Programme type, Session, Textbook and Upload (`course.php`, `courseofstudy.php`, `department.php`, `level.php`, `programmetype.php`, `session.php`, `textbook.php`, `upload.php`) | [V] Hold under D-005. Confirm consumers and approved replacements before retirement. |

See [source-backed feature inventory](../audit/FEATURE_INVENTORY.md) and [route and navigation map](../audit/INFORMATION_ARCHITECTURE.md).

## Core journeys and functional requirements

| Journey | Requirement and status | Acceptance |
|---|---|---|
| Sign in and return to work | [V/R] A common sign-in routes users into their role. [P] Provide helpful, privacy-preserving failure and expiry states. | A valid synthetic account reaches its expected portal. A wrong role cannot open a restricted route. On expiry, give a clear way to sign in again. Agree on return and draft behavior with Claude. |
| Find school priorities | [Approved] Principal Dashboard pilot. [P] Present school, reporting period, attendance summary and trend. Link to an attendance view only when it is scoped and available. | A principal can identify the school, dates, metric denominator and reporting coverage. Zero, partial data, unavailable data and errors look and read differently. |
| Mark a class | [Approved] Teacher Attendance pilot. [V/R] Existing class/period roster and save path. [P] Visibly scope each save, surface unsaved changes and preserve edits after recoverable failures. | A teacher can mark the correct roster by keyboard and touch. Switching context with edits requires an explicit decision. Retries avoid duplicate records or duplicate notifications under the agreed engineering contract. |
| Check academic progress | [V/R] Teacher grade entry and student and parent reader views. [P] Align course, date and grade labels and explain missing or ungraded work. | A synthetic grade appears for the intended student and approved linked parent only. Assignment creation and roster provisioning remain separate backlog candidates. |
| Register and link a child | [V/R] Parent/student registration and OTP paths. [Approved] D-004 principal approval for parent-child links. [P] Principal review queue and parent pending/declined/support states, with final UI and wording pending. | Pending or declined requests expose no child records. An approved request enables precisely the authorized child context. Duplicate decisions are safe and generic error copy avoids disclosing record existence. |
| Manage people and timetables | [V/R] Principal directories and schedule operations and admin account/school views. [P] Clarify scope and outcomes. | Users can confirm which school and record will change. Validation, conflicts and unavailable operations produce accurate feedback. Published schedules use the agreed authoritative source. |

## Pilot requirements and acceptance

| Area | Requirements | Acceptance evidence |
|---|---|---|
| Principal Dashboard | Keep scope and time visible. Order attendance KPI, trend, and attendance-follow-up summary by usefulness. Define each metric and display its freshness or coverage where known. Exclude simulated controls. | In the fictional fixture, identify the lowest day and explain the weekly denominator correctly. Keyboard access reaches available links. The same values exist in an accessible table or summary. Cross-school and missing-data scenarios pass using approved synthetic fixtures. |
| Teacher Attendance | Order context selection, roster, status controls and save feedback. Distinguish present, absent, late and unmarked. Expose automated marking provenance when supported. Cover loading, no roster, dirty, saving, saved, recoverable error, stale, and expiry. Treat partial success as conditional on the agreed API. | Complete synthetic marking by keyboard and narrow-screen touch. Existing auto-marked rows follow approved override rules. Save failures preserve recoverable changes. Success accurately reports persistence, and notification outcome is separate. Validate duplicate prevention, unauthorized roster access and outbound interception with Claude. |

## Responsive, accessibility and design-system requirements

- Verify 320, 390, 768, 1024 and 1440 CSS px, plus 400% zoom and keyboard-only use. Reflow filters and cards. Contain necessary two-dimensional scrolling within the roster or chart region. Keep scope and save controls visible without obscuring focus.
- Target WCAG 2.2 AA. Use landmarks, skip navigation, programmatic names, native controls, visible focus, meaningful text for statuses and summaries for charts. Test normal text at 4.5:1 and essential control indicators at 3:1. Support reduced motion and explain errors inline and through accessible status messages. Confirm assistive-technology outcomes on the implemented screens.
- Define primitive, semantic and component tokens in Figma with a documented mapping to CSS custom properties. Prioritize shell, page header, button, field, status label, roster table, metric card, chart summary and feedback pattern. Specify anatomy, state, responsive behavior, keyboard operation and content rules. Keep visual direction separate from behavior and permissions.
- Compare implementation with approved frame versions using matching synthetic fixtures, fonts, viewports and states. Record expected and observed outcomes and classify each discrepancy as an implementation fix or an approval question. [Accessibility criteria](ACCESSIBILITY_AUDIT.md) · [Components](COMPONENT_INVENTORY.md) · [Handoff](FIGMA_HANDOFF_WORKFLOW.md)

## Engineering dependencies and open decisions

| Dependency | Design impact |
|---|---|
| T-E-01/03/07/08 and approved synthetic environment | Isolation, notification suppression and fixtures precede authenticated Playwright work. Record a baseline before migrating working flows. |
| T-E-12 and D-004 | Obtain parent request states and scope for T-D-04. D-012 and D-013 are proposed implementation details in the decision log. |
| T-E-15 and school scoping | Align session expiry, authorization, CSRF failure recovery and safe errors. Claude verifies school and teacher scope. |
| Reconciled schema and pilot contract | Confirm metric definitions, reporting window, timezone and freshness, roster key, allowed statuses, manual/automatic precedence, save outcomes and notification states. |
| T-E-30/31 and design handoff | Owner-approved Figma versions precede token/partial implementation. Codex supplies visual QA after synthetic validation. |

Owner decisions still needed are official name and brand assets, visual direction, principal/admin authority, attendance and notification policy, supported reporting and timetable definitions, and first-release scope for recovery, communications, reports and remaining placeholder features. Principal approval for linking is settled. Support copy and review workflow details remain open. [Engineering batch](../engineering/IMPLEMENTATION_BATCH_01.md) · [Visual briefs and comparison fixture](VISUAL_DIRECTION_BRIEFS.md)
