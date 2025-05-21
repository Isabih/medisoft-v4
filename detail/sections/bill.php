<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml">
<?php
// Include necessary files
include_once('../../app/api/get_address.php');  // populates $ds, $hc
include_once('../../app/api/get_receipt.php');  // populates $no, $code, $name, $insu, totals, etc.

// Sanitize and assign GET parameters safely
$client_id = isset($_GET['code']) ? (int) $_GET['code'] : 0;
$name = htmlspecialchars($_GET['name'] ?? '', ENT_QUOTES);
$insu = htmlspecialchars($_GET['insu'] ?? '', ENT_QUOTES);
$service = htmlspecialchars($_GET['service'] ?? '', ENT_QUOTES);
$percentage = htmlspecialchars($_GET['percentage'] ?? 0, ENT_QUOTES);
$categorie = htmlspecialchars($_GET['categorie'] ?? 0, ENT_QUOTES);
$date = htmlspecialchars($_GET['date'] ?? date('Y-m-d'), ENT_QUOTES);

$paid = $paid ?? 0;

// Optionally define $link from database connection
// $link = new mysqli(...); // Make sure this is defined earlier if not via included files

// Update status if paid
if ($paid == 1 && $client_id && $date) {
	$stmt = $link->prepare("UPDATE orders SET status = 1 WHERE client_id = ? AND date = ?");
	$stmt->bind_param("is", $client_id, $date);
	$stmt->execute();
	$stmt->close();
}
?>


<head>
    <meta charset="utf-8">
    <title>Print Receipt</title>
    <!-- refresh -->
    <!-- <meta http-equiv="refresh" content="5;url=?code=<?php echo $client_id; ?>&date=<?php echo $date; ?>&insu=<?php echo $insu; ?>&service=<?php echo $service; ?>&name=<?php echo $name; ?>" /> -->
    <link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
    <!-- <link href="../../bootstrap/css/bootstrap.min.css" rel="stylesheet"> -->
    <!-- <link href="../css/bill.css" rel="stylesheet" type="text/css" /> -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    function printDiv(printme) {
        var printContents = document.getElementById(printme).innerHTML;
        var originalContents = document.body.innerHTML;
        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
    }
    </script>
    <style>
    .printme {
        background-color: #CCC;
    }

    .button {
        border: hidden;
        display: inline-block;
        border-radius: 4px;
        background-color: #096;
        color: #FFFFFF;
        text-align: center;
        font-size: 16px;
        padding: 10px;
        width: auto;
        transition: all 0.5s;
        cursor: pointer;
        margin: 2px;
    }

    .button span {
        cursor: pointer;
        display: inline-block;
        position: relative;
        transition: 0.5s;
    }

    .button span:after {
        content: '>>';
        position: absolute;
        opacity: 0;
        top: 0;
        right: -20px;
        transition: 0.5s;
    }

    .button:hover span {
        padding-right: 25px;
    }

    .button1 {

        border: hidden;
        display: inline-block;
        border-radius: 4px;
        color: #FFFFFF;
        text-align: center;
        font-size: 16px;
        padding: 3px;
        width: auto;
        transition: all 0.5s;
        cursor: pointer;
        margin: 2px;
        background-image: url(img/print-button.png);
        background-repeat: no-repeat;
    }

    .button1 span {
        cursor: pointer;
        display: inline-block;
        position: relative;
        transition: 0.5s;
    }

    .button:hover span:after {
        opacity: 1;
        right: 0;
    }

    .test:hover {
        background-color: #F4F4F4;
    }

    input,
    select {
        border: 1px solid #069;
        height: 17px;
        padding-left: 30px;
        font-size: 16px;
    }
    </style>
</head>

<body style="overflow-x:hidden;">
    <!-- Hidden input fields -->
    <input type="hidden" id="code" value="<?= $client_id; ?>" />
    <input type="hidden" id="date" value="<?= $date; ?>" />
    <input type="hidden" id="insu" value="<?= $insu; ?>" />
    <input type="hidden" id="service" value="<?= $service; ?>" />
    <input type="hidden" id="percentage" value="<?= $percentage; ?>" />
    <?php
	if ($paid == 0) {

	?>
    <div class="printme" id="printMe"
        style="position: fixed; background-color:#FFF;  overflow: auto; height: 220px; box-shadow:0px 0px  10px 0px;  width: 230px; top: 1px; border:solid 3px #000000; left:10px;">

        <?php
	}

	if ($paid == 1) {
		?>
        <div class="printme" id="printMe"
            style="position: fixed; background-color:#FFF;  overflow: auto; height: 220px; box-shadow:0px 0px  10px 0px;  width: 230px; top: 1px; border:solid 3px #00CC00; left:10px;">

            <?php
		}

			?>
            <div id="receipt">

                <div class="printme" id="printMe"
                    style="position: fixed; background-color: #FFF; overflow: auto; height: 220px; box-shadow: 0px 0px 10px 0px; width: 230px; top: 1px; border: solid 3px <?= $paid == 1 ? '#00CC00' : '#000000'; ?>; left: 10px;">

                    <center>
                        <strong>RECEIPT</strong><br />
                        -------------------------------------<br />
                        <table class="table table-sm table-borderless mb-1">
                            <tbody id="orders-body" class="justify-content-between"></tbody>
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
                        <div class="d-flex justify-content-between h6">
                            <span><strong>TOTAL DUE:</strong></span>
                            <span id="tot-due-amount"><strong>0 RWF</strong></span>
                        </div>
                        <?php endif; ?>

                        <hr style="border:1px solid #000;" />
                        Date: <?= date('d/m/Y @ H:i:s'); ?><br />
                        By: <?= htmlspecialchars($_SESSION['name'] ?? '', ENT_QUOTES); ?><br />
                    </center>
                </div>
            </div>
            <?php
			if ($paid == 1)
				mysqli_query($link, "UPDATE orders SET status ='1'  WHERE client_id =$client_id AND date='$date'");
			?>
            <script src="../../app/views/js/manage_orders_details.js"></script>

</body>

</html>