/* =============================================================================
   care/js/dental-modal.js — the dental delta of the care modal (profile 'dental', Dentistry;
   PLANS/08-dental §6 phase 3, 14 Oct 2026). Exposes window.HZ_DENTAL_UI, used by the 'dental'
   factory in care-profiles.js through the engine's optional hooks (extend, todo, invoiceNote,
   overviewRows, stepIcons). Loaded after care-profiles.js and before care-modal.js, on
   opd/opd-adult.php for dental services only. Markup: opd/sections/dental.php.

   The shared care-modal bar is not extended. History, oral examination, presumptive diagnosis,
   follow-up and the HIV/TPT detail are sections of an internal sidebar inside Screening
   (tab 4, labelled Dental Records on this profile). Diagnosis still gains "action taken",
   Treatment still gains education, and Acts still gains the tooth selector.

   Rules: every field saves on its own and says Saving… / Saved / NOT saved (with Retry); a blank
   saves as blank; nothing is prefilled; the host order is never touched from here (a quantity is
   changed by re-adding the act through the host form); the server re-validates everything.
   ========================================================================== */
(function () {
    var HZ = window.HZ_CARE || {};
    var R = window.HZ_RULES && window.HZ_RULES.dental;
    var API = base_url + '../app/api/dental/';
    var HISTORY_API = base_url + '../app/api/care/history.php';
    var KEY = { patient_id: HZ.clientId, date: HZ.date };

    var S = { visit: null, history: null, presumptive: [], lines: [], returnVisit: false, previousVisit: null,
              canWrite: true, loaded: { visit: false, teeth: false }, err: { visit: null, teeth: null } };

    function esc(t) {
        return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }
    function assign(a, b) { Object.keys(b || {}).forEach(function (k) { a[k] = b[k]; }); return a; }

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

    /* ---------------- save state (one per field) ---------------- */
    function stateEl(input) {
        var f = input.closest('.hz-dn-dep') || input.closest('.hz-dn-f');
        return f ? f.querySelector(':scope > .hz-dn-state') : null;
    }
    function setState(el, kind, text, retry) {
        if (!el) return;
        el.className = 'hz-dn-state is-' + kind;
        el.innerHTML = (kind === 'saving' ? '<i class="fas fa-circle-notch fa-spin"></i> ' : kind === 'saved' ? '<i class="fas fa-check"></i> ' : kind === 'err' ? '<i class="fas fa-exclamation-triangle"></i> ' : '') + esc(text);
        if (retry) {
            var b = document.createElement('button'); b.type = 'button'; b.className = 'hz-btn hz-btn-sm'; b.textContent = 'Retry';
            b.addEventListener('click', retry); el.appendChild(b);
        }
        clearTimeout(el.__t);
        if (kind === 'saved') el.__t = setTimeout(function () { el.className = 'hz-dn-state'; el.textContent = ''; }, 4000);
    }

    /* ---------------- field binding (visit + history) ---------------- */
    function valueOf(el) {
        if (el.type === 'radio') { var c = document.querySelector('input[name="' + el.name + '"]:checked'); return c ? c.value : ''; }
        return el.value;
    }
    function rowOf(store) { return store === 'history' ? S.history : S.visit; }
    function fill(store, row, skip) {
        document.querySelectorAll('[data-dn-store="' + store + '"][data-dn-field]').forEach(function (el) {
            if (el === skip || (el === document.activeElement && el.type !== 'radio')) return;
            var v = row ? row[el.dataset.dnField] : null;
            if (el.type === 'radio') el.checked = v !== null && v !== undefined && String(v) === el.value;
            else el.value = v === null || v === undefined ? '' : v;
        });
        deps();
        progress();
    }
    /* 18 Dec 2026: the Dental Records sidebar shows which sections already have something recorded */
    var progress = function () {};
    function deps() {
        document.querySelectorAll('[data-dn-show]').forEach(function (el) {
            var m = el.dataset.dnShow.match(/^(\w+)\.(\w+)=(.+)$/); if (!m) return;
            var row = rowOf(m[1]);
            el.hidden = !(row && row[m[2]] !== null && row[m[2]] !== undefined && String(row[m[2]]) === m[3]);
        });
        followUi();
    }
    function saveField(el) {
        var store = el.dataset.dnStore, field = el.dataset.dnField, value = valueOf(el);
        var st = stateEl(el);
        if (!S.canWrite) { setState(st, 'err', 'NOT saved: your role may not record dental data'); return; }
        var row = rowOf(store);
        if (row ? String(row[field] === null || row[field] === undefined ? '' : row[field]) === String(value) : value === '') return;   // unchanged (a blank never creates a row)
        setState(st, 'saving', 'Saving…');
        var p = store === 'history'
            ? call(HISTORY_API, assign({ service: HZ.service, field: field, value: value }, KEY)).then(function (d) { S.history = d.history; fill('history', S.history, el); })
            : call(API + 'visit.php', assign({ field: field, value: value }, KEY)).then(function (d) { S.visit = d.visit; fill('visit', S.visit, el); renderRdv(); });
        p.then(function () { setState(st, 'saved', 'Saved'); refreshOverview(); })
         .catch(function (e) { setState(st, 'err', 'NOT saved: ' + e.message, function () { saveField(el); }); });
    }
    function bindFields(root) {
        root.querySelectorAll('[data-dn-field]').forEach(function (el) {
            el.addEventListener('change', function () { saveField(el); });
            if (!S.canWrite) el.disabled = true;
        });
    }

    /* ---------------- loads ---------------- */
    function loadVisit() {
        return call(API + 'visit.php?' + qs(KEY)).then(function (d) {
            S.visit = d.visit; S.presumptive = d.presumptive || []; S.returnVisit = !!d.return_visit; S.previousVisit = d.previous_visit;
            S.canWrite = d.can_write !== false; S.loaded.visit = true; S.err.visit = null;
            fill('visit', S.visit); renderPx(); renderRdv(); hivUi(); applyWrite();
        }).catch(function (e) { S.err.visit = e.message; loadFailed('visit', e.message); });
    }
    function loadHistory() {
        return call(HISTORY_API + '?' + qs(assign({ service: HZ.service }, KEY))).then(function (d) {
            S.history = d.history; fill('history', S.history);
        }).catch(function (e) { loadFailed('history', e.message); });
    }
    /* a failed read must not look like an empty record: lock the fields and say so */
    function loadFailed(store, msg) {
        document.querySelectorAll('[data-dn-store="' + store + '"]').forEach(function (el) { el.disabled = true; });
        var boxes = store === 'history' ? ['dnHistory'] : ['dnFollow', 'dnOral', 'dnPresumptive', 'dnScreen'];
        boxes.forEach(function (id) {
            var b = document.getElementById(id);
            if (!b || b.querySelector('.hz-dn-loaderr')) return;
            var n = document.createElement('div'); n.className = 'hz-dn-loaderr';
            n.innerHTML = '<b>Could not load what is already recorded</b> (' + esc(msg) + '). The fields are locked so nothing is overwritten; close and reopen the patient to try again.';
            b.insertBefore(n, b.children[1] || null);
        });
        var keys = store === 'history' ? ['history'] : ['oral', 'px', 'follow', 'screen'];
        keys.forEach(function (key) {
            var btn = document.querySelector('#dnSide [data-dn-go="' + key + '"]');
            if (btn) btn.classList.add('is-err');
        });
    }
    function applyWrite() {
        if (S.canWrite) return;
        document.querySelectorAll('[data-dn-field], #dnPxSearch, .hz-dn-pxsave').forEach(function (el) { el.disabled = true; });
        var f = document.getElementById('dnFollowSub');
        if (f && !document.getElementById('dnRoNote')) f.insertAdjacentHTML('afterend', '<div class="hz-dn-notice" id="dnRoNote">Read only: your role may not record dental data.</div>');
    }

    /* ---------------- HIV detail, under the host HIV screening group ---------------- */
    function hivUi() {
        var box = document.getElementById('dnHiv'); if (!box) return;
        var pos = document.getElementById('pcm28');
        var recorded = S.visit && S.visit.hiv_detail !== null && S.visit.hiv_detail !== undefined;
        box.hidden = !((pos && pos.checked) || recorded);
        var warn = box.querySelector('.hz-dn-hivwarn');
        if (recorded && !(pos && pos.checked)) {
            if (!warn) box.querySelector('.hz-cs-sub').insertAdjacentHTML('afterend', '<div class="hz-dn-notice hz-dn-hivwarn">An HIV detail is recorded but the screening above is not Positif: check which one is right.</div>');
        } else if (warn) warn.remove();
    }

    /* ---------------- follow-up ---------------- */
    function followUi() {
        var req = document.getElementById('dnConclReq'), kind = document.getElementById('dnVisitKind');
        if (req) req.hidden = !S.returnVisit;
        if (kind && S.loaded.visit) {
            kind.hidden = false;
            kind.className = 'hz-badge ' + (S.returnVisit ? 'hz-badge-info' : 'hz-badge-muted');
            kind.textContent = S.returnVisit ? 'Follow-up · last dental visit ' + (S.previousVisit || '') : 'New dental patient';
        }
    }
    function rdvText() {
        var v = S.visit && S.visit.next_rdv; if (!v) return null;
        var today = new Date(); var t = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0') + '-' + String(today.getDate()).padStart(2, '0');
        return [v, v < t ? 'overdue' : v === t ? 'due today' : 'upcoming'];
    }
    function renderRdv() {
        var el = document.getElementById('dnRdvState'); if (!el) return;
        var r = rdvText();
        el.innerHTML = r ? '<span class="hz-badge ' + (r[1] === 'overdue' ? 'hz-badge-danger' : r[1] === 'due today' ? 'hz-badge-warning' : 'hz-badge-info') + '">RDV ' + esc(r[0]) + ' · ' + r[1] + '</span>' : '';
    }

    /* ---------------- presumptive diagnosis ---------------- */
    function renderPx() {
        var box = document.getElementById('dnPxChips'); if (!box) return;
        progress();
        if (!S.presumptive.length) { box.innerHTML = '<span class="hz-dn-none">None noted.</span>'; return; }
        box.innerHTML = S.presumptive.map(function (p) {
            return '<span class="hz-chip hz-dn-pxchip"><span>' + esc(p.name || ('diagnosis #' + p.diag_id)) + '</span>' +
                (S.canWrite ? '<button type="button" class="hz-dn-x" data-px="' + p.diag_id + '" aria-label="Remove ' + esc(p.name || '') + '">&times;</button>' : '') + '</span>';
        }).join('');
    }
    function pxSave(action, id, st) {
        setState(st, 'saving', action === 'add' ? 'Adding…' : 'Removing…');
        return call(API + 'presumptive.php?action=' + action, assign({ diag_id: id }, KEY))
            .then(function (d) { S.presumptive = d.presumptive; renderPx(); setState(st, 'saved', 'Saved'); refreshOverview(); })
            .catch(function (e) { setState(st, 'err', 'NOT saved: ' + e.message, function () { pxSave(action, id, st); }); });
    }
    function bindPx() {
        var input = document.getElementById('dnPxSearch'), sug = document.getElementById('dnPxSug'), st = document.getElementById('dnPxState');
        var chips = document.getElementById('dnPxChips');
        if (!input) return;
        var t, seq = 0;
        /* 18 Dec 2026: a Save button beside the search: saves the typed diagnosis when it matches one in the list
           (same name, or the only result); otherwise the matching ones are shown to pick from. */
        var save = document.createElement('button');
        save.type = 'button';
        save.className = 'btn hz-dn-pxsave';
        save.innerHTML = '<i class="fas fa-plus"></i> Save';
        var wrap = document.createElement('div');
        wrap.className = 'hz-dn-pxrow';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);
        wrap.appendChild(save);
        function search(q) {
            return fetch(base_url + '../app/api/get_diagnostic.php?query=' + encodeURIComponent(q), { credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (list) { return Array.isArray(list) ? list : []; });
        }
        function saveTyped() {
            var q = input.value.trim();
            if (q.length < 2) { setState(st, 'err', 'Type the diagnosis first (2 letters or more)'); input.focus(); return; }
            save.disabled = true;
            search(q).then(function (list) {
                var low = q.toLowerCase();
                var exact = list.filter(function (d) { return String(d.english || '').trim().toLowerCase() === low || String(d.french || '').trim().toLowerCase() === low; });
                var pick = exact[0] || (list.length === 1 ? list[0] : null);
                if (pick) {
                    if (S.presumptive.some(function (p) { return Number(p.diag_id) === Number(pick.id); })) { setState(st, 'err', 'Already in the list'); return; }
                    sug.hidden = true; input.value = '';
                    pxSave('add', Number(pick.id), st);
                } else if (list.length) {
                    input.dispatchEvent(new Event('input'));
                    setState(st, 'err', 'Several diagnoses match: choose one in the list');
                } else {
                    setState(st, 'err', 'No diagnosis named “' + q + '” in the list: check the spelling');
                }
            }).catch(function () { setState(st, 'err', 'The diagnosis list could not be searched'); })
              .then(function () { save.disabled = !S.canWrite; });
        }
        save.addEventListener('click', saveTyped);
        if (input.disabled || S.canWrite === false) save.disabled = true;
        input.addEventListener('input', function () {
            clearTimeout(t);
            var q = input.value.trim();
            if (q.length < 2) { sug.hidden = true; sug.innerHTML = ''; return; }
            t = setTimeout(function () {
                var mine = ++seq;
                fetch(base_url + '../app/api/get_diagnostic.php?query=' + encodeURIComponent(q), { credentials: 'same-origin' })
                    .then(function (r) { return r.json(); })
                    .then(function (list) {
                        if (mine !== seq) return;   // an older answer arriving late
                        list = Array.isArray(list) ? list : [];
                        sug.innerHTML = list.length ? list.map(function (d) {
                            var name = d.english || d.french || '';
                            return '<button type="button" class="list-group-item list-group-item-action" data-id="' + esc(d.id) + '"><span class="hz-sg-name">' + esc(name) + '</span><small>code ' + esc(d.id) + '</small></button>';
                        }).join('') : '<div class="list-group-item hz-dn-none">No diagnosis matches “' + esc(q) + '”.</div>';
                        sug.hidden = false;
                    })
                    .catch(function () { if (mine === seq) { sug.innerHTML = '<div class="list-group-item hz-dn-none">The diagnosis list could not be searched.</div>'; sug.hidden = false; } });
            }, 180);
        });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { input.value = ''; sug.hidden = true; }
            if (e.key === 'Enter') { e.preventDefault(); var f = sug.querySelector('button[data-id]'); if (f && !sug.hidden) f.click(); else saveTyped(); }
        });
        sug.addEventListener('click', function (e) {
            var b = e.target.closest('button[data-id]'); if (!b) return;
            sug.hidden = true; input.value = '';
            pxSave('add', Number(b.dataset.id), st);
        });
        chips.addEventListener('click', function (e) { var b = e.target.closest('.hz-dn-x'); if (b) pxSave('remove', Number(b.dataset.px), st); });
        document.addEventListener('click', function (e) { if (!e.target.closest('#dnPresumptive')) sug.hidden = true; });
    }

    /* ---------------- the tooth selector ---------------- */
    var BAND = R ? R.bandForAge(HZ.ageYears) : 'unknown';
    var QNAME = { 1: 'upper right', 2: 'upper left', 3: 'lower left', 4: 'lower right', 5: 'upper right', 6: 'upper left', 7: 'lower left', 8: 'lower right' };
    var showAll = {};   // order_id -> true once "show the other dentition" was clicked

    function keyOf(unit, it) { return it[unit]; }
    function lineById(id) { return S.lines.filter(function (l) { return l.order_id === id; })[0]; }

    function teethRows(line) {
        var perm = R.fdi.permanent, prim = R.fdi.primary;
        var sel = {}; line.items.forEach(function (i) { if (i.tooth) sel[i.tooth] = i; });
        var hasPrim = line.items.some(function (i) { return i.tooth && R.primary.indexOf(i.tooth) !== -1; });
        var hasPerm = line.items.some(function (i) { return i.tooth && R.permanent.indexOf(i.tooth) !== -1; });
        var wantPerm = showAll[line.order_id] || BAND !== 'primary' || hasPerm;
        var wantPrim = showAll[line.order_id] || BAND === 'primary' || BAND === 'mixed' || BAND === 'unknown' || hasPrim;
        var btn = function (t) {
            var on = !!sel[t];
            return '<button type="button" class="hz-dn-tooth' + (on ? ' is-on' : '') + '" data-unit="tooth" data-v="' + t + '" aria-pressed="' + on + '" title="Tooth ' + t + '">' + t + '</button>';
        };
        var row = function (left, right, label) {
            return '<div class="hz-dn-arch"><span class="hz-dn-archl">' + label + '</span><div class="hz-dn-half">' + left.map(btn).join('') + '</div><div class="hz-dn-mid"></div><div class="hz-dn-half">' + right.map(btn).join('') + '</div></div>';
        };
        var h = '';
        if (wantPerm) h += '<div class="hz-dn-dent"><div class="hz-dn-dentl">Permanent</div>' + row(perm['1'], perm['2'], 'Upper') + row(perm['4'].slice().reverse(), perm['3'], 'Lower') + '</div>';
        if (wantPrim) h += '<div class="hz-dn-dent"><div class="hz-dn-dentl">Primary</div>' + row(prim['5'], prim['6'], 'Upper') + row(prim['8'].slice().reverse(), prim['7'], 'Lower') + '</div>';
        if (!wantPerm || !wantPrim) h += '<button type="button" class="hz-btn hz-btn-sm hz-dn-more" data-more="' + line.order_id + '">Show ' + (wantPerm ? 'primary' : 'permanent') + ' teeth too</button>';
        return h;
    }
    function quadRows(line) {
        var on = {}; line.items.forEach(function (i) { if (i.quadrant) on[i.quadrant] = 1; });
        var wantPrim = showAll[line.order_id] || BAND === 'primary' || BAND === 'mixed' || BAND === 'unknown' || line.items.some(function (i) { return i.quadrant > 4; });
        var b = function (q) { return '<button type="button" class="hz-dn-q' + (on[q] ? ' is-on' : '') + '" data-unit="quadrant" data-v="' + q + '" aria-pressed="' + !!on[q] + '"><b>Q' + q + '</b><span>' + QNAME[q] + '</span></button>'; };
        return '<div class="hz-dn-qs">' + [1, 2, 4, 3].map(b).join('') + '</div>' +
               (wantPrim ? '<div class="hz-dn-dentl">Primary</div><div class="hz-dn-qs">' + [5, 6, 8, 7].map(b).join('') + '</div>'
                         : '<button type="button" class="hz-btn hz-btn-sm hz-dn-more" data-more="' + line.order_id + '">Show primary quadrants too</button>');
    }
    function archRows(line) {
        var on = {}; line.items.forEach(function (i) { if (i.arch) on[i.arch] = 1; });
        return '<div class="hz-dn-qs">' + R.arches.map(function (a) {
            return '<button type="button" class="hz-dn-q' + (on[a.code] ? ' is-on' : '') + '" data-unit="arch" data-v="' + a.code + '" aria-pressed="' + !!on[a.code] + '"><b>' + esc(a.label) + '</b></button>';
        }).join('') + '</div>';
    }
    function surfaceRows(line) {
        var teeth = line.items.filter(function (i) { return i.tooth; });
        if (!line.takes_surface || !teeth.length) return '';
        return '<div class="hz-dn-surf"><div class="hz-dn-dentl">Surface <small>optional</small></div>' + teeth.map(function (i) {
            return '<div class="hz-dn-surfrow"><b>' + i.tooth + '</b>' + R.surfaces.map(function (s) {
                var on = (i.surface || '').indexOf(s.code) !== -1;
                return '<button type="button" class="hz-dn-s' + (on ? ' is-on' : '') + '" data-surf="' + s.code + '" data-tooth="' + i.tooth + '" aria-pressed="' + on + '" title="' + esc(s.label) + '">' + s.code + '</button>';
            }).join('') + '</div>';
        }).join('') + '</div>';
    }
    function lineHtml(line) {
        var n = line.items.length, q = line.quantity;
        var unitWord = { tooth: ['tooth', 'teeth'], quadrant: ['quadrant', 'quadrants'], arch: ['arch', 'arches'] }[line.unit];
        var head = '<div class="hz-dn-lh"><b class="hz-dn-lname">' + esc(line.act) + '</b>' +
            (line.live ? '<span class="hz-dn-qty">× ' + q + '</span><span class="hz-badge ' + (n === q ? 'hz-badge-success' : n > q ? 'hz-badge-danger' : 'hz-badge-warning') + '">' + n + ' of ' + q + ' ' + unitWord[q === 1 ? 0 : 1] + '</span>'
                       : '<span class="hz-badge hz-badge-muted">removed from the bill</span>') +
            '<span class="hz-dn-state" aria-live="polite"></span></div>';
        if (!line.live) {
            return '<div class="hz-dn-line is-gone" data-order="' + line.order_id + '">' + head +
                '<div class="hz-dn-gone">' + (n ? 'Recorded: <s>' + esc(R.label(line.items)) + '</s>' : 'No teeth were recorded') +
                (line.note ? ' · note: <s>' + esc(line.note) + '</s>' : '') + '. Kept for the record; this act line is no longer on the bill.</div></div>';
        }
        var over = n > q ? '<div class="hz-dn-over"><b>The bill now says ' + q + ' but ' + n + ' ' + unitWord[1] + ' are recorded.</b> Remove ' + (n - q) + ' here, or add the act again above with the right quantity. Nothing more can be added.</div>' : '';
        var sel = line.unit === 'quadrant' ? quadRows(line) : line.unit === 'arch' ? archRows(line) : teethRows(line);
        return '<div class="hz-dn-line' + (S.canWrite ? '' : ' is-ro') + '" data-order="' + line.order_id + '">' + head + over +
            '<div class="hz-dn-sel">' + sel + '</div>' + surfaceRows(line) +
            '<div class="hz-rx-f hz-dn-f hz-dn-note"><label for="dnNote' + line.order_id + '">Note on this act <small>optional</small></label>' +
            '<input type="text" class="form-control" maxlength="255" id="dnNote' + line.order_id + '" data-note="' + line.order_id + '" value="' + esc(line.note || '') + '"' + (S.canWrite ? '' : ' disabled') + '>' +
            '<span class="hz-dn-state" aria-live="polite"></span></div></div>';
    }
    function renderTeeth() {
        var body = document.getElementById('dnTeethBody'), band = document.getElementById('dnBand');
        if (!body) return;
        if (band) band.textContent = { primary: 'Primary dentition', mixed: 'Mixed dentition', permanent: 'Permanent dentition', unknown: 'Age unknown: all teeth shown' }[BAND] +
                                     (R.bandsConfirmed ? '' : ' · bands pending dentist');
        if (S.err.teeth) {
            body.innerHTML = '<div class="hz-rp-state is-err" role="status"><i class="fas fa-exclamation-triangle"></i><b>The dental acts could not be loaded</b><span>' + esc(S.err.teeth) + '. Teeth already recorded are not shown, which does not mean there are none.</span>' +
                             '<button type="button" class="hz-btn hz-btn-sm" id="dnTeethRetry">Retry</button></div>';
            document.getElementById('dnTeethRetry').addEventListener('click', loadTeeth);
            return;
        }
        if (!S.lines.length) {
            body.innerHTML = '<div class="hz-rp-state is-idle" role="status"><i class="fas fa-info-circle"></i><b>No dental act on the bill for this visit yet</b><span>Add a dental act above (extraction, filling, scaling…); its tooth chart appears here.</span></div>';
            return;
        }
        body.innerHTML = S.lines.map(lineHtml).join('');
    }
    function lineState(id) { var el = document.querySelector('.hz-dn-line[data-order="' + id + '"] .hz-dn-lh .hz-dn-state'); return el; }
    function saveSet(line, items, msgEl) {
        if (line.__busy) return;
        line.__busy = true;
        var el = document.querySelector('.hz-dn-line[data-order="' + line.order_id + '"]'); if (el) el.classList.add('is-busy');
        setState(lineState(line.order_id), 'saving', 'Saving…');
        call(API + 'teeth.php', assign({ order_id: line.order_id, items: items }, KEY))
            .then(function (d) {
                line.items = d.items; line.label = d.label; line.quantity = d.quantity;
                line.__busy = false; renderTeeth(); setState(lineState(line.order_id), 'saved', 'Saved'); refreshOverview();
            })
            .catch(function (e) {
                line.__busy = false; renderTeeth();
                setState(lineState(line.order_id), 'err', 'NOT saved: ' + e.message, function () { saveSet(line, items); });
            });
    }
    function toggle(line, unit, v) {
        if (!S.canWrite || !line.live || line.__busy) return;
        var has = line.items.some(function (i) { return keyOf(unit, i) === v; });
        var items;
        if (has) items = line.items.filter(function (i) { return keyOf(unit, i) !== v; });
        else {
            if (line.items.length >= line.quantity) {
                setState(lineState(line.order_id), 'err', line.items.length > line.quantity ? 'Remove teeth first: more are recorded than the bill allows'
                    : 'Already ' + line.quantity + ' of ' + line.quantity + ': remove one first, or raise the quantity on the act line above');
                return;
            }
            var it = { tooth: null, quadrant: null, arch: null, surface: null }; it[unit] = v;
            items = line.items.concat([it]);
        }
        saveSet(line, items.map(function (i) { var o = {}; o[unit] = i[unit]; if (i.surface) o.surface = i.surface; return o; }));
    }
    function toggleSurface(line, tooth, code) {
        if (!S.canWrite || !line.live || line.__busy) return;
        var items = line.items.map(function (i) {
            var o = { tooth: i.tooth, surface: i.surface || '' };
            if (i.tooth === tooth) o.surface = o.surface.indexOf(code) !== -1 ? o.surface.replace(code, '') : o.surface + code;
            if (!o.surface) delete o.surface;
            return o;
        });
        saveSet(line, items);
    }
    function saveNote(input) {
        var id = Number(input.dataset.note), line = lineById(id), st = input.parentNode.querySelector('.hz-dn-state');
        if (!line || String(line.note || '') === input.value.trim()) return;
        setState(st, 'saving', 'Saving…');
        call(API + 'teeth.php?action=note', assign({ order_id: id, note: input.value }, KEY))
            .then(function (d) { line.note = d.note; input.value = d.note || ''; setState(st, 'saved', 'Saved'); refreshOverview(); })
            .catch(function (e) { setState(st, 'err', 'NOT saved: ' + e.message, function () { saveNote(input); }); });
    }
    function bindTeeth() {
        var body = document.getElementById('dnTeethBody'); if (!body) return;
        body.addEventListener('click', function (e) {
            var m = e.target.closest('[data-more]');
            if (m) { showAll[Number(m.dataset.more)] = true; renderTeeth(); return; }
            var lineEl = e.target.closest('.hz-dn-line'); if (!lineEl) return;
            var line = lineById(Number(lineEl.dataset.order)); if (!line) return;
            var s = e.target.closest('[data-surf]');
            if (s) { toggleSurface(line, Number(s.dataset.tooth), s.dataset.surf); return; }
            var b = e.target.closest('[data-unit]');
            if (b) toggle(line, b.dataset.unit, Number(b.dataset.v));
        });
        body.addEventListener('change', function (e) { var n = e.target.closest('[data-note]'); if (n) saveNote(n); });
    }
    var teethSeq = 0;
    function loadTeeth() {
        var mine = ++teethSeq;
        return call(API + 'teeth.php?' + qs(KEY)).then(function (d) {
            if (mine !== teethSeq) return;
            S.lines = d.lines || []; S.canWrite = d.can_write !== false; S.loaded.teeth = true; S.err.teeth = null;
            renderTeeth(); refreshOverview();
        }).catch(function (e) { if (mine !== teethSeq) return; S.err.teeth = e.message; S.loaded.teeth = false; renderTeeth(); });
    }

    /* ---------------- overview / invoice / todo hooks ---------------- */
    function refreshOverview() {
        /* the Overview re-renders on 'change' inside the modal body; nudge it after a save */
        var c = document.getElementById('nav-tabContent'); if (c) c.dispatchEvent(new Event('change', { bubbles: true }));
    }
    function invoiceNote(o) {
        if (!o || o.type !== 'soins') return '';
        var line = lineById(Number(o.order_id));
        if (!line || !line.items.length) return '';
        return '<small class="hz-dn-inv">' + (line.unit === 'tooth' ? 'Teeth' : line.unit === 'quadrant' ? 'Quadrants' : 'Arch') + ': ' + esc(R.label(line.items)) + '</small>';
    }
    function overviewRows(dl, none) {
        var dot = ' <i class="hz-ov-dot">·</i> ';
        var acts = !S.loaded.teeth ? none(S.err.teeth ? 'could not be loaded' : 'loading…')
            : (S.lines.filter(function (l) { return l.live; }).length
                ? S.lines.filter(function (l) { return l.live; }).map(function (l) {
                    return '<b>' + esc(l.act) + '</b> ×' + l.quantity + ': ' + (l.items.length ? esc(R.label(l.items)) : '<span class="hz-ov-none">no tooth chosen</span>');
                }).join(dot)
                : none('no dental act'));
        var px = S.presumptive.length ? S.presumptive.map(function (p) { return esc(p.name || ('#' + p.diag_id)); }).join(dot) : none('none');
        var r = rdvText();
        return dl('Dental acts', acts) +
               dl('Presumptive', px) +
               dl('Next RDV', r ? '<b>' + esc(r[0]) + '</b> <span class="hz-ov-note">' + r[1] + '</span>' : none(S.loaded.visit ? 'not set' : '–'));
    }
    function todo(list) {
        if (S.loaded.visit && S.returnVisit && !(S.visit && S.visit.conclusion_of_exam)) list.push(['Conclusion of the examination (return visit)', 'nav-dn-follow-tab']);
        if (S.loaded.teeth) S.lines.forEach(function (l) {
            if (!l.live) return;
            if (l.items.length > l.quantity) list.push(['More teeth than the bill allows: ' + l.act, 'nav-treat-tab']);
            else if (l.items.length < l.quantity) list.push(['Teeth not chosen: ' + l.act + ' (' + l.items.length + ' of ' + l.quantity + ')', 'nav-treat-tab']);
        });
    }

    /* ---------------- Dental Records: internal sidebar inside Screening (tab 4) ----------------
       Sections reuse the existing cards. Nodes are moved, never cloned, so values, listeners and
       the save/load bindings survive a switch. The host HIV screening radios move with the detail
       because that detail is shown only when the screening answer is Positif. */
    function mountRecords() {
        var imci = document.getElementById('nav-imci');
        if (!imci) return;
        imci.classList.add('hz-dn-imci');

        var keep = document.createElement('div');
        keep.className = 'hz-dn-keep';
        keep.id = 'dnScreenKeep';
        ['v-GroupName0Div', 'v-GroupNameOutcomeDiv'].forEach(function (id) {
            var n = document.getElementById(id);
            if (!n) return;
            n.hidden = false;
            n.classList.remove('hz-scr-retired');
            n.classList.add('show', 'active');
            keep.appendChild(n);
        });

        var screen = document.createElement('div');
        screen.id = 'dnScreen';
        screen.className = 'hz-dn-sec';
        /* 18 Dec 2026: the screening step holds, one under the other: fever in the last 48 h, the HIV screening,
           then the outcome with this visit's referrals (no separate strip above the stepper) */
        var fever = keep.querySelector('#v-GroupName0Div'), outcome = keep.querySelector('#v-GroupNameOutcomeDiv');   // moved into keep just above
        if (fever) { fever.classList.add('hz-dn-scrpart'); screen.appendChild(fever); }
        var hivPane = document.getElementById('v-GroupName2Div');
        if (hivPane) {
            hivPane.hidden = false;
            hivPane.classList.remove('hz-scr-retired', 'tab-pane', 'fade');
            hivPane.classList.add('show', 'hz-dn-scrpart');
            screen.appendChild(hivPane);
        }
        if (outcome) { outcome.classList.add('hz-dn-scrpart'); screen.appendChild(outcome); }
        var hiv = document.getElementById('dnHiv');
        if (hiv) {
            var host = hivPane && hivPane.querySelector('.questions');
            if (host) host.appendChild(hiv); else screen.appendChild(hiv);
        }

        /* 18 Dec 2026: a clearer Dental Records: numbered steps with a short hint and a "recorded" tick, a progress
           line, Previous / Next under each section, and fever + outcome together in one compact "Visit" strip. */
        var secs = [
            ['screen', 'Screening', screen, 'Fever, HIV, outcome'],   // 18 Dec 2026: first step
            ['history', 'History', document.getElementById('dnHistory'), 'Illness, medicines, allergy'],
            ['oral', 'Oral Examination', document.getElementById('dnOral'), 'Normal / abnormal + note'],
            ['px', 'Presumptive Diagnosis', document.getElementById('dnPresumptive'), 'What you suspect'],
            ['follow', 'Dental Follow-up', document.getElementById('dnFollow'), 'Conclusion and next RDV']
        ];
        var side = document.createElement('nav');
        side.className = 'hz-dn-side';
        side.id = 'dnSide';
        side.setAttribute('role', 'tablist');
        side.setAttribute('aria-label', 'Dental records');
        var sideHead = document.createElement('div');
        sideHead.className = 'hz-dn-sidehead';
        sideHead.innerHTML = '<b>Dental records</b><span id="dnProg">0 of ' + secs.length + ' recorded</span><i class="hz-dn-bar"><i id="dnProgBar"></i></i>';
        side.appendChild(sideHead);
        var panel = document.createElement('div');
        panel.className = 'hz-dn-panel';
        panel.id = 'dnPanel';
        var pager = document.createElement('div');
        pager.className = 'hz-dn-pager';
        pager.innerHTML = '<button type="button" class="hz-dn-pg" data-pg="-1">&larr; <span></span></button><span class="hz-dn-pgn"></span><button type="button" class="hz-dn-pg is-next" data-pg="1"><span></span> &rarr;</button>';
        var current = secs[0][0];

        function idx(key) { for (var i = 0; i < secs.length; i++) if (secs[i][0] === key) return i; return 0; }
        function show(key) {
            current = key;
            secs.forEach(function (s) {
                if (!s[2]) return;
                s[2].hidden = s[0] !== key;
            });
            side.querySelectorAll('[data-dn-go]').forEach(function (b) {
                var on = b.getAttribute('data-dn-go') === key;
                b.classList.toggle('is-on', on);
                b.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            var i = idx(key), prev = secs[i - 1], next = secs[i + 1], pb = pager.querySelectorAll('.hz-dn-pg');
            pb[0].hidden = !prev; if (prev) pb[0].querySelector('span').textContent = prev[1];
            pb[1].hidden = !next; if (next) pb[1].querySelector('span').textContent = next[1];
            pager.querySelector('.hz-dn-pgn').textContent = 'Step ' + (i + 1) + ' of ' + secs.length;
        }
        pager.addEventListener('click', function (e) {
            var b = e.target.closest('[data-pg]'); if (!b) return;
            var s = secs[idx(current) + Number(b.getAttribute('data-pg'))];
            if (s) { show(s[0]); panel.scrollIntoView({ block: 'nearest' }); }
        });
        secs.forEach(function (s, i) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'hz-dn-secbtn';
            b.id = s[0] === 'follow' ? 'nav-dn-follow-tab' : ('dn-sec-' + s[0]);
            b.setAttribute('data-dn-go', s[0]);
            b.setAttribute('role', 'tab');
            b.innerHTML = '<span class="hz-dn-num">' + (i + 1) + '</span><span class="hz-dn-sectxt"><b>' + esc(s[1]) + '</b><small>' + esc(s[3]) + '</small></span><span class="hz-dn-tick" aria-hidden="true">&#10003;</span>';
            b.addEventListener('click', function () {
                var tab = document.getElementById('nav-imci-tab');
                if (tab && !tab.classList.contains('active')) tab.click();
                show(s[0]);
            });
            side.appendChild(b);
            if (s[2]) {
                s[2].classList.add('hz-dn-sec');
                s[2].setAttribute('data-dn-sec', s[0]);
                panel.appendChild(s[2]);
            }
        });
        panel.appendChild(pager);

        /* a section counts as recorded when one of its fields has a value (or a presumptive diagnosis is listed) */
        progress = function () {
            var done = 0;
            secs.forEach(function (s) {
                var has = false;
                if (s[0] === 'px') has = !!(S.presumptive && S.presumptive.length);
                else if (s[2]) s[2].querySelectorAll('input, textarea, select').forEach(function (el) {
                    if (el.type === 'radio' || el.type === 'checkbox') { if (el.checked) has = true; }
                    else if (el.type !== 'search' && String(el.value || '').trim() !== '') has = true;
                });
                var b = side.querySelector('[data-dn-go="' + s[0] + '"]');
                if (b) b.classList.toggle('is-done', has);
                if (has) done++;
            });
            var p = document.getElementById('dnProg'), bar = document.getElementById('dnProgBar');
            if (p) p.textContent = done + ' of ' + secs.length + ' recorded';
            if (bar) bar.style.width = Math.round(done / secs.length * 100) + '%';
        };
        panel.addEventListener('change', function () { setTimeout(progress, 0); });

        var layout = document.createElement('div');
        layout.className = 'hz-dn-records';
        layout.id = 'dnRecords';
        layout.appendChild(side);
        layout.appendChild(panel);
        imci.insertBefore(layout, imci.firstChild);

        var stepper = imci.querySelector('.hz-stepper-wrap');
        var pills = document.getElementById('v-pills-tabContent');
        var foot = imci.querySelector('.hz-imci-foot');
        if (stepper) stepper.hidden = true;
        if (foot) foot.hidden = true;
        if (pills) pills.hidden = true;
        show(secs[0][0]);
        progress();
    }
    function moveInto(id, target, where) {
        var n = document.getElementById(id), t = typeof target === 'string' ? document.getElementById(target) : target;
        if (!n || !t) return;
        if (where === 'first') t.insertBefore(n, t.firstChild); else t.appendChild(n);
    }
    function extend(x) {
        var src = document.getElementById('hzDentalSrc');
        if (!src) throw new Error('dental-modal.js: opd/sections/dental.php is not on the page');
        mountRecords();
        moveInto('dnAction', 'nav-diag');
        moveInto('dnEducation', 'nav-treat');
        moveInto('dnTeeth', 'nav-act-med');
        src.remove();

        bindFields(document.getElementById('nav-tabContent') || document);
        bindPx(); bindTeeth();
        /* the host HIV radios are set by a jQuery .prop() on load (no event): listen and re-check a few times */
        document.querySelectorAll('input[name="hiv_selection"]').forEach(function (r) { r.addEventListener('click', function () { setTimeout(hivUi, 0); }); });
        var k = 0, iv = setInterval(function () { hivUi(); if (++k > 12) clearInterval(iv); }, 700);
        /* the host re-renders the act list after add / delete / quantity change: re-read the dental lines */
        var data = document.getElementById('act-medical-data'), t;
        if (data) new MutationObserver(function () { clearTimeout(t); t = setTimeout(loadTeeth, 400); }).observe(data, { childList: true });
        var actsTab = document.querySelector('.hz-tx-tab[data-tx="act"]'); if (actsTab) actsTab.addEventListener('click', loadTeeth);

        if (!HZ.clientId) return;   // no patient on the page: nothing to load
        loadVisit(); loadHistory(); loadTeeth();
    }

    window.HZ_DENTAL_UI = {
        extend: extend, todo: todo, invoiceNote: invoiceNote, overviewRows: overviewRows,
        stepIcons: {
            'History':        '<path d="M12 7v5l3 2"/><path d="M3.5 12a8.5 8.5 0 1 0 2.5-6"/><path d="M3 4v4h4"/>',
            'Oral exam':      '<path d="M7 4c-2 0-3.5 1.6-3.5 4 0 3 1.2 5 2 8 .5 2 1 4 2.3 4 1.5 0 1.4-3.3 2.2-5 .4-.8 1.6-.8 2 0 .8 1.7.7 5 2.2 5 1.3 0 1.8-2 2.3-4 .8-3 2-5 2-8 0-2.4-1.5-4-3.5-4-1.8 0-2.8 1-5 1S8.8 4 7 4z"/>',
            'Presumptive dx': '<path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6V14"/><path d="M12 17.5v.01"/><rect x="3.5" y="3.5" width="17" height="17" rx="3"/>',
            'Follow-up':      '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/><path d="M9 15l2 2 4-4"/>'
        }
    };
})();
