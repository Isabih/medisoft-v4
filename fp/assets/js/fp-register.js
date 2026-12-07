/* =============================================================================
   fp-register.js - "Register new patient" form for the FP module
   -----------------------------------------------------------------------------
   The FULL Medisoft registration, inside the FP module: saving creates the
   client in the Medisoft patients register AND in the FP tables AND in today's
   FP queue in one go (api/registry.php). So it asks for everything Medisoft's
   own registration form requires, with the same rules (app/views/forms/
   registration.php + registration.js):

     0. INSURANCE first. MUSA and RSSB ask for the household identifier / card
        ID and check eligibility with the insurance gateway
        (api/insurance-lookup.php - the same call as Medisoft's form). The
        members it returns are picked from a list and fill the names, sex, date
        of birth, chef of household and card number; a member without a National
        ID is registered with a temporary ID, like Medisoft does. The category /
        percentage list depends on the insurance; the card number is required.
     1. ID document: National ID / Passport / Other.
     2. National ID: typing 16 digits reads birth year + sex from the number,
        then checks whether the person is ALREADY on file (this FP register and
        the Medisoft register). Someone on file is shown in a confirmation card
        and is never registered twice. Someone new is looked up in the national
        registry (api/citizen-lookup.php), which supplies the UPID, names, sex,
        date of birth and address - only into fields still empty, so anything
        typed by hand (or filled from the insurance member) survives.
     3. Passport / Other: no registry record exists, so a clearly-marked
        temporary UPID (YYMMDD-NNNN-NNNN, the Medisoft temp-ID format) is
        generated; "Other" also gets a temporary ID number. Both can be
        overwritten by hand.
     4. Phone number is required, like in Medisoft.
     5. Address: district > sector > cell > village from the database lists
        (api/locations.php); the province follows the district.
     6. Save -> api/registry.php (POST). The client lands in the Medisoft
        register, the FP List / FP Registrations and today's FP queue.

   Self-contained: builds its own DOM inside the host element it is given.
   Styles live in assets/css/registry.css.

     FPRegister.mount(hostEl, {
       onRegistered(client, res), // after a successful save; res.client = what the consultation needs, res.queue = today's queue entry
       onShowRegistered(client),  // "View in FP Registrations" on a known client
       onUseMedisoft(patient),    // "Enroll from search" on a Medisoft match
       onBack()                   // "Back to search"
     })
     FPRegister.reset()           // blank the form (call each time it is shown)
   ============================================================================= */
(function (global) {
  'use strict';

  var S = { host: null, opts: {}, saving: false, upidToken: 0, existToken: 0, eligToken: 0,
            cbhiNida: '', fatherName: '' };

  /* The insurances Medisoft's registration form offers (the server checks them
     against the install's own `insurances` table). */
  var INSURANCES = ['musa', 'rssb', 'mmi', 'prive', 'sanlam', 'radiant', 'eden care', 'ubf',
    'MIS.UR', 'prime', 'indigent', 'ALIGHT/UNHCR', 'prisoner'];
  var LOC_CACHE = {};

  function el(id) { return document.getElementById(id); }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function initialsOf(name) {
    return String(name || '').split(/\s+/).filter(Boolean).slice(0, 2)
      .map(function (w) { return w[0].toUpperCase(); }).join('') || '?';
  }

  /* ---- transport: keeps the HTTP status and the error body (the shared
     FP_API._post throws them away, and a 409 needs its payload) ------------ */
  function api(method, path, body) {
    var opt = { method: method, credentials: 'same-origin', headers: {} };
    if (body) { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
    return fetch('api/' + path, opt).then(function (r) {
      if (r.status === 401 && typeof global.fpSessionExpired === 'function') global.fpSessionExpired();
      return r.json().catch(function () { return null; }).then(function (j) {
        return { status: r.status, ok: r.ok && !!j && j.ok !== false, body: j };
      });
    }).catch(function () { return { status: 0, ok: false, body: null }; });
  }


  /* ------------------------------------------------------------ insurance */
  function insKey() { return String((el('rgIns') && el('rgIns').value) || '').toLowerCase(); }
  /* category / percentage choices per insurance - same lists as Medisoft's form */
  function pctOptions(ins) {
    switch (ins) {
      case 'musa': return { list: [1, 2, 3], def: null };
      case 'rssb': case 'mmi': return { list: [15], def: 15 };
      case 'indigent': case 'prisoner': return { list: [100], def: 100 };
      case 'prive': return { list: [0], def: 0 };
      default: return ins ? { list: [0, 5, 10, 15, 20, 25, 50, 100], def: null } : { list: [], def: null };
    }
  }
  function show(id, on) { var n = el(id); if (n) n.style.display = on ? '' : 'none'; }
  function setStatus(msg, kind) {
    var b = el('rgInsStatus'); if (!b) return;
    b.textContent = msg || '';
    b.className = 'rg-status' + (kind ? ' ' + kind : '');
    b.style.display = msg ? 'block' : 'none';
  }
  function applyInsurance() {
    var ins = insKey(), musa = ins === 'musa', rssb = ins === 'rssb';
    S.eligToken++;                               /* abandon any in-flight eligibility check */
    el('rgIdent').value = ''; el('rgMembers').innerHTML = '';
    show('rgMembersWrap', false); setStatus('');
    show('rgIdentWrap', musa || rssb);
    el('rgIdentLabel').firstChild.nodeValue = musa ? 'Head of household identifier ' : 'RSSB card ID ';
    el('rgIdent').placeholder = musa ? 'Enter head of household identifier' : 'Enter RSSB card ID';
    show('rgChefWrap', musa); show('rgZoneWrap', musa);
    show('rgDeptWrap', rssb); show('rgStationWrap', ins === 'prisoner');
    if (!musa) el('rgChef').value = '';
    S.cbhiNida = '';
    el('rgPctLabel').firstChild.nodeValue = (musa ? 'Category' : 'Percentage') + ' ';
    var po = pctOptions(ins), sel = el('rgPct');
    sel.disabled = !po.list.length;
    sel.innerHTML = po.list.length
      ? (po.def === null ? '<option value="">— select —</option>' : '') +
        po.list.map(function (v) {
          return '<option value="' + v + '"' + (po.def === v ? ' selected' : '') + '>' + (musa ? v : v + '%') + '</option>';
        }).join('')
      : '<option value="">— select insurance first —</option>';
    el('rgInsNo').placeholder = rssb || ins === 'mmi' ? "Num d'affiliation" : 'Card number';
    if (ins === 'prisoner') fillStations();
  }
  /* police stations are sectors (Medisoft stores the sector id): offer the
     sectors of the client's district */
  function fillStations() {
    var st = el('rgStation'), src = el('rgSector'), keep = st.value, html = '<option value="">— select station —</option>';
    for (var i = 0; src && i < src.options.length; i++) {
      var o = src.options[i], id = o.getAttribute('data-id');
      if (o.value && id) html += '<option value="' + id + '">' + esc(o.value) + '</option>';
    }
    st.innerHTML = html;
    if (keep) st.value = keep;
  }
  function genderOf(v) { return /^m/i.test(v || '') ? 'Male' : (/^f/i.test(v || '') ? 'Female' : ''); }
  function setDobFrom(str) {
    var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(str || '');
    if (!m) return;
    el('rgDobY').value = m[1]; el('rgDobM').value = m[2]; el('rgDobD').value = m[3];
    syncDob();
  }
  function checkEligibility() {
    var ins = insKey(), ident = el('rgIdent').value.trim();
    if (!ident || (ins !== 'musa' && ins !== 'rssb')) return;
    var scheme = ins === 'musa' ? 'cbhi' : 'rama', token = ++S.eligToken;
    show('rgMembersWrap', false); el('rgMembers').innerHTML = '';
    setStatus('Checking eligibility…');
    api('GET', 'insurance-lookup.php?scheme=' + scheme + '&identifier=' + encodeURIComponent(ident)).then(function (res) {
      if (token !== S.eligToken) return;
      if (!res.ok) {
        var msg = (res.body && res.body.error) || 'Eligibility check failed';
        if (res.status === 404) setStatus('Not found. Verify the ' + (scheme === 'cbhi' ? 'head of household identifier' : 'card ID') + '.', 'warn');
        else if (res.status === 0 || res.status === 504 || res.status === 502) setStatus('Unable to reach the insurance service.', 'bad');
        else setStatus(msg, 'bad');
        return;
      }
      var d = res.body.data || {};
      if (!d.is_eligible) { setStatus('Patient is not eligible', 'bad'); return; }
      var members = scheme === 'cbhi' ? ((d.details && d.details.members) || []) : (d.details ? [d.details] : []);
      var sel = el('rgMembers');
      sel.innerHTML = '<option value="">-- Select member --</option>';
      members.forEach(function (m, i) {
        var o = document.createElement('option');
        o.value = String(i);
        if (scheme === 'cbhi') {
          o.textContent = (m.firstName || '') + ' ' + (m.lastName || '') + ' (' + (m.type || '') + ')';
          o.dataset.type = m.type || ''; o.dataset.document = m.documentNumber || '';
          if (m.type === 'HEAD') o.dataset.insno = m.documentNumber || '';
        } else {
          o.textContent = (m.firstName || '') + ' ' + (m.lastName || '') + ' (RSSB)';
          o.dataset.document = m.nationalId || ''; o.dataset.insno = m.mainAffiliateId || '';
        }
        o.dataset.first = m.firstName || ''; o.dataset.last = m.lastName || '';
        o.dataset.gender = m.gender || ''; o.dataset.dob = m.dateOfBirth || '';
        sel.appendChild(o);
      });
      show('rgMembersWrap', true);
      setStatus((scheme === 'cbhi' ? 'CBHI' : 'RSSB') + ' eligibility confirmed', 'ok');
    });
  }
  /* A member picked from the eligibility answer fills the client in, as in Medisoft */
  function onMemberChange() {
    var sel = el('rgMembers'), o = sel.options[sel.selectedIndex];
    if (!o || !o.value) return;
    var ins = insKey();
    el('rgFirst').value = o.dataset.first || ''; el('rgLast').value = o.dataset.last || '';
    var sex = genderOf(o.dataset.gender); if (sex) setSeg('rgSex', sex);
    setDobFrom(o.dataset.dob);
    if (ins === 'musa') {
      var head = null;
      Array.prototype.forEach.call(sel.options, function (x) { if (!head && x.dataset && x.dataset.type === 'HEAD') head = x; });
      el('rgChef').value = head ? ((head.dataset.last || '') + ' ' + (head.dataset.first || '')).trim() : '';
      el('rgInsNo').value = head ? (head.dataset.insno || '') : '';
    } else if (ins === 'rssb') {
      el('rgInsNo').value = o.dataset.insno || '';
    }
    var docNo = String(o.dataset.document || '').replace(/\D/g, '');
    S.cbhiNida = docNo;
    clearInvalid(); err('');
    if (docNo.length === 16) {
      /* NID present: switch to National ID - the existing-client check and the NIDA lookup run from there */
      setSeg('rgDocType', 'nid'); onDocTypeChange('nid');
      el('rgNid').value = docNo; applyNida();
      setStatus('Member selected - details filled from the insurance record.', 'ok');
    } else {
      /* no NID: temporary ID, as Medisoft does */
      setSeg('rgDocType', 'other'); onDocTypeChange('other');
      setStatus('No National ID on record - the client is registered with a temporary ID.', 'warn');
    }
  }

  /* ------------------------------------------------------------ ID helpers */
  /* Rwandan NID: digit 1 = category, digits 2-5 = birth year, digit 6 = sex
     (8 male / 7 female). The names and the UPID exist only in the registry. */
  function nidInfo(nid) {
    var d = String(nid || '').replace(/\D/g, '');
    if (d.length !== 16 || !/^[1-3]/.test(d)) return null;
    var year = parseInt(d.slice(1, 5), 10);
    if (year < 1900 || year > new Date().getFullYear()) return null;
    var sd = d.charAt(5);
    return { year: year, sex: sd === '8' ? 'Male' : (sd === '7' ? 'Female' : null) };
  }
  /* Temp-ID convention of Medisoft's own registration: YYMMDD-XXXX-XXXX */
  function tempId() {
    var d = new Date();
    var r = function () { return String(Math.floor(1000 + Math.random() * 9000)); };
    return String(d.getFullYear()).slice(-2) + String(d.getMonth() + 1).padStart(2, '0') +
      String(d.getDate()).padStart(2, '0') + '-' + r() + '-' + r();
  }

  /* ---------------------------------------------------------------- segments */
  function seg(id, label, options, def) {
    return '<div class="field"><label class="req">' + label + '</label>' +
      '<input type="hidden" id="' + id + '" value="' + (def || '') + '">' +
      '<div class="rg-seg" data-for="' + id + '">' +
      options.map(function (o) {
        return '<button type="button" data-val="' + o[0] + '"' + (o[0] === def ? ' class="on"' : '') + '>' + o[1] + '</button>';
      }).join('') + '</div></div>';
  }
  function setSeg(id, val) {
    var input = el(id); if (!input) return;
    input.value = val || '';
    var box = S.host.querySelector('.rg-seg[data-for="' + id + '"]');
    if (!box) return;
    Array.prototype.forEach.call(box.querySelectorAll('button'), function (b) {
      b.classList.toggle('on', b.getAttribute('data-val') === val);
    });
    box.style.outline = '';
  }

  /* ---------------------------------------------------------------- DOB */
  function dobYears() {
    var y = new Date().getFullYear(), out = '<option value="">Year</option>';
    for (var i = y; i >= 1900; i--) out += '<option value="' + i + '">' + i + '</option>';
    return out;
  }
  function dobMonths() {
    var m = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    return '<option value="">Month</option>' + m.map(function (n, i) {
      return '<option value="' + String(i + 1).padStart(2, '0') + '">' + n + '</option>';
    }).join('');
  }
  function dobDays() {
    var out = '<option value="">Day</option>';
    for (var i = 1; i <= 31; i++) out += '<option value="' + String(i).padStart(2, '0') + '">' + i + '</option>';
    return out;
  }
  /* Only a COMPLETE date is composed: a missing month/day must never default to
     1 January and be saved as a real birthday. */
  function syncDob() {
    var y = el('rgDobY').value, m = el('rgDobM').value, d = el('rgDobD').value;
    el('rgDob').value = (y && m && d) ? (y + '-' + m + '-' + d) : '';
    var chip = el('rgAge'), v = el('rgDob').value;
    if (v) {
      var age = Math.floor((Date.now() - new Date(v).getTime()) / 3.15576e10);
      chip.textContent = isNaN(age) ? '' : (age + ' yrs');
      chip.style.display = isNaN(age) ? 'none' : 'inline-block';
    } else { chip.style.display = 'none'; }
  }

  /* ---------------------------------------------------------------- locations */
  function locFetch(level, parentParam, parentId) {
    var key = level + ':' + (parentId || '');
    if (LOC_CACHE[key]) return Promise.resolve(LOC_CACHE[key]);
    var path = 'locations.php?level=' + encodeURIComponent(level) +
      (parentParam ? '&' + parentParam + '=' + encodeURIComponent(parentId) : '');
    return api('GET', path).then(function (res) {
      var rows = (res.ok && res.body && Array.isArray(res.body.data)) ? res.body.data : [];
      if (rows.length) LOC_CACHE[key] = rows;
      return rows;
    });
  }
  /* Option value = the NAME (that is what is stored, and what the registry
     returns); the id rides along in data-id for the next level down. */
  function locFill(selectId, rows, placeholder, selectedName) {
    var sel = el(selectId); if (!sel) return null;
    var html = '<option value="">' + placeholder + '</option>', matchId = null;
    rows.forEach(function (r) {
      var isSel = selectedName && String(r.name).toLowerCase() === String(selectedName).toLowerCase();
      if (isSel) matchId = r.id;
      html += '<option value="' + esc(r.name) + '" data-id="' + r.id + '"' +
        (r.province ? ' data-province="' + esc(r.province) + '"' : '') + (isSel ? ' selected' : '') + '>' + esc(r.name) + '</option>';
    });
    sel.innerHTML = html;
    return matchId;
  }
  function locId(selectId) {
    var sel = el(selectId);
    if (!sel || sel.selectedIndex < 0) return null;
    var o = sel.options[sel.selectedIndex];
    return (o && o.getAttribute('data-id')) || null;
  }
  function locPlaceholder(selectId, text) {
    var sel = el(selectId); if (sel) sel.innerHTML = '<option value="">' + text + '</option>';
  }
  function syncProvince() {
    var sel = el('rgDistrict'), o = sel && sel.options[sel.selectedIndex];
    el('rgProvince').value = (o && o.getAttribute('data-province')) || '';
  }
  function loadDistricts(dName, sName, cName, vName) {
    return locFetch('districts', null, null).then(function (rows) {
      if (!rows.length) { locPlaceholder('rgDistrict', 'Could not load districts'); return; }
      var did = locFill('rgDistrict', rows, '— select —', dName);
      syncProvince();
      locPlaceholder('rgSector', '— select district first —');
      locPlaceholder('rgCell', '— select sector first —');
      locPlaceholder('rgVillage', '— select cell first —');
      if (did) return loadSectors(did, sName, cName, vName);
    });
  }
  function loadSectors(districtId, sName, cName, vName) {
    locPlaceholder('rgSector', 'Loading…');
    locPlaceholder('rgCell', '— select sector first —');
    locPlaceholder('rgVillage', '— select cell first —');
    return locFetch('sectors', 'district_id', districtId).then(function (rows) {
      var sid = locFill('rgSector', rows, '— select —', sName);
      if (insKey() === 'prisoner') fillStations();
      if (sid) return loadCells(sid, cName, vName);
    });
  }
  function loadCells(sectorId, cName, vName) {
    locPlaceholder('rgCell', 'Loading…');
    locPlaceholder('rgVillage', '— select cell first —');
    return locFetch('cells', 'sector_id', sectorId).then(function (rows) {
      if (!rows.length) { locPlaceholder('rgCell', '— none listed —'); return; }
      var cid = locFill('rgCell', rows, '— select —', cName);
      if (cid) return loadVillages(cid, vName);
    });
  }
  function loadVillages(cellId, vName) {
    locPlaceholder('rgVillage', 'Loading…');
    return locFetch('villages', 'cell_id', cellId).then(function (rows) {
      if (!rows.length) { locPlaceholder('rgVillage', '— none listed —'); return; }
      locFill('rgVillage', rows, '— select —', vName);
    });
  }

  /* ---------------------------------------------------------------- messages */
  function err(msg) {
    var e = el('rgErr'); if (!e) return;
    e.textContent = msg || '';
    e.style.display = msg ? 'block' : 'none';
  }
  function setUpidState(text, good) {
    var chip = el('rgUpidState'); if (!chip) return;
    if (!text) { chip.style.display = 'none'; chip.title = ''; return; }
    chip.textContent = text;
    chip.className = 'rg-chip' + (good ? ' good' : '');
    chip.style.display = 'inline-block';
  }
  function resetUpid() {
    S.upidToken++;                       /* abandon any in-flight lookup */
    var f = el('rgUpid');
    if (f) { f.value = ''; delete f.dataset.temp; }
    setUpidState('');
  }
  function setIfEmpty(id, value) {
    var f = el(id);
    if (f && value && !String(f.value).trim()) { f.value = value; return true; }
    return false;
  }
  function mark(id) {
    var f = el(id); if (!f) return;
    f.classList.add('rg-invalid');
    try { f.focus(); } catch (e) { /* no-op */ }
  }
  function clearInvalid() {
    Array.prototype.forEach.call(S.host.querySelectorAll('.rg-invalid'), function (f) { f.classList.remove('rg-invalid'); });
    Array.prototype.forEach.call(S.host.querySelectorAll('.rg-seg'), function (b) { b.style.outline = ''; });
  }

  /* ---------------------------------------------------------------- doc type */
  function applyDocType() {
    var doc = el('rgDocType').value || 'nid';
    el('rgNidWrap').style.display = doc === 'nid' ? '' : 'none';
    el('rgPassWrap').style.display = doc === 'passport' ? '' : 'none';
    el('rgOtherWrap').style.display = doc === 'other' ? '' : 'none';
    /* The UPID is issued by the registry for a National ID (read-only); for the
       other documents it is a temporary placeholder the nurse may overwrite. */
    el('rgUpid').readOnly = doc === 'nid';
    el('rgUpid').placeholder = doc === 'nid' ? 'From NIDA' : 'Temporary UPID';
  }
  function onDocTypeChange(doc) {
    hideExisting();
    resetUpid();
    var of = el('rgOther');
    if (of && of.dataset.temp) { of.value = ''; delete of.dataset.temp; }
    applyDocType();
    if (doc === 'nid') {
      if (el('rgNid').value) applyNida();
      return;
    }
    el('rgUpid').value = tempId(); el('rgUpid').dataset.temp = '1';
    setUpidState('Temporary — no NIDA record', true);
    if (doc === 'other' && !of.value.trim()) { of.value = tempId(); of.dataset.temp = '1'; }
  }

  /* ---------------------------------------------------------------- existing */
  function hideExisting() {
    var box = el('rgExisting');
    if (box) { box.style.display = 'none'; box.innerHTML = ''; }
  }
  function notThisPatient() {
    hideExisting();
    S.existToken++;                      /* drop any in-flight lookup */
    el('rgNid').value = '';
    resetUpid();
    el('rgNidHint').style.display = 'none';
    err('');
    el('rgNid').focus();
  }
  /* kind: 'fp' (this register) | 'medisoft' (host register) */
  function showExisting(kind, r) {
    var box = el('rgExisting'); if (!box) return;
    var name = r.name || '', sex = (r.sex || '').charAt(0).toUpperCase();
    var meta = [r.clientCode || '', sex || '?', (r.age != null ? r.age + ' yrs' : ''), r.phone || '']
      .filter(Boolean).join(' · ');
    var title, sub, primary = '';
    if (kind === 'fp') {
      title = 'This client is already registered';
      sub = 'They are already in the FP register, so there is nothing to register again.';
      primary = '<button type="button" class="btn btn-blue btn-sm" id="rgExistGo">View in FP Registrations</button>';
    } else if (r.inFp) {
      title = 'This client is already in the FP List';
      sub = 'They are in the Medisoft register and already enrolled in Family Planning.';
    } else {
      title = 'This person is already in the Medisoft register';
      sub = 'Enroll them from the search instead of registering again.';
      primary = '<button type="button" class="btn btn-blue btn-sm" id="rgExistGo">Enroll from search →</button>';
    }
    box.innerHTML =
      '<div class="rg-exists"><div class="rg-exists-title">' + esc(title) + '</div>' +
      '<div class="rg-exists-sub">' + esc(sub) + '</div>' +
      '<div class="rg-exists-who"><span class="rg-ava">' + esc(initialsOf(name)) + '</span>' +
      '<div><b>' + esc(name) + '</b><div class="rg-exists-meta">' + esc(meta) + '</div></div></div>' +
      '<div class="rg-exists-btns">' + primary +
      '<button type="button" class="btn btn-sm" id="rgExistNo">Not this patient</button></div></div>';
    box.style.display = 'block';
    var go = el('rgExistGo');
    if (go) go.addEventListener('click', function () {
      hideExisting();
      if (kind === 'fp') { if (S.opts.onShowRegistered) S.opts.onShowRegistered(r); }
      else if (S.opts.onUseMedisoft) S.opts.onUseMedisoft(r);
    });
    el('rgExistNo').addEventListener('click', notThisPatient);
  }

  /* ---------------------------------------------------------------- NIDA flow */
  function applyNida() {
    var hint = el('rgNidHint');
    var info = nidInfo(el('rgNid').value);
    if (!info) { hint.style.display = 'none'; hideExisting(); resetUpid(); return; }
    if (!el('rgDobY').value) { el('rgDobY').value = String(info.year); syncDob(); }
    if (info.sex && !el('rgSex').value) setSeg('rgSex', info.sex);
    hint.textContent = 'ID: born ' + info.year + (info.sex ? ' · ' + info.sex : '');
    hint.style.display = 'inline-block';
    findExisting(el('rgNid').value);
  }

  /* Already known? Our own register first - a person on file needs no
     registration and no registry call. Not known -> NIDA fills the profile. */
  function findExisting(nid) {
    var digits = String(nid || '').replace(/\D/g, '');
    if (digits.length !== 16) { resetUpid(); return; }
    var token = ++S.existToken;
    hideExisting();
    setUpidState('Checking register…');
    api('GET', 'registry.php?lookup=' + encodeURIComponent(digits)).then(function (res) {
      if (token !== S.existToken) return;      /* a newer ID was typed */
      var d = res.ok && res.body ? res.body.data : null;
      if (d && d.fp)       { setUpidState('Already registered', true); err(''); showExisting('fp', d.fp); return; }
      if (d && d.medisoft) { setUpidState('In Medisoft register', true); err(''); showExisting('medisoft', d.medisoft); return; }
      citizenLookup(digits);                   /* new person -> fetch from NIDA */
    });
  }

  function citizenLookup(nid) {
    var digits = String(nid || '').replace(/\D/g, '');
    if (digits.length !== 16) { resetUpid(); return; }
    var token = ++S.upidToken;
    setUpidState('Looking up…');
    api('GET', 'citizen-lookup.php?document_number=' + encodeURIComponent(digits)).then(function (res) {
      if (token !== S.upidToken) return;
      var d = res.ok && res.body ? res.body.data : null;
      if (!d) {
        var msg = (res.body && res.body.error) || '', label;
        if (res.status === 401 || res.status === 403) label = 'Sign in again';
        else if (res.status === 404) label = 'Not found';
        else if (res.status === 503) label = 'HIE not configured';
        else if (res.status === 502 || res.status === 504 || res.status === 0) label = 'Registry unreachable';
        else label = msg ? (msg.length > 28 ? msg.slice(0, 27) + '…' : msg) : 'Lookup failed';
        setUpidState(label);
        var chip = el('rgUpidState'); if (chip) chip.title = msg || ('HTTP ' + res.status);
        return;
      }
      if (d.father_name) S.fatherName = d.father_name;
      setIfEmpty('rgFirst', d.post_names);
      setIfEmpty('rgLast', d.surname);
      var sex = /^f/i.test(d.sex || '') ? 'Female' : (/^m/i.test(d.sex || '') ? 'Male' : '');
      if (sex && !el('rgSex').value) setSeg('rgSex', sex);

      /* DOB: the registry answers 1970-01-01 when it holds no real date, and
         that would be saved as a genuine birthday. Skip the epoch placeholder,
         and any date whose year contradicts the year encoded in the ID. */
      if (d.date_of_birth && /^\d{4}-\d{2}-\d{2}$/.test(d.date_of_birth) && d.date_of_birth !== '1970-01-01') {
        var p = d.date_of_birth.split('-'), ni = nidInfo(el('rgNid').value);
        if (!ni || String(ni.year) === p[0]) {
          if (!el('rgDobY').value) el('rgDobY').value = p[0];
          if (!el('rgDobM').value) el('rgDobM').value = p[1];
          if (!el('rgDobD').value) el('rgDobD').value = p[2];
          syncDob();
        }
      }
      /* Address: one pass down the chain, by name, unless staff already chose */
      var ds = el('rgDistrict');
      if (d.district && ds && !ds.dataset.touched) loadDistricts(d.district, d.sector, d.cell, null);

      var uf = el('rgUpid');
      if (uf) { uf.value = d.upid || ''; delete uf.dataset.temp; uf.classList.remove('rg-invalid'); }
      setUpidState(d.upid ? 'From NIDA' : 'No UPID returned', !!d.upid);
    });
  }

  /* ---------------------------------------------------------------- save */
  function register() {
    err(''); clearInvalid();
    var ins = insKey(), insName = el('rgIns').value;
    if (!insName) { err('Select the insurance.'); mark('rgIns'); return; }
    if ((ins === 'musa' || ins === 'rssb') && !el('rgIdent').value.trim()) {
      err(ins === 'musa' ? 'Head of household identifier is required.' : 'RSSB card ID is required.'); mark('rgIdent'); return;
    }
    if (!el('rgPct').value) { err('Select the ' + (ins === 'musa' ? 'category' : 'percentage') + '.'); mark('rgPct'); return; }
    if (!el('rgInsNo').value.trim()) { err('Insurance / card number is required.'); mark('rgInsNo'); return; }
    if (ins === 'musa' && !el('rgChef').value.trim()) { err('Chef of household is required for MUSA.'); mark('rgChef'); return; }
    if (ins === 'prisoner' && !el('rgStation').value) { err('Select the police station.'); mark('rgStation'); return; }

    var fn = el('rgFirst').value.trim(), ln = el('rgLast').value.trim();
    var sex = el('rgSex').value, doc = el('rgDocType').value || 'nid';
    var nid = el('rgNid').value.replace(/\D/g, '');

    if (doc === 'nid') {
      if (!nid) { err('National ID is required.'); mark('rgNid'); return; }
      if (nid.length !== 16) { err('National ID must be 16 digits.'); mark('rgNid'); return; }
    } else if (doc === 'passport') {
      if (!el('rgPassport').value.trim()) { err('Passport number is required.'); mark('rgPassport'); return; }
    } else if (!el('rgOther').value.trim()) { err('The other ID document number is required.'); mark('rgOther'); return; }

    var upid = el('rgUpid').value.trim();
    if (!upid) {
      err(doc === 'nid' ? 'UPID is required. Enter the National ID and wait for the NIDA lookup to return it.' : 'UPID is required.');
      mark('rgUpid'); return;
    }
    if (!fn) { err('First name is required.'); mark('rgFirst'); return; }
    if (!ln) { err('Last name is required.'); mark('rgLast'); return; }
    if (!sex) { err('Select the sex.'); S.host.querySelector('.rg-seg[data-for="rgSex"]').style.outline = '2px solid #dc2626'; return; }
    if (!el('rgDobY').value) { err('Date of birth is required.'); mark('rgDobY'); return; }
    if (!el('rgDobM').value) { err('Select the month of birth.'); mark('rgDobM'); return; }
    if (!el('rgDobD').value) { err('Select the day of birth.'); mark('rgDobD'); return; }
    syncDob();
    var dob = el('rgDob').value;
    if (new Date(dob) > new Date()) { err('Date of birth cannot be in the future.'); mark('rgDobY'); return; }
    if (!el('rgPhone').value.trim()) { err('Phone number is required.'); mark('rgPhone'); return; }

    if (!el('rgCountry').value.trim()) { err('Country of residence is required.'); mark('rgCountry'); return; }
    if (!el('rgNat').value.trim()) { err('Nationality is required.'); mark('rgNat'); return; }
    if (!el('rgDistrict').value) { err('District is required.'); mark('rgDistrict'); return; }
    if (!el('rgSector').value) { err('Sector is required.'); mark('rgSector'); return; }
    function hasOptions(id) {
      var s = el(id);
      for (var i = 0; s && i < s.options.length; i++) if (s.options[i].value) return true;
      return false;
    }
    /* Cell / village are required only when the database lists some for the
       chosen parent - otherwise some clients could never be registered. */
    if (!el('rgCell').value) { err(hasOptions('rgCell') ? 'Cell is required.' : 'Select a sector first so the cell list can load.'); mark('rgCell'); return; }
    if (!el('rgVillage').value && hasOptions('rgVillage')) { err('Village is required.'); mark('rgVillage'); return; }

    var payload = {
      full_name: (fn + ' ' + ln).replace(/\s+/g, ' '),
      given_name: fn.replace(/\s+/g, ' ').trim() || undefined,
      family_name: ln.replace(/\s+/g, ' ').trim() || undefined,
      sex: sex, date_of_birth: dob,
      phone: el('rgPhone').value.trim(),
      insurance: insName, percentage: el('rgPct').value,
      insurance_number: el('rgInsNo').value.trim(),
      identifier: (ins === 'musa' || ins === 'rssb') ? el('rgIdent').value.trim() : undefined,
      chef: ins === 'musa' ? el('rgChef').value.trim() : undefined,
      zone: ins === 'musa' ? (el('rgZone').value || 'Z') : undefined,
      department: ins === 'rssb' ? (el('rgDept').value.trim() || undefined) : undefined,
      station: ins === 'prisoner' ? el('rgStation').value : undefined,
      cbhi_nida: (ins === 'musa' && S.cbhiNida) ? S.cbhiNida : undefined,
      father_name: S.fatherName || undefined,
      doc_type: doc,
      national_id: doc === 'nid' ? nid : undefined,
      passport_no: doc === 'passport' ? el('rgPassport').value.trim() : undefined,
      other_id: doc === 'other' ? el('rgOther').value.trim() : undefined,
      upid: upid, upid_temporary: !!el('rgUpid').dataset.temp,
      country_of_residence: el('rgCountry').value.trim(), nationality: el('rgNat').value.trim(),
      province: el('rgProvince').value.trim() || undefined,
      district: el('rgDistrict').value, sector: el('rgSector').value, cell: el('rgCell').value,
      village: el('rgVillage').value || undefined,
      district_id: locId('rgDistrict') || undefined, sector_id: locId('rgSector') || undefined,
      cell_id: locId('rgCell') || undefined, village_id: locId('rgVillage') || undefined
    };

    var btn = el('rgSave');
    S.saving = true; btn.disabled = true; btn.textContent = 'Registering…';
    api('POST', 'registry.php', payload).then(function (res) {
      S.saving = false; btn.disabled = false; btn.textContent = '✚ Register client';
      var b = res.body || {};
      if (res.status === 201 && b.data) { if (S.opts.onRegistered) S.opts.onRegistered(b.data, b); return; }
      if (res.status === 409 && b.existing) {
        err('');
        showExisting(b.code === 'medisoft_exists' ? 'medisoft' : 'fp', b.existing);
        return;
      }
      if (res.status === 401) { err('Your session has expired. Sign in again.'); return; }
      err(b.error || 'Could not register the client — check the connection and try again.');
    });
  }

  /* ---------------------------------------------------------------- DOM */
  function build() {
    S.host.innerHTML =
      '<div class="rg-form" id="rgForm">' +
        '<div class="form-section-title">Insurance</div>' +
        '<div class="form-grid cols-3">' +
          '<div class="field"><label class="req" for="rgIns">Insurance</label><select id="rgIns"><option value="">-- Select insurance --</option>' +
            INSURANCES.map(function (n) { return '<option value="' + esc(n) + '">' + esc(n) + '</option>'; }).join('') + '</select></div>' +
          '<div class="field" id="rgIdentWrap" style="display:none"><label class="req" for="rgIdent" id="rgIdentLabel">Identifier </label>' +
            '<input type="text" id="rgIdent" maxlength="50" autocomplete="off"></div>' +
          '<div class="field" id="rgMembersWrap" style="display:none"><label for="rgMembers">Select member</label><select id="rgMembers"></select></div>' +
          '<div class="field"><label class="req" for="rgPct" id="rgPctLabel">Percentage </label><select id="rgPct" disabled><option value="">— select insurance first —</option></select></div>' +
          '<div class="field"><label class="req" for="rgInsNo">Insurance / card number</label><input type="text" id="rgInsNo" maxlength="80" autocomplete="off"></div>' +
          '<div class="field" id="rgChefWrap" style="display:none"><label class="req" for="rgChef">Chef of household</label><input type="text" id="rgChef" maxlength="150" autocomplete="off"></div>' +
          '<div class="field" id="rgZoneWrap" style="display:none"><label for="rgZone">Zone</label><select id="rgZone"><option value="Z">Zone</option><option value="HZ">Hors Zone</option><option value="HD">Hors District</option></select></div>' +
          '<div class="field" id="rgDeptWrap" style="display:none"><label for="rgDept">Departement</label><input type="text" id="rgDept" maxlength="80" autocomplete="off"></div>' +
          '<div class="field" id="rgStationWrap" style="display:none"><label class="req" for="rgStation">Police station</label><select id="rgStation"><option value="">— select district and sector first —</option></select></div>' +
        '</div>' +
        '<div class="rg-status" id="rgInsStatus" style="display:none"></div>' +
        '<div class="form-section-title">Client identification</div>' +
        '<div class="form-grid cols-3">' +
          seg('rgDocType', 'Identification document', [['nid', 'National ID'], ['passport', 'Passport'], ['other', 'Other']], 'nid') +
          '<div class="field" id="rgNidWrap"><label class="req" for="rgNid">National ID (16 digits) <span class="rg-chip" id="rgNidHint" style="display:none"></span></label>' +
            '<input type="text" id="rgNid" maxlength="16" inputmode="numeric" autocomplete="off" placeholder="1XXXXXXXXXXXXXXX"></div>' +
          '<div class="field" id="rgPassWrap" style="display:none"><label class="req" for="rgPassport">Passport No</label>' +
            '<input type="text" id="rgPassport" maxlength="30" autocomplete="off"></div>' +
          '<div class="field" id="rgOtherWrap" style="display:none"><label class="req" for="rgOther">Other ID document</label>' +
            '<input type="text" id="rgOther" maxlength="60" autocomplete="off"></div>' +
          '<div class="field" id="rgUpidWrap"><label class="req" for="rgUpid">UPID <span class="rg-chip" id="rgUpidState" style="display:none"></span></label>' +
            '<input type="text" id="rgUpid" readonly placeholder="From NIDA" autocomplete="off"></div>' +
        '</div>' +
        '<div id="rgExisting" style="display:none"></div>' +
        '<div class="form-section-title">Client details</div>' +
        '<div class="form-grid cols-3">' +
          '<div class="field"><label class="req" for="rgFirst">First name</label><input type="text" id="rgFirst" autocomplete="off"></div>' +
          '<div class="field"><label class="req" for="rgLast">Last name</label><input type="text" id="rgLast" autocomplete="off"></div>' +
          seg('rgSex', 'Sex', [['Female', 'Female'], ['Male', 'Male']]) +
          '<div class="field"><label class="req">Date of birth <span class="rg-chip" id="rgAge" style="display:none"></span></label>' +
            '<div class="rg-dob"><select id="rgDobY" aria-label="Year of birth">' + dobYears() + '</select>' +
            '<select id="rgDobM" aria-label="Month of birth">' + dobMonths() + '</select>' +
            '<select id="rgDobD" aria-label="Day of birth">' + dobDays() + '</select></div>' +
            '<input type="hidden" id="rgDob"></div>' +
          '<div class="field"><label class="req" for="rgPhone">Phone number</label><input type="text" id="rgPhone" placeholder="07…" autocomplete="off"></div>' +
          '<div class="field"><label class="req" for="rgCountry">Country of residence</label><input type="text" id="rgCountry" value="Rwanda"></div>' +
          '<div class="field"><label class="req" for="rgNat">Nationality</label><input type="text" id="rgNat" value="Rwanda"></div>' +
        '</div>' +
        '<div class="form-section-title">Address</div>' +
        '<div class="form-grid cols-3">' +
          '<div class="field"><label class="req" for="rgDistrict">District</label><select id="rgDistrict"><option value="">Loading…</option></select></div>' +
          '<div class="field"><label for="rgProvince">Province (auto)</label><input type="text" id="rgProvince" readonly></div>' +
          '<div class="field"><label class="req" for="rgSector">Sector</label><select id="rgSector"><option value="">— select district first —</option></select></div>' +
          '<div class="field"><label class="req" for="rgCell">Cell</label><select id="rgCell"><option value="">— select sector first —</option></select></div>' +
          '<div class="field"><label class="req" for="rgVillage">Village</label><select id="rgVillage"><option value="">— select cell first —</option></select></div>' +
        '</div>' +
        '<div class="rg-err" id="rgErr" role="alert" style="display:none"></div>' +
        '<div class="rg-actions">' +
          '<button type="button" class="btn" id="rgBack">← Back to search</button>' +
          '<button type="button" class="btn btn-blue" id="rgSave">✚ Register client</button>' +
        '</div>' +
      '</div>';
    bind();
  }

  function bind() {
    var h = S.host;
    h.addEventListener('click', function (e) {
      var b = e.target.closest('.rg-seg button[data-val]');
      if (!b) return;
      var box = b.parentNode, id = box.getAttribute('data-for'), val = b.getAttribute('data-val');
      if (id === 'rgDocType') {
        if (el(id).value === val) return;
        setSeg(id, val); onDocTypeChange(val);
      } else { setSeg(id, val); }
    });
    el('rgIns').addEventListener('change', applyInsurance);
    el('rgIdent').addEventListener('blur', checkEligibility);
    el('rgIdent').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); checkEligibility(); } });
    el('rgMembers').addEventListener('change', onMemberChange);
    el('rgNid').addEventListener('input', function () {
      this.value = this.value.replace(/\D/g, '');
      applyNida();
    });
    /* Typing over a temporary UPID makes it a real one - drop the temp flag */
    el('rgUpid').addEventListener('input', function () { delete this.dataset.temp; setUpidState(''); });
    el('rgOther').addEventListener('input', function () { delete this.dataset.temp; });
    ['rgDobY', 'rgDobM', 'rgDobD'].forEach(function (id) { el(id).addEventListener('change', syncDob); });

    el('rgDistrict').addEventListener('change', function (ev) {
      if (ev && ev.isTrusted) this.dataset.touched = '1';   /* a person chose it */
      syncProvince();
      var did = locId('rgDistrict');
      if (did) loadSectors(did);
      else { locPlaceholder('rgSector', '— select district first —'); locPlaceholder('rgCell', '— select sector first —'); locPlaceholder('rgVillage', '— select cell first —'); }
    });
    el('rgSector').addEventListener('change', function () {
      var sid = locId('rgSector');
      if (sid) loadCells(sid);
      else { locPlaceholder('rgCell', '— select sector first —'); locPlaceholder('rgVillage', '— select cell first —'); }
    });
    el('rgCell').addEventListener('change', function () {
      var cid = locId('rgCell');
      if (cid) loadVillages(cid); else locPlaceholder('rgVillage', '— select cell first —');
    });

    /* a red border marks the field that blocked the save; clear it on edit */
    h.addEventListener('input', function (e) { if (e.target.classList) e.target.classList.remove('rg-invalid'); });
    h.addEventListener('change', function (e) { if (e.target.classList) e.target.classList.remove('rg-invalid'); });

    el('rgSave').addEventListener('click', function () { if (!S.saving) register(); });
    el('rgBack').addEventListener('click', function () { if (S.opts.onBack) S.opts.onBack(); });
  }

  function reset() {
    if (!S.host) return;
    S.upidToken++; S.existToken++; S.eligToken++;
    S.cbhiNida = ''; S.fatherName = '';
    ['rgIns', 'rgInsNo', 'rgChef', 'rgDept'].forEach(function (id) { var f = el(id); if (f) f.value = ''; });
    el('rgZone').value = 'Z';
    applyInsurance();
    ['rgNid', 'rgPassport', 'rgOther', 'rgUpid', 'rgFirst', 'rgLast', 'rgPhone', 'rgDob'].forEach(function (id) {
      var f = el(id); if (f) { f.value = ''; delete f.dataset.temp; }
    });
    ['rgDobY', 'rgDobM', 'rgDobD'].forEach(function (id) { el(id).value = ''; });
    el('rgCountry').value = 'Rwanda'; el('rgNat').value = 'Rwanda';
    setSeg('rgDocType', 'nid'); setSeg('rgSex', '');
    el('rgDistrict').dataset.touched = '';
    el('rgNidHint').style.display = 'none';
    el('rgAge').style.display = 'none';
    el('rgSave').disabled = false; el('rgSave').textContent = '✚ Register client';
    S.saving = false;
    hideExisting(); setUpidState(''); err(''); clearInvalid(); applyDocType();
    loadDistricts();
    setTimeout(function () { var f = el('rgIns'); if (f) f.focus(); }, 30);
  }

  global.FPRegister = {
    mount: function (host, opts) {
      S.host = host; S.opts = opts || {};
      if (!el('rgForm')) build();
      reset();
    },
    reset: reset
  };
})(window);
