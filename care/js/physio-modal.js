/* =============================================================================
   care/js/physio-modal.js - Physiotherapy examination (18 Dec 2026, service 15).
   Adds its own step, "Physio exam", right after Screening in the care modal of opd/opd-adult.php
   (profile 'physio' in care-profiles.js = the adult profile + this file). Every field saves on its
   own when it changes (app/api/physio/exam.php, table phy_exam) and shows saving / saved / NOT saved.
   Nothing is prefilled. Exposes window.HZ_PHYSIO_UI = { extend, todo, overviewRows, stepIcons }.
   ========================================================================== */
(function () {
    var HZ = window.HZ_CARE || {};
    var API = (window.base_url || '') + '../app/api/physio/exam.php';
    var KEY = { patient_id: HZ.clientId, date: HZ.date, service: HZ.service };
    var S = { exam: null, canWrite: true, loaded: false };

    var PAIN_TYPE = { 1: 'Sharp', 2: 'Dull / aching', 3: 'Burning', 4: 'Throbbing', 5: 'Radiating', 6: 'Other' };
    var ONSET = { 1: 'Acute', 2: 'Subacute', 3: 'Chronic' };
    var ONSET_SUB = { 1: '< 6 weeks', 2: '6 - 12 weeks', 3: '> 12 weeks' };
    var ROM = { 1: 'Full', 2: 'Limited' };
    var FUNC = { 1: 'Independent', 2: 'Needs some help', 3: 'Dependent' };
    var FREQ = { 1: 'Daily', 2: '3 x / week', 3: '2 x / week', 4: 'Weekly' };
    var MODS = { 1: 'Exercise therapy', 2: 'Manual therapy', 3: 'Electrotherapy', 4: 'Heat / cold therapy', 5: 'Gait training', 6: 'Education / home programme' };
    var MRC = { 0: 'No contraction', 1: 'Flicker', 2: 'Moves, no gravity', 3: 'Against gravity', 4: 'Some resistance', 5: 'Normal' };

    function esc(t) {
        return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }
    function assign(a, b) { Object.keys(b || {}).forEach(function (k) { a[k] = b[k]; }); return a; }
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

    /* ---------------- markup ---------------- */
    function seg(field, opts, subs) {
        return '<div class="hz-seg hz-phy-seg" role="radiogroup">' + Object.keys(opts).map(function (k) {
            return '<label class="hz-seg-opt"><input type="radio" name="phy_' + field + '" value="' + k + '" data-phy="' + field + '"><b>' + esc(opts[k]) + '</b>' +
                (subs && subs[k] ? '<span>' + esc(subs[k]) + '</span>' : '') + '</label>';
        }).join('') + '</div>';
    }
    function f(label, inner, cls) {
        return '<div class="hz-rx-f hz-phy-f' + (cls ? ' ' + cls : '') + '"><label>' + label + '</label>' + inner + '<span class="hz-phy-state" aria-live="polite"></span></div>';
    }
    function text(field, rows, ph) {
        return '<textarea class="form-control hz-phy-text" rows="' + (rows || 2) + '" data-phy="' + field + '" placeholder="' + esc(ph || '') + '"></textarea>';
    }
    function card(title, sub, body, cls) {
        return '<section class="hz-rx hz-phy-card' + (cls ? ' ' + cls : '') + '"><div class="hz-cs-head"><div><div class="hz-cs-title">' + title + '</div>' +
            (sub ? '<div class="hz-cs-sub">' + sub + '</div>' : '') + '</div></div>' + body + '</section>';
    }
    function markup() {
        var pain = '<div class="hz-phy-pain" role="radiogroup">';
        for (var i = 0; i <= 10; i++) pain += '<label class="hz-phy-p' + (i <= 3 ? ' lo' : i <= 6 ? ' mid' : ' hi') + '"><input type="radio" name="phy_pain_score" value="' + i + '" data-phy="pain_score"><b>' + i + '</b></label>';
        pain += '</div><div class="hz-phy-scale"><span>No pain</span><span>Worst pain</span></div>';
        var mods = '<div class="hz-phy-mods" id="phyMods"><span class="hz-phy-wait">Loading the treatment options...</span></div>';
        var mrc = {}; Object.keys(MRC).forEach(function (k) { mrc[k] = k; });
        return '<div class="hz-phy" id="phyExam">' +
            '<div class="hz-phy-top"><div><b>Physiotherapy examination</b><span>Each answer saves on its own when you change it.</span></div><span class="hz-phy-count" id="phyCount"></span></div>' +
            '<div class="hz-phy-grid">' +
            card('1. Pain', 'Score, where and what kind', f('Pain score (0 - 10)', pain) +
                '<div class="hz-phy-two">' + f('Site', '<input type="text" class="form-control" maxlength="255" data-phy="pain_site" placeholder="e.g. lower back, right knee">') +
                f('Onset', seg('pain_onset', ONSET, ONSET_SUB)) + '</div>' + f('Type of pain', seg('pain_type', PAIN_TYPE))) +
            card('2. Observation', 'Posture, gait, swelling, deformity, scars', f('What you observed', text('observation', 6, 'e.g. antalgic gait, swelling of the right knee'))) +
            card('3. Range of motion', 'Active and passive movement', f('Range of motion', seg('rom_status', ROM)) + f('Joints / movements and degrees', text('rom_note', 3, 'e.g. knee flexion 0-90 deg (normal 0-135)'))) +
            card('4. Muscle strength', 'Oxford / MRC scale 0 - 5', f('Grade (weakest muscle group)', seg('strength_grade', mrc, MRC), 'hz-phy-mrc') + f('Muscles tested', text('strength_note', 2, 'e.g. quadriceps right 3/5'))) +
            card('5. Function', 'Daily activities (ADLs), walking, transfers', f('Level', seg('function_level', FUNC)) + f('Limitations', text('function_note', 2, 'e.g. cannot climb stairs, needs help to dress'))) +
            card('6. Special tests', 'Tests done and result', f('Tests', text('special_tests', 4, 'e.g. SLR positive at 40 deg on the left'))) +
            card('7. Assessment &amp; treatment plan', 'Physiotherapy diagnosis, what will be done and for how long',
                '<div class="hz-phy-two">' + f('Physiotherapy diagnosis', text('physio_diagnosis', 3)) + f('Goals', text('goals', 3, 'e.g. walk without crutches in 4 weeks')) + '</div>' +
                f('Treatment given / planned', mods) + f('Treatment plan details', text('treatment_plan', 3)) +
                '<div class="hz-phy-three">' + f('Sessions planned', '<input type="number" class="form-control" min="1" max="200" step="1" inputmode="numeric" data-phy="sessions_planned">') +
                f('Frequency', seg('session_frequency', FREQ)) + f('Next appointment (RDV)', '<input type="date" class="form-control" data-phy="next_rdv">') + '</div>' +
                '<div class="hz-phy-defaults" id="phyDefaults" hidden></div>', 'hz-phy-wide') +
            '</div></div>';
    }

    /* ---------------- values ---------------- */
    function valueOf(field) {
        var els = document.querySelectorAll('[data-phy="' + field + '"]');
        if (!els.length) return null;
        var e0 = els[0];
        if (e0.type === 'radio') { var c = document.querySelector('[data-phy="' + field + '"]:checked'); return c ? c.value : ''; }
        if (e0.type === 'checkbox') return [].filter.call(els, function (e) { return e.checked; }).map(function (e) { return e.value; }).join(',');
        return e0.value;
    }
    function fill(row, skip) {
        document.querySelectorAll('[data-phy]').forEach(function (el) {
            var field = el.getAttribute('data-phy');
            if (skip && field === skip) return;
            if (el === document.activeElement && el.type !== 'radio' && el.type !== 'checkbox') return;
            var v = row ? row[field] : null;
            if (el.type === 'radio') el.checked = v !== null && v !== undefined && String(v) === el.value;
            else if (el.type === 'checkbox') el.checked = v ? String(v).split(',').indexOf(el.value) !== -1 : false;
            else el.value = v === null || v === undefined ? '' : v;
        });
        count();
    }
    function count() {
        var fields = {}, done = 0;
        document.querySelectorAll('[data-phy]').forEach(function (el) { fields[el.getAttribute('data-phy')] = 1; });
        var keys = Object.keys(fields);
        keys.forEach(function (k) { var v = valueOf(k); if (v !== null && String(v).trim() !== '') done++; });
        var c = document.getElementById('phyCount');
        if (c) c.textContent = done + ' of ' + keys.length + ' answered';
        var tab = document.getElementById('nav-physio-tab');
        if (tab) tab.classList.toggle('hz-phy-has', done > 0);
    }
    function stateOf(el) { var w = el.closest('.hz-phy-f'); return w ? w.querySelector(':scope > .hz-phy-state') : null; }
    function setState(st, kind, msg, retry) {
        if (!st) return;
        st.className = 'hz-phy-state is-' + kind;
        st.innerHTML = (kind === 'saving' ? '<i class="fas fa-circle-notch fa-spin"></i> ' : kind === 'saved' ? '<i class="fas fa-check"></i> ' : '<i class="fas fa-exclamation-triangle"></i> ') + esc(msg);
        if (retry) { var b = document.createElement('button'); b.type = 'button'; b.className = 'hz-btn hz-btn-sm'; b.textContent = 'Retry'; b.addEventListener('click', retry); st.appendChild(b); }
        clearTimeout(st.__t);
        if (kind === 'saved') st.__t = setTimeout(function () { st.className = 'hz-phy-state'; st.textContent = ''; }, 3500);
    }
    function save(el) {
        var field = el.getAttribute('data-phy'), st = stateOf(el);
        if (!S.loaded) { setState(st, 'err', 'NOT saved: the examination is still loading'); return; }
        if (!S.canWrite) { setState(st, 'err', 'NOT saved: your role may not record the physiotherapy examination'); return; }
        setState(st, 'saving', 'Saving...');
        call(API, assign({ field: field, value: valueOf(field) }, KEY))
            .then(function (d) { S.exam = d.exam; fill(S.exam, field); count(); setState(st, 'saved', 'Saved'); })
            .catch(function (e) { setState(st, 'err', 'NOT saved: ' + e.message, function () { save(el); }); });
    }
    function bind(root) {
        root.querySelectorAll('[data-phy]').forEach(function (el) {
            el.addEventListener('change', function () { save(el); });
        });
    }
    function lock(on, msg) {
        document.querySelectorAll('[data-phy]').forEach(function (el) { el.disabled = on; });
        var top = document.querySelector('#phyExam .hz-phy-top');
        if (msg && top && !document.getElementById('phyMsg')) top.insertAdjacentHTML('afterend', '<div class="hz-phy-msg" id="phyMsg">' + esc(msg) + '</div>');
    }
    /* 18 Dec 2026: the treatment options and the session defaults come from Physiotherapy > Settings */
    function renderMods(settings) {
        var box = document.getElementById('phyMods'); if (!box) return;
        var mine = S.exam && S.exam.plan_modalities ? String(S.exam.plan_modalities).split(',') : [];
        var list = (settings && settings.modalities) || Object.keys(MODS).map(function (k) { return { code: +k, label: MODS[k], active: 1 }; });
        box.innerHTML = list.filter(function (m) { return m.active || mine.indexOf(String(m.code)) !== -1; }).map(function (m) {
            return '<label class="hz-phy-mod"><input type="checkbox" value="' + esc(m.code) + '" data-phy="plan_modalities"><span>' + esc(m.label) + '</span></label>';
        }).join('') || '<span class="hz-phy-wait">No treatment option is set: add them in Physiotherapy &gt; Settings.</span>';
        bind(box);
    }
    function renderDefaults(settings) {
        var box = document.getElementById('phyDefaults'); if (!box || !settings || !settings.default_sessions) return;
        box.hidden = false;
        box.innerHTML = '<span>Unit default: <b>' + esc(settings.default_sessions) + ' sessions</b>, <b>' + esc(FREQ[settings.default_frequency] || '') + '</b></span>' +
            '<button type="button" class="hz-btn hz-btn-sm" id="phyUseDef">Use the default</button>';
        document.getElementById('phyUseDef').addEventListener('click', function () {
            var n = document.querySelector('[data-phy="sessions_planned"]'), fr = document.querySelector('[data-phy="session_frequency"][value="' + settings.default_frequency + '"]');
            if (n && !n.disabled) { n.value = settings.default_sessions; save(n); }
            if (fr && !fr.disabled) { fr.checked = true; save(fr); }
        });
    }
    function load() {
        lock(true);
        call(API + '?' + qs(KEY)).then(function (d) {
            S.exam = d.exam; S.canWrite = d.can_write !== false; S.loaded = true;
            renderMods(d.settings); renderDefaults(d.settings);
            fill(S.exam);
            lock(!S.canWrite, S.canWrite ? null : 'Your role may read but not record the physiotherapy examination.');
        }).catch(function (e) {
            lock(true, 'Could not load the examination (' + e.message + '). The fields are locked so nothing is overwritten; close and reopen the patient to try again.');
        });
    }

    /* ---------------- the step ---------------- */
    function extend(x) {
        var b = document.createElement('button');
        b.type = 'button';
        b.id = 'nav-physio-tab';
        b.className = 'nav-link border border-info mr-1';
        b.setAttribute('data-bs-toggle', 'tab');
        b.setAttribute('data-bs-target', '#nav-physio');
        b.setAttribute('role', 'tab');
        b.textContent = 'Physio exam';
        var after = document.getElementById('nav-imci-tab');
        if (after && after.parentNode === x.nav) x.nav.insertBefore(b, after.nextSibling); else x.nav.appendChild(b);
        var p = document.createElement('div');
        p.id = 'nav-physio';
        p.className = 'tab-pane fade';
        p.setAttribute('role', 'tabpanel');
        p.innerHTML = markup();
        x.content.appendChild(p);
        bind(p);
        if (!HZ.clientId) { lock(true, 'Open a patient from the Physiotherapy queue before recording this.'); return; }
        load();
    }
    function todo(list) {
        if (!S.loaded || !S.exam) { list.push(['Physiotherapy examination not recorded', 'nav-physio-tab']); return; }
        if (!S.exam.physio_diagnosis) list.push(['Physiotherapy diagnosis not written', 'nav-physio-tab']);
    }
    function overviewRows(dl, none) {
        var e = S.loaded ? S.exam : null;
        var wait = S.loaded ? 'not recorded' : 'loading...';
        var pain = e && e.pain_score !== null && e.pain_score !== undefined
            ? '<b>' + esc(e.pain_score) + ' / 10</b>' + (e.pain_site ? ' ' + esc(e.pain_site) : '') : none(wait);
        return dl('Pain', pain) +
               dl('Physio diagnosis', e && e.physio_diagnosis ? esc(e.physio_diagnosis) : none(wait)) +
               dl('Next RDV', e && e.next_rdv ? '<b>' + esc(e.next_rdv) + '</b>' : none(S.loaded ? 'not set' : '-'));
    }

    window.HZ_PHYSIO_UI = {
        extend: extend, todo: todo, overviewRows: overviewRows,
        stepIcons: {
            'Physio exam': '<circle cx="12" cy="4.5" r="2"/><path d="M12 7v6l-3 7.5"/><path d="M12 13l3 7.5"/><path d="M6.5 10.5l5.5-2 5.5 2"/>'
        }
    };
})();
