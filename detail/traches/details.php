<!DOCTYPE html>
<html lang="en">
<?php
session_start();
$service = $_GET['service'];
$date = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
$code = isset($_GET['code1']) ? trim($_GET['code1']) : '';
function generateUuid()
{
  return sprintf(
    '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0x0fff) | 0x4000,
    mt_rand(0, 0x3fff) | 0x8000,
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff)
  );
}
$encount_id = generateUuid();
include '../link.php';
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

            </div>
            <div class="col-md-10 d-flex align-items-center justify-content-end gap-3 rounded">
              <a href="../app/views/forms/form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>" target="_blank" class="btn btn-info m-2">
                Fiche MUSA
              </a>
              <button class="btn btn-warning m-2">Complete</button>
              <a href="../homex.php" target="_blank" class="btn btn-primary m-2"> Suivant / Next </a>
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
            <div class="bg-white p-1 rounded border border-success" style="width: 20%; overflow: auto; max-height: 300px;">
              <div class="col-md-12 d-flex align-items-center justify-content-end rounded no-print">
                <button class="btn btn-sm btn-primary" onclick="window.print()">🖨️ Print Receipt</button>
              </div>

              <div class="col-md-12 header text-center fw-bold">
                <img src="../img/logo.png" alt="Logo" class="img-fluid mb-2" style="width: 150px; height: 50px;">
                <div class="text-center fw-bold">Kigali Rwanda</div>
                <div class="text-center fw-bold mb-1">Kabuye HC</div>
                <div class="text-center">Client ID: <?= $code ?></div>
                <div class="border border-bottom-dashed my-2"></div>
              </div>

              <div class="col-md-12 print-area">
                <div class="text-center fw-bold">Receipt</div>
                <div class="text-center fw-bold mb-1">Date: <?= $date ?></div>
                <div class="border border-bottom-dashed my-2"></div>

                <table class="table table-sm table-borderless mb-1">
                  <tbody id="orders-body"></tbody>
                </table>

                <div class="d-flex justify-content-between fw-bold">
                  <span>TOTAL</span>
                  <span id="total-amount">0 RWF</span>
                </div>

                <div class="border-bottom-dashed my-2"></div>
                <div class="text-center">🧾 Thank you!</div>
              </div>
            </div>

          </div>
          <div class="col-md-12 mt-1 mx-1 bg-white">
            <div class="row border border-danger shadow-sm rounded">
              <?php require_once __DIR__ . '/../app/views/manage_invoice.php'; ?>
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

</html>