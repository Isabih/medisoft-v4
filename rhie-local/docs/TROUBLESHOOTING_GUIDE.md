# Troubleshooting Guide — RHIE Integration Platform v1.0.0

---

## Quick diagnosis

| Symptom | First check |
|---------|-------------|
| Pending count not decreasing | Dashboard health → HIE connection |
| Batch exits immediately | Lock file / previous batch still running |
| HTTP 401/403 | Credentials in `config/hie.php` |
| Validation errors | Log file OperationOutcome summary |
| Record stuck pending | Parent dependency (patient/visit/transfer) |

---

## HTTP errors

| Code | Meaning | Action |
|------|---------|--------|
| **200/201** | Success | Verify via GET if body empty |
| **400** | Bad request | Check OperationOutcome; fix payload builder input |
| **401** | Unauthorized | Verify `hie_username` / `hie_password` |
| **403** | Forbidden | Check HIE account permissions |
| **404** | Not found (GET) | Resource not on HIE; re-upload |
| **409** | Conflict | Resource exists; run GET verify → mark uploaded |
| **422** | Unprocessable | FHIR validation failed; check swagger compliance |
| **500** | HIE server error | Retry later; contact HIE support |
| **0** | Connection failed | Network, DNS, firewall, SSL |

### curl / SSL errors

```
SSL certificate problem: unable to get local issuer certificate
```

**Fix:** Set `verify_ssl => true` and install CA bundle, or temporarily `false` for dev only.

---

## Authentication failures

1. Verify credentials:

```bash
curl -u "USERNAME:PASSWORD" "https://devhie.moh.gov.rw:5000/shr/Encounter?page=1&size=1"
```

2. Check `$production` flag in `config/hie.php`
3. Ensure `config/hie_client.php` loads parent `config/hie.php`
4. Dashboard shows **offline** → HIE unreachable or auth failed

---

## Validation failures

Pre-upload validation fails before HTTP call:

```bash
php rhie-local/scripts/phase9_validate_medications.php
```

Common causes:

| Error | Cause | Fix |
|-------|-------|-----|
| No SNOMED mapping for prod_id | Unmapped product | Add to `RhieMedicationSnomedMapper` |
| No ICD-11 mapping for diag_id | Unmapped diagnosis | Add to `RhieDiagnosisIcd11Mapper` |
| posologie is required | Empty posologie | Fix source data or exclude |
| Parent visit not uploaded | Dependency | Upload visit first |
| Invalid UPID format | Bad upid_patients row | Fix UPID or exclude |

---

## FHIR errors (OperationOutcome)

Check log for `operation_outcome.summary`:

```bash
grep -A5 'operation_outcome' rhie-local/logs/medication.jsonl | tail -20
```

| Issue | Typical OperationOutcome | Fix |
|-------|-------------------------|-----|
| Unknown code | Code not in terminology server | Update mapper |
| Missing required field | Swagger field absent | Fix payload builder |
| Invalid reference | Patient/Encounter not on HIE | Upload parent first |
| Duplicate id | UUID already exists | GET verify → mark uploaded |

---

## Swagger differences

See `docs/API_DIFFERENCES.md` for full list.

Quick reference:
- Empty 201 body → normal; use GET verify
- Location header may differ from sent id (MedicationAdministration)
- Visit UUID used as encounter reference (not transfer UUID)

---

## GET reconciliation

### Expected flow

```
POST → 201 → GET /shr/{Resource}/{id} → 200 with matching id → markUploaded
```

### Empty body after POST

```
POST → 201 (content-length: 0) → GET → 200 → markUploaded
```

### Location header mismatch (Phase 9)

```
POST → 201 (empty) → Location: .../MedicationAdministration/{hie-id}
GET with hie-id → 200 → markUploaded
```

### Manual GET check

```bash
curl -u "USER:PASS" "https://devhie.moh.gov.rw:5000/shr/MedicationRequest/{uuid}"
```

---

## Duplicate uploads

**Symptom:** HTTP 409 on POST

**Expected behaviour:** Controller GET-verifies existing resource and marks uploaded.

**If stuck pending after 409:**
1. GET resource on HIE manually
2. If exists: `UPDATE encounter_patients SET rhie_status = 1 WHERE encount_id = 'uuid'`
3. If not exists: investigate OperationOutcome in log

---

## Pending uploads not processing

### Check eligibility SQL filters

Records excluded if:
- Not in `referral` table
- UPID starts with `UP` or invalid format
- Parent visit/transfer not uploaded (`rhie_status = 1`)
- Missing terminology mapping
- Missing required clinical data (posologie, complaint text, etc.)

### Audit command

```bash
php -r "
require 'link2.php';
require 'rhie-local/models/GetMedicationModel.php';
\$m = new GetMedicationModel((new Database())->connect());
print_r(\$m->getSelectionAudit());
"
```

---

## Database status recovery

| Scenario | SQL (after HIE GET confirms exists) |
|----------|---------------------------------------|
| Should be uploaded | `UPDATE encounter_patients SET rhie_status = 1 WHERE encount_id = '...'` |
| Should retry | `UPDATE encounter_patients SET rhie_status = 2 WHERE encount_id = '...'` |
| Mark error | `UPDATE encounter_patients SET rhie_status = 3 WHERE encount_id = '...'` |

**Patient registry:**

```sql
UPDATE upid_patients SET status = 2 WHERE upid = '...';  -- uploaded
```

Never update status without confirming resource state on HIE.

---

## Batch failures

### Lock contention

```
Batch already running (lock held)
```

Wait for TTL (7200s) or remove stale lock:

```bash
rm /tmp/rhie_master_batch.lock
```

### Timeout

`max_execution_seconds = 540` in batch_config. Reduce `--limit` or increase timeout.

### Memory

Increase `memory_limit` in `batch_config.php` if needed (default 256M).

---

## Dashboard troubleshooting

| Issue | Fix |
|-------|-----|
| Dashboard blank | Check PHP errors; verify `link2.php` DB connection |
| Connection offline | HIE down or credentials wrong |
| Metrics show 0 | DB connection issue or wrong facility |
| Activity empty | No log files in `logs/` or wrong channel names |
| Auto-refresh not working | Check browser console; verify API endpoint |

### Test dashboard API

```bash
curl "http://localhost/hie/medisoft/rhie-local/api/dashboard_api.php?section=health"
```

---

## Phase-specific issues

| Phase | Common issue | Reference |
|------:|-------------|-----------|
| 2 | Invalid phone format | `RhiePatientPayloadBuilder` normalizes +250 |
| 4 | Location reference | Use numeric FOSAID |
| 6 | LOINC mapping missing | `RhieVitalSignLoincMapper` |
| 7 | NUM-00 placeholder codes | `RhieDiagnosisIcd11Mapper` |
| 8 | Lab result before request | Upload ServiceRequest first |
| 9 | Injection without request | Must upload MedicationRequest first |
| 9 | Admin empty body | Location header reconciliation |

---

## Log analysis commands

```bash
# Recent failures
grep '"success":false' rhie-local/logs/*.jsonl | tail -5

# Specific patient
grep '260517-0198-9388' rhie-local/logs/*.jsonl

# HTTP errors
grep '"http_status":4' rhie-local/logs/*.jsonl
grep '"http_status":5' rhie-local/logs/*.jsonl

# Slow uploads (>5s)
python3 -c "
import json,glob
for f in glob.glob('rhie-local/logs/*.jsonl'):
  for l in open(f):
    d=json.loads(l)
    t=d.get('total_ms',0)
    if t>5000: print(f, t, d.get('encount_id',''))
"
```

---

## Escalation matrix

| Severity | Example | Action |
|----------|---------|--------|
| P1 | HIE down, all batches failing | Contact MOH HIE support |
| P2 | Single resource type failing | Check mapper + swagger |
| P3 | Individual record excluded | Fix source data |
| P4 | Dashboard display issue | Check logs/API |
