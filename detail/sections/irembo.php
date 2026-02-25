<?php
session_start();
include __DIR__ . '/../../link_base_url.php';

include_once(__DIR__ . '/../../app/api/get_address.php');
include_once(__DIR__ . '/../../app/api/get_receipt.php');

$client_id = $_GET['code'] ?? null;
$name      = htmlspecialchars($_GET['name'] ?? '');
$insu      = htmlspecialchars($_GET['insu'] ?? '');
$service   = htmlspecialchars($_GET['service'] ?? '17');
$perc      = $_GET['percentage'] ?? 0;
$cat       = $_GET['cat'] ?? 0;
$date      = htmlspecialchars($_GET['date'] ?? date('Y-m-d'));
$user      = $_SESSION['user_id'] ?? '';
$paid      = isset($_POST['paid']) ? 1 : 0;

// Fallbacks
$district    = $district ?? ($ds ?? '');
$hc          = $hc ?? '';
$no          = $no ?? '';
$borderColor = $borderColor ?? '#22c55e';
?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" lang="en">
<head>
    <meta charset="utf-8">
    <title>Print Receipt</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
    <link href="../css/bill.css" rel="stylesheet" type="text/css" />

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://dashboard.irembopay.com/assets/payment/inline.js"></script>

    <style>
        :root{
            /* ✅ Change to 58mm if your POS printer is 58mm */
            --paper-w: 80mm;
            --paper-inner: 76mm;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 0;
            overflow-x: hidden;
            font-family: Tahoma, Arial, sans-serif;
            background: #f3f4f6;
        }

        .controls-bar {
            position: fixed;
            top: 4px;
            left: 8px;
            z-index: 9999;
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .btn {
            border: none;
            border-radius: 5px;
            padding: 6px 10px;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            color: #fff;
            line-height: 1;
            white-space: nowrap;
        }

        .btn:disabled {
            opacity: .6;
            cursor: not-allowed;
        }

        .btn-print { background: #111827; display: none; }
        .btn-cash { background: #198754; }
        .btn-irembo { background: #0d6efd; }

        .status-badge {
            background: #fff7ed;
            color: #9a3412;
            border: 1px solid #fed7aa;
            border-radius: 999px;
            padding: 4px 8px;
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
        }

        .status-processing {
            background: #eff6ff !important;
            color: #1d4ed8 !important;
            border-color: #bfdbfe !important;
        }

        .status-paid {
            background: #ecfdf5 !important;
            color: #065f46 !important;
            border-color: #a7f3d0 !important;
        }

        /* Screen preview (small card) */
        #printMe {
            position: relative;
            margin-top: 42px;
            margin-left: 8px;
            width: 300px;
            background: #fff;
            overflow: visible;
            box-shadow: 0 0 10px rgba(0,0,0,.18);
            border: solid 2px <?= htmlspecialchars($borderColor) ?>;
            border-radius: 6px;
            font-size: 10px;
            padding: 10px 8px;
        }

        #receipt {
            text-align: center;
        }

        #receipt table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 9px;
        }

        #orders-body td {
            padding: 2px 0;
            vertical-align: top;
            word-break: break-word;
            white-space: normal;
            line-height: 1.2;
        }

        .line-row {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            align-items: flex-start;
        }

        .line-row strong {
            white-space: nowrap;
        }

        .money {
            font-weight: 700;
            text-align: right;
        }

        .muted {
            color: #444;
        }

        hr {
            border: none;
            border-top: 1px dashed #777;
            margin: 6px 0;
        }

        .mini {
            font-size: 9px;
            line-height: 1.2;
        }

        /* ✅ POS PRINT STYLES */
        @media print {
            @page {
                /* Thermal roll paper */
                size: var(--paper-w) auto;
                margin: 0;
            }

            html, body {
                width: var(--paper-w) !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
                overflow: visible !important;
            }

            .controls-bar {
                display: none !important;
            }

            #printMe {
                position: static !important;
                width: var(--paper-inner) !important;
                max-width: var(--paper-inner) !important;
                min-height: auto !important;
                height: auto !important;
                margin: 0 auto !important;
                padding: 2mm 1.5mm !important;
                border: 0 !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                overflow: visible !important;
                font-size: 10px !important;
                page-break-inside: avoid !important;
            }

            #receipt {
                width: 100% !important;
                text-align: center !important;
            }

            #receipt table {
                width: 100% !important;
                font-size: 9px !important;
            }

            #orders-body td {
                padding: 1px 0 !important;
                line-height: 1.15 !important;
            }

            hr {
                margin: 4px 0 !important;
                border-top: 1px dashed #000 !important;
            }

            /* Make text darker on thermal printers */
            * {
                color: #000 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>

<body>

    <!-- Hidden Inputs for JS -->
    <input type="hidden" id="code" value="<?= htmlspecialchars($client_id ?? '') ?>" />
    <input type="hidden" id="date" value="<?= htmlspecialchars($date) ?>" />
    <input type="hidden" id="insu" value="<?= htmlspecialchars($insu) ?>" />
    <input type="hidden" id="userId" value="<?= htmlspecialchars($user) ?>" />
    <input type="hidden" id="service" value="<?= htmlspecialchars($service) ?>" />
    <input type="hidden" id="tm_type" value="TM" />
    <input type="hidden" id="tm_item" value="TM-<?= htmlspecialchars($insu) ?>" />
    <input type="hidden" id="categorie" value="<?= htmlspecialchars($cat) ?>" />

    <!-- Top controls -->
    <div class="controls-bar">
        <span id="paymentStatusBadge" class="status-badge">UNPAID</span>

        <button id="printBtn" class="btn btn-print" type="button" onclick="printDiv('printMe')">PRINT</button>

        <button type="button" id="payCashBtn" class="btn btn-cash">PAY CASH</button>

        <button type="button" id="payerBtn" class="btn btn-irembo">PAY WITH IREMBO</button>
    </div>

    <!-- Receipt -->
    <div class="printme" id="printMe">
        <div id="receipt">
            <div class="mini">
                <strong>REPUBLIC OF RWANDA</strong><br>
                <strong>MINISTRY OF HEALTH</strong><br>
                <?= strtoupper(htmlspecialchars($district)) ?> DISTRICT<br>
                <?= strtoupper(htmlspecialchars($hc)) ?> HC<br>
                <hr>
                <strong>RECEIPT #: <?= htmlspecialchars($no) ?></strong><br>
                CLIENT (#:<?= htmlspecialchars($client_id ?? '') ?>)<br>
                INSURANCE (#:<?= htmlspecialchars($insu) ?>)<br>
                <strong><?= $name ?></strong><br>
                <hr>
            </div>

            <table>
                <tbody id="orders-body">
                    <!-- Filled by JS -->
                </tbody>
            </table>

            <hr>

            <div class="mini" style="text-align:left;">
                <div class="line-row">
                    <strong>TOTAL:</strong>
                    <span class="money" id="total-amount">0 RWF</span>
                </div>

                <?php if (!in_array($insu, ['PRIVE'])) : ?>
                    <div class="line-row">
                        <strong>TM-Ambulance:</strong>
                        <span class="money" id="tm-ambulance-amount">0 RWF</span>
                    </div>
                    <div class="line-row">
                        <strong>TM:</strong>
                        <span class="money" id="tm-amount">0 RWF</span>
                    </div>
                <?php endif; ?>

                <?php if (!in_array($insu, ['PRIVE', 'MUSA'])) : ?>
                    <div class="line-row">
                        <strong>Total (insured):</strong>
                        <span class="money" id="total-insured">0 RWF</span>
                    </div>
                    <div class="line-row">
                        <strong>Total (not insured):</strong>
                        <span class="money" id="total-not-insured">0 RWF</span>
                    </div>
                    <div class="line-row">
                        <strong>TOTAL DUE:</strong>
                        <span class="money" id="tot-due-amount">0 RWF</span>
                    </div>
                <?php endif; ?>
            </div>

            <hr>

            <div class="mini muted" style="text-align:left;">
                Date: <?= date('d/m/Y') . ' @ ' . date('H:i:s') ?><br>
                By: <?= htmlspecialchars($_SESSION['name'] ?? '') ?>
            </div>
        </div>
    </div>

    <script src="../../app/views/js/manage_orders_bill.js"></script>
    <script>
        const base_url = "<?= BASE_URL ?>";

        function parseMoney(value) {
            // "2,000 RWF" => 2000
            return parseInt(String(value || "").replace(/[^\d]/g, ""), 10) || 0;
        }

        function setStatus(text, type = "") {
            const badge = document.getElementById("paymentStatusBadge");
            if (!badge) return;
            badge.textContent = text;
            badge.classList.remove("status-processing", "status-paid");
            if (type) badge.classList.add(type);
        }

        function getAmounts(insu) {
            let tmValue = 0;
            let tmAmbValue = 0;

            if (insu && insu !== "PRIVE") {
                tmValue = parseMoney(document.getElementById("tm-amount")?.textContent || "0");
                tmAmbValue = parseMoney(document.getElementById("tm-ambulance-amount")?.textContent || "0");
            }

            const dueEl = document.getElementById("tot-due-amount") || document.getElementById("total-amount");
            const totalDue = parseMoney(dueEl?.textContent || "0");

            return { tmValue, tmAmbValue, totalDue };
        }

        function finalizeUI(mode) {
            const printBtn = document.getElementById("printBtn");
            const payCashBtn = document.getElementById("payCashBtn");
            const payerBtn = document.getElementById("payerBtn");
            const receiptBox = document.getElementById("printMe");

            if (payCashBtn) payCashBtn.style.display = "none";
            if (payerBtn) payerBtn.style.display = "none";
            if (printBtn) printBtn.style.display = "inline-block";
            if (receiptBox) receiptBox.style.border = "2px solid green";

            if (mode === "CASH") {
                setStatus("PAID (CASH)", "status-paid");
            } else {
                setStatus("PAYMENT INITIATED", "status-processing");
            }
        }

        async function sendPayment(paymentType) {
            const client_id = document.getElementById("code")?.value?.trim();
            const receipt_date = document.getElementById("date")?.value?.trim();
            const insu = document.getElementById("insu")?.value?.trim();
            const cat = document.getElementById("categorie")?.value?.trim();
            const service = document.getElementById("service")?.value?.trim();
            const user = document.getElementById("userId")?.value?.trim();
            const tm_type = document.getElementById("tm_type")?.value?.trim();
            const tm_item = document.getElementById("tm_item")?.value?.trim();

            const payCashBtn = document.getElementById("payCashBtn");
            const payerBtn = document.getElementById("payerBtn");

            const { tmValue, tmAmbValue, totalDue } = getAmounts(insu);

            if (!client_id || !receipt_date || !service || !user || !insu || cat === undefined) {
                alert("Missing required information.");
                return null;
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
                cat,
                total_due: totalDue,
                payment_type: paymentType // CASH | IREMBO
            }).toString();

            try {
                setStatus("PROCESSING...", "status-processing");
                if (payCashBtn) payCashBtn.disabled = true;
                if (payerBtn) payerBtn.disabled = true;

                const response = await fetch(base_url + "../../app/api/insert_tm_and_receipt.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: formData
                });

                const result = await response.json();
                console.log("API response:", result);

                if (result.status !== "success") {
                    setStatus("UNPAID");
                    if (payCashBtn) payCashBtn.disabled = false;
                    if (payerBtn) payerBtn.disabled = false;
                    alert("Failed: " + (result.message || "Unknown error"));
                    return null;
                }

                return result;
            } catch (err) {
                console.error("Payment error:", err);
                setStatus("UNPAID");
                if (payCashBtn) payCashBtn.disabled = false;
                if (payerBtn) payerBtn.disabled = false;
                alert("Unexpected error occurred while processing.");
                return null;
            }
        }

        document.addEventListener("DOMContentLoaded", () => {
            const printBtn = document.getElementById("printBtn");
            const payCashBtn = document.getElementById("payCashBtn");
            const payerBtn = document.getElementById("payerBtn");

            const client_id = document.getElementById("code")?.value?.trim();
            const receipt_date = document.getElementById("date")?.value?.trim();
            const insu = document.getElementById("insu")?.value?.trim();
            const cat = document.getElementById("categorie")?.value?.trim();

            // Load line items
            fetchOrders(client_id, receipt_date, insu, cat);

            // CASH
            payCashBtn?.addEventListener("click", async (e) => {
                e.preventDefault();
                const result = await sendPayment("CASH");
                if (!result) return;
                finalizeUI("CASH");
            });

            // IREMBO
            payerBtn?.addEventListener("click", async (e) => {
                e.preventDefault();
                const result = await sendPayment("IREMBO");
                if (!result) return;

                if (result.irembo && result.irembo.invoiceNumber) {
                    IremboPay.initiate({
                        publicKey: "pk_live_8bd33fbdba6e4002a7bfc55cc258d85b",
                        invoiceNumber: result.irembo.invoiceNumber,
                        locale: IremboPay.locale.EN,
                        callback: function(err, data) {
                            if (err) {
                                console.error("Irembo error:", err);
                                alert(err.error || "Irembo payment failed");
                                setStatus("UNPAID");
                                if (payCashBtn) payCashBtn.disabled = false;
                                if (payerBtn) payerBtn.disabled = false;
                                return;
                            }
                            alert("Payment initiated successfully. Complete it on your phone.");
                        }
                    });
                    finalizeUI("IREMBO");
                } else {
                    alert(result.message || "Irembo payment initiated.");
                    finalizeUI("IREMBO");
                }
            });

            // Print
            printBtn?.addEventListener("click", () => {
                printDiv("printMe");
            });
        });

        function printDiv(divId) {
            // ✅ Use @media print (POS optimized)
            window.print();
        }
    </script>
</body>
</html>