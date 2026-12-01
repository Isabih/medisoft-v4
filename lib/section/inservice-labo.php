<?php
/* Laboratory worklist - the patients with a laboratory order on the listed day.
   Status per visit (see laboratory/php/lab_status.php):
     pending     ordered, not yet received in the lab
     progress    received and samples collected (explicit), or a result already saved
     completed   visit completed (orders.discharge = 2)
     rejected    rejected by the lab, with a reason
   The per-row form (Open) is unchanged; filtering is done on the client. */

require_once __DIR__ . '/../../laboratory/php/laboratory_payment_guard.php';
require_once __DIR__ . '/../../laboratory/php/lab_view_helpers.php';
require_once __DIR__ . '/../../laboratory/php/lab_status.php';

$paidCandidates = [
  __DIR__ . '/php/manage_pointage.php',
  __DIR__ . '/../php/manage_pointage.php',
  __DIR__ . '/../pharmacy/php/manage_pointage.php',
  __DIR__ . '/../../pharmacy/php/manage_pointage.php',
];

foreach ($paidCandidates as $f) {
  if (file_exists($f)) {
    require_once $f;
    break;
  }
}

if (!function_exists('isPrive')) {
  function isPrive($insu)
  {
    return strtoupper(trim((string)$insu)) === 'PRIVE';
  }
}

$selectedCode = isset($selectedCode) ? (int) $selectedCode : 0;
$today = date('Y-m-d');
$date = isset($queueDay) ? lab_date($queueDay) : $today;   // the day being listed
$isToday = ($date === $today);
$queueLimit = 300;

/* One row per patient: what was ordered, what has a result, whether the visit is closed. */
$queueSql = "SELECT t.client_id, t.date, t.service, t.last_time, t.ordered, t.results, t.min_discharge,
                    p.beneficiary, ip.categorie, i.insurance
             FROM (
               SELECT o.client_id, o.date, MAX(o.service) AS service, MAX(o.time) AS last_time,
                      COUNT(*) AS ordered, MIN(COALESCE(o.discharge, 0)) AS min_discharge,
                      (SELECT COUNT(*) FROM lab_results r
                        WHERE r.client_id = o.client_id AND r.date = o.date
                          AND (COALESCE(r.pos_neg_result, '') <> '' OR COALESCE(r.comment, '') <> '')) AS results
               FROM orders o
               WHERE o.date = ? AND o.type = 'laboratoire' AND o.item NOT IN (288)
               GROUP BY o.client_id, o.date
             ) t
             JOIN patients p ON p.patient_id = t.client_id
             LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
             LEFT JOIN insurances i ON ip.insu_id = i.id
             ORDER BY t.last_time ASC
             LIMIT $queueLimit";

$queueRows = [];
$stmt = $link->prepare($queueSql);
if (!$stmt) {
  die('Could not get data: ' . mysqli_error($link));
}
$stmt->bind_param('s', $date);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) {
  $queueRows[] = $r;
}
$stmt->close();

/* Explicit statuses logged by the lab (received per visit, rejected per test), then the derived status per row. */
$ready = lab_status_ensure($link);
$statusLog = $ready ? lab_status_map($link, $date) : [];
$rejectedMap = $ready ? lab_status_rejected_map($link, $date) : [];
$order = ['pending' => 0, 'progress' => 1, 'rejected' => 2, 'completed' => 3];
foreach ($queueRows as $k => $r) {
  $log = $statusLog[(int) $r['client_id']] ?? null;
  $rej = $rejectedMap[(int) $r['client_id']] ?? 0;
  $queueRows[$k]['status'] = lab_status_derive($log, (int) $r['min_discharge'] === 2, (int) $r['results'], $rej, (int) $r['ordered']);
  $queueRows[$k]['log'] = $log;
  $queueRows[$k]['rejected'] = $rej;
}
usort($queueRows, function ($a, $b) use ($order) {
  return ($order[$a['status']] <=> $order[$b['status']]) ?: strcmp((string) $a['last_time'], (string) $b['last_time']);
});

$counts = ['pending' => 0, 'progress' => 0, 'completed' => 0, 'rejected' => 0];
foreach ($queueRows as $r) {
  $counts[$r['status']]++;
}
$queueAll = count($queueRows);
/* Sidebar badge always means today's open work, whatever day is listed. */
if ($isToday) {
  $total_records = $counts['pending'] + $counts['progress'];
} else {
  $total_records = 0;
  $ts = $link->prepare("SELECT COUNT(DISTINCT client_id) FROM orders WHERE date = ? AND type = 'laboratoire' AND item NOT IN (288) AND COALESCE(discharge, 0) <> 2");
  if ($ts) { $ts->bind_param('s', $today); $ts->execute(); $ts->bind_result($total_records); $ts->fetch(); $ts->close(); }
  $total_records = (int) $total_records;
}

$services = [
  1 => 'OPD',
  2 => 'CPN',
  3 => 'OPHTALMOLOGY',
  4 => 'PF',
  5 => 'MATERNITY',
  6 => 'ARV',
  7 => 'PCMIE',
  8 => 'SURGERY',
  9 => 'DENTISTRY',
  10 => 'NCDs',
  11 => 'MENTAL HEALTH',
  12 => 'BABYL',
  13 => 'EMERGENCY',
  14 => 'ECHOGRAPHY',
  15 => 'PHYSIOTHERAPY',
  19 => 'ASRH',
  '' => 'Reception',
  0 => 'Reception'
];

/* Default tab: the selected patient's own status, else Pending when there is one, else All. */
$selectedStatus = '';
foreach ($queueRows as $r) {
  if ($selectedCode > 0 && (int) $r['client_id'] === $selectedCode) { $selectedStatus = $r['status']; break; }
}
$defaultTab = $selectedStatus !== '' ? $selectedStatus : ($isToday && $counts['pending'] > 0 ? 'pending' : 'all');
$reasons = lab_reject_reasons();
$queueBase = '../laboratory/laboratory.php';
?>
<div class="panel-header lab-queue-head">
  <h2>Queue</h2>
  <?php if (!$isToday): ?><span class="badge b-waiting" title="You are looking at a past day">Backdated</span><?php endif; ?>
  <div class="lab-queue-day ml-auto">
    <a class="icon-btn ghost" href="<?= lab_h($queueBase . '?day=' . date('Y-m-d', strtotime($date . ' -1 day'))) ?>" title="Previous day" aria-label="Previous day"><span class="h-icon" data-icon="chevron-left"></span></a>
    <input type="date" id="queueDay" value="<?= lab_h($date) ?>" max="<?= $today ?>" data-base="<?= lab_h($queueBase) ?>" aria-label="Queue day">
    <?php if ($isToday): ?>
    <span class="icon-btn ghost is-disabled" aria-hidden="true"><span class="h-icon" data-icon="chevron-right"></span></span>
    <?php else: ?>
    <a class="icon-btn ghost" href="<?= lab_h($queueBase . '?day=' . date('Y-m-d', strtotime($date . ' +1 day'))) ?>" title="Next day" aria-label="Next day"><span class="h-icon" data-icon="chevron-right"></span></a>
    <a class="btn small" href="<?= lab_h($queueBase) ?>">Today</a>
    <?php endif; ?>
  </div>
</div>
<div class="toolbar lab-queue-tools">
  <div class="status-tabs" id="queueTabs" data-tabs="queue" role="tablist" aria-label="Queue status">
    <button type="button" class="status-tab<?= $defaultTab === 'pending' ? ' active' : '' ?>" data-value="pending" role="tab">Pending <span class="pill-count"><?= $counts['pending'] ?></span></button>
    <button type="button" class="status-tab<?= $defaultTab === 'progress' ? ' active' : '' ?>" data-value="progress" role="tab">In progress <span class="pill-count"><?= $counts['progress'] ?></span></button>
    <button type="button" class="status-tab<?= $defaultTab === 'completed' ? ' active' : '' ?>" data-value="completed" role="tab">Completed <span class="pill-count"><?= $counts['completed'] ?></span></button>
    <button type="button" class="status-tab<?= $defaultTab === 'rejected' ? ' active' : '' ?>" data-value="rejected" role="tab">Rejected <span class="pill-count<?= $counts['rejected'] ? ' is-hot' : '' ?>"><?= $counts['rejected'] ?></span></button>
    <button type="button" class="status-tab<?= $defaultTab === 'all' ? ' active' : '' ?>" data-value="all" role="tab">All <span class="pill-count"><?= $queueAll ?></span></button>
  </div>
  <div class="search">
    <span class="h-icon" data-icon="search"></span>
    <input id="searchInput" placeholder="Name, code or service" autocomplete="off" aria-label="Filter queue">
    <button class="clear" type="button" aria-label="Clear">×</button>
  </div>
</div>
<div class="table-wrap lab-queue-scroll">
  <table class="tbl compact clickable lab-queue-table">
    <thead>
      <tr>
        <th>Patient</th>
        <th>Status</th>
        <th class="no-print"></th>
      </tr>
    </thead>
    <tbody id="tableBody" data-default="<?= $defaultTab ?>">
<?php
$now = new DateTime();
foreach ($queueRows as $rowanaly) {
  $code = $rowanaly['client_id'];
  $insu = $rowanaly['insurance'];
  $date = $rowanaly['date'];
  $cat = $rowanaly['categorie'];
  $service = $rowanaly['service'];
  $bene = $rowanaly['beneficiary'];
  $status = $rowanaly['status'];
  $ordered = (int) $rowanaly['ordered'];
  $results = min((int) $rowanaly['results'], $ordered);

  $difference = (new DateTime((string) $rowanaly['last_time']))->diff($now);
  $pending = $difference->format('%H:%I');
  $waitMinutes = ($difference->days * 24 * 60) + ($difference->h * 60) + $difference->i;

  $ser = $services[$service] ?? 'Unknown';

  $paymentState = getLaboratoryPaymentState($link, (int) $code, (string) $date);
  $notPaid = ($paymentState['private'] === true && $paymentState['locked'] === true);

  $isSelected = ($selectedCode > 0 && (int) $code === $selectedCode);
  $lockedValue = $notPaid ? 1 : 0;
  $laboratoryUrl = '../laboratory/laboratory.php?code=' . urlencode((string)$code)
    . '&pending=' . urlencode((string)$pending)
    . '&service=' . urlencode((string)$service)
    . '&insu=' . urlencode((string)$insu)
    . '&date=' . urlencode((string)$date)
    . '&locked=' . $lockedValue
    . '&day=' . urlencode((string)$date);

  /* Status cell: one badge that says where the patient is, plus rejected tests if any. */
  $log = $rowanaly['log'];
  $rejN = (int) $rowanaly['rejected'];
  $rejSub = $rejN ? '<div class="sub lab-rej-sub">' . $rejN . ' test' . ($rejN > 1 ? 's' : '') . ' rejected</div>' : '';
  if ($status === 'completed') {
    $badge = lab_status_badge('completed') . $rejSub;
  } elseif ($status === 'rejected') {
    $badge = '<span class="badge b-danger lab-status-badge" data-status="rejected" title="Every requested examination was rejected"><span class="dot"></span>Rejected</span>'
           . '<div class="sub">All ' . $ordered . ' test' . ($ordered > 1 ? 's' : '') . '</div>';
  } elseif ($status === 'progress') {
    $badge = '<span class="badge b-neutral lab-status-badge" data-status="progress" title="Results recorded / examinations ordered"><span class="dot"></span>In progress <span class="tnum">' . $results . '/' . $ordered . '</span></span>' . $rejSub;
  } else {
    $badge = $isToday
      ? '<span class="badge ' . ($waitMinutes >= 60 ? 'b-missed' : 'b-neutral') . ' lab-status-badge" data-status="pending" title="Time since the last order"><span class="dot"></span>Pending <span class="tnum">' . lab_h($pending) . '</span></span>'
      : '<span class="badge b-neutral lab-status-badge" data-status="pending" title="Never received in the lab"><span class="dot"></span>Pending</span>';
  }
  if ($notPaid && $status !== 'completed' && $status !== 'rejected') {
    $badge .= ' <span class="badge b-danger" title="Private patient. Payment required before results">Not paid</span>';
  }

  echo '<tr class="' . ($isSelected ? 'selected' : '') . '" data-code="' . (int) $code . '" data-status="' . $status . '">';
  echo '<td><div class="pat"><div class="ava">' . lab_h(lab_initials($bene)) . '</div>'
     . '<div class="info"><div class="name">' . lab_h($bene) . '</div>'
     . '<div class="id" title="' . lab_h($ser) . '">#' . lab_h($code) . ($insu !== null && $insu !== '' ? ' · ' . lab_h($insu) : '') . '</div>'
     /* 1 Dec 2026: what was ordered and when */
     . '<div class="lab-q-meta"><span class="lab-q-svc">' . lab_h($ser) . '</span>'
     . '<span title="Results recorded / examinations ordered">' . $results . '/' . $ordered . ' test' . ($ordered > 1 ? 's' : '') . '</span>'
     . ($rowanaly['last_time'] ? '<span title="Last order">' . lab_h(date('H:i', strtotime((string) $rowanaly['last_time']))) . '</span>' : '')
     . '</div></div></div></td>';
  echo '<td class="lab-queue-status">' . $badge . '</td>';
  echo '<td class="text-right no-print">';
  echo '<form action="' . htmlspecialchars($laboratoryUrl, ENT_QUOTES, 'UTF-8') . '" method="post">
          <input type="hidden" name="code" value="' . (int)$code . '">
          <input type="hidden" name="date" value="' . htmlspecialchars((string)$date, ENT_QUOTES, 'UTF-8') . '">
          <input type="hidden" name="locked" value="' . $lockedValue . '">
          <input type="hidden" name="loss" value="1">
          <button type="submit" class="btn ' . ($isSelected ? '' : 'btn-primary') . ' small" name="submit">' . ($isSelected ? 'Opened' : 'Open') . '</button>
        </form>';
  echo '</td>';
  echo '</tr>';
}
?>
      <tr class="lab-queue-empty" hidden><td colspan="3"><div class="table-empty"><span class="h-icon" data-icon="inbox"></span><span data-empty-text><?= $queueAll ? 'No patient in this list.' : ($isToday ? 'No laboratory order today.' : 'No laboratory order on ' . date('d M Y', strtotime($date)) . '.') ?></span></div></td></tr>
    </tbody>
  </table>
</div>
<div class="pagination lab-queue-foot">
  <span id="queueShowing">Showing <b><?= $queueAll ?></b> of <b><?= $queueAll ?></b></span>
  <?php if ($queueAll >= $queueLimit): ?><span class="muted">Only the first <?= $queueLimit ?> patients are listed.</span><?php endif; ?>
</div>
<?php
if (!function_exists('tdHeader')) {
  function tdHeader($title)
  {
    echo '<td><strong>' . $title . '</strong></td>';
  }
}
