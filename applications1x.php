<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Clinical Services - Medisoft</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <link rel="stylesheet" href="css/hearts-launcher.css?v=14">
</head>

<body class="hzl-body">
<?php
include(__DIR__ . '/lib/library.php');
require_once __DIR__ . '/link2.php';

$db  = new Database(); // Medisoft standard
$pdo = $db->connect(); // PDO instance

if (!$pdo) {
    die('Database connection failed');
}

/**
 * ==========================
 * HELPERS
 * ==========================
 *
 * The two functions below are UNCHANGED from the original page: how a service
 * id is read out of a link, and how many patients are waiting for it. The
 * redesign is presentation only -- no query, count or destination was altered.
 */
function extract_service_id(string $link): ?int
{
    $query = parse_url($link, PHP_URL_QUERY);
    parse_str($query ?? '', $params);
    return isset($params['service']) ? (int)$params['service'] : null;
}

function get_waiting_patients_count(?int $serviceId): int
{
    if (!$serviceId) {
        return 0;
    }

    global $pdo;

    $sql = "SELECT COUNT(*)
        FROM clientts
        WHERE service_id = :service_id
        AND `date` = CURDATE()
        AND token_end IS NULL
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':service_id' => $serviceId
    ]);

    return (int) $stmt->fetchColumn();
}

<<<<<<< HEAD
/**
 * Service icons, as inline SVG.
 *
 * The page used to print Font Awesome classes. The bundled Font Awesome here is
 * 5.0.9 and several of the names in use are Font Awesome 6 (fa-user-doctor,
 * fa-person-pregnant, fa-truck-medical, fa-right-left), which render as an
 * EMPTY square with no error -- that is why half the tiles had blank icons.
 * Inline SVG always draws, and it is also what the PCIME topbar modal now reads
 * out of this page, so these paths are the single definition of the icon set.
 *
 * Keys are the service name exactly as passed to hzl_service_card().
 */
function hzl_service_icon(string $title): string
{
    static $paths = [
        'OPD ADULTS'       => 'M10 3.2a2.3 2.3 0 1 0 0 4.6 2.3 2.3 0 0 0 0-4.6M5.4 17v-2.6A4.6 4.6 0 0 1 10 9.8a4.6 4.6 0 0 1 4.6 4.6V17',
        'OPHTHALMOLOGY'    => 'M1.8 10S4.9 4.6 10 4.6 18.2 10 18.2 10 15.1 15.4 10 15.4 1.8 10 1.8 10M10 7.8a2.2 2.2 0 1 0 0 4.4 2.2 2.2 0 0 0 0-4.4',
        // Pregnant figure: head, rounded belly/torso, two legs -- antenatal care.
        'CPN'              => 'M10 2a1.6 1.6 0 1 0 0 3.2 1.6 1.6 0 0 0 0-3.2M8.4 6C7.5 6.3 7 7.1 7 8.1c0 2 1.3 3.4 3.2 3.4S13.4 10.1 13.4 8.1c0-1.3-1-2.3-2.4-2.4M8.6 11.3 8.2 16.5M11.2 11.3l.6 5.2',
        // Mother and child: two heads (large + small) with shoulders -- maternity.
        'MATERNITY'        => 'M7.6 2.5a1.9 1.9 0 1 0 0 3.8 1.9 1.9 0 0 0 0-3.8M13 5.3a1.35 1.35 0 1 0 0 2.7 1.35 1.35 0 0 0 0-2.7M4.4 16.6v-1.4a3.2 3.2 0 0 1 3.2-3.2h.4a3.2 3.2 0 0 1 2.9 1.9M11.3 16.6v-.8a2.1 2.1 0 0 1 2.1-2.1h.2a2.1 2.1 0 0 1 2 1.5',
        'PCIME KIDS'       => 'M10 2.6a1.9 1.9 0 1 0 0 3.8 1.9 1.9 0 0 0 0-3.8M5.4 8.6h9.2M10 6.4v6.2M10 12.6 7.6 17.4M10 12.6l2.4 4.8',
        'ARV'              => 'M4.4 9.2 9.2 4.4a3.4 3.4 0 0 1 4.8 4.8l-4.8 4.8a3.4 3.4 0 0 1-4.8-4.8M6.8 6.8l4.8 4.8',
        'FAMILY PLANNING'  => 'M10 2.8a3.8 3.8 0 1 0 0 7.6 3.8 3.8 0 0 0 0-7.6M10 10.4v6.8M7.4 14.6h5.2',
        'SURGERY'          => 'M3.2 13.6 12.4 4.4c1-1 2.6-1.2 3.6-.4l-8.8 9.6ZM3.2 13.6l1.4 1.4M6.6 13.6l3 3.2',
        'DENTISTRY'        => 'M6 2.8c1.1 0 1.6.6 4 .6s2.9-.6 4-.6c1.4 0 2.2 1.2 2.2 3 0 2.6-1.1 4-1.6 6-.4 1.6-.5 5.2-2 5.2-1.4 0-1.2-4.4-2.6-4.4s-1.2 4.4-2.6 4.4c-1.5 0-1.6-3.6-2-5.2-.5-2-1.6-3.4-1.6-6 0-1.8.8-3 2.2-3',
        'NCDs'             => 'M1.8 10.4h3.4l1.8-4.6 3.2 9.6 2-5h5.8',
        'MENTAL HEALTH'    => 'M10 3.4c-2.4 0-3.6 1.5-3.6 3 0 .5-1.2 1-1.2 2.4 0 1 .7 1.4.7 2.1 0 1.7 1.6 2.5 1.6 3.5v2.2h5v-2.2c0-1 1.6-1.8 1.6-3.5 0-.7.7-1.1.7-2.1 0-1.4-1.2-1.9-1.2-2.4 0-1.5-1.2-3-3.6-3M10 3.4v11.2',
        'EMERGENCY'        => 'M2.4 6.2h8.2v7.6H2.4ZM10.6 8.6h3.2l2.8 2.6v2.6h-6ZM5.4 13.8a1.6 1.6 0 1 0 0 3.2 1.6 1.6 0 0 0 0-3.2M13.6 13.8a1.6 1.6 0 1 0 0 3.2 1.6 1.6 0 0 0 0-3.2M6.5 8.2v2.6M5.2 9.5h2.6',
        'ULTRA-SOUND'      => 'M1.8 12.8V7.2M5.4 15V5M9 12.8V7.2M12.6 15V5M16.2 12.8V7.2',
        'PHYSIOTHERAPY'    => 'M2.6 8v4M5 6.4v7.2M15 6.4v7.2M17.4 8v4M5 10h10',
        'INTER-TRANSFER'   => 'M3 7.2h11.4l-2.6-2.6M17 12.8H5.6l2.6 2.6',
        'TRANSFERS'        => 'M3 7.2h11.4l-2.6-2.6M17 12.8H5.6l2.6 2.6',
    ];
    $d = $paths[$title] ?? 'M10 3.6v12.8M3.6 10h12.8';   // generic medical mark
    return '<svg class="hzl-ico" viewBox="0 0 20 20" aria-hidden="true"><path d="' . $d . '"/></svg>';
}
=======
            function get_service_icon_class(string $title): string
            {
                $icons = [
                    'OPD ADULTS'       => 'user-doctor',
                    'OPHTHALMOLOGY'    => 'eye',
                    'CPN'              => 'baby',
                    'MATERNITY'        => 'person-pregnant',
                    'PCIME KIDS'       => 'child',
                    'ARV'              => 'pills',
                    'PF'               => 'heart',
                    'FAMILY PLANNING'  => 'venus',
                    'SURGERY'          => 'scalpel',
                    'DENTISTRY'        => 'tooth',
                    'NCDs'             => 'heartbeat',
                    'MENTAL HEALTH'    => 'brain',
                    'EMERGENCY'        => 'truck-medical',
                    'ULTRA-SOUND'      => 'wave-square',
                    'PHYSIOTHERAPY'    => 'dumbbell',
                    'INTER-TRANSFER'   => 'right-left',
                    'TRANSFERS'        => 'exchange-alt',
                    'HIE UPLOADS'      => 'cloud-upload-alt'
                ];
>>>>>>> b848c9a56435597b59b8201d8ade80bcdc6959b8

function hzl_service_description(string $title): string
{
    $descriptions = [
        'OPD ADULTS'      => 'Outpatient services for adults',
        'OPHTHALMOLOGY'   => 'Eye care and vision services',
        'CPN'             => 'Prenatal care services',
        'MATERNITY'       => 'Maternity and delivery care',
        'PCIME KIDS'      => 'Paediatric care for children',
        'ARV'             => 'Antiretroviral therapy',
        'PF'              => 'Family planning services',
        'FAMILY PLANNING' => 'FP consultations, worklists and stock',
        'SURGERY'         => 'Surgical procedures',
        'DENTISTRY'       => 'Dental care services',
        'NCDs'            => 'Non-communicable diseases',
        'MENTAL HEALTH'   => 'Mental health services',
        'EMERGENCY'       => 'Emergency medical care',
        'ULTRA-SOUND'     => 'Ultrasound imaging',
        'PHYSIOTHERAPY'   => 'Physical therapy services',
        'INTER-TRANSFER'  => 'Internal patient transfers',
        'TRANSFERS'       => 'View and analyse RHIE transfers',
    ];

<<<<<<< HEAD
    return $descriptions[$title] ?? 'Medical service';
}
=======
            function get_service_description(string $title): string
            {
                $descriptions = [
                    'OPD ADULTS'     => 'Outpatient services for adults',
                    'OPHTHALMOLOGY'  => 'Eye care and vision services',
                    'CPN'            => 'Prenatal care services',
                    'MATERNITY'      => 'Maternity and delivery care',
                    'PCIME KIDS'     => 'Pediatric care for children',
                    'ARV'            => 'Antiretroviral therapy',
                    'PF'             => 'Family planning services',
                    'FAMILY PLANNING' => 'FP consultations, worklists and stock',
                    'SURGERY'        => 'Surgical procedures',
                    'DENTISTRY'      => 'Dental care services',
                    'NCDs'           => 'Non-communicable diseases',
                    'MENTAL HEALTH'  => 'Mental health services',
                    'EMERGENCY'      => 'Emergency medical care',
                    'ULTRA-SOUND'    => 'Ultrasound imaging',
                    'PHYSIOTHERAPY'  => 'Physical therapy services',
                    'INTER-TRANSFER' => 'Internal patient transfers',
                    'TRANSFERS'      => 'View and analyze RHIE transfers',
                    'HIE UPLOADS'    => 'Track and manage RHIE transfer uploads'
                ];
>>>>>>> b848c9a56435597b59b8201d8ade80bcdc6959b8

/**
 * A colour per service, grouped by clinical domain rather than assigned at
 * random -- women's/maternal care sits in the pink-rose family, urgent care in
 * red, chronic care in green, and so on. The colour is used only to tint the
 * icon tile and the hover border; amber is left untouched so it keeps meaning
 * "someone is waiting". This is what replaces the single blue-to-teal gradient
 * that every tile used to share.
 */
function hzl_service_color(string $title): string
{
    // Deep, solid tones only -- each is dark enough to carry a white icon at
    // AA contrast, since the tile is now a solid fill rather than a pale tint.
    static $colors = [
        'OPD ADULTS'      => '#1D4ED8', // blue    -- general adult medicine
        'OPHTHALMOLOGY'   => '#0369A1', // sky     -- eye
        'CPN'             => '#BE185D', // pink    -- antenatal
        'MATERNITY'       => '#9D174D', // rose    -- maternity
        'PCIME KIDS'      => '#C2410C', // orange  -- paediatrics
        'ARV'             => '#6D28D9', // violet  -- ARV
        'FAMILY PLANNING' => '#831843', // wine    -- family planning
        'SURGERY'         => '#B91C1C', // red     -- surgery
        'DENTISTRY'       => '#0F766E', // teal    -- dental
        'NCDs'            => '#047857', // emerald -- chronic care
        'MENTAL HEALTH'   => '#4338CA', // indigo  -- mental health
        'EMERGENCY'       => '#BE123C', // crimson -- emergency
        'ULTRA-SOUND'     => '#0E7490', // cyan    -- imaging
        'PHYSIOTHERAPY'   => '#4D7C0F', // olive   -- physiotherapy
        'INTER-TRANSFER'  => '#334155', // slate   -- transfers
        'TRANSFERS'       => '#334155', // slate   -- transfers
    ];
    return $colors[$title] ?? '#2C7BE5';
}

/**
 * Mix a hex colour toward white. Used to derive the soft tile background and the
 * hover border from the one service colour above, so there is a single source of
 * truth per service and no separate pastel list to keep in sync. Kept in PHP so
 * the page has no dependency on CSS color-mix() support in the facility browser.
 */
function hzl_tint(string $hex, float $weight): string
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
 * Build one tile. Collected into $hzl_cards rather than echoed, so the page can
 * report a total across every service before drawing any of them.
 */
$hzl_cards = [];
function hzl_service_card(string $title, string $link, string $group, string $description = ''): void
{
    global $hzl_cards;
    if (!$title || $link === '#') {
        return;
    }
    $color = hzl_service_color($title);
    $hzl_cards[] = [
        'title'   => $title,
        'link'    => $link,
        'group'   => $group,
        'desc'    => $description ?: hzl_service_description($title),
        'waiting' => get_waiting_patients_count(extract_service_id($link)),
        'counted' => extract_service_id($link) !== null,   // a link with no service id has nothing to count
        'color'   => $color,
        'tint'    => hzl_tint($color, 0.06),               // faint card wash on hover
        'border'  => hzl_tint($color, 0.24),               // hover border on the card
    ];
}

/**
 * ==========================
 * SERVICE CARDS
 * ==========================
 * Same titles, same destinations, same order as before. `group` is new and only
 * decides which heading a tile sits under.
 */
// OPD Adults goes straight to its worklist (11 Sep 2026), like PCIME below.
// The ?service=1 query is kept so the waiting-count badge still resolves.
// Triage for adults is reached the same way as every other service:
// reception -> get service -> triage -> continue.
//
// 12 Sep 2026: the six services that already share opd/opd-adult.php as their
// consultation page (3, 9, 11, 13, 15, 18 -- the redirect map in
// app/views/complete_token.php) now open the same worklist, so the triage
// flags, the care modal, the register and the reports reach them too. They
// were still pointing at vitals/triage-consult.php, which meant every fix
// made for OPD Adults stopped at OPD Adults. Service 1 is the one that has
// been write-tested end to end; the others share its page and its queue.
hzl_service_card('OPD ADULTS',       'care/worklist.php?service=1',           'clinic');
hzl_service_card('OPHTHALMOLOGY',    'care/worklist.php?service=3',           'clinic');
hzl_service_card('CPN',              'care/worklist.php?service=2',            'clinic');   // straight to the ANC worklist (13 Sep 2026)
hzl_service_card('MATERNITY',        'vitals/triage-consult.php?service=5',   'clinic');
hzl_service_card('PCIME KIDS',       'care/worklist.php?service=7',           'clinic');
hzl_service_card('ARV',              'vitals/triage-consult.php?service=6',   'clinic');
// PF triage card hidden 2026-09-05 — the FAMILY PLANNING tile below is the entry point.
// hzl_service_card('PF',               'vitals/triage-consult.php?service=4',   'clinic');
hzl_service_card('FAMILY PLANNING',  'fp/index.html',                         'clinic');
hzl_service_card('SURGERY',          'vitals/triage-consult.php?service=8',   'clinic');
hzl_service_card('DENTISTRY',        'care/worklist.php?service=9',           'clinic');
hzl_service_card('NCDs',             'vitals/triage-consult.php?service=10',  'clinic');
hzl_service_card('MENTAL HEALTH',    'care/worklist.php?service=11',          'clinic');
hzl_service_card('EMERGENCY',        'care/worklist.php?service=13',          'clinic');
hzl_service_card('ULTRA-SOUND',      'vitals/triage-consult.php?service=14',  'other');
hzl_service_card('PHYSIOTHERAPY',    'care/worklist.php?service=15',          'other');
hzl_service_card('INTER-TRANSFER',   'care/worklist.php?service=18',          'other');
hzl_service_card('TRANSFERS',        'transfert/transfers_dashboard.php',     'other', 'View and analyse RHIE transfers');

/* Summary across the whole board, so the first thing on screen answers
   "where are people waiting right now?" without reading 16 tiles. */
$hzl_waiting_total = 0;
$hzl_busy = [];
foreach ($hzl_cards as $c) {
    $hzl_waiting_total += $c['waiting'];
    if ($c['waiting'] > 0) $hzl_busy[] = $c;
}
usort($hzl_busy, function ($a, $b) { return $b['waiting'] - $a['waiting']; });

/* Two groups, not three: 12 + 4 lays out as exactly three rows of six, which is
   what lets the whole board sit on one screen with nothing below the fold. */
$hzl_groups = [
    'clinic' => ['Clinical services', 'Reception and triage lead here'],
    'other'  => ['Diagnostics, therapy and transfers', ''],
];

<<<<<<< HEAD
$hzl_user = isset($_SESSION['name']) ? $_SESSION['name'] : '';
$hzl_post = isset($_SESSION['post']) ? $_SESSION['post'] : '';
$hzl_initials = $hzl_user !== '' ? strtoupper(substr(trim($hzl_user), 0, 1)) : '?';
if (preg_match('/\s([A-Za-z])/', trim($hzl_user), $hzl_m)) $hzl_initials .= strtoupper($hzl_m[1]);
?>

<header class="hzl-topbar">
    <a href="applicationsx.php" class="hzl-brand">
        <img src="img/medisoft.jpeg" alt="Medisoft" class="hzl-logo">
    </a>
    <div class="hzl-head-text">
        <h1>Clinical Services</h1>
        <p><?= date('l, j F Y') ?></p>
=======
            /**
             * ==========================
             * SERVICE CARDS
             * ==========================
             */
            modern_service_card('OPD ADULTS', 'img/opdd.png', 'vitals/triage-consult.php?service=1');
            modern_service_card('OPHTHALMOLOGY', 'img/eyes.jpg', 'vitals/triage-consult.php?service=3');
            modern_service_card('CPN', 'img/cpn.jpg', 'vitals/triage-consult.php?service=2');
            modern_service_card('MATERNITY', 'img/maternity.jpg', 'vitals/triage-consult.php?service=5');
            modern_service_card('PCIME KIDS', 'img/opdd.png', 'vitals/triage-consult.php?service=7');
            modern_service_card('ARV', 'img/arv.jpg', 'vitals/triage-consult.php?service=6');
            // PF triage card hidden 2026-09-05 — the FAMILY PLANNING tile below is the entry point.
            // modern_service_card('PF', 'img/pf.png', 'vitals/triage-consult.php?service=4');
            modern_service_card('FAMILY PLANNING', 'img/fp.png', 'fp/index.html');
            modern_service_card('SURGERY', 'img/surgery.jpg', 'vitals/triage-consult.php?service=8');
            modern_service_card('DENTISTRY', 'img/dent.png', 'vitals/triage-consult.php?service=9');
            modern_service_card('NCDs', 'img/ncds.png', 'vitals/triage-consult.php?service=10');
            modern_service_card('MENTAL HEALTH', 'img/mh.jpg', 'vitals/triage-consult.php?service=11');
            modern_service_card('EMERGENCY', 'img/emergency.jpg', 'vitals/triage-consult.php?service=13');
            modern_service_card('ULTRA-SOUND', 'img/ultra.jpg', 'vitals/triage-consult.php?service=14');
            modern_service_card('PHYSIOTHERAPY', 'img/physiot.png', 'vitals/triage-consult.php?service=15');
            modern_service_card('INTER-TRANSFER', 'img/it.png', 'vitals/triage-consult.php?service=18');
            modern_service_card('TRANSFERS', 'img/it.png', 'transfert/transfers_dashboard.php', 'View and analyze RHIE transfers');
            modern_service_card('HIE UPLOADS', 'img/it.png', 'rhie-local/upload-manager.php', 'Track and manage RHIE transfer uploads');
            ?>
        </div>
>>>>>>> b848c9a56435597b59b8201d8ade80bcdc6959b8
    </div>
    <span class="hzl-spacer"></span>
    <a href="kwivuza.php" target="_blank" rel="noopener" class="hzl-btn">Kwivuza</a>
    <a href="homex.php" class="hzl-icon-btn" title="Reception"><i class="fas fa-home"></i></a>
    <a href="applicationsx.php" class="hzl-icon-btn" title="All applications"><i class="fas fa-qrcode"></i></a>
    <?php if ($hzl_user !== ''): ?>
    <a class="hzl-user" href="userprofile.php?user=<?= urlencode($hzl_user) ?>">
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
            <b><?= $hzl_waiting_total ?></b>
            <span>waiting now<?= $hzl_waiting_total ? ' across ' . count($hzl_busy) . ' service' . (count($hzl_busy) === 1 ? '' : 's') : '' ?></span>
        </div>
        <div class="hzl-sum-list">
            <?php if ($hzl_busy): ?>
                <?php foreach ($hzl_busy as $b): ?>
                    <a class="hzl-sum-chip" href="<?= htmlspecialchars($b['link']) ?>">
                        <?= htmlspecialchars($b['title']) ?><b><?= $b['waiting'] ?></b>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <span class="hzl-sum-none">No one is waiting in any service at the moment.</span>
            <?php endif; ?>
        </div>
        <label class="hzl-find">
            <svg viewBox="0 0 20 20" aria-hidden="true"><circle cx="8.8" cy="8.8" r="5.4"/><path d="m12.8 12.8 4 4"/></svg>
            <input type="search" id="hzlFind" placeholder="Find a service" autocomplete="off" spellcheck="false" aria-label="Find a service">
            <kbd id="hzlKbd">/</kbd>
        </label>
    </section>

    <div class="hzl-board">
    <?php foreach ($hzl_groups as $key => $meta): ?>
        <?php $rows = array_values(array_filter($hzl_cards, function ($c) use ($key) { return $c['group'] === $key; })); ?>
        <?php if (!$rows) continue; ?>
        <section class="hzl-group" data-group="<?= htmlspecialchars($key) ?>">
            <div class="hzl-group-head">
                <h2><?= htmlspecialchars($meta[0]) ?></h2>
                <?php if ($meta[1]): ?><span><?= htmlspecialchars($meta[1]) ?></span><?php endif; ?>
            </div>
            <div class="hzl-grid">
                <?php foreach ($rows as $c): ?>
                    <a class="hzl-card<?= $c['waiting'] > 0 ? ' is-busy' : '' ?>"
                       href="<?= htmlspecialchars($c['link']) ?>"
                       style="--c:<?= htmlspecialchars($c['color']) ?>;--c-bg:<?= htmlspecialchars($c['tint']) ?>;--c-bd:<?= htmlspecialchars($c['border']) ?>"
                       <?php /* A service reached by a direct link has no ?service= id,
                                so it is never counted. Nothing is printed on the card
                                either way -- a zero count prints nothing too -- so no
                                false claim is made; the tooltip is there for anyone
                                who wonders why this one never shows a number. */ ?>
                       <?php if (!$c['counted']): ?>title="Opens by direct link &mdash; no queue count here"<?php endif; ?>
                       data-find="<?= htmlspecialchars(strtolower($c['title'] . ' ' . $c['desc'])) ?>">
                        <span class="hzl-card-top">
                            <span class="hzl-chip"><?= hzl_service_icon($c['title']) ?></span>
                            <?php /* Nobody waiting prints nothing at all. A "0 waiting"
                                     pill would claim the queue was checked and found
                                     empty -- true for a service with an id, but not for
                                     one reached by a direct link, which is never counted.
                                     Showing nothing says the same thing for both, which
                                     is the only statement that holds. The footer names
                                     which services those are. */ ?>
                            <?php if ($c['waiting'] > 0): ?>
                                <span class="hzl-wait"><i></i><?= $c['waiting'] ?> waiting</span>
                            <?php endif; ?>
                        </span>
                        <span class="hzl-name"><?= htmlspecialchars($c['title']) ?></span>
                        <span class="hzl-desc" title="<?= htmlspecialchars($c['desc']) ?>"><?= htmlspecialchars($c['desc']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
    </div>

    <p class="hzl-nomatch" id="hzlNoMatch" hidden>No service matches that.</p>

</main>

<?php
/* Services reached by a direct link carry no ?service= id, so they are never
   counted and print no queue number. The footer is where that is stated once,
   by name, rather than on every affected tile -- it is derived from the same
   cards, so it stays correct if a service moves between the two kinds. */
$hzl_direct = array_map(
    function ($c) { return ucwords(strtolower($c['title'])); },
    array_values(array_filter($hzl_cards, function ($c) { return !$c['counted']; }))
);
?>
<footer class="hzl-foot">
    <span class="hzl-foot-brand">Medisoft &middot; Clinical Services</span>
    <span class="hzl-foot-meta"><b><?= count($hzl_cards) ?></b> services</span>
    <?php if ($hzl_direct): ?>
    <span class="hzl-foot-note">
        <svg viewBox="0 0 20 20" aria-hidden="true"><circle cx="10" cy="10" r="7.4"/><path d="M10 6.6v4.4M10 13.4h.01"/></svg>
        <?= htmlspecialchars(implode(' and ', $hzl_direct)) ?> open by direct link &mdash; no live queue count.
    </span>
    <?php endif; ?>
</footer>

<script>
(function () {
    'use strict';
    /* Filter the tiles as you type. Purely a view filter -- nothing is fetched
       and the counts above never move, so a supervisor's total does not change
       when someone searches. */
    var find = document.getElementById('hzlFind');
    var kbd  = document.getElementById('hzlKbd');
    var none = document.getElementById('hzlNoMatch');
    if (!find) return;
    var cards  = [].slice.call(document.querySelectorAll('.hzl-card'));
    var groups = [].slice.call(document.querySelectorAll('.hzl-group'));

    function apply() {
        var q = find.value.trim().toLowerCase();
        kbd.hidden = !!q;
        var shown = 0;
        cards.forEach(function (c) {
            var hit = !q || c.dataset.find.indexOf(q) > -1;
            c.hidden = !hit;
            if (hit) shown++;
        });
        groups.forEach(function (g) {
            g.hidden = !g.querySelector('.hzl-card:not([hidden])');
        });
        none.hidden = shown > 0;
    }
    find.addEventListener('input', apply);
    find.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { find.value = ''; apply(); return; }
        if (e.key === 'Enter') {
            var first = document.querySelector('.hzl-card:not([hidden])');
            if (first) window.location.href = first.href;
        }
    });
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
