<?php
/* ANC worklist body — the reference app's layout (localhost/anc) on the HEARTS shell and the
   Medisoft data (13 Sep 2026). Two views: TODAY'S QUEUE (who is here today, with the ANC
   columns G/P · GA · BP/Hb/Glu/MUAC · risk flags · status · next visit) and NEEDS ATTENTION
   (the register's action list: high-risk review, overdue contact, EDD within 14 days, past
   EDD, monitor, labs, dating). Right rail: the auto-flagged cohorts. Read only.
   Data: api/worklist.php (queue, host vitals, labs, IITT + ANC BP flags) merged client-side
   with api/anc_register.php (G/P, GA, Hb, glycemia, MUAC, danger signs, next visit, actions).
   Included by worklist.php when $hz_anc; expects $service, $date, $hz_wl. */
?>
<style>
.hz-anc { display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: 16px; align-items: start; }
@media (max-width: 1100px) { .hz-anc { grid-template-columns: 1fr; } }
.hz-anc-views { display: inline-flex; gap: 6px; background: #fff; border: 1px solid var(--hz-border); border-radius: 12px; padding: 5px; margin-bottom: 12px; }
.hz-anc-views button { display: inline-flex; align-items: center; gap: 8px; border: 0; background: transparent; padding: 8px 14px; border-radius: 9px; font: inherit; font-weight: 700; color: var(--hz-navy); cursor: pointer; }
.hz-anc-views button.is-on { background: var(--hz-navy); color: #fff; }
.hz-anc-views button.is-alert { color: var(--hz-danger); }
.hz-anc-views button.is-alert.is-on { background: #fdecec; color: var(--hz-danger); }
.hz-anc-views b { font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 999px; background: rgba(255,255,255,.22); }
.hz-anc-views button:not(.is-on) b { background: var(--hz-gray-bg); color: var(--hz-navy); }
.hz-anc-views button.is-alert:not(.is-on) b { background: var(--hz-danger); color: #fff; }
.hz-anc-pills { display: flex; flex-wrap: wrap; gap: 6px; background: #fff; border: 1px solid var(--hz-border); border-radius: 12px; padding: 6px; margin-bottom: 14px; }
.hz-anc-pills button { display: inline-flex; align-items: center; gap: 8px; border: 0; background: transparent; padding: 7px 12px; border-radius: 9px; font: inherit; font-size: 12.5px; font-weight: 600; color: #4a5563; cursor: pointer; }
.hz-anc-pills button.is-on { background: var(--hz-gray-bg); color: var(--hz-navy); }
.hz-anc-pills button.is-alert { color: var(--hz-danger); }
.hz-anc-pills button.is-alert.is-on { background: #fdecec; }
.hz-anc-pills b { font-size: 10.5px; font-weight: 800; min-width: 18px; text-align: center; padding: 1px 6px; border-radius: 999px; background: var(--hz-gray-bg); color: #5b6675; }
.hz-anc-pills button.is-alert b.nz { background: var(--hz-danger); color: #fff; }
.hz-anc-card { background: #fff; border: 1px solid var(--hz-border); border-radius: var(--hz-radius); box-shadow: var(--hz-shadow); overflow: clip; }
.hz-anc-cardhead { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 16px; border-bottom: 1px solid var(--hz-border); flex-wrap: wrap; }
.hz-anc-cardhead h3 { margin: 0; font-size: 15px; font-weight: 800; color: var(--hz-navy); }
.hz-anc-chips { display: inline-flex; flex-wrap: wrap; gap: 4px; }
.hz-anc-chips button { border: 0; background: transparent; padding: 5px 10px; border-radius: 999px; font: inherit; font-size: 12px; font-weight: 600; color: #4a5563; cursor: pointer; display: inline-flex; gap: 6px; align-items: center; }
.hz-anc-chips button.is-on { background: #e8f1fb; color: var(--hz-navy); }
.hz-anc-chips b { font-size: 10.5px; padding: 1px 6px; border-radius: 999px; background: var(--hz-gray-bg); color: #5b6675; font-weight: 800; }
.hz-anc-chips button.is-on b { background: var(--hz-navy); color: #fff; }
.hz-anc-filters { display: flex; gap: 10px; align-items: center; padding: 10px 16px; border-bottom: 1px solid var(--hz-border); flex-wrap: wrap; }
.hz-anc-filters .hz-wl-searchwrap { flex: 1 1 260px; max-width: 420px; }
.hz-anc-filters select { font: inherit; font-size: 12.5px; padding: 7px 10px; border: 1px solid var(--hz-border); border-radius: 8px; background: #fff; color: var(--hz-navy); }
.hz-anc-foot { display: flex; justify-content: space-between; align-items: center; padding: 10px 16px; font-size: 12px; color: var(--hz-muted); border-top: 1px solid var(--hz-border); }
.hz-anc-foot .hz-btn[disabled] { opacity: .4; }
.hz-anc-rail .hz-anc-card { padding: 12px 14px; }
.hz-anc-rail h4 { margin: 0 0 10px; font-size: 13px; font-weight: 800; color: var(--hz-navy); display: flex; align-items: center; gap: 8px; }
.hz-anc-rail-row { display: flex; gap: 10px; align-items: flex-start; padding: 9px 6px; border-radius: 9px; cursor: pointer; }
.hz-anc-rail-row:hover { background: var(--hz-gray-bg); }
.hz-anc-rail-row .ico { width: 30px; height: 30px; border-radius: 8px; display: grid; place-items: center; font-size: 14px; flex: none; }
.hz-anc-rail-row .n { font-size: 13px; font-weight: 800; color: var(--hz-navy); }
.hz-anc-rail-row .m { font-size: 11px; color: var(--hz-muted); }
.ico.is-danger { background: #fdecec; color: var(--hz-danger); } .ico.is-purple { background: #f1ecfb; color: #6d28d9; }
.ico.is-warn { background: #fff4e5; color: #b45309; } .ico.is-info { background: #e8f1fb; color: var(--hz-navy); }
.hz-anc .hz-wl-t td { vertical-align: top; }
.hz-anc-meas { font-size: 12px; color: #5b6675; white-space: nowrap; }
.hz-anc-meas b { color: #1f2937; font-weight: 700; } .hz-anc-meas i { font-style: normal; color: #9aa3b0; margin-right: 2px; }
.hz-anc-meas b.is-bad { color: var(--hz-danger); } .hz-anc-meas b.is-warn { color: #b45309; }
.hz-anc-status { display: inline-block; font-size: 10.5px; font-weight: 700; padding: 3px 9px; border-radius: 999px; white-space: nowrap; }
.hz-anc-status.booked { background: var(--hz-gray-bg); color: #5b6675; } .hz-anc-status.arrived { background: #e8f1fb; color: var(--hz-navy); }
.hz-anc-status.in_lab { background: #f1ecfb; color: #6d28d9; } .hz-anc-status.results { background: #fff4e5; color: #b45309; }
.hz-anc-status.completed { background: #e9f7ef; color: #1e7f4d; } .hz-anc-status.awaited { background: #fff; color: #5b6675; border: 1px dashed var(--hz-border); }
.hz-anc-risk { display: inline-block; font-size: 10px; font-weight: 800; letter-spacing: .4px; text-transform: uppercase; padding: 2px 7px; border-radius: 999px; }
.hz-anc-risk.r3 { background: #fdecec; color: var(--hz-danger); } .hz-anc-risk.r2 { background: #fff4e5; color: #b45309; }
.hz-anc-risk.r1 { background: #eef2f7; color: #5b6675; } .hz-anc-risk.r0 { background: #e9f7ef; color: #1e7f4d; }
.hz-anc-act { display: block; font-size: 11.5px; line-height: 1.35; }
.hz-anc-act.s3 { color: var(--hz-danger); font-weight: 700; } .hz-anc-act.s2 { color: #b45309; font-weight: 600; } .hz-anc-act.s1 { color: #5b6675; }
.hz-anc-sub { font-size: 11px; color: #9aa3b0; }
</style>

<div class="hz-wl-head">
    <div>
        <h1 class="hz-wl-h1"><?= htmlspecialchars($hz_wl['title']) ?></h1>
        <div class="hz-wl-sub" id="hzWlMeta"><?= htmlspecialchars($hz_wl['label']) ?></div>
    </div>
    <div class="hz-wl-tools">
        <label class="hz-wl-date"><span>Date</span><input type="date" id="hzWlDate" value="<?= htmlspecialchars($date) ?>"></label>
        <button type="button" class="hz-btn" id="hzWlToday">Today</button>
        <button type="button" class="hz-btn hz-btn-primary" id="hzWlRefresh"><i class="fas fa-sync-alt"></i> Refresh</button>
    </div>
</div>

<div class="hz-anc-views" id="ancViews" role="tablist">
    <button type="button" data-view="queue" class="is-on"><i class="fas fa-clipboard-list"></i> Today's queue <b id="ancNQueue">0</b></button>
    <button type="button" data-view="attention" class="is-alert"><i class="fas fa-exclamation-triangle"></i> Needs attention <b id="ancNAtt">0</b></button>
</div>

<div class="hz-anc">
    <div>
        <div class="hz-anc-pills" id="ancPills"></div>
        <div class="hz-anc-card">
            <div class="hz-anc-cardhead">
                <h3 id="ancCardTitle">Today's queue</h3>
                <div class="hz-anc-chips" id="ancChips"></div>
            </div>
            <div class="hz-anc-filters">
                <div class="hz-wl-searchwrap">
                    <svg class="hz-wl-searchico" viewBox="0 0 20 20" aria-hidden="true"><circle cx="8.8" cy="8.8" r="5.4"/><path d="m12.8 12.8 4 4"/></svg>
                    <input type="search" id="ancSearch" class="hz-wl-search" autocomplete="off" spellcheck="false" placeholder="Search by name, phone, code or patient id">
                </div>
                <select id="ancStatus"><option value="">Status: All</option><option value="awaited">Awaited</option><option value="arrived">Arrived</option><option value="in_lab">In lab</option><option value="results">Results ready</option><option value="completed">Completed</option></select>
                <select id="ancRisk"><option value="">Risk: All</option><option value="3">High only</option><option value="2">Moderate +</option><option value="0">Low only</option></select>
            </div>
            <div id="ancBody"><div class="hz-wl-msg">Loading&hellip;</div></div>
            <div class="hz-anc-foot" id="ancFoot"></div>
        </div>
    </div>
    <aside class="hz-anc-rail">
        <div class="hz-anc-card">
            <h4><i class="fas fa-bell"></i> Auto-flagged</h4>
            <div id="ancRail"></div>
        </div>
    </aside>
</div>

<script>
(function () {
    var SERVICE = <?= (int) $service ?>, CARE = <?= json_encode($hz_wl['care']) ?>;
    var S = { view: 'queue', pill: '', chip: 'all', status: '', risk: '', q: '', page: 1, per: 10, queue: [], reg: [], regBy: {}, counts: null, qcounts: null };
    var $ = function (id) { return document.getElementById(id); };
    var esc = function (t) { return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
    var fmt = function (iso) { if (!iso) return '–'; var d = new Date(iso.slice(0, 10) + 'T00:00:00'); return isNaN(d) ? iso : d.toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' }); };
    var dateEl = $('hzWlDate'), today = function () { return dateEl.value; };

    /* ---- merge the two feeds into one list of women ---- */
    function build() {
        S.regBy = {}; S.reg.forEach(function (r) { S.regBy[r.client_id] = r; });
        var rows = [];
        S.queue.forEach(function (q) {
            var r = S.regBy[q.client_id] || {};
            var status = q.completed ? 'completed' : (q.labs && q.labs.results > 0 && q.labs.awaiting === 0) ? 'results' : (q.labs && q.labs.awaiting > 0) ? 'in_lab' : 'arrived';
            var flags = (q.flags || []).map(function (f) { return { kind: f.kind, level: f.level === 'emergency' ? 3 : 2, text: f.text }; })
                .concat((r.flags || []).filter(function (f) { return f.kind !== 'bp' || !(q.flags || []).some(function (x) { return x.kind === 'bp'; }); }));
            var lvl = Math.max(r.risk_level || 0, q.severity === 'emergency' ? 3 : q.severity === 'priority' ? 2 : 0);
            var v = q.vitals || {};
            rows.push({ src: 'queue', id: q.client_id, name: q.name, upid: q.upid, tel: q.tel, age: q.age_days != null ? Math.floor(q.age_days / 365.25) : r.age,
                queue: q.queue, token: q.token, time: q.time, status: status, first: (r.visits || 0) <= 1 && !r.on_register ? true : (r.visits === 1),
                bp: v.sbp != null ? v.sbp + '/' + v.dbp : r.bp, hb: r.hb, glu: r.glycemia, muac: v.muac != null ? v.muac : r.muac,
                gravida: r.gravida, parity: r.parity, ga: r.ga_weeks, tri: r.trimester, edd: r.edd, dte: r.days_to_edd, next: r.next_visit,
                flags: flags, risk: lvl, actions: r.actions || [], overdue: r.overdue_days || 0, onReg: !!r.on_register, priority: lvl * 100 + (q.severity === 'emergency' ? 30 : 0) });
        });
        S.reg.forEach(function (r) {
            if (r.in_today) return;
            rows.push({ src: 'register', id: r.client_id, name: r.name, upid: r.upid, tel: r.tel, age: r.age, status: r.awaited ? 'awaited' : null,
                bp: r.bp, hb: r.hb, glu: r.glycemia, muac: r.muac, gravida: r.gravida, parity: r.parity, ga: r.ga_weeks, tri: r.trimester, edd: r.edd, dte: r.days_to_edd,
                next: r.next_visit, last: r.last_visit, flags: r.flags || [], risk: r.risk_level || 0, actions: r.actions || [], overdue: r.overdue_days || 0, onReg: true, priority: r.priority || 0 });
        });
        S.rows = rows;
    }
    var queueRows = function () { return S.rows.filter(function (r) { return r.src === 'queue' || r.status === 'awaited'; }); };
    var attRows   = function () { return S.rows.filter(function (r) { return r.src === 'register' && r.actions.length; }); };
    var hasFlag = function (r, k) { return r.flags.some(function (f) { return f.kind === k; }); };
    var hasAct  = function (r, c) { return r.actions.some(function (a) { return a.code === c; }); };

    function visible() {
        var q = S.q.toLowerCase();
        var list = S.view === 'queue' ? queueRows() : attRows();
        return list.filter(function (r) {
            if (q && (r.name + ' ' + (r.upid || '') + ' ' + (r.tel || '') + ' ' + r.id).toLowerCase().indexOf(q) === -1) return false;
            if (S.status && r.status !== S.status) return false;
            if (S.risk === '3' && r.risk < 3) return false; if (S.risk === '2' && r.risk < 2) return false; if (S.risk === '0' && r.risk > 0) return false;
            if (S.view === 'queue') {
                if (S.pill === 'awaited' && r.status !== 'awaited') return false;
                if (S.pill === 'inflow' && ['arrived', 'in_lab', 'results'].indexOf(r.status) === -1) return false;
                if (S.pill === 'completed' && r.status !== 'completed') return false;
                if (S.pill === 'first' && !r.first) return false;
                if (S.pill === 'high' && r.risk < 3) return false;
                if (S.chip === 'none' && r.flags.length) return false;
                if (S.chip !== 'all' && S.chip !== 'none' && !hasFlag(r, S.chip)) return false;
            } else {
                if (S.chip !== 'all' && !hasAct(r, S.chip)) return false;
            }
            return true;
        }).sort(function (a, b) {
            if (S.view === 'queue') return (b.risk - a.risk) || ((a.queue || 999) - (b.queue || 999)) || a.name.localeCompare(b.name);
            return (b.priority - a.priority) || a.name.localeCompare(b.name);
        });
    }

    function drawPills() {
        var Q = queueRows();
        var n = function (f) { return Q.filter(f).length; };
        var items = S.view === 'queue' ? [
            ['awaited',   'Awaited',          n(function (r) { return r.status === 'awaited'; }), 'far fa-clock'],
            ['inflow',    'Arrived / in flow', n(function (r) { return ['arrived', 'in_lab', 'results'].indexOf(r.status) > -1; }), 'far fa-check-circle'],
            ['completed', 'Visits completed', n(function (r) { return r.status === 'completed'; }), 'fas fa-stethoscope'],
            ['first',     'ANC 1st contacts', n(function (r) { return r.first && r.src === 'queue'; }), 'fas fa-user-plus'],
            ['high',      'High risk',        n(function (r) { return r.risk >= 3; }), 'fas fa-exclamation-triangle', 'alert']
        ] : [];
        $('ancPills').innerHTML = items.map(function (it) {
            return '<button type="button" data-pill="' + it[0] + '" class="' + (S.pill === it[0] ? 'is-on ' : '') + (it[4] ? 'is-alert' : '') + '"><i class="' + it[3] + '"></i> ' + it[1] + ' <b class="' + (it[2] ? 'nz' : '') + '">' + it[2] + '</b></button>';
        }).join('');
        $('ancPills').hidden = !items.length;
    }
    function drawChips() {
        var L = S.view === 'queue' ? queueRows() : attRows();
        var n = function (f) { return L.filter(f).length; };
        var items = S.view === 'queue' ? [
            ['all', 'All', L.length], ['anemia', 'Anemia', n(function (r) { return hasFlag(r, 'anemia'); })], ['bp', 'Raised BP', n(function (r) { return hasFlag(r, 'bp'); })],
            ['glycemia', 'Glycemia', n(function (r) { return hasFlag(r, 'glycemia'); })], ['muac', 'MUAC / nutrition', n(function (r) { return hasFlag(r, 'muac'); })],
            ['none', 'No flags', n(function (r) { return !r.flags.length; })]
        ] : [
            ['all', 'All', L.length], ['high_risk', 'High-risk review', n(function (r) { return hasAct(r, 'high_risk'); })], ['overdue', 'Overdue contact', n(function (r) { return hasAct(r, 'overdue'); })],
            ['edd_soon', 'EDD within 14 days', n(function (r) { return hasAct(r, 'edd_soon'); })], ['past_edd', 'Past EDD', n(function (r) { return hasAct(r, 'past_edd'); })],
            ['monitor', 'Monitor', n(function (r) { return hasAct(r, 'monitor'); })], ['labs', 'Labs missing', n(function (r) { return hasAct(r, 'labs'); })], ['dating', 'GA not computable', n(function (r) { return hasAct(r, 'dating'); })]
        ];
        $('ancChips').innerHTML = items.map(function (it) { return '<button type="button" data-chip="' + it[0] + '"' + (S.chip === it[0] ? ' class="is-on"' : '') + '>' + it[1] + ' <b>' + it[2] + '</b></button>'; }).join('');
        $('ancCardTitle').textContent = S.view === 'queue' ? "Today's queue" : 'Needs attention — women on the register, not in today\'s queue';
        $('ancStatus').hidden = S.view !== 'queue';
    }
    function drawRail() {
        var sevToday = queueRows().filter(function (r) { return r.risk >= 3; }).length;
        var A = attRows();
        var c = S.counts || {};
        var items = [
            ['severe', sevToday, 'is-danger', 'fas fa-exclamation-triangle', 'severe flags in today\'s queue', 'anemia / BP / glycemia / MUAC / danger signs', 'queue', 'high'],
            ['edd_soon', A.filter(function (r) { return hasAct(r, 'edd_soon'); }).length, 'is-purple', 'fas fa-baby', 'EDD within 14 days', 'confirm birth-preparedness plan', 'attention', 'edd_soon'],
            ['overdue', A.filter(function (r) { return hasAct(r, 'overdue'); }).length, 'is-warn', 'far fa-calendar-times', 'overdue for next contact', 'scheduled date passed, no visit yet', 'attention', 'overdue'],
            ['past_edd', A.filter(function (r) { return hasAct(r, 'past_edd'); }).length, 'is-danger', 'fas fa-question-circle', 'past EDD, no outcome', 'verify outcome / register the delivery', 'attention', 'past_edd'],
            ['dating', A.filter(function (r) { return hasAct(r, 'dating'); }).length, 'is-info', 'far fa-question-circle', 'GA not computable', 'missing LMP and EDD — update patient record', 'attention', 'dating']
        ];
        $('ancRail').innerHTML = items.map(function (it) {
            return '<div class="hz-anc-rail-row" data-go="' + it[6] + '" data-sel="' + it[7] + '"><div class="ico ' + it[2] + '"><i class="' + it[3] + '"></i></div><div><div class="n">' + it[1] + ' ' + esc(it[4]) + '</div><div class="m">' + esc(it[5]) + '</div></div></div>';
        }).join('') + (c.stale ? '<div class="hz-anc-sub" style="padding:8px 6px 0;">' + c.stale + ' older pregnancies past EDD by more than 6 weeks with no ANC discharge are not counted here.</div>' : '');
    }
    function meas(r) {
        var b = [];
        var bad = function (k) { var f = r.flags.filter(function (x) { return x.kind === k; })[0]; return f ? (f.level >= 3 ? ' class="is-bad"' : ' class="is-warn"') : ''; };
        b.push('<i>BP</i>' + (r.bp ? '<b' + bad('bp') + '>' + esc(r.bp) + '</b>' : '<b>–</b>'));
        b.push('<i>Hb</i>' + (r.hb != null ? '<b' + bad('anemia') + '>' + r.hb + '</b>' : '<b>–</b>'));
        b.push('<i>Glu</i>' + (r.glu != null ? '<b' + bad('glycemia') + '>' + r.glu + '</b>' : '<b>–</b>'));
        b.push('<i>MUAC</i>' + (r.muac != null ? '<b' + bad('muac') + '>' + r.muac + '</b>' : '<b>–</b>'));
        return '<span class="hz-anc-meas">' + b.join(' &nbsp;') + '</span>';
    }
    var STATUS = { awaited: 'Awaited', arrived: 'Arrived', in_lab: 'In lab', results: 'Results ready', completed: 'Completed' };
    function draw() {
        drawPills(); drawChips(); drawRail();
        $('ancNQueue').textContent = queueRows().length; $('ancNAtt').textContent = attRows().length;
        var rows = visible(), total = rows.length, pages = Math.max(1, Math.ceil(total / S.per)); if (S.page > pages) S.page = pages;
        var shown = rows.slice((S.page - 1) * S.per, S.page * S.per);
        if (!total) { $('ancBody').innerHTML = '<div class="hz-wl-msg">No patients match the selected filters.</div>'; }
        else if (S.view === 'queue') {
            $('ancBody').innerHTML = '<table class="hz-wl-t"><thead><tr><th>Patient</th><th>G/P</th><th>GA · trimester</th><th>BP · Hb · Glu · MUAC</th><th>Risk flags</th><th>Status</th><th>Next visit</th><th></th></tr></thead><tbody>' +
                shown.map(function (r) { return '<tr>' + cellPatient(r) +
                    '<td>' + gp(r) + '</td><td>' + ga(r) + '</td><td>' + meas(r) + '</td><td>' + flagsCell(r) + '</td>' +
                    '<td><span class="hz-anc-status ' + r.status + '">' + STATUS[r.status] + '</span>' + (r.time ? '<div class="hz-anc-sub">' + esc(r.time) + (r.token ? ' · tok ' + r.token : '') + '</div>' : '') + '</td>' +
                    '<td>' + (r.next ? fmt(r.next) : '<span class="hz-wl-ok">–</span>') + '</td>' + cellGo(r, r.src === 'queue' ? (r.status === 'completed' ? 'Review' : 'Open care') : 'Open record') + '</tr>'; }).join('') + '</tbody></table>';
        } else {
            $('ancBody').innerHTML = '<table class="hz-wl-t"><thead><tr><th>Patient</th><th>G/P</th><th>GA · EDD</th><th>Last · next contact</th><th>BP · Hb · Glu · MUAC</th><th>Risk</th><th>To do</th><th></th></tr></thead><tbody>' +
                shown.map(function (r) { return '<tr>' + cellPatient(r) + '<td>' + gp(r) + '</td><td>' + ga(r) + '</td>' +
                    '<td>' + (r.last ? fmt(r.last) : '<span class="hz-wl-ok">no ANC visit</span>') + '<br>' + (r.next ? (r.overdue ? '<b style="color:#b45309">' + fmt(r.next) + ' · ' + r.overdue + ' d late</b>' : fmt(r.next)) : '<span class="hz-wl-ok">not scheduled</span>') + '</td>' +
                    '<td>' + meas(r) + '</td><td><span class="hz-anc-risk r' + r.risk + '">' + ['Low', 'Watch', 'Moderate', 'High'][r.risk] + '</span></td>' +
                    '<td>' + r.actions.map(function (a) { return '<span class="hz-anc-act s' + a.sev + '">' + esc(a.text) + '</span>'; }).join('') + '</td>' + cellGo(r, 'Open record') + '</tr>'; }).join('') + '</tbody></table>';
        }
        $('ancFoot').innerHTML = '<span>' + (total ? 'Showing <b>' + ((S.page - 1) * S.per + 1) + '–' + Math.min(total, S.page * S.per) + '</b> of <b>' + total + '</b>' : 'No results') + '</span>' +
            '<span><button type="button" class="hz-btn hz-btn-sm" data-p="-1"' + (S.page === 1 ? ' disabled' : '') + '>‹</button> <b>' + S.page + '</b> <button type="button" class="hz-btn hz-btn-sm" data-p="1"' + (S.page >= pages ? ' disabled' : '') + '>›</button></span>';
        $('hzWlMeta').textContent = 'CPN · antenatal care · ' + new Date(today() + 'T00:00:00').toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) +
            ' · ' + queueRows().length + ' in today\'s queue · ' + (S.counts ? S.counts.total + ' open pregnancies on the register' : '');
    }
    function cellPatient(r) { return '<td><div class="hz-wl-name">' + esc(r.name) + '</div><div class="hz-anc-sub">' + esc(r.upid || ('#' + r.id)) + (r.age != null ? ' · ' + r.age + ' yr' : '') + (r.tel ? ' · ' + esc(r.tel) : '') + (r.onReg ? '' : ' · <span title="No open ANC record: Patient details not filled yet, or the pregnancy was discharged">no open ANC record</span>') + '</div></td>'; }
    function gp(r) { return (r.gravida != null || r.parity != null) ? '<b>' + (r.gravida != null ? 'G' + r.gravida : '') + (r.parity != null ? ' P' + r.parity : '') + '</b>' : '<span class="hz-wl-ok">–</span>'; }
    function ga(r) { var t = r.ga != null ? '<b>' + r.ga + ' w</b> · T' + r.tri : '<span class="hz-wl-ok">GA unknown</span>'; if (r.edd) t += '<div class="hz-anc-sub">EDD ' + fmt(r.edd) + (r.dte != null ? (r.dte < 0 ? ' · <b style="color:var(--hz-danger)">' + (-r.dte) + ' d ago</b>' : ' · in ' + r.dte + ' d') : '') + '</div>'; return t; }
    function flagsCell(r) { return r.flags.length ? r.flags.map(function (f) { return '<span class="hz-wl-flag is-' + (f.level >= 3 ? 'emergency' : 'priority') + '"><span>' + esc(f.text) + '</span></span>'; }).join('<br>') : '<span class="hz-wl-ok">' + (r.src === 'queue' ? 'clear' : '–') + '</span>'; }
    function cellGo(r, label) { return '<td class="hz-wl-go"><a class="hz-btn hz-btn-sm' + (label === 'Open care' ? ' hz-btn-primary' : '') + '" href="' + CARE + '?service=' + SERVICE + '&client_id=' + r.id + '&date=' + encodeURIComponent(today()) + '">' + label + '</a></td>'; }

    function load() {
        $('ancBody').innerHTML = '<div class="hz-wl-msg">Loading&hellip;</div>';
        return Promise.all([
            fetch(base_url + 'api/worklist.php?service=' + SERVICE + '&date=' + encodeURIComponent(today())).then(function (r) { return r.json(); }),
            fetch(base_url + 'api/anc_register.php?date=' + encodeURIComponent(today())).then(function (r) { return r.json(); })
        ]).then(function (res) {
            if (!res[0] || res[0].status !== 'success') throw new Error((res[0] && res[0].message) || 'queue');
            if (!res[1] || res[1].status !== 'success') throw new Error((res[1] && res[1].message) || 'register');
            S.queue = res[0].rows || []; S.qcounts = res[0].counts || null; S.reg = res[1].rows || []; S.counts = res[1].counts || null;
            build(); S.page = 1; draw();
        }).catch(function (e) { $('ancBody').innerHTML = '<div class="hz-wl-msg">Could not load: ' + esc(e.message) + '. Try Refresh.</div>'; });
    }
    $('ancViews').addEventListener('click', function (e) { var b = e.target.closest('[data-view]'); if (!b) return; S.view = b.dataset.view; S.pill = ''; S.chip = 'all'; S.page = 1;
        this.querySelectorAll('button').forEach(function (x) { x.classList.toggle('is-on', x === b); }); draw(); });
    $('ancPills').addEventListener('click', function (e) { var b = e.target.closest('[data-pill]'); if (!b) return; S.pill = S.pill === b.dataset.pill ? '' : b.dataset.pill; S.page = 1; draw(); });
    $('ancChips').addEventListener('click', function (e) { var b = e.target.closest('[data-chip]'); if (!b) return; S.chip = b.dataset.chip; S.page = 1; draw(); });
    $('ancRail').addEventListener('click', function (e) { var b = e.target.closest('[data-go]'); if (!b) return; S.view = b.dataset.go; S.pill = ''; S.chip = 'all'; S.status = ''; S.risk = ''; $('ancStatus').value = ''; $('ancRisk').value = '';
        if (S.view === 'queue') S.pill = b.dataset.sel; else S.chip = b.dataset.sel;
        $('ancViews').querySelectorAll('button').forEach(function (x) { x.classList.toggle('is-on', x.dataset.view === S.view); }); S.page = 1; draw(); });
    $('ancFoot').addEventListener('click', function (e) { var b = e.target.closest('[data-p]'); if (!b) return; S.page += parseInt(b.dataset.p, 10); draw(); });
    $('ancSearch').addEventListener('input', function () { S.q = this.value.trim(); S.page = 1; draw(); });
    $('ancStatus').addEventListener('change', function () { S.status = this.value; S.page = 1; draw(); });
    $('ancRisk').addEventListener('change', function () { S.risk = this.value; S.page = 1; draw(); });
    dateEl.addEventListener('change', load);
    $('hzWlRefresh').addEventListener('click', load);
    $('hzWlToday').addEventListener('click', function () { var n = new Date(); dateEl.value = n.getFullYear() + '-' + String(n.getMonth() + 1).padStart(2, '0') + '-' + String(n.getDate()).padStart(2, '0'); load(); });
    load();
    setInterval(load, 60000);
})();
</script>
