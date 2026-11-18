<?php
$title = "Reception";
include __DIR__ . '/app/views/layouts/header.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include __DIR__ . '/link.php';
include __DIR__ . '/encounters/hie_credential.php';
$services = $link->query("SELECT id, service FROM services");

?>



<body>
  <div class="container-fluid bg-info" style="overflow-y:auto;">
    <div class="container pb-3">
      <!-- header section -->
      <?php
      require "php/header.php";
      createHeaderHome('home', 'Home', 'Insurance & UPID generate');
      ?>
      <!-- header section end -->
      <div class="card" style=" overflow:hidden;">
        <div class="card-header border border-primary">
          <div class="row">
            <div class="col-md-3 d-flex">

            </div>
            <div class="col-md-7"></div>
            <div class="col-md-2">
              <a href="patients.php" id="addPatientBtn" class="btn btn-primary float-right">Go to register</a>
            </div>
          </div>
        </div>
        <div class="card-body border border-primary" style="height:650px;">
          <div class="mt-3" style="height:650px;" onmousemove="compareInputs()">
            <?php include __DIR__ . '/app/views/manage_reception.php'; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
  </div>
  </div>
  <script src="app/views/js/manage_reception.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
</body>

</html>