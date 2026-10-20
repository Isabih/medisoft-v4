# Eye-care (service 3): implementation status

Built from the Zen to Festus handover of 7 Oct 2026. The word is "eye-care" everywhere a user can read it. The host table value `services.service = 'OPHTALMOLOGY'` is not changed; screens show "Eye-care" through `hz_service_label()` (display only).

**24 Oct 2026, direction changed:** Eye-care is built like Dentistry again: a profile inside the shared care modal (`opd/opd-adult.php?service=3`), launched from the EYE-CARE tile into `care/worklist.php?service=3`. The standalone `eye/` module (list, appointments, dashboard, New/search client pop-up, New consultation picker, `eye_appointment`) built on 22 Oct is retired: moved, not deleted, to `_retired/eye-standalone-2026-10-22/`. Menus are the same as Dentistry's care shell: Worklist and Reports (with the Eye register tab).

## 1. What exists now

| Piece | Where |
|---|---|
| Catalogue (24 symptoms, 8 groups, 11 assessment items, contexts, eyes, treatment types) | `care/config/eye-catalogue.json`, read by PHP and JS. `clinical_signoff.confirmed` is `false` until Festus / the eye nurse confirm it. |
| Tables `eye_visit`, `eye_complaint`, `eye_assessment` | migration `db/migrations/eye/001_eye_core.php`, ledger `eye_schema_migrations`, runner `app/api/eye/migrate.php` (module `eye` added to `ModuleMigrationModel`) |
| Back end | `app/models/eye/*`, `app/controllers/eye/EyeController.php`, endpoints `app/api/eye/{visit,complaints,assessment,migrate,selftest}.php` |
| Care-modal profile `eye` | `opd/sections/eye.php`, `care/js/eye-modal.js`, `care/css/eye.css`, `PROFILES.eye` in `care/js/care-profiles.js`; wired in `opd/opd-adult.php` |
| Worklist chips | `care/api/eye_worklist_extra.php` ("Campaign"; "Vision <band>" from the worst eye once a distance test is answered) |
| Eye register tab (reports) | `care/api/eye_register.php`, `care/reports.php`, `care/js/reports.js`; no HMIS; unavailable data shows dashes, never zeros |
| Settings page (admin) | `settings/eye_deployment.php`, card on `settings/index.php`, "Eye-care Deployment" in `settings/layout/sidebar.php`, read-only `app/api/eye/summary.php`. Same shape as the HIV and NCD deployment pages: module files, wiring, EYE-CARE tile, backup folder, table / migration counts, selftest, who may write. Installs / updates the tables itself (backup first); a database with tables but no ledger asks for Adopt; a missing table with the ledger present is reported, never re-created. |
| Wording "Eye-care" | `applications1x.php` tile, `hz_service_label()` in `care/api/hz_clinical.php`, worklist, reports, transfer dialog and banner |

## 2. Behaviour worth knowing

- Consultation context defaults to Regular. The row is only created when something is saved for a patient who is in the service-3 queue that day.
- Complaints: 24 leaf symptoms, each with RE / LE / BE / None. A ticked symptom without an eye is saved as "not stated" and flagged in the To-do list, never defaulted. "Other symptoms" needs text; it is held back from saving until described.
- Assessment: NULL = not assessed. No answer is defaulted to normal. Items 3 and 4 are asked once and stored for both eyes. Clicking the selected answer clears it. A failed save reverts the control and says "NOT saved" with Retry.
- No referral hint, no "normal" and no urgency is derived from any answer (D1). The worklist chip shows the recorded answer and says which eyes were assessed.
- Write roles: doctor, nurse, midwife, admin, titulaire (`EyeAccess::WRITE_ROLES`). Others get a read-only note. Migrations: admin / titulaire session or localhost.
- Nothing in `care/` writes a host table. The module has no foreign key into host tables.

## 3. Per-centre commands

Easiest: sign in as admin and open **Settings → Eye-care Deployment** (`settings/eye_deployment.php`). It installs or updates the tables by itself, then runs the selftest. The manual route:

1. Put the files on the centre's copy. Back up the database.
2. Run the migration (admin session, browser console on any Medisoft page; or localhost):
   `fetch('app/api/eye/migrate.php?module=eye&action=up&confirm=yes',{method:'POST',headers:{'Content-Type':'application/json'},body:'{}'}).then(r=>r.json()).then(console.log)`
   A status check is the same URL with no `action`.
3. Open `app/api/eye/selftest.php` (logged in). Expect no FAIL.

## 4. Tests (see `tests/eye/README.md`)

Run on a cloud scratch database: rules 22/22, migration 26/26, backend 96/96, endpoint 29/29, and the browser test `tests/eye/ui/run_ui.sh` 38/38. Like `tests/dental/ui`, the browser test renders the **real** `opd/opd-adult.php` for service 3 with the real `care-modal.js`, `care-profiles.js` and `eye-modal.js`; only the eye endpoints are faked in the page (`stub.js`). It checks the step order (Eye assessment right after Screening), the vitals gate, where each block lands, the 24-symptom grid, the held-back "Other symptoms", the 11 questions (both-eyes items answered once), clear-on-second-click, NOT saved + Retry with rollback, context default / Campaign, treatment type, action, education and the Overview rows. Also confirmed in the real page: Dentistry (service 9) and Adult (service 1) keep their own steps; the Eye-care worklist shows the "Campaign" and "Vision < 6/12" chips; the Eye register tab fills from `eye_register.php`.

## 5. Live test on the exercise database (requirements §6)

1. Run the migration and selftest (section 3).
2. Put a test patient in the Eye-care queue (`care/worklist.php?service=3`). Open the consultation.
3. Regular visit: three complaints including "Other symptoms" (confirm it will not save without text), assessment: right eye cannot see 6/60, left eye can see 6/12, pinhole failed on the right; treatment type eyewear; one diagnosis; drops prescribed; outcome. Reload and read every value back.
4. Check the worklist chip ("Vision < 6/60", title says which eyes were tested) and the Eye register row for the day.
5. Second patient as a campaign visit; the "Campaign" chip appears.
6. Open the other services (Adult, ANC, Maternity, Dental, PCIME) and confirm they are unchanged, then remove the test records.

## 6. Open items

- Festus / eye nurse: confirm the catalogue wording and the three distance options (`< 6/60`, `< 6/12`, `6/12 +`). Then set `clinical_signoff.confirmed` to true.
- Confirm the write roles in section 2.
- Optional: rename the host value (`UPDATE services SET service='EYE-CARE' WHERE id=3`). Not done; the screens already say Eye-care. Comment-only mentions of "ophthalmology" remain in `care/sections/complaints.php` and legacy copies.
- Out of scope, as agreed: referral hints (D1), writing the host Dépistage Œil group (D3), shared History step (D4), eyewear stock (D7), HMIS section (D6).

## 7. Backups

Every edited file has a `.bak` beside it (12 files). Delete them once the live test passes.
