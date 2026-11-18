<?php
/* sections/worklist-tabs.php — the maternity worklist's three tabs, shared by worklist.php?service=5
   (Today's queue) and maternity-followup.php (Expected deliveries · Postnatal checks, chosen by #hash).
   $hz_wl_tab: 'queue' | 'expected' | 'pnc'. On the follow-up page js/mat-dash.js re-marks the tab
   when the hash changes. 6 Oct 2026 (three flat tabs — Festus). */
$hz_wl_tab = $hz_wl_tab ?? 'queue';
$hz_wl_tabs = [
    ['queue',    'worklist.php?service=5',        "Today's queue",
     '<path d="M7.2 4.5H5.5A1.5 1.5 0 0 0 4 6v9.5A1.5 1.5 0 0 0 5.5 17h9a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5h-1.7"/><rect x="7.2" y="3" width="5.6" height="3" rx="1"/><path d="m6.9 10 1.2 1.2L10.6 8.7"/><path d="m6.9 13.8 1.2 1.2 2.5-2.5"/>'],
    ['expected', 'maternity-followup.php#expected', 'Expected deliveries',
     '<rect x="3.5" y="4.5" width="13" height="12" rx="1.5"/><path d="M3.5 8.5h13M7 3v3M13 3v3"/><path d="m7.2 12.4 1.6 1.6 3.6-3.6"/>'],
    ['pnc',      'maternity-followup.php#pnc',      'Postnatal checks',
     '<circle cx="10" cy="10" r="6.5"/><path d="M10 6.5V10l2.4 1.6"/>'],
];
?>
<div class="hz-pagetabs" id="hzWlTabs" role="tablist" aria-label="Maternity worklist">
    <?php foreach ($hz_wl_tabs as [$k, $href, $label, $ico]): $on = $hz_wl_tab === $k; ?>
    <a class="hz-pagetab<?= $on ? ' is-on' : '' ?>" data-wl="<?= $k ?>" href="<?= $href ?>"<?= $on ? ' aria-current="page"' : '' ?>>
        <svg viewBox="0 0 20 20" aria-hidden="true"><?= $ico ?></svg> <?= $label ?><?php if ($k !== 'queue'): ?> <span class="hz-pagetab-n" data-wln="<?= $k ?>"></span><?php endif; ?>
    </a>
    <?php endforeach; ?>
</div>
