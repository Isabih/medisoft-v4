<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml">
<?php
session_start(); // Start the session
include __DIR__ . '/../../link_base_url.php';

include_once(__DIR__ . '/../../app/api/get_address.php');
include_once(__DIR__ . '/../../app/api/get_receipt.php');

$client_id = $_GET['code'] ?? null;
$name = htmlspecialchars($_GET['name'] ?? '');
$insu = htmlspecialchars($_GET['insu'] ?? '');
$service = htmlspecialchars($_GET['service'] ?? '');
$perc = htmlspecialchars($_GET['percentage'] ?? 0);
$cat = $_GET['cat'] ?? 0;
$date = htmlspecialchars($_GET['date'] ?? date('Y-m-d'));
$user = $_SESSION['user_id'] ?? '';
$paid = isset($_POST['paid']) ? 1 : 0;
?>

<head>
    <meta charset="utf-8">
    <title>Print Receipt</title>
    <link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
    <link href="../css/bill.css" rel="stylesheet" type="text/css" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Sandbox inline script (switch to production if needed) -->
    <script src="https://dashboard.irembopay.com/assets/payment/inline.js"></script>
</head>

<body style="overflow-x:hidden;">

    <!-- Hidden Inputs for JS -->
    <input type="hidden" id="code" value="<?php echo $client_id; ?>" />
    <input type="hidden" id="date" value="<?php echo $date; ?>" />
    <input type="hidden" id="insu" value="<?php echo $insu; ?>" />
    <input type="hidden" id="userId" value="<?php echo $user; ?>" />
    <input type="hidden" id="service" value="17" />
    <input type="hidden" id="tm_type" value="TM" />
    <input type="hidden" id="tm_item" value="TM-<?php echo $insu; ?>" />
    <input type="hidden" id="categorie" value="<?php echo $cat; ?>" />

    <button id="printBtn" class="button" style="display:none; position:absolute; left:267px; top:3px;"
        onclick="printDiv('printMe')">Print</button>

    <style>
    .pay-btn {
        position: absolute;
        top: 3px;
        color: #fff;
        border: none;
        padding: 8px 18px;
        font-size: 14px;
        font-weight: bold;
        border-radius: 6px;
        cursor: pointer;
        transition: transform 0.2s ease-in-out;
    }

    #payCashBtn {
        left: 267px;
        background-color: #198754;
        /* green */
        animation: pulseGreen 1.5s infinite;
    }

    #payCashBtn:hover {
        transform: scale(1.08);
        background-color: #146c43;
    }

    #payIremboBtn {
        left: 427px;
        /* a bit to the right of cash */
        background-color: #007bff;
        /* blue */
        animation: pulseBlue 1.5s infinite;
    }

    #payIremboBtn:hover {
        transform: scale(1.08);
        background-color: #0056b3;
    }

    @keyframes pulseBlue {
        0% {
            box-shadow: 0 0 0 0 rgba(0, 123, 255, 0.7);
        }

        70% {
            box-shadow: 0 0 12px 8px rgba(0, 123, 255, 0);
        }

        100% {
            box-shadow: 0 0 0 0 rgba(0, 123, 255, 0);
        }
    }

    @keyframes pulseGreen {
        0% {
            box-shadow: 0 0 0 0 rgba(25, 135, 84, 0.7);
        }

        70% {
            box-shadow: 0 0 12px 8px rgba(25, 135, 84, 0);
        }

        100% {
            box-shadow: 0 0 0 0 rgba(25, 135, 84, 0);
        }
    }

    .printme {
        position: fixed;
        top: 50px;
        left: 50%;
        transform: translateX(-50%);
        background-color: #FFF;
        overflow-y: auto;
        height: 400px;
        width: 600px;
        box-shadow: 0px 0px 15px rgba(0, 0, 0, 0.3);
        border: solid 3px <?php echo $borderColor ?? '#0a0';
        ?>;
        font-size: 14px;
        padding: 15px;
        border-radius: 8px;
    }
    </style>

    <!-- Two buttons above the invoice -->
    <button type="button" id="payCashBtn" class="pay-btn">PAY CASH</button>
    <button type="button" id="payIremboBtn" class="pay-btn">PAY WITH IREMBO</button>

    <div class="printme" id="printMe">
        <div id="receipt" style="margin:auto; text-align:center;">
            <font face="Tahoma, Geneva, sans-serif">
                <div class="center">
                    REPUBLIC OF RWANDA<br>
                    MINISTRY OF HEALTH<br>
                    <?php echo strtoupper($district ?? ''); ?> DISTRICT<br>
                    <?php echo strtoupper($hc ?? ''); ?> HC<br>
                    <hr>
                    RECEIPT #: <?php echo (int)($no ?? 0); ?><br>
                    <b>INVOICE #:</b> <span id="invoice-number">—</span><br>
                    CLIENT (#:<?php echo $client_id; ?>)<br>
                    INSURANCE (#:<?php echo $insu; ?>)<br>
                    <strong><?php echo $name; ?></strong><br>
                    <hr>
                </div>

                <table style="width:100%; text-align:left;">
                    <tbody id="orders-body">
                        <!-- Orders inserted by JS -->
                    </tbody>
                </table>
                <hr>

                <div style="text-align:left;">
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
                Date: <?php echo date('d/m/Y @ H:i:s'); ?>&nbsp;&nbsp;
                By: <?php echo htmlspecialchars($_SESSION['name'] ?? ''); ?><br>
            </font>
        </div>
    </div>

    <script>
    const base_url = "<?= BASE_URL ?>";

    function getTotals() {
        const dueEl = document.getElementById("tot-due-amount") || document.getElementById("total-amount");
        const totalDue = dueEl ? (parseInt(dueEl.textContent.replace(/[^\d]/g, ''), 10) || 0) : 0;
        const tm = parseInt((document.getElementById("tm-amount").textContent || '').replace(/[^\d]/g, ''), 10) || 0;
        const amb = parseInt((document.getElementById("tm-ambulance-amount").textContent || '').replace(/[^\d]/g, ''),
            10) || 0;
        return {
            totalDue,
            tm,
            amb
        };
    }

    async function postReceipt({
        totalDue,
        tm,
        amb
    }) {
        const payload = {
            client_id: document.getElementById("code")?.value?.trim(),
            insu: document.getElementById("insu")?.value?.trim(),
            date: document.getElementById("date")?.value?.trim(),
            service: document.getElementById("service")?.value?.trim(),
            user: document.getElementById("userId")?.value?.trim(),
            tm_type: document.getElementById("tm_type")?.value?.trim(),
            tm_item: document.getElementById("tm_item")?.value?.trim(),
            unityp: tm,
            ambulance: amb,
            cat: document.getElementById("categorie")?.value?.trim(),
            total_due: totalDue
        };

        const res = await fetch(base_url + `../../app/api/insert_tm_and_receipt.php`, {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body: new URLSearchParams(payload).toString()
        });
        return res.json();
    }

    document.addEventListener("DOMContentLoaded", () => {
        const payCashBtn = document.getElementById("payCashBtn");
        const payIremboBtn = document.getElementById("payIremboBtn");
        const printBtn = document.getElementById("printBtn");
        const invoiceEl = document.getElementById("invoice-number");
        const receiptBox = document.getElementById("printMe");

        if (!payCashBtn || !payIremboBtn) return;

        // Pay CASH: create receipt, do NOT trigger Irembo checkout
        payCashBtn.addEventListener("click", async (e) => {
            e.preventDefault();
            const {
                totalDue,
                tm,
                amb
            } = getTotals();

            try {
                payCashBtn.disabled = true;
                payIremboBtn.disabled = true;
                payCashBtn.textContent = "Processing...";

                const result = await postReceipt({
                    totalDue,
                    tm,
                    amb
                });
                console.log("🧾 CASH response:", result);

                if (result.status !== "success") {
                    alert("Failed: " + result.message);
                    payCashBtn.disabled = false;
                    payIremboBtn.disabled = false;
                    payCashBtn.textContent = "PAY CASH";
                    return;
                }

                // Mark invoice field for visibility
                if (invoiceEl) invoiceEl.textContent = "CASH";
                payCashBtn.style.display = "none";
                payIremboBtn.style.display = "none";
                printBtn.style.display = "inline-block";
                if (receiptBox) receiptBox.style.border = "3px solid green";
            } catch (err) {
                console.error(err);
                alert("An unexpected error occurred while processing.");
                payCashBtn.disabled = false;
                payIremboBtn.disabled = false;
                payCashBtn.textContent = "PAY CASH";
            }
        });

        // Pay with Irembo: same as before
        payIremboBtn.addEventListener("click", async (e) => {
            e.preventDefault();
            const {
                totalDue,
                tm,
                amb
            } = getTotals();

            try {
                payCashBtn.disabled = true;
                payIremboBtn.disabled = true;
                payIremboBtn.textContent = "Processing...";

                const result = await postReceipt({
                    totalDue,
                    tm,
                    amb
                });
                console.log("🧾 IREMBO response:", result);

                if (result.status !== "success") {
                    alert("Failed: " + result.message);
                    payCashBtn.disabled = false;
                    payIremboBtn.disabled = false;
                    payIremboBtn.textContent = "PAY WITH IREMBO";
                    return;
                }

                const invoiceNumber = result?.irembo?.invoiceNumber || result.invoiceNumber || "";
                if (invoiceEl && invoiceNumber) invoiceEl.textContent = invoiceNumber;

                if (invoiceNumber) {
                    IremboPay.initiate({
                        publicKey: "pk_live_8bd33fbdba6e4002a7bfc55cc258d85b",
                        invoiceNumber: invoiceNumber,
                        locale: IremboPay.locale.EN,
                        callback: (err, resp) => {
                            if (!err) {
                                console.log(" Payment success:", resp);
                            } else {
                                alert(" Payment failed: " + (err.error ||
                                    "Unknown error"));
                            }
                        }
                    });
                }

                payCashBtn.style.display = "none";
                payIremboBtn.style.display = "none";
                printBtn.style.display = "inline-block";
                if (receiptBox) receiptBox.style.border = "3px solid green";
            } catch (err) {
                console.error(err);
                alert("An unexpected error occurred while processing.");
                payCashBtn.disabled = false;
                payIremboBtn.disabled = false;
                payIremboBtn.textContent = "PAY WITH IREMBO";
            }
        });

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
            location.reload();
        };
        window.print();
    }
    </script>

    <script src="../../app/views/js/detail_btns.js" defer></script>
    <script src="../../app/views/js/manage_signeture.js" defer></script>
    <script src="../../app/views/js/manage_orders_details.js" defer></script>
</body>

</html>