<?php require_once __DIR__ . '/config/user_privileges.php'; ms_require_page('reports'); /* 9 Dec 2026: Settings -> User privileges */ ?>
<?php
session_start();
$percentage = $_SESSION['percentage'] ?? 0;

error_reporting(E_ALL);
ini_set('display_errors', 1);

/* 12 Nov 2026: restyled like the other launcher pages (applications1x.php / applicationsx.php): the same
   hearts-launcher.css shell -- navy top bar, summary strip with a search box, tiles with an icon chip, footer.
   The reports, their links and the nurse / pharmacist quick-info frame are unchanged. */

$hzl_user = isset($_SESSION['name']) ? $_SESSION['name'] : '';
$hzl_post = isset($_SESSION['post']) ? $_SESSION['post'] : '';
$hzl_initials = $hzl_user !== '' ? strtoupper(substr(trim($hzl_user), 0, 1)) : '?';
if (preg_match('/\s([A-Za-z])/', trim($hzl_user), $hzl_m)) $hzl_initials .= strtoupper($hzl_m[1]);

/* title => [link, description, colour, 20x20 icon path] */
$hzl_reports = [
    ['Generate JSON',      'registre/export.php',                                                                'Export data in JSON format',          '#334155', 'M7.4 6 3.4 10l4 4M12.6 6l4 4-4 4M11 4.6 9 15.4'],
    ['FORMS',              $percentage == 1 ? 'fiche-ten/fiche-musax.php' : 'fiche/fiche-musax.php',            'Access patient forms and documents',  '#1D4ED8', 'M5.4 3h6l3.6 3.6V16a1 1 0 0 1-1 1H5.4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1ZM11.2 3v3.8h3.8M7 10h6M7 13h6'],
    ['PDF DOWNLOADS',      'fiche-musa-pdf.php',                                                                 'Download reports as PDF files',       '#B91C1C', 'M5.4 3h6l3.6 3.6V16a1 1 0 0 1-1 1H5.4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1ZM11.2 3v3.8h3.8M10 9.4v4.4M8.2 12l1.8 1.8 1.8-1.8'],
    ['REPORTS',            'reports_musa.php',                                                                   'View comprehensive system reports',   '#047857', 'M4 16V9M8.7 16V4M13.4 16v-5M17 16H3'],
    ['PATIENTS SERVICES',  'manager/dashboard.php',                                                              'Patient service utilization data',    '#6D28D9', 'M6.6 3.6a1.9 1.9 0 1 0 0 3.8 1.9 1.9 0 0 0 0-3.8M13.4 3.6a1.9 1.9 0 1 0 0 3.8 1.9 1.9 0 0 0 0-3.8M3.4 16.4v-3.2a3.2 3.2 0 0 1 6.4 0v3.2M10.2 16.4v-3.2a3.2 3.2 0 0 1 6.4 0v3.2'],
];

/* a soft tint of the tile colour (same rule as applications1x.php) */
function hzl_tint(string $hex, float $weight): string
{
    $hex = ltrim($hex, '#');
    $c = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    foreach ($c as &$v) $v = (int) round($v * $weight + 255 * (1 - $weight));
    return sprintf('#%02X%02X%02X', $c[0], $c[1], $c[2]);
}

$hzl_quick = ($hzl_post === 'nurse' || $hzl_post === 'pharmacist');   // these two roles keep the quick-info frame
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reports &amp; Analytics - Medisoft</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <link rel="stylesheet" href="css/hearts-launcher.css?v=14">
    <link rel="stylesheet" href="care/css/hearts.css?v=114"> <!-- only for .hz-acctmodal-* (the My Account popup) -->
    <?php require_once __DIR__ . '/lang/i18n_tag.php'; ?>
</head>

<body class="hzl-body">

    <header class="hzl-topbar">
        <a href="applicationsx.php" class="hzl-brand">
            <img src="img/medisoft.jpeg" alt="Medisoft" class="hzl-logo">
        </a>
        <div class="hzl-head-text">
            <h1>Reports &amp; Analytics</h1>
            <p><?= date('l, j F Y') ?></p>
        </div>
        <div class="hzl-spacer d-flex align-items-center justify-content-center"></div>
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

    <main class="hzl-main">

        <section class="hzl-summary">
            <div class="hzl-sum-figure">
                <b><?= count($hzl_reports) ?></b>
                <span>reports and exports</span>
            </div>
            <div class="hzl-sum-list">
                <span class="hzl-sum-none">Generate reports, download forms and export data.</span>
            </div>
            <label class="hzl-find">
                <svg viewBox="0 0 20 20" aria-hidden="true">
                    <circle cx="8.8" cy="8.8" r="5.4" />
                    <path d="m12.8 12.8 4 4" />
                </svg>
                <input type="search" id="hzlFind" placeholder="Find a report" autocomplete="off" spellcheck="false" aria-label="Find a report">
                <kbd id="hzlKbd">/</kbd>
            </label>
        </section>

        <div class="hzl-board">
            <section class="hzl-group" data-group="reports">
                <div class="hzl-group-head">
                    <h2>Reports and exports</h2>
                    <span>Forms, PDF downloads, JSON export and service reports</span>
                </div>
                <div class="hzl-grid">
                    <?php foreach ($hzl_reports as [$title, $link, $desc, $color, $icon]): ?>
                        <a class="hzl-card"
                            href="<?= htmlspecialchars($link) ?>"
                            style="--c:<?= $color ?>;--c-bg:<?= hzl_tint($color, 0.06) ?>;--c-bd:<?= hzl_tint($color, 0.24) ?>"
                            data-find="<?= htmlspecialchars(strtolower($title . ' ' . $desc)) ?>">
                            <span class="hzl-card-top">
                                <span class="hzl-chip"><svg class="hzl-ico" viewBox="0 0 20 20" aria-hidden="true"><path d="<?= $icon ?>" /></svg></span>
                            </span>
                            <span class="hzl-name"><?= htmlspecialchars($title) ?></span>
                            <span class="hzl-desc" title="<?= htmlspecialchars($desc) ?>"><?= htmlspecialchars($desc) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>

            <?php if ($hzl_quick): ?>
                <section class="hzl-group" data-group="quick">
                    <div class="hzl-group-head">
                        <h2>Quick info</h2>
                    </div>
                    <div style="border-radius: 12px; overflow: hidden; border: 1px solid #e2e8f0; background: #fff;">
                        <iframe src="iframe.php" title="Quick info" style="width: 100%; height: 400px; border: none;"></iframe>
                    </div>
                </section>
            <?php endif; ?>
        </div>

        <p class="hzl-nomatch" id="hzlNoMatch" hidden>No report matches that.</p>

    </main>

    <footer class="hzl-foot">
        <span class="hzl-foot-brand">Medisoft &middot; Reports &amp; Analytics</span>
        <span class="hzl-foot-meta"><b><?= count($hzl_reports) ?></b> reports</span>
    </footer>

    <script>
        (function() {
            'use strict';
            /* Filter the tiles as you type (a view filter only). */
            var find = document.getElementById('hzlFind');
            var kbd = document.getElementById('hzlKbd');
            var none = document.getElementById('hzlNoMatch');
            if (!find) return;
            var cards = [].slice.call(document.querySelectorAll('.hzl-card'));
            var groups = [].slice.call(document.querySelectorAll('.hzl-group[data-group="reports"]'));

            function apply() {
                var q = find.value.trim().toLowerCase();
                kbd.hidden = !!q;
                var shown = 0;
                cards.forEach(function(c) {
                    var hit = !q || c.dataset.find.indexOf(q) > -1;
                    c.hidden = !hit;
                    if (hit) shown++;
                });
                groups.forEach(function(g) {
                    g.hidden = !g.querySelector('.hzl-card:not([hidden])');
                });
                none.hidden = shown > 0;
            }
            find.addEventListener('input', apply);
            find.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    find.value = '';
                    apply();
                    return;
                }
                if (e.key === 'Enter') {
                    var first = document.querySelector('.hzl-card:not([hidden])');
                    if (first) window.location.href = first.href;
                }
            });
            document.addEventListener('keydown', function(e) {
                if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
                var t = e.target,
                    tag = t && t.tagName;
                if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
                e.preventDefault();
                find.focus();
                find.select();
            });
        })();
    </script>

    <!-- "My Account" popup: the same markup and script as applications1x.php, so the user badge opens the safe
         session-scoped profile instead of the old userprofile.php link. -->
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
