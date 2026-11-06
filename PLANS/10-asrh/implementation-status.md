# ASRH: implementation status

29 Oct 2026. Companion to `asrh-requirements.md` (the paper registers, decisions) and `asrh_tables.sql` (the tables).
Built on the Nutrition pattern (`PLANS/09-nutrition`). **Not committed to git yet.**

## 1. Where to find it

| | |
|---|---|
| Launcher | `applications1x.php` → **ASRH** tile → `care/asrh.php?service=<ASRH id>` (waiting badge counts the ASRH queue) |
| Page | `care/asrh.php` — tabs **Overview** · **IEC group sessions** · **Individual counselling** · **Monthly report**, month picker |
| Sidebar | `care/sections/sidebar.php`: ASRH menu on `care/asrh.php` **and** on the adult pages of service 19 (worklist, consultation) |

## 2. Files

| File | Role |
|---|---|
| `db/migrations/asrh/001_asrh_registers.php` | creates `asrh_iec_session`, `asrh_counselling` (runner module `asrh`, prefix `asrh_`, ledger `asrh_schema_migrations`) |
| `PLANS/10-asrh/asrh_tables.sql` | the same tables as plain SQL, for reference / manual install (then run migrate `adopt`) |
| `app/models/care/ModuleMigrationModel.php` | **shared, changed**: module `asrh` added to `MODULES` |
| `app/models/asrh/AsrhAccess.php` | write roles (pending confirmation), admin check |
| `app/models/asrh/AsrhModel.php` | validation, save / edit / soft delete for both registers, monthly summary, today's ASRH queue, patient pre-fill |
| `app/api/asrh/_api.php` | login guard (401), JSON-only POST (CSRF), role check (403), `{ok, error}` envelope, 503 `not_installed` |
| `app/api/asrh/iec.php`, `counselling.php` | GET list (`?month=` or `?from=&to=`), POST `?action=save` / `?action=delete` |
| `app/api/asrh/summary.php`, `arrivals.php`, `patient.php` | report totals · today's queue (read only) · patient pre-fill (read only) |
| `app/api/asrh/migrate.php` | status / up / adopt / down (localhost or admin) |
| `care/asrh.php`, `care/js/asrh-app.js`, `care/css/asrh.css` | the page; installs the tables on first open by an admin / on localhost |
| `care/asrh-register.php` | **New patient**: reception's own registration form in a frame (copy of `care/nut-register.php`), Service preset to ASRH; the save is posted back (`asrh-registered`) and fills the counselling form |
| `care/sections/sidebar.php` | **shared, changed**: ASRH branch (opt-in) |
| `settings/asrh_deployment.php` | **Settings → ASRH Deployment** (admin): checks files, asrh_ migrations, tables, the ASRH service row and register counts; applies pending migrations and registers the service automatically; Adopt for hand-installed tables; Revert under Advanced |
| `app/api/asrh/deploy_summary.php`, `register_service.php`, `app/models/asrh/AsrhService.php` | what that page reads (read only) / registers `services` (19, 'ASRH') when id 19 is free (same rule as `db/migrations/2026_10_21_service_asrh.sql`) |
| `settings/index.php`, `settings/layout/sidebar.php` | **shared, changed**: ASRH card and menu item under Deployments |
| `applications1x.php` | **shared, changed**: ASRH tile |

## 3. Behaviour

- **IEC session**: date (not future), topic, provider (defaults to the user), 6 counts F/M × 10-14 / 15-19 / 20-24 with a
  live total (at least 1), comments. Table laid out like the paper, with column totals.
- **Counselling**: find a registered patient **or register a new one** (reception's form, also queues them to ASRH
  today), or type the person in without a Medisoft file. Name, age (warning outside 10-24), sex, 1 / 2 school, sector /
  cell / village (pre-filled as names from the patient's codes), reason, action taken. N° restarts each month, as on paper.
- **Overview**: month KPIs, today's ASRH queue with *Record counselling* (pre-filled) and *Consultation*, latest entries.
- **Monthly report**: IEC sessions and young people reached by sex × age band; counselling by sex × age band (+ other
  ages) and in / out of school; **Print** prints the report followed by both registers.
- Edit and delete (soft) on every row, for write roles only; other logged-in users read only.

## 4. Tested

- Endpoints answer 401 JSON without a login; PHP lint clean on every file; JS parses.
- Esther tested the page logged in and asked for **New patient** (added the same day, Nutrition pattern).
- Not yet seen end to end after that change: register a new patient from the counselling form → form pre-filled → save.

## 5. Open

| # | Item |
|---|---|
| O1 | Confirm write roles (`AsrhAccess::WRITE_ROLES`; is there a `counsellor` post at the centres?) |
| O2 | HMIS ASRH indicators/format, if the report must match a specific HMIS form |
| O3 | Centres where `services` id 19 already holds another service: ASRH Deployment refuses to register it and says so; decide an id with Festus (registers work without it, the queue does not) |
| O4 | Per centre after `git pull`: an admin opens **Settings → ASRH Deployment** (applies the migrations and registers the service), or opens `care/asrh.php` once (tables only) |
