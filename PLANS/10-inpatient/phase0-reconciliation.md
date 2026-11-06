# Inpatient module — Phase 0 reconciliation (25 Oct 2026)

Read against this tree (`/opt/lampp/htdocs/hie/medisoft`), the fork copy of `PLANS/10-inpatient/inpatient-requirements.md`, `PLANS/06-mental-health/mental-health-requirements.md`, and a read-only look at `kinyinya_25`. The earlier Hospitalization project and `C:\xampp\htdocs\ipd\` are not on this machine. Where that prototype is unavailable, the 7 Oct 2026 requirements and the live schema win. Nothing in this pass was written to `kinyinya_25`.

## What already exists and is reused

- Care shell: `care/worklist.php`, `care/js/care-modal.js`, `care/js/care-profiles.js`, `care/css/hearts.css`, `care/sections/sidebar.php`. The shared bar is nine steps. Position 4 is `nav-imci-tab`. Dental and mental health change that step's label and mount an internal sidebar. They do not add a tenth step.
- Shared History: `care_visit_history` via `db/migrations/care/001_care_visit_history.php`, `VisitHistoryModel`, `app/api/care/history.php`.
- Migration runner: `ModuleMigrationModel` (dental, care, nutrition, mental) and Settings → Database Migrations (`settings/migrations.php`, `MigrationAdmin`). Maternity keeps its own runner. Clinical pages do not apply schema.
- Hospitalisation order: `app/api/order_hospitalized.php` inserts `orders` (`type = hospitalisation`, quantity = nights, minimum 1) and `hospitals`. The JSON id is `id_hosp`.
- Prescriptions: `orders.type = med` and `posologies` (`posologie`, `duration`, `date`). The MAR must not write those tables.
- Vitals: `vital_sign` (`vital_id` as in `care/api/lib/host.php`). Progress notes: maternity `progress_note`, written by `labour-guide/progress_api.php` (columns `practitioner`, `assessment`).
- Acts already in the catalogue: `161` Oxygen therapy per hour, `89` Oxygen administration, `164` MORGUE PER DAY, `165` COMPLETE AUTOPSY ACT. Billing still goes through `Orders::insertOrder` (the actes endpoint's model) and only after confirmation.
- Settings is administrator-only (`users.post = admin`). There is no separate About page for module migrations. `settings/version.php` is an unfinished legacy screen and is not the migration control.

## What was missing

Rooms, beds, a stay record, transfers, a medication-administration record, an admission link for repeated vitals, oxygen hours, therapy sessions, a ward page, a census, and a stay-level discharge. No `ipd_` table. No `care_physical_exam` table. No service row named Inpatient, IPD, or Hospitalisation. Services are 1–18. Hospitalisation is a step inside the care modal, not a queue.

## How this module sits on the care architecture

- An admission is one `ipd_admission` row per host `hospitals.id_hosp` (the live primary key; there is no `hospitals.id`). `ward_order_id` stores `orders.order_id`.
- Opening the host hospitalisation order is idempotent: the same `id_hosp` returns the same admission. A second open stay for the same patient, or the same bed, is rejected.
- `care/ipd.php?admission=N` is the stay (MAR, observations, progress notes, oxygen, therapy, discharge). `care/ipd-census.php` is the ward overview.
- The care modal is not rebuilt. From the ward page, "Open today's consultation" opens `opd/opd-adult.php` with `?ipd=N` only when that admission belongs to the patient on the page. That request alone renames step 4 from Screening to Inpatient and mounts admission, shared History, and the physical exam inside it. Dental, mental health, nutrition, ANC, maternity, and ordinary OPD keep their current labels.
- History and the physical exam use `care_` tables. The MAR, vitals, progress notes, and the bill stay in the host tables.

## Migrations

Registered as module `ipd` on `ModuleMigrationModel` (ledger `ipd_schema_migrations`, files `db/migrations/ipd/`). It runs after Care, because the physical exam is `db/migrations/care/002_care_physical_exam.php`. Apply and adopt stay on Settings → Database Migrations. `app/api/ipd/migrate.php` is the same runner the other modules expose. Opening a clinical page does not migrate.

## Conflicts with the requirements text

| Requirement text | Live system | What was implemented |
|---|---|---|
| `hospitals.id` | Primary key is `id_hosp`. The API already returns `id_hosp`. | `ipd_admission.hospitals_id` stores `id_hosp`. |
| `orders.id` | Primary key is `order_id`. | `ward_order_id` stores `order_id`. |
| PUT `order_hospitalized.php` closes the stay | PUT sets `orders.deleted = 1`. It does not change `hospitals.exit_date`. `exit_date` is the planned exit written at admission and is NOT NULL. | Discharge calls a new `Hospitalized::setExitDate`. The old PUT is unchanged. Quantity and price are not updated. |
| Screening tab for "the inpatient service" | There is no inpatient service id. | The label changes only for a consultation opened from a linked admission (`?ipd=`). |
| Nurse-confirmed MAR clocks | No confirmed ward schedule is in the repo or the database. `posologies` on this database currently has no rows to copy a local habit from. | Times come only from `care/config/ipd-catalogue.json`, marked `proposed`. `1-0-1` is 08:00 and 20:00, which is not the clock used for `1-1-1`. A posology that is not listed is left unscheduled. |
| HMIS inpatient section | Not identified. `hospitalisation_report.php` is a per-patient bill printout, not a register. | A register of admissions, discharges, deaths, nights, ward, and insurance was added. No HMIS form was invented. |
| `C:\xampp\htdocs\ipd` prototype | Not on this machine. | Not used. |

`admitting service` and `presumptive diagnosis` are required by the field list and were not columns in the sketch. They are `service_id` and `presumptive_diagnosis` on `ipd_admission`.

## Left unresolved on purpose

- The nurse-in-charge has not confirmed administration clocks. The catalogue status stays `proposed`.
- No HMIS inpatient specification was found, so no HMIS report was built.
- BP status is stored only when a clinician types a note. It is not auto-graded. Existing IITT limits stay on the consultation modal.
- MUAC is stored in `vital_sign` vital 27 as the number entered, labelled mm, with no conversion.
- Oxygen quantity on `orders` is an integer. The screen shows exact hours and the whole-hour quantity before anyone confirms the act. Act 161 is offered because it is already in `acts`. It is not inserted by migration.
- Morgue (164) and autopsy (165) are offered as existing acts. Nothing inserts them on death.
- Who may sign the ward record, how many beds the centre has, and whether oxygen is billed per hour in practice are still centre questions. Rooms start empty until an administrator adds them.
