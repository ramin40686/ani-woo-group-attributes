# GPA — Operations, Configuration, and Rollback

> **Purpose:** Operational reference for installing, configuring, using, and rolling back the
> GPA (Group Product Attributes) module in the Anishop `blocksy-child` theme.
> **Audience:** Store maintainers and developers who operate or maintain the deployed module.
> **Scope:** This document covers **how to operate and maintain** the module. It does **not**
> repeat the design rationale (see `docs/architecture/phase-2a-architecture-specification.md`)
> or the implementation plan (see `docs/implementation/phase-3-implementation-roadmap.md`); it
> references those for details.
> **Basis:** All statements reflect the implementation as of Phase 5 Task 3 (2026-12-05), based
> on the code in `snapshots/blocksy-child/` (byte-identical to the live theme) and the verified
> environment. Decision references (D#) are in `.clinerules/decisions.md`.

---

## 1. What GPA is (summary)

GPA is a **reusable Global WooCommerce Attribute Template Manager** implemented as a module of
the `blocksy-child` theme (not a standalone plugin). A **GPA group** is a template of ordered
**Global Attribute definitions** (WooCommerce `pa_{slug}` taxonomies). **Loading** a group
inserts those definitions into a product's **native** WooCommerce attribute collection; the
product's **native attribute data (`_product_attributes`) is the single source of truth**; and
**all** product attributes (GPA-loaded, manual Global, and Custom) render through the
**standard WooCommerce/Blocksy Additional Information tab**. GPA writes no GPA-specific product
metadata and performs no separate frontend rendering. (Decisions D28–D34, D36–D46; architecture
specification §1–§10.)

---

## 2. Installation and deployment

### 2.1 What the module consists of

The module is a set of files inside the `blocksy-child` theme. The complete file inventory:

| File | Role |
|------|------|
| `inc/ani-group-product-attributes/bootstrap.php` | CPT registration, admin submenu, GPA admin page, display-settings save handler, Customizer navigation guide, asset registration |
| `inc/ani-group-product-attributes/config.php` | Constants, settings schema, single sanitizer |
| `inc/ani-group-product-attributes/admin.php` | Group list, group editor meta box, group save handler, attribute helpers |
| `inc/ani-group-product-attributes/product.php` | Product Data → Attributes section, Load REST endpoint, product-screen assets |
| `inc/ani-group-product-attributes/styles.php` | Frontend table-style body class + conditional CSS enqueue |
| `assets/js/ani-group-product-attributes-admin.js` | Group editor (picker, remove, drag-and-drop) + product Load (REST + native row insertion) |
| `assets/css/ani-group-product-attributes-admin.css` | Admin UI styles |
| `assets/css/ani-group-product-attributes-styles.css` | Frontend `minimal` / `boxed` table styles |
| `functions.php` (line 46) | `require_once __DIR__ . '/inc/ani-group-product-attributes/bootstrap.php';` |
| `languages/anishop.pot`, `languages/fa_IR.po`, `languages/fa_IR.mo` | Translations (GPA strings merged into the theme-wide files; text domain `anishop`) |

> **Note:** the language files are **theme-wide** (they contain strings for all child-theme
> modules), not GPA-specific. A module-scoped rollback does not need to touch them (unused
> translations are harmless); a full-theme restore brings the correct versions automatically.

### 2.2 Deployment model

- The **live theme** (`/home/ramin/Local Sites/anishop/app/public/wp-content/themes/blocksy-child/`)
  is the deployment target and the only place the module runs.
- The repository keeps a **snapshot** of the live theme at `snapshots/blocksy-child/`, refreshed
  and committed whenever the live theme changes (decision D12). The snapshot is the repository's
  record of the deployed state.
- The module is **not** a plugin: there is no install/activate step. Deploying the module =
  placing the module files in the live theme and ensuring the `functions.php` `require_once`
  line is present.

### 2.3 Deploying the module (from the repository)

To deploy the module (or a specific recorded version of it) from the repository to the live
theme:

1. Identify the target commit (see §7.1).
2. Extract the target commit's snapshot:
   ```bash
   mkdir -p /tmp/gpa-deploy-<target-sha>
   git archive <target-sha> snapshots/blocksy-child | tar -x -C /tmp/gpa-deploy-<target-sha>
   ```
3. Back up the current live theme (safety — see §7.5):
   ```bash
   cp -a '<live-theme>' "/tmp/gpa-backup-$(date +%Y%m%d-%H%M%S)"
   ```
4. Copy the snapshot to the live theme:
   ```bash
   rsync -a --delete /tmp/gpa-deploy-<target-sha>/snapshots/blocksy-child/ '<live-theme>/'
   ```
5. Verify (see §7.4).

> In normal development, changes are made **directly in the live theme**, then the snapshot is
> refreshed to match and committed. The procedure above is for deploying a specific recorded
> version (e.g. a rollback, or a fresh install from the repository).

### 2.4 Post-deployment verification

- PHP syntax: `php -l` on all 5 module PHP files (no syntax errors).
- The site loads without a white screen / fatal error.
- The GPA admin page renders: **Products → گروه ویژگی‌های آنی** (the submenu appears immediately
  after the WooCommerce **Attributes** submenu).
- A product edit screen shows the GPA section inside **Product Data → Attributes**.
- A frontend product page renders the Additional Information tab.
- No new console errors (admin or frontend).

---

## 3. Environment and dependencies

### 3.1 Required environment (verified)

| Component | Verified version | Notes |
|-----------|------------------|-------|
| WordPress | 7.1.5 | Verified live |
| PHP | 8.3.36 | Local by Flywheel |
| WooCommerce | 11.3.1 | GPA depends on verified WC 11.3.1 behavior (`woocommerce_add_attribute`, `prepare_attributes`, `shop_attributes`) |
| Blocksy (parent, Free) | 2.1.62 | Frontend relies on Blocksy's native Additional Information tab rendering |
| blocksy-companion | 2.1.62 | Active |
| persian-woocommerce | 10.0.7 | Active; runtime compatibility verified (D19) |
| blocksy-child | 1.1.1 | The module's host theme |

> GPA depends on specific WooCommerce 11.3.1 behaviors. If WooCommerce is upgraded, re-verify
> the Load flow and the frontend rendering (architecture specification §15).

### 3.2 Dependencies

- **No** new plugins, JavaScript frameworks, or page builders are introduced.
- The admin JS declares a single dependency: `jquery` (already present via WooCommerce).
- **No** Blocksy Pro runtime dependency.
- **No** modification of WordPress core, Blocksy parent, Blocksy Companion, or WooCommerce core.
- The module coexists with the 14 existing child-theme modules (no duplicate hooks, no changes
  to them).

---

## 4. Configuration and settings

GPA has a **single** user-facing setting: the frontend **table style**.

| Setting | Values | Default | Storage |
|---------|--------|---------|---------|
| `table_style` | `default` / `minimal` / `boxed` | `default` | Theme Mod `anishop_gpa_settings` → `table_style` |

- **Where it is configured:** the GPA admin page (**Products → گروه ویژگی‌های آنی**) →
  **تنظیمات نمایش** (display settings) section → the "سبک نمایش جدول ویژگی‌ها" select →
  **ذخیره تنظیمات نمایش** (save). (Decision D46.)
- **Behavior:**
  - `default` — the native WooCommerce/Blocksy appearance, **exactly**. No GPA frontend CSS is
    enqueued and no GPA body class is added (the feature-off guarantee).
  - `minimal` — a lightweight, visually simplified presentation (uniform white background, no
    vertical dividers, subtle row separators, semibold labels).
  - `boxed` — each attribute row as an independent bordered box (4px radius, visible spacing).
- The style applies **uniformly to all** product attributes (Global and Custom, GPA-loaded and
  manual) — it never depends on group membership or provenance (D34).
- The setting is stored in the Theme Mod `anishop_gpa_settings` with a single sanitizer
  (`ani_gpa_sanitize_settings()`) and a versioned schema (`version: 1`). An invalid or missing
  value falls back to `default`.
- The Anishop Customizer section (Appearance → Customize → Anishop) is a **navigation guide**
  only — it does not contain the table-style control (D46).

> There is **no** frontend location setting (fixed to the native Additional Information tab) and
> **no** "View Attribute" shop-page button (deferred / out of scope, D36).

---

## 5. Usage

### 5.1 Creating and managing attribute groups

1. Open **Products → گروه ویژگی‌های آنی** (the GPA admin page).
2. In the **گروه‌های ویژگی** (group management) section, click **Add New Group** (opens the
   native CPT editor).
3. In the group editor:
   - Set the group **name** (the post title).
   - Use the **Global Attribute picker** to add existing Global Attribute definitions
     (`pa_{slug}`) to the group. Custom product attributes are **not** listed (groups contain
     Global Attributes only, D28).
   - **Drag to reorder** the group's attributes. The order is the **initial insertion sequence**
     when the group is loaded (D31).
   - Remove attributes with the remove button.
4. **Save** the group. The ordered references are persisted to the group's
   `_ani_gpa_group_attributes` meta.
5. **Publish** the group. **Only published groups are loadable** (D41) — draft groups are
   manageable in the GPA admin but do not appear in the product editor's group selector.

**Group list:** the **گروه‌های ویژگی** section lists all groups (name, attribute count, status,
edit + delete actions) with pagination. Deleting a group moves it to the trash.

**Stale references:** if a Global Attribute in a group is later renamed or deleted in
WooCommerce, the group editor **flags** the stale reference (warning) and the Load operation
**excludes** it (reporting it as stale). A stale reference is preserved on save only if it
exactly matches a reference already stored on that same group (a narrowly scoped, server-side
exception).

### 5.2 Loading groups into WooCommerce products

1. Open a product's edit screen → **Product Data → Attributes**.
2. Check the **"Use an attribute group"** toggle (UI-only; not persisted as product meta, D37).
   This reveals the group selector + Load button.
3. Select a **published** group from the dropdown.
4. Click **Load**. The group's Global Attribute definitions are inserted into the product's
   **native** attribute collection as native attribute rows (via the native
   `woocommerce_add_attribute` flow, D29), in the group's order.
   - **Duplicate handling:** an attribute already present on the product is **skipped** (not
     duplicated).
   - **Multiple groups:** several groups may be loaded into the same product; cross-group
     duplicates are skipped.
5. **Select terms/values** for each loaded attribute using the **native** WooCommerce controls
   (Select2).
6. Use the **native "Save attributes"** button to persist. The native
   `woocommerce_process_product_meta` lifecycle is the sole writer of `_product_attributes`
   (D29).

> **New products:** on the new-product screen (`post-new.php`), the Load button is disabled with
> a "save the product first" message — a new product has no persistent ID yet. Save the product
> first, then load a group.

### 5.3 How native WooCommerce product attributes are used

- The product's **native attribute data (`_product_attributes`) is the single source of truth**
  (D30). GPA writes **no** GPA-specific product metadata (no `_ani_gpa_assigned_groups`, no
  `_ani_gpa_selected_values`).
- After loading, **all** attribute management — selecting terms/values, editing, removing,
  adding (Global or Custom), and reordering — is done through the **native** WooCommerce product
  editor. GPA does not intercept or override any of these.
- **Custom (non-taxonomy) attributes** remain fully native: they are not GPA group members, are
  not loaded through GPA, and have no separate GPA workflow (D32). They receive the **same**
  frontend presentation as Global Attributes.
- **Frontend rendering is native only** (D33): all attributes render through the standard
  WooCommerce/Blocksy **Additional Information** tab. There is no separate GPA table, no group
  heading, no grouping by source group, and no GPA frontend JavaScript. The displayed order is
  the product's **native** attribute order.
- **Variable products:** GPA does not modify native variation semantics (D15).
  Variation-linked attributes behave natively.

### 5.4 End-to-end admin workflow (summary)

1. Create + publish a group (with ordered Global Attributes).
2. Open a product → Product Data → Attributes → toggle → select group → Load.
3. Select terms/values natively → native Save attributes.
4. (Optional) Set the frontend `table_style` on the GPA admin page.
5. The product's Additional Information tab shows all attributes (GPA-loaded + manual)
   uniformly.

---

## 6. Operational constraints and known limitations

> The following are **accepted, documented limitations** of the current implementation. They are
> **not** defects to be silently fixed and are **not** presented as resolved. Each is tracked in
> the implementation roadmap (§9.2) and/or the Phase 4 report
> (`reports/phase-4-execution-report.md`).

### 6.1 Accepted limitations

| # | Limitation | Status | Detail |
|---|-----------|--------|--------|
| **OI-7** | Group editor 14px horizontal overflow at 375×812 (admin-only) | **OPEN — accepted as-is** (2026-12-03) | A 14px horizontal overflow on the GPA group editor at the 375×812 viewport (no overflow at 390×844). It is a WordPress admin `#wpwrap` layout shift triggered by the GPA meta box; GPA content itself is within bounds and no control is clipped. Root cause not conclusively identified; no safe narrowly-scoped fix identified. Low severity (admin screen, desktop-first). Tracked as OI-7 for possible future investigation; **not fixed, not resolved**. |
| **T1** | Admin group CRUD / ordering — PARTIAL | **PARTIAL** (Phase 4) | Group CRUD, Global Attribute selection, save, persistence, and deletion all PASS. Drag-and-drop reordering works (the D-4.1 defect for server-rendered items was **resolved**, commit `39a2e92`, owner-verified). The **remaining T1 scenarios were not separately re-verified** after the D-4.1 fix. |
| **T7** | Empty states — PARTIAL | **PARTIAL** (Phase 4) | The empty-group (no attributes) load correctly inserts no rows (PASS). The **no-groups** empty state (group list with zero groups) and a **zero-attribute product** on the frontend were **not tested**. |
| **T8** | Error states — PARTIAL | **PARTIAL** (Phase 4) | REST API error states PASS (invalid / missing / nonexistent `product_id`, non-product). Network-failure was reproduced (loading terminates, retry works) but the error text shows a **raw status `0`** (a minor UX issue, not a functional defect). The **permission-denied** scenario (a user without `edit_product`) was **not tested** (requires a limited-capability user, which was not created per scope). |
| **O-1** | `isNew` localized key unused | **Accepted observation** | `isNew` is localized in the `aniGpa` object but never read by the JS (the "save first" guard uses `parseInt(gpa.productId, 10)`). No functional impact; not removed (minimal-change rule). |

### 6.2 Operational requirements and constraints

- **Only published groups are loadable** (D41). Draft / pending / private groups are manageable
  but not loadable.
- **Groups contain Global Attribute definitions only** (D28). Custom product attributes cannot be
  added to a group.
- **Global Attributes must exist** in WooCommerce (Products → Attributes) before they can be
  added to a group. If a Global Attribute is renamed or deleted, references to it become stale
  (flagged in the editor, excluded on Load).
- **No catalog cleanup or delimiter normalization** (D20 / D21). GPA respects actual stored
  values and tolerates existing catalog anomalies; it does not repair the catalog.
- **The `table_style` setting is global** (one value for the whole store), applied uniformly to
  all product attributes.
- **WooCommerce version sensitivity:** GPA depends on verified WooCommerce 11.3.1 behavior.
  Re-verify after a WooCommerce upgrade.
- **Test fixtures:** development / testing uses the permanent fixtures (13143 simple, 17028
  variable) and their copies (17601, 17602) — see `docs/testing/test-fixtures.md`. Never modify
  unrelated live products.

---

## 7. Rollback

> **Scope:** This section documents how to roll back the **GPA application code** (the theme
> files) and how to separately restore **database state**. **A Git rollback of the code does NOT
> reverse any database changes** (groups, product attributes, settings). Read §7.0 and §7.6
> before performing any rollback.
>
> **This document does not perform a rollback.** It is a reference. Perform a rollback only with
> explicit owner authorization.

### 7.0 Code rollback vs. database restoration (read first)

| Action | What it changes | What it does NOT change |
|--------|-----------------|--------------------------|
| **Code rollback** (Git → theme files) | The module's PHP / JS / CSS files + the `functions.php` line | GPA groups, product attributes, the `anishop_gpa_settings` Theme Mod, Global Attribute definitions / terms, any other data |
| **Database restoration** (separate) | GPA groups, product attributes, Theme Mod, etc. | The theme files |

These are **independent**. Rolling back the code leaves all GPA data in the database intact.
Restoring the database does not change the code. Decide which (or both) you need.

> **Data compatibility note:** the GPA data model (CPT `ani_gpa_group`, meta
> `_ani_gpa_group_attributes`, Theme Mod `anishop_gpa_settings`) has been **stable since
> Phase 3.1**. Rolling back the code between any Phase 3+ commits is **data-compatible** — the
> older code understands the existing data. Rolling back to a commit **before** the module
> existed (pre-Phase 3.1) leaves the GPA posts / meta / Theme Mod as **orphaned but harmless**
> data (unused; the CPT is no longer registered).

### 7.1 Identifying the deployed GPA version and Git commit

The module has **no version constant**; its version is identified by the **Git commit** whose
`snapshots/blocksy-child/` matches the live theme.

1. List the module's change history (newest first):
   ```bash
   git log --oneline -- \
     snapshots/blocksy-child/inc/ani-group-product-attributes \
     snapshots/blocksy-child/assets/js/ani-group-product-attributes-admin.js \
     snapshots/blocksy-child/assets/css/ani-group-product-attributes-admin.css \
     snapshots/blocksy-child/assets/css/ani-group-product-attributes-styles.css
   ```
2. The **most recent** commit in that list that was deployed is the current version. (As of this
   document, the most recent commit that modified the module is `1e81bd7` — the Phase 5 Task 1
   F-1 / F-2 fix — and the deployed module's file content matches it.)
3. **Verify** the live theme matches a specific commit's snapshot:
   ```bash
   mkdir -p /tmp/gpa-check-<sha>
   git archive <sha> snapshots/blocksy-child | tar -x -C /tmp/gpa-check-<sha>
   diff -rq /tmp/gpa-check-<sha>/snapshots/blocksy-child '<live-theme>'
   ```
   No output = the live theme matches that commit.
4. The **last owner-approved state** is `main` (currently `451dd33`). This is the natural
   "known-good" rollback target.

### 7.2 Restoring the previous known-good version (code)

> **`<live-theme>`** = `/home/ramin/Local Sites/anishop/app/public/wp-content/themes/blocksy-child`

**Recommended: full-theme restore from the snapshot** (simplest, guarantees consistency):

1. **Back up** the current live theme (safety — required before overwriting):
   ```bash
   cp -a '<live-theme>' "/tmp/gpa-backup-$(date +%Y%m%d-%H%M%S)"
   ```
2. **Extract** the target commit's snapshot:
   ```bash
   mkdir -p /tmp/gpa-restore-<target-sha>
   git archive <target-sha> snapshots/blocksy-child | tar -x -C /tmp/gpa-restore-<target-sha>
   ```
3. **Preview** what will change (compare the target snapshot to the live theme):
   ```bash
   diff -rq /tmp/gpa-restore-<target-sha>/snapshots/blocksy-child '<live-theme>'
   ```
4. **Restore** the snapshot to the live theme:
   ```bash
   rsync -a --delete /tmp/gpa-restore-<target-sha>/snapshots/blocksy-child/ '<live-theme>/'
   ```
5. **Verify** (see §7.4).

**Alternative: module-scoped restore** (surgical — only the GPA files):

1. Back up (as above).
2. Extract only the module files:
   ```bash
   mkdir -p /tmp/gpa-restore-<target-sha>
   git archive <target-sha> \
     snapshots/blocksy-child/inc/ani-group-product-attributes \
     snapshots/blocksy-child/assets/js/ani-group-product-attributes-admin.js \
     snapshots/blocksy-child/assets/css/ani-group-product-attributes-admin.css \
     snapshots/blocksy-child/assets/css/ani-group-product-attributes-styles.css \
     | tar -x -C /tmp/gpa-restore-<target-sha>
   ```
3. Copy them to the live theme:
   ```bash
   cp -a /tmp/gpa-restore-<target-sha>/snapshots/blocksy-child/inc/ani-group-product-attributes '<live-theme>/inc/'
   cp -a /tmp/gpa-restore-<target-sha>/snapshots/blocksy-child/assets/js/ani-group-product-attributes-admin.js '<live-theme>/assets/js/'
   cp -a /tmp/gpa-restore-<target-sha>/snapshots/blocksy-child/assets/css/ani-group-product-attributes-admin.css '<live-theme>/assets/css/'
   cp -a /tmp/gpa-restore-<target-sha>/snapshots/blocksy-child/assets/css/ani-group-product-attributes-styles.css '<live-theme>/assets/css/'
   ```
4. If rolling back to a commit **before** the module existed, also **remove** the
   `functions.php` line:
   ```
   require_once __DIR__ . '/inc/ani-group-product-attributes/bootstrap.php';
   ```
   and delete the module files. (This is a module **removal**, not a version rollback.)
5. Verify (see §7.4).

### 7.3 Handling uncommitted changes safely before restoration

There are two places "uncommitted changes" can exist:

**A. The workspace (repository):**
```bash
git status
```
- If clean: proceed.
- If there are uncommitted changes: **preserve** them before switching / restoring:
  ```bash
  git stash push -m "pre-rollback-<date>"     # shelve them
  # ... perform the rollback ...
  git stash pop                                # restore them afterwards (if still wanted)
  ```
  Or commit them to a branch first if they represent work to keep.

**B. The live theme (not a Git repository):**
- Any uncommitted changes in the live theme are just file modifications. The **backup in §7.2
  step 1** is what preserves them. Do **not** skip the backup. If you need to inspect the live
  theme's current (uncommitted) state before overwriting, the backup is your record of it.

### 7.4 Verifying the restored theme / module state

1. **File-level:** the live theme matches the target snapshot:
   ```bash
   diff -rq /tmp/gpa-restore-<target-sha>/snapshots/blocksy-child '<live-theme>'
   ```
   (No output = identical.)
2. **PHP syntax:** `php -l` on all 5 module PHP files (no syntax errors).
3. **Runtime:** the site loads without a white screen / fatal error; the GPA admin page, a
   product edit screen, and a frontend product page all render; no new console errors.
4. **Theme active:** confirm `blocksy-child` is still the active theme and the 14 existing
   modules still load (no regression).
5. **Caches:** clear Blocksy dynamic CSS
   (`do_action('blocksy:dynamic-css:refresh-caches')` — a second refresh may be needed) and any
   object / page cache so the restored files take effect.

### 7.5 Safe recovery if deployment or restoration fails

- **The backup is the recovery point.** If the restore breaks the site (white screen, fatal
  error, broken admin), immediately restore the backup:
  ```bash
  rsync -a --delete '<backup-path>/' '<live-theme>/'
  ```
  then re-verify (§7.4) and clear caches.
- **Secondary recovery:** if the backup is unavailable or corrupt, the repository snapshot at the
  previous commit is the fallback (re-run §7.2 with the earlier `<target-sha>`).
- **Local site-level backup:** Local by Flywheel maintains site-level backups (including the
  database) as a complementary safety net. A theme-file restore does not affect the database; a
  Local site restore would affect both.
- **Never** leave the live theme in a half-restored state. If a restore is interrupted, restore
  the backup in full before doing anything else.
- **Roll back the rollback:** if you rolled back and then need to go forward again, re-run §7.2
  with the newer `<target-sha>` (the backup of the rolled-back state is also a valid recovery
  point).

### 7.6 Restoring database state (separate from code rollback)

A code rollback does **not** touch the database. If you also need to restore GPA **data**, do it
separately:

| Data | How to restore |
|------|----------------|
| **GPA groups** (CPT `ani_gpa_group` posts + `_ani_gpa_group_attributes` meta) | Delete / trash the groups via the GPA admin (or WP-CLI `wp post trash <id>`). To restore specific groups, recreate them or restore from a database backup. |
| **Product attributes** (`_product_attributes`) | Restore from a product backup (see `docs/testing/test-fixtures.md` §7 restoration instructions — raw DB writes to avoid double-serialization). Attributes loaded via GPA are ordinary native attributes; removing them is a native WooCommerce operation. |
| **`anishop_gpa_settings` Theme Mod** (`table_style`) | Reset via the GPA admin page (set the desired style + save) or via a theme-mod update. |
| **Global Attribute definitions / terms** | These are shared WooCommerce data. **Do not** delete or rename shared production attributes / terms. Restoring them requires a database backup. |

> **Important:** attributes that were **loaded** into products via GPA are **native** product
> attributes. A code rollback does not remove them from products. If you need products to no
> longer have those attributes, remove them through the native WooCommerce product editor (or
> restore the product from backup). The groups themselves remain in the database after a code
> rollback (orphaned if the code is rolled back pre-Phase 3.1).

### 7.7 Rollback safety boundaries

- **Do not** perform a rollback without explicit owner authorization.
- **Always** back up the live theme before overwriting (§7.2 step 1).
- **Do not** use `rsync --delete` on a path you have not backed up.
- **Do not** mix a code rollback with database changes in a single unverified step — do the code
  rollback, verify, then handle the database separately if needed.
- **Do not** modify unrelated theme modules, WordPress core, Blocksy parent, or WooCommerce core
  during a rollback.
- **Verify** after every step (§7.4). If verification fails, recover from the backup (§7.5)
  before continuing.

---

*End of GPA Operations, Configuration, and Rollback reference.*
