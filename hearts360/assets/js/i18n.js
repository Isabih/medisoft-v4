/* =============================================================================
   i18n.js - EN / FR / RW language layer for the HEARTS360 (NCD) module
   -----------------------------------------------------------------------------
   2026-09-22: rebuilt on the Family Planning module's model (fp/assets/js/
   i18n.js) so both modules switch language the same way:
     - the EN | FR | RW switch in the topbar (#lang-switch), next to the user;
     - Settings -> Languages -> "UI language (default)" stays in step with it;
     - the choice persists in localStorage ('medisoft.lang', shared with the
       earlier EN/FR version, so a saved French choice is kept).

   How it works
     - Exact-match replacement of text nodes (and placeholder / title / aria-
       label attributes), after trim(). The ORIGINAL English of every node is
       remembered, so switching back to English is lossless and translating
       always starts from English.
     - A few PATTERNS cover text with numbers or dates in it ("Showing 1-8 of
       38 patients", "Tuesday, September 22, 2026", "15 lost to follow-up").
     - Screens that render later (worklist rows, modals, reports) are
       translated as they appear, through a guarded MutationObserver.

   Extending: add a row [english, french, kinyarwanda] to NCD_I18N. Match the
   EXACT visible English (case and punctuation). null in a column = keep English.

   NOTE: Kinyarwanda strings are best-effort drafts - have a native-speaking
   health worker review them before production use. Clinical abbreviations
   (BP, BS, HbA1c, ICD-11, CVD) stay as they are in every language.
   ============================================================================= */

(function () {
  'use strict';

  var NCD_I18N = [
    /* ---- topbar / sidebar ---- */
    ['NCD Module', 'Module MNT', "Serivisi y'indwara zitandura"],
    ['NCD Module --', 'Module MNT --', "Serivisi y'indwara zitandura --"],
    ['Menu', 'Menu', 'Ibikubiyemo'],
    ['MENU', 'MENU', 'IBIKUBIYEMO'],
    ['Logout', 'Déconnexion', 'Sohoka'],
    ['Home', 'Accueil', 'Ahabanza'],
    ['Applications', 'Applications', 'Porogaramu'],
    ['Medisoft home', "Accueil Medisoft", 'Ahabanza muri Medisoft'],
    ['Medisoft applications', 'Applications Medisoft', 'Porogaramu za Medisoft'],
    ['Loading...', 'Chargement...', 'Birimo gufunguka...'],
    ['Loading…', 'Chargement…', 'Birimo gufunguka…'],
    ['System Admin', 'Administrateur système', "Umuyobozi w'ikoranabuhanga"],
    ['Dashboard', 'Tableau de bord', 'Imbonerahamwe'],
    ['Worklist', 'Liste de travail', "Urutonde rw'akazi"],
    ['Patients', 'Patients', 'Abarwayi'],
    ['Screenings', 'Dépistages', 'Ibipimo byo gusuzuma'],
    ['Calendar', 'Calendrier', 'Kalendari'],
    ['Follow-up', 'Suivi', 'Gukurikirana'],
    ['Appointment Report', 'Rapport des rendez-vous', "Raporo ya gahunda"],
    ['Daily Activity Report', "Rapport d'activité journalier", "Raporo y'ibikorwa bya buri munsi"],
    ['Reports', 'Rapports', 'Raporo'],
    ['Stock Visibility', 'Visibilité du stock', "Uko ububiko buhagaze"],
    ['Settings', 'Paramètres', 'Igenamiterere'],

    /* ---- page titles ---- */
    ['NCD Worklist', 'Liste de travail MNT', "Urutonde rw'akazi (indwara zitandura)"],
    ["Today's patient queue and follow-up cohorts", "File d'attente du jour et cohortes de suivi", "Abarwayi b'uyu munsi n'abakurikiranwa"],
    ['NCD Screening', 'Dépistage MNT', "Gusuzuma indwara zitandura"],
    ['Hypertension · this facility', 'Hypertension · cet établissement', "Umuvuduko ukabije w'amaraso · iri vuriro"],
    ['Appointments overview - all visit types', 'Aperçu des rendez-vous - tous types de visite', "Incamake ya gahunda - ubwoko bwose bw'uruzinduko"],
    ['Appointments overview · all visit types', 'Aperçu des rendez-vous · tous types de visite', "Incamake ya gahunda · ubwoko bwose bw'uruzinduko"],
    ['Configure facility, schedule, clinical protocols, formulary and system options',
     "Configurer l'établissement, l'horaire, les protocoles cliniques, le formulaire et les options système",
     "Tunganya ivuriro, gahunda y'akazi, amabwiriza y'ubuvuzi, imiti n'igenamiterere"],

    /* ---- conditions ---- */
    ['Hypertension', 'Hypertension', "Umuvuduko ukabije w'amaraso"],
    ['Diabetes', 'Diabète', 'Diyabete'],
    ['Diabetes (T2DM)', 'Diabète (T2DM)', 'Diyabete (T2DM)'],
    ['Diabetes Type 2', 'Diabète de type 2', "Diyabete y'ubwoko bwa 2"],
    ['Diabetes Type I', 'Diabète de type I', "Diyabete y'ubwoko bwa I"],
    ['Diabetes Type II', 'Diabète de type II', "Diyabete y'ubwoko bwa II"],
    ['Asthma', 'Asthme', 'Asima'],
    ['Asthma / COPD', 'Asthme / BPCO', 'Asima / COPD'],
    ['Asthma/COPD', 'Asthme/BPCO', 'Asima/COPD'],
    ['Heart Failure', 'Insuffisance cardiaque', "Kunanirwa k'umutima"],
    ['Chronic kidney disease', 'Maladie rénale chronique', "Indwara idakira y'impyiko"],
    ['Chronic Kidney Disease', 'Maladie rénale chronique', "Indwara idakira y'impyiko"],
    ['Hypertension + Diabetes', 'Hypertension + Diabète', "Umuvuduko w'amaraso + Diyabete"],
    ['Hypertension & diabetes', 'Hypertension & diabète', "Umuvuduko w'amaraso na diyabete"],
    ['Cancer', 'Cancer', 'Kanseri'],
    ['All patients', 'Tous les patients', 'Abarwayi bose'],
    ['All today', "Tous aujourd'hui", 'Bose uyu munsi'],

    /* ---- worklist cards, tabs and table ---- */
    ['Total coming today', "Total prévu aujourd'hui", 'Abategerejwe uyu munsi'],
    ['Already arrived', 'Déjà arrivés', 'Abamaze kuhagera'],
    ['Got lab results', 'Résultats de labo reçus', "Babonye ibisubizo bya laboratwari"],
    ['Got results', 'Résultats reçus', 'Babonye ibisubizo'],
    ['Received in lab', 'Reçus au laboratoire', 'Bakiriwe muri laboratwari'],
    ['Visits completed', 'Visites terminées', 'Insura zarangiye'],
    ["Today's appointments", "Rendez-vous d'aujourd'hui", "Gahunda z'uyu munsi"],
    ['New Clients', 'Nouveaux clients', 'Abakiriya bashya'],
    ['Raised BP - awaiting confirmation', 'TA élevée - en attente de confirmation', 'BP yazamutse - itegereje kwemezwa'],
    ['Raised BS - awaiting confirmation', 'Glycémie élevée - en attente de confirmation', 'BS yazamutse - itegereje kwemezwa'],
    ['Raised BP — awaiting confirmation', 'TA élevée — en attente de confirmation', 'BP yazamutse — itegereje kwemezwa'],
    ['Controlled', 'Contrôlés', 'Bigenzurwa'],
    ['Uncontrolled', 'Non contrôlés', 'Bitagenzurwa'],
    ['Missed visits', 'Visites manquées', 'Insura zasibwe'],
    ['Missed appointment', 'Rendez-vous manqué', 'Gahunda yasibwe'],
    ['Missed appointments', 'Rendez-vous manqués', 'Gahunda zasibwe'],
    ['Lost to follow-up', 'Perdus de vue', 'Abataye gahunda'],
    ['Transferred', 'Transférés', 'Abimuwe'],
    ['Deceased', 'Décédés', 'Abitabye Imana'],
    ['Auto-flagged patients', 'Patients signalés automatiquement', 'Abarwayi bagaragajwe na sisitemu'],
    ['Worklist', 'Liste de travail', "Urutonde rw'akazi"],
    ['Search any date by name, phone, NID, or patient ID', "Rechercher à toute date par nom, téléphone, NID ou ID patient", "Shakisha ku izina, telefoni, indangamuntu cyangwa nomero y'umurwayi"],
    ['Search by name, phone, NID, or patient ID…', 'Rechercher par nom, téléphone, NID ou ID patient…', "Shakisha ku izina, telefoni, indangamuntu cyangwa nomero y'umurwayi…"],
    ['DATE', 'DATE', 'ITARIKI'],
    ['Date', 'Date', 'Itariki'],
    ['Today', "Aujourd'hui", 'Uyu munsi'],
    ['TODAY', "AUJOURD'HUI", 'UYU MUNSI'],
    ['Yesterday', 'Hier', 'Ejo hashize'],
    ['Status: All', 'Statut : Tous', 'Imiterere: Byose'],
    ['Status: All ▾', 'Statut : Tous ▾', 'Imiterere: Byose ▾'],
    ['Patient', 'Patient', 'Umurwayi'],
    ['Arrival time', "Heure d'arrivée", 'Igihe yahageze'],
    ['Phone', 'Téléphone', 'Telefoni'],
    ['Condition', 'Pathologie', 'Indwara'],
    ['Last BP / BS', 'Dernière TA / Glycémie', 'BP / BS iheruka'],
    ['Last BP', 'Dernière TA', 'BP iheruka'],
    ['Last BS', 'Dernière glycémie', 'BS iheruka'],
    ['Status', 'Statut', 'Imiterere'],
    ['Action', 'Action', 'Igikorwa'],
    ['Not yet arrived', 'Pas encore arrivé', 'Ntarahagera'],
    ['Booked', 'Programmé', 'Yateganyijwe'],
    ['Check In', 'Enregistrer l’arrivée', 'Andika ko yahageze'],
    ['Waiting', 'En attente', 'Ategereje'],
    ['Completed', 'Terminé', 'Byarangiye'],
    ['Rescheduled', 'Reprogrammé', 'Byimuriwe indi tariki'],
    ['Same count as Follow-up issue tab - Open follow-up list', "Même nombre que l'onglet Suivi - Ouvrir la liste de suivi", "Umubare umwe n'uri mu gice cyo gukurikirana - Fungura urutonde"],
    ['Sex / Age', 'Sexe / Âge', 'Igitsina / Imyaka'],
    ['Sex', 'Sexe', 'Igitsina'],
    ['Age', 'Âge', 'Imyaka'],
    ['Male', 'Homme', 'Gabo'],
    ['Female', 'Femme', 'Gore'],
    ['Diagnosis', 'Diagnostic', 'Isuzuma'],
    ['Historic', 'Historique', 'Amateka'],
    ['All previous visits in every service: vitals, complaints, diagnoses, lab results, medicines, acts, consumables and transfers.', 'Toutes les visites précédentes : signes vitaux, plaintes, diagnostics, résultats de laboratoire, médicaments, actes et transferts.', 'Ingendo zose zabanje: ibipimo, ibibazo, isuzuma, ibisubizo bya laboratwari, imiti, ibikorwa n\'iyoherezwa.'],
    ['No earlier visit recorded for this patient.', 'Aucune visite antérieure enregistrée pour ce patient.', 'Nta rugendo rwabanje rwanditswe kuri uyu murwayi.'],
    ['Last visit', 'Dernière visite', 'Uruzinduko ruheruka'],
    ['Next visit', 'Prochaine visite', 'Uruzinduko rutaha'],
    ['Next appointment', 'Prochain rendez-vous', 'Gahunda itaha'],
    ['Visit type', 'Type de visite', "Ubwoko bw'uruzinduko"],
    ['Selected date', 'Date choisie', 'Itariki yatoranyijwe'],
    ['Last seen', 'Vu pour la dernière fois', 'Aheruka kuboneka'],
    ['No visit recorded', 'Aucune visite enregistrée', 'Nta ruzinduko rwanditswe'],
    ['Lab results ready', 'Résultats de labo prêts', 'Ibisubizo bya laboratwari byabonetse'],
    ['Enroll Patient', 'Inscrire le patient', 'Andika umurwayi'],

    /* ---- common buttons ---- */
    ['Save', 'Enregistrer', 'Bika'],
    ['Save draft', 'Enregistrer le brouillon', 'Bika agateganyo'],
    ['Save note', 'Enregistrer la note', 'Bika inyandiko'],
    ['Cancel', 'Annuler', 'Kureka'],
    ['Close', 'Fermer', 'Funga'],
    ['Clear', 'Effacer', 'Siba'],
    ['Refresh', 'Actualiser', 'Vugurura'],
    ['Add', 'Ajouter', 'Ongeraho'],
    ['Add Patient', 'Ajouter un patient', 'Ongeraho umurwayi'],
    ['New Screening', 'Nouveau dépistage', 'Isuzuma rishya'],
    ['View', 'Voir', 'Reba'],
    ['Export Excel', 'Exporter Excel', 'Kuramo muri Excel'],
    ['Export CSV', 'Exporter CSV', 'Kuramo muri CSV'],
    ['Submit to HMIS', 'Soumettre au HMIS', 'Ohereza muri HMIS'],
    ['Send SMS', 'Envoyer un SMS', 'Ohereza SMS'],
    ['Close encounter', 'Clôturer la consultation', 'Soza isuzuma'],
    ['Load', 'Charger', 'Fungura'],
    ['Schedule', 'Programmer', 'Teganya'],
    ['Day', 'Jour', 'Umunsi'],
    ['Week', 'Semaine', 'Icyumweru'],
    ['Month', 'Mois', 'Ukwezi'],
    ['This week', 'Cette semaine', 'Iki cyumweru'],
    ['This Week', 'Cette semaine', 'Iki cyumweru'],
    ['This Month', 'Ce mois', 'Uku kwezi'],
    ['All', 'Tous', 'Byose'],
    ['Yes', 'Oui', 'Yego'],
    ['Done', 'Fait', 'Byakozwe'],
    ['Ready', 'Prêt', 'Biteguye'],

    /* ---- patient record ---- */
    ['Overview', 'Aperçu', 'Incamake'],
    ['Latest vitals', 'Derniers signes vitaux', 'Ibipimo biheruka'],
    ['Vitals', 'Signes vitaux', 'Ibipimo'],
    ['Vitals & Trends', 'Signes vitaux & tendances', "Ibipimo n'uko bihinduka"],
    ['Active diagnosis', 'Diagnostic actif', 'Isuzuma ririho'],
    ['Current treatment', 'Traitement actuel', 'Imiti afata ubu'],
    ['Care plan', 'Plan de soins', "Gahunda y'ubuvuzi"],
    ['Next action', 'Prochaine action', 'Igikorwa gikurikira'],
    ['Follow-up history', 'Historique du suivi', "Amateka y'ikurikiranwa"],
    ['Previous prescriptions', 'Prescriptions précédentes', 'Imiti yandikiwe mbere'],
    ['Patient History (HIE)', 'Historique du patient (HIE)', "Amateka y'umurwayi (HIE)"],
    ['Recent lab results', 'Résultats de labo récents', 'Ibisubizo bya laboratwari biheruka'],
    ['Complaints', 'Plaintes', 'Ibyo arwaye'],
    ['Medication', 'Médicament', 'Umuti'],
    ['Blood pressure', 'Tension artérielle', "Umuvuduko w'amaraso"],
    ['Blood sugar', 'Glycémie', "Isukari mu maraso"],
    ['Systolic', 'Systolique', 'Systolique'],
    ['Diastolic', 'Diastolique', 'Diastolique'],
    ['Pulse', 'Pouls', 'Umutima utera'],
    ['Result', 'Résultat', 'Igisubizo'],
    ['Test', 'Examen', 'Ikizamini'],
    ['Priority', 'Priorité', 'Ibyihutirwa'],
    ['Note', 'Note', 'Icyitonderwa'],
    ['Normal', 'Normal', 'Bisanzwe'],
    ['High', 'Élevé', 'Biri hejuru'],
    ['Low', 'Bas', 'Biri hasi'],
    ['Critical', 'Critique', 'Birakomeye'],

    /* ---- dashboard / reports / stock ---- */
    ['BP controlled', 'TA contrôlée', 'BP igenzurwa'],
    ['Protocol adherence', 'Respect du protocole', "Kubahiriza amabwiriza"],
    ['Treatment cascade', 'Cascade de traitement', "Urwego rw'ubuvuzi"],
    ['Needs attention', 'À surveiller', 'Bikeneye kwitabwaho'],
    ['Drug stock', 'Stock de médicaments', "Ububiko bw'imiti"],
    ['Last 6 months', '6 derniers mois', 'Amezi 6 ashize'],
    ['Last 12 months', '12 derniers mois', 'Amezi 12 ashize'],
    ['Overdue appointments', 'Rendez-vous en retard', 'Gahunda zarengeje igihe'],
    ['Active in care', 'Suivis activement', 'Bari mu buvuzi'],
    ['Dropped out', 'Abandons', 'Abavuye muri gahunda'],
    ['Registered', 'Inscrits', 'Banditswe'],
    ['Total screened', 'Total dépistés', 'Abasuzumwe bose'],
    ['Screened today', "Dépistés aujourd'hui", 'Abasuzumwe uyu munsi'],
    ['Awaiting confirmation', 'En attente de confirmation', 'Bitegereje kwemezwa'],
    ['Confirmed cases', 'Cas confirmés', 'Abemejwe'],
    ['Referred', 'Référés', 'Aboherejwe ahandi'],
    ['Total cases', 'Total des cas', 'Abarwayi bose'],
    ['New cases', 'Nouveaux cas', 'Abarwayi bashya'],
    ['Old cases', 'Anciens cas', 'Abarwayi basanzwe'],
    ['New Cases', 'Nouveaux cas', 'Abarwayi bashya'],
    ['Old Cases', 'Anciens cas', 'Abarwayi basanzwe'],
    ['Indicators', 'Indicateurs', 'Ibipimo'],
    ['Item', 'Article', 'Igikoresho'],
    ['Coverage', 'Couverture', 'Igihe bizamara'],
    ['Inventory register', "Registre d'inventaire", "Igitabo cy'ububiko"],
    ['Healthy', 'Suffisant', 'Bihagije'],
    ['Replenish soon', 'À réapprovisionner bientôt', 'Byongere vuba'],
    ['Critical / out', 'Critique / rupture', 'Birakomeye / byashize'],
    ['Expiring', 'Expire bientôt', 'Bigiye kurangira igihe'],
    ['Follow-up registry', 'Registre de suivi', "Igitabo cy'ikurikiranwa"],
    ['Served clients', 'Clients servis', 'Abakiriya bakiriwe'],
    ['Scheduled', 'Programmés', 'Byateganyijwe'],

    /* ---- settings ---- */
    ['Working schedule', 'Horaire de travail', "Gahunda y'akazi"],
    ['Medications formulary', 'Formulaire des médicaments', "Urutonde rw'imiti"],
    ['Lab tests catalog', 'Catalogue des examens', "Urutonde rw'ibizamini"],
    ['Care protocols', 'Protocoles de soins', "Amabwiriza y'ubuvuzi"],
    ['Community health workers', 'Agents de santé communautaires', "Abajyanama b'ubuzima"],
    ['Languages', 'Langues', 'Indimi'],
    ['UI language and patient-facing communications.', "Langue de l'interface et des communications aux patients.", "Ururimi rwa sisitemu n'urwo abarwayi bandikirwamo."],
    ['UI language (default)', "Langue de l'interface (par défaut)", 'Ururimi rwa sisitemu (rusanzwe)'],
    ['Patient SMS language', 'Langue des SMS aux patients', "Ururimi rwa SMS z'abarwayi"],
    ['English', 'Anglais', 'Icyongereza'],
    ['French / Français', 'Français', 'Igifaransa'],
    ['French / Fran-ais', 'Français', 'Igifaransa'],
    ['Kinyarwanda', 'Kinyarwanda', 'Ikinyarwanda'],

    /* ---- days / months (short) ---- */
    ['Mon', 'Lun', 'Mbe'], ['Tue', 'Mar', 'Kab'], ['Wed', 'Mer', 'Gat'], ['Thu', 'Jeu', 'Kan'],
    ['Fri', 'Ven', 'Gnu'], ['Sat', 'Sam', 'Gdt'], ['Sun', 'Dim', 'Cyu']
  ];

  /* ---- dates and numbers inside text ---- */
  var DAYS = { en: ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
               fr: ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'],
               rw: ['Ku Cyumweru', 'Ku wa Mbere', 'Ku wa Kabiri', 'Ku wa Gatatu', 'Ku wa Kane', 'Ku wa Gatanu', 'Ku wa Gatandatu'] };
  var MONTHS = { en: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
                 fr: ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'],
                 rw: ['Mutarama', 'Gashyantare', 'Werurwe', 'Mata', 'Gicurasi', 'Kamena', 'Nyakanga', 'Kanama', 'Nzeri', 'Ukwakira', 'Ugushyingo', 'Ukuboza'] };
  var SHORT_M = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  function monthIdx(m) {
    var i = MONTHS.en.indexOf(m); if (i >= 0) return i;
    return SHORT_M.indexOf(m.slice(0, 3));
  }

  var PATTERNS = [
    /* Tuesday, September 22, 2026 */
    [/^(Sunday|Monday|Tuesday|Wednesday|Thursday|Friday|Saturday), (January|February|March|April|May|June|July|August|September|October|November|December) (\d{1,2}), (\d{4})$/,
     function (m, L) { var d = DAYS.en.indexOf(m[1]), mo = MONTHS.en.indexOf(m[2]);
       return L === 'fr' ? DAYS.fr[d] + ' ' + m[3] + ' ' + MONTHS.fr[mo] + ' ' + m[4]
                         : DAYS.rw[d] + ', ' + m[3] + ' ' + MONTHS.rw[mo] + ' ' + m[4]; }],
    /* 22 Sept 2026 / 22 Sep 2026 / 22 September 2026 */
    [/^(\d{1,2}) (Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sept?|Oct|Nov|Dec|January|February|March|April|June|July|August|September|October|November|December) (\d{4})$/,
     function (m, L) { var mo = monthIdx(m[2]); return m[1] + ' ' + MONTHS[L][mo] + ' ' + m[3]; }],
    /* September 2026 */
    [/^(January|February|March|April|May|June|July|August|September|October|November|December) (\d{4})$/,
     function (m, L) { return MONTHS[L][MONTHS.en.indexOf(m[1])] + ' ' + m[2]; }],
    /* Showing 1–1 of 1 patients (also with "-") */
    [/^Showing (\d+)\s*[–-]\s*(\d+) of ([\d,]+) patients(.*)$/,
     function (m, L) { return L === 'fr' ? 'Affichage ' + m[1] + '–' + m[2] + ' sur ' + m[3] + ' patients' + m[4]
                                         : 'Herekanywe ' + m[1] + '–' + m[2] + ' kuri ' + m[3] + ' barwayi' + m[4]; }],
    [/^Showing ([\d,]+) of ([\d,]+) patients(.*)$/,
     function (m, L) { return L === 'fr' ? 'Affichage de ' + m[1] + ' sur ' + m[2] + ' patients' + m[3]
                                         : 'Herekanywe ' + m[1] + ' kuri ' + m[2] + ' barwayi' + m[3]; }],
    [/^of (\d+) with lab orders$/,
     function (m, L) { return L === 'fr' ? 'sur ' + m[1] + ' avec demandes de labo' : 'kuri ' + m[1] + ' bafite ibizamini byasabwe'; }],
    [/^(\d+) lost to follow-up$/,
     function (m, L) { return L === 'fr' ? m[1] + ' perdu(s) de vue' : m[1] + ' bataye gahunda'; }],
    [/^(\d+) missed appointments?$/,
     function (m, L) { return L === 'fr' ? m[1] + ' rendez-vous manqué(s)' : m[1] + ' basibye gahunda'; }],
    [/^(\d+) uncontrolled cases?$/,
     function (m, L) { return L === 'fr' ? m[1] + ' cas non contrôlé(s)' : m[1] + ' batagenzurwa'; }]
  ];

  var LANGS = ['en', 'fr', 'rw'];
  var COL = { en: 0, fr: 1, rw: 2 };
  var lookup = {};
  NCD_I18N.forEach(function (row, i) {
    if (!Array.isArray(row)) { if (window.console) console.warn('[ncd-i18n] skipping malformed row ' + i); return; }
    if (!(row[0] in lookup)) lookup[row[0]] = i;
  });

  var current = 'en';
  try { current = localStorage.getItem('medisoft.lang') || 'en'; } catch (e) {}
  if (LANGS.indexOf(current) < 0) current = 'en';

  function translate(en) {
    if (current === 'en') return en;
    var trimmed = en.trim();
    if (!trimmed) return en;
    var idx = lookup[trimmed], out = null;
    if (idx != null) {
      out = NCD_I18N[idx][COL[current]];
    } else {
      for (var p = 0; p < PATTERNS.length; p++) {
        var m = trimmed.match(PATTERNS[p][0]);
        if (m) { out = PATTERNS[p][1](m, current); break; }
      }
    }
    return out == null ? en : en.replace(trimmed, out);
  }

  /* Original English per text node; `shown` is what we last put there, so a
     node the app re-rendered with new English is recognised and re-captured. */
  var orig = new WeakMap(), shown = new WeakMap();
  function doText(n) {
    var v = n.nodeValue;
    if (!orig.has(n) || shown.get(n) !== v) orig.set(n, v);
    var t = translate(orig.get(n));
    shown.set(n, t);
    if (t !== v) n.nodeValue = t;
  }
  var ATTRS = ['placeholder', 'title', 'aria-label'];
  function doAttrs(el) {
    ATTRS.forEach(function (a) {
      if (!el.hasAttribute(a)) return;
      var key = 'data-i18n-' + a, v = el.getAttribute(a);
      if (!el.hasAttribute(key) || el.getAttribute(key + '-shown') !== v) el.setAttribute(key, v);
      var t = translate(el.getAttribute(key));
      el.setAttribute(key + '-shown', t);
      if (t !== v) el.setAttribute(a, t);
    });
  }

  function walk(root) {
    var tw = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
      acceptNode: function (n) {
        var p = n.parentElement;
        if (!p || !n.nodeValue || !n.nodeValue.trim()) return NodeFilter.FILTER_REJECT;
        if (p.closest('script, style, textarea, code, [data-no-i18n]')) return NodeFilter.FILTER_REJECT;
        return NodeFilter.FILTER_ACCEPT;
      }
    });
    var nodes = [];
    while (tw.nextNode()) nodes.push(tw.currentNode);
    nodes.forEach(doText);
    (root.querySelectorAll ? root : document).querySelectorAll('[placeholder],[title],[aria-label]').forEach(function (el) {
      if (!el.closest('#lang-switch')) doAttrs(el);
    });
  }

  var applying = false;
  function applyLanguage() {
    applying = true;
    try {
      document.documentElement.setAttribute('lang', current);
      walk(document.body);
      document.querySelectorAll('#lang-switch button').forEach(function (b) {
        var on = b.getAttribute('data-lang') === current;
        b.classList.toggle('active', on);
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
      });
      var sel = document.getElementById('ui-language');
      if (sel && sel.value !== current && sel.querySelector('option[value="' + current + '"]')) sel.value = current;
    } finally {
      window.setTimeout(function () { applying = false; }, 0);
    }
  }

  function setLanguage(lang) {
    if (LANGS.indexOf(lang) < 0) return;
    current = lang;
    try { localStorage.setItem('medisoft.lang', lang); } catch (e) {}
    applyLanguage();
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('#lang-switch button').forEach(function (b) {
      b.addEventListener('click', function () { setLanguage(b.getAttribute('data-lang')); });
    });
    var sel = document.getElementById('ui-language');
    if (sel) sel.addEventListener('change', function () { setLanguage(sel.value); });

    applyLanguage();

    /* Re-translate what the app renders later. Guarded so our own changes do not loop. */
    var pending = null;
    new MutationObserver(function () {
      if (applying || current === 'en') return;
      window.clearTimeout(pending);
      pending = window.setTimeout(applyLanguage, 120);
    }).observe(document.body, { childList: true, subtree: true, characterData: true });
  });

  /* Kept for any older caller of the EN/FR version. */
  window.applyLanguage = function (lang) { setLanguage(lang); };
  window.ncdSetLanguage = setLanguage;
  window.ncdCurrentLanguage = function () { return current; };
})();
