/* =============================================================================
   navigation.js - sidebar page switching (same mechanism as fp/assets/js/navigation.js)
   Pages: Dashboard | Worklist | EyeList | Appointments | Consultation | Register.
   To add a page: a <div id="page-X" class="page hidden"> in index.html, a sidebar
   <div class="nav-item" data-page="X">, and an entry in `map` below.
   ============================================================================= */

document.querySelectorAll('.sidebar .nav-item').forEach(function (el) {
  el.addEventListener('click', function () { showEyePage(el.dataset.page, el); });
  el.setAttribute('role', 'button');
  el.setAttribute('tabindex', '0');
  el.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); el.click(); } });
});

function showEyePage(label, navEl) {
  document.querySelectorAll('.sidebar .nav-item').forEach(function (n) { n.classList.remove('active'); });
  var nav = navEl || document.querySelector('.sidebar .nav-item[data-page="' + label + '"]');
  if (nav) nav.classList.add('active');
  document.querySelectorAll('main.content > .page').forEach(function (p) { p.classList.add('hidden'); });

  var map = {
    Dashboard:    { id: 'page-dashboard',    crumb: 'Dashboard',    init: function () { if (typeof renderDashboard === 'function') renderDashboard(); } },
    EyeList:      { id: 'page-eye-list',      crumb: 'Eye-care List', init: function () { if (typeof renderEyeList === 'function') renderEyeList(); } },
    Appointments: { id: 'page-appointments',  crumb: 'Appointments', init: function () { if (typeof renderAppointmentsPage === 'function') renderAppointmentsPage(); } },
    Worklist:     { id: 'page-worklist',     crumb: 'Worklist',     init: function () { if (typeof renderWorklist === 'function') renderWorklist(); } },
    Consultation: { id: 'page-consultation', crumb: 'Consultation', init: function () { if (typeof showConsultation === 'function') showConsultation(); } },
    Register:     { id: 'page-register',     crumb: 'Eye Register', init: function () { if (typeof renderRegister === 'function') renderRegister(); } }
  };
  var entry = map[label];
  if (!entry) return;
  var page = document.getElementById(entry.id);
  if (page) page.classList.remove('hidden');
  var crumb = document.getElementById('crumb-page');
  if (crumb) crumb.textContent = entry.crumb;
  if (entry.init) entry.init();
  try { window.scrollTo(0, 0); } catch (e) { /* ignore */ }
}
window.showEyePage = showEyePage;
