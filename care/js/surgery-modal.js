/* Surgical records inside step 4 (opd/surgery.php, service 8, PLANS/12-surgery). No extra primary tab.
   Registers the care-modal profile 'surgery' (the adult profile unchanged + these records) so care-profiles.js
   is not edited. Loaded after care-profiles.js and before care-modal.js. Markup: opd/sections/surgery.php.
   Step 4 gets an internal sidebar: Screening (OPD Adults' screening, moved as it is) + the surgical sections.
   Saves go to app/api/surgery/procedure.php and the shared history API; the server owns every rule. */
(function () {
    var PROFILES = window.HZ_CARE_PROFILES;
    if (!PROFILES || !PROFILES.adult) throw new Error('surgery-modal.js: load js/care-profiles.js first.');
    var HZ = window.HZ_CARE || {};
    var CAT = window.HZ_SG_CATALOGUE || {};
    var ROOT = typeof base_url === 'string' ? base_url : '';
    var API = ROOT + '../app/api/surgery/procedure.php';
    var HISTORY_API = ROOT + '../app/api/care/history.php';
    var KEY = { patient_id: HZ.clientId, date: HZ.date };
    var S = { procs: [], acts: [], past: [], hist: null, canWrite: true, sel: null, loaded: false, err: null, section: null };
    var PROC_SECS = { preop: 1, check: 1, anaes: 1, op: 1, postop: 1, finish: 1 };

    function esc(t) {
        return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }
    function label(list, code) {
        if (code === null || code === undefined || code === '') return '';
        return (CAT[list] || {})[String(code)] || '';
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
                if (!r.ok || d.status === 'error' || d.ok === false) {
                    var err = new Error(d.message || d.error || ('HTTP ' + r.status)); err.data = d; throw err;
                }
                return d;
            });
        }, function () { throw new Error('the server could not be reached'); });
    }
    function refreshOverview() {
        var c = document.getElementById('nav-tabContent'); if (c) c.dispatchEvent(new Event('change', { bubbles: true }));
    }
    function setState(el, kind, text, retry) {
        if (!el) return;
        el.className = 'hz-sg-state is-' + kind;
        el.innerHTML = (kind === 'saving' ? '<i class="fas fa-circle-notch fa-spin"></i> ' : kind === 'saved' ? '<i class="fas fa-check"></i> ' : kind === 'err' ? '<i class="fas fa-exclamation-triangle"></i> ' : '') + esc(text);
        if (retry) {
            var b = document.createElement('button'); b.type = 'button'; b.className = 'hz-btn hz-btn-sm'; b.textContent = 'Retry';
            b.addEventListener('click', retry); el.appendChild(b);
        }
        clearTimeout(el.__t);
        if (kind === 'saved') el.__t = setTimeout(function () { el.className = 'hz-sg-state'; el.textContent = ''; }, 4000);
    }
    function stateOf(el) {
        var f = el.closest('.hz-sg-f');
        return f ? f.querySelector(':scope > .hz-sg-state') : null;
    }
    function current() {
        for (var i = 0; i < S.procs.length; i++) if (String(S.procs[i].id) === String(S.sel)) return S.procs[i];
        return null;
    }
    function locked(p) { return !S.canWrite || !p || String(p.status) === '2'; }
    function putProc(p) {
        var hit = false;
        S.procs = S.procs.map(function (x) { if (String(x.id) === String(p.id)) { hit = true; return p; } return x; });
        if (!hit) S.procs.push(p);
    }
    function valueOf(el) {
        if (el.type === 'radio') { var c = document.querySelector('input[name="' + el.name + '"]:checked'); return c ? c.value : ''; }
        return el.value;
    }

    /* ---------------- render ---------------- */
    function fill() {
        var p = current();
        document.querySelectorAll('[data-sg-store="proc"][data-sg-field]').forEach(function (el) {
            var v = p ? p[el.dataset.sgField] : null;
            if (el.type === 'radio') el.checked = v !== null && v !== undefined && String(v) === el.value;
            else if (el !== document.activeElement) el.value = v === null || v === undefined ? '' : v;
            el.disabled = locked(p);
        });
        document.querySelectorAll('[data-sg-store="check"]').forEach(function (el) {
            var v = p && p.checklist ? p.checklist[el.dataset.sgItem] : null;
            el.checked = v !== null && v !== undefined && String(v) === el.value;
            el.disabled = locked(p);
        });
        document.querySelectorAll('[data-sg-store="history"][data-sg-field]').forEach(function (el) {
            var v = S.hist ? S.hist[el.dataset.sgField] : null;
            if (el.type === 'radio') el.checked = v !== null && v !== undefined && String(v) === el.value;
            else if (el !== document.activeElement) el.value = v === null || v === undefined ? '' : v;
            el.disabled = !S.canWrite || !!S.err;
        });
        deps(p);
        var typed = document.querySelector('[data-sg-typed]');
        if (typed) typed.hidden = !(p && !p.order_id);
        renderList(); renderActs(); renderCurrent(); renderFinish(); renderPast();
    }
    function deps(p) {
        document.querySelectorAll('[data-sg-show]').forEach(function (el) {
            var m = el.dataset.sgShow.match(/^(\w+)(!?=)(.+)$/); if (!m) return;
            var v = p ? p[m[1]] : null, has = v !== null && v !== undefined && v !== '';
            el.hidden = !(has && (m[2] === '=' ? String(v) === m[3] : String(v) !== m[3]));
        });
        document.querySelectorAll('[data-sg-hshow]').forEach(function (el) {
            var m = el.dataset.sgHshow.match(/^(\w+)=(.+)$/); if (!m) return;
            el.hidden = !(S.hist && String(S.hist[m[1]]) === m[2]);
        });
    }
    function badge(p) {
        return String(p.status) === '2' ? '<span class="hz-badge hz-sg-done">Completed</span>' : '<span class="hz-badge hz-badge-muted">Draft</span>';
    }
    function renderList() {
        var box = document.getElementById('sgProcList'), cnt = document.getElementById('sgCountBadge');
        if (cnt) cnt.textContent = S.procs.length ? S.procs.length + (S.procs.length > 1 ? ' procedures' : ' procedure') : 'No procedure';
        if (!box) return;
        if (!S.procs.length) { box.innerHTML = '<p class="hz-sg-note">No surgical record for this visit yet.</p>'; return; }
        box.innerHTML = S.procs.map(function (p) {
            var on = String(p.id) === String(S.sel);
            return '<div class="hz-sg-item' + (on ? ' is-on' : '') + '"><div><b>' + esc(p.procedure_name) + '</b> ' + badge(p)
                + '<div class="hz-sg-meta">' + (p.order_id ? 'Billed act' : 'Not billed as an act')
                + (p.started_at ? ' · ' + esc(p.started_at) + (p.ended_at ? '–' + esc(p.ended_at) : '') : '')
                + (p.performed_by ? ' · ' + esc(p.performed_by) : '') + '</div></div>'
                + '<button type="button" class="hz-btn hz-btn-sm' + (on ? ' hz-btn-primary' : '') + '" data-sg-open="' + Number(p.id) + '">' + (on ? 'Selected' : 'Open') + '</button></div>';
        }).join('');
    }
    function renderActs() {
        var box = document.getElementById('sgActs'), start = document.getElementById('sgStart');
        if (start) start.hidden = !S.canWrite;
        if (!box) return;
        var free = S.acts.filter(function (a) { return !a.procedure_id; });
        if (!S.acts.length) { box.innerHTML = '<p class="hz-sg-note">No act is billed for this patient today. Add it in Treatment › Acts, or type the procedure below.</p>'; return; }
        if (!free.length) { box.innerHTML = '<p class="hz-sg-note">Every act billed today already has a surgical record.</p>'; return; }
        box.innerHTML = '<div class="hz-sg-note">Acts billed today:</div>' + free.map(function (a) {
            return '<button type="button" class="hz-btn hz-sg-act" data-sg-order="' + Number(a.order_id) + '"><i class="fas fa-plus"></i> ' + esc(a.act)
                + (a.speciality ? ' <small>' + esc(a.speciality) + '</small>' : '') + '</button>';
        }).join('');
    }
    function renderCurrent() {
        var bar = document.getElementById('sgCurrent'); if (!bar) return;
        var p = current(), procSec = !!PROC_SECS[S.section];
        bar.hidden = !procSec;
        var empty = document.getElementById('sgNoProc');
        if (empty) empty.hidden = !(procSec && !p);
        /* the one place that decides which section shows: the chosen one, unless it needs a procedure and none is selected */
        secs.forEach(function (s) { if (s[2]) s[2].hidden = s[0] !== S.section || (!!PROC_SECS[s[0]] && !p); });
        if (!procSec) return;
        bar.innerHTML = p
            ? '<span>Procedure: <b>' + esc(p.procedure_name) + '</b></span> ' + badge(p)
              + (String(p.status) === '2' ? '<span class="hz-sg-note"> Read-only. Reopen it under Complete record to change it.</span>' : '')
              + (!S.canWrite ? '<span class="hz-sg-note"> Your role may read but not record surgical data.</span>' : '')
              + (S.procs.length > 1 ? ' <button type="button" class="hz-btn hz-btn-sm" data-sg-go-procs>Change procedure</button>' : '')
            : '';
    }
    function renderFinish() {
        var body = document.getElementById('sgFinishBody'), p = current();
        var go = document.getElementById('sgCompleteGo'), rm = document.getElementById('sgRemoveGo'), ro = document.getElementById('sgReopen');
        if (!body || !p) return;
        var done = String(p.status) === '2';
        if (go) go.hidden = done || !S.canWrite;
        if (rm) rm.hidden = done || !S.canWrite;
        if (ro) ro.hidden = !done || !S.canWrite;
        var html = done ? '<p><b>Completed</b>' + (p.completed_at ? ' on ' + esc(p.completed_at) : '') + '.</p>'
                        : '<p>Draft. <b>Complete record</b> checks every required field and the safety checklist.</p>';
        if (p.reopened_at) html += '<p class="hz-sg-note">Reopened on ' + esc(p.reopened_at) + ': ' + esc(p.reopen_reason || '') + '</p>';
        if (S.missing && String(S.missing.id) === String(p.id) && !done) {
            html += '<div class="hz-sg-missing"><b>Still missing (' + S.missing.list.length + ')</b><ul>'
                + S.missing.list.map(function (m) { return '<li>' + esc(m) + '</li>'; }).join('') + '</ul></div>';
        }
        body.innerHTML = html;
    }
    function renderPast() {
        var box = document.getElementById('sgPastBody'); if (!box) return;
        if (S.err) { box.innerHTML = '<p class="hz-sg-note">Could not be loaded.</p>'; return; }
        if (!S.past.length) { box.innerHTML = '<p class="hz-sg-note">No earlier procedure recorded for this patient.</p>'; return; }
        box.innerHTML = '<div class="table-responsive"><table class="table table-sm hz-sg-table"><thead><tr><th>Date</th><th>Procedure</th><th>Status</th><th>Anaesthesia</th><th>Complication</th><th>Follow-up</th></tr></thead><tbody>'
            + S.past.map(function (r) {
                return '<tr><td>' + esc(r.visit_date) + '</td><td>' + esc(r.procedure_name) + '</td><td>' + esc(label('status', r.status)) + '</td>'
                    + '<td>' + esc(label('anaesthesia_type', r.anaesthesia_type) || '–') + '</td>'
                    + '<td>' + (String(r.complication) === '1' ? 'Yes: ' + esc(r.complication_detail || '') : String(r.complication) === '2' ? 'None' : '–') + '</td>'
                    + '<td>' + (String(r.follow_up) === '1' ? esc(label('follow_up_reason', r.follow_up_reason)) + (r.follow_up_date ? ' ' + esc(r.follow_up_date) : '') : String(r.follow_up) === '2' ? 'No' : '–') + '</td></tr>';
            }).join('') + '</tbody></table></div>';
    }

    /* ---------------- saves ---------------- */
    function saveProc(el) {
        var p = current(), st = stateOf(el); if (!p) return;
        var field = el.dataset.sgField, value = valueOf(el);
        if (String(p[field] == null ? '' : p[field]) === String(value)) return;
        setState(st, 'saving', 'Saving…');
        call(API + '?action=save', { patient_id: KEY.patient_id, id: p.id, field: field, value: value })
            .then(function (d) { putProc(d.procedure); fill(); setState(st, 'saved', 'Saved'); refreshOverview(); })
            .catch(function (e) { setState(st, 'err', 'NOT saved: ' + e.message, function () { saveProc(el); }); });
    }
    function saveCheck(el) {
        var p = current(), st = stateOf(el); if (!p) return;
        setState(st, 'saving', 'Saving…');
        call(API + '?action=checklist', { patient_id: KEY.patient_id, id: p.id, item_code: el.dataset.sgItem, response: valueOf(el) })
            .then(function (d) { putProc(d.procedure); fill(); setState(st, 'saved', 'Saved'); refreshOverview(); })
            .catch(function (e) { setState(st, 'err', 'NOT saved: ' + e.message, function () { saveCheck(el); }); });
    }
    function saveHistory(el) {
        var st = stateOf(el), field = el.dataset.sgField, value = valueOf(el);
        if (S.hist && String(S.hist[field] == null ? '' : S.hist[field]) === String(value)) return;
        if (!S.hist && value === '') return;
        setState(st, 'saving', 'Saving…');
        call(HISTORY_API, { patient_id: KEY.patient_id, date: KEY.date, service: HZ.service, field: field, value: value })
            .then(function (d) { S.hist = d.history; fill(); setState(st, 'saved', 'Saved'); refreshOverview(); })
            .catch(function (e) { setState(st, 'err', 'NOT saved: ' + e.message, function () { saveHistory(el); }); });
    }
    function create(body) {
        var st = document.getElementById('sgStartState');
        setState(st, 'saving', 'Starting the record…');
        body.patient_id = KEY.patient_id; body.date = KEY.date;
        return call(API + '?action=create', body).then(function (d) {
            putProc(d.procedure); S.sel = d.procedure.id; setState(st, 'saved', 'Record started');
            return loadVisit().then(function () { fill(); show('preop'); refreshOverview(); });
        }).catch(function (e) { setState(st, 'err', 'NOT started: ' + e.message); });
    }
    function lifecycle(action, extra) {
        var p = current(), st = document.getElementById('sgFinishState'); if (!p) return;
        var body = { patient_id: KEY.patient_id, id: p.id }; Object.keys(extra || {}).forEach(function (k) { body[k] = extra[k]; });
        setState(st, 'saving', 'Saving…');
        S.missing = null;
        call(API + '?action=' + action, body).then(function (d) {
            if (action === 'delete') { S.procs = S.procs.filter(function (x) { return String(x.id) !== String(p.id); }); S.sel = S.procs.length ? S.procs[0].id : null; }
            else putProc(d.procedure);
            if (action === 'reopen') { var r = document.getElementById('sgReopenReason'); if (r) r.value = ''; }
            setState(st, 'saved', action === 'complete' ? 'Record completed' : action === 'reopen' ? 'Record reopened' : 'Draft removed');
            return loadVisit().then(function () { fill(); if (action === 'delete') show('procs'); refreshOverview(); });
        }).catch(function (e) {
            if (e.data && e.data.missing) { S.missing = { id: p.id, list: e.data.missing }; fill(); setState(st, 'err', 'Not completed: fill in what is listed above'); return; }
            setState(st, 'err', 'NOT saved: ' + e.message);
        });
    }
    function bind(root) {
        root.querySelectorAll('[data-sg-store]').forEach(function (el) {
            el.addEventListener('change', function () {
                var s = el.dataset.sgStore;
                if (s === 'proc') saveProc(el); else if (s === 'check') saveCheck(el); else if (s === 'history') saveHistory(el);
            });
        });
        root.addEventListener('click', function (e) {
            var open = e.target.closest('[data-sg-open]');
            if (open) { S.sel = Number(open.getAttribute('data-sg-open')); S.missing = null; fill(); show('preop'); return; }
            var order = e.target.closest('[data-sg-order]');
            if (order) { order.disabled = true; create({ order_id: Number(order.getAttribute('data-sg-order')) }); return; }
            if (e.target.closest('[data-sg-go-procs]')) show('procs');
        });
        var typedGo = document.getElementById('sgTypedGo'), typed = document.getElementById('sgTypedName');
        if (typedGo && typed) typedGo.addEventListener('click', function () {
            if (!typed.value.trim()) { setState(document.getElementById('sgStartState'), 'err', 'Type the name of the procedure'); return; }
            create({ procedure_name: typed.value.trim() }).then(function () { typed.value = ''; });
        });
        var on = function (id, fn) { var n = document.getElementById(id); if (n) n.addEventListener('click', fn); };
        on('sgCompleteGo', function () { lifecycle('complete'); });
        on('sgRemoveGo', function () { document.getElementById('sgRemoveAsk').hidden = false; });
        on('sgRemoveNo', function () { document.getElementById('sgRemoveAsk').hidden = true; });
        on('sgRemoveYes', function () { document.getElementById('sgRemoveAsk').hidden = true; lifecycle('delete'); });
        on('sgReopenGo', function () {
            var r = document.getElementById('sgReopenReason');
            if (!r.value.trim()) { setState(document.getElementById('sgFinishState'), 'err', 'Give the reason for reopening'); return; }
            lifecycle('reopen', { reason: r.value.trim() });
        });
    }

    /* ---------------- load ---------------- */
    function loadVisit() {
        return call(API + '?' + qs(KEY)).then(function (d) {
            S.procs = d.procedures || []; S.acts = d.acts || []; S.past = d.history || []; S.canWrite = d.can_write !== false;
            if (S.sel === null || !current()) S.sel = S.procs.length ? S.procs[S.procs.length - 1].id : null;
        });
    }
    function loadAll() {
        if (!HZ.clientId) return;
        Promise.all([
            loadVisit(),
            call(HISTORY_API + '?' + qs({ patient_id: KEY.patient_id, date: KEY.date, service: HZ.service })).then(function (d) { S.hist = d.history; })
        ]).then(function () { S.loaded = true; S.err = null; fill(); refreshOverview(); })
          .catch(function (e) { S.err = e.message; loadFailed(e.message); refreshOverview(); });
    }
    function loadFailed(msg) {
        var n = document.getElementById('sgProcedures');
        if (n && !n.querySelector('.hz-sg-loaderr')) {
            var d = document.createElement('div'); d.className = 'hz-sg-loaderr';
            d.innerHTML = '<b>Could not load the surgical record</b> (' + esc(msg) + '). Fields stay locked so nothing is overwritten.';
            n.insertBefore(d, n.children[1] || null);
        }
        document.querySelectorAll('[data-sg-store], #sgTypedGo, #sgTypedName').forEach(function (el) { el.disabled = true; });
        renderPast();
    }

    /* ---------------- step 4: the internal sidebar ---------------- */
    var secs = [], side = null;
    function show(key) {
        S.section = key;
        if (side) side.querySelectorAll('[data-sg-go]').forEach(function (b) {
            var on = b.getAttribute('data-sg-go') === key;
            b.classList.toggle('is-on', on);
            b.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        renderCurrent();
    }
    function mountRecords() {
        var imci = document.getElementById('nav-imci');
        var src = document.getElementById('hzSurgerySrc');
        if (!imci || !src) return;
        imci.classList.add('hz-sg-imci');
        /* OPD Adults' screening (fever, outcome, TB, HIV, eye, STI, NCDs, registration) moves in whole, unchanged */
        var screen = document.createElement('div');
        screen.className = 'hz-sg-screen'; screen.id = 'sgScreen';
        var stepper = imci.querySelector('.hz-stepper-wrap'), pills = document.getElementById('v-pills-tabContent');
        if (stepper) screen.appendChild(stepper);
        if (pills) screen.appendChild(pills);
        secs = [
            ['screen', 'Screening', screen],
            ['procs', 'Procedures', document.getElementById('sgProcedures')],
            ['history', 'Clinical history', document.getElementById('sgHistory')],
            ['preop', 'Procedure & consent', document.getElementById('sgPreop')],
            ['check', 'Safety checklist', document.getElementById('sgChecklist')],
            ['anaes', 'Anaesthesia', document.getElementById('sgAnaesthesia')],
            ['op', 'Operative note', document.getElementById('sgOperative')],
            ['postop', 'Post-op & follow-up', document.getElementById('sgPostop')],
            ['finish', 'Complete record', document.getElementById('sgFinish')],
            ['past', 'Surgical history', document.getElementById('sgPast')]
        ];
        side = document.createElement('nav');
        side.className = 'hz-sg-side'; side.id = 'sgSide'; side.setAttribute('role', 'tablist'); side.setAttribute('aria-label', 'Surgical records');
        var panel = document.createElement('div');
        panel.className = 'hz-sg-panel'; panel.id = 'sgPanel';
        var bar = document.createElement('div'); bar.className = 'hz-sg-current'; bar.id = 'sgCurrent'; bar.hidden = true;
        var none = document.createElement('div'); none.className = 'hz-sg-empty'; none.id = 'sgNoProc'; none.hidden = true;
        none.innerHTML = '<b>No procedure selected.</b> Start or open one under <button type="button" class="hz-btn hz-btn-sm" data-sg-go-procs>Procedures</button>.';
        panel.appendChild(bar); panel.appendChild(none);
        secs.forEach(function (s) {
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'hz-sg-secbtn'; b.id = 'sg-sec-' + s[0];
            b.setAttribute('data-sg-go', s[0]); b.setAttribute('role', 'tab'); b.textContent = s[1];
            if (s[0] === 'procs') { var gap = document.createElement('div'); gap.className = 'hz-sg-sidehead'; gap.textContent = 'Surgery'; side.appendChild(gap); }
            b.addEventListener('click', function () {
                var tab = document.getElementById('nav-imci-tab');
                if (tab && !tab.classList.contains('active')) tab.click();
                show(s[0]);
            });
            side.appendChild(b);
            if (s[2]) { s[2].hidden = true; s[2].classList.add('hz-sg-sec'); panel.appendChild(s[2]); }
        });
        var layout = document.createElement('div');
        layout.className = 'hz-sg-records'; layout.id = 'sgRecords';
        layout.appendChild(side); layout.appendChild(panel);
        imci.insertBefore(layout, imci.firstChild);
        src.remove();
        bind(panel);
        show('screen');
        /* the host re-renders the act list after add / delete: re-read today's billed acts */
        var data = document.getElementById('act-medical-data'), t;
        if (data) new MutationObserver(function () { clearTimeout(t); t = setTimeout(function () { if (S.loaded) loadVisit().then(fill); }, 400); }).observe(data, { childList: true });
    }

    /* ---------------- care-modal hooks ---------------- */
    function overviewRows(dl, none) {
        if (!S.loaded && !S.err) return dl('Surgical records', none('loading…'));
        if (S.err) return dl('Surgical records', none('could not be loaded'));
        if (!S.procs.length) return dl('Surgical records', none('no procedure recorded'));
        var done = S.procs.filter(function (p) { return String(p.status) === '2'; }).length;
        var list = S.procs.map(function (p) { return esc(p.procedure_name) + ' <span class="hz-ov-none">(' + esc(label('status', p.status)) + ')</span>'; }).join(' · ');
        var fu = S.procs.filter(function (p) { return p.follow_up_date; }).map(function (p) { return p.follow_up_date; }).sort()[0];
        return dl('Surgical records', list + ' <span class="hz-ov-none">' + done + ' of ' + S.procs.length + ' completed</span>')
             + dl('Surgical follow-up', fu ? '<b>' + esc(fu) + '</b>' : none('not set'));
    }
    function todo(list) {
        if (!S.loaded) return;
        if (!S.procs.length) list.push(['No surgical record for this visit', 'sg-sec-procs']);
        S.procs.forEach(function (p) { if (String(p.status) !== '2') list.push(['Surgical record not completed: ' + p.procedure_name, 'sg-sec-finish']); });
    }

    window.HZ_SG_UI = { extend: function () { mountRecords(); loadAll(); }, todo: todo, overviewRows: overviewRows };

    /* Surgery (service 8). The adult profile unchanged (screening save rules, IITT limits, fever todo, outcome),
       plus the surgical records in step 4. Same 12 steps; the vitals gate stays the adult one (positions 3–11).
       A child under 5 saves vitals without blood pressure, as PCIME and Nutrition do (decision S9). */
    PROFILES.surgery = function (ctx) {
        var P = PROFILES.adult(ctx);
        var adultTodo = P.todo;
        P.assessRow = 'Surgical Records';
        P.doneText = 'Vitals, complaint, fever history, diagnosis, outcome and the surgical records are recorded.';
        P.todo = function (t) { adultTodo(t); todo(t); };
        P.extend = function () { window.HZ_SG_UI.extend(); };
        P.gateRange = function () { return [3, 11]; };
        P.overviewRows = overviewRows;
        P.bpOptionalUnder5 = true;
        return P;
    };
})();
