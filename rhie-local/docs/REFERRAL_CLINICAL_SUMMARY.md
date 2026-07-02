# Referral Clinical Summary — Design & Implementation

**Status:** Implemented as additive upload (Transfer Encounter unchanged)  
**Endpoint:** `POST /shr/Observation/consultation`  
**Linkage:** `encounter.reference` → **Visit Encounter UUID** (`VISIT_ENCOUNTER.encount_id`)

---

## 1. Recommended FHIR resource

### Choice: **Observation (Consultation)** — `ObservationConsultation`

| Candidate | Swagger support | Verdict |
|-----------|-----------------|---------|
| **Observation/consultation** | Yes — `POST /Observation/consultation`, schema `ObservationConsultation` | **Selected** |
| Composition | Not in swagger | Rejected — no HIE endpoint |
| DocumentReference | Not in swagger | Rejected — no HIE endpoint |
| QuestionnaireResponse | Not in swagger | Rejected — no HIE endpoint |
| Basic | Not in swagger | Rejected — no HIE endpoint |

### Justification

1. **Rwanda HIE Swagger** documents consultation observations for *“chief complaints, survey data, etc.”* — referral logistics fit *survey/clinical narrative* data.
2. **Existing RHIE architecture** already uploads Complaint via the same endpoint (`RhieHieClient::postConsultationObservation()`).
3. **Visit Encounter linkage** is a first-class required field (`encounter.reference`) — matches the requirement to anchor at the consultation visit, not the transfer.
4. **Receiving hospital workflow** — hospitals already retrieve Observations via `GET /Observation/{id}` and `$list-observations?patient=`; a distinct LOINC code distinguishes referral summary from chief complaint.
5. **FHIR R4** — Observation with `category=survey` and `valueString` is standard for narrative clinical summaries when structured Composition is unavailable.

### Distinction from Complaint

| | Complaint | Referral Clinical Summary |
|---|-----------|---------------------------|
| LOINC | `33747-0` Chief Complaints | `11488-4` Consult note |
| `code.text` | — | `Referral Clinical Summary` |
| Staging type | `encounter_patients.type=complaint` | `encounter_patients.type=referral` |
| Transfer gate | Requires E_TRANSFER uploaded | **Visit only** — no transfer dependency |

---

## 2. SQL — fields retrieved (lean query)

**Model:** `GetReferralSummaryObservationModel`  
**Not used:** vitals, labs, treatments joins (uploaded as separate FHIR resources in Phases 5–9)

| Column | Used in payload |
|--------|-----------------|
| `ep.encount_id` | Observation `id` |
| `ve.encount_id` | `encounter.reference` (Visit) |
| `patient_upid`, `patient_name` | `subject` |
| `referral_reason_id` | Summary text |
| `referral_type` | Summary + transport inference |
| `referral_date`, `ambulance_call_time`, `departure_time`, `visit_time` | Summary + `effectiveDateTime` |
| `receiving_clinician_*` | Summary |
| `insurance_type`, `service_type` | Summary |
| `caregiver_name`, `caregiver_contact` | Summary + performer display |
| `destination_hospital`, `origin_facility_name` | Summary |

**Legacy API SQL** (`GetEncounterModel::getReferralEncounterData`) was slimmed: removed unused vitals/labs/treatments joins; retained referral fields for `get_referral_encounter_api.php`.

**Production Transfer SQL** (`GetTransferEncounterModel`) — **unchanged**.

---

## 3. Payload structure

```json
{
  "resourceType": "Observation",
  "id": "{encounter_patients.referral UUID}",
  "status": "final",
  "category": [{ "coding": [{ "system": "http://terminology.hl7.org/CodeSystem/observation-category", "code": "survey" }] }],
  "code": {
    "coding": [{ "system": "http://loinc.org", "code": "11488-4", "display": "Consult note" }],
    "text": "Referral Clinical Summary"
  },
  "subject": { "reference": "Patient/{UPID}", "display": "{name}" },
  "encounter": { "reference": "Encounter/{visit_encount_id}" },
  "performer": [{ "reference": "Practitioner/{id}", "display": "{caregiver}" }],
  "valueString": "Referral Reason: ...\nReferral Type: ...\n...",
  "effectiveDateTime": "{departure|ambulance|referral|visit time ISO8601}"
}
```

---

## 4. Relationship to Visit Encounter

```
Visit Encounter (VISIT_ENCOUNTER)
  ├── Complaint Observation        → encounter = Visit
  ├── Referral Clinical Summary    → encounter = Visit   ← NEW
  ├── Vital / Diagnosis / Lab / Med → encounter = Visit
  └── Transfer Encounter           → partOf = Visit (separate resource, unchanged)
```

The referral summary **never** references `E_TRANSFER`.

---

## 5. Upload workflow

```mermaid
flowchart TD
  A[generate_encounters_batch] --> B[encounter_patients type=referral staged]
  C[upload_visit_encounters_batch] --> D[VISIT_ENCOUNTER rhie_status=1]
  D --> E[upload_referral_summary_observations_batch]
  E --> F{Patient on HIE?}
  F -->|No| G[Skip]
  F -->|Yes| H{Visit on HIE?}
  H -->|No| G
  H -->|Yes| I[Build Observation/consultation]
  I --> J[POST /shr/Observation/consultation]
  J --> K[GET verify / Observation/id]
  K --> L[mark encounter_patients referral uploaded]
  L --> M[upload_transfer_encounters_batch UNCHANGED]
  M --> N[Complaint / Vitals / ... UNCHANGED]
```

**Sync pipeline order** (`config/services.php`):

1. patient_registry  
2. generate_encounters  
3. visit_encounter  
4. **referral_summary** ← new  
5. transfer_encounter  
6. complaint → medication  

---

## Files added

| File | Role |
|------|------|
| `lib/RhieReferralSummaryFormatter.php` | Narrative summary text |
| `lib/RhieReferralSummaryPayloadBuilder.php` | FHIR payload |
| `lib/RhieReferralSummaryValidator.php` | Swagger validation |
| `models/GetReferralSummaryObservationModel.php` | Lean read SQL |
| `models/ReferralSummaryObservationUploadModel.php` | Status update |
| `controllers/UploadReferralSummaryObservationController.php` | Upload orchestration |
| `batches/upload_referral_summary_observations_batch.php` | Batch entry point |

## Files NOT modified

- `RhieTransferEncounterPayloadBuilder.php`
- `GetTransferEncounterModel.php`
- `UploadTransferEncounterController.php`
- All Phase 2–9 upload controllers/builders

---

## Manual test

```bash
php rhie-local/batches/upload_referral_summary_observations_batch.php --dry-run --limit=1
php rhie-local/batches/upload_referral_summary_observations_batch.php --limit=5
```

Verify on HIE:

```http
GET /shr/Observation/{referral_encount_id}
```

Confirm `encounter.reference` = `Encounter/{visit_uuid}`.
