# HEARTS360 on Ubuntu — integrate in one command

Tested 2026-09-23 on Ubuntu 24.04, Apache 2.4, PHP 8.3, MySQL 8.0, both a fresh install and an import of an old `hearts360_v2`. Both ended with a self-test of 0 FAIL.

## 1. Put the updated files in place

Copy the `hearts360-ubuntu-update.tar.gz` package to the server, then run this from the folder that contains it:

```bash
sudo tar -xzf hearts360-ubuntu-update.tar.gz -C /var/www/html/hie/medisoft    # XAMPP for Linux: -C /opt/lampp/htdocs/hie/medisoft
```

If the files reached Ubuntu by copying from a Windows computer (a USB stick, or a Git checkout made on Windows) rather than from the package, they may have Windows line endings, and bash then stops with `$'\r': command not found`. Fix that once:

```bash
sudo sed -i 's/\r$//' /var/www/html/hie/medisoft/hearts360/bin/*.sh /var/www/html/hie/medisoft/hearts360/bin/ubuntu/*.sh
```

The package already has the right line endings, and the `.gitattributes` in the module keeps Git from changing them.

## 2. Check first (changes nothing)

```bash
bash /var/www/html/hie/medisoft/hearts360/bin/ubuntu/hearts360-integrate.sh --check
```

Every `FAIL` line prints its own `fix:`. Do that fix, then run the check again.

## 3. Integrate

```bash
sudo bash /var/www/html/hie/medisoft/hearts360/bin/ubuntu/hearts360-integrate.sh
```

It asks you once before it changes the database. Add `--yes` to skip the question. The script then:

1. backs up the old schema;
2. applies the migrations (it imports `hearts360_v2` when that schema is present);
3. runs the self-test;
4. installs the nightly job and runs it once.

Running it again is safe: when everything is already applied, it only runs the self-test.

## A centre with no hearts360_v2

Nothing to run. The first time anyone opens Clinical Services → NCDs, the module installs itself (Windows and Ubuntu alike):

- it creates Medisoft's NCD views that are missing (`view_ncd_clients`, `view_ncd_vital_signs`, `view_ncd_lab_orders`, `view_ncd_medications`, `ncd_diagnoses`), and never replaces one that exists;
- it creates all the module tables and views;
- it adds the centre to `ncd_facilities` from Medisoft's `address` table;
- after the patients are enrolled, it copies the centre's NCD appointments.

It is logged in `hearts360/db/logs/php-errors.log` (look for `auto-install`). When a `hearts360_v2` IS on the server, nothing happens automatically: import it from the NCDs Deployment page or with this script, which back it up first.

## Why an install fails on Ubuntu, and what the script does about it

| Symptom | Cause | Handled by |
|---|---|---|
| 52 module tables missing, `ncd_patients doesn't exist`, migrate refuses ("tables exist but no ledger") | Three empty `ncd_ms_vitals*` tables were created by the module before it was installed. This is the same bug as on Windows. | `includes/ms_vitals.php` no longer creates them early, and `db/migrate.php` drops them when they are empty |
| Every module page shows HTTP 500, "Call to undefined function mysqli_connect()" | Apache's PHP is a separate install from the command-line PHP, often a different version, and it lacks `php8.x-mysql` | Step 1 asks Apache which PHP it runs, then prints the exact `apt install` command |
| `Access denied for user 'root'@'localhost'` | On Ubuntu, MySQL's `root` signs in through auth_socket, not a password | The doctor prints the SQL that creates a `medisoft` account, and the lines to change in `link.php` |
| "host objects missing" although the tables are there | Table names are case-sensitive on Linux (`Clientts` is not `clientts`) | The doctor lists each case mismatch and the `RENAME TABLE` that fixes it |
| Backups (`db/backups/*.sql`) can be downloaded | Ubuntu's Apache ignores `.htaccess` files (AllowOverride None) | Installs `/etc/apache2/conf-available/hearts360.conf` and checks for 403 afterwards |
| The nightly job is missing: `.bat` files and Task Scheduler do not exist on Linux | — | `bin/install_daily_task.sh` writes `/etc/cron.d/hearts360`, which runs `bin/run_recompute.sh` every day at 01:00 |
| Backups or logs cannot be written | The folders belong to the user who copied them, not to `www-data` | Step 2 changes the owner of `db/backups`, the nightly log and `api/sync.log` |

## What the module fixes by itself

Every time someone opens Clinical Services → NCDs (Windows and Ubuntu alike), the module checks for these problems and fixes them. Nobody sees an error, and each fix is logged in `hearts360/db/logs/php-errors.log`.

| Detected | Fixed by |
|---|---|
| A Medisoft NCD view that exists but fails here: its creator account (DEFINER) does not exist, or it names the old database. The cards count patients but the worklist is empty. | Re-created from its own definition, without the DEFINER or the old database name. The old definition is saved in `db/logs/host-view-*.sql`. |
| A Medisoft NCD view that is missing | Created from the bundled definition. |
| A module table or view that disappeared (dropped by hand, a partial restore) | Re-created by `db/migrate.php?action=heal`. It only creates what is missing and never touches a table that exists. |
| A newer migration is waiting | Applied, even when an old `hearts360_v2` is still on the server. |
| The nightly job has not run for over a day (no cron / Task Scheduler), or the vitals snapshot was never built | The module runs the nightly job itself, in the background, and writes to `bin/recompute_status.log` (or to `db/logs/` when `bin/` is not writable). |

The same fixes also happen during a request. If a screen hits one of these errors, the module fixes the cause and runs the read again, so the list still shows. A save is never run twice; its cause is fixed for the next try.

To look or fix by hand:

```bash
curl "http://localhost/hie/medisoft/hearts360/db/host-views.php"                 # status: PRESENT / BROKEN / MISSING
curl "http://localhost/hie/medisoft/hearts360/db/host-views.php?action=repair"   # repair broken, create missing
curl "http://localhost/hie/medisoft/hearts360/db/migrate.php?action=heal"         # re-create missing module tables
```

The cron job is still the better choice: it runs at 01:00, when nobody is working.

## A screen shows "Backend Error ... HTTP 500"

Since this update, the popup names the error, the file and the line (for example `Server error in medication-stock: ... (medication-stock.php:78)`). To test every screen at once, or to see the full message for one of them:

```bash
sudo -u www-data php /var/www/html/hie/medisoft/hearts360/bin/ubuntu/probe.php all
sudo -u www-data php /var/www/html/hie/medisoft/hearts360/bin/ubuntu/probe.php medication-stock
```

`CRASH` means PHP stopped with an error. `DEGRADED` means a query failed on this database: usually a column or table that is named differently here, or a table name in a different case. Each line prints a likely fix. Apache's own log is root-only on Ubuntu: `sudo tail -n 50 /var/log/apache2/error.log`

After the script, open `http://localhost/hie/medisoft/settings/ncd_deployment.php` for the remaining steps: the sweep, the write test and the Clinical Services tile. On Linux that page shows the cron commands instead of the Windows ones.
