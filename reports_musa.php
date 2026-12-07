<?php
/* 12 Nov 2026: restyled like the other launcher pages (hearts-launcher.css top bar, navy category menu, white report
   panel). The report list and the pages it opens are unchanged.
   The page also now starts the session itself: it never did, so the old header printed "login again please."
   even for a signed-in user (the header file only reads $_SESSION). */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['valid_user']) && empty($_SESSION['name'])) {
    header('Location: login.php');
    exit;
}

$hzl_user = isset($_SESSION['name']) ? $_SESSION['name'] : '';
$hzl_post = isset($_SESSION['post']) ? $_SESSION['post'] : '';
$hzl_initials = $hzl_user !== '' ? strtoupper(substr(trim($hzl_user), 0, 1)) : '?';
if (preg_match('/\s([A-Za-z])/', trim($hzl_user), $hzl_m)) $hzl_initials .= strtoupper($hzl_m[1]);

/* key => [label, icon, page loaded in the panel] */
$rp_items = [
    'dashboard'           => ['Dashboard',                 'fa-chart-pie',    'reports_dashboard.php'],
    'nurse'               => ['Nurse Reports',             'fa-user-nurse',   'report_consx.php'],
    'clients_opd_service' => ["Clients' Services OPD",     'fa-users',        'client_servicesx.php'],
    'clients_service'     => ["Clients' Services PCIME",   'fa-child',        'app/views/reports/clientpcmi_report_frontend.php'],
    'pcme_opd'            => ['PCME & OPD Display',        'fa-chart-line',   'app/views/reports/global_reports_copy.php'],
    'hmis'                => ['HMIS Report',               'fa-hospital',     'hmis/hmis_period.php'],
    'hospital'            => ['Hospitalisation Report',    'fa-bed',          'hospitalisation_report.php'],
    'diag'                => ["Diagnostics' Report",       'fa-stethoscope',  'hmis/hmis_report.php'],
    'lab'                 => ['Lab Reports',               'fa-microscope',   'examin/exrep.php'],
    'ncds'                => ['NCDs Reports',              'fa-heartbeat',    'client_services_pcmi_nc.php'],
    'secondD'             => ['Second Diagnostic',         'fa-diagnoses',    'second_diagnostic.php'],
];
$rp_first = array_key_first($rp_items);
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reports Dashboard - Medisoft</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <link rel="stylesheet" href="css/hearts-launcher.css?v=14">
    <link rel="stylesheet" href="care/css/hearts.css?v=114"> <!-- only for .hz-acctmodal-* (the My Account popup) -->
    <?php require_once __DIR__ . '/lang/i18n_tag.php'; ?>
    <style>
        /* 12 Nov 2026: use the whole width (no centred 1400 px column) and a more compact menu and panel */
        .hzl-main.rp-main { max-width: none; padding: 10px 12px; }
        .rp-wrap { display: grid; grid-template-columns: 215px minmax(0, 1fr); gap: 10px; align-items: start; }
        .rp-menu {
            background: linear-gradient(180deg, #1B3B6F 0%, #122C56 100%); border-radius: 12px; padding: 10px 8px 8px;
            box-shadow: 0 6px 20px rgba(18, 44, 86, .22); position: sticky; top: 12px;
        }
        .rp-menu h2 { color: #fff; font-size: 13px; letter-spacing: .06em; text-transform: uppercase; font-weight: 700; margin: 2px 8px 10px; opacity: .9; }
        .rp-menu a {
            display: flex; align-items: center; gap: 10px; padding: 7px 10px; margin-bottom: 2px; border-radius: 8px;
            color: rgba(255, 255, 255, .82); text-decoration: none; font-size: 13px; border: 0; transition: background .15s;
        }
        .rp-menu a i { width: 18px; text-align: center; font-size: 14px; }
        .rp-menu a:hover { background: rgba(255, 255, 255, .12); color: #fff; }
        .rp-menu a.active { background: rgba(255, 255, 255, .20); color: #fff; font-weight: 600; box-shadow: inset 3px 0 0 #FFC857; }
        .rp-panel { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; box-shadow: 0 2px 10px rgba(15, 23, 42, .06); overflow: hidden; }
        .rp-panel iframe { display: block; width: 100%; height: calc(100vh - 128px); min-height: 520px; border: 0; }
        @media (max-width: 900px) {
            .rp-wrap { grid-template-columns: 1fr; }
            .rp-menu { position: static; }
        }
    </style>
</head>

<body class="hzl-body">

    <header class="hzl-topbar">
        <a href="applicationsx.php" class="hzl-brand">
            <img src="img/medisoft.jpeg" alt="Medisoft" class="hzl-logo">
        </a>
        <div class="hzl-head-text">
            <h1>Reports Dashboard</h1>
            <p>Comprehensive reporting and analytics</p>
        </div>
        <div class="hzl-spacer"></div>
        <a href="kwivuza.php" target="_blank" rel="noopener" class="hzl-btn">Kwivuza</a>
        <a href="homex.php" class="hzl-icon-btn" title="Reception"><i class="fas fa-home"></i></a>
        <a href="applicationsx.php" class="hzl-icon-btn" title="All applications"><i class="fas fa-qrcode"></i></a>
        <?php if ($hzl_user !== ''): ?>
            <a class="hzl-user" id="hzAcctBtn" href="care/myaccount.php" title="My account"
                aria-haspopup="dialog" aria-controls="hzAcctModal">
                <span class="hzl-avatar"><?= htmlspecialchars($hzl_initials) ?></span>
                <span>
                    <b><?= htmlspecialchars(substr($hzl_user, 0, 28)) ?></b>
                    <i><?= htmlspecialchars($hzl_post) ?></i>
                </span>
            </a>
        <?php endif; ?>
        <a href="logout.php" class="hzl-btn hzl-btn-primary">Logout</a>
    </header>

    <main class="hzl-main rp-main">
        <div class="rp-wrap">
            <nav class="rp-menu" aria-label="Report categories">
                <h2>Report categories</h2>
                <?php foreach ($rp_items as $key => [$label, $icon, $url]): ?>
                    <a href="#" data-target="<?= htmlspecialchars($key) ?>" class="<?= $key === $rp_first ? 'active' : '' ?>">
                        <i class="fas <?= $icon ?>"></i><?= htmlspecialchars($label) ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <section class="rp-panel">
                <iframe id="content-frame" title="Report" src="<?= htmlspecialchars($rp_items[$rp_first][2]) ?>"></iframe>
            </section>
        </div>
    </main>

    <footer class="hzl-foot">
        <span class="hzl-foot-brand">Medisoft &middot; Reports</span>
        <span class="hzl-foot-meta"><b><?= count($rp_items) ?></b> report categories</span>
    </footer>

    <script>
        (function() {
            'use strict';
            var urls = <?= json_encode(array_map(fn($i) => $i[2], $rp_items), JSON_UNESCAPED_SLASHES) ?>;
            var links = [].slice.call(document.querySelectorAll('.rp-menu a'));
            var frame = document.getElementById('content-frame');
            /* 12 Nov 2026: every report page opens smaller and tidier. The pages are same-origin, so a compact
               stylesheet is added to each one when it loads (the Dashboard has its own compact styles and is skipped).
               Nothing in the report pages themselves is changed or fetched differently. */
            var COMPACT = [
                'html { font-size: 14px; }',
                'body { zoom: .9; background-image: none !important; background-color: #f4f6fb; margin: 0; }',
                'h1, .h1 { font-size: 1.45rem; } h2, .h2 { font-size: 1.25rem; } h3, .h3 { font-size: 1.12rem; } h4, .h4 { font-size: 1.02rem; } h5, .h5, h6, .h6 { font-size: .92rem; }',
                '.container, .container-fluid { padding-left: 10px; padding-right: 10px; max-width: none; }',
                '.card { border-radius: 10px; margin-bottom: .6rem; } .card-header { padding: .45rem .8rem; } .card-body { padding: .65rem .85rem; }',
                '.form-control, .form-select, select, input[type=text], input[type=date], input[type=number], input[type=search] { font-size: .85rem; padding: .28rem .55rem; min-height: 0; height: auto; }',
                '.form-label, label { font-size: .82rem; margin-bottom: .2rem; }',
                '.btn { font-size: .85rem; padding: .3rem .85rem; }',
                '.table td, .table th, table.dataTable td, table.dataTable th { padding: .35rem .55rem; font-size: .82rem; }',
                '.mb-4 { margin-bottom: .8rem !important; } .my-4 { margin-top: .8rem !important; margin-bottom: .8rem !important; } .mt-4 { margin-top: .8rem !important; } .p-4 { padding: .8rem !important; }',
                '.dataTables_wrapper { font-size: .82rem; } .dt-buttons .dt-button { padding: .2rem .6rem; font-size: .78rem; }'
            ].join('\n');
            function compact() {
                try {
                    var d = frame.contentDocument, src = String(frame.contentWindow.location.pathname || '');
                    if (!d || !d.head || /reports_dashboard\.php$/.test(src) || d.getElementById('rp-compact')) return;
                    var st = d.createElement('style'); st.id = 'rp-compact'; st.textContent = COMPACT; d.head.appendChild(st);
                } catch (e) { /* a page from another origin: left as it is */ }
            }
            frame.addEventListener('load', compact);
            links.forEach(function(a) {
                a.addEventListener('click', function(e) {
                    e.preventDefault();
                    links.forEach(function(l) { l.classList.remove('active'); });
                    a.classList.add('active');
                    var u = urls[a.getAttribute('data-target')];
                    if (u) frame.src = u;
                });
            });
        })();
    </script>

    <!-- "My Account" popup: same markup and script as applications1x.php -->
    <div class="hz-acctmodal" id="hzAcctModal" hidden>
        <div class="hz-acctmodal-box" role="dialog" aria-modal="true" aria-labelledby="hzAcctModalTitle">
            <div class="hz-acctmodal-head">
                <div>
                    <h2 id="hzAcctModalTitle">My Account</h2>
                    <p class="hz-acctmodal-sub">Profile, password and security questions.</p>
                </div>
                <button type="button" class="hz-acctmodal-x" data-acct-close aria-label="Close">&times;</button>
            </div>
            <div class="hz-acctmodal-body">
                <div class="hz-acctmodal-msg" id="hzAcctMsg">Loading your account&hellip;</div>
                <iframe id="hzAcctFrame" title="My Account" src="about:blank"></iframe>
            </div>
        </div>
    </div>
    <script src="care/js/account-modal.js?v=1"></script>
</body>

</html>
