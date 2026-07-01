# Phase 2 — Patient Registry Rebuild

**Status:** Complete (validation passed, no HIE uploads performed)  
**Authority:** `docs/swagger.yaml` — POST `/Patient` on Client Registry server  
**Date:** 2026-07-01

---

## Objective

Rebuild the Patient Registry upload pipeline so every request is Swagger-compliant while preserving Medisoft business rules (referred patients only, status update only after confirmed HIE success).

The legacy `ClientRegistryController` was **not patched** — it was replaced by a new stack.

---

## Swagger sections referenced

| Section | Usage |
|---------|--------|
| `servers[1]` | `http://192.243.24.138:5001/clientregistry` (configured via `config/hie.php` → `https://devhie.moh.gov.rw:5000`) |
| `security` / `components.securitySchemes.basicAuth` | HTTP Basic Authentication |
| `paths./Patient.post` | POST create patient, `application/fhir+json` |
| `components.schemas.Patient` | Required fields, enums, UPID pattern |
| `responses.Unauthorized` / `BadRequest` | Error handling reference |

### Endpoint (exact)

```
POST {base_url}/clientregistry/Patient
Content-Type: application/fhir+json
Accept: application/fhir+json
Authorization: Basic {username}:{password}
```

Success: HTTP **201** (or **200**) with `resourceType: Patient` body.

---

## Files created / replaced

| File | Role |
|------|------|
| `controllers/UploadPatientController.php` | Orchestrator: DB → build → validate → HTTP → status |
| `models/GetPatientModel.php` | Read model — **INNER JOIN referral**, selection audit |
| `models/PatientRegistryModel.php` | Write model — status updates only |
| `lib/RhieHieClient.php` | HTTP client (Basic auth, timing, SSL config) |
| `lib/RhieOperationOutcome.php` | Parse OperationOutcome / error bodies |
| `lib/RhiePatientPayloadBuilder.php` | FHIR Patient builder from DB row |
| `lib/RhiePatientValidator.php` | Pre-upload Swagger validation |
| `config/hie_client.php` | Client Registry endpoint config |
| `batches/client_registry_batch.php` | Batch runner (`--dry-run` supported) |
| `scripts/phase2_validate_patients.php` | Payload + DB audit (no upload) |
| `api/client_registry.php` | API entry → `UploadPatientController` |
| `api/view_upid_data.php` | Read-only patient row via `GetPatientModel` |

### Deprecated (do not use)

| File | Replacement |
|------|-------------|
| `controllers/ClientRegistryController.php` | `UploadPatientController` |
| `models/ClientRegistryModel.php` | `GetPatientModel` + `PatientRegistryModel` |

---

## Business rules preserved

| Rule | Implementation |
|------|----------------|
| Only referred patients uploaded | `RhieReferralScope::joinReferral()` — **INNER JOIN referral** in all `GetPatientModel` queries |
| Non-referred patients excluded | 5,572 of 6,242 UPIDs excluded (no referral row) |
| Temporary UP% UPIDs excluded | `upid NOT LIKE 'UP%'` |
| Valid NID required | `document_number IS NOT NULL AND NOT LIKE 'TP-%'` |
| Valid birth date required | `patients.age REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$'` |
| Valid UPID format | `upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'` (Swagger `id` pattern) |
| Status update only on HIE success | `PatientRegistryModel::markUploaded()` called only after HTTP 200/201 + valid Patient response |
| Local validation failures | Status **unchanged**; logged via `RhieLogger` |

---

## Legacy implementation defects (corrected)

| Issue | Old code | Phase 2 fix |
|-------|----------|-------------|
| `deceasedBoolean` | Always `true` | `false` for living patients |
| Name mapping | `given` ← family_name, `family` ← given_name (**swapped**) | `given` ← `given_name`, `family` ← `family_name` |
| Data fetch | HTTP self-call to hardcoded localhost | Direct `GetPatientModel` from DB |
| Pre-HIE status update | Set status=3 on local fetch failure | No DB change on build/validation failure |
| Extension | Empty `stdClass()` object | Omitted (optional in Swagger) |
| Empty identifier slots | NIN/PASSPORT with empty values | Only populated identifiers included |
| Phone | `"+25" . phone` (invalid prefix) | Rwanda mobile `+2507XXXXXXXX` or omitted |
| Error parsing | Raw response only | `RhieOperationOutcome` for 400/401/403/404/409/422/500 |
| Logging | Ad-hoc JSON echo | Structured `RhieLogger` JSON-lines |

---

## Upload flow

```
Database (GetPatientModel, INNER JOIN referral)
    ↓
Patient Payload (RhiePatientPayloadBuilder)
    ↓
Swagger Validation (RhiePatientValidator)
    ↓
HTTP Request (RhieHieClient::postPatient)   ← skipped in --dry-run
    ↓
HIE Response
    ↓
Response Validation (Patient resourceType + id match)
    ↓
Database Status Update (only on success → status 2)
```

---

## Database validation (gisenyi_198)

Executed via `scripts/phase2_validate_patients.php`:

| Metric | Count |
|--------|------:|
| Source (`upid_patients` total) | 6,242 |
| Selected (upload-eligible, referred) | 662 |
| Excluded | 5,580 |

### Exclusion breakdown

| Reason | Category | Count |
|--------|----------|------:|
| No referral row (non-referred patient) | **Business Rule** | 5,572 |
| Invalid UPID format (`^\d{6}-\d{4}-\d{4}`) | **Data Quality** | 7 |
| Invalid birth date (`patients.age`) | **Data Quality** | 2 |

No **Software Bug** exclusions identified — eligible rows produce valid payloads.

---

## Payload validation (5 real samples)

Command:

```bash
php rhie-local/scripts/phase2_validate_patients.php --samples=5
```

**Result:** `all_payloads_valid: true` (exit code 0)

### Example payload (UPID `260603-0198-9114`, patient 4474)

```json
{
  "resourceType": "Patient",
  "id": "260603-0198-9114",
  "identifier": [
    { "system": "UPI", "value": "260603-0198-9114" },
    { "system": "NID", "value": "1197370043492041" }
  ],
  "active": true,
  "name": [{ "family": "Mukangamike", "given": ["Therese"] }],
  "gender": "female",
  "birthDate": "1973-04-01",
  "telecom": [{ "system": "phone", "value": "+250783236815", "use": "mobile" }],
  "address": [{
    "type": "physical",
    "country": "Rwanda",
    "state": "West",
    "district": "Rubavu",
    "line": "Rubavu, Kanama, Kanama",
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

### Field mapping

| Swagger field | Medisoft source |
|---------------|-----------------|
| `id` | `upid_patients.upid` (must equal UPI identifier) |
| `identifier[UPI]` | `upid_patients.upid` |
| `identifier[NID]` | `upid_patients.document_number` |
| `name.family` | `patients.family_name` |
| `name.given[]` | `patients.given_name` |
| `gender` | `patients.sex` (1→male, 2→female) |
| `birthDate` | `patients.age` (YYYY-MM-DD) |
| `telecom` | `patients.tel` (normalized +2507XXXXXXXX) |
| `address.state` | `provinces.province` |
| `address.district` | `districts_client.district` |
| `address.line` | `{district}, {sector}, {cell}` |
| `maritalStatus` | `patients.marital_status` (0–3 → S/M/W/D) |

---

## Logging

Channel: `rhie-local/logs/patient_registry.jsonl` (via `RhieLogger`)

Each upload records:

- Patient UPID and patient_id
- Endpoint, HTTP method, headers (no password)
- Request JSON, response JSON
- HTTP status, processing time
- OperationOutcome summary (on errors)
- Database status change (or `none` on dry-run / pre-upload failure)

---

## Error handling

| HTTP | Handling |
|------|----------|
| 400 | Parse OperationOutcome; mark status=3; log |
| 401 / 403 | Auth failure; mark status=3; log |
| 404 | Not expected on POST; mark status=3; log |
| 409 | Conflict (duplicate patient); mark status=3; log |
| 422 | Validation rejected by HIE; mark status=3; log |
| 500+ | Server error; mark status=3; log |
| Transport error | curl error logged; mark status=3 |

Local build/validation failures: **no status change**, error logged at `info` level.

---

## Test evidence

| Test | Command | Result |
|------|---------|--------|
| Payload validation (5 samples) | `php rhie-local/scripts/phase2_validate_patients.php --samples=5` | ✅ All valid |
| Batch dry-run (15 clients) | `php rhie-local/batches/client_registry_batch.php --dry-run` | ✅ Payloads built + validated, no HTTP, no DB change |
| HIE live upload | Not run | Per instruction |

---

## Remaining risks

| Risk | Mitigation |
|------|------------|
| 7 referred UPIDs with malformed format | Excluded by SQL; fix source data or re-issue UPIDs |
| 2 referred patients with invalid DOB | Excluded by SQL; fix `patients.age` |
| NID vs DOB cross-validation at HIE | HIE may reject on POST; logged as OperationOutcome, status=3 |
| `config/hie.php` production flag | Verify credentials before live upload |
| SSL verification disabled | Required for dev cert; enable in production if CA available |
| Phase 3 encounter uploads depend on status=2 | Run client registry batch (live) before encounter upload phase |

---

## Success criteria

| Criterion | Status |
|-----------|--------|
| Patient payload matches swagger.yaml | ✅ |
| SQL selects correct referred patients | ✅ (662 eligible) |
| Payload validation passes (5+ samples) | ✅ |
| Logging complete (RhieLogger) | ✅ |
| Status updates only after HIE success | ✅ |
| Documentation complete | ✅ |
| HIE upload performed | ⏸ Not run (awaiting explicit instruction) |

**Phase 2 validation: GO.** Phase 3 (encounter uploads) should not begin until live Patient Registry upload is approved and executed.
