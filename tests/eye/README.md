# Eye-care tests

These run against a **scratch database whose name ends in `_eyetest`** (for example `kibungo_eyetest`).
`_bootstrap.php` refuses any other database name, so the live `kibungo` database is never touched.

| Script | What it checks |
|---|---|
| `rules_test.php` | catalogue + rules (no database) |
| `migration_test.php` | migration up / down / re-up, ledger, module boundary guard |
| `backend_test.php` | models, controller, roles, validation, selftest |
| `endpoint_test.php` | worklist chips and register endpoint |
| `ui/run_ui.sh` | the care modal for Eye-care in headless Chrome: renders the real `opd/opd-adult.php` (service 3), fakes only the eye endpoints (`stub.js`), runs `drive.js`; same pattern as `tests/dental/ui` |

Set `EYE_TEST_DB`, `EYE_TEST_HOST`, `EYE_TEST_PORT`, `EYE_TEST_USER`, `EYE_TEST_PASS` to point at your scratch server,
then run `php tests/eye/<script>.php`. `make_scratch_db.php` builds the minimal host tables (patients, services, clientts).

`ui/run_ui.sh [client_id] [date]` needs a patient queued in service 3 on that date and `CHROME=` (default `google-chrome`).
Not covered here: real saves against the exercise database — do the live test in `PLANS/03-eye-care/implementation-status.md`.
