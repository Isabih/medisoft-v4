# Code quality pass — 7 Oct 2026 — developer notes

Scope: `care/` (the shared shell), `anc/`, `maternity/`, the consultation pages `cpn/cpn.php`, `opd/opd-adult.php`,
`maternity/maternity.php`, `pcmi/pcmi*.php`, and `app/models/anc/`. Rule throughout: **behaviour unchanged** — same
HTML, same JSON, same DB writes, same URLs and ids; the database untouched. Every phase was proven before/after
(response hashes, render harnesses, equivalence runs, live checks); the detailed log is the project doc
`claude/code-quality-pass-status.md`. Module maps: `care/README.md`, `anc/README.md`, `maternity/README.md`.

## What changed, in one table
| Area | Before | After |
|---|---|---|
| care/api | each endpoint its own guard, JSON helper, column readers (`ad_*`, `mr_*`, `fu_*`, 4× `hz_fail`, 2× `hz_dob_expr`) | `api/lib/{bootstrap,host,read,respond}.php` — one guard, one envelope, one set of readers, the host's ids/codes as constants |
| sidebar | three copied `<aside>` blocks | one data-driven aside |
| worklist.php / reports.php | 972 / 1 361 lines, scripts inline | 174 / 316 lines; `js/worklist.js`, `js/reports.js`, `config/worklist-profiles.php` |
| care modal | one 2 602-line file, profiles and clinical limits inline | `care-rules.js` + `care-profiles.js` + `care-modal.js` (engine) |
| outcome A/H/R/C/D | copied in cpn + opd (+ opd.js) | `sections/outcome-opd.php` + `js/host-outcome.js` |
| transfer banner | copied in cpn, opd, maternity | `sections/transfer-banner.php` |
| orientation dialog | copied in cpn, opd, maternity | `sections/orientation-modal.php` + `js/host-orientation.js` |
| anc/sections | SQL, 19 inline scripts and 4 style blocks in the views; 42 `alert()`; anc.js loaded 8× | `AncFollowupViewModel`, `assets/js/sections/*.js`, styles in `anc.css`, `ancToast()`, anc.js once |
| dev leftovers | `?debug=` branches, dev `console.log`s | removed |

## How to work in it now
- Need a per-page value in a script? Put it in the page's `window.HZ_*` / `ANC_CTX` object; the script files carry no PHP.
- Adding a queue to the worklist: one entry in `care/config/worklist-profiles.php`; the sidebar reads `$hz_*` flags.
- Adding a care-modal profile: one factory in `care/js/care-profiles.js` (the modal refuses an unknown profile loudly).
- A new care/ API: start with `require_once __DIR__ . '/lib/bootstrap.php'`, answer with `hz_ok()` / `hz_fail()`.
- Clinical limits live in `care/js/care-rules.js` **and** `care/api/hz_clinical.php` — change both, with Festus's confirmation.
- Bump the `?v=` cache tag when you change a script or stylesheet.

## Deliberately NOT changed (decisions for Festus, not oversights)
- `rd_num("9,5")` reads 95 (decimal comma stripped) — historic; fixing moves Hb/weight values on the dashboards.
- `reports.php` links `hearts.css?v=106`, `worklist.php` v107 — same file; align at the next CSS change.
- PCIME (`pcmi/pcmi*.php`) keeps its **older** banner (shows the current service as "To") and orientation dialog (native `alert()`,
  no service-required guard), and its own checkbox outcome endpoint. Aligning them to the shared pieces changes what the nurse
  sees — do it as a deliberate improvement, not a refactor.
- The `anc/api/` write endpoints and `cpn/js/opd.js` (host NAC handler) — untouched.
- The labour-guide autosave block in `maternity.php` and the `labour-guide/*` forms — a module of their own, fenced verbatim.
- `maternity.php`'s three page-local read queries (queue pill, discharge lock) — defensive inline try/catch, no duplication to remove.

## Files to delete (cannot be deleted from the assistant's side) — `_cleanup-2026-10-07.bat` does it
care/api/anc_register.php · care/tools/describe.php · care/sections/worklist-anc.php.2026-10-06.bak · care/*.2026-10-06.bak and
care/sections/*.2026-10-06.bak · care/js/care-modal.js.2026-10-07.v30.bak · anc/assets/js/anc.js.2026-10-07.bak ·
anc/sections/*.2026-09-13.bak · anc/assets/css/anc.css.2026-09-13.bak · anc/js/followup.js.2026-09-13.bak ·
anc/debug_network.js · anc/network_fix.js · anc/php/get_or_create_pregnancy.php · anc/php/save_vitals.php (0 bytes) ·
anc/api/test_cors.php · maternity/_backups/maternity.php.2026-10-06.bak.
Keep `app/models/cashier/*.bak` (not this pass's).

## Still to run / decide
- `anc/db/2026-10-anc-followup-log.sql` (three new tables for the ANC follow-up log; nothing else).
- HIV source for the ANC dashboard; MUAC data-quality rule; the empty `anc_lab_panel` row on a first package.
- Test data to remove when wanted: patients 9629/9630 and their 7 Oct rows (list in `claude/anc-live-test-2026-10-07.md`).
