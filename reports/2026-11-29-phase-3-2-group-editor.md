# Phase 3.2 — Group Editor

**Date:** 2026-11-29
**Branch:** `feat/phase-3-2-group-editor`
**Status:** Complete (implementation + static checks + runtime tests + regression checks) + **Stale Global Attribute Reference Remediation** (2026-11-29)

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

**Stale-reference remediation (2026-11-29) — same files re-modified:**
- `inc/ani-group-product-attributes/admin.php` — new `ani_gpa_is_attribute_ref_shape()`
  helper; `ani_gpa_get_group_attributes()` now returns valid + stale refs; meta box renders
  stale refs with a warning + remove control; save handler adds the server-side
  stale-preservation exception.
- `assets/js/ani-group-product-attributes-admin.js` — remove button now uses event
  delegation (works for server-rendered + picker-added items).
- `assets/css/ani-group-product-attributes-admin.css` — added `.ani-gpa-attribute--stale`
  and `.ani-gpa-attribute__stale-warning` styles.
- Snapshots for the three files above refreshed (byte-identical, verified with `cmp`).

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

## Stale Global Attribute Reference Remediation

**Date:** 2026-11-29
**Scope:** Narrowly scoped remediation of stale Global Attribute reference handling in the
group editor. No Phase 3.2 functionality was expanded.

### Root cause

`ani_gpa_get_group_attributes()` filtered stored references to **only valid** ones (via
`ani_gpa_is_valid_attribute_ref()`). A reference whose Global Attribute was renamed or
deleted (stale) was therefore silently dropped on read → never rendered in the editor →
not submitted on save → **auto-removed from storage**. This contradicted architecture spec
§3.3 ("Stale references are not auto-removed… the group editor **flags** stale references
so the admin can remove or replace them") and roadmap §5.2 B2-8 (stale-reference flagging).

A secondary pre-existing bug: the admin JS attached the remove-button handler only to
items created via the picker (`createItem()`), not to server-rendered items — so *no*
initial item (valid or stale) could be removed. This blocked explicit stale-reference
removal and was fixed as part of this remediation.

### Exact behavioral change

| Aspect | Before | After |
|--------|--------|-------|
| Read (`ani_gpa_get_group_attributes`) | Returns only **valid** refs | Returns all stored `pa_{slug}`-shaped refs (**valid + stale**), order preserved |
| Editor render | Stale refs invisible | Stale refs shown with `ani-gpa-attribute--stale` class, a warning, and a remove control |
| Save handler | Invalid refs always rejected | Invalid ref **preserved** only if it exactly matches a ref already stored on the same group (server-side); otherwise rejected |
| Remove button (JS) | Only picker-added items removable | All items removable (event delegation) |

### Preservation rules

- A stale reference is **never silently discarded** on read or render.
- On save, a submitted reference that fails validation is preserved **only if** it exactly
  matches a reference already stored on **that same group** (determined server-side from
  the group's stored meta — client-side flags are never trusted).
- The exception does **not** permit fabricated or foreign `pa_*` references, does **not**
  allow a stale ref to be added to another group, and does **not** weaken validation for
  new references.
- Original relative order is preserved; de-duplication still applies.
- An empty submitted array saves an empty group (old refs are not restored).

### Explicit removal behavior

- Each stale entry has a remove control (same as valid entries).
- Removing a stale entry and saving removes it; unrelated valid entries are unaffected.
- If the admin does not remove it, saving an otherwise-unchanged group preserves it.

### Tests (server-side save handler + read + render)

Executed via `wp eval-file` against the live site (administrator user). Exact command:
`wp eval-file /home/ramin/Downloads/woo-group-attributes/temp/test-stale-refs.php --allow-root`
(the script is a temporary diagnostic in gitignored `temp/`, removed after the task). Test
fixtures used `GPA TEST — ` prefixed attributes (created, registered, then deleted to become
stale) and were cleaned up afterward. **21/21 PASS:**

| # | Scenario | Result |
|---|----------|--------|
| Setup | 3 valid refs saved in order; test attr deleted → stale | PASS |
| T1 | Only valid refs → saved + read in order | PASS |
| T2 | Valid + stale → both visible in original order | PASS |
| T3 | Stale ref not removed → preserved on save | PASS |
| T4 | Stale ref explicitly removed → removed after save | PASS |
| T5 | Stale ref between two valid removed → valid order retained | PASS |
| T6 | Arbitrary nonexistent `pa_*` → rejected | PASS |
| T7 | Stale ref submitted to a different group → rejected | PASS |
| T8 | Duplicate stale ref → no duplicate stored | PASS |
| T9 | All entries removed → empty array saved | PASS |
| T10 | Malformed stored data → handled safely, no warnings | PASS |
| T10b | Non-array meta → empty array | PASS |
| T11 | Meta box renders stale class + slug + hidden input + warning | PASS |

**Regression (11/11 PASS):** `table_style` Theme Mod intact (D46); all seven customizer-guide
module files present (D46); group list count includes valid + stale; all 14 existing module
files present; GPA hooks registered; draft group save works + remains draft (D41); no
Blocksy Pro reference.

### Remaining limitations

- **Visual verification was HTML-level** (T11 asserts the rendered meta box contains the
  stale class, warning, slug, and hidden input). A screenshot-based visual pass was not
  performed in this remediation; the stale-reference rendering is verified structurally.
- **Drag-and-drop remains mouse-only** (unchanged from Phase 3.2). Touch reordering is not
  supported.
- The group list **attribute count** now includes stale references (it reflects what is
  actually stored in the group). The admin can open the editor to see which are stale.

## Malformed Serialized Metadata Handling

**Date:** 2026-11-29
**Scope:** Defensive robustness fix to the deserialization in `ani_gpa_get_group_attributes()`.
No Phase 3.2 functionality was expanded; the stale-reference preservation rules are unchanged.

### Root cause

`ani_gpa_get_group_attributes()` unserialized a raw string meta value with a bare
`unserialize( $raw, array( 'allowed_classes' => false ) )`. For malformed input — a
non-serialized string (e.g. `invalid-data`), a truncated serialized array, a serialized
scalar, or a serialized object — `unserialize()` emits a PHP warning/notice before
returning `false`. The result was still handled correctly (an empty array), but the
warning was an unnecessary side effect on the read path.

### Exact implementation change

A new helper `ani_gpa_safe_unserialize_array( $raw )` was added and is now the only
unserialization path in `ani_gpa_get_group_attributes()`:

1. **Type guard** — non-string input returns `false` immediately (no `unserialize` call).
2. **Header check** — only strings beginning with a serialized-array header
   (`/^a:\d+:\{/`) are candidates. This filters out plain text, serialized scalars
   (`s:`, `i:`, `b:`, `d:`, `N;`), and serialized objects (`O:`) **before**
   `unserialize()` is ever called, so no warning is emitted for them.
3. **Residual safety net** — the header check alone does not guarantee the whole string
   is well-formed (a truncated array still starts with `a:{count}:{`), so the candidate
   is unserialized with `@unserialize( $raw, array( 'allowed_classes' => false ) )` and
   the result is validated with `is_array()`. Object instantiation remains disabled.

The solution does **not** rely solely on `@unserialize()`: the header check is the primary
defense (most malformed input never reaches `unserialize()`), and `@` is only a residual
safety net for the truncated-array edge case. The `pa_{slug}` shape validation, the
valid + stale ordering, the save handler, the stale-preservation exception, the editor
rendering, the JavaScript, and the CSS are all unchanged.

### Tests

Executed via `wp eval-file` against the live site (administrator user). Two temporary
diagnostic scripts in gitignored `temp/` (removed after the task):
`temp/test-malformed-meta.php` (13 cases) and `temp/test-regression.php` (6 cases).
A custom error handler captured PHP warnings/notices; a test passed only if the expected
result was returned **and** no unexpected warning/notice occurred (`@`-suppressed
warnings are treated as expected).

**Malformed-metadata matrix (13/13 PASS):**

| # | Input | Expected | Result |
|---|-------|----------|--------|
| 1 | Already-unserialized array (valid refs) [e2e] | Same valid refs, same order | PASS |
| 2 | Serialized array (valid refs) [helper] | Same valid refs, same order | PASS |
| 3 | Serialized array (valid + stale) [helper] | Both preserved, same order | PASS |
| 4 | Malformed string `invalid-data` [helper] | `false`, no warning | PASS |
| 4b | Malformed string `invalid-data` [e2e] | Empty array, no warning | PASS |
| 5 | Truncated serialized array [helper] | `false`, no warning | PASS |
| 5b | Truncated serialized array [e2e] | Empty array, no warning | PASS |
| 6 | Serialized scalar [helper] | `false` | PASS |
| 7 | Serialized object [helper] | `false`, no object instantiation | PASS |
| 8 | Empty metadata [e2e] | Empty array | PASS |
| 9 | Non-array, non-string (int / null) [helper] | `false` | PASS |
| 10 | Array with malformed entries [e2e] | Only `pa_{slug}`-shaped strings retained | PASS |

**PHP warning/notice capture:** 0 unexpected warnings/notices across all 13 cases. The
truncated-array cases emit an `unserialize()` warning that is intentionally suppressed by
`@` (treated as expected); no other warning/notice was captured.

**Regression (6/6 PASS):** stale-reference preservation; explicit stale-reference removal;
arbitrary new invalid ref rejected; cross-group stale ref rejected; empty group saved;
valid refs accepted + ordered. The stale-reference behavior from commit `6f44a58` is intact.

### PHP lint

- Live file `inc/ani-group-product-attributes/admin.php`: **No syntax errors detected.**
- Snapshot `snapshots/blocksy-child/inc/ani-group-product-attributes/admin.php`: **No
  syntax errors detected.**

### Snapshot comparison

`cmp` on the live and snapshot `admin.php`: **byte-identical (IDENTICAL).**

### Remaining limitation

- The `@` operator is used as a residual safety net for the truncated-array edge case
  (a string that starts with a valid `a:{count}:{` header but is cut off mid-structure).
  This is the only place `@` is used; all other malformed input is rejected by the header
  check before `unserialize()` is called. A fully warning-free path for truncated input
  would require a complete serialized-structure parser, which is disproportionate for this
  defensive fix.

## Git state

- **Branch:** `feat/phase-3-2-group-editor` (created from the Phase 3.1 HEAD `b8c70fd`).
- **`main`:** remains at `2b4b090` (unchanged; no merge performed).
- **Commits:** focused commits on the feature branch (see commit log), including the
  stale-reference remediation commit `fix(phase-3-2): preserve and expose stale attribute
  references`.
- **Push:** branch pushed to the remote; local HEAD verified equal to remote HEAD.
- **Working tree:** clean.
- **No force-push.** No merge into `main`.

## Test cleanup

- Temporary visual-test administrator user (`gpa_visual_test`, ID 3502) — deleted.
- Leftover test groups created during testing (17624, 17626, 17627, 17631) — deleted.
- Temporary diagnostic files in `temp/` — removed after the task.
- The designated permanent test fixtures (products 13143, 17028) were **not** touched.

---

## Final Owner Review and Approval

**Date:** 2026-11-29
**Phase status:** **APPROVED / COMPLETE**
**Final reviewed HEAD:** `1bd190db2b77e37c0c55a1a10d18ac08a66e7ba3`

The project owner has reviewed the Phase 3.2 implementation and the two follow-up
remediation commits, and formally approves **Phase 3.2 — Group Editor** as
**APPROVED / COMPLETE**.

### Scope of approval

The approval covers:

- Group management interface and CRUD workflow.
- Global Attribute picker sourced from WooCommerce Global Attribute definitions.
- Ordered attribute selection and persistence.
- Server-side validation and authorization.
- Empty-group support.
- Stale Global Attribute reference detection and preservation.
- Explicit removal of stale references.
- Rejection of fabricated and cross-group stale references.
- Safe handling of malformed serialized metadata.
- Regression checks and live/snapshot consistency evidence.

### Reviewed commits

| Commit | Purpose |
|--------|---------|
| `2f1cc02` | Initial Phase 3.2 implementation (group list, meta box, save handler). |
| `6f44a582da5043f5fe84dfe6fc3a42ed2c2dd9cf` | Stale-reference remediation (flag + preserve + explicit removal). |
| `1bd190db2b77e37c0c55a1a10d18ac08a66e7ba3` | Malformed serialized metadata remediation (safe unserialization). |

**Final reviewed branch HEAD:** `1bd190db2b77e37c0c55a1a10d18ac08a66e7ba3`.

### Review basis

The owner approval is based on the **independent source review** of the committed
implementation and the **verification evidence documented in this report**. **No
implementation changes were required during the final review.**

> **Evidence provenance (preserved, not collapsed):** this report distinguishes three
> kinds of evidence, and the approval does not merge them:
> - **Source-level review** — independent reading/auditing of the committed source.
> - **Runtime tests reported by Cline** — the WP-CLI / browser runtime results recorded in
>   the sections above (reported by Cline, **not** independently re-run by the reviewer).
> - **Manual browser verification** — where performed, as noted in the report.
>
> The reviewer did **not** independently re-run the live WordPress tests; the runtime
> results stand as reported by Cline.

### Remaining limitations (carried, not blocking approval)

- **Drag-and-drop is mouse-only:** touch reordering is not supported (desktop admin
  interaction only).
- **Malformed-metadata remediation visual review:** the latest malformed-metadata
  remediation (`1bd190d`) did not receive a separate screenshot-based visual review; it was
  verified by static checks, `php -l`, and the runtime tests recorded above.

### Phase boundary

Phase 3.2 is now **formally closed and frozen**. Phase 3.3 (Product Data → Attributes
integration / Load) remains **PENDING** and requires separate, explicit owner authorization
before it may begin. This approval does **not** authorize Phase 3.3.
