---
name: medisoft-module
description: Build or integrate a clinical module into Medisoft (Dynasoft EMR, XAMPP/PHP/MySQL 8). Use for any new Medisoft module, or when touching host tables, billing, triage handoff, auth, or module database migrations.
---

# Building a Medisoft module

Derived from the Family Planning module (`hie\medisoft\fp\`, built 2026-08→09),
which is the reference implementation, and the ANC module at `htdocs\anc\`
(`anc_*` tables), which preceded it. Read this **before** writing code or SQL.

`xx_` below is the new module's prefix (FP = `fp_`, ANC = `anc_`).

Every host fact here was verified against one centre's live database
(`zaza_445`). **Re-verify the seeded ids at the first new centre** rather than
trusting them; the selftest pattern in §9 exists for exactly that.

---

## 1. Non-negotiables

1. **The module owns only `xx_`-prefixed objects** — tables `xx_*`, views
   `xx_v_*`, constraints `xx_fk_*`, indexes `xx_idx_*`. Nothing else.
2. **No foreign key from a `xx_` table into a host table.** Referential checks
   live in the API; the selftest proves the boundary with an information_schema
   query.
3. **Host tables are read-only, except the billing write** (§5). Never write the
   host queue (`clientts`), the host appointment table (`appointement`), or any
   patient/clinical host table. Derive state instead: a visit shows as
   "Serviced" because a completed `xx_` record exists for that patient today,
   not because anything wrote to `clientts`.
4. **Never hardcode a database name.** `require_once __DIR__ . '/../../link.php'`
   supplies `DB_*` and `$dbh` (PDO). Keep every schema statement unqualified so
   the module installs into whatever database that centre's Medisoft uses.
5. **Two folders, always.** Live copy under `hie\medisoft\<mod>\`; standalone
   demo copy at `htdocs\<mod>\`. Identical files; the code runs in demo mode
   when the URL path lacks `/hie/`. Live is authoritative on drift. Every
   deployment writes both.
6. **Never modify a paid invoice.** If billed lines turn out wrong after payment,
   surface it and stop — correcting a paid invoice is a management decision.

---

## 2. Host schema — the traps that cost real money

### Insurance is not a direct FK. This is the expensive one.

```
patients.insurance_id → insurance_patients.id → .insu_id → insurances.id
                        (also carries categorie, percentage for the label)
```

Joining `patients.insurance_id` straight to `insurances` reads a MUSA member as
PRIVE and **overcharges 2.5×**, silently. `acts` are priced per insurance via
the column the host's `app/models/Consult.php getPriceColumn()` picks:

| `insurances.id` | scheme | column |
|---|---|---|
| 1 | MUSA | `ta` |
| 2 | RSSB | `tc` |
| 3 | PRIVE | `te` |
| 4 | MMI | `tb` |
| 5 | INDIGENT | `te` |
| 6–9, 16–19 | PRIME, UBF, EDEN CARE, UR, SANLAM, RADIANT, PRISONER, SAVE THE CHILDREN | `td` |

Consumables (`consommables.unit_price`) and medications (`products.unit_price`)
are **flat** — the insurance column applies to acts only. Write one helper
(`xx_insurance_for_patient()`) and one label helper ("MUSA (cat 3)",
"RSSB (15%)"), and use them everywhere. Keep the map in one `site-constants.php`
that both the API and the selftest read.

### Other host tables

- **`patients`** — `age` is VARCHAR: an age, a date, or garbage. Parse
  defensively, return null. `sex`: 1 = M, 2 = F. Name =
  `TRIM(CONCAT(given_name,' ',family_name))`, falling back to `beneficiary`,
  then `Patient #id`. `department_aff` is **not an address** (codes like "HZ").
  Residence is ids into `districts_client` / `sectors_client` /
  `cells_client` / `villages`, province via the district.
- **`upid_patients`** — patient_id → upid. Display fallback `PID-<patient_id>`.
- **`clientts`** — the visit queue: client_id, service_id, date, time, token,
  deleted. The host's `add_service.php` **UPDATES** the row for the same date:
  a patient is in one service per day. Read it; never write it.
- **`services`** — seeded identically at every centre: 1 OPD ADULTS, 2 CPN,
  3 OPHTALMOLOGY, 4 PF, 5 MATERNITY, 6 ARV, 7 PCIME KIDS, 8 SURGERY,
  9 DENTISTRY, 10 NCDs, 11 MENTAL HEALTH, 12 BABYL, 13 EMERGENCY,
  14 ECHOGRAPHY, 15 PHYSIOTHERAPY, 16 LABORATORY, 17 RECEPTION.
- **`vital_sign`** — EAV (patient_id, vital_id, value, date, created_at). Ids:
  1 BMI, 2 height, 3 weight, 5 resp, 11 systolic, 12 diastolic, 20 SpO2,
  27 MUAC, 28 pain, 29 temp, 30 HR.
- **`users`** — id, username, fullname, post, levels, education_level. The PHP
  session carries `user_id`, `name`, `post`.
- **Tarification** — `acts` (act_id, act, type, ta/tb/tc/td/te, insured;
  `acts.rapid` exists on some sites only — detect the column), `consommables`
  (id, name_consommable, unit_price, qtty, insured, type), `products`
  (prod_id, description, full_desc, unit_price, qtty, insured). **Price columns
  are FLOAT**: 49.20 comes back as 49.20000076293945 — round to the centime
  for display.
- **`orders`** — the invoice: client_id, item, type (`soins` | `consommable` |
  `med` | `laboratoire` | `consultation` | `TM`), quantity, unityp, service,
  period `'F-Y'`, time, date, status `'finished'`, insured, user, deleted, done,
  discharge. Deletion is soft (`deleted = 1`, via the host's
  `orderdeletex.php`). Pending labs = type `laboratoire` AND done=0 AND
  discharge=0. Related: `receipts` (order_id, deleted), `posologies`,
  `encounters`.
- **`lab_results`** — client_id, exam_id, date, `pos_neg_result`
  (1 positive, 3 negative, 2 see `comment`).
- **Deliveries live in two places.** `maternity.date_time_delivery`
  (+ `discharge_date`) is what midwives use; `maternal_records.delivery_datetime`
  (+ `discharge_date_mother`) is the standalone labour form and is often empty.
  Read **both** plus a manual fallback through one view, deduped per
  patient + date. FP read only `maternal_records` and reported 0 deliveries
  while 10 sat in `maternity`.
- **`address`** (address_id = 1) — province, district, hospital, hc: the
  facility identity for printed forms and reports. `reference_hospital.name`
  is the older fallback for the district hospital.
- **`stock`** — exists (prod_id, batchno, expdate, received, issued, balance)
  but may be **empty**. Check row counts before building on it.

### Verify, don't assume

Before relying on any host table or column, run a small **read-only,
localhost-guarded** probe page that dumps its columns and two rows; delete it
after (leave an inert `410` stub if you cannot delete). Host columns vary by
site — detect with `information_schema.columns` and degrade, never assume.
Guessing host structure is how every serious FP bug happened.

---

## 3. MySQL 8 / XAMPP traps

- **Zero dates**: strict mode refuses to *read* `'0000-00-00'`. Filter with
  `> '1970-01-01'`, never `IS NOT NULL`.
- **Collation**: host and module tables differ. Any UNION or JOIN mixing their
  strings needs `CONVERT(expr USING utf8mb4) COLLATE utf8mb4_unicode_ci` on
  **every** string column of **every** arm.
- **information_schema** returns UPPERCASE column names — alias them.
- **XAMPP's bundled MariaDB client cannot talk to the MySQL 8 server**
  (caching_sha2_password). Dump/restore with MySQL 8's own binaries
  (`C:\Program Files\MySQL\MySQL Server 8.0\bin\`).
- **DDL is not transactional.** Migrations must be repeatable and stop on the
  first failure.
- `link.php` currently carries root credentials — acceptable LAN-only; move to
  a least-privilege user before any wider exposure.

---

## 4. Integration touchpoints (outside the module folder)

Exactly two host files change, and they are what a reinstall forgets:

- **`vitals/js/triage.js`** — the route map keyed by service id. After vitals,
  "Continue to … Consultation" opens `<mod>/index.html?client_id=<patient_id>`;
  the deep link prefills triage vitals. **Entry is the triage handoff, not
  reception** — do not add a tab to `homex.php`.
- **`applicationsx.php`** — the launcher tile for direct access.

Test flow: Reception → *Existing* → Get New Service → the service → triage →
continue → module.

---

## 5. Billing bridge (the one host write)

Only on an explicit **Confirm & bill**, and only doing what the host's own
consultation screen does (`Orders.php insertOrder`, `order_drugs.php`):

- one `orders` line per item: type = the act's type / `consommable` / `med`,
  price = insurance column (acts) or flat unit_price, `service` = the module's
  service id, period `'F-Y'`, status `'finished'`, insured, user
- consumables decrement `consommables.qtty`; medications decrement
  `products.qtty` and add a `posologies` row (+ `encounters` for RHIE)
- **dedupe per client + item + type + date**: a soft-deleted line is
  *restored* (and its `receipts` row), a live line is *updated* with the stock
  adjusted by the quantity delta, otherwise *inserted*
- log every line in `xx_billed_acts`; link them to the clinical record when it
  completes
- undo = the host's own soft delete; the panel then shows "not billed" and
  re-billing restores the same line rather than duplicating

Method/condition → act rules (`xx_method_acts` or similar) resolve act ids **by
act name** against the centre's own `acts`, idempotently (`NOT EXISTS`). Report
every name not found at install time — a centre whose tarification lacks the
act silently proposes nothing.

---

## 6. Auth, session, roles

- `config.php`: `session_start()`, then a gate — no `$_SESSION['user_id']` ⇒
  **401** JSON with `code:'auth'`. The front-end shows a sign-in overlay on
  that code (not a toast). `session.php` is the single exception: it answers
  200 with nulls so the UI can learn the login state.
- **Roles — the "simple clinical rule"**: nurse / midwife / doctor / admin /
  titulaire = full; pharmacist = stock only; manager / accountant = reports
  only; anything else = none. Enforce server-side per endpoint (**403**,
  `code:'role'`) and mirror in the UI. **The lists live in two places** (PHP
  and JS) — change both together.
- Attribute writes to the session user (`provider_id`, `applied_by`).

---

## 7. Code conventions and UI layer

**File layout** (copy from FP as scaffolding; it is ~90% module-agnostic):
`index.html` · `api/config.php` (+ `site-constants.php`) · `api/*.php` one per
resource · `assets/css/{variables,components,pages,modals}.css` ·
`assets/js/{api,helpers,navigation,integration,i18n,…}.js` ·
`db/{migrate.php,migrate-selftest.php,selftest.php,backup.php,RUNBOOK.md,migrations/}` ·
`sql/` (reference only once migrations exist).

**Front-end**
- `api.js` is the only seam to data: `mode` = `'php'` under `/hie/` else
  `'static'` (demo data); localStorage override `<prefix>:<mod>-api-mode`.
  `_get/_post` route 401 to the overlay.
- **Escape everything** from the backend that reaches `innerHTML` through one
  shared `xxEsc()`; the toast helper escapes centrally. No `alert()` — use the
  toast and confirm dialog.
- **Namespace localStorage per copy.** Both copies share the localhost origin
  and raw keys leak between live and demo. Route every key through
  `storeKey()` → `live:` under `/hie/`, `demo:` elsewhere.
- **Calendar dates: never `toISOString()`.** UTC conversion makes a
  locally-built date a day early at UTC+2. Use `localISO(date)` from
  `getFullYear/getMonth/getDate`. Display dd/mm/yyyy (`fmtDate`), store ISO.
- **Money**: round to the centime, show decimals only when present (`fmtFr`).
- **Page shell**: `.page` divs + sidebar `.nav-item[data-page]` + a route map
  in `navigation.js` + breadcrumb. Reuse FP's CSS variables, components, icon
  set (`fpIcon` / `data-icon` hydration), badges and pagination so modules look
  like siblings, not cousins.
- **Forms**: every `.form-section-title` becomes a sub-step automatically
  (focus mode one section at a time, full view fallback); in live mode replace
  the prototype's frozen demo dates with today (`applyLiveDateDefaults`).
- **i18n**: an `[en, fr, rw]` row table walked over text nodes with a
  MutationObserver. Build it defensively — one missing comma turned two rows
  into an index expression and silently disabled FR/RW entirely.
- **Cache-busters**: script and CSS tags carry `?v=`; bump on change, and
  hard-reload after deploying or you will test stale code.
- **One definition per fact** (service id, price map, a shared view's SQL) in
  exactly one file. Duplicates drift silently.

---

## 8. Reporting integrity — the rule that matters most

These modules put numbers in front of clinicians and into HMIS returns. A wrong
number that looks confident is worse than none.

- **Never let demo markup survive a failed fetch.** Prototype HTML ships with
  sample figures baked in; a swallowed error left "1,211 active clients" on a
  live dashboard. On failure blank every live figure to `–` and name the error.
- **Never fabricate zeros.** Not captured by the form, or not loaded ⇒ `–`.
  A 0 is a claim.
- **Never show a status computed from data nobody maintains** (a "Stockout"
  badge from seed quantities nothing decrements). Say the tracking is not in
  use.
- **Derive time-dependent state, never store it** ("Overdue" is today's date
  vs the appointment; storing it needs a nightly job and goes stale).
- **Chip and KPI counts come from the server over the whole register**, so a
  supervisor's number does not move when the nurse filters.

---

## 9. Database migrations

Files reach each centre by `git pull`; the database does not. Ship schema as
numbered migrations **from day one**.

- Ledger `xx_schema_migrations`: version, name, sha1 checksum, applied_at,
  applied_by, adopted, duration_ms.
- `db/migrations/NNN_slug.php` returns `['name','sql'?,'up'?,'after'?,'verify'?]`.
  `verify` = "is this centre already in this state" (used by adopt). `after` =
  reporting only (e.g. the tarification gap list).
- `db/migrate.php`: status by default (changes nothing) · `?action=up` ·
  `?action=adopt` for a database that predates the runner. **`up` refuses to
  run where `xx_` tables exist but no ledger does.** Checksums flag an edited
  migration. **A released migration is never edited** — fix forward.
- **Boundary guard**: regex-check every statement before executing; only `xx_`
  objects may be created/altered/dropped. `DROP TABLE patients` is refused and
  aborts the run. Unit-test the guard with hostile statements.
- Site-dependent objects (e.g. a view over whichever delivery source exists)
  are PHP migrations that detect columns and build SQL; keep that SQL in one
  shared file the re-link page also uses.
- **Fresh-install test** (`db/migrate-selftest.php?run=yes`): scratch database
  `<db>_xxmig_test`, `CREATE TABLE ... LIKE` for the host tables the migrations
  read (structure only), run everything from zero, assert the shape each page
  needs, drop. Guard the drop three ways: derived name, required suffix, never
  equal to the live database. **This is the only way the new-centre path gets
  tested before a new centre.**

Field procedure:
```
NEW / EXISTING     git pull → db/migrate.php?action=up    → db/selftest.php
PRE-MIGRATION DB   git pull → db/migrate.php?action=adopt → then ?action=up
```

---

## 10. Verification

Build `db/selftest.php` early and grow it with the module. Localhost-only,
read-only, one PASS / WARN / FAIL per line, summary at the end. Check:

- every `xx_` object present; views **queryable**, not merely existing
- database at the code's schema version (FAIL if migrations are pending)
- **seeded-base assertions**: the service id still names the right service;
  every insurance a patient actually carries is in the price map; seeded
  insurance names unchanged
- anonymous request to each endpoint → 401; `session.php` → 200
- referential invariants (no `xx_` row pointing at an unknown patient)
- no `xx_` foreign key into a host table
- module-specific invariants (e.g. billed-act log matches `orders`)

Also keep: a Playwright suite for the static demo and one for php mode against
a mock backend, including a hostile-name XSS render, a backend-500 resilience
case and an empty-backend boot; and do an in-browser deep test on the facility
machine before pilot.

---

## 11. Build sequence that worked

0. **Preflight** — row counts, PHP/MySQL versions, full backup with MySQL 8's
   mysqldump (note the path).
1. **Move the module in**, both folders, launcher tile.
2. **Schema** via the migration runner (migration 001 on an empty prefix).
3. **Read wiring** — bind through `link.php`; endpoint by endpoint; prove
   queue → deep link → prefill.
4. **Write wiring** — transactional saves, appointments, session attribution,
   billing bridge.
5. **Cross-module reads, reporting (HMIS + printable form), auth guard.**
6. **Hardening** — test suites, escaping audit, facility-machine deep test,
   runbook with rollback levers smallest-first (a view → module files → module
   schema → full restore).

At each step verify against the **live database**, not the schema file. Start
with analysis when there is no prototype: the workflow, the paper register or
form, the host data it reads, what it must report.
