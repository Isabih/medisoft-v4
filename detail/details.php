<!DOCTYPE html>
<html lang="en">
<?php
session_start();
$service = $_GET['service'];
$date = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
$code = isset($_GET['client_id']) ? trim($_GET['client_id']) : 1;
include '../link.php';
// if (isset($_GET['code1'])) {
// 	$code = $_GET['code1'];
// }
include_once('../app/api/get_one_client_info.php');

$client = getClientInfo($code);
$service_name = htmlspecialchars($client['service']);
$service = $client['service_id'];

?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.5/dist/signature_pad.umd.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="css/style.css">
    <link href="css/bill.css" rel="stylesheet" type="text/css" />
    <script src="../docs/js/signature_pad.umd.js"></script>
    <script src="../app/views/js/manage_consult.js"></script>
    <title>Medisoft OPD</title>
    <style>
    body {
        margin: 0;
        padding: 0;
        background-image: url('../img/31.jpg');
        background-size: cover;
        background-attachment: fixed;
        font-family: 'Arial', sans-serif;
    }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="card-body" style="background-color: #EFEFEF;">
            <?php
			require_once __DIR__ . '/sections/navbar.php';
			?>
            <div class="row">
                <div class="col-md-12 rounded" style="background-color: #6be3e9;">
                    <div class="row h6 bg-light m-2 border border-light p-2 rounded">
                        <!-- <div class="bg-white m-2 d-flex"> -->
                        <?php
						require_once __DIR__ . '/sections/patient.php';
						$period = date('F-Y', strtotime($date));
						?>
                        <!-- <span class="badge bg-danger text-light my-2 mr-3 p-2 rounded">
							<i class="fas fa-times-circle"></i> Not Paid
						</span> -->
                        <!-- <span class="badge bg-secondary text-light my-2 mr-3 p-2 rounded">
							<i class="fas fa-exclamation-circle"></i> Pending
						</span> -->
                        <!-- did not pay last time -->
                    </div>
                </div>
                <div class="col-md-12 my-2 bg-white shadow-sm rounded border border-secondary">
                    <div class="row">
                        <div class="col-md-2">
                            <?php
							echo '<span  class="p-2 h5 m-2 shadow-sm" style="background-color: salmon; border-radius: 0px 10px 0px 10px; ">' . strtoupper($service_name) . '</span>';
							?>
                        </div>
                        <div class="col-md-10 d-flex align-items-center justify-content-end gap-3 rounded">
                            <div id="result" class="mt-1"></div>
                            <?php if ($insu == "MUSA"): ?>
                            <a href="../form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>" target="_blank"
                                class="btn btn-info m-2">
                                Fiche MUSA
                            </a>
                            <?php endif; ?>
                            <!-- tm musa -->
                            <input type="hidden" name="code" value="<?= $code ?>" id="clientId">
                            <input type="hidden" name="date" value="<?= $date ?>" id="clientDate">
                            <input type="hidden" name="service" value="<?= $service ?>" id="service">
                            <input type="hidden" name="user" value="<?= $use_id ?>" id="userId">
                            <input type="hidden" name="type" value="MUSA-TM" id="tmMusa">
                            <input type="hidden" name="unityp" value="200" id="unityp">
                            <button id="musaBtn" type="submit" name="tm-musa"
                                class="btn btn-primary m-2">TM-MUSA</button>
                            <!-- complete -->
                            <input type="hidden" name="code" value="<?= $code ?>" id="clientId">
                            <input type="hidden" name="date" value="<?= $date ?>" id="clientDate">
                            <button id="completeBtn" type="submit" name="complete"
                                class="btn btn-warning m-2">Complete</button>
                            <a href="../homex.php" class="btn btn-primary m-2"> Suivant / Next </a>
                        </div>
                    </div>
                </div>

                <div class="col-md-12 mt-1 mx-1 ">
                    <div class="d-flex">
                        <div class="mr-2 bg-white p-3 rounded" style="width: 80%;">
                            <div class="show mr-4">
                                <?php
								require_once __DIR__ . '/../app/views/manage_reception.php';
								?>
                            </div>
                        </div>
                        <div class=" row bg-white p-1 m-1 rounded border border-success"
                            style="width: 20%; overflow-x:hidden; overflow-y: auto; max-height: 310px;">
                            <?php
							require_once __DIR__ . '/sections/receipt_on_right.php';
							?>
                        </div>

                    </div>
                    <div class="col-md-12 mt-1 mx-1 bg-white">
                        <div class="row ">
                            <?php
							require_once __DIR__ . '/../app/views/manage_invoice_details.php';
							?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="js/bill.js"></script>
</body>
<script src="js/navbar.js"></script>
<script src="../app/views/js/manage_orders.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/detail_btns.js"></script>

</html>