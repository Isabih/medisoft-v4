<!DOCTYPE html
    PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<?php
session_start(); // Start the session
include_once('../../app/api/get_address.php');  // populates $ds (district), $hc (health center)
include_once('../../app/api/get_receipt.php');  // populates $no, $code, $name, $insu, totals, etc.
$client_id = $_GET['code'] ?? null; // Get client ID from URL parameter
$name = htmlspecialchars($_GET['name'])??''; // Escape special characters
$insu = htmlspecialchars($_GET['insu'])??''; // Escape special characters
$date = htmlspecialchars($_GET['date'])??date('Y-m-d'); // Escape special characters
?>

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Health Center Receipt</title>
    <link href="css/bill.css" rel="stylesheet" type="text/css" />
    <script src="js/bill.js"></script>
</head>

<body class="bg-white">
    <input type="hidden" id="code" value="<?php echo $client_id; ?>" />
    <input type="hidden" id="date" value="<?php echo $date; ?>" />
    <font size="-2" face="Tahoma, Geneva, sans-serif">
        <center>
            REPUBLIC OF RWANDA <br />
            MINISTRY OF HEALTH<br />
            <?php echo strtoupper($ds); ?> DISTRICT<br />
            <?php echo strtoupper($hc); ?> HC<br />

            <hr style="border:1px solid #000;" />

            RECEIPT #: <?php echo $no; ?><br />
            -------------------------------------<br />
            CLIENT (#:<?php echo $client_id; ?>) <br />
            <strong><?php echo $name; ?><br /></strong>
            INSURANCE #: <?php echo $insu; ?><br />

            -------------------------------------<br />
            <!-- _________________________<br /> -->
            <table class="table table-sm table-borderless mb-1">
                <tbody id="orders-body" class=" justify-content-between "></tbody>
            </table>
            -------------------------------------<br />

            <div class="d-flex justify-content-between h6">
                <span><strong>TOTAL</strong></span>
                <span id="total-amount"><strong>0 RWF</strong></span>
            </div>
            <?php if (!in_array($insu, ['PRIVE', 'MUSA'])) : ?>
            <div class="d-flex justify-content-between h6">
                <span><strong>Total (insured):</strong></span>
                <span id="total-insured"><strong>0 RWF</strong></span>
            </div>
            <div class="d-flex justify-content-between h6">
                <span><strong>Total (not insured):</strong></span>
                <span id="total-not-insured"><strong>0 RWF</strong></span>
            </div>
            <div class="d-flex justify-content-between h6">
                <span><strong>TM:</strong></span>
                <span id="tm-amount"><strong>0 RWF</strong></span>
            </div>
            <div class="d-flex justify-content-between h6">
                <span><strong>TM-Ambulance:</strong></span>
                <span id="tm-ambulance-amount"><strong>0 RWF</strong></span>
            </div>
            <div class="d-flex justify-content-between h6">
                <span><strong>TOTAL DUE:</strong></span>
                <span id="tot-due-amount"><strong>0 RWF</strong></span>
            </div>
            <?php endif; ?>

      <hr style="border:1px solid #000;" />
      Date: <?php echo date('d/m/Y') . ' @ ' . date('H:i:s'); ?><br />
      By: <?php echo $_SESSION['name']??''; ?><br />
    </center>
  </font>
  <script src="../js/bill.js"></script>

</body>

</html>