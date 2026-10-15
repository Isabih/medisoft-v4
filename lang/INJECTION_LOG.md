# Pages and shells that carry the EN | FR | RW tag (2026-10-15)

Remove the line `<?php require_once ... lang/i18n_tag.php; ?>` (or the link+script pair in static .html) from a file to take the switch off that page. Files listed under 'slot' also got a `data-ms-lang-slot` element.


## group: care

# i18n tag injection log - group: care

Tag line: `<?php require_once __DIR__ . '/<rel>/lang/i18n_tag.php'; ?>` (define-guarded, so a second include is harmless). CRLF/LF preserved, no BOMs touched, all files php -l clean, and after commit each file was re-staged and checked (cmp identical, php -l, exactly one tag).

## Edited files (24: 9 shell includes + 15 pages)

| file | kind | bytes before -> after | slot span |
|---|---|---|---|
| `care/sections/navbar.php` | shell-include | 5555 -> 5616 | no |
| `reception/sections/topbar.php` | shell-include | 3381 -> 3442 | no |
| `billing/sections/topbar.php` | shell-include | 2812 -> 2873 | no |
| `settings/layout/topbar.php` | shell-include | 1533 -> 1594 | no |
| `maternity/sections/navbar.php` | shell-include | 6395 -> 6494 | yes |
| `mate/sections/navbar.php` | shell-include | 6384 -> 6483 | yes |
| `cpn/sections/navbar.php` | shell-include | 6300 -> 6399 | yes |
| `ncds/sections/navbar.php` | shell-include | 6331 -> 6430 | yes |
| `consultation/sections/navbar.php` | shell-include | 6384 -> 6483 | yes |
| `settings/add_new_setting.php` | page | 6795 -> 6853 | no |
| `settings/housing.php` | page | 1460 -> 1518 | no |
| `settings/labo.php` | page | 4511 -> 4569 | no |
| `settings/permission.php` | page | 1460 -> 1518 | no |
| `settings/reports.php` | page | 1460 -> 1518 | no |
| `settings/tables.php` | page | 4826 -> 4884 | no |
| `settings/version.php` | page | 1460 -> 1518 | no |
| `vitals/triage-consult.php` | page | 45066 -> 45124 | no |
| `ncds/reports/asthma.php` | page | 9519 -> 9580 | no |
| `ncds/reports/diabetes.php` | page | 13392 -> 13453 | no |
| `ncds/reports/heart.php` | page | 7272 -> 7333 | no |
| `ncds/reports/housing.php` | page | 1498 -> 1559 | no |
| `ncds/reports/hyper.php` | page | 12817 -> 12878 | no |
| `ncds/reports/ncds_report_med.php` | page | 8646 -> 8707 | no |
| `ncds/reports/reports.php` | page | 19096 -> 19157 | no |

The shell includes cover (one tag each):
- `care/sections/navbar.php`: every page in care/ (worklist.php, sections), opd/*, pcmi/*, and the maternity.php / cpn.php entry pages that use it.
- `maternity/sections/navbar.php`, `mate/sections/navbar.php`, `cpn/sections/navbar.php`, `ncds/sections/navbar.php`, `consultation/sections/navbar.php`: all pages in those modules. These five are legacy bootstrap banners with no engine-recognised top-bar class, so a `<span data-ms-lang-slot></span>` was added in the right-hand column of the banner.
- `reception/sections/topbar.php`, `billing/sections/topbar.php`, `settings/layout/topbar.php`: all pages of reception, billing and the settings hub.

## Not edited (and why)
- `hearts360/*`: out of scope; it ships its own i18n (PHP shell pages only were in my brief and none needed a tag).
- Pages that include one of the covered shells above got no second tag.
- Root banner libraries `php/header.php`, `php/nurse_header.php`, `php/reports-header.php` (root group put slot spans only, no tag). Double-add check: none of those files contains i18n_tag, so the page-level tags added here (settings/*.php, ncds/reports/*.php, vitals/triage-consult.php) are the only tag on those pages. No page carries two tag lines.
- Fragments, tab panes, iframe and popup bodies, printouts, API/diagnostic and data-entry forms with no top bar (the engine has no iframe handling, and the parent page already carries the tag): anc/*.php, cpn/calender.php, cpn/fiche.php, cpn/health_education.php, cpn/nurse-dashboard.php, cpn/sections/anc.php, mate/plaintes.php, mate/sections/followup.php, maternity/calender.php, maternity/mother_register.php, maternity/reportbook.php, maternity/syphilis.php, maternity/term_pregnancy.php, maternity/sections/labour_care_guide*.php, maternity/sections/testing.php, ncds/calender.php, ncds/drugs.php, ncds/form.php, ncds/nurse-dashboard.php, appointments/set-appointment.php, vitals/vital_signs.php, vitals/zakhealth.php, vitals2/today_*.php, vitals2/vital_signs.php, vitals2/zakhealth.php, hmis/*.php (report fragments / print views with no top bar; the HMIS pages carry no shell).
- `*.bak` files: ignored.

## Needs manual
- `vitals2/triage-consult.php`: no `</head>` and no `</body>` in the file (malformed legacy page; it includes `../php/header.php`, whose banner has a root-added slot). Insert `<?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>` after the stylesheet links, or retire the page (vitals/triage-consult.php is the live one and is done).

## Gaps
- Embed-mode My Account popup (`care/myaccount.php`, `care/change-password.php` with `?embed=1`) is not translated and has no switch of its own (no top bar, no iframe handling in the engine).
- The PCIME forms (pcmi/pcmi-red.php, pcmi-yellow.php, plaintes-red.php, pcmi.php) are authored in French, so they have no English source text to key the dictionary on; only their English UI strings are in care.json.
- Long methodological paragraphs in maternity/reports.js and the technical deployment-log lines on settings/*_deployment.php are only partly covered.

## group: root

# Injection log: group root

## Edited files (24)

Format: path | kind | bytes before -> after | slot added

- `navbar.php` | shell include | 3505 -> 3658 | slot: yes | slot li added in .navbar-nav (Bootstrap navbar wraps the switch otherwise)
- `cashier/includes/header.php` | shell include | 1120 -> 1181 | slot: no
- `home/navbar.php` | shell include | 4831 -> 5000 | slot: yes
- `menu/menu.php` | shell include (legacy menu) | 23020 -> 23176 | slot: yes
- `menu/menu-lab.php` | shell include (legacy menu) | 15321 -> 15490 | slot: yes
- `applicationsx.php` | page | 33301 -> 33356 | slot: no
- `applications1x.php` | page | 30949 -> 31004 | slot: no
- `clientsx.php` | page | 23600 -> 23655 | slot: no
- `journalx.php` | page | 16076 -> 16131 | slot: no
- `pricingx.php` | page | 64850 -> 64905 | slot: no
- `usercontrolx.php` | page | 12995 -> 13050 | slot: no
- `cpn.php` | page | 11269 -> 11324 | slot: no
- `home.php` | page | 9704 -> 9759 | slot: no
- `dashboard.php` | page | 22093 -> 22148 | slot: no
- `dashboard1.php` | page | 17079 -> 17134 | slot: no
- `login.php` | page | 4327 -> 4382 | slot: no
- `details.php` | page | 34389 -> 34542 | slot: yes
- `php/header.php` | banner include (slot only) | 24310 -> 25314 | slot: yes | 8 slot span(s) added
- `php/nurse_header.php` | banner include (slot only) | 6785 -> 7161 | slot: yes | 3 slot span(s) added
- `php/reports-header.php` | banner include (slot only) | 21189 -> 21957 | slot: yes | 6 slot span(s) added
- `sections/navbar.php` | banner include (slot only) | 6369 -> 6490 | slot: yes | 1 slot span(s) added
- `applications-fichex.php` | page | 7577 -> 7636 | slot: no | no </head> or </body> in file: tag placed before the first <style> inside the head
- `reports_musa.php` | page | 7331 -> 7388 | slot: no | no </head> or </body> in file: tag placed before the first <style> inside the head
- `pricingx1.php` | page | 3992 -> 4048 | slot: no | no </head> or </body> in file: tag placed before the first <style> inside the head

Notes:
- Banner-library includes (php/header.php, php/nurse_header.php, php/reports-header.php, sections/navbar.php) received slot spans only, no tag line; the tag comes from the host page. Slots are in roomy rows only; the narrow col-md-2 user_options rows (Pointage, Reporting, Pharmacy, laboratory, caisse/ncds headers) have none, so those pages use the floating pill.
- navbar.php carries the closing </head> for about 16 pages that include head.php, so one edit covers them.
- applications-fichex.php, reports_musa.php and pricingx1.php have neither </head> nor </body>; the tag was placed before the first <style> inside the head. Deviation from the rule, please review.
- login.php was tagged as a judgement call (no top bar, it gets the floating pill).
- details.php also received a slot li in its inline navbar.
- All files CRLF, no BOM, preserved. Each verified after commit: cmp identical, php -l OK, tag appears once.

## Skipped

- index.php, index.html: marketing landing pages
- homex_staging.php: staging preview; homex.php: redirect shim
- homex_1.php, reception.php: use app/views/layouts/header.php (the app/ folder is unassigned)
- login1.php (legacy), forgot_password.php: no top bar
- accessx.php, settings.php, usersx.php, usermanagerx.php, cashedx.php, globalx.php, reclients.php, ncds_report.php, opd_report.php, pcmi_*report.php, anc_report.php, hospitalisation_report.php, reports_dashboard.php, staff-data-completeness.php, vouchers.php, inbox.php and other root fragments: no top bar (iframe or tab content)
- tabs_*.php, find*.php, inv_print*, print_req*, invoice/update_*/print/API/AJAX files: non-page or print output
- *copy* files and backups
- cashiers/*: dead duplicate (includes/header.php and config missing)
- cashier/fragments/*, cashier/pages/*.php legacy copies; cashier/releve_caisse.php, cashier/copy2.php, cashier/invoice-*-report.php: print documents or copies
- caisse/*, journal/*, kwivuza/*, kosora/*: iframe fragments with no top bar
- records/api/*, users/api/*, common/*, include/*, lib/*: API or non-HTML
- menu/head.php, menu application.php, menu_details.php: not used as shells

## Needs manual

- Pages calling createHeaderInsurances / Pointage / Reporting / Pharmacy / laboratory (other agents' modules): no slot in those narrow banners; floating pill is used.
- app/views/layouts/header.php: unassigned folder; homex_1.php and reception.php depend on it.
- iframe-hosted pages (journal/* inside journalx.php, caisse/*, kwivuza/*): the engine only works within its own document, so they will not translate unless tagged. Recommend an engine change to suppress the pill when framed, plus tagging the fragments.

## group: modules

# Language tag injection log - group "modules"

Tag line: `<?php require_once __DIR__ . '/<rel>lang/i18n_tag.php'; ?>` (before the first `</head>`, or before `</body>` where there is no `</head>`).
All edits committed, `php -l` clean, re-staged and byte-compared, tag count = 1 per file. CRLF/BOM/encoding preserved.

## Edited files (62)

Format: path | shell or page | position | bytes before -> after | slot added

- laboratory/sections/lab_shell.php | shell | before </head> | 8175 -> 8236 | no
- manager/sections/shell.php | shell | before </head> | 6631 -> 6692 | no
- reports/sections/reports_shell.php | shell | before </head> | 6684 -> 6745 | no
- invoices/includes/header.php | shell | before </head> | 471 -> 532 | no
- labo/navbar.php | shell | before </head> | 4425 -> 4483 | no
- pharmacy/dispense/index.php | page | before </head> | 28420 -> 28481 | no
- pharmacy/stock/index.php | page | before </head> | 38367 -> 38428 | no
- laboratory/labo.php | page | before </head> | 6848 -> 6906 | no
- cbhi/cbhi_dash.php | page | before </head> | 85887 -> 85990 | slot added
- cbhi/cbhi_errors.php | page | before </head> | 28469 -> 28572 | slot added
- cbhi/cbhi_reports.php | page | before </head> | 36718 -> 36821 | slot added
- cbhi/cbhi_search.php | page | before </head> | 15923 -> 16026 | slot added
- cbhi/cbhi_verify.php | page | before </head> | 109446 -> 109549 | slot added
- cbhi/other_insurance.php | page | before </head> | 18018 -> 18121 | slot added
- cbhi/cbhi_client_details.php | page | before </head> | 30752 -> 30810 | no
- cbhi/approvebill.php | page | before </head> | 73950 -> 74008 | no
- insurances/children.php | legacy | before </head> | 2877 -> 2935 | no
- insurances/eden.php | legacy | before </head> | 3293 -> 3351 | no
- insurances/housing.php | legacy | before </head> | 3946 -> 4004 | no
- insurances/indigents.php | legacy | before </head> | 2871 -> 2929 | no
- insurances/mmi.php | legacy | before </head> | 3683 -> 3741 | no
- insurances/musa.php | legacy | before </head> | 6746 -> 6804 | no
- insurances/prime.php | legacy | before </head> | 3396 -> 3454 | no
- insurances/prisoner.php | legacy | before </head> | 2867 -> 2925 | no
- insurances/prive.php | legacy | before </head> | 2870 -> 2928 | no
- insurances/radiant.php | legacy | before </head> | 3559 -> 3617 | no
- insurances/rssb.php | legacy | before </head> | 3492 -> 3550 | no
- insurances/sanlam.php | legacy | before </head> | 3564 -> 3622 | no
- insurances/ubf.php | legacy | before </head> | 3304 -> 3362 | no
- insurances/ur.php | legacy | before </head> | 3327 -> 3385 | no
- laboratory/housing.php | legacy | before </head> | 1533 -> 1591 | no
- laboratory/reporting/housing.php | legacy | before </head> | 1622 -> 1683 | no
- laboratory/reporting/manage_edit_result.php | legacy | before </head> | 3890 -> 3951 | no
- laboratory/reporting/manage_lab_test.php | legacy | before </head> | 6161 -> 6222 | no
- laboratory/reporting/manage_pending.php | legacy | before </head> | 2674 -> 2735 | no
- laboratory/reporting/manage_processed.php | legacy | before </head> | 7865 -> 7926 | no
- manager/anc_appointments.php | legacy | before </head> | 15989 -> 16047 | no
- manager/client_record.php | legacy | before </head> | 26586 -> 26644 | no
- manager/hmis.php | legacy | before </head> | 4007 -> 4065 | no
- manager/hmis1.php | legacy | before </head> | 2393 -> 2451 | no
- manager/hmis_monthly_report.php | legacy | before </head> | 42327 -> 42385 | no
- manager/housing.php | legacy | before </head> | 1615 -> 1673 | no
- manager/lab_report.php | legacy | before </head> | 17725 -> 17783 | no
- manager/ncds_record.php | legacy | before </head> | 22738 -> 22796 | no
- manager/pcime_record.php | legacy | before </head> | 27929 -> 27987 | no
- pharmacy/pointage.php | legacy | before </head> | 14654 -> 14712 | no
- pharmacy/reporting/cons-req-rec.php | legacy | before </head> | 11890 -> 11951 | no
- pharmacy/reporting/housing.php | legacy | before </head> | 15973 -> 16034 | no
- pharmacy/reporting/manage_consommables.php | legacy | before </head> | 9272 -> 9333 | no
- pharmacy/reporting/manage_daily.php | legacy | before </head> | 6370 -> 6431 | no
- pharmacy/reporting/manage_inventory.php | legacy | before </head> | 1836 -> 1897 | no
- pharmacy/reporting/manage_inventory_cons.php | legacy | before </head> | 3753 -> 3814 | no
- pharmacy/reporting/manage_req.php | legacy | before </head> | 4951 -> 5012 | no
- pharmacy/reporting/manage_req_cons.php | legacy | before </head> | 3432 -> 3493 | no
- pharmacy/reporting/req.php | legacy | before </head> | 10998 -> 11059 | no
- reports/compassinvoice.php | legacy | before </head> | 1460 -> 1518 | no
- reports/housing.php | legacy | before </head> | 1460 -> 1518 | no
- reports_med/compassinvoice.php | legacy | before </head> | 1460 -> 1518 | no
- reports_med/factures.php | legacy | before </head> | 7512 -> 7570 | no
- reports_med/revenues.php | legacy | before </head> | 13396 -> 13454 | no
- pharmacy/reporting/manage_test_report.php | nohead | before </body> | 7841 -> 7902 | no
- pharmacy/reporting/settings.php | nohead | before </body> | 6354 -> 6427 | no

Shell includes edited: 5 (laboratory/sections/lab_shell.php, manager/sections/shell.php, reports/sections/reports_shell.php, invoices/includes/header.php, labo/navbar.php). All other edited files are pages.

## Skipped (no edit needed or not applicable)

- Pages that load an edited shell, so they are already tagged through it: laboratory/laboratory.php, laboratory/reporting/{dashboard,register,report,manage_exam_report,manage_lab_exam,manage_other_report,manage_pending_result,manage_test_report}.php (lab_shell); manager/dashboard.php, manager/weekly.php (shell.php); reports/{dashboard,factures,revenues}.php (reports_shell); invoices/invoices.php, invoices/invoice-*-report.php, invoices/pages/invoice/musa/getReport.php (includes/header.php); labo/labo.php, labo/laboratoryx.php, revenues/revenues.php (labo navbar/head).
- AJAX / JSON / helper / include-only endpoints with no HTML document: laboratory/php/*, laboratory/search/*, laboratory/process.php, laboratory/update.php, laboratory/labor_update.php, laboratory/reporting/php/*, laboratory/sections/{manage_*,custom_service,patient,reception}.php, manager/api/*, manager/php/*, manager/sections/manage_weekly.php, pharmacy/php/*, pharmacy/section/manage_pointage.php, pharmacy/reporting/functions.php, tarification/php/*, tarification/js/*, invoices/api/*, invoices/config/*, invoices/includes/footer.php, insurances/php/*, insurances/{client_registry_uploader,create_upids,generate_upids,manage_insurance,manage_upids,trial}.php, cbhi/{cbhi,cbhi_access,cbhi_role_guard,cbhi_invoice_data,cbhi_invoice_helpers,cbhi_verify_ajax,fetch_affected_clients}.php, reports/sections/{auth,revenues_model}.php, services/orientation.php, reportz/periode.php, labo/{find_lab,find_lab_rendez_vous,labo1_search}.php.
- Print-only documents, registers and paper forms (no top bar): pharmacy/reporting/{print_*,inv_print*,cons-req_view*,req_view*,request,cons-request-rec,perte1,journal2,internal}.php, pharmacy/printed.php, pharmacy/dispense/guide.php, pharmacy/outpatient.php, stockform/* (fiche-stock*, sto*, stock_form*, edit/*), conso_journal/*, reportz/* (OPD/PCIME/RED/YELLOW registers and exports), orders_delete/*, location/examen.php, tarification/{acts,products}.php, cbhi/cbhi_invoice.php, reports/weekly-PDF.php, reports_med/weekly-PDF.php, manager/{diagonosis_database,find_diseases_ids,idrs_setup}.php (developer helper pages), labo/{consommation1,datedetails,find-served2,lab-co,lab-co1,lab-new,lab-rendez-vous,lab,labo1,laboratory-new,labox,no,tabs-new,waiting-listx}.php (legacy frameless fragments), laboratory/{edit_labor,exams,examsss,labor}.php.
- Backups, copies, tests: *.bak ignored.

## Needs manual attention

- Legacy "banner" pages tagged through php/header.php or php/reports-header.php (root-level helpers, not in this group) were tagged page-by-page in their own `</head>`; if those root helpers later get the tag, the duplicates are harmless (MS_I18N_TAG_DONE guard).
- cbhi/cbhi_client_details.php and cbhi/approvebill.php have no recognised top bar and no slot; the language switch shows as the floating pill there.
- laboratory/sections/navbar.php (included by laboratory/labo.php, which is tagged) and labo/head.php were left untouched.
- Dictionary limits: text built in JS by concatenating fragments with dynamic values, and French-only paper registers (reportz/*), are not translatable by the exact-match engine.

## group: integrations

# Inject log - integrations

Group: integrations (hivcare, transfert, rhie-local, rhie, monitor, online, hearts, detail; fp harvested only, not edited).

## Edited files (tag injected, verified: cmp OK, php -l OK, tag appears once)

| File | Kind | Bytes before | Bytes after | Lang slot added |
|---|---|---|---|---|
| hivcare/index.html | html | 665 | 768 | no (floating pill) |
| hivcare/index_app.html | html | 665 | 768 | no (floating pill) |
| hivcare/register.php | php | 45418 | 45476 | no (floating pill) |
| transfert/transfers_dashboard.php | php | 12656 | 12763 | yes |
| transfert/transfer_metrics.php | php | 4496 | 4607 | yes |
| rhie-local/hie-lookup.php | php | 10777 | 10876 | yes |
| rhie-local/ops-dashboard.php | php | 8939 | 9040 | yes |
| rhie-local/upload-manager.php | php | 8106 | 8207 | yes |

None of the edited files is a shared shell include; all are pages.

## Skipped (no top bar, redirect stub, fragment or built bundle)

- fp/: not edited by instruction (strings harvested into integrations.json only).
- hearts/reports.php, hearts/worklist.php: 301 redirect stubs to care/ (agent care owns the target).
- rhie/views/referral.php, rhie/views/referrall.php, monitor/*.php (encounterFour, encountersReport, encountersReport1, form, try, updated_encountersReport, updatefour), online/add_labour_entry.php, online/view_data.php, detail/bill.php, detail/eligible.php: have a </head> but no top bar (plain forms/reports), so no switch was injected.
- rhie/views/dashboard.php, transfert/referral.php, detail/details.php, detail/members.php, detail/sections/*, monitor/fetch_*.php, api/controller/model/batch PHP: fragments, includes or JSON/API endpoints with no <head>.
- hivcare/hivcare-frontend (React/Vite SPA): source only; its built output is served through hivcare/index.html and hivcare/index_app.html, which were injected.
- hivcare/register.php was injected as a judgement call (floating pill, no recognised top bar).
- The hivcare SPA has its own FR toggle (hivTranslations.js, applyDomTranslations.js); it may overlap with the shared pill on index.html / index_app.html.

## Needs manual

- none (no page emitting HTML only through echo/heredoc was touched).

## Dictionary

- lang/dict-src/integrations.json: 4507 rows [english, french, kinyarwanda]; rows already present in other dict-src files were dropped. Kinyarwanda is a best-effort draft and should be reviewed. Demo data (patient names, UPIDs, districts) and code fragments were not translated.

## added by the lead

- fp/index.html: replaced assets/js/i18n.js by ../lang/i18n.js (same switch, shared choice and dictionary); fp/assets/js/i18n.js kept (unused)
- app/views/layouts/header.php: tag added (used by reception.php, homex_1.php)
