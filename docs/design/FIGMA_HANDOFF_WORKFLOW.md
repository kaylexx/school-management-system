# Figma handoff workflow

**Status:** Proposed. The project owner approves product direction before screen exploration and approves design and implementation decisions. No Figma artifacts were created for discovery.

## Roles and source of truth

- Codex owns editable Figma frames, the shared library, interaction notes, visual QA and design feedback.
- Claude owns implementation, permission and data contracts, fixtures, remediation and functional regression coverage.
- The owner approves direction, scope, exceptions and implementation decisions. Keep those decisions, Figma version links, route mappings and QA outcomes in the shared knowledge base.

## From approval to implementation

1. Record approved direction and scope. Confirm the shared Figma file, access for both agents, library ownership and version naming.
2. After approval, create editable components and frames with variables, component instances and responsive Auto Layout as appropriate. Organize foundations, shared components, explorations and approved handoff frames. Use fictional examples throughout.
3. Annotate desktop/mobile frames and interaction states. Include stable frame and component links, approved version, variable mapping, typography and asset references, responsive rules, keyboard order, error copy and behavior, data scope and expected outcomes. Identify any assumptions and unresolved behaviors.
4. Claude retrieves the approved frame and relevant library information through Figma MCP, including design context and screenshots. Both agents verify access to that specific file. Claude maps components to PHP partials, CSS variables and JS hooks, retaining stable URLs and recording any approved endpoint changes.
5. After synthetic environment approval, Claude captures baseline behavior and implements slices. Codex compares matching fixture, viewport, font and state in Playwright against approved references. Verify narrow and wide layouts, input and feedback states, keyboard use and reachable navigation. Keep captures free of real records and sensitive environment details.
6. Record discrepancies with route, frame/version, viewport, fixture, expected result, observed result and owner. Claude resolves implementation defects. Codex updates the library or screen only for approved design changes, then verifies fixes. The owner approves acceptance.

## Handoff checklist

- Approved Figma frame/version paired with route and required role.
- Shared component and variable references paired with expected code locations.
- Supported actions, payload/response assumptions, permissions, fixture and accessibility acceptance agreed by both leads.
- Default, narrow, loading, empty, error, blocked and success states captured where applicable. For attendance, log save and notification outcomes separately.
- Synthetic baseline, comparison evidence and any release exceptions recorded.

Figma identity and tool exposure, Node execution and Playwright MCP browser access were verified in the accepted tooling check. Retrieval and write permissions for the shared Figma file remain target-specific. A repository visual-diff runner has not been established. Playwright MCP supports screenshots and interaction checks for the proposed QA workflow.
