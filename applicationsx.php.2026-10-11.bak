<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Applications - Medisoft</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <link rel="stylesheet" href="css/hearts-launcher.css?v=15">
</head>

<body class="hzl-body">
<?php
include(__DIR__ . '/lib/library.php');

$hzx_post = isset($_SESSION['post']) ? $_SESSION['post'] : '';

/**
 * Icons, as inline SVG.
 *
 * The page used to print Font Awesome class names. The bundled Font Awesome is
 * 5.0.9, so any Font Awesome 6 name renders an EMPTY square with no error --
 * the same trap that left half the clinical-services tiles blank. Inline SVG
 * always draws.
 */
function hzx_icon(string $title): string
{
    static $paths = [
        'CONSULTATION'   => 'M6.2 2.6v4.2a3.8 3.8 0 0 0 7.6 0V2.6M6.2 2.6H4.6M13.8 2.6h1.6M10 10.6v2.2a3.2 3.2 0 0 0 6.4 0v-1M16.4 9a1.4 1.4 0 1 0 0 2.8 1.4 1.4 0 0 0 0-2.8',
        'LABORATORY'     => 'M8.1 2.6v5.1L4 15.1A1.6 1.6 0 0 0 5.4 17.5h9.2a1.6 1.6 0 0 0 1.4-2.4L11.9 7.7V2.6M6.9 2.6h6.2M6.2 12.3h7.6',
        'PHARMACY'       => 'M4.4 9.2 9.2 4.4a3.4 3.4 0 0 1 4.8 4.8l-4.8 4.8a3.4 3.4 0 0 1-4.8-4.8M6.8 6.8l4.8 4.8',
        'CONSUMABLES'    => 'M2.8 6.6 10 3.2l7.2 3.4-7.2 3.4ZM2.8 6.6v6.8L10 16.8l7.2-3.4V6.6M10 10v6.8',
        'CLIENT DIRECTORY' => 'M5 2.8h10.2v14.4H5ZM3.4 6h3M3.4 10h3M3.4 14h3M10.2 6.4a2 2 0 1 0 0 4 2 2 0 0 0 0-4M7.4 14.2a2.8 2.8 0 0 1 5.6 0',   // address book
        'CASHIER'        => 'M2.6 5.8h14.8v8.4H2.6ZM10 7.8a2.2 2.2 0 1 0 0 4.4 2.2 2.2 0 0 0 0-4.4M5.4 8.2v.01M14.6 11.8v.01',
        'INVOICES'       => 'M4.6 2.8h7l4 4v10.4H4.6ZM11.4 2.8v4.2h4.2M7.2 10.4h5.6M7.2 13.2h5.6',
        'PRICING'        => 'M10.6 2.8H17v6.4l-7.6 7.6a1.4 1.4 0 0 1-2 0l-4.4-4.4a1.4 1.4 0 0 1 0-2ZM13.8 6.2v.01',
        'REPORTS'        => 'M3.4 16.6V9.4M8.4 16.6V4.2M13.4 16.6v-8M2.6 16.6h14.8',
        'DATA MANAGER'   => 'M10 2.8c3.4 0 6.2 1 6.2 2.2S13.4 7.2 10 7.2 3.8 6.2 3.8 5s2.8-2.2 6.2-2.2M3.8 5v10c0 1.2 2.8 2.2 6.2 2.2s6.2-1 6.2-2.2V5M3.8 10c0 1.2 2.8 2.2 6.2 2.2s6.2-1 6.2-2.2',
        'USERS'          => 'M7.4 3.6a2.4 2.4 0 1 0 0 4.8 2.4 2.4 0 0 0 0-4.8M2.6 16.4v-2A3.6 3.6 0 0 1 6.2 11h2.4a3.6 3.6 0 0 1 3.6 3.4v2M13.6 4a2.4 2.4 0 0 1 0 4.6M17.4 16.4v-2a3.6 3.6 0 0 0-2.8-3.3',
        'Medisoft Admin' => 'M10 7.4a2.6 2.6 0 1 0 0 5.2 2.6 2.6 0 0 0 0-5.2M10 2.4l1 1.9 2.1-.4.5 2.1 2 .7-.8 2 1.4 1.6-1.4 1.6.8 2-2 .7-.5 2.1-2.1-.4-1 1.9-1-1.9-2.1.4-.5-2.1-2-.7.8-2L2.8 10l1.4-1.6-.8-2 2-.7.5-2.1 2.1.4Z',
        'VERIFICATION'   => 'M10 2.6 3.8 5v4.6c0 3.6 2.6 6.4 6.2 7.8 3.6-1.4 6.2-4.2 6.2-7.8V5ZM7.2 9.8l2 2 3.6-3.6',
        'POINTAGE'       => 'M10 3.4a6.6 6.6 0 1 0 0 13.2 6.6 6.6 0 0 0 0-13.2M10 6.6V10l2.4 1.4',
        'DISTRIBUTION'   => 'M2.8 12.2v3a1.6 1.6 0 0 0 1.6 1.6h11.2a1.6 1.6 0 0 0 1.6-1.6v-3M10 12.6V3.2M6.6 6.6 10 3.2l3.4 3.4',
        'STOCK'          => 'M3.2 4.2h13.6v4H3.2ZM3.2 11.8h13.6v4H3.2ZM6.6 6.2h3M6.6 13.8h3',
    ];
    $d = $paths[$title] ?? 'M4.6 4.6h10.8v10.8H4.6Z';   // generic app mark
    return '<svg class="hzl-ico" viewBox="0 0 20 20" aria-hidden="true"><path d="' . $d . '"/></svg>';
}

function hzx_description(string $title): string
{
    $descriptions = [
        'REPORTS'        => 'Generate and view system reports',
        'PRICING'        => 'Manage pricing and tariffs',
        'PHARMACY'       => 'Pharmacy management system',
        'POINTAGE'       => 'Time tracking and attendance',
        'CONSULTATION'   => 'Clinical services and worklists',
        'CASHIER'        => 'Payment and billing management',
        'INVOICES'       => 'Invoice generation and tracking',
        'DATA MANAGER'   => 'Data management dashboard',
        'LABORATORY'     => 'Lab tests and results',
        'CLIENT DIRECTORY' => 'Find any client, see what was billed',
        'VERIFICATION'   => 'System verification tools',
        'USERS'          => 'User management system',
        'CONSUMABLES'    => 'Inventory and consumables',
        'Medisoft Admin' => 'System administration',
    ];

    return $descriptions[$title] ?? 'Healthcare management tool';
}

/**
 * A colour per application, grouped by domain so the palette carries meaning
 * rather than decoration -- the same approach as the clinical-services board.
 * The icon and the left rail read this; every rule falls back to brand blue.
 */
function hzx_color(string $title): string
{
    static $colors = [
        'CONSULTATION'   => '#1D4ED8', // blue
        'LABORATORY'     => '#0F766E', // teal
        'PHARMACY'       => '#6D28D9', // violet
        'CONSUMABLES'    => '#C2410C', // orange
        'CLIENT DIRECTORY'     => '#0E7490', // cyan
        'CASHIER'        => '#047857', // emerald
        'INVOICES'       => '#0369A1', // sky
        'PRICING'        => '#B45309', // bronze
        'REPORTS'        => '#4338CA', // indigo
        'DATA MANAGER'   => '#0891B2', // cyan-blue
        'USERS'          => '#BE185D', // rose
        'Medisoft Admin' => '#334155', // slate
        'VERIFICATION'   => '#15803D', // green
        'POINTAGE'       => '#9333EA', // purple
        'NCD CLINIC'     => '#B91C1C', // red - HEARTS360 hypertension & diabetes module
    ];
    return $colors[$title] ?? '#2C7BE5';
}

/* Mix a hex colour toward white -- used for the faint hover wash and border, so
   one colour per app stays the single source of truth. */
function hzx_tint(string $hex, float $weight): string
{
    $hex = ltrim($hex, '#');
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    $r = (int) round($r * $weight + 255 * (1 - $weight));
    $g = (int) round($g * $weight + 255 * (1 - $weight));
    $b = (int) round($b * $weight + 255 * (1 - $weight));
    return sprintf('#%02X%02X%02X', $r, $g, $b);
}

/**
 * Which heading a tile sits under. Three groups, not more: with at most twelve
 * tiles that is three rows, which is what lets the board fit one screen.
 */
function hzx_group(string $title): string
{
    static $groups = [
        'CONSULTATION' => 'care', 'LABORATORY' => 'care', 'PHARMACY' => 'care',
        'CONSUMABLES'  => 'care', 'CLIENT DIRECTORY' => 'care', 'NCD CLINIC' => 'care',
        'CASHIER' => 'money', 'INVOICES' => 'money', 'PRICING' => 'money',
        'REPORTS' => 'admin', 'DATA MANAGER' => 'admin', 'USERS' => 'admin',
        'Medisoft Admin' => 'admin', 'VERIFICATION' => 'admin', 'POINTAGE' => 'admin',
    ];
    return $groups[$title] ?? 'admin';
}

/* Tiles are collected rather than echoed, so they can be grouped afterwards. */
$hzx_cards = [];
/**
 * $children, when given, turns the tile into one that opens rather than one that
 * navigates: each entry is [title, link, description] and becomes a row in a small
 * panel under the card. $link is then unused and only records where the tile used
 * to go.
 */
function hzx_card(string $title, string $link, string $description = '', array $children = []): void
{
    global $hzx_cards;
    if (!$title || $link === '#') {
        return;
    }
    $color = hzx_color($title);
    $hzx_cards[] = [
        'title'    => $title,
        'link'     => $link,
        'desc'     => $description ?: hzx_description($title),
        'group'    => hzx_group($title),
        'color'    => $color,
        'tint'     => hzx_tint($color, 0.06),   // faint card wash on hover
        'border'   => hzx_tint($color, 0.24),   // hover border on the card
        'children' => $children,
    ];
}

/* The two pharmacy modules, reached from the tile itself instead of through the
   menu page that used to sit between them. */
const HZX_PHARMACY_WAYS_IN = [
    ['DISTRIBUTION', 'pharmacy/dispense/index.php', 'Dispense medicines to patients'],
    ['STOCK',        'pharmacy/stock/index.php',    'The store and consumables'],
];

/**
 * ==========================
 * WHO SEES WHAT
 * ==========================
 * UNCHANGED from the original page: the same four role branches, the same tiles
 * in each, the same destinations. Only the rendering below is new.
 */
if ($hzx_post == 'nurse' || $hzx_post == 'pharmacist' || $hzx_post == 'midwife' || $hzx_post == 'doctor' || $hzx_post == 'dentist') {
    hzx_card('REPORTS',        'applications-fichex.php');
    hzx_card('PRICING',        'pricingx.php');
    hzx_card('PHARMACY',       'applications0x.php', '', HZX_PHARMACY_WAYS_IN);
    hzx_card('POINTAGE',       'pharmacy/dispense/index.php');   // new dispensing screen (old one: pharmacy/pointage.php)
    hzx_card('CONSULTATION',   'applications1x.php');
} elseif ($hzx_post == 'reception' || $hzx_post == 'caissiere' || $hzx_post == 'other') {
    hzx_card('CASHIER',        'journalx.php');
    hzx_card('INVOICES',       'reports/dashboard.php');
    hzx_card('DATA MANAGER',   'manager/dashboard.php');
    hzx_card('PHARMACY',       'applications0x.php', '', HZX_PHARMACY_WAYS_IN);
    hzx_card('LABORATORY',     'laboratory/laboratory.php');
    hzx_card('PRICING',        'pricingx.php');
    hzx_card('CLIENT DIRECTORY',     'clientsx.php');
    hzx_card('REPORTS',        'applications-fichex.php');
    hzx_card('VERIFICATION',   'accessx.php');
    hzx_card('USERS',          'usercontrolx.php');
    hzx_card('CONSUMABLES',    'consum-recx.php');
} else if ($hzx_post == 'admin') {
    hzx_card('CASHIER',        'journalx.php');
    hzx_card('INVOICES',       'reports/dashboard.php');
    hzx_card('DATA MANAGER',   'manager/dashboard.php');
    hzx_card('PHARMACY',       'applications0x.php', '', HZX_PHARMACY_WAYS_IN);
    hzx_card('LABORATORY',     'laboratory/laboratory.php');
    hzx_card('PRICING',        'pricingx.php');
    hzx_card('CLIENT DIRECTORY',     'clientsx.php');
    hzx_card('REPORTS',        'applications-fichex.php');
    hzx_card('Medisoft Admin', 'settings/dashboard.php');
    hzx_card('USERS',          'usercontrolx.php');
    hzx_card('CONSUMABLES',    'consum-recx.php');
    hzx_card('CONSULTATION',   'applications1x.php');
} else {
    hzx_card('CASHIER',        'journalx.php');
    hzx_card('INVOICES',       'reports/dashboard.php');
    hzx_card('DATA MANAGER',   'manager/dashboard.php');
    hzx_card('PHARMACY',       'applications0x.php', '', HZX_PHARMACY_WAYS_IN);
    hzx_card('LABORATORY',     'laboratory/laboratory.php');
    hzx_card('PRICING',        'pricingx.php');
    hzx_card('CLIENT DIRECTORY',     'clientsx.php');
    hzx_card('REPORTS',        'applications-fichex.php');
    hzx_card('USERS',          'usercontrolx.php');
    hzx_card('CONSUMABLES',    'consum-recx.php');
    hzx_card('CONSULTATION',   'applications1x.php');
}

/**
 * Stock alerts.
 *
 * The original page embedded iframe.php in a sidebar -- a 400px frame listing
 * every product at qtty <= 3, shown only to nurses and pharmacists. Same query,
 * same role gate, read here instead so it can be a line rather than a frame.
 * iframe.php is untouched and still works wherever else it is used.
 *
 * $hzx_stock stays NULL if the count could not be read. Null and zero are
 * different facts: "nothing is low" and "we could not check" must not look the
 * same on a stock page.
 */
$hzx_show_stock = ($hzx_post == 'nurse' || $hzx_post == 'pharmacist');
$hzx_stock = null;
$hzx_stock_names = [];
if ($hzx_show_stock) {
    try {
        require_once __DIR__ . '/link2.php';
        $hzx_db = new Database();
        $hzx_pdo = $hzx_db->connect();
        if ($hzx_pdo) {
            $q = $hzx_pdo->query("SELECT description, qtty FROM products WHERE qtty <= 3 ORDER BY qtty ASC, description ASC");
            $rows = $q->fetchAll(PDO::FETCH_ASSOC);
            $hzx_stock = count($rows);
            foreach (array_slice($rows, 0, 4) as $r) {
                $hzx_stock_names[] = trim((string) $r['description']) . ' (' . (int) $r['qtty'] . ')';
            }
        }
    } catch (Throwable $e) {
        $hzx_stock = null;   // leave it unknown; the strip says so
    }
}

$hzx_groups = [
    'care'  => ['Care and pharmacy', ''],
    'money' => ['Billing and pricing', ''],
    'admin' => ['Reports and administration', ''],
];

$hzx_user = isset($_SESSION['name']) ? $_SESSION['name'] : '';
$hzx_initials = $hzx_user !== '' ? strtoupper(substr(trim($hzx_user), 0, 1)) : '?';
if (preg_match('/\s([A-Za-z])/', trim($hzx_user), $hzx_m)) $hzx_initials .= strtoupper($hzx_m[1]);
?>

<header class="hzl-topbar">
    <a href="homex.php" class="hzl-brand">
        <img src="img/medisoft.jpeg" alt="Medisoft" class="hzl-logo">
    </a>
    <div class="hzl-head-text">
        <h1>Applications</h1>
        <p><?= date('l, j F Y') ?></p>
    </div>
    <?php if ($hzx_post !== ''): ?>
        <span class="hzl-role"><?= htmlspecialchars(ucfirst($hzx_post)) ?></span>
    <?php endif; ?>
    <span class="hzl-spacer"></span>
    <a href="kwivuza.php" target="_blank" rel="noopener" class="hzl-btn">Kwivuza</a>
    <a href="homex.php" class="hzl-icon-btn" title="Reception"><i class="fas fa-home"></i></a>
    <a href="applications1x.php" class="hzl-icon-btn" title="Clinical services"><i class="fas fa-qrcode"></i></a>
    <?php if ($hzx_user !== ''): ?>
    <a class="hzl-user" href="userprofile.php?user=<?= urlencode($hzx_user) ?>">
        <span class="hzl-avatar"><?= htmlspecialchars($hzx_initials) ?></span>
        <span>
            <b><?= htmlspecialchars(substr($hzx_user, 0, 28)) ?></b>
            <i><?= htmlspecialchars($hzx_post) ?></i>
        </span>
    </a>
    <?php endif; ?>
    <a href="logout.php" class="hzl-btn hzl-btn-primary">Logout</a>
</header>

<main class="hzl-main">

    <section class="hzl-summary">
        <?php if ($hzx_show_stock): ?>
            <?php if ($hzx_stock === null): ?>
                <div class="hzl-sum-figure">
                    <b>&ndash;</b><span>stock not checked</span>
                </div>
                <div class="hzl-sum-list">
                    <span class="hzl-sum-none">The stock list could not be read, so nothing is shown. Do not take this as &ldquo;nothing is low&rdquo;.</span>
                </div>
            <?php else: ?>
                <div class="hzl-sum-figure">
                    <b><?= $hzx_stock ?></b>
                    <span>product<?= $hzx_stock === 1 ? '' : 's' ?> at 3 or fewer</span>
                </div>
                <div class="hzl-sum-list">
                    <?php if ($hzx_stock === 0): ?>
                        <span class="hzl-sum-none">Nothing is low on stock right now.</span>
                    <?php else: ?>
                        <?php foreach ($hzx_stock_names as $nm): ?>
                            <a class="hzl-sum-chip" href="applications0x.php"><?= htmlspecialchars($nm) ?></a>
                        <?php endforeach; ?>
                        <?php if ($hzx_stock > count($hzx_stock_names)): ?>
                            <a class="hzl-sum-more" href="applications0x.php">
                                and <?= $hzx_stock - count($hzx_stock_names) ?> more &rarr;
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="hzl-sum-figure">
                <b><?= count($hzx_cards) ?></b><span>applications available to you</span>
            </div>
            <div class="hzl-sum-list">
                <span class="hzl-sum-none">What you can open depends on your role.</span>
            </div>
        <?php endif; ?>
        <label class="hzl-find">
            <svg viewBox="0 0 20 20" aria-hidden="true"><circle cx="8.8" cy="8.8" r="5.4"/><path d="m12.8 12.8 4 4"/></svg>
            <input type="search" id="hzlFind" placeholder="Find an application" autocomplete="off" spellcheck="false" aria-label="Find an application">
            <kbd id="hzlKbd">/</kbd>
        </label>
    </section>

    <div class="hzl-board">
    <?php foreach ($hzx_groups as $key => $meta): ?>
        <?php $rows = array_values(array_filter($hzx_cards, function ($c) use ($key) { return $c['group'] === $key; })); ?>
        <?php if (!$rows) continue; ?>
        <section class="hzl-group" data-group="<?= htmlspecialchars($key) ?>">
            <div class="hzl-group-head">
                <h2><?= htmlspecialchars($meta[0]) ?></h2>
                <?php if ($meta[1]): ?><span><?= htmlspecialchars($meta[1]) ?></span><?php endif; ?>
            </div>
            <div class="hzl-grid">
                <?php foreach ($rows as $c): ?>
                    <?php
                    $style = '--c:' . $c['color'] . ';--c-bg:' . $c['tint'] . ';--c-bd:' . $c['border'];
                    /* A tile with ways in is findable by them too, so typing "stock" reaches it. */
                    $find = strtolower($c['title'] . ' ' . $c['desc']);
                    foreach ($c['children'] as $k) { $find .= ' ' . strtolower($k[0] . ' ' . $k[2]); }
                    ?>
                    <?php if ($c['children']): ?>
                        <div class="hzl-tile hzl-cell" style="<?= htmlspecialchars($style) ?>"
                             data-find="<?= htmlspecialchars($find) ?>">
                            <button type="button" class="hzl-card hzl-has-sub" aria-expanded="false">
                                <span class="hzl-card-top">
                                    <span class="hzl-chip"><?= hzx_icon($c['title']) ?></span>
                                    <svg class="hzl-caret" viewBox="0 0 20 20" aria-hidden="true"><path d="m6.2 8.2 3.8 3.6 3.8-3.6"/></svg>
                                </span>
                                <span class="hzl-name"><?= htmlspecialchars($c['title']) ?></span>
                                <span class="hzl-desc" title="<?= htmlspecialchars($c['desc']) ?>"><?= htmlspecialchars($c['desc']) ?></span>
                            </button>
                            <div class="hzl-sub" hidden>
                                <?php foreach ($c['children'] as $k): ?>
                                    <a href="<?= htmlspecialchars($k[1]) ?>" data-find="<?= htmlspecialchars(strtolower($k[0] . ' ' . $k[2])) ?>">
                                        <span class="hzl-sub-ico"><?= hzx_icon($k[0]) ?></span>
                                        <span><b><?= htmlspecialchars($k[0]) ?></b><span><?= htmlspecialchars($k[2]) ?></span></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <a class="hzl-card hzl-tile" href="<?= htmlspecialchars($c['link']) ?>"
                           style="<?= htmlspecialchars($style) ?>"
                           data-find="<?= htmlspecialchars($find) ?>">
                            <span class="hzl-card-top">
                                <span class="hzl-chip"><?= hzx_icon($c['title']) ?></span>
                            </span>
                            <span class="hzl-name"><?= htmlspecialchars($c['title']) ?></span>
                            <span class="hzl-desc" title="<?= htmlspecialchars($c['desc']) ?>"><?= htmlspecialchars($c['desc']) ?></span>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
    </div>

    <p class="hzl-nomatch" id="hzlNoMatch" hidden>No application matches that.</p>
</main>

<script>
(function () {
    'use strict';
    /* Filter the tiles as you type. A view filter only -- nothing is fetched. */
    var find = document.getElementById('hzlFind');
    var kbd  = document.getElementById('hzlKbd');
    var none = document.getElementById('hzlNoMatch');
    if (!find) return;
    var tiles  = [].slice.call(document.querySelectorAll('.hzl-tile'));
    var groups = [].slice.call(document.querySelectorAll('.hzl-group'));

    function apply() {
        var q = find.value.trim().toLowerCase();
        kbd.hidden = !!q;
        var shown = 0;
        tiles.forEach(function (c) {
            var hit = !q || c.dataset.find.indexOf(q) > -1;
            c.hidden = !hit;
            if (hit) shown++;
        });
        groups.forEach(function (g) {
            g.hidden = !g.querySelector('.hzl-tile:not([hidden])');
        });
        none.hidden = shown > 0;
    }
    find.addEventListener('input', apply);
    find.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { find.value = ''; apply(); closeSubs(null); return; }
        if (e.key !== 'Enter') return;
        var first = document.querySelector('.hzl-tile:not([hidden])');
        if (!first) return;
        if (first.href) { window.location.href = first.href; return; }
        /* A tile that opens: if what was typed names exactly one of its ways in, take it. */
        var q = find.value.trim().toLowerCase();
        var hit = [].slice.call(first.querySelectorAll('.hzl-sub a[data-find]')).filter(function (k) {
            return q && k.dataset.find.indexOf(q) > -1;
        });
        if (hit.length === 1) { window.location.href = hit[0].href; return; }
        var btn = first.querySelector('.hzl-has-sub');
        if (btn) btn.click();
    });

    /* ---- tiles that open rather than navigate ---- */
    function closeSubs(except) {
        [].slice.call(document.querySelectorAll('.hzl-cell.open')).forEach(function (cell) {
            if (cell === except) return;
            cell.classList.remove('open', 'flip');
            cell.querySelector('.hzl-sub').hidden = true;
            cell.querySelector('.hzl-has-sub').setAttribute('aria-expanded', 'false');
        });
    }
    document.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('.hzl-has-sub') : null;
        if (btn) {
            e.preventDefault();
            var cell = btn.closest('.hzl-cell');
            var open = !cell.classList.contains('open');
            closeSubs(cell);
            cell.classList.toggle('open', open);
            cell.querySelector('.hzl-sub').hidden = !open;
            btn.setAttribute('aria-expanded', String(open));
            if (!open) return;
            /* keep the panel on screen when the tile sits near the right edge */
            var panel = cell.querySelector('.hzl-sub');
            cell.classList.remove('flip');
            if (panel.getBoundingClientRect().right > window.innerWidth - 8) cell.classList.add('flip');
            var firstLink = panel.querySelector('a');
            if (firstLink) firstLink.focus();
            return;
        }
        if (!(e.target.closest && e.target.closest('.hzl-sub'))) closeSubs(null);
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeSubs(null); });
    document.addEventListener('keydown', function (e) {
        if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
        var t = e.target, tag = t && t.tagName;
        if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
        e.preventDefault();
        find.focus();
        find.select();
    });
})();
</script>
</body>
</html>
