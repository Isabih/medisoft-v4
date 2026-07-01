# Architecture — RHIE Integration Platform v1.0.0

---

## System context

```
┌─────────────────────────────────────────────────────────────────────────┐
│                         Medisoft Clinical System                         │
│  patients · clientts · orders · vitals · labs · posologies · referral   │
└───────────────────────────────────┬─────────────────────────────────────┘
                                    │
                                    ▼
┌─────────────────────────────────────────────────────────────────────────┐
│                    RHIE Integration Platform (rhie-local)                │
│  ┌─────────────┐  ┌──────────────┐  ┌────────────┐  ┌───────────────┐  │
│  │ Generation  │  │   Upload     │  │  Dashboard │  │    Logging    │  │
│  │  Pipeline   │→ │   Pipeline   │  │  (read-only)│  │  (RhieLogger) │  │
│  └─────────────┘  └──────┬───────┘  └────────────┘  └───────────────┘  │
└──────────────────────────┼──────────────────────────────────────────────┘
                           │ HTTPS (Basic Auth)
                           ▼
┌─────────────────────────────────────────────────────────────────────────┐
│              Rwanda HIE — Shared Health Registry (SHR)                   │
│         Client Registry · Encounters · Observations · Conditions       │
│         ServiceRequests · MedicationRequests · MedicationAdmin         │
└─────────────────────────────────────────────────────────────────────────┘
```

---

## Generation pipeline (Phase 1)

```
Clinical data (clientts, orders, vitals, ...)
        │
        ▼
RhieReferralScope::joinReferral()     ← only referred patients
        │
        ▼
EncounterController / generate_encounters_batch.php
        │
        ├── INSERT encounter_main      (VISIT_ENCOUNTER, E_TRANSFER)
        └── INSERT encounter_patients  (complaint, vital_sign, diagnostic,
                                        lab_request, lab, MEDICINE_ENCOUNTER)
        │
        ▼
UUID assigned · rhie_status = 2 (pending)
        │
        ▼
phase1_verify.sql                     ← integrity checks
```

**Realtime path:** `services/RealtimeTransferService.php` — triggered on referral creation.

---

## Upload pipeline (Phases 2–9)

```
┌─────────────────────────────────────────────────────────────────┐
│                         BATCH SCRIPT (CLI)                       │
│  client_registry_batch · upload_visit_encounters_batch · ...    │
└────────────────────────────┬────────────────────────────────────┘
                             │
                             ▼
┌─────────────────────────────────────────────────────────────────┐
│                      Get*Model (read)                            │
│  Select pending (rhie_status=2) · referral scope · parent joins │
└────────────────────────────┬────────────────────────────────────┘
                             │
                             ▼
┌─────────────────────────────────────────────────────────────────┐
│                   Upload*Controller                              │
│  1. Patient HIE check (GET Client Registry)                     │
│  2. Parent encounter HIE check (GET /shr/Encounter)             │
│  3. Build payload (Rhie*PayloadBuilder)                          │
│  4. Validate (Rhie*Validator vs swagger)                         │
│  5. POST to HIE (RhieHieClient)                                 │
│  6. GET reconcile (handle empty 201 / 409 / Location header)    │
│  7. markUploaded() — success only (*UploadModel)                 │
└────────────────────────────┬────────────────────────────────────┘
                             │
              ┌──────────────┼──────────────┐
              ▼              ▼              ▼
        RhieHieClient   RhieLogger    Database
        (HTTP/cURL)     (JSON-lines)  rhie_status=1
```

---

## FHIR resource flow

```
Patient (Phase 2)
    │
    ▼
Visit Encounter (Phase 3)
    │
    ▼
Transfer Encounter (Phase 4)
    │
    ├──► Complaint Observation (Phase 5)
    ├──► Vital Sign Observation (Phase 6) ×N per visit
    ├──► Condition / Diagnosis (Phase 7)
    ├──► ServiceRequest/lab (Phase 8)
    │         │
    │         ▼
    │    Observation/lab-results (Phase 8)
    │
    └──► MedicationRequest (Phase 9)
              │
              ▼ (injections only)
         MedicationAdministration (Phase 9)
```

---

## Batch engine

```
┌──────────────────────────────────────────────────────────┐
│                    master_batch.php                       │
│  (Phases 1–5 only — registry, generate, visit, complaint)│
└────────────────────────┬─────────────────────────────────┘
                         │
    ┌────────────────────┼────────────────────┐
    │                    │                    │
    ▼                    ▼                    ▼
 batch_helpers.php   batch_config.php    DB/file lock
 (metrics, lock)     (limits, TTL)       (prevent overlap)
                         │
    Separate cron jobs for Phases 6–9:
    ├── upload_vital_sign_observations_batch.php
    ├── upload_diagnosis_conditions_batch.php
    ├── upload_lab_service_requests_batch.php
    ├── upload_lab_result_observations_batch.php
    └── upload_medications_batch.php
```

**Batch limits** (from `batch_config.php`):
- Max 25 records per batch run
- Max 540 seconds execution time
- Lock TTL 7200 seconds

---

## Dashboard architecture

```
Browser
    │
    ▼
ops-dashboard.php
    │
    ├── assets/css/ops-dashboard.css
    └── assets/js/ops-dashboard.js ──► Chart.js (CDN)
                │
                ▼ (AJAX polling)
        api/dashboard_api.php
                │
                ▼
        DashboardController
                │
    ┌───────────┼───────────┐
    ▼           ▼           ▼
DashboardMetricsModel  DashboardLogReader  DashboardHealthChecker
    │                   │                    │
    ▼                   ▼                    ▼
 MySQL (counts)     logs/*.jsonl         HIE GET probe
```

**Read-only:** Dashboard never triggers uploads or modifies database.

---

## Database flow

```
Source tables (never deleted):
  patients, clientts, orders, posologies, vitals, labs, diags, referral

Derived tracking tables:
  encounter_main ──────── VISIT_ENCOUNTER, E_TRANSFER
  encounter_patients ──── complaint, vital_sign, diagnostic,
                          lab_request, lab, MEDICINE_ENCOUNTER
  upid_patients ────────── UPID registration status

Status columns:
  encounter_main.rhie_status       1=uploaded, 2=pending, 3=error
  encounter_patients.rhie_status   1=uploaded, 2=pending, 3=error
  upid_patients.status             2=uploaded, 0=pending, 3=error
```

**Rule:** Status updated to uploaded **only** after HTTP success + GET verification.

---

## Authentication flow

```
Batch script / Controller
        │
        ▼
RhieHieClient
        │
        ├── Load config/hie_client.php
        ├── Load config/hie.php (username, password, base_url)
        │
        ▼
curl POST/GET with header:
  Authorization: Basic base64(username:password)
  Content-Type: application/fhir+json
  Accept: application/fhir+json
        │
        ▼
HIE API (Client Registry or SHR)
        │
        ├── 200/201 → success path
        ├── 409 → GET verify path
        └── 4xx/5xx → OperationOutcome → log → stay pending
```

---

## Logging flow

```
Upload*Controller
        │
        ▼
RhieLogger::upload() / ::info()
        │
        ▼
logs/{channel}.jsonl
        │
        ├── DashboardLogReader (activity, errors, statistics)
        └── Manual analysis (grep, tail)
```

**Log entry fields:** ts, level, channel, event, encount_id, patient_upid, payload, http_status, response, operation_outcome, total_ms, status_change, success

---

## Component map

| Layer | Components |
|-------|------------|
| Entry | `batches/*.php`, `scripts/*.php`, `ops-dashboard.php` |
| Control | `controllers/Upload*Controller.php`, `DashboardController.php` |
| Domain | `models/Get*Model.php`, `models/*UploadModel.php` |
| FHIR | `lib/Rhie*PayloadBuilder.php`, `lib/Rhie*Validator.php` |
| Mapping | `lib/Rhie*Mapper.php`, `lib/RhiePosologyParser.php` |
| Infrastructure | `lib/RhieHieClient.php`, `lib/RhieLogger.php`, `lib/RhieStatus.php` |
| Config | `config/hie_client.php`, `config/batch_config.php`, `config/rebuild.php` |
| Guard | `lib/RhiePipelineGuard.php`, `lib/RhieReferralScope.php` |

---

## Deployment topology

```
┌─────────────────┐     ┌─────────────────┐     ┌─────────────────┐
│  Apache/Nginx   │     │   PHP CLI       │     │   MySQL/MariaDB │
│  (dashboard)    │     │   (cron batches)│     │   (Medisoft DB) │
└────────┬────────┘     └────────┬────────┘     └────────┬────────┘
         │                       │                       │
         └───────────────────────┼───────────────────────┘
                                 │
                                 ▼
                        rhie-local/ application
                                 │
                                 ▼ HTTPS
                        Rwanda HIE (SHR + Client Registry)
```

---

## Frozen boundary

Phases 1–9 upload logic is **frozen** in v1.0.0. The architecture above describes the stable production system. Changes require a new release version and defect documentation.
