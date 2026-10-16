# Nutrition (service 18): architecture / reuse map and requirements checklist

16 Oct 2026. Companion to `nutrition-requirements.md` (the spec, copied here from the handover). Written after
reconnaissance and before the rework of the first version (commit `965c6514`, 15 Oct), which was built as a
stand-alone module under `care/` and did not follow the Dental pattern.

## 0. What could not be found

| Referenced | Finding |
|---|---|
| `PLANS/06-mental-health/mental-health-requirements.md` (method + house rules §7) | **Not on this machine** (searched the repo, `htdocs`, Desktop, Documents, Downloads). `PLANS/` holds `01-shared` and `08-dental` only. The Dental spec also defers to it, so its rules are taken from what Dental *implements* (§3 below). |
| Mental Health module code | None. Service 11 is a plain adult queue on `opd/opd-adult.php`. Dental (service 9, `PLANS/08-dental`) is the only implemented module of this family and is the model followed. |

## 1. Service 18

| Check | Result |
|---|---|
| `services` on `zaza` (dev) | **18 = NUTRITION already present** (added by someone between 15 and 16 Oct; it was not there on 15 Oct). |
| `services` on `kayanga`, `kinyinya` | max id 17: no 18. |
| `clientts.service_id = 18` | 0 rows on all three databases: no visit has ever been queued under 18. |
| Code already using 18 | `app/views/complete_token.php:87` (redirect to `opd/opd-adult.php`), `opd/opd-adult.php:69,86` (routing), `care/api/hz_clinical.php` `HZ_ADULT_PAGE_SERVICES`, `app/views/manage_consult.php:392`, and the **INTER-TRANSFER** launcher tile (`care/worklist.php?service=18`). None of these had a `services` row behind them. |
| Decision | 18 is used for Nutrition (catalogue row on `zaza`; registered on other centres by `app/api/nutrition/register_service.php`). Code resolves the id **by name** (`NUTRITION`) from `services`, never as a literal. The INTER-TRANSFER tile pointed at 18 and would now open the Nutrition queue: it is hidden (commented, as other retired tiles are) and **flagged for Festus**. |

## 2. Reuse map: what Nutrition uses from the host / shell

| Need | Reused as is | Nutrition adds |
|---|---|---|
| Queue, reception → triage → consultation | `clientts`, triage, `complete_token.php` (already routes 18 → `opd-adult.php`) | — |
| Worklist | `care/worklist.php?service=18` (adult profile, `api/worklist.php` untouched) | profile `extra` endpoint (arm chip, last degree, next RDV, MUAC/oedema), like Dental's `dn_worklist_extra.php` |
| Consultation page | `opd/opd-adult.php` + care modal (Overview, Vitals, Complaints, Screening incl. Dépistage Nutrition / HIV / TB, Diagnosis, Treatment with host dispensing + invoice, Acts, Notes, Outcome) | profile `nutrition` (`care-profiles.js`) + `care/js/nut-modal.js` + `opd/sections/nutrition.php`, through the engine's opt-in hooks (`extend`, `todo`, `overviewRows`, `stepIcons`, `gateRange`); **age redirect to PCIME skipped for the nutrition service only** (spec Phase 3) |
| Weight, height, MUAC | host Vitals step (`app/api/opd/save_input_vitals.php`) | `nut_anthro` stores the computed indices; inside a visit it reads the day's host vitals (no second entry); recumbent, head circumference, oedema are the only extra inputs |
| Products / stock | host Treatment › Medication (`orders`, stock, `posologies`) | `nut_distribution` references `orders.order_id`; never moves stock |
| Appointment | — (`appointement` is never written, as Dental D7) | `next_rdv` on the follow-up rows |
| Schema runner | `app/models/care/ModuleMigrationModel.php` (prefix guard, ledger, backup, adopt/up/down) | module `nutrition` → prefix `nut_`, `db/migrations/nutrition/` |
| API envelope, auth, CSRF | Dental's `_api.php` pattern: `api_auth_guard.php`, JSON-only POST, `{ok, error}` | `app/api/nutrition/_api.php` |
| Write roles | `DentalAccess` pattern | `app/models/nutrition/NutritionAccess.php` (same role list, pending confirmation) |
| Reports | `care/reports.php?service=N` tabs (Dental register tab) | Nutrition register tab there; programme reports on `care/nut-reports.php` |
| Patient search | `care/api/patient_search.php` | — |
| Tests | `tests/dental/` (rules, migration, backend on a scratch DB, UI) | `tests/nutrition/` |

## 3. House rules applied (from the Dental implementation, MH doc unavailable)

Login checked on the server; writes need a clinical role; writes are JSON POST only (CSRF); allow-listed
fields; prepared statements; no foreign key into host tables; migrations can only touch `nut_*` (guard);
backup before each migration; a failed read never looks like an empty record; "not measured" is a dash;
a z-score is always shown with the age and sex it was computed for; thresholds and WHO tables are data with
a cited source; host tables are written only through host endpoints; `appointement` is never written.

## 4. Requirements checklist (DB · backend · UI · test)

Status after the rework is kept in `implementation-status.md`.

| # | Requirement (spec §) | DB | Backend | UI | Test |
|---|---|---|---|---|---|
| 1 | Z-score engine, WHO 2006/2007 tables cited (2.1, D2) | — | `NutritionGrowth` | live panel | rules_test |
| 2 | Classification as data, eBuzima table, D3/D4 flagged (App. C) | — | `NutritionRules` + `nut-catalogue.json` | — | rules_test |
| 3 | Enrolment, arms, conditional fields, discharge, one open episode (2.2, D5) | `nut_enrolment` | enrolment.php | modal step + patient page | backend_test |
| 4 | Malnutrition follow-up, one per visit (2.3) | `nut_followup`, `nut_anthro` | followup.php | modal step | backend_test |
| 5 | Distribution ledger on a live `orders` row (2.4, D6) | `nut_distribution` | distribution.php | Treatment detail | backend_test |
| 6 | FBF Women month (2.5) | `nut_fbf_month` | fbf.php | modal step | backend_test |
| 7 | FBF Children month, eligibility (2.6) | `nut_fbf_month` | fbf.php | modal step | backend_test |
| 8 | Referral from any profile's Overview (2.7, D7) | `nut_referral` | referral.php | Overview action, all profiles | backend_test + UI |
| 9 | Growth monitoring register + visits + corrected age (2.8) | `nut_growth`, `nut_growth_visit` | growth.php, growth_visit.php | `care/nut-growth.php` | backend_test |
| 10 | Growth chart, inline SVG (D8) | — | chart.php | patient page | backend_test |
| 11 | Special charts (Fenton, Down, Turner, Brooks CP) (2.8, D8) | — | **not built**: no sourced reference data in the tree | note shown | — |
| 12 | Service row 18, by name (D1) | `services` (host, via register_service.php) | `NutritionService::id()` | launcher tile | migration_test |
| 13 | Worklist profile: arm, degree, next RDV, MUAC/oedema (Phase 4) | — | worklist_extra.php | worklist chips | UI |
| 14 | Programme page: active by arm, due, overdue, defaulters, referred (Phase 3) | — | programme.php | `care/nut-programme.php` | backend_test |
| 15 | Reports: register, Distribution, FBF monthly, growth summary (Phase 5) | — | report.php | `care/nut-reports.php` + reports.php tab | backend_test |
| 16 | HMIS nutrition (D9) | — | **not built** until the format is given | note shown | — |
| 17 | Selftest (Phase 6) | — | selftest.php | reports tab | run |
