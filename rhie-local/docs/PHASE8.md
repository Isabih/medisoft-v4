# Phase 8 — Laboratory Rebuild

**Status:** ✅ Complete (Swagger validation passed, live rollout finished, 15/15 requests + 14/14 eligible results on HIE)  
**Date:** 2026-07-01

---

## Objective

Rebuild the Laboratory upload pipeline from scratch against the official Swagger specification. The legacy `UploadEncounterController::buildLabRequestObservation()` and `buildLabObservation()` paths were **replaced**, not patched.

---

## Laboratory scope (swagger.yaml)

Swagger defines **two** laboratory resources. **DiagnosticReport is not in swagger** and is not used.

| Order | Resource | Endpoint | Coding system |
|------:|----------|----------|---------------|
| 1 | **ServiceRequest** (lab order) | `POST /shr/ServiceRequest/lab` | SNOMED CT (`http://snomed.info/sct`) |
| 2 | **Observation** (lab result) | `POST /shr/Observation/lab-results` | LOINC (`http://loinc.org`) |

### Dependency order

```
Patient (upid_patients.status = 2)
    ↓
Uploaded Visit Encounter (VISIT_ENCOUNTER, rhie_status = 1)
    ↓
Uploaded Transfer Encounter (E_TRANSFER, rhie_status = 1)
    ↓
ServiceRequest/lab (lab_request, encounter_patients.rhie_status = 1)
    ↓
Observation/lab-results (lab, encounter_patients.rhie_status = 1)
```

Lab results are never uploaded until their parent ServiceRequest exists on HIE (verified via GET).

---

## Swagger sections referenced

| Section | Usage |
|---------|--------|
| `paths./ServiceRequest/lab.post` | Create lab order |
| `paths./ServiceRequest/{id}.get` | GET reconciliation for ServiceRequest |
| `paths./Observation/lab-results.post` | Create lab result observation |
| `paths./Observation/{id}.get` | GET reconciliation for Observation |
| `components.schemas.ServiceRequestLab` | Required fields, SNOMED codes, category 108252007 |
| `components.schemas.ObservationLabResults` | Extends ObservationVitalSigns with category `laboratory`, LOINC code |

---

## Architecture

```
GetLabServiceRequestModel
    ↓
Patient + Visit HIE check
    ↓
RhieLaboratoryActMapper (SNOMED)
    ↓
RhieLabServiceRequestPayloadBuilder
    ↓
RhieLabServiceRequestValidator
    ↓
POST /shr/ServiceRequest/lab
    ↓
GET reconciliation → markUploaded (success only)

GetLabResultObservationModel (requires uploaded lab_request)
    ↓
Patient + Visit + ServiceRequest HIE check
    ↓
RhieLaboratoryActMapper (LOINC + result value)
    ↓
RhieLabResultObservationPayloadBuilder
    ↓
RhieLabResultObservationValidator
    ↓
POST /shr/Observation/lab-results
    ↓
GET reconciliation → markUploaded (success only)
```

---

## Files created

| File | Role |
|------|------|
| `lib/RhieLaboratoryActMapper.php` | act_id → SNOMED + LOINC; result value resolver |
| `lib/RhieLabServiceRequestPayloadBuilder.php` | FHIR ServiceRequest builder |
| `lib/RhieLabServiceRequestValidator.php` | Pre-upload validation |
| `lib/RhieLabResultObservationPayloadBuilder.php` | FHIR Observation lab-results builder |
| `lib/RhieLabResultObservationValidator.php` | Pre-upload validation |
| `models/GetLabServiceRequestModel.php` | Lab request read model + audit |
| `models/GetLabResultObservationModel.php` | Lab result read model + audit |
| `models/LabServiceRequestUploadModel.php` | Success-only write model |
| `models/LabResultObservationUploadModel.php` | Success-only write model |
| `controllers/UploadLabServiceRequestController.php` | ServiceRequest orchestrator |
| `controllers/UploadLabResultObservationController.php` | Observation orchestrator |
| `batches/upload_lab_service_requests_batch.php` | Request batch runner |
| `batches/upload_lab_result_observations_batch.php` | Result batch runner |
| `scripts/phase8_validate_laboratory.php` | Dry-run payload + DB audit |
| `scripts/phase8_live_validation.php` | Controlled live upload (requests → results) |

### Modified (integration only)

| File | Change |
|------|--------|
| `lib/RhieHieClient.php` | Added `postLabServiceRequest()`, `postLabResultObservation()`, `getServiceRequestById()` |
| `config/hie_client.php` | Added `service_request_lab`, `observation_lab_results` endpoints |
| `lib/DashboardLogReader.php` | Added lab log channels |
| `models/DashboardMetricsModel.php` | Split `lab_request` and `lab` metrics in overview + pipeline |

---

## Legacy defects removed

| Legacy issue | Classification | Phase 8 fix |
|--------------|----------------|-------------|
| ServiceRequest code uses LOINC `'unknown'` | **Software Bug** | SNOMED CT per act_id via mapper |
| Lab Observation hardcodes LOINC `33747-0` for all tests | **Software Bug** | Per-act_id LOINC mapping |
| `valueQuantity.value = null`, unit = result text | **Software Bug** | `valueString` with resolved result text |
| Wrong routing via `send('ServiceRequest', 'observ', ...)` | **Software Bug** | Direct `POST /shr/ServiceRequest/lab` |
| Wrong routing via `send('Observation', 'observ', ...)` | **Software Bug** | Direct `POST /shr/Observation/lab-results` |
| Hardcoded practitioner UUID | **Software Bug** | `MS-PRAC-0025-001` |
| `category` as array in ServiceRequest | **Software Bug** | Object per swagger + RHIE_FHIR.json |
| `performer` as array in ServiceRequest | **Software Bug** | Object per swagger |
| No validator, no RhieLogger, no GET reconciliation | **Software Bug** | Dedicated validators + logging + GET verify |
| No lab_request → lab result dependency gate | **Software Bug** | Result upload requires uploaded request on HIE |
| `acts.code` uniformly `"0"` | **Data Quality** | Curated act_id mapper |
| Status updated before HTTP success | **Software Bug** | Success-only `markUploaded()` |

---

## Database analysis (2026-07-01)

### Lab requests (`type = lab_request`)

| Metric | Count | Classification |
|--------|------:|----------------|
| Total rows | 15 | — |
| **Uploaded** | **15** | Success |
| Pending eligible | 0 | — |
| Invalid DB codes (`acts.code = "0"`) | 15 (all) | **Data Quality** — mitigated by mapper |
| Unique act_id values | 5 | — |
| Missing visit/transfer/patient | 0 | — |
| Duplicate UUIDs/sources | 0 | — |

### Lab results (`type = lab`)

| Metric | Count | Classification |
|--------|------:|----------------|
| Total rows | 15 | — |
| **Uploaded (eligible)** | **14** | Success |
| Pending eligible | 0 | — |
| Excluded Not Done (`pos_neg_result = 4`) | 1 | **Business Rule** |
| Missing request link | 0 | — |
| Invalid/unmapped act_id | 0 | — |
| Missing visit/transfer/patient | 0 | — |
| Duplicate UUIDs/sources | 0 | — |

All 15 lab requests and 15 lab results have 1:1 pairing via `orders.item = lab_results.exam_id`.

---

## FHIR mapping

### ServiceRequest (lab order)

| Swagger field | Source | Value / Notes |
|---------------|--------|---------------|
| `resourceType` | Fixed | `ServiceRequest` |
| `id` | `encounter_patients.encount_id` | Pre-generated UUID |
| `status` | Fixed | `active` |
| `intent` | Fixed | `order` |
| `category.coding.code` | Fixed | `108252007` (Laboratory procedure) |
| `category.coding.system` | Fixed | `http://snomed.info/sct` |
| `code.coding[0].system` | Fixed | `http://snomed.info/sct` |
| `code.coding[0].code` | `RhieLaboratoryActMapper` | SNOMED per act_id |
| `code.coding[0].display` | `acts.act` | Test name |
| `subject.reference` | `upid_patients.upid` | `Patient/{UPID}` |
| `encounter.reference` | Visit UUID | `Encounter/{visit_uuid}` |
| `occurrenceDateTime` | `orders.time` | ISO 8601 |
| `requester.reference` | Fixed | `Practitioner/MS-PRAC-0025-001` |
| `performer.reference` | Fixed | `Practitioner/MS-PRAC-0025-001` |
| `locationReference.reference` | `address.fosaid` | `Location/198` |

### Observation (lab result)

| Swagger field | Source | Value / Notes |
|---------------|--------|---------------|
| `resourceType` | Fixed | `Observation` |
| `id` | `encounter_patients.encount_id` | Pre-generated UUID |
| `status` | Fixed | `final` |
| `category[0].coding[0].code` | Fixed | `laboratory` |
| `code.coding[0].system` | Fixed | `http://loinc.org` |
| `code.coding[0].code` | `RhieLaboratoryActMapper` | LOINC per act_id |
| `code.coding[0].display` | `acts.act` | Test name |
| `subject.reference` | `upid_patients.upid` | `Patient/{UPID}` |
| `encounter.reference` | Visit UUID | `Encounter/{visit_uuid}` |
| `performer[0].reference` | Fixed | `Practitioner/MS-PRAC-0025-001` |
| `effectiveDateTime` | `lab_results.time` | ISO 8601 |
| `valueString` | `pos_neg_result` + `comment` | See result mapping below |

### Result value mapping (`pos_neg_result`)

| Code | Medisoft meaning | FHIR value | Class |
|------|------------------|------------|-------|
| `1` | Positive | `"Positive"` | — |
| `3` | Negative | `"Negative"` | — |
| `2` | Text result | `lab_results.comment` | — |
| `4` | Not Done | Excluded | **Business Rule** |
| empty/other | Unknown | Excluded | **Data Quality** |

### act_id → SNOMED / LOINC mapping

| act_id | Test name | SNOMED | LOINC |
|-------:|-----------|--------|-------|
| 140 | Qualitative dipstick albumin/protein | 167096001 | 5804-0 |
| 138 | Urinalysis microscopic panel | 271710005 | 24357-6 |
| 148 | Blood thin smear | 117065004 | 58433-2 |
| 157 | Pregnancy test | 167252002 | 81057-1 |
| 159 | Stool direct exam | 104538003 | 10701-1 |

---

## Payload examples

### Example 1 — Stool direct exam (ServiceRequest, first live upload)

UUID: `07f30328-fdfd-40e2-9137-8c27a1f3ec40`  
Patient UPID: `260610-0198-4944`

```json
{
  "resourceType": "ServiceRequest",
  "id": "07f30328-fdfd-40e2-9137-8c27a1f3ec40",
  "status": "active",
  "intent": "order",
  "category": {
    "coding": {
      "system": "http://snomed.info/sct",
      "code": "108252007",
      "display": "Laboratory procedure"
    }
  },
  "code": {
    "coding": [{
      "system": "http://snomed.info/sct",
      "code": "104538003",
      "display": "Stool direct exam"
    }]
  },
  "subject": {
    "reference": "Patient/260610-0198-4944",
    "display": "Desange Niyonsenga"
  },
  "encounter": {
    "reference": "Encounter/78d58fc0-aa49-42bf-86ad-51231005d31f"
  },
  "occurrenceDateTime": "2026-06-28T13:18:01+02:00",
  "requester": {
    "reference": "Practitioner/MS-PRAC-0025-001",
    "display": "Marie rose Mukantwari"
  },
  "performer": {
    "reference": "Practitioner/MS-PRAC-0025-001",
    "display": "Marie rose Mukantwari"
  },
  "locationReference": {
    "reference": "Location/198",
    "display": "GISENYI"
  }
}
```

### Example 2 — Stool direct exam result (Observation, Negative)

UUID: `95895766-b4d4-471b-abc8-5fc7f4fff4fb`

```json
{
  "resourceType": "Observation",
  "id": "95895766-b4d4-471b-abc8-5fc7f4fff4fb",
  "status": "final",
  "category": [{
    "coding": [{
      "system": "http://terminology.hl7.org/CodeSystem/observation-category",
      "code": "laboratory",
      "display": "Laboratory"
    }]
  }],
  "code": {
    "coding": [{
      "system": "http://loinc.org",
      "code": "10701-1",
      "display": "Stool direct exam"
    }]
  },
  "subject": {
    "reference": "Patient/260610-0198-4944",
    "display": "Desange Niyonsenga"
  },
  "encounter": {
    "reference": "Encounter/78d58fc0-aa49-42bf-86ad-51231005d31f"
  },
  "performer": [{
    "reference": "Practitioner/MS-PRAC-0025-001",
    "display": "Marie rose Mukantwari"
  }],
  "effectiveDateTime": "2026-06-28T13:34:36+02:00",
  "valueString": "keh"
}
```

### Examples 3–10 (live validation coverage)

| # | Test | Request UUID | Result value |
|---|------|--------------|--------------|
| 3 | Urinalysis | `e47569b4-...` | Negative |
| 4 | Stool direct exam | `0e03e944-...` | Negative |
| 5 | Urinalysis | `ab26f8fb-...` | `3-5CS EPITH/CH` (text) |
| 6 | Pregnancy test | `3175122e-...` | Negative |
| 7 | Protein dipstick | `eab50851-...` | Negative |
| 8 | Pregnancy test | `c345b52f-...` | Positive |
| 9 | Blood thin smear | `840f6ffe-...` | Positive |
| 10 | Blood thin smear | `89da156f-...` | Negative |

---

## Real HIE behaviour vs Swagger

| Aspect | Swagger | Real HIE behaviour | Action |
|--------|---------|-------------------|--------|
| ServiceRequest POST | `/ServiceRequest/lab` | HTTP 201, full JSON returned | Accept body; GET verify on empty |
| Observation POST | `/Observation/lab-results` | HTTP 201, full JSON returned | Accept body; GET verify on empty |
| `category` (ServiceRequest) | Object with coding | Object accepted (not array) | Match RHIE_FHIR.json pattern |
| `performer` (ServiceRequest) | Object | Object accepted | Not array |
| `performer` (Observation) | Array | Array accepted | Same as vitals |
| `valueString` for qualitative | Required value | Positive/Negative/text accepted | Use valueString not valueQuantity |
| `meta.tag` | Optional | HIE adds `OPD` program tag | Do not send |
| DiagnosticReport | Not in swagger | N/A | Not implemented |

---

## Validation results

### Dry-run (10 request + 10 result samples)

```bash
php rhie-local/scripts/phase8_validate_laboratory.php --samples=10
```

| Check | Result |
|-------|--------|
| Request samples tested | 10 |
| Request payloads valid | **10/10** |
| Result samples tested | 10 |
| Result payloads valid | **10/10** |

### Live validation

| Stage | Requests | Results |
|-------|----------:|--------:|
| `--limit=1` | 1/1 ✅ | 1/1 ✅ |
| `--limit=5` | 5/5 ✅ | 5/5 ✅ |
| `--limit=10` | 9/9 ✅ | 8/8 ✅ |

Reports:
- `logs/phase8_live_validation_20260701_110129.json` (limit=1)
- `logs/phase8_live_validation_20260701_110213.json` (limit=5)
- `logs/phase8_live_validation_20260701_110313.json` (limit=10)

**Total uploaded: 15/15 requests, 14/14 eligible results**

The 1 excluded result (`pos_neg_result = 4`, Not Done) remains pending by design.

---

## Logging

Each upload log captures: resource UUID, visit/transfer UUID, patient UPID, order_id/test_id, act_id, lab code, value (results), request/response JSON, HTTP status, OperationOutcome, processing time, database status change.

Log channels:
- `lab_service_request.jsonl` / `lab_service_request_live.jsonl`
- `lab_result_observation.jsonl` / `lab_result_observation_live.jsonl`

---

## Usage

```bash
# Dry-run (payload + DB audit)
php rhie-local/scripts/phase8_validate_laboratory.php --samples=10

# Controlled live validation (requests then results)
php rhie-local/scripts/phase8_live_validation.php --limit=1

# Bulk rollout (requests first, then results)
php rhie-local/batches/upload_lab_service_requests_batch.php
php rhie-local/batches/upload_lab_result_observations_batch.php
```

---

## Remaining risks

| Risk | Mitigation |
|------|------------|
| All `acts.code = "0"` | Curated act_id mapper; extend for new tests |
| New act_id without mapper | Read model excludes; add to `RhieLaboratoryActMapper` |
| `pos_neg_result = 4` (Not Done) | Excluded from result upload; request still uploaded |
| Qualitative-only results | `valueString` used; numeric LOINC tests need valueQuantity extension |
| Hardcoded practitioner | Same as Phases 3–7; facility mapping deferred |
| Legacy upload path still exists | Frozen; not invoked by Phase 8 batch |

---

## Lessons learned

1. **Laboratory requires two resources** — ServiceRequest before Observation; swagger does not define DiagnosticReport.
2. **Different coding systems per resource** — SNOMED for orders, LOINC for results; legacy used LOINC `'unknown'` on ServiceRequest.
3. **Qualitative results use valueString** — pos/neg/text results; legacy incorrectly used valueQuantity with null value.
4. **ServiceRequest category/performer are objects** — legacy used array for category and performer on ServiceRequest.
5. **Small dataset validates quickly** — 15 requests + 14 results uploaded in ~70 seconds total across live validation stages.

---

## Success criteria

| Criterion | Status |
|-----------|--------|
| Swagger compliant | ✅ |
| SQL validated | ✅ |
| Live uploads successful | ✅ (15 requests + 14 results) |
| Bulk rollout successful | ✅ (via staged live validation) |
| Dashboard updated | ✅ |
| Logging complete | ✅ |
| Success-only database updates | ✅ |
| Documentation complete | ✅ |

**Phase 9 (Medication) must not begin until Phase 8 is approved and tagged.**
