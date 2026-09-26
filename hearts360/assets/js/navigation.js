/* =============================================================================
   navigation.js - Sidebar page switching
   -----------------------------------------------------------------------------
   Single source of truth for top-level page visibility.
   ----------------------------------------------------------------------------- */
(function () {
  const pageMap = {
    Dashboard: 'page-dashboard',
    Worklist: 'page-worklist',
    FollowUp: 'page-followup',
    AppointmentReport: 'page-appointment-report',
    DailyActivityReport: 'page-daily-activity-report',
    Patients: 'page-patients',
    Screenings: 'page-screenings',
    Calendar: 'page-calendar',
    Reports: 'page-reports',
    Stock: 'page-stock',
    Settings: 'page-settings'
  };
  const page = id => document.getElementById(id);
  function hideAllPages() {
    Object.values(pageMap).forEach(id => page(id)?.classList.add('hidden'));
  }
  function runPageInit(key) {
    if (key === 'Worklist') {
      // Sync first (background), then load data — user gets fresh Medisoft arrivals on every tab switch.
      if (typeof triggerRealtimeSync === 'function') triggerRealtimeSync().catch(function () {});
      if (typeof initWorklistData === 'function') initWorklistData();
    }
    if (key === 'Dashboard' && typeof renderDashboardCharts === 'function') renderDashboardCharts();
    if (key === 'FollowUp' && typeof initFollowUpPage === 'function') initFollowUpPage();
    if (key === 'AppointmentReport' && typeof window.initAppointmentReportPage === 'function') window.initAppointmentReportPage();
    if (key === 'DailyActivityReport' && typeof window.initDailyActivityReportPage === 'function') window.initDailyActivityReportPage();
    if (key === 'Patients') {
      // First visit fetches the register (lazy — nothing loads at app boot);
      // later visits render instantly from the cached view.
      if (!window.__patientsInited && typeof window.initPatientsData === 'function') {
        window.__patientsInited = true;
        window.initPatientsData();
      } else if (typeof renderPatientsByDx === 'function') {
        renderPatientsByDx('all');
      }
    }
    if (key === 'Screenings' && typeof window.initScreeningsPage === 'function') window.initScreeningsPage();
    if (key === 'Calendar' && typeof renderCalendar === 'function') renderCalendar();
    if (key === 'Reports' && typeof renderReportDonut === 'function') renderReportDonut();
    if (key === 'Stock') {
      if (typeof loadStockVisibility === 'function') loadStockVisibility();
      else if (typeof refreshStockTable === 'function') refreshStockTable();
    }
    if (key === 'Settings' && typeof window.initSettingsPage === 'function') window.initSettingsPage();
  }
  function showPage(key) {
    const targetId = pageMap[key] || pageMap.Worklist;
    hideAllPages();
    page(targetId)?.classList.remove('hidden');
    // Page-switch loading overlay; clears as soon as the page's data arrives.
    if (window.AppLoader && typeof window.AppLoader.pageStart === 'function') window.AppLoader.pageStart();
    runPageInit(key);
  }
  showPage('Worklist');
  document.querySelectorAll('.sidebar .nav-item').forEach(el => {
    el.addEventListener('click', () => {
      const key = el.dataset.page || 'Worklist';
      document.querySelectorAll('.sidebar .nav-item').forEach(n => n.classList.remove('active'));
      el.classList.add('active');
      showPage(key);
    });
  });
})();
