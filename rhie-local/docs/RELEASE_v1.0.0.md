# Release Notes — RHIE Integration Platform v1.0.0

**Release date:** 2026-07-01  
**Git tag:** `v1.0.0` (pending)  
**Status:** Production Ready  
**Facility validated:** GISENYI (FOSAID 198)

---

## Overview

v1.0.0 is the first production release of the RHIE Integration Platform — a complete rebuild of Medisoft's Rwanda HIE upload pipeline. All nine implementation phases are complete, validated against the dev HIE, and frozen.

**No new features in this release.** This release packages stable upload functionality with comprehensive documentation for production deployment.

---

## Features

### Generation pipeline (Phase 1)
- Clean encounter UUID generation from cutover date
- Referral-scoped eligibility (`RhieReferralScope`)
- Pipeline guard blocking legacy parallel writers
- Verification SQL (`phase1_verify.sql`)

### Upload pipeline (Phases 2–9)

| Phase | FHIR Resource | Endpoint |
|------:|---------------|----------|
| 2 | Patient | `/clientregistry/Patient` |
| 3 | Visit Encounter | `/shr/Encounter` |
| 4 | Transfer Encounter | `/shr/Encounter/transfer` |
| 5 | Complaint Observation | `/shr/Observation/consultation` |
| 6 | Vital Signs | `/shr/Observation/vital-signs` |
| 7 | Condition (Diagnosis) | `/shr/Condition` |
| 8 | Lab ServiceRequest | `/shr/ServiceRequest/lab` |
| 8 | Lab Observation | `/shr/Observation/lab-results` |
| 9 | MedicationRequest | `/shr/MedicationRequest` |
| 9 | MedicationAdministration | `/shr/MedicationAdministration` |

### Operations dashboard (Phase 3.5)
- Real-time metrics from database
- HIE connectivity health probe
- Upload activity from structured logs
- Pipeline dependency visualization
- Auto-refresh UI

### Cross-cutting capabilities
- Swagger-compliant payload builders and validators
- GET reconciliation after every POST
- Success-only database status updates
- Structured JSON-lines logging (`RhieLogger`)
- HTTP 409 and empty-body 201 handling
- Staged rollout support (`--dry-run`, `--limit=N`)

---

## Architecture

```
Medisoft DB → Generation → Upload Controllers → HIE API
                    ↓              ↓
              encounter_*     RhieLogger → logs/
                    ↓
              Dashboard (read-only metrics)
```

See `docs/ARCHITECTURE.md` for detailed diagrams.

---

## Upload statistics (GISENYI dev HIE)

| Resource | Uploaded |
|----------|----------:|
| Patients | 662 |
| Visit Encounters | 78 |
| Transfer Encounters | 78 |
| Complaint Observations | 77 |
| Vital Sign Observations | 780 |
| Diagnosis Conditions | 74 |
| Lab ServiceRequests | 15 |
| Lab Result Observations | 14 |
| MedicationRequests | 38 |
| MedicationAdministrations | 6 |
| **Total FHIR resources** | **1,822** |

### Excluded records (by design)

| Resource | Count | Reason |
|----------|------:|--------|
| Complaint | 1 | Missing complaint text |
| Lab result | 1 | Result not done (`pos_neg_result = 4`) |
| Medication | 1 | Missing posologie |

### Performance

| Metric | Value |
|--------|------:|
| Upload success rate | 99.67% |
| Average upload time (overall) | ~1,200 ms |
| Average HIE API latency | ~650 ms |
| Dashboard HIE probe latency | ~248 ms |

---

## Lessons learned

1. Swagger is the authority — legacy code was frequently wrong
2. Terminology mapping always required (SNOMED, LOINC, ICD-11)
3. GET reconciliation is mandatory — POST body unreliable
4. Staged rollout (dry-run → limit=1/5/10 → bulk) prevents mass failures
5. Parent dependency chain must be enforced in SQL and live HIE checks
6. HIE may assign server-side IDs (MedicationAdministration Location header)

---

## Known limitations

1. Hardcoded HIE credentials in `config/hie.php` — migrate to environment variables
2. `verify_ssl => false` for dev HIE — enable for production
3. `display_errors = 1` on 17 API/batch files — disable for production
4. Dashboard has no authentication — restrict by network or HTTP auth
5. `master_batch.php` does not orchestrate Phases 6–9 — separate cron required
6. Hardcoded practitioner (`MS-PRAC-0025-001`) and insurance coverage
7. Legacy `UploadEncounterController.php` remains in repo (frozen, unused)
8. Curated mappers must be extended for new products/diagnoses/lab tests

---

## Future roadmap (post-v1.0.0)

| Item | Priority |
|------|----------|
| Environment variable credential management | High |
| SSL verification enabled | High |
| Dashboard authentication | High |
| Extend master_batch for Phases 6–9 | Medium |
| Multi-facility practitioner/location mapping | Medium |
| MedicationDispense support | Low |
| Connection pooling in RhieHieClient | Low |
| Automated regression test suite | Medium |

**No features from this roadmap are included in v1.0.0.**

---

## Breaking changes

### From legacy RHIE pipeline

| Change | Impact |
|--------|--------|
| Legacy `UploadEncounterController` no longer used | Use Phase N batch scripts |
| Observation uploads split by type | Separate batches per resource |
| Lab requires ServiceRequest before Observation | Two-step upload |
| Medication requires MedicationRequest for all meds | Including injections |
| Status updated only after GET verify | Pending may persist until reconciliation succeeds |
| Referral scope enforced everywhere | Non-referred patients excluded |

### Database semantics (unchanged from Phase 1)

| Table | Column | Value | Meaning |
|-------|--------|------:|---------|
| encounter_patients | rhie_status | 1 | Uploaded |
| encounter_patients | rhie_status | 2 | Pending |
| upid_patients | status | 2 | Uploaded to Client Registry |

---

## Documentation included

| Document | Purpose |
|----------|---------|
| `ARCHITECTURE.md` | System diagrams |
| `CONFIGURATION.md` | All config options |
| `CODE_AUDIT.md` | Repository audit |
| `SECURITY_REVIEW.md` | Security assessment |
| `PERFORMANCE.md` | Performance metrics |
| `OPERATIONS_MANUAL.md` | Daily operations |
| `DEPLOYMENT_GUIDE.md` | Production deploy |
| `TROUBLESHOOTING_GUIDE.md` | Error resolution |
| `API_DIFFERENCES.md` | HIE vs swagger |
| `RHIE_RELEASE_HISTORY.md` | Phase history |
| `PROJECT_REPORT.md` | Full project report |
| `PHASE{1-9}.md` | Per-phase documentation |

---

## Upgrade from development

1. Tag checkout: `git checkout v1.0.0`
2. Configure production HIE credentials
3. Run `phase1_verify.sql`
4. Configure cron per Operations Manual
5. Restrict dashboard access
6. Monitor first 24 hours

---

## Contributors

Built through phased rebuild (Phases 1–9) with validation against Rwanda MOH dev HIE.

---

**Phase 9 and all prior phases are FROZEN in v1.0.0.**
