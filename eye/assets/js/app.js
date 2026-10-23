/* =============================================================================
   app.js - Eye-care module start-up (same role as fp/assets/js/app.js)
   Logo fallback, user chip from the Medisoft session, then either the consultation named in the
   address (#consult=PATIENT_ID,YYYY-MM-DD, used by the links from Medisoft) or the worklist.
   ============================================================================= */

document.addEventListener('DOMContentLoaded', async function () {
  var img = document.querySelector('img[data-fallback="text"]');
  if (img) {
    img.addEventListener('error', function () {
      img.classList.add('hidden');
      var fb = img.parentNode.querySelector('.logo-fallback');
      if (fb) fb.classList.remove('hidden');
    });
    if (img.complete && img.naturalWidth === 0) img.dispatchEvent(new Event('error'));
  }
  eyHydrateIcons();

  try {
    var s = await EYE_API.session();
    window.EYE_SESSION = s;
    document.getElementById('user-name').textContent = s.name || 'Medisoft user';
    document.getElementById('user-avatar').textContent = eyInitials(s.name);
    if (s.post) document.getElementById('user-post').textContent = s.post;
  } catch (e) {
    window.EYE_SESSION = null;
    document.getElementById('user-name').textContent = 'Not signed in';
  }

  /* Manager / accountant: the dashboard and the Eye Register only (api/config.php eye_role 'reports'). */
  var reportsOnly = !!(window.EYE_SESSION && window.EYE_SESSION.role === 'reports');
  if (reportsOnly) {
    document.querySelectorAll('.sidebar .nav-item').forEach(function (n) { if (n.dataset.page !== 'Dashboard' && n.dataset.page !== 'Register') n.classList.add('hidden'); });
  }
  if (!window.EYE_SESSION || !window.EYE_SESSION.canWrite) document.querySelectorAll('[data-action="new-client"], [data-action="new-consultation"]').forEach(function (b) { if (reportsOnly) b.classList.add('hidden'); });
  if (!reportsOnly && typeof apRefreshBadge === 'function') apRefreshBadge();

  var m = /^#consult=(\d+),(\d{4}-\d{2}-\d{2})$/.exec(window.location.hash || '');
  if (m && typeof openConsultation === 'function') openConsultation(Number(m[1]), m[2]);
  else showEyePage(reportsOnly ? 'Dashboard' : 'Worklist');
  eyHydrateIcons();
});
