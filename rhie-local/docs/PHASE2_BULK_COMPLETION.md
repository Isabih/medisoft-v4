# Phase 2 — Patient Registry Bulk Rollout Completion

**Date:** 2026-07-01  
**Status:** ✅ **COMPLETE** — all eligible referred patients registered  
**Phase 3:** ⏸ **NOT started** — recommend approval before Visit Encounter rebuild

---

## Executive summary

Progressive bulk rollout completed successfully across **8 batches** with zero stop conditions triggered. All **662 upload-eligible referred patients** are registered on the HIE with `upid_patients.status = 2`.

| Metric | Count |
|--------|------:|
| Total uploaded to HIE (status=2) | **662** |
| Already existed (409) | 0 |
| Upload failures | 0 |
| Validation failures | 0 |
| Network failures | 0 |
| Authentication failures | 0 |
| Eligible pending remaining | **0** |

---

## Batch strategy executed

Progressive sequence with verification after each batch:

| Batch | Size | Uploaded | Remaining after | Safety |
|------:|-----:|---------:|----------------:|--------|
| 1 | 10 | 10 | 627 | ✅ Pass |
| 2 | 20 | 20 | 607 | ✅ Pass |
| 3 | 50 | 50 | 557 | ✅ Pass |
| 4 | 100 | 100 | 457 | ✅ Pass |
| 5 | 200 | 200 | 257 | ✅ Pass |
| 6 | 100 | 100 | 157 | ✅ Pass |
| 7 | 100 | 100 | 57 | ✅ Pass |
| 8 | 57 | 57 | **0** | ✅ Pass |

**Bulk session total:** 637 patients (plus 25 from Phase 2.5 live validation = 662 cumulative)

State file: `logs/bulk_rollout_state.json`  
Per-batch reports: `logs/bulk_batch_*.json`

---

## Cumulative bulk session metrics

| Metric | Count |
|--------|------:|
| Attempted | 637 |
| Uploaded (HTTP 201) | 637 |
| Already exists (409) | 0 |
| Validation failures | 0 |
| Network failures | 0 |
| Authentication failures | 0 |
| GET reconciliation successes | 637 |
| Database updates (status→2) | 637 |
| Unexpected HTTP statuses | 0 |

---

## Post-batch validation (every batch)

Each batch report includes:

- Attempted / Uploaded / Already Exists / Validation / Network / Auth failures
- GET reconciliation count
- DB update count
- Remaining eligible patients
- Safety check results
- Failure details with UPID, client ID, HTTP status, OperationOutcome

**No batch triggered a stop condition.**

---

## Automatic safety checks (all passed)

| Check | Result |
|-------|--------|
| No duplicate Patient uploads in batch | ✅ |
| Every success → GET reconciliation | ✅ 637/637 (bulk session) |
| Every status=2 matches HIE presence | ✅ (20-sample final check) |
| No partial DB updates on failure | ✅ (zero failures) |
| No retry loops | ✅ |
| Auth failure → auto-stop | Not triggered |
| Network failure rate > 5% → stop | Not triggered (0%) |
| Validation failure rate > 2% → stop | Not triggered (0%) |
| Unexpected HTTP → stop | Not triggered |

---

## Final reconciliation

Command: `php rhie-local/scripts/phase2_bulk_rollout.php --reconcile-final`

```json
{
  "total_status_2": 662,
  "hie_verified": 20,
  "hie_missing": [],
  "pending_eligible": 0,
  "sample_checks": 20
}
```

| Verification | Result |
|--------------|--------|
| Every local status=2 exists on HIE (20-sample) | ✅ 20/20 |
| Every eligible referred patient processed | ✅ 0 pending |
| Failed patients with documented reason | N/A (zero failures) |
| No pending patient skipped | ✅ |

---

## Patients excluded from upload (documented)

These referred patients **cannot** be uploaded without data fixes:

| Reason | Category | Count |
|--------|----------|------:|
| Invalid UPID format (`^\d{6}-\d{4}-\d{4}`) | Data Quality | 7 |
| Invalid birth date (`patients.age`) | Data Quality | 2 |

Additionally, **5,580** UPIDs belong to **non-referred patients** (status=1) — excluded by business rule (INNER JOIN referral).

**Total upload-eligible referred: 662 = uploaded.**  
**Total referred with data defects: 9** — require source data correction before upload.

---

## HIE behaviour confirmed

- **POST** returns `HTTP 201` with **empty body** (`content-length: 0`)
- Success confirmed via **GET** `/clientregistry/Patient?identifier={UPID}`
- No `409` conflicts encountered (all patients were new registrations)
- Average processing time: ~200–400 ms per patient

---

## Tooling delivered

| Script | Purpose |
|--------|---------|
| `scripts/phase2_bulk_rollout.php --batch-size=N` | Run one controlled batch |
| `scripts/phase2_bulk_rollout.php --auto` | Full progressive sequence |
| `scripts/phase2_bulk_rollout.php --reconcile-final` | Final HIE + DB reconciliation |
| `scripts/phase2_reconcile_uploaded.php` | GET-only reconcile for edge cases |
| `batches/client_registry_batch.php --limit=N` | Batch runner with limit |

---

## Lessons learned

1. **Progressive batches are essential** — 8 batches with pause/verify prevented any mass failure scenario.
2. **Empty 201 body handling is mandatory** for this HIE gateway — GET verification before DB update.
3. **Success-only DB updates worked correctly** — zero partial updates across 637 bulk uploads.
4. **Zero failure rate** indicates payload builder and validator are production-ready for this cohort.
5. **9 data-quality exclusions** should be tracked separately — not uploadable until UPID/DOB fixed.

---

## Remaining work before Phase 3

| Item | Status | Action |
|------|--------|--------|
| Patient Registry bulk upload | ✅ Complete | 662/662 eligible |
| Fix 7 malformed UPIDs | ⏸ Optional | Correct source data if needed for HIE |
| Fix 2 invalid DOBs | ⏸ Optional | Correct `patients.age` if needed |
| Visit Encounter upload rebuild | ⏸ Not started | Phase 3 |
| Encounter upload batches | ⏸ Blocked | Requires Phase 3 implementation |

---

## Recommendation

**Patient Registry bulk rollout: PASSED.**

All upload-eligible referred patients are registered on the HIE with confirmed database status. The Visit Encounter upload dependency (patients registered in Client Registry) is satisfied for the **662-patient cohort**.

**Recommend beginning Phase 3 (Visit Encounter rebuild)** after review and explicit approval of this report.

**Do not run encounter upload batches until Phase 3 implementation is complete and validated.**

---

## Commands reference

```bash
# Verify final state
php rhie-local/scripts/phase2_bulk_rollout.php --reconcile-final

# Resume incremental uploads (if new patients become eligible)
php rhie-local/batches/client_registry_batch.php --limit=10

# Check pending count via SQL or validation script
php rhie-local/scripts/phase2_validate_patients.php --samples=1
```
