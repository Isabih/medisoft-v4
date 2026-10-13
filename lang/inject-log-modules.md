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
