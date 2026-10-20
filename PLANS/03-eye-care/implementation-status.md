# Eye-care - implementation status (22 Oct 2026)

Service 3 (`services.id = 3`, named OPHTALMOLOGY by the host; every screen says **Eye-care**).
Built as its own module, `eye/`, the way `fp/` is built. Launcher tile **EYE-CARE** -> `eye/index.html`.

## What was wrong with the first attempt, and what replaced it

The first build put an eye profile inside the shared OPD care-modal (dental-care as the template). The requirements
(eBuzima eye form, sections 2.1 - 2.4) did not appear as their own screens, and the user asked for the family-planning
pattern instead. That build is **retired**: its files were moved to `_to_delete/eye-care-modal-build-2026-10-22/` and the
host files it had edited were restored (see "What changed in host files").

## The module (`eye/`)

| Part | Files |
|---|---|
| Screens (standalone SPA, FP's CSS tokens and shell) | `index.html`, `assets/js/{worklist,consultation,register,app,api,helpers,navigation}.js`, `assets/css/*` |
| API (JSON envelope `{ok,data}`, session 401 `auth`, role 403 `role`) | `api/{session,catalogue,worklist,client,visit,complaints,assessment,register}.php`, `api/config.php` |
| Rules and storage | `lib/Eye{Rules,VisitModel,ComplaintModel,AssessmentModel,Record,Selftest}.php`, `config/eye-catalogue.json` |
| Database | `db/migrate.php` (runner, ledger `eye_schema_migrations`), `db/migrations/001_eye_core.php`, `002_eye_visit_completion.php`, `db/selftest.php`, `db/RUNBOOK.md` |
| Tests | `tests/endpoint_test.py` (57), `tests/run_ui.js` (68), `tests/README.md`, `tests/harness/*` |

Screens: **Worklist** (service-3 queue of the day, record status Not started / In progress / Completed, distance vision of the
worse eye), **Consultation** in five steps (Visit, Complaint, Eye assessment, Treatment, Review & close), **Eye Register**
(period, KPIs, search, CSV, print).

## Requirements traceability (eBuzima eye form)

| Requirement | Where |
|---|---|
| 2.1 One select: Campaign / Regular Consultation | step 1, `eye_visit.context` (1 / 2) |
| 2.2 Presenting eye complaint: each symptom ticked + affected eye RE / LE / BE / None; 28 flat eBuzima lines, grouping kept in the UI; Other symptoms = required free text | step 2; `eye_complaint` (leaf code 1-24 + eye); `eye_visit.other_symptoms`; a ticked symptom without an eye blocks completion; Other with no text is held back and not saved |
| 2.3 WHO eye assessment, 11 items, right and left eye separately (items 3 and 4 asked once, written to both eyes) | step 3; `eye_assessment` (item_no, right_code, left_code); nothing pre-answered; "not assessed" is stored as absence |
| 2.4 Prescribed to (Eyewear / Ocular pharmacotherapy / Both), treatment/action taken, education | step 4; `eye_visit.treatment_type`, `treatment_action`, `education` |
| 3 Visit, diagnosis, medicines, consumables, outcome, bill already live on service 3 | not duplicated: header button **Medisoft consultation** opens `opd/opd-adult.php?service=3&client_id=..&date=..`; the module shows Medisoft's diagnoses of the day read-only |
| Tables through migrations | `eye_visit`, `eye_complaint`, `eye_assessment` (001), completion columns (002) |
| The term "eye-care" everywhere | screens, files, tiles and docs; only the host's own `services.service` value still says OPHTALMOLOGY |

Design rules kept: nothing defaulted to normal; no referral / urgency derived (decision D1); a completed record is read-only
until reopened; every save shows Saving / Saved / **NOT saved + Retry**, and the screen locks if the record cannot be loaded.

## What changed in host files

Kept (display name only): `applications1x.php` (tile EYE-CARE, now `eye/index.html`), `care/api/hz_clinical.php`
(`hz_is_eye_service`, `hz_service_label`), `care/worklist.php` (service dropdown and title use the label),
`care/sections/orientation-modal.php` and `transfer-banner.php` (service names shown as Eye-care).

Restored to their originals: `opd/opd-adult.php`, `care/js/care-profiles.js`, `care/js/worklist.js`, `care/js/reports.js`,
`care/reports.php`, `care/config/worklist-profiles.php`, `app/models/care/ModuleMigrationModel.php`.
`care/worklist.php?service=3` still works as Medisoft's ordinary worklist for the host consultation.

## Per centre (after git pull)

1. `eye/db/migrate.php?action=up` on the server (centres that already have the `eye_` tables from the first build: `?action=adopt` first, then `?action=up`).
2. `eye/db/selftest.php` -> OK (one expected WARN: question wording not yet signed off clinically).
3. Open the EYE-CARE tile. Details: `eye/db/RUNBOOK.md`.

## Verified

Scratch MariaDB, real PHP endpoints, headless Chromium at 1366x768 and 1024: 57 endpoint + 68 UI checks pass; migration paths
tested: fresh, adopt of existing tables, repeat run, "tables not installed" state. NOT yet verified: a live run on the real
Medisoft database with real sessions (the user's live test is the next step).

## Open questions / next

- Clinical sign-off of the question banks (eye nurse / Festus) - `clinical_signoff.confirmed` is false.
- Which posts may write the record (now nurse, midwife, doctor, admin, titulaire; manager and accountant read the register only).
- Optional: rename `services.service` 3 to Eye-care in the host database; bring medicines and billing inside the module.
- Eye-care HMIS section is not established (decision D6); the register has no HMIS part.
