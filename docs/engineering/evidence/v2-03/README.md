# V2-03 evidence (2026-12-15, Claude)

Taken from `php -S 127.0.0.1:8091` serving the worktree `C:/XAMPP/worktrees/pgcps-claude` (branch `v2/claude/03-public`). Headless Chromium (Playwright build 1255) was used, with every host other than localhost blocked. No account or session was used, and the pages hold fictional example values only. See the [review package](../../V2_03_REVIEW_PACKAGE.md).

| File | What |
|---|---|
| `W-02-1440.jpg`, `-1280`, `-1024`, `-768`, `-390`, `-320` | Help at each width |
| `W-03-*.jpg`, `W-04-*.jpg`, `W-05-*.jpg` at 1440, 768, 390 | Draft privacy, terms and accessibility pages (local only, not linked) |
| `W-01-1440.jpg`, `W-01-390.jpg`, `W-01-390-menu.jpg` | Homepage after the helper switch, with Help linked |
| `W-06-1440.jpg`, `W-06-390.jpg` | Page not found (HTTP 404), now with "Open Help" |
| `*-forced-colors-*.jpg` | Forced colours (simulated) |
| `capture-results.json` | Per capture: status, height, overflow, broken images, fonts, console and request problems |
| `browser-checks.json` | Skip link, menu, focus order, overflow sweep (25 widths × 6 pages), landmarks and headings, small targets, "On this page" links, contrast, reduced motion |

The W-01 captures at 1280, 1024, 768 and 320 are not kept: only the Help link changed, and `capture-results.json` still lists their facts. The V2-01 set is in [evidence/v2-01](../v2-01/README.md).

To repeat while `php -S 127.0.0.1:8091` serves the worktree:
- `node tools/design/cdp_public.mjs capture <dir> http://localhost:8091`
- `node tools/design/cdp_public.mjs checks <dir> http://localhost:8091`
