/* =============================================================================
   care/js/reports.js — the Reports page (daily register · HMIS · counts by diagnosis) for PCIME and
   the OPD adult queues. Moved out of reports.php on 7 Oct 2026 (code quality pass, phase 2); the
   code is the page's inline script unchanged. The page passes window.HZ_RP:
     { user: <name printed on exports>, profile: <$hz_rp — service, adult flag, wording, scope, file stem>,
       tab: <'daily' | 'hmis' | 'diag' — the tab to open> }
   and `base_url`. Reads api/report_register.php, api/report_hmis.php, api/report_hmis_opd.php,
   api/report_diag.php and the host ../app/api/. Writes nothing.
   ========================================================================== */
(function () {
    'use strict';
    var API_HOST = '../app/api/';
    var API_MOD  = 'api/';
    var HZ_USER  = window.HZ_RP.user;
    var RP = window.HZ_RP.profile;   // the service profile; see reports.php
    var $ = function (id) { return document.getElementById(id); };
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]; }); }
    function n(v) { return (v === null || v === undefined || v === '') ? '<span class="hz-wl-none">–</span>' : esc(v); }
    function num(v) { return (typeof v === 'number') ? '<span class="hz-rp-n">' + v + '</span>' : '<span class="hz-wl-none">–</span>'; }
    function fmtD(iso) { if (!iso || !/^\d{4}-\d{2}-\d{2}/.test(iso)) return iso || ''; return iso.slice(8, 10) + '/' + iso.slice(5, 7) + '/' + iso.slice(0, 4); }
    function localISO(d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
    /* Same rule as the worklist's ageLabel(): days while the IMCI bands are
       counted in days, then months, then years. It previously showed weeks
       between 14 and 60 days, so the same child read "45 days" on the
       worklist and "6 w" here. */
    function ageLbl(days) {
        if (days === null || days === undefined || days < 0) return null;
        if (days < 60) return days + ' d';
        if (days < 730) return Math.floor(days / 30.4375) + ' mo';
        return Math.floor(days / 365.25) + ' y';
    }
    /* Day boundaries must match api/hz_clinical.php (hz_group) and
       js/care-modal.js (hzBandForDays). They disagreed by one day at each
       edge before: a 60-day-old was red here and white on the worklist. */
    function bandOf(days) {
        if (days === null || days === undefined) return null;
        if (days <= 7)    return 'yellow';
        if (days <= 59)   return 'red';
        if (days <= 1824) return 'white';
        return 'adult';
    }
    function dot(b) { return b ? '<span class="hz-wl-dot is-' + b + '" title="' + b + '"></span>' : ''; }
    function norm(t) { return String(t == null ? '' : t).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); }
    function terms(q) { return norm(q).split(/\s+/).filter(Boolean); }
    function hit(hay, ts) { for (var i = 0; i < ts.length; i++) if (hay.indexOf(ts[i]) < 0) return false; return true; }
    function wireFind(inputId, onChange) {
        var input = $(inputId), wrap = $(inputId + 'Wrap'), clear = $(inputId + 'Clear');
        input.addEventListener('input', function () {
            var on = this.value.trim() !== '';
            wrap.classList.toggle('is-live', on); clear.hidden = !on;
            onChange(this.value);
        });
        input.addEventListener('keydown', function (e) { if (e.key === 'Escape') { this.value = ''; this.dispatchEvent(new Event('input')); this.blur(); } });
        clear.addEventListener('click', function () { input.value = ''; input.dispatchEvent(new Event('input')); input.focus(); });
    }
    function clamp(txt) { return txt ? '<span class="hz-rp-clamp" title="' + esc(txt) + '">' + esc(txt) + '</span>' : '<span class="hz-wl-none">–</span>'; }
    function clampHtml(html, plain) { return html ? '<span class="hz-rp-clamp" title="' + esc(plain) + '">' + html + '</span>' : '<span class="hz-wl-none">–</span>'; }
    function today() { return localISO(new Date()); }
    var STATE_ICO = { idle: 'fa-sliders-h', empty: 'fa-folder-open', err: 'fa-exclamation-circle', busy: 'fa-circle-notch fa-spin' };
    function state(el, kind, title, hint) {
        el.innerHTML = '<div class="hz-rp-state is-' + kind + '"><i class="fas ' + (STATE_ICO[kind] || STATE_ICO.empty) + '"></i>'
            + '<b>' + esc(title) + '</b>' + (hint ? '<span>' + esc(hint) + '</span>' : '') + '</div>';
    }
    function msg(el, text, err) { state(el, err ? 'err' : 'empty', text); }
    function loading(el, text) { state(el, 'busy', (text || 'Loading') + '…'); }
    function busy(btn, on) {
        if (on) { if (!btn.dataset.h) btn.dataset.h = btn.innerHTML; btn.disabled = true; btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Running…'; }
        else if (btn.dataset.h) { btn.innerHTML = btn.dataset.h; btn.disabled = false; delete btn.dataset.h; }
    }
    function fmtN(v) { return (v === null || v === undefined) ? '–' : String(v).replace(/\B(?=(\d{3})+(?!\d))/g, '\u202f'); }
    function kpi(label, value, cls) { return '<div class="hz-rp-kpi' + (cls ? ' ' + cls : '') + '"><b>' + fmtN(value) + '</b><span>' + esc(label) + '</span></div>'; }
    function kpiHero(label, value, sub) { return '<div class="hz-rp-kpi is-hero"><b>' + fmtN(value) + '</b><span>' + esc(label) + (sub ? ' <i>' + esc(sub) + '</i>' : '') + '</span></div>'; }
    function kpiDot(label, value, band) { return '<div class="hz-rp-kpi"><b>' + fmtN(value) + '</b><span><span class="hz-wl-dot is-' + band + '"></span>' + esc(label) + '</span></div>'; }
    function stat(label, value, o) {
        o = o || {};
        var cls = 'hz-rp-st' + (value ? (o.tone ? ' is-' + o.tone : '') : ' is-zero');
        return '<span class="' + cls + '"><b>' + fmtN(value) + '</b><span>'
             + (o.dot ? '<span class="hz-wl-dot is-' + o.dot + '"></span>' : '') + esc(label) + '</span></span>';
    }
    function note(text) { return '<span class="hz-rp-grp-none">' + esc(text) + '</span>'; }
    function group(label, inner) {
        return '<div class="hz-rp-grp"><span class="hz-rp-grp-l">' + esc(label) + '</span><div class="hz-rp-grp-r">' + inner + '</div></div>';
    }
    function getJSON(url) {
        return fetch(url, { credentials: 'same-origin' }).then(function (r) {
            if (r.status === 401) { location.href = '../login.php'; throw new Error('Session ended'); }
            return r.text().then(function (t) {
                var j; try { j = JSON.parse(t); } catch (e) { throw new Error('The server answered with something that is not a report (HTTP ' + r.status + ')'); }
                if (!r.ok && !(j && (j.success || j.status === 'success'))) throw new Error((j && (j.message || j.error)) || ('HTTP ' + r.status));
                return j;
            });
        });
    }
    function csvDownload(name, rows) {
        var out = rows.map(function (r) { return r.map(function (c) { c = (c === null || c === undefined) ? '' : String(c); return /[",\n;]/.test(c) ? '"' + c.replace(/"/g, '""') + '"' : c; }).join(','); }).join('\r\n');
        var a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob(['﻿' + out], { type: 'text/csv;charset=utf-8' }));
        a.download = name; document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
    }

    // tabs
    var current = window.HZ_RP.tab;
    var exports = { daily: null, hmis: null, diag: null, dental: null, mental: null, eye: null };
    function showTab(t) {
        current = t;
        document.querySelectorAll('#hzRpTabs button').forEach(function (b) { b.classList.toggle('is-on', b.dataset.t === t); b.setAttribute('aria-selected', b.dataset.t === t ? 'true' : 'false'); });
        document.querySelectorAll('.hz-rp-panel').forEach(function (p) { p.hidden = p.dataset.p !== t; });
        $('hzRpSub').textContent = RP.sub[t];
        try { history.replaceState(null, '', 'reports.php?service=' + RP.service + '&tab=' + t); } catch (e) {}
        refreshExport();
    }
    function refreshExport() {
        var has = !!exports[current];
        $('hzRpCsv').disabled = !has; $('hzRpPrint').disabled = !has;
    }
    $('hzRpTabs').addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) showTab(b.dataset.t); });
    $('hzRpTabs').addEventListener('keydown', function (e) {
        if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
        var all = [].slice.call(this.querySelectorAll('button'));
        var i = all.indexOf(document.activeElement); if (i < 0) return;
        var nx = all[(i + (e.key === 'ArrowRight' ? 1 : all.length - 1)) % all.length];
        nx.focus(); showTab(nx.dataset.t); e.preventDefault();
    });
    $('hzRpCsv').addEventListener('click', function () { var x = exports[current]; if (x) csvDownload(x.file, x.rows); });
    $('hzRpPrint').addEventListener('click', function () {
        var x = exports[current]; if (!x) return;
        $('hzRpPhTitle').textContent = x.title;
        $('hzRpPhMeta').textContent = x.meta + ' · printed ' + fmtD(today()) + (HZ_USER ? ' by ' + HZ_USER : '');
        window.print();
    });

    // ---------- Daily register ----------
    var dBand = 'all';
    var OUT = { A: 'Home', H: 'Admitted', R: 'Referred', C: 'Counter-referred', D: 'Died' };
    $('hzDBand').addEventListener('click', function (e) {
        var b = e.target.closest('button'); if (!b || b.classList.contains('is-on')) return;
        dBand = b.dataset.b; this.querySelectorAll('button').forEach(function (x) { x.classList.toggle('is-on', x === b); });
        if (RP.adult) { if (dRows.length) paintDailyAdult(); } else if (exports.daily) runDaily();
    });
    document.querySelector('[data-p="daily"] .hz-rp-quick').addEventListener('click', function (e) {
        var b = e.target.closest('button'); if (!b) return;
        var d = new Date(), from = new Date();
        if (b.dataset.q === 'week') { var dow = (d.getDay() + 6) % 7; from.setDate(d.getDate() - dow); }
        if (b.dataset.q === 'month') from.setDate(1);
        $('hzDFrom').value = localISO(from); $('hzDTo').value = localISO(d);
        runDaily();
    });
    $('hzDRun').addEventListener('click', runDaily);
    function runDaily() {
        if (RP.adult) return runDailyAdult();
        var from = $('hzDFrom').value, to = $('hzDTo').value;
        if (!from || !to) return msg($('hzDBody'), 'Choose both dates.', true);
        if (from > to) return msg($('hzDBody'), 'The start date is after the end date.', true);
        var bands = dBand === 'all' ? ['white', 'red', 'yellow'] : [dBand];
        loading($('hzDBody'), 'Reading the register'); $('hzDKpis').innerHTML = ''; exports.daily = null; refreshExport();
        $('hzDCaption').textContent = 'Running…'; busy($('hzDRun'), true); $('hzDFindWrap').hidden = true; $('hzDReg').hidden = true;
        if (!dKeepFind) { var fi = $('hzDFind'); if (fi.value) { fi.value = ''; fi.dispatchEvent(new Event('input')); } }
        Promise.all(bands.map(function (b) {
            return getJSON(API_HOST + 'reports/clientpcmi_report_api.php?color=' + b + '&date_from=' + from + '&date_to=' + to)
                .then(function (j) { if (!j.success) throw new Error(j.message || 'Report failed'); return j.data.map(function (r) { r.band = b; return r; }); });
        })).then(function (parts) {
            var rows = [].concat.apply([], parts);
            rows.sort(function (a, b) { return a.date < b.date ? -1 : a.date > b.date ? 1 : a.client_id - b.client_id; });
            renderDaily(rows, from, to);
        }).catch(function (e) { state($('hzDBody'), 'err', 'Could not load the register', e.message); $('hzDCaption').textContent = 'Failed'; })
          .then(function () { busy($('hzDRun'), false); });
    }
    var dRows = [], dFrom = '', dTo = '', dKeepFind = false, dRegTimer = null, dRegSeq = 0;
    function dailyHay(r) {
        if (r._h) return r._h;
        r._h = norm([r.beneficiary, '#' + r.client_id, r.client_id, r.band, r.sex, r.age_label,
            r.village, r.cell, r.sector, r.district, r.insurance,
            r.case_type.join(' '), r.fever_status === 'YES' ? 'fever fievre' : '',
            r.temperature.join(' '), r.muac.join(' '), r.complaints.join(' '), r.diagnosis.join(' '),
            r.medicines.map(function (m) { return m.description; }).join(' '),
            r.exams.map(function (x) { return x.exam + ' ' + x.result; }).join(' '),
            r.outcomes.map(function (o) { return OUT[o] || o; }).join(' '),
            r.consultants.join(' '), r.date, fmtD(r.date)].join(' '));
        return r._h;
    }
    function jumpTo(from, to, keepQuery) {
        $('hzDFrom').value = from; $('hzDTo').value = to;
        if (dBand !== 'all') {
            dBand = 'all';
            $('hzDBand').querySelectorAll('button').forEach(function (x) { x.classList.toggle('is-on', x.dataset.b === 'all'); });
        }
        dKeepFind = keepQuery !== '';
        runDaily();
        if (dKeepFind) { $('hzDFind').value = keepQuery; }
    }
    $('hzDReg').addEventListener('click', function (e) {
        var b = e.target.closest('button[data-from]'); if (!b) return;
        jumpTo(b.dataset.from, b.dataset.to, $('hzDFind').value.trim());
    });
    function renderRegisterHits(rows, q) {
        var box = $('hzDReg');
        if (!rows.length) { box.hidden = true; box.innerHTML = ''; return; }
        var h = '<div class="hz-rp-reg-h"><b>Not in this period</b>'
              + '<span>' + rows.length + ' patient' + (rows.length === 1 ? '' : 's') + ' in the register match \u201c' + esc(q) + '\u201d</span></div>'
              + '<ul class="hz-rp-reg-l">';
        rows.forEach(function (p) {
            var meta = p.last_visit
                ? 'Last ' + RP.label + ' visit ' + fmtD(p.last_visit) + ' · ' + p.visits + ' visit' + (p.visits === 1 ? '' : 's')
                : 'No ' + RP.label + ' visit on record';
            var act = '';
            if (p.last_visit) {
                act = '<button type="button" class="hz-btn hz-btn-sm hz-btn-primary" data-from="' + esc(p.last_visit) + '" data-to="' + esc(p.last_visit) + '">Open ' + esc(fmtD(p.last_visit)) + '</button>';
                if (p.visits > 1 && p.first_visit && p.first_visit !== p.last_visit) {
                    act += '<button type="button" class="hz-btn hz-btn-sm" data-from="' + esc(p.first_visit) + '" data-to="' + esc(p.last_visit) + '">All ' + p.visits + ' visits</button>';
                }
            }
            h += '<li><span class="hz-rp-reg-p">' + (RP.adult ? '' : dot(p.group ? p.group.toLowerCase() : '')) + ' <b>' + esc(p.name) + '</b>'
               + ' <small class="hz-muted">#' + p.client_id + (p.upid ? ' · ' + esc(p.upid) : '') + '</small>'
               + (p.in_queue ? ' <span class="hz-badge hz-badge-info">on today\u2019s list</span>' : '')
               + '<span class="hz-rp-reg-m">' + esc((p.sex || '') + (p.sex && p.age_days !== null ? ' · ' : '') + (ageLbl(p.age_days) || '')) + (p.sex || p.age_days !== null ? ' · ' : '') + esc(meta) + '</span>'
               + '</span><span class="hz-rp-reg-a">' + act + '</span></li>';
        });
        box.innerHTML = h + '</ul>';
        box.hidden = false;
    }
    function lookupRegister(q, seenIds) {
        clearTimeout(dRegTimer);
        if (q.length < 2) { $('hzDReg').hidden = true; return; }
        var seq = ++dRegSeq;
        dRegTimer = setTimeout(function () {
            getJSON(API_MOD + 'patient_search.php?q=' + encodeURIComponent(q) + '&service=' + RP.service + '&date=' + encodeURIComponent(dTo || today()) + '&limit=8')
                .then(function (j) {
                    if (seq !== dRegSeq) return;
                    if (j.short) { $('hzDReg').hidden = true; return; }
                    renderRegisterHits((j.rows || []).filter(function (p) { return !seenIds[p.client_id]; }), q);
                })
                .catch(function () {
                    /* say it failed rather than hiding the box: a silent hide
                       reads as "no such child in the register", which is a
                       different and much more misleading statement */
                    if (seq !== dRegSeq) return;
                    var box = $('hzDReg');
                    box.hidden = false;
                    box.innerHTML = '<div class="hz-rp-reg"><div class="hz-wl-msg is-err">' +
                        'Could not reach the register, so nothing beyond this list was searched.</div></div>';
                });
        }, 220);
    }
    function paintDaily() {
        if (RP.adult) return paintDailyAdult();
        var q = $('hzDFind').value.trim(), ts = terms(q);
        var shown = ts.length ? dRows.filter(function (r) { return hit(dailyHay(r), ts); }) : dRows;
        var period = dFrom === dTo ? fmtD(dFrom) : fmtD(dFrom) + ' to ' + fmtD(dTo);
        $('hzDCaption').innerHTML = ts.length ? 'showing <b>' + shown.length + '</b> of ' + dRows.length : '';
        var inPeriod = {};
        dRows.forEach(function (r) { inPeriod[r.client_id] = 1; });
        lookupRegister(q, inPeriod);
        if (!shown.length) {
            state($('hzDBody'), 'empty', 'No visit matches \u201c' + q + '\u201d',
                  'Nothing in this period matches. If the child was seen on another date, look below.');
            exports.daily = null; refreshExport(); return;
        }
        /* dailyTable() walks per-row arrays that the API always sends but a
           future field rename would not. Failing here silently would leave the
           previous table on screen under a caption describing the new filter --
           the user would read stale rows as current. */
        try {
            $('hzDBody').innerHTML = dailyTable(shown);
            buildDailyCsv(shown, q, period);
        } catch (e) {
            state($('hzDBody'), 'err', 'This list could not be drawn',
                  'The data came back in a shape this page does not understand, so no rows are shown. Do not read the previous list as current.');
            exports.daily = null; refreshExport();
        }
    }
    function renderDaily(rows, from, to) {
        var c = { white: 0, red: 0, yellow: 0, nc: 0, ac: 0, fever: 0, ref: 0, adm: 0, died: 0, kids: {} };
        rows.forEach(function (r) {
            c[r.band]++; c.kids[r.client_id] = 1;
            if (r.case_type.indexOf('NC') >= 0) c.nc++; if (r.case_type.indexOf('AC') >= 0) c.ac++;
            if (r.fever_status === 'YES') c.fever++;
            if (r.outcomes.indexOf('R') >= 0) c.ref++; if (r.outcomes.indexOf('H') >= 0) c.adm++; if (r.outcomes.indexOf('D') >= 0) c.died++;
        });
        var kids = Object.keys(c.kids).length;
        var anyTemp = rows.filter(function (r) { return r.fever_status !== 'NO TEMPERATURE'; }).length;
        var anyOut  = rows.filter(function (r) { return r.outcomes.length; }).length;
        var casePart  = (c.nc + c.ac) ? stat('New', c.nc) + stat('Old', c.ac) : note('Case type not ticked');
        var feverPart = anyTemp ? stat('With fever', c.fever, { tone: c.fever ? 'warn' : '' }) : note('No temperature taken');
        var outPart   = anyOut ? stat('Referred', c.ref, { tone: c.ref ? 'danger' : '' }) + stat('Admitted', c.adm)
                                 + (c.died ? stat('Died', c.died, { tone: 'danger' }) : '')
                               : note('Outcome not recorded');
        $('hzDKpis').innerHTML = kpiHero('Visits', rows.length, kids === rows.length ? '' : kids + ' children')
            + (dBand === 'all' ? group('Age band', stat('White', c.white, { dot: 'white' }) + stat('Red', c.red, { dot: 'red' }) + stat('Yellow', c.yellow, { dot: 'yellow' })) : '')
            + group('Assessment', casePart + feverPart)
            + group('Outcome', outPart);
        var period = from === to ? fmtD(from) : fmtD(from) + ' to ' + fmtD(to);
        $('hzDFindWrap').hidden = !rows.length && !$('hzDFind').value.trim();
        if (!rows.length) {
            dRows = []; dFrom = from; dTo = to;
            $('hzDCaption').innerHTML = '<b>0</b> visits · ' + esc(period);
            if (dKeepFind) { dKeepFind = false; $('hzDFind').dispatchEvent(new Event('input')); return; }
            state($('hzDBody'), 'empty', 'No visits in this period', 'Nothing was recorded in the PCIME queue between these dates. Try a wider period or another age band.');
            return;
        }
        /* The API always sends these as arrays, but the table, the KPI counts
           and the CSV all call .join/.indexOf on them without checking. Normalise
           once here so a single malformed row cannot take down the whole render.
           An absent list stays empty -- it is never filled with a placeholder. */
        var LISTS = ['case_type', 'outcomes', 'temperature', 'muac', 'complaints',
                     'diagnosis', 'medicines', 'exams', 'acts', 'consultants'];
        rows.forEach(function (r, i) {
            r._n = i + 1;
            LISTS.forEach(function (k) { if (!Array.isArray(r[k])) r[k] = []; });
        });
        dRows = rows; dFrom = from; dTo = to;
        if (dKeepFind) { dKeepFind = false; $('hzDFind').dispatchEvent(new Event('input')); } else { paintDaily(); }
    }
    function dailyTable(rows) {
        var h = '<table class="hz-rp-t hz-rp-t-reg"><thead><tr><th>#</th><th>Date</th><th>Child</th><th>Sex / age</th><th>Residence</th><th>Insurance</th><th>Case</th><th>T° / MUAC</th><th>Complaints</th><th>Diagnosis</th><th>Medicines</th><th>Exams</th><th>Outcome</th><th>Seen by</th></tr></thead><tbody>';
        rows.forEach(function (r, i) {
            var res = [r.village, r.cell, r.sector].filter(Boolean).join(', ');
            var meds = r.medicines.map(function (m) { return esc(m.description) + (m.quantity ? ' <small>×' + esc(m.quantity) + '</small>' : ''); }).join('<br>');
            var ex = r.exams.map(function (x) { return esc(x.exam) + (x.result ? ' <small>' + esc(x.result) + '</small>' : ''); }).join('<br>');
            var tm = (r.temperature.length ? r.temperature.join('/') + '°' : '') + (r.muac.length ? (r.temperature.length ? ' · ' : '') + r.muac.join('/') + ' cm' : '');
            var oc = r.outcomes.map(function (o) { return '<span class="hz-rp-oc is-' + o + '" title="' + esc(OUT[o] || o) + '">' + esc(OUT[o] || o) + '</span>'; }).join(' ');
            h += '<tr><td class="hz-rp-n">' + (r._n || i + 1) + '</td><td class="hz-rp-nowrap">' + esc(fmtD(r.date)) + '</td>'
               + '<td>' + dot(r.band) + ' <span class="hz-rp-kid">' + esc(r.beneficiary || ('Patient #' + r.client_id)) + '</span><span class="hz-rp-kid-id">#' + r.client_id + '</span></td>'
               + '<td class="hz-rp-nowrap">' + n(r.sex) + (r.age_label ? ' · ' + esc(r.age_label) : '') + '</td>'
               + '<td>' + (res ? '<span class="hz-rp-one" title="' + esc(res) + '">' + esc(res) + '</span>' : n('')) + '</td><td>' + n(r.insurance) + '</td>'
               + '<td class="hz-rp-nowrap">' + (r.case_type.length ? esc(r.case_type.join('/')) + ' ' : (r.fever_status === 'YES' ? '' : '<span class="hz-wl-none">–</span>')) + (r.fever_status === 'YES' ? '<span class="hz-badge hz-badge-warning">fever</span>' : '') + '</td>'
               + '<td class="hz-rp-nowrap">' + n(tm) + '</td>'
               + '<td>' + clamp(r.complaints.join(', ')) + '</td><td>' + clamp(r.diagnosis.join('; ')) + '</td>'
               + '<td>' + clampHtml(meds, r.medicines.map(function (m) { return m.description; }).join('; ')) + '</td>'
               + '<td>' + clampHtml(ex, r.exams.map(function (x) { return x.exam; }).join('; ')) + '</td>'
               + '<td>' + (oc || n('')) + '</td><td>' + n(r.consultants.join(', ')) + '</td></tr>';
        });
        return h + '</tbody></table>';
    }
    function buildDailyCsv(rows, q, period) {
        var csv = [['#', 'Date', 'Patient ID', 'Child', 'Band', 'Sex', 'Age', 'District', 'Sector', 'Cell', 'Village', 'Insurance', 'Case', 'Fever', 'Temperature', 'MUAC', 'Complaints', 'Diagnosis', 'Medicines', 'Exams', 'Outcome', 'Seen by']];
        rows.forEach(function (r, i) {
            csv.push([i + 1, r.date, r.client_id, r.beneficiary, r.band, r.sex, r.age_label, r.district, r.sector, r.cell, r.village, r.insurance, r.case_type.join('/'), r.fever_status,
                r.temperature.join('/'), r.muac.join('/'), r.complaints.join('; '), r.diagnosis.join('; '),
                r.medicines.map(function (m) { return m.description + (m.quantity ? ' x' + m.quantity : ''); }).join('; '),
                r.exams.map(function (x) { return x.exam + (x.result ? ' (' + x.result + ')' : ''); }).join('; '),
                r.outcomes.map(function (o) { return OUT[o] || o; }).join('/'), r.consultants.join('; ')]);
        });
        exports.daily = {
            file: 'pcime-register-' + dFrom + (dFrom === dTo ? '' : '_' + dTo) + (q ? '-filtered' : '') + '.csv',
            rows: csv, title: 'PCIME daily register',
            meta: 'Service PCIME KIDS · ' + period + (dBand === 'all' ? ', all bands' : ', ' + dBand + ' band')
                + ' · ' + rows.length + (q ? ' of ' + dRows.length : '') + ' visit' + (rows.length === 1 ? '' : 's')
                + (q ? ' · filtered on \u201c' + q + '\u201d' : '')
        };
        refreshExport();
    }

    // ---------- Daily register, adult queues (api/report_register.php) ----------
    /* Keyed on the queue, so every visit is a row. Filters (dBand) are applied
       here, not on the server: emergency / priority (triage severity), the
       age group the triage limits are chosen by, and "not closed". */
    var SCR = [['fever', 'Fever 48h', { Y: 'yes', N: 'no' }], ['tb', 'TB', { Y: 'yes', N: 'no' }], ['hiv', 'HIV', { P: 'P', N: 'N', PF: 'PF' }],
               ['sti', 'IST', { P: 'P', N: 'N', PF: 'PF', PA: 'PA' }], ['nutrition', 'Nutrition', { P: 'P', N: 'N', PF: 'PF', PA: 'PA' }],
               ['ncd', 'NCD', { P: 'P', N: 'N', PF: 'PF', PA: 'PA' }], ['eye', 'Eye', { P: 'P', N: 'N', PF: 'PF' }], ['parasito', 'Ex parasito', { P: 'P', N: 'N', PF: 'PF' }]];
    var GROUP_LBL = { Adult: '12+', Child: '5–11', Under5: 'under 5', Unknown: 'age?' };
    function runDailyAdult() {
        var from = $('hzDFrom').value, to = $('hzDTo').value;
        if (!from || !to) return msg($('hzDBody'), 'Choose both dates.', true);
        if (from > to) return msg($('hzDBody'), 'The start date is after the end date.', true);
        loading($('hzDBody'), 'Reading the register'); $('hzDKpis').innerHTML = ''; exports.daily = null; refreshExport();
        $('hzDCaption').textContent = 'Running…'; busy($('hzDRun'), true); $('hzDFindWrap').hidden = true; $('hzDReg').hidden = true;
        if (!dKeepFind) { var fi = $('hzDFind'); if (fi.value) { fi.value = ''; fi.dispatchEvent(new Event('input')); } }
        getJSON(API_MOD + 'report_register.php?service=' + RP.service + '&date_from=' + from + '&date_to=' + to)
            .then(function (j) {
                if (j.status !== 'success') throw new Error(j.message || 'Report failed');
                var LISTS = ['flags', 'complaints', 'diagnosis', 'diagnosis_sec', 'labs', 'medicines', 'seen_by'];
                (j.rows || []).forEach(function (r) {
                    LISTS.forEach(function (k) { if (!Array.isArray(r[k])) r[k] = []; });
                    if (!r.vitals) r.vitals = {}; if (!r.screening) r.screening = {};
                });
                dRows = j.rows || []; dFrom = from; dTo = to; dTrunc = !!j.truncated;
                $('hzDFindWrap').hidden = !dRows.length && !$('hzDFind').value.trim();
                if (dKeepFind) { dKeepFind = false; $('hzDFind').dispatchEvent(new Event('input')); } else { paintDailyAdult(); }
            }).catch(function (e) { state($('hzDBody'), 'err', 'Could not load the register', e.message); $('hzDCaption').textContent = 'Failed'; })
              .then(function () { busy($('hzDRun'), false); });
    }
    var dTrunc = false;
    /* A posted laboratory result, with the (H) and (L) the laboratory itself
       wrote from its reference ranges picked out. Same rule as the care
       modal: this colours what the lab flagged and decides nothing. */
    var LAB_POS = /^(positive|positif|reactive|réactif|reactif)$/i;
    var LAB_NEG = /^(negative|négatif|negatif|non reactive|non réactif)$/i;
    function labResult(txt) {
        return String(txt).split(/\s*;\s*/).filter(function (p) { return p.trim() !== ''; }).map(function (part) {
            part = part.trim();
            var m = part.match(/^(.*?)\s*\((H|L|HH|LL)\)\s*$/i);
            if (m) {
                var high = m[2].toUpperCase().charAt(0) === 'H';
                return '<span class="hz-lab-v ' + (high ? 'is-high' : 'is-low') + '" title="flagged ' + (high ? 'high' : 'low') + ' by the laboratory">'
                     + esc(m[1].trim()) + '<i>' + (high ? '▲ H' : '▼ L') + '</i></span>';
            }
            if (LAB_POS.test(part)) return '<span class="hz-lab-v is-pos">' + esc(part) + '</span>';
            if (LAB_NEG.test(part)) return '<span class="hz-lab-v is-neg">' + esc(part) + '</span>';
            return '<small>' + esc(part) + '</small>';
        }).join(' ');
    }
    /* short = the triage cell on screen (the readings the adult flags are
       built from); the full line goes in the tooltip, the search and the CSV */
    function vitalsLine(v, short) {
        var p = [];
        if (v.temp != null) p.push(v.temp + '°');
        if (v.sbp != null || v.dbp != null) p.push('BP ' + (v.sbp != null ? v.sbp : '–') + '/' + (v.dbp != null ? v.dbp : '–'));
        if (v.hr != null) p.push('HR ' + v.hr);
        if (v.spo2 != null) p.push('SpO₂ ' + v.spo2 + '%');
        if (v.resp != null) p.push('RR ' + v.resp);
        if (v.pain != null && (!short || v.pain >= 7)) p.push('pain ' + v.pain);
        if (short) return p.join(' · ');
        if (v.weight != null) p.push(v.weight + ' kg');
        if (v.height != null) p.push(v.height + ' cm');
        if (v.muac != null) p.push('MUAC ' + v.muac);
        return p.join(' · ');
    }
    function adultHay(r) {
        if (r._h) return r._h;
        var scr = SCR.map(function (d) { return r.screening[d[0]] ? d[1] + ' ' + r.screening[d[0]] : ''; }).join(' ');
        r._h = norm([r.name, r.registered_name, r.beneficiary, '#' + r.client_id, r.client_id, r.upid, r.chef, r.sex, r.age_years != null ? r.age_years + ' y' : '', r.band_label, GROUP_LBL[r.group] || r.group,
            r.residence ? [r.residence.district, r.residence.sector, r.residence.cell, r.residence.village].join(' ') : '', r.insurance, r.insurance_code,
            r.case, r.status, r.pregnancy, r.zone, r.chw ? 'chw asc' : '', r.severity, r.rules,
            r.flags.map(function (f) { return f.text; }).join(' '), vitalsLine(r.vitals), scr,
            r.complaints.join(' '), r.diagnosis.map(function (d) { return d.name; }).join(' '), r.diagnosis_sec.map(function (d) { return d.name; }).join(' '),
            r.medicines.map(function (m) { return m.description; }).join(' '), r.labs.map(function (x) { return x.exam + ' ' + (x.result || ''); }).join(' '),
            r.outcome ? OUT[r.outcome] + ' ' + r.outcome : '', r.closed ? 'closed' : 'open not closed', r.seen_by.join(' '), r.date, fmtD(r.date)].join(' '));
        return r._h;
    }
    function adultFilter(r) {
        if (dBand === 'all') return true;
        if (dBand === 'emergency' || dBand === 'priority') return r.severity === dBand;
        if (dBand === 'open') return !r.closed;
        return r.group === dBand;
    }
    function paintDailyAdult() {
        var q = $('hzDFind').value.trim(), ts = terms(q);
        var base = dRows.filter(adultFilter);
        var shown = ts.length ? base.filter(function (r) { return hit(adultHay(r), ts); }) : base;
        var period = dFrom === dTo ? fmtD(dFrom) : fmtD(dFrom) + ' to ' + fmtD(dTo);
        var c = { pts: {}, em: 0, pr: 0, untri: 0, nc: 0, ac: 0, cu: 0, dx: 0, lab: 0, med: 0, closed: 0, ref: 0, adm: 0, died: 0, out: 0, noage: 0, g: { Adult: 0, Child: 0, Under5: 0, Unknown: 0 } };
        dRows.forEach(function (r) {
            c.pts[r.client_id] = 1;
            if (r.severity === 'emergency') c.em++; else if (r.severity === 'priority') c.pr++;
            if (!r.triaged) c.untri++;
            if (r.case === 'NC') c.nc++; else if (r.case === 'AC') c.ac++; else c.cu++;
            if (r.diagnosis.length) c.dx++; if (r.labs.length) c.lab++; if (r.medicines.length) c.med++; if (r.closed) c.closed++;
            if (r.outcome) { c.out++; if (r.outcome === 'R') c.ref++; if (r.outcome === 'H') c.adm++; if (r.outcome === 'D') c.died++; }
            if (r.age_days === null) c.noage++;
            c.g[c.g.hasOwnProperty(r.group) ? r.group : 'Unknown']++;
        });
        var pts = Object.keys(c.pts).length;
        $('hzDKpis').innerHTML = kpiHero('Visits', dRows.length, pts === dRows.length ? '' : pts + ' ' + RP.many)
            + group('Triage', stat('Emergency', c.em, { tone: c.em ? 'danger' : '', dot: 'emergency' }) + stat('Priority', c.pr, { tone: c.pr ? 'warn' : '', dot: 'priority' }) + (c.untri ? stat('No vitals', c.untri, { tone: 'warn' }) : ''))
            + group('Age', stat('12+', c.g.Adult) + stat('5–11', c.g.Child) + (c.g.Under5 ? stat('Under 5', c.g.Under5, { tone: 'warn' }) : '') + (c.g.Unknown ? stat('Age unknown', c.g.Unknown, { tone: 'warn' }) : ''))
            + group('Case', (c.nc + c.ac) ? stat('New', c.nc) + stat('Old', c.ac) + stat('Not set', c.cu, { tone: c.cu ? 'warn' : '' }) : note('Case type never ticked'))
            + group('Care', stat('Diagnosed', c.dx) + stat('Labs', c.lab) + stat('Medicines', c.med) + stat('Closed', c.closed))
            + group('Outcome', c.out ? stat('Referred', c.ref, { tone: c.ref ? 'danger' : '' }) + stat('Admitted', c.adm) + (c.died ? stat('Died', c.died, { tone: 'danger' }) : '') + stat('Not recorded', dRows.length - c.out, { tone: (dRows.length - c.out) ? 'warn' : '' }) : note('Outcome not recorded'));
        var inPeriod = {}; dRows.forEach(function (r) { inPeriod[r.client_id] = 1; });
        lookupRegister(q, inPeriod);
        var filt = dBand === 'all' ? '' : ' · ' + { emergency: 'emergency only', priority: 'priority only', Adult: '12 and over', Child: '5 to 11', Under5: 'under 5', open: 'not closed' }[dBand];
        if (!dRows.length) {
            $('hzDCaption').innerHTML = '<b>0</b> visits · ' + esc(period);
            state($('hzDBody'), 'empty', 'No visits in this period', 'Nothing was recorded in the ' + RP.label + ' queue between these dates. Try a wider period.');
            exports.daily = null; refreshExport(); return;
        }
        $('hzDCaption').innerHTML = (ts.length || dBand !== 'all') ? 'showing <b>' + shown.length + '</b> of ' + dRows.length + esc(filt) : '<b>' + dRows.length + '</b> visits · ' + esc(period) + (dTrunc ? ' · <span class="hz-badge hz-badge-warning">list cut at ' + dRows.length + '</span>' : '');
        if (!shown.length) {
            state($('hzDBody'), 'empty', ts.length ? 'No visit matches “' + q + '”' : 'No visit matches this filter', 'Nothing in this period matches. If the patient was seen on another date, look below.');
            exports.daily = null; refreshExport(); return;
        }
        try {
            $('hzDBody').innerHTML = adultTable(shown);
            buildAdultCsv(shown, q, period, filt);
        } catch (e) {
            state($('hzDBody'), 'err', 'This list could not be drawn', 'The data came back in a shape this page does not understand, so no rows are shown. Do not read the previous list as current.');
            exports.daily = null; refreshExport();
        }
    }
    function scrCell(r) {
        var parts = [];
        SCR.forEach(function (d) {
            var v = r.screening[d[0]]; if (!v) return;
            var pos = (v === 'P' || v === 'Y');
            parts.push('<span class="hz-rp-scr' + (pos ? ' is-pos' : '') + '" title="' + esc(d[1] + ': ' + (d[2][v] || v)) + '">' + esc(d[1]) + ' <b>' + esc(d[2][v] || v) + '</b></span>');
        });
        var notes = r.screening.notes || {};
        var nt = Object.keys(notes).map(function (k) { return notes[k]; }).filter(Boolean).join('; ');
        return (parts.length ? parts.join(' ') : '<span class="hz-wl-none">–</span>') + (nt ? '<br><small class="hz-muted">' + esc(nt) + '</small>' : '');
    }
    function adultTable(rows) {
        var h = '<table class="hz-rp-t hz-rp-t-reg"><thead><tr><th>#</th><th>Date</th><th>Patient</th><th>Sex / age</th><th>Residence</th><th>Insurance</th><th>Case</th><th>Triage</th><th>Complaints</th><th>Screening</th><th>Diagnosis</th><th>Medicines</th><th>Exams</th><th>Outcome</th><th>Seen by</th></tr></thead><tbody>';
        rows.forEach(function (r, i) {
            var res = r.residence ? [r.residence.sector, r.residence.cell, r.residence.village].filter(Boolean).join(', ') : '';
            var meds = r.medicines.map(function (m) { return esc(m.description) + (m.quantity ? ' <small>×' + esc(m.quantity) + '</small>' : '') + (m.posologie ? ' <small class="hz-muted">' + esc(m.posologie) + '</small>' : ''); }).join('<br>');
            var ex = r.labs.map(function (x) { return esc(x.exam) + (x.result ? ' ' + labResult(x.result) : ' <small class="hz-muted">no result</small>'); }).join('<br>');
            var dx = r.diagnosis.map(function (d) { return esc(d.name); }).join('; ') + (r.diagnosis_sec.length ? ' <small class="hz-muted">+ ' + esc(r.diagnosis_sec.map(function (d) { return d.name; }).join('; ')) + '</small>' : '');
            var age = r.age_years != null ? (r.age_years < 2 && r.age_days != null ? ageLbl(r.age_days) : r.age_years + ' y') : null;
            var tri = r.triaged
                ? (r.severity ? '<span class="hz-wl-flag is-' + r.severity + '"><b>' + (r.severity === 'emergency' ? 'Emergency' : 'Priority') + '</b> ' + esc(r.flags.map(function (f) { return f.text; }).join(', ')) + '</span><br>' : '')
                  + '<small title="' + esc(vitalsLine(r.vitals)) + '">' + esc(vitalsLine(r.vitals, true)) + '</small>'
                : '<span class="hz-wl-none">no vitals</span>';
            var cs = [];
            if (r.case) cs.push('<b>' + esc(r.case) + '</b>');
            if (r.chw) cs.push('<span class="hz-badge hz-badge-info" title="Referred by a community health worker">ASC</span>');
            if (r.zone && r.zone !== 'Zone') cs.push('<small>' + esc(r.zone) + '</small>');
            if (r.pregnancy === 'Enceinte') cs.push('<small>pregnant</small>');
            if (r.status && r.status !== 'Nouveau') cs.push('<small>' + esc(r.status) + '</small>');
            var oc = r.outcome ? '<span class="hz-rp-oc is-' + r.outcome + '" title="' + esc(OUT[r.outcome] || r.outcome) + '">' + esc(OUT[r.outcome] || r.outcome) + '</span>' : '<span class="hz-wl-none">–</span>';
            oc += r.closed ? '' : ' <span class="hz-badge hz-badge-warning" title="No close time on the queue row">open</span>';
            h += '<tr' + (r.severity ? ' class="hz-wl-r is-' + r.severity + '"' : '') + '><td class="hz-rp-n" title="Day ' + r.day_no + ' · month ' + r.month_no + '">' + (i + 1) + '</td><td class="hz-rp-nowrap">' + esc(fmtD(r.date)) + (r.arrived ? '<br><small class="hz-muted">' + esc(r.arrived) + '</small>' : '') + '</td>'
               + '<td><span class="hz-rp-kid">' + esc(r.name) + '</span><span class="hz-rp-kid-id">#' + r.client_id + (r.upid ? ' · ' + esc(r.upid) : '') + '</span>' + (r.disability ? '<br><small class="hz-muted">disability</small>' : '') + '</td>'
               + '<td class="hz-rp-nowrap">' + n(r.sex) + (age ? ' · ' + esc(age) : '') + (r.band_label ? '<br><small class="hz-muted">' + esc(r.band_label) + '</small>' : (r.age_days === null ? '<br><small class="hz-muted">age unknown</small>' : '')) + '</td>'
               + '<td>' + (res ? '<span class="hz-rp-one" title="' + esc((r.residence.district ? r.residence.district + ', ' : '') + res) + '">' + esc(res) + '</span>' : n('')) + '</td>'
               + '<td>' + n(r.insurance) + (r.insurance_code ? '<br><small class="hz-muted">' + esc(r.insurance_code) + '</small>' : '') + '</td>'
               + '<td class="hz-rp-nowrap">' + (cs.length ? cs.join(' ') : '<span class="hz-wl-none">–</span>') + '</td>'
               + '<td>' + tri + '</td>'
               + '<td>' + clamp(r.complaints.join(', ')) + '</td>'
               + '<td>' + scrCell(r) + '</td>'
               + '<td>' + (r.diagnosis.length ? '<span class="hz-rp-clamp" title="' + esc(r.diagnosis.map(function (d) { return d.name; }).join('; ')) + '">' + dx + '</span>' : n('')) + '</td>'
               + '<td>' + clampHtml(meds, r.medicines.map(function (m) { return m.description; }).join('; ')) + '</td>'
               + '<td>' + clampHtml(ex, r.labs.map(function (x) { return x.exam; }).join('; ')) + '</td>'
               + '<td class="hz-rp-nowrap">' + oc + '</td><td>' + n(r.seen_by.join(', ')) + '</td></tr>';
        });
        return h + '</tbody></table>';
    }
    function buildAdultCsv(rows, q, period, filt) {
        var head = ['#', 'Day no', 'Month no', 'Date', 'Arrived', 'Patient ID', 'UPID', 'Name', 'Family head', 'Sex', 'Age (years)', 'Register band', 'Triage group', 'Disability',
                    'District', 'Sector', 'Cell', 'Village', 'Insurance', 'Insurance no', 'Zone', 'CHW', 'Case', 'Registration', 'Pregnancy',
                    'Triage', 'Flags', 'Temp', 'SBP', 'DBP', 'HR', 'RR', 'SpO2', 'Pain', 'Weight', 'Height', 'MUAC', 'Complaints',
                    'Fever 48h', 'TB', 'HIV', 'IST', 'Nutrition', 'NCD', 'Eye', 'Ex parasito', 'Screening notes',
                    'Diagnosis', 'Secondary diagnosis', 'Medicines', 'Exams', 'Outcome', 'Closed', 'Closed at', 'Seen by'];
        var csv = [head];
        rows.forEach(function (r, i) {
            var v = r.vitals, s = r.screening, notes = s.notes || {};
            csv.push([i + 1, r.day_no, r.month_no, r.date, r.arrived, r.client_id, r.upid, r.name, r.chef, r.sex, r.age_years, r.band_label, GROUP_LBL[r.group] || r.group, r.disability ? 'yes' : '',
                r.residence ? r.residence.district : '', r.residence ? r.residence.sector : '', r.residence ? r.residence.cell : '', r.residence ? r.residence.village : '',
                r.insurance, r.insurance_code, r.zone, r.chw ? 'yes' : '', r.case, r.status, r.pregnancy,
                r.triaged ? (r.severity || 'no flag') : 'no vitals', r.flags.map(function (f) { return f.text; }).join('; '),
                v.temp, v.sbp, v.dbp, v.hr, v.resp, v.spo2, v.pain, v.weight, v.height, v.muac, r.complaints.join('; '),
                s.fever, s.tb, s.hiv, s.sti, s.nutrition, s.ncd, s.eye, s.parasito, Object.keys(notes).map(function (k) { return k + ': ' + notes[k]; }).join('; '),
                r.diagnosis.map(function (d) { return d.name; }).join('; '), r.diagnosis_sec.map(function (d) { return d.name; }).join('; '),
                r.medicines.map(function (m) { return m.description + (m.quantity ? ' x' + m.quantity : '') + (m.posologie ? ' (' + m.posologie + ')' : ''); }).join('; '),
                r.labs.map(function (x) { return x.exam + (x.result ? ' (' + x.result + ')' : ''); }).join('; '),
                r.outcome ? OUT[r.outcome] : '', r.closed ? 'yes' : 'no', r.closed_at, r.seen_by.join('; ')]);
        });
        exports.daily = {
            file: RP.file + '-register-' + dFrom + (dFrom === dTo ? '' : '_' + dTo) + (q || dBand !== 'all' ? '-filtered' : '') + '.csv',
            rows: csv, title: RP.label + ' daily register',
            meta: 'Service ' + RP.label + ' · ' + period + filt + ' · ' + rows.length + (q || dBand !== 'all' ? ' of ' + dRows.length : '') + ' visit' + (rows.length === 1 ? '' : 's')
                + (q ? ' · filtered on “' + q + '”' : '')
        };
        refreshExport();
    }

    // ---------- Dental register (Dentistry only: RP.dental, 14 Oct 2026, PLANS/08-dental §6 phase 5) ----------
    /* The daily register's rows (api/report_register.php, unchanged) merged with the dental half
       (api/dn_register.php) on "client_id|date". A value the dental half could not read is shown as
       "–" / "not known", never as none or 0. */
    var nRows = [], nFrom = '', nTo = '', nAvail = true, nTrunc = false;
    function dnActsHtml(acts, avail) {
        if (!acts || !acts.length) return '<span class="hz-wl-none">no dental act</span>';
        return acts.map(function (a) {
            var t = !avail ? '<small class="hz-muted">teeth not known</small>'
                  : (a.label ? '<b>' + esc(a.label) + '</b>' : '<small class="hz-muted">no tooth recorded</small>');
            var line = esc(a.act) + ' <small>×' + esc(a.quantity) + '</small>: ' + t + (a.note ? ' <small class="hz-muted">(' + esc(a.note) + ')</small>' : '');
            return a.removed ? '<s title="Removed from the bill; teeth kept for the record">' + line + '</s>' : line;
        }).join('<br>');
    }
    function dnActsText(acts, avail) {
        return (acts || []).map(function (a) {
            return (a.removed ? '[removed] ' : '') + a.act + ' x' + a.quantity + ': ' + (!avail ? 'teeth not known' : (a.label || 'no tooth recorded')) + (a.note ? ' (' + a.note + ')' : '');
        }).join('; ');
    }
    function dnHay(r) {
        if (r._nh) return r._nh;
        var x = r.dn || {};
        r._nh = norm([r.name, r.registered_name, r.beneficiary, '#' + r.client_id, r.client_id, r.upid, r.sex, r.age_years != null ? r.age_years + ' y' : '', r.zone,
            r.residence ? [r.residence.district, r.residence.sector, r.residence.cell, r.residence.village].join(' ') : '',
            x.kind === 'followup' ? 'follow-up followup' : (x.kind === 'new' ? 'new' : ''), (x.presumptive || []).join(' '),
            r.diagnosis.map(function (d) { return d.name; }).join(' '), dnActsText(x.acts, nAvail),
            r.medicines.map(function (m) { return m.description; }).join(' '), x.next_rdv || '', r.outcome ? OUT[r.outcome] : '', r.date, fmtD(r.date)].join(' '));
        return r._nh;
    }
    function runDental() {
        var from = $('hzNFrom').value, to = $('hzNTo').value;
        if (!from || !to) return msg($('hzNBody'), 'Choose both dates.', true);
        if (from > to) return msg($('hzNBody'), 'The start date is after the end date.', true);
        loading($('hzNBody'), 'Reading the dental register'); $('hzNKpis').innerHTML = ''; exports.dental = null; refreshExport();
        $('hzNCaption').textContent = 'Running…'; busy($('hzNRun'), true); $('hzNFindWrap').hidden = true;
        var qs = '?service=' + RP.service + '&date_from=' + from + '&date_to=' + to;
        Promise.all([getJSON(API_MOD + 'report_register.php' + qs), getJSON(API_MOD + 'dn_register.php' + qs)])
            .then(function (res) {
                var j = res[0], d = res[1];
                if (j.status !== 'success') throw new Error(j.message || 'Register failed');
                if (d.status !== 'success') throw new Error(d.message || 'Dental register failed');
                var dn = d.rows || {};
                nAvail = !!d.available; nTrunc = !!j.truncated;
                nRows = (j.rows || []).map(function (r) {
                    ['diagnosis', 'diagnosis_sec', 'medicines'].forEach(function (k) { if (!Array.isArray(r[k])) r[k] = []; });
                    r.dn = dn[r.client_id + '|' + r.date] || null;
                    return r;
                });
                nFrom = from; nTo = to;
                $('hzNFindWrap').hidden = !nRows.length;
                paintDental();
            })
            .catch(function (e) { state($('hzNBody'), 'err', 'Could not load the dental register', e.message + '. Nothing is shown rather than a partial list.'); $('hzNCaption').textContent = 'Failed'; })
            .then(function () { busy($('hzNRun'), false); });
    }
    function paintDental() {
        var q = $('hzNFind').value.trim(), ts = terms(q);
        var shown = ts.length ? nRows.filter(function (r) { return hit(dnHay(r), ts); }) : nRows;
        var period = nFrom === nTo ? fmtD(nFrom) : fmtD(nFrom) + ' to ' + fmtD(nTo);
        var c = { nw: 0, fu: 0, unk: 0, acts: 0, full: 0, part: 0, rdv: 0, out: 0, ref: 0 };
        nRows.forEach(function (r) {
            var x = r.dn;
            if (!x) c.unk++; else if (x.kind === 'followup') c.fu++; else c.nw++;
            if (x) x.acts.forEach(function (a) { if (a.removed) return; c.acts++; if (nAvail) { if (a.items && a.items.length >= a.quantity) c.full++; else c.part++; } });
            if (x && x.next_rdv) c.rdv++;
            if (r.outcome) { c.out++; if (r.outcome === 'R') c.ref++; }
        });
        $('hzNKpis').innerHTML = kpiHero('Visits', nRows.length)
            + group('Patients', stat('New', c.nw) + stat('Follow-up', c.fu) + (c.unk ? stat('Not known', c.unk, { tone: 'warn' }) : ''))
            + group('Dental acts', c.acts ? stat('On the bill', c.acts) + (nAvail ? stat('Teeth complete', c.full) + stat('Teeth missing', c.part, { tone: c.part ? 'warn' : '' }) : note('teeth not known')) : note('No dental act billed'))
            + group('Follow-up', nAvail ? stat('Next RDV set', c.rdv) : note('RDV not known'))
            + group('Outcome', c.out ? stat('Referred', c.ref, { tone: c.ref ? 'danger' : '' }) + stat('Not recorded', nRows.length - c.out, { tone: (nRows.length - c.out) ? 'warn' : '' }) : note('Outcome not recorded'));
        if (!nRows.length) {
            $('hzNCaption').innerHTML = '<b>0</b> visits · ' + esc(period);
            state($('hzNBody'), 'empty', 'No dental visits in this period', 'Nothing was recorded in the ' + RP.label + ' queue between these dates.');
            exports.dental = null; refreshExport(); return;
        }
        $('hzNCaption').innerHTML = (ts.length ? 'showing <b>' + shown.length + '</b> of ' + nRows.length : '<b>' + nRows.length + '</b> visits · ' + esc(period))
            + (nTrunc ? ' · <span class="hz-badge hz-badge-warning">list cut at ' + nRows.length + '</span>' : '')
            + (nAvail ? '' : ' · <span class="hz-badge hz-badge-warning" title="The dental tables are not installed on this database">teeth, presumptive and RDV not known</span>');
        if (!shown.length) { state($('hzNBody'), 'empty', 'No visit matches “' + q + '”', 'Nothing in this period matches.'); exports.dental = null; refreshExport(); return; }
        var h = '<table class="hz-rp-t hz-rp-t-reg"><thead><tr><th>#</th><th>Date</th><th>Patient</th><th>Sex / age</th><th>Catchment</th><th>New / FU</th><th>Presumptive</th><th>Diagnosis</th><th>Dental acts &amp; teeth</th><th>Medicines</th><th>Next RDV</th><th>Outcome</th></tr></thead><tbody>';
        shown.forEach(function (r, i) {
            var x = r.dn, res = r.residence ? [r.residence.sector, r.residence.cell, r.residence.village].filter(Boolean).join(', ') : '';
            var age = r.age_years != null ? r.age_years + ' y' : null;
            var kind = !x ? n('') : (x.kind === 'followup' ? '<span class="hz-badge hz-badge-info" title="Last visit ' + esc(x.previous_visit || '') + '">Follow-up</span>' : '<span class="hz-badge hz-badge-muted">New</span>');
            var px = !x || x.presumptive === null ? n('') : (x.presumptive.length ? esc(x.presumptive.join('; ')) : '<span class="hz-wl-none">none</span>');
            var meds = r.medicines.map(function (m) { return esc(m.description) + (m.quantity ? ' <small>×' + esc(m.quantity) + '</small>' : ''); }).join('<br>');
            var oc = r.outcome ? '<span class="hz-rp-oc is-' + r.outcome + '">' + esc(OUT[r.outcome] || r.outcome) + '</span>' : n('');
            h += '<tr><td class="hz-rp-n">' + (i + 1) + '</td><td class="hz-rp-nowrap">' + esc(fmtD(r.date)) + '</td>'
               + '<td><span class="hz-rp-kid">' + esc(r.name) + '</span><span class="hz-rp-kid-id">#' + r.client_id + (r.upid ? ' · ' + esc(r.upid) : '') + '</span></td>'
               + '<td class="hz-rp-nowrap">' + n(r.sex) + (age ? ' · ' + esc(age) : (r.age_days === null ? ' <small class="hz-muted">age unknown</small>' : '')) + '</td>'
               + '<td>' + (r.zone ? '<b>' + esc(r.zone) + '</b>' : '') + (res ? (r.zone ? '<br>' : '') + '<small class="hz-muted">' + esc(res) + '</small>' : (r.zone ? '' : n(''))) + '</td>'
               + '<td class="hz-rp-nowrap">' + kind + '</td><td>' + px + '</td>'
               + '<td>' + (r.diagnosis.length ? esc(r.diagnosis.map(function (d) { return d.name; }).join('; ')) : n('')) + '</td>'
               + '<td>' + (x ? dnActsHtml(x.acts, nAvail) : n('')) + '</td>'
               + '<td>' + clampHtml(meds, r.medicines.map(function (m) { return m.description; }).join('; ')) + '</td>'
               + '<td class="hz-rp-nowrap">' + (x && x.next_rdv ? esc(fmtD(x.next_rdv)) : n('')) + '</td>'
               + '<td class="hz-rp-nowrap">' + oc + '</td></tr>';
        });
        $('hzNBody').innerHTML = h + '</tbody></table>';
        var csv = [['#', 'Date', 'Patient ID', 'UPID', 'Name', 'Sex', 'Age (years)', 'Zone', 'District', 'Sector', 'Cell', 'Village', 'New / follow-up', 'Previous dental visit',
                    'Presumptive diagnosis', 'Diagnosis', 'Secondary diagnosis', 'Dental acts with teeth', 'Oral exam', 'Action taken', 'Conclusion of exam', 'Medicines', 'Next RDV', 'Outcome']];
        shown.forEach(function (r, i) {
            var x = r.dn || {};
            csv.push([i + 1, r.date, r.client_id, r.upid, r.name, r.sex, r.age_years, r.zone,
                r.residence ? r.residence.district : '', r.residence ? r.residence.sector : '', r.residence ? r.residence.cell : '', r.residence ? r.residence.village : '',
                x.kind === 'followup' ? 'follow-up' : (x.kind || ''), x.previous_visit || '', x.presumptive ? x.presumptive.join('; ') : '',
                r.diagnosis.map(function (d) { return d.name; }).join('; '), r.diagnosis_sec.map(function (d) { return d.name; }).join('; '),
                dnActsText(x.acts, nAvail), x.exam || '', x.action || '', x.conclusion || '',
                r.medicines.map(function (m) { return m.description + (m.quantity ? ' x' + m.quantity : ''); }).join('; '), x.next_rdv || '', r.outcome ? OUT[r.outcome] : '']);
        });
        exports.dental = { file: RP.file + '-dental-register-' + nFrom + (nFrom === nTo ? '' : '_' + nTo) + (q ? '-filtered' : '') + '.csv', rows: csv,
            title: RP.label + ' dental register', meta: 'Service ' + RP.label + ' · ' + period + ' · ' + shown.length + (q ? ' of ' + nRows.length : '') + ' visit' + (shown.length === 1 ? '' : 's') + (q ? ' · filtered on “' + q + '”' : '') };
        refreshExport();
    }
    if (RP.dental) {
        document.querySelector('[data-p="dental"] .hz-rp-quick').addEventListener('click', function (e) {
            var b = e.target.closest('button'); if (!b) return;
            var d = new Date(), from = new Date();
            if (b.dataset.q === 'week') { var dow = (d.getDay() + 6) % 7; from.setDate(d.getDate() - dow); }
            if (b.dataset.q === 'month') from.setDate(1);
            $('hzNFrom').value = localISO(from); $('hzNTo').value = localISO(d);
            runDental();
        });
        $('hzNRun').addEventListener('click', runDental);
        wireFind('hzNFind', function () { if (nRows.length) paintDental(); });
        state($('hzNBody'), 'idle', 'Choose a period, then run', 'The dental register lists every ' + RP.label + ' visit with the dental acts, the teeth they were done on, the follow-up and the next RDV.');
    }

    // ---------- Eye register (Eye-care only: RP.eye, 22 Oct 2026, PLANS/03-eye-care §6 phase 5) ----------
    /* The daily register's rows (api/report_register.php, unchanged) merged with the eye half
       (api/eye_register.php) on "client_id|date". A value the eye half could not read, or that was never
       recorded, is shown as "–" / "not assessed", never as none or 0. No HMIS here (decision D6). */
    var eRows = [], eFrom = '', eTo = '', eAvail = true, eTrunc = false;
    function eyLabel(a) { return a && a.label ? a.label : null; }
    function eyPair(p) {   // {right, left} answers -> "RE x · LE y" (only the eyes that were answered)
        if (!p) return '';
        var o = [];
        if (p.right) o.push('RE ' + p.right.label); if (p.left) o.push('LE ' + p.left.label);
        return o.join(' · ');
    }
    function eyPairHtml(p) {
        var s = eyPair(p);
        if (!s) return '<span class="hz-wl-none">not assessed</span>';
        return ['right', 'left'].map(function (k) {
            return p[k] ? '<small class="hz-muted">' + (k === 'right' ? 'RE' : 'LE') + '</small> ' + esc(p[k].label) : '';
        }).filter(Boolean).join('<br>');
    }
    function eyComplaintText(x) {
        return (x.complaints || []).map(function (c) {
            return c.label + (c.eye ? ' (' + c.eye + ')' : ' (eye not stated)') + (c.code === 24 && x.other_symptoms ? ': ' + x.other_symptoms : '');
        }).join('; ');
    }
    function eyHay(r) {
        if (r._eh) return r._eh;
        var x = r.ey || {};
        r._eh = norm([r.name, r.registered_name, r.beneficiary, '#' + r.client_id, r.client_id, r.upid, r.sex, r.age_years != null ? r.age_years + ' y' : '', r.zone, x.context || '',
            eyComplaintText(x), eyPair(x.distance), eyPair(x.pinhole), eyPair(x.near), x.treatment_type || '',
            r.diagnosis.map(function (d) { return d.name; }).join(' '), r.medicines.map(function (m) { return m.description; }).join(' '),
            r.outcome ? OUT[r.outcome] : '', r.date, fmtD(r.date)].join(' '));
        return r._eh;
    }
    function runEye() {
        var from = $('hzEFrom').value, to = $('hzETo').value;
        if (!from || !to) return msg($('hzEBody'), 'Choose both dates.', true);
        if (from > to) return msg($('hzEBody'), 'The start date is after the end date.', true);
        loading($('hzEBody'), 'Reading the eye register'); $('hzEKpis').innerHTML = ''; exports.eye = null; refreshExport();
        $('hzECaption').textContent = 'Running…'; busy($('hzERun'), true); $('hzEFindWrap').hidden = true;
        var qs = '?service=' + RP.service + '&date_from=' + from + '&date_to=' + to;
        Promise.all([getJSON(API_MOD + 'report_register.php' + qs), getJSON(API_MOD + 'eye_register.php' + qs)])
            .then(function (res) {
                var j = res[0], d = res[1];
                if (j.status !== 'success') throw new Error(j.message || 'Register failed');
                if (d.status !== 'success') throw new Error(d.message || 'Eye register failed');
                var ey = d.rows || {};
                eAvail = !!d.available; eTrunc = !!j.truncated;
                eRows = (j.rows || []).map(function (r) {
                    ['diagnosis', 'diagnosis_sec', 'medicines'].forEach(function (k) { if (!Array.isArray(r[k])) r[k] = []; });
                    r.ey = ey[r.client_id + '|' + r.date] || null;
                    return r;
                });
                eFrom = from; eTo = to;
                $('hzEFindWrap').hidden = !eRows.length;
                paintEye();
            })
            .catch(function (e) { state($('hzEBody'), 'err', 'Could not load the eye register', e.message + '. Nothing is shown rather than a partial list.'); $('hzECaption').textContent = 'Failed'; })
            .then(function () { busy($('hzERun'), false); });
    }
    function paintEye() {
        var q = $('hzEFind').value.trim(), ts = terms(q);
        var shown = ts.length ? eRows.filter(function (r) { return hit(eyHay(r), ts); }) : eRows;
        var period = eFrom === eTo ? fmtD(eFrom) : fmtD(eFrom) + ' to ' + fmtD(eTo);
        var c = { rec: 0, camp: 0, reg: 0, nostated: 0, asm: 0, b1: 0, b2: 0, b3: 0, unk: 0, out: 0, ref: 0 };
        eRows.forEach(function (r) {
            var x = r.ey;
            if (!x) c.unk++; else if (x.recorded) {
                c.rec++;
                if (x.context === 'Campaign') c.camp++; else if (x.context) c.reg++; else c.nostated++;
                var codes = x.distance ? [x.distance.right, x.distance.left].filter(Boolean).map(function (a) { return a.code; }) : [];
                if (codes.length) { c.asm++; var w = Math.min.apply(null, codes); c['b' + w]++; }
            }
            if (r.outcome) { c.out++; if (r.outcome === 'R') c.ref++; }
        });
        var none = eRows.length - c.rec;
        $('hzEKpis').innerHTML = kpiHero('Visits', eRows.length)
            + group('Eye-care record', eAvail ? stat('Recorded', c.rec) + stat('No eye-care record', none, { tone: none ? 'warn' : '' }) : note('eye-care tables not installed: not known'))
            + group('Context', eAvail && c.rec ? stat('Campaign', c.camp) + stat('Regular', c.reg) + (c.nostated ? stat('Not stated', c.nostated, { tone: 'warn' }) : '') : note(eAvail ? 'No eye-care record' : 'not known'))
            + group('Distance vision, worst eye', eAvail && c.rec ? (c.asm ? stat('Cannot see 6/60', c.b1) + stat('Cannot see 6/12', c.b2) + stat('Can see 6/12', c.b3) + stat('Not assessed', c.rec - c.asm, { tone: (c.rec - c.asm) ? 'warn' : '' }) : note('Not assessed on any visit')) : note(eAvail ? 'No eye-care record' : 'not known'))
            + group('Outcome', c.out ? stat('Referred', c.ref, { tone: c.ref ? 'danger' : '' }) + stat('Not recorded', eRows.length - c.out, { tone: (eRows.length - c.out) ? 'warn' : '' }) : note('Outcome not recorded'));
        if (!eRows.length) {
            $('hzECaption').innerHTML = '<b>0</b> visits · ' + esc(period);
            state($('hzEBody'), 'empty', 'No eye-care visits in this period', 'Nothing was recorded in the ' + RP.label + ' queue between these dates.');
            exports.eye = null; refreshExport(); return;
        }
        $('hzECaption').innerHTML = (ts.length ? 'showing <b>' + shown.length + '</b> of ' + eRows.length : '<b>' + eRows.length + '</b> visits · ' + esc(period))
            + (eTrunc ? ' · <span class="hz-badge hz-badge-warning">list cut at ' + eRows.length + '</span>' : '')
            + (eAvail ? '' : ' · <span class="hz-badge hz-badge-warning" title="The eye-care tables are not installed on this database">eye-care values not known</span>');
        if (!shown.length) { state($('hzEBody'), 'empty', 'No visit matches “' + q + '”', 'Nothing in this period matches.'); exports.eye = null; refreshExport(); return; }
        var h = '<table class="hz-rp-t hz-rp-t-reg"><thead><tr><th>#</th><th>Date</th><th>Patient</th><th>Sex / age</th><th>Context</th><th>Eye complaint</th><th>Distance vision</th><th>Pinhole</th><th>Near vision</th><th>Diagnosis</th><th>Treatment type</th><th>Outcome</th></tr></thead><tbody>';
        shown.forEach(function (r, i) {
            var x = r.ey && r.ey.recorded ? r.ey : null;
            var age = r.age_years != null ? r.age_years + ' y' : null;
            var ctx = !x || !x.context ? n('') : (x.context === 'Campaign' ? '<span class="hz-badge hz-badge-info">Campaign</span>' : '<span class="hz-badge hz-badge-muted">Regular</span>');
            var comp = !x ? n('') : (x.complaints.length
                ? clampHtml(x.complaints.map(function (cc) {
                    return esc(cc.label) + ' <small class="hz-muted">' + (cc.eye ? esc(cc.eye) : 'eye not stated') + '</small>' + (cc.code === 24 && x.other_symptoms ? ': ' + esc(x.other_symptoms) : '');
                }).join('<br>'), eyComplaintText(x))
                : '<span class="hz-wl-none">none ticked</span>');
            var vis = function (p) { return !x ? n('') : eyPairHtml(p); };
            var oc = r.outcome ? '<span class="hz-rp-oc is-' + r.outcome + '">' + esc(OUT[r.outcome] || r.outcome) + '</span>' : n('');
            h += '<tr><td class="hz-rp-n">' + (i + 1) + '</td><td class="hz-rp-nowrap">' + esc(fmtD(r.date)) + '</td>'
               + '<td><span class="hz-rp-kid">' + esc(r.name) + '</span><span class="hz-rp-kid-id">#' + r.client_id + (r.upid ? ' · ' + esc(r.upid) : '') + '</span></td>'
               + '<td class="hz-rp-nowrap">' + n(r.sex) + (age ? ' · ' + esc(age) : (r.age_days === null ? ' <small class="hz-muted">age unknown</small>' : '')) + '</td>'
               + '<td class="hz-rp-nowrap">' + ctx + '</td><td>' + comp + '</td>'
               + '<td>' + vis(x && x.distance) + '</td><td>' + vis(x && x.pinhole) + '</td><td>' + vis(x && x.near) + '</td>'
               + '<td>' + (r.diagnosis.length ? esc(r.diagnosis.map(function (d) { return d.name; }).join('; ')) : n('')) + '</td>'
               + '<td>' + (x && x.treatment_type ? esc(x.treatment_type) : n('')) + '</td>'
               + '<td class="hz-rp-nowrap">' + oc + '</td></tr>';
        });
        $('hzEBody').innerHTML = h + '</tbody></table>';
        var csv = [['#', 'Date', 'Patient ID', 'UPID', 'Name', 'Sex', 'Age (years)', 'Zone', 'District', 'Sector', 'Cell', 'Village', 'Eye-care record', 'Context',
                    'Eye complaint', 'Other symptoms', 'Distance vision', 'Pinhole test', 'Adjustable glasses test', 'Near vision', 'Questions answered (of 11)',
                    'Diagnosis', 'Secondary diagnosis', 'Treatment type', 'Treatment / action taken', 'Education', 'Medicines', 'Outcome']];
        shown.forEach(function (r, i) {
            var x = r.ey && r.ey.recorded ? r.ey : null;   // no eye-care record: every eye cell stays empty (unknown), not "none"
            csv.push([i + 1, r.date, r.client_id, r.upid, r.name, r.sex, r.age_years, r.zone,
                r.residence ? r.residence.district : '', r.residence ? r.residence.sector : '', r.residence ? r.residence.cell : '', r.residence ? r.residence.village : '',
                x ? 'recorded' : 'none', x ? x.context || '' : '', x ? eyComplaintText(x) : '', x ? x.other_symptoms || '' : '',
                x ? eyPair(x.distance) : '', x ? eyPair(x.pinhole) : '', x ? eyPair(x.glasses) : '', x ? eyPair(x.near) : '', x ? x.assessed : '',
                r.diagnosis.map(function (d) { return d.name; }).join('; '), r.diagnosis_sec.map(function (d) { return d.name; }).join('; '),
                x ? x.treatment_type || '' : '', x ? x.action || '' : '', x ? x.education || '' : '',
                r.medicines.map(function (m) { return m.description + (m.quantity ? ' x' + m.quantity : ''); }).join('; '), r.outcome ? OUT[r.outcome] : '']);
        });
        exports.eye = { file: RP.file + '-eye-register-' + eFrom + (eFrom === eTo ? '' : '_' + eTo) + (q ? '-filtered' : '') + '.csv', rows: csv,
            title: RP.label + ' eye register', meta: 'Service ' + RP.label + ' · ' + period + ' · ' + shown.length + (q ? ' of ' + eRows.length : '') + ' visit' + (shown.length === 1 ? '' : 's') + (q ? ' · filtered on “' + q + '”' : '') };
        refreshExport();
    }
    if (RP.eye) {
        document.querySelector('[data-p="eye"] .hz-rp-quick').addEventListener('click', function (e) {
            var b = e.target.closest('button'); if (!b) return;
            var d = new Date(), from = new Date();
            if (b.dataset.q === 'week') { var dow = (d.getDay() + 6) % 7; from.setDate(d.getDate() - dow); }
            if (b.dataset.q === 'month') from.setDate(1);
            $('hzEFrom').value = localISO(from); $('hzETo').value = localISO(d);
            runEye();
        });
        $('hzERun').addEventListener('click', runEye);
        wireFind('hzEFind', function () { if (eRows.length) paintEye(); });
        state($('hzEBody'), 'idle', 'Choose a period, then run', 'The eye register lists every ' + RP.label + ' visit with the eye complaint, the vision tests and the treatment type.');
    }

    // ---------- HMIS ----------
    var HCOLS = [['y', '<7 days'], ['r', '7 days – <2 months'], ['w', '≥2 – 59 months']];
    var HDEFS = {
        A: 'Every child in the PCIME KIDS queue that day (clientts, service 7), placed in an age column by the birth date on file. Children whose birth date cannot be read are counted separately below the grid.',
        B: 'Under 2 months: any danger sign ticked on the young-infant or newborn IMCI form. 2 to 59 months: any general danger sign ticked (unable to drink, vomits everything, convulsions, lethargic, danger sign present).',
        C: '2 to 59 months: "Fièvre: Oui" ticked, or a triage temperature of 37.5 °C or more. Under 2 months: temperature of 37.5 °C or more (the newborn form also has its own ≥37.5 °C tick).',
        D: '2 to 59 months: "Toux ou difficultés respiratoires: Oui". Under 2 months: fast breathing, chest indrawing, nasal flaring or grunting ticked.',
        E: '2 to 59 months: "Diarrhée: Oui". 7 days to 2 months: diarrhea ticked on the young-infant form. The newborn form has no diarrhea section.',
        F: '2 to 59 months: "Problèmes d\'oreille: Oui". 7 days to 2 months: pus draining from the ear. Not on the newborn form.',
        G: 'Children counted in row B whose outcome for the visit is R (référé).',
        H1: 'IMCI classification ticked: "Pneumonie grave ou maladie très grave" (2 to 59 months), "Possibilité d\'infection bactérienne grave ou maladie grave" (7 days to 2 months), "Infection bactérienne grave ou maladie grave" (newborn).',
        H2: 'Classification "Pneumonie".', H3: 'Classification "Pas de pneumonie: toux ou rhume".',
        H4: 'Classification "Déshydratation sévère".', H5: 'Classification "Signes évidents de déshydratation".',
        H6: 'Classification "Maladie fébrile très grave".', H7: 'Classification "Anémie sévère".',
        H8: 'Classification malnutrition aiguë sévère ou modérée, avec ou sans complication (2 to 59 months only).',
        H9: '2 to 59 months: "Infections cutanées" (mycoses, autres, gale). Under 2 months: classification "Infection bactérienne locale".',
        H10: '2 to 59 months: "Parasitoses intestinales" under Autres problèmes.',
        H11: 'No IMCI field. Counted from the consultation diagnosis, using the host HMIS mapping for "Eye problem other".',
        H12: '2 to 59 months: "Infections des voies urinaires" under Autres problèmes.',
        H13: 'No IMCI field. Counted from the consultation diagnosis, using the host HMIS mapping for "Tonsillitis (angine)".',
        I1: 'Children with a pneumonia classification (rows H1 or H2) who were dispensed a medicine whose name contains amoxi or erythro that day.',
        I2: 'Children counted in row E who were dispensed both an ORS/SRO product and a zinc product that day.',
        I3: 'Children with outcome R (référé) who were dispensed at least one medicine that day.'
    };
    document.querySelector('[data-p="hmis"] .hz-rp-quick').addEventListener('click', function (e) {
        var b = e.target.closest('button'); if (!b) return;
        var d = new Date(); if (b.dataset.q === 'last') d.setMonth(d.getMonth() - 1, 1);
        $('hzHMonth').value = localISO(d).slice(0, 7); if (RP.adult) runHmisAdult(); else runHmis();
    });
    $('hzHRun').addEventListener('click', function () { if (RP.adult) runHmisAdult(); else runHmis(); });
    function hcell(v, k, c) {
        if (v === 'na') return '<td class="hz-hmis-na" title="Not applicable for this age on the HMIS form"></td>';
        if (v === null || v === undefined) return '<td class="hz-hmis-dash" title="Not captured on the IMCI form for this age"><span class="hz-wl-none">–</span></td>';
        return '<td class="hz-rp-n' + (v ? '' : ' is-zero') + '">' + v + '</td>';
    }
    function runHmis() {
        var m = $('hzHMonth').value;
        if (!/^\d{4}-\d{2}$/.test(m)) return msg($('hzHBody'), 'Choose a month.', true);
        loading($('hzHBody'), 'Counting the IMCI register'); $('hzHKpis').innerHTML = ''; exports.hmis = null; refreshExport(); busy($('hzHRun'), true);
        var label = new Date(m + '-01T00:00:00').toLocaleDateString('en-GB', { month: 'long', year: 'numeric' });
        $('hzHCap').textContent = label;
        getJSON(API_MOD + 'report_hmis.php?month=' + m).then(function (j) {
            var v = j.visits || {};
            $('hzHKpis').innerHTML = kpiHero('Children received', (v.y || 0) + (v.r || 0) + (v.w || 0), 'row A')
                + group('Age column', stat('<7 days', v.y, { dot: 'yellow' }) + stat('7 d – <2 mo', v.r, { dot: 'red' }) + stat('2 – 59 mo', v.w, { dot: 'white' }))
                + (j.visits_no_age ? group('Left out', stat('No usable birth date', j.visits_no_age, { tone: 'warn' })) : '');
            var h = '<table class="hz-rp-t hz-hmis-t"><thead><tr><th class="hz-hmis-lbl"></th>';
            HCOLS.forEach(function (c) { h += '<th>' + esc(c[1]) + '</th>'; });
            h += '</tr></thead><tbody>';
            var csv = [['Row', 'Indicator', '<7 days', '7 days - <2 months', '2 - 59 months']];
            j.rows.forEach(function (r) {
                if (r.head) { h += '<tr class="hz-hmis-head"><td colspan="4"><b>' + esc(r.k) + ')</b> ' + esc(r.label) + (r.fr ? ' <i>/ ' + esc(r.fr) + '</i>' : '') + '</td></tr>'; return; }
                var lbl = (r.n ? '<span class="hz-hmis-n">' + r.n + '</span>' : '<b>' + esc(r.k) + ')</b> ') + esc(r.label) + (r.fr ? ' <i>/ ' + esc(r.fr) + '</i>' : '');
                h += '<tr><td class="hz-hmis-lbl">' + lbl + '</td>' + hcell(r.cells.y) + hcell(r.cells.r) + hcell(r.cells.w) + '</tr>';
                var cv = function (x) { return x === 'na' ? 'n/a' : (x === null ? '' : x); };
                csv.push([r.n ? r.k : r.k, r.label, cv(r.cells.y), cv(r.cells.r), cv(r.cells.w)]);
            });
            $('hzHBody').innerHTML = h + '</tbody></table>';
            if (!j.visits_no_age && !((v.y || 0) + (v.r || 0) + (v.w || 0))) state($('hzHBody'), 'empty', 'No PCIME visits in ' + label, 'Nothing was recorded in the PCIME queue that month, so every row would be zero.');
            $('hzHDefs').innerHTML = '<dl class="hz-hmis-dl">' + j.rows.filter(function (r) { return !r.head; }).map(function (r) { return '<dt>' + esc(r.k) + '</dt><dd>' + esc(HDEFS[r.k] || '') + '</dd>'; }).join('') + '</dl>'
                + '<p class="hz-rp-note">Grey cells are not applicable on the HMIS form. A dash means the IMCI form for that age has no field for it, so nothing can be counted. Age columns follow the form: under 7 days, 7 days to under 2 months (60 days), 2 to 59 months (under 1826 days), by the birth date on file at the visit date.</p>';
            exports.hmis = { file: 'pcime-hmis-section3-' + m + '.csv', rows: csv, title: 'HMIS III. IMCI for children under 5', meta: label };
            refreshExport();
        }).catch(function (e) { state($('hzHBody'), 'err', 'Could not count the register', e.message); })
          .then(function () { busy($('hzHRun'), false); });
    }

    // ---------- HMIS section II, adult queues (api/report_hmis_opd.php) ----------
    /* This renders the government form itself -- Health Center HMIS Reporting
       Form, section II -- block by block, in the form's own order, wording and
       column sets, so a figure can be copied straight across to the paper
       return. A) morbidity summary, B) referrals, C) origin, D) insurance
       status, E) priority health problems 5 years and over, F) eye/ear/oral,
       then the OPD column of the oxygen block in section IX.

       The View toggle switches between:
         form   the sheet exactly as printed -- nothing added, nothing moved
         audit  the same sheet plus the checking columns and rows: totals,
                what hmis.php files today, every diagnosis row against
                patients counted once, and the visits the form has no row for
                (no NC/AC ticked, no outcome, no zone).
       The "as filed" figures come from the host's own HMIS API (app/api/hmis/),
       the same code hmis.php prints, so they are never re-implemented here;
       they are whole-facility by construction and are dimmed while the Where
       toggle is on one queue. */
    var hScope = 'svc', hView = 'form', hLast = null;
    /* Section E row -> the single diags.id the host's HmisModel counts for it */
    var HOST_E = { 1: '101', 2: '218', 3: '348', 4: '394', 5: '54', 6: '12', 7: '10', 8: '202', 9: '178', 10: '332', 11: '374', 12: '275', 13: '6', 14: '30', 15: '391', 16: '103', 17: '401', 18: '49', 19: '293', 20: '335', 21: '186', 22: '189' };
    /* D) the insurer columns as the form prints them, and the Medisoft scheme
       that feeds each. PRIVE -> NON-INSURED is an assumption; anything with no
       column is listed under the table rather than filed in the wrong one. */
    var INS_COLS = ['CBHI', 'RAMA', 'MMI', 'UR', 'RADIANT', 'OLD MUTUAL (UAP)', 'SANLAM', 'BRITAIM', 'EDEN CARE', 'OTHER INSURANCE', 'NON-INSURED'];
    var INS_MAP = { 'MUSA': 'CBHI', 'CBHI': 'CBHI', 'RSSB': 'RAMA', 'RAMA': 'RAMA', 'RAMA-RSSB': 'RAMA', 'MMI': 'MMI', 'UR': 'UR',
                    'RADIANT': 'RADIANT', 'OLD MUTUAL': 'OLD MUTUAL (UAP)', 'OLD MUTUAL (UAP)': 'OLD MUTUAL (UAP)', 'UAP': 'OLD MUTUAL (UAP)',
                    'SANLAM': 'SANLAM', 'BRITAIM': 'BRITAIM', 'BRITAM': 'BRITAIM', 'EDEN CARE': 'EDEN CARE', 'PRIVE': 'NON-INSURED' };
    var D_ROWS = ['OPD cases (New and Old)', 'Hospitalization case', 'Total amount of co-payment',
                  'Total amount of bills submitted during the reporting month', 'Total amount of bills paid at end of the month',
                  'Social case (number of cases)', 'Amount billed for social cases'];

    var hs = $('hzHScope');
    if (hs) hs.addEventListener('click', function (e) {
        var b = e.target.closest('button'); if (!b || b.classList.contains('is-on')) return;
        hScope = b.dataset.s; this.querySelectorAll('button').forEach(function (x) { x.classList.toggle('is-on', x === b); });
        if (exports.hmis) runHmisAdult();
    });
    var hvw = $('hzHView');
    if (hvw) hvw.addEventListener('click', function (e) {
        var b = e.target.closest('button'); if (!b || b.classList.contains('is-on')) return;
        hView = b.dataset.v; this.querySelectorAll('button').forEach(function (x) { x.classList.toggle('is-on', x === b); });
        if (hLast) paintHmisAdult();
    });

    /* ---- form cells ---- */
    function fN(v, cls) {
        cls = 'hz-f-n' + (cls ? ' ' + cls : '');
        if (v === null || v === undefined) return '<td class="' + cls + ' is-na"><span class="hz-wl-none">–</span></td>';
        return '<td class="' + cls + (v ? '' : ' is-zero') + '">' + v + '</td>';
    }
    function fFiled(v, differs) {
        var cls = 'is-filed' + (hScope === 'svc' ? ' is-dim' : '') + (differs ? ' is-differs' : '');
        return fN(v === undefined ? null : v, cls);
    }
    function fBlank(why) { return '<td class="hz-f-n is-blank" title="' + esc(why || 'Not collected by this report') + '"></td>'; }
    function fL(main, sub) { return '<td class="hz-f-l">' + main + (sub && hView === 'audit' ? '<small>' + sub + '</small>' : '') + '</td>'; }
    function fSub(k, title, fr, right) {
        return '<div class="hz-f-sub"><b>' + esc(k) + ')</b> ' + esc(title) + (fr ? ' <i>/ ' + esc(fr) + '</i>' : '')
             + (right ? '<span class="hz-f-sub-r">' + right + '</span>' : '') + '</div>';
    }
    function X(html) { return hView === 'audit' ? html : ''; }          // audit-only cell / row
    function xHead(html) { return hView === 'audit' ? html : ''; }

    function runHmisAdult() {
        var m = $('hzHMonth').value;
        if (!/^\d{4}-\d{2}$/.test(m)) return msg($('hzHBody'), 'Choose a month.', true);
        loading($('hzHBody'), 'Counting the ' + RP.label + ' queue'); $('hzHKpis').innerHTML = ''; exports.hmis = null; refreshExport(); busy($('hzHRun'), true);
        var label = new Date(m + '-01T00:00:00').toLocaleDateString('en-GB', { month: 'long', year: 'numeric' });
        $('hzHCap').textContent = label + ' · ' + (hScope === 'all' ? 'whole facility' : RP.scope);
        var mine = getJSON(API_MOD + 'report_hmis_opd.php?month=' + m + '&scope=' + hScope + '&service=' + RP.service);
        /* the host figures are optional: if they fail the column shows dashes and says so */
        var hostOut = getJSON(API_HOST + 'hmis/outpatient.php?month=' + m).catch(function () { return null; });
        var hostPd  = getJSON(API_HOST + 'hmis/priority-diseases.php?month=' + m).catch(function () { return null; });
        Promise.all([mine, hostOut, hostPd]).then(function (a) {
            hLast = { j: a[0], ho: a[1], hp: a[2], m: m, label: label };
            paintHmisAdult();
        }).catch(function (e) { state($('hzHBody'), 'err', 'Could not count the queue', e.message); })
          .then(function () { busy($('hzHRun'), false); });
    }

    function paintHmisAdult() {
        var j = hLast.j, ho = hLast.ho, hp = hLast.hp, m = hLast.m, label = hLast.label;
        var v = j.visits || {}, o5 = (v.o5_m || 0) + (v.o5_f || 0), u5 = (v.u5_m || 0) + (v.u5_f || 0);
        var cs = j.cases || {}, nc = cs.nc || {}, ac = cs.ac || {}, un = cs.unset || {};
        var ncT = (nc.o5_m || 0) + (nc.o5_f || 0), acT = (ac.o5_m || 0) + (ac.o5_f || 0), unT = (un.o5_m || 0) + (un.o5_f || 0);
        var scopeLbl = j.scope === 'all' ? 'whole facility' : RP.scope;
        var hoNc = ho && ho.outpatient && ho.outpatient.new_cases ? ho.outpatient.new_cases : null;
        var hoAc = ho && ho.outpatient && ho.outpatient.old_cases ? ho.outpatient.old_cases : null;
        var pd = hp && hp.priority_diseases ? hp.priority_diseases : null;

        $('hzHKpis').innerHTML = kpiHero('Visits 5 and over', o5, scopeLbl)
            + group('Case', stat('New', ncT) + stat('Old', acT) + stat('Not ticked', unT, { tone: unT ? 'warn' : '' }))
            + (u5 ? group('Not on this section', stat('Under 5', u5, { tone: 'warn' })) : '')
            + (v.unknown ? group('Left out', stat('No usable birth date or sex', v.unknown, { tone: 'warn' })) : '');

        var csv = [['Section', 'Row', 'Label', 'Under 5 M', 'Under 5 F', '5+ M', '5+ F', 'Total', 'As filed 5+ M', 'As filed 5+ F', 'Note']];
        var filedTag = (ho && hp)
            ? '<span class="hz-f-tag is-filed">As filed by hmis.php' + (hScope === 'svc' ? ' · whole facility' : '') + '</span>'
            : '<span class="hz-badge hz-badge-warning">host figures unavailable</span>';
        var h = '<div class="hz-form">';
        h += '<div class="hz-f-band"><span class="hz-f-num">II.</span> Outpatient Consultations <i>/ Consultations Externes</i>'
           + '<span class="hz-f-band-r">' + esc(label) + ' · ' + esc(scopeLbl) + '</span></div>';

        /* ---------- A ---------- */
        h += fSub('A', 'Outpatient Morbidity summary table', 'Tableau synthétique: Consultations externes',
                  X('<span class="hz-f-tag">checks on</span>') + (hView === 'audit' ? filedTag : ''));
        h += '<table class="hz-f-t hz-f-t-a"><thead>'
           + '<tr><th rowspan="2" class="hz-f-l">Outpatient visits <i>/ Consultations Externes</i></th>'
           + '<th colspan="2">&lt;5 year</th><th colspan="2">5 years and above</th>'
           + xHead('<th rowspan="2" class="hz-f-x">Total</th><th colspan="2" class="hz-f-x is-filed">As filed 5+</th>') + '</tr>'
           + '<tr><th>M</th><th>F</th><th>M</th><th>F</th>' + xHead('<th class="hz-f-x is-filed">M</th><th class="hz-f-x is-filed">F</th>') + '</tr>'
           + '</thead><tbody>';
        function aRow(lbl, sub, c, host, cls) {
            var tot = (c.u5_m || 0) + (c.u5_f || 0) + (c.o5_m || 0) + (c.o5_f || 0);
            h += '<tr' + (cls ? ' class="' + cls + '"' : '') + '>' + fL(lbl, sub)
               + fN(c.u5_m) + fN(c.u5_f) + fN(c.o5_m) + fN(c.o5_f)
               + X('<td class="hz-f-n hz-f-x is-tot">' + tot + '</td>'
                   + (host === false ? '<td class="hz-f-n hz-f-x is-blank"></td><td class="hz-f-n hz-f-x is-blank"></td>'
                                     : fFiled(host ? host.o5_m : null) + fFiled(host ? host.o5_f : null)))
               + '</tr>';
            csv.push(['II-A', '', lbl.replace(/<[^>]+>/g, ''), c.u5_m, c.u5_f, c.o5_m, c.o5_f, tot, host ? host.o5_m : '', host ? host.o5_f : '', (sub || '').replace(/<[^>]+>/g, '')]);
        }
        aRow('New cases (NC) <i>/ Nouveaux cas</i>', 'evaluations_old indicator 2', nc, hoNc);
        aRow('Old cases <i>/ Anciens cas</i>', 'evaluations_old indicator 3', ac, hoAc);
        if (hView === 'audit') aRow('<i>Neither NC nor AC ticked</i>', 'not a row on the form: these visits are missing from what is filed', un, false, 'hz-f-x-row');
        if (hView === 'audit') aRow('<b>All visits</b>', '', v, false, 'hz-f-x-row is-total');
        /* the form puts a Disability sub-head inside the same table, M/F only */
        var dis = j.disability || {};
        h += '<tr class="hz-f-hd"><td class="hz-f-l">Disability</td><td>M</td><td>F</td><td colspan="2"></td>' + xHead('<td colspan="3" class="hz-f-x"></td>') + '</tr>'
           + '<tr>' + fL('Person with disability visited the facility', 'patients.disability')
           + fN((dis.u5_m || 0) + (dis.o5_m || 0)) + fN((dis.u5_f || 0) + (dis.o5_f || 0))
           + '<td class="hz-f-n"></td><td class="hz-f-n"></td>'   /* the form has no 5+ split for disability */
           + X('<td class="hz-f-n hz-f-x is-tot">' + ((dis.u5_m || 0) + (dis.o5_m || 0) + (dis.u5_f || 0) + (dis.o5_f || 0)) + '</td><td class="hz-f-n hz-f-x is-blank"></td><td class="hz-f-n hz-f-x is-blank"></td>')
           + '</tr></tbody></table>';

        /* ---------- B and C, side by side as on the form ---------- */
        var rf = j.referrals || {}, og = (j.origin || {}), oa = og.all || {}, on = og.nc || {};
        h += '<div class="hz-f-2col"><div>';
        h += fSub('B', 'Referrals', 'Transferts');
        h += '<table class="hz-f-t hz-f-t-bc"><thead><tr><th class="hz-f-l"></th><th>Total</th></tr></thead><tbody>'
           + '<tr>' + fL('1. Referred to Hospital <i>/ Référés à l\'hôpital</i>', 'outcome R') + fN(rf.referred) + '</tr>'
           + '<tr>' + fL('2. Counter referrals received <i>/ Contres référés reçues</i>', 'outcome C') + fN(rf.counter) + '</tr>'
           + X('<tr class="hz-f-x-row">' + fL('<i>Outcome not recorded</i>', 'no outcome radio saved for the visit') + fN(rf.outcome_unset) + '</tr>')
           + '</tbody></table></div><div>';
        h += fSub('C', 'Origin of outpatients', 'Origine des patients ambulatoires (OPD)',
                  X('<span class="hz-f-tag">new cases · all visits</span>'));
        h += '<table class="hz-f-t hz-f-t-bc"><thead><tr><th class="hz-f-l"></th><th>' + (hView === 'audit' ? 'New cases' : 'Total') + '</th>' + xHead('<th class="hz-f-x">All visits</th>') + '</tr></thead><tbody>'
           + '<tr>' + fL('1. New cases from the catchment area <i>(zone)</i>', '') + fN(on.zone) + X(fN(oa.zone, 'hz-f-x')) + '</tr>'
           + '<tr>' + fL('2. New cases from out of the catchment area <i>(hors zone)</i>', 'hors zone + hors district') + fN((on.hors_zone || 0) + (on.hors_district || 0)) + X(fN((oa.hors_zone || 0) + (oa.hors_district || 0), 'hz-f-x')) + '</tr>'
           + '<tr>' + fL('3. International patients', 'not captured anywhere in Medisoft') + fN(null) + X(fN(null, 'hz-f-x')) + '</tr>'
           + X('<tr class="hz-f-x-row">' + fL('<i>Zone not recorded at triage</i>', 'vital 8 missing') + fN(on.unset) + fN(oa.unset, 'hz-f-x') + '</tr>')
           + '</tbody></table></div></div>';
        csv.push(['II-B', '1', 'Referred to hospital (outcome R)', '', '', '', '', rf.referred, '', '', '']);
        csv.push(['II-B', '2', 'Counter referrals received (outcome C)', '', '', '', '', rf.counter, '', '', '']);
        csv.push(['II-B', '', 'Outcome not recorded', '', '', '', '', rf.outcome_unset, '', '', '']);
        csv.push(['II-C', '1', 'New cases from the catchment area (zone)', '', '', '', '', on.zone, '', '', 'all visits: ' + oa.zone]);
        csv.push(['II-C', '2', 'New cases from out of the catchment area', '', '', '', '', (on.hors_zone || 0) + (on.hors_district || 0), '', '', 'all visits: ' + ((oa.hors_zone || 0) + (oa.hors_district || 0))]);
        csv.push(['II-C', '', 'Zone not recorded at triage', '', '', '', '', on.unset, '', '', 'all visits: ' + oa.unset]);

        /* ---------- D ---------- */
        var ins = j.insurance || [], byCol = {}, unplaced = [];
        INS_COLS.forEach(function (c) { byCol[c] = 0; });
        ins.forEach(function (x) {
            var key = String(x.scheme || '').trim().toUpperCase(), col = INS_MAP[key];
            if (col) byCol[col] += x.visits; else unplaced.push(x);
        });
        h += fSub('D', 'Health Insurance Status', 'Assurance maladies');
        h += '<table class="hz-f-t hz-f-t-ins"><thead><tr><th class="hz-f-hash"></th><th class="hz-f-l"></th>'
           + INS_COLS.map(function (c) { return '<th>' + esc(c) + '</th>'; }).join('') + '</tr></thead><tbody>';
        D_ROWS.forEach(function (lbl, i) {
            h += '<tr><td class="hz-f-hash">' + (i + 1) + '</td>' + fL(esc(lbl), i === 0 ? 'visits by the scheme on the patient record' : '')
               + INS_COLS.map(function (c) { return i === 0 ? fN(byCol[c]) : fBlank('Not collected by this report'); }).join('') + '</tr>';
        });
        h += '</tbody></table>';
        h += '<p class="hz-f-note">CBHI is filled from MUSA, RAMA from RSSB, NON-INSURED from PRIVE <b>(assumption — confirm)</b>. '
           + (unplaced.length ? 'Not placed in any column, because no column matches the scheme: ' + unplaced.map(function (x) { return esc(x.scheme) + ' ' + x.visits; }).join(', ') + '. ' : '')
           + 'Rows 2 to 7 are amounts and hospitalisation cases, which this report does not count.</p>';
        ins.forEach(function (x) { csv.push(['II-D', '1', 'OPD cases: ' + x.scheme, '', '', '', '', x.visits, '', '', INS_MAP[String(x.scheme).toUpperCase()] ? 'column ' + INS_MAP[String(x.scheme).toUpperCase()] : 'no column on the form']); });

        /* ---------- E ---------- */
        var er = j.e_rows || [];
        h += fSub('E', 'New cases of priority health problems in OPD (not including <5 years)', 'Nouveaux cas de maladies (Consultation pour enfants <5 ans voir PECIME)',
                  '<span class="hz-f-tag">5 Year and Above</span>' + (hView === 'audit' ? filedTag : ''));
        h += '<table class="hz-f-t hz-f-t-e"><thead><tr><th class="hz-f-hash" rowspan="' + (hView === 'audit' ? 2 : 1) + '">#</th>'
           + '<th class="hz-f-l" rowspan="' + (hView === 'audit' ? 2 : 1) + '">Diagnosis <i>/ Diagnostique</i></th>'
           + '<th class="hz-f-icd" rowspan="' + (hView === 'audit' ? 2 : 1) + '">ICD-11</th>'
           + (hView === 'audit'
                ? '<th colspan="2">Patients</th><th colspan="2" class="hz-f-x">Diagnosis rows</th><th colspan="2" class="hz-f-x is-filed">As filed</th></tr>'
                  + '<tr><th>M</th><th>F</th><th class="hz-f-x">M</th><th class="hz-f-x">F</th><th class="hz-f-x is-filed">M</th><th class="hz-f-x is-filed">F</th></tr>'
                : '<th>M</th><th>F</th></tr>')
           + '</thead><tbody>';
        er.forEach(function (r) {
            var hid = HOST_E[r.n], hvf = pd && hid && pd[hid] ? pd[hid] : null;
            /* a difference is only meaningful against the same population: the host is facility-wide */
            var differs = (j.scope === 'all' && hvf && r.mapped && ((hvf.o5_m !== r.rows_m) || (hvf.o5_f !== r.rows_f)));
            var sub = (r.mapped ? 'diags ' + r.ids.join(', ') : 'no Medisoft diagnosis for this row')
                    + (hid ? ' · filed from ' + hid : ' · not on the hmis.php form')
                    + (r.under5 ? ' · ' + r.under5 + ' under 5 excluded' : '');
            h += '<tr' + (differs ? ' class="hz-f-differs"' : '') + '><td class="hz-f-hash">' + r.n + '.</td>'
               + fL(esc(r.label) + (r.fr ? ' <i>/ ' + esc(r.fr) + '</i>' : ''), sub)
               + '<td class="hz-f-icd"></td>'
               + (r.mapped ? fN(r.m) + fN(r.f) : '<td class="hz-f-n is-na" colspan="2" title="No Medisoft diagnosis is mapped to this row"><span class="hz-wl-none">–</span></td>')
               + X((r.mapped ? fN(r.rows_m, 'hz-f-x is-sec') + fN(r.rows_f, 'hz-f-x is-sec') : '<td class="hz-f-n hz-f-x is-na" colspan="2"></td>')
                   + (hid ? fFiled(hvf ? hvf.o5_m : null, differs) + fFiled(hvf ? hvf.o5_f : null, differs)
                          : '<td class="hz-f-n hz-f-x is-blank"></td><td class="hz-f-n hz-f-x is-blank"></td>'))
               + '</tr>';
            csv.push(['II-E', r.n, r.label, '', '', r.mapped ? r.m : '', r.mapped ? r.f : '', r.mapped ? r.m + r.f : '', hvf ? hvf.o5_m : '', hvf ? hvf.o5_f : '',
                      (r.mapped ? 'diagnosis rows M ' + r.rows_m + ' F ' + r.rows_f : 'no Medisoft diagnosis') + (r.under5 ? '; under 5 excluded: ' + r.under5 : '')]);
        });
        var eSum = er.reduce(function (a, r) { return { m: a.m + (r.mapped ? r.m : 0), f: a.f + (r.mapped ? r.f : 0) }; }, { m: 0, f: 0 });
        h += X('<tr class="hz-f-x-row is-total"><td class="hz-f-hash"></td>' + fL('<b>All rows above</b>', 'a patient with two of these diagnoses is counted in each')
               + '<td class="hz-f-icd"></td>' + fN(eSum.m) + fN(eSum.f) + '<td class="hz-f-n hz-f-x" colspan="4"></td></tr>');
        h += '</tbody></table>';
        h += '<p class="hz-f-note">Under-5 cases belong to section III (PCIME) and are left out, as the form says. '
           + (hView === 'audit'
                ? '<b>Patients</b> counts a patient once in the month; <b>diagnosis rows</b> counts every row, revisits included, which is how hmis.php counts; <b>as filed</b> is hmis.php\'s own figure for the month.'
                : 'A dash is a row no Medisoft diagnosis is mapped to.') + '</p>';

        /* ---------- F ---------- */
        var fr = j.f_rows || [], FK = { a: 'Eye diseases', b: 'Diseases of the ear <i>/ Maladies de l\'oreille</i>', c: 'Oral and dental problems' }, lastK = '';
        h += fSub('F', 'Eye, oral and ear diseases', null, '<span class="hz-f-tag">New cases</span>');
        h += '<table class="hz-f-t hz-f-t-f"><thead>'
           + '<tr><th class="hz-f-hash" rowspan="2"></th><th class="hz-f-l" rowspan="2"></th><th class="hz-f-icd" rowspan="2">ICD-11</th>'
           + '<th colspan="2">0-19 yrs</th><th colspan="2">20-39 yrs</th><th colspan="2">&ge; 40 Yrs</th>' + xHead('<th rowspan="2" class="hz-f-x">Total</th>') + '</tr>'
           + '<tr><th>M</th><th>F</th><th>M</th><th>F</th><th>M</th><th>F</th></tr></thead><tbody>';
        fr.forEach(function (r) {
            if (r.k !== lastK) {
                lastK = r.k;
                h += '<tr class="hz-f-hd"><td class="hz-f-hash">' + esc(r.k) + '</td><td class="hz-f-l" colspan="' + (hView === 'audit' ? 9 : 8) + '">' + FK[r.k] + '</td></tr>';
            }
            var c = r.cells || {}, tot = (c.b1_m || 0) + (c.b1_f || 0) + (c.b2_m || 0) + (c.b2_f || 0) + (c.b3_m || 0) + (c.b3_f || 0);
            h += '<tr><td class="hz-f-hash">' + r.n + '</td>'
               + fL(esc(r.label) + (r.fr ? ' <i>/ ' + esc(r.fr) + '</i>' : ''), 'diags ' + r.ids.join(', '))
               + '<td class="hz-f-icd"></td>'
               + fN(c.b1_m) + fN(c.b1_f) + fN(c.b2_m) + fN(c.b2_f) + fN(c.b3_m) + fN(c.b3_f)
               + X('<td class="hz-f-n hz-f-x is-tot">' + tot + '</td>') + '</tr>';
            csv.push(['II-F ' + r.k, r.n, r.label, '', '', '', '', [c.b1_m, c.b1_f, c.b2_m, c.b2_f, c.b3_m, c.b3_f].join(' / '), '', '', '0-19 M/F, 20-39 M/F, 40+ M/F']);
        });
        h += '</tbody></table>';
        h += '<p class="hz-f-note">Age at the visit date, each patient counted once in the month. This section is not on the host\'s hmis.php, so there is nothing to compare it with.</p>';
        h += '</div>';   /* end sheet */

        /* ---------- IX, oxygen block, OPD column ---------- */
        var ox = j.oxygen || {};
        h += '<div class="hz-form">'
           + '<div class="hz-f-band"><span class="hz-f-num">IX.</span> Management with Oxygen <i>/ OPD column</i><span class="hz-f-band-r">' + esc(label) + ' · ' + esc(scopeLbl) + '</span></div>'
           + '<table class="hz-f-t hz-f-t-bc"><thead><tr><th class="hz-f-l"></th><th>OPD</th></tr></thead><tbody>'
           + '<tr>' + fL('3. Patients screened with pulse oximetry', 'visits with an SpO₂ reading at triage (vital 20)') + fN(ox.screened) + '</tr>'
           + '<tr>' + fL('4. Patients diagnosed (confirmed) with hypoxemia <i>(SPO2&lt;90)</i>', 'SpO₂ below 90 % at triage') + fN(ox.hypoxemia) + '</tr>'
           + '</tbody></table>'
           + '<p class="hz-f-note">An SpO₂ under 90 % at triage is a reading, not a confirmed diagnosis; the form asks for confirmed cases. Rows 1, 2 and 5 of that block are about admission and referral, which this report does not count.</p>'
           + '</div>';
        csv.push(['IX', '3', 'Patients screened with pulse oximetry (OPD)', '', '', '', '', ox.screened, '', '', '']);
        csv.push(['IX', '4', 'SpO2 < 90 at triage (OPD)', '', '', '', '', ox.hypoxemia, '', '', '']);

        $('hzHBody').innerHTML = h;
        if (!o5 && !u5 && !v.unknown) state($('hzHBody'), 'empty', 'No visits in ' + label, 'Nothing was recorded in the ' + (j.scope === 'all' ? 'facility' : RP.label + ' queue') + ' that month, so every figure would be zero.');
        $('hzHDefs').innerHTML = '<dl class="hz-hmis-dl">'
            + '<dt>Visit</dt><dd>A patient in the ' + esc(RP.label) + ' queue that day (clientts, service ' + RP.service + '), or in any queue when the whole facility is chosen. Age at the visit date; 5 and above means 1826 days or more, the host\'s own cut-off. A patient whose birth date or sex cannot be read is counted under "left out", never in a column.</dd>'
            + '<dt>A</dt><dd>The NC or AC radio saved for that visit (evaluations_old indicator 2 or 3, last click wins), exactly what hmis.php counts; the difference is that hmis.php counts every service and only birth dates written with two-digit day and month. The checks view adds the visits with neither ticked.</dd>'
            + '<dt>B</dt><dd>Outcome R (référé) and C (contre-référé) saved on the consultation page. The form\'s "referred to hospital" and "counter referrals received" have no other field in Medisoft.</dd>'
            + '<dt>C</dt><dd>The Zone / HZ / HD radio at triage (vital 8), for new cases as the form asks. Nothing in Medisoft records an international patient.</dd>'
            + '<dt>D</dt><dd>Visits by the insurance scheme on the patient record (patients.insurance_id), placed in the form\'s columns by the mapping printed under the table. Amounts and hospitalisation cases are not counted here.</dd>'
            + '<dt>E</dt><dd>Diagnoses saved on a visit in scope (diag_client, deleted rows ignored), patient aged 5 or more at the visit, each patient counted once in the month. The checks view adds every diagnosis row (revisits included, which is how hmis.php counts) and hmis.php\'s own filed figure, from its API: one diagnosis id per row, whole facility, and its 2-digit birth-date rule. Rows where those two disagree are outlined when the whole facility is selected; the usual causes are the extra diagnosis ids mapped here (for example urinary tract infection, ids 384 and 551, which hmis.php does not count) and diagnoses saved outside any queue.</dd>'
            + '<dt>F</dt><dd>Same source as E, in the form\'s three age bands at the visit date.</dd>'
            + '<dt>IX</dt><dd>SpO₂ recorded at triage (vital 20).</dd>'
            + '</dl><p class="hz-rp-note">Empty grey cells are on the form but not collected by this report. A dash is a figure Medisoft cannot produce. Nothing here is written anywhere: hmis.php still files what it files.</p>';
        exports.hmis = { file: RP.file + '-hmis-section2-' + m + (j.scope === 'all' ? '-facility' : '') + '.csv', rows: csv,
                         title: 'HMIS II. Outpatient consultations, 5 years and above', meta: label + ' · ' + scopeLbl };
        refreshExport();
    }

    function ageSexHead(first) {
        return '<thead><tr><th rowspan="2">' + first + '</th><th colspan="3" class="hz-rp-u5">Under 5 years</th><th colspan="2">5 years and over</th><th rowspan="2">Total</th></tr>'
             + '<tr><th class="hz-rp-u5">M</th><th class="hz-rp-u5">F</th><th class="hz-rp-u5">All</th><th>M</th><th>F</th></tr></thead>';
    }
    function ageSexRow(label, r, cls) {
        var u5 = (r.u5_m || 0) + (r.u5_f || 0), tot = (typeof r.total === 'number') ? r.total : u5 + (r.o5_m || 0) + (r.o5_f || 0);
        var unk = r.unknown ? '<br><small title="Rows whose patient has no usable birth date or sex">' + r.unknown + ' without age/sex</small>' : '';
        return '<tr' + (cls ? ' class="' + cls + '"' : '') + '><td>' + label + '</td><td class="hz-rp-u5">' + num(r.u5_m) + '</td><td class="hz-rp-u5">' + num(r.u5_f) + '</td><td class="hz-rp-u5"><b>' + num(u5) + '</b></td><td>' + num(r.o5_m) + '</td><td>' + num(r.o5_f) + '</td><td><b>' + num(tot) + '</b>' + unk + '</td></tr>';
    }
    // ---------- By diagnosis ----------
    var xScope = RP.adult ? 'svc' : 'pcmi', xInd = [], xChips = [], xLast = null, xSugTimer = null, xCsvHead = null, xMeta = null;
    $('hzXScope').addEventListener('click', function (e) {
        var b = e.target.closest('button'); if (!b || b.classList.contains('is-on')) return;
        xScope = b.dataset.s; this.querySelectorAll('button').forEach(function (x) { x.classList.toggle('is-on', x === b); });
        if (exports.diag) runDiag();
    });
    $('hzXMode').addEventListener('click', function (e) {
        var b = e.target.closest('button'); if (!b || b.classList.contains('is-on')) return;
        this.querySelectorAll('button').forEach(function (x) { x.classList.toggle('is-on', x === b); });
        document.querySelectorAll('.hz-rp-pick-body').forEach(function (d) { d.hidden = d.dataset.m !== b.dataset.m; });
        if (b.dataset.m === 'ind') { xChips = []; renderChips(); } else { $('hzXInd').value = ''; $('hzXIndHint').textContent = 'Each indicator counts the Medisoft diagnoses mapped to it in the HMIS return.'; }
        $('hzXSug').hidden = true; syncRun();
        if (b.dataset.m === 'dx') $('hzXSearch').focus();
    });
    getJSON(API_MOD + 'report_diag.php?action=indicators').then(function (j) {
        xInd = j.rows || [];
        var sel = $('hzXInd'); sel.innerHTML = '<option value="">Choose an HMIS indicator…</option>';
        xInd.forEach(function (r) { var o = document.createElement('option'); o.value = r.name; o.textContent = r.name + ' (' + r.diag_ids.length + ')'; sel.appendChild(o); });
    }).catch(function (e) { $('hzXInd').innerHTML = '<option value="">Indicators unavailable</option>'; $('hzXIndHint').textContent = e.message; });
    $('hzXInd').addEventListener('change', function () {
        var v = this.value;
        if (v) { xChips = []; renderChips(); var r = xInd.filter(function (x) { return x.name === v; })[0]; $('hzXIndHint').textContent = r ? 'Counts the ' + r.diag_ids.length + ' Medisoft diagnos' + (r.diag_ids.length === 1 ? 'is' : 'es') + ' mapped to this indicator.' : ''; }
        else $('hzXIndHint').textContent = 'Each indicator counts the Medisoft diagnoses mapped to it in the HMIS return.';
        syncRun();
    });
    function syncRun() { $('hzXRun').disabled = !($('hzXInd').value || xChips.length); }
    function renderChips() {
        $('hzXChips').innerHTML = xChips.map(function (c) { return '<span class="hz-rp-chip">' + esc(c.english || c.french) + ' <button type="button" data-id="' + c.id + '" aria-label="Remove">&times;</button></span>'; }).join('');
        $('hzXDxHint').textContent = xChips.length ? xChips.length + ' diagnos' + (xChips.length === 1 ? 'is' : 'es') + ' selected.' : 'Add as many as you need; they are counted separately and totalled.';
        syncRun();
    }
    $('hzXChips').addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; xChips = xChips.filter(function (c) { return String(c.id) !== b.dataset.id; }); renderChips(); });
    $('hzXSearch').addEventListener('input', function () {
        var q = this.value.trim(); clearTimeout(xSugTimer);
        if (q.length < 2) { $('hzXSug').hidden = true; return; }
        xSugTimer = setTimeout(function () {
            getJSON(API_MOD + 'report_diag.php?action=search&q=' + encodeURIComponent(q)).then(function (j) {
                var rows = (j.rows || []).filter(function (r) { return !xChips.some(function (c) { return c.id === Number(r.id); }); });
                if (!rows.length) { $('hzXSug').innerHTML = '<div class="hz-rp-dxnone">No diagnosis matches</div>'; $('hzXSug').hidden = false; return; }
                $('hzXSug').innerHTML = rows.map(function (r) { return '<button type="button" data-id="' + r.id + '" data-en="' + esc(r.english) + '" data-fr="' + esc(r.french) + '"><b>' + esc(r.english) + '</b>' + (r.french && r.french !== r.english ? ' <small>' + esc(r.french) + '</small>' : '') + '</button>'; }).join('');
                $('hzXSug').hidden = false;
            }).catch(function () { $('hzXSug').hidden = true; });
        }, 180);
    });
    $('hzXSug').addEventListener('click', function (e) {
        var b = e.target.closest('button'); if (!b) return;
        xChips.push({ id: Number(b.dataset.id), english: b.dataset.en, french: b.dataset.fr });
        $('hzXInd').value = ''; $('hzXIndHint').textContent = '';
        $('hzXSearch').value = ''; $('hzXSug').hidden = true; renderChips(); $('hzXSearch').focus();
    });
    document.addEventListener('click', function (e) { if (!e.target.closest('.hz-rp-pick-body')) $('hzXSug').hidden = true; });
    $('hzXSearch').addEventListener('keydown', function (e) { if (e.key === 'Escape') { $('hzXSug').hidden = true; this.blur(); } });
    $('hzXRun').addEventListener('click', runDiag);
    function runDiag() {
        var from = $('hzXFrom').value, to = $('hzXTo').value;
        if (!from || !to) return msg($('hzXBody'), 'Choose both dates.', true);
        if (from > to) return msg($('hzXBody'), 'The start date is after the end date.', true);
        var q = 'action=counts&date_from=' + from + '&date_to=' + to + '&scope=' + xScope + (xScope === 'svc' ? '&service=' + RP.service : '');
        var ind = $('hzXInd').value;
        if (ind) q += '&indicator=' + encodeURIComponent(ind); else q += '&ids=' + xChips.map(function (c) { return c.id; }).join(',');
        loading($('hzXBody'), 'Counting'); $('hzXKpis').innerHTML = ''; $('hzXPatWrap').hidden = true; exports.diag = null; refreshExport();
        $('hzXCaption').textContent = 'Running…'; $('hzXCap').textContent = ''; busy($('hzXRun'), true);
        (function () { var i = $('hzXFind'); if (i.value) { i.value = ''; i.dispatchEvent(new Event('input')); } })();
        getJSON(API_MOD + 'report_diag.php?' + q).then(function (j) { renderDiag(j, ind); })
            .catch(function (e) { state($('hzXBody'), 'err', 'Could not count', e.message); $('hzXCaption').textContent = 'Failed'; })
            .then(function () { busy($('hzXRun'), false); syncRun(); });
    }
    function renderDiag(j, ind) {
        xLast = j;
        var rows = j.rows || [], sum = { u5_m: 0, u5_f: 0, o5_m: 0, o5_f: 0, total: 0, unknown: 0 }, total = 0, unknown = 0;
        rows.forEach(function (r) { total += r.total; unknown += r.unknown; ['u5_m', 'u5_f', 'o5_m', 'o5_f', 'total', 'unknown'].forEach(function (k) { sum[k] += r[k]; }); });
        var period = fmtD(j.date_from) + ' to ' + fmtD(j.date_to), scopeLbl = j.scope === 'all' ? 'whole facility' : RP.scope + ' only';
        var what = ind ? ind : rows.length + ' diagnos' + (rows.length === 1 ? 'is' : 'es');
        $('hzXCaption').innerHTML = '<b>' + esc(what) + '</b>'; $('hzXCap').textContent = period + ' · ' + scopeLbl;
        $('hzXKpis').innerHTML = kpiHero('Cases', total, scopeLbl)
            + group('Age', stat('Under 5', sum.u5_m + sum.u5_f) + stat('5 and over', sum.o5_m + sum.o5_f))
            + group('Sex', stat('Boys / men', sum.u5_m + sum.o5_m) + stat('Girls / women', sum.u5_f + sum.o5_f))
            + (unknown ? group('Incomplete', stat('Age or sex unknown', unknown, { tone: 'warn' })) : '');
        if (!rows.length) { state($('hzXBody'), 'empty', 'Nothing to count', 'None of the chosen diagnoses exist in this Medisoft.'); return; }
        if (!total) { state($('hzXBody'), 'empty', 'No cases in this period', 'The diagnoses exist but were not recorded between these dates. Try a wider period, or the whole facility.'); return; }
        var h = '<table class="hz-rp-t hz-rp-t-num">' + ageSexHead('Diagnosis') + '<tbody>';
        rows.forEach(function (r) {
            var lbl = '<button type="button" class="hz-rp-dxbtn" data-id="' + r.id + '">' + esc(r.english) + '</button>' + (r.french && r.french !== r.english ? '<br><small class="hz-muted">' + esc(r.french) + '</small>' : '');
            h += ageSexRow(lbl, r);
        });
        if (rows.length > 1) h += ageSexRow('Total', sum, 'is-total');
        $('hzXBody').innerHTML = h + '</tbody></table>';
        var csv = [['Diagnosis ID', 'Diagnosis', 'French', 'Under5 M', 'Under5 F', 'Under5 total', 'Over5 M', 'Over5 F', 'Total', 'Unknown age/sex']];
        rows.forEach(function (r) { csv.push([r.id, r.english, r.french, r.u5_m, r.u5_f, r.u5_m + r.u5_f, r.o5_m, r.o5_f, r.total, r.unknown]); });
        xCsvHead = csv; xMeta = { period: period, scope: scopeLbl, total: total, ind: ind, from: j.date_from, to: j.date_to };
        renderDiagPatients(null);
    }
    function buildDiagCsv(list, q) {
        if (!xCsvHead || !xMeta) return;
        var names = {}; ((xLast && xLast.rows) || []).forEach(function (r) { names[r.id] = r.english; });
        var csv = xCsvHead.slice();
        csv.push([]); csv.push(['Date', 'Patient ID', 'Name', 'Sex', 'Birth date', 'Age (days)', 'Diagnosis ID', 'Diagnosis']);
        list.forEach(function (p) { csv.push([p.date, p.client_id, p.name, p.sex, p.dob, p.age_days, p.diag_id, names[p.diag_id] || '']); });
        exports.diag = {
            file: RP.file + '-diagnosis-' + xMeta.from + '_' + xMeta.to + (q ? '-filtered' : '') + '.csv',
            rows: csv, title: 'Cases by diagnosis' + (xMeta.ind ? ': ' + xMeta.ind : ''),
            meta: xMeta.period + ', ' + xMeta.scope + ' · ' + xMeta.total + ' cases'
                + ', ' + list.length + ' patient' + (list.length === 1 ? '' : 's') + ' listed'
                + (q ? ' · filtered on \u201c' + q + '\u201d' : '')
        };
        refreshExport();
    }
    $('hzXBody').addEventListener('click', function (e) { var b = e.target.closest('.hz-rp-dxbtn'); if (b) renderDiagPatients(Number(b.dataset.id)); });
    $('hzXPatAll').addEventListener('click', function () { renderDiagPatients(null); });
    var xDiagId = null;
    function renderDiagPatients(diagId) {
        if (!xLast) return;
        if (diagId !== undefined) xDiagId = diagId; else diagId = xDiagId;
        var names = {}; (xLast.rows || []).forEach(function (r) { names[r.id] = r.english; });
        var all = (xLast.patients || []).filter(function (p) { return diagId === null || p.diag_id === diagId; });
        var q = $('hzXFind').value.trim(), ts = terms(q);
        var list = ts.length ? all.filter(function (p) {
            return hit(norm([p.name, p.registered_name, '#' + p.client_id, p.client_id, p.sex, ageLbl(p.age_days), p.date, fmtD(p.date), names[p.diag_id] || ''].join(' ')), ts);
        }) : all;
        $('hzXPatWrap').hidden = false; $('hzXPatAll').hidden = diagId === null;
        $('hzXFindWrap').hidden = !all.length;
        $('hzXPatCap').innerHTML = '<b>' + list.length + '</b>' + (ts.length ? ' of ' + all.length : '') + ' patient' + (all.length === 1 ? '' : 's')
            + (diagId !== null ? ' with ' + esc(names[diagId] || diagId) : '')
            + (xLast.truncated ? ' <small class="hz-muted">(first 500 shown; the CSV has the same)</small>' : '');
        buildDiagCsv(list, q);
        if (!list.length) { state($('hzXPat'), 'empty', ts.length ? 'No patient matches \u201c' + q + '\u201d' : 'No patients for this selection'); return; }
        var h = '<table class="hz-rp-t"><thead><tr><th>Date</th><th>Patient</th><th>Sex</th><th>Age</th><th>Diagnosis</th><th></th></tr></thead><tbody>';
        list.forEach(function (p) {
            h += '<tr><td class="hz-rp-nowrap">' + esc(fmtD(p.date)) + '</td><td>' + (RP.adult ? '' : dot(bandOf(p.age_days))) + ' <b>' + esc(p.name) + '</b> <small class="hz-muted">#' + p.client_id + '</small></td><td>' + n(p.sex) + '</td><td>' + n(ageLbl(p.age_days)) + '</td><td>' + esc(names[p.diag_id] || p.diag_id) + '</td>'
               + '<td class="hz-rp-nowrap"><a class="hz-btn hz-btn-sm" href="' + RP.worklist + '&date=' + esc(p.date) + '">Worklist that day</a></td></tr>';
        });
        $('hzXPat').innerHTML = h + '</tbody></table>';
    }

    wireFind('hzDFind', paintDaily);
    wireFind('hzXFind', function () { renderDiagPatients(); });
    document.addEventListener('keydown', function (e) {
        if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
        var t = e.target;
        if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.tagName === 'SELECT' || t.isContentEditable)) return;
        var box = document.querySelector('.hz-rp-panel:not([hidden]) .hz-rp-find:not([hidden]) .hz-wl-search');
        if (box) { box.focus(); box.select(); e.preventDefault(); }
    });
    state($('hzDBody'), 'idle', 'Choose a period, then run', 'The register lists every ' + RP.label + ' visit with vitals, diagnosis, medicines and outcome.');
    state($('hzHBody'), 'idle', 'Choose a month, then run', RP.adult ? 'Fills HMIS section II for 5 years and over: new and old cases, referrals, origin, insurance, priority diseases and eye/ear/oral diseases.' : 'Fills HMIS section III: children received, danger signs, classifications and treatment, by age column.');
    state($('hzXBody'), 'idle', 'Choose what to count, then run', 'Pick an HMIS indicator, or search for the diagnoses you want.');
    // ---------- Mental health register (service 11 only). No HMIS section. ----------
    var mRows = [], mFrom = '', mTo = '', mAvail = true;
    var MH_ITEM9 = 'Item 9 is positive. The wording of this flag is pending clinical approval (decision D4).';
    function mhKnown(v) {
        if (!mAvail) return '<span class="hz-wl-none" title="The programme record could not be read">not known</span>';
        return n(v);
    }
    function runMental() {
        var from = $('hzMFrom').value, to = $('hzMTo').value;
        if (!from || !to) return msg($('hzMBody'), 'Choose both dates.', true);
        if (from > to) return msg($('hzMBody'), 'The start date is after the end date.', true);
        loading($('hzMBody'), 'Reading the mental health register'); exports.mental = null; refreshExport();
        $('hzMCaption').textContent = 'Running…'; busy($('hzMRun'), true);
        var qs = '?service=' + RP.service + '&date_from=' + from + '&date_to=' + to;
        Promise.all([getJSON(API_MOD + 'report_register.php' + qs), getJSON(API_MOD + 'mh_register.php' + qs)])
            .then(function (res) {
                var j = res[0], d = res[1];
                if (j.status !== 'success') throw new Error(j.message || 'Register failed');
                if (d.status !== 'success') throw new Error(d.message || 'Mental health register failed');
                var mh = d.rows || {};
                mAvail = !!d.available;
                mRows = (j.rows || []).map(function (r) {
                    ['diagnosis', 'diagnosis_sec', 'medicines'].forEach(function (k) { if (!Array.isArray(r[k])) r[k] = []; });
                    r.mh = mh[r.client_id + '|' + r.date] || null;
                    return r;
                });
                mFrom = from; mTo = to;
                paintMental();
            })
            .catch(function (e) { state($('hzMBody'), 'err', 'Could not load the mental health register', e.message + '. Nothing is shown rather than a partial list.'); $('hzMCaption').textContent = 'Failed'; })
            .then(function () { busy($('hzMRun'), false); });
    }
    function paintMental() {
        var period = mFrom === mTo ? fmtD(mFrom) : fmtD(mFrom) + ' to ' + fmtD(mTo);
        if (!mRows.length) {
            $('hzMCaption').innerHTML = '<b>0</b> visits · ' + esc(period);
            state($('hzMBody'), 'empty', 'No mental health visits in this period', 'Nothing was recorded in the ' + RP.label + ' queue between these dates.');
            exports.mental = null; refreshExport(); return;
        }
        $('hzMCaption').innerHTML = '<b>' + mRows.length + '</b> visits · ' + esc(period)
            + (mAvail ? '' : ' · <span class="hz-badge hz-badge-warning" title="The mental health tables could not be read">programme record not known</span>');
        var h = '<table class="hz-rp-t hz-rp-t-reg"><thead><tr><th>#</th><th>Date</th><th>Patient</th><th>New / FU</th><th>Classification</th><th>Diagnosis</th><th>PHQ-9</th><th>Severity</th><th>Treatment</th><th>Medicines</th><th>Next appointment</th><th>Outcome</th><th>Programme</th></tr></thead><tbody>';
        mRows.forEach(function (r, i) {
            var x = r.mh;
            var kind = !x ? mhKnown('') : (x.kind === 'followup' ? 'Follow-up' : (x.kind === 'initial' ? 'Initial' : mhKnown('')));
            var phq = !x || !mAvail ? mhKnown('') : (typeof x.phq_total === 'number' ? '<span class="hz-rp-n">' + x.phq_total + '</span>' + (x.item9_positive === 1 ? ' <span class="hz-badge hz-badge-danger" title="' + esc(MH_ITEM9) + '">Item 9</span>' : '') : n(''));
            var meds = r.medicines.map(function (m) { return esc(m.description) + (m.quantity ? ' <small>×' + esc(m.quantity) + '</small>' : ''); }).join('<br>');
            var oc = r.outcome ? '<span class="hz-rp-oc is-' + r.outcome + '">' + esc(OUT[r.outcome] || r.outcome) + '</span>' : n('');
            h += '<tr><td class="hz-rp-n">' + (i + 1) + '</td><td class="hz-rp-nowrap">' + esc(fmtD(r.date)) + '</td>'
               + '<td><span class="hz-rp-kid">' + esc(r.name) + '</span><span class="hz-rp-kid-id">#' + r.client_id + '</span></td>'
               + '<td class="hz-rp-nowrap">' + (typeof kind === 'string' && kind.indexOf('<') === 0 ? kind : esc(kind)) + '</td>'
               + '<td>' + (!x ? mhKnown('') : mhKnown(x.classification)) + '</td>'
               + '<td>' + (r.diagnosis.length ? esc(r.diagnosis.map(function (d) { return d.name; }).join('; ')) : n('')) + '</td>'
               + '<td class="hz-rp-nowrap">' + phq + '</td>'
               + '<td>' + (!x ? mhKnown('') : mhKnown(x.phq_severity)) + '</td>'
               + '<td>' + (!x ? mhKnown('') : mhKnown(x.treatment_type)) + '</td>'
               + '<td>' + clampHtml(meds, r.medicines.map(function (m) { return m.description; }).join('; ')) + '</td>'
               + '<td class="hz-rp-nowrap">' + (!x ? mhKnown('') : (x.next_rdv ? esc(fmtD(x.next_rdv)) : n(''))) + '</td>'
               + '<td class="hz-rp-nowrap">' + oc + '</td>'
               + '<td>' + (!x ? mhKnown('') : mhKnown(x.programme_status)) + '</td></tr>';
        });
        $('hzMBody').innerHTML = h + '</tbody></table>';
        var csv = [['#', 'Date', 'Patient ID', 'Name', 'New / follow-up', 'Classification', 'Diagnosis', 'PHQ-9 total', 'PHQ-9 severity', 'Item 9', 'Treatment type', 'Medicines', 'Next appointment', 'Outcome', 'Programme status']];
        mRows.forEach(function (r, i) {
            var x = r.mh || {};
            csv.push([i + 1, r.date, r.client_id, r.name,
                mAvail ? (x.kind === 'followup' ? 'follow-up' : (x.kind || '')) : '',
                mAvail ? (x.classification || '') : '',
                r.diagnosis.map(function (d) { return d.name; }).join('; '),
                mAvail && typeof x.phq_total === 'number' ? x.phq_total : '',
                mAvail ? (x.phq_severity || '') : '',
                mAvail ? (x.item9_positive === 1 ? 'positive' : (x.item9_positive === 0 ? 'no' : '')) : '',
                mAvail ? (x.treatment_type || '') : '',
                r.medicines.map(function (m) { return m.description + (m.quantity ? ' x' + m.quantity : ''); }).join('; '),
                mAvail ? (x.next_rdv || '') : '',
                r.outcome ? OUT[r.outcome] : '',
                mAvail ? (x.programme_status || '') : '']);
        });
        exports.mental = { file: RP.file + '-mental-register-' + mFrom + (mFrom === mTo ? '' : '_' + mTo) + '.csv', rows: csv,
            title: RP.label + ' mental health register', meta: 'Service ' + RP.label + ' · ' + period + ' · ' + mRows.length + ' visit' + (mRows.length === 1 ? '' : 's') + (mAvail ? '' : ' · programme record not known') };
        refreshExport();
    }
    if (RP.mental) {
        $('hzMRun').addEventListener('click', runMental);
        state($('hzMBody'), 'idle', 'Choose a period, then run', 'The register lists every ' + RP.label + ' visit with the programme record beside the diagnosis, medicines and outcome.');
    }

    var eRows = [], eFrom = '', eTo = '', eAvail = true;
    function eyeCell(x, field) {
        if (!eAvail) return '<span class="hz-wl-none" title="The eye record could not be read">not known</span>';
        if (!x || x[field] === null || x[field] === undefined || x[field] === '') return n('');
        return esc(x[field]);
    }
    function runEye() {
        var from = $('hzEFrom').value, to = $('hzETo').value;
        if (!from || !to) return msg($('hzEBody'), 'Choose both dates.', true);
        if (from > to) return msg($('hzEBody'), 'The start date is after the end date.', true);
        loading($('hzEBody'), 'Reading the eye register'); exports.eye = null; refreshExport();
        $('hzECaption').textContent = 'Running…'; busy($('hzERun'), true);
        var qs = '?service=' + RP.service + '&date_from=' + from + '&date_to=' + to;
        Promise.all([getJSON(API_MOD + 'report_register.php' + qs), getJSON(API_MOD + 'eye_register.php' + qs)])
            .then(function (res) {
                var j = res[0], d = res[1];
                if (j.status !== 'success') throw new Error(j.message || 'Register failed');
                if (d.status !== 'success') throw new Error(d.message || 'Eye register failed');
                var eye = d.rows || {};
                eAvail = !!d.available;
                eRows = (j.rows || []).map(function (r) {
                    if (!Array.isArray(r.diagnosis)) r.diagnosis = [];
                    r.eye = eye[r.client_id + '|' + r.date] || null;
                    return r;
                });
                eFrom = from; eTo = to;
                paintEye();
            })
            .catch(function (e) { state($('hzEBody'), 'err', 'Could not load the eye register', e.message + '. Nothing is shown rather than a partial list.'); $('hzECaption').textContent = 'Failed'; })
            .then(function () { busy($('hzERun'), false); });
    }
    function paintEye() {
        var period = eFrom === eTo ? fmtD(eFrom) : fmtD(eFrom) + ' to ' + fmtD(eTo);
        if (!eRows.length) {
            $('hzECaption').innerHTML = '<b>0</b> visits · ' + esc(period);
            state($('hzEBody'), 'empty', 'No eye visits in this period', 'Nothing was recorded in the ' + RP.label + ' queue between these dates.');
            exports.eye = null; refreshExport(); return;
        }
        $('hzECaption').innerHTML = '<b>' + eRows.length + '</b> visits · ' + esc(period)
            + (eAvail ? '' : ' · <span class="hz-badge hz-badge-warning" title="The eye tables could not be read">eye record not known</span>');
        var h = '<table class="hz-rp-t hz-rp-t-reg"><thead><tr><th>#</th><th>Visit</th><th>Patient</th><th>Age</th><th>Sex</th><th>Context</th><th>Complaints</th><th>Distance RE</th><th>Distance LE</th><th>Pinhole RE</th><th>Pinhole LE</th><th>Near RE</th><th>Near LE</th><th>Diagnosis</th><th>Treatment</th><th>Outcome</th></tr></thead><tbody>';
        eRows.forEach(function (r, i) {
            var x = r.eye;
            var dx = r.diagnosis.map(function (d) { return d.name; }).join('; ');
            var tx = !x || !eAvail ? eyeCell(x, 'treatment_type') : [x.treatment_type, x.treatment_action].filter(Boolean).map(esc).join('<br>') || n('');
            var oc = r.outcome ? '<span class="hz-rp-oc is-' + r.outcome + '">' + esc(OUT[r.outcome] || r.outcome) + '</span>' : n('');
            h += '<tr><td class="hz-rp-n">' + (i + 1) + '</td><td class="hz-rp-nowrap">' + esc(fmtD(r.date)) + '</td>'
               + '<td><span class="hz-rp-kid">' + esc(r.name) + '</span><span class="hz-rp-kid-id">#' + r.client_id + '</span></td>'
               + '<td class="hz-rp-nowrap">' + n(ageLbl(r.age_days)) + '</td><td>' + n(r.sex) + '</td>'
               + '<td>' + eyeCell(x, 'context') + '</td><td>' + eyeCell(x, 'complaints') + '</td>'
               + '<td>' + eyeCell(x, 'distance_re') + '</td><td>' + eyeCell(x, 'distance_le') + '</td>'
               + '<td>' + eyeCell(x, 'pinhole_re') + '</td><td>' + eyeCell(x, 'pinhole_le') + '</td>'
               + '<td>' + eyeCell(x, 'near_re') + '</td><td>' + eyeCell(x, 'near_le') + '</td>'
               + '<td>' + (dx ? esc(dx) : n('')) + '</td><td>' + tx + '</td><td class="hz-rp-nowrap">' + oc + '</td></tr>';
        });
        $('hzEBody').innerHTML = h + '</tbody></table>';
        var csv = [['#', 'Visit', 'Patient ID', 'Name', 'Age', 'Sex', 'Context', 'Complaints', 'Distance RE', 'Distance LE', 'Pinhole RE', 'Pinhole LE', 'Near RE', 'Near LE', 'Diagnosis', 'Treatment type', 'Treatment action', 'Outcome']];
        eRows.forEach(function (r, i) {
            var x = r.eye || {};
            var known = eAvail;
            csv.push([i + 1, r.date, r.client_id, r.name, ageLbl(r.age_days) || '', r.sex || '',
                known ? (x.context || '') : '',
                known ? (x.complaints || '') : '',
                known ? (x.distance_re || '') : '',
                known ? (x.distance_le || '') : '',
                known ? (x.pinhole_re || '') : '',
                known ? (x.pinhole_le || '') : '',
                known ? (x.near_re || '') : '',
                known ? (x.near_le || '') : '',
                r.diagnosis.map(function (d) { return d.name; }).join('; '),
                known ? (x.treatment_type || '') : '',
                known ? (x.treatment_action || '') : '',
                r.outcome ? (OUT[r.outcome] || r.outcome) : '']);
        });
        exports.eye = { file: RP.file + '-eye-register-' + eFrom + (eFrom === eTo ? '' : '_' + eTo) + '.csv', rows: csv,
            title: RP.label + ' eye register', meta: 'Service ' + RP.label + ' · ' + period + ' · ' + eRows.length + ' visit' + (eRows.length === 1 ? '' : 's') + (eAvail ? '' : ' · eye record not known') };
        refreshExport();
    }
    if (RP.eye) {
        $('hzERun').addEventListener('click', runEye);
        state($('hzEBody'), 'idle', 'Choose a period, then run', 'The register lists every ' + RP.label + ' visit with the eye complaints, vision and treatment beside the diagnosis and outcome.');
    }

    showTab(current);
    if (current === 'daily') runDaily();
    if (current === 'dental' && RP.dental) runDental();
    if (current === 'mental' && RP.mental) runMental();
    if (current === 'eye' && RP.eye) runEye();
})();
