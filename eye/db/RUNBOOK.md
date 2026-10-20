# Eye-care module - install and operations runbook

The module is the folder `eye/`. It reaches a centre by `git pull`; the **database** does not, so each centre
applies the migrations once with the runner below. Everything is read-only against Medisoft's own tables:
the module creates and writes only `eye_visit`, `eye_complaint`, `eye_assessment` and `eye_schema_migrations`.

## 1. Install at a centre

1. `git pull` (the `eye/` folder and the launcher tile arrive).
2. Open, on the Medisoft server itself (these pages answer localhost only):
   - `http://localhost/<medisoft>/eye/db/migrate.php` - status: what is applied, what is pending. Changes nothing.
   - `http://localhost/<medisoft>/eye/db/migrate.php?action=up` - applies every pending migration, in order.
3. `http://localhost/<medisoft>/eye/db/selftest.php` - health check. `STATUS: OK` (the one WARN about clinical
   sign-off is expected until the eye nurse / clinical lead confirms the question wording).
4. Open the **EYE-CARE** tile on the launcher (`eye/index.html`).

A centre whose `eye_` tables already exist from the earlier care-modal build: open `?action=adopt` first (it checks
the state is really there and records it without changing anything), then `?action=up` (adds the completion columns,
migration 002). A "this file differs from the one recorded" note on 001 is expected once there.

Command line instead of the browser: `php eye/db/migrate.php action=up` from the Medisoft root.

## 2. What the module stores

| Table | One row per | Holds |
|---|---|---|
| `eye_visit` | patient + date (service 3) | context (campaign / regular), other-symptoms text, prescribed to (eyewear / ocular pharmacotherapy / both), treatment/action, education, status draft/completed, visit code |
| `eye_complaint` | ticked symptom | symptom code 1-24 (the leaf lines eBuzima stores) and the affected eye (RE / LE / BE / None; empty = ticked, eye not stated) |
| `eye_assessment` | answered item | WHO item 1-11, answer for the right eye and for the left eye (empty = not assessed; items 3 and 4 are one answer written to both eyes) |

Rules the code enforces: nothing is defaulted to "normal"; a ticked symptom needs its eye before the record can be
completed; "Other symptoms" needs text; a completed record is read-only until reopened; no referral or urgency is
derived (decision D1). Medisoft's own consultation still records diagnosis, medicines, consumables, outcome and the bill
(button **Medisoft consultation** on the screen opens it for the same client and date).

## 3. Who may use it

`$_SESSION['post']`: nurse, midwife, doctor, admin, titulaire = read and write. manager, accountant = the **Eye Register**
only (read). Anyone else gets a "no access" message. Signed out: a sign-in banner. Which posts may write is a centre
decision (`eye_role()` in `api/config.php`).

## 4. Problems

| Symptom | Cause / action |
|---|---|
| Worklist says the tables are not installed | run `migrate.php?action=up` |
| `migrate.php` / `selftest.php` answer "Local access only" | open them from the server's own browser (localhost) |
| A red "NOT saved" under a question | the save failed (network, expired session); press **Retry**; what is shown is what is stored |
| "This consultation could not be loaded" | nothing can be saved until it loads (so a blank screen is never mistaken for "no record"); press Retry |
| Client missing from the worklist | reception has not oriented the client to service 3 (Eye-care) for that date |

## 5. Rolling back

The module has no foreign keys into Medisoft. To remove it: delete the tile line in `applications1x.php`, then (only if
the data is not wanted) `DROP TABLE eye_assessment, eye_complaint, eye_visit, eye_schema_migrations;`. Back up first.
