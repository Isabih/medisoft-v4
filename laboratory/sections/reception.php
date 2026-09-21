<?php
/**
 * reception.php - the step before results: receive the patient in the lab.
 *
 * Shown in the workbench while the visit is still Pending. The technician
 * sees the requested examinations, marks the ones the lab cannot perform
 * (with a reason), then confirms "Receive and collect samples". Only after
 * that do the result fields appear.
 */
if (!function_exists('lab_reception_panel')) {
    function lab_reception_panel(mysqli $link, int $code, string $date, string $insu, int $service, string $pending, bool $locked): void
    {
        $tests = [];
        $st = $link->prepare("SELECT o.item, a.act, a.rhic, o.time, u.fullname
                              FROM orders o JOIN acts a ON a.act_id = o.item LEFT JOIN users u ON u.id = o.user
                              WHERE o.client_id = ? AND o.date = ? AND o.type = 'laboratoire' AND o.item NOT IN (234, 288) AND COALESCE(o.deleted, 0) = 0
                              ORDER BY o.time ASC");
        if ($st) {
            $st->bind_param('is', $code, $date); $st->execute();
            $res = $st->get_result();
            while ($r = $res->fetch_assoc()) $tests[] = $r;
            $st->close();
        }
        $reasons = lab_reject_reasons();
        $openUrl = 'laboratory.php?' . http_build_query(['code' => $code, 'date' => $date, 'service' => $service, 'insu' => $insu, 'pending' => $pending, 'open' => 1]);
?>
  <div class="lab-reception" id="labReception" data-code="<?= $code ?>" data-date="<?= lab_h($date) ?>" data-open="<?= lab_h($openUrl) ?>">
    <?php if ($locked): ?>
    <div class="protocol-banner warn lab-lock">
      <span class="h-icon" data-icon="lock"></span>
      <div><b>Private patient, laboratory services not paid</b><span>The samples can be received, but no result can be entered until the cashier confirms payment.</span></div>
    </div>
    <?php endif; ?>

    <div class="lab-list-head">
      <div class="section-title" style="margin:0"><span>Requested examinations</span><span class="lab-count badge b-neutral"><?= count($tests) ?></span></div>
      <span class="muted small">Confirm what the lab will perform. Anything the lab cannot do is rejected here, with the reason.</span>
    </div>

    <?php if (!$tests): ?>
      <div class="empty-state-small"><span class="h-icon" data-icon="inbox"></span> No examination is requested for this visit.</div>
    <?php else: ?>
    <div class="lab-rcv-list">
      <?php foreach ($tests as $t): $id = (int) $t['item']; ?>
      <div class="lab-rcv-row" data-exam="<?= $id ?>">
        <div class="lab-rcv-exam">
          <div class="lab-exam-name"><?= lab_h($t['act']) ?></div>
          <div class="lab-exam-meta">
            <?php if (!empty($t['rhic'])): ?><span class="mono"><?= lab_h($t['rhic']) ?></span><?php endif; ?>
            <?php if (!empty($t['fullname'])): ?><span>requested by <?= lab_h($t['fullname']) ?></span><?php endif; ?>
            <?php if (!empty($t['time'])): ?><span><?= date('H:i', strtotime($t['time'])) ?></span><?php endif; ?>
          </div>
        </div>
        <div class="lab-rcv-choice seg-tabs" data-tabs="rcv<?= $id ?>">
          <button type="button" class="seg-tab active" data-value="perform">Perform</button>
          <button type="button" class="seg-tab" data-value="reject">Reject</button>
        </div>
        <div class="lab-rcv-why" hidden>
          <select class="lab-rcv-reason" aria-label="Reason">
            <option value="">Reason</option>
            <?php foreach ($reasons as $k => $label): ?><option value="<?= $k ?>"><?= lab_h($label) ?></option><?php endforeach; ?>
          </select>
          <input type="text" class="lab-rcv-note" maxlength="250" placeholder="Note (required for Other)">
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="lab-rcv-foot">
      <span class="muted small" id="labRcvSummary"><?= count($tests) ?> to perform</span>
      <button type="button" class="btn btn-primary" id="labReceive"><span class="h-icon" data-icon="check"></span> Receive and collect samples</button>
    </div>
    <?php endif; ?>
  </div>
<?php
    }
}
