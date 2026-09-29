<?php
/**
 * reception/sections/waiting-list-button.php — the one Waiting List button,
 * with today's live count (#hzWaitCount, filled by
 * reception/sections/waiting-list.php). Included wherever the Waiting List is
 * offered (Reception -> BILLING, Billing's Rapid Entry header), together with
 * that component.
 *
 * Optional: set $hz_wl_btn_class before including to fit the surrounding
 * toolbar (default "hz-btn").
 */
$hz_wl_btn_class = $hz_wl_btn_class ?? 'hz-btn';
?>
<button type="button" class="<?= htmlspecialchars($hz_wl_btn_class) ?>" data-modal-open="#waitingListModal" aria-haspopup="dialog" aria-describedby="hzWaitCount">
  <i class="fas fa-hourglass-half"></i> Waiting List
  <span id="hzWaitCount" class="hz-badge hz-badge-info" title="Loading today's waiting list" aria-live="polite">&hellip;</span>
</button>
