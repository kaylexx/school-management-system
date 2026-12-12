# V1 → Library mapping

**Generated:** 2026-12-12 from [parity-2026-12-12.json](parity-2026-12-12.json) and [v1-usage-census.json](v1-usage-census.json).
**Use:** Phase 6 rebinding of the approved frames, and Codex's migration of application CSS to `--bs2-*` (see [../tokens/bs2-tokens.css](../tokens/bs2-tokens.css)).

Every row has an identical value on both sides. The "Uses" column counts bindings in the 11 approved frames; 0 means the token exists in V1 but no approved frame binds it.

**Summary:** 279 values checked, 0 mismatches, 0 unmapped, 1 excluded (`Feature/Top`, unused). Text styles: 57 checked; 4 have no library equivalent and none of them is used by an approved frame (Reference exploration Greeting 36/44, Heading 20/28, Brand 17/24, Metric 40/44). Effects: 4 checked, all matched.

## BS2 V1 / Semantics (105)

| V1 name | Value | Library token | Uses |
|---|---|---|---|
| `canvas` | #F4F6F4 | `Semantic/Surface/Canvas` | 34 |
| `surface` | #FFFFFF | `Semantic/Surface/Raised` | 274 |
| `nested` | #F2F5F2 | `Semantic/Surface/Nested` | 58 |
| `ink` | #18261F | `Semantic/Text/Primary` | 302 |
| `muted` | #4C5E54 | `Semantic/Text/Secondary` | 254 |
| `quiet` | #596A60 | `Semantic/Text/Subdued` | 0 |
| `line` | #E5EBE5 | `Semantic/Border/Divider` | 274 |
| `control` | #7B897F | `Semantic/Border/Control` | 98 |
| `action` | #175442 | `Semantic/Action/Primary` | 28 |
| `highlight` | #DDEDE3 | `Semantic/Surface/Selected` | 6 |
| `feature` | #153D31 | `Semantic/Surface/Feature` | 6 |
| `onFeature` | #F8FCF7 | `Semantic/Text/On feature` | 12 |
| `featureMuted` | #C2DACD | `Semantic/Text/On feature secondary` | 6 |
| `chart` | #287355 | `Semantic/Chart/Primary series` | 30 |
| `chartLow` | #916426 | `Semantic/Chart/Exception` | 6 |
| `warnBg` | #FBF2E3 | `Semantic/Feedback/Warning surface` | 34 |
| `warnInk` | #704817 | `Semantic/Feedback/Warning ink` | 40 |
| `grid` | #E5EBE5 | `Semantic/Chart/Grid` | 0 |
| `Chart/Expected span` | #DDE7E0 | `Semantic/Chart/Expected span` | 0 |
| `Feature/Gradient edge` | #1C6047 | `Semantic/Surface/Feature edge` | 0 |
| `Chart/Track` | #DEE8E0 | `Semantic/Chart/Full scale track` | 30 |
| `Navigation/Group surface` | #F8FAF8 | `Semantic/Surface/Sidebar` | 6 |
| `danger` | #9D2F3D | `Semantic/Feedback/Danger ink` | 16 |
| `dangerBg` | #FAE9EC | `Semantic/Feedback/Danger surface` | 16 |
| `info` | #334E79 | `Semantic/Feedback/Info ink` | 0 |
| `infoBg` | #E8EFF8 | `Semantic/Feedback/Info surface` | 8 |
| `focus` | #245CA0 | `Semantic/Focus/Ring` | 0 |
| `disabled` | #596A60 | `Semantic/Text/Disabled` | 0 |
| `disabledBg` | #E5EBE5 | `Semantic/Surface/Disabled` | 14 |
| `success` | #175442 | `Semantic/Feedback/Success ink` | 24 |
| `successBg` | #DDEDE3 | `Semantic/Feedback/Success surface` | 30 |
| `chartFocus` | #916426 | `Semantic/Chart/Exception` | 0 |
| `Surface/Canvas` | #F4F6F4 | `Semantic/Surface/Canvas` | 0 |
| `Surface/Raised` | #FFFFFF | `Semantic/Surface/Raised` | 0 |
| `Surface/Nested` | #F2F5F2 | `Semantic/Surface/Nested` | 0 |
| `Surface/Sidebar` | #F8FAF8 | `Semantic/Surface/Sidebar` | 0 |
| `Surface/Selected` | #DDEDE3 | `Semantic/Surface/Selected` | 0 |
| `Surface/Hover` | #F2F5F2 | `Semantic/Surface/Hover` | 0 |
| `Surface/Pressed` | #E5EBE5 | `Semantic/Surface/Pressed` | 0 |
| `Surface/Disabled` | #E5EBE5 | `Semantic/Surface/Disabled` | 0 |
| `Surface/Feature` | #153D31 | `Semantic/Surface/Feature` | 0 |
| `Surface/Feature edge` | #1C6047 | `Semantic/Surface/Feature edge` | 0 |
| `Text/Primary` | #18261F | `Semantic/Text/Primary` | 0 |
| `Text/Secondary` | #4C5E54 | `Semantic/Text/Secondary` | 0 |
| `Text/Subdued` | #596A60 | `Semantic/Text/Subdued` | 0 |
| `Text/Disabled` | #596A60 | `Semantic/Text/Disabled` | 0 |
| `Text/On action` | #FFFFFF | `Semantic/Text/On action` | 0 |
| `Text/On feature` | #F8FCF7 | `Semantic/Text/On feature` | 0 |
| `Text/On feature secondary` | #C2DACD | `Semantic/Text/On feature secondary` | 0 |
| `Icon/Default` | #4C5E54 | `Semantic/Icon/Default` | 0 |
| `Icon/Strong` | #18261F | `Semantic/Icon/Strong` | 0 |
| `Icon/Selected` | #175442 | `Semantic/Icon/Selected` | 0 |
| `Icon/Inverse` | #FFFFFF | `Semantic/Icon/Inverse` | 0 |
| `Border/Divider` | #E5EBE5 | `Semantic/Border/Divider` | 0 |
| `Border/Control` | #7B897F | `Semantic/Border/Control` | 0 |
| `Border/Strong` | #596A60 | `Semantic/Border/Strong` | 0 |
| `Border/Selected` | #175442 | `Semantic/Border/Selected` | 0 |
| `Action/Primary` | #175442 | `Semantic/Action/Primary` | 0 |
| `Action/Primary hover` | #1C6047 | `Semantic/Action/Primary hover` | 0 |
| `Action/Primary pressed` | #153D31 | `Semantic/Action/Primary pressed` | 0 |
| `Action/Secondary hover` | #F2F5F2 | `Semantic/Action/Secondary hover` | 0 |
| `Action/Secondary pressed` | #DDEDE3 | `Semantic/Action/Secondary pressed` | 0 |
| `Action/Destructive` | #9D2F3D | `Semantic/Action/Destructive` | 0 |
| `Action/Destructive hover` | #7E2130 | `Semantic/Action/Destructive hover` | 0 |
| `Action/Destructive pressed` | #581722 | `Semantic/Action/Destructive pressed` | 0 |
| `Action/Disabled` | #E5EBE5 | `Semantic/Action/Disabled` | 0 |
| `Focus/Ring` | #245CA0 | `Semantic/Focus/Ring` | 0 |
| `Selection/Fill` | #DDEDE3 | `Semantic/Selection/Fill` | 0 |
| `Selection/Text` | #175442 | `Semantic/Selection/Text` | 0 |
| `Selection/Indicator` | #175442 | `Semantic/Selection/Indicator` | 0 |
| `Feedback/Success surface` | #DDEDE3 | `Semantic/Feedback/Success surface` | 0 |
| `Feedback/Success ink` | #175442 | `Semantic/Feedback/Success ink` | 0 |
| `Feedback/Warning surface` | #FBF2E3 | `Semantic/Feedback/Warning surface` | 0 |
| `Feedback/Warning ink` | #704817 | `Semantic/Feedback/Warning ink` | 0 |
| `Feedback/Danger surface` | #FAE9EC | `Semantic/Feedback/Danger surface` | 0 |
| `Feedback/Danger ink` | #9D2F3D | `Semantic/Feedback/Danger ink` | 0 |
| `Feedback/Info surface` | #E8EFF8 | `Semantic/Feedback/Info surface` | 0 |
| `Feedback/Info ink` | #334E79 | `Semantic/Feedback/Info ink` | 0 |
| `Chart/Primary series` | #287355 | `Semantic/Chart/Primary series` | 0 |
| `Chart/Secondary series` | #245CA0 | `Semantic/Chart/Secondary series` | 0 |
| `Chart/Third series` | #9D2F3D | `Semantic/Chart/Third series` | 0 |
| `Chart/Exception` | #916426 | `Semantic/Chart/Exception` | 0 |
| `Chart/Full scale track` | #DEE8E0 | `Semantic/Chart/Full scale track` | 0 |
| `Chart/Grid` | #E5EBE5 | `Semantic/Chart/Grid` | 0 |
| `Chart/Labels` | #4C5E54 | `Semantic/Chart/Labels` | 0 |
| `Chart/Unknown` | #7B897F | `Semantic/Chart/Unknown` | 0 |
| `Layout/Mobile margin` | 16 | `Layout/Grid/Margin [Mobile]` | 0 |
| `Layout/Tablet margin` | 24 | `Layout/Grid/Margin [Tablet]` | 0 |
| `Layout/Laptop margin` | 24 | `Layout/Grid/Margin [Desktop]` | 0 |
| `Layout/Desktop margin` | 28 | `Layout/Grid/Margin [Desktop XL]` | 0 |
| `Layout/Mobile gutter` | 12 | `Layout/Grid/Gutter [Mobile]` | 0 |
| `Layout/Default gutter` | 16 | `Layout/Grid/Gutter [Desktop]` | 0 |
| `Layout/Sidebar` | 224 | `Layout/Sidebar/Width [Desktop]` | 0 |
| `Layout/Drawer` | 288 | `Layout/Drawer/Width [Desktop]` | 0 |
| `Layout/Content max` | 1440 | `Layout/Content/Max width [Desktop]` | 0 |
| `Layout/Reading max` | 720 | `Layout/Content/Reading max [Desktop]` | 0 |
| `Control/Touch target` | 44 | `Semantic/Control/Touch target` | 0 |
| `Control/Minimum target` | 24 | `Semantic/Control/Minimum target` | 0 |
| `Control/Height` | 44 | `Density/Control/Height [Comfortable]` | 0 |
| `Control/Large height` | 48 | `Density/Control/Large height [Comfortable]` | 0 |
| `Control/Icon` | 18 | `Density/Control/Icon [Comfortable]` | 0 |
| `Stroke/Divider` | 1 | `Semantic/Stroke/Divider` | 0 |
| `Stroke/Keyboard focus` | 2 | `Semantic/Stroke/Keyboard focus` | 0 |
| `Motion/Interaction duration` | 160 | `Semantic/Motion/Interaction duration` | 0 |
| `Motion/Reduced duration` | 0 | `Semantic/Motion/Reduced duration` | 0 |

## Reference exploration / Color (19)

| V1 name | Value | Library token | Uses |
|---|---|---|---|
| `canvas` | #F4F6F4 | `Semantic/Surface/Canvas` | 4 |
| `surface` | #FFFFFF | `Semantic/Surface/Raised` | 22 |
| `nested` | #F2F5F2 | `Semantic/Surface/Nested` | 12 |
| `ink` | #18261F | `Semantic/Text/Primary` | 74 |
| `muted` | #4C5E54 | `Semantic/Text/Secondary` | 50 |
| `quiet` | #596A60 | `Semantic/Text/Subdued` | 4 |
| `line` | #E5EBE5 | `Semantic/Border/Divider` | 36 |
| `control` | #7B897F | `Semantic/Border/Control` | 2 |
| `action` | #175442 | `Semantic/Action/Primary` | 6 |
| `highlight` | #DDEDE3 | `Semantic/Surface/Selected` | 4 |
| `feature` | #153D31 | `Semantic/Surface/Feature` | 1 |
| `onFeature` | #F8FCF7 | `Semantic/Text/On feature` | 4 |
| `featureMuted` | #C2DACD | `Semantic/Text/On feature secondary` | 2 |
| `chart` | #287355 | `Semantic/Chart/Primary series` | 10 |
| `chartLow` | #916426 | `Semantic/Chart/Exception` | 4 |
| `warnBg` | #FBF2E3 | `Semantic/Feedback/Warning surface` | 10 |
| `warnInk` | #704817 | `Semantic/Feedback/Warning ink` | 12 |
| `grid` | #E5EBE5 | `Semantic/Chart/Grid` | 10 |
| `Chart/Expected span` | #DDE7E0 | `Semantic/Chart/Expected span` | 0 |

## Reference exploration / V2 accents (4)

| V1 name | Value | Library token | Uses |
|---|---|---|---|
| `Feature/Gradient edge` | #1C6047 | `Semantic/Surface/Feature edge` | 1 |
| `Feature/Top` | #1A503A | `— (unused by any approved frame (census, Phase 0); not migrated)` | 0 |
| `Chart/Track` | #DEE8E0 | `Semantic/Chart/Full scale track` | 10 |
| `Navigation/Group surface` | #F8FAF8 | `Semantic/Surface/Sidebar` | 2 |

## BS2 V1 / Component tokens (19)

| V1 name | Value | Library token | Uses |
|---|---|---|---|
| `Button/Primary fill` | #175442 | `Component/Button/Primary fill` | 0 |
| `Button/Primary text` | #FFFFFF | `Component/Button/Primary text` | 0 |
| `Button/Primary hover` | #1C6047 | `Component/Button/Primary hover` | 0 |
| `Button/Primary pressed` | #153D31 | `Component/Button/Primary pressed` | 0 |
| `Field/Outline` | #7B897F | `Component/Field/Outline` | 0 |
| `Field/Focus ring` | #245CA0 | `Component/Field/Focus ring` | 0 |
| `Navigation/Active fill` | #DDEDE3 | `Component/Navigation/Active fill` | 0 |
| `Navigation/Active text` | #175442 | `Component/Navigation/Active text` | 0 |
| `Card/Feature start` | #153D31 | `Component/Card/Feature start` | 0 |
| `Card/Feature end` | #1C6047 | `Component/Card/Feature end` | 0 |
| `Table/Divider` | #E5EBE5 | `Component/Table/Divider` | 0 |
| `Table/Exception fill` | #FBF2E3 | `Component/Table/Exception fill` | 0 |
| `Button/Height` | 44 | `Component/Button/Height` | 0 |
| `Field/Height` | 48 | `Component/Field/Height` | 0 |
| `Navigation/Icon size` | 18 | `Component/Navigation/Icon size` | 0 |
| `Panel/Radius` | 18 | `Component/Panel/Radius` | 0 |
| `Button/Radius` | 10 | `Component/Button/Radius` | 0 |
| `Field/Radius` | 10 | `Component/Field/Radius` | 0 |
| `Table/Cell padding` | 12 | `Component/Table/Cell padding` | 0 |

## BS2 V1 / Primitives (132)

| V1 name | Value | Library token | Uses |
|---|---|---|---|
| `Color/canvas` | #F4F6F4 | `Semantic/Surface/Canvas` | 0 |
| `Color/surface` | #FFFFFF | `Semantic/Surface/Raised` | 0 |
| `Color/nested` | #F2F5F2 | `Semantic/Surface/Nested` | 0 |
| `Color/ink` | #18261F | `Semantic/Text/Primary` | 0 |
| `Color/muted` | #4C5E54 | `Semantic/Text/Secondary` | 0 |
| `Color/quiet` | #596A60 | `Semantic/Text/Subdued` | 0 |
| `Color/line` | #E5EBE5 | `Semantic/Border/Divider` | 0 |
| `Color/control` | #7B897F | `Semantic/Border/Control` | 0 |
| `Color/action` | #175442 | `Semantic/Action/Primary` | 0 |
| `Color/highlight` | #DDEDE3 | `Semantic/Surface/Selected` | 0 |
| `Color/feature` | #153D31 | `Semantic/Surface/Feature` | 0 |
| `Color/onFeature` | #F8FCF7 | `Semantic/Text/On feature` | 0 |
| `Color/featureMuted` | #C2DACD | `Semantic/Text/On feature secondary` | 0 |
| `Color/chart` | #287355 | `Semantic/Chart/Primary series` | 0 |
| `Color/chartLow` | #916426 | `Semantic/Chart/Exception` | 0 |
| `Color/warnBg` | #FBF2E3 | `Semantic/Feedback/Warning surface` | 0 |
| `Color/warnInk` | #704817 | `Semantic/Feedback/Warning ink` | 0 |
| `Color/grid` | #E5EBE5 | `Semantic/Chart/Grid` | 0 |
| `Color/Chart/Expected span` | #DDE7E0 | `Semantic/Chart/Expected span` | 0 |
| `Color/Feature/Gradient edge` | #1C6047 | `Semantic/Surface/Feature edge` | 0 |
| `Color/Chart/Track` | #DEE8E0 | `Semantic/Chart/Full scale track` | 0 |
| `Color/Navigation/Group surface` | #F8FAF8 | `Semantic/Surface/Sidebar` | 0 |
| `Color/danger` | #9D2F3D | `Semantic/Feedback/Danger ink` | 0 |
| `Color/dangerBg` | #FAE9EC | `Semantic/Feedback/Danger surface` | 0 |
| `Color/info` | #334E79 | `Semantic/Feedback/Info ink` | 0 |
| `Color/infoBg` | #E8EFF8 | `Semantic/Feedback/Info surface` | 0 |
| `Color/focus` | #245CA0 | `Semantic/Focus/Ring` | 0 |
| `Color/disabled` | #596A60 | `Semantic/Text/Disabled` | 0 |
| `Color/disabledBg` | #E5EBE5 | `Semantic/Surface/Disabled` | 0 |
| `Color/success` | #175442 | `Semantic/Feedback/Success ink` | 0 |
| `Color/successBg` | #DDEDE3 | `Semantic/Feedback/Success surface` | 0 |
| `Color/chartFocus` | #916426 | `Semantic/Chart/Exception` | 0 |
| `Spacing/0` | 0 | `Primitives/Spacing/0` | 1023 |
| `Spacing/4` | 4 | `Primitives/Spacing/4` | 33 |
| `Spacing/8` | 8 | `Primitives/Spacing/8` | 100 |
| `Spacing/12` | 12 | `Primitives/Spacing/12` | 184 |
| `Spacing/16` | 16 | `Primitives/Spacing/16` | 251 |
| `Spacing/20` | 20 | `Primitives/Spacing/20` | 0 |
| `Spacing/24` | 24 | `Primitives/Spacing/24` | 32 |
| `Spacing/28` | 28 | `Primitives/Spacing/28` | 2 |
| `Spacing/32` | 32 | `Primitives/Spacing/32` | 0 |
| `Spacing/40` | 40 | `Primitives/Spacing/40` | 0 |
| `Spacing/48` | 48 | `Primitives/Spacing/48` | 0 |
| `Spacing/64` | 64 | `Primitives/Spacing/64` | 0 |
| `Radius/4` | 4 | `Primitives/Radius/4` | 0 |
| `Radius/8` | 8 | `Primitives/Radius/8` | 316 |
| `Radius/10` | 10 | `Primitives/Radius/10` | 100 |
| `Radius/12` | 12 | `Primitives/Radius/12` | 128 |
| `Radius/14` | 14 | `Primitives/Radius/14` | 120 |
| `Radius/18` | 18 | `Primitives/Radius/18` | 140 |
| `Radius/24` | 24 | `Primitives/Radius/24` | 0 |
| `Radius/99` | 99 | `Primitives/Radius/99` | 76 |
| `Viewport/390` | 390 | `Primitives/Viewport/390` | 0 |
| `Viewport/768` | 768 | `Primitives/Viewport/768` | 0 |
| `Viewport/1280` | 1280 | `Primitives/Viewport/1280` | 0 |
| `Viewport/1440` | 1440 | `Primitives/Viewport/1440` | 0 |
| `Color/Brand/50` | #F0F7F2 | `Primitives/Color/Brand/50` | 0 |
| `Color/Brand/100` | #DDEDE3 | `Primitives/Color/Brand/100` | 0 |
| `Color/Brand/200` | #C2DACD | `Primitives/Color/Brand/200` | 0 |
| `Color/Brand/300` | #A0C9B4 | `Primitives/Color/Brand/300` | 0 |
| `Color/Brand/400` | #6BAC90 | `Primitives/Color/Brand/400` | 0 |
| `Color/Brand/500` | #3C886A | `Primitives/Color/Brand/500` | 0 |
| `Color/Brand/600` | #287355 | `Primitives/Color/Brand/600` | 0 |
| `Color/Brand/700` | #1C6047 | `Primitives/Color/Brand/700` | 0 |
| `Color/Brand/800` | #175442 | `Primitives/Color/Brand/800` | 0 |
| `Color/Brand/900` | #153D31 | `Primitives/Color/Brand/900` | 0 |
| `Color/Brand/950` | #0D2D24 | `Primitives/Color/Brand/950` | 0 |
| `Color/Neutral/0` | #FFFFFF | `Primitives/Color/Neutral/0` | 0 |
| `Color/Neutral/25` | #F8FAF8 | `Primitives/Color/Neutral/25` | 0 |
| `Color/Neutral/50` | #F4F6F4 | `Primitives/Color/Neutral/50` | 0 |
| `Color/Neutral/75` | #F2F5F2 | `Primitives/Color/Neutral/75` | 0 |
| `Color/Neutral/100` | #E5EBE5 | `Primitives/Color/Neutral/100` | 0 |
| `Color/Neutral/150` | #DEE8E0 | `Primitives/Color/Neutral/150` | 0 |
| `Color/Neutral/200` | #D0DBD3 | `Primitives/Color/Neutral/200` | 0 |
| `Color/Neutral/300` | #B6C4BA | `Primitives/Color/Neutral/300` | 0 |
| `Color/Neutral/400` | #98A89E | `Primitives/Color/Neutral/400` | 0 |
| `Color/Neutral/500` | #7B897F | `Primitives/Color/Neutral/500` | 0 |
| `Color/Neutral/600` | #596A60 | `Primitives/Color/Neutral/600` | 0 |
| `Color/Neutral/700` | #4C5E54 | `Primitives/Color/Neutral/700` | 0 |
| `Color/Neutral/800` | #34453B | `Primitives/Color/Neutral/800` | 0 |
| `Color/Neutral/900` | #18261F | `Primitives/Color/Neutral/900` | 0 |
| `Color/Neutral/950` | #101B15 | `Primitives/Color/Neutral/950` | 0 |
| `Color/Success/50` | #F0F7F2 | `Primitives/Color/Brand/50` | 0 |
| `Color/Success/100` | #DDEDE3 | `Primitives/Color/Brand/100` | 0 |
| `Color/Success/300` | #A0C9B4 | `Primitives/Color/Brand/300` | 0 |
| `Color/Success/500` | #3C886A | `Primitives/Color/Brand/500` | 0 |
| `Color/Success/700` | #1C6047 | `Primitives/Color/Brand/700` | 0 |
| `Color/Success/800` | #175442 | `Primitives/Color/Brand/800` | 0 |
| `Color/Success/900` | #153D31 | `Primitives/Color/Brand/900` | 0 |
| `Color/Warning/50` | #FBF2E3 | `Primitives/Color/Warning/50` | 0 |
| `Color/Warning/100` | #F3E3C5 | `Primitives/Color/Warning/100` | 0 |
| `Color/Warning/300` | #DEBE83 | `Primitives/Color/Warning/300` | 0 |
| `Color/Warning/500` | #BC8A41 | `Primitives/Color/Warning/500` | 0 |
| `Color/Warning/650` | #916426 | `Primitives/Color/Warning/650` | 0 |
| `Color/Warning/800` | #704817 | `Primitives/Color/Warning/800` | 0 |
| `Color/Warning/900` | #4E2E10 | `Primitives/Color/Warning/900` | 0 |
| `Color/Danger/50` | #FFF5F6 | `Primitives/Color/Danger/50` | 0 |
| `Color/Danger/100` | #FAE9EC | `Primitives/Color/Danger/100` | 0 |
| `Color/Danger/300` | #EAB4BE | `Primitives/Color/Danger/300` | 0 |
| `Color/Danger/500` | #C55D70 | `Primitives/Color/Danger/500` | 0 |
| `Color/Danger/700` | #9D2F3D | `Primitives/Color/Danger/700` | 0 |
| `Color/Danger/800` | #7E2130 | `Primitives/Color/Danger/800` | 0 |
| `Color/Danger/900` | #581722 | `Primitives/Color/Danger/900` | 0 |
| `Color/Information/50` | #F4F7FB | `Primitives/Color/Information/50` | 0 |
| `Color/Information/100` | #E8EFF8 | `Primitives/Color/Information/100` | 0 |
| `Color/Information/300` | #BCD0E9 | `Primitives/Color/Information/300` | 0 |
| `Color/Information/500` | #6D95C4 | `Primitives/Color/Information/500` | 0 |
| `Color/Information/650` | #245CA0 | `Primitives/Color/Information/650` | 0 |
| `Color/Information/750` | #334E79 | `Primitives/Color/Information/750` | 0 |
| `Color/Information/900` | #1C3457 | `Primitives/Color/Information/900` | 0 |
| `Size/Control/S` | 36 | `Primitives/Size/Control/S` | 0 |
| `Size/Control/M` | 44 | `Primitives/Size/Control/M` | 0 |
| `Size/Control/L` | 48 | `Primitives/Size/Control/L` | 0 |
| `Size/Icon/S` | 16 | `Primitives/Size/Icon/S` | 0 |
| `Size/Icon/M` | 18 | `Primitives/Size/Icon/M` | 0 |
| `Size/Icon/L` | 20 | `Primitives/Size/Icon/L` | 0 |
| `Size/Icon/XL` | 24 | `Primitives/Size/Icon/XL` | 0 |
| `Size/Target/Minimum` | 24 | `Primitives/Size/Target/Minimum` | 0 |
| `Size/Target/Preferred` | 44 | `Primitives/Size/Target/Preferred` | 0 |
| `Width/Sidebar` | 224 | `Primitives/Width/Sidebar` | 0 |
| `Width/Drawer` | 288 | `Primitives/Width/Drawer` | 0 |
| `Width/Content max` | 1440 | `Primitives/Width/Content max` | 0 |
| `Width/Reading max` | 720 | `Primitives/Width/Reading max` | 0 |
| `Stroke/Subtle` | 1 | `Primitives/Stroke/Subtle` | 0 |
| `Stroke/Focus` | 2 | `Primitives/Stroke/Focus` | 0 |
| `Motion/Fast` | 100 | `Primitives/Motion/Fast` | 0 |
| `Motion/Standard` | 160 | `Primitives/Motion/Standard` | 0 |
| `Motion/Slow` | 220 | `Primitives/Motion/Slow` | 0 |
| `Motion/Reduced` | 0 | `Primitives/Motion/Reduced` | 0 |
| `Grid/Mobile columns` | 4 | `Primitives/Grid/Mobile columns` | 0 |
| `Grid/Tablet columns` | 8 | `Primitives/Grid/Tablet columns` | 0 |
| `Grid/Desktop columns` | 12 | `Primitives/Grid/Desktop columns` | 0 |

## Text styles

| V1 / exploration style | Spec | Library style | Uses |
|---|---|---|---|
| Reference exploration / Greeting | Bricolage Grotesque SemiBold 36/44 ls 0 | — (no equivalent; unused) | 0 |
| Reference exploration / Body | Inter Regular 14/22 ls 0 | Body/Default | 11 |
| Reference exploration / Heading | Bricolage Grotesque SemiBold 20/28 ls 0 | — (no equivalent; unused) | 0 |
| Reference exploration / Small | Inter Regular 13/20 ls 0 | Body/Small | 6 |
| Reference exploration / Strong | Inter Semi Bold 14/20 ls 0 | Body/Strong, Action/Button, Number/Default | 6 |
| Reference exploration / Nav | Inter Medium 14/20 ls 0 | Navigation/Item | 0 |
| Reference exploration / SmallStrong | Inter Semi Bold 13/18 ls 0 | Label/Strong | 6 |
| Reference exploration / Caption | Inter Regular 12/16 ls 0 | Caption/Default | 7 |
| Reference exploration / Brand | Bricolage Grotesque SemiBold 17/24 ls 0 | — (no equivalent; unused) | 0 |
| Reference exploration / Label | Inter Medium 13/20 ls 0 | Label/Default | 12 |
| Reference exploration / Metric | Bricolage Grotesque Bold 40/44 ls 0 | — (no equivalent; unused) | 0 |
| Reference exploration / Count | Bricolage Grotesque SemiBold 28/36 ls 0 | Metric/Compact | 0 |
| Reference exploration / Subheading | Bricolage Grotesque Medium 18/24 ls 0 | Heading/Card | 1 |
| Reference exploration / V2 / Page title | Bricolage Grotesque SemiBold 44/52 ls 0 | Display/Page title | 1 |
| Reference exploration / V2 / Featured metric | Bricolage Grotesque Bold 60/64 ls 0 | Metric/Featured | 1 |
| Reference exploration / V2 / Secondary metric | Bricolage Grotesque SemiBold 36/40 ls 0 | Display/Page title compact, Metric/Standard | 2 |
| Reference exploration / V2 / Section title | Bricolage Grotesque SemiBold 22/28 ls 0 | Heading/Section | 4 |
| Reference exploration / V2 / Chart value | Inter Semi Bold 14/20 ls 0 | Body/Strong, Action/Button, Number/Default | 5 |
| Reference exploration / V2 / Records value | Inter Semi Bold 14/20 ls 0 | Body/Strong, Action/Button, Number/Default | 5 |
| Reference exploration / V2 / Navigation group | Inter Semi Bold 12/16 ls 0 | Navigation/Group | 3 |
| Reference exploration / V2 / Supporting copy | Inter Regular 14/20 ls 0 | Body/Supporting | 2 |
| Reference exploration / V2 / Lowest day metric | Bricolage Grotesque SemiBold 34/38 ls 0 | Metric/Insight | 1 |
| Reference exploration / V2 / Wordmark | Bricolage Grotesque SemiBold 15/20 ls 0 | Brand/Wordmark | 1 |
| BS2 V1 / Display | Bricolage Grotesque SemiBold 44/52 ls 0 | Display/Page title | 5 |
| BS2 V1 / Feature | Bricolage Grotesque Bold 60/64 ls 0 | Metric/Featured | 3 |
| BS2 V1 / Metric | Bricolage Grotesque SemiBold 36/40 ls 0 | Display/Page title compact, Metric/Standard | 23 |
| BS2 V1 / Section | Bricolage Grotesque SemiBold 22/28 ls 0 | Heading/Section | 27 |
| BS2 V1 / Title | Bricolage Grotesque Medium 18/24 ls 0 | Heading/Card | 0 |
| BS2 V1 / Body | Inter Regular 14/22 ls 0 | Body/Default | 54 |
| BS2 V1 / Label | Inter Medium 13/20 ls 0 | Label/Default | 69 |
| BS2 V1 / Strong | Inter Semi Bold 14/20 ls 0 | Body/Strong, Action/Button, Number/Default | 55 |
| BS2 V1 / Small | Inter Regular 13/20 ls 0 | Body/Small | 49 |
| BS2 V1 / Caption | Inter Regular 12/16 ls 0 | Caption/Default | 30 |
| BS2 V1 / Nav | Inter Medium 14/20 ls 0 | Navigation/Item | 0 |
| BS2 V1 / Brand | Bricolage Grotesque SemiBold 15/20 ls 0 | Brand/Wordmark | 0 |
| BS2 Foundations / Display/Page desktop | Bricolage Grotesque SemiBold 44/52 ls 0 | Display/Page title | 0 |
| BS2 Foundations / Display/Page compact | Bricolage Grotesque SemiBold 36/40 ls 0 | Display/Page title compact, Metric/Standard | 0 |
| BS2 Foundations / Display/Page mobile | Bricolage Grotesque SemiBold 32/40 ls 0 | Display/Page title mobile | 0 |
| BS2 Foundations / Heading/Section | Bricolage Grotesque SemiBold 22/28 ls 0 | Heading/Section | 0 |
| BS2 Foundations / Heading/Subheading | Bricolage Grotesque Medium 18/24 ls 0 | Heading/Card | 0 |
| BS2 Foundations / Metric/Featured | Bricolage Grotesque Bold 60/64 ls 0 | Metric/Featured | 0 |
| BS2 Foundations / Metric/Standard | Bricolage Grotesque SemiBold 36/40 ls 0 | Display/Page title compact, Metric/Standard | 0 |
| BS2 Foundations / Metric/Insight | Bricolage Grotesque SemiBold 34/38 ls 0 | Metric/Insight | 0 |
| BS2 Foundations / Metric/Compact | Bricolage Grotesque SemiBold 28/36 ls 0 | Metric/Compact | 0 |
| BS2 Foundations / Body/Large | Inter Regular 16/24 ls 0 | Body/Large | 0 |
| BS2 Foundations / Body/Default | Inter Regular 14/22 ls 0 | Body/Default | 0 |
| BS2 Foundations / Body/Small | Inter Regular 13/20 ls 0 | Body/Small | 0 |
| BS2 Foundations / Label/Default | Inter Medium 13/20 ls 0 | Label/Default | 0 |
| BS2 Foundations / Label/Caption | Inter Regular 12/16 ls 0 | Caption/Default | 0 |
| BS2 Foundations / Action/Button | Inter Semi Bold 14/20 ls 0 | Body/Strong, Action/Button, Number/Default | 0 |
| BS2 Foundations / Navigation/Item | Inter Medium 14/20 ls 0 | Navigation/Item | 0 |
| BS2 Foundations / Navigation/Group | Inter Semi Bold 12/16 ls 0 | Navigation/Group | 0 |
| BS2 Foundations / Table/Cell | Inter Regular 14/22 ls 0 | Body/Default | 0 |
| BS2 Foundations / Table/Number | Inter Semi Bold 14/20 ls 0 | Body/Strong, Action/Button, Number/Default | 0 |
| BS2 Foundations / Support/Helper | Inter Regular 13/20 ls 0 | Body/Small | 0 |
| BS2 Foundations / Support/Status | Inter Medium 13/20 ls 0 | Label/Default | 0 |
| BS2 Foundations / Brand/Wordmark | Bricolage Grotesque SemiBold 15/20 ls 0 | Brand/Wordmark | 0 |

## Effect styles

| V1 style | Spec | Library style |
|---|---|---|
| BS2 V1 / Elevation / Overlay | `DROP_SHADOW:0,8,24,0,#17261F1F` | Elevation/Overlay legacy |
| BS2 Foundations / Elevation / Base | `none` | Elevation/Flat |
| BS2 Foundations / Elevation / Raised | `DROP_SHADOW:0,3,10,0,#18261F12` | Elevation/Raised |
| BS2 Foundations / Elevation / Overlay | `DROP_SHADOW:0,8,24,0,#18261F1F` | Elevation/Overlay |

## Icon strokes (unbound in approved frames)

All unbound paints in the approved frames are icon vector strokes. Every colour equals a library token value; none is off-palette. Rebinding is a Phase 6 migration task (frames are frozen until then).

| Raw colour | Count | Rebind to |
|---|---|---|
| #FFFFFF | 6 | `Icon/Inverse` |
| #175442 | 26 | `Icon/Selected (= Attendance/Present ink, Feedback/Success ink)` |
| #4C5E54 | 110 | `Icon/Default` |
| #704817 | 10 | `Attendance/Late ink (= Feedback/Warning ink)` |
| #9D2F3D | 9 | `Attendance/Absent ink (= Feedback/Danger ink)` |
| #334E79 | 4 | `Feedback/Info ink` |
| #18261F | 1 | `Icon/Strong` |

| Stroke weight | Count | Reading |
|---|---|---|
| 1.0312 | 1 | 15 px at 1.65 |
| 1.0625 | 77 | 15 px at 1.7 |
| 1.1 | 3 | 16 px at 1.65 |
| 1.1687 | 1 | 17 px at 1.65 |
| 1.2375 | 11 | 18 px at 1.65 |
| 1.275 | 64 | 18 px at 1.7, 17 px at 1.8 |
| 1.3062 | 1 | 19 px at 1.65 |
| 1.4167 | 7 | 20 px at 1.7 |
| 1.8 | 1 | 24 px at 1.8 |

Two stroke families exist in approved work: Principal V2 at 1.65 per 24 px, Teacher attendance and Principal 1280/768/390/states at 1.70 per 24 px (drawer close 1.80). Icon render sizes include off-scale 15, 17 and 19 px. Library icons keep 1.65 (1.70 for Menu, Book, Alert, Close) per V1 components; normalisation is CR-07, sizes to the 16/18/20/24 scale is a Phase 6 migration note.
