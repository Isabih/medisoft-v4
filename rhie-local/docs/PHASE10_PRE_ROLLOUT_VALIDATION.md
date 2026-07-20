# Phase 10.5 — FULL_E_TRANSFER Pre-Rollout Validation

**Status:** ✅ Complete — pre-rollout gate passed; production rollout finished 2026-07-20  
**Script:** `scripts/phase10_aggregate_validation.php`  
**Auditor:** `lib/RhieFullTransferPreRolloutAuditor.php`  
**SQL reference:** `sql/phase10_integrity_audit.sql`

Run this phase **before** any live validation (`phase10_live_validation.php`) or bulk rollout (`upload_full_transfer_encounters_batch.php`).

---

## Objective

Provide complete confidence that every pending `FULL_E_TRANSFER`:

- Has no duplicate staging rows
- References exactly one uploaded `VISIT_ENCOUNTER` parent
- Has all local clinical dependencies present
- Builds a structurally valid FHIR payload
- Has acceptable serialized payload size
- Has Patient and Visit Encounter available on the HIE

If any blocking issue exists, **bulk rollout is blocked**.

---

## Validation architecture

```
phase10_aggregate_validation.php
        │
        ▼
RhieFullTransferPreRolloutAuditor
        │
        ├── 1. Database integrity audit (SQL + read model)
        ├── 2. Payload build + RhieFullTransferValidator
        ├── 3. Payload size measurement
        ├── 4. Placeholder detection
        └── 5. HIE dependency checks (GET Patient + GET Encounter)
        │
        ▼
JSON report → logs/phase10_aggregate_validation_{timestamp}.json
        │
        ▼
PRODUCTION READINESS PASS | FAIL
```

The auditor is **read-only**. It never POSTs encounters and never updates `rhie_status`.

---

## Usage

### Full pre-rollout audit (recommended)

```bash
php rhie-local/scripts/phase10_aggregate_validation.php
```

Requires database + HIE network access.

### Limit pending records audited (faster sample)

```bash
php rhie-local/scripts/phase10_aggregate_validation.php --limit=50
```

### Database + payload only (no HIE HTTP)

```bash
php rhie-local/scripts/phase10_aggregate_validation.php --skip-hie
```

**Note:** `--skip-hie` always results in **FAIL** for production readiness. HIE dependency validation is mandatory before rollout.

### JSON output only

```bash
php rhie-local/scripts/phase10_aggregate_validation.php --json
```

### Manual SQL audit

```bash
mysql medisoft < rhie-local/sql/phase10_integrity_audit.sql
```

---

## 1. Database integrity checks

### Duplicate encounters

Detects:

| Check | Criteria |
|-------|----------|
| By client + date | Same `client_id` + `date`, more than one `FULL_E_TRANSFER` |
| By referral | Same patient + referral + date, more than one row |

All duplicate groups are reported with `encount_ids`.

### Parent VISIT_ENCOUNTER

Every pending `FULL_E_TRANSFER` must have exactly one parent visit where:

| Issue | Detection |
|-------|-----------|
| Missing parent | No `VISIT_ENCOUNTER` row for client + date |
| Invalid parent UUID | `encount_id` fails UUID pattern |
| Parent not uploaded | `VISIT_ENCOUNTER.rhie_status ≠ 1` |
| Parent wrong type | Join matched wrong encounter type |

### Local dependency checks (per pending row)

| Dependency | Source |
|------------|--------|
| Patient | `patients` + `upid_patients` via read model |
| Referral | `referral` with `referral_reason_id` |
| Referral reason | Non-empty `referral_reason_id` |
| Practitioner | Non-empty practitioner id |
| Origin facility | `address.fosaid` |
| Destination facility | `reference_hospital.id` |
| Diagnosis | Primary `diagnostic` encounter_patients row |

Complaint and insurance are collected for payload building but are **optional** — absence does not block rollout unless payload build fails.

---

## 2. Payload validation

For **every pending** `FULL_E_TRANSFER`:

1. Load aggregate via `GetFullTransferEncounterModel::getAggregateByEncountId()`
2. Build payload via `RhieFullTransferPayloadBuilder::build()`
3. Validate via `RhieFullTransferValidator::validate()`

### Required FHIR fields verified

- `resourceType`, `id` (UUID)
- `status`, `class`, `type` (`FULL_E_TRANSFER`)
- `subject`, `participant`
- `period` (start + end)
- `location`, `hospitalization` (origin + destination)
- `partOf` → `Encounter/{visit_uuid}`
- `serviceType`, `reasonCode`, `diagnosis`, `length`
- Required extensions: transfer-type, vital-signs, lab-results, procedures-treatments, transport-type, source-system

### Placeholder detection

The auditor flags payloads containing known placeholder strings:

- `No vital signs recorded`
- `No laboratory results recorded`
- `No procedures recorded`
- `[To be filled from form]`

These are **blocking** for production readiness. Optional clinical sections should be omitted from extensions when empty, not filled with placeholders.

---

## 3. Payload size analysis

Each valid build is serialized to JSON and measured.

| Metric | Config key | Default |
|--------|------------|---------|
| Warn threshold | `payload_size_warn_bytes` | 256 KB |
| Max (blocking) | `payload_size_max_bytes` | 512 KB |

Report includes:

- Smallest payload
- Largest payload
- Average payload
- Per-record `payload_bytes` in JSON log

Oversized payloads (> max) block rollout.

---

## 4. HIE dependency validation

For each payload-ready pending record:

| Check | Method |
|-------|--------|
| Patient on HIE | `GET /clientregistry/Patient?identifier={UPID}` |
| Visit on HIE | `GET /shr/Encounter/{visit_encount_id}` |

Visit must be retrievable and `resourceType=Encounter` with matching `id`.

If either dependency is missing:

- Record is counted in `blocked_uploads`
- Upload would be skipped (same logic as upload controller)
- Rollout gate = **FAIL**

---

## 5. Aggregate report structure

The JSON log contains:

```json
{
  "full_transfer_summary": { "generated", "pending", "uploaded", "failed" },
  "integrity": { "duplicate_encounters", "parent_failures", "missing_*" },
  "payload": { "valid_payloads", "invalid_payloads", "average_payload_bytes", ... },
  "hie": { "patients_available", "visits_available", "ready_for_upload", "blocked_uploads" },
  "production_readiness": { "pass": true|false, "blocking_issues": { ... } }
}
```

---

## 6. Rollout gate

### PASS (exit code 0)

```
================================================
 PRODUCTION READINESS
================================================

 PASS

Ready for staged rollout

Suggested order:
  1 encounter
    ↓
  5 encounters
    ↓
  10 encounters
    ↓
  Bulk upload
```

### FAIL (exit code 1)

```
================================================
 PRODUCTION READINESS
================================================

 FAIL

Bulk rollout blocked.

INTEGRITY / PAYLOAD / HIE
• {blocking issues grouped by category}
```

---

## Production readiness criteria

All must be true:

| # | Criterion |
|---|-----------|
| 1 | Zero duplicate `FULL_E_TRANSFER` rows |
| 2 | Zero parent visit failures |
| 3 | Zero missing local dependencies (patient, referral, reason, practitioner, diagnosis, origin, destination) |
| 4 | Zero invalid payloads |
| 5 | Zero placeholder violations in extensions |
| 6 | Zero oversized payloads |
| 7 | HIE checks performed (not skipped) |
| 8 | Zero blocked HIE dependencies |

---

## Rollout checklist

- [ ] Run `generate_encounters_batch.php` (if new visits uploaded)
- [ ] Run `phase10_aggregate_validation.php` → **PASS**
- [ ] Review JSON log in `logs/phase10_aggregate_validation_*.json`
- [ ] Run `phase10_live_validation.php --dry-run --limit=1`
- [ ] Run `phase10_live_validation.php --limit=1`
- [ ] Run `phase10_live_validation.php --limit=5`
- [ ] Run `phase10_live_validation.php --limit=10`
- [ ] Run `upload_full_transfer_encounters_batch.php` (bulk)
- [ ] Verify dashboard Full Transfer Encounter metrics

**Do not proceed to the next step if the previous step fails.**

---

## Failure handling

| Failure type | Action |
|--------------|--------|
| Duplicates | Investigate generation; remove/merge duplicate `encounter_main` rows manually |
| Missing visit parent | Upload visit first; re-run generation if needed |
| Missing diagnosis/referral | Complete source data; do not upload incomplete package |
| Invalid payload | Fix data or builder; re-run aggregate validation |
| Placeholder values | Remove placeholder strings from formatter/builder (omit optional extensions) |
| Payload too large | Review extension content; trim redundant clinical text |
| Patient not on HIE | Run Phase 2 patient registry upload |
| Visit not on HIE | Run Phase 3 visit encounter upload |

---

## Files

| File | Role |
|------|------|
| `lib/RhieFullTransferPreRolloutAuditor.php` | Core audit engine |
| `scripts/phase10_aggregate_validation.php` | CLI entry + rollout gate |
| `sql/phase10_integrity_audit.sql` | Standalone SQL integrity queries |
| `config/full_transfer.php` | Payload size thresholds |
| `logs/phase10_aggregate_validation_*.json` | Timestamped audit reports |

---

## Relationship to Phase 10

| Phase | Purpose |
|-------|---------|
| Phase 10 | Upload pipeline (build → validate → POST → reconcile) |
| Phase 10.5 | **Pre-rollout gate** — aggregate audit before any live upload |
| Phase 10 live validation | Controlled upload after 10.5 PASS |

Phase 10 upload controllers and builders are **not modified** by Phase 10.5. The auditor consumes them for validation only.
