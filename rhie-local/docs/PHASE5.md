# Phase 5 — Complaint Observation Rebuild

**Status:** ✅ Complete (Swagger validation passed, live rollout finished, all 77 complaints on HIE)  
**Date:** 2026-07-01

---

## Objective

Rebuild the Complaint Observation upload pipeline against the official Swagger specification. The legacy `UploadEncounterController::buildComplaintObservation()` path was **replaced**, not patched. Every upload verifies the patient and parent visit encounter exist on HIE before POST.

---

## Swagger sections referenced

| Section | Usage |
|---------|--------|
| `servers[0]` | `{base}/shr` — Shared Health Registry |
| `security` / `components.securitySchemes.basicAuth` | HTTP Basic Authentication |
| `paths./Observation/consultation.post` | Create consultation observation (chief complaint) |
| `paths./Observation/{id}.get` | GET reconciliation after create |
| `components.schemas.ObservationConsultation` | Required fields, enums, reference patterns (extends `ObservationVitalSigns`) |

### Endpoint (exact)

```
POST {base_url}/shr/Observation/consultation
Content-Type: application/fhir+json
Accept: application/fhir+json
Authorization: Basic {username}:{password}
```

GET verification:

```
GET {base_url}/shr/Observation/{uuid}
```

Configured via `config/hie_client.php` → `https://devhie.moh.gov.rw:5000`.

---

## Architecture

```
Database (GetComplaintObservationModel)
    ↓
Patient HIE check (GET Client Registry)
    ↓
Parent Visit HIE check (GET /shr/Encounter/{visit_uuid})
    ↓
Payload Builder (RhieComplaintObservationPayloadBuilder)
    ↓
Validator (RhieComplaintObservationValidator)
    ↓
HTTP POST /shr/Observation/consultation (RhieHieClient)
    ↓
GET reconciliation (empty body or 409 duplicate)
    ↓
Status update (ComplaintObservationUploadModel::markUploaded) — success only
    ↓
RhieLogger (complaint_observation / complaint_observation_live)
```

### Dependency chain (every row)

```
Patient (upid_patients.status = 2)
    ↓
Uploaded Visit Encounter (VISIT_ENCOUNTER, rhie_status = 1)
    ↓
Uploaded Transfer Encounter (E_TRANSFER, rhie_status = 1) — referred workflow
    ↓
Valid Complaint source (vital_sign → plaintes.plainte, non-empty)
    ↓
Pending Complaint (encounter_patients.type = complaint, rhie_status = 2)
```

The `encounter.reference` in the payload points to the **visit** UUID (chief complaint recorded at HC during visit). Transfer upload is required locally before complaint upload eligibility.

---

## Files created / replaced

| File | Role |
|------|------|
| `controllers/UploadComplaintObservationController.php` | Orchestrator: DB → patient HIE → visit HIE → build → validate → HTTP → status |
| `models/GetComplaintObservationModel.php` | Read model — referred patients, uploaded visit + transfer, pending complaint |
| `models/ComplaintObservationUploadModel.php` | Write model — `encounter_patients.rhie_status` update on success only |
| `lib/RhieComplaintObservationPayloadBuilder.php` | FHIR ObservationConsultation builder from DB row |
| `lib/RhieComplaintObservationValidator.php` | Pre-upload Swagger validation |
| `lib/RhieHieClient.php` | Added `postConsultationObservation()`, `getObservationById()` |
| `config/hie_client.php` | Added `observation_consultation` endpoint config |
| `batches/upload_complaint_observations_batch.php` | Batch runner (`--limit=N`, `--dry-run`) |
| `scripts/phase5_validate_complaints.php` | Payload + DB audit (no upload) |
| `scripts/phase5_live_validation.php` | Controlled live upload + JSON report |

### Modified (integration only)

| File | Change |
|------|--------|
| `batches/upload_observations_batch.php` | Delegates to Phase 5 complaint batch (deprecated wrapper) |
| `lib/DashboardLogReader.php` | Added complaint log channels |

### Unchanged (frozen phases)

| File | Notes |
|------|-------|
| `controllers/UploadVisitEncounterController.php` | Phase 3 — not modified |
| `controllers/UploadTransferEncounterController.php` | Phase 4 — not modified |
| `controllers/UploadEncounterController.php` | Legacy — still used by vitals/lab/diag until their phases |

---

## Legacy defects removed

| Legacy issue | Phase 5 fix |
|--------------|-------------|
| Wrong endpoint `POST /shr/Observation` | `POST /shr/Observation/consultation` |
| Broken read API (`get_complaint_encounter_api.php` missing PDO) | Direct DB read via `GetComplaintObservationModel` |
| Hardcoded practitioner UUID `f830114a-bc0b-410e-b8c7-79e61c0df653` | `MS-PRAC-0025-001` (consistent with Phase 3 visits) |
| Fallback `valueString: 'No complaint details'` (violates swagger N/A rule) | Reject empty/N/A text at build time |
| No validator, no RhieLogger | Dedicated validator + structured logging |
| Status updated on HTTP 200/201 without GET verify | Success-only after HTTP 201 + GET verification |
| SQL injection in `GetEncounterModel` | Parameterized queries in new read model |
| Monolithic batch uploads all observation types | Dedicated complaint-only batch |

---

## Business rules preserved

| Rule | Implementation |
|------|----------------|
| Only referred patients | `RhieReferralScope::existsReferral('ep.client_id')` |
| Patient must be on HIE | `upid_patients.status = 2` + live GET Client Registry |
| Visit must be uploaded | `ve.rhie_status = 1` in SQL + live GET visit on HIE |
| Transfer must be uploaded | `te.rhie_status = 1` in SQL (referred workflow gate) |
| Valid complaint text | Join `plaintes.plainte`, exclude empty/N/A |
| Valid UPID format | Standard UPID regex, exclude `UP%` |
| No duplicate uploads | Only `rhie_status = 2` rows selected; 409 handled via GET verify |
| Status update only on HIE success | `ComplaintObservationUploadModel::markUploaded()` after confirmed success |

---

## SQL reviewed (executed against real database)

### Selection query (pending uploads)

```sql
SELECT ep.encount_id, ep.client_id, ep.source_id,
       up.upid AS patient_upid,
       ve.encount_id AS visit_encount_id,
       te.encount_id AS transfer_encount_id,
       pl.plainte AS complaint_text
FROM encounter_patients ep
INNER JOIN encounter_main ve
    ON ve.client_id = ep.client_id AND ve.date = ep.date
   AND ve.type = 'VISIT_ENCOUNTER' AND ve.rhie_status = 1
INNER JOIN encounter_main te
    ON te.client_id = ep.client_id AND te.date = ep.date
   AND te.type = 'E_TRANSFER' AND te.rhie_status = 1
INNER JOIN upid_patients up
    ON up.patient_id = ep.client_id AND up.status = 2
INNER JOIN vital_sign vs ON vs.vital_sign_id = ep.source_id
INNER JOIN plaintes pl ON pl.id = vs.value
WHERE ep.type = 'complaint'
  AND ep.rhie_status = 2
  AND EXISTS (SELECT 1 FROM referral r WHERE r.client_id = ep.client_id AND r.deleted = 0)
  AND TRIM(pl.plainte) != '';
```

### Database audit results (2026-07-01)

| Metric | Count |
|--------|------:|
| Total `complaint` rows | 77 |
| Uploaded to HIE (`rhie_status = 1`) | **77** |
| Pending eligible | **0** |
| Excluded — missing uploaded visit | 0 |
| Excluded — missing uploaded transfer | 0 |
| Excluded — patient not registered | 0 |
| Excluded — empty complaint text | 0 |
| Duplicate UUIDs | 0 |

---

## Payload example (first live upload)

Observation UUID: `c25f4b8d-c8cd-4acf-8fb7-a0ee4bf43661`  
Visit UUID: `0bfde977-5945-4f6e-a98b-c5e5d10d7df0`  
Patient UPID: `260502-0198-9494`

```json
{
  "resourceType": "Observation",
  "id": "c25f4b8d-c8cd-4acf-8fb7-a0ee4bf43661",
  "status": "final",
  "category": [{
    "coding": [{
      "system": "http://terminology.hl7.org/CodeSystem/observation-category",
      "code": "survey",
      "display": "Survey"
    }]
  }],
  "code": {
    "coding": [{
      "system": "http://loinc.org",
      "code": "33747-0",
      "display": "Chief Complaints"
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
  "valueString": "ALGIE DENTAIRE",
  "effectiveDateTime": "2026-06-28T13:03:29+02:00"
}
```

### Swagger field mapping

| Swagger field | Value | Match |
|---------------|-------|:-----:|
| `resourceType` | `Observation` | ✓ |
| `id` | UUID from `encounter_patients.encount_id` | ✓ |
| `status` | `final` | ✓ |
| `category.coding[0].code` | `survey` | ✓ |
| `code.coding[0].system` | `http://loinc.org` | ✓ |
| `code.coding[0].code` | `33747-0` | ✓ |
| `subject.reference` | `Patient/{upid}` | ✓ |
| `encounter.reference` | `Encounter/{visit_uuid}` | ✓ |
| `performer[0].reference` | `Practitioner/{id}` | ✓ |
| `valueString` | `plaintes.plainte` text | ✓ |
| `effectiveDateTime` | ISO 8601 from `vital_sign.created_at` | ✓ |

---

## Real HIE behaviour vs Swagger

| Aspect | Swagger | Real HIE behaviour | Action |
|--------|---------|-------------------|--------|
| POST response body | Returns `ObservationConsultation` | Full Observation JSON returned with HTTP 201 | Accept body or GET verify |
| `meta.tag` | Optional | HIE adds `OPD` program tag | Do not send — HIE adds it |
| `encounter.reference` | `Encounter/{uuid}` | Visit UUID accepted | Use visit UUID (complaint recorded at HC) |
| Endpoint | `/Observation/consultation` | Confirmed working | Dedicated method, not generic `/Observation` |
| Duplicate upload | — | HTTP 409 possible | GET verify → mark uploaded if already on HIE |
| `valueString` | Cannot be N/A | Non-empty French complaint text accepted | Reject empty/N/A at build time |
| `effectiveDateTime` | date-time | Local offset `+02:00` accepted | Use `date('c')` from source timestamp |

---

## Validation results

### Dry-run payload validation

```bash
php rhie-local/scripts/phase5_validate_complaints.php --samples=5
```

| Check | Result |
|-------|--------|
| Samples tested | 5 |
| All payloads valid | **Yes** |

### Live validation (controlled rollout)

```bash
php rhie-local/scripts/phase5_live_validation.php --limit=1
php rhie-local/scripts/phase5_live_validation.php --limit=5
php rhie-local/scripts/phase5_live_validation.php --limit=10
```

| Stage | Attempted | Successful | Failed |
|-------|----------:|-----------:|-------:|
| `--limit=1` | 1 | 1 | 0 |
| `--limit=5` | 5 | 5 | 0 |
| `--limit=10` | 10 | 10 | 0 |

Reports: `logs/phase5_live_validation_20260701_094505.json`, `_094525.json`, `_094546.json`

Each successful upload verified:

- HTTP 201
- GET reconciliation (`found_on_hie: true`)
- `encounter_patients.rhie_status` → 1
- RhieLogger entry in `complaint_observation_live.jsonl`

### Bulk rollout (remaining 61)

```bash
php rhie-local/batches/upload_complaint_observations_batch.php
```

| Result | Count |
|--------|------:|
| Success | 61 |
| Failed | 0 |
| Skipped | 0 |

Log entries: 77 total (`complaint_observation.jsonl` + `complaint_observation_live.jsonl`)

### Final reconciliation

| Check | Result |
|-------|--------|
| Total complaints | 77 |
| Uploaded (`rhie_status = 1`) | **77** |
| Pending | **0** |
| Dashboard `observations.complaint.uploaded` | **77** |

---

## Logging

Channels (via `RhieLogger`):

| Channel | Usage |
|---------|-------|
| `complaint_observation` | Batch uploads |
| `complaint_observation_live` | Live validation script |

Each upload log captures:

- Observation UUID, visit UUID, transfer UUID, patient UPID, source_id
- Request JSON, response JSON, HTTP status
- Processing time, operation outcome
- `status_before`, `status_after`, `status_change`

---

## Operations dashboard

Phase 3.5 dashboard already tracks complaints via `DashboardMetricsModel`. No redesign — metrics auto-update from database:

| Section | Complaint data |
|---------|----------------|
| Overview cards | `observations.complaint.uploaded / pending / errors` |
| Pipeline | `complaint` stage |
| Charts / timeline | Log reader includes `complaint_observation*` channels |
| Resource table | Filterable by encounter type |
| Error center | Failed upload events from logs |

Verified 2026-07-01: `observations.complaint.uploaded = 77`, `pending = 0`.

---

## Usage

```bash
# Dry-run (no HTTP)
php rhie-local/batches/upload_complaint_observations_batch.php --dry-run --limit=5

# Controlled live validation
php rhie-local/scripts/phase5_live_validation.php --limit=1

# Full batch
php rhie-local/batches/upload_complaint_observations_batch.php

# DB + payload audit only
php rhie-local/scripts/phase5_validate_complaints.php --samples=5
```

---

## Remaining risks

| Risk | Mitigation |
|------|------------|
| Hardcoded practitioner `MS-PRAC-0025-001` | Same pattern as Phase 3/4; facility-specific mapping deferred |
| `encounter.reference` uses visit not transfer | Validated on dev HIE; monitor if production requires transfer UUID |
| One complaint per UPID in generation (Phase 1) | 77 rows match 77 referred visit-days in scope |
| `vital_id=9` also staged as vital_sign | Phase 6 must handle deduplication |
| NCD complaints (`plainte_ncds`) not in scope | Separate type — future phase if required |
| Source `vital_sign.rhie_status` not updated on upload | `encounter_patients.rhie_status` is authoritative for upload tracking |

---

## Lessons learned

1. **Dedicated endpoint matters** — Consultation observations require `POST /shr/Observation/consultation`, not generic `/Observation`.
2. **Broken read API masked failures** — Legacy batch silently skipped complaints because `get_complaint_encounter_api.php` had no DB connection.
3. **Reject invalid values early** — Swagger "cannot be N/A" rule enforced at build time, not with fallback strings.
4. **Transfer gate without transfer reference** — Requiring uploaded transfer locally while referencing visit UUID in payload matches the referral workflow.
5. **Reuse Phase 3/4 patterns** — Success-only DB updates, GET reconciliation, and RhieLogger scaled cleanly to observations.

---

## Success criteria

| Criterion | Status |
|-----------|--------|
| Payload matches Swagger | ✅ |
| Payload matches real HIE behaviour | ✅ |
| SQL validated | ✅ |
| Live upload succeeds | ✅ (77/77) |
| Bulk rollout succeeds | ✅ |
| Dashboard updated | ✅ |
| Logging complete | ✅ (77 log entries) |
| Database updates only after confirmed success | ✅ |
| Documentation complete | ✅ |

**Phase 6 (Vital Signs) must not begin until Phase 5 is approved and tagged.**
