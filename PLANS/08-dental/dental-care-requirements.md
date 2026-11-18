# Dental Care (service 9 DENTISTRY): what to add to the care modal, from eBuzima

Written 7 Oct 2026 by Zen for Festus; reframed the same day. **This doc is a handover** for an implementer working in another chat or tool. Read `06-mental-health/mental-health-requirements.md` first: it carries the method, the shared decisions (D10, the shared History step) and the house rules, which are not repeated here.

**The frame.** Service 9 already runs on the shared **care modal** through `opd/opd-adult.php?service=9` with the `'adult'` profile. The job is to add a `'dental'` profile containing **only what the modal does not already record**. eBuzima's Dental Care form is a general consultation form with one dental addition; §1 lists what is already covered, §2 the delta.

**Sources, read live 7 Oct 2026:** eBuzima's `Dental Care` doctype at `ebuzima.moh.gov.rw/app/dental-care` (169 fields, 10 child tables; tooth-selector logic from its 205 KB client script; its 56 `Clinical Procedure Template` rows of department Dentistry; ≈ 53 800 records nationally); Medisoft's service-9 worklist and the host acts endpoint `app/api/get_act.php` queried for dental act names.

---

## 1. Already covered by the care modal: do not rebuild

| eBuzima tab / field | Where the care modal already has it |
|---|---|
| Patient, UPID, insurance, age, sex, DOB, address | patient banner |
| Catchment Zone / Out of Zone | Zone Z/HZ/HD (vital 8), richer than eBuzima |
| Consultation type | Consultation act |
| Chief complaints | Complaints step |
| Vitals (12) | Vital signs step |
| TB, STI, pregnancy, HIV | Screening step (host groups) |
| Lab tests, imaging | Lab tests step; dental imaging is ordered as an act (periapical X-ray, panoramic), as in eBuzima's own procedure list |
| Rapid tests | exists in the host but **fatal on this installation** (`acts.rapid` missing, `app/models/Consult.php:43`), host bug, not this module's |
| Final diagnosis, main/secondary, new/old | Diagnosis step |
| Drug prescription | Treatment › Medication |
| **Clinical procedures** | Treatment › **Acts**: one row per act, priced per insurance, with quantity. Same shape as eBuzima's procedure table |
| Consumables, procedure consumables | Treatment › Consumables |
| Visit discharge / patient status | Outcome A/H/R/C/D |
| Discharge clinical summary; follow-up "treatment and comment / management" | Clinical notes step (host `doctors_notes`) |
| Procedure row: comments, quantity, referring practitioner, to be done in theatre, appointment booked | Acts step has quantity and the ordering user; comments and theatre/appointment flags are not recorded (theatre does not apply at a health centre; see §2.6) |
| Follow-up row: date, complaint diagnosis, completed | each return is a queue visit |
| Invoice | Invoice step |
| Systematic physical examination (generic 7-system checklist: skin, respiratory, cardiovascular, musculoskeletal, CNS, genitourinary, GI; ≈ 80 fields) | **not covered, and deliberately not in the delta**: it has no oral items and little dental value; see D2 |
| Biopsy / tumour registry fields on every procedure row, consent documents, HIE, global bill | platform; not needed |

---

## 2. What is missing: the delta to build

### 2.1 The tooth selector on dental acts (the only dental-specific feature eBuzima has)

For any act that is dental, record **which teeth** (or which quadrant / arch) the act was done on.

- **Tooth numbering**: FDI two-digit. Permanent 18–11, 21–28, 31–38, 41–48 (32). Primary 55–51, 61–65, 71–75, 81–85 (20).
- **Shown by age** (eBuzima's bands, to be confirmed by the dentist): < 6 primary only · 6 to < 12 both · ≥ 12 permanent only.
- **Count rule**: number of teeth chosen = the act line's quantity. Acts whose name contains "per quadrant" take a quadrant (1–4 permanent, 5–8 primary) instead; "per arch" takes upper / lower.
- **Which acts are dental**: the act's name matches eBuzima's own rule `/(dent|teeth|tooth|dental|molar|premolar|incisor|canine|orthodont|periodont|endodont|gingiv|mandib|maxill|crown|bridge|implant|extraction|root canal|alveol)/i`, or the act is flagged dental in the module's catalogue.
- Optional **surface** for fillings (M O D B L I), free to leave blank.

eBuzima bugs not to copy: its mixed-dentition list omits quadrant 4 (41–48); it shows the selector only at district hospitals (`facility_type === "DH"`), so a health-centre dentist cannot record the tooth; "number of teeth" is a free-text field.

### 2.2 Tarification: the dental acts that cannot be ordered today

Medisoft's `acts` table at this site holds about **10** dental acts (Extraction adult / of deciduous tooth / of retained roots, Gross scaling and polishing per quadrant, Temporary filling with zoe, External bleaching ×2, Frenectomy, plus generic incision & drainage and suture). eBuzima's department Dentistry has **56** procedure templates. Missing at this site, among others: GIC and composite fillings (small / medium / large), root canal therapy (1 / 2 / ≥ 3 canals), pulpotomy, direct and indirect pulp capping, apexification, apicectomy, fluoride application, intra-oral periapical X-ray, panoramic radiography, incision and drainage of dento-alveolar abscess, operculectomy, debridement of dry sockets, wire splinting per quadrant, gingivectomy / gingivoplasty, periodontal pocket curettage, alveolar socket curettage, impression taking, crown and bridge, orthodontic appliance and wire adjustment, tooth desensitisation, reimplantation of avulsed tooth, cyst enucleation, enameloplasty, core build-up, retentive post, composite veneers, internal bleaching, CBCT.

This is **data, not code**, but it blocks the module: an act that is not in `acts` cannot be ordered, billed or given a tooth. The delta here is a **gap-list page** that compares `acts` with the 56 names so management can price what is missing (D1). The module never invents a price.

### 2.3 Clinical history (per visit): shared step

The same nine fields as mental health (HPI, immunization, gyneco-obstetric history, allergy + specify, lifestyle, psychosocial status, family history, current medications). Built once as the shared History step (`care_visit_history`, decision D10 in the mental health doc). Not a dental table.

### 2.4 Screening detail

HIV detail (PLHIV / newly positive) + TPT (+ year), under HIV positive. Same two fields as mental health; same code.

### 2.5 Oral examination (replaces eBuzima's generic exam, D2)

eBuzima's `Head & Neck` exam type has no checklist, only Normal / Abnormal + short notes. Proposal: a compact **oral examination** step whose regions and findings come from the centre's dentist's own paper form, not from this doc. Until that form is read, the step is: general exam Normal / Abnormal + note. Nothing clinical is invented in code.

### 2.6 Visit fields

- **Presumptive diagnosis** (eBuzima: multi-select of diagnoses before investigation): a list of host diagnosis ids flagged presumptive, read-only chips, never prefilled into the final diagnosis.
- **Treatment / action taken** (text), **Education** (text).
- Follow-up: **programmed visit?** (Yes / No), **conclusion of exam** (text, required on return visits in eBuzima), **next RDV** date.
- **Diagnostic images** (eBuzima: a rich-text box where X-ray images are pasted). Low value at a centre without digital radiography; include as an optional file attachment on the visit (`dn_visit_attachment`: path, caption) only if the dentist takes X-rays on site (§8). Otherwise out of scope, stated.
- **Act comment** (eBuzima procedure row `comments`): a free-text note per dental act line, stored with the teeth (`dn_tooth_note` or a `note` column on the act's tooth set). Cheap; include.

That is the delta: tooth selector (+ per-act note), tarification gap list, shared history, two HIV details, an oral exam placeholder pending the dentist, six visit fields, and optionally the image attachment.

---

## 3. Compliance summary

| Area | eBuzima entered fields | Care modal today | Delta |
|---|---|---|---|
| Visit & billing (consultation, complaints, vitals, labs, diagnosis, drugs, acts, consumables, outcome, invoice, catchment) | ≈ 45 | ≈ 45 | 0 |
| Screening | 7 | 4 | 3 |
| Clinical history | 9 | 0 | 9 (shared) |
| Systematic physical exam (generic) | ≈ 80 | 0 | **0 by decision** (D2: oral exam instead, content from the dentist) |
| Presumptive diagnosis, action taken, education | 3 | 0 | 3 |
| Procedures: tooth / quadrant / arch per act | 3 | 0 | 3 (+ catalogue) |
| Follow-up: programmed, conclusion, RDV | 3 | 0 | 3 |
| **Total** | **≈ 150** | **≈ 49 (33 %)** | **≈ 21 fields + the tooth selector + the tariff gap** |

**Key Compliance Points:** the visit and the bill are complete and live on service 9; the Acts step is already the right shape for eBuzima's procedure table; a Dentistry worklist exists.
**Key Non-Compliance Points:** no tooth identification on any dental act; only ~10 of 56 dental procedures orderable; no history, presumptive diagnosis, RDV or HIV detail.
**Compliance rate:** ≈ 33 % of eBuzima's entered fields, but ≈ 100 % of what a dental visit bills; the delta is small in code and large in tarification data.

---

## 4. Decisions for Festus

| # | Question | Recommendation |
|---|---|---|
| D1 | Who prices the missing dental acts (ta/tb/tc/td/te)? | Management, from the national tariff, using the gap-list page. Dynasoft supplies the names; never a price. |
| D2 | eBuzima's generic systematic exam vs an oral exam | Oral exam, content captured from the dentist's paper form and confirmed by the dentist; ship Normal / Abnormal + note until then. The generic table can be added later if HIE parity demands it. |
| D3 | Tooth selector visibility | Wherever a dental act is ordered, at any facility type. |
| D4 | Teeth per act row | One act row with quantity N and N teeth (per-quadrant / per-arch acts record quadrant or arch). Matches eBuzima and the host billing. |
| D5 | Where teeth are stored | Own table `dn_tooth` keyed on host `orders.id`; `orders` gains no column; a soft-deleted order keeps its tooth rows, shown struck through. |
| D6 | Presumptive diagnosis | `dn_visit_presumptive` of host diagnosis ids. |
| D7 | Next RDV | `dn_visit.next_rdv`, due / overdue derived; never write host `appointement`. |
| D8 | HMIS section for dentistry | Establish before any report tab. |
| D9 | Rapid tests host fatal | Festus's call; host file; blocks Investigation parity for every module. |
| D10 | Shared history table | As decided in the mental health doc; decide before either module's phase 1. |

---

## 5. Data model (delta only)

Prefix `dn_`; no FKs into host tables; host numeric codes; migration runner only; one catalogue `care/config/dn-catalogue.json` (FDI lists per dentition with **all four quadrants**, age bands, dental-act name rule, per-quadrant / per-arch classifiers, oral-exam regions once confirmed, the 56 eBuzima names for the gap list), read by PHP and JS.

- **`dn_visit`**: id · patient_id · visit_date · service_id (9) · programmed_visit (1/2) · general_exam_status (1/2) · general_exam_note · hiv_detail · tpt · tpt_year · treatment_action · education · conclusion_of_exam · next_rdv · user_id · created_at · updated_at. `UNIQUE (patient_id, visit_date, service_id)`.
- **`dn_tooth`**: id · visit_id · order_id (host `orders.id`, checked, never FK'd) · act_id (copied for reports) · tooth (FDI, nullable) · quadrant (1–8, nullable) · arch (1 upper · 2 lower, nullable) · surface VARCHAR(5) · user_id · created_at. `UNIQUE (order_id, tooth)`; exactly one of tooth / quadrant / arch set, decided by the act name rule.
- **`dn_visit_presumptive`**: id · visit_id · diag_id · created_at. `UNIQUE (visit_id, diag_id)`.
- **`dn_act_note`**: id · visit_id · order_id · note VARCHAR(255) · user_id · created_at. `UNIQUE (order_id)`.
- **`dn_visit_attachment`** (only if X-rays on site): id · visit_id · file_path · caption · user_id · created_at.
- **`dn_oral_exam`** (after D2): id · visit_id · region · status · finding_code · note.
- **`care_visit_history`**: shared, defined in the mental health doc.

---

## 6. Implementation plan (delta only)

**Phase 0: decisions and recon.** D1–D10 answered. Read the dentist's paper form and register. Read-only probe (localhost-guarded, 410 stub afterwards): the dental rows of `acts` with `type` and prices, `services` row 9, no `dn_*` tables. Identify the HMIS section.

**Phase 1: tariff gap list + schema.** `care/api/dn_tarif_gap.php` (read-only, auth-guarded) compares `acts.act` with the 56 names (normalised: case, accents, flouride/fluoride, decidous/deciduous) → `present[]` / `missing[]`; page `care/dn-tarif-gap.php` with CSV. Runner `app/api/dental/migrate.php` (or the shared runner) with ledger `dn_schema_migrations`; migration 001 creates `dn_visit`, `dn_tooth`, `dn_visit_presumptive`; `dn_oral_exam` waits for D2; boundary guard on `dn_`.

**Phase 2: back end.** Models with allow-lists (`VisitModel`, `ToothModel`, `PresumptiveModel`, `OralExamModel`, `ToothRules` pure functions: FDI validity by band, tooth / quadrant / arch classifier, count ≤ quantity). Controllers: a visit needs an existing patient and queue row; tooth rows need a live act line in `orders` for the same patient and date, read through the host's `order_act_medicals.php`, never a new query on `orders`. Endpoints `visit.php`, `teeth.php` (GET by order; POST replaces the set for an order; DELETE one), `presumptive.php`, `oral_exam.php`, `tarif_gap.php`, `selftest.php`, `migrate.php`.

**Phase 3: the `'dental'` profile.** `opd/opd-adult.php` stays the page; `service == 9` → `HZ.profile = 'dental'`; factory in `care/js/care-profiles.js`; tooth rules mirrored in `care/js/care-rules.js`; new markup only in `opd/sections/dental.php`. Existing steps untouched. Delta in the modal:

| Step | New or extended | Writes |
|---|---|---|
| History (shared, new) | nine history fields | `care_visit_history` |
| Screening (extended) | HIV detail + TPT | `dn_visit` |
| **Oral examination** (new) | Normal / Abnormal + note; the dentist's checklist once confirmed | `dn_visit`, `dn_oral_exam` |
| **Presumptive diagnosis** (new) | host diagnosis search → read-only chips | `dn_visit_presumptive` |
| Diagnosis (extended) | + treatment / action taken | `dn_visit` |
| Treatment › **Acts** (extended) | **tooth selector** on each dental act line: two-row FDI grid (upper 18…28, lower 48…38), primary row by age band, click to toggle, counter *n of quantity*, quadrant (4 buttons) or arch (2 buttons) for per-quadrant / per-arch acts, optional surface for fillings; saves per toggle via `teeth.php` with saving / saved / NOT saved; teeth shown on the invoice line and Overview ("Extraction adult × 2: 36, 46"); if the host line's quantity drops below the chosen teeth, the control says so and refuses more, never editing the host order | `dn_tooth` |
| Treatment (extended) | + education | `dn_visit` |
| **Follow-up & next visit** (new) | programmed?, conclusion of exam (required from 2nd visit), next RDV | `dn_visit` |

**Phase 4: worklist.** `'dental'` profile in `care/config/worklist-profiles.php`: adult triage kept; chips new / follow-up and next RDV.

**Phase 5: reports.** Dental register tab in `care/reports.php?service=9`: visit, patient, age/sex, catchment, new/follow-up, presumptive and final diagnosis, **acts with teeth**, medicines, next RDV, outcome. HMIS after D8. Never fabricate a zero.

**Phase 6: selftest, live test, handover.** Selftest: tables at version; no FK into host; service 9 named DENTISTRY; anonymous 401s; every `dn_tooth.order_id` exists in `orders` as an act for the same patient and date; valid FDI numbers; teeth per order ≤ quantity; tariff gap count as WARN when > 0. Live test on the exercise DB, test patient named by Festus: an extraction with 2 teeth, a per-quadrant scaling, a composite filling with surface (once priced), quantity edited after teeth chosen, a return visit before the RDV; every save read back; never Pay, RHIE referral or rapid test; teardown as you go. Handover note; per-centre `git pull` → `migrate.php?action=status` → `up` → `selftest.php` → gap list to management.

---

## 7. House rules

§7 of the mental health doc applies in full. Specific to this module: teeth attach to `orders.id` from outside, `orders` gains no column and is never updated here; deleting an act line is the host's own soft delete; acts are priced by the host through the insurance chain and ordered through `order_act_medicals.php`, never by this module; the oral-exam checklist and age bands ship only after the dentist confirms them, with the source beside the constant.

## 8. Open questions for the centre

Dentist or dental therapist, and which of the 56 procedures they actually perform (sizes D1). Their paper dental register and exam form (D2, phase 5). Whether dental X-rays are taken on site and ordered as acts. Who signs off the dental clinical content.


---

## Appendix A: complete eBuzima `Dental Care` field list (read 7 Oct 2026)

Raw metadata, for checking the delta against the source. Columns: field · type · label · options (→ = link target) · req (✔ required, RO read-only) · shown when · required when · default. Hidden money totals and HIE/platform fields are included for completeness; they are not data entry.

## Dental Care
| field | type | label | options | req | shown when | required when | default |
|---|---|---|---|---|---|---|---|
| patient_details_tab | Tab Break | Patient Details | | | | | |
| patient | Link | Patient | → Patient | ✔ | | | |
| full_name | Data | Full Name | | RO | | | |
| upid | Data | UPID | | hidden | | | |
| age | Float | Age | | RO | | | |
| insurance | Data | Insurance | | | | | |
| province | Data | Province | | | | | |
| sector | Data | Sector | | | | | |
| village | Data | Village | | | | | |
| date | Date | Date | | RO | | | Today |
| gender | Link | Gender | → Gender | RO | | | |
| dob | Date | DOB | | RO | | | |
| catchment_area | Select | Catchment Area | Zone / Out of Zone | ✔ | | | |
| district | Data | District | | | | | |
| cell | Data | Cell | | | | | |
| has_consented | Check | Consent Provided? | | RO | | | 0 |
| consultation_section | Tab Break | Consultation | | | | | |
| practitioner | Link | Healthcare Practitioner | → Healthcare Practitioner | ✔ | | | |
| practitioners_level | Data | Practitioner's Level | | RO | | | |
| service_unit | Link | Service Unit | → Healthcare Service Unit | RO | | | |
| practitioner_name | Data | Practitioner Name | | RO | | | |
| final_diagnosis_consultation_type | Link | Consultation Type | → Item | ✔ | | | |
| present_illness_section | Section Break | Present illness | | | | | |
| chief_complaints | Small Text | Chief Complaints | | ✔ | | | |
| history_of_present_illness | Small Text | History of Present illness | | | | | |
| past_medical_section | Section Break | Past medical | | | | | |
| immunization_vat | Small Text | Immunization (VAT) | | | | | |
| gyneco_obstetrical_history | Small Text | Gyneco-Obstetrical History | | | | | |
| any_allergie | Select | Any Allergie? | No / Yes / Unknown | ✔ | | | |
| lifestyle | Small Text | Lifestyle | | | | | |
| psychosocial_status | Small Text | Psychosocial status | | | | | |
| specify_allergie | Data | Specify Allergie | | | any_allergie == 'Yes' | any_allergie == 'Yes' | |
| family_history_section | Section Break | Family history | | | | | |
| current_health_status | Small Text | Current Health Status | | | | | |
| medications | Small Text | Medications | | | | | |
| physical_examinations_section | Section Break | Physical Examinations | | | | | |
| vs_height | Float | Height (Cm) | | | | | |
| vs_weight | Float | Weight (Kg) | | ✔ | | | |
| vs_bmi | Data | BMI (Kg/m2) | | | | | |
| bmi_status | Data | BMI Status | | | | | |
| vs_systole | Float | Systole | | | | | |
| vs_diastole | Float | Diastole | | | | | |
| bp_status | Data | BP Status | | | | | |
| pulse | Float | Pulse (bpm) | | | | | |
| temp | Float | Temp (°C) | | | | | |
| pain_score | Select | Pain Score | 0 / 1 / 2 / 3 / 4 / 5 / 6 / 7 / 8 / 9 / 10 | | | | |
| rr | Float | RR | | | | | |
| sao2 | Float | SaO2 (%) | | | | | |
| systematic_physical_examination | Table | Systematic physical examination | → Medical Examination | | | | |
| presumptive_diagnosis | Table MultiSelect | Presumptive diagnosis / Hypothèse diagnostique | → Patient Enrollment Diagnosis | | | | |
| tb_screening | Select | TB Screening | Negative / Positive | ✔ | | | |
| pregnancy_status | Select | Pregnancy Status | Not Pregnant / Pregnant / Unknown | | gender == "Female" | | |
| hiv_status | Select | HIV Status | Negative / PLHIV / Newly HIV positive / Unknown | ✔ | | | |
| pvvih_received_tpt | Select | PLHIV had received TB Preventive Treatment (TPT) | No / Yes | | hiv_status == "PLHIV" | | |
| tpt_year | Data | Which Year | | | pvvih_received_tpt == "Yes" | | |
| sti_screening | Select | STI Screening | Negative / Positive / Not Done / Not Applicable | ✔ | | | |
| investigation_tab | Tab Break | Investigation | | | | | |
| lab_imaging_prescription | Table | Imaging | → Lab Prescription | | | | |
| imaging_total_amount / imaging_copayment_amount / imaging_insurance_amount | Currency | | | hidden RO | | | 0.0 |
| lab_prescription | Table | Lab Tests | → Lab Prescription | | | | |
| lab_total_amount / lab_copayment_amount / lab_insurance_amount | Currency | | | hidden RO | | | 0.0 |
| rapid_test | Table | Rapid Test | → Rapid Test | | | | |
| rapid_tests_total_amount / rapid_tests_copayment_amount / rapid_tests_insurance_amount | Currency | | | hidden RO | | | 0.0 |
| attachments_upload_section | Section Break | Attachments Upload | | | | | |
| diagnostic_images | Text Editor | Diagnostic Images | | | | | |
| final_diagnosis_medical_acts | Tab Break | Final Diagnosis | | | | | |
| icd_11 | HTML | ICD 11 | ICD-11 search widget | | | | |
| selected_diagnosis | Table | Diagnosis | → Selected Diagnosis | | | | |
| final_diagnosis_department | Link | Department | → Medical Department | | | | |
| treatment_action_taken | Small Text | Treatment/Action taken | | | | | |
| treatment_tab | Tab Break | Treatment | | | | | |
| drug_prescription | Table | Drug Prescription | → Drug Prescription | | | | |
| drugs_total_amount / drugs_copayment_amount / drugs_insurance_amount | Currency | | | hidden RO | | | 0.0 |
| clinical_procedures | Table | Clinical Procedures | → Procedure Prescription | | | | |
| procedures_total_amount / procedures_copayment_amount / procedures_insurance_amount | Currency | | | hidden RO | | | 0.0 |
| education | Small Text | Education | | | | | |
| consumables_tab | Tab Break | Consumables | | | | | |
| consumables | Table | Consumables | → Patient Consumable Items | | | | |
| consumables_total_amount / consumables_copayment_amount / consumables_insurance_amount | Currency | | | hidden RO | | | 0.0 |
| procedure_consumables | Table | Procedure Consumables | → Procedure Consumable Item | | | | |
| discharge_tab | Tab Break | Discharge | | | | | |
| patient_status | Select | Patient Status | Discharged / Patient Cured / Patient Defaulted / Patient Died / Patient Transferred Out | | | | |
| discharge_date | Date | Discharge date | | | | | |
| discharging_service | Link | Discharging Service | → Healthcare Service Unit | | | | |
| autopsie | Select | Autopsie | No / Yes | | patient_status == "Patient Died" | | |
| global_bill_created | Check | Global Bill Created | | RO | | | 0 |
| global_bill | Link | Global Bill | → Patient Global Bill | RO | | | |
| global_bill_creation_message | Small Text | Global Bill Creation Message | | RO | !global_bill_created | | |
| clinical_summary | Small Text | Clinical summary | | | | | |
| reason_for_modification | Small Text | Reason for modification | | RO | | | |
| general_followup_tab | Tab Break | General Followup | | | | | |
| general_followup | Table | | → General Followup | | | | |
| company | Link | Company | → Company | hidden | | | |
| hie_reference / hie_sync_state / hie_sync_status / hie_last_error | Data / Small Text | HIE … | | RO | | | |

## Medical Examination (child table)
| field | type | label | options | req | shown when | required when | default |
|---|---|---|---|---|---|---|---|
| exam_type | Link | Exam Type | → Medical Exam Type (Cardiovascular System · Gastrointestinal System · Genitourinary System · Musculoskeletal System · Appearance · Heart · Lungs · Abdomen · Skin · Neuro · Head & Neck · Thorax · Breast · Genital · Extremities · Hémodynamie · Central Nervous System · Respiratory System · Integumentary System) | ✔ RO | | | |
| status | Select | Status | Normal / Abnormal | | | | |
| *Integumentary System, when Abnormal* | Check ×10 | Rashes · Petechiae/Purpura · Ulcers · Fungal infections · Hyperpigmentation · Hypopigmentation · Erythema nodosum · Birthmarks/Hemangiomas · Diaper dermatitis · Cellulitis | | | exam_type == "Integumentary System" && status == "Abnormal" | | 0 |
| *Respiratory System, when Abnormal* | Check ×8 | Respiratory distress · Respiratory wheezing · Wheezing · Stridor · Crackles · Chronic cough · Chest wall deformities · Apnea | | | exam_type == "Respiratory System" && status == "Abnormal" | | 0 |
| *Musculoskeletal System, when Abnormal* | Check ×7 | Joint swelling · Clubbing · Deformities · Muscle atrophy · Bone pain/tenderness · Gait abnormalities · Developmental dysplasia of the hip | | | exam_type == "Musculoskeletal System" && status == "Abnormal" | | 0 |
| *Central Nervous System, when Abnormal* | Check ×10 | Seizures · Weakness/paralysis · Delayed milestones · Hyperreflexia/Hyporeflexia · Altered mental status · Cognitive decline · Hypotonia · Headaches · Ataxia · Abnormal gait | | | exam_type == "Central Nervous System" && status == "Abnormal" | | 0 |
| *Cardiovascular System, when Abnormal* | Check ×10 | Murmurs · Irregular heart rhythm · Bradycardia/Tachycardia · Peripheral cyanosis · Distant heart sounds · Cardiogenic shock · Hypertension · Hypotension · Orthostatic hypotension · Limb ischemia | | | exam_type == "Cardiovascular System" && status == "Abnormal" | | 0 |
| *Genitourinary System, when Abnormal* | Check ×14 | Undescended testes · Testicular masses · Hydronephrosis · Renal failure · Infertility · Erectile dysfunction · Abnormal vaginal bleeding · Genital ulcers · Pelvic inflammatory · Phimosis/Paraphimosis · Hematuria · Prostate enlargement · Urinary incontinence · Menstrual irregularities | | | exam_type == "Genitourinary System" && status == "Abnormal" | | 0 |
| *Gastrointestinal System, when Abnormal* | Check ×9 | Abdominal distension · Hepatosplenomegaly · Absent bowel sounds · Constipation · Diarrhea · Gastroesophageal reflux · Jaundice · Malabsorption syndromes · Peptic ulcers | | | exam_type == "Gastrointestinal System" && status == "Abnormal" | | 0 |
| abnormalities_summary | Data | Abnormalities Summary | | RO | | | |
| short_notes | Small Text | Short Notes | | | | | |

Other exam types (Appearance, Heart, Lungs, Abdomen, Skin, Neuro, **Head & Neck**, Thorax, Breast, Genital, Extremities, Hémodynamie) have **no checklist**: only Status and Short Notes.

## Patient Enrollment Diagnosis (child table)
| diagnosis | Link | Diagnosis | → Diagnosis | ✔ |

## Lab Prescription (generic): Lab Test*, Lab Test Name, Date & Time*, Clinical Information, Results
## Rapid Test (generic): Rapid Test*, Test Name, Date & Time*, Result Value (if result type Value) / Select Result (if Select), billing item
## Selected Diagnosis (generic): Code*, Title*, URI*, Case Status*, Diagnosis Type*
## Drug Prescription (generic): Drug & Presentation*, Start Date*, Per-dose amount, Unit, Frequency*, Duration*, Quantity prescribed, Patient instructions, Route
## Patient Consumable Items (generic): Item Code*, Date*, Quantity*, UOM*, Comment
## Procedure Consumable Item (generic): Item*, Item Name, Quantity*, UOM*, Invoice Separately as Consumables, Batch, Stock UOM*

## Procedure Prescription (child table; data-entry fields)
| field | type | label | options | req | shown when | required when | default |
|---|---|---|---|---|---|---|---|
| procedure | Link | Clinical Procedure | → Clinical Procedure Template | ✔ | | | |
| procedure_name | Data | Procedure Name | | | | | |
| practitioner | Link | Referring Practitioner | → Healthcare Practitioner | | | | |
| date | Date | Date | | ✔ | | | Today |
| comments | Data | Comments | | | | | |
| quantity | Int | Quantity | | | | | 1 |
| dental_procedure_section | Section Break | Dental Procedure Details | | hidden; shown by script when facility_type == "DH" and the procedure is dental | | | |
| number_of_teeth_to_operate | Data | Number of Teeth to Operate | | hidden; shown by script | | | |
| teeth_to_operate | Small Text | Teeth to Operate | FDI numbers written by the tooth selector | RO; required by script once a count is entered | | | |
| selectable_codes_ui | HTML | Selectable Tooth Codes | tooth selector drawn by script: < 6 y primary (55–51, 61–65, 75–71, 81–85); 6–11 y primary + permanent (script omits 41–48); ≥ 12 y permanent (18–11, 21–28, 38–31, 41–48); max = number_of_teeth_to_operate | | | | |
| to_be_done_in_theatre | Check | To be done in theatre | | | | | 0 |
| appointment_booked | Check | Appointment Booked | | | | | 0 |
| consent_required / has_consented / consent_document | Check / Check / Link | Consent | → Patient Consent | RO | consent_required | | |
| biopsy_results, opinion, has_tumor, incident_date, primary_site, histology, behaviour, tumor_record_status | various | Biopsy / tumour registry | | | procedure == "Biopsy" | | |

## General Followup (child table)
| field | type | label | options | req | shown when | required when | default |
|---|---|---|---|---|---|---|---|
| date | Date | Date | | ✔ | | | Today |
| programmed_visit | Select | Programmed Visit | No / Yes | ✔ | | | |
| rdv | Date | RDV | | ✔ | | | |
| complaint_diagnosis | Link | Complaint Diagnosis | → Diagnosis | ✔ | | | |
| conclusion_of_exam | Small Text | Conclusion of exam | | ✔ | | | |
| treatment_and_comment | Small Text | Treatment and comment/Management | | | | | |
| visit_completed / completed_on / completed_by / visit_billed / global_bill | | platform | | RO | | | |

## Appendix B: eBuzima dental procedure templates, department Dentistry (56)

1. Apexification · 2. Apexinogenesis · 3. Apicectomy · 4. CBCT · 5. Composite veneers · 6. Core build up · 7. Coronal radicular dental reconstruction · 8. Crown and bridge (per unit) · 9. Curetage of periodontal pocket · 10. Curetage of periodontal pocket per quadrant · 11. Curretage of alveolar socket per quadrant · 12. Cyst enucleation per quadrant · 13. Debridement of dry sockets · 14. Direct pulp capping · 15. Enameloplasty per tooth · 16. External bleaching - chairside per arch · 17. External bleaching - full tray per arch · 18. Extraction adult · 19. Extraction of an ectopic tooth · 20. Extraction of ankylosed tooth · 21. Extraction of decidous tooth · 22. Extraction of fully impacted tooth · 23. Extraction of retained root/s · 24. Filling with glass ionomer cement (GIC)-large · 25. Filling with glass ionomer cement (GIC)-medium · 26. Filling with glass ionomer cement (GIC)-small · 27. Fixed orthodontic appliance per arch · 28. Flouride application · 29. Frenectomy · 30. Gingivectomy · 31. Gingivectomy per quadrant · 32. Gingivoplasty per quadrant · 33. Gross scaling and polishing · 34. Gross scaling and polishing per quadrant · 35. Impression taking and casting, arginate, per arch · 36. Impression taking and casting, silicone based, per arch · 37. Incision and drainage of dento alveolar abscess · 38. Indirect pulp caping · 39. Internal bleaching · 40. Intra oral peri apical x-ray · 41. Operculectomy · 42. Orthodontic wires adjustment per arch · 43. Panoramic dental radiography · 44. Permanent filling with composite-large · 45. Permanent filling with composite-medium · 46. Permanent filling with composite-small · 47. Pulpotomy · 48. Reconstruction of fractured crown · 49. Reimplantation of avulsed tooth · 50. Retentive post · 51. Root canal therapy-single canal · 52. Root canal therapy-three or more canals · 53. Root canal therapy-two canals · 54. Temporary filling with zoe · 55. Tooth desensitisation · 56. Wire splinting per quadrant.

Spellings are eBuzima's own (arginate, decidous, Flouride, caping, Curretage). The gap-list page must normalise them before matching against Medisoft `acts.act`. Present in Medisoft `acts` at this site on 7 Oct 2026 (matched by name search): 18, 21, 23, 34, 54, 16, 17, 29, plus generic incision & drainage and suture acts.

## Appendix C: reconciliation (7 Oct 2026)

Every data-entry field above was checked against §1 (covered by the care modal) and §2 (delta). Result: all covered or in the delta, with the generic Medical Examination table deliberately excluded by decision D2. Items recovered by this check and added to §2: diagnostic images (optional attachment), per-act comment, and the mapping of discharge clinical summary / follow-up treatment comment to the Clinical notes step.
