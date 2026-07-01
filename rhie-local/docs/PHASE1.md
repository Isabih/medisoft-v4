# RHIE Rebuild — Phase 1: Reset Plan & Pipeline Foundation

**Branch:** `rhie-rebuild`  
**Cutover date:** `2026-06-28`  
**Spec:** `rhie-local/docs/swagger.yaml`  
**Reset SQL (review only):** `rhie-local/sql/phase1_reset_for_review.sql`

---

## Problem

The current `rhie-local` pipeline has inconsistent derived data (`encounter_main`, `encounter_patients`), split date configuration in `generate_encounters_batch.php`, duplicate stages in `master_batch.php`, and observation uploads wired only to `E_TRANSFER` (zero rows in production DB). A clean regeneration from `2026-06-28` is required before rebuilding Swagger-compliant uploaders.

## Business rules preserved

| Rule | Status |
|------|--------|
| Only referred patients are RHIE-eligible | **Preserved** — `RhieReferralScope` + all batch SQL retain `INNER JOIN referral` |
| `INNER JOIN referral` in Patient Registry | **Not removed** — intentional filter |
| Source clinical data never deleted | **Preserved** — reset SQL only clears tracking flags |

---

## Table classification

### Derived — TRUNCATE and regenerate

| Table | Reason |
|-------|--------|
| `encounter_main` | Generated from `clientts` / transfer logic; stores HIE encounter UUIDs |
| `encounter_patients` | Generated from vitals, diags, orders, labs, referrals; stores observation UUIDs |

Every regenerated row receives a **new UUID** during Phase 1 generation.

### Source — reset `rhie_status` only (referred patients, date ≥ cutover)

| Table | Column | Generation reads |
|-------|--------|------------------|
| `clientts` | `rhie_status` | `generateEncountersVisit()` — `rhie_status = 0` |
| `vital_sign` | `rhie_status` | complaint + vital generators — `rhie_status = 0` |
| `diag_client` | `rhie_status` | `generateDiagEncounters()` — `rhie_status = 0` |
| `lab_results` | `rhie_status` | `generateLabEncounters()` — `rhie_status = 0` |
| `orders` | `rhie_status` | lab request + medication generators — `rhie_status = 0` |
| `ncds` | `rhie_status` | NCD generators (disabled in batch for now) |
| `referral` | `rhie_status` | `generateReferralEncounters()` |

### Registry — reset `upid_patients.status`

| Table | Action |
|-------|--------|
| `upid_patients` | Set `status = 1` (retry) for referred patients where `status IN (2,3)` so Client Registry re-uploads |

### Legacy — do not use in rebuild

| Table | Note |
|-------|------|
| `encounters` | Old pipeline; contains corrupted `encount_id` values. **Not truncated** by default. `rhie-local` uses `encounter_main` / `encounter_patients`. |

---

## Status code reference

### `rhie_status` (encounter_main, encounter_patients, source tables)

| Value | Meaning |
|------:|---------|
| 0 | Legacy / skip |
| 1 | Successfully uploaded to HIE |
| 2 | Pending upload |
| 3 | Error |

### `upid_patients.status`

| Value | Meaning |
|------:|---------|
| 0 | Pending |
| 1 | Generated / retry |
| 2 | Uploaded to Client Registry |
| 3 | Error |

---

## Reset impact (gisenyi_198, analysis executed against dump)

| Action | Rows affected |
|--------|---------------|
| TRUNCATE `encounter_main` | 279 → 0 |
| TRUNCATE `encounter_patients` | 361 → 0 |
| Reset `clientts` (referred, ≥ cutover) | ~78 |
| Reset `vital_sign` | ~1,030 |
| Reset `diag_client` | ~196 |
| Reset `lab_results` | ~15 |
| Reset `orders` | ~406 |
| Reset `ncds` | ~29 |
| Reset `referral` | ~79 |
| Reset `upid_patients.status` | ~1 |

**Post-reset generation pool (referred, ≥ 2026-06-28):** ~78 visits, ~912 vitals, ~196 diags, etc.

---

## Pipeline repair (this phase)

### Fixed: `master_batch.php`

**Before:** Duplicate `upload_visit_ref_encounters_batch.php` and `upload_encounters_batch.php` entries; observation upload only for `E_TRANSFER`.

**After — correct order:**

1. `client_registry_batch.php` — Patient Registry (referred only)
2. `generate_encounters_batch.php` — encounter generation (unified cutover date)
3. `upload_visit_encounters_batch.php` — Visit Encounter upload
4. `upload_visit_ref_encounters_batch.php` — Transfer Encounter upload (when enabled)
5. `upload_observations_batch.php` — Observations for uploaded visits (NEW)
6. Child batches no longer call `exit()` when empty (master batch continues)

### Fixed: `generate_encounters_batch.php`

**Before:** `$generate_from = date('Y-m-d')` for observations vs `$start_from = '2026-06-20'` for visits.

**After:** Single `$startDate` from `config/rebuild.php` (`2026-06-28`). Added `generateReferralEncounters()` call.

### New files

| File | Purpose |
|------|---------|
| `config/rebuild.php` | Cutover date, status constants |
| `lib/RhieStatus.php` | Canonical status codes + HTTP success check |
| `lib/RhieReferralScope.php` | **Business rule** SQL helpers |
| `lib/RhieLogger.php` | JSON-lines upload logging (used from Phase 2+) |
| `sql/phase1_reset_for_review.sql` | Reset script for DBA review |
| `batches/upload_observations_batch.php` | Observation upload trigger for `VISIT_ENCOUNTER` |

---

## Swagger sections referenced (Phase 1 — generation only)

Generation prepares rows for these resources (upload rebuilt in Phases 2–9):

| Resource | Swagger path | Phase |
|----------|-------------|-------|
| Patient | `/clientregistry/Patient` | 2 |
| Visit Encounter | `/Encounter` POST | 3 |
| Transfer Encounter | `/Encounter/transfer` POST | 4 |
| Complaint Observation | `/Observation/consultation` POST | 5 |
| Vital Observation | `/Observation/vital-signs` POST | 6 |
| Condition | `/Condition` POST | 7 |
| Lab Result | `/Observation/lab-results` POST | 8 |
| Lab Request | `/ServiceRequest/lab` POST | 8 |
| MedicationRequest | `/MedicationRequest` POST | 9 |

---

## Upload rule (all phases)

**Never** set `rhie_status = 1` or `upid_patients.status = 2` until:

1. HTTP status is 200 or 201
2. Response body parsed (no `OperationOutcome` error)
3. Success logged via `RhieLogger`

Existing premature updates in controllers will be replaced in Phases 2–9.

---

## Next steps

1. **Review** `sql/phase1_reset_for_review.sql` with DBA / facility admin
2. **Execute** reset SQL on test DB when approved
3. **Run** `php rhie-local/batches/generate_encounters_batch.php` to populate derived tables
4. **Proceed** to Phase 2 — Patient Registry rebuild

---

## Test plan (after reset SQL approved)

```bash
# 1. Execute reset SQL (when approved)
mysql -u root gisenyi_198 < rhie-local/sql/phase1_reset_for_review.sql

# 2. Generate encounters
php rhie-local/batches/generate_encounters_batch.php

# 3. Verify counts
mysql -u root gisenyi_198 -e "
  SELECT type, COUNT(*) FROM encounter_main GROUP BY type;
  SELECT type, COUNT(*) FROM encounter_patients GROUP BY type;
  SELECT rhie_status, COUNT(*) FROM encounter_patients GROUP BY rhie_status;
"
```

Expected: `encounter_main` VISIT_ENCOUNTER rows for referred visits ≥ 2026-06-28; `encounter_patients` rows for complaint, vital_sign, diagnostic, lab, lab_request, MEDICINE_ENCOUNTER, referral with `rhie_status = 2`.
