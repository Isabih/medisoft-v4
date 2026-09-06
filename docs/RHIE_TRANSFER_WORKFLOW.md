# RHIE Transfer Encounter — Implementation & Site Deployment Guide

**Author:** La Paix  
**Date:** 2026-09-02 (updated from 2026-09-01)  
**Scope:** `transfert/`, `rhie-local/`, database migrations  
**Reference:** HIE team Encounter transfer JSON (`example.rw` namespace, nested `transfer-details`)

---

## Sync status & Upload Manager (2026-09-06)

FULL_E_TRANSFER **creates** on HIE when the Encounter UUID is new, and **updates (PUT)** when the same id already exists. Local edits (transfer ID collect, referral feedback) mark the row dirty (`rhie_needs_resync`) so it is resent.

**Migration:**

```bash
mysql -u root -p your_facility_db < db/migrations/2026_09_06_rhie_transfer_sync_tracking.sql
```

**Manager UI:** `rhie-local/upload-manager.php` (also **HIE UPLOADS** on Applications).

- Cards: uploaded / pending / error / needs resync  
- Preview FHIR payload · upload one · reset for resync · verify on HIE  
- Service status · pause/resume · restart sync · run generate/upload now  

**Pipeline:** `master_batch.php` and the sync daemon both run `upload_full_transfer_encounters_batch.php` (required step).

---

## What this release delivers

Alignment with the **official HIE transfer Encounter sample**:

- Nested `http://example.rw/fhir/StructureDefinition/transfer-details`
- `valueCoding` on nested codings (`transfer-type`, `outcome`, `transport-type`, `ambulance-source`)
- Top-level extensions: `patient-phone`, `doctor-details`
- Encounter fields: `serviceProvider`, `participant` (ATND), UPI identifier, `diagnosis.rank`, FOSA id system
- Full data capture in UI + DB for transport, feedback, counter-referral

---

## Deployment order (site servers)

### 1. Backup

```bash
mysqldump -u root -p your_facility_db > backup_before_transfer_v2.sql
```

### 2. Run migrations (in order)

```bash
mysql -u root -p your_facility_db < db/migrations/2026_09_01_referral_rhie_transfer_fields.sql
mysql -u root -p your_facility_db < db/migrations/2026_09_02_referral_hie_transfer_v2.sql
mysql -u root -p your_facility_db < db/migrations/2026_09_02_users_rhie_profile.sql
mysql -u root -p your_facility_db < db/migrations/2026_09_02_referral_recorded_by.sql
```

All four scripts are **idempotent** — safe to re-run after a partial failure.

**Site note (strict MySQL):** Older `referral` rows often store `ambulance_call_time = '0000-00-00 00:00:00'`. Migration 1 now relaxes session `sql_mode` briefly, creates `referral_feedback` before data backfill, and converts zero datetimes to `NULL`. Migration 2 also creates `referral_feedback` if it is missing.

See also: **[User Management & RHIE Staff Profiles](./USER_RHIE_MANAGEMENT.md)** for the redesigned `usercontrolx.php` (nurse/doctor license, email, qualification).

### 3. Deploy code

Copy or `git pull` these paths:

```
db/migrations/
transfert/referral.php
transfert/js/referral.js
transfert/controllers/ReferralController.php
transfert/models/ReferralModel.php
transfert/models/ReferralFeedbackModel.php
transfert/api/save_referral_feedback.php
transfert/api/get_referral_for_feedback.php
rhie-local/config/full_transfer.php
rhie-local/lib/RhieTransferCodeMaps.php
rhie-local/lib/RhieTransferIdHelper.php
rhie-local/lib/RhieFullTransferPayloadBuilder.php
rhie-local/lib/RhieFullTransferFormatter.php
rhie-local/models/GetFullTransferEncounterModel.php
rhie-local/scripts/test_transfer_details_payload.php
rhie-local/scripts/audit_full_transfer_business_values.php
docs/RHIE_TRANSFER_WORKFLOW.md
docs/USER_RHIE_MANAGEMENT.md
usercontrolx.php
users/
db/migrations/2026_09_02_users_rhie_profile.sql
```

### 4. Verify

```bash
php rhie-local/scripts/test_transfer_details_payload.php
php rhie-local/scripts/audit_full_transfer_business_values.php
```

Expected test output: all checks `true` including `has_counter_referral`, `uses_valueCoding`.

---

## Database schema

### `referral` (v1 + v2 columns)

| Column | Purpose |
|--------|---------|
| `rhie_transfer_type` | 1=Normal, 2=Referral, 3=Counter Referral |
| `transport_type` | 1–5 AMBULANCE … OTHER |
| `ambulance_source` | 1=Own, 2=Borrowed, 3=Private |
| `provider_facility_id` | Borrowed ambulance facility |
| `private_provider_name` | Private ambulance company |
| `provider_phone` | Transport provider phone |
| `parent_referral_id` | Counter-referral link to original referral |
| `transfer_id` | Business id e.g. `TRF-2026-000045` (auto on save) |
| `qr_code` | `TRF:…\|PATIENT:UPID` (auto on save) |
| `transport_required` | 1 when ambulance/air/facility vehicle |
| `ambulance_id` | Optional fleet id |
| `vehicle_registration` | Plate number |
| `transport_comments` | Free text |
| `recorded_by` | Logged-in user id at save time (RHIE transfer author / doctor-details) |

### `referral` — logged-in provider on transfer

When a referral is saved, the system stores:

- **`recorded_by`** — `$_SESSION['user_id']` (who clicked Save)
- **`caregiver_id`** — referring provider (defaults to logged-in user if left empty)

The RHIE payload **`doctor-details`** extension and Encounter **`participant`** use the logged-in user profile first (`recorded_by`), merged with the selected caregiver when fields are missing (license, phone, qualification, specialty).

Staff RHIE fields live on **`users`**. Manage them in **User Control** (`usercontrolx.php`) or via **Update Phone Number** on the referral form. The referral modal shows a live **RHIE provider profile** preview for the selected provider and notes when the logged-in user is recorded as transfer author.

### `referral_feedback`

| Column | FHIR path |
|--------|-----------|
| `final_diagnosis` | `referral-feedback.final-diagnosis-comment` |
| `treatment_given` | `referral-feedback.treatment-given.description` (required summary) |
| `outcome` | `referral-feedback.outcome` |
| `comments` | `referral-feedback.comments` |
| `recommendation` | `counter-referral.recommendation` |
| `follow_up_date` | `counter-referral.follow-up-date` |
| `referred_back_facility_id` | `counter-referral.referred-back-to` |

### `referral_feedback_treatment`

Line items under `referral-feedback.treatment-given.treatment`:

| `treatment_type` | RHIE code |
|------------------|-----------|
| 1 | MEDICATION |
| 2 | PROCEDURE |
| 3 | OTHER |

### `users` (doctor-details)

| Column | Extension |
|--------|-----------|
| `license_number` | `doctor-details.license-number` |
| `qualification_code` | `doctor-details.qualification` (e.g. MD) |
| `specialty_code` | `doctor-details.specialty` (e.g. NEUROLOGY) |
| `contact` | Phone for doctor-details / caregiver contact |
| `email` | Staff email (administrative) |
| `gender` | Staff gender (`M` / `F`) |

Manage via **User Control** (`usercontrolx.php`) or **Update Phone Number** on the referral form. Full guide: [USER_RHIE_MANAGEMENT.md](./USER_RHIE_MANAGEMENT.md).

---

## Clinical workflows

### A. Outbound referral / normal transfer (Facility A → B)

1. Complete complaint + diagnosis on visit.
2. Open **Referral** modal — logged-in provider is pre-selected when listed as clinician.
3. Confirm **RHIE provider profile** (license + phone); use **Update Phone Number** if incomplete.
4. Set **RHIE Transfer Type**: Referral or Normal Transfer.
4. Fill **Transport Type** and conditional ambulance fields.
5. Optional: ambulance ID, vehicle registration, transport comments.
6. Save → system assigns `transfer_id` + `qr_code`, stages/uploads `FULL_E_TRANSFER`.

### B. Referral feedback (receiving facility)

1. After treatment, click **Referral Feedback** (or open modal after save).
2. Enter outcome, treatment summary (required), optional treatment lines.
3. Add comments, counter-referral recommendation, follow-up date, refer-back facility.
4. Save → `transfert/api/save_referral_feedback.php`.

### C. Counter-referral (Facility B → A)

1. Set **RHIE Transfer Type** = Counter Referral.
2. Enter **Original Referral ID** (`parent_referral_id`).
3. Complete transport + save referral row at receiving facility.
4. Save **Referral Feedback** with outcome + refer-back facility.
5. Payload includes:
   - `transfer-details.referral.previous-encounter` (from parent `FULL_E_TRANSFER`)
   - `transfer-details.counter-referral.*`

---

## FHIR payload structure (summary)

```
Encounter
├── extension[]
│   ├── patient-phone
│   ├── doctor-details (license, qualification, specialty, phone)
│   └── transfer-details
│       ├── transfer-id
│       ├── transfer-type (valueCoding)
│       ├── qr-code
│       ├── referral
│       │   ├── previous-transfer-id
│       │   └── previous-encounter (valueReference)  ← required for counter-referral
│       ├── referral-feedback
│       │   ├── final-diagnosis-comment
│       │   ├── treatment-given (treatment lines + summary description)
│       │   ├── outcome (valueCoding)
│       │   └── comments
│       ├── counter-referral
│       │   ├── recommendation
│       │   ├── follow-up-date
│       │   └── referred-back-to (facility-name, fosa-id, facility-reference)
│       └── transport
│           ├── required (boolean)
│           ├── transport-type, ambulance-source (valueCoding)
│           ├── facility-name, fosa-id (borrowed facility)
│           ├── private-provider-name, phone-number
│           ├── ambulance-id, vehicle-registration-number, transport-comments
│   ... (legacy eBuzima extensions: vitals, labs, insurance, etc.)
├── serviceProvider (Organization + FOSA)
├── participant (ATND + license identifier)
└── diagnosis[].rank = 1
```

Extension URLs use **`http://example.rw/fhir/...`** per HIE sample.

---

## API endpoints

| Endpoint | Method | Purpose |
|----------|--------|---------|
| `transfert/api/insert_referral.php` | POST | Save outbound/counter referral |
| `transfert/api/save_referral_feedback.php` | POST | Save feedback + treatment lines |
| `transfert/api/get_referral_for_feedback.php` | GET | `client_id`, `date` → `referral_id` |
| `transfert/api/update_caregiver_contact.php` | POST | Phone + license/qualification/specialty |

---

## Outcome codes

| DB | RHIE |
|----|------|
| 1 | STABILIZED |
| 2 | CURED |
| 3 | DIED |
| 4 | ESCAPED |
| 5 | FOLLOW_UP |
| 6 | REFERRED_HIGHER_LEVEL |

---

## Troubleshooting

| Issue | Fix |
|-------|-----|
| SQL error on referral save | Run both migrations |
| Missing `transfer-details` in payload | Redeploy `RhieTransferCodeMaps.php` + builder |
| `previous-encounter` empty | Parent referral must have uploaded `FULL_E_TRANSFER`; set `parent_referral_id` |
| Feedback not in payload | Save feedback via modal/API before batch upload |
| Doctor-details empty | Set license/qualification in provider phone modal |

---

## Rollback

1. Restore code from backup/git.
2. Optional DB rollback (additive columns only):

```sql
ALTER TABLE referral
  DROP COLUMN transfer_id, DROP COLUMN qr_code,
  DROP COLUMN transport_required, DROP COLUMN ambulance_id,
  DROP COLUMN vehicle_registration, DROP COLUMN transport_comments;
ALTER TABLE referral_feedback
  DROP COLUMN comments, DROP COLUMN follow_up_date, DROP COLUMN referred_back_facility_id;
DROP TABLE IF EXISTS referral_feedback_treatment;
ALTER TABLE users DROP COLUMN license_number, DROP COLUMN qualification_code, DROP COLUMN specialty_code;
```

---

## Files changed (developer reference)

| File | Role |
|------|------|
| `RhieTransferCodeMaps.php` | HIE nested `transfer-details` builder |
| `RhieTransferIdHelper.php` | TRF id + QR generation |
| `RhieFullTransferPayloadBuilder.php` | Encounter root + extensions |
| `GetFullTransferEncounterModel.php` | Doctor, parent encounter, treatments |
| `ReferralModel.php` | Persist all fields + assign transfer id |
| `ReferralFeedbackModel.php` | Feedback + structured treatments |
| `transfert/referral.php` | Full UI capture |
