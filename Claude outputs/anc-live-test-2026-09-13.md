# CPN / ANC live test — 3 women, all steps (13 Sep 2026, 19:55–20:35)

Full pass through the LIVE `cpn/cpn.php` (HEARTS shell + "ANC record" step) with three test women registered at reception and queued to service 2. Every host step and every ANC sub-tab was exercised in Festus's own Chrome; every save was read back from the API (host `app/api/opd|anc/*`, ANC `anc/api/anc_api.php`). Not exercised on purpose: **Pay** (real receipt), **RHIE referral** (national exchange), **rapid test** (host fatal). All three encounters were closed with "Close encounter" and now show **Review** on the service-2 worklist.

## The three women

| | Client | Scenario | Host steps | ANC record |
|---|---|---|---|---|
| W1 | 9626 Cpn One Test, 28 y | G1, no partner, plain visit | vitals, complaint "cpn 1", NC, consult act, urinalysis, folic+iron ×30, envelope + FICHE | all 8 tabs; Clinical Considerations **edited** (row 8); TD1; discharge "Following" |
| W2 | 9627 Cpn Two Test, 31 y | G3, partner=Yes, **HIV+ on ART**, known **hypertension** (BP 142/92), risky | vitals, "cpn 2", AC + CHW referral, consult act, Hb + urinalysis (2nd ordered after load), iron/folic/vit C ×30, Dx Hypertension | all tabs; 2 obstetric records; partner consumable; ultrasound=Yes in package; TD2; "Following" |
| W3 | 9628 Cpn Three Test, 23 y | G1, single, **gestational diabetes on insulin**, heart disease (rheumatic), allergy, vaginal bleeding=Yes | vitals, "cpn 3", NC, consult act, Dx Diabetes gestational | General Info **edited** (row 6); TD1; discharge **"Discharged"** → lock verified |

Everything a midwife would do worked end to end: 13 host steps, the 8 ANC sub-tabs, folding cards, segmented controls, sticky Save, toasts, Edit-in-place (no duplicate rows), Follow-up package (5 tables in one Save All), discharge lock, Close encounter → worklist.

## Bugs found and FIXED during the test (all front-end, all live)

1. **Treatment and Consumables tabs were always empty** — `treatment.php` / `consumables.php` built their URL as `base_url + "app/api/anc/…"` (404 on any page whose base is a module folder) while every other section uses `"../app/api/anc/…"`. Also the globals `patientId` / `partnerId` they test at load were never defined anywhere → the auto-load never ran even in the original module. Fixed (URL prefix + a two-line shim that derives them from `ancGetPatientId()` and `#partner_id`). Both tabs now list the host orders.
2. **8 Yes/No selects in Clinical Considerations defaulted to "Yes"** (missing `>` after the PHP `disabled` echo; premature_delivery, macrosomia, congenital_malformation, multiple_pregnancy, ante_post_bleeding, stillbirth_or_neonatal_death, recurrent_pregnancy_loss, lt_25kg_term). W1's first save stored `premature_delivery=Yes` untouched. Fixed; W1 row 8 corrected through the form's own Edit.
3. **`required` was a no-op on every "... Select ..." select** — the placeholder option carried the literal value `... Select ...`, so an untouched required field validated and would save the string "... Select ...". `$yesno` now uses `<option value="">`. Verified: untouched field blocks submit.
4. **Heart disease type never saved** — the hidden field posted as `heart_disease_type[]`; the API dropped the bracketed key → column null. Hidden input renamed to `heart_disease_type`. Verified on W3 ("Rheumatic Heart Disease" persisted via Edit).
5. **Investigation / Treatment / Consumables lists were stale** — they fetched once at page load, but lab tests and drugs are ordered in the other steps of the same modal after load. `anc-ui.js` (v=9) now re-fetches those lists every time the sub-tab is shown. Verified: a urinalysis ordered after load appeared immediately.

Deploys: `anc/sections/treatment.php`, `consumables.php`, `consultation.php`, `anc/gi_fields.php`, `anc/assets/js/anc-ui.js`, `cpn/cpn.php` (only the `?v=9` bump). Staged copies in `/mnt/user-data/outputs/deploy2/18xxxx_*`.

## Findings NOT fixed (need Festus's decision — back-end or clinical)

- **Worklist for the CPN tile.** The launcher now opens `anc_worklist/` (Festus's request). That page reads the anc_* tables and showed **"Today's queue 0"** all through the test — the three women queued at reception never appeared there, and its KPIs (Needs attention 199) are its own. The shared `pcmi/worklist.php?service=2` does list them, correctly moves them to Review after Close encounter, but renders as the **IMCI profile** ("4 children queued", Open care → `pcmi.php`). Close encounter also redirects to `anc_worklist/`, which then shows nothing. Options: give `pcmi/worklist.php` an `'anc'` profile (title, adult vitals, Open care → `cpn/cpn.php`) and point the tile + `HZ_CARE.worklist` at it; or make `anc_worklist/` read the host queue.
- **Vaginal bleeding = Yes, BP 142/92, MUAC 21, "risky" — no flag anywhere.** Expected: ANC thresholds are not configured (the 'anc' profile grades nothing). Still Festus's call.
- **Follow-up package prefill swaps BP** — vitals prefill shows `92/142` (diastolic/systolic) for a saved 142/92 (all three women). `followup.php` server-side.
- **Follow-up package save is non-atomic** — five sequential inserts; W1's first attempt saved followup + ultrasound, failed on vitals (`fetal_presentation` NOT NULL, but the field is optional in the form), and skipped lab panel + prevention. Reopening via "Add New Follow-up Package" does NOT prefill the ids (a second Save All would duplicate); the table's **Edit** button does. Either make `fetal_presentation` required in the form or nullable in the table.
- **Rendezvous is auto-computed** (ignores what is typed): W1 → 2026-12-06, W2 "Second visit" → **2027-01-31, after her EDD 2027-01-15**.
- **Ultrasound = Yes in the package silently bills** "Obstetric ultrasound by midwife" 891 Frw on the host invoice (W2). Intended? It is not announced in the form.
- **Partner name never saved** — in `patient_details.php` the visible text input is `name="partner_id" id="partner_name"` and the hidden is `name="partner_name" id="partner_id"` (swapped in the original too); the typed name goes to a non-column and `partner_name` posts empty. The `get_partner_name.php` lookup also only runs when "Accompanied" changes, before the id is typed. `partnerId` stays null so the Partner tables always say "No partner linked yet".
- **Discharge lock has gaps** — with status Discharged the host disables the ANC fields (verified: 51 disabled, segments greyed), but the HIV branch (`hiv_status_type`, `on_art`, `art_start_date`), the whole Follow-up package (74 fields) and all Save buttons stay enabled.
- **Consumables list shows the service id in the UOM column** ("2") — `get_woman_consommables.php` returns `service`, the table prints it as UOM.
- **Lab-tests step shows "TOTAL: 0,00"** below a 680 Frw pending order (host display; the invoice is right).
- Vitals block markup is rendered twice (duplicate `#vital-*` ids) — harmless so far.
- `age_risk` is pre-selected from the woman's age (<18 or >35) — by design in `consultation.php`; noted so nobody "fixes" it.

## Teardown list (test data to remove when Festus wants a clean DB)

Host (13 Sep 2026, service 2):
- `clients` 9626, 9627, 9628 (Cpn One/Two/Three Test, codes 260913-0438-2061 / -5739 / -8857) and their `clientts` queue rows (completed).
- `orders` (client/date): 301516–301520 (W1: consult act, urinalysis, folic+iron, envelope, FICHE); 301521–301524 (W2: consult act, Hb, iron/folic/vit C, urinalysis); W2's "Obstetric ultrasound by midwife" act and W3's consult act are the next ids (≈301525–301526). Stock to restore: folic acid+fer sulfate −30, iron+folic+ascorbic −30, envelope −1, FICHE −1.
- `diag` 33907 (W1), plus Hypertension (W2) and Diabetes gestational (W3) rows of the same date.
- `plaintes` "cpn 1/2/3"; NAC selection (W1 NC, W2 AC, W3 NC); CHW transfer flag (W2); `vital_sign` rows for the three; `evaluations_old` / notes as created by the host steps.

ANC tables (all `consultation_id` 1154 / 1155 / 1156; patient_id 9626 / 9627 / 9628):
- `anc_consultation` 1154–1156; `anc_patient_details` 173–175; `anc_general_info` 4–6; `anc_previous_pregnancy` 8–10; `anc_obstetrical_history` 2 (W1), 3–4 (W2); `anc_current_pregnancy` 5–7; `anc_consumables` 2 rows (GLOVE-01 W1 Woman, COND-01 W2 Partner); `anc_followup` 415–417; `anc_ultrasound` 415–417; `anc_vitals` 413–415; `anc_lab_panel` 410–412; `anc_prevention_education` 394–396; `anc_vaccinations` 15–17; `anc_discharge` 1–3.
