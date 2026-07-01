# Referral → Visit Encounter Matching

**Config:** `rhie-local/config/rebuild.php` → `referral.month_extension_from_day` (default **25**)

---

## Business workflow

Medisoft RHIE eligibility uses the `referral` table: a patient with any active referral is a **referred patient**. That does **not** require a visit on the same day the referral was issued.

Referral **validity** for linking clinical data to HIE encounters:

| Rule | Description |
|------|-------------|
| Start | `referral_date` (date portion) |
| End (normal) | Last calendar day of the referral month |
| End (month-end extension) | If issued on/after day **25**, validity extends through the **last day of the following month** |

This matches the facility workflow: a referral issued near month-end remains usable into the next month for RHIE uploads.

---

## Matching algorithm

Implemented in `RhieReferralVisitMatcher::resolveVisitForReferral()`.

For each eligible `referral` row:

1. Compute validity window `[startDate, endDate]` via `RhieReferralValidity`.
2. Find `encounter_main` rows where:
   - `type = 'VISIT_ENCOUNTER'`
   - `client_id` = referral client
   - `date >= referral_date`
   - `date <= endDate`
3. Select the **earliest** such visit (**first visit on or after referral** within validity).
4. If found → stage `encounter_patients` row:
   - `type = 'referral'`
   - `source_id = referral.id`
   - `source_table = 'referral'`
   - **`date = linked visit date`** (not referral issue date) — enables `partOf` / parent Visit Encounter joins
5. If not found → **defer staging** (referral remains valid; staging occurs on next generation run after a qualifying visit exists).

---

## Why not same-day matching?

Previous logic joined `DATE(referral.referral_date) = DATE(visit.date)`, which incorrectly flagged referrals like **id 870** (issued 2026-06-30, no same-day visit) as orphans.

Under the month-end extension rule, referral 870 is valid through **2026-07-31** but has **no visit yet** — it should be **deferred**, not linked to an arbitrary date or marked invalid.

---

## Code locations

| Component | File |
|-----------|------|
| Validity window | `lib/RhieReferralValidity.php` |
| Visit resolver | `lib/RhieReferralVisitMatcher.php` |
| Batch generation | `controllers/EncounterController.php` → `generateReferralEncounters()` |
| Realtime ensure | `ensureReferralEncounterForClient()` |
| Upload read path | `models/GetEncounterModel.php` → `getReferralEncounterData()` |
| Verification | `sql/phase1_verify.sql` |
| Referral-only regen | `batches/regenerate_referral_encounters_batch.php` |

---

## Verification semantics

| Check | Pass condition |
|-------|----------------|
| Staged referral has visit parent | `encounter_patients.date` matches a `VISIT_ENCOUNTER` for same `client_id` |
| Deferred referrals | Listed for information only — **not** a failure if no visit exists yet in validity window |
| Non-referred patients | Must not appear in derived tables |

---

## Example (gisenyi_198)

| Referral | Issued | Valid through | Visit in window | Result |
|----------|--------|---------------|-----------------|--------|
| Most June referrals | 2026-06-28/29 | 2026-06-30 | Same-day or next visit in June | Staged → linked visit date |
| 870 | 2026-06-30 | 2026-07-31 (extension) | None yet | **Deferred** (not staged) |

After a July visit is registered and encounters regenerated, referral 870 will stage automatically.
