/* =============================================================================
   paper-form.js - the MoH "Consultation Form for Family Planning" on screen,
   in print and as PDF
   -----------------------------------------------------------------------------
   Renders the official 2-page paper form (Republic of Rwanda, Ministry of
   Health) filled from either
     - the consultation that is open on the page  -> FP_PAPER.openFromPage()
     - a consultation saved in the database        -> FP_PAPER.openRecord(id)
   in a modal, with Print and Save as PDF (both go through the browser's
   print dialog on a clean, self-contained copy of the form - "Save as PDF"
   is the destination there).

   Data comes from api/paperform.php (client identification with residence
   resolved from the host lookups, facility header, provider, saved answers,
   lab results, follow-up visits). In the standalone demo copy the page
   alone feeds the form.

   The layout follows the paper cell for cell: identification block,
   reproductive history + previous utilization, the 33-criterion eligibility
   matrix with Y/N, key, additional exams, conclusion, provider + signature,
   checking and follow-up table.
   ============================================================================= */

(function () {
  'use strict';

  const $ = id => document.getElementById(id);
  const esc = v => (typeof fpEsc === 'function') ? fpEsc(v == null ? '' : v) : String(v == null ? '' : v);
  const fd = iso => {
    if (!iso || iso === '-') return '';
    const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(iso).trim());
    return m ? m[3] + '/' + m[2] + '/' + m[1] : String(iso);
  };
  const live = () => window.FP_API && FP_API.mode !== 'static';

  /* ---- the sheet's own CSS (also used by the print copy) ------------------ */
  const SHEET_CSS = `
.fp-sheet { font-family: Calibri, "Segoe UI", Arial, sans-serif; color: #111; background: #fff; }
.fp-sheet * { box-sizing: border-box; }
.fp-page { width: 210mm; min-height: 296mm; padding: 7mm 9mm 8mm; margin: 0 auto; background: #fff; position: relative; }
.fp-page + .fp-page { page-break-before: always; break-before: page; }
.fp-sheet table { border-collapse: collapse; width: 100%; table-layout: fixed; }
.fp-sheet td, .fp-sheet th { border: 1px solid #222; padding: 0.9mm 1.4mm; font-size: 8.6pt; vertical-align: top; text-align: left; line-height: 1.22; }
.fp-sheet th { font-weight: 700; text-align: center; }
.fp-sheet .v { font-family: "Segoe UI", Arial, sans-serif; font-weight: 700; color: #0b3d91; }
.fp-sheet .lbl { color: #222; }
.fp-sheet .mini { font-size: 8pt; }
.fp-head { display: flex; justify-content: flex-start; align-items: center; margin-bottom: 1.5mm; }
.fp-head .left { display: flex; align-items: center; gap: 3mm; text-align: center; font-weight: 700; font-size: 8.5pt; line-height: 1.25; }
.fp-head .crest { width: 14mm; height: 14mm; border: 1px solid #999; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 6pt; color: #888; flex: 0 0 auto; }
.fp-head .right { text-align: center; font-size: 8pt; color: #555; width: 42mm; }
.fp-head .right .facility { font-weight: 700; color: #111; font-size: 9pt; }
.fp-title { text-align: center; font-weight: 700; font-size: 12pt; margin: 0.5mm 0 2mm; letter-spacing: 0.2px; }
.fp-id td { height: 7mm; }
.fp-boxes { display: inline-flex; gap: 2mm; margin: 1mm 0; }
.fp-box { display: inline-flex; align-items: center; justify-content: center; width: 8mm; height: 6mm; border: 1px solid #222; font-weight: 700; font-size: 9pt; }
.fp-box.on { background: #0b3d91; color: #fff; }
.fp-opt { padding: 0 0.6mm; }
.fp-opt.on { font-weight: 700; color: #0b3d91; text-decoration: underline; border: 1px solid #0b3d91; border-radius: 2mm; padding: 0 1.2mm; }
.fp-cb { display: inline-block; width: 4mm; height: 4mm; border: 1px solid #222; vertical-align: middle; margin-left: 2mm; text-align: center; line-height: 3.6mm; font-size: 8pt; font-weight: 700; color: #0b3d91; }
.fp-instr { border: 1px solid #222; border-bottom: 0; padding: 0.8mm 2mm; font-size: 8pt; line-height: 1.25; }
.fp-instr b { font-weight: 700; }
.fp-mec th, .fp-mec td { padding: 0.35mm 0.8mm; font-size: 7.9pt; line-height: 1.15; }
.fp-mec th { font-size: 7.6pt; }
.fp-mec td.c { text-align: center; }
.fp-mec td.yn { text-align: center; font-weight: 700; }
.fp-mec td.yn.y { background: #ffe9a8; color: #7a4b00; }
.fp-mec td.yn.n { color: #0b3d91; }
.fp-mec tr.sec td { font-weight: 700; background: #f3f3f3; }
.fp-mec tr.hit td { background: #fff7dd; }
.fp-mec tr.hit td.no { background: #ffd4d4; }
.fp-mec tr.hit td.cau { background: #fff0b8; }
.fp-key { font-size: 8pt; line-height: 1.35; padding: 1.5mm 2mm; border: 1px solid #222; border-top: 0; }
.fp-sec { font-weight: 700; font-size: 9.5pt; margin: 3mm 0 1.2mm; }
.fp-exams td { height: 7mm; }
.fp-concl td { height: 8mm; }
.fp-concl td.k { width: 60mm; font-weight: 700; }
.fp-sign { display: grid; grid-template-columns: 1.1fr 1.3fr 0.8fr; gap: 2mm 4mm; margin: 2.5mm 0 1mm; font-size: 9pt; }
.fp-sign div { padding: 1mm 0; border-bottom: 1px dotted #555; }
.fp-sign .sigbox { border: 1px solid #222; height: 14mm; grid-row: span 2; display: flex; align-items: flex-end; padding: 1mm 2mm; color: #777; font-size: 8pt; }
.fp-fu th, .fp-fu td { font-size: 7.6pt; padding: 0.7mm 0.8mm; overflow-wrap: break-word; }
.fp-fu td { height: 8mm; }
.fp-fu .v { font-weight: 600; font-size: 7.4pt; }
.fp-foot { position: absolute; bottom: 4mm; left: 10mm; right: 10mm; display: flex; justify-content: space-between; font-size: 7.5pt; color: #666; }
.fp-empty { color: #bbb; font-weight: 400; }
.fp-sheet tbody tr, .fp-sheet tbody tr:hover { background: transparent; cursor: default; }
`;

  /* ---- data model ---------------------------------------------------------- */
  const EDU_BOX = v => {
    const s = String(v || '').toLowerCase();
    if (!s) return '';
    if (s.indexOf('none') === 0 || s === 'ne') return 'NE';
    if (s.indexOf('prim') === 0) return 'P';
    if (s.indexOf('sec') === 0) return 'S';
    if (s.indexOf('univ') === 0 || s.indexOf('tert') === 0 || s === 'u') return 'U';
    return '';
  };
  const methodFull = key => {
    if (!key) return '';
    const c = (window.METHOD_COLS || []).find(x => x.key === key);
    if (c) return c.full;
    const fam = { pill: 'Pills', inject: 'Injectables', implant: 'Implants', iud: 'IUD', condom: 'Barrier methods', natural: 'Natural method', perm: 'Vasectomy / Tubal ligation' };
    return fam[key] || key;
  };

  /* "Injectables - DMPA-SC (Sayana Press)": the product the HMIS form splits by (injectables, implants, condoms) */
  const PRODUCTS = { inj: { depo: 'Depo-Provera', dmpasc: 'DMPA-SC (Sayana Press)', nor: 'Noristerat' },
                     imp: { implanon: 'Implanon NXT', jadelle: 'Jadelle' }, bar: { male: 'Male condoms', female: 'Female condoms' } };
  function withProduct(label, key, product, productLabel) {
    if (!label) return label;
    const p = productLabel || ((PRODUCTS[key] || {})[product] || '');
    return p && label.indexOf(p) < 0 ? label + ' - ' + p : label;
  }

  /* Eligible methods recomputed from the Y/N answers (saved consultations
     that predate the eligible-methods text, or a nurse who cleared it). */
  function eligibleFromAnswers(elig) {
    const keys = Object.keys(elig || {});
    if (!keys.length || !window.FP_ELIGIBILITY_MATRIX || !window.METHOD_COLS) return [];
    const out = [];
    METHOD_COLS.forEach(c => {
      let ok = true, caution = false;
      FP_ELIGIBILITY_MATRIX.forEach(r => {
        if (elig[r.no] !== 'Y') return;
        const cell = r[c.key];
        if (cell === '-' || cell === 'na') ok = false; else if (cell === '(-)') caution = true;
      });
      if (ok) out.push(c.full + (caution ? ' (caution)' : ''));
    });
    return out;
  }

  /* Build the model from a field getter (page controls OR the saved
     form_data map - both are keyed by the control id) plus context. */
  function buildModel(get, ctx, extra) {
    ctx = ctx || {}; extra = extra || {};
    const client = ctx.client || {};
    const res = client.residence || {};
    const v = id => { const x = get(id); return (x == null || x === '-' || x === '-- Select --') ? '' : String(x); };
    const prevUsed = v('prev-util') || v('prev-util-2');
    const prevMethod = v('prev-method') || v('prev-method-2');
    const prevBy = v('prev-used-by') || v('prev-used-by-2');
    const chosenKey = v('chosen-method') || extra.chosenMethod || '';
    const offeredKey = v('method-offered') || extra.methodOffered || '';
    const eligText = v('eligible-methods-text');
    return {
      facility: ctx.facility || { province: '', districtHospital: '', healthFacility: (!live() ? 'Kinyinya Health Center' : '') },
      consultDate: v('consult-date') || extra.consultDate || '',
      formNo: client.upid || extra.upid || '',
      client: {
        name: client.name || extra.name || '',
        sex: client.sex || extra.sex || '',
        birthDate: client.birthDate || '',
        age: client.age != null ? client.age : (extra.age || ''),
        phone: v('visit-phone') || client.phone || extra.phone || '',
        residence: { province: res.province || '', district: res.district || '', sector: res.sector || '', cell: res.cell || '', village: res.village || '', address: res.address || '' },
        marital: v('marital-status') || client.maritalStatus || '',
        education: v('edu-level') || client.educationLevel || '',
        profession: v('profession') || client.profession || ''
      },
      repro: {
        gravidity: v('obs-gravidity'), parity: v('obs-parity'), alive: v('obs-children-alive'), died: v('obs-children-died'),
        desired: v('obs-desired-children'), lastDelivery: v('obs-last-delivery'), lastAbortion: v('obs-last-abortion'), lmp: v('obs-lmp'),
        spacing: v('obs-birth-spacing'), limitation: v('obs-birth-limitation'), desiredMethod: v('obs-desired-method'),
        pregnancy: v('pregnancy-status'), breastfeeding: v('breastfeeding')
      },
      prev: {
        used: prevUsed, method: prevMethod, by: prevBy,
        duration: v('prev-duration') || v('prev-duration-2'), stopped: v('prev-stopped') || v('prev-stopped-2'),
        reason: v('prev-reason') || v('prev-reason-2')
      },
      vitals: { weight: v('vs-weight'), bpSys: v('vs-bp-sys'), bpDia: v('vs-bp-dia'), bmi: v('vs-bmi') },
      elig: extra.elig || {},
      exams: extra.exams || [],
      conclusion: {
        chosen: extra.chosenLabel || withProduct(methodFull(chosenKey), chosenKey, v('method-product'), extra.productLabel),
        offered: extra.offeredLabel || withProduct(methodFull(offeredKey), offeredKey, offeredKey && offeredKey === chosenKey ? v('method-product') : '', offeredKey && offeredKey === chosenKey ? extra.productLabel : ''),
        eligible: eligText ? eligText.split('|').map(s => s.trim()).filter(Boolean) : ((extra.eligibleList && extra.eligibleList.length) ? extra.eligibleList : eligibleFromAnswers(extra.elig || {})),
        prescriptionDate: v('method-init-date') || extra.methodInitDate || '',
        firstAppt: v('first-appt-date') || extra.firstApptDate || '',
        caution: v('method-caution-note') || ''
      },
      provider: ctx.provider || extra.provider || { name: '', qualification: '' },
      followups: extra.followups || [],
      printedAt: ctx.printedAt || ''
    };
  }

  /* From the consultation page that is open */
  function modelFromPage(ctx) {
    /* 28 Nov 2026: what is already saved for this visit (ctx.consultation, from paperform.php) fills every
       field and answer the open page does not hold - a value on the page always wins. */
    const saved = (ctx && ctx.consultation) || null;
    const sf = (saved && saved.fields) || {};
    const fromSaved = id => (sf[id] === true ? 'Yes' : (sf[id] === false || sf[id] == null ? '' : sf[id]));
    const get = id => {
      const el = $(id);
      let v = '';
      if (el) v = el.type === 'checkbox' ? (el.checked ? 'Yes' : '') : el.value;
      if (v === '' || v == null || v === '-' || v === '-- Select --') v = fromSaved(id);
      return v;
    };
    const elig = Object.assign({}, (saved && saved.eligibility) || {});
    /* a completed consultation prints the Y/N answers it was completed with; otherwise the page's answers win */
    const completed = !!(saved && saved.status === 'completed');
    const useSavedElig = completed && Object.keys(saved.eligibility || {}).length > 0;
    const ans = (!useSavedElig && typeof getEligAnswers === 'function') ? getEligAnswers() : {};
    Object.keys(ans).forEach(k => { if (ans[k] && ans[k].val) elig[k] = ans[k].val; });

    const exams = [];
    document.querySelectorAll('#exam-results-body tr:not(.no-data)').forEach(tr => {
      const c = [...tr.querySelectorAll('td')].map(td => { const i = td.querySelector('input,select,textarea'); return i ? i.value : td.textContent.trim(); });
      if (c[2] || c[3]) exams.push({ date: c[1] || '', exam: c[2] || '', result: c[3] || '' });
    });
    if (window.FP_LABS && typeof FP_LABS.snapshotRows === 'function') {
      FP_LABS.snapshotRows().forEach(r => exams.push({ date: get('consult-date'), exam: r[0], result: r[1] === 'pending' ? '' : r[1] }));
    }
    if (saved && saved.rows) {
      (saved.rows.exam_result || []).forEach(r => { if ((r[2] || r[3]) && !exams.some(e => e.exam === r[2])) exams.push({ date: r[1] || '', exam: r[2] || '', result: r[3] || '' }); });
      (saved.rows.lab || []).forEach(r => { if (!exams.some(e => e.exam === r[0])) exams.push({ date: saved.date, exam: r[0], result: r[1] === 'pending' ? '' : r[1] }); });
    }
    (ctx && ctx.labs || []).forEach(l => { if (!exams.some(e => e.exam === l.exam)) exams.push(l); });

    const followups = [];
    document.querySelectorAll('#fu-list-body tr:not(.no-data)').forEach(tr => {
      const c = [...tr.querySelectorAll('td')].map(td => td.textContent.trim());
      followups.push({ date: c[1], practitioner: c[2], weight: c[3], bp: c[4], gyn: c[5], observations: c[6], method: c[7], next: c[8] });
    });
    (ctx && ctx.followups || []).forEach(f => { if (!followups.some(x => fd(x.date) === fd(f.date) && x.method === f.method)) followups.push(f); });

    const sexAge = $('consult-client-sex-age')?.textContent || '';
    const extra = {
      elig, exams, followups,
      name: $('consult-client-name')?.textContent || '',
      upid: $('consult-client-upid')?.textContent || '',
      sex: /female/i.test(sexAge) ? 'F' : (/male/i.test(sexAge) ? 'M' : ''),
      age: (/(\d+)\s*yrs/.exec(sexAge) || [])[1] || '',
      phone: $('consult-client-phone')?.textContent || '',
      eligibleList: ((typeof CONSULT_VERDICTS !== 'undefined' && CONSULT_VERDICTS) || []).filter(x => x.eligible).map(x => x.full + (x.caution ? ' (caution)' : '')),
      provider: (window.FP_SESSION_USER && { name: FP_SESSION_USER.name || '', qualification: FP_SESSION_USER.post || '' }) || null,
      consultDate: (saved && saved.date) || '', chosenMethod: (saved && saved.chosenMethod) || '', methodOffered: (saved && saved.methodOffered) || '',
      /* a completed consultation prints the method it was completed with (same rule as the Y/N answers) */
      chosenLabel: (completed && saved.chosenLabel) || '', offeredLabel: (completed && saved.offeredLabel) || '',
      productLabel: ($('method-product') && $('method-product').value && $('method-product').selectedOptions[0]) ? $('method-product').selectedOptions[0].text : '',
      methodInitDate: (saved && saved.methodInitDate) || '', firstApptDate: (saved && saved.firstApptDate) || ''
    };
    if (extra.name === 'No client selected') extra.name = '';
    if (extra.upid === '-') extra.upid = '';
    return buildModel(get, ctx, extra);
  }

  /* From a saved consultation (api/paperform.php?id=) */
  function modelFromRecord(rec) {
    const c = rec.consultation || {};
    const f = c.fields || {};
    const get = id => (f[id] === true ? 'Yes' : (f[id] === false ? '' : (f[id] == null ? '' : f[id])));
    const exams = [];
    ((c.rows || {}).exam_result || []).forEach(r => { if (r[2] || r[3]) exams.push({ date: r[1] || '', exam: r[2] || '', result: r[3] || '' }); });
    ((c.rows || {}).lab || []).forEach(r => exams.push({ date: c.date, exam: r[0], result: r[1] === 'pending' ? '' : r[1] }));
    (rec.labs || []).forEach(l => {
      const i = exams.findIndex(e => e.exam === l.exam);
      if (i < 0) exams.push(l); else if (l.result && !exams[i].result) exams[i].result = l.result;
    });
    return buildModel(get, rec, {
      elig: c.eligibility || {}, exams, followups: rec.followups || [],
      consultDate: c.date, chosenMethod: c.chosenMethod, methodOffered: c.methodOffered,
      chosenLabel: c.chosenLabel || '', offeredLabel: c.offeredLabel || '',
      methodInitDate: c.methodInitDate, firstApptDate: c.firstApptDate
    });
  }

  /* ---- rendering ----------------------------------------------------------- */
  const val = (x, cls) => x === '' || x == null ? '<span class="fp-empty">&nbsp;</span>' : '<span class="v' + (cls ? ' ' + cls : '') + '">' + esc(x) + '</span>';
  const opt = (label, on) => '<span class="fp-opt' + (on ? ' on' : '') + '">' + label + '</span>';
  const cb = on => '<span class="fp-cb">' + (on ? '✓' : '') + '</span>';

  function renderMatrixRows(m, sectionKey, from, to) {
    const secs = window.FP_ELIGIBILITY_SECTIONS || [];
    const cols = window.METHOD_COLS || [];
    const sec = secs.find(s => s.key === sectionKey); if (!sec) return '';
    let html = '';
    const titles = { A: 'A.&nbsp; ANNAMNESIS', B: 'B.&nbsp; PAST HISTORY', C: 'C.&nbsp; GENERAL AND GYNECOLOGICAL EXAM' };
    if (from == null || from === 1) html += '<tr class="sec"><td colspan="' + (cols.length + 2) + '">' + titles[sectionKey] + '</td></tr>';
    sec.rows.forEach((r, i) => {
      const n = i + 1;
      if (from != null && (n < from || n > to)) return;
      const a = m.elig[r.no] || '';
      const hit = a === 'Y';
      html += '<tr' + (hit ? ' class="hit"' : '') + '><td>' + n + '.&nbsp; ' + esc(r.criterion) + '</td>' +
        '<td class="yn ' + (a === 'Y' ? 'y' : (a === 'N' ? 'n' : '')) + '">' + (a || '') + '</td>' +
        cols.map(c => {
          const cell = r[c.key]; const disp = cell === 'na' ? 'N/A' : cell;
          const k = hit ? (cell === '-' || cell === 'na' ? ' no' : (cell === '(-)' ? ' cau' : '')) : '';
          return '<td class="c' + k + '">' + disp + '</td>';
        }).join('') + '</tr>';
    });
    return html;
  }

  function matrixHead() {
    const cols = window.METHOD_COLS || [];
    return '<tr><th style="text-align:left;width:70mm"></th><th style="width:7mm">y/N</th>' +
      cols.map(c => '<th>' + esc(c.label) + '</th>').join('') + '</tr>';
  }

  function render(m) {
    const c = m.client, r = m.repro, p = m.prev, k = m.conclusion, fac = m.facility || {};
    const edu = EDU_BOX(c.education);
    const marital = String(c.marital || '').toLowerCase();
    const boxes = ['NE', 'P', 'S', 'U'].map(b => '<span class="fp-box' + (edu === b ? ' on' : '') + '">' + b + '</span>').join('');
    /* the paper offers 5 states; the app's "Cohabiting" is printed as Married */
    const mar = [['Married', /married|cohab/], ['single', /single/], ['Divorced', /divorc/], ['separated', /separat/], ['widower/widow', /widow/]]
      .map(([l, re]) => opt(l, re.test(marital))).join(' / ');
    const headLeft = '<div class="left"><div>REPUBLIC OF RWANDA<br>MINISTRY OF HEALTH<br>P.O Box 84 KIGALI</div></div>';
    const headRight = '';
    const foot = n => '<div class="fp-foot"><span>Consultation form for Family Planning · ' + esc(c.name || '') + (m.formNo ? ' · ' + esc(m.formNo) : '') + '</span><span>Page ' + n + ' / 2</span></div>';

    /* ---- page 1 ---- */
    let h = '<div class="fp-page">' +
      '<div class="fp-head">' + headLeft + '<div style="flex:1"></div>' + headRight + '</div>' +
      '<div class="fp-title">CONSULTATION FORM FOR FAMILY PLANNING</div>' +

      '<table class="fp-id"><colgroup><col style="width:48%"><col style="width:26%"><col style="width:26%"></colgroup>' +
      '<tr><td>Province ' + val(fac.province || c.residence.province) + '<br>District Hospital: ' + val(fac.districtHospital) + '<br>Health facility: ' + val(fac.healthFacility) + '</td>' +
      '<td>Consultation Date : ' + val(fd(m.consultDate)) + '</td>' +
      '<td>N° ' + val(m.formNo) + '</td></tr>' +
      '<tr><td>Full name : ' + val(c.name) + '<br>Residence : Province ' + val(c.residence.province) +
        '<br>&nbsp;&nbsp;&nbsp;&nbsp;District: ' + val(c.residence.district) + '&nbsp;&nbsp; Sector : ' + val(c.residence.sector) +
        '<br>&nbsp;&nbsp;&nbsp;&nbsp;Cell : ' + val(c.residence.cell) + '&nbsp;&nbsp; Village : ' + val(c.residence.village) +
        (c.residence.address ? '<br>&nbsp;&nbsp;&nbsp;&nbsp;Address : ' + val(c.residence.address) : '') + '</td>' +
      '<td>Sex : ' + val(c.sex) + '<br>Birth date : ' + val(c.birthDate ? fd(c.birthDate) : (c.age ? c.age + ' yrs' : '')) + '<br>Marital status: ' + mar + '</td>' +
      '<td>Education level :<br><span class="fp-boxes">' + boxes + '</span><br>Tel of the client or partner: ' + val(c.phone) + '<br>Profession: ' + val(c.profession) + '</td></tr></table>' +

      '<table class="fp-id" style="margin-top:2mm"><colgroup><col style="width:34%"><col style="width:22%"><col style="width:20%"><col style="width:12%"><col style="width:12%"></colgroup>' +
      '<tr><td>Gravidity : ' + val(r.gravidity) + ' &nbsp;&nbsp; Parity: ' + val(r.parity) + '</td><td rowspan="2">Birth spacing: ' + cb(!!r.spacing || /space/i.test(r.limitation)) + (r.spacing ? ' ' + val(r.spacing) : '') + '<br><br>Birth limitation: ' + cb(/limit/i.test(r.limitation)) + '</td>' +
        '<td colspan="3">Previous utilization of contraception: ' + opt('yes', p.used === 'Yes') + ' / ' + opt('No', p.used === 'No') + '</td></tr>' +
      '<tr><td>Children in life: ' + val(r.alive) + '</td><td></td><td class="mini" style="text-align:center">For man</td><td class="mini" style="text-align:center">For woman</td></tr>' +
      '<tr><td>Desired number of children: ' + val(r.desired) + '</td><td rowspan="2">Desired method ' + val(r.desiredMethod) + '</td><td>Which methods did you used in the past</td><td>' + (p.by === 'For man' ? val(p.method) : '') + '</td><td>' + (p.by !== 'For man' ? val(p.method) : '') + '</td></tr>' +
      '<tr><td>Date of last delivery: ' + val(fd(r.lastDelivery)) + '</td><td>Duration of utilization</td><td colspan="2">' + val(p.duration) + '</td></tr>' +
      '<tr><td>Date of last abortion: ' + val(fd(r.lastAbortion)) + '</td><td rowspan="2">LMP (First date of last menstrual period) ' + val(fd(r.lmp)) + '</td><td>Reason to stop</td><td colspan="2">' + val(p.reason) + (p.stopped ? ' <span class="mini">(stopped ' + esc(fd(p.stopped)) + ')</span>' : '') + '</td></tr>' +
      '<tr><td>Number of children died ' + val(r.died) + '</td><td colspan="3" class="mini">' + (r.pregnancy ? 'Pregnancy status: ' + val(r.pregnancy) + ' &nbsp; ' : '') + (r.breastfeeding ? 'Breastfeeding: ' + val(r.breastfeeding) : '') + '</td></tr></table>' +

      '<div class="fp-instr" style="margin-top:2mm"><b>Instructions</b> For utilization medical eligibility criteria are in the table below :<br>' +
      'Respond with <b>Yes (Y)</b> or <b>No (N)</b> on mentioned criteria bellow.<br>' +
      '&nbsp;&nbsp;- &nbsp;If all answers are « N », that means client is eligible for all methods.<br>' +
      '&nbsp;&nbsp;- &nbsp;If is « y » recheck one by one before taking a decision about eligibility or non-eligibility of desired method</div>' +
      '<table class="fp-mec">' + matrixHead() + renderMatrixRows(m, 'A') + renderMatrixRows(m, 'B') + renderMatrixRows(m, 'C', 1, 10) + '</table>' +
      foot(1) + '</div>';

    /* ---- page 2 ---- */
    const examRows = m.exams.slice(0, 8);
    while (examRows.length < 5) examRows.push({ date: '', exam: '', result: '' });
    const eligibleTxt = k.eligible.length ? k.eligible.map(x => '<span class="v">' + esc(x) + '</span>').join(' &nbsp;|&nbsp; ') : '<span class="fp-empty">&nbsp;</span>';
    const fuRows = m.followups.slice(0, 10);
    while (fuRows.length < 8) fuRows.push({});
    /* One follow-up row. The gyn column is stored as the summary the
       follow-up modal builds ("Vulva: x · Cervical: y · free text"), so it
       is split back into the paper's Vulva / cervical / Uterus / Others. */
    const fu = f => {
      const gyn = String(f.gyn || '');
      const pick = lbl => { const mm = new RegExp(lbl + ':\\s*([^·]+)', 'i').exec(gyn); return mm ? mm[1].trim() : ''; };
      const others = gyn.split('·').map(s => s.trim()).filter(s => s && !/^(vulva|cervical|uterus):/i.test(s)).join(' ');
      const has = f.date || f.method || f.observations;
      return '<tr><td>' + (has ? val(fd(f.date)) : '') + '</td><td>' + val(f.complaints || '') + '</td>' +
        '<td>' + val(f.weight ? f.weight : '') + '</td><td>' + val(f.bp && f.bp !== '-' ? f.bp : '') + '</td><td></td><td></td><td></td>' +
        '<td>' + val(pick('Vulva')) + '</td><td>' + val(pick('Cervical')) + '</td><td>' + val(pick('Uterus')) + '</td><td>' + val(others) + '</td>' +
        '<td>' + val(f.observations && f.observations !== '-' ? f.observations : '') + (f.practitioner ? '<div class="mini">' + esc(f.practitioner) + '</div>' : '') + '</td>' +
        '<td>' + val(f.method && f.method !== '-' ? f.method : '') + '</td><td>' + val(fd(f.next && f.next !== '-' ? f.next : '')) + '</td></tr>';
    };

    h += '<div class="fp-page">' +
      '<table class="fp-mec">' + matrixHead() + renderMatrixRows(m, 'C', 11, 15) + '</table>' +
      '<div class="fp-key"><b>Key :</b><br>+ : Eligible (category 1 of WHO MEC)<br>(-) : Relative Eligibility (Category 2 of WHO MEC)<br>- : Non eligible (Category 3 and 4 of WHO)<br>N/A : Not applicable<br>' +
      'PC : Combined Pills &nbsp;·&nbsp; PP : Progestin only Pills &nbsp;·&nbsp; MAO : Observation method &nbsp;·&nbsp; CCV : Vasectomy and Tubal ligation &nbsp;·&nbsp; MAMA : Lactational Amenorrhea method (LAM)' +
      (k.caution ? '<br><b>Caution note:</b> ' + esc(k.caution) : '') + '</div>' +

      '<div class="fp-sec">9 &nbsp; ADDITINAL EXAMS (if necessary )</div>' +
      '<table class="fp-exams"><colgroup><col style="width:22%"><col style="width:44%"><col style="width:34%"></colgroup><tr><th>Date</th><th>Types of request exams</th><th>Results</th></tr>' +
      examRows.map(e => '<tr><td>' + val(fd(e.date)) + '</td><td>' + val(e.exam) + '</td><td>' + val(e.result) + '</td></tr>').join('') + '</table>' +

      '<div class="fp-sec">10 &nbsp; CONCLUSION</div>' +
      '<table class="fp-concl"><tr><td class="k">Chosen method by the client</td><td>' + val(k.chosen) + '</td></tr>' +
      '<tr><td class="k">Methods for which the client is eligible</td><td>' + eligibleTxt + '</td></tr>' +
      '<tr><td class="k">Method offered</td><td>' + val(k.offered) + '</td></tr></table>' +

      '<div class="fp-sign"><div>Prescription date : ' + val(fd(k.prescriptionDate || m.consultDate)) + '</div><div>Name of service provider : ' + val(m.provider.name) + '</div><div class="sigbox">Signature</div>' +
      '<div>1st appointment Date: ' + val(fd(k.firstAppt)) + '</div><div>Qualification of service provider : ' + val(m.provider.qualification) + '</div></div>' +

      '<div class="fp-sec">11 &nbsp; Checking and Follow-up</div>' +
      '<table class="fp-fu"><colgroup><col style="width:16mm"><col style="width:14mm"><col style="width:10mm"><col style="width:12mm"><col style="width:8mm"><col style="width:9mm"><col style="width:8mm"><col style="width:11mm"><col style="width:11mm"><col style="width:10mm"><col style="width:13mm"><col><col style="width:16mm"><col style="width:17mm"></colgroup>' +
      '<tr><th rowspan="2">Visiting date</th><th rowspan="2">Complains</th><th colspan="5">General exam</th><th colspan="4">Gynecological exams (if required)</th><th rowspan="2">Observations and treatments</th><th rowspan="2">Method</th><th rowspan="2">Next appointment</th></tr>' +
      '<tr><th>Weight</th><th>BP</th><th>liver</th><th>Breast</th><th>Legs</th><th>Vulva</th><th>cervical</th><th>Uterus</th><th>Others</th></tr>' +
      fuRows.map(fu).join('') + '</table>' +
      foot(2) + '</div>';
    return h;
  }

  /* ---- modal + print ------------------------------------------------------- */
  let CURRENT = null;
  function ensureStyle() {
    if ($('fp-sheet-style')) return;
    const s = document.createElement('style'); s.id = 'fp-sheet-style'; s.textContent = SHEET_CSS; document.head.appendChild(s);
  }
  function show(model, subtitle) {
    ensureStyle();
    CURRENT = model;
    const host = $('paperFormSheet'); if (!host) return;
    host.innerHTML = '<div class="fp-sheet">' + render(model) + '</div>';
    const sub = $('paperFormSub'); if (sub) sub.textContent = subtitle || '';
    $('paperFormModal')?.classList.add('open');
  }
  function close() { $('paperFormModal')?.classList.remove('open'); }

  function fileTitle() {
    const m = CURRENT || {}; const c = m.client || {};
    return 'FP form - ' + (c.name || 'client') + ' - ' + (fd(m.consultDate) || '').replace(/\//g, '-');
  }

  /* Print through an isolated iframe: only the form, its own CSS, A4 pages.
     Chrome's dialog offers "Save as PDF" as the destination. */
  function print() {
    const host = $('paperFormSheet'); if (!host || !CURRENT) return;
    const old = $('fp-print-frame'); if (old) old.remove();
    const f = document.createElement('iframe');
    f.id = 'fp-print-frame';
    f.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;opacity:0';
    document.body.appendChild(f);
    const doc = f.contentDocument || f.contentWindow.document;
    doc.open();
    doc.write('<!doctype html><html><head><meta charset="utf-8"><title>' + esc(fileTitle()) + '</title><style>' + SHEET_CSS +
      '@page { size: A4; margin: 0; } html, body { margin: 0; padding: 0; background: #fff; } .fp-page { min-height: 297mm; height: 297mm; overflow: hidden; }' +
      '</style></head><body>' + host.innerHTML + '</body></html>');
    doc.close();
    const go = () => { try { f.contentWindow.focus(); f.contentWindow.print(); } catch (e) { window.print(); } };
    if (f.contentWindow.document.readyState === 'complete') window.setTimeout(go, 150); else f.onload = () => window.setTimeout(go, 150);
  }

  async function openFromPage() {
    let ctx = null;
    if (live()) {
      const pid = window.FP_CURRENT_PATIENT_ID || null;
      const upid = $('consult-client-upid')?.textContent || '';
      if (pid || (upid && upid !== '-')) {
        const vdate = $('consult-date')?.value || '';
        try { ctx = await FP_API._get('paperform.php?' + (pid ? 'patient_id=' + encodeURIComponent(pid) : 'upid=' + encodeURIComponent(upid)) + (vdate ? '&date=' + encodeURIComponent(vdate) : '')); }
        catch (e) { if (typeof showToast === 'function') showToast('Client details could not be loaded: ' + (e.message || e), 'warning'); }
      }
    }
    const m = modelFromPage(ctx);
    show(m, (m.client.name || 'No client') + ' · ' + (fd(m.consultDate) || 'today') + ' · from the open consultation');
  }

  async function openRecord(id) {
    if (!live()) return;
    try {
      const rec = await FP_API._get('paperform.php?id=' + encodeURIComponent(id));
      const m = modelFromRecord(rec);
      show(m, (m.client.name || '') + ' · consultation of ' + fd(m.consultDate) + (rec.consultation && rec.consultation.type ? ' · ' + rec.consultation.type : ''));
    } catch (e) { if (typeof showToast === 'function') showToast('Could not load the consultation: ' + (e.message || e), 'error'); }
  }

  function wire() {
    const modal = $('paperFormModal'); if (!modal || modal.dataset.bound) return;
    modal.dataset.bound = '1';
    $('closePaperForm')?.addEventListener('click', close);
    $('closePaperFormFooter')?.addEventListener('click', close);
    $('paperFormPrint')?.addEventListener('click', print);
    $('paperFormPdf')?.addEventListener('click', print);
    modal.addEventListener('click', e => { if (e.target === modal) close(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && modal.classList.contains('open')) close(); });
    $('openPaperForm')?.addEventListener('click', openFromPage);
    document.addEventListener('click', e => {
      const b = e.target.closest('[data-paper-form-id]'); if (!b) return;
      e.preventDefault(); e.stopPropagation();
      openRecord(b.dataset.paperFormId);
    });
    if (typeof hydrateIcons === 'function') { hydrateIcons(modal); hydrateIcons($('openPaperForm')); }
    if (live() && window.FP_API) {
      FP_API.getSession().then(u => { if (u) window.FP_SESSION_USER = u; }).catch(() => {});
    }
  }

  document.addEventListener('DOMContentLoaded', () => window.setTimeout(wire, 80));
  window.FP_PAPER = { openFromPage, openRecord, print, close, render, buildModel, css: SHEET_CSS };
})();
