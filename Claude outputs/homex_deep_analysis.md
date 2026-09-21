# Deep Analysis — `homex.php` (Medisoft Reception)

**File:** `C:\xampp\htdocs\hie\medisoft\homex.php`
**URL:** `http://localhost/hie/medisoft/homex.php`
**Role:** The patient reception / "Register Patient" landing page — the front door of the reception workflow.
**Size:** ~15.8 KB · **DB:** MySQL `zaza_445` (XAMPP)
**Analysis date:** 2026-09-12

---

## 1. What this page is

`homex.php` is the **reception desk hub**. Despite the internal `$title = "Register Patient"`, it is a single page hosting **eight tabs**, each of which `include`s a separate view from the `app/` module:

| Tab | Include | Purpose |
|-----|---------|---------|
| Add New Patient | `app/views/forms/registration.php` | Register a brand-new patient + first service |
| Existing | `app/views/list_patients.php` | Find/reuse an existing patient |
| Get New Service | `app/views/new_service.php` | Open a new visit/service for a known patient |
| Insurance Tab | `renderInsuranceTab()` (component) | Eligibility check (CBHI / RAMA / MMI) + OTP |
| NCDS Patients | `app/views/ncds_patients.php` | Non-communicable disease patients |
| ANC Patients | `app/views/anc_patients.php` | Antenatal care patients |
| Triage | `app/views/triage.php` | Triage queue (with a live "pending" badge) |
| Update UPID | `kosora/update-existing_patient.php` | Assign/repair the Unique Patient ID |

The page is essentially a **thin shell** — almost all real logic lives in the `app/` MVC layer it pulls in. Understanding `homex.php` means understanding its boot sequence and its dependency graph more than the file's own ~430 lines.

---

## 2. Boot sequence (top of the file, in order)

1. `error_reporting(1 | 0)` → evaluates to `error_reporting(1)` = **E_ERROR only**. Warnings and notices are silently hidden. (This appears at the top of nearly every file in the codebase.)
2. `session_start()` (guarded).
3. `cbhi/cbhi_role_guard.php` → `cbhi_restrict_medisoft_access()` — **role guard**: if the logged-in user is a *CBHI Officer*, they are redirected out of Medisoft into the CBHI dashboard.
4. Includes: `app/views/layouts/header.php` (the full `<head>` + CSS/JS), `link.php` (DB), `encounters/hie_credential.php`, `app/api/get_one_client_info.php` (function library).
5. **Auth gate:** `if (empty($_SESSION['name'])) → redirect to login.php`.
6. `stock_inventory.php` — a **monthly stock-snapshot batch job** that runs inline on page load (see §5).
7. **Session timeout:** 15 minutes idle (`$idletime = 900`) → `logout.php`.
8. Reference queries: `insurances`, `services`, `sectors_client` (stations), `address.fosaid` (the facility ID), `getOffline()` (an offline/online flag stored in `address`).
9. Insurance UI components loaded.
10. Builds `$PHP_BASE`, `$ORIGIN`, `$RHIP_ORIGIN` and exposes a JS **`window.API`** map of endpoint URLs (RSSB/MMI lookups, NIDA lookups, services, eligibility). This is a clean, centralized pattern.

The HTML then renders: the site chrome (`createHeaderHome()` from `php/header.php`), an inline **"Kwivuza" login form** (see §4), the eight tabs, and the insurance modals (moved to `<body>` via JS to fix Bootstrap modal centering).

---

## 3. Architecture & how it fits the wider system

The codebase is a **transitional refactor**: a large legacy flat root (~300 loose PHP files at `medisoft/`) plus a newer, reasonably organized MVC layer under `app/` (`api/`, `controllers/`, `models/`, `views/`). `homex.php` lives in the old root but consumes almost entirely from the new `app/` layer — so it is one of the more "modern" entry points.

**External integrations wired into this page:**
- **NIDA** — Rwanda national ID lookup (`nida_lookup.php`, `nida_by_nid.php`).
- **Insurance** — RSSB / RAMA / CBHI / MMI eligibility + OTP verification.
- **UPID** — Unique Patient ID generation/repair.
- **RHIE / FHIR** — Rwanda Health Information Exchange (`app/rhie/`, `RHIP_ORIGIN`).
- **OpenMRS** — a full parallel integration under `app/api/OpenMRS/`.
- **scrape_login** — a scraper that logs into an external portal and caches `familyInfo.json` (the "Kwivuza" form).

**Data model** (inferred from the joins in `get_one_client_info.php`):
`clientts` (visits) ↔ `patients` (demographics) ↔ `insurances`, `services`, `upid_patients`, `ncds`, `lab_results`, `orders`, `dettes2` (debts), `diag_client`, `anc_discharge`, and the Rwanda admin hierarchy `districts_client / sectors_client / cells_client / villages`. Facility config (incl. `fosaid` and the `offline` flag) lives in a single-row `address` table.

---

## 4. Notable behaviors & quirks

- **The inline "Kwivuza" login form** (lines 235–245) sits on a page you must already be logged in to reach. Its `onsubmit="senddata(event); alert('You are logged in..!')"` fires the "You are logged in" alert **unconditionally**, before any result is known — so it will claim success even on failure. This is the scraper login (external insurance/member portal), not the app's own auth. Confusing UX and a misleading message.
- **Two different "am I logged in?" keys.** `homex.php` gates on `$_SESSION['name']`, but the CBHI guard gates on `$_SESSION['valid_user']`. The role guard also runs *before* the `name` check, so session state that has a role but no `name` behaves inconsistently.
- **`encounters/hie_credential.php` is effectively dead code** — it does `require config/hie.php` then writes three no-op statements (`$hie_url;` etc.) that assign nothing.
- **`getOffline()` naming is inverted** — the variable is called `$online` but holds the `offline` column. Easy to misread.
- **Internet-dependent for an "offline"-aware system.** Bootstrap, jQuery, DataTables, SweetAlert2 and FontAwesome all load from CDNs. If the facility is genuinely offline (which the `offline` flag implies is a real state), the page's styling/JS breaks.
- **Backup-file clutter.** `homex copy.php`, `homex_1.php`, `Orders copy.php`, `save_input_vitals copy 2.php`, etc. exist alongside the live files — real risk of editing the wrong file.

---

## 5. Issues found (ranked)

### 🔴 Critical

1. **`PatientController.php` has no authentication.** The registration form posts directly to `app/controllers/PatientController.php`, which immediately constructs the controller and inserts a patient **with no session/role check at all**. Anyone who can reach the URL can create patient records (and it runs with `display_errors` on + `error_reporting(E_ALL)`, so DB errors leak back in the JSON). The auth gate on `homex.php` does **not** protect the endpoint the page submits to.

2. **Hardcoded DB credentials, duplicated everywhere.** `link.php` and `link2.php` both hardcode `root` / `raymond1` / `zaza_445`. `link2.php` alone declares **five** connection variants (`$link`, `DBController`, `Databasee`, `DBConnection`, `Database`) each repeating the same password. A `.env` file exists but these files don't use it. With `.git` present, the password is almost certainly in version history. Rotate it and move to `.env`/`getenv()`.

3. **SQL injection in the shared function library** (`get_one_client_info.php`, `stock_inventory.php`). Inconsistent: some functions correctly use `intval()`/prepared statements, but others interpolate directly —
   - `not_completed()` and `getLabResultsCount()` inject `$service_id` and `$date` raw.
   - `patient_dette()` injects `$date1` and `$code` raw.
   - `getClientPlaint()` interpolates `$table`, `$column`, `$id` (identifier names) into the query — `mysqli_real_escape_string` does **not** make identifiers safe.
   - `stock_inventory.php` interpolates `$bchn`, `$exdt`, `$usr`, `$balan` into an INSERT.

### 🟠 High

4. **Batch logic runs inside a UI page load.** `stock_inventory.php` executes a full "insert last-month inventory snapshot for every product" loop **on every reception page hit on the 3rd of the month**. This is slow, racy (two receptionists loading the page = double work), and duplicates what `app/batch/` is for. Its `$user = $use_id` line references an undefined variable (dead/latent bug). Move it to a scheduled task / cron.

5. **`getClientInfo()` lookup is likely broken.** It binds `":code"` to `"$code%"` but compares with `WHERE p.patient_id = :code` (equality, not `LIKE`). An `=` against a value ending in `%` will essentially never match. Either the `%` is leftover from a `LIKE` version or the comparison operator is wrong.

### 🟡 Medium

6. **`error_reporting(1|0)` masks bugs.** Hiding all warnings/notices hides exactly the undefined-index / undefined-variable problems this code has (e.g. `$use_id`, `$post['dob_*']`). Turn full reporting on in dev; log (don't display) in prod.
7. **Raw echo of `$error`** (`<?= $error ?>`, line 399) is an XSS pattern waiting for input; currently defused only because `$error` is forced to `''`.
8. **Tight coupling via globals.** Included views silently depend on `$link`, `$section`, `$stations`, `$users` existing in the parent scope. Fragile to reuse/refactor.
9. **`sectors_client` is overloaded** — used both as the geographic sector hierarchy *and* as the "Police Station" dropdown for prisoner patients.

---

## 6. What's done well

- The `window.API` endpoint map and the robust BASE-URL derivation are a clean way to avoid hardcoded paths across environments (and `link_base_url.php` even handles CLI vs web).
- The Triage pending-badge script is genuinely well engineered and well commented — it reuses the same `triage_status.php` "not Completed" rule as the queue itself so the badge can't drift, and always reports *today*.
- The move toward an `app/` MVC layer (controllers/models/views/api) is the right direction; the newer files (e.g. `PatientController` request handling, the eligibility/OTP flow) are markedly cleaner than the legacy root.
- `PatientController` normalizes input sensibly (title-casing names, casting IDs to `int`, JSON-or-form body handling).

---

## 7. Recommended next steps (priority order)

1. **Add an auth/role guard to every `app/controllers/*` and `app/api/*` endpoint** (a shared `require_auth.php` bootstrap). The page gate is not enough.
2. **Rotate the DB password**, consolidate to one connection helper reading from `.env`, and confirm the old password is scrubbed from git history.
3. **Parameterize the remaining raw queries** in `get_one_client_info.php` and `stock_inventory.php`; whitelist identifiers in `getClientPlaint()`.
4. **Move `stock_inventory.php` out of the page** into a scheduled job under `app/batch/`.
5. **Fix `getClientInfo()`** (`LIKE` vs `=` / the stray `%`).
6. **Decide on one login-state key** (`name` vs `valid_user`) and one guard ordering.
7. Clean up `*copy*.php` / `*_1.php` backups; turn on full error reporting in dev.

---

*Files reviewed at source level: `homex.php`, `link.php`, `link2.php`, `link_base_url.php`, `cbhi/cbhi_role_guard.php`, `encounters/hie_credential.php`, `stock_inventory.php`, `php/header.php` (skim), `app/views/layouts/header.php`, `app/api/get_one_client_info.php`, `app/views/components/insurance_component.php`, `app/views/forms/registration.php`, `app/controllers/PatientController.php`, plus a full recursive map of `app/`.*
