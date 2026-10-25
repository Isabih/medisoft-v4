/* Eye-care behaviour for the shared care modal (service 3).
   Loaded after care-profiles.js and before care-modal.js. The engine calls HZ_EYE_UI.extend
   once the shared steps exist. Host medicines, diagnosis and Dépistage Œil are not rewritten. */
(function () {
    var HZ = window.HZ_CARE || {};
    var CAT = window.HZ_EYE_CATALOGUE || {};
    var API = window.HZ_EYE_API || '../app/api/eye/';
    var S = { visit: null, items: [], loaded: false, err: '', canWrite: true, quiet: false, timer: null };

    function esc(t) {
        return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }
    function key() { return { patient_id: HZ.clientId, date: HZ.date }; }
    function call(path, body) {
        var opt = { credentials: 'same-origin', headers: { 'Accept': 'application/json' } };
        if (body !== undefined) {
            opt.method = 'POST';
            opt.headers['Content-Type'] = 'application/json';
            opt.body = JSON.stringify(body);
        }
        return fetch(API + path, opt).then(function (r) {
            return r.json().then(function (j) { j._http = r.status; return j; }, function () {
                return { status: 'error', message: 'The server did not answer', _http: r.status };
            });
        });
    }
    function ok(j) { return j && j.status === 'success'; }
    function setState(el, kind, text, retry) {
        if (!el) return;
        el.className = 'hz-eye-state is-' + kind;
        el.textContent = text || '';
        if (retry) {
            el.appendChild(document.createTextNode(' '));
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'hz-btn hz-btn-sm';
            b.textContent = 'Retry';
            b.addEventListener('click', retry);
            el.appendChild(b);
        }
    }
    function poke() {
        var c = document.getElementById('nav-tabContent');
        if (c) c.dispatchEvent(new Event('change', { bubbles: true }));
    }
    function moveInto(id, target) {
        var n = document.getElementById(id);
        var t = typeof target === 'string' ? document.getElementById(target) : target;
        if (n && t) t.appendChild(n);
    }
    function lock(on) {
        ['eyeComplaints', 'eyeAssess', 'eyeContext', 'eyeAction', 'eyeTreat'].forEach(function (id) {
            var root = document.getElementById(id);
            if (!root) return;
            root.querySelectorAll('input, textarea, button').forEach(function (el) {
                if (el.closest('#eyeScreenSlot')) return;
                el.disabled = on;
            });
        });
    }
    function labelOf(code, list) {
        var found = (list || []).filter(function (x) { return String(x.code) === String(code); })[0];
        return found ? found.label : '';
    }

    function collectComplaints() {
        var rows = [], bad = false, otherOn = false;
        document.querySelectorAll('[data-eye-symptom]').forEach(function (box) {
            var row = box.closest('.hz-eye-row');
            if (row) row.classList.toggle('is-on', box.checked);
            if (!box.checked) return;
            var code = Number(box.getAttribute('data-eye-symptom'));
            if (code === 24) otherOn = true;
            var eye = document.querySelector('input[name="eye_aff_' + code + '"]:checked');
            if (!eye) { bad = true; return; }
            rows.push({ symptom_code: code, affected_eye: Number(eye.value) });
        });
        var textEl = document.getElementById('eyeOtherText');
        var text = textEl ? textEl.value.trim() : '';
        if (otherOn && !text) bad = true;
        return { rows: rows, text: otherOn ? text : '', bad: bad };
    }
    function saveComplaints() {
        if (S.quiet || !S.canWrite) return;
        var c = collectComplaints();
        var st = document.getElementById('eyeComplaintState');
        if (c.bad) {
            setState(st, 'error', 'NOT saved. Choose the eye for each ticked symptom. Other symptoms needs text.');
            return;
        }
        setState(st, 'saving', 'Saving…');
        var body = key();
        body.complaints = c.rows;
        body.other_symptoms = c.text || null;
        call('complaints.php', body).then(function (j) {
            if (!ok(j)) {
                setState(st, 'error', 'NOT saved. ' + (j.message || 'Try again.'), function () { saveComplaints(); });
                return;
            }
            S.visit = j.visit || S.visit;
            setState(st, 'saved', 'Saved');
            fillContext();
            screenHint();
            poke();
        }).catch(function () { setState(st, 'error', 'NOT saved. The server did not answer.', function () { saveComplaints(); }); });
    }
    function scheduleComplaints() {
        clearTimeout(S.timer);
        S.timer = setTimeout(saveComplaints, 350);
    }

    function itemNo(inp) {
        var m = String(inp.name || '').match(/(\d+)$/);
        return m ? Number(m[1]) : 0;
    }
    function readItem(no) {
        var both = document.querySelector('input[name="eye_both_' + no + '"]');
        if (both) {
            var on = document.querySelector('input[name="eye_both_' + no + '"]:checked');
            var v = on ? Number(on.value) : null;
            return { item_no: no, right_code: v, left_code: v };
        }
        var r = document.querySelector('input[name="eye_re_' + no + '"]:checked');
        var l = document.querySelector('input[name="eye_le_' + no + '"]:checked');
        return { item_no: no, right_code: r ? Number(r.value) : null, left_code: l ? Number(l.value) : null };
    }
    function markItems() {
        document.querySelectorAll('.hz-eye-item').forEach(function (it) {
            it.classList.toggle('is-set', !!it.querySelector('input:checked'));
        });
    }
    function saveItem(no) {
        if (S.quiet || !S.canWrite || !no) return;
        var st = document.getElementById('eyeAssessState');
        setState(st, 'saving', 'Saving…');
        var body = key();
        body.items = [readItem(no)];
        call('assessment.php', body).then(function (j) {
            if (!ok(j)) {
                setState(st, 'error', 'NOT saved. ' + (j.message || 'Try again.'), function () { saveItem(no); });
                return;
            }
            S.items = j.items || [];
            if (j.visit) S.visit = j.visit;
            setState(st, 'saved', 'Saved');
            fillContext();
            screenHint();
            poke();
        }).catch(function () { setState(st, 'error', 'NOT saved. The server did not answer.', function () { saveItem(no); }); });
    }
    function saveField(field, value, el) {
        if (S.quiet || !S.canWrite) return;
        setState(el, 'saving', 'Saving…');
        var body = key();
        body.field = field;
        body.value = value;
        call('visit.php', body).then(function (j) {
            if (!ok(j)) {
                setState(el, 'error', 'NOT saved. ' + (j.message || 'Try again.'), function () { saveField(field, value, el); });
                return;
            }
            S.visit = j.visit;
            setState(el, 'saved', 'Saved');
            fillContext();
            poke();
        }).catch(function () { setState(el, 'error', 'NOT saved. The server did not answer.', function () { saveField(field, value, el); }); });
    }

    function fillComplaints(list, text) {
        var by = {};
        (list || []).forEach(function (r) { by[r.symptom_code] = r; });
        document.querySelectorAll('[data-eye-symptom]').forEach(function (box) {
            var code = Number(box.getAttribute('data-eye-symptom'));
            var row = by[code];
            box.checked = !!row;
            document.querySelectorAll('input[name="eye_aff_' + code + '"]').forEach(function (inp) {
                inp.checked = !!(row && String(row.affected_eye) === inp.value);
            });
            var wrap = box.closest('.hz-eye-row');
            if (wrap) wrap.classList.toggle('is-on', !!row);
        });
        var ot = document.getElementById('eyeOtherText');
        if (ot) ot.value = text || '';
    }
    function fillAssessment(items) {
        var by = {};
        (items || []).forEach(function (it) { by[it.item_no] = it; });
        document.querySelectorAll('.hz-eye-item').forEach(function (node) {
            var no = Number(node.getAttribute('data-eye-item'));
            var it = by[no] || {};
            node.querySelectorAll('input[type="radio"]').forEach(function (inp) { inp.checked = false; });
            if (node.querySelector('input[name="eye_both_' + no + '"]')) {
                if (it.right_code != null) {
                    var b = node.querySelector('input[name="eye_both_' + no + '"][value="' + it.right_code + '"]');
                    if (b) b.checked = true;
                }
            } else {
                if (it.right_code != null) {
                    var r = node.querySelector('input[name="eye_re_' + no + '"][value="' + it.right_code + '"]');
                    if (r) r.checked = true;
                }
                if (it.left_code != null) {
                    var l = node.querySelector('input[name="eye_le_' + no + '"][value="' + it.left_code + '"]');
                    if (l) l.checked = true;
                }
            }
        });
        markItems();
    }
    function fillContext() {
        var v = S.visit;
        var hint = document.getElementById('eyeContextHint');
        document.querySelectorAll('input[name="eye_context"]').forEach(function (inp) { inp.checked = false; });
        if (v && v.context != null) {
            var on = document.querySelector('input[name="eye_context"][value="' + v.context + '"]');
            if (on) on.checked = true;
            if (hint) hint.textContent = '';
        } else {
            var reg = document.querySelector('input[name="eye_context"][value="2"]');
            if (reg) reg.checked = true;
            if (hint) hint.textContent = 'Regular consultation is selected as the default. It is stored when this visit is first saved.';
        }
    }
    function fillRest() {
        var v = S.visit || {};
        document.querySelectorAll('[data-eye-tx]').forEach(function (b) {
            b.setAttribute('aria-pressed', String(v.treatment_type) === b.getAttribute('data-eye-tx') ? 'true' : 'false');
        });
        var a = document.getElementById('eyeActionText');
        var e = document.getElementById('eyeEduText');
        if (a) a.value = v.treatment_action || '';
        if (e) e.value = v.education || '';
    }
    function screenHint() {
        var el = document.getElementById('eyeScreenHint');
        if (!el) return;
        var any = (S.items || []).some(function (it) { return it.right_code != null || it.left_code != null; });
        el.textContent = any
            ? 'This assessment is saved. Dépistage Œil is still your choice: Yes, No or Pas fait. This step does not mark it.'
            : 'Dépistage Œil (Yes, No, Pas fait) is the host screening answer. Saving this assessment does not change it.';
    }

    function load() {
        S.quiet = true;
        Promise.all([call('visit.php?' + qs(key())), call('complaints.php?' + qs(key())), call('assessment.php?' + qs(key()))]).then(function (all) {
            if (!ok(all[0]) || !ok(all[1]) || !ok(all[2])) {
                S.err = (all[0] && all[0].message) || 'The eye record could not be read';
                S.loaded = false;
                S.quiet = false;
                setState(document.getElementById('eyeComplaintState'), 'error', 'NOT saved. ' + S.err, load);
                return;
            }
            S.err = '';
            S.visit = all[0].visit;
            S.items = all[2].items || [];
            S.canWrite = all[0].can_write !== false;
            fillComplaints(all[1].complaints, all[1].other_symptoms);
            fillAssessment(S.items);
            fillContext();
            fillRest();
            screenHint();
            S.loaded = true;
            S.quiet = false;
            if (!S.canWrite) {
                lock(true);
                setState(document.getElementById('eyeComplaintState'), 'error', 'You can read this record. Your role cannot change it.');
            } else if (!HZ.clientId) {
                lock(true);
            }
            poke();
        }).catch(function () {
            S.loaded = false;
            S.err = 'The eye record could not be read';
            S.quiet = false;
            setState(document.getElementById('eyeComplaintState'), 'error', 'NOT saved. The server did not answer.', load);
        });
    }
    function qs(o) {
        return Object.keys(o).map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(o[k]); }).join('&');
    }

    function bind() {
        document.querySelectorAll('[data-eye-symptom]').forEach(function (box) {
            box.addEventListener('change', function () {
                if (!box.checked) {
                    var code = box.getAttribute('data-eye-symptom');
                    document.querySelectorAll('input[name="eye_aff_' + code + '"]').forEach(function (inp) { inp.checked = false; });
                }
                scheduleComplaints();
            });
        });
        document.querySelectorAll('.hz-eye-aff input, #eyeOtherText').forEach(function (el) {
            el.addEventListener('change', scheduleComplaints);
            el.addEventListener('input', scheduleComplaints);
        });
        document.querySelectorAll('#eyeAssess .hz-seg-opt').forEach(function (lab) {
            var inp = lab.querySelector('input');
            if (!inp) return;
            lab.addEventListener('mousedown', function () { inp.dataset.was = inp.checked ? '1' : '0'; });
            lab.addEventListener('click', function (e) {
                if (inp.disabled) return;
                if (inp.dataset.was === '1') { e.preventDefault(); inp.checked = false; }
                delete inp.dataset.was;
                markItems();
                setTimeout(function () { saveItem(itemNo(inp)); }, 0);
            });
        });
        document.querySelectorAll('input[name="eye_context"]').forEach(function (inp) {
            inp.addEventListener('click', function () { saveField('context', Number(inp.value), document.getElementById('eyeContextState')); });
        });
        document.querySelectorAll('[data-eye-tx]').forEach(function (b) {
            b.addEventListener('click', function () {
                var on = b.getAttribute('aria-pressed') === 'true';
                document.querySelectorAll('[data-eye-tx]').forEach(function (x) { x.setAttribute('aria-pressed', 'false'); });
                var value = null;
                if (!on) { b.setAttribute('aria-pressed', 'true'); value = Number(b.getAttribute('data-eye-tx')); }
                saveField('treatment_type', value, document.getElementById('eyeTxState'));
            });
        });
        var actionTimer, eduTimer;
        var action = document.getElementById('eyeActionText');
        var edu = document.getElementById('eyeEduText');
        if (action) action.addEventListener('input', function () {
            clearTimeout(actionTimer);
            actionTimer = setTimeout(function () { saveField('treatment_action', action.value, document.getElementById('eyeActionState')); }, 400);
        });
        if (edu) edu.addEventListener('input', function () {
            clearTimeout(eduTimer);
            eduTimer = setTimeout(function () { saveField('education', edu.value, document.getElementById('eyeEduState')); }, 400);
        });
    }

    function addStep(x) {
        var b = document.createElement('button');
        b.type = 'button';
        b.id = 'nav-eye-assess-tab';
        b.className = 'nav-link border border-info mr-1';
        b.setAttribute('data-bs-toggle', 'tab');
        b.setAttribute('data-bs-target', '#nav-eye-assess');
        b.setAttribute('role', 'tab');
        b.textContent = 'Eye assessment';
        var ref = document.getElementById('nav-imci-tab');
        if (ref && ref.parentNode === x.nav) x.nav.insertBefore(b, ref); else x.nav.appendChild(b);
        var p = document.createElement('div');
        p.id = 'nav-eye-assess';
        p.className = 'tab-pane fade';
        p.setAttribute('role', 'tabpanel');
        x.content.appendChild(p);
    }
    function extend(x) {
        var src = document.getElementById('hzEyeSrc');
        if (!src) throw new Error('eye-modal.js: opd/sections/eye.php is not on the page');
        addStep(x);
        moveInto('eyeComplaints', 'nav-triage');
        moveInto('eyeContext', 'nav-consult');
        moveInto('eyeAction', 'nav-diag');
        moveInto('eyeTreat', 'nav-treat');
        moveInto('eyeAssess', 'nav-eye-assess');
        var slot = document.getElementById('eyeScreenSlot');
        var host = document.getElementById('v-GroupName3Div');
        if (slot && host) {
            host.hidden = false;
            host.classList.remove('hz-scr-retired', 'tab-pane', 'fade');
            slot.appendChild(host);
        }
        src.remove();
        bind();
        if (!HZ.clientId) {
            S.loaded = true;
            S.canWrite = false;
            lock(true);
            setState(document.getElementById('eyeComplaintState'), 'error', 'Open a patient from the Eye-care queue before recording this.');
            return;
        }
        load();
    }

    function distanceText() {
        var re = document.querySelector('input[name="eye_re_8"]:checked');
        var le = document.querySelector('input[name="eye_le_8"]:checked');
        var name = function (inp) { var b = inp && inp.parentNode.querySelector('b'); return b ? b.textContent : ''; };
        if (!S.visit) return '';
        return 'Right eye: ' + (re ? name(re) : 'not assessed') + ' · Left eye: ' + (le ? name(le) : 'not assessed');
    }
    function complaintText() {
        var parts = [];
        document.querySelectorAll('.hz-eye-row.is-on').forEach(function (row) {
            var n = row.querySelector('.hz-eye-name');
            var eye = row.querySelector('.hz-eye-aff input:checked');
            if (!n) return;
            parts.push(n.textContent.trim() + (eye ? ' (' + (eye.getAttribute('data-short') || '') + ')' : ''));
        });
        return parts.join('; ');
    }
    function overviewRows(dl, none) {
        if (!S.loaded) return dl('Consultation', none(S.err ? 'could not be loaded' : 'loading…'))
            + dl('Distance vision', none(S.err ? 'could not be loaded' : 'loading…'))
            + dl('Eye complaints', none(S.err ? 'could not be loaded' : 'loading…'));
        var ctx = (!S.visit || S.visit.context == null) ? none('not recorded') : '<b>' + esc(labelOf(S.visit.context, CAT.contexts)) + '</b>';
        var dist = distanceText();
        var comp = complaintText();
        return dl('Consultation', ctx)
            + dl('Distance vision', dist ? esc(dist) : none(S.visit ? 'not assessed' : 'not recorded'))
            + dl('Eye complaints', comp ? esc(comp) : none(S.visit ? 'none recorded' : 'not recorded'));
    }
    function todo(list) {
        if (!S.loaded || !S.canWrite) return;
        if (collectComplaints().bad) list.push(['Eye complaint: choose the eye, and describe Other symptoms', 'nav-triage-tab']);
    }

    window.HZ_EYE_UI = {
        extend: extend,
        todo: todo,
        overviewRows: overviewRows,
        stepIcons: {
            'Eye assessment': '<circle cx="12" cy="12" r="3.2"/><path d="M2.5 12S6 6.5 12 6.5 21.5 12 21.5 12 18 17.5 12 17.5 2.5 12 2.5 12z"/>'
        }
    };
})();
