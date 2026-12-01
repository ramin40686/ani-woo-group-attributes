# Phase 3.4 — Frontend uniform table styles (CSS-only): snapshot mirror & commit

**Date:** 2026-12-01
**Branch:** `feat/phase-3-4-table-styles`
**Status:** Implementation complete and verified; mirrored into the repo snapshot and committed. **Owner acceptance of the 3.4 result is NOT claimed** — the owner still approves the 3.4 result (all three styles verified end-to-end) before 3.5 (roadmap §5.4 owner-approval point).

---

## 1. Summary

Phase 3.4 provides the three uniform table styles (`default` / `minimal` / `boxed`) applied
**CSS-only** to the native WooCommerce product attributes table
(`.woocommerce-product-attributes.shop_attributes`), uniformly to **all** product attributes
regardless of source (D34, D42).

The live implementation (created in a prior session) was:
1. Re-verified end-to-end against the current live CSS (CDP computed-style + screenshots).
2. Mirrored into the repo child-theme snapshot (`snapshots/blocksy-child/`).
3. Statically checked.
4. Committed and pushed on `feat/phase-3-4-table-styles`.

This report records the verification evidence and the snapshot mirror. It does **not** claim
owner acceptance of the 3.4 result.

---

## 2. Scope of this task

- Mirror the live Phase 3.4 implementation into the repo snapshot.
- Confirm the snapshot files match the live files (only intended Phase 3.4 changes present).
- Run static checks on the snapshot PHP.
- Commit and push on `feat/phase-3-4-table-styles`.
- Report results **without** claiming owner acceptance.

No new features were implemented. No production code was changed in this task (the live
implementation already existed; this task only mirrored it into the snapshot and committed).

---

## 3. Changed files (this task)

All changes are in the repo child-theme snapshot (`snapshots/blocksy-child/`), mirroring the
live theme:

| File | Change | Notes |
|------|--------|-------|
| `snapshots/blocksy-child/inc/ani-group-product-attributes/styles.php` | **Created** | Frontend table-style logic (body class + conditional enqueue). Mirrors live. |
| `snapshots/blocksy-child/inc/ani-group-product-attributes/bootstrap.php` | **Modified** (+1 line) | Added `require_once __DIR__ . '/styles.php';` (line 31). Mirrors live. |
| `snapshots/blocksy-child/assets/css/ani-group-product-attributes-styles.css` | **Created** | The `minimal` / `boxed` stylesheets. Mirrors live. |

The live theme files (source of truth, unchanged in this task):
- `/home/ramin/Local Sites/anishop/app/public/wp-content/themes/blocksy-child/inc/ani-group-product-attributes/styles.php`
- `/home/ramin/Local Sites/anishop/app/public/wp-content/themes/blocksy-child/inc/ani-group-product-attributes/bootstrap.php`
- `/home/ramin/Local Sites/anishop/app/public/wp-content/themes/blocksy-child/assets/css/ani-group-product-attributes-styles.css`

**Snapshot ↔ live parity:** after the mirror, `diff` confirmed all three snapshot files are
byte-identical to their live counterparts. The only delta between the pre-mirror snapshot and
the live theme was the single added `require_once` line in `bootstrap.php` plus the two new
files. `config.php`, `admin.php`, and `product.php` were already identical (no changes).

---

## 4. Implementation (what the mirrored code does)

### 4.1 `styles.php`
- `ani_gpa_get_table_style()` — reads the validated `table_style` via the single validation
  authority `ani_gpa_get_settings()`; falls back to `default`.
- `ani_gpa_table_style_is_custom()` — true only for `minimal` / `boxed`.
- `ani_gpa_add_body_class()` (`body_class` filter) — adds `ani-gpa-style-minimal` or
  `ani-gpa-style-boxed` to `<body>` **only** on single product pages and only for non-default
  styles. No class for `default` (feature-off).
- `ani_gpa_enqueue_frontend_styles()` (`wp_enqueue_scripts`, priority 20) — enqueues the
  registered `ani-group-product-attributes-styles` handle **only** on single product pages and
  only for non-default styles. Priority 20 runs after the registration (priority 10, in
  `bootstrap.php`), so the handle always exists.

### 4.2 `ani-group-product-attributes-styles.css`
- Scoped exclusively to `.woocommerce-product-attributes.shop_attributes`, gated by the
  `ani-gpa-style-minimal` / `ani-gpa-style-boxed` body classes.
- **Border-only** design: only physical border properties are changed. No background, no
  font-weight, no padding, no width, no text-align, no border-radius, no shadows, no zebra
  striping introduced.
- `default` enqueues **nothing** (no GPA CSS, no body class) — the native appearance is
  preserved exactly.
- `minimal`: removes the vertical (left/right) table + cell borders; keeps only horizontal
  (top/bottom) separators in the lighter `#e9eef3`.
- `boxed`: wraps the table in a `#d3dde4` outer border; internal rows separated by `#e9eef3`
  bottom borders; the last row's bottom border is dropped so the outer bottom edge is the
  closing line.
- The native table uses `border-collapse: collapse`; the CSS relies on that (no
  `border-spacing`).

---

## 5. Verification

### 5.1 Static checks (snapshot PHP) — PASS
- `php -l styles.php` → No syntax errors.
- `php -l bootstrap.php` → No syntax errors.
- `require_once` wiring in `bootstrap.php`: exactly 4 lines (config, admin, product, styles);
  the `styles.php` require appears **exactly once** (line 31).
- No duplicate hooks: a single `body_class` filter (`ani_gpa_add_body_class`) and a single
  `wp_enqueue_scripts` enqueue (`ani_gpa_enqueue_frontend_styles`, priority 20) in the module;
  the handle `ani-group-product-attributes-styles` is registered once (bootstrap.php) and
  enqueued once (styles.php) — names match.
- No frontend JavaScript is enqueued by the module's frontend path.

### 5.2 CDP computed-style verification (re-run this session against the current live CSS) — PASS
Fixture product **13143** (simple), Additional Information accordion expanded.
`[CDP/HEADLESS EVIDENCE — NOT REAL-MOBILE VERIFIED]`

| Style | Body class | Table border | Cell (th/td) borders | Last-row bottom |
|-------|-----------|--------------|----------------------|-----------------|
| `default` | **none** (feature-off) | `#E1E8ED` full grid (native) | `#E1E8ED` all sides (native) | `#E1E8ED` (native) |
| `minimal` | `ani-gpa-style-minimal` | `#E9EEF3` top/bottom only; left/right removed | `#E9EEF3` top/bottom only; left/right removed | `#E9EEF3` (kept) |
| `boxed` | `ani-gpa-style-boxed` | `#D3DDE4` all sides (outer border) | `#E9EEF3` bottom only; top/left/right removed | **removed** (`0px none`) |

- `default` enqueues **no** GPA CSS and adds **no** GPA body class (confirmed: body class list
  contains no `ani-gpa-style-*`).
- `border-collapse` remains `collapse` in all three styles (native default; not overridden).
- Native label/value alignment and font weights are preserved (th `500`, td `400`).

### 5.3 Screenshots (desktop 1440px + mobile 390px) — captured & visually verified
- `verify-{default,minimal,boxed}-{desktop,mobile}.png` in `temp/phase-3-4/`.
- The three styles are visually distinct; RTL layout preserved; native label/value alignment
  preserved.

### 5.4 Accordion behavior — PASS
- The Additional Information accordion `aria-expanded` toggles correctly; collapsed state uses
  `height: 0` + overflow clipping; expanded state renders the table correctly. The GPA CSS does
  not affect the native accordion mechanism.

### 5.5 Native table baseline (for the spec-compliance note in §6)
- Native table/row backgrounds: row 1 transparent, row 2 `rgba(242, 244, 247, 0.5)` — i.e. the
  native table **has** alternating (zebra) row backgrounds.
- Native label font-weight `500`, value font-weight `400`; native th padding `10.5px 15px`.

### 5.6 Live state restored
- The Theme Mod `anishop_gpa_settings` was restored to its original value
  `{"table_style":"boxed","version":1}` after verification.


---

## 6. Risks & open questions

### 6.1 Spec-compliance note — `minimal` / `boxed` do not remove the native zebra striping
The owner-approved visual specifications (roadmap §5.4) state for `minimal`:
> "Uniform **white** background for the table and its rows (removes the native alternating row
> backgrounds)."

and for `boxed`:
> "**White** background."

The implemented CSS is **border-only** (it changes only physical border properties). It does
**not** set a uniform white background, so the **native alternating row backgrounds remain
visible** in both `minimal` and `boxed` (confirmed in §5.5: the native table has zebra
striping). Likewise, the spec's "semibold labels" / "increased vertical cell padding" points
were not implemented (the CSS leaves the native `font-weight: 500` labels and native padding
unchanged).

**This is a deliberate "border-only" design choice** (recorded in the prior session's
highlights), but it **deviates from the literal approved spec** for the background/padding
points. The owner should confirm whether:
- (a) the border-only result is acceptable as the 3.4 result, or
- (b) the `minimal` / `boxed` styles should additionally set a uniform white background (and
  optionally semibold labels / increased padding) to fully match §5.4.

If (b), a small CSS addition (e.g. `background: #fff` on the table/rows for the two custom
styles) would be required and re-verified. **Not implemented in this task** (scope: mirror +
commit only).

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
- Any CSS change to add a uniform white background / semibold labels / increased padding
  (see §6.1) — out of scope for this mirror+commit task.
- i18n / asset finalization / full-module regression (Phase 3.5).

---

## 8. Next steps (for owner decision)
1. Review the three styles (screenshots in `temp/phase-3-4/`) and the §6.1 spec-compliance
   note.
2. Decide (a) accept the border-only result, or (b) require the uniform-white-background
   (and optional label/padding) additions to fully match §5.4.
3. On approval, authorize the merge of `feat/phase-3-4-table-styles` into `main` (separate
   merge authorization, per project rules) and proceed to Phase 3.5.

