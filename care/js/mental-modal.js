/* Mental Health records inside tab 4 (service 11). No extra top-level tab.
   Saves go to app/api/mental_health/ and the shared history API. The server scores PHQ-9. */
(function () {
    var HZ = window.HZ_CARE || {};
    var CAT = window.HZ_MH_CATALOGUE || {};
    var PHQ = window.HZ_RULES && window.HZ_RULES.phq;
    var API = (typeof base_url === 'string' ? base_url : '') + '../app/api/mental_health/';
    var HISTORY_API = (typeof base_url === 'string' ? base_url : '') + '../app/api/care/history.php';
    var KEY = { patient_id: HZ.clientId, date: HZ.date };
    var S = { enrolment: null, closed: 0, visit: null, history: null, mse: {}, phq: null, relatives: [], canWrite: true, intakeOpen: false, loaded: false, err: null };

    function esc(t) {
        return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }
    function label(list, code) {
        if (code === null || code === undefined || code === '') return '';
        var row = CAT[list] || {};
        return row[String(code)] || row[code] || '';
    }
    function call(url, body) {
        var opt = body === undefined ? { credentials: 'same-origin' }
            : { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) };
        return fetch(url, opt).then(function (r) {
            return r.text().then(function (t) {
                var d = null; try { d = JSON.parse(t); } catch (e) { /* not JSON */ }
                if (r.status === 401) throw new Error('your session has expired: sign in again');
                if (!d) throw new Error('the server did not answer properly (HTTP ' + r.status + ')');
                if (!r.ok || d.status === 'error' || d.ok === false) throw new Error(d.message || d.error || ('HTTP ' + r.status));
                return d;
            });
        }, function () { throw new Error('the server could not be reached'); });
    }
    function qs(o) { return Object.keys(o).map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(o[k]); }).join('&'); }
    function refreshOverview() {
        var c = document.getElementById('nav-tabContent'); if (c) c.dispatchEvent(new Event('change', { bubbles: true }));
    }
    function stateEl(input) {
        var f = input.closest('.hz-mh-f') || input.closest('.hz-mh-dep');
        return f ? f.querySelector(':scope > .hz-mh-state') : null;
    }
    function setState(el, kind, text, retry) {
        if (!el) return;
        el.className = 'hz-mh-state is-' + kind;
        el.innerHTML = (kind === 'saving' ? '<i class="fas fa-circle-notch fa-spin"></i> ' : kind === 'saved' ? '<i class="fas fa-check"></i> ' : kind === 'err' ? '<i class="fas fa-exclamation-triangle"></i> ' : '') + esc(text);
        if (retry) {
            var b = document.createElement('button'); b.type = 'button'; b.className = 'hz-btn hz-btn-sm'; b.textContent = 'Retry';
            b.addEventListener('click', retry); el.appendChild(b);
        }
        clearTimeout(el.__t);
        if (kind === 'saved') el.__t = setTimeout(function () { el.className = 'hz-mh-state'; el.textContent = ''; }, 4000);
    }
    function rowOf(store) {
        if (store === 'history') return S.history;
        if (store === 'visit') return S.visit;
        return S.enrolment;
    }
    function valueOf(el) {
        if (el.type === 'radio') {
            var c = document.querySelector('input[name="' + el.name + '"]:checked');
            return c ? c.value : '';
        }
        return el.value;
    }
    function fill() {
        ['enrolment', 'history', 'visit'].forEach(function (store) {
            document.querySelectorAll('[data-mh-store="' + store + '"][data-mh-field]').forEach(function (el) {
                if (el === document.activeElement && el.type !== 'radio') return;
                var row = rowOf(store);
                var v = row ? row[el.dataset.mhField] : null;
                if (el.type === 'radio') el.checked = v !== null && v !== undefined && String(v) === el.value;
                else el.value = v === null || v === undefined ? '' : v;
            });
        });
        document.querySelectorAll('[data-mh-store="mse"][data-mh-field="response"]').forEach(function (el) {
            var item = S.mse[el.dataset.mhItem];
            el.checked = !!(item && item.response === el.value);
        });
        document.querySelectorAll('[data-mh-store="mse"][data-mh-field="specify"]').forEach(function (el) {
            var item = S.mse[el.dataset.mhItem];
            if (el !== document.activeElement) el.value = item && item.specify ? item.specify : '';
        });
        document.querySelectorAll('[data-mh-store="phq"][data-mh-field="score"]').forEach(function (el) {
            var v = S.phq && S.phq.items ? S.phq.items[el.dataset.mhItem] : null;
            el.checked = v !== null && v !== undefined && String(v) === el.value;
        });
        document.querySelectorAll('[data-mh-store="phq"][data-mh-field="difficulty"]').forEach(function (el) {
            var v = S.phq ? S.phq.difficulty : null;
            el.checked = v !== null && v !== undefined && String(v) === el.value;
        });
        deps();
        intakeUi();
        phqUi();
        hivUi();
        dischargeUi();
        renderRelatives();
        if (navRefresh) navRefresh();
    }
    var navRefresh = null;   // set by mountRecords: per-section progress + alerts in the section menu
    function deps() {
        document.querySelectorAll('[data-mh-show]').forEach(function (el) {
            var m = el.dataset.mhShow.match(/^(\w+)\.(\w+)=(.+)$/); if (!m) return;
            var row = rowOf(m[1]);
            el.hidden = !(row && row[m[2]] !== null && row[m[2]] !== undefined && String(row[m[2]]) === m[3]);
        });
        document.querySelectorAll('[data-mh-specify]').forEach(function (el) {
            var item = S.mse[el.dataset.mhSpecify];
            el.hidden = !(item && item.response === 'other');
        });
    }
    function ensureEpisode() {
        if (S.enrolment) return Promise.resolve(S.enrolment);
        return call(API + 'enrolment.php?action=open', KEY).then(function (d) {
            S.enrolment = d.enrolment; return S.enrolment;
        }).catch(function (e) {
            if (/already has an open/i.test(e.message)) return call(API + 'enrolment.php?' + qs({ patient_id: KEY.patient_id })).then(function (d) { S.enrolment = d.enrolment; return S.enrolment; });
            throw e;
        });
    }
    function saveGeneric(el) {
        var store = el.dataset.mhStore, field = el.dataset.mhField, value = valueOf(el), st = stateEl(el);
        if (!S.canWrite) { setState(st, 'err', 'NOT saved: your role may not record mental health data'); return; }
        var row = rowOf(store);
        if (row && String(row[field] == null ? '' : row[field]) === String(value)) return;
        if (!row && value === '' && store !== 'enrolment') return;
        setState(st, 'saving', 'Saving…');
        var go = function () {
            if (store === 'history') return call(HISTORY_API, { patient_id: KEY.patient_id, date: KEY.date, service: HZ.service, field: field, value: value }).then(function (d) { S.history = d.history; });
            if (store === 'visit') return call(API + 'visit.php', { patient_id: KEY.patient_id, date: KEY.date, field: field, value: value }).then(function (d) { S.visit = d.visit; return loadEnrolment(); });
            return ensureEpisode().then(function () {
                return call(API + 'enrolment.php?action=save', { patient_id: KEY.patient_id, field: field, value: value });
            }).then(function (d) { S.enrolment = d.enrolment; });
        };
        go().then(function () { fill(); setState(st, 'saved', 'Saved'); refreshOverview(); })
         .catch(function (e) { setState(st, 'err', 'NOT saved: ' + e.message, function () { saveGeneric(el); }); });
    }
    function saveMse(item, blank) {
        var box = document.querySelector('[data-mh-mse="' + item + '"]');
        var st = box ? box.querySelector(':scope > .hz-mh-state') : null;
        var response = blank ? '' : valueOf(box.querySelector('[data-mh-field="response"]'));
        var spec = box.querySelector('[data-mh-field="specify"]');
        setState(st, 'saving', 'Saving…');
        call(API + 'mse.php', { patient_id: KEY.patient_id, date: KEY.date, item_code: item, response: response, specify: spec ? spec.value : '' })
            .then(function (d) { S.mse = d.items || {}; fill(); setState(st, 'saved', 'Saved'); refreshOverview(); })
            .catch(function (e) { setState(st, 'err', 'NOT saved: ' + e.message, function () { saveMse(item, blank); }); });
    }
    function savePhq(el, blank) {
        var st = stateEl(el);
        var body = { patient_id: KEY.patient_id, date: KEY.date };
        if (el.dataset.mhField === 'difficulty') body.difficulty = blank ? '' : valueOf(el);
        else { body.item_no = Number(el.dataset.mhItem); body.score = blank ? '' : valueOf(el); }
        setState(st, 'saving', 'Saving…');
        call(API + 'phq9.php', body).then(function (d) { S.phq = d; fill(); setState(st, 'saved', 'Saved'); refreshOverview(); })
            .catch(function (e) { setState(st, 'err', 'NOT saved: ' + e.message, function () { savePhq(el, blank); }); });
    }
    function bind(root) {
        root.querySelectorAll('[data-mh-field]').forEach(function (el) {
            var store = el.dataset.mhStore;
            el.addEventListener('change', function () {
                if (store === 'mse') saveMse(el.dataset.mhItem, false);
                else if (store === 'phq') savePhq(el, false);
                else if (store === 'enrolment' || store === 'history' || store === 'visit') saveGeneric(el);
            });
            if (!S.canWrite) el.disabled = true;
        });
        root.querySelectorAll('.hz-mh-f').forEach(function (box) {
            if (box.querySelector('.hz-mh-clear')) return;
            if (!box.dataset.mhMse && !box.querySelector('[data-mh-store="phq"]')) return;
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'hz-btn hz-btn-sm hz-mh-clear'; b.textContent = 'Clear';
            b.addEventListener('click', function () {
                if (box.dataset.mhMse) saveMse(box.dataset.mhMse, true);
                else { var el = box.querySelector('[data-mh-field]'); if (el) savePhq(el, true); }
            });
            var st = box.querySelector(':scope > .hz-mh-state');
            if (st) box.insertBefore(b, st); else box.appendChild(b);
        });
    }

    function intakeUi() {
        var form = document.getElementById('mhIntakeForm');
        var sum = document.getElementById('mhIntakeSummary');
        var edit = document.getElementById('mhIntakeEdit');
        var badge = document.getElementById('mhStatusBadge');
        if (!form || !sum) return;
        var follow = !!(S.visit && S.visit.follow_up);
        var e = S.enrolment;
        if (badge) badge.textContent = e ? (label('programme_status', e.programme_status) || 'Programme') : 'No open episode';
        if (follow && e && !S.intakeOpen) {
            sum.hidden = false;
            sum.innerHTML = '<b>' + esc(label('programme_status', e.programme_status) || 'Open') + '</b>'
                + (e.accompanied == 1 ? ' · Accompanied by ' + esc(e.accompanied_by || 'someone') : ' · Not accompanied')
                + (e.referral_source ? ' · ' + esc(label('referral_source', e.referral_source)) : '');
            form.hidden = true;
            if (edit) edit.hidden = false;
        } else {
            sum.hidden = true;
            form.hidden = false;
            if (edit) edit.hidden = !follow;
        }
    }
    function phqUi() {
        var box = document.getElementById('mhPhqResult');
        var flag = document.getElementById('mhFlag');
        var need = document.getElementById('mhPhqNeed');
        var p = S.phq || {};
        if (need) need.hidden = !(S.visit && String(S.visit.classification) === '5' && (p.total === null || p.total === undefined));
        if (flag) {
            flag.hidden = !p.flag_text;
            flag.textContent = p.flag_text || '';
        }
        if (!box) return;
        if (p.total === null || p.total === undefined) { box.textContent = 'No total yet. All nine answers are needed.'; return; }
        box.textContent = 'Total ' + p.total + ' · ' + (label('phq_severity', p.severity) || '') + ' · ' + (label('phq_algorithm', p.algorithm) || '') + ' (' + (p.citation || (PHQ && PHQ.citation) || '') + ')';
    }
    function hivUi() {
        var box = document.getElementById('mhHiv'); if (!box) return;
        var pos = document.getElementById('pcm28');
        var recorded = S.visit && (S.visit.hiv_detail || S.visit.tpt);
        box.hidden = !((pos && pos.checked) || recorded);
    }
    function dischargeUi() {
        var status = document.getElementById('mhDischargeStatus');
        var autopsy = document.getElementById('mhAutopsyRow');
        var abandon = document.getElementById('mhAbandonRow');
        if (status && autopsy) autopsy.hidden = status.value !== '4';
        if (status && abandon) abandon.hidden = status.value !== '6';
        var done = document.getElementById('mhDischargeDone');
        var form = document.getElementById('mhDischargeForm');
        if (!S.enrolment && S.closed > 0 && done && form) {
            form.hidden = true;
            done.hidden = false;
            done.textContent = 'This episode is discharged. Start a new episode from Intake when the patient returns.';
        }
    }
    function renderRelatives() {
        var box = document.getElementById('mhRelatives'); if (!box || box.dataset.editing === '1') return;
        var rels = S.relatives || [];
        var html = '';
        Object.keys(CAT.relation || {}).forEach(function (code) {
            html += '<section class="hz-mh-rel"><h4>' + esc(CAT.relation[code]) + '</h4>';
            rels.filter(function (r) { return String(r.relation) === String(code); }).forEach(function (r) { html += relativeCard(r); });
            html += '<button type="button" class="hz-btn hz-btn-sm" data-mh-add="' + esc(code) + '">Add</button></section>';
        });
        box.innerHTML = html || '<p class="hz-mh-note">No relative types in the catalogue.</p>';
    }
    function relativeCard(r) {
        var id = r.id ? ' data-rid="' + Number(r.id) + '"' : '';
        var parent = '';
        var need = { '3': '2', '7': '5', '8': '6' }[String(r.relation)];
        if (need) {
            parent = '<label>Linked partner<select data-rk="parent_relative_id"><option value=""></option>'
                + (S.relatives || []).filter(function (p) { return String(p.relation) === need; }).map(function (p) {
                    return '<option value="' + Number(p.id) + '"' + (String(r.parent_relative_id) === String(p.id) ? ' selected' : '') + '>#' + Number(p.id) + '</option>';
                }).join('') + '</select></label>';
        }
        var age = String(r.relation) === '4' ? '<label>Age<input data-rk="age" value="' + esc(r.age == null ? '' : r.age) + '"></label>' : '';
        var partnerBits = { '2': 1, '5': 1, '6': 1 }[String(r.relation)]
            ? '<label>Still together<select data-rk="still_together">' + yn(r.still_together) + '</select></label><label>Children with this partner<select data-rk="has_children_with">' + yn(r.has_children_with) + '</select></label><label>How many<input data-rk="children_count" value="' + esc(r.children_count == null ? '' : r.children_count) + '"></label>'
            : '';
        return '<div class="hz-mh-cardlet" data-relation="' + esc(r.relation) + '"' + id + '>'
            + parent
            + '<label>Sex<select data-rk="sex">' + ynMap('sex', r.sex) + '</select></label>'
            + '<label>Alive<select data-rk="alive">' + yn(r.alive) + '</select></label>'
            + '<label>Date of death<input data-rk="death_date" value="' + esc(r.death_date || '') + '" placeholder="YYYY-MM-DD"></label>'
            + age + partnerBits
            + '<button type="button" class="hz-btn hz-btn-sm" data-mh-save-rel>Save</button>'
            + (r.id ? '<button type="button" class="hz-btn hz-btn-sm" data-mh-del-rel>Remove</button>' : '')
            + '<span class="hz-mh-state" aria-live="polite"></span></div>';
    }
    function yn(v) {
        return '<option value=""></option><option value="1"' + (String(v) === '1' ? ' selected' : '') + '>Yes</option><option value="2"' + (String(v) === '2' ? ' selected' : '') + '>No</option>';
    }
    function ynMap(list, v) {
        var html = '<option value=""></option>';
        Object.keys(CAT[list] || {}).forEach(function (c) {
            html += '<option value="' + esc(c) + '"' + (String(v) === String(c) ? ' selected' : '') + '>' + esc(CAT[list][c]) + '</option>';
        });
        return html;
    }
    function readCard(card) {
        var body = { patient_id: KEY.patient_id, relation: Number(card.dataset.relation) };
        if (card.dataset.rid) body.id = Number(card.dataset.rid);
        card.querySelectorAll('[data-rk]').forEach(function (el) { body[el.dataset.rk] = el.value; });
        return body;
    }

    function loadEnrolment() {
        return call(API + 'enrolment.php?' + qs({ patient_id: KEY.patient_id })).then(function (d) {
            S.enrolment = d.enrolment; S.closed = d.closed_count || 0; S.canWrite = d.can_write !== false;
        });
    }
    function loadAll() {
        if (!HZ.clientId) return;
        Promise.all([
            loadEnrolment(),
            call(API + 'visit.php?' + qs(KEY)).then(function (d) { S.visit = d.visit; }),
            call(HISTORY_API + '?' + qs({ patient_id: KEY.patient_id, date: KEY.date, service: HZ.service })).then(function (d) { S.history = d.history; }),
            call(API + 'mse.php?' + qs(KEY)).then(function (d) { S.mse = d.items || {}; }),
            call(API + 'phq9.php?' + qs(KEY)).then(function (d) { S.phq = d; }),
            call(API + 'relatives.php?' + qs({ patient_id: KEY.patient_id })).then(function (d) { S.relatives = d.relatives || []; })
        ]).then(function () { S.loaded = true; S.err = null; fill(); })
          .catch(function (e) { S.err = e.message; loadFailed(e.message); });
    }
    function loadFailed(msg) {
        var n = document.getElementById('mhIntake');
        if (n && !n.querySelector('.hz-mh-loaderr')) {
            var d = document.createElement('div'); d.className = 'hz-mh-loaderr';
            d.innerHTML = '<b>Could not load the mental health record</b> (' + esc(msg) + '). Fields stay locked so nothing is overwritten.';
            n.insertBefore(d, n.children[1] || null);
        }
        document.querySelectorAll('[data-mh-field]').forEach(function (el) { el.disabled = true; });
    }

    function mountRecords() {
        var imci = document.getElementById('nav-imci');
        var src = document.getElementById('hzMentalSrc');
        if (!imci || !src) return;
        imci.classList.add('hz-mh-imci');
        var keep = document.createElement('div');
        keep.className = 'hz-mh-keep';
        keep.id = 'mhScreenKeep';
        ['v-GroupName0Div', 'v-GroupNameOutcomeDiv'].forEach(function (id) {
            var n = document.getElementById(id);
            if (!n) return;
            n.hidden = false;
            n.classList.remove('hz-scr-retired');
            n.classList.add('show', 'active');
            keep.appendChild(n);
        });
        var screen = document.getElementById('mhScreen');
        var hivPane = document.getElementById('v-GroupName2Div');
        var hiv = document.getElementById('mhHiv');
        if (hivPane && screen) {
            hivPane.hidden = false;
            hivPane.classList.remove('hz-scr-retired', 'tab-pane', 'fade');
            hivPane.classList.add('show');
            screen.insertBefore(hivPane, screen.children[1] || null);
            var host = hivPane.querySelector('.questions');
            if (host && hiv) host.appendChild(hiv);
        }
        /* 24 Nov 2026 - re-organised. The tab used to lay the two required questions and the records
           side by side, which squeezed the open section into a ~160 px column. Now:
             1. "Today's visit" strip (fever history + outcome, both required) across the full width;
             2. the records below: a grouped section menu (this visit / whole programme episode) with a
                progress count and an alert dot per section, and the open section at full width;
             3. Previous / Next at the bottom of every section, and the last section reopened. */
        var secs = [
            ['history', 'Clinical history', document.getElementById('mhHistory'), 'visit', 'Shared with other services'],
            ['mse', 'Mental state & classification', document.getElementById('mhMse'), 'visit', 'Examination + diagnosis'],
            ['phq', 'PHQ-9', document.getElementById('mhPhq'), 'visit', 'Depression score'],
            ['screen', 'HIV detail', screen, 'visit', 'Only if HIV positive'],
            ['follow', 'Follow-up & next visit', document.getElementById('mhFollow'), 'visit', 'Session notes, appointment'],
            ['intake', 'Programme intake', document.getElementById('mhIntake'), 'prog', 'Accompanied, referral, status'],
            ['genogram', 'Genogram', document.getElementById('mhGenogram'), 'prog', 'Family and relatives'],
            ['discharge', 'Programme discharge', document.getElementById('mhDischarge'), 'prog', 'Close the episode']
        ];
        var side = document.createElement('nav');
        side.className = 'hz-mh-side'; side.id = 'mhSide'; side.setAttribute('aria-label', 'Mental health records');
        var panel = document.createElement('div');
        panel.className = 'hz-mh-panel'; panel.id = 'mhPanel';
        var pager = document.createElement('div'); pager.className = 'hz-mh-pager';
        var memKey = 'hzMhSec:' + KEY.patient_id + ':' + KEY.date;
        var current = null;
        function show(key, noRemember) {
            current = key;
            secs.forEach(function (s) { if (s[2]) s[2].hidden = s[0] !== key; });
            side.querySelectorAll('[data-mh-go]').forEach(function (b) {
                var on = b.getAttribute('data-mh-go') === key;
                b.classList.toggle('is-on', on);
                b.setAttribute('aria-current', on ? 'true' : 'false');
            });
            var live = secs.filter(function (s) { return s[2]; });
            var i = live.findIndex(function (s) { return s[0] === key; });
            var prev = live[i - 1], next = live[i + 1];
            pager.innerHTML = (prev ? '<button type="button" class="hz-btn hz-btn-sm" data-mh-pg="' + prev[0] + '">← ' + esc(prev[1]) + '</button>' : '<span></span>')
                + '<span class="hz-mh-pager-n">' + (i + 1) + ' / ' + live.length + '</span>'
                + (next ? '<button type="button" class="hz-btn hz-btn-sm hz-btn-primary" data-mh-pg="' + next[0] + '">Next: ' + esc(next[1]) + ' →</button>' : '<span></span>');
            if (!noRemember) { try { sessionStorage.setItem(memKey, key); } catch (e) { /* storage off: fine */ } }
        }
        function openSec(key) {
            var tab = document.getElementById('nav-imci-tab');
            if (tab && !tab.classList.contains('active')) tab.click();
            show(key);
            var top = document.getElementById('mhRecords'); if (top && top.scrollIntoView) top.scrollIntoView({ block: 'start', behavior: 'smooth' });
        }
        pager.addEventListener('click', function (e) { var b = e.target.closest('[data-mh-pg]'); if (b) openSec(b.getAttribute('data-mh-pg')); });
        var groups = { visit: 'This visit', prog: 'Programme · whole episode' };
        var lastGroup = null;
        secs.forEach(function (s) {
            if (s[3] !== lastGroup) {
                lastGroup = s[3];
                var h = document.createElement('div'); h.className = 'hz-mh-grp'; h.textContent = groups[s[3]]; side.appendChild(h);
            }
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'hz-mh-secbtn'; b.id = 'mh-sec-' + s[0];
            b.setAttribute('data-mh-go', s[0]);
            b.innerHTML = '<span class="hz-mh-sec-t">' + esc(s[1]) + '<small>' + esc(s[4]) + '</small></span><span class="hz-mh-sec-n" data-mh-n></span>';
            b.addEventListener('click', function () { openSec(s[0]); });
            side.appendChild(b);
            if (s[2]) { s[2].hidden = true; panel.appendChild(s[2]); }
        });
        panel.appendChild(pager);
        // progress: answered / shown questions per section (a radio group counts once; hidden follow-up questions don't count)
        function progressOf(el) {
            var seen = {}, total = 0, done = 0;
            el.querySelectorAll('[data-mh-field]').forEach(function (f) {
                if (f.closest('[hidden]') && f.closest('[hidden]') !== el) return;
                if (f.dataset.mhField === 'specify') return;
                var k = f.type === 'radio' ? 'r:' + f.name : 'f:' + (f.id || f.dataset.mhField + (f.dataset.mhItem || ''));
                if (seen[k] === undefined) { seen[k] = false; total++; }
                var has = f.type === 'radio' ? f.checked : String(f.value || '').trim() !== '';
                if (has && !seen[k]) { seen[k] = true; done++; }
            });
            return { done: done, total: total };
        }
        navRefresh = function () {
            var alerts = [];
            todo(alerts);
            var alertIds = alerts.map(function (a) { return a[1]; });
            secs.forEach(function (s) {
                var b = document.getElementById('mh-sec-' + s[0]); if (!b || !s[2]) return;
                var n = b.querySelector('[data-mh-n]'), p = progressOf(s[2]);
                var alert = alertIds.indexOf('mh-sec-' + s[0]) !== -1;
                b.classList.toggle('is-alert', alert);
                b.classList.toggle('is-done', !alert && p.total > 0 && p.done === p.total);
                n.textContent = alert ? '!' : (p.total ? p.done + '/' + p.total : '');
                n.title = alert ? alerts[alertIds.indexOf('mh-sec-' + s[0])][0] : (p.total ? p.done + ' of ' + p.total + ' answered' : '');
            });
            if (s0 === null) {   // first fill: open where work is waiting
                s0 = true;
                var remembered = null; try { remembered = sessionStorage.getItem(memKey); } catch (e) { /* ignore */ }
                if (remembered && secs.some(function (s) { return s[0] === remembered && s[2]; })) show(remembered);
                else if (alertIds.length) show(alertIds[0].replace('mh-sec-', ''));
                else if (!S.enrolment && !S.closed) show('intake');      // new patient: start the episode
                else show('history');
            }
        };
        var s0 = null;
        panel.addEventListener('change', function () { setTimeout(navRefresh, 0); });
        panel.addEventListener('input', function () { clearTimeout(panel.__t); panel.__t = setTimeout(navRefresh, 300); });

        var layout = document.createElement('div');
        layout.className = 'hz-mh-records'; layout.id = 'mhRecords';
        layout.appendChild(side); layout.appendChild(panel);
        imci.insertBefore(layout, imci.firstChild);
        if (keep.childNodes.length) {
            var strip = document.createElement('section'); strip.className = 'hz-mh-today';
            strip.innerHTML = '<div class="hz-mh-today-h"><b>Today’s visit</b><span>Both questions are required before the encounter can be closed.</span></div>';
            strip.appendChild(keep);
            imci.insertBefore(strip, layout);
        }
        var stepper = imci.querySelector('.hz-stepper-wrap');
        var pills = document.getElementById('v-pills-tabContent');
        var foot = imci.querySelector('.hz-imci-foot');
        if (stepper) stepper.hidden = true;
        if (pills) pills.hidden = true;
        if (foot) foot.hidden = true;
        src.remove();
        show('history', true);   // placeholder until the record loads; navRefresh() then opens the right section
        bind(panel);
        var edit = document.getElementById('mhIntakeEdit');
        if (edit) edit.addEventListener('click', function () { S.intakeOpen = true; intakeUi(); });
        document.querySelectorAll('input[name="hiv_selection"]').forEach(function (r) { r.addEventListener('click', function () { setTimeout(hivUi, 0); }); });
        var rel = document.getElementById('mhRelatives');
        if (rel) rel.addEventListener('click', function (e) {
            var add = e.target.closest('[data-mh-add]');
            var save = e.target.closest('[data-mh-save-rel]');
            var del = e.target.closest('[data-mh-del-rel]');
            if (add) {
                rel.dataset.editing = '1';
                var sec = add.parentNode;
                sec.insertAdjacentHTML('beforeend', relativeCard({ relation: add.getAttribute('data-mh-add') }));
                add.remove();
                return;
            }
            var card = e.target.closest('.hz-mh-cardlet'); if (!card) return;
            var st = card.querySelector('.hz-mh-state');
            if (del) {
                setState(st, 'saving', 'Saving…');
                call(API + 'relatives.php?action=delete', { patient_id: KEY.patient_id, id: card.dataset.rid })
                    .then(function (d) { S.relatives = d.relatives || []; delete rel.dataset.editing; renderRelatives(); })
                    .catch(function (err) { setState(st, 'err', 'NOT saved: ' + err.message); });
            }
            if (save) {
                setState(st, 'saving', 'Saving…');
                ensureEpisode().then(function () { return call(API + 'relatives.php', readCard(card)); })
                    .then(function (d) { S.relatives = d.relatives || []; delete rel.dataset.editing; renderRelatives(); setState(st, 'saved', 'Saved'); })
                    .catch(function (err) { setState(st, 'err', 'NOT saved: ' + err.message, function () { save.click(); }); });
            }
        });
        var dst = document.getElementById('mhDischargeStatus');
        if (dst) dst.addEventListener('change', dischargeUi);
        var go = document.getElementById('mhDischargeGo');
        var ask = document.getElementById('mhDischargeAsk');
        if (go && ask) go.addEventListener('click', function () { ask.hidden = false; });
        var no = document.getElementById('mhDischargeNo');
        if (no && ask) no.addEventListener('click', function () { ask.hidden = true; });
        var yes = document.getElementById('mhDischargeYes');
        if (yes) yes.addEventListener('click', function () {
            var st = document.getElementById('mhDischargeState');
            var autopsy = document.querySelector('input[name="mh_discharge_autopsy"]:checked');
            setState(st, 'saving', 'Saving…');
            call(API + 'enrolment.php?action=discharge', {
                patient_id: KEY.patient_id, confirm: 'yes',
                discharge_status: document.getElementById('mhDischargeStatus').value,
                discharge_date: document.getElementById('mhDischargeDate').value,
                discharging_service: document.getElementById('mhDischargeService').value,
                autopsy: autopsy ? autopsy.value : '',
                discharge_abandon_reason: document.getElementById('mhAbandonReason').value,
                clinical_summary: document.getElementById('mhClinicalSummary').value
            }).then(function () { return loadEnrolment(); }).then(function () { fill(); setState(st, 'saved', 'Saved'); refreshOverview(); })
              .catch(function (e) { setState(st, 'err', 'NOT saved: ' + e.message); });
        });
        var k = 0, iv = setInterval(function () { hivUi(); if (++k > 12) clearInterval(iv); }, 700);
    }

    function overviewRows(dl, none) {
        if (!S.loaded && !S.err) return dl('Mental health', none('loading…'));
        if (S.err) return dl('Mental health', none('could not be loaded'));
        var e = S.enrolment;
        var status = e ? esc(label('programme_status', e.programme_status) || 'Open') : (S.closed ? 'Discharged' : none('no open episode'));
        var kind = S.visit ? (S.visit.follow_up ? 'Follow-up' : 'Initial') : none('no programme visit yet');
        var phq = S.phq && S.phq.total !== null && S.phq.total !== undefined
            ? esc(String(S.phq.total) + ' ' + (label('phq_severity', S.phq.severity) || ''))
            : none('not scored');
        var flag = S.phq && S.phq.flag_text ? '<b>' + esc(S.phq.flag_text) + '</b>' : none('none');
        var rdv = S.visit && S.visit.next_rdv ? '<b>' + esc(S.visit.next_rdv) + '</b>' : none('not set');
        return dl('Programme', status) + dl('Visit', kind) + dl('PHQ-9', phq) + dl('Item 9', flag) + dl('Next appointment', rdv);
    }
    function todo(list) {
        if (S.visit && String(S.visit.classification) === '5' && (!S.phq || S.phq.total === null || S.phq.total === undefined)) {
            list.push(['PHQ-9 not completed (Major Depressive Disorder)', 'mh-sec-phq']);
        }
        if (S.visit && S.visit.follow_up && !S.visit.session_observations) list.push(['Session observations (return visit)', 'mh-sec-follow']);
    }
    window.HZ_MH_UI = { extend: function () { mountRecords(); loadAll(); }, todo: todo, overviewRows: overviewRows };
})();
