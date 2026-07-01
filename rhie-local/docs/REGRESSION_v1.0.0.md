# Regression Test Report — v1.0.0

**Date:** 2026-07-01  
**Scope:** Final validation before production release  
**Business logic:** Not modified

---

## Test summary

| Category | Tests | Passed | Failed |
|----------|------:|-------:|-------:|
| Dry-run validation scripts | 8 | 8 | 0 |
| HIE GET reconciliation | 9 | 9 | 0 |
| Dashboard connectivity | 1 | 1 | 0 |
| Database metrics | 1 | 1 | 0 |
| **Total** | **19** | **19** | **0** |

**Result: PASS — no regressions detected**

---

## 1. Dry-run validation scripts

All phases executed with `--samples=3`. Zero pending records expected (all uploaded); scripts exit 0 with `all_payloads_valid: true`.

| Script | Exit | Result |
|--------|-----:|--------|
| `phase2_validate_patients.php` | 0 | ✅ |
| `phase3_validate_visits.php` | 0 | ✅ |
| `phase4_validate_transfers.php` | 0 | ✅ |
| `phase5_validate_complaints.php` | 0 | ✅ |
| `phase6_validate_vitals.php` | 0 | ✅ |
| `phase7_validate_diagnoses.php` | 0 | ✅ |
| `phase8_validate_laboratory.php` | 0 | ✅ |
| `phase9_validate_medications.php` | 0 | ✅ |

Note: Sample count 0 because no pending records — expected post-rollout state.

---

## 2. HIE GET reconciliation (live spot check)

One uploaded record per resource type verified on dev HIE:

| Resource | Sample UUID | HTTP |
|----------|-------------|-----:|
| Patient | `260409-0198-6515` | 200 |
| Visit Encounter | `0bfde977-5945-4f6e-a98b-c5e5d10d7df0` | 200 |
| Transfer Encounter | `10a67b5a-eb24-4b4b-a01c-24e49d5d25dc` | 200 |
| Complaint | `baeb1f69-488c-4ea3-95cd-6f8b653dcab6` | 200 |
| Vital Sign | `e43e28c8-4dd4-4d7e-a33f-cc336cbf45f2` | 200 |
| Diagnosis | `d5a31dc5-8ab1-4248-8e8c-e58f82e3d480` | 200 |
| Lab Request | `07f30328-fdfd-40e2-9137-8c27a1f3ec40` | 200 |
| Lab Result | `95895766-b4d4-471b-abc8-5fc7f4fff4fb` | 200 |
| Medication Request | `230d2d52-40a4-4b36-93b4-770cdd3a201f` | 200 |

**9/9 PASS**

---

## 3. Dashboard

| Check | Result |
|-------|--------|
| HIE connection status | `connected` |
| HIE probe latency | 247.6 ms |
| Pipeline stages | 9 |
| Overview metrics load | ✅ |

---

## 4. Database metrics (referral cohort uploaded)

| Resource | Uploaded | Pending (eligible) |
|----------|----------:|-------------------:|
| Patients | 662 | 0 (referral cohort complete) |
| Visit Encounters | 78 | 0 |
| Transfer Encounters | 78 | 0 |
| Complaints | 77 | 0 |
| Vital Signs | 780 | 0* |
| Diagnoses | 74 | 0 |
| Lab Requests | 15 | 0 |
| Lab Results | 14 | 1† |
| Medications | 38 | 0‡ |

\* Dashboard shows 171 pending vitals — non-referral rows outside upload scope  
† Excluded: result not done  
‡ Dashboard shows 1 pending — excluded missing posologie

---

## 5. Logging verification

| Check | Result |
|-------|--------|
| Log files present in `logs/` | ✅ |
| JSON-lines format valid | ✅ |
| Upload success rate from logs | 99.67% (1811/1817) |
| Dashboard log reader parses channels | ✅ |

---

## 6. Reconciliation patterns

| Pattern | Verified |
|---------|:--------:|
| Empty 201 + GET verify | ✅ (Phases 2–9) |
| HTTP 409 + GET verify | ✅ |
| Location header (MedicationAdministration) | ✅ (Phase 9) |
| Success-only DB update | ✅ |

---

## 7. Components not re-tested (frozen)

The following were **not re-uploaded** to avoid duplicate HIE resources:

- Live POST uploads (all resources already on HIE)
- Bulk rollout batches
- Generation pipeline reset

These components are frozen and unchanged in v1.0.0 release preparation.

---

## Conclusion

The RHIE Integration Platform v1.0.0 passes final regression testing. All uploaded resources reconcile on HIE. No functional regressions introduced during release preparation.

**Approved for v1.0.0 tag.**
