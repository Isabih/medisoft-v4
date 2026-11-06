# Nutrition programme: what to add around the care modal, from eBuzima

Covers eBuzima's whole **Nutrition** workspace group in one doc: **Nutrition** (the programme register with its Malnutrition / FBF Children / FBF Women arms), **Nutrition Referral**, **Child Growth Monitoring**, and **Distribution Report** (a report over the distribution rows, not a form).

Written 7 Oct 2026 by Zen for Festus. **This doc is a handover** for an implementer working in another chat or tool. Read `06-mental-health/mental-health-requirements.md` first for the method and house rules, which are not repeated here.

**The frame.** Nutrition is a **programme with enrolment, monthly follow-up and product distribution**, closer in shape to mental health than to a consultation. Its clinical core is **anthropometry classified against WHO growth standards** (weight-for-height, weight-for-age, height-for-age, BMI-for-age, head-circumference-for-age z-scores). The care modal already collects weight, height and MUAC and bills consultations; it has **no z-score engine, no programme record and no distribution ledger**. Those three are the delta.

**Sources, read live 7 Oct 2026:** eBuzima doctypes `Nutrition` (64 fields; child tables Nutrition Followup 42, Nutrition Distribution 17, Maternal Lactational Health Monitoring 45, Child Health Monitoring 41), `Nutrition Referral` (30), `Child Growth Monitoring` (36; child Child Growth Monitoring Followup 54); their client scripts (classification thresholds); the server methods they call (`get_zscores`, `calculate_nutritional_status`, `get_child_growth_indicators`, `calculate_special_percentiles_for_row`), probed with sample values; the `Nutrition Met Criteria` list. National volumes: Nutrition ≈ 36 300, Referral ≈ 2 200, Child Growth Monitoring ≈ 60 200 records. Medisoft: the services table (no nutrition service exists), the host MUAC/weight/height vitals, the Dépistage Nutrition screening group and the PCIME MUAC bands.

---

## 1. Already covered by the care modal: do not rebuild

| eBuzima | Where Medisoft already has it |
|---|---|
| Patient, sex, DOB, address, father/mother names | patient banner / `patients` |
| Practitioner | session user |
| Consultation type per follow-up | Consultation act |
| Weight, height, MUAC at each visit | host `vital_sign` (3, 2, 27) via the Vitals step and triage; repeated per day with `created_at` |
| "Get latest vital signs" | the modal prefills from `get_input_vitals.php` |
| Test HIV / Screening TB per follow-up | host screening groups HIV (28–30), TB (26–27) |
| Dépistage Nutrition (Positif / Nég / Pas fait / N/A, ids 17–20) | host screening group; stays as the "was a nutrition screen done" flag |
| MUAC grading for under-5 (severe < 11.5, moderate < 12.5) | `care/api/hz_clinical.php` + `care-rules.js`, used by the IMCI worklist |
| Product given / RUTF / FBF as a dispensed item | host Treatment › Medication / Consumables + invoice (stock decrement, `posologies`) |
| Appointment | nothing to reuse (host `appointement` must not be written); same pattern as mental health D6 |
| Discharge of the visit | Outcome A/H/R/C/D |

What the host has **no concept of**: a nutrition enrolment with a programme arm, WHO z-scores and their classification, growth tracking across visits (and a growth chart), the FBF monthly monitoring for women and children, a distribution ledger with eligibility criteria and funding source, a nutrition referral note, and child growth monitoring for well children with special-condition charts.

---

## 2. What is missing: the delta to build

### 2.1 The z-score engine (shared, the foundation of everything below)
A server-side function set, PHP, with the WHO growth standard tables bundled as data:
- inputs: sex, age in months (or days), weight, height/length, MUAC, head circumference, and whether recumbent;
- outputs: **W/H (or W/L), W/A, H/A, BMI/A, HC/A z-scores** (WHO 2006 0–60 months; WHO 2007 5–19 years for BMI/A and H/A), BMI for adults;
- classification exactly as eBuzima's client script does it (§Appendix C), kept as data so Festus or the nutritionist can correct it.

eBuzima computes the z-scores server-side (`healthcare.api.get_zscores`; probe: boy 12 months, 70 cm, 7 kg → WLZ −2.33, WAZ −2.60, HAZ −2.42) and classifies client-side. Medisoft should do both server-side, one copy, mirrored in JS only for display.

### 2.2 Nutrition enrolment (one per episode)
| Field | Options | Req |
|---|---|---|
| Date of entry | date | ✔ |
| Referred from | service unit | ✔ |
| Program | **Malnutrition / FBF Children / FBF Women** | |
| Has disability? | Yes / No, asked when ≤ 59 months | cond |
| Father name, mother name | text (host has them for children) | |
| FBF Women: husband/guardian names, ID, phone; distance to nearest HF (min); number of children breastfed (Single / Twins + how many); child birth order; LMP; delivery date | | |
| FBF Children: distance to nearest HF (min) | | |
| **Discharge**: discharging?, status (Phase out / Transferred / Lost of support / Dead), date, diagnosis, degree | | cond |

Arm visibility in eBuzima: *Nutrition status monitoring* and *Distribution* tabs only for Malnutrition; *Maternal & Lactational* only for FBF Women, female, ≥ 9 years; *Child Health Monitoring* only for FBF Children aged ≤ 24 months, or ≤ 59 months with a disability.

### 2.3 Malnutrition follow-up (one row per visit, Malnutrition arm)
Visit date ✔ · next appointment · weight ✔ · height ✔ · MUAC · computed: W/H z + diagnosis + degree, H/A z + diagnosis + degree, W/A z + diagnosis + degree, BMI, BMI/age (5–19 y) · test HIV ✔ (No/Yes) · screening TB ✔ · **oedema ✔ (0 / + / ++ / +++)** · overall diagnosis ✔ and malnutrition degree ✔ (concatenated from the three indices; Severe wins) · product given (item) · nutritional education / counselling · notes.

### 2.4 Distribution ledger (Malnutrition arm; the source of the Distribution Report)
One row per hand-out: distribution date ✔ · product ✔ · **purchased under ✔ (HIV / MCCH / TB / Other)** · TRACnet number · **met criteria ✔** (national list: Any other case · Severe acute malnutrition · Moderate acute malnutrition · PLHIV on third line ARVs · Children 6–59 months born to non-suppressed HIV+ mothers · Any adults malnourished (TB, HIV, or Other) ≥ 19 years · Any women give birth · Any pregnant and lactating women · HIV+ Children ≥ 5 to 19 years · ≥ 5 to 19 years · HIV+ Children 6–59 months · Children with 6–59 months · Severe underweight for children 6–59 months · Moderate underweight for children 6–59 months) · quantity received ✔ · invoiced / dispensed flags.
The **Distribution Report** is this ledger by period, product, funding source and criteria.

### 2.5 FBF Women monthly monitoring (one row per month)
Month ✔ · visit date (Itariki yafatiyeho FBF) · next appointment · weight · height · MUAC (cm) · BMI + status · oedema · days the last FBF provision lasted · other complications · malnutrition (No/Yes) · transferred (cond Yes) · **ANC 1–4 done + dates** · currently using FP + method · RUTF (qty) · FBF quantity (packets) · observation.
eBuzima uses the same table twice (maternal and lactational follow-ups).

### 2.6 FBF Children monthly monitoring (one row per month)
Month ✔ · visit date · next appointment · weight · height · MUAC · recumbent (text) · head circumference · W/H, W/A, H/A z-scores + status · oedema · days last FBF lasted · other complications · malnutrition + transferred · **mebendazole, vitamin A, all relevant vaccines received** (Yes/No each) · foods: Ongera / RUTF / CSB+ / Milk (checks) · FBF quantity (packets) · observation.

### 2.7 Nutrition referral (a one-off note from any service to the nutrition programme)
Referred from ✔ · referral date ✔ · weight ✔ · height ✔ · MUAC · computed BMI, BMI/age, W/H, H/A, W/A · diagnosis ✔ · malnutrition degree ✔ · clinical notes ✔. In Medisoft this is **a button in any care-modal profile** ("Refer to nutrition") that writes one row and opens an enrolment pending.

### 2.8 Child growth monitoring (well-child, separate register)
- Child record: mother ✔, father ✔, birth weight ✔ (kg), birth height ✔ (cm), Ubudehe, **special growth condition** (Cerebral Palsy / Down Syndrome / Turner Syndrome / Premature / None) with GMFCS level I–V for CP and gestational age at birth for Premature.
- Follow-up per visit: year(month) ✔ · date ✔ · weight ✔ · height ✔ · MUAC · **head circumference ✔** · BMI · W/H, W/A, H/A, HC/A, BMI/A z-scores · diagnosis + degree · oedema ✔ · other complications · feeding: currently breastfeeding ✔, exclusively ✔, vitamin A + deworming in last 6 months ✔, MNP/Ongera monthly ✔, milk substitute ✔, meals per day & size · foods Ongera / RUTF / CSB+ / Milk · treatment: vitamin A ✔, mebendazole ✔, MNP/Ongera ✔ · observation.
- **Special charts**: corrected age (premature), special percentiles for weight / height / HC against Brooks CP, Down Syndrome, Turner, Fenton preterm references.
- A **growth chart** tab (eBuzima draws it; Medisoft should too, from the same z-score engine).

---

## 3. Compliance summary

| Area | eBuzima entered fields | Medisoft today | Delta |
|---|---|---|---|
| Identity, practitioner, consultation act, vitals capture, HIV/TB screen, product dispensing | ≈ 20 | ≈ 20 | 0 |
| Z-score engine + classification | computed (8 indices) | MUAC bands only | engine + WHO tables |
| Enrolment + discharge (all arms) | 22 | 0 | 22 |
| Malnutrition follow-up | 12 entered + 11 computed | weight/height/MUAC | 9 entered |
| Distribution ledger | 8 | dispensing only (no criteria / funder / TRACnet) | 5 |
| FBF Women monitoring | 24 | 0 | 24 |
| FBF Children monitoring | 20 | 0 | 20 |
| Nutrition referral | 9 | 0 | 9 |
| Child growth monitoring | 11 + 23 per visit + special charts | 0 | 34 + charts |
| **Total** | **≈ 170 entered + computed indices** | **≈ 25 (15 %)** | **≈ 145 + the engine + growth charts** |

**Key Compliance Points:** vitals capture, dispensing with stock, HIV/TB screening flags and the IMCI MUAC bands exist and are live.
**Key Non-Compliance Points:** no WHO z-scores anywhere in Medisoft; no nutrition programme, follow-up, FBF monitoring, distribution criteria/funding, referral or growth monitoring; no service row for nutrition.
**Compliance rate:** ≈ 15 % of entered fields; ≈ 100 % of what is billed; 0 % of the nutrition record.

---

## 4. Decisions for Festus

| # | Question | Recommendation |
|---|---|---|
| D1 | **Which service?** `services` has no nutrition row (1–17 are OPD … Reception). | Add a **`NUTRITION` service row** (next free id, same at every centre via migration, and the launcher tile/worklist like the others). Visits then queue, triage and bill like every service. Confirm the id with Festus; never hardcode it (read by name). |
| D2 | **Z-score source.** | Bundle the WHO 2006/2007 LMS tables as data files in `care/data/who/` with their source and version cited; compute server-side in PHP; selftest checks known values (e.g. the two eBuzima probes above). No external call. |
| D3 | **Classification thresholds.** eBuzima's script labels W/A between −2 and −1 "Moderate Underweight" but degree "Normal", and treats −2 to −1.5 as "Discharge". | Ship eBuzima's table as data for HIE parity, **flag the inconsistencies to the nutritionist**, and let them confirm or correct before go-live. Never invent a threshold. |
| D4 | **Adult BMI.** eBuzima's server returned "Normal" for BMI 15.6, while its client script says ≤ 16 Severe, 16–18.5 Moderate. | Use the client-script table (it matches WHO) and record the discrepancy for the MoH. |
| D5 | **Keying.** | `nut_enrolment` per episode (patient, arm, entry date, discharge) + one follow-up row per queue visit of the nutrition service (`client_id + date`), monthly FBF rows keyed on (enrolment, month). Growth monitoring is its own register keyed on patient. |
| D6 | **Dispensing vs ledger.** The host already dispenses RUTF/FBF as products with stock. | The ledger row **references the host `orders.id`** of the dispensing and adds criteria, funder, TRACnet. One hand-out, one stock movement, one ledger row. Products must exist in `products`; gap-list them (RUTF, FBF/CSB+, Ongera, milk). |
| D7 | Referral button in other profiles | Yes: a "Refer to nutrition" action on the Overview of every profile, writing `nut_referral` and showing the patient on the nutrition worklist as "referred, not enrolled". |
| D8 | Growth charts | Draw with inline SVG from the engine (no CDN); WHO curves for the standard case; special references (Fenton, Down, Turner, Brooks CP) **only if the centre follows such children**, else out of scope. |
| D9 | HMIS nutrition sections and the Distribution Report format | Establish before any report tab. |
| D10 | Shared History step | Not in eBuzima's nutrition forms; do not add. |

---

## 5. Data model (delta only)

Prefix `nut_`; no FKs into host tables; host numeric codes; migration runner only; catalogue `care/config/nut-catalogue.json` (arms, criteria list, funders, products, thresholds table, foods, special conditions).

- **`nut_enrolment`**: id · patient_id · entered_on · referred_from_service · arm (1 malnutrition · 2 FBF children · 3 FBF women) · has_disability · father_name · mother_name · guardian_name · guardian_id · guardian_phone · distance_hf_min · breastfed (1 single · 2 twins) · twins_count · birth_order · lmp · delivery_date · status (1 active · 2 discharged) · discharge_status (1 phase out · 2 transferred · 3 lost of support · 4 dead) · discharge_date · discharge_diagnosis · discharge_degree · user_id · created_at · updated_at. One open episode per patient.
- **`nut_anthro`** (one per measurement event, shared by all arms and by growth monitoring): id · patient_id · enrolment_id NULL · growth_id NULL · measured_at · age_days · sex · weight · height · recumbent TINYINT · muac · head_circ · oedema (0–3) · whz · waz · haz · bmi · bmiz · hcz · dx_wh · deg_wh · dx_ha · deg_ha · dx_wa · deg_wa · dx_overall · deg_overall · rule_version · source_order_ref NULL · user_id. Values are **also** written to host `vital_sign` through the host's own endpoint so triage and the modal see them; `nut_anthro` holds the computed indices.
- **`nut_followup`** (malnutrition arm, one per visit): id · enrolment_id · visit_date · anthro_id · next_rdv · test_hiv · screening_tb · product_item NULL · counselling TEXT · notes TEXT · user_id.
- **`nut_distribution`**: id · enrolment_id · dist_date · product_id (host `products.prod_id`) · order_id (host `orders.id`, the dispensing) · funder (1 HIV · 2 MCCH · 3 TB · 4 other) · tracnet · criteria_code · quantity · user_id.
- **`nut_fbf_month`** (women and children arms): id · enrolment_id · month_label · visit_date · next_rdv · anthro_id · days_last_fbf · complications · malnourished · transferred · anc1..anc4 + dates (women) · fp_using · fp_method (women) · mebendazole · vitamin_a · vaccines_complete (children) · foods_ongera · foods_rutf · foods_csb · foods_milk · rutf_qty · fbf_packets · observation · user_id. `UNIQUE (enrolment_id, month_label)`.
- **`nut_referral`**: id · patient_id · referred_from_service · referral_date · anthro_id · diagnosis · degree · notes · enrolment_id NULL (set when enrolled) · user_id.
- **`nut_growth`** (child growth monitoring register): id · patient_id · mother · father · birth_weight · birth_height · ubudehe · special_condition (1 CP · 2 Down · 3 Turner · 4 premature · 5 none) · gmfcs · ga_weeks · user_id.
- **`nut_growth_visit`**: id · growth_id · month_label · visit_date · anthro_id · corrected_age_days · pct_weight · pct_height · pct_hc · chart_ref · complications · breastfeeding · exclusive · vita_deworm_6m · mnp_monthly · milk_substitute · meals · foods_* · vitamin_a · mebendazole · mnp · observation · user_id.

---

## 6. Implementation plan (delta only)

**Phase 0: decisions and recon.** D1–D10. Read-only probe: `services` rows, products matching RUTF / FBF / CSB / Ongera / milk (gap list), `vital_sign` ids 2/3/27 usage, whether any WHO table already exists in the tree (PCIME reports mention nutrition; check before adding a second), the Dépistage Nutrition group. Get the centre's paper nutrition register, FBF cards and growth cards. Identify HMIS sections (D9).

**Phase 1: engine + schema.** `care/data/who/*.json` (LMS tables, cited), `care/api/lib/who.php` (z-scores, pure functions, unit-tested against WHO published examples and the two eBuzima probes), thresholds in `nut-catalogue.json`. Runner, ledger `nut_schema_migrations`, migrations 001 enrolment/anthro/followup, 002 distribution, 003 FBF month, 004 referral, 005 growth. Service row via a host-side insert agreed with Festus (D1), recorded as a migration with `verify`.

**Phase 2: back end.** Models with allow-lists; `AnthroController` computes indices on every save and writes vitals through the host endpoint; one open enrolment per patient; distribution requires a live dispensing order; endpoints under `app/api/nutrition/`: `enrolment.php`, `anthro.php`, `followup.php`, `distribution.php`, `fbf.php`, `referral.php`, `growth.php`, `growth_visit.php`, `chart.php` (SVG data), `programme.php` (read-only: active by arm, due, overdue, defaulters), `selftest.php`, `migrate.php`.

**Phase 3: the `'nutrition'` profile + pages.** Nutrition visits run on the care modal via the new service (same page family as OPD adults; under-5s keep the PCIME age routing only for IMCI visits, nutrition visits open on the nutrition page regardless of age; decide in D1). Delta in the modal: **Enrolment** step (arm, 2.2 fields, collapsed after first visit) · **Anthropometry** step (weight, height/length, recumbent, MUAC, HC, oedema → live z-scores and classification, colour by degree only in one place) · **Follow-up** step by arm (2.3, 2.5 or 2.6) · Treatment (host dispensing + **distribution details**: funder, criteria, TRACnet, attached to the dispensing line) · Outcome (+ programme discharge). Separate pages on the care shell: `care/nut-programme.php` (active by arm, due/overdue, defaulters, referred-not-enrolled), `care/nut-growth.php` (growth register + chart per child), "Refer to nutrition" button in every other profile's Overview.

**Phase 4: worklist.** `'nutrition'` worklist profile: arm chip, last degree, next RDV; MUAC/oedema flags as severity blocks.

**Phase 5: reports.** Nutrition register, **Distribution Report** (period × product × funder × criteria, with quantities and beneficiaries), FBF monthly report, growth monitoring summary; HMIS after D9.

**Phase 6: selftest, live test, handover.** Selftest: tables at version; no FK into host; one open enrolment per patient; every distribution has a live host order; every anthro row has valid z-scores within −6…+6; WHO engine reference values pass; products present. Live test on the exercise DB: enrol a test child (Malnutrition), two follow-ups with real-looking anthropometry crossing from Moderate to Normal, one RUTF distribution with criteria, a referral from OPD, an FBF Women enrolment with one month, a growth-monitoring child with three visits and the chart; discharge; teardown; never Pay. Handover note and per-centre commands.

---

## 7. House rules
§7 of the mental health doc applies. Specific here: **WHO tables and thresholds are data with a cited source, never constants in code**; a z-score is never shown without the age and sex it was computed for; "not measured" is a dash, never 0; dispensing goes through the host (stock), the ledger only references it; never write the host `appointement`.

## 8. Open questions for the centre
Which arms run here (CMAM/malnutrition, FBF women, FBF children, growth monitoring at the CHW or facility level)? Paper register and cards in use. Which products and funders. Whether children with special growth conditions are followed. Who signs off the thresholds (D3) and the referral criteria.

---

## Appendix A: complete eBuzima field lists (read 7 Oct 2026)

### Nutrition (`NUTR-{YY}-{MM}-{#######}`)
| field | type | label | options | req | shown when | required when | default |
|---|---|---|---|---|---|---|---|
| practitioner | Link | Practitioner | → Healthcare Practitioner | ✔ | | | |
| patient | Link | Patient | → Patient | ✔ | | | |
| patient_name / gender (RO) / date_of_birth | | | | | | | |
| age_years | Int | Age (Years) | | | age_months >= 12 | | |
| age_months | Int | Age (Months) | | | age_months < 12 | | |
| has_disabilty | Select | Has Disabilty? | Yes / No | | age_months<=59 | same | |
| date_of_entry | Date | Date of entry | | ✔ | | | Today |
| father_name / mother_name | Data | | | | | | |
| referred_from | Link | Referred From | → Healthcare Service Unit | ✔ | | | |
| program | Select | Program | Malnutrition / FBF Children / FBF Women | | | | |
| service_unit | Link | | → Healthcare Service Unit | RO | | | |
| province / sector / district / cell / village | Data | | | | | | |
| **Nutrition status monitoring tab** | | | | | program == "Malnutrition" | | |
| first_visit_and_followups | Table | Visits table | → Nutrition Followup | | | | |
| **Distribution tab** | | | | | program == "Malnutrition" | | |
| nutrition_distribution | Table | Distribution Table | → Nutrition Distribution | | | | |
| **Maternal & Lactational Health tab** | | | | | program == "FBF Women" && gender == "Female" && age_years>= 9 | | |
| husband_guardian_names / husband__guardian_id / husband__guardian_phone / distance_to_nearest_hf_in_minutes | Data | | | | | | |
| maternal_health_followups | Table | Maternal Health Followups | → Maternal Lactational Health Monitoring | | | | |
| number_of_children_being_breastfed | Select | | Single / Twins | | | | |
| how_many_twins | Int | How many twins? | | | == 'Twins' | same | |
| child_birth_order | Int | Child birth order (N'umwana wa kangahe?) | | | | | |
| lmp / delivery_date | Date | | | | | | |
| lactational_health_followups | Table | Lactational Health Followups | → Maternal Lactational Health Monitoring | | | | |
| **Child Health Monitoring tab** | | | | | program == "FBF Children" && (age_months <= 24 ‖ (age_months <= 59 && has_disabilty == 'Yes')) | | |
| child_distance_to_nearest_hf_in_minutes | Int | | | | | | |
| child_health_followups | Table | Child Health Follow-ups | → Child Health Monitoring | | | | |
| **Discharge tab** | | | | | | | |
| discharging | Check | Discharging | | | | | 0 |
| discharging_status | Select | Discharging Status | Phase out / Transferred / Lost of support / Dead | | discharging == 1 | same | |
| discharge_date | Date | | | | discharging == 1 | same | Today |
| diagnosis / degree | Data | | | | discharging == 1 | same | |

**Nutrition Followup (child):** practitioner ✔ · patient · final_diagnosis_consultation_type (→ Item ✔) · visit_date ✔ (Today) · next_appointment_date · weight ✔ · w_h_zscore (RO) · diagnosiswh (RO) · malnutrition_degreewh (RO) · bmi (RO) · bmi_age (RO; shown 5–19 y) · height ✔ · h_a_zscore (RO) · diagnosisha (RO) · malnutrition_degreeha (RO) · muac · w_a_zscore (RO) · diagnosiswa (RO) · malnutrition_degreewa (RO) · test_hiv ✔ (No/Yes) · screening_tb ✔ (No/Yes) · oedema ✔ (0 / + / ++ / +++) · diagnosis ✔ · malnutrition_degree ✔ · type_of_treatment (Product Given → Item) · nutritional_education_counselling · notes.

**Nutrition Distribution (child):** practitioner ✔ · distribution_date ✔ (Today) · patient ✔ · product (→ Item ✔) · purchased_under ✔ (HIV / MCCH / TB / Other) · tracnet · met_criteria (→ Nutrition Met Criteria ✔; the 14 values are in §2.4) · quantity_received ✔ · invoiced (RO) · dispensed (RO).

**Maternal Lactational Health Monitoring (child):** month ✔ RO · visit_date (Itariki yafatiyeho FBF) · next_appointment_date · practitioner · weight · height · muac (cm) · bmi (RO) · bmi_status · oedema (0/+/++/+++) · number_of_days_last_provision_of_fbf_lasted · other_complications · malnutrition (No/Yes) · transferred (No/Yes; if malnutrition Yes, required) · anc_1..anc_4 (Yes/No) · anc_1_date..anc_4_date (if Yes, required) · currently_using_family_planning (Yes/No) · method (→ Family Planning Method; if Yes, required) · rutf (Int) · fbf_quantinty_packets (Int) · observation.

**Child Health Monitoring (child):** month ✔ RO ("Time") · visit_date · next_appointment_date · practitioner · weight · height · muac (cm) · recumbent (Data) · hchead_circumference · w_h_zscore · w_a_zscore · h_a_zscore · diagnosis (Z-Score Status) · oedema · number_of_days_last_provision_of_fbf_lasted · other_complications · malnutrition (No/Yes) · mebendazole (Yes/No) · all_relevant_vaccines_received (Yes/No) · transferred (if malnutrition Yes) · vitamin_a (Yes/No) · ongera / rtuf / csb (CSB+) / milk (checks) · fbf_quantinty_packets · observation.

### Nutrition Referral (`NUTR-REF-{YY}-{MM}-{#######}`)
patient ✔ · patient_name · date_of_birth · gender · referred_from (→ Healthcare Service Unit ✔) · practitioner ✔ · referral_date ✔ (Today) · weight ✔ · bmi (RO) · bmi_age (RO) · w_h_zscore (RO) · height ✔ · h_a_zscore (RO) · muac (cm) · w_a_zscore (RO) · diagnosis ✔ · malnutrition_degree ✔ · clinical_notes ✔.

### Child Growth Monitoring (`CGM-{YY}{MM}-{#######}`)
patient ✔ · patient_name · gender · date_of_birth · age · practitioner ✔ · mother ✔ · father ✔ · district / sector / cell / village · birth_weight ✔ (kg) · birth_height ✔ (cm) · ubudehe · special_growth_condition (Cerebral Palsy / Down Syndrome / Turner Syndrome / Premature / None) · cp_gmfcs_level (I–V; if CP, required) · gestational_age_at_birth (weeks; if Premature, required) · monitoring_follow_up (Table → Child Growth Monitoring Followup) · chart_area_html (Growth Chart).

**Child Growth Monitoring Followup (child):** time ✔ (Year(Month)) · visit_date ✔ · practitioner ✔ · weight ✔ · height ✔ · muac (cm) · head_circumference ✔ · bmi · w_h_zscore (RO) · w_a_zscore (RO) · h_a_zscore (RO) · head_circumference_for_age_z_score (RO) · bmi_for_age_z_score (RO) · diagnosis · degree_of_malnutrition · corrected_age (RO; parent Premature) · special_percentile_weight (RO) · special_percentile_height (RO) · special_percentile_hc (RO; parent Down or Premature) · special_chart_reference (RO: Brooks CP / Down Syndrome / Turner Syndrome / Fenton Preterm) · oedema ✔ · other_complications · currently_breastfeeding ✔ · exclusively ✔ · received_vitamin_a_and_deworming_within_the_past_6_months ✔ · is_receiving_micronutrient_powders_mnpongera_every_month ✔ · milk_substitute ✔ · meals_per_day_size · ongera / rtuf / csb / milk (checks) · vitamin_a ✔ · mebendazole ✔ · mnpongera ✔ · observation.

### Distribution Report
Not a doctype (`DoesNotExistError` on the form loader): a report over `Nutrition Distribution` rows. Build it from `nut_distribution` (period × product × funder × criteria).

## Appendix B: eBuzima's computation, as read from its scripts and probes
- Z-scores: server method `healthcare.api.get_zscores(height, weight, gender, months_in_age)` → `weight_for_length_z_score`, `weight_for_age_z_score`, `height_for_age_z_score`. Probes: M 12 mo 70 cm 7 kg → −2.33 / −2.60 / −2.42; F 12 mo 75 cm 9.5 kg → 0 / +0.60 / +0.38 (consistent with WHO 2006 medians).
- Adults / 5–19 y: `calculate_nutritional_status(height, weight)` → status + degree (server returned "Normal" for 160 cm / 40 kg, BMI 15.6: see D4). Client `calculateBMI`: BMI ≤ 16 Underweight/Severe; 16–18.5 Underweight/Moderate; (rest of table continues: Normal, Overweight, Obese).
- Child growth: `get_child_growth_indicators`, `calculate_special_percentiles_for_row` (Fenton, Down, Turner, Brooks CP references).

## Appendix C: eBuzima's classification thresholds (client script, verbatim logic)
| Index | z ≤ −4 | −4 < z ≤ −3 | −3 < z ≤ −2 | −2 < z ≤ −1.5 | −1.5 < z ≤ −1 | −1 < z ≤ 0 | z > 0 |
|---|---|---|---|---|---|---|---|
| W/H diagnosis | Very Severe Acute | Severe Acute | Moderate Acute | Discharge Acute | Discharge | Median | Median |
| W/H degree | Severe | Severe | Moderate | Normal | Normal | Normal | Normal |
| H/A diagnosis | Very Severe Stunting | Severe Stunting | Moderate Stunting | Discharge Stunting | Discharge | Median | Median |
| H/A degree | Severe | Severe | Moderate | Normal | Normal | Normal | Normal |

| W/A | z ≤ −3 | −3 < z ≤ −2 | −2 < z ≤ −1 | z > −1 |
|---|---|---|---|---|
| diagnosis | Severe Underweight | Moderate Underweight | **Moderate Underweight** | Normal |
| degree | Severe | Moderate | **Normal** | Normal |

Overall diagnosis / degree = the three concatenated; colour red if any "Severe", amber if any "Moderate", green if "Normal". The bold W/A cells are internally inconsistent (D3). Oedema (+ or more) is **not** used by eBuzima's classification although WHO counts bilateral pitting oedema as SAM: raise with the nutritionist (D3).

## Appendix D: reconciliation (7 Oct 2026)
Every data-entry field in Appendix A was checked against §1 and §2. All covered or in the delta.
