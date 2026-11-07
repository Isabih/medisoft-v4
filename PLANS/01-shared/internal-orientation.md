# Internal Orientation (internal patient transfer) - analysis, 2026-10-30

Compared: old copy `C:\xampp\htdocs\RHIE-medisoft` vs current `rhie-medisoft-v-2026`.

## How it works (same logic in both copies)

1. **Button** "Internal Orientation" in the consultation page's action bar calls `openInternalOrientation()`.
2. **Dialog**: service dropdown (`services` except ids 12, 16, 17) + required reason.
3. **Submit** posts `client_id, from_service_id, to_service_id, transfer_date, reason` to `APIs/opd/internal_transfer.php`.
4. **API** (a) if the patient has no `clientts` row for the destination service that day, inserts one (token = patient's rows that day + 1, visit code `v-yymmdd-<fosa>-<patient>` = same visit code as the original), so the patient appears in the destination worklist; (b) always inserts a row in `internal_transfers` (client_id, from_service_id, to_service_id, transfer_date, transfer_reason, transferred_by, created_at).
5. **Banner** "Transfer Information: From / To / Reason" = latest `internal_transfers` row for the patient, shown in the patient header. `app/views/forms/form_copy_nurse.php` (Fiche MUSA) prints the transfer for patient + date.
6. Nothing is copied or moved: orders stay on the patient + date; the destination just gets a queue row.

## Finding: it is already in v-2026

`APIs/opd/internal_transfer.php` is byte-identical. v-2026 has it refactored into shared pieces: `care/sections/orientation-modal.php`, `care/js/host-orientation.js` (in-dialog messages, `window.HZ_XFER`), `care/sections/transfer-banner.php`. Wired in `opd/opd-adult.php` (so every care-modal service: OPD, Eye-care, Dental...), `cpn/cpn.php`, `cpn/cpn-hearts.php`, `maternity/maternity.php`, `ncds/ncds.php`, `consultation/consultation.php`. NCD (HEARTS360) also has `hearts360/api/save-internal-transfer.php` (v-2026 uses the selected visit date; the old copy used today).

## Gaps / weaknesses (apply to both copies)

1. `internal_transfers` is created by no migration or installer, only present in `db/gisenyi_198.sql` (with FKs to services and users). A fresh install has no table.
2. The banner shows the patient's latest transfer ever (no date / service filter): it persists on later visits and on the origin page.
3. API: no role check, no transaction (two inserts), no check that from <> to or that the service exists, a transfer row is inserted even when the same transfer was already recorded; the sender's queue row is not closed.
4. HEARTS360 `save-internal-transfer.php` only writes `internal_transfers` (no `clientts` row), so the patient does not reach the destination worklist.
5. `form_copy_nurse.php` builds SQL from `$_GET['client_id']` / `$date` without binding (SQL injection).
6. The hard-coded exclusion list (12, 16, 17) lives in the modal.
7. Not wired: `hivcare/` app, `fp/`, PCIME has its own older copy.

## Fixes applied 2026-11-02 (v-2026)

Backups of every edited file: `<file>.bak-2026-11-02-before-internal-transfer-fixes`.

| Gap | Fix |
|---|---|
| 1 table | `db/migrations/2026_11_02_internal_transfers.sql` (picked up by `db/auto_migrate.php`, idempotent, no FKs); the API also creates the table and retries once if it is missing |
| 2 banner | `care/sections/transfer-banner.php` (OPD / care modal, CPN, maternity): only the transfer of the visit date, on the service it went to or came from. Inline copies in `consultation.php`, `pcmi.php`, `pcmi-red.php`, `pcmi-yellow.php`, `cpn-hearts.php`: same date filter and `to_service_id = this service` |
| 3 API | New `APIs/opd/internal_transfer_lib.php` (`hz_xfer_run`), used by `APIs/opd/internal_transfer.php`: signed in; non-clinical roles refused (reception, caissiere, accountant, pharmacist, laboratin, Verification); patient and both services must exist; from <> to; destination not 12/16/17; valid date; reason 3-1000 characters; one transaction; same transfer twice = no-op ("already sent"); closed or deleted destination row is re-opened; same visit code as the patient's other rows that day; sender's `clientts` row closed (`token_end`) |
| 4 NCD | `hearts360/api/save-internal-transfer.php` uses the same routine (sender service 10 unless the page sends `from_service_id`), so the patient reaches the destination worklist. `ncds/ncds.php` reloads after a transfer (it redirected to `opd/internal-transfer.php`, which does not exist) |
| 5 SQL | `app/views/forms/form_copy_nurse.php`: prepared query, id cast to a number; `form_copy_nurse_backend.php`: client_id / service digits and date format checked; root `form_copy_nurse.php`: id, date and vn coerced before the ~50 queries |
| 6 wiring | PCIME (`pcmi*.php`) already has the dialog and uses the same API, so it gets all the API fixes. HIV Care and FP are separate single-page apps with their own registers and no Medisoft queue; not wired (a design decision, see below) |

Responses keep the old shape `{status, message}` and HTTP 200 for a refusal (every page reads `response.status`), with extra `duplicate` and `to`.

Tested on a local copy: every refusal, the happy path, double submit, return transfer (closed row re-opened), deleted destination revived, NCD-style transfer with no sender row, rollback when the log insert fails (no queue row left behind), missing table self-created, migration run twice, banner on the right/wrong service and date, Fiche MUSA query with injection strings.

## Not changed, recommended

- `app/views/complete_token.php` ("Complete") closes **every** open `clientts` row of the patient for that date, not only the page's service, so completing at the sender also closes the receiving service's row. Adding `AND service_id = :service` fixes it; left alone because it changes the Complete button for every service.
- HIV Care / FP: decide first whether those patients should have a Medisoft queue row at all.
- The dialog list (all services except 12/16/17) and the roles list live in `internal_transfer_lib.php` (constants at the top).

## Update 6 Nov 2026: Internal Transfer service (20), the tab, Settings page

**Request:** re-add the Internal-Transfer application on Clinical Services (receives the people sent into it, service 20), move the Internal transfer button into the tabs (same popup), re-add the table setup in Settings.

| Part | What was done |
|---|---|
| Service 20 | `db/migrations/2026_11_06_service_inter_transfer.sql` adds `services` row (20, 'INTER-TRANSFER') only when id 20 is free and the name unused (idempotent, picked up by `db/auto_migrate.php`). Service 20 joins `HZ_ADULT_PAGE_SERVICES` (`care/api/hz_clinical.php`, constant `HZ_INTER_TRANSFER_SERVICE`), so the worklist is the OPD-style one; `opd/opd-adult.php` routes it to itself (both switches; before, it fell to consultation.php), `pcmi-yellow.php` likewise, and `app/views/complete_token.php` redirects Complete to it. |
| Tile | `applications1x.php`: `INTER-TRANSFER` -> `care/worklist.php?service=20` (group 'other', description "Patients sent here from another service"). The old tile pointed at id 18 (now NUTRITION) and was hidden on 16 Oct. TRANSFERS (RHIE e-transfer) is unchanged. |
| Tab | `app/views/manage_consult.php` (shared tab bar of OPD, PCIME, NCD, consultation, CPN-hearts): new `INTERNAL` tab next to REFERENCE, opens the same dialog (`care/sections/orientation-modal.php`, `openInternalOrientation()`), removed again by script on a page without the dialog (PCIME red/yellow). The care popup shows it as step "Internal transfer" after Referral (`care/js/care-modal.js`: whitelist, label, icon; it is never locked by the vitals gate and the gate counts the other steps exactly as before). The action-bar button was removed from opd-adult, pcmi, consultation, ncds, cpn-hearts. `cpn/cpn.php` and `maternity/maternity.php` do not use that tab bar: they keep their action-bar button. |
| NCD page | `ncds/ncds.php` had its own reason-only dialog that always sent the patient to service id 18 (OPD ADULTS in the old copy, NUTRITION here). It now uses the shared dialog (service list + reason) and `host-orientation.js`. |
| Dialog hidden behind its backdrop | `care/css/hearts.css` puts the page-level modals at z-index 1065 and the backdrop at 1070 (`body > .modal-backdrop`), so the dialog inside `.hz-app` could not be clicked. `openInternalOrientation()` (shared JS and the three inline copies) now moves the dialog to `<body>` first, like the care popup's own dialogs; the CSS was not touched. |
| Settings | New page `settings/internal_transfer_deployment.php` (sidebar key `internal-transfer`) + `APIs/opd/internal_transfer_setup.php`: table check/creation (`internal_transfers`), service 20 check/creation, migrations ledger, counts, who is waiting in service 20, latest transfers (patient code and service names only), wiring checks. Opening the page changes nothing; two admin buttons with confirmation (Create the log table, Add service 20); POST needs an admin session and the `X-Requested-With: medisoft-settings` header. Eye-care and Pharmacy cards/sidebar items/CSS, lost in the 6 Nov update of the Settings index, were put back. `settings/tables.php` (the old "Table Resets" page) is linked again under "Database tools" and now has the admin guard it lacked. |

Backups: `<file>.bak-2026-11-06-before-inter-transfer` next to each of the 18 edited files.

Tested on a local copy (MariaDB, Playwright): Settings buttons and every state (missing, id 20 taken, name on another id, ready), idempotent migration, tile, worklist 20, transfer 1 -> 20 (queue row, sender closed, log), onward 20 -> 9, NCD 10 -> 20, same-service refusal, Complete redirect, the dialog reachable over the care popup, the tab on the OPD / NCD / consultation / PCIME pages.

Not changed: `complete_token.php` still closes every open queue row of the patient for the date (recommendation of 2 Nov).
