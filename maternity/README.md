# maternity/ — the Maternity (service 5) consultation

## What is live
- `maternity.php` — the consultation page on the HEARTS shell (care-modal profile `maternity`), promoted from
  `maternity-hearts.php` on 6 Oct 2026 (`maternity-hearts.php` now redirects). Its "Maternity record" step folds in the
  eleven labour-guide forms from `../labour-guide/*-hearts.php` (mother's details · hospitalization · delivery ·
  investigation · treatments · consumables · newborn · postpartum · postnatals · progress note · discharge).
- `sections/patient-hearts.php` — the HEARTS patient banner. `sections/labour_care_guide-hearts.php` — the WHO Labour Care Guide.
- Shared with the other consultation pages (from `care/`): sidebar, navbar, complaints, `transfer-banner.php`,
  `orientation-modal.php` + `host-orientation.js`, the care modal (`care-rules.js`, `care-profiles.js`, `care-modal.js`).
- Backend: `app/models/maternity/*` (`MaternityRecordModel` = per-field autosave of the one-row-per-woman `maternity`
  record with its column allow-list; Newborn, Postpartum, Postnatal, Transfer, Surveillance, ChildRecord, Selftest …) and
  `app/api/maternity/*`. The dashboard pages and their register API live in `care/` (`care/maternity-*.php`, `care/api/maternity_register.php`).

## What is legacy (the old standalone maternity app, not reached from the shell)
`appoitment.php`, `baby_dashboard.php`, `mother_dashboard.php`, `mother_register.php`, `doctor-section.php`, `labor_delivery*.php`,
`mode_delivery*.php`, `maternity_labour.php`, `new_born.php`, `syphilis.php`, `breast_feeding.php`, `supportive_care.php`,
`term_pregnancy.php`, `send-cpn.php`, `reportbook.php`, `labour.html`, `lobour2.html`, `appointments/`, `sections/` other than the
two `-hearts` files, `js/` other than `maternity_autosave.js` / `labour_guide.js` / `input_vitals.js`. Left untouched by the
code quality pass; delete or archive only on Festus's word.

## Notes
- The autosave block inside `maternity.php` is kept verbatim from the previous page (it drives every labour-guide field);
  change it together with `labour-guide/`.
- Blood pressure is shown but **not graded** on maternity, and no obstetric danger signs are configured — thresholds pending
  Festus's decision (`claude/maternity-start-here.md` §9). Do not invent them.
- Discharge marker: `maternity_discharge` (separate from `clientts.token_end`); the page degrades to "not discharged" when the table is absent.
