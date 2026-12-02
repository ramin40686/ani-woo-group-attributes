# Persian Admin Translations — Merge into `main`

**Date:** 2026-12-02
**Task:** Final review and owner-approved merge of `fix/persian-admin-translations` into `main`
**Scope:** Localization only (GPA Persian admin translations). No application behavior changes.
**Status:** **COMPLETE** — merged and pushed to `origin/main`.

---

## 1. Merge Summary

| Item | Value |
|------|-------|
| Source branch | `fix/persian-admin-translations` |
| Source branch tip SHA | `b512ede4d0495ff7a252639983c84a46c80e0063` |
| Target `main` SHA (before merge) | `7152ff9bfa432ca572008d686e1381f0aa9e3da3` |
| Merge commit SHA | `8b1c10452acf058916969b345360d7a2802dccd7` |
| Merge method | `git merge --no-ff fix/persian-admin-translations` |
| Merge strategy | `ort` (no conflicts) |
| Push result | `7152ff9..8b1c104  main -> main` |

The merge is a clean fast-forward-able history (the branch was created from `main` at
`7152ff9` and `main` did not advance), so `--no-ff` produced a single merge commit with
exactly two parents: `7152ff9` (main before merge) and `b512ede` (branch tip).

---

## 2. Files Included in the Merge

The merge diff against `main` is limited to exactly three files (localization scope):

| File | Action | Detail |
|------|--------|--------|
| `snapshots/blocksy-child/languages/fa_IR.po` | Modified | +252 lines, 0 removed (84 new entries; 174 → 258 msgid lines incl. header) |
| `snapshots/blocksy-child/languages/fa_IR.mo` | Regenerated | 20368 → 29689 bytes (258 entries incl. header) |
| `reports/2026-12-01-persian-admin-translations.md` | Created | +200 lines (the implementation report) |

**No PHP, JS, CSS, REST, database, or runtime-behavior files were changed.** The live
child-theme language files (outside the repo) were already synced byte-identical to the
snapshot during the implementation task and are not part of this git merge.

---

## 3. Pre-Merge Review

### 3.1 Git-history safety

| Check | Result |
|-------|--------|
| `main` is an ancestor of the branch | **PASS** (merge-base = `7152ff9`) |
| Branch is exactly 2 commits ahead of `main` | **PASS** (`ca935f3`, `b512ede`) |
| No remote branch advancement since review | **PASS** (local = `origin` heads) |
| Working tree clean before merge | **PASS** |
| Diff limited to the 3 approved files | **PASS** |

### 3.2 Static localization validation (re-run for the merge)

A temporary validator (`temp/merge-i18n-validate.py`, gitignored) compared the branch
`fa_IR.po` against the `main` `fa_IR.po` and validated the branch `fa_IR.mo`:

| Check | Result |
|-------|--------|
| PO parses (valid syntax) | **PASS** (main=173, branch=257 entries excl. header) |
| All 173 original entries present in branch | **PASS** |
| No original translation altered (preserved verbatim) | **PASS** (0 changed, 0 removed) |
| New entries added == 84 | **PASS** |
| Placeholders match in all 257 branch entries | **PASS** |
| No fuzzy markers | **PASS** |
| No obsolete (`#~`) entries | **PASS** |
| MO magic `0x950412de` + version 0 | **PASS** |
| MO entry count == PO entry count (258 incl. header) | **PASS** |
| MO key set == PO key set | **PASS** |
| MO values == PO values | **PASS** |

### 3.3 Runtime validation (WordPress's actual MO loader)

A temporary check (`temp/merge-i18n-runtime-check.php`, gitignored) loaded the snapshot
`fa_IR.mo` through WordPress's real `load_textdomain()` loader and resolved every msgid:

| Check | Result |
|-------|--------|
| MO loaded into test domain | **yes** |
| Branch msgids checked | **257** |
| Resolved to non-empty translation | **PASS** (257/257, 0 failures) |
| Placeholder count matches in every resolved string | **PASS** |

The live theme `fa_IR.mo` was confirmed **byte-identical** to the snapshot `fa_IR.mo`
(`cmp` → identical), so the tested file is the production file.

> Note: the implementation report (`reports/2026-12-01-…`) describes its runtime check as
> using `load_theme_textdomain( 'anishop', … )`. This merge re-verification used
> `load_textdomain()` into a dedicated test domain because `restore_locale()` is not
> available in the `wp eval-file` context; both exercise the same MO loader and the same
> `.mo` file, so the result is equivalent.

### 3.4 Report accuracy

`reports/2026-12-01-persian-admin-translations.md` was re-read and confirmed to accurately
describe the final changes (84 new entries: 62 English→Persian, 1 brand identity, 21
already-Persian identity) and the validation results.

---

## 4. Post-Merge Verification

| Check | Result |
|-------|--------|
| `origin/main` points to the merge commit | **PASS** (`8b1c104`) |
| Local `main` == `origin/main` | **PASS** (both `8b1c10452acf058916969b345360d7a2802dccd7`) |
| `ca935f3` reachable from `main` | **PASS** |
| `b512ede` reachable from `main` | **PASS** |
| Merge commit parents correct | **PASS** (`7152ff9` + `b512ede`) |
| Working tree clean after merge | **PASS** |
| `origin/fix/persian-admin-translations` still exists | **PASS** (tip `b512ede`) |
| `fa_IR.po` on `main` == reviewed branch version | **PASS** (identical) |
| `fa_IR.mo` on `main` == reviewed branch version | **PASS** (identical) |

---

## 5. Non-Blocking Finding (carried over, not fixed)

`assets/js/ani-group-product-attributes-admin.js` (line 85) has a hardcoded
`aria-label="Remove"` on the picker's remove button that is **not** routed through the
`wp_localize_script` i18n array. This is a screen-reader-only label (not visible text) and
fixing it would require a JavaScript change — **out of scope** for this localization-only
merge. It is documented here (and in the implementation report §6) and intentionally left
unchanged. The server-rendered remove buttons in `admin.php` correctly use
`__( 'Remove', 'anishop' )` → `حذف`.

---

## 6. Constraints Honored

- No force-push.
- No history rewrite.
- The translation branch `fix/persian-admin-translations` was **not** deleted (preserved
  locally and on `origin`).
- No unrelated files modified.
- **Phase 3.5 was NOT started.** This task is strictly the review and merge of the
  owner-approved Persian admin translations.

---

## 7. Final Status

- `main` now contains the completed Persian admin translations (merge commit `8b1c104`).
- The merge is pushed to `origin/main` and verified.
- The implementation report (`reports/2026-12-01-persian-admin-translations.md`) and this
  merge report are both committed to `main`.
- The next phase (Phase 3.5) remains **not started** pending separate owner authorization.
