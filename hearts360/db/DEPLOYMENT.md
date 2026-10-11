# HEARTS360 — deploying the NCD module at a health centre

*For the technician installing at a centre whose Medisoft database is not Zaza's. Version 2026-09-22.*

HEARTS360 is a Medisoft module. It has **no database, user list or password of its own**: it lives inside the centre's Medisoft folder, uses the centre's Medisoft login, and keeps its tables (all named `ncd_…`) inside the centre's own Medisoft database. So the installation is the same everywhere — nothing is edited per centre.

**Red** = a link you open in the browser on the server (Chrome/Edge on the XAMPP machine, or any PC signed in to Medisoft as admin). Everything else is a file or folder.

## 0. Before you start

| Check | How |
|---|---|
| Medisoft is installed and working at `C:\xampp\htdocs\hie\medisoft\` | `http://localhost/hie/medisoft/login.php` opens and a nurse can sign in |
| `C:\xampp\htdocs\hie\medisoft\link.php` names the centre's database | open the file: `define("DB_NAME", "…")` — that database is where the module will install |
| The database user in `medisoft\link.php` may create tables | migration 001 creates tables, views and foreign keys, so the account needs CREATE, ALTER, DROP, CREATE VIEW, REFERENCES on that database (XAMPP's usual `root` has them) |
| PHP 8 and MySQL 8 | `php -v` in `C:\xampp\php`; MySQL from `C:\Program Files\MySQL\MySQL Server 8.0` |
| Medisoft accounts exist with clinical posts | nurse / midwife / doctor / dentist / admin / titulaire / laboratin — these open the module; pharmacist = stock only; manager / accountant / Verification = read-only; any other post cannot open it |
| A backup of the Medisoft database taken today | the centre's usual routine (MySQL 8's own `mysqldump`, **not** XAMPP's bundled client — it cannot talk to MySQL 8) |
| The module folder | Take it from the master copy at Zaza: `C:\xampp\htdocs\hie\medisoft\hearts360` (a Git repository — `git clone` it, or copy the whole folder including `.git` so step 9 can `git pull` later). It must contain `db\migrate.php`, `includes\db_link.php`, `link.php`, `index.html`, `api\`, `bin\`. It must **not** contain `db\local-override.php`, `db\backups\`, `.env` or any `db\_cleanup_*.php` |

## 1. Copy the folder

Copy the module to `C:\xampp\htdocs\hie\medisoft\hearts360\` — **exactly this name**, directly under `medisoft`. The module finds the database by reading `..\link.php`; anywhere else it stops with *"no database binding"*.

There is **no "first data load" step** and no file to edit. Patients are enrolled automatically from Medisoft's `view_ncd_clients` the first time someone opens the module (step 5), and vitals, labs, diagnoses and medications are read live from Medisoft. The old `sync_medisoft.php` from the stand-alone version is retired — it answers *410 Gone* and must not be used.

## 2. Open the migration page

Sign in to Medisoft as an **admin** (or use the server's own browser — localhost is always allowed), then open:

```
http://localhost/hie/medisoft/hearts360/db/migrate.php
```

It changes nothing; it reports. Check the first line says the **centre's** database name. Then it tells you which case you are in:

**A — the centre never ran HEARTS360** (no "legacy stand-alone schema" line). Open
`…/db/migrate.php?action=up`. Migrations 001–005: 001 creates 53 `ncd_` tables + views; 002 copies the centre's existing NCD appointments (Medisoft `appointement`, service 10) into the module; 003 creates the centre's own row in `ncd_facilities`, named after the database (`zaza_445` → *Zaza Health Center*; set `'facility'` in `api\facility-config.php` first if you want another name). Takes seconds.

**B — the centre ran the old stand-alone HEARTS360** (a "legacy stand-alone schema(s)" line, e.g. `hearts360_v2`). First take a copy: `…/db/backup.php?schema=hearts360_v2` (file lands in `hearts360\db\backups\`). Then
`…/db/migrate.php?action=up&legacy=hearts360_v2`. The old tables are **moved** into the Medisoft database (no copying, ~10 s), foreign keys renamed, the old local user ids blanked (they never matched Medisoft users), the old users table kept as `ncd_legacy_users`. If several legacy schemas are listed you *must* name one; `&legacy=none` installs fresh and ignores them.

Every line must end **DONE / PASS**. If you see **FAIL … GUARD refused**, stop and report it — the runner refused to touch something outside the module's tables; nothing was changed. If it says *"module tables exist but there is no ledger"*, someone installed by hand: run `…/db/migrate.php?action=adopt` once, then `…/db/migrate.php?action=up`.

## 3. Self-test

```
http://localhost/hie/medisoft/hearts360/db/selftest.php
```

Expect **0 FAIL**. What the lines mean when they are not green:

| Line | Meaning / what to do |
|---|---|
| `host objects missing: view_ncd_clients …` | This Medisoft is missing the NCD views/tables the module reads. They are part of Medisoft's own NCD setup — run Medisoft's view scripts or contact Dynasoft. The module cannot work without them. |
| `services.id 10 is …` | Service 10 must be *NCDs* (Medisoft's standard seeding). If this centre numbered services differently, stop and report — the module assumes 10. |
| `vitael_sign ids differ` | Same idea for vital-sign ids (11 systolic, 12 diastolic, 13 glucose, 19 diagnosis). |
| `N NCD patient(s) … not in Medisoft's patients` (WARN) | Only after a legacy import: patients that exist in the old module but not in this Medisoft. Harmless; they simply have no Medisoft file. |
| `vitals snapshot … never` (WARN) | Normal on day one — clears after the nightly job (step 6) has run. |
| `N Medisoft NCD client(s) not yet enrolled` (INFO) | Normal before the first open (step 5): the login sync enrols them. If it is still there after a nurse has opened the module, report it. |
| `anonymous … -> 200` when 401 expected | The module is answering without a login. Report it. |
| `this centre is '…'` | Shows the facility name the module will use everywhere (register, dashboard, referrals). Wrong name → edit `api\facility-config.php` and rename it in Settings. |

## 4. Endpoint sweep and write test

```
http://localhost/hie/medisoft/hearts360/db/sweep.php
http://localhost/hie/medisoft/hearts360/db/writetest.php
```

`…/db/sweep.php` calls every screen's data source as you and must show **0 FAIL**. Its last `consistency […]` lines compare the facility dashboard with the Patients register for the All / Hypertension / Diabetes tabs (registered, under care, lost to follow-up, controlled, uncontrolled, no reading 3+ months, missed appointments, and each tab badge against its own registered total) — they must all PASS: the two pages are computed by one rule set and a difference means a broken install. A line marked **DEGRADED** means a query failed against this centre's Medisoft (usually a view whose columns are named differently here); open `…/db/errorlog.php` — it shows the exact column — and report it.

`…/db/writetest.php` performs a whole consultation on a clearly-marked test patient (check-in, vitals, complaints, diagnosis, labs, prescription, appointment, screening, follow-up, transfer, close, voids, exit) through the real screens' endpoints, then deletes everything it created. Expect **0 FAIL, 2 WARN** (the two warnings are normal: the fake patient has no Medisoft file, so billing to the queue and the patient overview refuse it).

## 5. The tile on Clinical Services

Open `C:\xampp\htdocs\hie\medisoft\applications1x.php`. In the list of `hzl_service_card(...)` lines, the standard file already has:

```php
hzl_service_card('NCDs', 'hearts360/sso_bridge.php', 'clinic');
```

If this centre's copy still has the old line pointing at `vitals\triage-consult.php`, replace it with the line above (and give `NCDs` the heart-pulse icon, description and colour from the Zaza file — copy the three small blocks in `hzl_service_icon`, `hzl_service_description`, `hzl_service_color`). Then: sign out, sign in as a nurse, Clinical Services → **NCDs** → the worklist must open with the nurse's name top-right, **with no second login**.

The very first open is slower (a few seconds to a minute at a big centre): the module enrols every patient listed in `view_ncd_clients` into `ncd_patients`. Every later login only adds new ones. Open `http://localhost/hie/medisoft/hearts360/db/selftest.php` once more afterwards — the *not yet enrolled* line must have turned into *every Medisoft NCD client is enrolled*.

## 6. Nightly job

Right-click `C:\xampp\htdocs\hie\medisoft\hearts360\bin\install_daily_task.bat` → **Run as administrator**. It creates the Task Scheduler job *"Hearts360 NCD Recompute Status"* (daily 01:00): missed appointments, lost-to-follow-up (no contact in 12 months — the same rule every screen uses), the follow-up queue and the vitals snapshot. The job runs `bin\run_recompute.bat`, which expects PHP at `C:\xampp\php\php.exe` — if this centre's XAMPP is elsewhere, edit that one line first. Next morning check `bin\recompute_status.log` has a line for today, and that `…/db/selftest.php` no longer warns about the snapshot. To test without waiting: double-click `bin\run_recompute.bat` and read the log.

## 7. Facility dashboard (optional)

The facility dashboard names the facility and, on its Hypertension tab, the catchment target. Ngoma district facilities are built in. For another centre, edit `api\facility-config.php`:

```php
return ['facility' => 'Kibungo HC', 'target' => 1450];   // target = hypertension catchment estimate; null hides the bar
```

Never set `'schema'` — the database is the facility now.

## 8. If the centre ran the old stand-alone module

After a week of clean running: delete the old folder (`C:\xampp\htdocs\hearts360` or `hie\hearts360`), delete its old Task Scheduler job if it had one, and drop the old schema (`DROP DATABASE hearts360_v2`). Keep the backup file from step 2.

## 9. Updating later

Copy the new files over the folder (or `git pull` from the Zaza master copy), open `…/db/migrate.php?action=up`, then `…/db/selftest.php`. Never edit a file in `db\migrations\` — the runner records a checksum of each and will flag it. When you copy by hand, copy the whole folder except `db\backups\`, `db\local-override.php` and `bin\recompute_status.log` (those are the centre's own).

## Sign-off checklist

- [ ] `…/db/migrate.php` shows the centre's database, all migrations **applied**
- [ ] `…/db/selftest.php` **0 FAIL**, every NCD client enrolled
- [ ] `…/db/sweep.php` **0 FAIL** · `…/db/writetest.php` **0 FAIL**
- [ ] Nurse: Medisoft login → Clinical Services → NCDs opens, no second login, name shown
- [ ] Nurse does one real consultation (vitals → diagnosis → prescription → next appointment) and sees it on the worklist and calendar
- [ ] Task Scheduler job exists; log line the next morning
- [ ] `git commit` (or a dated copy) of the folder as installed

## Quick troubleshooting

| Symptom | Cause → fix |
|---|---|
| Module page says *Not signed in to Medisoft* / jumps to `login.php` | Medisoft session expired or opened by URL without login — sign in to Medisoft first |
| *Your Medisoft account (…) has no access to the NCD module* | The account's `post` is not clinical — fix the post in Medisoft Users |
| *"no database binding"* | Folder is not at `hie\medisoft\hearts360` (must find `..\link.php`) |
| Figures show **—** instead of numbers | That is honest: the data source failed; `…/db/errorlog.php` names the column/table |
| `sync_medisoft.php` answers *410 Gone* | Correct — that stand-alone bulk copy is retired; nothing replaces it (see step 1) |
| `GUARD refused …` during migrate | Safety stop, nothing changed — report the exact line |
| Worklist empty although patients are booked | Appointments live in `ncd_appointments`; 002 imports Medisoft's existing ones once. Bookings reception makes in Medisoft *after* that are not pulled automatically — report if this centre works that way |
