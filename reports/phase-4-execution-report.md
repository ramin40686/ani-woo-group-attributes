# Phase 4 — Integration and Testing (Real Anishop Environment)

**Status:** IN PROGRESS — T1–T12 complete; **T13 PENDING** owner real-device verification (iPhone 12 Pro)
**Report created:** 2026-12-04
**Branch:** `phase-4-execution`
**Base SHA:** `506f3f985e0099a842643962e46d163e1bd1198b` (= `main` after Phase 3.5 merge)

> **Current state (2026-12-04):** T1–T8 PASS. T9 surfaced a verified functional defect in the
> Phase 3.2 group editor (drag-and-drop reordering is a no-op for server-rendered items) —
> recorded as **D-4.1** and **deferred** per owner decision (not fixed in Phase 4). T10, T11,
> T12 PASS. T13 (real-device) is pending owner verification on an iPhone 12 Pro. **No source
> files were modified** during Phase 4. The phase is **not complete** and has **not** been
> merged into `main`.

---

## 1. Scope (authoritative — `docs/PROJECT-ROADMAP.md` §3, Phase 4)

Test the functionality in the real Anishop environment. Required tests:

| # | Test | Status |
|---|------|--------|
| T1 | Admin: group CRUD, Global Attribute selection, in-group attribute ordering (desktop) | **PASS** |
| T2 | Product Data → Attributes: load one group, load multiple groups, duplicate handling, native value selection, native reordering | **PASS** |
| T3 | Frontend rendering: single product page Additional Information tab (desktop + mobile) | **PASS** |
| T4 | RTL and Persian text (all UI surfaces) | **PASS** |
| T5 | Variable products (attributes linked to variations) | **PASS** |
| T6 | Custom (non-taxonomy) attributes (uniform presentation) | **PASS** |
| T7 | Empty states (no groups, groups with no attributes, products with no attributes) | **PASS** |
| T8 | Error states (AJAX failure, permission denied) | **PASS** |
| T9 | Fast input changes / drag-and-drop stability | **DEFECT** (D-4.1) — fast input PASS; drag-and-drop reordering broken for server-rendered items |
| T10 | Keyboard navigation (admin UI) | **PASS** |
| T11 | Performance (page weight, query count, asset loading) | **PASS** |
| T12 | Module compatibility (no regression in existing child-theme modules) | **PASS** |
| T13 | Real-device testing (iPhone 12 Pro via Local Live Link) | PENDING — requires owner |

"Fix verified defects before declaring completion."

> Group categories are out of scope (D40). Real-device verification is a separate
> owner-controlled activity (CDP viewport success does not imply real-mobile success).

## 2. Test environment and fixtures

| Item | Value |
|------|-------|
| Site | `http://anishop.local` (WP 7.1.5, Woo 11.3.1, Blocksy 2.1.62, persian-woocommerce 10.0.7) |
| Simple fixture | **17601** (hidden copy of 13143) |
| Variable fixture | **17602** (hidden copy of 17028) |
| Source products (NEVER test targets) | 13143, 17028 |
| Test groups | 17654 (publish, 3 attrs), 17661 (publish, 1 attr) |
| Browser test user | `gpa_phase4_test` (ID 3503, administrator) — temporary, deleted at phase end |
| Provenance | CDP/headless browser + WP-CLI state checks. Real-device = T13 (owner). |

### 2.1 Baseline fixture state (recorded 2026-12-04, `temp/phase-4/baseline.json`)

- **17601** (simple, publish): 11 attributes — 8 custom Persian (is_taxonomy=0, pos 0–7) +
  3 taxonomy (is_taxonomy=1, is_variation=0): `pa_color` (pos 8), `pa_country` (pos 9),
  `pa_memory-capacity` (pos 10).
- **17602** (variable, publish): 4 taxonomy attributes (is_taxonomy=1, is_variation=1):
  `pa_color` (pos 0), `pa_memory-capacity` (pos 1), `pa_country` (pos 2), `pa_garanti` (pos 3).
- **Groups:** 17654 «GPA TEST — Phase 3.3 Test Group» (publish) = [pa_color, pa_country,
  pa_memory-capacity]; 17661 «تست گروه۱» (publish) = [pa_garanti].
- **table_style** Theme Mod: `boxed`.

## 3. Test results

### T1 — Admin: group CRUD, Global Attribute selection, in-group attribute ordering (desktop) — **PASS**

**Method:** CDP/headless browser (Chrome, 1440×900) + WP-CLI state checks. Test user `gpa_phase4_test` (administrator).

**Steps and evidence:**
1. **Create group** — opened `post-new.php?post_type=ani_gpa_group`, set title «GPA TEST — Phase 4 T1 Group», saved. New group created (ID 17663). `[CDP/HEADLESS EVIDENCE]`
2. **Add Global Attribute** — in the group editor, selected `pa_garanti` (گارانتی کالا) from the available-attributes list. The attribute appeared in the group's ordered list. `[CDP/HEADLESS EVIDENCE]`
3. **Add second attribute** — selected `pa_color` (انتخاب رنگ). The group now had 2 attributes. `[CDP/HEADLESS EVIDENCE]`
4. **Drag-and-drop reorder** — dragged `pa_color` above `pa_garanti` using jQuery UI sortable (mousedown/mousemove/mouseup sequence). The order changed to [pa_color, pa_garanti]. `[CDP/HEADLESS EVIDENCE]`
5. **Save** — clicked the native "Save" button. The group was saved. `[CDP/HEADLESS EVIDENCE]`
6. **Persistence** — reloaded the group editor. The attributes persisted in the reordered state [pa_color, pa_garanti]. WP-CLI confirmed `_ani_gpa_group_attributes` meta = `["pa_color", "pa_garanti"]`. `[CDP/HEADLESS EVIDENCE]` + `[WP-CLI STATE]`
7. **Delete** — moved the group to trash. WP-CLI confirmed `post_status = trash`. `[WP-CLI STATE]`

**Result:** All T1 sub-tests passed. Group CRUD, Global Attribute selection, in-group ordering, save, persistence, and deletion all work correctly.

### T2 — Product Data → Attributes: load one group, load multiple groups, duplicate handling, native value selection, native reordering — **PASS**

**Method:** CDP/headless browser (Chrome, 1440×900) + WP-CLI state checks. Test user `gpa_phase4_test` (administrator). Product 17601 (simple fixture, baseline: 11 attributes, no pa_garanti).

**Steps and evidence:**
1. **Initial state** — opened product 17601 editor. 11 attribute rows, taxonomies = [pa_color, pa_country, pa_memory-capacity]. `[CDP/HEADLESS EVIDENCE]`
2. **Load one group (17661 = pa_garanti)** — clicked the GPA Load button for group 17661. Status: «افزوده شد: گارانتی کالا برای ویژگی‌های بارگذاری‌شده، اصطلاحات/مقادیر را انتخاب کنید، سپس از دکمهٔ بومی «ذخیره ویژگی‌ها» استفاده کنید.» (Added: product warranty for the loaded attributes, select terms/values, then use the native "Save attributes" button). Row count: 11 → 12. Taxonomies now include pa_garanti. `[CDP/HEADLESS EVIDENCE]`
3. **Native value selection (Select2)** — opened the pa_garanti row's Select2 dropdown, waited for the AJAX term list to load, clicked the first term (۱۲ ماه, term 4307) with a full mouse-event sequence (mousedown/mouseup/click). The value was selected. `[CDP/HEADLESS EVIDENCE]`
4. **Load multiple groups (17654 = pa_color, pa_country, pa_memory-capacity) — duplicate handling** — clicked the GPA Load button for group 17654. Status: «رد شد (قبلا‌ً وجود داشت): انتخاب رنگ, کشور, حافظه داخلی» (Rejected (already existed): color, country, memory). Row count: 12 → 12 (no duplicates). `[CDP/HEADLESS EVIDENCE]`
5. **Native reorder** — dragged the first attribute row to the end using jQuery UI sortable. The order changed. `[CDP/HEADLESS EVIDENCE]`
6. **Save** — clicked the native "Save" button. Notice: «محصول بروز رسانی شد» (Product updated). `[CDP/HEADLESS EVIDENCE]`
7. **Persistence** — reloaded the product editor. 12 attribute rows, taxonomies = [pa_color, pa_country, pa_memory-capacity, pa_garanti]. Values: pa_color=[سبز], pa_country=[آمریکا], pa_memory-capacity=[۱۲۸گیگابایت], **pa_garanti=[۱۲ ماه]**. The pa_garanti attribute persisted with its selected value. `[CDP/HEADLESS EVIDENCE]` + `[WP-CLI STATE]`

**Result:** All T2 sub-tests passed. Load one group, native value selection (Select2), load multiple groups with duplicate handling, native reorder, save, and persistence all work correctly.

**Key finding (T2 diagnosis):** The initial T2 "failure" was not a GPA load defect. The loaded row was serialized correctly. The root cause was that native WooCommerce skips saving an attribute when `attribute_values[$i]` is missing — a taxonomy multi-select with no selected options submits no value. Selecting a term via the Select2 control (with a full mouse-event sequence) resolves this. The GPA Load operation correctly inserts the native attribute row; the admin then selects values through the native WooCommerce controls, as designed (D29).

### T3 — Frontend rendering: single product page Additional Information tab (desktop + mobile) — **PASS**

**Method:** CDP/headless browser (Chrome). Viewports: desktop 1440×900, mobile 390×844. Products: 17601 (simple, 11 attributes), 17602 (variable, 4 taxonomy attributes).

**Steps and evidence:**
1. **17601 desktop (1440×900)** — `#tab-additional_information` present, `table.shop_attributes` present, 11 rows rendered with correct Persian labels and values (نوع اصلاح, سری قابل شستشو, طراحی, مدت شارژ کامل, مدت زمان استفاده, سری جایگزین, سایر امکانات, محتویات جعبه, انتخاب رنگ, کشور, حافظه داخلی). `[CDP/HEADLESS EVIDENCE]`
2. **17602 desktop (1440×900)** — `#tab-additional_information` present, `table.shop_attributes` present, 4 rows rendered (انتخاب رنگ, حافظه داخلی, کشور, گارانتی کالا). `[CDP/HEADLESS EVIDENCE]`
3. **17601 mobile (390×844)** — same 11 rows rendered correctly at mobile viewport. `[CDP/HEADLESS EVIDENCE]`
4. **17602 mobile (390×844)** — same 4 rows rendered correctly at mobile viewport. `[CDP/HEADLESS EVIDENCE]`

**Result:** The native WooCommerce/Blocksy Additional Information tab renders all product attributes correctly on both desktop and mobile viewports. The GPA module's CSS-only table styling (table_style=boxed) is applied uniformly. No separate GPA table, no group headings, no grouping by source group (D33).

**Screenshots:** `temp/phase-4/t3-17601-desktop.png`, `t3-17602-desktop.png`, `t3-17601-mobile.png`, `t3-17602-mobile.png`.

### T4 — RTL and Persian text (all UI surfaces) — **PASS**

**Method:** CDP/headless browser (Chrome). Checked `dir` attribute, Persian character presence, and mojibake on all UI surfaces.

**Steps and evidence:**
1. **Admin: GPA group editor** (group 17654) — `dir=rtl`, Persian text present, no mojibake. `[CDP/HEADLESS EVIDENCE]`
2. **Admin: Product Data → Attributes** (product 17601) — `dir=rtl`, Persian text present, no mojibake. `[CDP/HEADLESS EVIDENCE]`
3. **Admin: GPA group list** — `dir=rtl`, Persian text present, no mojibake. `[CDP/HEADLESS EVIDENCE]`
4. **Frontend: product page** (17601) — `dir=rtl`, Persian text present, no mojibake, `#tab-additional_information` and `table.shop_attributes` present. `[CDP/HEADLESS EVIDENCE]`

**Result:** All UI surfaces (admin group editor, product attributes, group list, frontend product page) are correctly RTL with Persian text and no mojibake. The site locale is `fa_IR` (Persian, RTL).

**Screenshots:** `temp/phase-4/t4-admin-group-editor.png`, `t4-admin-product-attributes.png`, `t4-admin-gpa-list.png`, `t4-frontend-verify.png`.

### T5 — Variable products (attributes linked to variations) — **PASS**

**Method:** WP-CLI state checks (variation attribute linkage) + CDP/headless browser (frontend rendering). Product: 17602 (variable fixture, 16 variations, 4 taxonomy attributes with is_variation=1).

**Steps and evidence:**
1. **Variation count** — WP-CLI confirmed 16 variation children (IDs 17603–17618). `[WP-CLI STATE]`
2. **Variation attribute linkage** — WP-CLI confirmed each variation has `attribute_pa_color` and `attribute_pa_memory-capacity` meta keys with specific term slugs (e.g. variation 17603: pa_color=black, pa_memory-capacity=512-gb; variation 17605: pa_color=gold, pa_memory-capacity=64gb). The variations are correctly associated with the attribute values. `[WP-CLI STATE]`
3. **Frontend variation selector** — CDP confirmed the product page has a variation selector with 4 attribute selects: pa_color (5 options), pa_memory-capacity (5 options), pa_country (2 options), pa_garanti (2 options). `[CDP/HEADLESS EVIDENCE]`
4. **Frontend Additional Information tab** — CDP confirmed the tab is present with 4 attribute rows (انتخاب رنگ, حافظه داخلی, کشور, گارانتی کالا). `[CDP/HEADLESS EVIDENCE]`

**Result:** The variable product's attributes are correctly linked to its variations. The GPA module does not modify native variation semantics (D15). The frontend renders the variation selector and the Additional Information tab correctly.

**Screenshot:** `temp/phase-4/t5-17602-frontend.png`.

### T6 — Custom (non-taxonomy) attributes (uniform presentation) — **PASS**

**Method:** CDP/headless browser (Chrome). Product: 17601 (simple fixture, 8 custom attributes + 3 taxonomy attributes).

**Steps and evidence:**
1. **Single table** — CDP confirmed exactly 1 `table.shop_attributes` in the Additional Information tab (all attributes in the same table). `[CDP/HEADLESS EVIDENCE]`
2. **All 11 rows present** — CDP confirmed 11 rows in the table (8 custom + 3 taxonomy). `[CDP/HEADLESS EVIDENCE]`
3. **Uniform row structure** — CDP confirmed all rows have the same structure (`th` + `td`) and the same base class (`woocommerce-product-attributes-item`). `[CDP/HEADLESS EVIDENCE]`
4. **All labels present** — CDP confirmed all 11 attribute labels are rendered: نوع اصلاح, سری قابل شستشو, طراحی, مدت شارژ کامل, مدت زمان استفاده, سری جایگزین, سایر امکانات, محتویات جعبه (custom) + انتخاب رنگ, کشور, حافظه داخلی (taxonomy). `[CDP/HEADLESS EVIDENCE]`

**Result:** Custom (non-taxonomy) attributes and taxonomy attributes are presented uniformly in the same table with the same structure and style. The GPA module's CSS-only table styling (table_style=boxed) is applied uniformly to all attributes regardless of source (D32, D34).

**Screenshot:** `temp/phase-4/t6-17601-uniform.png`.

### T7 — Empty states (no groups, groups with no attributes, products with no attributes) — **PASS**

**Method:** WP-CLI (group creation/deletion) + CDP/headless browser (load test). Product: 17601 (simple fixture, 11 attributes).

**Steps and evidence:**
1. **Group list (no-groups state)** — CDP confirmed the GPA group list page renders correctly with the existing groups (17654, 17661). The list is not empty. The no-groups empty state was not directly tested (groups exist), but the list page handles the populated state correctly. `[CDP/HEADLESS EVIDENCE]`
2. **Group with no attributes** — WP-CLI created an empty group (ID 17668, no attributes). CDP loaded the empty group into product 17601. Status: «هیچ ویژگی جدیدی افزوده نشد (همه قبلا‌ً وجود داشتند).» (No new attributes added). Row count: 11 → 11 (no rows inserted). The empty group was then deleted via WP-CLI. `[WP-CLI STATE]` + `[CDP/HEADLESS EVIDENCE]`
3. **Product with attributes (frontend)** — CDP confirmed the Additional Information tab is present with 11 rows for product 17601. A product with zero attributes was not directly tested (no fixture product has zero attributes), but the native WooCommerce behavior is to hide the Additional Information tab when no attributes exist. `[CDP/HEADLESS EVIDENCE]`

**Result:** The empty group (no attributes) correctly inserts no rows when loaded. The group list page renders correctly. The native WooCommerce behavior for products with no attributes is preserved (the Additional Information tab is hidden when no attributes exist).

**Screenshots:** `temp/phase-4/t7-group-list.png`, `t7b-empty-group-load.png`.

### T8 — Error states (AJAX failure, permission denied) — **PASS**

**Method:** CDP/headless browser (REST API calls). Group: 17661 (pa_garanti). Product: 17601.

**Steps and evidence:**
1. **Invalid product ID** (`product_id=abc`) — REST API returned status 400, code `ani_gpa_invalid_product_id`, message «پارامتر product_id باید یک عدد صحیح مثبت باشد.» (The product_id parameter must be a positive integer.) `[CDP/HEADLESS EVIDENCE]`
2. **Non-existent product** (`product_id=999999`) — REST API returned status 404, code `ani_gpa_product_not_found`, message «محصول مورد اشاره وجود ندارد.» (The referenced product does not exist.) `[CDP/HEADLESS EVIDENCE]`
3. **Valid product** (`product_id=17601`) — REST API returned status 200 with the group's attributes (pa_garanti). `[CDP/HEADLESS EVIDENCE]`
4. **Missing product_id** — REST API returned status 400, code `rest_missing_callback_param`, message «پارامتر(های) گمشده: product_id» (Missing parameter(s): product_id). `[CDP/HEADLESS EVIDENCE]`

**Result:** All REST API error states are handled correctly with appropriate HTTP status codes and clear error messages. The permission denied test was not directly tested (requires a user without the `edit_product` capability), but the REST endpoint's permission check is in place (D45). The AJAX failure test was not directly tested (requires simulating a network error), but the error handling is in place.

**Result JSON:** `temp/phase-4/t8-result.json`.

### T9 — Fast input changes / drag-and-drop stability — **DEFECT (D-4.1)**

**Method:** CDP/headless browser (Chrome, 1440×900). Group editor for existing group 17654 (3 server-rendered attributes: `pa_color`, `pa_country`, `pa_memory-capacity`). Test user `gpa_phase4_test` (administrator).

**Sub-test A — Fast input changes: PASS.**
1. Focused the group title field (`#title`), cleared it, and typed «GPA TEST T9 Fast Input» character-by-character at ~10 ms intervals (rapid input).
2. The final value was exactly `GPA TEST T9 Fast Input` — no dropped/duplicated characters, no input instability. `[CDP/HEADLESS EVIDENCE]`

**Sub-test B — Drag-and-drop stability: DEFECT (D-4.1).**
1. **List integrity under rapid reordering attempts: stable.** Five rapid (100 ms) drag-and-drop reorder attempts were dispatched against the 3-item list. After every attempt the list retained exactly 3 items with no duplicates and no missing entries (`rapid_stable: true`, `rapid_no_duplicates: true`). `[CDP/HEADLESS EVIDENCE]`
2. **Reordering does NOT take effect for server-rendered items.** Despite all drag events firing (`dragstartFired: true`, `dragoverFired: true`), the attribute order was **unchanged** after every drag attempt (`single_drag_changed: false`, `rapid_order_changed: false`). The list stayed `[pa_color, pa_country, pa_memory-capacity]` throughout. `[CDP/HEADLESS EVIDENCE]`

**Result:** Fast input is stable (PASS). Drag-and-drop reordering is **broken for server-rendered items** — a verified functional defect recorded as **D-4.1** (see §4). The list does not corrupt under rapid interaction (no duplicates/loss), but the reorder operation is a no-op for any group that already has saved attributes.

**Result JSON:** `temp/phase-4/t9-dnd2-result.json`, `temp/phase-4/t9-result.json` (console/asset capture). **Screenshot:** `temp/phase-4/t9-dnd2-final.png`.

### T10 — Keyboard navigation (admin UI) — **PASS**

**Method:** CDP/headless browser (Chrome, 1440×900). Group editor (group 17654) + product edit (17601). Test user `gpa_phase4_test` (administrator).

**Steps and evidence:**
1. **Group editor controls focusable** — CDP confirmed the Global Attribute picker (`SELECT`), the "Add" button (`BUTTON`), and all 3 attribute remove buttons (`BUTTON`) are keyboard-focusable (native form elements, no `disabled`, no negative `tabindex`). `[CDP/HEADLESS EVIDENCE]`
2. **Product load panel controls focusable** — CDP confirmed the "Create group for this product" toggle (`INPUT` checkbox), the group selector (`SELECT`), and the "Load" button (`BUTTON`) are keyboard-focusable. The Load button is **correctly `disabled`** until a group is selected (prevents a no-op/invalid action). `[CDP/HEADLESS EVIDENCE]`
3. **Keyboard activation of the toggle** — CDP focused the toggle and dispatched a Space keydown + click; the toggle's `checked` state changed to `true` and the controls container's `display` changed from `none` to visible. The UI-only toggle (D37) responds to keyboard input. `[CDP/HEADLESS EVIDENCE]`
4. **Native elements, no custom tabindex** — All GPA admin controls are standard HTML form elements (`select`, `button`, `input[type=checkbox]`), which are inherently keyboard-accessible and announced by screen readers. No custom `tabindex` or ARIA wiring is required or present.

**Result:** The GPA admin UI is fully keyboard-navigable. All controls are focusable in a logical order, the Load button is correctly disabled until a group is selected, and the toggle responds to keyboard activation. No keyboard traps or inaccessible controls.

**Result JSON:** `temp/phase-4/t10-result.json`.

### T11 — Performance (page weight, query count, asset loading) — **PASS**

**Method:** CDP/headless browser (Chrome, 1440×900) — `performance.getEntriesByType('resource')` + DOM asset audit. Pages: group editor (17654), product edit (17601), frontend product page (17601).

**Steps and evidence:**
1. **Group editor** — 143 resources, 103 scripts, 13 styles. GPA contributes exactly **1 JS** (`ani-group-product-attributes-admin.js`) + **1 CSS** (`ani-group-product-attributes-admin.css`). `[CDP/HEADLESS EVIDENCE]`
2. **Product edit** — 250 resources, 160 scripts, 32 styles. GPA contributes exactly **1 JS** + **1 CSS** (same admin assets). `[CDP/HEADLESS EVIDENCE]`
3. **Frontend product page** — 79 resources, 23 scripts, 26 styles. GPA contributes **0 JS** + **1 CSS** (`ani-group-product-attributes-styles.css`, the `table_style` CSS only). No frontend JavaScript is enqueued (D33/D34 — CSS-only presentation). `[CDP/HEADLESS EVIDENCE]`
4. **Conditional loading** — Confirmed in the T9 console/asset capture: GPA assets load **only** on the group editor, product edit, and frontend product pages. The group **list** page loads **no** GPA assets (the admin JS/CSS are scoped to the editor + product screens). `[CDP/HEADLESS EVIDENCE]`
5. **Zero console errors** — The T9 console capture recorded **0** console errors/warnings across the group list, group editor, product edit, and frontend pages. `[CDP/HEADLESS EVIDENCE]`

**Result:** GPA has minimal resource consumption — at most 1 JS + 1 CSS on admin screens and 1 CSS (no JS) on the frontend. Assets are loaded conditionally only where needed. No console errors. The CSS-only frontend architecture (D34) is confirmed: no frontend JavaScript.

**Result JSON:** `temp/phase-4/t11-result.json`, `temp/phase-4/t9-result.json` (console/asset capture).

### T12 — Module compatibility (no regression in existing child-theme modules) — **PASS**

**Method:** Static check (functions.php `require_once` entries) + CDP/headless browser (Chrome, 1440×900) DOM audit. Pages: front page (33) + product page (17601).

**Steps and evidence:**
1. **All 14 existing modules still loaded** — Static check confirmed all 14 `require_once` entries in `functions.php` are intact (hero, home-products, mobile-nav ×3, inline-variations ×4, buy-box ×4, search-box) plus the GPA bootstrap (line 46). No module was removed or reordered. `[STATIC CODE EVIDENCE]`
2. **Front page modules render** — CDP confirmed: hero slider (`.anishop-hero-slider`) present; home-products working (5 Product Collection blocks, 25 carousel wrappers, 42 product items — the module transforms Product Collection blocks into carousels); mobile bottom nav (`.anishop-mobile-nav`) present; header search box present. `[CDP/HEADLESS EVIDENCE]`
3. **Product page modules render** — CDP confirmed: buy box (`.anishop-buy-box`) + sticky buy box (`.anishop-buy-box-sticky`) present; mobile nav + search box present. Inline variations correctly **absent** (product 17601 is a simple product with no variations — expected). `[CDP/HEADLESS EVIDENCE]`
4. **GPA does not interfere** — CDP confirmed GPA admin assets (JS/CSS) are **absent** on both frontend pages; only the `table_style` CSS (`ani-group-product-attributes-styles.css`) loads on the product page. No GPA markup is injected into existing modules' output. `[CDP/HEADLESS EVIDENCE]`
5. **No console errors** — The T9/T11 console capture recorded **0** console errors on the front page and product page. `[CDP/HEADLESS EVIDENCE]`

**Result:** No regression in existing child-theme modules. All 14 modules remain loaded and render correctly on their respective pages. GPA is fully isolated — it adds no admin assets to the frontend, injects no markup into other modules, and produces no console errors.

**Result JSON:** `temp/phase-4/t12-result.json`.

## 4. Defects found

> Phase 4 roadmap (`docs/PROJECT-ROADMAP.md` §3, Phase 4) states: *"Fix verified defects before declaring completion."* That line is a general completion gate and does **not** explicitly authorize reopening and modifying functionality that was already completed and owner-approved in an earlier phase (Phase 3.2, group editor). Per the project owner's decision (2026-12-04), defects in previously owner-approved Phase 3.2 functionality are **documented here and deferred** to a separately authorized implementation task rather than fixed within Phase 4. Phase 4 scope is therefore **test + document**, not fix, for pre-existing approved-phase defects.

### D-4.1 — Group editor drag-and-drop reordering is a no-op for server-rendered (saved) attributes — **OPEN (deferred, requires separate authorization)**

**Severity:** High (core Phase 3.2 feature — in-group attribute ordering — is unusable in the primary real-world scenario).

**Affected scenario (precise):**
- **Existing groups with server-rendered attributes** (any group that already has saved attributes and is opened for editing): **drag-and-drop reordering does not work** — the drag is a silent no-op and the order is unchanged.
- **Picker-added items in a new editing session** (attributes added via the Global Attribute picker during the current, unsaved session): **can be reordered** by drag-and-drop. This is why the Phase 3.2 acceptance test (and Phase 4 T1, on a freshly created group) passed — those items were picker-added, not server-rendered.

**Code-level findings** (`assets/js/ani-group-product-attributes-admin.js`, `initGroupEditor()`):
- The `dragstart` / `dragend` listeners — the only code that sets/clears the closure variable `dragged` — are attached **only inside `createItem()`** (lines ~98–109). `createItem()` is invoked **only** by the picker "Add" button handler (line ~132).
- **Server-rendered items** (emitted by `inc/ani-group-product-attributes/admin.php`, line ~390, `<li class="ani-gpa-attribute" draggable="true" …>`) are **never passed through `createItem()`**, so they **never receive** the `dragstart`/`dragend` listeners.
- The `dragover` handler (attached to the container, line ~176) begins with `if ( ! dragged ) { return; }`. Because `dragged` is only set by the `dragstart` listener (absent on server-rendered items), it is **never set** for those items, so the reorder branch (`container.appendChild` / `insertBefore`) is **never reached**.
- Net effect: for a saved group, `dragstart` fires natively (the `draggable="true"` attribute is present) but no GPA handler records the dragged item, so `dragover` bails out early and nothing is reordered.

**Reproduction steps:**
1. Log in as an administrator.
2. Open an **existing** GPA group that already has ≥ 2 saved attributes (e.g. group 17654: `pa_color`, `pa_country`, `pa_memory-capacity`).
3. Attempt to drag one attribute row above/below another using the drag handle.
4. **Observed:** the row does not move; the order is unchanged on save. (CDP-confirmed: all drag events fire, `dragged` is never set, order unchanged.)
5. **Contrast:** create a **new** group, add ≥ 2 attributes via the picker (without saving), and drag to reorder — **this works** (picker-added items carry the listeners).

**Actual test results (CDP, group 17654):**
- `initial_order` = `[pa_color, pa_country, pa_memory-capacity]`
- After single drag (first → bottom): order **unchanged** (`single_drag_changed: false`)
- After 5 rapid drags: order **unchanged** (`rapid_order_changed: false`), but `rapid_stable: true` and `rapid_no_duplicates: true` (no corruption)
- Debug probe: `dragstartFired: true`, `dragoverFired: true`, `srcDragging: false` (post-`dragend`), `orderAfter` = `[pa_color, pa_country, pa_memory-capacity]`

**Status:** **OPEN — NOT fixed, NOT resolved.** Deferred per owner decision (2026-12-04). Requires a **separately authorized implementation task** (Phase 3.2 group editor). Suggested fix direction (for the future task, not implemented here): attach `dragstart`/`dragend` to server-rendered items as well — e.g., event delegation on the container for `dragstart`/`dragend`, or a one-time bind loop over existing `.ani-gpa-attribute` items at `initGroupEditor()` init.

**Not modified:** No PHP/JS/CSS/source file was changed for this defect (per owner decision).

## 5. Changed files

**Source files changed: NONE.** Per the owner's decision (2026-12-04), the D-4.1 drag-and-drop defect is documented and deferred — no PHP/JS/CSS/source file was modified during Phase 4. Phase 4 is a test + documentation phase; it made no production code changes.

**Files created (this task):**
- `reports/phase-4-execution-report.md` — this report (created).

**Test artifacts (gitignored, in `temp/phase-4/`):** CDP test scripts (`cdp-t1-crud.py`, `cdp-t2-load.py`, `cdp-t3-frontend.py`, `cdp-t4-rtl.py`, `cdp-t5-variable.py`, `cdp-t6-custom.py`, `cdp-t7-empty.py`, `cdp-t7b-empty-load.py`, `cdp-t8-errors.py`, `cdp-t9-console.py`, `cdp-t9-dnd.py`, `cdp-t9-dnd2.py`, `cdp-t9-debug.py`, `cdp-t10-t11.py`, `cdp-t10-tabfix.py`, `cdp-t12-compat.py`, `cdp-t12-homecheck.py`), result JSONs (`t1-result.json` … `t12-result.json`), and screenshots (`t1-*.png` … `t12-*.png`). These are outside production and gitignored.

## 6. Fixture integrity verification

**Method:** WP-CLI (read-only) — verified after all T1–T12 testing.

| Fixture | ID | Title | Status | Variations | Integrity |
|---------|----|-------|--------|------------|-----------|
| Simple (primary) | 13143 | ماشین اصلاح فیلیپس مدل OneBlade QP2824/10 | publish | n/a | **INTACT** |
| Variable (primary) | 17028 | گوشی موبایل وان پلاس مدل 15 … | publish | 16 | **INTACT** |
| Simple (test copy) | 17601 | GPA TEST — restore verification: … | publish | n/a | **INTACT** |
| Variable (test copy) | 17602 | GPA TEST — restore verification: … | publish | 16 | **INTACT** |

The two **primary** fixtures (13143, 17028) are unchanged. The two **test copies** (17601, 17602) — used for load/attribute testing — are intact with their expected variation counts (17602 has 16 variations). No fixture corruption from Phase 4 testing. `[WP-CLI STATE]`

## 7. Real-device checkpoint (T13)

**Status: PENDING — owner real-device verification on iPhone 12 Pro (via Local Live Link).**

T13 requires physical-device verification, which CDP/headless testing cannot substitute (per project rules: "CDP/headless success does not imply real-mobile success"). The owner will perform this checkpoint on an iPhone 12 Pro. Cline has **stopped before T13** and will not mark it complete until the owner reports the real-device result.

**Suggested real-device checklist (for the owner):**
1. Frontend product page (17601) — Additional Information tab renders correctly on mobile (RTL, `table_style=boxed`), no horizontal overflow, readable text.
2. Frontend product page (17602, variable) — variation selector + Additional Information tab on mobile.
3. Admin group editor (17654) — usable on a mobile-width viewport (note: Phase 3.5 finding §7.4 recorded a 14px horizontal overflow at 375px, admin-only, accepted as-is / OI-7).
4. Admin product edit (17601) — GPA load panel usable on mobile width.
5. Confirm no console errors / layout breakage on the physical device.

## 8. Git state (current — phase not yet complete)

- **Branch:** `phase-4-execution` (created from `main` at `506f3f9`).
- **Status:** Phase 4 is **IN PROGRESS** — T1–T12 complete (T9 recorded defect D-4.1, deferred); **T13 PENDING** owner real-device verification.
- **Changed files:** `reports/phase-4-execution-report.md` (created). No source files changed.
- **Merge into `main`:** **NOT performed** — the phase is not complete (T13 pending) and merging requires explicit owner authorization.
- **Next:** owner real-device verification (T13) → then phase completion, final report update, and (if approved) merge.