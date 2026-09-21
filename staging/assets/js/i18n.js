/* =============================================================================
   i18n.js — EN / FR / RW (window.I18n)
   -----------------------------------------------------------------------------
   Two mechanisms, use either or both:
     1. data-i18n="key"  on any element → textContent is replaced from DICT.
        data-i18n-placeholder="key" / data-i18n-title="key" for attributes.
     2. I18n.t('key', {n: 3})  in JS-rendered strings ("{n}" placeholders).
   Language persists in localStorage ('medisoft.lang'). The <html lang> attribute
   is updated. Fallback: EN, then the key itself.
   Add keys: one line per language in DICT below (keep the three lists aligned).
   ============================================================================= */
(function (global) {
  'use strict';
  var DICT = {
    en: {
      'nav.dashboard': 'Dashboard', 'nav.worklist': 'Worklist', 'nav.patients': 'Patients', 'nav.calendar': 'Calendar',
      'nav.followup': 'Follow-up', 'nav.reports': 'Reports', 'nav.stock': 'Stock', 'nav.settings': 'Settings', 'nav.menu': 'Menu',
      'common.search': 'Search', 'common.save': 'Save', 'common.cancel': 'Cancel', 'common.close': 'Close', 'common.delete': 'Delete',
      'common.confirm': 'Confirm', 'common.today': 'Today', 'common.all': 'All', 'common.status': 'Status', 'common.actions': 'Actions',
      'common.loading': 'Loading…', 'common.nothing': 'Nothing here yet', 'common.rows': '{n} rows', 'common.of': 'of', 'common.page': 'Page',
      'status.waiting': 'Waiting', 'status.arrived': 'Arrived', 'status.lab': 'In lab', 'status.results': 'Results ready',
      'status.done': 'Completed', 'status.missed': 'Missed', 'status.controlled': 'Controlled', 'status.uncontrolled': 'Uncontrolled',
      'vitals.bp': 'Blood pressure', 'vitals.pulse': 'Pulse', 'vitals.weight': 'Weight', 'vitals.height': 'Height', 'vitals.temp': 'Temperature',
      'vitals.spo2': 'SpO₂', 'vitals.glucose': 'Blood glucose', 'vitals.bmi': 'BMI',
      'care.give': 'Give care', 'care.close': 'Close encounter', 'care.next': 'Next appointment', 'care.locked': 'Record today\'s vitals first',
      'toast.saved': 'Saved', 'toast.error': 'Something went wrong', 'toast.demo': 'Demo mode — nothing is persisted'
    },
    fr: {
      'nav.dashboard': 'Tableau de bord', 'nav.worklist': 'Liste de travail', 'nav.patients': 'Patients', 'nav.calendar': 'Calendrier',
      'nav.followup': 'Suivi', 'nav.reports': 'Rapports', 'nav.stock': 'Stock', 'nav.settings': 'Paramètres', 'nav.menu': 'Menu',
      'common.search': 'Rechercher', 'common.save': 'Enregistrer', 'common.cancel': 'Annuler', 'common.close': 'Fermer', 'common.delete': 'Supprimer',
      'common.confirm': 'Confirmer', 'common.today': "Aujourd'hui", 'common.all': 'Tous', 'common.status': 'Statut', 'common.actions': 'Actions',
      'common.loading': 'Chargement…', 'common.nothing': 'Rien pour le moment', 'common.rows': '{n} lignes', 'common.of': 'sur', 'common.page': 'Page',
      'status.waiting': 'En attente', 'status.arrived': 'Arrivé', 'status.lab': 'Au labo', 'status.results': 'Résultats prêts',
      'status.done': 'Terminé', 'status.missed': 'Manqué', 'status.controlled': 'Contrôlé', 'status.uncontrolled': 'Non contrôlé',
      'vitals.bp': 'Tension artérielle', 'vitals.pulse': 'Pouls', 'vitals.weight': 'Poids', 'vitals.height': 'Taille', 'vitals.temp': 'Température',
      'vitals.spo2': 'SpO₂', 'vitals.glucose': 'Glycémie', 'vitals.bmi': 'IMC',
      'care.give': 'Prendre en charge', 'care.close': 'Clôturer la consultation', 'care.next': 'Prochain rendez-vous', 'care.locked': "Enregistrez d'abord les signes vitaux du jour",
      'toast.saved': 'Enregistré', 'toast.error': 'Une erreur est survenue', 'toast.demo': 'Mode démo — rien n\'est enregistré'
    },
    rw: {
      'nav.dashboard': 'Imbonerahamwe', 'nav.worklist': 'Urutonde rw\'akazi', 'nav.patients': 'Abarwayi', 'nav.calendar': 'Kalendari',
      'nav.followup': 'Gukurikirana', 'nav.reports': 'Raporo', 'nav.stock': 'Ububiko', 'nav.settings': 'Igenamiterere', 'nav.menu': 'Menyu',
      'common.search': 'Shakisha', 'common.save': 'Bika', 'common.cancel': 'Hagarika', 'common.close': 'Funga', 'common.delete': 'Siba',
      'common.confirm': 'Emeza', 'common.today': 'Uyu munsi', 'common.all': 'Byose', 'common.status': 'Imiterere', 'common.actions': 'Ibikorwa',
      'common.loading': 'Biratunganywa…', 'common.nothing': 'Nta kintu kirahari', 'common.rows': 'Imirongo {n}', 'common.of': 'muri', 'common.page': 'Urupapuro',
      'status.waiting': 'Arategereje', 'status.arrived': 'Yahageze', 'status.lab': 'Muri laboratwari', 'status.results': 'Ibisubizo byabonetse',
      'status.done': 'Byarangiye', 'status.missed': 'Ntiyaje', 'status.controlled': 'Bigenzurwa', 'status.uncontrolled': 'Ntibigenzurwa',
      'vitals.bp': 'Umuvuduko w\'amaraso', 'vitals.pulse': 'Umutima', 'vitals.weight': 'Ibiro', 'vitals.height': 'Uburebure', 'vitals.temp': 'Ubushyuhe',
      'vitals.spo2': 'SpO₂', 'vitals.glucose': 'Isukari mu maraso', 'vitals.bmi': 'BMI',
      'care.give': 'Tanga ubuvuzi', 'care.close': 'Soza isuzuma', 'care.next': 'Gahunda ikurikira', 'care.locked': 'Banza wandike ibipimo by\'uyu munsi',
      'toast.saved': 'Byabitswe', 'toast.error': 'Habaye ikibazo', 'toast.demo': 'Uburyo bw\'icyitegererezo — nta kintu kibikwa'
    }
  };
  var KEY = 'medisoft.lang', lang = 'en';
  try { lang = localStorage.getItem(KEY) || (navigator.language || 'en').slice(0, 2); } catch (e) {}
  if (!DICT[lang]) lang = 'en';

  function t(key, vars) {
    var s = (DICT[lang] && DICT[lang][key]) || DICT.en[key] || key;
    if (vars) Object.keys(vars).forEach(function (k) { s = s.replace(new RegExp('\\{' + k + '\\}', 'g'), vars[k]); });
    return s;
  }
  function apply(root) {
    root = root || document;
    root.querySelectorAll('[data-i18n]').forEach(function (el) { el.textContent = t(el.getAttribute('data-i18n')); });
    root.querySelectorAll('[data-i18n-placeholder]').forEach(function (el) { el.setAttribute('placeholder', t(el.getAttribute('data-i18n-placeholder'))); });
    root.querySelectorAll('[data-i18n-title]').forEach(function (el) { el.setAttribute('title', t(el.getAttribute('data-i18n-title'))); });
    document.documentElement.setAttribute('lang', lang);
    document.querySelectorAll('.lang-switch button').forEach(function (b) { b.classList.toggle('active', b.dataset.lang === lang); });
  }
  function set(l) {
    if (!DICT[l]) return;
    lang = l; try { localStorage.setItem(KEY, l); } catch (e) {}
    apply();
    document.dispatchEvent(new CustomEvent('i18n:change', { detail: { lang: l } }));
  }
  document.addEventListener('DOMContentLoaded', function () {
    apply();
    document.body.addEventListener('click', function (e) {
      var b = e.target.closest('.lang-switch button[data-lang]');
      if (b) set(b.dataset.lang);
    });
  });
  global.I18n = { t: t, apply: apply, set: set, get: function () { return lang; }, dict: DICT, add: function (l, entries) { DICT[l] = Object.assign(DICT[l] || {}, entries); } };
})(window);
