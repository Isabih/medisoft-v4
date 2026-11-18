# RHIE Batch System — Operations & Recovery Guide

Handover documentation for operators and developers who were not part of the original incident. Covers the server crash, fixes applied, deployment steps, and how to run and verify the batch system safely.

**Related:** [RHIE Central Registry](./RHIE_CENTRAL_REGISTRY.md) — HIE state in `medisoft_hie`, backup/sync conflict fix, migration steps.

---

## 1. Incident summary

### What happened

The production server crashed under heavy MySQL load. Root cause: **`master_batch.php` was scheduled to run every minute** (`* * * * *`) while processing **10 health facilities** at once.

### Why it crashed

- Multiple `master_batch.php` processes overlapped (new run every 60 seconds, each run could take several minutes).
- Each run connected to all facility databases and issued heavy queries.
- Batches also made HTTP calls back to the application (`medisoft.rw`), adding more load.
- Result: many concurrent PHP + MySQL processes, CPU/RAM exhaustion, server instability.

### Old cron (do not use)

```cron
* * * * * cd /var/www/hie/medisoft/rhie/batches && /usr/bin/php master_batch.php >> /var/log/rhie.log 2>&1
```

---

## 2. System architecture

### Databases

| Database | Role | Host |
|----------|------|------|
| `medisoft_hie` | Central registry of all facilities | `104.251.216.154` |
| `health_facilities` table | Lists each facility and its DB credentials | in `medisoft_hie` |
| Per-facility DBs (e.g. `kinyinya_25_new`) | All clinical data for that health center | same MySQL host |

List facilities from the central DB:

```sql
USE medisoft_hie;
SELECT id, name, fosaid, db_name FROM health_facilities;
```

### Current facilities (10)

```
kibungo_435_new
rukira_441
remerakgl_23_new
gisenyi_198
Bumbogo_552_new
kayanga_21_new
kinyinya_25_new
rubungo_28_new2
gituku_433_new
jarama_434_new
```

> **Note:** `Bumbogo_552_new` has a capital `B` — use the exact name from `health_facilities`.

### HIE upload status (`rhie_status` column)

| Value | Meaning |
|-------|---------|
| 0 | Old / not processed |
| 1 | Uploaded to HIE |
| 2 | Ready to upload |
| 3 | Error |

### Server paths

| Item | Path |
|------|------|
| Application root | `/var/www/hie/medisoft` |
| Batch scripts | `/var/www/hie/medisoft/rhie/batches/` |
| Batch config | `/var/www/hie/medisoft/rhie/config/batch_config.php` |
| Batch logs | `/var/www/hie/medisoft/rhie/logs/` |
| Cron log | `/var/log/rhie.log` |
| PHP lock file | `/tmp/rhie_master_batch.lock` |

---

## 3. What was changed (code fixes)

### 3.1 Batch hardening

| File | Purpose |
|------|---------|
| `rhie/batches/batch_helpers.php` | Locking, logging, runtime limits, backlog metrics |
| `rhie/config/batch_config.php` | Throttle settings (facilities/run, records/batch, max runtime) |
| `rhie/batches/master_batch.php` | Single process runs all stages; stops gracefully on time budget |
| `rhie/batches/run_master_batch.sh` | Shell wrapper (**known issue — see Section 6**) |
| `rhie/batches/batch_status.php` | CLI tool to view backlog across all facilities |
| `rhie/batches/process_upload_retry_batch.php` | Retries failed HIE uploads |

### 3.2 Batch pipeline (`master_batch.php` order)

1. `client_registry_batch.php` — register clients to HIE
2. `generate_encounters_batch.php` — build encounter records locally
3. `upload_visit_encounters_batch.php` — upload visit encounters
4. `process_upload_retry_batch.php` — retry failed transfers
5. `upload_encounters_batch.php` — upload observations (labs, vitals, etc.)

**Transfers in cron:** `upload_visit_ref_encounters_batch.php` is **disabled** by default (`enable_transfer_batch => false`). Transfers run **in realtime** when a referral is saved.

### 3.3 Throttle settings (`rhie/config/batch_config.php`)

| Setting | Value | Meaning |
|---------|-------|---------|
| `max_execution_seconds` | 540 | Stop after 9 minutes |
| `max_facilities_per_run` | 2 | Only 2 facilities per cron run |
| `max_records_per_batch` | 25 | Max records per upload stage |
| `max_clients_registry_per_run` | 15 | Client registry limit per run |
| `retry_batch_max_records` | 5 | Max retry queue items per run |
| `recommended_cron_minutes` | 15 | Minimum safe cron interval |
| `memory_limit` | 256M | PHP memory cap for batches |
| `enable_transfer_batch` | false | Transfers handled realtime, not in cron |

### 3.4 Removed HTTP self-calls

Batches now call models/controllers **directly** instead of HTTP requests to `medisoft.rw`, reducing server load.

### 3.5 UPID filtering (`rhie/config/upid_filter.php`)

- Strips spaces and invisible characters from UPIDs before HIE upload.
- **Excludes** UPIDs starting with `UP` (test/invalid IDs).

### 3.6 Realtime referral transfers

| File | Role |
|------|------|
| `rhie/services/RealtimeTransferService.php` | On referral save: generate encounters → upload visit → upload referral + transfer |
| `transfert/controllers/ReferralController.php` | Calls realtime service after insert |

HIE endpoints used:

| Endpoint | Purpose |
|----------|---------|
| `POST /shr/Encounter` | Visit and referral encounters |
| `POST /shr/Encounter/transfer` | Transfer encounters |

### 3.7 Retry queue (per facility DB)

| File | Role |
|------|------|
| `db/rhie_upload_queue.sql` | Migration SQL |
| `rhie/models/UploadQueueModel.php` | Enqueue failed transfers with exponential backoff |

### 3.8 Central HIE registry (medisoft_hie)

HIE integration state (upload status, patient registry, staging) is stored in the **central** database so local→online clinical sync does not conflict with batch updates.

| File | Role |
|------|------|
| `db/rhie_central_registry.sql` | DDL for central tables |
| `rhie/models/RhieRegistryModel.php` | Central read/write API |
| `rhie/batches/migrate_central_registry.php` | One-time migration |

**Full guide:** [RHIE_CENTRAL_REGISTRY.md](./RHIE_CENTRAL_REGISTRY.md)

### 3.9 UPID collection tools

Invalid UPIDs (especially `UP-…` temp IDs and UPIDs with spaces) block all RHIE uploads. Collection tools find these in `upid_patients`, request real UPIDs from HIE, and update related encounter tables.

| File | Role |
|------|------|
| `tools/CollectUpidService.php` | Core collection logic |
| `tools/collect_upids.php` | Manual web UI (hidden URL) |
| `tools/collect_upids_watch.php` | Browser auto-runner (every 5 min) |
| `tools/collect_upids_cron.php` | CLI cron script (recommended for production PCs) |
| `tools/collect_upids_api.php` | JSON API for web tools |

**Full guide:** [docs/UPID_COLLECTION.md](./UPID_COLLECTION.md)

**Example cron (every 5 minutes, Ubuntu XAMPP):**

```cron
*/5 * * * * /opt/lampp/bin/php /opt/lampp/htdocs/hie/medisoft/tools/collect_upids_cron.php >> /opt/lampp/htdocs/hie/medisoft/tools/logs/collect_upids_cron.log 2>&1
```

---

## 4. New server setup (step-by-step)

For a fresh deploy or a new operator taking over.

### Step 1 — Deploy code

```bash
cd /var/www/hie/medisoft
git pull
```

Confirm required files exist:

```bash
ls -la rhie/batches/master_batch.php
ls -la rhie/batches/batch_helpers.php
ls -la rhie/batches/batch_status.php
ls -la rhie/batches/process_upload_retry_batch.php
ls -la rhie/config/batch_config.php
ls -la db/rhie_upload_queue.sql
```

### Step 2 — Run queue migration on every facility DB

**Important:** Run in the **bash shell** (`root@server#`), **not** inside the `mysql>` prompt.

#### Option A — using the SQL file

```bash
cd /var/www/hie/medisoft

for DB in \
  kibungo_435_new \
  rukira_441 \
  remerakgl_23_new \
  gisenyi_198 \
  Bumbogo_552_new \
  kayanga_21_new \
  kinyinya_25_new \
  rubungo_28_new2 \
  gituku_433_new \
  jarama_434_new
do
  echo "=== Migrating $DB ==="
  mysql -h 104.251.216.154 -u remote -p "$DB" < db/rhie_upload_queue.sql
  echo "Done: $DB"
done
```

#### Option B — inline SQL (if file is missing on server)

```bash
for DB in kibungo_435_new rukira_441 remerakgl_23_new gisenyi_198 Bumbogo_552_new kayanga_21_new kinyinya_25_new rubungo_28_new2 gituku_433_new jarama_434_new
do
  echo "=== Migrating $DB ==="
  mysql -h 104.251.216.154 -u remote -p "$DB" <<'EOF'
CREATE TABLE IF NOT EXISTS `rhie_upload_queue` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `client_id` INT NOT NULL,
  `referral_id` INT DEFAULT NULL,
  `encounter_date` DATE NOT NULL,
  `upload_type` VARCHAR(40) NOT NULL DEFAULT 'transfer',
  `attempts` INT NOT NULL DEFAULT 0,
  `max_attempts` INT NOT NULL DEFAULT 8,
  `last_error` TEXT DEFAULT NULL,
  `next_retry_at` DATETIME NOT NULL,
  `status` ENUM('pending','processing','failed','done') NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_queue_status_retry` (`status`, `next_retry_at`),
  KEY `idx_queue_client_date` (`client_id`, `encounter_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
EOF
  echo "Done: $DB"
done
```

### Step 3 — Verify migration

```bash
for DB in kibungo_435_new rukira_441 remerakgl_23_new gisenyi_198 Bumbogo_552_new kayanga_21_new kinyinya_25_new rubungo_28_new2 gituku_433_new jarama_434_new
do
  echo -n "$DB: "
  mysql -h 104.251.216.154 -u remote -p -N -e \
    "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$DB' AND table_name='rhie_upload_queue';"
done
```

Each line must show `1`.

Or spot-check in MySQL:

```sql
USE kinyinya_25_new;
SHOW TABLES LIKE 'rhie_upload_queue';
DESCRIBE rhie_upload_queue;
```

### Step 4 — Test batch manually

```bash
rm -f /tmp/rhie_master_batch.lock

time /usr/bin/php /var/www/hie/medisoft/rhie/batches/master_batch.php
```

Expected output:

```
[timestamp] Running client_registry_batch.php
[timestamp] Finished client_registry_batch.php in Xs
[timestamp] Running generate_encounters_batch.php
...
```

Check logs:

```bash
tail -50 /var/www/hie/medisoft/rhie/logs/master_batch.log
/usr/bin/php /var/www/hie/medisoft/rhie/batches/batch_status.php
```

Note the **`real`** time from `time` — the cron interval must be longer than this.

### Step 5 — Set safe cron

**Use direct PHP** (not `run_master_batch.sh` — see Section 6):

```bash
crontab -e
```

Add:

```cron
*/15 * * * * cd /var/www/hie/medisoft/rhie/batches && /usr/bin/php master_batch.php >> /var/log/rhie.log 2>&1
```

Verify:

```bash
crontab -l | grep rhie
```

#### Cron interval rule

| Measured `real` runtime | Safe cron |
|-----------------------|-----------|
| Under ~6 minutes | `*/15` |
| ~6–12 minutes | `*/20` |
| ~12–20 minutes | `*/30` |

---

## 5. Verification checklist

Run after deploy or any batch change.

| # | Check | Command | Expected |
|---|-------|---------|----------|
| 1 | No stuck batch process | `ps aux \| grep master_batch \| grep -v grep` | No output (or one active run during cron) |
| 2 | Cron is not every minute | `crontab -l` | `*/15` or higher, **not** `* * * * *` |
| 3 | Cron uses direct PHP | `crontab -l \| grep rhie` | `php master_batch.php`, **not** `run_master_batch.sh` |
| 4 | Queue table exists | Migration verify loop (Step 3) | All lines show `1` |
| 5 | Batch runs successfully | `time php .../master_batch.php` | Runs all stages; `real` time under 9 min |
| 6 | Logs are written | `tail rhie/logs/master_batch.log` | START / RUNNING / FINISHED entries |
| 7 | Backlog readable | `php rhie/batches/batch_status.php` | JSON with 10 facilities, no PHP errors |
| 8 | Retry queue works | `batch_status.php` → `retry_queue_pending` | `0` or decreasing over time |
| 9 | No overlap on double-run | Run batch twice quickly | Second exits with "already running" |

---

## 6. Known issue: `run_master_batch.sh` double-lock

**Do not use `run_master_batch.sh` in cron until this is fixed.**

### Problem

The shell script locks `/tmp/rhie_master_batch.lock`, then `exec`s PHP. PHP inherits that lock and tries to lock the **same file** again in `batch_helpers.php` — which fails even within the same process.

### Symptom

```
Another rhie_master_batch process is already running. Exiting.
real    0m0.065s
```

The cron fires every 15 minutes but the batch **never actually runs**.

### Workaround (current production)

Use direct PHP in cron:

```cron
*/15 * * * * cd /var/www/hie/medisoft/rhie/batches && /usr/bin/php master_batch.php >> /var/log/rhie.log 2>&1
```

PHP locking in `batch_helpers.php` is sufficient for overlap protection.

### Permanent fix (for developers)

Change the shell wrapper to use a **different** lock file (e.g. `/tmp/rhie_master_batch_cron.lock`), or remove shell `flock` and let PHP handle locking only.

---

## 7. Monitoring

### Backlog status

```bash
/usr/bin/php /var/www/hie/medisoft/rhie/batches/batch_status.php
```

Key fields:

| Field | Meaning |
|-------|---------|
| `visits_pending` | Visits waiting for HIE upload |
| `observations_pending` | Labs, vitals, and other observations |
| `referrals_pending` | Referral encounters waiting |
| `retry_queue_pending` | Failed transfers waiting for retry |

### Batch log

```bash
tail -100 /var/www/hie/medisoft/rhie/logs/master_batch.log
```

### Cron log

```bash
tail -100 /var/log/rhie.log
```

### Metrics files (if present)

```bash
tail -20 /var/www/hie/medisoft/rhie/logs/batch_metrics.jsonl
cat /var/www/hie/medisoft/rhie/logs/batch_status.json
```

### Optional daily status cron

```cron
0 8 * * * /usr/bin/php /var/www/hie/medisoft/rhie/batches/batch_status.php >> /var/log/rhie_status.log 2>&1
```

---

## 8. Backlog expectations

After the crash there was a large backlog across all facilities. With current throttling (**2 facilities per run**, **25 records per batch**, every **15 minutes**), catch-up takes **weeks**, not hours. This is intentional to prevent another server crash.

### To speed up (only after server is stable for several days)

1. Increase `max_facilities_per_run` (e.g. 2 → 3)
2. Increase `max_records_per_batch` (e.g. 25 → 50)
3. Change **one setting at a time** and monitor MySQL CPU for 24 hours

Edit: `rhie/config/batch_config.php`

---

## 9. Troubleshooting

| Symptom | Likely cause | Fix |
|---------|--------------|-----|
| Server slow / MySQL high CPU | Old `* * * * *` cron or overlapping runs | Set `*/15`; ensure only one cron line for rhie |
| Batch exits in 0.06s | `run_master_batch.sh` double-lock | Use direct `php master_batch.php` in cron |
| "already running" on manual test | Real run in progress or stale lock | `ps aux \| grep master_batch`; if none: `rm -f /tmp/rhie_master_batch.lock` |
| No `master_batch.log` | Batch never completed successfully | Run manual test (Section 4, Step 4) |
| `retry_queue_pending` errors | Migration not run on facility DB | Run Section 4, Step 2 |
| Transfers not in HIE | Realtime upload failed | Check `rhie_upload_queue` in facility DB; retry batch will pick up |
| UPIDs rejected by HIE | Invalid/test UPIDs | UPIDs starting with `UP` are excluded by design — run UPID collection (Section 3.8, [UPID_COLLECTION.md](./UPID_COLLECTION.md)) |

### Check if batch is running

```bash
ps aux | grep -E 'master_batch' | grep -v grep
```

### Clear stale lock (only when no process is running)

```bash
rm -f /tmp/rhie_master_batch.lock
```

### Bash vs MySQL — common mistake

| Prompt | What to use |
|--------|-------------|
| `root@server:~#` (bash) | `for`, `echo`, `mysql ... <<'EOF'` |
| `mysql>` (MySQL) | `USE`, `CREATE TABLE`, `SELECT`, `SHOW` |

Shell loops and heredocs **do not work** inside the `mysql>` prompt.

---

## 10. Files changed (developer reference)

```
rhie/batches/batch_helpers.php
rhie/batches/master_batch.php
rhie/batches/run_master_batch.sh
rhie/batches/batch_status.php
rhie/batches/process_upload_retry_batch.php
rhie/config/batch_config.php
rhie/config/upid_filter.php
rhie/services/RealtimeTransferService.php
rhie/models/UploadQueueModel.php
rhie/models/UploadEncounterModel.php
transfert/controllers/ReferralController.php
transfert/models/ReferralModel.php
db/rhie_upload_queue.sql
tools/CollectUpidService.php
tools/collect_upids.php
tools/collect_upids_watch.php
tools/collect_upids_cron.php
tools/collect_upids_api.php
docs/UPID_COLLECTION.md
```

---

## 11. Quick operator runbook (one page)

```
DEPLOY
  cd /var/www/hie/medisoft && git pull

MIGRATE (once per facility DB)
  Create rhie_upload_queue on all facility databases (Section 4, Step 2)

TEST
  time php rhie/batches/master_batch.php
  tail rhie/logs/master_batch.log
  php rhie/batches/batch_status.php

CRON (production)
  */15 * * * * cd /var/www/hie/medisoft/rhie/batches && /usr/bin/php master_batch.php >> /var/log/rhie.log 2>&1

MONITOR
  php rhie/batches/batch_status.php (daily)
  tail /var/log/rhie.log (after cron fires)
  tail tools/logs/collect_upids_cron.log (UPID collection, if cron enabled)

UPID COLLECTION (invalid UP-… or spaced UPIDs)
  See docs/UPID_COLLECTION.md
  */5 * * * * php tools/collect_upids_cron.php >> tools/logs/collect_upids_cron.log 2>&1

NEVER
  * * * * * (every minute)
  run_master_batch.sh in cron (until double-lock is fixed)
```

---

*Last updated: June 2026 — after RHIE batch server crash recovery.*
