# FP migrations — the short version

Five steps. About 5 minutes. You do all of it in a browser, on the machine
running Medisoft. Nothing here needs the command line.

Full checklist: `INSTALL.md` · Troubleshooting: `RUNBOOK.md`

---

## Step 1 — Back up

Open:

    http://localhost/hie/medisoft/fp/db/backup.php?run=yes

Wait for it to finish. **Good looks like:**

    OK - native dump: C:\xampp\backups\zaza_445-20260905-222813.sql (70.6 MB)

Write the file name down. If anything goes wrong later, this is what saves you.

> Don't use XAMPP's own `mysqldump` — it can't log in to MySQL 8. `backup.php`
> already knows where the right one is.

---

## Step 2 — Look before you touch

Open:

    http://localhost/hie/medisoft/fp/db/migrate.php

This page **changes nothing**. It just tells you where the database stands.
Read the bottom line and pick your case:

| What the page says | What you do |
|---|---|
| `0 applied, 4 pending` | Step 3 — normal new install |
| `4 applied, 0 pending` · *Database is up to date* | Nothing to do. Skip to step 5 |
| It offers `?action=adopt` | This centre had FP tables before the runner existed. Run `?action=adopt` **first**, then step 3 |

---

## Step 3 — Apply them

Open:

    http://localhost/hie/medisoft/fp/db/migrate.php?action=up

**Good looks like** — every migration ends in `OK`:

    --- 001  Core FP schema ---                       OK (2783 ms)
    --- 002  Billing bridge ---                       OK (555 ms)
    --- 003  Allow row_type 'lab' ---                 OK (12 ms)
    --- 004  Link fp_v_deliveries to maternity ---    OK (254 ms)

    4 migration(s) applied. Database is up to date.

**If one fails:** it stops there and prints which one and why. Nothing after it
ran, and nothing half-ran — each migration is all-or-nothing. Fix the cause,
then open `?action=up` again. Re-running is always safe.

**Never edit a file in `migrations/`.** Each one is fingerprinted; changing it
after it has been applied breaks the check.

---

## Step 4 — Read the tarification lines under 002

Look at what migration 002 printed.

**If it says:**

    All seed acts found in this centre's tarification.

You're done — nothing to do.

**If it lists a TARIFICATION GAP** with act names, then:

1. Copy the act names down **exactly** as printed.
2. In Medisoft: **Tarification → ACTS MEDICAL** → add each one with its prices.
3. Open `…/fp/db/install-billing.php?action=install`
4. The gap list should now be empty.

---

## Step 5 — Check it's healthy

Open:

    http://localhost/hie/medisoft/fp/db/selftest.php

**Good looks like:**

    SUMMARY: 30 pass, 0 warn, 0 fail
    STATUS: HEALTHY

Two lines are go/no-go. Both must say PASS:

- `services id 4 is the PF service`
- `Every insurance in use has a price column`

If either one fails, **stop** — this centre is set up differently from the base.
Report it before letting anyone use the module.

---

## The one thing to remember afterwards

**After every `git pull`, someone opens `db/migrate.php?action=up`.**
New code often ships new migrations. If nobody runs it, the module breaks in
ways that look random.

And `db/selftest.php` is the daily health check — it's safe to open any time.

---

## If it goes wrong

Try the smallest fix first.

1. **A migration failed** → read the reason, fix it, re-run `?action=up`.
2. **Deliveries / postpartum figures look wrong** → `db/maternity-link.php?rollback=yes`
3. **FP data is corrupt but the rest of Medisoft is fine** →
   `db/install.php?action=schema&force=1`
   Drops **only** `fp_` tables and views — never a Medisoft table. Back up first.
4. **Last resort** → restore your step-1 backup with MySQL 8's `mysql.exe`.

Run `db/selftest.php` again after any of these.
