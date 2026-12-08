<?php require_once __DIR__ . '/../config/vendor_assets.php'; // 8 Dec 2026: local copies of Bootstrap/jQuery/SweetAlert2/Tom Select ?><!DOCTYPE html>
<html lang="en">
<?php

/**
 * billing/details.php — "Rapid Entry"
 *
 * Presentation-only reorganization of the former medisoft/detail/details.php.
 * Every include, query, session/auth check and business rule below is
 * IDENTICAL to the live detail/details.php; only the visual chrome around
 * them was rebuilt using the Medisoft design system
 * (docs/MEDISOFT_DESIGN_SYSTEM.md, reference implementation in care/).
 *
 * detail/details.php itself now redirects here (see its own header
 * comment) so every existing link/bookmark/JS navigation across Medisoft
 * that points at detail/details.php keeps working unchanged.
 *
 * NOT MOVED, deliberately: detail/sections/navbar.php (trimmed to just its
 * Search Patients modal - see that file's own header comment), detail/sections/patient.php,
 * detail/sections/receipt_on_right.php, detail/css/style.css,
 * detail/css/bill.css, detail/js/navbar.js, detail/js/detail_btns.js all
 * stay exactly where they are and are included/loaded from there. Two of
 * detail/js/navbar.js's window.location.href calls hardcode the string
 * "details.php" for same-page navigation (picking a different patient from
 * the search modal) - naming this file "details.php" (not "index.php")
 * keeps that working with zero JS edits.
 *
 * app/views/manage_reception.php is ALSO included by a separate, apparently
 * unused legacy prototype page (medisoft/reception.php, not part of the
 * medisoft/reception/ module) - so, like Reception's shared tab files, its
 * internal markup was not touched, only themed from outside via
 * billing/css/billing.css.
 */

error_reporting(1 | 0);
session_start();
if (empty($_SESSION['name'])) {
  header("Location: ../login.php");
  exit;
}
$user_idd = $_SESSION['user_id'];
////////////////////////
$idletime = 900;
if (isset($_SESSION['timeout'])) {
  $session_life = time() - $_SESSION['timeout'];
  if ($session_life > $idletime) {
    header("Location: ../logout.php");
    exit;
  }
}
$_SESSION['timeout'] = time();
/////////////////////
$service1 = $_GET['service'] ?? $_GET['service_id'] ?? 1;
$date = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
$code = isset($_GET['client_id']) ? trim($_GET['client_id']) : 1;
$cat = isset($_GET['categorie']) ? trim($_GET['categorie']) : 1;
include __DIR__ . '/../link.php';
include __DIR__ . '/../link_base_url.php';
include_once(__DIR__ . '/../app/api/get_one_client_info.php');
// Reuses opd-adult.php's own "last visit" lookup (was_here()) so this page
// shows the exact same, already-fixed computation instead of a new one -
// it reads $_GET['client_id']/$_GET['date'] and the global $link itself.
require_once(__DIR__ . '/../opd/php/fun-opd.php');

$client = getClientInfo($code);
$service_name = htmlspecialchars($client['service']);
$service2 = $client['service'] ?? $client['service_id'];

$services = getClientService($code, $date);
$service = $service1 ? $service1 : $service2;

/* ===== robust BASE URL, anchored to detail/ (not billing/) =====
   detail/sections/navbar.php, detail/sections/patient.php and
   app/views/manage_reception.php (not moved - see header comment) still
   carry bare relative asset/script paths written assuming "current page is
   at medisoft/detail/", exactly as detail/details.php always was. Rather
   than edit those files (one of which is shared with another page), the
   <base> tag below makes THIS page's browser-side relative-URL resolution
   behave as if it were still served from detail/ - every one of those
   existing paths keeps working with zero edits, the same technique used
   for Reception's shared tab files (there anchored to the app root, since
   homex.php lived at the root; here anchored to detail/, since
   details.php lived one level deeper). Computed the same directory-
   independent way, just targeting detail/ instead of billing/'s own
   folder. */
$doc = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$dir = realpath(__DIR__ . '/../detail');
if ($doc && $dir && strpos($dir, $doc) === 0) {
  $rel = str_replace(DIRECTORY_SEPARATOR, '/', substr($dir, strlen($doc)));
  $DETAIL_BASE = rtrim($rel, '/') . '/';
  if ($DETAIL_BASE === '//' || $DETAIL_BASE === '') $DETAIL_BASE = '/';
} else {
  $dirFromScript = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
  $DETAIL_BASE = ($dirFromScript === '' || $dirFromScript === '.') ? '/' : $dirFromScript . '/';
}
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : ($_SERVER['REQUEST_SCHEME'] ?? 'http');
$host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
$ORIGIN = $scheme . '://' . $host;
$hz_billing_page = 'rapid-entry';
$hz_b_root = '../';   // from this page's <base> (detail/) to the app root - sections/sidebar.php
?>

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<base href="<?= htmlspecialchars($ORIGIN . $DETAIL_BASE) ?>">
	<link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
	<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
	<link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
	<script src="<?= ms_vendor('bootstrap-js') ?>"></script>
	<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.5/dist/signature_pad.umd.min.js"></script>
	<script src="<?= ms_vendor('jquery') ?>"></script>
	<link rel="stylesheet" href="css/style.css">
	<link href="css/bill.css" rel="stylesheet" type="text/css" />
	<script src="../docs/js/signature_pad.umd.js"></script>
	<script src="../app/views/js/manage_consult.js"></script>

	<!-- Medisoft design system: tokens + reusable components (care is the
	     reference implementation), then Billing's own theming layer on top -->
	<link rel="stylesheet" href="../care/css/hearts.css?v=122">
	<link rel="stylesheet" href="../reception/css/modal.css?v=4"> <!-- the shared .hz-modal popup (Facture / Irembo / Waiting List) -->
	<link rel="stylesheet" href="../reception/css/popup-worklist.css?v=2"> <!-- the shared Waiting List: worklist-in-a-popup layout -->
	<link rel="stylesheet" href="../reception/css/waiting-list.css?v=1"> <!-- the shared Waiting List: its columns -->
	<link rel="stylesheet" href="../billing/css/billing.css?v=41"> <!-- v10: summary cards back in their original order/layout, coloured headers only; v9: Receipt hidden; v8: Not Completed removed (Billing opens the shared Waiting List); v7: Billing dialogs back on the popup stacking level; v6: Not Completed uses the Waiting List component; v5: Not Completed back to the standard 5% popup; v4: Not Completed service chips; v3: Facture / Irembo popups; v2 2026-09-29: Rapid Entry + its two dialogs follow care/worklist.php (.hz-wl-*) -->

	<title>Medisoft Billing &middot; Rapid Entry</title>

	<script>
		const base_url = "<?= BASE_URL ?>";
	</script>
</head>

<body class="hz-body hz-bldetails-page">
	<div class="hz-app">
		<?php include __DIR__ . '/sections/sidebar.php'; ?>

		<div class="hz-main">
			<?php include __DIR__ . '/sections/topbar.php'; ?>

			<div class="hz-content">
				<?php
				/* Page head: care/worklist.php's .hz-wl-head (title + "module ·
				   long date" sub-line, tools on the right). Display-only:
				   $hz_b_when only formats $date for reading, nothing uses it. */
				$hz_b_ts   = strtotime((string) $date);
				$hz_b_when = $hz_b_ts ? date('l j F Y', $hz_b_ts) : (string) $date;

				/* 28 Nov 2026: what the patient still owes from earlier visits, shown on one line in the page head:
				     - debts still open (dettes2, remaining > 0, any date)
				     - earlier visit days still pending in the cashier's Analysis report: lines not paid (status not 1,
				       not deleted) whose amount to pay, worked out exactly as the Analysis report does
				       (AnalysisReportModel::calculateDue), is above 0. The visit being billed now is left out. */
				$hzDebtTotal = 0;
				$hzDebtRows = [];   // [date, amount, kind debt|pending, tooltip]
				try {
					$hzDebtSt = $dbh->prepare("SELECT `date`, total, paid, reste FROM dettes2 WHERE client_id = ? AND reste > 0 ORDER BY `date`");
					$hzDebtSt->execute([(int) $code]);
					foreach ($hzDebtSt->fetchAll(PDO::FETCH_ASSOC) as $hzR) {
						$hzDebtRows[] = ['date' => $hzR['date'], 'amount' => (float) $hzR['reste'], 'kind' => 'debt',
							'tip' => 'Debt: total ' . number_format((float) $hzR['total']) . ' Frw, paid ' . number_format((float) $hzR['paid']) . ' Frw'];
					}
				} catch (Throwable $e) {
					error_log('[billing/details debt] ' . $e->getMessage());
				}
				try {
					require_once __DIR__ . '/../app/models/cashier/AnalysisReportModel.php';
					$hzAnalysis = new AnalysisReportModel($dbh);
					$hzPendSt = $dbh->prepare("SELECT DISTINCT `date` FROM orders WHERE client_id = ? AND `date` < ? AND status != 1 AND deleted = 0 AND item NOT IN (288) ORDER BY `date`");
					$hzPendSt->execute([(int) $code, (string) $date]);
					foreach ($hzPendSt->fetchAll(PDO::FETCH_COLUMN) as $hzDay) {
						$hzCalc = $hzAnalysis->calculateDue((int) $code, (string) $hzDay);
						if ((float) $hzCalc['due'] > 0) {
							$hzDebtRows[] = ['date' => $hzDay, 'amount' => (float) $hzCalc['due'], 'kind' => 'pending',
								'tip' => "Not paid at the cashier (Analysis report):\n" . implode("\n", array_slice($hzCalc['items'], 0, 12))];
						}
					}
				} catch (Throwable $e) {
					error_log('[billing/details pending] ' . $e->getMessage());
				}
				usort($hzDebtRows, function ($x, $y) { return strcmp((string) $x['date'], (string) $y['date']); });
				foreach ($hzDebtRows as $hzR) $hzDebtTotal += $hzR['amount'];
				$hzFrw = function ($v) { return number_format((float) $v, 0, '.', ','); };
				?>
				<div class="hz-wl-head">
					<div>
						<h1 class="hz-wl-h1">Rapid Entry</h1>
						<div class="hz-wl-sub">Billing &middot; <?= htmlspecialchars($hz_b_when) ?></div>
					</div>
					<?php if ($hzDebtTotal > 0): ?>
					<div class="hz-bl-debt-top" role="alert">
						<span class="hz-bl-debt-ico">&#9888;</span>
						<b>Not paid: <?= $hzFrw($hzDebtTotal) ?> Frw</b>
						<?php foreach ($hzDebtRows as $hzR): ?>
						<span class="hz-bl-debt-sep">&middot;</span><span title="<?= htmlspecialchars($hzR['tip']) ?>"><?= htmlspecialchars(date('d M Y', strtotime($hzR['date']))) ?>: <b><?= $hzFrw($hzR['amount']) ?></b> <?= $hzR['kind'] === 'debt' ? 'debt' : 'pending' ?></span>
						<?php endforeach; ?>
						<span class="hz-bl-debt-sep">&middot;</span><a class="hz-bl-debt-fit" href="../journalx.php#<?= ($hzDebtRows && $hzDebtRows[0]['kind'] === 'pending') ? 'analysis' : 'debts' ?>" target="_blank" rel="noopener" title="Ask the patient to pay at the cashier">Pay at cashier &rsaquo;</a>
					</div>
					<?php endif; ?>
					<div class="hz-wl-tools">
						<button type="button" class="hz-btn" onclick="showSearchPatient()">
							<i class="fas fa-search"></i> Search Patient &amp; Add New Service
						</button>
						<?php
						/* the one shared Waiting List (same button, count and popup as
						   Reception -> BILLING); it replaced Billing's own "Not Completed" list */
						$hz_wl_btn_class = 'hz-btn hz-btn-primary';
						include __DIR__ . '/../reception/sections/waiting-list-button.php';
						?>
					</div>
				</div>

				<?php
				require_once __DIR__ . '/../detail/sections/navbar.php';

				$dette = patient_dette($date, $code);
				?>

				<!-- The patient, presented as one care/worklist.php row: a panel with
				     the list-head strip (caption + today's services), the patient
				     line, and the row's actions in the panel foot. -->
				<div class="hz-wl-panel hz-bl-patient <?= $dette > 0 ? 'is-owing' : 'is-clear' ?>">
					<div class="hz-wl-listhead">
						<span>Patient</span>
						<div class="hz-bl-svc">
							<?php
							if (isset($services['error'])) {
								echo '<span class="error">' . $services['error'] . '</span>';
							} else {
								foreach ($services as $serviceRow) {
									echo '<span class="hz-wl-grp">' . strtoupper(htmlspecialchars($serviceRow['service'])) . '</span>';
								}
							}
							?>
							<span class="hz-wl-grp is-muted"><?php was_here(); ?></span>
						</div>
					</div>
					<div class="hz-bl-prow">
					<?php
					require_once __DIR__ . '/../detail/sections/patient.php';
					$period = date('F-Y', strtotime($date));
					include_once(__DIR__ . '/../app/logics/check_if_paid.php');
					?>
					</div>

					<div class="hz-wl-foot hz-bl-actions">
						<div class="hz-bl-actions-a">
							<?php if ($insu == "MUSA"): ?>

								<input type="text" name="code" value="<?= $code ?>" id="clientId" hidden>
								<input type="text" name="insu" value="<?= $insu ?>" id="insu" hidden>
								<input type="text" name="date" value="<?= $date ?>" id="clientDate" hidden>
								<input type="text" name="service" value="<?= $_GET['service'] ?>" id="service" hidden>
								<input type="text" name="cat" value="<?= $cat ?>" id="cat" hidden>
								<input type="text" name="user" value="<?= $user_idd ?>" id="userId" hidden>
								<input type="text" name="type" value="TM" id="tm_type" hidden>
								<input type="text" name="unityp" value="200" id="unityp" hidden>
								<input type="text" name="period" value="<?= $period ?>" id="period" hidden>
								<input type="text" name="status" value="finished" id="status" hidden>
								<input type="text" name="insured" value="1" id="insured" hidden>
								<input type="text" name="voucher_no" value="0" id="voucher_no" hidden>
								<input type="text" name="quantity" value="1" id="quantity" hidden>
								<input type="text" name="tm_item" value="TM-<?= $insu ?>" id="tm_item" hidden>

								<?php
								/* The TM-MUSA ticket only exists in Ticket Moderateur mode. Read live from
								   the same row Billing calculates from (address_id = 1, Settings >
								   Insurance Billing), not the login-time $_SESSION['percentage'] copy. */
								$hz_tm_res = mysqli_query($link, "SELECT percentage FROM address WHERE address_id = 1");
								$hz_tm_row = $hz_tm_res ? mysqli_fetch_assoc($hz_tm_res) : null;
								$hz_musa_percentage_mode = $hz_tm_row && (int) $hz_tm_row['percentage'] === 1;

								if ($hz_musa_percentage_mode) {
									// Percentage mode: no ticket to add - the configured patient share is billed instead.
								} elseif ($cat == 1) {
									echo '<button id="musaBtnTm" type="submit" name="tm-musa" class="hz-btn hz-btn-warning" disabled>TICKET MODERATEUR ( TM-MUSA )</button>';
								} else {
									echo '<button id="musaBtnTm" type="submit" name="tm-musa" class="hz-btn hz-btn-warning">TICKET MODERATEUR ( TM-MUSA )</button>';
									echo '<div id="resultDiv"></div>';
								}
								?>

								<a href="../app/views/forms/form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>&service=<?= $_GET['service'] ?>"
									target="_blank" class="hz-btn">
									Print Fiche MUSA
								</a>
							<?php elseif ($insu == "RSSB"): ?>
								<a href="../fiche/fishe-rssb.php?client_id=<?= $code ?>&date=<?= $date ?>&service=<?= $_GET['service'] ?>"
									target="_blank" class="hz-btn">
									Print Fiche RSSB (RAMA)
								</a>
							<?php elseif ($insu == "MMI"): ?>
								<a href="../fiche/fishe-mmi.php?client_id=<?= $code ?>&date=<?= $date ?>&service=<?= $_GET['service'] ?>"
									target="_blank" class="hz-btn">
									Print Fiche MMI
								</a>
							<?php endif; ?>

							<form onsubmit="turnGreen(this);" class="d-inline">
								<button type="submit" name="completed" class="hz-btn hz-btn-warning position-relative"
									id="completeBtn_static">
									Complete
								</button>
							</form>

							<script>
								document.addEventListener("DOMContentLoaded", function() {
									const btnId = "completeBtn_static";
									const button = document.getElementById(btnId);

									// If previously marked completed in localStorage, restore state
									if (localStorage.getItem(btnId) === "completed") {
										markButtonCompleted(button);
									}
								});

								function turnGreen(form) {
									const button = form.querySelector('button[name="completed"]');
									const btnId = button.id;

									markButtonCompleted(button);

									// Save state in localStorage
									localStorage.setItem(btnId, "completed");
								}

								function markButtonCompleted(button) {
									button.classList.remove("hz-btn-warning");
									button.classList.add("hz-btn-success");
									button.textContent = "Completed";
									button.disabled = true; // optional (remove if you want it clickable again)
								}
							</script>

							<a href="../homex.php" class="hz-btn hz-btn-primary"> Suivant / Next </a>
						</div>
					</div>
				</div>

				<div class="hz-wl-panel hz-billing-panel hz-bl-open">
					<div class="hz-wl-listhead"><span><b>Add items</b> &middot; consumables, acts, ambulance, invoice</span>
						<?php if (!empty($bl_last) || isset($bl_last)): ?>
						<div class="hz-bl-svc"><span class="hz-wl-grp is-muted">Last visit <?php
							if ($bl_last) {
								$bl_days = (int) (new DateTime($date))->diff(new DateTime($bl_last['date']))->days;
								echo '<b>' . $bl_days . ' ' . ($bl_days === 1 ? 'day' : 'days') . ' ago</b>';
							} else {
								echo '<b>First visit</b>';
							}
						?></span></div>
						<?php endif; ?></div>
					<div class="hz-bl-pad">
						<?php
						require_once __DIR__ . '/../app/views/manage_reception.php';
						?>
					</div>
				</div>

				<!-- The Receipt is not shown on this page, but it is still
				     included (hidden): it carries the #code / #date / #insu /
				     #percentage / #categorie inputs and the #orders-body,
				     #total-amount, #tm-amount, #tot-due-amount... nodes that
				     app/views/js/manage_orders_details.js and
				     manage_tot_insurance.js read and write for every total
				     (including the four summary cards). -->
				<div class="hz-bl-receipt" hidden>
					<?php
					require_once __DIR__ . '/../detail/sections/receipt_on_right.php';
					?>
				</div>

				<div class="hz-wl-panel hz-billing-panel hz-bl-open">
					<div class="hz-wl-listhead"><span><b>Invoice</b> &middot; orders and totals for this visit</span></div>
					<div class="hz-bl-pad hz-bl-invoice">
						<?php
						require_once __DIR__ . '/../app/views/manage_invoice_details.php';
						?>
					</div>
				</div>

				<!-- Facture / Irembo popups: Reception's own .hz-modal
				     (reception/css/modal.css + reception/js/reception-modals.js),
				     not a second modal system. The bodies start empty -
				     billing/js/rapid-entry-popups.js moves the EXISTING
				     #nav-facture / #nav-irembo iframes from
				     app/views/manage_reception.php into them, so Facture and
				     Irembo are still exactly detail/sections/bill.php and
				     detail/sections/irembo.php, loaded from the same URLs. -->
				<div class="hz-modal hz-bl-popup" id="hzBlFactureModal" hidden role="dialog" aria-modal="true" aria-labelledby="hzBlFactureTitle">
					<div class="hz-modal-box">
						<div class="hz-modal-head">
							<h2 id="hzBlFactureTitle">Facture<?php if (!empty($name)): ?> <span>&middot; <?= $name ?></span><?php endif; ?></h2>
							<button type="button" class="hz-modal-x" data-modal-close aria-label="Close">&times;</button>
						</div>
						<div class="hz-modal-body hz-bl-popup-body" data-hz-frame="nav-facture"></div>
					</div>
				</div>
				<div class="hz-modal hz-bl-popup" id="hzBlIremboModal" hidden role="dialog" aria-modal="true" aria-labelledby="hzBlIremboTitle">
					<div class="hz-modal-box">
						<div class="hz-modal-head">
							<h2 id="hzBlIremboTitle">Payment<?php if (!empty($name)): ?> <span>&middot; <?= $name ?></span><?php endif; ?></h2>
							<button type="button" class="hz-modal-x" data-modal-close aria-label="Close">&times;</button>
						</div>
						<div class="hz-modal-body hz-bl-popup-body" data-hz-frame="nav-irembo"></div>
					</div>
				</div>
			</div>
		</div>
	</div>

<script src="../billing/js/cashier-payment-modal.js?v=20261031-fix2"></script>

	<!-- Waiting List popup: the shared component, a direct child of <body>
	     exactly as on Reception (reception/sections/waiting-list.php) -->
	<?php include __DIR__ . '/../reception/sections/waiting-list.php'; ?>
</body>
<script src="js/navbar.js?v=<?= @filemtime(__DIR__ . '/../detail/js/navbar.js') ?: '1' ?>"></script>
<script src="../app/views/js/manage_orders_details.js?v=<?= @filemtime(__DIR__ . '/../app/views/js/manage_orders_details.js') ?: '1' ?>"></script>
<script src="../app/views/js/manage_tot_insurance.js"></script>
<script src="<?= ms_vendor('bootstrap-js') ?>"></script>
<script src="js/detail_btns.js"></script>
<script src="../reception/js/reception-modals.js?v=2"></script>
<script src="../billing/js/rapid-entry-popups.js?v=2"></script>
<script src="../reception/js/reception-nav.js"></script> <!-- sidebar drawer below 992px, shared with Reception -->

<script src="../billing/js/cashier-payment-modal.js?v=20261031-fix2"></script>
</html>
