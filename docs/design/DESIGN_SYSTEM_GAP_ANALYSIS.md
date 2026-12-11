# Design System gap analysis

**Phase A for owner review.** Principal Dashboard — Refined V2, Teacher Attendance and their responsive layouts are approved visual benchmarks. The current library is a pilot foundation. Visual approval leaves authorization, data definitions and workflow behavior subject to the engineering contract.

## Existing Figma inventory

- [02 — Foundations](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-3) contained one specimen board at the start of this review. The two V1 collections had 56 primitive variables and 32 semantic aliases. There were 12 V1 text styles, one overlay elevation style and four named viewport grids.
- [03 — Components](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-4) contained five vertically stacked groups, 10 component sets with 120 variants, and 29 standalone components. Coverage concentrated on pilot navigation, controls, select/date triggers, attendance, feedback and exact-appearance Principal controls. Eight approved pilot layouts were inspected for instance counts and missing fonts. They had 9, 7, 6, 6 Principal instances and 26, 26, 21, 25 Teacher instances across the four widths, with zero missing fonts.
- Existing variable names mix purpose and literal shorthand, including `action`, `chartLow` and `Chart/Track`. Styles mix inherited exploration namespaces with V1 role names. Use additive semantic paths and preserve older names/IDs as compatibility references. Four approved Principal controls have distinct exact-appearance definitions. Retain them until a no-diff migration is specifically approved.
- The School selector, date control, pagination and charts include specimens. A trigger or panel alone does not document popup, calendar, authorization, pagination, interaction or live data behavior. The school selector is a generic pattern pending school scoping.

## Five-portal coverage

| Portal and inventory slice | Reusable now | Missing or incomplete | Dependency |
|---|---|---|---|
| Principal · overview, people, schedule, attendance, analytics, profile | Approved shell and dashboard, KPI and chart primitives, state panels, account control | People directory table/filters and detail layout, profile cards, timetable cells/events, configurable chart families, approval request row and safe confirmation | C-01…04, D-004/D-013/D-018, timetable conflict UD-01 and actual route readiness |
| Teacher · attendance, roster, grade entry, assignments, schedule, messages | Attendance options and status, pilot roster and save states, table and field basics | Reusable roster row incl. provenance and partial result, grading cells, class/course/assignment summary, schedule patterns, message preview | C-05…08, UD-02, teacher horizontal scope, manual auto-mark policy and message readiness |
| Student · assignments, courses, grades, attendance, schedule, profile | Shell primitives, lists/table, basic status and empty states | Student shell configuration, course/assignment cards, grade indicators, academic progress treatment and verified calendar | Authorized self context, definitions for missing/ungraded, timetable source, no implied assignment authoring |
| Parent · linked child context, attendance, grades, assignments, schedule, profile | Buttons, selectors, alerts, account and table primitives | Parent shell configuration, relationship card with pending/approved/rejected disclosure, child context empty states, reader variants for grades and schedules | D-004/D-013/D-018, B1-12, pending/rejected links cannot expose child records. Sample messages/documents are held |
| Administrator · schools, accounts, password change | Basic controls, dialogs, tables and inline messaging | Admin shell configuration, school/account cards, bulk-safe table selection, filter and pagination behavior, create/confirm/permission patterns | School versus district authority unresolved, B1-08/B1-09, legacy modules held under D-005 |
| Shared auth and account forms | Text and password specimens, fields, alert and loading shells | Sign-in and verification patterns, OTP focus/paste behavior, status messaging and privacy-safe errors, access/expiry patterns | B1-08/B1-10/B1-11/B1-12/T-E-15. Recovery and lockout remain held |

[Product screen inventory](PRODUCT_DESIGN_FOUNDATION.md#screen-inventory) · [Observed feature inventory](../audit/FEATURE_INVENTORY.md) · [Design–Engineering Contracts](../engineering/DESIGN_ENGINEERING_CONTRACTS.md)

## Foundation and component gaps

| Area | Phase B action | Later phase |
|---|---|---|
| Color and naming | Add approved-anchor brand and neutral ramps, feedback ramps, role-based aliases, chart palette and limited component aliases | Audit bindings by family. Migrate only with reference and screenshot parity |
| Typography, spacing and layout | Preserve extracted type values and expand roles with a visible specimen hierarchy. Document numerical tokens, control/target sizes, grids, borders and elevation | Reusable responsive patterns for complex forms, schedules and tables |
| Accessibility, motion, content | Document static focus, touch target, focus return, reduced motion, identity and data-safe copy examples | Keyboard and assistive-technology verification against synthetic runtime |
| Actions and forms | Document contract boundaries without adding components | Split button, number/time, upload, multi-select, combobox, calendar popup, and explicit icon/slot properties. Audit current switch, toggle and busy semantics rather than multiplying state cross-products |
| Navigation, data and feedback | Keep approved pilots and component references | Global navigation contexts, avatar group, tags/chips, accordion, list and table composition, pagination states, banners, popovers, spinners. Add open/close, focus and feedback patterns where meaningful |
| Visualization and education | Define chart color roles, numerical conventions and fallback | Reusable editable plots, role-safe school/person/relationship cards, grade/assignment and timetable patterns. Separate provisional announcements/message examples from released capabilities |

## Engineering constraints for foundations and later phases

- B1-07 added the synthetic data and the contract. Engineering recorded an unauthenticated baseline. Authenticated QA still depends on B1-08/B1-09. D-019 school timezone is implemented as a reversible proposal pending confirmation.
- [Conflicts C-01…C-08](../engineering/DESIGN_ENGINEERING_CONTRACTS.md#7-conflicts-for-owner-review) cover attendance numerator, expected marks, reporting period, school scoping, date/class selection, class-period roster, auto-mark precedence and retry. The approved benchmark can remain visually intact while these decisions block implementation. No active school scope should be inferred from a school label.
- Separate save, partial persistence, delivery and local simulation. An unconditional retry is outside the current contract. Permit retry only with confirmed no-write or an agreed idempotency contract. Use generic failures and avoid private data in status copy.
- Phase C starts only after review. Focus first on missing core anatomy and useful variants, then education components in Phase D and templates in Phase E. Keep existing portal and exploration pages. Add a getting-started cover to Project Overview and independent foundation boards to 02 — Foundations. Reserve a dedicated patterns location for Phase E.

[Engineering progress](../engineering/PROGRESS.md) · [Engineering decisions](../engineering/DECISIONS.md) · [Pilot accessibility audit](ACCESSIBILITY_AUDIT.md)
