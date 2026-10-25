# Mental Health (service 11): what to add to the care modal, from eBuzima

Written 7 Oct 2026 by Zen for Festus; reframed the same day. **This doc is a handover** for an implementer working in another chat or tool.

**The frame.** Medisoft already has one consultation shell, the **care modal** (`care/js/care-modal.js` with profiles in `care/js/care-profiles.js`), used by IMCI, OPD Adults and its six siblings, ANC and Maternity. Service 11 already runs on it today, through `opd/opd-adult.php?service=11` with the `'adult'` profile. So the job is **not** to rebuild eBuzima's Mental Health Care form. It is to add, as a `'mental'` profile, **only what the shared modal does not already record**. Everything eBuzima has that the modal already covers is listed once in §1 and then not mentioned again.

**Sources, read live 7 Oct 2026:** eBuzima's `Mental Health Care` doctype at `ebuzima.moh.gov.rw/app/mental-health-care` (197 fields, 19 child tables, question banks pulled from the form's own server methods, scoring from its 122 KB client script); the Medisoft tree at `C:\xampp\htdocs\hie\medisoft\` and the service-11 worklist.

Read alongside: `01-shared/care-shell-2026-09-13.md` and `code-quality-pass-status.md` (where the modal and its profiles live now), `03-opd-adults/opd-adult-page-analysis.md` (the page service 11 runs on, and the host screening groups), `05-maternity/maternity-start-here.md` §5–§7 (MVC layout, migration runner, deployment).

---

## 1. Already covered by the care modal: do not rebuild

| eBuzima tab / field | Where the care modal already has it | Note |
|---|---|---|
| Patient, UPID, insurance, age, sex, DOB, date | patient banner | |
| Consultation type (billable) | Consultation act | |
| Consultation motif, chief complaints | Complaints step (`care/sections/complaints.php`) | |
| Vitals: height, weight, BMI, BP, pulse, temp, pain, RR, SaO₂ | Vital signs step, host `vital_sign` | |
| STI, TB, pregnancy, HIV screening | Screening step: host groups IST 13–16, TB 26–27, gravidique 10–12, HIV 28–30 (`evaluations_old`) | HIV only Pos/Nég/Pas fait; see §2 for the two missing details |
| Lab tests, imaging | Lab tests step (host orders) | imaging goes through acts |
| Final diagnosis, main/secondary, new/old case | Diagnosis step (+ 2nd diagnosis, NC/AC) | not ICD-11; out of scope for every module |
| Drug prescription | Treatment › Medication | |
| Clinical procedures | Treatment › Acts | |
| Consumables | Treatment › Consumables | |
| Discharge of the visit, patient status | Outcome A/H/R/C/D (`care/sections/outcome-opd.php`) | eBuzima's discharge is per **programme**, which is different; see §2 |
| Follow-up row: date, practitioner, consultation type, diagnoses, completed, billed | every return visit is a queue visit with its own orders and Close encounter | |
| Catchment / zone | Zone Z/HZ/HD (vital 8) | |
| Invoice, co-payment | Invoice step | |
| Platform: HIE sync, global bill, assignments, tags | not needed | |

That is roughly 40 of eBuzima's ~175 entered fields and all of the billable work. It stays exactly as it is on service 1.

---

## 2. What is missing: the delta to build

Only these. Each line is something a mental-health nurse enters in eBuzima and has nowhere to put in Medisoft today.

### 2.1 Programme enrolment (one per episode of care)

| Field | Options (exact eBuzima wording) | Req |
|---|---|---|
| Is patient accompanied? | Yes / No | ✔ |
| Accompanied by, relationship (Family / Friend / Caregiver / Other + describe), contact | | cond Yes |
| Referral source | Self-Referral / Family Member / School Counsellors / Community Health Worker / Other + specify | ✔ |
| More details about referral source | text | |
| Patient's program status | Active / Abandoned / Completed / Referred (default Active) | ✔ |
| Reason patient abandoned | text | cond Abandoned |
| **Programme discharge**: discharge?, status (Discharged / Patient Cured / Patient Defaulted / Patient Died / Patient Transferred Out / Patient Abandoned / Patient Lost to Follow-up), date, discharging service, autopsy (cond died), reason for abandonment (cond abandoned), clinical summary | | cond discharge |

### 2.2 Genogram (per enrolment)

- Marriage block, asked when married: marital status (one spouse / more than one), side partners count, legally married?, children with spouse (Yes/No + how many), spouse alive? + date of death, still together?. When not married: ever had children? + count.
- **Relatives**, eBuzima's nine child tables, which differ only by relation: own children · patient's other partners · children with other partners · siblings · father's other partners · mother's other partners · children of father's / mother's other partners. Columns: alive?, date of death, sex, (siblings) age, (partners) still together?, children with this partner? + count.
- **Parents questions** (12, served by eBuzima): father alive? / when died; father had extra-marital spouses? / how many; same four for mother; parents legally married?; still together?; has siblings? / how many.

eBuzima's genogram **drawing** button is disabled ("temporarily disabled for improvements"). Capture the data; draw nothing in this pass.

### 2.3 Clinical history (per visit)

HPI · immunization (VAT) · gyneco-obstetric history · allergy (No / Yes / Unknown + specify) · lifestyle · psychosocial status · family history (current health status) · current medications. **The same nine fields appear in eBuzima's Dental form and every other eBuzima consultation**: build them once as a shared `care` history step (decision D10), not inside this module.

### 2.4 Screening details

Two additions beside the host HIV group, shown only when the host group says positive: **HIV detail** (PLHIV known / Newly HIV positive) and **TPT received?** (No / Yes + which year). Nothing else; the host groups stay the source for STI, TB, pregnancy and HIV positive/negative.

### 2.5 Mental state examination (per visit) + diagnostic classification

23 items, one-click answers, exactly as eBuzima serves them:

| # | Item | Answers |
|---|---|---|
| 1 | Hallucinations | Auditory / Visual / Other / None |
| 2 | Posture | Upright / Slouched / Rigid / Other / None |
| 3 | Tics | Present / Not Present |
| 4–7 | Evasive · Hostile · Agitated · Friendly | Yes / No |
| 8 | Grooming | Well-Groomed / Poorly Groomed / Disheveled / Other |
| 9 | Restless | Yes / No |
| 10 | Illusions | Present / Not Present |
| 11–15 | Impassive · Perplexed · Seductive · Aggressive · Suspicious | Yes / No |
| 16 | Rate of speech | Slow / Normal / Rapid / Pressured |
| 17 | Emotional range | Flat / Blunted / Restricted / Normal / Labile |
| 18 | Mood description | Depressed Mood / Anxious Turmoil / Euthymic / Irritable / Angry / Euphoric |
| 19 | Volume of speech | Soft / Normal / Loud / Shouting |
| 20 | Quality of speech | Accent / Rhythm / Impediments / Other |
| 21 | Quantity of speech | Nil Spontaneous / Normal / Talkative |
| 22 | Affect appropriateness | Appropriate / Inappropriate |
| 23 | Derealisation / Depersonalisation | Derealisation / Depersonalisation / None |

Each item has an optional "specify" text (open it only for "Other").

**Diagnostic classification** (one select): Agitation & Aggression · Anxiety Disorders · Bipolar Disorder · Neurocognitive Disorders · Major Depressive Disorder · Epileptic Disorders · Neurodevelopmental Disorders · Psychotic Disorders · Post-Traumatic Stress Disorder · Somatic Symptom Disorder · Suicide Risk. This is a programme classification **in addition to** the host diagnosis, not instead of it.

### 2.6 PHQ-9 (per visit)

Nine items scored 0 Not at all · 1 Several days · 2 More than half the days · 3 Nearly every day:
1 Little interest or pleasure in doing things · 2 Feeling down, depressed, or hopeless · 3 Trouble falling or staying asleep, or sleeping too much · 4 Feeling tired or having little energy · 5 Poor appetite or overeating · 6 Feeling bad about yourself, or that you are a failure or have let yourself or your family down · 7 Trouble concentrating on things, such as reading the newspaper or watching television · 8 Moving or speaking so slowly that other people could have noticed, or the opposite: being so fidgety or restless that you have been moving around a lot more than usual · 9 Thoughts that you would be better off dead or of hurting yourself in some way.
Plus **difficulty of problems** (Not difficult at all / Somewhat / Very / Extremely), a computed **total**, and a computed **severity** (0–4 Minimal · 5–9 Mild · 10–14 Moderate · 15–19 Moderately severe · ≥ 20 Severe).

eBuzima shows this tab only after "Major Depressive Disorder" is classified and scores the provisional-diagnosis part more strictly than the published PHQ-9 (items 1–8 count only when answered 3). It does nothing when item 9 is positive. See D2–D4.

### 2.7 Treatment and follow-up fields (per visit)

- **Patient prescribed to**: Medication Only / Therapeutic Intervention Only / Both (Medication and Therapy).
- **Treatment / action taken** (text) and **Education** (text).
- **Programmed visit?** (Yes / No) and, when No, **when was the RDV?**
- **Session observations** (text, required on return visits) and **treatment provided** (text).
- **Next appointment** date.

That is the whole delta: an enrolment with genogram, a history step (shared), two HIV details, the MSE, the PHQ-9, and seven visit fields. Nothing else in eBuzima's form is new.

---

## 3. Compliance summary

Field counts are entered fields only; computed and platform fields excluded.

| Area | eBuzima entered fields | Care modal today | Delta to build |
|---|---|---|---|
| Visit & billing (consultation, complaints, vitals, labs, diagnosis, drugs, acts, consumables, outcome, invoice) | ≈ 40 | ≈ 40 | 0 |
| Screening (STI, TB, pregnancy, HIV) | 7 | 4 | HIV detail + TPT (3) |
| Enrolment + programme discharge | 19 | 0 | 19 |
| Genogram | ≈ 52 | 0 | ≈ 52 |
| Clinical history | 9 | 0 | 9, **shared with dental** |
| MSE + classification | 24 | 0 | 24 |
| PHQ-9 + difficulty | 10 | 0 | 10 |
| Visit treatment / follow-up fields | 7 | ≈ 2 | 7 |
| **Total** | **≈ 168** | **≈ 46 (27 %)** | **≈ 124** |

**Key Compliance Points:** the visit and the bill are complete and already live on service 11; screening groups exist with equivalent values; the worklist exists at `care/worklist.php?service=11`; each return is already a real visit.
**Key Non-Compliance Points:** no programme record (enrolment, status, discharge, defaulters); no genogram; no MSE; no PHQ-9 or classification; no follow-up RDV; no HIV detail/TPT; no history fields.
**Compliance rate:** ≈ 27 % of entered fields today; 100 % of the billable visit; 0 % of the mental-health programme record.

---

## 4. Decisions for Festus

| # | Question | Recommendation |
|---|---|---|
| D1 | Record keying | `mh_enrolment` per episode (intake, genogram, status, discharge) + `mh_visit` per queue visit (`client_id + date + service_id`), like every module since PCIME. Re-enrolment after discharge opens a new episode. |
| D2 | When to show the PHQ-9 | On every visit, required when classification = Major Depressive Disorder. eBuzima's "only after MDD" cannot screen. |
| D3 | PHQ-9 provisional-diagnosis algorithm | The published one (items 1–8 count at ≥ 2, item 9 at ≥ 1; MDD possible if ≥ 5 counted incl. item 1 or 2; other depressive if 2–4), cited Kroenke, Spitzer & Williams 2001 next to the constant. Severity bands are identical to eBuzima's. **Festus confirms.** |
| D4 | Item 9 positive | A visible flag on the PHQ step, Overview and worklist, wording signed by the programme's clinical lead. Records nothing by itself; no auto-classification, no auto-referral. |
| D5 | Screening | Reuse the host groups; add only HIV detail + TPT. No double entry. |
| D6 | Next appointment | `mh_visit.next_rdv`; due / overdue / defaulter derived at read time. Never write the host `appointement`. |
| D7 | ICD-11 | Defer, as for every module. |
| D8 | Defaulter rule | Numbers from the programme (proposal: > 30 days late, > 90 days lost to follow-up). The UI shows them; never changes `programme_status` on its own. |
| D9 | Marriage questions by age | eBuzima: men > 20, women > 21. Propose: ask from 18 for everyone, optional. Festus decides. |
| D10 | **Clinical history fields: shared or per module?** | **Shared** `care_visit_history` keyed `(patient_id, visit_date, service_id)`, one History step reused by mental, dental and later modules. Decide before either module's phase 1. |
| D11 | Programme discharge vs visit outcome | Keep both; discharging the programme never writes the visit outcome. |
| D12 | HMIS section for mental health | Establish before any report tab; do not assume. |

---

## 5. Data model (delta only)

Prefix `mh_`; no FKs into host tables; host numeric code style (1 yes · 2 no · 3 unknown); created only through the migration runner; codes and question banks defined once in `care/config/mh-catalogue.json`, read by PHP (validate) and JS (render); store codes, never labels.

- **`mh_enrolment`**: id · patient_id · enrolled_on · accompanied (1/2) · accompanied_by · accompanied_relation (1 family · 2 friend · 3 caregiver · 4 other) · accompanied_relation_other · accompanied_contact · referral_source (1 self · 2 family · 3 school counsellor · 4 CHW · 5 other) · referral_other · referral_details · programme_status (1 active · 2 abandoned · 3 completed · 4 referred) · abandoned_reason · married · marital_status (1 one spouse · 2 more) · side_partners_count · ever_had_children · children_count · spouse_legally_married · spouse_has_children · spouse_children_count · spouse_alive · spouse_death_date · spouse_still_together · father_alive · father_death_date · father_other_partners · father_other_partners_count · mother_alive · mother_death_date · mother_other_partners · mother_other_partners_count · parents_legally_married · parents_together · has_siblings · siblings_count · discharged (0/1) · discharge_status (1 discharged · 2 cured · 3 defaulted · 4 died · 5 transferred out · 6 abandoned · 7 lost to follow-up) · discharge_date · discharging_service · autopsy · discharge_abandon_reason · clinical_summary · user_id · created_at · updated_at. Index `(patient_id, discharged)`. **Invariant: one open episode per patient**, enforced in the model, proven in the selftest.
- **`mh_relative`**: id · enrolment_id · relation (1 own child · 2 patient's other partner · 3 child with other partner · 4 sibling · 5 father's other partner · 6 mother's other partner · 7 child of father's other partner · 8 child of mother's other partner) · parent_relative_id (for 3, 7, 8) · seq · sex (1/2) · alive · death_date · age · still_together · has_children_with · children_count · created_at. One table for eBuzima's nine.
- **`mh_visit`**: id · enrolment_id · patient_id · visit_date · service_id (11) · programmed_visit (1/2) · missed_rdv_date · hiv_detail (1 PLHIV · 2 newly positive) · tpt · tpt_year · classification (1–11 in eBuzima's order) · phq_difficulty (0–3) · phq_total · phq_severity (1–5) · phq_algorithm (code, not sentence) · phq_item9_positive · phq_rule_version · treatment_type (1 medication · 2 therapy · 3 both) · treatment_action · education · session_observations · treatment_provided · next_rdv · user_id · created_at · updated_at. `UNIQUE (patient_id, visit_date, service_id)`. Initial vs follow-up is derived (first visit of the enrolment), never stored.
- **`mh_mse`**: id · visit_id · item_code · response · specify. `UNIQUE (visit_id, item_code)`.
- **`mh_phq9`**: id · visit_id · item_no (1–9) · score (0–3). `UNIQUE (visit_id, item_no)`.
- **`care_visit_history`** (shared, D10): id · patient_id · visit_date · service_id · history_present_illness · immunization_vat · gyneco_obstetric_history · allergy (1/2/3) · allergy_specify · lifestyle · psychosocial_status · family_history · current_medications · user_id · created_at · updated_at. `UNIQUE (patient_id, visit_date, service_id)`.

---

## 6. Implementation plan (delta only)

One phase at a time, each on Festus's "go". The maternity layout is the precedent: `app/models/<module>/` → `app/controllers/<module>/` → thin `app/api/<module>/*.php` behind `api_auth_guard.php`, JSON through `care/api/lib/respond.php`.

**Phase 0: decisions and recon.** D1–D12 answered and written at the top of this doc. Read-only probe (localhost-guarded, retired to a 410 stub) of `services` row 11 and `evaluations_old`; confirm no `mh_*` table. Identify the HMIS section. Ask the programme which of these steps the nurses actually use; eBuzima's own records are mostly epilepsy and psychosis follow-up, and Medisoft's service 11 (≈ 105 visits Jun–Aug 2026, mostly carbamazepine, phenobarbital, haloperidol) says the same.

**Phase 1: schema.** Migration runner `app/api/mental_health/migrate.php` + `MigrationController` (copy maternity's and change the prefix, or generalise the maternity runner to take a module name: preferable, one runner). Migration 001 creates the five `mh_` tables; a shared `care` migration creates `care_visit_history` if D10 is accepted. Backup before `up`; boundary guard refuses any non-`mh_` object.

**Phase 2: back end.** Models with field allow-lists (`EnrolmentModel`, `RelativeModel`, `VisitModel`, `MseModel`, `Phq9Model`, `Phq9Rules` pure functions with the cited constants), controllers (one open episode; a visit needs an enrolment and creates one on the first service-11 visit; patient must exist), endpoints `enrolment.php` (GET by patient, POST, PUT discharge), `relatives.php` (GET/POST/DELETE), `visit.php` (GET/POST by patient+date), `mse.php`, `phq9.php` (POST items → stored rows + computed total/severity/flags), `programme.php` (read-only: active | due | overdue | defaulters | discharged, server-wide counts), `selftest.php`, `migrate.php`. Exit: anonymous → 401 everywhere; save → read back identical; invalid codes → 400; double POST cannot open two episodes.

**Phase 3: the `'mental'` profile.** `opd/opd-adult.php` stays the page; `service == 11` → `HZ.profile = 'mental'`; factory added to `care/js/care-profiles.js`; PHQ-9 mirror in `care/js/care-rules.js`; `care-modal.js` stays the engine. New markup only in `opd/sections/mental-health.php`, included for service 11. **Existing steps are untouched.** Steps inserted or extended:

| Step | New or extended | Writes |
|---|---|---|
| Overview | + programme line (enrolled since, status, last visit, next RDV), PHQ-9 trend, item-9 flag | read |
| **Intake** (new; collapsed to a summary after the first visit) | accompaniment, referral, programme status | `mh_enrolment` |
| **History** (new, shared step) | the nine history fields | `care_visit_history` |
| Screening (extended) | HIV detail + TPT under HIV positive | `mh_visit` |
| **Genogram** (new) | marriage block, relatives, parents questions, step-relatives behind "add" | `mh_enrolment`, `mh_relative` |
| **Mental state** (new) | 23 segmented items + classification | `mh_mse`, `mh_visit` |
| **PHQ-9** (new) | 9 × 4 segments, difficulty, live total/severity, item-9 flag; required when MDD | `mh_phq9`, `mh_visit` |
| Diagnosis (extended) | + treatment / action taken | `mh_visit` |
| Treatment (extended) | + treatment type, education | `mh_visit` |
| **Follow-up & next visit** (new) | programmed?, missed RDV, session observations (required from 2nd visit), treatment provided, next RDV | `mh_visit` |
| Outcome (extended) | + programme discharge, collapsed, explicit button, two-step confirm | `mh_enrolment` |

UI rules: autosave per field with visible saving / saved / NOT saved + retry; a blank must be saveable (the maternity autosave could not clear a field); never prefill a clinical answer; no `alert()`, no CDN, FA 5.0.9 or inline SVG; one colour per fact. Bump `?v=` after the last edit.

**Phase 4: worklist + programme page.** Service 11 gets its own worklist profile in `care/config/worklist-profiles.php` (adult triage kept; chips: programme status, new/follow-up, last PHQ severity, item-9 flag, next RDV), fed by a small `care/api/mh_worklist_extra.php` merged client-side so the shared worklist API is untouched. `care/mh-programme.php` with tabs Active · Due this week · Overdue · Defaulters · Discharged, server-wide counts, Open record, and one write: change RDV (same pattern as ANC reschedule).

**Phase 5: reports.** Mental-health register tab in `care/reports.php?service=11` (visit, patient, new/follow-up, classification, host diagnosis, PHQ total/severity, treatment type, medicines, next RDV, outcome, programme status). HMIS only after D12, rendered as the form with a "with checks" toggle. Never fabricate a zero.

**Phase 6: selftest, live test, handover.** Selftest: tables at version; no FK into host; service 11 named MENTAL HEALTH; anonymous 401s; one open episode per patient; every visit has a patient and enrolment; stored PHQ total = sum of items; all codes exist in the catalogue. Live test on the exercise DB, test patient named by Festus: two visits on two dates (intake with genogram, MSE, PHQ-9 with item 9 positive and a next RDV; then an unplanned return), then programme discharge; every save read back; never Pay, RHIE referral or rapid test; teardown list as you go. Handover: "how this module is organised", per-centre commands (`git pull` → `migrate.php?action=status` → `up` → `selftest.php`), teardown list.

---

## 7. House rules

Standing for the whole project; repeated so the implementer needs no chat history.
- UI only on host code; restyle by moving DOM nodes. **Host tables read-only** except the billing write through the host's own endpoints.
- `link.php`/`link2.php` supply the connection; never hardcode the database name. `BASE_URL` is the current script's directory.
- Zero dates are truthy: `hz_real_datetime()`, filter `> '1970-01-01'`. `patients.sex` is 1 male / 2 female; `patients.age` is a VARCHAR DOB (`hz_parse_dob()`). Vital ids 5 = RR, 30 = HR (the `vital` lookup table has them swapped; the forms are right). Insurance chain `patients.insurance_id → insurance_patients.id → .insu_id → insurances.id`.
- `evaluations_old` is scoped per `user_id`; another user sees those answers blank. The diagnosis form is decided at page load (complaints first; the modal offers a reload).
- `catch (Throwable)`; no CDN; FA 5.0.9; escape everything into `innerHTML`; never fabricate a zero; a failed write never looks like a success; never invent a clinical threshold (research, propose, Festus confirms, cite the source beside the constant).
- Deploy: stage from a **fresh path every time**, commit with `device_commit_files` to `C:\xampp\htdocs\hie\medisoft\`, verify by byte size; stage any file from the device before editing (the local mirror is stale); files cannot be deleted from here (410 stubs, list them). Verify in Festus's Chrome against the database; his session expires every 15 min; any watcher that writes into what it watches is tested with the write.

## 8. Open questions for the programme

Who signs off the clinical content (MSE lists, PHQ-9 algorithm, item-9 wording, defaulter thresholds)? Is the PHQ-9 administered in Kinyarwanda, and if so with which validated wording? Does the centre run the full programme (genogram at intake) or mainly epilepsy / psychosis refills? If refills dominate, the Follow-up, Treatment and Outcome steps must be the fast path and Intake/Genogram collapsed.


---

## Appendix A: complete eBuzima `Mental Health Care` field list (read 7 Oct 2026)

Raw metadata, for checking the delta against the source. Columns: field · type · label · options (→ = link target) · req (✔ required, RO read-only) · shown when · required when · default. Where "shown when" and "required when" are the same expression, the field is required whenever it is shown.

## Mental Health Care
| field | type | label | options | req | shown when | required when | default |
|---|---|---|---|---|---|---|---|
| patient | Link | Patient | → Patient | ✔ | | | |
| full_name / upid / insurance / age / gender / dob | | fetched from the patient | | RO | | | |
| date | Date | Date | | RO | | | Today |
| is_patient_accompanied | Select | Is Patient Accompanied? | Yes / No | ✔ | | | |
| patient_married | Select | Patient Married? | Yes / No | | (gender == 'Male' && age > 20) ‖ (gender == 'Female' && age > 21) | same | |
| accompanied_by | Data | Accompanied By | | | is_patient_accompanied == 'Yes' | same | |
| relationship_to_patient | Select | Relationship to Patient | Family / Friend / Caregiver / Other | | is_patient_accompanied == 'Yes' | same | |
| accompanying_persons_contact | Data | Accompanying Person's Contact | | | is_patient_accompanied == 'Yes' | same | |
| describe_the_relationship | Data | Describe the relationship | | | relationship_to_patient == 'Other' | same | |
| referral_source | Select | Referral Source | Self-Referral / Family Member / School Counsellors / Community Health Worker / Other | ✔ | | | |
| more_details_about_referral_source | Small Text | More details about referral source | | | | | |
| specify_other_referral_source | Data | Specify other referral source | | | referral_source == 'Other' | same | |
| patients_program_status | Select | Patient's Program Status | Active / Abandoned / Completed / Referred | ✔ | | | Active |
| reason_patient_abandonned | Small Text | Reason patient abandonned | | | patients_program_status == 'Abandoned' | same | |
| **Patient Genogram tab** | | | | | | | |
| marital_status | Select | Marital Status | Married to one spouse / Married to more than one spouse | | patient_married == 'Yes' | same | |
| has_ever_had_children | Select | Have you ever had any children? | Yes / No | | !patient_married ‖ patient_married == 'No' | same | No |
| number_of_side_partners | Int | Number of Side Partners | | | marital_status == 'Married to more than one spouse' | same | |
| number_of_children | Int | Number Of Children | | | has_ever_had_children == 'Yes' | same | |
| is_patient_legally_married | Select | Were they legally married? | Yes / No | | patient_married == 'Yes' && (legal_wifes_name != '' ‖ legal_husbands_name != '') † | same | |
| have_they_had_children | Select | Have they had any children? | Yes / No | | same as above † | same | |
| nbr_of_children_with_legal_spouse | Int | How many? | | | have_they_had_children == 'Yes' | same | |
| is_she_alive | Select | Is She Alive? | Yes / No | | gender == 'Male' && patient_married == 'Yes' | same | |
| is_he_alive | Select | Is he alive? | Yes / No | | gender == 'Female' && patient_married == 'Yes' | same | |
| legal_wife_deceased_date | Data | When did she die? | | | is_she_alive == 'No' | same | |
| legal_husband_deceased_date | Data | When did he die? | | | is_he_alive == 'No' | same | |
| still_together | Select | Still together? | Yes / No | | same as † | same | |
| children_details | Table | Children Details | → MHC Patient Children Detail | hidden; script shows it and adds N rows from number_of_children | | | |
| extra_marital_partners_details | Table | Extra Marital Partner's Details | → Additional Partner | hidden; shown from number_of_side_partners | | | |
| additional_partner_children_details | Table | Children Details | → Additional Partner Children Detail | hidden; shown from partner rows' how_many | | | |
| details_about_parents | Table | | → MHC Patient Parent Details | | !patient_married ‖ patient_married == 'No' | same | |
| siblings_details | Table | | → MHC Patient Siblings Detail | hidden; shown from parents question 12 | | | |
| fathers_additional_partner | Table | | → Fathers Additional Partner | hidden; shown from parents question 4 | | | |
| mothers_additional_partner | Table | | → Mothers Additional Partner | hidden; shown from parents question 8 | | | |
| fathers_additional_partner_children | Table | | → Fathers Additional Partner Children Detail | hidden | | | |
| mothers_additional_partner_children | Table | | → Mothers Additional Partner Children Detail | hidden | | | |
| generate_genogram | Button | Generate the genogram | | hidden; notice says disabled for improvements | | | |
| **Consultation tab** | | | | | | | |
| practitioner | Link | Healthcare Practitioner | → Healthcare Practitioner | ✔ | | | |
| service_unit / practitioner_name | | | | RO | | | |
| final_diagnosis_consultation_type | Link | Consultation Type | → Item | ✔ | | | |
| consultation_motif | Table MultiSelect | Consultation Motif | → Consultation Motif List (≈ 200 national symptom names) | | | | |
| chief_complaints | Small Text | Chief Complaints | | ✔ | | | |
| history_of_present_illness | Small Text | History of Present illness | | | | | |
| immunization_vat | Small Text | Immunization (VAT) | | | | | |
| gyneco_obstetrical_history | Small Text | Gyneco-Obstetrical History | | | | | |
| any_allergie | Select | Any Allergie? | No / Yes / Unknown | ✔ | | | |
| specify_allergie | Data | Specify Allergie | | | any_allergie == 'Yes' | same | |
| lifestyle | Small Text | Lifestyle | | | | | |
| psychosocial_status | Small Text | Psychosocial status | | | | | |
| current_health_status | Small Text | Current Health Status (family history) | | | | | |
| medications | Small Text | Medications | | | | | |
| get_latest_vital_signs | Button | Get latest vital signs | | | patient set | | |
| vs_height | Float | Height (Cm) | | | | | |
| vs_weight | Float | Weight (Kg) | | ✔ | | | |
| vs_bmi / bmi_status | Data | BMI / BMI Status | computed | | | | |
| vs_systole / vs_diastole / bp_status | Float / Data | Systole / Diastole / BP Status | | | | | |
| pulse / temp / rr / sao2 | Float | Pulse (bpm) / Temp (°C) / RR / SaO2 (%) | | | | | |
| pain_score | Select | Pain Score | 0 … 10 | | | | |
| hiv_status | Select | HIV Status | Negative / PLHIV / Newly HIV positive / Unknown | ✔ | | | |
| pvvih_received_tpt | Select | PLHIV had received TB Preventive Treatment (TPT) | No / Yes | | hiv_status == "PLHIV" | | |
| tpt_year | Data | Which Year | | | pvvih_received_tpt == "Yes" | | |
| sti_screening | Select | STI Screening | Positive / Negative / Not Done / Not Applicable | ✔ | | | |
| tb_screening | Select | TB Screening | Positive / Negative | ✔ | | | |
| pregnancy_status | Select | Pregnancy Status | Not Pregnant / Pregnant / Unknown | | gender == "Female" | | |
| **Mental state examination tab** | | | | | | | |
| mental_state_exam | Table | Mental State Exam | → Mental State Examination (23 rows added by script) | ✔ | | | |
| diagnostic_classification | Select | Diagnostic Classification | Agitation & Aggression / Anxiety Disorders / Bipolar Disorder / Neurocognitive Disorders / Major Depressive Disorder / Epileptic Disorders / Neurodevelopmental Disorders / Psychotic Disorders / Post-Traumatic Stress Disorder / Somatic Symptom Disorder / Suicide Risk | | | | |
| **Patient Health Questionnaire tab** | | | | | diagnostic_classification == "Major Depressive Disorder" | | |
| patient_health_questionnaire | Table | Patient Health Questionnaire | → Patient Health Questionnaire (9 rows added by script) | | | diagnostic_classification == "Major Depressive Disorder" | |
| difficulty_of_problems | Select | Difficulty of Problems | Not difficult at all / Somewhat difficult / Very difficult / Extremely difficult | | | | |
| total_score | Int | Total Score | computed by script | | | | |
| depression_severity | Data | Depression Severity | computed by script | | | | |
| **Investigation tab** | | | | | | | |
| lab_prescription | Table | Lab Tests | → Lab Prescription | | | | |
| lab_imaging_prescription | Table | Imaging | → Lab Prescription | | | | |
| *_total_amount / *_copayment_amount / *_insurance_amount | Currency | | | hidden RO | | | 0.0 |
| **Final Diagnosis tab** | | | | | | | |
| icd_11 | HTML | ICD 11 search | | | | | |
| selected_diagnosis | Table | Diagnosis | → Selected Diagnosis | | | | |
| main_diagnostic / secondary_diagnostic | Data | | derived | hidden | | | |
| final_diagnosis_department | Link | Department | → Medical Department | | | | |
| treatment_action_taken | Small Text | Treatment/Action taken | | | | | |
| **Treatment tab** | | | | | | | |
| patients_treatment_type | Select | Patient prescribed to | Medication Only / Therapeutic Intervention Only / Both (Medication and Therapy) | | | | |
| next_appointment | Date | When is the next appointment? | | | | | |
| drug_prescription | Table | Drug Prescription | → Drug Prescription | | | | |
| education | Small Text | Education | | | | | |
| clinical_procedures | Table | Clinical Procedures | → Procedure Prescription | | | | |
| **Consumables tab** | | | | | | | |
| consumables | Table | Consumables | → Patient Consumable Items | | | | |
| **General Followup tab** | | | | | | | |
| general_followup | Table | | → Mental Healthcare Followup | | | | |
| **Discharge tab** | | | | | | | |
| discharge_patient | Check | Discharge patient? | | | | | 0 |
| patient_status | Select | Patient Status | Discharged / Patient Cured / Patient Defaulted / Patient Died / Patient Transferred Out / Patient Abandoned / Patient Lost to Follow-up | | discharge_patient == 1 | same | |
| discharge_date | Date | Discharge date | | | discharge_patient == 1 | same | Today |
| discharging_service | Link | Discharging Service | → Healthcare Service Unit | | discharge_patient == 1 | same | |
| autopsie | Select | Autopsie | No / Yes | | patient_status == "Patient Died" | same | |
| patients_reason_for_abandonment | Small Text | Patient's Reason for Abandonment | | | patient_status == 'Patient Abandoned' | same | |
| clinical_summary | Small Text | Clinical summary | | | discharge_patient == 1 | | |
| reason_for_modification / company / hie_* | | platform | | RO | | | |

† `legal_wifes_name` / `legal_husbands_name` do not exist on the doctype; the expression evaluates with undefined, so these three fields show whenever `patient_married == 'Yes'`.

## Child tables
| table | columns |
|---|---|
| MHC Patient Children Detail | child_alive (Yes/No ✔) · date_of_death (Date; if No, required) · childs_gender (Male/Female ✔) |
| Additional Partner | partner_alive (✔) · date_of_death (if No) · still_together (✔) · have_they_had_children_with_this_partner (✔) · how_many (if Yes) |
| Additional Partner Children Detail | child_alive (✔) · date_of_death (**Data**, if No) · childs_gender (✔) |
| MHC Patient Parent Details | question (link, RO ✔) · is_select (RO) · value (Data) · response (Yes/No) · is_read_only (hidden) · response_options (RO). Questions served: 1 Is your father alive? (Y/N) · 2 If passed away, when did he die? (value) · 3 Did your father have extra-marital spouses? (Y/N) · 4 How many? (value) · 5 Is your mother alive? (Y/N) · 6 When did she die? (value) · 7 Did your mother have extra-marital spouses? (Y/N) · 8 How many? (value) · 9 Were your parents legally married? (Y/N) · 10 Are your parents still together? (Y/N) · 11 Do you have siblings? (Y/N) · 12 How many siblings? (value) |
| MHC Patient Siblings Detail | sibling_no (Int) · sibling_alive (✔) · date_of_death (depends on `child_alive`, which this table lacks: never shown) · siblings_gender (✔) · siblings_age (Int) |
| Fathers Additional Partner / Mothers Additional Partner | partner_alive (✔) · date_of_death (if No) · still_together (✔) · have_they_had_children_with_this_partner (✔) · how_many (if Yes) |
| Fathers / Mothers Additional Partner Children Detail | child_alive (✔) · date_of_death (if No) · childs_gender (✔) |
| Consultation Motif List | motif (link ✔) |
| Mental State Examination | question (RO) · response (link → answer option; the 23 questions and their option lists are in §2.5) · response_options (RO) · specify_your_response (Data) |
| Patient Health Questionnaire | question (RO) · response (link → 0 Not at all / 1 Several days / 2 More than half the days / 3 Nearly every day) · response_options (RO); the 9 items are in §2.6 |
| Lab Prescription (generic) | Lab Test*, Lab Test Name, Date & Time*, Clinical Information, Results |
| Selected Diagnosis (generic) | Code*, Title*, URI*, Case Status*, Diagnosis Type* |
| Drug Prescription (generic) | Drug & Presentation*, Start Date*, Per-dose amount, Unit, Frequency*, Duration*, Quantity prescribed, Patient instructions, Route |
| Procedure Prescription (generic) | procedure*, procedure_name, practitioner, date*, comments, quantity, to_be_done_in_theatre, appointment_booked (+ hidden dental and biopsy sections shared with the dental form) |
| Patient Consumable Items (generic) | Item Code*, Date*, Quantity*, UOM*, Comment |
| Mental Healthcare Followup | date (✔, Today) · practitioner · practitioner_name (RO) · final_diagnosis_consultation_type (→ Item) · next_rdv_date · programmed_visit (No/Yes ✔) · planned_rdv_date (if No, required) · session_observations (✔) · treatment_provided · todays_diagnosis_refs (hidden) · visit_completed / completed_on / completed_by / visit_billed / global_bill (RO, platform) |

## PHQ-9 scoring as eBuzima's client script computes it
total = Σ responses (0–3). Severity: ≤ 4 Minimal · 5–9 Mild · 10–14 Moderate · 15–19 Moderately severe · ≥ 20 Severe. "Shaded" count: items 1–8 count only when = 3; item 9 counts when ≥ 1. If shaded ≥ 5 and item 1 or 2 = 3 → append "(Major Depressive Disorder possible)"; if shaded 2–4 and item 1 or 2 = 3 → "(Other Depressive Disorder possible)". If difficulty ≠ "Not difficult at all" → append "with functional impairment". No action on item 9.

## Appendix B: reconciliation (7 Oct 2026)
Every data-entry field above was checked against §1 (covered by the care modal) and §2 (delta). Result: all covered or in the delta. Nothing further was found missing.
