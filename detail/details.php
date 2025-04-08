<!DOCTYPE html>
<html lang="en">
<?php
session_start();
include '../link.php';
$date = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
$code = isset($_GET['code1']) ? trim($_GET['code1']) : '';
                            if (!empty($code) && !empty($date)) {
                                $services = $link->query("SELECT DISTINCT c.service_id,s.service FROM clientts c JOIN services s ON c.service_id=s.id WHERE client_id = $code AND date = '$date'");

                                // if ($services->num_rows == 0) {
                                //   header("Location: ../homex.php?code1=$code&date=$date");
                                //   exit;
                                // }
                                $serv = $services->fetch_assoc();
                                $service = $serv['service_id'];
                                $service_name = $serv['service'];
                            } else {
                                $service_name = 'none';
                            }
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="css/style.css">
    <link href="css/bill.css" rel="stylesheet" type="text/css" />
    <script src="../app/views/js/manage_consult.js"></script>
    <script src="js/opd.js"></script>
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
                        <span class="badge bg-success text-light m-2 p-2 rounded">
                            <i class="fas fa-check-circle"></i> Paid
                        </span>
                        <span class="badge bg-danger text-light my-2 mr-3 p-2 rounded">
                            <i class="fas fa-times-circle"></i> Not Paid
                        </span>
                        <span class="badge bg-secondary text-light my-2 mr-3 p-2 rounded">
                            <i class="fas fa-exclamation-circle"></i> Pending
                        </span>
                        <span class="badge bg-info text-light my-2 mr-3 p-2 rounded">
                            <i class="fas fa-info-circle"></i> Incomplete
                        </span>
                        <!-- did not pay last time -->
                        <span class="badge bg-warning text-light my-2 mr-3 p-2 rounded">
                            <i class="fas fa-question-circle"></i> Did not pay last time
                        </span>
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
                            <a href="../form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>" target="_blank"
                                class="btn btn-info m-2">
                                Fiche MUSA
                            </a>
                            <button class="btn btn-warning m-2">Complete</button>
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
                        <div class="row bg-white p-1 m-1 rounded border border-success"
                            style="width: 20%; overflow: auto; max-height: 310px;">
                            <input type="hidden" id="code" value="<?php echo $code; ?>" />
                            <input type="hidden" id="date" value="<?php echo $date; ?>" />
                            <font size="-2" face="Tahoma, Geneva, sans-serif">
                                <center>
                                    <strong>RECEIPT</strong><br />
                                    -------------------------------------<br />
                                    <!-- _________________________<br /> -->
                                    <table class="table table-sm table-borderless mb-1">
                                        <tbody id="orders-body" class=" justify-content-between "></tbody>
                                    </table>
                                    -------------------------------------<br />

                                    <div class="d-flex justify-content-between ">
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
                                    Date: <?php echo date('d/m/Y') . ' @ ' . date('H:i:s'); ?><br />
                                    By: <?php echo $_SESSION['name'] ?? ''; ?><br />
                                </center>
                            </font>
                        </div>

                    </div>
                    <div class="col-md-12 mt-1 mx-1 bg-white">
                        <div class="row ">
                            <?php
              require_once __DIR__ . '/../app/views/manage_invoice.php';
              ?>
                        </div>
                    </div>
                </div>
                <script src="js/bill.js"></script>
</body>
<script src="js/navbar.js"></script>
<script src="../app/views/js/manage_orders.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</html>