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
$perc = htmlspecialchars($_GET['percentage']) ?? 0; // Escape special characters
$cat = $_GET['cat'] ?? 0; // Escape special characters
$date = htmlspecialchars($_GET['date']) ?? date('Y-m-d'); // Escape special characters
$user = $_SESSION['user_id'];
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
	<input type="text" id="code" value="<?php echo $client_id; ?>" />
	<input type="text" id="date" value="<?php echo $date; ?>" hidden />
	<input type="text" id="insu" value="<?php echo $insu; ?>" hidden />
	<input type="text" id="userId" value="<?php echo $user; ?>" hidden />
	<input type="text" id="service" value="17" hidden />
	<input type="hidden" id="tm_type" value="TM" />
	<input type="hidden" id="tm_item" value="TM-<?php echo $insu; ?>" />
	<input type="hidden" id="categorie" value="<?php echo $cat; ?>" tyle="display: none; position: absolute; left: 247px; top: -23px;" />

	<button id="printBtn" class="button" style="display: none; position: absolute; left: 267px; top: 3px;" onclick="printDiv('printMe')">Print</button>

	<button type="button" id="payerBtn" onclick="printDiv('printMe')" class="button" style="position: absolute; left: 267px; top: 3px;">
		<span>PAYER</span>
	</button>


	<div class="printme" id="printMe" style="position: fixed; background-color:#FFF; overflow: auto; height: 220px; box-shadow:0px 0px 10px 0px; width: 230px; top: 1px; border:solid 3px <?php echo $borderColor; ?>; left:10px; font-size: 10px; padding: 10px;">
		<div id="receipt">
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
				<div><strong>TOTAL:</strong> <span class="right" id="total-amount">0 RWF</span></div>
				<div><strong>TM-Ambulance:</strong> <span id="tm-ambulance-amount">0 RWF</span></div>
				<div><strong>TM:</strong> <span id="tm-amount">0</span></div>

				<?php if (!in_array($insu, ['PRIVE', 'MUSA'])) : ?>
					<div><strong>Total (insured):</strong> <span id="total-insured">0 RWF</span></div>
					<div><strong>Total (not insured):</strong> <span id="total-not-insured">0 RWF</span></div>
					<div><strong>TOTAL DUE:</strong> <span id="tot-due-amount">0 RWF</span></div>
				<?php endif; ?>
			</div>

			<hr>
			Date: <?php echo date('d/m/Y') . ' @ ' . date('H:i:s'); ?><br>
			By: <?php echo $_SESSION['name']; ?><br>
		</div>
	</div>
	<script>
		const base_url = "<?= BASE_URL ?>";

		document.addEventListener("DOMContentLoaded", () => {
			const payerBtn = document.getElementById("payerBtn");
			const printBtn = document.getElementById("printBtn");
			const receiptBox = document.getElementById("printMe");

			if (!payerBtn) {
				console.error("❌ payerBtn not found in DOM");
				return;
			}

			payerBtn.addEventListener("click", async (event) => {
				event.preventDefault();
				console.log("✅ Payer button clicked");

				try {
					// Grab values
					const client_id = document.getElementById("code")?.value?.trim();
					const receipt_date = document.getElementById("date")?.value?.trim();
					const insu = document.getElementById("insu")?.value?.trim();
					const cat = document.getElementById("categorie")?.value?.trim();
					//
					const tmElement = 0;
					const tmAmount = document.getElementById("tm-amount").textContent.trim()? tmElement : "0";
					const tmValue = parseInt(tmAmount, 10) || 0;

					const service = document.getElementById("service")?.value?.trim();
					const user = document.getElementById("userId")?.value?.trim();
					const tm_type = document.getElementById("tm_type")?.value?.trim();
					const tm_item = document.getElementById("tm_item")?.value?.trim();

					// Check required fields
					if (!client_id || !receipt_date || !service || !user || !insu || cat === undefined) {
						console.error("❌ Missing one or more required fields.");
						alert("Missing required information.");
						return;
					}

					// Insert TM if needed
					if (tmValue > 0 && insu.toUpperCase() !== "MUSA") {
						const formData = new URLSearchParams({
							client_id,
							insu,
							date: receipt_date,
							service,
							user,
							tm_type,
							tm_item,
							unityp: tmValue,
							cat
						}).toString();

						try {
							const tmResponse = await fetch(`${base_url}app/api/insert_tm.php`, {
								method: "POST",
								headers: {
									"Content-Type": "application/x-www-form-urlencoded"
								},
								body: formData
							});

							if (!tmResponse.ok) {
								console.warn("⚠️ TM insert failed:", tmResponse.status);
							} else {
								console.log("✅ TM data inserted.");
							}
						} catch (err) {
							console.error("❌ TM fetch error:", err);
						}
					} else {
						console.log("ℹ️ TM insert skipped (no amount or MUSA).");
					}

					// Insert receipt (always attempt regardless of TM insert)
					const receiptPayload = {
						client_id,
						receipt_date,
						all: 1
					};

					const receiptRes = await fetch(`${base_url}app/api/insert_receipt.php`, {
						method: "POST",
						headers: {
							"Content-Type": "application/json"
						},
						body: JSON.stringify(receiptPayload)
					});

					const receiptResult = await receiptRes.json();
					console.log("📦 Receipt API response:", receiptResult);

					if (receiptResult.status === "success") {
						console.log("✅ Receipt inserted successfully");

						// Update UI
						if (printBtn) printBtn.style.display = "inline-block";

						payerBtn.textContent = "PRINT";
						payerBtn.classList.remove("btn-primary");
						payerBtn.classList.add("btn-success");

						if (receiptBox) {
							receiptBox.style.border = "3px solid green";
						}

						// Refresh iframe (if inside iframe)
						if (window.self !== window.top) {
							location.reload();
						}

						// Optional update
						if (typeof fetchOrders === "function") {
							fetchOrders(client_id, receipt_date, insu, cat);
						}
					} else {
						console.warn("❌ Receipt insert failed:", receiptResult.message);
						alert("Receipt failed: " + receiptResult.message);
					}

				} catch (mainErr) {
					console.error("❌ Main error in payerBtn handler:", mainErr);
				}
			});
		});

		// Print function
		function printDiv(divId) {
			const printContents = document.getElementById(divId).innerHTML;
			const originalContents = document.body.innerHTML;
			document.body.innerHTML = printContents;
			window.print();
			document.body.innerHTML = originalContents;
			location.reload();
		}
	</script>


	<script src="../../app/views/js/manage_orders_details.js"></script>
</body>

</html>