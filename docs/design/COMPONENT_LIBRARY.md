# Design System V1 component library

Use instances from [03 — Components](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-4). Components are organized by navigation, actions and fields, data display, feedback, and approved Principal controls. Named textual properties include Label, Value, Title, Detail, Message, School, Account, Role and Initials where applicable. Uses shown on the pilots take priority over future variants.

| Category | Figma section | Components and variants |
|---|---|---|
| Navigation and shell | [Navigation](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=29-2) | Principal/Teacher sidebars, nav items and groups, desktop and mobile headers, school selector, account menu, breadcrumb, tabs, mobile drawer. Nav item states are default, hover, pressed, focused, selected and disabled. Tabs provide default, selected and focused. |
| Actions | [Buttons and fields](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=29-4) | Primary, secondary, tertiary, destructive, icon, and group. The button set provides default, hover, pressed, focused, disabled and loading. Controls require task-specific accessible names. |
| Forms | [Buttons and fields](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=29-4) | Text, password, search, select, date, textarea, checkbox, radio, switch, validation message. Fields provide default, hover, focused, disabled, error and success. Checkbox/radio/switch provide default, selected, focused and disabled. Date and select are trigger specimens. Calendar and browser semantics depend on implementation. |
| Data | [Data display](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=29-6) | KPI and featured cards, progress, avatar, attendance status badges and four mark options, data table, row, pagination, chart container, legend and insight. Attendance options have default, selected, focused and disabled. Principal chart bars and data rows remain editable in their screens. |
| Feedback | [Feedback and overlays](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=29-8) | Toast, inline alert, dialog, confirmation modal, dropdown, tooltip and content state. Alerts/toasts provide information, success, error and warning. Content states cover loading with skeleton, empty, unavailable, error and success. |
| Approved benchmark | [Approved components](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=29-10) | Exact-appearance V1 components for the V2 active navigation, account control, reporting period and main action. The original frame now uses these four definitions. |

## Behavior for pilot implementation

- Use native controls where possible. A keyboard focus indicator remains visible across default and selected surfaces. Tooltips supplement a control name and support keyboard access. The drawer and modal need named close actions, focus containment, Escape dismissal where appropriate and focus restoration.
- Use a labelled radio group per student for supported single-choice marks. Announce a save result without moving focus unnecessarily. Keep the form and its values available on recoverable failure. Use an inline error for failed persistence and a separate status for any notification outcome.
- Keep pagination and destructive actions out of the supplied pilot workflows until data and permissions support them. Dialogs and the school selector are shared component specimens. Their use does not extend the approved feature scope.
- The chart container is a reusable panel specimen. Actual charts use editable native bars, labels and data tables in the pilot frames. Native HTML chart and table semantics remain a developer handoff requirement.
