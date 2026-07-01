# Phase 3 — Visit Encounter Rebuild

**Status:** ✅ Complete (Swagger validation passed, bulk rollout finished, all 78 visits on HIE)  
**Tag:** `phase3-visit-stable`  
**Bulk completion:** See `PHASE3_BULK_COMPLETION.md`

---

## Objective

Rebuild the Visit Encounter upload pipeline against the official Swagger specification. The legacy `UploadVisitEncounterController` was **replaced**, not patched. Every upload verifies the patient exists on the HIE Client Registry before POST.

---

## Swagger sections referenced

| Section | Usage |
|---------|--------|
| `servers[0]` | `{base}/shr` — Shared Health Registry |
| `security` / `components.securitySchemes.basicAuth` | HTTP Basic Authentication |
| `paths./Encounter.post` | Create visit encounter |
| `paths./Encounter/{id}.get` | GET reconciliation after create |
| `components.schemas.EncounterVisit` | Required fields, enums, reference patterns |

### Endpoint (exact)

```
POST {base_url}/shr/Encounter
Content-Type: application/fhir+json
Accept: application/fhir+json
Authorization: Basic {username}:{password}
```

GET verification:

```
GET {base_url}/shr/Encounter/{uuid}
```

Configured via `config/hie.php` → `https://devhie.moh.gov.rw:5000`.

---

## Files created / replaced

| File | Role |
|------|------|
| `controllers/UploadVisitEncounterController.php` | Orchestrator: DB → patient HIE check → build → validate → HTTP → status |
| `models/GetVisitEncounterModel.php` | Read model — referred patients, `upid_patients.status = 2`, pending visits |
| `models/VisitEncounterUploadModel.php` | Write model — `encounter_main.rhie_status` update on success only |
| `lib/RhieVisitEncounterPayloadBuilder.php` | FHIR EncounterVisit builder from DB row |
| `lib/RhieVisitEncounterValidator.php` | Pre-upload Swagger validation |
| `lib/RhieHieClient.php` | Added `postVisitEncounter()`, `getEncounterById()` |
| `config/hie_client.php` | Added `visit_encounter` endpoint config |
| `batches/upload_visit_encounters_batch.php` | Batch runner (`--limit=N`, `--dry-run`) |
| `scripts/phase3_validate_visits.php` | Payload + DB audit (no upload) |
| `scripts/phase3_live_validation.php` | Controlled live upload + JSON report |
| `api/upload_visit_encounter_api.php` | API entry → Phase 3 controller |

### Modified (integration only)

| File | Change |
|------|--------|
| `services/RealtimeTransferService.php` | Visit upload uses Phase 3 stack; E_TRANSFER/TRANSFER deferred to Phase 4 |

### Unchanged (reference / other phases)

| File | Notes |
|------|-------|
| `models/GetEncounterModel.php` | Read API for all encounter types — not modified |
| `models/UploadEncounterModel.php` | Legacy HTTP self-call model — used by other batches until their phases |
| `batches/upload_consult_encounters_batch.php` | Still uses legacy controller signature — **Phase 4+** |
| `batches/upload_visit_ref_encounters_batch.php` | E_TRANSFER batch — **Phase 4** |

### Legacy defects removed

| Legacy issue | Phase 3 fix |
|--------------|-------------|
| Status updated before HTTP response checked | `markUploaded()` only after HTTP 201 + valid Encounter (or 409 + GET verify) |
| HTTP self-call to localhost API | Direct `RhieHieClient` to HIE |
| Wrong `type.coding` display values | `VISIT_ENCOUNTER` enum per swagger |
| `subject.identifier` with UPID code | `subject.reference`: `Patient/{upid}` |
| Unrequired `meta.tag`, `serviceType` in payload | Omitted — only swagger required fields sent |

---

## Business rules preserved

| Rule | Implementation |
|------|----------------|
| Only referred patients | `RhieReferralScope::existsReferral('em.client_id')` in all selection queries |
| Patient must be on HIE | `upid_patients.status = 2` + live GET Client Registry before upload |
| Valid UPID format | `upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'`, exclude `UP%` |
| Status update only on HIE success | `VisitEncounterUploadModel::markUploaded()` after confirmed success |
| No status change on validation/network/auth failures | Early return without write model call |
| Duplicate referral rows | `EXISTS` subquery instead of `INNER JOIN referral` (prevents duplicate batch rows) |

---

## SQL reviewed (executed against real database)

### Selection query (pending uploads)

```sql
SELECT em.encount_id, em.client_id, em.date, up.upid, up.status AS upid_status
FROM encounter_main em
INNER JOIN upid_patients up
    ON up.patient_id = em.client_id AND up.status = 2
INNER JOIN clientts c
    ON c.client_id = em.client_id AND c.date = em.date AND c.deleted = 0
WHERE em.type = 'VISIT_ENCOUNTER'
  AND em.rhie_status = 2
  AND EXISTS (
      SELECT 1 FROM referral r
      WHERE r.client_id = em.client_id AND r.deleted = 0
  )
  AND up.upid NOT LIKE 'UP%'
  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$';
```

### Database audit results (2026-07-01)

| Metric | Count |
|--------|------:|
| Total `VISIT_ENCOUNTER` rows | 78 |
| Eligible pending (referred + patient registered) | 77 → 62 after live validation |
| Excluded — patient not registered (`status != 2`) | 0 |
| Excluded — non-referred | 0 |
| Uploaded to HIE (`rhie_status = 1`) after Phase 3 validation | 16 |

### UUID / parent relationships

- Each visit row has a unique UUID in `encounter_main.encount_id` (validated by Phase 1).
- Visit encounters are root encounters (no `partOf` — that applies to consultation/transfer types in later phases).
- Child encounters (consultation, vitals, etc.) reference visit UUID via `encounter_patients.parent_encount_id` — unchanged from Phase 1.

---

## Payload example (first live upload)

```json
{
  "resourceType": "Encounter",
  "id": "0bfde977-5945-4f6e-a98b-c5e5d10d7df0",
  "status": "finished",
  "class": {
    "system": "http://terminology.hl7.org/CodeSystem/v3-ActCode",
    "code": "AMB",
    "display": "Ambulatory"
  },
  "type": [{ "coding": [{ "display": "VISIT_ENCOUNTER" }] }],
  "subject": {
    "reference": "Patient/260502-0198-9494",
    "display": "Vestine Nyirampakaniye"
  },
  "participant": [{
    "individual": {
      "reference": "Practitioner/MS-PRAC-0025-001",
      "display": "TUYIHIMBAZE Richard"
    }
  }],
  "period": { "start": "2026-06-28T13:28:54+02:00" },
  "location": [{
    "location": {
      "reference": "Location/198",
      "display": "GISENYI"
    }
  }]
}
```

### Swagger field mapping

| Swagger field | Value | Match |
|---------------|-------|:-----:|
| `resourceType` | `Encounter` | ✓ |
| `id` | UUID from `encounter_main.encount_id` | ✓ |
| `status` | `finished` | ✓ |
| `class.code` | `AMB` | ✓ |
| `type.coding[0].display` | `VISIT_ENCOUNTER` | ✓ |
| `subject.reference` | `Patient/{upid}` | ✓ |
| `participant[0].individual.reference` | `Practitioner/{id}` | ✓ |
| `period.start` | ISO 8601 from `clientts.time` or visit date | ✓ |
| `location[0].location.reference` | `Location/{fosaid}` | ✓ |

---

## Validation results

### Dry-run payload validation

```bash
php rhie-local/scripts/phase3_validate_visits.php --samples=5
```

| Check | Result |
|-------|--------|
| Samples tested | 5 |
| All payloads valid | **Yes** |
| All patients `upid_status = 2` | **Yes** |
| Duplicate rows in selection | **Fixed** (EXISTS vs JOIN) |

### Controlled live HIE validation

| Run | Command | Attempted | Successful | Failed |
|-----|---------|----------:|-----------:|-------:|
| 1 | `--limit=1` | 1 | 1 | 0 |
| 2 | `--limit=5` | 5 | 5 | 0 |
| 3 | `--limit=10` | 10 | 10 | 0 |
| **Total** | | **16** | **16** | **0** |

Reports:

- `rhie-local/logs/phase3_live_validation_20260701_085701.json` (limit=1)
- `rhie-local/logs/phase3_live_validation_20260701_090012.json` (limit=5)
- `rhie-local/logs/phase3_live_validation_20260701_090100.json` (limit=10)

### Per-upload verification

| Check | Result |
|-------|--------|
| HTTP status | 201 Created |
| Response body | Valid `Encounter` resource (HIE adds `meta.tag` OPD) |
| GET reconciliation | `found_on_hie: true` for all 16 uploads |
| DB `status_before` | 2 (pending) |
| DB `status_after` | 1 (uploaded) only on success |
| Authentication failures | 0 |
| Network failures | 0 |
| Validation failures (no upload attempted) | 0 |

---

## Logging

All uploads logged via `RhieLogger` channel `visit_encounter` / `visit_encounter_live`:

- Encounter UUID
- Patient UPID
- Endpoint + HTTP method
- Request JSON
- Response JSON
- HTTP status
- Processing time (`processing_ms`, `total_ms`)
- Database status before/after

Log directory: `rhie-local/logs/`

---

## Usage

```bash
# Validate payloads only (no HIE upload)
php rhie-local/scripts/phase3_validate_visits.php --samples=5

# Controlled live upload
php rhie-local/scripts/phase3_live_validation.php --limit=1
php rhie-local/scripts/phase3_live_validation.php --limit=5
php rhie-local/scripts/phase3_live_validation.php --limit=10

# Batch upload (use --limit during rollout)
php rhie-local/batches/upload_visit_encounters_batch.php --limit=10
php rhie-local/batches/upload_visit_encounters_batch.php --dry-run --limit=5
```

---

## Remaining risks

| Risk | Mitigation / next step |
|------|------------------------|
| **62 visits still pending** | ✅ Completed — see `PHASE3_BULK_COMPLETION.md` |
| **Practitioner ID hardcoded** | `MS-PRAC-0025-001` — verify against facility HIE practitioner registry |
| **E_TRANSFER / TRANSFER_ENCOUNTER** | Deferred to Phase 4; `RealtimeTransferService` uploads visit only |
| **Consult/referral batches** | `upload_consult_encounters_batch.php`, `upload_visit_ref_encounters_batch.php` need Phase 4 rebuild |
| **1 visit without eligible patient** | 78 total visits vs 77 eligible — investigate single row edge case before bulk |
| **Patient Registry frozen** | Do not modify Phase 2 code unless critical defect |

---

## Success criteria checklist

| Criterion | Status |
|-----------|:------:|
| Visit Encounter payload matches swagger.yaml | ✓ |
| SQL validated against real database | ✓ |
| Live HIE validation succeeds (`--limit=1/5/10`) | ✓ |
| Database status updates only after confirmed success | ✓ |
| Documentation complete | ✓ |

**Phase 4 must not begin until Phase 3 bulk rollout is approved and completed.**
