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
