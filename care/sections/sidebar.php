<?php
// Left navigation for every HEARTS page (PCIME, OPD adults and siblings, CPN) -- moved
// from pcmi/sections/ to care/sections/ on 13 Sep 2026. The worklist is one page per
// service (worklist.php?service=N). A page that sets $hz_wl (worklist.php does)
// gets its own title and worklist link; every other page keeps the PCIME menu.

$hz_page = basename($_SERVER['SCRIPT_NAME']);
// path from the current page to care/ ('' on the care pages, '../care/' from opd/, cpn/, pcmi/). $hz_pcmi is the old name.
$hz_shell = isset($hz_shell) ? $hz_shell : (isset($hz_pcmi) ? $hz_pcmi : '');
$hz_pcmi = $hz_shell;
$hz_sb_adult = isset($hz_adult) && $hz_adult;
// CPN / antenatal: its own brand, and a worklist link the page supplies ($hz_wl_link).
// The ANC worklist is a separate build the CPN page already uses; Reports stay off
// here until the ANC HMIS section is settled.
$hz_sb_anc = isset($hz_anc) && $hz_anc;
// Maternity (service 5): its own brand and worklist link; Reports off until the maternity HMIS section is settled.
$hz_sb_maternity = isset($hz_maternity) && $hz_maternity;
if ($hz_sb_maternity) {
    $hz_sb_brand = 'Maternity';
    $hz_sb_link  = isset($hz_wl_link) ? $hz_wl_link : ($hz_pcmi . 'worklist.php?service=5');
    $hz_sb_title = isset($hz_wl['title']) ? $hz_wl['title'] : 'Maternity worklist';
} elseif ($hz_sb_anc) {
    $hz_sb_brand = 'CPN';
    $hz_sb_link  = isset($hz_wl_link) ? $hz_wl_link : ($hz_pcmi . 'worklist.php?service=2');
    $hz_sb_title = isset($hz_wl['title']) ? $hz_wl['title'] : 'ANC worklist';
} else {
    $hz_sb_brand = $hz_sb_adult ? 'OPD' : 'PCIME';
    $hz_sb_link  = $hz_pcmi . ($hz_sb_adult ? 'worklist.php?service=' . (int) $service : 'worklist.php?service=7');
    $hz_sb_title = $hz_sb_adult && isset($hz_wl['title']) ? $hz_wl['title'] : 'IMCI worklist';
}
?>
<aside class="hz-sidebar">
    <div class="hz-brand">
        <img src="../img/logo.png" alt="Medisoft">
        <span><?= htmlspecialchars($hz_sb_brand) ?></span>
    </div>

    <div class="hz-menu-label">Worklist</div>
    <ul class="hz-nav">
        <li>
            <a href="<?= htmlspecialchars($hz_sb_link) ?>" class="<?= $hz_page === 'worklist.php' ? 'active' : '' ?>">
                <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M7.2 4.5H5.5A1.5 1.5 0 0 0 4 6v9.5A1.5 1.5 0 0 0 5.5 17h9a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5h-1.7"/><rect x="7.2" y="3" width="5.6" height="3" rx="1"/><path d="m6.9 10 1.2 1.2L10.6 8.7"/><path d="M12.4 10.6h1.2"/><path d="m6.9 13.8 1.2 1.2 2.5-2.5"/><path d="M12.4 14.4h1.2"/></svg> <?= htmlspecialchars($hz_sb_title) ?>
            </a>
        </li>
    </ul>

    <?php /* reports.php takes the same ?service= as the worklist: PCIME register and
             HMIS Section III for service 7, OPD register and HMIS Section II for the adult queues.
             CPN's HMIS section is not settled yet, so no Reports link is shown for ANC. */
    if (!$hz_sb_anc && !$hz_sb_maternity):
          $hz_sb_reports = $hz_pcmi . 'reports.php' . ($hz_sb_adult ? '?service=' . (int) $service : ''); ?>
    <div class="hz-menu-label">Reports</div>
    <ul class="hz-nav">
        <li>
            <a href="<?= htmlspecialchars($hz_sb_reports) ?>" class="<?= $hz_page === 'reports.php' ? 'active' : '' ?>">
                <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M4.5 15.5V9M8.5 15.5V4.5M12.5 15.5v-4M16.5 15.5V7.5"/><path d="M3 17.2h14"/></svg> Reports
            </a>
        </li>
    </ul>
    <?php endif; ?>

    <div class="hz-menu-label">Links</div>
    <ul class="hz-nav">
        <li><a href="../kwivuza.php" target="_blank"><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M11.2 4.2h4.6v4.6"/><path d="M15.8 4.2 9.6 10.4"/><path d="M13.6 11.8v3.4a1.5 1.5 0 0 1-1.5 1.5H5.3a1.5 1.5 0 0 1-1.5-1.5V8.4a1.5 1.5 0 0 1 1.5-1.5h3.4"/></svg> Kwivuza</a></li>
    </ul>

    <div class="hz-sidebar-foot">Medisoft &middot; Dynasoft Ltd.</div>
</aside>
