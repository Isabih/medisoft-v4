# RHIE Rebuild — Phase 1 Rollback Plan

**Branch:** `rhie-rebuild`  
**Cutover date:** `2026-06-28` (see `config/rebuild.php`)  
**Reset script (review only):** `sql/phase1_reset_for_review.sql`  
**Verification script:** `sql/phase1_verify.sql`

This document describes how to back up, roll back, and verify the database if Phase 1 reset or regeneration fails.

---

## 1. Pre-flight checklist (before any reset)

- [ ] Confirm facility name and database name (e.g. `gisenyi_198`)
- [ ] Stop scheduled RHIE cron jobs / batch runners
- [ ] Notify facility admin that HIE uploads will pause during rollback window
- [ ] Record current row counts (run `sql/phase1_verify.sql` and save output)
- [ ] Confirm disk space for backup file (full DB dump)

---

## 2. Database backup procedure

Replace `USER`, `PASSWORD`, and `DATABASE` with production values.

### 2.1 Full logical backup (recommended)

```bash
# Timestamped backup directory
BACKUP_DIR="/var/backups/rhie/$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BACKUP_DIR"

# Full database dump (structure + data)
mysqldump -u USER -pPASSWORD \
  --single-transaction \
  --routines \
  --triggers \
  --databases DATABASE \
  > "$BACKUP_DIR/DATABASE_pre_phase1_reset.sql"

# Compress for storage
gzip -9 "$BACKUP_DIR/DATABASE_pre_phase1_reset.sql"

# Verify backup file exists and is non-empty
ls -lh "$BACKUP_DIR"
```

### 2.2 Targeted backup (derived + affected source tables only)

Use this for a faster rollback snapshot focused on Phase 1 scope:

```bash
BACKUP_DIR="/var/backups/rhie/$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BACKUP_DIR"

mysqldump -u USER -pPASSWORD DATABASE \
  encounter_main encounter_patients \
  clientts vital_sign diag_client lab_results orders ncds referral upid_patients \
  > "$BACKUP_DIR/phase1_tables_pre_reset.sql"

gzip -9 "$BACKUP_DIR/phase1_tables_pre_reset.sql"
```

### 2.3 Record baseline metrics

```bash
mysql -u USER -pPASSWORD DATABASE < rhie-local/sql/phase1_verify.sql \
  | tee "$BACKUP_DIR/phase1_verify_pre_reset.txt"
```

---

## 3. Rollback SQL (manual — if reset was executed but regeneration failed)

**Do not run unless reset has already been applied and you need to undo without a full restore.**

If you still have the pre-reset mysqldump, **prefer full restore (Section 4)** instead of partial rollback.

### 3.1 Restore derived tables from targeted backup

```bash
# Extract and load only if you took the targeted backup in §2.2
gunzip -c "$BACKUP_DIR/phase1_tables_pre_reset.sql.gz" \
  | mysql -u USER -pPASSWORD DATABASE
```

### 3.2 Partial rollback (no backup file — NOT recommended)

Without a backup, derived UUIDs and upload timestamps **cannot be reconstructed**. Source clinical data remains intact; only `rhie_status` / `upid_patients.status` can be manually reverted if you recorded pre-reset values.

There is no safe SQL to recreate lost `encount_id` UUIDs without re-running generation (which produces **new** UUIDs).

---

## 4. Full restore procedure

Use when regeneration fails, data looks inconsistent, or partial rollback is insufficient.

### 4.1 Stop all RHIE processes

```bash
# Disable cron temporarily (example — adjust path to your crontab entry)
crontab -l > /tmp/crontab.bak
crontab -l | grep -v 'rhie-local/batches' | crontab -
```

### 4.2 Restore full database from backup

```bash
# Drop and recreate is safest for full restore on a dedicated facility DB
mysql -u USER -pPASSWORD -e "DROP DATABASE IF EXISTS DATABASE; CREATE DATABASE DATABASE CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"

gunzip -c "$BACKUP_DIR/DATABASE_pre_phase1_reset.sql.gz" \
  | mysql -u USER -pPASSWORD DATABASE
```

### 4.3 Restore code branch (if code was changed after backup)

```bash
cd /opt/lampp/htdocs/hie/medisoft
git checkout main   # or the pre-rebuild tag/commit
# OR stay on rhie-rebuild but revert specific commits — use your release process
```

### 4.4 Re-enable cron

```bash
crontab /tmp/crontab.bak
```

---

## 5. Verification after restore

### 5.1 Run verification script

```bash
mysql -u USER -pPASSWORD DATABASE < rhie-local/sql/phase1_verify.sql \
  | tee "$BACKUP_DIR/phase1_verify_post_restore.txt"
```

### 5.2 Compare to pre-reset baseline

Compare `phase1_verify_pre_reset.txt` vs `phase1_verify_post_restore.txt`:

| Check | Expected |
|-------|----------|
| `encounter_main_total` | Matches pre-reset count |
| `encounter_patients_total` | Matches pre-reset count |
| ISSUE SUMMARY section | All `issue_count` = 0 |
| `duplicate_encount_id_*` | Empty |
| `missing_visit_parent_observations` | Empty |

### 5.3 Spot-check HIE upload state

```bash
mysql -u USER -pPASSWORD DATABASE -e "
  SELECT type, rhie_status, COUNT(*) FROM encounter_main GROUP BY type, rhie_status;
  SELECT type, rhie_status, COUNT(*) FROM encounter_patients GROUP BY type, rhie_status;
"
```

Pre-reset production (`gisenyi_198` analysis): most rows had `rhie_status = 1` (uploaded). After restore, counts should return to that state.

---

## 6. Commands if regeneration fails mid-flight

Scenario: reset SQL ran, `generate_encounters_batch.php` failed partway through.

### Option A — Full restore (safest)

```bash
# 1. Stop batches
crontab -l | grep -v 'rhie-local/batches' | crontab -

# 2. Restore from full backup
mysql -u USER -pPASSWORD -e "DROP DATABASE IF EXISTS DATABASE; CREATE DATABASE DATABASE CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"
gunzip -c "$BACKUP_DIR/DATABASE_pre_phase1_reset.sql.gz" | mysql -u USER -pPASSWORD DATABASE

# 3. Verify
mysql -u USER -pPASSWORD DATABASE < rhie-local/sql/phase1_verify.sql

# 4. Re-enable cron
crontab /tmp/crontab.bak
```

### Option B — Retry generation (only if derived tables are empty or intentionally truncated)

```bash
# Confirm derived tables are empty or acceptable to overwrite
mysql -u USER -pPASSWORD DATABASE -e "SELECT COUNT(*) FROM encounter_main; SELECT COUNT(*) FROM encounter_patients;"

# Re-run generation
php /opt/lampp/htdocs/hie/medisoft/rhie-local/batches/generate_encounters_batch.php

# Verify
mysql -u USER -pPASSWORD DATABASE < rhie-local/sql/phase1_verify.sql
```

**Warning:** Option B assigns **new UUIDs**. Any encounters already uploaded to HIE under old UUIDs will not match Medisoft staging rows. Coordinate with HIE ops before re-uploading.

### Option C — Truncate derived only and retry (no source reset re-run)

If reset SQL ran completely but generation failed:

```sql
START TRANSACTION;
TRUNCATE TABLE encounter_patients;
TRUNCATE TABLE encounter_main;
COMMIT;
```

Then re-run `generate_encounters_batch.php`. Source `rhie_status` values from the reset script remain at `0` (ready for generation).

---

## 7. Operational notes

| Risk | Mitigation |
|------|------------|
| HIE holds old encounter UUIDs | Document cutover; expect duplicate encounters on HIE if re-uploaded without HIE-side cleanup |
| Legacy `app/controllers/EncounterController.php` also writes derived tables | Do not run legacy batch scripts during rebuild; use only `rhie-local/batches/` |
| Admin `settings/resets/rhie_status.php` can bulk-change status | Restrict admin access during cutover window |
| No FK constraints on derived tables | Integrity enforced by generation + verification SQL, not MySQL constraints |

---

## 8. Contacts and artifacts

| Artifact | Path |
|----------|------|
| Reset SQL | `rhie-local/sql/phase1_reset_for_review.sql` |
| Verify SQL | `rhie-local/sql/phase1_verify.sql` |
| Phase 1 doc | `rhie-local/docs/PHASE1.md` |
| Rebuild config | `rhie-local/config/rebuild.php` |
| Generation batch | `rhie-local/batches/generate_encounters_batch.php` |

---

## 9. Rollback decision matrix

| Situation | Action |
|-----------|--------|
| Reset not yet executed | No rollback needed; review validation report |
| Reset executed, generation not started | Full restore OR truncate derived + run generation |
| Generation partial / verify SQL shows issues | Full restore OR truncate derived + re-run generation + verify |
| Upload started with wrong UUIDs on HIE | Full restore + pause uploads; escalate to HIE team |
| Source data accidentally modified | Full restore immediately |
