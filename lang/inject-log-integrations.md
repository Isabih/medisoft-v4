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
