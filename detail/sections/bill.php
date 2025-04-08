<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<?php
// Include necessary APIs to fetch address and receipt data
include_once('../../app/api/get_address.php');  // populates $ds (district), $hc (health center)
include_once('../../app/api/get_receipt.php');  // populates $no, $code, $name, $insu, totals, etc.
$client_id = $_GET['code'] ?? null; // Get client ID from URL parameter
$name = htmlspecialchars($_GET['name']); // Escape special characters
$insu = htmlspecialchars($_GET['insu']); // Escape special characters
?>

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>Health Center Receipt</title>
  <link href="css/bill.css" rel="stylesheet" type="text/css" />
  <script src="js/bill.js"></script>
</head>

<body>
  <font size="-2" face="Tahoma, Geneva, sans-serif">
    <center>
      REPUBLIC OF RWANDA <br />
      MINISTRY OF HEALTH<br />
      <?php echo strtoupper($ds); ?> DISTRICT<br />
      <?php echo strtoupper($hc); ?> HC<br />

      <hr style="border:1px solid #000;" />

      RECEIPT #: <?php echo $no; ?><br />
      -------------------------------------<br />
      CLIENT (#:<?php echo $code; ?>) <br />
      <strong><?php echo $name; ?><br /></strong>
      INSURANCE #: <?php echo $insu; ?><br />

      -------------------------------------<br />
      _________________________<br />
      -------------------------------------<br />

      <?php
      // Default values in case not set from the API
      $total = $total ?? 0;
      $total_in = $total_in ?? 0;
      $total_not = $total_not ?? 0;
      $ticket = $ticket ?? 0;
      $tamb = $tamb ?? 0;
      $due_client = $due_client ?? 0;

      // Display depending on insurance type
      echo '<strong>TOTAL: ' . $total . ' FRW</strong><br>';

      if (!in_array($insu, ['PRIVE', 'MUSA'])) {
        echo 'Total (insured): ' . $total_in . ' FRW<br>';
        echo 'Total (not insured): ' . $total_not . ' FRW<br>';
        echo 'TM: ' . $ticket . ' FRW<br>';
        echo 'TM-Ambulance: ' . $tamb . ' FRW<br>';
        echo '<strong>TOTAL DUE: ' . $due_client . ' FRW</strong><br>';
      }
      ?>

      <hr style="border:1px solid #000;" />
      Date: <?php echo date('d/m/Y') . ' @ ' . date('H:i:s'); ?><br />
      By: <?php echo $_SESSION['name']; ?><br />
    </center>
  </font>
</body>

</html>