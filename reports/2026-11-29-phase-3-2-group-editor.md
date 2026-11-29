# Phase 3.2 — Group Editor

**Date:** 2026-11-29
**Branch:** `feat/phase-3-2-group-editor`
**Status:** Complete (implementation + static checks + runtime tests + regression checks)

## Scope

Implement the GPA **group editor** functionality (Phase 3.2) on the dedicated
`feat/phase-3-2-group-editor` branch. This phase adds the group management
interface (Section A of the GPA admin page) and the group editor meta box,
replacing the Phase 3.1 placeholder.

**In scope:**
- Group list view (name, attribute count, status, edit + delete actions, pagination).
- Group editor meta box (Global Attribute picker + drag-and-drop ordering).
- Add/remove attribute references.
- Save handler (nonce + capability + autosave/revision guards + sanitization + validation + notices).
- Persistence of ordered selected `pa_{slug}` values into `_ani_gpa_group_attributes`.
- Admin CSS (list + picker + ordered list) and admin JS (picker + drag-and-drop).
- Asset enqueue scoped to the relevant GPA admin screens.

**Out of scope (deferred to later phases):**
- Phase 3.3 (product-level group loading / Product Data → Attributes integration).
- Phase 3.4 (frontend table styling / `table_style` CSS).
- REST endpoints (Load endpoint is Phase 3.3).
- Customizer changes (D46 behavior preserved unchanged).

## Changed files

All changes are isolated in the `blocksy-child` theme. No Blocksy parent,
Blocksy Companion, or WordPress core files were modified.

| File | Action | Description |
|------|--------|-------------|
| `inc/ani-group-product-attributes/admin.php` | **Created** | Group list render, meta box register/render, save handler, attribute helpers (available attributes, validation, safe unserialization). |
| `inc/ani-group-product-attributes/bootstrap.php` | **Modified** | Added `require_once admin.php`; replaced the Section A placeholder with `ani_gpa_render_group_management()`; added `ani_gpa_is_group_edit_screen()` helper; extended `ani_gpa_enqueue_admin_assets()` to load CSS on the list + edit screens and JS on the edit screen only. |
| `assets/js/ani-group-product-attributes-admin.js` | **Created** | Vanilla, dependency-free IIFE: picker add, per-item remove, drag-and-drop reordering, empty-state toggling. |
| `assets/css/ani-group-product-attributes-admin.css` | **Modified** | Added styles for the group list table, the attribute picker, and the ordered attribute list (house palette + radii only). |

**Snapshot refresh (byte-identical to live):**
- `snapshots/blocksy-child/inc/ani-group-product-attributes/admin.php`
- `snapshots/blocksy-child/inc/ani-group-product-attributes/bootstrap.php`
- `snapshots/blocksy-child/assets/js/ani-group-product-attributes-admin.js`
- `snapshots/blocksy-child/assets/css/ani-group-product-attributes-admin.css`

## Data contract

- **CPT:** `ani_gpa_group` (native post title = group name).
- **Group meta:** `_ani_gpa_group_attributes` — an **ordered serialized array** of
  valid `pa_{slug}` Global Attribute definition references.
- **Reading stored meta:** `get_post_meta( $post_id, ANI_GPA_GROUP_ATTRIBUTES_META, true )`
  auto-unserializes stored arrays. The reader (`ani_gpa_get_group_attributes()`)
  handles both cases: if the value is already an array it is used directly; if it is a
  string it is unserialized with `unserialize( $raw, array( 'allowed_classes' => false ) )`.
  **`maybe_unserialize()` is never used** (it permits object instantiation).
- **Attribute picker source:** `wc_get_attribute_taxonomies()` — only live WooCommerce
  Global Attributes are available. Custom product attributes are **not** in this registry
  (they are stored per-product in `_product_attributes`), so the picker is inherently
  limited to Global Attributes.
- **No GPA-specific product metadata** is introduced (D30 preserved).

## Security model

- **Nonce:** `ani_gpa_group_meta` / field `ani_gpa_group_meta_nonce` (rendered in the meta box).
- **Capability:** `current_user_can( 'edit_post', $post_id )`.
- **Autosave / revision guards:** `DOING_AUTOSAVE` and `wp_is_post_revision()` checks.
- **Post-type guard:** only `ani_gpa_group` posts are processed.
- **Sanitization:** each submitted reference is passed through `sanitize_text_field()`.
- **Validation:** `ani_gpa_is_valid_attribute_ref()` requires (1) `pa_{slug}` shape
  (`/^pa_[a-z0-9]+(?:[-_][a-z0-9]+)*$/`), (2) `taxonomy_exists( $ref )`, and
  (3) `wc_attribute_taxonomy_id_by_name( $ref ) > 0`.
- **De-duplication:** duplicate references are collapsed (first-occurrence order preserved).
- **Escaping:** all output is escaped (`esc_html`, `esc_attr`, `esc_url`, `esc_js`).
- **Admin notices:** rejected (invalid) entries are surfaced via a transient-backed
  inline warning in the meta box on the next load.
- **No raw SQL** (no `wpdb->` usage). **No `maybe_unserialize()`.**

## Validation behavior

`ani_gpa_is_valid_attribute_ref()` results (verified at runtime):

| Input | Result |
|-------|--------|
| `pa_color` | VALID |
| `pa_country` | VALID |
| `pa_memory-capacity` | VALID |
| `pa_bogus` (non-existent) | INVALID |
| `color` (no `pa_` prefix) | INVALID |
| `PA_COLOR` (uppercase) | INVALID |
| `pa_color<script>` (malformed) | INVALID |
| `''` (empty) | INVALID |
| `array()` (non-string) | INVALID |

## Static checks

- **PHP lint:** `admin.php`, `bootstrap.php`, `config.php` — no syntax errors.
- **JS syntax:** `node --check` — OK.
- **No `maybe_unserialize()`:** confirmed (only referenced in doc comments).
- **No raw SQL:** confirmed (no `wpdb->` usage in the module).
- **No new dependencies / forbidden frameworks:** vanilla JS only, no frameworks.
- **Nonces / capabilities / sanitization / validation / escaping / notices:** reviewed and present.

## Runtime results

All runtime tests were executed against the live site (`http://anishop.local`) via
WP-CLI `eval-file` (switched to the administrator user) and a headless-Chrome CDP
session for visual verification.

**Validation helpers (9/9 PASS):** see the table above.

**Save handler (10/10 PASS):**
1. Save 3 attributes in a specific order — persisted in order.
2. Reorder — new order persisted.
3. Remove one (save 2) — removal persisted.
4. Save empty group (no hidden inputs) — persisted as empty array.
5. Mixed valid/invalid — only valid entries persisted.
6. Duplicates — de-duplicated (first-occurrence order preserved).
7. Invalid nonce — no change.
8. No nonce field — no change.
9. Rejected-entries transient notice — set with the rejected entries.
10. No rejected entries — transient cleared.

**Security (5/5 PASS):**
- A (unauthorized save blocked): a subscriber's save attempt left the meta unchanged.
- B (safe unserialize valid): a stored array is read back correctly.
- B2 (non-array meta → empty): a non-array meta value returns an empty array.
- B3 (filter invalid entry): an invalid entry in stored meta is filtered out.
- C (draft group manageable): a draft group can be saved and remains `draft`.

**Meta box rendering (13/13 PASS):** nonce field, picker select, add button,
attributes list, the three `pa_*` items, hidden inputs, `draggable`, remove buttons,
empty state, no custom attributes, and exactly 3 global-attribute options in the picker.

**Visual verification (headless Chrome, `[CDP/HEADLESS EVIDENCE — NOT REAL-MOBILE VERIFIED]`):**
- GPA admin list page: group table (Name/Attributes/Status/Actions, RTL) with Edit|Delete
  actions and the Display Settings section below.
- Group edit screen: "Global Attributes" meta box with the picker select, "Add" button,
  and the ordered list (`pa_color`, `pa_country`, `pa_memory-capacity`) each with a remove
  button, plus the drag-to-reorder description.

## Regression results

- **GPA submenu:** all GPA hooks registered (`admin_menu`, reorder, save, meta box, enqueue);
  the admin page is accessible (verified visually).
- **Table Style settings:** `anishop_gpa_settings` → `table_style` intact (`default`).
- **Anishop Customizer guide (D46):** preserved as a navigation guide with all **seven**
  links intact (mobile-nav, inline-variations, key-features, buy-box, search-box, hero, GPA).
- **Existing Anishop modules:** all module directories present and the theme loads without
  fatal errors (hero, home-products, mobile-nav, inline-variations, buy-box, search-box).
- **No Blocksy Pro dependency:** no `blocksy-pro` / `blocksy_pro` / Pro references in the module.

## Snapshot verification

All four changed live child-theme files were copied to `snapshots/blocksy-child/` and
verified **byte-for-byte identical** via `cmp`:
- `inc/ani-group-product-attributes/admin.php` — IDENTICAL
- `inc/ani-group-product-attributes/bootstrap.php` — IDENTICAL
- `assets/js/ani-group-product-attributes-admin.js` — IDENTICAL
- `assets/css/ani-group-product-attributes-admin.css` — IDENTICAL

## Known limitations

- **Drag-and-drop is mouse-only** (HTML5 drag events). Touch reordering is not supported
  in this phase; the admin can still add/remove attributes and the order is preserved on
  save. (Acceptable for an admin-screen feature; can be enhanced later if needed.)
- **Visual verification was headless-Chrome only** (not real-mobile). The admin screens are
  desktop-oriented; real-mobile admin use is out of scope for this phase.
- **The picker shows the attribute label + slug** (e.g. `انتخاب رنگ (pa_color)`). The label
  is the WooCommerce attribute label; the slug is shown for clarity.

## Git state

- **Branch:** `feat/phase-3-2-group-editor` (created from the Phase 3.1 HEAD `b8c70fd`).
- **`main`:** remains at `2b4b090` (unchanged; no merge performed).
- **Commits:** focused commits on the feature branch (see commit log).
- **Push:** branch pushed to the remote; local HEAD verified equal to remote HEAD.
- **Working tree:** clean.
- **No force-push.** No merge into `main`.

## Test cleanup

- Temporary visual-test administrator user (`gpa_visual_test`, ID 3502) — deleted.
- Leftover test groups created during testing (17624, 17626, 17627, 17631) — deleted.
- Temporary diagnostic files in `temp/` — removed after the task.
- The designated permanent test fixtures (products 13143, 17028) were **not** touched.