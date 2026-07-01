# RHIE Rebuild — Phase 1 Pipeline Authority

**Authoritative pipeline:** `rhie-local/batches/master_batch.php`  
**Authoritative generation:** `rhie-local/batches/generate_encounters_batch.php`  
**Authoritative controller:** `rhie-local/controllers/EncounterController.php`  
**Authoritative model:** `rhie-local/models/EncounterModel.php`  
**Realtime path:** `rhie-local/services/RealtimeTransferService.php`

Legacy writers are blocked by `rhie-local/lib/RhiePipelineGuard.php` unless `RHIE_ALLOW_LEGACY_WRITERS=1`.

---

## Business rule: referred patients only

All generation SQL in `rhie-local/controllers/EncounterController.php` uses  
`RhieReferralScope::joinReferral()` → `INNER JOIN referral r ON r.client_id = … AND r.deleted = 0`.

| Generator | Referral enforcement |
|-----------|---------------------|
| `generateEncountersVisit()` | INNER JOIN referral |
| `generateEncountersTransfer()` | INNER JOIN referral |
| `generateComplaintEncounters()` | INNER JOIN referral |
| `generateVitalSignEncounters()` | INNER JOIN referral |
| `generateDiagEncounters()` | INNER JOIN referral *(fixed Phase 1 gap)* |
| `generateLabRequestEncounters()` | INNER JOIN referral *(fixed)* |
| `generateLabEncounters()` | INNER JOIN referral *(fixed)* |
| `generateEncountersFromOrders()` | INNER JOIN referral *(fixed)* |
| `generateVitalNCDsEncounters()` | INNER JOIN referral *(fixed)* |
| `generatePlaintesNCDsEncounters()` | INNER JOIN referral *(fixed)* |
| `generateDiagnosticNCDsEncounters()` | INNER JOIN referral *(fixed)* |
| `generateReferralEncounters()` | FROM referral (inherently referred) |
| `ensureVisitEncounterForClient()` | INNER JOIN referral *(fixed)* |
| `ensureReferralEncounterForClient()` | Queries referral with `deleted = 0` |

**Documented exception:** None. E_TRANSFER still requires a referred patient via INNER JOIN; it additionally requires `clientts.rhie_status = 1` from prior visit generation.

---

## Writer audit — encounter_main / encounter_patients

### Authoritative (KEEP)

| Path | Role |
|------|------|
| `rhie-local/models/EncounterModel.php` | INSERT into derived tables |
| `rhie-local/controllers/EncounterController.php` | Batch + ensure* generation |
| `rhie-local/services/RealtimeTransferService.php` | Post-referral-save generation |
| `rhie-local/models/UploadEncounterModel.php` | UPDATE rhie_status only (not new clinical data) |

### Deprecated / disabled (DO NOT USE)

| Path | Action taken |
|------|--------------|
| `app/batch/batch_master.php` | Aborts via `RhiePipelineGuard` |
| `app/batch/generate_encounters_batch.php` | Aborts via `RhiePipelineGuard` |
| `rhie/batches/generate_encounters_batch.php` | Aborts via `RhiePipelineGuard` |
| `rhie/batches/master_batch.php` | Aborts via `RhiePipelineGuard` |
| `app/models/EncounterModel.php` | INSERT blocked unless `RHIE_ALLOW_LEGACY_WRITERS=1` |
| `rhie/models/EncounterModel.php` | INSERT blocked unless legacy flag set |
| `app/controllers/EncounterController.php` | Blocked at model layer on write |
| `rhie/controllers/EncounterController.php` | Blocked at model layer on write |
| `rhie/services/RealtimeTransferService.php` | Re-exports `rhie-local` implementation |

### Not derived-table writers (no action)

| Path | Notes |
|------|-------|
| `app/models/Orders.php` → `encounters` | Legacy table, not `encounter_main` |
| `app/api/order_drugs.php` | Writes to `encounters` (legacy), not rebuild path |
| `settings/resets/rhie_status.php` | Admin status reset only |

### Read-only API paths (no INSERT)

`rhie-local/api/get_*_encounter_api.php` — read/upload orchestration, generation via batch only.

Legacy `rhie/api/*` and `app/api/*` encounter APIs remain for HMIS compatibility but cannot INSERT into derived tables without legacy flag.

---

## Phase 1 gap fixes (this review)

1. **Referral consistency** — all LEFT JOIN referral replaced with `RhieReferralScope::joinReferral()` in `EncounterController.php`.
2. **Pipeline guard** — `RhiePipelineGuard.php` blocks legacy INSERT paths.
3. **Batch deprecation** — `app/` and `rhie/` generate/master batches abort with clear message.
4. **Realtime path** — moved to `rhie-local/services/RealtimeTransferService.php`; `ReferralController` updated.
5. **Verification** — `phase1_verify.sql` extended with fail-loud `SIGNAL` on any issue.
6. **Dry run** — `rhie-local/scripts/phase1_dry_run.py` simulates regeneration from dump.

---

## Derived table safety (post-fix)

`encounter_main` and `encounter_patients` remain **fully derived** with a single write pipeline.

**Safe to truncate when:**
- Backup taken (`docs/PHASE1_ROLLBACK.md`)
- Legacy batches/cron disabled
- Regeneration via `rhie-local/batches/generate_encounters_batch.php` only
- HIE UUID remapping accepted for previously uploaded encounters

**Not lost on truncate:** clinical source data (`clientts`, `vital_sign`, `orders`, etc.)

**Lost on truncate:** local UUID staging + upload timestamps (regenerated on batch run)

---

## Verification & dry run

```bash
# Dry run (no DB)
python3 rhie-local/scripts/phase1_dry_run.py db/gisenyi_198.sql

# Post-regeneration verify (when approved)
mysql -u USER -p DATABASE < rhie-local/sql/phase1_verify.sql
```

Verification script calls `SIGNAL SQLSTATE '45000'` if any check fails.
