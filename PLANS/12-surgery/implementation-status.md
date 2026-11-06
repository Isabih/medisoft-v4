# Surgery (service 8): implementation status

2 Nov 2026. Companion to `surgery-requirements.md` (the drafted spec). **Nothing is committed or deployed. No migration has
been run on the dev DB `kinyinya_25` or any facility DB** — only on the scratch DB `kinyinya_25_sgtest`.

## 1. How OPD Adults is built (the reference) and how Surgery reuses it

| OPD Adults | Surgery |
|---|---|
| Launcher tile → `care/worklist.php?service=1` (shared worklist, adult profile from `care/config/worklist-profiles.php`) | Tile → `care/worklist.php?service=8`; same adult profile; "Open care" → `opd/surgery.php` |
| `opd/opd-adult.php`: `care/sections/sidebar.php` + `navbar.php`, patient header (`opd/sections/patient.php`), triage strip (zone, complaints, NC/AC, CHW), action bar, screening stepper, invoice, care modal | `opd/surgery.php`: the same page (generated from it), the same includes — not modified, not copied |
| Care modal (`care/js/care-modal.js`): 12 steps; step 4 = Screening (fever, outcome, TB, HIV, eye, STI/nutrition, NCDs, registration) | Same 12 steps, same order; step 4 labelled **Surgical Records**: internal sidebar = *Screening* (OPD's own, moved whole) + 9 surgical sections |
| Profile `adult` (`care/js/care-profiles.js`): IITT limits, fever todo, outcome, vitals gate 3–11 | Profile `surgery` = adult + hooks, registered by `care/js/surgery-modal.js` (care-profiles.js untouched) |
| Saves: host `APIs/opd/*.php`, `app/api/*` (orders, vitals) | Same for everything shared; surgical record → `app/api/surgery/procedure.php`; history → shared `app/api/care/history.php` |
| Triage → `vitals/js/triage.js` route 1 → opd-adult.php; Complete → `app/views/complete_token.php` | Route 8 → `opd/surgery.php`; Complete returns to `opd/surgery.php` |

## 2. Files

**Created**
- `opd/surgery.php` — the page; `opd/sections/surgery.php` — hidden markup of the sections
- `care/js/surgery-modal.js`, `care/css/surgery.css`, `care/config/sg-catalogue.json`
- `app/api/surgery/{_api,procedure,migrate,selftest}.php`, `app/controllers/surgery/SurgicalRecordController.php`
- `app/models/surgery/{SurgeryAccess,SurgeryCatalogue,SurgeryRules,ProcedureModel,SurgerySelftestModel}.php`
- `db/migrations/surgery/001_sg_core.php`
- `tests/surgery/{_bootstrap,make_scratch_db,rules_test,migration_test,backend_test}.php`, `tests/surgery/README.md`,
  `tests/surgery/ui/{serve.sh,run_ui.sh,run_ui.js,reset.php,sql.php}`
- `PLANS/12-surgery/{surgery-requirements,implementation-status}.md`

**Modified (one-line, opt-in additions; renders of other services verified identical)**
- `care/api/hz_clinical.php` — `HZ_SURGERY_SERVICES = [8]`, `hz_is_surgery_service()`; `hz_is_adult_service()` also true for 8
- `care/worklist.php` — service 8: "Open care" → `opd/surgery.php`, under-5 hint
- `vitals/js/triage.js` — route 8 → `opd/surgery.php`
- `app/views/complete_token.php` — redirect for 8 → `opd/surgery.php`
- `applications1x.php` — SURGERY tile → `care/worklist.php?service=8`
- `app/models/care/VisitHistoryModel.php` — `SERVICES = [8, 9, 11]`
- `app/models/care/ModuleMigrationModel.php` — module `surgery` (prefix `sg_`, requires `care`)
- `app/models/care/MigrationAdmin.php` — Settings self-test dispatch for `surgery`

`opd/opd-adult.php` and `care/js/care-profiles.js` are **not** modified. `consultation/consultation.php` is left in place (no longer linked for 8).

## 3. Database (migration `surgery` 001; ledger `sg_schema_migrations`)

- `sg_procedure` — one row per procedure (patient_id, visit_date, service_id 8, order_id/act_id of the billed act, the §3 fields,
  status, completed/reopened/deleted audit). Indexes: visit (patient, date, service, deleted), date, order. CHECK on every code.
- `sg_checklist` — (procedure_id, item_code) PK → response 1/2/3; FK → `sg_procedure` (the only FK; none into host tables).
- Shared History: existing `care_visit_history` (care 001) — Surgery requires the `care` module.

Per centre, after `git pull` (needs localhost or an admin/titulaire session):
1. `GET app/api/surgery/migrate.php` → status (or Settings → Database Migrations: "Surgery")
2. if `care` is pending: apply it first (`app/api/dental/migrate.php?module=care&action=up&confirm=yes` or Settings)
3. `POST app/api/surgery/migrate.php?action=up&confirm=yes` (Content-Type: application/json, body `{}`)
4. `GET app/api/surgery/selftest.php` → 0 FAIL (2 WARN expected: sign-off, HMIS)
Until step 3 the page opens, the shared consultation works, and Surgical Records says "The surgery tables are not installed".
Rollback: `action=down` (backup written first) and, if wanted, revert the five routing lines above to `consultation/consultation.php`.

## 4. Tests (2 Nov 2026)

| Suite | Result |
|---|---|
| `tests/surgery/rules_test.php` | 77 / 77 |
| `tests/surgery/migration_test.php` (scratch) | 30 / 30 |
| `tests/surgery/backend_test.php` (scratch) | 62 / 62 |
| `tests/surgery/ui/run_ui.sh` (real pages + endpoints, headless Chromium, scratch copy) | 78 / 78 |
| Dental rules / backend · Mental rules / migration / backend (rebuilt `_dntest`) | 115 · 82 · 26 · 34 · 45 — all pass |
| Dental migration | 27 / 28 — the failure predates this work: it expects one pending `care` migration, `care` 002 (inpatient, commit 75473994) makes two |
| HEAD vs working tree renders: `opd-adult.php` services 1/3/9/11/13, worklist 1/7/9/11, reports 1, worklist API 1/13 | identical except server port and lang cache-buster |
| Anonymous `app/api/surgery/{procedure,selftest,migrate}.php` on Apache | 401 |
| Settings → migrations | lists Surgery (requires Care); self-test 10 pass / 2 warn / 0 fail |

**Not done:** a live test in a logged-in browser on a real exercise DB with a real Surgery patient (needs the DB and patient named,
and the migrations run there).

## 5. Known limits and open items

- Clinical content is a **draft** (spec §6 S2–S4): sign-off by a surgeon / titulaire needed; `clinical_signoff.confirmed` is false.
- No HMIS surgery section (S7), no printable operative note (S8), follow-up not booked in the host appointment book (S6).
- Pre-existing host issues seen identically on OPD Adults (not changed): the shared top navbar is wider than a phone
  (615 px at 390 px); `app/views/manage_consult.php` inline BMI script throws on a null element; the patient card's
  "Service" comes from an undated queue row (can name another service).
- `tests/dental/migration_test.php` expectation is stale (see §4).
