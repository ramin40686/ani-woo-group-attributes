# Blocksy Child Theme — Portability & Environment Dependency Audit

> **Task:** Full Blocksy Child Theme Portability and Environment Dependency Audit
> **Date:** 2026-12-05
> **Type:** Read-only audit (no code, documentation, WordPress, or database changes)
> **Scope:** General child-theme audit (all modules, not GPA-only)

---

## 1. Audited Commit & Target

| Item | Value |
|------|-------|
| **Audited commit SHA** | `64d8004e4e84ced2a3c10af585060af5ed06416d` |
| **Commit subject** | `docs: record Phase 5 owner acceptance and merge into main` |
| **Branch** | `main` (HEAD) |
| **Audit branch** | `audit/blocksy-child-portability` (created from `main`) |
| **Live target** | `/home/ramin/Local Sites/anishop/app/public/wp-content/themes/blocksy-child/` |
| **Repo snapshot** | `snapshots/blocksy-child/` (at `main`) |
| **Live ↔ snapshot match** | **Byte-identical** (verified with `diff -rq`, exit 0) |

Because the live child theme is byte-identical to the repository snapshot at
`main`, the audit of the live theme corresponds exactly to repository state
`64d8004e4e84ced2a3c10af585060af5ed06416d`.

### File inventory (68 files)

| Category | Count | Files |
|----------|-------|-------|
| Root | 3 | `functions.php`, `style.css`, `screenshot.jpg` |
| PHP (`inc/`) | 31 | 8 modules + `panel-builder/header` (see §3) |
| JavaScript (`assets/js/`) | 12 | one per module + `.min` search-box variant |
| CSS (`assets/css/`) | 13 | one per module + `.min` search-box variant |
| SVG icons (`assets/icons/`) | 6 | `info`, `map-marker`, `red-arrow`, `star-empty`, `store`, `test-search` |
| Languages (`languages/`) | 3 | `anishop.pot`, `fa_IR.po`, `fa_IR.mo` |

---

## 2. Audit Methodology & Coverage

**Method.** Static, read-only source audit of every file in the child-theme
directory. For each audit axis, the full tree was searched with `grep -rn`
(PHP, JS, CSS, JSON, SVG, and language files) and every PHP file was read in
full. Findings are reported with exact file paths and line numbers.

**Coverage.** 100% of the 68 files were inspected:
- All 32 PHP files read in full (root `functions.php` + 31 in `inc/`).
- All 12 JS files searched for URLs, globals, and runtime dependencies.
- All 13 CSS files searched for external references (`url()`, `@import`,
  `@font-face`), Blocksy selectors, and CSS custom properties.
- All 6 SVG icons searched for external references.
- All 3 language files searched for domain/URL references.

**Audit axes.**
1. Domain dependency (hardcoded URLs, hostnames, IPs, API endpoints).
2. Filesystem & environment dependency (absolute paths, local tooling).
3. Database & site-configuration dependency (hardcoded IDs, options, Theme
   Mods, meta, content assumptions).
4. Plugin dependency (WooCommerce, Blocksy, WooCommerce Blocks, others).
5. Parent-theme (Blocksy) dependency (hooks, functions, layer IDs, CSS
   variables, version sensitivity).
6. Module-level portability (each module assessed independently).

**Provenance.** All findings are `[STATIC CODE EVIDENCE]` (source reading).
No runtime/browser verification was performed (read-only audit; no
deployment). Items that would require runtime confirmation are marked
**NOT VERIFIED**.

---

## 3. Findings

### 3.1 Domain Dependency Audit

**Result: NO site-specific domain dependencies.**

Searches for `anishop.local`, `anishop.ir`, `anishop.com/net/org`, IP
addresses, `localhost`, `127.0.0.1`, and absolute filesystem paths returned
**zero** occurrences. The only URL-like strings in the entire theme are:

| # | Location | Value | Classification |
|---|----------|-------|----------------|
| D-1 | `inc/anishop-mobile-nav/admin.php:444` | `placeholder="https://"` | **Harmless** — input-field placeholder, not a dependency |
| D-2 | `languages/anishop.pot:6` | `Report-Msgid-Bugs-To: https://wordpress.org/support/theme/blocksy-child` | **Harmless** — POT metadata (generic placeholder URL) |
| D-3 | `assets/icons/*.svg` (all 6) | `xmlns="http://www.w3.org/2000/svg"` | **Harmless** — standard SVG XML namespace |
| D-4 | `assets/js/anishop-mobile-nav.js:64` | `'/wp-json/wc/store/v1/cart'` | **Portable** — site-relative path (no host) |

**Standard WordPress API usage (correct).** All dynamic URLs are built with
the appropriate WP APIs — no hardcoded hosts:

| API | Used at (examples) |
|-----|--------------------|
| `home_url()` | `inc/anishop-mobile-nav/render.php:89,114,200,209,244` |
| `admin_url()` | `inc/anishop-mobile-nav/admin.php:184`, `inc/ani-group-product-attributes/bootstrap.php:208,290`, `inc/anishop-buy-box/admin.php:85` |
| `rest_url()` | `inc/anishop-mobile-nav/bootstrap.php:59`, `inc/ani-group-product-attributes/product.php:119,151` |
| `get_stylesheet_directory_uri()` | all asset enqueues (every module) |
| `get_template_directory_uri()` | `functions.php:24` (parent `style.css`) |
| `get_permalink()` | `inc/anishop-mobile-nav/render.php:113` (blog page) |
| `add_query_arg()` | admin redirects & tab URLs (every admin module) |
| `get_edit_post_link()` / `wp_nonce_url()` | `inc/ani-group-product-attributes/admin.php:248-258` |

**Classification summary (domain):**
- Required site-specific dependency: **none**
- Optional site-specific reference: **none**
- Harmless external link / documentation reference: D-1, D-2, D-3
- Potential portability defect: **none**

---

### 3.2 Filesystem & Environment Dependency Audit

**Result: NO filesystem or environment dependencies.**

- **No absolute filesystem paths** anywhere (searched `/home/`, `/var/www`,
  `/usr/`, `/tmp/`, `C:\`, `/Applications/`, `/Users/` — zero hits).
- **All paths are theme-relative** via `__DIR__` (PHP `require_once` in
  `functions.php:32-46` and each module bootstrap) or
  `get_stylesheet_directory()` / `get_stylesheet_directory_uri()` (all assets).
- **Parent-theme reference** is via `get_template_directory_uri()`
  (`functions.php:24`) and `wp_get_theme( get_template() )`
  (`functions.php:26`, `inc/anishop-buy-box/render.php:294`) — standard.
- **Asset versioning** uses `filemtime()` / `file_exists()` (house convention)
  — portable, no environment assumption.
- **Icon discovery** (`inc/anishop-mobile-nav/icon-assets.php`) scans
  `get_stylesheet_directory() . '/assets/icons'` (line 47) with `scandir()`
  (line 74), validates with `realpath()` containment (lines 221-231), and reads
  with `file_get_contents()` (line 233) — all theme-relative and portable.
- **No file-permission assumptions**, no local development tools, no
  environment-specific services, no OS-specific behavior.
- **PHP compatibility:** code uses PHP 7.4+ constructs (`??`, closures,
  `array()`); no PHP 8-only syntax observed. The live environment is PHP 8.3.36,
  but the code is not tied to it.

**Classification summary (environment):**
- Required environment dependency: **none**
- Potential portability defect: **none**

---

### 3.3 Database & Site-Configuration Dependency Audit

**Result: NO hardcoded content IDs. All data dependencies are namespaced,
configurable, and degrade to safe defaults when absent.**

#### 3.3.1 Hardcoded IDs

- **No hardcoded post, page, product, category, user, or attachment IDs**
  anywhere in the theme (searched for known Anishop IDs `33`, `13143`, `17028`,
  `17601`, `17602` and general numeric-ID patterns — zero functional hits).
- The only site-option read is the **standard** WordPress `page_for_posts`
  option (`inc/anishop-mobile-nav/render.php:113`), with a graceful fallback to
  `home_url( '/blog/' )` when unset. This is a legitimate, configurable
  dependency — not a portability problem.

#### 3.3.2 Theme Mods (stored in the `theme_mods_blocksy-child` option)

All are theme-scoped (they live in the child theme's `theme_mods` option), are
read through a single sanitizer with safe defaults, and **absent = feature-off
or default behavior**. On a fresh install they simply do not exist, so the
theme renders with defaults.

| Theme Mod key | Defined at | Module | Absent behavior |
|---------------|-----------|--------|-----------------|
| `anishop_mobile_nav` | `inc/anishop-mobile-nav/config.php:40` | Mobile nav | Defaults (5-item navbar, enabled) |
| `anishop_inline_variations` | `inc/anishop-inline-variations/config.php:54` | Inline variations (Layer B) | Defaults (`enabled = false` → native dropdowns) |
| `anishop_key_features_settings` | `inc/anishop-inline-variations/key-features.php:54` | Key Features | Defaults (`enabled = true`, default title) |
| `anishop_buy_box` | `inc/anishop-buy-box/config.php:42` | Buy Box | Defaults (`enabled = false` → native layout) |
| `anishop_search_box` | `inc/anishop-search-box/config.php:25` | Search Box | Defaults (`enabled = true`, house-style values) |
| `anishop_gpa_settings` | `inc/ani-group-product-attributes/config.php:51` | GPA | Defaults (`table_style = default` → native table) |
| `header_placements` | read at `inc/anishop-search-box/bootstrap.php:44` | Search Box (presence check) | **Blocksy-owned** (Header Builder data); read-only; absent → element not detected → no assets |

> Note: `header_placements` is **not** Anishop-owned — it is Blocksy's Header
> Builder storage. The search-box module reads it (read-only) to detect whether
> the `anishop-header-search` element is placed. This is a dependency on
> Blocksy's data shape (see §5, limitation L-3).

#### 3.3.3 WordPress Options (site-wide, NOT theme-scoped)

| Option key | Defined at | Module | Note |
|------------|-----------|--------|------|
| `anishop_attribute_presentation` | `inc/anishop-inline-variations/config.php:46` | Inline variations (Layer A) | Stores per-attribute `color` classifications. Site-wide option (not Theme Mod) — see limitation L-2. |
| `page_for_posts` | read at `inc/anishop-mobile-nav/render.php:113` | Mobile nav (blog item) | Standard WP option; fallback to `/blog/`. |

#### 3.3.4 Post Meta

| Meta key | Defined at | Module | Scope |
|----------|-----------|--------|-------|
| `_anishop_hero_eyebrow` | `inc/anishop-hero/meta.php:10` | Hero | Hero slide posts |
| `_anishop_hero_description` | `inc/anishop-hero/meta.php:11` | Hero | Hero slide posts |
| `_anishop_hero_cta_text` | `inc/anishop-hero/meta.php:12` | Hero | Hero slide posts |
| `_anishop_hero_cta_url` | `inc/anishop-hero/meta.php:13` | Hero | Hero slide posts |
| `anishop_key_features` | `inc/anishop-inline-variations/key-features.php:46` | Key Features | Product posts |
| `anishop_buy_box_rows` | `inc/anishop-buy-box/config.php:60` | Buy Box | Product posts (parent) |
| `_ani_gpa_group_attributes` | `inc/ani-group-product-attributes/config.php:42` | GPA | GPA group posts |

#### 3.3.5 Term Meta

| Meta key | Defined at | Module | Scope |
|----------|-----------|--------|-------|
| `anishop_presentation_color_hex` | `inc/anishop-inline-variations/config.php:60` | Inline variations | Color-classified `pa_*` terms |

#### 3.3.6 Custom Post Types

| CPT | Defined at | Module | Menu |
|-----|-----------|--------|------|
| `anishop_hero_slide` | `inc/anishop-hero/post-type.php:14` | Hero | Top-level (position 25) |
| `ani_gpa_group` | `inc/ani-group-product-attributes/config.php:33` | GPA | Hidden (`show_in_menu = false`); UI via Products submenu |

#### 3.3.7 Transients

| Transient | Defined at | Module | Note |
|-----------|-----------|--------|------|
| `ani_gpa_group_notice_{uid}_{post_id}` | `inc/ani-group-product-attributes/admin.php:353,509` | GPA | Ephemeral (5 min); rejected-attribute notice. No portability impact. |

#### 3.3.8 Content / Taxonomy Assumptions (not hardcoded, but expected)

These are **content expectations**, not code dependencies. On a fresh site they
are simply empty until the admin creates the content:

- **Hero slides** — `anishop_hero_slide` posts with featured images (the
  slider renders nothing when empty: `inc/anishop-hero/render.php:35-37`).
- **GPA groups** — `ani_gpa_group` posts (the picker/list is empty when none).
- **Key Features** — per-product `anishop_key_features` meta (renders nothing
  when absent).
- **Buy Box rows** — per-product `anishop_buy_box_rows` meta + global rows in
  the Theme Mod (renders nothing when absent).
- **Color-classified attributes** — `pa_*` taxonomies marked `color` in the
  `anishop_attribute_presentation` option + per-term HEX (swatches render
  neutral when HEX absent).
- **Header Builder placement** — the `anishop-header-search` element must be
  placed in the Blocksy Header Builder for the search box to render.
- **Front-page Product Collection sections** — the home-products module styles
  `.wp-block-woocommerce-product-collection` carousels on the front page
  (content assumption; see limitation L-4).
- **WooCommerce pages** — Shop, Cart, My Account (created automatically by
  WooCommerce on install; used by mobile-nav URL resolution).
- **Blog page** — `page_for_posts` (for the mobile-nav blog item).

**Classification summary (database/content):**
- Hardcoded content IDs: **none**
- Legitimate configurable dependencies: all Theme Mods, the
  `anishop_attribute_presentation` option, all meta keys, both CPTs.
- Actual portability problems: **none** (all degrade to safe defaults).
- Content that must be recreated/migrated for full feature parity: see §4.

---

### 3.4 Plugin Dependency Audit

#### 3.4.1 WooCommerce — **REQUIRED** (core dependency for 7 of 8 modules)

WooCommerce is the primary plugin dependency. It is used extensively but
**always guarded** with `function_exists()` / `instanceof` checks, so the theme
does not fatal when WooCommerce is absent — the WC-dependent features simply
degrade.

**PHP functions / classes used:**

| Symbol | Used at (examples) |
|--------|--------------------|
| `wc_get_attribute_taxonomies()` | `inc/ani-group-product-attributes/admin.php:47`, `inc/anishop-inline-variations/config.php:143`, `inc/anishop-inline-variations/admin.php:489` |
| `wc_get_attribute()` | `inc/anishop-inline-variations/admin.php:80` |
| `wc_attribute_label()` | `inc/anishop-inline-variations/render.php:67`, `inc/anishop-inline-variations/key-features.php:239` |
| `wc_attribute_taxonomy_id_by_name()` | `inc/ani-group-product-attributes/admin.php:107,111` |
| `wc_get_product()` | `inc/ani-group-product-attributes/product.php:31,140,248`, `inc/anishop-buy-box/render.php:70,155,350`, `inc/anishop-inline-variations/render.php:136`, `inc/anishop-inline-variations/key-features.php:338` |
| `wc_get_page_permalink()` | `inc/anishop-mobile-nav/render.php:96,107,125` |
| `wc_get_stock_html()` | `inc/anishop-buy-box/render.php:162` |
| `WC()` / `WC()->cart` | `inc/anishop-mobile-nav/bootstrap.php:86-87`, `inc/anishop-mobile-nav/render.php:102-103`, `inc/anishop-mobile-nav/admin.php:656-657` |
| `WC_Product` (instanceof) | `inc/ani-group-product-attributes/product.php:249` |

**Conditional tags used:** `is_product()`, `is_shop()`, `is_cart()`,
`is_account_page()`, `is_product_category()`, `is_product_tag()`
(`inc/anishop-mobile-nav/render.php:90-126`, `inc/anishop-buy-box/render.php:63`,
`inc/anishop-inline-variations/render.php:132`, `inc/ani-group-product-attributes/styles.php:74,103`).

**WooCommerce hooks used:**

| Hook | Type | Used at |
|------|------|---------|
| `woocommerce_product_options_attributes` | action | `inc/ani-group-product-attributes/product.php:78` |
| `woocommerce_product_options_advanced` | action | `inc/anishop-buy-box/product-rows.php:74` |
| `woocommerce_after_add_attribute_fields` | action | `inc/anishop-inline-variations/admin.php:64` |
| `woocommerce_after_edit_attribute_fields` | action | `inc/anishop-inline-variations/admin.php:88` |
| `woocommerce_attribute_added` | action | `inc/anishop-inline-variations/admin.php:168` |
| `woocommerce_attribute_updated` | action | `inc/anishop-inline-variations/admin.php:169` |
| `woocommerce_add_to_cart_fragments` | filter | `inc/anishop-mobile-nav/bootstrap.php:94` |

**WooCommerce capabilities used:** `edit_product`
(`inc/ani-group-product-attributes/product.php:254`), `manage_woocommerce`
(`inc/anishop-inline-variations/admin.php:59,75,139`), `edit_product_terms`
(`inc/anishop-inline-variations/admin.php:573`).

**WooCommerce REST (Store API) used:** `wc/store/v1/cart`
(`inc/anishop-mobile-nav/bootstrap.php:59`, `assets/js/anishop-mobile-nav.js:64`),
`wc/store/v1/batch` (`assets/js/anishop-mobile-nav.js:370`), `wc/store/products`
(`assets/js/anishop-search-box.js:85`).

**WooCommerce admin JS dependencies:**

| Symbol | Used at |
|--------|---------|
| `window.woocommerce_admin_meta_boxes` | `assets/js/ani-group-product-attributes-admin.js:249,254` |
| `wc.ajax_url` | `assets/js/ani-group-product-attributes-admin.js:385` |
| `wc.add_attribute_nonce` | `assets/js/ani-group-product-attributes-admin.js:391` |
| `wc.product_types` | `assets/js/ani-group-product-attributes-admin.js:323-324` |
| `jQuery.maybe_disable_save_button` | `assets/js/ani-group-product-attributes-admin.js:401-402` |
| `woocommerce_add_attribute` AJAX action | `assets/js/ani-group-product-attributes-admin.js:387` |
| `woocommerce_added_attribute` event | `assets/js/ani-group-product-attributes-admin.js:400` |
| `woocommerce_variation_has_changed` / `woocommerce_update_variation_values` events | `assets/js/anishop-inline-variations.js:149-150`, `assets/js/anishop-buy-box.js:206,286` |

**If WooCommerce is inactive/missing:**
- No PHP fatal (all calls are `function_exists()`-guarded).
- GPA: attribute picker empty ("No Global Attributes are available"), product
  Load section not rendered, REST permission returns 400/404.
- Mobile nav: cart count = 0; Shop/Cart/Account URLs resolve to empty
  (`wc_get_page_permalink` returns `''` when the page is absent).
- Inline variations / Key Features / Buy Box: not rendered (gated on
  `is_product()` / `wc_get_product()`).
- Search box: product search results unavailable (Blocksy engine + Store API).
- **Graceful fallback: YES** — the theme loads and renders non-WC content
  (hero, static pages) without error.

**Status: REQUIRED** for the theme's primary (e-commerce) functionality.

#### 3.4.2 Blocksy (parent theme) — **REQUIRED** (the child theme's parent)

The child theme declares `Template: blocksy` (`style.css:5`). Blocksy Free is
the parent and is **required** — the child theme cannot function without it.
All Blocksy integrations use **Blocksy Free** features (no Blocksy Pro
dependency found).

**Blocksy hooks / filters used:**

| Hook | Type | Used at |
|------|------|---------|
| `blocksy:woocommerce:product-single:layout` | filter | `inc/anishop-buy-box/render.php:126`, `inc/anishop-inline-variations/key-features.php:556` |
| `blocksy:woocommerce:product:custom:layer` | action | `inc/anishop-buy-box/render.php:211`, `inc/anishop-inline-variations/key-features.php:605` |
| `blocksy:header:items-paths` | filter | `inc/anishop-search-box/bootstrap.php:202` |

**Blocksy functions used:**

| Function | Used at | Fallback |
|----------|---------|----------|
| `blocksy_attr_to_html()` | `inc/panel-builder/header/anishop-header-search/view.php:103` | None (required for the element wrapper) |
| `blocksy_isolated_get_search_form()` | `inc/panel-builder/header/anishop-header-search/view.php:108-109` | **YES** — falls back to `get_search_form( $form_args )` |

**Blocksy single-product layer IDs assumed** (internal implementation):
- `product_add_to_cart` — anchor for Key Features insertion
  (`inc/anishop-inline-variations/key-features.php:79`) and the Buy Box middle
  column (`inc/anishop-buy-box/render.php:11`).
- `product_price` — disabled by the Buy Box layout filter
  (`inc/anishop-buy-box/render.php:109`).

**Blocksy Live Search engine assumed** (search-box module):
- Recognition contract: `.ct-search-form[data-live-results]`
  (`inc/panel-builder/header/anishop-header-search/view.php:11`).
- Request marker: `ct_live_search=true` (`assets/js/anishop-search-box.js:80`).
- Engine global: `ct_localizations` (read, never mutated —
  `assets/js/anishop-search-box.js:31`).
- Searching state class: `.ct-searching` (`assets/js/anishop-search-box.js:103,240`).

**Blocksy single-product AJAX assumed** (mobile-nav cart sync):
- `blocksy_add_to_cart=yes` query marker on product-page add-to-cart
  (`assets/js/anishop-mobile-nav.js:306,361-362`).

**Blocksy CSS variables / selectors assumed** (all with safe fallbacks where
used as values):
- `--theme-palette-color-1/3/5/8` — `assets/css/anishop-mobile-nav.css:24-27,34-35,45,51,74,173-174,190`, `assets/css/anishop-inline-variations.css:71,77-78,137,179`, `assets/css/anishop-hero.css:5` (all have hex fallbacks).
- `--theme-form-field-*`, `--search-*` — `assets/css/anishop-search-box.css` / `.min.css` (map Anishop settings onto Blocksy's form/search variables).
- `.ct-search-form`, `.ct-pseudo-input`, `.ct-search-results`, `.ct-search-more` — `assets/css/anishop-search-box.css:55-145`.
- `.ct-module-title`, `.ct-product-*` — `assets/css/anishop-key-features.css:16-20` (visual pattern mirrors Blocksy's `additional_info` layer).

**Blocksy Theme Mod read (read-only):** `header_placements`
(`inc/anishop-search-box/bootstrap.php:44`) — see §3.3.2.

**If Blocksy is missing:** the child theme cannot be activated (WordPress
requires the parent). **Graceful fallback: N/A** (parent is mandatory).

**Status: REQUIRED** (parent theme). **Blocksy Pro: NOT required.**

#### 3.4.3 WooCommerce Blocks — **OPTIONAL** (bundled with WooCommerce)

Used by two modules for enhanced behavior; both degrade gracefully.

| Dependency | Used at | If absent |
|------------|---------|-----------|
| Product Collection block (`.wp-block-woocommerce-product-collection`, `.wc-block-product-template`, `.wc-block-product`, `.wc-block-components-product-price`) | `assets/js/anishop-home-products.js:28,64`, `assets/css/anishop-home-products.css:23-89` | Carousel nav buttons not found → no-op (no error) |
| Cart data store (`wp.data` `wc/store/cart`) | `assets/js/anishop-mobile-nav.js:113-114,272-282` | Subscription not initialized → falls back to Store API fetch |
| Cart events (`wc-blocks_added_to_cart`, `wc-blocks_removed_from_cart`, `wc-blocks_store_sync_required`) | `assets/js/anishop-mobile-nav.js:502,513-514` | Events never fire → Store API fetch fallback |

**Status: OPTIONAL.** **Graceful fallback: YES.**

#### 3.4.4 Other plugins

| Plugin | Dependency? | Evidence |
|--------|-------------|----------|
| **persian-woocommerce** | **NO** (not a code dependency) | Zero references in theme code (searched `persian` — only comments about Persian text). Compatibility was tested in Phase 4, but the theme does not require or reference it. |
| **blocksy-companion** | **NO** (not a code dependency) | Only a CSS comment about z-index (`assets/css/anishop-mobile-nav.css:10`). No functional reference. |

#### 3.4.5 WordPress core dependencies (always available)

| Dependency | Used at |
|------------|---------|
| jQuery | `inc/anishop-inline-variations/render.php:157`, `inc/anishop-mobile-nav/bootstrap.php:46`, `inc/ani-group-product-attributes/bootstrap.php:473`, `inc/anishop-buy-box/render.php:296` |
| `wp-color-picker` | `inc/anishop-inline-variations/admin.php:753-755` |
| `wp-blocks`, `wp-element`, `wp-i18n` (Gutenberg editor) | `inc/anishop-hero/block.php:33`, `assets/js/anishop-hero-editor.js:40` |
| `wp.data` (data stores) | `assets/js/anishop-mobile-nav.js:113` (guarded) |

**Status: always available** (WP core). No portability impact.

---

### 3.5 Parent-Theme (Blocksy) Version Compatibility

**No minimum Blocksy version is declared anywhere in the child theme** (no
`blocksy_version` check, no version constant, no `wp_get_theme( 'blocksy' )`
version comparison). Compatibility is therefore **undeclared and
version-sensitive**.

**Verified against:** Blocksy **2.1.62** (the live parent, LIVE-VERIFIED
2026-11-23). All Blocksy integrations were developed and tested against this
version.

**Version-sensitive surface** (internal Blocksy implementation details the
child theme relies on):

| Surface | Why it is version-sensitive |
|---------|------------------------------|
| Layer IDs `product_add_to_cart`, `product_price` | Internal single-product layout layer identifiers; if Blocksy renames/restructures them, the Buy Box and Key Features insertion silently stop working (no error). |
| `blocksy:woocommerce:product-single:layout` / `blocksy:woocommerce:product:custom:layer` | Public-ish hooks, but their payload shape (layer array with `id`/`enabled`) is an internal contract. |
| `blocksy:header:items-paths` + `inc/panel-builder/header/` element discovery | Header Builder item-path contract; element `config.php`/`view.php` shape must match Blocksy's renderer expectations. |
| `blocksy_attr_to_html()`, `blocksy_isolated_get_search_form()` | Blocksy helper functions; the latter has a `get_search_form()` fallback, the former does not. |
| Live Search engine (`.ct-search-form[data-live-results]`, `ct_live_search=true`, `ct_localizations`, `.ct-searching`) | Blocksy Free Live Search internals; the search-box module's scoped post-processing and CSS target these exact selectors/attributes. |
| `blocksy_add_to_cart=yes` single-product AJAX | Blocksy's product-page add-to-cart behavior; the mobile-nav cart sync intercepts it. |
| `--theme-palette-color-*`, `--theme-form-field-*`, `--search-*` CSS variables | Blocksy dynamic-CSS variable names; all value usages have fallbacks, but the visual integration (palette matching) depends on them existing. |
| `header_placements` Theme Mod shape | Blocksy Header Builder storage structure; the search-box presence check walks `sections → {desktop,mobile} → rows → placements → items`. |

**Assessment:** Compatibility with Blocksy 2.1.62 is established (developed +
tested). Compatibility with **other** Blocksy versions is **NOT VERIFIED** and
is not guaranteed — the theme depends on internal layer IDs, CSS variable
names, and Live Search engine internals that could change between Blocksy
releases. Per the audit instruction, compatibility with the current version
does **not** imply compatibility with every other version.

**Recommendation (for the record, not a change):** pin/document a tested
Blocksy version range (e.g. "tested with Blocksy 2.1.62") and re-verify the
Buy Box / Key Features / Search Box modules after any parent-theme major
update.

---

## 4. Module-Level Portability Matrix

Each custom child-theme module assessed independently. "Domain" = site-specific
domain dependency; "Plugin" = required plugin dependency; "Config" =
configuration that must be set; "DB/Content" = data/content that must exist.

| Module | Main purpose | Domain dep | Plugin dep | Config dep | DB/Content dep | Portability |
|--------|--------------|------------|------------|------------|----------------|-------------|
| **anishop-hero** (`inc/anishop-hero/`) | Homepage hero slider (CPT `anishop_hero_slide` + dynamic block `anishop/hero-slider`) | None | None (WP core only) | None | Hero slide posts + featured images + 4 meta keys | **PORTABLE** |
| **anishop-home-products** (`inc/anishop-home-products/`) | Front-page Product Collection carousels (prev/next nav) | None | WooCommerce + WooCommerce Blocks (Product Collection block) | None | Front page containing Product Collection sections | **PORTABLE WITH CONFIG** |
| **anishop-mobile-nav** (`inc/anishop-mobile-nav/`) | Mobile bottom navigation bar (5 system items + custom links, cart badge) | None | WooCommerce (cart count, Shop/Cart/Account URLs) — degrades | Theme Mod `anishop_mobile_nav` | WC pages (shop/cart/account); blog page | **PORTABLE WITH CONFIG** |
| **anishop-inline-variations** (`inc/anishop-inline-variations/` config/admin/render) | Inline variation display (dropdown/chip/radio/swatch) | None | WooCommerce (required) | Option `anishop_attribute_presentation` + Theme Mod `anishop_inline_variations` + term meta `anishop_presentation_color_hex` | Color-classified `pa_*` attributes + per-term HEX | **PORTABLE WITH CONFIG** |
| **Key Features** (`inc/anishop-inline-variations/key-features.php`) | Per-product key-features list below add-to-cart | None | WooCommerce + Blocksy custom layer | Theme Mod `anishop_key_features_settings` | Product meta `anishop_key_features` | **PORTABLE WITH CONFIG** |
| **anishop-buy-box** (`inc/anishop-buy-box/`) | Three-column Buy Box (price/stock mirror + trigger + rows + sticky) | None | WooCommerce + Blocksy layout filter | Theme Mod `anishop_buy_box` | Product meta `anishop_buy_box_rows` + global rows | **PORTABLE WITH CONFIG** |
| **anishop-search-box** (`inc/anishop-search-box/` + `inc/panel-builder/header/anishop-header-search/`) | Live WooCommerce product search in the Header Builder | None | Blocksy Header Builder + Live Search + WooCommerce (product search) | Theme Mod `anishop_search_box` + `header_placements` (element placement) | Header Builder placement of `anishop-header-search` | **PORTABLE WITH CONFIG** |
| **ani-group-product-attributes / GPA** (`inc/ani-group-product-attributes/`) | Reusable Global Attribute group templates; Load inserts native attribute rows | None | WooCommerce (required) | Theme Mod `anishop_gpa_settings` | CPT `ani_gpa_group` + meta `_ani_gpa_group_attributes` | **PORTABLE WITH CONFIG** |

**Cross-module notes:**
- The **Appearance → Anishop** admin page is owned by the mobile-nav module
  (`inc/anishop-mobile-nav/admin.php`); the inline-variations, key-features,
  buy-box, and search-box modules attach tabs to it via the `anishop_admin_tabs`
  filter. These four modules are therefore **structurally coupled** to the
  mobile-nav module's admin page (they hook `load-appearance_page_anishop-mobile-nav`).
  They cannot be removed independently without also removing the page owner.
- The **GPA** module is independent (its own Products submenu + admin page).
- The **hero** and **home-products** modules are independent.

---

## 5. Required Configuration for Deployment on Another Website

To deploy the child theme on another WordPress site and achieve full feature
parity, the following must be prepared. Steps 1-3 are **mandatory**; steps 4-9
are **per-feature** (only needed for the features you want).

### Mandatory (theme will not function without these)

1. **Install + activate Blocksy Free** (parent theme). Recommended: **2.1.62**
   (the only version verified). See §3.5 for version sensitivity.
2. **Install + activate WooCommerce** (required for 7 of 8 modules). WooCommerce
   auto-creates the Shop, Cart, and My Account pages on install.
3. **Install + activate the `blocksy-child` theme** (upload the theme directory;
   activate it). The theme loads with safe defaults immediately — no fatal
   errors, no required setup.

### Per-feature configuration (for full parity)

4. **Hero slider** — create `anishop_hero_slide` posts (CPT appears
   automatically) with featured images; set eyebrow/description/CTA meta via the
   slide meta box; place the `anishop/hero-slider` block on the front page.
5. **Homepage product carousels** — build the front page with WooCommerce
   **Product Collection** blocks (WooCommerce Blocks). The module styles and
   adds prev/next nav to `.wp-block-woocommerce-product-collection` tracks.
6. **Mobile bottom nav** — configure via Appearance → Anishop → Mobile Bottom
   Navbar (Theme Mod `anishop_mobile_nav`). Defaults render a 5-item navbar
   (home/shop/cart/blog/account) with no configuration.
7. **Inline variations** — enable via Appearance → Anishop → Display Variations
   Inline (Theme Mod `anishop_inline_variations`, default OFF). Mark attributes
   as `color` on Products → Attributes (Layer A, option
   `anishop_attribute_presentation`); set per-term HEX on color-term edit
   screens (term meta `anishop_presentation_color_hex`).
8. **Key Features** — enabled by default (Theme Mod
   `anishop_key_features_settings`); add per-product rows via the product-edit
   "Key Features" meta box (meta `anishop_key_features`).
9. **Buy Box** — enable via Appearance → Anishop → Buy Box Container (Theme Mod
   `anishop_buy_box`, default OFF); optionally add global rows and per-product
   rows (meta `anishop_buy_box_rows`).
10. **Search Box** — place the `anishop-header-search` element in the Blocksy
    **Header Builder**; configure via Appearance → Anishop → Search Box (Theme
    Mod `anishop_search_box`, default ON). Requires Blocksy Free Live Search.
11. **GPA (Group Product Attributes)** — create groups via Products →
    **گروه ویژگی‌های آنی** (CPT `ani_gpa_group`); set table style on the same
    page (Theme Mod `anishop_gpa_settings`, default `default` = native table).
    Load groups into products via Product Data → Attributes.
12. **Blog page** (optional) — set a Posts page (`page_for_posts`) for the
    mobile-nav blog item; otherwise it falls back to `/blog/`.

### Data migration (if moving from Anishop rather than starting fresh)

To carry over existing Anishop configuration/content, migrate:
- **Theme Mods** (in the `theme_mods_blocksy-child` option): `anishop_mobile_nav`,
  `anishop_inline_variations`, `anishop_key_features_settings`, `anishop_buy_box`,
  `anishop_search_box`, `anishop_gpa_settings`.
- **Option**: `anishop_attribute_presentation`.
- **CPT content**: `anishop_hero_slide` posts (+ meta), `ani_gpa_group` posts
  (+ meta `_ani_gpa_group_attributes`).
- **Product meta**: `anishop_key_features`, `anishop_buy_box_rows`.
- **Term meta**: `anishop_presentation_color_hex` (on color terms).
- **Blocksy Header Builder data**: `header_placements` (to preserve the
  `anishop-header-search` element placement) — this is Blocksy-owned; migrate
  via Blocksy's own export or re-place the element manually.
- **Front page** block content (Product Collection sections) — rebuild or
  migrate the page.

> A standard WordPress export/import (or a full database + files migration)
> carries all of the above automatically. A theme-only copy (files only) carries
> **none** of the data — the theme works but with defaults and empty content.

---

## 6. Known Limitations & Unresolved Questions

| # | Limitation / Question | Detail | Severity |
|---|----------------------|--------|----------|
| L-1 | **Blocksy version compatibility undeclared** | No minimum version declared; verified only against 2.1.62. Internal layer IDs, CSS variable names, and Live Search internals could change across versions. Other versions **NOT VERIFIED**. | Medium |
| L-2 | **`anishop_attribute_presentation` is a site-wide option** | Stored in the global `wp_options` table (not theme-scoped). If another theme/plugin on the target site used the same option name, a collision would occur. The `anishop_` prefix makes this unlikely but it is not theme-isolated like the Theme Mods. | Low |
| L-3 | **`header_placements` shape dependency** | The search-box presence check walks Blocksy's Header Builder Theme Mod structure. If Blocksy changes this shape, element detection (and thus asset enqueue) could break silently. | Low |
| L-4 | **Home-products assumes Product Collection sections** | The module is scoped to `body.home .wp-block-woocommerce-product-collection`. If the target front page does not use Product Collection blocks, the module is a no-op (no error, but no carousels). This is a content assumption, not a defect. | Low |
| L-5 | **GPA product section assumes the classic product editor** | The GPA Load UI renders via `woocommerce_product_options_attributes` and the Load JS drives the native `woocommerce_add_attribute` AJAX flow + `woocommerce_admin_meta_boxes`. On a site using the **block-based (Gutenberg) product editor**, the classic attributes panel (and thus the GPA section) may not be present. **NOT VERIFIED** against the block-based product editor. | Medium |
| L-6 | **Search box depends on Blocksy Live Search internals** | The module's CSS and scoped JS post-processing target Blocksy's exact search markup (`.ct-search-form`, `.ct-pseudo-input`, `.ct-search-results`) and the `ct_localizations` global. A Blocksy change to these would degrade the search box styling/behavior. | Medium |
| L-7 | **Mobile-nav cart sync depends on Store API / Woo Blocks** | The cart badge sync uses the WooCommerce Store API (`wc/store/v1/cart`) and, where available, the Woo Blocks data store. If the Store API is disabled or blocked, the badge falls back to the fragment payload only. | Low |
| L-8 | **`--theme-palette-color-*` fallbacks** | All Blocksy palette variable usages have hex fallbacks, so they never break; but on a site where Blocksy's dynamic CSS does not define these variables, the modules render with the fallback colors (not the site's palette). | Low |
| L-9 | **RTL-first design; some hardcoded `dir="rtl"`** | The theme is designed RTL-first (Persian). Most CSS uses logical properties (portable to LTR), but a few elements hardcode `dir="rtl"` (e.g. `inc/anishop-hero/render.php:52`, `assets/js/anishop-hero-editor.js`). On an LTR site these specific elements remain RTL. | Low |
| L-10 | **Some admin strings are hardcoded Persian (not translatable)** | Several admin UI strings are hardcoded Persian rather than passed through `__()` (e.g. hero CPT labels `inc/anishop-hero/post-type.php:17-28`, GPA menu label `inc/ani-group-product-attributes/bootstrap.php:97`, key-features row labels `inc/anishop-inline-variations/key-features.php:300-311`). On a non-Persian site these show Persian. This is a localization consideration, not a portability blocker. | Low |
| L-11 | **`fa_IR` translation bundled** | The `fa_IR.mo`/`.po` are bundled and loaded for the `fa_IR` locale. On a non-Persian site they are simply not loaded (English source strings show). No impact. | None |

**Unresolved questions (require owner input or runtime testing to close):**
- Q-1: Which Blocksy version range should be declared as "supported"? (Currently
  only 2.1.62 is verified.)
- Q-2: Should the theme be verified against the block-based (Gutenberg) product
  editor for the GPA and Buy Box product-edit integrations? (L-5)
- Q-3: Is the `anishop_attribute_presentation` option acceptable as site-wide,
  or should it be moved to a Theme Mod for full theme isolation? (L-2)

---

## 7. Final Portability Assessment

### Per-axis assessment

| Axis | Classification | Rationale |
|------|----------------|-----------|
| **Domain independence** | **PORTABLE** | Zero site-specific domain dependencies. No hardcoded URLs, hostnames, or IPs. All URLs built with standard WP APIs. |
| **Environment independence** | **PORTABLE** | Zero filesystem/environment dependencies. All paths theme-relative. No local tooling, no OS-specific behavior, PHP 7.4+ compatible. |
| **Plugin independence** | **PORTABLE WITH CONFIGURATION** | WooCommerce is REQUIRED (7 of 8 modules) but all usage is `function_exists()`-guarded with graceful degradation. Blocksy Free is REQUIRED (parent). WooCommerce Blocks is OPTIONAL. No dependency on persian-woocommerce or blocksy-companion. |
| **Database/content independence** | **PORTABLE WITH CONFIGURATION** | No hardcoded content IDs. All data dependencies are namespaced and degrade to safe defaults. Content (hero slides, GPA groups, key features, buy-box rows, color classifications, header placement) must be recreated or migrated for full parity. |
| **Blocksy version compatibility** | **PARTIALLY PORTABLE** | Verified only against Blocksy 2.1.62. No minimum version declared. Depends on internal layer IDs, CSS variable names, and Live Search engine internals that could change across versions. Other versions NOT VERIFIED. |
| **Overall child-theme portability** | **PORTABLE WITH CONFIGURATION** | The theme is cleanly isolated, domain-independent, environment-independent, and degrades gracefully. It can be deployed on any WordPress site running Blocksy Free (2.1.62 recommended) + WooCommerce. Full feature parity requires the per-feature configuration and content in §5. The principal caveat is Blocksy version sensitivity (§3.5, L-1). |

### Bottom line

The Anishop Blocksy child theme is **PORTABLE WITH CONFIGURATION**. It contains
**no** domain-specific, environment-specific, or hardcoded-content dependencies.
Its only hard requirements are the **Blocksy Free parent theme** (version
2.1.62 verified) and **WooCommerce** (for the e-commerce modules). All
configuration is namespaced, sanitized, and defaults safely when absent. The
main portability caveat is **Blocksy version sensitivity** — the theme relies on
internal Blocksy implementation details (layer IDs, CSS variables, Live Search
internals) that are verified only for 2.1.62 and could change in other
versions.

---

## Appendix A — Changed Files (this audit task)

This audit is read-only. The only file created by this task is:

- **Created:** `docs/implementation/blocksy-child-portability-audit.md` (this report)

No application code, existing documentation, WordPress files, database, or
settings were modified. No deployment or upload was performed.

