# HEARTS360 — NCD clinical module for Medisoft

Hypertension / diabetes / asthma / heart-failure / CKD care inside the Medisoft EMR
(WHO HEARTS workflow: worklist → vitals → complaints → diagnosis → labs → prescribing →
appointments → follow-up → dashboards / HMIS).

Since 2026-09-22 this is a normal Medisoft module, like FP and ANC:

* **Folder** `hie/medisoft/hearts360/` — entry tile *NCDs* on Clinical Services
  (`applications1x.php`), which opens `hearts360/sso_bridge.php`.
* **Login** is Medisoft's. The module reads the shared PHP session; there is no
  separate account, token or password. Roles come from `users.post`
  (nurse / midwife / doctor / dentist / admin / titulaire / laboratin = full,
  pharmacist = stock, manager / accountant / Verification = reports only).
* **Database** is the facility's Medisoft database. Every module table is prefixed
  `ncd_` (`ncd_patients`, `ncd_encounters`, `ncd_v_worklist` …), every foreign key
  `ncd_fk_*`. Connection settings come from Medisoft's `../link.php` through
  `includes/db_link.php` — nothing in this folder names a database or holds a password.
* **Schema** is owned by `db/migrate.php` and `db/migrations/`. Migration 001 creates
  everything, or imports an old stand-alone `hearts360_v2` database in place.

## Deploying to a centre

```
1. copy this folder to  <medisoft>\hearts360\        (git pull / file copy)
2. open  http://<host>/hie/medisoft/hearts360/db/migrate.php?action=up
       - fresh centre: creates the ncd_ tables
       - centre with an old hearts360_v2 database: moves its tables in (seconds, no copy)
         (several candidates on the server? add &legacy=<schema>)
3. open  .../hearts360/db/selftest.php   → everything PASS
4. add the tile on Clinical Services if it is not there (applications1x.php, see below)
5. install the nightly job:  bin\install_daily_task.bat   (run as Administrator)
```

Runbook with rollback levers: `db/RUNBOOK.md`.

Tile on `applications1x.php` (already in the standard file):

```php
hzl_service_card('NCDs', 'hearts360/sso_bridge.php', 'clinic');
```

## Layout

| Path | Role |
|---|---|
| `index.html`, `assets/` | the single-page app (vanilla JS, no build step) |
| `sso_bridge.php` | launcher target: signed-out → Medisoft login; no NCD role → refused; else opens the app |
| `api/` | JSON endpoints, one file per resource; every one requires the Medisoft session (401 `code:auth`, 403 `code:role`) except `me.php` and `health.php` |
| `includes/bootstrap.php` | helpers, JSON envelope, `db()`; `includes/auth.php` identity + roles; `includes/db_link.php` the one database binding; `includes/ncd_orders_bridge.php` the Medisoft billing/orders bridge; `includes/ms_vitals.php` vitals snapshot |
| `db/migrate.php` | migration runner (status / up / adopt / rollback_import); `db/selftest.php`; `db/backup.php`; `db/migrations/` |
| `db/legacy-standalone-sql/` | the old stand-alone schema, reference only |
| `bin/` | nightly `recompute_status.php` (+ `generate_followups.php`), Windows Task Scheduler installers |
| `insurances/` | insurer / UPID tooling lifted from Medisoft reception — not wired into the app |
| `link.php`, `api/link.php`, `config/database.php` | compatibility shims over `includes/db_link.php` |

## Rules for changes

* Only `ncd_*` objects belong to the module. Never create a foreign key into a host table.
* Schema changes go in a new `db/migrations/NNN_*.php`; a released migration is never edited.
* Host tables are read; the only host writes are the orders/billing bridge (`includes/ncd_orders_bridge.php`). Appointments are the module's own (`ncd_appointments`) — nothing is mirrored into Medisoft's `appointement`.
* Bump the `?v=` cache-busters in `index.html` when you change a script.
* Commit. The repository is the only copy of this code.
