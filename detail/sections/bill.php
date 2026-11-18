<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml">
<?php
session_start(); // Start the session
include __DIR__ . '/../../link_base_url.php';

include_once(__DIR__ . '/../../app/api/get_address.php');  // populates $ds (district), $hc (health center)
include_once(__DIR__ . '/../../app/api/get_receipt.php');  // populates $no, $code, $name, $insu, totals, etc.
$client_id = $_GET['code'] ?? null; // Get client ID from URL parameter
$name = htmlspecialchars($_GET['name']) ?? ''; // Escape special characters
$insu = htmlspecialchars($_GET['insu']) ?? ''; // Escape special characters
$service = htmlspecialchars($_GET['service']) ?? ''; // Escape special characters
$perc = $_GET['percentage'] ?? 0; // Escape special characters
$cat = $_GET['cat'] ?? 0; // Escape special characters
$date = htmlspecialchars($_GET['date']) ?? date('Y-m-d'); // Escape special characters
$user = $_SESSION['user_id'];
// Settings > Insurance Billing: in Percentage mode (address.musa_patient_percentage) a MUSA
// receipt keeps the TOTAL -> TOTAL DUE lines (make_receipt.php puts the patient share in TM).
require_once __DIR__ . '/../../app/logics/musa_insurance_billing.php';
$musaAddress = $pdo->query("SELECT * FROM address WHERE address_id = 1")->fetch(PDO::FETCH_ASSOC) ?: ['percentage' => 0];
$musa_billing = musa_insurance_billing($pdo, $musaAddress, $client_id, $insu);
$paid = 0;
if (isset($_POST['paid'])) {
	$paid = 1;
}
?>

<head>
	<meta charset="utf-8">
	<title>Print Receipt</title>
	<link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
	<link href="../css/bill.css" rel="stylesheet" type="text/css" />
	<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body style="overflow-x:hidden;">

	<!-- Hidden Inputs for JS -->
	<input type="hidden" id="code" value="<?php echo $client_id; ?>" />
	<input type="hidden" id="date" value="<?php echo $date; ?>" />
	<input type="hidden" id="insu" value="<?php echo $insu; ?>" hidden />
	<input type="hidden" id="userId" value="<?php echo $user; ?>" hidden />
	<input type="hidden" id="service" value="17" hidden />
	<input type="hidden" id="tm_type" value="TM" />
	<input type="hidden" id="tm_item" value="TM-<?php echo $insu; ?>" />
	<input type="hidden" id="categorie" value="<?php echo $cat; ?>"
		tyle="display: none; position: absolute; left: 247px; top: -23px;" />

	<button id="printBtn" class="payer-btn button" style="display: none; position: absolute; left: 267px; top: 3px;"
		onclick="printDiv('printMe')">Print</button>

	<button type="button" id="payerBtn" class="print-btn button" style="position: absolute; left: 267px; top: 3px;">
		<span>PAYER</span>
	</button>


	<div class="printme" id="printMe"
		style="position: fixed; background-color:#FFF; overflow: auto; height: 220px; box-shadow:0px 0px 10px 0px; width: 230px; top: 1px; border:solid 3px <?php echo $borderColor; ?>; left:10px; font-size: 10px; padding: 10px;">
		<div id="receipt" style="margin: auto; text-align: center;">
			<font size="-2" face="Tahoma, Geneva, sans-serif">
				<div class="center">

					REPUBLIC OF RWANDA<br>
					MINISTRY OF HEALTH<br>
					<?php echo strtoupper($district); ?> DISTRICT<br>
					<?php echo strtoupper($hc); ?> HC<br>
					<hr>
					RECEIPT #: <?php echo $no; ?><br>
					CLIENT (#:<?php echo $client_id; ?>)<br>
					INSURANCE (#:<?php echo $insu; ?>)<br>
					<strong><?php echo $name; ?></strong><br>
					<hr>
				</div>

				<table>
					<tbody id="orders-body">
						<!-- Orders inserted by JS -->
					</tbody>
				</table>
				<hr>

				<div>
					<?php if ($musa_billing['percentage_mode']) : ?>
						<!-- MUSA Percentage mode: TOTAL (100%) split RSSB-CBHI / Copayment.
						     Ids tm-amount / tm-ambulance-amount / tot-due-amount are what PAYER posts. -->
						<div><strong>TOTAL:</strong> <span class="right" id="total-amount">0 RWF</span></div>
						<div><strong>Amount paid by RSSB-CBHI:</strong> <span id="insurer-amount">0 RWF</span></div>
						<div><strong>Copayment (Patient) <?= (int) $musa_billing['patient_share'] ?>%:</strong> <span id="tm-amount">0 RWF</span></div>
						<div class="musa-optional"><strong>TM-Ambulance:</strong> <span id="tm-ambulance-amount">0 RWF</span></div>
						<div class="musa-optional"><strong>Total (not insured):</strong> <span id="total-not-insured">0 RWF</span></div>
						<hr>
						<div><strong>TOTAL DUE:</strong> <span id="tot-due-amount">0 RWF</span></div>
					<?php else : ?>
					<div><strong>TOTAL:</strong> <span class="right" id="total-amount">0 RWF</span></div>
					<?php if (!in_array($insu, ['PRIVE'])) : ?>
						<div><strong>TM-Ambulance:</strong> <span id="tm-ambulance-amount">0 RWF</span></div>
						<div><strong>TM:</strong> <span id="tm-amount">0 RWF</span></div>
					<?php endif; ?>
					<?php if (!in_array($insu, ['PRIVE', 'MUSA'])) : ?>
						<div><strong>Total (insured):</strong> <span id="total-insured">0 RWF</span></div>
						<div><strong>Total (not insured):</strong> <span id="total-not-insured">0 RWF</span></div>
						<div><strong>TOTAL DUE:</strong> <span id="tot-due-amount">0 RWF</span></div>
					<?php endif; ?>
					<?php endif; ?>
				</div>

				<hr>
				Date: <?php echo date('d/m/Y') . ' @ ' . date('H:i:s'); ?>&nbsp;&nbsp;
				By: <?php echo $_SESSION['name']; ?><br>
			</font>
		</div>
	</div>
	<script src="../../app/views/js/manage_orders_bill.js?v=20261013b"></script>
	<script>
		const base_url = "<?= BASE_URL ?>";

		document.addEventListener("DOMContentLoaded", () => {
			const printBtn = document.getElementById("printBtn");
			const receiptBox = document.getElementById("printMe");
			const payerBtn = document.getElementById("payerBtn");

			const client_id = document.getElementById("code")?.value?.trim();
			const receipt_date = document.getElementById("date")?.value?.trim();
			const insu = document.getElementById("insu")?.value?.trim();
			const cat = document.getElementById("categorie")?.value?.trim();
			fetchOrders(client_id, receipt_date, insu, cat);

			if (!payerBtn) {
				console.error("❌ payerBtn not found in DOM");
				return;
			}

			payerBtn.addEventListener("click", async (event) => {
				event.preventDefault();
				console.log("✅ Payer button clicked");

				const service = document.getElementById("service")?.value?.trim();
				const user = document.getElementById("userId")?.value?.trim();
				const tm_type = document.getElementById("tm_type")?.value?.trim();
				const tm_item = document.getElementById("tm_item")?.value?.trim();
				let tmValue = 0;
				let tmAmbValue = 0;

				if (insu && insu !== "PRIVE") {
					const tmEl = document.getElementById("tm-amount");
					const tmAmbEl = document.getElementById("tm-ambulance-amount");

					if (tmEl) {
						tmValue = parseBillAmount(tmEl.textContent); // keeps decimals (1068.68)
					}

					if (tmAmbEl) {
						tmAmbValue = parseBillAmount(tmAmbEl.textContent);
					}
				}


				if (!client_id || !receipt_date || !service || !user || !insu || cat === undefined) {
					alert("Missing required information.");
					return;
				}

				const formData = new URLSearchParams({
					client_id,
					insu,
					date: receipt_date,
					service,
					user,
					tm_type,
					tm_item,
					unityp: tmValue,
					ambulance: tmAmbValue,
					cat
				}).toString();
				// alert("🧾 Sending data to API: " + formData);
				// console.log("🧾 Sending data to API:", formData);

				try {
					const response = await fetch(base_url + `../../app/api/insert_tm_and_receipt.php`, {
						method: "POST",
						headers: {
							"Content-Type": "application/x-www-form-urlencoded"
						},
						body: formData
					});

					const result = await response.json();
					console.log("🧾 Combined API response:", result);

					if (result.status === "success") {
						// Enable print UI
						payerBtn.style.display = "none";
						printBtn.style.display = "inline-block";
						if (receiptBox) receiptBox.style.border = "3px solid green";
					} else {
						alert("❌ Failed: " + result.message);
					}
				} catch (err) {
					console.error("❌ Error:", err);
					alert("An unexpected error occurred while processing.");
				}
			});

			// Only trigger print when user clicks "PRINT"
			printBtn.addEventListener("click", () => {
				printDiv("printMe");
			});
		});

		function printDiv(divId) {
			const printContents = document.getElementById(divId).innerHTML;
			const originalContents = document.body.innerHTML;

			document.body.innerHTML = printContents;

			window.onafterprint = function() {
				document.body.innerHTML = originalContents;
				location.reload(); // Refresh page after print
			};

			window.print();
		}
	</script>

	<!-- <script src="../../app/views/js/manage_orders.js"></script> -->
</body>

</html>