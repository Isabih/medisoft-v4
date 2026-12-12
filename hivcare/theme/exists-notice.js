/*
 * 12 Dec 2026 - HIV Care registration: "this patient / household is already in the database" notice.
 * Loaded by hivcare/index.php so it works on the app as it is built today (no rebuild needed).
 * Watches the Head of Household Identifier (#identifier) and the NIDA (#nida) of the registration form and asks
 * api clients/exists (read-only). The same notice is in the React source (pages/RegisterClient.jsx); once the
 * app is rebuilt that one shows (it carries data-ms-exists) and this script stays quiet.
 */
(function () {
  'use strict';
  var API = 'api/index.php';
  var lastKey = '';
  var seq = 0;
  var box = null;

  function val(id) { var el = document.getElementById(id); return el ? String(el.value || '').trim() : ''; }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function isEditForm() {
    return Array.prototype.some.call(document.querySelectorAll('button'), function (b) { return /Update patient/i.test(b.textContent || ''); });
  }
  function getJson(params) {
    var q = Object.keys(params).map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(params[k]); }).join('&');
    return fetch(API + '?route=clients/exists&' + q, { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.ok ? r.json() : null; }).catch(function () { return null; });
  }
  function removeBox() { if (box && box.parentNode) box.parentNode.removeChild(box); box = null; }
  function place(el) {
    var status = document.getElementById('statusBox');
    var nida = document.getElementById('nida');
    if (status && status.parentNode) { status.parentNode.insertBefore(el, status.nextSibling); return true; }
    var form = nida && nida.closest('form');
    if (form) { form.insertBefore(el, form.firstChild); return true; }
    return false;
  }
  function show(html, tone) {
    removeBox();
    box = document.createElement('div');
    box.id = 'msExistsNotice';
    box.setAttribute('role', 'status');
    var warn = tone === 'warning';
    box.style.cssText = 'grid-column:1/-1;display:flex;gap:10px;align-items:flex-start;padding:10px 14px;margin:4px 0;border-radius:10px;'
      + 'font-size:13px;line-height:1.5;border:1px solid ' + (warn ? '#FDE68A' : '#BFDBFE') + ';background:' + (warn ? '#FFFBEB' : '#EFF6FF')
      + ';color:' + (warn ? '#92400e' : '#1e40af');
    box.innerHTML = '<span style="font-weight:800;font-size:15px;line-height:1.2">' + (warn ? '!' : 'i') + '</span><div>' + html + '</div>';
    if (!place(box)) box = null;
  }

  function check() {
    var nidaEl = document.getElementById('nida');
    if (!nidaEl && !document.getElementById('identifier')) { lastKey = ''; removeBox(); return; }
    if (document.querySelector('[data-ms-exists]') || isEditForm()) { removeBox(); return; }   // rebuilt app / edit form
    var identifier = val('identifier');
    var nida = val('nida').replace(/\D/g, '');
    if (nida.length < 10) nida = '';
    if (identifier.length < 6) identifier = '';
    var key = identifier + '|' + nida;
    if (box && !box.isConnected) { box = null; lastKey = ''; }      // React re-drew that part of the form
    if (key === lastKey) return;
    lastKey = key;
    if (!identifier && !nida) { removeBox(); return; }
    var my = ++seq;
    var reqs = [identifier ? getJson({ identifier: identifier, nidas: nida }) : Promise.resolve(null),
                nida ? getJson({ nida: nida }) : Promise.resolve(null)];
    Promise.all(reqs).then(function (res) {
      if (my !== seq) return;
      var hh = (res[0] && Array.isArray(res[0].household)) ? res[0].household : [];
      var one = res[1] && (res[1].medisoft || res[1].hiv) ? res[1] : null;
      var parts = [];
      if (one) {
        var m = one.medisoft, h = one.hiv;
        parts.push('<strong>This patient is already in the database</strong>'
          + (m ? ': ' + esc(m.name || 'patient') + ' – Medisoft patient #' + esc(m.patientId) + (m.registered ? ' (registered ' + esc(m.registered) + ')' : '') : '')
          + (h ? '. Already in HIV Care as ' + esc(h.code) + (h.status ? ' (' + esc(h.status) + ')' : '') + '.'
               : '. Saving uses this existing record; no new patient is created.'));
      }
      var others = hh.filter(function (x) { return !(one && one.medisoft && String(x.patientId) === String(one.medisoft.patientId)); });
      if (identifier && others.length) {
        parts.push('<strong>' + (one ? 'Also from this household' : others.length + ' patient' + (others.length === 1 ? '' : 's') + ' of this household already in the database') + ':</strong>'
          + others.map(function (x) {
              return '<div>• ' + esc(x.name || 'Patient') + ' – #' + esc(x.patientId) + (x.nida ? ' · NIDA ' + esc(x.nida) : '')
                + (x.registered ? ' · registered ' + esc(x.registered) : '')
                + (x.hivCode ? ' · in HIV Care (' + esc(x.hivCode) + (x.hivStatus ? ', ' + esc(x.hivStatus) : '') + ')' : '') + '</div>';
            }).join(''));
      }
      if (parts.length) show(parts.join('<div style="height:6px"></div>'), 'warning');
      else if (identifier && !nida) show('No patient of this household is in the database yet.', 'info');
      else removeBox();
    });
  }

  /* 12 Dec 2026: after "Update HIV" from Existing, a successful update goes back to the Existing list
     (the app as built today kept the user on the filled form). Detected from the save request itself
     (POST route=clients answered OK) while the page form shows "Update patient" - not inside the popups
     of the next build, which close by themselves. */
  var editSubmitAt = 0;
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f || !f.closest || !f.closest('.registration-tabs-panel') || f.closest('.ms-recmodal')) return;
    var btn = f.querySelector('button[type="submit"], button.rf-btn.primary');
    if (btn && /Update patient/i.test(btn.textContent || '')) editSubmitAt = Date.now();
  }, true);
  (function () {
    var open = XMLHttpRequest.prototype.open;
    XMLHttpRequest.prototype.open = function (method, url) {
      this.__msSave = String(method).toUpperCase() === 'POST' && /[?&]route=clients(&|$)/.test(String(url));
      return open.apply(this, arguments);
    };
    var send = XMLHttpRequest.prototype.send;
    XMLHttpRequest.prototype.send = function () {
      var xhr = this;
      if (xhr.__msSave) {
        xhr.addEventListener('load', function () {
          if (xhr.status < 200 || xhr.status >= 300 || !editSubmitAt || Date.now() - editSubmitAt > 60000) return;
          editSubmitAt = 0;
          setTimeout(function () {
            if (document.querySelector('.registration-tabs-panel .alert')) return;   // the save showed an error
            var tab = Array.prototype.find.call(document.querySelectorAll('.registration-tabs-panel [role="tab"]'),
              function (b) { return /^\s*Existing\s*$/.test(b.textContent || ''); });
            if (tab) { tab.click(); window.scrollTo({ top: 0, behavior: 'smooth' }); }
          }, 900);
        });
      }
      return send.apply(this, arguments);
    };
  })();

  /* 12 Dec 2026: Existing list - the 2nd column holds the NIDA / document number (UPID or temporary ID for
     those without a NIDA) but was headed "TRACnet ID". Renamed here for the app as built today; the next build
     has its own NIDA / ID and TRACnet ID columns (and then there is no "Local Client ID" + "TRACnet ID" pair
     followed by "Beneficiary", so this does nothing). */
  function fixExistingHeader() {
    var ths = document.querySelectorAll('.registration-tabs-panel thead th');
    for (var i = 1; i < ths.length - 1; i++) {
      if (/^\s*TRACnet ID\s*$/.test(ths[i].textContent) && /Local Client ID/.test(ths[i - 1].textContent)
          && /Beneficiary/.test(ths[i + 1].textContent)) {
        ths[i].textContent = 'NIDA / ID';
      }
    }
  }

  /* 12 Dec 2026: a form opened from the sidebar starts with an empty Client box. The app as built today kept
     the client of the last opened profile and filled him in every form (HIV Enrollment showed BASESA Jeanne).
     Right after a sidebar click, a pre-filled client box is cleared the way a user clears it (the next build
     does this itself and the box is already empty, so nothing happens here). */
  var sidebarNavAt = 0;
  document.addEventListener('click', function (e) {
    if (e.target && e.target.closest && e.target.closest('.sidebar button, .sidebar a')) sidebarNavAt = Date.now();
  }, true);
  function clearPrefilledClient() {
    if (!sidebarNavAt) return;
    var age = Date.now() - sidebarNavAt;
    if (age > 3000) { sidebarNavAt = 0; return; }
    if (age < 400) return;                                   // let the new page draw first
    /* every client search box of the page (HIV Enrollment, ART Initiation, follow-up, labs...) still showing a
       "Name - code" left from before; a box the user is typing in is not touched */
    var boxes = document.querySelectorAll('main div[style*="position: relative"] > input[type="search"]');
    var setter = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value').set;
    Array.prototype.forEach.call(boxes, function (box) {
      if (box === document.activeElement || box.dataset.msCleared === String(sidebarNavAt)) return;
      if (!/\S\s-\s\S/.test(String(box.value || ''))) return;
      box.dataset.msCleared = String(sidebarNavAt);
      /* the text can be left in the box while the app's own value is already empty: change it to one letter
         first, so the app sees the change, then empty it */
      setter.call(box, ' ');
      box.dispatchEvent(new Event('input', { bubbles: true }));
      setter.call(box, '');
      box.dispatchEvent(new Event('input', { bubbles: true }));
      box.dispatchEvent(new FocusEvent('focusout', { bubbles: true }));   // closes the result list the input opened
    });
  }

  /* 12 Dec 2026: clinical forms (HIV Enrollment, follow-up...) - the client's address is stored as codes and was
     copied as "21 / 211 / 2111" into District / Secteur / Cellule. Shown as names (Gasabo / Bumbogo / Kinyaga),
     looked up in the Medisoft address lists. The next build fills the names itself (these fields then hold no
     codes and nothing happens here). Province is now sent by the server. */
  var locCache = {};
  function locList(level, parent) {
    var key = level + ':' + (parent || '');
    if (!locCache[key]) {
      var q = 'level=' + level + (level === 'sectors' ? '&district_id=' + parent : level === 'cells' ? '&sector_id=' + parent : '');
      locCache[key] = fetch('../hearts360/api/locations.php?' + q, { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) { return Array.isArray(j) ? j : (j && Array.isArray(j.data) ? j.data : []); })
        .catch(function () { delete locCache[key]; return []; });
    }
    return locCache[key];
  }
  function fieldByLabel(form, re) {
    var labels = form.querySelectorAll('label');
    for (var i = 0; i < labels.length; i++) {
      var t = (labels[i].childNodes[0] && labels[i].childNodes[0].textContent) || labels[i].textContent || '';
      if (re.test(t.trim())) {
        var inp = labels[i].querySelector('input[type="text"], input:not([type])');
        if (inp) return inp;
      }
    }
    return null;
  }
  function setField(inp, value) {
    if (!inp || inp.value === value || inp === document.activeElement) return;
    Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value').set.call(inp, value);
    inp.dispatchEvent(new Event('input', { bubbles: true }));
  }
  var addrBusy = false;
  function convertAddressCodes() {
    var form = document.getElementById('workflow-form');
    if (!form || addrBusy) return;
    var d = fieldByLabel(form, /^District\b/i), s = fieldByLabel(form, /^Secteur\b|^Sector\b/i), c = fieldByLabel(form, /^Cellule\b|^Cell\b/i);
    var dv = d && /^\d{2}$/.test(d.value) ? d.value : '', sv = s && /^\d{3,4}$/.test(s.value) ? s.value : '', cv = c && /^\d{4,6}$/.test(c.value) ? c.value : '';
    if (!dv && !sv && !cv) return;
    addrBusy = true;
    var dist = dv || (sv ? sv.slice(0, 2) : cv.slice(0, 2));
    var jobs = [locList('districts')];
    jobs.push(sv || cv ? locList('sectors', dist) : Promise.resolve([]));
    var sect = sv || (cv ? cv.slice(0, cv.length - 1) : '');
    jobs.push(cv && sect ? locList('cells', sect) : Promise.resolve([]));
    Promise.all(jobs).then(function (res) {
      var find = function (list, id) { for (var i = 0; i < list.length; i++) if (String(list[i].id) === String(id)) return list[i].name; return ''; };
      if (dv) { var n1 = find(res[0], dv); if (n1) setField(d, n1); }
      if (sv) { var n2 = find(res[1], sv); if (n2) setField(s, n2); }
      if (cv) { var n3 = find(res[2], cv); if (n3) setField(c, n3); }
    }).then(function () { addrBusy = false; }, function () { addrBusy = false; });
  }

  setInterval(function () { check(); fixExistingHeader(); convertAddressCodes(); }, 800);
  setInterval(clearPrefilledClient, 150);
})();
