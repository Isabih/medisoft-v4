# Code quality pass — Medisoft care/ + ANC/Maternity/OPD/PCIME (started 7 Oct 2026)

Festus: "Run code quality pass here … include even the maternity, OPD, PCMI … do the overall cleaning" → "Go".
Rules of the pass: plan first, one phase at a time, **behaviour unchanged** (same JSON, same DB writes, same URLs/ids),
DB untouched, per-phase report (changed / deliberately not changed / proof), developer note at the end (phase 7).

## Phase 0 — housekeeping (DONE 7 Oct 09:40)
- `care/api/anc_dashboard.php`: the two development branches `?debug=vitals` and `?debug=labs` removed (−22 lines).
- Dev `console.log`s removed: `anc/sections/consultation.php` (4: "🔍 Checking…", "✅ Auto-created…", "✅ Auto-activated…", "Viewing record") and `anc/sections/consumables.php` (1: "patientId/partnerId"). Both files rebuilt from the live copies staged that minute.
- `care/api/anc_register.php` confirmed dead: its only caller is `worklist-anc.php.2026-10-06.bak`.
- **For Festus to delete** (cannot be deleted from here): `care/api/anc_register.php`, `care/tools/describe.php`, `care/sections/worklist-anc.php.2026-10-06.bak`, every `*.2026-10-06.bak` under `care/`, `anc/assets/js/anc.js.2026-10-07.bak`, the 13 Sep `*.bak` under `anc/sections/`, `care/js/care-modal.js.2026-10-07.v30.bak` (once phase 3 is accepted), `anc/js/followup.js.2026-09-13.bak`, `anc/debug_network.js`, `anc/network_fix.js` (neither referenced), `anc/php/get_or_create_pregnancy.php` + `anc/php/save_vitals.php` (0 bytes), `maternity/_backups/maternity.php.2026-10-06.bak`.

## Phase 1 — shared PHP layer `care/api/lib/` (DONE 7 Oct 09:40)
New files (pure, no DB, no output on include):
- `lib/respond.php` — `hz_json()`, `hz_ok()`, `hz_fail($msg, $code = 400)`, `hz_body()`; the one JSON envelope.
- `lib/read.php` — `rd_num`, `rd_yes`, `rd_positive` (= rd_yes + reactive/réactif, for serology), `rd_filled`, `rd_date`, `rd_datetime`, `rd_dob`, `rd_in`, `rd_bp`, `rd_days_between`. Bodies are the historic ones, byte for byte in effect (25-sample equivalence run: 0 mismatches).
- `lib/host.php` — `HZ_SVC_OPD_ADULTS/CPN/MATERNITY/PCIME`, `HZ_VITAL[...]` (ids as the forms write them: 5 = RR, 30 = HR), `HZ_LAB_POSITIVE/IN_COMMENT/NEGATIVE/NOT_DONE`, `HZ_NEVER`, `hz_dob_expr()`.
- `lib/bootstrap.php` — guard → JSON header → link.php → hz_clinical → host → read → respond. One line at the top of every endpoint.

Switched to the lib: `anc_dashboard.php` (ad_* → rd_*, HZ_SVC_CPN, HZ_VITAL, HZ_LAB_*), `maternity_register.php` (mr_* → rd_*, HZ_VITAL),
`anc_followup.php` (fu_fail/fu_body → hz_fail/hz_body), `lab_suggest.php`, `report_diag.php`, `report_hmis_opd.php`, `report_register.php`
(their private `hz_fail` + inline session guard → lib + api_auth_guard, whose 401 body is identical), `report_diag.php` / `report_hmis.php`
(private `hz_dob_expr` → lib). Not touched: `worklist.php`, `patient_search.php`, `growth.php`, `plaintes_top.php`, `ref_open.php`, `hz_clinical.php`.

Proof (Festus's Chrome, SHA-256 of the raw response, before = captured before any edit): anc_dashboard 1 078 650 B `671a29c2a698`,
maternity_register 150 697 B `aa0807a16017`, anc_followup?action=log, patient_search, report_hmis 2026-08, report_hmis_opd 2026-08,
report_register svc 2 and svc 7 (Aug), report_diag error path, worklist ×4 (untouched) — all 13 byte-identical before vs after.
One slip caught by the proof and fixed within 3 minutes: typed by-ref params on `rd_bp` broke stage 7 of the dashboard; now untyped like the original.
Deliberately NOT changed: `rd_num("9,5")` still reads 95 (historic — fixing moves Hb/weight values); success bodies keep each endpoint's own `echo json_encode`.

## Phase 2 — the shell (DONE 7 Oct 09:55)
- `care/sections/sidebar.php` 149 → 114 lines: three copied `<aside>` blocks → one data-driven aside (brand, sections[], links[], icons once).
- `care/worklist.php` 972 → 174 lines: the 736-line inline script → `care/js/worklist.js`; page passes `window.HZ_WL = {service, profile, hasServices}`; the per-queue profile table → `care/config/worklist-profiles.php` (`hz_worklist_profile()`).
- `care/reports.php` 1361 → 316 lines: the 1 046-line inline script → `care/js/reports.js`; page passes `window.HZ_RP = {user, profile, tab}`.
Proof: local render harness, 19 page variants before/after identical (script folded back in); sidebar 22 combinations identical; live in Chrome
(sidebars, OPD worklist 40 patients for 13 Aug, register 40 rows, no new console errors). Not changed: `hearts.css` v106 on reports vs v107 on worklist (cache tag), `base_url` inline, `worklist-tabs.php`, `navbar.php`.

## Phase 3 — the care modal (DONE 7 Oct 10:05)
- `care/js/care-modal.js` 2 602 → 2 356 lines (engine only). Before it: `care/js/care-rules.js` (`window.HZ_RULES`: bands, limits, IITT/ANC/maternity flags, mirrored in `api/hz_clinical.php`) and `care/js/care-profiles.js` (`window.HZ_CARE_PROFILES`: imci/adult/anc/maternity factories). Missing file or unknown profile now throws instead of silently defaulting to IMCI.
- Outcome A/H/R/C/D: `care/sections/outcome-opd.php` + `care/js/host-outcome.js` (same host endpoint/params), used by cpn.php and opd-adult.php; the copy in `opd/js/opd.js` (v3) and the inline cpn copy removed; dead `validateOutcome()`/`clearOutcomeError()` gone. PCIME keeps its own (checkbox endpoint).
- Six pages load `care-rules.js?v=1`, `care-profiles.js?v=1`, `care-modal.js?v=31` (+ `host-outcome.js?v=1` on cpn/opd). Backup: `care/js/care-modal.js.2026-10-07.v30.bak`.
Proof: rules/profiles are verbatim slices of v30; Node harness, 1 332 checks, 0 differences. Live on all four profiles (cpn 9629, pcmi 4584, opd 9625, maternity 9611), no new console errors.

## Phase 4 — the ANC module (DONE 7 Oct 10:15)
- **SQL out of the views into a model.** `app/models/anc/AncFollowupViewModel.php` (new; profile answer (a) = `app/models/`): the queries from the top of
  `anc/sections/followup.php` (dating, consultation act, triage vitals, partner rapid-test, risk + factors, preventive supplies) and the two `vaccination.php`
  lookups (practitioner, facility) → methods. `followup.php` 1 214 → 903 lines, no inline SQL left. `patient_details.php`/`consultation.php` keep their own one-line `$pdo` (no query moved); lab panel still via `LabResultsModel`.
- **Inline scripts → `anc/assets/js/sections/<name>.js`** (8 sections, code unchanged); per-visit PHP values now arrive in `window.ANC_CTX`.
- **Inline `<style>` → `anc/assets/css/anc.css`** (4 blocks, verbatim). **42 `alert()` → `ancToast()`** (routes to anc-ui.js toast; `confirm()` left alone).
- **Asset loading tidied:** `anc.js` loaded once by cpn.php; cache tags bumped (anc.css v12, anc-ui.js v11, anc.js v5, section files v1, followup.js v5).
Proof: local render harness, all 8 sections identical before/after (scripts folded back in, anc.css = old + 4 moved blocks); live on cpn.php 9629 (all 8 tabs, 10 keys in ANC_CTX, helpers defined, follow-up prefilled, partner #9630 resolved, toast renders, no new console errors).
Deliberately not changed: the `anc/api/` write endpoints; `cpn/js/opd.js`; auto-create-consultation logic moved verbatim.

## Phase 5 — Maternity + the shared transfer banner (DONE 7 Oct 10:25)
Scope note: the live maternity consultation page is `maternity/maternity.php` (care-modal profile 'maternity'); its record sub-forms are the
`labour-guide/*-hearts.php` forms (a separate folder, already backed by `MaternityRecordModel` and the `app/api/maternity` endpoints), and the big
labour-guide autosave block in `maternity.php` is fenced "kept VERBATIM, not this pass" by the file itself. So phase 5's safe, cross-module win was the
one thing all three consultation pages duplicate:
- **`care/sections/transfer-banner.php` (new)** — the read-only "Transfer information" banner (most recent `internal_transfers` row for the patient,
  from→to service · reason). The identical inline block was copied in `cpn/cpn.php`, `opd/opd-adult.php` and `maternity/maternity.php`; all three now
  `require` the partial (3 copies → 1). It opens its own PDO via link2.php's Database, exactly as the inline copies did, so it needs nothing from the page but `$code`.
Proof: standalone equivalence harness ran the old inline block and the partial against a stub DB for {no transfer row, a transfer row} × {patient, no patient}
— byte-identical in all four, HTML-escaping preserved (`&lt;care&gt; &amp; &quot;obs&quot;`). Live: cpn.php 9629, opd-adult.php 9625, maternity.php 9611 all
load with no fatal/parse error, the care modal builds on each, opd-adult shows the banner from the partial (patient has a transfer row), cpn/maternity show none (no row), as before.
Deliberately not changed: the **internal-orientation modal** and `submitTransferReason()` (the markup differs per page and each has its own `$services` dropdown —
a phase-6 candidate); the labour-guide autosave block (fenced verbatim by the page, and the `labour-guide/*` forms are a module of their own);
`maternity.php`'s three page-local read queries (services label, today's `clientts` queue pill, `maternity_discharge` lock) — each is already a defensive
inline try/catch tied to the page's fallback, and moving them adds indirection without removing duplication.

## Next phases (each waits for "go")
6 OPD + PCIME: the internal-orientation modal + `submitTransferReason()` shared across cpn/opd/maternity → one partial + `host-orientation.js`; PCIME inline scripts/styles out; the `labour-guide/*` forms if Festus wants them in scope.
7 developer notes.
Open for Festus: (c) a PCIME test child (4584 used read-only so far); run `anc/db/2026-10-anc-followup-log.sql`.
