# Code Audit — RHIE Integration Platform v1.0.0

**Audit date:** 2026-07-01  
**Scope:** `/opt/lampp/htdocs/hie/medisoft/rhie-local`  
**Method:** Static analysis, grep, directory inventory, git status review  
**Business logic:** Not modified during this audit

---

## Summary

| Category | Count | Severity |
|----------|------:|----------|
| Active PHP files | 154 | — |
| Legacy / archive files | 8 | Medium |
| Deprecated wrappers (still callable) | 4 | Low |
| Dev / QA scripts | 20 | Low (exclude from prod deploy) |
| `display_errors = 1` occurrences | 17 | Medium |
| TODO / FIXME markers | 0 | — |
| Debug dumps (`var_dump`, `print_r`, `dd`) | 0 | — |

The upload pipeline (Phases 1–9) is structurally sound. Legacy monolith code remains but is **not invoked** by current batch scripts. Primary release risks are **credential management**, **`display_errors` on APIs**, and **incomplete `master_batch.php` orchestration** (Phases 6–9 require separate cron entries).

---

## Active architecture (production path)

```
batches/
  generate_encounters_batch.php          Phase 1
  client_registry_batch.php              Phase 2
  upload_visit_encounters_batch.php      Phase 3
  upload_transfer_encounters_batch.php   Phase 4
  upload_complaint_observations_batch.php Phase 5
  upload_vital_sign_observations_batch.php Phase 6
  upload_diagnosis_conditions_batch.php  Phase 7
  upload_lab_service_requests_batch.php  Phase 8 (requests)
  upload_lab_result_observations_batch.php Phase 8 (results)
  upload_medications_batch.php           Phase 9

controllers/Upload*Controller.php        One per resource (Phases 2–9)
lib/Rhie*PayloadBuilder.php              FHIR builders
lib/Rhie*Validator.php                   Swagger validators
models/Get*Model.php                     Read + audit
models/*UploadModel.php                  Success-only writes
```

---

## Unused / dead code

### Archive folders (`traches/` — legacy copies)

| File | Recommendation |
|------|----------------|
| `controllers/traches/UploadEncounterController.php` | Exclude from production deploy |
| `controllers/traches/UploadVisitEncounterController.php` | Exclude |
| `controllers/traches/ConsentController copy.php` | Exclude |
| `batches/traches/generate_encounters_batch.php` | Exclude |
| `models/traches/GetEncounterModel.php` | Exclude |

### Duplicate / orphaned files

| File | Status | Notes |
|------|--------|-------|
| `controllers/UploadEncounterController.php` | Frozen legacy | ~778 lines; not referenced by any batch |
| `controllers/ConsentController copy.php` | Duplicate | Remove from production deploy |
| `views/dashboard.php` | Orphaned | Superseded by `ops-dashboard.php` |
| `test_payload_generation.php` | Dev harness | Exclude from production |
| `models/UploadEncounterModel.php` | Legacy | Used only by `upload_consult_encounters_batch.php` |
| `models/ClientRegistryModel.php` | `@deprecated` | Replaced by `PatientRegistryModel` |
| `controllers/ClientRegistryController.php` | `@deprecated` | Replaced by `UploadPatientController` |

### Deprecated batch wrappers (delegate to new batches)

| File | Delegates to |
|------|-------------|
| `upload_encounters_batch.php` | `upload_observations_batch.php` → complaint only |
| `upload_observations_batch.php` | `upload_complaint_observations_batch.php` |
| `upload_visit_ref_encounters_batch.php` | `upload_transfer_encounters_batch.php` |

These remain for backward compatibility. Production cron should call the Phase N batch files directly.

### Development / QA scripts (not production runtime)

All files under `scripts/`:

- `phase1_dry_run.py` — offline SQL dump analysis
- `phase{N}_validate_*.php` — dry-run payload validation
- `phase{N}_live_validation.php` — staged live upload tests
- `phase2_bulk_rollout.php`, `phase3_bulk_rollout.php` — one-off rollout utilities
- `phase2_reconcile_uploaded.php` — reconciliation utility

### Experimental batch

| File | Issue |
|------|-------|
| `batches/upload_consult_encounters_batch.php` | Hardcoded credentials, `client_id = 1` — **do not deploy** |

---

## Duplicate classes

| Class | Locations | Active |
|-------|-----------|--------|
| `ConsentController` | `controllers/ConsentController.php`, `controllers/consents/ConsentController.php` | Both exist; consent module separate from upload pipeline |
| `ConsentModel` | `models/ConsentModel.php`, `models/consents/ConsentModel.php` | Parallel implementations |

Upload pipeline classes are **not duplicated** — each Phase N resource has a single controller/model pair.

---

## Unused configuration

| File | Used by | Notes |
|------|---------|-------|
| `config/fhir.php` | Consent/consultation APIs only | Hardcoded dev credentials; not used by Phases 1–9 |
| `config/hie_client.php` | All upload controllers | Active |
| `config/batch_config.php` | Batch engine | Active |
| `config/rebuild.php` | Generation + status semantics | Active |
| `config/upid_filter.php` | Patient selection | Active |
| `config/date_helper.php` | Payload builders | Active |

Endpoint entries in `hie_client.php` for `observation_consultation` are used only by legacy/consultation paths, not Phases 5–9.

---

## Unused SQL

| File | Purpose | Production use |
|------|---------|----------------|
| `sql/phase1_verify.sql` | Read-only integrity checks | ✅ Run before/after deploy |
| `sql/phase1_reset_for_review.sql` | Destructive reset | ❌ Review only — never run in production |

No other SQL files exist in `rhie-local/sql/`.

---

## Debug statements

| Pattern | Found |
|---------|-------|
| `TODO` / `FIXME` / `HACK` / `XXX` | None |
| `var_dump` / `print_r` / `dd(` | None |
| `console.log` (JS) | None |
| `debug_backtrace` | 1 use in `batch_helpers.php` (metric attribution, not debug output) |
| `ini_set('display_errors', 1)` | **17 files** — see Security Review |

---

## `master_batch.php` gap

`master_batch.php` chains: registry → generate → visit → (optional transfer) → **complaint only**.

Phases 6–9 are **not** included. Production cron must schedule these batches separately (see Operations Manual).

---

## Git repository state

| Item | Status |
|------|--------|
| Uncommitted changes | Phase 9 medication stack + documentation |
| Git tags | None (`v1.0.0` pending) |
| `.gitignore` | Updated for v1.0.0 — logs excluded, docs included |
| Runtime logs in repo | 60+ log files present locally; excluded by `.gitignore` |

---

## Recommendations (no code changes in v1.0.0)

1. **Exclude** `traches/`, `test_payload_generation.php`, `upload_consult_encounters_batch.php` from production deploy package.
2. **Do not invoke** `UploadEncounterController.php` — all uploads go through Phase N controllers.
3. **Schedule** Phases 6–9 batches independently of `master_batch.php`.
4. **Track** `docs/` and `docs/swagger.yaml` in git (`.gitignore` updated).
5. **Address** `display_errors` and credential hardcoding before true production HIE (documented in Security Review — deferred to post-v1.0.0 hardening if no critical defect).

---

## Audit conclusion

The RHIE upload platform code is **production-ready for v1.0.0** with documented exclusions. No critical defects were found in Phases 1–9 upload logic. Legacy code is present but isolated. Recommended cleanup items are packaging and security hardening, not functional changes.
