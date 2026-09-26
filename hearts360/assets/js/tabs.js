/* =============================================================================
   tabs.js — Modal tab switching (patient-modal & care-modal)
   -----------------------------------------------------------------------------
   The page-level tabs (status filter, disease filter, etc.) are wired inside
   their respective feature files. This file only contains the MODAL tabs.
   ----------------------------------------------------------------------------- */

  // Patient-modal tab toggle — switches both the tab chrome and the matching pane
  document.querySelectorAll('.modal-tab').forEach(el => {
    el.addEventListener('click', () => {
      document.querySelectorAll('.modal-tab').forEach(t => t.classList.remove('active'));
      el.classList.add('active');
      const pane = el.getAttribute('data-pane');
      document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
      const target = document.getElementById('pane-' + pane);
      if (target) target.classList.add('active');
      if (pane === 'vitals') {
          renderVitalsCharts();
          if (window.currentModalPatient && typeof window.fetchAndRenderMedisoftTrends === 'function') {
              window.fetchAndRenderMedisoftTrends(window.currentModalPatient.id);
          }
      }
    });
  });


  // Care-modal tab switching (separate from patient-modal tabs)
  document.querySelectorAll('.care-tab').forEach(el => {
    el.addEventListener('click', () => {
      // Consultation tabs stay locked until today's vitals are recorded
      // (applyCareTabsGate in modals.js sets .is-locked).
      if (el.classList.contains('is-locked')) return;
      document.querySelectorAll('.care-tab').forEach(t => t.classList.remove('active'));
      el.classList.add('active');
      const paneId = el.getAttribute('data-pane');
      document.querySelectorAll('#careModal .tab-pane').forEach(p => p.classList.remove('active'));
      const target = document.getElementById('pane-' + paneId);
      if (target) target.classList.add('active');
      if (paneId === 'c-vitals-trend') renderCareCharts();
    });
  });

