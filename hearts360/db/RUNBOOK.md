# HEARTS360 database runbook

All pages below need either a request from the server itself (localhost) or a
Medisoft session whose post is `admin` or `titulaire`.

| Page | Does |
|---|---|
| `db/migrate.php` | status — changes nothing |
| `db/migrate.php?action=up` | apply pending migrations (001 = create, or import a stand-alone `hearts360_v2`) |
| `db/migrate.php?action=up&legacy=<schema>` | same, naming which stand-alone schema to import when several exist |
| `db/migrate.php?action=up&legacy=none` | force a fresh install even though a stand-alone schema exists |
| `db/migrate.php?action=adopt` | database already has the `ncd_` tables but no ledger: record what is in place |
| `db/migrate.php?action=rollback_import&legacy=<schema>` | undo 001's import: move the tables back out |
| `db/selftest.php` | PASS / WARN / FAIL checks — run after every `up` |
| `db/backup.php` | dump every `ncd_*` table to `db/backups/*.sql` (PHP, works with MySQL 8) |
| `db/backup.php?schema=hearts360_v2` | dump a whole schema (do this **before** an import) |

## Migrations so far
| # | What |
|---|---|
| 001 | baseline: every `ncd_` table/view; imports a stand-alone `hearts360_v2` in place |
| 005 | `ncd_followup_events.issue_type` accepts `no_reading` (one rule set, 2026-09-30) |
| 004 | referenced seed facilities marked `is_external` |
| 003 | facility identity: one active `ncd_facilities` row named after the database (or `api/facility-config.php` 'facility'), seed Kigali rows deactivated when unreferenced, NULL facility_id rows attached, `facility_name` setting set |
| 002 | appointments are module-owned: copies Medisoft's service-10 `appointement` rows into `ncd_appointments` once (`source_key = medisoft_appt:<id>`); after this nothing is mirrored into Medisoft's table and every NCD screen reads `ncd_appointments` (walk-ins still from `clientts`) |

## New centre

```
copy folder → migrate.php?action=up → selftest.php → tile on applications1x.php → bin\install_daily_task.bat
```

## Centre that ran the stand-alone module (has hearts360_v2)

```
db/backup.php?schema=hearts360_v2          keep the .sql somewhere safe
db/migrate.php?action=up                   moves 53 tables in, renames FKs, blanks the old local user ids
db/selftest.php
```
What the import leaves behind in `hearts360_v2`: the old `users`-family tables
(users itself is moved in as `ncd_legacy_users`), `sessions`, `login_attempts`,
`schema_migrations`, the old views. Drop that schema after a week of clean running.

## Rollback levers, smallest first

1. **A view** — re-run `migrate.php?action=up` (views are `CREATE OR REPLACE`).
2. **Module files** — check out the previous commit; the schema is forward-compatible
   within one migration version.
3. **The import** — `migrate.php?action=rollback_import&legacy=hearts360_v2` moves the
   tables back; then put the previous module code back. FK names stay `ncd_fk_*` and
   the blanked legacy user ids stay blank; neither matters to the old code. Recreate
   the old views from `db/legacy-standalone-sql/ncd_schema_v2.sql` if needed.
4. **Full restore** — the `.sql` from `db/backup.php`, loaded with MySQL 8's own
   client (`C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe`; XAMPP's bundled
   MariaDB client cannot talk to this server).

## Guard

Every statement a migration runs is checked before it executes: only objects whose
name starts with `ncd_` may be created, altered, dropped, renamed or written, and
the host's own `ncds` / `ncd_diagnoses` (plus anything host-owned that starts with
`ncd_`, frozen on the first run) are refused for ever. A refused statement aborts
the run with `GUARD refused: …`.
