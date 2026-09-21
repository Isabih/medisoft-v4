# ANC — PHP + MySQL backend

The ANC module now runs off a MySQL database through a small PHP API. The
browser code is unchanged in spirit: `logic.js` still owns every clinical rule,
and `app.js` still does all the rendering. What changed is where the register
comes from.

```
Browser                          Server
─────────────────────────────    ────────────────────────────────────────
index.html
  logic.js   clinical engine
  api.js     fetch client   ──►  api/index.php      routes
  app.js     rendering            app/Repository/*  SQL → JSON
                                  app/Database.php  PDO
                                          │
                                          ▼
                                  MySQL: kinyinya
```

## First-time setup

1. Start **Apache** and **MySQL** in the XAMPP control panel.
2. Open <http://localhost/ANC/db/install.php> — it checks PHP, the PDO driver,
   the connection and what already exists, and does nothing else.
3. Create the tables: `db/install.php?action=schema`
4. Load the demo register: `db/install.php?action=seed`
5. Open <http://localhost/ANC/> as usual.

The installer refuses to rebuild the schema if the database already holds
patients. Add `&force=1` when you really mean it.

Database credentials live in **`config/config.php`** — the only file that
differs between machines. `config/config.example.php` is the template.
Defaults are XAMPP's: `root`, empty password, database `kinyinya`.

## Layout

| Path | What it is |
| --- | --- |
| `config/config.php` | Credentials, facility code, acting user, debug flag |
| `app/bootstrap.php` | Root constants + the `ANC\` autoloader |
| `app/Config.php` | Dot-notation config reader |
| `app/Database.php` | One PDO connection, plus `all/one/run/insert/transaction` |
| `app/Http/` | `Request`, `Response`, `Router`, `ApiException` |
| `app/Repository/` | All SQL. Nothing else in the codebase writes queries |
| `api/index.php` | Route table + dispatch. One file, readable top to bottom |
| `app/Schema.php` | The 14 table names this module owns, and `diagnose()` |
| `db/schema.sql` | 14 tables, all prefixed `anc_` |
| `db/demo_data.php` | The demo register (PHP port of the old `data.js`) |
| `db/seed.php` | Writes that register into MySQL |
| `db/install.php` | Status page + schema/seed actions |
| `assets/js/api.js` | The browser's only `fetch()` calls |

## Endpoints

| Method | Route | Returns |
| --- | --- | --- |
| GET | `/api/health` | Service + database check |
| GET | `/api/bootstrap` | Register, follow-up log, CHW assignments, user |
| GET | `/api/patients` | The register only |
| GET | `/api/patients/{id}` | One woman |
| GET | `/api/followups` | Action log + open assignments |
| POST | `/api/followups` | Log an action `{patientId, type, outcome, note}` |
| POST | `/api/chw-assignments` | Assign a CHW `{patientId, chw, note}` |
| POST | `/api/chw-assignments/{id}/close` | Close the open assignment |
| POST | `/api/sms` | Queue a message `{patientId, to, phone, text}` |

Pretty URLs need `mod_rewrite`. Without it the same routes work as
`api/index.php?r=bootstrap`, and `api.js` switches over on its own.

## Sharing the database

Every ANC table is prefixed **`anc_`** — `anc_patients`, `anc_visits`,
`anc_facilities` and so on — so the module can live in a database that already
belongs to another application. `app/Schema.php` is the single list of what ANC
owns; the installer and the seeder work only from that list, so a table without
the prefix is never read, written or dropped. Foreign-key constraint names are
prefixed too, because MySQL requires those to be unique across the whole
database.

`db/install.php` reports any non-ANC tables it finds and states plainly that it
leaves them alone. Verified against a database holding unrelated `facilities`,
`patients` and `staff` tables: schema creation, seeding and a `&force=1` rebuild
all left them untouched.

If the ANC tables are missing or half-built, the API answers with **503** and a
sentence telling you to run `db/install.php`, instead of leaking a raw SQL
error like `Unknown column 'code'`.

## Design decisions worth knowing

**Clinical rules stay in JavaScript.** The database stores measurements as
recorded — including the Hb entered in g/L and the 300/85 blood pressure.
`logic.js` normalises units and applies the anemia / hypertension / glycemia /
MUAC thresholds. There is exactly one implementation of every cut-off. If the
HMIS report ever has to be computed server-side, port `logic.js` deliberately
rather than letting a second set of thresholds grow in SQL.

**The API returns the shapes `data.js` used to.** `RegisterRepository` emits the
same keys, units and nullability, which is why `logic.js` and most of `app.js`
did not have to change. Those key names are the contract between the two sides —
rename one and you must rename it in `logic.js` too.

**One round trip.** `/api/bootstrap` sends the whole register (~280 KB for 199
women, ~35 ms). The app was built to hold the register in memory and filter it
client-side; paginating the API would mean rewriting every screen for no gain at
health-centre scale. Revisit if a facility passes a few thousand active women.

**Dated service records.** TT doses, screenings, the HBV cascade and deliveries
each live in their own table with real dates, so the HMIS monthly report is a
query over a period rather than a snapshot of "now".

**Follow-up is persistent.** The action log, CHW assignments and the SMS outbox
were in-memory `Map`s in the prototype and are now tables. A write goes to the
server first; the UI updates only from what the server returns, so nothing ever
looks saved when it is not.

**Attribution is ready for a login.** Every write records a `users` row via
`config('current_user_id')`. `users.password_hash` already exists. Adding
authentication means changing `UserRepository::current()` to read the session —
no migration.

## Notes

- `assets/js/data.js` is no longer loaded by `index.html`. It is kept only as a
  reference for the port and can be deleted; `db/demo_data.php` is the live
  version, and a copy sits in `_backups/v20260812s/`.
- Re-running `db/seed.php` resets the register to demo data and moves all the
  dates so the demo window follows today. It is a reset, not an append.
- Set `'debug' => false` in `config/config.php` before real use, so API errors
  stop returning file paths to the browser. Details still go to the PHP log.
- The `patients` table carries province/district/sector/cell/village directly.
  When the village list is standardised, promote it to a lookup table — the
  `location_cleaned` flag already marks rows still holding raw text.
