# RHIE Transfer Encounter — Implementation & Site Deployment Guide

**Author:** La Paix  
**Date:** 2026-09-06 (was 2026-09-02)  
**Scope:** `transfert/`, `rhie-local/`, database migrations  
**Reference:** HIE team Encounter transfer JSON (`example.rw` namespace, nested `transfer-details`)

---

## Sync status & Upload Manager (2026-09-06)

### Behaviour

| Situation | What happens |
|-----------|----------------|
| Encounter UUID **not** on HIE | **POST** create (`/shr/Encounter/transfer`) |
| Same Encounter UUID **already** on HIE | **PUT** update (`/shr/Encounter/{id}`) |
| HTTP **409** on create | GET then **PUT** (never mark uploaded without refreshing content) |
| Local transfer ID collect / referral feedback | Mark **dirty** → `rhie_status = PENDING`, `rhie_needs_resync = 1` |
| Diagnosis | Prefer clinical diag; **fallback** to referral-linked `diag_client` so diagnosis is not dropped |

### Migration (required on every site)

```bash
mysql -u root -p your_facility_db < db/migrations/2026_09_06_rhie_transfer_sync_tracking.sql
```

Adds on `encounter_main`:

| Column | Purpose |
|--------|---------|
| `rhie_content_hash` | SHA-256 of last successfully uploaded payload |
| `rhie_needs_resync` | `1` = local data changed; must create/update again |
| `rhie_last_error` | Last failure / reset reason |
| `rhie_last_http_status` | Last HIE HTTP status |
| `rhie_last_sync_action` | `create` / `update` / `reset` |
| `rhie_last_attempt_at` | Last attempt timestamp |

Also creates audit table **`rhie_upload_sync_log`**.

### Upload Manager UI

| Entry | Path |
|-------|------|
| Applications card | **HIE UPLOADS** → `rhie-local/upload-manager.php` |
| Transfers Dashboard | button **HIE Upload Manager** |
| Ops | link from Upload Manager → `ops-dashboard.php` |

Typography is compact (base **13px**) in `rhie-local/assets/css/upload-manager.css`. After deploy, hard-refresh the browser so the CSS updates.

**Tools on the page:**

- Summary cards: total / uploaded / pending / error / needs resync  
- **Preview** — dry-run FHIR JSON (diagnosis, extensions, hash) before send  
- **Upload** — create or update one transfer now  
- **Resync** — reset to PENDING + dirty (same UUID → PUT on next upload)  
- **Verify HIE** — GET Encounter by UUID  
- Check service status · Pause / Resume uploads · Restart sync service  
- Run generate now · Upload pending now · Reset all errors → pending  
- Recent sync log (`rhie_upload_sync_log`)

**API:** `rhie-local/api/upload_manager_api.php`  
Actions: `overview`, `list`, `preview`, `upload`, `reset`, `reset_errors`, `verify`, `sync_log`, `service`.

### Pipeline (must run FULL_E_TRANSFER)

1. Patient registry  
2. Generate encounters (stages `FULL_E_TRANSFER`)  
3. Visit upload  
4. **`upload_full_transfer_encounters_batch.php`** (create/update) — in **`master_batch.php`** and sync daemon (`services.php`, required step)  
5. Observations / conditions / labs / medications  

Clinical batches (complaint, vitals, diagnosis, lab, medication) require an uploaded parent transfer. They accept **`FULL_E_TRANSFER` or legacy `E_TRANSFER`** via `RhieTransferParent` (FULL preferred). Controllers still check `transfer_rhie_status = UPLOADED` on that joined parent.

```bash
# Manual
php rhie-local/batches/generate_encounters_batch.php
php rhie-local/batches/upload_full_transfer_encounters_batch.php --limit=15
php rhie-local/batches/upload_full_transfer_encounters_batch.php --dry-run --limit=5
```

### Why hospital may see name but not diagnosis

1. Patient Registry uploaded, but FULL_E_TRANSFER never ran or failed.  
2. First upload was thin; later “success” was **409 without update** (fixed — use Resync + Upload).  
3. Diagnosis was only on referral-linked `diag_client` (fixed with fallback).  
4. Hospital UI may not render Encounter extensions — confirm payload via **Preview**.

### Site deploy checklist (sync release)

```bash
# 1. Migration
mysql -u root -p your_facility_db < db/migrations/2026_09_06_rhie_transfer_sync_tracking.sql

# 2. Code (git pull / copy)
# db/migrations/2026_09_06_rhie_transfer_sync_tracking.sql
# rhie-local/upload-manager.php
# rhie-local/api/upload_manager_api.php
# rhie-local/controllers/UploadManagerController.php
# rhie-local/controllers/UploadFullTransferEncounterController.php
# rhie-local/models/UploadManagerModel.php
# rhie-local/models/FullTransferEncounterUploadModel.php
# rhie-local/models/GetFullTransferEncounterModel.php
# rhie-local/lib/RhieHieClient.php
# rhie-local/config/full_transfer.php
# rhie-local/config/services.php
# rhie-local/batches/master_batch.php
# rhie-local/batches/upload_full_transfer_encounters_batch.php
# rhie-local/assets/css/upload-manager.css
# rhie-local/assets/js/upload-manager.js
# transfert/models/ReferralModel.php
# transfert/models/ReferralFeedbackModel.php
# transfert/transfers_dashboard.php
# applications1x.php
# docs/RHIE_TRANSFER_WORKFLOW.md

# 3. Restart sync
cd rhie-local/deploy && sudo ./restart-services.sh
# or: sudo systemctl restart rhie-sync

# 4. Open manager and upload pending / resync thin records
# https://your-host/.../rhie-local/upload-manager.php
```

---

## What this release delivers

Alignment with the **official HIE transfer Encounter sample**:

- Nested `http://example.rw/fhir/StructureDefinition/transfer-details`
- `valueCoding` on nested codings (`transfer-type`, `outcome`, `transport-type`, `ambulance-source`)
- Top-level extensions: `patient-phone`, `doctor-details`
- Encounter fields: `serviceProvider`, `participant` (ATND), UPI identifier, `diagnosis.rank`, FOSA id system
- Full data capture in UI + DB for transport, feedback, counter-referral
- Create/update sync + Upload Manager for tracking and payload preview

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
mysql -u root -p your_facility_db < db/migrations/2026_09_06_rhie_transfer_sync_tracking.sql
```

All scripts are **idempotent** — safe to re-run after a partial failure.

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
transfert/transfers_dashboard.php
transfert/api/save_referral_feedback.php
transfert/api/get_referral_for_feedback.php
transfert/api/collect_transfer_id.php
transfert/api/collect_all_transfer_ids.php
rhie-local/config/full_transfer.php
rhie-local/config/services.php
rhie-local/lib/RhieTransferCodeMaps.php
rhie-local/lib/RhieTransferIdHelper.php
rhie-local/lib/RhieFullTransferPayloadBuilder.php
rhie-local/lib/RhieFullTransferFormatter.php
rhie-local/lib/RhieHieClient.php
rhie-local/models/GetFullTransferEncounterModel.php
rhie-local/models/FullTransferEncounterUploadModel.php
rhie-local/models/UploadManagerModel.php
rhie-local/controllers/UploadFullTransferEncounterController.php
rhie-local/controllers/UploadManagerController.php
rhie-local/batches/master_batch.php
rhie-local/batches/upload_full_transfer_encounters_batch.php
rhie-local/upload-manager.php
rhie-local/api/upload_manager_api.php
rhie-local/assets/css/upload-manager.css
rhie-local/assets/js/upload-manager.js
rhie-local/scripts/test_transfer_details_payload.php
rhie-local/scripts/audit_full_transfer_business_values.php
applications1x.php
docs/RHIE_TRANSFER_WORKFLOW.md
docs/USER_RHIE_MANAGEMENT.md
usercontrolx.php
users/
```

### 4. Verify

```bash
php rhie-local/scripts/test_transfer_details_payload.php
php rhie-local/scripts/audit_full_transfer_business_values.php
```

Expected test output: all checks `true` including `has_counter_referral`, `uses_valueCoding`.

Open **Upload Manager** → Preview one pending transfer → confirm diagnosis + extensions → Upload pending now.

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

Saving feedback marks the day’s `FULL_E_TRANSFER` dirty so HIE is updated with the new content.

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

### `encounter_main` (FULL_E_TRANSFER sync columns)

See **Sync status & Upload Manager** above. Status codes: `UPLOADED=1`, `PENDING=2`, `ERROR=3`.

---

## Clinical workflows

### A. Outbound referral / normal transfer (Facility A → B)

1. Complete complaint + diagnosis on visit.
2. Open **Referral** modal — logged-in provider is pre-selected when listed as clinician.
3. Confirm **RHIE provider profile** (license + phone); use **Update Phone Number** if incomplete.
4. Set **RHIE Transfer Type**: Referral or Normal Transfer.
5. Fill **Transport Type** and conditional ambulance fields.
6. Optional: ambulance ID, vehicle registration, transport comments.
7. Save → system assigns `transfer_id` + `qr_code`.
8. Sync pipeline stages/uploads `FULL_E_TRANSFER` (or use Upload Manager).

### B. Referral feedback (receiving facility)

1. After treatment, click **Referral Feedback** (or open modal after save).
2. Enter outcome, treatment summary (required), optional treatment lines.
3. Add comments, counter-referral recommendation, follow-up date, refer-back facility.
4. Save → `transfert/api/save_referral_feedback.php` → marks FULL_E_TRANSFER for **resync**.

### C. Counter-referral (Facility B → A)

1. Set **RHIE Transfer Type** = Counter Referral.
2. Enter **Original Referral ID** (`parent_referral_id`).
3. Complete transport + save referral row at receiving facility.
4. Save **Referral Feedback** with outcome + refer-back facility.
5. Payload includes:
   - `transfer-details.referral.previous-encounter` (from parent `FULL_E_TRANSFER`)
   - `transfer-details.counter-referral.*`

### D. Missing transfer ID / thin hospital record

1. Transfers Dashboard → **Collect ID** (or Collect all missing IDs).  
2. Open Upload Manager → **Resync** (if already uploaded) → **Preview** → **Upload**.  
3. Or **Upload pending now** after generate has staged rows.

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
| `transfert/api/save_referral_feedback.php` | POST | Save feedback + treatment lines (marks dirty) |
| `transfert/api/get_referral_for_feedback.php` | GET | `client_id`, `date` → `referral_id` |
| `transfert/api/update_caregiver_contact.php` | POST | Phone + license/qualification/specialty |
| `transfert/api/collect_transfer_id.php` | POST | Backfill transfer_id/QR + reset FULL_E_TRANSFER to PENDING |
| `transfert/api/collect_all_transfer_ids.php` | POST | Bulk collect missing IDs |
| `rhie-local/api/upload_manager_api.php` | GET/POST | Queue, preview, upload, resync, service control |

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
| SQL error on referral save | Run referral migrations (2026-09-01 … 09-02) |
| Upload Manager warns about sync columns | Run `2026_09_06_rhie_transfer_sync_tracking.sql` |
| Missing `transfer-details` in payload | Redeploy `RhieTransferCodeMaps.php` + builder |
| `previous-encounter` empty | Parent referral must have uploaded `FULL_E_TRANSFER`; set `parent_referral_id` |
| Feedback not in payload | Save feedback then Resync + Upload |
| Doctor-details empty | Set license/qualification in provider phone modal |
| Hospital sees name only | Preview payload; Resync + Upload (PUT); confirm FULL_E_TRANSFER in pipeline |
| Missing transfer_id | Collect ID on Transfers Dashboard before upload |
| Restart sync from UI fails | `sudo rhie-local/deploy/restart-services.sh` (needs passwordless sudo or run on server) |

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

-- Sync tracking (2026-09-06) — only if you must fully undo:
-- ALTER TABLE encounter_main
--   DROP COLUMN rhie_content_hash, DROP COLUMN rhie_needs_resync,
--   DROP COLUMN rhie_last_error, DROP COLUMN rhie_last_http_status,
--   DROP COLUMN rhie_last_sync_action, DROP COLUMN rhie_last_attempt_at;
-- DROP TABLE IF EXISTS rhie_upload_sync_log;
```

---

## Files changed (developer reference)

| File | Role |
|------|------|
| `RhieTransferCodeMaps.php` | HIE nested `transfer-details` builder |
| `RhieTransferIdHelper.php` | TRF id + QR generation |
| `RhieFullTransferPayloadBuilder.php` | Encounter root + extensions |
| `GetFullTransferEncounterModel.php` | Doctor, parent encounter, treatments, diagnosis fallback |
| `FullTransferEncounterUploadModel.php` | Status, hash, dirty, sync log writes |
| `UploadFullTransferEncounterController.php` | POST create / PUT update / 409→PUT |
| `UploadManagerController.php` / `UploadManagerModel.php` | Manager API + queue |
| `upload-manager.php` + assets | Tracking UI + payload preview |
| `RhieHieClient.php` | `putFullTransferEncounter` |
| `master_batch.php` / `services.php` | FULL_E_TRANSFER in pipeline |
| `ReferralModel.php` | Persist fields + assign transfer id + resync on collect |
| `ReferralFeedbackModel.php` | Feedback + dirty mark on save |
| `transfert/referral.php` | Full UI capture |
