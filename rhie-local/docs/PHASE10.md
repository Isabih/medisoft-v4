# Phase 10 — FULL_E_TRANSFER Encounter

**Status:** ✅ Production Complete (additive — Phases 2–9 unchanged)  
**Endpoint:** `POST /shr/Encounter/full-transfer`  
**DB type:** `encounter_main.type = FULL_E_TRANSFER`  
**FHIR type:** `type.coding[0].display = FULL_E_TRANSFER`  
**Parent link:** `partOf.reference` → `Encounter/{visit_encount_id}`

---

## Objective

Upload a **new Encounter resource** that carries the **complete clinical referral package** required by HIE — vitals, labs, treatments, diagnosis, insurance, transfer logistics, and patient demographics — embedded as FHIR extensions.

This is **not** the slim Phase 4 `E_TRANSFER` / `TRANSFER_ENCOUNTER` and **not** an Observation.

---

## Architecture

```
Patient (upid_patients.status = 2)
  └── VISIT_ENCOUNTER (rhie_status = 1, on HIE)
        └── FULL_E_TRANSFER (new UUID, partOf → Visit)
```

### Layer stack

| Layer | File |
|-------|------|
| Config | `config/full_transfer.php` |
| Read model | `models/GetFullTransferEncounterModel.php` |
| Formatter | `lib/RhieFullTransferFormatter.php` |
| Payload builder | `lib/RhieFullTransferPayloadBuilder.php` |
| Validator | `lib/RhieFullTransferValidator.php` |
| Upload model | `models/FullTransferEncounterUploadModel.php` |
| Controller | `controllers/UploadFullTransferEncounterController.php` |
| HIE client | `lib/RhieHieClient::postFullTransferEncounter()` |
| Batch | `batches/upload_full_transfer_encounters_batch.php` |
| Validation | `scripts/phase10_validate_full_transfers.php` |
| Live validation | `scripts/phase10_live_validation.php` |
| Generation | `EncounterController::generateEncountersFullTransfer()` |

### Read model sections

`GetFullTransferEncounterModel` splits retrieval into focused methods:

| Method | Data |
|--------|------|
| `getTransfer()` | `encounter_main` FULL_E_TRANSFER row |
| `getPatient()` | Demographics + address |
| `getVisitEncounter()` | Parent VISIT_ENCOUNTER (uploaded) |
| `getPractitioner()` | Referring practitioner |
| `getFacility()` | Origin HC (`address`) |
| `getReferral()` | Transfer logistics + destination |
| `getComplaint()` | Chief complaint text |
| `getVitals()` | Vital signs for visit date |
| `getLaboratory()` | Lab results |
| `getTreatments()` | Medications / procedures |
| `getDiagnosis()` | Primary diagnosis |
| `getInsurance()` | Insurance type |
| `getClinicalScores()` | Triage / pain scores |

`getAggregateByEncountId()` assembles all sections for the payload builder.

---

## Database mapping

| Field | Source |
|-------|--------|
| `encount_id` | Generated UUID (`EncounterController::generateUuid()`) |
| `type` | `FULL_E_TRANSFER` |
| `rhie_status` | `2` pending → `1` uploaded after HIE confirmation |
| `client_id`, `date`, `upid` | Same visit row as parent |
| Parent visit | `encounter_main` where `type = VISIT_ENCOUNTER` and `rhie_status = 1` |

### Generation

```bash
php rhie-local/batches/generate_encounters_batch.php
```

Creates `FULL_E_TRANSFER` rows when:

- Referred patient visit exists
- Parent `VISIT_ENCOUNTER.rhie_status = 1`
- No existing `FULL_E_TRANSFER` for client + date

---

## FHIR mapping

| Swagger / FHIR field | Source |
|---------------------|--------|
| `id` | `encounter_main.encount_id` |
| `type.coding[0].display` | `FULL_E_TRANSFER` |
| `class.code` | `EMER` (config) |
| `serviceType` | `referral.service_type` (mapped) |
| `subject.reference` | `Patient/{UPID}` |
| `participant[0].individual` | Practitioner from visit / referral |
| `period.start/end` | departure → +5h (configurable) |
| `length` | Config default (5 hours) |
| `reasonCode[0].text` | `referral.referral_reason_id` |
| `diagnosis[0].condition` | Primary `diagnostic` encounter_patients UUID |
| `hospitalization.origin` | `address.fosaid` (origin HC) |
| `hospitalization.destination` | `reference_hospital.id` |
| `location[0]` | Destination hospital |
| `partOf.reference` | `Encounter/{visit_encount_id}` |
| `extension[]` | Structured clinical package (see below) |

### Extensions (from DB / config — not hardcoded)

| Extension URL fragment | Content |
|------------------------|---------|
| `transfer-type` | Emergency / routine from referral type |
| `ambulance-call-time` | `referral.ambulance_call_time` |
| `departure-time` | `referral.departure_time` |
| `receiving-clinician-contact` | Receiving clinician fields |
| `insurance-type` | Mapped from `referral.insurance_type` |
| `caregiver-info` | Caregiver name + phone |
| `clinical-presentation` | Chief complaint |
| `vital-signs` | Formatted vitals |
| `lab-results` | Formatted lab results |
| `procedures-treatments` | Orders / medications |
| `transport-type` | Ambulance inference |
| `patient-demographics` | Patient row |
| `patient-address` | Province / district / sector / cell |
| `clinical-scores` | Triage / pain vitals |
| `source-facility` | Origin HC name |
| `source-system` | Medisoft RHIE Phase 10 |

---

## Payload example (structure)

```json
{
  "resourceType": "Encounter",
  "id": "{FULL_E_TRANSFER_UUID}",
  "status": "finished",
  "class": { "system": "http://terminology.hl7.org/CodeSystem/v3-ActCode", "code": "EMER", "display": "Emergency" },
  "type": [{ "coding": [{ "display": "FULL_E_TRANSFER" }] }],
  "serviceType": { "coding": [{ "system": "http://terminology.hl7.org/CodeSystem/service-type", "code": "253", "display": "General medical practice" }] },
  "subject": { "reference": "Patient/{UPID}", "display": "{name}" },
  "participant": [{ "individual": { "reference": "Practitioner/MS-PRAC-0025-001", "display": "{practitioner}" } }],
  "period": { "start": "{ISO8601}", "end": "{ISO8601}" },
  "length": { "value": 5, "unit": "hours", "system": "http://unitsofmeasure.org", "code": "h" },
  "reasonCode": [{ "coding": [{ "system": "http://snomed.info/sct", "code": "261665006", "display": "Unknown (qualifier value)" }], "text": "Reason for Transfer: {referral_reason}" }],
  "diagnosis": [{ "condition": { "reference": "Condition/{diagnosis_uuid}", "display": "{diagnosis_text}" }, "use": { "coding": [{ "code": "AD", "display": "Admission diagnosis" }] } }],
  "location": [{ "location": { "reference": "Location/{destination_id}", "display": "{hospital}" } }],
  "partOf": { "reference": "Encounter/{visit_encount_id}" },
  "hospitalization": {
    "origin": { "reference": "Location/{fosaid}", "display": "{origin_hc}" },
    "destination": { "reference": "Location/{destination_id}", "display": "{hospital}" }
  },
  "extension": [ "... clinical package extensions ..." ]
}
```

---

## Upload pipeline

```
Load aggregate (GetFullTransferEncounterModel)
  → Verify Patient on HIE (GET Client Registry)
  → Verify Visit Encounter on HIE (GET /shr/Encounter/{visit_uuid})
  → Build payload (RhieFullTransferPayloadBuilder)
  → Validate (RhieFullTransferValidator)
  → POST /shr/Encounter/full-transfer
  → HTTP 201 (+ GET reconcile if empty body)
  → UPDATE encounter_main.rhie_status = 1
  → RhieLogger (full_transfer_encounter.jsonl)
```

**Status is never updated before HIE confirms success.**

---

## Validation and rollout

### Dry-run (no HTTP)

```bash
php rhie-local/scripts/phase10_validate_full_transfers.php --samples=5
php rhie-local/batches/upload_full_transfer_encounters_batch.php --dry-run --limit=1
```

### Live validation (staged)

```bash
php rhie-local/scripts/phase10_live_validation.php --dry-run --limit=1
php rhie-local/scripts/phase10_live_validation.php --limit=1
php rhie-local/scripts/phase10_live_validation.php --limit=5
php rhie-local/scripts/phase10_live_validation.php --limit=10
```

Proceed to next stage only if the previous succeeds.

### Bulk rollout

```bash
php rhie-local/batches/upload_full_transfer_encounters_batch.php
```

Reports: `rhie-local/logs/phase10_live_validation_*.json`

---

## Dashboard

`DashboardMetricsModel` registers:

- **Resource:** Full Transfer Encounter (`FULL_E_TRANSFER`)
- **Pipeline stage:** Full Transfer Encounters
- Metrics: pending / uploaded / failed / processing (via sync pipeline)

---

## SQL audit

```bash
php rhie-local/scripts/phase10_validate_full_transfers.php
```

Audit output includes:

- `total_full_transfers`
- `pending_eligible`
- `excluded_missing_visit`
- `excluded_patient_not_registered`
- `excluded_non_referred`

---

## Frozen phases (unchanged)

- Patient Registry (Phase 2)
- Visit Encounter (Phase 3)
- Transfer Encounter / `E_TRANSFER` (Phase 4)
- Complaint, Vitals, Diagnosis, Lab, Medication (Phases 5–9)

---

## Lessons learned

1. **Separate type from Phase 4** — `FULL_E_TRANSFER` is a distinct Encounter with extensions; `E_TRANSFER` remains the slim transfer record.
2. **Aggregate read model** — Small section queries replace monolithic legacy SQL (`GetEncounterModel::getReferralEncounterData`).
3. **Config-driven extensions** — URLs and code maps live in `config/full_transfer.php`.
4. **Visit gate** — Upload requires local + HIE confirmation of parent Visit Encounter.
5. **GET reconciliation** — Same pattern as Phases 3–4 for empty 201 responses and 409 duplicates.

---

## Files added (Phase 10)

| File | Role |
|------|------|
| `config/full_transfer.php` | Extension URLs, mappings, endpoint |
| `lib/RhieFullTransferFormatter.php` | Extension value formatting |
| `lib/RhieFullTransferPayloadBuilder.php` | FHIR payload assembly |
| `lib/RhieFullTransferValidator.php` | Pre-upload validation |
| `models/GetFullTransferEncounterModel.php` | Split read model |
| `models/FullTransferEncounterUploadModel.php` | Success-only status update |
| `controllers/UploadFullTransferEncounterController.php` | Upload orchestration |
| `batches/upload_full_transfer_encounters_batch.php` | Batch entry point |
| `scripts/phase10_validate_full_transfers.php` | Dry validation |
| `scripts/phase10_live_validation.php` | Controlled live upload |
| `docs/PHASE10.md` | This document |

## Files modified (additive only)

| File | Change |
|------|--------|
| `EncounterController.php` | Added `generateEncountersFullTransfer()` |
| `generate_encounters_batch.php` | Added FULL_E_TRANSFER generation step |
| `lib/RhieHieClient.php` | Added `postFullTransferEncounter()` |
| `config/hie_client.php` | Added endpoint config |
| `config/services.php` | Added sync pipeline step |
| `models/DashboardMetricsModel.php` | Added dashboard resource + pipeline |
