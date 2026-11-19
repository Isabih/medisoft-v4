export const ART_REGIMEN_OPTIONS = [
  'TDF/3TC/DTG',
  'ABC/3TC + DTG',
  'TDF/3TC/EFV',
  'ABC/3TC + EFV',
  'AZT/3TC/ATV/r',
  'AZT/3TC/LPV/r',
  'AZT/3TC/DTG',
  'TDF/3TC/ATV/r',
  'TDF/3TC/LPV/r',
  'ABC/3TC/ATV/r',
  'ABC/3TC/LPV/r',
  'DRV/r + DTG + optimized NRTIs',
  'RAL/ETV/DRV/r',
  'AZT + NVP',
  'AZT + 3TC + NVP',
  'NVP prophylaxis',
  'Other / specialist regimen'
];

let localSystemSettings = {};
try {
  localSystemSettings = JSON.parse(localStorage.getItem('medisoft.hiv.systemSettings') || '{}');
} catch (e) {}

const defaultDsdmModels = [
  'Stable / Stable',
  'Instable / Unstable',
  'Nouveau TAR (initié récemment) / New ART (newly initiated)',
  'Enceinte ou allaitante / Pregnant or breastfeeding',
  'Enfant / Adolescent / Child / adolescent',
  'Maladie avancée du VIH / Advanced HIV disease',
  'Charge virale non supprimée / Unsuppressed viral load',
  'TAR de troisième ligne / Third-line ART',
  'PTME / PMTCT',
  'Population clé / Key population',
  'Groupe communautaire TAR / Community ART group',
  'Autre / Other'
];

export const DSDM_GROUP_OPTIONS = localSystemSettings.dsdmModels 
  ? localSystemSettings.dsdmModels.filter(m => m.enabled !== false).map(m => m.name)
  : defaultDsdmModels;

export const WHO_STAGE_OPTIONS = [
  'Stade OMS I / WHO Stage I',
  'Stade OMS II / WHO Stage II',
  'Stade OMS III / WHO Stage III',
  'Stade OMS IV / WHO Stage IV'
];

export const workflowDefinitions = {
  'hiv-testing': {
    id: 'hiv-testing',
    title: 'Dépistage VIH / HIV Testing',
    subtitle: 'Registre de dépistage avec tests rapides, examens de laboratoire, point d\'entrée et résultat final. / Testing register with rapid tests, lab exams, entry point, and final result.',
    summaryFields: ['entryPoint', 'finalResult'],
    tabs: [
      {
        title: 'Testing Details',
        fields: [
          { key: 'entryPoint', label: 'Point d\'entrée / Entry Point', type: 'select', options: ['OPD (Consultations externes) / OPD', 'ANC/PMTCT (CPN/PTME) / ANC/PMTCT', 'Index testing / Index testing', 'VCT (CDV) / VCT', 'Urgences / Emergency', 'Hospitalisation / Inpatient', 'Sensibilisation communautaire / Community outreach', 'Autre / Other'] },
          { key: 'testReason', label: 'Motif du test VIH / Reason for HIV Test', type: 'select', options: ['Diagnostic / Diagnostic', 'Retest / Retesting', 'Dépistage du partenaire / Partner testing', 'PMTCT (PTME) / PMTCT', 'Pré-ARV / Pre-ART', 'Autre / Other'] },
          { key: 'finalResult', label: 'Résultat final / Final Result', type: 'select', options: ['En attente / Pending', 'Négatif / Negative', 'Positif / Positive', 'Indéterminé / Indeterminate', 'Invalide / Invalid'] },
          { key: 'resultDate', label: 'Date du résultat final / Final Result Date', type: 'date' },
          { key: 'counsellor', label: 'Conseiller / Testeur / Counsellor / Tester' },
          { key: 'notes', label: 'Notes cliniques / Clinical Notes', type: 'textarea' }
        ],
        tables: [
          {
            key: 'labTests',
            title: 'Examens de Labo / Imagerie / Lab / Imaging Exams',
            columns: [
              { key: 'labTest', label: 'Examen de Labo / Lab Test' },
              { key: 'labTestName', label: 'Nom de l\'examen / Lab Test Name' },
              { key: 'dateTime', label: 'Date & Heure / Date & Time', type: 'datetime-local' },
              { key: 'clinicalInformation', label: 'Notes cliniques / Clinical Notes' }
            ]
          }
        ]
      },
      {
        title: 'Circuit Tests Rapides / Rapid Tests',
        fields: [
          { key: 'guide', label: 'Guide du Circuit', type: 'textarea', readOnly: true, defaultValue: '1. Effectuer T1 (Determine). Si Négatif, résultat final Négatif.\n2. Si T1 est Positif, effectuer T2 (Stat-Pak).\n3. Si T2 est Positif, résultat final Positif. Si T2 est Négatif, effectuer T3 (Uni-Gold) pour départage.' },
          { key: 't1Name', label: 'T1: Premier Test / First Test', type: 'select', options: ['Determine HIV 1/2 ED', 'First Response HIV 1-2.0'], defaultValue: 'Determine HIV 1/2 ED' },
          { key: 't1Result', label: 'Résultat T1 / T1 Result', type: 'select', options: ['En attente / Pending', 'Négatif / Negative', 'Positif / Positive', 'Invalide / Invalid'] },
          { key: 't2Name', label: 'T2: Deuxième Test / Second Test', type: 'select', options: ['Stat-Pak', 'First Response HIV 1-2.0'], defaultValue: 'Stat-Pak', condition: (data) => data.t1Result === 'Positif / Positive' },
          { key: 't2Result', label: 'Résultat T2 / T2 Result', type: 'select', options: ['En attente / Pending', 'Négatif / Negative', 'Positif / Positive', 'Invalide / Invalid'], condition: (data) => data.t1Result === 'Positif / Positive' },
          { key: 't3Name', label: 'T3: Test de Départage / Tie-breaker', type: 'select', options: ['Uni-Gold HIV'], defaultValue: 'Uni-Gold HIV', condition: (data) => data.t1Result === 'Positif / Positive' && data.t2Result === 'Négatif / Negative' },
          { key: 't3Result', label: 'Résultat T3 / T3 Result', type: 'select', options: ['En attente / Pending', 'Négatif / Negative', 'Positif / Positive', 'Invalide / Invalid'], condition: (data) => data.t1Result === 'Positif / Positive' && data.t2Result === 'Négatif / Negative' }
        ],
        tables: []
      }
    ]
  },
  'adult-hiv-enrollment': {
    id: 'adult-hiv-enrollment',
    title: 'Enrôlement VIH Adulte / Adult HIV Enrollment',
    subtitle: 'Enrôlement des adultes avec détails psychosociaux et indicateurs de surveillance cas par cas (SCS). / Adult enrollment with psychosocial and CBS details.',
    summaryFields: ['clientStatus', 'entryPoint', 'admissionMode'],
    tabs: [
      {
        title: 'Enrollment Details',
        fields: [
          { key: 'upid', label: 'UPID (Identifiant unique) / UPID' },
          { key: 'tracnet', label: 'N° TRACnet / TRACnet Number' },
          { key: 'occupation', label: 'Profession / Occupation' },
          { key: 'fatherName', label: 'Père / Father Name' },
          { key: 'motherName', label: 'Mère / Mother Name' },
          { key: 'clientStatus', label: 'Statut du client / Client Status', type: 'select', options: ['Nouvellement diagnostiqué / Newly Diagnosed', 'Ancien cas (déjà exposé aux ARV) / Old case', 'Transfert entrant / Transfer in', 'Reprise / Restart'] },
          { key: 'dsdmGroup', label: 'Modèle DSDM / DSDM Model / Group', type: 'select', options: DSDM_GROUP_OPTIONS },
          { key: 'whoStage', label: 'Stade OMS / WHO Stage', type: 'select', options: WHO_STAGE_OPTIONS },
          { key: 'entryPoint', label: 'Point d\'entrée / Entry Point', type: 'select', options: ['OPD (Consultation externe) / OPD', 'PMTCT (PTME) / PMTCT', 'Index testing / Index testing', 'TB Clinic (Clinique Tuberculose) / TB clinic', 'Hospitalisation / Inpatient', 'Communauté / Community', 'Autre / Other'] },
          { key: 'admissionDate', label: 'Date d\'admission / Admission Date', type: 'date' },
          { key: 'enrollmentDate', label: 'Date d\'enrôlement / Enrollment Date', type: 'date' },
          { key: 'diagnosticDate', label: 'Date de diagnostic / Diagnostic Date', type: 'date' },
          { key: 'contactPerson', label: 'Personne de contact / Contact Person' },
          { key: 'peerEducatorConsent', label: 'Consentement pour éducateur pair / Consent to Communicate Status with Peer Educator', type: 'select', options: ['Oui / Yes', 'Non / No', 'Non demandé / Not asked'] },
          { key: 'firstHivTestPlace', label: 'Lieu du premier test VIH / Place of First HIV Test' },
          { key: 'hivPositiveDate', label: 'Date du test VIH positif / HIV Positive Test Date', type: 'date' },
          { key: 'facilityNotInSystem', label: 'Établissement non trouvé / Facility Not Found in System', type: 'select', options: ['Non / No', 'Oui / Yes'] },
          { key: 'admissionMode', label: 'Mode d\'admission / Admission Mode', type: 'select', options: ['Volontaire / Voluntary', 'Référé / Referred', 'Transfert entrant / Transferred in', 'Hospitalisé / Hospitalized', 'Autre / Other'] }
        ],
        tables: [
          {
            key: 'familySerology',
            title: 'Sérologie VIH des membres de la famille / HIV Serology of Family Members',
            columns: [
              { key: 'relationship', label: 'Relation / Relationship' },
              { key: 'age', label: 'Âge / Age', type: 'number' },
              { key: 'hivStatus', label: 'Statut VIH / HIV Status', type: 'select', options: ['Positif / Positive', 'Négatif / Negative', 'Inconnu / Unknown', 'Non testé / Not tested'] },
              { key: 'onArt', label: 'Sous TAR (ARV) / On ART', type: 'select', options: ['Oui / Yes', 'Non / No', 'N/A'] }
            ]
          }
        ]
      },
      {
        title: 'Psychosocial First Visit',
        fields: [
          { key: 'fixedAddress', label: 'Adresse fixe / Fixed Address' },
          { key: 'nearestFacility', label: 'Centre de santé le plus proche / Health Facility Nearby' },
          { key: 'arrivalMode', label: 'Moyen de transport / How Patient Arrived', type: 'select', options: ['À pied / Walking', 'Moto / Moto', 'Voiture / Car', 'Ambulance / Ambulance', 'Transport public / Public transport', 'Autre / Other'] },
          { key: 'walkingTime', label: 'Temps de marche vers le CS / Walking Time to Facility' },
          { key: 'householdSize', label: 'Taille du ménage / Household Size', type: 'number' },
          { key: 'economicStatus', label: 'Statut économique / Economic Status', type: 'select', options: ['Stable / Stable', 'Besoin de soutien / Needs support', 'Vulnérable / Vulnerable', 'Inconnu / Unknown'] },
          { key: 'psychosocialNotes', label: 'Notes psychosociales / Psychosocial Notes', type: 'textarea' }
        ],
        tables: [
          {
            key: 'socialAssistance',
            title: 'Assistance socio-économique / Socio-Economic Assistance',
            columns: [
              { key: 'assistanceType', label: 'Type d\'assistance / Assistance Type' },
              { key: 'provider', label: 'Fournisseur / Provider' },
              { key: 'startDate', label: 'Date de début / Start Date', type: 'date' },
              { key: 'notes', label: 'Notes / Notes' }
            ]
          }
        ]
      },
      {
        title: 'CBS Details',
        fields: [
          { key: 'reportingStaff', label: 'Personnel déclarant / Reporting Staff' },
          { key: 'indexCaseType', label: 'Type de cas index / Index Case Type', type: 'select', options: ['Nouvellement diagnostiqué / Newly diagnosed', 'Positif connu / Known positive', 'Notification du partenaire / Partner notification', 'Autre / Other'] },
          { key: 'populationCategory', label: 'Catégorie de population / Population Category', type: 'select', options: ['Population générale / General population', 'Population clé / Key population', 'Femme enceinte / Pregnant woman', 'Adolescent / Adolescent', 'Autre / Other'] },
          { key: 'currentResidence', label: 'Résidence actuelle / Current Residence' },
          { key: 'currentResidenceType', label: 'Type de résidence / Current Residence Type', type: 'select', options: ['Résidentiel / Residential', 'Correctionnel / Correctional', 'Temporaire / Temporary', 'Sans abri / Homeless', 'Refuge / Shelter'] },
          { key: 'partnersLast12Months', label: 'Partenaires sexuels (12 derniers mois) / Sexual Partners in Last 12 Months', type: 'number' },
          { key: 'partnersLast3Months', label: 'Partenaires sexuels (3 derniers mois) / Sexual Partners in Last 3 Months', type: 'number' },
          { key: 'lifetimePartners', label: 'Partenaires sexuels (toute la vie) / Lifetime Sexual Partners', type: 'number' }
        ]
      }
    ]
  },
  'pediatric-hiv-enrollment': {
    id: 'pediatric-hiv-enrollment',
    title: 'Enrôlement VIH Pédiatrique / Pediatric HIV Enrollment',
    subtitle: 'Enrôlement des enfants avec détails nutritionnels, niveau de divulgation du diagnostic et initiation du traitement. / Pediatric enrollment with nutrition, disclosure, and treatment initiation.',
    summaryFields: ['dsdModel', 'diagnosisDisclosure', 'adherenceConcern'],
    tabs: [
      {
        title: 'Enrollment Details',
        fields: [
          { key: 'upid', label: 'UPID (Identifiant unique) / UPID' },
          { key: 'tracnet', label: 'N° TRACnet / TRACnet Number' },
          { key: 'phone', label: 'Téléphone / Phone' },
          { key: 'dsdModel', label: 'Modèle DSDM / DSDM Model / Group', type: 'select', options: DSDM_GROUP_OPTIONS },
          { key: 'whoStage', label: 'Stade OMS / WHO Stage', type: 'select', options: WHO_STAGE_OPTIONS },
          { key: 'province', label: 'Province / Province' },
          { key: 'district', label: 'District / District' },
          { key: 'sector', label: 'Secteur / Sector' },
          { key: 'cell', label: 'Cellule / Cell' },
          { key: 'heightForWeightZ', label: 'Z-score Taille/Poids / Height for Weight Z-Score' },
          { key: 'heightForAgeZ', label: 'Z-score Taille/Âge / Height for Age Z-Score' },
          { key: 'weightForAgeZ', label: 'Z-score Poids/Âge / Weight for Age Z-Score' },
          { key: 'wasting', label: 'Émaciation / Wasting', type: 'select', options: ['Pas d\'émaciation / No wasting', 'Émaciation modérée / Moderate wasting', 'Émaciation sévère / Severe wasting', 'Inconnu / Unknown'] },
          { key: 'stunting', label: 'Retard de croissance / Stunting', type: 'select', options: ['Pas de retard / No stunting', 'Retard modéré / Moderate stunting', 'Retard sévère / Severe stunting', 'Inconnu / Unknown'] },
          { key: 'weightStatus', label: 'Statut pondéral / Weight Status', type: 'select', options: ['Normal / Normal', 'Insuffisance pondérale / Underweight', 'Surpoids / Overweight', 'Inconnu / Unknown'] }
        ],
        tables: [
          {
            key: 'physicalExams',
            title: 'Examen physique systématique / Systematic Physical Examination',
            columns: [
              { key: 'system', label: 'Type d\'examen / Exam Type' },
              { key: 'finding', label: 'Constat / Finding', type: 'select', options: ['Normal / Normal', 'Anormal / Abnormal', 'Non fait / Not done'] },
              { key: 'notes', label: 'Notes / Notes' }
            ],
            seeds: [
              { system: 'État général / Aspect global / General Condition / Overall Appearance' },
              { system: 'Système respiratoire / Respiratory System' },
              { system: 'Système cardiovasculaire / Cardiovascular System' },
              { system: 'Système génito-urinaire / Genitourinary System' },
              { system: 'Système gastro-intestinal / Gastrointestinal System' },
              { system: 'Système tégumentaire / Integumentary System' },
              { system: 'Système musculo-squelettique / Musculoskeletal System' }
            ]
          }
        ]
      },
      {
        title: 'Treatment Initiation',
        fields: [
          { key: 'antiTbTreatment', label: 'Traitement anti-tuberculeux / Anti-TB Treatment', type: 'select', options: ['Non / No', 'Oui / Yes', 'Terminé / Completed', 'Inconnu / Unknown'] },
          { key: 'diagnosisDisclosure', label: 'L\'enfant connaît-il le diagnostic? / Does the Child Know the Diagnosis?', type: 'select', options: ['Oui / Yes', 'Non / No', 'Divulgation partielle / Partial disclosure', 'Non applicable / Not applicable'] },
          { key: 'informedPeople', label: 'Personnes informées du diagnostic de l\'enfant / People Informed of Child Diagnosis' },
          { key: 'adherenceCounselling', label: 'Conseil en observance effectué / Adherence Counselling Done', type: 'select', options: ['Oui / Yes', 'Non / No', 'Planifié / Planned'] },
          { key: 'guardianUnderstandsArt', label: 'Le tuteur comprend les principes du TAR / Guardian Understands ART Principles', type: 'select', options: ['Oui / Yes', 'Non / No', 'Besoin de renforcement / Needs reinforcement'] },
          { key: 'otherFacilityArv', label: 'Service ARV dans un autre établissement / ARV Service at Another Facility', type: 'select', options: ['Non / No', 'Oui / Yes'] },
          { key: 'adherenceConcern', label: 'Difficulté attendue d\'observance / Expected Difficulty Adhering', type: 'select', options: ['Non / No', 'Oui / Yes', 'Inconnu / Unknown'] },
          { key: 'treatmentNotes', label: 'Notes de traitement / Treatment Notes', type: 'textarea' }
        ],
        tables: [
          {
            key: 'socioEconomicAssistance',
            title: 'Assistance socio-économique / Socio-Economic Assistance',
            columns: [
              { key: 'assistanceType', label: 'Type d\'assistance / Assistance Type' },
              { key: 'provider', label: 'Fournisseur / Provider' },
              { key: 'date', label: 'Date / Date', type: 'date' },
              { key: 'notes', label: 'Notes / Notes' }
            ]
          }
        ]
      },
      {
        title: 'Pharmacy Visits',
        tables: [
          {
            key: 'pharmacyVisits',
            title: 'Visites de Pharmacie Pédiatrique / Pediatric Pharmacy Visits',
            columns: [
              { key: 'visitDate', label: 'Date de visite / Visit Date', type: 'date' },
              { key: 'regimen', label: 'Schéma thérapeutique ARV / ARV Regimen', type: 'select', options: ART_REGIMEN_OPTIONS },
              { key: 'daysDispensed', label: 'Jours dispensés / Days Dispensed', type: 'number' },
              { key: 'nextRefill', label: 'Prochain renouvellement / Next Refill', type: 'date' },
              { key: 'notes', label: 'Notes / Notes' }
            ]
          }
        ]
      }
    ]
  },
  'exposed-infant-enrollment': {
    id: 'exposed-infant-enrollment',
    title: 'Suivi des Nourrissons Exposés (NMS) / Exposed Infant Follow-up',
    subtitle: 'Enrôlement des NMS, prophylaxie ARV, suivi biologique, consultations régulières et issue finale. / HEI enrollment, prophylaxis, biological monitoring, follow-up, and exit.',
    summaryFields: ['motherName', 'infantStatus', 'exitOutcome'],
    tabs: [
      {
        title: 'Patient Details',
        fields: [
          { key: 'infantName', label: 'Nom du nourrisson / Infant Name' },
          { key: 'infantCode', label: 'Code du nourrisson / Infant Code' },
          { key: 'motherName', label: 'Nom de la mère / Mother Name' },
          { key: 'motherTracnet', label: 'TRACnet de la mère / Mother TRACnet' },
          { key: 'birthDate', label: 'Date de naissance / Birth Date', type: 'date' },
          { key: 'birthWeight', label: 'Poids de naissance (kg) / Birth Weight (kg)', type: 'number' },
          { key: 'deliveryPlace', label: 'Lieu d\'accouchement / Delivery Place' }
        ]
      },
      {
        title: 'Enrollment',
        fields: [
          { key: 'enrollmentDate', label: 'Date d\'enrôlement / Enrollment Date', type: 'date' },
          { key: 'infantStatus', label: 'Statut du nourrisson / Infant Status', type: 'select', options: ['Suivi actif / Active follow-up', 'Transféré / Transferred', 'Sorti / Exited', 'Décédé / Died'] },
          { key: 'feedingOption', label: 'Alimentation du nourrisson / Infant Feeding', type: 'select', options: ['Allaitement maternel exclusif / Exclusive breastfeeding', 'Alimentation de remplacement / Replacement feeding', 'Alimentation mixte / Mixed feeding', 'Alimentation complémentaire / Complementary feeding'] },
          { key: 'nextBiologicalTestDate', label: 'Prochain test biologique prévu / Next Biological Test Date', type: 'date' }
        ]
      },
      {
        title: 'Investigation',
        tables: [
          {
            key: 'biologicalMonitoring',
            title: 'Suivi Biologique / Biological Monitoring',
            columns: [
              { key: 'testType', label: 'Type de test / Test Type', type: 'select', options: ['PCR à la naissance / PCR at Birth', 'PCR à 6 semaines / PCR 6 weeks', 'PCR à 9 mois / PCR 9 months', 'Test VIH à 18 mois / HIV test 18 months', 'Test VIH à 24 mois / HIV test 24 months', 'Autre / Other'] },
              { key: 'doneOn', label: 'Fait le / Done On', type: 'date' },
              { key: 'result', label: 'Résultat / Result', type: 'select', options: ['Négatif / Negative', 'Positif / Positive', 'Indéterminé / Indeterminate', 'En attente / Pending'] },
              { key: 'notes', label: 'Notes / Notes' }
            ]
          }
        ]
      },
      {
        title: 'Treatment & Biology Monitoring',
        fields: [
          { key: 'aztNvpStart', label: 'Date de début de l\'AZT+NVP / AZT+NVP Start Date', type: 'date' },
          { key: 'aztNvpEnd', label: 'Date de fin de l\'AZT+NVP / AZT+NVP End Date', type: 'date' },
          { key: 'aztNvpStopReason', label: 'Motif d\'arrêt de l\'AZT+NVP / Reason for Stopping AZT+NVP' },
          { key: 'cotrimoxazoleStart', label: 'Date de début du Co-trimoxazole / Co-trimoxazole Start Date', type: 'date' },
          { key: 'cotrimoxazoleEnd', label: 'Date de fin du Co-trimoxazole / Co-trimoxazole End Date', type: 'date' },
          { key: 'cotrimoxazoleStopReason', label: 'Motif d\'arrêt du Co-trimoxazole / Reason for Stopping Co-trimoxazole' }
        ],
        tables: [
          {
            key: 'prophylacticTreatment',
            title: 'Traitement prophylactique / Prophylactic Treatment',
            columns: [
              { key: 'drug', label: 'Médicament / Drug' },
              { key: 'startDate', label: 'Date de début / Start Date', type: 'date' },
              { key: 'endDate', label: 'Date de fin / End Date', type: 'date' },
              { key: 'reasonStopped', label: 'Motif d\'arrêt / Reason Stopped' }
            ]
          }
        ]
      },
      {
        title: 'Follow Up',
        fields: [
          { key: 'followupConclusion', label: 'Conclusion du suivi / Follow-up Conclusion', type: 'textarea' }
        ],
        tables: [
          {
            key: 'medicalHistoryTbScreening',
            title: 'Antécédents systématiques et dépistage de la TB / Systematic Medical History and TB Screening',
            columns: [
              { key: 'visitDate', label: 'Date de visite / Visit Date', type: 'date' },
              { key: 'nextAppointment', label: 'Prochain rendez-vous / Next Appointment', type: 'date' },
              { key: 'practitionerName', label: 'Nom du clinicien / Practitioner Name' },
              { key: 'cough', label: 'Toux / Cough', type: 'select', options: ['Non / No', 'Oui / Yes'] },
              { key: 'skinRash', label: 'Éruption cutanée / Skin Rash', type: 'select', options: ['Non / No', 'Oui / Yes'] }
            ]
          },
          {
            key: 'infantAppointments',
            title: 'Rendez-vous VIH / HIV Appointments',
            columns: [
              { key: 'date', label: 'Date / Date', type: 'date' },
              { key: 'weight', label: 'Poids (kg) / Weight (kg)', type: 'number' },
              { key: 'height', label: 'Taille (cm) / Height (cm)', type: 'number' },
              { key: 'heightForAge', label: 'Taille/Âge / Height/Age' },
              { key: 'nutrition', label: 'Nutrition / Nutrition' }
            ]
          }
        ]
      },
      {
        title: 'Exit',
        fields: [
          { key: 'exitDate', label: 'Date de sortie / Exit Date', type: 'date' },
          { key: 'exitOutcome', label: 'Issue de sortie / Exit Outcome', type: 'select', options: ['VIH négatif à 24 mois / HIV negative at 24 months', 'VIH positif / HIV positive', 'Transfert sortant / Transferred out', 'Perdu de vue / Lost to follow-up', 'Décédé / Died'] },
          { key: 'exitNotes', label: 'Notes de sortie / Exit Notes', type: 'textarea' }
        ]
      }
    ]
  },
  'adult-hiv-followup': {
    id: 'adult-hiv-followup',
    title: 'Suivi VIH Adulte / Adult HIV Follow-up',
    subtitle: 'Suivi clinique complet avec consultations systématiques, gestion des prescriptions, suivi biologique, pharmacie, et issue finale. / Adult follow-up with ARV consultation, treatment, pharmacy, CBS, and outcome.',
    summaryFields: ['visitType', 'outcome', 'nextAppointmentDate'],
    tabs: [
      {
        title: 'ARV Consultation',
        fields: [
          { key: 'visitType', label: 'Type de visite / Visit Type', type: 'select', options: ['Suivi TAR de routine / Routine ART follow-up', 'Revue clinique / Clinical review', 'Urgence / Emergency', 'Conseil renforcé d\'observance / Enhanced adherence counselling', 'Autre / Other'] },
          { key: 'weight', label: 'Poids (kg) / Weight (kg)', type: 'number' },
          { key: 'height', label: 'Taille (cm) / Height (cm)', type: 'number' },
          { key: 'bmi', label: 'IMC / BMI', autoCalculate: true, note: 'Auto-calculé à partir du poids et de la taille / Auto-calculated from weight and height' },
          { key: 'temperature', label: 'Température (°C) / Temperature', type: 'number' },
          { key: 'bloodPressure', label: 'Tension artérielle / Blood Pressure' },
          { key: 'heartRate', label: 'Fréquence cardiaque (bpm) / Heart Rate', type: 'number' },
          { key: 'respiratoryRate', label: 'Fréquence respiratoire / Respiratory Rate', type: 'number' },
          { key: 'oxygenSaturation', label: 'Saturation en oxygène (%) / Oxygen Saturation (%)', type: 'number' },
          { key: 'whoStage', label: 'Stade OMS / WHO Stage', type: 'select', options: WHO_STAGE_OPTIONS },
          { key: 'clinicalNotes', label: 'Notes cliniques / Clinical Notes', type: 'textarea' }
        ],
        tables: [
          {
            key: 'physicalExams',
            title: 'Examen physique systématique / Systematic Physical Examination',
            columns: [
              { key: 'system', label: 'Système / System' },
              { key: 'finding', label: 'Constat / Finding', type: 'select', options: ['Normal / Normal', 'Anormal / Abnormal', 'Non fait / Not done'] },
              { key: 'notes', label: 'Notes / Notes' }
            ]
          },
          {
            key: 'tbScreening',
            title: 'Dépistage de la Tuberculose (TB) / TB Screening',
            columns: [
              { key: 'symptom', label: 'Symptôme / Symptom' },
              { key: 'present', label: 'Présent / Present', type: 'select', options: ['Non / No', 'Oui / Yes'] },
              { key: 'notes', label: 'Notes / Notes' }
            ],
            seeds: [
              { symptom: 'Toux / Cough' },
              { symptom: 'Sueurs nocturnes / Night sweats' },
              { symptom: 'Fièvre / Fever' },
              { symptom: 'Perte de poids / Weight loss' },
              { symptom: 'Contact TB / TB contact' }
            ]
          },
          {
            key: 'stiScreening',
            title: 'Dépistage des IST / STI Screening',
            columns: [
              { key: 'question', label: 'Question / Question' },
              { key: 'answer', label: 'Réponse / Answer', type: 'select', options: ['Non / No', 'Oui / Yes', 'N/A'] },
              { key: 'sexApplies', label: 'S\'applique à / Applies To', type: 'select', options: ['Féminin / Female', 'Masculin / Male', 'Tous / All'] }
            ]
          }
        ]
      },
      {
        title: 'Treatment',
        tables: [
          {
            key: 'artTreatment',
            title: 'Traitement antirétroviral / Antiretroviral Treatment',
            columns: [
              { key: 'line', label: 'Ligne / Line', type: 'select', options: ['Première ligne / First line', 'Deuxième ligne / Second line', 'Troisième ligne / Third line'] },
              { key: 'regimen', label: 'Schéma thérapeutique / Regimen', type: 'select', options: ART_REGIMEN_OPTIONS },
              { key: 'startDate', label: 'Date de début / Start Date', type: 'date' },
              { key: 'discontinuationDate', label: 'Date d\'arrêt / Discontinuation Date', type: 'date' },
              { key: 'reason', label: 'Motif / Reason', type: 'select', options: ['Toxicité / Toxicity', 'Échec / Failure', 'Interaction médicamenteuse / Drug interaction', 'Changement de protocole national / Change of national protocol', 'Autre / Other'] }
            ]
          },
          {
            key: 'otherMedications',
            title: 'Autres médicaments / Other Medications',
            columns: [
              { key: 'medication', label: 'Médicament / Medication' },
              { key: 'dose', label: 'Dose / Dose' },
              { key: 'startDate', label: 'Date de début / Start Date', type: 'date' },
              { key: 'notes', label: 'Notes / Notes' }
            ]
          }
        ]
      },
      {
        title: 'Psychosocial Monitoring',
        fields: [
          { key: 'adherence', label: 'Observance / Adherence', type: 'select', options: ['Bonne / Good', 'Moyenne / Fair', 'Mauvaise / Poor', 'Non évaluée / Not assessed'] },
          { key: 'socialSupport', label: 'Soutien social / Social Support', type: 'select', options: ['Bon / Good', 'Limité / Limited', 'Aucun / None', 'Inconnu / Unknown'] },
          { key: 'psychosocialNotes', label: 'Notes psychosociales / Psychosocial Notes', type: 'textarea' },
          { key: 'anxiety', label: 'Déclencheur d\'anxiété psychologique? / Psychological Anxiety Trigger?', type: 'select', options: ['Non / No', 'Oui / Yes'] },
          { key: 'panicSymptoms', label: 'Panique / Palpitations cardiaques? / Panic / Heart Palpitations?', type: 'select', options: ['Non / No', 'Oui / Yes'] },
          { key: 'shortnessOfBreath', label: 'Essoufflement / Peur d\'une crise cardiaque? / Shortness of Breath / Heart Attack Fear?', type: 'select', options: ['Non / No', 'Oui / Yes'] },
          { key: 'traumaHistory', label: 'Antécédents d\'événements traumatiques? / Traumatic Events History?', type: 'select', options: ['Non / No', 'Oui / Yes'] },
          { key: 'upsettingEvents', label: 'Rappels intrusifs ou perturbants d\'événements? / Upsetting/Intrusive Recall of Events?', type: 'select', options: ['Non / No', 'Oui / Yes'] },
          { key: 'psychologicalConclusion', label: 'Conclusion psychologique / Notes d\'évaluation / Psychological Conclusion / Evaluation Notes', type: 'textarea' }
        ]
      },
      {
        title: 'Biological Monitoring',
        tables: [
          {
            key: 'biologicalMonitoring',
            title: 'Suivi biologique / Biological Monitoring',
            columns: [
              { key: 'test', label: 'Test / Test', type: 'select', options: 'DYNAMIC:LAB_CATALOG' },
              { key: 'period', label: 'Période / Period', type: 'select', options: ['M0', 'M1', 'M2', 'M3', 'M6', 'M12', 'Après 12 mois / After 12 months'] },
              { key: 'date', label: 'Date / Date', type: 'date' },
              { key: 'result', label: 'Résultat / Result' }
            ]
          },
          {
            key: 'investigations',
            title: 'Examens de laboratoire prescrits / Investigations / Clinical Lab Requests',
            columns: [
              { key: 'test', label: 'Test / Test', type: 'select', options: 'DYNAMIC:LAB_CATALOG' },
              { key: 'requestDate', label: 'Date de demande / Request Date', type: 'date' },
              { key: 'resultDate', label: 'Date de résultat / Result Date', type: 'date' },
              { key: 'result', label: 'Résultat / Result' }
            ]
          }
        ]
      },
      {
        title: 'Pharmacy Visits',
        fields: [
          { key: 'regimen', label: 'Schéma thérapeutique ARV / ARV Regimen', type: 'select', options: ART_REGIMEN_OPTIONS },
          { key: 'pharmacyStartDate', label: 'Date de début / Start Date', type: 'date' },
          { key: 'pharmacyDiscontinuationDate', label: 'Date d\'arrêt / Discontinuation Date', type: 'date' }
        ],
        tables: [
          {
            key: 'sideEffects',
            title: 'Effets secondaires des ARV et du Bactrim / ARV and Bactrim Side Effects',
            columns: [
              { key: 'drug', label: 'Médicament / Drug' },
              { key: 'effect', label: 'Effet secondaire / Side Effect' },
              { key: 'severity', label: 'Gravité / Severity', type: 'select', options: ['Léger / Mild', 'Modéré / Moderate', 'Grave / Severe'] },
              { key: 'action', label: 'Action entreprise / Action Taken' }
            ]
          },
          {
            key: 'pharmacyDispensing',
            title: 'Dispensation de la pharmacie VIH / HIV Pharmacy Dispensing',
            columns: [
              { key: 'drug', label: 'Médicament / Drug' },
              { key: 'quantity', label: 'Quantité / Quantity' },
              { key: 'days', label: 'Jours / Days', type: 'number' },
              { key: 'nextRefill', label: 'Prochain renouvellement / Next Refill', type: 'date' }
            ]
          }
        ]
      },
      {
        title: 'CBS Followup',
        fields: [
          { key: 'partnersPastSixMonths', label: 'Partenaires sexuels (6 derniers mois) / Sexual Partners in Past Six Months', type: 'number' }
        ],
        tables: [
          {
            key: 'reportingStaff',
            title: 'Établissement et personnel déclarant / Reporting Facility & Staff',
            columns: [
              { key: 'facility', label: 'Établissement / Facility' },
              { key: 'staff', label: 'Personnel / Staff' },
              { key: 'date', label: 'Date / Date', type: 'date' }
            ]
          },
          {
            key: 'riskFactors',
            title: 'Facteurs de risque / Risk Factors',
            columns: [
              { key: 'factor', label: 'Facteur de risque / Risk Factor' },
              { key: 'present', label: 'Présent / Present', type: 'select', options: ['Non / No', 'Oui / Yes'] },
              { key: 'notes', label: 'Notes / Notes' }
            ]
          }
        ]
      },
      {
        title: 'EAC & AHD Tracking',
        fields: [
          { key: 'ahdStatus', label: 'Statut de maladie avancée (AHD) / Advanced HIV Disease (AHD) Status', type: 'select', options: ['Non / Stable / No / Stable', 'Oui - CD4 < 200 cellules/µL / Yes - CD4 < 200 cells/µL', 'Oui - Stade OMS III/IV / Yes - WHO Stage III/IV', 'Oui - Enfant < 5 ans / Yes - Child < 5 years'] },
          { key: 'ahdCragScreening', label: 'Dépistage de l\'antigène cryptococcique (CrAg) / Cryptococcal Antigen (CrAg) Screening', type: 'select', options: ['Non fait / Not done', 'En attente / Pending', 'Négatif / Negative', 'Positif / Positive'] },
          { key: 'ahdTbLamScreening', label: 'Test TB-LAM urinaire / TB-LAM urine Lateral Flow test', type: 'select', options: ['Non fait / Not done', 'En attente / Pending', 'Négatif / Negative', 'Positif / Positive'] },
          { key: 'ahdProphylaxis', label: 'Prophylaxie AHD initiée / AHD Prophylaxis initiated', type: 'select', options: ['Aucune / None', 'Co-trimoxazole uniquement / Co-trimoxazole only', 'Traitement préventif au Fluconazole / Fluconazole preemptive therapy', 'Les deux (Co-trimoxazole + Fluconazole) / Both Co-trimoxazole and Fluconazole'] },
          { key: 'eacSessionNum', label: 'Séance de conseil renforcé d\'observance (EAC) / Enhanced Adherence Counselling (EAC) Session', type: 'select', options: ['Aucune - Supprimé/Stable / None - Suppressed / Stable', 'Séance 1 / Session 1', 'Séance 2 / Session 2', 'Séance 3 / Session 3', 'Séance répétée/Ad-hoc / Repeat session / Ad-hoc'] },
          { key: 'eacAdherenceBarriers', label: 'Barrières d\'observance EAC identifiées / EAC Adherence Barriers Identified', type: 'select', options: ['Aucune / None', 'Cognitive (oubli, dépression) / Cognitive (forgetfulness, depression)', 'Comportementale (substances, voyage) / Behavioral (substance use, travel)', 'Socio-économique (stigmatisation, manque de nourriture) / Socio-economic (stigma, lack of food, travel costs)', 'Clinique (effets secondaires) / Clinical (side effects, pill burden)', 'Autre / Other'] },
          { key: 'eacActionPlan', label: 'Plan d\'action / intervention EAC / EAC Action / Intervention Plan', type: 'select', options: ['Boîtier pilulier fourni / Pill box provided', 'Supporteur de traitement/Éducateur pair assigné / Treatment supporter / Peer educator assigned', 'Schéma simplifié / Regimen simplified', 'Ajustement de l\'heure des prises / Dose timing adjusted', 'Autre soutien / Other support'] },
          { key: 'eacRepeatVlDate', label: 'RDV for repeat Viral Load test / RDV pour Charge Virale répétée', type: 'date' }
        ]
      },
      {
        title: 'TPT Info',
        fields: [
          { key: 'tptEligibility', label: 'Statut d\'éligibilité au TPT / TPT Eligibility Status', type: 'select', options: ['Éligible - Exclure la TB active / Eligible - Rule out active TB', 'Non éligible - TB active / Not eligible - Active TB', 'Non éligible - Autre contre-indication / Not eligible - Other contraindication', 'Actuellement sous TPT / Currently on TPT', 'TPT terminé / Completed TPT', 'Différé / Deferred'] },
          { key: 'tptRegimen', label: 'Schéma de TPT prescrit / Prescribed TPT Regimen', type: 'select', options: ['6H (Isoniazide quotidien pendant 6 mois) / 6H', '3HP (Isoniazid + Rifapentine hebdomadaire pendant 3 mois) / 3HP', '3HR (Isoniazide + Rifampicine quotidien pendant 3 mois) / 3HR', 'Aucun / Non initié / None / Not initiated'], condition: (data) => ['Éligible - Exclure la TB active / Eligible - Rule out active TB', 'Currently on TPT', 'Actuellement sous TPT / Currently on TPT'].includes(data.tptEligibility) },
          { key: 'tptStartDate', label: 'Date de début de la TPT / TPT Start Date', type: 'date', condition: (data) => ['Éligible - Exclure la TB active / Eligible - Rule out active TB', 'Currently on TPT', 'Actuellement sous TPT / Currently on TPT'].includes(data.tptEligibility) },
          { key: 'tptPlannedEndDate', label: 'Date de fin prévue / TPT Expected End Date', type: 'date', condition: (data) => ['Éligible - Exclure la TB active / Eligible - Rule out active TB', 'Currently on TPT', 'Actuellement sous TPT / Currently on TPT'].includes(data.tptEligibility) },
          { key: 'tptIsoniazidDose', label: 'Dose d\'Isoniazide (INH) / Isoniazid (INH) Dose', type: 'select', options: ['100mg', '300mg', 'N/A'], condition: (data) => ['Éligible - Exclure la TB active / Eligible - Rule out active TB', 'Currently on TPT', 'Actuellement sous TPT / Currently on TPT'].includes(data.tptEligibility) },
          { key: 'tptPyridoxineDose', label: 'Dose de Pyridoxine (Vitamine B6) / Pyridoxine (Vitamin B6) Dose', type: 'select', options: ['25mg', '50mg', 'Aucune / None'], condition: (data) => ['Éligible - Exclure la TB active / Eligible - Rule out active TB', 'Currently on TPT', 'Actuellement sous TPT / Currently on TPT'].includes(data.tptEligibility) },
          { key: 'tptSecondaryDrugDose', label: 'Dose de Rifapentine / Rifampicine / Rifapentine / Rifampicin Dose', type: 'select', options: ['150mg', '300mg', '900mg', 'N/A'], condition: (data) => ['Éligible - Exclure la TB active / Eligible - Rule out active TB', 'Currently on TPT', 'Actuellement sous TPT / Currently on TPT'].includes(data.tptEligibility) },
          { key: 'tptContraindications', label: 'Contre-indications TPT vérifiées? / TPT Contraindications Checked?', type: 'select', options: ['Oui - Aucune trouvée / Yes - None found', 'Non / No', 'Oui - Contre-indication trouvée / Yes - Contraindication found (Hepatitis / Alcohol / Neuropathy / Allergy)'] },
          { key: 'tptConsent', label: 'Consentement éclairé du patient obtenu? / Patient Informed Consent Obtained?', type: 'select', options: ['Oui / Yes', 'Non / No'] }
        ],
        tables: [
          {
            key: 'tptMonthlyFollowup',
            title: 'FICHE INDIVIDUELLE TPT - SUIVI DES VISITES / TPT INDIVIDUAL CARD - VISITS TRACKING',
            columns: [
              { key: 'visitMonth', label: 'Mois de suivi / Follow-up Month', type: 'select', options: ['M1', 'M2', 'M3', 'M4', 'M5', 'M6'] },
              { key: 'visitDate', label: 'Date de visite / Visit Date', type: 'date' },
              { key: 'weight', label: 'Poids (kg) / Weight (kg)', type: 'number' },
              { key: 'adherence', label: 'Observance / Adherence', type: 'select', options: ['Bonne / Good', 'Moyenne / Fair', 'Mauvaise / Poor'] },
              { key: 'sideEffects', label: 'Effets secondaires / Side Effects', type: 'select', options: ['Aucun / None', 'Nausées/Vomissements / Nausea/Vomiting', 'Ictère/Jaunisse / Jaundice/Ictère', 'Douleurs abdominales / Abdominal pain', 'Neuropathie périphérique / Peripheral Neuropathy', 'Éruption cutanée / Skin Rash', 'Autre / Other'] },
              { key: 'tbSymptoms', label: 'Symptômes TB dépistés? / TB Symptoms Screened?', type: 'select', options: ['Aucun symptôme / No symptoms', 'Toux / Cough/Toux', 'Fièvre / Fever/Fièvre', 'Perte de poids / Weight loss/Perte de poids', 'Sueurs nocturnes / Night sweats/Sueurs nocturnes'] },
              { key: 'outcome', label: 'Action / Décision / Action / Decision', type: 'select', options: ['Continuer TPT / Continue TPT', 'Arrêt TPT - TB active diagnostiquée / Stop TPT - Active TB diagnosed', 'Arrêt TPT - Toxicité sévère / Stop TPT - Severe toxicity', 'Arrêt TPT - Grossesse / Stop TPT - Pregnancy', 'TPT complété / Completed TPT', 'Perdu de vue / Lost to Follow-up'] }
            ]
          }
        ]
      },
      {
        title: 'NCDs Screening',
        fields: [
          { key: 'diabetesScreeningStatus', label: 'Dépistage du diabète / Diabetes Screening Status', type: 'select', options: ['Non dépisté / Not screened', 'Normal / Normal', 'Pré-diabète / Pre-diabetes', 'Diabète suspecté - Référé / Suspected Diabetes - Referred', 'Diabétique connu / Known Diabetic'] },
          { key: 'cvdScreeningStatus', label: 'Risque cardiovasculaire / Cardiovascular Risk Status', type: 'select', options: ['Non dépisté / Not screened', 'Risque faible / Low Risk', 'Risque modéré / Moderate Risk', 'Risque élevé / High Risk', 'Risque très élevé / Very High Risk'] },
          { key: 'breastCancerScreeningStatus', label: 'Dépistage du cancer du sein (CBE) / Breast Cancer CBE Status', type: 'select', options: ['Non dépisté / Not screened', 'Examen normal / Normal examination', 'CBE anormal - Référée / Abnormal CBE - Referred'] },
          { key: 'cervicalCancerScreeningStatus', label: 'Dépistage du cancer du col de l\'utérus / Cervical Cancer Screening Status', type: 'select', options: ['Non dépisté / non éligible / Not screened / Not eligible', 'IVA Négatif / VIA Negative', 'IVA Positif - Traité / VIA Positive - Treated', 'IVA Positif - Référée / VIA Positive - Referred', 'Cancer suspecté - Référée / Suspected cancer - Referred'] }
        ]
      },
      {
        title: 'Outcome',
        fields: [
          { key: 'outcome', label: 'Issue clinique / Outcome', type: 'select', options: ['Continuer les soins / Continue care', 'Transfert sortant / Transfer out', 'Perdu de vue / Lost to follow-up', 'Décédé / Died', 'Arrêt de traitement / Stopped treatment'] },
          { key: 'nextAppointmentType', label: 'Type de prochain rendez-vous / Next Appointment Type', type: 'select', options: ['Suivi clinique / Clinical follow-up', 'Renouvellement pharmacie / Pharmacy Refill', 'Examens de laboratoire / Laboratory Exams', 'Séance EAC / EAC Session'] },
          { key: 'nextAppointmentDate', label: 'RDV / Date du prochain rendez-vous / Date of Next Appointment', type: 'date' },
          { key: 'addAnotherAppointment', label: 'Programmer un autre rendez-vous? / Schedule another appointment?', type: 'select', options: ['Non / No', 'Oui / Yes'] },
          { 
            key: 'nextAppointmentType2', 
            label: 'Type de rendez-vous 2 / Next Appointment Type 2', 
            type: 'select', 
            options: ['Suivi clinique / Clinical follow-up', 'Renouvellement pharmacie / Pharmacy Refill', 'Examens de laboratoire / Laboratory Exams', 'Séance EAC / EAC Session'],
            condition: (data) => data.addAnotherAppointment === 'Oui' || data.addAnotherAppointment === 'Yes'
          },
          { 
            key: 'nextAppointmentDate2', 
            label: 'RDV / Date du rendez-vous 2 / Date of Appointment 2', 
            type: 'date',
            condition: (data) => data.addAnotherAppointment === 'Oui' || data.addAnotherAppointment === 'Yes'
          },
          { 
            key: 'addAnotherAppointment2', 
            label: 'Programmer un autre rendez-vous? / Schedule another appointment?', 
            type: 'select', 
            options: ['Non / No', 'Oui / Yes'],
            condition: (data) => data.addAnotherAppointment === 'Oui' || data.addAnotherAppointment === 'Yes'
          },
          { 
            key: 'nextAppointmentType3', 
            label: 'Type de rendez-vous 3 / Next Appointment Type 3', 
            type: 'select', 
            options: ['Suivi clinique / Clinical follow-up', 'Renouvellement pharmacie / Pharmacy Refill', 'Examens de laboratoire / Laboratory Exams', 'Séance EAC / EAC Session'],
            condition: (data) => (data.addAnotherAppointment === 'Oui' || data.addAnotherAppointment === 'Yes') && (data.addAnotherAppointment2 === 'Oui' || data.addAnotherAppointment2 === 'Yes')
          },
          { 
            key: 'nextAppointmentDate3', 
            label: 'RDV / Date du rendez-vous 3 / Date of Appointment 3', 
            type: 'date',
            condition: (data) => (data.addAnotherAppointment === 'Oui' || data.addAnotherAppointment === 'Yes') && (data.addAnotherAppointment2 === 'Oui' || data.addAnotherAppointment2 === 'Yes')
          },
          { key: 'outcomeNotes', label: 'Notes d\'issue clinique / Outcome Notes', type: 'textarea' }
        ]
      }
    ]
  },
  'pediatric-hiv-followup': {
    id: 'pediatric-hiv-followup',
    title: 'Suivi VIH Pédiatrique / Pediatric HIV Follow-up',
    subtitle: 'Suivi des enfants avec examens physiques, suivi biologique, traitement ARV, visites de pharmacie, et issue finale. / Pediatric follow-up with biological monitoring, treatment, pharmacy, and outcome.',
    summaryFields: ['visitType', 'outcome', 'nextAppointmentDate'],
    tabs: [
      {
        title: 'ARV Consultation',
        fields: [
          { key: 'visitType', label: 'Type de visite / Visit Type', type: 'select', options: ['Suivi de routine / Routine follow-up', 'Revue clinique / Clinical review', 'Conseil renforcé d\'observance / Enhanced adherence counselling', 'Autre / Other'] },
          { key: 'weight', label: 'Poids (kg) / Weight (kg)', type: 'number' },
          { key: 'height', label: 'Taille (cm) / Height (cm)', type: 'number' },
          { key: 'bmi', label: 'IMC / BMI', autoCalculate: true, note: 'Auto-calculé à partir du poids et de la taille / Auto-calculated from weight and height' },
          { key: 'oxygenSaturation', label: 'Saturation en oxygène (%) / Oxygen Saturation (%)', type: 'number' },
          { key: 'nutrition', label: 'Statut nutritionnel / Nutrition Status', type: 'select', options: ['Normal / Normal', 'Malnutrition aiguë modérée / Moderate acute malnutrition', 'Malnutrition aiguë sévère / Severe acute malnutrition', 'Inconnu / Unknown'] },
          { key: 'diarrhea', label: 'Diarrhée / Diarrhea', type: 'select', options: ['Non / No', 'Oui / Yes'] },
          { key: 'consultationNotes', label: 'Notes de consultation / Consultation Notes', type: 'textarea' }
        ],
        tables: [
          {
            key: 'tbScreening',
            title: 'Dépistage de la Tuberculose (TB) / TB Screening',
            columns: [
              { key: 'symptom', label: 'Symptôme / Symptom' },
              { key: 'present', label: 'Présent / Present', type: 'select', options: ['Non / No', 'Oui / Yes'] },
              { key: 'notes', label: 'Notes / Notes' }
            ],
            seeds: [
              { symptom: 'Toux / Cough' },
              { symptom: 'Fièvre / Fever' },
              { symptom: 'Perte de poids / Weight loss' },
              { symptom: 'Sueurs nocturnes / Night sweats' }
            ]
          }
        ]
      },
      {
        title: 'Treatment',
        tables: [
          {
            key: 'adverseEvents',
            title: 'Effets indésirables du TAR / ART Adverse Events',
            columns: [
              { key: 'event', label: 'Effet indésirable / Adverse Event' },
              { key: 'severity', label: 'Gravité / Severity', type: 'select', options: ['Léger / Mild', 'Modéré / Moderate', 'Grave / Severe'] },
              { key: 'action', label: 'Action entreprise / Action' }
            ]
          }
        ]
      },
      {
        title: 'Psychosocial Monitoring',
        fields: [
          { key: 'adherence', label: 'Observance / Adherence', type: 'select', options: ['Bonne / Good', 'Moyenne / Fair', 'Mauvaise / Poor', 'Non évaluée / Not assessed'] },
          { key: 'caregiverSupport', label: 'Soutien du tuteur / Caregiver Support', type: 'select', options: ['Bon / Good', 'Limité / Limited', 'Aucun / None', 'Inconnu / Unknown'] },
          { key: 'psychosocialNotes', label: 'Notes psychosociales / Psychosocial Notes', type: 'textarea' }
        ]
      },
      {
        title: 'Biological Monitoring',
        tables: [
          {
            key: 'biologicalMonitoring',
            title: 'Suivi biologique / Biological Monitoring',
            columns: [
              { key: 'period', label: 'Période / Period', type: 'select', options: ['M0', 'M1', 'M2', 'M3', 'M6', 'M12', 'Après 12 mois / After 12 months'] },
              { key: 'test', label: 'Test / Test', type: 'select', options: 'DYNAMIC:LAB_CATALOG' },
              { key: 'date', label: 'Date / Date', type: 'date' },
              { key: 'result', label: 'Résultat / Result' }
            ]
          },
          {
            key: 'investigations',
            title: 'Examens prescrits / Investigations',
            columns: [
              { key: 'test', label: 'Test / Test', type: 'select', options: 'DYNAMIC:LAB_CATALOG' },
              { key: 'date', label: 'Date / Date', type: 'date' },
              { key: 'result', label: 'Résultat / Result' }
            ]
          }
        ]
      },
      {
        title: 'Pharmacy Visits',
        tables: [
          {
            key: 'pharmacyVisits',
            title: 'Visites de pharmacie / Pharmacy Visits',
            columns: [
              { key: 'visitDate', label: 'Date de visite / Visit Date', type: 'date' },
              { key: 'regimen', label: 'Schéma thérapeutique / Regimen', type: 'select', options: ART_REGIMEN_OPTIONS },
              { key: 'quantity', label: 'Quantité / Quantity' },
              { key: 'nextRefill', label: 'Prochain renouvellement / Next Refill', type: 'date' }
            ]
          }
        ]
      },
      {
        title: 'EAC & AHD Tracking',
        fields: [
          { key: 'ahdStatus', label: 'Statut de maladie avancée (AHD) / Advanced HIV Disease (AHD) Status', type: 'select', options: ['Non / Stable / No / Stable', 'Oui - CD4 < 200 cellules/µL / Yes - CD4 < 200 cells/µL', 'Oui - Stade OMS III/IV / Yes - WHO Stage III/IV', 'Oui - Enfant < 5 ans / Yes - Child < 5 years'] },
          { key: 'ahdCragScreening', label: 'Dépistage de l\'antigène cryptococcique (CrAg) / Cryptococcal Antigen (CrAg) Screening', type: 'select', options: ['Non fait / Not done', 'En attente / Pending', 'Négatif / Negative', 'Positif / Positive'] },
          { key: 'ahdTbLamScreening', label: 'Test TB-LAM urinaire / TB-LAM urine Lateral Flow test', type: 'select', options: ['Non fait / Not done', 'En attente / Pending', 'Négatif / Negative', 'Positif / Positive'] },
          { key: 'ahdProphylaxis', label: 'Prophylaxie AHD initiée / AHD Prophylaxis initiated', type: 'select', options: ['Aucune / None', 'Co-trimoxazole uniquement / Co-trimoxazole only', 'Traitement préventif au Fluconazole / Fluconazole preemptive therapy', 'Les deux (Co-trimoxazole + Fluconazole) / Both Co-trimoxazole and Fluconazole'] },
          { key: 'eacSessionNum', label: 'Séance de conseil renforcé d\'observance (EAC) / Enhanced Adherence Counselling (EAC) Session', type: 'select', options: ['Aucune - Supprimé/Stable / None - Suppressed / Stable', 'Séance 1 / Session 1', 'Séance 2 / Session 2', 'Séance 3 / Session 3', 'Séance répétée/Ad-hoc / Repeat session / Ad-hoc'] },
          { key: 'eacAdherenceBarriers', label: 'Barrières d\'observance EAC identifiées / EAC Adherence Barriers Identified', type: 'select', options: ['Aucune / None', 'Cognitive (oubli, dépression) / Cognitive (forgetfulness, depression)', 'Comportementale (substances, voyage) / Behavioral (substance use, travel)', 'Socio-économique (stigmatisation, manque de nourriture) / Socio-economic (stigma, lack of food, travel costs)', 'Clinique (effets secondaires) / Clinical (side effects, pill burden)', 'Autre / Other'] },
          { key: 'eacActionPlan', label: 'Plan d\'action / intervention EAC / EAC Action / Intervention Plan', type: 'select', options: ['Boîtier pilulier fourni / Pill box provided', 'Supporteur de traitement/Éducateur pair assigné / Treatment supporter / Peer educator assigned', 'Schéma simplifié / Regimen simplified', 'Ajustement de l\'heure des prises / Dose timing adjusted', 'Autre soutien / Other support'] },
          { key: 'eacRepeatVlDate', label: 'RDV for repeat Viral Load test / RDV pour Charge Virale répétée', type: 'date' }
        ]
      },
      {
        title: 'TPT Info',
        fields: [
          { key: 'tptEligibility', label: 'Statut d\'éligibilité au TPT / TPT Eligibility Status', type: 'select', options: ['Éligible - Exclure la TB active / Eligible - Rule out active TB', 'Non éligible - TB active / Not eligible - Active TB', 'Non éligible - Autre contre-indication / Not eligible - Other contraindication', 'Actuellement sous TPT / Currently on TPT', 'TPT terminé / Completed TPT', 'Différé / Deferred'] },
          { key: 'tptRegimen', label: 'Schéma de TPT prescrit / Prescribed TPT Regimen', type: 'select', options: ['6H (Isoniazide quotidien pendant 6 mois) / 6H', '3HP (Isoniazid + Rifapentine hebdomadaire pendant 3 mois) / 3HP', '3HR (Isoniazide + Rifampicine quotidien pendant 3 mois) / 3HR', 'Aucun / Non initié / None / Not initiated'], condition: (data) => ['Éligible - Exclure la TB active / Eligible - Rule out active TB', 'Currently on TPT', 'Actuellement sous TPT / Currently on TPT'].includes(data.tptEligibility) },
          { key: 'tptStartDate', label: 'Date de début de la TPT / TPT Start Date', type: 'date', condition: (data) => ['Éligible - Exclure la TB active / Eligible - Rule out active TB', 'Currently on TPT', 'Actuellement sous TPT / Currently on TPT'].includes(data.tptEligibility) },
          { key: 'tptPlannedEndDate', label: 'Date de fin prévue / TPT Expected End Date', type: 'date', condition: (data) => ['Éligible - Exclure la TB active / Eligible - Rule out active TB', 'Currently on TPT', 'Actuellement sous TPT / Currently on TPT'].includes(data.tptEligibility) },
          { key: 'tptIsoniazidDose', label: 'Dose d\'Isoniazide (INH) / Isoniazid (INH) Dose', type: 'select', options: ['100mg', '300mg', 'N/A'], condition: (data) => ['Éligible - Exclure la TB active / Eligible - Rule out active TB', 'Currently on TPT', 'Actuellement sous TPT / Currently on TPT'].includes(data.tptEligibility) },
          { key: 'tptPyridoxineDose', label: 'Dose de Pyridoxine (Vitamine B6) / Pyridoxine (Vitamin B6) Dose', type: 'select', options: ['25mg', '50mg', 'Aucune / None'], condition: (data) => ['Éligible - Exclure la TB active / Eligible - Rule out active TB', 'Currently on TPT', 'Actuellement sous TPT / Currently on TPT'].includes(data.tptEligibility) },
          { key: 'tptSecondaryDrugDose', label: 'Dose de Rifapentine / Rifampicine / Rifapentine / Rifampicin Dose', type: 'select', options: ['150mg', '300mg', '900mg', 'N/A'], condition: (data) => ['Éligible - Exclure la TB active / Eligible - Rule out active TB', 'Currently on TPT', 'Actuellement sous TPT / Currently on TPT'].includes(data.tptEligibility) },
          { key: 'tptContraindications', label: 'Contre-indications TPT vérifiées? / TPT Contraindications Checked?', type: 'select', options: ['Oui - Aucune trouvée / Yes - None found', 'Non / No', 'Oui - Contre-indication trouvée / Yes - Contraindication found (Hepatitis / Alcohol / Neuropathy / Allergy)'] },
          { key: 'tptConsent', label: 'Consentement éclairé du patient obtenu? / Patient Informed Consent Obtained?', type: 'select', options: ['Oui / Yes', 'Non / No'] }
        ],
        tables: [
          {
            key: 'tptMonthlyFollowup',
            title: 'FICHE INDIVIDUELLE TPT - SUIVI DES VISITES / TPT INDIVIDUAL CARD - VISITS TRACKING',
            columns: [
              { key: 'visitMonth', label: 'Mois de suivi / Follow-up Month', type: 'select', options: ['M1', 'M2', 'M3', 'M4', 'M5', 'M6'] },
              { key: 'visitDate', label: 'Date de visite / Visit Date', type: 'date' },
              { key: 'weight', label: 'Poids (kg) / Weight (kg)', type: 'number' },
              { key: 'adherence', label: 'Observance / Adherence', type: 'select', options: ['Bonne / Good', 'Moyenne / Fair', 'Mauvaise / Poor'] },
              { key: 'sideEffects', label: 'Effets secondaires / Side Effects', type: 'select', options: ['Aucun / None', 'Nausées/Vomissements / Nausea/Vomiting', 'Ictère/Jaunisse / Jaundice/Ictère', 'Douleurs abdominales / Abdominal pain', 'Neuropathie périphérique / Peripheral Neuropathy', 'Éruption cutanée / Skin Rash', 'Autre / Other'] },
              { key: 'tbSymptoms', label: 'Symptômes TB dépistés? / TB Symptoms Screened?', type: 'select', options: ['Aucun symptôme / No symptoms', 'Toux / Cough/Toux', 'Fièvre / Fever/Fièvre', 'Perte de poids / Weight loss/Perte de poids', 'Sueurs nocturnes / Night sweats/Sueurs nocturnes'] },
              { key: 'outcome', label: 'Action / Décision / Action / Decision', type: 'select', options: ['Continuer TPT / Continue TPT', 'Arrêt TPT - TB active diagnostiquée / Stop TPT - Active TB diagnosed', 'Arrêt TPT - Toxicité sévère / Stop TPT - Severe toxicity', 'Arrêt TPT - Grossesse / Stop TPT - Pregnancy', 'TPT complété / Completed TPT', 'Perdu de vue / Lost to Follow-up'] }
            ]
          }
        ]
      },
      {
        title: 'NCDs Screening',
        fields: [
          { key: 'diabetesScreeningStatus', label: 'Dépistage du diabète / Diabetes Screening Status', type: 'select', options: ['Non dépisté / Not screened', 'Normal / Normal', 'Pré-diabète / Pre-diabetes', 'Diabète suspecté - Référé / Suspected Diabetes - Referred', 'Diabétique connu / Known Diabetic'] },
          { key: 'cvdScreeningStatus', label: 'Risque cardiovasculaire / Cardiovascular Risk Status', type: 'select', options: ['Non dépisté / Not screened', 'Risque faible / Low Risk', 'Risque modéré / Moderate Risk', 'Risque élevé / High Risk', 'Risque très élevé / Very High Risk'] },
          { key: 'breastCancerScreeningStatus', label: 'Dépistage du cancer du sein (CBE) / Breast Cancer CBE Status', type: 'select', options: ['Non dépisté / Not screened', 'Examen normal / Normal examination', 'CBE anormal - Référée / Abnormal CBE - Referred'] },
          { key: 'cervicalCancerScreeningStatus', label: 'Dépistage du cancer du col de l\'utérus / Cervical Cancer Screening Status', type: 'select', options: ['Non dépisté / non éligible / Not screened / Not eligible', 'IVA Négatif / VIA Negative', 'IVA Positif - Traité / VIA Positive - Treated', 'IVA Positif - Référée / VIA Positive - Referred', 'Cancer suspecté - Référée / Suspected cancer - Referred'] }
        ]
      },
      {
        title: 'Outcome',
        fields: [
          { key: 'outcome', label: 'Issue clinique / Outcome', type: 'select', options: ['Continuer les soins / Continue care', 'Transfert sortant / Transfer out', 'Perdu de vue / Lost to follow-up', 'Décédé / Died', 'Arrêt de traitement / Stopped treatment'] },
          { key: 'nextAppointmentType', label: 'Type de prochain rendez-vous / Next Appointment Type', type: 'select', options: ['Suivi clinique / Clinical follow-up', 'Renouvellement pharmacie / Pharmacy Refill', 'Examens de laboratoire / Laboratory Exams', 'Séance EAC / EAC Session'] },
          { key: 'nextAppointmentDate', label: 'RDV / Date du prochain rendez-vous / Date of Next Appointment', type: 'date' },
          { key: 'addAnotherAppointment', label: 'Programmer un autre rendez-vous? / Schedule another appointment?', type: 'select', options: ['Non / No', 'Oui / Yes'] },
          { 
            key: 'nextAppointmentType2', 
            label: 'Type de rendez-vous 2 / Next Appointment Type 2', 
            type: 'select', 
            options: ['Suivi clinique / Clinical follow-up', 'Renouvellement pharmacie / Pharmacy Refill', 'Examens de laboratoire / Laboratory Exams', 'Séance EAC / EAC Session'],
            condition: (data) => data.addAnotherAppointment === 'Oui' || data.addAnotherAppointment === 'Yes'
          },
          { 
            key: 'nextAppointmentDate2', 
            label: 'RDV / Date du rendez-vous 2 / Date of Appointment 2', 
            type: 'date',
            condition: (data) => data.addAnotherAppointment === 'Oui' || data.addAnotherAppointment === 'Yes'
          },
          { 
            key: 'addAnotherAppointment2', 
            label: 'Programmer un autre rendez-vous? / Schedule another appointment?', 
            type: 'select', 
            options: ['Non / No', 'Oui / Yes'],
            condition: (data) => data.addAnotherAppointment === 'Oui' || data.addAnotherAppointment === 'Yes'
          },
          { 
            key: 'nextAppointmentType3', 
            label: 'Type de rendez-vous 3 / Next Appointment Type 3', 
            type: 'select', 
            options: ['Suivi clinique / Clinical follow-up', 'Renouvellement pharmacie / Pharmacy Refill', 'Examens de laboratoire / Laboratory Exams', 'Séance EAC / EAC Session'],
            condition: (data) => (data.addAnotherAppointment === 'Oui' || data.addAnotherAppointment === 'Yes') && (data.addAnotherAppointment2 === 'Oui' || data.addAnotherAppointment2 === 'Yes')
          },
          { 
            key: 'nextAppointmentDate3', 
            label: 'RDV / Date du rendez-vous 3 / Date of Appointment 3', 
            type: 'date',
            condition: (data) => (data.addAnotherAppointment === 'Oui' || data.addAnotherAppointment === 'Yes') && (data.addAnotherAppointment2 === 'Oui' || data.addAnotherAppointment2 === 'Yes')
          },
          { key: 'outcomeNotes', label: 'Notes d\'issue clinique / Outcome Notes', type: 'textarea' }
        ]
      }
    ]
  },
  'hiv-cbs': {
    id: 'hiv-cbs',
    title: 'Surveillance Axée sur les Cas / HIV Case-Based Surveillance',
    subtitle: 'Registre de surveillance axée sur les cas (SCS) pour les détails démographiques, l\'index case, la résidence, les partenaires et les risques. / CBS register for demographic, index case, residence, partner, and risk details.',
    summaryFields: ['indexCaseType', 'populationCategory', 'currentResidenceType'],
    tabs: [
      {
        title: 'CBS Record',
        fields: [
          { key: 'reportingStaff', label: 'Personnel déclarant / Reporting Staff' },
          { key: 'indexCaseType', label: 'Type de cas index / Index Case Type', type: 'select', options: ['Nouvellement diagnostiqué / Newly diagnosed', 'Positif connu / Known positive', 'Notification du partenaire / Partner notification', 'Autre / Other'] },
          { key: 'populationCategory', label: 'Catégorie de population / Population Category', type: 'select', options: ['Population générale / General population', 'Population clé / Key population', 'Adolescent / Adolescent', 'Femme enceinte / Pregnant woman', 'Autre / Other'] },
          { key: 'currentResidence', label: 'Résidence actuelle / Current Residence' },
          { key: 'currentResidenceType', label: 'Type de résidence / Current Residence Type', type: 'select', options: ['Résidentiel / Residential', 'Correctionnel / Correctional', 'Temporaire / Temporary', 'Sans abri / Homeless', 'Refuge / Shelter'] },
          { key: 'partnersLast12Months', label: 'Partenaires sexuels (12 derniers mois) / Partners Last 12 Months', type: 'number' },
          { key: 'partnersLast3Months', label: 'Partenaires sexuels (3 derniers mois) / Partners Last 3 Months', type: 'number' },
          { key: 'notes', label: 'Notes SCS / CBS Notes', type: 'textarea' }
        ],
        tables: [
          {
            key: 'riskFactors',
            title: 'Facteurs de risque / Risk Factors',
            columns: [
              { key: 'factor', label: 'Facteur de risque / Risk Factor' },
              { key: 'present', label: 'Présent / Present', type: 'select', options: ['Non / No', 'Oui / Yes'] },
              { key: 'notes', label: 'Notes / Notes' }
            ]
          }
        ]
      }
    ]
  },
  'prep-management': {
    id: 'prep-management',
    title: 'Prophylaxie Pré-Exposition / PrEP Management',
    subtitle: 'Registre de suivi de la PrEP : éligibilité, initiation, suivi et arrêt du traitement. / PrEP eligibility, initiation, follow-up, and discontinuation.',
    summaryFields: ['eligibilityCategory', 'status', 'nextAppointmentDate'],
    tabs: [
      {
        title: 'PrEP Details',
        fields: [
          { key: 'eligibilityCategory', label: 'Catégorie d\'éligibilité / Eligibility Category', type: 'select', options: ['Couple discordant / Discordant couple', 'Population clé / Key population', 'IST récente / Recent STI', 'Partenaires multiples / Multiple partners', 'Autre / Other'] },
          { key: 'riskCategory', label: 'Catégorie de risque / Risk Category' },
          { key: 'startDate', label: 'Date de début / Start Date', type: 'date' },
          { key: 'regimen', label: 'Schéma thérapeutique de PrEP / PrEP Regimen', type: 'select', options: ART_REGIMEN_OPTIONS },
          { key: 'status', label: 'Statut / Status', type: 'select', options: ['Actif / Active', 'Arrêté / Stopped', 'Transféré / Transferred', 'Perdu de vue / Lost to follow-up'] },
          { key: 'nextAppointmentDate', label: 'Prochain rendez-vous / Next Appointment', type: 'date' },
          { key: 'stopDate', label: 'Date d\'arrêt / Stop Date', type: 'date' },
          { key: 'stopReason', label: 'Motif d\'arrêt / Reason for Stop' },
          { key: 'notes', label: 'Notes cliniques / Notes', type: 'textarea' }
        ]
      }
    ]
  },
  'pep-management': {
    id: 'pep-management',
    title: 'Prophylaxie Post-Exposition / PEP Management',
    subtitle: 'Registre de gestion des expositions accidentelles ou sexuelles et de suivi de la PPE. / PEP exposure, initiation, follow-up testing, and completion.',
    summaryFields: ['exposureType', 'status', 'nextAppointmentDate'],
    tabs: [
      {
        title: 'PEP Details',
        fields: [
          { key: 'exposureType', label: 'Type d\'exposition / Exposure Type', type: 'select', options: ['Professionnelle / Occupational', 'Agression sexuelle / Sexual assault', 'Rupture de préservatif / Condom break', 'Exposition aux aiguilles / Needle exposure', 'Autre / Other'] },
          { key: 'exposureDateTime', label: 'Date et heure d\'exposition / Exposure Date & Time', type: 'datetime-local' },
          { key: 'startDate', label: 'Date de début de la PPE / PEP Start Date', type: 'date' },
          { key: 'regimen', label: 'Schéma de la PPE / PEP Regimen', type: 'select', options: ART_REGIMEN_OPTIONS },
          { key: 'baselineHivResult', label: 'Résultat VIH initial / Baseline HIV Result', type: 'select', options: ['Négatif / Negative', 'Positif / Positive', 'Indéterminé / Indeterminate', 'En attente / Pending'] },
          { key: 'status', label: 'Statut / Status', type: 'select', options: ['Actif / Active', 'Terminé / Completed', 'Arrêté / Stopped', 'Perdu de vue / Lost to follow-up'] },
          { key: 'nextAppointmentDate', label: 'Prochain rendez-vous / Next Appointment', type: 'date' },
          { key: 'completionDate', label: 'Date de fin / Completion Date', type: 'date' },
          { key: 'notes', label: 'Notes cliniques / Notes', type: 'textarea' }
        ],
        tables: [
          {
            key: 'followupTesting',
            title: 'Tests de suivi / Follow-up Testing',
            columns: [
              { key: 'testDate', label: 'Date de test / Test Date', type: 'date' },
              { key: 'testType', label: 'Type de test / Test Type' },
              { key: 'result', label: 'Résultat / Result', type: 'select', options: ['Négatif / Negative', 'Positif / Positive', 'Indéterminé / Indeterminate', 'En attente / Pending'] }
            ]
          }
        ]
      }
    ]
  },
  'kpop-management': {
    id: 'kpop-management',
    title: 'Populations Clés / Key Populations (KPOP) Management',
    subtitle: 'Registre de suivi des clients issus des populations clés (KP) et offre de prévention. / Key population client register and follow-up.',
    summaryFields: ['kpopCategory', 'status', 'nextAppointmentDate'],
    tabs: [
      {
        title: 'KPOP Details',
        fields: [
          { key: 'kpopCategory', label: 'Catégorie PC (Population clé) / KPOP Category', type: 'select', options: ['TS (Professionnelle du sexe) / FSW', 'HSH (Hommes rapports même sexe) / MSM', 'UD (Injecteurs de drogues) / PWID', 'Détenu / Prisoner', 'Autre / Other'] },
          { key: 'riskCategory', label: 'Catégorie de risque / Risk Category' },
          { key: 'enrollmentDate', label: 'Date d\'enrôlement / Enrollment Date', type: 'date' },
          { key: 'status', label: 'Statut / Status', type: 'select', options: ['Actif / Active', 'Transféré / Transferred', 'Sorti / Exited', 'Perdu de vue / Lost to follow-up'] },
          { key: 'nextAppointmentDate', label: 'Prochain rendez-vous / Next Appointment', type: 'date' },
          { key: 'notes', label: 'Notes / Notes', type: 'textarea' }
        ],
        tables: [
          {
            key: 'services',
            title: 'Services fournis / Services Provided',
            columns: [
              { key: 'serviceDate', label: 'Date du service / Service Date', type: 'date' },
              { key: 'service', label: 'Service fourni / Service' },
              { key: 'outcome', label: 'Résultat / Outcome' }
            ]
          }
        ]
      }
    ]
  },
  'discordant-couples': {
    id: 'discordant-couples',
    title: 'Couples Sérodiscordants / Discordant Couples Management',
    subtitle: 'Registre de suivi des couples sérodiscordants, éligibilité à la PrEP et offre de préservatifs. / Register and follow-up for discordant couples.',
    summaryFields: ['partnerName', 'partnerHivStatus', 'nextAppointmentDate'],
    tabs: [
      {
        title: 'Couple Details',
        fields: [
          { key: 'partnerName', label: 'Nom du partenaire / Partner Name' },
          { key: 'partnerCode', label: 'Code / ID du partenaire / Partner Code / ID' },
          { key: 'partnerHivStatus', label: 'Statut VIH du partenaire / Partner HIV Status', type: 'select', options: ['Négatif / Negative', 'Positif / Positive', 'Inconnu / Unknown'] },
          { key: 'indexClientRole', label: 'Rôle du client index / Index Client Role', type: 'select', options: ['Partenaire positif / Positive partner', 'Partenaire négatif / Negative partner'] },
          { key: 'prepOffered', label: 'PrEP proposée au partenaire négatif / PrEP Offered to Negative Partner', type: 'select', options: ['Oui / Yes', 'Non / No', 'Non applicable / Not applicable'] },
          { key: 'condomCounselling', label: 'Conseil d\'utilisation de préservatifs / Condom Counselling', type: 'select', options: ['Fait / Done', 'Non fait / Not done'] },
          { key: 'nextAppointmentDate', label: 'Prochain rendez-vous / Next Appointment', type: 'date' },
          { key: 'notes', label: 'Notes / Notes', type: 'textarea' }
        ],
        tables: [
          {
            key: 'partnerTests',
            title: 'Tests VIH du partenaire / Partner HIV Tests',
            columns: [
              { key: 'testDate', label: 'Date de test / Test Date', type: 'date' },
              { key: 'result', label: 'Résultat / Result', type: 'select', options: ['Négatif / Negative', 'Positif / Positive', 'Indéterminé / Indeterminate', 'En attente / Pending'] },
              { key: 'notes', label: 'Notes / Notes' }
            ]
          }
        ]
      }
    ]
  },
  'queue-management': {
    id: 'queue-management',
    title: 'File d\'Attente / Queue Management',
    subtitle: 'Suivi de la file d\'attente de la clinique ARV, point de service et statut. / ARV clinic queue, service point, and visit status.',
    summaryFields: ['servicePoint', 'queueStatus', 'visitReason'],
    tabs: [
      {
        title: 'Queue Details',
        fields: [
          { key: 'servicePoint', label: 'Point de service / Service Point', type: 'select', options: ['Réception / Reception', 'Laboratoire / Lab', 'Pharmacie / Pharmacy', 'Conseil / Counselling'] },
          { key: 'visitReason', label: 'Motif de la visite / Visit Reason' },
          { key: 'queueStatus', label: 'Statut de la file d\'attente / Queue Status', type: 'select', options: ['En attente / Waiting', 'En cours de service / In service', 'Terminé / Completed', 'Annulé / Cancelled'] },
          { key: 'arrivalTime', label: 'Heure d\'arrivée / Arrival Time', type: 'datetime-local' },
          { key: 'completedTime', label: 'Heure de fin / Completed Time', type: 'datetime-local' },
          { key: 'notes', label: 'Notes / Notes', type: 'textarea' }
        ]
      }
    ]
  },
  'family-planning': {
    id: 'family-planning',
    title: 'Planification Familiale / Family Planning',
    subtitle: 'Statut de planification familiale, méthode contraceptive, conseil et suivi. / Family planning status, method, counselling, and follow-up.',
    summaryFields: ['fpStatus', 'method', 'nextAppointmentDate'],
    tabs: [
      {
        title: 'Family Planning',
        fields: [
          { key: 'fpStatus', label: 'Statut de Planification Familiale (PF) / FP Status', type: 'select', options: ['Utilise une méthode / Using method', 'Veut une méthode / Wants method', 'N\'utilise pas / Not using', 'Enceinte / Pregnant', 'Postpartum / Postpartum', 'Non applicable / Not applicable'] },
          { key: 'method', label: 'Méthode contraceptive / Method', type: 'select', options: ['Préservatif (Condom) / Condom', 'Pilules / Pills', 'Injectable / Injectable', 'Implant / Implant', 'DIU (Stérilet) / IUD', 'Méthode permanente / Permanent method', 'MAMA / LAM', 'Aucune / None', 'Autre / Other'] },
          { key: 'counsellingDone', label: 'Conseil PF effectué / Counselling Done', type: 'select', options: ['Oui / Yes', 'Non / No'] },
          { key: 'methodStartDate', label: 'Date de début de la méthode / Method Start Date', type: 'date' },
          { key: 'nextAppointmentDate', label: 'Prochain rendez-vous / Next Appointment', type: 'date' },
          { key: 'notes', label: 'Notes / Notes', type: 'textarea' }
        ]
      }
    ]
  },
  'hiv-enrollment': {
    id: 'hiv-enrollment',
    title: 'Enrôlement VIH / HIV Enrollment',
    subtitle: 'Flux d\'enrôlement groupé pour adultes et pédiatrie. / Grouped Adult and Pediatric HIV Enrollment workflow.',
    tabs: []
  },
  'hiv-followup': {
    id: 'hiv-followup',
    title: 'Suivi VIH / HIV Follow-up',
    subtitle: 'Flux de suivi groupé pour adultes et pédiatrie. / Grouped Adult and Pediatric HIV Follow-up workflow.',
    tabs: []
  }
};

export const workflowItems = Object.values(workflowDefinitions);

export const workspaceCards = [
  { key: 'patient-registration', label: 'Patient Registration', page: 'register' },
  { key: 'hiv-testing', label: 'HIV Testing', page: 'hiv-testing' },
  { key: 'adult-hiv-enrollment', label: 'Adult HIV Enrollment', page: 'adult-hiv-enrollment' },
  { key: 'pediatric-hiv-enrollment', label: 'Pediatric HIV Enrollment', page: 'pediatric-hiv-enrollment' },
  { key: 'exposed-infant-enrollment', label: 'Exposed Infant Follow-up', page: 'exposed-infant-enrollment' },
  { key: 'hiv-cbs', label: 'HIV Case-Based Surveillance', page: 'hiv-cbs' },
  { key: 'hiv-appointment', label: 'HIV Appointment', page: 'appointments' },
  { key: 'vmmc', label: 'VMMC', page: 'vmmc' },
  { key: 'kpop-management', label: 'KPOP Management', page: 'kpop-management' },
  { key: 'discordant-couples', label: 'Discordant Couples Management', page: 'discordant-couples' },
  { key: 'prep-management', label: 'PrEP Management', page: 'prep-management' },
  { key: 'pep-management', label: 'PEP Management', page: 'pep-management' },
  { key: 'queue-management', label: 'Queue Management', page: 'queue-management' },
  { key: 'family-planning', label: 'Family Planning', page: 'family-planning' },
  { key: 'laboratory-management', label: 'Laboratory Management', page: 'lab-management' }
];
