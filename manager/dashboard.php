<?php
include "../link2.php";

// Get current date for "Today" calculations
$currentDate = date('Y-m-d');
$currentDateDisplay = date('d/m/Y');
$todayFormatted = date('M d, Y');

// Initialize filter values (these would come from POST/GET in production)
$fromDate = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-01');
$toDate = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');
// get hc from address table
$db = (new Database())->connect();
$add = $db->prepare("SELECT hc FROM address WHERE address_id = 1");
$add->execute();
$address = $add->fetch(PDO::FETCH_ASSOC);


$facilityName = $address['hc'] . ' Health Center';

// Format dates for display (dd/mm/yyyy)
$fromDateDisplay = DateTime::createFromFormat('Y-m-d', $fromDate)->format('d/m/Y');
$toDateDisplay = DateTime::createFromFormat('Y-m-d', $toDate)->format('d/m/Y');

$metricsData = [
    'total_patients' => ['total' => 0, 'today' => 0],
    'opd_patients' => ['total' => 0, 'today' => 0],
    'lab_exams' => ['total' => 0, 'today' => 0],
    'pharmacy' => ['total' => 0, 'today' => 0],
    'imci_visits' => ['total' => 0, 'today' => 0],
    'sales_invoices' => ['total' => 0, 'today' => 0],
    'irembo_transactions' => ['total' => 0, 'today' => 0],
    'maternity_visits' => ['total' => 0, 'today' => 0],
    'anc_visits' => ['total' => 0, 'today' => 0],
    'family_planning' => ['total' => 0, 'today' => 0],
    'mental_health' => ['total' => 0, 'today' => 0],
    'ncds_management' => ['total' => 0, 'today' => 0],
    'ipd_visits' => ['total' => 0, 'today' => 0],
    'dentistry' => ['total' => 0, 'today' => 0],
    'transfer' => ['total' => 0, 'today' => 0],
    'surgery' => ['total' => 0, 'today' => 0],
    'echography' => ['total' => 0, 'today' => 0],
    'ophthalmology' => ['total' => 0, 'today' => 0],
    'e_transfer' => ['total' => 0, 'today' => 0],
    'e_transfer_shared' => ['total' => 0, 'today' => 0],
    'e_transfer_not_shared' => ['total' => 0, 'today' => 0]
];


// Get the current request path and adjust API base path accordingly
$serverName = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$apiBaseUrl = $isHttps . '://' . $serverName;
require_once __DIR__ . '/../config/app_paths.php';
$base_url = app_url('app/api/patients/');
$apiPatientMetricsUrl =  $base_url . '/patientMetrics.php';
$apiServiceMetricsUrl = $base_url . '/serviceMetrics.php';
?>
<?php
require __DIR__ . '/sections/shell.php';
$userName = isset($_SESSION['name']) ? mb_substr((string) $_SESSION['name'], 0, 28, 'UTF-8') : 'Guest';
ms_shell_open([
    'title'    => 'Usage dashboard',
    'active'   => 'dashboard.php',
    'facility' => $facilityName,
    'css'      => ['assets/css/dashboard.css'],
]);
?>
            <section class="page" id="captureArea">

                <div class="print-only print-header">
                    <h1>Usage dashboard — <?= htmlspecialchars($facilityName) ?></h1>
                    <div class="meta"><span class="js-range-text"></span><br>Printed by <?= htmlspecialchars($userName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                </div>

                <div class="page-header no-print">
                    <div class="page-title">
                        <h1>Usage dashboard</h1>
                        <p><?= htmlspecialchars($facilityName) ?> · <span class="js-range-text"></span></p>
                    </div>
                    <div class="page-actions no-capture">
                        <button class="btn" id="btnRefresh" type="button"><span class="h-icon" data-icon="refresh"></span> Refresh</button>
                        <button class="btn" id="btnPrint" type="button"><span class="h-icon" data-icon="print"></span> Print</button>
                        <button class="btn" id="screenshotBtn" type="button"><span class="h-icon" data-icon="download"></span> Screenshot</button>
                    </div>
                </div>

                <!-- Period -->
                <form class="period-bar mb-4 no-capture no-print" id="filterForm" autocomplete="off">
                    <div class="btn-group" role="group" aria-label="Period presets">
                        <button type="button" class="btn small" data-preset="today">Today</button>
                        <button type="button" class="btn small" data-preset="7d">Last 7 days</button>
                        <button type="button" class="btn small" data-preset="month">This month</button>
                        <button type="button" class="btn small" data-preset="lastmonth">Last month</button>
                    </div>
                    <div class="date-wrap" id="dateWrap">
                        <span class="date-label">From</span>
                        <input type="date" id="from_date" name="from_date" value="<?= htmlspecialchars($fromDate) ?>" required>
                        <span class="date-label">To</span>
                        <input type="date" id="to_date" name="to_date" value="<?= htmlspecialchars($toDate) ?>" required>
                        <button type="submit" class="btn-apply">Apply</button>
                    </div>
                    <span class="range-label" id="lastUpdated"></span>
                </form>

                <div id="errorAlert" class="alert-box danger hidden" role="alert">
                    <span class="h-icon" data-icon="alert"></span>
                    <div><b id="errorTitle">Could not load the dashboard</b><span id="errorMessage"></span></div>
                </div>

                <!-- Headline numbers -->
                <div class="stats cols-4">
                    <div class="stat s1">
                        <div class="label">Patients received</div>
                        <div class="value" id="total_patients">–</div>
                        <div class="stat-sub">Today <b id="total_patients_today">–</b></div>
                        <div class="icon-pill"><span class="h-icon" data-icon="users"></span></div>
                    </div>
                    <div class="stat s2">
                        <div class="label">OPD consultations</div>
                        <div class="value" id="opd_patients">–</div>
                        <div class="stat-sub">Today <b id="opd_patients_today">–</b></div>
                        <div class="icon-pill"><span class="h-icon" data-icon="stethoscope"></span></div>
                    </div>
                    <div class="stat s5">
                        <div class="label">Lab exams</div>
                        <div class="value" id="lab_exams">–</div>
                        <div class="stat-sub">Today <b id="lab_exams_today">–</b></div>
                        <div class="icon-pill"><span class="h-icon" data-icon="flask"></span></div>
                    </div>
                    <div class="stat s4">
                        <div class="label">Pharmacy dispensed</div>
                        <div class="value" id="pharmacy">–</div>
                        <div class="stat-sub">Today <b id="pharmacy_today">–</b></div>
                        <div class="icon-pill"><span class="h-icon" data-icon="pill"></span></div>
                    </div>
                </div>

                <div class="grid-2">
                    <!-- Service activity -->
                    <div class="panel">
                        <div class="panel-header">
                            <div>
                                <h2>Service activity</h2>
                                <div class="sub">Patients seen per service in the selected period, and today. Bars compare services within the same group.</div>
                            </div>
                            <div class="spacer"></div>
                            <div class="btn-group no-capture" id="groupFilter" role="group" aria-label="Filter by group">
                                <button type="button" class="btn small active" data-group="all">All</button>
                                <button type="button" class="btn small" data-group="clinical">Clinical</button>
                                <button type="button" class="btn small" data-group="mch">Mother &amp; child</button>
                                <button type="button" class="btn small" data-group="diag">Diagnostics</button>
                                <button type="button" class="btn small" data-group="finance">Finance</button>
                                <button type="button" class="btn small" data-group="referral">Referrals</button>
                            </div>
                        </div>
                        <div class="table-wrap">
                            <table class="tbl compact svc-table">
                                <thead>
                                    <tr>
                                        <th>Service</th>
                                        <th class="num sortable" data-sort="range">Period <span class="h-icon" data-icon="sort"></span></th>
                                        <th class="share">Volume within group</th>
                                        <th class="num sortable" data-sort="today">Today <span class="h-icon" data-icon="sort"></span></th>
                                    </tr>
                                </thead>
                                <tbody id="svcBody">
                                    <tr><td colspan="4"><div class="table-empty">Loading…</div></td></tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="panel-footer small muted" id="svcFooter">&nbsp;</div>
                    </div>

                    <!-- Right rail -->
                    <div>
                        <div class="insight">
                            <h3><span class="h-icon" data-icon="transfer"></span> e-Transfer to HIE <span class="spacer"></span><span class="rate-pill" id="etRate">–</span></h3>
                            <div class="rail-big"><span class="n" id="e_transfer">–</span><span class="l">transfers · today <b id="e_transfer_today">–</b></span></div>
                            <div class="progress-row"><span>Shared to HIE</span><b id="e_transfer_shared">–</b></div>
                            <div class="progress-bar"><div class="fill success" id="etBar" style="width:0%"></div></div>
                            <div class="kv"><span class="k">Not shared</span><span class="v text-danger" id="e_transfer_not_shared">–</span></div>
                        </div>

                        <div class="insight">
                            <h3><span class="h-icon" data-icon="file"></span> Billing</h3>
                            <div class="kv"><span class="k">Sales invoices</span><span class="v"><span id="sales_invoices">–</span><small>today <span id="sales_invoices_today">–</span></small></span></div>
                            <div class="kv"><span class="k">IremboPay transactions</span><span class="v"><span id="irembo_transactions">–</span><small>today <span id="irembo_transactions_today">–</span></small></span></div>
                        </div>

                        <div class="insight" id="attention">
                            <h3><span class="h-icon" data-icon="bell"></span> Needs attention</h3>
                            <div id="attentionBody"><div class="empty-state-small">Loading…</div></div>
                        </div>
                    </div>
                </div>

            </section>
<?php ms_shell_close(); ?>
    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
    <script>
    (function () {
        'use strict';
        const API_PATIENT_METRICS = "<?= $apiPatientMetricsUrl ?>";
        const API_SERVICE_METRICS = "<?= $apiServiceMetricsUrl ?>";
        const TODAY = "<?= $currentDate ?>";

        // API service name -> row definition (label, group, icon, element id)
        const SERVICES = [
            { api: 'OPD',                 id: 'opd_patients',        label: 'OPD',                   group: 'clinical', icon: 'stethoscope' },
            { api: 'IMCI',                id: 'imci_visits',         label: 'PCIME',                 group: 'clinical', icon: 'user' },
            { api: 'NCDS MANAGEMENT',     id: 'ncds_management',     label: 'NCDs management',       group: 'clinical', icon: 'heart' },
            { api: 'MENTAL HEALTH',       id: 'mental_health',       label: 'Mental health',         group: 'clinical', icon: 'activity' },
            { api: 'IPD',                 id: 'ipd_visits',          label: 'Hospitalisation',       group: 'clinical', icon: 'bed' },
            { api: 'DENTISTRY',           id: 'dentistry',           label: 'Dentistry',             group: 'clinical', icon: 'clipboard' },
            { api: 'SURGERY',             id: 'surgery',             label: 'Surgery',               group: 'clinical', icon: 'plus' },
            { api: 'OPHTALMOLOGY',        id: 'ophthalmology',       label: 'Ophthalmology',         group: 'clinical', icon: 'eye' },
            { api: 'ANC',                 id: 'anc_visits',          label: 'ANC (CPN)',             group: 'mch',      icon: 'baby' },
            { api: 'MATERNITY',           id: 'maternity_visits',    label: 'Maternity',             group: 'mch',      icon: 'baby' },
            { api: 'FAMILY PLANNING',     id: 'family_planning',     label: 'Family planning',       group: 'mch',      icon: 'users' },
            { api: 'LABORATORY',          id: 'lab_exams',           label: 'Laboratory',            group: 'diag',     icon: 'flask' },
            { api: 'ECHOGRAPHY',          id: 'echography',          label: 'Echography',            group: 'diag',     icon: 'activity' },
            { api: 'PHARMACY',            id: 'pharmacy',            label: 'Pharmacy',              group: 'diag',     icon: 'pill' },
            { api: 'SALES INVOICES',      id: 'sales_invoices',      label: 'Sales invoices',        group: 'finance',  icon: 'file' },
            { api: 'IREMBO TRANSACTIONS', id: 'irembo_transactions', label: 'IremboPay transactions',group: 'finance',  icon: 'globe' },
            { api: 'TRANSFER',            id: 'transfer',            label: 'Transfers',             group: 'referral', icon: 'arrow-right' },
            { api: 'E-TRANSFER',          id: 'e_transfer',          label: 'e-Transfers',           group: 'referral', icon: 'transfer' }
        ];
        // Shown in the rail only (sub-counts of e-Transfer)
        const RAIL_ONLY = { 'E-TRANSFER SHARED': 'e_transfer_shared', 'E-TRANSFER NOT SHARED': 'e_transfer_not_shared' };
        const GROUPS = { clinical: 'Clinical care', mch: 'Mother & child', diag: 'Diagnostics & pharmacy', finance: 'Finance', referral: 'Referrals', other: 'Other' };

        const $ = (s) => document.querySelector(s);
        const $$ = (s) => Array.from(document.querySelectorAll(s));
        const esc = (s) => String(s == null ? '' : s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
        const fmt = (n) => Number(n || 0).toLocaleString();
        const icon = (n) => window.Icons ? Icons.svg(n) : '';
        const setText = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };

        let state = { rows: [], group: 'all', sort: null, patients: null };

        // ---------- Dates ----------
        const iso = (d) => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        const pretty = (s) => { if (!s) return ''; const d = new Date(s + 'T00:00:00'); return d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }); };
        function presetRange(p) {
            const t = new Date(TODAY + 'T00:00:00');
            if (p === 'today') return [iso(t), iso(t)];
            if (p === '7d') { const f = new Date(t); f.setDate(f.getDate() - 6); return [iso(f), iso(t)]; }
            if (p === 'month') return [iso(new Date(t.getFullYear(), t.getMonth(), 1)), iso(t)];
            if (p === 'lastmonth') return [iso(new Date(t.getFullYear(), t.getMonth() - 1, 1)), iso(new Date(t.getFullYear(), t.getMonth(), 0))];
        }
        function markPreset() {
            const f = $('#from_date').value, t = $('#to_date').value;
            let hit = null;
            $$('[data-preset]').forEach(b => { const r = presetRange(b.dataset.preset); const on = r[0] === f && r[1] === t; b.classList.toggle('active', on); if (on) hit = b; });
            $('#dateWrap').classList.toggle('is-on', !hit);
        }
        function rangeText(f, t) { return f === t ? pretty(f) : pretty(f) + ' – ' + pretty(t); }

        // ---------- Load ----------
        async function loadMetrics() {
            const fromDate = $('#from_date').value, toDate = $('#to_date').value;
            if (fromDate && toDate && fromDate > toDate) { showError('“From” date cannot be later than “To” date.', 'Check the dates'); return; }
            hideError();
            markPreset();
            $$('.js-range-text').forEach(el => el.textContent = rangeText(fromDate, toDate));
            history.replaceState(null, '', '?from_date=' + encodeURIComponent(fromDate) + '&to_date=' + encodeURIComponent(toDate));
            setLoading(true);
            try {
                const q = `?from_date=${encodeURIComponent(fromDate)}&to_date=${encodeURIComponent(toDate)}`;
                const [pr, sr] = await Promise.all([fetch(API_PATIENT_METRICS + q), fetch(API_SERVICE_METRICS + q)]);
                if (!pr.ok) throw new Error('Patient metrics returned ' + pr.status);
                if (!sr.ok) throw new Error('Service metrics returned ' + sr.status);
                const pj = await pr.json(), sj = await sr.json();
                if (!pj || !pj.metrics || !sj || !Array.isArray(sj.services)) throw new Error('Unexpected response from the metrics service.');
                render(pj, sj);
                $('#lastUpdated').textContent = 'Updated ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            } catch (err) {
                console.error(err);
                showError(err.message);
                resetAll();
                $('#svcBody').innerHTML = '<tr><td colspan="4"><div class="table-empty">' + icon('alert') + 'No data — check the connection and refresh.</div></td></tr>';
            } finally {
                setLoading(false);
            }
        }
        function resetAll() {
            [...SERVICES.map(d => d.id), 'total_patients', 'e_transfer_shared', 'e_transfer_not_shared'].forEach(id => { setText(id, '–'); setText(id + '_today', '–'); });
            $('#etBar').style.width = '0%';
            $('#etRate').textContent = '–'; $('#etRate').className = 'rate-pill';
            $('#attentionBody').innerHTML = '<div class="empty-state-small">No data</div>';
            $('#svcFooter').innerHTML = '&nbsp;';
        }
        function setLoading(on) {
            $('#btnRefresh').classList.toggle('loading', on);
            if (on) $$('.stat .value').forEach(el => { el.textContent = '–'; el.classList.add('is-loading'); });
            else $$('.stat .value').forEach(el => el.classList.remove('is-loading'));
        }
        function showError(msg, title) { setText('errorTitle', title || 'Could not load the dashboard'); setText('errorMessage', ' ' + msg); $('#errorAlert').classList.remove('hidden'); }
        function hideError() { $('#errorAlert').classList.add('hidden'); }

        // ---------- Render ----------
        function render(patientData, serviceData) {
            const m = patientData.metrics || {};
            const totalRange = Number(m.total_patients_range || 0);
            state.patients = totalRange;
            setText('total_patients', fmt(totalRange));
            setText('total_patients_today', fmt(m.total_patients_today));

            const byName = {};
            (serviceData.services || []).forEach(s => { if (s.service) byName[String(s.service).toUpperCase()] = s; });

            const rows = SERVICES.map(def => {
                const s = byName[def.api] || {};
                delete byName[def.api];
                return Object.assign({}, def, { range: Number(s.total_patients_range || 0), today: Number(s.total_patients_today || 0) });
            });
            Object.entries(RAIL_ONLY).forEach(([api, id]) => {
                const s = byName[api] || {}; delete byName[api];
                rows.push({ api, id, railOnly: true, range: Number(s.total_patients_range || 0), today: Number(s.total_patients_today || 0) });
            });
            // Any service the API returns that the dashboard doesn't know yet
            Object.values(byName).forEach(s => rows.push({ api: s.service, id: null, label: s.service, group: 'other', icon: 'info', range: Number(s.total_patients_range || 0), today: Number(s.total_patients_today || 0) }));
            state.rows = rows;

            // Numbers that appear as ids (headline strip + rail)
            rows.forEach(r => { if (r.id) { setText(r.id, fmt(r.range)); setText(r.id + '_today', fmt(r.today)); } });


            // e-Transfer
            const et = rows.find(r => r.id === 'e_transfer').range;
            const sh = rows.find(r => r.id === 'e_transfer_shared').range;
            const pct = et ? Math.round(100 * sh / et) : null;
            $('#etBar').style.width = (pct || 0) + '%';
            $('#etBar').className = 'fill ' + (pct == null ? '' : pct >= 90 ? 'success' : pct >= 70 ? 'warning' : 'danger');
            const rate = $('#etRate');
            rate.textContent = pct == null ? 'No transfers' : pct + '% shared';
            rate.className = 'rate-pill ' + (pct == null ? 'ok' : pct >= 90 ? 'good' : pct >= 70 ? 'warn' : 'bad');

            const inv = rows.find(r => r.id === 'sales_invoices').range;
            const notShared = rows.find(r => r.id === 'e_transfer_not_shared').range;

            renderTable();
            renderAttention(rows, { notShared, totalRange, inv });
        }

        function renderTable() {
            let rows = state.rows.filter(r => !r.railOnly && (state.group === 'all' || r.group === state.group));
            const gmax = {};
            rows.forEach(r => { gmax[r.group] = Math.max(gmax[r.group] || 1, r.range); });
            let html = '';
            if (state.sort) {
                rows = rows.slice().sort((a, b) => b[state.sort] - a[state.sort]);
                html = rows.map(r => rowHtml(r, gmax[r.group])).join('');
            } else {
                Object.keys(GROUPS).forEach(g => {
                    const gr = rows.filter(r => r.group === g);
                    if (!gr.length) return;
                    if (state.group === 'all') html += `<tr class="grp"><td colspan="4">${esc(GROUPS[g])}</td></tr>`;
                    html += gr.map(r => rowHtml(r, gmax[g])).join('');
                });
            }
            $('#svcBody').innerHTML = html || '<tr><td colspan="4"><div class="table-empty">No services in this group.</div></td></tr>';
            const active = rows.filter(r => r.range > 0).length;
            $('#svcFooter').textContent = `${active} of ${rows.length} services recorded activity in this period`;
            $$('.svc-table th.sortable').forEach(th => th.classList.toggle('sorted', th.dataset.sort === state.sort));
        }
        function rowHtml(r, max) {
            const w = Math.round(100 * r.range / max);
            return `<tr class="g-${r.group}${r.range ? '' : ' is-muted'}">
                <td><div class="svc"><span class="svc-ico">${icon(r.icon)}</span>${esc(r.label)}</div></td>
                <td class="num"><b>${fmt(r.range)}</b></td>
                <td class="share"><div class="share-wrap"><div class="bar-track"><div class="bar-fill" style="width:${w}%"></div></div></div></td>
                <td class="num today">${r.today ? '<b>' + fmt(r.today) + '</b>' : '0'}</td>
            </tr>`;
        }

        function renderAttention(rows, x) {
            const items = [];
            const notShared = x.notShared;
            if (notShared > 0) items.push(['danger', 'alert', `${fmt(notShared)} e-Transfer${notShared > 1 ? 's' : ''} not shared to HIE`, 'Receiving facilities cannot see these referrals.']);
            if (x.totalRange > 0 && x.inv === 0) items.push(['warning', 'file', 'No sales invoices recorded', 'Patients were received but nothing was billed in this period.']);
            const periodIsToday = $('#from_date').value === TODAY && $('#to_date').value === TODAY;
            const core = rows.filter(r => ['opd_patients', 'lab_exams', 'pharmacy'].includes(r.id) && r.today === 0);
            if (!periodIsToday && core.length && new Date().getHours() >= 11) items.push(['warning', 'clock', 'Quiet today: ' + core.map(r => r.label).join(', '), 'No activity recorded yet today.']);
            const idle = rows.filter(r => !r.railOnly && r.group !== 'other' && r.range === 0);
            let html = items.map(([c, ic, t, m]) => `<div class="alert-row"><span class="ico ${c}">${icon(ic)}</span><div><strong>${esc(t)}</strong><span class="meta">${esc(m)}</span></div></div>`).join('');
            if (idle.length) html += `<div class="alert-row"><span class="ico">${icon('info')}</span><div><strong>No activity in this period</strong><div class="idle-list">${idle.map(r => `<span class="badge b-neutral">${esc(r.label)}</span>`).join('')}</div></div></div>`;
            $('#attentionBody').innerHTML = html || `<div class="empty-state-small">${icon('check')} All services are recording activity.</div>`;
        }

        // ---------- Events ----------
        $('#filterForm').addEventListener('submit', e => { e.preventDefault(); loadMetrics(); });
        $$('[data-preset]').forEach(b => b.addEventListener('click', () => {
            const r = presetRange(b.dataset.preset);
            $('#from_date').value = r[0]; $('#to_date').value = r[1];
            loadMetrics();
        }));
        $('#btnRefresh').addEventListener('click', loadMetrics);
        $('#btnPrint').addEventListener('click', () => window.print());
        $('#groupFilter').addEventListener('click', e => {
            const b = e.target.closest('[data-group]'); if (!b) return;
            state.group = b.dataset.group;
            $$('#groupFilter .btn').forEach(x => x.classList.toggle('active', x === b));
            renderTable();
        });
        $$('.svc-table th.sortable').forEach(th => th.addEventListener('click', () => {
            state.sort = state.sort === th.dataset.sort ? null : th.dataset.sort;
            renderTable();
        }));

        const stamp = () => { const d = new Date(), p = n => String(n).padStart(2, '0'); return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}_${p(d.getHours())}-${p(d.getMinutes())}-${p(d.getSeconds())}`; };
        $('#screenshotBtn').addEventListener('click', function () {
            const area = $('#captureArea');
            area.classList.add('capturing');
            html2canvas(area, { scale: 2, useCORS: true, backgroundColor: getComputedStyle(document.body).backgroundColor })
                .then(canvas => {
                    const a = document.createElement('a');
                    a.download = 'dashboard_' + stamp() + '.png';
                    a.href = canvas.toDataURL('image/png');
                    a.click();
                })
                .finally(() => area.classList.remove('capturing'));
        });

        document.addEventListener('DOMContentLoaded', loadMetrics);
    })();
    </script>
</body>

</html>
