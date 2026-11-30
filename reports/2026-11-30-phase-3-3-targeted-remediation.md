# Phase 3.3 — Targeted Remediation (Implementation + Runtime Verification)

**Date:** 2026-11-30
**Branch:** `feat/phase-3-3-product-load`
**Status:** COMPLETE — implementation applied and runtime-verified via CDP. **Owner-accepted
2026-11-30** (see `reports/2026-11-30-phase-3-3-owner-acceptance-and-translation.md`).
**Scope:** Implement the remediation for the two browser-test failures diagnosed in
`reports/2026-11-29-phase-3-3-browser-failure-investigation.md` (Issue A: hook-ordering /
localization; Issue B: Load-button activation), then verify the product-load flow
end-to-end in a real (headless) browser.

## Summary

Three code changes were applied to the live child theme and synced to the repo snapshot:

| # | Change | File | Root cause addressed |
|---|--------|------|----------------------|
| 1 | **Issue A** — raise the product-asset enqueue to priority `20` so `wp_localize_script()` runs *after* the script handle is registered | `inc/ani-group-product-attributes/product.php` | `window.aniGpa` was silently dropped (localize ran before register), so the JS took the "new product" branch on every screen |
| 2 | **Issue B** — unified Load-button activation: enable/disable depends only on the group selection, never on whether the product is new; removed the new-product early return | `assets/js/ani-group-product-attributes-admin.js` | The Load button was hard-disabled for new products and the select/Load handlers were never registered when `aniGpa` was missing |
| 3 | **NEW (found during runtime verification)** — make the product-ID guard robust to `wp_localize_script` serializing the PHP int as a JS **string** (`"0"`), using `parseInt` | `assets/js/ani-group-product-attributes-admin.js` | The old guard `! gpa.productId \|\| 0 === gpa.productId` did **not** catch the string `"0"`, so a REST request with `product_id=0` was still sent on the new-product screen |

Change #3 is a **new defect** that was not present in the 2026-11-29 diagnostic (which was
blocked from reaching the new-product Load click by an auth failure). It was caught only by
the runtime verification performed in this task. Details in §"New defect caught by runtime
verification".

All runtime checks pass: `window.aniGpa` is defined on all three screens, the Load button
enables/disables correctly, native row insertion works, duplicate detection works, the
new-product Load click shows the save-first message and sends **no** REST request, and the
D45 REST validation order is correct.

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
| Admin access | Logged in through `wp-login.php` via CDP (owner-supplied credentials); WordPress set the auth cookie natively |
| Browser | Headless Google Chrome 158 (CDP) |

## Fixtures Used

| Role | ID | Name | Type |
|------|----|------|------|
| Simple fixture (hidden copy of 13143) | **17601** | GPA TEST — restore verification: ماشین اصلاح فیلیپس مدل OneBlade QP2824/10 | simple |
| Variable fixture (hidden copy of 17028) | **17602** | GPA TEST — restore verification: گوشی موبایل وان پلاس مدل 15 | variable (16 variation children) |
| Test group | **17654** | GPA TEST — Phase 3.3 Test Group | `ani_gpa_group` (publish) |

Screens tested:

- `http://anishop.local/wp-admin/post.php?post=17601&action=edit`
- `http://anishop.local/wp-admin/post.php?post=17028&action=edit` → **17602**
- `http://anishop.local/wp-admin/post-new.php?post_type=product`

All fixtures are within the permanent test-fixture policy (D23). No unrelated products,
orders, or settings were touched. The Load operation only appends native attribute rows to
the unsaved product form; **no product was saved**, so no `_product_attributes` or variation
data was persisted.

## Implementation Changes

### Change 1 — Issue A: hook ordering (`product.php`)

`ani_gpa_enqueue_product_assets()` (which calls `wp_enqueue_script()` +
`wp_localize_script()`) was hooked on `admin_enqueue_scripts` at the default priority `10`,
the same priority as `ani_gpa_register_admin_assets()` (which calls `wp_register_script()`).
Because `product.php` is required before `bootstrap.php`'s own `add_action`, the enqueue
callback was *registered* first and therefore ran first — localizing a handle that was not
yet registered. `WP_Scripts::add_data()` silently drops data for an unregistered handle, so
`window.aniGpa` was never printed.

Fix (the recommended Option 1 from the 2026-11-29 diagnostic):

```php
// product.php
// Priority 20: must run AFTER `ani_gpa_register_admin_assets` (priority 10,
// registered in bootstrap.php) so the script/style handles exist before
// `wp_enqueue_script()` / `wp_localize_script()` are called. Localizing an
// unregistered handle is silently dropped by WP_Scripts::add_data(), which
// would leave `window.aniGpa` undefined at runtime.
add_action( 'admin_enqueue_scripts', 'ani_gpa_enqueue_product_assets', 20 );
```

`ani_gpa_register_admin_assets` remains at priority `10` (unchanged).

### Change 2 — Issue B: unified Load-button activation (`admin.js`)

The previous `initProductLoad()` had an early-return branch that, when the product was new
(or `aniGpa` was missing), disabled the Load button and **returned before** registering the
group-select change handler and the Load click handler. This made the Load button
permanently disabled on the new-product screen and (when `aniGpa` was undefined) on every
screen.

The branch was removed and replaced with a single `refreshLoadButton()` that keys off the
group selection only:

```javascript
function refreshLoadButton() {
    $loadBtn.prop( 'disabled', ! $select.val() );
}

// Initial state: no group selected, so Load is disabled.
refreshLoadButton();

// Toggle reveal/hide of the group selector and Load button (D37).
$toggle.on( 'change', function () {
    $controls.toggle( this.checked );
} );

// Enable Load when a valid group is selected; disable it when the
// selection is cleared. Identical for new and existing products.
$select.on( 'change', refreshLoadButton );
```

The two post-Load state resets (in the `.done()` and `.fail()` callbacks) were changed from
`$loadBtn.prop( 'disabled', false )` to `refreshLoadButton()` so the button state always
reflects the current selection.

### Change 3 — NEW: robust product-ID guard (`admin.js`)

The Load click handler guards against sending a REST request with an empty/zero product ID.
The original guard was:

```javascript
if ( ! gpa.productId || 0 === gpa.productId ) { … }
```

Runtime verification showed that `wp_localize_script()` serializes the PHP int `productId`
as a **JS string** in this environment (`typeof window.aniGpa.productId === "string"`, value
`"0"` on the new-product screen). For the string `"0"`:

- `! "0"` is `false` (a non-empty string is truthy), and
- `0 === "0"` is `false` (strict equality across types).

So the guard did **not** trigger, and the handler proceeded to send
`GET …/gpa/groups/17654/attributes?product_id=0`. The fix normalizes the value first:

```javascript
// Guard: never send a REST request with an empty or zero product ID.
// `wp_localize_script` may serialize the PHP int as a JS string
// (e.g. "0"), so normalize with parseInt before comparing. A
// falsy/NaN/non-positive ID means the product is not saved yet.
var pid = parseInt( gpa.productId, 10 );
if ( ! pid || isNaN( pid ) || pid <= 0 ) {
    $status.text( i18n.saveFirst || 'Save the product first, then load a group.' );
    return;
}
```

This correctly handles `0`, `"0"`, `""`, `null`, `undefined`, and any non-positive/NaN value,
while allowing valid positive IDs (number or string). The URL construction
(`'…?product_id=' + gpa.productId`) is unaffected because string concatenation works for both
number and string.


## Static Verification

| Check | Command | Result |
|-------|---------|--------|
| Admin JS syntax | `node --check assets/js/ani-group-product-attributes-admin.js` | **PASS** |
| `product.php` syntax | `php -l inc/ani-group-product-attributes/product.php` | **PASS** |
| `bootstrap.php` syntax | `php -l inc/ani-group-product-attributes/bootstrap.php` | **PASS** |
| Hook priorities consistent | register @10 (bootstrap.php), enqueue @20 (product.php) | **PASS** |
| Live-vs-repo diff | `diff -u` on both files | only the three intended changes |

## Runtime Verification `[CDP/HEADLESS EVIDENCE — NOT REAL-MOBILE VERIFIED]`

Method: headless Chrome 158 driven over CDP. Logged in by submitting `wp-login.php`
(owner-supplied credentials) so WordPress set the auth cookie natively. Console errors,
uncaught exceptions, and network requests were captured per screen. Full JSON:
`temp/gpa-3-3-remediation-cdp.json` (gitignored, workspace `temp/`).

### Login

| Check | Result |
|-------|--------|
| Login form fields present (`#user_login`, `#user_pass`, `#wp-submit`) | true |
| Final URL after submit | `http://anishop.local/wp-admin/` |
| Login success | **PASS** |

### Per-screen results

| Check | 17601 (simple) | 17602 (variable) | new product |
|-------|----------------|------------------|-------------|
| `window.aniGpa` exists | true | true | true |
| `aniGpa.productId` | `"17601"` (string) | `"17602"` (string) | `"0"` (string) |
| `aniGpa.isNew` | `""` (falsy) | `""` (falsy) | `"1"` |
| `aniGpa.restUrl` | `…/wp-json/anishop/v1/` | same | same |
| `aniGpa.restNonce` present | yes (len 10) | yes | yes |
| `aniGpa.i18n` keys (10) | all present | all present | all present |
| GPA section + all controls present | true | true | true |
| Load button initial state | disabled | disabled | disabled |
| Toggle: unchecked→hidden / checked→visible / unchecked→hidden | PASS | PASS | PASS |
| Select: none→disabled / group→enabled / cleared→disabled | PASS | PASS | PASS |
| Console errors | none | none | none |
| Uncaught exceptions | none | none | none |

### Load flow — existing products

| Check | 17601 | 17602 |
|-------|-------|-------|
| Attribute rows before Load | 8 | 2 |
| Load enabled after group select | true | true |
| Attribute rows after Load | 11 | 3 |
| Result | Added `pa_color`, `pa_country`, `pa_memory-capacity` | Added `pa_country`; **Skipped (already present)** `pa_color`, `pa_memory-capacity` |
| Status message | "Added: … Select terms/values …" | "Added: کشور Skipped (already present): …" |
| REST call | `…/gpa/groups/17654/attributes?product_id=17601` (GET) | `…?product_id=17602` (GET) |

This confirms: native `woocommerce_add_attribute` row insertion works, insertion is
sequential in group order, and **duplicate detection** skips attributes already present.

### Load flow — new product (the Issue B + Change 3 fix)

| Check | Result |
|-------|--------|
| Load **enables** after selecting group 17654 | **true** (was the original Issue B failure) |
| Load click → status message | **"Save the product first, then load a group."** |
| GPA REST calls made | **none** |
| Any request with `product_id=0` | **false** |

Before Change 3, this same click sent `GET …/gpa/groups/17654/attributes?product_id=0` and
showed "Loading…". After Change 3, the guard triggers, the save-first message is shown, and
no request is sent.

### D45 REST validation order (via authenticated `fetch`)

| Request | Expected | Result |
|---------|----------|--------|
| `?product_id=0` | 400 (not a positive integer) | **400** "The product_id parameter must be a positive integer." |
| (no `product_id`) | 400 (required) | **400** "پارامتر(های) گمشده: product_id" |
| `?product_id=-5` | 400 | **400** |
| `?product_id=12.5` | 400 | **400** |
| `?product_id=999999` (nonexistent) | 404 | **404** "The referenced product does not exist." |
| `?product_id=17601` (valid) | 200 | **200** |

Product validation (exists + is a product) is enforced **before** the `edit_product`
capability check, matching D45.

### Data-integrity checks (WP-CLI, read-only)

| Check | Result |
|-------|--------|
| 17602 variation children | **16** (IDs 17603–17618) — unchanged |
| GPA-specific meta on 17601 | **none** |
| GPA-specific meta on 17602 | **none** |
| Native `_product_attributes` on 17601 | present, well-formed |

No GPA-specific product metadata was created (D30), and no variation data was modified.


## Regression Checks

| Decision / behavior | Result |
|---------------------|--------|
| D37 — UI-only "Create group for this product" toggle (reveal/hide, not persisted) | **PASS** — controls show/hide on toggle; no product meta written |
| D41 — only Published groups loadable | **PASS** — the selector lists only group 17654 (publish); no draft groups rendered |
| D45 — REST validation order + security | **PASS** — see D45 table above; `X-WP-Nonce` required |
| D29 — native `woocommerce_add_attribute` insertion | **PASS** — rows structurally identical to native rows |
| Duplicate detection | **PASS** — 17602 skipped 2 already-present attributes |
| Sequential insertion in group order | **PASS** — rows appended in group order |
| Native attribute editing/saving/removal/reordering | **Not directly exercised** — Load only appends rows to the unsaved form; the native Save/Remove/Reorder controls are untouched and remain the source of truth (D30) |
| Partial-failure reporting (continue-on-failure) | **Not directly triggered** — no failing attribute was available to force a per-row failure; the code path (added/skipped/failed buckets) is present and the success path was exercised |
| Existing Group Editor (Phase 3.2) | **Not re-tested** in this run — the group-editor code path in `admin.js` (`initGroupEditor`) is unchanged by these edits |

## New Defect Caught by Runtime Verification (Change 3)

This section records the defect that was **not** in the 2026-11-29 diagnostic and was found
only by the runtime verification in this task.

- **Symptom:** on the new-product screen, clicking Load (with a group selected) sent
  `GET …/gpa/groups/17654/attributes?product_id=0` and showed "Loading…" instead of the
  save-first message.
- **Root cause:** `wp_localize_script()` serializes the PHP int `productId` as a JS **string**
  in this environment. The guard `! gpa.productId || 0 === gpa.productId` does not catch the
  string `"0"` (`! "0"` is `false`; `0 === "0"` is `false`).
- **Evidence:** `typeof window.aniGpa.productId === "string"`; the captured network request
  `…?product_id=0`; status text "Loading…" (not the save-first message).
- **Why static checks missed it:** `node --check` validates syntax only, not runtime value
  types. The 2026-11-29 diagnostic never reached this code path because browser auth was
  blocked at that time.
- **Fix:** normalize with `parseInt( gpa.productId, 10 )` and reject falsy/NaN/non-positive
  values (Change 3).
- **Re-verified:** after the fix, the new-product Load click shows the save-first message and
  sends no request (`anyProductIdZeroCall: false`).

## Changed Files

| File | Action |
|------|--------|
| `snapshots/blocksy-child/inc/ani-group-product-attributes/product.php` | **Modified** — enqueue priority 10 → 20 + comment (Change 1) |
| `snapshots/blocksy-child/assets/js/ani-group-product-attributes-admin.js` | **Modified** — unified Load-button activation (Change 2) + robust product-ID guard (Change 3) |
| `reports/2026-11-30-phase-3-3-targeted-remediation.md` | **Created** — this report |

The live child theme (`/home/ramin/Local Sites/anishop/app/public/wp-content/themes/blocksy-child/`)
was edited first and then synced to the repo snapshot; the two are byte-identical for both
files (verified with `diff -q`).

## Verification

- [x] `node --check` on the admin JS: PASS.
- [x] `php -l` on `product.php` and `bootstrap.php`: PASS.
- [x] Live-vs-repo diff contained only the three intended changes.
- [x] Runtime verification (CDP) passed on all three screens; no console errors or exceptions.
- [x] New-product Load click sends no REST request and shows the save-first message.
- [x] D45 REST validation order confirmed (0/missing/negative/decimal → 400, nonexistent → 404, valid → 200).
- [x] 17602 has 16 variation children (unchanged); no GPA-specific product meta on 17601/17602.
- [x] Live theme and repo snapshot are in sync for both changed files.

## Remaining Limitations

- **Real-mobile not verified.** All browser evidence is `[CDP/HEADLESS EVIDENCE — NOT
  REAL-MOBILE VERIFIED]`. The admin product-edit screen is a desktop admin surface; per project
  policy, mobile-only behavior would require the owner's iPhone 12 Pro via Local Live Link. No
  mobile-specific behavior is introduced by these changes.
- **Partial-failure path not force-triggered.** No attribute was available that would fail
  native row insertion, so the continue-on-failure / failed-bucket reporting was not exercised
  end-to-end (the success and skip paths were).
- **Native save not exercised.** The Load flow appends rows to the unsaved form; the native
  "Save attributes" button was intentionally not clicked, so persistence of the loaded rows
  through the native save lifecycle was not re-tested in this run (it is unchanged native
  WooCommerce behavior).
- **`wp_localize_script` stringifies ints/bools** in this environment (`productId` → string,
  `isNew` → `"1"`/`""`). The guard is now robust to this, and `isNew` is not used in the Load
  logic, so there is no functional impact; noted for awareness.

