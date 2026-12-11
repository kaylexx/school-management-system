# Design modernization plan

**Status:** Proposed for owner approval. Exploration will use fictional data after product direction is approved.

## One shell, five role-specific menus

Keep stable PHP URLs. Use a shared top bar for identity, context and account actions, plus a configurable primary navigation. Headings and filter states use the same vocabulary across portals. Group routes only when the group simplifies the role's work. Show links according to approved server-owned capabilities.

| Role | Proposed primary navigation | Context and default task |
|---|---|---|
| Teacher | Overview · Attendance · Grades · Assignments · Roster · Schedule · Messages when ready | Class and period are prominent. Provide one entry to attendance, with automation as a separately permissioned subview if approved. |
| Student | Overview · Assignments · Grades · Attendance · Courses · Schedule when verified | Show next due items, current course filters and attendance status. |
| Parent | Overview · Attendance · Grades · Assignments · Schedule when verified | Keep child context visible across child-specific views. Show a safe pending or no-linked-child state. Documents and messaging depend on feature approval. |
| Principal | Overview · Attendance · People · Schedule · Analytics when scoped | Group students, teachers and parents under People. Show school and date range. Add communications and reports when backed by approved behavior. |
| Administrator | Overview · Schools · Accounts · Configuration when defined | Show school scope and clarify district-wide versus school-specific permissions. Keep legacy modules outside primary navigation pending review. |

Use one shell partial plus role menu configuration, a page header with context and optional breadcrumbs for detail routes, and shared status, forms and table partials. Use native HTML controls and small JS modules. Keep the AdminLTE bundle isolated until its remaining routes migrate. Public pages and auth share identity and primitives with the portal and retain layouts suited to their own tasks.

## Design system and responsive strategy

- Define Figma primitives for palette, typography, spacing, radius, elevation and motion. Alias them to semantic roles such as surface, text, focus, action and status. Use component-level aliases when a component needs a distinct contract. Map approved names and values to CSS variables.
- Publish reusable components with default, hover, focus-visible, disabled, loading, selected and error states where applicable. Define dense and comfortable table spacing using the same anatomy. Role identity comes from labels and context.
- Start with a narrow-screen layout and grow based on available content width. Verify at 320, 390, 768, 1024 and 1440 CSS px. Use a drawer for narrow navigation, stack cards and filters deliberately, and keep table overflow within the table region. On narrow attendance screens, preserve student identity, marking controls and save visibility. Reflow charts with their accessible summaries.

## Pilot recommendation

| Pilot | Why it belongs first | Scope and exit criteria |
|---|---|---|
| Principal Dashboard | Best shared-shell and visual-direction test. Covers dense KPI cards, trends, school context and work queues. Static design can proceed with fictional aggregates. | Compare the three directions on the same content at desktop and mobile widths. Include zero, unavailable and loading states. Gate live parity on school scope and metric definitions. Exclude simulated report, communication and administration actions. |
| Teacher Attendance | Best interaction test. It connects daily roster selection, efficient row input, save feedback and downstream attendance views. | Prototype date/class/period, roster loading and empty, marking, unsaved changes, save success and failure, retry and session expiry. Include late, unmarked and an already auto-marked row with explicit rules. After environment approval, verify persistence, roster scope, manual/auto precedence, duplicate prevention, and notification interception using synthetic accounts. |

## Three directions to explore

| Direction | Visual proposal | What to evaluate |
|---|---|---|
| Civic editorial | Deep navy and ink on warm off-white, restrained gold accent, a serif display face with a sans-serif interface, and clear ruled section headers. | District credibility and public-to-portal continuity. Check that display typography leaves adequate room for metrics and actions. |
| Operational workspace | Cool slate surfaces, a deep teal action colour, compact sans-serif type, aligned numerals and crisp borders. | Fast roster entry, scanning and explicit status. Check reading comfort and touch spacing at smaller sizes. |
| Community-first | Warm neutral surfaces, deep plum accent, humanist sans-serif, generous spacing and softly rounded cards. | Clarity for families and students. Check that density scales down to an efficient staff view with the same tokens and components. |

Use identical fictional data, action labels and status semantics for all directions. Evaluate both pilot surfaces against readability, navigation clarity, keyboard/focus visibility, compact data display and perceived institutional fit. Final palette, type and imagery depend on owner approval.

## Prioritized screen inventory and roadmap

| Phase | Screens and states | Exit and handoff |
|---|---|---|
| 0 · Decisions and parallel engineering | No screens. Confirm brand, role boundaries, pilot scope and policy assumptions. Claude isolates the environment, reconciles schema and establishes access rules. | Owner approves discovery and pilot scope. Maintain open decisions and state contracts in the shared knowledge base. |
| 1 · Design pilots | **P0:** principal dashboard and responsive shell; teacher attendance filters, roster and save states. | Owner selects a direction and approves pilot flows. Codex publishes initial variables, components and annotated frames after approval. |
| 2 · Pilot implementation | **P0:** both pilots, shared shell/fields/table/status/chart primitives, session-expired and access-denied states. | Claude and Codex agree on fixture and endpoint contracts. Capture baseline before migration after synthetic environment approval. Claude implements approved slices and Codex checks functional and visual parity. |
| 3 · Account access and family views | **P1:** public landing, sign-in, recovery if approved, parent registration/linking, student enrollment, OTP; student and parent overview, attendance, grades, assignments, courses and verified schedules. | Approve linking and recovery policy and verify account creation. Reuse and extend the library with documented variants. Confirm production rollout order with Claude. |
| 4 · Staff and administration | **P2:** teacher overview, grades, roster and schedule; principal people lists/details, schedules and scoped analytics; admin schools and accounts. | Confirm role boundaries and schema contracts. Migrate in slices and retire dependencies only after their callers have moved. |
| Backlog · feature completion | Assignment authoring and roster provisioning, family messages/documents, school communications, reporting/export and legacy admin modules. | Separate capability decisions, owners and acceptance criteria before design and engineering commitment. |

[Consolidated decisions](CONSOLIDATED_AUDIT_REVIEW.md) · [Component inventory](COMPONENT_INVENTORY.md) · [Accessibility audit](ACCESSIBILITY_AUDIT.md) · [Handoff workflow](FIGMA_HANDOFF_WORKFLOW.md)
