# Phase 9 — Medication Rebuild

**Status:** ✅ Complete (Swagger validation passed, live rollout finished, 38/38 eligible medications on HIE)  
**Date:** 2026-07-01  
**Frozen:** Do not modify Phase 9 implementation unless a critical production defect is discovered.

---

## Objective

Rebuild the Medication upload pipeline from scratch against the official Swagger specification. Legacy `UploadEncounterController::buildMedicationRequestObservation()` was used **only as a business-rule reference** — upload logic, validation, and reconciliation were rewritten.

---

## Swagger workflow (determined before implementation)

Swagger defines **two** medication resources used by Medisoft. **MedicationDispense**, **MedicationStatement**, and standalone **Medication** resources are **not** staged in Medisoft.

| Order | Resource | Endpoint | Coding system |
|------:|----------|----------|---------------|
| 1 | **MedicationRequest** (prescription) | `POST /shr/MedicationRequest` | SNOMED CT (`http://snomed.info/sct`) |
| 2 | **MedicationAdministration** (injection only) | `POST /shr/MedicationAdministration` | SNOMED CT |

### Dependency order

```
Patient (upid_patients.status = 2)
    ↓
Uploaded Visit Encounter (VISIT_ENCOUNTER, rhie_status = 1)
    ↓
Uploaded Transfer Encounter (E_TRANSFER, rhie_status = 1)
    ↓
MedicationRequest (MEDICINE_ENCOUNTER, encounter_patients.rhie_status = 1)
    ↓
MedicationAdministration (injections only — after request exists on HIE)
```

**Critical correction vs legacy:** Legacy uploaded injections as MedicationAdministration **only**, skipping MedicationRequest. Swagger requires `request` and `supportingInformation` references to MedicationRequest — Phase 9 uploads **all** medications as MedicationRequest first; injections additionally receive MedicationAdministration.

---

## Swagger sections referenced

| Section | Usage |
|---------|--------|
| `paths./MedicationRequest.post` | Create prescription |
| `paths./MedicationRequest/{id}.get` | GET reconciliation for MedicationRequest |
| `paths./MedicationAdministration.post` | Create administration record |
| `paths./MedicationAdministration/{id}.get` | GET reconciliation for MedicationAdministration |
| `components.schemas.MedicationRequest` | Required fields, SNOMED codes, dosageInstruction |
| `components.schemas.MedicationAdministration` | Required fields, request reference, dosage |

---

## Architecture

```
GetMedicationModel
    ↓
Patient + Visit HIE check
    ↓
RhieMedicationSnomedMapper (prod_id → SNOMED + route + admin flag)
    ↓
RhiePosologyParser (posologie → frequency/dose/text)
    ↓
RhieMedicationRequestPayloadBuilder
    ↓
RhieMedicationRequestValidator
    ↓
POST /shr/MedicationRequest
    ↓
GET reconciliation → (if injection) continue

RhieMedicationAdministrationPayloadBuilder (RhieDerivedUuid for admin id)
    ↓
RhieMedicationAdministrationValidator
    ↓
POST /shr/MedicationAdministration
    ↓
GET reconciliation (Location header if empty 201) → markUploaded (success only)
```

---

## Files created

| File | Role |
|------|------|
| `lib/RhieMedicationSnomedMapper.php` | prod_id → SNOMED, route, administration flag (20 products) |
| `lib/RhiePosologyParser.php` | Parses posologie → FHIR dosage timing |
| `lib/RhieDerivedUuid.php` | Deterministic admin UUID from request UUID |
| `lib/RhieMedicationRequestPayloadBuilder.php` | FHIR MedicationRequest builder |
| `lib/RhieMedicationRequestValidator.php` | Pre-upload validation |
| `lib/RhieMedicationAdministrationPayloadBuilder.php` | FHIR MedicationAdministration builder |
| `lib/RhieMedicationAdministrationValidator.php` | Pre-upload validation |
| `models/GetMedicationModel.php` | Medication read model + audit |
| `models/MedicationUploadModel.php` | Success-only write model |
| `controllers/UploadMedicationController.php` | Orchestrator (request → admin → markUploaded) |
| `batches/upload_medications_batch.php` | Batch runner |
| `scripts/phase9_validate_medications.php` | Dry-run payload + DB audit |
| `scripts/phase9_live_validation.php` | Controlled live upload |

### Modified (integration only)

| File | Change |
|------|--------|
| `lib/RhieHieClient.php` | Added `postMedicationRequest()`, `getMedicationRequestById()`, `postMedicationAdministration()`, `getMedicationAdministrationById()` |
| `config/hie_client.php` | Added `medication_request`, `medication_administration` endpoints |
| `lib/DashboardLogReader.php` | Added `medication`, `medication_bulk`, `medication_live` log channels |

Dashboard metrics for `MEDICINE_ENCOUNTER` were already present in `DashboardMetricsModel.php` — no redesign required.

---

## Legacy defects removed

| Defect | Classification | Phase 9 fix |
|--------|----------------|-------------|
| Used NPC `products.code` as SNOMED directly (`'unknown'` fallback) | **Software Bug** | Curated `RhieMedicationSnomedMapper` (20 prod_ids) |
| Malformed `extension` array in legacy builder | **Software Bug** | Clean extension block in payload builders |
| Wrong `doseQuantity` placement in `dosageInstruction` | **Software Bug** | Correct FHIR structure per swagger |
| Hardcoded `groupIdentifier` (`PR-2025-11-20-001`) | **Software Bug** | Dynamic `PR-{Ymd}-{order_id}` |
| Injections skipped MedicationRequest | **Software Bug** | All meds get request; injections get admin second |
| No validator, RhieLogger, GET reconciliation | **Software Bug** | Full Phase 9 stack |
| Status updated before HTTP success | **Software Bug** | Success-only `MedicationUploadModel::markUploaded()` |
| Empty 201 admin response not reconciled | **Software Bug** | Parse `Location` header for HIE-assigned admin ID |

---

## Database analysis

| Metric | Count | Classification |
|--------|------:|----------------|
| Total `MEDICINE_ENCOUNTER` rows | 39 | — |
| **Uploaded (eligible)** | **38** | Success |
| Excluded — missing posologie | 1 | **Data Quality** |
| Excluded — unmapped prod_id | 0 | — |
| Excluded — missing visit | 0 | — |
| Excluded — missing transfer | 0 | — |
| Excluded — patient not registered | 0 | — |
| Duplicate UUIDs | 0 | — |
| Duplicate source rows | 0 | — |
| Oral (request only) | 32 | — |
| Injection (request + admin) | 6 | — |

### Excluded row

| encount_id | Product | Reason |
|------------|---------|--------|
| `0223e7ff-…` | paracetamol suppository | Empty `posologies.posologie` — **Data Quality** (dosageInstruction mandatory) |

### SNOMED mapping (prod_id → SNOMED)

Medisoft stores Rwanda NPC codes in `products.code` (e.g. `N02BE01002`), not SNOMED. A curated mapper maps 20 unique `prod_id` values to SNOMED CT codes, routes, and administration flags — same pattern as Phase 7 (ICD-11) and Phase 8 (LOINC).

Administration flag (`requires_administration: true`) applies to prod_ids: **32** (water for injection), **39** (diclofenac), **83** (ampicillin), **116** (gentamicin).

---

## FHIR field mapping

### MedicationRequest

| FHIR field | Medisoft source | Notes |
|------------|-----------------|-------|
| `id` | `encounter_patients.encount_id` | Client-provided UUID |
| `status` | — | `active` |
| `intent` | — | `order` |
| `medicationCodeableConcept` | `RhieMedicationSnomedMapper` | SNOMED CT |
| `subject.reference` | `upid_patients.upid` | `Patient/{UPID}` |
| `encounter.reference` | Visit `encount_id` | Uploaded visit UUID |
| `authoredOn` | `orders.time` or visit date | ISO 8601 |
| `requester.reference` | — | `Practitioner/MS-PRAC-0025-001` |
| `groupIdentifier.value` | `orders.order_id` | `PR-{Ymd}-{order_id}` |
| `insurance[0].reference` | — | `Coverage/cov-mituelle-230321` (RHIE example) |
| `dosageInstruction[0].text` | `posologies.posologie` | Parsed by `RhiePosologyParser` |
| `dosageInstruction[0].timing.repeat` | posologie pattern | frequency/period/periodUnit |
| `dosageInstruction[0].route` | mapper route code | SNOMED route |
| `dosageInstruction[0].doseAndRate` | `orders.quantity` + product form | UCUM / tablet / mL |
| `extension[0]` | `address.fosaid` | `Location/{fosaid}` = `Location/198` |

### MedicationAdministration

| FHIR field | Medisoft source | Notes |
|------------|-----------------|-------|
| `id` | `RhieDerivedUuid::administrationId(requestId)` | Deterministic derived UUID |
| `status` | — | `completed` |
| `medicationCodeableConcept` | Same SNOMED as request | |
| `subject.reference` | UPID | |
| `context.reference` | Visit UUID | |
| `supportingInformation[0]` | Request UUID | `MedicationRequest/{id}` |
| `request.reference` | Request UUID | |
| `effectiveDateTime` | Order/visit time | ISO 8601 |
| `performer[0].actor` | Practitioner | `MS-PRAC-0025-001` |
| `dosage.route` / `dosage.method` | mapper | Inject route + method SNOMED |
| `dosage.dose` | posologie + quantity | |
| `extension[0]` | fosaid | Location reference |

### Posologie parsing

| Pattern | Example | Result |
|---------|---------|--------|
| `du` | Dose unique | frequency=1, text="Dose unique" |
| `NxM` | `2x500` | frequency=N, dose=M |
| `NxM/J` | `3x1/J` | frequency=N, dose=M per day |
| Empty | — | **Excluded** (not eligible) |

---

## Payload example (MedicationRequest — oral)

```json
{
  "resourceType": "MedicationRequest",
  "id": "6955fe35-c56f-433d-b8f6-f258bd17eebd",
  "status": "active",
  "intent": "order",
  "medicationCodeableConcept": {
    "coding": [{
      "system": "http://snomed.info/sct",
      "code": "387517004",
      "display": "Paracetamol"
    }]
  },
  "subject": {
    "reference": "Patient/260517-0198-9388",
    "display": "Innocent Hakizimana"
  },
  "encounter": {
    "reference": "Encounter/e04e180e-5094-434a-b400-b4e0faabf3ad"
  },
  "authoredOn": "2026-06-28T09:43:47+02:00",
  "requester": {
    "reference": "Practitioner/MS-PRAC-0025-001",
    "display": "Jean pierre Mukeshimana"
  },
  "groupIdentifier": {
    "system": "http://moh.gov.rw/prescription-code",
    "value": "PR-20260628-440918"
  },
  "insurance": [{
    "reference": "Coverage/cov-mituelle-230321",
    "display": "Mituelle de Santé - Community Based Health Insurance"
  }],
  "dosageInstruction": [{
    "text": "Dose unique",
    "timing": { "repeat": { "frequency": 1, "period": 1, "periodUnit": "d" } },
    "route": { "coding": [{ "system": "http://snomed.info/sct", "code": "26643006", "display": "Oral route" }] },
    "doseAndRate": [{ "doseQuantity": { "value": 10, "unit": "{tablet}", "system": "http://unitsofmeasure.org", "code": "{tablet}" } }]
  }],
  "extension": [{
    "url": "http://hl7.org/fhir/StructureDefinition/location",
    "valueReference": { "reference": "Location/198", "display": "GISENYI" }
  }]
}
```

---

## Live validation

Validation order executed:

| Stage | Command | Result |
|-------|---------|--------|
| Dry-run (10 samples) | `php rhie-local/scripts/phase9_validate_medications.php` | 10/10 request valid, 2/2 admin valid |
| Live `--limit=1` | `php rhie-local/scripts/phase9_live_validation.php --limit=1` | 1/1 ✅ |
| Live `--limit=5` | `--limit=5` | 4/5 (1 admin empty-body false negative — fixed) |
| Retry failed injection | `--limit=1` | 1/1 ✅ (Location header fix) |
| Live `--limit=5` | `--limit=5` | 5/5 ✅ |
| Live `--limit=10` | `--limit=10` | 10/10 ✅ |
| Bulk rollout | `php rhie-local/batches/upload_medications_batch.php` | 17/17 ✅ |

**Total uploaded: 38/38 eligible** (16 live staged + 17 bulk + 5 from earlier live batches)

### HIE behaviour discovered

1. **MedicationRequest** accepts client-provided UUID; GET reconciliation uses sent id.
2. **MedicationAdministration** may return **HTTP 201 with empty body** and assign a **server-side id** in the `Location` header (different from client-sent id). Phase 9 parses `Location` and GET-verifies using the HIE-assigned id.
3. **HTTP 409** on duplicate POST is handled via GET reconciliation (same pattern as Phases 3–8).

---

## Logging

RhieLogger channels: `medication`, `medication_bulk`, `medication_live`

Each upload log captures:

- Medication UUID, admin UUID (if injection)
- Patient UPID, visit/transfer encounter UUIDs
- Medication SNOMED code, prod_id, order_id
- Request/admin payloads, HTTP status, response JSON
- OperationOutcome, processing time, database status change

Log files: `rhie-local/logs/medication_*.json`, `phase9_live_validation_*.json`

---

## Operations dashboard

Existing dashboard already tracks `MEDICINE_ENCOUNTER`:

| Metric | Final value |
|--------|------------:|
| `medication.uploaded` | **38** |
| `medication.pending` | **0** |
| `medication.errors` | **0** |

Log channels added to `DashboardLogReader` for medication upload activity.

---

## Success criteria

| Criterion | Status |
|-----------|--------|
| Swagger compliant | ✅ |
| SQL validated | ✅ |
| Live validation successful | ✅ |
| Bulk rollout successful | ✅ |
| Dashboard updated | ✅ |
| Logging complete | ✅ |
| Success-only database updates | ✅ |
| Documentation complete | ✅ |

---

## Lessons learned

1. **Always upload MedicationRequest first** — even for injections; swagger requires `request` reference on administration.
2. **HIE may ignore client id for MedicationAdministration** — reconcile via `Location` header on empty 201 responses.
3. **NPC codes ≠ SNOMED** — curated prod_id mapping required (same as ICD-11/LOINC in prior phases).
4. **Posologie is mandatory** — empty posologie excludes row; cannot build valid `dosageInstruction`.
5. **Transfer gate without transfer reference** — transfer must be uploaded locally; payload references visit encounter UUID (Phases 5–8 pattern).

---

## Remaining risks

| Risk | Mitigation |
|------|------------|
| New products without SNOMED mapping | Extend `RhieMedicationSnomedMapper` before upload |
| Hardcoded insurance/practitioner | Acceptable for dev HIE; configure per facility for production |
| Partial upload (request OK, admin fail) | Retry safe via 409 + Location reconciliation |
| HIE admin id not predictable | Do not rely on derived admin id for GET; use Location header |

---

## Phase 9 frozen

Phase 9 is **COMPLETE and FROZEN**. Do not modify unless a critical production defect is discovered.
