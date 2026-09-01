# RHIE Transfer Workflow Update — Deployment Guide

**Author:** La Paix  
**Date:** 2026-09-01  
**Scope:** `transfert/`, `rhie-local/`, database migration

This guide is for updating **site servers** (facility PCs / XAMPP deployments) with the RHIE transfer workflow changes: nested `transfer-details` extensions, transport capture, and referral feedback support.

---

## Summary of changes

| Area | What changed |
|------|----------------|
| **Referral form** | RHIE Transfer Type, Transport Type, Ambulance source/provider fields |
| **Database** | New columns on `referral`; new `referral_feedback` table |
| **FHIR payload** | `transfer-details` nested extension with `transfer-type`, `transport`, optional `referral-feedback` |
| **Code maps** | RHIE enums: `NORMAL_TRANSFER`, `REFERRAL`, `COUNTER_REFERRAL`, transport/outcome codes |

---

## Pre-deployment checklist

- [ ] Backup facility MySQL database
- [ ] Note current git commit / file backup of `transfert/` and `rhie-local/`
- [ ] Confirm RHIE endpoint still accepts `FULL_E_TRANSFER` at `/shr/Encounter/transfer`
- [ ] Schedule during low clinical traffic (migration is quick; form adds required fields)

---

## Step 1 — Deploy code files

Copy or `git pull` these paths to the site server:

```
db/migrations/2026_09_01_referral_rhie_transfer_fields.sql
transfert/referral.php
transfert/js/referral.js
transfert/controllers/ReferralController.php
transfert/models/ReferralModel.php
transfert/models/ReferralFeedbackModel.php          (new)
transfert/api/save_referral_feedback.php            (new)
rhie-local/config/full_transfer.php
rhie-local/lib/RhieTransferCodeMaps.php             (new)
rhie-local/lib/RhieFullTransferFormatter.php
rhie-local/lib/RhieFullTransferPayloadBuilder.php
rhie-local/models/GetFullTransferEncounterModel.php
rhie-local/scripts/audit_full_transfer_business_values.php
docs/RHIE_TRANSFER_WORKFLOW.md                      (this file)
```

---

## Step 2 — Run database migration

**On each facility database** (phpMyAdmin or mysql CLI):

```bash
mysql -u root -p your_facility_db < db/migrations/2026_09_01_referral_rhie_transfer_fields.sql
```

Or paste the SQL file contents into phpMyAdmin → SQL tab.

### What the migration adds

**`referral` table columns:**

| Column | Values |
|--------|--------|
| `rhie_transfer_type` | 1=Normal Transfer, 2=Referral (default), 3=Counter Referral |
| `transport_type` | 1=Ambulance, 2=Private vehicle, 3=Facility vehicle, 4=Air ambulance, 5=Other |
| `ambulance_source` | 1=Own, 2=Borrowed facility, 3=Private provider |
| `provider_facility_id` | FK → `reference_hospital.id` |
| `private_provider_name` | Text |
| `provider_phone` | Text |
| `parent_referral_id` | Links counter-referral to original referral |

**New table:** `referral_feedback` — outcome, treatment, recommendations (used for counter-referral / referral feedback in FHIR).

### Backfill (automatic in migration)

- Existing referrals → `rhie_transfer_type = 2` (Referral)
- Rows with `ambulance_call_time` → `transport_type = 1` (Ambulance), `ambulance_source = 1` (Own)
- Others → `transport_type = 2` (Private vehicle)

---

## Step 3 — Verify migration

```sql
SHOW COLUMNS FROM referral LIKE 'rhie_transfer_type';
SHOW COLUMNS FROM referral LIKE 'transport_type';
SHOW TABLES LIKE 'referral_feedback';
```

Expected: all three succeed.

---

## Step 4 — Smoke test referral form

1. Open a patient visit with complaint + diagnosis completed.
2. Open **Referral** modal.
3. Confirm new fields appear:
   - RHIE Transfer Type (default: Referral)
   - Transport Type (required)
   - Ambulance Source (when transport = Ambulance)
   - Provider facility / private provider fields (conditional)
4. Save a test referral (non-production patient if possible).
5. Confirm no JSON error on save.

---

## Step 5 — Verify FHIR payload shape

On the server (from project root):

```bash
php rhie-local/scripts/audit_full_transfer_business_values.php
```

Look for in output:

- `"transfer_details_present": true`
- `"transport_in_details": true`
- `"transfer-type"` code `REFERRAL` or `NORMAL_TRANSFER` (not `emergency`)

### Example nested structure (abbreviated)

```json
{
  "url": "http://example.org/fhir/StructureDefinition/transfer-details",
  "extension": [
    {
      "url": "transfer-type",
      "valueCodeableConcept": {
        "coding": [{ "code": "REFERRAL", "display": "Referral" }]
      }
    },
    {
      "url": "transport",
      "extension": [
        {
          "url": "transport-type",
          "valueCodeableConcept": {
            "coding": [{ "code": "AMBULANCE", "display": "Ambulance" }]
          }
        },
        {
          "url": "ambulance-source",
          "valueCodeableConcept": {
            "coding": [{ "code": "OWN", "display": "Facility-owned ambulance" }]
          }
        }
      ]
    }
  ]
}
```

---

## Step 6 — Re-upload pending transfers (optional)

After deployment, pending `FULL_E_TRANSFER` rows will use the new payload on next batch run:

```bash
php rhie-local/batches/upload_full_transfer_encounters_batch.php
```

Or wait for scheduled batch / manual upload from RHIE Command Center (`tools/`).

**Note:** Encounters already uploaded to HIE are not automatically re-sent. Only new saves or pending rows pick up the new structure.

---

## Referral feedback API (receiving facility / counter-referral)

UI for feedback is not yet in the main workflow screen. Use the API or direct SQL until a UI is added.

**POST** `transfert/api/save_referral_feedback.php`

| Field | Required | Values |
|-------|----------|--------|
| `referral_id` | Yes | Original outbound referral ID |
| `outcome` | Yes | 1=Stabilized, 2=Cured, 3=Died, 4=Escaped, 5=Follow up, 6=Referred higher level |
| `final_diagnosis` | No | Text |
| `treatment_given` | No | Text |
| `recommendation` | No | Text (counter-referral recommendations) |
| `admission_date` | No | Datetime |
| `discharge_date` | No | Datetime |

When feedback exists, the next `FULL_E_TRANSFER` upload includes `referral-feedback.outcome` inside `transfer-details`.

---

## Field mapping reference

### UI → Database → FHIR

| Form field | DB column | FHIR path |
|------------|-----------|-----------|
| RHIE Transfer Type | `referral.rhie_transfer_type` | `transfer-details.transfer-type` |
| Transport Type | `referral.transport_type` | `transfer-details.transport.transport-type` |
| Ambulance Source | `referral.ambulance_source` | `transfer-details.transport.ambulance-source` |
| Provider Facility | `referral.provider_facility_id` | `transfer-details.transport.provider-facility` |
| Private Provider Name | `referral.private_provider_name` | `transfer-details.transport.private-provider-name` |
| Provider Phone | `referral.provider_phone` | `transfer-details.transport.provider-phone` |
| Referral Type (Emergency/…) | `referral.referral_type` | `Encounter.class` only (unchanged) |
| Ambulance Call Time | `referral.ambulance_call_time` | Top-level `ambulance-call-time` extension |
| Departure Time | `referral.departure_time` | Top-level `departure-time` extension |

### Outcome codes (`referral_feedback.outcome`)

| DB | RHIE code | Display |
|----|-----------|---------|
| 1 | STABILIZED | Stabilized |
| 2 | CURED | Cured |
| 3 | DIED | Died |
| 4 | ESCAPED | Escaped |
| 5 | FOLLOW_UP | To be followed up |
| 6 | REFERRED_HIGHER_LEVEL | Referred to higher-level facility |

---

## Counter-referral (Facility B → A) — partial support

Implemented in this release:

- DB: `parent_referral_id`, `rhie_transfer_type = 3`, `referral_feedback` table
- Payload: `transfer-flow-type = transfer-in` when `rhie_transfer_type = 3`
- Payload: `transfer-type = COUNTER_REFERRAL`

**Not yet in UI:** dedicated counter-referral form at receiving facility. Use SQL/API to set `rhie_transfer_type = 3` and save feedback until UI is built.

---

## Rollback

1. Restore previous code from backup/git.
2. DB rollback (optional — columns are additive):

```sql
-- Only if you must remove new columns (data loss)
ALTER TABLE referral
  DROP COLUMN rhie_transfer_type,
  DROP COLUMN transport_type,
  DROP COLUMN ambulance_source,
  DROP COLUMN provider_facility_id,
  DROP COLUMN private_provider_name,
  DROP COLUMN provider_phone,
  DROP COLUMN parent_referral_id;

DROP TABLE IF EXISTS referral_feedback;
```

---

## Troubleshooting

| Symptom | Cause | Fix |
|---------|-------|-----|
| Referral save SQL error | Migration not run | Run Step 2 migration |
| Transport type required error | New validation | Select transport on form |
| Audit shows no `transfer-details` | Old code still deployed | Redeploy `rhie-local/lib/*` |
| Payload missing ambulance-source | Transport ≠ Ambulance or source not set | Fill ambulance fields when transport = Ambulance |
| `getReferral` SQL error | Missing columns | Run migration |

---

## Files changed (developer reference)

| File | Role |
|------|------|
| `rhie-local/lib/RhieTransferCodeMaps.php` | RHIE enum maps + `transfer-details` builder |
| `rhie-local/lib/RhieFullTransferPayloadBuilder.php` | Emits nested `transfer-details` |
| `rhie-local/models/GetFullTransferEncounterModel.php` | Reads new referral columns + feedback |
| `transfert/referral.php` + `js/referral.js` | Clinician data capture |
| `transfert/models/ReferralModel.php` | Persists new fields (graceful if columns missing) |

---

## Confirm with RHIE

Extension URLs currently use `http://example.org/fhir/...` (same as existing eBuzima payloads). Confirm with RHIE team if production StructureDefinition URLs differ before go-live.
