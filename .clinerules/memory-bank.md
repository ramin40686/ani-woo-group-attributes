# Group Product Attributes — Memory Bank

> Project-specific memory. Keep this file current: record durable facts, decisions, and state here.

## Identity

- **Project:** WooCommerce Product Group Attributes Manager (`ani-group-product-attributes`)
- **Type:** Blocksy child-theme module (NOT a standalone plugin)
- **Store:** Anishop — `http://anishop.local` (Persian, RTL)
- **Reference:** official WooCommerce Group Attributes plugin (docs in `docs/references/`)

## Key Paths

| Item | Path |
|------|------|
| Workspace | `/home/ramin/Downloads/woo-group-attributes/` |
| WordPress | `/home/ramin/Local Sites/anishop/app/public/` |
| Child theme | `.../wp-content/themes/blocksy-child/` |
| Module target (Phase 3) | `.../blocksy-child/inc/ani-group-product-attributes/` |
| Assets target (Phase 3) | `.../blocksy-child/assets/js|css/ani-group-product-attributes*.js|css` |

## Data Model (Phase 2A.3 native-template model — decisions D28–D39)

- CPT: `ani_gpa_group` (group templates of Global Attribute definitions)
- Group meta: `_ani_gpa_group_attributes` (serialized array of ordered `pa_{slug}` references)
- Settings: Theme Mod `anishop_gpa_settings` (`table_style`: default / minimal / boxed)
- **No** GPA-specific product metadata — the product's native `_product_attributes` is the single source of truth (D30)
- **No** `ani_gpa_group_cat` taxonomy in the core — group categories are not in scope (D40, resolved 2026-11-27)
- Prefixes: PHP `ani_gpa_` / `Ani_GPA_` · CSS `.ani-gpa-` · text domain `anishop`

## Live Environment (LIVE-VERIFIED 2026-11-23)

- WP 7.1.5 · PHP 8.3.36 · WooCommerce 11.3.1 · Blocksy 2.1.62 · blocksy-companion 2.1.62 · persian-woocommerce 10.0.7 · blocksy-child 1.1.1
- Child theme: 14 `require_once` modules + `panel-builder` (see `technical-conventions.md` §2)
- Real attribute data: products use both taxonomy attributes (`pa_*`, `is_taxonomy: 1`) and custom Persian-named attributes (`is_taxonomy: 0`, URL-encoded meta keys) — see `docs/woocommerce-attributes-dev-notes.md`

## Conventions (short form — full detail in technical-conventions.md)

- Module pattern: `inc/{module}/{config,admin,render,bootstrap}.php`
- Settings: Theme Mod + single sanitizer + versioned schema
- Admin UI: Appearance → Anishop page, tabs via `anishop_admin_tabs` filter (GPA exception: submenu under WooCommerce Products, after Attributes — D43)
- Frontend JS: dependency-free vanilla IIFE + `wp_localize_script`
- Asset versioning: `filemtime`
- House style: Vazirmatn, accent `#2872FA`, radii 2/4px, flat, RTL-first
- Git: per-phase branches `phase-{N}-{slug}` → merge to `main` only after owner approval; task reports in `reports/`; child-theme snapshot in `snapshots/blocksy-child/`

## Current State

- **Phase:** 0, 0.1, 1, 1.1, 1.1.1 complete · Phase 2A.1 (architecture corrections) **COMPLETE** (2026-11-25) · Phase 2A.2 (final architecture consistency) **COMPLETE** (2026-11-25) · Phase 2A.3 (native attribute template redesign) **COMPLETE** (2026-11-25, branch `phase-2a-3-native-attribute-template-redesign`, commit `d531d2e`) · Phase 2B (runtime verification) **COMPLETE** (branch `phase-2b-runtime-verification`, commit `c63aacf`) · Phase 2B Evidence-Gap Follow-Up **COMPLETE** (branch `chore/phase-2b-evidence-gap-followup`, commit `d5279f2`) · Owner decisions Q1–Q4 finalized (D40–D43, 2026-11-27) · Owner decisions D44–D45 finalized (table_style settings UI + Load product-ID transport, 2026-11-27) · Owner decision D46 finalized (table_style relocated to the GPA admin page + Anishop Customizer navigation guide, supersedes D44, 2026-11-28) · Phase 3.1 (module foundation: CPT + admin menu + config) **COMPLETE — OWNER APPROVED** (branch `feat/phase-3-1-module-foundation`, final commit `b8c70fd`) · Phase 3.2 (Group Editor) **COMPLETE — OWNER APPROVED** (2026-11-29, branch `feat/phase-3-2-group-editor`, final HEAD `1bd190d`) · Phase 3.3 (Product Data → Attributes integration / Load) **COMPLETE — OWNER ACCEPTED** (2026-11-30, branch `feat/phase-3-3-product-load`) · Phase 3.4 (Frontend uniform table styles, CSS-only) **COMPLETE — OWNER ACCEPTED** (2026-12-01, branch `fix/phase-3-4-boxed-row-cards`, final commit `5e4f973`; owner-confirmed visual review + real mobile + Persian WooCommerce compatibility all PASSED) · Persian admin translations (GPA module) **COMPLETE — MERGED** (2026-12-01, branch `fix/persian-admin-translations`; all 87 GPA `fa_IR.po` msgids translated, `fa_IR.mo` regenerated + runtime-verified; merged into `main` 2026-12-02 as `6466ae5`)
- **Architecture (approved; Phase 3.1 + 3.2 implemented and owner-approved):** **native-template model** — GPA groups are templates of Global Attribute definitions (CPT `ani_gpa_group` + ordered `pa_{slug}` references); Load inserts native attribute rows; the product's native `_product_attributes` is the single source of truth; all attributes render through the native Additional Information tab. Decisions D28–D46; the previous A1 + B1 direction (D22) is superseded. C (delimiter normalization) remains **deferred** (D20). See `docs/architecture/phase-2a-architecture-specification.md`.
- **Documentation:** Phase 1 research docs + synthesis report; Phase 1.1 decisions D14–D23 + permanent test-environment policy; Phase 2A.3 native-template specification + decisions D28–D39; Owner decisions Q1–Q4 finalized (D40–D43, 2026-11-27); Owner decisions D44–D45 finalized (table_style settings UI + Load product-ID transport, 2026-11-27); Owner decision D46 finalized (table_style relocated to the GPA admin page + Anishop Customizer navigation guide, supersedes D44, 2026-11-28).
- **Repository:** `main` now contains the completed Phase 3.1–3.4 implementation (merged 2026-12-01 via `--no-ff` merge commit `0f8675a` from `fix/phase-3-4-boxed-row-cards` tip `3498fe1`; the merge also brought the earlier owner-approved Phase 1 / 2A.x / 2B documentation branches into `main` as ancestors). Phase 3.1 (`feat/phase-3-1-module-foundation`), 3.2 (`feat/phase-3-2-group-editor`), 3.3 (`feat/phase-3-3-product-load`), and 3.4 (`fix/phase-3-4-boxed-row-cards`) are all COMPLETE — OWNER APPROVED/ACCEPTED and merged into `main`. The Persian admin translations (`fix/persian-admin-translations`) were merged into `main` on 2026-12-02; the current `main` tip is `6466ae5`. The implementation branches are preserved (not deleted).
- **Next:** Phase 3.1–3.4 are **COMPLETE — OWNER APPROVED/ACCEPTED** and merged into `main` (2026-12-01, merge `0f8675a`); the Persian admin translations are **COMPLETE — MERGED** (2026-12-02, `6466ae5`). The 2026-12-02 final project audit (`reports/2026-12-02-final-project-audit.md`) confirms the implementation is complete and verified against code + history + live runtime. Remaining work, consolidated into the existing roadmap phases: **Phase 3.5** (module finalization — i18n completion: `.pot` + `aria-label="Remove"` fix; asset finalization; end-to-end integration on the browser-test fixtures **17601** (simple) / **17602** (variable); security/regression/performance/compatibility passes; browser-level responsive checks — desktop + mobile **viewport**, RTL; **no** real-device), then **Phase 4** (real-device Live Link testing on the owner's iPhone 12 Pro + necessary real-environment performance/error-state checks), then **Phase 5** (conditional finalization — only fixes/cleanup justified by 3.5/4 findings; if none, mark NOT REQUIRED + final completion report). See `docs/implementation/phase-3-implementation-roadmap.md`. Phase 3.2 is closed and frozen.

## Test Fixtures (permanent — D23)

- **Simple:** product **13143** (Philips OneBlade QP2824/10) · **Variable:** product **17028** (OnePlus 15, 16 real variation children).
- Backups (raw, byte-exact): `backups/gpa-test-fixtures/` (gitignored). Restoration-verified on hidden copies **17601** (simple) and **17602** (variable).
- **Browser-test fixtures:** all browser-based testing (Phase 3.5) uses the hidden copies **17601** (Simple) and **17602** (Variable) only. The original source products **13143** / **17028** are **never** used as test targets.
- Full policy: `project-rules.md` §Test Environment Policy · Registry: `docs/testing/test-fixtures.md`.

## Decisions

See `decisions.md` (D1–D46). Phase 1.1 added D14–D23. Phase 2A.3 added D28–D39 (native-template model: groups = templates of Global Attribute definitions; Load adds native attribute rows; no product meta / no provenance; native rendering only; uniform table styles; View Attribute deferred; UI-only toggle; Product Data → Attributes integration; Theme Mod `anishop_gpa_settings`). Owner decisions Q1–Q4 (2026-11-27) added D40–D43 (no group categories; only Published groups loadable; CSS-only table styling confirmed; GPA submenu under Products after Attributes). Owner decisions D44–D45 (2026-11-27) added D44 (table_style settings UI at Appearance → Customize → Anishop → Group Attributes) and D45 (Load REST endpoint product-ID via required `product_id` query parameter). Owner decision D46 (2026-11-28) relocated the table_style setting to the GPA admin page (Dashboard → Products → گروه ویژگی‌های آنی) in a display-settings section with its own form/save, and preserved the Anishop Customizer section as a navigation guide; supersedes D44. Superseded: D9, D10, D14, D16, D17, D18, D22, D24, D27, D35, D44. Obsolete: D25, D26.
