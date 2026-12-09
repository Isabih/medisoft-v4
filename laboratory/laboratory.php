<?php require_once __DIR__ . '/../config/user_privileges.php'; ms_require_page('laboratory'); /* 9 Dec 2026: Settings -> User privileges */ ?>
<?php
session_start();
if (!$_SESSION['valid_user']) {
	header("Location: ../login.php");
	exit;
}
include __DIR__ . '/../link_base_url.php';

/* ---------------------------------------------------------------------------
   Back-end wiring - unchanged. Includes, payment guard and the request-state
   block below are the original logic; only the markup around them is new.
   --------------------------------------------------------------------------- */
include __DIR__ . '/../link.php';
include __DIR__ . '/../link1.php';
include __DIR__ . '/../link2.php';
require_once __DIR__ . '/php/laboratory_payment_guard.php';
require_once __DIR__ . '/php/lab_view_helpers.php';
require_once __DIR__ . '/php/lab_status.php';
require_once __DIR__ . '/sections/lab_shell.php';
require_once __DIR__ . '/sections/reception.php';
require "sections/manage_laboratory.php";
require "php/manage_laboratory.php";

if (isset($_POST['submit'])) {
	$service = $_GET["service"];
	$code = $_GET["code"];
	$date = $_GET["date"];
	$insu = $_GET["insu"];
	$pending = $_GET["pending"];
} elseif (isset($_POST['search'])) {
	$service = $_POST["service"];
	$code = $_POST["code"];
	if (empty($date))
		$date = date('Y-m-d');
	else
		$date = $_POST["date"];
	$insu = $_POST["insu"];
	$pending = $_POST["pending"];
} elseif (isset($_GET['open']) && isset($_GET['code'])) {
	/* Same as Open from the queue, reached by GET (used after Receive and collect samples). */
	$service = $_GET["service"] ?? 0;
	$code = $_GET["code"];
	$date = $_GET["date"] ?? '';
	$insu = $_GET["insu"] ?? '';
	$pending = $_GET["pending"] ?? 0;
} elseif (isset($_POST['date'])) {
	$service = $_POST["service"] ?? '';
	$code = $_POST["code"];
	$date = $_POST["date"];
	$insu = $_POST["insurance"] ?? '';
	$pending = 0;
} else {
	$date = date('Y-m-d');
	$service = 0;
	$code = 0;
	$pending = 0;
	$insu = "";
}

/* Type the request values before anything builds SQL or markup from them. */
$code    = (int) $code;
$service = (int) $service;
$date    = lab_date($date);
$insu    = trim((string) $insu);
$pending = (string) $pending;

// Always calculate the current state from the database.
// URL/session lock values are ignored because they become stale after payment.
$paymentState = getLaboratoryPaymentState(
	$link,
	(int) $code,
	(string) $date
);

$laboratoryLocked = (
	$paymentState['private'] === true &&
	$paymentState['locked'] === true
);

$GLOBALS['laboratory_answers_locked'] = $laboratoryLocked;

if ((int) $code > 0 && !empty($date)) {
	$lockKey = 'laboratory_lock_' . (int) $code . '_' . preg_replace('/[^0-9-]/', '', (string) $date);
	$_SESSION[$lockKey] = $laboratoryLocked ? 1 : 0;
}

/* The worklist partial re-uses $code/$date/$insu/$service as loop variables,
   so render it into a buffer first and restore the selected patient after. */
$selectedCode = (int) $code;
/* Queue day: ?day=YYYY-MM-DD to look at a past day, else the opened patient's visit day, else today. */
$queueDay = lab_date($_GET['day'] ?? '', '');
if ($queueDay === '') $queueDay = $selectedCode > 0 ? $date : date('Y-m-d');
if ($queueDay > date('Y-m-d')) $queueDay = date('Y-m-d');
$labState = compact('code', 'date', 'insu', 'service', 'pending');
ob_start();
include __DIR__ . '/../lib/section/inservice-labo.php';
$worklistHtml = ob_get_clean();
extract($labState);
$queueTotal = isset($total_records) ? (int) $total_records : 0;

lab_shell_head([
	'title'      => 'Laboratory results',
	'crumb'      => 'Results',
	'subtitle'   => "Open a patient from the queue, record each result, then complete the visit.",
	'active'     => 'results',
	'base'       => '',
	'queueCount' => $queueTotal,
	'actions'    => '<button class="btn" type="button" data-open="#findModal"><span class="h-icon" data-icon="search"></span> Find patient</button>'
	              . '<a class="btn" href="reporting/dashboard.php"><span class="h-icon" data-icon="chart"></span> Reports</a>',
	'head'       => '<link rel="stylesheet" href="assets/css/lab-results.css?v=20261201b">'   // 1 Dec 2026: page layout
	              . '<script>const base_url = "' . BASE_URL . '"; window.LABORATORY_ANSWERS_LOCKED = ' . ($laboratoryLocked ? 'true' : 'false') . ';'
	              . ' window.LAB_PANELS = ' . json_encode(require __DIR__ . '/php/lab_panels.php', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ';</script>',
]);
?>
      <?php
      /* 1 Dec 2026: status counters for the listed day (same numbers as the queue tabs; a click opens that tab) */
      $kpiCounts = isset($counts) && is_array($counts) ? $counts : ['pending' => 0, 'progress' => 0, 'completed' => 0, 'rejected' => 0];
      $kpiAll = isset($queueAll) ? (int) $queueAll : array_sum($kpiCounts);
      $kpiDay = $queueDay === date('Y-m-d') ? 'today' : date('j M Y', strtotime($queueDay));
      $kpis = [
        'pending'   => ['Pending', 'Ordered, not yet received', 'clock'],
        'progress'  => ['In progress', 'Samples taken / results being entered', 'flask'],
        'completed' => ['Completed', 'Visit completed', 'check'],
        'rejected'  => ['Rejected', 'Rejected by the lab', 'alert'],
        'all'       => ['All patients', 'With a lab order ' . ($kpiDay === 'today' ? 'today' : 'on ' . $kpiDay), 'users'],
      ];
      ?>
      <div class="lab-kpis no-print" id="labKpis">
        <?php foreach ($kpis as $k => [$lbl, $sub, $ic]): ?>
        <button type="button" class="lab-kpi" data-tab="<?= $k ?>">
          <span class="lab-kpi-ic"><span class="h-icon" data-icon="<?= $ic ?>"></span></span>
          <span class="lab-kpi-body">
            <span class="lab-kpi-lbl"><?= lab_h($lbl) ?></span>
            <b class="lab-kpi-val tnum" data-count="<?= $k ?>"><?= $k === 'all' ? $kpiAll : (int) ($kpiCounts[$k] ?? 0) ?></b>
            <span class="lab-kpi-sub"><?= lab_h($sub) ?></span>
          </span>
        </button>
        <?php endforeach; ?>
      </div>

      <div class="lab-grid">
        <!-- Queue -->
        <div class="panel lab-queue">
          <?= $worklistHtml ?>
        </div>

        <!-- Workbench -->
        <div class="panel lab-work">
          <?php if (!$code): ?>
            <div class="empty-state lab-empty">
              <span class="h-icon" data-icon="flask"></span>
              <h4>No patient selected</h4>
              <p>Open a patient from the queue to see the examinations requested and enter their results.</p>
              <ol class="lab-steps">
                <li><b>1</b><span>Open a patient from the queue</span></li>
                <li><b>2</b><span>Receive the patient and collect the samples</span></li>
                <li><b>3</b><span>Enter the result of each examination</span></li>
                <li><b>4</b><span>Complete the visit</span></li>
              </ol>
            </div>
          <?php else: ?>
            <?php require_once __DIR__ . '/sections/patient.php'; ?>

            <?php $visit = lab_status_of($link, (int) $code, (string) $date); $vStatus = $visit['status']; ?>
            <div class="lab-status" id="labStatus" data-status="<?= $vStatus ?>" data-received="<?= $visit['received'] ? 1 : 0 ?>" data-code="<?= (int) $code ?>" data-date="<?= lab_h($date) ?>">
              <div class="lab-status-now">
                <?= lab_status_badge($vStatus, $vStatus === 'progress' ? $visit['results'] . '/' . $visit['ordered'] : '') ?>
                <span class="lab-status-text" id="labStatusText"><?= lab_h(lab_status_text($visit)) ?></span>
              </div>
            </div>

            <div class="lab-body">
              <?php if (!$visit['received'] && $vStatus !== 'completed'): ?>
                <?php lab_reception_panel($link, (int) $code, (string) $date, (string) $insu, (int) $service, (string) $pending, (bool) $laboratoryLocked); ?>
              <?php else: ?>
                <?php card_laboratory($link, $insu, $code, $date, $service); ?>
              <?php endif; ?>
            </div>

            <div class="panel-footer lab-footer">
              <?php diag_nurse($link, $code); ?>
              <div class="lab-foot-item">
                <span class="h-icon" data-icon="clock"></span>
                <div><span class="lbl">Waiting</span><b class="tnum"><?= lab_h($pending) ?></b></div>
              </div>
              <div class="lab-foot-actions" id="sms_result">
                <?php if ($visit['received'] || $vStatus === 'completed'): ?>
                <form action="?code=<?= lab_h($code) ?>&service=<?= lab_h($service) ?>&pending=<?= lab_h($pending) ?>&insu=<?= urlencode((string)$insu) ?>&date=<?= urlencode((string)$date) ?>" method="post">
                  <?php discharge($link, $code, $date); ?>
                </form>
                <?php else: ?>
                <span class="muted small">Receive the patient before completing the visit.</span>
                <?php endif; ?>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
      <!-- Reject one examination: reason required -->
      <div class="modal-overlay" id="rejectModal" role="dialog" aria-modal="true" aria-hidden="true">
        <div class="modal sm">
          <div class="modal-header plain">
            <div class="hd-body"><h2 id="rejectTitle">Reject this examination</h2><div class="pat-sub" id="rejectSub">No result can be entered for it until it is reopened.</div></div>
            <button class="close-btn" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button>
          </div>
          <div class="modal-body" style="padding:18px 22px">
            <div class="lab-reject-reasons">
              <?php foreach (lab_reject_reasons() as $k => $label): ?>
              <label class="lab-reject-opt"><input type="radio" name="rejectReason" value="<?= $k ?>"> <span><?= lab_h($label) ?></span></label>
              <?php endforeach; ?>
            </div>
            <div class="field" style="margin-top:12px">
              <label for="rejectNote">Note</label>
              <input type="text" id="rejectNote" maxlength="250" placeholder="Details (required when the reason is Other)">
            </div>
          </div>
          <div class="modal-footer">
            <button class="btn" type="button" data-close>Cancel</button>
            <button class="btn btn-danger" type="button" id="rejectConfirm" disabled>Reject examination</button>
          </div>
        </div>
      </div>
      <script>
      /* 1 Dec 2026: the counters follow the queue tabs (numbers and the active one); a click opens that tab */
      (function () {
        var kpis = document.getElementById('labKpis'), tabs = document.getElementById('queueTabs');
        if (!kpis || !tabs) return;
        function sync() {
          tabs.querySelectorAll('.status-tab').forEach(function (t) {
            var v = t.getAttribute('data-value'), n = t.querySelector('.pill-count');
            var b = kpis.querySelector('.lab-kpi[data-tab="' + v + '"]');
            if (!b) return;
            if (n) b.querySelector('.lab-kpi-val').textContent = n.textContent.trim();
            b.classList.toggle('active', t.classList.contains('active'));
            b.classList.toggle('is-zero', n && n.textContent.trim() === '0');
          });
        }
        kpis.addEventListener('click', function (e) {
          var b = e.target.closest('.lab-kpi'); if (!b) return;
          var t = tabs.querySelector('.status-tab[data-value="' + b.getAttribute('data-tab') + '"]');
          if (t) t.click();
        });
        new MutationObserver(sync).observe(tabs, { subtree: true, childList: true, characterData: true, attributes: true, attributeFilter: ['class'] });
        sync();
      })();
      </script>
<?php lab_shell_foot(['base' => '']); ?>
