# RHIE Central Registry — Architecture & Migration Guide

Documentation for the **HIE metadata separation** change: clinical data stays in facility databases; all HIE integration state lives in the central `medisoft_hie` database. This prevents local→online backup sync from conflicting with RHIE batch updates.

For batch operations (cron, throttling, recovery), see [RHIE_BATCH_OPERATIONS.md](./RHIE_BATCH_OPERATIONS.md).

---

## 1. Problem we solved

### Context

Medisoft runs on a **multi-database** setup:

| Layer | Role |
|-------|------|
| **Local DB** (facility PC / XAMPP) | Where clinicians record visits, orders, labs, etc. |
| **Online facility DB** (server) | Mirror of local data via backup/sync |
| **Central `medisoft_hie`** | Registry of all facilities and (now) global HIE state |

RHIE batches run on the **server** and push FHIR data to the national HIE.

### The conflict

Previously, while pushing to HIE, the system updated columns on **the same tables** that local backup syncs:

- `clientts.rhie_status`
- `orders.rhie_status`
- `lab_results.rhie_status`
- `vital_sign.rhie_status`
- `diag_client.rhie_status`
- `ncds.rhie_status`
- `upid_patients.status`
- `encounter_main.rhie_status` / `encounter_patients.rhie_status`

When the online DB was updated by RHIE and then local backup arrived with older values, sync could **fail** or **roll back** HIE status — causing duplicate uploads, stuck records, or inconsistent state.

### The fix

**Separate data ownership:**

- **Local / synced tables** = clinical truth only (never updated by HIE batches).
- **Central `medisoft_hie` tables** = HIE staging, upload status, patient registry (never synced from local).

---

## 2. New architecture

```
┌─────────────────────┐
│  Local facility DB  │  Clinical work (patients, clientts, orders, …)
└──────────┬──────────┘
           │  One-way sync (clinical tables only)
           ▼
┌─────────────────────┐
│ Online facility DB  │  Read by RHIE batches for FHIR payloads
└──────────┬──────────┘
           │  Read clinical + write HIE state ONLY to central
           ▼
┌─────────────────────┐
│   medisoft_hie      │  rhie_encounter_manifest
│   (central)         │  rhie_source_processed
│                     │  rhie_patient_registry
│                     │  rhie_push_log
└──────────┬──────────┘
           │  POST FHIR
           ▼
┌─────────────────────┐
│   National HIE      │  Client Registry + SHR
└─────────────────────┘
```

### What still lives in the facility DB (server-only)

These tables are used for **building FHIR payloads** (joins with clinical data). They should **not** be synced from local backup:

| Table | Purpose |
|-------|---------|
| `encounter_main` | Staging row for visit / transfer encounters |
| `encounter_patients` | Staging rows for observations (labs, vitals, meds, …) |
| `rhie_upload_queue` | Retry queue for failed realtime transfers |

Upload success is recorded in **central** `rhie_encounter_manifest`; facility encounter tables may still get `rhie_status = 1` for backward-compatible queries.

---

## 3. Central database tables

All tables are in **`medisoft_hie`**. Migration SQL: `db/rhie_central_registry.sql`.

### `rhie_encounter_manifest`

Tracks every encounter UUID staged or uploaded to HIE.

| Column | Description |
|--------|-------------|
| `facility_id` | From `health_facilities.id` |
| `encount_id` | FHIR Encounter UUID |
| `level` | `main` (visit/transfer) or `detail` (observation) |
| `type` | e.g. `VISIT_ENCOUNTER`, `E_TRANSFER`, `referral`, `lab`, … |
| `push_status` | `staged` → ready to upload; `uploaded` → sent to HIE; `failed` |
| `client_id`, `encounter_date`, `source_table`, `source_id` | Link back to clinical row |

### `rhie_source_processed`

Replaces **`rhie_status = 1`** updates on clinical tables during **generate**.

| Column | Description |
|--------|-------------|
| `facility_id`, `source_table`, `source_id`, `encounter_date` | Unique key per clinical row |
| `action` | `staged` (included in encounter generation) or `uploaded` |

Generate batches query: clinical rows **NOT IN** this table instead of `rhie_status = 0`.

### `rhie_patient_registry`

Replaces **`upid_patients.status`** updates during **client registry** push.

| Column | Description |
|--------|-------------|
| `facility_id`, `upid` | Primary key |
| `registry_status` | `pending`, `registered`, `failed` |
| `registered_at`, `last_http_status`, `last_error` | Audit fields |

Upload batches require `registry_status = 'registered'` before sending encounters.

### `rhie_push_log`

Audit log of HTTP pushes to HIE (success/failure, endpoint, HTTP status).

---

## 4. Pipeline behavior (after change)

### Stage 1 — Client registry (`client_registry_batch.php`)

1. Read patient demographics from **facility DB**.
2. POST FHIR `Patient` to HIE Client Registry.
3. Write result to **`rhie_patient_registry`** (central only).
4. Does **not** update `upid_patients.status` on the facility DB.

### Stage 2 — Generate encounters (`generate_encounters_batch.php`)

1. Select clinical rows not yet in **`rhie_source_processed`**.
2. Insert staging rows into `encounter_main` / `encounter_patients` (facility DB).
3. Insert matching rows into **`rhie_encounter_manifest`** with `push_status = staged`.
4. Mark clinical rows in **`rhie_source_processed`** (central).
5. Does **not** update `orders.rhie_status`, `clientts.rhie_status`, etc.

### Stage 3 — Upload visits / transfers (`upload_visit_encounters_batch.php`, `upload_visit_ref_encounters_batch.php`)

1. Select encounters where patient is **`registered`** in central registry and manifest is `staged`.
2. POST FHIR to HIE.
3. On HTTP **200/201**: update **`rhie_encounter_manifest`** to `uploaded` and log to **`rhie_push_log`**.

### Stage 4 — Upload observations (`upload_encounters_batch.php`)

Same pattern for referral/observation encounters; marks central manifest on success only.

### Realtime transfers (`RealtimeTransferService.php`)

On referral save: generate encounters → upload visit → upload transfer. Failures enqueue to `rhie_upload_queue` (facility DB, excluded from sync).

---

## 5. Files added or changed

### New files

| File | Purpose |
|------|---------|
| `db/rhie_central_registry.sql` | DDL for central tables |
| `rhie/models/RhieRegistryModel.php` | Central DB read/write API |
| `rhie/config/registry_sql.php` | Cross-DB SQL helpers (`rhiePatientRegisteredSql`, …) |
| `rhie/batches/migrate_central_registry.php` | One-time migration runner |
| `docs/RHIE_CENTRAL_REGISTRY.md` | This document |

### Modified files

| File | Change |
|------|--------|
| `rhie/models/EncounterModel.php` | Staging writes to central manifest; `mark*` → `rhie_source_processed` |
| `rhie/controllers/EncounterController.php` | Pending queries use central “not staged”; accepts `facility_id` |
| `rhie/models/UploadEncounterModel.php` | Upload marks central manifest; accepts `facility_id` |
| `rhie/models/ClientRegistryModel.php` | Registry status in central only |
| `rhie/controllers/ClientRegistryController.php` | Updates `rhie_patient_registry` |
| `rhie/controllers/UploadVisitEncounterController.php` | Marks uploaded only on HTTP success |
| `rhie/controllers/UploadEncounterController.php` | Passes HTTP status to manifest update |
| `rhie/services/RealtimeTransferService.php` | Uses central manifest for visit status |
| `rhie/batches/batch_helpers.php` | Backlog from central tables |
| `rhie/batches/batch_status.php` | Reports central pending counts |
| `rhie/batches/client_registry_batch.php` | Central registry filter for pending patients |
| `rhie/batches/generate_encounters_batch.php` | Passes `facility_id` to controller |
| `rhie/batches/upload_*_batch.php` | Central patient registry in SQL; `facility_id` on models |

---

## 6. Deployment

### Step 1 — Run central migration (once per environment)

```bash
cd /var/www/hie/medisoft   # or your app root
php rhie/batches/migrate_central_registry.php
```

Verify tables exist:

```sql
USE medisoft_hie;
SHOW TABLES LIKE 'rhie_%';
```

Expected: `rhie_encounter_manifest`, `rhie_source_processed`, `rhie_patient_registry`, `rhie_push_log`.

### Step 2 — Deploy code

Pull or deploy the updated `rhie/` code. No per-facility DB migration is required for the central registry (facility `rhie_upload_queue` migration is separate — see [RHIE_BATCH_OPERATIONS.md](./RHIE_BATCH_OPERATIONS.md)).

### Step 3 — Configure local→online sync (critical)

Update your backup/sync job so it **does not overwrite HIE state**:

**Exclude entire tables from local→online sync:**

- `encounter_main`
- `encounter_patients`
- `rhie_upload_queue`

**Optional (recommended long-term):** exclude columns `rhie_status` and `rhie_uploaded_at` on clinical tables if your sync tool supports column-level rules.

**Never sync or restore over `medisoft_hie`** from facility backups — only the server RHIE process writes there.

### Step 4 — Verify

```bash
php rhie/batches/batch_status.php
```

Check central backlog fields:

| Field | Meaning |
|-------|---------|
| `visits_pending` | Visits staged, not yet uploaded |
| `observations_pending` | Detail encounters staged |
| `referrals_pending` | Referral observations staged |
| `transfers_pending` | E-transfer visits staged |
| `patients_pending` | Patients not yet registered in HIE |
| `retry_queue_pending` | Failed realtime transfers (per facility DB) |

Run a manual batch smoke test:

```bash
time php rhie/batches/master_batch.php
```

---

## 7. Status values reference

### Central `rhie_encounter_manifest.push_status`

| Value | Meaning |
|-------|---------|
| `staged` | Generated, waiting for HIE upload |
| `uploaded` | Successfully sent to HIE |
| `failed` | Upload failed (see `last_error`) |

### Central `rhie_patient_registry.registry_status`

| Value | Meaning |
|-------|---------|
| `pending` | Not yet sent or awaiting retry |
| `registered` | Successfully registered in HIE Client Registry |
| `failed` | Registration failed |

### Facility `encounter_main.rhie_status` (legacy, server-only table)

| Value | Meaning |
|-------|---------|
| `2` | Staged locally, ready to upload |
| `1` | Uploaded (mirrors central manifest for queries) |

Clinical table `rhie_status` columns are **no longer updated** by RHIE batches. They may still exist in schema but should be ignored for HIE logic.

---

## 8. Monitoring queries (central DB)

Pending visits for a facility:

```sql
USE medisoft_hie;
SELECT COUNT(*) FROM rhie_encounter_manifest
WHERE facility_id = 1 AND push_status = 'staged' AND type = 'VISIT_ENCOUNTER';
```

Patients not registered:

```sql
SELECT upid, client_id, registry_status, last_error
FROM rhie_patient_registry
WHERE facility_id = 1 AND registry_status != 'registered';
```

Recent push failures:

```sql
SELECT * FROM rhie_push_log
WHERE facility_id = 1 AND push_status = 'failed'
ORDER BY created_at DESC LIMIT 20;
```

---

## 9. Optional: backfill existing data

If production already had encounters staged **before** this change, central tables may be empty while facility DB still has `rhie_status = 2` rows. Batches will continue to work via facility encounter tables, but central backlog counts may show `0` until new records are generated.

A one-time backfill (not included by default) can copy existing `encounter_main` / `encounter_patients` rows into `rhie_encounter_manifest` and existing clinical `rhie_status = 1` rows into `rhie_source_processed`. Contact the dev team if you need this script for a specific go-live date.

---

## 10. Troubleshooting

| Symptom | Likely cause | Action |
|---------|--------------|--------|
| Backup still fails after HIE run | Sync still overwrites `encounter_*` or `rhie_status` | Exclude tables/columns per Section 6 |
| No patients uploaded | None `registered` in central registry | Run `client_registry_batch`; check `rhie_patient_registry` |
| Encounters generated but not uploaded | Patient not registered or manifest not `staged` | `batch_status.php`; check manifest `push_status` |
| Central backlog always 0 | Migration not run or no new generates since deploy | Run `migrate_central_registry.php`; run generate batch |
| Duplicate HIE uploads | Old `rhie_status` on local overwriting server | Fix sync exclusions |

---

## 11. Quick operator checklist

```
□ migrate_central_registry.php run on production medisoft_hie
□ Code deployed (rhie/models/RhieRegistryModel.php present)
□ Local sync excludes encounter_main, encounter_patients, rhie_upload_queue
□ batch_status.php shows central backlog fields without errors
□ master_batch.php completes successfully
□ rhie_patient_registry fills after client_registry_batch runs
```

---

*Last updated: June 2026 — RHIE central registry / backup conflict resolution.*
