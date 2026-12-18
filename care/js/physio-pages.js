/* care/js/physio-pages.js - the Physiotherapy module pages (care/physio.php), 18 Dec 2026.
   Reads app/api/physio/reports.php; Settings reads / writes app/api/physio/settings.php. */
(function () {
    var PH = window.PH, API = base_url + '../app/api/physio/';
    var body = document.getElementById('phBody'), tools = document.getElementById('phTools'), sub = document.getElementById('phSub');
    var FREQ = { 1: 'Daily', 2: '3 x / week', 3: '2 x / week', 4: 'Weekly' };
    var DAYS = { 1: 'Mon', 2: 'Tue', 3: 'Wed', 4: 'Thu', 5: 'Fri', 6: 'Sat', 7: 'Sun' };
    var STATUS = { attended: ['Attended', 'ok'], upcoming: ['Upcoming', 'info'], late: ['Late', 'warn'], missed: ['Missed', 'bad'] };

    function esc(t) { return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; }); }
    function get(view, params) {
        var q = 'view=' + view + '&service=' + PH.service;
        Object.keys(params || {}).forEach(function (k) { q += '&' + k + '=' + encodeURIComponent(params[k]); });
        return fetch(API + 'reports.php?' + q, { credentials: 'same-origin' }).then(json);
    }
    function json(r) {
        return r.text().then(function (t) {
            var d = null; try { d = JSON.parse(t); } catch (e) { /* not JSON */ }
            if (r.status === 401) throw new Error('Your session has expired: sign in again.');
            if (!d) throw new Error('The server did not answer properly (HTTP ' + r.status + ').');
            if (!r.ok || d.ok === false) throw new Error(d.error || ('HTTP ' + r.status));
            return d;
        });
    }
    function fail(e) { body.innerHTML = '<div class="hz-wl-panel"><div class="hz-wl-msg">' + esc(e.message) + '</div></div>'; }
    function busy() { body.innerHTML = '<div class="hz-wl-panel"><div class="hz-wl-msg">Loading&hellip;</div></div>'; }
    function fmt(d) { if (!d) return '-'; var p = String(d).split('-'); return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : d; }
    function badge(s) { var x = STATUS[s] || [s, 'info']; return '<span class="ph-badge ph-' + x[1] + '">' + esc(x[0]) + '</span>'; }
    function age(birth) {
        if (!birth) return '-';
        var b = new Date(birth), n = new Date(PH.today); if (isNaN(b)) return '-';
        var y = n.getFullYear() - b.getFullYear(); if (n.getMonth() < b.getMonth() || (n.getMonth() === b.getMonth() && n.getDate() < b.getDate())) y--;
        return y >= 0 ? y + ' y' : '-';
    }
    function openLink(pid, date) {
        return '../opd/opd-adult.php?service=' + PH.service + '&client_id=' + encodeURIComponent(pid) + '&date=' + encodeURIComponent(date || PH.today);
    }
    function addDays(d, n) { var x = new Date(d + 'T00:00:00'); x.setDate(x.getDate() + n); return x.toISOString().slice(0, 10); }
    function monthStart(d) { return d.slice(0, 7) + '-01'; }
    function dateTools(from, to, run, extra) {
        tools.innerHTML = '<label class="ph-date">From <input type="date" id="phFrom" value="' + from + '"></label>' +
            '<label class="ph-date">To <input type="date" id="phTo" value="' + to + '"></label>' +
            '<button type="button" class="hz-btn hz-btn-primary" id="phGo"><i class="fas fa-sync-alt"></i> Show</button>' + (extra || '');
        document.getElementById('phGo').addEventListener('click', function () { run(document.getElementById('phFrom').value, document.getElementById('phTo').value); });
    }
    function csv(name, head, rows) {
        var q = function (v) { v = v == null ? '' : String(v); return /[",\n;]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; };
        var t = '\ufeff' + [head].concat(rows).map(function (r) { return r.map(q).join(','); }).join('\r\n');
        var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([t], { type: 'text/csv;charset=utf-8' })); a.download = name; document.body.appendChild(a); a.click(); a.remove();
    }
    function card(label, value, note, tone) {
        return '<div class="ph-kpi' + (tone ? ' ph-kpi-' + tone : '') + '"><div class="ph-kpi-l">' + esc(label) + '</div><div class="ph-kpi-v">' + value + '</div>' + (note ? '<div class="ph-kpi-n">' + note + '</div>' : '') + '</div>';
    }
    function bars(obj, tone) {
        var keys = Object.keys(obj), max = Math.max.apply(null, keys.map(function (k) { return obj[k]; }).concat([1]));
        if (!keys.length) return '<div class="ph-none">Nothing recorded yet.</div>';
        return keys.map(function (k) {
            return '<div class="ph-bar"><span class="ph-bar-l">' + esc(k) + '</span><span class="ph-bar-t"><i class="' + (tone || '') + '" style="width:' + Math.round(obj[k] / max * 100) + '%"></i></span><b>' + obj[k] + '</b></div>';
        }).join('');
    }
    function apptTable(list, cols) {
        if (!list.length) return '<div class="hz-wl-msg">No appointment here.</div>';
        return '<table class="hz-wl-t ph-t"><thead><tr>' + cols.map(function (c) { return '<th>' + c[0] + '</th>'; }).join('') + '</tr></thead><tbody>' +
            list.map(function (a) { return '<tr>' + cols.map(function (c) { return '<td>' + c[1](a) + '</td>'; }).join('') + '</tr>'; }).join('') + '</tbody></table>';
    }
    var COL = {
        rdv: ['Appointment', function (a) { return '<b>' + fmt(a.rdv) + '</b>'; }],
        name: ['Patient', function (a) { return '<b>' + esc(a.name) + '</b><div class="ph-sub">Code ' + esc(a.patient_id) + (a.sex ? ' &middot; ' + a.sex : '') + '</div>'; }],
        tel: ['Telephone', function (a) { return a.tel ? '<a href="tel:' + esc(a.tel) + '">' + esc(a.tel) + '</a>' : '-'; }],
        ins: ['Insurance', function (a) { return esc(a.insurance || '-'); }],
        set: ['Given on', function (a) { return fmt(a.set_on); }],
        dx: ['Physio diagnosis', function (a) { return esc(a.diagnosis || '-'); }],
        st: ['Status', function (a) { return badge(a.status) + (a.came_on ? '<div class="ph-sub">came ' + fmt(a.came_on) + '</div>' : '') + (a.days_late ? '<div class="ph-sub">' + a.days_late + ' day' + (a.days_late > 1 ? 's' : '') + ' late</div>' : ''); }],
        open: ['', function (a) { return '<a class="hz-btn hz-btn-sm" href="' + openLink(a.patient_id, a.set_on) + '">Open last visit</a>'; }]
    };

    /* ---------------- Dashboard ---------------- */
    function dashboard(from, to) {
        from = from || monthStart(PH.today); to = to || PH.today;
        dateTools(from, to, dashboard);
        sub.textContent = 'Physiotherapy activity from ' + fmt(from) + ' to ' + fmt(to);
        busy();
        get('dashboard', { from: from, to: to }).then(function (d) {
            var days = Object.keys(d.per_day), max = Math.max.apply(null, days.map(function (k) { return d.per_day[k]; }).concat([1]));
            var chart = days.length > 62 ? '<div class="ph-none">Choose 2 months or less to see the visits per day.</div>' :
                '<div class="ph-cols">' + days.map(function (k) {
                    var v = d.per_day[k];
                    return '<div class="ph-col" title="' + fmt(k) + ': ' + v + ' visit' + (v === 1 ? '' : 's') + '"><span style="height:' + Math.round(v / max * 100) + '%"></span><small>' + k.slice(8) + '</small></div>';
                }).join('') + '</div>';
            var dx = d.diagnoses.length ? d.diagnoses.map(function (x) { return '<div class="ph-bar"><span class="ph-bar-l">' + esc(x.name) + '</span><span class="ph-bar-t"><i style="width:' + Math.round(x.n / d.diagnoses[0].n * 100) + '%"></i></span><b>' + x.n + '</b></div>'; }).join('')
                : '<div class="ph-none">No physiotherapy diagnosis written yet.</div>';
            body.innerHTML =
                '<div class="ph-kpis">' +
                card('Visits', d.visits, d.patients + ' patient' + (d.patients === 1 ? '' : 's') + ' &middot; F ' + d.female + ' / M ' + d.male) +
                card('New patients', d.new, d.returning + ' returning') +
                card('Physio exams', d.exams, d.visits ? Math.round(d.exams / d.visits * 100) + '% of the visits' : '') +
                card('Average pain', d.pain_avg === null ? '-' : d.pain_avg + '<small> / 10</small>', 'on the exams with a score') +
                card('Appointments, 7 days', d.due_7, d.due_today + ' today', 'info') +
                card('Missed appointments', d.missed, '<a href="?tab=followup&service=' + PH.service + '">see Follow-up</a>', d.missed ? 'bad' : '') +
                '</div>' +
                '<div class="ph-grid">' +
                '<section class="ph-panel ph-wide"><h3>Visits per day</h3>' + chart + '</section>' +
                '<section class="ph-panel"><h3>Pain at examination</h3>' + bars({ 'No pain (0)': d.pain.none, 'Mild (1-3)': d.pain.mild, 'Moderate (4-6)': d.pain.moderate, 'Severe (7-10)': d.pain.severe }, 'ph-warm') + '</section>' +
                '<section class="ph-panel"><h3>Function (ADLs)</h3>' + bars(d['function'], 'ph-green') + '</section>' +
                '<section class="ph-panel"><h3>Treatments given / planned</h3>' + bars(d.treatments) + '</section>' +
                '<section class="ph-panel"><h3>Top physiotherapy diagnoses</h3>' + dx + '</section>' +
                '</div>';
        }).catch(fail);
    }

    /* ---------------- Calendar ---------------- */
    function calendar(month) {
        /* 18 Dec 2026 (v2): month summary on top; the calendar card carries its own month switch, status filter and
           legend; each day shows up to two names; the right panel lists the month (grouped by day) or the chosen day,
           with a search box. */
        month = month || PH.today.slice(0, 7);
        var y = +month.slice(0, 4), m = +month.slice(5, 7);
        var ym = function (d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0'); };
        var prev = ym(new Date(y, m - 2, 1)), next = ym(new Date(y, m, 1));
        var title = new Date(y, m - 1, 1).toLocaleDateString('en-GB', { month: 'long', year: 'numeric' });
        tools.innerHTML = '<a class="hz-btn" href="?tab=followup&service=' + PH.service + '"><i class="fas fa-user-clock"></i> Follow-up</a>' +
            '<a class="hz-btn" href="?tab=appointments&service=' + PH.service + '"><i class="fas fa-list"></i> Appointment report</a>';
        sub.textContent = 'Appointments given in the Physio exam (Next RDV).';
        busy();
        get('calendar', { month: month }).then(function (d) {
            var all = d.appointments, filter = 'all', selected = null, search = '';
            var cnt = { attended: 0, upcoming: 0, late: 0, missed: 0 };
            all.forEach(function (a) { cnt[a.status]++; });
            var due = cnt.attended + cnt.late + cnt.missed;
            var perDay = {}; all.forEach(function (a) { perDay[a.rdv] = (perDay[a.rdv] || 0) + 1; });
            var busiest = Object.keys(perDay).sort(function (p, q) { return perDay[q] - perDay[p]; })[0];
            var first = new Date(y, m - 1, 1), startDow = (first.getDay() + 6) % 7, nDays = new Date(y, m, 0).getDate();
            var short = function (n) { var w = String(n || '').trim().split(/\s+/); return w.length > 1 ? w[0] + ' ' + w[1].charAt(0) + '.' : w[0]; };
            var shown = function () { return all.filter(function (a) { return filter === 'all' || a.status === filter; }); };

            body.innerHTML =
                '<div class="ph-calsum">' +
                    '<div><b>' + all.length + '</b><span>appointment' + (all.length === 1 ? '' : 's') + '</span></div>' +
                    Object.keys(STATUS).map(function (k) { return '<div class="ph-cs-' + STATUS[k][1] + '"><b>' + cnt[k] + '</b><span>' + STATUS[k][0].toLowerCase() + '</span></div>'; }).join('') +
                    '<div><b>' + (due ? Math.round(cnt.attended / due * 100) + '%' : '-') + '</b><span>attendance</span></div>' +
                    '<div><b>' + (busiest ? fmt(busiest).slice(0, 5) : '-') + '</b><span>busiest day' + (busiest ? ' (' + perDay[busiest] + ')' : '') + '</span></div>' +
                '</div>' +
                '<div class="ph-calwrap"><div class="ph-calleft"><div class="ph-cal">' +
                    '<div class="ph-calbar">' +
                        '<div class="ph-calnav"><button type="button" class="ph-ib" data-m="' + prev + '" title="Previous month"><i class="fas fa-chevron-left"></i></button>' +
                        '<b>' + esc(title) + '</b><button type="button" class="ph-ib" data-m="' + next + '" title="Next month"><i class="fas fa-chevron-right"></i></button>' +
                        (month !== PH.today.slice(0, 7) ? '<button type="button" class="ph-today-btn" data-m="' + PH.today.slice(0, 7) + '">Today</button>' : '') + '</div>' +
                        '<div class="ph-calf" id="phCalF"><button type="button" class="is-on" data-f="all">All</button>' +
                        Object.keys(STATUS).map(function (k) { return '<button type="button" data-f="' + k + '"><i class="ph-dot ph-' + STATUS[k][1] + '"></i>' + STATUS[k][0] + '</button>'; }).join('') + '</div>' +
                    '</div>' +
                    '<div class="ph-cal-h">' + [1, 2, 3, 4, 5, 6, 7].map(function (k) { return '<div>' + DAYS[k] + '</div>'; }).join('') + '</div>' +
                    '<div class="ph-cal-g" id="phCalG"></div>' +
                    '<div class="ph-calfoot"><span><i class="ph-sq ph-off"></i>Closed (Settings &gt; Working days)</span><span>Click a day to see its patients</span></div>' +
                '</div></div>' +
                '<section class="hz-wl-panel ph-daylist" id="phDayList"></section></div>';

            body.querySelectorAll('[data-m]').forEach(function (b) { b.addEventListener('click', function () { calendar(b.getAttribute('data-m')); }); });

            function paintGrid() {
                var byDay = {}; shown().forEach(function (a) { (byDay[a.rdv] = byDay[a.rdv] || []).push(a); });
                var h = '';
                for (var i = 0; i < startDow; i++) h += '<div class="ph-day ph-out"></div>';
                for (var dd = 1; dd <= nDays; dd++) {
                    var key = month + '-' + String(dd).padStart(2, '0'), list = byDay[key] || [], dow = ((startDow + dd - 1) % 7) + 1;
                    var off = d.working_days.indexOf(dow) === -1, past = key < d.today;
                    h += '<button type="button" class="ph-day' + (off ? ' ph-off' : '') + (past ? ' ph-past' : '') + (key === d.today ? ' ph-today' : '') + (key === selected ? ' ph-sel' : '') + (list.length ? ' ph-has' : '') + '" data-day="' + key + '">' +
                        '<span class="ph-dtop"><span class="ph-dn">' + dd + '</span>' + (list.length ? '<span class="ph-cnt">' + list.length + '</span>' : (off ? '<span class="ph-offl">closed</span>' : '')) + '</span>' +
                        '</button>';
                }
                var tail = (startDow + nDays) % 7; if (tail) for (var t = tail; t < 7; t++) h += '<div class="ph-day ph-out"></div>';
                document.getElementById('phCalG').innerHTML = h;
                document.querySelectorAll('#phCalG .ph-day[data-day]').forEach(function (b) {
                    b.addEventListener('click', function () { selected = selected === b.getAttribute('data-day') ? null : b.getAttribute('data-day'); paintGrid(); paintList(); });
                });
            }
            /* 18 Dec 2026: one table row per patient (Patient, Telephone, Physio diagnosis, Given on, Status, Open) */
            function rowOf(a) {
                return '<tr class="ph-b-' + STATUS[a.status][1] + '"><td><b>' + esc(a.name) + '</b><div class="ph-sub">Code ' + esc(a.patient_id) + (a.sex ? ' &middot; ' + a.sex : '') + '</div></td>' +
                    '<td>' + (a.tel ? '<a href="tel:' + esc(a.tel) + '">' + esc(a.tel) + '</a>' : '-') + '</td>' +
                    '<td>' + esc(a.diagnosis || '-') + '</td>' +
                    '<td>' + fmt(a.set_on) + '</td>' +
                    '<td>' + badge(a.status) + (a.came_on ? '<div class="ph-sub">came ' + fmt(a.came_on) + '</div>' : '') + (a.days_late ? '<div class="ph-sub">' + a.days_late + ' day(s) late</div>' : '') + '</td>' +
                    '<td><a class="hz-btn hz-btn-sm" href="' + openLink(a.patient_id, a.set_on) + '" title="Open the visit where this appointment was given">Open</a></td></tr>';
            }
            function paintList() {
                var box = document.getElementById('phDayList');
                var list = shown().filter(function (a) { return (!selected || a.rdv === selected) && (!search || (a.name + ' ' + a.patient_id + ' ' + (a.tel || '')).toLowerCase().indexOf(search) !== -1); });
                var head = selected
                    ? '<div class="ph-lhead"><div><b>' + new Date(selected + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' }) + '</b><span>' + list.length + ' appointment' + (list.length === 1 ? '' : 's') + '</span></div><button type="button" class="ph-link" id="phAllMonth">Whole month</button></div>'
                    : '<div class="ph-lhead"><div><b>' + esc(title) + '</b><span>' + list.length + ' appointment' + (list.length === 1 ? '' : 's') + (filter !== 'all' ? ' &middot; ' + STATUS[filter][0].toLowerCase() : '') + '</span></div></div>';
                var groups = {}; list.forEach(function (a) { (groups[a.rdv] = groups[a.rdv] || []).push(a); });
                var bodyHtml = !list.length ? '<div class="hz-wl-msg">' + (search ? 'No patient matches.' : (selected ? 'No appointment on this day.' : 'No appointment this month.')) + '</div>'
                    : '<table class="hz-wl-t ph-t ph-lt"><thead><tr><th>Patient</th><th>Telephone</th><th>Physio diagnosis</th><th>Given on</th><th>Status</th><th></th></tr></thead><tbody>' +
                      Object.keys(groups).sort().map(function (k) {
                        return (selected ? '' : '<tr class="ph-gday' + (k === d.today ? ' is-today' : '') + '"><td colspan="6">' + new Date(k + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' }) + (k === d.today ? ' &middot; today' : '') + '</td></tr>') + groups[k].map(rowOf).join('');
                      }).join('') + '</tbody></table>';
                box.innerHTML = head + '<div class="ph-lsearch"><i class="fas fa-search"></i><input type="search" id="phLSearch" placeholder="Search name, code or phone" value="' + esc(search) + '"></div><div class="ph-dcards">' + bodyHtml + '</div>';
                var inp = document.getElementById('phLSearch');
                inp.addEventListener('input', function () { search = inp.value.trim().toLowerCase(); var pos = inp.selectionStart; paintList(); var n = document.getElementById('phLSearch'); n.focus(); n.setSelectionRange(pos, pos); });
                var am = document.getElementById('phAllMonth'); if (am) am.addEventListener('click', function () { selected = null; paintGrid(); paintList(); });
            }
            document.getElementById('phCalF').addEventListener('click', function (e) {
                var b = e.target.closest('button'); if (!b) return; filter = b.getAttribute('data-f');
                this.querySelectorAll('button').forEach(function (x) { x.classList.toggle('is-on', x === b); });
                paintGrid(); paintList();
            });
            if (PH.today.slice(0, 7) === month && perDay[d.today]) selected = d.today;
            paintGrid(); paintList();
        }).catch(fail);
    }

    /* ---------------- Follow-up ---------------- */
    function followup() {
        tools.innerHTML = '<button type="button" class="hz-btn" id="phCsv"><i class="fas fa-file-excel"></i> Excel</button>';
        busy();
        get('followup').then(function (d) {
            sub.textContent = 'Patients whose last appointment passed without a physiotherapy visit (missed after ' + d.missed_days + ' day' + (d.missed_days === 1 ? '' : 's') + ', set in Settings), and appointments of the next 7 days.';
            var missed = d.missed.filter(function (a) { return a.status === 'missed'; }), late = d.missed.filter(function (a) { return a.status === 'late'; });
            body.innerHTML = '<div class="ph-kpis">' + card('Missed', missed.length, 'to call back', missed.length ? 'bad' : '') + card('Late', late.length, 'still within ' + d.missed_days + ' day(s)', late.length ? 'warn' : '') + card('Due in 7 days', d.due.length, '', 'info') + '</div>' +
                '<section class="hz-wl-panel ph-sec"><div class="ph-listh">Missed and late appointments</div>' + apptTable(d.missed, [COL.rdv, COL.name, COL.tel, COL.ins, COL.dx, COL.st, COL.open]) + '</section>' +
                '<section class="hz-wl-panel ph-sec"><div class="ph-listh">Due in the next 7 days</div>' + apptTable(d.due, [COL.rdv, COL.name, COL.tel, COL.ins, COL.dx, COL.st]) + '</section>';
            document.getElementById('phCsv').addEventListener('click', function () {
                csv('physio-follow-up-' + PH.today + '.csv', ['Appointment', 'Status', 'Days late', 'Patient', 'Code', 'Sex', 'Telephone', 'Insurance', 'Given on', 'Physio diagnosis'],
                    d.missed.concat(d.due).map(function (a) { return [fmt(a.rdv), STATUS[a.status][0], a.days_late || '', a.name, a.patient_id, a.sex, a.tel, a.insurance, fmt(a.set_on), a.diagnosis || '']; }));
            });
        }).catch(fail);
    }

    /* ---------------- Appointment report ---------------- */
    function appointments(from, to) {
        from = from || monthStart(PH.today); to = to || addDays(monthStart(addDays(monthStart(PH.today), 32)), -1);
        dateTools(from, to, appointments, '<button type="button" class="hz-btn" id="phCsv"><i class="fas fa-file-excel"></i> Excel</button><button type="button" class="hz-btn" onclick="window.print()"><i class="fas fa-print"></i> Print</button>');
        sub.textContent = 'Appointments (Next RDV) from ' + fmt(from) + ' to ' + fmt(to);
        busy();
        get('appointments', { from: from, to: to }).then(function (d) {
            var c = { attended: 0, upcoming: 0, late: 0, missed: 0 }; d.appointments.forEach(function (a) { c[a.status]++; });
            var due = c.attended + c.missed + c.late;
            var filter = 'all';
            var paint = function () {
                var list = filter === 'all' ? d.appointments : d.appointments.filter(function (a) { return a.status === filter; });
                document.getElementById('phApptList').innerHTML = apptTable(list, [COL.rdv, COL.name, COL.tel, COL.ins, COL.set, COL.dx, COL.st]);
            };
            body.innerHTML = '<div class="ph-kpis">' + card('Appointments', d.appointments.length, '') + card('Attended', c.attended, due ? Math.round(c.attended / due * 100) + '% of those due' : '', 'ok') +
                card('Missed', c.missed, '', c.missed ? 'bad' : '') + card('Late', c.late, '', c.late ? 'warn' : '') + card('Upcoming', c.upcoming, '', 'info') + '</div>' +
                '<div class="hz-wl-seg ph-seg" id="phApptSeg"><button type="button" class="is-on" data-f="all">All</button>' + Object.keys(STATUS).map(function (s) { return '<button type="button" data-f="' + s + '">' + STATUS[s][0] + ' <b>' + c[s] + '</b></button>'; }).join('') + '</div>' +
                '<section class="hz-wl-panel ph-sec" id="phApptList"></section>';
            paint();
            document.getElementById('phApptSeg').addEventListener('click', function (e) {
                var b = e.target.closest('button'); if (!b) return; filter = b.getAttribute('data-f');
                this.querySelectorAll('button').forEach(function (x) { x.classList.toggle('is-on', x === b); }); paint();
            });
            document.getElementById('phCsv').addEventListener('click', function () {
                csv('physio-appointments-' + from + '_' + to + '.csv', ['Appointment', 'Status', 'Came on', 'Days late', 'Patient', 'Code', 'Sex', 'Telephone', 'Insurance', 'Given on', 'Physio diagnosis'],
                    d.appointments.map(function (a) { return [fmt(a.rdv), STATUS[a.status][0], a.came_on ? fmt(a.came_on) : '', a.days_late || '', a.name, a.patient_id, a.sex, a.tel, a.insurance, fmt(a.set_on), a.diagnosis || '']; }));
            });
        }).catch(fail);
    }

    /* ---------------- Daily activity report ---------------- */
    function daily(date) {
        date = date || PH.today;
        tools.innerHTML = '<button type="button" class="hz-btn" id="phPrev"><i class="fas fa-chevron-left"></i></button><label class="ph-date">Date <input type="date" id="phDay" value="' + date + '"></label>' +
            '<button type="button" class="hz-btn" id="phNext"><i class="fas fa-chevron-right"></i></button><button type="button" class="hz-btn" id="phToday">Today</button>' +
            '<button type="button" class="hz-btn" id="phCsv"><i class="fas fa-file-excel"></i> Excel</button><button type="button" class="hz-btn" onclick="window.print()"><i class="fas fa-print"></i> Print</button>';
        document.getElementById('phDay').addEventListener('change', function () { daily(this.value); });
        document.getElementById('phPrev').addEventListener('click', function () { daily(addDays(date, -1)); });
        document.getElementById('phNext').addEventListener('click', function () { daily(addDays(date, 1)); });
        document.getElementById('phToday').addEventListener('click', function () { daily(PH.today); });
        sub.textContent = 'Patients seen in Physiotherapy on ' + fmt(date);
        busy();
        get('daily', { date: date }).then(function (d) {
            var r = d.rows, nw = r.filter(function (x) { return x.new; }).length, ex = r.filter(function (x) { return x.exam; }).length;
            var pains = r.filter(function (x) { return x.pain !== null && x.pain !== undefined; });
            var avg = pains.length ? (pains.reduce(function (s, x) { return s + (+x.pain); }, 0) / pains.length).toFixed(1) : '-';
            var rdv = r.filter(function (x) { return x.next_rdv; }).length;
            var tr = {}; r.forEach(function (x) { x.treatments.forEach(function (t) { tr[t] = (tr[t] || 0) + 1; }); });
            body.innerHTML = '<div class="ph-kpis">' + card('Patients seen', r.length, 'F ' + r.filter(function (x) { return x.sex === 'F'; }).length + ' / M ' + r.filter(function (x) { return x.sex === 'M'; }).length) +
                card('New / returning', nw + ' / ' + (r.length - nw), 'first physiotherapy visit') + card('Physio exams', ex, r.length - ex ? (r.length - ex) + ' without an exam' : 'all recorded', r.length - ex ? 'warn' : 'ok') +
                card('Average pain', avg, 'out of 10') + card('Next RDV given', rdv, '', 'info') + '</div>' +
                (Object.keys(tr).length ? '<section class="ph-panel ph-sec"><h3>Treatments given / planned today</h3>' + bars(tr) + '</section>' : '') +
                '<section class="hz-wl-panel ph-sec">' + (r.length ? '<table class="hz-wl-t ph-t"><thead><tr><th>#</th><th>Patient</th><th>Age / sex</th><th>Insurance</th><th>Case</th><th>Pain</th><th>Physio diagnosis</th><th>Treatments</th><th>Sessions</th><th>Next RDV</th><th></th></tr></thead><tbody>' +
                r.map(function (x, i) {
                    return '<tr><td>' + (i + 1) + '</td><td><b>' + esc(x.name) + '</b><div class="ph-sub">Code ' + esc(x.patient_id) + (x.tel ? ' &middot; ' + esc(x.tel) : '') + '</div></td><td>' + age(x.birth) + ' / ' + esc(x.sex) + '</td><td>' + esc(x.insurance || '-') + '</td>' +
                        '<td>' + (x.new ? '<span class="ph-badge ph-info">New</span>' : 'Returning') + '</td><td>' + (x.pain === null || x.pain === undefined ? '-' : '<b>' + esc(x.pain) + '</b>/10' + (x.pain_site ? '<div class="ph-sub">' + esc(x.pain_site) + '</div>' : '')) + '</td>' +
                        '<td>' + (x.exam ? esc(x.diagnosis || '-') : '<span class="ph-badge ph-warn">No physio exam</span>') + '</td><td>' + (x.treatments.length ? esc(x.treatments.join(', ')) : '-') + '</td><td>' + esc(x.sessions || '-') + '</td><td>' + fmt(x.next_rdv) + '</td>' +
                        '<td><a class="hz-btn hz-btn-sm" href="' + openLink(x.patient_id, d.date) + '">Open</a></td></tr>';
                }).join('') + '</tbody></table>' : '<div class="hz-wl-msg">No physiotherapy patient on this day.</div>') + '</section>';
            document.getElementById('phCsv').addEventListener('click', function () {
                csv('physio-daily-' + d.date + '.csv', ['#', 'Patient', 'Code', 'Age', 'Sex', 'Telephone', 'Insurance', 'Case', 'Pain', 'Pain site', 'Physio diagnosis', 'Treatments', 'Sessions', 'Next RDV'],
                    r.map(function (x, i) { return [i + 1, x.name, x.patient_id, age(x.birth), x.sex, x.tel, x.insurance, x.new ? 'New' : 'Returning', x.pain, x.pain_site, x.diagnosis, x.treatments.join('; '), x.sessions, x.next_rdv ? fmt(x.next_rdv) : '']; }));
            });
        }).catch(fail);
    }

    /* ---------------- Settings ---------------- */
    function settings() {
        tools.innerHTML = '';
        sub.textContent = 'Used by the Physio exam, the Calendar and Follow-up. Each part saves with its own button.';
        busy();
        fetch(API + 'settings.php', { credentials: 'same-origin' }).then(json).then(function (d) { paintSettings(d.settings, d.can_edit); }).catch(fail);
    }
    function paintSettings(s, canEdit) {
        var dis = canEdit ? '' : ' disabled';
        var modRow = function (m) {
            return '<div class="ph-mod" data-code="' + esc(m.code || '') + '"><input type="text" class="form-control" maxlength="60" value="' + esc(m.label) + '"' + dis + '>' +
                '<label class="ph-sw"><input type="checkbox"' + (m.active ? ' checked' : '') + dis + '> In use</label></div>';
        };
        body.innerHTML = (canEdit ? '' : '<div class="ph-note">Your role can read these settings but not change them (admin, director, data manager, physiotherapist or doctor).</div>') +
            '<div class="ph-grid">' +
            '<section class="ph-panel ph-set"><h3>Treatment options</h3><p>The choices under "Treatment given / planned" in the Physio exam. Untick "In use" to hide one; it stays on the exams that already have it.</p>' +
            '<div id="phMods">' + s.modalities.map(modRow).join('') + '</div>' +
            (canEdit ? '<button type="button" class="hz-btn" id="phAddMod"><i class="fas fa-plus"></i> Add an option</button>' : '') + '<div class="ph-save"><button type="button" class="hz-btn hz-btn-primary" data-save="modalities"' + dis + '>Save the options</button><span></span></div></section>' +
            '<section class="ph-panel ph-set"><h3>Session defaults</h3><p>Shown in the Physio exam with a "Use the default" button.</p>' +
            '<label class="ph-lab">Number of sessions <input type="number" class="form-control" id="phDefN" min="1" max="200" value="' + esc(s.default_sessions) + '"' + dis + '></label>' +
            '<label class="ph-lab">Frequency <select class="form-control" id="phDefF"' + dis + '>' + Object.keys(FREQ).map(function (k) { return '<option value="' + k + '"' + (+k === +s.default_frequency ? ' selected' : '') + '>' + FREQ[k] + '</option>'; }).join('') + '</select></label>' +
            '<div class="ph-save"><button type="button" class="hz-btn hz-btn-primary" data-save="defaults"' + dis + '>Save the defaults</button><span></span></div></section>' +
            '<section class="ph-panel ph-set"><h3>Missed-RDV rule</h3><p>An appointment with no physiotherapy visit is "late" for this many days after its date, then "missed" and listed in Follow-up.</p>' +
            '<label class="ph-lab">Days of grace <input type="number" class="form-control" id="phMiss" min="0" max="60" value="' + esc(s.missed_days) + '"' + dis + '></label>' +
            '<div class="ph-save"><button type="button" class="hz-btn hz-btn-primary" data-save="missed_days"' + dis + '>Save the rule</button><span></span></div></section>' +
            '<section class="ph-panel ph-set"><h3>Working days</h3><p>Days the physiotherapy unit sees patients. Other days are shaded "closed" in the Calendar.</p>' +
            '<div class="ph-days">' + [1, 2, 3, 4, 5, 6, 7].map(function (k) { return '<label class="ph-sw ph-dayck"><input type="checkbox" value="' + k + '"' + (s.working_days.indexOf(k) !== -1 ? ' checked' : '') + dis + '> ' + DAYS[k] + '</label>'; }).join('') + '</div>' +
            '<div class="ph-save"><button type="button" class="hz-btn hz-btn-primary" data-save="working_days"' + dis + '>Save the days</button><span></span></div></section>' +
            '</div>';
        if (!canEdit) return;
        document.getElementById('phAddMod').addEventListener('click', function () {
            document.getElementById('phMods').insertAdjacentHTML('beforeend', modRow({ code: '', label: '', active: 1 }));
            var last = document.querySelector('#phMods .ph-mod:last-child input[type=text]'); if (last) last.focus();
        });
        var put = function (key, value) {
            return fetch(API + 'settings.php', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ key: key, value: value }) }).then(json);
        };
        body.querySelectorAll('[data-save]').forEach(function (b) {
            b.addEventListener('click', function () {
                var note = b.parentNode.querySelector('span'), what = b.getAttribute('data-save'), p;
                note.className = ''; note.textContent = 'Saving...'; b.disabled = true;
                if (what === 'modalities') {
                    p = put('modalities', [].map.call(document.querySelectorAll('#phMods .ph-mod'), function (r) {
                        return { code: +r.getAttribute('data-code') || 0, label: r.querySelector('input[type=text]').value, active: r.querySelector('input[type=checkbox]').checked ? 1 : 0 };
                    }));
                } else if (what === 'defaults') {
                    p = put('default_sessions', document.getElementById('phDefN').value).then(function () { return put('default_frequency', document.getElementById('phDefF').value); });
                } else if (what === 'missed_days') {
                    p = put('missed_days', document.getElementById('phMiss').value);
                } else {
                    p = put('working_days', [].filter.call(document.querySelectorAll('.ph-days input'), function (c) { return c.checked; }).map(function (c) { return +c.value; }));
                }
                p.then(function (d) {
                    if (what === 'modalities') { paintSettings(d.settings, true); var n2 = document.querySelector('[data-save="modalities"] + span'); if (n2) { n2.className = 'ph-ok'; n2.textContent = 'Saved'; } return; }
                    note.className = 'ph-ok'; note.textContent = 'Saved'; b.disabled = false;
                }).catch(function (e) { note.className = 'ph-err'; note.textContent = e.message; b.disabled = false; });
            });
        });
    }

    ({ dashboard: dashboard, calendar: calendar, followup: followup, appointments: appointments, daily: daily, settings: settings })[PH.tab]();
})();
