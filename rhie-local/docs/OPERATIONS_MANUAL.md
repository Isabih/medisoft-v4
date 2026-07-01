# Operations Manual — RHIE Integration Platform v1.0.0

**Facility:** GISENYI (FOSAID 198)  
**Platform version:** v1.0.0

---

## System overview

The RHIE Integration Platform synchronizes Medisoft clinical data to the Rwanda HIE Shared Health Registry (SHR) and Client Registry. It consists of:

1. **Generation pipeline** — Creates UUID-tracked encounter rows from clinical data
2. **Upload pipeline** — Builds FHIR payloads and POSTs to HIE (Phases 2–9)
3. **Operations dashboard** — Read-only monitoring UI
4. **Batch engine** — Cron-driven CLI batch scripts
5. **Structured logging** — JSON-lines audit trail in `rhie-local/logs/`

**Dependency order:** Patient → Visit → Transfer → Clinical resources (complaint, vitals, diagnosis, lab, medication)

---

## Daily operations

### Normal day (automated)

1. Cron runs `master_batch.php` every 15 minutes (registry, generation, visits, complaints)
2. Separate cron jobs run Phases 6–9 batches
3. Monitor dashboard for pending counts > 0
4. Review error log channel if failures appear

### Manual check (5 minutes)

1. Open operations dashboard: `/rhie-local/ops-dashboard.php`
2. Verify **Connection: connected** (top bar)
3. Confirm **pending = 0** for all pipeline stages
4. Check **Errors** panel for recent failures

---

## Running batches

All batches run from project root:

```bash
cd /opt/lampp/htdocs/hie/medisoft
```

### Phase 1 — Generate encounters

```bash
php rhie-local/batches/generate_encounters_batch.php
```

### Phase 2 — Patient registry

```bash
php rhie-local/batches/client_registry_batch.php
php rhie-local/batches/client_registry_batch.php --limit=10   # limited run
php rhie-local/batches/client_registry_batch.php --dry-run    # no HTTP, no DB change
```

### Phase 3 — Visit encounters

```bash
php rhie-local/batches/upload_visit_encounters_batch.php
```

### Phase 4 — Transfer encounters

```bash
php rhie-local/batches/upload_transfer_encounters_batch.php
```

### Phase 5 — Complaints

```bash
php rhie-local/batches/upload_complaint_observations_batch.php
```

### Phase 6 — Vital signs

```bash
php rhie-local/batches/upload_vital_sign_observations_batch.php
```

### Phase 7 — Diagnoses

```bash
php rhie-local/batches/upload_diagnosis_conditions_batch.php
```

### Phase 8 — Laboratory

```bash
# Requests first, then results
php rhie-local/batches/upload_lab_service_requests_batch.php
php rhie-local/batches/upload_lab_result_observations_batch.php
```

### Phase 9 — Medications

```bash
php rhie-local/batches/upload_medications_batch.php
```

### Master batch (partial orchestration)

```bash
php rhie-local/batches/master_batch.php
```

**Note:** Master batch covers Phases 1–5 only. Schedule Phases 6–9 separately.

---

## Recommended cron schedule

```cron
# Every 15 minutes — core pipeline
*/15 * * * * cd /opt/lampp/htdocs/hie/medisoft && php rhie-local/batches/master_batch.php >> rhie-local/logs/master_batch.log 2>&1

# Every 15 minutes — vitals (offset by 5 min)
5,20,35,50 * * * * cd /opt/lampp/htdocs/hie/medisoft && php rhie-local/batches/upload_vital_sign_observations_batch.php >> rhie-local/logs/vitals_batch.log 2>&1

# Every 30 minutes — diagnosis, lab, medication
10,40 * * * * cd /opt/lampp/htdocs/hie/medisoft && php rhie-local/batches/upload_diagnosis_conditions_batch.php >> rhie-local/logs/diagnosis_batch.log 2>&1
15,45 * * * * cd /opt/lampp/htdocs/hie/medisoft && php rhie-local/batches/upload_lab_service_requests_batch.php >> rhie-local/logs/lab_request_batch.log 2>&1
20,50 * * * * cd /opt/lampp/htdocs/hie/medisoft && php rhie-local/batches/upload_lab_result_observations_batch.php >> rhie-local/logs/lab_result_batch.log 2>&1
25,55 * * * * cd /opt/lampp/htdocs/hie/medisoft && php rhie-local/batches/upload_medications_batch.php >> rhie-local/logs/medication_batch.log 2>&1
```

Adjust paths and timing for your environment.

---

## Restarting workers

There are no long-running workers. Batches are stateless CLI processes.

### If a batch appears stuck

1. Check lock file: `sys_get_temp_dir()/rhie_master_batch.lock` (or DB lock)
2. Kill stale process: `ps aux | grep master_batch`
3. Remove lock if process is dead: `rm /tmp/rhie_master_batch.lock`
4. Re-run batch

Lock TTL: 7200 seconds (2 hours) per `config/batch_config.php`.

---

## Viewing logs

### Structured upload logs (JSON-lines)

```bash
tail -f rhie-local/logs/medication.jsonl
tail -f rhie-local/logs/vital_sign_observation.jsonl
```

### Batch text logs

```bash
tail -f rhie-local/logs/master_batch.log
```

### Search for failures

```bash
grep '"success":false' rhie-local/logs/*.jsonl
grep '"level":"error"' rhie-local/logs/*.jsonl
```

### Log channels

| Channel | Phase |
|---------|-------|
| `patient_registry` | 2 |
| `visit_encounter` | 3 |
| `transfer_encounter` | 4 |
| `complaint_observation` | 5 |
| `vital_sign_observation` | 6 |
| `diagnosis_condition` | 7 |
| `lab_service_request` | 8 |
| `lab_result_observation` | 8 |
| `medication` | 9 |

---

## Dashboard usage

**URL:** `/rhie-local/ops-dashboard.php`

| Section | Purpose |
|---------|---------|
| Overview cards | Uploaded / pending / error counts per resource |
| Pipeline | Dependency chain status |
| Health | HIE connectivity, DB, disk, batch lock |
| Activity | Recent upload events from logs |
| Errors | Failed uploads with OperationOutcome |
| FHIR table | All resource types at a glance |

**Auto-refresh:** Configurable (5s / 15s / 30s / 60s / off)

**API endpoint:** `rhie-local/api/dashboard_api.php?section=full`

---

## Recovery procedures

### Failed upload (single record)

1. Find encount_id in error log
2. Check parent dependencies (patient registered, visit uploaded, transfer uploaded)
3. Re-run batch — pending records are retried automatically
4. Verify via GET: check HIE or use `verifyOnHie()` in controller

### Database status incorrect (marked pending but on HIE)

```bash
# Reconcile script (Phase 2 pattern)
php rhie-local/scripts/phase2_reconcile_uploaded.php
```

For other phases: GET verify on HIE; if resource exists, manually set `rhie_status = 1`:

```sql
-- ONLY after confirming resource exists on HIE via GET
UPDATE encounter_patients SET rhie_status = 1 WHERE encount_id = 'uuid-here';
```

### Batch crash mid-run

1. Check `logs/batch_status.json` for last completed stage
2. Re-run batch — only pending records (`rhie_status = 2`) are processed
3. Already-uploaded records are skipped

---

## Reconciliation

Every upload follows:

```
POST → HTTP 200/201 → GET verify → markUploaded (success only)
```

Special cases:
- **Empty 201 body:** GET verify using sent UUID or Location header ID
- **HTTP 409:** GET verify — if exists, mark uploaded

### Manual reconciliation check

```bash
php rhie-local/scripts/phase9_validate_medications.php   # dry-run audit
php rhie-local/sql/phase1_verify.sql                     # DB integrity
```

---

## Manual uploads

### Single resource (via validation script with limit)

```bash
php rhie-local/scripts/phase9_live_validation.php --limit=1
```

### Dry-run (no HTTP, no DB change)

```bash
php rhie-local/batches/upload_medications_batch.php --dry-run
```

---

## Rollback

### Application rollback

1. Check out previous git tag
2. Do **not** re-run `phase1_reset_for_review.sql` in production
3. Existing HIE resources remain; re-upload returns HTTP 409

### Database status rollback (re-queue for upload)

```sql
-- Re-queue specific resource (does NOT delete from HIE)
UPDATE encounter_patients SET rhie_status = 2 WHERE encount_id = 'uuid';
```

See `docs/PHASE1_ROLLBACK.md` for generation pipeline rollback.

---

## Disaster recovery

| Scenario | Action |
|----------|--------|
| HIE unavailable | Batches fail safely; status stays pending; retry when HIE returns |
| Database lost | Restore from backup; re-run generation; uploads reconcile via 409 |
| Application server lost | Redeploy from git tag v1.0.0; configure credentials; resume cron |
| Wrong data uploaded | Contact HIE admin for resource deletion; reset local status; re-upload |

---

## Health checks

### Automated (dashboard)

- HIE connectivity probe (GET `/shr/Encounter?page=1&size=1`)
- Database connection
- Log directory writable
- Batch lock status

### Manual

```bash
php rhie-local/batches/batch_status.php
mysql ... < rhie-local/sql/phase1_verify.sql
```

---

## Contacts and escalation

| Issue | Escalate to |
|-------|-------------|
| HIE API errors (5xx) | MOH HIE support |
| OperationOutcome validation errors | RHIE integration team |
| Medisoft data quality (missing posologie, etc.) | Facility data entry team |
| Infrastructure (cron, permissions) | System administrator |
