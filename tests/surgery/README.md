# Surgery tests (PLANS/12-surgery)

Integration tests use ONLY the scratch database `<dev db>_sgtest`; `_bootstrap.php` refuses any other name.
The dev database is read (structure + a few reference tables) to build it, never written.

```
php tests/surgery/make_scratch_db.php   # (re)builds <dev>_sgtest: host structure, reference data, care + surgery migrations, fixture
php tests/surgery/rules_test.php        # SurgeryRules / catalogue / access, no DB
php tests/surgery/migration_test.php    # runner guard, up, idempotent up, CHECK / PK / FK, down + re-up
php tests/surgery/backend_test.php      # models + controller: keys, validation, no cross-patient write, lock, reopen, soft delete, history, roles, selftest
PW=…/node_modules/playwright-core CHROME=…/chrome tests/surgery/ui/run_ui.sh   # real pages + endpoints in headless Chromium
```

| File | What | Database |
|---|---|---|
| `rules_test.php` | field normalising, dependent fields, completion rules, checklist N/A, write roles | none |
| `migration_test.php` | `sg_` boundary guard, schema, constraints, down/re-up | scratch only |
| `backend_test.php` | create from a billed act or typed name, queue check, order ownership, save/validate, cross-patient refusal, checklist, complete → read-only, reopen with reason, soft delete, earlier visits, shared History for service 8, selftest | scratch only |
| `ui/run_ui.js` | OPD Adults reference vs Surgery: same 12 steps, step 4 = Surgical Records; worklist → `opd/surgery.php`; vitals gate; the whole record filled, completed, reopened; typed procedure + removal; history; overview; reload retrieval; no console/HTTP error beyond the OPD Adults baseline; 415/409 guards; tablet + phone; manager read-only + 403; anonymous 401 on the real Apache | scratch copy of the tree (`serve.sh`) |

`ui/serve.sh` copies the tree to `$TMPDIR/sg-tree`, points the copy's `config/database_config.php` at `_sgtest`, and adds a
test-only router there that signs requests in as `SG_ROLE`. The real tree's login and config are not changed.
