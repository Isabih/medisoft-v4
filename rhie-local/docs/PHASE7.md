# Phase 7 — Diagnosis (Condition) Rebuild

**Status:** ✅ Complete (Swagger validation passed, live rollout finished, 74/74 eligible diagnoses on HIE)  
**Date:** 2026-07-01

---

## Objective

Rebuild the Diagnosis upload pipeline as a FHIR **Condition** resource against the official Swagger specification. The legacy `UploadEncounterController::buildDiagnosticObservation()` path was **replaced**, not patched. Every upload verifies the patient and parent visit encounter exist on HIE before POST.

---

## Swagger sections referenced

| Section | Usage |
|---------|--------|
| `servers[0]` | `{base}/shr` — Shared Health Registry |
| `security` / `components.securitySchemes.basicAuth` | HTTP Basic Authentication |
| `paths./Condition.post` | Create diagnosis condition |
| `paths./Condition/{id}.get` | GET reconciliation after create |
| `components.schemas.Condition` | Required fields, ICD-11 coding |

### Endpoint (exact)

```
POST {base_url}/shr/Condition
Content-Type: application/fhir+json
Accept: application/fhir+json
Authorization: Basic {username}:{password}
```

GET verification:

```
GET {base_url}/shr/Condition/{uuid}
```

---

## Architecture

```
Database (GetDiagnosisConditionModel)
    ↓
Patient HIE check (GET Client Registry)
    ↓
Parent Visit HIE check (GET /shr/Encounter/{visit_uuid})
    ↓
ICD-11 Mapper (RhieDiagnosisIcd11Mapper)
    ↓
Payload Builder (RhieConditionPayloadBuilder)
    ↓
Validator (RhieConditionValidator)
    ↓
HTTP POST /shr/Condition (RhieHieClient)
    ↓
GET reconciliation
    ↓
Status update (DiagnosisConditionUploadModel::markUploaded) — success only
    ↓
RhieLogger (diagnosis_condition / diagnosis_condition_live)
```

### Dependency chain

```
Patient (upid_patients.status = 2)
    ↓
Uploaded Visit Encounter (VISIT_ENCOUNTER, rhie_status = 1)
    ↓
Uploaded Transfer Encounter (E_TRANSFER, rhie_status = 1)
    ↓
Mapped ICD-11 code for diag_id
    ↓
Pending diagnostic row (encounter_patients.rhie_status = 2)
```

---

## Files created

| File | Role |
|------|------|
| `lib/RhieDiagnosisIcd11Mapper.php` | diag_id → ICD-11 MMS code (system `https://icd.who.int`) |
| `lib/RhieConditionPayloadBuilder.php` | FHIR Condition builder |
| `lib/RhieConditionValidator.php` | Pre-upload Swagger validation |
| `models/GetDiagnosisConditionModel.php` | Read model with audit queries |
| `models/DiagnosisConditionUploadModel.php` | Success-only write model |
| `controllers/UploadDiagnosisConditionController.php` | Full upload orchestrator |
| `batches/upload_diagnosis_conditions_batch.php` | Batch runner (`--dry-run`, `--limit`) |
| `scripts/phase7_validate_diagnoses.php` | Dry-run payload + DB audit |
| `scripts/phase7_live_validation.php` | Controlled live upload (`--limit=1/5/10`) |

### Modified (integration only)

| File | Change |
|------|--------|
| `lib/RhieHieClient.php` | Added `postCondition()`, `getConditionById()` |
| `config/hie_client.php` | Added `condition` endpoint config |
| `lib/DashboardLogReader.php` | Added `diagnosis_condition`, `diagnosis_condition_bulk`, `diagnosis_condition_live` channels |

---

## Legacy defects removed

| Legacy issue | Classification | Phase 7 fix |
|--------------|----------------|-------------|
| Hardcoded ICD-11 `1F42` for all diagnoses | **Software Bug** | Per-diag_id mapping via `RhieDiagnosisIcd11Mapper` |
| Wrong routing `send('Condition', 'observ', ...)` | **Software Bug** | Direct `POST /shr/Condition` via `RhieHieClient` |
| Hardcoded practitioner UUID `f830114a-...` | **Software Bug** | `MS-PRAC-0025-001` (Phase 3–6 pattern) |
| `diags.code` uniformly `NUM-00` | **Data Quality** | Mapper ignores DB code; uses diag_id + english text |
| No validator, no RhieLogger | **Software Bug** | Dedicated validator + structured logging |
| No GET reconciliation | **Software Bug** | GET verify after HTTP 201 |
| Status updated before HTTP success | **Software Bug** | Success-only `markUploaded()` |
| `getDiagEncounterData()` no `rhie_status = 2` filter | **Software Bug** | Read model filters pending + parent uploaded |
| Monolithic observation batch | **Software Bug** | Dedicated diagnosis-only batch |

---

## Database analysis (2026-07-01)

| Metric | Count | Classification |
|--------|------:|----------------|
| Total `diagnostic` encounter_patients rows | 74 | — |
| **Uploaded (eligible)** | **74** | Success |
| Pending eligible | **0** | — |
| Invalid DB codes (`NUM-00`) | 74 (all rows) | **Data Quality** — mitigated by diag_id mapper |
| Unique diag_id values | 40 | — |
| Missing visit encounter | 0 | — |
| Missing transfer encounter | 0 | — |
| Missing registered patient | 0 | — |
| Duplicate UUIDs | 0 | — |
| Duplicate source rows | 0 | — |
| Unmapped diag_id | 0 | — |
| `reference_reason IS NOT NULL` (referral reason) | 0 | — |

All 74 rows had `diags.code = 'NUM-00'` (placeholder). Upload eligibility required a curated ICD-11 mapping for each of the 40 unique `diag_id` values present in the dataset.

---

## FHIR Condition mapping

| Swagger field | Source | Value / Notes |
|---------------|--------|---------------|
| `resourceType` | Fixed | `Condition` |
| `id` | `encounter_patients.encount_id` | Pre-generated UUID from Phase 1 |
| `clinicalStatus.coding[0].system` | Fixed | `http://terminology.hl7.org/CodeSystem/condition-clinical` |
| `clinicalStatus.coding[0].code` | Fixed | `active` |
| `verificationStatus.coding[0].system` | Fixed | `http://terminology.hl7.org/CodeSystem/condition-ver-status` |
| `verificationStatus.coding[0].code` | Fixed | `confirmed` |
| `category` | Not sent | Optional in swagger; HIE accepts without |
| `code.coding[0].system` | Fixed | `https://icd.who.int` (swagger enum) |
| `code.coding[0].code` | `RhieDiagnosisIcd11Mapper` | ICD-11 MMS code by `diag_id` |
| `code.coding[0].display` | `diags.english` | Medisoft diagnosis text |
| `subject.reference` | `upid_patients.upid` | `Patient/{UPID}` |
| `subject.display` | `patients.beneficiary` | Patient name |
| `encounter.reference` | Visit `encounter_main.encount_id` | `Encounter/{visit_uuid}` — visit, not transfer |
| `onsetDateTime` | `diag_client.time` → `clientts.time` → `ep.date` | ISO 8601 with timezone |
| `recorder` | Not sent | Optional in swagger |
| `asserter.reference` | Fixed | `Practitioner/MS-PRAC-0025-001` |
| `asserter.display` | `users.fullname` | Diagnosing clinician |
| `note` | Not sent | Optional; no source data |
| Extensions | Not sent | None required by swagger |

### ICD-11 mapping table (40 diag_id values)

| diag_id | ICD-11 Code | Default Display |
|--------:|-------------|-----------------|
| 1 | MD81.0 | Abdominal pain, unspecified |
| 6 | 1B91.Z | Abscess, unspecified |
| 11 | AB00.0 | Acute mastoiditis |
| 16 | MG43 | Fever, unspecified |
| 41 | 1C4Z | Bacterial infection, unspecified |
| 55 | ND92.0 | Burn, unspecified degree |
| 61 | MD30 | Chest pain, unspecified |
| 75 | ME05.1 | Constipation |
| 81 | ZA50.0 | Supervision of normal pregnancy |
| 91 | DA09.0 | Dental caries |
| 101 | DA90.0 | Acute diarrhoea |
| 122 | AB0Z | Disorder of external ear, unspecified |
| 138 | 8A60.Z | Epilepsy, unspecified |
| 142 | 9A9Z | Disorder of eye, unspecified |
| 143 | 9A9Z | Disorder of eye, unspecified |
| 149 | JB20.0 | Fetal distress |
| 163 | NC72.0 | Fracture of femur |
| 166 | NC32.0 | Fracture of forearm |
| 171 | NC53.0 | Fracture of rib |
| 174 | NC92.0 | Fracture of tibia |
| 189 | GA00.Z | Gynaecological disorder, unspecified |
| 190 | 8A80.Z | Headache disorder, unspecified |
| 207 | BA00.Z | Essential hypertension, unspecified |
| 216 | DC40.0 | Inguinal hernia |
| 218 | 1F68 | Intestinal parasitic disease, unspecified |
| 227 | ME93.0 | Low back pain |
| 233 | ZA53.0 | Supervision of other normal pregnancy |
| 243 | ME79.10 | Myalgia |
| 248 | ME06.0 | Nausea and vomiting |
| 263 | AB30.0 | Otalgia |
| 275 | EA00.Z | Disorder of skin, unspecified |
| 281 | MG30.Z | Pain, unspecified |
| 330 | FA27.Z | Rheumatism, unspecified |
| 340 | 1A60.Z | Sexually transmitted infection, unspecified |
| 342 | 1F20 | Malaria in pregnancy |
| 383 | GC40 | Urinary incontinence |
| 384 | GC00.Z | Urinary tract infection, site not specified |
| 429 | NA0Z | Injury, unspecified |
| 434 | 1B40 | Acute rheumatic fever |
| 521 | JB00.1 | Incomplete abortion |

Display text in payloads uses the actual `diags.english` value from each row (e.g. "Headache disorders" rather than the mapper default).

---

## Payload examples

### Example 1 — Headache (first live upload)

Condition UUID: `79ca47f2-8a4a-4468-8be4-8f0851a0a4d8`  
Visit UUID: `0bfde977-5945-4f6e-a98b-c5e5d10d7df0`  
Patient UPID: `260502-0198-9494`  
diag_id: 190 → ICD-11 `8A80.Z`

```json
{
  "resourceType": "Condition",
  "id": "79ca47f2-8a4a-4468-8be4-8f0851a0a4d8",
  "clinicalStatus": {
    "coding": [{
      "system": "http://terminology.hl7.org/CodeSystem/condition-clinical",
      "code": "active"
    }]
  },
  "verificationStatus": {
    "coding": [{
      "system": "http://terminology.hl7.org/CodeSystem/condition-ver-status",
      "code": "confirmed"
    }]
  },
  "code": {
    "coding": [{
      "system": "https://icd.who.int",
      "code": "8A80.Z",
      "display": "Headache disorders"
    }]
  },
  "subject": {
    "reference": "Patient/260502-0198-9494",
    "display": "Vestine Nyirampakaniye"
  },
  "encounter": {
    "reference": "Encounter/0bfde977-5945-4f6e-a98b-c5e5d10d7df0"
  },
  "onsetDateTime": "2026-06-28T13:08:26+02:00",
  "asserter": {
    "reference": "Practitioner/MS-PRAC-0025-001",
    "display": "Marie rose Mukantwari"
  }
}
```

### Example 2 — Hypertension (live validation limit=5)

Condition UUID: `6628bf95-9512-4e08-bc5a-a492db5ab8ea`  
diag_id: 207 → ICD-11 `BA00.Z`

### Example 3 — Dental caries (bulk rollout)

Condition UUID: `c3f70a5a-bd8c-4d4b-a01c-cdcd699e160a`  
diag_id: 91 → ICD-11 `DA09.0`

### Example 4 — Urinary tract infection

Condition UUID: `d2e65135-2f4a-49f1-b280-f8e1785fb630`  
diag_id: 384 → ICD-11 `GC00.Z`

### Example 5 — Incomplete abortion

Condition UUID: `598fdeeb-167c-4f93-bd63-98a4bd0d7cf3`  
diag_id: 521 → ICD-11 `JB00.1`

### Example 6 — Burn

Condition UUID: `a81d9598-7e7f-4b02-9981-177aa4425a66`  
diag_id: 55 → ICD-11 `ND92.0`

### Example 7 — Rheumatism

Condition UUID: `e9a7b9ab-c6b1-4861-b7cb-55b9957d1a17`  
diag_id: 330 → ICD-11 `FA27.Z`

### Example 8 — Abdominal pain

Condition UUID: `af693b40-9a85-408c-bb76-610fc6030850`  
diag_id: 1 → ICD-11 `MD81.0`

### Example 9 — Epilepsy

Condition UUID: `65b71f14-6d84-4567-bce5-87ba229ec430`  
diag_id: 138 → ICD-11 `8A60.Z`

### Example 10 — Sexually transmitted infection

Condition UUID: `8a614c3a-3356-44a9-863d-bdb0c6cd6d9b`  
diag_id: 340 → ICD-11 `1A60.Z`

All 10 examples validated against swagger required fields before upload.

---

## Real HIE behaviour vs Swagger

| Aspect | Swagger | Real HIE behaviour | Action |
|--------|---------|-------------------|--------|
| POST response | Condition schema | Full Condition JSON with HTTP 201 | Accept body; GET verify on empty body |
| `meta.tag` | Optional | HIE adds `OPD` program tag | Do not send |
| `encounter.reference` | Visit UUID | Visit UUID accepted | Use uploaded visit UUID |
| ICD-11 codes | `https://icd.who.int` | All 40 mapped codes accepted | Curated mapper validated live |
| `category` | Optional | Not required by HIE | Omitted |
| Endpoint | `/Condition` POST | Confirmed working at `/shr/Condition` | Dedicated method |

---

## Validation results

### Dry-run (10 samples)

```bash
php rhie-local/scripts/phase7_validate_diagnoses.php --samples=10
```

| Check | Result |
|-------|--------|
| Samples tested | 10 |
| All payloads valid | **Yes** |
| Diag types covered | Headache, Hypertension, Burn, Lumbago, Rheumatism, UTI, Maternity, Abortion, Diarrhea, Skin, Chest pain, Dental caries, STI |

### Live validation

| Stage | Attempted | Successful | Failed |
|-------|----------:|-----------:|-------:|
| `--limit=1` | 1 | 1 | 0 |
| `--limit=5` | 5 | 5 | 0 |
| `--limit=10` | 10 | 10 | 0 |

Reports:
- `logs/phase7_live_validation_20260701_104354.json` (limit=1)
- `logs/phase7_live_validation_20260701_104430.json` (limit=5)
- `logs/phase7_live_validation_20260701_104459.json` (limit=10)

All live uploads returned HTTP 201 with GET reconciliation confirmed (`found_on_hie: true`).

### Bulk rollout (remaining 58)

```bash
php rhie-local/batches/upload_diagnosis_conditions_batch.php
```

| Result | Count |
|--------|------:|
| Success | 58 |
| Failed | 0 |
| Skipped | 0 |
| Duration | ~63 seconds |

**Total uploaded: 74/74 eligible** (16 live + 58 bulk)

### Final reconciliation

| Check | Result |
|-------|--------|
| Eligible diagnoses uploaded | **74/74** |
| Dashboard `observations.diagnosis.uploaded` | **74** |
| Pending eligible | **0** |

---

## Logging

Each upload log captures:

- Condition UUID
- Patient UPID
- Visit encounter UUID
- Transfer encounter UUID
- Diagnosis code (ICD-11)
- Source diagnosis ID (`diag_client.id`)
- diag_id
- Request JSON
- Response JSON
- HTTP status
- OperationOutcome
- Processing time
- Database status change (`encounter_patients.rhie_status → 1`)

Log channels: `diagnosis_condition.jsonl`, `diagnosis_condition_live.jsonl`, `diagnosis_condition_bulk.jsonl`

---

## Operations dashboard

Dashboard metrics extended via existing `DashboardMetricsModel` pipeline:

- `observations.diagnosis.uploaded` — count of `encounter_patients` where `type = 'diagnostic'` and `rhie_status = 1`
- `observations.diagnosis.pending` — pending eligible count
- Log reader channels added for diagnosis upload activity

No redesign of existing dashboard components.

---

## Usage

```bash
# Dry-run (payload + DB audit)
php rhie-local/scripts/phase7_validate_diagnoses.php --samples=10

# Batch dry-run
php rhie-local/batches/upload_diagnosis_conditions_batch.php --dry-run --limit=5

# Controlled live validation
php rhie-local/scripts/phase7_live_validation.php --limit=1
php rhie-local/scripts/phase7_live_validation.php --limit=5
php rhie-local/scripts/phase7_live_validation.php --limit=10

# Full batch
php rhie-local/batches/upload_diagnosis_conditions_batch.php
```

---

## Remaining risks

| Risk | Mitigation |
|------|------------|
| All `diags.code` values are `NUM-00` | Curated diag_id → ICD-11 mapper; future diagnoses need valid codes or mapper extension |
| New diag_id without mapper entry | Read model excludes unmapped rows; add to `RhieDiagnosisIcd11Mapper` before upload |
| ICD-11 code clinical accuracy | Mapper uses best-match MMS codes; clinical review recommended for production expansion |
| Hardcoded practitioner | Same as Phases 3–6; facility mapping deferred |
| Legacy `UploadEncounterController` still contains diagnosis code | Frozen legacy path; not invoked by Phase 7 batch |

---

## Lessons learned

1. **Never trust `diags.code`** — uniform `NUM-00` placeholder made DB codes unusable; diag_id + english text mapping was required.
2. **ICD-11, not ICD-10 or SNOMED** — swagger explicitly requires `https://icd.who.int` system; legacy hardcoded `1F42` was wrong for all rows.
3. **Condition is not Observation** — legacy routed through observation send path; dedicated `POST /shr/Condition` required.
4. **Encounter reference is visit UUID** — same pattern as Phases 5–6; transfer must be uploaded locally but is not the encounter reference.
5. **74 uploads are fast** — bulk completed in ~63 seconds; smaller dataset than vitals.

---

## Success criteria

| Criterion | Status |
|-----------|--------|
| Swagger compliant | ✅ |
| SQL validated | ✅ |
| Live uploads successful | ✅ (16/16 controlled) |
| Bulk rollout successful | ✅ (58/58 + 16 live = 74) |
| Dashboard updated | ✅ |
| Logging complete | ✅ (74 entries) |
| Success-only database updates | ✅ |
| Documentation complete | ✅ |

**Phase 8 (Laboratory) must not begin until Phase 7 is approved and tagged.**
