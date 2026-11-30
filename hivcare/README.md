# HIVCARE — HIV care and treatment module for Medisoft

HIV care and treatment services inside the Medisoft EMR
(Patient registry → ART enrollment → consultations → viral load monitoring → drug refills → appointments → follow-up → dashboards / HMIS).

Since 2026-09-29 this is a normal Medisoft module, like FP and ANC:

* **Folder** `hie/medisoft/hivcare/` — entry tile *HIV CARE* on Clinical Services
  (`applications1x.php`), which opens `hivcare/sso_bridge.php`.
* **Login** is Medisoft's. The module reads the shared PHP session; there is no
  separate account, token or password. Roles come from `users.post`
  (nurse / midwife / doctor / dentist / admin / titulaire / laboratin = full,
  pharmacist = stock, manager / accountant / Verification = reports only).
* **Database** is the facility's Medisoft database. Every module table is prefixed
  `hiv_` (`hiv_patients`, `hiv_appointments`, `hiv_viral_loads` …), every foreign key
  `hiv_fk_*`. Connection settings come from Medisoft's `../link.php` through
  `includes/db_link.php` — nothing in this folder names a database or holds a password.
* **Schema** is owned by `db/migrate.php` and `db/migrations/`. Migration 001 creates
  everything with tables, views, and initial seed data.

## Deploying to a centre

```
1. copy this folder to  <medisoft>\hivcare\        (git pull / file copy)
2. open  http://<host>/hie/medisoft/hivcare/db/migrate.php?action=up
       - creates the hiv_ tables, views, and seeds default data
3. open  http://<host>/hie/medisoft/applications1x.php
       - the HIV CARE tile should appear
4. click the HIV CARE tile to launch the module
       - first run auto-installs tables if not present
```

## Layout

| Path | Role |
|---|---|
| `index.html`, `assets/` | the single-page app (Vue.js frontend) |
| `sso_bridge.php` | launcher target: signed-out → Medisoft login; no HIV role → refused; else opens the app |
| `api/` | JSON endpoints, requires Medisoft session (401 `code:auth`, 403 `code:role`) |
| `includes/bootstrap.php` | helpers, JSON envelope, `db()`; `includes/auth.php` identity + roles; `includes/db_link.php` the one database binding; `includes/auto_install.php` self-installation |
| `db/migrate.php` | migration runner (status / up / heal); `db/migrations/` |
| `link.php` | compatibility shim over `includes/db_link.php` |

## Rules for changes

* Only `hiv_*` objects belong to the module. Never create a foreign key into a host table.
* Schema changes go in a new `db/migrations/NNN_*.php`; a released migration is never edited.
* Host tables are read for patient sync; the module writes only to its own `hiv_*` tables.
* Commit. The repository is the only copy of this code.
