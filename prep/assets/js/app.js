/* PrEP Management - standalone module (Generic PrEP Form, Nov-2026 revision) */
const API = 'api/index.php';
const state = { records: [], clients: [], worklist: [] };
const today = () => new Date().toISOString().slice(0, 10);

async function api(route, opts) {
  const res = await fetch(`${API}?route=${route}`, opts);
  const j = await res.json().catch(() => null);
  if (!j || j.ok === false) throw new Error((j && j.error) || `HTTP ${res.status}`);
  return j;
}
function toast(msg, bad) {
  const t = document.getElementById('toast');
  t.textContent = msg; t.style.background = bad ? '#be123c' : '#0f172a'; t.style.display = 'block';
  setTimeout(() => { t.style.display = 'none'; }, 3500);
}
const esc = (v) => String(v ?? '').replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;');
const listText = (v) => Array.isArray(v) ? v.join(' | ') : (v ?? '');

/* ─────────────── Form field definitions (template order) ─────────────── */
const OPT = {
  entryPoint: ['1. ART services','2. VCT','3. ANC','4. PMTCT','5. OPD (For hospitals, OPD covers all departments)','6. Maternity','7. Family Planning','8. Youth Corners','9. Community health services','10. Other, specify'],
  marital: ['S - Single','M - Married','C - Coabiting','D - Divorced/Separated','W - Widow'],
  livesWith: ['1. Lives alone','2. Lives with parents/family members','3. Lives with roommates','4. Other, specify'],
  education: ['1. None','2. Primary','3. Secondary','4. University'],
  occupation: ['1. Unemployed','2. Permanent employee public/private sector','3. Business owner','4. Works in bars, restaurants, guest houses or hotels','5. Casual work','6. Student','7. Street vendor','8. Vocational work','9. Domestic worker','10. Driver','11. Other, specify'],
  visitPhase: ['Initiation','Follow up'],
  visitType: ['1. New enrollment/Initiation','2. Follow up','3. Lost to follow up tracing','4. Transfer In','5. Returned/retraced','6. Unscheduled/as needed visits','7. Discontinuation'],
  followupOption: ['1. Continuation','2. Switching','3. Bridging','4. Reinitiation','5. Discontinuation'],
  prepOption: ['1. Oral PrEP','2. CAB LA','3. LEN'],
  prepOptionFull: ['1. Oral PrEP (TDF+3TC)','2. CAB LA','3. LEN'],
  switchReason: ['1. Client choice','2. Known contraindication','3. Intolerable side effects','4. Adherence challenges','5. Other, specify'],
  bridgeReason: ['1. Unavailable for next dosing appointment','2. Client choice due to circumstance change','3. Temporary switch to prevent drug interaction','4. Contraindicated health condition','5. Other, specify'],
  codeE: ['1. Drug toxicity','2. Seroconversion','3. Client choice','4. Liver dysfunction','5. Discordant partner viral suppression','6. No longer at risk of HIV infection','7. Recent exposure/suspicion of acute HIV infection','8. TB treatment','9. Stock out/expiries','10. Renal impairment','11. Other, specify'],
  popGroups: ['FSW','MSM','SDC','AGYW','Index sexual partner','Other high risk, specify'],
  prevHiv: ['N - Negative','P - Positive','Inc - Inconclusive','UK - Unknown'],
  hivResult: ['N - Negative','P - Positive','Inc - Inconclusive'],
  yn: ['Y - Yes','N - No'],
  ynu: ['Y - Yes','N - No','UK - Unknown'],
  yndk: ['Y - Yes','N - No','DK - Do not know'],
  yn3: ['1. Yes','2. No','3. Do not know'],
  optNotOffered: ['1. Stock out','2. Other, specify'],
  codeF: ['1. Multiple sex partners','2. Sex with a person at high risk of HIV','3. Inconsistent condom use','4. Transactional sex','5. STI in last 6 months','6. Used PEP more than twice in last 6 months','7. Regular sex with person living with HIV','8. Pregnancy history for AGYW'],
  codeG: ['1. Vaginal pruritus','2. Unusual vaginal discharge','3. Increased vaginal discharge','4. Pain while urinating','5. Burning when passing urine','6. Genital itching','7. Genital ulcer','8. Anal discharge','9. Anal ulcer','10. Anal warts','11. Sore throat/difficulty swallowing','12. Vaginal itching','13. Vaginal irritation','14. Lower abdominal/pelvic pain','15. Urinary symptoms','16. None'],
  preg: ['P - Pregnant','NP - Not pregnant','N/A - Not applicable'],
  fpUse: ['Y - Yes','N - No','N/A - Not applicable'],
  fpMethod: ['1. Intra-Uterine Device (IUD)','2. Implants','3. Oral contraceptive pills','4. Injectable contraceptives','5. Sterilization','6. Permanent methods','7. Standard days method (SDM/beads)','8. Cervical fluids/secretions observation','9. Traditional methods','10. Lactational amenorrhea method (LAM)','11. Withdrawal','12. Other methods, specify'],
  lmpKnown: ['1. Known','2. Unknown'],
  pregComplaint: ['1. Severe vomiting (hyperemesis)','2. Diarrhea','3. Fatigue','4. Abdominal pain','5. Vaginal bleeding','6. Fever','7. Headache','8. Other, specify'],
  pregOutcome: ['1. Live birth','2. Stillbirth','3. Miscarriage (spontaneous abortion)','4. Ectopic pregnancy','5. Other, specify'],
  breast: ['1. Yes','2. No','3. Not applicable'],
  npResult: ['N - Negative','P - Positive','ND - Not done'],
  codeH: ['1. Carbamazepine','2. Oxcarbazepine','3. Phenobarbital','4. Phenytoin','5. Rifampin/rifampicin','6. Rifapentine','7. Rifabutin','8. Methadone'],
  codeI: ['M0','M1','M3','M5','M6','M7','M9','M12','M18','M24','Reinitiation, specify'],
  otherInit: ['1. FP','2. Condoms provision','3. PEP','4. Referral to HIV treatment','5. Referral for HBV management','6. Referral for mental health','7. Other, specify'],
  codeJ: ['1. Good','2. Poor'],
  codeK: ['1. Forgot','2. Out of pills/lost','3. Separated from HIV-positive partner','4. No perceived risk','5. Side effects','6. Sick','7. Stigma','8. Pill burden','9. Shared with others','10. Relocated','11. Travelled','12. Stock out','13. Provider absent','14. Other, specify'],
  codeL: ['1. Injection-site pain','2. Injection-site swelling','3. Headache','4. Nausea','5. Diarrhea','6. Fever','7. Tiredness','8. Depression','9. Hypersensitivity reaction','10. Injection-site infection','11. Liver dysfunction','12. Vomiting','13. Flatulence','14. Abdominal pain','15. Dizziness','16. Fatigue','17. Itchy skin','18. Other, specify'],
  codeM: ['1. FP','2. Condoms provision','3. PEP','4. Referral to HIV treatment','5. Referral for HBV management','6. Referral for mental health','7. Sexual and reproductive health services','8. Other, specify'],
  codeN: ['1. Active','2. Stopped','3. Lost to follow up','4. Transferred out, specify','5. Died','6. Seroconversion','7. Refused'],
  injectionSite: ['1. Abdomen','2. Thigh'],
  discExposure: ['Y - Yes','N - No','Unsure','Prefers not to disclose'],
  discRisk: [
    '1. Sexual intercourse with multiple partners',
    '2. Sexual intercourse with a partner whose behaviours may increase HIV exposure risk',
    '3. Inconsistent condom use',
    '4. Exchange of sex for money, favours, goods or services',
    '5. History of a sexually transmitted infection in the past 6 months',
    '6. More than two courses of PEP in the past 6 months',
    '7. Regular sexual intercourse with a partner living with HIV whose viral load is detectable or unknown',
    '8. History of pregnancy among adolescent girls and young women (AGYW)'
  ],
  discRestart: ['Y - Yes','N - No','Undecided'],
  discOralAdherence: ['1. Good: 0-3 missed doses','2. Poor: 4 or more missed doses'],
  discStatus: [
    '1. Continuing discontinuation follow-up',
    '2. Completed the required post-discontinuation follow-up',
    '3. Restarted or switched PrEP, link to ART services',
    '4. Confirmed HIV diagnosis; exited to HIV care',
    '5. Transferred follow-up to another facility',
    '6. Declined further follow-up',
    '7. Lost to follow-up (per programme definition)',
    '8. Died'
  ],
  sex: ['M','F'],
  died: ['Non / No','Oui / Yes'],
  ageGroup: ['< 15 ans / < 15 years (pédiatrie / pediatric)','15–17 ans / 15–17 years (adolescent)','18–24 ans / 18–24 years (jeune adulte / young adult)','25–49 ans / 25–49 years (adulte / adult)','≥ 50 ans / ≥ 50 years'],
  eligCategory: ['TS – FSW – Female Sex Worker','HSH – MSM – Men who have Sex with Men','Couple sérodiscordant / Discordant couple','AGYW – Adolescent girl at high risk','PWID – People Who Inject Drugs','Client d\'une TS / Client of FSW','Partenaire à risque élevé / Partner of high-risk individual','IST récente / Recent STI diagnosis','Détenu / Incarcerated person','Autre / Other'],
  hivConfirmed: ['Oui – Testé négatif ce jour / Yes – Tested HIV-negative today','Non – Test en attente / No – Pending test result','Refus de test / Refused HIV testing'],
  noAcute: ['Confirmé – Aucun signe / Confirmed – No signs','Signes présents – Ne pas initier / Signs present – Do NOT initiate PrEP'],
  renalOk: ['Adéquate (CrCl ≥ 60) / Adequate','Réduite (CrCl 30–59) – évaluer risque/bénéfice / Reduced','Insuffisante (CrCl < 30) – Contre-indication / Insufficient','Non mesuré / Not measured'],
  consent: ['Oui – Signé / Yes – Signed','Oui – Verbal / Yes – Verbal consent','Non – Refusé / No – Refused','En attente / Pending'],
  willing: ['Oui – Enthousiaste / Yes – Enthusiastic','Oui – Hésitant(e) / Yes – Hesitant','Non / No'],
  rapidTestName: ['Determine HIV 1/2','First Response HIV 1-2.0','SD BIOLINE HIV 1/2','Stat-Pak HIV 1/2+O','Autre / Other'],
  rapidResult: ['Négatif / Negative','Positif / Positive','Invalide / Invalid','En attente / Pending','Non fait / Not done'],
  finalHiv: ['Négatif – Éligible PrEP / NEGATIVE – PrEP eligible','Positif – Référer TAR / POSITIVE – Refer to ART','Indéterminé / Indeterminate','En attente / Pending'],
  pregTest: ['Non applicable / Not applicable (male)','Négatif / Negative','Positif / Positive – discuter risque/bénéfice','Refus / Refused','Non fait / Not done'],
  hbsAg: ['Négatif / Negative','Positif / Positive – Référer (ineligible)','Non fait / Not done'],
  hbvVax: ['Vacciné / Vaccinated','Non vacciné – proposer vaccination / Not vaccinated – offer','Inconnu / Unknown'],
  stiTest: ['Négatif / Negative','Positif / Positive – traiter','Syndromique effectué / Syndromic treatment','Non fait / Not done'],
  labNorm: ['Normal / Normal','Anormal / Abnormal – préciser dans notes','Non fait / Not done'],
  prepStatus: ['Candidat éligible / Eligible candidate','Prépare initiation / Preparing initiation','Initié / Initiated','En suivi / On follow-up','Suspendu / Suspended','Arrêté / Discontinued','Transféré / Transferred'],
  regimen: ['TDF + 3TC (300/300) 1/jour','TDF + FTC (300/200) 1/jour','TDF seul / TDF alone','CAB LA (600mg IM / 8 semaines)','LEN (927mg SC / 6 mois)','Autre / Other'],
  dispDays: ['28 jours / 28 days (initiation)','30 jours / 30 days','Autre / Other'],
  adhCounsel: ['Oui – Complet / Yes – Complete','Partiel / Partial','Non / No'],
  adhStrategy: ['Rappel téléphonique / Phone reminder','Partenaire de traitement / Treatment buddy','Heure fixe quotidienne / Fixed daily time','Pilulier / Pill box','Application mobile / Mobile app','Autre / Other'],
  followupPeriod: ['J28–J30 (1er suivi)','Mois 3 (T3)','Mois 6 (T6)','Trimestriel / Quarterly','Semestriel / Semiannual','PRN / As needed'],
  repeatHiv: ['Négatif / Negative','Positif – Arrêter PrEP, référer TAR / Positive – Stop PrEP, refer ART','Indéterminé / Indeterminate','En attente / Pending','Non fait / Not done'],
  adhLevel: ['Excellent (≥ 95%)','Bon (80–94%) / Good','Suboptimal (50–79%)','Faible (< 50%) / Poor'],
  missedReason: ['Oubli / Forgot','Effets secondaires / Side effects','Voyage / Travel','Rupture de stock / Stock out','Pas à risque perçu / No perceived risk','Autre / Other'],
  renalDue: ['Oui – Effectué ce jour / Yes – Done today','Non – Pas encore dû / No – Not yet due','Reporté / Deferred'],
  renalTrend: ['Stable / Stable','Amélioration / Improved','Détérioration – surveiller / Declining – monitor'],
  pregNow: ['Non applicable / N/A','Oui / Yes','Non / No','Inconnu / Unknown'],
  seReported: ['Aucun / None','Légers – Gérés / Mild – Managed','Modérés – Surveiller / Moderate – Monitor','Graves – Arrêter PrEP / Severe – Stop PrEP'],
  unschedReason: ['1. Suspected side effect or injection-site reaction','2. New illness or symptoms','3. Possible HIV exposure','4. Missed doses or injection appointment','5. Lost or insufficient medicines','6. Counselling or questions about PrEP','7. Other, specify'],
  unschedMgmt: ['1. Counselling or reassurance','2. Symptomatic treatment','3. Investigations ordered','4. Medicines supplied','5. PrEP plan reviewed or changed','6. Referral or urgent care','7. Suspected adverse reaction reported','8. Other, specify'],
};

/* Lab exam catalogs for the Laboratory tab (exam request table) */
const LAB_EXAMS = {
  eligExams: [
    'HIV rapid test (T1/T2 + confirmatory)',
    'Serum creatinine / Creatinine clearance',
    'HBsAg (Hepatitis B)',
    'Hepatitis C (CAB LA only)',
    'Pregnancy test',
    'Syphilis (VDRL/RPR)',
    'Gonorrhea screening',
    'Chlamydia screening'
  ],
  followupExams: [
    'HIV test (every 3 months)',
    'Serum creatinine / CrCl (every 6–12 months)',
    'STI screening (syphilis/gonorrhea/chlamydia)',
    'Pregnancy test (if suspected)',
    'ALT / Liver function (if HBV positive)',
    'Other, specify'
  ]
};
const LAB_RESULT_OPTS = ['', 'Requested', 'Done – Negative', 'Done – Positive', 'Done – Normal', 'Done – Abnormal', 'Pending', 'Not done'];

const SECTIONS = [
  { tab: 'general', title: 'General details', fields: [
    ['prepRegistrationDate','Registration date / Date d’enregistrement','date'],
    ['prepEntryPoint','Entry point (Code A) / Point d’entrée','select','entryPoint'],
    ['prepClientName','Names (first and last) / Noms et prénoms'],
    ['prepUic','Unique Identification Code (UIC)'],
    ['prepResidenceProvince','Residence: Province','text'],
    ['prepResidenceDistrict','Residence: District'],
    ['prepResidenceSector','Residence: Sector'],
    ['prepResidenceCell','Residence: Cell'],
    ['prepResidenceVillage','Residence: Village'],
    ['prepPhonePrimary','Phone #1 / Téléphone #1'],
    ['prepPhoneSecondary','Phone #2 / Téléphone #2'],
    ['prepDateOfBirth','Date of birth / Date de naissance','date'],
    ['prepAge','Age (auto-generated) / Âge (auto-généré)','number'],
    ['prepSex','Sex / Sexe','select','sex'],
    ['prepMaritalStatus','Marital status / État civil','select','marital'],
    ['prepLivesWith','Lives with (Code B) / Vit avec','select','livesWith'],
    ['prepEducationLevel','Education level / Niveau d’éducation','select','education'],
    ['prepOccupationCategory','Occupation (Code C) / Profession','select','occupation'],
    ['prepGeneralComment','Comment / Observation','textarea'],
  ]},
  { tab: 'visitdet', title: 'Visit details', fields: [
    ['prepVisitPhase','Initiation or follow up / Phase','select','visitPhase'],
    ['prepVisitDate','Visit date / Date de visite','date'],
    ['prepVisitType','Visit type / Type de visite','select','visitType'],
    ['prepFollowupOption','If follow up: option / Option de suivi','select','followupOption'],
    ['prepCurrentOption','Current option (Code D) / Option actuelle','select','prepOption'],
    ['prepNewOption','New option (Code D) / Nouvelle option','select','prepOption'],
    ['prepSwitchReason','Reason for switching / Raison changement','select','switchReason'],
    ['prepBridgingReason','Reason for bridging / Raison relais','select','bridgeReason'],
    ['prepBridgingPeriodDays','Bridging period (days) / Durée (jours)','number'],
    ['prepDiscontinuationReason','Discontinuation (Code E) / Arrêt','select','codeE'],
    ['prepPopulationGroups','Population group / Groupe','select','popGroups'],
    ['prepMissedAppointments','Missed appointments so far / Nb RV manqués','number'],
    ['prepUnschedReason','Reason for the unscheduled visit / Raison visite imprévue','select','unschedReason'],
    ['prepUnschedClinical','Clinical assessment / Évaluation clinique','textarea'],
    ['prepUnschedManagement','Management / action taken / Prise en charge','multiselect','unschedMgmt'],
  ]},
  { tab: 'elig', title: 'Eligibility screening', fields: [
    ['prepBaselineWeight','Baseline weight (kg) / Poids initial','number'],
    ['prepCurrentWeight','Current weight (kg) / Poids actuel','number'],
    ['prepCurrentAge','Current age (yrs) / Âge actuel','number'],
    ['prepPreviousHivResult','Previous HIV result / Résultat VIH précédent','select','prevHiv'],
    ['prepPreviousHivTestDate','Previous HIV test date / Date du test précédent','date'],
    ['prepHivTestResult','HIV test result today / Résultat VIH du jour','select','hivResult'],
    ['prepInsuranceEligible','Insurance eligibility / Éligible assurance','select','yn'],
    ['prepSexualIntercourse6Months','Intercourse past 6 months / Rapports <6 mois','select','ynu'],
    ['prepHighRiskSexualBehaviours','High-risk behaviours (Code F) / Comportements risque','multiselect','codeF'],
    ['prepInjectionMaterialSharing','Shared injection material / Partage injection','select','yn'],
    ['prepStiSymptomsScreening','STI symptoms (Code G) / Symptômes IST','multiselect','codeG'],
    ['prepRecentHivExposure','Condomless <72h with PLHIV / Exposition <72h','select','yn3'],
    ['prepAcuteHivSymptoms','Acute HIV symptoms / Infection aiguë VIH','select','yn3'],
    ['prepOnRequest','PrEP on request / Sur demande','select','yn'],
    ['prepChronicDisease','Chronic disease / Maladie chronique','select','yndk'],
    ['prepChronicDiseaseList','Chronic disease(s) - ICD-11 search','chronicsearch'],
    ['prepPregnancyStatus','Pregnancy status / Grossesse','select','preg'],
    ['prepModernFpUse','Modern FP use / PF moderne','select','fpUse'],
    ['prepFpMethod','FP method / Méthode PF','select','fpMethod'],
    ['prepBreastfeeding','Breastfeeding / Allaitement','select','breast'],
    /* Pregnancy, contraception and breastfeeding - Generic PrEP Form block */
    ['prepLmpKnown','Last menstrual period known? / DDR connue','select','lmpKnown'],
    ['prepLmpDate','Date of last menstrual period (LMP) / DDR','date'],
    ['prepLenGestationWeeks','Weeks of gestation at first LEN dose / Semaines','number'],
    ['prepAncEnrolled','Pregnant client enrolled in ANC? / Suivi CPN','select','yn'],
    ['prepPregnancyComplaint','Any pregnancy complaint reported? / Plainte grossesse','select','yn'],
    ['prepPregnancyComplaints','Pregnancy complaints / Plaintes','multiselect','pregComplaint'],
    ['prepPregnancyOutcome','Outcome of the pregnancy / Issue de la grossesse','select','pregOutcome'],
    ['prepInfantDob','Date of birth of breastfed infant / Naissance nourrisson','date'],
    ['prepInfantAgeMonths','Child age (months, auto) / Âge enfant (mois)','number'],
    ['prepInfantComplaint','Any breastfed child complaint reported? / Plainte enfant','select','yn'],
    ['prepInfantComplaintNote','Child complaint - specify / Précisez'],
    ['prepBfMotherComplaint','Any breastfeeding mother complaint? / Plainte mère','select','yn'],
    ['prepBfMotherComplaintNote','Mother complaint - specify / Précisez'],
    ['prepEligLabs','Latest lab results - feeds option eligibility / Résultats labo','labpanel'],
    ['prepBaselineCriteria','Baseline criteria fulfilling PrEP option / Critères de base','text'],
    ['prepSelectedOption','Selected PrEP option (Code D) / Option retenue','select','prepOptionFull'],
    ['prepOptionAvailable','PrEP option available in facility? / Option disponible','select','yn'],
    ['prepOptionNotOffered','Reason PrEP option not offered / Raison non offerte','select','optNotOffered'],
    ['prepInjectionSite','Injection site (LEN only) / Site d’injection','select','injectionSite'],
    ['prepWillingness','Willingness to take PrEP / Volonté','select','yn'],
  ]},
  { tab: 'follow', title: 'Initiation, Follow-up & outcome', fields: [
    ['prepInitiationDate','Date of PrEP initiation / Date initiation','date'],
    ['prepVisitNumber','Visit number (Code I) / N° visite','select','codeI'],
    /* commented - duplicate of Other services (Code M): ['prepOtherServicesInitiation','Other services (initiation) / Autres services','multiselect','otherInit'], */
    ['prepAdherence','Adherence (Code J) / Observance','select','codeJ'],
    ['prepNonAdherenceReasons','Non-adherence reasons (Code K)','multiselect','codeK'],
    ['prepAdverseEvents','Side effects (Code L) / Effets indésirables','multiselect','codeL'],
    ['prepEligibilityStatus','Still eligible for PrEP? / Toujours éligible','select','yn'],
    /* commented - duplicate of Next visit date VD: ['nextAppointmentDate','Next appointment RV / Prochain RV','date'], */
    ['prepNextVisitDate','Next visit date VD / Prochaine visite','date'],
    ['prepMonthNumber','Month number (Code I) / N° mois','select','codeI'],
    ['prepIneligibilityReason','Ineligibility reason (Code E) / Raison','select','codeE'],
    ['prepNewRegimen','New regimen if changed / Nouveau schéma'],
    ['prepOtherServicesFollowup','Other services (Code M) / Autres services','multiselect','codeM'],
    ['prepClientOutcome','Client outcome (Code N) / Issue client','select','codeN'],
    ['prepPrescribeBtn','Prescription / Ordonnance','rxbutton'],
    ['prepVisitComment','Comment / Observation','textarea'],
  ]},
  { tab: 'discontinuation', title: 'PrEP discontinuation follow-up / Suivi après arrêt de la PrEP', fields: [
    ['prepDiscOption','PrEP option discontinued / Option arrêtée','select','prepOption'],
    ['prepDiscLastDoseDate','Date of last PrEP dose / Date de la dernière dose','date'],
    ['prepDiscExposure','1. Possible HIV exposure since discontinuing? / Exposition possible au VIH','select','discExposure'],
    ['prepDiscExposureDate','Most recent exposure date / Date de l’exposition récente','date'],
    ['prepDiscRisk','2. HIV exposure risk factors / Facteurs de risque','multiselect','discRisk'],
    ['prepDiscHivResult','3. Current HIV test result / Résultat VIH actuel','select','hivResult'],
    ['prepDiscHivTestDate','HIV test date / Date du test VIH','date'],
    ['prepDiscRestart','4. Restart PrEP or discuss another option? / Reprendre la PrEP','select','discRestart'],
    ['prepDiscPreferredOption','Preferred option / Option préférée','select','prepOptionFull'],
    ['prepDiscOnOral','5. Currently taking oral PrEP (CAB-LA/LEN) / Sous PrEP orale','select','yn'],
    ['prepDiscOralAdherence','6. Oral PrEP adherence (past month) / Observance','select','discOralAdherence'],
    ['prepDiscStatus','8. Discontinuation follow-up status / Statut du suivi','select','discStatus'],
    ['prepDiscNextAppt','8. Next appointment date / Prochain RV','date'],
  ]},
];
/* Conditional sub-fields hidden until their parent answer requires them */
const FIELD_WRAP_ID = {
  prepInjectionSite: 'lenSiteWrap',
  prepLmpKnown: 'lmpKnownWrap',
  prepLmpDate: 'lmpDateWrap',
  prepLenGestationWeeks: 'pregLenWkWrap',
  prepAncEnrolled: 'pregAncWrap',
  prepPregnancyComplaint: 'pregComplWrap',
  prepPregnancyComplaints: 'pregComplListWrap',
  prepPregnancyOutcome: 'pregOutcomeWrap',
  prepInfantDob: 'bfInfantDobWrap',
  prepInfantAgeMonths: 'bfInfantAgeWrap',
  prepInfantComplaint: 'bfChildComplWrap',
  prepInfantComplaintNote: 'bfChildNoteWrap',
  prepBfMotherComplaint: 'bfMomComplWrap',
  prepBfMotherComplaintNote: 'bfMomNoteWrap',
  prepDiscExposureDate: 'discExpDateWrap',
  prepDiscPreferredOption: 'discPrefOptWrap',
  prepDiscOnOral: 'discOnOralWrap',
  prepDiscOralAdherence: 'discAdhWrap',
};

/* Register columns = template Sheet 2 order (same as hivcare Registers page) */
const REG_COLS = [
  ['Visit Date / Date visite', r => r.data?.prepVisitDate || r.recordDate],
  ['Client Name / Patient', r => r.data?.prepClientName || r.clientName || r.patientName],
  ['UIC', r => r.data?.prepUic],
  ['Visit Type / Type visite', r => r.data?.prepVisitType],
  ['Follow-up Option', r => r.data?.prepFollowupOption],
  ['Current Option (D)', r => r.data?.prepCurrentOption],
  ['New Option (D)', r => r.data?.prepNewOption],
  ['Switch Reason', r => r.data?.prepSwitchReason],
  ['Bridging Reason', r => r.data?.prepBridgingReason],
  ['Bridging Days', r => r.data?.prepBridgingPeriodDays],
  ['Discontinuation (E)', r => r.data?.prepDiscontinuationReason],
  ['Population Group', r => listText(r.data?.prepPopulationGroups)],
  ['Age', r => r.data?.prepCurrentAge],
  ['Weight (kg)', r => r.data?.prepCurrentWeight],
  ['Previous HIV (date)', r => [r.data?.prepPreviousHivResult, r.data?.prepPreviousHivTestDate].filter(Boolean).join(' ')],
  ['HIV Result', r => r.data?.prepHivTestResult],
  ['Intercourse <6m', r => r.data?.prepSexualIntercourse6Months],
  ['High-Risk (F)', r => listText(r.data?.prepHighRiskSexualBehaviours)],
  ['Injection Sharing', r => r.data?.prepInjectionMaterialSharing],
  ['STI Symptoms (G)', r => listText(r.data?.prepStiSymptomsScreening)],
  ['Condomless <72h', r => r.data?.prepRecentHivExposure],
  ['Acute Symptoms', r => r.data?.prepAcuteHivSymptoms],
  ['On Request', r => r.data?.prepOnRequest],
  ['Chronic Disease', r => r.data?.prepChronicDisease],
  ['Pregnancy', r => r.data?.prepPregnancyStatus],
  ['Modern FP', r => r.data?.prepModernFpUse],
  ['FP Method', r => r.data?.prepFpMethod],
  ['Breastfeeding', r => r.data?.prepBreastfeeding],
  ['Selected Option (D)', r => r.data?.prepSelectedOption],
  ['Willingness', r => r.data?.prepWillingness],
  ['Renal Dysfunction', r => r.data?.prepOralRenalDysfunction],
  ['Creatinine Cl.', r => r.data?.prepCreatinineClearance ? `${r.data.prepCreatinineClearance} mL/min${r.data.prepCreatinineClearanceDate ? ' (' + r.data.prepCreatinineClearanceDate + ')' : ''}` : ''],
  ['Hep B', r => r.data?.prepOralHepatitisB],
  ['Liver Dysfunction', r => r.data?.prepCabLiverDysfunction],
  ['Jaundice', r => r.data?.prepCabJaundice],
  ['Hep B (CAB)', r => r.data?.prepCabHepatitisB],
  ['Hep C (CAB)', r => r.data?.prepCabHepatitisC],
  ['Buttock Implants', r => r.data?.prepCabButtockImplants],
  ['CAB Hypersens.', r => r.data?.prepCabHypersensitivity],
  ['LEN Hypersens.', r => r.data?.prepLenHypersensitivity],
  ['LEN Contra Meds (H)', r => listText(r.data?.prepLenContraindicatedMedicines)],
  ['DVR Hypersens.', r => r.data?.prepDvrHypersensitivity],
  ['Intravaginal Device', r => r.data?.prepIntraVaginalDevice],
  ['Vaginal Trauma', r => r.data?.prepDvrVaginalTrauma],
  ['Initiation Date', r => r.data?.prepInitiationDate],
  ['Visit Number (I)', r => r.data?.prepVisitNumber],
  ['Other Services (init)', r => listText(r.data?.prepOtherServicesInitiation)],
  ['Adherence (J)', r => r.data?.prepAdherence],
  ['Non-Adherence (K)', r => listText(r.data?.prepNonAdherenceReasons)],
  ['Side Effects (L)', r => listText(r.data?.prepAdverseEvents)],
  ['Still Eligible', r => r.data?.prepEligibilityStatus],
  ['Next RV/VD/Mn', r => [r.data?.nextAppointmentDate, r.data?.prepNextVisitDate, r.data?.prepMonthNumber].filter(Boolean).join(' / ')],
  ['Ineligibility (E)', r => r.data?.prepIneligibilityReason],
  ['New Regimen', r => r.data?.prepNewRegimen],
  ['Other Services (M)', r => listText(r.data?.prepOtherServicesFollowup)],
  ['Client Outcome (N)', r => r.data?.prepClientOutcome],
  ['Comment', r => r.data?.prepVisitComment],
];

const SHEET1_COLS = [
  ['Registration date', r => r.data?.prepRegistrationDate],
  ['Registration number', r => r.data?.prepRegistrationNumber],
  ['Monthly serial number', r => r.data?.prepMonthlySerialNumber],
  ['Entry point (Code A)', r => r.data?.prepEntryPoint],
  ['Names (first and last name)', r => r.data?.prepClientName || r.clientName || r.patientName],
  ['Unique Identification Code (UIC)', r => r.data?.prepUic],
  ['Residence - Province', r => r.data?.prepResidenceProvince],
  ['Residence - District', r => r.data?.prepResidenceDistrict],
  ['Residence - Sector', r => r.data?.prepResidenceSector],
  ['Residence - Cell', r => r.data?.prepResidenceCell],
  ['Residence - Village', r => r.data?.prepResidenceVillage],
  ['Phone #1', r => r.data?.prepPhonePrimary],
  ['Phone #2', r => r.data?.prepPhoneSecondary],
  ['Date of birth and age', r => { const dob = r.data?.prepDateOfBirth || r.clientDob || ''; const age = r.data?.prepCurrentAge || ''; return dob ? dob + (age ? ` (${age})` : '') : age; }],
  ['Sex', r => r.data?.prepSex || r.clientSex],
  ['Marital status', r => r.data?.prepMaritalStatus],
  ['Who s/he lives with (Code B)', r => r.data?.prepLivesWith],
  ['Education level', r => r.data?.prepEducationLevel],
  ['Occupation categories (Code C)', r => r.data?.prepOccupationCategory],
  ['Baseline weight in Kg', r => r.data?.prepBaselineWeight],
  ['Comment', r => r.data?.prepGeneralComment],
];

/* ─────────────── Navigation ─────────────── */
const PAGE_TITLES = { dashboard: 'Dashboard', worklist: 'Worklist', clients: 'Clients', visit: 'PrEP Visit', register: 'Register', appointments: 'Appointments', labreport: 'Lab Report', pharmacy: 'Pharmacy', reports: 'Reports', admin: 'Admin' };
function showPage(page) {
  document.querySelectorAll('.page').forEach(p => p.classList.add('hidden'));
  document.getElementById('page-' + page).classList.remove('hidden');
  document.querySelectorAll('.nav-item').forEach(n => n.classList.toggle('active', n.dataset.page === page));
  document.getElementById('crumbPage').textContent = PAGE_TITLES[page] || page;
  const heroStats = document.getElementById('prepOutcomeStats');
  if (heroStats) heroStats.hidden = page !== 'clients';
  if (page === 'dashboard') loadStats();
  if (page === 'worklist') loadWorklist();
  if (page === 'clients') loadClients();
  if (page === 'register') renderRegister();
  if (page === 'appointments') renderAppointments();
  if (page === 'labreport') loadLabReport();
  if (page === 'pharmacy') loadPharm();
  if (page === 'reports') renderReport();
  if (page === 'admin') loadAdmin();
}
document.querySelectorAll('.nav-item').forEach(n => n.addEventListener('click', () => showPage(n.dataset.page)));

/* ─────────────── Data loading ─────────────── */
async function loadRecords() {
  try { const j = await api('records'); state.records = j.records || []; } catch (e) { toast(e.message, true); }
}
async function loadStats() {
  try {
    const j = await api('stats');
    const s = j.stats;
    document.getElementById('statGrid').innerHTML = [
      ['PrEP Clients', s.totalClients, 'unique clients registered'],
      ['Total Visits', s.totalVisits, 'initiation + follow-up'],
      ['Visits This Month', s.monthVisits, new Date().toLocaleString('en', { month: 'long', year: 'numeric' })],
      ['Initiations', s.clientsInitiated ?? s.initiations, 'clients started on PrEP'],
      ['Follow-ups', s.followups, 'continuation visits'],
      ['Upcoming RVs', s.upcomingAppointments, 'scheduled appointments'],
      ['Refused', s.clientsRefused ?? 0, 'clients who refused PrEP'],   /* 12 Dec 2026: latest outcome = Refused */
    ].map(([l, v, sub]) => `<div class="stat-card"><span>${l}</span><b>${v}</b><small>${sub}</small></div>`).join('');
    renderCharts(s);
  } catch (e) { toast(e.message, true); }
}
function wlToday() { document.getElementById('wlDate').value = today(); loadWorklist(); }
async function loadWorklist() {
  const date = document.getElementById('wlDate').value || today();
  try {
    const j = await api('worklist&date=' + date);
    state.worklist = j.worklist || [];
    const s = j.stats || {};
    document.getElementById('wlTotal').textContent = s.total ?? 0;
    document.getElementById('wlWaiting').textContent = s.waiting ?? 0;
    document.getElementById('wlServed').textContent = s.served ?? 0;
    document.getElementById('wlExpected').textContent = s.expected ?? 0;
    renderWorklist();
  } catch (e) { toast(e.message, true); }
}
function renderWorklist() {
  const q = (document.getElementById('wlSearch').value || '').toLowerCase();
  const st = document.getElementById('wlStatus').value;
  const list = (state.worklist || []).filter(r => {
    if (st && r.status !== st) return false;
    if (q && !(r.client_name + ' ' + r.phone + ' ' + r.nida + ' ' + r.client_id + ' ' + (r.uic || '')).toLowerCase().includes(q)) return false;
    return true;
  });
  const t = document.getElementById('worklistTable');
  if (!list.length) { t.innerHTML = '<tbody><tr><td class="empty-state">No clients on the worklist for this day.</td></tr></tbody>'; return; }
  const chipStyle = { Waiting: 'background:#fff7ed;color:#c2410c', 'In lab': 'background:#eff6ff;color:#1d4ed8', 'In service': 'background:#f0fdf4;color:#15803d', Served: '', Expected: '' };
  t.innerHTML = `<thead><tr><th>#</th><th>Client</th><th>Gender</th><th>DOB</th><th>Phone</th><th>Service</th><th>Arrived</th><th>Status</th><th></th></tr></thead><tbody>` +
    list.map((r, i) => `<tr><td>${i + 1}</td><td><b>${esc(r.client_name || ('#' + r.client_id))}</b></td><td>${esc({ '1': 'Male', '2': 'Female', M: 'Male', F: 'Female' }[String(r.gender)] ?? r.gender)}</td><td>${esc(r.dob || (r.age ? r.age + ' yrs' : ''))}</td><td>${esc(r.phone)}</td><td>${esc(r.service)}</td><td>${esc(r.time)}</td>
      <td><span class="outcome-chip${r.status === 'Expected' ? ' off' : ''}"${chipStyle[r.status] ? ` style="${chipStyle[r.status]}"` : ''}>${esc(r.status)}</span></td>
      <td>${r.status === 'Served' ? '' : `<button class="btn btn-primary" onclick='startWorklistVisit(${JSON.stringify({ ticket: r.ticket_id || null, client: r.client_id || null, name: r.client_name || "", sex: r.gender || "", dob: r.dob || "", phone: r.phone || "", nida: r.nida || "", uic: r.uic || "" }).replaceAll("'", "\\u0027")})'>Start PrEP visit</button>`}</td></tr>`).join('') + '</tbody>';
}
function startWorklistVisit(r) {
  const ticketId = r.ticket || null;
  const clientId = r.client || null;
  const name = r.name || '';
  document.querySelector('[data-page="visit"]').click();
  document.getElementById('editBanner').textContent = `Serving: ${name}${ticketId ? ' (ticket #' + ticketId + ')' : ''}`;
  window._serveTicket = ticketId;
  // Resolve to a full client row so Part 1 is populated like a searched client
  let found = clientId ? state.clients.find(x => String(x.medisoftId) === String(clientId)) : null;
  if (!found && r.uic) { found = state.clients.find(x => x.uic === r.uic || x.upid === r.uic); }
  if (!found && name) { found = state.clients.find(x => x.name === name); }
  if (found) { pickVisitClient(found.key); return; }
  const key = clientId ? 'MS-' + clientId : (r.uic || name);
  if (key) {
    state.clients.push({ key, uic: r.uic || r.nida || key, name, sex: (r.sex || '').slice(0, 1).toUpperCase(), dob: r.dob || '', phone: r.phone || '',
      medisoftId: clientId || '', nida: r.nida || '' });
    pickVisitClient(key);
  } else if (name) {
    const el = document.querySelector('#formSections [data-k="prepClientName"]');
    if (el && !el.value) el.value = name;
  }
}
async function loadClients() {
  try {
    const j = await api('clients'); state.clients = j.clients || [];
    renderClients();
  } catch (e) { toast(e.message, true); }
}
/* 13 Dec 2026: period filter of the PrEP clients list (This month / Last month / From - To) */
function ymd(d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
function clientPeriodChanged() {
  const p = document.getElementById('clientPeriod').value, now = new Date();
  const from = document.getElementById('clientFrom'), to = document.getElementById('clientTo');
  if (p === 'this') { from.value = ymd(new Date(now.getFullYear(), now.getMonth(), 1)); to.value = ymd(new Date(now.getFullYear(), now.getMonth() + 1, 0)); }
  else if (p === 'last') { from.value = ymd(new Date(now.getFullYear(), now.getMonth() - 1, 1)); to.value = ymd(new Date(now.getFullYear(), now.getMonth(), 0)); }
  else if (p === 'all') { from.value = ''; to.value = ''; }
  renderClients();
}
function clientDatesTyped() {
  document.getElementById('clientPeriod').value = (document.getElementById('clientFrom').value || document.getElementById('clientTo').value) ? 'custom' : 'all';
  renderClients();
}
function filteredClients() {
  const q = (document.getElementById('clientSearch')?.value || '').toLowerCase();
  const from = document.getElementById('clientFrom')?.value || '', to = document.getElementById('clientTo')?.value || '';
  const basis = document.getElementById('clientDateBasis')?.value || 'registered';
  return state.clients.filter(c => {
    if (q && !(c.name + ' ' + c.uic + ' ' + c.phone + ' ' + c.key).toLowerCase().includes(q)) return false;
    if (from || to) {
      const d = String((basis === 'lastVisit' ? c.lastVisit : c.registrationDate) || '').slice(0, 10);
      if (!d) return false;
      if (from && d < from) return false;
      if (to && d > to) return false;
    }
    return true;
  });
}
/* 13 Dec 2026: outcome counts in the blue banner, for the clients shown (period + search) - one chip per
   client outcome of the PrEP register (Code N: Active, Stopped, Lost to follow up, Transferred out, Died,
   Seroconversion, Refused), every one shown even at 0; an outcome outside that list gets its own chip, and
   clients without an outcome yet are counted too. */
function renderOutcomeStats(list) {
  const box = document.getElementById('prepOutcomeStats');
  if (!box) return;
  const strip = (o) => String(o || '').replace(/^\s*\d+\.\s*/, '').replace(/,\s*specify$/i, '').trim();
  const codes = (OPT.codeN || []).map(strip);
  const counts = new Map(codes.map(c => [c, 0]));
  let none = 0;
  list.forEach(c => {
    const lbl = strip(c.outcome);
    if (!lbl) { none++; return; }
    const known = codes.find(k => k.toLowerCase() === lbl.toLowerCase());
    const key = known || lbl;
    counts.set(key, (counts.get(key) || 0) + 1);
  });
  const tone = (k) => /active/i.test(k) ? 'hs-active' : /refus/i.test(k) ? 'hs-refused' : /died|serocon/i.test(k) ? 'hs-danger' : 'hs-other';
  const p = document.getElementById('clientPeriod')?.value || 'all';
  const f = document.getElementById('clientFrom')?.value || '', t = document.getElementById('clientTo')?.value || '';
  const period = p === 'this' ? 'This month' : p === 'last' ? 'Last month' : (f || t) ? `${f || '…'} → ${t || '…'}` : 'All dates';
  box.innerHTML =
    `<span class="hs-period">${esc(period)}</span>` +
    `<span class="hs-chip hs-total"><b>${list.length}</b> Clients</span>` +
    [...counts.entries()].map(([k, v]) => `<span class="hs-chip ${tone(k)}${v ? '' : ' hs-zero'}"><b>${v}</b> ${esc(k)}</span>`).join('') +
    (none ? `<span class="hs-chip hs-none" title="No outcome recorded yet"><b>${none}</b> No outcome</span>` : '');
  box.hidden = document.getElementById('page-clients')?.classList.contains('hidden') ?? false;
}
function renderClients() {
  const list = filteredClients();
  renderOutcomeStats(list);
  const cnt = document.getElementById('clientCount');
  if (cnt) cnt.textContent = list.length === state.clients.length ? `${list.length} clients` : `${list.length} of ${state.clients.length} clients`;
  const t = document.getElementById('clientsTable');
  if (!list.length) { t.innerHTML = '<tbody><tr><td class="empty-state">No PrEP clients found.</td></tr></tbody>'; return; }
  t.innerHTML = `<thead><tr><th>#</th><th>Names</th><th>UIC</th><th>Sex</th><th>DOB</th><th>Phone</th><th>Registered</th><th>Last visit</th><th>Outcome</th><th></th></tr></thead><tbody>` +
    list.map((c, i) => `<tr><td>${i + 1}</td><td><b>${esc(c.name)}</b></td><td>${esc(c.uic)}</td><td>${esc(c.sex)}</td><td>${esc(c.dob)}</td><td>${esc(c.phone)}</td><td>${esc(c.registrationDate)}</td><td>${esc(c.lastVisit)}</td>
    <td>${c.outcome ? `<span class="outcome-chip${/stop|lost|died|transfer|refus|seroconv|hiv clinic/i.test(c.outcome) ? ' off' : ''}">${esc(c.outcome)}</span>` : ''}</td>
    <td><button class="btn btn-secondary" onclick="openClientVisits('${esc(c.key)}')">Visits</button> <button class="btn btn-primary" onclick="newVisitFor('${esc(c.key)}')">+ Visit</button></td></tr>`).join('') + '</tbody>';
}
function openClientVisits(key) {
  document.querySelector('[data-page="register"]').click();
  document.getElementById('regSearch').value = key;
  renderRegister();
}
function newVisitFor(key) {
  document.querySelector('[data-page="visit"]').click();
  pickVisitClient(key);
}

/* ─────────────── Visit form ─────────────── */
function prepAlert(title, text) { toast(`${title}: ${text}`, true); }

/* Option-specific verification modal (Code D selected option) */
const OPT_SPEC = {
  '1. Oral PrEP': {
    title: 'Oral PrEP (TDF+3TC) - specific information', minAge: 15,
    warn: 'If any renal history = Yes, CrCl ≤ 60 mL/min, or Hep B positive → NOT eligible for Oral PrEP. Suggest another option.',
    fields: [
      ['prepOralRenalDysfunction', 'History of renal dysfunction diagnosis or treatment', 'select', 'yndk'],
      ['prepCreatinineClearance', 'Creatinine Clearance result (mL/min)', 'number'],
      ['prepCreatinineClearanceDate', 'Creatinine Clearance date', 'date'],
      ['prepOralHepatitisB', 'Hepatitis B test result (initiation only)', 'select', 'npResult'],
    ]
  },
  '2. CAB LA': {
    title: 'Cabotegravir (CAB LA) - specific information', minAge: 15,
    warn: 'Any "Yes" = NOT eligible for CAB LA - notify and suggest other options.',
    fields: [
      ['prepCabLiverDysfunction', 'History of liver dysfunction diagnosis or treatment', 'select', 'yndk'],
      ['prepCabJaundice', 'Are whites of your eyes yellow? (jaundice)', 'select', 'yn3'],
      ['prepCabHepatitisB', 'Hepatitis B test result', 'select', 'npResult'],
      ['prepCabHepatitisC', 'Hepatitis C test result', 'select', 'npResult'],
      ['prepCabButtockImplants', 'Buttock implants or fillers?', 'select', 'yn'],
      ['prepCabHypersensitivity', 'History of allergic/hypersensitivity to cabotegravir?', 'select', 'yn'],
    ]
  },
  '3. LEN': {
    title: 'Lenacapavir (LEN) - specific information', minAge: 16,
    warn: 'Any "Yes" = NOT eligible for LEN - suggest other options.',
    fields: [
      ['prepLenHypersensitivity', 'History of allergic/hypersensitivity to lenacapavir?', 'select', 'yn'],
      ['prepLenContraindicatedMedicines', 'Taking contraindicated medications? (Code H)', 'multiselect', 'codeH'],
    ]
  },
};
let _optionSpecKey = null;
async function openOptionSpecModal(optionValue) {
  const key = Object.keys(OPT_SPEC).find(k => optionValue.startsWith(k));
  if (!key) return;
  const spec = OPT_SPEC[key];
  _optionSpecKey = key;
  document.getElementById('optionSpecTitle').textContent = spec.title;
  const warn = document.getElementById('optionSpecWarn');
  warn.textContent = spec.warn + (spec.minAge ? ` Minimum age: ${spec.minAge} years.` : '');
  warn.style.display = 'block';
  const body = document.getElementById('optionSpecBody');
  body.innerHTML = '<div style="grid-column:1/-1;font-size:12px;color:#94a3b8;padding:6px;">Loading latest lab results…</div>';
  document.getElementById('optionSpecModal').style.display = 'flex';
  await fetchLatestLabs();

  // Auto-populate from lab results - exam → modal field
  const auto = {};
  const crRow = labFind(/creatinin|créat/i);
  const scr = labNumber(crRow);
  const crcl = scr != null ? calcCrCl(scr, eligAge(), eligWeight(), eligSex()) : null;
  if (crcl != null) { auto.prepCreatinineClearance = crcl; auto.prepCreatinineClearanceDate = crRow.date || today(); }
  const mapPn = (re, fld) => { const r = labFind(re); const p = labPosNeg(r); if (r && p) auto[fld] = p; };
  mapPn(/hbsag|hepatit?is?\s*b|vhb|hvb/i, 'prepOralHepatitisB');
  mapPn(/hbsag|hepatit?is?\s*b|vhb|hvb/i, 'prepCabHepatitisB');
  mapPn(/hepatit?is?\s*c|vhc|hcv/i, 'prepCabHepatitisC');

  // Lab strip - the results feeding the checks
  const strip = eligLabSummary().filter(i => i.row).map(i =>
    `<span style="display:inline-flex;gap:5px;align-items:center;background:#fff;border:1px solid #e2e8f0;border-radius:8px;padding:4px 8px;font-size:11px;font-weight:700;">
      <span style="color:#64748b;">${i.label}</span> <b style="color:${i.warn ? '#be123c' : '#0f172a'};">${esc(String(i.val ?? i.show(i.row)))}</b></span>`).join('');
  const labStrip = `<div style="grid-column:1/-1;background:#f0f9ff;border:1px solid #bae6fd;border-radius:10px;padding:8px 10px;margin-bottom:4px;">
    <div style="font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:#0369a1;margin-bottom:5px;">🧪 Latest lab results - auto-filled below</div>
    <div style="display:flex;flex-wrap:wrap;gap:6px;">${strip || '<em style="color:#94a3b8;font-size:11px;">No lab results for this client yet.</em>'}</div>
    ${key === '1. Oral PrEP' && scr != null ? `<div style="font-size:11px;color:#0369a1;margin-top:6px;">Serum creatinine <b>${scr} ${scr > 20 ? 'µmol/L' : 'mg/dL'}</b> (${crRow.date}) → Cockcroft–Gault CrCl <b>${crcl != null ? crcl + ' mL/min (' + crClClass(crcl) + ')' : 'cannot calculate - enter age/DOB'}</b>${eligWeight() ? '' : ' (60 kg assumed - enter weight in Visit details)'}${eligAge() ? '' : ' (age needed)'}</div>` : ''}
  </div>`;

  body.innerHTML = labStrip + spec.fields.map(([k, label, type, opt]) => {
    const existing = document.querySelector(`#formSections [data-k="${k}"]`);
    if (type === 'multiselect') {
      const cur = existing ? [...existing.querySelectorAll('input:checked')].map(i => i.value) : [];
      return `<label style="grid-column:1/-1;display:flex;flex-direction:column;gap:4px;font-size:12px;font-weight:800;color:#334155;">${esc(label)}
        <div class="multi-check" data-spec-k="${k}">${OPT[opt].map(o => `<label><input type="checkbox" value="${esc(o)}"${cur.includes(o) ? ' checked' : ''}/>${esc(o)}</label>`).join('')}</div></label>`;
    }
    const cur = auto[k] != null ? auto[k] : (existing ? existing.value : '');
    if (type === 'select') {
      const selVal = /^positive$/i.test(String(cur)) ? OPT[opt].find(o => /^P\b|posit/i.test(o))
        : /^negative$/i.test(String(cur)) ? OPT[opt].find(o => /^N\b|n[ée]gat/i.test(o)) : cur;
      const badge = auto[k] != null ? ' <small style="color:#0369a1;font-weight:700;">← lab</small>' : '';
      return `<label style="display:flex;flex-direction:column;gap:4px;font-size:12px;font-weight:800;color:#334155;">${esc(label)}${badge}
        <select data-spec-k="${k}" style="padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:13px;"><option value=""></option>${OPT[opt].map(o => `<option${o === selVal ? ' selected' : ''}>${esc(o)}</option>`).join('')}</select></label>`;
    }
    const badge2 = auto[k] != null ? ' <small style="color:#0369a1;font-weight:700;">← lab</small>' : '';
    return `<label style="display:flex;flex-direction:column;gap:4px;font-size:12px;font-weight:800;color:#334155;">${esc(label)}${badge2}
      <input type="${type}" data-spec-k="${k}" value="${esc(cur)}" style="padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:13px;"/></label>`;
  }).join('');
  document.getElementById('optionSpecModal').style.display = 'flex';
}
function closeOptionSpecModal() { document.getElementById('optionSpecModal').style.display = 'none'; _optionSpecKey = null; }
function confirmOptionSpec() {
  const answers = {};
  document.querySelectorAll('#optionSpecBody [data-spec-k]').forEach(el => {
    const k = el.dataset.specK;
    if (el.classList.contains('multi-check')) {
      answers[k] = [...el.querySelectorAll('input:checked')].map(i => i.value);
      const target = document.querySelector(`#formSections [data-k="${k}"]`);
      if (target) target.querySelectorAll('input').forEach(i => { i.checked = answers[k].includes(i.value); });
      else {
        const h = document.createElement('input');
        h.type = 'hidden'; h.dataset.k = k; h.value = JSON.stringify(answers[k]);
        document.getElementById('formSections').appendChild(h);
      }
    } else {
      answers[k] = el.value;
      let target = document.querySelector(`#formSections [data-k="${k}"]`);
      if (!target) {
        // option-specific fields live only in the modal - persist them via hidden inputs
        target = document.createElement('input');
        target.type = 'hidden'; target.dataset.k = k;
        document.getElementById('formSections').appendChild(target);
      }
      target.value = el.value;
    }
  });
  // Evaluate ineligibility per option
  let ineligible = false;
  const spec = OPT_SPEC[_optionSpecKey];
  if (spec?.minAge) {
    const age = eligAge();
    if (age != null && age > 0 && age < spec.minAge) {
      ineligible = true;
      toast(`Not eligible for ${_optionSpecKey.replace(/^\d+\.\s*/, '')} - minimum age is ${spec.minAge} years (client is ${age}). Suggest another option.`, true);
    }
  }
  if (_optionSpecKey === '1. Oral PrEP') {
    const renal = /^Y/i.test(answers.prepOralRenalDysfunction || '');
    const crcl = parseFloat(answers.prepCreatinineClearance);
    const hepB = /^P/i.test(answers.prepOralHepatitisB || '');
    if (renal) { ineligible = true; toast('Not eligible for Oral PrEP - history of renal dysfunction. Suggest another option.', true); }
    if (!isNaN(crcl) && crcl > 0 && crcl <= 60) { ineligible = true; toast(`Not eligible for Oral PrEP - CrCl ${crcl} ≤ 60 mL/min. Suggest another option.`, true); }
    if (hepB) { ineligible = true; toast('Not eligible - Hepatitis B positive. Link to HBV management service.', true); }
  } else {
    const anyYes = Object.values(answers).some(v => {
      if (Array.isArray(v)) return v.length > 0;
      return /^(Y|1\.|Oui)/i.test(v);
    });
    if (anyYes) {
      ineligible = true;
      const name = _optionSpecKey ? _optionSpecKey.replace(/^\d\.\s*/, '') : '';
      toast(`Not eligible for ${name} - notify and suggest other options.`, true);
    }
  }
  if (!ineligible) toast('Option-specific check passed - client remains eligible.');
  // Persist the verdict - blocks saving until a different option verifies eligible
  let flag = document.querySelector('#formSections [data-k="prepOptionIneligible"]');
  if (!flag) {
    flag = document.createElement('input'); flag.type = 'hidden'; flag.dataset.k = 'prepOptionIneligible';
    document.getElementById('formSections').appendChild(flag);
  }
  flag.value = ineligible ? (_optionSpecKey || '') : '';
  closeOptionSpecModal();
  applySaveGate();
  scheduleAutoSave(); // modal answers were written programmatically - trigger the debounced save
}

/* ───────────── Laboratory tab - same flow as the Medisoft lab service ───────────── */
const labState = { acts: [], quick: [], loaded: false, search: '' };
function currentLabClientId() {
  const key = document.getElementById('visitClientKey')?.value || '';
  const c = state.clients.find(x => x.key === key || x.uic === key);
  return c && c.medisoftId ? (parseInt(c.medisoftId, 10) || 0) : 0;
}
async function initLabTab() {
  const box = document.getElementById('labCatalogBox');
  if (!box || labState.loaded) { refreshLabOrders(); return; }
  box.innerHTML = '<div class="empty-state">Loading lab catalog…</div>';
  try {
    const pid = currentLabClientId();
    const j = await api('lab-acts' + (pid ? `&client=${pid}` : ''));
    labState.acts = j.acts || [];
    labState.quick = j.quick || [];
    labState.loaded = true;
    renderLabCatalog();
    refreshLabOrders();
  } catch (e) {
    box.innerHTML = `<div class="empty-state">Lab catalog unavailable: ${esc(e.message)}</div>`;
  }
}
function labSearch(v) { labState.search = v.toLowerCase(); renderLabCatalog(); }
function renderLabCatalog() {
  const box = document.getElementById('labCatalogBox');
  if (!box) return;
  const q = labState.search;
  const list = q ? labState.acts.filter(a => a.label.toLowerCase().includes(q)).slice(0, 40) : labState.acts;
  const quickIds = new Set(labState.quick.map(a => a.actId));
  const shown = new Set();
  const row = a => {
    shown.add(a.actId);
    return `<label style="display:flex;align-items:center;gap:7px;padding:6px 10px;border-bottom:1px solid #f1f5f9;cursor:pointer;font-size:12.5px;font-weight:600;color:#334155;">
      <input type="checkbox" class="lab-check" value="${a.actId}"/>
      <span style="flex:1;">${esc(a.label)}${a.rapid ? ' <span style="font-size:10px;color:#0e7490;font-weight:800;">POC</span>' : ''}</span>
      <span style="color:#64748b;font-size:11px;font-weight:700;">${a.price ? a.price.toLocaleString() + ' RWF' : '-'}</span>
    </label>`;
  };
  const quickRows = !q ? labState.quick.map(row).join('') : '';
  const rest = list.filter(a => !shown.has(a.actId));
  box.innerHTML = `
    <div style="display:flex;gap:8px;align-items:center;margin-bottom:8px;">
      <input type="text" placeholder="🔍 Search exam…" value="${esc(labState.search)}" oninput="labSearch(this.value)" style="flex:1;padding:7px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:12.5px;"/>
      <button class="btn btn-secondary" type="button" onclick="labSelectAll(true)">All</button>
      <button class="btn btn-secondary" type="button" onclick="labSelectAll(false)">None</button>
    </div>
    ${quickRows ? `<div style="font-size:10px;font-weight:900;text-transform:uppercase;letter-spacing:.06em;color:#0e7490;margin:4px 0 2px;">Suggested PrEP exams</div><div style="border:1px solid #dbe7f5;border-radius:8px;max-height:180px;overflow:auto;background:#f0fdfa;">${quickRows}</div>` : ''}
    <div style="font-size:10px;font-weight:900;text-transform:uppercase;letter-spacing:.06em;color:#64748b;margin:8px 0 2px;">All lab exams${q ? ` (${rest.length} match)` : ''}</div>
    <div style="border:1px solid #e2e8f0;border-radius:8px;max-height:260px;overflow:auto;background:#fff;">${rest.map(row).join('') || '<div class="empty-state">No exams match.</div>'}</div>
    <div style="display:flex;justify-content:flex-end;margin-top:8px;">
      <button class="btn btn-primary" type="button" onclick="sendLabOrders()">🧪 Send to laboratory / Envoyer au labo</button>
    </div>`;
}
function labSelectAll(on) { document.querySelectorAll('#labCatalogBox .lab-check').forEach(c => { c.checked = on; }); }
function labClientInfo() {
  const key = document.getElementById('visitClientKey')?.value || '';
  const c = state.clients.find(x => x.key === key || x.uic === key);
  const fv = k => document.querySelector(`#formSections [data-k="${k}"]`)?.value || '';
  return {
    clientId: c && c.medisoftId ? (parseInt(c.medisoftId, 10) || 0) : 0,
    clientName: (c && c.name) || fv('prepClientName'),
    nida: (c && (c.nida || c.upid)) || fv('prepUic'),
    sex: (c && c.sex) || fv('prepSex'),
    dob: (c && c.dob) || fv('prepDateOfBirth'),
    phone: (c && c.phone) || fv('prepPhonePrimary'),
  };
}
async function sendLabOrders() {
  const info = labClientInfo();
  if (!info.clientId && !info.clientName && !info.nida) { toast('Search & pick a client above, or fill the client name + UIC in General details.', true); return; }
  const items = [...document.querySelectorAll('#labCatalogBox .lab-check:checked')].map(c => +c.value);
  if (!items.length) { toast('Select at least one exam.', true); return; }
  const date = today(); // lab works on today's queue - always send with today's date
  try {
    const j = await api('lab-orders', { method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ...info, date, items }) });
    const parts = [`${j.ordered} sent to laboratory`];
    if (j.skipped) parts.push(`${j.skipped} already requested`);
    if (j.errors && j.errors.length) parts.push(`${j.errors.length} failed`);
    toast(parts.join(' · '), j.ordered === 0);
    refreshLabOrders();
  } catch (e) { toast('Send failed: ' + e.message, true); }
}
async function refreshLabOrders() {
  const box = document.getElementById('labOrdersInner') || document.getElementById('labOrdersBox');
  if (!box) return;
  const info = labClientInfo();
  if (!info.clientId && !info.clientName && !info.nida) { box.innerHTML = '<div class="empty-state">Pick a client to see lab orders.</div>'; return; }
  const date = today();
  const qs = new URLSearchParams({ date });
  if (info.clientId) qs.set('client', info.clientId);
  if (info.nida) qs.set('nida', info.nida);
  if (info.clientName) qs.set('clientName', info.clientName);
  try {
    const j = await api(`lab-orders&${qs}`);
    const rows = (j.today || []).map(o => `
      <tr><td>${esc(o.label)}${o.rapid ? ' <span style="font-size:10px;color:#0e7490;font-weight:800;">POC</span>' : ''}</td>
        <td>${o.price ? o.price.toLocaleString() : '-'}</td>
        <td>${o.result ? `<b style="color:${o.result.tone === 'bad' ? '#be123c' : o.result.tone === 'ok' ? '#047857' : '#92400e'}">${esc(o.result.label)}</b>${o.result.comment ? ` <small>(${esc(o.result.comment)})</small>` : ''}` : '<span style="color:#b45309;font-weight:700;">Pending</span>'}</td>
        <td>${o.rapid && !o.result ? `<select id="poc-${o.actId}" style="padding:4px 6px;border:1px solid #cbd5e1;border-radius:6px;font-size:11px;">
            <option value="3">Negative</option><option value="1">Positive</option><option value="2">Indeterminate</option>
          </select> <button class="btn btn-secondary" type="button" style="padding:4px 8px;font-size:11px;" onclick="savePocResult(${o.actId})">Save</button>` : ''}</td></tr>`).join('');
    const earlier = (j.earlier || []).map(e => `
      <tr><td><small>${esc(e.date)}</small></td><td>${esc(e.label)}</td>
        <td>${e.result ? `<b style="color:${e.result.tone === 'bad' ? '#be123c' : '#047857'}">${esc(e.result.label)}</b>` : ''}</td></tr>`).join('');
    box.innerHTML = `
      ${j.pendingCount ? `<div style="font-size:11px;color:#b45309;font-weight:700;margin-bottom:6px;">${j.pendingCount} pending at the lab</div>` : ''}
      <table class="data-table"><thead><tr><th>Exam</th><th>Price</th><th>Status / Result</th><th>POC entry</th></tr></thead>
      <tbody>${rows || '<tr><td colspan="4" class="empty-state">No lab orders for this visit yet.</td></tr>'}</tbody></table>
      ${earlier ? `<div style="font-size:10px;font-weight:900;text-transform:uppercase;color:#64748b;margin:10px 0 4px;">Earlier results (90 days)</div><table class="data-table"><tbody>${earlier}</tbody></table>` : ''}`;
  } catch (e) { box.innerHTML = `<div class="empty-state">Could not load orders: ${esc(e.message)}</div>`; }
}
async function savePocResult(actId) {
  const info = labClientInfo();
  if (!info.clientId && !info.clientName && !info.nida) { toast('Search & pick a client first.', true); return; }
  const sel = document.getElementById('poc-' + actId);
  const date = today(); // must match the order's date - orders are sent with today's date
  try {
    const j = await api('lab-result', { method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ...info, actId, result: sel ? sel.value : '3', date }) });
    toast('Result saved: ' + (j.label || 'OK'));
    refreshLabOrders();
  } catch (e) { toast('Result failed: ' + e.message, true); }
}
/* ─────────────── Eligibility labs - latest results feed option checks ─────────────── */
let _latestLabs = [], _latestLabsFor = '', _pendingOrders = [];
async function fetchLatestLabs(force = false) {
  const info = labClientInfo();
  const who = String(info.clientId || info.nida || info.clientName || '');
  if (!who) { _latestLabs = []; _latestLabsFor = ''; _pendingOrders = []; return []; }
  if (!force && who === _latestLabsFor) return _latestLabs;
  const qs = new URLSearchParams();
  if (info.clientId) qs.set('client', info.clientId);
  if (info.nida) qs.set('nida', info.nida);
  if (info.clientName) qs.set('clientName', info.clientName);
  try {
    const j = await api('lab-latest&' + qs);
    _latestLabs = j.results || []; _latestLabsFor = who;
  } catch (e) { _latestLabs = []; }
  try {
    const o = await api('lab-orders&any=1&' + qs);
    _pendingOrders = (o.today || []).filter(t => t.status === 'pending');
  } catch (e) { _pendingOrders = []; }
  return _latestLabs;
}
// find the latest result matching an exam-name regex
function labFind(re) { return _latestLabs.find(r => re.test(r.label || '')) || null; }
// find a pending (ordered, not yet resulted) exam matching a regex
function orderFind(re) { return _pendingOrders.find(r => re.test(r.label || '')) || null; }
// numeric value from a result's comment/label (e.g. "Creatinine 1.2 mg/dL" → 1.2)
function labNumber(row) {
  if (!row) return null;
  const m = String((row.comment || '') + ' ' + (row.result?.comment || '') + ' ' + (row.result?.label || '') + ' ' + (row.label || '')).match(/(\d+\.?\d*)/);
  return m ? parseFloat(m[1]) : null;
}
// pos/neg text from a result row
function labPosNeg(row) {
  if (!row) return '';
  const l = String(row.result?.label || '').toLowerCase();
  if (l.includes('pos')) return 'Positive';
  if (l.includes('neg')) return 'Negative';
  if (l.includes('indet')) return 'Indeterminate';
  return row.result?.label || '';
}
// Cockcroft–Gault per the Generic PrEP Form - two paths by unit:
//   mg/dL  : CrCl = (140 − Age) × Weight(kg) / (72   × Creatinine mg/dL)
//   µmol/L : CrCl = (140 − Age) × Weight(kg) / (0.81 × Creatinine µmol/L)
//   Female → result × 0.85.  SCr > 20 is treated as µmol/L.
function calcCrCl(scr, age, weight, sex) {
  if (!scr || !age) return null;
  weight = weight > 0 ? weight : 60; // 60 kg assumed when weight is not yet entered (form convention)
  let v = scr > 20 ? (140 - age) * weight / (0.81 * scr)
                   : (140 - age) * weight / (72 * scr);
  if (/^f/i.test(String(sex))) v *= 0.85;
  return Math.round(v * 10) / 10;
}
/* Severity band per the form: Normal ≥90, mild 60–89, moderate 30–59, severe ≤29 mL/min */
function crClClass(crcl) {
  if (crcl == null) return '';
  if (crcl >= 90) return 'Normal';
  if (crcl >= 60) return 'Mild renal insufficiency';
  if (crcl >= 30) return 'Moderate renal insufficiency';
  return 'Severe renal insufficiency';
}
function eligSex() { return labClientInfo().sex || ''; }
function eligAge() {
  const fv = k => document.querySelector(`#formSections [data-k="${k}"]`)?.value || '';
  const a = parseFloat(fv('prepCurrentAge') || fv('prepAge'));
  if (a > 0) return a;
  const dob = labClientInfo().dob || fv('prepDateOfBirth');
  return dob ? Math.floor((Date.now() - Date.parse(dob)) / 31557600000) : null;
}
function eligWeight() {
  const fv = k => parseFloat(document.querySelector(`#formSections [data-k="${k}"]`)?.value || '');
  return fv('prepCurrentWeight') || fv('weight') || null;
}
// the key eligibility exams → {label, row, value}
function eligLabSummary() {
  const crRe = /creatinin|créat/i;
  const crRow = labFind(crRe);
  const scr = labNumber(crRow);
  const crcl = scr != null ? calcCrCl(scr, eligAge(), eligWeight(), eligSex()) : null;
  const mk = (label, re, show, extra = {}) => {
    const row = labFind(re);
    return { label, row, pend: (row || extra.noPend) ? null : orderFind(re), show, ...extra };
  };
  return [
    mk('HIV test', /hiv|vih|ag\/ac|test.*vih/i, r => labPosNeg(r)),
    mk('Creatinine', crRe, r => (scr != null ? scr + ' ' + (scr > 20 ? 'µmol/L' : 'mg/dL') : labPosNeg(r))),
    mk('CrCl (calc)', crRe, () => crcl != null ? `${crcl} mL/min - ${crClClass(crcl)}` : '-', { val: crcl, warn: crcl != null && crcl <= 60, noPend: true }),
    mk('HBsAg (Hep B)', /hbsag|hepatit?is?\s*b|antigène.*b|hvb|vhb/i, r => labPosNeg(r)),
    mk('Hepatitis C', /hepatit?is?\s*c\s*igm|hcv\s*igm|vhc\s*igm|igm.*(hcv|vhc|hepatit?is?\s*c)|anti[-\s]?hcv/i, r => labPosNeg(r)),
    mk('Pregnancy test', /pregnan|grossesse|hcg/i, r => labPosNeg(r)),
  ];
}
async function renderEligLabs(force = false) {
  const inner = document.getElementById('eligLabsInner');
  if (!inner) return;
  const info = labClientInfo();
  if (!info.clientId && !info.nida && !info.clientName) { inner.innerHTML = '<div class="empty-state" style="padding:8px;">Pick a client to load lab results.</div>'; return; }
  inner.innerHTML = '<div style="font-size:11px;color:#94a3b8;padding:4px;">Loading latest lab results…</div>';
  await fetchLatestLabs(force);
  const items = eligLabSummary();
  const any = items.some(i => i.row || i.pend);
  inner.innerHTML = any
    ? `<table style="width:100%;border-collapse:collapse;font-size:12px;">` + items.map(i => {
        const res = i.row ? i.show(i.row) : null;
        const bad = res && /pos|positif|abnorm|< 60|warn/i.test(String(res)) || i.warn;
        const good = res && /neg|négat|normal|mL\/min/i.test(String(res)) && !i.warn;
        const cell = i.row
          ? `<b style="color:${bad ? '#be123c' : good ? '#047857' : '#334155'};">${esc(res || '-')}</b> <small style="color:#94a3b8;">${i.row.date || ''}</small>`
          : (i.pend
            ? `<span style="color:#b45309;font-weight:700;">⏳ Ordered - pending at lab</span> <small style="color:#94a3b8;">${esc(i.pend.label)}</small>`
            : '<span style="color:#cbd5e1;">not done</span>');
        return `<tr style="border-bottom:1px solid #eef2f7;"><td style="padding:5px 4px;font-weight:700;color:#334155;">${i.label}</td>
          <td style="padding:5px 4px;">${cell}</td></tr>`;
      }).join('') + '</table>'
    : '<div class="empty-state" style="padding:8px;">No lab results yet for this client.</div>';
}

/* Eligibility lab-order modal - same catalog as the Laboratory tab */
let eligLabSearch = '';
async function openEligLabModal() {
  const info = labClientInfo();
  if (!info.clientId && !info.nida && !info.clientName) { toast('Pick a client first.', true); return; }
  document.getElementById('eligLabModal').style.display = 'flex';
  const host = document.getElementById('eligLabActs');
  if (!labState.loaded) {
    host.innerHTML = '<div class="empty-state">Loading catalog…</div>';
    try { const j = await api('lab-acts' + (info.clientId ? `&client=${info.clientId}` : '')); labState.acts = j.acts || []; labState.quick = j.quick || []; labState.loaded = true; }
    catch (e) { host.innerHTML = `<div class="empty-state">Catalog unavailable: ${esc(e.message)}</div>`; return; }
  }
  renderEligLabActs();
}
function eligLabType(q) { eligLabSearch = q.toLowerCase(); renderEligLabActs(); }
function renderEligLabActs() {
  const host = document.getElementById('eligLabActs');
  const q = eligLabSearch;
  const list = q ? labState.acts.filter(a => a.label.toLowerCase().includes(q)).slice(0, 40) : labState.acts;
  const quickIds = new Set(labState.quick.map(a => a.actId));
  const row = a => `<label style="display:flex;align-items:center;gap:7px;padding:6px 9px;border-bottom:1px solid #f1f5f9;cursor:pointer;font-size:12.5px;font-weight:600;color:#334155;">
    <input type="checkbox" class="elig-lab-check" value="${a.actId}"/>
    <span style="flex:1;">${esc(a.label)}${a.rapid ? ' <span style="font-size:10px;color:#0e7490;font-weight:800;">POC</span>' : ''}</span>
    <span style="color:#64748b;font-size:11px;font-weight:700;">${a.price ? a.price.toLocaleString() + ' RWF' : '-'}</span></label>`;
  const quickRows = !q ? labState.quick.map(row).join('') : '';
  const rest = list.filter(a => !quickIds.has(a.actId));
  host.innerHTML = `
    <input type="text" placeholder="🔍 Search exam…" value="${esc(eligLabSearch)}" oninput="eligLabType(this.value)" style="width:100%;padding:7px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:12.5px;margin-bottom:8px;"/>
    ${quickRows ? `<div style="font-size:10px;font-weight:900;text-transform:uppercase;color:#0e7490;margin:2px 0;">Suggested PrEP exams</div><div style="border:1px solid #dbe7f5;border-radius:8px;max-height:160px;overflow:auto;background:#f0fdfa;">${quickRows}</div>` : ''}
    <div style="border:1px solid #e2e8f0;border-radius:8px;max-height:220px;overflow:auto;margin-top:${quickRows ? '8px' : '0'};">${rest.map(row).join('') || '<div class="empty-state" style="padding:8px;">No exams match.</div>'}</div>`;
}
async function sendEligLabOrders() {
  const info = labClientInfo();
  const items = [...document.querySelectorAll('.elig-lab-check:checked')].map(c => +c.value);
  if (!items.length) { toast('Select at least one exam.', true); return; }
  const date = today(); // lab works on today's queue - always send with today's date
  try {
    const j = await api('lab-orders', { method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ...info, items, date }) });
    document.getElementById('eligLabModal').style.display = 'none';
    const parts = [`${j.ordered ?? items.length} sent to laboratory`];
    if (j.skipped) parts.push(`${j.skipped} already requested`);
    if (j.errors && j.errors.length) parts.push(`${j.errors.length} failed`);
    toast(parts.join(' · '), (j.ordered ?? 0) === 0);
    renderEligLabs(true); if (labState.loaded) refreshLabOrders();
  } catch (e) { toast('Order failed: ' + e.message, true); }
}

/* Rapid tests - nurse answers at point of care, no laboratory order needed.
   Results persist through lab_results and appear in the Lab Report. */
const RAPID_LAB_TESTS = [
  { sel: 'rapidHivResult', name: 'HIV 1/2 rapid test', re: /hiv.*rapid|rapid.*hiv|hiv 1.?2/i },
  { sel: 'rapidHbsagResult', name: 'HBsAg', re: /hbsag|hbs ag|surface ag/i },
  { sel: 'rapidHcvResult', name: 'Hepatitis C IgM', val: 'rapidHcvValue', re: /hepatit?is?\s*c\s*igm|hcv\s*igm|igm.*vhc/i },
];
function rapidActId(re) {
  const a = labState.acts.find(x => re.test(x.label || ''));
  return a ? a.actId : 0;
}
async function openRapidLabModal() {
  const info = labClientInfo();
  if (!info.clientId && !info.nida && !info.clientName) { toast('Pick a client first.', true); return; }
  if (!labState.loaded) {
    try { const j = await api('lab-acts' + (info.clientId ? `&client=${info.clientId}` : '')); labState.acts = j.acts || []; labState.quick = j.quick || []; labState.loaded = true; }
    catch (e) { toast('Lab catalog unavailable: ' + e.message, true); return; }
  }
  await fetchLatestLabs(true);
  // prefill selects from the latest saved results for these exams
  const missing = [];
  RAPID_LAB_TESTS.forEach(t => {
    const actId = rapidActId(t.re);
    t.actId = actId;
    const sel = document.getElementById(t.sel);
    const row = actId ? _latestLabs.find(r => r.actId === actId) : null;
    const pn = labPosNeg(row);
    sel.value = pn === 'Positive' ? '1' : pn === 'Negative' ? '3' : pn === 'Indeterminate' ? '2' : '';
    if (t.val) document.getElementById(t.val).value = row ? (labNumber(row) ?? '') : '';
    if (!actId) missing.push(t.name);
  });
  const msg = document.getElementById('rapidLabMsg');
  if (missing.length) {
    msg.style.display = 'block'; msg.style.color = '#b45309';
    msg.textContent = 'Not in the lab catalog (will be skipped): ' + missing.join(', ') + ' - add it under Laboratory acts.';
  } else { msg.style.display = 'none'; }
  document.getElementById('rapidLabModal').style.display = 'flex';
}
/* Rapid tests auto-save: each change persists that single test immediately. */
async function rapidLabSaveTest(t) {
  const msg = document.getElementById('rapidLabMsg');
  if (!t.actId) {
    msg.style.display = 'block'; msg.style.color = '#b45309';
    msg.textContent = `${t.name} is not in the lab catalog - not saved. Add it under Laboratory acts.`;
    return;
  }
  const result = document.getElementById(t.sel).value;
  const num = t.val ? document.getElementById(t.val).value.trim() : '';
  if (!result && !num) return;
  const comment = t.val && num ? `${num} units/volume` : '';
  try {
    await api('lab-result', { method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ...labClientInfo(), actId: t.actId, result: result || '', comment, date: today() }) });
    msg.style.display = 'block'; msg.style.color = '#15803d';
    msg.textContent = `✓ ${t.name} saved - visible in Lab Report`;
    // HIV 1/2 rapid → also fill the eligibility HIV result field when still empty
    if (t.sel === 'rapidHivResult' && result) {
      const el = document.querySelector('#formSections [data-k="prepHivTestResult"]');
      if (el && !el.value) { el.value = result === '1' ? 'P - Positive' : result === '3' ? 'N - Negative' : 'Inc - Inconclusive'; prepFieldCheck(el); scheduleAutoSave(); }
    }
    renderEligLabs(true); if (labState.loaded) refreshLabOrders();
  } catch (e) {
    msg.style.display = 'block'; msg.style.color = '#be123c';
    msg.textContent = `${t.name} - save failed: ${e.message}`;
  }
}
let _rapidValT = null;
function rapidLabAuto(el) {
  const t = RAPID_LAB_TESTS.find(x => x.sel === el.id || x.val === el.id);
  if (!t) return;
  if (el.id === t.val) { clearTimeout(_rapidValT); _rapidValT = setTimeout(() => rapidLabSaveTest(t), 1200); return; }
  rapidLabSaveTest(t);
}

/* Options flagged female-only (Admin-defined) are hidden from option selects when sex = M */
const OPT_KEYS = ['prepSelectedOption', 'prepCurrentOption', 'prepNewOption'];
// Male clients → hide pregnancy/FP/breastfeeding fields entirely + clear values
function applySexRules() {
  const sex = String(document.querySelector('#formSections [data-k="prepSex"]')?.value || labClientInfo().sex || '');
  const male = /^m|male|masculin/i.test(sex);
  ['prepPregnancyStatus', 'prepModernFpUse', 'prepFpMethod', 'prepBreastfeeding', 'prepLmpDate',
   'lmpKnownWrap', 'lmpDateWrap',
   'pregLenWkWrap', 'pregAncWrap', 'pregComplWrap', 'pregComplListWrap', 'pregOutcomeWrap',
   'bfInfantDobWrap', 'bfInfantAgeWrap', 'bfChildComplWrap', 'bfChildNoteWrap', 'bfMomComplWrap', 'bfMomNoteWrap']
  .forEach(fk => {
    const el = document.querySelector(`#formSections [data-k="${fk}"]`);
    const wrap = el ? el.closest('label') : document.getElementById(fk);
    if (wrap) wrap.style.display = male ? 'none' : '';
    if (el && male) { el.value = ''; if (el.classList.contains('multi-check')) el.querySelectorAll('input:checked').forEach(i => { i.checked = false; }); }
  });
  // STI symptoms (Code G) - sex-specific symptoms hidden for the wrong sex
  const FEMALE_ONLY = /vaginal|vagin|pelvic/i, MALE_ONLY = /testicul|urethral|penile|prostate/i;
  const sti = document.querySelector('#formSections [data-k="prepStiSymptomsScreening"]');
  if (sti) sti.querySelectorAll('label').forEach(l => {
    const inp = l.querySelector('input'); if (!inp) return;
    const hideForM = FEMALE_ONLY.test(inp.value), hideForF = MALE_ONLY.test(inp.value);
    const hide = (male && hideForM) || (!male && sex && hideForF);
    l.style.display = hide ? 'none' : '';
    if (hide) inp.checked = false;
  });
  applyOptionSexRule();
}
// Weight < 35 kg → not eligible for ANY PrEP option: lock & clear option selects
function applyWeightRule() {
  const fv = k => parseFloat(document.querySelector(`#formSections [data-k="${k}"]`)?.value || '');
  const w = fv('prepCurrentWeight') || fv('prepBaselineWeight');
  const tooLow = !isNaN(w) && w > 0 && w < 35;
  ['prepSelectedOption', 'prepCurrentOption', 'prepNewOption'].forEach(k => {
    const el = document.querySelector(`#formSections [data-k="${k}"]`);
    if (!el) return;
    el.disabled = tooLow;
    if (tooLow) el.value = '';
  });
  const es = document.querySelector('#formSections [data-k="prepEligibilityStatus"]');
  if (tooLow) {
    // auto-set + flag, so a corrected weight can restore it (a manual pick survives)
    if (es) { es.value = 'N - No'; es.dataset.autoN = '1'; }
  } else if (es?.dataset.autoN && /^N\s*-?\s*No/i.test(es.value)) {
    es.value = ''; delete es.dataset.autoN;
  } else if (es?.dataset.autoN) { delete es.dataset.autoN; }
  applySelectedOptionGate();
  return tooLow;
}
/* Baseline criteria fulfilling the PrEP option (auto): HIV status, condomless <72h
   and insurance eligibility must ALL be favourable before a PrEP option can be offered. */
function evalBaselineCriteria() {
  const gv = k => document.querySelector(`#formSections [data-k="${k}"]`)?.value || '';
  const bc = document.querySelector('#formSections [data-k="prepBaselineCriteria"]');
  const hiv = gv('prepHivTestResult'), exp = gv('prepRecentHivExposure'), ins = gv('prepInsuranceEligible');
  const bad = (hiv && !/^n\b/i.test(hiv)) || /yes|oui|^1\./i.test(exp) || /^n\b/i.test(ins);
  const ok = /^n\b/i.test(hiv) && /^2\./.test(exp) && /^y\b/i.test(ins);
  const out = bad ? 'Not eligible' : (ok ? 'Eligible for PrEP' : '');
  if (bc) bc.value = out;
  applySelectedOptionGate();
  return out;
}
/* Selected PrEP option is offered only when the baseline criteria rule the client
   eligible - and never while weight <35 kg locks all options. */
function applySelectedOptionGate() {
  const gv = k => document.querySelector(`#formSections [data-k="${k}"]`)?.value || '';
  const el = document.querySelector('#formSections [data-k="prepSelectedOption"]');
  if (!el) return;
  const w = parseFloat(gv('prepCurrentWeight') || gv('prepBaselineWeight'));
  const tooLow = !isNaN(w) && w > 0 && w < 35;
  const ok = gv('prepBaselineCriteria') === 'Eligible for PrEP';
  el.disabled = tooLow || !ok;
  // only the <35 kg rule empties the pick - a legacy record without baseline
  // criteria must not lose its saved option on load
  if (tooLow) el.value = '';
}
/* Stock availability of the chosen option: asked once an option is selected.
   Yes -> proceed to Initiation, Follow-up & outcome; No -> capture why the
   option was not offered (stock out / other) - saved by autosave. */
function applyOptionAvailability() {
  const gv = k => document.querySelector(`#formSections [data-k="${k}"]`)?.value || '';
  const show = (k, on) => {
    const wrap = document.querySelector(`#formSections [data-k="${k}"]`)?.closest('label');
    if (wrap) wrap.style.display = on ? '' : 'none';
  };
  const hasOpt = !!gv('prepSelectedOption');
  const avail = gv('prepOptionAvailable');
  show('prepOptionAvailable', hasOpt);
  show('prepOptionNotOffered', hasOpt && /^n\b/i.test(avail));
  prepTabsGate();   // 'No' also hides the Initiation, Follow-up & outcome tab
}
/* Visit-type skip logic (Generic PrEP Form matrix):
   - the follow-up option block shows only for types 2 (follow up), 4 (transfer in)
     and 5 (returned/retraced) - hidden at initiation, LTFU tracing, unscheduled
     and discontinuation visits;
   - the unscheduled block shows only for the unscheduled/as-needed visit;
   - follow-up questions (adherence, side effects, still-eligible, ineligibility
     reason, outcome) are hidden at initiation - outcome defaults to Active;
   - the missed-appointment count only makes sense on a return visit. */
const FUP_DETAIL_KEYS = ['prepFollowupOption', 'prepCurrentOption', 'prepNewOption',
  'prepSwitchReason', 'prepBridgingReason', 'prepBridgingPeriodDays', 'prepDiscontinuationReason'];
const INIT_HIDE_FOLLOW = ['prepAdherence', 'prepNonAdherenceReasons', 'prepAdverseEvents',
  'prepEligibilityStatus', 'prepIneligibilityReason', 'prepClientOutcome'];
const UNSCHED_KEYS = ['prepUnschedReason', 'prepUnschedClinical', 'prepUnschedManagement'];
function isInitVisitType() { return /initiation|new enrollment/i.test(document.querySelector('#formSections [data-k="prepVisitType"]')?.value || ''); }
function applyVisitTypeRules() {
  const vt = document.querySelector('#formSections [data-k="prepVisitType"]')?.value || '';
  const init = isInitVisitType();
  const unsched = /unscheduled|as needed/i.test(vt);
  const followupLike = /^[245]\./.test(vt) && !/discontinuation/i.test(vt);
  const show = (k, on) => {
    const el = document.querySelector(`#formSections [data-k="${k}"]`);
    const wrap = el?.closest('label');
    if (wrap) wrap.style.display = on ? '' : 'none';
  };
  FUP_DETAIL_KEYS.forEach(k => show(k, followupLike));
  UNSCHED_KEYS.forEach(k => show(k, unsched));
  INIT_HIDE_FOLLOW.forEach(k => show(k, !init));
  show('prepMissedAppointments', !init);
  // a regimen change only happens on follow-up - hidden during the initiation phase
  show('prepNewRegimen', document.querySelector('#formSections [data-k="prepVisitPhase"]')?.value !== 'Initiation');
  if (init) {
    const oc = document.querySelector('#formSections [data-k="prepClientOutcome"]');
    if (oc && !oc.value) oc.value = '1. Active';   // initiation defaults the outcome to Active
  }
}
/* LEN is given subcutaneously - the injection site is captured only while a
   LEN option is in use (follow-up, current, new or selected). */
function applyLenSiteRule() {
  const wrap = document.getElementById('lenSiteWrap'); if (!wrap) return;
  const isLen = ['prepFollowupOption', 'prepCurrentOption', 'prepNewOption', 'prepSelectedOption']
    .some(k => /len|lenacapavir/i.test(document.querySelector(`#formSections [data-k="${k}"]`)?.value || ''));
  wrap.style.display = isLen ? '' : 'none';
  if (!isLen) { const s = wrap.querySelector('select'); if (s) s.value = ''; }
}
/* Discontinuation follow-up form - sub-fields appear per the sheet's conditions:
   exposure date only on Yes; preferred option on Yes/Undecided; oral-PrEP bridge
   questions only for CAB-LA/LEN; adherence only when on oral PrEP. */
function applyDiscRules() {
  const gv = k => document.querySelector(`#formSections [data-k="${k}"]`)?.value || '';
  const showWrap = (id, on) => {
    const w = document.getElementById(id); if (!w) return;
    w.style.display = on ? '' : 'none';
    if (!on) w.querySelectorAll('input,select,textarea').forEach(i => { i.value = ''; });
  };
  showWrap('discExpDateWrap', /^y/i.test(gv('prepDiscExposure')));
  showWrap('discPrefOptWrap', /^y|undecided/i.test(gv('prepDiscRestart')));
  const onInjection = /cab|len/i.test(gv('prepDiscOption'));
  showWrap('discOnOralWrap', onInjection);
  showWrap('discAdhWrap', onInjection && /^y/i.test(gv('prepDiscOnOral')));
}
/* Pregnancy, contraception & breastfeeding block - per the Generic PrEP Form:
   gestation weeks, ANC enrolment and pregnancy complaints only when P;
   infant fields and mother/child complaints only when breastfeeding;
   pregnancy outcome when currently pregnant OR breastfeeding. */
function applyPregBfRules() {
  const gv = k => document.querySelector(`#formSections [data-k="${k}"]`)?.value || '';
  const showWrap = (id, on) => {
    const w = document.getElementById(id); if (!w) return;
    w.style.display = on ? '' : 'none';
    if (!on) w.querySelectorAll('input,select,textarea').forEach(i => {
      i.value = ''; if (i.type === 'checkbox') i.checked = false;
    });
  };
  const yes = v => /^(1\.|y)/i.test(v);
  const isPreg = /^p\b/i.test(gv('prepPregnancyStatus'));   // 'P - Pregnant' (not 'NP -')
  const isBf = yes(gv('prepBreastfeeding'));                // '1. Yes'
  showWrap('lmpKnownWrap', isPreg);
  showWrap('lmpDateWrap', isPreg && /^1|known/i.test(gv('prepLmpKnown')));
  showWrap('pregLenWkWrap', isPreg);
  showWrap('pregAncWrap', isPreg);
  showWrap('pregComplWrap', isPreg);
  showWrap('pregComplListWrap', isPreg && yes(gv('prepPregnancyComplaint')));
  showWrap('pregOutcomeWrap', isPreg || isBf);
  showWrap('bfInfantDobWrap', isBf);
  showWrap('bfInfantAgeWrap', isBf);
  showWrap('bfChildComplWrap', isBf);
  showWrap('bfChildNoteWrap', isBf && yes(gv('prepInfantComplaint')));
  showWrap('bfMomComplWrap', isBf);
  showWrap('bfMomNoteWrap', isBf && yes(gv('prepBfMotherComplaint')));
  // child age in months - auto from infant DOB
  const dob = gv('prepInfantDob'), ageEl = document.querySelector('#formSections [data-k="prepInfantAgeMonths"]');
  if (ageEl) {
    const d = Date.parse(dob);
    ageEl.value = dob && !isNaN(d) ? Math.max(0, Math.floor((Date.now() - d) / 2629800000)) : '';
  }
  // weeks of gestation - auto from LMP (only fills when empty so saved values survive reload;
  // a LMP change recomputes it via prepFieldCheck)
  const wkEl = document.querySelector('#formSections [data-k="prepLenGestationWeeks"]');
  if (wkEl && !wkEl.value && gv('prepLmpDate')) {
    const lmp = Date.parse(gv('prepLmpDate'));
    if (!isNaN(lmp)) wkEl.value = Math.max(0, Math.floor((Date.now() - lmp) / 604800000));
  }
}
/* LEN eligibility: gestation ≤ 3 months (≤13 weeks) → not eligible for LEN,
   offer oral PrEP for those 3 months (Generic PrEP Form rule). */
function checkLenGestation() {
  const gv = k => document.querySelector(`#formSections [data-k="${k}"]`)?.value || '';
  const wks = parseFloat(gv('prepLenGestationWeeks'));
  const lenInPlay = ['prepSelectedOption', 'prepNewOption', 'prepCurrentOption'].some(k => /len|lenacapavir/i.test(gv(k)));
  if (/^p\b/i.test(gv('prepPregnancyStatus')) && lenInPlay && !isNaN(wks) && wks > 0 && wks <= 13) {
    prepAlert('LEN not eligible', `Gestation ${wks} weeks ≤ 3 months - not eligible for LEN. Offer oral PrEP for the 3 months.`);
  }
}
/* Admin-defined custom PrEP options (prep_settings.options): merged into the option
   selects, given a generic verification spec (age + hypersensitivity) and a visit
   schedule built from the configured follow-up interval. */
function applyCustomOptions() {
  const customs = WORK_CFG.options || [];
  customs.forEach((o, i) => {
    if (!OPT_SPEC[o.name]) {
      OPT_SPEC[o.name] = {
        title: `${o.name} - specific information`, minAge: o.minAge || 0, customKey: 'prepCustomContra' + i,
        warn: `${o.name} - minimum age ${o.minAge || 0} years. Any "Yes" = NOT eligible - suggest other options.`,
        fields: [['prepCustomContra' + i, `History of hypersensitivity/contraindication to ${o.name}?`, 'select', 'yn']],
      };
    }
    OPT_KEYS.forEach(key => {
      const sel = document.querySelector(`#formSections [data-k="${key}"]`);
      if (!sel) return;
      if (![...sel.options].some(op => op.value === o.name)) sel.appendChild(new Option(o.name, o.name));
    });
  });
}
/* Custom (Admin) options use optionScheduleCfg - M0 then every <interval> months, unlimited */
function femaleOnlyOptions() {
  return (WORK_CFG.options || []).filter(o => o.femaleOnly).map(o => o.name);
}
function applyOptionSexRule() {
  const sex = String(document.querySelector('#formSections [data-k="prepSex"]')?.value || '');
  const isMale = /^m/i.test(sex);
  const femaleOnly = femaleOnlyOptions();
  OPT_KEYS.forEach(key => {
    const sel = document.querySelector(`#formSections [data-k="${key}"]`);
    if (!sel) return;
    [...sel.options].forEach(o => { if (femaleOnly.some(n => o.text === n)) o.hidden = isMale; });
    if (isMale && femaleOnly.some(n => sel.value === n)) sel.value = '';
  });
}
/* "Other, specify" - show a free-text input whenever an Other option is chosen */
const OTHER_RE = /other|autre|specif|precis/i;
function prepOtherCheck(el) {
  const k = el.dataset?.k;
  // single-select
  if (el.tagName === 'SELECT' && k) {
    const transferIn = k === 'prepVisitType' && /transfer in/i.test(el.value);
    const isOther = OTHER_RE.test(el.value) || transferIn;
    let inp = el.parentElement.querySelector(`input[data-k="${k}Other"]`);
    if (isOther && !inp) {
      inp = document.createElement('input');
      inp.type = 'text'; inp.dataset.k = k + 'Other';
      inp.placeholder = transferIn ? 'Facility client came from / Établissement d\'origine'
        : (k === 'prepClientOutcome' ? 'Facility transferred to / Établissement destinataire' : 'Specify / Précisez…');
      inp.style.marginTop = '4px';
      const saved = window._otherValues?.[k + 'Other'];
      if (saved) inp.value = saved;
      el.parentElement.appendChild(inp);
    }
    if (inp && !isOther) inp.remove();
    return;
  }
  // multiselect (checkbox inside .multi-check)
  if (el.type === 'checkbox') {
    const box = el.closest('.multi-check');
    if (!box) return;
    const kk = box.dataset.k;
    const anyOther = [...box.querySelectorAll('input:checked')].some(i => OTHER_RE.test(i.value));
    let inp = box.parentElement.querySelector(`input[data-k="${kk}Other"]`);
    if (anyOther && !inp) {
      inp = document.createElement('input');
      inp.type = 'text'; inp.dataset.k = kk + 'Other';
      inp.placeholder = 'Specify / Précisez…'; inp.style.marginTop = '4px'; inp.style.width = '100%';
      const saved = window._otherValues?.[kk + 'Other'];
      if (saved) inp.value = saved;
      box.parentElement.appendChild(inp);
    }
    if (inp && !anyOther) inp.remove();
  }
}
/* Gate tabs: registered clients skip Part 1 (already enrolled); new clients see it first.
   HIV-positive keeps clinical tabs hidden in both cases. */
const isDiscVisitType = () => /discontinuation/i.test(document.querySelector('#formSections [data-k="prepVisitType"]')?.value || '');
function setPrepTabsVisible(show) {
  const registered = !!window._clientRegistered;
  const part1Hidden = registered && !window._editPart1;
  const pos = hivPositiveNow();
  /* Chosen option not in stock - the Initiation/Follow-up & outcome tab does not
     apply; only the not-offered reason (Eligibility tab) is captured. */
  const noAvail = /^n\b/i.test(document.querySelector('#formSections [data-k="prepOptionAvailable"]')?.value || '');
  document.querySelectorAll('#page-visit .tab-bar button').forEach(b => {
    if (b.dataset.tab === 'general') { b.style.display = part1Hidden ? 'none' : ''; return; }
    // Discontinuation tab only when the visit type is Discontinuation
    if (b.dataset.tab === 'discontinuation') { b.style.display = (show && isDiscVisitType()) ? '' : 'none'; return; }
    /* HIV positive locks the record, but Eligibility screening stays reachable - it
       holds the HIV result picks, which must remain correctable. */
    if (pos && b.dataset.tab === 'elig') { b.style.display = show ? '' : 'none'; return; }
    if (b.dataset.tab === 'follow' && noAvail) { b.style.display = 'none'; return; }
    b.style.display = (show && !pos) ? '' : 'none';
  });
  const btn = document.getElementById('editPart1Btn');
  if (btn) btn.style.display = part1Hidden ? '' : 'none';
  const active = document.querySelector('#page-visit .tab-bar button.active');
  if (show && active && active.style.display === 'none') {
    const tgt = document.querySelector(`#page-visit .tab-bar button[data-tab="${pos || noAvail ? 'elig' : 'visitdet'}"]`);
    if (tgt && tgt.style.display !== 'none') showTab(tgt.dataset.tab, tgt);
  }
  if (part1Hidden && (show && !pos)) {
    // If the hidden Part 1 is the active tab, jump to Visit details
    if (active?.dataset.tab === 'general') {
      const vd = document.querySelector('#page-visit .tab-bar button[data-tab="visitdet"]');
      if (vd) showTab('visitdet', vd);
    }
  } else if (!registered && !show && active && active.dataset.tab !== 'general') {
    // Gate locked - Part 1 is the only usable tab, make sure it is the active one
    const g = document.querySelector('#page-visit .tab-bar button[data-tab="general"]');
    if (g) showTab('general', g);
  }
}
// Re-open Part 1 - General details for editing (it is hidden once the client has saved details)
function editPart1() {
  window._editPart1 = true;
  prepTabsGate();
  const g = document.querySelector('#page-visit .tab-bar button[data-tab="general"]');
  if (g) showTab('general', g);
}
function prepHivPositive(v) {
  v = String(v || '');
  return /Positif|Positive/i.test(v) && !/N(é|e)gatif|Negative/i.test(v);
}
/* Every place an HIV result can be picked on the form. */
const HIV_POS_KEYS = ['prepHivTestResult', 'finalHivResult', 'repeatHivResult', 'prepDiscHivResult'];
function hivPositiveNow() {
  const gv = k => document.querySelector(`#formSections [data-k="${k}"]`)?.value || '';
  return HIV_POS_KEYS.some(k => prepHivPositive(gv(k)));
}
/* HIV positive → the visit record is dead: everything except the HIV result
   fields themselves is locked until the result is corrected. Elements carry
   data-hivLock so the lock only re-enables what IT disabled (the weight-rule
   lock and friends stay untouched). */
function applyHivPosFormLock() {
  const pos = hivPositiveNow();
  const isHivEl = el => {
    const host = el.dataset.k ? el : el.closest('[data-k]');
    /* the result select and its "Other" companion stay editable, so a
       mistaken pick can be undone. */
    return !!host && HIV_POS_KEYS.some(k => host.dataset.k === k || host.dataset.k.startsWith(k));
  };
  document.querySelectorAll('#formSections input, #formSections select, #formSections textarea, #formSections button')
    .forEach(el => {
      if (isHivEl(el)) return;
      if (pos) { if (!el.disabled) el.dataset.hivLock = '1'; el.disabled = true; }
      else if (el.dataset.hivLock) { el.disabled = false; delete el.dataset.hivLock; }
    });
  /* Related forms that post actions for this client: prescription, lab
     orders, rapid results. Exit and orientation stay usable - both are part
     of the correct HIV+ pathway. */
  ['pharmSendRx', 'sendEligLabOrders', 'saveRapidLabs'].forEach(fn => {
    document.querySelectorAll(`button[onclick*="${fn}"]`).forEach(b => {
      b.disabled = pos;
      b.style.opacity = pos ? '.45' : '';
      b.style.cursor = pos ? 'not-allowed' : '';
      b.title = pos ? 'HIV positive - use the transfer dialog to refer the client to HIV Care.' : '';
    });
  });
}
/* Save gate - a PrEP visit record must not be saved while:
   - any HIV result on the form is Positive (refer to HIV Care instead), or
   - the selected PrEP option failed its specific eligibility check (pick another option). */
/* General details: every field is mandatory except Phone #2 and Comment /
   Observation - the record cannot save until Part 1 is complete. */
function generalMissing() {
  const sec = SECTIONS.find(s => s.tab === 'general');
  if (!sec) return 0;
  return sec.fields.map(f => f[0]).filter(k => k !== 'prepPhoneSecondary' && k !== 'prepGeneralComment')
    .filter(k => !String(document.querySelector(`#formSections [data-k="${k}"]`)?.value || '').trim()).length;
}
/* Non-eligibility conditions that close the visit through the Other-services flow.
   HIV positive is excluded - it has its own transfer path. */
function prepNonEligibleReason() {
  if (hivPositiveNow()) return '';
  const gv = k => document.querySelector(`#formSections [data-k="${k}"]`)?.value || '';
  const w = parseFloat(gv('prepCurrentWeight') || gv('prepBaselineWeight'));
  if (!isNaN(w) && w > 0 && w < 35) return 'weight below 35 kg';
  const age = parseFloat(gv('prepCurrentAge') || gv('prepAge'));
  if (!isNaN(age) && age > 0 && age < 15) return 'under 15 years of age';
  if (/^n\b/i.test(gv('prepInsuranceEligible'))) return 'not eligible for insurance';
  if (/yes|oui|^1\./i.test(gv('prepRecentHivExposure'))) return 'recent condomless exposure <72h - PEP indicated';
  const flag = gv('prepOptionIneligible'), opt = gv('prepSelectedOption');
  if (flag && (!opt || opt === flag || opt.startsWith(flag))) return `not eligible for ${flag.replace(/^\d+\.\s*/, '')}`;
  if (/^N\s*-?\s*No/i.test(gv('prepEligibilityStatus'))) return 'screened not eligible';
  return '';
}
function saveBlockReason() {
  const gv = k => document.querySelector(`#formSections [data-k="${k}"]`)?.value || '';
  if (hivPositiveNow()) {
    return '⛔ HIV POSITIVE - this record cannot be saved. Use the transfer dialog to refer the client to HIV Care.';
  }
  const miss = generalMissing();
  if (miss) {
    return `⛔ General details incomplete - ${miss} required field(s) still empty. All General details fields are mandatory except Phone #2.`;
  }
  const ne = prepNonEligibleReason();
  if (ne && !window._neDone) {
    return `⛔ Not eligible for PrEP (${ne}) - record the other services provided to close this visit.`;
  }
  return '';
}
function applySaveGate() {
  const reason = saveBlockReason();
  document.querySelectorAll('button[onclick*="saveRecord"]').forEach(b => {
    b.disabled = !!reason;
    b.style.opacity = reason ? '.45' : '';
    b.style.cursor = reason ? 'not-allowed' : '';
    b.title = reason.replace(/^⛔\s*/, '');
  });
  const w = document.getElementById('saveBlockWarn');
  if (w) { w.style.display = reason ? '' : 'none'; w.textContent = reason; }
  applyHivPosFormLock();
}
function prepTabsGate() {
  const saved = !!document.getElementById('editRecordId').value || !!window._part1Saved || !!window._clientRegistered;
  setPrepTabsVisible(saved);
  applySaveGate();
}
/* Chronic disease - ICD-11 search (shows when prepChronicDisease = Yes) */
const chronicSel = new Map();
function chronicToggle() {
  const v = document.querySelector('#formSections [data-k="prepChronicDisease"]')?.value || '';
  const w = document.getElementById('chronicWrap');
  if (w) w.style.display = /^y|yes|oui/i.test(v) ? '' : 'none';
}
let chronicT;
function chronicSearch(q) {
  clearTimeout(chronicT);
  const res = document.getElementById('chronicResults');
  if (!q || q.trim().length < 2) { if (res) res.style.display = 'none'; return; }
  chronicT = setTimeout(async () => {
    try {
      const j = await api('icd11&q=' + encodeURIComponent(q.trim()));
      const items = j.results || [];
      res.innerHTML = items.length ? items.map(t => `<div style="padding:6px 10px;border-bottom:1px solid #f1f5f9;cursor:pointer;font-size:12px;" onmousedown="chronicAdd(${JSON.stringify(t).replaceAll('"','&quot;')})">${esc(t)}</div>`).join('') : '<div style="padding:8px;color:#94a3b8;font-size:12px;">No matches</div>';
      res.style.display = 'block';
    } catch (e) { res.innerHTML = '<div style="padding:8px;color:#94a3b8;font-size:12px;">Search unavailable</div>'; res.style.display = 'block'; }
  }, 300);
}
function chronicAdd(t) { chronicSel.set(t, t); document.getElementById('chronicResults').style.display = 'none'; document.getElementById('chronicQ').value = ''; chronicRender(); }
function chronicDel(t) { chronicSel.delete(t); chronicRender(); }
function chronicRender() {
  const host = document.getElementById('chronicChips');
  if (host) host.innerHTML = [...chronicSel.keys()].map(t => `<span style="display:inline-flex;align-items:center;gap:5px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:999px;padding:3px 9px;font-size:11.5px;font-weight:700;color:#1d4ed8;">${esc(t)}<b style="cursor:pointer;color:#be123c;" onclick="chronicDel(${JSON.stringify(t).replaceAll('"','&quot;')})">×</b></span>`).join('') || '<small style="color:#94a3b8;">Search & add chronic diseases…</small>';
}
function prepFieldCheck(el) {
  const k = el.dataset.k, v = String(el.value || '');
  prepOtherCheck(el);
  if (k === 'prepHivTestResult' || k === 'prepPreviousHivResult') {
    prepTabsGate();
    if (prepHivPositive(v)) { openHivPosModal(); }
  }
  if (k === 'prepRecentHivExposure' && /yes|oui|^1\./i.test(v)) {
    toast('Client NOT eligible for PrEP - recent condomless exposure <72h with PLHIV → propose PEP instead', true);
    offerOtherServices('recent condomless exposure <72h - PEP indicated');
  }
  if (k === 'prepBaselineWeight' || k === 'prepCurrentWeight' || k === 'weight') {
    if (!v || !applyWeightRule()) { _wVerifyVal = null; }
    else { openWeightVerifyModal(parseFloat(v)); }
  }
  // Eligibility status manually ruled out → offer the Other-services close-out
  if (k === 'prepEligibilityStatus') {
    delete el.dataset.autoN;   // manual pick - no longer owned by the weight rule
    if (/^N\s*-?\s*No/i.test(v)) offerOtherServices('screened not eligible');
  }
  if (k === 'prepAdherence') {
    const wrap = document.querySelector('#formSections [data-k="prepNonAdherenceReasons"]')?.closest('label');
    if (wrap) {
      const good = /^1|good|bien/i.test(v);
      wrap.style.display = good ? 'none' : '';
      if (good) { // clear reasons when adherence is good
        document.querySelectorAll('#formSections [data-k="prepNonAdherenceReasons"] input:checked')
          .forEach(i => { i.checked = false; });
      }
    }
  }
  if (k === 'prepSex') { applySexRules(); applyPregBfRules(); }
  if (k === 'prepChronicDisease') chronicToggle();
  if (k === 'prepDateOfBirth') {
    const dob = el.value;
    if (dob) {
      const age = Math.max(0, Math.floor((Date.now() - Date.parse(dob)) / 31557600000));
      const ca = document.querySelector('#formSections [data-k="prepCurrentAge"]');
      if (ca && !ca.value) ca.value = age;
      const pa = document.querySelector('#formSections [data-k="prepAge"]');
      if (pa) pa.value = age;
    }
  }
  if (k === 'prepSex') applyDvrSexRule();
  // Visit number automation - Rwanda MoH schedule per PrEP option
  if (k === 'prepVisitType' || k === 'prepVisitDate' || k === 'prepInitiationDate' || k === 'prepSelectedOption' || k === 'prepNewOption' || k === 'prepCurrentOption') autoVisitNumber();
  if (k === 'prepVisitPhase') applyVisitTypeRules();
  // LEN injection-site field follows the option in use
  if (['prepFollowupOption', 'prepCurrentOption', 'prepNewOption', 'prepSelectedOption'].includes(k)) applyLenSiteRule();
  // Appointment dates must fall on a working day - snap back otherwise
  if ((k === 'prepNextVisitDate' || k === 'nextAppointmentDate' || k === 'prepDiscNextAppt') && v && !isWorkingDay(v)) {
    const hol = closedReason(v);
    const snapped = snapToWorkingDay(v);
    el.value = snapped;
    toast(`${v} is ${hol ? 'closed (' + hol + ')' : 'a non-working day'} - moved to previous working day ${snapped}`, true);
  }
  // Selected PrEP option → open option-specific verification modal
  if (k === 'prepSelectedOption' && Object.keys(OPT_SPEC).some(key => v.startsWith(key))) { openOptionSpecModal(v); }
  if (k === 'prepSelectedOption') applyOptionAvailability();
  if (k === 'prepOptionAvailable') {
    applyOptionAvailability();
    if (/^y\b/i.test(v)) {
      // option in stock - continue to Initiation, Follow-up & outcome
      const fb = document.querySelector('#page-visit .tab-bar button[data-tab="follow"]');
      if (fb && fb.style.display !== 'none') showTab('follow', fb);
    } else if (/^n\b/i.test(v)) {
      toast('PrEP option not available - record the reason it was not offered (e.g. stock out).', true);
    }
  }
  const set = (key, val) => { const t = document.querySelector(`#formSections [data-k="${key}"]`); if (t) t.value = val; };
  // Visit type Discontinuation → outcome Stopped + open the discontinuation tab
  if (k === 'prepVisitType') {
    if (/discontinuation/i.test(v)) {
      set('prepClientOutcome', '2. Stopped');
      // PrEP option discontinued ← the option currently in use (1./2./3. normalised,
      // custom Admin options appended to the select)
      const discOpt = document.querySelector('#formSections [data-k="prepDiscOption"]');
      if (discOpt && !discOpt.value) {
        const cur = ['prepSelectedOption', 'prepNewOption', 'prepCurrentOption']
          .map(k2 => document.querySelector(`#formSections [data-k="${k2}"]`)?.value).find(x => x);
        if (cur) {
          const mapped = /^1|oral/i.test(cur) ? '1. Oral PrEP' : /^2|cab/i.test(cur) ? '2. CAB LA' : /^3|len/i.test(cur) ? '3. LEN' : cur;
          setSelVal(discOpt, mapped);
        }
      }
      applyDiscRules();
      prepTabsGate();
      const db = document.querySelector('#page-visit .tab-bar button[data-tab="discontinuation"]');
      if (db && db.style.display !== 'none') showTab('discontinuation', db);
    } else if (/lost to follow up tracing/i.test(v)) {
      // LTFU tracing → Follow-up & outcome, outcome Lost to follow up, comment = tracing notes
      set('prepClientOutcome', '3. Lost to follow up');
      prepTabsGate();
      const fb = document.querySelector('#page-visit .tab-bar button[data-tab="follow"]');
      if (fb && fb.style.display !== 'none') showTab('follow', fb);
      const cm = document.querySelector('#formSections [data-k="prepVisitComment"]');
      if (cm) { cm.placeholder = 'Tracing notes - attempts made, channel (phone/visit), result…'; cm.focus(); }
    } else { prepTabsGate(); }
    applyVisitTypeRules();
  }
  // Unscheduled-visit reason → point the user at the fields the form requires
  if (k === 'prepUnschedReason') {
    if (/side effect|injection-site/i.test(v)) {
      toast('Unscheduled visit - record the suspected side effect/injection-site reaction under Side effects (Code L).');
    } else if (/hiv exposure/i.test(v)) {
      toast('Possible HIV exposure - HIV test result today is required for an unscheduled visit.', true);
    }
  }
  // Baseline criteria inputs → recompute "Baseline criteria fulfilling PrEP option"
  if (['prepHivTestResult', 'prepRecentHivExposure', 'prepInsuranceEligible'].includes(k)) evalBaselineCriteria();
  // Insurance-ineligible → not eligible for PrEP → Other-services close-out
  if (k === 'prepInsuranceEligible' && /^n\b/i.test(v)) {
    offerOtherServices('not eligible for insurance');
  }
  // Discontinuation follow-up conditional sub-fields
  if (['prepDiscExposure', 'prepDiscRestart', 'prepDiscOption', 'prepDiscOnOral'].includes(k)) applyDiscRules();
  // Pregnancy / breastfeeding block - conditional sub-fields + infant age + LEN gestation rule
  if (['prepPregnancyStatus', 'prepBreastfeeding', 'prepPregnancyComplaint', 'prepInfantComplaint', 'prepBfMotherComplaint', 'prepInfantDob', 'prepLmpKnown'].includes(k)) applyPregBfRules();
  // LMP changed → recompute weeks of gestation (overwrite the derived value)
  if (k === 'prepLmpDate') {
    const wkEl2 = document.querySelector('#formSections [data-k="prepLenGestationWeeks"]');
    const lmp = Date.parse(v);
    if (wkEl2) wkEl2.value = v && !isNaN(lmp) ? Math.max(0, Math.floor((Date.now() - lmp) / 604800000)) : '';
    checkLenGestation();
  }
  if (['prepLenGestationWeeks', 'prepPregnancyStatus', 'prepSelectedOption', 'prepNewOption', 'prepCurrentOption'].includes(k)) checkLenGestation();
  // Follow-up status → client outcome (Code N)
  if (k === 'prepDiscStatus') {
    const m = [[/^1/, '2. Stopped'], [/^2/, '2. Stopped'], [/^3/, '1. Active'], [/^4/, '6. Seroconversion'],
      [/^5/, '4. Transferred out, specify'], [/^6/, '7. Refused'], [/^7/, '3. Lost to follow up'], [/^8/, '5. Died']]
      .find(([re]) => re.test(v));
    if (m) set('prepClientOutcome', m[1]);
  }
  // HIV positive → stop & refer to ART
  if ((k === 'finalHivResult' || k === 'repeatHivResult' || k === 'prepHivTestResult' || k === 'prepDiscHivResult') && /Positif|Positive|P - Positive/i.test(v) && !/Négatif|Negative|N - Negative/i.test(v)) {
    openHivPosModal();
    set('prepEligibilityStatus', 'N - No');
    set('prepIneligibilityReason', '2. Seroconversion');
    set('prepClientOutcome', '6. Seroconversion');
  }
  // Age restrictions - under 15 is not eligible for PrEP
  if ((k === 'prepCurrentAge' || k === 'prepAge' || k === 'prepDateOfBirth') && !hivPositiveNow()) {
    const a = k === 'prepDateOfBirth' && v
      ? Math.floor((Date.now() - Date.parse(v)) / 31557600000)
      : parseFloat(document.querySelector(`#formSections [data-k="${k}"]`)?.value || '');
    if (!isNaN(a) && a > 0 && a < 15) {
      prepAlert('Age restriction', 'Under 15 - not eligible for PrEP.');
      set('prepEligibilityStatus', 'N - No');
      offerOtherServices('under 15 years of age');
    }
  }
  // CrCl < 60 → not eligible for Oral PrEP
  if ((k === 'calculatedCrCl' || k === 'followupCrCl' || k === 'prepCreatinineClearance')) {
    const c = parseFloat(v);
    if (!isNaN(c) && c <= 60 && c > 0) { prepAlert('Renal alert', `CrCl ${c} ≤ 60 mL/min - not eligible for Oral PrEP.`); }
  }
  if (k === 'historyRenalDysfunction' && /^Y|Oui/i.test(v)) { prepAlert('Renal dysfunction', 'History of renal dysfunction - not eligible for Oral PrEP.'); }
  if (k === 'repeatHivResult' && /Positif|Positive/i.test(v)) { set('prepClientOutcome', '2. Stopped'); }
  applySaveGate();
}
/* HIV positive → transfer to HIV Care enrollment queue */
function openHivPosModal() {
  const name = document.querySelector('#formSections [data-k="prepClientName"]')?.value || '-';
  document.getElementById('hivPosName').textContent = name;
  document.getElementById('hivPosModal').style.display = 'flex';
}
function closeHivPosModal() { document.getElementById('hivPosModal').style.display = 'none'; }
async function confirmHivTransfer() {
  const d = collectForm();
  try {
    const j = await api('transfer-to-hiv', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        name: d.prepClientName || '', nida: d.prepUic || '', sex: d.prepSex || '',
        dob: d.prepDateOfBirth || '', phone: d.prepPhonePrimary || '',
      })
    });
    toast(j.alreadyQueued ? 'Client already in ARV queue' : 'Client transferred to ARV enrollment queue - HIV Care module');
  } catch (e) { toast('Transfer failed: ' + e.message, true); }
  // An existing PrEP client who seroconverted is also exited from the program
  const c = currentVisitClient();
  if (c) {
    try {
      await api('exit-client', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          clientKey: c.key, uic: c.uic || c.upid || '', name: c.name || '',
          exitType: 'seroconversion', exitDate: today(),
          notes: 'HIV test positive during PrEP visit - transferred to HIV care.',
        })
      });
      const oc = document.querySelector('#formSections [data-k="prepClientOutcome"]');
      if (oc) { oc.value = EXIT_MAP.seroconversion.outcome; prepOtherCheck(oc); scheduleAutoSave(); }
      toast(`${c.name || 'Client'} exited from PrEP - Seroconversion (sent to HIV Clinic)`);
      loadClients();
    } catch (e) { /* exit is best-effort - transfer already succeeded */ }
  }
  closeHivPosModal();
}
/* Weight < 35 kg → verify the measured value before ruling the client out */
let _wVerifyVal = null;
function openWeightVerifyModal(w) {
  if (_wVerifyVal === w) return;   // already asked for this value
  _wVerifyVal = w;
  document.getElementById('wVerifyText').innerHTML =
    `The entered weight is <b>${esc(String(w))} kg</b> - below the <b>35 kg</b> minimum for PrEP.<br>` +
    `Please verify the measured weight. If correct, the client is <b>not eligible</b> for PrEP and this visit will be closed.`;
  document.getElementById('wVerifyModal').style.display = 'flex';
}
function weightVerifyFix() {
  document.getElementById('wVerifyModal').style.display = 'none';
  const el = document.querySelector('#formSections [data-k="prepCurrentWeight"]')
    || document.querySelector('#formSections [data-k="prepBaselineWeight"]');
  if (el) { el.focus(); el.select?.(); }
}
function weightVerifyConfirm() {
  document.getElementById('wVerifyModal').style.display = 'none';
  offerOtherServices('weight below 35 kg');
}
/* Not eligible for PrEP → Other services (Code M from Follow-up & outcome).
   Used both from an open visit and from registration (insurance-ineligible). */
let _neCtx = 'visit', _neReason = '';
function offerOtherServices(reason) {
  if (window._neOffered || window._neDone) return;
  window._neOffered = true;
  openOtherSvcModal(reason, 'visit');
}
function openOtherSvcModal(reason, ctx) {
  _neCtx = ctx || 'visit'; _neReason = reason || '';
  const host = document.getElementById('otherSvcBody');
  host.innerHTML = OPT.codeM.map(o => `<label><input type="checkbox" value="${esc(o)}"/>${esc(o)}</label>`).join('');
  const other = document.getElementById('otherSvcOther');
  other.value = ''; other.style.display = 'none';
  host.onchange = () => {
    other.style.display = [...host.querySelectorAll('input:checked')].some(i => OTHER_RE.test(i.value)) ? '' : 'none';
  };
  document.getElementById('otherSvcReason').textContent = reason ? `Reason: ${reason}` : '';
  document.getElementById('otherSvcModal').style.display = 'flex';
}
function closeOtherSvcModal() { document.getElementById('otherSvcModal').style.display = 'none'; }
function otherSvcSkip() { window._neOffered = true; closeOtherSvcModal(); }
/* Map a non-eligibility reason to the closest Code E option */
function neReasonCode(reason) {
  if (/exposure|<72h|pep/i.test(reason || '')) return '7. Recent exposure/suspicion of acute HIV infection';
  return '11. Other, specify';
}
function otherSvcCollected() {
  const sel = [...document.querySelectorAll('#otherSvcBody input:checked')].map(i => i.value);
  const txt = document.getElementById('otherSvcOther').value.trim();
  if (txt) {
    const i = sel.findIndex(s => OTHER_RE.test(s));
    if (i >= 0) sel[i] = `${sel[i]} - ${txt}`; else sel.push(`8. Other, specify - ${txt}`);
  }
  return sel;
}
async function otherSvcSave() {
  const sel = otherSvcCollected();
  if (!sel.length) { toast('Pick at least one service, or press Skip.', true); return; }
  const txt = document.getElementById('otherSvcOther').value.trim();
  window._neDone = true;
  /* Registration context - no visit is open, so post a close-out record on the
     just-registered client. */
  if (_neCtx === 'reg') {
    const c = window._lastRegClient || {};
    try {
      await api('records', { method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: '', recordDate: today(), data: {
          prepClientName: c.name || '', prepUic: c.upid || c.nida || '', prepSex: c.sex || '',
          prepDateOfBirth: c.dob || '', prepPhonePrimary: c.phone || '',
          prepRegistrationDate: c.registrationDate || today(),
          prepEligibilityStatus: 'N - No',
          prepIneligibilityReason: neReasonCode(_neReason),
          prepClientOutcome: '2. Stopped',
          prepOtherServicesFollowup: sel,
        }}) });
      toast('Other services saved - client not eligible for PrEP.');
      loadRecords().then(renderRegister);
    } catch (e) { toast('Save failed: ' + e.message, true); }
    closeOtherSvcModal();
    return;
  }
  if (!formAnchored()) { toast('Pick a client first.', true); window._neDone = false; return; }
  // Visit context - write the services into Code M, then persist and close the visit
  const gv = k => document.querySelector(`#formSections [data-k="${k}"]`)?.value || '';
  const set = (k, v) => { const t = document.querySelector(`#formSections [data-k="${k}"]`); if (t) t.value = v; };
  set('prepEligibilityStatus', 'N - No');
  if (!gv('prepIneligibilityReason')) set('prepIneligibilityReason', neReasonCode(_neReason));
  set('prepClientOutcome', '2. Stopped');
  const box = document.querySelector('#formSections [data-k="prepOtherServicesFollowup"]');
  if (box) {
    box.querySelectorAll('input').forEach(i => { i.checked = sel.some(s => s === i.value || s.startsWith(i.value)); });
    const any = box.querySelector('input');
    if (any) prepOtherCheck(any);   // spawns the "Other, specify" input when needed
    const oth = box.parentElement.querySelector('input[data-k="prepOtherServicesFollowupOther"]');
    if (oth) oth.value = txt;
  }
  closeOtherSvcModal();
  try {
    const data = collectForm();
    const j = await api('records', { method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: document.getElementById('editRecordId').value, recordDate: data.prepVisitDate || today(), data }) });
    document.getElementById('editRecordId').value = j.id;
    const r = state.records.find(x => x.id === j.id);
    if (r) { r.data = data; r.recordDate = data.prepVisitDate || today(); }
    else state.records.push({ id: j.id, clientId: data.prepUic || '', recordDate: data.prepVisitDate || today(), data,
      clientName: data.prepClientName || '', clientSex: data.prepSex || '', clientDob: data.prepDateOfBirth || '' });
    if (window._serveTicket) {
      api('worklist/serve', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ ticketId: window._serveTicket }) }).catch(() => {});
      window._serveTicket = null;
    }
    toast('Other services saved - visit closed, client not eligible for PrEP.');
  } catch (e) { toast('Save failed: ' + e.message, true); }
  const eg = document.querySelector('#page-visit .tab-bar button[data-tab="elig"]');
  if (eg && eg.style.display !== 'none') showTab('elig', eg);
  setTimeout(resetForm, 1500);   // brief view of Eligibility screening, then the visit closes
}
/* Exit from care - exit types mapped to Code N outcomes */
const EXIT_MAP = {
  died: { outcome: '5. Died', label: 'Died' },
  lost: { outcome: '3. Lost to follow up', label: 'Lost to follow-up' },
  transfer: { outcome: '4. Transferred out, specify', label: 'Transfer out' },
  seroconversion: { outcome: '6. Seroconversion', label: 'Seroconversion (HIV+) - sent to HIV Clinic' },
  discontinuation: { outcome: '2. Stopped', label: 'Discontinuation' },
  refused: { outcome: '7. Refused', label: 'Refused' },
};
function currentVisitClient() {
  const key = document.getElementById('visitClientKey').value;
  return state.clients.find(x => x.key === key || x.uic === key) || null;
}

/* ---- Internal orientation (same flow as OPD service 1): queues the client on
   the chosen Medisoft service's worklist (clientts ticket) and logs the move in
   internal_transfers - the client stays in this module's care too. */
let _orientServices = null;
function openOrientModal() {
  const c = currentVisitClient();
  if (!c) { toast('Select a client first.', true); return; }
  document.getElementById('orientClientName').textContent = c.name || '-';
  document.getElementById('orientReason').value = '';
  document.getElementById('orientMsg').textContent = '';
  const sel = document.getElementById('orientService');
  sel.innerHTML = '<option value="">Loading services…</option>';
  document.getElementById('orientModal').style.display = 'flex';
  (async () => {
    try {
      if (!_orientServices) { const j = await api('services'); _orientServices = j.services || []; }
      sel.innerHTML = '<option value="">- Select service -</option>' + _orientServices.map(s => `<option value="${s.id}">${esc(s.name)}</option>`).join('');
    } catch (e) { sel.innerHTML = '<option value="">(services unavailable)</option>'; }
  })();
}
function closeOrientModal() { document.getElementById('orientModal').style.display = 'none'; }
async function confirmOrient() {
  const c = currentVisitClient();
  if (!c) { toast('Select a client first.', true); return; }
  const to = document.getElementById('orientService').value;
  const reason = document.getElementById('orientReason').value.trim();
  const msg = document.getElementById('orientMsg');
  if (!to) { msg.textContent = 'Choose the service to send this client to.'; return; }
  if (!reason) { msg.textContent = 'A reason is required for every orientation.'; return; }
  const btn = document.getElementById('orientGo'); btn.disabled = true;
  try {
    const j = await api('orient-client', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ clientId: c.medisoftId || 0, uic: c.uic || c.upid || '', name: c.name || '', toServiceId: to, reason })
    });
    toast(j.alreadyQueued ? `Client already on ${j.service} worklist (ticket #${j.ticket})` : `Oriented to ${j.service} - ticket #${j.ticket}. The client remains here too.`);
    closeOrientModal();
  } catch (e) { msg.textContent = 'Orientation failed: ' + e.message; }
  btn.disabled = false;
}
function openExitModal() {
  const c = currentVisitClient();
  if (!c) { toast('Select a client first.', true); return; }
  document.getElementById('exitClientName').textContent = c.name || '-';
  document.getElementById('exitType').value = '';
  document.getElementById('exitDestination').value = '';
  document.getElementById('exitDestWrap').style.display = 'none';
  document.getElementById('exitSeroNote').style.display = 'none';
  // Prefill current/recent HIV status from the open visit (today's result, else previous)
  const fv = k => document.querySelector(`#formSections [data-k="${k}"]`)?.value || '';
  document.getElementById('exitHivStatus').value = fv('prepHivTestResult') || fv('prepPreviousHivResult') || '';
  document.getElementById('exitHivStatusDate').value = fv('prepHivTestResult') ? (fv('prepVisitDate') || today()) : (fv('prepPreviousHivTestDate') || '');
  document.getElementById('exitDate').value = today();
  document.getElementById('exitNotes').value = '';
  exitFacilityList();
  document.getElementById('exitModal').style.display = 'flex';
}
function closeExitModal() { document.getElementById('exitModal').style.display = 'none'; }
function exitTypeChange() {
  const t = document.getElementById('exitType').value;
  document.getElementById('exitDestWrap').style.display = t === 'transfer' ? '' : 'none';
  document.getElementById('exitSeroNote').style.display = t === 'seroconversion' ? '' : 'none';
  if (t === 'transfer') document.getElementById('exitDestination').focus();
}
async function exitFacilityList() {
  const dl = document.getElementById('exitFacilityList');
  if (dl.dataset.loaded) return;
  try {
    const j = await api('facilities');
    dl.innerHTML = (j.facilities || []).map(f => `<option value="${esc(f.name)}"></option>`).join('');
    dl.dataset.loaded = '1';
  } catch (e) { /* free text still works */ }
}
async function confirmExit() {
  const c = currentVisitClient();
  if (!c) { toast('Select a client first.', true); return; }
  const type = document.getElementById('exitType').value;
  if (!EXIT_MAP[type]) { toast('Choose the exit type.', true); return; }
  const destination = document.getElementById('exitDestination').value.trim();
  if (type === 'transfer' && !destination) { toast('Specify where the client is going.', true); return; }
  const exitDate = document.getElementById('exitDate').value || today();
  if (!confirm(`Exit ${c.name || 'this client'} from the PrEP program (${EXIT_MAP[type].label})?`)) return;
  try {
    await api('exit-client', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        clientKey: c.key, uic: c.uic || c.upid || '', name: c.name || '',
        exitType: type, exitDate, destination,
        hivStatus: document.getElementById('exitHivStatus').value,
        hivStatusDate: document.getElementById('exitHivStatusDate').value,
        notes: document.getElementById('exitNotes').value.trim(),
      })
    });
    // reflect the exit on the open visit form
    const oc = document.querySelector('#formSections [data-k="prepClientOutcome"]');
    if (oc) {
      oc.value = EXIT_MAP[type].outcome;
      prepOtherCheck(oc);
      const o = oc.parentElement.querySelector('input[data-k="prepClientOutcomeOther"]');
      if (o) o.value = destination;
    }
    const vd = document.querySelector('#formSections [data-k="prepVisitDate"]');
    if (vd && !vd.value) vd.value = exitDate;
    scheduleAutoSave();
    toast(`Client exited from PrEP care - ${EXIT_MAP[type].label}`);
    closeExitModal();
    await loadRecords(); await loadClients();
  } catch (e) { toast('Exit failed: ' + e.message, true); }
}
function prepAutoCalc() {
  const gv = (k) => parseFloat(document.querySelector(`#formSections [data-k="${k}"]`)?.value || '');
  const w = gv('weight'), h = gv('height');
  const bmiEl = document.querySelector('#formSections [data-k="bmi"]');
  if (bmiEl && w && h) bmiEl.value = (w / Math.pow(h / 100, 2)).toFixed(1);
  // adherence % from pill counts
  const tk = gv('pillsTaken'), rm = gv('pillsRemaining');
  const sc = document.querySelector('#formSections [data-k="adherenceScore"]');
  if (sc && !isNaN(tk) && !isNaN(rm) && (tk + rm) > 0) sc.value = Math.round((tk / (tk + rm)) * 100);
  // age (auto-generated) from date of birth
  const dobEl = document.querySelector('#formSections [data-k="prepDateOfBirth"]');
  const ageEl = document.querySelector('#formSections [data-k="prepAge"]');
  if (ageEl && dobEl && dobEl.value) {
    const dob = new Date(dobEl.value);
    if (!isNaN(dob.getTime())) {
      const now = new Date();
      let age = now.getFullYear() - dob.getFullYear();
      if (now.getMonth() < dob.getMonth() || (now.getMonth() === dob.getMonth() && now.getDate() < dob.getDate())) age--;
      ageEl.value = age >= 0 ? age : '';
    } else {
      ageEl.value = '';
    }
  }
}
function buildForm() {
  const host = document.getElementById('formSections');
  host.innerHTML = SECTIONS.map(sec => `
    <div class="form-section" data-sec="${sec.tab}"${sec.tab !== 'general' ? ' style="display:none"' : ''}>
      <h3>${sec.title}</h3>
      <div class="field-grid">${sec.fields.map(([k, label, type, opt]) => {
        const ro = (k === 'prepAge' || k === 'bmi' || k === 'prepInfantAgeMonths' || k === 'prepBaselineCriteria') ? ' readonly' : '';
        const req = sec.tab === 'general' && k !== 'prepPhoneSecondary' && k !== 'prepGeneralComment';
        const mark = req ? ' <span class="required">*</span>' : '';
        const reqAttr = req ? ' required' : '';
        if (type === 'textarea') return `<label class="full">${esc(label)}${mark}<textarea data-k="${k}"${reqAttr}></textarea></label>`;
        if (type === 'select') return `<label${FIELD_WRAP_ID[k] ? ` id="${FIELD_WRAP_ID[k]}" style="display:none"` : ''}>${esc(label)}${mark}<select data-k="${k}"${reqAttr}><option value=""></option>${OPT[opt].map(o => `<option>${esc(o)}</option>`).join('')}</select></label>`;
        if (type === 'multiselect') return `<label class="full"${FIELD_WRAP_ID[k] ? ` id="${FIELD_WRAP_ID[k]}" style="display:none"` : ''}>${esc(label)}${mark}<div class="multi-check" data-k="${k}">${OPT[opt].map(o => `<label><input type="checkbox" value="${esc(o)}"/>${esc(o)}</label>`).join('')}</div></label>`;
        if (type === 'labtable') return `<label class="full">${esc(label)}${mark}<div data-k="${k}" data-labtable="${opt}"></div></label>`;
        if (type === 'labcatalog') return `<label class="full">${esc(label)}<div data-k="${k}" id="labCatalogBox"><div class="empty-state">Loading lab catalog…</div></div></label>`;
        if (type === 'laborders') return `<label class="full">${esc(label)}<div data-k="${k}" id="labOrdersBox"><div style="display:flex;justify-content:flex-end;margin-bottom:6px;"><button class="btn btn-secondary" type="button" style="font-size:11px;padding:4px 10px;" onclick="refreshLabOrders()">🔄 Refresh results</button></div><div id="labOrdersInner"><div class="empty-state">Pick a client to see lab orders.</div></div></div></label>`;
        if (type === 'rxbutton') return `<label class="full">${esc(label)}<div data-k="${k}"><button class="btn btn-primary" type="button" style="font-size:12px;" onclick="openRxModal()">📝 Prescribe medicine / Prescrire</button><small style="display:block;color:#94a3b8;margin-top:4px;">Opens the prescription dialog - sends med orders to the pharmacy queue.</small></div></label>`;
        if (type === 'labpanel') return `<label class="full">${esc(label)}<div data-k="${k}" id="eligLabsBox" style="border:1px solid #e2e8f0;border-radius:10px;padding:10px;background:#f8fafc;"><div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;"><small style="font-weight:800;color:#475569;">Auto-loaded from the lab - used in option eligibility checks</small><span style="display:flex;gap:6px;"><button class="btn btn-secondary" type="button" style="font-size:10px;padding:3px 8px;" onclick="openRapidLabModal()">⚡ Rapid tests</button><button class="btn btn-secondary" type="button" style="font-size:10px;padding:3px 8px;" onclick="openEligLabModal()">🧪 Order lab tests</button><button class="btn btn-secondary" type="button" style="font-size:10px;padding:3px 8px;" onclick="renderEligLabs(true)">🔄</button></span></div><div id="eligLabsInner"><div class="empty-state" style="padding:8px;">Pick a client to load lab results.</div></div></div></label>`;
        if (type === 'chronicsearch') return `<label class="full" style="display:none" id="chronicWrap">${esc(label)}<div data-k="${k}" id="chronicBox"><div style="position:relative;"><input id="chronicQ" placeholder="Search ICD-11 diagnosis…" oninput="chronicSearch(this.value)" style="width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:13px;"/><div id="chronicResults" style="display:none;position:absolute;top:100%;left:0;right:0;z-index:40;max-height:220px;overflow:auto;background:#fff;border:1px solid #e2e8f0;border-radius:0 0 10px 10px;box-shadow:0 12px 30px rgba(15,23,42,.14);"></div></div><div data-chips id="chronicChips" style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;"></div></div></label>`;
        return `<label${FIELD_WRAP_ID[k] ? ` id="${FIELD_WRAP_ID[k]}" style="display:none"` : ''}>${esc(label)}${mark}<input type="${type || 'text'}" data-k="${k}"${ro}${reqAttr}/></label>`;
      }).join('')}</div>
    </div>`).join('');
  host.addEventListener('change', e => { if (e.target.dataset?.k || e.target.closest?.('.multi-check')) prepFieldCheck(e.target); });
  host.addEventListener('input', e => { if (e.target.dataset?.k) prepAutoCalc(); });
}
function showTab(tab, btn) {
  document.querySelectorAll('#formSections .form-section').forEach(s => { s.style.display = s.dataset.sec === tab ? '' : 'none'; });
  document.querySelectorAll('#page-visit .tab-bar button').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  if (tab === 'lab') initLabTab();
  if (tab === 'elig') renderEligLabs();
}
function collectForm() {
  const data = {};
  window._otherValues = {};
  document.querySelectorAll('#formSections [data-k]').forEach(el => {
    const k = el.dataset.k;
    if (k.endsWith('Other')) { window._otherValues[k] = el.value; return; } // specify inputs - collected, not sent as own field
    if (el.dataset.labtable) {
      const exams = LAB_EXAMS[el.dataset.labtable] || [];
      const rows = [];
      el.querySelectorAll('tbody tr').forEach((tr, i) => {
        const req = tr.querySelector('[data-exam-req]')?.checked;
        const res = tr.querySelector('[data-exam-res]')?.value || '';
        const dt = tr.querySelector('[data-exam-date]')?.value || '';
        if (req || res || dt) rows.push({ exam: exams[i] || '', requested: !!req, result: res, date: dt });
      });
      data[k] = rows;
    } else if (el.classList.contains('multi-check')) {
      data[k] = [...el.querySelectorAll('input:checked')].map(i => i.value);
    } else if (el.id === 'chronicBox') {
      data[k] = [...chronicSel.keys()];
    } else { data[k] = el.value; }
  });
  // Merge "Other, specify" free text into the option value so it saves/exports with the record
  Object.entries(window._otherValues).forEach(([key, text]) => {
    const base = key.slice(0, -5);
    const t = String(text || '').trim();
    if (!t) return;
    if (!(base in data) || data[base] === '') { data[key] = t; return; }
    if (Array.isArray(data[base])) {
      const i = data[base].findIndex(v => OTHER_RE.test(v));
      if (i >= 0) { data[base][i] = `${data[base][i]} - ${t}`; } else { data[base].push(`Other - ${t}`); }
    } else {
      data[base] = `${data[base]} - ${t}`;
    }
  });
  if (data.prepNextVisitDate) data.nextAppointmentDate = data.prepNextVisitDate; // appointments feed uses this key
  return data;
}
function fillForm(data) {
  window._otherValues = {};
  document.querySelectorAll('#formSections [data-k]').forEach(el => {
    const k = el.dataset.k;
    const v = data[k];
    if (el.dataset.labtable) {
      const rows = Array.isArray(v) ? v : [];
      el.querySelectorAll('tbody tr').forEach((tr, i) => {
        const row = rows[i] || {};
        const req = tr.querySelector('[data-exam-req]');
        const res = tr.querySelector('[data-exam-res]');
        const dt = tr.querySelector('[data-exam-date]');
        if (req) req.checked = !!row.requested;
        if (res) res.value = row.result || '';
        if (dt) dt.value = row.date || '';
      });
    } else if (el.id === 'chronicBox') {
      chronicSel.clear();
      (Array.isArray(v) ? v : []).forEach(t => chronicSel.set(t, t));
      chronicRender(); chronicToggle();
    } else if (el.classList.contains('multi-check')) {
      const arr = Array.isArray(v) ? v : [];
      el.querySelectorAll('input').forEach(i => {
        i.checked = arr.some(a => a === i.value || (OTHER_RE.test(i.value) && OTHER_RE.test(String(a))));
      });
      // restore appended specify text from an Other entry containing ' - '
      const hit = arr.find(a => OTHER_RE.test(String(a)) && String(a).includes(' - '));
      if (hit) window._otherValues[k + 'Other'] = String(hit).split(' - ').slice(1).join(' - ');
      prepOtherCheck(el.querySelector('input:checked') || el.querySelector('input') || el);
    } else {
      // restore appended specify text for selects saved as "option - text"
      if (el.tagName === 'SELECT' && v && ![...el.options].some(o => o.value === v) && String(v).includes(' - ')) {
        const [opt, ...rest] = String(v).split(' - ');
        el.value = opt;
        window._otherValues[k + 'Other'] = rest.join(' - ');
        prepOtherCheck(el);
      } else { el.value = v ?? ''; }
    }
  });
  // Restore hidden data-k fields that only exist once created at runtime
  // (option-ineligibility flag, modal-only spec fields) so saved records reload them
  Object.keys(data).forEach(k => {
    if (data[k] == null || typeof data[k] === 'object') return;
    if (!document.querySelector(`#formSections [data-k="${k}"]`)) {
      const h = document.createElement('input');
      h.type = 'hidden'; h.dataset.k = k; h.value = data[k];
      document.getElementById('formSections').appendChild(h);
    }
  });
}
function resetForm() {
  clearTimeout(_autoSaveTimer); autoSaveMark('');
  fillForm({});
  document.getElementById('editRecordId').value = '';
  document.getElementById('editBanner').textContent = '';
  document.getElementById('visitClientKey').value = '';
  document.getElementById('visitClientSearch').value = '';
  window._part1Saved = false;
  window._clientRegistered = false;
  window._editPart1 = false;
  window._neOffered = false; window._neDone = false; _wVerifyVal = null;
  setPrepTabsVisible(false);
  applySaveGate();
  applyVisitTypeRules();
  evalBaselineCriteria();
  applyOptionAvailability();
  showClientBanner(null);
  // defaults
  const d = (k, v) => { const el = document.querySelector(`#formSections [data-k="${k}"]`); if (el && !el.value) el.value = v; };
  d('prepRegistrationDate', today());
  d('prepVisitDate', today());
  d('prepEntryPoint', '1. ART services');
}
function searchVisitClients() {
  const q = document.getElementById('visitClientSearch').value.trim().toLowerCase();
  const box = document.getElementById('visitClientResults');
  if (!q) { box.style.display = 'none'; return; }
  const hits = state.clients.filter(c =>
    [c.name, c.uic, c.upid, c.key, c.medisoftId, c.nida, c.phone].join(' ').toLowerCase().includes(q)
  ).slice(0, 15);
  box.innerHTML = hits.length
    ? hits.map(c => `<div class="vc-hit" style="padding:8px 12px;border-bottom:1px solid #f1f5f9;cursor:pointer;" onmousedown="pickVisitClient('${esc(c.key)}')">
        <b>${esc(c.name)}</b> <small style="color:#64748b;">UIC ${esc(c.uic || '-')} · ${esc(c.sex || '')} · ${esc(c.dob || '')} · Client #${esc(c.medisoftId || c.key)}</small>
      </div>`).join('')
    : '<div style="padding:10px;color:#94a3b8;font-size:12px;">No matching client - use "+ Register New Patient".</div>';
  box.style.display = 'block';
}
function showClientBanner(c) {
  const b = document.getElementById('clientBanner');
  if (!b) return;
  if (!c) { b.style.display = 'none'; return; }
  const name = c.name || '';
  const initials = name.split(' ').map(w => w[0] || '').join('').slice(0, 2).toUpperCase() || '-';
  document.getElementById('clientBannerInitials').textContent = initials;
  document.getElementById('clientBannerName').textContent = name;
  const meta = [`UIC ${c.uic || '-'}`, c.sex || '', c.dob ? `DOB ${c.dob}` : '', c.phone ? `📞 ${c.phone}` : '', c.medisoftId ? `File #${c.medisoftId}` : ''].filter(Boolean).join('  ·  ');
  document.getElementById('clientBannerMeta').textContent = meta;
  b.style.display = 'flex';
}
// Part 1 (General details) is only skipped when the client already has a saved
// record carrying Part-1 identity fields - otherwise it must be completed first.
function clientHasPart1(c) {
  return state.records.some(r => {
    const k = r.data?.prepUic || r.clientId || r.id;
    if (k !== c.key && k !== c.uic) return false;
    const d = r.data || {};
    return !!(d.prepClientName && d.prepUic);
  });
}
function pickVisitClient(key) {
  const c = state.clients.find(x => x.key === key || x.uic === key);
  document.getElementById('visitClientResults').style.display = 'none';
  if (!c) return;
  document.getElementById('visitClientKey').value = c.key;
  document.getElementById('visitClientSearch').value = `${c.name} - ${c.uic || c.key}`;
  clearTimeout(_autoSaveTimer); autoSaveMark('');
  document.getElementById('editRecordId').value = ''; // picking a client = new visit, not editing
  window._part1Saved = false;
  window._editPart1 = false;
  window._neOffered = false; window._neDone = false; _wVerifyVal = null;
  window._clientRegistered = clientHasPart1(c); // has Part-1 details → hide Part 1; else complete it first
  showClientBanner(c);
  prefillClient();
  prepTabsGate();
  _latestLabsFor = ''; renderEligLabs(true);
}
function prefillClient() {
  const key = document.getElementById('visitClientKey').value;
  if (!key) return;
  const c = state.clients.find(x => x.key === key || x.uic === key);
  const rec = [...state.records].reverse().find(r => (r.data?.prepUic || r.clientId || r.id) === key || (c && (r.data?.prepUic === c.uic)));
  const d = rec?.data || {};
  // Registered-client data always wins for identity fields (UPID → UIC, address, DOB, sex)
  const base = {
    prepClientKey: c?.key || d.prepClientKey,
    prepClientName: c?.name || d.prepClientName,
    prepUic: c?.upid || c?.uic || d.prepUic,
    prepSex: c?.sex || d.prepSex,
    prepDateOfBirth: c?.dob || d.prepDateOfBirth,
    prepPhonePrimary: c?.phone || d.prepPhonePrimary,
    prepResidenceProvince: c?.province || d.prepResidenceProvince,
    prepResidenceDistrict: c?.district || d.prepResidenceDistrict,
    prepResidenceSector: c?.sector || d.prepResidenceSector,
    prepResidenceCell: c?.cell || d.prepResidenceCell,
    prepResidenceVillage: c?.village || d.prepResidenceVillage,
    prepRegistrationDate: c?.registrationDate || d.prepRegistrationDate,
    prepRegistrationNumber: c?.medisoftId || c?.registrationNumber || d.prepRegistrationNumber,
  };
  fillForm({ ...d, ...base });
  // New visit → today's date; age auto-computed from the client's DOB
  const setV = (k, v) => { const el = document.querySelector(`#formSections [data-k="${k}"]`); if (el) el.value = v; };
  const setIfEmpty = (k, v) => { const el = document.querySelector(`#formSections [data-k="${k}"]`); if (el && !el.value) el.value = v; };
  setV('prepVisitDate', today());
  setIfEmpty('prepEntryPoint', '1. ART services'); // default Code A
  const dobA = base.prepDateOfBirth;
  if (dobA) {
    const age = Math.max(0, Math.floor((Date.now() - Date.parse(dobA)) / 31557600000));
    setV('prepCurrentAge', age); setV('prepAge', age);
  }
  if (!document.querySelector('#formSections [data-k="prepRegistrationDate"]')?.value) setV('prepRegistrationDate', today());
  // Auto-populate previous HIV result/test date from the client's most recent visit
  const lastHiv = [...state.records].reverse().find(r => {
    const k = r.data?.prepUic || r.clientId || r.id;
    return (k === key || (c && k === c.uic)) && r.data?.prepHivTestResult;
  });
  if (lastHiv) {
    const setIfEmpty = (k, v) => { const el = document.querySelector(`#formSections [data-k="${k}"]`); if (el && !el.value && v) el.value = v; };
    setIfEmpty('prepPreviousHivResult', lastHiv.data.prepHivTestResult);
    setIfEmpty('prepPreviousHivTestDate', lastHiv.data.prepVisitDate || lastHiv.recordDate);
  }
  prepAutoCalc();
  applySexRules();
  applyWeightRule();
  applyLenSiteRule();
  applyDiscRules();
  applyPregBfRules();
  applyVisitTypeRules();
  evalBaselineCriteria();
  applyOptionAvailability();
  // Initiation date may live on an earlier record - pull it if the latest lacks it
  if (!document.querySelector('#formSections [data-k="prepInitiationDate"]')?.value) {
    const initRec = state.records.find(r => {
      const k = r.data?.prepUic || r.clientId || r.id;
      return (k === key || (c && k === c.uic)) && r.data?.prepInitiationDate;
    });
    if (initRec) setV('prepInitiationDate', initRec.data.prepInitiationDate);
  }
  // New visit → recompute the schedule fields (old record's values don't carry over)
  ['prepVisitNumber', 'prepMonthNumber', 'prepNextVisitDate'].forEach(k => {
    const e = document.querySelector(`#formSections [data-k="${k}"]`);
    if (e) { e.value = ''; delete e.dataset.suggested; }
  });
  autoVisitNumber();
  if (labState.loaded) refreshLabOrders();
  document.getElementById('editBanner').textContent = `Existing client - identity preloaded (UIC: ${base.prepUic || '-'})`;
}
/* ─────────────── Auto-save - debounced record save while a visit form is open ─────────────── */
let _autoSaveTimer = null, _saving = false, _autoSaveAgain = false;
let _autoSaveHide = null;
function autoSaveMark(txt, color) {
  const el = document.getElementById('autosaveStatus');
  if (el) { el.textContent = txt || ''; if (color) el.style.color = color; }
  const pill = document.getElementById('autosavePill');
  if (pill) {
    clearTimeout(_autoSaveHide);
    pill.textContent = txt || '';
    pill.style.display = txt ? 'block' : 'none';
    pill.style.background = color === '#be123c' ? '#be123c' : '#0f172a';
    if (txt && /^✓/.test(txt)) { _autoSaveHide = setTimeout(() => { pill.style.display = 'none'; }, 3000); }
  }
}
function formAnchored() {
  return !!(document.getElementById('editRecordId').value || document.getElementById('visitClientKey').value);
}
function scheduleAutoSave() {
  if (!formAnchored()) return;
  clearTimeout(_autoSaveTimer);
  autoSaveMark('Unsaved changes…');
  _autoSaveTimer = setTimeout(autoSaveRecord, 2500);
}
async function autoSaveRecord() {
  if (!formAnchored()) return;
  // Any non-eligibility → offer the Other-services close-out instead of saving an active visit
  if (!window._neDone) {
    const ne = prepNonEligibleReason();
    if (ne) { autoSaveMark(`Not eligible (${ne}) - choose other services to close the visit`, '#be123c'); offerOtherServices(ne); return; }
  }
  const blocked = saveBlockReason();
  if (blocked) { autoSaveMark(blocked.replace(/^⛔\s*/, 'Auto-save paused - '), '#be123c'); return; }
  if (_saving) { _autoSaveAgain = true; return; }
  _saving = true;
  autoSaveMark('Saving…', '#b45309');
  const data = collectForm();
  try {
    const j = await api('records', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: document.getElementById('editRecordId').value, recordDate: data.prepVisitDate || today(), data })
    });
    document.getElementById('editRecordId').value = j.id;
    window._part1Saved = true;
    window._clientRegistered = true;
    window._editPart1 = false;
    prepTabsGate();
    autoSaveMark('✓ Auto-saved ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }), '#15803d');
    if (window._serveTicket) {
      api('worklist/serve', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ ticketId: window._serveTicket }) }).catch(() => {});
      window._serveTicket = null;
    }
    const r = state.records.find(x => x.id === j.id);
    if (r) { r.data = data; r.recordDate = data.prepVisitDate || today(); }
    else state.records.push({ id: j.id, clientId: data.prepUic || '', recordDate: data.prepVisitDate || today(), data,
      clientName: data.prepClientName || '', clientSex: data.prepSex || '', clientDob: data.prepDateOfBirth || '' });
  } catch (e) {
    autoSaveMark('Auto-save failed: ' + e.message, '#be123c');
  } finally {
    _saving = false;
    if (_autoSaveAgain) { _autoSaveAgain = false; scheduleAutoSave(); }
  }
}

function editRecord(id) {
  const r = state.records.find(x => x.id === id);
  if (!r) return;
  clearTimeout(_autoSaveTimer); autoSaveMark('');
  window._neOffered = false; window._neDone = false; _wVerifyVal = null;
  // already closed through the Other-services flow → don't re-offer or block
  if (Array.isArray(r.data?.prepOtherServicesFollowup) && r.data.prepOtherServicesFollowup.length) window._neDone = true;
  document.querySelector('[data-page="visit"]').click();
  fillForm(r.data || {});
  document.getElementById('editRecordId').value = r.id;
  window._clientRegistered = !!(r.data?.prepClientName && r.data?.prepUic); // record has Part-1 details → skip Part 1
  window._editPart1 = false;
  prepTabsGate(); applySexRules(); applyWeightRule(); applyLenSiteRule(); applyDiscRules(); applyPregBfRules(); applyVisitTypeRules(); evalBaselineCriteria(); applyOptionAvailability();
  document.getElementById('editBanner').textContent = `Editing ${r.id}`;
}
/* Register → View: read-only summary of the saved visit record, grouped by form
   section. Multi-picks join with ';', "Other, specify" companions append in (). */
function viewRecord(id) {
  const r = (state.records || []).find(x => String(x.id) === String(id));
  const d = r?.data || {};
  const body = document.getElementById('viewRecBody');
  if (!r || !body) return;
  document.getElementById('viewRecTitle').textContent =
    `${d.prepClientName || 'Client'} - ${d.prepVisitType || 'Visit'} (${d.prepVisitDate || r.date || '-'})`;
  const SKIP = new Set(['prepEligLabs', 'prepChronicDiseaseList', 'prepPrescribeBtn', 'prepLabTests']);
  const fmt = k => {
    let v = d[k];
    if (v == null || v === '' || (Array.isArray(v) && !v.length)) return '';
    if (Array.isArray(v)) v = v.join('; ');
    if (typeof v === 'object') return '';
    const o = d[k + 'Other'];
    return String(v) + (o ? ' - ' + o : '');
  };
  body.innerHTML = SECTIONS.map(sec => {
    const rows = sec.fields.map(([k, label]) => {
      if (SKIP.has(k) || k.endsWith('Other')) return '';
      const v = fmt(k);
      return v ? `<tr><td style="padding:5px 10px;font-weight:600;color:#475569;width:44%;vertical-align:top;">${esc(label)}</td><td style="padding:5px 10px;">${esc(v)}</td></tr>` : '';
    }).join('');
    return rows ? `<div style="font-size:11px;font-weight:900;color:#0369a1;text-transform:uppercase;letter-spacing:.06em;margin:12px 0 4px;">${esc(sec.title)}</div><table style="width:100%;border-collapse:collapse;">${rows}</table>` : '';
  }).join('') || '<p class="empty-state">No data on this record.</p>';
  document.getElementById('viewRecModal').style.display = 'flex';
}
function closeViewRecModal() { const m = document.getElementById('viewRecModal'); if (m) m.style.display = 'none'; }
async function deleteRecord(id) {
  if (!confirm('Delete record ' + id + ' ?')) return;
  try { await api('records/delete', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id }) }); toast('Deleted'); await loadRecords(); renderRegister(); }
  catch (e) { toast(e.message, true); }
}
/* ─────────────── Client history - all of the client's visits in this service ─────────────── */
function clientHistoryRecords() {
  const key = document.getElementById('visitClientKey')?.value || '';
  if (!key) return [];
  const c = state.clients.find(x => x.key === key || x.uic === key);
  return state.records
    .filter(r => {
      const d = r.data || {};
      const rid = d.prepClientKey || d.prepUic || r.clientId || '';
      return rid === key || rid === c?.uic || rid === c?.key;
    })
    .sort((a, b) => (b.recordDate || '').localeCompare(a.recordDate || ''));
}
const HISTORY_COLS = [['Visit type','prepVisitType'],['Current option','prepCurrentOption'],['Initiation','prepInitiationDate'],['Outcome','prepClientOutcome'],['Next RV','prepNextVisitDate']];
async function openClientHistory() {
  const key = document.getElementById('visitClientKey')?.value || '';
  const c = state.clients.find(x => x.key === key || x.uic === key);
  if (!c) { toast('Pick a client first.', true); return; }
  document.getElementById('historyModal').style.display = 'flex';
  document.getElementById('historyClientInfo').innerHTML =
    `${esc(c.name)}  ·  <span style="color:#64748b;">UIC ${esc(c.uic || '-')} · ${esc(c.sex || '')} · DOB ${esc(c.dob || '-')} · File #${esc(c.medisoftId || c.key)}</span>`;
  const inner = document.getElementById('historyInner');
  inner.innerHTML = '<div class="empty-state">Loading history…</div>';
  try { await loadRecords(); } catch (e) {}
  const list = clientHistoryRecords();
  if (!list.length) { inner.innerHTML = '<div class="empty-state">No previous visits for this client in the PrEP service.</div>'; return; }
  const cell = v => esc(v == null || v === '' ? '—' : (Array.isArray(v) ? v.join('; ') : v));
  inner.innerHTML = `<table class="data-table"><thead><tr><th>#</th><th>Visit date</th>${HISTORY_COLS.map(x => `<th>${x[0]}</th>`).join('')}<th></th></tr></thead><tbody>` +
    list.map((r, i) => {
      const d = r.data || {};
      return `<tr>
        <td class="muted">${i + 1}</td>
        <td><b>${cell(r.recordDate || d.prepVisitDate)}</b></td>
        ${HISTORY_COLS.map(x => `<td>${cell(d[x[1]])}</td>`).join('')}
        <td><button class="btn btn-secondary" style="font-size:10px;padding:3px 8px;" onclick="document.getElementById('historyModal').style.display='none';editRecord('${esc(r.id)}')">Open</button></td>
      </tr>`;
    }).join('') + '</tbody></table>';
}

/* ─────────────── Register ─────────────── */
function filteredRegRecords() {
  const from = document.getElementById('regFrom').value;
  const to = document.getElementById('regTo').value;
  const q = (document.getElementById('regSearch').value || '').toLowerCase();
  return state.records.filter(r => {
    const d = r.recordDate || r.data?.prepVisitDate || '';
    if (from && d < from) return false;
    if (to && d > to) return false;
    if (q) {
      const s = `${r.clientName} ${r.patientName} ${r.clientId} ${r.data?.prepUic} ${r.data?.prepClientKey} ${r.data?.prepClientName}`.toLowerCase();
      if (!s.includes(q)) return false;
    }
    return true;
  });
}
function renderRegister() {
  const list = filteredRegRecords();
  const t = document.getElementById('registerTable');
  const cols = [['No.', null], ['Actions', null], ...REG_COLS];
  t.innerHTML = '<thead><tr>' + cols.map(c => `<th>${esc(c[0])}</th>`).join('') + '</tr></thead><tbody>' +
    (list.length ? list.map((r, i) => '<tr>' +
      `<td>${i + 1}</td>` +
      `<td><button class="btn btn-secondary" onclick="editRecord('${esc(r.id)}')">Edit</button> <button class="btn btn-secondary" onclick="viewRecord('${esc(r.id)}')">View</button></td>` +
      REG_COLS.map(([, fn]) => `<td>${esc(fn(r) ?? '')}</td>`).join('') + '</tr>').join('')
      : `<tr><td colspan="${cols.length}" class="empty-state">No records found.</td></tr>`) + '</tbody>';
}

/* ─────────────── Appointments ─────────────── */
const EXIT_OUTCOME_RE = /stop|lost|died|transfer|refus|seroconv|hiv clinic/i;
const isExitedClient = c => !!c && EXIT_OUTCOME_RE.test(c.outcome || '');
function prepOptionTaken(d) {
  return [d.prepSelectedOption, d.prepNewOption, d.prepCurrentOption, d.prepDiscOption, d.prepDiscPreferredOption]
    .map(v => String(v || '').trim()).find(v => v) || '';
}
function apptFmtDate(d) { return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; }
function apptAddDays(dateStr, days) {
  const d = new Date(dateStr + 'T00:00:00');
  d.setDate(d.getDate() + days);
  return apptFmtDate(d);
}
function apptPeriodChange() {
  const period = document.getElementById('apptPeriod')?.value || 'all';
  const t = today();
  let from = '', to = '';
  if (period === 'today') { from = t; to = t; }
  else if (period === 'week') {
    const dow = (new Date(t + 'T00:00:00').getDay() + 6) % 7; // Monday = 0
    from = apptAddDays(t, -dow); to = apptAddDays(t, 6 - dow);
  } else if (period === 'month') {
    from = t.slice(0, 8) + '01';
    const m = new Date(from + 'T00:00:00');
    m.setMonth(m.getMonth() + 1, 0);
    to = apptFmtDate(m);
  } else if (period === 'upcoming') { from = t; }
  else if (period === 'overdue') { to = apptAddDays(t, -1); }
  const f = document.getElementById('apptFrom'), e = document.getElementById('apptTo');
  if (f) f.value = from;
  if (e) e.value = to;
  renderAppointments();
}
function apptRangeChange() {
  const p = document.getElementById('apptPeriod');
  if (p) p.value = 'custom';
  renderAppointments();
}
function appointmentRows() {
  const latest = {}, optionByClient = {};
  state.records.forEach(r => {
    const d = r.data || {};
    const uic = d.prepUic || r.clientId || '';
    const c = (uic ? apptClient(uic) : null) || (d.prepClientKey ? apptClient(d.prepClientKey) : null);
    const name = c?.name || d.prepClientName || r.clientName || r.patientName || '';
    const dob = c?.dob || d.prepDateOfBirth || r.clientDob || '';
    const fallbackKey = (name && dob) ? `${name.toLowerCase().replace(/\s+/g, ' ').trim()}|${dob}` : (d.prepClientKey || uic || r.id);
    const groupKey = c?.key || c?.uic || fallbackKey;
    const option = prepOptionTaken(d);
    if (option && !optionByClient[groupKey]) optionByClient[groupKey] = option;
    const row = {
      key: groupKey,
      rv: d.nextAppointmentDate || d.prepNextVisitDate || '',
      visitDate: d.prepVisitDate || r.recordDate || '',
      name, uic: c?.uic || uic,
      phone: c?.phone || d.prepPhonePrimary || '',
      option,
      mn: d.prepMonthNumber || '',
      outcome: d.prepClientOutcome || c?.outcome || '',
      exited: isExitedClient(c),
    };
    // One row per client: the latest visit that actually scheduled an RV.
    // A later visit without an RV must not erase the appointment/trace signal.
    if (row.rv && (!latest[groupKey] || row.visitDate > latest[groupKey].visitDate)) latest[groupKey] = row;
  });
  const from = document.getElementById('apptFrom')?.value || '';
  const to = document.getElementById('apptTo')?.value || '';
  const mode = document.getElementById('apptDateMode')?.value || 'rv';
  const rows = Object.values(latest).filter(x => x.rv).map(x => ({ ...x, option: x.option || optionByClient[x.key] || '' }));
  return rows.filter(x => {
    const dt = mode === 'visit' ? x.visitDate : x.rv;
    if (from && (!dt || dt < from)) return false;
    if (to && (!dt || dt > to)) return false;
    return true;
  }).sort((a, b) => a.rv.localeCompare(b.rv) || a.visitDate.localeCompare(b.visitDate));
}
async function refreshAppointments() {
  await Promise.all([loadRecords(), loadClients()]);
  renderAppointments();
}
async function renderAppointments() {
  if (!state.clients.length) { try { await loadClients(); } catch (e) {} }
  const rows = appointmentRows();
  const t = document.getElementById('apptTable');
  t.innerHTML = '<thead><tr><th>#</th><th>Visit Date</th><th>Client</th><th>Phone</th><th>UIC</th><th>PrEP Option</th><th>Next RV</th><th>Month No.</th><th>Outcome</th><th>Actions</th></tr></thead><tbody>' +
    (rows.length ? rows.map((x, i) => `<tr><td>${i + 1}</td><td>${esc(x.visitDate)}</td><td>${esc(x.name)}</td><td>${esc(x.phone)}</td><td>${esc(x.uic)}</td><td>${esc(x.option)}</td><td><b>${esc(x.rv)}</b>${x.rv < today() ? ' <span class="outcome-chip off">overdue</span>' : ''}</td><td>${esc(x.mn)}</td><td>${esc(x.outcome)}</td>
      <td>${x.exited
        ? `<button class="btn" style="font-size:11px;padding:3px 9px;background:#059669;color:#fff;" onclick="apptResume('${esc(x.uic)}')">Resume</button>`
        : `<button class="btn btn-primary" style="font-size:11px;padding:3px 9px;" onclick="apptFollowUp('${esc(x.uic)}')">Follow up</button>
       <button class="btn btn-danger" style="font-size:11px;padding:3px 9px;" onclick="apptExit('${esc(x.uic)}')">Exit</button>`}</td></tr>`).join('')
      : '<tr><td colspan="10" class="empty-state">No appointments found for the selected period.</td></tr>') + '</tbody>';
}
async function apptResume(uic) {
  if (!state.clients.length) await loadClients();
  const c = apptClient(uic);
  if (!c) { toast('Client not found in the PrEP registry.', true); return; }
  if (!confirm(`Resume ${c.name} into the PrEP program?`)) return;
  try {
    await api('resume-client', { method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ clientKey: c.key, uic: c.uic, name: c.name, reason: 'Resumed from the Appointments list' }) });
    await Promise.all([loadClients(), loadRecords()]);
  } catch (e) { toast(e.message, true); return; }
  resetForm(); showPage('visit'); pickVisitClient(c.key);
  editPart1(); // force-open Part 1 - General details (hidden for registered clients)
  toast(`${c.name} resumed into PrEP - complete General details`);
}
function apptClient(uic) {
  if (uic === null || uic === undefined || String(uic).trim() === '') return null;
  const needle = String(uic), low = needle.toLowerCase();
  const idsOf = x => [x.uic, x.key, x.medisoftId, ...(x.keys || []), ...(x.medisoftIds || [])]
    .filter(v => v !== null && v !== undefined && String(v) !== '').map(String);
  return state.clients.find(x => idsOf(x).some(v => v === needle || v.toLowerCase() === low))
    || state.clients.find(x => String(x.uic).includes(needle) || String(x.key).includes(needle));
}
async function apptFollowUp(uic) {
  if (!state.clients.length) await loadClients();
  const c = apptClient(uic);
  if (!c) { toast('Client not found in the PrEP registry.', true); return; }
  resetForm(); showPage('visit'); pickVisitClient(c.key);
  const vt = document.querySelector('#formSections [data-k="prepVisitType"]');
  if (vt) { vt.value = '2. Follow up'; prepFieldCheck(vt); }
  toast(`Follow-up visit started for ${c.name}`);
}
async function apptExit(uic) {
  if (!state.clients.length) await loadClients();
  const c = apptClient(uic);
  if (!c) { toast('Client not found in the PrEP registry.', true); return; }
  resetForm(); showPage('visit'); pickVisitClient(c.key);
  openExitModal();
}

/* ─────────────── Reports ─────────────── */
/* ─────────────── Lab Report (all PrEP lab orders - like the Laboratory service) ─────────────── */
let labRepRows = [], labPanels = null, labSelKey = null;
async function loadLabReport() {
  const from = document.getElementById('labFrom')?.value || today().slice(0, 8) + '01';
  const to = document.getElementById('labTo')?.value || today();
  try {
    if (!labPanels) { try { const p = await api('lab-panels'); labPanels = p.panels || {}; } catch (e) { labPanels = {}; } }
    const j = await api(`lab-report&from=${from}&to=${to}`);
    labRepRows = j.rows || [];
    renderLabView();
  } catch (e) { toast(e.message, true); }
}
/* Lab workflow - mirror of the Medisoft laboratory service queue */
const LAB_VSTATUS = { pending: ['Pending', '#fef3c7', '#92400e'], progress: ['In progress', '#dbeafe', '#1d4ed8'], completed: ['Completed', '#d1fae5', '#065f46'], rejected: ['Rejected', '#fee2e2', '#be123c'] };
const LAB_REASONS = { no_sample: 'No sample or insufficient sample', no_reagents: 'No reagents', no_payment: 'Payment not made', other: 'Other' };
function labVLabel(s) { const [t, bg, c] = LAB_VSTATUS[s] || LAB_VSTATUS.pending; return `<span class="chip" style="background:${bg};color:${c};">${t}</span>`; }
function labVisitDerive(g) {
  if (g.rows.every(r => r.discharge === 2)) return 'completed';
  const open = g.rows.filter(r => r.status !== 'Rejected');
  if (open.length && open.every(r => r.examStatus === 'rejected')) return 'rejected';
  // auto-complete: every non-rejected exam has a result (pos/neg or comment-only)
  if (open.length && open.every(r => r.status === 'Resulted')) return 'completed';
  const vs = g.visitStatus || g.rows[0]?.visitStatus;
  if (vs === 'progress' || vs === 'completed' || g.rows.some(r => r.status === 'Resulted')) return 'progress';
  return 'pending';
}
let labCurView = 'results';
function labView(v) { labCurView = v; renderLabView(); }
function renderLabView() {
  document.querySelectorAll('[data-labview]').forEach(b => {
    const on = b.dataset.labview === labCurView;
    b.classList.toggle('btn-primary', on); b.classList.toggle('btn-secondary', !on);
  });
  const host = document.getElementById('labBody');
  if (!host) return;
  if (labCurView === 'results') {
    host.innerHTML = `<div style="display:grid;grid-template-columns:300px 1fr;gap:14px;align-items:start;">
      <div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;">
        <div style="padding:10px 12px;border-bottom:1px solid #e2e8f0;background:#f8fafc;">
          <input id="labSearch" placeholder="Name, file or service…" oninput="renderLabQueue()" style="width:100%;padding:7px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:12.5px;"/></div>
        <div id="labQueue" style="max-height:560px;overflow:auto;"></div></div>
      <div id="labWork" style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;min-height:300px;padding:18px;">
        <div style="text-align:center;padding:40px 10px;color:#94a3b8;"><div style="font-size:34px;">🧪</div>
          <h4 style="margin:8px 0 4px;color:#475569;">No patient selected</h4>
          <p style="font-size:12.5px;">Open a patient from the queue to see requested exams and enter results.</p></div></div></div>`;
    renderLabQueue();
    if (labSelKey) { const [c, d] = labSelKey.split('|'); labOpenVisit(c, d); }
    return;
  }
  if (labCurView === 'dashboard') { host.innerHTML = labDashHtml(); labDashCharts(); return; }
  if (labCurView === 'listing') { host.innerHTML = labTableHtml(labRepRows); return; }
  if (labCurView === 'resultsrpt') { host.innerHTML = labResultsRptHtml(); return; }
  if (labCurView === 'register') { host.innerHTML = labRegisterHtml(); return; }
  if (labCurView === 'byexam') { host.innerHTML = labByExamHtml(); return; }
  if (labCurView === 'exams') { host.innerHTML = '<div class="empty-state">Loading…</div>'; labExamsView(); return; }
}
function labGroups() {
  const groups = {};
  labRepRows.forEach(r => { const k = r.clientId + '|' + r.date; (groups[k] = groups[k] || { ...r, rows: [] }).rows.push(r); });
  return groups;
}
function labTableHtml(rows) {
  const badge = r => r.status === 'Rejected' ? `<span class="chip off">Rejected</span>`
    : r.status === 'Resulted' ? (r.result === 'Positive' ? `<span class="chip off">Positive</span>` : `<span class="chip">Resulted</span>`)
    : r.done ? `<span class="chip">Done</span>` : `<span class="chip" style="background:#fef3c7;color:#92400e;">Pending</span>`;
  return `<div class="table-wrap"><table class="data-table"><thead><tr><th>Date</th><th>Time</th><th>Patient</th><th>File</th><th>Sex</th><th>Exam</th><th>Qty</th><th>Price</th><th>Status</th><th>Result</th><th>By / time</th></tr></thead><tbody>` +
    (rows.length ? rows.map(r => `<tr><td>${esc(r.date)}</td><td>${esc((r.time || '').slice(11, 16))}</td>
      <td><b>${esc(r.patient)}</b></td><td>${esc(r.clientId)}</td><td>${esc(r.sex)}</td>
      <td>${esc(r.exam)}${r.rapid ? ' ⚡' : ''}</td><td>${r.qty}</td><td>${r.price}</td><td>${badge(r)}</td>
      <td>${esc(r.result || '-')}${r.resultComment ? ` <small style="color:#64748b;">(${esc(r.resultComment)})</small>` : ''}</td>
      <td><small>${esc(r.resultBy || '')}${r.resultTime ? ' · ' + esc(r.resultTime) : ''}</small></td></tr>`).join('')
    : '<tr><td colspan="11" class="empty-state">No lab orders in this period.</td></tr>') + '</tbody></table></div>';
}
let labCharts = [];
function labDashHtml() {
  const s = { orders: labRepRows.length, pending: 0, resulted: 0, rejected: 0, positive: 0, negative: 0, indeterminate: 0, clients: new Set(labRepRows.map(r => r.clientId)).size };
  labRepRows.forEach(r => {
    if (r.status === 'Resulted') { s.resulted++; if (r.result === 'Positive') s.positive++; else if (r.result === 'Negative') s.negative++; else s.indeterminate++; }
    else if (r.status === 'Rejected') { s.rejected++; } else { s.pending++; }
  });
  const cards = [['Orders', s.orders], ['Pending', s.pending], ['Resulted', s.resulted], ['Rejected', s.rejected], ['Positive', s.positive], ['Clients', s.clients]];
  return `<div class="stat-grid">${cards.map(([l, v]) => `<div class="stat-card"><div class="stat-num">${v}</div><div class="stat-lbl">${l}</div></div>`).join('')}</div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:14px;margin-top:14px;">
      <div class="form-section" style="margin:0;"><h3 style="font-size:13px;">Orders by status</h3><canvas id="labChStatus" height="220"></canvas></div>
      <div class="form-section" style="margin:0;"><h3 style="font-size:13px;">Result split</h3><canvas id="labChResult" height="220"></canvas></div>
      <div class="form-section" style="margin:0;grid-column:1/-1;"><h3 style="font-size:13px;">Top exams ordered</h3><canvas id="labChTop" height="90"></canvas></div>
      <div class="form-section" style="margin:0;grid-column:1/-1;"><h3 style="font-size:13px;">Daily trend</h3><canvas id="labChTrend" height="80"></canvas></div>
    </div>`;
}
function labDashCharts() {
  labCharts.forEach(c => c.destroy()); labCharts = [];
  const mk = (id, cfg) => { const el = document.getElementById(id); if (el && window.Chart) labCharts.push(new Chart(el, cfg)); };
  const status = { Pending: 0, Resulted: 0, Rejected: 0, Done: 0 };
  const results = { Positive: 0, Negative: 0, Indeterminate: 0 };
  const byExam = {}; const byDay = {};
  labRepRows.forEach(r => {
    status[r.status === 'Rejected' ? 'Rejected' : r.status === 'Resulted' ? 'Resulted' : r.done ? 'Done' : 'Pending']++;
    if (r.result) results[r.result] = (results[r.result] || 0) + 1;
    byExam[r.exam] = (byExam[r.exam] || 0) + 1;
    byDay[r.date] = (byDay[r.date] || 0) + 1;
  });
  mk('labChStatus', { type: 'doughnut', data: { labels: Object.keys(status), datasets: [{ data: Object.values(status),
    backgroundColor: ['#f59e0b', '#10b981', '#ef4444', '#6366f1'], borderWidth: 2 }] },
    options: { plugins: { legend: { position: 'right' } }, cutout: '58%' } });
  mk('labChResult', { type: 'bar', data: { labels: Object.keys(results), datasets: [{ data: Object.values(results),
    backgroundColor: ['#ef4444', '#10b981', '#f59e0b'], borderRadius: 6 }] },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
  const top = Object.entries(byExam).sort((a, b) => b[1] - a[1]).slice(0, 10);
  mk('labChTop', { type: 'bar', data: { labels: top.map(t => t[0].length > 22 ? t[0].slice(0, 22) + '…' : t[0]), datasets: [{ data: top.map(t => t[1]),
    backgroundColor: '#3b82f6', borderColor: '#1d4ed8', borderWidth: 1, borderRadius: 4, barPercentage: .9, categoryPercentage: .95 }] },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { ticks: { maxRotation: 45, minRotation: 30, autoSkip: false } } } } });
  const days = Object.keys(byDay).sort();
  mk('labChTrend', { type: 'line', data: { labels: days, datasets: [{ data: days.map(d => byDay[d]), label: 'Orders',
    borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,.12)', fill: true, tension: .3, pointRadius: 3 }] },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
}
/* Results report - per exam: Positive | Negative | Others | Total | Positivity% (lab manage_test_report.php) */
function labResultsRptHtml() {
  const per = {};
  labRepRows.forEach(r => {
    if (!r.result && !r.resultComment) return;
    const e = per[r.exam] = per[r.exam] || { pos: 0, neg: 0, oth: 0 };
    if (r.result === 'Positive') e.pos++;
    else if (r.result === 'Negative') e.neg++;
    else e.oth++;
  });
  const rows = Object.entries(per).sort((a, b) => (b[1].pos + b[1].neg + b[1].oth) - (a[1].pos + a[1].neg + a[1].oth));
  let tp = 0, tn = 0, to = 0;
  const body = rows.map(([e, s], i) => {
    const tot = s.pos + s.neg + s.oth; tp += s.pos; tn += s.neg; to += s.oth;
    const posPct = (s.pos + s.neg) ? Math.round(s.pos / (s.pos + s.neg) * 100) + '%' : '-';
    return `<tr><td class="muted">${i + 1}</td><td><b>${esc(e)}</b></td>
      <td style="text-align:right;color:#be123c;font-weight:700;">${s.pos || '·'}</td>
      <td style="text-align:right;color:#065f46;">${s.neg || '·'}</td>
      <td style="text-align:right;color:#b45309;">${s.oth || '·'}</td>
      <td style="text-align:right;"><b>${tot}</b></td><td style="text-align:right;">${posPct}</td></tr>`;
  }).join('');
  return `<div class="table-wrap"><table class="data-table"><thead><tr><th>#</th><th>Lab exam</th><th style="text-align:right;">Positive</th><th style="text-align:right;">Negative</th><th style="text-align:right;">Others</th><th style="text-align:right;">Total</th><th style="text-align:right;">Positivity</th></tr></thead>
    <tbody>${body || '<tr><td colspan="7" class="empty-state">No results in this period.</td></tr>'}</tbody>
    ${body ? `<tfoot><tr style="font-weight:800;background:#f8fafc;"><td colspan="2">Total</td><td style="text-align:right;">${tp}</td><td style="text-align:right;">${tn}</td><td style="text-align:right;">${to}</td><td style="text-align:right;">${tp + tn + to}</td><td style="text-align:right;">${tp + tn ? Math.round(tp / (tp + tn) * 100) + '%' : '-'}</td></tr></tfoot>` : ''}</table></div>
    <div style="font-size:11px;color:#94a3b8;margin-top:6px;">Positivity = positive ÷ (positive + negative).</div>`;
}
/* Register report - printable register: one row per patient visit, exam columns (lab register.php) */
function labRegisterHtml() {
  const groups = labGroups();
  const exams = [...new Set(labRepRows.map(r => r.exam))];
  const rows = Object.values(groups).sort((a, b) => a.date < b.date ? -1 : 1).map((g, i) => {
    const res = {}; g.rows.forEach(r => { res[r.exam] = r.result || (r.resultComment ? r.resultComment : (r.status === 'Rejected' ? 'Rejected' : '-')); });
    const tech = [...new Set(g.rows.map(r => r.resultBy).filter(Boolean))].join(', ');
    const age = g.dob ? Math.max(0, Math.floor((Date.parse(g.date) - Date.parse(g.dob)) / 31557600000)) : '';
    return `<tr><td class="muted">${i + 1}</td><td>${esc(g.date)}</td>
      <td><div style="font-weight:700;">${esc(g.patient)}</div><div style="font-size:11px;color:#64748b;">#${esc(g.clientId)}</div></td>
      <td>${esc(String(age))}</td><td>${esc(g.sex || '')}</td><td>${esc(g.insurance || '-')}</td>
      <td>${esc([g.sector, g.cell].filter(Boolean).join(' / ') || '-')}</td>
      ${exams.map(e => `<td style="font-size:12px;${res[e] === 'Positive' ? 'color:#be123c;font-weight:700;' : ''}">${res[e] ? esc(res[e]) : ''}</td>`).join('')}
      <td style="font-size:11px;">${esc(tech)}</td></tr>`;
  }).join('');
  return `<div class="toolbar" style="margin-bottom:8px;"><button class="btn btn-secondary" onclick="window.print()">🖨️ Print register</button></div>
    <div class="table-wrap" style="overflow-x:auto;"><table class="data-table"><thead><tr><th>#</th><th>Date</th><th>Patient</th><th>Age</th><th>Sex</th><th>Insurance</th><th>Sector / cell</th>${exams.map(e => `<th style="max-width:110px;white-space:normal;line-height:1.2;">${esc(e)}</th>`).join('')}<th>Lab tech</th></tr></thead>
    <tbody>${rows || '<tr><td colspan="20" class="empty-state">No lab visits in this period.</td></tr>'}</tbody></table></div>`;
}
/* Report by exam - pick ONE examination → line listing of patients (lab manage_other_report.php) */
let labByExamSel = '';
function labByExamHtml() {
  const exams = [...new Set(labRepRows.map(r => r.exam))].sort();
  if (!labByExamSel && exams.length) labByExamSel = exams[0];
  const rows = labRepRows.filter(r => !labByExamSel || r.exam === labByExamSel);
  const body = rows.map((r, i) => {
    const age = r.dob ? Math.max(0, Math.floor((Date.parse(r.date) - Date.parse(r.dob)) / 31557600000)) : '';
    return `<tr><td class="muted">${i + 1}</td><td>${esc(r.date)}</td><td>${esc((r.time || '').slice(11, 16))}</td>
      <td><b>${esc(r.patient)}</b></td><td>${esc(r.clientId)}</td><td>${esc(String(age))}</td><td>${esc(r.sex || '')}</td>
      <td>${esc(r.insurance || '-')}</td><td style="${r.result === 'Positive' ? 'color:#be123c;font-weight:700;' : ''}">${esc(r.result || (r.resultComment || '-'))}</td>
      <td><small>${esc(r.resultBy || '')}</small></td></tr>`;
  }).join('');
  return `<div class="toolbar" style="margin-bottom:8px;">
      <select id="labByExamSel" onchange="labByExamSel=this.value;renderLabView()" style="padding:7px 10px;border:1px solid #cbd5e1;border-radius:8px;min-width:260px;">
        ${exams.map(e => `<option${e === labByExamSel ? ' selected' : ''}>${esc(e)}</option>`).join('') || '<option value="">- no exams -</option>'}</select>
      <b style="font-size:13px;margin-left:8px;">${esc(labByExamSel || '-')}</b>
      <span style="font-size:12px;color:#64748b;">${rows.length} patient${rows.length === 1 ? '' : 's'}</span></div>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>#</th><th>Date</th><th>Time</th><th>Patient</th><th>File</th><th>Age</th><th>Sex</th><th>Insurance</th><th>Result</th><th>Lab tech</th></tr></thead>
    <tbody>${body || '<tr><td colspan="10" class="empty-state">No orders for this exam in the period.</td></tr>'}</tbody></table></div>`;
}
let labExamsData = null, labExamsMode = 'exam';
function labPreset(key) {
  const d = new Date(), f = x => x.toISOString().slice(0, 10);
  const mon = new Date(d.getFullYear(), d.getMonth(), 1);
  const dow = (d.getDay() + 6) % 7; // Mon=0
  const ranges = {
    today: [d, d],
    week: [new Date(d.getFullYear(), d.getMonth(), d.getDate() - dow), d],
    month: [mon, d],
    lastmonth: [new Date(d.getFullYear(), d.getMonth() - 1, 1), new Date(d.getFullYear(), d.getMonth(), 0)],
    quarter: [new Date(d.getFullYear(), Math.floor(d.getMonth() / 3) * 3, 1), d],
  };
  const [a, b] = ranges[key] || [d, d];
  document.getElementById('labFrom').value = f(a); document.getElementById('labTo').value = f(b);
  loadLabReport();
}
async function labExamsView() {
  const from = document.getElementById('labFrom')?.value || today().slice(0, 8) + '01';
  const to = document.getElementById('labTo')?.value || today();
  try {
    const j = await api(`lab-exams&from=${from}&to=${to}`);
    labExamsData = j;
    labExamsRender();
  } catch (e) { toast(e.message, true); }
}
function labExamsRender() {
  const j = labExamsData;
  if (!j) return;
  const fmt = n => Number(n || 0).toLocaleString();
  const ins = Object.keys(j.insurances || {});
  const S = j.summary || {};
  const period = j.from === j.to ? j.from : j.from + ' → ' + j.to;
  const maxQty = Math.max(1, ...Object.values(j.exams || {}).map(e => e.qty));
  // View 1: exam × insurance pivot
  const examRows = Object.entries(j.exams || {}).map(([id, e], i) => `<tr>
    <td class="muted">${i + 1}</td>
    <td><span style="display:inline-block;height:6px;border-radius:3px;background:#2563eb;width:${Math.max(4, Math.round(e.qty / maxQty * 60))}px;margin-right:6px;"></span><b>${esc(e.name)}</b></td>
    ${ins.map(n => `<td style="text-align:right;${j.cells?.[id]?.[n] ? '' : 'color:#cbd5e1;'}">${j.cells?.[id]?.[n] ? fmt(j.cells[id][n]) : '·'}</td>`).join('')}
    <td style="text-align:right;"><b>${fmt(e.qty)}</b></td><td style="text-align:right;">${fmt(e.amount)}</td></tr>`).join('');
  const examTable = `<table class="data-table"><thead><tr><th>#</th><th>Examination</th>${ins.map(n => `<th style="text-align:right;max-width:96px;white-space:normal;">${esc(n)}</th>`).join('')}<th style="text-align:right;">Total</th><th style="text-align:right;">Amount (RWF)</th></tr></thead>
    <tbody>${examRows || `<tr><td colspan="${4 + ins.length}" class="empty-state">No lab orders in this period.</td></tr>`}</tbody>
    ${examRows ? `<tfoot><tr style="font-weight:800;background:#f8fafc;"><td colspan="2">Total</td>${ins.map(n => `<td style="text-align:right;">${fmt(j.insurances[n].qty)}</td>`).join('')}<td style="text-align:right;">${fmt(S.qty)}</td><td style="text-align:right;">${fmt(S.amount)}</td></tr></tfoot>` : ''}</table>`;
  // View 2: by insurance
  const totQ = S.qty || 1;
  const insRows = Object.entries(j.insurances || {}).map(([n, v], i) => `<tr>
    <td class="muted">${i + 1}</td><td><b>${esc(n)}</b></td>
    <td style="text-align:right;">${v.patients}</td><td style="text-align:right;">${fmt(v.qty)}</td>
    <td style="text-align:right;">${Math.round(v.qty / totQ * 100)}%</td><td style="text-align:right;">${fmt(v.amount)}</td>
    <td style="text-align:right;">${v.patients ? fmt(Math.round(v.amount / v.patients)) : '·'}</td></tr>`).join('');
  const insTable = `<table class="data-table"><thead><tr><th>#</th><th>Insurance</th><th style="text-align:right;">Patients</th><th style="text-align:right;">Exams</th><th style="text-align:right;">Share</th><th style="text-align:right;">Amount (RWF)</th><th style="text-align:right;">Avg / patient</th></tr></thead>
    <tbody>${insRows || '<tr><td colspan="7" class="empty-state">No lab orders in this period.</td></tr>'}</tbody></table>`;
  document.getElementById('labBody').innerHTML = `
    <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-bottom:10px;">
      <b style="font-size:12.5px;">${period}</b><span style="color:#cbd5e1;">|</span>
      <span style="font-size:12px;"><b>${fmt(S.qty)}</b> exams</span>
      <span style="font-size:12px;"><b>${S.patients}</b> patients</span>
      <span style="font-size:12px;"><b>${S.exams}</b> exam types</span>
      <span style="font-size:12px;"><b>${S.insurances}</b> insurances</span><span style="color:#cbd5e1;">|</span>
      <span style="font-size:12px;">Amount <b>${fmt(S.amount)} RWF</b></span>
      <span style="margin-left:auto;display:flex;gap:5px;flex-wrap:wrap;">
        ${[['today', 'Today'], ['week', 'This week'], ['month', 'This month'], ['lastmonth', 'Last month'], ['quarter', 'This quarter']]
          .map(([k, l]) => `<button class="btn btn-secondary" style="font-size:11px;padding:4px 9px;" onclick="labPreset('${k}')">${l}</button>`).join('')}
        <span style="display:inline-flex;border:1px solid #cbd5e1;border-radius:8px;overflow:hidden;">
          <button style="font-size:11px;padding:4px 10px;border:0;cursor:pointer;${labExamsMode === 'exam' ? 'background:#2563eb;color:#fff;' : 'background:#fff;'}" onclick="labExamsMode='exam';labExamsRender()">By exam × insurance</button>
          <button style="font-size:11px;padding:4px 10px;border:0;cursor:pointer;${labExamsMode === 'insurance' ? 'background:#2563eb;color:#fff;' : 'background:#fff;'}" onclick="labExamsMode='insurance';labExamsRender()">By insurance</button>
        </span>
      </span></div>
    ${labExamsMode === 'exam' ? examTable : insTable}`;
}
function renderLabQueue() {
  const q = (document.getElementById('labSearch')?.value || '').toLowerCase();
  const groups = {};
  labRepRows.filter(r => !q || [r.patient, r.exam, r.clientId, r.result].join(' ').toLowerCase().includes(q))
    .forEach(r => { const k = r.clientId + '|' + r.date; (groups[k] = groups[k] || { ...r, rows: [] }).rows.push(r); });
  const order = { pending: 0, progress: 1, rejected: 2, completed: 3 };
  const keys = Object.keys(groups).sort((a, b) => (order[labVisitDerive(groups[a])] ?? 0) - (order[labVisitDerive(groups[b])] ?? 0));
  document.getElementById('labQueue').innerHTML = keys.length ? keys.map(k => {
    const g = groups[k];
    const v = labVisitDerive(g);
    const resulted = g.rows.filter(r => r.status === 'Resulted').length;
    return `<div onclick="labOpenVisit('${g.clientId}','${g.date}')" style="padding:10px 12px;border-bottom:1px solid #f1f5f9;cursor:pointer;${labSelKey === k ? 'background:#eff6ff;border-left:3px solid #2563eb;' : ''}">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
        <div style="min-width:0;"><b style="font-size:13px;">${esc(g.patient)}</b>
          <div style="font-size:11px;color:#64748b;">${esc(g.clientId)} · ${esc(g.date)} · ${g.rows.length} exam${g.rows.length > 1 ? 's' : ''}${resulted ? ' · ' + resulted + ' done' : ''}</div></div>
        ${labVLabel(v)}</div></div>`;
  }).join('') : '<div class="empty-state" style="padding:24px;color:#94a3b8;">No lab orders in this period.</div>';
}
/* Workbench - same flow as laboratory.php: receive → enter results per test → complete */
function labOpenVisit(clientId, date) {
  labSelKey = clientId + '|' + date;
  const g = { rows: labRepRows.filter(r => String(r.clientId) === String(clientId) && r.date === date) };
  if (!g.rows.length) return;
  const v = labVisitDerive(g);
  const p = g.rows[0];
  const received = v !== 'pending';
  const statusText = { pending: 'Ordered - not yet received in the lab', progress: 'Received - enter results below', completed: 'Visit completed', rejected: 'All examinations rejected' }[v];
  let body;
  if (!received) {
    // reception panel: list of tests + receive action
    body = `<div style="font-size:10px;font-weight:900;text-transform:uppercase;color:#64748b;margin-bottom:8px;">Requested examinations</div>
      <div style="border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;">${g.rows.map((r, i) => `
        <div style="display:flex;justify-content:space-between;align-items:center;padding:9px 12px;${i ? 'border-top:1px solid #f1f5f9;' : ''}">
          <span style="font-size:13px;">${esc(r.exam)}${r.rapid ? ' ⚡' : ''}</span><span style="font-size:12px;color:#64748b;">${r.price} RWF</span></div>`).join('')}</div>
      <div style="margin-top:14px;display:flex;gap:10px;">
        <button class="btn btn-primary" onclick="labReceive(${p.clientId},'${date}')">✓ Receive & collect samples</button></div>`;
  } else {
    body = g.rows.map(r => labTestCard(r, v)).join('');
  }
  // all results in → persist 'completed' once (no manual button needed)
  if (v === 'completed' && (g.rows[0]?.visitStatus) !== 'completed') {
    labSetStatus(clientId, date, 0, 'completed');
  }
  document.getElementById('labWork').innerHTML = `
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;margin-bottom:14px;">
      <div><div style="font-size:16px;font-weight:900;">${esc(p.patient)}</div>
        <div style="font-size:12px;color:#64748b;">File ${esc(p.clientId)} · ${esc(p.sex || '')} · ${date}</div></div>
      <div style="text-align:right;">${labVLabel(v)}<div style="font-size:11px;color:#64748b;margin-top:3px;">${statusText}</div></div>
    </div>${body}`;
}
/* Per-test result card - uses the laboratory lab_panels structured fields when the exam matches */
function labPanelFor(exam) {
  for (const [id, p] of Object.entries(labPanels || {})) {
    if (!p.match) continue;
    try { const re = new RegExp(p.match.replace(/^\/|\/[a-z]*$/gi, ''), 'i'); if (re.test(exam)) return { id, ...p }; } catch (e) {}
  }
  return null;
}
function labTestCard(r, visitStatus) {
  const rejected = r.status === 'Rejected';
  const canEdit = visitStatus === 'progress' && !rejected;
  const panel = labPanelFor(r.exam);
  let fields;
  if (panel) {
    fields = `<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:8px;margin-top:8px;">` +
      panel.fields.map(f => `<label style="font-size:11.5px;font-weight:700;color:#334155;">${esc(f.label)}${f.unit ? ` <small>(${esc(f.units ? f.units.join('/') : f.unit)})</small>` : ''}
        ${f.type === 'select' ? `<select data-pf="${esc(f.key)}" style="width:100%;padding:6px 8px;border:1px solid #cbd5e1;border-radius:7px;margin-top:2px;">${(f.options || []).map(o => `<option>${esc(o)}</option>`).join('')}</select>`
          : `<div style="display:flex;gap:4px;"><input data-pf="${esc(f.key)}" type="${f.type === 'number' ? 'number' : 'text'}" step="${f.step || 'any'}" placeholder="${esc(f.placeholder || (f.low != null && f.high != null ? f.low + '–' + f.high : ''))}" style="flex:1;min-width:0;padding:6px 8px;border:1px solid #cbd5e1;border-radius:7px;margin-top:2px;"/>${f.units ? `<select data-pfu="${esc(f.key)}" style="padding:6px 6px;border:1px solid #cbd5e1;border-radius:7px;margin-top:2px;">${f.units.map(u => `<option${u === f.unit ? ' selected' : ''}>${esc(u)}</option>`).join('')}</select>` : ''}</div>`}</label>`).join('') + `</div>`;
  } else {
    fields = `<div style="display:flex;gap:8px;align-items:center;margin-top:8px;flex-wrap:wrap;">
      <select data-pf="__result" style="padding:6px 8px;border:1px solid #cbd5e1;border-radius:7px;">
        ${['Negative', 'Positive', 'Indeterminate'].map(o => `<option${r.result === o ? ' selected' : ''}>${o}</option>`).join('')}</select>
      <input data-pf="__comment" value="${esc(r.resultComment || '')}" placeholder="Comment / valeur" style="flex:1;min-width:140px;padding:6px 8px;border:1px solid #cbd5e1;border-radius:7px;"/></div>`;
  }
  const hasRes = !!(r.result || (r.resultComment || '').trim());
  const badge = r.status === 'Rejected' ? `<span class="chip off">Rejected · ${esc(LAB_REASONS[r.rejectReason] || '')}</span>`
    : hasRes ? `<span class="chip">${esc(r.result || 'Resulted')}</span>` : '';
  const savedBlock = hasRes ? `<div style="font-size:12px;color:#334155;margin-top:4px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:7px 10px;">
      ${r.result ? `<b>${esc(r.result)}</b>` : ''}${r.result && r.resultComment ? ' · ' : ''}${esc(r.resultComment || '')}
      ${r.resultBy ? ` <small style="color:#64748b;">- ${esc(decodeURIComponent(String(r.resultBy).replace(/\+/g, ' ')))}${r.resultTime ? ' · ' + esc(String(r.resultTime).slice(0, 16)) : ''}</small>` : ''}</div>` : '';
  const editId = 'edit-' + r.orderId;
  const editBlock = fields + `<div style="display:flex;gap:8px;margin-top:10px;">
      <button class="btn btn-primary" style="font-size:12px;padding:5px 12px;" onclick="labSaveTest(${JSON.stringify(r).replaceAll('"', '&quot;')},this)">${hasRes ? 'Update result' : 'Save result'}</button>
      <button class="btn btn-danger" style="font-size:12px;padding:5px 12px;" onclick="labRejectDlg(${JSON.stringify(r).replaceAll('"', '&quot;')})">Reject</button></div>`;
  return `<div style="border:1px solid #e2e8f0;border-radius:12px;padding:12px;margin-bottom:10px;${rejected ? 'opacity:.7;background:#fafafa;' : ''}">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
      <b style="font-size:13.5px;">${esc(r.exam)}${r.rapid ? ' ⚡' : ''}</b><span style="font-size:11px;">${badge}</span></div>
    ${savedBlock}
    ${canEdit ? (hasRes
      ? `<button class="btn btn-secondary" style="font-size:11px;padding:3px 10px;margin-top:8px;" onclick="document.getElementById('${editId}').style.display='block';this.style.display='none'">Edit result</button><div id="${editId}" style="display:none;">${editBlock}</div>`
      : editBlock) : ''}
    ${rejected ? `<div style="margin-top:8px;"><button class="btn btn-secondary" style="font-size:11px;padding:3px 10px;" onclick="labSetStatus(${r.clientId},'${r.date}',${r.actId},'pending')">Reopen</button></div>` : ''}
  </div>`;
}
async function labSaveTest(r, btn) {
  const card = btn.closest('div[style*="border:1px solid #e2e8f0"]');
  const vals = {};
  card.querySelectorAll('[data-pf]').forEach(el => { vals[el.dataset.pf] = el.value; });
  const units = {};
  card.querySelectorAll('[data-pfu]').forEach(el => { units[el.dataset.pfu] = el.value; });
  let result = '', comment = '';
  if ('__result' in vals) {
    result = vals.__result; comment = (vals.__comment || '').trim();
  } else {
    const panel = labPanelFor(r.exam);
    comment = panel.fields.map(f => {
      const u = units[f.key] || f.unit || '';
      return vals[f.key] !== '' && vals[f.key] != null ? `${f.key}: ${vals[f.key]}${u ? ' ' + u : ''}` : null;
    }).filter(Boolean).join('; ');
  }
  try {
    await api('lab-result', { method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ orderId: r.orderId, result, comment }) });
    toast('Result saved'); await loadLabReport();
  } catch (e) { toast(e.message, true); }
}
async function labSetStatus(clientId, date, examId, status, reason, note) {
  try {
    await api('lab-status', { method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ clientId, date, examId, status, reason, note }) });
    toast('Status updated'); await loadLabReport();
  } catch (e) { toast(e.message, true); }
}
function labReceive(clientId, date) { labSetStatus(clientId, date, 0, 'progress'); }
/* Result dialog */
function labResultDlg(r) {
  document.getElementById('labResOrder').value = r.orderId;
  document.getElementById('labResExam').textContent = r.exam;
  document.getElementById('labResPatient').textContent = r.patient + ' - ' + r.date;
  document.getElementById('labResVal').value = r.result || 'Negative';
  document.getElementById('labResNote').value = r.resultComment || '';
  document.getElementById('labResModal').style.display = 'flex';
}
/* Lab result entry auto-saves: any change persists the result, modal stays
   open so the comment can still be added (each edit re-saves the order). */
let _labResT = null;
function labResAutoSave() {
  if (!document.getElementById('labResOrder').value) return;
  clearTimeout(_labResT);
  _labResT = setTimeout(() => labResultSave(true), 1200);
}
async function labResultSave(auto) {
  try {
    await api('lab-result', { method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ orderId: parseInt(document.getElementById('labResOrder').value, 10),
        result: document.getElementById('labResVal').value, comment: document.getElementById('labResNote').value.trim() }) });
    if (!auto) document.getElementById('labResModal').style.display = 'none';
    toast('Result saved'); await loadLabReport();
  } catch (e) { toast(e.message, true); }
}
/* Reject dialog */
function labRejectDlg(r) {
  document.getElementById('labRejClient').value = r.clientId;
  document.getElementById('labRejDate').value = r.date;
  document.getElementById('labRejExam').value = r.actId;
  document.getElementById('labRejExamName').textContent = r.exam;
  document.getElementById('labRejReason').value = 'no_sample';
  document.getElementById('labRejNote').value = '';
  document.getElementById('labRejModal').style.display = 'flex';
}
async function labRejectSave() {
  const reason = document.getElementById('labRejReason').value;
  const note = document.getElementById('labRejNote').value.trim();
  if (reason === 'other' && !note) { toast('Say why the test is rejected', true); return; }
  try {
    await labSetStatus(parseInt(document.getElementById('labRejClient').value, 10), document.getElementById('labRejDate').value, parseInt(document.getElementById('labRejExam').value, 10), 'rejected', reason, note);
    document.getElementById('labRejModal').classList.remove('open');
  } catch (e) { /* toasted inside */ }
}
function exportLabReportXlsx() {
  const head = ['Date', 'Time', 'Patient', 'File #', 'Sex', 'Exam', 'Qty', 'Price', 'Status', 'Result', 'Result by', 'Result time'];
  const rows = labRepRows.map(r => [r.date, (r.time || '').slice(11, 16), r.patient, r.clientId, r.sex, r.exam, r.qty, r.price, r.status, r.result, r.resultBy, r.resultTime]);
  const ws = XLSX.utils.aoa_to_sheet([head, ...rows]);
  const wb = XLSX.utils.book_new(); XLSX.utils.book_append_sheet(wb, ws, 'Lab Report');
  XLSX.writeFile(wb, `prep-lab-report_${today()}.xlsx`);
}
/* 13 Dec 2026: Period report - same period choice as the Clients page (This month / Last month / From - To),
   figures counted on the server per person (route period-report), like the dashboard. */
function repPeriodChanged() {
  const p = document.getElementById('repPeriod').value, now = new Date();
  const from = document.getElementById('repFrom'), to = document.getElementById('repTo');
  if (p === 'this') { from.value = ymd(new Date(now.getFullYear(), now.getMonth(), 1)); to.value = ymd(new Date(now.getFullYear(), now.getMonth() + 1, 0)); }
  else if (p === 'last') { from.value = ymd(new Date(now.getFullYear(), now.getMonth() - 1, 1)); to.value = ymd(new Date(now.getFullYear(), now.getMonth(), 0)); }
  else if (p === 'all') { from.value = ''; to.value = ''; }
  renderReport();
}
function repDatesTyped() {
  document.getElementById('repPeriod').value = (document.getElementById('repFrom').value || document.getElementById('repTo').value) ? 'custom' : 'all';
  renderReport();
}
let _repSeq = 0;
async function renderReport() {
  const from = document.getElementById('repFrom').value || '', to = document.getElementById('repTo').value || '';
  const box = document.getElementById('reportSummary');
  const my = ++_repSeq;
  let r;
  try {
    const q = 'period-report' + (from ? `&from=${encodeURIComponent(from)}` : '') + (to ? `&to=${encodeURIComponent(to)}` : '');
    r = (await api(q)).report || {};
  } catch (e) { toast(e.message, true); return; }
  if (my !== _repSeq) return;
  const p = document.getElementById('repPeriod')?.value || 'all';
  const label = p === 'this' ? 'This month' : p === 'last' ? 'Last month' : (from || to) ? `${from || '…'} → ${to || '…'}` : 'All dates';
  box.innerHTML = [
    ['Visits in period', r.visits, 'one per client per day'],
    ['Unique clients', r.clients, 'clients seen in the period'],
    ['New initiations', r.initiations, 'clients started on PrEP'],
    ['Follow-up visits', r.followups, 'continuation visits'],
    ['HIV positive screens', r.hivPositive, 'clients with a positive test'],
    ['Discontinued / lost', r.stopped, 'stopped, lost, transferred, died, seroconverted'],
    ['Refused', r.refused, 'latest outcome in the period'],
    ['Good adherence', r.adherenceGood, `of ${(r.adherenceGood || 0) + (r.adherencePoor || 0)} clients assessed`],
    ['Period', label, (from || to) ? `${from || 'start'} → ${to || 'today'}` : 'all records'],
  ].map(([l, v, h]) => `<div class="stat-card"><span>${l}</span><b style="font-size:${String(v ?? '').length > 10 ? '13px' : '24px'}">${esc(String(v ?? 0))}</b>${h ? `<small>${esc(h)}</small>` : ''}</div>`).join('');
}

/* ─────────────── HMIS monthly report (PrEP Indicators template) ─────────────── */
function repTab(name) {
  const period = name === 'period';
  document.getElementById('repPanelPeriod').classList.toggle('hidden', !period);
  document.getElementById('repPanelHmis').classList.toggle('hidden', period);
  document.getElementById('repTabPeriod').classList.toggle('active', period);
  document.getElementById('repTabHmis').classList.toggle('active', !period);
  if (!period && !document.getElementById('hmisTable').innerHTML) renderHmis();
}

const HMIS_TYPES = [
  { k: 'oral', label: 'Oral PrEP' },
  { k: 'len', label: 'Injectable PrEP (LEN)' },
  { k: 'cab', label: 'Injectable PrEP (CAB-LA)' },
];
/* Column layout mirrors 'PrEP Indicators V06112026.xlsx' (cols D..AF + Total) */
const HMIS_COLS = [
  { g: 'Female Sex Workers (FSW)', l: '15-19 years', pop: 'FSW', b: '15-19' },
  { l: '20- 24 years', pop: 'FSW', b: '20-24' },
  { l: '25– 49 years', pop: 'FSW', b: '25-49' },
  { l: '50 and above', pop: 'FSW', b: '50+' },
  { g: 'Men who have Sex with Men (MSM)', l: '15-19 years', pop: 'MSM', b: '15-19' },
  { l: '20-24years', pop: 'MSM', b: '20-24' },
  { l: '25–49 years', pop: 'MSM', b: '25-49' },
  { l: '50 & above', pop: 'MSM', b: '50+' },
  { g: 'AGYW', l: '10-14 Yers', pop: 'AGYW', b: '10-14' },
  { l: '15-19 Yrs', pop: 'AGYW', b: '15-19' },
  { l: '20 -24 Yrs', pop: 'AGYW', b: '20-24' },
  { g: 'Discordant couples', l: 'Male', pop: 'SDC', sx: 'M' },
  { l: 'Female', pop: 'SDC', sx: 'F' },
];
[['IDX', 'Partners of index cases'], ['GEN', 'General Population']].forEach(([p, g]) => {
  [['15-19', '15-19 years'], ['20-24', '20-24years'], ['25-49', '25–49 years'], ['50+', '50 & above']].forEach(([b, bl], bi) => {
    ['Male', 'Female'].forEach((sx, si) => {
      HMIS_COLS.push({ g: bi === 0 && si === 0 ? g : null, ga: si === 0 ? bl : null, l: sx, pop: p, b, sx: sx[0] });
    });
  });
});
const HMIS_INDS = [
  { k: 'offered', label: 'Total number of clients offered /proposed for PrEP this month', sum: 'Clients offered/proposed for PrEP' },
  { k: 'eligible', label: 'Clients eligible for PrEP this month', sum: 'Eligible for PrEP' },
  { k: 'initiated', label: 'Clients initiated on PrEP this month', sum: 'Initiated on PrEP' },
  { k: 'expected', label: 'Total number of clients expected for PrEP follow up this month', sum: 'Expected for PrEP follow-up' },
  { k: 'came', label: 'Total number of clients who came for PrEP follow up this month', sum: 'Came for PrEP follow-up' },
  { k: 'hivpos', label: 'Total number of clients tested HIV positive while on PrEP this month', sum: 'HIV positive while on PrEP' },
  { k: 'sti', label: 'Total number of clients screened STI positive this month', sum: 'Screened STI positive' },
  { k: 'discontinued', label: 'Clients discontinued PrEP this month', sum: 'Discontinued PrEP' },
  { k: 'current', label: 'Clients currently on PrEP', sum: 'Currently on PrEP' },
];
const hmisDate = r => r.data?.prepVisitDate || r.recordDate || '';
const hmisKey = r => r.data?.prepUic || r.clientId || r.data?.prepClientName || r.id;
function hmisAge(r, end) {
  const d = r.data || {};
  const a = parseInt(d.prepCurrentAge || d.prepAge, 10);
  if (isFinite(a) && a > 0) return a;
  const dob = d.prepDateOfBirth;
  if (dob) { const ms = new Date(hmisDate(r) || end) - new Date(dob); if (ms > 0) return Math.floor(ms / 31557600000); }
  const c = state.clients.find(x => x.uic === (d.prepUic || r.clientId));
  if (c?.dob) { const ms = new Date(hmisDate(r) || end) - new Date(c.dob); if (ms > 0) return Math.floor(ms / 31557600000); }
  return null;
}
function hmisBand(age) {
  if (!isFinite(age)) return null;
  if (age < 10) return null;
  if (age <= 14) return '10-14';
  if (age <= 19) return '15-19';
  if (age <= 24) return '20-24';
  if (age <= 49) return '25-49';
  return '50+';
}
function hmisPop(v) {
  const s = String(v || '').toLowerCase();
  if (/fsw|female sex/.test(s)) return 'FSW';
  if (/msm|men who have/.test(s)) return 'MSM';
  if (/agyw/.test(s)) return 'AGYW';
  if (/sdc|discord/.test(s)) return 'SDC';
  if (/index/.test(s)) return 'IDX';
  return 'GEN';
}
function hmisSex(r) {
  const d = r.data || {};
  let s = String(d.prepSex || '').trim().toUpperCase();
  if (!s) {
    const c = state.clients.find(x => x.uic === (d.prepUic || r.clientId));
    s = String(c?.sex || '').trim().toUpperCase();
  }
  return s.startsWith('M') ? 'M' : s.startsWith('F') ? 'F' : '';
}
function hmisType(d) {
  const v = [d.prepSelectedOption, d.prepNewOption, d.prepCurrentOption, d.prepDiscOption, d.prepDiscPreferredOption].filter(Boolean).join(' ');
  if (/len/i.test(v)) return 'len';
  if (/cab/i.test(v)) return 'cab';
  if (/oral|tdf/i.test(v)) return 'oral';
  return '';
}
function hmisColIdx(pop, band, sex) {
  for (let i = 0; i < HMIS_COLS.length; i++) {
    const c = HMIS_COLS[i];
    if (c.pop !== pop) continue;
    if (c.sx && c.sx !== sex) continue;
    if (c.b && c.b !== band) continue;
    return i;
  }
  return -1;
}
const hmisExit = r => {
  const d = r.data || {};
  return /discontinuation/i.test(d.prepVisitType || '') ||
    /stopped|lost to follow|died|seroconversion|refused|transferred/i.test(d.prepClientOutcome || '');
};
const hmisOnPrep = r => {
  const d = r.data || {};
  if (hmisType(d)) return true;
  const vt = d.prepVisitType || '';
  if (/initiation|enrollment/i.test(vt)) return !!(d.prepInitiationDate || d.prepSelectedOption);
  return /transfer in|returned|retraced|follow up|unscheduled/i.test(vt);
};

function computeHmis(month) {
  const start = month + '-01', end = month + '-31';
  const inMonth = r => { const d = hmisDate(r); return d >= start && d <= end; };
  const byClient = {};
  state.records.forEach(r => { const k = hmisKey(r); (byClient[k] = byClient[k] || []).push(r); });
  Object.values(byClient).forEach(l => l.sort((a, b) => hmisDate(a).localeCompare(hmisDate(b))));
  const blank = () => { const o = {}; HMIS_TYPES.forEach(t => { o[t.k] = { c: new Array(HMIS_COLS.length).fill(0), t: 0 }; }); o.offered = { c: new Array(HMIS_COLS.length).fill(0), t: 0 }; return o; };
  const grid = {}; HMIS_INDS.forEach(i => { grid[i.k] = blank(); });
  const clientType = list => {
    for (let i = list.length - 1; i >= 0; i--) { const t = hmisType(list[i].data || {}); if (t && hmisDate(list[i]) <= end) return t; }
    return 'oral';
  };
  const bump = (ind, r, type) => {
    const d = r.data || {};
    const col = hmisColIdx(hmisPop(listText(d.prepPopulationGroups)), hmisBand(hmisAge(r, end)), hmisSex(r));
    const t = HMIS_TYPES.some(x => x.k === type) ? type : clientType(byClient[hmisKey(r)] || []);
    const cell = ind === 'offered' ? grid.offered.offered : grid[ind][t];
    cell.t++; if (col >= 0) cell.c[col]++;
  };
  for (const [ck, list] of Object.entries(byClient)) {
    const m = list.filter(inMonth);
    const upto = list.filter(r => hmisDate(r) <= end);
    const has = pred => m.some(pred);
    const pick = pred => [...m].reverse().find(pred) || m[m.length - 1];
    const isInit = r => /new enrollment|initiation/i.test(r.data?.prepVisitType || '') &&
      (r.data?.prepInitiationDate || r.data?.prepSelectedOption || r.data?.prepCurrentOption);
    if (has(r => r.data?.prepEligibilityStatus || r.data?.prepSelectedOption || r.data?.prepWillingness ||
      /enrollment|initiation|transfer in/i.test(r.data?.prepVisitType || '')))
      bump('offered', pick(r => r.data?.prepEligibilityStatus || r.data?.prepSelectedOption || r.data?.prepWillingness ||
        /enrollment|initiation|transfer in/i.test(r.data?.prepVisitType || '')), null);
    if (has(r => /^Y/i.test(r.data?.prepEligibilityStatus || '') || isInit(r)))
      bump('eligible', pick(r => /^Y/i.test(r.data?.prepEligibilityStatus || '') || isInit(r)), null);
    if (has(isInit)) bump('initiated', pick(isInit), null);
    if (has(r => { const n = r.data?.prepNextVisitDate || ''; return n >= start && n <= end; }))
      bump('expected', pick(r => { const n = r.data?.prepNextVisitDate || ''; return n >= start && n <= end; }), null);
    if (has(r => /follow up|returned|retraced|unscheduled/i.test(r.data?.prepVisitType || '')))
      bump('came', pick(r => /follow up|returned|retraced|unscheduled/i.test(r.data?.prepVisitType || '')), null);
    if (has(r => /^(P|Positif|Positive)/i.test(String(r.data?.prepHivTestResult || '').trim()) ||
      /^(P|Positif|Positive)/i.test(String(r.data?.prepDiscHivResult || '').trim()) ||
      /^(P|Positif|Positive)/i.test(String(r.data?.repeatHivResult || '').trim()) ||
      /seroconversion/i.test(r.data?.prepClientOutcome || '')))
      bump('hivpos', pick(r => /^(P|Positif|Positive)/i.test(String(r.data?.prepHivTestResult || '').trim()) ||
        /seroconversion/i.test(r.data?.prepClientOutcome || '')), null);
    if (has(r => { const a = r.data?.prepStiSymptomsScreening; return Array.isArray(a) && a.some(x => x && !/none/i.test(x)); }))
      bump('sti', pick(r => { const a = r.data?.prepStiSymptomsScreening; return Array.isArray(a) && a.some(x => x && !/none/i.test(x)); }), null);
    if (has(r => /discontinuation/i.test(r.data?.prepVisitType || '') ||
      /stopped|lost to follow|died|seroconversion|refused/i.test(r.data?.prepClientOutcome || '')))
      bump('discontinued', pick(r => /discontinuation/i.test(r.data?.prepVisitType || '') ||
        /stopped|lost to follow|died|seroconversion|refused/i.test(r.data?.prepClientOutcome || '')), null);
    if (upto.length && upto.some(hmisOnPrep) && !hmisExit(upto[upto.length - 1]))
      bump('current', upto[upto.length - 1], null);
  }
  return grid;
}
const HMIS_GSTART = new Set(HMIS_COLS.map((c, i) => c.g ? i : -1).filter(i => i >= 0));
const HMIS_GLAST = HMIS_COLS.length - 1;
const hmisRow = cell => cell.c.map((v, i) => `<td class="hm-num${HMIS_GSTART.has(i) ? ' hm-gl' : ''}${i === HMIS_GLAST ? ' hm-gr' : ''}">${v}</td>`).join('') + `<td class="hm-total">${cell.t}</td>`;
let hmisGrid = null;
function hmisMonthVal() {
  return document.getElementById('hmisMonth').value || today().slice(0, 7);
}
function renderHmis() {
  const month = hmisMonthVal();
  hmisGrid = computeHmis(month);
  /* header: 3 rows — population group / age sub-band (index partners & general) / leaf label */
  const grp = [], sub = [], leaf = [];
  let i = 0;
  while (i < HMIS_COLS.length) {
    if (HMIS_COLS[i].g) {
      const gi = i; let span = 0;
      while (HMIS_COLS[gi + span] && (span === 0 || !HMIS_COLS[gi + span].g)) span++;
      grp.push(`<th class="hm-gl hm-glbl" colspan="${span}" rowspan="${HMIS_COLS[gi].ga != null || HMIS_COLS.slice(gi, gi + span).some(c => c.ga != null) ? 1 : 2}">${esc(HMIS_COLS[gi].g)}</th>`);
      i += span;
    } else i++;
  }
  HMIS_COLS.forEach((c, i) => { if (c.ga) { sub.push(`<th colspan="2"${HMIS_GSTART.has(i) ? ' class="hm-gl"' : ''}>${esc(c.ga)}</th>`); } });
  leaf.push(...HMIS_COLS.map((c, i) => `<th${HMIS_GSTART.has(i) ? ' class="hm-gl"' : ''}${i === HMIS_GLAST ? ' class="hm-gr"' : ''}>${esc(c.l)}</th>`));
  const thead = `<thead>
    <tr><th class="hm-ind" rowspan="3">Indicators</th><th class="hm-type" rowspan="3">PrEP Type</th>${grp.join('')}<th class="hm-total" rowspan="3">Total</th></tr>
    <tr>${sub.length ? sub.join('') : ''}</tr>
    <tr>${leaf.join('')}</tr></thead>`;
  const rows = [`<tr><td class="hm-ind">Total number of clients offered /proposed for PrEP this month</td><td class="hm-type"></td>${hmisRow(hmisGrid.offered.offered)}</tr>`];
  HMIS_INDS.slice(1).forEach(ind => {
    HMIS_TYPES.forEach((t, ti) => {
      rows.push(`<tr>${ti === 0 ? `<td class="hm-ind" rowspan="3">${esc(ind.label)}</td>` : ''}<td class="hm-type">${esc(t.label)}</td>${hmisRow(hmisGrid[ind.k][t.k])}</tr>`);
    });
  });
  document.getElementById('hmisTable').innerHTML = thead + `<tbody>${rows.join('')}</tbody>`;
  /* summary by indicator (template rows 39-48) */
  const sumRows = HMIS_INDS.map(ind => {
    const per = HMIS_TYPES.map(t => hmisGrid[ind.k][t.k].t);
    const tot = ind.k === 'offered' ? hmisGrid.offered.offered.t : per.reduce((a, b) => a + b, 0);
    return `<tr><td class="hm-ind">${esc(ind.sum)}</td>${ind.k === 'offered'
      ? '<td>N/A</td><td>N/A</td><td>N/A</td>'
      : per.map(v => `<td class="hm-num">${v}</td>`).join('')}<td class="hm-total">${tot}</td><td>${ind.k === 'offered' ? '—' : 'OK'}</td></tr>`;
  });
  document.getElementById('hmisSummary').innerHTML =
    `<thead class="hmis-sumhead"><tr><th class="hm-ind">Summary by Indicator</th><th>Oral PrEP</th><th>Injectable (LEN)</th><th>Injectable (CAB-LA)</th><th class="hm-total">Total</th><th>Check</th></tr></thead><tbody>${sumRows.join('')}</tbody>`;
}
const HMIS_META_KEYS = ['hmMetaFacility', 'hmMetaProvince', 'hmMetaDistrict', 'hmMetaSubDistrict', 'hmMetaFacilities', 'hmMetaRate', 'hmMetaSubmitted', 'hmSignName', 'hmSignDesignation', 'hmSignSignature', 'hmSignDate', 'hmVerifyName', 'hmVerifyDesignation', 'hmVerifySignature', 'hmVerifyDate'];
function hmisSaveMeta() {
  const o = {}; HMIS_META_KEYS.forEach(k => { o[k] = document.getElementById(k)?.value || ''; });
  try { localStorage.setItem('prepHmisMeta', JSON.stringify(o)); } catch (e) {}
}
function hmisLoadMeta() {
  try {
    const o = JSON.parse(localStorage.getItem('prepHmisMeta') || '{}');
    HMIS_META_KEYS.forEach(k => { const el = document.getElementById(k); if (el && o[k] != null) el.value = o[k]; });
  } catch (e) {}
}
function hmisMeta(k) { return document.getElementById(k)?.value || ''; }
/* Facility block is read-only context: filled from the site's `address` row via
   api('facility'). Only empty inputs are filled so a manual override survives. */
async function hmisFillFacility() {
  try {
    const j = await api('facility');
    const f = j.facility || {};
    const map = { hmMetaProvince: f.province, hmMetaDistrict: f.district, hmMetaSubDistrict: f.subDistrict, hmMetaFacility: f.healthFacility };
    let changed = false;
    Object.entries(map).forEach(([id, v]) => {
      const el = document.getElementById(id);
      if (el && v && !el.value) { el.value = v; changed = true; }
    });
    if (changed) hmisSaveMeta();
  } catch (e) { /* offline or no address row - fields stay editable */ }
}
async function exportHmisXlsx() {
  if (!hmisGrid) renderHmis();
  const month = hmisMonthVal();
  /* Posts the computed grid to api?route=hmis-export, which fills the official
     'PrEP Indicators V06112026.xlsx' template via PhpSpreadsheet - the download
     keeps the workbook's fills, borders and fonts. */
  const body = {
    month, cols: HMIS_COLS.length,
    types: HMIS_TYPES.map(t => t.k),
    inds: HMIS_INDS.map(i => ({ k: i.k })),
    grid: hmisGrid,
    meta: {
      province: hmisMeta('hmMetaProvince'), district: hmisMeta('hmMetaDistrict'),
      subDistrict: hmisMeta('hmMetaSubDistrict'), facility: hmisMeta('hmMetaFacility'),
      facilities: hmisMeta('hmMetaFacilities'), rate: hmisMeta('hmMetaRate'),
      submitted: hmisMeta('hmMetaSubmitted'), month,
      signName: hmisMeta('hmSignName'), signDesignation: hmisMeta('hmSignDesignation'),
      signSignature: hmisMeta('hmSignSignature'), signDate: hmisMeta('hmSignDate'),
      verifyName: hmisMeta('hmVerifyName'), verifyDesignation: hmisMeta('hmVerifyDesignation'),
      verifySignature: hmisMeta('hmVerifySignature'), verifyDate: hmisMeta('hmVerifyDate'),
    },
  };
  try {
    const res = await fetch(`${API}?route=hmis-export`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
    if (!res.ok) { const j = await res.json().catch(() => null); throw new Error(j?.error || `HTTP ${res.status}`); }
    const blob = await res.blob();
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = `PrEP Indicators ${month}.xlsx`;
    document.body.appendChild(a); a.click(); a.remove();
    URL.revokeObjectURL(a.href);
  } catch (e) { toast('Export failed: ' + e.message, true); }
}

/* ─────────────── Dashboard charts (compact SVG - hearts360 style) ─────────────── */
const _charts = {};
const PALETTE = ['#0891b2', '#6366f1', '#059669', '#d97706', '#e11d48', '#7c3aed', '#0d9488', '#db2777', '#65a30d', '#9333ea'];
function mkChart(id, cfg) { if (_charts[id]) _charts[id].destroy(); const el = document.getElementById(id); if (el && window.Chart) _charts[id] = new Chart(el, cfg); }
function ins(id, txt, cls = '') { const el = document.getElementById(id); if (el) { el.textContent = txt; el.className = 'insight' + (cls ? ' ' + cls : ''); } }
const short = (s) => String(s || '').replace(/^\d+\.\s*/, '').split(' / ')[0];


function svgArea(vals, color = '#0891b2', w = 300, h = 54) {
  if (!vals.length) vals = [0];
  const max = Math.max(...vals, 1), n = vals.length;
  const px = i => n === 1 ? w / 2 : (i / (n - 1)) * (w - 8) + 4;
  const py = v => h - 6 - (v / max) * (h - 14);
  const pts = vals.map((v, i) => `${px(i).toFixed(1)},${py(v).toFixed(1)}`);
  const area = `M${px(0).toFixed(1)},${h - 2} ` + pts.map(p => `L${p}`).join(' ') + ` L${px(n - 1).toFixed(1)},${h - 2} Z`;
  const dots = pts.map((p, i) => {
    const [x, y] = p.split(',');
    return `<circle cx="${x}" cy="${y}" r="${i === n - 1 ? 3 : 2}" fill="${i === n - 1 ? color : '#fff'}" stroke="${color}" stroke-width="1.6"/>`;
  }).join('');
  return `<svg viewBox="0 0 ${w} ${h}" style="width:100%;height:auto;display:block;">
    <path d="${area}" fill="${color}" opacity=".14"/>
    <polyline points="${pts.join(' ')}" fill="none" stroke="${color}" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>${dots}</svg>`;
}
function svgBar(vals, color = '#6366f1', w = 300, h = 54) {
  if (!vals.length) vals = [0];
  const max = Math.max(...vals, 1), n = vals.length;
  const bw = Math.max(4, (w - 8) / n * .66);
  return `<svg viewBox="0 0 ${w} ${h}" style="width:100%;height:auto;display:block;">` + vals.map((v, i) => {
    const bw2 = (w - 8) / n, x = 4 + i * bw2 + (bw2 - bw) / 2, bh = (v / max) * (h - 14), y = h - 6 - bh;
    return `<rect x="${x.toFixed(1)}" y="${y.toFixed(1)}" width="${bw.toFixed(1)}" height="${Math.max(bh, 1).toFixed(1)}" rx="2.5" fill="${color}" opacity="${i === n - 1 ? 1 : .55}"/>`;
  }).join('') + '</svg>';
}
function splitBar(parts) {
  const tot = parts.reduce((a, p) => a + p.v, 0);
  if (!tot) return '<div class="fdsplit"><span style="width:100%;background:#e2e8f0;"></span></div>';
  return `<div class="fdsplit">` + parts.filter(p => p.v > 0)
    .map(p => `<span style="width:${(p.v / tot * 100).toFixed(1)}%;background:${p.c};" title="${esc(p.l)}: ${p.v}"></span>`).join('') + '</div>';
}
function splitKeys(parts) {
  const tot = parts.reduce((a, p) => a + p.v, 0);
  return `<div class="fdkeys">` + parts.map(p =>
    `<span><i style="display:inline-block;width:8px;height:8px;border-radius:2px;background:${p.c};margin-right:4px;"></i>${esc(p.l)} <b>${p.v}</b>${tot ? ` (${Math.round(p.v / tot * 100)}%)` : ''}</span>`).join('') + '</div>';
}
function attItem(txt, warn = false) { return `<li class="fdatt-item${warn ? ' warn' : ''}"><span>${warn ? '⚠️' : 'ℹ️'}</span><span>${txt}</span></li>`; }

function renderCharts(s) {
  const set = (id, html) => { const el = document.getElementById(id); if (el) el.innerHTML = html; };

  // ── Hero: retention on PrEP — unique clients, not visit records ──
  const init = s.clientsInitiated ?? s.initiations ?? 0;
  const exited = s.clientsExited ?? 0;
  const retained = s.clientsRetained ?? Math.max(0, init - exited);
  const rp = document.getElementById('fdRetPct');
  if (rp) { rp.textContent = init ? retained : '-'; rp.style.color = init ? '#065f46' : '#94a3b8'; }
  const sub = document.getElementById('fdRetSub');
  if (sub) sub.textContent = init ? `of ${init} clients who started PrEP still in care · ${exited} exited` : 'Initiations build the retention figure as clients enrol.';
  set('fdRetSplit', splitBar([{ l: 'Retained', v: retained, c: '#059669' }, { l: 'Exited', v: exited, c: '#e11d48' }]));
  set('fdRetKeys', splitKeys([{ l: 'Still on PrEP', v: retained, c: '#059669' }, { l: 'Exited care', v: exited, c: '#e11d48' }]));

  // cascade bars: clients → tested → initiated → retained
  const clients = s.totalClients || 0;
  const tested = s.hivTested || 0;
  const casc = [['Clients', clients, '#6366f1'], ['HIV tested', tested, '#0891b2'], ['Initiated', init, '#059669'], ['Retained', retained, '#0d9488']];
  const cMax = Math.max(...casc.map(c => c[1]), 1);
  set('fdCasc', `<div class="fdcasc">` + casc.map(([l, v, c]) =>
    `<div><span style="width:82px;color:#475569;">${l}</span><span class="bar" style="width:${Math.max(v / cMax * 100, v ? 3 : 0)}%;background:${c};"></span><b>${v}</b></div>`).join('') + '</div>');

 
  const mo = s.monthly || {};
  const mLabels = Object.keys(mo).map(k => new Date(k + '-01').toLocaleString('en', { month: 'short' }));
  const mVals = Object.values(mo);
  set('fdTrend', svgArea(mVals, '#0891b2'));
  set('fdTrendMonths', mLabels.map(l => `<span>${l}</span>`).join(''));

  // ── Adherence split ──
  const ad = s.adherence || { good: 0, poor: 0 };
  set('fdAdhSplit', splitBar([{ l: 'Good', v: ad.good, c: '#059669' }, { l: 'Poor', v: ad.poor, c: '#e11d48' }]));
  set('fdAdhKeys', splitKeys([{ l: 'Good adherence', v: ad.good, c: '#059669' }, { l: 'Poor adherence', v: ad.poor, c: '#e11d48' }]));

  // ── Needs attention list ──
  const att = [];
  if (s.overdueAppointments > 0) att.push(attItem(`<b>${s.overdueAppointments}</b> overdue appointment(s) - run defaulter tracing`, true));
  if ((s.hivPositive || 0) > 0) att.push(attItem(`<b>${s.hivPositive}</b> HIV-positive screen(s) - confirm ART transfer`, true));
  if (ad.poor > 0) att.push(attItem(`<b>${ad.poor}</b> visit(s) with poor adherence - review Code K reasons`));
  if (s.upcomingAppointments > 0) att.push(attItem(`<b>${s.upcomingAppointments}</b> upcoming appointment(s) scheduled`));
  if (!att.length) att.push(attItem('No alerts - the cohort looks on track.'));
  set('fdAtt', att.join(''));

  // ── PrEP options split ──
  const opt = s.byOption || {};
  const optParts = Object.entries(opt).filter(([k]) => !/dvr|dapivirine|vaginal\s*ring/i.test(k))
    .sort((a, b) => b[1] - a[1]).map(([k, v], i) => ({ l: short(k), v, c: PALETTE[i % PALETTE.length] }));
  set('fdOptSplit', splitBar(optParts));
  set('fdOptKeys', optParts.length ? splitKeys(optParts) : '<div class="fdkeys"><span>No options recorded yet.</span></div>');

  // ── Populations reached ──
  const pop = s.byPopulation || {};
  const popParts = Object.entries(pop).sort((a, b) => b[1] - a[1])
    .map(([k, v], i) => ({ l: short(k), v, c: PALETTE[i % PALETTE.length] }));
  set('fdPop', popParts.length
    ? splitBar(popParts) + `<div style="margin-top:6px;">${splitKeys(popParts)}</div>`
    : '<em style="color:#94a3b8;font-size:12px;">Population groups not yet captured.</em>');

  // ── Sex split ──
  const sx = s.bySex || {};
  set('fdSexSplit', splitBar([{ l: 'Female', v: sx.F || 0, c: '#db2777' }, { l: 'Male', v: sx.M || 0, c: '#2563eb' }]));
  set('fdSexKeys', (sx.F || sx.M) ? splitKeys([{ l: 'Female', v: sx.F || 0, c: '#db2777' }, { l: 'Male', v: sx.M || 0, c: '#2563eb' }]) : '<div class="fdkeys"><span>Sex is captured at registration - chart fills as clients enrol.</span></div>');
}

/* ─────────────── Working schedule / Rwanda national calendar (admin) ─────────────── */
let WORK_CFG = { workDays: [1, 2, 3, 4, 5], holidays: [], extraHolidays: [], offPeriods: [] };
const WD_NAMES = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
async function loadWorkConfig() {
  try { const j = await api('settings'); if (j.settings) WORK_CFG = j.settings; applyCustomOptions(); } catch (e) { /* defaults kept */ }
}
function holidayName(dateStr) {
  if (!dateStr) return '';
  const h = (WORK_CFG.holidays || []).find(x => x.date === dateStr && x.enabled !== false);
  if (h) return h.name;
  const ex = (WORK_CFG.extraHolidays || []).find(x => x.date === dateStr);
  if (ex) return ex.name;
  return '';
}
function offPeriodName(dateStr) {
  if (!dateStr) return '';
  for (const o of (WORK_CFG.offPeriods || [])) {
    if (o.enabled === false) continue;
    if (o.kind === 'once' && o.date === dateStr) return o.label;
    if (o.kind === 'range' && dateStr >= o.from && dateStr <= o.to) return o.label;
    if (o.kind === 'monthly') {
      const d = +dateStr.slice(8, 10);
      if (d >= (o.fromDay || 1) && d <= (o.toDay || 31)) return o.label;
    }
  }
  return '';
}
function closedReason(dateStr) { return holidayName(dateStr) || offPeriodName(dateStr); }
function isWorkingDay(dateStr) {
  if (!dateStr) return true;
  const d = new Date(dateStr + 'T00:00:00');
  if (!WORK_CFG.workDays.includes(d.getDay())) return false;
  if (closedReason(dateStr)) return false;
  return true;
}
function snapToWorkingDay(dateStr) {
  if (!dateStr || isWorkingDay(dateStr)) return dateStr;
  const d = new Date(dateStr + 'T00:00:00');
  for (let i = 0; i < 30; i++) { d.setDate(d.getDate() - 1); const s = d.toISOString().slice(0, 10); if (isWorkingDay(s)) return s; }
  return dateStr;
}
function snapRegAppt(el) {
  const v = el.value;
  if (v && !isWorkingDay(v)) {
    const why = closedReason(v);
    el.value = snapToWorkingDay(v);
    toast(`${v} is ${why ? 'closed (' + why + ')' : 'a non-working day'} - moved to ${el.value}`, true);
  }
}

/* Visit number (Code I) automation - Rwanda MoH PrEP schedule per option.
   The M-number = months elapsed since INITIATION (M0 = initiation day):
   Oral PrEP  : M0 (initiation), M1 (month 1 after initiation), M3 (month 3),
                then +3 months → M6, M9, M12, M15…
   CAB LA     : M0 (initiation), M1 (month 1), M3 (month 3),
                then +2 months → M5, M7, M9, M11…
   LEN        : M0 (initiation), M6 (month 6),
                then +6 months → M12, M18, M24, M30…
   Custom (Admin) options: M0 then every <interval> months.
   The Admin calendar only moves the suggested DATE (snapped to a working day);
   the visit NUMBER always stays on the option's formula. */
const OPTION_SCHEDULE = {
  oral: { seed: [0, 1, 3], step: 3 },   // M0, M1, M3, M6, M9, M12, M15, M18…
  cab:  { seed: [0, 1, 3], step: 2 },   // M0, M1, M3, M5, M7, M9, M11…
  len:  { seed: [0, 6],    step: 6 },   // M0, M6, M12, M18, M24, M30…
  dvr:  { seed: [0, 1, 2, 3], step: 1 },// legacy DVR records - monthly
};
/* Pure formula - milestones are computed, never capped:
   months ≤ last seed  → the printed seed list
   months > last seed  → lastSeed + n×step, unlimited */
function milestoneFloor(months, cfg) {
  const last = cfg.seed[cfg.seed.length - 1];
  if (months <= last) return cfg.seed.reduce((b, s) => s <= months ? s : b, 0);
  return last + Math.floor((months - last) / cfg.step) * cfg.step;
}
function milestoneNext(months, cfg) {
  const hit = cfg.seed.find(s => s > months);
  if (hit != null) return hit;
  const last = cfg.seed[cfg.seed.length - 1];
  return last + (Math.floor((months - last) / cfg.step) + 1) * cfg.step;
}
function optionScheduleCfg(opt) {
  const hit = (WORK_CFG.options || []).find(o => opt && opt.startsWith(o.name));
  if (hit) return { seed: [0], step: Math.max(1, +hit.interval || 3) };  // Admin option: M0 + every N months
  if (/cab/i.test(opt)) return OPTION_SCHEDULE.cab;
  if (/len|lenacapavir/i.test(opt)) return OPTION_SCHEDULE.len;
  if (/dvr|dapivirine|ring/i.test(opt)) return OPTION_SCHEDULE.dvr;
  return OPTION_SCHEDULE.oral;
}
/* The initiation date drives the whole visit schedule. It may live on an older
   record for this client - resolve it from the field first, then history. */
function prepInitiationDateValue() {
  const el = document.querySelector('#formSections [data-k="prepInitiationDate"]');
  if (el?.value) return el.value;
  const uic = document.querySelector('#formSections [data-k="prepUic"]')?.value || '';
  const name = document.querySelector('#formSections [data-k="prepClientName"]')?.value || '';
  const rec = (state.records || []).find(r =>
    r.data?.prepInitiationDate &&
    ((uic && r.data?.prepUic === uic) || (name && r.data?.prepClientName === name)));
  if (rec && el) el.value = rec.data.prepInitiationDate;   // carry it into this record
  return rec ? rec.data.prepInitiationDate : '';
}
function autoVisitNumber() {
  const get = k => document.querySelector(`#formSections [data-k="${k}"]`)?.value || '';
  const vt = get('prepVisitType'), opt = get('prepSelectedOption') || get('prepNewOption') || get('prepCurrentOption');
  const vd = get('prepVisitDate') || today();
  let init = prepInitiationDateValue();
  const el = document.querySelector('#formSections [data-k="prepVisitNumber"]');
  if (!el) return;
  if (/reinitiation/i.test(vt)) { el.value = 'Reinitiation, specify'; prepFieldCheck(el); return; }
  const sched = optionScheduleCfg(opt);
  if (/new enrollment|initiation|transfer in/i.test(vt)) {
    // a new initiation starts PrEP at this visit - default the date so the
    // schedule computes even before the user reaches the follow-up tab
    if (/initiation|new enrollment/i.test(vt) && !init) {
      init = vd;
      const ie = document.querySelector('#formSections [data-k="prepInitiationDate"]');
      if (ie && !ie.value) ie.value = vd;
    }
    el.value = /transfer in/i.test(vt) ? el.value || 'M0' : 'M0';
    // auto-generate next visit = first scheduled milestone after M0
    suggestNextVisit(init || vd, sched, 0);
    prepFieldCheck(el); return;
  }
  if (!init) return;
  const months = Math.max(0, Math.round((Date.parse(vd) - Date.parse(init)) / 2629800000));
  const m = milestoneFloor(months, sched);
  setSelVal(el, 'M' + m);
  suggestNextVisit(init, sched, m);
  prepFieldCheck(el);
}
/* Set a select's value, appending the option when the milestone isn't in the
   printed Code I list (M15, M21, M30… are generated by the formula) */
function setSelVal(sel, val) {
  if (!sel || val == null || val === '') return;
  if (![...sel.options].some(o => o.value === val)) sel.appendChild(new Option(val, val));
  sel.value = val;
}
// Auto-generate the next appointment: initiation + next scheduled milestone, snapped to a working day
function suggestNextVisit(initDate, sched, curMonth) {
  const nv = document.querySelector('#formSections [data-k="prepNextVisitDate"]');
  if (!initDate) return;
  const nextM = milestoneNext(curMonth, sched);
  // Month number (Code I) = the NEXT counting visit number after this one
  setSelVal(document.querySelector('#formSections [data-k="prepMonthNumber"]'), 'M' + nextM);
  if (!nv) return;
  const d = new Date(initDate + 'T00:00:00');
  d.setMonth(d.getMonth() + nextM);
  let s = d.toISOString().slice(0, 10);
  if (!isWorkingDay(s)) s = snapToWorkingDay(s);
  // don't clobber a user-entered date - only fill if empty or still holding our last suggestion
  if (!nv.value || nv.value === nv.dataset.suggested) {
    nv.value = s;
    nv.dataset.suggested = s;
  }
  nv.title = `Suggested next visit: M${nextM} on ${s} (working-day adjusted - editable)`;
}

/* ─────────────── Admin page (hearts360-style schedule) ─────────────── */
async function loadAdmin() {
  await loadWorkConfig();
  const yr = new Date().getFullYear();
  const yEl = document.getElementById('admHolYear'); if (yEl) yEl.textContent = yr;
  const cEl = document.getElementById('admCalYear'); if (cEl) cEl.textContent = '- ' + yr;
  document.getElementById('admWorkDays').innerHTML = WD_NAMES.map((n, i) =>
    `<label style="display:flex;align-items:center;gap:5px;font-size:12px;font-weight:700;background:${WORK_CFG.workDays.includes(i) ? '#eff6ff' : '#f8fafc'};border:1px solid ${WORK_CFG.workDays.includes(i) ? '#93c5fd' : '#e2e8f0'};border-radius:8px;padding:6px 10px;cursor:pointer;">
      <input type="checkbox" data-wd="${i}" ${WORK_CFG.workDays.includes(i) ? 'checked' : ''}/> ${n}</label>`).join('');
  renderOffTable(); renderHolTable(); renderAdminCalendar(); renderOptTable();
  document.getElementById('admMsg').textContent = '';
}
/* PrEP options - built-in are read-only, custom ones are removable */
function renderOptTable() {
  const tb = document.querySelector('#admOptTable tbody');
  if (!tb) return;
  const builtIn = [['1. Oral PrEP', 15, 'Any', 'M0, M1, then 3-monthly'], ['2. CAB LA', 15, 'Any', 'M0, M1, then 2-monthly'], ['3. LEN', 16, 'Any', 'M0, then 6-monthly']];
  let rows = builtIn.map(([n, a, s, iv]) =>
    `<tr style="border-bottom:1px solid #f1f5f9;color:#475569;">
      <td style="padding:6px 8px;font-weight:700;">${esc(n)} <span style="font-size:10px;color:#94a3b8;">(built-in)</span></td>
      <td style="padding:6px 8px;">≥ ${a}</td><td style="padding:6px 8px;">${s}</td><td style="padding:6px 8px;">${iv}</td><td></td></tr>`).join('');
  rows += (WORK_CFG.options || []).map((o, i) =>
    `<tr style="border-bottom:1px solid #f1f5f9;">
      <td style="padding:6px 8px;font-weight:700;">${esc(o.name)}</td>
      <td style="padding:6px 8px;">≥ ${o.minAge || 0}</td>
      <td style="padding:6px 8px;">${o.femaleOnly ? 'Female only' : 'Any'}</td>
      <td style="padding:6px 8px;">Every ${o.interval || 3} month(s)</td>
      <td style="padding:6px 8px;"><b style="cursor:pointer;color:#b91c1c;" onclick="admDelOption(${i})">✕</b></td></tr>`).join('');
  tb.innerHTML = rows;
}
function admAddOption() {
  const name = document.getElementById('admOptName').value.trim();
  if (!name) { toast('Enter an option name', true); return; }
  const all = ['1. Oral PrEP', '2. CAB LA', '3. LEN'].concat((WORK_CFG.options || []).map(o => o.name));
  if (all.some(n => n.toLowerCase() === name.toLowerCase())) { toast('This option already exists', true); return; }
  WORK_CFG.options = WORK_CFG.options || [];
  WORK_CFG.options.push({
    name,
    minAge: Math.max(0, Math.min(120, +document.getElementById('admOptMinAge').value || 0)),
    femaleOnly: document.getElementById('admOptFemaleOnly').checked,
    interval: Math.max(1, Math.min(24, +document.getElementById('admOptInterval').value || 3)),
  });
  document.getElementById('admOptName').value = '';
  renderOptTable(); applyCustomOptions();
  toast('Option added - auto-saving…'); scheduleAdmSave();
}
function admDelOption(i) {
  WORK_CFG.options.splice(i, 1);
  renderOptTable();
  toast('Removed - auto-saving…'); scheduleAdmSave();
}
function switchHtml(on, fn) {
  return `<label style="position:relative;display:inline-block;width:34px;height:19px;cursor:pointer;">
    <input type="checkbox" ${on ? 'checked' : ''} onchange="${fn}" style="opacity:0;width:0;height:0;"/>
    <span style="position:absolute;inset:0;border-radius:999px;background:${on ? '#2563eb' : '#cbd5e1'};transition:.2s;"></span>
    <span style="position:absolute;left:${on ? '17px' : '2px'};top:2px;width:15px;height:15px;border-radius:999px;background:#fff;transition:.2s;"></span></label>`;
}
function admOffKindChange() {
  const k = document.getElementById('admOffKind').value;
  document.getElementById('admOffDates').style.display = k === 'once' ? '' : 'none';
  document.getElementById('admOffRange').style.display = k === 'range' ? '' : 'none';
  document.getElementById('admOffMonthly').style.display = k === 'monthly' ? '' : 'none';
}
function offWhen(o) {
  if (o.kind === 'once') return o.date;
  if (o.kind === 'range') return `${o.from} → ${o.to}`;
  return `Days ${o.fromDay}–${o.toDay} of each month`;
}
function renderOffTable() {
  const tb = document.querySelector('#admOffTable tbody');
  const rows = (WORK_CFG.offPeriods || []).map((o, i) =>
    `<tr style="border-bottom:1px solid #f1f5f9;">
      <td style="padding:6px 8px;">${switchHtml(o.enabled !== false, `admToggleOff(${i})`)}</td>
      <td style="padding:6px 8px;font-weight:700;">${esc(o.label)}</td>
      <td style="padding:6px 8px;">${o.kind === 'once' ? 'One-off' : o.kind === 'range' ? 'Range' : 'Monthly'}</td>
      <td style="padding:6px 8px;color:#475569;">${esc(offWhen(o))}</td>
      <td style="padding:6px 8px;"><b style="cursor:pointer;color:#b91c1c;" onclick="admDelOff(${i})">✕</b></td></tr>`).join('');
  tb.innerHTML = rows || '<tr><td colspan="5" style="padding:10px;color:#94a3b8;"><em>No custom closures - only public holidays and weekend rules apply.</em></td></tr>';
}
function admAddOff() {
  const kind = document.getElementById('admOffKind').value;
  const label = document.getElementById('admOffLabel').value.trim() || 'Closure';
  const o = { label, kind, enabled: true };
  if (kind === 'once') { o.date = document.getElementById('admOffDate').value; if (!o.date) { toast('Pick a date', true); return; } }
  else if (kind === 'range') {
    o.from = document.getElementById('admOffFrom').value; o.to = document.getElementById('admOffTo').value;
    if (!o.from || !o.to) { toast('Pick both dates', true); return; }
    if (o.to < o.from) { toast('End date must be after start date', true); return; }
  } else {
    o.fromDay = Math.max(1, Math.min(31, +document.getElementById('admOffFromDay').value || 1));
    o.toDay = Math.max(o.fromDay, Math.min(31, +document.getElementById('admOffToDay').value || o.fromDay));
  }
  WORK_CFG.offPeriods.push(o);
  document.getElementById('admOffLabel').value = '';
  renderOffTable(); renderAdminCalendar(); scheduleAdmSave();
}
function admToggleOff(i) { const o = WORK_CFG.offPeriods[i]; o.enabled = o.enabled === false; renderOffTable(); renderAdminCalendar(); scheduleAdmSave(); }
function admDelOff(i) { WORK_CFG.offPeriods.splice(i, 1); renderOffTable(); renderAdminCalendar(); scheduleAdmSave(); }
function renderHolTable() {
  const tb = document.querySelector('#admHolTable tbody');
  const fmt = d => new Date(d + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' });
  const typeColor = { National: '#0369a1', Religious: '#7c3aed', Manual: '#b45309' };
  let rows = (WORK_CFG.holidays || []).map((h, i) =>
    `<tr style="border-bottom:1px solid #f1f5f9;${h.enabled === false ? 'opacity:.45;' : ''}">
      <td style="padding:6px 8px;">${switchHtml(h.enabled !== false, `admToggleHol(${i})`)}</td>
      <td style="padding:6px 8px;font-weight:700;">${fmt(h.date)}</td>
      <td style="padding:6px 8px;">${esc(h.name)}</td>
      <td style="padding:6px 8px;color:#475569;">${h.day || ''}</td>
      <td style="padding:6px 8px;"><span style="font-size:10px;font-weight:800;padding:3px 8px;border-radius:999px;background:${(typeColor[h.type] || '#64748b')}18;color:${typeColor[h.type] || '#64748b'};">${h.type}</span></td></tr>`).join('');
  rows += (WORK_CFG.extraHolidays || []).map((h, i) =>
    `<tr style="border-bottom:1px solid #f1f5f9;">
      <td style="padding:6px 8px;">${switchHtml(true, `admDelExtra(${i})`)}</td>
      <td style="padding:6px 8px;font-weight:700;">${fmt(h.date)}</td>
      <td style="padding:6px 8px;">${esc(h.name)}</td>
      <td style="padding:6px 8px;color:#475569;">${new Date(h.date + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'long' })}</td>
      <td style="padding:6px 8px;"><span style="font-size:10px;font-weight:800;padding:3px 8px;border-radius:999px;background:#b4530918;color:#b45309;">Manual</span></td></tr>`).join('');
  tb.innerHTML = rows;
}
function admToggleHol(i) { const h = WORK_CFG.holidays[i]; h.enabled = h.enabled === false; renderHolTable(); renderAdminCalendar(); scheduleAdmSave(); }
function admAddExtra() {
  const d = document.getElementById('admExtraDate').value, n = document.getElementById('admExtraName').value.trim();
  if (!d) { toast('Pick a date', true); return; }
  WORK_CFG.extraHolidays.push({ date: d, name: n || 'Holiday' });
  document.getElementById('admExtraDate').value = document.getElementById('admExtraName').value = '';
  renderHolTable(); renderAdminCalendar(); scheduleAdmSave();
}
function admDelExtra(i) { WORK_CFG.extraHolidays.splice(i, 1); renderHolTable(); renderAdminCalendar(); scheduleAdmSave(); }
/* Settings auto-save: any admin change persists after a short pause. */
let _admSaveT = null;
function scheduleAdmSave() {
  const m = document.getElementById('admMsg');
  if (m) { m.style.color = '#b45309'; m.textContent = 'Unsaved changes…'; }
  clearTimeout(_admSaveT);
  _admSaveT = setTimeout(admSave, 1200);
}
async function admSave() {
  const workDays = [...document.querySelectorAll('#admWorkDays [data-wd]:checked')].map(c => +c.dataset.wd);
  const m = document.getElementById('admMsg');
  if (!workDays.length) {
    if (m) { m.style.color = '#be123c'; m.textContent = '⛔ At least one working day is required - not saved.'; }
    toast('At least one working day is required', true); return;
  }
  if (m) { m.style.color = '#b45309'; m.textContent = 'Saving…'; }
  const disabledHolidays = (WORK_CFG.holidays || []).filter(h => h.enabled === false).map(h => h.key);
  try {
    await api('settings', { method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ workDays, disabledHolidays, extraHolidays: WORK_CFG.extraHolidays, offPeriods: WORK_CFG.offPeriods, options: WORK_CFG.options || [] }) });
    WORK_CFG.workDays = workDays;
    applyCustomOptions();
    const m2 = document.getElementById('admMsg');
    if (m2) { m2.style.color = '#15803d'; m2.textContent = '✔ Settings saved - applied to all appointment date pickers.'; }
    toast('Working calendar saved');
  } catch (e) {
    const m3 = document.getElementById('admMsg');
    if (m3) { m3.style.color = '#be123c'; m3.textContent = 'Save failed: ' + e.message; }
    toast(e.message, true);
  }
}
function renderAdminCalendar() {
  const host = document.getElementById('admCalendar');
  if (!host) return;
  const yr = new Date().getFullYear();
  const mon = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  host.innerHTML = mon.map((mn, mi) => {
    const first = new Date(yr, mi, 1);
    const days = new Date(yr, mi + 1, 0).getDate();
    let cells = '<div style="display:grid;grid-template-columns:repeat(7,1fr);gap:2px;">';
    ['S', 'M', 'T', 'W', 'T', 'F', 'S'].forEach(w => cells += `<div style="font-size:9px;font-weight:800;color:#94a3b8;text-align:center;">${w}</div>`);
    for (let i = 0; i < first.getDay(); i++) cells += '<div></div>';
    for (let d = 1; d <= days; d++) {
      const ds = `${yr}-${String(mi + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
      const why = closedReason(ds);
      const wd = isWorkingDay(ds);
      cells += `<div title="${why || (wd ? 'Working day' : 'Non-working day')}" style="font-size:10px;text-align:center;padding:2px 0;border-radius:4px;font-weight:${why ? '800' : '500'};background:${why ? '#fef3c7;color:#92400e' : wd ? 'transparent;color:#334155' : '#f1f5f9;color:#94a3b8'};">${d}</div>`;
    }
    cells += '</div>';
    return `<div style="border:1px solid #e2e8f0;border-radius:10px;padding:10px;background:#fff;"><div style="font-size:12px;font-weight:800;margin-bottom:6px;">${mn} ${yr}</div>${cells}</div>`;
  }).join('');
}

/* ─────────────── Excel exports ─────────────── */
/* 13 Dec 2026: from Reports > Period report the export uses THAT page's period (All dates / This month / Last
   month / From - To). It used the Register page's hidden filters instead: its search box (filled with one
   client's code by the "Visits" button) and its dates - so the file came out empty. */
async function exportRegisterXlsx(source) {
  if (!state.records || !state.records.length) { try { await loadRecords(); } catch (e) {} }
  let rows, fromLbl, toLbl;
  if (source === 'report') {
    const f = document.getElementById('repFrom')?.value || '', t = document.getElementById('repTo')?.value || '';
    rows = state.records.filter(r => {
      const d = r.recordDate || r.data?.prepVisitDate || '';
      return (!f || d >= f) && (!t || d <= t);
    });
    fromLbl = f || 'all'; toLbl = t || today();
    if (!rows.length) { toast('No PrEP record in this period - nothing to export.', true); return; }
  } else {
    rows = filteredRegRecords();
    fromLbl = document.getElementById('regFrom').value || 'all'; toLbl = document.getElementById('regTo').value || today();
    if (!rows.length) { toast('No record matches the Register filters (dates / search) - nothing to export.', true); return; }
  }
  /* 13 Dec 2026: sheet 1 has ONE row per person - a record is matched to its client of the Clients page through
     any of that client's identifiers (UIC, UPID, client code, Medisoft number). One person saved under two
     identifiers gave two rows (38 rows for 34 clients). */
  if (!state.clients || !state.clients.length) { try { await loadClients(); } catch (e) {} }
  const alias = new Map();
  (state.clients || []).forEach(c => {
    [c.key, c.uic, c.upid, ...(c.keys || [])].forEach(k => { if (k) alias.set('k:' + String(k).trim().toLowerCase(), c.key); });
    (c.medisoftIds || []).forEach(m => { if (m) alias.set('m:' + String(m).trim(), c.key); });
  });
  const personOf = (r) => {
    for (const k of [r.data?.prepUic, r.data?.prepClientKey, r.clientId]) {
      const hit = k && alias.get('k:' + String(k).trim().toLowerCase()); if (hit) return hit;
    }
    const m = r.data?.prepRegistrationNumber && alias.get('m:' + String(r.data.prepRegistrationNumber).trim());
    return m || r.data?.prepUic || r.clientId || r.id;
  };
  const seen = new Set(); const s1 = [];
  for (const r of [...rows].reverse()) {
    const key = personOf(r);
    if (key && seen.has(key)) continue;
    if (key) seen.add(key);
    s1.push(SHEET1_COLS.map(([, fn]) => fn(r) ?? ''));
  }
  const s2 = rows.map((r, i) => [i + 1, ...REG_COLS.map(([, fn]) => fn(r) ?? '')]);
  const wb = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet([SHEET1_COLS.map(c => c[0]), ...s1]), 'General details');
  XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet([['No.', ...REG_COLS.map(c => c[0])], ...s2]), 'Enrollment& follow up');
  XLSX.writeFile(wb, `Generic-PrEP-Form_${fromLbl}_to_${toLbl}.xlsx`);
}
function exportClientsXlsx() {
  const wb = XLSX.utils.book_new();
  const headers = ['No.', 'Names', 'UIC', 'Sex', 'DOB', 'Phone', 'Registered', 'Last visit', 'Outcome'];
  /* 13 Dec 2026: exports what the list shows (search + period) */
  const rows = filteredClients().map((c, i) => [i + 1, c.name, c.uic, c.sex, c.dob, c.phone, c.registrationDate, c.lastVisit, c.outcome]);
  XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet([headers, ...rows]), 'PrEP Clients');
  XLSX.writeFile(wb, `prep_clients_${today()}.xlsx`);
}
function exportAppointmentsXlsx() {
  const wb = XLSX.utils.book_new();
  const rows = appointmentRows().map((x, i) => [i + 1, x.visitDate, x.name, x.phone, x.uic, x.option, x.rv, x.mn, x.outcome]);
  XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet([['No.', 'Visit Date', 'Client', 'Phone', 'UIC', 'PrEP Option', 'Next RV', 'Month No.', 'Outcome'], ...rows]), 'Appointments');
  XLSX.writeFile(wb, `prep_appointments_${today()}.xlsx`);
}

/* ─────────────── Register New Patient (hearts360 tracker-parity panel) ─────────────── */
const MONTHS = ['January','February','March','April','May','June','July','August','September','October','November','December'];
let regCodeManual = false, upidToken = 0;
function genPatientCode() { return 'PREP-' + String(Math.floor(100000 + Math.random() * 900000)); }
function regenCode() { document.getElementById('regCode').value = genPatientCode(); document.getElementById('regCodeState').textContent = 'Auto-generated'; regCodeManual = false; window._regExisting = null; }
function regErr(msg) { const e = document.getElementById('regError'); e.textContent = msg || ''; e.style.display = msg ? 'block' : 'none'; }
function regDob() {
  const y = document.getElementById('regDobY').value, m = document.getElementById('regDobM').value, d = document.getElementById('regDobD').value;
  return (y && m && d) ? `${y}-${String(m).padStart(2,'0')}-${String(d).padStart(2,'0')}` : '';
}
function regReq() {
  const checks = [
    document.getElementById('regNida').value.trim() !== '' || document.querySelector('#regIdDoc input:checked')?.value === 'other',
    document.getElementById('regFirst').value.trim() !== '',
    document.getElementById('regLast').value.trim() !== '',
    document.querySelector('#regIdDoc input:checked, [name="regsex"]:checked') !== null,
    regDob() !== '',
    document.getElementById('regDistrict').value !== '',
    document.getElementById('regSector').value !== '',
    document.getElementById('regCell').value !== '',
    document.getElementById('regInsurance').value !== '',
    !['musa','rssb'].includes(document.getElementById('regInsurance').value) || document.getElementById('regIdentifier').value.trim() !== '',
    document.getElementById('regInsEligible').value !== '',
  ];
  const done = checks.filter(Boolean).length;
  const p = document.getElementById('regProgress');
  document.getElementById('regProgressText').textContent = `${done} of ${checks.length} required completed`;
  p.classList.toggle('ok', done === checks.length);
  return done === checks.length;
}
/* Medisoft reception registration helpers: same insurance-dependent display,
   percentage/category sets and household-member selection as
   app/views/forms/registration.php + app/views/js/registration.js */
const INS_SCHEME = { musa: 'cbhi', rssb: 'rama', mmi: 'mmi' };
function regInsuranceChange() {
  const ins = document.getElementById('regInsurance')?.value || '';
  const show = (cls, on) => document.querySelectorAll('.' + cls).forEach(el => el.style.display = on ? '' : 'none');
  show('reg-musa', ins === 'musa');                                   // CBHI NIDA, chef, zone, disability/prisoner
  show('reg-musa-id', ins === 'musa' || ins === 'rssb');              // identifier (head of household / card ID)
  show('reg-rssb', ins === 'rssb');                                   // departement
  show('reg-ins-extra', ['sanlam', 'radiant', 'rssb', 'mmi'].includes(ins)); // serie + adherent
  show('reg-prisoner', ins === 'prisoner');                           // station police
  const mw = document.getElementById('regMemberWrap');
  if (mw) { mw.style.display = INS_SCHEME[ins] ? '' : 'none'; const ms = document.getElementById('regInsMember'); if (ms) ms.innerHTML = '<option value="">-- Select Member --</option>'; window._insMembers = null; }
  const lbl = document.getElementById('regIdentifierLabel'), idf = document.getElementById('regIdentifier');
  if (lbl && idf) {
    if (ins === 'musa') { lbl.textContent = 'Head of Household Identifier'; idf.placeholder = 'Enter Head of Household Identifier'; }
    else if (ins === 'rssb') { lbl.textContent = 'Card ID'; idf.placeholder = 'Enter RSSB Card ID'; }
  }
  const p = document.getElementById('regPercentage'), pl = document.getElementById('regPercentageLabel');
  if (p && pl) {
    let opts = [], fixed = null;
    if (ins === 'musa') { pl.textContent = 'Category'; opts = [1, 2, 3]; }
    else if (ins === 'rssb' || ins === 'mmi') { pl.textContent = 'Percentage'; opts = [15]; fixed = 15; }
    else if (ins === 'indigent' || ins === 'prisoner') { pl.textContent = 'Percentage'; opts = [100]; fixed = 100; }
    else if (ins === 'GBV' || ins === 'prive') { pl.textContent = 'Percentage'; opts = [0]; fixed = 0; }
    else if (ins !== '') { pl.textContent = 'Percentage'; opts = [0, 5, 10, 15, 20, 25, 50, 100]; }
    p.innerHTML = '<option value="">-- Select --</option>' + opts.map(v => `<option${v === fixed ? ' selected' : ''}>${v}</option>`).join('');
  }
  const btn = document.getElementById('regInsCheckBtn');
  if (btn) { const on = !!INS_SCHEME[ins]; btn.disabled = !on; btn.style.opacity = on ? 1 : .5;
    btn.title = on ? '' : 'Eligibility check is available for musa / rssb / mmi only'; }
  if (ins === 'prisoner') {
    const st = document.getElementById('regStation'), sec = document.getElementById('regSector');
    if (st && sec && st.options.length <= 1) st.innerHTML = sec.innerHTML;
  }
  if (typeof regReq === 'function') regReq();
}
function regInsMemberPick() {
  const sel = document.getElementById('regInsMember');
  const selected = sel?.options[sel.selectedIndex];
  if (!selected || selected.value === '') return;
  const ins = document.getElementById('regInsurance')?.value || '';
  const firstName = selected.dataset.firstName || '', lastName = selected.dataset.lastName || '';
  const gender = selected.dataset.gender || '', dob = selected.dataset.dob || '';
  const documentNumber = selected.dataset.document || '';
  document.getElementById('regLast').value = lastName;
  document.getElementById('regFirst').value = firstName;
  if (ins === 'musa') {   // HEAD member -> chef of household + insurance number (reception rule)
    const head = Array.from(sel.options).find(o => o.dataset.type === 'HEAD');
    document.getElementById('regChef').value = head ? `${head.dataset.lastName || ''} ${head.dataset.firstName || ''}`.trim() : '';
    document.getElementById('regInsNumber').value = head?.dataset.insuranceNumber || '';
  }
  if (ins === 'rssb') document.getElementById('regInsNumber').value = selected.dataset.insuranceNumber || '';
  if (gender) { const r = document.querySelector(`[name="regsex"][value="${/^f/i.test(gender) ? 'Female' : 'Male'}"]`); if (r) r.checked = true; }
  if (dob && dob.includes('-')) { const [y, m, d] = dob.split('-'); document.getElementById('regDobY').value = +y; document.getElementById('regDobM').value = +m; document.getElementById('regDobD').value = +d; }
  if (documentNumber) {
    document.getElementById('regCbhiNida').value = documentNumber;
    if (/^\d{16}$/.test(documentNumber)) { document.getElementById('regNida').value = documentNumber; regNidaLookup(); }
  }
  regBenefitSet(); regReq();
}
/* Auto-verify on identifier entry - same as registration.js fetchEligibility():
   GET app/api/rssb_lookup.php?scheme=cbhi|rama&identifier=... then populate the
   members dropdown; member pick autofills (HEAD -> chef + insurance number). */
let _regInsT = null;
function regInsDebounce() { clearTimeout(_regInsT); _regInsT = setTimeout(regInsAuto, 900); }
function regInsAuto() {
  const ins = document.getElementById('regInsurance')?.value || '';
  const scheme = INS_SCHEME[ins];
  const idf = document.getElementById('regIdentifier')?.value.trim() || '';
  if (!scheme || !idf || ins === 'mmi') return;      // mmi has no household lookup in reception
  const st = document.getElementById('regInsStatus'), sel = document.getElementById('regInsMember');
  st.style.color = '#64748b'; st.textContent = 'Checking eligibility…';
  if (sel) sel.innerHTML = '';
  fetch('../app/api/rssb_lookup.php?scheme=' + encodeURIComponent(scheme) + '&identifier=' + encodeURIComponent(idf))
    .then(r => r.json())
    .then(json => {
      if (json.status === 'error' && json.http === 404) { st.style.color = '#b45309'; st.textContent = 'Not found - verify the Head of Household Identifier.'; return; }
      if (json.status !== 'success') { st.style.color = '#be123c'; st.textContent = json.message || 'Eligibility check failed'; return; }
      const ie2 = document.getElementById("regInsEligible");
      if (!json.data?.is_eligible) { st.style.color = "#be123c"; st.textContent = "Patient is not eligible"; if (ie2) { ie2.value = "N"; regReq(); } return; }
      if (ie2) { ie2.value = "Y"; regReq(); }
      if (scheme === 'cbhi') { regPopulateCbhi(json.data.details?.members || []); st.style.color = '#15803d'; st.textContent = 'CBHI eligibility confirmed - pick the member.'; }
      else if (scheme === 'rama') { regPopulateRama(json.data.details || {}); st.style.color = '#15803d'; st.textContent = 'RSSB eligibility confirmed - pick the member.'; }
    })
    .catch(e => { st.style.color = '#be123c'; st.textContent = 'Eligibility check failed: ' + e.message; });
}
function regPopulateCbhi(members) {
  const sel = document.getElementById('regInsMember'); if (!sel) return;
  sel.innerHTML = '<option value="">-- Select Member --</option>';
  members.forEach(m => {
    const opt = document.createElement('option');
    opt.value = m.memberId || '';
    opt.textContent = `${m.firstName || ''} ${m.lastName || ''} (${m.type || ''})`.trim();
    opt.dataset.firstName = m.firstName || ''; opt.dataset.lastName = m.lastName || '';
    opt.dataset.gender = m.gender || ''; opt.dataset.dob = m.dateOfBirth || '';
    opt.dataset.document = m.documentNumber || ''; opt.dataset.type = m.type || '';
    if (m.type === 'HEAD') opt.dataset.insuranceNumber = m.documentNumber || '';
    sel.appendChild(opt);
  });
}
function regPopulateRama(d) {
  const sel = document.getElementById('regInsMember'); if (!sel) return;
  sel.innerHTML = '<option value="">-- Select Member --</option>';
  const opt = document.createElement('option');
  opt.value = d.cardId || '';
  opt.textContent = `${d.firstName || ''} ${d.lastName || ''} (RSSB)`.trim();
  opt.dataset.firstName = d.firstName || ''; opt.dataset.lastName = d.lastName || '';
  opt.dataset.gender = d.gender || ''; opt.dataset.dob = d.dateOfBirth || '';
  opt.dataset.document = d.nationalId || ''; opt.dataset.insuranceNumber = d.mainAffiliateId || '';
  sel.appendChild(opt);
}
function regBenefitSet() {
  const b = document.getElementById('regBeneficiary');
  if (b) b.value = (document.getElementById('regLast').value.trim() + ' ' + document.getElementById('regFirst').value.trim()).trim();
}
/* Insurance eligibility - same logic as Reception / Billing new-patient check:
   POST app/api/insurance_eligibility.php {insuranceType(cbhi|rama|mmi),
   identifier, fosaid, sendOTP} -> household + dependents member cards;
   MMI adds an OTP verify card -> app/api/otp_verification.php
   {insuranceType:'mmi', identifier, otpCode, fosaid}. */
let _fosaid = null, _insOtpCtx = null;
function insPick(o, keys, fb = '') {
  for (const k of keys) { const v = o?.[k]; if (v !== undefined && v !== null && String(v).trim() !== '') return v; }
  return fb;
}
function insTruth(v) { return v === true || v === 1 || ['1','true','y','yes'].includes(String(v).toLowerCase()); }
function insMemberLike(m) {
  if (!m || typeof m !== 'object' || Array.isArray(m)) return false;
  const name = insPick(m, ['fullName', 'names', 'name']);
  const id = insPick(m, ['documentNumber', 'nid', 'identifier', 'cardNumber', 'patientId', 'id']);
  const rel = insPick(m, ['relationship', 'relation', 'memberType', 'dependentType']);
  const hasElig = m.isEligible !== undefined || m.eligible !== undefined || m.status !== undefined;
  return !!name && (!!id || !!rel || hasElig);
}
function insMemberKey(m) {
  return (insPick(m, ['patientId', 'patientID', 'id']) ||
          insPick(m, ['documentNumber', 'nid', 'identifier', 'cardNumber']) ||
          JSON.stringify(m)).toLowerCase();
}
function insFindArrays(node, out, depth = 0) {
  if (!node || typeof node !== 'object' || depth > 6) return;
  for (const [k, v] of Object.entries(node)) {
    if (Array.isArray(v) && v.length) { const ms = v.filter(insMemberLike); if (ms.length) out.push({ key: k, arr: ms }); }
    else if (v && typeof v === 'object') insFindArrays(v, out, depth + 1);
  }
}
function insScore(key, arr) {
  const k = String(key || '').toLowerCase(); let s = 0;
  if (k.includes('depend')) s += 6; if (k.includes('descend')) s += 6; if (k.includes('benef')) s += 4;
  if (k.includes('member')) s += 3; if (k.includes('family')) s += 3; if (k.includes('child')) s += 3;
  return s + Math.min(arr.length, 5);
}
function insHousehold(resp) {
  const root = resp?.data ?? resp?.payload ?? resp?.result ?? null;
  let household = null;
  if (root && typeof root === 'object' && !Array.isArray(root))
    household = root.principal || root.householdHead || root.primaryMember || root.head || root;
  const arrays = []; if (root && typeof root === 'object') insFindArrays(root, arrays, 0);
  arrays.sort((a, b) => insScore(b.key, b.arr) - insScore(a.key, a.arr));
  const merged = []; for (const it of arrays) if (insScore(it.key, it.arr) >= 4) merged.push(...it.arr);
  const seen = new Set(), dependents = [];
  const hk = household ? insMemberKey(household) : ''; if (hk) seen.add(hk);
  for (const d of merged) { const k = insMemberKey(d); if (!seen.has(k)) { seen.add(k); dependents.push(d); } }
  return { household, dependents };
}
function insCard(m, role) {
  const name = insPick(m, ['fullName', 'names', 'name'], 'Unknown name');
  const ok = insTruth(insPick(m, ['isEligible', 'eligible'], false));
  const status = insPick(m, ['status', 'eligibilityStatus']);
  const kv = [
    ['Document', insPick(m, ['documentNumber', 'nid', 'identifier', 'cardNumber'])],
    ['Gender', insPick(m, ['gender', 'sex'])],
    ['DOB', insPick(m, ['dateOfBirth', 'dob'])],
    ['Relationship', insPick(m, ['relationship', 'relation', 'memberType', 'dependentType'])],
    ['Patient ID', insPick(m, ['patientId', 'patientID', 'id'])],
    ['Coverage start', insPick(m, ['eligibilityStartDate', 'startDate'])],
    ['Coverage end', insPick(m, ['eligibilityEndDate', 'endDate'])],
    ['Gov sponsored', m?.isGovernmentSponsored !== undefined ? String(m.isGovernmentSponsored) : ''],
  ].filter(x => x[1] !== '' && x[1] != null);
  return `<div style="border:1px solid #e2e8f0;border-radius:12px;padding:12px;background:#fff;">
    <div style="display:flex;justify-content:space-between;gap:10px;align-items:flex-start;">
      <div><div style="font-weight:800;color:#0f172a;">${esc(name)}</div>
        <div style="font-size:11.5px;color:#64748b;">${kv.slice(0, 3).map(x => esc(x[1])).join(' · ')}</div></div>
      <div style="text-align:right;flex:none;">
        <span style="display:inline-flex;padding:4px 10px;border-radius:999px;font-size:12px;font-weight:700;border:1px solid ${ok ? '#86efac' : '#fca5a5'};background:${ok ? '#f0fdf4' : '#fef2f2'};color:${ok ? '#15803d' : '#be123c'};">${ok ? '✓ Eligible' : '✗ Not eligible'}</span>
        ${status ? `<div style="font-size:11px;color:#64748b;margin-top:4px;">${esc(status)}</div>` : ''}
        ${role ? `<div style="font-size:10px;color:#475569;margin-top:4px;border:1px solid #e2e8f0;border-radius:999px;display:inline-block;padding:2px 8px;">${esc(role)}</div>` : ''}
      </div>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:4px 14px;font-size:12px;margin-top:8px;border-top:1px dashed #e2e8f0;padding-top:8px;">
      ${kv.map(([k, v]) => `<div><span style="color:#64748b;">${k}:</span> ${esc(v)}</div>`).join('')}
    </div></div>`;
}
function insOtpCard() {
  if (!_insOtpCtx?.identifier) return '';
  return `<div style="border:1px solid #fde68a;border-radius:12px;padding:12px;background:#fffbeb;">
    <div style="font-weight:800;color:#0f172a;margin-bottom:4px;">🔐 OTP Verification (MMI)</div>
    <div style="font-size:12px;color:#64748b;margin-bottom:8px;">Enter the OTP received on the phone for ID: <b>${esc(_insOtpCtx.identifier)}</b></div>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
      <input id="insOtpInput" inputmode="numeric" autocomplete="one-time-code" placeholder="Enter OTP" style="width:180px;padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;"/>
      <button type="button" class="btn btn-primary" onclick="insOtpVerify()">Verify</button>
    </div>
    <div id="insOtpResult" style="margin-top:8px;font-size:12px;"></div></div>`;
}
function insRenderModal(title, resp) {
  const body = document.getElementById('insEligBody');
  if (!body) return;
  document.getElementById('insEligTitle').textContent = title;
  const success = resp && resp.success !== false;
  const msg = resp?.message || resp?.msg || '';
  let html = `<div style="font-size:12px;color:#64748b;margin-bottom:8px;">${esc(msg)}</div>`;
  if (!success) {
    body.innerHTML = html + `<div style="padding:10px 12px;border:1px solid #fca5a5;background:#fef2f2;border-radius:10px;color:#be123c;font-weight:700;">Request failed - ${esc(msg || 'Unknown error')}</div>`;
    document.getElementById('insEligModal').style.display = 'flex';
    return;
  }
  const { household, dependents } = insHousehold(resp);
  const msel = document.getElementById('regInsMember');
  if (msel) {
    window._insMembers = [household, ...dependents].filter(Boolean);
    msel.innerHTML = '<option value="">-- Select Member --</option>';
    window._insMembers.forEach((m, i) => {
      const opt = document.createElement('option');
      const full = String(insPick(m, ['fullName', 'names', 'name'], '')).trim().split(/\s+/).filter(Boolean);
      opt.value = insPick(m, ['patientId', 'id'], String(i));
      opt.textContent = full.join(' ') || ('Member ' + (i + 1));
      opt.dataset.firstName = full.slice(1).join(' ') || full[0] || '';
      opt.dataset.lastName = full[0] || '';
      opt.dataset.gender = insPick(m, ['gender', 'sex'], '');
      opt.dataset.dob = insPick(m, ['dateOfBirth', 'dob'], '');
      opt.dataset.document = insPick(m, ['documentNumber', 'nid'], '');
      opt.dataset.type = i === 0 ? 'HEAD' : '';
      if (i === 0) opt.dataset.insuranceNumber = insPick(m, ['documentNumber', 'identifier', 'cardNumber'], '');
      msel.appendChild(opt);
    });
  }
  if (household) html += `<div style="font-size:11px;font-weight:900;color:#1d4ed8;text-transform:uppercase;letter-spacing:.06em;margin:8px 0 6px;">Household / Principal</div><div style="display:grid;gap:10px;">${insCard(household, 'Household')}${insOtpCard()}</div>`;
  else { const oc = insOtpCard(); if (oc) html += `<div style="display:grid;gap:10px;">${oc}</div>`; }
  html += dependents.length
    ? `<div style="font-size:11px;font-weight:900;color:#1d4ed8;text-transform:uppercase;letter-spacing:.06em;margin:12px 0 6px;">Dependents <span style="color:#64748b;font-weight:600;">${dependents.length} member(s)</span></div><div style="display:grid;gap:10px;">${dependents.map(d => insCard(d, 'Dependent')).join('')}</div>`
    : `<div style="margin-top:10px;font-size:12px;color:#64748b;">No dependents were returned in the response.</div>`;
  body.innerHTML = html;
  document.getElementById('insEligModal').style.display = 'flex';
}
function closeInsEligModal() { const m = document.getElementById('insEligModal'); if (m) m.style.display = 'none'; }
async function regInsCheck() {
  const ins = document.getElementById('regInsurance')?.value || '';
  const type = INS_SCHEME[ins] || '';
  const num = (document.getElementById('regIdentifier')?.value.trim() || document.getElementById('regInsNumber')?.value.trim() || '');
  const st = document.getElementById('regInsStatus');
  if (!type) { st.style.color = '#be123c'; st.textContent = 'Eligibility check applies to musa (CBHI), rssb (RAMA) or mmi insurance.'; return; }
  if (!num) { st.style.color = '#be123c'; st.textContent = ins === 'musa' ? 'Enter the Head of Household identifier first.' : ins === 'rssb' ? 'Enter the RSSB Card ID first.' : 'Enter the member/card number first.'; return; }
  try {
    if (_fosaid === null) { const f = await api('fosaid'); _fosaid = f.fosaid || ''; }
    if (!_fosaid) { st.style.color = '#be123c'; st.textContent = 'FOSA not configured - the facility code is missing in the system.'; return; }
    st.style.color = '#64748b'; st.textContent = 'Checking eligibility…';
    const ctl = new AbortController(); const tm = setTimeout(() => ctl.abort(), 45000);
    const j = await fetch('../app/api/insurance_eligibility.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ insuranceType: type, identifier: num, fosaid: _fosaid, sendOTP: true }), signal: ctl.signal
    }).then(r => r.json().catch(() => null)).finally(() => clearTimeout(tm));
    _insOtpCtx = type === 'mmi' ? { identifier: num } : null;
    insRenderModal(type.toUpperCase() + ' Eligibility Result', j || { success: false, message: 'Invalid response' });
    const { household } = insHousehold(j || {});
    const elig = household ? insPick(household, ['isEligible', 'eligible'], null) : null;
    const ok = insTruth(elig);
    if (elig !== null) {
      st.style.color = ok ? '#15803d' : '#be123c';
      st.textContent = ok ? '✓ Insurance ELIGIBLE - member details above.' : '⛔ Insurance NOT eligible - member details above.';
      const ie = document.getElementById('regInsEligible');   // PrEP - carries into Eligibility screening
      if (ie) { ie.value = ok ? 'Y' : 'N'; regReq(); }
    } else {
      st.style.color = '#64748b'; st.textContent = 'Result shown in the dialog - see member cards.';
    }
    window._regInsResult = { insurance: ins, scheme: type, number: num, eligible: ok };
  } catch (e) { st.style.color = '#be123c'; st.textContent = 'Eligibility check failed: ' + e.message; }
}
async function insOtpVerify() {
  const code = document.getElementById('insOtpInput')?.value.trim() || '';
  const box = document.getElementById('insOtpResult');
  if (!code) { if (box) box.innerHTML = '<span style="color:#be123c;">Enter the OTP from the phone.</span>'; return; }
  try {
    box.innerHTML = '<span style="color:#64748b;">Verifying OTP…</span>';
    const j = await fetch('../app/api/otp_verification.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ insuranceType: 'mmi', identifier: _insOtpCtx.identifier, otpCode: code, fosaid: _fosaid })
    }).then(r => r.json().catch(() => null));
    const fail = !j || j.success === false;
    box.innerHTML = fail
      ? `<span style="color:#be123c;font-weight:700;">OTP verification failed - ${esc(j?.message || j?.error || 'Unknown error')}</span>`
      : `<span style="color:#15803d;font-weight:700;">✓ OTP verified - ${esc(j?.message || 'Verification successful')}</span>`;
    if (!fail && (j.data || j.result || j.payload)) insRenderModal('MMI Verification Result', j);
  } catch (e) { box.innerHTML = `<span style="color:#be123c;">OTP verification failed: ${esc(e.message)}</span>`; }
}
function regToggleSearch() {
  const p = document.getElementById('regSearchPane');
  const on = p.style.display !== 'none';
  p.style.display = on ? 'none' : 'block';
  document.getElementById('regSearchToggle').textContent = on ? '🔍 Search instead' : '✎ Register instead';
  if (!on) document.getElementById('regSearchBox').focus();
}
let regSearchT;
function regSearchType() {
  clearTimeout(regSearchT);
  regSearchT = setTimeout(async () => {
    const q = document.getElementById('regSearchBox').value.trim();
    const box = document.getElementById('regSearchResults');
    if (q.length < 2) { box.style.display = 'none'; return; }
    try {
      const j = await api('patients-search&q=' + encodeURIComponent(q));
      const rows = (j.data && j.data.rows) || j.rows || j.worklist || j.data || [];
      box.innerHTML = rows.length ? rows.map(r => `<div class="reg-search-item" style="padding:8px 12px;border-bottom:1px solid #f1f5f9;cursor:pointer;" onclick='regPick(${JSON.stringify(r).replaceAll("'", "&#39;")})'><b>${esc(r.full_name || r.client_name || r.patient_name || '')}</b> <small style="color:#64748b;">${esc(r.patient_code || r.uic || '')} ${esc(r.phone || '')}</small></div>`).join('') : '<div style="padding:10px;color:#94a3b8;font-size:12px;">No match - continue registration below.</div>';
      box.style.display = 'block';
    } catch (e) { box.innerHTML = '<div style="padding:10px;color:#94a3b8;font-size:12px;">Search unavailable.</div>'; box.style.display = 'block'; }
  }, 350);
}
function regPick(r) {
  const full = r.full_name || r.client_name || r.patient_name || '';
  const parts = full.split(/\s+/);
  document.getElementById('regFirst').value = parts[0] || '';
  document.getElementById('regLast').value = parts.slice(1).join(' ');
  document.getElementById('regPhone').value = r.phone || r.tel || '';
  // Existing Medisoft client - backfill identifiers so UPID/NIDA are never left empty
  const nid = r.national_id || r.nida || '';
  if (nid) {
    document.getElementById('regNida').value = nid;
    if (!document.getElementById('regUpid').value) document.getElementById('regUpid').value = r.upid || '';
    if (nid.replace(/\D/g, '').length >= 15) {
      document.getElementById('regUpidState').textContent = 'Existing client - fetching registry UPID…';
      regNidaLookup();
    }
  } else if (r.upid && !document.getElementById('regUpid').value) {
    document.getElementById('regUpid').value = r.upid;
  }
  // DOB - patients.age stores the birth date
  const dob = r.date_of_birth || r.dob || (/^\d{4}-\d{2}-\d{2}$/.test(r.age || '') ? r.age : '');
  if (dob) { const [y, m, dd] = dob.split('-'); document.getElementById('regDobY').value = y; document.getElementById('regDobM').value = +m; document.getElementById('regDobD').value = +dd; }
  const sex = String(r.sex || r.gender || '').toUpperCase();
  if (sex.startsWith('M') || sex === '1') { const rb = document.querySelector('[name="regsex"][value="Male"]'); if (rb) rb.checked = true; }
  else if (sex.startsWith('F') || sex === '2') { const rb = document.querySelector('[name="regsex"][value="Female"]'); if (rb) rb.checked = true; }
  // Patient code / MRN = the Medisoft client id (patients.patient_id)
  const mid = parseInt(r.patient_id || r.client_id || r.medisoft_id || r.id || 0, 10);
  if (mid > 0) {
    document.getElementById('regCode').value = mid;
    document.getElementById('regCodeState').textContent = 'Existing Medisoft client ID';
    window._regExisting = { mpid: mid, name: full };
  } else { window._regExisting = null; }
  document.getElementById('regSearchPane').style.display = 'none';
  document.getElementById('regSearchToggle').textContent = '🔍 Search instead';
  if (mid > 0) {
    regErr('✔ Existing Medisoft client (ID ' + mid + ') - Save sends them to the Worklist, no new identifier is created.');
  } else {
    regErr('Existing patient preloaded - verify the fields then Save to post to the worklist.');
  }
  regReq();
}
function regIdDocChange() {
  const t = document.querySelector('#regIdDoc input:checked').value;
  const btn = document.getElementById('regNidaBtn');
  btn.disabled = false;
  btn.textContent = t === 'national_id' ? 'NIDA' : (t === 'passport' ? 'Lookup' : 'Generate');
  const lbl = document.getElementById('regNidaLabel');
  if (lbl) lbl.innerHTML = (t === 'national_id' ? 'National ID (16 digits)' : t === 'passport' ? 'Passport number' : 'Document number (optional)') + (t === 'other' ? '' : ' <span class="required">*</span>');
  const nidaEl = document.getElementById('regNida');
  nidaEl.placeholder = t === 'national_id' ? '1XXXXXXXXXXXXXXX' : (t === 'passport' ? 'Passport number' : 'Document number');
  nidaEl.inputMode = t === 'national_id' ? 'numeric' : 'text';
  nidaEl.required = t !== 'other';
  if (t === 'national_id' && /^(TP\d{6,}|TMP-)/.test(document.getElementById('regUpid').value)) {
    document.getElementById('regUpid').value = ''; document.getElementById('regUpidState').textContent = '';
  }
  regReq();
}
function regNidaTyped() {
  const t = document.querySelector('#regIdDoc input:checked')?.value || 'national_id';
  if (t === 'national_id') {
    const v = document.getElementById('regNida').value.replace(/\D/g, '');
    if (v.length === 16) regNidaLookup(); else document.getElementById('regUpidState').textContent = '';
  }
}
// Citizen photo from the National ID Registry (base64) - like Medisoft registration
function regCitizenPhoto(b64) {
  const w = document.getElementById('regCitizenPhoto');
  const img = document.getElementById('regCitizenPhotoImg');
  if (!w || !img) return;
  b64 = String(b64 || '').trim();
  if (!b64) { w.style.display = 'none'; img.removeAttribute('src'); return; }
  img.src = b64.startsWith('data:') ? b64 : ('data:image/jpeg;base64,' + b64);
  w.style.display = '';
}
async function regNidaLookup() {
  const docType = document.querySelector('#regIdDoc input:checked')?.value || 'national_id';
  const hieType = { national_id: 'NID', passport: 'PASSPORT', other: 'TEMPID' }[docType] || 'NID';
  const raw = document.getElementById('regNida').value.trim();
  const docNum = docType === 'national_id' ? raw.replace(/\D/g, '') : raw;
  if (docType === 'national_id' && docNum.length < 15) { regErr('Enter a complete 15/16-digit National ID.'); return; }
  if (docType !== 'national_id' && docType !== 'other' && !docNum) { regErr('Enter the document number first.'); return; }
  const token = ++upidToken;
  regCitizenPhoto('');
  document.getElementById('regUpidState').textContent = docType === 'other' ? 'Generating UPID…' : 'Checking registry…';
  try {
    const j = await api('upid-gen&document_number=' + encodeURIComponent(docNum) + '&document_type=' + encodeURIComponent(hieType));
    if (token !== upidToken) return;
    const d = j.citizen || {};
    regCitizenPhoto(d.photo || '');
    document.getElementById('regUpid').value = j.upid || '';
    document.getElementById('regUpidState').textContent = j.source === 'registry'
      ? 'From registry' : 'Temporary UPID (registry not found)';
    document.getElementById('regUpidBadgeVal').textContent = j.source === 'registry' ? 'Registry' : 'temp';
    if (d.surname || d.post_names || d.full_name || d.surName || d.postNames) {
      const ln = d.surname || d.surName || d.family_name || '', fn = d.post_names || d.postNames || d.first_name || '';
      if (!fn && !ln && d.full_name) { const p = d.full_name.split(/\s+/); document.getElementById('regFirst').value = p[0] || ''; document.getElementById('regLast').value = p.slice(1).join(' '); }
      else { if (fn) document.getElementById('regFirst').value = fn; if (ln) document.getElementById('regLast').value = ln; }
      const dob = d.date_of_birth || d.dateOfBirth || d.dob || '';
      if (/^\d{4}-\d{2}-\d{2}$/.test(dob)) { const [y, m, dd] = dob.split('-'); document.getElementById('regDobY').value = y; document.getElementById('regDobM').value = +m; document.getElementById('regDobD').value = +dd; }
      regErr('');
    } else if (j.source === 'temp') {
      regErr(j.lookupError
        ? 'Registry lookup: ' + j.lookupError + ' - a temporary Medisoft UPID was generated.'
        : 'Not found in the registry - a temporary Medisoft UPID was generated.');
    }
  } catch (e) { document.getElementById('regUpidState').textContent = 'Lookup unavailable'; }
  regReq();
}
const DISTRICT_PROVINCE = { Gasabo: 'Kigali City', Kicukiro: 'Kigali City', Nyarugenge: 'Kigali City' };
function locRows(j) {
  const list = j.items || j.data || j.districts || j.sectors || j.cells || j.villages || j;
  return (Array.isArray(list) ? list : []).map(x => ({ id: x.id ?? x.district_id ?? x.sector_id ?? x.cell_id ?? x.village_id ?? x, name: x.name ?? x.district ?? x.sector ?? x.cell ?? x.village ?? x, province: x.province || '' })).filter(x => x.name);
}
async function loadLocations() {
  const d = document.getElementById('regDistrict');
  if (d.dataset.loaded) return;
  try {
    const rows = locRows(await api('locations&level=districts'));
    window._regDistrictRows = rows; // province per district - auto-fills Province
    d.innerHTML = '<option value="">Select district</option>' + rows.map(r => `<option value="${r.id}">${esc(r.name)}</option>`).join('');
    if (!rows.length) throw 0;
    d.dataset.loaded = '1';
  } catch (e) {
    d.innerHTML += ['Gasabo','Kicukiro','Nyarugenge'].map(n => `<option>${n}</option>`).join('');
  }
}
const locName = (id) => { const s = document.getElementById(id); return s.options[s.selectedIndex]?.text || ''; };
async function locFill(level, parentParam, parentId, sel, empty) {
  const el = document.getElementById(sel);
  el.innerHTML = `<option value="">${empty}</option>`;
  if (!parentId || isNaN(+parentId)) return;
  try {
    const rows = locRows(await api(`locations&level=${level}&${parentParam}=${parentId}`));
    el.innerHTML = `<option value="">Select ${level.replace(/s$/, '')}</option>` + rows.map(r => `<option value="${r.id}">${esc(r.name)}</option>`).join('');
  } catch (e) { /* leave empty */ }
}
function regDistrictChange() {
  const id = document.getElementById('regDistrict').value;
  const row = (window._regDistrictRows || []).find(r => String(r.id) === String(id));
  const prov = (row?.province || DISTRICT_PROVINCE[locName('regDistrict')] || '');
  document.getElementById('regProvince').value = /^kigali$/i.test(prov) ? 'Kigali City' : (prov || '-');
  locFill('sectors', 'district_id', id, 'regSector', '- select district first -');
  ['regCell','regVillage'].forEach(i => document.getElementById(i).innerHTML = '<option value="">- select sector first -</option>');
  regReq();
}
function regSectorChange() { locFill('cells', 'sector_id', document.getElementById('regSector').value, 'regCell', '- select sector first -'); document.getElementById('regVillage').innerHTML = '<option value="">- select cell first -</option>'; regReq(); }
function regCellChange() { locFill('villages', 'cell_id', document.getElementById('regCell').value, 'regVillage', '- select cell first -'); regReq(); }
function regDobSet() { regReq(); }
async function loadFacilities() {
  const sel = document.getElementById('regFacility');
  if (sel.dataset.loaded) return;
  try {
    const j = await api('facilities');
    sel.innerHTML = '<option value="">Select facility</option>' + (j.facilities || []).map(f => `<option value="${f.id}">${esc(f.name)}</option>`).join('');
    sel.dataset.loaded = '1';
  } catch (e) { /* keep default */ }
}
function openRegisterModal() {
  document.getElementById('regModal').classList.add('open');
  regSuccessHide();
  window._regExisting = null;
  regCitizenPhoto('');
  regErr(''); regReq(); loadFacilities(); loadLocations(); regInsuranceChange();
  if (!document.getElementById('regCode').value) regenCode();
  if (!document.getElementById('regEnrollDate').value) document.getElementById('regEnrollDate').value = today();
}
function closeRegisterModal() { document.getElementById('regModal').classList.remove('open'); }
/* Registration saves the patient whatever their PrEP eligibility - eligibility is
   decided later in Eligibility screening. Insurance ineligibility, though, means
   the client cannot start a PrEP visit: the Other-services dialog opens instead. */
function afterRegSuccess() {
  const insN = document.getElementById('regInsEligible')?.value === 'N';
  if (insN) { closeRegisterModal(); openOtherSvcModal('not eligible for insurance', 'reg'); return true; }
  return false;
}
async function saveClient(ev) {
  if (ev) ev.preventDefault();
  if (!regReq()) { regErr('Please complete all required fields (marked *).'); return false; }
  regErr('');
  const sex = document.querySelector('[name="regsex"]:checked')?.value || '';
  const first = document.getElementById('regFirst').value.trim(), last = document.getElementById('regLast').value.trim();
  try {
    // Existing Medisoft client → send to the worklist only; no new identifier is created
    // (guarded: still valid only while regCode carries that Medisoft id)
    if (window._regExisting && window._regExisting.mpid
        && String(document.getElementById('regCode').value.trim()) === String(window._regExisting.mpid)) {
      const j = await api('worklist/add', { method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ clientId: window._regExisting.mpid, name: `${first} ${last}`.trim(),
          nida: document.getElementById('regNida').value.trim(), upid: document.getElementById('regUpid').value.trim(),
          sex, dob: regDob(), phone: document.getElementById('regPhone').value }) });
      window._lastRegClient = { name: window._regExisting.name || `${first} ${last}`.trim(), mrn: String(window._regExisting.mpid),
        medisoftId: window._regExisting.mpid, upid: document.getElementById('regUpid').value.trim(), sex, dob: regDob(), phone: document.getElementById('regPhone').value,
        nida: document.getElementById('regNida').value, district: locName('regDistrict'), sector: locName('regSector'),
        cell: locName('regCell'), village: locName('regVillage'), registrationDate: document.getElementById('regEnrollDate').value,
        insEligible: document.getElementById('regInsEligible').value };
      if (afterRegSuccess()) {
        document.getElementById('regForm').reset();
        window._regExisting = null;
        await loadClients(); loadWorklist();
        return false;
      }
      document.getElementById('regSuccessTitle').textContent = 'Existing client found';
      document.getElementById('regSuccessName').textContent = window._lastRegClient.name;
      document.getElementById('regSuccessMrn').textContent = window._regExisting.mpid;
      document.getElementById('regSuccessSub').textContent = j.already
        ? `Already on today's worklist - ticket #${j.ticket}.`
        : `Sent to today's PrEP worklist - ticket #${j.ticket}. No new identifier created.`;
      document.getElementById('regForm').style.display = 'none';
      document.getElementById('regSuccess').style.display = 'block';
      document.getElementById('regForm').reset();
      document.getElementById('regCode').value = ''; document.getElementById('regUpid').value = '';
      window._regExisting = null;
      await loadClients(); loadWorklist();
      return false;
    }
    const j = await api('register-client', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        fullName: `${first} ${last}`.trim(), firstName: first, lastName: last,
        patientCode: document.getElementById('regCode').value.trim(),
        upid: document.getElementById('regUpid').value.trim(),
        sex, dob: regDob(), phone: document.getElementById('regPhone').value,
        nationalId: document.getElementById('regNida').value,
        idDocType: document.querySelector('#regIdDoc input:checked').value,
        country: document.getElementById('regCountry').value,
        nationality: document.getElementById('regNationality').value,
        facilityId: document.getElementById('regFacility').value,
        province: document.getElementById('regProvince').value,
        district: locName('regDistrict'),
        sector: locName('regSector'),
        cell: locName('regCell'),
        village: locName('regVillage'),
        adminDistrictId: document.getElementById('regDistrict').value,
        adminSectorId: document.getElementById('regSector').value,
        adminCellId: document.getElementById('regCell').value,
        adminVillageId: document.getElementById('regVillage').value,
        enrollmentDate: document.getElementById('regEnrollDate').value,
        insurance: document.getElementById('regInsurance').value,
        identifier: document.getElementById('regIdentifier').value.trim(),
        cbhiNida: document.getElementById('regCbhiNida').value.trim(),
        chefHousehold: document.getElementById('regChef').value.trim(),
        zone: document.getElementById('regZone').value,
        disabilityMusa: document.getElementById('regDisabilityCb').checked ? 1 : 0,
        prisonerFlag: document.getElementById('regPrisonerCb').checked ? 1 : 0,
        departement: document.getElementById('regDepartement').value.trim(),
        serie: document.getElementById('regSerie').value.trim(),
        adherent: document.getElementById('regAdherent').value.trim(),
        percentage: document.getElementById('regPercentage').value,
        station: document.getElementById('regStation').value,
        insuranceNumber: document.getElementById('regInsNumber').value.trim(),
        marital: document.getElementById('regMarital').value,
        fatherName: document.getElementById('regFather').value.trim(),
        motherName: document.getElementById('regMother').value.trim(),
        guardianName: document.getElementById('regGuardian').value.trim(),
        spouse: document.getElementById('regSpouse').value.trim(),
        beneficiary: document.getElementById('regBeneficiary').value.trim(),
        insuranceEligible: document.getElementById('regInsEligible').value,
        careStatus: document.getElementById('regCareStatus').value,
        provider: document.getElementById('regProvider').value,
        nextAppointmentDate: document.getElementById('regNextAppt').value,
      })
    });
    const mrn = j.medisoftPatientId ? String(j.medisoftPatientId) : (j.patientCode || '');
    document.getElementById('regCode').value = mrn;
    document.getElementById('regCodeState').textContent = j.medisoftPatientId ? 'Medisoft client ID' : 'Auto-generated';
    // Show the Medisoft client ID on a success screen inside the modal
    window._lastRegClient = {
      name: `${first} ${last}`.trim(), mrn, medisoftId: j.medisoftPatientId || '',
      upid: j.upid || document.getElementById('regUpid').value.trim(),
      sex, dob: regDob(), phone: document.getElementById('regPhone').value,
      nida: j.nida || document.getElementById('regNida').value,
      district: locName('regDistrict'), sector: locName('regSector'),
      cell: locName('regCell'), village: locName('regVillage'),
      registrationDate: document.getElementById('regEnrollDate').value,
      insEligible: document.getElementById('regInsEligible').value,
    };
    if (afterRegSuccess()) {
      document.getElementById('regForm').reset();
      window._regExisting = null;
      await loadClients(); loadWorklist();
      return false;
    }
    document.getElementById('regSuccessTitle').textContent = j.existing ? 'Existing client found' : 'Client registered';
    document.getElementById('regSuccessName').textContent = window._lastRegClient.name;
    document.getElementById('regSuccessMrn').textContent = mrn || '-';
    document.getElementById('regSuccessSub').textContent = j.worklistTicket ? 'Posted to today\u2019s PrEP worklist.' : 'Registration complete.';
    document.getElementById('regForm').style.display = 'none';
    document.getElementById('regSuccess').style.display = 'block';
    document.getElementById('regForm').reset();
    document.getElementById('regCode').value = ''; document.getElementById('regUpid').value = '';
    window._regExisting = null;
    await loadClients(); loadWorklist();
  } catch (e) { regErr(e.message); }
  return false;
}
function regSuccessHide() {
  document.getElementById('regSuccess').style.display = 'none';
  document.getElementById('regForm').style.display = '';
}
function regSuccessAnother() { regSuccessHide(); openRegisterModal(); }
async function regSuccessVisit() {
  const c = window._lastRegClient || {};
  regSuccessHide();
  closeRegisterModal();
  showPage('visit');
  await loadClients();
  // Resolve the just-registered client (full record with sex/dob/phone/address)
  let found = c.medisoftId ? state.clients.find(x => String(x.medisoftId) === String(c.medisoftId)) : null;
  if (!found && c.upid) { found = state.clients.find(x => x.uic === c.upid || x.upid === c.upid); }
  if (!found && c.name) { found = state.clients.find(x => x.name === c.name); }
  // carry the registration insurance answer into Eligibility screening
  const applyIns = () => {
    const insEl = document.querySelector('#formSections [data-k="prepInsuranceEligible"]');
    if (insEl && c.insEligible && !insEl.value) { insEl.value = c.insEligible === 'Y' ? 'Y - Yes' : 'N - No'; evalBaselineCriteria(); }
  };
  if (found) { pickVisitClient(found.key); applyIns(); return; }
  // Fallback: seed a client row from the registration fields (Part 1 needs this data regardless of medisoftId)
  const key = c.medisoftId ? 'MS-' + c.medisoftId : (c.upid || c.name);
  if (key) {
    state.clients.push({ key, uic: c.upid || key, name: c.name, sex: (c.sex || '').slice(0, 1).toUpperCase(), dob: c.dob || '', phone: c.phone || '',
      medisoftId: c.medisoftId || '', district: c.district || '', sector: c.sector || '', cell: c.cell || '', village: c.village || '',
      registrationDate: c.registrationDate || today(), nida: c.nida || '' });
    pickVisitClient(key);
    applyIns();
  }
}
/* ─────────────── Pharmacy (dispense + store requisition - like medisoft pharmacy) ─────────────── */
let pharmCurView = 'dispense', pharmVisits = [], pharmSelKey = null;
function pharmView(v) { pharmCurView = v; renderPharm(); }
function loadPharm() {
  document.getElementById('pharmDay').value = document.getElementById('pharmDay').value || today();
  renderPharm();
}
async function renderPharm() {
  document.querySelectorAll('[data-pharmview]').forEach(b => {
    const on = b.dataset.pharmview === pharmCurView;
    b.classList.toggle('btn-primary', on); b.classList.toggle('btn-secondary', !on);
  });
  const host = document.getElementById('pharmBody');
  const date = document.getElementById('pharmDay').value || today();
  if (pharmCurView === 'dispense') { await pharmDispense(host, date); return; }
  // 'prescribe' moved to the PrEP Visit → Follow-up & outcome tab (rxModal)
  if (pharmCurView === 'request') { await pharmRequest(host); return; }
  if (pharmCurView === 'reports') { await pharmReports(host); return; }
  await pharmPending(host);
}
/* Dispense: queue of patients with med orders → confirm dispensing (like dispense.php) */
async function pharmDispense(host, date) {
  try {
    const j = await api(`pharm-queue&date=${date}`);
    pharmVisits = j.visits || [];
    if (!pharmVisits.length) { host.innerHTML = '<div class="empty-state">No med orders for this day.</div>'; return; }
    host.innerHTML = `<div style="display:grid;grid-template-columns:280px 1fr;gap:14px;align-items:start;">
      <div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;">
        ${pharmVisits.map(v => { const k = v.clientId + '|' + date; const open = v.rows.filter(r => r.done !== 2).length;
          return `<div onclick="pharmSelKey='${k}';renderPharm()" style="padding:10px 12px;border-bottom:1px solid #f1f5f9;cursor:pointer;${pharmSelKey === k ? 'background:#eff6ff;border-left:3px solid #2563eb;' : ''}">
            <b style="font-size:13px;">${esc(v.patient)}</b><div style="font-size:11px;color:#64748b;">${v.clientId} · ${v.rows.length} med${v.rows.length > 1 ? 's' : ''}${open ? '' : ' · dispensed'}</div></div>`; }).join('')}</div>
      <div id="pharmVisit" style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:16px;">
        <div class="empty-state">Pick a patient to dispense.</div></div></div>`;
    if (pharmSelKey) pharmVisitRender(date);
  } catch (e) { host.innerHTML = `<div class="empty-state">${esc(e.message)}</div>`; }
}
function pharmVisitRender(date) {
  const v = pharmVisits.find(x => x.clientId + '|' + date === pharmSelKey);
  if (!v) return;
  const open = v.rows.filter(r => r.done !== 2);
  document.getElementById('pharmVisit').innerHTML = `
    <div style="font-size:15px;font-weight:900;margin-bottom:10px;">${esc(v.patient)} - ${date}</div>
    ${open.length ? `<table class="data-table"><thead><tr><th>Medicine</th><th>Prescribed</th><th>Given</th><th>Price</th></tr></thead><tbody>
      ${open.map(r => `<tr><td><b>${esc(r.drug)}</b></td><td>${r.qty}</td>
        <td><input type="number" min="0" max="${r.qty}" value="${r.qty}" data-give="${r.orderId}" style="width:80px;padding:5px 8px;border:1px solid #cbd5e1;border-radius:7px;"/></td>
        <td>${r.price}</td></tr>`).join('')}</tbody></table>
      <button class="btn btn-primary" style="margin-top:12px;" onclick="pharmConfirm('${v.clientId}','${date}')">✓ Confirm dispensing</button>`
    : '<div class="empty-state">All medicines dispensed.</div>'}
    ${v.rows.some(r => r.done === 2) ? `<div style="font-size:11px;color:#64748b;margin-top:10px;">Dispensed: ${v.rows.filter(r => r.done === 2).map(r => esc(r.drug)).join(', ')}</div>` : ''}`;
}
async function pharmConfirm(clientId, date) {
  const lines = [...document.querySelectorAll('#pharmVisit [data-give]')].map(el => ({ orderId: parseInt(el.dataset.give, 10), qty: parseInt(el.value || '0', 10) }));
  try {
    await api('pharm-dispense', { method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ clientId, date, lines }) });
    toast('Dispensed'); await renderPharm();
  } catch (e) { toast(e.message, true); }
}
/* Prescribe: pick client + products → orders type=med (to the pharmacy queue)
   Now a small modal on the Follow-up & outcome tab (rxModal). */
let pharmRxClient = null, pharmRxItems = [];
function openRxModal() {
  document.getElementById('rxModal').style.display = 'flex';
  pharmRxItems = [];
  const c = currentVisitClient();
  pharmRxClient = c ? { name: c.name, id: c.medisoftId || '', uic: c.uic } : null;
  document.getElementById('pharmClientSel').textContent = c ? '✓ ' + c.name : '';
  document.getElementById('pharmClientBox').value = c ? c.name : '';
  document.getElementById('pharmClientRes').innerHTML = '';
  document.getElementById('pharmProdRes').innerHTML = '';
  pharmRxRender();
  document.getElementById('pharmProdBox').focus();
}
let pharmClientT, pharmProdT;
function pharmClientType(q) {
  clearTimeout(pharmClientT);
  pharmClientT = setTimeout(async () => {
    if (!state.clients.length) await loadClients();
    const list = state.clients.filter(c => (c.name + ' ' + c.uic + ' ' + (c.medisoftId || '')).toLowerCase().includes(q.toLowerCase())).slice(0, 8);
    window._pharmClients = {};
    document.getElementById('pharmClientRes').innerHTML = q.length > 1 ? list.map(c => {
      window._pharmClients[c.key] = c;
      return `<div style="padding:6px 10px;border-bottom:1px solid #f1f5f9;cursor:pointer;font-size:12.5px;" onmousedown="pharmPickClient('${c.key.replaceAll("'", '')}')"><b>${esc(c.name)}</b> <small>${esc(c.medisoftId || c.uic)}</small></div>`;
    }).join('') : '';
  }, 250);
}
function pharmPickClient(key) {
  const c = (window._pharmClients || {})[key]; if (!c) return;
  pharmRxClient = { name: c.name, id: c.medisoftId || '', uic: c.uic };
  document.getElementById('pharmClientSel').textContent = '✓ ' + c.name;
  document.getElementById('pharmClientRes').innerHTML = '';
}
function pharmProdType(q) {
  clearTimeout(pharmProdT);
  pharmProdT = setTimeout(async () => {
    if (q.trim().length < 2) { document.getElementById('pharmProdRes').innerHTML = ''; return; }
    try {
      const j = await api('pharm-products&q=' + encodeURIComponent(q.trim()));
      document.getElementById('pharmProdRes').innerHTML = (j.products || []).map(p =>
        `<div style="padding:6px 10px;border-bottom:1px solid #f1f5f9;cursor:pointer;font-size:12.5px;" onclick='pharmRxItems.push({product:${p.id},name:${JSON.stringify(p.name)},qty:1});pharmRxRender();document.getElementById("pharmProdRes").innerHTML="";document.getElementById("pharmProdBox").value="";'>
          <b>${esc(p.name)}</b> <small style="color:#64748b;">counter ${p.qtty}${p.store !== null ? ' · store ' + p.store : ''}</small></div>`).join('');
    } catch (e) {}
  }, 300);
}
function pharmRxRender() {
  const el = document.getElementById('pharmRxList');
  if (el) el.innerHTML = pharmRxItems.length ? `<table class="data-table" style="margin:10px 0;"><thead><tr><th>Medicine</th><th>Qty</th><th>Dose / fois·jour</th><th>Duration / jours</th><th></th></tr></thead><tbody>${pharmRxItems.map((p, i) =>
    `<tr><td><b>${esc(p.name)}</b></td>
      <td><input type="number" min="1" value="${p.qty}" onchange="pharmRxItems[${i}].qty=+this.value" style="width:64px;padding:4px 6px;border:1px solid #cbd5e1;border-radius:7px;"/></td>
      <td><input placeholder="1cp × 3" value="${esc(p.dose || '')}" onchange="pharmRxItems[${i}].dose=this.value" style="width:90px;padding:4px 6px;border:1px solid #cbd5e1;border-radius:7px;"/></td>
      <td><input placeholder="90" value="${esc(p.duration || '')}" onchange="pharmRxItems[${i}].duration=this.value" style="width:70px;padding:4px 6px;border:1px solid #cbd5e1;border-radius:7px;"/></td>
      <td><b style="color:#be123c;cursor:pointer;" onclick="pharmRxItems.splice(${i},1);pharmRxRender();">×</b></td></tr>`).join('')}</tbody></table>` : '';
}
async function pharmSendRx(date) {
  if (!pharmRxClient) { toast('Pick a client first', true); return; }
  if (!pharmRxItems.length) { toast('Add at least one medicine', true); return; }
  try {
    const j = await api('pharm-prescribe', { method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ clientId: pharmRxClient.id || 0, clientName: pharmRxClient.name, nida: pharmRxClient.uic, date, items: pharmRxItems }) });
    toast(`${j.prescribed} medicine(s) sent to the pharmacy queue`);
    pharmRxItems = []; pharmRxClient = null;
    const sel = document.getElementById('pharmClientSel'); if (sel) sel.textContent = '';
    const m = document.getElementById('rxModal'); if (m) m.style.display = 'none';
  } catch (e) { toast(e.message, true); }
}
/* Store requisition - request meds from the main pharmacy/store (req + req_code) */
let pharmReq = null;
async function pharmRequest(host) {
  try {
    const j = await api('pharm-req&action=current');
    pharmReq = j;
    const r = j.req || {};
    const locked = r.sent;
    host.innerHTML = `<div style="max-width:780px;">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
        <div><b style="font-size:15px;">Requisition #${esc(String(r.req_number || '-'))}</b>
          <span style="font-size:12px;color:#64748b;margin-left:8px;">${r.sent ? '✓ sent to store - awaiting confirmation' : 'Draft - not sent'}</span></div>
        ${!locked ? `<button class="btn btn-primary" onclick="pharmReqSend(${r.req_number})">Send to main store →</button>` : ''}</div>
      ${!locked ? `<div style="display:flex;gap:8px;margin-bottom:10px;position:relative;">
        <div style="flex:1;position:relative;"><input id="pharmReqProd" placeholder="Search medicine…" oninput="pharmReqProdType(this.value)" autocomplete="off" style="width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;"/>
          <div id="pharmReqProdRes" style="position:absolute;top:100%;left:0;right:0;z-index:30;background:#fff;border:1px solid #e2e8f0;border-radius:0 0 8px 8px;max-height:200px;overflow:auto;display:none;"></div></div>
        <input id="pharmReqQty" type="number" min="1" placeholder="Qty" style="width:90px;padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;"/>
        <button class="btn btn-secondary" onclick="pharmReqAdd(${r.req_number})">+ Add line</button></div>` : ''}
      <table class="data-table"><thead><tr><th>Medicine</th><th>Counter qty</th><th>Ordered</th><th>${locked ? '' : ''}</th></tr></thead><tbody>
        ${(j.lines || []).map(l => `<tr><td><b>${esc(l.description || 'Product #' + l.prod_id)}</b></td><td>${l.counter_qty ?? l.prev_qtty}</td>
          <td>${locked ? l.order_qtty : `<input type="number" min="0" value="${l.order_qtty}" onchange="pharmReqUpdate(${r.req_number},${l.prod_id},+this.value)" style="width:80px;padding:4px 8px;border:1px solid #cbd5e1;border-radius:7px;"/>`}</td>
          <td>${!locked ? `<b style="color:#be123c;cursor:pointer;" onclick="pharmReqDel(${r.req_number},${l.prod_id})">×</b>` : ''}</td></tr>`).join('') || '<tr><td colspan="4" class="empty-state">No lines - search & add medicines to request from the store.</td></tr>'}</tbody></table></div>`;
    window._pharmReqProd = null;
  } catch (e) { host.innerHTML = `<div class="empty-state">${esc(e.message)}</div>`; }
}
let pharmReqProdT;
function pharmReqProdType(q) {
  clearTimeout(pharmReqProdT);
  const res = document.getElementById('pharmReqProdRes');
  pharmReqProdT = setTimeout(async () => {
    if (q.trim().length < 2) { res.style.display = 'none'; return; }
    try {
      const j = await api('pharm-products&q=' + encodeURIComponent(q.trim()));
      window._pharmReqProds = {};
      res.innerHTML = (j.products || []).map(p => {
        window._pharmReqProds[p.id] = p.name;
        return `<div style="padding:7px 10px;border-bottom:1px solid #f1f5f9;cursor:pointer;font-size:12.5px;" onmousedown="pharmReqPick(${p.id})">
          <b>${esc(p.name)}</b> <small style="color:#64748b;">counter ${p.qtty}${p.store !== null ? ' · store ' + p.store : ''}</small></div>`;
      }).join('');
      res.style.display = 'block';
    } catch (e) {}
  }, 300);
}
function pharmReqPick(id) {
  window._pharmReqProd = id;
  document.getElementById('pharmReqProd').value = (window._pharmReqProds || {})[id] || String(id);
  document.getElementById('pharmReqProdRes').style.display = 'none';
  document.getElementById('pharmReqQty').focus();
}
async function pharmReqAdd(num) {
  const qty = parseInt(document.getElementById('pharmReqQty').value || '0', 10);
  const pid = window._pharmReqProd || parseInt(document.getElementById('pharmReqProd').value.replace(/\D/g, ''), 10);
  if (!pid || !qty) { toast('Pick a medicine and enter a quantity', true); return; }
  try { await api('pharm-req', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'add', req_number: num, product: pid, qtty: qty }) }); window._pharmReqProd = null; renderPharm(); }
  catch (e) { toast(e.message, true); }
}
async function pharmReqDel(num, prod) { try { await api('pharm-req', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'remove', req_number: num, product: prod }) }); renderPharm(); } catch (e) { toast(e.message, true); } }
async function pharmReqUpdate(num, prod, qty) { try { await api('pharm-req', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'update', req_number: num, product: prod, qtty: qty }) }); } catch (e) { toast(e.message, true); } }
async function pharmReqSend(num) { if (!confirm('Send requisition #' + num + ' to the main store?')) return; try { await api('pharm-req', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'send', req_number: num }) }); toast('Sent to the store'); renderPharm(); } catch (e) { toast(e.message, true); } }
async function pharmPending(host) {
  try {
    const j = await api('pharm-req&action=pending');
    host.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Requisition</th><th>Date</th><th>Comment</th><th>Lines</th><th>Status</th></tr></thead><tbody>
      ${(j.requisitions || []).map(r => `<tr><td><b>#${esc(String(r.req_number))}</b></td><td>${esc(r.date)}</td><td>${esc(r.comment || '')}</td><td>${r.lines}</td><td><span class="chip" style="background:#fef3c7;color:#92400e;">Sent - awaiting store</span></td></tr>`).join('') || '<tr><td colspan="5" class="empty-state">No requisitions sent.</td></tr>'}</tbody></table></div>`;
  } catch (e) { host.innerHTML = `<div class="empty-state">${esc(e.message)}</div>`; }
}
/* Pharmacy reports - same tabs as the dispense module (reports.php) */
let pharmRepTab = 'overview';
async function pharmReports(host) {
  const tabs = [['overview', 'Overview'], ['consumption', 'Consumption'], ['daily', 'Daily'], ['inventory', 'Inventory'], ['requisitions', 'Requisitions'], ['losses', 'Losses']];
  host.innerHTML = `<div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px;">
      ${tabs.map(([k, l]) => `<button class="btn ${pharmRepTab === k ? 'btn-primary' : 'btn-secondary'}" style="font-size:12px;padding:5px 12px;" onclick="pharmRepTab='${k}';renderPharm()">${l}</button>`).join('')}</div>
    <div id="pharmRepBody"><div class="empty-state">Loading…</div></div>`;
  const body = document.getElementById('pharmRepBody');
  try {
    if (pharmRepTab === 'overview') { body.innerHTML = pharmRepOverview(await api('pharm-report&tab=overview')); return; }
    if (pharmRepTab === 'consumption') { body.innerHTML = pharmRepCons(await api('pharm-report&tab=consumption')); return; }
    if (pharmRepTab === 'daily') { body.innerHTML = pharmRepDaily(await api('pharm-report&tab=daily')); return; }
    if (pharmRepTab === 'inventory') { body.innerHTML = pharmRepInv(await api('pharm-report&tab=inventory')); return; }
    if (pharmRepTab === 'requisitions') { body.innerHTML = pharmRepReqs(await api('pharm-report&tab=requisitions')); return; }
    body.innerHTML = pharmRepLoss(await api('pharm-report&tab=losses'));
  } catch (e) { body.innerHTML = `<div class="empty-state">${esc(e.message)}</div>`; }
}
function pharmRepOverview(j) {
  const o = j.overview || {};
  const cards = [['Ordered (month)', o.ordered], ['Handed over (month)', o.handed_over], ['Patients today', o.patients_today], ['Products', o.products], ['Low stock', o.low_stock], ['Out of stock', o.out_of_stock], ['Stock value (RWF)', Number(o.stock_value || 0).toLocaleString()], ['Pending requisitions', o.pending_req]];
  return `<div class="stat-grid">${cards.map(([l, v]) => `<div class="stat-card"><div class="stat-num">${v ?? 0}</div><div class="stat-lbl">${l}</div></div>`).join('')}</div>`;
}
function pharmRepCons(j) {
  const rows = j.rows || [];
  const tot = rows.reduce((s, r) => s + (parseFloat(r.amount) || 0), 0);
  return `<div style="font-size:12px;color:#64748b;margin-bottom:8px;">${j.from} → ${j.to} · ${rows.length} medicines · total ${tot.toLocaleString()} RWF</div>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>#</th><th>Medicine</th><th style="text-align:right;">Consumed</th><th style="text-align:right;">Handed</th><th style="text-align:right;">Amount</th><th style="text-align:right;">Stock</th><th style="text-align:right;">Stock value</th></tr></thead><tbody>
    ${rows.map((r, i) => `<tr><td class="muted">${i + 1}</td><td><b>${esc(r.description)}</b></td><td style="text-align:right;">${r.qty}</td><td style="text-align:right;">${r.handed}</td><td style="text-align:right;">${Number(r.amount).toLocaleString()}</td><td style="text-align:right;${r.stock <= 0 ? 'color:#be123c;font-weight:700;' : ''}">${r.stock}</td><td style="text-align:right;">${Number((r.stock || 0) * (r.unityp || 0)).toLocaleString()}</td></tr>`).join('') || '<tr><td colspan="7" class="empty-state">No consumption in this period.</td></tr>'}</tbody></table></div>`;
}
function pharmRepDaily(j) {
  const rows = j.rows || [];
  const days = [...new Set(rows.map(r => r.d))].sort();
  const meds = {};
  rows.forEach(r => { (meds[r.description] = meds[r.description] || {})[r.d] = (meds[r.description][r.d] || 0) + (parseInt(r.qty, 10) || 0); });
  const body = Object.entries(meds).map(([m, d]) => `<tr><td><b>${esc(m)}</b></td>${days.map(dd => `<td style="text-align:center;${d[dd] ? '' : 'color:#e2e8f0;'}">${d[dd] || '·'}</td>`).join('')}<td style="text-align:right;"><b>${Object.values(d).reduce((a, b) => a + b, 0)}</b></td></tr>`).join('');
  return `<div style="font-size:12px;color:#64748b;margin-bottom:8px;">Units dispensed per medicine per day - ${esc(j.month)}</div>
    <div class="table-wrap" style="overflow-x:auto;"><table class="data-table"><thead><tr><th>Medicine</th>${days.map(d => `<th style="text-align:center;">${d.slice(8)}</th>`).join('')}<th style="text-align:right;">Total</th></tr></thead><tbody>${body || '<tr><td colspan="20" class="empty-state">No dispensing this month.</td></tr>'}</tbody></table></div>`;
}
function pharmRepInv(j) {
  const rows = j.rows || [];
  const tot = rows.reduce((s, r) => s + (parseFloat(r.val) || 0), 0);
  return `<div style="font-size:12px;color:#64748b;margin-bottom:8px;">${rows.length} medicines · total stock value ${tot.toLocaleString()} RWF</div>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>#</th><th>Medicine</th><th style="text-align:right;">Qty</th><th style="text-align:right;">Unit price</th><th style="text-align:right;">Value</th><th>Status</th></tr></thead><tbody>
    ${rows.map((r, i) => `<tr><td class="muted">${i + 1}</td><td><b>${esc(r.description)}</b></td><td style="text-align:right;${r.qtty <= 0 ? 'color:#be123c;font-weight:700;' : r.qtty <= r.urg_qty ? 'color:#b45309;font-weight:700;' : ''}">${r.qtty}</td><td style="text-align:right;">${r.unit_price}</td><td style="text-align:right;">${Number(r.val).toLocaleString()}</td><td>${r.qtty <= 0 ? '<span class="chip off">Out</span>' : r.qtty <= r.urg_qty ? '<span class="chip" style="background:#fef3c7;color:#92400e;">Low</span>' : '<span class="chip">OK</span>'}</td></tr>`).join('') || '<tr><td colspan="6" class="empty-state">No products.</td></tr>'}</tbody></table></div>`;
}
function pharmRepReqs(j) {
  const rows = j.rows || [];
  return `<div class="table-wrap"><table class="data-table"><thead><tr><th>Requisition</th><th>Date</th><th>Comment</th><th>Lines</th><th>Units</th><th>Status</th></tr></thead><tbody>
    ${rows.map(r => `<tr><td><b>#${esc(String(r.req_number))}</b></td><td>${esc(r.date)}</td><td>${esc(r.comment || '')}</td><td>${r.lines}</td><td>${r.units}</td><td><span class="chip" style="background:#fef3c7;color:#92400e;">Sent</span></td></tr>`).join('') || '<tr><td colspan="6" class="empty-state">No confirmed requisitions.</td></tr>'}</tbody></table></div>`;
}
function pharmRepLoss(j) {
  const rows = j.rows || [];
  return `<div class="table-wrap"><table class="data-table"><thead><tr><th>#</th><th>Medicine</th><th>Qty lost</th><th>Reason / note</th><th>Date</th></tr></thead><tbody>
    ${rows.map((r, i) => `<tr><td class="muted">${i + 1}</td><td><b>${esc(r.description || 'Product #' + r.prod_id)}</b></td><td>${r.qtty ?? r.quantity ?? ''}</td><td>${esc(r.observation || r.reason || r.comment || '')}</td><td>${esc(r.date || '')}</td></tr>`).join('') || '<tr><td colspan="5" class="empty-state">No recorded losses.</td></tr>'}</tbody></table></div>`;
}
/* DOB selects: years 1920→current, months, days */
(function () {
  const y = document.getElementById('regDobY');
  for (let i = new Date().getFullYear(); i >= 1920; i--) y.innerHTML += `<option>${i}</option>`;
  const m = document.getElementById('regDobM');
  MONTHS.forEach((n, i) => m.innerHTML += `<option value="${i + 1}">${n}</option>`);
  const d = document.getElementById('regDobD');
  for (let i = 1; i <= 31; i++) d.innerHTML += `<option>${i}</option>`;
  ['regNida','regFirst','regLast'].forEach(id => document.getElementById(id).addEventListener('input', regReq));
  ['regFirst','regLast'].forEach(id => document.getElementById(id).addEventListener('input', regBenefitSet));
  document.querySelectorAll('[name="regsex"]').forEach(r => r.addEventListener('change', regReq));
})();

/* ─────────────── Header: user chip + language switch ─────────────── */
(async function hydrateHeader() {
  try {
    const j = await api('me');
    const u = j.data || {};
    const name = u.name || u.username || 'Medisoft user';
    document.getElementById('currentUserName').textContent = name;
    document.getElementById('currentUserRole').textContent = u.role || '---';
    document.getElementById('currentUserInitials').textContent = name.split(/\s+/).map(w => w[0]).join('').slice(0, 2).toUpperCase();
  } catch (e) {
    document.getElementById('currentUserName').textContent = 'Medisoft user';
    document.getElementById('currentUserRole').textContent = '---';
  }
})();
document.querySelectorAll('.lang-switch button').forEach(b =>
  b.addEventListener('click', () => {
    document.querySelectorAll('.lang-switch button').forEach(x => x.classList.remove('active'));
    b.classList.add('active');
  }));

document.addEventListener('click', (e) => {
  const box = document.getElementById('visitClientResults');
  if (box && !e.target.closest('#visitClientSearch') && !e.target.closest('#visitClientResults')) box.style.display = 'none';
});

/* ─────────────── Boot ─────────────── */
buildForm();
setPrepTabsVisible(false);
// Auto-save the visit form 2.5s after the last edit (any tab section)
document.getElementById('formSections').addEventListener('input', scheduleAutoSave);
document.getElementById('formSections').addEventListener('change', scheduleAutoSave);
// Rapid tests: every answer persists immediately
document.getElementById('rapidLabModal').addEventListener('change', e => { if (e.target.id.startsWith('rapid')) rapidLabAuto(e.target); });
document.getElementById('rapidHcvValue').addEventListener('input', e => rapidLabAuto(e.target));
// Lab result entry: debounced auto-save (modal stays open)
document.getElementById('labResModal').addEventListener('change', labResAutoSave);
document.getElementById('labResNote').addEventListener('input', labResAutoSave);
// Admin settings: work-day checkboxes and any other change auto-save
document.getElementById('page-admin').addEventListener('change', scheduleAdmSave);
document.getElementById('wlDate').value = today();
// Deep-link support: index.html#worklist opens that page directly
if (location.hash) { const p = location.hash.slice(1); if (document.getElementById('page-' + p)) showPage(p); }
loadRecords().then(() => { loadStats(); loadClients(); loadWorkConfig(); document.getElementById('regFrom').value = today().slice(0, 8) + '01'; document.getElementById('regTo').value = today(); });
document.getElementById('hmisMonth').value = today().slice(0, 7);
hmisLoadMeta();
hmisFillFacility();
