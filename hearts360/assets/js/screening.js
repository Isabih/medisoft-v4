/* =============================================================================
   screening.js — NCD Screening sub-module (self-contained modal)
   -----------------------------------------------------------------------------
   Opportunistic NCD screening (WHO HEARTS) callable from ANY module — OPD,
   patients page, worklist — with one button or one JS call:

     • Markup:  <button data-action="open-screening-modal">NCD Screening</button>
                (inside #patientModal it inherits that patient; anywhere else it
                 opens with a built-in patient search. Optional data-patient-code /
                 data-patient-name / data-patient-sex / data-source attributes.)
     • JS API:  ScreeningModal.open({ patientCode, patientName, sex,
                                      encounterId, source, onComplete })

   The form mirrors the MOH DHIS2 "NCD tracker" screening stage (program
   L4DxA2Y3mqQ): same measurements, same auto-computed statuses (BMI / BP /
   blood sugar / WC / SpO2), same conditional Known-New case + on-medication
   fields, same recommendation texts — so records can later sync 1:1 to the
   national tracker. Statuses are re-computed server-side in api/screenings.php;
   the client-side ones are instant feedback only.

   Persists via POST api/screenings.php → screening_sessions + screenings rows;
   raised BP/BS auto-books a bp_confirmation / bs_confirmation appointment.

   Self-contained: injects its own DOM + scoped styles; no index.html markup.
   DEPENDS only on api.js (postBackend / getBackend) — all UI is created here.
   ============================================================================= */
(function () {
  'use strict';

  var STATE = { open: false, opts: {}, saving: false };

  /* ------------------------------------------------------------------ rules
     Mirror of api/screenings.php — verified 1:1 against the MOH DHIS2 tracker's
     own program rules (fetched from /api/programRules, program L4DxA2Y3mqQ):
       BP:  Emergency ≥180 sys (or >110 dia)*; Hypertension 140–179 sys or 90–109 dia;
            Pre Hypertension 130–139 sys; Hypotension <90 sys (or <60 dia)*;
            Normal otherwise (e.g. 128/82 → Normal, matching the tracker).
       BS:  fasting 70–100 Normal / 101–125 Pre / ≥126 Diabetes;
            random 70–140 Normal / 141–199 Pre / ≥200 Diabetes; <70 Hypo; ≥400 Emergency.
       SpO2: ≥95 Normal / <95 High risk.
     (* the tracker's own dia clauses are buggy typos — sensible dia cutoffs kept.) */
  function bpStatus(sys, dia) {
    if (sys == null || dia == null) return null;
    if (sys >= 180 || dia > 110) return 'Emergency Hypertension';
    if (sys >= 140 || dia >= 90) return 'Hypertension';
    if (sys < 90 || dia < 60)   return 'Hypotension';
    if (sys >= 130)             return 'Pre Hypertension';
    return 'Normal';
  }
  function bsStatus(bs, method) {
    if (bs == null) return null;
    if (bs >= 400) return 'Emergency Hyperglycemia';
    if (bs < 70)  return 'HypoGlycemia';
    if (method === 'fasting') { if (bs >= 126) return 'Diabetes'; if (bs > 100) return 'Pre-diabetes'; }
    else                      { if (bs >= 200) return 'Diabetes'; if (bs > 140) return 'Pre-diabetes'; }
    return 'Normal';
  }
  function bmiStatus(bmi) {
    // MOH tracker bands: 30–39.9 Obesity, >=40 Severe obesity.
    if (bmi == null) return null;
    if (bmi < 18.5) return 'Underweight';
    if (bmi < 25) return 'Normal';
    if (bmi < 30) return 'Overweight';
    if (bmi < 40) return 'Obesity';
    return 'Severe obesity';
  }
  function wcStatus(wc, sex) {
    // MOH tracker: Normal M<=94 / F<=80; Abnormal M>=102 / F>=88; blank between.
    if (wc == null || !sex) return null;
    var f = /female/i.test(sex);
    if (wc >= (f ? 88 : 102)) return 'Abnormal';
    if (wc <= (f ? 80 : 94)) return 'Normal';
    return null; // borderline band — tracker shows no status
  }
  function spo2Status(o2) {
    if (o2 == null) return null;
    return o2 < 95 ? 'High risk' : 'Normal';
  }
  function recommendation(st) {
    if (!st) return null;
    if (/emergency/i.test(st)) return 'Immediate reference to the health facility';
    if (['Hypertension', 'Diabetes', 'HypoGlycemia', 'Hypotension'].indexOf(st) >= 0)
      return 'Enroll in NCD Clinic or Transfer to HC';
    if (st === 'Pre Hypertension' || st === 'Pre-diabetes') return 'Counselling and Screening every year';
    return 'Screening every year';
  }
  function chipTone(st) {
    if (!st) return '';
    if (/emergency|critical/i.test(st)) return 'scr-crit';
    if (/hypertension|diabetes|abnormal|obesity|underweight|hypoglycemia|hypotension|high risk/i.test(st) && !/pre/i.test(st)) return 'scr-bad';
    if (/pre|refer/i.test(st)) return 'scr-warn';
    return 'scr-good';
  }
  function num(e) { var v = parseFloat(e.value); return isNaN(v) ? null : v; }
  function el(id) { return document.getElementById(id); }
  // Normalizes whatever "sex" value an entry point hands us into 'Male' /
  // 'Female' / null. Callers that inherit an existing chart (the "Screen
  // again" button, #patientModal context) can hand this raw Medisoft data —
  // sex is stored there as a numeric code (1=Male, 2=Female) — instead of
  // text, and everything downstream (the header, the WHO waist-circumference
  // thresholds, the age-eligibility check) expects text. Left unnormalized
  // this silently showed "· 2" in the title bar AND applied the wrong-sex
  // waist threshold, rather than just failing loudly.
  function normalizeSex(v) {
    var s = String(v == null ? '' : v).trim();
    if (/^(1|m|male)$/i.test(s)) return 'Male';
    if (/^(2|f|female)$/i.test(s)) return 'Female';
    return null;
  }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c];
    });
  }
  function ageOf(dob) {
    if (!dob) return '?';
    var d = new Date(dob);
    return isNaN(d) ? '?' : Math.floor((Date.now() - d.getTime()) / 3.15576e10);
  }
  function initialsOf(name) {
    return String(name || '').split(/\s+/).filter(Boolean).slice(0, 2)
      .map(function (w) { return w[0].toUpperCase(); }).join('') || '👤';
  }

  /* ------------------------------------------------------------- css (compact)
     Dense 4-column layout tuned to fit a laptop viewport WITHOUT scrolling. */
  var CSS = '' +
    /* shell */
    '#scrOverlay .modal{max-width:880px;width:min(880px,96vw);display:flex;flex-direction:column;max-height:94vh;padding:0;overflow:hidden;}' +
    '#scrOverlay .scr-head{display:flex;align-items:center;gap:10px;padding:10px 16px;background:linear-gradient(120deg,#1e3a8a,#2563eb);color:#fff;}' +
    '#scrOverlay .scr-ava{width:36px;height:36px;border-radius:10px;background:rgba(255,255,255,.16);display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:700;letter-spacing:.5px;flex:none;}' +
    '#scrOverlay .scr-head-txt{flex:1;min-width:0;display:flex;align-items:baseline;gap:8px;flex-wrap:wrap;}' +
    '#scrOverlay .scr-head-txt b{font-size:15px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}' +
    '#scrOverlay .scr-head-txt span{font-size:11.5px;opacity:.85;}' +
    '#scrOverlay select.scr-src{font-size:10px;font-weight:700;letter-spacing:.6px;background:rgba(255,255,255,.18);color:#fff;border:0;padding:3px 9px;border-radius:999px;flex:none;cursor:pointer;appearance:auto;}' +
    '#scrOverlay select.scr-src option{color:#0f172a;font-weight:600;letter-spacing:0;}' +
    '#scrOverlay .scr-x{border:0;background:rgba(255,255,255,.14);color:#fff;width:28px;height:28px;border-radius:8px;font-size:14px;cursor:pointer;flex:none;}' +
    '#scrOverlay .scr-x:hover{background:rgba(255,255,255,.28);}' +
    '#scrOverlay .scr-body{overflow-y:auto;padding:10px 16px 2px;background:#f8fafc;flex:1;}' +
    /* cards */
    '#scrOverlay .scr-card{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:9px 13px;margin-bottom:8px;}' +
    '#scrOverlay .scr-card h4{display:flex;align-items:center;gap:6px;margin:0 0 7px;font-size:10.5px;font-weight:700;letter-spacing:.7px;text-transform:uppercase;color:#64748b;}' +
    '#scrOverlay .scr-card h4 .scr-ico{width:20px;height:20px;border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:11px;background:#eff6ff;}' +
    '#scrOverlay .scr-grid4{display:grid;grid-template-columns:repeat(4,1fr);gap:6px 12px;align-items:start;}' +
    '#scrOverlay .scr-grid2{display:grid;grid-template-columns:1fr 1fr;gap:6px 12px;align-items:start;}' +
    '@media (max-width:720px){#scrOverlay .scr-grid4{grid-template-columns:1fr 1fr;}}' +
    '@media (max-width:480px){#scrOverlay .scr-grid4,#scrOverlay .scr-grid2{grid-template-columns:1fr;}}' +
    /* fields */
    '#scrOverlay .scr-field label{display:block;font-size:11px;font-weight:600;color:#475569;margin-bottom:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}' +
    '#scrOverlay .scr-inwrap{position:relative;}' +
    '#scrOverlay .scr-field input[type=number],#scrOverlay .scr-field input[type=text],#scrOverlay .scr-field input[type=date]{width:100%;padding:7px 34px 7px 9px;border:1.5px solid #cbd5e1;border-radius:8px;font-size:13px;background:#fff;transition:border-color .12s, box-shadow .12s;}' +
    '#scrOverlay .scr-link{margin-left:auto;border:0;background:transparent;color:#1d4ed8;font-size:11.5px;font-weight:700;cursor:pointer;text-transform:none;letter-spacing:0;}' +
    '#scrOverlay .scr-link:hover{text-decoration:underline;}' +
    '#scrOverlay .scr-field select{width:100%;padding:7px 9px;border:1.5px solid #cbd5e1;border-radius:8px;font-size:13px;background:#fff;}' +
    '#scrOverlay .scr-field select:focus{outline:none;border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.13);}' +
    '#scrOverlay .scr-field input:focus{outline:none;border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.13);}' +
    '#scrOverlay input[type=number]::-webkit-outer-spin-button,#scrOverlay input[type=number]::-webkit-inner-spin-button{-webkit-appearance:none;margin:0;}' +
    '#scrOverlay input[type=number]{-moz-appearance:textfield;}' +
    '#scrOverlay .scr-unit{position:absolute;right:9px;top:50%;transform:translateY(-50%);font-size:10px;font-weight:600;color:#94a3b8;pointer-events:none;}' +
    /* segmented control */
    '#scrOverlay .scr-seg{display:flex;background:#f1f5f9;border:1px solid #e2e8f0;border-radius:8px;padding:2px;gap:2px;}' +
    '#scrOverlay .scr-seg button{flex:1;border:0;background:transparent;padding:6px 5px;border-radius:6px;font-size:11.5px;font-weight:600;color:#64748b;cursor:pointer;white-space:nowrap;transition:all .12s;}' +
    '#scrOverlay .scr-seg button.on{background:#fff;color:#1d4ed8;box-shadow:0 1px 3px rgba(15,23,42,.16);}' +
    /* BMI tile */
    '#scrOverlay .scr-tile{display:flex;align-items:center;justify-content:space-between;gap:8px;background:#f8fafc;border:1.5px dashed #cbd5e1;border-radius:8px;padding:4px 10px;min-height:33px;}' +
    '#scrOverlay .scr-tile b{font-size:14px;color:#0f172a;}' +
    '#scrOverlay .scr-tile small{font-size:10px;color:#94a3b8;font-weight:600;letter-spacing:.3px;}' +
    /* chips */
    '#scrOverlay .scr-chip{display:inline-block;padding:2px 8px;border-radius:999px;font-size:10.5px;font-weight:700;background:#f1f5f9;color:#475569;}' +
    '#scrOverlay .scr-chip.scr-good{background:#dcfce7;color:#166534;}' +
    '#scrOverlay .scr-chip.scr-warn{background:#fef3c7;color:#92400e;}' +
    '#scrOverlay .scr-chip.scr-bad{background:#fee2e2;color:#991b1b;}' +
    '#scrOverlay .scr-chip.scr-crit{background:#991b1b;color:#fff;}' +
    '#scrOverlay .scr-fchip{margin-top:4px;display:none;}' +
    /* alert panels (conditional, DHIS2-parity fields) */
    '#scrOverlay .scr-alert{display:none;margin-top:8px;border:1px solid #fecaca;background:#fef2f2;border-radius:10px;padding:8px 10px;}' +
    '#scrOverlay .scr-alert.on{display:block;}' +
    '#scrOverlay .scr-alert p{margin:0 0 6px;font-size:11.5px;font-weight:700;color:#991b1b;display:flex;align-items:center;gap:5px;}' +
    /* sub-question panels (revealed by Yes-gates — neutral slate tint) */
    '#scrOverlay .scr-sub{display:none;margin-top:8px;border:1px solid #dbeafe;background:#f0f7ff;border-radius:10px;padding:8px 10px;}' +
    '#scrOverlay .scr-sub.on{display:block;}' +
    '#scrOverlay .scr-sub p{margin:0 0 6px;font-size:11.5px;font-weight:700;color:#1d4ed8;display:flex;align-items:center;gap:5px;}' +
    '#scrOverlay .scr-grid3{display:grid;grid-template-columns:repeat(3,1fr);gap:6px 12px;align-items:start;}' +
    '@media (max-width:720px){#scrOverlay .scr-grid3{grid-template-columns:1fr;}}' +
    /* follow-up row */
    '#scrOverlay #scrFollowCard.off .scr-follow{opacity:.5;pointer-events:none;}' +
    '#scrOverlay #scrFollowCard.urgent{border-color:#fecaca;background:#fef2f2;}' +
    '#scrOverlay #scrFollowCard.urgent .scr-follow-lbl{color:#991b1b;}' +
    '#scrOverlay .scr-follow{display:flex;align-items:center;gap:12px;flex-wrap:wrap;font-size:12.5px;color:#334155;}' +
    '#scrOverlay .scr-follow .scr-follow-lbl{font-size:10.5px;font-weight:700;letter-spacing:.7px;text-transform:uppercase;color:#64748b;display:flex;align-items:center;gap:6px;}' +
    '#scrOverlay .scr-follow label{display:flex;align-items:center;gap:5px;font-weight:600;cursor:pointer;}' +
    '#scrOverlay .scr-follow input[type=date]{padding:4px 7px;border:1.5px solid #cbd5e1;border-radius:8px;font-size:12.5px;}' +
    '#scrOverlay .scr-follow input[type=checkbox]{width:15px;height:15px;accent-color:#2563eb;}' +
    '#scrOverlay #scrRefTo{display:none;flex:1;min-width:140px;padding:5px 9px;border:1.5px solid #cbd5e1;border-radius:8px;font-size:12.5px;}' +
    /* patient search — results flow BELOW the input (absolute positioning gets
       clipped by the modal body's overflow, hiding the suggestions) */
    '#scrOverlay #scrFindResults{margin-top:6px;background:#fff;border:1px solid #cbd5e1;border-radius:10px;box-shadow:0 4px 14px rgba(15,23,42,.08);max-height:264px;overflow-y:auto;display:none;}' +
    '#scrOverlay .scr-hit{padding:8px 11px;font-size:12.5px;cursor:pointer;display:flex;align-items:center;gap:9px;border-bottom:1px solid #f1f5f9;}' +
    '#scrOverlay .scr-hit:last-child{border-bottom:0;}' +
    '#scrOverlay .scr-hit:hover,#scrOverlay .scr-hit.act{background:#eff6ff;}' +
    '#scrOverlay .scr-hit .scr-hava{width:26px;height:26px;border-radius:8px;background:#e0e7ff;color:#3730a3;font-size:10px;font-weight:700;display:flex;align-items:center;justify-content:center;flex:none;}' +
    '#scrOverlay .scr-hit b{font-weight:600;color:#0f172a;}' +
    '#scrOverlay .scr-hit small{margin-left:auto;color:#64748b;white-space:nowrap;}' +
    /* footer: live status + actions on ONE row */
    '#scrOverlay .scr-foot{border-top:1px solid #e2e8f0;background:#fff;padding:8px 16px 10px;}' +
    '#scrOverlay .scr-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap;}' +
    '#scrOverlay #scrSummary{display:flex;align-items:center;gap:5px;flex-wrap:wrap;flex:1;min-height:24px;}' +
    '#scrOverlay .scr-sumlbl{font-size:10px;font-weight:700;letter-spacing:.5px;color:#94a3b8;text-transform:uppercase;margin-right:2px;}' +
    '#scrOverlay .scr-err{color:#b91c1c;font-size:12px;display:none;}' +
    '#scrOverlay .scr-btn{border:0;border-radius:9px;padding:8px 16px;font-size:13px;font-weight:700;cursor:pointer;transition:filter .12s;flex:none;}' +
    '#scrOverlay .scr-btn:hover{filter:brightness(.96);}' +
    '#scrOverlay .scr-btn-ghost{background:#f1f5f9;color:#334155;}' +
    '#scrOverlay .scr-btn-main{background:#2563eb;color:#fff;box-shadow:0 2px 6px rgba(37,99,235,.35);}' +
    '#scrOverlay .scr-btn-main:disabled{opacity:.6;cursor:default;}' +
    /* success view */
    '#scrOverlay .scr-done{display:none;text-align:center;padding:18px 10px 6px;overflow-y:auto;}' +
    '#scrOverlay .scr-done-ico{width:50px;height:50px;border-radius:50%;background:#dcfce7;color:#15803d;font-size:24px;display:flex;align-items:center;justify-content:center;margin:0 auto 8px;}' +
    '#scrOverlay .scr-done h3{margin:0 0 2px;font-size:16px;color:#0f172a;}' +
    '#scrOverlay .scr-done .scr-done-sub{font-size:12px;color:#64748b;margin-bottom:12px;}' +
    '#scrOverlay .scr-done-rows{max-width:520px;margin:0 auto;text-align:left;}' +
    '#scrOverlay .scr-done-row{display:flex;align-items:center;gap:9px;background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:7px 12px;margin-bottom:6px;font-size:12.5px;color:#334155;}' +
    '#scrOverlay .scr-done-row b{min-width:112px;color:#0f172a;font-size:12px;}' +
    '#scrOverlay .scr-done-row .scr-chip{flex:none;}' +
    '#scrOverlay .scr-done-row small{color:#64748b;}' +
    '#scrOverlay .scr-done-appt{display:inline-flex;align-items:center;gap:5px;background:#eff6ff;color:#1d4ed8;font-size:10.5px;font-weight:700;padding:2px 9px;border-radius:999px;margin-left:auto;white-space:nowrap;}';

  /* ------------------------------------------------------- Rwanda geography */
  // All 30 districts grouped by province (NISR administrative structure).
  var RW_DISTRICTS = {
    'Kigali City': ['Gasabo', 'Kicukiro', 'Nyarugenge'],
    'Southern':    ['Gisagara', 'Huye', 'Kamonyi', 'Muhanga', 'Nyamagabe', 'Nyanza', 'Nyaruguru', 'Ruhango'],
    'Western':     ['Karongi', 'Ngororero', 'Nyabihu', 'Nyamasheke', 'Rubavu', 'Rusizi', 'Rutsiro'],
    'Northern':    ['Burera', 'Gakenke', 'Gicumbi', 'Musanze', 'Rulindo'],
    'Eastern':     ['Bugesera', 'Gatsibo', 'Kayonza', 'Kirehe', 'Ngoma', 'Nyagatare', 'Rwamagana']
  };
  function districtOptions(selected) {
    return Object.keys(RW_DISTRICTS).map(function (prov) {
      return '<optgroup label="' + prov + '">' + RW_DISTRICTS[prov].map(function (d) {
        return '<option value="' + d + '"' + (d === selected ? ' selected' : '') + '>' + d + '</option>';
      }).join('') + '</optgroup>';
    }).join('');
  }
  function provinceOf(district) {
    var provs = Object.keys(RW_DISTRICTS);
    for (var i = 0; i < provs.length; i++) {
      if (RW_DISTRICTS[provs[i]].indexOf(district) >= 0) return provs[i];
    }
    return '';
  }
  // All 416 sectors by district (2006 administrative reform). Validate against
  // the official NISR list before production use.
  var RW_SECTORS = {
    Gasabo: ['Bumbogo', 'Gatsata', 'Gikomero', 'Gisozi', 'Jabana', 'Jali', 'Kacyiru', 'Kimihurura', 'Kimironko', 'Kinyinya', 'Ndera', 'Nduba', 'Remera', 'Rusororo', 'Rutunga'],
    Kicukiro: ['Gahanga', 'Gatenga', 'Gikondo', 'Kagarama', 'Kanombe', 'Kicukiro', 'Kigarama', 'Masaka', 'Niboye', 'Nyarugunga'],
    Nyarugenge: ['Gitega', 'Kanyinya', 'Kigali', 'Kimisagara', 'Mageragere', 'Muhima', 'Nyakabanda', 'Nyamirambo', 'Nyarugenge', 'Rwezamenyo'],
    Gisagara: ['Gikonko', 'Gishubi', 'Kansi', 'Kibirizi', 'Kigembe', 'Mamba', 'Muganza', 'Mugombwa', 'Mukindo', 'Musha', 'Ndora', 'Nyanza', 'Save'],
    Huye: ['Gishamvu', 'Huye', 'Karama', 'Kigoma', 'Kinazi', 'Maraba', 'Mbazi', 'Mukura', 'Ngoma', 'Ruhashya', 'Rusatira', 'Rwaniro', 'Simbi', 'Tumba'],
    Kamonyi: ['Gacurabwenge', 'Karama', 'Kayenzi', 'Kayumbu', 'Mugina', 'Musambira', 'Ngamba', 'Nyamiyaga', 'Nyarubaka', 'Rugarika', 'Rukoma', 'Runda'],
    Muhanga: ['Cyeza', 'Kabacuzi', 'Kibangu', 'Kiyumba', 'Muhanga', 'Mushishiro', 'Nyabinoni', 'Nyamabuye', 'Nyarusange', 'Rongi', 'Rugendabari', 'Shyogwe'],
    Nyamagabe: ['Buruhukiro', 'Cyanika', 'Gasaka', 'Gatare', 'Kaduha', 'Kamegeri', 'Kibirizi', 'Kibumbwe', 'Kitabi', 'Mbazi', 'Mugano', 'Musange', 'Musebeya', 'Mushubi', 'Nkomane', 'Tare', 'Uwinkingi'],
    Nyanza: ['Busasamana', 'Busoro', 'Cyabakamyi', 'Kibirizi', 'Kigoma', 'Mukingo', 'Muyira', 'Ntyazo', 'Nyagisozi', 'Rwabicuma'],
    Nyaruguru: ['Busanze', 'Cyahinda', 'Kibeho', 'Kivu', 'Mata', 'Muganza', 'Munini', 'Ngera', 'Ngoma', 'Nyabimata', 'Nyagisozi', 'Ruheru', 'Ruramba', 'Rusenge'],
    Ruhango: ['Bweramana', 'Byimana', 'Kabagali', 'Kinazi', 'Kinihira', 'Mbuye', 'Mwendo', 'Ntongwe', 'Ruhango'],
    Karongi: ['Bwishyura', 'Gashari', 'Gishyita', 'Gitesi', 'Mubuga', 'Murambi', 'Murundi', 'Mutuntu', 'Rubengera', 'Rugabano', 'Ruganda', 'Rwankuba', 'Twumba'],
    Ngororero: ['Bwira', 'Gatumba', 'Hindiro', 'Kabaya', 'Kageyo', 'Kavumu', 'Matyazo', 'Muhanda', 'Muhororo', 'Ndaro', 'Ngororero', 'Nyange', 'Sovu'],
    Nyabihu: ['Bigogwe', 'Jenda', 'Jomba', 'Kabatwa', 'Karago', 'Kintobo', 'Mukamira', 'Muringa', 'Rambura', 'Rugera', 'Rurembo', 'Shyira'],
    Nyamasheke: ['Bushekeri', 'Bushenge', 'Cyato', 'Gihombo', 'Kagano', 'Kanjongo', 'Karambi', 'Karengera', 'Kirimbi', 'Macuba', 'Mahembe', 'Nyabitekeri', 'Rangiro', 'Ruharambuga', 'Shangi'],
    Rubavu: ['Bugeshi', 'Busasamana', 'Cyanzarwe', 'Gisenyi', 'Kanama', 'Kanzenze', 'Mudende', 'Nyakiriba', 'Nyamyumba', 'Nyundo', 'Rubavu', 'Rugerero'],
    Rusizi: ['Bugarama', 'Butare', 'Bweyeye', 'Gashonga', 'Giheke', 'Gihundwe', 'Gikundamvura', 'Gitambi', 'Kamembe', 'Muganza', 'Mururu', 'Nkanka', 'Nkombo', 'Nkungu', 'Nyakabuye', 'Nyakarenzo', 'Nzahaha', 'Rwimbogo'],
    Rutsiro: ['Boneza', 'Gihango', 'Kigeyo', 'Kivumu', 'Manihira', 'Mukura', 'Murunda', 'Musasa', 'Mushonyi', 'Mushubati', 'Nyabirasi', 'Ruhango', 'Rusebeya'],
    Burera: ['Bungwe', 'Butaro', 'Cyanika', 'Cyeru', 'Gahunga', 'Gatebe', 'Gitovu', 'Kagogo', 'Kinoni', 'Kinyababa', 'Kivuye', 'Nemba', 'Rugarama', 'Rugengabari', 'Ruhunde', 'Rusarabuye', 'Rwerere'],
    Gakenke: ['Busengo', 'Coko', 'Cyabingo', 'Gakenke', 'Gashenyi', 'Janja', 'Kamubuga', 'Karambo', 'Kivuruga', 'Mataba', 'Minazi', 'Mugunga', 'Muhondo', 'Muyongwe', 'Muzo', 'Nemba', 'Ruli', 'Rusasa', 'Rushashi'],
    Gicumbi: ['Bukure', 'Bwisige', 'Byumba', 'Cyumba', 'Giti', 'Kageyo', 'Kaniga', 'Manyagiro', 'Miyove', 'Mukarange', 'Muko', 'Mutete', 'Nyamiyaga', 'Nyankenke', 'Rubaya', 'Rukomo', 'Rushaki', 'Rutare', 'Ruvune', 'Rwamiko', 'Shangasha'],
    Musanze: ['Busogo', 'Cyuve', 'Gacaca', 'Gashaki', 'Gataraga', 'Kimonyi', 'Kinigi', 'Muhoza', 'Muko', 'Musanze', 'Nkotsi', 'Nyange', 'Remera', 'Rwaza', 'Shingiro'],
    Rulindo: ['Base', 'Burega', 'Bushoki', 'Buyoga', 'Cyinzuzi', 'Cyungo', 'Kinihira', 'Kisaro', 'Masoro', 'Mbogo', 'Murambi', 'Ngoma', 'Ntarabana', 'Rukozo', 'Rusiga', 'Shyorongi', 'Tumba'],
    Bugesera: ['Gashora', 'Juru', 'Kamabuye', 'Mareba', 'Mayange', 'Musenyi', 'Mwogo', 'Ngeruka', 'Ntarama', 'Nyamata', 'Nyarugenge', 'Rilima', 'Ruhuha', 'Rweru', 'Shyara'],
    Gatsibo: ['Gasange', 'Gatsibo', 'Gitoki', 'Kabarore', 'Kageyo', 'Kiramuruzi', 'Kiziguro', 'Muhura', 'Murambi', 'Ngarama', 'Nyagihanga', 'Remera', 'Rugarama', 'Rwimbogo'],
    Kayonza: ['Gahini', 'Kabare', 'Kabarondo', 'Mukarange', 'Murama', 'Murundi', 'Mwiri', 'Ndego', 'Nyamirama', 'Rukara', 'Ruramira', 'Rwinkwavu'],
    Kirehe: ['Gahara', 'Gatore', 'Kigarama', 'Kigina', 'Kirehe', 'Mahama', 'Mpanga', 'Musaza', 'Mushikiri', 'Nasho', 'Nyamugari', 'Nyarubuye'],
    Ngoma: ['Gashanda', 'Jarama', 'Karembo', 'Kazo', 'Kibungo', 'Mugesera', 'Murama', 'Mutenderi', 'Remera', 'Rukira', 'Rukumberi', 'Rurenge', 'Sake', 'Zaza'],
    Nyagatare: ['Gatunda', 'Karama', 'Karangazi', 'Katabagemu', 'Kiyombe', 'Matimba', 'Mimuri', 'Mukama', 'Musheri', 'Nyagatare', 'Rukomo', 'Rwempasha', 'Rwimiyaga', 'Tabagwe'],
    Rwamagana: ['Fumbwe', 'Gahengeri', 'Gishari', 'Karenge', 'Kigabiro', 'Muhazi', 'Munyaga', 'Munyiginya', 'Musha', 'Muyumbu', 'Mwulire', 'Nyakariro', 'Nzige', 'Rubona']
  };
  /* ---- Administrative units, from the database ------------------------------
     api/locations.php serves districts → sectors → cells → villages from the
     same tables Medisoft uses. The static RW_DISTRICTS / RW_SECTORS lists above
     stay only as the offline fallback and for provinceOf(); cells and villages
     have no offline list, so when the endpoint is unreachable those two selects
     say so rather than silently offering nothing.

     Ids cascade (district_id → sector_id → cell_id), so each level is fetched
     by its parent's id, never by name. */
  var LOC_CACHE = {};

  function locFetch(level, parentParam, parentId) {
    var key = level + ':' + (parentId || '');
    if (LOC_CACHE[key]) { return Promise.resolve(LOC_CACHE[key]); }
    var path = 'locations.php?level=' + encodeURIComponent(level) +
               (parentParam ? ('&' + parentParam + '=' + encodeURIComponent(parentId)) : '');
    var req = (typeof apiCall === 'function' && typeof API_BASE === 'string')
      ? apiCall('GET', API_BASE + '/' + path)
      : fetch('api/' + path, { credentials: 'same-origin' })
          .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, data: j }; }); });
    return Promise.resolve(req).then(function (res) {
      var body = (res && res.data && typeof res.data === 'object') ? res.data : null;
      var rows = (body && Array.isArray(body.data)) ? body.data : [];
      LOC_CACHE[key] = rows;
      return rows;
    }).catch(function () { return []; });
  }

  /* Fill a <select> from [{id,name}]. selectedName picks by NAME, which is what
     the NIDA lookup gives us; the id is kept on the option for the next level. */
  function locFill(selectId, rows, placeholder, selectedName) {
    var sel = el(selectId);
    if (!sel) { return null; }
    var html = '<option value="">' + placeholder + '</option>';
    var matchId = null;
    rows.forEach(function (r) {
      var isSel = selectedName && String(r.name).toLowerCase() === String(selectedName).toLowerCase();
      if (isSel) { matchId = r.id; }
      html += '<option value="' + String(r.name).replace(/"/g, '&quot;') + '" data-id="' + r.id + '"' +
              (isSel ? ' selected' : '') + '>' + r.name + '</option>';
    });
    sel.innerHTML = html;
    return matchId;
  }

  function locSelectedId(selectId) {
    var sel = el(selectId);
    if (!sel || sel.selectedIndex < 0) { return null; }
    var opt = sel.options[sel.selectedIndex];
    return (opt && opt.getAttribute('data-id')) || null;
  }

  function locPlaceholder(selectId, text) {
    var sel = el(selectId);
    if (sel) { sel.innerHTML = '<option value="">' + text + '</option>'; }
  }

  /* Load the whole chain, optionally preselecting names (from the registry). */
  function loadDistricts(districtName, sectorName, cellName, villageName) {
    return locFetch('districts', null, null).then(function (rows) {
      if (!rows.length) { return; }               // keep the static fallback
      var did = locFill('scrRegDistrict', rows, '— select —', districtName || 'Gasabo');
      el('scrRegProvince').value = provinceOf(el('scrRegDistrict').value) || '';
      if (did) { return loadSectors(did, sectorName, cellName, villageName); }
      locPlaceholder('scrRegSector', '— select district first —');
      locPlaceholder('scrRegCell', '— select sector first —');
      locPlaceholder('scrRegVillage', '— select cell first —');
    });
  }

  function loadSectors(districtId, sectorName, cellName, villageName) {
    locPlaceholder('scrRegSector', 'Loading…');
    locPlaceholder('scrRegCell', '— select sector first —');
    locPlaceholder('scrRegVillage', '— select cell first —');
    return locFetch('sectors', 'district_id', districtId).then(function (rows) {
      var sid = locFill('scrRegSector', rows, '— select —', sectorName);
      if (sid) { return loadCells(sid, cellName, villageName); }
    });
  }

  function loadCells(sectorId, cellName, villageName) {
    locPlaceholder('scrRegCell', 'Loading…');
    locPlaceholder('scrRegVillage', '— select cell first —');
    return locFetch('cells', 'sector_id', sectorId).then(function (rows) {
      if (!rows.length) { locPlaceholder('scrRegCell', '— none listed —'); return; }
      var cid = locFill('scrRegCell', rows, '— select —', cellName);
      if (cid) { return loadVillages(cid, villageName); }
    });
  }

  function loadVillages(cellId, villageName) {
    locPlaceholder('scrRegVillage', 'Loading…');
    return locFetch('villages', 'cell_id', cellId).then(function (rows) {
      if (!rows.length) { locPlaceholder('scrRegVillage', '— none listed —'); return; }
      locFill('scrRegVillage', rows, '— select —', villageName);
    });
  }

  function sectorOptions(district, selected) {
    var list = RW_SECTORS[district] || [];
    return '<option value="">— select —</option>' + list.map(function (s) {
      return '<option value="' + s + '"' + (s === selected ? ' selected' : '') + '>' + s + '</option>';
    }).join('');
  }

  /* ----------------------------------------------------------- DOB helpers
     Year-first dropdowns: picking the year in a native date input takes many
     clicks; a descending year list is one. Month/day default to January 1. */
  function dobYearOptions() {
    var y = new Date().getFullYear(), out = '<option value="">Year</option>';
    for (var i = y; i >= 1900; i--) out += '<option value="' + i + '">' + i + '</option>';
    return out;
  }
  function dobMonthOptions() {
    var m = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    return '<option value="">Month</option>' + m.map(function (n, i) {
      return '<option value="' + String(i + 1).padStart(2, '0') + '">' + n + '</option>';
    }).join('');
  }
  function dobDayOptions() {
    var out = '<option value="">Day</option>';
    for (var i = 1; i <= 31; i++) out += '<option value="' + String(i).padStart(2, '0') + '">' + i + '</option>';
    return out;
  }
  function syncDob() {
    var y = el('scrRegDobY').value, m = el('scrRegDobM').value || '01', d = el('scrRegDobD').value || '01';
    el('scrRegDob').value = y ? (y + '-' + m + '-' + d) : '';
    refresh();
  }

  /* -------------------------------------------------------------------- dom */
  function field(id, label, unit, ph, min, max) {
    return '<div class="scr-field"><label for="' + id + '">' + label + '</label>' +
      '<div class="scr-inwrap"><input type="number" id="' + id + '" placeholder="' + (ph || '') + '" min="' + (min || 0) + '" max="' + (max || 999) + '" step="any">' +
      (unit ? '<span class="scr-unit">' + unit + '</span>' : '') + '</div>' +
      '<span class="scr-chip scr-fchip" id="chip-' + id + '"></span></div>';
  }
  function seg(id, label, options, def) {
    // options: [ [value, text], ... ]  → hidden input keeps the value so all
    // existing logic can keep reading el(id).value like it was a <select>.
    return '<div class="scr-field"><label>' + label + '</label>' +
      '<input type="hidden" id="' + id + '" value="' + (def || '') + '">' +
      '<div class="scr-seg" data-for="' + id + '">' +
      options.map(function (o) {
        return '<button type="button" data-val="' + o[0] + '"' + (o[0] === def ? ' class="on"' : '') + '>' + o[1] + '</button>';
      }).join('') + '</div></div>';
  }

  function build() {
    if (el('scrOverlay')) return;
    var style = document.createElement('style');
    style.textContent = CSS;
    document.head.appendChild(style);

    var wrap = document.createElement('div');
    wrap.className = 'modal-overlay';
    wrap.id = 'scrOverlay';
    wrap.innerHTML =
      '<div class="modal" role="dialog" aria-modal="true" aria-labelledby="scrTitle">' +

        '<div class="scr-head">' +
          '<div class="scr-ava" id="scrAva">🩺</div>' +
          '<div class="scr-head-txt"><b id="scrTitle">NCD Screening</b><span id="scrSub">WHO HEARTS · MOH NCD tracker</span></div>' +
          '<select class="scr-src" id="scrSrc" aria-label="Screening entry point" title="Where is this screening happening?">' +
            '<option value="opd">OPD</option><option value="ncd">NCD CLINIC</option>' +
            '<option value="anc">ANC</option><option value="fp">FAMILY PLANNING</option>' +
            '<option value="nutrition">NUTRITION</option><option value="community">COMMUNITY</option>' +
            '<option value="outreach">OUTREACH</option>' +
          '</select>' +
          '<button class="scr-x" id="scrClose" type="button" aria-label="Close screening">✕</button>' +
        '</div>' +

        '<div class="scr-body" id="scrFormBody">' +

          '<div class="scr-card" id="scrFindCard"><h4><span class="scr-ico">👤</span>Patient' +
            '<button type="button" class="scr-link" id="scrNewBtn">➕ Register new patient</button></h4>' +
            '<div class="scr-field" id="scrFindWrap"><label for="scrFind">Search by name, code, or phone</label>' +
            '<div class="scr-inwrap"><input type="text" id="scrFind" placeholder="Start typing…" autocomplete="off"><span class="scr-unit">🔍</span></div>' +
            '<div id="scrFindResults"></div></div>' +
            // Tracker-parity profile capture for walk-ins not yet in the register.
            // ID-FIRST: the identification document leads, so the profile is
            // pulled from NIDA. nidaLookup() still parses the number locally for
            // instant feedback (year of birth + sex are encoded in it), and
            // citizenLookup() then calls the registry through
            // api/citizen-lookup.php for the names, the UPID and the address —
            // none of which a national ID encodes.
            '<div class="scr-sub" id="scrRegPanel"><p>🆕 New patient profile' +
              '<span class="scr-chip" id="scrRegNcd" style="margin-left:6px;">NCD identifier: auto</span>' +
              '<span class="scr-chip scr-good" id="scrRegNida" style="margin-left:4px;display:none;"></span></p>' +
            '<div class="scr-grid3">' +
              seg('scrRegDocType', 'Identification document *', [['nid', 'National ID'], ['passport', 'Passport'], ['other', 'Other']], 'nid') +
              '<div class="scr-field" id="scrRegNidWrap"><label for="scrRegNid">National ID (16 digits) *</label><div class="scr-inwrap"><input type="text" id="scrRegNid" maxlength="16" inputmode="numeric" placeholder="1XXXXXXXXXXXXXXX"><span class="scr-unit">NIDA</span></div></div>' +
              // UPID is ISSUED by the national registry, never derived from the
              // NID — read-only, filled by the lookup below.
              '<div class="scr-field" id="scrRegUpidWrap"><label for="scrRegUpid">UPID * <span class="scr-chip" id="scrRegUpidState" style="display:none;margin-left:4px;"></span></label><div class="scr-inwrap"><input type="text" id="scrRegUpid" readonly placeholder="From NIDA" style="background:#f8fafc;"></div></div>' +
              '<div class="scr-field" id="scrRegPassWrap" style="display:none;"><label for="scrRegPassport">Passport No *</label><div class="scr-inwrap"><input type="text" id="scrRegPassport" maxlength="20"></div></div>' +
              '<div class="scr-field" id="scrRegOtherWrap" style="display:none;"><label for="scrRegOther">Other ID document *</label><div class="scr-inwrap"><input type="text" id="scrRegOther" maxlength="40"></div></div>' +
              '<div class="scr-field"><label for="scrRegPhone">Phone</label><div class="scr-inwrap"><input type="text" id="scrRegPhone" placeholder="07…"></div></div>' +
              '<div class="scr-field"><label for="scrRegFirst">First name *</label><div class="scr-inwrap"><input type="text" id="scrRegFirst" autocomplete="off"></div></div>' +
              '<div class="scr-field"><label for="scrRegLast">Last name *</label><div class="scr-inwrap"><input type="text" id="scrRegLast" autocomplete="off"></div></div>' +
              seg('scrRegSex', 'Sex *', [['Male', 'Male'], ['Female', 'Female']]) +
              '<div class="scr-field"><label>Date of birth * <span class="scr-chip" id="scrRegAge" style="display:none;margin-left:4px;"></span></label>' +
                '<div style="display:flex;gap:4px;">' +
                  '<select id="scrRegDobY" style="flex:1.3;" aria-label="Year of birth">' + dobYearOptions() + '</select>' +
                  '<select id="scrRegDobM" style="flex:1;" aria-label="Month of birth">' + dobMonthOptions() + '</select>' +
                  '<select id="scrRegDobD" style="flex:.8;" aria-label="Day of birth">' + dobDayOptions() + '</select>' +
                '</div><input type="hidden" id="scrRegDob"></div>' +
              '<div class="scr-field"><label for="scrRegCountry">Country of residence *</label><div class="scr-inwrap"><input type="text" id="scrRegCountry" value="Rwanda"></div></div>' +
              '<div class="scr-field"><label for="scrRegNat">Nationality *</label><div class="scr-inwrap"><input type="text" id="scrRegNat" value="Rwanda"></div></div>' +
              '<div class="scr-field"><label for="scrRegDistrict">District *</label><select id="scrRegDistrict">' + districtOptions('Gasabo') + '</select></div>' +
              '<div class="scr-field"><label for="scrRegProvince">Province (auto)</label><div class="scr-inwrap"><input type="text" id="scrRegProvince" value="Kigali City" readonly style="background:#f8fafc;"></div></div>' +
              '<div class="scr-field"><label for="scrRegSector">Sector *</label><select id="scrRegSector">' + sectorOptions('Gasabo', 'Kinyinya') + '</select></div>' +
              // Cell and village are CHOSEN, never typed: ~2,100 cells and
              // ~15,000 villages, and free text is how one cell ends up in the
              // register under six different spellings.
              '<div class="scr-field"><label for="scrRegCell">Cell *</label><select id="scrRegCell"><option value="">— select sector first —</option></select></div>' +
              '<div class="scr-field"><label for="scrRegVillage">Village *</label><select id="scrRegVillage"><option value="">— select cell first —</option></select></div>' +
            '</div>' +
            '<div style="margin-top:8px;display:flex;justify-content:flex-end;">' +
              '<button class="scr-btn scr-btn-main" id="scrRegSave" type="button">✚ Register &amp; start screening</button>' +
            '</div></div>' +
          '</div>' +

          // STEP 2 — the screening itself. Hidden until a patient is selected
          // or registered (profile capture always precedes the screening).
          '<div id="scrStep2">' +

          '<div class="scr-card"><h4><span class="scr-ico">⚖️</span>Anthropometry</h4><div class="scr-grid4">' +
            field('scrWeight', 'Weight', 'kg', 'e.g. 72', 1, 400) +
            field('scrHeight', 'Height', 'cm', 'e.g. 168', 30, 250) +
            field('scrWaist', 'Waist', 'cm', 'e.g. 90', 20, 250) +
            '<div class="scr-field"><label>BMI (auto)</label><div class="scr-tile"><b id="scrBmi">—</b>' +
              '<span class="scr-chip" id="chip-scrBmi" style="display:none;"></span><small id="scrBmiHint">wt + ht</small></div></div>' +
          '</div>' +
            '<div class="scr-sub" id="scrObSub"><p>⚖️ Obesity — needs follow-up</p><div class="scr-grid2">' +
              seg('scrObCase', 'Obesity — known or new?', [['new', 'New case'], ['known', 'Known case'], ['na', 'N/A']]) +
              '<div class="scr-field"><label>Recommendation</label><span class="scr-chip scr-warn">Lifestyle counselling</span></div>' +
            '</div></div>' +
          '</div>' +

          '<div class="scr-card"><h4><span class="scr-ico">❤️</span>Blood pressure &amp; blood sugar</h4><div class="scr-grid4">' +
            field('scrSys', 'Systolic', 'mmHg', 'e.g. 128', 40, 300) +
            field('scrDia', 'Diastolic', 'mmHg', 'e.g. 82', 20, 200) +
            seg('scrGm', 'Glucose method', [['random', 'Random'], ['fasting', 'Fasting']], 'random') +
            field('scrBs', 'Blood sugar', 'mg/dl', 'e.g. 110', 10, 900) +
          '</div>' +
            '<div class="scr-alert" id="scrBpAlert"><p>⚠ Hypertensive range — needs confirmation</p><div class="scr-grid2">' +
              seg('scrHtnCase', 'Hypertension — known or new?', [['new', 'New case'], ['known', 'Known case'], ['na', 'N/A']]) +
              seg('scrHtnMed', 'On HTN medication?', [['true', 'Yes'], ['false', 'No']]) +
            '</div></div>' +
            '<div class="scr-alert" id="scrBsAlert"><p>⚠ Diabetic range — needs confirmation</p><div class="scr-grid2">' +
              seg('scrDmCase', 'Diabetes — known or new?', [['new', 'New case'], ['known', 'Known case'], ['na', 'N/A']]) +
              seg('scrDmMed', 'On diabetes medication?', [['true', 'Yes'], ['false', 'No']]) +
            '</div></div>' +
          '</div>' +

          '<div class="scr-card"><h4><span class="scr-ico">🚬</span>Other &amp; risk factors</h4><div class="scr-grid4">' +
            field('scrSpo2', 'SpO₂', '%', 'e.g. 97', 40, 100) +
            seg('scrTob', 'Tobacco smoking', [['true', 'Yes'], ['false', 'No']]) +
            seg('scrAlc', 'Alcohol drinking', [['true', 'Yes'], ['false', 'No']]) +
            '<div class="scr-field"><label for="scrNotes">Notes</label><div class="scr-inwrap"><input type="text" id="scrNotes" maxlength="500" placeholder="optional"></div></div>' +
          '</div>' +
            // Sub-questions revealed by the Yes-gates (MOH tracker parity).
            '<div class="scr-sub" id="scrTobSub"><p>🚬 Smoking details</p><div class="scr-grid2">' +
              seg('scrSmokeStatus', 'Smoking status', [['Active smoker', 'Active'], ['Past smoker', 'Past'], ['Passive smoker', 'Passive']]) +
              seg('scrSmokeDur', 'Current/past smoking duration', [['0-5 years', '0–5y'], ['6-10 years', '6–10y'], ['11-15 years', '11–15y'], ['>15years', '>15y']]) +
            '</div></div>' +
            '<div class="scr-sub" id="scrAlcSub"><p>🍺 Alcohol details</p><div class="scr-grid2">' +
              seg('scrAlcLevel', 'Level of daily drinking', [['Dink occasionally', 'Drinks occasionally'], ['Ex Drinker', 'Ex drinker']]) +
              seg('scrAlcDur', 'Daily alcohol use duration', [['0-5 years', '0–5y'], ['6-10 years', '6–10y'], ['11-15 years', '11–15y'], ['>15 years', '>15y']]) +
            '</div></div>' +
          '</div>' +

          '<div class="scr-card"><h4><span class="scr-ico">🧬</span>History &amp; cancer info</h4><div class="scr-grid4">' +
            seg('scrUrination', 'Problem of urination?', [['true', 'Yes'], ['false', 'No']]) +
            seg('scrHist', 'History of other chronic diseases', [['true', 'Yes'], ['false', 'No']]) +
            '<div class="scr-field" id="scrUrinNote" style="grid-column:span 2;display:none;"><label>&nbsp;</label>' +
              '<span class="scr-chip scr-warn">Refer to health facility for further investigations</span></div>' +
          '</div>' +
            '<div class="scr-sub" id="scrHistSub"><p>🧬 Which chronic diseases?</p><div class="scr-grid3">' +
              seg('scrHxCancer', 'Cancer', [['true', 'Yes'], ['false', 'No']]) +
              seg('scrHxHiv', 'HIV', [['true', 'Yes'], ['false', 'No']]) +
              seg('scrHxKidney', 'Chronic kidney disease', [['true', 'Yes'], ['false', 'No']]) +
              seg('scrHxLiver', 'Chronic liver disease', [['true', 'Yes'], ['false', 'No']]) +
              seg('scrHxResp', 'Chronic respiratory disease', [['true', 'Yes'], ['false', 'No']]) +
              seg('scrHxCvd', 'Other cardiovascular diseases', [['true', 'Yes'], ['false', 'No']]) +
            '</div></div>' +
          '</div>' +

          '<div class="scr-card" id="scrFollowCard"><div class="scr-follow">' +
            '<span class="scr-follow-lbl" id="scrFollowLbl">📅 Follow-up</span>' +
            '<label><input type="checkbox" id="scrBook"> Book confirmation visit</label>' +
            '<span>on <input type="date" id="scrBookDate"></span>' +
            '<label><input type="checkbox" id="scrRef"> Referred elsewhere</label>' +
            '<input type="text" id="scrRefTo" placeholder="Referred to…">' +
          '</div></div>' +

          '</div>' + // /scrStep2

        '</div>' +

        '<div class="scr-done" id="scrResult"></div>' +

        '<div class="scr-foot">' +
          '<div class="scr-actions">' +
            '<div id="scrSummary"><span class="scr-sumlbl">Status</span><span class="scr-chip">Enter measurements…</span></div>' +
            '<span class="scr-err" id="scrErr"></span>' +
            '<button class="scr-btn scr-btn-ghost" id="scrCancel" type="button">Cancel</button>' +
            '<button class="scr-btn scr-btn-main" id="scrSave" type="button">💾 Save screening</button>' +
          '</div>' +
        '</div>' +

      '</div>';
    document.body.appendChild(wrap);
    bind(wrap);
  }

  /* ----------------------------------------------------------------- events */
  function setChip(id, status) {
    var chip = el('chip-' + id);
    if (!chip) return;
    if (!status) { chip.style.display = 'none'; return; }
    chip.textContent = status;
    chip.className = chip.classList.contains('scr-fchip')
      ? 'scr-chip scr-fchip ' + chipTone(status)
      : 'scr-chip ' + chipTone(status);
    chip.style.display = 'inline-block';
  }

  function refresh() {
    var w = num(el('scrWeight')), h = num(el('scrHeight'));
    var bmi = (w != null && h != null && h > 0) ? Math.round(w / Math.pow(h / 100, 2) * 100) / 100 : null;
    el('scrBmi').textContent = bmi != null ? bmi.toFixed(1) : '—';
    el('scrBmiHint').style.display = bmi != null ? 'none' : '';
    var bmiSt = bmiStatus(bmi);
    setChip('scrBmi', bmiSt);
    el('scrObSub').classList.toggle('on', bmiSt === 'Obesity' || bmiSt === 'Severe obesity');
    var wcSt = wcStatus(num(el('scrWaist')), STATE.opts.sex);
    setChip('scrWaist', wcSt);

    var bp = bpStatus(num(el('scrSys')), num(el('scrDia')));
    setChip('scrDia', bp);
    var bpRaised = bp === 'Hypertension' || bp === 'Emergency Hypertension';
    el('scrBpAlert').classList.toggle('on', bpRaised);

    var bs = bsStatus(num(el('scrBs')), el('scrGm').value);
    setChip('scrBs', bs);
    var bsRaised = bs === 'Diabetes' || bs === 'Emergency Hyperglycemia';
    el('scrBsAlert').classList.toggle('on', bsRaised);

    var o2 = spo2Status(num(el('scrSpo2')));
    setChip('scrSpo2', o2);

    // NCD identifier preview (tracker pattern: NCD + M/F + 6 digits).
    var regSex = el('scrRegSex').value;
    el('scrRegNcd').textContent = regSex
      ? 'NCD identifier: NCD' + (regSex === 'Female' ? 'F' : 'M') + STATE.regDigits
      : 'NCD identifier: auto';

    // ID-document conditional inputs + age display (registration panel).
    var doc = el('scrRegDocType').value || 'nid';
    el('scrRegNidWrap').style.display = doc === 'nid' ? '' : 'none';
    el('scrRegPassWrap').style.display = doc === 'passport' ? '' : 'none';
    el('scrRegOtherWrap').style.display = doc === 'other' ? '' : 'none';
    var ageChip = el('scrRegAge'), dobV = el('scrRegDob').value;
    if (dobV) {
      var a = Math.floor((Date.now() - new Date(dobV).getTime()) / 3.15576e10);
      ageChip.textContent = (a >= 0 && a < 130) ? a + ' yrs' : '?';
      ageChip.style.display = 'inline-block';
    } else { ageChip.style.display = 'none'; }

    // Yes-gates reveal their sub-question panels (MOH tracker parity).
    el('scrTobSub').classList.toggle('on', el('scrTob').value === 'true');
    el('scrAlcSub').classList.toggle('on', el('scrAlc').value === 'true');
    el('scrHistSub').classList.toggle('on', el('scrHist').value === 'true');
    el('scrUrinNote').style.display = el('scrUrination').value === 'true' ? '' : 'none';

    // Auto follow-up: booking checkbox + date react to the raised state.
    // Emergency → tomorrow; raised → +7 days; nothing raised → disabled.
    var urgency = (/emergency/i.test(bp || '') || /emergency/i.test(bs || '')) ? 'emergency'
                : (bpRaised || bsRaised) ? 'raised' : 'none';
    if (urgency !== STATE.urgency) { STATE.urgency = urgency; applyFollowUp(urgency); }

    // Live summary strip in the sticky footer.
    var parts = [];
    function add(lbl, st) { if (st) parts.push('<span class="scr-chip ' + chipTone(st) + '">' + lbl + ': ' + st + '</span>'); }
    add('BP', bp); add('Sugar', bs); add('BMI', bmiSt); add('Waist', wcSt); add('SpO₂', o2);
    el('scrSummary').innerHTML = '<span class="scr-sumlbl">Status</span>' +
      (parts.length ? parts.join('') : '<span class="scr-chip">Enter measurements…</span>');
  }

  function bind(wrap) {
    wrap.addEventListener('click', function (e) { if (e.target === wrap) close(); });
    el('scrClose').addEventListener('click', close);
    el('scrCancel').addEventListener('click', close);
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && STATE.open) close();
    });
    ['scrWeight', 'scrHeight', 'scrWaist', 'scrSys', 'scrDia', 'scrBs', 'scrSpo2'].forEach(function (id) {
      el(id).addEventListener('input', refresh);
    });
    // Segmented controls: click a segment → hidden input value + active state.
    // Clicking the active segment again clears the value (back to "unset").
    Array.prototype.forEach.call(wrap.querySelectorAll('.scr-seg'), function (segEl) {
      segEl.addEventListener('click', function (e) {
        var b = e.target.closest('button[data-val]');
        if (!b) return;
        segEl.style.outline = '';            // clear a "required" highlight
        var input = el(segEl.getAttribute('data-for'));
        var already = b.classList.contains('on');
        Array.prototype.forEach.call(segEl.querySelectorAll('button'), function (x) { x.classList.remove('on'); });
        if (already && segEl.getAttribute('data-for') !== 'scrGm') {
          input.value = '';                    // toggle off (optional fields)
        } else {
          b.classList.add('on');
          input.value = b.getAttribute('data-val');
        }
        if (segEl.getAttribute('data-for') === 'scrRegDocType') {
          if (input.value === 'other') { applyOtherDocDefaults(); } else { clearOtherDocDefaults(); }
        }
        refresh();
      });
    });
    el('scrRef').addEventListener('change', function () {
      el('scrRefTo').style.display = el('scrRef').checked ? 'block' : 'none';
    });
    el('scrSave').addEventListener('click', save);
    el('scrNewBtn').addEventListener('click', function () {
      var on = !el('scrRegPanel').classList.contains('on');
      el('scrRegPanel').classList.toggle('on', on);
      el('scrNewBtn').textContent = on ? '🔍 Search instead' : '➕ Register new patient';
      if (on) setTimeout(function () { el('scrRegFirst').focus(); }, 30);
    });
    el('scrRegSave').addEventListener('click', registerPatient);
    el('scrRegNid').addEventListener('input', applyNida);

    // A red border marks the field that blocked the save; clear it as soon as
    // the person starts fixing it, rather than leaving it red until they retry.
    ['scrRegFirst', 'scrRegLast', 'scrRegNid', 'scrRegPassport', 'scrRegOther',
     'scrRegDobY', 'scrRegDobM', 'scrRegDobD', 'scrRegCountry', 'scrRegNat',
     'scrRegDistrict', 'scrRegSector', 'scrRegCell', 'scrRegVillage'].forEach(function (id) {
      var f = el(id);
      if (!f) { return; }
      f.addEventListener('input', function () { this.style.borderColor = ''; });
      f.addEventListener('change', function () { this.style.borderColor = ''; });
    });
    ['scrRegDobY', 'scrRegDobM', 'scrRegDobD'].forEach(function (id) {
      el(id).addEventListener('change', syncDob);
    });
    // District drives the province AND the sector list (30 districts, 416 sectors).
    el('scrRegDistrict').addEventListener('change', function (ev) {
      // isTrusted marks a real user interaction; the lookup dispatches a
      // synthetic change, which must not count as "staff chose this".
      if (ev && ev.isTrusted) { this.dataset.touched = '1'; }
      var d = el('scrRegDistrict').value;
      el('scrRegProvince').value = provinceOf(d);
      var did = locSelectedId('scrRegDistrict');
      if (did) {
        loadSectors(did);                       // then cells, then villages
      } else {
        // No id (offline fallback list): keep the static sectors, clear below.
        el('scrRegSector').innerHTML = sectorOptions(d, d === 'Gasabo' ? 'Kinyinya' : '');
        locPlaceholder('scrRegCell', '— select sector first —');
        locPlaceholder('scrRegVillage', '— select cell first —');
      }
    });

    el('scrRegSector').addEventListener('change', function () {
      var sid = locSelectedId('scrRegSector');
      if (sid) { loadCells(sid); }
      else { locPlaceholder('scrRegCell', '— select sector first —'); locPlaceholder('scrRegVillage', '— select cell first —'); }
    });

    el('scrRegCell').addEventListener('change', function () {
      var cid = locSelectedId('scrRegCell');
      if (cid) { loadVillages(cid); }
      else { locPlaceholder('scrRegVillage', '— select cell first —'); }
    });

    // Patient search (shown when the modal is opened without a patient, e.g.
    // from the Worklist header button). Reuses the worklist walk-in search.
    var findTimer = null;
    el('scrFind').addEventListener('input', function () {
      clearTimeout(findTimer);
      var q = el('scrFind').value.trim();
      var box = el('scrFindResults');
      if (q.length < 2) { box.style.display = 'none'; return; }
      box.innerHTML = '<div class="scr-hit"><small>Searching…</small></div>';
      box.style.display = 'block';
      findTimer = setTimeout(function () { searchPatients(q); }, 300);
    });
    // Keyboard: ↓/↑ move the highlight, Enter picks it (or the first hit).
    el('scrFind').addEventListener('keydown', function (e) {
      var box = el('scrFindResults');
      var hits = box.querySelectorAll('.scr-hit[data-i]');
      if (!hits.length) return;
      var idx = -1;
      hits.forEach ? hits.forEach(function (h, i) { if (h.classList.contains('act')) idx = i; })
                   : Array.prototype.forEach.call(hits, function (h, i) { if (h.classList.contains('act')) idx = i; });
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        var next = e.key === 'ArrowDown' ? Math.min(idx + 1, hits.length - 1) : Math.max(idx - 1, 0);
        Array.prototype.forEach.call(hits, function (h) { h.classList.remove('act'); });
        hits[next].classList.add('act');
        hits[next].scrollIntoView({ block: 'nearest' });
      } else if (e.key === 'Enter') {
        e.preventDefault();
        (idx >= 0 ? hits[idx] : hits[0]).click();
      } else if (e.key === 'Escape') {
        box.style.display = 'none';
      }
    });
  }

  function applyFollowUp(urgency) {
    var card = el('scrFollowCard'), lbl = el('scrFollowLbl');
    var d = new Date();
    card.classList.toggle('off', urgency === 'none');
    card.classList.toggle('urgent', urgency === 'emergency');
    if (urgency === 'none') {
      el('scrBook').checked = false;
      lbl.textContent = '📅 Follow-up — no raised result';
      return;
    }
    el('scrBook').checked = true;
    d.setDate(d.getDate() + (urgency === 'emergency' ? 1 : 7));
    el('scrBookDate').value = d.toISOString().slice(0, 10);
    lbl.textContent = urgency === 'emergency'
      ? '🚨 EMERGENCY — refer immediately, confirmation tomorrow'
      : '📅 Raised — confirmation visit in 7 days';
  }

  function syncSegments() {
    Array.prototype.forEach.call(document.querySelectorAll('#scrOverlay .scr-seg'), function (segEl) {
      var v = el(segEl.getAttribute('data-for')).value;
      Array.prototype.forEach.call(segEl.querySelectorAll('button'), function (b) {
        b.classList.toggle('on', b.getAttribute('data-val') === v && v !== '');
      });
    });
  }

  function err(msg) {
    var e = el('scrErr');
    e.textContent = msg || '';
    e.style.color = '';                 // back to the error colour
    e.style.display = msg ? 'inline' : 'none';
  }

  // Server-side field-name -> nurse-facing wording. Most bootstrap.php
  // require_payload_fields() misses are plain column names; a few (like
  // patient_id, which is resolved rather than typed anywhere on this form)
  // need a hint that points at what to actually do about it.
  var MISSING_FIELD_LABELS = {
    patient_id: 'no patient linked to this screening — use "Register new patient" or search for the patient again'
  };
  function friendlyMissingField(f) {
    return MISSING_FIELD_LABELS[f] || String(f).replace(/_/g, ' ');
  }

  // json_error()'s generic "Missing required fields" message never says
  // *which* fields — the API sends them back under context.missing (or
  // res.data.context.missing when the call went through apiCall/postBackend,
  // vs res.context.missing on the raw-fetch fallback path). Append them so
  // the person isn't left guessing which box on screen is the problem —
  // often none of them are (e.g. patient_id, which isn't a visible field).
  function errWithMissing(res, body) {
    var msg = (res && res.error) || (body && body.error) || 'Save failed — check connection.';
    var ctx = (body && body.context) || (res && res.context) || {};
    var missing = Array.isArray(ctx.missing) ? ctx.missing : [];
    if (missing.length) {
      msg += ' — ' + missing.map(friendlyMissingField).join(', ');
    }
    return msg;
  }

  /* Same slot as err(), but neutral: for things that went RIGHT and the person
     should still notice, like continuing with a patient already on file. */
  function note(msg) {
    var e = el('scrErr');
    e.textContent = msg || '';
    e.style.color = '#047857';
    e.style.display = msg ? 'inline' : 'none';
  }

  /* --------------------------------------------------------- patient search */
  function searchPatients(q) {
    var fetcher = (typeof getBackend === 'function')
      ? getBackend('worklist.php?q=' + encodeURIComponent(q), [])
      : fetch('api/worklist.php?q=' + encodeURIComponent(q), { credentials: 'same-origin' })
          .then(function (r) { return r.json(); }).then(function (j) { return j.data || []; });
    Promise.resolve(fetcher).then(function (rows) {
      var box = el('scrFindResults');
      if (el('scrFind').value.trim() !== q) return; // stale response — a newer query is running
      rows = Array.isArray(rows) ? rows.slice(0, 10) : [];
      if (!rows.length) {
        box.innerHTML = '<div class="scr-hit"><small>No patient found for “' + esc(q) + '” — use ➕ Register new patient</small></div>';
        box.style.display = 'block';
        return;
      }
      box.innerHTML = rows.map(function (r, i) {
        return '<div class="scr-hit" data-i="' + i + '">' +
          '<span class="scr-hava">' + esc(initialsOf(r.full_name)) + '</span>' +
          '<b>' + esc(r.full_name || '') + '</b>' +
          '<small>' + esc(r.patient_code || '') + ' · ' + esc((r.sex || '?').charAt(0)) + ' · ' + ageOf(r.date_of_birth) + ' · ' + esc(r.phone || '') + '</small></div>';
      }).join('');
      box.style.display = 'block';
      Array.prototype.forEach.call(box.querySelectorAll('.scr-hit[data-i]'), function (hit) {
        hit.addEventListener('click', function () {
          pickPatient(rows[Number(hit.getAttribute('data-i'))]);
        });
      });
    }).catch(function () { /* keep quiet; user can retry */ });
  }
  /* ---------------------------------------------------- new-patient profile */
  // NIDA hook: today this parses the Rwandan NID locally (digit 1 = category,
  // digits 2–5 = birth year, digit 6 = sex: 8 male / 7 female). When the NIDA
  // API integration lands, replace the body of nidaLookup with the API call and
  // fill the same fields (names too) — the rest of the flow stays untouched.
  function nidaLookup(nid) {
    var d = String(nid || '').replace(/\D/g, '');
    if (d.length !== 16 || !/^[1-3]/.test(d)) return null;
    var year = parseInt(d.slice(1, 5), 10);
    if (year < 1900 || year > new Date().getFullYear()) return null;
    var sexDigit = d.charAt(5);
    return {
      year: year,
      sex: sexDigit === '8' ? 'Male' : (sexDigit === '7' ? 'Female' : null)
    };
  }
  function applyNida() {
    var hint = el('scrRegNida');
    var info = nidaLookup(el('scrRegNid').value);
    if (!info) {
      hint.style.display = 'none';
      resetUpid();
      return;
    }
    // Pre-fill only what's still empty — never overwrite manual entries.
    if (!el('scrRegDobY').value) { el('scrRegDobY').value = String(info.year); syncDob(); }
    if (info.sex && !el('scrRegSex').value) {
      var b = document.querySelector('.scr-seg[data-for="scrRegSex"] button[data-val="' + info.sex + '"]');
      if (b) b.click();
    }
    hint.textContent = 'ID: born ' + info.year + (info.sex ? ' · ' + info.sex : '');
    hint.style.display = 'inline-block';
    refresh();
    // Our own register first. A patient already on file needs no registration
    // and no registry call — registering again would only hit the duplicate
    // guard in api/patients.php ("National ID already registered"), which is a
    // dead end for the person at the desk.
    findExistingByNid(el('scrRegNid').value);
  }

  /* ---- Already in the register? -------------------------------------------
     Searches the local register by national ID. Exactly one hit means the
     patient is on file: select them and move straight to the screening. No hit
     means this really is a new patient, so the NIDA lookup runs to fill the
     profile. More than one hit is a data problem, not something to guess at —
     the matches are listed so staff choose. */
  var existToken = 0;

  /* The "this client already exists" confirmation. Shows the matched record and
     waits for Continue — never advances on its own. */
  function showExistingPatient(r) {
    var box = el('scrFindResults');
    if (!box) { pickPatient(r); return; }

    var sex = (r.sex || '').charAt(0).toUpperCase();
    var meta = [r.patient_code || '', sex || '?', ageOf(r.date_of_birth), r.phone || '']
                 .filter(Boolean).join(' · ');

    box.innerHTML =
      '<div class="scr-exists" style="padding:12px 14px;border-left:4px solid #047857;' +
           'background:#ecfdf5;border-radius:8px;">' +
        '<div style="font-weight:700;color:#065f46;font-size:13px;margin-bottom:2px;">' +
          'This client already exists' +
        '</div>' +
        '<div style="font-size:12px;color:#334155;margin-bottom:8px;">' +
          'They are already in the register, so there is nothing to register again.' +
        '</div>' +
        '<div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">' +
          '<span class="scr-hava">' + esc(initialsOf(r.full_name)) + '</span>' +
          '<div><b style="font-size:13px;">' + esc(r.full_name || '') + '</b>' +
          '<div style="font-size:11px;color:#64748b;">' + esc(meta) + '</div></div>' +
        '</div>' +
        '<div style="display:flex;gap:8px;">' +
          '<button type="button" class="scr-btn scr-btn-main" id="scrExistGo">Continue to screening →</button>' +
          '<button type="button" class="scr-btn" id="scrExistCancel">Not this patient</button>' +
        '</div>' +
      '</div>';
    box.style.display = 'block';

    el('scrExistGo').addEventListener('click', function () {
      box.style.display = 'none';
      note('Continuing with ' + (r.full_name || 'this patient') + '.');
      pickPatient(r);
    });

    // Wrong match: clear the ID so staff can retype it, rather than leaving a
    // record on screen that is not the person in front of them.
    el('scrExistCancel').addEventListener('click', function () {
      box.style.display = 'none';
      existToken++;                       // drop any in-flight lookup
      el('scrRegNid').value = '';
      resetUpid();
      el('scrRegNida').style.display = 'none';
      err('');
      el('scrRegNid').focus();
    });
  }


  function findExistingByNid(nid) {
    var digits = String(nid || '').replace(/\D/g, '');
    if (digits.length !== 16) { resetUpid(); return; }

    var token = ++existToken;
    setUpidState('Checking register…');

    var path = 'worklist.php?q=' + encodeURIComponent(digits);
    var req = (typeof apiCall === 'function' && typeof API_BASE === 'string')
      ? apiCall('GET', API_BASE + '/' + path)
      : fetch('api/' + path, { credentials: 'same-origin' })
          .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, data: j }; }); });

    Promise.resolve(req).then(function (res) {
      if (token !== existToken) { return; }          // a newer ID was typed
      var body = (res && res.data && typeof res.data === 'object') ? res.data : null;
      var rows = (body && Array.isArray(body.data)) ? body.data : (Array.isArray(body) ? body : []);

      if (rows.length === 1) {
        setUpidState('Already registered', true);
        err('');
        // Confirm before moving on. Jumping straight to the screening hides
        // WHO was matched, and a National ID typed one digit wrong can land on
        // a real other patient — so the person at the desk sees the record and
        // presses Continue.
        showExistingPatient(rows[0]);
        return;
      }

      if (rows.length > 1) {
        setUpidState('Several matches');
        err('More than one patient carries this National ID. Pick the right record.');
        var box = el('scrFindResults');
        box.innerHTML = rows.slice(0, 10).map(function (r, i) {
          return '<div class="scr-hit" data-i="' + i + '">' +
            '<span class="scr-hava">' + esc(initialsOf(r.full_name)) + '</span>' +
            '<b>' + esc(r.full_name || '') + '</b>' +
            '<small>' + esc(r.patient_code || '') + ' · ' + esc((r.sex || '?').charAt(0)) +
            ' · ' + ageOf(r.date_of_birth) + '</small></div>';
        }).join('');
        box.style.display = 'block';
        Array.prototype.forEach.call(box.querySelectorAll('.scr-hit[data-i]'), function (hit) {
          hit.addEventListener('click', function () { pickPatient(rows[Number(hit.getAttribute('data-i'))]); });
        });
        return;
      }

      // Not on file → new patient, so fetch the profile from NIDA.
      citizenLookup(digits);
    }).catch(function () {
      if (token !== existToken) { return; }
      // Register check failed; still try NIDA so the form can be completed.
      citizenLookup(digits);
    });
  }

  /* ---- National registry lookup -------------------------------------------
     Calls api/citizen-lookup.php (the same HIE getCitizen call Medisoft makes
     in insurances/create_upids.php) and fills what the ID itself cannot carry.
     Only empty fields are written, so anything staff typed by hand survives. */
  var upidToken = 0;

  function setUpidState(text, good) {
    var chip = el('scrRegUpidState');
    if (!chip) return;
    if (!text) { chip.style.display = 'none'; chip.title = ''; return; }
    chip.title = '';
    chip.textContent = text;
    chip.className = 'scr-chip' + (good ? ' scr-good' : '');
    chip.style.display = 'inline-block';
    chip.style.marginLeft = '4px';
  }

  function resetUpid() {
    upidToken++;                       // abandon any in-flight lookup
    var f = el('scrRegUpid');
    if (f) { f.value = ''; delete f.dataset.temp; }
    setUpidState('');
  }

  function setIfEmpty(id, value) {
    var f = el(id);
    if (f && value && !String(f.value).trim()) { f.value = value; return true; }
    return false;
  }

  /* ---- "Other" ID documents -------------------------------------------
     National ID triggers a NIDA lookup that supplies a real UPID; Passport
     has its own number to key off. "Other" (no ID document, a foreign ID
     the registry can't look up, etc.) has neither, so there is nothing for
     staff to wait on. Generate clearly-marked temporary placeholders
     instead of blocking registration on a lookup that will never return —
     staff can still overwrite either field with a real value by hand.

     Format matches the temp-ID/UPID convention Medisoft's own registration
     screen uses for an "Unknown"/TEMPID document (hie/medisoft/app/views/js
     /registration.js, hie/medisoft/app/views/forms/fetch_citizen.php):
     YYMMDD-XXXX-XXXX — a 6-digit date prefix plus two independent 4-digit
     random groups, so a temp number from either system reads the same way
     to staff. hearts360 has no facility/fosa id or patients sequence handy
     client-side (Medisoft's server-side fallback keys its middle group off
     those), so both random groups here are plain random 4-digit numbers
     rather than a real facility id — a cosmetic difference only, since
     neither value is a real registry-issued NIDA or UPID either way. */
  function tempDatePrefix() {
    var d = new Date();
    return String(d.getFullYear()).slice(-2)
      + String(d.getMonth() + 1).padStart(2, '0')
      + String(d.getDate()).padStart(2, '0');
  }
  function tempRandGroup() {
    return String(Math.floor(1000 + Math.random() * 9000));
  }
  function genTempOtherId() {
    return tempDatePrefix() + '-' + tempRandGroup() + '-' + tempRandGroup();
  }
  function genTempUpid() {
    return tempDatePrefix() + '-' + tempRandGroup() + '-' + tempRandGroup();
  }
  function applyOtherDocDefaults() {
    var of = el('scrRegOther');
    if (of && !of.value.trim()) { of.value = genTempOtherId(); of.dataset.temp = '1'; }
    var uf = el('scrRegUpid');
    if (uf && !uf.value.trim()) {
      uf.value = genTempUpid();
      uf.dataset.temp = '1';
      uf.style.borderColor = '';
      setUpidState('Temporary — no NIDA record', true);
    }
  }
  // Switching away from "Other" drops any temp values it generated, so a
  // placeholder can't be silently carried into a National ID/Passport
  // submission if staff change the document type without noticing.
  function clearOtherDocDefaults() {
    var of = el('scrRegOther');
    if (of && of.dataset.temp) { of.value = ''; delete of.dataset.temp; }
    if (el('scrRegUpid').dataset.temp) { resetUpid(); }
  }

  function citizenLookup(nid) {
    var digits = String(nid || '').replace(/\D/g, '');
    if (digits.length !== 16) { resetUpid(); return; }

    var token = ++upidToken;
    setUpidState('Looking up…');

    // Go through apiCall like every other request in this file: a raw fetch()
    // omits the Authorization: Bearer header api.js attaches, so require_auth()
    // rejected it and the failure surfaced as a bare "Not found".
    var path = 'citizen-lookup.php?document_number=' + encodeURIComponent(digits);
    var req = (typeof apiCall === 'function' && typeof API_BASE === 'string')
      ? apiCall('GET', API_BASE + '/' + path)
      : fetch('api/' + path, { credentials: 'same-origin' })
          .then(function (r) {
            return r.json()
              .catch(function () { return null; })
              .then(function (j) { return { ok: r.ok && (!j || j.ok !== false), status: r.status, data: j, error: j && j.error }; });
          });

    Promise.resolve(req)
      .then(function (res) {
        if (token !== upidToken) { return; }      // a newer ID was typed
        // apiCall wraps the server JSON under .data; the fallback matches that.
        var body = (res && res.data && typeof res.data === 'object') ? res.data : null;
        var d = body && body.data ? body.data : null;

        if (!res || res.ok === false || !d) {
          // Say WHICH failure it was — "not found" and "not signed in" need
          // different actions from the person at the desk.
          var status = (res && res.status) || 0;
          var msg = (body && body.error) || (res && res.error) || '';
          var label;
          if (status === 401 || status === 403) { label = 'Sign in again'; }
          else if (status === 404)              { label = 'Not found'; }
          else if (status === 503)              { label = 'HIE not configured'; }
          else if (status === 502 || status === 504) { label = 'Registry unreachable'; }
          else if (msg)                         { label = msg.length > 28 ? msg.slice(0, 27) + '…' : msg; }
          else                                  { label = 'Lookup failed'; }
          setUpidState(label);
          var chip = el('scrRegUpidState');
          if (chip) { chip.title = msg || ('HTTP ' + status); }
          return;
        }

        // postNames is the given name, surName the family name.
        setIfEmpty('scrRegFirst', d.post_names);
        setIfEmpty('scrRegLast', d.surname);

        var sex = /^f/i.test(d.sex || '') ? 'Female' : (/^m/i.test(d.sex || '') ? 'Male' : '');
        if (sex && !el('scrRegSex').value) {
          var b = document.querySelector('.scr-seg[data-for="scrRegSex"] button[data-val="' + sex + '"]');
          if (b) b.click();
        }

        // Date of birth, carefully. The registry returns 1970-01-01 as a
        // placeholder when it holds no real birth date, and that would land in
        // the record as a genuine 1 January birthday — feeding age, CVD risk and
        // every age-banded report. So: skip the epoch placeholder, and skip any
        // date whose year contradicts the year encoded in the national ID.
        if (d.date_of_birth && /^\d{4}-\d{2}-\d{2}$/.test(d.date_of_birth)
            && d.date_of_birth !== '1970-01-01') {
          var parts = d.date_of_birth.split('-');
          var nidInfo = nidaLookup(el('scrRegNid').value);
          var yearAgrees = !nidInfo || String(nidInfo.year) === parts[0];
          if (yearAgrees) {
            if (!el('scrRegDobY').value) { el('scrRegDobY').value = parts[0]; }
            if (!el('scrRegDobM').value) { el('scrRegDobM').value = String(Number(parts[1])); }
            if (!el('scrRegDobD').value) { el('scrRegDobD').value = String(Number(parts[2])); }
            syncDob();
          }
        }

        // Address: reload the chain and preselect by name. Done as one pass so
        // sector/cell are looked up under the district the registry gave, not
        // under whatever district happened to be showing.
        var ds = el('scrRegDistrict');
        if (d.district && ds && !ds.dataset.touched) {
          loadDistricts(d.district, d.sector, d.cell, null);
        }

        var uf = el('scrRegUpid');
        if (uf) { uf.value = d.upid || ''; if (d.upid) { uf.style.borderColor = ''; } }
        setUpidState(d.upid ? 'From NIDA' : 'No UPID returned', !!d.upid);
        refresh();
      })
      .catch(function (e) {
        if (token !== upidToken) { return; }
        setUpidState('Registry unreachable');
        var chip = el('scrRegUpidState');
        if (chip) { chip.title = String((e && e.message) || e || ''); }
      });
  }

  /* Mark the field that blocked the save, so the message is not the only clue.
     Cleared on every attempt so an old highlight never lingers. */
  function clearInvalid() {
    ['scrRegFirst', 'scrRegLast', 'scrRegNid', 'scrRegUpid', 'scrRegPassport',
     'scrRegOther', 'scrRegDobY', 'scrRegDobM', 'scrRegDobD',
     'scrRegCountry', 'scrRegNat', 'scrRegDistrict', 'scrRegSector',
     'scrRegCell', 'scrRegVillage'].forEach(function (id) {
      var f = el(id);
      if (f) { f.style.borderColor = ''; }
    });
    var seg = document.querySelector('.scr-seg[data-for="scrRegSex"]');
    if (seg) { seg.style.outline = ''; }
  }

  function markInvalid(id) {
    var f = el(id);
    if (!f) { return; }
    f.style.borderColor = '#dc2626';
    try { f.focus({ preventScroll: false }); } catch (e) { f.focus(); }
  }

  function registerPatient() {
    err('');
    clearInvalid();

    var fn = el('scrRegFirst').value.trim(), ln = el('scrRegLast').value.trim();
    var sex = el('scrRegSex').value;
    var doc = el('scrRegDocType').value || 'nid';
    var nidV = el('scrRegNid').value.replace(/\D/g, '');

    // ---- Required before a patient may be created -------------------------
    // Identification document: the number for whichever type is selected.
    if (doc === 'nid') {
      if (!nidV) { err('National ID is required.'); markInvalid('scrRegNid'); return; }
      if (nidV.length !== 16) { err('National ID must be 16 digits.'); markInvalid('scrRegNid'); return; }
    } else if (doc === 'passport') {
      if (!el('scrRegPassport').value.trim()) { err('Passport number is required.'); markInvalid('scrRegPassport'); return; }
    } else {
      // "Other": no document number to type and no NIDA record to look one
      // up from, so fall back on the same temp placeholders the doc-type
      // switch already generates, in case this is reached some other way
      // (e.g. the field was cleared by hand after switching to "Other").
      applyOtherDocDefaults();
      if (!el('scrRegOther').value.trim()) { err('The other ID document number is required.'); markInvalid('scrRegOther'); return; }
    }

    // UPID: issued by NIDA for a National ID, and generated as a temporary
    // placeholder for "Other" above — only Passport can still land here empty.
    var upid = (el('scrRegUpid') && el('scrRegUpid').value.trim()) || '';
    if (!upid) {
      err(doc === 'nid'
        ? 'UPID is required. Enter the National ID and wait for the NIDA lookup to return it.'
        : 'UPID is required.');
      markInvalid('scrRegUpid');
      return;
    }

    if (!fn) { err('First name is required.'); markInvalid('scrRegFirst'); return; }
    if (!ln) { err('Last name is required.'); markInvalid('scrRegLast'); return; }

    if (!sex) {
      err('Select the sex.');
      var sseg = document.querySelector('.scr-seg[data-for="scrRegSex"]');
      if (sseg) { sseg.style.outline = '2px solid #dc2626'; }
      return;
    }

    // Date of birth: all three parts, not just the year. syncDob() defaults a
    // missing month/day to 01, which would silently record 1 January.
    if (!el('scrRegDobY').value) { err('Date of birth is required.'); markInvalid('scrRegDobY'); return; }
    if (!el('scrRegDobM').value) { err('Select the month of birth.'); markInvalid('scrRegDobM'); return; }
    if (!el('scrRegDobD').value) { err('Select the day of birth.'); markInvalid('scrRegDobD'); return; }
    syncDob();

    // ---- Address ----------------------------------------------------------
    if (!el('scrRegCountry').value.trim()) { err('Country of residence is required.'); markInvalid('scrRegCountry'); return; }
    if (!el('scrRegNat').value.trim())     { err('Nationality is required.'); markInvalid('scrRegNat'); return; }
    if (!el('scrRegDistrict').value)       { err('District is required.'); markInvalid('scrRegDistrict'); return; }
    if (!el('scrRegSector').value)         { err('Sector is required.'); markInvalid('scrRegSector'); return; }

    // Cell and village are required only when the database actually lists them
    // for the chosen parent. Blocking on a village the register does not hold
    // would make some patients impossible to enrol through no fault of staff —
    // hasOptions() tells the two cases apart.
    function hasOptions(id) {
      var sel = el(id);
      if (!sel || !sel.options) { return false; }
      for (var i = 0; i < sel.options.length; i++) {
        if (sel.options[i].value) { return true; }   // a real choice, not the placeholder
      }
      return false;
    }

    if (!el('scrRegCell').value) {
      err(hasOptions('scrRegCell')
        ? 'Cell is required.'
        : 'Select a sector first so the cell list can load.');
      markInvalid('scrRegCell');
      return;
    }
    if (!el('scrRegVillage').value && hasOptions('scrRegVillage')) {
      err('Village is required.');
      markInvalid('scrRegVillage');
      return;
    }

    var ncd = 'NCD' + (sex === 'Female' ? 'F' : 'M') + STATE.regDigits;
    var payload = {
      full_name: (fn + ' ' + ln).replace(/\s+/g, ' '),
      sex: sex,
      date_of_birth: el('scrRegDob').value,
      phone: el('scrRegPhone').value.trim() || undefined,
      national_id: doc === 'nid' ? (nidV || undefined) : undefined,
      passport_no: doc === 'passport' ? (el('scrRegPassport').value.trim() || undefined) : undefined,
      other_id: doc === 'other' ? (el('scrRegOther').value.trim() || undefined) : undefined,
      ncd_identifier: ncd,
      // Issued by the registry; blank when the lookup did not run or found nothing.
      upid: upid,
      // All required above, so send them plainly. Village stays conditional:
      // it is only mandatory when the database lists villages for that cell.
      country_of_residence: el('scrRegCountry').value.trim(),
      nationality: el('scrRegNat').value.trim(),
      province: el('scrRegProvince').value.trim() || undefined,
      district: el('scrRegDistrict').value,
      sector: el('scrRegSector').value,
      cell: el('scrRegCell').value,
      village: el('scrRegVillage').value || undefined,
      enrollment_date: new Date().toISOString().slice(0, 10)
    };
    var btn = el('scrRegSave');
    btn.disabled = true;
    btn.textContent = 'Registering…';
    var post = (typeof postBackend === 'function')
      ? postBackend('patients.php', payload)
      : fetch('api/patients.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin', body: JSON.stringify(payload) }).then(function (r) { return r.json(); });
    Promise.resolve(post).then(function (res) {
      btn.disabled = false;
      btn.textContent = '✚ Register & start screening';
      var body = (res && res.data && typeof res.data === 'object') ? res.data : res;
      if (!res || res.ok === false || !body || !body.id) {
        var emsg = (body && body.error) || (res && res.error) || 'Could not register the patient.';
        // The register already holds this ID — that is not a failure, it just
        // means someone got there first. Find them and carry on rather than
        // leaving staff at a dead end.
        if (/already registered|already exists/i.test(emsg)) {
          // findExistingByNid() shows the same confirmation card, so this path
          // asks before continuing too.
          err('');
          findExistingByNid(el('scrRegNid').value);
          return;
        }
        err(emsg);
        return;
      }
      STATE.opts.patientId = body.id;
      STATE.opts.patientCode = body.patient_code || null;
      STATE.opts.patientName = payload.full_name;
      STATE.opts.sex = sex;
      STATE.opts.dateOfBirth = payload.date_of_birth || null;
      el('scrRegPanel').classList.remove('on');
      setHeader();
      showStep(2); // profile registered → the screening appears
      refresh();
      if (typeof window.initPatientsData === 'function') { try { window.initPatientsData(); } catch (e) { /* no-op */ } }
      el('scrWeight').focus();
    }).catch(function () {
      btn.disabled = false;
      btn.textContent = '✚ Register & start screening';
      err('Could not register the patient — check connection.');
    });
  }

  function pickPatient(r) {
    STATE.opts.patientId = r.patient_id || r.id || null;
    STATE.opts.patientCode = r.patient_code || null;
    STATE.opts.patientName = r.full_name || null;
    STATE.opts.sex = r.sex || null;
    STATE.opts.dateOfBirth = r.date_of_birth || null;
    el('scrFindResults').style.display = 'none';
    el('scrFind').value = (r.full_name || '') + (r.patient_code ? ' (' + r.patient_code + ')' : '');
    setHeader();
    showStep(2); // profile confirmed → the screening appears
    refresh(); // recompute WC chip now that sex is known
    // Only clear a red error here — an informational note (e.g. "already
    // registered, continuing") is the reason we got to step 2 and should stay.
    var e = el('scrErr');
    if (e && e.style.color !== 'rgb(4, 120, 87)') { err(''); }
    el('scrWeight').focus();
  }
  function setHeader() {
    el('scrTitle').textContent = STATE.opts.patientName || STATE.opts.patientCode || 'Select a patient';
    el('scrAva').textContent = STATE.opts.patientName ? initialsOf(STATE.opts.patientName) : '🩺';
    el('scrSub').textContent = 'NCD Screening · ' +
      (STATE.opts.patientCode ? STATE.opts.patientCode + ' · ' : '') +
      (STATE.opts.sex ? STATE.opts.sex : 'sex unknown');
    var srcSel = el('scrSrc');
    if ([].some.call(srcSel.options, function (o) { return o.value === (STATE.opts.source || 'opd'); })) {
      srcSel.value = STATE.opts.source || 'opd';
    }
  }

  // Two-step flow: the profile (search/register) always precedes the screening.
  function showStep(step) {
    var one = step === 1;
    el('scrFindCard').style.display = one ? '' : 'none';
    el('scrStep2').style.display = one ? 'none' : '';
    el('scrSave').style.display = one ? 'none' : '';
    el('scrSummary').style.visibility = one ? 'hidden' : 'visible';
  }

  /* ------------------------------------------------------------------- save */
  function meetsAgeEligibility(sex, dob) {
    // Males 40+, Females 35+ for BP/BS screening
    if (!sex || !dob) return null;
    var birthDate = new Date(dob);
    if (isNaN(birthDate.getTime())) return null;
    var today = new Date();
    var age = today.getFullYear() - birthDate.getFullYear();
    var m = today.getMonth() - birthDate.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) { age--; }
    var isFemale = /female/i.test(sex);
    var minAge = isFemale ? 35 : 40;
    return age >= minAge;
  }

  function save() {
    if (STATE.saving) return;
    err('');
    var sys = num(el('scrSys')), dia = num(el('scrDia')), bs = num(el('scrBs'));
    if ((sys == null) !== (dia == null)) { err('Enter both systolic and diastolic.'); return; }
    if (sys == null && bs == null) { err('Enter at least a blood pressure or a blood sugar.'); return; }
    if (!STATE.opts.patientCode && !STATE.opts.patientId) { err('Search and select a patient first.'); return; }
    // Age eligibility check: males 40+, females 35+ for BP/BS screening
    if ((sys != null || bs != null) && STATE.opts.dateOfBirth) {
      var meetsAge = meetsAgeEligibility(STATE.opts.sex, STATE.opts.dateOfBirth);
      if (meetsAge === false) {
        var minAge = /female/i.test(STATE.opts.sex) ? 35 : 40;
        err('Age requirement not met. Only ' + (STATE.opts.sex || 'male/female').toLowerCase() + 
            ' clients aged ' + minAge + '+ years can be screened for blood pressure and blood sugar.');
        return;
      }
    }

    var payload = {
      patient_code: STATE.opts.patientCode || undefined,
      patient_id: STATE.opts.patientId || undefined,
      encounter_id: STATE.opts.encounterId || undefined,
      source: el('scrSrc').value || STATE.opts.source || 'opd',
      weight_kg: num(el('scrWeight')), height_cm: num(el('scrHeight')),
      waist_cm: num(el('scrWaist')), spo2: num(el('scrSpo2')),
      obesity_case_type: el('scrObSub').classList.contains('on') ? (el('scrObCase').value || undefined) : undefined,
      systolic_bp: sys, diastolic_bp: dia,
      blood_sugar_mg_dl: bs, glucose_test_method: bs != null ? el('scrGm').value : undefined,
      tobacco_smoking: el('scrTob').value || undefined,
      smoking_status: el('scrTob').value === 'true' ? (el('scrSmokeStatus').value || undefined) : undefined,
      smoking_duration: el('scrTob').value === 'true' ? (el('scrSmokeDur').value || undefined) : undefined,
      alcohol_drinking: el('scrAlc').value || undefined,
      alcohol_level: el('scrAlc').value === 'true' ? (el('scrAlcLevel').value || undefined) : undefined,
      alcohol_duration: el('scrAlc').value === 'true' ? (el('scrAlcDur').value || undefined) : undefined,
      urination_problem: el('scrUrination').value || undefined,
      chronic_history: el('scrHist').value || undefined,
      chronic_cancer: el('scrHist').value === 'true' ? (el('scrHxCancer').value || undefined) : undefined,
      chronic_hiv: el('scrHist').value === 'true' ? (el('scrHxHiv').value || undefined) : undefined,
      chronic_kidney: el('scrHist').value === 'true' ? (el('scrHxKidney').value || undefined) : undefined,
      chronic_liver: el('scrHist').value === 'true' ? (el('scrHxLiver').value || undefined) : undefined,
      chronic_respiratory: el('scrHist').value === 'true' ? (el('scrHxResp').value || undefined) : undefined,
      chronic_other_cvd: el('scrHist').value === 'true' ? (el('scrHxCvd').value || undefined) : undefined,
      htn_case_type: el('scrHtnCase').value || undefined,
      on_htn_medication: el('scrHtnMed').value || undefined,
      dm_case_type: el('scrDmCase').value || undefined,
      on_dm_medication: el('scrDmMed').value || undefined,
      referred: el('scrRef').checked,
      referred_to: el('scrRef').checked ? (el('scrRefTo').value || undefined) : undefined,
      notes: el('scrNotes').value || undefined,
      book_confirmation: el('scrBook').checked,
      confirmation_date: el('scrBookDate').value || undefined
    };

    STATE.saving = true;
    el('scrSave').disabled = true;
    el('scrSave').textContent = 'Saving…';

    var post = (typeof postBackend === 'function')
      ? postBackend('screenings.php', payload)
      : fetch('api/screenings.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin', body: JSON.stringify(payload) }).then(function (r) { return r.json(); });

    Promise.resolve(post).then(function (res) {
      STATE.saving = false;
      el('scrSave').disabled = false;
      el('scrSave').textContent = '💾 Save screening';
      // apiCall/postBackend wrap the server JSON under .data; raw fetch returns it flat.
      var body = (res && res.data && typeof res.data === 'object') ? res.data : res;
      if (!res || res.ok === false) { err(errWithMissing(res, body)); return; }
      // Require a confirmed session_id: postBackend returns a silent {ok:true}
      // fallback when the endpoint errors, which must NOT read as success.
      if (!body || (!body.session_id && !body.duplicate)) {
        err(errWithMissing(res, body)); return;
      }
      showResult(body);
      // A raised result changes the worklist confirmation cohorts — refresh live.
      if (typeof window.initWorklistData === 'function') { try { window.initWorklistData(); } catch (e) { /* no-op */ } }
      if (typeof STATE.opts.onComplete === 'function') { try { STATE.opts.onComplete(body); } catch (e) { /* no-op */ } }
    }).catch(function () {
      STATE.saving = false;
      el('scrSave').disabled = false;
      el('scrSave').textContent = '💾 Save screening';
      err('Save failed — check connection.');
    });
  }

  function doneRow(label, status, note, apptId) {
    if (!status) return '';
    return '<div class="scr-done-row"><b>' + label + '</b>' +
      '<span class="scr-chip ' + chipTone(status) + '">' + esc(status) + '</span>' +
      (note ? '<small>' + esc(note) + '</small>' : '') +
      (apptId ? '<span class="scr-done-appt">📅 Confirmation booked</span>' : '') + '</div>';
  }
  function showResult(res) {
    var box = el('scrResult');
    var when = el('scrBookDate').value;
    box.innerHTML =
      '<div class="scr-done-ico">✓</div>' +
      '<h3>Screening saved</h3>' +
      '<div class="scr-done-sub">' + esc(STATE.opts.patientName || STATE.opts.patientCode || '') +
        ((res.bp && res.bp.appointment_id) || (res.bs && res.bs.appointment_id)
          ? ' · confirmation visit on ' + esc(when || '(scheduled)') : '') + '</div>' +
      '<div class="scr-done-rows">' +
        (res.bp ? doneRow('Blood pressure', res.bp.status, res.bp.recommendation, res.bp.appointment_id) : '') +
        (res.bs ? doneRow('Blood sugar', res.bs.status, res.bs.recommendation, res.bs.appointment_id) : '') +
        (res.bmi != null ? doneRow('BMI · ' + res.bmi, res.bmi_status, null, null) : '') +
        doneRow('Waist circumference', res.wc_status, null, null) +
        doneRow('SpO₂', res.spo2_status, null, null) +
        (res.urination_refer ? doneRow('Cancer info', 'Refer', 'Refer to health facility for further investigations', null) : '') +
      '</div>';
    el('scrFormBody').style.display = 'none';
    box.style.display = 'block';
    el('scrSummary').style.display = 'none';
    el('scrSave').style.display = 'none';
    el('scrCancel').textContent = 'Close';
    el('scrCancel').classList.remove('scr-btn-ghost');
    el('scrCancel').classList.add('scr-btn-main');
  }

  /* ------------------------------------------------------------- open/close */
  function reset() {
    ['scrWeight', 'scrHeight', 'scrWaist', 'scrSys', 'scrDia', 'scrBs', 'scrSpo2', 'scrNotes', 'scrRefTo'].forEach(function (id) { el(id).value = ''; });
    ['scrTob', 'scrAlc', 'scrHtnCase', 'scrHtnMed', 'scrDmCase', 'scrDmMed',
     'scrObCase', 'scrSmokeStatus', 'scrSmokeDur', 'scrAlcLevel', 'scrAlcDur', 'scrUrination', 'scrHist',
     'scrHxCancer', 'scrHxHiv', 'scrHxKidney', 'scrHxLiver', 'scrHxResp', 'scrHxCvd'].forEach(function (id) { el(id).value = ''; });
    el('scrGm').value = 'random';
    syncSegments();
    el('scrBmi').textContent = '—';
    el('scrBmiHint').style.display = '';
    el('scrRef').checked = false;
    el('scrRefTo').style.display = 'none';
    var d = new Date(); d.setDate(d.getDate() + 7);
    el('scrBookDate').value = d.toISOString().slice(0, 10);
    STATE.urgency = null;
    applyFollowUp('none');
    STATE.urgency = 'none';
    el('scrResult').style.display = 'none';
    el('scrResult').innerHTML = '';
    el('scrFormBody').style.display = '';
    el('scrSummary').style.display = '';
    el('scrSave').style.display = '';
    el('scrCancel').textContent = 'Cancel';
    el('scrCancel').classList.add('scr-btn-ghost');
    el('scrCancel').classList.remove('scr-btn-main');
    el('scrFind').value = '';
    el('scrFindResults').style.display = 'none';
    ['scrRegFirst', 'scrRegLast', 'scrRegDob', 'scrRegDobY', 'scrRegDobM', 'scrRegDobD', 'scrRegPhone', 'scrRegNid', 'scrRegUpid', 'scrRegSex', 'scrRegPassport', 'scrRegOther',
     'scrRegCell', 'scrRegVillage'].forEach(function (id) { el(id).value = ''; delete el(id).dataset.temp; });
    el('scrRegCountry').value = 'Rwanda';
    el('scrRegNat').value = 'Rwanda';
    delete el('scrRegDistrict').dataset.touched;
    el('scrRegProvince').value = 'Kigali City';
    // Rebuild the address chain from the database (districts → sectors → cells
    // → villages). Falls back to the static district/sector lists if the
    // endpoint is unreachable, so the form still works offline.
    el('scrRegDistrict').value = 'Gasabo';
    el('scrRegSector').innerHTML = sectorOptions('Gasabo', 'Kinyinya');
    locPlaceholder('scrRegCell', '— select sector first —');
    locPlaceholder('scrRegVillage', '— select cell first —');
    loadDistricts('Gasabo');
    el('scrRegDocType').value = 'nid';
    el('scrRegNida').style.display = 'none';
    resetUpid();
    el('scrRegPanel').classList.remove('on');
    el('scrNewBtn').textContent = '➕ Register new patient';
    STATE.regDigits = String(Math.floor(100000 + Math.random() * 900000));
    syncSegments(); // scrRegSex cleared after the earlier sync — re-sync its buttons
    err('');
    document.querySelectorAll('#scrOverlay .scr-fchip').forEach(function (c) { c.style.display = 'none'; });
    var bmiChip = el('chip-scrBmi'); if (bmiChip) bmiChip.style.display = 'none';
    document.querySelectorAll('#scrOverlay .scr-alert, #scrOverlay .scr-sub').forEach(function (c) { c.classList.remove('on'); });
    el('scrUrinNote').style.display = 'none';
    el('scrSummary').innerHTML = '<span class="scr-sumlbl">Status</span><span class="scr-chip">Enter measurements…</span>';
  }

  // Confirms a patient_code actually links to a real hearts360 patient record
  // before letting anyone fill in vitals for it — GET api/screenings.php runs
  // the exact same resolve_patient_id() lookup (and its Medisoft-NCD-enrolled
  // auto-sync) that POSTing a screening would, so this cannot disagree with
  // the save. See project notes, 2026-09-19: entry points that inherit a
  // patient identity from a chart (the "Screen again" button, #patientModal)
  // were letting staff fill in an entire screening only to have it rejected
  // at save time with a generic "Missing required fields" — this checks
  // first instead, so an unlinked patient is caught before any typing.
  function checkPatientResolves(code) {
    if (!code) return Promise.resolve({ resolved: false, medisoft: null });
    return fetch('api/screenings.php?patient_code=' + encodeURIComponent(code) + '&limit=1', { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (body) {
        return { resolved: !!(body && body.patient_resolved), medisoft: (body && body.medisoft_lookup) || null };
      })
      .catch(function () { return { resolved: true, medisoft: null }; }); // network hiccup: fail open rather than block screening
  }

  // Drops the person into "Register new patient" with whatever we already
  // know pre-filled, instead of a blank search box — they came here via an
  // existing chart, so re-typing a name (or a National ID Medisoft already
  // has on file) would be busywork.
  function offerRegistrationFor(opts, medisoft) {
    showStep(1);
    el('scrFindResults').style.display = 'none';
    note((opts.patientName || 'This patient') + ' isn’t linked to a hearts360 record yet — complete the profile below, then continue to screening.');
    el('scrRegPanel').classList.add('on');
    el('scrNewBtn').textContent = '🔍 Search instead';
    var parts = String(opts.patientName || '').trim().split(/\s+/);
    if (parts.length && parts[0]) {
      el('scrRegFirst').value = parts[0];
      el('scrRegLast').value = parts.slice(1).join(' ');
    }
    if (medisoft && medisoft.nida) {
      // Run the National ID through the exact same pipeline a person typing
      // it would trigger (applyNida): decodes DOB/sex from the ID itself,
      // confirms it isn't already on file locally, then pulls UPID + address
      // from the live NIDA registry — so this is never a stale copy of a
      // UPID Medisoft cached earlier, and sex comes from the ID rather than
      // needing opts.sex at all.
      el('scrRegNid').value = medisoft.nida;
      applyNida();
    } else if (opts.sex) {
      var b = document.querySelector('.scr-seg[data-for="scrRegSex"] button[data-val="' + opts.sex + '"]');
      if (b) b.click();
    }
    refresh();
    setTimeout(function () {
      (medisoft && medisoft.nida) ? el('scrRegUpid').focus() : (parts.length && parts[0] ? el('scrRegNid') : el('scrRegFirst')).focus();
    }, 30);
  }

  function open(opts) {
    build();
    STATE.opts = opts || {};
    STATE.opts.sex = normalizeSex(STATE.opts.sex);
    reset();
    var hasPatient = !!(STATE.opts.patientCode || STATE.opts.patientId);
    // A patientId already names a confirmed hearts360 record (search-select,
    // or a just-completed registration) — trust it. A bare patientCode from
    // an inherited chart hasn't been confirmed to resolve, so verify first.
    var needsCheck = hasPatient && !STATE.opts.patientId;
    // Profile first: without a patient the modal shows ONLY the search/register
    // step; the screening form appears once the person is selected or registered.
    showStep(needsCheck ? 1 : (hasPatient ? 2 : 1));
    setHeader();
    el('scrOverlay').classList.add('open');
    STATE.open = true;
    if (needsCheck) {
      el('scrFindResults').innerHTML = '<div class="scr-hit"><small>Checking patient record…</small></div>';
      el('scrFindResults').style.display = 'block';
      var code = STATE.opts.patientCode, capturedOpts = STATE.opts;
      checkPatientResolves(code).then(function (result) {
        if (!STATE.open || STATE.opts !== capturedOpts) return; // closed, or superseded by a newer open()
        if (result.resolved) {
          showStep(2);
          setTimeout(function () { el('scrWeight').focus(); }, 30);
        } else {
          offerRegistrationFor(capturedOpts, result.medisoft);
        }
      });
    } else {
      setTimeout(function () { (hasPatient ? el('scrWeight') : el('scrFind')).focus(); }, 50);
    }
  }
  function close() {
    var o = el('scrOverlay');
    if (o) o.classList.remove('open');
    STATE.open = false;
  }

  /* ------------------------------------------- global launch-button binding */
  document.addEventListener('click', function (e) {
    var btn = e.target.closest ? e.target.closest('[data-action="open-screening-modal"]') : null;
    if (!btn) return;
    e.preventDefault();
    // Patient identity: explicit data-attributes win. The patient-modal context
    // (lastPatientCode / row / #m-sub) is ONLY trusted for buttons living inside
    // #patientModal — a standalone launcher (e.g. Worklist header) must open in
    // patient-search mode, not inherit stale/template values like "MS-204881".
    var inPatientModal = !!btn.closest('#patientModal');
    var code = btn.getAttribute('data-patient-code') || null;
    var name = btn.getAttribute('data-patient-name') || null;
    var sex = btn.getAttribute('data-patient-sex') || null;
    if (!code && inPatientModal) {
      // modals.js lastPatientCode only matches MS-xxxx codes, but the imported
      // cohort uses numeric Medisoft codes (e.g. "879") — parse the row too.
      var row = window.lastPatientRow || null;
      var idText = (row && row.querySelector('.id') ? row.querySelector('.id').textContent : '') ||
                   (document.getElementById('m-sub') ? document.getElementById('m-sub').textContent : '');
      var codeMatch = idText.match(/\bMS-\d+\b/i) || idText.match(/\b\d{2,}\b/);
      code = window.lastPatientCode || (codeMatch && codeMatch[0]) || null;
      name = name || window.lastPatientName || null;
      if (!sex) {
        // Patients-page row layout: sex/age column at index 2 ("F · 66").
        var sexCell = row && row.children && row.children[2] ? row.children[2].textContent : '';
        var sexMatch = (sexCell.match(/\b(Female|Male)\b/i) || sexCell.match(/(^|\s)(F|M)\b/) || [])[0];
        if (sexMatch) sex = /f/i.test(sexMatch) ? 'Female' : 'Male';
      }
    }
    open({
      patientCode: code,
      patientName: name,
      sex: sex,
      source: btn.getAttribute('data-source') || 'opd'
    });
  });

  window.ScreeningModal = { open: open, close: close };
})();
