/* =============================================================================
   app.js — module entry point
   -----------------------------------------------------------------------------
   Loads LAST. Wires cross-cutting behaviour:
     • Current user → topbar chip (Api.get('me')); redirects to login.html when
       the backend says unauthenticated (php mode only).
     • Logout button.
     • Logo fallback.
     • data-action delegation for module-level actions (add cases in the switch).
     • Demo badge when running in static mode.
   Feature code belongs in its own file (worklist.js, dashboard.js …) that
   registers page inits with Nav.register(). Keep this file small.
   ============================================================================= */
document.addEventListener('DOMContentLoaded', function () {
  'use strict';

  /* ---- current user ---- */
  Api.get('me', {}, { silent: true }).then(function (res) {
    var u = res && res.data && (res.data.data || res.data);
    if (u && u.name) {
      var set = function (id, v) { var el = document.getElementById(id); if (el) el.textContent = v; };
      set('currentUserInitials', H.initials(u.name)); set('currentUserName', u.name);
      set('currentUserRole', u.display_role || u.role || ''); set('currentFacility', u.facility_name || '');
      window.currentUser = u;
      document.dispatchEvent(new CustomEvent('user:ready', { detail: u }));
    } else if (!Api.isStatic()) {
      window.location.href = (window.LOGIN_URL || 'login.html');
    }
  });
  document.addEventListener('api:unauthorized', function () { if (!Api.isStatic()) window.location.href = (window.LOGIN_URL || 'login.html'); });

  var logout = document.getElementById('logoutBtn');
  if (logout) logout.addEventListener('click', function () {
    Api.post('auth', {}, { action: 'logout' }).finally(function () { if (!Api.isStatic()) window.location.href = (window.LOGIN_URL || 'login.html'); else UI.toast('Signed out (demo)', '', { type: 'success', ms: 2500 }); });
  });

  /* ---- logo fallback ---- */
  document.querySelectorAll('img[data-fallback="text"]').forEach(function (img) {
    img.addEventListener('error', function () { img.style.display = 'none'; var n = img.nextElementSibling; if (n) n.classList.remove('hidden'); });
  });

  /* ---- demo badge ---- */
  if (Api.isStatic() && !document.querySelector('.demo-badge') && !document.body.hasAttribute('data-no-demo-badge')) {
    var b = document.createElement('div'); b.className = 'demo-badge'; b.textContent = 'DEMO, fictional data'; document.body.appendChild(b);
  }

  /* ---- module-level actions (data-action="…") ---- */
  document.body.addEventListener('click', function (e) {
    var t = e.target.closest('[data-action]'); if (!t) return;
    switch (t.dataset.action) {
      case 'print': window.print(); break;
      case 'reload': location.reload(); break;
      /* add module actions here, e.g.
      case 'open-care': openCareModal(t.closest('tr')); break; */
    }
  });
});
