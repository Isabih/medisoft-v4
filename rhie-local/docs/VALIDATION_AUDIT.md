# RHIE Validator Audit Report

**Date:** 2026-07-21  
**Authority:** `docs/swagger.yaml`, official eBuzima payload, `docs/API_DIFFERENCES.md`  
**Official reference payload:** eBuzima FULL_E_TRANSFER (`type.coding[0].display = TRANSFER_ENCOUNTER`)

---

## Executive Summary

A complete audit of all 12 RHIE payload validators was performed. Several validators enforced **development assumptions** that contradicted the official Rwanda HIE / eBuzima implementation, causing valid payloads to fail before upload.

All validators were aligned to swagger structure and semantics. A shared helper (`RhieValidationHelpers.php`) was introduced for consistent rules across the pipeline.

**Result:** Official eBuzima full-transfer payload **PASSES**. Medisoft built payloads for Phases 4 and 10 **PASS**. No false validation failures remain for tested resources.

---

## Validators Reviewed

| # | Validator | Resource | Status |
|---|-----------|----------|--------|
| 1 | `RhiePatientValidator` | Patient (Client Registry) | Reviewed — aligned with swagger |
| 2 | `RhieVisitEncounterValidator` | Visit Encounter | **Fixed** — relaxed UPID format on subject |
| 3 | `RhieTransferEncounterValidator` | Transfer Encounter | **Fixed** — class code + type display |
| 4 | `RhieFullTransferValidator` | FULL_E_TRANSFER / composite transfer | **Fixed** — major realignment |
| 5 | `RhieComplaintObservationValidator` | Observation (consultation) | **Fixed** — value[x] + LOINC flexibility |
| 6 | `RhieVitalSignObservationValidator` | Observation (vital-signs) | **Fixed** — shared helpers |
| 7 | `RhieConditionValidator` | Condition (diagnosis) | **Fixed** — coding helper |
| 8 | `RhieLabServiceRequestValidator` | ServiceRequest/lab | **Fixed** — shared helpers |
| 9 | `RhieLabResultObservationValidator` | Observation/lab-results | **Fixed** — value[x] helper |
| 10 | `RhieMedicationRequestValidator` | MedicationRequest | **Fixed** — extension Location scan |
| 11 | `RhieMedicationAdministrationValidator` | MedicationAdministration | **Fixed** — extension Location scan |
| 12 | `RhieReferralSummaryValidator` | Observation (referral summary) | **Fixed** — value[x] helper |

---

## Incorrect Validation Rules Found

### 1. `RhieFullTransferValidator` — type display `FULL_E_TRANSFER` (CRITICAL)

| | |
|---|---|
| **Incorrect rule** | `type.coding[0].display must be FULL_E_TRANSFER` |
| **Why incorrect** | Internal Medisoft DB type label (`FULL_E_TRANSFER`) was applied to FHIR payload validation. Official eBuzima and swagger `EncounterTransfer` enum use `TRANSFER_ENCOUNTER`. |
| **Official reference** | eBuzima payload line 23: `"display": "TRANSFER_ENCOUNTER"`; swagger.yaml `EncounterTransfer.type.coding.display enum: [TRANSFER_ENCOUNTER]` |
| **Fix** | Accept `TRANSFER_ENCOUNTER` (primary) and `FULL_E_TRANSFER` (legacy alias). |

### 2. `RhieFullTransferValidator` — over-strict required fields

| | |
|---|---|
| **Incorrect rules** | Required `serviceType`, `reasonCode`, `diagnosis`, `extension`, `length`, `period.end`; required extension URL fragments; `class.code` limited to EMER/AMB only |
| **Why incorrect** | Swagger `EncounterTransfer` minimum is EncounterVisit fields + `hospitalization` + `partOf`. Extended fields are present in eBuzima but should be validated only when present. `period.end` is optional per swagger (only `start` required). |
| **Official reference** | swagger.yaml `EncounterVisit.period.required: [start]`; eBuzima payload structure |
| **Fix** | Align required set to swagger EncounterTransfer; validate extended fields conditionally. |

### 3. `RhieTransferEncounterValidator` — `class.code must be AMB`

| | |
|---|---|
| **Incorrect rule** | Hard-coded `class.code = AMB` only |
| **Why incorrect** | Official eBuzima full-transfer uses `EMER`. Swagger EncounterVisit ActCode enum accepts EMER, AMB, and others. Slim Phase 4 payloads use AMB but validator must not reject official EMER payloads. |
| **Official reference** | eBuzima payload line 16: `"code": "EMER"`; swagger ActCode enum |
| **Fix** | Accept all swagger ActCode values via `RhieValidationHelpers::ENCOUNTER_CLASS_CODES`. |

### 4. `RhieVisitEncounterValidator` — UPID format on subject reference

| | |
|---|---|
| **Incorrect rule** | `subject.reference Patient id must be valid UPID format` |
| **Why incorrect** | Swagger only requires `^Patient/.+` pattern on reference. UPID format is a Medisoft convention, not an HIE validation constraint on Encounter.subject. |
| **Official reference** | swagger.yaml EncounterVisit.subject.reference pattern |
| **Fix** | Removed UPID pattern check from Encounter validators (retained on Patient resource validator where swagger requires UPID id). |

### 5. `RhieFullTransferValidator` — diagnosis requires Condition reference

| | |
|---|---|
| **Incorrect assumption** | Implicit expectation of `condition.reference` |
| **Why incorrect** | Official eBuzima uses display-only diagnosis: `"condition": { "display": "Acute tonsillitis..." }` without `reference`. |
| **Official reference** | eBuzima payload lines 147–159 |
| **Fix** | `validateDiagnosisEntries()` accepts reference **or** display. |

### 6. `RhieFullTransferValidator` — serviceType code required

| | |
|---|---|
| **Incorrect assumption** | Expectation of `serviceType.coding[0].code` |
| **Why incorrect** | Official eBuzima has display-only serviceType: `"display": "General medical practice"` with no code. |
| **Official reference** | eBuzima payload lines 28–34 |
| **Fix** | `validateServiceType()` requires code **or** display. |

### 7. `RhieFullTransferValidator` — dischargeDisposition location

| | |
|---|---|
| **Incorrect assumption** | Top-level only (implicit) |
| **Why incorrect** | eBuzima places `dischargeDisposition` inside `hospitalization`, not at resource root. |
| **Official reference** | eBuzima payload lines 105–113 |
| **Fix** | Accept at root or `hospitalization.dischargeDisposition`. |

### 8. `RhieMedicationRequestValidator` / `RhieMedicationAdministrationValidator` — extension[0] Location

| | |
|---|---|
| **Incorrect rule** | `extension[0].valueReference.reference must match ^Location/.+` |
| **Why incorrect** | Extension order is not guaranteed by swagger; Location reference may appear in any extension entry. |
| **Official reference** | swagger MedicationRequest.extension array (unordered) |
| **Fix** | Scan all extensions via `findExtensionLocationReference()`. |

### 9. Observation validators — valueString-only check

| | |
|---|---|
| **Incorrect rule** | Complaint/referral summary required `valueString` specifically |
| **Why incorrect** | Swagger supports valueQuantity, valueInteger, valueCodeableConcept, valueTime, valueDateTime per ObservationVitalSigns. |
| **Official reference** | swagger.yaml ObservationVitalSigns value types (lines 431–437) |
| **Fix** | `hasObservationValue()` accepts any value[x] type; rejects N/A per swagger description. |

---

## Files Modified

| File | Change |
|------|--------|
| `lib/RhieValidationHelpers.php` | **New** — shared validation primitives |
| `lib/RhieFullTransferValidator.php` | Realigned to swagger + eBuzima |
| `lib/RhieTransferEncounterValidator.php` | ActCode enum; type display; dischargeDisposition |
| `lib/RhieVisitEncounterValidator.php` | Removed UPID on subject; shared helpers |
| `lib/RhieComplaintObservationValidator.php` | value[x] + LOINC helper |
| `lib/RhieVitalSignObservationValidator.php` | Shared helpers |
| `lib/RhieConditionValidator.php` | Shared coding helper |
| `lib/RhieLabServiceRequestValidator.php` | Shared helpers |
| `lib/RhieLabResultObservationValidator.php` | value[x] helper |
| `lib/RhieMedicationRequestValidator.php` | Extension Location scan |
| `lib/RhieMedicationAdministrationValidator.php` | Extension Location scan |
| `lib/RhieReferralSummaryValidator.php` | value[x] helper |
| `scripts/validation_audit.php` | **New** — official payload regression test |
| `docs/API_DIFFERENCES.md` | Added items 11–14 |

**Not modified:** Payload builders already emit `TRANSFER_ENCOUNTER` display (`RhieFullTransferPayloadBuilder.php`, `config/full_transfer.php`). DB type remains `FULL_E_TRANSFER` for local tracking — only FHIR validation was wrong.

---

## Validation Test Results

### Official eBuzima payload

```bash
php rhie-local/scripts/validation_audit.php
```

| Validator | Result |
|-----------|--------|
| `RhieFullTransferValidator` | ✅ PASS |
| `RhieTransferEncounterValidator` | ✅ PASS |

### Medisoft built payloads

| Script | Samples | Result |
|--------|--------:|--------|
| `phase2_validate_patients.php` | 0 eligible | ✅ PASS |
| `phase3_validate_visits.php` | 0 eligible | ✅ PASS |
| `phase4_validate_transfers.php` | 5 | ✅ PASS |
| `phase5_validate_complaints.php` | 0 eligible | ✅ PASS |
| `phase6_validate_vitals.php` | 0 eligible | ✅ PASS |
| `phase7_validate_diagnoses.php` | 0 eligible | ✅ PASS |
| `phase8_validate_laboratory.php` | 0 eligible | ✅ PASS |
| `phase9_validate_medications.php` | 0 eligible | ✅ PASS |
| `phase10_validate_full_transfers.php` | 5 | ✅ PASS (was FAIL before fix) |

---

## Design Principles Applied

1. **Swagger enums are authoritative** for type displays (`VISIT_ENCOUNTER`, `TRANSFER_ENCOUNTER`).
2. **Validate structure and semantics**, not exact display text (SNOMED/LOINC display strings vary).
3. **Optional fields validated only when present** — do not require eBuzima-extended fields on slim EncounterTransfer payloads.
4. **Reference patterns** use swagger regex (`^Patient/.+`, `^Encounter/.+`, etc.).
5. **Internal DB labels** (`FULL_E_TRANSFER`) must not leak into FHIR validation rules.

---

## Operational Notes

- Re-run audit after validator changes: `php rhie-local/scripts/validation_audit.php --official=/path/to/eTransfer.json`
- Pre-rollout aggregate validation (`phase10_aggregate_validation.php`) uses `RhieFullTransferValidator` — now consistent with upload payloads.
- Medisoft policy to omit empty optional extensions (no placeholders) remains in the **formatter/builder/auditor**, not in the structural validator.

---

## Success Criteria

| Criterion | Status |
|-----------|--------|
| All 12 validators reviewed | ✅ |
| Incorrect rules identified and documented | ✅ |
| Fixes applied | ✅ |
| Official eBuzima payload passes | ✅ |
| Medisoft Phase 4 + 10 payloads pass | ✅ |
| No false validation failures in tested resources | ✅ |
| Consistent rules via shared helpers | ✅ |

---

## Production Compatibility Audit (2026-07-21)

Follow-up audit validating **exact HIE-uploaded payloads** from RhieLogger logs against all validators.

**Result:** 11/11 PASS — see `docs/PRODUCTION_COMPATIBILITY_AUDIT.md`

```bash
php rhie-local/scripts/production_compatibility_audit.php
```
