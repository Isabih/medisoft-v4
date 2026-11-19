# Nutrition module tests (PLANS/09-nutrition)

No PHPUnit in this repo, so these are plain CLI scripts (same shape as `tests/dental/`). Each prints PASS/FAIL
lines and exits non-zero on a failure.

| Script | What | Database |
|---|---|---|
| `rules_test.php` | WHO tables cited; engine identities on every table; WHO printed SD values; the two eBuzima probes; 0.7 cm length/height correction; coverage limits; missing / invalid / out-of-range input (null, never 0); classification boundaries (Appendix C, incl. the D3 inconsistency); adult BMI (D4); BMI-for-age; MUAC / oedema flags; catalogue lists | none |
| `migration_test.php` | shared runner, module `nutrition`: guard (host tables, FKs, other prefixes, schema-qualified names), `up`, repeat `up`, constraints (one open episode, one ledger row per order, one month, one visit per day), no FK outside, `down` + re-`up`; `services` registration (register, idempotent, blocked when 18 is taken, refused removal once episodes exist) | scratch only |
| `backend_test.php` | the controller behind the endpoints, through the spec's end-to-end scenario and edge cases: referral → enrolment link, Moderate → Normal follow-ups, host vitals reused and conflicting values refused, RUTF distribution on a live dispensing (duplicate / other patient / cancelled / non-nutrition refused, stock untouched), FBF Women and Children conditions and monthly uniqueness, growth monitoring with corrected age and charts, discharge and re-enrolment, due / overdue / defaulters, reports, roles (403), host-table checksums unchanged, no `appointement`, selftest | scratch only |

**Scratch database.** Integration tests refuse any database whose name does not end in `_nuttest`. Credentials come
from `config/database_config.php` when present, else from `link.php`. Fixtures (test patients, a test RUTF product,
test orders and vitals) are created in the scratch copy only.

```bash
php tests/nutrition/make_scratch_db.php
```
```bash
php tests/nutrition/rules_test.php
```
```bash
php tests/nutrition/migration_test.php
```
```bash
php tests/nutrition/backend_test.php
```

Drop the scratch database when done: `DROP DATABASE <dev db>_nuttest;`.
