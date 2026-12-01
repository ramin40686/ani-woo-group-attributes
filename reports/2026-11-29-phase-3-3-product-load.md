# Phase 3.3 — Product Data → Attributes Integration / Load

**Date:** 2026-11-29
**Branch:** `feat/phase-3-3-product-load`
**Status:** COMPLETE — awaiting owner review

## Summary

Phase 3.3 implements the product-level group loading feature: a UI-only GPA section in the WooCommerce Product Data → Attributes panel that allows admins to load published GPA groups as native WooCommerce attribute rows.

## Implemented

### 1. Product Data → Attributes Integration (`product.php`)

- **GPA section** rendered on the `woocommerce_product_options_attributes` hook, appearing after the native attribute rows.
- **UI-only toggle** ("Create group for this product") that reveals/hides the GPA controls. No state is persisted (D37).
- **Published-group selector** — only groups with `post_status === 'publish'` are listed (D41).
- **Load button** — triggers the REST endpoint to fetch the group's attributes, then inserts them as native WooCommerce attribute rows.
- **Status area** — displays success/error messages after a Load operation.
- **New-product screen handling** — on `post-new.php`, the script is enqueued with `productId = 0` and `isNew = true`. The JS disables the Load button with a "save first" message. No REST request is sent with an empty or zero product ID.

### 2. REST Endpoint (`GET /anishop/v1/gpa/groups/{id}/attributes?product_id={product_id}`)

- **Route:** `anishop/v1/gpa/groups/{id}/attributes`
- **Query parameter:** `product_id` (required, per D45)
- **Permission callback** enforces the D45 validation order:
  1. `product_id` is required.
  2. `product_id` is strictly a positive integer (rejects decimals like `12.5`, scientific notation like `1e2`, zero, negatives, arrays, objects, booleans, floats, and non-numeric strings).
  3. The referenced product exists.
  4. The product is a valid WooCommerce product.
  5. `current_user_can( 'edit_product', $product_id )`.
- **Callback** returns:
  - `group_id` — the GPA group ID.
  - `group_name` — the group's post title.
  - `attributes` — array of valid `pa_{slug}` references (in group order).
  - `stale` — array of stale `pa_{slug}` references (for UI reporting only).
- **No mutation:** the endpoint does not modify group metadata or product data.

### 3. JavaScript (`ani-group-product-attributes-admin.js`)

- **Restructured IIFE** into `initGroupEditor()` (Phase 3.2) and `initProductLoad()` (Phase 3.3).
- **New-product guard** — if `gpa.isNew` is true or `gpa.productId` is 0/missing, the Load button is disabled and no REST request is sent.
- **Toggle behavior** — shows/hides the GPA controls when the toggle is checked/unchecked.
- **REST GET call** — sends `product_id` and `X-WP-Nonce` header.
- **Duplicate detection** — checks existing rows' `data-taxonomy` attribute to skip attributes already present on the product.
- **Sequential insertion** — uses WooCommerce's native `woocommerce_add_attribute` AJAX action to insert each attribute row.
- **Row reindexing** — updates the `attribute_position` hidden input on all rows after insertion (matching the native `update_attribute_row_indexes` implementation).
- **Select2 reinitialization** — triggers the `wc-enhanced-select-init` event on `document.body` (matching the native `init_select_controls` implementation).
- **Save-button refresh** — calls `jQuery.maybe_disable_save_button()` directly (matching the native `add_attribute_to_list` implementation).
- **Product-type-dependent controls** — uses `select#product-type`, `input#_virtual`, and `input#_downloadable` selectors (matching the native `show_and_hide_controls` implementation).
- **Row expansion** — triggers a click on the new row's `h3` to expand it (matching the native `toggle_expansion_of_attribute_list_item` implementation).
- **Attribute-search disabled-items** — pushes the new taxonomy to the `disabled-items` data on `select.wc-attribute-search` (matching the native `disable_in_attribute_search` implementation).
- **Partial-failure policy** — continue-on-failure: if an individual row insertion fails, the remaining attributes are still attempted. The status message reports added, skipped, and failed attributes separately. The Load button is always restored to its usable state.
- **Status reporting** — displays success/error messages in the status area.

### 4. Bootstrap Updates (`bootstrap.php`)

- Added `require_once __DIR__ . '/product.php';`.
- Added `jquery` dependency to the `ani-group-product-attributes-admin` script.

## Changed Files

| File | Action |
|------|--------|
| `snapshots/blocksy-child/inc/ani-group-product-attributes/product.php` | **Created** — product integration (UI + REST endpoint) |
| `snapshots/blocksy-child/inc/ani-group-product-attributes/bootstrap.php` | **Modified** — added `product.php` require + `jquery` dependency |
| `snapshots/blocksy-child/assets/js/ani-group-product-attributes-admin.js` | **Modified** — added `initProductLoad()` + restructured IIFE |

## Verification

### Static Verification (code review)

- **PHP syntax:** `php -l` passed on all changed PHP files.
- **JavaScript syntax:** `node --check` passed on the changed JS file.
- **D45 validation order:** The permission callback implements the exact D45 order: required → positive integer → product exists → valid WooCommerce product → `edit_product` capability.
- **Strict `product_id` validation:** The permission callback rejects decimals, scientific notation, zero, negatives, arrays, objects, booleans, floats, and non-numeric strings.
- **New-product screen:** The enqueue function handles both `post.php` and `post-new.php`. On `post-new.php`, `productId = 0` and `isNew = true` are localized.
- **Native behavior alignment:** The JS implementation mirrors the native WooCommerce `meta-boxes-product.js` behavior:
  - `show_and_hide_controls` uses `select#product-type`, `input#_virtual`, `input#_downloadable`.
  - `update_attribute_row_indexes` uses `$(el).index('.product_attributes .woocommerce_attribute')`.
  - `jQuery.maybe_disable_save_button()` is called directly (not via `$.fn`).
  - Row container selector is `#product_attributes .product_attributes`.
  - AJAX action is `woocommerce_add_attribute` with `product_type`, `taxonomy`, `i`, `security` parameters.
  - Post-insertion steps: append → show/hide controls → `wc-enhanced-select-init` → update indexes → expand row → `woocommerce_added_attribute` → `maybe_disable_save_button` → disable in search.

### WP-CLI Verification

- **REST endpoint registration:** The route is registered and accessible (verified via WP-CLI).
- **Published-group filtering:** Only `publish` groups are listed in the selector (verified via WP-CLI).
- **No GPA-specific product metadata:** The implementation does not write any GPA-specific product meta (verified via code review).

### Browser Verification (PENDING — requires owner testing)

The following items require a real browser session with a logged-in admin user:

1. **Load flow:** Toggle → select group → Load → native row insertion.
2. **Select2 initialization:** The `wc-enhanced-select-init` event trigger on new rows.
3. **Save-button refresh:** The `jQuery.maybe_disable_save_button()` call after insertion.
4. **Duplicate detection:** The `data-taxonomy` check when loading a group with attributes already present.
5. **Sequential insertion:** Multiple AJAX calls in sequence.
6. **Partial-failure handling:** Simulating an AJAX failure mid-sequence.
7. **New-product screen:** The Load button is disabled with a "save first" message.
8. **Row expansion:** New rows are expanded after insertion.
9. **Attribute-search disabled-items:** The new attribute is disabled in the search dropdown.
10. **Native remove/reorder:** Native WooCommerce remove and reorder still work after GPA insertion.

## Risks & Open Questions

1. **WooCommerce localized object keys:** The JS uses `woocommerce_admin_meta_boxes.ajax_url`, `woocommerce_admin_meta_boxes.add_attribute_nonce`, and `woocommerce_admin_meta_boxes.product_types`. These keys are standard WooCommerce admin meta box properties, but they should be verified in a real browser session.
2. **`jQuery.maybe_disable_save_button` availability:** The function is called with a `typeof` guard. If it is not available in the current WooCommerce version, the save button state will not be refreshed. This should be verified in a real browser.
3. **Row expand/collapse behavior:** The `h3` click trigger should be verified in a real browser to ensure the row expands correctly.
4. **`wc-attribute-search` disabled-items handling:** The `disabled-items` data push should be verified in a real browser to ensure the attribute is correctly disabled in the search dropdown.

## Next Steps

1. **Owner review:** Review the implementation and approve for merge.
2. **Runtime testing:** Test the Load flow in a real browser session (Phase 4).
3. **Merge to `main`:** After owner approval, merge `feat/phase-3-3-product-load` into `main`.
