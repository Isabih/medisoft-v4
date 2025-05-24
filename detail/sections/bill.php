<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml">
<?php
session_start(); // Start the session
include_once('../../app/api/get_address.php');  // populates $ds (district), $hc (health center)
include_once('../../app/api/get_receipt.php');  // populates $no, $code, $name, $insu, totals, etc.
$client_id = $_GET['code'] ?? null; // Get client ID from URL parameter
$name = htmlspecialchars($_GET['name']) ?? ''; // Escape special characters
$insu = htmlspecialchars($_GET['insu']) ?? ''; // Escape special characters
$service = htmlspecialchars($_GET['service']) ?? ''; // Escape special characters
$perc = htmlspecialchars($_GET['percentage']) ?? 0; // Escape special characters
$perc = htmlspecialchars($_GET['categorie']) ?? 0; // Escape special characters
$date = htmlspecialchars($_GET['date']) ?? date('Y-m-d'); // Escape special characters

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
    <input type="text" id="service" value="<?php echo $service; ?>" hidden />
    <input type="hidden" id="percentage" value="<?php echo $perc; ?>" />

    <button id="printBtn" class="button" style="display: none; position: absolute; left: 247px; top: 3px;"
        onclick="printDiv('printMe')">Print</button>

    <button type="button" id="payerBtn" class="button" style="position: absolute; left: 247px; top: 3px;">
        <span>PAYER</span>
    </button>


    <div class="printme" id="printMe"
        style="position: fixed; background-color:#FFF; overflow: auto; height: 220px; box-shadow:0px 0px 10px 0px; width: 230px; top: 1px; border:solid 3px <?php echo $borderColor; ?>; left:10px;">
        <div id="receipt">
            <div class="center">
                REPUBLIC OF RWANDA<br>
                MINISTRY OF HEALTH<br>
                <?php echo strtoupper($district); ?> DISTRICT<br>
                <?php echo strtoupper($hc); ?> HC<br>
                <hr>
                RECEIPT #: <?php echo $no; ?><br>
                CLIENT (#:<?php echo $client_id; ?>)<br>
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

                <?php if (!in_array($insu, ['PRIVE', 'MUSA'])) : ?>
                <div><strong>Total (insured):</strong> <span id="total-insured">0 RWF</span></div>
                <div><strong>Total (not insured):</strong> <span id="total-not-insured">0 RWF</span></div>
                <div><strong>TM:</strong> <span id="tm-amount">0</span></div>
                <div><strong>TM-Ambulance:</strong> <span id="tm-ambulance-amount">0 RWF</span></div>
                <div><strong>TOTAL DUE:</strong> <span id="tot-due-amount">0 RWF</span></div>
                <?php endif; ?>
            </div>

            <hr>
            Date: <?php echo date('d/m/Y') . ' @ ' . date('H:i:s'); ?><br>
            By: <?php echo $_SESSION['name']; ?><br>
        </div>
    </div>
    <script>
    // Function to handle the printing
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

            const client_id = document.getElementById("code")?.value;
            const receipt_date = document.getElementById("date")?.value;
            const insu = document.getElementById("insu")?.value;
            const cat = document.getElementById("percentage")?.value;
            const tmElement = document.getElementById("tm-amount").textContent;
            if (tmElement) {
                alert(tmElement);
            } else {
                console.error("Element with ID 'tm-amount' not found.");
            }
            if (!client_id || !receipt_date) {
                console.warn("Missing client_id or receipt_date");
                return;
            }

            const payload = {
                client_id: client_id,
                receipt_date: receipt_date,
                all: 1,
            };

            try {
                const response = await fetch(
                    "http://localhost/hie/medisoft/app/api/insert_receipt.php", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/json"
                        },
                        body: JSON.stringify(payload),
                    });

                const result = await response.json();
                console.log("📦 Response from insert_receipt.php:", result);

                if (result.status === "success") {
                    console.log("✅ Receipt inserted, updating UI...");

                    payerBtn.textContent = "PRINT";
                    payerBtn.classList.remove("btn-primary");
                    payerBtn.classList.add("btn-success");

                    payerBtn.onclick = () => window.print();

                    if (receiptBox) {
                        receiptBox.style.border = "3px solid green";
                    }

                    if (printBtn) {
                        printBtn.style.display = "none";
                    }

                    // Refresh data
                    fetchOrders(client_id, receipt_date, insu, cat);
                } else {
                    console.warn("❌ Insert failed:", result.message);
                }
            } catch (error) {
                console.error("❌ Error sending data to insert_receipt.php:", error);
            }
        });
    });
    </script>
    <script src="../../app/views/js/manage_orders_details.js"></script>
</body>

</html>