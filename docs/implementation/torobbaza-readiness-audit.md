# Torobbaza Read-only Pre-deployment Audit — GPA Transfer Readiness

> **Task:** Read-only inspection of the live Torobbaza hosting environment to
> determine whether the existing GPA module can be transferred safely.
> **Date:** 2026-12-05
> **Type:** Read-only audit. **No** target files were uploaded, downloaded into
> the live site, edited, renamed, or deleted. **No** target database, WordPress
> setting, plugin/theme state, product, attribute, or group was modified. **No**
> migration or deployment was performed. The local Anishop site was not touched.
> **Target website:** `https://torobbaza.ir`
> **Repository:** `https://github.com/ramin40686/ani-woo-group-attributes`
> **Audit branch:** `audit/torobbaza-readiness` (created from `main` @ `64d8004`)

---

## 1. Objective & Method

**Objective.** Determine whether the GPA (Group Product Attributes) module can be
transferred from Anishop to Torobbaza safely, by inspecting the *actual* Torobbaza
hosting environment — not by assuming the target child theme is identical to the
Anishop baseline.

**Inputs (read before this audit).**
- `docs/implementation/blocksy-child-changes-after-gpa.md` — forensic inventory of
  the exact GPA file set (9 added + 3 modified) and the **minimum deployment file
  set** (§9 of that document).
- `docs/implementation/blocksy-child-portability-audit.md` — child-theme
  portability assessment (GPA = PORTABLE WITH CONFIG; requires WooCommerce;
  Blocksy verified only against 2.1.62).

**Method (two parts).**

1. **Local connection-tool inspection.** Determined which secure transports are
   available locally (SSH / SFTP / SCP) and whether any credentials or keys are
   already configured.
2. **Public HTTP read-only inspection** of `https://torobbaza.ir` (no credentials,
   no modification). This inspects the *public-facing* surface of the real hosting
   environment: theme identity, plugin/theme versions, the presence or absence of
   GPA files and the GPA REST route, and the state of the GPA-modified translation
   files.

**Important limitation (read first).** A **secure server connection (SSH/SFTP/cPanel)
was NOT established** because no credentials were available and this environment has
no secure interactive mechanism to receive them (see §3 and §6). Consequently, the
**file-level byte-for-byte comparison of the child theme, the PHP version, and the
WooCommerce Global Attributes check could NOT be performed** and are marked
**NOT VERIFIED** below. Everything that *could* be verified over public HTTP is
reported with evidence; everything that requires server access is explicitly flagged.

**Provenance.** All findings are `[LIVE-HTTP EVIDENCE]` (read-only requests to the
live site) or `[STATIC CODE EVIDENCE]` (the two prior audits + repository snapshot).
No runtime/browser verification of GPA behavior was performed (GPA is not installed
on the target).

---

## 2. Audited References (from the two prior audits)

| Reference | Value |
|-----------|-------|
| **Pre-GPA baseline** | commit `3abd4dbe568c2acc49b0b3fcd447952ba9860f1e` (2026-11-23) — **59 files** |
| **Current Anishop (with GPA)** | commit `64d8004e4e84ced2a3c10af585060af5ed06416d` — **68 files** |
| **GPA delta** | 9 files added + 3 files modified (`functions.php` +1 line, `fa_IR.po` +85 entries / 527→782 lines, `fa_IR.mo` recompiled / 20,255→29,689 bytes); 0 deleted |
| **Minimum deployment set** | 8 required files (5 PHP in `inc/ani-group-product-attributes/`, 1 JS, 2 CSS) + 3 pre-existing files to modify (`functions.php`, `fa_IR.po`, `fa_IR.mo`); `anishop.pot` optional |
| **GPA prerequisites** | Same child-theme baseline (blocksy-child 1.1.1, 14 pre-existing modules) · WooCommerce active · text domain `anishop` loaded · PHP compatible |
| **GPA data dependency** | Requires existing WooCommerce **Global Attributes** (`pa_*`) for the group-editor picker (`wc_get_attribute_taxonomies()`) |

The baseline fingerprint used to test the target: `fa_IR.po` = **527 lines** and
`fa_IR.mo` = **20,255 bytes** (the pre-GPA values). If GPA had ever been applied,
these would be 782 lines and 29,689 bytes respectively.

---

## 3. Connection & Access Status

### 3.1 Local connection tools (inspected)

| Tool | Path | Available? |
|------|------|-----------|
| SSH | `/usr/bin/ssh` | **Yes** |
| SFTP | `/usr/bin/sftp` | **Yes** |
| SCP | `/usr/bin/scp` | **Yes** |
| ssh-agent / ssh-add | `/usr/bin/ssh-agent`, `/usr/bin/ssh-add` | Yes (no identities loaded) |
| lftp | — | No |
| curl / wget | `/usr/bin/curl`, `/usr/bin/wget` | Yes (used for the public HTTP inspection) |

### 3.2 Existing credentials / keys (inspected)

| Item | State |
|------|-------|
| `~/.ssh/` | **Empty** — no private keys, no `config`, no `known_hosts` |
| ssh-agent identities | **None** (`ssh-add -l`: "The agent has no identities") |
| Stored Torobbaza credentials | **None found** anywhere in the workspace |

### 3.3 Result

**Secure server access: NOT ESTABLISHED.** SSH and SFTP clients are present, but
there are **no credentials and no SSH key** for `torobbaza.ir`, and this environment
provides **no secure interactive mechanism** to receive a password (no `ssh-askpass`,
non-interactive tool interface). Per the task rule — *"If secure access cannot be
established, stop and explain exactly what the owner needs to do"* — the file-level
portion of the audit is **blocked** pending owner-provided secure access (§6).

A **public HTTP read-only inspection** was performed instead (no credentials, no
modification) to extract every fact that the public surface exposes. This is a
legitimate read-only inspection of the real hosting environment, but it **cannot**
read PHP files, list the theme directory, read the database, or report the PHP
version.

---

## 4. Public-Environment Findings (verified over HTTP)

All values below were read from the live `https://torobbaza.ir` on 2026-12-05 via
read-only HTTP requests. "Anishop" column is the known Anishop value for comparison.

### 4.1 Platform & versions

| Item | Torobbaza (live) | Anishop (known) | Match? |
|------|------------------|-----------------|--------|
| Site reachable | **Yes** (HTTP/2 200) | — | — |
| Web server | Caddy (`via: 2.0 Caddy`) + LiteSpeed (`x-turbo-charged-by: LiteSpeed`) | Local by Flywheel | Different host (expected) |
| WAF | **BitNinja** (`server: BitNinja-WafPro`) | none local | **Noted** — see §7 |
| Front page | **page 33** (REST `rel=alternate` → `/wp-json/wp/v2/pages/33`) | page 33 «خانه» | **Same** (confirms same Duplicator export) |
| WordPress | **7.1.5** (generator meta) | 7.1.5 | **Same** |
| WooCommerce | **11.3.0** (generator meta + `?ver=`) | 11.3.1 | **Minor diff** (patch) |
| Blocksy (parent) | **2.1.62** (`?ver=` on 11 blocksy assets) | 2.1.62 | **Same** |
| Child theme | **blocksy-child 1.1.1** (`?ver=` + `style.css`) | blocksy-child 1.1.1 | **Same** |

### 4.2 Child-theme identity & GPA-modified files

| Item | Torobbaza (live) | Pre-GPA baseline | Post-GPA (Anishop) | Verdict |
|------|------------------|------------------|--------------------|---------|
| `style.css` header | "Anishop Blocksy Child" · `Template: blocksy` · `Text Domain: anishop` · `Version: 1.1.1` | same | same | **Matches** |
| `languages/fa_IR.po` | **527 lines** (20,616 bytes, HTTP 200) | **527 lines** | 782 lines | **= BASELINE** (GPA translations NOT applied) |
| `languages/fa_IR.mo` | **20,255 bytes** (HTTP 200) | **20,255 bytes** | 29,689 bytes | **= BASELINE** (GPA translations NOT compiled) |

> The two files that GPA *modifies* are both at the **pre-GPA baseline** values.
> This is direct evidence that GPA was **never applied** to the Torobbaza child
> theme (if it had been, `fa_IR.po` would be 782 lines and `fa_IR.mo` 29,689 bytes).

### 4.3 GPA presence check (definitive: GPA is ABSENT)

Every GPA artifact was probed directly. An existing child-theme PHP file returns
`200` with an empty body (the `if ( ! defined( 'ABSPATH' ) ) { exit; }` guard); an
absent file returns `404`.

| Probed path | HTTP | Interpretation |
|-------------|------|----------------|
| `inc/ani-group-product-attributes/bootstrap.php` | **404** | absent |
| `inc/ani-group-product-attributes/config.php` | **404** | absent |
| `inc/ani-group-product-attributes/admin.php` | **404** | absent |
| `inc/ani-group-product-attributes/product.php` | **404** | absent |
| `inc/ani-group-product-attributes/styles.php` | **404** | absent |
| `assets/js/ani-group-product-attributes-admin.js` | **404** | absent |
| `assets/css/ani-group-product-attributes-admin.css` | **404** | absent |
| `assets/css/ani-group-product-attributes-styles.css` | **404** | absent |
| `languages/anishop.pot` (optional GPA artifact) | **404** | absent |
| **Control:** `inc/anishop-mobile-nav/config.php` | **200** (size 0) | present — confirms probe method |
| **Control:** `assets/css/anishop-mobile-nav.css` | **200** | present — confirms probe method |
| **REST route** `anishop/v1` (registered *only* by GPA) | **0 matches** in the 2.4 MB `wp-json/` index | GPA REST route **not registered** |

**Conclusion: GPA is entirely absent from Torobbaza** — no PHP module, no JS/CSS
assets, no POT artifact, and no REST route. There are **no partial GPA changes**
detectable over HTTP. This matches the task premise.

### 4.4 Child-theme modules & plugins observed

- **Child-theme modules enqueued on the homepage** (4 of 8; the other 4 are
  product-page-only and do not load on the front page): `anishop-hero`,
  `anishop-home-products`, `anishop-mobile-nav`, `anishop-search-box`.
- **Plugins present** (from the `wp-json/` `namespaces` array): `novamira/v1`,
  `duplicator/v1` (confirms the Duplicator-export origin), `jetpack/v4`,
  `persian-woocommerce` (`persian-woocommerce/reports`, `wc/persian-woocommerce/app/v1`),
  `woocommerce` (`wc/*`), `wc/pos/v1/catalog` (a POS plugin), `wccom-site/v3`.
- **`persian-woocommerce` is present** (same as Anishop) — relevant to the
  compatibility note in §7.

### 4.5 NOT verifiable over public HTTP (require server access)

| Item | Why it needs server access |
|------|----------------------------|
| Full byte-for-byte comparison of all 59 baseline files | PHP files execute on request (cannot be read as text); directory listing not exposed |
| Exact child-theme file inventory (confirm 59 files, no unexpected additions) | Directory listing not exposed over HTTP |
| `functions.php` content (confirm the GPA `require_once` line is absent and the 14-module block is intact) | PHP file — executes, not readable over HTTP |
| **PHP version** | Not exposed in response headers (only the WAF `server` header) |
| **WooCommerce Global Attributes** (`pa_*`) existence | Stored in the database / admin — not exposed publicly |

---

## 5. Baseline Match Assessment

**Question:** Does the target child theme match the expected pre-GPA version?

**Evidence FOR a match (verified over HTTP):**
1. Child theme is `blocksy-child` **1.1.1** with `Template: blocksy`,
   `Text Domain: anishop` — identical identity to the Anishop baseline.
2. The two GPA-*modified* files (`fa_IR.po` = 527 lines, `fa_IR.mo` = 20,255 bytes)
   are **exactly** at the pre-GPA baseline values — GPA was never applied.
3. GPA is **entirely absent** (no PHP, no assets, no POT, no REST route) — no
   partial install.
4. Platform versions match Anishop: WP 7.1.5, Blocksy 2.1.62 (WooCommerce 11.3.0
   vs 11.3.1 — a patch-level difference only).
5. Front page is page 33 (same as Anishop) — consistent with the same Duplicator
   export.

**Evidence NOT yet obtainable (requires server access):**
- A byte-for-byte comparison of the **31 PHP files** (including `functions.php` and
  the 14 pre-existing module files) and the remaining JS/CSS/SVG assets.
- Confirmation that the file **count is exactly 59** (the baseline) with no
  unexpected additions or deletions.

**Assessment.** Based on the verified public evidence, the Torobbaza child theme is
**very likely at the pre-GPA baseline** — the theme identity, version, the
GPA-modified translation files, and the total absence of GPA all point the same way.
However, this is **not yet a confirmed byte-for-byte match**, because the PHP files
and the full file inventory could not be read over HTTP. **Status: LIKELY MATCH —
pending server-access verification** (§6). The deployment should not proceed until
the file-level comparison in §6.2 is completed.

---

## 6. Connection Blocker & Required Owner Action

### 6.1 Why secure access was not established

- SSH, SFTP, and SCP clients are installed locally (§3.1).
- **No credentials and no SSH key** for `torobbaza.ir` exist in the environment
  (`~/.ssh/` is empty; no agent identities; no stored credentials).
- This environment has **no secure interactive mechanism** to receive a password
  (no `ssh-askpass`; the tool interface is non-interactive). The task forbids putting
  passwords in prompts, source files, logs, Git commits, or reports, so a password
  cannot be supplied through any available channel.

**Therefore the file-level, PHP-version, and Global-Attributes portions of the audit
are BLOCKED until the owner provides secure access.**

### 6.2 What the owner needs to do (recommended: SSH key)

The cleanest, most secure path is **SSH key-based authentication** (no password is
ever typed or stored in plaintext):

1. **I generate an SSH key pair** in the workspace (e.g. `ssh-keygen -t ed25519`).
   I will provide the **public** key (`*.pub`) for the owner to install. The private
   key stays local and is never committed or reported.
2. **Owner installs the public key** on Torobbaza:
   cPanel → **Security → SSH Access** → **Manage SSH Keys** → **Import Key** (paste
   the public key), *or* append it to `~/.ssh/authorized_keys` on the server.
   (If the host disables SSH entirely, see the SFTP alternative below.)
3. **Owner confirms the connection details:** SSH **host** (e.g. `torobbaza.ir` or
   the server IP), **port** (usually `22`), and **username** (usually the cPanel
   username).
4. **I connect via SSH** (key-based, read-only commands only) and complete:
   - `ls -la` + a recursive file inventory of `wp-content/themes/blocksy-child/`
     (confirm exactly 59 files, no unexpected additions).
   - A **byte-for-byte comparison** of every child-theme file against the baseline
     snapshot `3abd4db` (and the current Anishop snapshot `64d8004`) — especially
     `functions.php` and the 31 PHP files.
   - **PHP version** (`php -v` / `php -i`).
   - Confirmation that **no** GPA files exist on disk.
5. **Global Attributes check** (needs WP admin or WP-CLI over SSH): list the
   WooCommerce Global Attributes (`pa_*`) to confirm the attributes the owner intends
   to group actually exist on Torobbaza.

**SFTP alternative** (if SSH is disabled on the host): the owner provides SFTP
host/port/username and a password **through a secure out-of-band channel** the owner
is comfortable with. Note this is less ideal here because there is no secure
interactive prompt to receive the password; SSH key auth avoids this entirely.

**cPanel File Manager (HTTPS) alternative:** if neither SSH nor SFTP is available,
the owner can perform the file inventory/comparison manually in cPanel File Manager
and share the results (e.g. a `find`/`md5sum` listing) for me to reconcile against
the baseline. This is the least direct option.

> **No unencrypted FTP** will be used (per the task rule) unless the owner explicitly
> authorizes it.

---

## 7. GPA Transfer Feasibility & Compatibility Concerns

### 7.1 Can GPA be transferred using the minimum file set?

**Based on the verified public evidence: YES, the minimum file set documented in
`blocksy-child-changes-after-gpa.md` §9 is expected to apply — CONDITIONAL on the
file-level verification in §6.2.**

Reasoning:
- The minimum file set is **position-independent** (the `functions.php` edit is
  "append one line at the end of the `require_once` block"; the `.po`/`.mo` shortcut
  applies *if* the target's files are byte-identical to the baseline).
- The target's `fa_IR.po` (527 lines) and `fa_IR.mo` (20,255 bytes) **are** at the
  baseline values, so the **shortcut applies**: copying the current 782-line
  `fa_IR.po` and 29,689-byte `fa_IR.mo` is exactly equivalent to applying the diff.
- GPA is entirely absent, so there is **nothing to remove or reconcile** first.

**The one condition:** the `functions.php` "append one line" step assumes the target's
`functions.php` has the standard 14-module `require_once` block ending at
`anishop-search-box/bootstrap.php`. This could **not** be read over HTTP and **must be
confirmed** during the §6.2 server-access step before the line is appended. If the
target's `functions.php` differs, the exact insertion point must be re-identified
(the content of the change is unchanged, only the position).

### 7.2 Required adjustments

- **None identified from the public evidence.** The module is isolated, self-contained
  (15 hooks, single `require_once` integration point), and does not modify other
  modules.
- **`anishop.pot` should NOT be copied** — it is a theme-wide generated artifact; on a
  different theme it must be regenerated, not copied (per the changes-after-gpa doc
  §9.1/§9.6). It is optional and not runtime-loaded.

### 7.3 Compatibility concerns

| # | Concern | Severity | Note / mitigation |
|---|---------|----------|-------------------|
| C-1 | **WooCommerce 11.3.0 vs Anishop 11.3.1** | Low | Patch-level difference. GPA uses stable WC APIs (`wc_get_attribute_taxonomies`, `wc_get_product`, `woocommerce_product_options_attributes`, the native `woocommerce_add_attribute` AJAX). Expected to be fine; confirm during post-deploy testing. |
| C-2 | **Blocksy 2.1.62** | None (positive) | **Matches** the only verified Blocksy version. The GPA frontend CSS targets the native `shop_attributes` table, which Blocksy renders in the Additional Information tab. |
| C-3 | **WooCommerce Global Attributes must exist** | **Medium** | GPA's group-editor picker is sourced from `wc_get_attribute_taxonomies()`. If Torobbaza has no (or different) Global Attributes than Anishop, the owner must create/select the relevant `pa_*` attributes before groups can be built. **NOT VERIFIED** publicly — must be checked via admin/WP-CLI (§6.2 step 5). |
| C-4 | **Classic vs block-based product editor** | Medium | The GPA Load UI renders via `woocommerce_product_options_attributes` and drives the native `woocommerce_add_attribute` AJAX + `woocommerce_admin_meta_boxes` (portability audit L-5). If Torobbaza uses the **block-based (Gutenberg) product editor**, the classic Attributes panel (and thus the GPA section) may not appear. **NOT VERIFIED** — confirm which product editor Torobbaza uses. |
| C-5 | **BitNinja WAF** | Low | The host runs a WAF. During post-deploy testing, the GPA REST endpoint (`/wp-json/anishop/v1/gpa/...`) and the native `admin-ajax.php` `woocommerce_add_attribute` flow must not be blocked. If Load fails with a WAF error, an allowlist rule may be needed. |
| C-6 | **`persian-woocommerce` present** | Low | Same plugin as Anishop (compatibility was tested in Anishop Phase 4). No code dependency, but keep it in mind for the frontend table rendering. |
| C-7 | **PHP version unknown** | Low | Not exposed publicly. The module uses PHP 7.4+ constructs only (no PHP 8-only syntax). Confirm `php -v` during §6.2; any modern host (PHP 7.4–8.3) is expected to be compatible. |

---

## 8. Recommended Deployment Sequence

> **Gate:** Steps 0–1 (verification) **must** be completed over secure server access
> (§6.2) before any file is uploaded. Do not deploy on the strength of the public
> evidence alone.

**Phase A — Pre-deployment verification (requires server access, read-only):**
1. Confirm the child-theme file inventory is exactly the 59-file baseline (no
   unexpected additions/deletions).
2. Byte-for-byte compare every child-theme file against baseline `3abd4db`; confirm
   `functions.php` has the standard 14-module `require_once` block and **no** GPA line.
3. Confirm **no** GPA files exist on disk.
4. Record the **PHP version**.
5. List the WooCommerce **Global Attributes** (`pa_*`) and confirm the attributes the
   owner wants to group exist (C-3).
6. Confirm whether the **classic or block-based** product editor is in use (C-4).

**Phase B — Deployment (the minimum file set, per changes-after-gpa §9):**
7. **Back up** the target `blocksy-child` directory (and the DB) before any change.
8. Upload the **8 required files**:
   - `inc/ani-group-product-attributes/{bootstrap,config,admin,product,styles}.php`
   - `assets/js/ani-group-product-attributes-admin.js`
   - `assets/css/ani-group-product-attributes-admin.css`
   - `assets/css/ani-group-product-attributes-styles.css`
   - (Do **not** copy `languages/anishop.pot`.)
9. **Modify the 3 pre-existing files:**
   - `functions.php` — append `require_once __DIR__ . '/inc/ani-group-product-attributes/bootstrap.php';` at the end of the `require_once` block.
   - `languages/fa_IR.po` — replace with the current 782-line file (shortcut valid: target is at baseline).
   - `languages/fa_IR.mo` — replace with the current 29,689-byte file (shortcut valid: target is at baseline).
10. No database migration, no option/Theme Mod seeding, no permalinks flush, no
    plugin activation is required.

**Phase C — Post-deployment verification:**
11. Confirm the CPT `ani_gpa_group`, the Products submenu (**گروه ویژگی‌های آنی**),
    and the REST route `anishop/v1/gpa/...` register (admin + `wp-json` index).
12. Create a test group with existing Global Attributes; verify the picker lists them.
13. Load the group into a **test** product via Product Data → Attributes; confirm
    native attribute rows are inserted and the native "Save attributes" persists them.
14. Verify the frontend Additional Information tab renders the attributes (default
    style = native appearance; optionally test `minimal`/`boxed`).
15. Check the BitNinja WAF is not blocking the Load REST/AJAX flow (C-5).

---

## 9. Verdict

| Question | Answer | Confidence |
|----------|--------|------------|
| Does the target child theme match the expected pre-GPA version? | **Very likely yes** — theme identity, version, GPA-modified files, and total GPA absence all match the baseline. **Not yet a confirmed byte-for-byte match** (PHP files + full inventory unreadable over HTTP). | High (public) / **pending server verification** |
| Exact differences found? | **None detectable over HTTP.** Only a patch-level WooCommerce difference (11.3.0 vs 11.3.1). No GPA files, no partial changes. | High (for the public surface) |
| Can GPA be transferred using the minimum file set? | **Yes, expected** — the minimum file set is position-independent and the `.po`/`.mo` shortcut applies (target is at baseline). **Conditional** on confirming `functions.php` and the file inventory via server access. | Medium-High (pending §6.2) |
| Required adjustments? | **None identified** (do not copy `anishop.pot`). | High |
| Compatibility concerns? | C-3 (Global Attributes must exist — **not verified**) and C-4 (product editor type — **not verified**) are the two to close before/after deploy; C-1/C-5/C-6/C-7 are low. | See §7.3 |
| Recommended deployment sequence? | Phase A (verify) → B (deploy 8 files + modify 3) → C (test), gated on server access. | See §8 |

**Overall status: PARTIALLY VERIFIED — LIKELY PORTABLE, pending secure server access.**
The public inspection strongly indicates Torobbaza is a clean pre-GPA baseline with
matching platform versions and no GPA present, so the transfer is expected to be
straightforward. **However, the audit is not complete**: the file-level comparison,
PHP version, and Global Attributes check require the owner-provided secure access in
§6.2. **Deployment should not begin until Phase A (§8) is completed.**

---

## Appendix A — Changed Files (this audit task)

This audit is read-only. The only file created by this task is:

- **Created:** `docs/implementation/torobbaza-readiness-audit.md` (this report)

No target (Torobbaza) files were uploaded, downloaded into the live site, edited,
renamed, or deleted. No target database, WordPress setting, plugin/theme state,
product, attribute, or group was modified. No migration or deployment was performed.
The local Anishop site was not modified. No branch was merged into `main`.

## Appendix B — Public-HTTP Evidence Log (read-only requests)

| Request | Purpose | Result |
|---------|---------|--------|
| `GET /` (headers) | Reachability, server, WAF | 200; Caddy + LiteSpeed; BitNinja WAF |
| `GET /` (body) | Theme identity, versions, modules, front page | blocksy-child 1.1.1; WP 7.1.5; WC 11.3.0; Blocksy 2.1.62; page 33 |
| `GET /wp-json/` | REST namespaces (GPA route, plugins) | No `anishop/v1`; novamira/duplicator/jetpack/persian-woocommerce/woocommerce/pos/wccom |
| `HEAD` 5× GPA PHP files | GPA module presence | all 404 (absent) |
| `HEAD` 3× GPA JS/CSS assets | GPA asset presence | all 404 (absent) |
| `HEAD` `anishop.pot` | GPA optional artifact | 404 (absent) |
| `HEAD` control PHP + CSS | Validate probe method | 200 (present) |
| `GET style.css` | Theme header | Anishop Blocksy Child, v1.1.1 |
| `GET fa_IR.po` | Baseline fingerprint | 527 lines (= baseline) |
| `GET fa_IR.mo` | Baseline fingerprint | 20,255 bytes (= baseline) |
