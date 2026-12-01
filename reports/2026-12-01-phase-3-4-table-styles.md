# Phase 3.4 — Frontend uniform table styles (CSS-only): §5.4 spec-compliance corrections & verification

**Date:** 2026-12-01
**Branch:** `feat/phase-3-4-table-styles`
**Status:** **COMPLETE — OWNER ACCEPTED (2026-12-01).** The `minimal` / `boxed` CSS was corrected to fully match the owner-approved §5.4 visual specifications (Option B — correct the CSS to the approved spec; no design reopening), including the final `boxed` independent row-box correction (§9). Verified end-to-end (CDP computed-style + screenshots) and mirrored into the repo snapshot. The owner then **manually verified** the final result (visual review, real mobile, Persian WooCommerce compatibility) and **accepts Phase 3.4** — see **§10**.

> **Final Boxed correction (2026-12-01, branch `fix/phase-3-4-boxed-row-cards`):** the
> `boxed` style was further corrected so each attribute row renders as an **independent
> visual box** (thin perimeter border, 4px rounded corners, visible inter-row spacing). The
> prior `boxed` used the native collapsed border model with only an outer table border plus
> horizontal separators — it did **not** satisfy the §5.4 "independent row box" requirement.
> See **§9** for the full record (technique, CSS, CDP evidence, geometry, screenshots,
> regression).

---

## 1. Summary

Phase 3.4 provides the three uniform table styles (`default` / `minimal` / `boxed`) applied
**CSS-only** to the native WooCommerce product attributes table
(`.woocommerce-product-attributes.shop_attributes`), uniformly to **all** product attributes
regardless of source (D34, D42).

The prior implementation was **border-only**: it changed only physical border properties and
did **not** remove the native zebra striping, set a uniform white background, use semibold
labels, or increase vertical padding — a deviation from the approved §5.4 spec (recorded in
the prior report's §6.1). This session corrected the `minimal` / `boxed` CSS to fully match
the approved §5.4 visual specifications:

- **Uniform white background** on the table, its rows, **and its cells** — removing the native
  alternating (zebra) row backgrounds. The cell-level rules are required because WooCommerce
  applies the zebra background to the `th`/`td` cells, not the `tr` row.
- **Semibold labels** (`font-weight: 600`) and **regular-weight values** (`font-weight: 400`).
- **Increased vertical cell padding** (`14px 15px`, was native `10.5px 15px`).
- **Preserved** the approved Minimal vs Boxed border differences (no vertical separators;
  `boxed` adds a clear outer border).
- **`default` untouched** — no GPA CSS, no body class; the native appearance (including the
  native zebra) is preserved exactly.

The corrected CSS was verified end-to-end with CDP computed-style checks (correct fixtures
**17601** simple / **17602** variable; cell-level zebra inspection) and screenshots, then
mirrored into the repo snapshot and committed.

---

## 2. Scope of this task

- Correct the `minimal` / `boxed` CSS to fully match the approved §5.4 visual spec.
- Verify the corrected CSS with CDP computed-style checks (correct fixtures; cell-level
  zebra inspection) and capture screenshots for all three styles.
- Mirror the corrected CSS into the repo snapshot.
- Commit and push on `feat/phase-3-4-table-styles`.
- Report results **without** claiming owner acceptance.

Constraints honored: **no** PHP rendering changes, **no** template overrides, **no**
JavaScript changes, **no** product metadata changes. All changes are CSS-only, scoped to the
GPA body classes and the native `.woocommerce-product-attributes.shop_attributes` table.
RTL and `persian-woocommerce` compatibility preserved.

---

## 3. Changed files (this task)

| File | Change | Notes |
|------|--------|-------|
| `snapshots/blocksy-child/assets/css/ani-group-product-attributes-styles.css` | **Modified** | Corrected the `minimal` / `boxed` styles to fully match §5.4: uniform white background (table + rows + cells, removing the native zebra), semibold labels, regular values, increased vertical padding. Mirrors live. |

The live theme file (source of truth, **edited in this task**):
- `/home/ramin/Local Sites/anishop/app/public/wp-content/themes/blocksy-child/assets/css/ani-group-product-attributes-styles.css`

`styles.php` and `bootstrap.php` were **unchanged** in this task (already identical between
snapshot and live). `config.php`, `admin.php`, and `product.php` were already identical.

**Snapshot ↔ live parity:** after the mirror, `diff` confirmed the snapshot CSS is
byte-identical to the live CSS; `styles.php` and `bootstrap.php` are identical.

---

## 4. CSS corrections (what changed)

### 4.1 Uniform white background (zebra removal)
The prior CSS set `background: #fff` on the `table` and `tr` elements, but WooCommerce applies
the zebra background to the **cells** (`th`/`td`), not the row:
- `table.shop_attributes tr:nth-child(2n) td` (specificity 0,2,3)
- `.woocommerce table.shop_attributes tr:nth-child(2n) th` (specificity 0,3,3)

The corrected CSS adds cell-level rules (in addition to the existing `table`/`tr` rules):
- `background-color: #fff` on `th` and `td` (specificity 0,3,2) — overrides the `td` zebra rule.
- `background-color: #fff` on `tr:nth-child(2n) th` and `tr:nth-child(2n) td` (specificity
  0,4,2) — overrides **both** the `td` (0,2,3) and `th` (0,3,3) zebra rules, so the override
  holds regardless of stylesheet load order.

### 4.2 Semibold labels, regular values
- `th { font-weight: 600 }` (semibold labels)
- `td { font-weight: 400 }` (regular values)

### 4.3 Increased vertical padding
- `th, td { padding: 14px 15px }` (was native `10.5px 15px`)

### 4.4 Preserved Minimal vs Boxed differences
- `minimal`: no vertical (left/right) borders; horizontal (top/bottom) separators in the
  lighter `#e9eef3`; no outer table border.
- `boxed`: `#d3dde4` outer border; internal `#e9eef3` horizontal separators; the last row's
  bottom border is dropped so the outer bottom edge is the closing line.

### 4.5 `default` untouched
- `default` enqueues **no** GPA CSS and adds **no** body class — the native appearance
  (including the native zebra) is preserved exactly.

### 4.6 Unchanged module logic (`styles.php`)
- `ani_gpa_get_table_style()` — reads the validated `table_style` via the single validation
  authority `ani_gpa_get_settings()`; falls back to `default`.
- `ani_gpa_table_style_is_custom()` — true only for `minimal` / `boxed`.
- `ani_gpa_add_body_class()` (`body_class` filter) — adds `ani-gpa-style-minimal` or
  `ani-gpa-style-boxed` to `<body>` **only** on single product pages and only for non-default
  styles. No class for `default` (feature-off).
- `ani_gpa_enqueue_frontend_styles()` (`wp_enqueue_scripts`, priority 20) — enqueues the
  registered `ani-group-product-attributes-styles` handle **only** on single product pages and
  only for non-default styles.

---

## 5. Verification

### 5.1 Static checks — PASS
- CSS brace balance: 12 open / 12 close (balanced).
- `php -l styles.php` → No syntax errors (unchanged).
- `php -l bootstrap.php` → No syntax errors (unchanged).
- `require_once` wiring in `bootstrap.php`: exactly 4 lines (config, admin, product, styles);
  the `styles.php` require appears **exactly once**.
- No duplicate hooks: a single `body_class` filter (`ani_gpa_add_body_class`) and a single
  `wp_enqueue_scripts` enqueue (`ani_gpa_enqueue_frontend_styles`, priority 20) in the module;
  the handle `ani-group-product-attributes-styles` is registered once (bootstrap.php) and
  enqueued once (styles.php) — names match.
- No frontend JavaScript is enqueued by the module's frontend path.
- Snapshot ↔ live parity: `diff` confirms the snapshot CSS is byte-identical to the live CSS;
  `styles.php` and `bootstrap.php` are identical.

### 5.2 CDP computed-style verification (corrected fixtures + cell-level zebra inspection) — PASS
Fixtures: **17601** (simple, 8 attribute rows) and **17602** (variable, 3 attribute rows).
`[CDP/HEADLESS EVIDENCE — NOT REAL-MOBILE VERIFIED]`

The zebra check inspects the **cell** backgrounds in an even row (2n) and an odd row (2n-1),
because WooCommerce applies the zebra to the `th`/`td` cells, not the `tr` row.

| Style | Body class | Even-row th/td bg | Odd-row th/td bg | th weight | td weight | th/td padding | Vertical borders |
|-------|-----------|-------------------|------------------|-----------|-----------|---------------|------------------|
| `default` | **none** | `rgba(242,244,247,0.5)` (native zebra) | `rgba(0,0,0,0)` (transparent) | 500 | 400 | 10.5px 15px | `#E1E8ED` (native) |
| `minimal` | `ani-gpa-style-minimal` | `rgb(255,255,255)` (white) | `rgb(255,255,255)` (white) | 600 | 400 | 14px 15px | `0px` (removed) |
| `boxed` | `ani-gpa-style-boxed` | `rgb(255,255,255)` (white) | `rgb(255,255,255)` (white) | 600 | 400 | 14px 15px | `0px` internal; `#D3DDE4` outer |

Key confirmations:
- **Zebra removed:** even-row `th`/`td` cells compute to `rgb(255,255,255)` for both `minimal`
  and `boxed` (was `rgba(242,244,247,0.5)` natively).
- **Default unaffected:** no GPA body class; even-row cells retain the native zebra
  `rgba(242,244,247,0.5)`; native borders/weights/padding preserved.
- **Semibold labels / regular values:** `th` weight 600, `td` weight 400 for both custom styles.
- **Increased vertical padding:** `14px 15px` (was native `10.5px 15px`).
- **No vertical borders:** `th`/`td` left borders `0px` for both custom styles; `boxed` adds a
  `#D3DDE4` outer border (table top/left `1px`).
- **Boxed last-row:** bottom border dropped (`0px none`) so the outer bottom edge is the
  closing line.
- `border-collapse` remains `collapse` in all three styles (native default; not overridden).

### 5.3 Screenshots (desktop 1440px + mobile 390px) — captured
- `v2-{default,minimal,boxed}-{simple,variable}-{desktop,mobile}.png` in `temp/phase-3-4/`
  (12 screenshots).
- The three styles are visually distinct; RTL layout preserved.

### 5.4 Live state restored
- The Theme Mod `anishop_gpa_settings` is `{"table_style":"boxed","version":1}` (the original
  value) after verification.

---

## 6. Risks & open questions

### 6.1 Spec-compliance — RESOLVED
The prior report's §6.1 note (border-only CSS deviating from the §5.4 spec) is **resolved**:
the corrected CSS now sets a uniform white background (removing the native zebra), uses
semibold labels, and increases vertical padding, fully matching the approved §5.4 visual
specifications. Verified in §5.2.

### 6.2 Real-mobile verification not performed
All frontend evidence is CDP/headless. Per project rules, CDP success does not imply
real-mobile success. Real-device (iPhone 12 Pro via Local Live Link) verification of the three
styles is recommended before final acceptance.

### 6.3 `persian-woocommerce` coexistence
The styled table was verified on the live site with `persian-woocommerce` active (no breakage
observed in the CDP runs), but a dedicated compatibility pass is listed under Phase 3.5
(roadmap §5.5, R6).

---

## 7. Not verified / not done in this task
- Owner acceptance of the 3.4 result (explicitly **not** claimed).
- Real-mobile (physical device) verification.
- i18n / asset finalization / full-module regression (Phase 3.5).

---

## 8. Next steps (for owner decision)
1. Review the three styles (screenshots in `temp/phase-3-4/`) and confirm the corrected CSS
   matches the approved §5.4 spec — including the final `boxed` row-box correction in §9.
2. On approval, authorize the merge of `fix/phase-3-4-boxed-row-cards` (which contains the
   `feat/phase-3-4-table-styles` history plus the boxed row-box correction) into `main`
   (separate merge authorization, per project rules) and proceed to Phase 3.5.

---

## 9. Final Boxed Style Correction — independent row boxes (2026-12-01)

> **Branch:** `fix/phase-3-4-boxed-row-cards` (created from `feat/phase-3-4-table-styles`
> at `63b71ba`). **Scope:** CSS-only, `boxed` rules only. No PHP, no `styles.php` /
> `bootstrap.php`, no template overrides, no HTML/DOM changes, no custom renderer, no
> JavaScript, no product metadata / REST changes, no `minimal` / `default` changes.

### 9.1 Why the previous `boxed` implementation did not satisfy §5.4

The approved §5.4 spec requires that **each attribute row appears as an independent visual
box** with a thin perimeter border, a **4px border radius**, and **visible spacing between
rows**. The prior `boxed` CSS (commit `63b71ba`) did not achieve this:

- It kept the native `border-collapse: collapse` model, in which **adjacent borders merge**
  and **`border-spacing` is ignored** — so no inter-row gap could be produced.
- It applied a single **outer table border** (`border: 1px solid #d3dde4`) plus **horizontal
  cell separators** (`border-bottom: 1px solid #e9eef3`), with the last row's bottom border
  dropped. The result was one bordered table with horizontal rules — **not** independent
  row boxes.
- It set **no `border-radius`** anywhere, so there were no rounded corners.

CDP investigation of the prior state confirmed: `border-collapse: collapse`,
`border-spacing: 0px`, `tableBorderRadius: 0px`, and **`interRowGaps: [0,0,0,0,0,0,0]`**
(no geometric gap between any adjacent rows). This is a clear deviation from §5.4.

### 9.2 The CSS-only technique selected

Switch the table to the **separate border model** for `boxed` only, and build each row box
from its two cells:

- `border-collapse: separate` — required so that `border-spacing` and cell `border-radius`
  render as independent boxes (the native `collapse` model ignores both).
- `border-spacing: 0 8px` — **0** horizontal spacing (the label and value columns stay
  flush, so there is no gap or divider between them) and **8px** vertical spacing (the
  visible gap between rows).
- `border: 0` on the table — the table's own border is removed; each row box provides its
  own perimeter.
- `background: transparent` on the table and `tr` — the inter-row gap shows the page
  background, so the row boxes appear to float. The cells keep the white background from the
  Common section.
- **Every cell** gets `border-top` + `border-bottom` (`1px solid #d3dde4`) and **no**
  left/right border (no internal vertical divider between label and value).
- **First cell (`th`)** — the **right** edge of the row in RTL — gets `border-right`
  (`1px solid #d3dde4`) + `border-top-right-radius: 4px` + `border-bottom-right-radius: 4px`.
- **Last cell (`td`)** — the **left** edge of the row in RTL — gets `border-left`
  (`1px solid #d3dde4`) + `border-top-left-radius: 4px` + `border-bottom-left-radius: 4px`.

Together the two cells form a single rounded rectangle per row: the `th` supplies the right
edge + right corners, the `td` supplies the left edge + left corners, and the shared
top/bottom borders close the box.

### 9.3 Why it works with the actual table markup and browser behavior

- **Native markup** (WooCommerce `product-attributes.php`, v9.3.0): each row is
  `<tr><th class="…__label">Label</th><td class="…__value">Value</td></tr>` — exactly two
  cells, `th` first, `td` last. The browser auto-inserts a `<tbody>`. So `th` is always the
  first cell and `td` always the last cell; the two-cell box model is reliable.
- **RTL geometry** (CDP-verified): in the live RTL layout the `th` (label) is physically on
  the **right** (`thRect.left ≈ 1105`, `right ≈ 1357`) and the `td` (value) on the **left**
  (`tdRect.left ≈ 67`, `right ≈ 1105`). Assigning the right border/corners to `th` and the
  left border/corners to `td` therefore produces a correctly-oriented box in RTL.
- **Specificity:** the global `table { border-collapse: collapse }` and
  `table { border-spacing: 0px }` rules (specificity 0,0,1) are overridden by the
  `.ani-gpa-style-boxed .woocommerce-product-attributes.shop_attributes` rules (specificity
  0,3,0). CDP confirmed the computed values are `separate` / `0px 8px` for `boxed` and
  `collapse` / `0px` for `default` / `minimal`.
- **No `display` change:** the table, `tbody`, `tr`, `th`, and `td` keep their native
  `table` / `table-row-group` / `table-row` / `table-cell` display values (CDP-verified), so
  native table semantics, the two-column layout, and responsive behavior are preserved. No
  `display:block/flex/grid`, no pseudo-element boxes, no `border-radius` on `tr`.

### 9.4 Exact CSS changes

Only the `boxed` section of
`assets/css/ani-group-product-attributes-styles.css` was replaced (plus the file-header
comment describing `boxed`). The `Common` and `Minimal` sections are **unchanged**.

```css
/* Boxed — independent row boxes (cards) */
.ani-gpa-style-boxed .woocommerce-product-attributes.shop_attributes {
	border-collapse: separate;
	border-spacing: 0 8px;
	border: 0;
	background: transparent;
}
.ani-gpa-style-boxed .woocommerce-product-attributes.shop_attributes tr {
	background: transparent;
}
.ani-gpa-style-boxed .woocommerce-product-attributes.shop_attributes th,
.ani-gpa-style-boxed .woocommerce-product-attributes.shop_attributes td {
	border-top: 1px solid #d3dde4;
	border-bottom: 1px solid #d3dde4;
	border-left: 0;
	border-right: 0;
}
.ani-gpa-style-boxed .woocommerce-product-attributes.shop_attributes th {
	border-right: 1px solid #d3dde4;
	border-top-right-radius: 4px;
	border-bottom-right-radius: 4px;
}
.ani-gpa-style-boxed .woocommerce-product-attributes.shop_attributes td {
	border-left: 1px solid #d3dde4;
	border-top-left-radius: 4px;
	border-bottom-left-radius: 4px;
}
```

### 9.5 CDP computed-style evidence (boxed)

Fixtures: **17601** (simple, 8 rows) and **17602** (variable, 3 rows).
`[CDP/HEADLESS EVIDENCE — NOT REAL-MOBILE VERIFIED]`

| Property | `boxed` (both fixtures) |
|----------|-------------------------|
| `border-collapse` | `separate` |
| `border-spacing` | `0px 8px` |
| table border (all 4 sides) | `0px none` (removed) |
| `th` top / bottom / right border | `1px solid rgb(211,221,228)` (#d3dde4) |
| `th` left border | `0px none` (no internal divider) |
| `td` top / bottom / left border | `1px solid rgb(211,221,228)` (#d3dde4) |
| `td` right border | `0px none` (no internal divider) |
| `th` top-right / bottom-right radius | `4px` / `4px` |
| `td` top-left / bottom-left radius | `4px` / `4px` |
| table / `tr` background | `rgba(0,0,0,0)` (transparent) |
| `th` / `td` background (odd **and** even rows) | `rgb(255,255,255)` (uniform white) |
| `th` font-weight / `td` font-weight | `600` / `400` |
| `th` / `td` padding | `14px 15px` |
| `box-shadow` (table) | `none` |
| `direction` | `rtl` |
| `docScrollWidth` / `docClientWidth` | `1425` / `1425` (no horizontal overflow) |

All §5 required behaviors are satisfied: (1) each row has its own perimeter border;
(2) 4px rounded corners; (3) visible inter-row gap; (4) native two-column layout;
(5) no vertical divider; (6) uniform white cells; (7) semibold labels; (8) regular values;
(9) `14px 15px` padding; (10) no shadows; (11) RTL correct; (12) no horizontal overflow.

### 9.6 Geometric measurements (real gaps between rows)

CDP `getBoundingClientRect()` on each `<tr>` (simple fixture, 8 rows):

| Row | top (px) | bottom (px) | height (px) |
|-----|----------|-------------|-------------|
| 1 | 1769.28 | 1824.03 | 54.75 |
| 2 | 1832.03 | 1886.78 | 54.75 |
| 3 | 1894.78 | 1949.53 | 54.75 |
| 4 | 1957.53 | 2012.28 | 54.75 |
| 5 | 2020.28 | 2075.03 | 54.75 |
| 6 | 2083.03 | 2137.78 | 54.75 |
| 7 | 2145.78 | 2200.53 | 54.75 |
| 8 | 2208.53 | 2263.28 | 54.75 |

**Inter-row gaps** (`row[i].top − row[i−1].bottom`): **`[8, 8, 8, 8, 8, 8, 8]`** — a real,
measured **8px** gap between every pair of adjacent row boxes (was `[0,0,0,0,0,0,0]` before).
Variable fixture (3 rows): gaps **`[8, 8]`**. This is geometric evidence of genuine spacing,
not merely separated borders.
### 9.7 Screenshots (filenames and viewports)

All in `temp/phase-3-4/`. Desktop = 1440px; mobile = 390px CDP viewport
(`[CDP/HEADLESS EVIDENCE — NOT REAL-MOBILE VERIFIED]` — a CDP mobile viewport is **not**
real-device verification).

- **Boxed (corrected):** `boxed-boxed-simple-desktop.png`, `boxed-boxed-simple-mobile.png`,
  `boxed-boxed-variable-desktop.png`, `boxed-boxed-variable-mobile.png`.
- **Cropped table close-ups (2× scale):** `boxed-crop-simple.png`, `boxed-crop-variable.png`
  (boxed), `boxed-crop-default.png`, `boxed-crop-minimal.png` (regression comparison).
- **Regression full-page:** `boxed-default-{simple,variable}-{desktop,mobile}.png`,
  `boxed-minimal-{simple,variable}-{desktop,mobile}.png`.

The cropped boxed screenshots clearly show independent rounded row boxes with visible white
gaps between them; the label is on the right (RTL) and the value on the left.

### 9.8 Default and Minimal regression results

| Check | `default` | `minimal` |
|-------|-----------|-----------|
| GPA body class | **none** | `ani-gpa-style-minimal` |
| GPA CSS enqueued | **no** | yes |
| `border-collapse` | `collapse` (native) | `collapse` (native) |
| Even-row `th`/`td` bg | `rgba(242,244,247,0.5)` (**native zebra preserved**) | `rgb(255,255,255)` (uniform white) |
| Vertical (left/right) cell borders | `1px` (native) | `0px` (removed) |
| Row corner radii | `0px` | `0px` (**did not acquire boxed radii**) |
| Inter-row gaps | `[0,0,…]` | `[0,0,…]` (**did not acquire boxed spacing**) |
| `th` / `td` font-weight | `500` / `400` (native) | `600` / `400` |
| `th` / `td` padding | `10.5px 15px` (native) | `14px 15px` |

`default` is byte-for-byte the native appearance (no GPA CSS, no body class, native zebra +
borders). `minimal` is unchanged from the accepted implementation (uniform white, no vertical
borders, subtle horizontal separators, no radii, no inter-row spacing). Neither style
accidentally acquired the boxed row radii or inter-row spacing.

### 9.9 Remaining limitations

- **Real-mobile not verified:** all evidence is CDP/headless; physical-device (iPhone 12 Pro
  via Local Live Link) verification of the boxed row boxes is recommended before final
  acceptance (project rule: CDP success ≠ real-mobile success).
- **`persian-woocommerce` coexistence:** the boxed table was verified on the live site with
  `persian-woocommerce` active (no breakage observed in the CDP runs); a dedicated
  compatibility pass remains under Phase 3.5 (roadmap §5.5, R6).
- **Owner acceptance:** recorded subsequently in **§10** (2026-12-01) — the owner manually
  verified the final result and accepts Phase 3.4.
---

## 10. Formal Owner Acceptance (2026-12-01)

The project owner has **manually verified** the final Phase 3.4 implementation and **accepts
Phase 3.4**. This section records the owner's acceptance. It is distinct from the CDP/headless
verification performed by Cline in §5–§9: the items below are **owner-confirmed** (manual,
including real-device), not Cline-performed.

| Item | Result | Source |
|------|--------|--------|
| Phase 3.4 status | **COMPLETE** | Owner |
| Acceptance status | **OWNER ACCEPTED** | Owner |
| Acceptance date | **2026-12-01** | Owner |
| Visual review | **PASSED** | Owner (manual) |
| Real mobile testing | **PASSED** | Owner (manual, real device) |
| Persian WooCommerce compatibility | **PASSED** | Owner (manual) |

**Provenance note:** Cline performed the CDP/headless computed-style, geometry, and screenshot
verification recorded in §5–§9 (`[CDP/HEADLESS EVIDENCE — NOT REAL-MOBILE VERIFIED]`). The
**real mobile** and **Persian WooCommerce compatibility** confirmations above are
**owner-confirmed** manual results; Cline did **not** independently perform the owner's manual
real-device or compatibility tests.

**Consequence:** Phase 3.4 is now **COMPLETE — OWNER ACCEPTED**. The owner has authorized
recording this acceptance and merging the completed Phase 3.1–3.4 implementation into `main`
(see the merge report). Phase 3.5 may proceed after the merge.
