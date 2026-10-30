# Nutrition (service 18): implementation status

16 Oct 2026. Companion to `nutrition-requirements.md` (the spec) and `architecture-map.md` (recon, reuse map,
checklist). Nothing here is committed yet; the first version (commit `965c6514`, 15 Oct) was reworked to the
Dental pattern. Migrations are applied on the dev DB `zaza` only.

## 1. How the existing services shaped it

Dental (service 9, `PLANS/08-dental`) is the only implemented module of this family; the Mental Health doc the spec
defers to is not on this machine (architecture-map §0). Nutrition follows Dental point by point: thin endpoints in
`app/api/<module>/` over a controller and models, `{ok, error, code}` envelope, login guard + JSON-only writes +
role list, the shared prefix-guarded migration runner, a care-modal profile that is the adult profile plus a delta
script plugged into the engine's opt-in hooks, worklist `extra` chips merged client-side, `tests/<module>/`.
Where the spec and the code disagreed, the code was followed:

| Spec says | Reality | Done |
|---|---|---|
| `orders.id` | the PK is `orders.order_id` | `nut_distribution.order_id` = `orders.order_id` |
| endpoints in `app/api/nutrition/` incl. `anthro.php`, `growth_visit.php` | matches the Dental layout | as named; plus `visit.php` (the modal's read), `catalogue.php`, `patient.php`, `register_service.php` |
| vitals written "through the host's own endpoint" | `app/api/opd/save_input_vitals.php` refuses anything short of the full vitals set | inside a visit the module **reads** the day's host vitals (the Vitals step saves them); it never writes `vital_sign`, and refuses a value that differs from the host's |
| one migration runner, service row as a migration | the runner refuses any object outside `nut_` | `nut_` tables via the runner; the `services` row via `register_service.php` (status / up / down, with verify) |
| service id 18 | INTER-TRANSFER already pointed at 18 in code; `zaza` holds 18 = NUTRITION | id resolved **by name**; INTER-TRANSFER tile hidden (§4) |

## 2. Requirements → implementation

| Area (spec §) | Status | Where |
|---|---|---|
| WHO engine 2006 / 2007, cited tables (2.1, D2) | done | `app/models/nutrition/NutritionGrowth.php`, `care/data/who/*.json` (WHO `anthro` @ b776d8a, `anthroplus` @ 7cfcdb3) |
| Classification as data, eBuzima verbatim, D3 / D4 flagged (App. C) | done | `NutritionRules.php`, `care/config/nut-catalogue.json` |
| Enrolment, arms, conditional fields, discharge, one open episode, re-enrolment (2.2, D5) | done | controller `enrolmentSave` / `discharge`; modal Programme step; patient page |
| Malnutrition follow-up (2.3) | done | `followup.php`; modal Follow-up step |
| Distribution ledger on a live dispensing (2.4, D6) | done, **unusable until products exist** (none on any DB) | `distribution.php`; modal Treatment card; patient page |
| FBF Women month (2.5) | done | `fbf.php`; modal Follow-up step (arm 3) |
| FBF Children month + eligibility (2.6) | done | `fbf.php`; modal Follow-up step (arm 2) |
| Referral from every profile's Overview (2.7, D7) | done | `care-modal.js` Overview action → `care/nut-patient.php?tab=referral&from=<service>` |
| Growth monitoring register, visits, corrected age (2.8) | done | `growth.php`, `growth_visit.php`, `care/nut-growth.php` |
| Growth charts, inline SVG, no CDN (D8) | done (WHO standard) | `chart.php`; patient page |
| Special charts Fenton / Down / Turner / Brooks CP (2.8, D8) | **not built**: no sourced reference data in the tree; the UI says so | — |
| Service 18, by name (D1) | done | `NutritionService.php`, `hz_nutrition_service_id()`, launcher tile, routing |
| Worklist: arm, degree, next RDV, MUAC / oedema (Phase 4) | done | `care/api/nut_worklist_extra.php`, profile in `worklist-profiles.php` |
| Programme page: active by arm, due, overdue, defaulters, referred (Phase 3) | done | `care/nut-programme.php` |
| Receive and register within the module (19 Oct, as HEARTS360 does for NCDs) | done | "Today's arrivals" = patients reception queued to the Nutrition service today (`NutritionModel::arrivals`, read only), tagged enrolled / referred / not enrolled, with Enrol and Consultation; "Register a patient" dialog (find in the register → enrolment form). Unlike NCDs, being queued never enrols by itself (an episode needs an arm and an entry date, §2.2). **New patient** (20 Oct): the dialog opens `care/nut-register.php`, which renders reception's own form (`app/views/forms/registration.php` + `registration.js`, saved by `app/controllers/PatientController.php`) unchanged, with Service preset to Nutrition; reception's save is relayed to the dialog (postMessage), which goes on to enrolment. The module still never writes `patients` itself |
| Reports: register, Distribution Report, FBF monthly, growth summary (Phase 5) | done | `care/nut-reports.php` (+ CSV, print); shell daily register `reports.php?service=18` linked |
| HMIS nutrition (D9) | **not built** (format not given) | — |
| No `appointement` write; no shared History step (D10) | respected | test checks the files |

## 3. Integration points changed in shared code (all opt-in, other services unchanged)

- `opd/opd-adult.php`: for the Nutrition service only, no under-5 redirect to PCIME; profile `nutrition`; loads `nut-modal.js` / `nut-modal.css`.
- `care/js/care-profiles.js`: `PROFILES.nutrition` (adult + delta). `care/js/care-modal.js`: `P.bpOptionalUnder5` (Vitals step), the Overview "Refer to nutrition" action (hidden by `P.referToNutrition === false`).
- `app/api/opd/save_input_vitals.php`: BP optional under 5 for the Nutrition service too (as PCIME).
- `care/js/worklist.js`: rows may carry ready `chips` (Dental rows do not, and keep their branch).
- `care/config/worklist-profiles.php`, `care/worklist.php`, `care/sections/sidebar.php`, `care/api/hz_clinical.php`, `applications1x.php`, `app/models/care/ModuleMigrationModel.php` (module `nutrition`).
- Cache tags bumped: `care-modal.js?v=39`, `care-profiles.js?v=3` on opd / pcmi (3) / cpn / maternity; `worklist.js?v=3`.

## 4. Decisions still open (Festus / the nutritionist / the centre)

| # | Item | Now |
|---|---|---|
| D1 | INTER-TRANSFER pointed at 18; now hidden | give it its own id, or retire it |
| D3 | Thresholds (eBuzima's, incl. W/A −2…−1 "Moderate Underweight" / Normal; −2…−1.5 "Discharge") | shipped as data, `pending_signoff: true` |
| D3 | Oedema is not in eBuzima's classification (WHO: SAM) | shown as a severe flag only |
| D4 | Adult BMI: client table used (≤ 16 Severe); eBuzima's server said Normal for 15.6 | for the MoH |
| — | eBuzima's own z-scores differ from WHO's (probe 1 W/A −2.60 vs WHO −2.90; probe 2 W/L 0 vs +0.42, W/A +0.60 vs +0.49); W/L and H/A of probe 1 match | for the MoH; the engine follows WHO |
| — | Defaulter = next RDV passed > 14 days | `programme_rules`, pending sign-off |
| D6 | No RUTF / FBF / CSB+ / Ongera / milk in `products` on zaza, kayanga, kinyinya | add them to the stock; the ledger then works |
| D8 | Special-condition charts | only if the centre follows such children, with sourced tables |
| D9 | HMIS nutrition format | needed before any HMIS tab |
| — | Write roles (`NutritionAccess::WRITE_ROLES`, incl. a guessed `nutritionist` post) | confirm |
| — | Mental Health requirements doc (house rules §7) | not found; rules taken from Dental's implementation |

## 5. Migrations and registration, per centre

Files: `db/migrations/nutrition/001_nut_core.php` … `005_nut_growth.php` (ledger `nut_schema_migrations`, backup
before each step written to `db/`). An update is a new numbered file (`006_…`), never an edit of an applied one.

**The usual way (as PF / NCDs / E-transfer / HIV Care):** after `git pull`, an admin opens
**Settings → Nutrition Deployment** (`settings/nutrition_deployment.php`). It reads
`app/api/nutrition/deploy_summary.php`, applies pending migrations automatically (backup first), registers the
NUTRITION service when it is missing (refuses when id 18 belongs to another service), offers Adopt for tables
installed before the runner, and lists what to fix (products, sign-offs, selftest FAILs). Revert-latest is under
Advanced tools.

**By hand,** from the centre's own machine (writes need localhost or an
admin/titulaire session, `POST`, `?confirm=yes`, `Content-Type: application/json`, body `{}`):

1. `GET app/api/nutrition/migrate.php` → five `pending`
2. `POST app/api/nutrition/migrate.php?action=up&confirm=yes` → five applied (again → "nothing pending")
3. `GET app/api/nutrition/register_service.php` → `pending` (or `registered` on zaza; `blocked` = stop and ask)
4. `POST app/api/nutrition/register_service.php?action=up&confirm=yes` → `registered`, id 18
5. `GET app/api/nutrition/selftest.php` → no FAIL (the WARNs of §4 are expected)

Recovery: `migrate.php?action=down&confirm=yes` reverts the latest migration (backup first);
`register_service.php?action=down&confirm=yes` removes the row while no visit is queued and no episode exists.

## 6. Tests run (16 Oct 2026)

| Run | Result |
|---|---|
| `tests/nutrition/rules_test.php` | 127 passed, 0 failed |
| `tests/nutrition/migration_test.php` (scratch `zaza_nuttest`) | 36 passed, 0 failed |
| `tests/nutrition/backend_test.php` (scratch) | 104 passed, 0 failed |
| selftest, scratch / dev `zaza` | 34 PASS 4 WARN 0 FAIL / 33 PASS 5 WARN 0 FAIL |
| `php -l` all PHP, `node --check` all changed JS | clean |
| Browser (dev DB, test session): launcher tile → `worklist.php?service=18`, INTER-TRANSFER gone; Nutrition worklist + menu; under-5 child on service 18 stays on `opd-adult.php` with Programme / Anthropometry / Follow-up steps; enrolment from the modal; live z-scores from unsaved Vitals values with age / sex; follow-up refused until vitals are saved; Overview rows + to-do; OPD Adults and PCIME keep their profiles and gain "Refer to nutrition"; referral saved from that link; programme page; self-test tab | as described |

**Not done:** saving vitals and a full follow-up / distribution through the modal in a browser (that writes host
`vital_sign` / `orders`; done instead in the scratch-DB backend test); a headless UI suite like Dental's; a test with
a real nurse login. Test rows written on `zaza` during the browser check were removed; the scratch DB was dropped.

## 7. Known limits

- The consultation page is slow on this machine (each host request ~6 s; the existing modal calls `care/api/growth.php` eight times); the nutrition steps appear once their two reads return. The nutrition API releases the session lock at once so it never waits behind those.
- `app/api/nutrition/worklist_extra.php` returns the raw per-patient data; `care/api/nut_worklist_extra.php` turns it into the worklist chips.
