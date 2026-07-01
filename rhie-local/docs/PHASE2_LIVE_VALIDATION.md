# Phase 2.5 — Live Patient Registry Validation

**Date:** 2026-07-01  
**HIE endpoint:** `POST https://devhie.moh.gov.rw:5000/clientregistry/Patient`  
**Status:** ✅ **PASSED** (10 patients confirmed on HIE, 10 DB status updates correct)  
**Phase 3:** ⏸ **NOT started** — awaiting explicit approval after review

---

## Objective

Prove the rebuilt Patient Registry implementation works against the **real HIE** using a controlled sample — not a full bulk upload.

---

## Controlled upload mode

Implemented in `batches/client_registry_batch.php` and `scripts/phase2_live_validation.php`:

```bash
php rhie-local/batches/client_registry_batch.php --limit=5
php rhie-local/scripts/phase2_live_validation.php --limit=5
php rhie-local/batches/client_registry_batch.php --limit=1   # single patient
php rhie-local/batches/client_registry_batch.php --dry-run --limit=5
```

| Flag | Behavior |
|------|----------|
| `--limit=N` | Process at most N UPIDs (ordered ASC) |
| *(default)* | Unlimited within batch config cap |
| `--dry-run` | Pre-upload validation only; no HTTP, no DB changes |

---

## Validation runs

### Run 1 — Initial live sample (software bug discovered)

| Metric | Value |
|--------|------:|
| Attempted | 5 |
| HTTP 201 from HIE | 5 |
| Marked successful (initial) | 0 |
| DB status updated | 0 |

**Root cause:** HIE returns `HTTP 201 Created` with an **empty body** (`content-length: 0`, `content-type: application/octet-stream`). Phase 2 code required a `Patient` JSON body in the response, so all 5 were incorrectly classified as failures despite HIE acceptance.

**Evidence:** GET verification confirmed all 5 patients exist on HIE:

| UPID | Client ID | HIE GET | Reconciled DB |
|------|----------:|---------|---------------|
| 230218-0022-7126 | 5765 | ✅ Found | status 1 → 2 |
| 230523-0022-9921 | 6637 | ✅ Found | status 1 → 2 |
| 240730-0004-7692 | 5316 | ✅ Found | status 1 → 2 |
| 240911-0197-7000 | 5540 | ✅ Found | status 1 → 2 |
| 240917-0007-8493 | 4673 | ✅ Found | status 1 → 2 |

Reconciled via: `php rhie-local/scripts/phase2_reconcile_uploaded.php {UPIDs...}` (GET only, no re-POST).

**Log:** `logs/phase2_live_validation_20260701_083056.json`

---

### Run 2 — After empty-body fix (clean end-to-end)

| Metric | Value |
|--------|------:|
| Attempted | 5 |
| Successful | 5 |
| Failed | 0 |
| Skipped | 0 |
| DB status → 2 | 5 |
| HIE GET verified | 5/5 |

| UPID | Client ID | HTTP | DB before → after | HIE GET |
|------|----------:|-----:|-------------------|---------|
| 241104-0031-8091 | 5284 | 201 | 1 → 2 | ✅ |
| 241224-0133-4949 | 6389 | 201 | 1 → 2 | ✅ |
| 250121-0225-6543 | 6196 | 201 | 1 → 2 | ✅ |
| 250127-0513-9429 | 4079 | 201 | 1 → 2 | ✅ |
| 250211-0222-1551 | 5903 | 201 | 1 → 2 | ✅ |

**Log:** `logs/phase2_live_validation_20260701_083159.json`

---

## Combined results

| Metric | Total |
|--------|------:|
| Patients uploaded to HIE | **10** |
| DB `status = 2` confirmed | **10** |
| Failed uploads (after fix) | **0** |
| Partial DB updates | **0** |
| Duplicate uploads | **0** |

---

## Pre-upload validation

Every selected patient passes before HTTP:

- INNER JOIN `referral` (referred patients only)
- Valid UPID pattern `^\d{6}-\d{4}-\d{4}$`
- Valid NID (`document_number`, not `TP-%`)
- Valid birth date (`patients.age` as YYYY-MM-DD)
- Complete geographic hierarchy join
- `RhiePatientValidator` Swagger compliance check

Invalid payloads are **rejected before any HTTP request** — no DB change.

---

## Sample request (Run 2, UPID 241104-0031-8091)

**Endpoint:** `POST https://devhie.moh.gov.rw:5000/clientregistry/Patient`  
**Headers:** `Content-Type: application/fhir+json`, `Accept: application/fhir+json`, `Authorization: Basic ***`

```json
{
  "resourceType": "Patient",
  "id": "241104-0031-8091",
  "identifier": [
    { "system": "UPI", "value": "241104-0031-8091" },
    { "system": "NID", "value": "1196970034275021" }
  ],
  "active": true,
  "name": [{ "family": "Gatari Bamurange", "given": ["Esperance"] }],
  "gender": "female",
  "birthDate": "1969-10-09",
  "telecom": [{ "system": "phone", "value": "+250783381086", "use": "mobile" }],
  "address": [{
    "type": "physical",
    "country": "Rwanda",
    "state": "West",
    "district": "Rubavu",
    "line": "Rubavu, Gisenyi, Mbugangari",
    "city": "West"
  }],
  "maritalStatus": {
    "coding": [{
      "system": "http://terminology.hl7.org/CodeSystem/v3-MaritalStatus",
      "code": "W",
      "display": "Widowed"
    }]
  },
  "deceasedBoolean": false
}
```

---

## Sample response (typical HIE behavior)

**HTTP 201 Created**

Response headers (excerpt):

```
content-type: application/octet-stream
content-length: 0
x-powered-by: HAPI FHIR 4.1.0 REST Server (FHIR Server; FHIR 4.0.0/R4)
x-request-id: 485845f7873dd7a9c69c87aaab1201da
```

Response body: **empty**

Post-upload GET `GET /clientregistry/Patient?identifier=241104-0031-8091` returns:

```json
{
  "resourceType": "Bundle",
  "type": "searchset",
  "total": 1,
  "entry": [{
    "resource": {
      "resourceType": "Patient",
      "id": "241104-0031-8091",
      "identifier": [
        { "system": "UPI", "value": "241104-0031-8091" },
        { "system": "NID", "value": "1196970034275021" }
      ],
      "gender": "female",
      "birthDate": "1969-10-09"
    }
  }]
}
```

---

## Database update rules (verified)

| Scenario | DB updated? |
|----------|-------------|
| Pre-upload validation failure | ❌ No |
| HTTP 201 + GET confirms patient | ✅ `status = 2` |
| HTTP 201 empty body (fixed handler) | ✅ `status = 2` after GET verify |
| HTTP 409 + patient exists on HIE | ✅ `status = 2` (handler added) |
| HTTP 4xx/5xx | ❌ No |
| Network/timeout error | ❌ No |
| Authentication failure | ❌ No |

Run 1 failures left DB unchanged (correct). Run 2 updated only on confirmed success.

---

## Error reporting (by category)

Run 1 (before fix):

| Category | Count | Reason |
|----------|------:|--------|
| FHIR (misclassified) | 5 | Empty 201 body treated as failure |

Run 2: **no failures**

Failure classifier: `lib/RhieUploadFailureClassifier.php`  
Categories: Authentication, Validation, FHIR, Network, Server, Business Rule

---

## Post-upload verification

| Check | Result |
|-------|--------|
| DB status = 2 for all successful uploads | ✅ 10/10 |
| HIE GET confirms Patient resource | ✅ 10/10 |
| No duplicate uploads (unique UPIDs) | ✅ |
| No partial updates (failed = unchanged) | ✅ Run 1: 5 unchanged at status 1 |
| Failed uploads did not set status = 3 | ✅ |

---

## Code changes for Phase 2.5

| File | Change |
|------|--------|
| `batches/client_registry_batch.php` | `--limit=N` controlled mode |
| `scripts/phase2_live_validation.php` | Live validation runner + report JSON |
| `scripts/phase2_reconcile_uploaded.php` | GET-only reconciliation for Run 1 |
| `controllers/UploadPatientController.php` | Empty 201 + 409 handling; success-only DB updates |
| `lib/RhieHieClient.php` | Response headers; GET by identifier |
| `lib/RhieUploadFailureClassifier.php` | Failure grouping |
| `models/GetPatientModel.php` | `getPendingUpidsForUpload()`, `getUpidStatus()` |

---

## Lessons learned

1. **HIE dev server returns 201 with empty body** — Swagger documents a Patient body, but HAPI FHIR + OpenHIM gateway returns `content-length: 0`. Success must accept empty 201 and confirm via GET.

2. **Always verify with GET after create** — Belt-and-suspenders: POST 201 → GET by identifier → then mark DB.

3. **Never mark DB on ambiguous response** — Run 1 correctly left DB unchanged when response parsing failed.

4. **Controlled `--limit` is essential** — 662 eligible patients; live validation used 10 total across two runs.

5. **HIE normalizes address `line`** — We send string; HIE stores as array. Acceptable FHIR behavior.

6. **Reconciliation script needed** — When software misclassifies HIE success, GET-only reconcile avoids duplicate POST.

---

## Required corrections before Phase 3

| Item | Status |
|------|--------|
| Accept HTTP 201 empty body + GET verify | ✅ Fixed |
| Handle HTTP 409 (already registered) via GET | ✅ Added |
| Remove status=3 on HTTP failure | ✅ Fixed (no DB change on failure) |
| Controlled upload `--limit` | ✅ Implemented |
| Live validation with real HIE | ✅ 10/10 confirmed |
| Bulk upload remaining ~652 patients | ⏸ Use `--limit` batches; not Phase 3 |

**Phase 3 (Visit Encounter upload rebuild) must not begin until:**

1. This report is reviewed and approved  
2. Patient Registry bulk upload strategy is agreed (batched `--limit` runs)  
3. Target cohort has `upid_patients.status = 2` before encounter uploads reference them

---

## Commands reference

```bash
# Controlled live upload (5 patients)
php rhie-local/scripts/phase2_live_validation.php --limit=5

# Batch with limit
php rhie-local/batches/client_registry_batch.php --limit=10

# Reconcile HIE-confirmed patients (GET only)
php rhie-local/scripts/phase2_reconcile_uploaded.php UPID1 UPID2

# Pre-upload validation only
php rhie-local/scripts/phase2_validate_patients.php --samples=5
```

---

## Stop condition

✅ Live Patient Registry validation **succeeded** for a controlled sample.  
⏸ **Phase 3 not started** — Visit Encounter rebuild waits on explicit approval.
