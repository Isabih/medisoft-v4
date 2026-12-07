/* =============================================================================
   navigation.js - Sidebar page switching
   -----------------------------------------------------------------------------
   Active pages (ordered in the sidebar):
     Consultation | Worklist | FpList | FpRegistrations | Appointments | Dashboard | Reports

   To add a new top-level page:
     1. Add a `<div id="page-X" class="page hidden">` in index.html
     2. Add a sidebar `<div class="nav-item" data-page="X">`
     3. Add an entry in the `map` object below
   ----------------------------------------------------------------------------- */

(function initialPageState() {
  const ids = ['consultation', 'worklist', 'fp-list', 'fp-noid', 'fp-registrations', 'appointments', 'dashboard', 'reports'];
  ids.forEach(id => {
    const p = document.getElementById('page-' + id);
    if (p) p.classList.add('hidden');
  });
  document.getElementById('page-worklist')?.classList.remove('hidden');
})();

document.querySelectorAll('.sidebar .nav-item').forEach(el => {
  el.addEventListener('click', () => {
    const label = el.dataset.page || el.textContent.trim();
    showFpPage(label, el);
  });
});

function showFpPage(label, navEl) {
  document.querySelectorAll('.sidebar .nav-item').forEach(n => n.classList.remove('active'));
  if (navEl) navEl.classList.add('active');
  else {
    const matching = document.querySelector(`.sidebar .nav-item[data-page="${label}"]`);
    if (matching) matching.classList.add('active');
  }

  document.querySelectorAll('main.content > .page').forEach(p => p.classList.add('hidden'));

  const map = {
    Consultation: { id: 'page-consultation', init: () => typeof initConsultationForm === 'function' && initConsultationForm() },
    Worklist:     { id: 'page-worklist',     init: () => typeof renderWorklist === 'function' && renderWorklist() },
    FpList:       { id: 'page-fp-list',      init: () => typeof renderFpListPage === 'function' && renderFpListPage() },
    FpNoId:       { id: 'page-fp-noid',       init: () => typeof renderFpNoIdPage === 'function' && renderFpNoIdPage() },
    FpRegistrations: { id: 'page-fp-registrations', init: () => typeof renderFpRegistrationsPage === 'function' && renderFpRegistrationsPage() },
    Appointments: { id: 'page-appointments', init: () => typeof renderAppointmentsPage === 'function' && renderAppointmentsPage() },
    Dashboard:    { id: 'page-dashboard',    init: () => typeof renderDashboard === 'function' && renderDashboard() },
    Reports:      { id: 'page-reports',      init: () => typeof renderReportsPage === 'function' && renderReportsPage() },
  };

  const entry = map[label];
  if (!entry) return;
  const page = document.getElementById(entry.id);
  if (page) page.classList.remove('hidden');
  if (entry.init) entry.init();

  const crumb = document.getElementById('crumb-page');
  if (crumb) {
    const crumbLabels = {
      Consultation: 'New Consultation',
      FpList: 'FP List',
      FpNoId: 'FP List (No ID)',
      FpRegistrations: 'FP Registrations',
      Appointments: 'Appointments',
      Worklist: 'Worklist',
      Dashboard: 'Dashboard',
      Reports: 'Reports'
    };
    crumb.textContent = crumbLabels[label] || label;
  }
}

window.showFpPage = showFpPage;
