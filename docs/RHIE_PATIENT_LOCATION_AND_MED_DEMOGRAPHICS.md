# RHIE payload updates — Patient location & MedicationRequest demographics

**Author:** La Paix  
**Date:** 2026-08-26  
**Scope:** `rhie-local/`

## What was implemented

### 1. Patient location structure (Client Registry / Patient resource)

RHIE requested FHIR `Patient.address` with:

- `country` (e.g. Rwanda)
- `district` (district name)
- `line` as an **array** of labeled strings:
  - `province: …`
  - `sector: …`
  - `cell: …`
  - `village: …`
- optional `city` / `state` (province name)

**Files changed**

| File | Change |
|------|--------|
| `models/GetPatientModel.php` | Select `province`, `sector`, `cell`, `village`; LEFT JOIN `villages` |
| `lib/RhiePatientPayloadBuilder.php` | Build labeled `address.line[]` |
| `lib/RhiePatientValidator.php` | Validate `line` as non-empty string array |

### 2. MedicationRequest patient-demographics extension

RHIE requested:

```json
{
  "url": "https://example.rw/fhir/StructureDefinition/patient-demographics",
  "valueCodeableConcept": {
    "coding": [
      { "code": "gender", "display": "female" },
      { "code": "dob", "display": "1995-04-12" },
      { "code": "phone", "display": "+250788123456" }
    ]
  }
}
```

**Files changed**

| File | Change |
|------|--------|
| `models/GetMedicationModel.php` | Select `patient_gender`, `patient_dob`, `patient_phone` from `patients` |
| `lib/RhieMedicationRequestPayloadBuilder.php` | Add demographics extension next to location extension |
| `lib/RhieMedicationRequestValidator.php` | Require demographics extension; gender + dob mandatory |

## Data sources (already in Medisoft)

- Province / district / sector / cell / village — existing location tables
- Gender — `patients.sex`
- DOB — `patients.age` (stores `YYYY-MM-DD`)
- Phone — `patients.tel`

No new DB columns were required.

## Notes

- Village uses `LEFT JOIN` so patients without a village still upload; village line is omitted when empty.
- Phone is normalized to `+250…` when possible; otherwise original value is kept.
- Extension URL matches RHIE sample (`https://example.rw/...`). Confirm with RHIE if production URL differs.
