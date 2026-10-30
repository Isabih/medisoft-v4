/**
 * care/js/nut-app.js — the Nutrition pages (15 Oct 2026). One script, four views (window.NUT.view):
 *   programme  active episodes by arm, due / overdue, referred not enrolled, patient search
 *   patient    one patient: overview, enrolment + discharge, visits (by arm), distribution, growth monitoring, chart, referral
 *   growth     the growth-monitoring register
 *   reports    register, distribution report, FBF monthly, growth visits, self-test
 * Talks to api/nutrition/*.php (and api/patient_search.php). z-scores and classification are computed by the server;
 * this file only shows them, always with the age and sex they were computed for. "Not measured" is a dash.
 */
(function () {
    'use strict';

    var N = window.NUT || {};
    var app = document.getElementById('nutApp');
    var CAT = null, SERVICES = [], PRODUCTS = [];
    var DEGREES = ['Severe', 'Moderate', 'Normal'];

    /* ---------------------------------------------------------------- helpers */
    function esc(s) {
        return String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    var DASH = '<span class="nut-dash">&mdash;</span>';
    function dv(v, unit) { return v === null || v === undefined || v === '' ? DASH : esc(v) + (unit ? ' ' + unit : ''); }
    function num(v) { return v === null || v === undefined || v === '' ? null : parseFloat(v); }
    function zt(v) { v = num(v); return v === null || isNaN(v) ? DASH : (v > 0 ? '+' : '') + v.toFixed(2); }
    function degPill(d) { return d ? '<span class="nut-deg nut-deg-' + esc(d) + '">' + esc(d) + '</span>' : DASH; }
    function sexText(s) { s = parseInt(s, 10); return s === 1 ? 'Male' : s === 2 ? 'Female' : 'Sex unknown'; }
    function ageText(days) {
        if (days === null || days === undefined || days === '') return 'age unknown';
        days = parseInt(days, 10);
        var m = Math.floor(days / 30.4375);
        if (days < 31) return days + ' day' + (days === 1 ? '' : 's');
        if (m < 24) return m + ' month' + (m === 1 ? '' : 's') + ' ' + Math.floor(days - m * 30.4375) + ' d';
        if (m < 60) return Math.floor(m / 12) + ' y ' + (m % 12) + ' mo';
        return Math.floor(days / 365.25) + ' years';
    }
    function fmtDate(d) { return d ? esc(String(d).slice(0, 10)) : DASH; }
    function opt(list) { return Object.keys(list || {}).filter(function (k) { return k[0] !== '_'; }).map(function (k) { return [k, list[k]]; }); }
    function label(list, k) { return k === null || k === undefined || k === '' ? DASH : esc((list || {})[String(k)] || k); }
    function yn(v) { return v === null || v === undefined || v === '' ? DASH : (String(v) === '1' ? 'Yes' : 'No'); }
    function debounce(fn, ms) { var t; return function () { var a = arguments, s = this; clearTimeout(t); t = setTimeout(function () { fn.apply(s, a); }, ms); }; }
    function qs(o) { return Object.keys(o).map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(o[k]); }).join('&'); }

    function api(path, body) {
        var init = body ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body), credentials: 'same-origin' }
                        : { credentials: 'same-origin' };
        /* the nutrition endpoints live in app/api/nutrition/ ({ok, error}); patient search is the shell's (care/api/, {status}) */
        var url = path.indexOf('patient_search.php') === 0 ? base_url + 'api/' + path : base_url + '../app/api/nutrition/' + path;
        return fetch(url, init)
            .then(function (r) {
                if (r.status === 401) throw new Error('Your session has expired: sign in again');
                return r.json().catch(function () { return { ok: false, error: 'The server did not answer properly (HTTP ' + r.status + ')' }; });
            }, function () { throw new Error('The server could not be reached'); })
            .then(function (j) {
                if (!j || j.ok === false || (j.status && j.status !== 'success')) throw new Error((j && (j.error || j.message)) || 'Request failed');
                return j;
            });
    }
    function toast(msg, bad) {
        var t = document.getElementById('nutToast');
        if (!t) return;
        t.textContent = msg; t.className = 'nut-toast' + (bad ? ' is-bad' : ''); t.hidden = false;
        clearTimeout(toast.t); toast.t = setTimeout(function () { t.hidden = true; }, bad ? 6000 : 3000);
    }
    function fail(el, e) { el.innerHTML = '<div class="nut-empty">' + esc(e.message || e) + '</div>'; }
    function loadCatalogue() {
        if (CAT) return Promise.resolve();
        return api('catalogue.php').then(function (j) { CAT = j.catalogue; SERVICES = j.services; PRODUCTS = j.products; });
    }
    function svcOpts() { return SERVICES.map(function (s) { return [String(s.id), s.name]; }); }

    /* ---------------------------------------------------------------- the form builder
       spec: {k, l, t: text|number|date|month|select|yn|textarea|checks|section, o, req, w (wide), show(v), dflt, step, help, auto} */
    function field(s, v) {
        if (s.t === 'section') return '<div class="nut-section-label" data-k="' + esc(s.k || '') + '">' + esc(s.l) + '</div>';
        var val = v[s.k] !== undefined && v[s.k] !== null ? v[s.k] : (s.dflt !== undefined ? s.dflt : '');
        var req = s.req ? '<em>*</em>' : '';
        var id = 'nf_' + s.k + '_' + (field.n = (field.n || 0) + 1);
        var h = '<div class="nut-f' + (s.w ? ' is-wide' : '') + '" data-k="' + esc(s.k) + '"><label for="' + id + '">' + esc(s.l) + req + '</label>';
        var common = ' id="' + id + '" name="' + esc(s.k) + '"' + (s.auto ? ' data-auto="1"' : '');
        if (s.t === 'select' || s.t === 'yn') {
            var o = s.t === 'yn' ? [['1', 'Yes'], ['0', 'No']] : (typeof s.o === 'function' ? s.o() : s.o);
            h += '<select' + common + '><option value="">&mdash;</option>' + o.map(function (x) {
                return '<option value="' + esc(x[0]) + '"' + (String(val) === String(x[0]) ? ' selected' : '') + '>' + esc(x[1]) + '</option>';
            }).join('') + '</select>';
        } else if (s.t === 'textarea') {
            h += '<textarea' + common + '>' + esc(val) + '</textarea>';
        } else if (s.t === 'checks') {
            h += '<div class="nut-checks">' + s.o.map(function (x) {
                return '<label><input type="checkbox" name="' + esc(x[0]) + '"' + (String(v[x[0]]) === '1' ? ' checked' : '') + '> ' + esc(x[1]) + '</label>';
            }).join('') + '</div>';
        } else {
            var t = s.t || 'text';
            h += '<input type="' + t + '"' + common + ' value="' + esc(val) + '"' + (s.step ? ' step="' + s.step + '"' : '') +
                 (t === 'number' ? ' inputmode="decimal"' : '') + (s.max ? ' max="' + esc(s.max) + '"' : '') + (s.ph ? ' placeholder="' + esc(s.ph) + '"' : '') + '>';
        }
        if (s.help) h += '<small>' + esc(s.help) + '</small>';
        return h + '</div>';
    }
    function formHtml(specs, v) { return '<div class="nut-form">' + specs.map(function (s) { return field(s, v || {}); }).join('') + '</div>'; }
    function readForm(root) {
        var o = {};
        root.querySelectorAll('input[name], select[name], textarea[name]').forEach(function (el) {
            if (el.closest('.nut-f[hidden]')) return;
            o[el.name] = el.type === 'checkbox' ? (el.checked ? 1 : 0) : el.value.trim();
        });
        return o;
    }
    function bindShow(root, specs) {
        var conditional = specs.filter(function (s) { return s.show; });
        function apply() {
            var v = readFormAll(root);
            conditional.forEach(function (s) {
                var el = root.querySelector('[data-k="' + s.k + '"]');
                if (el) el.hidden = !s.show(v);
            });
        }
        root.addEventListener('change', apply);
        root.addEventListener('input', apply);
        apply();
    }
    function readFormAll(root) {
        var o = {};
        root.querySelectorAll('input[name], select[name], textarea[name]').forEach(function (el) {
            o[el.name] = el.type === 'checkbox' ? (el.checked ? 1 : 0) : el.value.trim();
        });
        return o;
    }
    function checkRequired(root, specs) {
        var v = readForm(root), miss = [];
        specs.forEach(function (s) {
            if (!s.req || s.t === 'section') return;
            var el = root.querySelector('[data-k="' + s.k + '"]');
            if (el && el.hidden) return;
            if (v[s.k] === undefined || v[s.k] === '') miss.push(s.l);
        });
        return miss;
    }
    /** A card holding a form, a message line and a submit button. onSubmit(values) returns a promise. */
    function formCard(el, opts) {
        el.innerHTML = '<div class="nut-card"><div class="nut-card-head"><h3 class="nut-card-title">' + esc(opts.title) + '</h3>' +
            (opts.sub ? '<span class="nut-card-sub">' + opts.sub + '</span>' : '') + '</div>' +
            (opts.note ? '<div class="nut-note' + (opts.noteWarn ? ' is-warn' : '') + '" style="margin-bottom:12px">' + opts.note + '</div>' : '') +
            '<form novalidate>' + formHtml(opts.specs, opts.values) +
            '<div class="nut-actions"><span class="nut-msg"></span>' + (opts.extra || '') +
            '<button type="submit" class="hz-btn ' + (opts.danger ? 'hz-btn-danger' : 'hz-btn-primary') + '">' + esc(opts.button || 'Save') + '</button></div></form></div>';
        var form = el.querySelector('form'), msg = el.querySelector('.nut-msg'), btn = el.querySelector('button[type=submit]');
        bindShow(form, opts.specs);
        if (opts.anthro) bindAssess(form, opts.anthro);
        form.addEventListener('submit', function (ev) {
            ev.preventDefault();
            var miss = checkRequired(form, opts.specs);
            if (miss.length) { msg.className = 'nut-msg is-bad'; msg.textContent = 'Required: ' + miss.join(', '); return; }
            btn.disabled = true; msg.className = 'nut-msg'; msg.textContent = 'Saving…';
            opts.onSubmit(readForm(form)).then(function (r) {
                btn.disabled = false; msg.className = 'nut-msg is-ok'; msg.textContent = 'Saved';
                if (opts.after) opts.after(r);
            }).catch(function (e) {
                btn.disabled = false; msg.className = 'nut-msg is-bad'; msg.textContent = e.message;
            });
        });
        return form;
    }

    /* ---------------------------------------------------------------- anthropometry + live assessment */
    function anthroSpecs(o) {
        o = o || {};
        var s = [{ t: 'section', l: 'Anthropometry' },
            { k: 'weight', l: 'Weight (kg)', t: 'number', step: '0.01', req: o.wReq !== false },
            { k: 'height', l: 'Height / length (cm)', t: 'number', step: '0.1', req: o.hReq !== false },
            { k: 'recumbent', l: 'Measured', t: 'select', o: [['1', 'Lying (length)'], ['0', 'Standing (height)']],
              help: 'Under 2 years: lying; from 2 years: standing (WHO corrects by 0.7 cm otherwise)' },
            { k: 'muac', l: 'MUAC (cm)', t: 'number', step: '0.1', req: !!o.muacReq }];
        if (o.hc) s.push({ k: 'head_circ', l: 'Head circumference (cm)', t: 'number', step: '0.1', req: !!o.hcReq });
        if (o.oedema !== false) s.push({ k: 'oedema', l: 'Oedema', t: 'select', o: opt(CAT.oedema), req: !!o.oedemaReq });
        s.push({ k: '_assess', t: 'assess' });
        return s;
    }
    // the assess placeholder renders as a div, not a field
    var _field = field;
    field = function (s, v) { return s.t === 'assess' ? '<div class="nut-assess" data-assess><div class="nut-assess-for">Enter weight and height to see the z-scores.</div></div>' : _field(s, v); };

    function bindAssess(form, cfg) {
        var box = form.querySelector('[data-assess]');
        if (!box) return;
        var run = debounce(function () {
            var v = readFormAll(form);
            if (!v.weight && !v.height && !v.muac) { box.innerHTML = '<div class="nut-assess-for">Enter weight and height to see the z-scores.</div>'; return; }
            api('anthro.php', { patient_id: cfg.patientId, date: v[cfg.dateKey] || N.today, weight: v.weight, height: v.height,
                                recumbent: v.recumbent, muac: v.muac, head_circ: v.head_circ, oedema: v.oedema })
                .then(function (j) {
                    box.innerHTML = assessHtml(j.assessment, j.patient);
                    var a = j.assessment;
                    var dx = form.querySelector('[name="diagnosis"][data-auto]'), dg = form.querySelector('[name="degree"][data-auto]');
                    if (dx && !dx.dataset.touched) dx.value = a.dx_overall || '';
                    if (dg && !dg.dataset.touched) dg.value = a.deg_overall || '';
                })
                .catch(function (e) { box.innerHTML = '<div class="nut-msg is-bad">' + esc(e.message) + '</div>'; });
        }, 450);
        form.addEventListener('input', function (ev) {
            if (ev.target.name === 'diagnosis' || ev.target.name === 'degree') ev.target.dataset.touched = '1';
            if (['weight', 'height', 'recumbent', 'muac', 'head_circ', 'oedema', cfg.dateKey].indexOf(ev.target.name) > -1) run();
        });
        form.addEventListener('change', function (ev) {
            if (ev.target.name === 'degree') ev.target.dataset.touched = '1';
            if (['recumbent', 'oedema', cfg.dateKey].indexOf(ev.target.name) > -1) run();
        });
        if (cfg.prefill) {
            var hv = cfg.prefill, btn = document.createElement('button');
            btn.type = 'button'; btn.className = 'hz-btn hz-btn-sm';
            btn.textContent = 'Use latest vitals';
            btn.title = Object.keys(hv).map(function (k) { return k + ' ' + hv[k].value + ' (' + hv[k].date + ')'; }).join(', ');
            btn.addEventListener('click', function () {
                ['weight', 'height', 'muac'].forEach(function (k) { var i = form.querySelector('[name="' + k + '"]'); if (i && hv[k]) i.value = hv[k].value; });
                run();
            });
            if (Object.keys(hv).length) form.querySelector('.nut-actions').prepend(btn);
        }
        run();
    }
    function assessHtml(a, p) {
        var rows = [
            ['Weight-for-length/height', a.whz, a.dx_wh, a.deg_wh],
            ['Length/height-for-age', a.haz, a.dx_ha, a.deg_ha],
            ['Weight-for-age', a.waz, a.dx_wa, a.deg_wa],
            ['BMI' + (a.bmi !== null ? ' ' + a.bmi : '') + (a.bmiz !== null ? ' (BMI-for-age)' : ''), a.bmiz, a.dx_bmi, a.deg_bmi],
            ['Head circumference-for-age', a.hcz, null, null],
            ['MUAC-for-age', a.muacz, null, null]
        ].filter(function (r) { return r[1] !== null || r[2] !== null; });
        var h = '<div class="nut-assess-for">Computed for a <b>' + esc(sexText(p.sex).toLowerCase()) + '</b> aged <b>' + esc(ageText(p.age_days)) +
            '</b> on ' + esc(p.date) + (a.table ? ' &middot; ' + esc(a.table) : '') + (a.height_used !== null ? ' &middot; height used ' + esc(a.height_used) + ' cm' : '') + '</div>';
        if (!p.sex) h += '<div class="nut-msg is-bad">No sex on the patient record: z-scores cannot be computed.</div>';
        if (rows.length) {
            h += '<table><thead><tr><th>Index</th><th>z-score</th><th>Diagnosis</th><th>Degree</th></tr></thead><tbody>' + rows.map(function (r) {
                return '<tr><td>' + esc(r[0]) + '</td><td><b>' + zt(r[1]) + '</b></td><td>' + dv(r[2]) + '</td><td>' + degPill(r[3]) + '</td></tr>';
            }).join('') + '</tbody></table>';
            h += '<div style="margin-top:6px;font-size:12.5px">Overall: <b>' + dv(a.dx_overall) + '</b> ' + degPill(a.deg_overall) + '</div>';
        }
        if (a.flags && a.flags.length) h += '<ul class="nut-flags">' + a.flags.map(function (f) { return '<li class="is-' + esc(f.level) + '">' + esc(f.text) + '</li>'; }).join('') + '</ul>';
        return h;
    }
    function dxSpecs() {
        return [{ t: 'section', l: 'Classification (prefilled from the z-scores; edit if needed)' },
            { k: 'diagnosis', l: 'Diagnosis', req: true, auto: true, w: true },
            { k: 'degree', l: 'Malnutrition degree', t: 'select', o: DEGREES.map(function (d) { return [d, d]; }), req: true, auto: true }];
    }

    /* ---------------------------------------------------------------- enrolment fields (shared by the patient page and
       the Register dialog). p = the patient banner (patient.php), pend = the patient's pending referrals,
       from = the referring service to propose (a pending referral's service wins). */
    function enrolSpecs(p, pend, from) {
        var rules = CAT.arm_rules;
        var ageM = p.age_days === null ? null : p.age_days / 30.4375;
        var specs = [
            { k: 'entered_on', l: 'Date of entry', t: 'date', req: true, dflt: N.today, max: N.today },
            { k: 'referred_from_service', l: 'Referred from', t: 'select', o: svcOpts, req: true, dflt: (pend[0] && pend[0].referred_from_service) || from || '' },
            { k: 'arm', l: 'Programme', t: 'select', o: opt(CAT.arms), req: true },
            { k: 'has_disability', l: 'Has disability?', t: 'yn', show: function () { return ageM === null || ageM <= rules.disability_question_max_months; } },
            { k: 'father_name', l: 'Father name', dflt: p.father_name || '' },
            { k: 'mother_name', l: 'Mother name', dflt: p.mother_name || '' },
            { k: 'distance_hf_min', l: 'Distance to nearest HF (minutes)', t: 'number', show: function (v) { return v.arm === '2' || v.arm === '3'; } },
            { t: 'section', k: 's_w', l: 'FBF Women', show: function (v) { return v.arm === '3'; } },
            { k: 'guardian_name', l: 'Husband / guardian names', show: function (v) { return v.arm === '3'; }, dflt: p.spouse_name || '' },
            { k: 'guardian_id', l: 'Husband / guardian ID', show: function (v) { return v.arm === '3'; } },
            { k: 'guardian_phone', l: 'Husband / guardian phone', show: function (v) { return v.arm === '3'; } },
            { k: 'breastfed', l: 'Children being breastfed', t: 'select', o: opt(CAT.breastfed), show: function (v) { return v.arm === '3'; } },
            { k: 'twins_count', l: 'How many twins?', t: 'number', req: true, show: function (v) { return v.arm === '3' && v.breastfed === '2'; } },
            { k: 'birth_order', l: 'Child birth order (N’umwana wa kangahe?)', t: 'number', show: function (v) { return v.arm === '3'; } },
            { k: 'lmp', l: 'LMP', t: 'date', show: function (v) { return v.arm === '3'; } },
            { k: 'delivery_date', l: 'Delivery date', t: 'date', show: function (v) { return v.arm === '3'; } }
        ];
        var hints = [];
        if (p.sex !== 2 || (p.age_years !== null && p.age_years < rules.fbf_women_min_years)) hints.push('FBF Women: female, from ' + rules.fbf_women_min_years + ' years');
        if (ageM !== null && ageM > rules.fbf_children_max_months_disability) hints.push('FBF Children: up to ' + rules.fbf_children_max_months + ' months (' + rules.fbf_children_max_months_disability + ' with a disability)');
        return { specs: specs, hints: hints };
    }

    /* ---------------------------------------------------------------- a dialog (Register a patient) */
    function openDialog(title, sub) {
        var wrap = document.createElement('div');
        wrap.className = 'nut-dialog';
        wrap.innerHTML = '<div class="nut-dialog-box" role="dialog" aria-modal="true" aria-label="' + esc(title) + '"><div class="nut-dialog-head"><div><h3 class="nut-card-title">' + esc(title) + '</h3>' +
            (sub ? '<div class="nut-card-sub">' + sub + '</div>' : '') + '</div><button type="button" class="nut-dialog-x" aria-label="Close">&times;</button></div><div class="nut-dialog-body"></div></div>';
        document.body.appendChild(wrap);
        var api_ = { body: wrap.querySelector('.nut-dialog-body'), box: wrap.querySelector('.nut-dialog-box'), close: close, onClose: null };
        function close() { wrap.remove(); document.removeEventListener('keydown', onKey); if (api_.onClose) api_.onClose(); }
        function onKey(e) { if (e.key === 'Escape' && !api_.box.classList.contains('is-wide')) close(); }   // never while the registration form is open
        wrap.querySelector('.nut-dialog-x').addEventListener('click', close);
        /* no close on a backdrop click: a half-filled registration form must not vanish by accident */
        document.addEventListener('keydown', onKey);
        return api_;
    }

    /**
     * Register a patient in the programme without leaving the page: find them in the Medisoft register (or come with
     * pid from Today's arrivals), then the enrolment form. A patient already enrolled is shown, never enrolled twice.
     * Patients themselves are created at reception, never here (the host owns `patients`).
     */
    function registerDialog(pid, fromService, onDone) {
        var dlg = openDialog('Register a patient in the nutrition programme', 'Find the patient registered at reception, then enrol them in an arm.');
        function step2(id) {
            dlg.body.innerHTML = '<div class="nut-empty">Loading the patient…</div>';
            api('patient.php?' + qs({ patient_id: id })).then(function (r) {
                var p = r.patient, pend = r.referrals.filter(function (x) { return !x.enrolment_id; });
                var head = '<div class="nut-note" style="margin-bottom:12px"><b>' + esc(p.name || ('Patient #' + p.patient_id)) + '</b> &middot; #' + p.patient_id + ' &middot; ' +
                    esc(sexText(p.sex)) + ', ' + esc(ageText(p.age_days)) + (p.dob ? ' (born ' + esc(p.dob) + ')' : '') +
                    (pid ? '' : ' &middot; <a href="#" data-back>choose another patient</a>') + '</div>';
                if (r.open) {
                    dlg.body.innerHTML = head + '<div class="nut-note is-warn">Already enrolled: ' + label(CAT.arms, r.open.arm) + ' since ' + esc(r.open.entered_on) +
                        '. One open episode per patient.</div><div class="nut-actions"><a class="hz-btn hz-btn-primary" href="nut-patient.php?patient_id=' + p.patient_id + '">Open the record</a></div>';
                } else {
                    var es = enrolSpecs(p, pend, fromService);
                    dlg.body.innerHTML = head + '<div id="nutRegForm"></div>';
                    formCard(document.getElementById('nutRegForm'), {
                        title: 'Enrolment', sub: 'One open episode per patient',
                        note: (pend.length ? 'Pending referral: ' + pend.map(function (x) { return esc(x.referral_date) + ' from ' + esc(x.from_service || '?') + ' (' + esc(x.degree) + ')'; }).join('; ') + '. Enrolling links it. ' : '') +
                              (es.hints.length ? 'Eligibility: ' + esc(es.hints.join(' · ')) + '.' : ''),
                        specs: es.specs, values: {}, button: 'Enrol',
                        onSubmit: function (v) { v.patient_id = p.patient_id; return api('enrolment.php?action=save', v); },
                        after: function () { dlg.close(); toast('Patient enrolled'); if (onDone) onDone(p.patient_id); }
                    });
                }
                var back = dlg.body.querySelector('[data-back]');
                if (back) back.addEventListener('click', function (e) { e.preventDefault(); step1(); });
            }).catch(function (e) { fail(dlg.body, e); });
        }
        function step1() {
            dlg.box.classList.remove('is-wide');
            dlg.body.innerHTML = '<div class="nut-reg-find"><div id="nutRegFind"></div><span class="nut-card-sub">or</span>' +
                '<button type="button" class="hz-btn hz-btn-primary" data-new><i class="fas fa-user-plus"></i> New patient</button></div>' +
                '<div class="nut-note" style="margin-top:12px">Search first: a patient already registered must not get a second file. ' +
                'New patient opens the reception registration form (same insurance rules and checks); the patient is also sent to today&rsquo;s Nutrition queue.</div>';
            searchBox(document.getElementById('nutRegFind'), step2, 'Name, patient ID or UPID');
            dlg.body.querySelector('[data-new]').addEventListener('click', newPatient);
            var inp = dlg.body.querySelector('input'); if (inp) inp.focus();
        }
        /* reception's own form, in a frame (care/nut-register.php); its save is reported back by postMessage */
        function newPatient() {
            dlg.box.classList.add('is-wide');
            dlg.body.innerHTML = '<div class="nut-reg-top"><a href="#" data-back>&larr; Back to the search</a>' +
                '<span class="nut-card-sub">Reception registration form. Service is set to Nutrition; change it only if the patient goes elsewhere first.</span></div>' +
                '<iframe class="nut-reg-frame" src="nut-register.php" title="New patient registration"></iframe>';
            dlg.body.querySelector('[data-back]').addEventListener('click', function (e) { e.preventDefault(); step1(); });
            var frame = dlg.body.querySelector('iframe');
            /* fallback: if the save were not reported, reception's script would navigate the frame to its billing page */
            frame.addEventListener('load', function () {
                try {
                    var loc = frame.contentWindow.location;
                    if (/detail\/details\.php$/.test(loc.pathname)) {
                        var id = parseInt(new URLSearchParams(loc.search).get('client_id'), 10);
                        if (id) registered({ patient_id: id, created: true });
                    }
                } catch (e) { /* other origin: ignore */ }
            });
        }
        function registered(m) {
            if (done) return;
            done = true;
            toast(m.created ? 'Patient registered at reception and sent to Nutrition' : 'Patient sent to Nutrition');
            if (onDone) onDone(m.patient_id, true);
            step2(m.patient_id);
            done = false;
        }
        var done = false;
        function onMsg(e) {
            if (e.origin !== window.location.origin || !e.data || e.data.type !== 'nut-registered' || !document.body.contains(dlg.body)) return;
            registered(e.data);
        }
        window.addEventListener('message', onMsg);
        dlg.onClose = function () { window.removeEventListener('message', onMsg); };
        if (pid) step2(pid); else step1();
    }

    /* ---------------------------------------------------------------- patient search (shared) */
    function searchBox(el, onPick, placeholder) {
        el.innerHTML = '<div class="nut-search"><input type="search" placeholder="' + esc(placeholder || 'Find a patient: name, ID or UPID') +
            '" autocomplete="off" spellcheck="false"><div class="nut-results" hidden></div></div>';
        var inp = el.querySelector('input'), res = el.querySelector('.nut-results');
        var go = debounce(function () {
            var q = inp.value.trim();
            if (q.length < 2) { res.hidden = true; return; }
            api('patient_search.php?' + qs({ q: q, service: 1, limit: 15 })).then(function (j) {
                res.hidden = false;
                res.innerHTML = j.rows.length ? j.rows.map(function (r) {
                    return '<a class="nut-result" href="nut-patient.php?patient_id=' + r.client_id + '" data-id="' + r.client_id + '"><b>' + esc(r.name) +
                        '</b><small>#' + r.client_id + ' &middot; ' + esc(r.sex || '?') + ' &middot; ' + esc(ageText(r.age_days)) + (r.upid ? ' &middot; ' + esc(r.upid) : '') + '</small></a>';
                }).join('') : '<div class="nut-result">No patient matches.</div>';
            }).catch(function (e) { res.hidden = false; res.innerHTML = '<div class="nut-result">' + esc(e.message) + '</div>'; });
        }, 300);
        inp.addEventListener('input', go);
        inp.addEventListener('keydown', function (e) { if (e.key === 'Escape') { inp.value = ''; res.hidden = true; } });
        document.addEventListener('click', function (e) { if (!el.contains(e.target)) res.hidden = true; });
        if (onPick) res.addEventListener('click', function (e) {
            var a = e.target.closest('[data-id]'); if (!a) return; e.preventDefault(); res.hidden = true; onPick(parseInt(a.dataset.id, 10));
        });
    }
    function table(cols, rows, opts) {
        opts = opts || {};
        if (!rows.length) return '<div class="nut-empty">' + esc(opts.empty || 'Nothing to show.') + '</div>';
        return '<div class="nut-table-wrap"><table class="nut-table"><thead><tr>' + cols.map(function (c) {
            return '<th' + (c.num ? ' class="num"' : '') + '>' + esc(c.h) + '</th>';
        }).join('') + '</tr></thead><tbody>' + rows.map(function (r) {
            var cls = opts.rowClass ? opts.rowClass(r) : '';
            return '<tr class="' + cls + '"' + (opts.href ? ' data-href="' + esc(opts.href(r)) + '"' : '') + '>' + cols.map(function (c) {
                return '<td' + (c.num ? ' class="num"' : '') + '>' + c.v(r) + '</td>';
            }).join('') + '</tr>';
        }).join('') + '</tbody>' + (opts.foot ? '<tfoot><tr>' + opts.foot + '</tr></tfoot>' : '') + '</table></div>';
    }
    function bindRowLinks(el) {
        el.addEventListener('click', function (e) {
            var tr = e.target.closest('tr[data-href]');
            if (tr && !e.target.closest('a,button')) window.location.href = tr.dataset.href;
        });
    }
    function sevClass(r) { return (r.severe || r.deg_overall === 'Severe' || parseInt(r.oedema, 10) > 0) ? 'is-link is-sev' : r.deg_overall === 'Moderate' ? 'is-link is-mod' : 'is-link'; }

    /* ================================================================ view: programme */
    function viewProgramme() {
        var state = { tab: 'active', arm: '' };
        Promise.all([loadCatalogue(), api('programme.php')]).then(function (res) {
            var d = res[1];
            if (d.arrivals.length) state.tab = 'arrivals';   /* received today first, as the NCD worklist does */
            app.innerHTML = '<div class="nut-card nut-noprint"><div class="nut-card-head"><h3 class="nut-card-title">Nutrition programme</h3>' +
                '<span class="nut-card-sub">' + esc(d.date) + '</span><span class="nut-spacer"></span><div id="nutFind" style="flex:1 1 320px;display:flex;justify-content:flex-end"></div>' +
                (d.can_write ? '<button type="button" class="hz-btn hz-btn-primary" id="nutRegister"><i class="fas fa-user-plus"></i> Register a patient</button>' : '') + '</div>' +
                '<div class="nut-note">Patients sent to Nutrition at reception arrive in <b>Today&rsquo;s arrivals</b>; enrol them there or with <b>Register a patient</b>. Open a patient to record a visit, a distribution or a referral. Malnutrition, FBF Children and FBF Women are the programme arms; well-child growth monitoring has its own register.</div></div>' +
                '<div class="nut-kpis" id="nutKpis"></div><div class="nut-card"><div class="nut-card-head"><div class="nut-tabs" id="nutTabs"></div>' +
                '<span class="nut-spacer"></span><div class="nut-tabs" id="nutArms"></div></div><div id="nutList"></div></div>';
            searchBox(document.getElementById('nutFind'));
            var c = d.counts;
            var kpis = [['arrivals', c.arrivals, 'Received today' + (c.arrivals_to_enrol ? ' (' + c.arrivals_to_enrol + ' to enrol)' : '')], ['arm1', c.arm['1'], CAT.arms['1']], ['arm2', c.arm['2'], CAT.arms['2']], ['arm3', c.arm['3'], CAT.arms['3']],
                        ['referred', c.referred, 'Referred, not enrolled'], ['due', c.due, 'Due within ' + d.rules.due_soon_days + ' days'], ['overdue', c.overdue, 'Overdue'],
                        ['defaulters', c.defaulters, 'Defaulters (> ' + d.rules.defaulter_after_days + ' d late)'], ['severe', c.severe, 'Severe / oedema / MUAC']];
            var kEl = document.getElementById('nutKpis');
            kEl.innerHTML = kpis.map(function (k) {
                return '<button type="button" class="nut-kpi' + ((k[0] === 'overdue' || k[0] === 'defaulters' || k[0] === 'severe') && k[1] > 0 ? ' is-alert' : '') + '" data-k="' + k[0] + '"><b>' + k[1] + '</b><span>' + esc(k[2]) + '</span></button>';
            }).join('');
            kEl.addEventListener('click', function (e) {
                var b = e.target.closest('[data-k]'); if (!b) return;
                var k = b.dataset.k;
                if (k.indexOf('arm') === 0) { state.tab = 'active'; state.arm = k.slice(3); }
                else if (k === 'referred' || k === 'arrivals') { state.tab = k; }
                else if (k === 'due' || k === 'overdue' || k === 'defaulters') { state.tab = k; }
                else { state.tab = 'active'; state.arm = 'severe'; }
                draw();
            });
            document.getElementById('nutTabs').addEventListener('click', function (e) {
                var b = e.target.closest('[data-tab]'); if (b) { state.tab = b.dataset.tab; draw(); }
            });
            document.getElementById('nutArms').addEventListener('click', function (e) {
                var b = e.target.closest('[data-arm]'); if (b) { state.arm = b.dataset.arm; draw(); }
            });
            bindRowLinks(document.getElementById('nutList'));
            var reg = document.getElementById('nutRegister');
            if (reg) reg.addEventListener('click', function () { registerDialog(null, d.service_id, function () { viewProgramme(); }); });
            document.getElementById('nutList').addEventListener('click', function (e) {
                var b = e.target.closest('[data-enrol]'); if (!b) return;
                e.preventDefault(); registerDialog(parseInt(b.dataset.enrol, 10), d.service_id, function () { viewProgramme(); });
            });

            function draw() {
                var byDue = function (k) { return d.active.filter(function (r) { return r.due === k; }).sort(function (a, b) { return (b.days_overdue || 0) - (a.days_overdue || 0) || String(a.next_rdv).localeCompare(String(b.next_rdv)); }); };
                var lists = { due: byDue('due'), overdue: byDue('overdue'), defaulters: byDue('defaulter') };
                document.getElementById('nutTabs').innerHTML = [['arrivals', 'Today’s arrivals', d.arrivals.length], ['active', 'Active', d.active.length], ['due', 'Due', lists.due.length], ['overdue', 'Overdue', lists.overdue.length], ['defaulters', 'Defaulters', lists.defaulters.length], ['referred', 'Referred', d.referred.length]]
                    .map(function (t) { return '<button type="button" class="nut-tab' + (state.tab === t[0] ? ' is-on' : '') + '" data-tab="' + t[0] + '">' + t[1] + '<i>' + t[2] + '</i></button>'; }).join('');
                var arms = document.getElementById('nutArms');
                arms.hidden = state.tab !== 'active';
                arms.innerHTML = [['', 'All arms']].concat(opt(CAT.arms)).concat([['severe', 'Severe / oedema / MUAC']]).map(function (a) {
                    return '<button type="button" class="nut-tab' + (state.arm === a[0] ? ' is-on' : '') + '" data-arm="' + a[0] + '">' + esc(a[1]) + '</button>';
                }).join('');
                var list = document.getElementById('nutList');
                var href = function (r) { return 'nut-patient.php?patient_id=' + r.patient_id; };
                if (state.tab === 'arrivals') {
                    var care = function (r) { return d.service_id ? '../opd/opd-adult.php?' + qs({ service: d.service_id, client_id: r.patient_id, date: d.date }) : null; };
                    list.innerHTML = table([
                        { h: 'Patient', v: function (r) { return '<b>' + esc(r.name || ('#' + r.patient_id)) + '</b><br><small class="hz-muted">#' + r.patient_id + ' &middot; ' + esc(sexText(r.sex)) + ', ' + esc(ageText(r.age_days)) + '</small>'; } },
                        { h: 'Queued', v: function (r) { return r.queued_at ? esc(String(r.queued_at).slice(11, 16) || r.queued_at) : DASH; } },
                        { h: 'Programme', v: function (r) { return r.status === 'enrolled' ? '<span class="nut-pill nut-pill-blue">' + label(CAT.arms, r.arm) + '</span>' : r.status === 'referred' ? '<span class="nut-pill">Referred, not enrolled</span>' : '<span class="nut-pill">Not enrolled</span>'; } },
                        { h: 'Last status', v: function (r) { return r.last ? degPill(r.last.deg_overall) + ' <small class="hz-muted">' + fmtDate(r.last.measured_at) + '</small>' + (parseInt(r.last.oedema, 10) > 0 ? ' <span class="nut-pill nut-pill-red">oedema</span>' : '') : DASH; } },
                        { h: 'Encounter', v: function (r) { return r.closed ? '<span class="nut-pill">closed</span>' : '<span class="nut-pill nut-pill-blue">open</span>'; } },
                        { h: '', v: function (r) { return (r.status !== 'enrolled' && d.can_write ? '<button type="button" class="hz-btn hz-btn-sm hz-btn-primary" data-enrol="' + r.patient_id + '">Enrol</button> ' : '') +
                            (care(r) ? '<a class="hz-btn hz-btn-sm" href="' + esc(care(r)) + '">Consultation</a>' : ''); } }
                    ], d.arrivals, { href: function (r) { return 'nut-patient.php?patient_id=' + r.patient_id; }, rowClass: function () { return 'is-link'; },
                        empty: 'Nobody was sent to Nutrition at reception today. Use Register a patient to enrol someone found in the register.' });
                    return;
                }
                if (state.tab === 'referred') {
                    list.innerHTML = table([
                        { h: 'Patient', v: function (r) { return '<b>' + esc(r.name || ('#' + r.patient_id)) + '</b><br><small class="hz-muted">#' + r.patient_id + ' &middot; ' + esc(sexText(r.sex)) + ', ' + esc(ageText(r.age_days)) + '</small>'; } },
                        { h: 'Referred', v: function (r) { return fmtDate(r.referral_date); } },
                        { h: 'From', v: function (r) { return dv(r.from_service); } },
                        { h: 'Diagnosis', v: function (r) { return dv(r.diagnosis); } },
                        { h: 'Degree', v: function (r) { return degPill(r.degree); } },
                        { h: '', v: function (r) { return '<a class="hz-btn hz-btn-sm hz-btn-primary" href="nut-patient.php?patient_id=' + r.patient_id + '&tab=enrolment">Enrol</a>'; } }
                    ], d.referred, { href: href, rowClass: function (r) { return r.degree === 'Severe' ? 'is-link is-sev' : 'is-link'; }, empty: 'No referral is waiting for enrolment.' });
                    return;
                }
                var rows = lists[state.tab] ? lists[state.tab] : d.active.filter(function (r) {
                    if (state.arm === 'severe') return r.severe;
                    return !state.arm || String(r.arm) === state.arm;
                });
                list.innerHTML = table([
                    { h: 'Patient', v: function (r) { return '<b>' + esc(r.name || ('#' + r.patient_id)) + '</b><br><small class="hz-muted">#' + r.patient_id + ' &middot; ' + esc(sexText(r.sex)) + ', ' + esc(ageText(r.age_days)) + '</small>'; } },
                    { h: 'Programme', v: function (r) { return '<span class="nut-pill nut-pill-blue">' + label(CAT.arms, r.arm) + '</span>'; } },
                    { h: 'Entered', v: function (r) { return fmtDate(r.entered_on); } },
                    { h: 'Visits', num: true, v: function (r) { return esc(r.visits); } },
                    { h: 'Last measured', v: function (r) { return fmtDate(r.last_measured); } },
                    { h: 'W kg', num: true, v: function (r) { return dv(r.weight); } },
                    { h: 'MUAC', num: true, v: function (r) { return dv(r.muac); } },
                    { h: 'W/H z', num: true, v: function (r) { return zt(r.whz); } },
                    { h: 'Last visit', v: function (r) { return fmtDate(r.last_visit); } },
                    { h: 'Degree', v: function (r) { return degPill(r.deg_overall) + (parseInt(r.oedema, 10) > 0 ? ' <span class="nut-pill nut-pill-red">oedema</span>' : ''); } },
                    { h: 'Next appointment', v: function (r) {
                        if (!r.next_rdv) return DASH;
                        return fmtDate(r.next_rdv) + (r.due === 'defaulter' ? ' <span class="nut-pill nut-pill-red">defaulter &middot; ' + r.days_overdue + ' d</span>' : r.due === 'overdue' ? ' <span class="nut-pill nut-pill-red">' + r.days_overdue + ' d overdue</span>' : r.due === 'due' ? ' <span class="nut-pill nut-pill-blue">due</span>' : '');
                    } }
                ], rows, { href: href, rowClass: sevClass, empty: lists[state.tab] ? 'Nobody in this list.' : 'No active episode. Find a patient above to enrol.' });
            }
            draw();
        }).catch(function (e) { fail(app, e); });
    }

    /* ================================================================ view: patient */
    function viewPatient() {
        var pid = N.patientId;
        if (!pid) {
            app.innerHTML = '<div class="nut-card"><div class="nut-card-head"><h3 class="nut-card-title">Open a patient</h3></div><div id="nutFind"></div></div>';
            searchBox(document.getElementById('nutFind'));
            return;
        }
        var D = null, tab = N.tab || 'overview';
        function reload() {
            return Promise.all([loadCatalogue(), api('patient.php?' + qs({ patient_id: pid }))]).then(function (r) { D = r[1]; render(); });
        }
        function anthroOf(id) { for (var i = 0; i < D.anthro.length; i++) if (String(D.anthro[i].id) === String(id)) return D.anthro[i]; return null; }
        function canGrowth() { return D.growth || (D.patient.age_days !== null && D.patient.age_days <= 1826); }

        function render() {
            var p = D.patient, o = D.open;
            var last = D.anthro.length ? D.anthro[D.anthro.length - 1] : null;
            var pend = D.referrals.filter(function (r) { return !r.enrolment_id; });
            var tabs = [['overview', 'Overview', true], ['enrolment', o ? 'Enrolment' : 'Enrol', true],
                ['visits', o ? (String(o.arm) === '1' ? 'Visits' : 'Monthly monitoring') : 'Visits', !!o],
                ['distribution', 'Distribution', !!o && String(o.arm) === '1'], ['growth', 'Growth monitoring', canGrowth()],
                ['chart', 'Growth chart', true], ['referral', 'Referral', true]];
            if (!tabs.some(function (t) { return t[0] === tab && t[2]; })) tab = 'overview';
            app.innerHTML = '<div class="nut-banner"><div><h2>' + esc(p.name || ('Patient #' + p.patient_id)) + '</h2><div class="nut-banner-meta">#' + p.patient_id + ' &middot; ' +
                esc(sexText(p.sex)) + ' &middot; ' + esc(ageText(p.age_days)) + (p.dob ? ' (born ' + esc(p.dob) + ')' : '') + '</div></div><span class="nut-spacer"></span>' +
                (o ? '<span class="nut-pill">' + label(CAT.arms, o.arm) + ' since ' + esc(o.entered_on) + '</span>' : '<span class="nut-pill">Not enrolled</span>') +
                (pend.length ? '<span class="nut-pill">' + pend.length + ' referral' + (pend.length > 1 ? 's' : '') + ' pending</span>' : '') +
                (D.growth ? '<span class="nut-pill">Growth monitoring</span>' : '') +
                (last ? ' ' + degPill(last.deg_overall) : '') + '</div>' +
                '<div class="nut-noprint"><div class="nut-tabs" id="nutPTabs">' + tabs.map(function (t) {
                    return '<button type="button" class="nut-tab' + (t[0] === tab ? ' is-on' : '') + '" data-tab="' + t[0] + '"' + (t[2] ? '' : ' disabled title="' +
                        (t[0] === 'distribution' ? 'For the Malnutrition programme' : t[0] === 'growth' ? 'For children under 5' : 'Enrol the patient first') + '"') + '>' + esc(t[1]) + '</button>';
                }).join('') + '</div></div><div id="nutPanel"></div>';
            if (!p.sex) app.querySelector('.nut-banner').insertAdjacentHTML('afterend', '<div class="nut-note is-warn">The patient record has no sex: z-scores and growth charts cannot be computed. Correct it at reception.</div>');
            if (!p.dob) app.querySelector('.nut-banner').insertAdjacentHTML('afterend', '<div class="nut-note is-warn">The patient record has no readable date of birth: only weight-for-length/height can be computed. Correct it at reception.</div>');
            document.getElementById('nutPTabs').addEventListener('click', function (e) {
                var b = e.target.closest('[data-tab]'); if (!b || b.disabled) return;
                tab = b.dataset.tab;
                history.replaceState(null, '', 'nut-patient.php?' + qs({ patient_id: pid, tab: tab }));
                render();
            });
            var panel = document.getElementById('nutPanel');
            ({ overview: pOverview, enrolment: pEnrolment, visits: pVisits, distribution: pDistribution, growth: pGrowth, chart: pChart, referral: pReferral })[tab](panel);
        }
        function saved(msg) { return function () { toast(msg || 'Saved'); return reload(); }; }

        /* ---- overview */
        function pOverview(el) {
            var last = D.anthro.length ? D.anthro[D.anthro.length - 1] : null;
            var ctx = function (a) { return a.growth_id ? 'Growth monitoring' : a.enrolment_id ? 'Programme' : 'Referral'; };
            el.innerHTML = '<div class="nut-grid2"><div class="nut-card"><div class="nut-card-head"><h3 class="nut-card-title">Latest measurement</h3></div><div id="nutLast"></div></div>' +
                '<div class="nut-card"><div class="nut-card-head"><h3 class="nut-card-title">Programme</h3></div><div id="nutProg"></div></div></div>' +
                '<div class="nut-card"><div class="nut-card-head"><h3 class="nut-card-title">All measurements</h3><span class="nut-card-sub">z-scores as computed on the day, for the age shown</span></div>' +
                table([
                    { h: 'Date', v: function (a) { return fmtDate(a.measured_at); } },
                    { h: 'Age', v: function (a) { return esc(ageText(a.age_days)); } },
                    { h: 'Weight', num: true, v: function (a) { return dv(a.weight); } },
                    { h: 'Height', num: true, v: function (a) { return dv(a.height) + (a.recumbent === null ? '' : String(a.recumbent) === '1' ? ' <small class="hz-muted">L</small>' : ' <small class="hz-muted">H</small>'); } },
                    { h: 'MUAC', num: true, v: function (a) { return dv(a.muac); } },
                    { h: 'HC', num: true, v: function (a) { return dv(a.head_circ); } },
                    { h: 'Oedema', v: function (a) { return a.oedema === null ? DASH : label(CAT.oedema, a.oedema); } },
                    { h: 'W/H', num: true, v: function (a) { return zt(a.whz); } },
                    { h: 'H/A', num: true, v: function (a) { return zt(a.haz); } },
                    { h: 'W/A', num: true, v: function (a) { return zt(a.waz); } },
                    { h: 'BMI', num: true, v: function (a) { return dv(a.bmi); } },
                    { h: 'BMI/A', num: true, v: function (a) { return zt(a.bmiz); } },
                    { h: 'HC/A', num: true, v: function (a) { return zt(a.hcz); } },
                    { h: 'Degree', v: function (a) { return degPill(a.deg_overall); } },
                    { h: 'Recorded in', v: function (a) { return esc(ctx(a)); } }
                ], D.anthro.slice().reverse(), { rowClass: function (a) { return a.deg_overall === 'Severe' ? 'is-sev' : a.deg_overall === 'Moderate' ? 'is-mod' : ''; }, empty: 'No measurement recorded in the nutrition module yet.' }) + '</div>';
            var lastEl = document.getElementById('nutLast');
            if (!last) lastEl.innerHTML = '<div class="nut-empty">No measurement yet.</div>';
            else lastEl.innerHTML = '<div class="nut-assess">' + assessHtml({
                whz: num(last.whz), haz: num(last.haz), waz: num(last.waz), bmiz: num(last.bmiz), hcz: num(last.hcz), muacz: num(last.muacz), bmi: num(last.bmi),
                dx_wh: last.dx_wh, deg_wh: last.deg_wh, dx_ha: last.dx_ha, deg_ha: last.deg_ha, dx_wa: last.dx_wa, deg_wa: last.deg_wa,
                dx_bmi: last.dx_bmi, deg_bmi: last.deg_bmi, dx_overall: last.dx_overall, deg_overall: last.deg_overall, height_used: null, table: null, flags: []
            }, { sex: last.sex, age_days: last.age_days, date: last.measured_at }) + '</div>';
            var o = D.open, pr = document.getElementById('nutProg');
            var pend = D.referrals.filter(function (r) { return !r.enrolment_id; });
            var h = '';
            if (o) {
                var nextF = D.followups.filter(function (f) { return String(f.enrolment_id) === String(o.id); })[0];
                var nextM = D.fbf.filter(function (f) { return String(f.enrolment_id) === String(o.id); })[0];
                var nx = (nextF && nextF.next_rdv) || (nextM && nextM.next_rdv) || null;
                h += '<table class="nut-table"><tbody><tr><td>Programme</td><td><b>' + label(CAT.arms, o.arm) + '</b></td></tr><tr><td>Entered</td><td>' + fmtDate(o.entered_on) +
                    '</td></tr><tr><td>Referred from</td><td>' + esc(svcName(o.referred_from_service)) + '</td></tr><tr><td>Next appointment</td><td>' + fmtDate(nx) + '</td></tr></tbody></table>';
            } else {
                h += '<div class="nut-note">Not in the programme. ' + (pend.length ? pend.length + ' referral(s) waiting. ' : '') + '<a href="#" data-go="enrolment">Enrol</a></div>';
            }
            var past = D.enrolments.filter(function (e) { return String(e.status) === '2'; });
            if (past.length) h += '<div style="margin-top:10px">' + table([
                { h: 'Past episode', v: function (e) { return label(CAT.arms, e.arm); } },
                { h: 'Entered', v: function (e) { return fmtDate(e.entered_on); } },
                { h: 'Discharged', v: function (e) { return fmtDate(e.discharge_date); } },
                { h: 'Status', v: function (e) { return label(CAT.discharge_status, e.discharge_status); } },
                { h: 'Degree', v: function (e) { return degPill(e.discharge_degree); } }
            ], past) + '</div>';
            pr.innerHTML = h;
            pr.addEventListener('click', function (e) { var a = e.target.closest('[data-go]'); if (a) { e.preventDefault(); tab = a.dataset.go; render(); } });
        }
        function svcName(id) { for (var i = 0; i < SERVICES.length; i++) if (String(SERVICES[i].id) === String(id)) return SERVICES[i].name; return id ? '#' + id : '—'; }

        /* ---- enrolment + discharge */
        function pEnrolment(el) {
            var p = D.patient, o = D.open;
            var pend = D.referrals.filter(function (r) { return !r.enrolment_id; });
            var es = enrolSpecs(p, pend, N.from), specs = es.specs, hints = es.hints;
            el.innerHTML = '<div id="nutEnrol"></div><div id="nutDis"></div><div id="nutPast"></div>';
            formCard(document.getElementById('nutEnrol'), {
                title: o ? 'Open episode' : 'Enrol in the nutrition programme',
                sub: o ? label(CAT.arms, o.arm) + ' since ' + esc(o.entered_on) : 'One open episode per patient',
                note: (pend.length && !o ? 'Pending referral: ' + pend.map(function (r) { return esc(r.referral_date) + ' from ' + esc(r.from_service || '?') + ', ' + esc(r.diagnosis) + ' (' + esc(r.degree) + ')'; }).join('; ') + '. Enrolling links it. ' : '') +
                      (hints.length ? 'Eligibility: ' + esc(hints.join(' · ')) + '.' : ''),
                specs: specs, values: o || {}, button: o ? 'Save changes' : 'Enrol',
                onSubmit: function (v) { v.patient_id = pid; if (o) v.id = o.id; return api('enrolment.php?action=save', v); },
                after: saved(o ? 'Episode updated' : 'Patient enrolled')
            });
            if (o) {
                var last = D.anthro.filter(function (a) { return String(a.enrolment_id) === String(o.id); }).pop();
                formCard(document.getElementById('nutDis'), {
                    title: 'Discharge from the programme', danger: true, button: 'Discharge',
                    specs: [
                        { k: 'discharge_status', l: 'Discharging status', t: 'select', o: opt(CAT.discharge_status), req: true },
                        { k: 'discharge_date', l: 'Discharge date', t: 'date', req: true, dflt: N.today, max: N.today },
                        { k: 'discharge_diagnosis', l: 'Diagnosis', req: true, dflt: last ? last.dx_overall || '' : '', w: true },
                        { k: 'discharge_degree', l: 'Degree', t: 'select', o: DEGREES.map(function (d) { return [d, d]; }), req: true, dflt: last ? last.deg_overall || '' : '' }
                    ],
                    onSubmit: function (v) { v.id = o.id; return api('enrolment.php?action=discharge', v); },
                    after: saved('Patient discharged from the programme')
                });
            }
        }

        /* ---- visits by arm */
        function pVisits(el) {
            var o = D.open;
            if (!o) { el.innerHTML = '<div class="nut-empty">Enrol the patient first.</div>'; return; }
            if (String(o.arm) === '1') return visitsMalnutrition(el, o);
            return visitsFbf(el, o);
        }
        function visitsMalnutrition(el, o) {
            var mine = D.followups.filter(function (f) { return String(f.enrolment_id) === String(o.id); });
            el.innerHTML = '<div id="nutVForm"></div><div class="nut-card"><div class="nut-card-head"><h3 class="nut-card-title">Visits in this episode</h3></div>' + table([
                { h: 'Visit', v: function (f) { return fmtDate(f.visit_date); } },
                { h: 'Weight', num: true, v: function (f) { var a = anthroOf(f.anthro_id); return a ? dv(a.weight) : DASH; } },
                { h: 'Height', num: true, v: function (f) { var a = anthroOf(f.anthro_id); return a ? dv(a.height) : DASH; } },
                { h: 'MUAC', num: true, v: function (f) { var a = anthroOf(f.anthro_id); return a ? dv(a.muac) : DASH; } },
                { h: 'Oedema', v: function (f) { var a = anthroOf(f.anthro_id); return a && a.oedema !== null ? label(CAT.oedema, a.oedema) : DASH; } },
                { h: 'W/H', num: true, v: function (f) { var a = anthroOf(f.anthro_id); return a ? zt(a.whz) : DASH; } },
                { h: 'H/A', num: true, v: function (f) { var a = anthroOf(f.anthro_id); return a ? zt(a.haz) : DASH; } },
                { h: 'W/A', num: true, v: function (f) { var a = anthroOf(f.anthro_id); return a ? zt(a.waz) : DASH; } },
                { h: 'HIV', v: function (f) { return yn(f.test_hiv); } },
                { h: 'TB', v: function (f) { return yn(f.screening_tb); } },
                { h: 'Diagnosis', v: function (f) { return dv(f.diagnosis); } },
                { h: 'Degree', v: function (f) { return degPill(f.degree); } },
                { h: 'Product', v: function (f) { return f.product_item ? esc(prodName(f.product_item)) : DASH; } },
                { h: 'Next', v: function (f) { return fmtDate(f.next_rdv); } }
            ], mine, { empty: 'No visit recorded yet.', rowClass: function (f) { return f.degree === 'Severe' ? 'is-sev' : f.degree === 'Moderate' ? 'is-mod' : ''; } }) + '</div>';
            var specs = [{ k: 'visit_date', l: 'Visit date', t: 'date', req: true, dflt: N.today, max: N.today }]
                .concat(anthroSpecs({ oedemaReq: true }))
                .concat([{ t: 'section', l: 'Screening' }, { k: 'test_hiv', l: 'Test HIV', t: 'yn', req: true }, { k: 'screening_tb', l: 'Screening TB', t: 'yn', req: true }])
                .concat(dxSpecs())
                .concat([{ t: 'section', l: 'Treatment and plan' },
                    { k: 'product_item', l: 'Product given', t: 'select', o: PRODUCTS.map(function (x) { return [String(x.id), x.name]; }), help: PRODUCTS.length ? 'Dispense it through Treatment as usual; this records which product' : 'No nutrition product in the host product list yet' },
                    { k: 'next_rdv', l: 'Next appointment', t: 'date' },
                    { k: 'counselling', l: 'Nutritional education / counselling', t: 'textarea', w: true },
                    { k: 'notes', l: 'Notes', t: 'textarea', w: true }]);
            formCard(document.getElementById('nutVForm'), {
                title: 'Malnutrition follow-up visit', sub: 'Saving the same day again replaces that day’s visit',
                specs: specs, values: {}, button: 'Save visit', anthro: { patientId: pid, dateKey: 'visit_date', prefill: D.host_vitals },
                onSubmit: function (v) { v.enrolment_id = o.id; return api('followup.php', v); },
                after: saved('Visit saved')
            });
        }
        function prodName(id) { for (var i = 0; i < PRODUCTS.length; i++) if (String(PRODUCTS[i].id) === String(id)) return PRODUCTS[i].name; return '#' + id; }

        function visitsFbf(el, o) {
            var women = String(o.arm) === '3';
            var mine = D.fbf.filter(function (f) { return String(f.enrolment_id) === String(o.id); });
            var cols = [
                { h: 'Month', v: function (f) { return esc(f.month_label); } },
                { h: 'Visit', v: function (f) { return fmtDate(f.visit_date); } },
                { h: 'Weight', num: true, v: function (f) { var a = anthroOf(f.anthro_id); return a ? dv(a.weight) : DASH; } },
                { h: 'MUAC', num: true, v: function (f) { var a = anthroOf(f.anthro_id); return a ? dv(a.muac) : DASH; } },
                women ? { h: 'BMI', num: true, v: function (f) { var a = anthroOf(f.anthro_id); return a ? dv(a.bmi) : DASH; } }
                      : { h: 'W/H', num: true, v: function (f) { var a = anthroOf(f.anthro_id); return a ? zt(a.whz) : DASH; } },
                { h: 'Status', v: function (f) { var a = anthroOf(f.anthro_id); return a ? degPill(a.deg_overall) : DASH; } },
                { h: 'Malnourished', v: function (f) { return yn(f.malnourished); } },
                women ? { h: 'ANC done', v: function (f) { return [1, 2, 3, 4].filter(function (i) { return String(f['anc' + i]) === '1'; }).map(function (i) { return 'ANC' + i; }).join(', ') || DASH; } }
                      : { h: 'Mebend. / Vit A / Vacc.', v: function (f) { return yn(f.mebendazole) + ' / ' + yn(f.vitamin_a) + ' / ' + yn(f.vaccines_complete); } },
                { h: 'FBF packets', num: true, v: function (f) { return dv(f.fbf_packets); } },
                { h: 'Next', v: function (f) { return fmtDate(f.next_rdv); } }
            ];
            el.innerHTML = '<div id="nutVForm"></div><div class="nut-card"><div class="nut-card-head"><h3 class="nut-card-title">Monthly monitoring</h3></div>' +
                table(cols, mine, { empty: 'No month recorded yet.' }) + '</div>';
            var specs = [{ k: 'month_label', l: 'Month', t: 'month', req: true, dflt: N.today.slice(0, 7) },
                { k: 'visit_date', l: women ? 'Visit date (Itariki yafatiyeho FBF)' : 'Visit date', t: 'date', dflt: N.today, max: N.today },
                { k: 'next_rdv', l: 'Next appointment', t: 'date' }]
                .concat(anthroSpecs({ wReq: false, hReq: false, hc: !women }))
                .concat([{ t: 'section', l: 'This month' },
                    { k: 'days_last_fbf', l: 'Days the last FBF provision lasted', t: 'number' },
                    { k: 'complications', l: 'Other complications' },
                    { k: 'malnourished', l: 'Malnutrition', t: 'yn' },
                    { k: 'transferred', l: 'Transferred', t: 'yn', req: true, show: function (v) { return v.malnourished === '1'; } }]);
            if (women) {
                specs.push({ t: 'section', l: 'Antenatal care and family planning' });
                [1, 2, 3, 4].forEach(function (i) {
                    specs.push({ k: 'anc' + i, l: 'ANC ' + i + ' done', t: 'yn' });
                    specs.push({ k: 'anc' + i + '_date', l: 'ANC ' + i + ' date', t: 'date', req: true, show: function (v) { return v['anc' + i] === '1'; } });
                });
                specs.push({ k: 'fp_using', l: 'Currently using family planning', t: 'yn' });
                specs.push({ k: 'fp_method', l: 'Method', t: 'select', o: CAT.fp_methods.map(function (m) { return [m, m]; }), req: true, show: function (v) { return v.fp_using === '1'; } });
                specs.push({ t: 'section', l: 'Supplies' }, { k: 'rutf_qty', l: 'RUTF (quantity)', t: 'number' });
            } else {
                specs.push({ t: 'section', l: 'Child health' },
                    { k: 'mebendazole', l: 'Mebendazole', t: 'yn' }, { k: 'vitamin_a', l: 'Vitamin A', t: 'yn' },
                    { k: 'vaccines_complete', l: 'All relevant vaccines received', t: 'yn' },
                    { k: 'foods', l: 'Foods', t: 'checks', w: true, o: opt(CAT.foods).map(function (f) { return ['foods_' + f[0], f[1]]; }) },
                    { t: 'section', l: 'Supplies' });
            }
            specs.push({ k: 'fbf_packets', l: 'FBF quantity (packets)', t: 'number' }, { k: 'observation', l: 'Observation', t: 'textarea', w: true });
            formCard(document.getElementById('nutVForm'), {
                title: (women ? 'FBF Women' : 'FBF Children') + ' — monthly monitoring', sub: 'Saving the same month again replaces it',
                specs: specs, values: {}, button: 'Save month', anthro: { patientId: pid, dateKey: 'visit_date', prefill: D.host_vitals },
                onSubmit: function (v) { v.enrolment_id = o.id; return api('fbf.php', v); },
                after: saved('Month saved')
            });
        }

        /* ---- distribution ledger */
        function pDistribution(el) {
            var o = D.open;
            el.innerHTML = '<div id="nutDForm"></div><div class="nut-card"><div class="nut-card-head"><h3 class="nut-card-title">Distribution ledger</h3></div>' + table([
                { h: 'Date', v: function (d) { return fmtDate(d.dist_date); } },
                { h: 'Product', v: function (d) { return dv(d.product); } },
                { h: 'Quantity', num: true, v: function (d) { return dv(d.quantity); } },
                { h: 'Purchased under', v: function (d) { return label(CAT.funders, d.funder); } },
                { h: 'Met criteria', v: function (d) { return label(CAT.criteria, d.criteria_code); } },
                { h: 'TRACnet', v: function (d) { return dv(d.tracnet); } },
                { h: 'Host order', v: function (d) { return '#' + esc(d.order_id) + (String(d.order_deleted) === '1' ? ' <span class="nut-pill nut-pill-red">cancelled</span>' : ''); } },
                { h: 'Dispensed', v: function (d) { return d.dispensed === null ? DASH : (String(d.dispensed) === '1' ? 'Yes' : 'Not yet'); } },
                { h: 'Invoiced', v: function (d) { return d.invoiced === null ? DASH : (String(d.invoiced) === '1' ? 'Yes' : 'Not yet'); } }
            ], D.distributions, { empty: 'Nothing distributed yet.' }) + '</div>';
            var f = document.getElementById('nutDForm');
            f.innerHTML = '<div class="nut-empty">Looking for dispensed nutrition products…</div>';
            api('distribution.php?' + qs({ patient_id: pid })).then(function (j) {
                var free = j.orders.filter(function (x) { return !x.ledger_id; });
                if (!PRODUCTS.length) {
                    f.innerHTML = '<div class="nut-note is-warn">No nutrition product (RUTF, FBF / CSB+, Ongera, milk) exists in the host product list yet. ' +
                        'A distribution is recorded against a dispensing made through Treatment, so the products must be added to the stock first (requirements D6).</div>';
                    return;
                }
                if (!free.length) {
                    f.innerHTML = '<div class="nut-note">No dispensing of a nutrition product for this patient in the last 90 days that is not already in the ledger. ' +
                        'Dispense the product through Treatment (that moves the stock), then record it here.</div>';
                    return;
                }
                formCard(f, {
                    title: 'Record a distribution', sub: 'One hand-out = one host dispensing = one ledger row',
                    specs: [
                        { k: 'order_id', l: 'Dispensing (host order)', t: 'select', req: true, w: true, o: free.map(function (x) { return [String(x.order_id), x.d + ' · ' + x.product + ' × ' + (+x.quantity) + (String(x.dispensed) === '1' ? ' · dispensed' : ' · not yet dispensed')]; }) },
                        { k: 'funder', l: 'Purchased under', t: 'select', o: opt(CAT.funders), req: true },
                        { k: 'criteria_code', l: 'Met criteria', t: 'select', o: opt(CAT.criteria), req: true },
                        { k: 'tracnet', l: 'TRACnet number' }
                    ],
                    onSubmit: function (v) { v.enrolment_id = o.id; return api('distribution.php', v); },
                    after: saved('Distribution recorded')
                });
            }).catch(function (e) { fail(f, e); });
        }

        /* ---- growth monitoring */
        function pGrowth(el) {
            var g = D.growth, p = D.patient;
            el.innerHTML = '<div id="nutGReg"></div><div id="nutGVisit"></div><div id="nutGList"></div>';
            var regSpecs = [
                { k: 'mother', l: 'Mother', req: true, dflt: p.mother_name || '' },
                { k: 'father', l: 'Father', req: true, dflt: p.father_name || '' },
                { k: 'birth_weight', l: 'Birth weight (kg)', t: 'number', step: '0.01', req: true },
                { k: 'birth_height', l: 'Birth length (cm)', t: 'number', step: '0.1', req: true },
                { k: 'ubudehe', l: 'Ubudehe' },
                { k: 'special_condition', l: 'Special growth condition', t: 'select', o: opt(CAT.special_conditions), dflt: '5' },
                { k: 'gmfcs', l: 'CP GMFCS level', t: 'select', o: CAT.gmfcs.map(function (x, i) { return [String(i + 1), x]; }), req: true, show: function (v) { return v.special_condition === '1'; } },
                { k: 'ga_weeks', l: 'Gestational age at birth (weeks)', t: 'number', req: true, show: function (v) { return v.special_condition === '4'; } }
            ];
            var regEl = document.getElementById('nutGReg');
            formCard(regEl, {
                title: g ? 'Growth monitoring record' : 'Register for growth monitoring', sub: g ? 'Registered ' + esc(String(g.created_at).slice(0, 10)) : 'Well-child register, children under 5',
                note: 'Special-condition charts (Brooks CP, Down, Turner, Fenton preterm) are not built until the centre confirms it follows such children (D8); the WHO standard is used for every child.',
                specs: regSpecs, values: g || {}, button: g ? 'Save record' : 'Register',
                onSubmit: function (v) { v.patient_id = pid; return api('growth.php', v); },
                after: saved(g ? 'Record saved' : 'Child registered')
            });
            if (!g) return;
            var yes = function (k, l) { return { k: k, l: l, t: 'yn', req: true }; };
            formCard(document.getElementById('nutGVisit'), {
                title: 'Growth monitoring visit', sub: 'Saving the same day again replaces that visit',
                specs: [{ k: 'visit_date', l: 'Visit date', t: 'date', req: true, dflt: N.today, max: N.today }]
                    .concat(anthroSpecs({ hc: true, hcReq: true, oedemaReq: true }))
                    .concat([{ k: 'complications', l: 'Other complications', w: true },
                        { t: 'section', l: 'Feeding' },
                        yes('breastfeeding', 'Currently breastfeeding'), yes('exclusive_bf', 'Exclusively'),
                        yes('vita_deworm_6m', 'Vitamin A + deworming in the past 6 months'), yes('mnp_monthly', 'Receiving MNP / Ongera every month'),
                        yes('milk_substitute', 'Milk substitute'), { k: 'meals', l: 'Meals per day & size' },
                        { k: 'foods', l: 'Foods', t: 'checks', w: true, o: opt(CAT.foods).map(function (f) { return ['foods_' + f[0], f[1]]; }) },
                        { t: 'section', l: 'Treatment given today' },
                        yes('vitamin_a', 'Vitamin A'), yes('mebendazole', 'Mebendazole'), yes('mnp', 'MNP / Ongera'),
                        { k: 'observation', l: 'Observation', t: 'textarea', w: true }]),
                values: {}, button: 'Save visit', anthro: { patientId: pid, dateKey: 'visit_date', prefill: D.host_vitals },
                onSubmit: function (v) { v.growth_id = g.id; return api('growth_visit.php', v); },
                after: saved('Growth visit saved')
            });
            document.getElementById('nutGList').innerHTML = '<div class="nut-card"><div class="nut-card-head"><h3 class="nut-card-title">Visits</h3></div>' + table([
                { h: 'Date', v: function (v) { return fmtDate(v.visit_date); } },
                { h: 'Age', v: function (v) { var a = anthroOf(v.anthro_id); return a ? esc(ageText(a.age_days)) : DASH; } },
                { h: 'Corrected age', v: function (v) { return v.corrected_age_days === null ? DASH : esc(ageText(v.corrected_age_days)); } },
                { h: 'Weight', num: true, v: function (v) { var a = anthroOf(v.anthro_id); return a ? dv(a.weight) : DASH; } },
                { h: 'Height', num: true, v: function (v) { var a = anthroOf(v.anthro_id); return a ? dv(a.height) : DASH; } },
                { h: 'HC', num: true, v: function (v) { var a = anthroOf(v.anthro_id); return a ? dv(a.head_circ) : DASH; } },
                { h: 'W/H', num: true, v: function (v) { var a = anthroOf(v.anthro_id); return a ? zt(a.whz) : DASH; } },
                { h: 'W/A', num: true, v: function (v) { var a = anthroOf(v.anthro_id); return a ? zt(a.waz) : DASH; } },
                { h: 'H/A', num: true, v: function (v) { var a = anthroOf(v.anthro_id); return a ? zt(a.haz) : DASH; } },
                { h: 'HC/A', num: true, v: function (v) { var a = anthroOf(v.anthro_id); return a ? zt(a.hcz) : DASH; } },
                { h: 'Degree', v: function (v) { var a = anthroOf(v.anthro_id); return a ? degPill(a.deg_overall) : DASH; } },
                { h: 'Breastfeeding', v: function (v) { return yn(v.breastfeeding); } }
            ], D.growth_visits, { empty: 'No visit yet.' }) + '</div>';
        }

        /* ---- growth chart */
        function pChart(el) {
            var idx = [['wfa', 'Weight-for-age'], ['lhfa', 'Length/height-for-age'], ['wfh', 'Weight-for-length/height'], ['hcfa', 'Head circumference-for-age'], ['bfa', 'BMI-for-age']];
            var cur = 'wfa';
            el.innerHTML = '<div class="nut-card"><div class="nut-card-head"><h3 class="nut-card-title">Growth chart</h3><span class="nut-spacer"></span><div class="nut-tabs" id="nutIdx"></div></div><div id="nutChart" class="nut-chart"></div></div>';
            function go() {
                document.getElementById('nutIdx').innerHTML = idx.map(function (x) { return '<button type="button" class="nut-tab' + (x[0] === cur ? ' is-on' : '') + '" data-i="' + x[0] + '">' + x[1] + '</button>'; }).join('');
                var c = document.getElementById('nutChart');
                c.innerHTML = '<div class="nut-empty">Drawing…</div>';
                api('chart.php?' + qs({ patient_id: pid, index: cur })).then(function (j) { c.innerHTML = chartSvg(j); }).catch(function (e) { fail(c, e); });
            }
            document.getElementById('nutIdx').addEventListener('click', function (e) { var b = e.target.closest('[data-i]'); if (b) { cur = b.dataset.i; go(); } });
            go();
        }

        /* ---- referral */
        function pReferral(el) {
            el.innerHTML = '<div id="nutRForm"></div><div class="nut-card"><div class="nut-card-head"><h3 class="nut-card-title">Referrals</h3></div>' + table([
                { h: 'Date', v: function (r) { return fmtDate(r.referral_date); } },
                { h: 'From', v: function (r) { return dv(r.from_service); } },
                { h: 'Diagnosis', v: function (r) { return dv(r.diagnosis); } },
                { h: 'Degree', v: function (r) { return degPill(r.degree); } },
                { h: 'Notes', v: function (r) { return dv(r.notes); } },
                { h: 'Status', v: function (r) { return r.enrolment_id ? '<span class="nut-pill">Enrolled</span>' : '<span class="nut-pill nut-pill-blue">Waiting</span>'; } }
            ], D.referrals, { empty: 'No referral.' }) + '</div>';
            formCard(document.getElementById('nutRForm'), {
                title: 'Refer to nutrition', sub: 'The patient then shows on the programme page as referred, not enrolled',
                specs: [{ k: 'referred_from_service', l: 'Referred from', t: 'select', o: svcOpts, req: true, dflt: N.from || '' },
                    { k: 'referral_date', l: 'Referral date', t: 'date', req: true, dflt: N.today, max: N.today }]
                    .concat(anthroSpecs({ oedema: true }))
                    .concat(dxSpecs())
                    .concat([{ k: 'notes', l: 'Clinical notes', t: 'textarea', req: true, w: true }]),
                values: {}, button: 'Save referral', anthro: { patientId: pid, dateKey: 'referral_date', prefill: D.host_vitals },
                onSubmit: function (v) { v.patient_id = pid; return api('referral.php', v); },
                after: saved('Referral saved')
            });
        }

        reload().catch(function (e) { fail(app, e); });
    }

    /* ---------------------------------------------------------------- the chart (inline SVG, no library) */
    function chartSvg(j) {
        var W = 820, H = 440, L = 54, R = 54, T = 18, B = 44;
        var cv = j.curves, pts = j.points;
        if (!cv.length) return '<div class="nut-empty">No WHO reference for this index at this age.</div>';
        var xs = cv.map(function (r) { return r[0]; }), x0 = Math.min.apply(null, xs), x1 = Math.max.apply(null, xs);
        var ys = [];
        cv.forEach(function (r) { ys.push(r[1], r[5]); });
        pts.forEach(function (p) { if (p.x >= x0 && p.x <= x1) ys.push(p.y); });
        var y0 = Math.min.apply(null, ys), y1 = Math.max.apply(null, ys), pad = (y1 - y0) * 0.05;
        y0 = Math.max(0, y0 - pad); y1 += pad;
        var sx = function (x) { return L + (x - x0) / (x1 - x0) * (W - L - R); };
        var sy = function (y) { return H - B - (y - y0) / (y1 - y0) * (H - T - B); };
        function step(span) { var s = Math.pow(10, Math.floor(Math.log10(span / 8))); return [1, 2, 5, 10].map(function (m) { return m * s; }).filter(function (v) { return span / v <= 10; })[0] || s * 10; }
        var g = '';
        var ys0 = step(y1 - y0);
        for (var y = Math.ceil(y0 / ys0) * ys0; y <= y1; y += ys0) g += '<line class="grid" x1="' + L + '" x2="' + (W - R) + '" y1="' + sy(y) + '" y2="' + sy(y) + '"/><text class="tick" x="' + (L - 6) + '" y="' + (sy(y) + 3) + '" text-anchor="end">' + +y.toFixed(1) + '</text>';
        var xs0 = j.x_label.indexOf('months') > -1 ? (x1 - x0 > 60 ? 12 : x1 - x0 > 24 ? 6 : 2) : step(x1 - x0);
        for (var x = Math.ceil(x0 / xs0) * xs0; x <= x1 + 1e-9; x += xs0) g += '<line class="grid" y1="' + T + '" y2="' + (H - B) + '" x1="' + sx(x) + '" x2="' + sx(x) + '"/><text class="tick" y="' + (H - B + 14) + '" x="' + sx(x) + '" text-anchor="middle">' + +x.toFixed(1) + '</text>';
        var line = function (col, cls) { return '<polyline class="' + cls + '" points="' + cv.map(function (r) { return sx(r[0]).toFixed(1) + ',' + sy(r[col]).toFixed(1); }).join(' ') + '"/>'; };
        var lastRow = cv[cv.length - 1];
        var tag = function (col, t) { return '<text class="tick" x="' + (W - R + 4) + '" y="' + (sy(lastRow[col]) + 3) + '">' + t + '</text>'; };
        var inPts = pts.filter(function (p) { return p.x >= x0 && p.x <= x1; });
        var svg = '<svg viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="' + esc(j.label) + '">' + g +
            '<line class="ax" x1="' + L + '" x2="' + (W - R) + '" y1="' + (H - B) + '" y2="' + (H - B) + '"/><line class="ax" x1="' + L + '" x2="' + L + '" y1="' + T + '" y2="' + (H - B) + '"/>' +
            line(1, 'l3') + line(2, 'l2') + line(3, 'l0') + line(4, 'l2') + line(5, 'l3') +
            tag(1, '−3') + tag(2, '−2') + tag(3, '0') + tag(4, '+2') + tag(5, '+3') +
            (inPts.length > 1 ? '<polyline class="ptl" points="' + inPts.map(function (p) { return sx(p.x).toFixed(1) + ',' + sy(p.y).toFixed(1); }).join(' ') + '"/>' : '') +
            inPts.map(function (p) { return '<circle class="pt" r="4.5" cx="' + sx(p.x).toFixed(1) + '" cy="' + sy(p.y).toFixed(1) + '"><title>' + esc(p.date) + ': ' + p.y + (p.z !== null ? ' (z ' + zt(p.z) + ')' : '') + '</title></circle>'; }).join('') +
            '<text class="lbl" x="' + ((W + L - R) / 2) + '" y="' + (H - 8) + '" text-anchor="middle">' + esc(j.x_label) + '</text>' +
            '<text class="lbl" transform="translate(14 ' + ((H - B + T) / 2) + ') rotate(-90)" text-anchor="middle">' + esc(j.y_label) + '</text></svg>';
        return svg + '<div class="nut-legend"><span><i style="background:var(--hz-success)"></i>Median</span><span><i style="background:var(--hz-accent)"></i>±2 SD</span>' +
            '<span><i style="background:var(--hz-danger)"></i>±3 SD</span><span><i style="background:var(--hz-navy)"></i>This ' + (j.sex === 1 ? 'boy' : 'girl') + ' (' + inPts.length + ' point' + (inPts.length === 1 ? '' : 's') + ')</span>' +
            '<span>' + esc(j.label) + ' &middot; ' + esc(j.source) + '</span></div>' +
            (pts.length > inPts.length ? '<div class="nut-note" style="margin-top:8px">' + (pts.length - inPts.length) + ' measurement(s) fall outside this chart’s range.</div>' : '');
    }

    /* ================================================================ view: growth register */
    function viewGrowth() {
        Promise.all([loadCatalogue(), api('growth.php')]).then(function (r) {
            var d = r[1];
            app.innerHTML = '<div class="nut-card"><div class="nut-card-head"><h3 class="nut-card-title">Child growth monitoring</h3><span class="nut-card-sub">' + d.growth.length +
                ' children registered</span><span class="nut-spacer"></span><div id="nutFind" style="flex:1 1 320px;display:flex;justify-content:flex-end"></div></div>' +
                '<div class="nut-note" style="margin-bottom:12px">Find a child to register or to record a visit. Well children under 5; a sick or malnourished child goes to the programme.</div><div id="nutList"></div></div>';
            searchBox(document.getElementById('nutFind'), function (id) { window.location.href = 'nut-patient.php?' + qs({ patient_id: id, tab: 'growth' }); }, 'Find a child to register or follow');
            var list = document.getElementById('nutList');
            list.innerHTML = table([
                { h: 'Child', v: function (g) { return '<b>' + esc(g.name || ('#' + g.patient_id)) + '</b><br><small class="hz-muted">#' + g.patient_id + ' &middot; ' + esc(sexText(g.sex)) + ', ' + esc(ageText(g.age_days)) + '</small>'; } },
                { h: 'Special condition', v: function (g) { return String(g.special_condition) === '5' ? DASH : label(CAT.special_conditions, g.special_condition); } },
                { h: 'Visits', num: true, v: function (g) { return esc(g.visits); } },
                { h: 'Last visit', v: function (g) { return fmtDate(g.last_visit); } },
                { h: 'Last result', v: function (g) { return dv(g.dx_overall); } },
                { h: 'Degree', v: function (g) { return degPill(g.deg_overall); } }
            ], d.growth, { href: function (g) { return 'nut-patient.php?patient_id=' + g.patient_id + '&tab=growth'; }, rowClass: sevClass, empty: 'No child registered yet.' });
            bindRowLinks(list);
        }).catch(function (e) { fail(app, e); });
    }

    /* ================================================================ view: reports */
    function viewReports() {
        var first = N.today.slice(0, 8) + '01';
        var st = { kind: N.tab || 'distribution', from: first, to: N.today };
        loadCatalogue().then(function () {
            app.innerHTML = '<div class="nut-card nut-noprint"><div class="nut-card-head"><div class="nut-tabs" id="nutRTabs"></div><span class="nut-spacer"></span>' +
                '<label class="nut-card-sub">From <input type="date" id="nutFrom" value="' + st.from + '"></label><label class="nut-card-sub">To <input type="date" id="nutTo" value="' + st.to + '"></label>' +
                '<button type="button" class="hz-btn hz-btn-sm" id="nutCsv">Export CSV</button><button type="button" class="hz-btn hz-btn-sm" onclick="window.print()">Print</button></div>' +
                '<div class="nut-note">HMIS nutrition sections are not built until their format is settled with the MoH (requirements D9).</div></div><div class="nut-card"><div id="nutReport"></div></div>';
            var tabs = [['distribution', 'Distribution report'], ['register', 'Register'], ['fbf', 'FBF monthly'], ['growth', 'Growth monitoring'], ['selftest', 'Self-test']];
            var csv = [];
            function go() {
                document.getElementById('nutRTabs').innerHTML = tabs.map(function (t) { return '<button type="button" class="nut-tab' + (st.kind === t[0] ? ' is-on' : '') + '" data-k="' + t[0] + '">' + t[1] + '</button>'; }).join('');
                var el = document.getElementById('nutReport');
                el.innerHTML = '<div class="nut-empty">Loading…</div>';
                if (st.kind === 'selftest') return selftest(el);
                api('report.php?' + qs(st)).then(function (j) { csv = ({ distribution: repDist, register: repReg, fbf: repFbf, growth: repGrowth })[st.kind](el, j); }).catch(function (e) { fail(el, e); });
            }
            document.getElementById('nutRTabs').addEventListener('click', function (e) { var b = e.target.closest('[data-k]'); if (b) { st.kind = b.dataset.k; go(); } });
            ['nutFrom', 'nutTo'].forEach(function (id) { document.getElementById(id).addEventListener('change', function (e) { st[id === 'nutFrom' ? 'from' : 'to'] = e.target.value; go(); }); });
            document.getElementById('nutCsv').addEventListener('click', function () {
                if (!csv.length) { toast('Nothing to export', true); return; }
                var text = csv.map(function (r) { return r.map(function (c) { c = c === null || c === undefined ? '' : String(c); return /[",\n]/.test(c) ? '"' + c.replace(/"/g, '""') + '"' : c; }).join(','); }).join('\r\n');
                var a = document.createElement('a');
                a.href = URL.createObjectURL(new Blob(['﻿' + text], { type: 'text/csv' }));
                a.download = 'nutrition-' + st.kind + '-' + st.from + '-' + st.to + '.csv';
                a.click();
            });
            go();
        }).catch(function (e) { fail(app, e); });

        function head(t, j) { return '<div class="nut-card-head"><h3 class="nut-card-title">' + esc(t) + '</h3><span class="nut-card-sub">' + esc(j.from) + ' to ' + esc(j.to) + '</span></div>'; }
        function repDist(el, j) {
            var totQ = 0, totB = 0;
            j.summary.forEach(function (s) { totQ += +s.quantity; });
            totB = {}; j.rows.forEach(function (r) { totB[r.patient_id] = 1; });
            el.innerHTML = head('Distribution report', j) + table([
                { h: 'Product', v: function (s) { return dv(s.product); } },
                { h: 'Purchased under', v: function (s) { return label(CAT.funders, s.funder); } },
                { h: 'Met criteria', v: function (s) { return label(CAT.criteria, s.criteria_code); } },
                { h: 'Hand-outs', num: true, v: function (s) { return esc(s.handouts); } },
                { h: 'Beneficiaries', num: true, v: function (s) { return esc(s.beneficiaries); } },
                { h: 'Quantity', num: true, v: function (s) { return esc(+s.quantity); } }
            ], j.summary, { empty: 'No distribution in this period.', foot: j.summary.length ? '<td colspan="3">Total</td><td class="num">' + j.rows.length + '</td><td class="num">' + Object.keys(totB).length + '</td><td class="num">' + totQ + '</td>' : '' }) +
                '<div class="nut-card-head" style="margin-top:16px"><h3 class="nut-card-title">Hand-outs</h3></div>' + table([
                { h: 'Date', v: function (r) { return fmtDate(r.dist_date); } }, { h: 'Patient', v: function (r) { return esc(r.name || '#' + r.patient_id); } },
                { h: 'Product', v: function (r) { return dv(r.product); } }, { h: 'Quantity', num: true, v: function (r) { return esc(+r.quantity); } },
                { h: 'Funder', v: function (r) { return label(CAT.funders, r.funder); } }, { h: 'Criteria', v: function (r) { return label(CAT.criteria, r.criteria_code); } },
                { h: 'TRACnet', v: function (r) { return dv(r.tracnet); } }
            ], j.rows, { empty: 'No hand-out.' });
            return [['Product', 'Purchased under', 'Met criteria', 'Hand-outs', 'Beneficiaries', 'Quantity']].concat(j.summary.map(function (s) {
                return [s.product, CAT.funders[s.funder], CAT.criteria[s.criteria_code], s.handouts, s.beneficiaries, +s.quantity];
            }));
        }
        function repReg(el, j) {
            el.innerHTML = head('Nutrition register', j) + table([
                { h: 'Entered', v: function (r) { return fmtDate(r.entered_on); } },
                { h: 'Patient', v: function (r) { return '<a href="nut-patient.php?patient_id=' + r.patient_id + '">' + esc(r.name || '#' + r.patient_id) + '</a>'; } },
                { h: 'Sex', v: function (r) { return esc(sexText(r.sex)); } }, { h: 'Age at entry', v: function (r) { return esc(ageText(r.age_days)); } },
                { h: 'Programme', v: function (r) { return label(CAT.arms, r.arm); } }, { h: 'From', v: function (r) { return dv(r.from_service); } },
                { h: 'W', num: true, v: function (r) { return dv(r.weight); } }, { h: 'H', num: true, v: function (r) { return dv(r.height); } },
                { h: 'MUAC', num: true, v: function (r) { return dv(r.muac); } }, { h: 'W/H', num: true, v: function (r) { return zt(r.whz); } },
                { h: 'Entry degree', v: function (r) { return degPill(r.deg_overall); } },
                { h: 'Discharged', v: function (r) { return r.discharge_date ? fmtDate(r.discharge_date) + ' &middot; ' + label(CAT.discharge_status, r.discharge_status) : DASH; } }
            ], j.rows, { empty: 'Nobody entered or left the programme in this period.' });
            return [['Entered', 'Patient ID', 'Name', 'Sex', 'Programme', 'From', 'Weight', 'Height', 'MUAC', 'WHZ', 'Entry degree', 'Discharged', 'Discharge status']].concat(j.rows.map(function (r) {
                return [r.entered_on, r.patient_id, r.name, sexText(r.sex), CAT.arms[r.arm], r.from_service, r.weight, r.height, r.muac, r.whz, r.deg_overall, r.discharge_date, CAT.discharge_status[r.discharge_status] || ''];
            }));
        }
        function repFbf(el, j) {
            el.innerHTML = head('FBF monthly monitoring', j) + table([
                { h: 'Month', v: function (r) { return esc(r.month_label); } }, { h: 'Programme', v: function (r) { return label(CAT.arms, r.arm); } },
                { h: 'Patient', v: function (r) { return '<a href="nut-patient.php?patient_id=' + r.patient_id + '">' + esc(r.name || '#' + r.patient_id) + '</a>'; } },
                { h: 'W', num: true, v: function (r) { return dv(r.weight); } }, { h: 'MUAC', num: true, v: function (r) { return dv(r.muac); } },
                { h: 'Status', v: function (r) { return degPill(r.deg_overall); } }, { h: 'Malnourished', v: function (r) { return yn(r.malnourished); } },
                { h: 'FBF packets', num: true, v: function (r) { return dv(r.fbf_packets); } }, { h: 'RUTF', num: true, v: function (r) { return dv(r.rutf_qty); } }
            ], j.rows, { empty: 'No FBF month in this period.' });
            return [['Month', 'Programme', 'Patient ID', 'Name', 'Weight', 'MUAC', 'Status', 'Malnourished', 'FBF packets', 'RUTF']].concat(j.rows.map(function (r) {
                return [r.month_label, CAT.arms[r.arm], r.patient_id, r.name, r.weight, r.muac, r.deg_overall, r.malnourished, r.fbf_packets, r.rutf_qty];
            }));
        }
        function repGrowth(el, j) {
            var n = { Severe: 0, Moderate: 0, Normal: 0 };
            j.rows.forEach(function (r) { if (n[r.deg_overall] !== undefined) n[r.deg_overall]++; });
            el.innerHTML = head('Growth monitoring visits', j) + '<div class="nut-note" style="margin-bottom:10px">' + j.rows.length + ' visits: ' + n.Severe + ' severe, ' + n.Moderate + ' moderate, ' + n.Normal + ' normal.</div>' + table([
                { h: 'Date', v: function (r) { return fmtDate(r.visit_date); } },
                { h: 'Child', v: function (r) { return '<a href="nut-patient.php?patient_id=' + r.patient_id + '&tab=growth">' + esc(r.name || '#' + r.patient_id) + '</a>'; } },
                { h: 'Age', v: function (r) { return esc(ageText(r.age_days)); } }, { h: 'W', num: true, v: function (r) { return dv(r.weight); } },
                { h: 'H', num: true, v: function (r) { return dv(r.height); } }, { h: 'HC', num: true, v: function (r) { return dv(r.head_circ); } },
                { h: 'W/H', num: true, v: function (r) { return zt(r.whz); } }, { h: 'W/A', num: true, v: function (r) { return zt(r.waz); } },
                { h: 'H/A', num: true, v: function (r) { return zt(r.haz); } }, { h: 'Degree', v: function (r) { return degPill(r.deg_overall); } }
            ], j.rows, { empty: 'No growth visit in this period.' });
            return [['Date', 'Patient ID', 'Name', 'Age (days)', 'Weight', 'Height', 'HC', 'WHZ', 'WAZ', 'HAZ', 'HCZ', 'Degree']].concat(j.rows.map(function (r) {
                return [r.visit_date, r.patient_id, r.name, r.age_days, r.weight, r.height, r.head_circ, r.whz, r.waz, r.haz, r.hcz, r.deg_overall];
            }));
        }
        function selftest(el) {
            api('selftest.php?format=json').then(function (j) {
                var s = j.summary;
                el.innerHTML = '<div class="nut-card-head"><h3 class="nut-card-title">Self-test</h3><span class="nut-card-sub"><span class="nut-st-pass">' + s.PASS + ' pass</span> &middot; <span class="nut-st-warn">' +
                    s.WARN + ' to review</span> &middot; <span class="nut-st-fail">' + s.FAIL + ' fail</span></span></div>' + table([
                    { h: 'Result', v: function (c) { return '<span class="nut-st-' + c[0].toLowerCase() + '">' + esc(c[0]) + '</span>'; } },
                    { h: 'Check', v: function (c) { return esc(c[1]); } }
                ], j.lines);
            }).catch(function (e) { fail(el, e); });
        }
    }

    ({ programme: viewProgramme, patient: viewPatient, growth: viewGrowth, reports: viewReports }[N.view] || viewProgramme)();
})();
