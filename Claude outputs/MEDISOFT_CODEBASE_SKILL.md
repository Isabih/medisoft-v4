---
name: medisoft-codebase
description: >
  Complete onboarding reference for the Medisoft Hospital Information System
  (Dynasoft's EMR). Load this before working on any part of Medisoft — codebase
  navigation, database, backend, frontend, module conventions, HIE/RHIE
  integration, and deployment. Written so a fresh session or a new developer can
  understand the whole system fast.
version: 1.1
last_reviewed: 2026-09-23
owner: Dynasoft Ltd. (Festus)
---

# Medisoft HIS — Full Codebase & Systems Guide

> **What this is.** A single reference that explains Medisoft end to end: how it's
> laid out, how it runs, how the database is shaped, how a module is built, how the
> national health-exchange (RHIE) integration works, and the conventions to follow.
> It is written for two readers at once — a new developer joining the project, and a
> fresh AI session that needs to get productive without re-reading 300 files.
>
> **How to use it.** Read section 2 (Orientation) and section 9 (Anatomy of a
> module) first — they carry 80% of what you need to make a safe change. Everything
> else is reference you dip into. The **Key file index** at the end is the fastest
> way to jump to real code.

---

## 1. Golden rules (read before touching anything)

1. **The codebase is mid-migration.** Three eras of code coexist (legacy flat PHP →
   the `app/` "light MVC" layer → the newest per-module conventions). Match the era
   of the file you're editing; don't rewrite the whole thing. When building
   something new, follow the **laboratory module** — it's the most modern reference.
2. **UI-only means UI-only.** Redesign work (HEARTS360-style refreshes, etc.) must
   not change backend behaviour, table structure, or saved data. Keep the same
   endpoints, parameters, and DB writes.
3. **Go step by step (molo molo).** One module / one page / one step at a time.
   Deliver, confirm, then continue. This is a live product used in real health
   centres — regressions have clinical and billing consequences.
4. **Never commit or paste real credentials.** Several files hard-code live DB and
   HIE passwords (see §6). Refer to them by location, never reproduce the values.
5. **Foreign keys are (mostly) not enforced.** Relationships are join keys by
   convention, not DB constraints. Deleting or renaming a row can silently orphan
   data. Use the soft-delete columns (`deleted` / `deleted_at`) that already exist.
6. **`client_id` is the hub.** Almost every clinical and billing table joins on it.
   Understand the dual patient model (§8) before writing patient queries.

---

## 2. Orientation — what Medisoft is

Medisoft is a **modular Hospital Information System** (HIS/EMR) for Rwandan health
centres and district hospitals. It covers the full facility workflow: patient
registration, OPD/ANC/maternity/NCD consultations, laboratory, pharmacy & stock,
billing/cashier & insurance, reporting, and integration with the **Rwanda Health
Information Exchange (RHIE)**.

| Aspect | Detail |
|--------|--------|
| **Language** | PHP (procedural + a light home-grown MVC layer) |
| **Database** | MySQL / MariaDB (MySQL 8 in dev) |
| **Server (dev)** | XAMPP on Windows — `C:\xampp\htdocs\hie\medisoft` (Esther's checkout: `C:\xampp\htdocs\rhie-medisoft-v-2026`, URL `http://localhost/rhie-medisoft-v-2026/`) |
| **Server (prod)** | LAMP / XAMPP on Linux — `/var/www/hie/medisoft` or `/opt/lampp/htdocs/hie/medisoft` |
| **Front-end** | Bootstrap (3, 4 and 5 in different eras), jQuery, DataTables, Tom Select, SweetAlert, Font Awesome |
| **PDF/Excel** | TCPDF, mPDF, dompdf, PhpSpreadsheet (via Composer `vendor/`), plus client-side jsPDF |
| **Timezone** | `Africa/Kigali`, set in the DB include files |
| **Local dev URL** | `http://localhost/hie/medisoft/<module>/<file>.php?service=<id>&client_id=<code>&date=<YYYY-MM-DD>` |

**Sibling folders under `C:\xampp\htdocs\hie\`:**

- `medisoft/` — the product (this guide).
- `hearts360/` — the HEARTS360 NCD dashboard; the **visual/UX reference** for module
  redesigns (also runs locally at `http://localhost/hie/hearts360/`).
- `medisoft - Copy/` — a backup copy. Ignore it for development.

---

## 3. Repository layout

Medisoft is a **flat `htdocs` project**: hundreds of loose `.php` files sit directly
in the module root, with module folders alongside. Expect heavy use of variant
suffixes — `x`, `1`, `2`, `copy`, `-old`, `.bak`, dated `.bak` files
(`*.2026-09-13.bak`). These are hand-versioned snapshots, **not** part of a clean
build. The live file is usually the one without the suffix (or the `x` variant that
login/menus actually link to — verify by following the link, don't guess).

### Top-level areas that matter

| Path | What it is |
|------|-----------|
| `index.php` (119 KB), `homex.php`, `applicationsx.php`, `dashboard.php` | Main entry / menu / role landing pages |
| `login.php`, `authentificating.php`, `logout.php` | Auth flow |
| `head.php`, `navbar.php`, `foot.php` | Legacy shared layout partials |
| `link.php`, `link1.php`, `link2.php`, `link_base_url.php` | DB connection + base-URL includes (the "module runtime") |
| `config/` | Newer config: `.env` loader, auth guard, DB/central selectors, HIE creds |
| `app/` | The "light MVC" layer (controllers, models, api, views, batch) |
| `Controllers/` | The **oldest** MVC attempt (Client/Acts/Orders classes) |
| `common/` | Shared helpers (`db.php`, `guard.php`, `helpers.php`) |
| `api/`, `APIs/`, `app/api/`, `endpoint/` | REST-ish PHP endpoints (several eras) |
| `db/` | SQL schema dumps + `migrations/` |
| `docs/` | **Excellent** operator/dev docs (RHIE, UPID, transfers, users) — read these |
| `rhie/`, `rhie-local/`, `app/batch/` | Three generations of the HIE upload pipeline (§12) |
| `tools/` | UPID collection tools |
| `transfert/` | Referral / inter-facility transfer module |
| `vendor/` | Composer dependencies |

### Clinical / functional module folders (one folder per service)

`opd/`, `pcmi/`, `anc/`, `anc1/`, `anc_worklist/`, `maternity/`, `maternity1/`,
`cpn/`, `ncds/`, `laboratory/` (+ `labo/`, `examin/`), `pharmacy/`, `vitals/`,
`vitals2/`, `consultation/`, `care/` (shared consultation partials), `cashier/`,
`cashiers/`, `caisse/`, `tarification/`, `tarif/`, `invoices/`, `insurances/`,
`admin/`, `reports/`, `reportz/`, `reports_med/`, `hmis/`, `RHI/`, `kwivuza/`
(RSSB), `cbhi/`, `search/`, `settings/`.

> Rule of thumb: a module lives in `medisoft/<module>/`, and its entry page is
> `<module>.php` or `<role>-consult.php`.

---

## 4. How to run it

1. Start **Apache** and **MySQL** in XAMPP.
2. Ensure a facility database exists and is imported (dev default DB name is set in
   `link.php` / `link2.php`; see §6). Schema dumps live in `db/` (e.g.
   `db/gisenyi_198.sql` is a full facility DB).
3. Open `http://localhost/hie/medisoft/` and log in.
4. **Login routing by role** (`authentificating.php`): the role string is
   `users.post`, and the landing page depends on it:

| `post` (role) | Lands on |
|---------------|----------|
| `admin` | `homex.php` |
| `titulaire` | `dashboard.php` |
| `pharmacist` | `pharmacy/dispense/index.php` |
| `laboratin` | `laboratory/laboratory.php` |
| `doctor`, `nurse`, `midwife`, `dentist`, `manager` | `applicationsx.php` |
| `Verification` | `applications-fichex.php` |
| `babyl` | `homeb.php` |
| others / default | `homex.php` |

Passwords are hashed with **MD5** (`WHERE username=? AND password=md5(?)`). Session
idle timeout is **900 seconds** (15 min), enforced in `head.php` and most module
entry pages.

---

## 5. Architecture — the three eras

Understanding "which era am I in?" is the single most useful mental model.

### Era 1 — Legacy flat procedural (oldest, largest)
- Loose `.php` files in the root and older module folders.
- Uses the global **mysqli** handle `$link` from `link.php`.
- SQL is **string-interpolated** (`"... WHERE fullname='$usr'"`), guarded at best by
  `mysqli_real_escape_string` / `(int)` casts. **SQL-injection-prone; handle with care.**
- Layout via `head.php` + `navbar.php` + `foot.php` (Bootstrap 3).
- Example: `authentificating.php`, `pcmi/php/fun-pcmi.php`, `api/dental_api.php`.

### Era 2 — `app/` light MVC (transitional)
- `app/controllers/`, `app/models/`, `app/views/`, `app/api/`, `app/batch/`.
- Connection via the `Database` class in root `link2.php`: `(new Database())->connect()`
  returns a **PDO** handle.
- **Prepared statements** throughout models; JSON responses shaped as
  `{ status: "success"|"error", message|data: ... }`.
- Reference: `app/controllers/PatientController.php` + `app/models/Patient.php`
  (clean pattern), `app/api/get_client_by_nida.php` (flat endpoint pattern).
- Routing is **not** centralized — each endpoint file is its own entry point that
  self-instantiates and calls `handleRequest()`.

### Era 3 — Modern per-module conventions (newest, follow this)
- Self-contained module folders with `assets/` (componentised CSS + JS controller),
  reusable auth guards, typed request handling, per-field AJAX autosave, and
  numbered SQL migrations under the module's own `db/`.
- Reference: the **laboratory** module (`laboratory/laboratory.php`, `process.php`,
  `php/lab_auth.php`, `sections/lab_shell.php`, `assets/`, `db/`).
- Shared consultation chrome is being consolidated under `care/sections/` and
  `care/api/`, with old files reduced to thin `require` shims.

**Deprecation discipline (a genuine positive):** superseded code is marked loudly,
not deleted — e.g. `app/api/submit_triage.php` returns HTTP 410 pointing to
`save_vitals.php`; `app/batch/batch_master.php` and `EncounterController.php` carry
`@deprecated` docblocks steering to `rhie-local/`. Trust those pointers.

---

## 6. Configuration & database connections

There are **many** connection files because of the era mix and a multi-tenant model.
Know which one a page uses before you change credentials or queries.

### The "module runtime" includes (root)

| File | Provides |
|------|----------|
| `link_base_url.php` | `BASE_URL` (and `BASE_URL_ONLINE`) by sniffing http/https + script dir; CLI fallback `http://localhost/hie/medisoft/`. Include **first** on any page that builds URLs/API paths. |
| `link.php` | Opens **both** a PDO (`$dbh`) and a mysqli (`$link`) handle to the same DB; sets Africa/Kigali TZ. Most legacy pages use `$link`. |
| `link1.php` | A second mysqli handle (`$con`) for older search/db-controller code. |
| `link2.php` | The "kitchen sink": `require vendor/autoload.php` + a mysqli `$link` + connection **classes** (`DBController`, `Databasee` (PDO), `DBConnection` (mysqli singleton), `Database` (PDO), `OnlineDatabase` (PDO)). Newer endpoints use these classes. |

> Credentials (host, user, password, active DB name) are **hard-coded** in
> `link.php` / `link2.php` and switched via commented `define()`s. Do not reproduce
> them. `link.php`, `link1.php`, `link2.php`, `link_online.php`,
> `database_config.php`, `save_database.php`, `database_selector.php` are
> **git-ignored** — they're environment-specific and stay on each machine.

### The `config/` folder (newer)

| File | Role |
|------|------|
| `config/db.php` | Loads `.env` (no external dep) into `getenv()`, validates `BASE_URL`, creates a PDO `$pdo` (prepared-statement, exception mode). The modern connection path. |
| `config/checkAuth.php` | `checkAuthorization(array $allowedRoles)` — session + role gate; redirects to `login.php` / `403.php`. |
| `config/hie.php` | HIE base URL + username/password, switched by a `$production` flag (test vs `devhie.moh.gov.rw`). **Contains live creds.** |
| `config/hie_link.php` | **Central multi-tenant layer.** `getCentralPDOConnection()` → central DB `medisoft_hie` on a remote host; `getAllFacilities()` / `getFacilityPDOConnection($id)` read the `health_facilities` table (each facility's own DB name + creds). |
| `config/database_selector.php` + `save_database.php` | A "Database Manager" UI to switch the active facility DB (reads `database_config.php`). |

### `.env` (root) and RHIE env

The root `.env` / `.env.example` and `rhie-local`'s `/etc/rhie/rhie.env` hold flags
like DB host/name/user, `BASE_URL`, and RHIE service tuning
(`RHIE_PROCESSING_START_DATE`, sync intervals, batch sizes, retries). The RHIE
processing baseline date is important: **all generation/upload batches only process
records on or after `RHIE_PROCESSING_START_DATE`.**

### Multi-database model (critical concept)

| Layer | Role | Where |
|-------|------|-------|
| **Local facility DB** | Where clinicians record everything (patients, orders, labs…) | Facility PC / XAMPP |
| **Online facility DB** | Server-side mirror of local, via backup/sync; read by RHIE batches | Server |
| **Central `medisoft_hie`** | Registry of all facilities (`health_facilities`) **and** all HIE integration state | Remote MySQL host |

Each health centre has its **own database** (e.g. `gisenyi_198`,
`kinyinya_25_new`, `Bumbogo_552_new` — note the capital B). The central DB lists them
and their credentials. This is why so many scripts loop "per facility DB".

---

## 7. Authentication & roles

- **Session-based.** Login (`authentificating.php`) verifies against `users`
  (MD5 password), then sets `$_SESSION`: `user_id`, `valid_user` (username), `name`
  (fullname), `post` (role), `levels`, and `percentage` (default insurance co-pay,
  read from `address`).
- **Guards, three styles (era-dependent):**
  - Modern shared gate: `api_auth_guard.php` (root) — returns `401` JSON unless
    `$_SESSION['valid_user']` is set. Per-module variants exist, e.g.
    `laboratory/php/lab_auth.php`.
  - Role gate: `config/checkAuth.php`'s `checkAuthorization([...roles])`.
  - Inline legacy: `if (!$_SESSION['valid_user']) { header("Location: ../login.php"); exit; }`
    at the top of a page, plus an idle-timeout check.
- **Adoption is partial** — some endpoints check `$_SESSION` inline, some use the
  shared guard, and some (older `app/api/*`) do no auth check. When adding an
  endpoint, **always guard it** (use `lab_auth.php` as the model).
- **Roles** (`users.post`): `admin`, `titulaire`, `nurse`, `doctor`, `midwife`,
  `laboratin`, `pharmacist`, accountant/`caissiere`, `manager`, `reception`,
  `dentist`, `Verification`, `babyl`.
- **`usercontrolx.php`** is the modern user-management panel (Bootstrap 5, RHIE staff
  profile fields). Access limited to `admin` / `titulaire` / `accountant`. It
  supersedes `adduser.php` / `usermanagerx.php` / `tabs-userx.php` (kept for BC).
  `veraccess.php` is a separate password gate for insurance-verification screens.

---

## 8. Database & data model

Schema lives in **`db/gisenyi_198.sql`** (full facility dump, ~150 tables — the
authoritative structure), **`db/migrations/*.sql`** (incremental ALTERs), and the
self-contained **`anc_worklist/db/schema.sql`** (the ANC module, properly normalized
with real FKs). `describe_tables.php` inspects `patients` + `upid_patients`.

**Key facts:**
- Main HIS DB tables are mostly InnoDB/latin1 **without declared foreign keys** —
  relationships are join keys by convention.
- The acting user is usually stored as a free-text `user` string or numeric
  `user`/`user_id` — a soft link to `users`.
- Most clinical/billing tables carry a `rhie_status` int and soft-delete columns.

### Dual patient model (understand this first)

There are **two parallel patient registries**, joined by `client_id`:

| Registry | Key | Nature |
|----------|-----|--------|
| **`clients`** | `client_id` | **Legacy master** patient/visit registry. Free-text demographics + insurance card fields (`nida`, `insurance`, `num_affiliation`, `categorie`, `famille`, `chef`, `beneficiary`, `age`, `sex`, `tel`, text district/sector/cellule/village). **`client_id` is the hub key used by nearly every clinical/billing table.** |
| **`patients`** | `patient_id` | **Newer structured** registry with a `client_id` back-reference, integer-coded location, split `family_name`/`given_name`, `insurance_id`, and HIE columns (`rhie_status`, `uploaded`). This is the HIE-facing identity table. |

### Table map by domain

**Identity / users / config:** `users` (staff, MD5 password, RHIE profile cols
`license_number`/`qualification_code`/`specialty_code`/`email`/`gender`),
`veraccess`, `signatures`, `settings`, `settings_list`, `system_info`, `address`
(this facility's identity: province/district/hospital/hc, **`fosaid`** national
facility ID, `percentage` co-pay, `offline` flag).

**Patient / clinical (keyed by `client_id`):** `clients`, `patients`, `diag_client`
(per-visit diagnoses; `diag_id`→`diags`/`diagnostic`, `service`→`services`),
`lab_results` (`exam_id`→`acts`), `posologies` (prescriptions; `prod_id`→`products`,
`order_id`→`orders`), `hospitals` (admissions), `plaintes` (complaints),
`vital`/`vital_sign`, `progress_note`, `doctors_notes`, and register/specialty
tables (`maternity`, `newborn_details`, `postnatal`, `pregnancy_history`,
`gynecology`, `cpns`, `ncds`, `pcm` (PCIME), `evaluations`(+`_red`/`_yellow`)).
Newer in-DB ANC tables (`anc_consultation`, `anc_vitals`, `anc_lab_orders`, …) are
keyed by `patient_id`.

**Billing / insurance / pharmacy:**
- `orders` — **the central billing/service-line table**. One row per billed item:
  `order_id`, `client_id`, `item`, `type` (act/med/consumable), `quantity`, `unityp`
  (unit price), `service`, `total`, `insured`, `mutuel`, voucher fields,
  `verified`/`verifier`/`checked`, `done`, `printed`, `rhie_status`, `discharge`
  (1=pharmacy, 2=labo). Most money flows hang off `order_id`.
- `receipts` (`order_id`, IremboPay `irembo_invoice`/`irembo_status`),
  `verification` (+ `cbhi_verification_*`), `insurances`, `insurance_patients`,
  `cbhi` + `rssb` (external member registries), `indigents`, `dettes` (debts),
  `facture`, `vouchers`, `revenues`.
- Pharmacy/stock: `products` (drug/consumable catalogue), `stock` (movement ledger),
  `consommables`/`stock_consum`, `perte`/`perte_consum` (losses), `req`/`cons_req`
  (requisitions), `inventaire`. `acts` is the tariff/act catalogue (RHIC/ICHI codes).

**HIE / RHIE staging:** `encounter_main` (visit/transfer encounters; `encount_id`
UUID, `type`, `upid`, `client_id`, `rhie_status`), `encounter_patients`
(polymorphic child/observation encounters via `source_table`+`source_id`),
`upids` / `upid_patients` (map `client_id`/`patient_id` → national **UPID** +
document type/number + status), `rhie_upload_queue` (retry queue with backoff),
`referral` (+ `referral_feedback`, `referral_feedback_treatment`),
`reference_hospital`, `reference_reasons`, `messages` (internal user messaging).

**Reference / geography (national code tables):** `province`, `district`, `sector`,
`cells`, `villages` (hierarchical by code — `patients` stores codes, `clients`
stores text), `services` (clinical-service/department lookup — the numeric service
IDs), `facilities`/`facility`.

### Relationship cheat-sheet (unenforced join keys)

```
clients.client_id  ← diag_client, orders, lab_results, referral, receipts,
                      verification, hospitals, posologies, encounter_main,
                      upids, patients.client_id
orders.order_id    ← receipts.order_id, verification.orders_id,
                      posologies.order_id, hospitals.order_id
products.prod_id   ← orders(item), posologies.prod_id, stock.prod_id, req.prod_id
services.id        ← orders.service, diag_client.service, lab_results.service
insurances.id      ← patients.insurance_id, insurance_patients.insu_id
referral.id        ← referral_feedback.referral_id, rhie_upload_queue.referral_id,
                      encounter_patients(source_table='referral').source_id
geography          province → district → sector → cells → villages (by code)
```

### `rhie_status` convention (varies slightly per table)

| Value | Meaning |
|-------|---------|
| 0 | Old / not processed |
| 1 | Uploaded to HIE (or generated) |
| 2 | Ready to upload / staged |
| 3 | Error |

> **Important:** After the "central registry" refactor (§12), clinical-table
> `rhie_status` columns are **no longer the source of truth** — HIE state lives in
> the central `medisoft_hie` DB. Treat those columns as legacy/back-compat.

---

## 9. Anatomy of a module (the pattern to follow)

This is the most important section for day-to-day work. A Medisoft module is a
folder `medisoft/<module>/` whose **entry page** does the following, in order:

1. `session_start()`.
2. Auth guard: `if (!$_SESSION['valid_user']) { header("Location: ../login.php"); exit; }`
   (often plus a 900s idle-timeout check → `../logout.php`).
3. Include the runtime: `../link_base_url.php` **first**, then `../link.php`
   (+ `../link1.php` / `../link2.php` as needed).
4. Read context from the query string:
   `?service=<numeric id>&client_id=<code>&date=<YYYY-MM-DD>`
   (laboratory uses `code` instead of `client_id`). **Cast every value immediately**
   (`(int)`, `trim`, a `lab_date()`-style normalizer) before using it in SQL or markup.
5. Look up the patient — current convention is a **cURL call to a shared API**
   (`../app/api/all_patients.php?code=` or `get_one_client_info.php`) rendered by a
   `sections/patient.php` partial.
6. Render chrome via shared partials: `sections/navbar.php`,
   `sections/sidenav.php`/`sidebar.php`, or a shell-function file (laboratory's
   `sections/lab_shell.php`), increasingly consolidated under `care/sections/`.
7. Render the clinical form.

**Data entry = per-field AJAX autosave, not one big form POST.** Form controls carry
`onchange="checkthis(...)"` / `onclick` (or the module's JS controller) that fire
small requests to a **save endpoint**. Save endpoints:
- live in the module folder (`process.php`, `pcmdata.php`, `search/addLaboratory.php`)
  or under shared `../app/api/...` / `../Controllers/...`;
- must **guard the session first** (return `401` JSON if not logged in — see
  `laboratory/php/lab_auth.php`), reject wrong HTTP methods (`405`), type/validate
  inputs, and **write with prepared statements**;
- respond with a JSON envelope `{status, code, message}` or a short plain-text token
  (`"Added"`, `"Record updated successfully"`).

**Assets** are module-local under `assets/` (or `js/` + `css/`), loaded with a `?v=`
cache-buster. PDF generation, where present, is client-side via bundled jsPDF
(`assets/js/vendor/jspdf*`), backed by Composer's `vendor/autoload.php` (pulled in
through `link2.php`).

**Service identity is a shared numeric vocabulary** that appears in the URL, in
`settings`, in `orders.service`, and in JS route tables:

| service | Module |
|---------|--------|
| 1 | OPD |
| 2 | CPN (ANC) |
| 7 | PCIME |
| 10 | NCDs |
| 22 | Laboratory |
| … | (others in `services` table) |

### Worked examples

- **Laboratory (`laboratory/`) — the modern reference.** `laboratory.php` guards,
  includes runtime, casts `code/date/service/insu`, renders through `lab_shell_*()`
  helpers, lists exams via `php/manage_laboratory.php::examin()`, gates result entry
  with `php/laboratory_payment_guard.php` (PRIVE patients must have paid). Results
  save one at a time to **`process.php`** (auth + `405` guard + typed inputs +
  prepared-statement `lab_run()` wrapper into `lab_results`, with an NCD side-effect
  into `ncds`). New exams → `search/addLaboratory.php` (resolves tariff by insurance,
  inserts into `orders`). Reporting under `reporting/` with its own `db/` migrations.
- **Vitals / triage (`vitals/triage-consult.php`).** Maps `?service=` to a
  consultation label, renders Bootstrap tabs (Vital Signs / Medical Interview) with
  `sections/sidenav.php` as the patient queue. All saves are AJAX from `js/triage.js`
  to shared endpoints under `../app/api/opd/` (`save_input_vitals.php`,
  `get_patient_vitals.php`, …). A second, independent JSON+Basic-auth API
  (`vital_sign_insert.php`, `OnlineDatabase` PDO) syncs to an external "ZakHealth"
  online system.
- **PCIME (`pcmi/pcmi.php`, service 7)** — largest file (~230 KB). Guards + idle
  check, reads `client_id`/`service`/`date`, fetches client via
  `../app/api/get_one_client_info.php`, then **redirects by age group**: Adult →
  `../opd/opd-adult.php`, Yellow → `pcmi-yellow.php`, Red → `pcmi-red.php`. Uses the
  shared `care/` package for chrome; indicator grid in `php/fun-pcmi.php` (legacy
  interpolated mysqli, pre-filled from `evaluations_old`); each field autosaves via
  `checkthis()` → `pcmdata.php`.
- **OPD (`opd/opd-adult.php`)** — the reference consultation module that PCIME/CPN/
  NCDs/maternity are variations of. Same skeleton; helpers in `php/fun-opd.php`
  (`was_here()`, `input_box()`, `plaintes()`, `doctor()`).

---

## 10. Coding conventions

- **Naming:** Classes/controllers/models are PascalCase (`PatientController.php`);
  flat endpoints and views are snake_case (`get_client_by_nida.php`). Identifiers mix
  **English, French, and Kinyarwanda** (`cellule`, `beneficiaire`, `perte`,
  `kwivuza`, `plaintes`). Variant suffixes (`x`, `1`, `2`, `copy`, `.bak`) signal
  hand-versioning — follow the link/menu to find the live file.
- **DB access:** No shared connection service — each file re-includes a `link*.php`
  and gets its own handle. New code uses prepared statements (PDO via the `Database`
  class, or mysqli-prepared via a small wrapper like laboratory's `lab_run()`). Old
  code uses interpolated mysqli on the global `$link`.
- **Responses:** JSON APIs → `{ status, message|data }` with
  `Content-Type: application/json`; HTTP status codes used correctly in newer/shared
  code (401 auth, 405 method, 410 deprecated, 400/404 validation).
- **Error handling:** MVC code uses try/catch + `rollBack()`; some over-shares SQL in
  error messages (tighten this in new code). Legacy code `die()`s. `display_errors` /
  `error_reporting` are toggled inconsistently.
- **When you add code:** follow **Era 3 / laboratory conventions** — guard include,
  typed request handling, prepared statements, module-local `assets/` and `db/`
  migrations, JSON envelopes. Don't extend the interpolated-mysqli grid style.

---

## 11. Front-end

- **Layout:** Legacy pages use `head.php` + `navbar.php` + `foot.php` (Bootstrap 3,
  jQuery, Highslide, Font Awesome). Modern modules use their own shell/partials
  (Bootstrap 5) under `sections/` or `care/sections/`.
- **Libraries:** Bootstrap (3/4/5 depending on era — watch for conflicts when mixing
  a modern page with the old `head.php`), jQuery, DataTables, Tom Select, SweetAlert,
  Font Awesome, jsPDF + autotable (client-side PDF).
- **Redesign reference:** HEARTS360 (`hearts360/`, `http://localhost/hie/hearts360/`)
  and the shared **template kit** at `C:\xampp\htdocs\template` (NCD/Simple look;
  per-module accent via a `--primary` CSS override). Redesigns are **UI-only** — keep
  endpoints, params, and DB writes unchanged.
- **Assets discipline:** module-local, componentised CSS (`variables/base/layout/
  components/forms/modals/pages`), JS controller per page, `?v=` cache-buster.

---

## 12. HIE / RHIE integration (the big subsystem)

Medisoft pushes clinical data to the **Rwanda Health Information Exchange (RHIE)** as
FHIR-like resources (Patient/Client Registry, Encounter, Observation,
MedicationRequest, ServiceRequest, transfers). This is the most complex and
most-actively-developed part of the system, and it has evolved through **three
generations** — know which one is live before touching it.

### Pipeline generations

| Generation | Location | Status |
|-----------|----------|--------|
| **1. `app/batch/`** | `app/batch/batch_master.php`, `batch_transfer.php`, … | **Deprecated.** `batch_master.php` is a shim that aborts and points to `rhie-local/`. `batch_transfer.php` (clients→patients migration) may still run. |
| **2. `rhie/`** | `rhie/batches/`, `rhie/config/`, `rhie/models/` | Cron-based pipeline documented in `docs/RHIE_BATCH_OPERATIONS.md` (June 2026 crash-recovery). Still referenced; being superseded. |
| **3. `rhie-local/`** | `rhie-local/{workers,services,batches,lib,models,deploy,systemd,config}`, `ops-dashboard.php`, `hie-lookup.php` | **Current.** Runs as **systemd services** (`rhie-sync`, `rhie-health`, `rhie-monitor`, `rhie-dashboard`) with a retry-queue worker model. Deploy via `rhie-local/deploy/install-services.sh` + `enable-services.sh`; env in `/etc/rhie/rhie.env`. |

### Central registry model (the key architectural fix)

To stop local→online backup sync from clobbering HIE upload status, **all HIE state
was moved to the central `medisoft_hie` DB** (see `docs/RHIE_CENTRAL_REGISTRY.md`):

- **Clinical/facility tables** = clinical truth only; **never** written by HIE batches.
- **Central `medisoft_hie` tables** = HIE staging/status, never synced from local:
  `rhie_encounter_manifest` (every encounter UUID; `push_status` staged/uploaded/
  failed), `rhie_source_processed` (replaces `rhie_status=1` marking during generate),
  `rhie_patient_registry` (replaces `upid_patients.status`; must be `registered`
  before encounters upload), `rhie_push_log` (HTTP audit).
- **Sync rule:** exclude `encounter_main`, `encounter_patients`, `rhie_upload_queue`
  (and ideally `rhie_status`/`rhie_uploaded_at` columns) from local→online sync;
  **never** restore over `medisoft_hie` from a facility backup.

### Pipeline stages (master batch order)

1. `client_registry_batch.php` — register patients to HIE Client Registry → write
   `rhie_patient_registry`.
2. `generate_encounters_batch.php` — build `encounter_main`/`encounter_patients`
   staging rows + `rhie_encounter_manifest` (staged); mark `rhie_source_processed`.
3. `upload_visit_encounters_batch.php` — POST visit encounters (patient must be
   `registered`).
4. `process_upload_retry_batch.php` — retry failed transfers from `rhie_upload_queue`.
5. `upload_encounters_batch.php` — POST observations (labs, vitals, meds, …).

**Transfers run in realtime** (not in cron) when a referral is saved
(`rhie/services/RealtimeTransferService.php` ← `transfert/controllers/ReferralController.php`),
enqueuing to `rhie_upload_queue` on failure. HIE endpoints: `POST /shr/Encounter`,
`POST /shr/Encounter/transfer`, `POST /clientregistry/Patient`, citizen lookup
`POST /api/v1/citizens/getCitizen`.

### UPID collection (a recurring operational chore)

Invalid UPIDs block uploads. RHIE **excludes** UPIDs that start with `UP` (local temp
IDs when HIE was offline) or contain spaces. Real UPIDs look like `251119-0001-4106`.
The `tools/collect_upids*.php` set (service `tools/CollectUpidService.php`) finds
invalid rows in `upid_patients`, requests real UPIDs from HIE (by document / NID /
TEMPID), and propagates them to `encounter_main`/`encounter_patients`/`encounters`/
`upids`. Modes: manual UI, browser auto-watch, or cron (25/run). See
`docs/UPID_COLLECTION.md`.

### Transfer / referral encounters

The `transfert/` module + `rhie-local/lib/RhieFullTransfer*` builders emit the
official HIE transfer Encounter (nested `transfer-details` with `valueCoding` for
transfer-type/outcome/transport, `doctor-details`, `patient-phone`, counter-referral
linkage via `parent_referral_id`). Staff RHIE profile fields (`license_number`,
`qualification_code`, `specialty_code`, `contact`, `email`, `gender` on `users`) feed
the `doctor-details` extension and `participant`. Managed in `usercontrolx.php`. See
`docs/RHIE_TRANSFER_WORKFLOW.md` and `docs/USER_RHIE_MANAGEMENT.md`.

### Operations quick reference

```
# systemd (current, rhie-local)
sudo systemctl status rhie-sync rhie-health rhie-monitor rhie-dashboard
cd .../rhie-local/deploy && sudo ./install-services.sh && sudo ./enable-services.sh

# legacy cron (rhie/) — NEVER schedule every minute; use */15 minimum
*/15 * * * * cd /var/www/hie/medisoft/rhie/batches && /usr/bin/php master_batch.php >> /var/log/rhie.log 2>&1
php rhie/batches/batch_status.php     # backlog across facilities

# UPID collection
*/5 * * * * php tools/collect_upids_cron.php >> tools/logs/collect_upids_cron.log 2>&1
```

> **Hard-won lesson:** the production server once crashed because `master_batch.php`
> ran `* * * * *` across 10 facilities. Throttling (2 facilities/run, 25 records/
> batch, `*/15`) is intentional — don't loosen it without watching MySQL CPU for 24h.
> Docs live in `docs/RHIE_BATCH_OPERATIONS.md`.

---

## 13. APIs

- **`app/api/`** (~150 flat endpoints) — the main API surface: `get_client_by_nida.php`,
  `get_client_by_upid.php`, `save_vitals.php`, `order_drugs.php`, `make_receipt.php`,
  `search_patients.php`, `all_patients.php`, `get_one_client_info.php`, `ping.php`
  (health check), plus domain subfolders (`opd/`, `zakhealth/`, `OpenMRS/`).
- **`api/`** (top-level) — older mysqli endpoints with manual `?action=` routers
  (e.g. `api/dental_api.php`) — the pattern to avoid.
- **`Controllers/`** — oldest MVC (`Acts.php`, `Orders.php`, `clients_class.php`)
  still called by consultation pages.
- **`common/helpers.php`** — `json_out()`, `body_json()`, `require_fields()` utilities
  for new endpoints.
- **`swagger/`** + `zircote/swagger-php` — OpenAPI annotations exist for some APIs.
- Convention for a new endpoint: guard session → check method → validate/type input →
  prepared statement → `{status, message|data}` JSON.

---

## 14. Workflows

### Clinical (typical patient journey)
Reception/registration (`clients`/`patients`, UPID minted) → cashier/billing
(`orders`, insurance tariff) → triage/vitals (`vitals/`) → consultation
(`opd/`/`pcmi/`/`anc/`…, diagnoses to `diag_client`, prescriptions to `posologies`)
→ laboratory (`laboratory/`, `lab_results`) → pharmacy dispensing (`pharmacy/`,
`stock`) → receipts/verification (`receipts`, `verification`, IremboPay) →
referral/transfer if needed (`transfert/`) → RHIE upload (background).

### Development
1. Identify the module + the live file (follow the menu/link; ignore `.bak`/variant
   files). 2. Identify the era (§5). 3. Make the minimal change matching that era
   (UI-only stays UI-only). 4. Test locally against a facility DB in XAMPP.
   5. For schema changes, add an **idempotent** numbered migration under `db/migrations/`
   or the module's `db/`. 6. Keep a `.bak` only if that's the local convention;
   prefer git.

### Deployment (site servers)
`mysqldump` backup → run migrations in order (they're idempotent) → `git pull` /
copy files → for RHIE, run `migrate_central_registry.php` once on `medisoft_hie` and
the `rhie_upload_queue` migration on each facility DB → restart systemd services →
verify with `batch_status.php` and the payload test scripts. Full runbooks in `docs/`.

---

## 15. Gotchas & tech debt

- **MD5 password hashing** and **SQL string interpolation** in legacy code — real
  security debt. Don't propagate; prefer prepared statements. (Migrating auth to a
  modern hash is a known future improvement, not a casual change.)
- **Hard-coded live credentials** in `link*.php`, `config/hie.php`,
  `config/hie_link.php`. Keep them out of git (they are git-ignored) and out of any
  document or chat.
- **Variant-file sprawl** — `x`/`1`/`2`/`copy`/`.bak` files everywhere. The live file
  is the one the menu links to; verify before editing.
- **Bootstrap version conflicts** when a modern (BS5) page includes the legacy
  `head.php` (BS3). Modern standalone pages should not pull in `head.php`.
- **Unenforced FKs + soft deletes** — orphaning is easy; respect `deleted`/`deleted_at`.
- **RHIE `rhie_status` on clinical tables is legacy** post central-registry — don't
  drive HIE logic off it.
- **`run_master_batch.sh` double-lock bug** — use direct `php master_batch.php` in
  cron (see `docs/RHIE_BATCH_OPERATIONS.md` §6).
- **Host columns differ per facility DB.** The same table can lack a column at one
  centre (e.g. `acts.code` and `acts.rapid` are missing in the `kinyinya` DB).
  Selecting a missing column throws a PDOException, the endpoint prints a PHP HTML
  error, and the front-end reports `Unexpected token '<' … is not valid JSON`.
  Detect optional columns (`SHOW COLUMNS` / `information_schema`) and degrade. See §19.
- **Models must return, APIs must respond.** Some `app/models/Orders.php` methods used
  to `echo` JSON and return nothing; the calling `app/api/*.php` then added its own
  500 "Failed…" reply. Result: two JSON objects glued together and a 500 even when
  the DB write worked. In Era 2 code, a model returns an array
  (`status`, `code`, `message`) and only the API file sets the HTTP code and echoes. See §19.
- **Security note for the owner:** `docs/` (and `img/`) contain a file
  `Thumbs.db.id[...].[support@rexsdata.pro].8base` — that filename pattern is a
  hallmark of **8base ransomware** encryption. It's very likely a stale artifact, but
  it's worth confirming no machine was compromised and removing the file. (Flagged,
  not acted on.)

---

## 16. Glossary

| Term | Meaning |
|------|---------|
| **RHIE / HIE** | Rwanda Health Information Exchange — national data exchange |
| **UPID / UPI** | Universal Patient ID (national). Temp IDs prefixed `UP-`/`TP-` are invalid for upload |
| **FOSA / fosaid** | Health-facility identifier (national) |
| **CBHI / Mutuelle / MUSA** | Community-based health insurance |
| **RSSB / Kwivuza** | Rwanda Social Security Board scheme (`kwivuza/` module) |
| **IremboPay** | Government e-payment/e-invoicing (Medisoft e-Payment) |
| **PCIME / PCMI** | Integrated Management of Childhood Illness consultation |
| **CPN** | Consultation Prénatale (ANC / antenatal), service 2 |
| **NCD** | Non-communicable disease (HTN/diabetes), service 10 |
| **titulaire** | Facility head/in-charge (a role) |
| **laboratin** | Lab technician (a role) |
| **plaintes** | Complaints (French) |
| **perte** | Loss/wastage (stock, French) |
| **eBuzima / eUbuzima** | National EHR (Frappe Health based) Medisoft integrates with |

---

## 17. Working effectively in a new session (checklist)

When a fresh session starts work on Medisoft:

1. Confirm access to `C:\xampp\htdocs\hie\medisoft` (dev) and which facility DB is
   active (`link.php`/`link2.php` or the Database Manager).
2. Read this guide's §2, §5, §8, §9. Then open the actual file(s) you'll change.
3. Identify the **era** of the target file and match it.
4. If it's a redesign task, it's **UI-only** — do not change endpoints or DB writes.
5. Work **molo molo** (one module/page/step), deliver, confirm, continue.
6. For anything touching HIE/billing/auth/migrations, re-read the relevant `docs/*.md`
   and treat `rhie-local/` as the current pipeline.
7. Use prepared statements and a session guard in any new endpoint.
8. Never output real credentials or patient data.
9. Debugging "not valid JSON" / 500 errors from the browser console: open the
   endpoint URL directly (or `fetch()` it) and read the raw body — the PHP error
   usually names the file, line and missing column. Test deletes with a
   non-existent `order_id` so no real data is touched.
10. Before starting, read §19 (Change log) — it lists fixes already made so you
    don't redo or undo them.

---

## 18. Key file index

**Runtime / config**
`link.php`, `link1.php`, `link2.php`, `link_base_url.php`,
`config/db.php`, `config/checkAuth.php`, `config/hie.php`, `config/hie_link.php`,
`config/database_selector.php`, `.env` / `.env.example`, `api_auth_guard.php`

**Auth / users**
`login.php`, `authentificating.php`, `logout.php`, `usercontrolx.php`,
`users/` (api + models), `veraccess.php`

**Layout**
`head.php`, `navbar.php`, `foot.php`, `care/sections/`, `<module>/sections/`

**MVC / APIs**
`app/controllers/PatientController.php`, `app/models/Patient.php`,
`app/api/get_client_by_nida.php`, `app/api/all_patients.php`,
`app/api/get_one_client_info.php`, `common/{db,guard,helpers}.php`,
`Controllers/{Acts,Orders,clients_class}.php`, `swagger/`

**Reference module (modern)**
`laboratory/laboratory.php`, `laboratory/process.php`,
`laboratory/php/lab_auth.php`, `laboratory/php/laboratory_payment_guard.php`,
`laboratory/sections/lab_shell.php`, `laboratory/assets/`, `laboratory/db/`

**Other modules**
`opd/opd-adult.php` (+ `php/fun-opd.php`), `pcmi/pcmi.php` (+ `php/fun-pcmi.php`),
`vitals/triage-consult.php` (+ `js/triage.js`), `anc/`, `maternity/`, `pharmacy/`,
`cashier/`, `tarification/`, `transfert/`

**Database**
`db/gisenyi_198.sql` (full schema), `db/migrations/`, `anc_worklist/db/schema.sql`,
`describe_tables.php`

**HIE / RHIE**
`rhie-local/` (current — workers, services, systemd, deploy, lib builders,
`ops-dashboard.php`, `hie-lookup.php`), `rhie/batches/` (legacy cron),
`app/batch/` (deprecated), `tools/collect_upids*.php`, `transfert/`

**Docs (read these)**
`README.md`, `docs/RHIE_BATCH_OPERATIONS.md`, `docs/RHIE_CENTRAL_REGISTRY.md`,
`docs/RHIE_TRANSFER_WORKFLOW.md`, `docs/UPID_COLLECTION.md`,
`docs/USER_RHIE_MANAGEMENT.md`, `docs/RHIE_PATIENT_LOCATION_AND_MED_DEMOGRAPHICS.md`

---

## 19. Change log — fixes made (keep this up to date)

Newest first. One entry per fix: symptom → cause → change → how it was verified.
Files changed here are **not yet committed to git** unless the entry says so.

### 2026-09-23 — Deleting drug / hospitalisation orders returns 500 (consultation page)

- **Symptom (console):** `PUT …/app/api/order_drugs.php 500` → "Error deleting drug
  order!" and `PUT …/app/api/order_hospitalized.php 500` → "Error deleting order!"
  (`app/views/js/manage_orders.js`, delete buttons `.delete-drug` / `.delete-hosp`).
- **Cause:** `Orders::updateMed()` and `Orders::updateHosp()` in
  `app/models/Orders.php` echoed their own JSON and returned `null`. The API's
  `updateMed()` / `updateHosp()` treated `null` as failure and echoed a second
  `{"status":"error",…}` with HTTP 500. So every delete looked failed, even when the
  soft delete had actually been written.
- **Change:**
  - `app/models/Orders.php` — `updateMed()` and `updateHosp()` now **return** an array
    `['status','code','message']` (400 missing id, 404 not found / already deleted,
    200 success, 500 exception) and roll back any open transaction on every exit.
    Drug delete still returns the quantity to `products.qtty` before soft-deleting
    (`orders.deleted = 1`, `deleted_at = NOW()`).
  - `app/api/order_drugs.php`, `app/api/order_hospitalized.php` — the PUT handler
    sets `http_response_code()` from the result's `code` and echoes one JSON object.
  - Front-end unchanged (it already checks `res.status === "success"`).
- **Verified:** PUT with a non-existent `order_id` to both endpoints now returns a
  single `404 {"status":"error","message":"Order not found or already deleted"}`
  (before: 500 with two JSON objects). A real delete should be confirmed in the UI.
- **Follow-up:** other methods in the same model still echo instead of returning
  (`updateConsums`/`updateActs`/`updateAmb` error paths, `updateExam`/`updateConsult`
  on missing id). Fix them the same way if their deletes misbehave. If a real delete
  fails, check that `orders.deleted_at` exists on that facility DB.

### 2026-09-23 — PCIME consultation search: "Unexpected token '<' … not valid JSON"

- **Symptom (console):** `manage_consult.js:14 Error fetching data: SyntaxError:
  Unexpected token '<', "<br /><b>"... is not valid JSON` when searching a
  consultation act in PCIME (and any consultation page using
  `app/views/js/manage_consult.js`).
- **Cause:** `app/api/get_act.php` → `ConsultController::searchActs()` →
  `Consult::getActs()` selected `acts.code`, which does not exist in the local
  `kinyinya` DB → `PDOException: Unknown column 'code'` → PHP HTML error instead of JSON.
- **Change:** `app/models/Consult.php` — added a cached column check
  (`actsHasColumn()` via `SHOW COLUMNS FROM acts`) and `actsCodeSelect()` which
  selects `code` when present, else `NULL AS code`. Applied to `getActs()`,
  `getRapidExams()` and `getActsNoInsured()`. `getRapidExams()` returns `[]` when the
  site has no `acts.rapid` column. JSON shape is unchanged (`code` may be `null`;
  the JS doesn't use it).
- **Verified:** in the browser on localhost —
  `get_act.php?type=consultation…` and `type=laboratoire…` return JSON act lists with
  prices; `lab_results/get_rapid_exam.php` and `get_act_not_insured.php` return `[]`
  without error.
- **Follow-up:** on this DB rapid-test search is always empty (no `rapid` column) —
  add the column/flags where that feature is expected.

---

*Compiled 2026-09-19 from a direct read of the live `hie/medisoft` codebase and its
`docs/`. Update the `last_reviewed` date when the architecture shifts, and add an entry to §19 for every fix — especially
the RHIE pipeline, which changes often.*
