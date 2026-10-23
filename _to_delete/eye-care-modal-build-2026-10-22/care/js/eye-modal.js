/* =============================================================================
   care/js/eye-modal.js — the eye-care delta of the care modal (profile 'eye', service 3;
   PLANS/03-eye-care §6 phase 3). Exposes window.HZ_EYE_UI, used by the 'eye' factory in
   care-profiles.js through the engine's optional hooks (extend, todo, overviewRows, stepIcons).
   Loaded after care-profiles.js and before care-modal.js, on opd/opd-adult.php for eye-care
   services only. Markup: opd/sections/eye.php. Questions and codes: window.HZ_EYE_CATALOGUE
   (care/config/eye-catalogue.json, the same file the PHP validates against).

   Steps added:  Eye assessment (11 WHO questions × right / left eye) before Consultation.
   Extended:     Complaints (+ structured eye complaint grid) · Consultation (+ campaign / regular) ·
                 Diagnosis (+ treatment / action taken) · Treatment (+ prescribed to, education).

   Rules: every change saves on its own and says Saving… / Saved / NOT saved (with Retry); an
   unanswered assessment question stays "not assessed", nothing is prefilled or defaulted; nothing
   here derives a referral or a "normal" from an answer; the host tables are never touched; the
   server re-validates everything. If what is already recorded cannot be read, the controls lock
   instead of looking empty (a save would otherwise replace what is stored).
   ========================================================================== */
(function () {
    var HZ = window.HZ_CARE || {};
    var CAT = window.HZ_EYE_CATALOGUE || null;
    var API = base_url + '../app/api/eye/';
    var KEY = { patient_id: HZ.clientId, date: HZ.date };
    var OTHER = CAT ? CAT.other_symptom_code : 24;

    var S = { visit: null, canWrite: true, comp: {}, other: '', asm: {},
              loaded: { visit: false, comp: false, asm: false }, err: { visit: null, comp: null, asm: null },
              cSaved: null, cBusy: false, cDirty: false, aChain: Promise.resolve(), aPending: 0 };

    function esc(t) {
        return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }
    function assign(a, b) { Object.keys(b || {}).forEach(function (k) { a[k] = b[k]; }); return a; }
    function $(id) { return document.getElementById(id); }

    /* JSON request; resolves with the body when ok, rejects with a message fit for the user. */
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
    function qs(o) { return Object.keys(o).map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(o[k]); }).join('&'); }

    /* ---------------- catalogue lookups ---------------- */
    var SYM = {};   // code -> {label, group}
    var EYE = {};   // code -> {short, label}
    var ITEMS = {}; // no -> item
    if (CAT) {
        CAT.symptom_groups.forEach(function (g) { g.symptoms.forEach(function (s) { SYM[s.code] = { label: s.label, group: g.label }; }); });
        CAT.eyes.forEach(function (e) { EYE[e.code] = e; });
        CAT.assessment_items.forEach(function (i) { ITEMS[i.no] = i; });
    }
    function itemOptions(it) { return it.kind === 'yes_no' ? CAT.yes_no.map(function (o) { return { code: o.code, label: o.label, short: o.label }; }) : it.options; }
    function optionLabel(it, code) {
        var o = itemOptions(it).filter(function (x) { return x.code === code; })[0];
        return o ? o.label : null;
    }

    /* ---------------- save state ---------------- */
    function setState(el, kind, text, retry) {
        if (!el) return;
        el.className = 'hz-ey-state is-' + kind;
        el.innerHTML = (kind === 'saving' ? '<i class="fas fa-circle-notch fa-spin"></i> ' : kind === 'saved' ? '<i class="fas fa-check"></i> ' : kind === 'err' ? '<i class="fas fa-exclamation-triangle"></i> ' : '') + esc(text);
        if (retry) {
            var b = document.createElement('button'); b.type = 'button'; b.className = 'hz-btn hz-btn-sm'; b.textContent = 'Retry';
            b.addEventListener('click', retry); el.appendChild(b);
        }
        clearTimeout(el.__t);
        if (kind === 'saved') el.__t = setTimeout(function () { el.className = 'hz-ey-state'; el.textContent = ''; }, 4000);
    }
    function refreshOverview() {
        /* the Overview re-renders on 'change' inside the modal body; nudge it after a save */
        var c = $('nav-tabContent'); if (c) c.dispatchEvent(new Event('change', { bubbles: true }));
    }

    /* ---------------- visit fields (context, treatment type, action, education) ---------------- */
    function fieldEls(field) { return document.querySelectorAll('[data-ey-field="' + field + '"]'); }
    function stateEl(el) { var f = el.closest('.hz-ey-f'); return f ? f.querySelector(':scope > .hz-ey-state') : null; }
    function valueOf(el) {
        if (el.type === 'radio') { var c = document.querySelector('input[name="' + el.name + '"]:checked'); return c ? c.value : ''; }
        return el.value;
    }
    function fillVisit(skip) {
        var row = S.visit;
        document.querySelectorAll('[data-ey-field]').forEach(function (el) {
            if (el.type !== 'radio' && (el === skip || el === document.activeElement)) return;   // radios are always re-synced (a Clear must uncheck them)
            var f = el.dataset.eyField, v = row ? row[f] : null;
            if (f === 'context' && !row) v = CAT.default_context;   // shown as the default; it is stored with the first eye-care entry
            if (el.type === 'radio') el.checked = v !== null && v !== undefined && String(v) === el.value;
            else el.value = v === null || v === undefined ? '' : v;
        });
        var sub = $('eyCtxSub');
        if (sub) sub.textContent = S.loaded.visit && !row
            ? 'Regular consultation is the default and is stored with the first eye-care entry. Choose Campaign if this is an outreach visit.'
            : 'Eye care runs outreach campaigns as well as regular consultations; the eye-care register separates them.';
        var clr = $('eyTtClear'); if (clr) clr.hidden = !(row && row.treatment_type !== null && row.treatment_type !== undefined && S.canWrite);
    }
    function saveField(el, forced) {
        var field = el.dataset.eyField, value = forced !== undefined ? forced : valueOf(el), st = stateEl(el);
        if (!S.canWrite) { setState(st, 'err', 'NOT saved: your role may not record eye-care data'); return; }
        if (!S.loaded.visit) { setState(st, 'err', 'NOT saved: what is already recorded could not be read'); return; }
        var cur = S.visit ? (S.visit[field] === null || S.visit[field] === undefined ? '' : String(S.visit[field])) : (field === 'context' ? String(CAT.default_context) : '');
        if (!S.visit && field !== 'context' && value === '') return;   // a blank never creates a row
        if (S.visit && cur === String(value)) return;
        setState(st, 'saving', 'Saving…');
        call(API + 'visit.php', assign({ field: field, value: value }, KEY))
            .then(function (d) { S.visit = d.visit; fillVisit(el); setState(st, 'saved', 'Saved'); refreshOverview(); })
            .catch(function (e) { setState(st, 'err', 'NOT saved: ' + e.message, function () { saveField(el, value); }); });
    }
    function bindFields(root) {
        root.querySelectorAll('[data-ey-field]').forEach(function (el) {
            el.addEventListener('change', function () { saveField(el); });
        });
        var clr = $('eyTtClear');
        if (clr) clr.addEventListener('click', function () {
            var el = fieldEls('treatment_type')[0]; if (el) saveField(el, '');
        });
    }
    function lockVisit(msg) {
        document.querySelectorAll('[data-ey-field]').forEach(function (el) { el.disabled = true; });
        ['eyContext', 'eyAction', 'eyTreatment'].forEach(function (id) {
            var b = $(id); if (!b || b.querySelector('.hz-ey-loaderr')) return;
            var n = document.createElement('div'); n.className = 'hz-ey-loaderr';
            n.innerHTML = '<b>Could not load what is already recorded</b> (' + esc(msg) + '). The fields are locked so nothing is overwritten; close and reopen the patient to try again.';
            b.insertBefore(n, b.children[1] || null);
        });
    }
    function applyWrite() {
        if (S.canWrite) return;
        document.querySelectorAll('[data-ey-field], #eyOtherText').forEach(function (el) { el.disabled = true; });
        ['eyContext', 'eyTreatment'].forEach(function (id) {
            var b = $(id); if (b && !b.querySelector('.hz-ey-ronote')) b.insertAdjacentHTML('beforeend', '<div class="hz-ey-notice hz-ey-ronote">Read only: your role may not record eye-care data.</div>');
        });
        ['eyCompBody', 'eyAsmBody'].forEach(function (id) { var b = $(id); if (b) b.classList.add('hz-ey-ro'); });
    }

    /* ---------------- presenting eye complaint ---------------- */
    function needsEye() { return Object.keys(S.comp).filter(function (c) { return S.comp[c] === null; }).map(Number); }
    function otherPending() { return S.comp[OTHER] !== undefined && !S.other.trim(); }

    function renderComp() {
        var body = $('eyCompBody'); if (!body) return;
        if (S.err.comp) {
            body.innerHTML = '<div class="hz-rp-state is-err" role="status"><i class="fas fa-exclamation-triangle"></i><b>The eye complaint could not be loaded</b><span>' + esc(S.err.comp) +
                '. What is already recorded is not shown, which does not mean there is none. Nothing can be saved here until it loads.</span><button type="button" class="hz-btn hz-btn-sm" id="eyCompRetry">Retry</button></div>';
            $('eyCompRetry').addEventListener('click', loadComp);
            return;
        }
        var h = '<div class="hz-ey-cgrid">';
        CAT.symptom_groups.forEach(function (g) {
            h += '<div class="hz-ey-group"><div class="hz-ey-gt">' + esc(g.label) + '</div>';
            g.symptoms.forEach(function (s) {
                var on = S.comp[s.code] !== undefined, eye = on ? S.comp[s.code] : null;
                h += '<div class="hz-ey-sym" data-code="' + s.code + '">' +
                    '<button type="button" class="hz-ey-tick" data-tick="' + s.code + '" aria-pressed="' + on + '"><span class="hz-ey-box" aria-hidden="true"></span><span>' + esc(s.label) + '</span></button>';
                if (on) {
                    h += '<div class="hz-ey-eye' + (eye === null ? ' is-needs' : '') + '" role="group" aria-label="Affected eye: ' + esc(s.label) + '">' +
                        CAT.eyes.map(function (e) {
                            return '<button type="button" class="hz-ey-eyeb" data-eye="' + e.code + '" data-sym="' + s.code + '" aria-pressed="' + (eye === e.code) + '" title="' + esc(e.label) + '">' + esc(e.short) + '</button>';
                        }).join('') + '</div>';
                    if (eye === null) h += '<div class="hz-ey-needs">Choose the affected eye</div>';
                    if (s.needs_text) {
                        h += '<div class="hz-ey-other"><label for="eyOtherText">Describe the other symptoms <span class="hz-req">required</span></label>' +
                            '<textarea class="form-control" id="eyOtherText" rows="2" maxlength="2000"></textarea>' +
                            '<div class="hz-ey-hold" id="eyOtherHold"' + (S.other.trim() ? ' hidden' : '') + '>Not saved yet: it is saved as soon as you describe these symptoms.</div></div>';
                    }
                }
                h += '</div>';
            });
            h += '</div>';
        });
        body.innerHTML = h + '</div>';
        var ta = $('eyOtherText'); if (ta) { ta.value = S.other; ta.disabled = !S.canWrite; }
        if (!S.canWrite) body.classList.add('hz-ey-ro');
    }
    function compPayload() {
        var list = [];
        Object.keys(S.comp).forEach(function (c) {
            c = Number(c);
            if (c === OTHER && !S.other.trim()) return;   // held back until it is described
            list.push({ symptom_code: c, affected_eye: S.comp[c] });
        });
        list.sort(function (a, b) { return a.symptom_code - b.symptom_code; });
        return { complaints: list, other_symptoms: S.comp[OTHER] !== undefined && S.other.trim() ? S.other.trim() : null };
    }
    function saveComp() {
        var st = $('eyCompState');
        if (!S.canWrite) { setState(st, 'err', 'NOT saved: your role may not record eye-care data'); return; }
        if (!S.loaded.comp) { setState(st, 'err', 'NOT saved: what is already recorded could not be read'); return; }
        var p = compPayload(), sig = JSON.stringify(p);
        if (sig === S.cSaved) { setState(st, 'saved', 'Saved'); return; }
        if (S.cBusy) { S.cDirty = true; return; }
        S.cBusy = true; setState(st, 'saving', 'Saving…');
        call(API + 'complaints.php', assign(assign({}, KEY), p))
            .then(function () {
                S.cSaved = sig; S.cBusy = false;
                if (S.cDirty) { S.cDirty = false; saveComp(); return; }
                setState(st, 'saved', 'Saved'); refreshOverview();
            })
            .catch(function (e) { S.cBusy = false; S.cDirty = false; setState(st, 'err', 'NOT saved: ' + e.message, saveComp); });
    }
    function bindComp() {
        var body = $('eyCompBody'); if (!body) return;
        body.addEventListener('click', function (e) {
            if (!S.canWrite || !S.loaded.comp) return;
            var t = e.target.closest('[data-tick]');
            if (t) {
                var c = Number(t.dataset.tick);
                if (S.comp[c] !== undefined) { delete S.comp[c]; if (c === OTHER) S.other = ''; } else S.comp[c] = null;
                renderComp(); saveComp();
                var again = body.querySelector('[data-tick="' + c + '"]'); if (again) again.focus();
                return;
            }
            var b = e.target.closest('[data-eye]');
            if (b) {
                var code = Number(b.dataset.sym), eye = Number(b.dataset.eye);
                S.comp[code] = S.comp[code] === eye ? null : eye;   // a second click on the chosen eye clears it: not stated yet
                renderComp(); saveComp();
                var f = body.querySelector('[data-sym="' + code + '"][data-eye="' + eye + '"]'); if (f) f.focus();
            }
        });
        body.addEventListener('input', function (e) {
            if (e.target.id !== 'eyOtherText') return;
            S.other = e.target.value;
            var hold = $('eyOtherHold'); if (hold) hold.hidden = !!S.other.trim();
        });
        body.addEventListener('change', function (e) { if (e.target.id === 'eyOtherText') { S.other = e.target.value; saveComp(); } });
    }
    function loadComp() {
        return call(API + 'complaints.php?' + qs(KEY)).then(function (d) {
            S.comp = {}; (d.complaints || []).forEach(function (c) { S.comp[c.symptom_code] = c.affected_eye; });
            S.other = d.other_symptoms || ''; S.canWrite = d.can_write !== false; S.loaded.comp = true; S.err.comp = null;
            S.cSaved = JSON.stringify(compPayload());
            renderComp(); applyWrite(); refreshOverview();
        }).catch(function (e) { S.err.comp = e.message; S.loaded.comp = false; renderComp(); });
    }

    /* ---------------- eye assessment ---------------- */
    function answerOf(no, k) {
        var r = S.asm[no];
        if (k === 'both') return r && r.right !== null && r.right !== undefined && r.right === r.left ? r.right : null;   // a both-eyes item shows an answer only when both eyes agree
        return r && r[k] !== null && r[k] !== undefined ? r[k] : null;
    }
    function segHtml(it, k) {
        var cur = answerOf(it.no, k);
        return '<div class="hz-ey-aseg" role="group" aria-label="' + esc(it.label) + (k === 'both' ? '' : ' (' + (k === 'right' ? 'right' : 'left') + ' eye)') + '">' +
            itemOptions(it).map(function (o) {
                return '<button type="button" class="hz-ey-ans" data-no="' + it.no + '" data-k="' + k + '" data-code="' + o.code + '" aria-pressed="' + (cur === o.code) + '">' + esc(o.label) + '</button>';
            }).join('') + '</div>';
    }
    function renderAsm() {
        var body = $('eyAsmBody'); if (!body) return;
        if (S.err.asm) {
            body.innerHTML = '<div class="hz-rp-state is-err" role="status"><i class="fas fa-exclamation-triangle"></i><b>The eye assessment could not be loaded</b><span>' + esc(S.err.asm) +
                '. What is already recorded is not shown, which does not mean there is none. Nothing can be saved here until it loads.</span><button type="button" class="hz-btn hz-btn-sm" id="eyAsmRetry">Retry</button></div>';
            $('eyAsmRetry').addEventListener('click', loadAsm);
            return;
        }
        var na = '<span class="hz-ey-na">not assessed</span>';
        body.innerHTML = '<div class="hz-ey-arows">' + CAT.assessment_items.map(function (it) {
            var r = it.both_eyes
                ? '<div class="hz-ey-aeyes is-both"><div class="hz-ey-aeye"><div class="hz-ey-el"><span>Both eyes</span>' + (answerOf(it.no, 'both') === null ? na : '') + '</div>' + segHtml(it, 'both') + '</div></div>'
                : '<div class="hz-ey-aeyes">' + ['right', 'left'].map(function (k) {
                    return '<div class="hz-ey-aeye"><div class="hz-ey-el"><span>' + (k === 'right' ? 'Right eye (RE)' : 'Left eye (LE)') + '</span>' + (answerOf(it.no, k) === null ? na : '') + '</div>' + segHtml(it, k) + '</div>';
                }).join('') + '</div>';
            return '<div class="hz-ey-arow" data-no="' + it.no + '"><div class="hz-ey-aq"><span class="hz-ey-an">' + it.no + '</span><span>' + esc(it.label) + '</span></div>' + r + '</div>';
        }).join('') + '</div>';
        if (!S.canWrite) body.classList.add('hz-ey-ro');
    }
    function setAnswer(no, k, code) {
        var st = $('eyAsmState');
        if (!S.canWrite) { setState(st, 'err', 'NOT saved: your role may not record eye-care data'); return; }
        if (!S.loaded.asm) { setState(st, 'err', 'NOT saved: what is already recorded could not be read'); return; }
        var it = ITEMS[no], cur = answerOf(no, k);
        var next = cur === code ? null : code;                       // a second click on the chosen answer clears it
        var prev = JSON.parse(JSON.stringify(S.asm[no] || null));
        var row = S.asm[no] || { right: null, left: null };
        if (k === 'both') { row.right = next; row.left = next; } else row[k] = next;
        S.asm[no] = row; if (row.right === null && row.left === null) delete S.asm[no];
        renderAsm();
        var item = { item_no: no }; item[k] = next;
        S.aPending++; setState(st, 'saving', 'Saving…');
        S.aChain = S.aChain.then(function () {
            return call(API + 'assessment.php', assign({ items: [item] }, KEY)).then(function (d) {
                S.aPending--;
                if (S.aPending === 0) { S.asm = d.items || {}; renderAsm(); setState(st, 'saved', 'Saved'); } refreshOverview();
            }).catch(function (e) {
                S.aPending--;
                if (prev) S.asm[no] = prev; else delete S.asm[no];
                renderAsm();
                setState(st, 'err', 'NOT saved (question ' + no + '): ' + e.message, function () { setAnswer(no, k, code); });
            });
        });
    }
    function bindAsm() {
        var body = $('eyAsmBody'); if (!body) return;
        body.addEventListener('click', function (e) {
            var b = e.target.closest('.hz-ey-ans'); if (!b) return;
            var no = Number(b.dataset.no), k = b.dataset.k, code = Number(b.dataset.code);
            setAnswer(no, k, code);
            var f = body.querySelector('.hz-ey-ans[data-no="' + no + '"][data-k="' + k + '"][data-code="' + code + '"]'); if (f) f.focus();
        });
    }
    function loadAsm() {
        return call(API + 'assessment.php?' + qs(KEY)).then(function (d) {
            S.asm = d.items && !Array.isArray(d.items) ? d.items : {}; S.canWrite = d.can_write !== false; S.loaded.asm = true; S.err.asm = null;
            renderAsm(); applyWrite(); refreshOverview();
        }).catch(function (e) { S.err.asm = e.message; S.loaded.asm = false; renderAsm(); });
    }
    function loadVisit() {
        return call(API + 'visit.php?' + qs(KEY)).then(function (d) {
            S.visit = d.visit; S.canWrite = d.can_write !== false; S.loaded.visit = true; S.err.visit = null;
            fillVisit(); applyWrite(); refreshOverview();
        }).catch(function (e) { S.err.visit = e.message; lockVisit(e.message); });
    }

    /* ---------------- overview / todo hooks ---------------- */
    function compSummary() {
        var codes = Object.keys(S.comp).map(Number).sort(function (a, b) { return a - b; });
        return codes.map(function (c) {
            var e = S.comp[c];
            if (c === OTHER) return '<b>' + esc(SYM[c].label) + '</b>' + (S.other.trim() ? ': ' + esc(S.other.trim()) : ' <span class="hz-ov-none">(not described yet)</span>') + (e ? ' <span class="hz-ov-note">' + esc(EYE[e].short) + '</span>' : '');
            return '<b>' + esc(SYM[c].label) + '</b> <span class="hz-ov-note">' + (e ? esc(EYE[e].short) : 'eye not chosen') + '</span>';
        });
    }
    function distanceText() {
        var it = ITEMS[CAT.distance_item], out = [];
        [['right', 'RE'], ['left', 'LE']].forEach(function (p) {
            var c = answerOf(it.no, p[0]);
            if (c !== null) out.push('<span class="hz-ov-note">' + p[1] + '</span> <b>' + esc(optionLabel(it, c)) + '</b>');
        });
        return out;
    }
    function overviewRows(dl, none) {
        var dot = ' <i class="hz-ov-dot">·</i> ';
        var ctx = !S.loaded.visit ? none(S.err.visit ? 'could not be loaded' : 'loading…')
            : (function () {
                var code = S.visit ? S.visit.context : CAT.default_context;
                var c = CAT.contexts.filter(function (x) { return x.code === Number(code); })[0];
                return c ? '<span class="hz-badge ' + (c.code === 1 ? 'hz-badge-info' : 'hz-badge-muted') + '">' + esc(c.label) + '</span>' + (S.visit ? '' : ' <span class="hz-ov-note">default, not stored yet</span>') : none('not set');
            })();
        var comp = !S.loaded.comp ? none(S.err.comp ? 'could not be loaded' : 'loading…') : (compSummary().length ? compSummary().join(dot) : none('none ticked'));
        var dist = !S.loaded.asm ? none(S.err.asm ? 'could not be loaded' : 'loading…') : (distanceText().length ? distanceText().join(dot) : none('not assessed'));
        return dl('Eye-care visit', ctx) + dl('Eye complaint', comp, 'hz-ey-ov') + dl('Distance vision', dist, 'hz-ey-ov');
    }
    function todo(list) {
        if (S.loaded.comp) {
            if (otherPending()) list.push(['Eye complaint: describe the other symptoms (not saved yet)', 'nav-triage-tab']);
            var n = needsEye().length;
            if (n) list.push(['Eye complaint: choose the affected eye for ' + n + ' symptom' + (n > 1 ? 's' : ''), 'nav-triage-tab']);
        }
    }

    /* ---------------- steps ---------------- */
    function addStep(x, id, label, before, nodes) {
        var nav = x.nav, content = x.content;
        var b = document.createElement('button');
        b.type = 'button'; b.id = id + '-tab'; b.className = 'nav-link border border-info mr-1';
        b.setAttribute('data-bs-toggle', 'tab'); b.setAttribute('data-bs-target', '#' + id); b.setAttribute('role', 'tab');
        b.textContent = label;
        var ref = before && $(before);
        if (ref && ref.parentNode === nav) nav.insertBefore(b, ref); else nav.appendChild(b);
        var p = document.createElement('div');
        p.id = id; p.className = 'tab-pane fade hz-ey-pane'; p.setAttribute('role', 'tabpanel');
        nodes.forEach(function (n) { if (n) p.appendChild(n); });
        content.appendChild(p);
        return b;
    }
    function moveInto(id, target, where) {
        var n = $(id), t = typeof target === 'string' ? $(target) : target;
        if (!n || !t) return;
        if (where === 'first') t.insertBefore(n, t.firstChild); else t.appendChild(n);
    }
    function extend(x) {
        var src = $('hzEyeSrc');
        if (!src) throw new Error('eye-modal.js: opd/sections/eye.php is not on the page');
        addStep(x, 'nav-ey-asm', 'Eye assessment', 'nav-consult-tab', [$('eyAssessment')]);
        moveInto('eyComplaints', 'nav-triage');
        moveInto('eyContext', 'nav-consult', 'first');
        moveInto('eyAction', 'nav-diag');
        moveInto('eyTreatment', 'nav-treat');
        src.remove();

        bindFields($('nav-tabContent') || document);
        bindComp(); bindAsm();
        if (!HZ.clientId) return;   // no patient on the page: nothing to load
        loadVisit(); loadComp(); loadAsm();
    }

    window.HZ_EYE_UI = {
        extend: extend, todo: todo, overviewRows: overviewRows,
        stepIcons: {
            'Eye assessment': '<path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>'
        }
    };
})();
