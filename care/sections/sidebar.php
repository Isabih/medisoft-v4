<?php
/**
 * care/sections/sidebar.php — the left navigation of every HEARTS page (PCIME, OPD adults and the
 * services that share opd-adult.php, CPN / antenatal, Maternity). Moved from pcmi/sections/ on
 * 13 Sep 2026; one data-driven <aside> since the code quality pass of 7 Oct 2026 (it was three copies).
 *
 * The page that includes it says which module it belongs to:
 *   $hz_maternity = true   Maternity menu  : Worklist · Dashboard · Register & reports  (+ Clinical services, Reception, Kwivuza)
 *   $hz_anc = true         Antenatal menu  : Worklist · Dashboard · Appointments · Register & reports  (+ the same links)
 *   $hz_adult = true       OPD menu        : <service> worklist · Reports  (+ Kwivuza)        — needs $service
 *   $hz_asrh = true        ASRH menu       : Today's queue · Overview · IEC · Counselling · Monthly report · Daily register
 *                          (also on the adult pages of service 19)
 *   (none)                 PCIME menu      : IMCI worklist · Reports  (+ Kwivuza)
 * Optional: $hz_shell = path from the page to care/ ('' on the care pages, '../care/' from opd/, cpn/, pcmi/;
 * $hz_pcmi is the old name), $hz_wl_link = the worklist URL the page wants, $hz_wl['title'] = its label.
 * Reads: nothing from the database. Writes: nothing.
 */

$hz_page  = basename($_SERVER['SCRIPT_NAME']);
$hz_shell = isset($hz_shell) ? $hz_shell : (isset($hz_pcmi) ? $hz_pcmi : '');
$hz_pcmi  = $hz_shell;   // old name, still read by a few pages
$hz_sb_adult     = isset($hz_adult) && $hz_adult;
$hz_sb_anc       = isset($hz_anc) && $hz_anc;
$hz_sb_maternity = isset($hz_maternity) && $hz_maternity;
/* Nutrition (PLANS/09-nutrition): its own pages ($hz_nutrition) and its queue / consultation page (an adult-page
   service whose id is read by name, hz_is_nutrition_service) share one menu. */
$hz_sb_nut_id    = function_exists('hz_nutrition_service_id') ? hz_nutrition_service_id() : null;
$hz_sb_nutrition = (isset($hz_nutrition) && $hz_nutrition) || ($hz_sb_adult && $hz_sb_nut_id !== null && (int) $service === $hz_sb_nut_id);

/* ASRH (PLANS/10-asrh): its registers page ($hz_asrh) and its queue / consultation page (adult-page service 19,
   db/migrations/2026_10_21_service_asrh.sql) share one menu. */
$hz_sb_asrh = (isset($hz_asrh) && $hz_asrh) || ($hz_sb_adult && isset($service) && (int) $service === 19);

/* ---- the menu, per module ---------------------------------------------------------------- */
if ($hz_sb_asrh) {                // 29 Oct 2026: ASRH IEC group + individual counselling registers
    $hz_sb_asrh_id = isset($service) && (int) $service > 0 ? (int) $service : 19;
    $hz_sb = [
        'brand'    => 'ASRH',
        'sections' => [[
            'label' => 'ASRH', 'id' => 'hzAsrhNav',
            'items' => [
                ['href' => $hz_pcmi . 'worklist.php?service=' . $hz_sb_asrh_id, 'icon' => 'worklist', 'text' => 'Today&rsquo;s queue', 'active' => $hz_page === 'worklist.php' || $hz_page === 'opd-adult.php'],
                ['href' => $hz_pcmi . 'asrh.php',                  'icon' => 'dashboard', 'text' => 'Overview',               'active' => $hz_page === 'asrh.php' && (($_GET['tab'] ?? 'overview') === 'overview')],
                ['href' => $hz_pcmi . 'asrh.php?tab=iec',          'icon' => 'calendar',  'text' => 'IEC group sessions',     'active' => $hz_page === 'asrh.php' && ($_GET['tab'] ?? '') === 'iec'],
                ['href' => $hz_pcmi . 'asrh.php?tab=counselling',  'icon' => 'person',    'text' => 'Individual counselling', 'active' => $hz_page === 'asrh.php' && ($_GET['tab'] ?? '') === 'counselling'],
                ['href' => $hz_pcmi . 'asrh.php?tab=report',       'icon' => 'report',    'text' => 'Monthly report',         'active' => $hz_page === 'asrh.php' && ($_GET['tab'] ?? '') === 'report'],
                ['href' => $hz_pcmi . 'reports.php?service=' . $hz_sb_asrh_id, 'icon' => 'report', 'text' => 'Daily register', 'active' => $hz_page === 'reports.php'],
            ],
        ]],
        'links' => ['services', 'reception', 'kwivuza'],
    ];
} elseif ($hz_sb_nutrition) {           // 15-16 Oct 2026: the nutrition programme (PLANS/09-nutrition, Phase 3)
    $hz_sb_items = $hz_sb_nut_id !== null
        ? [['href' => $hz_pcmi . 'worklist.php?service=' . $hz_sb_nut_id, 'icon' => 'worklist', 'text' => 'Today&rsquo;s queue', 'active' => $hz_page === 'worklist.php' || $hz_page === 'opd-adult.php']]
        : [];
    $hz_sb = [
        'brand'    => 'Nutrition',
        'sections' => [[
            'label' => 'Nutrition', 'id' => 'hzNutNav',
            'items' => array_merge($hz_sb_items, [
                ['href' => $hz_pcmi . 'nut-programme.php', 'icon' => 'calendar',  'text' => 'Programme',              'active' => in_array($hz_page, ['nut-programme.php', 'nut-patient.php'], true)],
                ['href' => $hz_pcmi . 'nut-growth.php',    'icon' => 'dashboard', 'text' => 'Growth monitoring',      'active' => $hz_page === 'nut-growth.php'],
                ['href' => $hz_pcmi . 'nut-reports.php',   'icon' => 'report',    'text' => 'Register &amp; reports', 'active' => $hz_page === 'nut-reports.php'],
            ], $hz_sb_nut_id !== null ? [   // the shell's daily register of the queue, as every adult queue has
                ['href' => $hz_pcmi . 'reports.php?service=' . $hz_sb_nut_id, 'icon' => 'report', 'text' => 'Daily register', 'active' => $hz_page === 'reports.php'],
            ] : []),
        ]],
        'links' => ['services', 'reception', 'kwivuza'],
    ];
} elseif ($hz_sb_maternity) {           // 6 Oct 2026: one Maternity menu, one page per job (Festus)
    $hz_sb_link = isset($hz_wl_link) ? $hz_wl_link : ($hz_pcmi . 'worklist.php?service=5');
    $hz_sb = [
        'brand'    => 'Maternity',
        'sections' => [[
            'label' => 'Maternity', 'id' => 'hzMatNav',
            'items' => [
                ['href' => $hz_sb_link,                         'icon' => 'worklist',  'text' => 'Worklist',               'active' => in_array($hz_page, ['worklist.php', 'maternity-followup.php'], true)],
                ['href' => $hz_pcmi . 'maternity-dashboard.php', 'icon' => 'dashboard', 'text' => 'Dashboard',              'active' => $hz_page === 'maternity-dashboard.php'],
                ['href' => $hz_pcmi . 'maternity-reports.php',   'icon' => 'report',    'text' => 'Register &amp; reports', 'active' => $hz_page === 'maternity-reports.php'],
            ],
        ]],
        'links' => ['services', 'reception', 'kwivuza'],
    ];
} elseif ($hz_sb_anc) {           // 6 Oct 2026: the ANC menu after the reference app (localhost/anc) was merged
    $hz_sb_link = isset($hz_wl_link) ? $hz_wl_link : ($hz_pcmi . 'worklist.php?service=2');
    $hz_sb = [
        'brand'    => 'CPN',
        'sections' => [[
            'label' => 'Antenatal care', 'id' => 'hzAncNav',
            'items' => [
                ['href' => $hz_sb_link,                           'icon' => 'worklist',  'text' => 'Worklist',               'active' => $hz_page === 'worklist.php'],
                ['href' => $hz_pcmi . 'anc-dashboard.php',    'icon' => 'dashboard', 'text' => 'Dashboard',              'active' => $hz_page === 'anc-dashboard.php'],
                ['href' => $hz_pcmi . 'anc-appointments.php', 'icon' => 'calendar',  'text' => 'Appointments',           'active' => $hz_page === 'anc-appointments.php'],
                ['href' => $hz_pcmi . 'anc-vaccinations.php', 'icon' => 'person', 'text' => 'Vaccinations', 'active' => $hz_page === 'anc-vaccinations.php'],
                ['href' => $hz_pcmi . 'anc-reports.php',      'icon' => 'report',    'text' => 'Register &amp; reports', 'active' => $hz_page === 'anc-reports.php'],
            ],
        ]],
        'links' => ['services', 'reception', 'kwivuza'],
    ];
} else {                          // OPD adults (and siblings) or PCIME: worklist + reports.php with the same ?service=
    $hz_sb_link  = $hz_pcmi . ($hz_sb_adult ? 'worklist.php?service=' . (int) $service : 'worklist.php?service=7');
    /* 7 Nov 2026: the brand names the service on screen (Inter-transfer, OPD Adults, Dentistry...) instead of a fixed "OPD" */
    $hz_sb_svc = 'OPD';
    if (isset($hz_svc_pretty) && trim((string) $hz_svc_pretty) !== '') $hz_sb_svc = trim((string) $hz_svc_pretty);
    elseif (isset($hz_svc_label) && trim((string) $hz_svc_label) !== '') $hz_sb_svc = str_replace('Opd', 'OPD', ucwords(strtolower(trim((string) $hz_svc_label))));
    $hz_sb_title = $hz_sb_adult && isset($hz_wl['title']) ? $hz_wl['title'] : 'IMCI worklist';
    $hz_sb = [
        'brand'    => $hz_sb_adult ? $hz_sb_svc : 'PCIME',
        'sections' => [
            ['label' => 'Worklist', 'id' => null, 'items' => [
                ['href' => $hz_sb_link, 'icon' => 'worklist', 'text' => htmlspecialchars($hz_sb_title), 'active' => $hz_page === 'worklist.php'],
            ]],
            ['label' => 'Reports', 'id' => null, 'items' => [
                ['href' => $hz_pcmi . 'reports.php' . ($hz_sb_adult ? '?service=' . (int) $service : ''), 'icon' => 'dashboard', 'text' => 'Reports', 'active' => $hz_page === 'reports.php'],
            ]],
        ],
        'links' => ['kwivuza'],
    ];
    /* Dentistry (14 Oct 2026): the read-only tariff gap list for management (PLANS/08-dental §2.2, D1) */
    if ($hz_sb_adult && function_exists('hz_is_dental_service') && hz_is_dental_service($service)) {
        $hz_sb['sections'][1]['items'][] = ['href' => $hz_pcmi . 'dn-tarif-gap.php?service=' . (int) $service, 'icon' => 'report',
            'text' => 'Dental tariff gap', 'active' => $hz_page === 'dn-tarif-gap.php'];
    }
    /* Physiotherapy (18 Dec 2026): its own pages under the worklist (care/physio.php ?tab=...) */
    if ($hz_sb_adult && function_exists('hz_is_physio_service') && hz_is_physio_service($service)) {
        $hz_sb_ptab = $hz_page === 'physio.php' ? ($_GET['tab'] ?? 'dashboard') : '';
        /* Dashboard first, above the worklist */
        array_unshift($hz_sb['sections'][0]['items'], ['href' => $hz_pcmi . 'physio.php?tab=dashboard&service=' . (int) $service, 'icon' => 'dashboard',
            'text' => 'Dashboard', 'active' => $hz_sb_ptab === 'dashboard']);
        foreach ([['calendar', 'calendar', 'Calendar'], ['followup', 'person', 'Follow-up'],
                  ['appointments', 'report', 'Appointment report'], ['daily', 'report', 'Daily activity report'], ['settings', 'grid', 'Settings']] as $hz_sb_p) {
            $hz_sb['sections'][0]['items'][] = ['href' => $hz_pcmi . 'physio.php?tab=' . $hz_sb_p[0] . '&service=' . (int) $service, 'icon' => $hz_sb_p[1],
                'text' => $hz_sb_p[2], 'active' => $hz_sb_ptab === $hz_sb_p[0]];
        }
    }
}

if (empty($hz_ipd_nav)) {
    $hz_sb['sections'][0]['items'][] = [
        'href' => $hz_pcmi . 'ipd-census.php', 'icon' => 'worklist',
        'text' => 'Inpatient census', 'active' => $hz_page === 'ipd-census.php',
    ];
}

/* ---- the icons (20×20 line icons from css/hearts.css .hz-nav svg) and the links out --------- */
$hz_sb_icons = [
    'worklist'  => '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M7.2 4.5H5.5A1.5 1.5 0 0 0 4 6v9.5A1.5 1.5 0 0 0 5.5 17h9a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5h-1.7"/><rect x="7.2" y="3" width="5.6" height="3" rx="1"/><path d="m6.9 10 1.2 1.2L10.6 8.7"/><path d="M12.4 10.6h1.2"/><path d="m6.9 13.8 1.2 1.2 2.5-2.5"/><path d="M12.4 14.4h1.2"/></svg>',
    'dashboard' => '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M4.5 15.5V9M8.5 15.5V4.5M12.5 15.5v-4M16.5 15.5V7.5"/><path d="M3 17.2h14"/></svg>',
    'calendar'  => '<svg viewBox="0 0 20 20" aria-hidden="true"><rect x="3.5" y="4.5" width="13" height="12" rx="1.5"/><path d="M3.5 8.5h13M7 3v3M13 3v3"/><path d="m7.2 12.4 1.6 1.6 3.6-3.6"/></svg>',
    'report'    => '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M5.5 3h6.2L16 7.3V17H5.5z"/><path d="M11.5 3v4.5H16"/><path d="M7.5 11h5M7.5 13.8h5"/></svg>',
    'grid'      => '<svg viewBox="0 0 20 20" aria-hidden="true"><rect x="3.5" y="3.5" width="5.5" height="5.5" rx="1"/><rect x="11" y="3.5" width="5.5" height="5.5" rx="1"/><rect x="3.5" y="11" width="5.5" height="5.5" rx="1"/><rect x="11" y="11" width="5.5" height="5.5" rx="1"/></svg>',
    'person'    => '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M10 3.2a2.3 2.3 0 1 0 0 4.6 2.3 2.3 0 0 0 0-4.6M5.4 17v-2.6A4.6 4.6 0 0 1 10 9.8a4.6 4.6 0 0 1 4.6 4.6V17"/><path d="M14.5 6.5h3M16 5v3"/></svg>',
    'external'  => '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M11.2 4.2h4.6v4.6"/><path d="M15.8 4.2 9.6 10.4"/><path d="M13.6 11.8v3.4a1.5 1.5 0 0 1-1.5 1.5H5.3a1.5 1.5 0 0 1-1.5-1.5V8.4a1.5 1.5 0 0 1 1.5-1.5h3.4"/></svg>',
];
$hz_sb_links = [   // the host pages every module links out to (paths are from the module folder, a sibling of care/)
    'services'  => ['href' => '../applications1x.php', 'icon' => 'grid',     'text' => 'Clinical services', 'blank' => false],
    'reception' => ['href' => '../homex.php',          'icon' => 'person',   'text' => 'Reception',         'blank' => false],
    'kwivuza'   => ['href' => '../kwivuza.php',        'icon' => 'external', 'text' => 'Kwivuza',           'blank' => true],
];
?>
<aside class="hz-sidebar">
    <div class="hz-brand">
        <img src="../img/logo.png" alt="Medisoft">
        <span title="<?= htmlspecialchars($hz_sb['brand']) ?>"><?= htmlspecialchars($hz_sb['brand']) ?></span>
    </div>

<?php foreach ($hz_sb['sections'] as $hz_sb_sec): ?>
    <div class="hz-menu-label"><?= $hz_sb_sec['label'] ?></div>
    <ul class="hz-nav"<?= $hz_sb_sec['id'] ? ' id="' . $hz_sb_sec['id'] . '"' : '' ?>>
<?php foreach ($hz_sb_sec['items'] as $hz_sb_it): ?>
        <li>
            <a href="<?= htmlspecialchars($hz_sb_it['href']) ?>" class="<?= $hz_sb_it['active'] ? 'active' : '' ?>">
                <?= $hz_sb_icons[$hz_sb_it['icon']] ?> <?= $hz_sb_it['text'] . "\n" ?>
            </a>
        </li>
<?php endforeach; ?>
    </ul>

<?php endforeach; ?>
    <div class="hz-menu-label">Links</div>
    <ul class="hz-nav">
<?php foreach ($hz_sb['links'] as $hz_sb_k): $hz_sb_l = $hz_sb_links[$hz_sb_k]; ?>
        <li><a href="<?= $hz_sb_l['href'] ?>"<?= $hz_sb_l['blank'] ? ' target="_blank"' : '' ?>><?= $hz_sb_icons[$hz_sb_l['icon']] ?> <?= $hz_sb_l['text'] ?></a></li>
<?php endforeach; ?>
    </ul>

    <div class="hz-sidebar-foot">Medisoft &middot; Dynasoft Ltd.<?php require_once __DIR__ . '/../../config/facility_name.php'; echo medisoft_facility_foot_html('yellow'); /* 17 Dec 2026 */ ?></div>
</aside>
