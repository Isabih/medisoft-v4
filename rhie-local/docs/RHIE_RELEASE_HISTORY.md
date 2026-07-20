# RHIE Release History

Chronological record of all implementation phases leading to v1.0.0 and Phase 10.

---

## Phase 10 — FULL_E_TRANSFER Encounter

| Field | Value |
|-------|-------|
| **Date** | 2026-07-20 |
| **Git tag** | — |
| **Scope** | Composite referral Encounter with clinical extensions |
| **Features** | FULL_E_TRANSFER upload pipeline, aggregate pre-rollout validation (10.5), placeholder compliance |
| **Resources** | Full Transfer Encounters (75 uploaded, 3 excluded) |
| **Major fixes** | Diagnosis fallback in read model; optional extensions omitted when empty; 3 records excluded (no source diagnosis) |

**Documentation:** `docs/PHASE10.md`, `docs/PHASE10_RELEASE.md`, `docs/PHASE10_PRE_ROLLOUT_VALIDATION.md`

**Status:** ✅ Production Complete

---

## v1.0.0 — Production Release

| Field | Value |
|-------|-------|
| **Date** | 2026-07-01 |
| **Git tag** | `v1.0.0` (pending) |
| **Scope** | Production packaging — documentation, audit, no feature changes |
| **Features** | Complete platform (Phases 1–9 + dashboard) |
| **Resources** | All FHIR resources (Patient through Medication) |
| **Major fixes** | None (release preparation only) |

---

## Phase 9 — Medication

| Field | Value |
|-------|-------|
| **Date** | 2026-07-01 |
| **Git tag** | — (included in v1.0.0) |
| **Features** | MedicationRequest + MedicationAdministration rebuild |
| **Resources** | MedicationRequest (38), MedicationAdministration (6) |
| **Major fixes** | All meds get request first; Location header reconciliation for admin; SNOMED prod_id mapper; posologie parser |

**Documentation:** `docs/PHASE9.md`

---

## Phase 8 — Laboratory

| Field | Value |
|-------|-------|
| **Date** | 2026-07-01 |
| **Features** | ServiceRequest/lab + Observation/lab-results rebuild |
| **Resources** | Lab requests (15), Lab results (14) |
| **Major fixes** | SNOMED for orders / LOINC for results; two-step workflow; qualitative valueString |

**Documentation:** `docs/PHASE8.md`

---

## Phase 7 — Diagnosis / Condition

| Field | Value |
|-------|-------|
| **Date** | 2026-07-01 |
| **Features** | Condition resource rebuild |
| **Resources** | Conditions (74) |
| **Major fixes** | ICD-11 mapper for NUM-00 placeholder codes (40 diag_ids) |

**Documentation:** `docs/PHASE7.md`

---

## Phase 6 — Vital Signs

| Field | Value |
|-------|-------|
| **Date** | 2026-07-01 |
| **Features** | Observation/vital-signs rebuild |
| **Resources** | Vital sign observations (780) |
| **Major fixes** | LOINC mapper; largest dataset; GET reconciliation |

**Documentation:** `docs/PHASE6.md`

---

## Phase 5 — Complaint Observation

| Field | Value |
|-------|-------|
| **Date** | 2026-07-01 |
| **Features** | Observation/consultation (complaint) rebuild |
| **Resources** | Complaint observations (77) |
| **Major fixes** | LOINC 33747-0; transfer gate; visit encounter reference |

**Documentation:** `docs/PHASE5.md`

---

## Phase 4 — Transfer Encounter

| Field | Value |
|-------|-------|
| **Date** | 2026-07-01 |
| **Features** | Encounter/transfer rebuild |
| **Resources** | Transfer encounters (78) |
| **Major fixes** | Numeric Location IDs; parent visit dependency; empty body handling |

**Documentation:** `docs/PHASE4.md`

---

## Phase 3.5 — Operations Dashboard

| Field | Value |
|-------|-------|
| **Date** | 2026-07-01 |
| **Features** | Read-only operations dashboard |
| **Resources** | Metrics for all FHIR resource types |
| **Major fixes** | N/A (new component) |

**Documentation:** `docs/PHASE3_5_DASHBOARD.md`

---

## Phase 3 — Visit Encounter

| Field | Value |
|-------|-------|
| **Date** | 2026-06-28 – 2026-07-01 |
| **Git tag** | — |
| **Features** | Encounter (visit) rebuild + bulk rollout |
| **Resources** | Visit encounters (78) |
| **Major fixes** | Empty 201 body; GET reconciliation; success-only status updates |

**Documentation:** `docs/PHASE3.md`, `docs/PHASE3_BULK_COMPLETION.md`

---

## Phase 2 — Patient Registry

| Field | Value |
|-------|-------|
| **Date** | 2026-06-28 – 2026-07-01 |
| **Features** | Client Registry Patient upload rebuild |
| **Resources** | Patients (662) |
| **Major fixes** | UPID validation; phone normalization; referral scope; OperationOutcome parsing |

**Documentation:** `docs/PHASE2.md`, `docs/PHASE2_BULK_COMPLETION.md`, `docs/PHASE2_LIVE_VALIDATION.md`

---

## Phase 1 — Generation Pipeline

| Field | Value |
|-------|-------|
| **Date** | 2026-06-28 |
| **Git tag** | — |
| **Features** | Encounter generation reset and pipeline foundation |
| **Resources** | encounter_main + encounter_patients UUID generation |
| **Major fixes** | Referral scope in generators; pipeline guard; deprecated legacy batches |

**Documentation:** `docs/PHASE1.md`, `docs/PHASE1_PIPELINE.md`, `docs/PHASE1_ROLLBACK.md`

---

## Pre-rebuild (legacy)

| Field | Value |
|-------|-------|
| **Status** | Deprecated |
| **Components** | `UploadEncounterController.php`, legacy batches in `app/` and `rhie/` |
| **Issues** | Monolithic controller; incorrect FHIR structures; status updated before HTTP success; no validation |

Legacy code frozen at Phase 1 cutover. Not used by v1.0.0 pipeline.

---

## Upload totals by release

| Release | Cumulative FHIR resources |
|---------|----------------------------:|
| Phase 2 | 662 |
| Phase 3 | 740 |
| Phase 4 | 818 |
| Phase 5 | 895 |
| Phase 6 | 1,675 |
| Phase 7 | 1,749 |
| Phase 8 | 1,778 |
| Phase 9 | 1,822 |
| Phase 10 | 1,897 |
| **v1.0.0 + Phase 10** | **1,897** |

---

## Git commit milestones

| Commit | Description |
|--------|-------------|
| `7b8800e0` | Phase 1: RHIE rebuild foundation |
| `43bf71fe` | Phase 3: Visit Encounter rebuild complete |
| `8a1a8b87` | Phase 2: Patient upload architecture |
| `3241ba74` | Phase 6: Vital sign observation |
| `bfa36990` | Phase 7: Condition endpoint |
| `c3bd21cc` | Phase 8: Laboratory endpoints |
| `8cb5f1e3` | Phase 9: Medication endpoints |

---

## Frozen phases policy

Phases 1–9 are **FROZEN** as of v1.0.0. Phase 10 is **Production Complete** as of 2026-07-20. No modifications unless a critical production defect is discovered. Defects must be documented before fixing.
