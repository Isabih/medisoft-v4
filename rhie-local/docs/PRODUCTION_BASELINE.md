# Production Processing Baseline

**Version:** v1.0.0+  
**Status:** Required for Health Center (HC) production deployments

---

## Why the processing baseline exists

When Medisoft synchronizes with a Health Center database, the HC server provides a **snapshot** of clinical data as of a specific date. RHIE uploads must only process records from that snapshot forward — not historical data from previous environments, test imports, or earlier development cutovers.

The **processing baseline** is the date the HC database was pulled. It acts as:

1. **A data boundary** — generation and upload batches ignore clinical records before this date
2. **A rollback anchor** — the git commit that sets the baseline is a known-good production starting point
3. **A deployment parameter** — each new HC pull updates one configuration value

Without a baseline, batches could upload pre-pull historical records or mix dev and production data on the HIE.

---

## Configuration

### Primary: environment variable

Set in the project-root `.env` file:

```bash
# Date of the Health Center database pull (YYYY-MM-DD, inclusive)
RHIE_PROCESSING_START_DATE=2026-07-01
```

**Examples:**

| HC pull date | Setting | Effect |
|--------------|---------|--------|
| 2026-07-01 | `RHIE_PROCESSING_START_DATE=2026-07-01` | Process visits/clinical data from 1 July 2026 onward |
| 2026-07-05 | `RHIE_PROCESSING_START_DATE=2026-07-05` | Process from 5 July 2026 onward |
| 2026-07-10 | `RHIE_PROCESSING_START_DATE=2026-07-10` | Process from 10 July 2026 onward |

### Optional: local override file

For environments without `.env` access, create (gitignored):

```
rhie-local/config/processing_start_date.local.php
```

```php
<?php
return '2026-07-01';
```

### Configuration chain

```
.env  RHIE_PROCESSING_START_DATE
        ↓
config/processing_baseline.php
        ↓
config/rebuild.php  →  start_date
        ↓
lib/RhieProcessingBaseline.php  →  SQL filters in all Get* models
        ↓
batches/generate_encounters_batch.php  →  EncounterController
```

If the date is not configured, the application throws a clear error at startup — it will not silently process all historical data.

---

## How to change the baseline

### After a new HC database pull

1. **Record the pull date** (the date you downloaded/restored the HC database)
2. **Update `.env`:**
   ```bash
   RHIE_PROCESSING_START_DATE=2026-07-05
   ```
3. **Verify configuration loads:**
   ```bash
   php -r "
   require 'rhie-local/lib/RhieProcessingBaseline.php';
   echo RhieProcessingBaseline::startDate() . PHP_EOL;
   "
   ```
4. **Run generation** (creates encounter rows for baseline window only):
   ```bash
   php rhie-local/batches/generate_encounters_batch.php
   ```
5. **Run upload batches** in dependency order (see Operations Manual)
6. **Commit the baseline** if this represents a new production milestone

### Important

- Changing the baseline does **not** delete existing `encounter_main` / `encounter_patients` rows from before the new date — those remain in the database but are **excluded from batch selection**
- To start completely fresh after a new HC pull, consult `docs/PHASE1_ROLLBACK.md` and `sql/phase1_reset_for_review.sql` (review only — destructive)

---

## How to perform a new HC pull

### Recommended workflow

```
1. Backup current database and .env
2. Pull HC database snapshot onto Medisoft server
3. Set RHIE_PROCESSING_START_DATE to pull date in .env
4. Configure production HIE credentials (config/hie.php)
5. Run sql/phase1_verify.sql (integrity checks)
6. Run generate_encounters_batch.php
7. Run upload batches: patients → visits → transfers → clinical resources
8. Verify dashboard: pending counts decreasing, HIE connected
9. Git commit with baseline date documented
10. Tag if this is a production milestone
```

### What gets filtered

| Pipeline | Filter applied |
|----------|----------------|
| Encounter generation | `source.date BETWEEN baseline AND CURRENT_DATE()` |
| Patient registry | Patient has `clientts.date >= baseline` |
| Visit encounters | `encounter_main.date >= baseline` |
| Transfer encounters | `encounter_main.date >= baseline` |
| Complaint / Vitals / Diagnosis / Lab / Medication | `encounter_patients.date >= baseline` |
| Realtime referral service | Skips if referral date `< baseline` |

---

## Future deployments

Every HC deployment must:

1. Set `RHIE_PROCESSING_START_DATE` **before** running any batch
2. Document the pull date in the deployment log / commit message
3. Use the baseline commit as rollback point if a future release fails
4. Never process records before the pull date unless explicitly requested by MOH/facility

See also:

- `docs/DEPLOYMENT_GUIDE.md` — infrastructure setup
- `docs/OPERATIONS_MANUAL.md` — daily batch operations
- `docs/CONFIGURATION.md` — all configuration options

---

## Rollback to baseline commit

If a future implementation introduces problems:

```bash
git log --oneline  # find baseline commit
git checkout <baseline-commit-hash>
# Restore .env with correct RHIE_PROCESSING_START_DATE
# Resume batches — already-uploaded HIE resources reconcile via HTTP 409
```

The baseline commit represents the first stable production state after HC synchronization.

---

## Files changed for baseline support

| File | Role |
|------|------|
| `lib/RhieEnv.php` | Loads `.env` without Composer |
| `lib/RhieProcessingBaseline.php` | Central date + SQL filter helpers |
| `config/processing_baseline.php` | Resolves date from env |
| `config/rebuild.php` | Uses processing baseline for `start_date` |
| `models/GetPatientModel.php` | Patient activity filter |
| `models/GetVisitEncounterModel.php` | `em.date >= baseline` |
| `models/GetTransferEncounterModel.php` | `et.date >= baseline` |
| `models/GetComplaintObservationModel.php` | `ep.date >= baseline` |
| `models/GetVitalSignObservationModel.php` | `ep.date >= baseline` |
| `models/GetDiagnosisConditionModel.php` | `ep.date >= baseline` |
| `models/GetLabServiceRequestModel.php` | `ep.date >= baseline` |
| `models/GetLabResultObservationModel.php` | `ep.date >= baseline` |
| `models/GetMedicationModel.php` | `ep.date >= baseline` |
| `services/RealtimeTransferService.php` | Skips pre-baseline referrals |
| `batches/generate_encounters_batch.php` | Logs baseline on run |
