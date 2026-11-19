# Dental Care (service 9): implementation status

14 Oct 2026. Companion to `dental-care-requirements.md` (the spec). Nothing is committed or deployed; no migration has been run on any facility or dev database.

## 1. Where the spec and the code disagreed (code followed)

| Spec says | Reality | What was done |
|---|---|---|
| teeth key on host `orders.id` | `orders` has no `id`; the PK is `order_id` | `dn_tooth.order_id` = `orders.order_id` |
| `acts.rapid` missing, rapid tests fatal (D9) | `acts.rapid` exists on this dev DB | not touched (host matter); verify per site |
| dental act = eBuzima name regex | regex also matches *Insertion of subdermal contraceptive implant* (Ob/Gyn) and *Extraction of foreign body of skin* (Dermatology) | a set `acts.speciality` decides (`Dentistry` → dental); the regex only applies to acts with no speciality |
| validate teeth "through `order_act_medicals.php`" | that endpoint calls `Orders::getActsMedOrders()` (LIMIT 15, no ORDER BY) | the module calls that same host model method; a line beyond 15 on one day is refused, never mis-attached |
| `docs/MEDISOFT_DESIGN_SYSTEM.md` | exists; `docs/CARE_DESIGN_SYSTEM.md` is its evidence file | UI follows both |
| `dental-care-requirements.md` §2.6 says `dn_tooth_note` or a note column | §5 names `dn_act_note` | `dn_act_note` |

## 2. Decisions: status

D1–D10 have no recorded answers in the repo. Technical recommendations were adopted where the user's brief required the feature; clinical and business ones stay open.

| # | Status |
|---|---|
| D1 who prices missing acts | **Open.** Gap page built; no price anywhere in the module |
| D2 oral exam content | **Open.** Normal/Abnormal + note only; `dn_oral_exam` NOT created |
| D3 selector at any facility type | Adopted (shown wherever a dental act is billed on the dental profile) |
| D4 one row, N teeth | Adopted |
| D5 own table, soft-deleted order keeps teeth | Adopted |
| D6 presumptive = host diag ids | Adopted (`diags` ids, the table the Diagnosis step searches) |
| D7 RDV in `dn_visit`, never `appointement` | Adopted |
| D8 Dentistry HMIS section | **Open.** No HMIS tab |
| D9 rapid-test host fatal | **Open / host.** Not touched |
| D10 shared history table | Adopted as specified in the mental-health doc (`care_visit_history`) |

Also pending sign-off: age bands (eBuzima's, `confirmed: false` in the catalogue; the other dentition is always one click away), the write-role list (`app/models/dental/DentalAccess.php`), whether X-rays are taken on site (`dn_visit_attachment` not built).

## 3. What exists now

- **Care modal, profile `dental`** (opd-adult.php for service 9): adult profile unchanged + History (shared) · Oral exam · Presumptive dx · Follow-up steps; HIV detail + TPT under Screening › HIV when Positif; action taken under Diagnosis; education under Treatment; tooth / quadrant / arch selector + surfaces + per-act note under Acts; teeth on the invoice line and Overview; per-field Saving / Saved / NOT saved + Retry. Engine got four opt-in hooks; adult/IMCI/ANC/maternity behave byte-for-byte as before (verified on the adult modal DOM).
- **Back end**: `app/api/dental/{visit,teeth,presumptive,migrate,selftest}.php`, `app/api/care/history.php`; login + clinical role on the server; JSON-only writes (CSRF guard).
- **Tariff gap**: `care/dn-tarif-gap.php` (+ CSV). Dev DB: 8 of 56 present, 48 missing.
- **Worklist** `care/worklist.php?service=9`: adult triage kept + New / Follow-up and RDV chips.
- **Reports** `care/reports.php?service=9`: new "Dental register" tab with CSV/print. No HMIS.

## 4. Migrations (runner `app/api/dental/migrate.php`, ledgers `care_schema_migrations`, `dn_schema_migrations`)

- `care` 001: `care_visit_history`
- `dental` 001: `dn_visit`, `dn_tooth`, `dn_visit_presumptive`, `dn_act_note` (no FK into host tables; CHECK one-of tooth/quadrant/arch)

Per centre, after `git pull` (writes need localhost or an admin/titulaire session, `POST`, `?confirm=yes`, `Content-Type: application/json`):
1. `GET app/api/dental/migrate.php` → both `pending`
2. `POST …/migrate.php?module=care&action=up&confirm=yes`, then `module=dental`
3. `GET app/api/dental/selftest.php` → no FAIL (WARNs listed in §2 are expected)
4. send `care/dn-tarif-gap.php` (CSV) to management
Recovery: `action=down` reverts the latest migration of a module (backup written to `db/` first).

## 5. Tests (see `tests/dental/README.md`)

rules 115/115 · migration 28/28 · backend 82/82 (scratch DB `<dev>_dntest`) · headless UI 64/64 · anonymous 401 on every endpoint · regressions: adult modal DOM identical, worklist/reports for services 1/2/5/7/11 unchanged except cache tags.
**Not done:** a live test in a logged-in browser on an exercise DB with a test patient (needs Festus to name both, and the migrations run there). The 25 Oct 2026 care-modal pass re-checked the headless dental UI (64/64) and a headless render of OPD services 1, 3 and 11, maternity, ANC and IMCI: each shows the same 12 care-modal tabs, with tab 4 labelled Screening, Dental Records, Maternity record, ANC record or IMCI assessment.

## 6. Known limits

- A child under 5 is redirected by the host to PCIME, so the primary-dentition band is only reachable from age 5.
- Teeth validation inherits the host's 15-act-lines-per-day read limit (fails safe).
- "Follow-up" = an earlier live Dentistry queue row; confirm with the centre that this matches their definition.
