# Persian Admin UI Translations — GPA Module

**Date:** 2026-12-01
**Branch:** `fix/persian-admin-translations`
**Status:** **COMPLETE** — committed and pushed to `origin/fix/persian-admin-translations` (NOT merged into `main`).
**Scope:** Localization only. No application behavior, HTML, CSS, JS, REST, or data changes.

## Summary

This task completes the Persian (`fa_IR`) translations for the WooCommerce Group
Product Attributes (GPA) module. A full audit of the GPA sources found **87 unique
translatable msgids** (text domain `anishop`). Of these, **3** were already present in
the catalog (preserved unchanged), **63** were English source strings, and **21** were
already-Persian source strings. **84 new entries** were added to `fa_IR.po` and the
`fa_IR.mo` was regenerated: **62** English→Persian translations, **1** English brand
name kept as identity (`Anishop`), and **21** already-Persian identity entries. No
existing translation was altered or removed.

All static and runtime (WordPress loader) validation checks passed. Browser-based
verification was **not** performed (admin-session auth blocker — see §6).

---

## 1. Git Preparation

| Item | Value |
|------|-------|
| Starting `main` SHA (local = `origin/main`) | `7152ff9bfa432ca572008d686e1381f0aa9e3da3` |
| Working branch | `fix/persian-admin-translations` (created from `main`) |
| Branch pre-existing? | No (verified absent locally and on `origin` before creation) |
| Working tree at start | clean (only untracked, gitignored `backups/`) |
| `main` modified directly? | No |

---

## 2. Localization Audit

A read-only extraction script scanned every GPA PHP source for gettext calls
(`__`, `_e`, `esc_html_e`, `esc_html__`, `esc_attr_e`, `esc_attr__`, `_n`, `_nx`, `_x`,
and the `x` variants) and produced the actual inventory.

**Source files inspected:**

| File | Translatable strings |
|------|----------------------|
| `inc/ani-group-product-attributes/admin.php` | 22 (group list + editor) |
| `inc/ani-group-product-attributes/bootstrap.php` | 43 (CPT labels, admin page, Customizer nav guide) |
| `inc/ani-group-product-attributes/product.php` | 22 (product section, JS i18n array, REST errors) |
| `inc/ani-group-product-attributes/config.php` | 0 |
| `inc/ani-group-product-attributes/styles.php` | 0 |
| `assets/js/ani-group-product-attributes-admin.js` | 0 hardcoded (all UI strings come from the PHP `wp_localize_script` i18n array; see §6 for one exception) |

**Inventory (87 unique msgids):**

| Category | Count | Action |
|----------|-------|--------|
| Already in catalog (GPA) | 3 | Preserved, no action |
| English source → Persian translation | 62 | **Translated** |
| English brand name → identity | 1 | Identity (`Anishop`) |
| Already-Persian source → identity | 21 | Identity entries added |
| **Total unique msgids** | **87** | **84 new entries added** |

The 3 already-in-catalog msgids (preserved verbatim): `Remove`,
`The link you followed has expired.`, `Use an attribute group`.

The 21 already-Persian source strings (hardcoded Persian in `bootstrap.php` — the
display-settings section labels and the Customizer navigation guide) were added as
identity entries (`msgid` = `msgstr`) so the catalog is complete and no GPA string is
flagged untranslated. Their ZWNJ characters were extracted byte-for-byte from the
source (not retyped) to guarantee exact matching.

---

## 3. Translation Details

**Consistent WooCommerce terminology** (aligned with the existing catalog):
`Attribute`→`ویژگی` · `Global Attribute`→`ویژگی سراسری` · `Attribute Group`→`گروه ویژگی`
· `Attribute Groups`→`گروه‌های ویژگی` · `Load`→`بارگذاری` · `Add`→`افزودن` ·
`Remove`/`Delete`→`حذف` · `Edit`→`ویرایش` · `Name`→`نام` · `Status`→`وضعیت` ·
`Actions`→`عملیات` · `Previous`→`قبلی` · `Next`→`بعدی` · `Default`→`پیش‌فرض` ·
`Minimal`→`حداقلی` · `Boxed`→`جعبه‌ای`.

**Preservation guarantees (all verified):**
- Placeholders preserved exactly: `%s`, `%1$d`, `%2$d` (e.g. `Page %1$d of %2$d` →
  `صفحه %1$d از %2$d`; `Added: %s` → `افزوده شد: %s`).
- Special characters preserved: `…` (ellipsis), `—` (em dash), `→`/`←` (arrows).
- Quoted terms use the project's existing Persian guillemet convention `«…»`
  (matching the existing catalog, e.g. `«ذخیره ویژگی‌ها` for “Save attributes”).
- RTL breadcrumb arrow `←` used for navigation paths (matching the existing
  Customizer-nav strings, e.g. `محصولات ← ویژگی‌ها`).
- No HTML tags are present in any GPA string (nothing to preserve structurally).
- Identifiers / technical values left unchanged: `product_id`, `Anishop`, `WooCommerce`,
  `Buy Box`, `SVG`, `URL`.
- No English source string was modified.

**Existing translations corrected: 0.** No existing catalog entry was incorrect,
inconsistent, or required correction.

---

## 4. Files Changed

| File | Action |
|------|--------|
| `snapshots/blocksy-child/languages/fa_IR.po` | **Modified** — 84 entries added (174 → 258 msgid lines incl. header); purely additive (252 lines added, 0 removed) |
| `snapshots/blocksy-child/languages/fa_IR.mo` | **Regenerated** — from the updated PO (258 entries incl. header) |
| `…/wp-content/themes/blocksy-child/languages/fa_IR.po` (live) | **Synced** — byte-identical to the snapshot |
| `…/wp-content/themes/blocksy-child/languages/fa_IR.mo` (live) | **Synced** — byte-identical to the snapshot |
| `reports/2026-12-01-persian-admin-translations.md` | **Created** — this report |

No PHP, JS, CSS, REST, or data files were modified. The live child theme and the repo
snapshot are byte-identical for both `fa_IR.po` and `fa_IR.mo` (verified with `cmp`).

---

## 5. Validation

No gettext tools (`msgfmt`/`xgettext`) are installed in this environment and no
committed `.mo` generator exists in the repo, so a one-off Python build helper
(`temp/gpa-i18n-build.py`, gitignored) was used to (a) merge the new entries while
preserving the original entry order and (b) emit the `.mo` using the standard gettext
binary layout. A separate validator (`temp/gpa-i18n-validate.py`) and a WordPress
runtime check (`temp/gpa-i18n-runtime-check.php`) were used to verify the result.

### 5.1 Static validation (`temp/gpa-i18n-validate.py`)

| Check | Result |
|-------|--------|
| PO parses (valid syntax, no malformed entries) | **PASS** |
| All 174 original entries present | **PASS** |
| No original translation altered | **PASS** (0 changed, 0 removed) |
| New entries added == 84 | **PASS** |
| Total entries incl. header == 258 | **PASS** |
| All 87 GPA msgids have non-empty msgstr | **PASS** |
| Placeholders match in all entries | **PASS** |
| No fuzzy markers | **PASS** |
| No obsolete (`#~`) entries | **PASS** |
| MO magic `0x950412de` + version 0 | **PASS** |
| MO entry count == 258 | **PASS** |
| MO key set == PO key set (+header) | **PASS** |
| MO values == PO values | **PASS** |

### 5.2 Runtime validation (`wp eval-file`, WordPress's actual loader)

| Check | Result |
|-------|--------|
| Locale | `fa_IR` |
| Textdomain `anishop` loaded | **yes** |
| All 87 GPA msgids resolve correctly (62 Persian, 22 identity, 3 preserved) | **PASS** (0 failures) |
| `sprintf( 'Page %1$d of %2$d', 2, 5 )` → `صفحه 2 از 5` | **PASS** |
| `sprintf( 'Added: %s', 'X' )` → `افزوده شد: X` | **PASS** |

This uses `load_theme_textdomain( 'anishop', … )` + `__( …, 'anishop' )` in the live
site context — the same infrastructure the browser uses to render the strings.

### 5.3 Browser / CDP verification

**NOT performed.** The previously captured admin session cookie is invalidated (the GPA
admin page redirects to `wp-login.php?reauth=1`), the admin user has no reusable
session token, and obtaining a fresh session requires either the admin password
(outside the two-path filesystem boundary) or an unauthorized database write (new
session token). This matches the Phase 3.3 finding
(`reports/2026-11-30-phase-3-3-owner-acceptance-and-translation.md`). The visual
rendering is unchanged by construction (no HTML/CSS/JS modifications), and the strings
are verified via the runtime loader above.

---

## 6. Remaining Untranslated Strings & Limitations

**Remaining untranslated strings: none.** All 87 GPA msgids have a non-empty Persian
(or identity) translation in the final catalog.

**Localization limitations:**
- **JS `aria-label` not routed through i18n (pre-existing source limitation).** In
  `assets/js/ani-group-product-attributes-admin.js` (line 85), the remove button created
  by the picker uses a hardcoded `aria-label="Remove"` that is **not** part of the
  `wp_localize_script` i18n array. It is a screen-reader-only label (not visible text),
  and fixing it would require a JavaScript change (out of scope for this localization
  task). The server-rendered remove buttons (in `admin.php`) correctly use
  `__( 'Remove', 'anishop' )` → `حذف`. Documented here per the task's
  "source-code defect → document and stop" rule; no silent scope expansion was made.
- **Browser verification not performed** (see §5.3) — admin-session auth blocker.

---

## 7. Commits

- `ca935f3e20f7cdefd857851a965b3242037677ac` — `fix: complete Persian admin UI translations for the GPA module`
  (changes: `fa_IR.po`, `fa_IR.mo`, this report).
- Follow-up `docs:` commit adds this commit's SHA to the report (project convention).

---

## 8. Final Status

- **Phase 3.5 has NOT been started.** This task is strictly localization.
- The branch `fix/persian-admin-translations` is committed and pushed to `origin`; it is
  **not** merged into `main` (no merge without separate owner authorization).
- The implementation branches and `main` are unchanged.
