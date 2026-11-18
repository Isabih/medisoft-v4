# The shared consultation shell moved out of `pcmi/` into `care/` (13 Sep 2026, 20:0x–20:25)

Festus: "why do we have to pass through pcmi to go to the ANC worklist?" — because the shared shell (worklist, care modal, styles, sidebar, rules) was first built for PCIME and lived in `pcmi/`. Every queue reuses it with `?service=N`, so OPD Adults, the six siblings and CPN all showed `pcmi/` in the address bar. **Now one neutral folder, `care/`, holds the single shared copy of everything.** (It was first named `hearts/` for ~20 minutes; Festus renamed it `care/` because "HEARTS" is the NCD module's name. The design-system stylesheet keeps its file name `hearts.css`; only the folder changed. The host's own `consultation/` folder — services 4, 6, 8, 14 — was NOT touched; it has its own `sections/navbar.php` and `plaintes.php`, so the shell could not live there.) Nothing was duplicated; nothing in the DB changed.

## What lives where now

| `care/` (the ONE copy — edit here) | Stays in `pcmi/` (PCIME-only) |
|---|---|
| `worklist.php`, `reports.php` | `pcmi.php`, `pcmi-red.php`, `pcmi-yellow.php` |
| `api/` — `hz_clinical.php`, `worklist.php`, `patient_search.php`, `report_register.php`, `report_diag.php`, `report_hmis.php`, `report_hmis_opd.php`, `lab_suggest.php`, `plaintes_top.php`, `ref_open.php`, `growth.php` | `sections/patient.php`, `doctor-notes.php`, `tabs-consult.php`, `php/`, `zone.php`, `plaintes-red/yellow.php`, `input_vitals.php`, `endpoint/`, `js/navbar.js`, `pcmi.js` … |
| `css/hearts.css` | |
| `js/care-modal.js` (v=22), `js/apps-modal.js` (v=6) | |
| `sections/sidebar.php`, `navbar.php`, `complaints.php` | |
| `data/lab-suggestions.json` (+ schema, `refs/`), `tools/validate_suggestions.php` | |

## Old paths keep working (so nothing unknown breaks)

- `hearts/*` (the 20-minute name) → same redirect/shim set as `pcmi/`, pointing at `care/`. Delete the whole `hearts/` folder by hand.

- `pcmi/worklist.php` and `pcmi/reports.php` → **301 redirect** to `care/…` with the query string.
- `pcmi/api/*.php` (the 11 moved) and `pcmi/sections/{sidebar,navbar,complaints}.php` → one-line `require` shims of the `care/` file. Same behaviour, no second copy.
- `pcmi/css/hearts.css` → `@import` of `care/css/hearts.css`.
- `pcmi/js/care-modal.js`, `pcmi/js/apps-modal.js` → **stubs that only log an error** (a JS file cannot re-export). Every known consumer was repointed; if some page still loads the old path, its modal will visibly not build and the console says why.
- `pcmi/data/`, `pcmi/tools/` — stale copies left in place (cannot delete from here). **Delete them by hand**, together with the `.2026-09-13-before-hearts.bak` files, once you are happy.

## Pages repointed

`opd/opd-adult.php`, `cpn/cpn.php`, `pcmi/pcmi.php`, `pcmi/pcmi-red.php`, `pcmi/pcmi-yellow.php` (css, js, sections, `HZ_CARE.api`/`worklist`, `$hz_shell`), `opd/plaintes.php` + `pcmi/plaintes.php` (complaints wrapper), `applications1x.php` (all 10 worklist tiles → `care/worklist.php?service=N`). `care-modal.js` defaults are now `../care/api/` and `../care/worklist.php` (the PCIME pages rely on them). The sidebar variable is `$hz_shell` (`$hz_pcmi` still accepted; NOT `$hz_care`, which is the pages' HZ_CARE config array). Redirects between the three PCIME pages and from `complete_token.php` still point at `pcmi/pcmi*.php` — correct, those pages did not move.

## Verified live

`care/worklist.php` services 2 / 1 / 7 (ANC, OPD Adults, IMCI titles, rows, Open care links), `care/reports.php?service=1`, both APIs; old `pcmi/worklist.php` and `reports.php` redirect; `cpn.php` (client 9627), `opd-adult.php` (9625) and `pcmi.php` (9592, 14 Aug) load only `care/` assets, build the care modal, complaints chips come from `care/api/plaintes_top.php`, and the only PHP warning is the host's `$encount_id`. All 10 launcher tiles point at `care/`.

## Backups

`pcmi/pcmi.php`, `pcmi-red.php`, `pcmi-yellow.php`, `pcmi/reports.php`, `opd/opd-adult.php`, `pcmi/js/care-modal.js`, `pcmi/js/apps-modal.js`, `pcmi/sections/complaints.php` → `*.2026-09-13-before-hearts.bak` beside each. The other moved files are byte-identical copies of what was in `pcmi/` (plus the path edits listed above).

## Working copy

`/home/claude/opd-ui/care/` is now the working tree for the shell; the old `/home/claude/opd-ui/pcmi/` copies are obsolete. Staged deployment sets: `/mnt/user-data/outputs/deploy2/hearts_200126/` then `care_201948/` (manifest.json lists every file → device path).
