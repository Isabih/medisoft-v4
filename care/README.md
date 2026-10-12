# care/ — the shared clinical shell (HEARTS)

One shell for every queue: PCIME (service 7), OPD adults and the services that share `opd/opd-adult.php`,
CPN / antenatal (2) and Maternity (5). Written 13 Sep – 7 Oct 2026; this note is the map after the
code quality pass of 7 Oct 2026 (full log: project doc `claude/code-quality-pass-status.md`).

## Pages
| Page | What | Config it passes to its script |
|---|---|---|
| `worklist.php?service=N` | the queue of a service for a date (sickest first / queue order, filters, register search, transfer, mark complete) | `window.HZ_WL = {service, profile, hasServices}` → `js/worklist.js` |
| `reports.php?service=N` | daily register · HMIS section · counts by diagnosis (PCIME and the adult queues) | `window.HZ_RP = {user, profile, tab}` → `js/reports.js` |
| `anc-dashboard.php` · `anc-appointments.php` · `anc-reports.php` | the ANC module's pages (the reference app localhost/anc, merged 6 Oct) | `window.ANC_VIEW` → `js/anc-dash.js` (reference app.js, patched) over `js/anc-api.js` |
| `maternity-dashboard.php` · `maternity-followup.php` · `maternity-reports.php` | the maternity module's pages | `js/mat-dash.js` over `js/mat-api.js` |

The ANC queue (service 2) renders the reference worklist (`sections/worklist-anc.php`), not `js/worklist.js`.
What differs per queue on `worklist.php` is the profile table in `config/worklist-profiles.php` — wording,
care page, nurse form, age groups, vitals columns. The JavaScript never tests a service id.

## Sections (included by the pages and by the consultation pages cpn/, opd/, maternity/, pcmi/)
- `sidebar.php` — one data-driven aside. The page sets `$hz_maternity` / `$hz_anc` / `$hz_adult` (+ `$service`), optionally `$hz_shell` (path to care/), `$hz_wl_link`, `$hz_wl['title']`.
- `navbar.php` — top bar (`$hz_module`, `$hz_nav_title`).
- `complaints.php` — the shared complaints widget.
- `transfer-banner.php` — "Transfer information" banner from the latest `internal_transfers` row; needs `$code`.
- `orientation-modal.php` + `js/host-orientation.js` — the Internal Orientation (transfer) dialog; the page sets `window.HZ_XFER = {code, service, date}`.
- `outcome-opd.php` + `js/host-outcome.js` — the visit outcome A/H/R/C/D radios (ids pcm21–25) saved through `APIs/opd/updateOutcomeSelection.php` (cpn, opd). PCIME keeps its own checkbox block (a different host endpoint).
- `worklist-tabs.php`, `ancdash-body.php`, `matdash-body.php` — page bodies of the module dashboards.

## The care modal (consultation pages)
`js/care-rules.js` → `js/care-profiles.js` → `js/care-modal.js`, in that order, after `window.HZ_CARE = {...}`.
- `care-rules.js` — the clinical limits (`window.HZ_RULES`): IMCI bands and thresholds, WHO IITT, the ANC blood-pressure rule, maternity (no BP). **Each is mirrored in `api/hz_clinical.php`; change both together.** Never invent a threshold — they are Festus's decisions.
- `care-profiles.js` — what differs per profile (`imci` · `adult` · `anc` · `maternity`): texts, ranges, flags, vital warnings, how the assessment step is summarised and counted, the outcome pane. The modal throws a clear error if a profile is missing.
- `care-modal.js` — the engine: turns the host consultation tabs into the stepper, builds the overview, grades vitals, blocks medication until a diagnosis, Close encounter.

## APIs (`api/`, read only unless said)
Every endpoint starts with `require_once __DIR__ . '/lib/bootstrap.php'` — login guard, `$dbh`, `hz_clinical.php`, then:
- `lib/host.php` — service ids (`HZ_SVC_*`), `HZ_VITAL[...]` (vital_sign ids **as the forms write them: 5 = RR, 30 = HR**, the lookup table's labels are swapped), lab result codes (`HZ_LAB_*`: 1 positive · 2 value in comment · 3 negative · 4 not done), `hz_dob_expr()`.
- `lib/read.php` — readers for the host's loosely typed columns (`rd_num`, `rd_yes`, `rd_positive`, `rd_date`, `rd_bp` …). `rd_num("9,5")` reads 95 on purpose (historic); fix only with Festus.
- `lib/respond.php` — `hz_ok()`, `hz_fail($msg, $code)`, `hz_body()`.
Endpoints: `worklist.php`, `patient_search.php`, `anc_dashboard.php` (the ANC register, the reference `patients[]` contract), `anc_followup.php` (**the one writer**: follow-up log tables from `anc/db/2026-10-anc-followup-log.sql`), `maternity_register.php`, `report_register.php`, `report_hmis.php` (IMCI), `report_hmis_opd.php`, `report_diag.php`, `lab_suggest.php`, `growth.php`, `plaintes_top.php`, `ref_open.php`.
Host tables are never written from care/ except through the host's own endpoints.

## Conventions
- A page hands its script per-page values in one `window.HZ_*` object; scripts carry no PHP.
- Cache tags on `<script src>`/`<link>` (`?v=N`): bump when the file changes.
- Nothing here uses native `alert()`; messages stay in the page (toasts, in-dialog messages).
- Test patients: 9625 (OPD), 9626–9628 (CPN/maternity), 9629 + 9630 (ANC couple), 9611 (maternity, 6 Oct); PCIME child 4584 read-only.
