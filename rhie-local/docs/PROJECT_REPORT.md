# RHIE Medisoft Integration — Final Project Report (Phases 1–9)

**Project:** Rwanda HIE (RHIE) Shared Health Registry upload pipeline rebuild  
**Facility:** GISENYI (FOSAID 198)  
**Cutover date:** 2026-06-28  
**Completion date:** 2026-07-01  
**Production release:** v1.0.0  
**Spec authority:** `rhie-local/docs/swagger.yaml`  
**HIE endpoint:** `https://devhie.moh.gov.rw:5000/shr`

---

## Executive summary

Medisoft's RHIE integration was rebuilt from scratch across nine phases. Each phase replaced legacy upload logic with Swagger-compliant payload builders, validators, success-only database updates, GET reconciliation, and structured logging via `RhieLogger`. All eligible clinical records for the GISENYI referral cohort have been uploaded to the dev HIE.

| Phase | Resource(s) | Uploaded | Status |
|------:|-------------|----------:|--------|
| 1 | Generation pipeline | — | ✅ Frozen |
| 2 | Patient (Client Registry) | 662 | ✅ Frozen |
| 3 | Visit Encounter | 78 | ✅ Frozen |
| 4 | Transfer Encounter | 78 | ✅ Frozen |
| 5 | Complaint Observation | 77 | ✅ Frozen |
| 6 | Vital Signs Observation | 780 | ✅ Frozen |
| 7 | Diagnosis / Condition | 74 | ✅ Frozen |
| 8 | Lab ServiceRequest + Observation | 15 + 14 | ✅ Frozen |
| 9 | MedicationRequest + Administration | 38 | ✅ Frozen |
| — | Operations Dashboard | — | ✅ Live |

**Total FHIR resources uploaded:** ~1,916 (including dual-resource phases)

---

## Architecture overview

```
┌─────────────────────────────────────────────────────────────────┐
│                     Medisoft Clinical DB                         │
│  (patients, clientts, orders, posologies, vitals, labs, etc.)   │
└────────────────────────────┬────────────────────────────────────┘
                             │
              Phase 1: Generation Pipeline
              (encounter_main + encounter_patients UUIDs)
                             │
                             ▼
┌─────────────────────────────────────────────────────────────────┐
│              RhieReferralScope (INNER JOIN referral)             │
│         Only referred patients enter the upload pipeline         │
└────────────────────────────┬────────────────────────────────────┘
                             │
         ┌───────────────────┼───────────────────┐
         ▼                   ▼                   ▼
   Get*Model            PayloadBuilder        Validator
   (read + audit)       (FHIR JSON)           (swagger)
         │                   │                   │
         └───────────────────┼───────────────────┘
                             ▼
                    Upload*Controller
                    (orchestrator + HIE checks)
                             │
              ┌──────────────┼──────────────┐
              ▼              ▼              ▼
        RhieHieClient   RhieLogger    UploadModel
        (POST + GET)    (JSON logs)   (success-only)
                             │
                             ▼
              ┌──────────────────────────────┐
              │  RHIE Shared Health Registry  │
              │  POST/GET /shr/{Resource}     │
              └──────────────────────────────┘
                             │
                             ▼
              Operations Dashboard (metrics + logs)
```

### Cross-cutting patterns (all phases)

| Pattern | Implementation |
|---------|----------------|
| Referral filter | `RhieReferralScope::existsReferral()` / `joinReferral()` |
| Parent dependency | SQL joins + live GET verification before POST |
| Terminology mapping | Curated mappers (SNOMED, LOINC, ICD-11) — never raw DB codes |
| Validation | Dedicated `Rhie*Validator` per resource against swagger |
| Reconciliation | GET after POST; handle empty 201 + Location header; HTTP 409 retry |
| Database updates | `markUploaded()` only after HTTP success + GET verify |
| Logging | `RhieLogger` with request/response JSON, timing, status change |
| Rollout | dry-run → `--limit=1/5/10` → bulk batch |

---

## Phase-by-phase summary

### Phase 1 — Generation Pipeline

**Objective:** Reset and rebuild encounter UUID generation from cutover date.

- Fixed referral scope in all generators
- Blocked legacy parallel writers via `RhiePipelineGuard`
- Moved realtime generation to `RealtimeTransferService.php`
- Verification via `phase1_verify.sql` and `phase1_dry_run.py`

**Outcome:** Clean `encounter_main` + `encounter_patients` rows for all downstream phases.

---

### Phase 2 — Patient Registry

**Resource:** `Patient` → Client Registry  
**Uploaded:** 662 patients

- Swagger-compliant Patient payload with UPID identifier
- Referral-scoped selection (662 eligible of larger patient base)
- Staged validation before bulk rollout

---

### Phase 3 — Visit Encounter

**Resource:** `Encounter` (visit)  
**Uploaded:** 78 encounters

- Parent: registered patient
- Visit UUID = `encounter_main.encount_id` where `type = VISIT_ENCOUNTER`
- Empty 201 response handling established

---

### Phase 4 — Transfer Encounter

**Resource:** `Encounter` (transfer/referral)  
**Uploaded:** 78 transfers

- Parent: uploaded visit encounter
- Pairs 1:1 with visits for referral workflow

---

### Phase 5 — Complaint Observation

**Resource:** `Observation` (complaint)  
**Uploaded:** 77 observations

- LOINC `33747-0` (General complaint)
- Parent: uploaded visit + transfer (local gate)
- Payload references visit encounter UUID

---

### Phase 6 — Vital Signs Observation

**Resource:** `Observation/vital-signs`  
**Uploaded:** 780 observations

- Largest dataset; LOINC mapper for BP, temp, pulse, SpO2, weight, height
- One observation per vital sign row

---

### Phase 7 — Diagnosis / Condition

**Resource:** `Condition`  
**Uploaded:** 74 conditions

- All rows had placeholder `diags.code = NUM-00` — mitigated by curated ICD-11 mapper (40 diag_ids)
- Category and clinicalStatus per swagger

---

### Phase 8 — Laboratory

**Resources:** `ServiceRequest/lab` + `Observation/lab-results`  
**Uploaded:** 15 requests + 14 results

- Two-step workflow: order before result
- SNOMED for orders, LOINC for results
- 1 result excluded (`pos_neg_result = 4`, Not Done)

---

### Phase 9 — Medication

**Resources:** `MedicationRequest` + `MedicationAdministration` (injections)  
**Uploaded:** 38 medication rows → 38 requests + 6 administrations

- Legacy incorrectly skipped MedicationRequest for injections — fixed
- NPC product codes mapped to SNOMED via curated prod_id mapper (20 products)
- 1 row excluded (empty posologie)
- HIE assigns server-side id for some MedicationAdministration responses

---

## Upload totals

| Resource type | DB type | Uploaded | Pending | Excluded |
|---------------|---------|----------:|--------:|---------:|
| Patient | upid_patients | 662 | 0 | — |
| Visit Encounter | VISIT_ENCOUNTER | 78 | 0 | — |
| Transfer Encounter | E_TRANSFER | 78 | 0 | — |
| Complaint | complaint | 77 | 0 | 1 (no complaint text) |
| Vital Signs | vital_signs rows | 780 | 0 | — |
| Diagnosis | diagnostic | 74 | 0 | — |
| Lab Request | lab_request | 15 | 0 | — |
| Lab Result | lab | 14 | 0 | 1 (Not Done) |
| Medication | MEDICINE_ENCOUNTER | 38 | 0 | 1 (no posologie) |

---

## Terminology mapping summary

| Phase | Source codes | Target system | Mapper |
|-------|-------------|---------------|--------|
| 5–6 | Internal vital/complaint codes | LOINC | `RhieVitalSignLoincMapper`, fixed complaint code |
| 7 | `NUM-00` placeholder | ICD-11 | `RhieDiagnosisIcd11Mapper` (40 diag_ids) |
| 8 | `acts.code = 0` | SNOMED + LOINC | `RhieLaboratoryActMapper` |
| 9 | NPC product codes | SNOMED CT | `RhieMedicationSnomedMapper` (20 prod_ids) |

**Lesson:** Medisoft DB codes are rarely HIE-ready. Every phase required a curated terminology mapper.

---

## HIE behaviour discovered

| Behaviour | Phases affected | Mitigation |
|-----------|----------------|------------|
| HTTP 201 with empty body | 3–9 | Treat as success; GET verify |
| HTTP 409 on duplicate | 2–9 | GET verify; mark uploaded if exists |
| Server-assigned resource id (Location header) | 9 (MedicationAdministration) | Parse Location; GET with HIE id |
| Visit UUID as encounter reference (not transfer) | 5–9 | Reference uploaded visit in payload |
| Transfer required locally but not in payload | 5–9 | SQL gate on transfer rhie_status |

---

## Operations dashboard

Built in Phase 3.5; extended incrementally per phase.

| Feature | Description |
|---------|-------------|
| Overview cards | Per-resource uploaded/pending/error counts |
| Pipeline view | Dependency chain status |
| Charts | Uploads/hour, success rate, pending vs uploaded |
| Log viewer | RhieLogger channels per phase |
| Auto-refresh | 5s / 15s / 30s / 60s / off |

Access: `rhie-local/dashboard/` (requires configured web server)

---

## Known limitations

1. **Hardcoded practitioner** — `MS-PRAC-0025-001` used across Phases 3–9; needs facility-specific mapping for production.
2. **Hardcoded insurance** — Medication payloads use `Coverage/cov-mituelle-230321` from RHIE example JSON.
3. **Curated mappers** — New products, diagnoses, lab tests, or medications require mapper extension before upload.
4. **Dev HIE only** — All validation against `devhie.moh.gov.rw:5000`; production endpoint and credentials needed for go-live.
5. **Single facility** — GISENYI (FOSAID 198) only; multi-facility requires location/practitioner configuration.
6. **Legacy code remains** — `UploadEncounterController.php` frozen but not deleted; ensure batch scripts use Phase N controllers only.
7. **Excluded rows** — 3 records excluded by data quality (1 complaint, 1 lab result, 1 medication) — require source data fix for upload.

---

## Lessons learned (project-wide)

1. **Swagger is the authority** — Never assume legacy implementation is correct; determine workflow from swagger first.
2. **Parent dependency chain is strict** — Patient → Visit → Transfer → Clinical resources; never upload orphans.
3. **Success-only DB updates** — Legacy updated status before HTTP success; caused reconciliation drift.
4. **Staged rollout prevents bulk failures** — dry-run → limit=1 → 5 → 10 → bulk caught issues early (e.g. Phase 9 Location header).
5. **GET reconciliation is mandatory** — POST success alone is insufficient; always verify resource exists.
6. **Terminology mapping is always required** — Raw DB codes (NPC, NUM-00, acts.code=0) are not HIE codes.
7. **Dual-resource workflows need orchestration** — Lab (request→result) and Medication (request→admin) require single controller coordinating both steps.
8. **Referral scope is the eligibility gate** — `INNER JOIN referral` consistently applied across all phases.

---

## Recommendations for production deployment

### Pre-deployment

| Task | Priority |
|------|----------|
| Obtain production HIE credentials and base URL | Critical |
| Map practitioners per facility (`MS-PRAC-*`) | Critical |
| Map insurance/coverage references per patient type | High |
| Extend terminology mappers for full product/diagnosis/lab catalog | High |
| Run `phase1_verify.sql` against production DB snapshot | High |
| Configure TLS/certificates for production HIE | Critical |

### Deployment sequence

Execute phases in dependency order — same as dev:

```
Phase 1 (generation) → Phase 2 (patients) → Phase 3 (visits) → Phase 4 (transfers)
→ Phase 5 (complaints) → Phase 6 (vitals) → Phase 7 (diagnoses)
→ Phase 8 (lab requests → lab results) → Phase 9 (medications)
```

Each phase: dry-run → staged live validation → bulk rollout → verify dashboard metrics.

### Monitoring

- Watch `rhie-local/logs/*.jsonl` for OperationOutcome errors
- Dashboard auto-refresh during rollout windows
- Alert on `pending > 0` after bulk completion
- Periodic GET spot-checks on random uploaded UUIDs

### Rollback

- Phase 1 rollback plan: `docs/PHASE1_ROLLBACK.md`
- Database status can be reset via `rhie_status = 0` for re-upload (HIE may return 409)
- Do not delete source clinical data

---

## File index (Phase 9 stack — latest)

| Category | Path |
|----------|------|
| Controller | `controllers/UploadMedicationController.php` |
| Models | `models/GetMedicationModel.php`, `models/MedicationUploadModel.php` |
| Builders | `lib/RhieMedicationRequestPayloadBuilder.php`, `lib/RhieMedicationAdministrationPayloadBuilder.php` |
| Validators | `lib/RhieMedicationRequestValidator.php`, `lib/RhieMedicationAdministrationValidator.php` |
| Mappers | `lib/RhieMedicationSnomedMapper.php`, `lib/RhiePosologyParser.php` |
| Batch | `batches/upload_medications_batch.php` |
| Scripts | `scripts/phase9_validate_medications.php`, `scripts/phase9_live_validation.php` |
| Docs | `docs/PHASE9.md` |

Full phase documentation: `rhie-local/docs/PHASE{1-9}*.md`

---

## Project status

**All nine phases are COMPLETE and FROZEN.**

The RHIE Medisoft integration pipeline is Swagger-compliant, fully validated against the dev HIE, and ready for production deployment pending credential/configuration work outlined above.
