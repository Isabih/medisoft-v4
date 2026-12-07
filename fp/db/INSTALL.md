# FP module — installation checklist

One page for the technician installing Family Planning at a health centre.
Tick each box in order. Expected time: 30–45 minutes.
Full detail: `db/RUNBOOK.md`.

Centre: ______________________  Database: ______________  Date: ____________

---

## 0. Before you start

- [ ] Medisoft is running on this machine (XAMPP, **MySQL 8**, PHP 8.x) and you can log in as admin.
- [ ] You know the Medisoft root (normally `C:\xampp\htdocs\hie\medisoft\`) and `link.php` is in it.
- [ ] MySQL 8's own client tools are present: `C:\Program Files\MySQL\MySQL Server 8.0\bin\`.
      XAMPP's bundled MariaDB tools **cannot** talk to this server — do not use them.
- [ ] You have git access to the module repository.

## 1. Backup

- [ ] Take a full backup **before** anything else:
      `"C:\Program Files\MySQL\MySQL Server 8.0\bin\mysqldump.exe" -u root -p <database> > C:\xampp\backups\<database>-YYYYMMDD.sql`
- [ ] Write the file path here: __________________________________________

## 2. Files

- [ ] `git pull` the module into `C:\xampp\htdocs\hie\medisoft\fp\` (the live copy).
- [ ] Copy the **same** files to `C:\xampp\htdocs\fp\` (the standalone demo copy — used for training; never touches the database).
- [ ] Confirm `fp\.htaccess`, `fp\index.html`, `fp\api\`, `fp\db\migrations\` are all present.

## 3. Host integration (two files outside `fp\`)

These are the two things a reinstall forgets. Confirm each is in place:

- [ ] `vitals\js\triage.js` — route map: service **4** → `../fp/index.html`
      (after vitals, "Continue to PF Consultation" opens the module).
- [ ] `applications1x.php` (Medical Services page) — the FAMILY PLANNING tile is present
      next to PF (`modern_service_card(... 'fp/index.html')`). It is no longer on `applicationsx.php`.

## 4. Database

- [ ] Open `http://localhost/hie/medisoft/fp/db/migrate.php` — read the status. It changes nothing.
- [ ] **New centre (no FP tables yet):** open `…/migrate.php?action=up`.
      **Centre installed before migrations existed:** open `…/migrate.php?action=adopt`, then `?action=up`.
- [ ] Every migration shows `OK`. If one fails, it says which and why — fix, then re-run `?action=up` (safe to repeat). Do **not** edit migration files.
- [ ] Read the **TARIFICATION GAP** lines under migration 002 (if any). Note the act names listed: ______________________________________

## 5. Tarification (only if step 4 listed gaps)

- [ ] In Medisoft: Tarification → ACTS MEDICAL, add each missing act with its prices, using the **exact** English name printed in step 4.
- [ ] Re-run `…/migrate.php?action=up` or `…/db/install-billing.php?action=install` (both idempotent) — the gap list should now be empty.

## 6. Facility identity

- [ ] In Medisoft, confirm the facility record (`address`, row 1) has **province, district, hospital and health centre** filled in. The printed MoH form and the HMIS report header read from it.

## 7. Health check

- [ ] Open `http://localhost/hie/medisoft/fp/db/selftest.php`.
- [ ] `STATUS: HEALTHY` or `OK (with warnings)` and **0 fail**. Any `FAIL` line names the problem — fix it before continuing.
- [ ] `services id 4 is the PF service` → PASS and `Every insurance in use has a price column` → PASS.
      If either fails, this centre differs from the seeded base — **stop and report** before go-live.

## 8. Smoke test (as a nurse, in the browser)

Press **Ctrl+Shift+R** on the module first — browsers cache the old scripts.

- [ ] Reception → *Existing* → pick a patient → Get New Service → **PF**.
- [ ] Triage → enter vitals → *Continue to PF Consultation* → the module opens **with the vitals prefilled**.
- [ ] Choose a method → the Billing step proposes the acts → *Confirm & bill* → the line appears on the patient's Medisoft invoice at the correct insurance price.
- [ ] Complete the consultation → the patient shows as **Serviced** in the Worklist and appears in the FP List with the method.
- [ ] Appointments page opens and shows the booking just made.
- [ ] Reports → HMIS shows live figures; `hmis-report.php` prints.
- [ ] EN / FR / RW switch works.

## 9. Roles

- [ ] Log in as a **pharmacist** → only Stock is reachable.
- [ ] Log in as a **manager** or **accountant** → only the HMIS report is reachable.
- [ ] Any other post → no FP access.

## 10. Record and hand over

- [ ] Note here: migrations applied ______  selftest summary ______________  installer ______________
- [ ] Give the nurse-in-charge the URL and the two things to remember: the daily health check is `db/selftest.php`, and after every `git pull` someone runs `db/migrate.php?action=up`.

---

## If something goes wrong

Smallest lever first — details in `db/RUNBOOK.md` → *Rollback levers*.

1. Postpartum/maternity view misbehaving → `db/maternity-link.php?rollback=yes`
2. Bad file deployment → redeploy `fp\` from the last good copy
3. Corrupt FP data, host intact → `db/install.php?action=schema&force=1` (drops **only** `fp_` objects; take a backup first)
4. Last resort → restore the step-1 backup with MySQL 8's `mysql.exe`

After any rollback, run `db/selftest.php` again.
