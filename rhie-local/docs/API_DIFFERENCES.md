# API Differences — HIE Behaviour vs Swagger

**Document version:** v1.0.0  
**HIE environment tested:** `devhie.moh.gov.rw:5000`  
**Swagger authority:** `rhie-local/docs/swagger.yaml`

This document records **every real HIE behaviour** discovered during Phases 1–9 that differs from or extends the Swagger specification. The upload pipeline was built to handle these differences.

---

## Summary table

| # | Behaviour | Resources affected | Pipeline handling |
|---|-----------|-------------------|-------------------|
| 1 | HTTP 201 with empty body | Patient, Encounter, Observation, Condition, ServiceRequest, MedicationRequest | GET verify after POST |
| 2 | HTTP 409 on duplicate POST | All resources | GET verify → mark uploaded |
| 3 | Location header assigns different ID | MedicationAdministration | Parse Location; GET with HIE id |
| 4 | Visit UUID as encounter reference | Observation, Condition, ServiceRequest, MedicationRequest | Reference visit, not transfer |
| 5 | Transfer required locally, not in payload | Phases 5–9 | SQL gate on transfer rhie_status |
| 6 | Numeric Location IDs accepted | Encounter (transfer) | `Location/198`, `Location/1` |
| 7 | Client-provided UUID accepted | Most resources | Use encount_id from DB |
| 8 | Client-provided UUID ignored | MedicationAdministration (sometimes) | Location header fallback |
| 9 | Full JSON body returned | Most resources (when not empty) | Validate response id |
| 10 | OperationOutcome on error | All resources | Parsed by RhieOperationOutcome |
| 11 | Full-transfer type display is TRANSFER_ENCOUNTER | Encounter/full-transfer (eBuzima) | Validator accepts `TRANSFER_ENCOUNTER` (swagger enum), not internal label `FULL_E_TRANSFER` |
| 12 | serviceType may be display-only | Encounter/full-transfer (eBuzima) | No `code` required when `display` present |
| 13 | diagnosis.condition may be display-only | Encounter/full-transfer (eBuzima) | `reference` optional when `display` present |
| 14 | dischargeDisposition under hospitalization | Encounter/full-transfer (eBuzima) | Accepted at root or `hospitalization.dischargeDisposition` |

---

## 1. HTTP 201 with empty body

### Swagger says

Responses include the created resource:

```yaml
'201':
  content:
    application/fhir+json:
      schema:
        $ref: '#/components/schemas/MedicationRequest'
```

### HIE actually does

Often returns:

```
HTTP/1.1 201 Created
Content-Length: 0
Content-Type: application/octet-stream
```

No JSON body.

### Resources confirmed

| Resource | Empty body observed |
|----------|:-------------------:|
| Patient (Client Registry) | ✅ |
| Encounter (visit) | ✅ |
| Encounter (transfer) | ✅ |
| Observation (complaint) | Sometimes |
| Observation (vital-signs) | Sometimes |
| Condition | Sometimes |
| ServiceRequest/lab | Sometimes |
| Observation/lab-results | Sometimes |
| MedicationRequest | Sometimes |
| MedicationAdministration | ✅ (common) |

### Pipeline handling

```php
// All Phase N controllers
if (HTTP 201 && empty body) {
    GET /shr/{Resource}/{sent-id}
    if (200 && valid resource) → success
}
```

---

## 2. HTTP 409 conflict

### Swagger says

Not always documented for POST endpoints.

### HIE actually does

Returns HTTP 409 when resource with same id already exists.

### Pipeline handling

```php
if (HTTP 409) {
    GET /shr/{Resource}/{id}
    if (exists) → mark uploaded (success)
}
```

Observed in Phases 2–9. Zero 409s during patient bulk (all new), common on retry scenarios.

---

## 3. Location header ID assignment

### Swagger says

Optional `id` in request body; response may echo created resource.

### HIE actually does (MedicationAdministration)

```
POST /shr/MedicationAdministration
Body id: 16bb0032-2442-4694-e220-d0fa70f23780

Response:
HTTP 201 Created
Content-Length: 0
Location: https://devhie.moh.gov.rw:5000/shr/MedicationAdministration/41aab8fc-3a4b-4657-80d3-777d1c1b47c7
```

GET with sent id → **404**  
GET with Location id → **200**

### Pipeline handling

`UploadMedicationController::resolveVerifyId()` parses Location header on empty 201 responses.

**Phase 9 only** — not observed for other resources.

---

## 4. Encounter reference uses visit UUID

### Swagger says

```yaml
encounter:
  reference: '^Encounter/.+'
```

Does not specify visit vs transfer.

### HIE actually accepts

`Encounter/{visit_encount_id}` — the **visit** encounter UUID, not the transfer encounter UUID.

### Pipeline handling

All Phases 5–9 reference `visit_encount_id` in payload. Transfer encounter must be uploaded locally (`te.rhie_status = 1`) but is not the encounter reference in FHIR JSON.

---

## 5. Transfer gate without transfer reference

### Business rule (discovered)

Referral workflow requires transfer encounter uploaded before clinical resources, but FHIR payload references visit.

### Pipeline handling

SQL INNER JOIN on `encounter_main` where `type = 'E_TRANSFER' AND rhie_status = 1`.

---

## 6. Location ID format

### Swagger says

```yaml
pattern: '^Location/.+'
```

### HIE actually accepts

Numeric FOSAID values: `Location/198`, `Location/1`

Not UUIDs. Legacy hardcoded Location UUIDs were incorrect.

---

## 7. Patient Client Registry empty body

### Observed (Phase 2)

POST `/clientregistry/Patient` returns HTTP 201 with empty body. GET by UPID identifier returns Patient resource.

### Pipeline handling

`UploadPatientController` — GET verify after empty 201.

---

## 8. Medication workflow requires both resources

### Swagger defines

Both `MedicationRequest` and `MedicationAdministration` as separate POST endpoints.

### Legacy incorrectly assumed

Injections → MedicationAdministration only.

### HIE actually requires

MedicationAdministration must reference MedicationRequest:

```yaml
request:
  reference: MedicationRequest/{id}
supportingInformation:
  - reference: MedicationRequest/{id}
```

### Pipeline handling (Phase 9)

All medications → MedicationRequest first. Injections → additional MedicationAdministration.

---

## 9. ServiceRequest category structure

### Swagger schema

`category` is an object (CodeableConcept), not array.

### Legacy incorrectly used

Array wrapper for category.

### Phase 8 fix

Single object per swagger schema.

---

## 10. Lab coding systems differ per resource

### Swagger

| Resource | Coding system |
|----------|---------------|
| ServiceRequest/lab | SNOMED CT |
| Observation/lab-results | LOINC |

### Legacy incorrectly used

LOINC on ServiceRequest, `'unknown'` codes.

### Phase 8 fix

Separate mappers per resource type.

---

## 11. DiagnosticReport not in swagger

### Legacy may have assumed

DiagnosticReport for lab results.

### Swagger actually defines

`Observation/lab-results` only. No DiagnosticReport endpoint.

---

## 12. MedicationDispense in swagger but not staged

### Swagger defines

`POST /shr/MedicationDispense`

### Medisoft does not stage

Dispense events. Phase 9 skips MedicationDispense.

---

## 13. OperationOutcome format

### HIE returns

Standard FHIR OperationOutcome on 400/422 errors:

```json
{
  "resourceType": "OperationOutcome",
  "issue": [{
    "severity": "error",
    "code": "processing",
    "diagnostics": "..."
  }]
}
```

### Pipeline handling

`RhieOperationOutcome::parse()` extracts summary for logging and error messages.

---

## 14. GET reconciliation required

### Not explicit in swagger POST responses

Swagger documents GET endpoints but does not state that POST may return empty body.

### Discovered requirement

Production-safe upload **requires** GET verification before marking local status uploaded. Implemented in all Phase N controllers.

---

## 15. SSL/TLS

### Not a swagger difference

`verify_ssl => false` was required for dev HIE certificate chain. Production HIE may have valid certificates — enable verification.

---

## Testing evidence

| Phase | Log / doc reference |
|-------|---------------------|
| 2 | `PHASE2_BULK_COMPLETION.md` — empty 201 on Patient |
| 3–4 | `PHASE3_BULK_COMPLETION.md`, `PHASE4.md` — empty Encounter body |
| 5–7 | Phase docs — GET verify pattern |
| 8 | `PHASE8.md` — ServiceRequest + Observation |
| 9 | `PHASE9.md` — Location header on MedicationAdministration |

Regression spot-check (2026-07-01): GET 200 for all 9 resource types on dev HIE.

---

## Implications for future development

1. **Never trust POST response body alone** — always GET verify
2. **Never assume client id equals HIE id** — check Location header
3. **Never skip parent resources** — HIE validates references
4. **Always map terminology** — raw DB codes are rejected
5. **Swagger is necessary but not sufficient** — this document supplements swagger for production behaviour
