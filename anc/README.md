# anc/ — the ANC (CPN, service 2) record

The purpose-built antenatal forms, folded into the consultation page `cpn/cpn.php` as the "ANC record"
step of the care modal (profile `anc`). Map after the code quality pass of 7 Oct 2026.

## Layout
- `sections/*.php` — the eight forms, one per sub-tab: `patient_details`, `consultation` (general info · clinical
  considerations · obstetric history · current pregnancy), `investigation`, `treatment`, `consumables`, `followup`
  (the package: visit · ultrasound · vitals · lab panel · preventive measures), `vaccination` (TD), `discharge`.
  Included only by `cpn/cpn.php`, for women. `_common.php` holds `get_patient_id()` and the Patient-details guard.
- `assets/js/sections/<name>.js` — each section's script (moved out of the PHP on 7 Oct, unchanged code), loaded
  at the foot of its section. Per-visit values arrive in `window.ANC_CTX` (one line set by the section before the file).
- `assets/js/anc.js` — the data helpers every section uses: `ancList / ancSave / ancDelete / ancBindForm / ancRenderRows`,
  `ancGetPatientId()`, the active consultation id (localStorage `anc_active_consultation_id`), `ancToast()`.
  Loaded **once** by `cpn/cpn.php` before the sections.
- `assets/js/anc-ui.js` — the forms friendliness layer: segmented selects, sub-pill counters, the discharge lock, the
  toast host (`window.ancToastShow`; `window.alert` is overridden for host scripts).
- `js/followup.js` — the follow-up package save (five tables, ids written back so a retry updates).
- `assets/css/anc.css` — all ANC styles (the sections' inline `<style>` blocks were appended here on 7 Oct).
- `api/anc_api.php` — `?action=list|save&resource=<table>`; the write path of every form. `delete_order.php`, `insert_order.php`.
- `db/2026-10-anc-followup-log.sql` — the follow-up log tables (`anc_fu_actions`, `anc_chw_assignments`, `anc_sms_queue`)
  used by the ANC dashboard's follow-up actions. **Run it once** (new tables only).
- `app/models/anc/AncFollowupViewModel.php` — what `followup.php` reads before rendering (dating, consultation act, triage
  vitals, partner rapid test, risk + factors, preventive supplies, practitioner, facility). `LabResultsModel` = the lab panel.

## Conventions that matter
- **Partner** = `anc_patient_details.partner_name` holds the partner's **patient id** (the host's `ClientController::readByIdANC`
  joins it to `patients`). The Patient-details form fills it with a live search of the register; never a free-text name.
- Vital ids as the forms write them: 5 = respiratory rate, 30 = heart rate (the `vital` lookup labels them the other way round).
- Lab result codes in `lab_results.pos_neg_result`: 1 positive · 2 value in comment · 3 negative · 4 not done.
- Preventive selects default to "No" when untouched (the DB columns are NOT NULL).
- No native `alert()`: use `ancToast(msg)`; `confirm()` is fine (it returns a value).
- The dashboard pages, their JS and the register API live in `care/` (`care/anc-*.php`, `care/js/anc-*.js`, `care/api/anc_dashboard.php`).

## Open decisions (not code)
HIV source for the dashboard (rapid tests are not in `lab_results`); the MUAC data-quality rule; whether the first package
should write an empty `anc_lab_panel` row; `anc_discharge.consultation_id` saved NULL by the host form.
