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
$perc = htmlspecialchars($_GET['percentage']) ?? ''; // Escape special characters
$date = htmlspecialchars($_GET['date']) ?? date('Y-m-d'); // Escape special characters
?>

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Health Center Receipt</title>
    <!-- Bootstrap CSS -->
    <link href="../../bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/bill.css" rel="stylesheet" type="text/css" />
	<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- <script src="js/bill.js"></script> -->
</head>

<body>
    <input type="hidden" id="code" value="<?php echo $client_id; ?>" />
    <input type="hidden" id="date" value="<?php echo $date; ?>" />
    <input type="hidden" id="insu" value="<?php echo $insu; ?>" />
    <input type="hidden" id="service" value="<?php echo $service; ?>" />
    <input type="hidden" id="percentage" value="<?php echo $per; ?>" />
    <div id="receipt-container" class="container mt-1">
        <div class="row justify-content-center">
            <!-- Receipt Box -->
            <div class="col-md-6">
                <div class="bg-white p-3" id="printMe">
                    <font size="-2" face="Tahoma, Geneva, sans-serif">
                        <center>
                            REPUBLIC OF RWANDA <br />
                            MINISTRY OF HEALTH<br />
                            <?php echo strtoupper($ds); ?> DISTRICT<br />
                            <?php echo strtoupper($hc); ?> HC<br />
                            <hr class="border border-dark my-1" />

                            RECEIPT #: <?php echo $no; ?><br />
                            -------------------------------------<br />
                            CLIENT (#:<?php echo $client_id; ?>) <br />
                            <strong><?php echo $name; ?><br /></strong>
                            INSURANCE #: <?php echo $per; ?><br />
                            -------------------------------------<br />

                            <table class="table table-sm table-borderless mb-1">
                                <tbody id="orders-body"></tbody>
                            </table>
                            -------------------------------------<br />

                            <div class="d-flex justify-content-between">
                                <span><strong>TOTAL</strong></span>
                                <span id="total-amount"><strong>0 RWF</strong></span>
                            </div>

                            <?php if (!in_array($insu, ['PRIVE', 'MUSA'])) : ?>
                            <div class="d-flex justify-content-between">
                                <span><strong>Total (insured):</strong></span>
                                <span id="total-insured"><strong>0 RWF</strong></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span><strong>Total (not insured):</strong></span>
                                <span id="total-not-insured"><strong>0 RWF</strong></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span><strong>TM:</strong></span>
                                <span id="tm-amount"><strong>0 RWF</strong></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span><strong>TM-Ambulance:</strong></span>
                                <span id="tm-ambulance-amount"><strong>0 RWF</strong></span>
                            </div>
                            <div class="d-flex justify-content-between ">
                                <span><strong>TOTAL DUE:</strong></span>
                                <span id="tot-due-amount"><strong>0 RWF</strong></span>
                            </div>
                            <?php endif; ?>

                            <hr class="border border-dark my-1" />
                            Date: <?php echo date('d/m/Y') . ' @ ' . date('H:i:s'); ?><br />
                            By: <?php echo $_SESSION['name']; ?><br />
                        </center>
                    </font>
                </div>
            </div>
        </div>
    </div>
    </center>
    </font>
    <script src="../js/bill.js"></script>
<script src="../../app/views/js/manage_orders.js"></script>
</body>

</html>