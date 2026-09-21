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
	'head'       => '<script>const base_url = "' . BASE_URL . '"; window.LABORATORY_ANSWERS_LOCKED = ' . ($laboratoryLocked ? 'true' : 'false') . ';'
	              . ' window.LAB_PANELS = ' . json_encode(require __DIR__ . '/php/lab_panels.php', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ';</script>',
]);
?>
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

<<<<<<< HEAD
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
<?php lab_shell_foot(['base' => '']); ?>
=======
            // Check if any cell in the row contains the search value
            let found = false;
            for (let j = 0; j < cells.length; j++) {
                const cellValue = cells[j].textContent.toLowerCase();
                if (cellValue.includes(searchValue)) {
                    found = true;
                    break;
                }
            }

            // Show or hide the row based on search result
            if (found) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        }
    });
    </script>
    <script>
    function insertData(i) {
        if (window.LABORATORY_ANSWERS_LOCKED === true) {
            alert('Payment required: this private patient must pay before laboratory results can be entered.');
            return;
        }
        var inputResult = document.getElementById("dataResult" + i).value;
        // var inputComment = document.getElementById("dataComment" + i).value;
        var inputComment = encodeURIComponent(document.getElementById("dataComment" + i).value);
        var inputId = document.getElementById("dataId").value;
        var inputDate = document.getElementById("dataDate").value;
        var inputAct = document.getElementById("dataAct" + i).value;
        var inputService = document.getElementById("dataService").value;
        var inputUser = document.getElementById("dataUser").value;
        // alert(i + '--' + inputResult + '--' + inputComment + '--' + inputId + '--' + inputDate + '--' + inputAct + '--' + inputUser);
        var xhr = new XMLHttpRequest();
        xhr.open("POST", "process.php", true);
        xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");

        xhr.onreadystatechange = function() {
            if (xhr.readyState == 4 && xhr.status == 403) {
                alert(xhr.responseText || 'Payment required before entering laboratory results.');
                return;
            }
            if (xhr.readyState == 4 && xhr.status == 200) {
                // process.php echoes plain text; a save that actually failed
                // starts with "Error" (or, for the NCDS side-insert, "Prepare
                // for ncds failed"). Previously any HTTP 200 was treated as
                // success and this was never checked, so a failed save looked
                // identical to a working one - warn the nurse instead.
                var resp = xhr.responseText || '';
                if (resp.indexOf('Error') === 0 || resp.indexOf('Prepare for ncds failed') === 0) {
                    alert('This result was NOT saved. Please try again.\n\n' + resp.replace(/<br\s*\/?>/gi, '\n'));
                }
                refreshInputData(inputId, inputDate, inputAct, i, 'comment_result');
                refreshSmsresult(inputId, inputDate, inputAct, i, 'msg_result');
            }
        };
        
        var requestData = "dataResult=" + inputResult + "&dataComment=" + inputComment + "&dataId=" + inputId +
            "&dataDate=" + inputDate + "&dataAct=" + inputAct + "&dataUser=" + inputUser + "&dataService=" +
            inputService;

        // Send data to the server
        xhr.send(requestData);
    }

    function refreshInputData(id, date, item, i, type) {

        var xhr = new XMLHttpRequest();
        xhr.open("POST", "php/manage_card_refresh.php", true);
        xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
        // alert(id + '~~' +  date + '~~' + item + '~~' + type + '~~' + type);

        xhr.onreadystatechange = function() {
            if (xhr.readyState == 4 && xhr.status == 200) {
                document.getElementById("cmt_result" + i).innerHTML = xhr
                    .responseText; // Display the response from the server
                // console.log(xhr.responseText);
            }
        };
        var requestData = "type=" + type + "&code=" + id + "&date=" + date + "&item=" + item;
        // Send data to the server
        xhr.send(requestData);
    }

    function refreshSmsresult(id, date, item, i, type) {

        var xhr = new XMLHttpRequest();
        xhr.open("POST", "php/manage_card_refresh.php", true);
        xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
        // alert(id + '~~' +  date + '~~' + item + '~~' + type + '~~' + type);

        xhr.onreadystatechange = function() {
            if (xhr.readyState == 4 && xhr.status == 200) {
                document.getElementById("sms_result").innerHTML = xhr
                    .responseText; // Display the response from the server
                // console.log(xhr.responseText);
            }
        };
        var requestData = "type=" + type + "&code=" + id + "&date=" + date + "&item=" + item;
        // Send data to the server
        xhr.send(requestData);
    }

    function nodiag() {
        alert('No Diagnostics !');
    }

    function openModal() {
        document.getElementById('myModal').style.display = 'block';
    }

    function closeModal() {
        document.getElementById('myModal').style.display = 'none';
    }

    window.onclick = function(event) {
        if (event.target === document.getElementById('myModal')) {
            closeModal();
        }
    };
    </script>
    <script type="text/javascript" src="../js/jquery.js"></script>
    <script type="text/javascript" src="../bootstrap/js/bootstrap.js"></script>
</body>

</html>
>>>>>>> b848c9a56435597b59b8201d8ade80bcdc6959b8
