# Send to HMIS in Medisoft (29 Nov 2026)

**Manager → HMIS reports → Send to HMIS.** The report page gets a button (titulaire, manager, admin) that opens one dialog:

1. **Your HMIS account**: the user pastes their own HMIS personal access token once. Medisoft checks it with HMIS
   (`GET /api/me`) and keeps it encrypted. **Sends for**: the HMIS facility the figures go to. An HMIS account often
   covers a health centre and its health posts (assigned units and their children are listed); the user picks one
   when saving the first token (no default) and can change it any time in the dialog (`hmis/api/hmis_facility.php`).
   The facility is named again in the Check result and in the send confirmation.
2. **Figures from this report**: what will be sent for the month, by HMIS dataset, with the rows left out and why.
3. **Check with HMIS** (dry run, nothing saved) → **Confirm send** (enabled only when HMIS accepts every figure).
   Optional "Also mark the datasets complete". The current month can't be sent (HMIS opens a month after it ends).

The figures are computed on the server from the **same models that print the report** (`hmis/api/HmisReportValues.php`).
The browser never sends numbers and never sees the token.

## What is sent (122 fields, all marked `yes` in the mapping)

| HMIS dataset | Report rows | Source in Medisoft |
|---|---|---|
| 01 OPD | II A new/old cases; II C1 referrals; II D zone / hors zone; 20 disease rows ≥ 5 years; 7 eye/ear/oral rows by 0-19 / 20-39 / 40+ | `OutpatientCaseVisits`, `HmisFormModel::outpatient()`, `HmisIndicatorModel` |
| 03 Malaria | fever cases, 6 simple malaria rows, severe malaria referred, malaria cases in OPD by age/sex | `HmisIndicatorModel` |
| 04 NCD's (injuries) | road traffic, burns, other injuries | `HmisIndicatorModel` |
| 05 Hospitalisation | admissions and deaths by age + totals (only where the IPD module is used) | `HmisFormModel::hospitalizations()` |

**Not sent on purpose** (HMIS stores a 0 as real data): rows the report leaves blank (counter-referrals, malaria
treatment with AL), `check` rows whose meaning differs from the report (diarrhoea, other acute respiratory,
refractive errors, ear rows other than "other ear diseases", all IMCI age bands), a section whose source can't be
read, and new/old cases when no consultation at all is found for the month. The dialog lists them under "Not sent".

To send another row: add it to a map in `HmisReportValues.php` (the key must exist in `hmis/mapping/hmis_mapping.json`)
and run the tests. Next candidates: obstetric/deliveries, postnatal care, vaccination, family planning, laboratory
(`HmisFormModel` already computes them; each needs its rows matched to mapping keys).

## Files

| File | |
|---|---|
| `db/migrations/2026_11_29_hmis_send.sql` | tables `hmis_credentials`, `hmis_facility`, `hmis_submissions`; applied by the auto migration on the first request |
| `hmis/api/hmis_send.php` | `POST {period, mode: preview / check / send, complete}` |
| `hmis/api/hmis_token.php` | `GET` status, `POST` save token (sets the facility the first time), `DELETE` remove |
| `hmis/api/hmis_facility.php` | `POST {orgUnit}` change the facility (must be one of the user's HMIS facilities) |
| `hmis/api/HmisReportValues.php` | report → mapping keys |
| `hmis/api/HmisClient.php`, `HmisPayloadBuilder.php`, `HmisTokenVault.php`, `_bootstrap.php`, `hmis_config.php` | from the kit, reviewed and fixed (below) |
| `hmis/mapping/hmis_mapping.json` | 1,445 HMIS fields (not served over the web) |
| `manager/hmis.php` | button + dialog markup added; the report itself unchanged (backup: `manager/hmis.php.2026-11-29.bak`) |
| `manager/assets/js/hmis-send.js`, `manager/assets/css/hmis-send.css` | the dialog |
| `hmis/tests/test_kit.php` | 36 checks (+1 live). Run from the Medisoft folder: `php hmis/tests/test_kit.php` |
| `hmis/docs/` | kit README, mapping workbook, examples, mapping scripts (not served over the web) |

## Setup per centre

Nothing to do by hand, on any OS or install folder (paths are worked out from where Medisoft is installed):
- the tables create themselves (auto migration);
- the token encryption key is created on first use in `<server root>/secrets/hmis_token_key.txt`, outside the web
  root: `C:\xampp\secrets\` (Windows XAMPP), `/opt/lampp/secrets/` (Linux XAMPP), `/var/www/secrets/` (Ubuntu
  Apache). If the web server cannot create it (Linux folder owned by root), the dialog says so: create the file once
  with `php -r "echo base64_encode(random_bytes(32));"`, readable by the web server user. Keep a copy; losing it only
  means users save their tokens again. Override: environment variable `HMIS_TOKEN_KEY_FILE`;
- the CA bundle for HTTPS is found automatically (XAMPP's own on Windows/Linux/macOS, else the OS bundle);
  set `HMIS_CA_BUNDLE` in `hmis/api/hmis_config.php` only if HMIS calls fail with an SSL certificate error;
- the facility is chosen when the first token is saved.
Who may send: `HMIS_SEND_ROLES` in `hmis/api/hmis_config.php` (`users.post`, lower-case).

## Kit review: fixes made

- CSRF: POST must be `application/json` and same-origin. Otherwise another site could trigger a real send with the user's session.
- Errors always come back as JSON (missing key file, missing tables), never an HTML error page.
- Month validated (01-12); current month refused before calling HMIS.
- A token refused part-way through a send: the answer lists the datasets already sent.
- "Mark complete" only when HMIS accepted every value of the dataset.
- Values must be numbers (`true` was sent as "1"); `inMedisoftReport = no` keys give a warning.
- CA bundle setting for XAMPP; removing a token deletes the row instead of keeping it as "revoked".

## Before going live

1. Open Manager → HMIS reports for last month → Send to HMIS. Save a real token: the dialog shows the HMIS username and facility.
2. **Check with HMIS** and compare a few figures with what HMIS already holds.
3. Pilot **Confirm send** at one centre, then look at the month in the HMIS data entry app.
4. `php hmis/tests/test_kit.php` on the server: the last check calls HMIS with a fake token (should be classified AUTH).

Not verified yet against the live server: a real send (`dryRun=false`), `completeDataSetRegistrations`, and the
answer to an expired (well-formed) token.
