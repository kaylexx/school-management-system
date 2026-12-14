# Version 2.0: Final Design Acceptance

**All 60 screens in 213 frames are accepted by the project owner (2026-12-14, D-043).** The Version 2.0 design is **complete, closed and permanently frozen**. The first 56 screens were accepted earlier the same day (D-036, D-037).

**Final baseline in Figma:** file [Baltimore Schools 2.0 — Product Design](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o), version “Version 2.0 FINAL design baseline: 60 screens, 213 frames, accepted and frozen 2026-12-14 (D-043)”, ID `2433006820938802442`.

## What was accepted

| Part | Number | Figma |
|---|---|---|
| Principal portal | 12 screens, P-01 to P-12 | [Page 04](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-5) |
| Teacher portal | 11 screens, T-01 to T-11 | [Page 05](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-6) |
| Student portal | 8 screens, S-01 to S-08 | [Page 06](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-7) |
| Parent portal | 8 screens, F-01 to F-08 | [Page 07](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-8) |
| Administrator portal | 8 screens, A-01 to A-08. A-05 to A-07 are the Administrator setup. | [Page 08](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-9) |
| Sign-in and registration | 7 screens, U-01 to U-07 | [Page 09](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-10) |
| Public website | 6 pages, W-01 to W-06 | [Page 10](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-11) |
| **Total** | **60 screens in 213 frames** | [Index of all screens](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=147-2) |

The documents screens P-12, T-11, S-08 and A-08 (20 frames) and the updates of 18 screens (46 frames) are on [page 13](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=156-106). Where a screen has an update, the update is valid for the parts it lists, and the first frame for everything else: see the [list of changes](V2_ADDITIONS.md#changes-to-accepted-screens).

Links to each screen and frame are in the [final handoff](V2_FINAL_HANDOFF.md#screens-frames-and-old-pages).

| Also accepted | Where |
|---|---|
| Design system 5.0.1: 85 components, 396 variables, 11 page templates | [Library](https://www.figma.com/design/ztCormP5f8byyaVkJV1GZ2) (published) |
| Public website: 10 components, 5 variables, 1 text style | [Specification](PUBLIC_WEBSITE_SPEC.md) |
| Responsive rules, component contracts and developer handoff | [Final handoff](V2_FINAL_HANDOFF.md), [component API](COMPONENT_API.md) |

## What acceptance does not mean

| Question | Answer today |
|---|---|
| Is the design approved? | **Yes, all of it** |
| Is it built? | **No.** Two screens, P-01 and T-02, exist as previews with made-up data. |
| Is it tested in use? | **No.** Codex tested some services in development with made-up records. |
| Is it ready for production? | **No.** See the [implementation backlog](IMPLEMENTATION_BACKLOG.md). |
| Are the product rules decided? | **Yes** (D-039 to D-041, D-044). The facts from the institution are still missing. See the [decision register](DECISION_REGISTER.md). |

## Phases

All closed: 0 Setup (D-029), 1 Foundations (D-031), 2 Core components (D-032), 3 Data and forms (D-033), 4 School components (D-034), 5 Templates (D-035), 6 Migration (D-036), 7 Product screens (D-036), 8 Public website, Administrator setup and handoff (D-037), 9 Additions for Version 2.0 (D-043). All ten outstanding design items and Student Documents are complete.

## Freeze

- No more screens, redesigns, visual refinements or new functions in Version 2.0. The approved screens, components and token values do not change.
- **A deviation that becomes necessary while building** is documented first: screen ID, what differs, why, and a picture. It needs the owner’s approval before it is built. See [asking for a change](V2_FINAL_HANDOFF.md#asking-for-a-change).
- New ideas go to the [Version 3.0 backlog](V3_DESIGN_BACKLOG.md). Work on Version 3.0 has not started.
- The picture baselines in [BASELINES.md](BASELINES.md) stay as they are.
- Claude builds and Codex reviews (D-038). Building starts only after the [readiness checklist](../engineering/READINESS_CHECKLIST.md) is met and the owner authorizes a batch.
