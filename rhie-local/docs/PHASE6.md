# Phase 6 — Vital Signs Observation Rebuild

**Status:** ✅ Complete (Swagger validation passed, live rollout finished, 780/780 eligible vitals on HIE)  
**Date:** 2026-07-01

---

## Objective

Rebuild the Vital Signs Observation upload pipeline against the official Swagger specification. The legacy `UploadEncounterController::buildVitalObservation()` path was **replaced**, not patched. Every upload verifies the patient and parent visit encounter exist on HIE before POST.

---

## Swagger sections referenced

| Section | Usage |
|---------|--------|
| `servers[0]` | `{base}/shr` — Shared Health Registry |
| `security` / `components.securitySchemes.basicAuth` | HTTP Basic Authentication |
| `paths./Observation/vital-signs.post` | Create vital signs observation |
| `paths./Observation/{id}.get` | GET reconciliation after create |
| `components.schemas.ObservationVitalSigns` | Required fields, LOINC codes, value types |

### Endpoint (exact)

```
POST {base_url}/shr/Observation/vital-signs
Content-Type: application/fhir+json
Accept: application/fhir+json
Authorization: Basic {username}:{password}
```

GET verification:

```
GET {base_url}/shr/Observation/{uuid}
```

---

## Architecture

```
Database (GetVitalSignObservationModel)
    ↓
Patient HIE check (GET Client Registry)
    ↓
Parent Visit HIE check (GET /shr/Encounter/{visit_uuid})
    ↓
LOINC Mapper (RhieVitalSignLoincMapper)
    ↓
Payload Builder (RhieVitalSignObservationPayloadBuilder)
    ↓
Validator (RhieVitalSignObservationValidator)
    ↓
HTTP POST /shr/Observation/vital-signs (RhieHieClient)
    ↓
GET reconciliation
    ↓
Status update (VitalSignObservationUploadModel::markUploaded) — success only
    ↓
RhieLogger (vital_sign_observation / vital_sign_observation_live)
```

### Dependency chain

```
Patient (upid_patients.status = 2)
    ↓
Uploaded Visit Encounter (VISIT_ENCOUNTER, rhie_status = 1)
    ↓
Uploaded Transfer Encounter (E_TRANSFER, rhie_status = 1)
    ↓
Numeric vital_sign value with mapped LOINC code
    ↓
Pending vital_sign row (encounter_patients.rhie_status = 2)
```

---

## Files created

| File | Role |
|------|------|
| `lib/RhieVitalSignLoincMapper.php` | vital_id → LOINC code, UCUM unit, value type |
| `lib/RhieVitalSignObservationPayloadBuilder.php` | FHIR ObservationVitalSigns builder |
| `lib/RhieVitalSignObservationValidator.php` | Pre-upload Swagger validation |
| `models/GetVitalSignObservationModel.php` | Read model with exclusion rules |
| `models/VitalSignObservationUploadModel.php` | Success-only write model |
| `controllers/UploadVitalSignObservationController.php` | Full upload orchestrator |
| `batches/upload_vital_sign_observations_batch.php` | Batch runner |
| `scripts/phase6_validate_vitals.php` | Dry-run payload + DB audit |
| `scripts/phase6_live_validation.php` | Controlled live upload |

### Modified (integration only)

| File | Change |
|------|--------|
| `lib/RhieHieClient.php` | Added `postVitalSignObservation()` |
| `config/hie_client.php` | Added `observation_vital_signs` endpoint |
| `lib/DashboardLogReader.php` | Added vital sign log channels |

---

## Legacy defects removed

| Legacy issue | Phase 6 fix |
|--------------|-------------|
| Wrong endpoint `POST /shr/Observation` | `POST /shr/Observation/vital-signs` |
| LOINC code `'unknown'` | Mapped LOINC per vital_id |
| Unit set to vital name string | UCUM units via `http://unitsofmeasure.org` |
| Hardcoded practitioner UUID | `MS-PRAC-0025-001` (Phase 3/5 pattern) |
| No validator, no RhieLogger | Dedicated validator + structured logging |
| Monolithic batch for all observation types | Dedicated vital-only batch |
| vital_id 9 (complaint) included in vitals | Excluded — Phase 5 handles complaints |
| No GET reconciliation | GET verify after HTTP 201 |

---

## Database analysis (2026-07-01)

| Metric | Count | Classification |
|--------|------:|----------------|
| Total `vital_sign` encounter_patients rows | 951 | — |
| **Uploaded (eligible)** | **780** | Success |
| Pending eligible | **0** | — |
| Excluded vital_id 9 (Case/plainte ID) | 118 | **Software Bug** — duplicate staging with Phase 5 complaint |
| Excluded vital_id 8 (Triage Zone) | 53 | **Business Rule** — not a measurable vital sign |
| Invalid numeric values | 0 | — |
| Missing visit encounter | 0 | — |
| Missing transfer encounter | 0 | — |
| Missing registered patient | 0 | — |
| Duplicate UUIDs | 0 | — |
| Duplicate source rows | 0 | — |
| Unmapped vital_id | 0 | — |

Dashboard `observations.vital.pending = 171` (= 118 + 53 excluded rows, correctly not uploaded).

---

## FHIR / LOINC mapping table

| vital_id | Medisoft Name | LOINC Code | LOINC Display | UCUM Unit | Value Type |
|---------:|---------------|------------|---------------|-----------|------------|
| 1 | BMI | 39156-5 | Body mass index (BMI) | kg/m2 | valueQuantity |
| 2 | Height | 8302-2 | Body height | cm | valueQuantity |
| 3 | Poids (Weight) | 29463-7 | Body weight | kg | valueQuantity |
| 11 | Systolic | 8480-6 | Systolic blood pressure | mm[Hg] | valueQuantity |
| 12 | Diastolic | 8462-4 | Diastolic blood pressure | mm[Hg] | valueQuantity |
| 20 | Oxygene (SpO2) | 59408-5 | Oxygen saturation in arterial blood by pulse oximetry | % | valueQuantity |
| 27 | MUAC | 56072-1 | Mid upper arm circumference | cm | valueQuantity |
| 28 | Pain Score | 72514-3 | Pain severity - 0-10 verbal numeric rating | {score} | valueInteger |
| 29 | Temperature | 8310-5 | Body temperature | Cel | valueQuantity |
| 30 | Heart Rate | 8867-4 | Heart rate | /min | valueQuantity |

### Excluded mappings

| vital_id | Name | Reason | Class |
|---------:|------|--------|-------|
| 8 | Zone | Triage zone classification (values 1–3) — not a LOINC vital sign | Business Rule |
| 9 | Case | Plainte reference ID — uploaded as complaint observation in Phase 5 | Software Bug |

All LOINC codes use `system: http://loinc.org` per swagger. Category code is `vital-signs` per swagger enum.

---

## Payload example (first live upload — BMI)

Observation UUID: `35b76ca4-5204-4214-a237-f02d8fc7c840`  
Visit UUID: `0bfde977-5945-4f6e-a98b-c5e5d10d7df0`  
Patient UPID: `260502-0198-9494`

```json
{
  "resourceType": "Observation",
  "id": "35b76ca4-5204-4214-a237-f02d8fc7c840",
  "status": "final",
  "category": [{
    "coding": [{
      "system": "http://terminology.hl7.org/CodeSystem/observation-category",
      "code": "vital-signs",
      "display": "Vital Signs"
    }]
  }],
  "code": {
    "coding": [{
      "system": "http://loinc.org",
      "code": "39156-5",
      "display": "Body mass index (BMI)"
    }]
  },
  "subject": {
    "reference": "Patient/260502-0198-9494",
    "display": "Vestine Nyirampakaniye"
  },
  "encounter": {
    "reference": "Encounter/0bfde977-5945-4f6e-a98b-c5e5d10d7df0"
  },
  "performer": [{
    "reference": "Practitioner/MS-PRAC-0025-001",
    "display": "Marie rose Mukantwari"
  }],
  "effectiveDateTime": "2026-06-28T13:02:58+02:00",
  "valueQuantity": {
    "value": 23.7,
    "unit": "kg/m2",
    "system": "http://unitsofmeasure.org",
    "code": "kg/m2"
  }
}
```

---

## Real HIE behaviour vs Swagger

| Aspect | Swagger | Real HIE behaviour | Action |
|--------|---------|-------------------|--------|
| POST response | ObservationVitalSigns schema | Full Observation JSON with HTTP 201 | Accept body; GET verify on empty body |
| `meta.tag` | Optional | HIE adds `OPD` program tag | Do not send |
| `encounter.reference` | Visit UUID | Visit UUID accepted | Use uploaded visit UUID |
| Pain Score | valueQuantity or valueInteger | valueInteger (0–3) accepted | Use valueInteger for vital_id 28 |
| Endpoint | `/Observation/vital-signs` | Confirmed working | Dedicated method |

---

## Validation results

### Dry-run (10 samples — all vital types)

```bash
php rhie-local/scripts/phase6_validate_vitals.php --samples=10
```

| Check | Result |
|-------|--------|
| Samples tested | 10 |
| All payloads valid | **Yes** |
| Types covered | BMI, Height, Weight, Systolic, Diastolic, SpO2, MUAC, Pain, Temperature, Heart Rate |

### Live validation

| Stage | Attempted | Successful | Failed |
|-------|----------:|-----------:|-------:|
| `--limit=1` | 1 | 1 | 0 |
| `--limit=5` | 5 | 5 | 0 |
| `--limit=10` | 10 | 10 | 0 |

Reports: `logs/phase6_live_validation_20260701_100848.json`, `_100909.json`, `_100931.json`

### Bulk rollout (remaining 764)

```bash
php rhie-local/batches/upload_vital_sign_observations_batch.php
```

| Result | Count |
|--------|------:|
| Success | 764 |
| Failed | 0 |
| Skipped | 0 |
| Duration | ~19 minutes |

**Total uploaded: 780/780 eligible**

Log entries: 780 (`vital_sign_observation.jsonl` + `vital_sign_observation_live.jsonl`)

### Final reconciliation

| Check | Result |
|-------|--------|
| Eligible vitals uploaded | **780/780** |
| Dashboard `observations.vital.uploaded` | **780** |
| Excluded rows remain pending | 171 (118 + 53) |

---

## Logging

Each upload log captures: observation UUID, visit UUID, transfer UUID, patient UPID, source vital ID, vital_id, observation type, value, request/response JSON, HTTP status, operation outcome, processing time, database status change.

---

## Usage

```bash
# Dry-run
php rhie-local/batches/upload_vital_sign_observations_batch.php --dry-run --limit=5

# Controlled live validation
php rhie-local/scripts/phase6_live_validation.php --limit=1

# Full batch
php rhie-local/batches/upload_vital_sign_observations_batch.php

# DB + payload audit
php rhie-local/scripts/phase6_validate_vitals.php --samples=10
```

---

## Remaining risks

| Risk | Mitigation |
|------|------------|
| vital_id 9 duplicate staging (118 rows) | Documented; excluded from Phase 6; Phase 1 generator should exclude vital_id 9 from vital_sign staging |
| vital_id 8 Zone (53 rows) | Triage zone — no LOINC mapping; requires business decision for future triage observation type |
| Hardcoded practitioner | Same as Phase 3–5; facility mapping deferred |
| vital_id 30 not in `vital` catalog table | Mapped in code; values validated as heart rate (30–149 /min) |
| Respiratory Rate not in current dataset | No vital_id 5 (Rate) rows in referred batch scope |

---

## Lessons learned

1. **Never use LOINC `'unknown'`** — HIE expects valid LOINC per vital type; legacy builder was rejected pattern.
2. **Exclude non-vitals at read model** — vital_id 9 and 8 must be filtered before upload, not at payload time.
3. **UCUM units required** — `valueQuantity.unit` + `system` + `code` must align; legacy used vital name as unit.
4. **Pain Score uses valueInteger** — 0–3 integer scale maps cleanly to LOINC 72514-3.
5. **780 uploads scale** — batch took ~19 min; consider `--limit` for future incremental rollouts.

---

## Success criteria

| Criterion | Status |
|-----------|--------|
| Swagger compliant | ✅ |
| SQL validated | ✅ |
| Live uploads successful | ✅ (16/16 controlled) |
| Bulk rollout successful | ✅ (764/764 + 16 live = 780) |
| Dashboard updated | ✅ |
| Logging complete | ✅ (780 entries) |
| Success-only database updates | ✅ |
| Documentation complete | ✅ |

**Phase 7 (Diagnosis) must not begin until Phase 6 is approved and tagged.**
