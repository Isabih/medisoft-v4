# Eye-care module tests

These tests never touch a real Medisoft database. They run the module's own files against a **scratch database
`kibungo_eyetest`** that `harness/seed.sql` builds (the host tables the module reads - patients, services, clientts,
vital_sign, upid_patients, diags, diag_client, insurances, the address tables - with nine clients, four of them in the Eye-care queue today).
`harness/reset.sh` rebuilds the scratch database from the seed and applies the migrations; both tests call it first.

| File | What it checks |
|---|---|
| `endpoint_test.py` | Every `api/*.php` endpoint over HTTP: reads, saves, validation (400), completed/locked records (409), roles (403 `role`), anonymous (401 `auth`), the 92-day register limit, JSON-only writes (415). Includes client search, registration (validation, duplicates, TEMPID / UPI / MUSA, rollback), the queue, the appointment book, the Eye-care List filters and paging, the dashboard, and the behaviour without migration 003. 191 checks. |
| `run_ui.js` | The screens in headless Chromium at 1366x768 (and 1024): worklist, the five stages, the 24-symptom grid with the eye choice and the Other-text rule, the asymmetric 11-item assessment, treatment, review/complete/reopen, reload persistence, a failed save with Retry, register and CSV, the Eye-care List / Appointments / Dashboard menus, the New / search client pop-up (search, add to queue, registering a client), the New consultation picker, booking and rescheduling a next visit, roles (the manager sees only Dashboard and Eye Register), signed-out banner. 122 checks. |
| `../db/selftest.php` | The read-only health check a centre runs after `git pull` (tables, columns, catalogue, stored data rules, anonymous probes). |

## Running them (cloud or any machine with PHP 8, MariaDB/MySQL, Node + Playwright)

```
# 1. a scratch MariaDB and the seed (adjust the socket / user in harness/link.php if yours differ)
bash harness/start_scratch_mariadb.sh
mysql --socket=/tmp/mdb.sock -uroot < harness/seed.sql
# (the tests rebuild it themselves with harness/reset.sh; EYE_SITE=<site dir of step 2> if it is not /home/claude/eyetest/root)

# 2. a stand-in site root: link.php (scratch DB), img/icon.jpg, and a copy of eye/
mkdir -p site/img && touch site/img/icon.jpg && cp harness/link.php site/link.php && rsync -a --exclude tests ../ site/eye/

# 3. migrations, then the server (workers: the selftest calls the API from inside a request)
(cd site && php eye/db/migrate.php action=up)
(cd site && PHP_CLI_SERVER_WORKERS=6 php -S 127.0.0.1:8100 -d auto_prepend_file=$PWD/../harness/prepend.php -t .) &

# 4. the tests
python3 endpoint_test.py http://127.0.0.1:8100
NODE_PATH=<dir with playwright> node run_ui.js
```

`harness/prepend.php` stands in for the Medisoft login: the `post` cookie is the signed-in user's post
(`nurse`, `manager`, `anon` = signed out). Both tests reset the scratch database first (`harness/reset.sh`).
The tests write only to `kibungo_eyetest`.
