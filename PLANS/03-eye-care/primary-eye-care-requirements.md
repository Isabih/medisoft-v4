# Primary Eye Care (service 3 OPHTHALMOLOGY): what to add to the care modal, from eBuzima

Written 7 Oct 2026 by Zen for Festus. **This doc is a handover** for an implementer working in another chat or tool. Read `06-mental-health/mental-health-requirements.md` first: it carries the method, the shared decisions (D10 shared History step) and the house rules, which are not repeated here.

**The frame.** Service 3 already runs on the shared **care modal** through `opd/opd-adult.php?service=3` with the `'adult'` profile. The job is an `'eye'` profile containing **only what the modal does not already record**. eBuzima's Primary Eye Care form is the smallest of the three read so far: a visit-level consultation with two eye-specific tables.

**Sources, read live 7 Oct 2026:** eBuzima's `Primary Eye Care` doctype at `ebuzima.moh.gov.rw/app/primary-eye-care` (72 fields, 2 own child tables + 3 generic; ≈ 24 900 records nationally); its two question banks fetched from the form's own server methods (`get_presenting_complaints`, `get_eye_assessments_and_options`); its 46 KB client script. Medisoft: the service-3 route on the adult page and its host screening groups.

---

## 1. Already covered by the care modal: do not rebuild

| eBuzima field | Where the care modal already has it |
|---|---|
| Patient, UPID, insurance, age, sex, DOB, address | patient banner |
| Catchment Zone / Out of Zone | Zone Z/HZ/HD (vital 8) |
| Practitioner, service unit | session user |
| Consultation type | Consultation act |
| Final diagnosis (ICD-11 table, department) | Diagnosis step (host list; ICD-11 out of scope for all modules) |
| Drug prescription | Treatment › Medication |
| Consumables | Treatment › Consumables |
| Discharge: patient status, date, service, autopsy, clinical summary | Outcome A/H/R/C/D + Clinical notes step |
| Visit completed / billed / global bill | Close encounter + Invoice |
| Dépistage Œil (host screening group, ids 42 Yes · 43 No · 44 Pas fait) | Screening step: the host already asks whether an eye screen was done. It stays; the new step is the screen itself. |
| "No diagnosis → no prescription" rule | the host already refuses a prescription without a principal diagnosis |

eBuzima's eye form has **no** vitals, no labs, no procedures and no history section. The modal has all of those; they stay available but are not required by this profile.

---

## 2. What is missing: the delta to build

### 2.1 Consultation context
One select: **Campaign / Regular Consultation**. Needed because eye care in Rwanda runs outreach campaigns and the HMIS separates them.

### 2.2 Presenting eye complaint (one row per symptom)
A fixed checklist; for each symptom: **present** (tick) and **affected eye** (RE / LE / BE / None). eBuzima stores all 28 lines flat; four of them are headings whose sub-items follow. Keep the grouping in the UI, store the leaf codes:

| Group | Symptoms |
|---|---|
| Redness | Redness on one area · Redness everywhere |
| Pain | Severe pain · Pain not severe |
| | Itchiness · Discharge · Eyes do not look straight · Change in colour of eyes |
| Loss of vision | Blurry far vision · Near vision · Gradual · Sudden |
| Eye injury | Chemical · Hot liquid / fire · Foreign body · Knock / blow |
| Lids | Whole eye ball swollen · Lump on lids · Growth on eyeball · Lashes turn in |
| Size | One eye looks bigger · One eye smaller · Both eyes changed in size |
| | Other symptoms → free text **required** when ticked |

### 2.3 Eye assessment (one row per item, answered for right and left eye separately)
This is the WHO primary-eye-care screen, as eBuzima serves it:

| # | Item | Answers (per eye) |
|---|---|---|
| 1 | Is the white part of the eye clear with a few red veins? | Yes / No |
| 2 | Is the black part of the eye shiny? | Yes / No |
| 3 | Are both eyes the same size? | Yes / No |
| 4 | Do the eyes look straight ahead? | Yes / No |
| 5 | Do the eyelids open and close normally? | Yes / No |
| 6 | Are the eyelashes normal? | Yes / No |
| 7 | Are there any other signs of abnormality? | Yes / No |
| 8 | How is the distance vision? | Cannot see 6/60 · Cannot see 6/12 · Can see 6/12 |
| 9 | What is the result of the pinhole test? | Passed (can see 6/12 with pinhole) · Failed (cannot see 6/12 with pinhole) |
| 10 | Was the adjustable glasses test completed successfully? | Test Completed Successfully · Test Not Completed Successfully |
| 11 | How is the near vision? | Can see N8 · Cannot see N8 |

eBuzima asks items 3 and 4 (same size, look straight) per eye although they describe both eyes; keep eBuzima's shape for HIE parity, UI may show them once and write both.

### 2.4 Treatment fields
- **Patient prescribed to**: Vision Correction Options (Eyewear) / Ocular Pharmacotherapy (Treatments) / Both.
- **Treatment / action taken** (text), **Education** (text).

That is the entire delta: 1 select, 28 complaint lines × (present, eye), 11 assessment items × 2 eyes, 3 treatment fields. No enrolment, no programme, no RDV table in eBuzima's eye form.

---

## 3. Compliance summary

| Area | eBuzima entered fields | Care modal today | Delta |
|---|---|---|---|
| Visit & billing | ≈ 15 | ≈ 15 | 0 |
| Consultation context | 1 | 0 | 1 |
| Presenting complaint | 28 × 2 + other text | 0 (free-text complaints only) | 57 |
| Eye assessment | 11 × 2 | 0 | 22 |
| Treatment type, action, education | 3 | 0 | 3 |
| **Total** | **≈ 98** | **≈ 15 (15 %)** | **≈ 83, all in one new step pair** |

**Key Compliance Points:** the visit, diagnosis, medicines, consumables, outcome and bill are already live on service 3; the host already records whether an eye screen was done.
**Key Non-Compliance Points:** no structured eye complaint, no WHO eye assessment, no vision-test result (6/60, 6/12, pinhole, N8), no campaign flag, no eyewear-vs-drops treatment type.
**Compliance rate:** ≈ 15 % of entered fields; 100 % of the billable visit; 0 % of the eye-specific record. Smallest delta of the three modules so far.

---

## 4. Decisions for Festus

| # | Question | Recommendation |
|---|---|---|
| D1 | **Referral / action hints from the assessment.** eBuzima computes nothing from the screen. The WHO PEC algorithm does imply actions (cannot see 6/60 → refer; pinhole passed → refractive error, glasses; red eye with severe pain → refer same day). | Build the **capture** first, exactly as eBuzima. Any hint panel comes later, read-only like the lab-suggestions panel, with the WHO PEC source cited and the centre's eye nurse signing it. Not in this pass. |
| D2 | Where the eye tables live | `eye_visit`, `eye_complaint`, `eye_assessment`, own prefix `eye_`, keyed on the queue visit. |
| D3 | Dépistage Œil host group | Leave it. Optionally, when the assessment is saved, the profile *suggests* "mark Dépistage Œil = Yes" but never writes the host group itself. |
| D4 | Shared History step (mental/dental D10) | eBuzima's eye form has none; **do not** add it to the eye profile unless the eye nurse asks. |
| D5 | Campaign visits | A campaign visit is still a queue visit; the flag is a column, not a separate page. Reports split by it. |
| D6 | HMIS section for eye care and the campaign indicators | Establish before any report tab. |
| D7 | Spectacle dispensing / eyewear stock | Out of scope unless the centre dispenses glasses; if it does, eyewear is a consumable in the host catalogue, nothing new. |

---

## 5. Data model (delta only)

Prefix `eye_`; no FKs into host tables; host numeric codes; migration runner only; question banks and codes in `care/config/eye-catalogue.json`, read by PHP and JS; store codes, never labels.

- **`eye_visit`**: id · patient_id · visit_date · service_id (3) · context (1 campaign · 2 regular) · other_symptoms TEXT · treatment_type (1 eyewear · 2 pharmacotherapy · 3 both) · treatment_action TEXT · education TEXT · user_id · created_at · updated_at. `UNIQUE (patient_id, visit_date, service_id)`.
- **`eye_complaint`**: id · visit_id · symptom_code TINYINT (1–24 leaf codes from the catalogue; headings are not stored) · affected_eye TINYINT (1 RE · 2 LE · 3 BE · 4 none) · created_at. `UNIQUE (visit_id, symptom_code)`. A row exists only when the symptom is ticked; absence = not present.
- **`eye_assessment`**: id · visit_id · item_no TINYINT (1–11) · right_code TINYINT · left_code TINYINT · created_at. `UNIQUE (visit_id, item_no)`. Codes per item from the catalogue (e.g. item 8: 1 cannot see 6/60 · 2 cannot see 6/12 · 3 can see 6/12). NULL = not assessed; never default to "normal".

---

## 6. Implementation plan (delta only)

**Phase 0.** D1–D7 answered. Read-only probe: `services` row 3, no `eye_*` tables, the host group ids 42–44 still as documented. Identify the HMIS section and campaign indicators. Ask the eye nurse whether they use the WHO PEC card on paper today.

**Phase 1: schema.** Runner (shared or `app/api/eye/migrate.php`), ledger `eye_schema_migrations`, migration 001 creates the three tables; boundary guard on `eye_`.

**Phase 2: back end.** `app/models/eye/{VisitModel,ComplaintModel,AssessmentModel}.php` with allow-lists; controllers (visit needs patient + queue row; codes must exist in the catalogue; "Other symptoms" text required when code 24 is present); endpoints `app/api/eye/visit.php` (GET/POST), `complaints.php` (GET; POST replaces the set), `assessment.php` (GET; POST upserts items), `selftest.php`, `migrate.php`. All behind `api_auth_guard.php`, `hz_ok`/`hz_fail` envelopes.

**Phase 3: the `'eye'` profile.** `opd/opd-adult.php` stays the page; `service == 3` → `HZ.profile = 'eye'`; factory in `care/js/care-profiles.js`; markup in `opd/sections/eye.php`. Existing steps untouched. Delta in the modal:

| Step | New or extended | Writes |
|---|---|---|
| Overview | + context chip, distance-vision result per eye, complaint summary | read |
| Complaints (extended) | the host free-text widget stays; **below it the structured eye complaint grid**: grouped checklist, each tick reveals RE / LE / BE / None, "Other" reveals a required text | `eye_complaint`, `eye_visit.other_symptoms` |
| **Eye assessment** (new) | 11 rows × two columns (right eye, left eye), one-click segments; items 3–4 answered once and written to both; NULL shown as "not assessed", never prefilled | `eye_assessment` |
| Consultation (extended) | + context Campaign / Regular (default Regular) | `eye_visit` |
| Diagnosis (extended) | + treatment / action taken | `eye_visit` |
| Treatment (extended) | + patient prescribed to (eyewear / pharmacotherapy / both), education | `eye_visit` |

UI rules as the mental health doc §6 phase 3.

**Phase 4: worklist.** `'eye'` profile in `care/config/worklist-profiles.php`: adult triage kept; chips: campaign, distance vision worst eye (6/60 band) once assessed.

**Phase 5: reports.** Eye register tab in `care/reports.php?service=3`: visit, patient, age/sex, context, complaints, distance vision RE/LE, pinhole, near vision, diagnosis, treatment type, outcome. HMIS after D6. Never fabricate a zero.

**Phase 6: selftest, live test, handover.** Selftest: tables at version; no FK into host; service 3 named OPHTALMOLOGY (host spelling); anonymous 401s; every complaint/assessment row belongs to an existing visit and patient; all codes in the catalogue; "Other" rows have text. Live test on the exercise DB, test patient named by Festus: a regular visit with three complaints incl. Other, a full assessment with asymmetric eyes (RE cannot see 6/60, LE can see 6/12, pinhole failed RE), eyewear treatment type, diagnosis, drops, outcome; then a campaign visit; every save read back; teardown as you go. Handover note; per-centre commands.

---

## 7. House rules
§7 of the mental health doc applies in full. Nothing module-specific beyond: never derive a referral or a "normal" from an unanswered item; the catalogue codes are the only thing stored.

## 8. Open questions for the centre
Who does eye care at this centre (eye nurse, general nurse)? Do they use the WHO PEC card on paper? Are campaigns recorded as service 3 queue visits today? Are glasses dispensed on site? Who signs off the eye clinical content (D1 hints, if ever).

---

## Appendix A: complete eBuzima `Primary Eye Care` field list (read 7 Oct 2026)

| field | type | label | options | req | shown when | required when | default |
|---|---|---|---|---|---|---|---|
| patient | Link | Patient | → Patient | ✔ | | | |
| full_name / upid / insurance / age / gender / dob / province / district / sector / village | | fetched | | RO | | | |
| catchment_area | Select | Catchment Area | Zone / Out of Zone | ✔ | | | |
| service_unit | Link | Service Unit | → Healthcare Service Unit | RO | | | |
| date | Date | Date | | RO | | | Today |
| practitioner | Link | Healthcare Practitioner | → Healthcare Practitioner | ✔ | | | |
| final_diagnosis_consultation_type | Link | Consultation Type | → Item | ✔ | | | |
| practitioner_name | Data | Practitioner Name | | RO | | | |
| consultation_context | Select | Consultation Context | Campaign / Regular Consultation | | | | |
| presenting_complaint | Table | Presenting Complaint | → Presenting Eye Complaint (28 rows added by script) | | | | |
| other_symptoms | Small Text | Other symptoms | | hidden; script shows and **requires** it when the "Other symptoms" row is ticked | | | |
| eye_assessment | Table | Eye Assessment | → Eye Assessment (11 rows added by script) | | | | |
| icd_11 | HTML | ICD 11 search | | | | | |
| selected_diagnosis | Table | Diagnosis | → Selected Diagnosis (Code*, Title*, URI*, Case Status*, Diagnosis Type*) | | | | |
| final_diagnosis_department | Link | Department | → Medical Department | | | | |
| treatment_action_taken | Small Text | Treatment/Action taken | | | | | |
| patient_prescription | Select | Patient prescribed to | Vision Correction Options (Eyewear) / Ocular Pharmacotherapy (Treatments) / Both | | | | |
| drug_prescription | Table | Drug Prescription | → Drug Prescription (generic); script blocks adding rows until a diagnosis exists | | | | |
| education | Small Text | Education | | | | | |
| consumables | Table | Consumables | → Patient Consumable Items (generic) | | | | |
| visit_completed / completed_on / completed_by / visit_billed / global_bill / global_bill_creation_message | | platform | | RO | | | |
| patient_status | Select | Patient Status | Discharged / Patient Cured / Patient Defaulted / Patient Died / Patient Transferred Out | | | | |
| discharge_date | Date | Discharge date | | | | | |
| discharging_service | Link | Discharging Service | → Healthcare Service Unit | | | | |
| autopsie | Select | Autopsie | No / Yes | | patient_status == "Patient Died" | | |
| clinical_summary | Small Text | Clinical summary | | | | | |
| reason_for_modification / company / hie_* | | platform | | RO | | | |

**Presenting Eye Complaint (child):** symptom (Small Text, RO, one of the 28 names below) · present (Check, default 0) · affected_eye (Select: RE (Right Eye) / LE (Left Eye) / BE (Both Eyes) / None).
Names as served, in order: Redness on one area · Redness everywhere · Severe pain · Pain not severe · Itchiness · Discharge · Eyes do not look straight · Change in colour of eyes · Loss of vision · Blurry far vision · Near vision · Gradual · Sudden · Eye injury · Chemical · Hot liquid / fire · Foreign body · Knock / blow · Lids · Whole eye ball swollen · Lump on lids · Growth on eyeball · Lashes turn in · Size · One eye looks bigger · One eye smaller · Both eyes changed in size · Other symptoms.

**Eye Assessment (child):** symptom (Small Text, RO, the item) · right_eye_details (Link → Eye Assessment Answer Options) · left_eye_details (Link → Eye Assessment Answer Options) · response_options (Data, RO). The 11 items and their options are in §2.3 exactly as served.

Record name `HLC-PEC-{YYYY}-{#####}`; not submittable. Of the records this account can list, `consultation_context` is almost always empty and `patient_prescription` rarely filled, so neither is enforced in practice.

## Appendix B: reconciliation (7 Oct 2026)
Every data-entry field above was checked against §1 and §2. All covered or in the delta. Nothing further missing.
