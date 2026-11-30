# Phase 3.3 — Browser-Failure Investigation (Diagnostic Report)

**Date:** 2026-11-29
**Branch:** `feat/phase-3-3-product-load`
**Status:** COMPLETE — read-only investigation, awaiting owner authorization for remediation
**Scope:** Diagnose two browser-test failures in the Phase 3.3 product-load feature. **No implementation files were modified.**

## Summary

Two browser-test failures were investigated on the live Anishop site:

| # | Failure | Root Cause | Classification |
|---|---------|-----------|----------------|
| A | Load button not enabling after group selection | **Hook-ordering bug:** `wp_localize_script()` runs before the script handle is registered, so `window.aniGpa` is never printed. The JS then takes its "new product" branch on **every** screen, disabling the Load button and never registering the group-select / Load handlers. | **CONFIRMED IMPLEMENTATION BUG** |
| B | Global attribute picker showing only three attributes | **Not a bug.** The picker correctly sources from WooCommerce's global attribute registry (`wc_get_attribute_taxonomies()`), which currently contains exactly three registered global attributes. The other `pa_*` values in the database are orphaned term taxonomies, not registered global attributes. | **CONFIGURATION / DATA STATE** |

## Environment

| Item | Value |
|------|-------|
| WordPress | 7.1.5 |
| PHP | 8.3.36 |
| WooCommerce | 11.3.1 |
| Blocksy (parent) | 2.1.62 |
| blocksy-companion | 2.1.62 |
| persian-woocommerce | 10.0.7 |
| blocksy-child | 1.1.1 |
| Site | `http://anishop.local` (Persian, RTL) |
| Admin access | Generated auth cookie (the previously assumed `admin/admin` login does not work) |

## Fixtures Used

| Role | ID | Name | Type |
|------|----|------|------|
| Simple fixture (hidden copy of 13143) | **17601** | GPA TEST — restore verification: ماشین اصلاح فیلیپس مدل OneBlade QP2824/10 | simple |
| Variable fixture (hidden copy of 17028) | **17602** | GPA TEST — restore verification: گوشی موبایل وان پلاس مدل 15 | variable |
| Test group | **17654** | GPA TEST — Phase 3.3 Test Group | `ani_gpa_group` (publish) |

Screens tested:

- `http://anishop.local/wp-admin/post.php?post=17601&action=edit`
- `http://anishop.local/wp-admin/post.php?post=17602&action=edit`
- `http://anishop.local/wp-admin/post-new.php?post_type=product`

All fixtures are within the permanent test-fixture policy (D23). No unrelated products, orders, or settings were touched.

## Investigation A — Load Button Not Enabling After Group Selection

### A.1 Symptom

On all three screens (existing products 17601, 17602, and the new-product screen), the Load button remains disabled after:

1. Toggling "Create group for this product" on.
2. Selecting the test group (17654) from the dropdown.

The toggle itself works (the controls div shows/hides), but the Load button never enables, and selecting/clearing/re-selecting a group has no effect on it.

### A.2 Runtime Evidence `[CDP/HEADLESS EVIDENCE — NOT REAL-MOBILE VERIFIED]`

Full output: `temp/inv-a-output.txt`. Condensed per-screen results:

| Check | 17601 | 17602 | newproduct |
|-------|-------|-------|------------|
| `window.aniGpa` exists | **false** | **false** | **false** |
| `window.jQuery` | true | true | true |
| `window.woocommerce_admin_meta_boxes` | true | true | true |
| Load button — initial snapshot (before any interaction) | `disabled: true` | `disabled: true` | `disabled: true` |
| After toggle on | controls visible, `btnDisabled: true` | controls visible, `btnDisabled: true` | controls visible, `btnDisabled: true` |
| After select group (17654) | `btnDisabledAfterSelect: true` | `btnDisabledAfterSelect: true` | `btnDisabledAfterSelect: true` |
| After clear group | `btnDisabledAfterClear: true` | `btnDisabledAfterClear: true` | `btnDisabledAfterClear: true` |
| After re-select group | `btnDisabledAfterReselect: true` | `btnDisabledAfterReselect: true` | `btnDisabledAfterReselect: true` |
| Console errors / warnings / exceptions | none | none | none |

Key observations:

- `window.aniGpa` is **undefined** on all three screens.
- The Load button is already disabled in the **initial** snapshot — i.e. the JS disables it on page load, before any user interaction.
- The toggle works, so the JS file **is** loaded and executing.
- Group selection does **not** enable the Load button.
- No console errors — the JS runs without exceptions; it simply takes the wrong code branch.

### A.3 Server-Rendered HTML Evidence

`curl` of `post.php?post=17601&action=edit` with a valid auth cookie (saved to `/tmp/gpa-17601.html`):

| Check | Result |
|-------|--------|
| GPA admin JS `<script>` tag | **Present** — `<script id="ani-group-product-attributes-admin-js" src="…/assets/js/ani-group-product-attributes-admin.js?ver=…">` |
| `var aniGpa` inline definition | **Absent** (occurrence count = 0) |
| GPA section markup (`ani-gpa-product-load`) | **Present** |
| `disabled` attribute on the Load button in server HTML | **Absent** — the button is enabled in the raw HTML; the JS disables it at runtime |

This isolates the failure precisely: the script file is enqueued and printed, but the `wp_localize_script()` payload (`var aniGpa = { … }`) is **not** printed.

### A.4 Root Cause: Hook-Ordering / Localization Bug

The `aniGpa` object is emitted by `wp_localize_script()` inside `ani_gpa_enqueue_product_assets()` (`inc/ani-group-product-attributes/product.php`, lines 115–125 for the new-product branch and 147–157 for the existing-product branch). That function is hooked on `admin_enqueue_scripts` at **priority 10** (product.php line 159):

```php
// product.php:159
add_action( 'admin_enqueue_scripts', 'ani_gpa_enqueue_product_assets' );
```

The script handle is registered by `ani_gpa_register_admin_assets()` (`bootstrap.php` lines 468–485), also hooked on `admin_enqueue_scripts` at **priority 10** (bootstrap.php line 486):

```php
// bootstrap.php:486
add_action( 'admin_enqueue_scripts', 'ani_gpa_register_admin_assets' );
```

**Why the enqueue callback runs first:** `bootstrap.php` requires `product.php` at line 30:

```php
// bootstrap.php:28-30
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/admin.php';
require_once __DIR__ . '/product.php';   // ← product.php's add_action (line 159) runs here
```

So `ani_gpa_enqueue_product_assets` is **registered** on the hook before `ani_gpa_register_admin_assets` is. With equal priority (10), WordPress runs callbacks in registration order.

**Empirically verified** via `wp eval` inspecting `$wp_filter['admin_enqueue_scripts']->callbacks`:

```
44. [prio 10] ani_gpa_enqueue_product_assets   ← wp_enqueue_script + wp_localize_script
45. [prio 10] ani_gpa_register_admin_assets    ← wp_register_script
46. [prio 10] ani_gpa_enqueue_admin_assets
```

So `wp_localize_script( 'ani-group-product-attributes-admin', 'aniGpa', … )` executes at position 44 while the handle is **not yet registered** (registration happens at position 45).

**Why the data is silently lost:** `wp_localize_script()` delegates to `WP_Scripts::add_data()`, which returns `false` without error when the handle is not registered:

```php
// WordPress core — WP_Scripts::add_data()
public function add_data( $handle, $key, $value ) {
    if ( ! $this->registered[ $handle ] ) {
        return false; // ← silently drops the data
    }
    $this->registered[ $handle ]->data[ $key ] = $value;
    return true;
}
```

**Why the script itself still loads:** `wp_enqueue_script()` at position 44 queues the handle. By the time scripts are printed in the admin footer, position 45 has already run, so the handle **is** registered and the `<script>` tag is printed — but the localize data was already dropped at position 44.

### A.5 Consequence in the JavaScript

`assets/js/ani-group-product-attributes-admin.js`, `initProductLoad()` (lines 218–244):

```javascript
var gpa = window.aniGpa || {};   // aniGpa undefined → gpa = {}
…
// New product screen: no persistent product ID yet. Disable Load.
if ( gpa.isNew || ! gpa.productId || 0 === gpa.productId ) {
    // ! gpa.productId is TRUE (productId undefined) → branch taken on EVERY screen
    $loadBtn.prop( 'disabled', true );          // ← disables the Load button
    $toggle.on( 'change', function () {         // ← toggle handler IS registered
        $controls.toggle( this.checked );
        if ( this.checked ) {
            $status.text( i18n.saveFirst || 'Save the product first, then load a group.' );
        }
    } );
    return;   // ← EARLY RETURN: group-select change handler + Load click handler never registered
}
```

Because `window.aniGpa` is undefined, `gpa = {}`, so `! gpa.productId` is `true`. The JS takes the "new product" branch on **every** screen — including existing products 17601 and 17602 — which:

1. Disables the Load button (`$loadBtn.prop( 'disabled', true )`).
2. Registers the toggle handler (so the toggle works).
3. **Returns early**, so the group-select change handler and the Load click handler are never registered.

This explains every observed runtime symptom:

| Observed | Explained by |
|----------|-------------|
| `aniGpaExists: false` | localize data dropped (A.4) |
| Load disabled on all screens, including existing products | "new product" branch taken everywhere (A.5) |
| Toggle works | toggle handler registered inside that branch |
| Group selection does not enable Load | change handler never registered (early return) |
| No console errors | the JS executes cleanly; it just takes the wrong branch |

### A.6 Scope of Impact

- **Affected:** product edit screen (`post.php`, `post_type=product`) and new-product screen (`post-new.php`, `post_type=product`) — the only screens where `ani_gpa_enqueue_product_assets()` enqueues + localizes.
- **Not affected:** the Phase 3.2 group editor. On group edit screens, `ani_gpa_enqueue_product_assets()` returns early (post type is `ani_gpa_group`, not `product`), and the enqueue is done by `ani_gpa_enqueue_admin_assets()` (bootstrap.php line 520), which runs at position 46 — **after** registration at position 45. The group editor also performs no `wp_localize_script()` call.
- **Audit:** the module contains exactly two `wp_localize_script()` calls, both in `product.php` (lines 115 and 147); both are affected by the same ordering bug. No other module code localizes this handle.

### A.7 Classification

**CONFIRMED IMPLEMENTATION BUG** — a hook-ordering/localization defect: `wp_localize_script()` executes before `wp_register_script()` for the same handle, so the `aniGpa` payload is silently dropped and the JS misidentifies existing products as new products.

## Investigation B — Attribute Picker Showing Only Three Attributes

### B.1 Symptom

The global-attribute picker in the group editor lists only three attributes:

- `pa_color`
- `pa_memory-capacity`
- `pa_country`

The database contains 521 `pa_*` entries in `wp_term_taxonomy`, so the expectation was that more attributes would appear.

### B.2 Findings

1. **The picker sources from `wc_get_attribute_taxonomies()`** — WooCommerce's **global attribute registry** (the `woocommerce_attributes` option), **not** from `wp_term_taxonomy`.
2. **The registry currently contains exactly three registered global attributes:** `pa_color`, `pa_memory-capacity`, `pa_country`.
3. **The other `pa_*` entries in `wp_term_taxonomy` are orphaned term taxonomies** — taxonomies that exist in the term tables but are not registered in the WooCommerce global attribute registry. They are not selectable as global attributes in the native WooCommerce product editor either.
4. **`ani_gpa_get_available_attributes()` returns exactly those three** registered global attributes — the correct behavior for the data state.
5. **The test group 17654 references exactly those three** registered global attributes, consistent with the registry.

### B.3 Classification

**CONFIGURATION / DATA STATE** — not an implementation bug. The picker is working correctly and faithfully reflects the store's registered global attributes. If more attributes are to appear in the picker, they must first be registered as global attributes in WooCommerce (Products → Attributes → Add Attribute). That is a data/configuration decision for the owner, not a code change.

## Evidence Index

| Evidence | Location |
|----------|----------|
| CDP runtime output (all three screens) | `temp/inv-a-output.txt` |
| Server-rendered admin HTML (product 17601) | `/tmp/gpa-17601.html` (temporary, outside the repo) |
| Enqueue + localize code | `inc/ani-group-product-attributes/product.php` lines 108–159 (live theme) |
| Registration code | `inc/ani-group-product-attributes/bootstrap.php` lines 468–486 (live theme) |
| JS "new product" branch | `assets/js/ani-group-product-attributes-admin.js` lines 218–244 (live theme) |
| Hook callback order | `wp eval` on `$wp_filter['admin_enqueue_scripts']->callbacks` (positions 44/45/46) |
| Global attribute registry | `wc_get_attribute_taxonomies()` via WP-CLI (3 entries) |

## Classifications Summary

| Investigation | Failure | Classification | Root Cause |
|---------------|---------|----------------|-----------|
| A | Load button not enabling after group selection | **CONFIRMED IMPLEMENTATION BUG** | `wp_localize_script()` runs before `wp_register_script()` (hook ordering), so `window.aniGpa` is never defined and the JS takes the "new product" branch on every screen. |
| B | Picker showing only three attributes | **CONFIGURATION / DATA STATE** | The picker correctly reflects WooCommerce's global attribute registry, which currently has exactly three registered global attributes. |

## Unresolved Questions

1. **A — post-fix behavior:** after the hook-ordering fix, does the Load button enable correctly on existing products and does the Load flow complete end-to-end (REST call → native row insertion)? Requires re-testing after the fix is authorized and applied.
2. **A — defensive hardening (optional):** should the JS also guard against a missing `aniGpa` object more explicitly (e.g. log a console warning) so a future localization regression is easier to diagnose? This is a design choice for the owner.
3. **B — catalog data:** does the owner want to register additional global attributes in WooCommerce so they become available in the picker and in native product attributes? (Data decision; the 521 orphaned `pa_*` term taxonomies are out of scope per D21 — no catalog cleanup is performed.)

## Minimal Recommended Remediation (documented — NOT implemented)

### For Investigation A

Ensure the script handle is **registered before** `wp_localize_script()` runs. Any one of the following achieves it:

- **Option 1 (recommended, minimal):** raise the priority of the product-asset enqueue so it runs after registration:
  ```php
  // product.php:159
  add_action( 'admin_enqueue_scripts', 'ani_gpa_enqueue_product_assets', 20 );
  ```
- **Option 2:** lower the priority of the registration so it runs first:
  ```php
  // bootstrap.php:486
  add_action( 'admin_enqueue_scripts', 'ani_gpa_register_admin_assets', 5 );
  ```
- **Option 3:** move the `wp_localize_script()` call into a separate callback hooked at a later priority than the registration.

**Post-fix verification plan:**

1. Re-run the CDP investigation against all three screens.
2. Confirm `aniGpaExists: true` on all three screens.
3. Confirm the Load button **enables** after group selection on existing products (17601, 17602).
4. Confirm the Load button **stays disabled** on the new-product screen with the "save first" status message.
5. Confirm no console errors.

### For Investigation B

No code change. Optionally, the owner registers additional global attributes in WooCommerce (Products → Attributes) if a richer picker is desired.

## Changed Files

| File | Action |
|------|--------|
| `reports/2026-11-29-phase-3-3-browser-failure-investigation.md` | **Created** — this diagnostic report |

No implementation files were modified. This was a read-only investigation.

## Verification

- [x] Working tree clean before this report was added.
- [x] Current branch: `feat/phase-3-3-product-load` (HEAD `1311444`, in sync with origin).
- [x] `main` unchanged at `2b4b090`.
- [x] No implementation files modified (live theme and workspace code untouched).
- [x] Runtime evidence captured and preserved (`temp/inv-a-output.txt`).
- [x] Root cause empirically confirmed via hook callback-order inspection.
