/* =============================================================================
   i18n.js - EN / FR / RW language layer for the FP module chrome
   -----------------------------------------------------------------------------
   Scope: navigation, page headers, section labels, tab/stepper labels, table
   headers and primary buttons. Clinical field labels and demo data remain in
   English for now - extend FP_I18N to grow coverage.
   NOTE: Kinyarwanda strings are best-effort drafts - have a native-speaking
   health worker review them before production use.
   Mechanism: exact-match replacement of text nodes, re-applied automatically
   when pages re-render (guarded MutationObserver). Choice persists in
   localStorage ('fp-lang').
   ============================================================================= */

(function () {
  var FP_I18N = [
    /* [en, fr, rw] */
    ['Family Planning', 'Planification familiale', 'Kuboneza urubyaro'],
    ['Family Planning Module', 'Module de planification familiale', 'Serivisi yo kuboneza urubyaro'],
    ['New Consultation', 'Nouvelle consultation', 'Isuzuma rishya'],
    ['Worklist', 'Liste de travail', "Urutonde rw'akazi"],
    ['FP List', 'Liste PF', 'Urutonde rwa PF'],
    ['FP Registrations', 'Inscriptions PF', 'Abiyandikishije muri PF'],
    ['Register new client', 'Inscrire un nouveau client', 'Kwandika umukiriya mushya'],
    ['Registered clients', 'Clients inscrits', 'Abakiriya biyandikishije'],
    ['Dashboard', 'Tableau de bord', 'Imbonerahamwe'],
    ['Reports', 'Rapports', 'Raporo'],
    ['FP Worklist', 'Liste de travail PF', "Urutonde rw'akazi PF"],
    ['Reporting month', 'Mois de rapport', 'Ukwezi kwa raporo'],
    ['New FP Consultation', 'Nouvelle consultation PF', 'Isuzuma rishya rya PF'],
    ['1. Monthly KPI monitoring', '1. Suivi mensuel des indicateurs', "1. Ikurikirana ry'ibipimo bya buri kwezi"],
    ['2. Family Planning Worklists', '2. Listes de travail PF', "2. Intonde z'akazi za PF"],
    ['A. Postpartum Contraception Uptake', 'A. Adoption de la contraception post-partum', 'A. Gutangira PF nyuma yo kubyara'],
    ['B. Missed FP Appointment Rate', 'B. Taux de rendez-vous PF manqués', "B. Igipimo cy'abasibye gahunda za PF"],
    ["Today's Visits", 'Visites du jour', 'Abasuye uyu munsi'],
    ['Today\'s Visits', 'Visites du jour', 'Abasuye uyu munsi'],
    ['Postpartum without FP', 'Post-partum sans PF', 'Ababyeyi batatangiye PF'],
    ['Upcoming appointments', 'Rendez-vous à venir', 'Gahunda ziri imbere'],
    ['Missed appointments', 'Rendez-vous manqués', 'Gahunda zasibwe'],
    ['Stock & stockouts', 'Stock & ruptures', "Ububiko n'ibibuze"],
    ["All today's visits", 'Toutes les visites du jour', 'Abasuye bose uyu munsi'],
    ['Scheduled Visits', 'Visites programmées', 'Gahunda zateganyijwe'],
    ['New Registrations', 'Nouvelles inscriptions', 'Abiyandikishije bashya'],
    ['Catch-up Visits', 'Visites de rattrapage', 'Gusubukura gahunda'],
    ['Reset filters', 'Réinitialiser les filtres', 'Subiza muyunguruzi'],
    ['UPID', 'UPID', 'UPID'],
    ['Patient name', 'Nom du patient', "Amazina y'umurwayi"],
    ['Client name', 'Nom du client', "Amazina y'umukiriya"],
    ['Age', 'Âge', 'Imyaka'],
    ['Visit type', 'Type de visite', "Ubwoko bw'uruzinduko"],
    ['Current FP method', 'Méthode PF actuelle', 'Uburyo bwa PF arimo'],
    ['Reason for visit / service need', 'Motif de la visite / besoin', "Impamvu y'uruzinduko"],
    ['Arrival / registration', 'Arrivée / enregistrement', 'Igihe yahageze'],
    ['Contact', 'Contact', 'Aho abarizwa'],
    ['Action', 'Action', 'Igikorwa'],
    ['Delivery date', "Date d'accouchement", 'Itariki yabyariyeho'],
    ['FP uptake status', "Statut d'adoption PF", 'Aho PF igeze'],
    ['Upcoming appointment', 'Prochain rendez-vous', 'Gahunda itaha'],
    ['Missed RDV date', 'Date du RDV manqué', 'Itariki ya gahunda yasibwe'],
    ['Method code', 'Code méthode', "Kode y'uburyo"],
    ['Method name', 'Nom de la méthode', "Izina ry'uburyo"],
    ['Current stock', 'Stock actuel', 'Ububiko buriho'],
    ['Status', 'Statut', 'Imiterere'],
    ['Last restock', 'Dernier réapprovisionnement', 'Igihe bongerewe'],
    ['Family Planning Program', 'Programme de planification familiale', 'Porogaramu yo kuboneza urubyaro'],
    ['Active FP clients', 'Clients PF actifs', 'Abakiriya ba PF bariho'],
    ['New initiations', 'Nouvelles initiations', 'Abatangiye bashya'],
    ['Removals', 'Retraits', 'Abahagaritse'],
    ['Visits this month', 'Visites ce mois', "Insura z'uku kwezi"],
    ['Care priorities', 'Priorités de soins', 'Ibyihutirwa'],
    ['Counseling summary', 'Résumé du counseling', "Incamake y'ubujyanama"],
    ['Commodities at risk', 'Produits à risque', 'Ibikoresho bishobora kubura'],
    ['Current modern-method mix', 'Répartition des méthodes modernes', "Ikigereranyo cy'uburyo bugezweho"],
    ['FP Client List', 'Liste des clients PF', "Urutonde rw'abakiriya ba PF"],
    ['Client registry', 'Registre des clients', "Igitabo cy'abakiriya"],
    ['New Client', 'Nouveau client', 'Umukiriya mushya'],
    ['Phone', 'Téléphone', 'Telefoni'],
    ['Address', 'Adresse', 'Aderesi'],
    ['Enrollment date', "Date d'inscription", 'Itariki yiyandikishijeho'],
    ['Last visit', 'Dernière visite', 'Uruzinduko ruheruka'],
    ['Next appointment', 'Prochain rendez-vous', 'Gahunda itaha'],
    ['Family Planning Monthly Report', 'Rapport mensuel de planification familiale', "Raporo y'ukwezi ya PF"],
    ['Generate Report', 'Générer le rapport', 'Kora raporo'],
    ['Submit to HMIS', 'Soumettre au HMIS', 'Ohereza muri HMIS'],
    ['Export', 'Exporter', 'Gukuramo'],
    ['Print', 'Imprimer', 'Gucapa'],
    ['Report title', 'Titre du rapport', 'Umutwe wa raporo'],
    ['Facility name', "Nom de l'établissement", "Izina ry'ivuriro"],
    ['Reporting year', 'Année de rapport', 'Umwaka wa raporo'],
    ['New Family Planning Consultation', 'Nouvelle consultation de planification familiale', 'Isuzuma rishya ryo kuboneza urubyaro'],
    ['Client & Visit', 'Client & Visite', "Umukiriya n'uruzinduko"],
    ['Clinical', 'Clinique', 'Ivuriro'],
    ['Decision', 'Décision', 'Icyemezo'],
    ['Care & Close', 'Soins & Clôture', 'Ubuvuzi no gusoza'],
    ['Identity & context', 'Identité & contexte', 'Umwirondoro'],
    ['Screening & investigations', 'Dépistage & examens', "Isuzuma n'ibizamini"],
    ['Eligibility & method', 'Éligibilité & méthode', "Ubushobozi n'uburyo"],
    ['Treatment · Follow-up · Discharge', 'Traitement · Suivi · Sortie', 'Ubuvuzi · Gukurikirana · Gusoza'],
    ['Cancel / Reset', 'Annuler / Réinitialiser', 'Kureka / Gusubiza'],
    ['Save Draft', 'Enregistrer le brouillon', 'Bika agateganyo'],
    ['‹ Previous', '‹ Précédent', '‹ Ibanza'],
    ['Next ›', 'Suivant ›', 'Ibikurikira ›'],
    ['Complete Consultation', 'Terminer la consultation', 'Rangiza isuzuma'],
    ['Change client', 'Changer de client', 'Hindura umukiriya'],
    ['Autosave on', 'Enregistrement auto activé', 'Kwibika byikora'],
    ['Monitoring', 'Suivi', 'Ikurikirana'],
    ['Client', 'Client', 'Umukiriya'],
    ['Visit', 'Visite', 'Uruzinduko'],
    ['Start visit', 'Commencer la visite', 'Tangira uruzinduko'],
    ['Start consultation', 'Commencer la consultation', 'Tangira isuzuma'],
    ['Hide KPIs', 'Masquer les indicateurs', 'Hisha ibipimo'],
    ['Show KPIs', 'Afficher les indicateurs', 'Erekana ibipimo'],
    ['Close', 'Fermer', 'Funga'],
    ['Copy', 'Copier', 'Koporora'],
    ['Enrolled', 'Inscrit(e)', 'Yanditswe'],
    ['Counsel & start', 'Conseiller & démarrer', 'Gira inama & tangira'],
    ['Scheduled', 'Programmée', 'Yateganyijwe'],
    ['New Registration', 'Nouvelle inscription', 'Kwiyandikisha gushya'],
    ['Catch-up', 'Rattrapage', 'Gusubukura'],
    ['1. Visit details', '1. Détails de la visite', "1. Ibisobanuro by'uruzinduko"],
    ['Visit details', 'Détails de la visite', "Ibisobanuro by'uruzinduko"],
    ['Consultation date', 'Date de consultation', "Itariki y'isuzuma"],
    ['From client registry · read-only', 'Depuis le registre client · lecture seule', "Bivuye mu gitabo cy'abakiriya"],
    ['Client ID', 'ID du client', "ID y'umukiriya"],
    ['Full name', 'Nom complet', 'Amazina yombi'],
    ['Gender', 'Sexe', 'Igitsina'],
    ['Date of birth', 'Date de naissance', "Itariki y'amavuko"],
    ['Practitioner ID', 'ID du praticien', "ID y'umuvuzi"],
    ['Practitioner name', 'Nom du praticien', "Izina ry'umuvuzi"],
    ['Education level', "Niveau d'éducation", 'Amashuri yize'],
    ['Profession', 'Profession', 'Umwuga'],
    ['Phone number', 'Numéro de téléphone', 'Numero ya telefoni'],
    ['Yes', 'Oui', 'Yego'],
    ['No', 'Non', 'Oya'],
    ['Product', 'Produit', 'Igicuruzwa'],
    ['- Select product -', '- Choisir le produit -', '- Hitamo igicuruzwa -'],
    /* Billable acts panel (Decision stage) */
    ['Billable items', 'Éléments facturables', 'Ibyishyurwa'],
    ['Confirm & bill', 'Confirmer et facturer', 'Emeza wishyuze'],
    ['Consumables', 'Consommables', 'Ibikoresho'],
    ['Acts', 'Actes', 'Ibikorwa'],
    ['Medications', 'Médicaments', 'Imiti'],
    ['Confirm & bill selected', 'Confirmer et facturer la sélection', 'Emeza wishyuze ibyatoranyijwe'],
    ['Add any other act', 'Ajouter un autre acte', 'Ongeraho ikindi gikorwa'],
    ['Act', 'Acte', 'Igikorwa'],
    ['Why', 'Motif', 'Impamvu'],
    ['Qty', 'Qté', 'Umubare'],
    ['Unit price', 'Prix unitaire', 'Igiciro'],
    ['Total', 'Total', 'Igiteranyo'],
    ['Billing', 'Facturation', 'Kwishyuza'],
    ['Selected', 'Sélectionné', 'Ibyatoranyijwe'],
    ['Billed', 'Facturé', 'Byishyujwe'],
    ['Not billed', 'Non facturé', 'Ntibyishyujwe'],
  ];

  var LANGS = ['en', 'fr', 'rw'];
  var lookup = {};          /* any-language string -> entry index */

  /* Defensive build.
     A missing comma between two rows of the table above turns them into an
     index expression, so the entry silently becomes `undefined`. Left
     unguarded that threw here, the exception escaped this IIFE, and
     fpSetLanguage / the DOMContentLoaded wiring below were never reached -
     i.e. one typo in a translation row killed French and Kinyarwanda
     entirely, with nothing on screen to say why. Skip malformed rows and
     name them in the console instead. */
  FP_I18N.forEach(function (entry, i) {
    if (!Array.isArray(entry)) {
      if (window.console) console.warn('[fp-i18n] skipping malformed row ' + i +
        ' (usually a missing comma after the previous row)');
      return;
    }
    entry.forEach(function (str) {
      if (typeof str === 'string' && !(str in lookup)) lookup[str] = i;
    });
  });

  var current = 'en';
  try { current = localStorage.getItem('fp-lang') || 'en'; } catch (e) {}
  if (LANGS.indexOf(current) < 0) current = 'en';
  var applying = false;

  function targetFor(str) {
    var idx = lookup[str];
    if (idx == null) return null;
    var entry = FP_I18N[idx];
    var t = entry[LANGS.indexOf(current)] != null ? entry[{ en: 0, fr: 1, rw: 2 }[current]] : null;
    return t;
  }

  function translateTextNode(node) {
    var raw = node.nodeValue;
    if (!raw) return;
    var trimmed = raw.trim();
    if (!trimmed) return;
    var t = targetFor(trimmed);
    if (t != null && t !== trimmed) {
      node.nodeValue = raw.replace(trimmed, t);
    }
  }

  function walk(root) {
    var tw = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
      acceptNode: function (n) {
        var p = n.parentElement;
        if (!p) return NodeFilter.FILTER_REJECT;
        var tag = p.tagName;
        if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'TEXTAREA' || tag === 'CODE') return NodeFilter.FILTER_REJECT;
        return NodeFilter.FILTER_ACCEPT;
      }
    });
    var nodes = [];
    while (tw.nextNode()) nodes.push(tw.currentNode);
    nodes.forEach(translateTextNode);
  }

  function applyLanguage() {
    applying = true;
    try {
      document.documentElement.setAttribute('lang', current);
      walk(document.body);
      document.querySelectorAll('#lang-switch button').forEach(function (b) {
        b.classList.toggle('active', b.dataset.lang === current);
        b.setAttribute('aria-pressed', b.dataset.lang === current ? 'true' : 'false');
      });
    } finally {
      /* release after the observer has seen our mutations */
      window.setTimeout(function () { applying = false; }, 0);
    }
  }

  function setLanguage(lang) {
    if (LANGS.indexOf(lang) < 0) return;
    current = lang;
    try { localStorage.setItem('fp-lang', lang); } catch (e) {}
    applyLanguage();
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('#lang-switch button').forEach(function (b) {
      b.addEventListener('click', function () { setLanguage(b.dataset.lang); });
    });
    applyLanguage();

    /* Re-translate dynamically rendered content (tables, chips, labels).
       Guarded so our own replacements don't loop. */
    var pending = null;
    var obs = new MutationObserver(function () {
      if (applying || current === 'en') return;
      window.clearTimeout(pending);
      pending = window.setTimeout(applyLanguage, 120);
    });
    obs.observe(document.body, { childList: true, subtree: true, characterData: true });
  });

  window.fpSetLanguage = setLanguage;
  window.fpCurrentLanguage = function () { return current; };
})();
