/* =============================================================================
   care-history.js - the "Historic" tab of the care modal (2026-09-29)
   -----------------------------------------------------------------------------
   Every past visit of the patient, newest first: vitals, complaints,
   diagnoses, lab exams + results, medicines, acts / consultations, consumables,
   other billed items (every Medisoft service), transfers
   and the appointment booked. Read-only, never locked.
   Data: api/patient-history.php?patient_id=N
   ========================================================================== */
(function () {
  'use strict';
  function esc(s) {
    return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;')
      .replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }
  function niceDate(iso) {
    var p = String(iso).split('-');
    var d = new Date(Number(p[0]), Number(p[1]) - 1, Number(p[2]));
    return isNaN(d.getTime()) ? iso : d.toLocaleDateString('en-GB', { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' });
  }
  function num(v) { return v === null || v === undefined || v === '' ? null : Number(v); }
  function trimNum(v) { var n = num(v); return n === null ? '' : String(Math.round(n * 10) / 10); }
  function flagCss(f) {
    f = String(f || '').toLowerCase();
    if (f === 'critical') return 'color:#b91c1c;background:#fef2f2;border-color:#fecaca';
    if (f === 'high' || f === 'low' || f === 'abnormal') return 'color:#b45309;background:#fffbeb;border-color:#fde68a';
    return 'color:#047857;background:#ecfdf5;border-color:#a7f3d0';
  }
  var chip = function (txt, css) {
    return '<span style="display:inline-block;margin:2px 4px 2px 0;padding:2px 8px;border:1px solid #e2e8f0;border-radius:999px;font-size:12px;' + (css || 'color:#334155;background:#f8fafc;') + '">' + txt + '</span>';
  };
  function section(title, body) {
    return '<div style="display:flex;gap:10px;padding:6px 0;border-top:1px dashed #eef2f7;">' +
      '<div style="flex:0 0 118px;font-size:11px;font-weight:700;letter-spacing:.4px;text-transform:uppercase;color:#64748b;padding-top:3px;">' + title + '</div>' +
      '<div style="flex:1;font-size:13px;color:#0f172a;">' + body + '</div></div>';
  }

  function visitHtml(v) {
    var out = [];
    (v.vitals || []).forEach(function (x) {
      var bits = [];
      if (x.systolic_bp) {
        var high = Number(x.systolic_bp) >= 140 || Number(x.diastolic_bp) >= 90;
        bits.push(chip('BP <b>' + esc(x.systolic_bp) + '/' + esc(x.diastolic_bp || '–') + '</b>', high ? 'color:#b91c1c;background:#fef2f2;border-color:#fecaca;' : ''));
      }
      if (x.pulse) bits.push(chip('Pulse ' + esc(x.pulse)));
      if (x.glucose) bits.push(chip(esc(x.glucose_type || 'BS') + ' ' + esc(trimNum(x.glucose)) + ' mg/dL', Number(x.glucose) >= 200 ? 'color:#b91c1c;background:#fef2f2;border-color:#fecaca;' : ''));
      if (x.weight_kg) bits.push(chip(esc(trimNum(x.weight_kg)) + ' kg' + (x.bmi ? ' · BMI ' + esc(trimNum(x.bmi)) : '')));
      if (x.temperature_c) bits.push(chip(esc(trimNum(x.temperature_c)) + ' °C'));
      if (bits.length) out.push(section('Vitals' + (x.t && x.t !== '00:00' && x.t !== '12:00' ? ' ' + esc(x.t) : ''), bits.join('')));
    });
    if ((v.complaints || []).length) {
      out.push(section('Complaints', v.complaints.map(function (c) {
        return chip(esc(c.complaint) + (c.severity && c.severity !== 'Not specified' ? ' · ' + esc(c.severity) : ''), c.role === 'red_flag' ? 'color:#b91c1c;background:#fef2f2;border-color:#fecaca;' : '');
      }).join('')));
    }
    if ((v.diagnoses || []).length) {
      out.push(section('Diagnosis', v.diagnoses.map(function (d) {
        return chip(esc(d.diagnosis_title) + (Number(d.is_chronic) ? ' · chronic' : ''), 'color:#1e3a8a;background:#eff6ff;border-color:#bfdbfe;');
      }).join('')));
    }
    if ((v.labs || []).length) {
      out.push(section('Lab tests', v.labs.map(function (l) {
        var has = l.result_value !== null && l.result_value !== undefined && l.result_value !== '';
        return chip(esc(l.test) + ': ' + (has ? '<b>' + esc(l.result_value) + (l.unit ? ' ' + esc(l.unit) : '') + '</b>' : '<i style="color:#94a3b8">waiting</i>'), has ? flagCss(l.result_flag) + ';' : '');
      }).join('')));
    }
    if ((v.medications || []).length) {
      out.push(section('Medication', v.medications.map(function (m) {
        var extra = [m.dose, m.instructions, m.duration_days ? m.duration_days + ' days' : '', m.quantity ? Math.round(Number(m.quantity)) + ' units' : ''].filter(Boolean).join(' · ');
        return chip('<b>' + esc(m.drug_name) + '</b>' + (extra ? ' · ' + esc(extra) : '') +
          (m.status === 'dispensed' ? ' · <span style="color:#047857">dispensed</span>' : (m.status ? ' · ' + esc(String(m.status).replace(/_/g, ' ')) : '')) +
          (m.service ? ' <span style="color:#94a3b8">(' + esc(m.service) + ')</span>' : ''), 'color:#065f46;background:#f0fdf4;border-color:#bbf7d0;');
      }).join('')));
    }
    function billed(list, css) {
      return list.map(function (a) {
        var q = Number(a.quantity || 0);
        return chip(esc(a.name || a.act || 'Item') + (q > 1 ? ' × ' + Math.round(q) : '') +
          (a.total ? ' · ' + Number(a.total).toLocaleString() + ' RWF' : '') +
          (a.service ? ' <span style="color:#94a3b8">(' + esc(a.service) + ')</span>' : ''), css);
      }).join('');
    }
    if ((v.acts || []).length) out.push(section('Acts & consult.', billed(v.acts, 'color:#5b21b6;background:#f5f3ff;border-color:#ddd6fe;')));
    if ((v.consumables || []).length) out.push(section('Consumables', billed(v.consumables, 'color:#0e7490;background:#ecfeff;border-color:#a5f3fc;')));
    if ((v.other_items || []).length) out.push(section('Other items', billed(v.other_items, '')));
    if (v.billed_other_than_medicines) {
      out.push(section('Billed', '<span style="font-size:12px;color:#475569;">' + Number(v.billed_other_than_medicines).toLocaleString() + ' RWF for acts, consultations, consumables and other items</span>'));
    }
    if ((v.transfers || []).length) {
      out.push(section('Transfer', v.transfers.map(function (t) {
        return chip('To ' + esc(t.destination || '—') + (t.reason ? ' · ' + esc(t.reason) : '') + (t.status ? ' · ' + esc(t.status) : ''), 'color:#9a3412;background:#fff7ed;border-color:#fed7aa;');
      }).join('')));
    }
    if ((v.next_appointment || []).length) {
      out.push(section('Next visit', v.next_appointment.map(function (a) { return chip(esc(niceDate(a.appointment_date)) + ' · ' + esc(a.status)); }).join('')));
    }
    var e = v.encounter || {};
    var notes = [e.clinician_note, e.counselling_note].filter(function (s) { return s && String(s).trim(); });
    if (notes.length) out.push(section('Notes', notes.map(esc).join('<br>')));
    if (!out.length) out.push('<div style="font-size:13px;color:#94a3b8;padding:6px 0;">Visit recorded, no details.</div>');

    var badge = e.status === 'closed'
      ? '<span style="font-size:11px;font-weight:700;color:#047857;background:#ecfdf5;border:1px solid #a7f3d0;padding:2px 8px;border-radius:999px;">Visit closed</span>'
      : '';
    var ctl = e.control_status === 'controlled' ? chip('Controlled', 'color:#047857;background:#ecfdf5;border-color:#a7f3d0;')
            : e.control_status === 'uncontrolled' ? chip('Uncontrolled', 'color:#b91c1c;background:#fef2f2;border-color:#fecaca;') : '';
    var svc = (v.services || []).length ? '<span style="font-size:12px;color:#64748b;">' + v.services.map(esc).join(' + ') + '</span>' : '';
    return '<div class="history-visit" style="border:1px solid #e2e8f0;border-radius:12px;padding:10px 14px;margin-bottom:12px;background:#fff;">' +
      '<div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;"><b style="font-size:14px;color:#0f172a;">' + esc(niceDate(v.date)) + '</b>' + svc + ctl + '<span style="flex:1"></span>' + badge + '</div>' +
      out.join('') + '</div>';
  }

  var loadedFor = null;
  function load(force) {
    var body = document.getElementById('careHistoryBody');
    var sub = document.getElementById('careHistorySub');
    var p = window.currentCarePatient || {};
    if (!body) return;
    if (!p.id) { body.innerHTML = '<div style="padding:24px;color:#64748b;text-align:center;">Open a patient first.</div>'; return; }
    if (!force && loadedFor === p.id) return;
    loadedFor = p.id;
    body.innerHTML = '<div style="padding:24px;color:#64748b;text-align:center;">Loading history…</div>';
    fetch('api/patient-history.php?patient_id=' + encodeURIComponent(p.id), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if ((window.currentCarePatient || {}).id !== p.id) return;   // another patient opened meanwhile
        var visits = (j && j.ok && Array.isArray(j.data)) ? j.data : [];
        if (sub) sub.textContent = visits.length ? (visits.length + ' visit' + (visits.length > 1 ? 's' : '') + ' · newest first') : '';
        body.innerHTML = visits.length ? visits.map(visitHtml).join('')
          : '<div style="padding:24px;color:#64748b;text-align:center;">No earlier visit recorded for this patient.</div>';
      })
      .catch(function () {
        loadedFor = null;
        body.innerHTML = '<div style="padding:24px;color:#b91c1c;text-align:center;">Could not load the history. Open the tab again in a moment.</div>';
      });
  }
  window.loadCareHistory = load;

  document.addEventListener('DOMContentLoaded', function () {
    var tab = document.querySelector('.care-tab[data-pane="c-history"]');
    if (tab) tab.addEventListener('click', function () { load(true); });
    var btn = document.getElementById('careHistoryRefresh');
    if (btn) btn.addEventListener('click', function () { load(true); });
  });
})();
