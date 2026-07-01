# RHIE Integration Rebuild — Master Plan

**Branch:** `rhie-rebuild`  
**Authoritative spec:** [`docs/swagger.yaml`](swagger.yaml)  
**Business rule:** Only patients in `referral` are RHIE-eligible (`INNER JOIN referral` — intentional, preserved).

## Phases

| Phase | Scope | Status |
|------:|-------|--------|
| 1 | Reset SQL (review), pipeline orchestration, encounter generation | **In progress** |
| 2 | Patient Registry (`POST /clientregistry/Patient`) | Pending |
| 3 | Visit Encounter (`POST /shr/Encounter`) | Pending |
| 4 | Transfer Encounter (`POST /shr/Encounter/transfer`) | Pending |
| 5 | Complaint (`POST /shr/Observation/consultation`) | Pending |
| 6 | Vital Signs (`POST /shr/Observation/vital-signs`) | Pending |
| 7 | Diagnosis (`POST /shr/Condition`) | Pending |
| 8 | Laboratory result + request | Pending |
| 9 | MedicationRequest (+ Administration if required) | Pending |

## Cutover

- **Start date:** `2026-06-28` (`config/rebuild.php`)
- **Reset script:** `sql/phase1_reset_for_review.sql` — **not executed until approved**

## Pipeline order (`master_batch.php`)

1. Client Registry  
2. Generate encounters (new UUIDs)  
3. Upload visits  
4. Upload transfers (optional)  
5. Upload observations  

## Rules (all phases)

- Never mark uploaded until HIE returns 200/201 and response validates  
- Log every upload via `RhieLogger` (JSON-lines)  
- Referred-patient filter on every batch (`RhieReferralScope`)  
- One resource validated completely before starting the next phase  

See [`docs/PHASE1.md`](PHASE1.md) for Phase 1 details.
