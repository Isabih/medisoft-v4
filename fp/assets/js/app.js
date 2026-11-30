/* =============================================================================
   app.js -- Entrypoint
   ============================================================================= */

document.addEventListener('DOMContentLoaded', function(){

  /* Topbar logo fallback */
  document.querySelectorAll('img[data-fallback="text"]').forEach(function(img){
    img.addEventListener('error', function(){
      img.style.display = 'none';
      var next = img.nextElementSibling;
      if (next) next.classList.remove('hidden');
    });
  });

  /* Default landing page = Worklist */
  if (typeof renderWorklist === 'function') {
    renderWorklist();
    if (typeof wireWorklistFilters === 'function') wireWorklistFilters();
  }

  /* Pre-init consultation form so branching is wired before user opens the tab */
  if (typeof initConsultationForm === 'function') initConsultationForm();

  /* Global deep links: data-goto="worklist:<tab>[:<method>]" | "fplist[:<method>]" */
  document.body.addEventListener('click', function(e){
    var g = e.target.closest('[data-goto]');
    if (!g) return;
    var parts = String(g.dataset.goto).split(':');
    if (parts[0] === 'worklist') {
      if (typeof showFpPage === 'function') showFpPage('Worklist');
      if (typeof wlGoto === 'function') wlGoto(parts[1] || 'today', parts[2] || null);
    } else if (parts[0] === 'fplist') {
      if (typeof showFpPage === 'function') showFpPage('FpList');
      if (typeof fplGoto === 'function') fplGoto(parts[1] || 'all');
    }
  });

  /* Global click delegation for data-action attributes */
  document.body.addEventListener('click', function(e){
    var t = e.target.closest('[data-action]');
    if (!t) return;
    var a = t.dataset.action;
    switch (a) {
      case 'open-client':
        if (typeof openClientModal === 'function') openClientModal(t.dataset.id);
        break;
      case 'give-care':
      case 'new-consultation':
        if (typeof showFpPage === 'function') showFpPage('Consultation');
        break;
      case 'close-client-modal':
        if (typeof closeClientModal === 'function') closeClientModal();
        break;
      case 'give-care-from-modal':
        if (typeof openGiveCareFromModal === 'function') openGiveCareFromModal();
        break;
      case 'open-fp-list':
        if (typeof showFpPage === 'function') showFpPage('FpList');
        break;
      case 'view-client':
        if (typeof openClientModal === 'function') openClientModal(t.dataset.id);
        break;
    }
  });

  /* Keyboard access for div-based controls (sidebar items, tabs, chips) */
  document.querySelectorAll('.sidebar .nav-item, .section-tab').forEach(function(n){
    n.setAttribute('role', 'button');
    n.setAttribute('tabindex', '0');
  });
  document.body.addEventListener('keydown', function(e){
    if (e.key !== 'Enter' && e.key !== ' ') return;
    var t = e.target;
    if (t.matches && t.matches('.nav-item, .section-tab, .today-picker-filter, .priority-item.linked, tr.linked-row')) {
      e.preventDefault();
      t.click();
    }
  });

  /* Deep-link targets reachable by keyboard */
  document.querySelectorAll('.priority-item.linked, tr.linked-row, .kpi-monitor-card.linked').forEach(function(n){
    n.setAttribute('tabindex', '0');
  });

  /* Esc closes the client modal */
  document.addEventListener('keydown', function(e){
    if (e.key === 'Escape' && typeof closeClientModal === 'function') closeClientModal();
  });

  /* Click outside dropdowns closes them */
  document.addEventListener('click', function(e){
    if (!e.target.closest('.filter-wrap')) {
      document.querySelectorAll('.dropdown.open').forEach(function(d){ d.classList.remove('open'); });
    }
  });
});
