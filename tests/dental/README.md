# Dental module tests (PLANS/08-dental)

No PHPUnit in this repo, so these are plain CLI scripts. Each prints PASS/FAIL lines and exits non-zero on a failure.

| Script | What | Database |
|---|---|---|
| `rules_test.php` | FDI lists (all four quadrants), age bands, act classification, set validation incl. quantity reduction, surfaces, tariff normalisation | none |
| `migration_test.php` | runner guard (refuses host tables, FKs into host, other prefixes), `up`, idempotent `up`, CHECK / UNIQUE / internal FK, `down` + re-`up` | scratch only |
| `backend_test.php` | controllers + models: per-tooth / quadrant / arch, ownership (patient + date + live act), nonexistent / non-dental / other-patient orders, roles (403), quantity lowered, soft-deleted act kept, notes, visit fields, RDV, HIV/TPT, presumptive vs final diagnosis, shared History, host-table checksums, selftest | scratch only |
| `ui/run_ui.sh` | headless Chrome: the dental care modal on the real rendered page with a stubbed back end (49 checks) | dev DB, read only (page render) |

**Scratch database.** Integration tests refuse any database whose name does not end in `_dntest`.

```bash
php tests/dental/make_scratch_db.php      # (re)builds <dev db>_dntest from the dev DB, read-only on the dev DB
php tests/dental/rules_test.php
php tests/dental/migration_test.php       # leaves the dn_/care_ tables installed in the scratch DB
php tests/dental/backend_test.php
tests/dental/ui/run_ui.sh 19 2026-10-14   # a patient queued in service 9 on that date
```

Drop the scratch database when done: `DROP DATABASE <dev db>_dntest;`.
