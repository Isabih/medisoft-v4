/* =============================================================================
   integration.js -- Medisoft glue for the FP module (php mode only)
   -----------------------------------------------------------------------------
   1. Deep link: fp/index.html?client_id=<patients.patient_id> opens the
      consultation for that Medisoft patient (used by homex / triage links).
   2. Triage vitals prefill: whenever a consultation opens for a Medisoft
      patient, today's triage measurements (vital_sign) are loaded into the
      Vital signs section, which fires the BMI computation, the abnormal-value
      flags and the eligibility auto-answers.
   In static/demo mode this file does nothing.
   ============================================================================= */

(function () {
  'use strict';

  function phpMode() { return window.FP_API && FP_API.mode === 'php'; }

  /* ---- vitals prefill ------------------------------------------------------ */
  function setVital(id, value) {
    if (value === null || value === undefined) return false;
    var el = document.getElementById(id);
    if (!el || String(el.value).trim() !== '') return false;   /* never overwrite entries */
    el.value = value;
    el.dispatchEvent(new Event('input',  { bubbles: true }));
    el.dispatchEvent(new Event('change', { bubbles: true }));
    return true;
  }

  function applyTriageVitals(patientId) {
    FP_API.getTriageVitals(patientId).then(function (v) {
      if (!v || !v.hasVitals) return;
      var applied = 0;
      applied += setVital('vs-weight', v.weight) ? 1 : 0;
      applied += setVital('vs-height', v.height) ? 1 : 0;
      applied += setVital('vs-bp-sys', v.bpSys) ? 1 : 0;
      applied += setVital('vs-bp-dia', v.bpDia) ? 1 : 0;
      applied += setVital('vs-temp',   v.temp) ? 1 : 0;
      applied += setVital('vs-rr',     v.rr) ? 1 : 0;
      applied += setVital('vs-pulse',  v.pulse) ? 1 : 0;
      applied += setVital('vs-spo2',   v.spo2) ? 1 : 0;
      if (applied > 0 && typeof showToast === 'function') {
        showToast('Triage vitals loaded (' + applied + ' values) - BMI and eligibility updated.', 'success');
      }
    }).catch(function () { /* vitals are a convenience - never block the form */ });
  }

  /* Wait for a client-switch confirm dialog (if any) to be resolved before
     prefilling, so a form reset cannot wipe the values we just set. */
  function applyWhenSettled(patientId, tries) {
    tries = tries || 0;
    if (tries > 100) return;                       /* ~30s cap */
    if (document.querySelector('.fp-confirm-overlay')) {
      setTimeout(function () { applyWhenSettled(patientId, tries + 1); }, 300);
      return;
    }
    setTimeout(function () { applyTriageVitals(patientId); }, 250);
  }

  /* ---- session-expired overlay (T5.3) ------------------------------------- */
  var FP_AUTH_OVERLAY_SHOWN = false;
  window.fpSessionExpired = function () {
    if (!phpMode() || FP_AUTH_OVERLAY_SHOWN) return;
    FP_AUTH_OVERLAY_SHOWN = true;
    var ov = document.createElement('div');
    ov.id = 'fpAuthOverlay';
    ov.style.cssText = 'position:fixed;inset:0;z-index:99999;background:rgba(15,23,42,.55);' +
      'display:flex;align-items:center;justify-content:center;';
    ov.innerHTML =
      '<div style="background:#fff;border-radius:12px;max-width:420px;padding:26px 28px;' +
      'box-shadow:0 18px 50px rgba(0,0,0,.25);font-family:inherit;text-align:center;">' +
      '<div style="font-size:19.5px;font-weight:700;margin-bottom:8px;">Medisoft session expired</div>' +
      '<div style="font-size:15px;color:#475569;margin-bottom:18px;">' +
      'You are not signed in (or the 15-minute session timed out). ' +
      'Your consultation draft is saved on this computer - sign in and retry to continue where you left off.</div>' +
      '<div style="display:flex;gap:10px;justify-content:center;">' +
      '<a href="../login.php" target="_blank" rel="noopener" style="background:#2563eb;color:#fff;' +
      'padding:9px 18px;border-radius:8px;text-decoration:none;font-size:15px;font-weight:600;">Sign in to Medisoft</a>' +
      '<button type="button" id="fp-auth-retry" style="background:#e2e8f0;color:#0f172a;border:0;' +
      'padding:9px 18px;border-radius:8px;font-size:15px;font-weight:600;cursor:pointer;">Retry</button>' +
      '</div></div>';
    document.body.appendChild(ov);
    ov.querySelector('#fp-auth-retry').addEventListener('click', function () {
      window.location.reload();
    });
  };

  /* ---- logged-in user -> topbar chip -------------------------------------- */
  function applySessionUser() {
    FP_API.getSession().then(function (s) {
      if (!s || !s.name) {
        /* The module is open but nobody is signed in to Medisoft */
        window.fpSessionExpired();
        return;
      }
      window.FP_SESSION = s;
      var chip = document.querySelector('.user-chip');
      if (chip) {
        var ava = chip.querySelector('.avatar');
        if (ava) {
          ava.textContent = s.name.trim().split(/\s+/).map(function (p) { return p[0]; })
            .join('').slice(0, 2).toUpperCase();
        }
        var texts = chip.querySelectorAll(':scope > div:not(.avatar) > div');
        if (texts[0]) texts[0].textContent = s.name;
        /* A session without a post used to leave the prototype's role line
           ("Nurse - FP Clinic") sitting under the REAL user's name, which reads
           as a claim about who they are. Say nothing instead. */
        if (texts[1]) {
          texts[1].textContent = s.post
            ? s.post.charAt(0).toUpperCase() + s.post.slice(1)
            : '';
        }
      }
      applyRoleGate(s.post);
    }).catch(function () {
      /* The chip ships with an invented nurse ("Mizero Annick - Nurse - FP
         Clinic") for the demo copy. Keeping it when the session lookup fails
         puts a fabricated name in the top bar of a live clinic and attributes
         the session to someone who is not there - blank it instead. */
      clearPlaceholderUserChip();
    });
  }

  function clearPlaceholderUserChip() {
    var chip = document.querySelector('.user-chip');
    if (!chip) return;
    var ava = chip.querySelector('.avatar');
    if (ava) ava.textContent = '?';
    var texts = chip.querySelectorAll(':scope > div:not(.avatar) > div');
    if (texts[0]) texts[0].textContent = 'Not signed in';
    if (texts[1]) texts[1].textContent = '';
  }

  /* ---- role gate (mirrors api/config.php's "simple clinical rule") --------- */
  function fpRoleOf(post) {
    post = String(post || '').toLowerCase().trim();
    if (['nurse', 'midwife', 'doctor', 'admin', 'titulaire'].indexOf(post) > -1) return 'full';
    if (post === 'pharmacist') return 'stock';
    if (post === 'manager' || post === 'accountant') return 'reports';
    return 'none';
  }

  function applyRoleGate(post) {
    var role = fpRoleOf(post);
    window.FP_ROLE = role;
    if (role === 'full') return;

    if (role === 'stock') {
      /* Pharmacist: land on the worklist stock tab; other data will 403 */
      if (typeof showToast === 'function') {
        showToast('Pharmacist account: stock management only in the FP module.', 'info');
      }
      if (typeof wlGoto === 'function') {
        var nav = [].slice.call(document.querySelectorAll('.nav-item, [data-page]'))
          .filter(function (n) { return n.textContent.trim().indexOf('Worklist') === 0; })[0];
        if (nav) nav.click();
        wlGoto('stock');
      }
      return;
    }

    /* reports / none: block the module with an explanatory overlay */
    var ov = document.createElement('div');
    ov.id = 'fpRoleOverlay';
    ov.style.cssText = 'position:fixed;inset:0;z-index:99998;background:rgba(15,23,42,.55);' +
      'display:flex;align-items:center;justify-content:center;';
    var inner = role === 'reports'
      ? '<div style="font-size:19.5px;font-weight:700;margin-bottom:8px;">Reports access only</div>' +
        '<div style="font-size:15px;color:#475569;margin-bottom:18px;">Your Medisoft account (' + fpEsc(post) + ') can view the FP monthly report but not the clinical module.</div>' +
        '<a href="hmis-report.php" style="background:#2563eb;color:#fff;padding:9px 18px;border-radius:8px;text-decoration:none;font-size:15px;font-weight:600;">Open the HMIS FP report</a>'
      : '<div style="font-size:19.5px;font-weight:700;margin-bottom:8px;">No access to Family Planning</div>' +
        '<div style="font-size:15px;color:#475569;margin-bottom:18px;">Your Medisoft account (' + fpEsc(post || 'no post') + ') does not have access to the FP module. Ask the administrator if you need it.</div>' +
        '<a href="../applicationsx.php" style="background:#2563eb;color:#fff;padding:9px 18px;border-radius:8px;text-decoration:none;font-size:15px;font-weight:600;">Back to Medisoft</a>';
    ov.innerHTML =
      '<div style="background:#fff;border-radius:12px;max-width:420px;padding:26px 28px;' +
      'box-shadow:0 18px 50px rgba(0,0,0,.25);font-family:inherit;text-align:center;">' + inner + '</div>';
    document.body.appendChild(ov);
  }

  /* Hook every consultation open: after the client lands, load their vitals */
  document.addEventListener('DOMContentLoaded', function () {
    if (!phpMode()) return;

    applySessionUser();

    /* Never let the demo register (data.js) show inside Medisoft, not even
       for the moment before the live list arrives */
    window.FP_CLIENTS = [];
    window.FP_TODAY_VISITS = [];

    /* Replace the demo register at boot so EVERY consumer of FP_CLIENTS
       (consultation client search, modals, dashboard leftovers) works on
       live data, not just the FP List page. */
    FP_API.getClients({ limit: 200 }).then(function (rows) {
      window.FP_CLIENTS = (rows || []).map(function (c) {
        c.method = c.method || 'unassigned';
        c.methodLabel = c.methodLabel || 'Not yet assigned';
        c.status = c.status || 'Active';
        return c;
      });
    }).catch(function () { /* endpoints guarded or down: pages fetch on visit */ });

    /* Reports page: the in-page tables are computed live by reports.js from
       api/hmis.php, so the old "these are DEMO figures" banner is gone (and is
       removed here if an older cached build left one behind). The companion
       page hmis-report.php stays available: it reads the SAME api/hmis.php but
       lays the numbers out exactly like the official HMIS X. Family Planning
       form, for staff copying them across - hence "printable", not "live". */
    document.getElementById('fp-reports-demo-note')?.remove();

    var repActions = document.querySelector('#page-reports .reports-actions');
    if (repActions && !document.getElementById('fp-hmis-link')) {
      var a = document.createElement('a');
      a.id = 'fp-hmis-link';
      a.className = 'btn';
      a.href = 'hmis-report.php';
      a.target = '_blank';
      a.rel = 'noopener';
      a.title = 'The same figures laid out like the official HMIS X. Family Planning form';
      a.textContent = 'Printable HMIS table';
      repActions.appendChild(a);
    }

    if (typeof window.openConsultationFor === 'function') {
      var orig = window.openConsultationFor;
      window.openConsultationFor = function (raw) {
        orig(raw);
        if (raw && raw.patientId) applyWhenSettled(raw.patientId);
      };
    }

    /* ---- deep link ?client_id= --------------------------------------------- */
    var params = new URLSearchParams(location.search);
    var pid = parseInt(params.get('client_id') || params.get('patient_id') || '', 10);
    if (!pid) return;

    var todayRows = FP_API.getTodayVisits().catch(function () { return []; });
    FP_API.getClients({ patient_id: pid }).then(function (c) {
      if (!c || !c.patientId) return;
      todayRows.then(function (rows) {
        var visit = (rows || []).filter(function (r) { return r.patientId === c.patientId; })[0];
        window.openConsultationFor({
          patientId: c.patientId,
          visitCode: visit ? visit.visitCode : null,
          upid: c.upid || c.id,
          name: c.name,
          age: c.age,
          sex: c.sex,
          contact: c.phone
        });
      });
    }).catch(function (e) {
      if (typeof showToast === 'function') showToast('Could not load patient ' + pid + ': ' + e.message, 'error');
    });
  });
})();
