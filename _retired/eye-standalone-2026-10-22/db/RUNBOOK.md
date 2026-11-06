# Eye-care module - install and operations runbook

The module is the folder `eye/`. It reaches a centre by `git pull`; the **database** does not, so each centre
applies the migrations once with the runner below. The eye-care **record** code never writes Medisoft's tables: it
creates and writes only `eye_visit`, `eye_complaint`, `eye_assessment`, `eye_appointment` and `eye_schema_migrations`.
The two things that do write host tables do so exactly as reception and Family planning do: **New / search client ->
Register new client** (`api/registry.php`: `patients`, `upid_patients`, `clientts`) and **Add to today's queue**
(`api/queue.php`: `clientts`).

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
migration 002, and the appointment book, migration 003). A "this file differs from the one recorded" note on 001 is
expected once there.

A centre that already runs the module only needs `?action=up` again after `git pull`: **migration 003** creates
`eye_appointment`. Until it is applied the Appointments page, the Next visit block and the appointment columns say so
and stay empty; nothing else is affected.

Command line instead of the browser: `php eye/db/migrate.php action=up` from the Medisoft root.

## 2. What the module stores

| Table | One row per | Holds |
|---|---|---|
| `eye_visit` | patient + date (service 3) | context (campaign / regular), other-symptoms text, prescribed to (eyewear / ocular pharmacotherapy / both), treatment/action, education, status draft/completed, visit code |
| `eye_complaint` | ticked symptom | symptom code 1-24 (the leaf lines eBuzima stores) and the affected eye (RE / LE / BE / None; empty = ticked, eye not stated) |
| `eye_assessment` | answered item | WHO item 1-11, answer for the right eye and for the left eye (empty = not assessed; items 3 and 4 are one answer written to both eyes) |
| `eye_appointment` | booked next visit | patient, date, type (Follow-up / Eyewear review / Medication review / Other), note, status scheduled / attended / missed / cancelled, the visit it was booked from |

Rules the code enforces: nothing is defaulted to "normal"; a ticked symptom needs its eye before the record can be
completed; "Other symptoms" needs text; a completed record is read-only until reopened; no referral or urgency is
derived (decision D1). Medisoft's own consultation still records diagnosis, medicines, consumables, outcome and the bill
(button **Medisoft consultation** on the screen opens it for the same client and date).

## 2b. Menus (same as Family planning)

| Menu | What it is |
|---|---|
| Dashboard | clients seen, visits, new clients, completed records, what was recorded (distance vision, complaints, prescribed to), 6-month trends, care priorities, appointments of the month |
| Worklist | today's Eye-care queue (any date); **New / search client** and **New consultation** buttons |
| Eye-care List | every client ever seen in Eye-care, with summary cards, search, sort and paging |
| Appointments | month calendar of booked next visits, overdue and due-today counts (badge on the menu), reschedule, mark attended, cancel |
| Consultation | the five-stage record; Treatment stage has a **Next visit** block |
| Eye Register | the period register and CSV |

**New / search client** opens a pop-up with a search box (name, UPID or phone, 2+ characters) over the whole Medisoft
register and a **Register new client** link that shows the registration form. **New consultation** opens the Consultation
page with today's queue to pick from (a client outside the queue is added after confirmation).
Completing a client's eye record marks their due bookings attended; reopening it reverts that.

## 3. Who may use it

`$_SESSION['post']`: nurse, midwife, doctor, admin, titulaire = read and write. manager, accountant = the **Dashboard** and the
**Eye Register** only (read); the other menus are hidden and the server answers 403. Anyone else gets a "no access" message. Signed out: a sign-in banner. Which posts may write is a centre
decision (`eye_role()` in `api/config.php`).

## 4. Problems

| Symptom | Cause / action |
|---|---|
| Worklist says the tables are not installed | run `migrate.php?action=up` |
| Appointments says the book is not installed | apply migration 003 (`migrate.php?action=up`) |
| Registering a client says the client already exists | the same National ID / UPID is already in Medisoft: use **Use this client** and carry on from the search |
| `migrate.php` / `selftest.php` answer "Local access only" | open them from the server's own browser (localhost) |
| A red "NOT saved" under a question | the save failed (network, expired session); press **Retry**; what is shown is what is stored |
| "This consultation could not be loaded" | nothing can be saved until it loads (so a blank screen is never mistaken for "no record"); press Retry |
| Client missing from the worklist | reception has not oriented the client to service 3 (Eye-care) for that date |

## 5. Rolling back

The module has no foreign keys into Medisoft. To remove it: delete the tile line in `applications1x.php`, then (only if
the data is not wanted) `DROP TABLE eye_appointment, eye_assessment, eye_complaint, eye_visit, eye_schema_migrations;`. Back up first.
