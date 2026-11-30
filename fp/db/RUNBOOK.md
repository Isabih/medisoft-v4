# FP module - operations and rollback runbook

Facility: Medisoft HIE, database `zaza_445` (XAMPP, MySQL 8, PHP 8.2.4).
Module root: `C:\xampp\htdocs\hie\medisoft\fp\`. All module tables are `fp_`-prefixed;
host tables are never written. Every maintenance page below is localhost-only.

## Two synced copies (policy: keep both, keep identical)

The SAME files are deployed to two places:
- `C:\xampp\htdocs\hie\medisoft\fp\` - the LIVE module inside Medisoft. Under a
  `/hie/` URL the app runs in php mode: real database, login required.
- `C:\xampp\htdocs\fp\` - the STANDALONE copy at `http://localhost/fp/`. Outside
  `/hie/` the same code runs in demo (static) mode: built-in sample data, no login,
  the database is never touched. Use it for training and demos.
The mode switch is automatic (api.js checks the URL path), so identical files are
correct in both places. Every deployment must write to BOTH folders - if the two
ever drift, copy the hie\medisoft\fp version over the standalone one.
(Leftovers in the standalone folder from the old prototype - `backup\`, a CamScanner
PDF, five 75-byte stub js files - are unused; delete them or ignore them.)

## Daily health check

Open `http://localhost/hie/medisoft/fp/db/selftest.php` (read-only). It verifies the
schema, the auth guard, the maternity link, and the data invariants. Expected:
"STATUS: HEALTHY" or "OK (with warnings)" with explained warnings. Any FAIL line
names the problem directly.

## Backups

- Reference backup taken before installation: `C:\xampp\backups\zaza_445-20260901-173551.sql` (70.1 MB).
- Take a fresh one any time: `http://localhost/hie/medisoft/fp/db/backup.php?run=yes`
  (uses MySQL 8's own mysqldump at `C:\Program Files\MySQL\MySQL Server 8.0\bin\`,
  falls back to a pure-PHP dump).
- IMPORTANT: XAMPP's own MariaDB client tools CANNOT talk to this MySQL 8 server
  (caching_sha2_password). Always use the MySQL 8 binaries.

## Billing bridge (method -> medical acts -> Medisoft invoice)

The consultation's Decision stage has a "Billable acts" panel. Rules in
`fp_method_acts` propose the acts that follow from the chosen method / the client's
current method / the consultation type; the nurse can add any other act from the
tarification, then "Confirm & bill selected". Only that button writes: one line per
act in the host `orders` table (type = the act's type, price = the client's insurance
column, service = 4 PF), exactly like the Medisoft consultation screen does, and a
copy in `fp_billed_acts`. Completing the consultation afterwards links those lines
to it. This is the ONE host table the module writes; every write is logged.

- Consumables (Tarification > CONSUMABLES, e.g. sterile gloves for an implant, a
  syringe for an injectable) are proposed and billed the same way: flat unit price,
  `orders.type = 'consommable'`, and `consommables.qtty` is decremented like the
  Medisoft consultation screen does. Rules carry `item_kind = 'consumable'`.
- Install on an existing FP database: `db/install-billing.php?action=install`
  (idempotent, local only). Fresh installs get it from `db/install.php`.
- Add / change a rule: insert or edit a row in `fp_method_acts` (role, matrix_key or
  method_key, consult_type, act_id, auto_select). Acts that the tarification does not
  have yet (injectables, pills, condoms, natural, permanent) suggest nothing until a
  row is added in Tarification > ACTS MEDICAL and a rule points at it.
- Price column per insurance id mirrors `app/models/Consult.php getPriceColumn()`
  (`FP_PRICE_COLUMNS` in `api/billing.php`) - if the host map changes, change both.
- Undo a billed line: delete it the normal Medisoft way (order delete in the
  consultation screen / orderdeletex.php soft-deletes it); the FP panel then shows it
  as not billed and re-billing restores the same line rather than duplicating it.

## Client overview and the printed MoH form

- `api/overview.php?patient_id=|upid=` (read-only) feeds the client drawer opened from
  the Worklist / FP List: host row + enrollment + insurance, today's queue / triage /
  consultation status, appointments, last consultations, today's invoice lines, labs.
- `api/paperform.php?id=<fp_consultations.id>` or `?patient_id=` (read-only) feeds the
  "Consultation form for Family Planning" (the MoH paper form) shown by the
  "Form / PDF" button on the consultation page and by the printer buttons in the
  drawer's FP history. Print / Save as PDF go through the browser print dialog.
  Site header: set `FP_FORM_FACILITY` (province, district hospital, health facility)
  at the top of `api/paperform.php` - Medisoft stores no usable facility name; the
  district hospital falls back to `reference_hospital.name`.
- Consultation saves carry a `lab` row type since the lab bridge; `fp_consultation_rows.row_type`
  must include 'lab' or a save with lab requests rolls back. `db/install-billing.php?action=install`
  widens it on an existing database (fresh installs get it from `sql/fp_schema.sql`);
  `db/selftest.php` checks it.

## Appointment book (Appointments page)

`api/appointments.php` serves the page: `GET ?month=YYYY-MM` returns that month's
bookings plus every overdue one and the next 7 days, with register-wide counts.
`POST {id,date}` reschedules; `POST {id,status}` marks attended / cancelled.

- It performs the same `scheduled -> missed` rollover as `worklist.php?view=missed`,
  so the two pages can never disagree about what is overdue.
- Rescheduling a MISSED appointment forward returns it to `scheduled` (a client
  given a new date is no longer overdue) and recomputes `fp_enrollments.next_visit`
  as her soonest scheduled booking, so the FP List and the peek drawer follow.
- Past dates are refused. Chip counts come from the server over the whole
  register, so they do not move when the nurse filters.
- Layout mirrors the ANC module's Appointments page; the difference is that FP
  keys rows on METHOD where ANC keys on risk.

## Dates: always `fpLocalISO()`, never `toISOString()`

`toISOString()` converts to UTC first, so at UTC+2 a date built from local
components comes back a DAY EARLY - wrong after 22:00 and wrong for any "+N days"
arithmetic. Use `fpLocalISO()` (helpers.js) for any calendar date;
`fpTodayISO()` delegates to it. This was a live bug: the appointment
"+1 week" suggestion offered 6 days.

## Installing / upgrading a health centre (database)

Module files reach each centre by `git pull`. The database does not follow on its
own - `db/migrate.php` is what brings it to the version the pulled code expects.
It is the only page you need: it replaced the remembered sequence of
install.php -> install-billing.php -> maternity-link.php.

```
NEW CENTRE            git pull  ->  db/migrate.php?action=up   ->  db/selftest.php
EXISTING CENTRE       git pull  ->  db/migrate.php?action=up   ->  db/selftest.php
FIRST TIME ON A       git pull  ->  db/migrate.php?action=adopt
CENTRE INSTALLED                ->  then ?action=up for anything newer
BEFORE MIGRATIONS
```

- `db/migrate.php` with no action is a **status page** and changes nothing: what is
  applied, what is pending, and whether a migration file was edited after release.
- `?action=up` applies pending migrations in order and stops at the first failure.
  It **refuses to run** on a database that has FP tables but no ledger, so it can
  never try to recreate tables holding live data.
- `?action=adopt` is for a centre installed before the runner existed. It verifies
  each migration's end state is *already present* and records it without executing
  anything - and refuses any migration whose state is genuinely missing.
- Applied migrations live in `fp_schema_migrations` with a checksum of the file.
  **Never edit a migration that has been released** - a centre that already ran it
  would never see the change. Fix forward with a new number.
- `db/selftest.php` fails if the database is behind the code, so a forgotten
  migration surfaces on the daily health check rather than as one broken feature.

### Adding a schema change

1. Add `db/migrations/NNN_slug.php` (plus `NNN_slug.sql` if it is plain DDL).
   Descriptor: `name`, optional `sql` / `up` / `after`, and `verify` (the
   already-in-this-state test used by `adopt`).
2. Write it to be safely repeatable - `?action=up` stops on failure and is re-run
   after the fix; MySQL cannot roll DDL back in a transaction.
3. Run `db/migrate-selftest.php?run=yes` before shipping. It builds a scratch
   database (`<db>_fpmig_test`), copies only the *structure* of the host tables the
   migrations read, runs everything from zero, checks the result and drops it.
   That is the only way the fresh-centre path gets tested without a fresh centre.
4. Commit, push, and at each centre: pull, `?action=up`, `selftest.php`.

### Only fp_ objects, enforced

Every statement in a migration is checked before execution: it may only create or
alter objects carrying the `fp_` prefix. A statement touching a host table is
refused and the migration aborts rather than running it. `db/selftest.php` and the
migration self-test both confirm no `fp_` foreign key points into a host table.

### What varies per centre

The schema is identical everywhere; three things are not, and the installer
reports each rather than assuming:

- **Tarification.** Billing rules resolve act ids by act NAME against the centre's
  own `acts` table. Migration 002 prints any act it could not find - those methods
  propose nothing until the act is added in Tarification > ACTS MEDICAL. Re-run
  `?action=up` (idempotent) after adding them, or run `db/install-billing.php`.
- **Maternity source.** Migration 004 builds `fp_v_deliveries` over whichever of
  `maternity` / `maternal_records` the centre has. A centre with neither keeps the
  manual-only view; re-link later with `db/maternity-link.php?run=yes`.
- **Seeded base values.** Every Medisoft install starts from the same seeded base
  (Festus, 2026-09-04), so `services` and `insurances` carry the same ids at every
  centre. FP therefore ships one set of values by git - `FP_SERVICE_ID = 4` (PF)
  and the insurance -> price-column map - in `api/site-constants.php`, with no
  per-centre config file. Verified against the base: services 4 = "PF"; the 13
  insurance ids (1-9, 16-19) match the map exactly.

  The risk is drift, not difference. A centre that adds an insurance scheme gets
  an id the map does not know, and `fp_insurance_for_patient()` falls back to the
  `td` column - every act priced wrong, silently. So `db/selftest.php` asserts on
  every run that services id 4 is still PF, that no insurance actually carried by
  a patient is missing from the map, and that the seeded names have not changed.
  A drifted centre fails its health check instead of quietly mispricing.

  Adding a scheme at a centre = add the id to `FP_PRICE_COLUMN_MAP` (and
  `FP_INSURANCE_NAMES`) in `api/site-constants.php`, matching the host's
  `app/models/Consult.php getPriceColumn()`, then push. It is code, not data -
  every centre gets it.

## Rollback levers (smallest first)

1. **Maternity view only** - postpartum tab / KPI A misbehaving:
   `db/maternity-link.php?rollback=yes` restores the manual-table-only view.
   Re-link later with `?run=yes`. No table data is touched either way.

2. **Module files** - a bad front-end or API deployment:
   redeploy the `fp\` folder from the last good copy. Nothing outside `fp\` needs
   to change except two host files that carry the integration:
   - `vitals\js\triage.js` (route 4 -> `../fp/index.html`); reverting route 4 to
     `../consultation/consultation.php` detaches the module from triage.
   - `applications1x.php` (the FAMILY PLANNING tile on the Medical Services page,
     beside the PF triage card; moved off `applicationsx.php` on 2026-09-05).

3. **FP schema** - corrupt fp_ data, keep the host intact:
   `db/install.php?action=schema&force=1` drops ONLY the 18 fp_ objects (manifest-
   guarded) and reinstalls them empty with seeds. Patient/visit/vitals data in the
   host tables is untouched. All FP consultations/enrollments/appointments are lost -
   take a backup first.

4. **Full database restore** - last resort:
   `"C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe" -u root -p zaza_445 < backup.sql`
   Restores host AND fp_ tables to the backup moment.

After any rollback, run `db/selftest.php` again to confirm the state.

## Access rules (the "simple clinical rule")

Enforced server-side in `api/config.php` (mirrored in the UI):
- nurse, midwife, doctor, admin, titulaire: full module.
- pharmacist: stock only (restock + stock view).
- manager, accountant: HMIS report only (`hmis-report.php`).
- every other post: no FP access.
Changing the rule = editing the lists in `fp_role()` in `api/config.php` and
`fpRoleOf()` in `assets/js/integration.js` (kept identical).

## Known data notes

- Test patient 9619 (Josiane Uzamukunda): triage BP recorded 80/130 (likely swapped);
  consultation id 5 was a deployment test (no provider attributed). Replace during the pilot.
- `fp_sms_queue` accumulates messages but nothing sends them yet (gateway decision pending).
- The maternity feed fills as maternity records deliveries in `maternal_records`
  (labour form's delivery date-time). Until then postpartum lists are legitimately empty.

## Test suites (dev sandbox)

`deepwl.js` (33), `clienttest.js` (13), `fu-test.js` (15), `fu-pp-test.js` (10) run the
static demo; `phpmode-test.js` (31) runs the integrated mode against a mock backend.
Run all five after any change to the module's JS or API contracts.

## FP registrations = the full Medisoft registration (migration 018)

FP List > New Client > "Register new patient" is the FULL Medisoft registration (insurance, card
number, phone ... with the MUSA / RSSB eligibility lookup). One save writes, in ONE transaction:
the Medisoft `patients` row + `upid_patients`, the `fp_registry_clients` row, `fp_enrollments`
and today's FP queue entry (`clientts`, service 4). A failure rolls everything back. This is the
one place the module writes the host tables `patients`, `upid_patients` and `clientts` (besides
`orders` for billing); code in `api/_registry_link.php`, endpoints `api/registry.php` (register),
`api/registry-link.php` (Start consultation), `api/insurance-lookup.php` (eligibility),
`api/citizen-lookup.php` (national registry), `api/locations.php` (address lists).

- Rules mirror Medisoft's own form (`app/views/forms/registration.php` + `registration.js`):
  insurance first; category (MUSA) / percentage lists; card number and phone required; MUSA needs
  the head-of-household identifier, chef of household (zone defaults to Z); prisoner needs a police
  station. `patients.section` = the facility FOSA id (`address.fosaid`).
- `api/insurance-lookup.php` calls the insurance gateway like `app/api/rssb_lookup.php`, with the
  RHIP_API_KEY / RHIP_BASE / RHIP_ORIGIN values of the root `.env` (never echoed).
- Older entries: registrations linked with placeholder insurance by an earlier version are left
  as they are (nothing checks `profile_complete`; there are no 409 guards in consultations /
  billing / labs). Entries never linked (`patient_id` NULL) answer "Start consultation" with a
  clear message; registering the same National ID again completes the old row instead of
  duplicating it.
- Apply the columns with `db/migrate.php?action=up` (017 + 018 + 019 - see the No ID section below; idempotent, add patient_id,
  insurance, insurance_number ...); the API also creates / upgrades the table on first use.
- Entries registered with placeholders: `SELECT client_code, full_name, patient_id FROM fp_registry_clients WHERE patient_id IS NOT NULL AND profile_complete = 0;`
- Entries never linked: `... WHERE patient_id IS NULL;`

## FP List (No ID) = clients registered without an ID (migration 019)

FP Registrations > Register new client first asks "Does the client have an ID?". **Yes** = the full
registration above. **No** = the short form (names, sex, date of birth as day / month / year, phone,
why no ID, current FP method, address) saved in the module's own table `fp_no_id_clients`, managed on
the sidebar page **FP List (No ID)** (cards, method tags, search, filters, Edit, Start consultation,
Reactivate).

- **Table / migration.** `fp_no_id_clients` is defined once, in `api/_noid_schema.php`
  (`fp_noid_ddl()` + `fp_noid_added_columns()`), and used by BOTH `db/migrations/019_no_id_clients.php`
  and `api/noid.php` (which creates / upgrades the table on first use). The migration is idempotent:
  creates the table, or only adds what an earlier release lacked (`method` column, `patient_id`
  index); existing rows are never touched. `verify()` makes `?action=adopt` work for a centre that
  already has the table.
- **Deployment (every centre, in this order):** `git pull` -> `db/migrate.php?action=up` (019 must show
  as applied) -> `db/selftest.php`. A centre that skips the migration still works - the API creates the
  table the first time FP List (No ID) or the "No ID" form is opened - but the ledger and the daily
  health check will show 019 as pending until `?action=up` is run. Hard-reload (Ctrl+F5) after
  deploying: the page scripts are versioned (`fp-noid.js`, `fp-noid-list.js`).
- **Both folders.** Like every module file: deploy to `hie\medisoft\fp\` and the standalone
  `htdocs\fp\` copy (see "Two synced copies"). The standalone copy runs in demo mode and never touches
  the database, so 019 is needed only where the live module runs.
- **Never edit 019 after release** - add 020 for any further column; put the new column in
  `fp_noid_added_columns()` as well as `fp_noid_ddl()`.
- **What Start consultation writes (host tables).** The FIRST start for a client creates a Medisoft
  `patients` row (insurance PRIVE, temporary UPID in the YYMMDD-NNNN-NNNN format) and `upid_patients`
  (document type `TEMPID`), and links it (`fp_no_id_clients.patient_id`); every start enrols the
  client in `fp_enrollments` and queues today's FP entry in `clientts` (service 4) when not queued.
  This is the same write set as `api/registry-link.php`; code in `api/noid.php` (action `start`).
- **Checks.** `SELECT client_code, full_name, patient_id FROM fp_no_id_clients;` - rows with a
  `patient_id` have been started at least once. `SELECT version, name FROM fp_schema_migrations
  WHERE version = '019';` confirms the migration ran.
