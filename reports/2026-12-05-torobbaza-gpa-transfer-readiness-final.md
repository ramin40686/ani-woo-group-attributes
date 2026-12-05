# Torobbaza GPA Transfer — Final Readiness Report

> **Task:** Complete the read-only readiness assessment for transferring **only** the
> GPA-related changes from the Anishop `blocksy-child` theme to the Torobbaza site,
> without damaging Torobbaza customizations. This is the **final** report of the
> Torobbaza readiness work; it supersedes the preliminary findings in
> `docs/implementation/torobbaza-readiness-audit.md` (commit `c9049b2`) where the
> supplied ZIP archive made byte-level verification possible.
>
> **Date:** 2026-12-05
> **Branch:** `audit/torobbaza-readiness` (HEAD `c9049b2` at task start)
> **Type:** Read-only audit — no theme code, live site, database, or Git history was
> modified. The only repository change produced by this task is this report file.
> **Provenance:** all file-level findings are `[STATIC CODE EVIDENCE]` (byte-level
> comparison of materialized sources). Environment facts carried over from the
> preliminary audit are marked `[HTTP-VERIFIED 2026-12-05]`.

---

## 1. Purpose and Scope

Determine, with byte-level evidence, whether the documented GPA change set can be
transferred to Torobbaza safely, and produce:

1. A verified inventory of the Torobbaza child-theme archive (integrity, structure,
   unexpected files).
2. A three-way file comparison: pre-GPA baseline (A) vs current Anishop (B) vs
   Torobbaza archive (C).
3. A definitive `functions.php` analysis (the one file that differs between baseline
   and Torobbaza).
4. A definitive translation comparison (`fa_IR.po` / `fa_IR.mo`).
5. The exact, minimal GPA deployment file list with per-file actions.
6. A final verdict: **READY** / **READY WITH CONDITIONS** / **NOT READY**.

**Out of scope:** performing the transfer, modifying Torobbaza or Anishop, merging
branches, or any runtime testing on Torobbaza (no server access was provided).

---

## 2. Inputs and Their Verification

### 2.1 Supplied ZIP archive

| Property | Value |
|----------|-------|
| Path | `/home/ramin/Downloads/woo-group-attributes/temp/torobbaza/blocksy-child.zip` (gitignored, untracked) |
| Size | 540,350 bytes |
| MD5 | `22dec547a9baf18daac8d30a5d1ae59f` |
| File mtime | 2026-12-05 18:38:18 +0330 (download time; archive untouched — read-only access only) |
| Integrity | `unzip -t`: **No errors detected in compressed data** |
| Top-level entry | `blocksy-child/` (single root, as expected) |
| Entries | **70 files**, 17 directories |
| Symlinks | **0** |
| Dotfiles | **0** |
| Duplicate paths | **0** |
| Suspicious paths (`..`, absolute) | **0** |
| Extracted to | `/tmp/torobbaza-child-extract/blocksy-child` (outside the repository) |

### 2.2 Git references (all verified to exist; none assumed)

| Ref | Full SHA | Role | State |
|-----|----------|------|-------|
| `3abd4db` | `3abd4dbe568c2acc49b0b3fcd447952ba9860f1e` | **A** — pre-GPA baseline (2026-11-23, the commit that introduced `snapshots/blocksy-child/`) | 59 files |
| `64d8004` | `64d8004e4e84ced2a3c10af585060af5ed06416d` | **B** — current `main` HEAD (Phase 5 accepted) | 68 files; snapshot **byte-identical** to the live Anishop theme (`diff -rq` exit 0) |
| `c9049b2` | `c9049b2e9aa12482e07e5ee33615f50f01c144a1` | Current HEAD on `audit/torobbaza-readiness` (preliminary audit report) | — |

Note: the working-tree HEAD is `c9049b2` (the audit branch), **not** `64d8004`;
`main` itself is still at `64d8004`, so the documented "current main commit" remains
accurate.

### 2.3 Materialized comparison sources

| Source | Materialized from | Location | Files |
|--------|-------------------|----------|-------|
| **A** (baseline) | `git archive 3abd4db snapshots/blocksy-child` | `/tmp/gpa-baseline-extract/snapshots/blocksy-child` | 59 |
| **B** (current Anishop) | live theme (== snapshot at `64d8004`) | `/home/ramin/Local Sites/anishop/app/public/wp-content/themes/blocksy-child` | 68 |
| **C** (Torobbaza) | the supplied ZIP | `/tmp/torobbaza-child-extract/blocksy-child` | 70 |

### 2.4 Referenced audit documents (recovered from Git history)

The two input documents referenced by the preliminary audit were **not present in the
working tree or on `main`**; they exist only on unmerged audit branches and were read
from Git objects for this task:

| Document | Branch | Commit |
|----------|--------|--------|
| `docs/implementation/blocksy-child-changes-after-gpa.md` (636 lines) | `audit/blocksy-child-changes-after-gpa` | `6b404a0` |
| `docs/implementation/blocksy-child-portability-audit.md` (613 lines) | `audit/blocksy-child-portability` | `987b7fc` |

> **Documentation gap (for the record):** these two reports are not on `main`. If they
> are to remain part of the project record, the owner should decide whether to merge
> the two audit branches (or cherry-pick the documents) into `main`. No merge was
> performed by this task.

---

## 3. Methodology

1. Verified the ZIP (integrity test, entry listing, symlink/dotfile/duplicate/suspicious-path
   scans) and extracted it to a temporary directory outside the repository.
2. Materialized A from Git (`git archive`) and used the live theme as B after confirming
   B == snapshot at `64d8004` byte-for-byte.
3. Ran recursive three-way comparisons (`diff -rq` A↔B, A↔C, B↔C) and, for every
   differing file, a line-level `diff` plus MD5/line-count/byte-size evidence.
4. Read Torobbaza's `functions.php` in full and diffed it against both A and B.
5. Compared the translation files (line counts, MD5, exact diff of the `.po`).
6. Scanned the entire Torobbaza extract for any reference to the extra backup files
   (PHP, CSS, JS) to establish whether they are loaded or inert.
7. Cross-checked every finding against the two recovered audit documents and the
   preliminary Torobbaza audit, classifying each prior finding as **confirmed**,
   **corrected**, or **unresolved**.

---

## 4. Findings

### 4.1 Three-way file comparison (A = baseline 59 · B = Anishop 68 · C = Torobbaza 70)

**A → B (baseline → current Anishop) — the documented GPA change set, re-verified:**

| Change type | Count | Files |
|-------------|-------|-------|
| Added | 9 | `inc/ani-group-product-attributes/{bootstrap,config,admin,product,styles}.php` · `assets/js/ani-group-product-attributes-admin.js` · `assets/css/ani-group-product-attributes-admin.css` · `assets/css/ani-group-product-attributes-styles.css` · `languages/anishop.pot` |
| Modified | 3 | `functions.php` (+1 line) · `languages/fa_IR.po` (+255 lines / 85 entries) · `languages/fa_IR.mo` (recompiled, 20,255 → 29,689 B) |
| Deleted | **0** | — |

This matches the documented GPA diff in
`docs/implementation/blocksy-child-changes-after-gpa.md` exactly. **No non-GPA file was
added, modified, or deleted** between the baseline and current Anishop.

**A → C (baseline → Torobbaza):**

| Change type | Count | Files |
|-------------|-------|-------|
| Added | 11 | Torobbaza backup-like files (Section 4.5) |
| Modified | 1 | `functions.php` (Section 4.3) |
| Deleted | **0** | — |
| Byte-identical | **58** | every other common file, including all 14 modules' PHP/JS/CSS, `style.css`, `screenshot.jpg`, and both translation files |

**B → C (current Anishop → Torobbaza):** the only differences are (a) the 9 GPA files +
`anishop.pot` present only in B, (b) the 11 backup files present only in C, and
(c) `functions.php`, `fa_IR.po`, `fa_IR.mo` differing as documented above. There is no
other divergence.

### 4.2 Theme identity

`style.css` in the Torobbaza archive is **byte-identical** to the baseline
(156 B, MD5 `3e6521c30caaa09b53969ebae862daa7`):

```
Theme Name: Anishop Blocksy Child
Template: blocksy
Text Domain: anishop
Version: 1.1.1
```

Torobbaza runs the same `blocksy-child` 1.1.1 theme. All theme-relative paths, asset
handles, and the `anishop` text-domain loader are therefore valid on the target.

### 4.3 `functions.php` — the critical file (definitive)

| Property | Baseline (A) | Torobbaza (C) | Anishop (B) |
|----------|--------------|---------------|-------------|
| Lines | 46 | **51** (no trailing newline) | 47 |
| Bytes | 1,488 | 1,921 | 1,541 |

**Torobbaza's `functions.php` differs from the baseline in exactly two ways:**

1. **A Torobbaza-specific block at lines 10–15** (immediately after the ABSPATH guard):

   ```php
   // Re-register the legacy 'blog-size' (460x460, crop) image size.
   // This size was defined by a previous theme/plugin and is present in the migrated
   // attachment metadata (and therefore in product-image srcset), but it is NOT defined
   // by the active Blocksy theme. It must be registered before its 39 missing variants
   // can be regenerated. See VARIANT-REGENERATION-PLAN.md (Phase 2).
   add_image_size( 'blog-size', 460, 460, true );
   ```

   This is a **Torobbaza customization** supporting a server-side image-variant
   regeneration task. It does not exist in Anishop. GPA does not call `add_image_size()`
   or register any image size, so there is **no functional conflict** with the GPA
   module.

2. **No trailing newline** at end of file (cosmetic; relevant only when appending).

Everything else is identical: the text-domain loader, the parent-style enqueue, and the
**14-module `require_once` block (lines 39–52) are byte-identical to the baseline** —
same modules, same order, ending with `anishop-search-box/bootstrap.php` at line 52.

**Anishop's `functions.php`** differs from the baseline by exactly one line (line 46):

```php
require_once __DIR__ . '/inc/ani-group-product-attributes/bootstrap.php';
```

**Conclusion:** the GPA bootstrap line can be **safely appended after line 52** of
Torobbaza's `functions.php`. The edit must be **append-only** — the file must **not** be
replaced with the Anishop version, or the `blog-size` block would be destroyed.

### 4.4 Translation files (definitive)

| File | Baseline (A) | Torobbaza (C) | Anishop (B) |
|------|--------------|---------------|-------------|
| `fa_IR.po` | 527 lines · 20,616 B · MD5 `7f773acb…` | **byte-identical to A** (same MD5) | 782 lines · 30,220 B |
| `fa_IR.mo` | 20,255 B · MD5 `3fa00728…` | **byte-identical to A** (same MD5) | 29,689 B |

The A → B `.po` diff is **purely additive**: **0** pre-existing lines removed or
modified, **255** lines added (85 new GPA entries × `msgid` + `msgstr` + blank
separator), inserted at their alphabetically-sorted positions. The `.mo` is the
deterministic compilation of the `.po`.

**Consequences for the transfer:**

- Torobbaza has **no** Torobbaza-specific translation entries — its catalog is exactly
  the pre-GPA baseline. Nothing can be lost by updating it.
- The "copy the current file" shortcut from the changes-after-GPA audit (§9.2) is
  **valid**: replacing Torobbaza's `fa_IR.po` / `fa_IR.mo` with the current Anishop
  versions is byte-equivalent to applying the 85-entry diff. No merge of translation
  catalogs is needed.
- Without the updated `.mo`, the 85 new GPA admin strings would render as untranslated
  English in the Persian admin UI.

### 4.5 Torobbaza-specific files (11) — all inert, all must be preserved

The archive contains 11 files that do not exist in the baseline. All are
cPanel-File-Manager-style backup copies (`0` / `1` / `old` suffixes) of
**search-box** files, created between 2026-11-20 and 2026-11-22 (after the 2026-11-09
Duplicator export that produced the baseline file dates):

| # | File | Size | Archive date |
|---|------|------|--------------|
| 1 | `inc/anishop-search-box/admin0.php` | 15,064 B | 2026-11-20 17:40 |
| 2 | `inc/anishop-search-box/config0.php` | 11,786 B | 2026-11-20 17:40 |
| 3 | `inc/panel-builder/header/anishop-header-search/view0.php` | 4,795 B | 2026-11-20 17:40 |
| 4 | `assets/css/anishop-search-box0.css` | 10,023 B | 2026-11-21 07:25 |
| 5 | `assets/css/anishop-search-box1.css` | 11,953 B | 2026-11-22 01:40 |
| 6 | `assets/css/anishop-search-box.min0.css` | 3,412 B | 2026-11-21 07:21 |
| 7 | `assets/css/anishop-search-box.min1.css` | 4,285 B | 2026-11-22 01:40 |
| 8 | `assets/css/anishop-search-box.min-old.css` | 3,032 B | 2026-11-20 21:12 |
| 9 | `assets/css/anishop-search-box-old.css` | 9,063 B | 2026-11-20 21:13 |
| 10 | `assets/js/anishop-search-box0.js` | 19,131 B | 2026-11-20 21:13 |
| 11 | `assets/js/anishop-search-box.min0.js` | 5,813 B | 2026-11-20 21:13 |

**Inertness verified:** a full-tree scan of the extract (all PHP, CSS, and JS) found
**zero references** to any of these filenames — they are not `require`d, not enqueued,
not `@import`ed, and not fetched. They cannot affect runtime behavior.

**Handling rule for the transfer:** these files are the owner's server-side backups.
The GPA transfer must **not** delete, overwrite, or "clean up" them. The deployment
list in Section 7 touches none of them.

### 4.6 GPA absence in the Torobbaza archive (confirmed)

- No `inc/ani-group-product-attributes/` directory.
- No `ani-group-product-attributes-*` JS/CSS assets.
- No `languages/anishop.pot`.
- No GPA strings in any file.

GPA has **never** been applied to Torobbaza. All 8 required GPA files are clean
additions with no overwrite risk.

---

## 5. Reconciliation with the Preliminary Audit

The preliminary audit (`docs/implementation/torobbaza-readiness-audit.md`, `c9049b2`)
was performed over HTTP (fingerprint-level evidence) before the archive was supplied.
Each of its findings, re-checked against the byte-level evidence:

| # | Preliminary finding | Status after archive verification |
|---|---------------------|-----------------------------------|
| 1 | GPA completely absent (no PHP/JS/CSS/POT) | **CONFIRMED** — upgraded from HTTP fingerprint to full-archive byte comparison (§4.6) |
| 2 | `fa_IR.po` / `fa_IR.mo` at pre-GPA baseline values (527 lines / 20,255 B) | **CONFIRMED** — upgraded to **byte-identical** (MD5 match with baseline) (§4.4) |
| 3 | Theme identity: same `blocksy-child` 1.1.1 | **CONFIRMED** — `style.css` byte-identical (§4.2) |
| 4 | Standard 14-module `require_once` block present | **CONFIRMED** — block byte-identical to baseline (§4.3) |
| 5 | File count "exactly 59" | **CORRECTED** — the archive holds **70** files: the 59 baseline files **plus 11 inert backup files** (§4.5). The 59 canonical files are all present and byte-identical; the count difference is entirely the backups |
| 6 | `functions.php` "must be confirmed" (could not be read over HTTP) | **CONFIRMED WITH NEW DETAIL** — it is **not** byte-identical to the baseline: it carries a Torobbaza-specific `add_image_size( 'blog-size', 460, 460, true )` block (lines 10–15) and lacks a trailing newline. The 14-module block itself is intact. The GPA line can be appended safely, but the file must be edited **append-only**, never replaced (§4.3) |
| 7 | Blocksy 2.1.62, WooCommerce 11.3.0, WP 7.1.5, persian-woocommerce present | **CARRIED OVER** `[HTTP-VERIFIED 2026-12-05]` — the archive contains only the child theme; parent theme, plugins, and DB are not in the ZIP and cannot be re-verified from it |
| 8 | PHP version unknown | **UNRESOLVED** — not in the archive, not exposed over HTTP |
| 9 | Global attributes (`pa_*`) existence unknown | **UNRESOLVED** — database data, not in the archive |
| 10 | Product editor type (classic vs block) unknown | **UNRESOLVED** — requires admin access |
| 11 | BitNinja WAF may intercept REST/AJAX | **UNRESOLVED** — requires runtime testing |

---

## 6. Compatibility Assessment

| Item | Torobbaza | Anishop (reference) | Assessment |
|------|-----------|---------------------|------------|
| Child theme | `blocksy-child` 1.1.1, byte-identical baseline + 11 inert backups + `blog-size` block | `blocksy-child` 1.1.1 + GPA | **MATCH** — same theme, same 14 modules |
| Blocksy parent | 2.1.62 `[HTTP-VERIFIED]` | 2.1.62 | **MATCH** (not re-verifiable from the archive; parent theme not included) |
| WooCommerce | 11.3.0 `[HTTP-VERIFIED]` | 11.3.1 | **PATCH-LEVEL DIFFERENCE** — no known behavioral impact for GPA; all GPA WooCommerce calls are `function_exists()`-guarded |
| WordPress | 7.1.5 `[HTTP-VERIFIED]` | 7.1.5 | **MATCH** |
| PHP | **UNKNOWN** | 8.3.36 | **UNVERIFIED** — the GPA module uses only PHP 7.4+ constructs (portability audit §3.2), so any modern shared-hosting PHP (7.4–8.3) is expected to work; confirm via cPanel → Select PHP Version before deployment |
| persian-woocommerce | present `[HTTP-VERIFIED]` | 10.0.7 active | **MATCH** — GPA's CSS-only frontend styling has a minimal conflict surface (D19); compatibility was tested on Anishop in Phase 4 |
| Global attributes (`pa_*`) | **UNKNOWN** (DB) | present | **UNVERIFIED** — if Torobbaza has no Global Attributes, the group-editor picker will show "No Global Attributes are available" and groups cannot be populated; the module itself loads and renders safely |
| Product editor type | **UNKNOWN** | classic | **UNVERIFIED** — the GPA Load UI renders via `woocommerce_product_options_attributes` (classic editor). On a block-based (Gutenberg) product editor the section may not appear (portability audit L-5) |
| BitNinja WAF | present `[HTTP-VERIFIED]` | n/a | **UNVERIFIED** — the Load flow uses `admin-ajax.php` (`woocommerce_add_attribute`) and the REST endpoint `anishop/v1/gpa/groups/{id}/attributes`; WAF rules could intercept either. Test after deployment |

**Theme-level compatibility conclusion:** the archive proves Torobbaza's child theme is
the same baseline the GPA module was built and tested against, with only (a) one
additive, non-conflicting `functions.php` block and (b) inert backup files. There is no
theme-level obstacle to the transfer.

---

## 7. Final GPA Deployment File List (exact)

Source of all files: the current Anishop live theme (== snapshot at `64d8004`,
byte-verified). Target: Torobbaza `wp-content/themes/blocksy-child/`.

### 7.1 New files to copy — 8 required (all clean additions; none exist in the archive)

| # | File (relative to theme root) | Size | Required? |
|---|-------------------------------|------|-----------|
| 1 | `inc/ani-group-product-attributes/bootstrap.php` | 21,716 B | **Yes** |
| 2 | `inc/ani-group-product-attributes/config.php` | 4,972 B | **Yes** |
| 3 | `inc/ani-group-product-attributes/admin.php` | 19,659 B | **Yes** |
| 4 | `inc/ani-group-product-attributes/product.php` | 11,734 B | **Yes** |
| 5 | `inc/ani-group-product-attributes/styles.php` | 4,000 B | **Yes** |
| 6 | `assets/js/ani-group-product-attributes-admin.js` | 17,171 B | **Yes** |
| 7 | `assets/css/ani-group-product-attributes-admin.css` | 2,574 B | **Yes** |
| 8 | `assets/css/ani-group-product-attributes-styles.css` | 8,509 B | **Yes** |

### 7.2 Pre-existing files to modify — 3

| # | File | Exact action |
|---|------|--------------|
| 1 | `functions.php` | **Append one line** after line 52 (`require_once __DIR__ . '/inc/anishop-search-box/bootstrap.php';`): `require_once __DIR__ . '/inc/ani-group-product-attributes/bootstrap.php';` — **append-only; preserve the `blog-size` block (lines 10–15); do NOT replace the file** |
| 2 | `languages/fa_IR.po` | Replace with the current 782-line Anishop version (shortcut valid — Torobbaza's copy is byte-identical to the baseline, §4.4) |
| 3 | `languages/fa_IR.mo` | Replace with the current 29,689-byte Anishop version (shortcut valid, §4.4) |

### 7.3 Optional — 1

| File | Action |
|------|--------|
| `languages/anishop.pot` | **Not needed for deployment.** It is a generated, theme-wide translation template, not loaded at runtime, and not present in the Torobbaza archive. Copy only if the owner wants the POT for future translation work (on a diverged theme it should be regenerated, not copied). |

### 7.4 Explicitly excluded — do NOT touch

- The **11 Torobbaza backup files** (Section 4.5) — preserve as-is.
- **All other pre-existing files** — the transfer modifies nothing else.
- `style.css`, `screenshot.jpg`, all 14 modules' files — unchanged.

### 7.5 Post-deployment configuration

**None required.** No database migration, no option/Theme Mod seeding, no permalinks
flush, no plugin activation. After the files are in place:

- The `ani_gpa_group` CPT, the Products submenu (گروه ویژگی‌های آنی), and the REST
  route register automatically on the next request.
- `anishop_gpa_settings` Theme Mod is created on first display-settings save (until
  then `table_style = default` — feature-off, native appearance).
- Groups are created by the admin in Products → **گروه ویژگی‌های آنی**; groups are
  loaded into products via Product Data → Attributes.

---

## 8. Recommended Deployment Procedure (for the owner / executor)

1. **Pre-checks (before touching anything):**
   - Confirm the archive is current: no server-side theme edits since the ZIP was made
     (ZIP mtime 2026-12-05 18:38). If in doubt, re-download the theme ZIP from cPanel
     and re-run the `functions.php` check (Section 4.3).
   - Note the server PHP version (cPanel → Select PHP Version). Expected-safe range:
     7.4–8.3.
   - **Back up the theme directory** (cPanel File Manager → compress
     `blocksy-child/` → download). This is the rollback point.
2. **Upload the 8 new files** (Section 7.1), creating the
   `inc/ani-group-product-attributes/` directory.
3. **Edit `functions.php`** — append the single line after line 52 (Section 7.2).
   Verify the `blog-size` block (lines 10–15) is still present and the 14-module block
   is untouched.
4. **Replace `languages/fa_IR.po` and `languages/fa_IR.mo`** with the current Anishop
   versions.
5. **Smoke test (admin):**
   - Site loads without PHP errors (frontend + admin).
   - Products → **گروه ویژگی‌های آنی** appears immediately after Attributes.
   - Create a test group; the Global Attribute picker lists `pa_*` attributes
     (if the list is empty, Torobbaza has no Global Attributes — see §6).
   - Open a product → Product Data → Attributes: the GPA section ("Use an attribute
     group") appears; Load inserts native attribute rows.
   - Display settings: switch `table_style` to `minimal` / `boxed` and verify the
     product-page Additional Information table restyles; switch back to `default`.
6. **Smoke test (WAF):** confirm the Load request (admin-ajax + REST) is not blocked
   by BitNinja; if blocked, add an exception for the admin user/IP.
7. **Rollback (if needed):** restore the backed-up theme directory. No database
   rollback is required unless groups were created (then delete the `ani_gpa_group`
   posts) — the transfer itself writes no data.

---

## 9. Risks and Limitations

| # | Risk / limitation | Severity | Mitigation |
|---|-------------------|----------|------------|
| R1 | `functions.php` is the only file that must be **edited** (not copied). A careless full-file replacement would destroy the Torobbaza `blog-size` block and break the image-variant regeneration task | **High** (if mishandled) | Append-only rule (Section 7.2); verify the block after editing; theme-directory backup before starting |
| R2 | The 11 backup files must not be deleted or overwritten by a "sync" or "replace theme" operation | Medium | Explicit exclusion list (Section 7.4); file-by-file upload, not directory replacement |
| R3 | The ZIP is a point-in-time snapshot (file dates 2026-11-09 → 2026-11-22; ZIP mtime 2026-12-05 18:38). If the owner edited the theme on the server after the ZIP was created, this comparison is stale | Medium | Pre-check in Section 8.1; re-download and re-verify `functions.php` if in doubt |
| R4 | PHP version unverified | Low | Module is PHP 7.4+ compatible; confirm in cPanel before deployment |
| R5 | Global attributes may not exist on Torobbaza | Low (module-safe) | Module loads and renders safely; the group picker simply shows no attributes. Create Global Attributes in WooCommerce → Attributes if the feature is to be used |
| R6 | Product editor type unknown (classic vs block) | Low–Medium | The GPA Load UI targets the classic editor (`woocommerce_product_options_attributes`). If Torobbaza uses the block-based product editor, the section may not appear — verify in the admin after deployment |
| R7 | BitNinja WAF may intercept the Load flow (admin-ajax / REST) | Low–Medium | Post-deployment smoke test (Section 8.6); add WAF exception if needed |
| R8 | WooCommerce 11.3.0 vs 11.3.1 patch difference | Negligible | All GPA WooCommerce calls are `function_exists()`-guarded; no known 11.3.0/11.3.1 behavioral difference affects GPA |
| R9 | The two referenced audit documents are not on `main` (only on unmerged audit branches) | Low (documentation) | Owner decision: merge the audit branches or cherry-pick the documents into `main` |

---

## 10. Final Verdict

# **READY WITH CONDITIONS**

The GPA change set **can be transferred to Torobbaza safely**. The byte-level evidence
shows the transfer is **purely additive** (8 new files + 2 translation-file replacements
+ 1 appended line) and **conflicts with no known Torobbaza customization**. The only
Torobbaza-specific code difference in the entire theme is the `blog-size`
`add_image_size()` block in `functions.php`, which GPA does not touch.

**Conditions (all must be met at deployment time):**

1. **`functions.php` is edited append-only** — the single GPA `require_once` line is
   added after line 52; the Torobbaza `blog-size` block (lines 10–15) and the
   14-module block are preserved; the file is never replaced with the Anishop version.
2. **The 11 Torobbaza backup files are preserved** — no deletion, overwrite, or
   "cleanup" of any `*0` / `*1` / `*-old` file.
3. **A theme-directory backup is taken before deployment** (rollback point).
4. **The archive is confirmed current** — no server-side theme edits since the ZIP was
   created (2026-12-05 18:38); otherwise re-download and re-verify `functions.php`.
5. **Post-deployment verification** is performed per Section 8.5–8.6 (module loads,
   menu appears, group editor works, Load works, table styles work, WAF does not
   block).

**Not blocking (verify opportunistically):** PHP version (R4), Global Attributes
existence (R5), product editor type (R6), WAF behavior (R7).

**Why not plain "READY":** the transfer is safe at the *theme-file* level, but four
runtime facts (PHP version, Global Attributes, product editor type, WAF) cannot be
verified from the archive and must be confirmed on the server; the single manual
`functions.php` edit is a human-error point that the conditions above contain.

---

## Appendix A — Evidence Index

| Evidence | Location / command |
|----------|--------------------|
| ZIP integrity | `unzip -t temp/torobbaza/blocksy-child.zip` → "No errors detected in compressed data" |
| ZIP inventory | `unzip -Z1` listing: 70 files, 17 dirs, 0 symlinks, 0 dotfiles, 0 duplicates, 0 suspicious paths |
| Baseline materialization | `git archive 3abd4db snapshots/blocksy-child` → `/tmp/gpa-baseline-extract/` |
| B == snapshot at `64d8004` | `diff -rq` live theme vs `git show 64d8004:snapshots/blocksy-child` → exit 0 |
| Three-way comparison | `diff -rq` A↔B, A↔C, B↔C on the materialized sources |
| `functions.php` analysis | full read of C's file + `diff` vs A and B (Section 4.3) |
| Translation comparison | `wc -l`, `md5sum`, `diff` of `fa_IR.po` A vs B (Section 4.4) |
| Backup-file inertness | full-tree grep of the extract for each of the 11 filenames → 0 references |
| GPA absence | `find` + `grep -r "ani-group-product-attributes\|ani_gpa"` on the extract → 0 hits |
| Recovered audit documents | `git show 6b404a0:docs/implementation/blocksy-child-changes-after-gpa.md` · `git show 987b7fc:docs/implementation/blocksy-child-portability-audit.md` |

## Appendix B — Changed Files (this task)

| Action | File |
|--------|------|
| Created | `reports/2026-12-05-torobbaza-gpa-transfer-readiness-final.md` (this report) |

No other repository file was created, modified, or deleted. No theme file, live-site
file, or database object was touched. The Torobbaza ZIP remains untracked and
gitignored. Temporary materializations live in `/tmp` (outside the repository) and may
be deleted at any time.
