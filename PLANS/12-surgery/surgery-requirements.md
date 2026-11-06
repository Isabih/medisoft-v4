# Surgery (service 8): requirements — DRAFT, pending clinical sign-off

Drafted 2 Nov 2026 for Festus. **No Surgery requirements existed in `PLANS/`** when this module was built, and no eBuzima
surgery form was available in the repo, so this document was drafted from what the repo *does* establish, and every
clinical item below is **pending sign-off** (§6). Where a fact comes from the code or the database, it says so.

## 1. What the repo already establishes

| Fact | Source |
|---|---|
| Surgery is host service **8** (`services.id = 8`, `SURGERY`), seeded identically at every centre | `services` table; `Claude outputs/medisoft-module-SKILL.md` §2 |
| Until now it opened the old `consultation/consultation.php` (launcher → `vitals/triage-consult.php?service=8`, triage route map, `complete_token.php`) | `applications1x.php`, `vitals/js/triage.js`, `app/views/complete_token.php` |
| At a health centre this is **minor surgery**: the tariff's surgical acts are Adult / Pediatric circumcision, Incision and drainage of superficial abscess, Simple suture, Simple / Complex wound dressing, Wound cleaning, Drain removal, Suture/staples removal, Excision of epidermoid/sebaceous cyst, Nail avulsion, Ablation of ingrowing nail, Foreign-body removal (skin, ear, nose, throat), Reduction of TMJ dislocation, Ray amputation of one finger; anaesthesia acts: Peripheral nerve block, Sedation and analgesia | `acts.speciality` on `kinyinya_25` (Minor Surgery, General / Plastic / Maxillofacial Surgery, Dermatology, ENT, Anaesthesia) |
| eBuzima's generic procedure row has: procedure, practitioner, comments, quantity, *to be done in theatre*, appointment booked; eBuzima lists a "Minor Surgery" orientation | `PLANS/06-mental-health` §Procedure Prescription; `app/views/manage_ebuzima.php` |
| Billing of a procedure already happens in the care modal's **Acts** step (host `orders`, type `soins`) | care modal; `app/models/Orders.php` |
| A shared clinical History store exists (`care_visit_history`, decision D10) for any care service that opts in | `app/models/care/VisitHistoryModel.php` |

## 2. Scope

Surgery must look and work exactly like OPD Adult (the reference): same page layout, patient header, triage strip, action
bar, the same 12 care-modal steps in the same order, the same worklist and reports. **The surgery records live inside step 4**
(labelled *Surgical Records*), as an internal sidebar, the way Dental and Mental Health do it. No extra primary tab.

The page is its own file (`opd/surgery.php`, decision S1) so that `opd/opd-adult.php` is not modified.

Not duplicated: vitals, complaints, screening groups, consultation act, exams, diagnosis, medicines, consumables, **the
billed act itself** (Acts step), hospitalisation, referral, outcome, invoice. The surgical record *links* to the act line
billed for the procedure; it never bills.

## 3. The surgical record (per procedure)

A visit (patient + date + service 8) can hold **several procedures**. Each procedure is one record with these sections
(the step-4 sidebar). Codes live in `care/config/sg-catalogue.json`.

### 3.1 Clinical history (shared)
The nine shared History fields (HPI, immunization, gyneco-obstetric, allergy + specify, lifestyle, psychosocial, family
history, current medications), stored once per visit in `care_visit_history`. Allergy is what the pre-op check reads.

### 3.2 Procedure & consent (pre-operative)
| Field | Values | Req |
|---|---|---|
| Procedure | an act billed today in Acts (link to `orders.order_id`), or typed when not billed | ✔ |
| Indication | text | ✔ |
| Urgency | Elective / Urgent / Emergency | ✔ |
| Anatomical site | text | ✔ |
| Laterality | Left / Right / Bilateral / Midline / Not applicable | ✔ |
| ASA physical status | I – V | |
| Consent obtained | Yes / No | ✔ (must be Yes to complete) |
| Consent given by | Patient / Parent or guardian / Next of kin | ✔ when consent = Yes |

### 3.3 Safety checklist (WHO Surgical Safety Checklist, adapted to minor procedures)
Each item answered Yes / No / Not applicable. All items must be answered to complete; the items marked † must be **Yes**.

| Phase | Item |
|---|---|
| Sign in | † Patient identity, procedure and site confirmed with the patient · † Consent confirmed · Site marked (N/A allowed) · Known allergies checked · Sterile instruments and supplies checked |
| Time out | † Team confirmed patient, procedure and site · Antibiotic prophylaxis given (N/A allowed) · Sterile field confirmed |
| Sign out | Procedure recorded · Instrument, swab and needle counts correct (N/A allowed) · Specimen labelled (N/A allowed) · Concerns for recovery handed over |

### 3.4 Anaesthesia
| Field | Values | Req |
|---|---|---|
| Anaesthesia | None / Local infiltration / Peripheral nerve block / Sedation and analgesia | ✔ |
| Agent, concentration, volume | text | ✔ unless None |

General and spinal anaesthesia are not listed: they are not in the health-centre tariff (decision S4).

### 3.5 Operative note
| Field | Values | Req |
|---|---|---|
| Performed by | text (practitioner's name) | ✔ |
| Assistant | text | |
| Start / end time | HH:MM, end ≥ start | ✔ |
| Findings | text | |
| Procedure description | text | ✔ |
| Wound class | Clean / Clean-contaminated / Contaminated / Dirty | ✔ |
| Closure | Left open / Absorbable sutures / Non-absorbable sutures / Staples / Adhesive strips or dressing only | ✔ |
| Estimated blood loss (ml) | 0 – 5000 | |
| Specimen sent | Yes / No (+ what, required when Yes) | ✔ |
| Intra-operative complication | None / Yes (+ description, required when Yes) | ✔ |

### 3.6 Post-operative care & follow-up
| Field | Values | Req |
|---|---|---|
| Condition at end of procedure | Stable / Unstable | ✔ |
| Post-operative instructions | text | |
| Follow-up needed | Yes / No | ✔ |
| Follow-up for | Dressing / Suture removal / Drain removal / Wound review / Other | ✔ when Yes |
| Follow-up date | date ≥ visit date | ✔ when Yes |

### 3.7 Surgical history
Every earlier procedure of the patient (any date), read-only: date, procedure, status, anaesthesia, complication, follow-up.

## 4. Record life cycle

- **Draft** → every field saves on change (Saving / Saved / NOT saved + Retry), the house pattern.
- **Complete** (button) → server checks §3.2–§3.6 required fields and §3.3 rules; on success the record is **read-only**.
- **Reopen** (write roles) → needs a reason; who/when/why is kept on the row. Then editable again.
- **Remove** → only a draft; soft delete (`deleted = 1`), so nothing disappears from the database.
- A procedure record is created only for a patient **in the Surgery queue on that date** (host `clientts`, read only).
- Every write carries patient + date; the server refuses a procedure id that belongs to another patient.

## 5. Storage (migration `surgery` 001, prefix `sg_`, no FK into host tables)

- `sg_procedure` — one row per procedure: patient_id, visit_date, service_id (8), order_id / act_id (host ids, checked in the
  model), the §3.2/§3.4/§3.5/§3.6 fields, status (1 draft · 2 completed), completed/reopened/deleted audit columns.
- `sg_checklist` — (procedure_id, item_code) → response 1 yes · 2 no · 3 not applicable; FK to `sg_procedure` only.
- History: the existing `care_visit_history` (service 8 added to its allow-list). Not a second copy.

## 6. Decisions — pending sign-off

| # | Question | What was built |
|---|---|---|
| S1 | Separate page vs a profile block in `opd/opd-adult.php` | **Separate page `opd/surgery.php`** (Festus, 2 Nov 2026: "make it independent but look exactly as opd-adult") |
| S2 | Field list §3.2–§3.6 | Built as drafted; **clinical sign-off needed** (surgeon / titulaire) |
| S3 | Completion rules: consent = Yes and the † checklist items = Yes | Built as drafted; sign-off needed |
| S4 | Anaesthesia types limited to health-centre ones | Built as drafted |
| S5 | Who may write | doctor, nurse, midwife, admin, titulaire (same list as Mental Health); manager / accountant read only |
| S6 | Follow-up date also booked in the host `appointement` table? | **No** — stored on the record only (same rule as dental D7) |
| S7 | HMIS surgery section (`app/api/hmis/surgery.php` is a stub) | **Not built**; needs the HMIS indicator definitions |
| S8 | Printable operative note | **Not built**; the existing Fiche MUSA / Fiche du Patient buttons are kept |
| S9 | OPD Adults sends a child under 5 to PCIME. Surgery? | **The child stays in Surgery** (paediatric circumcision is a tariff act). Vitals save without blood pressure under 5, as PCIME and Nutrition do; the worklist and header say "IITT limits do not apply" |
