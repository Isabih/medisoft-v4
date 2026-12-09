<?php require_once __DIR__ . '/../config/user_privileges.php'; ms_require_page('data_manager'); /* 9 Dec 2026: Settings -> User privileges */ ?>
<?php
/* manager/dashboard_metrics.php - Dashboard Metrics (25 Nov 2026).
   The card view of the facility's activity: one card per service with the total for the chosen period and
   the figure for today, as the original manager dashboard showed it. Same figures as the Usage Dashboard
   (dashboard.php): both read app/api/patients/patientMetrics.php and serviceMetrics.php. */
session_start();
if (empty($_SESSION['valid_user'])) {
    header('Location: ../login.php');
    exit;
}
include '../link2.php';
require_once __DIR__ . '/../config/app_paths.php';
require __DIR__ . '/sections/shell.php';

$h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$valid = function ($d) { return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d); };
$fromDate = $valid($_GET['from_date'] ?? null) ? $_GET['from_date'] : date('Y-m-01');
$toDate = $valid($_GET['to_date'] ?? null) ? $_GET['to_date'] : date('Y-m-d');

$facilityName = '';
try {
    $db = (new Database())->connect();
    $st = $db->query('SELECT hc FROM address WHERE address_id = 1');
    $hc = trim((string) ($st ? $st->fetchColumn() : ''));
    if ($hc !== '') $facilityName = $hc . ' Health Center';
} catch (Throwable $e) {
    error_log('[dashboard_metrics] ' . $e->getMessage());
}

$apiBase = rtrim(app_url('app/api/patients/'), '/');

/* one card per figure: element id, label, colour, icon, the service name the API returns */
$cards = [
    ['total_patients',        'Total patient received',    '#dc3545', 'home',        null],
    ['opd_patients',          'Total OPD patients',        '#17a2b8', 'stethoscope', 'OPD'],
    ['lab_exams',             'Total lab exams',           '#f0b400', 'flask',       'LABORATORY'],
    ['pharmacy',              'Total pharmacy dispensed',  '#28a745', 'pill',        'PHARMACY'],
    ['imci_visits',           'PCIME visits',              '#0d6efd', 'user',        'IMCI'],
    ['sales_invoices',        'Sales invoices',            '#212529', 'file',        'SALES INVOICES'],
    ['irembo_transactions',   'Irembo transactions',       '#343a40', 'globe',       'IREMBO TRANSACTIONS'],
    ['maternity_visits',      'Maternity visits',          '#d63384', 'baby',        'MATERNITY'],
    ['anc_visits',            'CPN visits',                '#6c757d', 'users',       'ANC'],
    ['family_planning',       'Family planning',           '#20c997', 'heart',       'FAMILY PLANNING'],
    ['mental_health',         'Mental health care',        '#fd7e14', 'activity',    'MENTAL HEALTH'],
    ['ncds_management',       'NCDs management',           '#0f8b9c', 'heart',       'NCDS MANAGEMENT'],
    ['ipd_visits',            'Hospitalisation (IPD)',     '#6f42c1', 'bed',         'IPD'],
    ['dentistry',             'Dentistry',                 '#198754', 'clipboard',   'DENTISTRY'],
    ['surgery',               'Surgery',                   '#b02a37', 'plus',        'SURGERY'],
    ['echography',            'Echography',                '#6610f2', 'activity',    'ECHOGRAPHY'],
    ['ophthalmology',         'Ophthalmology',             '#0aa2c0', 'eye',         'OPHTALMOLOGY'],
    ['transfer',              'Int. Transfers',            '#0b7285', 'arrow-right', 'TRANSFER'],
];


/* Every other service of the services table (ARV, PrEP, HTS, PEP, VMMC, physiotherapy, emergency, cancer
   screening ...): patients seen = distinct clients routed to that service (clientts), the same rule the
   metrics service uses for OPD, CPN ... The services already on a card above are left out. */
$covered = ['OPD ADULTS', 'CPN', 'PF', 'PCIME KIDS', 'MATERNITY', 'MENTAL HEALTH', 'NCDS', 'DENTISTRY', 'TRANSFER',
            'OPTHALMOLOGY', 'OPHTALMOLOGY', 'EYE CARE', 'SURGERY', 'ECHOGRAPHY', 'RECEPTION', 'LABORATORY', 'PHARMACY', 'IPD', 'HOSPITALISATION', 'HOSPITALIZATION', 'BABYL'];
$otherServices = function (string $from, string $to) use ($covered): array {
    $out = [];
    try {
        $db = (new Database())->connect();
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $today = date('Y-m-d');
        $st = $db->prepare("SELECT s.id, s.service,
                                   COUNT(DISTINCT CASE WHEN c.date BETWEEN ? AND ? THEN c.client_id END) AS total_range,
                                   COUNT(DISTINCT CASE WHEN c.date = ? THEN c.client_id END) AS total_today
                              FROM services s
                              LEFT JOIN clientts c ON c.service_id = s.id AND c.discharge = 0
                                    AND ((c.date BETWEEN ? AND ?) OR c.date = ?)
                                    AND EXISTS (SELECT 1 FROM patients p WHERE p.patient_id = c.client_id AND p.beneficiary IS NOT NULL AND p.beneficiary <> '')
                             GROUP BY s.id, s.service
                             ORDER BY s.id");
        $st->execute([$from, $to, $today, $from, $to, $today]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $name = trim((string) $r['service']);
            $key = strtoupper(preg_replace('/[^A-Za-z]+/', '', $name));   // spaces, dots, hidden characters ignored
            if ($key === '' || in_array($key, array_map(fn($c) => preg_replace('/[^A-Z]+/', '', $c), $covered), true) || strpos($key, 'BABYL') !== false) continue;
            $out[] = ['id' => 'svc_' . (int) $r['id'], 'label' => $name, 'range' => (int) $r['total_range'], 'today' => (int) $r['total_today']];
        }
    } catch (Throwable $e) {
        error_log('[dashboard_metrics services] ' . $e->getMessage());
    }
    return $out;
};
/* e-Transfers: the real HIE status, read exactly as the Transfers Dashboard (transfert/transfers_dashboard.php)
   reads it - TransferDashboardModel::getSummary(): referrals of the period and their FULL_E_TRANSFER
   encounter (uploaded / pending / error / not queued). */
$eTransfer = function (string $from, string $to): array {
    $z = ['total' => 0, 'today' => 0, 'uploaded' => 0, 'pending' => 0, 'error' => 0, 'not_queued' => 0];
    try {
        require_once __DIR__ . '/../transfert/models/TransferDashboardModel.php';
        $m = new TransferDashboardModel();
        $r = $m->getSummary($from, $to);
        $t = $m->getSummary(date('Y-m-d'), date('Y-m-d'));
        return ['total' => (int) $r['total'], 'today' => (int) $t['total'], 'uploaded' => (int) $r['rhie_uploaded'],
                'pending' => (int) $r['rhie_pending'], 'error' => (int) $r['rhie_error'], 'not_queued' => (int) $r['rhie_not_queued']];
    } catch (Throwable $e) {
        error_log('[dashboard_metrics e-transfer] ' . $e->getMessage());
        return $z;
    }
};
if (($_GET['ajax'] ?? '') === 'services') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['services' => $otherServices($fromDate, $toDate), 'etransfer' => $eTransfer($fromDate, $toDate)]);
    exit;
}
$extra = $otherServices($fromDate, $toDate);
$et = $eTransfer($fromDate, $toDate);
$palette = ['#0d6efd', '#6f42c1', '#d63384', '#fd7e14', '#20c997', '#0dcaf0', '#198754', '#b02a37', '#6610f2', '#0b7285', '#e67700', '#5c940d'];
$iconFor = function (string $n): string {
    $n = strtoupper($n);
    if (preg_match('/ARV|HIV|PREP|PEP|HTS|DISCORD|KP|VMMC/', $n)) return 'activity';
    if (preg_match('/PHYSIO/', $n)) return 'user';
    if (preg_match('/EMERG|URGEN/', $n)) return 'alert';
    if (preg_match('/CANCER|SCREEN/', $n)) return 'clipboard';
    if (preg_match('/NUTRI|BABY|KIDS|CHILD|NEONAT/', $n)) return 'baby';
    if (preg_match('/IPD|HOSPITAL/', $n)) return 'bed';
    if (preg_match('/ASRH|YOUTH|ADOLES/', $n)) return 'users';
    return 'clipboard';
};

ms_shell_open([
    'title'    => 'Dashboard Metrics',
    'active'   => 'dashboard_metrics.php',
    'facility' => $facilityName,
    'css'      => ['assets/css/metrics.css'],
]);
?>
            <section class="page" id="captureArea">

                <div class="page-header no-print">
                    <div class="page-title">
                        <h1>Dashboard Metrics</h1>
                        <p>Activity of every service for the chosen period, and today<?= $facilityName !== '' ? ' · ' . $h($facilityName) : '' ?></p>
                    </div>
                    <div class="page-actions no-capture">
                        <button class="btn" id="btnPrint" type="button"><span class="h-icon" data-icon="print"></span> Print</button>
                        <button class="btn btn-shot" id="screenshotBtn" type="button"><span class="h-icon" data-icon="download"></span> Screenshot</button>
                    </div>
                </div>

                <div class="mx-board">
                    <div class="mx-head">
                        <h2><span class="h-icon" data-icon="home"></span> <?= $h($facilityName !== '' ? $facilityName : 'Health Center') ?></h2>
                        <span class="mx-range" id="rangeBadge">From <?= $h($fromDate) ?> to <?= $h($toDate) ?></span>
                    </div>

                    <form class="mx-filter no-capture no-print" id="filterForm" autocomplete="off">
                        <label><span><span class="h-icon" data-icon="calendar"></span> From Date</span>
                            <input type="date" id="from_date" name="from_date" value="<?= $h($fromDate) ?>" required></label>
                        <label><span><span class="h-icon" data-icon="calendar"></span> To Date</span>
                            <input type="date" id="to_date" name="to_date" value="<?= $h($toDate) ?>" required></label>
                        <button type="submit" class="mx-btn mx-btn-filter"><span class="h-icon" data-icon="filter"></span> Filter</button>
                        <button type="button" class="mx-btn mx-btn-reload" id="btnReload"><span class="h-icon" data-icon="refresh"></span> Reload</button>
                        <span class="mx-updated" id="lastUpdated"></span>
                    </form>

                    <div id="errorAlert" class="mx-error hidden" role="alert"></div>

                    <div class="mx-grid">
<?php foreach ($cards as [$id, $label, $color, $icon]): ?>
                        <div class="mx-card" style="--c: <?= $h($color) ?>" data-id="<?= $h($id) ?>">
                            <div class="mx-label"><?= $h($label) ?></div>
                            <div class="mx-value" id="<?= $h($id) ?>">–</div>
                            <div class="mx-today"><span id="<?= $h($id) ?>_today">–</span> <span class="js-today"><?= $h(date('M d, Y')) ?></span></div>
                            <span class="mx-ico"><span class="h-icon" data-icon="<?= $h($icon) ?>"></span></span>
                        </div>
<?php endforeach; ?>
                        <div class="mx-card" style="--c: #495057" title="Same figures as the Transfers Dashboard">
                            <div class="mx-label"><a class="mx-link" href="../transfert/transfers_dashboard.php" target="_blank" rel="noopener">E-Transfers</a></div>
                            <div class="mx-et-row">
                                <div class="mx-value" id="et_total"><?= number_format($et['total']) ?></div>
                                <span class="mx-et is-ok" title="Uploaded to HIE"><span class="h-icon" data-icon="check"></span> <b id="et_uploaded"><?= (int) $et['uploaded'] ?></b></span>
                                <span class="mx-et is-wait" title="Pending upload to HIE"><span class="h-icon" data-icon="clock"></span> <b id="et_pending"><?= (int) $et['pending'] ?></b></span>
                                <span class="mx-et is-bad" title="HIE upload error"><span class="h-icon" data-icon="close"></span> <b id="et_error"><?= (int) $et['error'] ?></b></span>
                                <span class="mx-et is-none" title="Not queued for HIE"><span class="h-icon" data-icon="minus"></span> <b id="et_not_queued"><?= (int) $et['not_queued'] ?></b></span>
                            </div>
                            <div class="mx-today"><span id="et_today"><?= (int) $et['today'] ?></span> <span class="js-today"><?= $h(date('M d, Y')) ?></span></div>
                            <span class="mx-ico"><span class="h-icon" data-icon="transfer"></span></span>
                        </div>
<?php foreach ($extra as $i => $sv): $c = $palette[$i % count($palette)]; ?>
                        <div class="mx-card" style="--c: <?= $h($c) ?>">
                            <div class="mx-label"><?= $h($sv['label']) ?></div>
                            <div class="mx-value" id="<?= $h($sv['id']) ?>"><?= number_format($sv['range']) ?></div>
                            <div class="mx-today"><span id="<?= $h($sv['id']) ?>_today"><?= number_format($sv['today']) ?></span> <span class="js-today"><?= $h(date('M d, Y')) ?></span></div>
                            <span class="mx-ico"><span class="h-icon" data-icon="<?= $h($iconFor($sv['label'])) ?>"></span></span>
                        </div>
<?php endforeach; ?>
                    </div>
                </div>
            </section>
<?php ms_shell_close(); ?>
    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
    <script>
    (function () {
        'use strict';
        const API_PATIENT = <?= json_encode($apiBase . '/patientMetrics.php', JSON_UNESCAPED_SLASHES) ?>;
        const API_SERVICE = <?= json_encode($apiBase . '/serviceMetrics.php', JSON_UNESCAPED_SLASHES) ?>;
        const CARDS = <?= json_encode(array_map(fn($c) => ['id' => $c[0], 'api' => $c[4]], $cards)) ?>;
        const $ = (s) => document.querySelector(s);
        const fmt = (n) => Number(n || 0).toLocaleString();
        const set = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };

        async function load() {
            const f = $('#from_date').value, t = $('#to_date').value;
            const err = $('#errorAlert');
            if (f && t && f > t) { err.textContent = '"From" date cannot be later than "To" date.'; err.classList.remove('hidden'); return; }
            err.classList.add('hidden');
            $('#rangeBadge').textContent = 'From ' + f + ' to ' + t;
            history.replaceState(null, '', '?from_date=' + encodeURIComponent(f) + '&to_date=' + encodeURIComponent(t));
            CARDS.forEach(c => { set(c.id, '–'); set(c.id + '_today', '–'); });
            document.body.classList.add('mx-loading');
            try {
                const q = '?from_date=' + encodeURIComponent(f) + '&to_date=' + encodeURIComponent(t);
                const [pr, sr, xr] = await Promise.all([fetch(API_PATIENT + q, { credentials: 'same-origin' }), fetch(API_SERVICE + q, { credentials: 'same-origin' }),
                                                        fetch('dashboard_metrics.php' + q + '&ajax=services', { credentials: 'same-origin' }).catch(() => null)]);
                if (xr && xr.ok) { try {
                    const xj = await xr.json();
                    (xj.services || []).forEach(x => { set(x.id, fmt(x.range)); set(x.id + '_today', fmt(x.today)); });
                    const e = xj.etransfer || {};
                    set('et_total', fmt(e.total)); set('et_today', fmt(e.today)); set('et_uploaded', fmt(e.uploaded));
                    set('et_pending', fmt(e.pending)); set('et_error', fmt(e.error)); set('et_not_queued', fmt(e.not_queued));
                } catch (e) {} }
                if (!pr.ok || !sr.ok) throw new Error('The metrics service answered ' + (pr.ok ? sr.status : pr.status) + '.');
                const pj = await pr.json(), sj = await sr.json();
                const m = (pj && pj.metrics) || {};
                const by = {};
                ((sj && sj.services) || []).forEach(s => { if (s.service) by[String(s.service).toUpperCase()] = s; });
                CARDS.forEach(c => {
                    if (c.api === null) { set(c.id, fmt(m.total_patients_range)); set(c.id + '_today', fmt(m.total_patients_today)); return; }
                    const s = by[c.api] || {};
                    set(c.id, fmt(s.total_patients_range));
                    set(c.id + '_today', fmt(s.total_patients_today));
                });
                $('#lastUpdated').textContent = 'Updated ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            } catch (e) {
                console.error(e);
                err.textContent = 'Could not load the metrics. ' + e.message;
                err.classList.remove('hidden');
            } finally {
                document.body.classList.remove('mx-loading');
            }
        }

        $('#filterForm').addEventListener('submit', e => { e.preventDefault(); load(); });
        $('#btnReload').addEventListener('click', load);
        $('#btnPrint').addEventListener('click', () => window.print());
        $('#screenshotBtn').addEventListener('click', function () {
            if (!window.html2canvas) { window.print(); return; }
            const area = $('#captureArea');
            area.classList.add('capturing');
            html2canvas(area, { scale: 2, useCORS: true, backgroundColor: '#ffffff' }).then(canvas => {
                const d = new Date(), p = n => String(n).padStart(2, '0');
                const a = document.createElement('a');
                a.download = 'dashboard_metrics_' + d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate()) + '_' + p(d.getHours()) + '-' + p(d.getMinutes()) + '.png';
                a.href = canvas.toDataURL('image/png');
                a.click();
            }).finally(() => area.classList.remove('capturing'));
        });
        load();
    })();
    </script>
</body>

</html>
