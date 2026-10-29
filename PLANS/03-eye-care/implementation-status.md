# Eye-care - implementation status (22 Oct 2026, updated: menus, client pop-up, appointments)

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
| Screens (standalone SPA, FP's CSS tokens and shell) | `index.html`, `assets/js/{worklist,consultation,register,list,appointments,dashboard,client-register,clientpopup,picker,app,api,helpers,navigation}.js`, `assets/css/*` |
| API (JSON envelope `{ok,data}`, session 401 `auth`, role 403 `role`) | `api/{session,catalogue,worklist,client,visit,complaints,assessment,register,list,dashboard,appointments,patients,queue,registry,citizen-lookup,insurance-lookup,locations}.php`, `api/_registry.php`, `api/config.php` |
| Rules and storage | `lib/Eye{Rules,VisitModel,ComplaintModel,AssessmentModel,AppointmentModel,Record,Selftest}.php`, `config/eye-catalogue.json` |
| Database | `db/migrate.php` (runner, ledger `eye_schema_migrations`), migrations `001_eye_core`, `002_eye_visit_completion`, `003_eye_appointment`, `db/selftest.php`, `db/RUNBOOK.md` |
| Tests | `tests/endpoint_test.py` (191), `tests/run_ui.js` (122), `tests/README.md`, `tests/harness/*` (seed.sql, reset.sh, ...) |

## Menus (added 22 Oct, same as Family planning)

Sidebar: **Dashboard**, **Worklist**, **Eye-care List**, **Appointments** (badge = overdue + due today), **Consultation**, **Eye Register**.

- **Eye-care List** - every client ever seen in Eye-care; six clickable cards (All, Seen this month, New this month, Next appointment booked,
  Appointment overdue, Seen in a campaign), search, sort (name / last visit / first visit / most visits / next appointment), paging 10/25/50.
  Server-side paging; the cards always describe the whole list.
- **Appointments** - Monday-first month calendar, chips (Booked in month, Overdue, Next 7 days, Busiest day), day list with paging, reschedule
  (+1 week / +4 weeks), Attended, Cancel booking, Open consultation. A scheduled date in the past becomes missed (rollover).
  Table `eye_appointment` (migration 003); types Follow-up / Eyewear review / Medication review / Other (catalogue). Completing a client's eye record marks
  due bookings attended; reopening reverts that. The **Next visit** block in the Treatment stage of the consultation books / changes / cancels the booking.
- **Dashboard** - clients seen, visits, new clients, completed records; distance vision of the worse eye, presenting complaints, prescribed-to (only what
  was recorded; no good/bad colouring, nothing judged); 6-month trends; care priorities (click to the right page); consultation context; appointments.
- **New / search client** button (Worklist, Eye-care List, Appointments, Consultation) -> pop-up with a search box (name, UPID or phone, 2+ characters, whole
  Medisoft register) and a **Register new client** link that shows the registration form (port of FP's: NIDA lookup, insurance MUSA/RSSB/MUTUELLE/PRIVE/PRISONER,
  address chain, duplicate detection, TEMPID/UPI). Result rows: *Add to today's queue* / *Open consultation*. A registered client is in Medisoft and today's
  Eye-care queue; the Worklist is shown with a toast naming the token.
- **New consultation** button next to it -> the Consultation page + a "Today's Eye-care queue" picker (All / Not started / In progress / Completed + search of
  the whole register; a client outside the queue is added after confirmation). Consultation "Change client" opens the same picker.
- Roles: manager and accountant see only Dashboard and Eye Register (the server answers 403 on everything else).

**Host-table writes (changed from "read-only")**: the eye *record* code still never writes Medisoft tables. Two entry points do, exactly as reception and FP do:
`api/registry.php` (`patients`, `upid_patients`, `clientts`, one transaction, rollback on failure) and `api/queue.php` (`clientts`).

## Requirements traceability (eBuzima eye form)

| Requirement | Where |
|---|---|
| 2.1 One select: Campaign / Regular Consultation | step 1, `eye_visit.context` (1 / 2) |
| 2.2 Presenting eye complaint: each symptom ticked + affected eye RE / LE / BE / None; 28 flat eBuzima lines, grouping kept in the UI; Other symptoms = required free text | step 2; `eye_complaint` (leaf code 1-24 + eye); `eye_visit.other_symptoms`; a ticked symptom without an eye blocks completion; Other with no text is held back and not saved |
| 2.3 WHO eye assessment, 11 items, right and left eye separately (items 3 and 4 asked once, written to both eyes) | step 3; `eye_assessment` (item_no, right_code, left_code); nothing pre-answered; "not assessed" is stored as absence |
| 2.4 Prescribed to (Eyewear / Ocular pharmacotherapy / Both), treatment/action taken, education | step 4; `eye_visit.treatment_type`, `treatment_action`, `education` |
| 3 Visit, diagnosis, medicines, consumables, outcome, bill already live on service 3 | not duplicated: header button **Medisoft consultation** opens `opd/opd-adult.php?service=3&client_id=..&date=..`; the module shows Medisoft's diagnoses of the day read-only |
| Tables through migrations | `eye_visit`, `eye_complaint`, `eye_assessment` (001), completion columns (002), `eye_appointment` (003) |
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
   Centres already running the module: `?action=up` again - **migration 003** creates `eye_appointment`. Until then the Appointments page, the Next visit block and the
   appointment columns say "not installed" and stay empty.
2. `eye/db/selftest.php` -> OK (one expected WARN: question wording not yet signed off clinically).
3. Open the EYE-CARE tile. Details: `eye/db/RUNBOOK.md`.

## Verified

Scratch MariaDB, real PHP endpoints, headless Chromium at 1366x768, 1024 and 768 (no sideways scroll on any page or on the pop-up): **191 endpoint + 122 UI checks pass**,
selftest OK; migration paths tested: fresh, adopt of existing tables, repeat run, "tables not installed" and "migration 003 not applied" states. The UI test registers a
client through the pop-up, adds a client to the queue, picks from the New consultation picker, books / reschedules / cancels a next visit, and checks the manager role.
NOT yet verified: a live run on the real Medisoft database with real sessions (the user's live test is the next step); the NIDA / insurance lookups were checked only
against the scratch harness (they call the same hosts as FP).

## Open questions / next

- Clinical sign-off of the question banks (eye nurse / Festus) - `clinical_signoff.confirmed` is false.
- Which posts may write the record and use the client pop-up (now nurse, midwife, doctor, admin, titulaire; manager and accountant read Dashboard and Register only).
- Optional: rename `services.service` 3 to Eye-care in the host database; bring medicines and billing inside the module.
- Eye-care HMIS section is not established (decision D6); the register has no HMIS part.
- A manual "Attended" on an appointment sets the attended date to today, so reopening a record completed today reverts it to scheduled (documented edge, harmless).
