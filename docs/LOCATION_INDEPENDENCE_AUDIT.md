# Installation-location audit (Medisoft)

Audit date: 2026-10-10 · Branch: `esther` · Current install: `/opt/lampp/htdocs/hie/medisoft` → `http://<host>/hie/medisoft/`

This file records the audit carried out **before** any code was changed, followed by the fixes that were applied.

---

## 0. How the app is served today

* Apache (XAMPP) has `DocumentRoot "/opt/lampp/htdocs"` and **no** `Alias`, vhost or `RewriteRule` for Medisoft.
  The URL `/hie/medisoft/` exists only because of where the folder sits in the docroot.
* The project has 4 `.htaccess` files: `fp/.htaccess` (cache headers only) and three TCPDF `tools/.htaccess` (deny access). **None rewrites URLs or sets a `RewriteBase`.**
* Session cookies use the PHP default path `/`. Nothing calls `session_set_cookie_params()` or sets a cookie path such as `/medisoft`. The only `setcookie()` calls (pharmacy logout) reuse `session_get_cookie_params()`.
* `link.php` / `link2.php` (the DB bootstrap) are **gitignored and per-site**. They are not in this working copy, so they could not be audited. See "Remaining risks".

### Existing base-URL mechanisms (before)

| Mechanism | Meaning | Location-independent? |
|---|---|---|
| `link_base_url.php` → `BASE_URL` (web) | `scheme://host` + **directory of the executing script** (not the project root). About 50 callers depend on this, e.g. `BASE_URL . "../app/api/..."` | Yes, in web mode |
| `link_base_url.php` → `BASE_URL` (CLI) | hardcoded `http://localhost/hie/medisoft/` | **No** |
| `config/db.php`, `cashier/config/db.php`, `invoices/config/db.php` → `BASE_URL` | read from `.env` (`/hie/medisoft/`, `cashier/.env`: `/medisoftV2`) and checked with `is_dir(DOCUMENT_ROOT . BASE_URL)`, throwing if the check fails | **No**. `/medisoftV2` doesn't exist, so the cashier invoice APIs currently throw |
| `define('APP_ROOT', realpath(__DIR__.'/../../'))` in ~30 rhie/batch files | project filesystem root | Yes |
| `homex.php` / `cbhi_role_guard.php` | URL base derived from `DOCUMENT_ROOT` | Yes inside the docroot. Wrong under an Apache `Alias` |
| `$apiBaseUrl . '/hie/medisoft/app/api/'` in 7 pages | scheme://host + **literal** folder | **No** |

---

## 1. Totals (pre-fix)

```
Total files on disk (excl. .git):            13,813
Files scanned (app text: php/js/html/css/env/json/yaml/sh/bat/service/md, excl. vendored libs): 5,395
Files containing redirects:                   393 (841 redirect statements)
Files containing absolute FS paths (/opt/lampp, /var/www, C:\xampp):  22 (incl. docs/comments)
Files containing /opt/lampp/:                 7
Files containing hardcoded localhost URLs:    43 (incl. docs/comments)
Files containing /medisoft/:                  55 (incl. docs/comments)
Files containing /hie/:                       63 (incl. docs/comments)
Runtime problem locations (actionable):       ~95 lines in 78 files (+ 1,300 duplicated image refs in 8 reportz files)
```

`include/require` statements (~3,600):

* about 1,600 use `__DIR__`, `dirname(__DIR__)` or `__FILE__`
* about 110 use a constant (`APP_ROOT`, `K_PATH_MAIN`)
* about 1,850 are bare relative literals (`'../link.php'`)
* **0** use absolute literals
* **0** use `DOCUMENT_ROOT`

---

## 2. Critical findings

Risk legend: **H** = breaks on move · **M** = breaks in some setups (Alias, CLI, Windows) or degrades behaviour · **L** = cosmetic, dead code or documentation.

### 2.1 Filesystem paths

| File:line | Current | Why it's a problem | Fix | Risk |
|---|---|---|---|---|
| app/batch/zakhealth/batch_zakhealth_master.php:21 | `$base = '/opt/lampp/htdocs/hie/medisoft/app/batch/zakhealth'` | Absolute install path | `__DIR__` | H |
| webhook.php:9 | `$projectDir = BASE_URL; chdir($projectDir)` | Passes a **URL** to `chdir()`, so it always fails. It only works because Apache's CWD is already the root | `__DIR__` | M |
| fp/db/backup.php:35 | `$dir = 'C:\\xampp\\backups'` | Windows XAMPP path. Meant to be "outside the web root" | `dirname(DOCUMENT_ROOT)/backups` (same folder on XAMPP-Windows) with a `MEDISOFT_BACKUP_DIR` env override | M |
| kwivuza/php/test.php:40,219-235 | `'C:xampp/htdocs/hie/medisoft/scrape_login/.env_rssb_test1'` | Absolute Windows install path | `__DIR__ . '/../../scrape_login/...'` | H (test script) |
| kwivuza/php/test - Copy.php:39,201-211 | `'C:xampp/htdocs/medisoft/scrape_login/...'` | Absolute path, different folder name | same | L (copy) |
| pharmacy/stock/api/install_rms_sync_task.bat:5-6 | `C:\xampp\htdocs\hie\medisoft\pharmacy\stock\api\...` | Absolute install path | `%~dp0` (the script's own folder) | H |
| rhie-local/systemd/*.service, logrotate-rhie | `/opt/lampp/htdocs/hie/medisoft` | Template default. `install-services.sh` already rewrites it with `sed` to the detected `PROJECT_ROOT` | **Not changed**: already location-independent through the installer, and `rhie-local/systemd/` and `deploy/` are deliberately read-only | L |
| app/views/journal/income_details.php:14 | `__DIR__ . '../../../../link.php'` | Missing `/`: resolves to `journal../…`. Works on Windows, which drops trailing dots, but **fails on Linux** | `__DIR__ . '/../../../link.php'` | H |
| appointments/*.php (5 files):4 | `include '../../link.php'` (CWD-relative) | Climbs **above** the project into `hie/`. Only works if the parent folder has a `link.php` | `__DIR__ . '/../link.php'` | H |
| cpn/send-cpn.php:35, maternity/send-cpn.php:35 | `__DIR__ . '/../../link.php'` | Same: escapes into the parent folder | `__DIR__ . '/../link.php'` | H |
| cpn/save_checklist.php:10 | `__DIR__ . '/../../link2.php'` | Same | `__DIR__ . '/../link2.php'` | H |
| app/api/check_orders_paid.php:5 | `__DIR__ . '/../../../link2.php'` | Same | `__DIR__ . '/../../link2.php'` | H |
| cashier/invoice-musa-report-details.php:22 | `__DIR__ . '/../../config/db.php'` | Escapes into `hie/config/` | `__DIR__ . '/config/db.php'` | H |
| root copies: send-cpn.php:35, find_lab.php:2, plaintes.php:2, appoitment.php:4, calender.php:7, cpn.php:11, pcmdata_old.php:3 | `'../link.php'` / `__DIR__.'/../link.php'` | Stale module copies at the root. Their DB include escapes the project | DB include → project `link.php`/`link2.php`. Other stale references reported only (see §5) | L |
| app/batch/zakhealth/*.php | `fopen('/tmp/zakhealth_*.lock')` | OS temp path, not an install path. Unix-only | Left as is (see Remaining risks) | L |

### 2.2 Server-side URLs (PHP calling its own APIs over HTTP)

| File:line | Current | Fix | Risk |
|---|---|---|---|
| reports/dashboard.php:12, reports/_backup_20260926/dashboard.php:52, anc_report.php:108, cashier/analysis/paid_item_report.php:19, journal/receipt_copy.php:31, manager/dashboard.php:54, new.php:14 | `$apiBaseUrl . '/hie/medisoft/app/api/...'` | `app_url('app/api/...')` | H |
| fiche_display2.php:13, app/views/forms/form_copy_nurse_backend.php:16 | `http://localhost/hie/medisoft/app/api/...` | `app_local_url(...)` (keeps the loopback host) | H |
| app/config/hie_config.php:8 | `'local_api_url' => 'http://localhost/hie/medisoft/app/api/view_upid_data.php'` | `app_local_url(...)` | H |
| app/batch/process_upids_batch.php:2 (CLI) | `http://localhost/hie/medisoft/app/api/process_upids.php` | `app_local_url(...)` | H |
| app/batch/client_registry_batch.php:18 (CLI) | `BASE_URL . '/app/api/...'` (CLI BASE_URL was hardcoded) | `app_local_url(...)` | H |
| link_base_url.php:22 (CLI) | `define('BASE_URL', 'http://localhost/hie/medisoft/')` | `APP_LOCAL_URL` | H |
| rhie/api/encounter_upload_api.php:15,21 and rhie-local/… | `http://localhost/api/consent_*_api.php` (assumes `/api/` at the docroot; the files live in `rhie/api/`) | `app_local_url('rhie/api/…')` | H (not currently referenced) |
| cpn/plaintes.php:9, maternity/plaintes.php:9, ncds/plaintes.php:33, consultation/plaintes.php:9, pcmi/plaintes-red.php:9, pcmi/plaintes-yellow.php:9 | `$API = "/hie/medisoft/app/api/plaintes/plaintes_api.php"`, used for the browser **and** for `curl_init()` (no host, so the preload has never worked) | browser: `app_href(...)`; curl: `app_local_url(...)` | H |
| endpoint/, cpn/, ncds/, maternity/, mate/, mate_test/, opd/ `endpoint/file_get_contents.php` | `http://localhost/hie/medisoft-API/...` (sibling project, not installed) | `MEDISOFT_API_URL` env, falling back to a sibling of the app's URL | L (unreferenced stubs) |
| rms/setup_verification.php:235,244 | `'/hie/medisoft/rms/'`, sample cron URL | `app_href('rms/')`, `app_url(...)` | L (display) |
| fp/db/selftest.php:181 | `'http://127.0.0.1/hie/medisoft/fp/api'` | `'http://127.0.0.1' . APP_BASE_PATH . 'fp/api'` | M |

### 2.3 Browser URLs (links, fetch, iframes, assets)

| File:line | Current | Fix | Risk |
|---|---|---|---|
| reports/sections/auth.php:20 | `header('Location: /hie/medisoft/login.php')` | `app_href('login.php')` | H |
| reports/assets/js/dashboard.js:43,337 | `location.href = '/hie/medisoft/login.php'` | `'../login.php'` (only page: reports/dashboard.php) | H |
| invoices/invoice-musa-report.php:85, invoice-musa-report-details.php:80 | `fetch('/hie/medisoft/invoices/api/musa/...')` | `app_href(...)` | H |
| hmis/hmis_indicator(diags).php:169 | `API_URL = "/hie/medisoft/app/api/hmis/..."` | `app_href(...)` | H |
| vitals/zakhealth.php:189,210, vitals2/zakhealth.php:189,210 | `fetch('http://localhost/hie/medisoft/app/api/zakhealth/...')`. Also wrong host for any remote client | `app_href(...)` | H |
| cbhi/approvebill.php:1492 | iframe `/hie/medisoft/app/views/forms/form_copy_nurse.php` | `app_href(...)` | H |
| cbhi/approvebill.html:1113 | same (static HTML) | `../app/views/forms/...` (page is in cbhi/) | H |
| cpn/cpn.php:473, cpn/cpn-hearts.php:552 | `data-src="/hie/medisoft/anc_worklist/"` | `app_href('anc_worklist/')` | H |
| anc/js/followup.js:748,766 | `$.post('/hie/medisoft/anc/api/...')` | resolve from the script's own URL | H |
| journal/js/manage_cashier_reports.js:177 | `origin + "/hie/medisoft/app/views/journal/income_details.php"` | resolve from the script's own URL | H |
| app/views/js/search.js:20 | `fetch('/hie/medisoft/app/api/patients/...')` | resolve from the script's own URL | H (currently unreferenced) |
| cashier/pages/users/getUsers.php:627, addUser.php:160 | `fetch('/medisoftV2/api/users/...')`: the old standalone V2 app at the docroot | `app_href('cashier/api/users/...')` | H |
| manager/hmis_monthly_report.php:39, manager/anc_appointments.php:12 | `src="../medisoft/js/jquery-3.6.0.min.js"`: requires the folder to be **named** `medisoft` (and is wrong even now) | `../js/jquery-3.6.0.min.js` | H |
| app/views/debt_status_notice.php:25, app/views/components/reference.php:88 | JS searches `location.pathname` for the segment `'medisoft'` to find the app root | `APP_BASE_PATH` emitted from PHP | H |
| app/views/components/insurance_modals_component.php:205-206 | default endpoint `"/app/api/insurance_eligibility.php"` (assumes the app is at the docroot) | `app_href(...)` | H |
| homex.php:57, homex_staging.php:67 | `$PHP_BASE` from `DOCUMENT_ROOT`, falling back to `SCRIPT_NAME` | `APP_BASE_PATH` | M (Alias) |
| cbhi/cbhi_role_guard.php:79 | `cbhi_module_url()` from `DOCUMENT_ROOT`, falling back to `'cbhi/'` (wrong from inside cbhi/) | `app_href('cbhi/...')` | M (Alias) |
| pricingx.php:405, journalx.php:206, journal/invoice_finder.php:218, journal/receiveduser_report.php:115 | `location.pathname.indexOf('/hie/') > -1 ? 'live:' : 'demo:'` picks the localStorage namespace | always `'live:'` (served by Medisoft PHP) | M (saved UI state lost on move) |
| fp/assets/js/api.js:25,34 | `/hie/` decides **live PHP backend vs static demo data** | `<meta name="medisoft-app" content="live">` in fp/index.html | **H** (FP module silently shows demo data after a move) |
| staging/assets/js/api.js:21, pharmacy/assets/js/api.js:21 | `/hie/` picks the storage namespace and the default mode | same meta/flag | M |
| scrape_login/rssb.js:621, rssb_test.js:630,658 (Node) | `http://localhost/hie/medisoft/scrape_login/...` | `MEDISOFT_URL` env, else derived from `__dirname` | H |
| app/api/patients/documentations/openapi.yaml:7 | `servers: - url: http://localhost/hie/medisoft` | relative `../../../..` (resolved against the spec URL) | L |
| reportz/{red,yellow}{,_full}_{index,script}.php | `http://localhost/rubungo/img/…`, `http://localhost/rugarama/img/…` (**other facilities' installs**) | `../img/…` (the icons must be copied into img/; they don't exist in this repo) | M |
| img/Powered by  Medisoft Ltd.htm:5 | `href="http://localhost/hie/medisoft/img/favicon.ico"` | `favicon.ico` | L (saved page) |

### 2.4 Configuration

| File | Value | Fix | Risk |
|---|---|---|---|
| .env:8 | `BASE_URL=/hie/medisoft/` (validated against DOCUMENT_ROOT; throws after a move) | auto-detected; line commented out (still honoured if set) | H |
| cashier/.env | `BASE_URL=/medisoftV2` (directory doesn't exist, so cashier invoice APIs throw **today**) | auto-detected; line commented out | H |
| .env.example | no base-URL documentation | documents optional `APP_URL`, `APP_BASE_PATH`, `APP_LOCAL_URL` | L |
| link_base_url.php | `BASE_URL_ONLINE = 'https://medisoft.rw/'` | **kept**: the central online server, not this install | n/a |

---

## 3. Redirect inventory

841 redirect statements in 393 files were extracted (`header('Location…')`, `location.href/replace/assign`, `window.location =`, meta refresh, `top/parent.location`).

| Class | Count (approx.) | Verdict |
|---|---|---|
| `header('Location: x.php…')` with a same-directory relative target (login.php, no.php, musa.php, step2.php, cbhi_verify.php, index.php…) | ~420 | **Safe**: resolved by the browser against the current URL |
| `header('Location: ../x.php…')` / `../../opd/opd-adult.php…` (redirectIfNotSame, complete_token, tools bootstrap) | ~60 | **Safe**: relative to the module folder |
| JS `location.href = 'x.php…'` / `'../x.php'` / `base_url + …` (BASE_URL is script-dir relative) | ~300 | **Safe** |
| `location.reload()` / self (`$_SERVER['REQUEST_URI']`, `PHP_SELF`) | ~40 | **Safe** |
| `<meta http-equiv="refresh" content="">` / `content="3"` / `"10"` | ~55 | **Safe**: auto-refresh of the same page, no URL |
| `rms/stock.php` → `../pharmacy/stock/index.php#Receive` (header and meta) | 2 | **Safe** |
| `cbhi/cbhi_access.php` → `$_GET['page']` / `cbhi_verify.php` | 1 | **Safe** (relative). Note: open redirect on `?page=`, pre-existing and not changed |
| `cbhi_role_guard.php` → `cbhi_module_url()` | 1 | **Location-dependent under an Alias** → fixed |
| `pharmacy/assets/js/app.js` → `window.LOGIN_URL` (`../../login.php`) | 3 | **Safe** |
| `reports/sections/auth.php` → `/hie/medisoft/login.php` | 1 | **Definitely location-dependent** → fixed |
| `reports/assets/js/dashboard.js` → `/hie/medisoft/login.php` | 2 | **Definitely location-dependent** → fixed |
| `home.php` form `action="/add-patient"`, `fetch('/fetch-patient')`; `app/views/new_cashier/dashboard.php` `fetch('/api/filter')`; `index.html` `action="/lonyo/contact.php"` | 6 | **Broken** (pre-existing): no such routes exist anywhere and there is no router. Not touched |

No `.htaccess` `RewriteRule`, `RewriteCond` or `RewriteBase` exists in the project.

---

## 4. URL/path inventory

| Mechanism | Used for | Status |
|---|---|---|
| Relative URLs in HTML/JS (`../app/api/x.php`, `api/x.php`) | the vast majority of links, forms, fetch/AJAX, assets | location-independent |
| `BASE_URL` (link_base_url.php, script dir) + `"../app/..."` | server-side self-calls, JS `base_url` | location-independent (web); CLI fixed |
| `window.base_url` emitted by PHP pages (`<?= BASE_URL ?>`) | registration.js, triage.js, transfert/js | location-independent |
| `__DIR__` / `dirname(__DIR__)` / `APP_ROOT` | includes, logs (`rhie-local/logs`), uploads, generated PDFs | location-independent |
| Bare relative include/file literals (`'../link.php'`) | ~1,850 includes | resolved against the executing script's directory, so they move with the project. **CWD-sensitive** under CLI or when a file is included from another folder. Not converted: in section files (e.g. `cpn/sections/*.php` doing `include '../link.php'`) the path is *intended* relative to the entry script, so a blind `__DIR__` rewrite would load the wrong file |
| `sys_get_temp_dir()` | pharmacy dashboard cache | location-independent |
| TCPDF `K_PATH_MAIN` / `K_PATH_IMAGES` | PDF generation | computed by tcpdf_autoconfig from `__DIR__`, location-independent |
| Hardcoded `/hie/medisoft/`, `localhost/...`, the `'medisoft'` segment, `/hie/` | see §2 | **fixed** |

---

## 5. Proposed architecture (implemented)

A single small file, **`config/app_paths.php`**, that every fix reuses. It's loaded by `link_base_url.php`, so the ~50 existing users of that file get it for free, and fixed files `require_once` it with a `__DIR__`-relative path.

| Name | Meaning | Example (today) |
|---|---|---|
| `APP_ROOT` | project **filesystem** root (realpath, no trailing slash). Same value the rhie files already define | `/opt/lampp/htdocs/hie/medisoft` |
| `APP_BASE_PATH` | project **URL path** (leading and trailing `/`) | `/hie/medisoft/` |
| `APP_URL` | absolute URL of the project as the client sees it | `http://192.168.1.100/hie/medisoft/` |
| `APP_LOCAL_URL` | loopback URL for server-to-self HTTP calls | `http://localhost/hie/medisoft/` |
| `app_path($rel)`, `app_href($rel)`, `app_url($rel)`, `app_local_url($rel)` | helpers | — |

Detection (web): `SCRIPT_FILENAME` relative to `APP_ROOT` is stripped from the end of `SCRIPT_NAME`. That gives the URL prefix of the project root, and works for any docroot, sub-folder, `Alias`, vhost or symlink. Falls back to `DOCUMENT_ROOT`.

Detection (CLI): there's no request, so the value comes from `APP_URL` / `APP_BASE_PATH` in the environment or `.env`. If neither is set, it uses the path under the nearest `htdocs`/`www`/`html`/`public_html` ancestor (heuristic) on `http://localhost`.

`BASE_URL` keeps its existing script-directory meaning. Redefining it would break the ~50 callers that do `BASE_URL . "../app/..."`.

For **static JS** files that cannot run PHP, URLs are resolved from the script's own URL (`document.currentScript.src`), which is independent of both the install folder and the page that loads the script.

---

## 6. Fixes applied

* **New:** `config/app_paths.php` (central root/URL detection). `link_base_url.php` loads it, and its CLI `BASE_URL` now uses it instead of `http://localhost/hie/medisoft/`.
* **config/db.php, cashier/config/db.php, invoices/config/db.php:** `BASE_URL` is auto-detected as the URL of the folder that holds the `.env` file. A `.env` value is still honoured, but only validated when it differs from the detected one. `BASE_URL` lines in `.env` and `cashier/.env` are commented out. `.env.example` documents `APP_URL`, `APP_BASE_PATH`, `APP_LOCAL_URL` and `MEDISOFT_API_URL`.
* **Every row in §2** was fixed as listed, except the systemd templates (see the row) and the items in §7.
* Line endings of every edited file were kept as they were at HEAD (CRLF stays CRLF).

## 7. Verification (second scan + runtime)

**Second full scan:** 7,302 files (everything except `.git` and vendored libraries).

* `/opt/lampp`, `/var/www`, `C:\xampp`, `hie/medisoft`, `/medisoft/`, `localhost/medisoft`, `localhost/hie` and `medisoftV2` remain **only** in:
  * documentation, comments and backups with non-PHP extensions
  * the systemd templates and installer `sed` token
  * TCPDF library comments/fallbacks
  * the default `php.exe` location in the `.bat` (overridable)
  * PHP warning text captured inside DB rows of `db/gisenyi_198.sql`
* No `include`/`require` or `__DIR__` path resolves outside the project. This was checked with a static resolver over every PHP file.

**Runtime differential test** (59 pages, APIs, assets, a PDF; harness files existed only in throw-away copies):

| Server | Code | Location |
|---|---|---|
| A | new | `/tmp/.../srvroot/clinicA/emr` served at **`/clinicA/emr/`**: no `htdocs`, `hie` or `medisoft` in the path or the URL |
| B | HEAD (baseline) | `/hie/medisoft/` |
| C | new | `/hie/medisoft/` |

Results:

* A and C matched on **every** page: status, redirect target, PHP errors and broken references.
* No old prefix appeared anywhere in A's output.
* B→C differences were all fixes taking effect: manager jQuery path, zakhealth endpoints, the cashier `/medisoftV2` exception, and the `fiche_display2` self-call.
* The original code served at a moved prefix still emitted `/hie/medisoft/login.php`, `/hie/medisoft/anc_worklist/`, `/hie/medisoft/app/api/plaintes/...`, `http://localhost/hie/medisoft/...` and `../medisoft/js/...`. The new code emitted the moved prefix for all of them.
* PDF generation through `register-pdf` TCPDF worked at the moved location: `K_PATH_MAIN` and `K_PATH_IMAGES` resolved inside the new folder.
* CLI: with `APP_URL` set, URLs are exact. Without it, the htdocs/www heuristic is used.

## 8. Remaining risks / not changed

* **link.php, link1.php, link2.php** (per-site, gitignored, not in the repo) could not be audited. If they hardcode a path or URL, it isn't covered here. Several pages fatal without `link1.php` in a fresh checkout.
* **TCPDF cache:** TCPDF deletes any image located under `K_PATH_CACHE` (= `upload_tmp_dir` or the system temp dir, e.g. `/opt/lampp/temp/`, `/tmp/`) after rendering. **Never install Medisoft inside PHP's temp/upload directory**, or project images get deleted. Observed in testing on scratch copies only.
* **CLI/cron:** in a non-standard layout (no `htdocs`/`www`/`html`/`public_html` ancestor, or a folder with such a name inside the path), set `APP_URL` in `.env` so batch scripts call the right URL.
* **Static FP module:** live vs demo is now marked by `<meta name="medisoft-app" content="live">` in `fp/index.html`. A demo copy made from this folder must have that tag removed.
* **reportz/*:** the tick/cross icons (`screenshot521/531/621/631/64.png`) never existed in this repo; they lived in other facilities' installs. They're now referenced from `img/` and must be copied there to appear.
* Pre-existing, not location-related, and not changed:
  * `home.php` and `app/views/new_cashier/dashboard.php` call routes that don't exist (`/add-patient`, `/api/filter`).
  * `cashier/.env` holds another site's DB settings (`remera`, empty root password).
  * `rhie-local/deploy/*.sh` have CRLF line endings and cannot run under bash.
  * `img/header.JPG` vs `header.jpg` case mismatch in `fiche_display2.php` (breaks on Linux only).
  * `cbhi/cbhi_access.php?page=` is an open redirect.
  * `.env` (with API keys) and `config/hie_link.php` (central DB password) are committed to git.
  * DB rows contain captured PHP warnings (`Undefined variable $encount_id in …/manage_consult.php`).
* **About 1,850 bare relative includes** (`'../link.php'`) resolve against the entry script's directory. They move with the project. They were deliberately not rewritten to `__DIR__`: many section files rely on entry-script-relative resolution.
