# Version 2.0: Final Design Acceptance

**Accepted by the project owner on 2026-12-14 (D-036, D-037).** The Version 2.0 design is **closed and frozen**.

## What was accepted

| Part | Number | Figma |
|---|---|---|
| Principal portal | 11 screens, P-01 to P-11 | [Page 04](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-5) |
| Teacher portal | 10 screens, T-01 to T-10 | [Page 05](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-6) |
| Student portal | 7 screens, S-01 to S-07 | [Page 06](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-7) |
| Parent portal | 8 screens, F-01 to F-08 | [Page 07](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-8) |
| Administrator portal | 7 screens, A-01 to A-07. A-05 to A-07 are the Administrator setup. | [Page 08](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-9) |
| Sign-in and registration | 7 screens, U-01 to U-07 | [Page 09](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-10) |
| Public website | 6 pages, W-01 to W-06 | [Page 10](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-11) |
| **Total** | **56 screens in 147 frames** | [Index of all screens](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=147-2) |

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
| Are the product rules decided? | **Yes, since D-039.** The facts from the institution are still missing. See the [decision register](DECISION_REGISTER.md). |

## Phases

All closed: 0 Setup (D-029), 1 Foundations (D-031), 2 Core components (D-032), 3 Data and forms (D-033), 4 School components (D-034), 5 Templates (D-035), 6 Migration (D-036), 7 Product screens (D-036), 8 Public website, Administrator setup and handoff (D-037).

## Freeze

- The approved screens, components and token values do not change without written permission from the project owner.
- A fault found while building is reported with the screen ID. The owner decides whether the design changes.
- New ideas go to the [Version 3.0 backlog](V3_DESIGN_BACKLOG.md). Work on Version 3.0 has not started.
- The picture baselines in [BASELINES.md](BASELINES.md) stay as they are.
- Claude builds and Codex reviews (D-038). Building starts only after the owner authorizes a batch of the [roadmap](../engineering/ENGINEERING_DELIVERY_ROADMAP.md).

## Additions after acceptance

**Not part of this acceptance. Waiting for the owner’s review.**

The owner added online recovery for families (DR-21) and documents (DR-24, DR-25) to Version 2.0 and authorized the missing designs (D-040 to D-042). They are finished: 4 new screens and updates of 18 accepted screens, 66 frames together. With them Version 2.0 has 60 screens in 213 frames.

The 56 accepted screens were not edited. Every difference is listed in [V2_ADDITIONS.md](V2_ADDITIONS.md#changes-to-accepted-screens). When the owner approves, the date and any exceptions are recorded here.
