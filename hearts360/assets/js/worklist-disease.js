/* =============================================================================
   worklist-disease.js — Disease filter tabs at the top of the Worklist page
   -----------------------------------------------------------------------------
   The disease tabs only drive row filtering and active-tab state. KPI cards
   and status-pill counts are owned by the live worklist summary refresh.
   ----------------------------------------------------------------------------- */

/* ---- Wire up the disease tabs on the Worklist page ---- */
document.querySelectorAll('#page-worklist .disease-tab[data-disease]').forEach((tab) => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('#page-worklist .disease-tab').forEach((t) =>
      t.classList.remove('active')
    );
    tab.classList.add('active');
    const diseaseKey = tab.dataset.disease || 'all';
    if (diseaseKey === 'all' && typeof window.initWorklistData === 'function') {
      window.initWorklistData();
    }
    if (typeof window.setWorklistDiseaseFilter === 'function') {
      window.setWorklistDiseaseFilter(diseaseKey);
    }
  });
});
