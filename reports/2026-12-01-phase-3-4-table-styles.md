# Phase 3.4 — Frontend uniform table styles (CSS-only): §5.4 spec-compliance corrections & verification

**Date:** 2026-12-01
**Branch:** `feat/phase-3-4-table-styles`
**Status:** The `minimal` / `boxed` CSS was corrected to fully match the owner-approved §5.4 visual specifications (Option B — correct the CSS to the approved spec; no design reopening). Verified end-to-end (CDP computed-style + screenshots) and mirrored into the repo snapshot. **Owner acceptance of the 3.4 result is NOT claimed** — the owner still approves the 3.4 result before 3.5 (roadmap §5.4 owner-approval point).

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
   matches the approved §5.4 spec.
2. On approval, authorize the merge of `feat/phase-3-4-table-styles` into `main` (separate
   merge authorization, per project rules) and proceed to Phase 3.5.

