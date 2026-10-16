/* =============================================================================
   care/js/nut-modal.js — the Nutrition delta of the care modal (profile 'nutrition', PLANS/09-nutrition
   Phase 3, 16 Oct 2026). Exposes window.HZ_NUT_UI, used by the 'nutrition' factory in care-profiles.js
   through the engine's optional hooks (extend, todo, overviewRows, stepIcons, gateRange), exactly as
   dental-modal.js does. Loaded after care-profiles.js and before care-modal.js, on opd/opd-adult.php for
   the Nutrition service only.

   Steps added:  Programme (enrolment; a summary once the patient is enrolled) after Vital signs ·
                 Anthropometry (z-scores of today's host vitals + recumbent, head circumference, oedema) and
                 Follow-up (malnutrition visit, or the FBF month) before Diagnosis.
   Extended:     Treatment (+ distribution details of today's nutrition dispensings) · Outcome (+ programme
                 discharge, or under Follow-up when the page has no Outcome step).

   Rules: weight, height and MUAC are the host's (the Vitals step saves them through the host endpoint);
   this file never enters them a second time. z-scores and classifications come from the server
   (app/api/nutrition/anthro.php) and are always shown with the age and sex they were computed for; a
   value not measured is a dash. A failed read locks the forms rather than look empty. Stock and the
   bill are the host's: a distribution only describes a dispensing line the host already made.
   ========================================================================== */
(function () {
    var HZ = window.HZ_CARE || {};
    var API = base_url + '../app/api/nutrition/';
    var CARE = base_url + '../care/';
    var KEY = { patient_id: HZ.clientId, date: HZ.date };
    var S = { cat: null, services: [], products: [], v: null, loaded: false, err: null, assess: null, canWrite: true };
    var DASH = '<span class="hz-ov-none">&mdash;</span>';

    function esc(t) {
        return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }
    function qs(o) { return Object.keys(o).map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(o[k]); }).join('&'); }
    function call(url, body) {
        var opt = body === undefined ? { credentials: 'same-origin' }
            : { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) };
        return fetch(url, opt).then(function (r) {
            return r.text().then(function (t) {
                var d = null; try { d = JSON.parse(t); } catch (e) { /* not JSON */ }
                if (r.status === 401) throw new Error('your session has expired: sign in again');
                if (!d) throw new Error('the server did not answer properly (HTTP ' + r.status + ')');
                if (!r.ok || d.ok === false) throw new Error(d.error || d.message || ('HTTP ' + r.status));
                return d;
            });
        }, function () { throw new Error('the server could not be reached'); });
    }
    function opt(list) { return Object.keys(list || {}).filter(function (k) { return k[0] !== '_'; }).map(function (k) { return [k, list[k]]; }); }
    function sexText(s) { s = parseInt(s, 10); return s === 1 ? 'male' : s === 2 ? 'female' : 'sex unknown'; }
    function ageText(days) {
        if (days === null || days === undefined) return 'age unknown';
        var m = Math.floor(days / 30.4375);
        if (days < 31) return days + ' days';
        if (m < 24) return m + ' months';
        if (m < 60) return Math.floor(m / 12) + ' y ' + (m % 12) + ' mo';
        return Math.floor(days / 365.25) + ' years';
    }
    function zt(v) { return v === null || v === undefined || v === '' ? '&mdash;' : (v > 0 ? '+' : '') + Number(v).toFixed(2); }
    function deg(d) { return d ? '<span class="hz-badge ' + ({ Severe: 'hz-badge-danger', Moderate: 'hz-badge-warning', Normal: 'hz-badge-success' }[d] || 'hz-badge-muted') + '">' + esc(d) + '</span>' : DASH; }
    function armName(a) { return S.cat ? (S.cat.arms[String(a)] || 'Programme') : 'Programme'; }

    /* ---------------- a small form builder: {k, l, t: text|number|date|month|select|yn|textarea|checks, o, req, show(v), dflt, w} ---------------- */
    function fieldHtml(s, v) {
        if (s.t === 'section') return '<div class="hz-nut-sec">' + esc(s.l) + '</div>';
        var val = v[s.k] !== undefined && v[s.k] !== null ? v[s.k] : (s.dflt !== undefined ? s.dflt : '');
        var h = '<div class="hz-nut-f' + (s.w ? ' is-wide' : '') + '" data-k="' + esc(s.k) + '"><label>' + esc(s.l) + (s.req ? ' <em>*</em>' : '') + '</label>';
        if (s.t === 'select' || s.t === 'yn') {
            var o = s.t === 'yn' ? [['1', 'Yes'], ['0', 'No']] : (typeof s.o === 'function' ? s.o() : s.o);
            h += '<select class="form-select form-select-sm" name="' + esc(s.k) + '"><option value="">&mdash;</option>' + o.map(function (x) {
                return '<option value="' + esc(x[0]) + '"' + (String(val) === String(x[0]) ? ' selected' : '') + '>' + esc(x[1]) + '</option>';
            }).join('') + '</select>';
        } else if (s.t === 'textarea') {
            h += '<textarea class="form-control form-control-sm" rows="2" name="' + esc(s.k) + '">' + esc(val) + '</textarea>';
        } else if (s.t === 'checks') {
            h += '<div class="hz-nut-checks">' + s.o.map(function (x) {
                return '<label><input type="checkbox" name="' + esc(x[0]) + '"' + (String(v[x[0]]) === '1' ? ' checked' : '') + '> ' + esc(x[1]) + '</label>';
            }).join('') + '</div>';
        } else {
            h += '<input class="form-control form-control-sm" type="' + (s.t || 'text') + '" name="' + esc(s.k) + '" value="' + esc(val) + '"' +
                 (s.t === 'number' ? ' step="any" inputmode="decimal"' : '') + (s.t === 'date' && s.max ? ' max="' + esc(s.max) + '"' : '') + '>';
        }
        return h + (s.help ? '<small>' + esc(s.help) + '</small>' : '') + '</div>';
    }
    function readAll(root) {
        var o = {};
        root.querySelectorAll('input[name], select[name], textarea[name]').forEach(function (el) {
            o[el.name] = el.type === 'checkbox' ? (el.checked ? 1 : 0) : el.value.trim();
        });
        return o;
    }
    function readVisible(root) {
        var o = {};
        root.querySelectorAll('input[name], select[name], textarea[name]').forEach(function (el) {
            if (el.closest('.hz-nut-f[hidden]')) return;
            o[el.name] = el.type === 'checkbox' ? (el.checked ? 1 : 0) : el.value.trim();
        });
        return o;
    }
    /** A form in `box`: fields, a message line, a button. onSave(values) -> promise. */
    function form(box, specs, values, button, onSave, danger) {
        if (box.__nutShows) { box.removeEventListener('change', box.__nutShows); box.removeEventListener('input', box.__nutShows); }
        box.innerHTML = '<div class="hz-nut-form">' + specs.map(function (s) { return fieldHtml(s, values || {}); }).join('') + '</div>' +
            '<div class="hz-nut-actions"><span class="hz-nut-msg"></span><button type="button" class="hz-btn hz-btn-sm ' + (danger ? 'hz-btn-danger' : 'hz-btn-primary') + '">' + esc(button) + '</button></div>';
        var btn = box.querySelector('.hz-nut-actions button'), msg = box.querySelector('.hz-nut-msg');
        function shows() {
            var v = readAll(box);
            specs.forEach(function (s) { if (s.show) { var el = box.querySelector('[data-k="' + s.k + '"]'); if (el) el.hidden = !s.show(v); } });
        }
        box.__nutShows = shows;
        box.addEventListener('change', shows); box.addEventListener('input', shows); shows();
        if (!S.canWrite) { btn.disabled = true; msg.textContent = 'Read only: your role may not record nutrition data'; }
        btn.addEventListener('click', function () {
            var v = readVisible(box), miss = [];
            specs.forEach(function (s) {
                if (!s.req || s.t === 'section') return;
                var el = box.querySelector('[data-k="' + s.k + '"]');
                if (el && !el.hidden && (v[s.k] === undefined || v[s.k] === '')) miss.push(s.l);
            });
            if (miss.length) { msg.className = 'hz-nut-msg is-bad'; msg.textContent = 'Required: ' + miss.join(', '); return; }
            btn.disabled = true; msg.className = 'hz-nut-msg'; msg.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Saving…';
            onSave(v).then(function () {
                msg.className = 'hz-nut-msg is-ok'; msg.innerHTML = '<i class="fas fa-check"></i> Saved';
            }).catch(function (e) {
                msg.className = 'hz-nut-msg is-bad'; msg.textContent = 'NOT saved: ' + e.message;
            }).then(function () { btn.disabled = !S.canWrite; });
        });
        return box;
    }

    /* ---------------- loads ---------------- */
    function load() {
        var c = S.cat ? Promise.resolve() : call(API + 'catalogue.php').then(function (d) { S.cat = d.catalogue; S.services = d.services; S.products = d.products; });
        return c.then(function () { return call(API + 'visit.php?' + qs(KEY)); }).then(function (d) {
            S.v = d; S.loaded = true; S.err = null; S.canWrite = d.can_write !== false;
            renderAll();
        }).catch(function (e) {
            S.err = e.message; S.loaded = false;
            ['nutProg', 'nutAnthro', 'nutFollow'].forEach(function (id) {
                var b = document.getElementById(id + 'Body');
                if (b) b.innerHTML = '<div class="hz-nut-err"><b>Could not load the nutrition record</b> (' + esc(e.message) + '). Nothing can be saved from here until it loads; close and reopen the patient to try again.</div>';
            });
            refreshOverview();
        });
    }
    function reload(msg) { return load().then(function () { if (msg) toastIn(msg); }); }
    function toastIn() { refreshOverview(); }
    function refreshOverview() {
        var c = document.getElementById('nav-tabContent'); if (c) c.dispatchEvent(new Event('change', { bubbles: true }));
    }
    function renderAll() { renderProgramme(); renderAnthro(); renderFollow(); renderDistribution(); renderDischarge(); refreshOverview(); }

    /* ---------------- Programme step ---------------- */
    function renderProgramme() {
        var box = document.getElementById('nutProgBody'); if (!box) return;
        var v = S.v, o = v.open, p = v.patient, rules = S.cat.arm_rules;
        var record = '<a class="hz-btn hz-btn-sm" target="_blank" rel="noopener" href="' + CARE + 'nut-patient.php?' + qs({ patient_id: HZ.clientId }) + '">Open the programme record</a>';
        if (o) {
            box.innerHTML = '<div class="hz-nut-sum"><b>' + esc(armName(o.arm)) + '</b> since ' + esc(o.entered_on) + ' &middot; ' + v.visits + ' visit' + (v.visits === 1 ? '' : 's') +
                ' recorded <span class="hz-nut-spacer"></span>' + record + '</div>' +
                '<div class="hz-nut-note">Enrolment details are edited on the programme record (they do not change visit to visit).</div>';
            return;
        }
        var ageM = p.age_days === null ? null : p.age_days / 30.4375;
        var pend = v.referrals || [];
        var specs = [
            { k: 'entered_on', l: 'Date of entry', t: 'date', req: true, dflt: HZ.date, max: HZ.date },
            { k: 'referred_from_service', l: 'Referred from', t: 'select', req: true, o: S.services.map(function (s) { return [String(s.id), s.name]; }),
              dflt: pend[0] ? pend[0].referred_from_service : '' },
            { k: 'arm', l: 'Programme', t: 'select', req: true, o: opt(S.cat.arms) },
            { k: 'has_disability', l: 'Has disability?', t: 'yn', show: function () { return ageM === null || ageM < rules.disability_question_max_months + 1; } },
            { k: 'father_name', l: 'Father name', dflt: p.father_name || '' },
            { k: 'mother_name', l: 'Mother name', dflt: p.mother_name || '' },
            { k: 'distance_hf_min', l: 'Distance to nearest HF (minutes)', t: 'number', show: function (x) { return x.arm === '2' || x.arm === '3'; } },
            { k: 'guardian_name', l: 'Husband / guardian names', dflt: p.spouse_name || '', show: function (x) { return x.arm === '3'; } },
            { k: 'guardian_id', l: 'Husband / guardian ID', show: function (x) { return x.arm === '3'; } },
            { k: 'guardian_phone', l: 'Husband / guardian phone', show: function (x) { return x.arm === '3'; } },
            { k: 'breastfed', l: 'Children being breastfed', t: 'select', o: opt(S.cat.breastfed), show: function (x) { return x.arm === '3'; } },
            { k: 'twins_count', l: 'How many twins?', t: 'number', req: true, show: function (x) { return x.arm === '3' && x.breastfed === '2'; } },
            { k: 'birth_order', l: 'Child birth order', t: 'number', show: function (x) { return x.arm === '3'; } },
            { k: 'lmp', l: 'LMP', t: 'date', show: function (x) { return x.arm === '3'; } },
            { k: 'delivery_date', l: 'Delivery date', t: 'date', show: function (x) { return x.arm === '3'; } }
        ];
        box.innerHTML = '<div class="hz-nut-note">Not enrolled. ' + (pend.length ? 'Referral waiting: ' + pend.map(function (r) {
            return esc(r.referral_date) + ' from ' + esc(r.from_service || '?') + ' (' + esc(r.degree) + ')'; }).join('; ') + '. Enrolling links it. ' : '') +
            'FBF Women: female, from ' + rules.fbf_women_min_years + ' years. FBF Children: up to ' + rules.fbf_children_max_months + ' months (' + rules.fbf_children_max_months_disability + ' with a disability).</div><div id="nutProgForm"></div>';
        form(document.getElementById('nutProgForm'), specs, {}, 'Enrol', function (x) {
            x.patient_id = HZ.clientId;
            return call(API + 'enrolment.php?action=save', x).then(function () { return reload(); });
        });
    }

    /* ---------------- Anthropometry step ---------------- */
    function vitalsNow() {
        var o = {};
        [['weight', 'vital-weight'], ['height', 'vital-height'], ['muac', 'vital-muac']].forEach(function (x) {
            var el = document.getElementById(x[1]); var h = S.v && S.v.host_vitals ? S.v.host_vitals[x[0]] : undefined;
            o[x[0]] = h !== undefined ? h : (el && el.value !== '' ? el.value : null);
            o[x[0] + '_saved'] = h !== undefined;
        });
        return o;
    }
    function anthroInputs() {
        var b = document.getElementById('nutAnthroInputs'); return b ? readAll(b) : {};
    }
    var assessSeq = 0;
    function runAssess() {
        var out = document.getElementById('nutAssess'); if (!out || !S.loaded) return;
        var vn = vitalsNow(), a = anthroInputs(), mine = ++assessSeq;
        if (vn.weight === null && vn.height === null && vn.muac === null) {
            out.innerHTML = '<div class="hz-nut-note">Record weight and height (and MUAC) in the Vital signs step: the z-scores are computed from them.</div>';
            S.assess = null; refreshOverview(); return;
        }
        call(API + 'anthro.php', { patient_id: HZ.clientId, date: HZ.date, weight: vn.weight_saved ? '' : vn.weight, height: vn.height_saved ? '' : vn.height,
                                   muac: vn.muac_saved ? '' : vn.muac, recumbent: a.recumbent, head_circ: a.head_circ, oedema: a.oedema })
            .then(function (d) { if (mine !== assessSeq) return; S.assess = d; out.innerHTML = assessHtml(d.assessment, d.patient, vn); syncDx(); refreshOverview(); })
            .catch(function (e) { if (mine !== assessSeq) return; out.innerHTML = '<div class="hz-nut-err">' + esc(e.message) + '</div>'; });
    }
    function assessHtml(a, p, vn) {
        var rows = [['Weight-for-length/height', a.whz, a.dx_wh, a.deg_wh], ['Length/height-for-age', a.haz, a.dx_ha, a.deg_ha], ['Weight-for-age', a.waz, a.dx_wa, a.deg_wa],
                    ['BMI' + (a.bmi !== null ? ' ' + a.bmi : '') + (a.bmiz !== null ? ' (for age)' : ''), a.bmiz, a.dx_bmi, a.deg_bmi],
                    ['Head circumference-for-age', a.hcz, null, null], ['MUAC-for-age', a.muacz, null, null]]
            .filter(function (r) { return r[1] !== null || r[2] !== null; });
        var src = ['weight', 'height', 'muac'].map(function (k) { return k + ' ' + (vn[k] === null ? '&mdash;' : esc(vn[k]) + (vn[k + '_saved'] ? '' : ' <i>(not saved yet)</i>')); }).join(' &middot; ');
        return '<div class="hz-nut-for">Computed for a <b>' + esc(sexText(p.sex)) + '</b> aged <b>' + esc(ageText(p.age_days)) + '</b> on ' + esc(p.date) +
                (a.table ? ' &middot; ' + esc(a.table) : '') + (a.height_used !== null ? ' &middot; height used ' + esc(a.height_used) + ' cm' : '') + '<br>From Vitals: ' + src + '</div>' +
            (rows.length ? '<table class="hz-vtable hz-nut-z"><thead><tr><th>Index</th><th>z</th><th>Diagnosis</th><th>Degree</th></tr></thead><tbody>' + rows.map(function (r) {
                return '<tr><td>' + esc(r[0]) + '</td><td><b>' + zt(r[1]) + '</b></td><td>' + (r[2] ? esc(r[2]) : '&mdash;') + '</td><td>' + deg(r[3]) + '</td></tr>';
            }).join('') + '</tbody></table><div class="hz-nut-overall">Overall: <b>' + (a.dx_overall ? esc(a.dx_overall) : '&mdash;') + '</b> ' + deg(a.deg_overall) + '</div>' : '') +
            (a.flags && a.flags.length ? '<ul class="hz-nut-flags">' + a.flags.map(function (f) { return '<li class="is-' + esc(f.level) + '">' + esc(f.text) + '</li>'; }).join('') + '</ul>' : '');
    }
    function renderAnthro() {
        var box = document.getElementById('nutAnthroBody'); if (!box) return;
        var saved = S.v.anthro || {};
        box.innerHTML = '<div class="hz-nut-form" id="nutAnthroInputs">' + [
            { k: 'recumbent', l: 'Height measured', t: 'select', o: [['1', 'Lying (length)'], ['0', 'Standing (height)']], help: 'Under 2 years: lying; from 2 years: standing (WHO corrects 0.7 cm otherwise)' },
            { k: 'head_circ', l: 'Head circumference (cm)', t: 'number' },
            { k: 'oedema', l: 'Oedema', t: 'select', o: opt(S.cat.oedema), req: true }
        ].map(function (s) { return fieldHtml(s, { recumbent: saved.recumbent, head_circ: saved.head_circ, oedema: saved.oedema }); }).join('') + '</div>' +
            '<div id="nutAssess" class="hz-nut-assess"></div>' +
            '<div class="hz-nut-note">These three are saved with the follow-up (next step). Weight, height and MUAC are the ones recorded in Vital signs.</div>';
        if (!box.dataset.bound) {   // the box survives reloads: bind once
            box.dataset.bound = '1';
            box.addEventListener('change', runAssess);
            box.addEventListener('input', debounce(runAssess, 500));
        }
        runAssess();
    }
    function debounce(fn, ms) { var t; return function () { clearTimeout(t); t = setTimeout(fn, ms); }; }

    /* ---------------- Follow-up step (by arm) ---------------- */
    function syncDx() {
        var a = S.assess && S.assess.assessment; if (!a) return;
        var dx = document.querySelector('#nutFollowForm [name="diagnosis"]'), dg = document.querySelector('#nutFollowForm [name="degree"]');
        if (dx && !dx.dataset.touched) dx.value = a.dx_overall || '';
        if (dg && !dg.dataset.touched) dg.value = a.deg_overall || '';
    }
    function renderFollow() {
        var box = document.getElementById('nutFollowBody'); if (!box) return;
        var o = S.v.open;
        if (!o) { box.innerHTML = '<div class="hz-nut-note">Enrol the patient (Programme step) to record the follow-up.</div>'; return; }
        var women = String(o.arm) === '3', mal = String(o.arm) === '1';
        var specs, values, url;
        if (mal) {
            values = S.v.followup || {};
            url = 'followup.php';
            specs = [
                { k: 'test_hiv', l: 'Test HIV', t: 'yn', req: true, help: 'as recorded in Screening › HIV' },
                { k: 'screening_tb', l: 'Screening TB', t: 'yn', req: true, help: 'as recorded in Screening › TB' },
                { k: 'diagnosis', l: 'Diagnosis (from the z-scores; edit if needed)', req: true, w: true },
                { k: 'degree', l: 'Malnutrition degree', t: 'select', req: true, o: [['Severe', 'Severe'], ['Moderate', 'Moderate'], ['Normal', 'Normal']] },
                { k: 'product_item', l: 'Product given', t: 'select', o: S.products.map(function (x) { return [String(x.id), x.name]; }),
                  help: S.products.length ? 'Dispense it in Treatment as usual; this says which product' : 'No nutrition product in the host product list yet (D6)' },
                { k: 'next_rdv', l: 'Next appointment', t: 'date' },
                { k: 'counselling', l: 'Nutritional education / counselling', t: 'textarea', w: true },
                { k: 'notes', l: 'Notes', t: 'textarea', w: true }
            ];
        } else {
            values = S.v.fbf || {};
            url = 'fbf.php';
            specs = [
                { k: 'month_label', l: 'Month', t: 'month', req: true, dflt: HZ.date.slice(0, 7) },
                { k: 'next_rdv', l: 'Next appointment', t: 'date' },
                { k: 'days_last_fbf', l: 'Days the last FBF provision lasted', t: 'number' },
                { k: 'complications', l: 'Other complications' },
                { k: 'malnourished', l: 'Malnutrition', t: 'yn' },
                { k: 'transferred', l: 'Transferred', t: 'yn', req: true, show: function (x) { return x.malnourished === '1'; } }
            ];
            if (women) {
                [1, 2, 3, 4].forEach(function (i) {
                    specs.push({ k: 'anc' + i, l: 'ANC ' + i + ' done', t: 'yn' });
                    specs.push({ k: 'anc' + i + '_date', l: 'ANC ' + i + ' date', t: 'date', req: true, show: function (x) { return x['anc' + i] === '1'; } });
                });
                specs.push({ k: 'fp_using', l: 'Currently using family planning', t: 'yn' },
                           { k: 'fp_method', l: 'Method', t: 'select', req: true, o: S.cat.fp_methods.map(function (m) { return [m, m]; }), show: function (x) { return x.fp_using === '1'; } },
                           { k: 'rutf_qty', l: 'RUTF (quantity)', t: 'number' });
            } else {
                specs.push({ k: 'mebendazole', l: 'Mebendazole', t: 'yn' }, { k: 'vitamin_a', l: 'Vitamin A', t: 'yn' },
                           { k: 'vaccines_complete', l: 'All relevant vaccines received', t: 'yn' },
                           { k: 'foods', l: 'Foods', t: 'checks', w: true, o: opt(S.cat.foods).map(function (f) { return ['foods_' + f[0], f[1]]; }) });
            }
            specs.push({ k: 'fbf_packets', l: 'FBF quantity (packets)', t: 'number' }, { k: 'observation', l: 'Observation', t: 'textarea', w: true });
        }
        box.innerHTML = '<div class="hz-nut-sum"><b>' + esc(armName(o.arm)) + '</b>' + (mal ? ' &middot; visit of ' + esc(HZ.date) : ' &middot; monthly monitoring') +
            ((mal ? S.v.followup : S.v.fbf) ? ' <span class="hz-badge hz-badge-success">saved</span>' : ' <span class="hz-badge hz-badge-muted">not saved yet</span>') + '</div><div id="nutFollowForm"></div>';
        var f = form(document.getElementById('nutFollowForm'), specs, values, mal ? 'Save the visit' : 'Save the month', function (x) {
            var a = anthroInputs();
            if (a.oedema === '' || a.oedema === undefined) return Promise.reject(new Error('Oedema is required (Anthropometry step; 0 when none)'));
            x.enrolment_id = o.id; x.recumbent = a.recumbent; x.head_circ = women ? '' : a.head_circ; x.oedema = a.oedema;
            if (mal) x.visit_date = HZ.date; else x.visit_date = HZ.date.slice(0, 7) === x.month_label ? HZ.date : '';
            return call(API + url, x).then(function () { return reload(); });
        });
        f.addEventListener('input', function (e) { if (e.target.name === 'diagnosis' || e.target.name === 'degree') e.target.dataset.touched = '1'; });
        f.addEventListener('change', function (e) { if (e.target.name === 'degree') e.target.dataset.touched = '1'; });
        if (values.diagnosis) { var dx = f.querySelector('[name="diagnosis"]'); if (dx) dx.dataset.touched = '1'; }
        if (values.degree) { var dg = f.querySelector('[name="degree"]'); if (dg) dg.dataset.touched = '1'; }
        syncDx();
    }

    /* ---------------- Treatment: distribution details ---------------- */
    function renderDistribution() {
        var box = document.getElementById('nutDistBody'); if (!box) return;
        var o = S.v.open;
        if (!o || String(o.arm) !== '1') { box.parentNode.hidden = true; return; }
        box.parentNode.hidden = false;
        if (!S.products.length) { box.innerHTML = '<div class="hz-nut-note">No nutrition product (RUTF, FBF / CSB+, Ongera, milk) is in the host product list yet: add them to the stock to record distributions (D6).</div>'; return; }
        var lines = S.v.dispensings || [];
        if (!lines.length) { box.innerHTML = '<div class="hz-nut-note">No nutrition product dispensed today. Add it in Medication above; it then appears here for its distribution details.</div>'; return; }
        box.innerHTML = lines.map(function (l) {
            return '<div class="hz-nut-line" data-order="' + l.order_id + '"><div><b>' + esc(l.product) + '</b> &times;' + esc(+l.quantity) +
                (String(l.dispensed) === '1' ? ' <span class="hz-badge hz-badge-success">dispensed</span>' : ' <span class="hz-badge hz-badge-muted">not dispensed yet</span>') +
                (l.ledger_id ? ' <span class="hz-badge hz-badge-info">in the ledger</span>' : '') + '</div>' + (l.ledger_id ? '' : '<div class="hz-nut-lform"></div>') + '</div>';
        }).join('');
        box.querySelectorAll('.hz-nut-line').forEach(function (el) {
            var f = el.querySelector('.hz-nut-lform'); if (!f) return;
            form(f, [
                { k: 'funder', l: 'Purchased under', t: 'select', req: true, o: opt(S.cat.funders) },
                { k: 'criteria_code', l: 'Met criteria', t: 'select', req: true, o: opt(S.cat.criteria) },
                { k: 'tracnet', l: 'TRACnet number' }
            ], {}, 'Record the distribution', function (x) {
                x.enrolment_id = o.id; x.order_id = Number(el.dataset.order);
                return call(API + 'distribution.php', x).then(function () { return reload(); });
            });
        });
    }

    /* ---------------- Outcome: programme discharge ---------------- */
    function renderDischarge() {
        var box = document.getElementById('nutDisBody'); if (!box) return;
        var o = S.v.open;
        if (!o) { box.parentNode.hidden = true; return; }
        box.parentNode.hidden = false;
        var a = S.assess && S.assess.assessment;
        form(box, [
            { k: 'discharge_status', l: 'Discharging status', t: 'select', req: true, o: opt(S.cat.discharge_status) },
            { k: 'discharge_date', l: 'Discharge date', t: 'date', req: true, dflt: HZ.date, max: HZ.date },
            { k: 'discharge_diagnosis', l: 'Diagnosis', req: true, dflt: a ? a.dx_overall || '' : '', w: true },
            { k: 'discharge_degree', l: 'Degree', t: 'select', req: true, o: [['Severe', 'Severe'], ['Moderate', 'Moderate'], ['Normal', 'Normal']], dflt: a ? a.deg_overall || '' : '' }
        ], {}, 'Discharge from the programme', function (x) {
            x.id = o.id;
            return call(API + 'enrolment.php?action=discharge', x).then(function () { return reload(); });
        }, true);
    }

    /* ---------------- overview / todo hooks ---------------- */
    function overviewRows(dl, none) {
        if (!S.loaded) return dl('Nutrition', none(S.err ? 'could not be loaded' : 'loading…'));
        var o = S.v.open, a = S.assess && S.assess.assessment;
        var saved = o ? (String(o.arm) === '1' ? S.v.followup : S.v.fbf) : null;
        var rdv = saved && saved.next_rdv;
        return dl('Programme', o ? '<b>' + esc(armName(o.arm)) + '</b> since ' + esc(o.entered_on) : none((S.v.referrals || []).length ? 'referred, not enrolled' : 'not enrolled')) +
               dl('Nutritional status', a && a.deg_overall ? deg(a.deg_overall) + ' ' + esc(a.dx_overall || '') +
                    ' <span class="hz-ov-note">' + esc(sexText(S.assess.patient.sex)) + ', ' + esc(ageText(S.assess.patient.age_days)) + '</span>' : none('weight and height not recorded')) +
               dl('Next RDV', rdv ? '<b>' + esc(rdv) + '</b>' : none(saved ? 'not set' : '–'));
    }
    function todo(list) {
        if (!S.loaded) return;
        if (!S.v.open) list.push(['Not enrolled in the nutrition programme', 'nav-nut-prog-tab']);
        else if (!(String(S.v.open.arm) === '1' ? S.v.followup : S.v.fbf)) list.push(['Nutrition follow-up not saved', 'nav-nut-follow-tab']);
    }

    /* ---------------- steps ---------------- */
    function addStep(x, id, label, before, html) {
        var nav = x.nav, content = x.content;
        var b = document.createElement('button');
        b.type = 'button'; b.id = id + '-tab'; b.className = 'nav-link border border-info mr-1';
        b.setAttribute('data-bs-toggle', 'tab'); b.setAttribute('data-bs-target', '#' + id); b.setAttribute('role', 'tab');
        b.textContent = label;
        var ref = before && document.getElementById(before);
        if (ref && ref.parentNode === nav) nav.insertBefore(b, ref); else nav.appendChild(b);
        var p = document.createElement('div');
        p.id = id; p.className = 'tab-pane fade hz-nut-pane'; p.setAttribute('role', 'tabpanel');
        p.innerHTML = html;
        content.appendChild(p);
        return p;
    }
    function card(id, title, sub) {
        return '<div class="hz-nut-card" id="' + id + '"><div class="hz-nut-head"><b>' + esc(title) + '</b>' + (sub ? '<span>' + esc(sub) + '</span>' : '') +
            '</div><div id="' + id + 'Body"><div class="hz-nut-note">Loading…</div></div></div>';
    }
    function extend(x) {
        addStep(x, 'nav-nut-prog', 'Programme', 'nav-triage-tab', card('nutProg', 'Nutrition programme', 'Malnutrition · FBF Children · FBF Women'));
        addStep(x, 'nav-nut-anthro', 'Anthropometry', 'nav-imci-tab', card('nutAnthro', 'Anthropometry', 'WHO z-scores, computed on the server'));
        addStep(x, 'nav-nut-follow', 'Follow-up', 'nav-diag-tab', card('nutFollow', 'Nutrition follow-up', 'One per visit (malnutrition) or per month (FBF)'));
        var treat = document.getElementById('nav-treat');
        var dist = document.createElement('div'); dist.innerHTML = card('nutDist', 'Nutrition distribution', 'Funder, criteria and TRACnet of today\'s nutrition dispensings');
        (treat || document.getElementById('nav-nut-follow')).appendChild(dist.firstChild);
        /* the outcome: its own step where the page has one, else the host's Outcome result block under Screening (opd-adult.php) */
        var out = document.getElementById('nav-outcome') || document.getElementById('v-GroupNameOutcomeDiv') || document.getElementById('nav-nut-follow');
        var dis = document.createElement('div'); dis.innerHTML = card('nutDis', 'Programme discharge', 'Only when the patient leaves the programme');
        out.appendChild(dis.firstChild);
        document.getElementById('nutDist').hidden = true; document.getElementById('nutDis').hidden = true;

        /* the Vitals step saves weight / height / MUAC through the host: re-read and recompute after a save or an edit */
        ['vital-weight', 'vital-height', 'vital-muac'].forEach(function (id) {
            var el = document.getElementById(id); if (el) el.addEventListener('input', debounce(runAssess, 600));
        });
        var vt = document.getElementById('nav-vital-sign'); if (vt) vt.addEventListener('click', function (e) { if (e.target.closest('button')) setTimeout(function () { load(); }, 900); });
        /* the host re-renders the medication list after an add / delete: re-read today's dispensings */
        var meds = document.getElementById('medicines-data'), t;
        if (meds) new MutationObserver(function () { clearTimeout(t); t = setTimeout(load, 500); }).observe(meds, { childList: true });

        if (!HZ.clientId) return;
        load();
    }

    window.HZ_NUT_UI = {
        extend: extend, todo: todo, overviewRows: overviewRows,
        stepIcons: {
            'Programme':     '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
            'Anthropometry': '<path d="M4 20V4M4 8h3M4 12h5M4 16h3"/><circle cx="15" cy="7" r="2.5"/><path d="M12 20v-6a3 3 0 0 1 6 0v6"/>',
            'Follow-up':     '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/><path d="M9 15l2 2 4-4"/>'
        }
    };
})();
