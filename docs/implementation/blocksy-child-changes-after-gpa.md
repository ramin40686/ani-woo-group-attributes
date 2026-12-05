# Blocksy Child Theme Changes Introduced by GPA — Forensic Audit

> **Task:** Audit and documentation only. No application code, live installation, or
> production data was modified by this audit.
>
> **Date:** 2026-12-05
> **Branch:** `audit/blocksy-child-changes-after-gpa` (created from `main` @ `64d8004`)
> **Repository:** `https://github.com/ramin40686/ani-woo-group-attributes`

---

## 1. Purpose and Scope

This document is a forensic comparison between the `blocksy-child` theme at the state
**immediately before GPA (Group Product Attributes) implementation began** and the
**current authoritative state** on `main`.

It produces an evidence-based inventory of:

1. Files and directories **added** to the child theme for GPA.
2. Pre-existing child-theme files **modified** during GPA implementation.
3. The **exact code lines** added, removed, or modified in those pre-existing files,
   with current line numbers.

The document is written to serve as a **practical migration reference** for deploying
GPA independently into another website that already uses the same Blocksy child theme
(baseline state) but does not have GPA installed.

**Scope restrictions honored:** audit and documentation only. No PHP/JS/CSS changes, no
live-site changes, no `main` history changes, no merges/rebases, no deployment.

**Comparison subject:** the repository's child-theme snapshot
(`snapshots/blocksy-child/`), which is the authoritative in-repo copy of the live child
theme. Section 3 documents that the live theme is byte-identical to the snapshot at the
current HEAD, so the snapshot comparison is equivalent to a live-theme comparison.

---

## 2. Baseline Identification and Evidence

### 2.1 Git state verification (performed 2026-12-05)

| Check | Result |
|-------|--------|
| `git fetch --all --prune` | Completed successfully (network verified; a second `git fetch origin` with 25 s timeout returned exit 0, no new refs) |
| Local `main` vs `origin/main` | **Identical** — both at `64d8004e4e84ced2a3c10af585060af5ed06416d` |
| Working tree | **Clean** (`git status`: nothing to commit) |
| Current HEAD SHA | `64d8004e4e84ced2a3c10af585060af5ed06416d` |
| HEAD commit | `docs: record Phase 5 owner acceptance and merge into main` (2026-12-05 08:40:35 +0330) |
| Total commits on `main` | 97 |

### 2.2 Baseline commit selection

**Selected baseline: `3abd4dbe568c2acc49b0b3fcd447952ba9860f1e`**

| Property | Value |
|----------|-------|
| Short SHA | `3abd4db` |
| Full SHA | `3abd4dbe568c2acc49b0b3fcd447952ba9860f1e` |
| Date | 2026-11-23 16:19:03 +0330 |
| Subject | `docs: initialize project workspace — rules, roadmap, references, child-theme snapshot, git workflow` |
| Parent | `1394a60` (the repository's first commit — `.gitkeep` access check) |

### 2.3 Justification (evidence chain)

The task explicitly warns that the first GPA-related commit is not automatically the
correct baseline. The baseline was therefore established from the **history of the
snapshot path itself**, not from commit subjects:

1. **`3abd4db` is the commit that introduced `snapshots/blocksy-child/`** — the copy of
   the live child theme taken at project start (per decision D12: "a copy of the latest
   live `blocksy-child` theme is kept in the repo at `snapshots/blocksy-child/`").
   It is the only pre-GPA state of the child theme preserved in the repository.

2. **The first commit that touched the snapshot with GPA code is `3d4411d`**
   (`feat: add Phase 3.1 GPA module foundation to blocksy-child snapshot`,
   2026-11-28 08:01:31 +0330). A path-limited history
   (`git log --reverse -- snapshots/blocksy-child/`) shows the complete sequence of
   commits that ever touched the snapshot:

   ```
   3abd4db  docs: initialize project workspace — … child-theme snapshot …   ← baseline
   3d4411d  feat: add Phase 3.1 GPA module foundation to blocksy-child snapshot  ← first GPA commit
   9a14263  fix: correct GPA menu capability and make Customizer table_style setting safe
   45ed140  feat: relocate GPA table_style to admin page + Customizer nav guide (D46)
   b614174  fix(customizer): restore Anishop navigation guide visibility
   2f1cc02  feat(phase-3.2): implement GPA group editor (list, meta box, save handler)
   6f44a58  fix(phase-3-2): preserve and expose stale attribute references
   1bd190d  fix(phase-3-2): safely handle malformed group metadata
   4bc508a  feat(phase-3.3): implement product-level group loading
   1311444  fix: Phase 3.3 targeted code review remediation
   b17f902  fix: Phase 3.3 targeted remediation (hook order, Load activation, product-ID guard)
   33e5da3  fix: rename GPA load checkbox label to "Use an attribute group" + record Phase 3.3 owner acceptance
   bcdf06b  feat(phase-3.4): mirror verified CSS-only table styles into snapshot + report
   63b71ba  fix: correct Phase 3.4 minimal/boxed CSS to match approved 5.4 spec
   5e4f973  fix: correct Phase 3.4 boxed style to independent row boxes (5.4 spec)
   ca935f3  fix: complete Persian admin UI translations for the GPA module
   0e23468  i18n: localize group-editor remove label + add theme-wide POT
   39a2e92  fix(gpa): support drag-drop for existing group attributes (D-4.1)
   1e81bd7  fix(gpa): add type=integer to Load REST id arg (F-1) + correct stale Phase 3.1 comments (F-2)
   ```

   **No commit between `3abd4db` and `3d4411d` touched the snapshot.** All 18 commits
   after the baseline are GPA implementation commits (Phases 3.1–3.5, Phase 4 defect
   D-4.1, Phase 5 fixes F-1/F-2).

3. **The snapshot tree at the baseline is byte-identical to the snapshot tree at the
   direct parent of the first GPA commit.** `git diff 3abd4db 4aac288 --
   snapshots/blocksy-child/` (where `4aac288` is the parent of `3d4411d`) is **empty**.
   The intermediate commits changed only workspace documentation, never the theme.

4. **The project phases between 2026-11-23 and 2026-11-28 were investigation and
   documentation only** (Phases 1, 1.1, 1.1.1, 2A.1, 2A.2, 2A.3, 2B — all explicitly
   "no implementation"). No live-theme modification occurred in that window, so the
   2026-11-23 snapshot accurately represents the child theme immediately before GPA
   implementation started on 2026-11-28.

### 2.4 Baseline uncertainty note

The baseline is the **repository snapshot**, a copy of the live theme made on
2026-11-23. No independent pre-GPA backup of the *live* theme exists in the workspace
to cross-check byte-for-byte. Confidence that the snapshot equals the live theme at
2026-11-23 rests on: (a) the snapshot's documented purpose (D12 — a copy of the
*latest live* theme, refreshed on change); (b) the absence of any snapshot refresh
between the baseline and the first GPA commit (which would have been required if the
live theme had changed); and (c) the live theme being byte-identical to the snapshot at
the current HEAD (Section 3), demonstrating that the refresh discipline was actually
followed throughout the project. This is assessed as **high confidence**, but it is
inherently one step removed from a direct live-filesystem history, which does not
exist.

---

## 3. Current Theme State and Commit SHA

| Property | Value |
|----------|-------|
| Authoritative branch | `main` |
| Current HEAD SHA | `64d8004e4e84ced2a3c10af585060af5ed06416d` |
| HEAD date | 2026-12-05 08:40:35 +0330 |
| HEAD subject | `docs: record Phase 5 owner acceptance and merge into main` |
| In-repo theme state | `snapshots/blocksy-child/` at `64d8004` — **68 files** |
| Live theme | `/home/ramin/Local Sites/anishop/app/public/wp-content/themes/blocksy-child/` |

**Live/snapshot equivalence (verified 2026-12-05):** `diff -rq` between
`snapshots/blocksy-child/` (at `64d8004`) and the live theme directory returned
**zero differences** (exit 0) — the live theme is byte-identical to the snapshot at
HEAD. The comparison in this document (snapshot at baseline vs snapshot at HEAD) is
therefore equivalent to a live-theme comparison.

---

## 4. Summary of Structural Changes (baseline `3abd4db` → current `64d8004`)

| Metric | Value |
|--------|-------|
| Files at baseline | 59 |
| Files at current | 68 |
| **Files added** | **9** |
| **Files modified** | **3** |
| Files deleted | 0 |
| Text lines added | 4,004 |
| Text lines removed | **0** (no pre-existing line was removed or replaced anywhere) |
| Binary files changed | 1 (`languages/fa_IR.mo`, 20,255 → 29,689 bytes) |

`git diff --name-status 3abd4db..64d8004 -- snapshots/blocksy-child/`:

```
A  snapshots/blocksy-child/assets/css/ani-group-product-attributes-admin.css
A  snapshots/blocksy-child/assets/css/ani-group-product-attributes-styles.css
A  snapshots/blocksy-child/assets/js/ani-group-product-attributes-admin.js
M  snapshots/blocksy-child/functions.php
A  snapshots/blocksy-child/inc/ani-group-product-attributes/admin.php
A  snapshots/blocksy-child/inc/ani-group-product-attributes/bootstrap.php
A  snapshots/blocksy-child/inc/ani-group-product-attributes/config.php
A  snapshots/blocksy-child/inc/ani-group-product-attributes/product.php
A  snapshots/blocksy-child/inc/ani-group-product-attributes/styles.php
A  snapshots/blocksy-child/languages/anishop.pot
M  snapshots/blocksy-child/languages/fa_IR.mo
M  snapshots/blocksy-child/languages/fa_IR.po
```

**Attribution result (preview):** every one of the 12 changed files is GPA-related.
No pre-existing child-theme file was modified for any non-GPA purpose, and no
non-GPA file was added. Details and the per-commit evidence are in Sections 6–8 and
Section 10.

---

## 5. Complete Inventory of GPA-Added Files and Directories

All 9 added files are GPA-related (attribution evidence per file in Section 8).
Line counts are for the state at `64d8004`.

### 5.1 New directory (inferred from added files)

Git does not track empty directories. One new directory is inferred from the added
files:

| Directory | Inferred from |
|-----------|---------------|
| `inc/ani-group-product-attributes/` | the 5 PHP module files below |

The directories `assets/css/`, `assets/js/`, and `languages/` already existed at the
baseline and received new files (no new subdirectories).

### 5.2 PHP module files — `inc/ani-group-product-attributes/`

| File | Lines | Purpose and responsibility | Essential? | Dependencies / relationships |
|------|-------|----------------------------|------------|------------------------------|
| `bootstrap.php` | 572 | Module entry point (required by `functions.php`). Registers: the `ani_gpa_group` CPT (`init`); the WooCommerce Products submenu immediately after Attributes (D43, `admin_menu` @20 + reorder @99); the GPA admin page with two independently-saved sections (D46); the display-settings save handler (`admin_post_ani_gpa_save_settings`); the Anishop Customizer navigation guide (`customize_register`); all asset handle registrations. Requires the other 4 module files at the top. | **Yes** — without it the module does not load | Requires `config.php`, `admin.php`, `product.php`, `styles.php` (via `require_once`); WordPress core (CPT, admin menu, admin-post, Customizer, enqueue APIs) |
| `config.php` | 152 | Read-only configuration contract: constants (`ANI_GPA_CPT` = `ani_gpa_group`, `ANI_GPA_GROUP_ATTRIBUTES_META` = `_ani_gpa_group_attributes`, `ANI_GPA_THEME_MOD` = `anishop_gpa_settings`, `ANI_GPA_SETTINGS_VERSION` = 1, `ANI_GPA_REST_NAMESPACE` = `anishop/v1`); the settings schema + safe defaults; the single sanitizer `ani_gpa_sanitize_settings()`; the read-only accessor `ani_gpa_get_settings()`. | **Yes** — all other files depend on its constants | None (leaf file) |
| `admin.php` | 515 | Group editor (Phase 3.2): the group list (Section A of the GPA admin page, with pagination and delete), the group editor meta box (Global Attribute picker + drag-and-drop ordering), the group save handler (nonce `ani_gpa_group_meta` + `edit_post` capability + autosave/revision guards), and the attribute helpers (available-attribute source from `wc_get_attribute_taxonomies()`, `pa_{slug}` validation, safe unserialization with `allowed_classes => false`). | **Yes** — group CRUD | `config.php` constants; WooCommerce (`wc_get_attribute_taxonomies`, `wc_attribute_taxonomy_id_by_name` — guarded by `function_exists`); the admin JS/CSS assets (Section 5.3/5.4) |
| `product.php` | 311 | Product Data → Attributes integration (Phase 3.3, D38): renders the GPA section (UI-only toggle D37 + published-group selector D41 + Load button) inside the native Attributes interface via `woocommerce_product_options_attributes`; registers the Load REST endpoint `anishop/v1/gpa/groups/{id}/attributes` with required `product_id` query parameter (D45); enqueues the admin JS on product edit screens. Loading inserts native attribute rows through the native `woocommerce_add_attribute` AJAX flow (D29); no GPA product metadata is written (D30). | **Yes** — product-level loading | `config.php` constants; WooCommerce (product edit screen, `wc_get_product`, native attribute AJAX — guarded by `function_exists`); the admin JS asset |
| `styles.php` | 113 | Frontend table styles (Phase 3.4, D34/D42): reads the validated `table_style`; for `minimal`/`boxed` adds the `ani-gpa-style-minimal` / `ani-gpa-style-boxed` body class (`body_class` filter) and enqueues the frontend stylesheet (`wp_enqueue_scripts` @20); for `default` adds nothing (feature-off guarantee — native appearance preserved). CSS-only, no markup changes, no JS. | **Yes** — table-style feature | `config.php` (settings accessor); the frontend CSS asset (Section 5.4) |

### 5.3 JavaScript

| File | Lines | Purpose and responsibility | Essential? | Dependencies / relationships |
|------|-------|----------------------------|------------|------------------------------|
| `assets/js/ani-group-product-attributes-admin.js` | 521 | Dependency-free vanilla IIFE (house convention). Two feature blocks: (1) group editor — Global Attribute picker (add to ordered list), per-item remove, drag-and-drop reordering (incl. existing rows, D-4.1 fix), empty-state toggling; the ordered list is submitted as `ani_gpa_group_attributes[]` hidden inputs. (2) Product load — toggle reveal, group select, Load button calling the REST endpoint with `X-WP-Nonce`, result reporting (added / skipped / stale). | **Yes** — admin interactivity | Loaded by `ani_gpa_enqueue_admin_assets()` (bootstrap.php) on GPA admin screens and by `ani_gpa_enqueue_product_assets()` (product.php) on product edit screens; consumes the REST endpoint from `product.php` and the DOM rendered by `admin.php`/`product.php` |

### 5.4 CSS

| File | Lines | Purpose and responsibility | Essential? | Dependencies / relationships |
|------|-------|----------------------------|------------|------------------------------|
| `assets/css/ani-group-product-attributes-admin.css` | 157 | Admin styling: the two independently-saved GPA page sections (`.ani-gpa-section`), the group list table, the group editor (picker, ordered list, drag states, stale-reference warnings), the product-load section, and the Customizer navigation guide (`.ani-gpa-customizer-nav`). House palette + radii only; all classes prefixed `.ani-gpa-`. | **Yes** — admin presentation | Loaded by `ani_gpa_enqueue_admin_assets()` (bootstrap.php) on GPA admin screens |
| `assets/css/ani-group-product-attributes-styles.css` | 180 | Frontend table styles (Phase 3.4): CSS-only restyling of the native `.woocommerce-product-attributes.shop_attributes` table for `minimal` (row separators only, no outer border) and `boxed` (independent row boxes, 4px radii, 8px row spacing). Scoped to the native table only; uniform white background; semibold labels; RTL-safe (physical properties only); no shadows. **Enqueued only when a non-default style is active** — never on `default`. | **Yes** — table-style feature | Enqueued by `ani_gpa_enqueue_frontend_styles()` (styles.php) on single-product pages with a non-default `table_style`; handle registered by `ani_gpa_register_frontend_assets()` (bootstrap.php) |

### 5.5 Translation files

| File | Lines | Purpose and responsibility | Essential? | Dependencies / relationships |
|------|-------|----------------------------|------------|------------------------------|
| `languages/anishop.pot` | 1,225 | Theme-wide translation **template** (POT), generated by `wp i18n make-pot` (WP-CLI 2.12.0, `POT-Creation-Date: 2026-12-03T10:13:23+00:00`, `X-Domain: anishop`). Contains the translatable strings of **all** child-theme modules (GPA + the 14 pre-existing modules) with source-file references. Added during GPA i18n work (commit `0e23468`). **Not loaded at runtime** — a development/translation artifact. | **No** (optional — generated artifact) | Regenerable from the theme source; no runtime dependency |

The modified translation files (`fa_IR.po`, `fa_IR.mo`) are pre-existing files and are
inventoried in Section 6.

---

## 6. Complete Inventory of Pre-Existing Files Modified for GPA

Exactly **3** pre-existing files were modified. All modifications are pure
**additions** — no pre-existing line was removed or replaced in any file.

### 6.1 `functions.php` (46 → 47 lines)

| Property | Value |
|----------|-------|
| Baseline state | 46 lines — bootstrap-only: textdomain loader + parent-style enqueue + 14 `require_once` module entries (last: `anishop-search-box/bootstrap.php` at line 45) |
| Current state | 47 lines |
| Reason for modification | Load the GPA module (the single PHP integration point) |
| Commit | `3d4411d` (Phase 3.1 foundation, 2026-11-28) |

**Exact added line (current line number 46):**

```php
45: require_once __DIR__ . '/inc/anishop-search-box/bootstrap.php';
46: require_once __DIR__ . '/inc/ani-group-product-attributes/bootstrap.php';   ← ADDED
```

**Removed/replaced lines:** none.

**Integration purpose:** the GPA `bootstrap.php` requires the other four module files
itself, so this single line is the complete PHP integration. The line is appended at
the end of the existing `require_once` block, preserving the established module-load
order (GPA loads last, after all 14 pre-existing module entries).

### 6.2 `languages/fa_IR.mo` (binary, 20,255 → 29,689 bytes)

| Property | Value |
|----------|-------|
| Baseline state | 20,255 bytes (blob `934d1d1`) |
| Current state | 29,689 bytes (blob `f6f3494`) |
| Reason for modification | Compiled binary of the updated `fa_IR.po` (msgfmt) — carries the 85 new GPA translation entries to runtime |
| Commits | `33e5da3` (20,255 → 20,368 bytes, 2026-11-30) and `ca935f3` (20,368 → 29,689 bytes, 2026-12-02) |

**Exact content change:** binary — not line-diffable. The content change is fully
determined by the `fa_IR.po` diff in Section 6.3 (the `.mo` is a deterministic
compilation of the `.po`).

**Integration purpose:** the child theme loads `languages/fa_IR.mo` for text domain
`anishop` (pre-existing mechanism in `functions.php`, unchanged). Without the updated
`.mo`, the new GPA admin strings would render as untranslated English in the Persian
admin UI.

### 6.3 `languages/fa_IR.po` (527 → 782 lines)

| Property | Value |
|----------|-------|
| Baseline state | 527 lines — theme-wide Persian catalog for text domain `anishop` (all 14 pre-existing modules) |
| Current state | 782 lines |
| Change | **85 new entries added (255 lines: 85 × `msgid` + 85 × `msgstr` + 85 blank separators). No pre-existing entry was modified, reordered, or removed.** Entries were inserted at their alphabetically-sorted positions (the file is sorted by `msgid`). |
| Commits | `33e5da3` (+3 lines: the `Use an attribute group` entry, 2026-11-30) and `ca935f3` (+252 lines: the remaining 84 entries, 2026-12-02) |
| Reason for modification | Persian translations for the GPA admin UI (bilingual admin convention: English source + Persian `.mo`) |

**Entry composition (85 total):**

| Group | Count | Description |
|-------|-------|-------------|
| English `msgid` entries | 64 | Translations of GPA UI strings emitted via `__()`/`_e()`/`esc_html__()` in the GPA module (CPT labels, group list, group editor, product-load section, REST errors, display settings, table-style options) |
| Persian identity entries | 21 | `msgid` = `msgstr` identity entries for the 21 hardcoded-Persian source strings in `bootstrap.php` (display-settings section labels + the Customizer navigation guide, D46) — added so the catalog is complete and no GPA string is flagged untranslated |

Of the 21 identity entries, 15 belong to the **Customizer navigation guide** (D46) and
reference the configuration pages of *other* child-theme modules (hero slider, search
box, inline variations, mobile nav, key features, Buy Box) plus GPA's own menu. They
are GPA-attributable because the guide is implemented inside the GPA module
(`ani_gpa_customize_register()`, bootstrap.php), even though the referenced modules
are not modified.

**Exact added lines with current line numbers** (line = `msgid` line; `msgstr` is the
next line; a blank line follows each entry). Category key: CPT = post-type labels ·
LIST = group list / admin page · EDIT = group editor · LOAD = product-load section ·
REST = REST endpoint errors · SET = display settings · STYLE = table-style options ·
NAV = Customizer navigation guide. "identical" = Persian identity entry
(`msgstr` equals `msgid`).

| # | Line | msgid | msgstr | Cat |
|---|------|-------|--------|-----|
| 1 | 12 | ` (invalid or not a Global Attribute).` | ` (نامعتبر یا ویژگی سراسری نیست).` | EDIT |
| 2 | 21 | `Actions` | `عملیات` | LIST |
| 3 | 27 | `Add` | `افزودن` | EDIT |
| 4 | 33 | `Add New` | `افزودن جدید` | CPT |
| 5 | 36 | `Add New Attribute Group` | `افزودن گروه ویژگی جدید` | CPT |
| 6 | 39 | `Add New Group` | `افزودن گروه جدید` | LIST |
| 7 | 48 | `Added: %s` | `افزوده شد: %s` | LOAD |
| 8 | 54 | `All Attribute Groups` | `همهٔ گروه‌های ویژگی` | CPT |
| 9 | 57 | `Anishop` | `Anishop` | NAV |
| 10 | 60 | `Anishop Attribute Groups` | `گروه‌های ویژگی آنی` | LIST |
| 11 | 69 | `Anishop child theme settings.` | `تنظیمات قالب فرزند Anishop.` | NAV |
| 12 | 75 | `Attribute Group` | `گروه ویژگی` | CPT |
| 13 | 78 | `Attribute Groups` | `گروه‌های ویژگی` | CPT |
| 14 | 81 | `Attributes` | `ویژگی‌ها` | LOAD |
| 15 | 108 | `Boxed` | `جعبه‌ای` | STYLE |
| 16 | 174 | `Default` | `پیش‌فرض` | STYLE |
| 17 | 180 | `Delete` | `حذف` | LIST |
| 18 | 183 | `Delete this group? This cannot be undone.` | `این گروه حذف شود؟ این عمل قابل بازگشت نیست.` | LIST |
| 19 | 198 | `Display settings saved.` | `تنظیمات نمایش ذخیره شد.` | SET |
| 20 | 201 | `Drag to reorder. The order is the initial insertion sequence when the group is loaded into a product.` | `برای تغییر ترتیب بکشید. این ترتیب، توالی اولیهٔ درج هنگام بارگذاری گروه در محصول است.` | EDIT |
| 21 | 207 | `Edit` | `ویرایش` | LIST |
| 22 | 210 | `Edit Attribute Group` | `ویرایش گروه ویژگی` | CPT |
| 23 | 249 | `Failed to add: %s` | `افزودن ناموفق بود: %s` | LOAD |
| 24 | 252 | `Failed to load the group: %s` | `بارگذاری گروه ناموفق بود: %s` | LOAD |
| 25 | 264 | `Global Attributes` | `ویژگی‌های سراسری` | EDIT |
| 26 | 294 | `Invalid request.` | `درخواست نامعتبر است.` | REST |
| 27 | 321 | `Load` | `بارگذاری` | LOAD |
| 28 | 324 | `Loaded attributes are added to the native attribute list above. Select terms/values for each attribute, then use the native “Save attributes” button to persist them.` | `ویژگی‌های بارگذاری‌شده به فهرست بومی ویژگی‌های بالا افزوده می‌شوند. برای هر ویژگی، اصطلاحات/مقادیر را انتخاب کنید، سپس از دکمهٔ بومی «ذخیره ویژگی‌ها» برای ذخیره استفاده کنید.` | LOAD |
| 29 | 327 | `Loading…` | `در حال بارگذاری…` | LOAD |
| 30 | 336 | `Minimal` | `حداقلی` | STYLE |
| 31 | 366 | `Name` | `نام` | LIST |
| 32 | 381 | `New Attribute Group` | `گروه ویژگی جدید` | CPT |
| 33 | 384 | `Next` | `بعدی` | LIST |
| 34 | 393 | `No Global Attributes are available. Create one in Products → Attributes first.` | `هیچ ویژگی سراسری در دسترس نیست. ابتدا در محصولات ← ویژگی‌ها یکی بسازید.` | EDIT |
| 35 | 399 | `No attribute groups found` | `هیچ گروه ویژگی‌ای یافت نشد` | CPT |
| 36 | 402 | `No attribute groups found in Trash` | `هیچ گروه ویژگی‌ای در سطل آشغال یافت نشد` | CPT |
| 37 | 405 | `No attributes in this group yet. Add one above.` | `هنوز ویژگی‌ای در این گروه نیست. یکی در بالا اضافه کنید.` | EDIT |
| 38 | 411 | `No groups yet. Create your first group to get started.` | `هنوز گروهی وجود ندارد. برای شروع، اولین گروه خود را بسازید.` | LIST |
| 39 | 414 | `No new attributes were added (all were already present).` | `هیچ ویژگی جدیدی افزوده نشد (همه قبلا‌ً وجود داشتند).` | LOAD |
| 40 | 432 | `Only published groups can be loaded.` | `فقط گروه‌های منتشرشده قابل بارگذاری هستند.` | LOAD |
| 41 | 444 | `Page %1$d of %2$d` | `صفحه %1$d از %2$d` | LIST |
| 42 | 453 | `Please select a group.` | `لطفاً یک گروه انتخاب کنید.` | LOAD |
| 43 | 462 | `Previous` | `قبلی` | LIST |
| 44 | 501 | `Save the product first, then load a group.` | `ابتدا محصول را ذخیره کنید، سپس یک گروه بارگذاری کنید.` | LOAD |
| 45 | 504 | `Search Attribute Groups` | `جستجوی گروه‌های ویژگی` | CPT |
| 46 | 516 | `Select a group` | `یک گروه انتخاب کنید` | LOAD |
| 47 | 519 | `Select terms/values for the loaded attributes, then use the native “Save attributes” button.` | `برای ویژگی‌های بارگذاری‌شده، اصطلاحات/مقادیر را انتخاب کنید، سپس از دکمهٔ بومی «ذخیره ویژگی‌ها» استفاده کنید.` | LOAD |
| 48 | 555 | `Skipped (already present): %s` | `رد شد (قبلا‌ً وجود داشت): %s` | LOAD |
| 49 | 570 | `Some attributes were not saved:` | `برخی ویژگی‌ها ذخیره نشدند:` | LOAD |
| 50 | 588 | `Stale references (not loaded): %s` | `ارجاعات منقضی‌شده (بارگذاری نشد): %s` | LOAD |
| 51 | 591 | `Status` | `وضعیت` | LIST |
| 52 | 639 | `The product_id parameter is required.` | `پارامتر product_id الزامی است.` | REST |
| 53 | 642 | `The product_id parameter must be a positive integer.` | `پارامتر product_id باید یک عدد صحیح مثبت باشد.` | REST |
| 54 | 645 | `The referenced group does not exist.` | `گروه مورد اشاره وجود ندارد.` | REST |
| 55 | 648 | `The referenced post is not a valid WooCommerce product.` | `محتوای مورد اشاره یک محصول معتبر ووکامرس نیست.` | REST |
| 56 | 651 | `The referenced product does not exist.` | `محصول مورد اشاره وجود ندارد.` | REST |
| 57 | 666 | `This Global Attribute no longer exists or is no longer registered. Remove it, or re-select a valid attribute.` | `این ویژگی سراسری دیگر وجود ندارد یا دیگر ثبت نشده است. آن را حذف کنید یا یک ویژگی معتبر انتخاب کنید.` | EDIT |
| 58 | 681 | `Use an attribute group` | `استفاده از گروه ویژگی‌ها برای این محصول` | LOAD |
| 59 | 687 | `View Attribute Group` | `نمایش گروه ویژگی` | CPT |
| 60 | 702 | `You do not have permission to edit this product.` | `شما اجازهٔ ویرایش این محصول را ندارید.` | REST |
| 61 | 705 | `You do not have permission to manage theme options.` | `شما اجازهٔ مدیریت گزینه‌های قالب را ندارید.` | SET |
| 62 | 708 | `You do not have permission to save display settings.` | `شما اجازهٔ ذخیرهٔ تنظیمات نمایش را ندارید.` | SET |
| 63 | 714 | `استاندارد: ظاهر پیش‌فرض ووکامرس/بلاکسی. حداقلی: نمایش ساده و سبک‌تر. جعبه‌ای: نمایش با حاشیه و کادر مشخص.` | identical | STYLE |
| 64 | 717 | `اسلایدر هیرو` | identical | NAV |
| 65 | 720 | `باکس جستجو` | identical | NAV |
| 66 | 723 | `برای سفارشی‌سازی ماژول‌های قالب فرزند بلاکسی، از مسیرهای زیر استفاده کنید:` | identical | NAV |
| 67 | 726 | `تنظیمات نمایش` | identical | SET |
| 68 | 729 | `ذخیره تنظیمات نمایش` | identical | SET |
| 69 | 732 | `راهنمای تنظیمات` | identical | NAV |
| 70 | 735 | `سبک نمایش جدول ویژگی‌ها` | identical | SET |
| 71 | 738 | `نمایش درون‌خطی تغییرات` | identical | NAV |
| 72 | 741 | `نوار پیمایش پایین موبایل` | identical | NAV |
| 73 | 744 | `ویژگی‌های کلیدی` | identical | NAV |
| 74 | 747 | `پیشخوان ← اسلایدر هیرو` | identical | NAV |
| 75 | 750 | `پیشخوان ← محصولات ← گروه ویژگی‌های آنی` | identical | NAV |
| 76 | 753 | `پیشخوان ← نمایش ← Anishop ← تب باکس جستجو` | identical | NAV |
| 77 | 756 | `پیشخوان ← نمایش ← Anishop ← تب نمایش درون‌خطی تغییرات` | identical | NAV |
| 78 | 759 | `پیشخوان ← نمایش ← Anishop ← تب نوار پیمایش پایین موبایل` | identical | NAV |
| 79 | 762 | `پیشخوان ← نمایش ← Anishop ← تب ویژگی‌های کلیدی` | identical | NAV |
| 80 | 765 | `پیشخوان ← نمایش ← Anishop ← تب کانتینر Buy Box` | identical | NAV |
| 81 | 768 | `کانتینر Buy Box` | identical | NAV |
| 82 | 771 | `گروه ویژگی‌های آنی` | identical | LIST |
| 83 | 774 | `گروه‌های ویژگی` | identical | LIST |
| 84 | 777 | `— Select a Global Attribute —` | `— یک ویژگی سراسری انتخاب کنید —` | EDIT |
| 85 | 780 | `— Select a group —` | `— یک گروه انتخاب کنید —` | LOAD |

**Removed/replaced lines:** none. The 527 baseline lines are all present, unchanged,
in the 782-line current file.

**Integration purpose:** completes the bilingual admin UI for GPA under the
pre-existing `anishop` text domain. The 21 identity entries (63–83) exist because
`bootstrap.php` hardcodes Persian for the display-settings labels and the Customizer
navigation guide (established convention for that section, D46); registering them as
identity entries keeps the catalog complete.

---

## 7. Per-Commit Attribution Evidence

Every commit that touched `snapshots/blocksy-child/` between the baseline and the
current HEAD is listed below with the files it changed (from
`git show --stat <sha> -- snapshots/blocksy-child/`). **All 18 commits are GPA
implementation commits; none modified a pre-existing file for a non-GPA purpose.**

| # | Commit | Date | Subject | Snapshot files changed |
|---|--------|------|---------|------------------------|
| 1 | `3d4411d` | 2026-11-28 | feat: add Phase 3.1 GPA module foundation to blocksy-child snapshot | `functions.php` (+1) · `bootstrap.php` (new, 353) · `config.php` (new, 171) |
| 2 | `9a14263` | 2026-11-28 | fix: correct GPA menu capability and make Customizer table_style setting safe | `bootstrap.php` · `config.php` |
| 3 | `45ed140` | 2026-11-28 | feat: relocate GPA table_style to admin page + Customizer nav guide (D46) | `admin.css` (new, 34) · `bootstrap.php` · `config.php` |
| 4 | `b614174` | 2026-11-29 | fix(customizer): restore Anishop navigation guide visibility | `bootstrap.php` |
| 5 | `2f1cc02` | 2026-11-29 | feat(phase-3.2): implement GPA group editor (list, meta box, save handler) | `admin.css` (+109) · `admin.js` (new, 164) · `admin.php` (new, 429) · `bootstrap.php` |
| 6 | `6f44a58` | 2026-11-29 | fix(phase-3-2): preserve and expose stale attribute references | `admin.css` · `admin.js` · `admin.php` |
| 7 | `1bd190d` | 2026-11-29 | fix(phase-3-2): safely handle malformed group metadata | `admin.php` |
| 8 | `4bc508a` | 2026-11-29 | feat(phase-3.3): implement product-level group loading | `admin.js` · `bootstrap.php` · `product.php` (new, 252) |
| 9 | `1311444` | 2026-11-29 | fix: Phase 3.3 targeted code review remediation | `admin.js` · `product.php` |
| 10 | `b17f902` | 2026-11-30 | fix: Phase 3.3 targeted remediation (hook order, Load activation, product-ID guard) | `admin.js` · `product.php` |
| 11 | `33e5da3` | 2026-11-30 | fix: rename GPA load checkbox label to "Use an attribute group" + record Phase 3.3 owner acceptance | `product.php` · `fa_IR.mo` · `fa_IR.po` (+3) |
| 12 | `bcdf06b` | 2026-12-01 | feat(phase-3.4): mirror verified CSS-only table styles into snapshot + report | `styles.css` (new, 87) · `bootstrap.php` · `styles.php` (new, 113) |
| 13 | `63b71ba` | 2026-12-01 | fix: correct Phase 3.4 minimal/boxed CSS to match approved 5.4 spec | `styles.css` |
| 14 | `5e4f973` | 2026-12-01 | fix: correct Phase 3.4 boxed style to independent row boxes (5.4 spec) | `styles.css` |
| 15 | `ca935f3` | 2026-12-02 | fix: complete Persian admin UI translations for the GPA module | `fa_IR.mo` · `fa_IR.po` (+252) |
| 16 | `0e23468` | 2026-12-03 | i18n: localize group-editor remove label + add theme-wide POT | `admin.js` · `bootstrap.php` · `anishop.pot` (new, 1225) |
| 17 | `39a2e92` | 2026-12-04 | fix(gpa): support drag-drop for existing group attributes (D-4.1) | `admin.js` |
| 18 | `1e81bd7` | 2026-12-04 | fix(gpa): add type=integer to Load REST id arg (F-1) + correct stale Phase 3.1 comments (F-2) | `bootstrap.php` · `config.php` · `product.php` |

**File → introducing-commit map (for the 9 added files):**

| Added file | Introduced by | Subsequently modified by |
|------------|---------------|--------------------------|
| `inc/ani-group-product-attributes/bootstrap.php` | `3d4411d` | `9a14263`, `45ed140`, `b614174`, `2f1cc02`, `4bc508a`, `bcdf06b`, `0e23468`, `1e81bd7` |
| `inc/ani-group-product-attributes/config.php` | `3d4411d` | `9a14263`, `45ed140`, `1e81bd7` |
| `inc/ani-group-product-attributes/admin.php` | `2f1cc02` | `6f44a58`, `1bd190d` |
| `inc/ani-group-product-attributes/product.php` | `4bc508a` | `1311444`, `b17f902`, `33e5da3`, `1e81bd7` |
| `inc/ani-group-product-attributes/styles.php` | `bcdf06b` | — |
| `assets/js/ani-group-product-attributes-admin.js` | `2f1cc02` | `6f44a58`, `4bc508a`, `1311444`, `b17f902`, `0e23468`, `39a2e92` |
| `assets/css/ani-group-product-attributes-admin.css` | `45ed140` | `2f1cc02`, `6f44a58` |
| `assets/css/ani-group-product-attributes-styles.css` | `bcdf06b` | `63b71ba`, `5e4f973` |
| `languages/anishop.pot` | `0e23468` | — |

**Modified pre-existing files → commit map:**

| Modified file | Commits |
|---------------|---------|
| `functions.php` | `3d4411d` only (the single +1 line) |
| `languages/fa_IR.po` | `33e5da3` (+3), `ca935f3` (+252) |
| `languages/fa_IR.mo` | `33e5da3`, `ca935f3` |

---

## 8. GPA Dependencies and Integration Points

### 8.1 Hook registrations (all 15, with file:line at `64d8004`)

| Hook | Priority | Callback | File:line | Purpose |
|------|----------|----------|-----------|---------|
| `init` | 10 | `ani_gpa_register_post_type` | `bootstrap.php:74` | Register the `ani_gpa_group` CPT (hidden, `show_in_menu => false`) |
| `admin_menu` | 20 | `ani_gpa_register_admin_menu` | `bootstrap.php:103` | Register the GPA submenu under WooCommerce Products (label **گروه ویژگی‌های آنی**, D43) |
| `admin_menu` | 99 | `ani_gpa_reorder_products_submenu` | `bootstrap.php:166` | Reorder the Products submenu so GPA sits immediately after Attributes (robust placement, D43) |
| `admin_post_ani_gpa_save_settings` | — | `ani_gpa_save_settings` | `bootstrap.php:295` | Display-settings save handler (POST-only, nonce, `edit_theme_options`; D46) |
| `customize_register` | 10 | `ani_gpa_customize_register` | `bootstrap.php:439` | Anishop Customizer navigation guide (D46; self-registers the `anishop` panel if absent) |
| `admin_enqueue_scripts` | 10 | `ani_gpa_register_admin_assets` | `bootstrap.php:485` | Register admin JS/CSS handles (registration only) |
| `admin_enqueue_scripts` | 10 | `ani_gpa_enqueue_admin_assets` | `bootstrap.php:550` | Conditionally enqueue admin assets on GPA screens |
| `wp_enqueue_scripts` | 10 | `ani_gpa_register_frontend_assets` | `bootstrap.php:571` | Register the frontend stylesheet handle (registration only) |
| `woocommerce_product_options_attributes` | 10 | `ani_gpa_render_product_section` | `product.php:78` | Render the GPA section inside Product Data → Attributes (D38) |
| `admin_enqueue_scripts` | 20 | `ani_gpa_enqueue_product_assets` | `product.php:164` | Enqueue admin JS on product edit screens |
| `rest_api_init` | 10 | `ani_gpa_register_rest_routes` | `product.php:198` | Register `GET anishop/v1/gpa/groups/{id}/attributes?product_id=N` (D45) |
| `add_meta_boxes` | 10 | `ani_gpa_register_group_meta_box` | `admin.php:335` | Group editor meta box on the `ani_gpa_group` edit screen |
| `save_post_ani_gpa_group` | 10 | `ani_gpa_save_group_attributes` | `admin.php:516` | Group save handler (nonce + capability + autosave/revision guards) |
| `body_class` | 10 | `ani_gpa_add_body_class` | `styles.php:85` | Add `ani-gpa-style-minimal` / `ani-gpa-style-boxed` body class (non-default styles only) |
| `wp_enqueue_scripts` | 20 | `ani_gpa_enqueue_frontend_styles` | `styles.php:113` | Enqueue the frontend stylesheet (non-default styles only) |

No `add_filter`/`add_action` is registered by any other child-theme module for these
hooks — there are no duplicate or conflicting handlers.

### 8.2 External dependencies

| Dependency | Required? | How it is used | Guard |
|------------|-----------|----------------|-------|
| **WooCommerce** | Yes, for full functionality | `wc_get_attribute_taxonomies()` (group-editor picker source) · `wc_attribute_taxonomy_id_by_name()` (reference validation) · `wc_get_product()` (product section) · `woocommerce_product_options_attributes` hook (section placement) · the native `woocommerce_add_attribute` admin-AJAX flow (Load inserts native rows) · the product edit screen (metabox context) | Every WooCommerce call is guarded by `function_exists()` (admin.php:43, admin.php:107, product.php:31, product.php:140) — without WooCommerce the module loads but its WooCommerce-facing features are inert (no fatal errors) |
| **WordPress core** | Yes | CPT + post meta (groups), Theme Mod `anishop_gpa_settings` (settings), admin menu / admin-post (admin UI + save), Customizer (navigation guide), REST API (Load endpoint), i18n (text domain `anishop`) | n/a |
| **Blocksy (parent)** | No direct dependency | The module calls no Blocksy functions. The frontend CSS targets the native WooCommerce `shop_attributes` table, which Blocksy renders in the Additional Information tab; the styling is presentation-only and degrades to native appearance if the table markup differs | n/a |
| **Other child-theme modules** | No code dependency | The Customizer navigation guide (D46) displays static links/labels pointing to the other modules' configuration pages. The `anishop` Customizer panel is **self-registered by GPA** if absent (bootstrap.php:402–411), so GPA does not depend on any other module to create it | `class_exists( 'WP_Customize_Control' )` guards |
| **Shared theme infrastructure (pre-existing, unchanged)** | Yes | Text domain `anishop` + `load_theme_textdomain()` in `functions.php` (loads `languages/fa_IR.mo`) · the `require_once` module pattern in `functions.php` · `filemtime` asset versioning convention | n/a |

### 8.3 Data footprint (created at runtime, not in the theme files)

| Data | Where | Created when |
|------|-------|--------------|
| `ani_gpa_group` CPT posts + `_ani_gpa_group_attributes` meta | `wp_posts` / `wp_postmeta` | When the admin creates groups (no DB schema change — standard CPT) |
| `anishop_gpa_settings` Theme Mod | `wp_theme_mods` (child-theme entry) | On first display-settings save (absent = `default` style, feature-off) |
| Native product attribute rows | `_product_attributes` (native WooCommerce) | When a group is loaded into a product (written through the native save lifecycle only — D29/D30) |

No database migration, no options seeding, and no configuration step is required at
install time.

---

## 9. Minimum Deployment File Set and Required Modifications

For deploying GPA into another website that has the **same baseline child theme**
(state at `3abd4db`) without GPA. Copying the GPA directory alone is **not**
sufficient — the integration line in `functions.php` and the translation updates are
also required.

### 9.1 New files to copy (8 required + 1 optional)

| # | File (relative to theme root) | Required? |
|---|-------------------------------|-----------|
| 1 | `inc/ani-group-product-attributes/bootstrap.php` | **Required** |
| 2 | `inc/ani-group-product-attributes/config.php` | **Required** |
| 3 | `inc/ani-group-product-attributes/admin.php` | **Required** |
| 4 | `inc/ani-group-product-attributes/product.php` | **Required** |
| 5 | `inc/ani-group-product-attributes/styles.php` | **Required** |
| 6 | `assets/js/ani-group-product-attributes-admin.js` | **Required** |
| 7 | `assets/css/ani-group-product-attributes-admin.css` | **Required** |
| 8 | `assets/css/ani-group-product-attributes-styles.css` | **Required** |
| 9 | `languages/anishop.pot` | Optional — generated translation template; not loaded at runtime. Copy only if the target project wants the POT for future translation work (it is theme-wide, so on a different theme it should be regenerated, not copied) |

### 9.2 Pre-existing files to modify (3)

| # | File | Exact modification |
|---|------|--------------------|
| 1 | `functions.php` | Append one line at the end of the `require_once` block (after the last existing module entry, e.g. after `anishop-search-box/bootstrap.php`): `require_once __DIR__ . '/inc/ani-group-product-attributes/bootstrap.php';` |
| 2 | `languages/fa_IR.po` | Add the 85 entries listed in Section 6.3 (255 lines) at their alphabetically-sorted positions. **Shortcut:** if the target's `fa_IR.po` is byte-identical to the baseline (527 lines), copying the current 782-line file is exactly equivalent to applying the diff |
| 3 | `languages/fa_IR.mo` | Recompile from the updated `.po` (`msgfmt fa_IR.po -o fa_IR.mo`). **Shortcut:** if the target's `.po` matched the baseline, copying the current 29,689-byte `.mo` is equivalent |

### 9.3 Integration points (summary)

- **Single PHP integration point:** the one `require_once` line in `functions.php`
  (Section 6.1). `bootstrap.php` requires the other four module files itself.
- **All runtime registration is self-contained** in the module (15 hooks, Section 8.1)
  — no other file needs hook wiring.
- **Customizer:** the `anishop` panel is self-registered by GPA if absent
  (bootstrap.php:402–411) — no dependency on the mobile-nav module or any other
  module.

### 9.4 Configuration / registration steps

**None required.** No database migration, no option/Theme Mod seeding, no permalinks
flush, no plugin activation. After the files are in place:

- The CPT, admin menu, and REST route register automatically on the next request.
- The `anishop_gpa_settings` Theme Mod is created on first display-settings save
  (until then the style is `default` — feature-off, native appearance).
- Groups are created by the admin in Products → **گروه ویژگی‌های آنی**.

### 9.5 Prerequisites on the target site

| Prerequisite | Notes |
|--------------|-------|
| Same child-theme baseline | `blocksy-child` 1.1.1 with the 14 pre-existing modules (the baseline file set of Section 4). The module is isolated and does not modify other modules, but the `functions.php` edit point assumes the standard module-load block |
| WooCommerce active | Required for the group editor picker, product-load section, and Load endpoint (all guarded — the module loads safely without it, but is functionally inert) |
| Text domain `anishop` loaded | Pre-existing in the baseline `functions.php` (`load_theme_textdomain`) — no change needed |
| PHP compatible with the theme | The module uses the same WordPress coding conventions as the rest of the theme (no special PHP features) |

### 9.6 Optional / generated / development-only files

| File | Classification |
|------|----------------|
| `languages/anishop.pot` | Generated (`wp i18n make-pot`), development/translation artifact, not runtime-loaded |
| `languages/fa_IR.mo` | Generated (compiled from `fa_IR.po`) — required at runtime for Persian, but regenerable from the `.po` |

---

## 10. Unrelated or Uncertain Changes Excluded from GPA Attribution

### 10.1 Unrelated changes

**None found.** The complete baseline→current diff of `snapshots/blocksy-child/`
comprises exactly 12 files (Section 4), and every one of them is GPA-related
(Section 7). No pre-existing module file (`anishop-hero`, `anishop-home-products`,
`anishop-mobile-nav`, `anishop-inline-variations`, `anishop-buy-box`,
`anishop-search-box`, `panel-builder`), no `style.css`, no `screenshot.jpg`, and no
other asset was touched by any post-baseline commit.

### 10.2 Attribution nuances (GPA-attributable, with caveats)

These items are attributed to GPA (they were introduced by GPA commits and/or live in
GPA files), but their content reaches beyond GPA proper. They are **included** in the
GPA inventory, with the caveat documented:

| Item | Caveat |
|------|--------|
| `languages/anishop.pot` (added by `0e23468`) | **Theme-wide in content** — it catalogs the translatable strings of all 14 pre-existing modules in addition to GPA. It is GPA in *origin* (added by the GPA i18n commit) and is a generated artifact. On a different target theme it must be regenerated, not copied |
| 15 of the 21 Persian identity entries in `fa_IR.po` (lines 717–768, 750) | **Customizer navigation-guide strings** (D46) that name the configuration pages of *other* modules (hero slider, search box, inline variations, mobile nav, key features, Buy Box). They are implemented inside the GPA module (`ani_gpa_customize_register()`) and were added by the GPA translation commit `ca935f3`; the referenced modules themselves are unmodified |
| `fa_IR.mo` size growth | The binary delta is entirely determined by the 85 `.po` entries above; no independent content was added to the `.mo` |

### 10.3 Changes whose attribution cannot be established confidently

**None.** Every changed file maps to one or more GPA commits with unambiguous
subjects (Section 7), and no post-baseline commit touched the snapshot for a
non-GPA purpose.

---

## 11. Limitations and Confidence Notes

| # | Limitation / note | Confidence impact |
|---|-------------------|-------------------|
| 1 | The baseline is the **repository snapshot** at `3abd4db`, a copy of the live theme made 2026-11-23. No independent pre-GPA backup of the *live* theme exists in the workspace for a byte-for-byte cross-check (Section 2.4). | High confidence (evidence chain in Section 2.3), but one step removed from a live-filesystem history |
| 2 | The audit compares the **repository snapshot**, not the live filesystem history (which does not exist). Live/snapshot equivalence was verified at the *current* HEAD only (Section 3), not at the baseline. | The current-state side of the comparison is exact; the baseline side rests on item 1 |
| 3 | `fa_IR.mo` is binary — the audit reports its size/blob change, not a content diff. The content change is fully determined by the `.po` diff (deterministic compilation). | No impact on completeness |
| 4 | Line numbers in Sections 6.1 and 6.3 refer to the file state at `64d8004`. If the target theme's `functions.php` or `fa_IR.po` differs from the baseline (e.g. different module set or catalog), the exact line numbers shift, though the *content* of the required changes is unchanged. | Deployment instructions in Section 9 are written to be position-independent where possible |
| 5 | The `anishop.pot` is a generated file; its 1,225 lines reflect the theme source at 2026-12-03. It is not part of the runtime and is excluded from the minimum deployment set. | None for runtime deployment |
| 6 | Hook priorities listed in Section 8.1 default to 10 where the registration call omits an explicit priority; the two explicit priorities (20, 99) are as registered in code. | Verified against source at `64d8004` |
| 7 | This audit is **static** (Git history + file contents). It does not re-run the module's runtime behavior; runtime verification was performed in Phases 3–5 (see `reports/`) and is out of scope here. | No impact on the file-level inventory |

**Overall confidence: HIGH.** The comparison is a pure Git diff between two verified
commits on the authoritative branch, with a clean working tree, a verified
live/snapshot match at HEAD, and a complete per-commit attribution of every changed
file.

---

*End of audit. Prepared on branch `audit/blocksy-child-changes-after-gpa` from
`main` @ `64d8004e4e84ced2a3c10af585060af5ed06416d`; baseline
`3abd4dbe568c2acc49b0b3fcd447952ba9860f1e`.*
