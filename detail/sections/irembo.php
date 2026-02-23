<?php
session_start();
include __DIR__ . '/../../link_base_url.php';

include_once(__DIR__ . '/../../app/api/get_address.php');
include_once(__DIR__ . '/../../app/api/get_receipt.php');

$client_id = $_GET['code'] ?? null;
$name = htmlspecialchars($_GET['name'] ?? '');
$insu = htmlspecialchars($_GET['insu'] ?? '');
$service = htmlspecialchars($_GET['service'] ?? '17');
$cat = $_GET['cat'] ?? 0;
$date = htmlspecialchars($_GET['date'] ?? date('Y-m-d'));
$user = $_SESSION['user_id'] ?? '';
?>

<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta charset="utf-8">
    <title>Print Receipt</title>
    <link href="../css/bill.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://dashboard.irembopay.com/assets/payment/inline.js"></script>
</head>

<body style="overflow-x:hidden;">

    <!-- ===== CONTEXT FOR JS ===== -->
    <input type="hidden" id="code" value="<?= $client_id ?>">
    <input type="hidden" id="date" value="<?= $date ?>">
    <input type="hidden" id="insu" value="<?= $insu ?>">
    <input type="hidden" id="userId" value="<?= $user ?>">
    <input type="hidden" id="service" value="<?= $service ?>">
    <input type="hidden" id="tm_type" value="TM">
    <input type="hidden" id="tm_item" value="TM-<?= $insu ?>">
    <input type="hidden" id="categorie" value="<?= $cat ?>">

    <button id="printBtn" class="button" style="display:none; position:absolute; left:267px; top:3px;"
        onclick="printDiv('printMe')">Print</button>
    <button type="button" id="payCashBtn" class="button"
        style="position:absolute; left:410px; top:3px; background:#198754;">
        PAY WITH CASH
    </button>


    <button type="button" id="payerBtn" class="button"
        style="position:absolute; left:267px; top:3px; background-color: #007bff; color: white; border: none; padding: 5px 10px; border-radius: 3px;">
        <span>PAY WITH IREMBO</span>
    </button>

    <!-- ===== RECEIPT  ===== -->
    <div class="printme" id="printMe"
        style="position: fixed; background-color:#FFF; overflow:auto;          min-height:220px; height:auto; width:230px; top:1px;  left:10px; border:3px solid <?= $borderColor ?>;           font-size:10px;       padding:10px;">
        <div id="receipt" style="text-align:center;">
            <font size="-2" face="Tahoma">
                REPUBLIC OF RWANDA<br>
                MINISTRY OF HEALTH<br>
                <?= strtoupper($district) ?> DISTRICT<br>
                <?= strtoupper($hc) ?> HC<br>
                <hr>
                RECEIPT #: <?= $no ?><br>
                CLIENT (#<?= $client_id ?>)<br>
                INSURANCE (#<?= $insu ?>)<br>
                <strong><?= $name ?></strong><br>
                <hr>

                <table>
                    <tbody id="orders-body"></tbody>
                </table>
                <hr>

                <div>
                    <strong>TOTAL:</strong> <span id="total-amount">0 RWF</span><br>

                    <?php if ($insu !== 'PRIVE'): ?>
                    <strong>TM-Ambulance:</strong> <span id="tm-ambulance-amount">0 RWF</span><br>
                    <strong>TM:</strong> <span id="tm-amount">0 RWF</span><br>
                    <?php endif; ?>

                    <?php if (!in_array($insu, ['PRIVE', 'MUSA'])): ?>
                    <strong>Total (insured):</strong> <span id="total-insured">0 RWF</span><br>
                    <strong>Total (not insured):</strong> <span id="total-not-insured">0 RWF</span><br>
                    <strong>TOTAL DUE:</strong> <span id="tot-due-amount">0 RWF</span><br>
                    <?php endif; ?>
                </div>

                <hr>
                Date: <?= date('d/m/Y H:i:s') ?><br>
                By: <?= htmlspecialchars($_SESSION['name'] ?? '') ?>
            </font>
        </div>
    </div>

    <!-- ===== ITEMS + TOTALS LOGIC  ===== -->
    <script src="../../app/views/js/manage_orders_bill.js"></script>
    <script>
    const base_url = "<?= BASE_URL ?>";

    document.addEventListener("DOMContentLoaded", () => {
        const payerBtn = document.getElementById("payerBtn"); // IREMBO
        const payCashBtn = document.getElementById("payCashBtn"); // CASH
        const printBtn = document.getElementById("printBtn");

        const client_id = document.getElementById("code")?.value || "";
        const receipt_date = document.getElementById("date")?.value || "";
        const insu = document.getElementById("insu")?.value || "";
        const cat = document.getElementById("categorie")?.value || "";
        const service = document.getElementById("service")?.value || "";
        const user = document.getElementById("userId")?.value || "";
        const tm_type = document.getElementById("tm_type")?.value || "TM";
        const tm_item = document.getElementById("tm_item")?.value || "";

        // 🔥 Load initial state
        fetchOrders(client_id, receipt_date, insu, cat);

        // ===============================
        // Helper: Read totals
        // ===============================
        function getAmounts() {
            let tm = 0;
            let amb = 0;

            if (insu !== "PRIVE") {
                const tmEl = document.getElementById("tm-amount");
                const ambEl = document.getElementById("tm-ambulance-amount");

                tm = tmEl ? parseInt(tmEl.textContent.replace(/\D/g, ""), 10) || 0 : 0;
                amb = ambEl ? parseInt(ambEl.textContent.replace(/\D/g, ""), 10) || 0 : 0;
            }

            const dueEl =
                document.getElementById("tot-due-amount") ||
                document.getElementById("total-amount");

            const total_due = dueEl ?
                parseInt(dueEl.textContent.replace(/\D/g, ""), 10) || 0 :
                0;

            return {
                tm,
                amb,
                total_due
            };
        }

        function buildPayload(payment_type) {
            const {
                tm,
                amb,
                total_due
            } = getAmounts();

            return new URLSearchParams({
                client_id,
                insu,
                date: receipt_date,
                service,
                user,
                tm_type,
                tm_item,
                unityp: tm,
                ambulance: amb,
                cat,
                total_due,
                payment_type
            }).toString();
        }

        // ===============================
        // CASH PAYMENT
        // ===============================
        payCashBtn?.addEventListener("click", async () => {
            try {
                const payload = buildPayload("CASH");

                const res = await fetch(
                    base_url + "../../app/api/insert_tm_and_receipt.php", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/x-www-form-urlencoded"
                        },
                        body: payload
                    }
                );

                const result = await res.json();

                if (result.status !== "success") {
                    alert(result.message || "Cash payment failed");
                    return;
                }

                // 🔥 Re-check backend state
                await fetchOrders(client_id, receipt_date, insu, cat);

            } catch (err) {
                console.error(err);
                alert("Unexpected error occurred.");
            }
        });

        // ===============================
        // IREMBO PAYMENT
        // ===============================
        payerBtn?.addEventListener("click", async () => {
            try {
                const payload = buildPayload("IREMBO");

                const res = await fetch(
                    base_url + "../../app/api/insert_tm_and_receipt.php", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/x-www-form-urlencoded"
                        },
                        body: payload
                    }
                );

                const result = await res.json();

                if (result.status !== "success") {
                    alert(result.message || "Payment initiation failed");
                    return;
                }

                if (result.irembo && result.irembo.invoiceNumber) {
                    IremboPay.initiate({
                        publicKey: "pk_live_8bd33fbdba6e4002a7bfc55cc258d85b",
                        invoiceNumber: result.irembo.invoiceNumber,
                        locale: IremboPay.locale.EN,
                        callback: async function(err, data) {
                            if (err) {
                                alert(err.error || "Payment failed");
                                return;
                            }

                            alert("Payment initiated. Complete it on your phone.");

                            // 🔥 Re-check backend after initiation
                            await fetchOrders(client_id, receipt_date, insu, cat);
                        }
                    });
                }

            } catch (err) {
                console.error(err);
                alert("Unexpected error occurred.");
            }
        });

        // ===============================
        // OPTIONAL: AUTO REFRESH (RECOMMENDED)
        // ===============================
        // setInterval(() => {
        // fetchOrders(client_id, receipt_date, insu, cat);
        // }, 5000); // Check every 5 seconds

    });

    // ===============================
    // PRINT
    // ===============================
    function printDiv(id) {
        const content = document.getElementById(id).innerHTML;
        document.body.innerHTML = content;
        window.print();
        location.reload();
    }
    </script>



</body>

</html>