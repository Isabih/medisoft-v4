# Pharmacy settings (Settings > Pharmacy Deployment)

Added 2026-10-27. Admin-only page in the Settings module covering **Dispensing**, **Stock** and the **sending of daily consumption and stock levels to RMS**.

## Where

| What | File |
|---|---|
| Page | `settings/pharmacy_deployment.php` (page key `pharmacy`) |
| Back end | `pharmacy/settings_api.php` |
| Card | `settings/index.php` (Deployments grid) |
| Sidebar item | `settings/layout/sidebar.php` ("Pharmacy Deployment") |
| Styles | `settings/css/deployments.css` (`#ph-*` rules at the end) |

Backups of the three edited files: `*.bak-2026-10-27-before-pharmacy-settings`.

## What the page shows

- **Status banner and six tiles:** database, tables (33 expected: 25 pharmacy + 8 RMS), medicines mapped to an RMS NPC code, consumption sent through (date, days waiting), stock levels last sent, daily job.
- **Sending to RMS:** automatic sending ON/OFF, RMS environment and host, source system/unit, whether a login is set, facility FOSAID, consumption sent through, stock last sent, last accepted by RMS, last run, running now, daily-job evidence, page-load runs, server and database clocks.
- **Recent runs** (last 20, with the last run step by step) and **latest submissions** (last 10, per line counts, rejected lines).
- **What to fix / Server checks:** module files (24), wiring (launcher tiles, schema checks, both page-load triggers, Stock > RMS actions), PHP version and extensions (curl, pdo_mysql, mbstring, json), daily job files, job log folder writable, leftover temporary/backup files in the API folders, older stock-level sender files.
- **Who may do what.**

## What an admin can do (buttons)

| Button | Does |
|---|---|
| Switch on / off | `rms_settings.auto_sync_enabled` (same switch as Stock > RMS) |
| Sync now | `rms_auto_run(..., 'manual:<name>', force)` - consumption catch-up (max 31 days) + stock snapshot if due |
| Send stock levels now | `rms_submit(kind=stock)`; updates `auto_stock_*` so the same snapshot is not sent again at once |
| Create missing tables | `ensure_pharmacy_tables` + `ensure_rms_tables` + `rms_cons_tables` (idempotent; seeds only empty catalogue tables) |

Opening the page changes nothing and sends nothing. Every button asks for confirmation. The endpoint refuses any POST that is not an admin session; reading answers to an admin session or localhost.

## Security

The RMS username, password and full server address in `pharmacy/stock/api/_rms_config.php` are loaded only to be handed to the sync code. They are never put in a response: the page shows "login: Set", the environment label and the host name only. Changing the login/address is still done by editing that file.

## How sending works (what the page explains)

- **Daily consumption:** one submission per day with movement on a mapped medicine, from the day after `auto_cons_through` up to yesterday. A failed day stops the run and is retried next time.
- **Stock levels:** snapshot of mapped medicines with stock on hand, sent when the stock fingerprint changed or after 24 h.
- **Triggers:** page load (Stock `receive-rms.js` `autoTick()`, Dispensing `rms_auto_tick.php`; at most once an hour) and the OS job at 00:00 (`install_rms_sync_task.php`, runner `rms_sync_run.php`). Evidence of the job = rows with `trigger_by = 'scheduler'` in `rms_sync_runs`.

## Things the page can report (found while building it)

- **Unmapped medicines with stock** are left out of both stock levels and consumption.
- **Database clock vs PHP clock differing** (RMS submission numbers use `CURDATE()` and `date('Ymd')`; the daily cut-off follows PHP's zone). Warns above 5 minutes.
- **PHP time zone not Africa/Kigali.**
- **Leftover files** in `pharmacy/stock/api/` (`_diag*_tmp.php`, `_verify_tmp.php`) and `*.bak*` in the API folders: reachable endpoints that should not stay on a live server.
- **Older sender** (`pharmacy/send_pharmacy_levels.php`, `api_send_pharmacy_levels(.php/_proxy.php)`, `trigger_pharmacy_export.php`): not used by the automatic sync; they carry their own server address and key.
- `pharmacy/setup_verification.php` uses the MySQL 8 collation `utf8mb4_0900_ai_ci` for `stock`, `services` and `insurances`; on MariaDB (as in XAMPP) creating those three on an empty database fails ("Unknown collation"). The page reports it instead of hiding it. Existing installs are unaffected (the tables already exist).

## Tested (2026-10-27)

Local MariaDB with a mock RMS: empty database -> missing tables reported; Create missing tables; toggle off/on; Sync now (1 consumption day + stock accepted); Send stock levels now; scheduler row and error state; nurse session refused on POST. Deployed files hash-verified against the tested copies.

Not done: a live test on the real `kibungo` database with the real RMS (the buttons send real data; first press should be done by the pharmacy lead).
