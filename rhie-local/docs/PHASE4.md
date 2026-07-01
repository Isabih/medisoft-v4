# Phase 4 — Transfer Encounter Rebuild

**Status:** ✅ Complete (Swagger validation passed, live rollout finished, all 78 transfers on HIE)  
**Date:** 2026-07-01

---

## Objective

Rebuild the Transfer Encounter upload pipeline against the official Swagger specification. The legacy `upload_visit_ref_encounters_batch.php` / `UploadEncounterController::buildReferralEncounter()` path was **replaced**, not patched. Every upload verifies the patient exists on the HIE Client Registry and the parent Visit Encounter exists on HIE before POST.

---

## Swagger sections referenced

| Section | Usage |
|---------|--------|
| `servers[0]` | `{base}/shr` — Shared Health Registry |
| `security` / `components.securitySchemes.basicAuth` | HTTP Basic Authentication |
| `paths./Encounter/transfer.post` | Create transfer encounter |
| `paths./Encounter/{id}.get` | GET reconciliation after create |
| `components.schemas.EncounterTransfer` | Required fields, enums, reference patterns (extends `EncounterVisit`) |

### Endpoint (exact)

```
POST {base_url}/shr/Encounter/transfer
Content-Type: application/fhir+json
Accept: application/fhir+json
Authorization: Basic {username}:{password}
```

GET verification:

```
GET {base_url}/shr/Encounter/{uuid}
```

Configured via `config/hie_client.php` → `https://devhie.moh.gov.rw:5000`.

---

## Architecture

```
Database (GetTransferEncounterModel)
    ↓
Patient HIE check (GET Client Registry)
    ↓
Parent Visit HIE check (GET /shr/Encounter/{visit_uuid})
    ↓
Payload Builder (RhieTransferEncounterPayloadBuilder)
    ↓
Validator (RhieTransferEncounterValidator)
    ↓
HTTP POST /shr/Encounter/transfer (RhieHieClient)
    ↓
GET reconciliation (empty body or 409 duplicate)
    ↓
Status update (TransferEncounterUploadModel::markUploaded) — success only
    ↓
RhieLogger (transfer_encounter / transfer_encounter_live)
```

### Dependency chain (every row)

```
Patient (upid_patients.status = 2)
    ↓
Uploaded Visit Encounter (VISIT_ENCOUNTER, rhie_status = 1)
    ↓
Valid Referral (referral.deleted = 0)
    ↓
Pending Transfer (E_TRANSFER, rhie_status = 2)
```

---

## Files created / replaced

| File | Role |
|------|------|
| `controllers/UploadTransferEncounterController.php` | Orchestrator: DB → patient HIE → visit HIE → build → validate → HTTP → status |
| `models/GetTransferEncounterModel.php` | Read model — referred patients, uploaded visit, pending E_TRANSFER |
| `models/TransferEncounterUploadModel.php` | Write model — `encounter_main.rhie_status` update on success only |
| `lib/RhieTransferEncounterPayloadBuilder.php` | FHIR EncounterTransfer builder from DB row |
| `lib/RhieTransferEncounterValidator.php` | Pre-upload Swagger validation |
| `lib/RhieHieClient.php` | Added `postTransferEncounter()` → `POST /shr/Encounter/transfer` |
| `config/hie_client.php` | Added `transfer_encounter` endpoint config |
| `batches/upload_transfer_encounters_batch.php` | Batch runner (`--limit=N`, `--dry-run`) |
| `scripts/phase4_validate_transfers.php` | Payload + DB audit (no upload) |
| `scripts/phase4_live_validation.php` | Controlled live upload + JSON report |

### Modified (integration only)

| File | Change |
|------|--------|
| `services/RealtimeTransferService.php` | Transfer upload uses Phase 4 stack after visit upload |
| `batches/upload_visit_ref_encounters_batch.php` | Delegates to Phase 4 batch (deprecated wrapper) |
| `lib/DashboardLogReader.php` | Added transfer log channels |

### Unchanged (frozen phases)

| File | Notes |
|------|-------|
| `controllers/UploadVisitEncounterController.php` | Phase 3 — not modified |
| `controllers/UploadPatientController.php` | Phase 2 — not modified |
| `models/GetEncounterModel.php` | Legacy read API — reference only |

---

## Legacy defects removed

Reviewed (reference only — not copied):

| Legacy issue | Phase 4 fix |
|--------------|-------------|
| `upload_visit_ref_encounters_batch.php` called broken `UploadVisitEncounterController($model, $creds)` with wrong upload API | Dedicated `UploadTransferEncounterController` with correct constructor |
| Wrong endpoint `POST /shr/Encounter` instead of `/shr/Encounter/transfer` | `RhieHieClient::postTransferEncounter()` |
| Wrong `class.code` (`EMER` instead of `AMB`) | `class.code = AMB` per swagger |
| Hardcoded Location UUIDs for destination | `reference_hospital.id` as `Location/{id}` |
| `subject.identifier` with UPID code block | `subject.reference`: `Patient/{upid}` |
| Excessive custom extensions in payload | Omitted — only swagger required fields sent |
| Status updated before HTTP response checked | `markUploaded()` only after HTTP 201 + GET verify (or 409 + GET verify) |
| HTTP self-call to localhost API | Direct `RhieHieClient` to HIE |
| Duplicate batch rows from multiple referrals per client | `MAX(id)` referral pick per client in SQL |

---

## Business rules preserved

| Rule | Implementation |
|------|----------------|
| Only referred patients | `RhieReferralScope::existsReferral('et.client_id')` in all selection queries |
| Patient must be on HIE | `upid_patients.status = 2` + live GET Client Registry before upload |
| Parent visit must be uploaded | `ve.rhie_status = 1` in SQL + live GET parent encounter before upload |
| Valid UPID format | `upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'`, exclude `UP%` |
| No duplicate uploads | Only `rhie_status = 2` (pending) rows selected; 409 handled via GET verify |
| Status update only on HIE success | `TransferEncounterUploadModel::markUploaded()` after confirmed success |
| No status change on validation/network/auth failures | Early return without write model call |

---

## SQL reviewed (executed against real database)

### Selection query (pending uploads)

```sql
SELECT et.encount_id, et.client_id, ve.encount_id AS parent_visit_id,
       up.upid AS patient_upid, r.id AS referral_id,
       ad.fosaid AS origin_location_id, CAST(rh.id AS CHAR) AS destination_location_id
FROM encounter_main et
INNER JOIN encounter_main ve
    ON ve.client_id = et.client_id AND ve.date = et.date
   AND ve.type = 'VISIT_ENCOUNTER' AND ve.rhie_status = 1
INNER JOIN upid_patients up
    ON up.patient_id = et.client_id AND up.status = 2
INNER JOIN (
    SELECT client_id, MAX(id) AS referral_id
    FROM referral WHERE deleted = 0 GROUP BY client_id
) rpick ON rpick.client_id = et.client_id
INNER JOIN referral r ON r.id = rpick.referral_id
INNER JOIN reference_hospital rh ON rh.id = r.reference_hospital_id
WHERE et.type = 'E_TRANSFER'
  AND et.rhie_status = 2
  AND EXISTS (SELECT 1 FROM referral r2 WHERE r2.client_id = et.client_id AND r2.deleted = 0)
  AND up.upid NOT LIKE 'UP%'
  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$';
```

### Database audit results (2026-07-01)

| Metric | Count |
|--------|------:|
| Total `E_TRANSFER` rows | 78 |
| Uploaded to HIE (`rhie_status = 1`) | **78** |
| Pending eligible | **0** |
| Excluded — missing uploaded visit | 0 |
| Excluded — patient not registered | 0 |
| Excluded — non-referred | 0 |
| Duplicate UUIDs | 0 |

---

## Payload example (first live upload)

Transfer UUID: `10a67b5a-eb24-4b4b-a01c-24e49d5d25dc`  
Parent visit: `0bfde977-5945-4f6e-a98b-c5e5d10d7df0`  
Patient UPID: `260502-0198-9494`

```json
{
  "resourceType": "Encounter",
  "id": "10a67b5a-eb24-4b4b-a01c-24e49d5d25dc",
  "status": "finished",
  "class": {
    "system": "http://terminology.hl7.org/CodeSystem/v3-ActCode",
    "code": "AMB",
    "display": "Ambulatory"
  },
  "type": [{ "coding": [{ "display": "TRANSFER_ENCOUNTER" }] }],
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
      "reference": "Location/1",
      "display": "GISENYI DH"
    }
  }],
  "partOf": {
    "reference": "Encounter/0bfde977-5945-4f6e-a98b-c5e5d10d7df0"
  },
  "hospitalization": {
    "origin": {
      "reference": "Location/198",
      "display": "GISENYI"
    },
    "destination": {
      "reference": "Location/1",
      "display": "GISENYI DH"
    }
  }
}
```

### Swagger field mapping

| Swagger field | Value | Match |
|---------------|-------|:-----:|
| `resourceType` | `Encounter` | ✓ |
| `id` | UUID from `encounter_main.encount_id` | ✓ |
| `status` | `finished` | ✓ |
| `class.code` | `AMB` | ✓ |
| `type.coding[0].display` | `TRANSFER_ENCOUNTER` | ✓ |
| `subject.reference` | `Patient/{upid}` | ✓ |
| `participant[0].individual.reference` | `Practitioner/{id}` | ✓ |
| `period.start` | ISO 8601 from `clientts.time` or visit date | ✓ |
| `location[0].location.reference` | `Location/{reference_hospital.id}` | ✓ |
| `partOf.reference` | `Encounter/{parent_visit_uuid}` | ✓ |
| `hospitalization.origin.reference` | `Location/{fosaid}` (origin HC) | ✓ |
| `hospitalization.destination.reference` | `Location/{reference_hospital.id}` | ✓ |

---

## Real HIE behaviour vs Swagger

| Aspect | Swagger | Real HIE behaviour | Action |
|--------|---------|-------------------|--------|
| POST response body | Returns `EncounterTransfer` schema | Sometimes **empty body** with HTTP 201; sometimes full Encounter JSON | GET reconciliation required when body empty |
| POST response body | — | First transfer returned full Encounter + `meta.tag` (`OPD`) added by HIE | Do not send `meta` — HIE adds it |
| `serviceProvider` | Not in EncounterTransfer required list | Not sent | Omitted (correct) |
| `class.code` | `AMB` enum | Accepted | Use `AMB` (legacy used `EMER` — rejected pattern) |
| Location IDs | Pattern `^Location/.+` | Accepts numeric IDs (`Location/198`, `Location/1`) | Use `fosaid` for origin, `reference_hospital.id` for destination |
| Endpoint | `/Encounter/transfer` | Confirmed working at `/shr/Encounter/transfer` | Dedicated method, not generic `/Encounter` POST |
| Duplicate upload | — | HTTP 409 possible | GET verify → mark uploaded if already on HIE |
| Authentication | Basic auth | Basic auth via OpenHIM gateway | Unchanged from Phase 2/3 |

---

## Validation results

### Dry-run payload validation

```bash
php rhie-local/scripts/phase4_validate_transfers.php --samples=5
```

| Check | Result |
|-------|--------|
| Samples tested | 5 |
| All payloads valid | **Yes** |
| DB audit — missing visit | 0 |
| DB audit — missing patient | 0 |
| DB audit — non-referred | 0 |

### Live validation (controlled rollout)

```bash
php rhie-local/scripts/phase4_live_validation.php --limit=1
php rhie-local/scripts/phase4_live_validation.php --limit=5
php rhie-local/scripts/phase4_live_validation.php --limit=10
```

| Stage | Attempted | Successful | Failed |
|-------|----------:|-----------:|-------:|
| `--limit=1` | 1 | 1 | 0 |
| `--limit=5` | 5 | 5 | 0 |
| `--limit=10` | 10 | 10 | 0 |

Reports: `logs/phase4_live_validation_20260701_093143.json`, `_093212.json`, `_093222.json`

Each successful upload verified:

- HTTP 201
- GET reconciliation (`found_on_hie: true`)
- `encounter_main.rhie_status` → 1
- RhieLogger entry in `transfer_encounter_live.jsonl`

### Bulk rollout (remaining 62)

```bash
php rhie-local/batches/upload_transfer_encounters_batch.php
```

| Result | Count |
|--------|------:|
| Success | 62 |
| Failed | 0 |
| Skipped | 0 |

Log entries: 78 total (`transfer_encounter.jsonl` + `transfer_encounter_live.jsonl`)

### Final reconciliation

| Check | Result |
|-------|--------|
| Total E_TRANSFER | 78 |
| Uploaded (`rhie_status = 1`) | **78** |
| Pending | **0** |
| Dashboard `transfer_encounters.uploaded` | **78** |

---

## Logging

Channels (via `RhieLogger`):

| Channel | Usage |
|---------|-------|
| `transfer_encounter` | Batch uploads |
| `transfer_encounter_live` | Live validation script |
| `transfer_encounter_realtime` | RealtimeTransferService after referral save |

Each upload log captures:

- Encounter UUID, parent visit UUID, patient UPID, referral ID
- Request JSON, response JSON, HTTP status
- Processing time, operation outcome
- `status_before`, `status_after`, `status_change`

---

## Operations dashboard

Phase 3.5 dashboard already tracks `E_TRANSFER` via `DashboardMetricsModel`. No redesign — metrics auto-update from database:

| Section | Transfer data |
|---------|---------------|
| Overview cards | `transfer_encounters.uploaded / pending / errors` |
| Pipeline | `transfers` stage |
| Queue | Realtime retry queue |
| Charts / timeline | Log reader includes `transfer_encounter*` channels |
| Resource table | Filterable by encounter type |
| Error center | Failed upload events from logs |
| Batch history | Batch runner output |
| Reconciliation | DB vs HIE status |

Verified 2026-07-01: `transfer_encounters.uploaded = 78`, `pending = 0`.

---

## Usage

```bash
# Dry-run (no HTTP)
php rhie-local/batches/upload_transfer_encounters_batch.php --dry-run --limit=5

# Controlled live validation
php rhie-local/scripts/phase4_live_validation.php --limit=1

# Full batch
php rhie-local/batches/upload_transfer_encounters_batch.php

# DB + payload audit only
php rhie-local/scripts/phase4_validate_transfers.php --samples=5
```

---

## Remaining risks

| Risk | Mitigation |
|------|------------|
| `reference_hospital.id` may not match HIE Location registry for all facilities | Validated for GISENYI DH (`Location/1`); monitor OperationOutcome on new facilities |
| Hardcoded practitioner `MS-PRAC-0025-001` | Same pattern as Phase 3 visits; facility-specific practitioner mapping deferred |
| Multiple referrals per client | `MAX(id)` picks latest; document if business requires specific referral |
| Realtime path depends on visit upload first | `RealtimeTransferService` enforces visit status = 1 before transfer |
| Empty vs body POST response inconsistency | Controller handles both via GET reconciliation |

---

## Lessons learned

1. **Dedicated endpoint matters** — Transfer encounters require `POST /shr/Encounter/transfer`, not the generic encounter POST used by legacy code.
2. **Parent visit must exist on HIE** — Local `rhie_status = 1` is necessary but not sufficient; live GET verification prevents orphan transfers.
3. **Location references** — Numeric `reference_hospital.id` works on dev HIE; legacy UUID hardcoding was unnecessary and wrong for this environment.
4. **Reuse Phase 3 patterns** — Success-only DB updates, GET reconciliation, and RhieLogger channels scaled cleanly to transfers.
5. **Swagger extends EncounterVisit** — Transfer adds `hospitalization` + `partOf` on top of visit schema; builder inherits same participant/period/location patterns.

---

## Success criteria

| Criterion | Status |
|-----------|--------|
| Payload matches Swagger | ✅ |
| Payload matches real HIE behaviour | ✅ |
| SQL validated | ✅ |
| Live upload succeeds | ✅ (78/78) |
| GET reconciliation succeeds | ✅ |
| Dashboard updated | ✅ |
| Logging complete | ✅ (78 log entries) |
| Database updates only after confirmed success | ✅ |
| Documentation complete | ✅ |

**Phase 5 (Complaint Observation) must not begin until Phase 4 is approved.**
