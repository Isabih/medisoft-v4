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

// Settings > Insurance Billing: in Percentage mode (address.musa_patient_percentage) a MUSA
// receipt keeps the TOTAL -> TOTAL DUE lines (make_receipt.php puts the patient share in TM).
require_once __DIR__ . '/../../app/logics/musa_insurance_billing.php';
$musaAddress  = $pdo->query("SELECT * FROM address WHERE address_id = 1")->fetch(PDO::FETCH_ASSOC) ?: ['percentage' => 0];
$musa_billing = musa_insurance_billing($pdo, $musaAddress, $client_id, $insu);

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
    <link rel="stylesheet" href="../css/irembo.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://dashboard.irembopay.com/assets/payment/inline.js"></script>
    <script>
    const base_url = "<?= BASE_URL ?>";
    </script>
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

        <!-- <button type="button" id="payCashBtn" class="btn btn-cash">PAY CASH</button> -->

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
                <?php if ($musa_billing['percentage_mode']) : ?>
                <!-- MUSA Percentage mode: TOTAL (100%) split RSSB-CBHI / Copayment.
                     Ids tm-amount / tm-ambulance-amount / tot-due-amount are what payment posts. -->
                <div class="line-row">
                    <strong>TOTAL:</strong>
                    <span class="money" id="total-amount">0 RWF</span>
                </div>
                <div class="line-row">
                    <strong>Amount paid by RSSB-CBHI:</strong>
                    <span class="money" id="insurer-amount">0 RWF</span>
                </div>
                <div class="line-row">
                    <strong>Copayment (Patient) <?= (int) $musa_billing['patient_share'] ?>%:</strong>
                    <span class="money" id="tm-amount">0 RWF</span>
                </div>
                <div class="line-row musa-optional">
                    <strong>TM-Ambulance:</strong>
                    <span class="money" id="tm-ambulance-amount">0 RWF</span>
                </div>
                <div class="line-row musa-optional">
                    <strong>Total (not insured):</strong>
                    <span class="money" id="total-not-insured">0 RWF</span>
                </div>
                <hr>
                <div class="line-row">
                    <strong>TOTAL DUE:</strong>
                    <span class="money" id="tot-due-amount">0 RWF</span>
                </div>
                <?php else : ?>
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
                <?php endif; ?>
            </div>

            <hr>

            <div class="mini muted" style="text-align:left;">
                Date: <?= date('d/m/Y') . ' @ ' . date('H:i:s') ?><br>
                By: <?= htmlspecialchars($_SESSION['name'] ?? '') ?>
            </div>
        </div>
    </div>

    <script src="../../app/views/js/manage_orders_bill.js?v=20261013b"></script>
    <script src="../js/irembo.js"></script>
    <script>
    // Load the lines here too, as bill.php does, so the receipt fills even when
    // detail/js/irembo.js (untracked, per-facility keys) is missing.
    document.addEventListener("DOMContentLoaded", () => {
        fetchOrders(
            document.getElementById("code")?.value?.trim(),
            document.getElementById("date")?.value?.trim(),
            document.getElementById("insu")?.value?.trim(),
            document.getElementById("categorie")?.value?.trim()
        );
    });
    </script>
</body>

</html>