/* =============================================================================
   consultation.js - 7-tab Family Planning encounter form
   -----------------------------------------------------------------------------
   Tabs: General Information -> Consultation -> Investigation -> Final Conclusion ->
         Treatment -> Consumables -> Follow-ups -> Discharge

   The Consultation tab branches on the answer to
   "Is patient coming for Vasectomy or Tubal ligation?":
     Yes -> show Permanent-method block (Method Offered, Chronic Illnesses,
            Medical History, Method Offered Information). Hide Health History.
     No  -> show Health History + Physical Examination + Vital Signs.

   The Discharge tab reveals "Discharging Status" + "Discharge Date" only when
   the "Discharging" checkbox is checked.
   ----------------------------------------------------------------------------- */

function initConsultationForm() {
  captureHiddenPristineValues();
  wireStepper();
  wireBranching();
  wireDischargeToggle();
  wireFollowupModal();
  wireRepeaters();
  wireTodayVisitsConsultModal();
  wireConsultationSmartSkips();
  wireConsultationActions();

  /* Populate selects from FP_REF */
  populateSelects();
  wireConsultTypeGate();
  applyLiveDateDefaults();
  applyLiveClientDefaults();

  /* Build the eligibility matrix (Decision stage) */
  buildEligibilityMatrix('fp-eligibility-host', { interactive: true });

  /* Phase-2 additions */
  wireCollapsibleSections();
  wireAccompaniedToggle();
  populateMethodDecisionSelects();
  wireDecisionSection();
  wireMethodOnFile();
  wireEligibilityPrefill();
  wireVitalFlags();
  if (window.FP_VITALS) FP_VITALS.wire();
  if (window.FP_RX) FP_RX.wire();
  if (window.FP_CONS) FP_CONS.wire();
  wireConsultAutosave();
  maybeOfferDraftResume();

  /* Build the section subnav for the initially active stage */
  buildStageSubnav(activeStageKey());

  /* Standing client details are filed as they are chosen, not only on
     "Complete Consultation" - see persistConsultClientDetails(). */
  wireConsultClientDetailsSave();
  wireConsultMethodSave();
  wireConsultPartnerSave();
  wireConsultAccompaniedSave();
  wireConsultPathwaySave();
  wireObstetricSave();
  wireConsultPermMethod();
  wireClientRecordCard();
  if (window.FP_DIAGNOSES) FP_DIAGNOSES.wire();
  if (window.FP_COMPLAINTS) FP_COMPLAINTS.wire();

  /* populateSelects() has just rebuilt the four client-detail selects; if a
     client is already loaded (deep link, resumed draft, or simply returning to
     the page) re-apply what the register knows about her. */
  if (window.FP_CURRENT_PATIENT_ID) {
    /* Same client, re-entering the page: populateSelects() has just rebuilt the
       options, so the selects are empty again - prefill, but do not treat this
       as a client switch. */
    CONSULT_DETAILS_FOR = null;
    loadConsultAddress(window.FP_CURRENT_PATIENT_ID);
  }
}

/* =============================================================================
   Focus mode - one short section at a time (default), with Full view fallback.
   ============================================================================= */
let CONSULT_VIEW_MODE = 'focus';
try { CONSULT_VIEW_MODE = localStorage.getItem(window.fpStoreKey ? fpStoreKey('fp-consult-view') : 'fp-consult-view') || 'focus'; } catch (e) {}
const CONSULT_FOCUS = {};   /* stageKey -> current section index */

function stageSectionPairs(stageKey) {
  const pairs = [];
  document.querySelectorAll(activeStagePaneSelector(stageKey, ' .form-section-title')).forEach(t => {
    let n = t, hidden = false;
    while (n && n.id !== 'page-consultation') {
      if (n.classList?.contains('hidden')) { hidden = true; break; }
      n = n.parentElement;
    }
    const body = t.nextElementSibling;
    if (!hidden && body && body.classList.contains('section-body')) pairs.push({ title: t, body });
  });
  return pairs;
}

function showFocusSection(stageKey, idx) {
  const pairs = stageSectionPairs(stageKey);
  if (!pairs.length) return;
  idx = Math.max(0, Math.min(idx || 0, pairs.length - 1));
  CONSULT_FOCUS[stageKey] = idx;
  pairs.forEach((p, i) => {
    const on = i === idx;
    p.title.classList.toggle('focus-hidden', !on);
    p.body.classList.toggle('focus-hidden', !on);
    if (on) {
      p.body.classList.remove('sec-collapsed');
      p.title.classList.remove('collapsed');
      p.title.setAttribute('aria-expanded', 'true');
    }
  });
  /* subnav: highlight the current section chip + counter */
  const chips = [...document.querySelectorAll('#clinical-subnav [data-anchor]')];
  chips.forEach(b => b.classList.toggle('active', b.dataset.anchor === pairs[idx].title.id));
  const counter = document.getElementById('focus-counter');
  if (counter) counter.textContent = (idx + 1) + ' / ' + pairs.length;
  updateFooterNavState();
  scrollConsultBodyTop();
}

function applyConsultViewMode() {
  const page = document.getElementById('page-consultation');
  if (!page) return;
  const focus = CONSULT_VIEW_MODE === 'focus';
  page.classList.toggle('focus-mode', focus);
  if (focus) {
    showFocusSection(activeStageKey(), CONSULT_FOCUS[activeStageKey()] || 0);
  } else {
    page.querySelectorAll('.focus-hidden').forEach(x => x.classList.remove('focus-hidden'));
    document.querySelectorAll('#clinical-subnav [data-anchor]').forEach(b => b.classList.remove('active'));
    updateFooterNavState();
  }
  const t = document.getElementById('focus-mode-toggle');
  if (t) t.innerHTML = (typeof fpIcon === 'function' ? fpIcon(focus ? 'clipboard' : 'zap', 13) : '') +
    ' ' + (focus ? 'Full view' : 'Focus mode');
  const ca = document.getElementById('sections-toggle-all');
  if (ca) ca.style.display = focus ? 'none' : 'inline-flex';
  const fc = document.getElementById('focus-counter');
  if (fc) fc.style.display = focus ? 'inline-flex' : 'none';
}

function updateFooterNavState() {
  const idx = CONSULT_STAGES.findIndex(x => x.key === activeStageKey());
  const focus = CONSULT_VIEW_MODE === 'focus';
  let firstOfAll = idx === 0, lastOfAll = idx === CONSULT_STAGES.length - 1;
  if (focus) {
    const pairs = stageSectionPairs(activeStageKey());
    const sIdx = CONSULT_FOCUS[activeStageKey()] || 0;
    firstOfAll = firstOfAll && sIdx === 0;
    lastOfAll = lastOfAll && sIdx >= pairs.length - 1;
  }
  document.querySelectorAll('[data-tab-prev]').forEach(b => { b.disabled = firstOfAll; });
  document.querySelectorAll('[data-tab-next]').forEach(b => { b.disabled = lastOfAll; });
}

/* =============================================================================
   Collapsible form sections - every .form-section-title becomes a header that
   shows/hides its content. Containers that hold their own section titles
   (branch blocks) are left in place and processed recursively.
   ============================================================================= */
function wireCollapsibleSections() {
  const page = document.getElementById('page-consultation');
  if (!page || page.dataset.sectionsWired) return;
  page.dataset.sectionsWired = '1';

  const parents = new Set();
  page.querySelectorAll('.fp-form-pane .form-section-title').forEach(t => parents.add(t.parentElement));
  parents.forEach(groupCollapsibleSections);

  /* Clinical stage: sections start collapsed by default - only the pathway
     (the decision that opens the form) stays visible. Chips on each header
     show what is still missing inside. */
  page.querySelectorAll('.fp-form-pane[data-tab="consultation"] .section-body, .fp-form-pane[data-tab="investigation"] .section-body')
    .forEach(b => {
      const title = b.previousElementSibling;
      if (title?.id === 'sec-pathway') return;
      b.classList.add('sec-collapsed');
      title?.classList?.add('collapsed');
      title?.setAttribute?.('aria-expanded', 'false');
    });
}

function groupCollapsibleSections(parent) {
  const children = [...parent.children];
  let wrapper = null;
  children.forEach(ch => {
    if (ch.classList.contains('form-section-title')) {
      wrapper = document.createElement('div');
      wrapper.className = 'section-body';
      parent.insertBefore(wrapper, ch.nextSibling);
      makeSectionHeader(ch, wrapper);
    } else if (ch.querySelector && ch.querySelector('.form-section-title')) {
      /* container with its own sections (branch block) - boundary, keep in place */
      wrapper = null;
    } else if (wrapper) {
      wrapper.appendChild(ch);
    }
  });
}

function makeSectionHeader(title, wrapper) {
  title.classList.add('collapsible');
  const chev = document.createElement('span');
  chev.className = 'sec-chevron';
  chev.innerHTML = (typeof fpIcon === 'function') ? fpIcon('chevron-down', 15) : '▾';
  title.appendChild(chev);
  title.setAttribute('role', 'button');
  title.setAttribute('aria-expanded', 'true');
  title.addEventListener('click', () => {
    if (CONSULT_VIEW_MODE === 'focus') return;   /* focus mode: sections are paged, not collapsed */
    const collapsed = wrapper.classList.toggle('sec-collapsed');
    title.classList.toggle('collapsed', collapsed);
    title.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
  });
}

/* Expand every collapsed section containing el (used by subnav + validation) */
function expandSectionFor(el) {
  let node = el;
  while (node && node.id !== 'page-consultation') {
    if (node.classList?.contains('sec-collapsed')) {
      node.classList.remove('sec-collapsed');
      node.previousElementSibling?.classList?.remove('collapsed');
      node.previousElementSibling?.setAttribute?.('aria-expanded', 'true');
    }
    node = node.parentElement;
  }
}

/* ---- Yes/No button groups ----
   Buttons write into a hidden input so branching, validation, and
   autosave keep working unchanged. */
function wireYnButtons(wrapId, hiddenId) {
  const wrap = document.getElementById(wrapId);
  const hidden = document.getElementById(hiddenId);
  if (!wrap || !hidden || wrap.dataset.bound) return;
  wrap.dataset.bound = '1';

  const sync = () => {
    wrap.querySelectorAll('button').forEach(b => {
      b.classList.toggle('active', b.dataset.val === hidden.value);
      b.setAttribute('aria-pressed', b.dataset.val === hidden.value ? 'true' : 'false');
    });
  };
  wrap.querySelectorAll('button').forEach(b => {
    b.addEventListener('click', () => {
      hidden.value = b.dataset.val;
      sync();
      hidden.dispatchEvent(new Event('change', { bubbles: true }));
      hidden.dispatchEvent(new Event('input', { bubbles: true }));
    });
  });
  /* Keep buttons in sync when a draft restore or reset sets the hidden value */
  hidden.addEventListener('change', sync);
  sync();
}

function wireAccompaniedToggle() {
  wireYnButtons('accompanied-toggle', 'accompanied-by');
  wireYnButtons('vasec-toggle', 'vasec-tubal');
}

/* =============================================================================
   4-stage stepper (replaces the 8 tabs)
   ============================================================================= */
const CONSULT_STAGES = [
  /* Vitals lead the consultation: the nurse measures the client at the desk
     before asking anything, and the eligibility matrix (BMI, BP) is driven from
     these numbers - so capturing them first is both the real-world order and
     the one that has the rest of the form pre-answered by the time it opens. */
  { key: 'vitals',   label: 'Vitals & Trends', panes: ['vitals'] },
  { key: 'client',   label: 'Client & Visit', panes: ['general'] },
  { key: 'clinical', label: 'Clinical',       panes: ['consultation', 'investigation'] },
  { key: 'decision', label: 'Decision',       panes: ['conclusion'] },
  { key: 'care',     label: 'Care & Close',   panes: ['treatment', 'consumables', 'followups', 'discharge'] },
  { key: 'transfer', label: 'Transfer',       panes: ['transfer'] }
];

function stageOfPane(paneKey) {
  const s = CONSULT_STAGES.find(st => st.panes.includes(paneKey));
  return s ? s.key : 'client';
}
function activeStageKey() {
  return document.querySelector('#consult-stepper .stage.active')?.dataset.stage || 'client';
}

function wireStepper() {
  document.querySelectorAll('#consult-stepper .stage').forEach(btn => {
    if (btn.dataset.bound) return;
    btn.dataset.bound = '1';
    btn.addEventListener('click', () => activateStage(btn.dataset.stage));
  });
  document.querySelectorAll('[data-tab-next]').forEach(b => {
    if (b.dataset.bound) return;
    b.dataset.bound = '1';
    b.addEventListener('click', () => {
      const idx = CONSULT_STAGES.findIndex(s => s.key === activeStageKey());
      if (CONSULT_VIEW_MODE === 'focus') {
        const pairs = stageSectionPairs(activeStageKey());
        const sIdx = CONSULT_FOCUS[activeStageKey()] || 0;
        if (sIdx < pairs.length - 1) { showFocusSection(activeStageKey(), sIdx + 1); return; }
        if (idx < CONSULT_STAGES.length - 1) {
          CONSULT_FOCUS[CONSULT_STAGES[idx + 1].key] = 0;
          activateStage(CONSULT_STAGES[idx + 1].key);
        }
        return;
      }
      if (idx < CONSULT_STAGES.length - 1) activateStage(CONSULT_STAGES[idx + 1].key);
    });
  });
  document.querySelectorAll('[data-tab-prev]').forEach(b => {
    if (b.dataset.bound) return;
    b.dataset.bound = '1';
    b.addEventListener('click', () => {
      const idx = CONSULT_STAGES.findIndex(s => s.key === activeStageKey());
      if (CONSULT_VIEW_MODE === 'focus') {
        const sIdx = CONSULT_FOCUS[activeStageKey()] || 0;
        if (sIdx > 0) { showFocusSection(activeStageKey(), sIdx - 1); return; }
        if (idx > 0) {
          const prevKey = CONSULT_STAGES[idx - 1].key;
          CONSULT_FOCUS[prevKey] = Math.max(0, stageSectionPairs(prevKey).length - 1);
          activateStage(prevKey);
        }
        return;
      }
      if (idx > 0) activateStage(CONSULT_STAGES[idx - 1].key);
    });
  });
}

function activateStage(stageKey) {
  const stage = CONSULT_STAGES.find(s => s.key === stageKey) || CONSULT_STAGES[0];
  document.querySelectorAll('#consult-stepper .stage').forEach(b => {
    b.classList.toggle('active', b.dataset.stage === stage.key);
    b.setAttribute('aria-selected', b.dataset.stage === stage.key ? 'true' : 'false');
  });
  document.querySelectorAll('.fp-form-pane').forEach(p => {
    p.classList.toggle('active', stage.panes.includes(p.dataset.tab));
  });
  /* Opening Vitals & Trends is what pulls the client's history and today's
     triage reading - doing it on stage entry rather than on page load keeps a
     consultation that never visits the tab from fetching anything. */
  if (stage.key === 'vitals' && window.FP_VITALS) FP_VITALS.refresh();
  /* Every stage gets an in-page section subnav + collapse-all control */
  buildStageSubnav(stage.key);
  applyConsultViewMode();
  if (CONSULT_VIEW_MODE !== 'focus') scrollConsultBodyTop();
}

/* Scroll so the form body starts right below the sticky chrome
   (client bar + stepper + subnav) instead of hiding underneath it. */
function scrollConsultBodyTop() {
  const content = document.querySelector('.content');
  const body = document.querySelector('#page-consultation .fp-form-body');
  if (!content || !body) return;
  const chrome = ['#page-consultation .client-context-bar', '#consult-stepper', '#clinical-subnav']
    .map(sel => document.querySelector(sel))
    .filter(el => el && !el.classList.contains('hidden'))
    .reduce((h, el) => h + el.offsetHeight, 0);
  const target = content.scrollTop + body.getBoundingClientRect().top -
                 content.getBoundingClientRect().top - chrome - 6;
  content.scrollTo({ top: Math.max(0, target) });
}

/* Back-compat shim - older code activates a pane by its tab key. */
function activateTab(tabKey) {
  activateStage(stageOfPane(tabKey));
  const pane = document.querySelector(`.fp-form-pane[data-tab="${tabKey}"]`);
  if (pane && pane !== document.querySelector('.fp-form-pane.active')) {
    pane.scrollIntoView({ block: 'start', behavior: 'smooth' });
  }
}

function activeStagePaneSelector(stageKey, suffix) {
  const stg = CONSULT_STAGES.find(s => s.key === (stageKey || activeStageKey())) || CONSULT_STAGES[0];
  return stg.panes.map(p => `.fp-form-pane[data-tab="${p}"]` + (suffix || '')).join(', ');
}

/* Back-compat name used by branching */
function buildClinicalSubnav() { buildStageSubnav(activeStageKey()); }

function buildStageSubnav(stageKey) {
  const subnav = document.getElementById('clinical-subnav');
  if (!subnav) return;
  const panes = document.querySelectorAll(activeStagePaneSelector(stageKey));
  const anchors = [];
  panes.forEach(p => {
    p.querySelectorAll('.form-section-title').forEach(t => {
      /* only visible sections (skip collapsed branches) */
      let node = t, hidden = false;
      while (node && node.id !== 'page-consultation') {
        if (node.classList?.contains('hidden')) { hidden = true; break; }
        node = node.parentElement;
      }
      if (!hidden) anchors.push(t);
    });
  });
  subnav.innerHTML = anchors.slice(0, 9).map((t, i) => {
    if (!t.id) t.id = 'sec-' + (stageKey || 'stage') + '-' + i;
    const label = t.textContent.replace(/^\d+\.\s*/, '').replace(/\d+\s*missing|complete/gi, '').trim();
    return `<button type="button" data-anchor="${t.id}">${label}</button>`;
  }).join('') +
  `<span class="focus-counter" id="focus-counter"></span>` +
  `<button class="subnav-toggle-all" id="focus-mode-toggle" type="button"></button>` +
  `<button class="subnav-toggle-all" id="sections-toggle-all" type="button"></button>`;
  subnav.classList.toggle('hidden', anchors.length === 0);
  wireToggleAllSections(stageKey);
  const fmBtn = document.getElementById('focus-mode-toggle');
  fmBtn?.addEventListener('click', () => {
    CONSULT_VIEW_MODE = CONSULT_VIEW_MODE === 'focus' ? 'full' : 'focus';
    try { localStorage.setItem(window.fpStoreKey ? fpStoreKey('fp-consult-view') : 'fp-consult-view', CONSULT_VIEW_MODE); } catch (e) {}
    applyConsultViewMode();
  });
  applyConsultViewMode();
  subnav.querySelectorAll('[data-anchor]').forEach(b => {
    b.addEventListener('click', () => {
      const target = document.getElementById(b.dataset.anchor);
      if (!target) return;
      if (CONSULT_VIEW_MODE === 'focus') {
        const pairs = stageSectionPairs(activeStageKey());
        const i = pairs.findIndex(p => p.title === target);
        if (i > -1) showFocusSection(activeStageKey(), i);
        return;
      }
      /* full view: expand the section this title heads, and any collapsed ancestors */
      if (target.classList.contains('collapsed')) target.click();
      expandSectionFor(target);
      target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  });
}

function wireToggleAllSections(stageKey) {
  const btn = document.getElementById('sections-toggle-all');
  if (!btn) return;
  const bodies = () => [...document.querySelectorAll(activeStagePaneSelector(stageKey, ' .section-body'))];
  const refreshLabel = () => {
    const anyOpen = bodies().some(b => !b.classList.contains('sec-collapsed'));
    btn.innerHTML = (typeof fpIcon === 'function' ? fpIcon(anyOpen ? 'chevron-down' : 'chevron-right', 13) : '') +
      ' ' + (anyOpen ? 'Collapse all' : 'Expand all');
    btn.dataset.mode = anyOpen ? 'collapse' : 'expand';
  };
  btn.addEventListener('click', () => {
    const collapse = btn.dataset.mode === 'collapse';
    bodies().forEach(b => {
      b.classList.toggle('sec-collapsed', collapse);
      const t = b.previousElementSibling;
      t?.classList?.toggle('collapsed', collapse);
      t?.setAttribute?.('aria-expanded', collapse ? 'false' : 'true');
    });
    refreshLabel();
  });
  refreshLabel();
}

/* ---- Yes/No branching on the Consultation tab ---- */
/* ---- Consultation-type gate: the two path cards only appear once a
        consultation type has been chosen. ---- */
function wireConsultTypeGate() {
  const sel = document.getElementById('cons-type');
  const q = document.querySelector('#page-consultation .pathway-q');
  if (!sel || !q) return;
  const apply = () => {
    q.classList.toggle('hidden', !sel.value);
    /* Visible/required fields changed - refresh subnav + footer progress */
    if (typeof activeStageKey === 'function' && activeStageKey() === 'clinical') buildClinicalSubnav();
    if (typeof refreshConsultationCompletionState === 'function') refreshConsultationCompletionState();
  };
  if (!sel.dataset.gateBound) {
    sel.dataset.gateBound = '1';
    sel.addEventListener('change', apply);
  }
  apply();
}

function wireBranching() {
  const dd = document.getElementById('vasec-tubal');
  if (!dd) return;
  const apply = () => {
    const v = dd.value;
    const yesBlock = document.getElementById('cons-yes-block');
    const noBlock  = document.getElementById('cons-no-block');
    if (v === 'Yes') {
      yesBlock?.classList.remove('hidden');
      noBlock?.classList.add('hidden');
    } else if (v === 'No') {
      yesBlock?.classList.add('hidden');
      noBlock?.classList.remove('hidden');
    } else {
      yesBlock?.classList.add('hidden');
      noBlock?.classList.add('hidden');
    }
    /* The visible clinical sections changed - rebuild the in-page subnav */
    if (typeof activeStageKey === 'function' && activeStageKey() === 'clinical') buildClinicalSubnav();
  };
  dd.addEventListener('change', apply);
  apply();
}

/* ---- Discharge tab toggle ---- */
function wireDischargeToggle() {
  const cb = document.getElementById('discharging-check');
  if (!cb) return;
  const block = document.getElementById('discharge-fields');
  const apply = () => block?.classList.toggle('hidden', !cb.checked);
  cb.addEventListener('change', apply);
  apply();
}

/* ---- Follow-up modal ---- */
function wireFollowupModal() {
  const addBtn  = document.getElementById('fu-add-row-btn');
  const modal   = document.getElementById('followupRowModal');
  const closeBtn= document.getElementById('fu-close');
  const saveBtn = document.getElementById('fu-save');

  /* Guard against double-binding: initConsultationForm runs on every visit
     to the Consultation page. */
  if (saveBtn?.dataset.bound) return;
  if (saveBtn) saveBtn.dataset.bound = '1';

  addBtn?.addEventListener('click', () => {
    /* the modal's read-only patient fields mirror the context bar */
    const u = document.getElementById('fu-patient-upid'), n = document.getElementById('fu-patient-name');
    if (u) u.value = document.getElementById('consult-client-upid')?.textContent || '';
    if (n) n.value = document.getElementById('consult-client-name')?.textContent || '';
    modal?.classList.add('open');
  });
  closeBtn?.addEventListener('click', () => modal?.classList.remove('open'));

  /* Every field the modal asks, by the id the server knows it by. The nine
     ending in -period / -conclusion / -complaints etc. had no column until
     migration 014 and were not even in the table row. */
  const FU_MODAL_FIELDS = [
    'fu-visit-date', 'fua-visit-type', 'fu-prac-name', 'fua-practitioner', 'fua-complaints',
    'fu-weight', 'fu-bp-sys', 'fu-bp-dia', 'fua-liver', 'fua-breasts', 'fua-legs',
    'fu-vulva', 'fu-cervical', 'fu-uterus', 'fu-gyn-others',
    'fu-observations', 'fua-conclusion', 'fua-prev-method', 'fu-method-prov',
    'fua-method-period', 'fu-next-appt'
  ];

  function readFollowupModal() {
    const out = {};
    FU_MODAL_FIELDS.forEach(id => {
      const el = document.getElementById(id);
      out[id] = el ? String(el.value || '').trim() : '';
    });
    return out;
  }

  function setFollowupStatus(text, tone) {
    const el = document.getElementById('fu-save-status');
    if (!el) return;
    el.textContent = text || '';
    el.className = 'obs-save-status' + (tone ? ' ' + tone : '');
  }

  /* The modal is ONE set of controls reused for every row, so it must be
     emptied after a save - otherwise the next follow-up starts life holding the
     last one's examination, and a nurse who only changes the date files the
     previous visit's findings again. */
  function resetFollowupModal() {
    FU_MODAL_FIELDS.forEach(id => {
      const el = document.getElementById(id);
      if (!el) return;
      if (el.tagName === 'SELECT') el.selectedIndex = 0;
      else el.value = '';
    });
    const d = document.getElementById('fu-visit-date');
    if (d) d.value = document.getElementById('consult-date')?.value || '';
  }

  saveBtn?.addEventListener('click', () => {
    const date    = document.getElementById('fu-visit-date')?.value || '-';
    const prac    = document.getElementById('fu-prac-name')?.value || '-';
    const method  = document.getElementById('fu-method-prov')?.value || '-';

    /* General exam */
    const weightVal = document.getElementById('fu-weight')?.value;
    const weight = weightVal ? `${weightVal} kg` : '-';
    const bpS = document.getElementById('fu-bp-sys')?.value;
    const bpD = document.getElementById('fu-bp-dia')?.value;
    const bp = (bpS || bpD) ? `${bpS || '?'}/${bpD || '?'}` : '-';

    /* Gynecological exam summary */
    const gynParts = [];
    [['Vulva', 'fu-vulva'], ['Cervical', 'fu-cervical'], ['Uterus', 'fu-uterus']].forEach(([lbl, id]) => {
      const v = document.getElementById(id)?.value;
      if (v && v !== '-') gynParts.push(`${lbl}: ${v}`);
    });
    const gynOthers = (document.getElementById('fu-gyn-others')?.value || '').trim();
    if (gynOthers) gynParts.push(gynOthers);
    const gyn = gynParts.length ? gynParts.join(' · ') : '-';

    const obs  = (document.getElementById('fu-observations')?.value || '').trim() || '-';
    const next = document.getElementById('fu-next-appt')?.value || '-';

    const tbody = document.getElementById('fu-list-body');
    if (!tbody) return;
    /* clear "no data" row (only the placeholder: 7 Dec 2026, the visits already on file stay listed) */
    tbody.querySelectorAll('tr.no-data').forEach(r => r.remove());
    const idx = tbody.children.length + 1;
    const tr = el('tr');
    tr.innerHTML = `
      <td>${idx}</td>
      <td>${date}</td>
      <td>${prac}</td>
      <td>${weight}</td>
      <td>${bp}</td>
      <td>${gyn}</td>
      <td>${obs}</td>
      <td>${method}</td>
      <td>${next}</td>
      <td><button class="rm-btn" title="Remove">✕</button></td>`;
    tr.querySelector('.rm-btn').addEventListener('click', () => {
      tr.remove();
      fuRenumber();
      if (tbody.children.length === 0) {
        tbody.innerHTML = `<tr class="no-data"><td colspan="10" class="no-data">No Data - click "Add Row" to schedule a follow-up.</td></tr>`;
      }
    });
    tbody.appendChild(tr);

    /* The row is on screen; now make it a record. Until 2026-09-11 this is
       where it stopped - the visit reached fp_followups only if the whole
       consultation was later completed, and only as much of it as survived
       being flattened into the text above. */
    const fields = readFollowupModal();
    tr.dataset.fu = JSON.stringify(fields);

    const patientId = window.FP_CURRENT_PATIENT_ID;
    if (!window.FP_API || FP_API.mode === 'static') {
      setFollowupStatus('The demo copy has no database behind it.', 'warn');
      modal.classList.remove('open');
      return;
    }
    if (!patientId) {
      setFollowupStatus('Select a client first - the visit is on screen but not saved.', 'bad');
      modal.classList.remove('open');
      return;
    }

    setFollowupStatus('Saving...');
    FP_API.saveFollowupVisit(patientId, 0, fields)
      .then(res => {
        if (res && res.id) tr.dataset.fuId = String(res.id);
        const rejected = (res && res.rejected) || [];
        if (rejected.length) {
          setFollowupStatus('Saved, except ' + rejected.join(', ') + ' - check those values.', 'warn');
        } else {
          setFollowupStatus('Follow-up visit saved to her record.', 'ok');
        }
        resetFollowupModal();
        loadFollowupVisits();
      })
      .catch(err => {
        /* The row stays on screen with its full field set, so completing the
           consultation still files it - but say plainly that it is not filed
           yet, because a nurse who closes the tab now would lose it. */
        setFollowupStatus('NOT saved: ' + ((err && err.message) || 'the server rejected it') +
          ' - it is still on the list and will be filed when you complete the consultation.', 'bad');
        resetFollowupModal();
      });

    modal.classList.remove('open');
  });
}

/* What fp_followups already holds for this client. The table above is this
   visit's working list; this is the record. */
function renderFollowupOnFile(visits, state) {
  const host = document.getElementById('fu-onfile');
  if (!host) return;
  if (!window.FP_API || FP_API.mode === 'static') { host.innerHTML = ''; return; }
  if (!window.FP_CURRENT_PATIENT_ID) {
    host.innerHTML = '<div class="pof-head">On file</div>' +
      '<div class="pof-empty">Select a client first.</div>';
    return;
  }
  if (state === 'loading') {
    host.innerHTML = '<div class="pof-head">On file</div><div class="pof-empty">Reading...</div>';
    return;
  }
  if (state === 'notready') {
    host.innerHTML = '<div class="pof-head">On file</div>' +
      '<div class="pof-empty bad">Not storable yet - this database has not run migration 014. ' +
      'The visit is still recorded when you complete the consultation.</div>';
    return;
  }
  if (state === 'failed') {
    host.innerHTML = '<div class="pof-head">On file</div>' +
      '<div class="pof-empty bad">Could not read her follow-up visits. Nothing has been lost.</div>';
    return;
  }
  if (!visits || !visits.length) {
    host.innerHTML = '<div class="pof-head">On file</div>' +
      '<div class="pof-empty">No follow-up visit recorded for her yet.</div>';
    return;
  }
  const rows = visits.slice(0, 6).map(v => {
    const f = v.fields || {};
    const bits = [f['fu-method-prov'], f['fua-conclusion']].filter(Boolean).join(' \u00b7 ');
    return '<div class="pof-row"><span>' + fpRecEsc(fpRecDate(f['fu-visit-date'] || '')) + '</span><b>' +
           (bits ? fpRecEsc(bits) : '<i class="rec-none">recorded</i>') + '</b></div>';
  }).join('');
  host.innerHTML = '<div class="pof-head">On file<span class="pof-ok">saved</span>' +
    '<span class="pof-count">' + visits.length + ' visit' + (visits.length === 1 ? '' : 's') +
    '</span></div><div class="pof-cols" style="grid-template-columns:minmax(0,300px);">' +
    '<div class="pof-col"><div class="pof-grp">Follow-up visits</div>' + rows + '</div></div>';
}

/* 7 Dec 2026: the visits already on file are listed in the Follow-up scheduling table itself (they were only in
   the small "On file" card, and the table read "No Data"). They are marked "on file", oldest first, above the rows
   added during this consultation, and they are NOT sent again when the consultation is completed (api.js skips
   tr.fu-history), so completing a visit never re-links an old follow-up to it. */
function fuRenumber() {
  const tbody = document.getElementById('fu-list-body');
  if (!tbody) return;
  let i = 0;
  tbody.querySelectorAll('tr:not(.no-data)').forEach(tr => { const c = tr.querySelector('td'); if (c) c.textContent = String(++i); });
}
function renderFollowupTable(visits) {
  const tbody = document.getElementById('fu-list-body');
  if (!tbody) return;
  const esc = (typeof fpRecEsc === 'function') ? fpRecEsc : (x => String(x == null ? '' : x).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c])));
  const day = d => d ? ((typeof fpRecDate === 'function') ? fpRecDate(d) : d) : '-';
  const savedIds = {};
  (visits || []).forEach(v => { if (v && v.id) savedIds[String(v.id)] = true; });
  tbody.querySelectorAll('tr.fu-history, tr.no-data').forEach(r => r.remove());
  /* a row added in this consultation and already saved is now one of the visits on file: shown once */
  tbody.querySelectorAll('tr').forEach(r => { if (r.dataset.fuId && savedIds[r.dataset.fuId]) r.remove(); });
  const first = tbody.firstChild;
  (visits || []).slice().reverse().forEach(v => {
    const f = v.fields || {};
    const bp = (f['fu-bp-sys'] || f['fu-bp-dia']) ? `${f['fu-bp-sys'] || '?'}/${f['fu-bp-dia'] || '?'}` : '-';
    const gyn = [['Vulva', 'fu-vulva'], ['Cervical', 'fu-cervical'], ['Uterus', 'fu-uterus']]
      .filter(([, k]) => f[k] && f[k] !== '-').map(([l, k]) => `${l}: ${f[k]}`);
    if (f['fu-gyn-others']) gyn.push(f['fu-gyn-others']);
    const obs = [f['fu-observations'], f['fua-conclusion']].filter(Boolean).join(' \u00b7 ');
    const method = [f['fu-method-prov'], f['fua-method-period']].filter(Boolean).join(' \u00b7 ');
    const tr = document.createElement('tr');
    tr.className = 'fu-history';
    tr.dataset.fuHistoryId = String(v.id || '');
    tr.innerHTML =
      `<td></td><td>${esc(day(f['fu-visit-date']))}</td><td>${esc(f['fu-prac-name'] || '-')}</td>` +
      `<td>${f['fu-weight'] ? esc(f['fu-weight']) + ' kg' : '-'}</td><td>${esc(bp)}</td>` +
      `<td>${gyn.length ? esc(gyn.join(' \u00b7 ')) : '-'}</td><td>${esc(obs || '-')}</td>` +
      `<td>${esc(method || '-')}</td><td>${esc(day(f['fu-next-appt']))}</td>` +
      `<td><span class="fu-onfile-tag" title="Saved in her record">on file</span></td>`;
    tbody.insertBefore(tr, first);
  });
  fuRenumber();
  if (!tbody.children.length) {
    tbody.innerHTML = `<tr class="no-data"><td colspan="10" class="no-data">No Data - click "Add Row" to schedule a follow-up.</td></tr>`;
  }
}
(function () {
  if (document.getElementById('fu-history-style')) return;
  const st = document.createElement('style');
  st.id = 'fu-history-style';
  st.textContent = '#fu-list-body tr.fu-history td{background:var(--primary-light,#eff6ff);color:var(--primary,#2563eb);font-weight:500}' +
    '#fu-list-table thead th{color:#000;font-weight:700}' +
    '#fu-list-body .fu-onfile-tag{display:inline-block;font-size:10.5px;font-weight:700;letter-spacing:.3px;text-transform:uppercase;' +
    'color:#15803d;background:#e7f6ec;border-radius:999px;padding:1px 8px;white-space:nowrap}';
  document.head.appendChild(st);
})();

function loadFollowupVisits() {
  if (!window.FP_API || FP_API.mode === 'static') { renderFollowupOnFile(null); return Promise.resolve(); }
  const pid = window.FP_CURRENT_PATIENT_ID;
  if (!pid) { renderFollowupOnFile(null); return Promise.resolve(); }
  renderFollowupOnFile(null, 'loading');
  return Promise.resolve()
    .then(() => FP_API.getFollowupVisits(pid))
    .then(res => {
      if (!res || res.ready === false) { renderFollowupOnFile(null, 'notready'); return; }
      renderFollowupOnFile((res && res.visits) || []);
      renderFollowupTable((res && res.visits) || []);
    })
    .catch(() => renderFollowupOnFile(null, 'failed'));
}
window.loadFollowupVisits = loadFollowupVisits;

/* ---- Repeater rows (diagnosis, drugs, consumables) ---- */
function wireRepeaters() {
  document.querySelectorAll('[data-repeater-add]').forEach(btn => {
    if (btn.dataset.bound) return;
    btn.dataset.bound = '1';
    btn.addEventListener('click', () => {
      const targetId = btn.dataset.repeaterAdd;
      const tbody = document.getElementById(targetId);
      if (!tbody) return;
      if (tbody.querySelector('.no-data')) tbody.innerHTML = '';

      const tpl = btn.dataset.template;
      const idx = tbody.children.length + 1;

      const tr = el('tr');
      if (tpl === 'drug') {
        /* The drug row is owned by prescription.js: its "Drug & presentation"
           cell searches the `products` table and binds a real prod_id, and the
           row is billed into `orders` through api/billing.php. The old markup
           here was free text that reached nothing. */
        tr.innerHTML = (window.FP_RX ? FP_RX.rowHtml(idx) : '');
      } else if (tpl === 'consumable') {
        /* Owned by prescription.js, like the drug row: "Item code" searches the
           `consommables` table and the row is billed into `orders`, which is
           what moves store stock. */
        tr.innerHTML = (window.FP_CONS ? FP_CONS.rowHtml(idx) : '');
      }
      /* The 'examresult' template went with the "Additional exam results"
         section on 2026-09-12 - see the commented block in index.html. Kept
         here so the section comes back in one piece:

      else if (tpl === 'examresult') {
        tr.innerHTML = `
          <td>${idx}</td>
          <td><input type="date"></td>
          <td><input type="text" placeholder="Type of requested exam"></td>
          <td><input type="text" placeholder="Result"></td>
          <td><button class="rm-btn">X</button></td>`;
      } */
      tr.querySelector('.rm-btn')?.addEventListener('click', () => {
        tr.remove();
        if (tbody.children.length === 0) {
          tbody.innerHTML = `<tr class="no-data"><td colspan="10" class="no-data">No Data - click "Add Row" to add an entry.</td></tr>`;
        }
      });
      tbody.appendChild(tr);
      if (tpl === 'drug' && window.FP_RX) FP_RX.wireRow(tr);
      if (tpl === 'consumable' && window.FP_CONS) FP_CONS.wireRow(tr);
    });
  });
}

/* ---- Vital-sign range flags: highlight abnormal values as they are typed.
        Adult, non-pregnant reference ranges; "warn" = review, "danger" = act. ---- */
/* -----------------------------------------------------------------------------
   Reference ranges are ADULT / ADOLESCENT and NON-PREGNANT unless a band says
   otherwise. That is the right default for an FP register - its clients are
   women from adolescence upwards - but it is an assumption, and a paediatric
   client would be read against the wrong numbers. Anything outside these bands
   is a PROMPT TO LOOK, never a diagnosis and never a block: the nurse decides.
   -------------------------------------------------------------------------- */
var VITAL_RANGES = [
  { id: 'vs-bmi',    band: v => v < 16   ? ['danger', 'Severely underweight'] :
                          v < 18.5 ? ['warn', 'Underweight'] :
                          v < 25   ? null :
                          v < 30   ? ['warn', 'Overweight'] :
                                     ['danger', 'Obese (BMI ≥ 30)'] },
  /* ≥ 180 systolic or ≥ 120 diastolic is a hypertensive crisis and must not
     read the same as "very high" - it is the one blood-pressure number that
     changes what happens next, today. */
  { id: 'vs-bp-sys', band: v => v < 80  ? ['danger', 'Very low'] :
                          v < 90  ? ['warn', 'Low'] :
                          v < 140 ? null :
                          v < 160 ? ['warn', 'High (≥ 140)'] :
                          v < 180 ? ['danger', 'Very high (≥ 160)'] :
                                    ['danger', 'Hypertensive crisis (≥ 180)'] },
  { id: 'vs-bp-dia', band: v => v < 50  ? ['danger', 'Very low'] :
                          v < 60  ? ['warn', 'Low'] :
                          v < 90  ? null :
                          v < 100 ? ['warn', 'High (≥ 90)'] :
                          v < 120 ? ['danger', 'Very high (≥ 100)'] :
                                    ['danger', 'Hypertensive crisis (≥ 120)'] },
  { id: 'vs-temp',   band: v => v < 35   ? ['danger', 'Hypothermia'] :
                          v < 37.5 ? null :
                          v < 38.5 ? ['warn', 'Fever'] :
                                     ['danger', 'High fever (≥ 38.5)'] },
  { id: 'vs-rr',     band: v => v < 10 ? ['danger', 'Very low'] :
                          v < 12 ? ['warn', 'Low'] :
                          v <= 20 ? null :
                          v <= 24 ? ['warn', 'High'] :
                                    ['danger', 'Very high (> 24)'] },
  { id: 'vs-pulse',  band: v => v < 50  ? ['danger', 'Bradycardia (< 50)'] :
                          v < 60  ? ['warn', 'Low'] :
                          v <= 100 ? null :
                          v <= 120 ? ['warn', 'High'] :
                                     ['danger', 'Tachycardia (> 120)'] },
  { id: 'vs-spo2',   band: v => v < 90 ? ['danger', 'Critical (< 90%)'] :
                          v < 95 ? ['warn', 'Low (90-94%)'] :
                                   null },

  /* MUAC - adult women. The one nutrition measure that stays valid in
     pregnancy, when BMI does not, which is why it is on this form at all.
     Cut-offs: < 19 severe, 19-20.9 moderate, 21-22.9 at risk, >= 23 normal. */
  { id: 'vs-muac',   band: v => v < 19 ? ['danger', 'Severe acute malnutrition (< 19 cm)'] :
                          v < 21 ? ['danger', 'Moderate acute malnutrition (< 21 cm)'] :
                          v < 23 ? ['warn',   'At risk of malnutrition (< 23 cm)'] :
                          v > 45 ? ['warn',   'Check the value'] :
                                   null },

  /* Pain is a rating, not a measurement - the bands are the usual mild /
     moderate / severe reading of a 0-10 scale. */
  { id: 'vs-pain',   band: v => v >= 7 ? ['danger', 'Severe pain (7-10)'] :
                          v >= 4 ? ['warn',   'Moderate pain (4-6)'] :
                                   null },

  /* Height and weight carry no clinical band of their own - they are here to
     catch the typo before it reaches BMI, the eligibility matrix and the
     client's Medisoft file. 180 cm entered as 18, 65 kg as 650. */
  { id: 'vs-height', band: v => (v < 120 || v > 210) ? ['warn', 'Unusual height - check the value'] : null },
  { id: 'vs-weight', band: v => (v < 30  || v > 200) ? ['warn', 'Unusual weight - check the value'] : null }
];

/* -----------------------------------------------------------------------------
   Conditions no single field can see
   -----------------------------------------------------------------------------
   A reading can be in range on every row and still be wrong, or in range on
   every row and still describe someone who is unwell. These rules read the
   vitals TOGETHER, and each says what it saw rather than what to do.
   -------------------------------------------------------------------------- */
function vitalNum(id) {
  const el = document.getElementById(id);
  if (!el) return null;
  const n = parseFloat(String(el.value).replace(',', '.'));
  return isFinite(n) ? n : null;
}

var VITAL_COMBOS = [
  /* The commonest data-entry error on this form, and it survives every
     single-field check because both numbers are plausible on their own. */
  { test: v => v.sys !== null && v.dia !== null && v.sys <= v.dia,
    tone: 'danger',
    text: v => 'Systolic (' + v.sys + ') is not above diastolic (' + v.dia +
               ') - the two readings may have been entered the wrong way round.' },

  { test: v => v.sys !== null && v.dia !== null && v.sys > v.dia && (v.sys - v.dia) < 20,
    tone: 'danger',
    text: v => 'Very narrow pulse pressure (' + (v.sys - v.dia) + ' mmHg).' },

  { test: v => v.sys !== null && v.dia !== null && (v.sys - v.dia) > 100,
    tone: 'warn',
    text: v => 'Very wide pulse pressure (' + (v.sys - v.dia) + ' mmHg).' },

  /* Shock index = pulse / systolic. It turns two readings that each look
     survivable into the one number that does not. */
  { test: v => v.pulse !== null && v.sys > 0 && (v.pulse / v.sys) >= 0.9,
    tone: 'danger',
    text: v => 'Shock index ' + (Math.round((v.pulse / v.sys) * 100) / 100) +
               ' (pulse ' + v.pulse + ' / systolic ' + v.sys + ') - assess for shock.' },

  { test: v => v.spo2 !== null && v.spo2 < 92 && v.rr !== null && v.rr > 24,
    tone: 'danger',
    text: () => 'Low oxygen saturation with a raised respiratory rate - respiratory distress.' },

  { test: v => v.temp !== null && v.temp >= 38 && v.pulse !== null && v.pulse > 90 &&
               v.rr !== null && v.rr > 20,
    tone: 'warn',
    text: () => 'Fever with tachycardia and tachypnoea - consider a systemic infection.' },

  /* BMI measures body composition, and pregnancy changes it for reasons that
     are not nutrition. Saying "obese" to a woman at 32 weeks is not a finding.
     MUAC is the measure that still holds, which is why it is on this form. */
  { test: v => v.pregnant && v.bmi !== null && (v.bmi < 18.5 || v.bmi >= 25),
    tone: 'warn',
    text: () => 'BMI is not a reliable nutrition measure in pregnancy - read MUAC instead.' }
];

function refreshVitalSummary() {
  const host = document.getElementById('vs-clinical-summary');
  if (!host) return;
  const v = {
    sys:   vitalNum('vs-bp-sys'),
    dia:   vitalNum('vs-bp-dia'),
    pulse: vitalNum('vs-pulse'),
    rr:    vitalNum('vs-rr'),
    temp:  vitalNum('vs-temp'),
    spo2:  vitalNum('vs-spo2'),
    bmi:   vitalNum('vs-bmi'),
    muac:  vitalNum('vs-muac'),
    pregnant: /pregnant/i.test(document.getElementById('pregnancy-status')?.value || '') &&
              !/not pregnant/i.test(document.getElementById('pregnancy-status')?.value || '')
  };

  const hits = [];
  VITAL_COMBOS.forEach(rule => {
    let ok = false;
    try { ok = !!rule.test(v); } catch (e) { ok = false; }
    if (ok) hits.push({ tone: rule.tone, text: rule.text(v) });
  });

  if (!hits.length) { host.innerHTML = ''; host.className = 'vs-summary'; return; }
  const worst = hits.some(h => h.tone === 'danger') ? 'danger' : 'warn';
  host.className = 'vs-summary ' + worst;
  host.innerHTML =
    '<div class="vs-summary-head">' + (worst === 'danger' ? '\u26a0' : '\u25b2') +
    ' Read together, these vitals need a look</div>' +
    hits.map(h => '<div class="vs-summary-row ' + h.tone + '">' + fpRecEsc(h.text) + '</div>').join('');
}

function evalVitalFlag(cfg) {
  const input = document.getElementById(cfg.id);
  if (!input) return;
  const field = input.closest('.field');
  if (!field) return;
  let flag = field.querySelector('.vital-flag');
  const raw = parseFloat(String(input.value).replace(',', '.'));
  const res = isFinite(raw) ? cfg.band(raw) : null;
  field.classList.remove('vital-warn', 'vital-danger');
  if (!res) { flag?.remove(); return; }
  const [tone, label] = res;
  field.classList.add(tone === 'danger' ? 'vital-danger' : 'vital-warn');
  if (!flag) {
    flag = document.createElement('span');
    flag.className = 'vital-flag';
    field.appendChild(flag);
  }
  flag.className = 'vital-flag ' + tone;
  flag.textContent = (tone === 'danger' ? '⚠ ' : '▲ ') + label;
}

function refreshVitalFlags() {
  VITAL_RANGES.forEach(evalVitalFlag);
  refreshVitalSummary();
}

function wireVitalFlags() {
  VITAL_RANGES.forEach(cfg => {
    const input = document.getElementById(cfg.id);
    if (!input || input.dataset.vitalBound) return;
    input.dataset.vitalBound = '1';
    input.addEventListener('input', () => evalVitalFlag(cfg));
    input.addEventListener('change', () => evalVitalFlag(cfg));
  });
  /* BMI is readonly and recomputed from weight/height - re-check it after
     those inputs fire (the compute listener runs on the same events). */
  ['vs-weight', 'vs-height'].forEach(id => {
    const el = document.getElementById(id);
    if (!el || el.dataset.vitalBmiBound) return;
    el.dataset.vitalBmiBound = '1';
    el.addEventListener('input', () => setTimeout(() => {
      evalVitalFlag(VITAL_RANGES[0]);
      refreshVitalSummary();
    }, 60));
  });
  /* The cross-field rules read fields that have no band of their own, and one
     that is not a vital at all - pregnancy decides whether BMI means anything. */
  ['vs-bp-sys', 'vs-bp-dia', 'vs-pulse', 'vs-rr', 'vs-temp', 'vs-spo2', 'vs-muac',
   'pregnancy-status'].forEach(id => {
    const el = document.getElementById(id);
    if (!el || el.dataset.vitalSumBound) return;
    el.dataset.vitalSumBound = '1';
    el.addEventListener('input', refreshVitalSummary);
    el.addEventListener('change', refreshVitalSummary);
  });
  refreshVitalFlags();
}

/* ---- Helper: populate dropdowns from FP_REF ---- */
function populateSelects() {
  fill('edu-level', FP_REF.educationLevels);
  fill('profession', FP_REF.professions);
  fill('marital-status', FP_REF.maritalStatuses);
  fill('catchment', FP_REF.catchmentAreas);
  fill('cons-type', FP_REF.consultationTypes);
  fill('prev-util', FP_REF.yesNoUnk);
  fill('prev-method', FP_REF.previousMethods);
  fill('prev-method-2', FP_REF.previousMethods);
  fill('obs-desired-method', FP_REF.desiredMethods);
  fill('mode-arrive', FP_REF.transportModes);
  fill('mode-return', FP_REF.transportModes);
  fill('reasons-nomore', FP_REF.fpReasonsNoMoreChildren);
  fill('concerns', FP_REF.yesNo);
  fill('informed-by', FP_REF.fpInformationSources);
  fill('breastfeeding', FP_REF.yesNo);
  fill('regularity', ['Regular', 'Irregular', 'Amenorrhea']);
  fill('discharge-status', FP_REF.dischargeStatuses);

  /* Accompanied-by branching */
  const acc = document.getElementById('accompanied-by');
  const partnerBlock = document.getElementById('partner-block');
  if (acc && partnerBlock) {
    const apply = () => partnerBlock.classList.toggle('hidden', acc.value !== 'Yes');
    acc.addEventListener('change', apply);
    apply();
  }
}

function fill(id, list) {
  const sel = document.getElementById(id);
  if (!sel) return;
  if (sel.tagName !== 'SELECT') return;
  const placeholder = sel.dataset.placeholder || '-- Select --';
  /* Preserve the current selection: initConsultationForm re-runs on every
     visit to the page, and rebuilding options must not wipe entered data. */
  const prev = sel.value;
  /* Entries may be plain strings (value === label) or {value, label} - the
     latter for lists where the stored code and the readable name differ, such
     as the zone codes Z / HZ / HD that Medisoft keeps in
     patients.department_aff. */
  sel.innerHTML = `<option value="">${placeholder}</option>` +
    list.filter(v => v !== '' && v != null).map(v => {
      const value = (v && typeof v === 'object') ? v.value : v;
      const label = (v && typeof v === 'object') ? (v.label || v.value) : v;
      return `<option value="${value}">${label}</option>`;
    }).join('');
  if (prev && [...sel.options].some(o => o.value === prev)) sel.value = prev;
}

window.initConsultationForm = initConsultationForm;


/* ---- Today's Visits quick picker modal on New Consultation ---- */
const TODAY_VISITS_CONSULT_STATE = {
  filter: 'all',
  rows: null,          /* live mode: today's PF queue from the backend */
  search: [],          /* live mode: register search hits */
  searchQ: ''
};

function wireTodayVisitsConsultModal() {
  const openBtn = document.getElementById('openTodayVisitsConsultModal');
  const changeBtn = document.getElementById('changeConsultClientBtn');
  const modal = document.getElementById('todayVisitsConsultModal');
  const closeBtn = document.getElementById('closeTodayVisitsConsultModal');
  const closeFooterBtn = document.getElementById('closeTodayVisitsConsultModalFooter');

  if (!modal) return;

  const live = () => window.FP_API && FP_API.mode !== 'static';
  const openModal = () => {
    TODAY_VISITS_CONSULT_STATE.filter = 'all';
    document.getElementById('today-picker-search-wrap')?.classList.toggle('hidden', !live());
    renderTodayVisitsConsultModal();
    modal.classList.add('open');
    if (live()) {
      /* the demo array in data.js is never a valid client inside Medisoft:
         load the real PF queue for today */
      FP_API.getTodayVisits().then(rows => {
        TODAY_VISITS_CONSULT_STATE.rows = Array.isArray(rows) ? rows : [];
        renderTodayVisitsConsultModal();
      }).catch(() => { TODAY_VISITS_CONSULT_STATE.rows = []; renderTodayVisitsConsultModal(); });
    }
  };
  const searchInput = document.getElementById('today-picker-search');
  if (searchInput && !searchInput.dataset.bound) {
    searchInput.dataset.bound = '1';
    let timer = null;
    searchInput.addEventListener('input', () => {
      window.clearTimeout(timer);
      const q = searchInput.value.trim();
      timer = window.setTimeout(() => {
        TODAY_VISITS_CONSULT_STATE.searchQ = q;
        if (q.length < 2) { TODAY_VISITS_CONSULT_STATE.search = []; renderTodayVisitsConsultModal(); return; }
        FP_API.searchAllPatients(q).then(hits => {
          if (searchInput.value.trim() !== q) return;
          TODAY_VISITS_CONSULT_STATE.search = (hits || []).map(c => ({
            patientId: c.patientId, upid: c.upid || c.id, name: c.name, age: c.age, sex: c.sex,
            contact: c.phone, type: 'search', serviceStatus: c.status ? 'FP: ' + c.status : 'Register'
          }));
          renderTodayVisitsConsultModal();
        }).catch(() => {});
      }, 250);
    });
  }

  const closeModal = () => modal.classList.remove('open');

  openBtn?.addEventListener('click', openModal);
  changeBtn?.addEventListener('click', openModal);
  closeBtn?.addEventListener('click', closeModal);
  closeFooterBtn?.addEventListener('click', closeModal);

  modal.addEventListener('click', (event) => {
    if (event.target === modal) closeModal();
  });

  document.querySelectorAll('#today-picker-filters .today-picker-filter').forEach((btn) => {
    btn.addEventListener('click', () => {
      TODAY_VISITS_CONSULT_STATE.filter = btn.dataset.filter || 'all';
      renderTodayVisitsConsultModal();
    });
  });

  document.getElementById('today-picker-list')?.addEventListener('click', (event) => {
    const row = event.target.closest('[data-today-visit-upid]');
    if (!row) return;
    selectTodayVisitForConsultation(row.dataset.todayVisitUpid);
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && modal.classList.contains('open')) closeModal();
  });

  renderTodayVisitsConsultModal();
}

/* The picker's rows: the backend queue inside Medisoft, the demo array in
   the standalone copy. */
function todayPickerVisits() {
  if (window.FP_API && FP_API.mode !== 'static') return TODAY_VISITS_CONSULT_STATE.rows || [];
  return Array.isArray(window.FP_TODAY_VISITS) ? window.FP_TODAY_VISITS : [];
}

function renderTodayVisitsConsultModal() {
  const visits = todayPickerVisits();
  const total = visits.length;
  const serviced = visits.filter(v => normalizeServiceStatus(v.serviceStatus) === 'serviced').length;
  const percent = total ? Math.round((serviced / total) * 100) : 0;

  setConsultModalText('consult-today-count', total);
  setConsultModalText('today-picker-serviced-summary', `Serviced ${serviced} / ${total} Today's Visits`);
  setConsultModalText('today-picker-progress-label', `${percent}%`);

  const progressBar = document.getElementById('today-picker-progress-bar');
  if (progressBar) progressBar.style.width = `${percent}%`;

  const counts = {
    all: total,
    scheduled: visits.filter(v => v.type === 'scheduled').length,
    new_reg: visits.filter(v => v.type === 'new_reg').length,
    catchup: visits.filter(v => v.type === 'catchup').length
  };
  setConsultModalText('tv-modal-count-all', counts.all);
  setConsultModalText('tv-modal-count-scheduled', counts.scheduled);
  setConsultModalText('tv-modal-count-newreg', counts.new_reg);
  setConsultModalText('tv-modal-count-catchup', counts.catchup);

  document.querySelectorAll('#today-picker-filters .today-picker-filter').forEach((btn) => {
    btn.classList.toggle('active', btn.dataset.filter === TODAY_VISITS_CONSULT_STATE.filter);
  });

  let filtered = visits.filter(v => TODAY_VISITS_CONSULT_STATE.filter === 'all' || v.type === TODAY_VISITS_CONSULT_STATE.filter);
  const list = document.getElementById('today-picker-list');
  if (!list) return;

  const live = window.FP_API && FP_API.mode !== 'static';
  const searching = live && TODAY_VISITS_CONSULT_STATE.searchQ.length >= 2;
  if (searching) filtered = TODAY_VISITS_CONSULT_STATE.search;

  if (!filtered.length) {
    list.innerHTML = '<div class="today-picker-empty">' + (searching
      ? 'No patient in the register matches "' + escapeConsultHtml(TODAY_VISITS_CONSULT_STATE.searchQ) + '".'
      : (live && TODAY_VISITS_CONSULT_STATE.rows === null ? 'Loading today\'s PF queue...'
        : (live ? 'No client in the PF queue today - patients arrive here from reception / triage, or search the register below.'
                : 'No clients found in this visit group.'))) + '</div>';
    return;
  }

  list.innerHTML = filtered.map((v) => {
    const typeLabel = v.type === 'search' ? 'Register' : todayVisitTypeLabel(v.type);
    const statusLabel = v.serviceStatus || 'Waiting';
    const statusClass = `status-${normalizeServiceStatus(statusLabel)}`;
    return `
      <button class="today-picker-row" type="button" data-today-visit-upid="${escapeConsultHtml(v.upid)}" data-today-visit-pid="${escapeConsultHtml(String(v.patientId || ''))}">
        <div class="today-picker-client">
          <b>${escapeConsultHtml(v.name)}</b>
          <span>${escapeConsultHtml(v.upid)}</span>
        </div>
        <div class="today-picker-age">${escapeConsultHtml(String(v.age ?? '-'))} yrs</div>
        <div><span class="today-picker-tag">${escapeConsultHtml(typeLabel)}</span></div>
        <div><span class="today-picker-status ${statusClass}">${escapeConsultHtml(statusLabel)}</span></div>
        <div class="today-picker-action">Open Consultation</div>
      </button>`;
  }).join('');
}

function selectTodayVisitForConsultation(upid) {
  const pool = todayPickerVisits().concat(TODAY_VISITS_CONSULT_STATE.search || []);
  const visit = pool.find(v => v.upid === upid);
  if (!visit) return;
  /* openConsultationFor carries the Medisoft identity (patientId, visitCode)
     and runs the entry-point plumbing (triage prefill, draft guard) */
  if (typeof openConsultationFor === 'function') openConsultationFor(visit);
  else setConsultationClient(visit);
  document.getElementById('todayVisitsConsultModal')?.classList.remove('open');
  /* Land on stage 1 - Vitals & Trends - not on the old first pane. */
  if (typeof activateStage === 'function') activateStage('vitals');
}

/* ---- Active consultation client ------------------------------------------
   The context bar at the top of the consultation page is the single source
   of truth for WHO the consultation is about. Every entry point that opens
   a consultation for a specific patient goes through openConsultationFor(). */
function setConsultationClient(c) {
  /* Medisoft identity for the backend payload (null for demo clients) */
  window.FP_CURRENT_PATIENT_ID = c.patientId || null;
  /* Trends and the "last recorded" chip belong to the OLD client - drop them
     now, so a switch can never leave one client's history under another's name.
     The stage re-fetches the moment it is opened. */
  if (window.FP_VITALS) FP_VITALS.reset();
  if (window.FP_DIAGNOSES) FP_DIAGNOSES.reset();
  if (window.FP_COMPLAINTS) FP_COMPLAINTS.reset();
  loadConsultAddress(window.FP_CURRENT_PATIENT_ID, c.residence);
  if (typeof setMethodSaveStatus === 'function') setMethodSaveStatus('');
  window.FP_CURRENT_VISIT_CODE = c.visitCode || null;
  setConsultModalText('consult-client-upid', c.upid || c.id || '-');
  setConsultModalText('consult-client-name', c.name || '-');
  /* The Medisoft id and the bar's colour both follow the client - update them
     here rather than waiting for the next form change to notice. */
  if (typeof syncConsultIdentityChips === 'function') syncConsultIdentityChips();
  setConsultModalText('consult-client-sex-age', `${todayVisitSexLabel(c.sex || 'F')} · ${c.age ?? '-'} yrs`);
  setConsultModalText('consult-client-phone', c.contact || c.phone || '-');
  const avatar = document.querySelector('#page-consultation .client-context-bar .ava-lg');
  if (avatar) avatar.textContent = initialsFromClientName(c.name || '');
  /* Sync the visit phone field with the selected client */
  const phoneInput = document.getElementById('visit-phone');
  if (phoneInput) phoneInput.value = c.contact || c.phone || '';
  /* Eligibility row C13 follows the client, not the form - fetch it now.
     Runs after clearAllEligAnswers() in every entry path, so it never
     resurrects a previous client's answer. */
  refreshHivStatusPrefill();
}

/* =============================================================================
   Reopening an abandoned consultation on the day it belongs to
   -----------------------------------------------------------------------------
   "Continue consultation" on the Started-not-finished list must reopen the visit
   on its OWN date, not today. The consultation date is not a label: it keys the
   vitals read and write, the diagnosis list, the lab request, the eligibility
   answers and the completed consultation itself. Resuming a visit from last
   Tuesday on today's date would file it under the wrong day, count it in the
   wrong HMIS month, and - worst - show the nurse an EMPTY eligibility matrix,
   because those 33 answers are stored against the original date. She would
   reasonably conclude the work was lost and do it again.
   ============================================================================= */
function applyResumeDate(iso) {
  if (!/^\d{4}-\d{2}-\d{2}$/.test(String(iso || ''))) return;
  const el = document.getElementById('consult-date');
  if (!el) return;
  el.value = iso;
  /* One dispatch drives everything bound to the date: the context bar, the
     method history's "this visit" marker, the lab request card and the
     eligibility answers. */
  el.dispatchEvent(new Event('change', { bubbles: true }));
  if (typeof syncConsultContextDate === 'function') syncConsultContextDate();
  /* These two read the date rather than listening for it. */
  if (window.FP_VITALS && FP_VITALS.loadForDate) FP_VITALS.loadForDate(iso);
  if (window.FP_DIAGNOSES) FP_DIAGNOSES.load(true);
  if (window.FP_COMPLAINTS) FP_COMPLAINTS.load(true);
}
window.applyResumeDate = applyResumeDate;

/* =============================================================================
   Pick the date a FRESH visit's data should be recorded under
   -----------------------------------------------------------------------------
   "Start consultation" used to always open on today, silently. A visit
   entered late - exactly what the client list's "Overdue" rows describe -
   needs its own date: the consultation date keys the vitals read and write,
   the chief complaint, the diagnosis list, the lab request, the eligibility
   answers, the method decision and billing, and the completed consultation
   itself (see applyResumeDate above). Asking once, up front, is what makes
   every tab agree with the visit it actually belongs to, instead of a nurse
   discovering afterwards that half of it saved under today by default.

   Resuming an already-dated draft (row-resume: "Continue consultation") is
   NEVER routed through this - the caller already knows the date, and asking
   again there would only relitigate a decision already made.
   ============================================================================= */
function promptConsultDate(clientName) {
  return new Promise(resolve => {
    const today = new Date().toISOString().slice(0, 10);
    const overlay = document.createElement('div');
    overlay.className = 'modal-overlay open fp-confirm-overlay';
    overlay.innerHTML =
      '<div aria-label="Visit date" aria-modal="true" class="modal fp-confirm" role="dialog">' +
        '<div class="modal-header">' +
          '<div><div class="pat-name">Which date is this visit for?</div></div>' +
          '<button class="close-btn" data-consult-date="cancel" type="button">✕</button>' +
        '</div>' +
        '<div class="modal-body"><div class="modal-content fp-confirm-body">' +
          (clientName
            ? '<p>Everything recorded for <b>' + escapeConsultHtml(clientName) +
              '</b> in this consultation - vitals, chief complaint, diagnoses, labs, eligibility, the method decision and billing - is filed under this date.</p>'
            : '') +
          '<div class="field"><label for="consult-date-prompt-input">Visit date</label>' +
          '<input id="consult-date-prompt-input" max="' + today + '" type="date" value="' + today + '"></div>' +
        '</div></div>' +
        '<div class="modal-footer">' +
          '<button class="btn" data-consult-date="cancel" type="button">Cancel</button>' +
          '<button class="btn btn-blue" data-consult-date="ok" type="button">Continue</button>' +
        '</div>' +
      '</div>';
    function close(value) {
      overlay.remove();
      document.removeEventListener('keydown', onKey);
      resolve(value);
    }
    function onKey(e) { if (e.key === 'Escape') close(null); }
    overlay.addEventListener('click', e => {
      if (e.target === overlay) { close(null); return; }
      const b = e.target.closest('[data-consult-date]');
      if (!b) return;
      if (b.dataset.consultDate === 'cancel') { close(null); return; }
      const input = overlay.querySelector('#consult-date-prompt-input');
      const val = input && /^\d{4}-\d{2}-\d{2}$/.test(input.value) ? input.value : today;
      close(val);
    });
    document.addEventListener('keydown', onKey);
    document.body.appendChild(overlay);
    overlay.querySelector('#consult-date-prompt-input')?.focus();
  });
}
window.promptConsultDate = promptConsultDate;

function openConsultationFor(raw) {
  const c = {
    upid: raw.upid || raw.id || '-',
    name: raw.name || '-',
    age:  raw.age,
    sex:  raw.sex || 'F',
    contact: raw.contact || raw.phone || '',
    patientId: raw.patientId || null,   /* Medisoft patients.patient_id */
    visitCode: raw.visitCode || null,   /* clientts.visits code for today */
    residence: raw.residence || null,   /* province/district/sector/cell/village */
    /* Resuming an abandoned visit: the date it BELONGS to, not today. */
    consultDate: raw.consultDate || null
  };
  const currentUpid = document.getElementById('consult-client-upid')?.textContent || '';
  const proceed = () => {
    setConsultationClient(c);
    if (typeof showFpPage === 'function') showFpPage('Consultation');
    if (typeof activateStage === 'function') activateStage('vitals');
    /* AFTER the reset and the page switch: resetConsultationEditableFields()
       re-applies applyLiveDateDefaults(), which would put today back. */
    if (c.consultDate) applyResumeDate(c.consultDate);
  };
  /* Same client already open -> just navigate, keep any in-progress work. The
     resume date still has to be applied: she may be open on today's form while
     the visit being resumed is last Tuesday's. */
  if (c.upid === currentUpid) {
    if (typeof showFpPage === 'function') showFpPage('Consultation');
    if (c.consultDate) applyResumeDate(c.consultDate);
    return;
  }
  /* Different client: protect an unfinished draft that belongs to someone else */
  let draft = null;
  try { draft = JSON.parse(localStorage.getItem(CONSULT_DRAFT_KEY) || 'null'); } catch (e) {}
  const startFresh = () => {
    const begin = () => {
      resetConsultationEditableFields();
      clearConsultDraft();
      if (typeof clearAllEligAnswers === 'function') clearAllEligAnswers();
      proceed();
    };
    /* A fresh visit with no date already decided (i.e. not a resumed draft -
       those always arrive with c.consultDate set and skip this): ask once,
       up front. Cancelling leaves c.consultDate unset, so the form falls back
       to its own default (today), exactly as it did before this prompt
       existed - the prompt only ever adds a choice, never blocks one. */
    if (!c.consultDate) {
      promptConsultDate(c.name).then(picked => {
        if (picked) c.consultDate = picked;
        begin();
      });
      return;
    }
    begin();
  };
  /* a draft that belongs to nobody (no client loaded, or the prototype
     placeholder) never blocks opening a real client */
  const draftOwner = draft && draft.client && draft.client !== '-' && draft.client !== FP_PLACEHOLDER_UPID ? draft.client : null;
  if (draftOwner && draftOwner !== c.upid && typeof fpConfirm === 'function') {
    fpConfirm({
      title: 'Switch client?',
      bodyHtml: 'An unfinished consultation draft exists for <b>' + (draft.name || draft.client) + '</b>.' +
        '<br>Opening <b>' + c.name + '</b> will discard that draft and start a fresh form.',
      confirmLabel: 'Discard draft & open ' + c.name,
      tone: 'success'
    }).then(yes => { if (yes) startFresh(); });
    return;
  }
  startFresh();
}
window.openConsultationFor = openConsultationFor;
window.setConsultationClient = setConsultationClient;

function setConsultModalText(id, text) {
  const node = document.getElementById(id);
  if (node) node.textContent = text;
}

function todayVisitTypeLabel(type) {
  if (type === 'scheduled') return 'Scheduled';
  if (type === 'new_reg') return 'New Registration';
  if (type === 'catchup') return 'Catch-up';
  return 'Visit';
}

function todayVisitSexLabel(sex) {
  if (sex === 'F') return 'Female';
  if (sex === 'M') return 'Male';
  return '-';
}

function normalizeServiceStatus(status) {
  return String(status || 'Waiting').toLowerCase().replace(/\s+/g, '-');
}

function initialsFromClientName(name) {
  return String(name || 'Client')
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map(part => part.charAt(0).toUpperCase())
    .join('') || 'CL';
}

function escapeConsultHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}



/* ---- Nurse-first consultation UX: conditional visibility, validation, and actions ---- */
function wireConsultationSmartSkips() {
  const pathSelect = document.getElementById('vasec-tubal');
  const pathHint = document.getElementById('consult-path-hint');
  const pregnancyStatus = document.getElementById('pregnancy-status');
  const pregnancyAlert = document.getElementById('pregnancy-status-alert');

  const applyPathHint = () => {
    if (!pathHint) return;
    const value = pathSelect?.value || '';
    pathHint.classList.remove('selected-permanent', 'selected-reversible');
    if (value === 'Yes') {
      pathHint.classList.add('selected-permanent');
      pathHint.textContent = 'Permanent-method path opened: complete method choice, clinical risk screening, counseling, and relevant history.';
    } else if (value === 'No') {
      pathHint.classList.add('selected-reversible');
      pathHint.textContent = 'Reversible-method path opened: complete reproductive context, utilization history, examination, and method decision.';
    } else {
      pathHint.textContent = 'Select whether this is a permanent-method consultation to reveal the correct clinical path.';
    }
  };

  const applyPregnancyAlert = () => {
    if (!pregnancyAlert || !pregnancyStatus) return;
    const value = pregnancyStatus.value;
    const needsReview = value === 'Pregnant' || value === 'Unknown';
    pregnancyAlert.classList.toggle('hidden', !needsReview);
  };

  wireAbortionToggle();
  wirePreviousUtilizationToggle('prev-util', 'prev-util-details');
  wirePreviousUtilizationToggle('prev-util-2', 'prev-util-details-2');

  pathSelect?.addEventListener('change', () => {
    applyPathHint();
    refreshConsultationCompletionState();
  });
  pregnancyStatus?.addEventListener('change', () => {
    applyPregnancyAlert();
    refreshConsultationCompletionState();
  });

  applyPathHint();
  applyPregnancyAlert();
}

/* "Last abortion" used to be a bare date box, which cannot answer the question
   it is asked: an empty box means BOTH "she has never had one" and "nobody
   asked". The Yes/No answer is the clinical fact and is what gets stored; the
   date is a detail that only exists when the answer is Yes.

   Clearing on "No" is deliberate - a date left over from "Yes" would be filed
   beside an answer that contradicts it. It does NOT clear while loadObstetric()
   is prefilling: that dispatches a synthetic 'change' to drive the matrix and
   the alerts, and it must never erase what is already on file. */
function wireAbortionToggle() {
  const sel  = document.getElementById('obs-had-abortion');
  const wrap = document.getElementById('obs-last-abortion-field');
  const date = document.getElementById('obs-last-abortion');
  if (!sel || !wrap || !date) return;

  const apply = (mayClear) => {
    const show = sel.value === 'Yes';
    wrap.classList.toggle('hidden', !show);
    if (!show) {
      date.classList.remove('obs-missing');
      if (mayClear && date.value) {
        date.value = '';
        /* The on-file card's "unsaved" flags read the live fields. */
        date.dispatchEvent(new Event('change', { bubbles: true }));
      }
    }
  };

  sel.addEventListener('change', () => apply(!CONSULT_OBS_PREFILLING));
  apply(false);
}

function wirePreviousUtilizationToggle(selectId, panelId) {
  const select = document.getElementById(selectId);
  const panel = document.getElementById(panelId);
  if (!select || !panel) return;

  const apply = () => {
    const show = select.value === 'Yes';
    panel.classList.toggle('hidden', !show);
    panel.querySelectorAll('input, select, textarea').forEach(control => {
      if (!show) control.classList.remove('validation-error');
    });
    refreshConsultationCompletionState();
  };

  select.addEventListener('change', apply);
  apply();
}

function wireConsultationActions() {
  const page = document.getElementById('page-consultation');
  if (!page) return;

  /* Guard: initConsultationForm runs at boot AND on every visit to this page.
     Without this, each visit stacks another listener on the action buttons -
     e.g. one click on "Complete" would open several stacked confirm dialogs. */
  if (page.dataset.actionsBound) { refreshConsultationCompletionState(); return; }
  page.dataset.actionsBound = '1';

  page.addEventListener('input', (event) => {
    const field = event.target.closest('.field');
    if (field) clearConsultFieldError(field);
    refreshConsultationCompletionState();
  });

  page.addEventListener('change', (event) => {
    const field = event.target.closest('.field');
    if (field) clearConsultFieldError(field);
    refreshConsultationCompletionState();
  });

  document.getElementById('consult-save-draft-btn')?.addEventListener('click', () => {
    saveConsultDraft();
    showConsultationToast('Draft saved on this computer - safe to close or switch pages.', 'success');
  });

  document.getElementById('consult-reset-btn')?.addEventListener('click', () => {
    resetConsultationEditableFields();
    clearConsultDraft();
    if (typeof clearAllEligAnswers === 'function') clearAllEligAnswers();
    /* 7 Dec 2026: the reset fires `change` on every field, which scheduled the method and plan autosaves - and
       those then sent the EMPTY form, wiping her saved method and plan from her record. Cancel them: a reset
       clears the screen, never her file. */
    window.clearTimeout(CONSULT_METHOD_SAVE_TIMER);
    window.clearTimeout(CONSULT_PLAN_SAVE_TIMER);
    /* 7 Dec 2026: what is saved on her record stays on screen - the reset clears what was typed, not her file */
    if (typeof applyMethodPlan === 'function' && window.FP_CURRENT_PATIENT_ID) {
      setTimeout(() => { applyMethodPlan(); if (typeof renderMethodPlanOnFile === 'function') renderMethodPlanOnFile(); refreshConsultationCompletionState(); }, 0);
    }
    showConsultationToast('Consultation form reset - the saved draft was discarded.', 'info');
    refreshConsultationCompletionState();
  });

  /* Validation summary jumps to the first missing field */
  document.getElementById('consult-validation-summary')?.addEventListener('click', () => {
    jumpToFirstMissingField();
  });

  document.getElementById('consult-complete-btn')?.addEventListener('click', () => {
    const missing = validateConsultationRequiredFields({ showErrors: true });
    if (missing.length) {
      jumpToFirstMissingField();
      showConsultationToast(`Complete ${missing.length} required field${missing.length === 1 ? '' : 's'} before finalizing.`, 'info');
      refreshConsultationCompletionState();
      return;
    }
    openCompletionSummary();
  });

  refreshConsultationCompletionState();
}

function jumpToFirstMissingField() {
  const missing = validateConsultationRequiredFields({ showErrors: true });
  if (!missing.length) return;
  const first = missing[0];
  const pane = first.closest('.fp-form-pane');
  if (pane?.dataset.tab) activateStage(stageOfPane(pane.dataset.tab));
  if (CONSULT_VIEW_MODE === 'focus') {
    const pairs = stageSectionPairs(activeStageKey());
    const i = pairs.findIndex(p => p.body.contains(first));
    if (i > -1) showFocusSection(activeStageKey(), i);
  }
  expandSectionFor(first);
  first.scrollIntoView({ behavior: 'smooth', block: 'center' });
  first.querySelector('input, select, textarea')?.focus({ preventScroll: true });
}

/* ---- Completion summary (digital "signature moment" before finalizing) ---- */
function openCompletionSummary() {
  const val = id => document.getElementById(id)?.value || '-';
  const txt = id => document.getElementById(id)?.textContent || '-';
  const path = document.getElementById('vasec-tubal')?.value === 'Yes' ? 'Permanent method' : 'Reversible method';
  const pregnancy = document.getElementById('pregnancy-status')?.value || '-';
  const nDiag = document.querySelectorAll('#diagnosis-body tr:not(.no-data)').length;
  const nDrugs = document.querySelectorAll('#drug-body tr:not(.no-data)').length;
  const nFu = document.querySelectorAll('#fu-list-body tr:not(.no-data):not(.fu-history)').length;
  const fmtD = (typeof fmtDate === 'function') ? fmtDate : (x => x);

  const body =
    'Review the consultation before finalizing - this is the record that will feed the register and the HMIS report.' +
    '<div class="confirm-summary">' +
      `<div><span>Client</span><b>${txt('consult-client-name')} · ${txt('consult-client-upid')}</b></div>` +
      `<div><span>Consultation path</span><b>${path}</b></div>` +
      `<div><span>Pregnancy status</span><b>${pregnancy}</b></div>` +
      `<div><span>Chosen method (client)</span><b>${val('chosen-method')}${(function(){ const p = document.getElementById('method-product'); const t = p && p.value ? p.options[p.selectedIndex].text : ''; return t ? ' - ' + t : ''; })()}</b></div>` +
      `<div><span>Method offered</span><b>${val('method-offered')}</b></div>` +
      `<div><span>Initiation date</span><b>${fmtD(val('method-init-date'))}</b></div>` +
      `<div><span>First appointment</span><b>${fmtD(val('first-appt-date'))}</b></div>` +
      `<div><span>Diagnoses / drugs / follow-ups</span><b>${nDiag} / ${nDrugs} / ${nFu}</b></div>` +
      billingSummaryLine() +
    '</div>';

  if (typeof fpConfirm === 'function') {
    fpConfirm({ title: 'Complete consultation', bodyHtml: body, confirmLabel: 'Complete consultation', tone: 'success' })
      .then(yes => {
        if (!yes) return;
        if (!window.FP_API) return;

        /* Persist through the data-access layer: queued locally in static
           mode, POSTed to api/consultations.php once the backend is live.

           Everything below used to run the moment the POST was FIRED, not when
           it came back: a save that failed still told the nurse "completed and
           recorded", marked the stepper done, and - worst of it - cleared the
           local draft, so the consultation was gone from the browser as well as
           missing from the register. The draft is now the safety net it was
           meant to be: it survives until the server confirms the write. */
        const btn = document.getElementById('consult-complete-btn');
        if (btn) { btn.disabled = true; }
        showConsultationToast('Saving consultation...', 'info');

        FP_API.saveConsultation(FP_API.collectConsultationPayload())
          .then(() => {
            showConsultationToast('Consultation completed and recorded.', 'success');
            document.querySelectorAll('#consult-stepper .stage').forEach(s => s.classList.add('completed'));
            clearConsultDraft();
            refreshConsultationCompletionState();
            /* Show the row that was just written. The method decision is now a
               fact in fp_consultations; "Method on file" is where it lives from
               here on, and re-reading it is also the cheapest honest proof to
               the nurse that the save landed. */
            if (typeof loadMethodOnFile === 'function') loadMethodOnFile(true);
            /* 7 Dec 2026: done - back to the FP List (refreshed, so she shows her new status), after a moment to
               read the confirmation. Only on a confirmed save: a failed one stays here with the work kept. */
            if (typeof showFpPage === 'function') {
              window.setTimeout(() => {
                showFpPage('FpList');
                if (typeof showToast === 'function') showToast('Consultation completed and recorded.', 'success');
              }, 1200);
            }
          })
          .catch(err => {
            showConsultationToast('NOT saved: ' + (err && err.message ? err.message : 'the server rejected it') +
              ' - your work is kept, try Complete consultation again.', 'error');
          })
          .then(() => { if (btn) btn.disabled = false; });
      });
  }
}

/* Billing line for the completion summary (billing.js). Warns when acts were
   ticked but never confirmed - completing does NOT bill by itself. */
function billingSummaryLine() {
  if (!window.FP_BILLING || !window.FP_API || FP_API.mode === 'static') return '';
  const b = FP_BILLING.summary();
  if (!b.billed && !b.selected) return '';
  let txt = b.billed + ' item' + (b.billed === 1 ? '' : 's') + ' on the invoice';
  if (b.selected) txt += ' - <span style="color:var(--warning)">' + b.selected + ' selected but NOT yet billed</span>';
  return '<div><span>Billing</span><b>' + txt + '</b></div>';
}

function consultationRequiredFields() {
  const page = document.getElementById('page-consultation');
  if (!page) return [];
  return [...page.querySelectorAll('.field')].filter(field => {
    const requiredLabel = field.querySelector('label.req');
    const control = field.querySelector('input, select, textarea');
    return requiredLabel && control && isConsultFieldRelevant(field);
  });
}

function isConsultFieldRelevant(field) {
  let node = field;
  while (node && node.id !== 'page-consultation') {
    if (node.classList?.contains('hidden')) return false;
    node = node.parentElement;
  }
  return true;
}

function requiredControlValue(field) {
  const control = field.querySelector('input, select, textarea');
  if (!control) return '';
  if (control.type === 'checkbox') return control.checked ? 'checked' : '';
  /* A radio button's value attribute is always set - what matters is whether
     any button in the group is checked. */
  if (control.type === 'radio') {
    return field.querySelector('input[type="radio"]:checked') ? 'checked' : '';
  }
  return String(control.value || '').trim();
}

function validateConsultationRequiredFields({ showErrors = false } = {}) {
  const fields = consultationRequiredFields();
  const missing = fields.filter(field => !requiredControlValue(field));

  fields.forEach(field => {
    const invalid = missing.includes(field);
    if (showErrors && invalid) setConsultFieldError(field, 'Required before completion.');
    if (!invalid) clearConsultFieldError(field);
  });

  return missing;
}

function setConsultFieldError(field, message) {
  field.classList.add('has-validation-error');
  let note = field.querySelector('.field-error-message');
  if (!note) {
    note = document.createElement('div');
    note.className = 'field-error-message';
    field.appendChild(note);
  }
  note.textContent = message;
}

function clearConsultFieldError(field) {
  field.classList.remove('has-validation-error');
  field.querySelector('.field-error-message')?.remove();
}

function refreshConsultationCompletionState() {
  /* The context bar's date is bound to the input's `change` event, which never
     fires for a value set by code - a reset, a draft restore, a prefill. That
     let the bar and the field drift apart and show two different days at once,
     which is worse than either being wrong on its own: the nurse trusts the
     bar while the panels obey the field. This runs on every refresh, so the bar
     can no longer sit stale for more than one interaction. */
  if (typeof syncConsultContextDate === 'function') syncConsultContextDate();
  if (typeof syncConsultIdentityChips === 'function') syncConsultIdentityChips();
  const missing = validateConsultationRequiredFields({ showErrors: false });
  const summary = document.getElementById('consult-validation-summary');
  const completeBtn = document.getElementById('consult-complete-btn');

  if (summary) {
    const total = consultationRequiredFields().length;
    const done = total - missing.length;
    const pct = total ? Math.round((done / total) * 100) : 100;
    summary.classList.toggle('ready', missing.length === 0);
    summary.classList.toggle('error', missing.length > 0);
    summary.setAttribute('title', missing.length ? 'Click to jump to the next missing field' : '');
    summary.innerHTML =
      `<div class="vs-top">` +
        (missing.length
          ? `<span class="vs-count">${missing.length}</span><span class="vs-text"><b>required field${missing.length === 1 ? '' : 's'} left</b> · ${done}/${total} done - click to jump to the next one</span>`
          : `${typeof fpIcon === 'function' ? fpIcon('check', 16) : '✓'}<span class="vs-text"><b>All ${total} required fields complete</b> - ready to finalize</span>`) +
      `</div>` +
      `<div class="vs-bar"><span style="width:${pct}%"></span></div>`;
  }

  if (completeBtn) {
    completeBtn.dataset.ready = missing.length === 0 ? 'true' : 'false';
    completeBtn.setAttribute('aria-describedby', 'consult-validation-summary');
  }

  updateConsultationTabCompletion();
}

function updateConsultationTabCompletion() {
  /* Per-stage badges: amber count of missing required fields, or a green check. */
  CONSULT_STAGES.forEach(stage => {
    const host = document.querySelector(`[data-stage-state="${stage.key}"]`);
    const stepBtn = document.querySelector(`#consult-stepper .stage[data-stage="${stage.key}"]`);
    if (!host) return;
    let required = [], missing = [];
    stage.panes.forEach(paneKey => {
      const pane = document.querySelector(`#page-consultation .fp-form-pane[data-tab="${paneKey}"]`);
      if (!pane) return;
      [...pane.querySelectorAll('.field')].forEach(field => {
        if (field.querySelector('label.req') && field.querySelector('input, select, textarea') && isConsultFieldRelevant(field)) {
          required.push(field);
          if (!requiredControlValue(field)) missing.push(field);
        }
      });
    });
    /* Vitals & Trends carries no label.req field: BP and weight are clinically
       expected but not gate-keepers for finalising the consultation, so making
       them formally required would change what "Complete Consultation" means.
       The stage still needs a done state, or the first connector in the
       stepper could never turn green - so it reports on the measurements
       themselves rather than on a required-field count. */
    /* Vitals are saved explicitly, so a full set of numbers on screen is not
       the same as a recorded one: an all-fields-entered stage must not show a
       green check while the save is still pending, or a nurse could leave the
       stage believing the reading was filed. Missing fields fall through to
       the ordinary amber count; complete-but-unsaved gets its own marker. */
    if (stage.key === 'vitals' && !missing.length) {
      const unsaved = !!(window.FP_VITALS && FP_VITALS.isDirty && FP_VITALS.isDirty());
      host.innerHTML = unsaved
        ? `<span class="stage-badge warn" title="Vital signs not saved yet - press Save vital signs">!</span>`
        : `<span class="stage-badge done" title="Vital signs saved to the patient file">${typeof fpIcon === 'function' ? fpIcon('check', 12) : '✓'}</span>`;
      stepBtn?.classList.toggle('completed', !unsaved);
      return;
    }
    if (missing.length > 0) {
      host.innerHTML = `<span class="stage-badge warn" title="${missing.length} required field(s) missing">${missing.length}</span>`;
      stepBtn?.classList.remove('completed');
    } else if (required.length > 0) {
      host.innerHTML = `<span class="stage-badge done" title="All required fields complete">${typeof fpIcon === 'function' ? fpIcon('check', 12) : '✓'}</span>`;
      stepBtn?.classList.add('completed');
    } else {
      host.innerHTML = '';
      stepBtn?.classList.remove('completed');
    }
  });
  /* Per-section status chips on collapsible headers */
  document.querySelectorAll('#page-consultation .form-section-title.collapsible').forEach(t => {
    const body = t.nextElementSibling;
    if (!body || !body.classList.contains('section-body')) return;
    let req = 0, miss = 0;
    body.querySelectorAll('.field').forEach(f => {
      if (f.querySelector('label.req') && f.querySelector('input, select, textarea') && isConsultFieldRelevant(f)) {
        req++;
        if (!requiredControlValue(f)) miss++;
      }
    });
    let chip = t.querySelector('.sec-state');
    if (!chip) {
      chip = document.createElement('span');
      chip.className = 'sec-state';
      const chev = t.querySelector('.sec-chevron');
      if (chev) t.insertBefore(chip, chev); else t.appendChild(chip);
    }
    if (miss > 0) {
      chip.className = 'sec-state warn';
      chip.textContent = miss + ' missing';
    } else if (req > 0) {
      chip.className = 'sec-state done';
      chip.innerHTML = (typeof fpIcon === 'function' ? fpIcon('check', 11) : '✓') + ' complete';
    } else {
      chip.className = 'sec-state';
      chip.textContent = '';
    }
  });

  /* Progress line: connectors turn green once the stage before them is complete */
  var stageEls = [...document.querySelectorAll('#consult-stepper .stage')];
  document.querySelectorAll('#consult-stepper .stage-connector').forEach((c, i) => {
    c.classList.toggle('done', !!stageEls[i]?.classList.contains('completed'));
  });
}

/* THE HIDDEN-INPUT RESET TRAP.
   For <input type="hidden">, the `value` IDL attribute REFLECTS the content
   attribute - unlike a text input, where .value is a separate property. So
   `hidden.value = 'Yes'` rewrites the HTML attribute, defaultValue becomes
   'Yes' too, and `control.value = control.defaultValue` - the line the reset
   relies on - restores the value it was supposed to clear. A hidden input
   could never be reset at all.

   That is not cosmetic. #vasec-tubal is the consultation PATHWAY, and
   #accompanied-by opens the partner block. After a client switch the new
   client silently inherited the previous one's pathway: the "Yes - Permanent
   method" card still ticked, the permanent-method blocks still open, and
   `pathway: 'permanent'` on its way into HER fp_consultations row - while the
   pathway question itself was hidden again (it only appears once a
   consultation type is picked), so the nurse could not see it, let alone
   correct it.

   So record the real pristine value once, at load, before anything can touch
   it, and reset to that. */
function captureHiddenPristineValues() {
  document.querySelectorAll('#page-consultation input[type="hidden"]').forEach(h => {
    /* Once only: initConsultationForm() re-runs every time the page is opened,
       and re-capturing would freeze whatever the nurse had just chosen. */
    if (!('pristine' in h.dataset)) h.dataset.pristine = h.value || '';
  });
}

function resetConsultationEditableFields() {
  const page = document.getElementById('page-consultation');
  if (!page) return;

  /* Suspend autosave: the reset dispatches many synthetic change events,
     and the debounced save must not resurrect a draft for a wiped form. */
  CONSULT_AUTOSAVE_SUSPENDED = true;
  window.clearTimeout(CONSULT_AUTOSAVE_TIMER);
  /* All synthetic dispatches in this reset are synchronous, so releasing on
     the next macrotask is enough - real user input afterwards saves normally. */
  window.setTimeout(function(){ CONSULT_AUTOSAVE_SUSPENDED = false; }, 0);

  page.querySelectorAll('input, select, textarea').forEach(control => {
    if (control.readOnly || control.disabled) return;
    if (control.type === 'checkbox' || control.type === 'radio') {
      control.checked = control.defaultChecked;
    } else if (control.tagName === 'SELECT') {
      control.selectedIndex = 0;
    } else if (control.type === 'hidden') {
      /* See captureHiddenPristineValues(): defaultValue is useless here. */
      control.value = control.dataset.pristine || '';
      /* These drive UI that nothing else re-reads - the Yes/No cards, the
         partner block, the permanent-method path - and none of it listens for
         anything but `change`. */
      control.dispatchEvent(new Event('change', { bubbles: true }));
    } else {
      /* Restore the pristine HTML default rather than blanking everything.
         NOTE: for the date fields that default is the PROTOTYPE'S frozen demo
         date (2026-05-17), which is why applyLiveDateDefaults() has to run
         again at the end of this function - see the comment there. */
      control.value = control.defaultValue || '';
    }
  });

  /* THE RESET PUTS THE PROTOTYPE'S FROZEN DATE BACK.
     `control.defaultValue` is the HTML attribute, and index.html ships
     value="2026-05-17" on the consultation date (the demo copy is built around
     that day). So every reset - and every client switch takes the "start fresh"
     path through here - silently rewound the consultation to 17/05/2026 in a
     live clinic.

     That is not cosmetic. The consultation date keys the vitals read and write,
     the diagnosis list, the labs and the saved consultation itself: a diagnosis
     recorded today at 2026-09-07 sat in diag_client under today's date while the
     form asked the database for 2026-05-17 and truthfully answered "nothing
     recorded". Re-apply the live defaults, which replace exactly those two demo
     dates with today and leave anything the nurse chose alone. */
  if (typeof applyLiveDateDefaults === 'function') applyLiveDateDefaults();
  /* The panels keyed by that date have to follow it. */
  if (window.FP_VITALS && FP_VITALS.loadForDate) FP_VITALS.loadForDate(
    document.getElementById('consult-date')?.value);
  if (window.FP_DIAGNOSES) FP_DIAGNOSES.load(true);
  if (window.FP_COMPLAINTS) FP_COMPLAINTS.load(true);

  page.querySelectorAll('.field').forEach(clearConsultFieldError);
  document.querySelectorAll('#consult-stepper .stage').forEach(s => s.classList.remove('completed'));
  document.getElementById('decision-lock-banner')?.classList.add('hidden');
  document.getElementById('method-caution-wrap')?.classList.add('hidden');
  document.getElementById('method-choice-note')?.classList.add('hidden');

  document.getElementById('cons-yes-block')?.classList.add('hidden');
  document.getElementById('cons-no-block')?.classList.add('hidden');
  document.getElementById('partner-block')?.classList.add('hidden');
  document.getElementById('discharge-fields')?.classList.add('hidden');
  document.getElementById('obs-last-abortion-field')?.classList.add('hidden');
  document.getElementById('prev-util-details')?.classList.add('hidden');
  document.getElementById('prev-util-details-2')?.classList.add('hidden');
  document.getElementById('pregnancy-status-alert')?.classList.add('hidden');

  const pathHint = document.getElementById('consult-path-hint');
  if (pathHint) {
    pathHint.classList.remove('selected-permanent', 'selected-reversible');
    pathHint.textContent = 'Select whether this is a permanent-method consultation to reveal the correct clinical path.';
  }

  /* Re-sync Yes/No button groups with their cleared hidden inputs */
  ['cons-type', 'vasec-tubal', 'accompanied-by'].forEach(id => {
    document.getElementById(id)?.dispatchEvent(new Event('change', { bubbles: true }));
  });

  activateTab('general');
}

function showConsultationToast(message, tone = 'info') {
  document.querySelector('#page-consultation .consult-action-toast')?.remove();
  const toast = document.createElement('div');
  toast.className = `consult-action-toast ${tone}`;
  toast.textContent = message;
  document.getElementById('page-consultation')?.appendChild(toast);
  window.setTimeout(() => toast.remove(), 2600);
}


/* =============================================================================
   PHASE 2 - Method decision wiring, eligibility auto-prefill, autosave/resume
   ============================================================================= */

/* ---- Method decision selects (options come from the matrix columns) ---- */
function populateMethodDecisionSelects() {
  ['chosen-method', 'method-offered'].forEach(id => {
    const sel = document.getElementById(id);
    if (!sel || sel.dataset.populated) return;
    const placeholder = sel.dataset.placeholder || '- Select method -';
    sel.innerHTML = `<option value="">${placeholder}</option>` +
      (window.METHOD_COLS || []).map(c => `<option value="${c.key}">${c.full}</option>`).join('');
    sel.dataset.populated = '1';
  });
}

/* ---- Product select (HMIS form XVIII splits three families by product) ----
   Follows the CHOSEN method: visible and required only for inj / imp / bar,
   with that family's products as options. Any other family hides it and
   clears it, so a stale product can never travel with a different method.
   `keep` lets a draft restore re-apply the saved product after the options
   exist (the restore sets values before change events fire). */
function syncMethodProduct(keep) {
  const wrap = document.getElementById('method-product-wrap');
  const sel  = document.getElementById('method-product');
  if (!wrap || !sel) return;
  const family = document.getElementById('chosen-method')?.value || '';
  const list = (window.FP_REF && FP_REF.products && FP_REF.products[family]) || null;
  if (!list) {
    wrap.classList.add('hidden');
    sel.innerHTML = '';
    sel.value = '';
    sel.dataset.family = '';
    return;
  }
  const wanted = keep || (sel.dataset.family === family ? sel.value : '');
  if (sel.dataset.family !== family) {
    sel.innerHTML = `<option value="">${sel.dataset.placeholder || '- Select product -'}</option>` +
      list.map(p => `<option value="${p.key}">${p.name}</option>`).join('');
    sel.dataset.family = family;
  }
  sel.value = list.some(p => p.key === wanted) ? wanted : '';
  wrap.classList.remove('hidden');
}
window.syncMethodProduct = syncMethodProduct;

/* Client-category radios travel with the CHOSEN method: they appear once a
   method is picked and clear when it is un-picked, so a category can never be
   saved against a consultation that has no method. */
function syncUserCategory() {
  const wrap = document.getElementById('user-category-wrap');
  if (!wrap) return;
  const hasMethod = !!(document.getElementById('chosen-method')?.value || '');
  wrap.classList.toggle('hidden', !hasMethod);
  if (!hasMethod) document.querySelectorAll('input[name="user_category"]').forEach(r => { r.checked = false; });
}
window.syncUserCategory = syncUserCategory;

/* ---- Decision section: verdict feedback + pregnancy lock ---- */
let CONSULT_VERDICTS = null;

function wireDecisionSection() {
  ['chosen-method', 'method-offered'].forEach(id => {
    const sel = document.getElementById(id);
    if (!sel || sel.dataset.decisionBound) return;
    sel.dataset.decisionBound = '1';
    sel.addEventListener('change', updateMethodChoiceFeedback);
    if (id === 'chosen-method') {
      sel.addEventListener('change', () => { syncMethodProduct(); syncUserCategory(); refreshConsultationCompletionState(); });
    }
  });
  const prod = document.getElementById('method-product');
  if (prod && !prod.dataset.decisionBound) {
    prod.dataset.decisionBound = '1';
    prod.addEventListener('change', refreshConsultationCompletionState);
  }
  syncMethodProduct();
  syncUserCategory();
  const eligText = document.getElementById('eligible-methods-text');
  if (eligText && !eligText.dataset.decisionBound) {
    eligText.dataset.decisionBound = '1';
    eligText.addEventListener('input', () => { eligText.dataset.userEdited = '1'; });
  }

  /* Matrix modal open/close */
  const eligModal = document.getElementById('eligModal');
  const openElig = () => eligModal?.classList.add('open');
  const closeElig = () => eligModal?.classList.remove('open');
  if (eligModal && !eligModal.dataset.bound) {
    eligModal.dataset.bound = '1';
    document.getElementById('open-elig-modal')?.addEventListener('click', openElig);
    document.getElementById('close-elig-modal')?.addEventListener('click', closeElig);
    document.getElementById('elig-modal-done')?.addEventListener('click', closeElig);
    eligModal.addEventListener('click', e => { if (e.target === eligModal) closeElig(); });
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape' && eligModal.classList.contains('open')) closeElig();
    });
  }

  /* Eligibility engine callback */
  window.onEligibilityChange = function(verdicts, answers) {
    CONSULT_VERDICTS = verdicts;
    renderInlineEligSummary(verdicts, answers);
    /* Auto-fill the eligible-methods textarea unless the nurse edited it */
    const box = document.getElementById('eligible-methods-text');
    if (box && !box.dataset.userEdited) {
      const names = verdicts.filter(v => v.eligible).map(v => v.full + (v.caution ? ' (caution)' : ''));
      box.value = names.length ? names.join(' | ') : '';
    }
    applyPregnancyLock(answers);
    updateMethodChoiceFeedback();
  };
}

function renderInlineEligSummary(verdicts, answers) {
  const panel = document.getElementById('elig-inline-verdict');
  const count = document.getElementById('elig-answer-count');
  if (count) count.textContent = Object.keys(answers || {}).length + ' / 33 criteria answered';
  if (!panel) return;
  const answered = Object.keys(answers || {}).length;
  if (!answered) {
    panel.innerHTML = '<span class="text-muted">No criteria answered yet - many rows answer themselves from the clinical form.</span>';
    return;
  }
  const ok = verdicts.filter(v => v.eligible && !v.caution);
  const caution = verdicts.filter(v => v.eligible && v.caution);
  const blocked = verdicts.filter(v => !v.eligible);
  const chips = (list, cls, reasonKey) => list.map(v => {
    const reasons = reasonKey && v[reasonKey] && v[reasonKey].length ? v[reasonKey].join(' · ') : v.full;
    return `<span class="method-chip ${cls}" title="${reasons.replace(/"/g, '&quot;')}">${v.label}</span>`;
  }).join('');
  panel.innerHTML =
    `<div class="verdict-group"><span class="verdict-label ok">Eligible</span><div class="verdict-chips">${ok.length ? chips(ok, 'chip-ok') : '<span class="text-muted">none</span>'}</div></div>` +
    `<div class="verdict-group"><span class="verdict-label warn">With caution</span><div class="verdict-chips">${caution.length ? chips(caution, 'chip-warn', 'cautionBy') : '<span class="text-muted">none</span>'}</div></div>` +
    `<div class="verdict-group"><span class="verdict-label bad">Not eligible</span><div class="verdict-chips">${blocked.length ? chips(blocked, 'chip-bad', 'blockedBy') : '<span class="text-muted">none</span>'}</div></div>`;
}

function applyPregnancyLock(answers) {
  const locked = !!(answers && answers['C15'] && answers['C15'].val === 'Y');
  document.getElementById('decision-lock-banner')?.classList.toggle('hidden', !locked);
  ['chosen-method', 'method-offered', 'method-init-date', 'first-appt-date', 'method-period'].forEach(id => {
    const c = document.getElementById(id);
    if (c) c.disabled = locked;
  });
  document.getElementById('decision-fields-2')?.classList.toggle('decision-locked', locked);
}

function updateMethodChoiceFeedback() {
  const note = document.getElementById('method-choice-note');
  const cautionWrap = document.getElementById('method-caution-wrap');
  if (!note) return;
  const verdictOf = key => (CONSULT_VERDICTS || []).find(v => v.key === key);
  const picks = ['chosen-method', 'method-offered']
    .map(id => ({ id, key: document.getElementById(id)?.value }))
    .filter(p => p.key);

  if (!picks.length || !CONSULT_VERDICTS) {
    note.classList.add('hidden');
    cautionWrap?.classList.add('hidden');
    return;
  }
  let worst = 'ok', msgs = [];
  picks.forEach(p => {
    const v = verdictOf(p.key);
    if (!v) return;
    if (!v.eligible) {
      worst = 'bad';
      msgs.push(`<b>${v.full}</b> is <b>not eligible</b> for this client (${(v.blockedBy[0] || 'see matrix')}).`);
    } else if (v.caution) {
      if (worst !== 'bad') worst = 'warn';
      msgs.push(`<b>${v.full}</b> is allowed <b>with caution</b> (${(v.cautionBy[0] || 'see matrix')}) - add a short justification.`);
    }
  });
  if (!msgs.length) {
    note.className = 'method-choice-note ok';
    note.innerHTML = (typeof fpIcon === 'function' ? fpIcon('check', 14) : '✓') + ' Selected method is eligible for this client.';
    note.classList.remove('hidden');
    cautionWrap?.classList.add('hidden');
    return;
  }
  note.className = 'method-choice-note ' + (worst === 'bad' ? 'bad' : 'warn');
  note.innerHTML = (typeof fpIcon === 'function' ? fpIcon('alert', 14) : '⚠') + ' ' + msgs.join('<br>');
  note.classList.remove('hidden');
  cautionWrap?.classList.toggle('hidden', worst !== 'warn');
  refreshConsultationCompletionState();
}

/* =============================================================================
   Method on file - the decision this client already carries
   -----------------------------------------------------------------------------
   The Decision stage asked "Chosen method by client" and "Method offered" with
   two empty selects and nothing else on screen. For a returning client that is
   the wrong question asked in a vacuum: she IS on something, the register knows
   what and since when, and the nurse had to leave the consultation to find out.

   Worse, the two selects are the only trace of the decision in the form, and
   they are cleared by every reset - so a decision that had been saved to
   fp_consultations looked, on the next visit, exactly like a decision never
   made. The data was inserted; nothing read it back.

   This reads it back. `fp_enrollments` gives the standing method (already
   fetched for the "On file" card, so no extra request), and
   api/consultations.php GET gives the decision made at each previous visit -
   with the exact matrix choice and product out of form_data, not just the
   canonical family, because "IUD" does not tell you copper from hormonal.

   The previous decision is offered, never applied on its own. Choosing a
   method is a clinical act at THIS visit; pre-selecting it would let a
   continuation be recorded by doing nothing at all, which is precisely the
   failure mode the rest of this module has been unpicking. One click applies
   it, and then it is the nurse's choice on the record.
   ============================================================================= */

let CONSULT_METHOD_HISTORY = null;      /* null = not read yet, [] = read, none */
let CONSULT_METHOD_HISTORY_FOR = null;  /* patient id the list belongs to */
let CONSULT_METHOD_HISTORY_ERR = '';

function methodOnFileLive() { return window.FP_API && FP_API.mode !== 'static'; }

function methodLabelFor(key) {
  const c = (window.METHOD_COLS || []).find(x => x.key === key);
  return c ? c.full : '';
}

function renderMethodOnFile() {
  const host = document.getElementById('method-onfile');
  const head = document.getElementById('method-onfile-head');
  if (!host) return;

  /* The demo copy has no register behind it - say nothing rather than show an
     empty panel that reads as "she has no history". */
  if (!methodOnFileLive()) { host.innerHTML = ''; head?.classList.add('hidden'); return; }
  head?.classList.remove('hidden');

  if (!window.FP_CURRENT_PATIENT_ID) {
    host.innerHTML = '<div class="mof-empty">Select a client to see the method she is already on.</div>';
    return;
  }

  const rec = (typeof CONSULT_CLIENT_RECORD !== 'undefined' && CONSULT_CLIENT_RECORD) || null;
  let html = '';

  /* --- standing method, straight off the enrolment ---
     The status chip is shown ONLY for a client who is actually enrolled.
     fp_enrollments.status defaults to 'Active', and clients.php creates a
     details-only row (enrolled_date NULL) as soon as a standing detail or a
     method is picked - so an unenrolled client came back with status 'Active'
     and the panel dutifully labelled her an active FP client. She is not one
     until a completed consultation stamps enrolled_date; the chip now says so. */
  const standing = rec && (rec.methodLabel || rec.method);
  const enrolled = !!(rec && rec.enrolled);
  html += '<div class="mof-current' + (standing ? '' : ' none') + '">' +
    '<div class="mof-current-main">' +
      '<span class="mof-k">Current method</span>' +
      '<b>' + (standing ? fpRecEsc(standing) : '<i class="rec-none">None recorded</i>') + '</b>' +
    '</div>' +
    (enrolled
      ? (rec.status ? '<span class="mof-chip">' + fpRecEsc(rec.status) + '</span>' : '') +
        (rec.nextVisit ? '<span class="mof-chip">Next ' + fpRecEsc(fpRecDate(rec.nextVisit)) + '</span>' : '')
      : '<span class="mof-chip warn">not yet enrolled</span>') +
  '</div>';

  /* --- the decision made at each previous visit --- */
  if (CONSULT_METHOD_HISTORY === null) {
    html += '<div class="mof-empty">Reading her previous consultations...</div>';
    host.innerHTML = html;
    return;
  }
  if (CONSULT_METHOD_HISTORY_ERR) {
    html += '<div class="mof-empty bad">' + fpRecEsc(CONSULT_METHOD_HISTORY_ERR) + '</div>';
    host.innerHTML = html;
    return;
  }

  /* Every recorded consultation, not only the ones that ended in a method.
     A "Counseling only" or "Side-effect review" visit decides no method and
     would have been invisible here - yet its consultation type and pathway ARE
     written to fp_consultations, and being able to see them is the only way to
     tell a save that worked from a save that silently did not. */
  const rows = CONSULT_METHOD_HISTORY;
  const today = document.getElementById('consult-date')?.value || '';
  /* "Continue" belongs on her most recent METHOD decision, which is not
     necessarily her most recent visit: a counselling or side-effect visit in
     between decides no method and must not hide the option. */
  const continueIdx = rows.findIndex(r => r.matrixChosen);

  if (!rows.length) {
    html += '<div class="mof-empty">No consultation recorded for her yet - this one will be the first.</div>';
    host.innerHTML = html;
    return;
  }

  html += '<table class="mof-table"><thead><tr>' +
      '<th>Visit</th><th>Type</th><th>Chosen by client</th><th>Offered</th><th>Started</th><th></th>' +
    '</tr></thead><tbody>' +
    rows.map((r, i) => {
      const isToday = r.consultDate && r.consultDate === today;
      const perm = String(r.pathway || '') === 'permanent';
      return '<tr' + (isToday ? ' class="mof-today"' : '') + '>' +
        '<td>' + fpRecEsc(fpRecDate(r.consultDate)) +
          (isToday ? ' <span class="mof-flag">this visit</span>' : '') + '</td>' +
        '<td>' + (r.consultType ? fpRecEsc(r.consultType) : '<span class="text-muted">-</span>') +
          (r.pathway ? ' <span class="mof-path' + (perm ? ' perm' : '') + '">' +
            (perm ? 'permanent' : 'reversible') + '</span>' : '') + '</td>' +
        '<td>' + (r.chosenLabel ? fpRecEsc(r.chosenLabel) : '<span class="text-muted">-</span>') + '</td>' +
        '<td>' + (r.offeredLabel ? fpRecEsc(r.offeredLabel) : '<span class="text-muted">-</span>') + '</td>' +
        '<td>' + (r.methodInitDate ? fpRecEsc(fpRecDate(r.methodInitDate)) : '<span class="text-muted">-</span>') + '</td>' +
        /* Only the most recent decision can be continued: re-applying an older
           one would skip whatever replaced it. */
        '<td>' + (i === continueIdx && !isToday
          ? '<button class="mof-use" type="button" data-mof-use="' + i + '">Continue this method</button>'
          : '') + '</td>' +
      '</tr>';
    }).join('') +
    '</tbody></table>';

  host.innerHTML = html;
}

function loadMethodOnFile(force) {
  const pid = window.FP_CURRENT_PATIENT_ID || null;
  if (!methodOnFileLive()) { renderMethodOnFile(); return Promise.resolve(); }

  if (!pid) {
    CONSULT_METHOD_HISTORY = null;
    CONSULT_METHOD_HISTORY_FOR = null;
    CONSULT_METHOD_HISTORY_ERR = '';
    renderMethodOnFile();
    return Promise.resolve();
  }
  if (!force && CONSULT_METHOD_HISTORY_FOR === pid && CONSULT_METHOD_HISTORY !== null) {
    renderMethodOnFile();
    return Promise.resolve();
  }

  CONSULT_METHOD_HISTORY_FOR = pid;
  CONSULT_METHOD_HISTORY = null;
  CONSULT_METHOD_HISTORY_ERR = '';
  renderMethodOnFile();

  return FP_API.getConsultationHistory(pid)
    .then(rows => { CONSULT_METHOD_HISTORY = Array.isArray(rows) ? rows : []; })
    .catch(err => {
      CONSULT_METHOD_HISTORY = [];
      CONSULT_METHOD_HISTORY_ERR = (err && err.message) || 'Could not read her previous consultations.';
    })
    .then(renderMethodOnFile);
}
window.loadMethodOnFile = loadMethodOnFile;
window.renderMethodOnFile = renderMethodOnFile;

/* Apply a previous decision to this visit's selects. Everything downstream -
   the product select, the eligibility feedback, the completion counter - is
   driven by `change`, so dispatch it rather than setting values silently. */
function applyMethodFromHistory(row) {
  if (!row) return;
  const set = (id, key) => {
    const sel = document.getElementById(id);
    if (!sel || !key) return;
    if (![...sel.options].some(o => o.value === key)) return;
    sel.value = key;
    sel.dispatchEvent(new Event('change', { bubbles: true }));
  };
  set('chosen-method', row.matrixChosen);
  set('method-offered', row.matrixOffered || row.matrixChosen);
  /* syncMethodProduct rebuilds the options for the new family; pass the saved
     product so a continuation keeps the same brand (Jadelle stays Jadelle). */
  if (typeof syncMethodProduct === 'function') syncMethodProduct(row.product || '');
  const period = document.getElementById('method-period');
  if (period && !period.value && row.period) period.value = row.period;
  if (typeof refreshConsultationCompletionState === 'function') refreshConsultationCompletionState();
  if (typeof showConsultationToast === 'function') {
    showConsultationToast('Continued ' + (row.chosenLabel || 'her previous method') +
      ' - check the initiation date and the plan.', 'info');
  }
}

function wireMethodOnFile() {
  const host = document.getElementById('method-onfile');
  if (!host || host.dataset.mofBound) return;
  host.dataset.mofBound = '1';
  host.addEventListener('click', e => {
    const btn = e.target.closest('[data-mof-use]');
    if (!btn) return;
    applyMethodFromHistory((CONSULT_METHOD_HISTORY || [])[+btn.getAttribute('data-mof-use')]);
  });
  /* The "this visit" marker and the Continue button both depend on the
     consultation date, so they have to follow it. */
  document.getElementById('consult-date')?.addEventListener('change', renderMethodOnFile);
  loadMethodOnFile(false);
}

/* ---- Eligibility auto-prefill from captured clinical data ---- */
function wireEligibilityPrefill() {
  const ids = ['obs-gravidity', 'obs-last-delivery', 'obs-last-abortion', 'breastfeeding',
               'pregnancy-status', 'vs-weight', 'vs-height', 'vs-bp-sys', 'vs-bp-dia'];
  ids.forEach(id => {
    const c = document.getElementById(id);
    if (!c || c.dataset.prefillBound) return;
    c.dataset.prefillBound = '1';
    c.addEventListener('input', refreshEligibilityPrefill);
    c.addEventListener('change', refreshEligibilityPrefill);
  });
  refreshEligibilityPrefill();
}

function consultClientAge() {
  const m = /(\d+)\s*yrs/.exec(document.getElementById('consult-client-sex-age')?.textContent || '');
  return m ? parseInt(m[1], 10) : null;
}

/* Live module: date fields must default to TODAY, not the prototype's frozen
   demo date baked into index.html (2026-05-17). The standalone demo copy
   keeps the frozen date because its sample data is built around it. Local
   date on purpose (toISOString would be UTC - wrong after 22:00 in Kigali). */
function fpTodayISO() { return fpLocalISO(); }   /* helpers.js */
function applyLiveDateDefaults() {
  if (!window.FP_API || FP_API.mode === 'static') return;
  const DEMO = ['2026-05-17', '2026-08-17'];
  const today = fpTodayISO();
  ['consult-date', 'method-init-date', 'fu-visit-date', 'discharge-date'].forEach(id => {
    const el = document.getElementById(id);
    if (el && (!el.value || DEMO.includes(el.value))) el.value = today;
  });
  /* the first appointment is a clinical choice - never pre-fill a stale one */
  const appt = document.getElementById('first-appt-date');
  if (appt && DEMO.includes(appt.value)) appt.value = '';
  syncConsultContextDate();
  const cd = document.getElementById('consult-date');
  if (cd && !cd.dataset.ctxBound) { cd.dataset.ctxBound = '1'; cd.addEventListener('change', syncConsultContextDate); }
}
/* Live module: the context bar must never show the prototype's placeholder
   client (Mukamana Annick) as if she were a Medisoft patient. With no real
   client loaded, say so - every entry point that carries a patient
   (triage handoff, worklist, today's visits picker, enroll) replaces it. */
const FP_PLACEHOLDER_UPID = 'HLC-PAT-2025-668644';
function fpConsultHasRealClient() {
  const upid = (document.getElementById('consult-client-upid')?.textContent || '').trim();
  return !!window.FP_CURRENT_PATIENT_ID || (upid !== '' && upid !== '-' && upid !== FP_PLACEHOLDER_UPID);
}
/* =============================================================================
   Client residence - the REAL address of the selected patient
   -----------------------------------------------------------------------------
   These five inputs shipped with the prototype's demo address hard-coded into
   index.html ("Northern Province / Gicumbi / Giti / Tanda / Nganwa"), and
   nothing ever replaced it: every client, in every consultation, was shown the
   same fictional village. Worse, it looked authoritative and it looked
   editable, so it could be copied into a follow-up plan or a printed form.

   The data was already there - api/clients.php resolves patients.district /
   sector / cellule / village through districts_client, provinces,
   sectors_client, cells_client and villages, and returns them as `residence`.
   Only the wiring was missing.

   Reception owns this address (patient creation and edits live in homex.php),
   so the fields are READ-ONLY here in live mode: a nurse typing a correction
   into them would change nothing in the patient's record, while the consultation
   snapshot would quietly store an address that disagrees with the register.
   The demo copy keeps its frozen sample address, exactly as it keeps the frozen
   consultation date.
   ============================================================================= */
const CONSULT_ADDRESS_FIELDS = {
  'addr-province': 'province',
  'addr-district': 'district',
  'addr-sector':   'sector',
  'addr-cell':     'cell',
  'addr-village':  'village'
};

function applyConsultAddress(residence) {
  let known = 0;
  Object.keys(CONSULT_ADDRESS_FIELDS).forEach(id => {
    const input = document.getElementById(id);
    if (!input) return;
    const value = (residence && residence[CONSULT_ADDRESS_FIELDS[id]]) || '';
    input.value = value;
    input.readOnly = true;
    input.classList.toggle('is-unset', !value);
    /* An empty box says nothing; the placeholder says WHY it is empty. */
    input.placeholder = value ? '' : 'Not recorded';
    if (value) known++;
  });
  const note = document.getElementById('consult-address-note');
  if (note) {
    const hasClient = typeof fpConsultHasRealClient === 'function' ? fpConsultHasRealClient() : false;
    if (!hasClient) {
      note.classList.add('hidden');
    } else if (known === 0) {
      note.textContent = 'No residence on file for this client - add it at reception (patient file) so follow-up and catchment reporting can use it.';
      note.classList.remove('hidden');
    } else if (known < 5) {
      note.textContent = 'Part of this client\'s residence is missing from their Medisoft record - complete it at reception.';
      note.classList.remove('hidden');
    } else {
      note.classList.add('hidden');
    }
  }
  if (typeof refreshConsultationCompletionState === 'function') refreshConsultationCompletionState();
}

/* =============================================================================
   Client details the register already knows
   -----------------------------------------------------------------------------
   Education level, profession, marital status and catchment do not change from
   one visit to the next, and fp_enrollments already stores all four - the
   consultation save writes them there (COALESCE'd, so a blank never erases a
   known value). Yet every consultation opened with the four selects empty and
   required, so a client on her fifth visit re-answered her own education level
   to get past the form.

   Catchment additionally falls back to the HOST's value: fp_enrollments holds
   the same zone codes Medisoft keeps in patients.department_aff - Z (Zone),
   HZ (Hors Zone), HD (Hors District), set at reception. A stored value outside
   those three (a row from the prototype's Kigali sector list) matches no option
   and the fallback applies.

   Nothing here overwrites a choice the nurse has already made, and every field
   stays editable - this only saves the typing.
   ============================================================================= */
const CONSULT_CLIENT_DETAILS = [
  { id: 'edu-level',      keys: ['educationLevel'] },
  { id: 'profession',     keys: ['profession'] },
  { id: 'marital-status', keys: ['maritalStatus'] },
  { id: 'catchment',      keys: ['catchment', 'departmentAff'], upper: true }
];

/* Which patient the four selects currently describe. Switching client has to
   CLEAR them before prefilling: applyConsultClientDetails() never overwrites a
   value, so without this the previous client's education level and profession
   would sit under the new client's name and be saved as hers. */
let CONSULT_DETAILS_FOR = null;

function clearConsultClientDetails() {
  CONSULT_CLIENT_DETAILS.forEach(spec => {
    const sel = document.getElementById(spec.id);
    if (sel) sel.value = '';
  });
}

function applyConsultClientDetails(client) {
  if (!client) return;
  let filled = 0;
  CONSULT_CLIENT_DETAILS.forEach(spec => {
    const sel = document.getElementById(spec.id);
    if (!sel || sel.value) return;               /* never overwrite a choice */
    for (const key of spec.keys) {
      let value = String(client[key] == null ? '' : client[key]).trim();
      if (!value) continue;
      if (spec.upper) value = value.toUpperCase();
      /* Only select something the list actually offers: a stored value from an
         older reference list would otherwise be silently dropped by the browser
         and leave the field looking untouched. */
      const match = [...sel.options].find(o => o.value === value)
                 || [...sel.options].find(o => o.value.toLowerCase() === value.toLowerCase());
      if (match) { sel.value = match.value; filled++; break; }
    }
  });
  if (filled && typeof refreshConsultationCompletionState === 'function') {
    refreshConsultationCompletionState();
  }
  return filled;
}

/* File the four as soon as the nurse chooses them, rather than waiting for
   "Complete Consultation".

   They DO reach fp_enrollments today - api/consultations.php upserts them at
   the end of a completed save - but only then. A visit abandoned halfway, or
   one held up by an unrelated required field, kept nothing, so the same client
   came back to the same four empty selects. These are facts about the woman,
   not about the visit; there is no reason to make them wait for the visit to
   finish.

   PATCH updates an existing enrollment and never inserts one: choosing an
   education level must not enrol a client into the FP register as a side
   effect. For a client not yet enrolled the endpoint answers enrolled:false and
   the values still ride along with the consultation save. Failures are silent -
   this is a convenience, and the completed save remains the authority. */
let CONSULT_DETAILS_SAVE_TIMER = null;

function persistConsultClientDetails() {
  if (!window.FP_API || FP_API.mode === 'static') return;
  const patientId = window.FP_CURRENT_PATIENT_ID;
  if (!patientId) return;
  const details = {};
  CONSULT_CLIENT_DETAILS.forEach(spec => {
    const sel = document.getElementById(spec.id);
    const value = sel && String(sel.value || '').trim();
    if (!value) return;
    details[spec.id === 'edu-level' ? 'educationLevel'
          : spec.id === 'marital-status' ? 'maritalStatus'
          : spec.id] = value;
  });
  if (!Object.keys(details).length) return;
  /* Re-read on success so the card stops flagging the values as "edited": they
     are the saved record now. Failures stay silent - the completed save remains
     the authority. */
  FP_API.updateClientDetails(patientId, details)
    .then(() => FP_API.getClient(patientId))
    .then(c => setClientRecord(c))
    .catch(() => {});
}

/* =============================================================================
   The chosen method, filed the moment it is picked
   -----------------------------------------------------------------------------
   The method decision reached the database only when "Complete Consultation"
   was pressed. A client could therefore sit with "Injectables / Depo-Provera"
   on screen while the panel below it - reading the actual record - correctly
   said "Current method: None recorded", and an interrupted consultation kept
   none of it.

   It now follows the same rule as vitals, diagnoses and the standing client
   details: written as soon as it is chosen. The consultation still writes the
   full decision (dates, offered method, justification) on completion; this is
   the standing answer to "what is she on", which is what fp_enrollments holds.

   Two safeguards, both server-side in api/clients.php:
     - it UPDATEs, or creates a details-only row - it never stamps
       enrolled_date, so filing a method cannot enrol anyone; and
     - every register count now excludes rows with no enrolled_date, so a
       method picked in an unfinished consultation cannot reach the dashboard
       or the HMIS report. */
function setMethodSaveStatus(text, tone) {
  const el = document.getElementById('method-save-status');
  if (!el) return;
  el.textContent = text || '';
  el.className = 'method-save-status' + (tone ? ' ' + tone : '') + (text ? '' : ' empty');
}

function persistConsultMethodChoice() {
  if (!window.FP_API || FP_API.mode === 'static') return;
  const patientId = window.FP_CURRENT_PATIENT_ID;
  if (!patientId) { setMethodSaveStatus('Select a client before choosing a method.', 'warn'); return; }

  const chosen = document.getElementById('chosen-method');
  if (!chosen) return;
  /* The product select is rebuilt per family; send it only when it belongs to
     the method being sent, or a stale brand could travel with a new method. */
  const prod = document.getElementById('method-product');
  const product = (prod && prod.dataset.family === chosen.value) ? (prod.value || '') : '';
  const cleared = !chosen.value;

  setMethodSaveStatus(cleared ? 'Clearing the recorded method...' : 'Saving the method...');

  FP_API.updateClientDetails(patientId, { methodKey: chosen.value || '', product: product })
    .then(res => {
      /* Report what the SERVER stored, not what the form holds: the two are the
         same only if the write actually landed. */
      const label = res && res.methodLabel;
      setMethodSaveStatus(cleared
        ? 'Method cleared from her record.'
        : 'Saved to her record' + (label ? ': ' + label : '') + '.', 'ok');
      return FP_API.getClient(patientId).then(c => setClientRecord(c));
    })
    .catch(err => {
      /* Never silent. A save the nurse believes happened, and did not, is worse
         than no autosave at all: the completed consultation would be the only
         copy, and she would have no reason to check. */
      setMethodSaveStatus('NOT saved: ' + ((err && err.message) || 'the server rejected it') +
        ' - it will still be recorded when you complete the consultation.', 'bad');
    });
}

/* =============================================================================
   The rest of the method decision - filed as it is decided, and shown back
   -----------------------------------------------------------------------------
   The chosen method and its product were already saved the moment they were
   picked. The other five answers of "Method decision and plan" were not:

     Method offered              only on Complete Consultation
     Method initiation date      only on Complete Consultation
     First appointment date      only on Complete Consultation
     The period the method lasts form_data only - no column anywhere
     Caution justification       only on Complete Consultation

   The last one is required whenever the matrix flags the chosen method with
   caution, and it is the clinician's reason for going ahead anyway. It is the
   sentence the next nurse reads to understand why this client is on this
   method, and it survived only if the visit was completed.

   First appointment needs no new column: fp_enrollments.next_visit already IS
   her next appointment and drives the worklist, the Overdue status and the
   appointment book. This form simply never wrote it - which is why a client
   could be given a date on screen and still show up as having none booked.
   ============================================================================= */
const CONSULT_PLAN_FIELDS = {
  'method-offered':      'methodOffered',
  'method-init-date':    'methodInitDate',
  'first-appt-date':     'nextVisit',
  'method-period':       'methodPeriod',
  'method-caution-note': 'cautionNote',
  'eligible-methods-text': 'eligibleMethods'
};

let CONSULT_PLAN_SAVE_TIMER = null;
let CONSULT_PLAN_LAST_SENT  = null;

function collectMethodPlan() {
  const out = {};
  Object.keys(CONSULT_PLAN_FIELDS).forEach(id => {
    const el = document.getElementById(id);
    out[CONSULT_PLAN_FIELDS[id]] = el ? String(el.value || '').trim() : '';
  });
  /* 7 Dec 2026: Client category travels with the plan (radios, so not in the id map above) */
  out.userCategory = (document.querySelector('input[name="user_category"]:checked') || {}).value || '';
  return out;
}

function persistMethodPlan() {
  if (!window.FP_API || FP_API.mode === 'static') return;
  const patientId = window.FP_CURRENT_PATIENT_ID;
  if (!patientId) return;
  /* A reset dispatches change on every field; writing that would blank the plan
     of the client just left, from a form that is no longer hers. */
  if (typeof CONSULT_AUTOSAVE_SUSPENDED !== 'undefined' && CONSULT_AUTOSAVE_SUSPENDED) return;

  const plan = collectMethodPlan();
  const payload = JSON.stringify(plan);
  if (payload === CONSULT_PLAN_LAST_SENT) return;      /* nothing changed */

  setMethodSaveStatus('Saving the plan...');
  FP_API.updateClientDetails(patientId, plan)
    .then(() => {
      CONSULT_PLAN_LAST_SENT = payload;
      setMethodSaveStatus('Plan saved to her record.', 'ok');
      return FP_API.getClient(patientId).then(c => setClientRecord(c));
    })
    .catch(err => {
      /* Deliberately NOT recording payload as sent: the next change must try
         again rather than believe this plan is already stored. */
      setMethodSaveStatus('Plan NOT saved: ' + ((err && err.message) || 'the server rejected it') +
        ' - it will still be recorded when you complete the consultation.', 'bad');
    });
}

function wireMethodPlanSave() {
  Object.keys(CONSULT_PLAN_FIELDS).forEach(id => {
    const el = document.getElementById(id);
    if (!el || el.dataset.planSaveBound) return;
    el.dataset.planSaveBound = '1';
    const touch = () => {
      window.clearTimeout(CONSULT_PLAN_SAVE_TIMER);
      /* Long enough that typing a justification is one save, not one per key. */
      CONSULT_PLAN_SAVE_TIMER = window.setTimeout(persistMethodPlan, 900);
    };
    el.addEventListener('input', touch);
    el.addEventListener('change', touch);
  });
  /* 7 Dec 2026: Client category radios save with the plan, at once */
  document.querySelectorAll('input[name="user_category"]').forEach(r => {
    if (r.dataset.planSaveBound) return;
    r.dataset.planSaveBound = '1';
    r.addEventListener('change', () => {
      window.clearTimeout(CONSULT_PLAN_SAVE_TIMER);
      CONSULT_PLAN_SAVE_TIMER = window.setTimeout(persistMethodPlan, 150);
    });
  });
}

/* Every answer of this section, read back from the server rather than from the
   form beside it - the card's whole job is to show what is ON FILE. */
const CONSULT_PLAN_ROWS = [
  ['Chosen method',      c => c.methodLabel || null],
  ['Method offered',     c => c.methodOfferedLabel || c.methodOffered || null],
  ['Initiation date',    c => c.methodInitDate ? fpRecDate(c.methodInitDate) : null],
  ['First appointment',  c => c.nextVisit ? fpRecDate(c.nextVisit) : null],
  ['Client category',    c => ({ new_user: 'New User', new_accepter: 'New Accepter', active_user: 'Active User' })[c.userCategory] || null],
  ['Period it will last', c => c.methodPeriod || null],
  ['Caution justification', c => c.cautionNote || null],
  ['Eligible methods',   c => c.eligibleMethods || null]
];

function renderMethodPlanOnFile(state) {
  const host = document.getElementById('method-plan-onfile');
  if (!host) return;
  if (!window.FP_API || FP_API.mode === 'static') { host.innerHTML = ''; return; }
  if (!window.FP_CURRENT_PATIENT_ID) {
    host.innerHTML = '<div class="pof-head">On file</div>' +
      '<div class="pof-empty">Select a client first.</div>';
    return;
  }
  const c = CONSULT_CLIENT_RECORD;
  if (c === null) {
    host.innerHTML = '<div class="pof-head">On file</div><div class="pof-empty">Reading...</div>';
    return;
  }
  if (c.planColumns === false) {
    host.innerHTML = '<div class="pof-head">On file</div>' +
      '<div class="pof-empty bad">Not storable yet - this database has not run migration 015. ' +
      'The answers are still recorded when you complete the consultation.</div>';
    return;
  }

  const rows = CONSULT_PLAN_ROWS.map(([label, get]) => {
    let stored = null;
    try { stored = get(c); } catch (e) { stored = null; }
    return { label: label, stored: stored };
  });
  const filled = rows.filter(r => r.stored).length;

  if (!filled) {
    host.innerHTML = '<div class="pof-head">On file</div>' +
      '<div class="pof-empty">Nothing decided for her yet.</div>';
    return;
  }

  const body = rows.map(r => {
    const long = r.stored && String(r.stored).length > 42;
    const value = r.stored ? fpRecEsc(String(r.stored)) : '<i class="rec-none">-</i>';
    return '<div class="pof-row' + (long ? ' pof-row-long' : '') + '"><span>' +
           fpRecEsc(r.label) + '</span><b>' + value + '</b></div>';
  }).join('');

  host.classList.toggle('pof-has-note', rows.some(r => r.stored && String(r.stored).length > 42));
  host.style.setProperty('--pof-n', '1');
  host.innerHTML = '<div class="pof-head">On file<span class="pof-ok">saved</span>' +
    '<span class="pof-count">' + filled + ' of ' + rows.length + ' recorded</span></div>' +
    '<div class="pof-cols"><div class="pof-col">' + body + '</div></div>';
}

/* Put the stored plan back on the form when a client is loaded, into fields the
   nurse has not already answered - and seed LAST_SENT from what is on screen, so
   the restore itself is never mistaken for a change worth saving. */
function applyMethodPlan() {
  const c = CONSULT_CLIENT_RECORD;
  if (!c) return;
  const from = {
    /* 7 Dec 2026: the select's own key (inj), not the stored family (inject) - that never matched an option, so
       the saved Method offered silently stayed empty */
    'method-offered':        c.methodOfferedKey || '',
    'method-init-date':      c.methodInitDate || '',
    'first-appt-date':       c.nextVisit || '',
    'method-period':         c.methodPeriod || '',
    'method-caution-note':   c.cautionNote || '',
    'eligible-methods-text': c.eligibleMethods || ''
  };
  /* "Her answer wins" needs one exception. applyLiveDateDefaults() pre-fills
     the initiation date with TODAY, and today's date sitting in that box is a
     default, not an answer - without this, a client who started her method in
     March would be shown today's date at every visit while her record said
     otherwise. An empty field and a still-default one are both unanswered. */
  const today = (typeof fpTodayISO === 'function') ? fpTodayISO() : '';
  const unanswered = (el, id) => {
    const v = String(el.value || '').trim();
    if (v === '') return true;
    return id === 'method-init-date' && v === today;
  };

  /* 7 Dec 2026: the saved Chosen method (and its product) back into the form - it was never restored, so a reopened
     client showed an empty select while the On file card said what she is on. Set through `change` so the product
     list, the eligibility note and the Client category follow, but the save that `change` schedules is cancelled:
     this is what is already on file, not a new choice. */
  const chosenSel = document.getElementById('chosen-method');
  if (chosenSel && !chosenSel.value && c.methodKey && [...chosenSel.options].some(o => o.value === c.methodKey)) {
    chosenSel.value = c.methodKey;
    chosenSel.dispatchEvent(new Event('change', { bubbles: true }));
    window.clearTimeout(CONSULT_METHOD_SAVE_TIMER);
    if (typeof syncMethodProduct === 'function') syncMethodProduct(c.methodProduct || '');
    if (typeof syncUserCategory === 'function') syncUserCategory();
  }

  Object.keys(from).forEach(id => {
    const el = document.getElementById(id);
    if (!el || !from[id]) return;
    if (!unanswered(el, id)) return;
    el.value = from[id];
    el.dispatchEvent(new Event('change', { bubbles: true }));
  });
  /* 7 Dec 2026: her stored Client category, unless the nurse has already picked one. The radios only show once a
     method is chosen (syncUserCategory), and the chosen method is restored before this runs. */
  if (c.userCategory && !document.querySelector('input[name="user_category"]:checked')) {
    const r = document.querySelector('input[name="user_category"][value="' + c.userCategory + '"]');
    if (r) r.checked = true;
    if (typeof refreshConsultationCompletionState === 'function') refreshConsultationCompletionState();
  }
  CONSULT_PLAN_LAST_SENT = JSON.stringify(collectMethodPlan());
}

function wireConsultMethodSave() {
  wireMethodPlanSave();
  ['chosen-method', 'method-product'].forEach(id => {
    const el = document.getElementById(id);
    if (!el || el.dataset.methodSaveBound) return;
    el.dataset.methodSaveBound = '1';
    el.addEventListener('change', () => {
      window.clearTimeout(CONSULT_METHOD_SAVE_TIMER);
      /* Debounced: picking a family and then its product is one decision. */
      CONSULT_METHOD_SAVE_TIMER = window.setTimeout(persistConsultMethodChoice, 700);
    });
  });
}
let CONSULT_METHOD_SAVE_TIMER = null;

/* =============================================================================
   Partner details - saved, and shown to be saved
   -----------------------------------------------------------------------------
   The three partner inputs were REQUIRED and stored NOWHERE. Two faults met:
   they carried no `id`, so collectConsultationPayload() - which reads
   `#page-consultation input[id]` - dropped them inside the browser before the
   payload was even sent; and fp_enrollments had no column that could have held
   them anyway. The nurse could not finish a consultation without typing a
   partner's name, date of birth and phone number, and none of it was kept.

   The ids are in index.html now, migration 005 adds the columns, and this files
   them the moment they are entered - they are standing facts about the
   household, the same man at the next visit, so they belong on the enrollment
   beside marital status rather than being retyped every visit.

   The panel beside the fields reads the record BACK after each save, so
   "saved" is something the nurse can see rather than assume. That is the whole
   point of it: everything else in this module that quietly failed to save
   looked exactly like something that had saved.
   ============================================================================= */
let CONSULT_PARTNER_SAVE_TIMER = null;
const CONSULT_PARTNER_FIELDS = [
  { id: 'partner-name',  key: 'partnerName',  label: 'Name' },
  { id: 'partner-dob',   key: 'partnerDob',   label: 'Date of birth', date: true },
  { id: 'partner-phone', key: 'partnerPhone', label: 'Phone' }
];

/* =============================================================================
   Permanent method planned - saved as it is chosen, and shown
   -----------------------------------------------------------------------------
   "Method offered" on the permanent branch is REQUIRED and shipped with no id,
   so collectConsultationPayload() - which reads `select[id]` - dropped it
   inside the browser. The nurse could not complete a consultation without
   answering it, and the answer went nowhere at all: not to a column, not even
   to form_data. Same fault as the partner fields.

   It is one answer, so it autosaves (a button is for a block). It writes
   fp_enrollments.current_method_label, because both answers map to the same
   canonical family 'perm' and the label is where the distinction between a
   tubal ligation and a vasectomy actually lives - and what the register, the FP
   list and the appointment book display.
   ============================================================================= */
let CONSULT_PERM_SAVE_TIMER = null;

function renderPermOnFile(state) {
  const host = document.getElementById('perm-onfile');
  if (!host) return;

  if (!window.FP_API || FP_API.mode === 'static') { host.innerHTML = ''; return; }
  if (!window.FP_CURRENT_PATIENT_ID) {
    host.innerHTML = '<div class="pof-head">On file</div>' +
      '<div class="pof-empty">Select a client first.</div>';
    return;
  }
  if (state === 'saving') {
    host.innerHTML = '<div class="pof-head">On file</div><div class="pof-empty">Saving...</div>';
    return;
  }

  const rec = (typeof CONSULT_CLIENT_RECORD !== 'undefined' && CONSULT_CLIENT_RECORD) || null;
  const family = rec ? (rec.method || '') : '';
  const label  = rec ? (rec.methodLabel || '') : '';
  /* Only a label that names a permanent method belongs on this card. A client
     carrying an implant would otherwise have "Implants - Jadelle" shown under
     "Permanent method planned", which is the opposite of true. */
  const perm = (family === 'perm' && label) ? label : '';
  const shown = document.getElementById('perm-method-offered')?.value || '';

  const value = perm === ''
    ? '<i class="rec-none">not saved</i>'
    : '<span class="pof-yn no">' + fpRecEsc(perm) + '</span><span class="pof-tick">' +
      (typeof fpIcon === 'function' ? fpIcon('check', 11) : '✓') + '</span>';
  const flag = (shown !== '' && shown !== perm) ? '<span class="pof-flag">unsaved</span>' : '';

  host.innerHTML = '<div class="pof-head">On file' +
    (perm ? '<span class="pof-ok">saved</span>' : '') + '</div>' +
    '<div class="pof-row"><span>Permanent method</span><b>' + value + flag + '</b></div>';
}

function persistConsultPermMethod() {
  if (!window.FP_API || FP_API.mode === 'static') return;
  const patientId = window.FP_CURRENT_PATIENT_ID;
  if (!patientId) { renderPermOnFile(); return; }
  const v = document.getElementById('perm-method-offered')?.value || '';
  /* An empty value only comes from a reset - a client switch - and writing it
     would blank the label of the client just left. */
  if (v === '') { renderPermOnFile(); return; }

  renderPermOnFile('saving');
  FP_API.updateClientDetails(patientId, { permMethod: v })
    .then(() => FP_API.getClient(patientId))
    .then(c => setClientRecord(c))
    .catch(err => {
      const host = document.getElementById('perm-onfile');
      if (host) host.innerHTML = '<div class="pof-head">On file</div>' +
        '<div class="pof-empty bad">Not saved: ' +
        fpRecEsc((err && err.message) || 'the server rejected it') + '</div>';
    });
}

function wireConsultPermMethod() {
  const el = document.getElementById('perm-method-offered');
  if (!el || el.dataset.permBound) return;
  el.dataset.permBound = '1';
  el.addEventListener('change', () => {
    if (typeof CONSULT_AUTOSAVE_SUSPENDED !== 'undefined' && CONSULT_AUTOSAVE_SUSPENDED) {
      renderPermOnFile();
      return;
    }
    renderPermOnFile();
    window.clearTimeout(CONSULT_PERM_SAVE_TIMER);
    CONSULT_PERM_SAVE_TIMER = window.setTimeout(persistConsultPermMethod, 350);
  });
  renderPermOnFile();
}

/** Put the stored permanent method back on the select when a client loads. */
function applyConsultPermMethod() {
  const rec = (typeof CONSULT_CLIENT_RECORD !== 'undefined' && CONSULT_CLIENT_RECORD) || null;
  const el = document.getElementById('perm-method-offered');
  if (el && rec && rec.method === 'perm' && rec.methodLabel && el.value === '' &&
      [...el.options].some(o => o.value === rec.methodLabel || o.text === rec.methodLabel)) {
    el.value = rec.methodLabel;
  }
  renderPermOnFile();
}

/* =============================================================================
   Reproductive / obstetric context - saved by a button
   -----------------------------------------------------------------------------
   All seventeen fields carry ids, so they DO reach fp_consultations.form_data -
   but only when "Complete Consultation" is pressed. Until then they lived in
   the browser's local draft and nowhere else, and an interrupted visit lost the
   lot. They are also what feeds the eligibility matrix, so re-typing them next
   visit means re-deriving a clinical verdict from memory.

   A BUTTON, not autosave, and deliberately so. Everything else on this page
   that autosaves is a single answer: a method, a toggle, one standing detail.
   This is a history taken as one act, and half of it landing as fact while the
   nurse is still asking would be worse than not saving at all - the same
   reasoning that put a Save button on vital signs.

   The button is enabled at all times: a disabled button explains nothing, and
   the nurse finds out what is missing by pressing it.
   ============================================================================= */
/* Two blocks on this form write to the same one-row-per-client table
   (fp_obstetric_history), each with its own Save button and its own card:
   the reproductive/obstetric context, and previous family planning use. They
   are the same shape, so they share this code and differ only in a descriptor.
   api/obstetric.php writes ONLY the keys a request sends, so one block's save
   cannot erase the other's columns. */
const OBS_BLOCKS = {
  obstetric: {
    ui: [{ btn: 'obstetric-save-btn', status: 'obstetric-status', card: 'obstetric-onfile' }],
    required: ['obs-gravidity', 'obs-parity', 'obs-children-died'],
    migration: '008',
    groups: [
      { title: 'Pregnancy history', ids: ['obs-gravidity', 'obs-parity', 'obs-children-alive',
          'obs-children-died', 'obs-desired-children', 'obs-complications'] },
      { title: 'Current status', ids: ['pregnancy-status', 'breastfeeding', 'obs-last-delivery',
          'obs-had-abortion', 'obs-last-abortion', 'obs-lmp', 'regularity'] },
      { title: 'Intentions & sexual activity', ids: ['obs-birth-spacing', 'obs-birth-limitation',
          'obs-desired-method', 'obs-sexual-activity', 'obs-sexual-partners'] }
    ],
    /* A detail that only exists when another field holds a given answer. The UI
       hides it, but the guarantee belongs here: whatever the form did, the row
       must never end up holding a date beside an answer that denies it. */
    gatedBy: { 'obs-last-abortion': { field: 'obs-had-abortion', value: 'Yes' } }
  },
  prevfp: {
    /* This section exists TWICE - once in the permanent branch and once in the
       reversible one, with `-2` ids - and only one is on screen at a time. Both
       ask the same clinical question and write the same columns, so they share
       one block with a save bar each; obsResolve() reads whichever is visible. */
    ui: [{ btn: 'prevfp-save-btn',  status: 'prevfp-status',  card: 'prevfp-onfile' },
         { btn: 'prevfp2-save-btn', status: 'prevfp2-status', card: 'prevfp2-onfile' }],
    alt: { 'prev-util': 'prev-util-2', 'prev-method': 'prev-method-2',
           'prev-used-by': 'prev-used-by-2', 'prev-duration': 'prev-duration-2',
           'prev-stopped': 'prev-stopped-2', 'prev-reason': 'prev-reason-2' },
    required: ['prev-util'],
    migration: '009',
    groups: [
      { title: 'Previous use', ids: ['prev-util', 'prev-method', 'prev-used-by'] },
      { title: 'Duration & stopping', ids: ['prev-duration', 'prev-stopped', 'prev-reason'] }
    ],
    /* The details panel is on screen only while the answer is "Yes", so these
       five must never reach the row behind a "No" or an "Unknown". The form
       hides them; this is what makes the guarantee true of the DATA - answer
       Yes, fill the method, change to No, and the method is cleared on the next
       save instead of sitting in fp_obstetric_history contradicting the answer
       above it. Same reasoning as obs-last-abortion in the block above. */
    gatedBy: {
      'prev-method':   { field: 'prev-util', value: 'Yes' },
      'prev-used-by':  { field: 'prev-util', value: 'Yes' },
      'prev-duration': { field: 'prev-util', value: 'Yes' },
      'prev-stopped':  { field: 'prev-util', value: 'Yes' },
      'prev-reason':   { field: 'prev-util', value: 'Yes' }
    },
    /* One question wide when the answer is No - the card belongs beside it,
       not stranded under a band of empty space. See .sec-onfile-aside. */
    aside: true
  },

  /* ---------------------------------------------------------------------------
     The five clinical-screening sections. They share one row in
     fp_clinical_screening (`store: 'clinical'`, api/clinical.php), the way the
     two blocks above share one row in fp_obstetric_history - a save from one
     touches only the keys it sends, so they cannot erase each other.

     None of these fields is marked required in the form, so `required` is
     empty: the nurse decides what an examination needs, and a screening with
     two answers is still worth filing. The Save button is what turns them from
     a browser draft into a record.
     --------------------------------------------------------------------------- */
  exam: {
    store: 'clinical', migration: '011', required: [],
    ui: [{ btn: 'exam-save-btn', status: 'exam-status', card: 'exam-onfile' }],
    groups: [
      { title: 'Clinical examination', ids: ['exam-general-condition'] }
    ]
  },
  focused: {
    store: 'clinical', migration: '011', required: [],
    ui: [{ btn: 'focused-save-btn', status: 'focused-status', card: 'focused-onfile' }],
    groups: [
      { title: 'Focused observations', ids: ['exam-heart', 'exam-abdomen', 'exam-lungs'] },
      { title: 'Breast & other', ids: ['exam-breast', 'exam-other'] }
    ]
  },
  risk: {
    store: 'clinical', migration: '011', required: [],
    ui: [{ btn: 'risk-save-btn', status: 'risk-status', card: 'risk-onfile' }],
    groups: [
      { title: 'Cardio-metabolic', ids: ['risk-heart', 'risk-hypertension', 'risk-diabetes'] },
      { title: 'Organ & oncology', ids: ['risk-liver', 'risk-kidney', 'risk-cancer'] },
      { title: 'Lifestyle', ids: ['risk-smoking'] }
    ]
  },
  mhistory: {
    store: 'clinical', migration: '011', required: [],
    ui: [{ btn: 'mh-save-btn', status: 'mh-status', card: 'mh-onfile' }],
    groups: [
      { title: 'Allergies & medication', ids: ['mh-drug-allergies', 'mh-medication'] },
      { title: 'Systems', ids: ['mh-respiratory', 'mh-heart', 'mh-hypertension', 'mh-diabetes'] },
      { title: 'Other history', ids: ['mh-anemia', 'mh-genital', 'mh-other'] }
    ]
  },
  /* Not a fact about the client - a fact about ONE request on ONE day, so its
     store is keyed by date and the stored answer for that date is authoritative
     (prefillOverwrites). See api/lab-request.php. */
  labreq: {
    store: 'labreq', migration: '012', required: [], prefillOverwrites: true,
    ui: [{ btn: 'lab-req-save-btn', status: 'lab-req-status', card: 'lab-req-onfile' }],
    groups: [
      { title: 'Lab request', ids: ['lab-priority', 'lab-sample-type', 'lab-notes'] }
    ]
  },
  counseling: {
    store: 'clinical', migration: '011', required: [],
    ui: [{ btn: 'couns-save-btn', status: 'couns-status', card: 'couns-onfile' }],
    groups: [
      { title: 'Journey', ids: ['mode-arrive', 'mode-return', 'couns-referring-facility'] },
      { title: 'Counseling', ids: ['reasons-nomore', 'concerns', 'informed-by'] },
      { title: 'Knowledge & rumors', ids: ['couns-knowledge', 'couns-rumors'] }
    ]
  }
};

/* Where a block's row lives. Each store is one table behind one endpoint; a
   block names the store it belongs to and everything else is shared. */
const OBS_STORES = {
  obstetric: { stored: null, ready: null, failed: false,
               get:  (pid)    => FP_API.getObstetric(pid),
               save: (pid, f) => FP_API.saveObstetric(pid, f) },
  clinical:  { stored: null, ready: null, failed: false,
               get:  (pid)    => FP_API.getClinical(pid),
               save: (pid, f) => FP_API.saveClinical(pid, f) },
  /* `dated` stores hold one row per visit, so they must be re-read whenever the
     consultation date changes - see wireLabRequestDate(). */
  labreq:    { stored: null, ready: null, failed: false, dated: true,
               get:  (pid)    => FP_API.getLabRequest(pid, consultVisitDate()),
               save: (pid, f) => FP_API.saveLabRequest(pid, consultVisitDate(), f) }
};

/** The consultation date these per-visit rows are filed under. */
function consultVisitDate() {
  return document.getElementById('consult-date')?.value || '';
}
function obsStore(blk) { return OBS_STORES[blk.store || 'obstetric']; }

/* Each block knows its own name: the autosave keys its debounce timer and its
   last-sent signature by it, and that has to work before wiring runs. */
Object.keys(OBS_BLOCKS).forEach(k => { OBS_BLOCKS[k].key = k; });

const OBS_LABELS = {
  'obs-gravidity': 'Gravidity', 'obs-parity': 'Parity',
  'obs-children-alive': 'Children in life', 'obs-children-died': 'Children died',
  'obs-desired-children': 'Desired children', 'obs-complications': 'Complications',
  'pregnancy-status': 'Pregnancy status', 'breastfeeding': 'Breastfeeding',
  'obs-last-delivery': 'Last delivery',
  'obs-had-abortion': 'Abortion history', 'obs-last-abortion': 'Last abortion',
  'obs-lmp': 'LMP', 'regularity': 'Cycle regularity',
  'obs-birth-spacing': 'Birth spacing', 'obs-birth-limitation': 'Birth limitation',
  'obs-desired-method': 'Desired method', 'obs-sexual-activity': 'Sexual activity',
  'obs-sexual-partners': 'Sexual partners',
  'prev-util': 'Used before', 'prev-method': 'Method', 'prev-used-by': 'Used by',
  'prev-duration': 'Duration', 'prev-stopped': 'Stopped', 'prev-reason': 'Reason',

  'exam-general-condition': 'General condition',
  'exam-heart': 'Heart', 'exam-abdomen': 'Abdomen', 'exam-lungs': 'Lungs',
  'exam-breast': 'Breast palpation', 'exam-other': 'Other observation',

  'risk-heart': 'Heart disease', 'risk-hypertension': 'Hypertension',
  'risk-diabetes': 'Diabetes', 'risk-liver': 'Liver / jaundice',
  'risk-kidney': 'Kidney / renal', 'risk-cancer': 'Cervical / breast cancer',
  'risk-smoking': 'Smoking',

  'mh-drug-allergies': 'Drug allergies', 'mh-medication': 'Current medication',
  'mh-respiratory': 'Respiratory', 'mh-heart': 'Heart disease',
  'mh-hypertension': 'High blood pressure', 'mh-diabetes': 'Diabetes',
  'mh-anemia': 'Anemia / bleeding', 'mh-genital': 'Genital abnormalities',
  'mh-other': 'Other observations',

  'mode-arrive': 'Arrived by', 'mode-return': 'Returns by',
  'couns-referring-facility': 'Referred by', 'reasons-nomore': 'Reasons for no more children',
  'concerns': 'Concerns before choosing', 'informed-by': 'Informed by',
  'couns-knowledge': 'Knows other methods', 'couns-rumors': 'Rumors heard',

  'lab-priority': 'Priority', 'lab-sample-type': 'Sample type', 'lab-notes': 'Notes for lab'
};

/* A field whose column arrives in a LATER migration than the one that created
   its block's table. The server answers `notReady` with FIELD ids, and they do
   not all belong to the block that sent them - saying "run 008" when what is
   missing is 010 sends the user chasing a migration that has already run. */
const OBS_FIELD_MIGRATION = {
  'obs-had-abortion': '010',
  'prev-util': '009', 'prev-method': '009', 'prev-used-by': '009',
  'prev-duration': '009', 'prev-stopped': '009', 'prev-reason': '009'
};

/** Every field id a block owns, in group order (canonical ids). */
function obsIds(blk) { return blk.groups.reduce((a, g) => a.concat(g.ids), []); }

/* The canonical id, or its `-2` twin when that is the branch on screen. An
   element with no offsetParent is in the hidden branch, so it is not what the
   nurse just answered. */
function obsResolve(blk, id) {
  const alt = blk.alt && blk.alt[id];
  if (!alt) return id;
  const a = document.getElementById(alt);
  if (a && a.offsetParent !== null) return alt;
  const c = document.getElementById(id);
  if (c && c.offsetParent !== null) return id;
  /* Neither visible (the branch is not open): prefer whichever holds a value,
     so a save from a collapsed section still sends what was entered. */
  if (a && String(a.value || '').trim() !== '') return alt;
  return id;
}

/* Each store now holds its own `stored` row and `ready` flag (see OBS_STORES).
   CONSULT_PREV_READY stays separate because it is the one case where a block's
   readiness differs from its table's: fp_obstetric_history exists from 008, but
   the previous-FP columns on it only arrive with 009. */
let CONSULT_PREV_READY = null;    /* migration 009 applied? null = unknown */
/* True only while loadObstetric() is writing stored values into the form. The
   conditional toggles listen for 'change' and must be able to tell a nurse's
   answer from a prefill - one may clear a dependent field, the other may not. */
let CONSULT_OBS_PREFILLING = false;

function obsValue(id) {
  const el = document.getElementById(id);
  if (!el) return '';
  const v = String(el.value || '').trim();
  return (v === '-') ? '' : v;      /* the selects' placeholder is not an answer */
}

function obsSetStatus(blk, text, tone) {
  /* Both copies of a duplicated section say the same thing - the nurse may
     switch branch, and a stale message in the other one would be a lie. */
  blk.ui.forEach(ui => {
    const el = document.getElementById(ui.status);
    if (!el) return;
    el.textContent = text || '';
    el.className = 'obs-save-status' + (tone ? ' ' + tone : '');
  });
}

/* Mark the fields the save is waiting on. The button always works; pressing it
   is how the nurse finds out what is missing. */
function obsFlagMissing(blk, ids) {
  obsIds(blk).forEach(id => {
    document.getElementById(id)?.classList.remove('obs-missing');
    const alt = blk.alt && blk.alt[id];
    if (alt) document.getElementById(alt)?.classList.remove('obs-missing');
  });
  (ids || []).forEach(id => {
    document.getElementById(obsResolve(blk, id))?.classList.add('obs-missing');
  });
  if (ids && ids.length) document.getElementById(obsResolve(blk, ids[0]))?.focus();
}

function obsBlockReady(blk) {
  if (blk.migration === '009') return CONSULT_PREV_READY !== false;
  return obsStore(blk).ready !== false;
}

function renderObsCard(blk, state) {
  blk.ui.forEach(ui => renderObsCardInto(blk, ui.card, state));
}

function renderObsCardInto(blk, cardId, state) {
  const host = document.getElementById(cardId);
  if (!host) return;

  if (!window.FP_API || FP_API.mode === 'static') { host.innerHTML = ''; return; }
  if (!window.FP_CURRENT_PATIENT_ID) {
    host.innerHTML = '<div class="pof-head">On file</div>' +
      '<div class="pof-empty">Select a client first.</div>';
    return;
  }
  if (state === 'saving') {
    host.innerHTML = '<div class="pof-head">On file</div><div class="pof-empty">Saving...</div>';
    return;
  }
  if (obsStore(blk).dated && !consultVisitDate()) {
    host.innerHTML = '<div class="pof-head">On file</div>' +
      '<div class="pof-empty">Set the consultation date first - this is filed per visit.</div>';
    return;
  }
  if (obsStore(blk).failed) {
    host.innerHTML = '<div class="pof-head">On file</div>' +
      '<div class="pof-empty bad">Could not read what is on file. Nothing has been lost - ' +
      'reselect the client to try again.</div>';
    return;
  }
  if (!obsBlockReady(blk)) {
    host.innerHTML = '<div class="pof-head">On file</div>' +
      '<div class="pof-empty bad">Not storable yet - this database has not run migration ' +
      blk.migration + '. The answers are still kept with the completed consultation.</div>';
    return;
  }

  const stored = obsStore(blk).stored || {};
  const ids = obsIds(blk);
  if (!ids.some(id => stored[id])) {
    host.innerHTML = '<div class="pof-head">On file</div>' +
      '<div class="pof-empty">Nothing saved for her yet.</div>';
    return;
  }

  /* A free-text answer - an examination note, a list of allergies - does not
     fit the label-left / value-right row the short answers use: at 258px it
     wraps into a ragged right-aligned column that is hard to read. Rows holding
     one get stacked and left-aligned instead, and the whole card widens. */
  /* A field the record itself rules out is NOT "not recorded" - it is not
     applicable. Five blank rows behind a "Used before: No", or a last-abortion
     date behind "never", make a complete history read as an unfinished one, and
     the count in the header says so too: "1 of 6 recorded" for an answer that
     needs exactly one. Those rows come out and stop being counted.
     A value that IS stored always stays on screen, gate or no gate: a legacy
     row written before this block was gated must be visible, not tidied away -
     it is what the database actually holds until the next save clears it. */
  const gates = blk.gatedBy || {};
  const na = new Set(ids.filter(id => {
    const g = gates[id];
    if (!g) return false;
    const answer = stored[g.field];
    return answer !== undefined && answer !== '' && answer !== g.value && !stored[id];
  }));
  const counted = ids.filter(id => !na.has(id));

  let anyNote = false;
  const cols = blk.groups.map(grp => {
    const shownIds = grp.ids.filter(id => !na.has(id));
    if (!shownIds.length) return '';
    const rows = shownIds.map(id => {
      const s = stored[id] || '';
      const live = obsResolve(blk, id);
      const shown = obsValue(live);
      const isDate = /date/.test(document.getElementById(live)?.type || '');
      /* A field with nothing stored still gets a row: "not recorded" is part of
         the record, and a missing row would read as a field that does not exist. */
      const value = s === '' ? '<i class="rec-none">-</i>'
                             : fpRecEsc(isDate ? fpRecDate(s) : s);
      const flag = (shown !== '' && shown !== s) ? '<span class="pof-flag">unsaved</span>' : '';
      /* The CONTROL says whether this is a note, not the length of today's
         answer: a textarea always holds prose, and "No palpable lymph nodes."
         is as unreadable in a 140px column as a paragraph would be. A long
         value from a single-line input gets the same treatment. */
      const isNote = s !== '' &&
        ((document.getElementById(live)?.tagName === 'TEXTAREA') || s.length > 42);
      if (isNote) anyNote = true;
      return '<div class="pof-row' + (isNote ? ' pof-row-long' : '') + '"><span>' +
             fpRecEsc(OBS_LABELS[id] || id) + '</span><b>' + value + flag + '</b></div>';
    }).join('');
    return '<div class="pof-col"><div class="pof-grp">' + fpRecEsc(grp.title) + '</div>' + rows + '</div>';
  }).join('');

  /* Say WHY they are absent, in the record's own words, so an empty-looking
     card is never mistaken for a card that failed to load. */
  const naByGate = {};
  na.forEach(id => { const f = gates[id].field; (naByGate[f] = naByGate[f] || []).push(id); });
  const naNote = Object.keys(naByGate).map(f => {
    const list = naByGate[f].map(id => OBS_LABELS[id] || id).join(', ');
    return fpRecEsc(list) + (naByGate[f].length === 1 ? ' does not apply' : ' do not apply') +
           ' - ' + fpRecEsc(OBS_LABELS[f] || f) + ' is ' + fpRecEsc(stored[f]) + '.';
  }).join(' ');

  const filled = counted.filter(id => stored[id]).length;
  const shownGroups = blk.groups.filter(grp => grp.ids.some(id => !na.has(id))).length;
  host.classList.toggle('pof-has-note', anyNote);
  host.style.setProperty('--pof-n', String(Math.min(shownGroups || 1, 3)));
  /* A per-visit card must name its visit: the same client has a different one
     for every consultation date, and an undated "On file" would look like a
     standing record. */
  const when = obsStore(blk).dated ? ' <span class="pof-when">' +
                 fpRecEsc(fpRecDate(consultVisitDate())) + '</span>' : '';
  host.innerHTML = '<div class="pof-head">On file' + when + '<span class="pof-ok">saved</span>' +
    '<span class="pof-count">' + filled + ' of ' + counted.length + ' recorded</span></div>' +
    '<div class="pof-cols">' + cols + '</div>' +
    (naNote ? '<div class="pof-more">' + naNote + '</div>' : '');
}

function renderObstetricOnFile(state) {
  Object.keys(OBS_BLOCKS).forEach(k => renderObsCard(OBS_BLOCKS[k], state));
}

/** Read one store's row for a client and paint it into that store's empty fields. */
function obsLoadStore(name, patientId) {
  const store = OBS_STORES[name];
  /* Resolve() first so a missing FP_API method throws INTO the promise chain
     rather than out of it - an older backend must not take the page down. */
  return Promise.resolve()
    .then(() => store.get(patientId))
    .then(data => {
      store.ready  = !!(data && data.ready);
      store.stored = (data && data.fields) || {};
      store.failed = false;
      /* prevReady is absent on an older backend - treat that as "unknown", not
         "missing", so the card does not accuse a working install. */
      if (name === 'obstetric') {
        CONSULT_PREV_READY = (data && 'prevReady' in data) ? !!data.prevReady : store.ready;
      }

      /* With no consultation date there is no row to be authoritative, so a
         dated block must not clear what the nurse has typed - the card says to
         set a date, and the fields wait for it. */
      if (store.dated && !consultVisitDate()) return;

      /* Prefill only what the nurse has not already answered this visit. */
      CONSULT_OBS_PREFILLING = true;
      try {
        Object.keys(OBS_BLOCKS).forEach(k => {
          const blk = OBS_BLOCKS[k];
          if ((blk.store || 'obstetric') !== name) return;
          obsIds(blk).forEach(id => {
            const v = store.stored[id];
            const has = !(v == null || v === '');
            /* A dated block is switching to a DIFFERENT visit's row, so a field
               the new date has nothing for must be emptied, not left holding
               the last visit's answer - otherwise the nurse saves yesterday's
               framing under today's date without noticing. */
            if (!has && !blk.prefillOverwrites) return;
            /* Fill BOTH copies of a duplicated field: the nurse may switch
               branch later, and the other copy must not be empty then. */
            const targets = [id].concat(blk.alt && blk.alt[id] ? [blk.alt[id]] : []);
            targets.forEach(t => {
              const el = document.getElementById(t);
              /* Normally the nurse's own answer wins over the stored one. A
                 dated block is the exception: what is on screen belongs to the
                 date we are leaving, and these selects always hold a value
                 ("Routine", "Blood"), so waiting for an empty field would mean
                 a saved "Urgent" never reappears. */
              if (!el) return;
              if (obsValue(t) !== '' && !blk.prefillOverwrites) return;
              el.value = has ? v : '';
              /* The eligibility matrix, the pregnancy alert and the conditional
                 panels are all driven by these. */
              el.dispatchEvent(new Event('change', { bubbles: true }));
            });
          });
        });
      } finally { CONSULT_OBS_PREFILLING = false; }
    })
    .catch(() => {
      /* The read failed - the endpoint is unreachable, or this backend does not
         have it. What is on file is UNKNOWN, which is not the same as empty:
         "nothing saved for her yet" here would be a lie the nurse could act on. */
      store.stored = null; store.failed = true; CONSULT_OBS_PREFILLING = false;
    });
}

/** Read every stored history for a client and paint it into empty fields. */
function loadObstetric(patientId) {
  if (!window.FP_API || FP_API.mode === 'static') return Promise.resolve();
  const names = Object.keys(OBS_STORES);
  if (!patientId) {
    names.forEach(n => { OBS_STORES[n].stored = null; });
    renderObstetricOnFile();
    return Promise.resolve();
  }
  /* One request per table, in parallel: a slow or broken endpoint must not
     hold up the card for a block that reads a different one. */
  return Promise.all(names.map(n => obsLoadStore(n, patientId)))
    .then(() => {
      /* What the form now shows came FROM the database, so record it as
         already sent. Without this, opening a client would look like an edit
         to every block and fire eight pointless saves. */
      Object.keys(OBS_BLOCKS).forEach(k => obsMarkSent(OBS_BLOCKS[k]));
      renderObstetricOnFile();
    });
}

/* Only this block's fields are sent, so the other blocks' columns are left
   alone by the server. */
function obsFieldsOf(blk) {
  const fields = {};
  obsIds(blk).forEach(id => { fields[id] = obsValue(obsResolve(blk, id)); });
  Object.keys(blk.gatedBy || {}).forEach(id => {
    const gate = blk.gatedBy[id];
    if (obsValue(obsResolve(blk, gate.field)) !== gate.value) fields[id] = '';
  });
  return fields;
}

/* What was last written, per block, so an autosave can tell a real edit from a
   re-render. Also set after a prefill, so loading a client does not look like
   eight edits. */
const OBS_LAST_SENT = {};
const OBS_AUTOSAVE_TIMERS = {};

function obsMarkSent(blk) { OBS_LAST_SENT[blk.key] = JSON.stringify(obsFieldsOf(blk)); }

/**
 * saveObsBlock(blk, { auto: true }) is the same save, minus the shouting.
 * Pressing Save is a question the nurse asked and deserves an answer - which
 * field is missing, that no client is selected. An autosave firing while she is
 * still half way through the section must not answer a question nobody asked,
 * so every one of those cases simply waits instead.
 */
function saveObsBlock(blk, opts) {
  const auto = !!(opts && opts.auto);
  if (!window.FP_API || FP_API.mode === 'static') {
    if (auto) return;
    obsSetStatus(blk, 'The demo copy has no database behind it.', 'warn');
    return;
  }
  const patientId = window.FP_CURRENT_PATIENT_ID;
  if (!patientId) {
    if (auto) return;
    obsSetStatus(blk, 'Select a client before saving.', 'warn'); return;
  }

  if (obsStore(blk).dated && !consultVisitDate()) {
    if (auto) return;
    obsSetStatus(blk, 'Set the consultation date on Client & Visit first - this is filed per visit.', 'warn');
    return;
  }
  const missing = blk.required.filter(id => obsValue(obsResolve(blk, id)) === '');
  if (missing.length) {
    const names = missing.map(id => OBS_LABELS[id]).join(', ');
    /* A required field she has not reached yet is not an error - so no red
       here. But silence is worse: with the Save button hidden, a block that
       refuses to file looks exactly like one that filed. Say what is still
       needed, in the status line the button used to sit beside. */
    if (auto) {
      obsSetStatus(blk, 'Not filed yet - ' + names +
        (missing.length === 1 ? ' is still needed.' : ' are still needed.'), 'warn');
      return;
    }
    obsFlagMissing(blk, missing);
    obsSetStatus(blk, names +
      (missing.length === 1 ? ' is required.' : ' are required.'), 'bad');
    return;
  }
  if (!auto) obsFlagMissing(blk, []);

  const fields = obsFieldsOf(blk);
  /* Nothing has changed since the last successful save - an autosave triggered
     by a focus, a re-render or a value set back to what it already was should
     not cost a request. */
  const sig = JSON.stringify(fields);
  if (auto && OBS_LAST_SENT[blk.key] === sig) return;

  OBS_LAST_SENT[blk.key] = sig;
  const btns = blk.ui.map(ui => document.getElementById(ui.btn)).filter(Boolean);
  btns.forEach(b => { b.disabled = true; });
  obsSetStatus(blk, auto ? 'Saving...' : 'Saving...');
  renderObsCard(blk, 'saving');

  const store = obsStore(blk);
  Promise.resolve().then(() => store.save(patientId, fields))
    .then(res => {
      store.ready  = !!(res && res.ready);
      store.stored = (res && res.fields) || {};
      store.failed = false;
      /* Only 009's fields prove anything about the previous-FP block. */
      const notReady = (res && res.notReady) || [];
      if (notReady.some(id => OBS_FIELD_MIGRATION[id] === '009')) CONSULT_PREV_READY = false;

      /* The server returns what it STORED. A value it refused (a mistyped
         gravidity, a malformed date) must be reported, not quietly dropped. */
      const rejected = (res && res.rejected) || [];
      if (rejected.length) {
        obsFlagMissing(blk, rejected);
        obsSetStatus(blk, 'Saved, except ' + rejected.map(id => OBS_LABELS[id] || id).join(', ') +
          ' - check the value.', 'warn');
      } else if (notReady.length) {
        const migs = notReady.map(id => OBS_FIELD_MIGRATION[id] || blk.migration)
                             .filter((m, i, a) => a.indexOf(m) === i).sort();
        obsSetStatus(blk, 'Saved, except ' + notReady.map(id => OBS_LABELS[id] || id).join(', ') +
          ' - run migration ' + migs.join(' and ') + ' (db/migrate.php?action=up).', 'bad');
      } else {
        obsSetStatus(blk, 'Saved to her record' + (auto ? ' - ' + obsClock() + '.' : '.'), 'ok');
      }
      renderObstetricOnFile();
    })
    .catch(err => {
      /* A failed autosave must not leave its signature behind, or the next
         edit would look unchanged and never retry. */
      delete OBS_LAST_SENT[blk.key];
      obsSetStatus(blk, 'NOT saved: ' + ((err && err.message) || 'the server rejected it') +
        ' - it will still be recorded when you complete the consultation.', 'bad');
      renderObstetricOnFile();
    })
    .then(() => { btns.forEach(b => { b.disabled = false; }); });
}

function saveObstetric() { saveObsBlock(OBS_BLOCKS.obstetric); }
function savePrevFp()    { saveObsBlock(OBS_BLOCKS.prevfp); }

/* A dated store holds one row per visit, so changing the consultation date
   changes which row the section is about. Re-read, and let prefillOverwrites
   put that visit's answers back on screen. */
function wireLabRequestDate() {
  const cd = document.getElementById('consult-date');
  if (!cd || cd.dataset.labreqBound) return;
  cd.dataset.labreqBound = '1';
  cd.addEventListener('change', () => {
    const pid = window.FP_CURRENT_PATIENT_ID;
    const dated = Object.keys(OBS_STORES).filter(n => OBS_STORES[n].dated);
    if (!pid) { renderObstetricOnFile(); return; }
    Promise.all(dated.map(n => obsLoadStore(n, pid))).then(() => renderObstetricOnFile());
    /* The eligibility assessment is filed per visit too. */
    if (typeof loadEligAnswers === 'function') loadEligAnswers(pid, consultVisitDate());
  });
}

function obsClock() {
  const d = new Date();
  return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
}

/* One debounce per block. 900 ms is long enough to carry a whole typed answer
   and a select changed straight after it as ONE request, and short enough that
   walking away from the desk mid-section still leaves the answer filed. */
function scheduleObsAutosave(blk) {
  if (typeof CONSULT_AUTOSAVE_SUSPENDED !== 'undefined' && CONSULT_AUTOSAVE_SUSPENDED) return;
  if (CONSULT_OBS_PREFILLING) return;    /* putting stored answers back is not an edit */
  window.clearTimeout(OBS_AUTOSAVE_TIMERS[blk.key]);
  OBS_AUTOSAVE_TIMERS[blk.key] = window.setTimeout(() => saveObsBlock(blk, { auto: true }), 900);
}

function wireObstetricSave() {
  wireLabRequestDate();
  Object.keys(OBS_BLOCKS).forEach(key => {
    const blk = OBS_BLOCKS[key];
    blk.key = key;
    /* A block whose card is narrow enough to live beside its question says so.
       wireCollapsibleSections() has already wrapped each section in a
       .section-body; this makes that wrapper two columns - the questions on the
       left, "on file" on the right.

       The questions are gathered into one element first. Left as flat siblings
       they become separate grid ROWS, and a card taller than all of them pushes
       the last question down the page, away from its own label - the card's
       height would be dictating where the nurse's question sits. One left-hand
       child, one right-hand child, and each side keeps its own height.

       Safe because nothing selects a direct child of .section-body: the section
       machinery reads it with querySelectorAll, which sees through the wrapper.
       Idempotent - initConsultationForm() re-runs on every visit to the page. */
    if (blk.aside) blk.ui.forEach(ui => {
      const bar = document.getElementById(ui.card)?.closest('.obs-save-bar');
      const body = bar?.parentElement;
      if (!body || !body.classList.contains('section-body')) return;
      if (!body.querySelector(':scope > .sec-onfile-main')) {
        const main = document.createElement('div');
        main.className = 'sec-onfile-main';
        body.insertBefore(main, body.firstChild);
        [...body.children].forEach(ch => { if (ch !== main && ch !== bar) main.appendChild(ch); });
      }
      body.classList.add('sec-onfile-aside');
    });
    blk.ui.forEach(ui => {
      const btn = document.getElementById(ui.btn);
      if (!btn || btn.dataset.obsBound) return;
      btn.dataset.obsBound = '1';
      btn.addEventListener('click', () => saveObsBlock(blk));
    });
    const every = obsIds(blk).reduce((a, id) =>
      a.concat([id], blk.alt && blk.alt[id] ? [blk.alt[id]] : []), []);
    every.forEach(id => {
      const el = document.getElementById(id);
      if (!el || el.dataset.obsBound) return;
      el.dataset.obsBound = '1';
      /* Typing clears that field's "missing" mark, refreshes the card, and
         schedules the block's autosave. */
      const touch = () => {
        el.classList.remove('obs-missing');
        renderObstetricOnFile();
        scheduleObsAutosave(blk);
      };
      el.addEventListener('input', touch);
      el.addEventListener('change', touch);
    });
  });
  renderObstetricOnFile();
}
window.loadObstetric = loadObstetric;
window.saveObstetric = saveObstetric;
window.savePrevFp = savePrevFp;

/* =============================================================================
   Consultation type and pathway - saved as they are chosen, and shown
   -----------------------------------------------------------------------------
   These two open the rest of the form: the pathway decides which clinical
   sections exist, and the type frames the visit. Both were required, and both
   reached the database only on "Complete Consultation" - the pathway through a
   hidden input, so there was nothing on screen that could show what had been
   recorded even after it was.

   Same treatment as the method, the standing details and the partner: written
   as they are answered, into fp_enrollments (migration 007), and read straight
   back so "saved" is visible rather than assumed. The completed consultation
   still writes the authoritative per-visit row.
   ============================================================================= */
let CONSULT_PATHWAY_SAVE_TIMER = null;

function pathwayLabel(v) {
  return v === 'permanent' ? 'Permanent method'
       : v === 'reversible' ? 'Reversible method' : '';
}

/* The form asks the question as Yes/No on a hidden input; the database stores
   the clinical name. One translation, in one place. */
function pathwayFromForm() {
  const v = document.getElementById('vasec-tubal')?.value || '';
  return v === 'Yes' ? 'permanent' : v === 'No' ? 'reversible' : '';
}

function renderPathwayOnFile(state) {
  const host = document.getElementById('pathway-onfile');
  if (!host) return;

  if (!window.FP_API || FP_API.mode === 'static') { host.innerHTML = ''; return; }
  if (!window.FP_CURRENT_PATIENT_ID) {
    host.innerHTML = '<div class="pof-head">On file</div>' +
      '<div class="pof-empty">Select a client first.</div>';
    return;
  }
  if (state === 'saving') {
    host.innerHTML = '<div class="pof-head">On file</div><div class="pof-empty">Saving...</div>';
    return;
  }

  const rec = (typeof CONSULT_CLIENT_RECORD !== 'undefined' && CONSULT_CLIENT_RECORD) || null;
  if (rec && rec.pathwayColumns === false) {
    host.innerHTML = '<div class="pof-head">On file</div>' +
      '<div class="pof-empty bad">Not storable yet - this database has not run migration 007. ' +
      'Both answers are still kept with the completed consultation.</div>';
    return;
  }

  const rows = [
    /* "Type" rather than "Consultation type": the panel sits inside the
       Consultation pathway section, and the longer label wrapped onto two lines
       and pushed the value with it. */
    { label: 'Type', stored: rec ? (rec.consultType || '') : '',
      shown: document.getElementById('cons-type')?.value || '' },
    { label: 'Pathway', stored: rec ? (rec.pathway || '') : '',
      shown: pathwayFromForm(), pretty: true }
  ].map(r => {
    const storedTxt = r.pretty ? pathwayLabel(r.stored) : r.stored;
    const value = r.stored !== ''
      ? '<span class="pof-yn ' + (r.stored === 'permanent' ? 'no' : 'yes') + '">' +
          fpRecEsc(storedTxt) + '</span>'
      : '<i class="rec-none">not saved</i>';
    const drift = r.shown !== '' && r.shown !== r.stored;
    const flag = drift ? '<span class="pof-flag">unsaved</span>'
               : (r.stored !== '' ? '<span class="pof-tick">' +
                   (typeof fpIcon === 'function' ? fpIcon('check', 11) : '✓') + '</span>' : '');
    return '<div class="pof-row"><span>' + r.label + '</span><b>' + value + flag + '</b></div>';
  }).join('');

  const anyStored = !!(rec && (rec.consultType || rec.pathway));
  host.innerHTML = '<div class="pof-head">On file' +
    (anyStored ? '<span class="pof-ok">saved</span>' : '') + '</div>' + rows;
}

function persistConsultPathway() {
  if (!window.FP_API || FP_API.mode === 'static') return;
  const patientId = window.FP_CURRENT_PATIENT_ID;
  if (!patientId) return;

  const type = document.getElementById('cons-type')?.value || '';
  const path = pathwayFromForm();
  /* Both empty means the form was reset - a client switch - and writing that
     would blank the answers of the client just left. */
  if (type === '' && path === '') { renderPathwayOnFile(); return; }

  renderPathwayOnFile('saving');
  FP_API.updateClientDetails(patientId, { consultType: type, pathway: path })
    .then(() => FP_API.getClient(patientId))
    .then(c => setClientRecord(c))
    .catch(err => {
      const host = document.getElementById('pathway-onfile');
      if (host) host.innerHTML = '<div class="pof-head">On file</div>' +
        '<div class="pof-empty bad">Not saved: ' +
        fpRecEsc((err && err.message) || 'the server rejected it') + '</div>';
    });
}

function wireConsultPathwaySave() {
  ['cons-type', 'vasec-tubal'].forEach(id => {
    const el = document.getElementById(id);
    if (!el || el.dataset.pathwaySaveBound) return;
    el.dataset.pathwaySaveBound = '1';
    el.addEventListener('change', () => {
      if (typeof CONSULT_AUTOSAVE_SUSPENDED !== 'undefined' && CONSULT_AUTOSAVE_SUSPENDED) {
        renderPathwayOnFile();
        return;
      }
      renderPathwayOnFile();
      window.clearTimeout(CONSULT_PATHWAY_SAVE_TIMER);
      /* Picking a type and then the path is one decision - debounced so it
         travels as one request. */
      CONSULT_PATHWAY_SAVE_TIMER = window.setTimeout(persistConsultPathway, 500);
    });
  });
  renderPathwayOnFile();
}

/** Put the stored answers back on the form when a client is loaded. */
function applyConsultPathway() {
  const rec = (typeof CONSULT_CLIENT_RECORD !== 'undefined' && CONSULT_CLIENT_RECORD) || null;
  if (rec) {
    const sel = document.getElementById('cons-type');
    if (sel && sel.value === '' && rec.consultType &&
        [...sel.options].some(o => o.value === rec.consultType)) {
      sel.value = rec.consultType;
      sel.dispatchEvent(new Event('change', { bubbles: true }));
    }
    const hid = document.getElementById('vasec-tubal');
    if (hid && hid.value === '' && rec.pathway) {
      hid.value = rec.pathway === 'permanent' ? 'Yes' : 'No';
      /* The path cards and the clinical sections both listen for `change`. */
      hid.dispatchEvent(new Event('change', { bubbles: true }));
    }
  }
  renderPathwayOnFile();
}

/* ---- "Accompanied by partner", always shown -----------------------------
   The Yes/No answer drives whether the Partner details section exists at all,
   so a "No" removed every trace of itself from the screen: no partner block,
   no on-file panel, nothing to distinguish "she came alone" from "nobody
   asked". This line sits beside the toggle and stays put for both answers, and
   for the third real state - not answered yet. It reports the STORED value, so
   it also serves as the save confirmation for a control that has no text box
   to look at. */
function renderAccompaniedOnFile(state) {
  const host = document.getElementById('accompanied-onfile');
  if (!host) return;

  if (!window.FP_API || FP_API.mode === 'static') { host.innerHTML = ''; return; }
  if (!window.FP_CURRENT_PATIENT_ID) { host.innerHTML = ''; return; }
  if (state === 'saving') {
    host.innerHTML = '<span class="acc-k">On file</span><span class="acc-v saving">Saving...</span>';
    return;
  }

  const rec = (typeof CONSULT_CLIENT_RECORD !== 'undefined' && CONSULT_CLIENT_RECORD) || null;
  if (rec && rec.accompaniedColumn === false) {
    host.innerHTML = '<span class="acc-k">On file</span>' +
      '<span class="acc-v bad">needs migration 006</span>';
    return;
  }

  const stored = rec ? (rec.accompaniedBy || '') : '';
  const shown  = document.getElementById('accompanied-by')?.value || '';
  const cls    = stored === 'Yes' ? 'yes' : stored === 'No' ? 'no' : 'none';
  const text   = stored === '' ? 'not answered yet' : stored;
  /* Typed-but-unwritten, same rule as the partner panel. */
  const drift  = shown !== '' && stored !== '' && shown !== stored;

  host.innerHTML = '<span class="acc-k">On file</span>' +
    '<span class="acc-v ' + cls + '">' + fpRecEsc(text) + '</span>' +
    (drift || (shown !== '' && stored === '')
      ? '<span class="acc-flag">unsaved</span>' : '');
}

function persistConsultAccompanied() {
  if (!window.FP_API || FP_API.mode === 'static') return;
  const patientId = window.FP_CURRENT_PATIENT_ID;
  if (!patientId) return;
  const v = document.getElementById('accompanied-by')?.value || '';

  /* An EMPTY value is never something the nurse can produce: the toggle offers
     Yes and No and no way back to neither. Empty means the form was reset -
     a client switch - and writing it would blank the answer of the client just
     left, from a form that is no longer hers. */
  if (v === '') { renderAccompaniedOnFile(); return; }

  renderAccompaniedOnFile('saving');
  FP_API.updateClientDetails(patientId, { accompaniedBy: v })
    .then(() => FP_API.getClient(patientId))
    .then(c => setClientRecord(c))
    .catch(err => {
      const host = document.getElementById('accompanied-onfile');
      if (host) host.innerHTML = '<span class="acc-k">On file</span>' +
        '<span class="acc-v bad">not saved: ' +
        fpRecEsc((err && err.message) || 'server rejected it') + '</span>';
    });
}

function wireConsultAccompaniedSave() {
  const el = document.getElementById('accompanied-by');
  if (!el || el.dataset.accSaveBound) return;
  el.dataset.accSaveBound = '1';
  /* wireYnButtons dispatches `change` on the hidden input when a card is
     clicked; a reset dispatches it too, which is why the save is skipped while
     the form is being wiped. */
  el.addEventListener('change', () => {
    if (typeof CONSULT_AUTOSAVE_SUSPENDED !== 'undefined' && CONSULT_AUTOSAVE_SUSPENDED) {
      renderAccompaniedOnFile();
      return;
    }
    renderAccompaniedOnFile();
    renderPartnerOnFile();          /* the panel carries the answer too */
    window.clearTimeout(CONSULT_ACC_SAVE_TIMER);
    CONSULT_ACC_SAVE_TIMER = window.setTimeout(persistConsultAccompanied, 350);
  });
  renderAccompaniedOnFile();
}
let CONSULT_ACC_SAVE_TIMER = null;

/** Put the stored answer back on the toggle when a client is loaded. */
function applyConsultAccompanied() {
  const rec = (typeof CONSULT_CLIENT_RECORD !== 'undefined' && CONSULT_CLIENT_RECORD) || null;
  const el = document.getElementById('accompanied-by');
  if (el && rec && rec.accompaniedBy && el.value === '') {
    el.value = rec.accompaniedBy;
    /* Drives the button highlight AND the partner block - both listen for
       `change` and nothing else. */
    el.dispatchEvent(new Event('change', { bubbles: true }));
  }
  renderAccompaniedOnFile();
}

function renderPartnerOnFile(state) {
  const host = document.getElementById('partner-onfile');
  if (!host) return;

  if (!window.FP_API || FP_API.mode === 'static') { host.innerHTML = ''; return; }
  if (!window.FP_CURRENT_PATIENT_ID) {
    host.innerHTML = '<div class="pof-head">On file</div>' +
      '<div class="pof-empty">Select a client first.</div>';
    return;
  }
  if (state === 'saving') {
    host.innerHTML = '<div class="pof-head">On file</div><div class="pof-empty">Saving...</div>';
    return;
  }

  const rec = (typeof CONSULT_CLIENT_RECORD !== 'undefined' && CONSULT_CLIENT_RECORD) || null;

  /* Migration 005 not run: say exactly that, rather than showing an empty
     panel that reads as "nothing was entered". */
  if (rec && rec.partnerColumns === false) {
    host.innerHTML = '<div class="pof-head">On file</div>' +
      '<div class="pof-empty bad">Partner details cannot be stored yet - this database ' +
      'has not run migration 005. They will still be kept with the completed consultation.</div>';
    return;
  }

  const rows = CONSULT_PARTNER_FIELDS.map(spec => {
    const stored = rec ? (rec[spec.key] || '') : '';
    const shown  = (document.getElementById(spec.id)?.value || '').trim();
    const same   = stored !== '' && shown !== '' && String(stored) === shown;
    const value  = stored !== ''
      ? fpRecEsc(spec.date ? fpRecDate(stored) : stored)
      : '<i class="rec-none">not saved</i>';
    /* "unsaved" marks a field the nurse has typed that the record does not yet
       carry - the honest state between typing and the debounce firing. */
    const flag = (!same && shown !== '')
      ? '<span class="pof-flag">unsaved</span>'
      : (stored !== '' ? '<span class="pof-tick">' +
          (typeof fpIcon === 'function' ? fpIcon('check', 11) : '✓') + '</span>' : '');
    return '<div class="pof-row"><span>' + spec.label + '</span><b>' + value + flag + '</b></div>';
  }).join('');

  /* The answer that produced this panel belongs IN it. "Accompanied: Yes" is
     the reason the partner section is on screen at all, and a file that lists a
     partner without saying he attended is half a record. It leads the panel
     because it is the question the other three answer. */
  const acc = rec ? (rec.accompaniedBy || '') : '';
  const accRow = '<div class="pof-row pof-acc"><span>Accompanied</span><b>' +
    (acc === ''
      ? '<i class="rec-none">not saved</i>'
      : '<span class="pof-yn ' + (acc === 'Yes' ? 'yes' : 'no') + '">' + fpRecEsc(acc) + '</span>' +
        '<span class="pof-tick">' +
          (typeof fpIcon === 'function' ? fpIcon('check', 11) : '✓') + '</span>') +
    '</b></div>';

  const anyStored = acc !== '' || CONSULT_PARTNER_FIELDS.some(s => rec && rec[s.key]);
  host.innerHTML = '<div class="pof-head">On file' +
    (anyStored ? '<span class="pof-ok">saved</span>' : '') + '</div>' + accRow + rows;
}

function persistConsultPartnerDetails() {
  if (!window.FP_API || FP_API.mode === 'static') return;
  const patientId = window.FP_CURRENT_PATIENT_ID;
  if (!patientId) return;

  const payload = {};
  let anyFilled = false;
  CONSULT_PARTNER_FIELDS.forEach(spec => {
    const v = (document.getElementById(spec.id)?.value || '').trim();
    payload[spec.key] = v;
    if (v) anyFilled = true;
  });
  /* Nothing typed and nothing to clear: do not send an empty PATCH on every
     visit to the section. */
  const rec = (typeof CONSULT_CLIENT_RECORD !== 'undefined' && CONSULT_CLIENT_RECORD) || null;
  const anyStored = CONSULT_PARTNER_FIELDS.some(s => rec && rec[s.key]);
  if (!anyFilled && !anyStored) { renderPartnerOnFile(); return; }

  renderPartnerOnFile('saving');
  FP_API.updateClientDetails(patientId, payload)
    .then(() => FP_API.getClient(patientId))
    .then(c => setClientRecord(c))       /* re-render happens from the record */
    .catch(err => {
      const host = document.getElementById('partner-onfile');
      if (host) host.innerHTML = '<div class="pof-head">On file</div>' +
        '<div class="pof-empty bad">Not saved: ' +
        fpRecEsc((err && err.message) || 'the server rejected it') + '</div>';
    });
}

function wireConsultPartnerSave() {
  CONSULT_PARTNER_FIELDS.forEach(spec => {
    const el = document.getElementById(spec.id);
    if (!el || el.dataset.partnerSaveBound) return;
    el.dataset.partnerSaveBound = '1';
    /* `input` as well as `change`, so the panel's "unsaved" flag tracks typing
       and the save still waits for the pause. */
    el.addEventListener('input', () => {
      renderPartnerOnFile();
      window.clearTimeout(CONSULT_PARTNER_SAVE_TIMER);
      CONSULT_PARTNER_SAVE_TIMER = window.setTimeout(persistConsultPartnerDetails, 900);
    });
    el.addEventListener('change', () => {
      window.clearTimeout(CONSULT_PARTNER_SAVE_TIMER);
      CONSULT_PARTNER_SAVE_TIMER = window.setTimeout(persistConsultPartnerDetails, 300);
    });
  });
  renderPartnerOnFile();
}

/** Put the stored partner back into the form when a client is loaded. */
function applyConsultPartnerDetails() {
  const rec = (typeof CONSULT_CLIENT_RECORD !== 'undefined' && CONSULT_CLIENT_RECORD) || null;
  if (!rec) { renderPartnerOnFile(); return; }
  CONSULT_PARTNER_FIELDS.forEach(spec => {
    const el = document.getElementById(spec.id);
    if (!el) return;
    /* Never overwrite something the nurse has already typed for this visit. */
    if (el.value.trim() !== '') return;
    if (rec[spec.key]) el.value = rec[spec.key];
  });
  renderPartnerOnFile();
}

function wireConsultClientDetailsSave() {
  CONSULT_CLIENT_DETAILS.forEach(spec => {
    const sel = document.getElementById(spec.id);
    if (!sel || sel.dataset.detailsSaveBound) return;
    sel.dataset.detailsSaveBound = '1';
    sel.addEventListener('change', () => {
      window.clearTimeout(CONSULT_DETAILS_SAVE_TIMER);
      /* Debounced: a nurse setting all four in a row makes one request. */
      CONSULT_DETAILS_SAVE_TIMER = window.setTimeout(persistConsultClientDetails, 700);
    });
  });
}

/** Fill the residence and catchment for the patient now in the context bar. */
function loadConsultAddress(patientId, known) {
  if (!window.FP_API || FP_API.mode === 'static') return;   /* demo copy keeps its sample */
  if (!patientId) { applyConsultAddress(null); return; }
  /* Paint whatever the worklist row already carried, so the old address never
     lingers while the request is in flight - then read the full row, which is
     also where the zone code comes from. */
  if (known) applyConsultAddress(known);
  /* A different client: drop the previous one's answers before prefilling. */
  if (CONSULT_DETAILS_FOR !== patientId) {
    clearConsultClientDetails();
    CONSULT_DETAILS_FOR = patientId;
    setClientRecord(null);          /* never show one client's record under another's name */
  }
  FP_API.getClient(patientId)
    .then(c => {
      applyConsultAddress(c && c.residence);
      applyConsultClientDetails(c);
      setClientRecord(c);
    })
    .catch(() => {
      if (!known) applyConsultAddress(null);
      setClientRecord(null, 'The register could not be read just now.');
    });
}

/* =============================================================================
   "On file for this client" - the saved record, beside the form
   -----------------------------------------------------------------------------
   The Visit details row left half its width empty, and the four standing
   details (education, profession, marital status, catchment) are now
   pre-filled, which raises a fair question the form could not answer: is what I
   am looking at what the register HOLDS, or what I just typed?

   This card answers it. It shows fp_enrollments as it stands - never the form -
   and marks a row "edited" when the control now differs from the stored value.
   So "already on file" and "entered just now" are never the same thing on
   screen, and the nurse can see at a glance what this visit is about to change.

   It is read-only by design: everything here is editable in the form to its
   left, and a second place to type the same fact is a second place for the two
   to disagree.
   ============================================================================= */
let CONSULT_CLIENT_RECORD = null;      /* last row read from the register */

function fpRecEsc(v) {
  return String(v == null ? '' : v).replace(/[&<>"]/g, c => (
    { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
}

function fpRecDate(v) {
  const d = String(v || '').trim();
  if (!d || d.indexOf('1970-01-01') === 0 || d.indexOf('0000') === 0) return null;
  return (typeof fmtDate === 'function') ? fmtDate(d) : d;
}

/* Register value vs what the control shows now. */
function fpRecRow(label, stored, controlId, opts) {
  const shown = controlId ? (document.getElementById(controlId)?.value || '').trim() : '';
  const saved = String(stored == null ? '' : stored).trim();
  const edited = !!controlId && shown !== '' && saved !== '' &&
                 shown.toLowerCase() !== saved.toLowerCase();
  const isNew  = !!controlId && shown !== '' && saved === '';
  const value  = saved !== '' ? fpRecEsc(saved)
               : '<i class="rec-none">' + ((opts && opts.empty) || 'Not recorded') + '</i>';
  const flag = edited ? '<span class="rec-flag edit" title="Differs from the saved value - this visit will change it">edited</span>'
             : isNew  ? '<span class="rec-flag new" title="Not on file yet - this visit will add it">new</span>'
             : '';
  return '<div class="rec-row"><span>' + fpRecEsc(label) + '</span><b>' + value + flag + '</b></div>';
}

function renderClientRecordCard() {
  const host = document.getElementById('client-record-card');
  if (!host) return;

  if (!window.FP_API || FP_API.mode === 'static') { host.innerHTML = ''; return; }

  if (!window.FP_CURRENT_PATIENT_ID) {
    host.innerHTML = '<div class="rec-head"><b>On file</b></div>' +
      '<div class="rec-empty">Select a client to see what the FP register already holds for her.</div>';
    return;
  }

  const c = CONSULT_CLIENT_RECORD;
  if (c === null) {
    host.innerHTML = '<div class="rec-head"><b>On file</b></div><div class="rec-empty">Reading the register...</div>';
    return;
  }

  /* `enrolled` is the enrolled_date, and it is what makes her a register entry.
     The four standing details are saved before that - clients.php PATCH creates
     a details-only row (enrolled_date NULL) the moment they are picked - so the
     card shows saved values and "not yet enrolled" at the same time, which is
     exactly the true state: her details are on file, her enrolment is not. */
  const enrolled = !!c.enrolled;

  let html = '<div class="rec-head"><b>On file</b>' +
    (enrolled ? '<span class="rec-sub">FP register</span>'
              : '<span class="rec-flag new">not yet enrolled</span>') + '</div>';

  html += fpRecRow('Education level', c.educationLevel, 'edu-level');
  html += fpRecRow('Profession',      c.profession,     'profession');
  html += fpRecRow('Marital status',  c.maritalStatus,  'marital-status');
  html += fpRecRow('Catchment',       c.catchment,      'catchment');

  if (enrolled) {
    html += '<div class="rec-sep"></div>';
    html += fpRecRow('Current method', c.methodLabel || c.method, null, { empty: 'None recorded' });
    html += fpRecRow('Status',         c.status,                  null, { empty: '-' });
    html += fpRecRow('Enrolled',       fpRecDate(c.enrolled),     null, { empty: '-' });
    html += fpRecRow('Last visit',     fpRecDate(c.lastVisit),    null, { empty: 'First visit' });
    html += fpRecRow('Next appointment', fpRecDate(c.nextVisit),  null, { empty: 'None booked' });
  } else {
    const anyDetail = !!(c.educationLevel || c.profession || c.maritalStatus || c.catchment);
    html += '<div class="rec-empty">' + (anyDetail
      ? 'These details are saved. She joins the FP register when this consultation is completed.'
      : 'Not in the FP register yet - completing this consultation enrols her.') + '</div>';
  }

  host.innerHTML = html;
}

function setClientRecord(client, message) {
  CONSULT_CLIENT_RECORD = client || (message ? {} : null);
  renderClientRecordCard();
  /* The partner panel reads this same record - refresh it, and prefill the
     three fields for a client who already has a partner on file. */
  if (typeof applyConsultPartnerDetails === 'function') applyConsultPartnerDetails();
  if (typeof applyConsultAccompanied === 'function') applyConsultAccompanied();
  if (typeof applyConsultPathway === 'function') applyConsultPathway();
  /* The obstetric history lives in its own table, so it is fetched separately
     rather than riding on the client record. */
  if (typeof applyConsultPermMethod === 'function') applyConsultPermMethod();
  if (typeof renderMethodPlanOnFile === 'function') renderMethodPlanOnFile();
  if (typeof applyMethodPlan === 'function') applyMethodPlan();
  if (typeof loadObstetric === 'function') loadObstetric(window.FP_CURRENT_PATIENT_ID);
  /* Today's prescription and consumables are per client per date too. */
  if (window.FP_RX) FP_RX.loadOnFile();
  if (window.FP_CONS) FP_CONS.loadOnFile();
  if (typeof loadFollowupVisits === 'function') loadFollowupVisits();
  /* The WHO MEC answers are per client per visit, like the lab request. */
  if (typeof loadEligAnswers === 'function') {
    loadEligAnswers(window.FP_CURRENT_PATIENT_ID, document.getElementById('consult-date')?.value);
  }
  /* The Decision stage shows the standing method from this same record, and
     the client only just changed - re-read her consultation history with it. */
  if (typeof loadMethodOnFile === 'function') loadMethodOnFile(true);
  if (message) {
    const host = document.getElementById('client-record-card');
    if (host) host.innerHTML = '<div class="rec-head"><b>On file</b></div><div class="rec-empty">' + fpRecEsc(message) + '</div>';
  }
}

/* The "edited" / "new" flags compare against the live controls, so re-render
   whenever one of the four changes. */
function wireClientRecordCard() {
  CONSULT_CLIENT_DETAILS.forEach(spec => {
    const sel = document.getElementById(spec.id);
    if (!sel || sel.dataset.recordCardBound) return;
    sel.dataset.recordCardBound = '1';
    sel.addEventListener('change', renderClientRecordCard);
  });
  renderClientRecordCard();
}

function applyLiveClientDefaults() {
  if (!window.FP_API || FP_API.mode === 'static') return;
  if (fpConsultHasRealClient()) return;
  setConsultModalText('consult-client-upid', '-');
  setConsultModalText('consult-client-name', 'No client selected');
  if (typeof syncConsultIdentityChips === 'function') syncConsultIdentityChips();
  setConsultModalText('consult-client-sex-age', '-');
  setConsultModalText('consult-client-phone', '-');
  const avatar = document.querySelector('#page-consultation .client-context-bar .ava-lg');
  if (avatar) avatar.textContent = '?';
  const phone = document.getElementById('visit-phone');
  if (phone && phone.value === '0788 765 434') phone.value = '';
  /* No client yet: clear the prototype's village rather than leaving it as a
     plausible-looking address attached to nobody. */
  applyConsultAddress(null);
  setClientRecord(null);
}
window.fpConsultHasRealClient = fpConsultHasRealClient;

/* =============================================================================
   Identity chips in the context bar
   -----------------------------------------------------------------------------
   Two jobs, both about not being misread.

   1. Show Medisoft's own patients.patient_id. Every other table - vital_sign,
      diag_client, fp_enrollments, fp_consultations - joins on it, so it is the
      number you need in hand when checking the form against the database, and
      it was the one identifier the form never showed. The UPID beside it is the
      human-facing card number; they are not interchangeable, so they are
      labelled apart rather than merged into one "Client" field.

   2. Keep the colour honest. The bar is tinted per KIND of fact, and the tint
      drains to grey whenever no real client is loaded - the prototype's
      placeholder must never be dressed up in the same confident colour as a
      patient actually pulled from the register.

   Called from refreshConsultationCompletionState(), which runs on every change,
   because - as the consultation date learnt the hard way - a mirror wired only
   to the event that first set a value will sooner or later disagree with it. */
function syncConsultIdentityChips() {
  const bar = document.querySelector('#page-consultation .client-context-bar');
  if (!bar) return;

  const live = !!(window.FP_API && FP_API.mode !== 'static');
  const pid  = window.FP_CURRENT_PATIENT_ID || null;
  const real = (typeof fpConsultHasRealClient === 'function') ? fpConsultHasRealClient() : !!pid;

  /* The demo copy has no Medisoft, so it has no patient_id to show - an empty
     "Patient ID -" there would only look like a fault. */
  document.getElementById('consult-pid-item')?.classList.toggle('hidden', !live);
  const out = document.getElementById('consult-client-pid');
  if (out) out.textContent = pid ? String(pid) : '-';

  bar.classList.toggle('no-client', !real);
}
window.syncConsultIdentityChips = syncConsultIdentityChips;

/* Context bar mirrors the consultation date field (dd/mm/yyyy) */
function syncConsultContextDate() {
  const out = document.getElementById('consult-context-date');
  const v = document.getElementById('consult-date')?.value;
  if (!out || !v) return;
  const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(v);
  out.textContent = m ? m[3] + '/' + m[2] + '/' + m[1] : v;
}

function consultDateValue() {
  const inp = document.getElementById('consult-date') ||
    document.querySelector('#page-consultation .fp-form-pane[data-tab="general"] input[type="date"]');
  if (inp && inp.value) return inp.value;
  return (window.FP_API && FP_API.mode !== 'static') ? fpTodayISO() : '2026-05-17';
}

function computeBmi() {
  const w = parseFloat(document.getElementById('vs-weight')?.value);
  const h = parseFloat(document.getElementById('vs-height')?.value);
  const out = document.getElementById('vs-bmi');
  if (!w || !h) { if (out) out.value = ''; return null; }
  const bmi = w / Math.pow(h / 100, 2);
  if (!isFinite(bmi) || bmi <= 0) { if (out) out.value = ''; return null; }
  const rounded = Math.round(bmi * 10) / 10;
  if (out) {
    const label = rounded < 18.5 ? 'underweight' : rounded < 25 ? 'normal' : rounded < 30 ? 'overweight' : 'obese';
    out.value = rounded + ' - ' + label;
  }
  return rounded;
}

/* ---- C13 HIV+ -- auto-answered from the HIV Care register ----------------
   The FP forms capture no HIV field, so the answer is fetched server-side:
   the shared patient is cross-matched against hiv_patients (medisoft id or
   NIDA). A match auto-answers "Y" with the register detail as its source,
   exactly like the vitals and obstetric rows - and exactly like them the
   nurse can override it manually.

   NO MATCH IS NOT A "N". Absence from the HIV register only means this system
   does not know the client to be positive - she may be untested or in care
   elsewhere. Auto-answering "N" would fabricate a negative and quietly unblock
   the copper/hormonal IUD caution rows, so a non-match only ever CLEARS the
   auto answer: the row returns to the nurse. */
let FP_HIV_PREFILL_SEQ = 0;
function refreshHivStatusPrefill() {
  if (typeof setEligAnswer !== 'function') return;
  const seq = ++FP_HIV_PREFILL_SEQ;
  const pid = window.FP_CURRENT_PATIENT_ID;
  if (!pid || !window.FP_API || FP_API.mode === 'static') {
    clearEligAutoAnswer('C13');
    return;
  }
  FP_API.hivStatus(pid).then(res => {
    if (seq !== FP_HIV_PREFILL_SEQ) return;   /* the client changed mid-flight */
    if (res && res.found) {
      const detail = 'HIV Care register' +
        (res.status ? ': ' + res.status : '') +
        (res.hivCode ? ' (' + res.hivCode + ')' : '');
      setEligAnswer('C13', 'Y', { auto: true, source: detail });
    } else {
      clearEligAutoAnswer('C13');
    }
  }).catch(() => {
    /* A transient failure must neither fabricate nor retract: the row stays
       exactly as it is, for the nurse to answer. */
  });
}

function refreshEligibilityPrefill() {
  if (typeof setEligAnswer !== 'function') return;
  const auto = (no, val, src) => setEligAnswer(no, val, { auto: true, source: src });
  const clear = no => clearEligAutoAnswer(no);
  const DAY = 86400000;

  /* A1 Nulligravida ← gravidity */
  const grav = document.getElementById('obs-gravidity')?.value;
  if (grav === '' || grav == null) clear('A1');
  else auto('A1', parseInt(grav, 10) === 0 ? 'Y' : 'N', 'Gravidity = ' + grav);

  /* A2-A8 postpartum windows ← date of last delivery + breastfeeding */
  const ppRows = ['A2', 'A3', 'A4', 'A5', 'A6', 'A7', 'A8'];
  const delivery = document.getElementById('obs-last-delivery')?.value;
  const bfRaw = document.getElementById('breastfeeding')?.value;
  const bf = bfRaw === 'Yes' ? true : (bfRaw === 'No' ? false : null);
  if (!delivery || bf === null) {
    ppRows.forEach(clear);
  } else {
    const days = Math.floor((new Date(consultDateValue()) - new Date(delivery)) / DAY);
    const src = 'delivery ' + (typeof fmtDate === 'function' ? fmtDate(delivery) : delivery) +
                ' (' + days + ' d), ' + (bf ? 'breastfeeding' : 'not breastfeeding');
    const win = days < 0 ? null : (days < 2 ? '48h' : days < 28 ? '4wk' : days < 42 ? '6wk' : days < 183 ? '6mo' : 'none');
    if (win === null) { ppRows.forEach(clear); }
    else {
      auto('A2', (bf && win === '48h') ? 'Y' : 'N', src);
      auto('A3', (!bf && win === '48h') ? 'Y' : 'N', src);
      auto('A4', (bf && win === '4wk') ? 'Y' : 'N', src);
      auto('A5', (!bf && win === '4wk') ? 'Y' : 'N', src);
      auto('A6', (bf && win === '6wk') ? 'Y' : 'N', src);
      auto('A7', (!bf && win === '6wk') ? 'Y' : 'N', src);
      auto('A8', (bf && (win === '6wk' || win === '6mo')) ? 'Y' : 'N', src);
    }
  }

  /* A9 post-abortion < 6 weeks ← date of last abortion */
  const abortion = document.getElementById('obs-last-abortion')?.value;
  if (!abortion) clear('A9');
  else {
    const days = Math.floor((new Date(consultDateValue()) - new Date(abortion)) / DAY);
    if (days < 0) clear('A9');
    else auto('A9', days < 42 ? 'Y' : 'N', 'abortion ' + (typeof fmtDate === 'function' ? fmtDate(abortion) : abortion) + ' (' + days + ' d)');
  }

  /* BMI-derived rows */
  const bmi = computeBmi();
  if (bmi === null) clear('C3');
  else auto('C3', bmi > 30 ? 'Y' : 'N', 'BMI ' + bmi);

  /* C4 BP > 140/90 ← vitals BP */
  const sys = parseFloat(document.getElementById('vs-bp-sys')?.value);
  const dia = parseFloat(document.getElementById('vs-bp-dia')?.value);
  if (!sys && !dia) clear('C4');
  else if (sys || dia) auto('C4', (sys > 140 || dia > 90) ? 'Y' : 'N', 'BP ' + (sys || '?') + '/' + (dia || '?'));

  /* A11 "two of: age>35, tobacco, obesity" - tobacco is not captured, so only
     conclude when it cannot change the outcome. */
  const age = consultClientAge();
  if (age !== null && bmi !== null) {
    const known = (age > 35 ? 1 : 0) + (bmi > 30 ? 1 : 0);
    if (known >= 2)      auto('A11', 'Y', 'age ' + age + ', BMI ' + bmi);
    else if (known === 0) auto('A11', 'N', 'age ' + age + ', BMI ' + bmi + ' (tobacco cannot reach 2 signs alone)');
    else clear('A11');
  } else clear('A11');

  /* C15 pregnancy ← pregnancy status */
  const preg = document.getElementById('pregnancy-status')?.value;
  if (preg === 'Pregnant') auto('C15', 'Y', 'pregnancy status: Pregnant');
  else if (preg === 'Not pregnant') auto('C15', 'N', 'pregnancy status: Not pregnant');
  else clear('C15');
}

/* ---- Autosave + resume (localStorage; survives refresh and power cuts) ---- */
function fpHHMM(d) {
  return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
}
function fpDDMMYYYY(d) {
  return String(d.getDate()).padStart(2, '0') + '/' + String(d.getMonth() + 1).padStart(2, '0') + '/' + d.getFullYear();
}
const CONSULT_DRAFT_KEY = (window.fpStoreKey ? fpStoreKey('fp-consult-draft-v1') : 'fp-consult-draft-v1');
/* One-time migration: adopt a draft saved under the old un-prefixed key */
try {
  if (window.fpStoreKey && !localStorage.getItem(CONSULT_DRAFT_KEY) && localStorage.getItem('fp-consult-draft-v1')) {
    localStorage.setItem(CONSULT_DRAFT_KEY, localStorage.getItem('fp-consult-draft-v1'));
    localStorage.removeItem('fp-consult-draft-v1');
  }
} catch (e) {}
let CONSULT_AUTOSAVE_TIMER = null;

function consultDraftFields() {
  return [...document.querySelectorAll('#page-consultation input, #page-consultation select, #page-consultation textarea')]
    .filter(c => !c.closest('.repeater-table') && !c.closest('.yn-toggle') && c.type !== 'button');
}

function consultFieldKey(c, i) { return c.id || 'fx' + i; }

function saveConsultDraft() {
  try {
    /* No real client on the page (live mode: nothing loaded yet, or a client
       switch was cancelled) -> never write a draft: it would overwrite the
       draft of the client who IS being worked on. */
    if (typeof fpConsultHasRealClient === 'function' && window.FP_API && FP_API.mode !== 'static' && !fpConsultHasRealClient()) {
      setAutosaveStatus('Autosave on');
      return;
    }
    const fields = {};
    consultDraftFields().forEach((c, i) => {
      /* Radio groups serialize as one key (their shared name) holding the
         checked value - positional keys for individual buttons would shift
         whenever the DOM around them changes. */
      if (c.type === 'radio') {
        if (!c.name) return;
        if (!(c.name in fields)) {
          const checked = document.querySelector(`input[name="${c.name}"]:checked`);
          if (checked) fields[c.name] = checked.value;
        }
        return;
      }
      const v = c.type === 'checkbox' ? c.checked : c.value;
      if (v !== '' && v !== false) fields[consultFieldKey(c, i)] = v;
    });
    /* An empty form is not a draft: saving one would trigger misleading
       "unfinished draft" prompts (e.g. right after a reset or client switch). */
    const eligAnswers = (typeof getEligAnswers === 'function') ? getEligAnswers() : {};
    if (Object.keys(fields).length === 0 && Object.keys(eligAnswers).length === 0) {
      localStorage.removeItem(CONSULT_DRAFT_KEY);
      setAutosaveStatus('Autosave on');
      return;
    }
    const draft = {
      ts: Date.now(),
      client: document.getElementById('consult-client-upid')?.textContent || '',
      name: document.getElementById('consult-client-name')?.textContent || '',
      sexAge: document.getElementById('consult-client-sex-age')?.textContent || '',
      phone: document.getElementById('consult-client-phone')?.textContent || '',
      patientId: window.FP_CURRENT_PATIENT_ID || null,
      visitCode: window.FP_CURRENT_VISIT_CODE || null,
      stage: activeStageKey(),
      fields,
      elig: eligAnswers
    };
    localStorage.setItem(CONSULT_DRAFT_KEY, JSON.stringify(draft));
    setAutosaveStatus('Saved · ' + fpHHMM(new Date()));
  } catch (e) { /* storage unavailable - degrade silently */ }
}

function clearConsultDraft() {
  try { localStorage.removeItem(CONSULT_DRAFT_KEY); } catch (e) {}
  setAutosaveStatus('Autosave on');
  document.getElementById('consult-resume-banner')?.classList.add('hidden');
}

var CONSULT_AUTOSAVE_SUSPENDED = false;
function scheduleConsultAutosave() {
  if (CONSULT_AUTOSAVE_SUSPENDED) return;
  setAutosaveStatus('Saving...');
  window.clearTimeout(CONSULT_AUTOSAVE_TIMER);
  CONSULT_AUTOSAVE_TIMER = window.setTimeout(saveConsultDraft, 800);
}

function setAutosaveStatus(text) {
  const n = document.getElementById('consult-autosave-text');
  if (n) n.textContent = text;
}

function wireConsultAutosave() {
  const page = document.getElementById('page-consultation');
  if (!page || page.dataset.autosaveBound) return;
  page.dataset.autosaveBound = '1';
  page.addEventListener('input', scheduleConsultAutosave);
  page.addEventListener('change', scheduleConsultAutosave);
}

function maybeOfferDraftResume() {
  let draft = null;
  try { draft = JSON.parse(localStorage.getItem(CONSULT_DRAFT_KEY) || 'null'); } catch (e) {}
  const banner = document.getElementById('consult-resume-banner');
  if (!banner || !draft || !draft.fields || Object.keys(draft.fields).length === 0) return;
  if (banner.dataset.decided) return;

  const when = new Date(draft.ts);
  const whenLabel = fpDDMMYYYY(when) + ' ' + fpHHMM(when);
  banner.innerHTML =
    '<span class="icon-holder">' + (typeof fpIcon === 'function' ? fpIcon('clipboard', 18) : '') + '</span>' +
    '<div class="resume-text"><b>Unfinished consultation found</b> - ' +
    (draft.name || 'client') + ' (' + (draft.client || '-') + '), saved ' + whenLabel + '.</div>' +
    '<button class="btn btn-sm btn-blue" id="consult-resume-yes" type="button">Resume draft</button>' +
    '<button class="btn btn-sm" id="consult-resume-no" type="button">Discard</button>';
  banner.classList.remove('hidden');

  document.getElementById('consult-resume-yes')?.addEventListener('click', () => {
    applyConsultDraft(draft);
    banner.classList.add('hidden');
    banner.dataset.decided = '1';
    showConsultationToast('Draft restored - continuing where you left off.', 'success');
  });
  document.getElementById('consult-resume-no')?.addEventListener('click', () => {
    clearConsultDraft();
    banner.dataset.decided = '1';
    showConsultationToast('Saved draft discarded.', 'info');
  });
}

function applyConsultDraft(draft) {
  /* Restore the client the draft belongs to, so form data and the client
     bar can never point at two different patients. */
  if (draft.client) {
    setConsultModalText('consult-client-upid', draft.client);
    setConsultModalText('consult-client-name', draft.name || '-');
    if (draft.sexAge) setConsultModalText('consult-client-sex-age', draft.sexAge);
    if (draft.phone)  setConsultModalText('consult-client-phone', draft.phone);
    const avatar = document.querySelector('#page-consultation .client-context-bar .ava-lg');
    if (avatar) avatar.textContent = initialsFromClientName(draft.name || '');
    /* Medisoft identity travels with the draft (billing + save need it) */
    if (draft.patientId) window.FP_CURRENT_PATIENT_ID = draft.patientId;
    if (draft.visitCode) window.FP_CURRENT_VISIT_CODE = draft.visitCode;
    if (typeof applyLiveClientDefaults === 'function') applyLiveClientDefaults();
    /* A draft carries the client, not their registry record: re-read the
       residence rather than restoring whatever the fields held when the draft
       was written (reception may have corrected it since). */
    if (typeof loadConsultAddress === 'function') loadConsultAddress(draft.patientId);
  }
  const fields = draft.fields || {};
  consultDraftFields().forEach((c, i) => {
    if (c.type === 'radio') return; /* radio groups restore by name below */
    const key = consultFieldKey(c, i);
    if (!(key in fields)) return;
    if (c.readOnly || c.disabled) return;
    if (c.type === 'checkbox') c.checked = !!fields[key];
    else c.value = fields[key];
  });
  /* Radio groups: one key (the shared name) holding the checked value */
  Object.keys(fields).forEach(key => {
    const group = document.querySelectorAll(`#page-consultation input[type="radio"][name="${key}"]`);
    if (!group.length) return;
    group.forEach(r => { r.checked = (r.value === fields[key]); });
  });
  /* A DRAFT CAN CARRY THE PROTOTYPE'S FROZEN DATE BACK INTO A LIVE FORM.
     The loop above restores every saved field by assignment - no `change`
     event - so a draft written while the consultation date was still the demo
     value (2026-05-17) silently put that date back, and nothing that depends on
     it was told. That is what makes the context bar read 07/09/2026 while the
     diagnosis panel underneath it says "no diagnosis recorded on 17/05/2026":
     the bar is the value set at start-up, the panel is the value the draft has
     just restored.

     applyLiveDateDefaults() replaces only an empty or demo date, so a date the
     nurse actually chose for this visit still survives the restore. Then sync
     the bar and reload the two panels that are keyed by the date. */
  if (typeof applyLiveDateDefaults === 'function') applyLiveDateDefaults();
  if (typeof syncConsultContextDate === 'function') syncConsultContextDate();
  if (window.FP_VITALS && FP_VITALS.loadForDate) FP_VITALS.loadForDate(
    document.getElementById('consult-date')?.value);
  if (window.FP_DIAGNOSES) FP_DIAGNOSES.load(true);
  if (window.FP_COMPLAINTS) FP_COMPLAINTS.load(true);

  /* Re-run branching so conditional blocks reopen */
  ['cons-type', 'vasec-tubal', 'accompanied-by', 'prev-util', 'prev-util-2', 'pregnancy-status', 'breastfeeding', 'discharging-check']
    .forEach(id => document.getElementById(id)?.dispatchEvent(new Event('change', { bubbles: true })));
  /* The product select's options depend on the chosen method, which was only
     just restored - rebuild them, then re-apply the saved product. */
  syncMethodProduct(fields['method-product'] || '');
  syncUserCategory();
  /* Restore eligibility answers (manual + overrides), then re-run prefill */
  if (typeof restoreEligAnswers === 'function') restoreEligAnswers(draft.elig || {});
  refreshEligibilityPrefill();
  if (typeof refreshVitalFlags === 'function') refreshVitalFlags();
  if (draft.stage) activateStage(draft.stage);
  refreshConsultationCompletionState();
  saveConsultDraft();
}
