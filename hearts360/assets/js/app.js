/* =============================================================================
   app.js — Entrypoint
   -----------------------------------------------------------------------------
   Wires cross-cutting behaviour AFTER all feature scripts have loaded:
     • Initial worklist render
     • Esc key closes any open modal
     • Logo fallback if the brand image is missing
     • Event delegation for data-action attributes (replaces inline onclick)

   Add new wiring here only when it doesn't belong inside a feature file.
   ----------------------------------------------------------------------------- */

document.addEventListener('DOMContentLoaded', () => {

  // Lightweight near-real-time Medisoft -> Hearts360 sync for newly seen NCD clients.
  async function heartbeatSync() {
    if (document.hidden) return;
    if (typeof backendEnabled === 'function' && !backendEnabled()) return;
    if (typeof triggerRealtimeSync === 'function') {
      try { await triggerRealtimeSync(); } catch (e) { /* ignore */ }
    }
  }
  heartbeatSync();
  setInterval(heartbeatSync, 45000);

  /* ---- First-time render of the worklist (the default landing page) ---- */
  if (typeof renderCohort === 'function') {
    renderCohort('today');
  }

  /* ---- Load current user details and initialize logout ---- */
  const apiBase = (typeof API_BASE !== 'undefined') ? API_BASE : 'api';
  const apiFunc = (typeof apiCall === 'function') ? apiCall : async (m, u, d) => {
    const res = await fetch(u, { method: m, headers: {'Content-Type':'application/json'}, body: d?JSON.stringify(d):null });
    return res.json();
  };

  apiFunc('GET', apiBase + '/me.php').then(res => {
    // apiCall wraps the JSON in {ok: true, data: jsonResponse}
    const payload = res.data && res.data.data ? res.data.data : (res.data || res);
    
    if (payload && payload.name) {
      const u = payload;
      const initials = u.name.split(' ').map(n => n[0]).join('').substring(0,2).toUpperCase();
      const elName = document.getElementById('currentUserName');
      const elInitials = document.getElementById('currentUserInitials');
      const elRole = document.getElementById('currentUserRole');
      if (elName) elName.textContent = u.name;
      if (elInitials) elInitials.textContent = initials;
      if (elRole) elRole.textContent = u.display_role || u.education_level || u.post || 'Unknown';
      /* The facility's name comes from the Medisoft address table (api/me.php). Anything that shows it
         carries data-facility-name; code that needs it in a string reads window.HEARTS_FACILITY. */
      window.HEARTS_FACILITY = u.facility || null;
      const facName = (u.facility && u.facility.name) || '';
      document.querySelectorAll('[data-facility-name]').forEach(n => { n.textContent = facName || 'this facility'; });
      document.dispatchEvent(new CustomEvent('facility:ready', { detail: window.HEARTS_FACILITY }));
    } else {
      // Not signed in. HEARTS360 runs inside the Medisoft install and uses
      // Medisoft's session, so the sign-in page is Medisoft's (2026-09-22).
      try { sessionStorage.removeItem('hearts_token'); } catch(e) {}
      window.location.href = '../login.php';
    }
  }).catch(e => console.error('Failed to load user data', e));

  const logoutBtn = document.getElementById('logoutBtn');
  if (logoutBtn) {
    logoutBtn.addEventListener('click', () => {
      try { sessionStorage.removeItem('hearts_token'); } catch(e) {}
      apiFunc('POST', apiBase + '/auth.php?action=logout', {}).finally(() => {
        // Medisoft's logout ends the shared session for every module at once.
        window.location.href = '../logout.php';
      });
    });
  }

  /* ---- Close any open modal on Esc ---- */
  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    // Close referral modal first if it's open (prevent Esc from closing care modal behind it)
    const refModal = document.getElementById('referralModal');
    if (refModal && refModal.classList.contains('show')) {
      if (typeof window.closeReferralModal === 'function') window.closeReferralModal();
      return; // stop here - don't also close the care modal
    }
    if (typeof closePatientModal === 'function') closePatientModal();
    if (typeof closeCareModal === 'function') closeCareModal();
    if (typeof closeHIEModal === 'function') closeHIEModal();
    const dropdown = document.getElementById('statusDropdown');
    if (dropdown) dropdown.classList.remove('open');
  });


  /* ---- Logo fallback (shown if brand image fails to load) ---- */
  document.querySelectorAll('img[data-fallback="text"]').forEach((img) => {
    img.addEventListener('error', () => {
      img.style.display = 'none';
      const next = img.nextElementSibling;
      if (next) next.style.display = 'block';
    });
  });

  /* ---- Event delegation for data-action attributes
         (each attribute replaces a former inline `onclick=` handler).
         To add a new global action: declare data-action="…" in the HTML and
         add a case below.
  ---- */
  document.body.addEventListener('click', (event) => {
    const target = event.target.closest('[data-action]');
    if (!target) return;
    const action = target.getAttribute('data-action');
    switch (action) {
      case 'toggle-status-dropdown':
        if (typeof toggleStatusDropdown === 'function') toggleStatusDropdown(event);
        break;
      case 'close-patient-modal':
        if (typeof closePatientModal === 'function') closePatientModal();
        break;
      case 'open-care': {
        const row = target.closest('tr') || window.lastPatientRow;
        const pane = target.getAttribute('data-open-pane') || '';
        if (typeof openCareModal === 'function') openCareModal(row, pane);
        break;
      }
      case 'close-care-modal':
        if (typeof closeCareModal === 'function') closeCareModal();
        break;
      case 'open-hie-modal':
        if (typeof openHIEModal === 'function') openHIEModal();
        break;
      case 'close-hie-modal':
        if (typeof closeHIEModal === 'function') closeHIEModal();
        break;
      case 'submit-hmis':
        // BACKEND ACTION: POST to api/reports-hmis.php (api.js → submitHmisReport)
        if (typeof submitHmisReport === 'function') submitHmisReport({});
        break;
      case 'save-settings':
        // Collect every Settings control + catalog edit and POST to
        // api/settings.php (settings.js → saveSettingsPage → api.js saveSettings).
        if (typeof window.saveSettingsPage === 'function') window.saveSettingsPage();
        else if (typeof saveSettings === 'function') saveSettings({});
        break;
      case 'discard-settings':
        // Re-hydrate the page from the server, dropping unsaved edits.
        if (typeof window.initSettingsPage === 'function') window.initSettingsPage();
        break;
      case 'close-encounter':
        // Close Encounter is a clinical finalization flow, not a simple modal close.
        // It opens a readiness checklist first; final save happens from that dialog.
        if (typeof window.openCloseEncounterModal === 'function') {
          window.openCloseEncounterModal();
        } else if (typeof saveEncounter === 'function') {
          saveEncounter({ status: 'closed' }).then(() => {
            if (typeof closeCareModal === 'function') closeCareModal();
          });
        }
        break;
      case 'give-care-from-modal':
        if (typeof closePatientModal === 'function') closePatientModal();
        if (typeof openCareModal === 'function') openCareModal(window.lastPatientRow);
        break;
      case 'open-deceased-modal':
        if (typeof openDeceasedModal === 'function') openDeceasedModal();
        break;
      case 'close-deceased-modal':
        if (typeof closeDeceasedModal === 'function') closeDeceasedModal();
        break;
      case 'confirm-deceased':
        // BACKEND ACTION: PATCH api/patients.php (api.js → markPatientDeceased)
        if (typeof submitDeceased === 'function') submitDeceased();
        break;
    }
  });
});
