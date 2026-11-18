# UPID Collection — Operations Guide

Documentation for the UPID collection tools added to fix invalid patient UPIDs before RHIE/HIE upload. Covers **why** bad UPIDs exist, **how** collection works, and **how to run** the manual, browser-auto, and cron modes.

Related: [RHIE_BATCH_OPERATIONS.md](./RHIE_BATCH_OPERATIONS.md) (batch system, `upid_filter.php`, realtime transfers).

---

## 1. Problem summary

### Invalid UPIDs block HIE uploads

RHIE excludes UPIDs that:

- Start with **`UP`** (local temporary IDs created when HIE was offline)
- Contain **spaces** or invisible characters

Filter logic: `rhie/config/upid_filter.php` → `rhieUpidIsExcluded()`.

Patients with these UPIDs in `upid_patients` are skipped for:

- Visit / encounter generation and upload
- Client registry batch
- Realtime referral transfers

### How bad UPIDs get into the database

| Source | When | Example |
|--------|------|---------|
| `app/api/generate_upid_tempid.php` | Facility `address.offline = 1` or user picks **Unknown (TEMPID)** on registration | `UP-0710-0552-3992` |
| `app/views/forms/fetch_citizen.php` | HIE timeout during citizen lookup | `UP-{MMDD}-{FOSA}-{random}` |
| Registration save | `Patient::insertPatient()` stores the temp UPID in `upid_patients` with `status = 1` | Stays until replaced |
| Data entry | Copy/paste with trailing spaces | `251119-0001-4106 ` |

Real HIE UPIDs look like: `251119-0001-4106` (digits and dashes, not starting with `UP`).

---

## 2. Solution overview

Three ways to find and fix invalid UPIDs:

| Mode | URL / command | Best for |
|------|----------------|----------|
| **Manual UI** | `tools/collect_upids.php` | Review list, collect one-by-one or in bulk |
| **Browser auto** | `tools/collect_upids_watch.php` | Dev PC — tab open, checks every 5 min |
| **Server cron** | `tools/collect_upids_cron.php` | Production / cashier PC — runs without login |

All modes use the same backend: `tools/CollectUpidService.php` and `tools/collect_upids_api.php`.

> Pages are **not linked from the main menu**. Operators use the URL directly (must be logged in for web tools).

---

## 3. What gets detected

Query targets `upid_patients` rows where:

```sql
upid LIKE 'UP%'
OR upid REGEXP '[[:space:]]'
OR upid != TRIM(upid)
```

Issue labels in the UI:

| Label | Meaning |
|-------|---------|
| System UP- | Temporary system-generated UPID |
| Spaces | Whitespace inside the UPID |
| Trim | Leading/trailing spaces |
| Bad chars | Invisible/non-printable characters (sanitized locally when possible) |

### Count invalid UPIDs

```sql
SELECT COUNT(*) FROM upid_patients
WHERE upid LIKE 'UP%'
   OR upid REGEXP '[[:space:]]'
   OR upid != TRIM(upid);
```

### List affected patients

```sql
SELECT up.upid_id, up.patient_id, up.client_id, up.upid,
       up.document_type, up.document_number, p.beneficiary
FROM upid_patients up
LEFT JOIN patients p ON p.patient_id = up.patient_id
WHERE up.upid LIKE 'UP%'
   OR up.upid REGEXP '[[:space:]]'
   OR up.upid != TRIM(upid)
ORDER BY up.upid_id;
```

---

## 4. Collection logic

For each invalid record, `CollectUpidService::collectUpid()`:

### Step A — Local sanitize only (no HIE call)

If the UPID only has spaces/invalid chars (not `UP-` prefix), sanitize with `rhieSanitizeUpid()` and update the DB.

### Step B — HIE collection

Otherwise resolve identity and call HIE:

| Patient data | Action |
|--------------|--------|
| `document_type` + `document_number` in `upid_patients` | `POST /api/v1/citizens/getCitizen` |
| No document, but 16-digit `patients.nida` | HIE lookup via **NID** |
| No document at all | Generate **TEMPID** (`TP-{patient}-{FOSA}-{random}`), same as “Unknown” registration, then HIE lookup |
| Document type UPI/UPID | Client Registry `GET /clientregistry/Patient?identifier=...` |

On success:

- Updates `upid_patients` (`upid`, `document_type`, `document_number`, `status = 1`)
- Propagates new UPID to `encounter_main`, `encounter_patients`, `encounters`, `upids` (when tables exist)

On failure:

- **Does not** create another `UP-…` placeholder
- Returns an error message (HIE down, duplicate UPID, citizen not found, etc.)

Batch limit: **25 patients per cron/watch run** (avoids PHP timeout).

---

## 5. Files reference

| File | Role |
|------|------|
| `tools/CollectUpidService.php` | Core: find invalid, collect from HIE, update DB |
| `tools/collect_upids_api.php` | JSON API (`list`, `collect`, `collect_pending`, `status`) |
| `tools/collect_upids.php` | Manual web UI |
| `tools/collect_upids_watch.php` | Auto web UI (interval default 5 min, `?minutes=10` to change) |
| `tools/collect_upids_cron.php` | CLI / cron script |
| `tools/collect_upids_cron.env.example.php` | Optional secret key for HTTP-triggered cron |
| `tools/logs/collect_upids_cron.log` | Cron stdout (created on first run) |
| `tools/logs/collect_upids_cron.lock` | Prevents overlapping cron runs |
| `rhie/config/upid_filter.php` | UPID sanitize + `UP%` exclusion for RHIE |

---

## 6. Manual UI (`collect_upids.php`)

**URL:** `https://<host>/hie/medisoft/tools/collect_upids.php`  
(adjust path to match deployment)

**Requires:** Medisoft login (`valid_user` session).

**Features:**

- Table of all invalid UPIDs with issue badges and collection plan
- **Collect** per row, **Collect selected**, **Collect all on page**
- Live log and **Before → After** results panel

---

## 7. Browser auto-watch (`collect_upids_watch.php`)

**URL:** `tools/collect_upids_watch.php`  
**Optional:** `?minutes=5` (1–60)

**Requires:** Logged-in session (expires if idle — use cron for 24/7).

**Behaviour:**

1. Runs immediately on page load
2. Every N minutes: checks pending count → calls `collect_pending` (up to 25)
3. Shows countdown, pending count, session totals, activity log
4. **Pause / Resume** and **Run now**

Use for testing on a dev PC. For production cashier/server PCs, prefer **cron** (Section 8).

---

## 8. Cron (`collect_upids_cron.php`)

**Requires:** CLI PHP, MySQL running, correct `link2.php` DB for that facility.

### Test manually

```bash
/opt/lampp/bin/php /opt/lampp/htdocs/hie/medisoft/tools/collect_upids_cron.php
```

Optional batch size argument (1–100, default 25):

```bash
/opt/lampp/bin/php .../collect_upids_cron.php 50
```

### Ubuntu + XAMPP crontab (every 5 minutes)

```bash
crontab -e
```

Add:

```cron
*/5 * * * * /opt/lampp/bin/php /opt/lampp/htdocs/hie/medisoft/tools/collect_upids_cron.php >> /opt/lampp/htdocs/hie/medisoft/tools/logs/collect_upids_cron.log 2>&1
```

### Production server (example)

```cron
*/5 * * * * /usr/bin/php /var/www/hie/medisoft/tools/collect_upids_cron.php >> /var/www/hie/medisoft/tools/logs/collect_upids_cron.log 2>&1
```

### Watch log

```bash
tail -f /opt/lampp/htdocs/hie/medisoft/tools/logs/collect_upids_cron.log
```

**Note:** The log file is created on the **first cron run**. `tail` before that shows “No such file” — this is normal.

### Example log output

```
[2026-06-16 14:05:01] START pending=3 limit=25
[2026-06-16 14:05:04] DONE updated=2 failed=1 processed=3 remaining=0
[2026-06-16 14:05:04]   OK Jean Mukama: UP-0710-0552-3992 -> 251119-0001-4106
[2026-06-16 14:05:04]   FAIL Marie Uwase: HIE unreachable: connection failed
[2026-06-16 14:10:01] START pending=0 limit=25
[2026-06-16 14:10:01] IDLE: Nothing to collect.
```

### One cron per facility

Each facility has its own database. Run cron on the server/PC that points `link2.php` (or `DB_NAME`) at that facility’s DB — or deploy one cron per facility VM.

### HTTP cron (optional)

For hosting panels that only support URL cron:

1. Copy `tools/collect_upids_cron.env.example.php` → `tools/collect_upids_cron.env.php`
2. Set a long random `key`
3. Call: `https://<host>/medisoft/tools/collect_upids_cron.php?key=YOUR_SECRET`

---

## 9. API reference (`collect_upids_api.php`)

All actions require logged-in session (web). Cron uses `CollectUpidService` directly.

| Action | Method | Description |
|--------|--------|-------------|
| `list` | GET | Invalid rows + total count |
| `status` | GET | Pending count + server time |
| `collect` | POST JSON `{"upid_id": 123}` | Collect one patient |
| `collect_pending` | POST JSON `{"limit": 25}` | Batch collect |

---

## 10. Troubleshooting

| Symptom | Likely cause | Fix |
|---------|----------------|-----|
| `tail`: log file not found | Cron has not run yet | Wait 5 min or run PHP manually once |
| `IDLE: Nothing to collect` | No invalid UPIDs | Normal — nothing to do |
| `HIE unreachable` | Network or HIE down | Fix connectivity; retry when HIE is up |
| `UPID already belongs to another patient` | Duplicate real UPID | Merge/reconcile patients manually |
| `Database connection failed` | MySQL not running | `sudo /opt/lampp/lampp startmysql` |
| Web tool: Unauthorized | Session expired | Log in again |
| `SKIP: Previous run still in progress` | Overlapping cron | Normal if run takes >5 min; check for stuck PHP |
| Encounters still not uploading | Visit not generated / other RHIE issue | Run RHIE batches; see RHIE_BATCH_OPERATIONS.md |
| New `UP-` IDs keep appearing | Facility offline or HIE timeouts on registration | Fix `address.offline`, HIE access; then collect |

### Clear stale lock (only if no PHP process is running)

```bash
rm -f /opt/lampp/htdocs/hie/medisoft/tools/logs/collect_upids_cron.lock
```

### Verify crontab

```bash
crontab -l
```

---

## 11. Related registration fixes (context)

These changes reduce bad UPIDs and transfer errors but are separate from the collection tools:

| Change | File |
|--------|------|
| Removed debug `echo` corrupting referral JSON | `rhie/controllers/EncounterController.php` |
| Targeted visit/referral encounter ensure on transfer save | `rhie/services/RealtimeTransferService.php` |
| Return real `referral.id` after insert (not `diag_client.id`) | `transfert/models/ReferralModel.php` |
| Direct DB reads for realtime HIE upload (not HTTP to production) | `RHIE_BATCH_DIRECT` in `RealtimeTransferService` |

---

## 12. Quick operator runbook

```
FIND invalid UPIDs (SQL)
  SELECT COUNT(*) FROM upid_patients WHERE upid LIKE 'UP%' OR upid REGEXP '[[:space:]]';

MANUAL fix (browser, logged in)
  Open tools/collect_upids.php → Collect all

AUTO fix (cashier PC / server)
  crontab -e → */5 * * * * php .../tools/collect_upids_cron.php >> .../logs/collect_upids_cron.log 2>&1

TEST cron once
  /opt/lampp/bin/php .../tools/collect_upids_cron.php

MONITOR
  tail -f .../tools/logs/collect_upids_cron.log

PREREQUISITES
  MySQL running, HIE credentials in config/hie.php, correct facility DB in link2.php
```

---

*Last updated: June 2026 — UPID collection tools (manual, watch, cron).*
