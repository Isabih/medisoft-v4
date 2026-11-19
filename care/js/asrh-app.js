/* care/js/asrh-app.js — the ASRH page (PLANS/10-asrh, 29 Oct 2026).
 *
 * Renders care/asrh.php from window.ASRH over app/api/asrh/*.php:
 *   overview · iec (ASRH IEC group register) · counselling (individual counselling register) · report
 * Everything from the server reaches innerHTML through esc(). No alert(): toast + inline form errors.
 */
(function () {
    'use strict';

    var CFG = window.ASRH || {};
    var API = '../app/api/asrh/';
    var BANDS = [['10_14', '10-14'], ['15_19', '15-19'], ['20_24', '20-24']];
    var COUNTS = ['f_10_14', 'f_15_19', 'f_20_24', 'm_10_14', 'm_15_19', 'm_20_24'];
    var TABS = [
        ['overview', 'Overview'],
        ['iec', 'IEC group sessions'],
        ['counselling', 'Individual counselling'],
        ['report', 'Monthly report']
    ];

    var state = {
        tab: TABS.some(function (t) { return t[0] === CFG.tab; }) ? CFG.tab : 'overview',
        month: CFG.month,
        iec: null, couns: null, summary: null, arrivals: null,
        filter: '',
        error: null
    };
    var app = document.getElementById('asrhApp');

    /* ---------------- helpers ---------------- */

    function esc(v) {
        return String(v === null || v === undefined ? '' : v)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }
    function fmtDate(iso) {
        if (!iso) return '–';
        var p = String(iso).slice(0, 10).split('-');
        return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : esc(iso);
    }
    function monthLabel(ym) {
        var p = String(ym).split('-');
        var d = new Date(+p[0], +p[1] - 1, 1);
        return d.toLocaleDateString('en-GB', { month: 'long', year: 'numeric' });
    }
    function toast(msg, bad) {
        var t = document.getElementById('asrhToast');
        t.textContent = msg;
        t.className = 'asrh-toast' + (bad ? ' is-bad' : '');
        t.hidden = false;
        clearTimeout(toast._t);
        toast._t = setTimeout(function () { t.hidden = true; }, 3200);
    }
    function get(path) {
        return fetch(API + path, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then(parse);
    }
    function post(path, body) {
        return fetch(API + path, {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify(body || {})
        }).then(parse);
    }
    function parse(r) {
        return r.text().then(function (txt) {
            var j;
            try { j = JSON.parse(txt); } catch (e) { throw new Error('The server did not answer with data (HTTP ' + r.status + ')'); }
            if (r.status === 401) { window.location.href = '../login.php'; throw new Error('Not logged in'); }
            if (!j.ok) { var e2 = new Error(j.error || ('HTTP ' + r.status)); e2.code = j.code; throw e2; }
            return j;
        });
    }
    function sum(rows, k) { return rows.reduce(function (a, r) { return a + (+r[k] || 0); }, 0); }

    /* ---------------- data ---------------- */

    function load() {
        state.error = null;
        var q = 'month=' + encodeURIComponent(state.month);
        render();
        return Promise.all([
            get('iec.php?' + q), get('counselling.php?' + q), get('summary.php?' + q),
            get('arrivals.php?date=' + encodeURIComponent(CFG.today))
        ]).then(function (r) {
            state.iec = r[0].rows; state.couns = r[1].rows; state.summary = r[2]; state.arrivals = r[3];
            render();
        }).catch(function (e) {
            state.iec = state.couns = state.summary = state.arrivals = null;
            state.error = e.message;
            render();
        });
    }

    /* ---------------- render ---------------- */

    function render() {
        if (!CFG.installed) { app.innerHTML = notInstalled(); return; }
        var h = '<div class="asrh-card asrh-head no-print">' +
            '<div><h1 class="asrh-h1">ASRH registers</h1>' +
            '<div class="asrh-sub">Adolescent sexual &amp; reproductive health &middot; MoH registers, version of 2019</div></div>' +
            '<span class="asrh-spacer"></span>' +
            '<label class="asrh-month">Month <input type="month" id="asrhMonth" value="' + esc(state.month) + '" max="' + esc(CFG.month) + '"></label>' +
            (CFG.canWrite ? '<button type="button" class="hz-btn hz-btn-sm" data-act="new-iec">+ IEC session</button>' +
                '<button type="button" class="hz-btn hz-btn-sm hz-btn-primary" data-act="new-couns">+ Counselling</button>' +
                '<button type="button" class="hz-btn hz-btn-sm" data-act="new-patient"><i class="fas fa-user-plus"></i> New patient</button>' : '') +
            '</div>';
        h += '<div class="asrh-tabs no-print" role="tablist">' + TABS.map(function (t) {
            var n = t[0] === 'iec' && state.iec ? state.iec.length : (t[0] === 'counselling' && state.couns ? state.couns.length : null);
            return '<button type="button" role="tab" class="asrh-tab' + (state.tab === t[0] ? ' is-on' : '') + '" data-tab="' + t[0] + '">' +
                esc(t[1]) + (n !== null ? '<i>' + n + '</i>' : '') + '</button>';
        }).join('') + '</div>';
        if (!CFG.canWrite) h += '<div class="asrh-note no-print">Your role can view the ASRH registers but not record in them.</div>';

        if (state.error) {
            h += '<div class="asrh-card asrh-err">Could not load the registers: ' + esc(state.error) +
                ' <button type="button" class="hz-btn hz-btn-sm" data-act="reload">Try again</button></div>';
        } else if (state.iec === null) {
            h += '<div class="asrh-empty">Loading&hellip;</div>';
        } else {
            h += ({ overview: overview, iec: iecTab, counselling: counsTab, report: report })[state.tab]();
        }
        app.innerHTML = h;
    }

    function notInstalled() {
        return '<div class="asrh-card"><h1 class="asrh-h1">ASRH registers</h1>' +
            '<p>The ASRH tables are not installed on this database yet.</p>' +
            (CFG.installError ? '<p class="asrh-err-text">Install failed: ' + esc(CFG.installError) + '</p>' : '') +
            '<p class="asrh-sub">They are created automatically when an <b>admin</b> or <b>titulaire</b> opens this page ' +
            '(or on the server itself). Ask one of them to open <code>care/asrh.php</code> once, or see <code>PLANS/10-asrh</code>.</p></div>';
    }

    function kpi(n, label, tab) {
        return '<button type="button" class="asrh-kpi" data-tab="' + tab + '"><b>' + (n === null ? '–' : esc(n)) + '</b><span>' + esc(label) + '</span></button>';
    }

    function overview() {
        var s = state.summary, i = s.iec, c = s.counselling;
        var h = '<div class="asrh-kpis">' +
            kpi(i.sessions, 'IEC sessions · ' + monthLabel(state.month), 'iec') +
            kpi(i.total, 'Young people reached in groups', 'iec') +
            kpi(c.total, 'Individual counselling sessions', 'counselling') +
            kpi(c.F + ' F · ' + c.M + ' M', 'Counselled by sex', 'report') +
            '</div>';

        var a = state.arrivals;
        h += '<div class="asrh-card"><div class="asrh-card-head"><h2 class="asrh-card-title">Today&rsquo;s ASRH queue</h2>' +
            '<span class="asrh-sub">Patients reception sent to the ASRH service on ' + fmtDate(CFG.today) + '</span><span class="asrh-spacer"></span>' +
            (a && a.service_id ? '<a class="hz-btn hz-btn-sm" href="worklist.php?service=' + a.service_id + '">Open the worklist</a>' : '') + '</div>';
        if (!a || !a.service_id) {
            h += '<div class="asrh-empty">This centre has no ASRH service in its <code>services</code> list, so reception cannot queue patients to it. ' +
                'Run <code>db/migrations/2026_10_21_service_asrh.sql</code>. The registers below work without it.</div>';
        } else if (!a.rows.length) {
            h += '<div class="asrh-empty">Nobody has been queued to ASRH today.</div>';
        } else {
            h += '<div class="asrh-table-wrap"><table class="asrh-table"><thead><tr><th>Token</th><th>Name</th><th>Sex</th><th class="num">Age</th><th>Visit</th><th></th></tr></thead><tbody>' +
                a.rows.map(function (r) {
                    return '<tr><td>' + esc(r.token) + '</td><td>' + esc(r.name) + '</td><td>' + esc(r.sex || '–') + '</td>' +
                        '<td class="num">' + (r.age === null ? '–' : esc(r.age)) + '</td>' +
                        '<td>' + (r.counselled ? '<span class="asrh-pill is-ok">Counselled</span>' : (r.done ? '<span class="asrh-pill">Seen</span>' : '<span class="asrh-pill is-wait">Waiting</span>')) + '</td>' +
                        '<td class="asrh-actions">' + (CFG.canWrite && !r.counselled ? '<button type="button" class="hz-btn hz-btn-sm" data-act="counsel-patient" data-id="' + r.patient_id + '">Record counselling</button>' : '') +
                        ' <a class="hz-btn hz-btn-sm" href="../opd/opd-adult.php?service=' + a.service_id + '&client_id=' + r.patient_id + '&date=' + esc(CFG.today) + '">Consultation</a></td></tr>';
                }).join('') + '</tbody></table></div>';
        }
        h += '</div>';

        h += '<div class="asrh-grid2">' + recentCard('Latest IEC sessions', state.iec.slice(-5).reverse(), function (r) {
            return '<li><b>' + fmtDate(r.session_date) + '</b> ' + esc(r.topic) + ' <span class="asrh-sub">· ' + esc(r.provider_name) + ' · ' + r.total + ' young people</span></li>';
        }, 'iec') + recentCard('Latest counselling', state.couns.slice(-5).reverse(), function (r) {
            return '<li><b>' + fmtDate(r.counsel_date) + '</b> ' + esc(r.names) + ' <span class="asrh-sub">· ' + esc(r.sex) + ', ' + r.age + ' y · ' + esc(r.reason) + '</span></li>';
        }, 'counselling') + '</div>';
        return h;
    }

    function recentCard(title, rows, line, tab) {
        return '<div class="asrh-card"><div class="asrh-card-head"><h2 class="asrh-card-title">' + esc(title) + '</h2><span class="asrh-spacer"></span>' +
            '<button type="button" class="hz-btn hz-btn-sm" data-tab="' + tab + '">See all</button></div>' +
            (rows.length ? '<ul class="asrh-list">' + rows.map(line).join('') + '</ul>' : '<div class="asrh-empty">Nothing recorded in ' + esc(monthLabel(state.month)) + '.</div>') +
            '</div>';
    }

    function iecTab() {
        var rows = state.iec;
        var h = '<div class="asrh-card"><div class="asrh-card-head"><h2 class="asrh-card-title">ASRH IEC session register</h2>' +
            '<span class="asrh-sub">' + esc(monthLabel(state.month)) + ' · completed after each ASRH IEC group session</span></div>';
        if (!rows.length) return h + '<div class="asrh-empty">No IEC session recorded in ' + esc(monthLabel(state.month)) + '.</div></div>';
        h += '<div class="asrh-table-wrap"><table class="asrh-table asrh-iec"><thead>' +
            '<tr><th rowspan="2">Date</th><th rowspan="2">Topic / subject</th><th rowspan="2">Provider&rsquo;s name</th>' +
            '<th colspan="3" class="grp">Female (estimated ages)</th><th colspan="3" class="grp">Male (estimated ages)</th>' +
            '<th rowspan="2" class="num">Total</th><th rowspan="2">Key comments for improvement</th><th rowspan="2" class="no-print"></th></tr><tr>' +
            BANDS.map(function (b) { return '<th class="num">' + b[1] + '</th>'; }).join('') +
            BANDS.map(function (b) { return '<th class="num">' + b[1] + '</th>'; }).join('') + '</tr></thead><tbody>' +
            rows.map(function (r) {
                return '<tr><td>' + fmtDate(r.session_date) + '</td><td class="wrap">' + esc(r.topic) + '</td><td>' + esc(r.provider_name) + '</td>' +
                    COUNTS.map(function (k) { return '<td class="num">' + r[k] + '</td>'; }).join('') +
                    '<td class="num"><b>' + r.total + '</b></td><td class="wrap">' + esc(r.comments || '') + '</td>' +
                    '<td class="asrh-actions no-print">' + rowActions('iec', r.id) + '</td></tr>';
            }).join('') + '</tbody><tfoot><tr><td colspan="3">Total · ' + rows.length + ' session' + (rows.length === 1 ? '' : 's') + '</td>' +
            COUNTS.map(function (k) { return '<td class="num">' + sum(rows, k) + '</td>'; }).join('') +
            '<td class="num">' + sum(rows, 'total') + '</td><td colspan="2"></td></tr></tfoot></table></div></div>';
        return h;
    }

    function counsTab() {
        var all = state.couns, f = state.filter.toLowerCase();
        /* No. restarts every month, as on the paper register */
        var seq = {}, numbered = all.map(function (r) {
            var m = r.counsel_date.slice(0, 7);
            seq[m] = (seq[m] || 0) + 1;
            return { r: r, no: seq[m] };
        });
        var rows = f ? numbered.filter(function (x) {
            var r = x.r;
            return [r.names, r.sector, r.cell, r.village, r.reason, r.action_taken].join(' ').toLowerCase().indexOf(f) >= 0;
        }) : numbered;
        var h = '<div class="asrh-card"><div class="asrh-card-head"><h2 class="asrh-card-title">ASRH individual counselling register</h2>' +
            '<span class="asrh-sub">' + esc(monthLabel(state.month)) + ' · completed during the one-to-one session</span><span class="asrh-spacer"></span>' +
            '<input type="search" class="asrh-filter no-print" id="asrhFilter" placeholder="Filter by name, place, reason…" value="' + esc(state.filter) + '"></div>';
        if (!all.length) return h + '<div class="asrh-empty">No counselling recorded in ' + esc(monthLabel(state.month)) + '.</div></div>';
        if (!rows.length) return h + '<div class="asrh-empty">No record matches “' + esc(state.filter) + '”.</div></div>';
        h += '<div class="asrh-table-wrap"><table class="asrh-table asrh-couns"><thead><tr>' +
            '<th>Date</th><th class="num">N°</th><th>Names</th><th class="num">Age</th><th>Sex</th>' +
            '<th title="1 = in school, 2 = out of school">School</th><th>Sector</th><th>Cell</th><th>Village</th>' +
            '<th>Main reason of visit</th><th>Action taken</th><th class="no-print"></th></tr></thead><tbody>' +
            rows.map(function (x) {
                var r = x.r;
                return '<tr><td>' + fmtDate(r.counsel_date) + '</td><td class="num">' + x.no + '</td>' +
                    '<td>' + esc(r.names) + (r.patient_id ? ' <span class="asrh-sub">#' + r.patient_id + '</span>' : '') + '</td>' +
                    '<td class="num">' + r.age + (r.age < 10 || r.age > 24 ? ' <span class="asrh-pill is-wait" title="Outside the 10-24 ASRH range">!</span>' : '') + '</td>' +
                    '<td>' + esc(r.sex) + '</td><td>' + (r.school_status === 1 ? '1 · in' : '2 · out') + '</td>' +
                    '<td>' + esc(r.sector || '–') + '</td><td>' + esc(r.cell || '–') + '</td><td>' + esc(r.village || '–') + '</td>' +
                    '<td class="wrap">' + esc(r.reason) + '</td><td class="wrap">' + esc(r.action_taken || '') + '</td>' +
                    '<td class="asrh-actions no-print">' + rowActions('counselling', r.id) + '</td></tr>';
            }).join('') + '</tbody></table></div></div>';
        return h;
    }

    function rowActions(kind, id) {
        if (!CFG.canWrite) return '';
        return '<button type="button" class="asrh-link" data-act="edit-' + kind + '" data-id="' + id + '">Edit</button>' +
            '<button type="button" class="asrh-link is-danger" data-act="del-' + kind + '" data-id="' + id + '">Delete</button>';
    }

    function report() {
        var s = state.summary, i = s.iec, c = s.counselling;
        var g = c.grid;
        var h = '<div class="asrh-card asrh-report">' +
            '<div class="asrh-card-head"><div><h2 class="asrh-card-title">ASRH monthly report · ' + esc(monthLabel(state.month)) + '</h2>' +
            '<div class="asrh-sub">' + (CFG.facility ? esc(CFG.facility) + ' · ' : '') + fmtDate(s.from) + ' to ' + fmtDate(s.to) + '</div></div>' +
            '<span class="asrh-spacer"></span><button type="button" class="hz-btn hz-btn-sm no-print" data-act="print">Print</button></div>';

        h += '<h3 class="asrh-h3">1. IEC group sessions</h3><table class="asrh-table asrh-sum"><thead><tr><th>Sessions held</th>' +
            BANDS.map(function (b) { return '<th class="num">F ' + b[1] + '</th>'; }).join('') +
            BANDS.map(function (b) { return '<th class="num">M ' + b[1] + '</th>'; }).join('') +
            '<th class="num">Female</th><th class="num">Male</th><th class="num">Total reached</th></tr></thead><tbody><tr>' +
            '<td class="num">' + i.sessions + '</td>' + COUNTS.map(function (k) { return '<td class="num">' + i[k] + '</td>'; }).join('') +
            '<td class="num">' + i.female + '</td><td class="num">' + i.male + '</td><td class="num"><b>' + i.total + '</b></td></tr></tbody></table>';

        h += '<h3 class="asrh-h3">2. Individual counselling</h3><table class="asrh-table asrh-sum"><thead><tr><th>Sex</th>' +
            BANDS.map(function (b) { return '<th class="num">' + b[1] + '</th>'; }).join('') +
            '<th class="num" title="Ages outside 10-24">Other ages</th><th class="num">Total</th></tr></thead><tbody>' +
            [['F', 'Female'], ['M', 'Male']].map(function (sx) {
                return '<tr><td>' + sx[1] + '</td>' + BANDS.map(function (b) { return '<td class="num">' + g[sx[0]][b[0]] + '</td>'; }).join('') +
                    '<td class="num">' + g[sx[0]].other + '</td><td class="num"><b>' + c[sx[0]] + '</b></td></tr>';
            }).join('') +
            '</tbody><tfoot><tr><td>Total</td>' + BANDS.map(function (b) { return '<td class="num">' + (g.F[b[0]] + g.M[b[0]]) + '</td>'; }).join('') +
            '<td class="num">' + (g.F.other + g.M.other) + '</td><td class="num">' + c.total + '</td></tr></tfoot></table>' +
            '<table class="asrh-table asrh-sum asrh-sum-sm"><tbody><tr><td>In school (1)</td><td class="num">' + c.in_school + '</td></tr>' +
            '<tr><td>Out of school (2)</td><td class="num">' + c.out_school + '</td></tr></tbody></table>';

        h += '<div class="asrh-print-only">' + iecTab() + counsTab() + '</div></div>';
        return h;
    }

    /* ---------------- forms (one dialog) ---------------- */

    var dlg;
    function openForm(kind, row) {
        closeForm();
        var isIec = kind === 'iec';
        var r = row || {};
        var title = (r.id ? 'Edit ' : 'Record ') + (isIec ? 'an IEC group session' : 'an individual counselling session');
        var body = isIec ? iecFields(r) : counsFields(r);
        dlg = document.createElement('div');
        dlg.className = 'asrh-modal';
        dlg.innerHTML = '<form class="asrh-modal-box" role="dialog" aria-modal="true" novalidate>' +
            '<div class="asrh-modal-head"><h2>' + esc(title) + '</h2><button type="button" class="asrh-x" data-close aria-label="Close">&times;</button></div>' +
            '<div class="asrh-modal-body">' + body + '<div class="asrh-form-err" hidden></div></div>' +
            '<div class="asrh-modal-foot"><button type="button" class="hz-btn hz-btn-sm" data-close>Cancel</button>' +
            '<button type="submit" class="hz-btn hz-btn-sm hz-btn-primary">Save</button></div></form>';
        document.body.appendChild(dlg);
        var form = dlg.querySelector('form');
        form.addEventListener('submit', function (e) { e.preventDefault(); save(kind, form, r.id || 0); });
        dlg.addEventListener('click', function (e) { if (e.target === dlg || e.target.hasAttribute('data-close')) closeForm(); });
        if (isIec) {
            form.addEventListener('input', function () { form.querySelector('[data-total]').textContent = COUNTS.reduce(function (a, k) { return a + (+form.elements[k].value || 0); }, 0); });
        } else {
            wirePatientSearch(form);
            var ageEl = form.elements.age, warn = form.querySelector('[data-agewarn]');
            var check = function () { var v = +ageEl.value; warn.hidden = !ageEl.value || (v >= 10 && v <= 24); };
            ageEl.addEventListener('input', check); check();
        }
        var first = form.querySelector('input:not([type=hidden]), textarea');
        if (first) first.focus();
    }
    function closeForm() { if (dlg) { dlg.remove(); dlg = null; } }
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !document.querySelector('.asrh-modal-top')) closeForm(); });

    function field(label, html, cls) { return '<label class="asrh-f ' + (cls || '') + '"><span>' + label + '</span>' + html + '</label>'; }
    function input(name, val, attrs) { return '<input name="' + name + '" value="' + esc(val === undefined || val === null ? '' : val) + '" ' + (attrs || '') + '>'; }

    function iecFields(r) {
        var grid = '<div class="asrh-count-grid"><div></div>' + BANDS.map(function (b) { return '<div class="h">' + b[1] + '</div>'; }).join('') +
            [['f', 'Female'], ['m', 'Male']].map(function (sx) {
                return '<div class="h">' + sx[1] + '</div>' + BANDS.map(function (b) {
                    var k = sx[0] + '_' + b[0];
                    return input(k, r[k] !== undefined ? r[k] : 0, 'type="number" min="0" max="5000" step="1" inputmode="numeric" aria-label="' + sx[1] + ' ' + b[1] + '"');
                }).join('');
            }).join('') + '</div>';
        var tot = COUNTS.reduce(function (a, k) { return a + (+r[k] || 0); }, 0);
        return '<div class="asrh-row">' +
            field('Date *', input('session_date', r.session_date || CFG.today, 'type="date" required max="' + esc(CFG.today) + '"')) +
            field('Provider&rsquo;s name *', input('provider_name', r.provider_name || CFG.user, 'required maxlength="150"'), 'grow') + '</div>' +
            field('Topic / subject *', '<textarea name="topic" rows="2" required maxlength="500">' + esc(r.topic || '') + '</textarea>') +
            '<div class="asrh-f"><span>Number of participants by sex and estimated age · total <b data-total>' + tot + '</b></span>' + grid + '</div>' +
            field('Key comments for improvement', '<textarea name="comments" rows="2" maxlength="2000">' + esc(r.comments || '') + '</textarea>');
    }

    function counsFields(r) {
        return '<div class="asrh-f asrh-find"><span>Find a registered patient, or register a new one (optional)</span>' +
            '<div class="asrh-find-row"><input type="search" data-find placeholder="Name, UPID or patient number…" autocomplete="off">' +
            '<span class="asrh-sub">or</span><button type="button" class="hz-btn hz-btn-sm" data-newpatient><i class="fas fa-user-plus"></i> New patient</button></div>' +
            '<div class="asrh-results" hidden></div>' +
            '<input type="hidden" name="patient_id" value="' + esc(r.patient_id || '') + '">' +
            '<div class="asrh-linked"' + (r.patient_id ? '' : ' hidden') + '>Linked to patient #<b data-pid>' + esc(r.patient_id || '') + '</b> ' +
            '<button type="button" class="asrh-link" data-unlink>Unlink</button></div></div>' +
            '<div class="asrh-row">' +
            field('Date *', input('counsel_date', r.counsel_date || CFG.today, 'type="date" required max="' + esc(CFG.today) + '"')) +
            field('Names *', input('names', r.names, 'required maxlength="200"'), 'grow') + '</div>' +
            '<div class="asrh-row">' +
            field('Age (years) *', input('age', r.age, 'type="number" min="5" max="60" step="1" required inputmode="numeric"') +
                '<small class="asrh-warn" data-agewarn hidden>Outside the 10–24 ASRH range: check the age.</small>') +
            field('Sex *', '<select name="sex" required><option value="">–</option><option value="F"' + (r.sex === 'F' ? ' selected' : '') + '>F</option><option value="M"' + (r.sex === 'M' ? ' selected' : '') + '>M</option></select>') +
            field('School *', '<select name="school_status" required><option value="">–</option><option value="1"' + (r.school_status === 1 ? ' selected' : '') + '>1 = In school</option><option value="2"' + (r.school_status === 2 ? ' selected' : '') + '>2 = Out of school</option></select>') +
            '</div><div class="asrh-row">' +
            field('Sector', input('sector', r.sector, 'maxlength="100"'), 'grow') +
            field('Cell', input('cell', r.cell, 'maxlength="100"'), 'grow') +
            field('Village', input('village', r.village, 'maxlength="100"'), 'grow') + '</div>' +
            field('Main reason of visit *', '<textarea name="reason" rows="2" required maxlength="2000">' + esc(r.reason || '') + '</textarea>') +
            field('Action taken', '<textarea name="action_taken" rows="2" maxlength="2000">' + esc(r.action_taken || '') + '</textarea>');
    }

    function fill(form, p) {
        form.elements.patient_id.value = p.patient_id;
        ['names', 'age', 'sex', 'sector', 'cell', 'village'].forEach(function (k) {
            if (p[k] !== null && p[k] !== undefined && p[k] !== '') form.elements[k].value = p[k];
        });
        form.querySelector('[data-pid]').textContent = p.patient_id;
        form.querySelector('.asrh-linked').hidden = false;
        form.elements.age.dispatchEvent(new Event('input'));
    }

    function wirePatientSearch(form) {
        var box = form.querySelector('[data-find]'), res = form.querySelector('.asrh-results'), timer;
        box.addEventListener('input', function () {
            clearTimeout(timer);
            var q = box.value.trim();
            if (q.length < 2) { res.hidden = true; return; }
            timer = setTimeout(function () {
                fetch('api/patient_search.php?q=' + encodeURIComponent(q) + '&service=' + encodeURIComponent(CFG.serviceId || 19) + '&limit=8', { credentials: 'same-origin' })
                    .then(function (r) { return r.json(); })
                    .then(function (j) {
                        var rows = (j && j.rows) || [];
                        res.innerHTML = rows.length ? rows.map(function (p) {
                            return '<button type="button" class="asrh-result" data-pick="' + p.client_id + '">' + esc(p.name) +
                                ' <small>#' + p.client_id + (p.sex ? ' · ' + esc(p.sex) : '') + (p.age_days !== null ? ' · ' + Math.floor(p.age_days / 365.25) + ' y' : '') + (p.upid ? ' · ' + esc(p.upid) : '') + '</small></button>';
                        }).join('') : '<div class="asrh-result is-none">No patient found</div>';
                        res.hidden = false;
                    }).catch(function () { res.innerHTML = '<div class="asrh-result is-none">Search failed</div>'; res.hidden = false; });
            }, 250);
        });
        res.addEventListener('click', function (e) {
            var b = e.target.closest('[data-pick]');
            if (!b) return;
            res.hidden = true; box.value = '';
            get('patient.php?id=' + b.getAttribute('data-pick')).then(function (j) { fill(form, j.patient); })
                .catch(function (err) { toast(err.message, true); });
        });
        form.querySelector('[data-newpatient]').addEventListener('click', function () {
            registerPatient(function (p) { fill(form, p); });
        });
        form.querySelector('[data-unlink]').addEventListener('click', function () {
            form.elements.patient_id.value = '';
            form.querySelector('.asrh-linked').hidden = true;
        });
    }

    /**
     * Register a NEW patient without leaving the page (as Nutrition does): reception's own registration form in a
     * frame (care/asrh-register.php, Service preset to ASRH). Its successful save is posted back ('asrh-registered');
     * the patient is then read back and handed to onDone (it fills the counselling form). Search first: a patient
     * already registered must not get a second file.
     */
    function registerPatient(onDone) {
        var ov = document.createElement('div');
        ov.className = 'asrh-modal asrh-modal-top';
        ov.innerHTML = '<div class="asrh-modal-box is-wide" role="dialog" aria-modal="true">' +
            '<div class="asrh-modal-head"><h2>Register a new patient</h2><button type="button" class="asrh-x" data-close aria-label="Close">&times;</button></div>' +
            '<div class="asrh-modal-body"><div class="asrh-note">Reception registration form (same insurance rules and checks). Service is set to ASRH, so the ' +
            'patient is also sent to today&rsquo;s ASRH queue. Search first: a patient already registered must not get a second file.</div>' +
            '<iframe class="asrh-reg-frame" src="asrh-register.php" title="New patient registration"></iframe></div></div>';
        document.body.appendChild(ov);
        var done = false;
        function close() { window.removeEventListener('message', onMsg); ov.remove(); }
        function registered(m) {
            if (done) return;
            done = true;
            close();
            toast(m.created ? 'Patient registered and sent to ASRH' : 'Patient sent to ASRH');
            get('patient.php?id=' + encodeURIComponent(m.patient_id)).then(function (j) { if (onDone) onDone(j.patient); })
                .catch(function (err) { toast(err.message, true); });
            if (state.arrivals) load();
        }
        function onMsg(e) {
            if (e.origin !== window.location.origin || !e.data || e.data.type !== 'asrh-registered') return;
            registered(e.data);
        }
        window.addEventListener('message', onMsg);
        ov.addEventListener('click', function (e) { if (e.target === ov || e.target.hasAttribute('data-close')) close(); });
        /* fallback: if the save were not reported, reception's script navigates the frame to its billing page */
        var frame = ov.querySelector('iframe');
        frame.addEventListener('load', function () {
            try {
                var loc = frame.contentWindow.location;
                if (/detail\/details\.php$/.test(loc.pathname)) {
                    var id = parseInt(new URLSearchParams(loc.search).get('client_id'), 10);
                    if (id) registered({ patient_id: id, created: true });
                }
            } catch (err) { /* other origin: ignore */ }
        });
    }

    function save(kind, form, id) {
        var data = { id: id };
        Array.prototype.forEach.call(form.elements, function (el) { if (el.name) data[el.name] = el.value; });
        var errBox = form.querySelector('.asrh-form-err'), btn = form.querySelector('[type=submit]');
        errBox.hidden = true; btn.disabled = true;
        post((kind === 'iec' ? 'iec.php' : 'counselling.php') + '?action=save', data).then(function (j) {
            closeForm();
            toast(j.message || 'Saved');
            var month = String(data[kind === 'iec' ? 'session_date' : 'counsel_date']).slice(0, 7);
            if (month && month !== state.month) state.month = month;
            state.tab = kind === 'iec' ? 'iec' : 'counselling';
            load();
        }).catch(function (e) {
            errBox.textContent = e.message; errBox.hidden = false; btn.disabled = false;
        });
    }

    function del(kind, id) {
        var row = (kind === 'iec' ? state.iec : state.couns).filter(function (r) { return r.id === id; })[0];
        var what = kind === 'iec' ? 'the IEC session of ' + fmtDate(row && row.session_date) : 'the counselling of ' + (row ? row.names : '');
        if (!window.confirm('Delete ' + what + '? It disappears from the register and the report.')) return;
        post((kind === 'iec' ? 'iec.php' : 'counselling.php') + '?action=delete', { id: id })
            .then(function () { toast('Deleted'); load(); })
            .catch(function (e) { toast(e.message, true); });
    }

    /* ---------------- events ---------------- */

    app.addEventListener('click', function (e) {
        var t = e.target.closest('[data-tab]');
        if (t) { state.tab = t.getAttribute('data-tab'); render(); return; }
        var a = e.target.closest('[data-act]');
        if (!a) return;
        var act = a.getAttribute('data-act'), id = +a.getAttribute('data-id');
        if (act === 'reload') load();
        else if (act === 'print') window.print();
        else if (act === 'new-iec') openForm('iec');
        else if (act === 'new-couns') openForm('counselling');
        else if (act === 'new-patient') registerPatient(function (p) { openForm('counselling'); fill(dlg.querySelector('form'), p); });
        else if (act === 'edit-iec') openForm('iec', state.iec.filter(function (r) { return r.id === id; })[0]);
        else if (act === 'edit-counselling') openForm('counselling', state.couns.filter(function (r) { return r.id === id; })[0]);
        else if (act === 'del-iec') del('iec', id);
        else if (act === 'del-counselling') del('counselling', id);
        else if (act === 'counsel-patient') {
            openForm('counselling');
            var form = dlg.querySelector('form');
            get('patient.php?id=' + id).then(function (j) { fill(form, j.patient); }).catch(function (err) { toast(err.message, true); });
        }
    });
    app.addEventListener('change', function (e) {
        if (e.target.id === 'asrhMonth' && /^\d{4}-\d{2}$/.test(e.target.value)) { state.month = e.target.value; state.filter = ''; load(); }
    });
    app.addEventListener('input', function (e) {
        if (e.target.id === 'asrhFilter') {
            state.filter = e.target.value;
            var pos = e.target.selectionStart;
            render();
            var f = document.getElementById('asrhFilter');
            if (f) { f.focus(); f.setSelectionRange(pos, pos); }
        }
    });

    if (CFG.installed) load(); else render();
})();
