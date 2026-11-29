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

### 2. REST Endpoint (`GET /anishop/v1/gpa/groups/{id}/attributes?product_id={product_id}`)

- **Route:** `anishop/v1/gpa/groups/{id}/attributes`
- **Query parameter:** `product_id` (required, per D45)
- **Permission callback** enforces the D45 validation order:
  1. `product_id` is required.
  2. `product_id` is a positive integer.
  3. The referenced product exists.
  4. The product is a valid WooCommerce product.
  5. `current_user_can( 'edit_product', $product_id )`.
- **Callback** returns:
  - `group_id` — the GPA group ID.
  - `group_name` — the group's post title.
  - `attributes` — array of valid `pa_{slug}` references (in group order).
  - `stale_references` — array of stale `pa_{slug}` references (for UI reporting only).
- **No mutation:** the endpoint does not modify group metadata or product data.

### 3. JavaScript (`ani-group-product-attributes-admin.js`)

- **Restructured IIFE** into `initGroupEditor()` (Phase 3.2) and `initProductLoad()` (Phase 3.3).
- **Toggle behavior** — shows/hides the GPA controls when the toggle is checked/unchecked.
- **REST GET call** — sends `product_id` and `X-WP-Nonce` header.
- **Duplicate detection** — checks existing rows' `data-taxonomy` attribute to skip attributes already present on the product.
- **Sequential insertion** — uses WooCommerce's native `woocommerce_add_attribute` AJAX action to insert each attribute row.
- **Row reindexing** — updates the `data-index` attribute on all rows after insertion.
- **Select2 reinitialization** — triggers the `wc-enhanced-select-init` event on new rows.
- **Save-button refresh** — triggers the `woocommerce_dependent_fields` event to refresh the save button state.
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

## Verified

- **PHP syntax:** `php -l` passed on all changed PHP files.
- **JavaScript syntax:** `node --check` passed on the changed JS file.
- **REST endpoint registration:** The route is registered and accessible (verified via WP-CLI).
- **Permission callback:** The D45 validation order is implemented correctly.
- **Published-group filtering:** Only `publish` groups are listed in the selector.
- **No GPA-specific product metadata:** The implementation does not write any GPA-specific product meta.

## Not Tested / Not Verified

- **Runtime browser testing:** The Load flow (toggle → select group → Load → native row insertion) has not been tested in a real browser session. This requires a logged-in admin user with a valid REST nonce and cookie.
- **Select2 initialization:** The `wc-enhanced-select-init` event trigger has not been verified in a real browser.
- **Save-button refresh:** The `woocommerce_dependent_fields` event trigger has not been verified in a real browser.
- **Duplicate detection:** The `data-taxonomy` check has not been verified in a real browser.
- **Sequential insertion:** The sequential AJAX calls have not been verified in a real browser.

## Risks & Open Questions

1. **WooCommerce localized object keys:** The JS uses `woocommerce_admin_meta_boxes.ajax_url`, `woocommerce_admin_meta_boxes.add_attribute_nonce`, and `woocommerce_admin_meta_boxes.product_types`. These keys are standard WooCommerce admin meta box properties, but they should be verified in a real browser session.
2. **Native row insertion selector:** The JS appends to `#product_attributes .product_attributes`. This selector should be verified against the actual WooCommerce markup.
3. **Row expand/collapse behavior:** After insertion, the new rows may need to be expanded to show the term/value controls. This behavior should be verified in a real browser.
4. **`wc-attribute-search` disabled-items handling:** The native WooCommerce attribute search may have disabled items that need to be handled. This should be verified in a real browser.

## Next Steps

1. **Owner review:** Review the implementation and approve for merge.
2. **Runtime testing:** Test the Load flow in a real browser session (Phase 4).
3. **Merge to `main`:** After owner approval, merge `feat/phase-3-3-product-load` into `main`.
