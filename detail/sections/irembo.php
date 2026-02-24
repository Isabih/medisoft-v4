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

// UI fallbacks only (logic unchanged)
$borderColor = $borderColor ?? '#22c55e';
$district = $district ?? '';
$hc = $hc ?? '';
$no = $no ?? '';
?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Print Receipt</title>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://dashboard.irembopay.com/assets/payment/inline.js"></script>

    <style>
        * { box-sizing: border-box; }

        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            overflow-x: hidden;
            font-family: Arial, Helvetica, sans-serif;
            color: #111;
            background: #eef2f5;
        }

        body {
            padding: 4px; /* compact */
        }

        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        /* Full-width invoice card */
        #printMe {
            width: 100%;
            max-width: 100%;
            margin: 0;
            background: #fff;
            border: 2px solid <?= htmlspecialchars($borderColor) ?>;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,.07);
            overflow: hidden;
            padding: 8px; /* compact */
        }

        /* =========================
           HEADER (compact)
        ========================== */
        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: stretch;
            gap: 8px;
            flex-wrap: wrap;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 6px;
            margin-bottom: 6px;
        }

        .brand-block {
            min-width: 220px;
            flex: 1 1 300px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            background: #fafafa;
            padding: 6px;
        }

        .invoice-header-right {
            min-width: 280px;
            flex: 1 1 420px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .invoice-title-card {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            background: #fff;
            padding: 6px;
            display: flex;
            justify-content: space-between;
            gap: 8px;
            align-items: flex-start;
            flex-wrap: wrap;
        }

        .invoice-title-left {
            min-width: 170px;
        }

        .invoice-title-right {
            min-width: 150px;
            text-align: right;
        }

        .header-actions {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            background: #fafafa;
            padding: 6px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .header-actions-left {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .header-actions-right {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 6px;
            flex-wrap: wrap;
            margin-left: auto;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            border-radius: 999px;
            padding: 3px 8px;     /* compact */
            font-size: 9px;       /* compact */
            font-weight: 700;
            border: 1px solid transparent;
            white-space: nowrap;
        }

        .status-unpaid {
            background: #fff7ed;
            color: #9a3412;
            border-color: #fed7aa;
        }

        .status-processing {
            background: #eff6ff;
            color: #1d4ed8;
            border-color: #bfdbfe;
        }

        .status-paid {
            background: #ecfdf5;
            color: #065f46;
            border-color: #a7f3d0;
        }

        .btnx {
            border: none;
            border-radius: 6px;
            padding: 5px 10px; /* compact */
            font-size: 10px;   /* compact */
            font-weight: 700;
            cursor: pointer;
            line-height: 1.2;
            white-space: nowrap;
        }

        .btn-print {
            display: none;
            background: #111827;
            color: #fff;
        }

        .btn-cash {
            background: #198754;
            color: #fff;
        }

        .btn-irembo {
            background: #0d6efd;
            color: #fff;
        }

        .btnx:disabled {
            opacity: .65;
            cursor: not-allowed;
        }

        .header-meta-line {
            font-size: 8px;
            color: #374151;
            line-height: 1.4;
        }

        .header-meta-line strong {
            color: #111827;
        }

        /* =========================
           BODY SECTIONS (compact)
        ========================== */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 6px;
            margin-bottom: 6px;
        }

        .info-card {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 6px;
            background: #fafafa;
            min-width: 0;
        }

        .section-label {
            font-size: 7px;
            font-weight: 700;
            color: #6b7280;
            text-transform: uppercase;
            margin-bottom: 2px;
            letter-spacing: .25px;
        }

        .items-box {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 6px;
            width: 100%;
        }

        .items-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        table.invoice-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9px;
            min-width: 100%;
        }

        table.invoice-table thead tr {
            background: #111827;
            color: #fff;
        }

        table.invoice-table th {
            padding: 5px 6px;
            font-weight: 700;
        }

        table.invoice-table th:nth-child(1) { text-align: left; }
        table.invoice-table th:nth-child(2),
        table.invoice-table th:nth-child(3) { text-align: center; width: 72px; white-space: nowrap; }
        table.invoice-table th:nth-child(4) { text-align: right; width: 100px; white-space: nowrap; }

        #orders-body td {
            padding: 4px 6px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 9px;
            color: #111827;
            vertical-align: top;
            line-height: 1.25;
        }

        #orders-body tr:nth-child(even) td {
            background: #fafafa;
        }

        #orders-body td:nth-child(2),
        #orders-body td:nth-child(3) {
            text-align: center;
            white-space: nowrap;
        }

        #orders-body td:nth-child(4) {
            text-align: right;
            white-space: nowrap;
            font-weight: 600;
        }

        .bottom-grid {
            display: grid;
            grid-template-columns: 1.35fr 1fr;
            gap: 6px;
            align-items: start;
        }

        .notes-card,
        .summary-card {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 6px;
            background: #fafafa;
        }

        .summary-card {
            background: #fff;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            gap: 5px;
            padding: 2px 0;
            border-bottom: 1px dashed #e5e7eb;
            font-size: 8px;
        }

        .summary-total-due {
            display: flex;
            justify-content: space-between;
            gap: 5px;
            padding: 3px 5px;
            margin-top: 4px;
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
            border-radius: 5px;
            font-size: 9px;
            font-weight: 700;
            color: #111827;
        }

        @media (max-width: 900px) {
            .info-grid {
                grid-template-columns: 1fr;
            }

            .invoice-title-right {
                text-align: left;
            }

            .bottom-grid {
                grid-template-columns: 1fr;
            }

            .header-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .header-actions-right {
                margin-left: 0;
                justify-content: flex-start;
            }
        }

        @media print {
            html, body {
                background: #fff !important;
                padding: 0 !important;
                margin: 0 !important;
                overflow: visible !important;
            }

            .header-actions {
                display: none !important;
            }

            #printMe {
                width: 100% !important;
                max-width: 100% !important;
                box-shadow: none !important;
                border-width: 1px !important;
                border-radius: 0 !important;
                margin: 0 !important;
                page-break-inside: avoid;
            }
        }
    </style>
</head>

<body>

    <!-- ===== CONTEXT FOR JS ===== -->
    <input type="hidden" id="code" value="<?= htmlspecialchars($client_id) ?>">
    <input type="hidden" id="date" value="<?= htmlspecialchars($date) ?>">
    <input type="hidden" id="insu" value="<?= htmlspecialchars($insu) ?>">
    <input type="hidden" id="userId" value="<?= htmlspecialchars($user) ?>">
    <input type="hidden" id="service" value="<?= htmlspecialchars($service) ?>">
    <input type="hidden" id="tm_type" value="TM">
    <input type="hidden" id="tm_item" value="TM-<?= htmlspecialchars($insu) ?>">
    <input type="hidden" id="categorie" value="<?= htmlspecialchars($cat) ?>">

    <!-- ===== INVOICE CARD ===== -->
    <div class="printme" id="printMe">

        <!-- Header -->
        <div class="invoice-header">

            <!-- LEFT: Brand -->
            <div class="brand-block">
                <div style="font-size:16px; font-weight:800; color:#111827; line-height:1;">MEDISOFT</div>
                <div style="margin-top:3px; font-size:8px; color:#4b5563; line-height:1.3;">
                    REPUBLIC OF RWANDA<br>
                    MINISTRY OF HEALTH<br>
                    <?= strtoupper(htmlspecialchars($district)) ?> DISTRICT<br>
                    <?= strtoupper(htmlspecialchars($hc)) ?> HC
                </div>
            </div>

            <!-- RIGHT: Invoice info + buttons -->
            <div class="invoice-header-right">

                <div class="invoice-title-card">
                    <div class="invoice-title-left">
                        <div style="font-size:14px; font-weight:800; color:#111827; line-height:1;">INVOICE</div>
                        <div style="margin-top:2px; font-size:8px; color:#6b7280;"># <?= htmlspecialchars($no) ?></div>
                        <div style="margin-top:3px; display:inline-block; background:#f3f4f6; border:1px solid #e5e7eb; padding:2px 5px; border-radius:5px; font-size:7px; color:#374151;">
                            Ref: <?= htmlspecialchars($no) ?>
                        </div>
                    </div>

                    <div class="invoice-title-right">
                        <div class="header-meta-line">
                            <div><span>Date:</span> <strong><?= date('d/m/Y') ?></strong></div>
                            <div><span>Time:</span> <strong><?= date('H:i:s') ?></strong></div>
                            <div><span>Insurance:</span> <strong><?= htmlspecialchars($insu) ?></strong></div>
                            <div><span>Client ID:</span> <strong>#<?= htmlspecialchars($client_id) ?></strong></div>
                        </div>
                    </div>
                </div>

                <!-- Buttons in header -->
                <div class="header-actions">
                    <div class="header-actions-left">
                        <span id="paymentStatusBadge" class="status-badge status-unpaid">UNPAID</span>
                    </div>

                    <div class="header-actions-right">
                        <button id="printBtn" class="btnx btn-print" onclick="printDiv('printMe')">
                            Print
                        </button>

                        <button type="button" id="payCashBtn" class="btnx btn-cash">
                            PAY CASH
                        </button>

                        <button type="button" id="payerBtn" class="btnx btn-irembo">
                            PAY WITH IREMBO
                        </button>
                    </div>
                </div>

            </div>
        </div>

        <!-- Info blocks row -->
        <div class="info-grid">
            <!-- From -->
            <div class="info-card">
                <div class="section-label">From</div>
                <div style="font-size:9px; font-weight:700; color:#111827;">Medisoft</div>
                <div style="font-size:8px; color:#374151; line-height:1.25; margin-top:2px;">
                    Ministry of Health Billing Unit<br>
                    <?= strtoupper(htmlspecialchars($district)) ?> District<br>
                    <?= strtoupper(htmlspecialchars($hc)) ?> HC
                </div>
            </div>

            <!-- Bill To -->
            <div class="info-card">
                <div class="section-label">Bill To</div>
                <div style="font-size:9px; font-weight:700; color:#111827;"><?= $name ?></div>
                <div style="font-size:8px; color:#374151; line-height:1.25; margin-top:2px;">
                    Client ID: #<?= htmlspecialchars($client_id) ?><br>
                    Insurance: <?= htmlspecialchars($insu) ?><br>
                    Service Ref: <?= htmlspecialchars($service) ?>
                </div>
            </div>

            <!-- Invoice Details -->
            <div class="info-card">
                <div class="section-label">Invoice Details</div>
                <div style="font-size:8px; color:#374151; line-height:1.35;">
                    <div style="display:flex; justify-content:space-between; gap:5px;">
                        <span>Invoice #</span>
                        <strong style="color:#111827;">#<?= htmlspecialchars($no) ?></strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; gap:5px;">
                        <span>Date</span>
                        <strong style="color:#111827;"><?= date('d/m/Y') ?></strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; gap:5px;">
                        <span>Time</span>
                        <strong style="color:#111827;"><?= date('H:i:s') ?></strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; gap:5px;">
                        <span>Insurance</span>
                        <strong style="color:#111827;"><?= htmlspecialchars($insu) ?></strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Items table -->
        <div class="items-box">
            <div class="items-table-wrap">
                <table class="invoice-table">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Qty</th>
                            <th>Rate</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody id="orders-body" style="background:#fff;">
                        <!-- Filled by JS -->
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Bottom row -->
        <div class="bottom-grid">
            <!-- Notes -->
            <div class="notes-card">
                <div class="section-label">Notes</div>
                <div style="font-size:8px; color:#374151; line-height:1.25;">
                    Generated by Medisoft billing system.<br>
                    Date: <?= date('d/m/Y H:i:s') ?><br>
                    By: <strong style="color:#111827;"><?= htmlspecialchars($_SESSION['name'] ?? '') ?></strong>
                </div>
            </div>

            <!-- Summary -->
            <div class="summary-card">
                <div class="section-label" style="margin-bottom:3px;">Summary</div>

                <div class="summary-row">
                    <span style="color:#374151;">TOTAL</span>
                    <strong id="total-amount" style="color:#111827;">0 RWF</strong>
                </div>

                <?php if ($insu !== 'PRIVE'): ?>
                <div class="summary-row">
                    <span style="color:#374151;">TM-Ambulance</span>
                    <strong id="tm-ambulance-amount" style="color:#111827;">0 RWF</strong>
                </div>
                <div class="summary-row">
                    <span style="color:#374151;">TM</span>
                    <strong id="tm-amount" style="color:#111827;">0 RWF</strong>
                </div>
                <?php endif; ?>

                <?php if (!in_array($insu, ['PRIVE', 'MUSA'])): ?>
                <div class="summary-row">
                    <span style="color:#374151;">Total (insured)</span>
                    <strong id="total-insured" style="color:#111827;">0 RWF</strong>
                </div>
                <div class="summary-row">
                    <span style="color:#374151;">Total (not insured)</span>
                    <strong id="total-not-insured" style="color:#111827;">0 RWF</strong>
                </div>
                <div class="summary-total-due">
                    <span>TOTAL DUE</span>
                    <strong id="tot-due-amount">0 RWF</strong>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ===== ITEMS + TOTALS LOGIC ===== -->
    <script src="../../app/views/js/manage_orders_bill.js"></script>
    <script>
    const base_url = "<?= BASE_URL ?>";

    // Resize parent iframe (same-origin)
    function resizeParentIframe() {
        try {
            const doc = document.documentElement;
            const body = document.body;
            const contentHeight = Math.max(
                body ? body.scrollHeight : 0,
                doc ? doc.scrollHeight : 0,
                body ? body.offsetHeight : 0,
                doc ? doc.offsetHeight : 0
            );

            if (window.frameElement && contentHeight > 0) {
                window.frameElement.style.height = (contentHeight + 12) + "px";
                window.frameElement.style.width = "100%";
            }
        } catch (e) {}
    }

    function triggerResizeLater() {
        resizeParentIframe();
        setTimeout(resizeParentIframe, 150);
        setTimeout(resizeParentIframe, 400);
        setTimeout(resizeParentIframe, 900);
    }

    document.addEventListener("DOMContentLoaded", () => {
        const payerBtn = document.getElementById("payerBtn"); // IREMBO
        const payCashBtn = document.getElementById("payCashBtn"); // CASH
        const printBtn = document.getElementById("printBtn");
        const receiptBox = document.getElementById("printMe");
        const statusBadge = document.getElementById("paymentStatusBadge");
        const ordersBody = document.getElementById("orders-body");

        // Observe full invoice for dynamic changes
        if (receiptBox && window.MutationObserver) {
            const observer = new MutationObserver(() => resizeParentIframe());
            observer.observe(receiptBox, { childList: true, subtree: true, characterData: true });
        }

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
        triggerResizeLater();

        // ===============================
        // Helper: Read totals
        // ===============================
        function getAmounts() {
            let tm = 0, amb = 0;

            if (insu !== "PRIVE") {
                const tmEl = document.getElementById("tm-amount");
                const ambEl = document.getElementById("tm-ambulance-amount");

                tm = tmEl ? parseInt(tmEl.textContent.replace(/\D/g, ""), 10) || 0 : 0;
                amb = ambEl ? parseInt(ambEl.textContent.replace(/\D/g, ""), 10) || 0 : 0;
            }

            const dueEl =
                document.getElementById("tot-due-amount") ||
                document.getElementById("total-amount");

            const total_due = dueEl
                ? parseInt(dueEl.textContent.replace(/\D/g, ""), 10) || 0
                : 0;

            return { tm, amb, total_due };
        }

        function buildPayload(payment_type) {
            const { tm, amb, total_due } = getAmounts();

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

        function setStatus(text, type) {
            if (!statusBadge) return;
            statusBadge.textContent = text;
            statusBadge.classList.remove("status-unpaid", "status-processing", "status-paid");
            statusBadge.classList.add(type);
        }

        function finalizeUI(paymentMode) {
            if (payerBtn) payerBtn.style.display = "none";
            if (payCashBtn) payCashBtn.style.display = "none";
            if (printBtn) printBtn.style.display = "inline-block";
            if (receiptBox) receiptBox.style.border = "2px solid green";

            if (paymentMode === "CASH") {
                setStatus("PAID (CASH)", "status-paid");
            } else {
                setStatus("PAYMENT INITIATED", "status-processing");
            }

            triggerResizeLater();
        }

        // ===============================
        // IREMBO PAYMENT
        // ===============================
        payerBtn?.addEventListener("click", async () => {
            try {
                if (!client_id || !receipt_date || !service || !user) {
                    alert("Missing required information.");
                    return;
                }

                setStatus("PROCESSING...", "status-processing");
                payerBtn.disabled = true;
                if (payCashBtn) payCashBtn.disabled = true;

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
                    setStatus("UNPAID", "status-unpaid");
                    payerBtn.disabled = false;
                    if (payCashBtn) payCashBtn.disabled = false;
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
                                setStatus("UNPAID", "status-unpaid");
                                payerBtn.disabled = false;
                                if (payCashBtn) payCashBtn.disabled = false;
                                return;
                            }

                            alert("Payment initiated. Complete it on your phone.");
<<<<<<< HEAD
                            triggerResizeLater();
=======

                            // 🔥 Re-check backend after initiation
                            await fetchOrders(client_id, receipt_date, insu, cat);
>>>>>>> 51de6627f1ea51d8a55702644636cf0a0fd7d28d
                        }
                    });
                }

<<<<<<< HEAD
                // ⚠️ DO NOT mark paid here
                finalizeUI("IREMBO");

            } catch (error) {
                console.error(error);
                setStatus("UNPAID", "status-unpaid");
                if (payerBtn) payerBtn.disabled = false;
                if (payCashBtn) payCashBtn.disabled = false;
=======
            } catch (err) {
                console.error(err);
>>>>>>> 51de6627f1ea51d8a55702644636cf0a0fd7d28d
                alert("Unexpected error occurred.");
            }
        });

        // ===============================
        // OPTIONAL: AUTO REFRESH (RECOMMENDED)
        // ===============================
<<<<<<< HEAD
        payCashBtn?.addEventListener("click", async () => {
            try {
                setStatus("PROCESSING...", "status-processing");
                payCashBtn.disabled = true;
                if (payerBtn) payerBtn.disabled = true;

                const payload = buildPayload("CASH");

                const res = await fetch(base_url + "../../app/api/insert_tm_and_receipt.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded"
                    },
                    body: payload
                });

                const result = await res.json();

                if (result.status !== "success") {
                    setStatus("UNPAID", "status-unpaid");
                    payCashBtn.disabled = false;
                    if (payerBtn) payerBtn.disabled = false;
                    alert(result.message || "Cash payment failed");
                    return;
                }

                finalizeUI("CASH");

            } catch (error) {
                console.error(error);
                setStatus("UNPAID", "status-unpaid");
                if (payCashBtn) payCashBtn.disabled = false;
                if (payerBtn) payerBtn.disabled = false;
                alert("Unexpected error occurred.");
            }
        });

        window.addEventListener("load", triggerResizeLater);
    });

    // Print helper
=======
        // setInterval(() => {
        // fetchOrders(client_id, receipt_date, insu, cat);
        // }, 5000); // Check every 5 seconds

    });

    // ===============================
    // PRINT
    // ===============================
>>>>>>> 51de6627f1ea51d8a55702644636cf0a0fd7d28d
    function printDiv(id) {
        window.print();
    }
    </script>
<<<<<<< HEAD
=======



>>>>>>> 51de6627f1ea51d8a55702644636cf0a0fd7d28d
</body>
</html>