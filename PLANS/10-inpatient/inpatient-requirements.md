# Inpatient (hospitalisation): what to add around the care modal, from eBuzima

Written 7 Oct 2026 by Zen for Festus. **This doc is a handover** for an implementer working in another chat or tool. Read `06-mental-health/mental-health-requirements.md` first for the method, the shared decisions (D10 shared History step) and the house rules, which are not repeated here.

**Earlier work exists.** A separate "Hospitalization" project holds an earlier requirements doc for this same eBuzima form, and an IPD prototype lives at `C:\xampp\htdocs\ipd\` (`docs/`, `prototype/`). This session could not read either. **Phase 0 must reconcile this doc with both before anything is built**; where they disagree, the newer reading of eBuzima below wins on facts, and Festus decides on scope.

**The frame.** Unlike mental health, dental and eye care, an inpatient stay is **not a queue visit**. The care modal is built around `client_id + date + service_id`; a stay spans days, in a bed, with things happening every few hours. So the delta here is not only fields: it is **an admission record and a ward page that live across days**, while every *order* (drugs, labs, acts, consumables) keeps going through the host's own endpoints and the modal's existing steps.

**Sources, read live 7 Oct 2026:** eBuzima's `Inpatient Consultation` doctype at `ebuzima.moh.gov.rw/app/inpatient-consultation` (184 fields, 15 child tables, 195 KB client script); Medisoft's host hospitalisation code (`app/models/Hospitalized.php`, `app/api/order_hospitalized.php`, `hospitalisation_report.php`) and the maternity module's `progress_note` / `surveillance` tables as precedent.

---

## 1. Already covered: do not rebuild

| eBuzima | Where Medisoft already has it |
|---|---|
| Patient identity, insurance, address | patient banner |
| Consultation type, chief complaints, labs, imaging, diagnosis (+ secondary), drug prescription, procedures, consumables, education | the care modal's existing steps, all through host endpoints |
| **Admission itself (ward + nights, billed)** | the modal's **Hospitalisation** step: `order_hospitalized.php` writes one `orders` row of type `hospitalisation` (the ward act, quantity = nights) and one `hospitals` row (`client_id, order_id, entry_date, exit_date, date, user`). Verified on the 11 Sep write test (patient 9625). |
| Days in (nights, minimum 1) | derivable from `hospitals.entry_date / exit_date`; eBuzima's own rule is nights between the two dates at midnight, same-day = 1 |
| TB / HIV / STI / pregnancy screening | host screening groups |
| Vitals at admission | triage `vital_sign` |
| Discharge status, clinical summary | Outcome A/H/R/C/D + Clinical notes (per visit; see §2.6 for the stay-level discharge) |
| Progress note SOAP | **the maternity module already has `progress_note`** (practitioner, consultation type, datetime, S/O/A/P), built 25 Sep. Reuse the table and its form, not a copy. |
| Transfer in from another facility / referral | host RHIE referral (inbound side) and Internal Orientation (service → service) |
| Rapid tests | host, but fatal at this site (`acts.rapid`) |
| Global bill, invoiced, morgue procedure on death, HIE, OPD history JSON | platform; Medisoft bills through `orders` and Pay |

What the host has **no concept of**: rooms and beds, a medication administration record, repeated vitals across the stay tied to the admission, oxygen hours, therapy sessions, a stay-level discharge with transfer destination, and a ward census. That is the delta.

---

## 2. What is missing: the delta to build

### 2.1 Admission record (one per stay)
| Field | Options (eBuzima) | Req |
|---|---|---|
| Source of admission | Another Facility / Another Service Unit (Within Facility) | ✔ |
| Referring facility (cond another facility) · Admitted from service (cond within facility) | | cond |
| Admission time | datetime | default now |
| Type of accommodation | eBuzima: billable item. Medisoft: the ward act already chosen in the Hospitalisation step | ✔ (already) |
| Admitting practitioner, admitting service unit | session user / service | |
| Disease type | Motor vehicle accident / Natural disease / Other non-coded / Professional disease / Work accident | |
| Catchment area population | Residence within catchment area / outside catchment area / outside district | ✔ |
| **Room** and **Bed** | from a room/bed register | ✔ |
| Emergency contact person + phone | | |
| Patient in waiting room (flag, awaiting a bed) | | |

### 2.2 Clinical history on admission
The same nine fields as every eBuzima consultation (HPI, immunization, gyneco-obstetric, allergy + specify, lifestyle, psychosocial, family history, current medications). Shared History step (D10).

Plus the generic **systematic physical examination** table (7 systems with findings checklists, ≈ 80 fields, listed in full in the dental doc's appendix) and **presumptive diagnosis**. For inpatients the physical exam is clinically meaningful (unlike dental); see D3.

### 2.3 Medication administration record (MAR)
One row per **scheduled dose**, generated from the prescription (drug, frequency, duration, start):
status Pending / Administered / Partial / Refused / Withheld / Vomited / Patient Absent / Drug Not Available / Stopped · scheduled slot · date-time administered · reason not given (required for Refused / Withheld / Vomited / Absent / Not available) · dosage · route · who administered · stop further administration? + stopped at + stop reason · doses administered / last administered / course end (derived).

eBuzima generates the slots server-side from the prescription row. Medisoft's prescription lives in host `orders` (type `med`) + `posologies` (the 1-0-1 style posology); slots must be derived from those, never from a copy.

### 2.4 Monitoring: vitals across the stay
`IPD Vital Signs`, one row per observation: when taken · systole · diastole · BP status · **height ✔ · weight ✔ · temp ✔** · BMI · SpO₂ · **MUAC (mm)** · pulse · RR · pain 0–10 · note.
The host `vital_sign` EAV already stores repeated values with `created_at`; a stay observation is a set of `vital_sign` rows at one timestamp. **Read them from the host; add only what the host lacks** (a note per observation, and the link to the admission). Do not create a second vitals store.

### 2.5 Treatment extras
- **Oxygen consumption**: start ✔, end ✔, flow L/min, SpO₂ start/end, delivery method (Nasal Cannula / Simple Mask / Venturi Mask / Non-Rebreather Mask / CPAP-BiPAP / Other + specify), notes; billable hours derived; eBuzima bills it as one "Oxygen per hour" act × total hours.
- **Rehabilitation therapies**: therapy type ✔, number of sessions, sessions completed.
- **Treatment / action taken** (text), **education** (text).

### 2.6 Progress notes and stay-level discharge
- **Progress notes**: reuse maternity's `progress_note` (practitioner, type of consultation, datetime, S ✔ O ✔ A ✔ P ✔); eBuzima adds "appointment created" (platform).
- **Discharge of the stay**: patient status (Transferred / Discharged / Patient Defaulted / Patient Died / Patient Transferred Out) · discharge time · discharging service · days in (derived) · autopsy (cond died) · clinical summary. Discharge must also close `hospitals.exit_date` and reconcile the ward order's nights (D5).

### 2.7 Ward operations (not a form field, but required to run a ward)
- A **room / bed register** (eBuzima links `Room` and `Bed` doctypes) and a **ward census** page: who is in which bed, since when, days in, today's pending doses, last vitals, flags.
- Transfer between beds / rooms inside the stay (eBuzima records `transferred_from`).

---

## 3. Compliance summary

| Area | eBuzima entered fields | Medisoft today | Delta |
|---|---|---|---|
| Orders (consultation, complaints, labs, imaging, diagnosis, drugs, procedures, consumables, education) | ≈ 30 | ≈ 30 | 0 |
| Admission (ward, nights) | 2 | 2 (`orders` + `hospitals`) | 0 |
| Admission details (source, referring/admitted from, time, disease type, catchment, room, bed, contact, waiting) | 11 | 0 | 11 |
| History + physical exam + presumptive | 9 + ≈ 80 + 1 | 0 | 90 (history shared; exam per D3) |
| Screening | 7 | 4 | 3 |
| MAR | 10 per dose | 0 | 10 (+ slot generation) |
| Stay vitals | 14 per observation | 13 (host EAV) | note + admission link |
| Oxygen | 8 | 0 | 8 |
| Therapies | 3 | 0 | 3 |
| Progress notes | 6 | 6 (maternity table) | reuse, 0 new |
| Stay discharge | 6 | 1 (`hospitals.exit_date`) | 5 |
| Rooms / beds / census | register + page | none | whole feature |
| **Total** | **≈ 190** | **≈ 55 (29 %)** | **≈ 135 + MAR engine + ward page** |

**Key Compliance Points:** every billable element of a stay is already in the host (ward nights, drugs, labs, acts, consumables, invoice); progress notes exist; repeated vitals exist in the host EAV.
**Key Non-Compliance Points:** no beds, no MAR, no stay-level record (admission details, discharge, transfer), no oxygen or therapy records, no census.
**Compliance rate:** ≈ 29 % of entered fields; ≈ 100 % of billing; ≈ 0 % of ward management.

---

## 4. Decisions for Festus

| # | Question | Recommendation |
|---|---|---|
| D1 | **Reconcile with the "Hospitalization" project doc and the `ipd` prototype.** | Phase 0, before anything. Bring the prototype's UI decisions (it referenced the HEARTS360 dashboard look) and that doc's scope into this one; retire whichever is older. |
| D2 | **Keying.** A stay is not a visit. | `ipd_admission` keyed on the host `hospitals.id` (one row per admission, created when the Hospitalisation step orders the ward), with `patient_id`, `admitted_at`, `discharged_at`. Everything in the stay hangs off `admission_id`. Orders keep their host keys (`client_id + date`); the ward page shows them grouped by day. |
| D3 | Systematic physical exam | **Build it for inpatients** as eBuzima has it (7 systems, Normal/Abnormal, findings, notes), stored in a shared `care_physical_exam` so dental/mental can opt in later. Clinically justified here, unlike dental. |
| D4 | MAR slot generation | From host `orders` (type med) + `posologies`: frequency × duration from the prescription's start; regenerate on prescription change; a slot is never deleted once a dose was recorded. Rule proposed, **nurse-in-charge confirms** the slot times (e.g. 1-0-1 = 08:00 / 20:00). |
| D5 | Discharge vs ward billing | On discharge: write `hospitals.exit_date` through the host's own endpoint and show the nights actually spent vs nights billed; if they differ, surface it and let the cashier adjust via the host (never edit a paid order). |
| D6 | Beds | Own tables `ipd_room`, `ipd_bed`; a bed holds at most one open admission (enforced, proven in selftest). Admin page to maintain them. |
| D7 | Oxygen billing | Record entries; sum billable hours; propose one act line "Oxygen per hour" × hours through the host `order_act_medicals.php` on explicit "Bill oxygen", if such an act exists in `acts` (gap-list it like dental). |
| D8 | Death | Record status Died + autopsy; **no automatic morgue procedure** (eBuzima's `create_morgue_procedure_on_death`); offer it as an act if the centre has one. |
| D9 | Transfers inside the stay | `ipd_transfer` rows (from bed/room → to, when, by whom). Transfer out to another facility stays the host RHIE referral. |
| D10 | Which page | A **new ward page** `care/ipd.php?admission=N`, built on the care shell (sidebar, hearts.css), that opens the existing care modal per day for orders, and adds the stay panels (MAR, vitals timeline, progress notes, oxygen, therapies, discharge). The adult consultation page is not the right container for a stay. |
| D11 | HMIS inpatient section and the hospitalisation register | Establish before any report; `hospitalisation_report.php` (host) is the current register, read it first. |

---

## 5. Data model (delta only)

Prefix `ipd_`; no FKs into host tables; host numeric codes; migration runner only; catalogue `care/config/ipd-catalogue.json`.

- **`ipd_admission`**: id · hospitals_id (host `hospitals.id`, checked) · ward_order_id (host `orders.id`) · patient_id · admitted_at DATETIME · source (1 another facility · 2 within facility) · referring_facility VARCHAR · admitted_from_service INT · disease_type (1 MVA · 2 natural · 3 other non-coded · 4 professional · 5 work accident) · catchment (1 within · 2 outside catchment · 3 outside district) · room_id · bed_id · waiting_room TINYINT · contact_person · contact_phone · admitting_user · status (1 open · 2 discharged) · discharge_status (1 transferred · 2 discharged · 3 defaulted · 4 died · 5 transferred out) · discharged_at DATETIME · discharging_service INT · autopsy TINYINT · clinical_summary TEXT · treatment_action TEXT · education TEXT · hiv_detail · tpt · tpt_year · created_at · updated_at. `UNIQUE (hospitals_id)`; **one open admission per patient**.
- **`ipd_room`** (id · name · ward/service_id · active) · **`ipd_bed`** (id · room_id · label · active). **Invariant:** at most one open admission per bed.
- **`ipd_transfer`**: id · admission_id · from_room_id · from_bed_id · to_room_id · to_bed_id · at · user_id · reason.
- **`ipd_mar_slot`**: id · admission_id · order_id (host med order) · scheduled_at · status (1 pending · 2 administered · 3 partial · 4 refused · 5 withheld · 6 vomited · 7 absent · 8 not available · 9 stopped) · administered_at · dosage VARCHAR · route TINYINT · not_given_reason · user_id · created_at · updated_at. `UNIQUE (order_id, scheduled_at)`. Plus **`ipd_mar_stop`**: order_id · stopped_at · reason · user_id.
- **`ipd_observation`**: id · admission_id · taken_at · note · user_id (the values themselves are host `vital_sign` rows at that `created_at`; this table only links and annotates).
- **`ipd_oxygen`**: id · admission_id · start_at · end_at · flow_lpm · spo2_start · spo2_end · delivery (1 nasal cannula · 2 simple mask · 3 venturi · 4 non-rebreather · 5 CPAP/BiPAP · 6 other) · delivery_other · remarks · billed_order_id NULL · user_id.
- **`ipd_therapy`**: id · admission_id · therapy_type (catalogue) · sessions_planned · sessions_done · user_id.
- **`progress_note`**: existing maternity table, gains nothing; rows link by `patient_id` + datetime and are shown for the stay window. If an `admission_id` column is wanted, that is a maternity-runner migration, agreed with that module.
- **`care_visit_history`** (shared, D10) and **`care_physical_exam`** (D3: id · patient_id · visit_date · service_id · system_code · status · findings JSON or one row per finding · note).

---

## 6. Implementation plan (delta only)

**Phase 0: reconcile and decide.** Read the "Hospitalization" project doc and `C:\xampp\htdocs\ipd\docs\` + `prototype\`; merge into this doc; D1–D11 answered. Read-only probe: `hospitals` columns and row count, how `exit_date` is set today (by whom, when), whether any room/bed table exists, which acts are wards (`orders.type = 'hospitalisation'` items), whether an oxygen act exists. Read `hospitalisation_report.php` for the current register. Ask the ward nurse for the paper MAR and the observation chart they use.

**Phase 1: schema.** Runner (shared), ledger `ipd_schema_migrations`; migration 001 rooms/beds/admission/transfer; 002 MAR; 003 observation/oxygen/therapy; shared `care_` migrations for history and physical exam. Boundary guard on `ipd_`.

**Phase 2: back end.** Models with allow-lists (`AdmissionModel`, `BedModel`, `MarModel` + `MarRules` pure slot generator from posology, `ObservationModel`, `OxygenModel`, `TherapyModel`); controllers enforcing one open admission per patient and per bed, slot regeneration rules, discharge closing `hospitals.exit_date` through the host endpoint; endpoints under `app/api/ipd/`: `admission.php`, `beds.php`, `transfer.php`, `mar.php` (GET slots by admission/day; POST record a dose; POST stop), `observations.php`, `oxygen.php`, `therapy.php`, `census.php` (read-only), `selftest.php`, `migrate.php`. Hook: when the modal's Hospitalisation step succeeds (`order_hospitalized.php` response carries `id_hosp`), the profile calls `admission.php` to open the admission and asks for room/bed.

**Phase 3: the ward page.** `care/ipd.php?admission=N` on the care shell: header (patient, bed, days in, admitting diagnosis), tabs **Admission** (2.1, history, physical exam, presumptive) · **MAR** (today's slots as a grid: drug × time, one-tap Administered, other statuses behind a second tap with reason) · **Observations** (timeline from host vitals + note; "Save vitals" reuses the modal's vitals form and endpoint) · **Orders by day** (opens the existing care modal for that date: labs, drugs, acts, consumables) · **Progress notes** (maternity component) · **Oxygen / Therapies** · **Discharge** (two-step confirm; writes `hospitals.exit_date` via host; shows nights spent vs billed). Census page `care/ipd-census.php`: beds by room, occupant, days in, pending doses, last obs, flags; server-wide counts.

**Phase 4: entry points.** Sidebar "Inpatients → Census"; the Hospitalisation step's success message links to the new admission; the worklist row of an admitted patient shows a bed chip.

**Phase 5: reports.** Hospitalisation register (admissions, discharges, deaths, days, by ward and insurance) replacing/feeding `hospitalisation_report.php`; HMIS after D11.

**Phase 6: selftest, live test, handover.** Selftest: tables at version; no FK into host; one open admission per patient and per bed; every `ipd_admission.hospitals_id` exists; every MAR slot's `order_id` is a live med order for that patient; stop rows match; discharged admissions have `hospitals.exit_date`. Live test on the exercise DB: admit a test patient from OPD (ward 2 nights), assign a bed, two days of MAR with one refused dose, three observations, oxygen 3 hours, a progress note per day, bed transfer, discharge after 3 nights and check the nights-vs-billed warning; teardown as you go; never Pay or RHIE referral. Handover note and per-centre commands.

---

## 7. House rules
§7 of the mental health doc applies. Specific here: the MAR never writes to `orders` or `posologies`; discharge sets `hospitals.exit_date` only through the host's own endpoint; nights billed are the cashier's to change; vitals have one store (host `vital_sign`); a slot with a recorded dose is never deleted on regeneration; a paid invoice is never modified.

## 8. Open questions for the centre
How many beds, in which rooms/wards? Who sets `exit_date` today and when? Is a paper MAR used, with what slot times? Is oxygen billed per hour and is there an act for it? Is there a morgue procedure? Which practitioners write progress notes? Who signs off the ward clinical content.

---

## Appendix A: complete eBuzima `Inpatient Consultation` field list (read 7 Oct 2026)

| field | type | label | options | req | shown when | required when | default |
|---|---|---|---|---|---|---|---|
| patient | Link | Patient | → Patient | ✔ | | | |
| full_name / upid / age / insurance / gender / dob / province / district / sector / cell / village / service_unit | | fetched | | RO | | | |
| date | Date | Date | | RO | | | Today |
| **Admission Details tab** | | | | | | | |
| source_of_admission | Select | Source of Admission | Another Facility / Another Service Unit (Within Facility) | ✔ | | | |
| accomodation_type | Link | Type of Accommodation | → Item | ✔ | | | |
| admitting_practitioner | Link | Admitting Practitioner | → Healthcare Practitioner | ✔ | | | |
| admitting_practitioner_name | Data | | | RO | | | |
| admitting_service_unit | Link | Admitting Service Unit | → Healthcare Service Unit | | | | |
| referring_facility | Link | Referring Facility | → Referral Facility | | source_of_admission == 'Another Facility' | same | |
| admitted_from | Link | Admitted From | → Healthcare Service Unit | | source_of_admission == 'Another Service Unit (Within Facility)' | same | |
| admission_time | Datetime | Admission Time | | | | | Now |
| disease_type | Select | Disease Type | Motor vehicle accident / Natural disease / Other non-coded / Professional disease / Work accident | | | | |
| catchment_area_population | Select | Catchment Area Population | Residence within catchment area / Residence outside catchment area / Residence outside district | ✔ | | | |
| room | Link | Room | → Room | ✔ | | | |
| bed | Link | Bed | → Bed | ✔ | | | |
| contact_person | Data | Contact Person | | | | | |
| emergency_contact_phone_number | Data | Emergency contact phone number | | | | | |
| **Consultation tab** | | | | | | | |
| practitioner | Link | Healthcare Practitioner | → Healthcare Practitioner | | | | |
| final_diagnosis_consultation_type | Link | Consultation Type | → Item | ✔ | | | |
| chief_complaints | Small Text | Chief Complaints | | ✔ | | | |
| history_of_present_illness | Small Text | History of Present illness | | | | | |
| immunization_vat | Small Text | Immunization (VAT) | | | | | |
| gyneco_obstetrical_history | Small Text | Gyneco-Obstetrical History | | | | | |
| any_allergie | Select | Any Allergie? | Yes / No / Unknown | ✔ | | | |
| specify_allergie | Data | Specify Allergie | | | any_allergie == 'Yes' | same | |
| lifestyle | Small Text | Lifestyle | | | | | |
| psychosocial_status | Small Text | Psychosocial status | | | | | |
| current_health_status | Small Text | Current Health Status (family history) | | | | | |
| medications | Data | Medications | | | | | |
| get_latest_vital_signs | Button | Get latest vital signs | | hidden | | | |
| systematic_physical_examination | Table | Systematic physical examination | → Medical Examination (see dental appendix for the 7 checklists) | | | | |
| presumptive_diagnosis | Table MultiSelect | Presumptive diagnosis / Hypothèse diagnostique | → Patient Enrollment Diagnosis | | | | |
| tb_screening | Select | TB Screening | Negative / Positive | ✔ | | | |
| pregnancy_status | Select | Pregnancy Status | Not Pregnant / Pregnant / Unknown / Not applicable | | gender == "Female" | same | |
| hiv_status | Select | HIV Status | Negative / PLHIV / Newly HIV positive / Unknown | ✔ | | | |
| pvvih_received_tpt | Select | PLHIV had received TPT | No / Yes | | hiv_status == "PLHIV" | | |
| tpt_year | Data | Which Year | | | pvvih_received_tpt == "Yes" | | |
| sti_screening | Select | STI Screening | Negative / Positive / Not Done / Not Applicable | ✔ | | | |
| **Investigations tab** | | | | | | | |
| lab_prescription | Table | Lab Tests | → Lab Prescription (generic) | | | | |
| rapid_tests | Table | Rapid Tests | → Rapid Test (generic) | | | | |
| lab_imaging_prescription | Table | Imaging | → Lab Prescription (generic) | | | | |
| **Final Diagnosis tab** | | | | | | | |
| icd_11 | HTML | ICD 11 search | | | | | |
| selected_diagnosis | Table | Diagnosis | → Selected Diagnosis (generic) | | | | |
| main_diagnostic / secondary_diagnostic | Link | | → Diagnosis | hidden RO | | | |
| final_diagnosis_department | Link | Department | → Medical Department | | | | |
| treatment_action_taken | Small Text | Treatment/Action taken | | | | | |
| **Treatment tab** | | | | | | | |
| drug_prescription | Table | Drug Prescription | → Drug Prescription (generic) | | | | |
| drug_administration | Table | Drug Administration | → Drug Administration | | | | |
| clinical_procedures | Table | Clinical Procedures | → Procedure Prescription (generic) | | | | |
| oxygen_consumption_entry | Table | Oxygen Consumption Entry | → Oxygen Consumption Entry | section hidden by default; shown by script | | | |
| therapies | Table | Therapies (Rehabilitation) | → Therapy Plan Detail | | | | |
| education | Small Text | Education | | | | | |
| **Consumables tab** | | | | | | | |
| consumables | Table | Consumables | → Patient Consumable Items (generic) | | | | |
| **Monitoring & Progress tab** | | | | | | | |
| vital_signs | Table | Monitoring & Surveillance | → IPD Vital Signs | | | | |
| progress_note | Table | Progress Note | → Progress Note | | | | |
| **Discharge tab** | | | | | | | |
| patient_status | Select | Patient Status | Transferred / Discharged / Patient Defaulted / Patient Died / Patient Transferred Out | | | | |
| discharge_time | Datetime | Discharge Time | | | | | Now |
| discharging_service_unit | Link | Discharging Service | → Healthcare Service Unit | | | | |
| days_in | Data | Days In | computed: nights between admission and discharge at midnight; same day = 1 | RO | | | |
| autopsie | Select | Autopsie | No / Yes | | patient_status == "Patient Died" | same | |
| global_bill_created / global_bill / global_bill_creation_message / invoiced | | platform | | RO | | | |
| clinical_summary | Small Text | Clinical summary | | | | | |
| reason_for_modification / opd_history_data / is_waiting_room / transferred_from / transferred_from_doctype / company / hie_* | | platform / RO | | | | | |

**Drug Administration (child):** drug_code (→ Item ✔) · drug_name (RO) · status (Select, RO: Pending / Administered / Partial / Refused / Withheld / Vomited / Patient Absent / Drug Not Available / Stopped; default Pending) · scheduled_at (RO) · date_and_time_administered · not_given_reason (shown and required when status ∈ Refused, Withheld, Vomited, Patient Absent, Drug Not Available) · end_date_time · dosage · route (→ Drug Administration Route) · healthcare_practitioner · practitioner_name · prescription_row (hidden) · doses_administered (hidden) · last_administered_at (hidden) · course_end_date (hidden) · stop_administration (hidden) · administration_stopped_at (hidden) · stop_reason (hidden).

**Oxygen Consumption Entry (child):** start_datetime ✔ · end_datetime ✔ · billable_hours (RO) · spo2_start · spo2_end · flow_rate_lpm · delivery_method (Nasal Cannula / Simple Mask / Venturi Mask / Non-Rebreather Mask / CPAP/BiPAP / Other) · other_delivery_method (if Other, required) · remarks · procedure_created (RO) · invoiced (RO). Script bills the sum of billable hours as one "Oxygen per hour" procedure.

**Therapy Plan Detail (child):** therapy_type (→ Therapy Type ✔) · no_of_sessions · sessions_completed (RO).

**IPD Vital Signs (child):** when_taken (RO, Now) · get_latest_vital_signs (button) · vs_systole · vs_diastole · bp_status (RO) · vs_height ✔ · vs_weight ✔ · vs_bmi · bmi_status · temp ✔ · spo2 · muac_mm · pulse · rr · pain_score (0–10) · note.

**Progress Note (child):** healthcare_practitioner ✔ · practitioner_name (RO) · final_diagnosis_consultation_type (→ Item ✔) · practioner_speciality (RO) · datetime ✔ (Now) · subjective ✔ · objective ✔ · assessment ✔ · plan ✔ · appointment_created (RO) · appointment_reference (RO).

Generic tables (Medical Examination, Patient Enrollment Diagnosis, Lab Prescription, Rapid Test, Selected Diagnosis, Drug Prescription, Procedure Prescription, Patient Consumable Items) are listed in the dental and mental health appendices.

Record name `IPD-{MM}-{#######}`. Server methods used by the form include `create_morgue_procedure_on_death`, `book_appointment`, `create_clinical_procedure`, `escalate_new_lab_tests`.

## Appendix B: reconciliation (7 Oct 2026)
Every data-entry field above was checked against §1 and §2. All covered or in the delta. Not yet reconciled: the earlier "Hospitalization" project doc and the `ipd` prototype (D1).
