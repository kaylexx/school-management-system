# Public Website: Components, Tokens and Layout

**Date:** 2026-12-14. **Status:** design approved (D-037). Nothing is built.

Text, actions and states of each page are in the [screen specifications](SCREEN_SPECIFICATIONS.md#public-website). Figma: [pages](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=1-11), [components](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=141-894).

## Tokens

Use [bs2-tokens.css](tokens/bs2-tokens.css) first, then [bs2-public-tokens.css](tokens/bs2-public-tokens.css).

| Token | 1440 and up | 1024 to 1439 | 768 to 1023 | Below 768 |
|---|---|---|---|---|
| `--bs2-public-section-padding` (above and below a section) | 112 | 96 | 80 | 64 |
| `--bs2-public-content-margin` (left and right) | 80 | 64 | 32 | 16 |
| `--bs2-public-hero-height` | 720 | 680 | 620 | 720 |
| `--bs2-public-card-gap` | 32 | 24 | 24 | 16 |
| `--bs2-public-column-gap` | 80 | 64 | 40 | 32 |
| `--bs2-public-type-hero` | 72/76, spacing −2% | 72/76, spacing −2% | 44/52 | 36/40 |
| `--bs2-public-type-section-title` | 44/52 | 44/52 | 36/40 | 32/40 |

The drawn widths are 1440, 1280, 768, 390 and 320. From 1024 the desktop layout applies, which is drawn at 1280. Check 1024 by eye. Above 1440 the content stays 1280 wide and centered, while photos and color bands reach both edges.

In Figma the collection and the hero style still have "(proposed)" in their names. They are approved.

## Components

Text color is `--bs2-text-on-feature` on dark green, and `--bs2-text-primary` with `--bs2-text-secondary` on light. Corners are `--bs2-radius-tiny` (4) unless the table says otherwise. Icons come from the library.

| Component | Element | Build | States and rules |
|---|---|---|---|
| [Header](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=141-727) | `<header>` with `<nav aria-label="Main">` | 88 high from 1024, 72 below. Background `--bs2-surface-feature`; on the homepage it lies on the photo without its own background. Logo tile 40 with `--bs2-radius-tile`. Links: `--bs2-type-navigation-item`, 44 high, 12 px side padding. | From 1024: links and Sign in. Below: Menu button, 44 high at least. It scrolls away with the page. |
| [Mobile menu](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=141-856) | `<dialog>` or `role="dialog"` with a name | Covers the page. Links 56 high with a line below. Sign in and Get an account at the bottom, full width. | Focus moves to Close and stays inside. Escape, Close or a link closes it. Focus returns to Menu. |
| [Footer](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=141-855) | `<footer>` with headed lists | `--bs2-surface-feature`, padding 64 above and 24 below. Four columns; one column on phones. | Links are underlined on hover. Links 44 high on touch. Leave out a legal link until its text is approved. |
| [Section label](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=141-690) | `<p>` | 28 high, 1 px border `--bs2-border-strong`, icon 16, `--bs2-type-label-strong` | Not a heading. A light version for dark bands. |
| [Button on dark](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=141-697) | `<a>` or `<button>` | At least 48 high, side padding 24, 1 px border in the text color, `--bs2-radius-control`, `--bs2-type-action-button` | Hover as drawn. Focus: white 3 px outline. The main action uses the library Button. |
| [Solid card](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=141-728) | `<li>` with a heading | `--bs2-action-primary`, padding 28, icon 36, `--bs2-type-heading-section`, `--bs2-type-body-large`, centered | Not a link |
| [Feature card](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=141-733) | `<li>` with a heading | As the solid card, with `--bs2-surface-feature-edge` | Only for functions that work in production |
| [Role card](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=141-738) | `<figure>` with `<figcaption>` | Photo 400 high (420 at 768, 260 on phones), white caption 12 px from the edge, `--bs2-type-heading-card` | Not a link |
| [Account route](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=141-742) | `<a>` around the whole card | White, 1 px `--bs2-border-divider`, padding 16, icon tile 48 in `--bs2-surface-selected`, arrow 20 | Hover: border `--bs2-border-selected`. Library focus ring. |
| [Question](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=141-762) | `<button aria-expanded>` in an h3, or `<details>` | Closed: white, 66 high. Open: `--bs2-action-primary`, 102 high or more. Padding 20. | The first is open when the page loads. Others stay as they are. Hover when closed: `--bs2-surface-hover`. |

## Homepage sections

| Section | 1024 and up | 768 | 390 and 320 |
|---|---|---|---|
| Photo header | Text left, 760 wide at most, 112 below the header | Same, 44/52 | Face at the top, text below it on dark green, buttons full width |
| Three solid cards | One row, 96 px over the photo edge | One row, 40 px over the edge | Stacked, below the photo |
| About | Two equal columns. Left photo 600 × 680, right photo 600 × 440 at the bottom. | Text first, then photos, stacked | Same as 768 |
| What you can do | Dark band, title centered, three cards in a row | Three cards in a row | Stacked |
| Accounts | Text left; photo right to the edge of the page | Photo 420 high, then text | Photo 300 high, then text |
| Who it is for | Four photos in a row | 2 by 2 | 2 by 2 |
| School community | Photo 640 high, white panel 600 wide at the lower left | Photo 520, panel 520 | Photo 560, panel full width |
| Questions | Title 440 wide left, answers right | Stacked | Stacked |
| Sign in | Photo under a dark layer, white card 1080 × 324 with a photo at the left | Photo on top, 360 high | Photo on top, 240 high |

Supporting pages have a dark title band, then a list of links beside a text column of 720 at most. Below 1024 the list comes before the text.

## Dark layers on photos

White text needs these layers. The color is always `rgb(13 45 36)`. Measure again when the photos are replaced: the lightest place behind text must keep 4.5:1.

| Photo | Layer |
|---|---|
| Header, 1024 and up | Left to right: 95% at 0, 72% at 45%, 10% at 75%, 5% at 100%. Also top to bottom: 78% at 0, 60% at 12%, 0 at 30%. |
| Header, 768 | Left to right: 95% at 0, 85% at 60%, 20% at 85%, 10% at 100%. The same second layer. |
| Header, phones | Top to bottom: 85% at 0, 60% at 10%, 10% at 20%, 35% at 42%, 94% at 60%, 100% at 100% |
| Sign in | 82% everywhere |

## Photos

Nine photos are needed. Export each at twice the drawn size, as WebP or AVIF with a JPEG copy, and give width and height in the HTML. Load the header photo first and all others when they come near. Give each a short alternative text. The header and Sign in photos are decoration (`alt=""`).

Use real photos with written permission. The current ones are made by AI and must not go live ([temporary images](https://www.figma.com/design/jyGwpHE6PT3YMphxNM8x0o?node-id=141-212)).
