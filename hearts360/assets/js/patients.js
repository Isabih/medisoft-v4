/* ───────────────────────────────────────────────────────────────────────────
   API INTEGRATION POINT
   Future: replace synchronous PATIENTS lookup with:
       const rows = await fetchPatientsByDiagnosis(dx);  // see api.js
   Then await it from renderPatientsByDx and render the rows.
   ─────────────────────────────────────────────────────────────────────────── */

/* =============================================================================
   patients.js — Patients page (by-diagnosis)
   -----------------------------------------------------------------------------
   Renders the #patientsBody table, swaps stats panel content, and wires
   the per-diagnosis chips.

   DEPENDS on: data.js (PATIENTS), modals.js (openPatientModal/openCareModal)
   ----------------------------------------------------------------------------- */

  // Live per-diagnosis views, populated from the backend when enabled.
  let LIVE_PATIENTS = {};
  function patientData(key) { return LIVE_PATIENTS[key] || PATIENTS[key] || PATIENTS.all; }
  let activeMetricFilter = 'all';
  let metricPreviewRows = null;
  let metricPreviewLabel = '';

  function stablePatientId(name, phone) {
    const source = String(name || '') + '|' + String(phone || '');
    let hash = 0;
    for (let i = 0; i < source.length; i++) hash = ((hash << 5) - hash + source.charCodeAt(i)) | 0;
    return String(100000 + Math.abs(hash % 900000));
  }

  function patientRowHTML(r) {
    const [ava, name, sexAge, phone, dx, badgeCls, badgeTxt, lastVisit] = r;
    const enrolledRaw = String(r[14] || '').slice(0, 10);
    const enrolled = enrolledRaw ? ((typeof shortDate === 'function' ? (shortDate(enrolledRaw) || '') : '') || enrolledRaw) : '—';
    const code = String(r[8] || stablePatientId(name, phone)).replace(/^MS-/i, '');
    // Carry the real backend identity so opening Care from the Patients page (not
    // just the worklist) sets currentCarePatient correctly — without these,
    // Send-to-pharmacy / vitals / diagnoses silently fail to save.
    const pid = r[12] || '';
    const medisoftPatientId = r[13] || '';
    return `
      <tr data-patient-id="${pid}" data-patient-code="${r[8] || ''}" data-patient-sexage="${sexAge || ''}" data-medisoft-patient-id="${medisoftPatientId}">
        <td><input type="checkbox"></td>
        <td>
          <div class="pat">
            <div class="ava">${ava}</div>
            <div class="info">
              <div class="name">${name}</div>
              <div class="id">${code}</div>
            </div>
          </div>
        </td>
        <td>${sexAge}</td>
        <td>${phone}</td>
        <td>${dx}</td>
        <td><span class="badge ${badgeCls}">${badgeTxt}</span></td>
        <td>${lastVisit}</td>
        <td>${enrolled}</td>
        <td class="pt-row-actions">
          <button type="button" class="btn btn-blue pt-edit-dx-btn">Change diagnostics</button>
          ${/deceased/i.test(badgeTxt || '') ? '' : '<button type="button" class="btn btn-ghost btn-deceased pt-deceased-btn" title="Record this patient\u2019s death">Mark deceased</button>'}
        </td>
      </tr>`;
  }

  function triggerPatientsExport(dxKey, metricKey) {
    if (typeof backendEnabled === 'function' && !backendEnabled()) {
      alert('Export is available only when backend API is enabled.');
      return;
    }
    const dx = (dxKey || activePatientsKey || 'all');
    const metric = (metricKey || activeMetricFilter || 'all');
    const qs = '?dx=' + encodeURIComponent(dx) + '&metric=' + encodeURIComponent(metric);
    window.location.href = 'api/patients-export.php' + qs;
  }

  function metricLabel(metricKey) {
    return {
      all: 'All patients',
      active: 'Under care',
      controlled: 'Controlled',
      uncontrolled: 'Uncontrolled',
      lost_to_follow_up: 'Lost to follow-up',
      dropped_out: 'Lost to follow-up',
      transferred: 'Transferred',
      deceased: 'Deceased',
      under_confirmation: 'Not yet assessed',
      no_recent_reading: 'No reading 3+ months',
      recently_enrolled: 'Newly enrolled',
      missed_appointment: 'Missed appointment',
      not_seen_6_months: 'Not seen 6+ months',
      crisis: 'Crisis-range reading',
      high_risk: 'High-risk'
    }[metricKey] || 'Filtered patients';
  }

  function metricToRow(r) {
    const statusText = String(r.status || '');
    const s = statusText.toLowerCase();
    let badgeCls = 'ok';
    if (s.includes('uncontrolled') || s.includes('deceased')) badgeCls = 'high';
    else if (s.includes('lost') || s.includes('dropped') || s.includes('transferred')) badgeCls = '';
    const code = String(r.patient_code || '').replace(/^MS-/i, '');
    const facilityDistrict = [r.facility_name, r.district].filter(Boolean).join(' / ');
    const sexAge = (typeof patientSexAgeFromRow === 'function')
      ? patientSexAgeFromRow({ sex: r.sex, age: r.age })
      : ([r.sex, r.age].filter(Boolean).join('  ') || '—');
    const visit = (typeof shortDate === 'function') ? (shortDate(r.recent_visit_date) || '') : (r.recent_visit_date || '');
    return [
      initials(r.patient_name),
      r.patient_name || '',
      sexAge,
      r.phone || '',
      r.condition || '—',
      badgeCls,
      statusText || '—',
      visit,
      code,
      facilityDistrict || '',
      s.includes('uncontrolled') ? 'uncontrolled' : (s.includes('controlled') ? 'controlled' : (s.includes('no reading') ? 'no_recent_reading' : (s.includes('newly') ? 'new' : 'unknown'))),
      (s.includes('active') || s.includes('under care')) ? 'active' : ((s.includes('lost') || s.includes('dropped')) ? 'lost_to_follow_up' : (s.includes('transferred') ? 'transferred' : (s.includes('deceased') ? 'deceased' : ''))),
      r.patient_id || '',
      '',
      String(r.registered_on || '').slice(0, 10)
    ];
  }

  async function previewPatientsMetric(metricKey) {
    if (typeof backendEnabled === 'function' && !backendEnabled()) return;
    const dx = activePatientsKey || 'all';
    const metric = metricKey || 'all';
    const L = window.AppLoader;
    if (L && L.pageStart) L.pageStart('Loading ' + metricLabel(metric).toLowerCase() + '…');
    try {
      const endpoint = 'patients-export.php?preview=1&dx=' + encodeURIComponent(dx) + '&metric=' + encodeURIComponent(metric);
      const res = await apiCall('GET', API_BASE + '/' + endpoint);
      if (!res || !res.ok) {
        if (window.ncdReportError) window.ncdReportError('read', 'patients-export: ' + ((res && res.error) || 'failed'));
        return;
      }
      const rows = (res.data && Array.isArray(res.data.data)) ? res.data.data : [];
      metricPreviewRows = rows.map(metricToRow);
      activeMetricFilter = metric;
      metricPreviewLabel = metricLabel(metric);
      patientsPage = 1;
      renderPatientsTable();
      const panelTitle = document.getElementById('patientsPanelTitle');
      if (panelTitle) {
        panelTitle.textContent = (patientData(activePatientsKey).title || 'Patients') + ' · ' + metricPreviewLabel;
      }
      const exportBtn = document.getElementById('patientsExportCurrentBtn');
      if (exportBtn) exportBtn.textContent = 'Export displayed list (Excel)';
    } finally {
      if (L && L.done) L.done();
    }
  }

  function resetMetricPreview() {
    activeMetricFilter = 'all';
    metricPreviewRows = null;
    metricPreviewLabel = '';
    const exportBtn = document.getElementById('patientsExportCurrentBtn');
    if (exportBtn) exportBtn.textContent = 'Export current list (Excel)';
  }

  function conditionOptionsFromText(raw) {
    return String(raw || '')
      .split(/\+|,/) 
      .map(function (x) { return x.trim(); })
      .filter(Boolean);
  }

  function normalizeConditionLabel(value) {
    return String(value || '')
      .toLowerCase()
      .replace(/\s+/g, ' ')
      .trim()
      .replace(/[^a-z0-9]+/g, '');
  }

  function dedupeConditionLabels(items) {
    const out = [];
    const seen = new Set();
    (items || []).forEach(function (value) {
      const label = String(value || '').trim();
      if (!label) return;
      const key = normalizeConditionLabel(label);
      if (!key || seen.has(key)) return;
      seen.add(key);
      out.push(label);
    });
    return out;
  }

  function ensureConditionEditModal() {
    let modal = document.getElementById('patientConditionEditModal');
    if (modal) return modal;
    modal = document.createElement('div');
    modal.id = 'patientConditionEditModal';
    modal.className = 'modal-overlay';
    modal.style.display = 'none';
    modal.innerHTML = '' +
      '<div class="modal" role="dialog" aria-modal="true" style="max-width:560px;">' +
      '  <div class="modal-header">' +
      '    <h3 style="margin:0;">Update disease condition</h3>' +
      '    <button type="button" class="modal-close" id="patientConditionEditClose">×</button>' +
      '  </div>' +
      '  <div class="modal-body" style="padding:16px 18px;">' +
      '    <div id="patientConditionEditSub" style="color:#64748b;margin-bottom:10px;"></div>' +
      '    <div id="patientConditionEditList" style="display:grid;grid-template-columns:1fr 1fr;gap:8px;"></div>' +
      '    <div style="margin-top:10px;">' +
      '      <label style="display:block;font-size:12px;color:#475569;margin-bottom:6px;">Or add another condition</label>' +
      '      <input id="patientConditionEditCustom" type="text" placeholder="e.g. Chronic kidney disease" style="width:100%;padding:10px;border:1px solid #cbd5e1;border-radius:10px;">' +
      '    </div>' +
      '  </div>' +
      '  <div class="modal-footer" style="display:flex;justify-content:flex-end;gap:8px;padding:12px 18px 16px;">' +
      '    <button type="button" class="btn btn-outline" id="patientConditionEditCancel">Cancel</button>' +
      '    <button type="button" class="btn btn-blue" id="patientConditionEditSave">Save conditions</button>' +
      '  </div>' +
      '</div>';
    document.body.appendChild(modal);
    const close = function () { modal.style.display = 'none'; modal.dataset.patientId = ''; modal.dataset.patientCode = ''; };
    modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
    modal.querySelector('#patientConditionEditClose').addEventListener('click', close);
    modal.querySelector('#patientConditionEditCancel').addEventListener('click', close);
    modal.querySelector('#patientConditionEditSave').addEventListener('click', async function () {
      const patientId = modal.dataset.patientId || '';
      const patientCode = modal.dataset.patientCode || '';
      const checked = Array.from(modal.querySelectorAll('input[name="pc-cond"]:checked')).map(function (el) { return el.value; });
      const custom = String((modal.querySelector('#patientConditionEditCustom') || {}).value || '').trim();
      const customItems = conditionOptionsFromText(custom);
      const diseaseTypes = dedupeConditionLabels(checked.concat(customItems));
      if (!diseaseTypes.length) {
        alert('Select at least one condition or add one.');
        return;
      }
      const saveBtn = modal.querySelector('#patientConditionEditSave');
      const prev = saveBtn.textContent;
      saveBtn.disabled = true;
      saveBtn.textContent = 'Saving...';
      try {
        const payload = {
          patient_id: patientId ? Number(patientId) : undefined,
          patient_code: patientCode || undefined,
          disease_types: diseaseTypes,
          enrollment_date: (function () { var d = new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); })() // local day, not UTC
        };
        const res = await updateNcdConditions(payload);
        if (!res || res.ok === false) throw new Error((res && res.error) || 'Failed to update condition');
        close();
        resetMetricPreview();
        // The register changed: drop the cached views so the reload is fresh.
        if (typeof window.invalidatePatientsViewCache === 'function') window.invalidatePatientsViewCache();
        await loadPatients(activePatientsKey, true);
      } catch (err) {
        window.ncdSaveFailed ? ncdSaveFailed('conditions: ' + (err && err.message ? err.message : err)) : alert('Could not save conditions.');
      } finally {
        saveBtn.disabled = false;
        saveBtn.textContent = prev;
      }
    });
    return modal;
  }

  async function openConditionEditModal(row) {
    const modal = ensureConditionEditModal();
    const patientId = row.dataset.patientId || '';
    const patientCode = row.dataset.patientCode || '';
    const name = (row.querySelector('.name') || {}).textContent || 'Patient';
    const dx = (row.children[4] || {}).textContent || '';
    modal.dataset.patientId = patientId;
    modal.dataset.patientCode = patientCode;
    const sub = modal.querySelector('#patientConditionEditSub');
    if (sub) sub.textContent = String(name).trim() + ' · Update active NCD conditions';

    let options = ['Hypertension', 'Type 2 diabetes', 'Asthma / COPD', 'Heart failure', 'Chronic kidney disease', 'Stroke (follow-up)'];
    try {
      const j = await getBackend('catalogs.php?type=conditions', null);
      const conds = (j && j.conditions) || [];
      const names = conds.map(function (c) { return c && c.condition_name ? c.condition_name : (c && c.name ? c.name : ''); }).filter(Boolean);
      if (names.length) options = names;
    } catch (e) { /* keep fallback options */ }

    let selectedLabels = conditionOptionsFromText(dx);
    try {
      const endpoint = patientId
        ? ('patients.php?id=' + encodeURIComponent(patientId))
        : (patientCode ? ('patients.php?patient_code=' + encodeURIComponent(patientCode)) : '');
      if (endpoint) {
        const one = await getBackend(endpoint, null);
        const backendConditions = Array.isArray(one && one.conditions) ? one.conditions : [];
        const names = backendConditions.map(function (c) {
          if (typeof c === 'string') return c;
          return (c && (c.display_name || c.condition_name || c.name)) || '';
        }).map(function (x) { return String(x || '').trim(); }).filter(Boolean);
        if (names.length) {
          selectedLabels = names;
        }
      }
    } catch (e) {
      // Keep table-derived selection when patient detail lookup is unavailable.
    }

    selectedLabels = dedupeConditionLabels(selectedLabels);
    options = dedupeConditionLabels(options.concat(selectedLabels));
    const selected = new Set(selectedLabels.map(normalizeConditionLabel));
    const list = modal.querySelector('#patientConditionEditList');
    if (list) {
      list.innerHTML = options.map(function (name, idx) {
        const checked = selected.has(normalizeConditionLabel(name)) ? ' checked' : '';
        return '<label style="display:flex;gap:8px;align-items:flex-start;font-size:13px;color:#0f172a;"><input type="checkbox" name="pc-cond" value="' +
          String(name).replace(/"/g, '&quot;') + '"' + checked + '> <span>' + String(name) + '</span></label>';
      }).join('');
    }
    const custom = modal.querySelector('#patientConditionEditCustom');
    if (custom) custom.value = '';
    modal.style.display = 'grid';
  }

  function wirePatientsExportUi() {
    const actions = document.querySelector('#page-patients .page-actions');
    if (actions && !document.getElementById('patientsExportCurrentBtn')) {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.id = 'patientsExportCurrentBtn';
      btn.className = 'btn btn-outline';
      btn.textContent = 'Export current list (Excel)';
      btn.addEventListener('click', function () {
        triggerPatientsExport(activePatientsKey || 'all', activeMetricFilter || 'all');
      });
      actions.insertBefore(btn, actions.firstChild || null);
    }

    const metricMap = {
      'ps-active': 'active',
      'ps-controlled': 'controlled',
      'ps-uncontrolled': 'uncontrolled',
      'ps-lost': 'lost_to_follow_up',
      'ps-noreading': 'no_recent_reading',
      'ps-transferred': 'transferred',
      'ps-deceased': 'deceased',
      'ps-confirm': 'recently_enrolled',
      'ps-missed': 'missed_appointment',
      'ps-highrisk': 'high_risk'
    };
    Object.keys(metricMap).forEach(function (id) {
      const valueEl = document.getElementById(id);
      const card = valueEl ? valueEl.closest('.kpi-card') : null;
      if (!card || card.dataset.exportBound === '1') return;
      card.dataset.exportBound = '1';
      card.style.cursor = 'pointer';
      card.title = 'Click to preview this metric list';
      card.addEventListener('click', function () {
        previewPatientsMetric(metricMap[id]);
      });
    });
  }

  /* ---- Search / filter / sort state + helpers ---- */
  var ptFilters = { q: '', sex: '', age: '', facility: '', status: '', control: '', sort: 'name',
                    from: '', to: '',          // from/to       = LAST VISIT period (inclusive)
                    regFrom: '', regTo: '' };  // regFrom/regTo = NCD REGISTRATION period (inclusive)
  var searchRows = null;   // server-side search results (null = not searching)
  var ptSearchTimer = null;
  // The sex/age cell reads like "Female  64" (two spaces, no separator), so
  // splitting on a middle dot never found the age and the Age filter matched
  // nobody. Take the trailing number instead, whatever the separator.
  function ptAgeOf(r) { var m = String(r[2] || '').match(/(\d+)\s*$/); return m ? parseInt(m[1], 10) : 0; }
  function ptDateOf(r) { var t = Date.parse(r[7]); return isNaN(t) ? 0 : t; }
  // 'YYYY-MM-DD' -> local start/end of that day. Built from parts on purpose:
  // Date.parse('YYYY-MM-DD') is UTC and would shift the boundary by a day here.
  function ptDayBound(iso, endOfDay) {
    var p = String(iso || '').split('-');
    if (p.length !== 3) return 0;
    var d = new Date(+p[0], +p[1] - 1, +p[2], endOfDay ? 23 : 0, endOfDay ? 59 : 0, endOfDay ? 59 : 0, endOfDay ? 999 : 0);
    var t = d.getTime();
    return isNaN(t) ? 0 : t;
  }
  function ptDayStart(iso) { return ptDayBound(iso, false); }
  function ptDayEnd(iso)   { return ptDayBound(iso, true); }

  function applyPatientFilters(rows) {
    var f = ptFilters;
    var out = rows.filter(function (r) {
      if (f.q) {
        var hay = (r[1] + ' ' + r[3] + ' ' + (r[8] || '') + ' ' + r[4]).toLowerCase();
        if (hay.indexOf(f.q) < 0) return false;
      }
      if (f.sex && String(r[2]).trim().charAt(0).toUpperCase() !== f.sex) return false;
      if (f.age) {
        var p = f.age.split('-'), lo = +p[0], hi = +p[1], a = ptAgeOf(r);
        if (!a || a < lo || a > hi) return false;
      }
      if (f.facility && (r[9] || '') !== f.facility) return false;
      if (f.status && String(r[11] || '') !== f.status) return false;
      if (f.control && String(r[10] || 'unknown') !== f.control) return false;
      // Last-visit period. Either end may be blank for an open-ended range; a
      // patient with no recorded visit is excluded once a period is set,
      // because "no visit" cannot fall inside a date range.
      if (f.from || f.to) {
        var visited = ptDateOf(r);
        if (!visited) return false;
        if (f.from && visited < ptDayStart(f.from)) return false;
        if (f.to && visited > ptDayEnd(f.to)) return false;
      }
      // NCD registration period. r[14] is the raw ISO date, so plain string
      // comparison is exact; a patient with no known registration date is
      // excluded once a period is set, same convention as the visit range.
      if (f.regFrom || f.regTo) {
        var reg = String(r[14] || '').slice(0, 10);
        if (!/^\d{4}-\d{2}-\d{2}$/.test(reg)) return false;
        if (f.regFrom && reg < f.regFrom) return false;
        if (f.regTo && reg > f.regTo) return false;
      }
      return true;
    });
    out.sort(function (a, b) {
      switch (f.sort) {
        case 'age_desc': return ptAgeOf(b) - ptAgeOf(a);
        case 'age_asc':  return ptAgeOf(a) - ptAgeOf(b);
        case 'recent':   return ptDateOf(b) - ptDateOf(a);
        case 'facility': return String(a[9] || '').localeCompare(String(b[9] || ''));
        default:         return String(a[1]).localeCompare(String(b[1]));
      }
    });
    return out;
  }

  function populateFacilityFilter(rows) {
    var sel = document.getElementById('ptFacility');
    if (!sel) return;
    var cur = sel.value;
    var names = Array.from(new Set(rows.map(function (r) { return r[9]; }).filter(Boolean))).sort();
    sel.innerHTML = '<option value="">Facility: All</option>' +
      names.map(function (n) { return '<option value="' + n.replace(/"/g, '&quot;') + '">' + n + '</option>'; }).join('');
    sel.value = cur;
  }

  function wirePatientFilters() {
    var s = document.getElementById('ptSearch');
    if (s && !s._wired) {
      s._wired = 1;
      s.addEventListener('input', function () {
        var term = this.value.trim();
        ptFilters.q = term.toLowerCase();
        clearTimeout(ptSearchTimer);
        ptSearchTimer = setTimeout(function () {
          if (!term) { searchRows = null; patientsPage = 1; renderPatientsTable(); return; }
          Promise.resolve(fetchPatientsSearch(activePatientsKey, term))
            .then(function (rows) { searchRows = rows || []; })
            .catch(function () { searchRows = []; })
            .then(function () { patientsPage = 1; renderPatientsTable(); });
        }, 250);
      });
    }
    [['ptSex', 'sex'], ['ptAge', 'age'], ['ptFacility', 'facility'], ['ptStatus', 'status'], ['ptControl', 'control'], ['ptSort', 'sort']].forEach(function (pair) {
      var el = document.getElementById(pair[0]);
      if (el && !el._wired) { el._wired = 1; el.addEventListener('change', function () { ptFilters[pair[1]] = this.value; patientsPage = 1; renderPatientsTable(); }); }
    });

    // Last-visit period: two dates either side of the search box.
    [['ptFrom', 'from'], ['ptTo', 'to']].forEach(function (pair) {
      var el = document.getElementById(pair[0]);
      if (el && !el._wired) {
        el._wired = 1;
        el.addEventListener('change', function () {
          ptFilters[pair[1]] = this.value || '';
          // Keep the range the right way round rather than silently returning
          // nothing when From is later than To.
          if (ptFilters.from && ptFilters.to && ptFilters.from > ptFilters.to) {
            var swap = ptFilters.from; ptFilters.from = ptFilters.to; ptFilters.to = swap;
            var f = document.getElementById('ptFrom'), t = document.getElementById('ptTo');
            if (f) f.value = ptFilters.from;
            if (t) t.value = ptFilters.to;
          }
          patientsPage = 1;
          updatePtRangeChrome();
          renderPatientsTable();
        });
      }
    });
    var clearBtn = document.getElementById('ptRangeClear');
    if (clearBtn && !clearBtn._wired) {
      clearBtn._wired = 1;
      clearBtn.addEventListener('click', function () {
        ptFilters.from = ptFilters.to = '';
        var f = document.getElementById('ptFrom'), t = document.getElementById('ptTo');
        if (f) f.value = '';
        if (t) t.value = '';
        patientsPage = 1;
        updatePtRangeChrome();
        renderPatientsTable();
      });
    }

    // Registration period: same behaviour as the visit range, own inputs.
    [['ptRegFrom', 'regFrom'], ['ptRegTo', 'regTo']].forEach(function (pair) {
      var el = document.getElementById(pair[0]);
      if (el && !el._wired) {
        el._wired = 1;
        el.addEventListener('change', function () {
          ptFilters[pair[1]] = this.value || '';
          if (ptFilters.regFrom && ptFilters.regTo && ptFilters.regFrom > ptFilters.regTo) {
            var swap = ptFilters.regFrom; ptFilters.regFrom = ptFilters.regTo; ptFilters.regTo = swap;
            var f2 = document.getElementById('ptRegFrom'), t2 = document.getElementById('ptRegTo');
            if (f2) f2.value = ptFilters.regFrom;
            if (t2) t2.value = ptFilters.regTo;
          }
          patientsPage = 1;
          updatePtRangeChrome();
          renderPatientsTable();
        });
      }
    });
    var regClearBtn = document.getElementById('ptRegClear');
    if (regClearBtn && !regClearBtn._wired) {
      regClearBtn._wired = 1;
      regClearBtn.addEventListener('click', function () {
        ptFilters.regFrom = ptFilters.regTo = '';
        var f2 = document.getElementById('ptRegFrom'), t2 = document.getElementById('ptRegTo');
        if (f2) f2.value = '';
        if (t2) t2.value = '';
        patientsPage = 1;
        updatePtRangeChrome();
        renderPatientsTable();
      });
    }
    updatePtRangeChrome();
  }

  // Amber while a period is active, so a filtered list never reads as the full
  // register. The Clear button is dead until there is something to clear.
  function updatePtRangeChrome() {
    var on = !!(ptFilters.from || ptFilters.to);
    var wrap = document.getElementById('ptRangeWrap');
    if (wrap) wrap.classList.toggle('pt-range-on', on);
    var btn = document.getElementById('ptRangeClear');
    if (btn) btn.disabled = !on;
    var regOn = !!(ptFilters.regFrom || ptFilters.regTo);
    var regWrap = document.getElementById('ptRegRangeWrap');
    if (regWrap) regWrap.classList.toggle('pt-range-on', regOn);
    var regBtn = document.getElementById('ptRegClear');
    if (regBtn) regBtn.disabled = !regOn;
  }

  function numberFromStat(value) {
    return Number(String(value || '0').replace(/,/g, '')) || 0;
  }

  function formatStat(value) {
    return numberFromStat(value).toLocaleString('en-US');
  }

  function percent(part, whole) {
    if (!whole) return '0%';
    return Math.round((part / whole) * 100) + '%';   /* whole percent, the same rounding as the dashboard */
  }

  function getPatientTotal(stats) {
    // Currently-registered cohort = everyone still on the NCD register:
    // active + lost-to-follow-up + dropped-out. Transferred-out and deceased are
    // formal exits and are shown on their own cards, not in the register total.
    return numberFromStat(stats.active) + numberFromStat(stats.lost) + numberFromStat(stats.inactive);
  }

  // ---- Diagnosis classification (client side) -------------------------------
  // The backend's dx filter matches one exact catalog word per key
  // ('Hypertension', 'Diabetes', 'Asthma', 'Heart failure'), so a register that
  // stores 'HTN', 'T2DM' or 'COPD' silently counts zero. Counting the loaded
  // register here with the same keywords the clinicians actually use keeps the
  // tab numbers truthful whatever spelling the source data holds.
  function dxMatchesText(text, key) {
    const t = String(text || '').toLowerCase();
    if (!t) return false;
    switch (key) {
      case 'htn':    return /hypertens|\bhtn\b|high blood pressure/.test(t);
      case 'dm':     return /diabet|\bt1dm\b|\bt2dm\b|\bdm\b/.test(t);
      case 'asthma': return /asthma|\bcopd\b|chronic obstructive/.test(t);
      case 'hf':     return /heart failure|cardiac failure|\bchf\b|\bhf\b/.test(t);
      default:       return true;
    }
  }

  // Count the loaded register for one diagnosis key. Mirrors getPatientTotal:
  // transferred-out and deceased are formal exits and are not on the register.
  function countLoadedByDx(key) {
    const all = LIVE_PATIENTS.all || PATIENTS.all;
    if (!all || !Array.isArray(all.rows) || !all.rows.length) return null;
    return all.rows.filter(function (r) {
      const care = String(r[11] || '').toLowerCase();
      if (care === 'transferred' || care === 'deceased') return false;
      return key === 'all' ? true : dxMatchesText(r[4], key);
    }).length;
  }

  // The tab number is the cohort's registered count from the backend
  // (cohort_counts, computed by the shared cohort rule - the same `total`
  // the cards show once that tab is opened, and the same number the facility
  // dashboard's tabs show). The word match over the loaded rows is only a
  // fallback for an older server that does not send cohort_counts: it missed
  // patients who are in a cohort by prescription or by a Medisoft diagnosis
  // code alone (380 vs 384 at Zaza).
  function patientTabCount(key) {
    const all = LIVE_PATIENTS.all;
    if (all && all.cohort_counts && all.cohort_counts[key] != null) return Number(all.cohort_counts[key]) || 0;
    const data = patientData(key);
    const backend = (data && data.stats) ? getPatientTotal(data.stats) : 0;
    const local = countLoadedByDx(key);
    if (local === null) return backend;
    return Math.max(backend, local);
  }

  // Rebuild the stats block from a set of loaded rows, so a locally filtered
  // diagnosis view still fills the cards above the table. missed_appt has no
  // client-side source and stays 0 (the card reads 0 rather than a wrong value).
  function statsFromRows(rows) {
    const s = { active: 0, inactive: 0, lost: 0, transferred: 0, deceased: 0,
                controlled: 0, uncontrolled: 0, under_confirmation: 0,
                recently_enrolled: 0, no_recent_reading: 0,
                missed_appt: 0, not_seen_6m: 0, high_risk: 0, total: rows.length };
    rows.forEach(function (r) {
      const care = String(r[11] || 'active').toLowerCase();
      const ctrl = String(r[10] || 'unknown').toLowerCase();
      if (care === 'transferred') { s.transferred++; return; }
      if (care === 'deceased') { s.deceased++; return; }
      if (care === 'lost_to_follow_up' || care === 'dropped_out') s.lost++;
      else s.active++;

      if (care !== 'lost_to_follow_up' && care !== 'dropped_out') {
        if (ctrl === 'controlled') s.controlled++;
        else if (ctrl === 'uncontrolled') s.uncontrolled++;
        else { s.under_confirmation++; if (ctrl === 'new') s.recently_enrolled++; else s.no_recent_reading++; }
        const multi = String(r[4] || '').split(',').filter(function (x) { return x.trim(); }).length >= 2;
        if (ctrl === 'uncontrolled' || multi) s.high_risk++;
      }
    });
    return s;
  }

  // Fallback view for one diagnosis, filtered out of the already-loaded
  // register. Used when the backend's dx filter returns nothing but the
  // register plainly contains patients with that diagnosis.
  async function buildLocalDxView(key) {
    try {
      if (!LIVE_PATIENTS.all) LIVE_PATIENTS.all = await fetchPatientsView('all');
    } catch (e) { return null; }
    const all = LIVE_PATIENTS.all;
    if (!all || !Array.isArray(all.rows) || !all.rows.length) return null;
    const rows = all.rows.filter(function (r) { return dxMatchesText(r[4], key); });
    if (!rows.length) return null;
    return {
      rows: rows,
      title: (PATIENTS[key] && PATIENTS[key].title) || 'Patients',
      summary: 'Showing ' + rows.length + ' patients',
      stats: statsFromRows(rows),
      localFallback: true,
    };
  }

  function refreshPatientTabCounts() {
    document.querySelectorAll('#page-patients .disease-tab').forEach(tab => {
      const key = tab.getAttribute('data-dx');
      const countEl = tab.querySelector('.count');
      if (countEl) countEl.textContent = formatStat(patientTabCount(key));
    });
  }

  var PT_PER_PAGE = 8;
  var PT_LIST_CAP = 1000;   // keep in sync with the LIMIT in api/patients.php list query
  var patientsPage = 1;
  var activePatientsKey = 'all';

  function renderPatientsByDx(key) {
    activePatientsKey = key || 'all';
    patientsPage = 1;
    resetMetricPreview();
    // Reset search when switching diagnosis tabs
    searchRows = null; ptFilters.q = '';
    var searchBox = document.getElementById('ptSearch'); if (searchBox) searchBox.value = '';

    const data = patientData(activePatientsKey);
    const active = numberFromStat(data.stats.active);
    const inactive = numberFromStat(data.stats.inactive);   /* always 0 since 2026-09-30: "dropped out" is lost to follow-up */
    const lost = numberFromStat(data.stats.lost) + inactive;
    const controlled = numberFromStat(data.stats.controlled);
    const uncontrolled = numberFromStat(data.stats.uncontrolled);
    const total = numberFromStat(data.stats.total) || (active + lost + numberFromStat(data.stats.transferred) + numberFromStat(data.stats.deceased));

    document.getElementById('patientsPanelTitle').textContent = data.title;
    const headerSummary = document.getElementById('patientsHeaderSummary');
    if (headerSummary && activePatientsKey === 'all') headerSummary.textContent = `${formatStat(total)} registered patients · categorized by diagnosis`;

    document.getElementById('ps-active').textContent = formatStat(active);
    var elNoRead = document.getElementById('ps-noreading');
    if (elNoRead) elNoRead.textContent = formatStat(data.stats.no_recent_reading);
    document.getElementById('ps-controlled').textContent = formatStat(controlled);
    document.getElementById('ps-uncontrolled').textContent = formatStat(uncontrolled);
    document.getElementById('ps-lost').textContent = formatStat(lost);
    document.getElementById('ps-transferred').textContent = formatStat(data.stats.transferred);
    document.getElementById('ps-deceased').textContent = formatStat(data.stats.deceased);
    var elConfirm = document.getElementById('ps-confirm');
    var elMissed = document.getElementById('ps-missed');
    var elHigh = document.getElementById('ps-highrisk');
    if (elConfirm) elConfirm.textContent = formatStat(data.stats.recently_enrolled);
    if (elMissed) elMissed.textContent = formatStat(data.stats.missed_appt);
    if (elHigh) elHigh.textContent = formatStat(data.stats.high_risk);

    const activeDelta = document.getElementById('ps-active-delta');
    const controlledDelta = document.getElementById('ps-controlled-delta');
    const uncontrolledDelta = document.getElementById('ps-uncontrolled-delta');
    if (activeDelta) activeDelta.textContent = `${percent(active, total)} of registered · seen in the last 12 months`;
    // Early warning under the LTFU card: under care, but 6-12 months since the last contact.
    const lostDelta = document.getElementById('ps-lost-delta');
    const stale = numberFromStat(data.stats.not_seen_6m);
    if (lostDelta) lostDelta.textContent = 'No contact in 12 months' + (stale ? ` · ${formatStat(stale)} not seen for 6+ months` : '');
    // Same denominator rule as the HTN facility dashboard: patients enrolled
    // less than 3 months ago are in care but not yet assessable for control,
    // so they stay out of the percentage (they sit in Under confirmation).
    const assessable = Math.max(0, active - numberFromStat(data.stats.recently_enrolled));
    if (controlledDelta) controlledDelta.textContent = `${percent(controlled, assessable)} of under care, 3+ mo enrolled`;
    if (uncontrolledDelta) uncontrolledDelta.textContent = `${percent(uncontrolled, assessable)} of under care, 3+ mo enrolled`;

    wirePatientFilters();
    populateFacilityFilter(data.rows || []);
    renderPatientsTable();
  }

  // Paginated table render (10 per page).
  function renderPatientsTable() {
    const data = patientData(activePatientsKey);
    const source = metricPreviewRows !== null ? metricPreviewRows : (searchRows !== null ? searchRows : (data.rows || []));
    const rows = applyPatientFilters(source);
    const total = rows.length;
    const pages = Math.max(1, Math.ceil(total / PT_PER_PAGE));
    if (patientsPage > pages) patientsPage = pages;
    if (patientsPage < 1) patientsPage = 1;
    const start = (patientsPage - 1) * PT_PER_PAGE;
    const pageRows = rows.slice(start, start + PT_PER_PAGE);

    const body = document.getElementById('patientsBody');
    if (body) {
      body.innerHTML = total
        ? pageRows.map(patientRowHTML).join('')
        : '<tr><td colspan="9" style="padding:20px;text-align:center;color:var(--muted);"><div class="table-empty">' + (typeof H360Icons !== 'undefined' ? H360Icons.svg('users', {size: 28}) : '') + '<div>No patients found.</div></div></td></tr>';
    }
    const summary = document.getElementById('patientsSummary');
    if (summary) {
      // The backend returns at most PT_LIST_CAP rows per view; if we hit the cap,
      // tell the user some patients are not loaded so counts aren't misread.
      var capped = (source.length >= PT_LIST_CAP);
      summary.textContent = total
        ? 'Showing ' + (start + 1) + '–' + (start + pageRows.length) + ' of ' + formatStat(total) +
          (capped ? '+ patients (first ' + formatStat(PT_LIST_CAP) + ' loaded — refine search or filters to narrow)' : ' patients')
        : 'No patients found.';
      if (metricPreviewRows !== null) {
        summary.textContent += ' \u00b7 Metric: ' + metricPreviewLabel;
      }
      // Say the period out loud so a filtered count is never mistaken for the
      // whole register.
      if (ptFilters.from || ptFilters.to) {
        summary.textContent += ' \u00b7 Last visit ' +
          (ptFilters.from && ptFilters.to ? ptFilters.from + ' to ' + ptFilters.to
            : (ptFilters.from ? 'from ' + ptFilters.from : 'up to ' + ptFilters.to));
      }
      if (ptFilters.regFrom || ptFilters.regTo) {
        summary.textContent += ' \u00b7 Registered ' +
          (ptFilters.regFrom && ptFilters.regTo ? ptFilters.regFrom + ' to ' + ptFilters.regTo
            : (ptFilters.regFrom ? 'from ' + ptFilters.regFrom : 'up to ' + ptFilters.regTo));
      }
    }
    renderPatientsPager(pages);
    wirePatientRows();
  }

  function renderPatientsPager(pages) {
    const pager = document.getElementById('patientsPager');
    if (!pager) return;
    if (pages <= 1) { pager.innerHTML = ''; return; }
    const win = 5;
    let from = Math.max(1, patientsPage - Math.floor(win / 2));
    let to = Math.min(pages, from + win - 1);
    from = Math.max(1, Math.min(from, to - win + 1));
    let html = '<button data-pt-page="prev"' + (patientsPage === 1 ? ' disabled' : '') + '>‹</button>';
    for (let p = from; p <= to; p++) {
      html += '<button data-pt-page="' + p + '"' + (p === patientsPage ? ' class="active"' : '') + '>' + p + '</button>';
    }
    html += '<button data-pt-page="next"' + (patientsPage === pages ? ' disabled' : '') + '>›</button>';
    pager.innerHTML = html;
    pager.querySelectorAll('button[data-pt-page]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const v = btn.getAttribute('data-pt-page');
        if (v === 'prev') patientsPage -= 1;
        else if (v === 'next') patientsPage += 1;
        else patientsPage = parseInt(v, 10);
        renderPatientsTable();
      });
    });
  }

  // Identify the patient for actions that outlive the row click.
  function rememberPatientRow(tr) {
    window.lastPatientRow = tr;
    window.lastPatientCode = tr.getAttribute('data-patient-code')
      || (String(tr.querySelector('.id')?.textContent || '').match(/\b(?:MS-)?\d+\b/i) || [null])[0];
    window.lastPatientName = tr.querySelector('.name')?.textContent || 'Patient';
  }

  function wirePatientRows() {
    document.querySelectorAll('#patientsBody tr').forEach(tr => {
      const dxBtn = tr.querySelector('.pt-edit-dx-btn');
      if (dxBtn) {
        dxBtn.addEventListener('click', function (e) {
          e.stopPropagation();
          openConditionEditModal(tr);
        });
      }
      // Recording a death is a register action, not a clinical one — you would
      // not open a visit for a patient who has died. It used to live in the
      // patient profile modal; that modal is gone, so it sits on the row beside
      // the other record-level action. Already-deceased rows do not render it.
      const decBtn = tr.querySelector('.pt-deceased-btn');
      if (decBtn) {
        decBtn.addEventListener('click', function (e) {
          e.stopPropagation();
          rememberPatientRow(tr);
          if (typeof window.openDeceasedModal === 'function') window.openDeceasedModal();
        });
      }
      tr.addEventListener('click', e => {
        if (e.target.closest('input') || e.target.closest('button')) return;
        // Clicking a patient goes straight into the visit. The profile modal that
        // used to sit in between showed hardcoded sample content — fixed
        // diagnoses, a fixed treatment list and fixed lab results — not this
        // patient's record, and its only real action was "Open Care" anyway.
        //
        // openCareModal() reads these globals for work that outlives the modal:
        // the encounter-close handler repaints this row's badge from
        // lastPatientRow, and the out-of-visit actions identify the patient from
        // lastPatientCode/Name. The old modal set them, so set them here.
        rememberPatientRow(tr);
        if (typeof openCareModal === 'function') openCareModal(tr);
        else if (typeof openPatientModal === 'function') openPatientModal(tr);
      });
    });
  }

  // Load a diagnosis view from the backend (or fall back to demo), then render.
  // force=true bypasses both the client view cache and the server micro-cache.
  async function loadPatients(key, force) {
    key = key || 'all';
    if (typeof backendEnabled === 'function' && backendEnabled()) {
      const body = document.getElementById('patientsBody');
      if (body) body.innerHTML = `<tr><td colspan="9" style="padding:22px; text-align:center; color:var(--muted);">Loading patients…</td></tr>`;
      try {
        LIVE_PATIENTS[key] = await fetchPatientsView(key, { force: !!force });
        // The backend matches one exact catalog word per diagnosis key, so a
        // register stored as 'HTN' or 'T2DM' comes back empty. When that
        // happens, filter the loaded register locally instead of showing the
        // user an empty table for a diagnosis that clearly has patients.
        const view = LIVE_PATIENTS[key];
        if (key !== 'all' && (!view || !Array.isArray(view.rows) || !view.rows.length)) {
          const local = await buildLocalDxView(key);
          if (local) LIVE_PATIENTS[key] = local;
        }
      } catch (err) {
        if (body) body.innerHTML = `<tr><td colspan="9" style="padding:22px; text-align:center; color:#dc2626;">Could not load patients. ${String(err && err.message || err)}</td></tr>`;
        return;
      }
    }
    renderPatientsByDx(key);
    refreshPatientTabCounts();
  }

  // Diagnosis tab clicks (within Patients page)
  document.querySelectorAll('#page-patients .disease-tab').forEach(el => {
    if (!el.dataset.exportHintBound) {
      el.dataset.exportHintBound = '1';
      el.title = 'Double-click to export this diagnosis list to Excel';
      el.addEventListener('dblclick', (evt) => {
        evt.preventDefault();
        const dxKey = el.getAttribute('data-dx') || 'all';
        triggerPatientsExport(dxKey, 'all');
      });
    }
    el.addEventListener('click', () => {
      document.querySelectorAll('#page-patients .disease-tab').forEach(t => t.classList.remove('active'));
      el.classList.add('active');
      loadPatients(el.getAttribute('data-dx'));
    });
  });

  // Populate every tab's count from the already-loaded register: one 'all'
  // fetch (shared with loadPatients through the api.js view cache) and the
  // per-diagnosis counts are derived locally with countLoadedByDx(). The old
  // version fired a list+summary pair for every tab at startup — ten heavy
  // queries before the user had asked for anything.
  async function initPatientTabCounts() {
    if (typeof backendEnabled !== 'function' || !backendEnabled()) { refreshPatientTabCounts(); return; }
    try {
      if (!LIVE_PATIENTS.all) LIVE_PATIENTS.all = await fetchPatientsView('all');
    } catch (e) { /* keep demo counts */ }
    refreshPatientTabCounts();
  }

  window.initPatientsData = function () { loadPatients('all'); initPatientTabCounts(); };

  // Warm the register a few seconds after boot, while the user is still on the
  // Worklist: the two ~2.7s register queries run in the background, fill both
  // the server micro-cache and the client view cache, and the first click on
  // Patients then renders instantly instead of showing a 3-second load.
  // (2026-09-05) The prefetch used to fire on a fixed 4 s timer, which landed
  // while the boot-time worklist-summary query was still running - the two
  // heaviest queries in the app raced each other for the same database and
  // both got slower. Now it waits until no worklist-summary request is in
  // flight (IN_FLIGHT_GETS is api.js's coalescing map), with a 20 s ceiling
  // so a hung request cannot postpone it forever.
  (function schedulePrefetch(startedAt) {
    if (window.__patientsInited) return;
    if (typeof backendEnabled === 'function' && !backendEnabled()) return;
    var busy = false;
    try {
      var keys = Object.keys(window.IN_FLIGHT_GETS || {});
      for (var i = 0; i < keys.length; i++) { if (keys[i].indexOf('worklist-summary') !== -1) { busy = true; break; } }
    } catch (e) { busy = false; }
    var elapsed = Date.now() - startedAt;
    if (busy && elapsed < 20000) { setTimeout(function () { schedulePrefetch(startedAt); }, 500); return; }
    if (elapsed < 1500) { setTimeout(function () { schedulePrefetch(startedAt); }, 1500 - elapsed); return; }
    window.__patientsInited = true;
    try { window.initPatientsData(); }
    catch (e) { window.__patientsInited = false; }
  })(Date.now());

  wirePatientsExportUi();

  // Lazy start: the Patients data is fetched when the page is first opened
  // (navigation.js calls initPatientsData), not at app boot — the app lands on
  // the Worklist, and loading the register behind it slowed everything down.
  if (typeof backendEnabled !== 'function' || !backendEnabled()) {
    refreshPatientTabCounts();
  }
