<?php require_once __DIR__ . '/config/user_privileges.php'; ms_require_page('consultation'); require_once __DIR__ . '/config/user_module_access.php'; /* 9 Dec 2026: Settings -> User privileges; Service Access filters the tiles */ ?>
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
    <link rel="stylesheet" href="care/css/hearts.css?v=114"> <!-- 2026-09-25: only for .hz-acctmodal-* (the My Account popup) - this page keeps its own hearts-launcher.css for everything else -->
    <style>
        /* 2026-09-26: "display it to this page too" - the same
           profile-completeness nudge added to applicationsx.php's topbar
           (MEDISOFT_CODEBASE_SKILL.md §19), in the same empty .hzl-spacer
           gap. Kept local to this page rather than added to
           css/hearts-launcher.css, same reasoning as applicationsx.php:
           only these two pages have this element so far, and they're
           already on different cache-buster versions of that shared file
           (?v=14 here vs ?v=15 there - §15). */
        .hzl-profile-nudge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 34px;
            padding: 0 14px;
            border-radius: 999px;
            font-size: 12.5px;
            font-weight: 600;
            text-decoration: none;
            color: #3a2a06;
            background: #ffd76a;
            border: 1px solid rgba(0, 0, 0, .08);
            max-width: 420px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .hzl-profile-nudge:hover {
            background: #ffcc3d;
            color: #3a2a06;
        }

        .hzl-profile-nudge i {
            font-size: 12px;
        }

        /* 13 Nov 2026: a count that is not a queue (E-TRANSFERS pending) - slate, never amber (amber means someone is waiting) */
        .hzl-etr-up, .hzl-etr-not { margin-right: 4px; }
        .hzl-etr-up { background: #dcfce7 !important; color: #166534 !important; }
        .hzl-etr-not { background: #fee2e2 !important; color: #991b1b !important; }
        .hzl-count {
            display: inline-flex;
            align-items: center;
            padding: 2px 9px;
            border-radius: 999px;
            white-space: nowrap;
            font-size: 11px;
            font-weight: 700;
            color: #334155;
            background: #E2E8F0;
            border: 1px solid #CBD5E1;
        }

        /* 23 Nov 2026: "completed today" - green, so it never reads as a queue (amber = waiting) */
        .hzl-pills { display: inline-flex; align-items: center; gap: 4px; flex-wrap: wrap; justify-content: flex-end; }
        .hzl-done {
            display: inline-flex;
            align-items: center;
            padding: 2px 8px;
            border-radius: 999px;
            white-space: nowrap;
            font-size: 11px;
            font-weight: 700;
            color: #166534;
            background: #dcfce7;
            border: 1px solid #bbf7d0;
        }
        .hzl-sum-figure .hzl-sum-done { margin-left: 14px; color: #166534; }
        /* 9 Dec 2026: a service this user may not open (Service Access) */
        .hzl-card.is-locked { opacity: .55; filter: grayscale(.85); cursor: not-allowed; }
        .hzl-card.is-locked:hover { opacity: .7; transform: none; box-shadow: none; }
        .hzl-lock { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 999px; white-space: nowrap;
            font-size: 11px; font-weight: 700; color: #475569; background: #f1f5f9; border: 1px solid #cbd5e1; }
        .hzl-lock svg { width: 12px; height: 12px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; }
        .hzl-locked-msg { position: fixed; left: 50%; bottom: 28px; transform: translateX(-50%); z-index: 9999; max-width: 460px;
            background: #0f2442; color: #fff; border-radius: 12px; padding: 12px 16px 12px 14px; box-shadow: 0 10px 30px rgba(15,36,66,.3);
            font-size: 14px; line-height: 1.45; display: flex; gap: 10px; align-items: flex-start; }
        .hzl-locked-msg b { color: #fde68a; }
        .hzl-locked-msg button { background: none; border: 0; color: #cbd5e1; font-size: 18px; line-height: 1; cursor: pointer; padding: 0 0 0 6px; }
    </style>
    <?php require_once __DIR__ . '/lang/i18n_tag.php'; ?>
</head>

<body class="hzl-body">
    <?php
    include(__DIR__ . '/lib/library.php');
    require_once __DIR__ . '/link2.php';

    $db  = new Database(); // Medisoft standard
    $pdo = $db->connect(); // PDO instance
    require_once __DIR__ . '/lib/services_names.php';
    medisoft_sync_service_names($pdo);   // INTER-TRANSFER -> DOCTORS&SPECIALIST, OPHTALMOLOGY -> EYE CARE, each time this page opens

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

    /* 23 Nov 2026: patients already seen today. The exact complement of the waiting count above:
       same table, service and day, but the consultation has ended (token_end set). A zero date in
       token_end is not a real end time, so it is not counted (same rule as care/api/worklist.php). */
    function get_completed_patients_count(?int $serviceId): int
    {
        if (!$serviceId) {
            return 0;
        }

        global $pdo;

        $stmt = $pdo->prepare("SELECT COUNT(*)
        FROM clientts
        WHERE service_id = :service_id
        AND `date` = CURDATE()
        AND token_end IS NOT NULL
        AND CAST(token_end AS CHAR) NOT LIKE '0000%'
    ");
        $stmt->execute([':service_id' => $serviceId]);

        return (int) $stmt->fetchColumn();
    }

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
            'EYE-CARE'         => 'M1.8 10S4.9 4.6 10 4.6 18.2 10 18.2 10 15.1 15.4 10 15.4 1.8 10 1.8 10M10 7.8a2.2 2.2 0 1 0 0 4.4 2.2 2.2 0 0 0 0-4.4',
            // Pregnant figure: head, rounded belly/torso, two legs -- antenatal care.
            'CPN'              => 'M10 2a1.6 1.6 0 1 0 0 3.2 1.6 1.6 0 0 0 0-3.2M8.4 6C7.5 6.3 7 7.1 7 8.1c0 2 1.3 3.4 3.2 3.4S13.4 10.1 13.4 8.1c0-1.3-1-2.3-2.4-2.4M8.6 11.3 8.2 16.5M11.2 11.3l.6 5.2',
            // Mother and child: two heads (large + small) with shoulders -- maternity.
            'MATERNITY'        => 'M7.6 2.5a1.9 1.9 0 1 0 0 3.8 1.9 1.9 0 0 0 0-3.8M13 5.3a1.35 1.35 0 1 0 0 2.7 1.35 1.35 0 0 0 0-2.7M4.4 16.6v-1.4a3.2 3.2 0 0 1 3.2-3.2h.4a3.2 3.2 0 0 1 2.9 1.9M11.3 16.6v-.8a2.1 2.1 0 0 1 2.1-2.1h.2a2.1 2.1 0 0 1 2 1.5',
            'PCIME KIDS'       => 'M10 2.6a1.9 1.9 0 1 0 0 3.8 1.9 1.9 0 0 0 0-3.8M5.4 8.6h9.2M10 6.4v6.2M10 12.6 7.6 17.4M10 12.6l2.4 4.8',
            'ARV'              => 'M4.4 9.2 9.2 4.4a3.4 3.4 0 0 1 4.8 4.8l-4.8 4.8a3.4 3.4 0 0 1-4.8-4.8M6.8 6.8l4.8 4.8',
            // Shield -- protection / HIV prevention (PrEP).
            'PrEP MANAGEMENT'  => 'M10 2.4 4.4 4.7v4.5c0 3.7 2.4 7 5.6 8.4 3.2-1.4 5.6-4.7 5.6-8.4V4.7Z',
            // Test tube with a droplet -- HIV testing services (HTS).
            'HIV TESTING SERVICES' => 'M6.4 2.4h7.2M7.4 2.4v5.6l-3.2 7a2.4 2.4 0 0 0 2.2 3.6h7.2a2.4 2.4 0 0 0 2.2-3.6l-3.2-7V2.4M7 12.6h6',
            // Shield with clock hands -- post-exposure prophylaxis, 72-hour window (PEP).
            'PEP MANAGEMENT'  => 'M10 2.6 3.8 5v4.6c0 3.6 2.6 6.4 6.2 7.8 3.6-1.4 6.2-4.2 6.2-7.8V5ZM10 6.8v3.6l2.2 1.4',
            // Two people side by side -- discordant couples.
            'DISCORDANT COUPLES' => 'M6.4 3.6a2.2 2.2 0 1 0 0 4.4 2.2 2.2 0 0 0 0-4.4M13.6 3.6a2.2 2.2 0 1 0 0 4.4 2.2 2.2 0 0 0 0-4.4M2.8 16.4v-1.6a3.4 3.4 0 0 1 3.4-3.4h.4a3.4 3.4 0 0 1 3.4 3.4v1.6M10 16.4v-1.6a3.4 3.4 0 0 1 3.4-3.4h.4a3.4 3.4 0 0 1 3.4 3.4v1.6',
            // Three heads -- key populations.
            'KEY POPULATION'   => 'M10 3.4a2 2 0 1 0 0 4 2 2 0 0 0 0-4M4.4 6.4a1.6 1.6 0 1 0 0 3.2 1.6 1.6 0 0 0 0-3.2M15.6 6.4a1.6 1.6 0 1 0 0 3.2 1.6 1.6 0 0 0 0-3.2M6.6 16.4v-1.8A3.4 3.4 0 0 1 10 11.2a3.4 3.4 0 0 1 3.4 3.4v1.8M2.4 15v-1.2a2.4 2.4 0 0 1 2.4-2.4M17.6 15v-1.2a2.4 2.4 0 0 0-2.4-2.4',
            // Scissors -- voluntary medical male circumcision (VMMC).
            'VMMC'             => 'M5.6 3.6a2 2 0 1 0 0 4 2 2 0 0 0 0-4M5.6 12.4a2 2 0 1 0 0 4 2 2 0 0 0 0-4M7.2 7l9.2 7.4M7.2 13l9.2-7.4',
            'FAMILY PLANNING'  => 'M10 2.8a3.8 3.8 0 1 0 0 7.6 3.8 3.8 0 0 0 0-7.6M10 10.4v6.8M7.4 14.6h5.2',
            'SURGERY'          => 'M3.2 13.6 12.4 4.4c1-1 2.6-1.2 3.6-.4l-8.8 9.6ZM3.2 13.6l1.4 1.4M6.6 13.6l3 3.2',
            'DENTISTRY'        => 'M6 2.8c1.1 0 1.6.6 4 .6s2.9-.6 4-.6c1.4 0 2.2 1.2 2.2 3 0 2.6-1.1 4-1.6 6-.4 1.6-.5 5.2-2 5.2-1.4 0-1.2-4.4-2.6-4.4s-1.2 4.4-2.6 4.4c-1.5 0-1.6-3.6-2-5.2-.5-2-1.6-3.4-1.6-6 0-1.8.8-3 2.2-3',
            // Heart with a pulse line through it -- the HEARTS360 hypertension/diabetes module.
            'NCDs'             => 'M10 17.2 3.6 10.8A3.9 3.9 0 0 1 9.1 5.3l.9.9.9-.9a3.9 3.9 0 0 1 5.5 5.5ZM4.2 10.6h3l1.2-2.2 1.8 4 1.4-2.6h3.8',
            // Apple with a stalk -- the nutrition programme.
            'NUTRITION'        => 'M10 6.4c-1.1-1-4.7-1.3-5.4 2.3-.7 3.4 1.6 7.9 3.6 7.9.8 0 1.1-.4 1.8-.4s1 .4 1.8.4c2 0 4.3-4.5 3.6-7.9-.7-3.6-4.3-3.3-5.4-2.3ZM10 6.4c0-1.7.7-2.9 2.2-3.5',
            // Two people side by side -- adolescent sexual and reproductive health.
            'ASRH'             => 'M6.6 3.6a1.9 1.9 0 1 0 0 3.8 1.9 1.9 0 0 0 0-3.8M13.4 3.6a1.9 1.9 0 1 0 0 3.8 1.9 1.9 0 0 0 0-3.8M3.4 16.4v-3.2a3.2 3.2 0 0 1 6.4 0v3.2M10.2 16.4v-3.2a3.2 3.2 0 0 1 6.4 0v3.2',
            'MENTAL HEALTH'    => 'M10 3.4c-2.4 0-3.6 1.5-3.6 3 0 .5-1.2 1-1.2 2.4 0 1 .7 1.4.7 2.1 0 1.7 1.6 2.5 1.6 3.5v2.2h5v-2.2c0-1 1.6-1.8 1.6-3.5 0-.7.7-1.1.7-2.1 0-1.4-1.2-1.9-1.2-2.4 0-1.5-1.2-3-3.6-3M10 3.4v11.2',
            'EMERGENCY'        => 'M2.4 6.2h8.2v7.6H2.4ZM10.6 8.6h3.2l2.8 2.6v2.6h-6ZM5.4 13.8a1.6 1.6 0 1 0 0 3.2 1.6 1.6 0 0 0 0-3.2M13.6 13.8a1.6 1.6 0 1 0 0 3.2 1.6 1.6 0 0 0 0-3.2M6.5 8.2v2.6M5.2 9.5h2.6',
            'ULTRA-SOUND'      => 'M1.8 12.8V7.2M5.4 15V5M9 12.8V7.2M12.6 15V5M16.2 12.8V7.2',
            'PHYSIOTHERAPY'    => 'M2.6 8v4M5 6.4v7.2M15 6.4v7.2M17.4 8v4M5 10h10',
            // Stethoscope -- doctors and specialists (7 Nov 2026; the tile used to show two transfer arrows).
            'INTER-TRANSFER'   => 'M5 3v4.5a3.8 3.8 0 0 0 7.6 0V3M3.8 3h2.4M11.4 3h2.4M8.8 11.3v1.9a3.4 3.4 0 0 0 6.8 0V12M15.6 9a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3',
            'TRANSFERS'        => 'M3 7.2h11.4l-2.6-2.6M17 12.8H5.6l2.6 2.6',
            // Awareness ribbon (loop + two crossed tails) -- cancer screening (17 Nov 2026).
            'CANCER SCREENING' => 'M10 2.4c-2.4 0-3.6 1.6-3.6 3.4 0 2.8 3.6 5.6 3.6 5.6s3.6-2.8 3.6-5.6c0-1.8-1.2-3.4-3.6-3.4M10 11.4 6.2 17.6M10 11.4l3.8 6.2',
        ];
        $d = $paths[$title] ?? 'M10 3.6v12.8M3.6 10h12.8';   // generic medical mark
        return '<svg class="hzl-ico" viewBox="0 0 20 20" aria-hidden="true"><path d="' . $d . '"/></svg>';
    }

    function hzl_service_description(string $title): string
    {
        $descriptions = [
            'OPD ADULTS'      => 'Outpatient services for adults',
            'EYE-CARE'        => 'Eye care and vision services',
            'CPN'             => 'Prenatal care services',
            'MATERNITY'       => 'Maternity and delivery care',
            'PCIME KIDS'      => 'Paediatric care for children',
            'ARV'             => 'Antiretroviral therapy',
            'PrEP MANAGEMENT' => 'Pre-exposure prophylaxis (PrEP)',
            'HIV TESTING SERVICES' => 'HIV testing & counselling (HTS)',
            'PEP MANAGEMENT' => 'Post-exposure prophylaxis (PEP)',
            'DISCORDANT COUPLES' => 'Care for couples with one HIV-positive partner',
            'KEY POPULATION' => 'Key population prevention services',
            'VMMC' => 'Voluntary medical male circumcision',
            'PF'              => 'Family planning services',
            'FAMILY PLANNING' => 'FP consultations, worklists and stock',
            'SURGERY'         => 'Surgical procedures',
            'DENTISTRY'       => 'Dental care services',
            'NCDs'            => 'Hypertension & diabetes - HEARTS360',
            'ASRH'            => 'Adolescent sexual & reproductive health',
            'MENTAL HEALTH'   => 'Mental health services',
            'NUTRITION'       => 'Malnutrition, FBF and growth monitoring',
            'EMERGENCY'       => 'Emergency medical care',
            'ULTRA-SOUND'     => 'Ultrasound imaging',
            'PHYSIOTHERAPY'   => 'Physical therapy services',
            'INTER-TRANSFER'  => 'Patients sent here from another service',
            'TRANSFERS'       => 'View and analyse RHIE transfers',
        ];

        return $descriptions[$title] ?? 'Medical service';
    }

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
            'EYE-CARE'        => '#0369A1', // sky     -- eye
            'CPN'             => '#BE185D', // pink    -- antenatal
            'MATERNITY'       => '#9D174D', // rose    -- maternity
            'PCIME KIDS'      => '#C2410C', // orange  -- paediatrics
            'ARV'             => '#6D28D9', // violet  -- ARV
            'PrEP MANAGEMENT' => '#7E22CE', // purple  -- HIV prevention (PrEP)
            'HIV TESTING SERVICES' => '#0E7490', // cyan    -- HIV testing services
            'PEP MANAGEMENT' => '#0F766E', // teal    -- post-exposure prophylaxis
            'DISCORDANT COUPLES' => '#BE123C', // crimson -- discordant couples
            'KEY POPULATION' => '#A16207', // amber   -- key populations
            'VMMC' => '#4D7C0F', // olive   -- male circumcision
            'FAMILY PLANNING' => '#831843', // wine    -- family planning
            'SURGERY'         => '#B91C1C', // red     -- surgery
            'DENTISTRY'       => '#0F766E', // teal    -- dental
            'NCDs'            => '#047857', // emerald -- chronic care (HEARTS360)
            'ASRH'            => '#A21CAF', // fuchsia -- adolescent SRH
            'MENTAL HEALTH'   => '#4338CA', // indigo  -- mental health
            'NUTRITION'       => '#A16207', // ochre   -- nutrition programme
            'EMERGENCY'       => '#BE123C', // crimson -- emergency
            'ULTRA-SOUND'     => '#0E7490', // cyan    -- imaging
            'PHYSIOTHERAPY'   => '#4D7C0F', // olive   -- physiotherapy
            'INTER-TRANSFER'  => '#334155', // slate   -- transfers
            'TRANSFERS'       => '#334155', // slate   -- transfers
            'CANCER SCREENING' => '#DB2777', // pink    -- cancer awareness ribbon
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
    function hzl_service_card(string $title, string $link, string $group, string $description = '', string $label = '', ?int $countId = null): void
    {
        global $hzl_cards, $pdo;
        if (!$title || $link === '#') {
            return;
        }
        $sid = $countId ?: extract_service_id($link);   // 10 Nov 2026: tiles that open by direct link (ARV, FP, NCDs) pass the id of their queue so they show "n waiting" too
        /* 9 Dec 2026: Service Access (User Control / Settings -> User privileges). A user limited to selected services still
           sees every tile; the others are shown locked ("No access") and do not open. Their worklists and HIV Care refuse
           them on the server too (care/worklist.php, hivcare/sso_bridge.php). */
        $hzl_db = (isset($pdo) && $pdo instanceof PDO) ? $pdo : null;
        $locked = false;
        if ($sid !== null) {
            $locked = !ms_user_can_access_service((int) $sid, $hzl_db);
        } elseif (($hzl_mk = ms_module_key_from_title($title)) !== null) {
            $locked = !ms_user_can_access_module($hzl_mk, $hzl_db);
        }
        $color = hzl_service_color($title);
        $hzl_cards[] = [
            'title'   => $title,
            'label'   => $label !== '' ? $label : $title,   // what the tile shows; $title stays the key for icon, colour and description
            'link'    => $link,
            'group'   => $group,
            'desc'    => $description ?: hzl_service_description($title),
            'waiting' => $locked ? 0 : get_waiting_patients_count($sid),        // a locked service shows no patient figures
            'completed' => $locked ? 0 : get_completed_patients_count($sid),   // 23 Nov 2026: seen today
            'counted' => $sid !== null,   // a link with no service id has nothing to count
            'locked'  => $locked,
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
    hzl_service_card('EYE-CARE',         'care/worklist.php?service=3',           'clinic', '', 'EYE CARE');   // 7 Nov 2026: was OPHTHALMOLOGY (plus icon, "Medical service"); EYE-CARE carries the eye icon and description
    hzl_service_card('CPN',              'care/worklist.php?service=2',            'clinic');   // straight to the ANC worklist (13 Sep 2026)
    hzl_service_card('MATERNITY',        'care/worklist.php?service=5',           'clinic');   // straight to the maternity worklist (6 Oct 2026, module promoted)
    hzl_service_card('PCIME KIDS',       'care/worklist.php?service=7',           'clinic');
    // ARV triage card (old entry) replaced 2026-10-11 -- the ARV tile now opens the HIV Care module (hivcare/).
    // hzl_service_card('ARV',              'vitals/triage-consult.php?service=6',   'clinic');
    hzl_service_card('ARV',              'hivcare/sso_bridge.php',                'clinic', '', '', 6);
    // 15 Nov 2026: HIV prevention & care suite. Each tile opens its module and counts its queue by service name
    // (a centre without the service row, db/migrations/2026_11_15_services_hiv_prevention.sql, still gets the tile, uncounted).
    foreach ([['PrEP MANAGEMENT', 'prep/index.html', '%PrEP%'], ['HIV TESTING SERVICES', 'hts/index.html', '%HIV Testing%'], ['PEP MANAGEMENT', 'pep/index.html', '%Post%Exposure%'],
              ['DISCORDANT COUPLES', 'disco/index.html', '%Discordant%'], ['KEY POPULATION', 'kpop/index.html', '%Key Population%'],
              ['VMMC', 'vmmc/index.html', '%Circumcision%']] as $hzl_hp) {
        $hzl_hp_id = null;
        try {
            $hzl_hp_q = $pdo->prepare('SELECT id FROM services WHERE service LIKE ? LIMIT 1');
            $hzl_hp_q->execute([$hzl_hp[2]]);
            $hzl_hp_id = (int) $hzl_hp_q->fetchColumn() ?: null;
        } catch (Throwable $e) { /* uncounted tile */ }
        hzl_service_card($hzl_hp[0], $hzl_hp[1], 'clinic', '', '', $hzl_hp_id);
    }
    // PF triage card hidden 2026-09-05 — the FAMILY PLANNING tile below is the entry point.
    // hzl_service_card('PF',               'vitals/triage-consult.php?service=4',   'clinic');
    hzl_service_card('FAMILY PLANNING',  'fp/index.html',                         'clinic', '', '', 4);
    hzl_service_card('SURGERY',          'care/worklist.php?service=8',           'clinic');   // 2 Nov 2026: OPD-style worklist + opd/surgery.php (PLANS/12-surgery)
    hzl_service_card('DENTISTRY',        'care/worklist.php?service=9',           'clinic');
    // NCDs triage card hidden 22 Sep 2026 -- the HEARTS360 module (hearts360/) is the NCD
    // entry point now. It opens by direct link and signs in with this session.
    // hzl_service_card('NCDs',             'vitals/triage-consult.php?service=10',  'clinic');
    hzl_service_card('NCDs',             'hearts360/sso_bridge.php',              'clinic', '', '', 10);
    hzl_service_card('MENTAL HEALTH',    'care/worklist.php?service=11',          'clinic');
    // 17 Nov 2026: Breast & Cervical Cancer Screening — worklist → cancer/cancer-care.php
    require_once __DIR__ . '/app/models/cancer/CancerService.php';
    $hzl_cancer_id = null;
    try {
        $hzl_cancer_id = CancerService::id($pdo);
    } catch (Throwable $e) { /* tile still shown when id known; register may fail if 27 taken */
    }
    if ($hzl_cancer_id) {
        hzl_service_card('CANCER SCREENING', 'care/worklist.php?service=' . $hzl_cancer_id, 'clinic', 'Breast & Cervical Cancer Screening', 'CANCER SCREENING');
    }
    // 16 Oct 2026 (PLANS/09-nutrition D1): Nutrition is a queue service. Its id is read BY NAME from `services`
    // (app/models/nutrition/NutritionService.php), so the tile opens its worklist and counts who is waiting. A centre
    // whose catalogue has no NUTRITION row yet (app/api/nutrition/register_service.php adds it) gets the programme page.
    require_once __DIR__ . '/app/models/nutrition/NutritionService.php';
    $hzl_nut_id = null;
    try {
        $hzl_nut_id = NutritionService::id($pdo);
    } catch (Throwable $e) { /* falls back to the programme page */
    }
    hzl_service_card('NUTRITION', $hzl_nut_id ? 'care/worklist.php?service=' . $hzl_nut_id : 'care/nut-programme.php', 'clinic');
    // 29 Oct 2026 (PLANS/10-asrh): ASRH opens its registers page (IEC group sessions + individual counselling).
    // ?service= carries the ASRH id (read by name from `services`) so the waiting badge counts its queue; a centre
    // without the ASRH service row (db/migrations/2026_10_21_service_asrh.sql) still gets the registers, uncounted.
    require_once __DIR__ . '/app/models/asrh/AsrhModel.php';
    $hzl_asrh_id = null;
    try {
        $hzl_asrh_id = AsrhModel::serviceId($pdo);
    } catch (Throwable $e) { /* falls back to the uncounted link */
    }
    hzl_service_card('ASRH', $hzl_asrh_id ? 'care/asrh.php?service=' . $hzl_asrh_id : 'care/asrh.php', 'clinic');
    hzl_service_card('EMERGENCY',        'care/worklist.php?service=13',          'clinic');
    hzl_service_card('ULTRA-SOUND',      'care/worklist.php?service=14',          'other');   // 24 Nov 2026: same worklist + consultation page as the other services (was vitals/triage-consult.php)
    hzl_service_card('PHYSIOTHERAPY',    'care/worklist.php?service=15',          'other');
    // INTER-TRANSFER: hidden 16 Oct 2026 because it pointed at service id 18 (now NUTRITION). Back 6 Nov 2026 with its
    // own id, 20 (db/migrations/2026_11_06_service_inter_transfer.sql): the queue of patients another service sent
    // here through the "Internal transfer" tab. It opens the same OPD-style worklist as OPD ADULTS. (Not the TRANSFERS
    // tile below, which is the RHIE e-transfer / referral module.)
    hzl_service_card('INTER-TRANSFER',   'care/worklist.php?service=18',          'other', '', 'DOCTORS&SPECIALIST');   // 7 Nov 2026: shown as DOCTORS&SPECIALIST
    hzl_service_card('TRANSFERS',        'transfert/transfers_dashboard.php',     'other', 'View and analyse RHIE transfers', 'E-TRANSFERS');   // 7 Nov 2026: shown as E-TRANSFERS

    /* 13 Nov 2026: the E-TRANSFERS tile shows how many e-transfers (RHIE referrals) were made TODAY, whatever their status
       (referral.referral_date is today, deleted ones ignored). It is a count of activity, not a queue, so it is kept apart
       from "waiting" (amber, and not part of the "waiting now" total above). */
    $hzl_etr_pending = null;
    try {
        $hzl_etr_pending = (int) $pdo->query('SELECT COUNT(*) FROM referral WHERE deleted = 0 AND referral_date >= CURDATE() AND referral_date < CURDATE() + INTERVAL 1 DAY')->fetchColumn();
    } catch (Throwable $e) {
        $hzl_etr_pending = null;   // table missing on this centre: no number rather than a wrong one
    }
    /* 17 Nov 2026: the same tile also says how many of today's e-transfers reached RHIE (uploaded) and how many did not,
       counted exactly as the Transfers Dashboard does (TransferDashboardModel::getSummary: rhie_uploaded of total). */
    $hzl_etr_up = null; $hzl_etr_not = null;
    if ($hzl_etr_pending !== null) {
        try {
            require_once __DIR__ . '/transfert/models/TransferDashboardModel.php';
            $hzl_sum = (new TransferDashboardModel())->getSummary(date('Y-m-d'), date('Y-m-d'));
            $hzl_etr_up  = (int) ($hzl_sum['rhie_uploaded'] ?? 0);
            $hzl_etr_not = max(0, (int) ($hzl_sum['total'] ?? 0) - $hzl_etr_up);
        } catch (Throwable $e) {
            $hzl_etr_up = $hzl_etr_not = null;   // no split rather than a wrong one
        }
    }
    if ($hzl_etr_pending !== null) {
        foreach ($hzl_cards as &$hzl_c) {
            if ($hzl_c['title'] === 'TRANSFERS') { $hzl_c['badge'] = $hzl_etr_pending . ' today'; $hzl_c['etr_up'] = $hzl_etr_up; $hzl_c['etr_not'] = $hzl_etr_not; }
        }
        unset($hzl_c);
    }

    /* Summary across the whole board, so the first thing on screen answers
   "where are people waiting right now?" without reading 16 tiles. */
    $hzl_waiting_total = 0;
    $hzl_completed_total = 0;   // 23 Nov 2026
    $hzl_busy = [];
    foreach ($hzl_cards as $c) {
        $hzl_waiting_total += $c['waiting'];
        $hzl_completed_total += $c['completed'];
        if ($c['waiting'] > 0) $hzl_busy[] = $c;
    }
    usort($hzl_busy, function ($a, $b) {
        return $b['waiting'] - $a['waiting'];
    });

    /* Two groups, not three: 12 + 4 lays out as exactly three rows of six, which is
   what lets the whole board sit on one screen with nothing below the fold. */
    $hzl_groups = [
        'clinic' => ['Clinical services', 'Reception and triage lead here'],
        'other'  => ['Diagnostics, therapy and transfers', ''],
    ];

    $hzl_user = isset($_SESSION['name']) ? $_SESSION['name'] : '';
    $hzl_post = isset($_SESSION['post']) ? $_SESSION['post'] : '';
    $hzl_initials = $hzl_user !== '' ? strtoupper(substr(trim($hzl_user), 0, 1)) : '?';
    if (preg_match('/\s([A-Za-z])/', trim($hzl_user), $hzl_m)) $hzl_initials .= strtoupper($hzl_m[1]);

    /* 2026-09-26: "display it to this page too" - same profile-completeness
 * nudge as applicationsx.php's topbar (§19): tells the CURRENTLY LOGGED IN
 * user which of Phone/Email/Gender/License number/Qualification are still
 * blank on their own account (not Name/Role - both required, NOT NULL, at
 * account creation, so can't actually be blank for a session that exists).
 * A column that doesn't exist on this facility's DB (§15) counts as missing
 * exactly like one that's merely blank - the bug applicationsx.php's own
 * nudge hit and was fixed for (§19), carried over here from the start
 * rather than re-discovered. $hzl_missing stays empty (nudge hidden)
 * whenever nothing is missing OR the check itself fails.
 */
    $hzl_missing = [];
    if (!empty($_SESSION['user_id'])) {
        try {
            require_once __DIR__ . '/link2.php';
            $hzl_prof_pdo = (new Database())->connect();

            // contact (phone) is treated as always-present on this table, same
            // as UserRhieModel/myaccount.php already assume (§15) - the other
            // four are optional per-facility columns, so existence is checked
            // before use.
            $hzl_prof_labels = [
                'contact'            => 'Phone',
                'email'              => 'Email',
                'gender'             => 'Gender',
                'license_number'     => 'License number',
                'qualification_code' => 'Qualification',
            ];
            $hzl_prof_existing = [];
            foreach ($hzl_prof_labels as $hzl_col => $hzl_label) {
                if ($hzl_col === 'contact') {
                    $hzl_prof_existing[$hzl_col] = true;
                    continue;
                }
                $hzl_chk = $hzl_prof_pdo->prepare(
                    'SELECT COUNT(*) FROM information_schema.columns
                 WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
                );
                $hzl_chk->execute(['users', $hzl_col]);
                $hzl_prof_existing[$hzl_col] = (int) $hzl_chk->fetchColumn() > 0;
            }

            $hzl_prof_present_cols = array_keys(array_filter($hzl_prof_existing));
            $hzl_me = [];
            if ($hzl_prof_present_cols) {
                $hzl_prof_select = implode(', ', $hzl_prof_present_cols);
                $hzl_prof_row = $hzl_prof_pdo->prepare("SELECT {$hzl_prof_select} FROM users WHERE id = ?");
                $hzl_prof_row->execute([(int) $_SESSION['user_id']]);
                $hzl_me = $hzl_prof_row->fetch(PDO::FETCH_ASSOC) ?: [];
            }

            foreach ($hzl_prof_labels as $hzl_col => $hzl_label) {
                if (!$hzl_prof_existing[$hzl_col]) {
                    $hzl_missing[] = $hzl_label; // column doesn't exist on this facility's DB
                    continue;
                }
                $hzl_v = $hzl_me[$hzl_col] ?? null;
                if ($hzl_v === null || trim((string) $hzl_v) === '') {
                    $hzl_missing[] = $hzl_label; // column exists but is blank
                }
            }
        } catch (Throwable $e) {
            $hzl_missing = []; // unknown - say nothing rather than guess
        }
    }
    ?>

    <header class="hzl-topbar">
        <a href="applicationsx.php" class="hzl-brand">
            <img src="img/medisoft.jpeg" alt="Medisoft" class="hzl-logo">
        </a>
        <div class="hzl-head-text">
            <h1>Clinical Services</h1>
            <p><?= date('l, j F Y') ?></p>
        </div>
        <div class="hzl-spacer d-flex align-items-center justify-content-center">
            <?php if ($hzl_missing): ?>
                <!-- id="hzAcctNudge": clicking this opens the same My Account popup
             as the badge on the right (id="hzAcctBtn") - wired up in the
             small script right after account-modal.js loads, near the end
             of <body>, rather than duplicating account-modal.js's own
             click-handling logic here. -->
                <a href="care/myaccount.php" id="hzAcctNudge" class="hzl-profile-nudge" title="Click to view your account">
                    <i class="fas fa-exclamation-triangle"></i>
                    Your profile is missing: <?= htmlspecialchars(implode(', ', $hzl_missing)) ?>
                </a>
            <?php endif; ?>
        </div>
        <a href="kwivuza.php" target="_blank" rel="noopener" class="hzl-btn">Kwivuza</a>
        <a href="homex.php" class="hzl-icon-btn" title="Reception"><i class="fas fa-home"></i></a>
        <a href="applicationsx.php" class="hzl-icon-btn" title="All applications"><i class="fas fa-qrcode"></i></a>
        <?php if ($hzl_user !== ''): ?>
            <!-- 2026-09-25: was a link to the legacy userprofile.php?user=... page (a live
         IDOR - see MEDISOFT_CODEBASE_SKILL.md §15 - any logged-in user could view or
         rewrite any OTHER user's account just by editing that query string, since
         the target page never checks it against the session). Now opens the same
         safe, session-scoped "My Account" popup every other HEARTS-shell page uses
         instead: href points at care/myaccount.php (the real navigation target for
         a middle-click/ctrl-click/JS-less browser), and care/js/account-modal.js
         (loaded near the end of <body>) intercepts a plain click to open it in the
         hzAcctModal popup instead (an <iframe> at this same href, plus ?embed=1).
         Same fix already applied to applicationsx.php's identical-looking but
         separate badge - see §19. -->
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
                <b><?= $hzl_waiting_total ?></b>
                <span>waiting now<?= $hzl_waiting_total ? ' across ' . count($hzl_busy) . ' service' . (count($hzl_busy) === 1 ? '' : 's') : '' ?></span>
                <?php /* 23 Nov 2026: how many have already been seen today, beside the waiting figure */ ?>
                <b class="hzl-sum-done"><?= $hzl_completed_total ?></b>
                <span>completed today</span>
            </div>
            <div class="hzl-sum-list">
                <?php if ($hzl_busy): ?>
                    <?php foreach ($hzl_busy as $b): ?>
                        <a class="hzl-sum-chip" href="<?= htmlspecialchars($b['link']) ?>">
                            <?= htmlspecialchars($b['label']) ?><b><?= $b['waiting'] ?></b>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <span class="hzl-sum-none">No one is waiting in any service at the moment.</span>
                <?php endif; ?>
            </div>
            <label class="hzl-find">
                <svg viewBox="0 0 20 20" aria-hidden="true">
                    <circle cx="8.8" cy="8.8" r="5.4" />
                    <path d="m12.8 12.8 4 4" />
                </svg>
                <input type="search" id="hzlFind" placeholder="Find a service" autocomplete="off" spellcheck="false" aria-label="Find a service">
                <kbd id="hzlKbd">/</kbd>
            </label>
        </section>

        <div class="hzl-board">
            <?php foreach ($hzl_groups as $key => $meta): ?>
                <?php $rows = array_values(array_filter($hzl_cards, function ($c) use ($key) {
                    return $c['group'] === $key;
                })); ?>
                <?php if (!$rows) continue; ?>
                <section class="hzl-group" data-group="<?= htmlspecialchars($key) ?>">
                    <div class="hzl-group-head">
                        <h2><?= htmlspecialchars($meta[0]) ?></h2>
                        <?php if ($meta[1]): ?><span><?= htmlspecialchars($meta[1]) ?></span><?php endif; ?>
                    </div>
                    <div class="hzl-grid">
                        <?php foreach ($rows as $c): ?>
                            <a class="hzl-card<?= $c['waiting'] > 0 ? ' is-busy' : '' ?><?= !empty($c['locked']) ? ' is-locked' : '' ?>"
                                href="<?= !empty($c['locked']) ? '#' : htmlspecialchars($c['link']) ?>"
                                <?php if (!empty($c['locked'])): ?>aria-disabled="true" data-locked="<?= htmlspecialchars($c['label']) ?>" <?php endif; ?>
                                style="--c:<?= htmlspecialchars($c['color']) ?>;--c-bg:<?= htmlspecialchars($c['tint']) ?>;--c-bd:<?= htmlspecialchars($c['border']) ?>"
                                <?php /* A service reached by a direct link has no ?service= id,
                                so it is never counted. Nothing is printed on the card
                                either way -- a zero count prints nothing too -- so no
                                false claim is made; the tooltip is there for anyone
                                who wonders why this one never shows a number. */ ?>
                                <?php if (!empty($c['locked'])): ?>title="You do not have access to this service" <?php elseif (!$c['counted']): ?>title="Opens by direct link &mdash; no queue count here" <?php endif; ?>
                                data-find="<?= htmlspecialchars(strtolower($c['title'] . ' ' . $c['label'] . ' ' . $c['desc'])) ?>">
                                <span class="hzl-card-top">
                                    <span class="hzl-chip"><?= hzl_service_icon($c['title']) ?></span>
                                    <?php /* Nobody waiting prints nothing at all. A "0 waiting"
                                     pill would claim the queue was checked and found
                                     empty -- true for a service with an id, but not for
                                     one reached by a direct link, which is never counted.
                                     Showing nothing says the same thing for both, which
                                     is the only statement that holds. The footer names
                                     which services those are. */ ?>
                                    <span class="hzl-pills"><?php /* 23 Nov 2026: groups the pills on the right of the tile */ ?>
                                    <?php if (!empty($c['locked'])): ?><span class="hzl-lock"><svg viewBox="0 0 20 20" aria-hidden="true"><rect x="4.5" y="9" width="11" height="8" rx="1.6"/><path d="M7 9V6.6a3 3 0 0 1 6 0V9"/></svg>No access</span><?php endif; ?>
                                    <?php if ($c['waiting'] > 0): ?>
                                        <span class="hzl-wait"><i></i><?= $c['waiting'] ?> waiting</span>
                                    <?php elseif (!empty($c['badge'])): ?>
                                        <?php if (isset($c['etr_up']) && $c['etr_up'] !== null): ?><span class="hzl-count hzl-etr-up" title="Uploaded to RHIE today: <?= (int) $c['etr_up'] ?>">&#10003; <?= (int) $c['etr_up'] ?></span><span class="hzl-count hzl-etr-not" title="Not uploaded to RHIE today: <?= (int) $c['etr_not'] ?>">&#10007; <?= (int) $c['etr_not'] ?></span><?php endif; ?>
                                        <span class="hzl-count" title="E-transfers made today"><?= htmlspecialchars($c['badge']) ?></span>
                                    <?php endif; ?>
                                    <?php if ($c['completed'] > 0): ?>
                                        <span class="hzl-done" title="Seen and completed today: <?= (int) $c['completed'] ?>">&#10003; <?= (int) $c['completed'] ?> done</span>
                                    <?php endif; ?>
                                    </span>
                                </span>
                                <span class="hzl-name"><?= htmlspecialchars($c['label']) ?></span>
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
        function ($c) {
            return ucwords(strtolower($c['label']));
        },
        array_values(array_filter($hzl_cards, function ($c) {
            return !$c['counted'] && empty($c['locked']);
        }))
    );
    ?>
    <footer class="hzl-foot">
        <span class="hzl-foot-brand">Medisoft &middot; Clinical Services</span>
        <span class="hzl-foot-meta"><b><?= count($hzl_cards) ?></b> services</span>
        <?php if ($hzl_direct): ?>
            <span class="hzl-foot-note">
                <svg viewBox="0 0 20 20" aria-hidden="true">
                    <circle cx="10" cy="10" r="7.4" />
                    <path d="M10 6.6v4.4M10 13.4h.01" />
                </svg>
                <?= htmlspecialchars(implode(' and ', $hzl_direct)) ?> open by direct link &mdash; no live queue count.
            </span>
        <?php endif; ?>
    </footer>

    <script>
        (function() {
            'use strict';
            /* Filter the tiles as you type. Purely a view filter -- nothing is fetched
               and the counts above never move, so a supervisor's total does not change
               when someone searches. */
            var find = document.getElementById('hzlFind');
            var kbd = document.getElementById('hzlKbd');
            var none = document.getElementById('hzlNoMatch');
            if (!find) return;
            var cards = [].slice.call(document.querySelectorAll('.hzl-card'));
            var groups = [].slice.call(document.querySelectorAll('.hzl-group'));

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

    <!-- 2026-09-25: "My Account" popup, added to this page's own separate topbar
     (.hzl-*, independent from the shared HEARTS shell in care/sections/navbar.php)
     so its user badge (above) opens the same safe profile page instead of the
     vulnerable userprofile.php link it used before - see the badge comment above
     and MEDISOFT_CODEBASE_SKILL.md §15/§19. Reuses the exact same
     account-modal.js/.hz-acctmodal-* pair every other page's badge uses; nothing
     here is page-specific except the markup being inlined directly, since this
     page has no navbar.php include to hang it on. -->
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
    <script>
        // 2026-09-26: makes the "Your profile is missing: ..." nudge (id=hzAcctNudge,
        // in the topbar's .hzl-spacer gap) open the exact same My Account popup as
        // the account badge, instead of duplicating account-modal.js's open/close
        // logic here - it just forwards a click to the badge account-modal.js
        // already listens on. Same script as applicationsx.php's own copy (§19).
        (function() {
            'use strict';
            var nudge = document.getElementById('hzAcctNudge');
            var btn = document.getElementById('hzAcctBtn');
            if (!nudge || !btn) return;
            nudge.addEventListener('click', function(e) {
                if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
                e.preventDefault();
                btn.click();
            });
        })();
    </script>
<script>
/* 9 Dec 2026: a locked tile (Service Access) does not open; it says why */
(function () {
    var box = null, timer = null;
    function esc(t) { return String(t).replace(/[&<>"]/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]; }); }
    function show(name) {
        if (!box) {
            box = document.createElement('div');
            box.className = 'hzl-locked-msg'; box.setAttribute('role', 'alert');
            document.body.appendChild(box);
            box.addEventListener('click', function (e) { if (e.target.closest('button')) box.hidden = true; });
        }
        box.innerHTML = '<span>&#128274;</span><span>You don\'t have access to <b>' + esc(name) + '</b>. Ask an administrator to give you access (User Control &rarr; User Privileges).</span><button type="button" aria-label="Close">&times;</button>';
        box.hidden = false;
        clearTimeout(timer); timer = setTimeout(function () { box.hidden = true; }, 6000);
    }
    document.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('a[data-locked]');
        if (!a) return;
        e.preventDefault(); e.stopPropagation();
        show(a.getAttribute('data-locked'));
    }, true);
})();
</script>
</body>

</html>