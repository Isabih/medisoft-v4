<?php
$title = "Reception";
include 'app/views/layouts/header.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include 'link.php';
include 'encounters/hie_credential.php';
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
            <div class="col-md-5"></div>
            <div class="col-md-2">
              <!-- <button id="addPatientBtn" class="btn btn-primary float-right">+ ADD New Patient</button> -->
            </div>
          </div>
        </div>
        <div class="card-body border border-primary" style="height:550px;">
          <div class="mt-3 row" id="addPatientForm" style="height:550px;" onmousemove="compareInputs()">

            <div class="col-md-6 d-flex"></div>
            <form class="col-md-6 d-flex">
              <input type="text" id="y" name="code" class="form-control border border-secondary m-2" placeholder="Code" required>
              <select name="service" class="form-control border border-secondary m-2">
                <option value="">Select Percentage</option>
                <?php foreach ($services as $service): ?>
                  <option value="<?= $service['id']; ?>"><?= $service['service']; ?></option>
                  <?php endforeach; ?>
                </select>
                <input type="date" name="date" class="form-control border border-secondary m-2" value="<?php echo date('Y-m-d') ?>">
                <button class="form-control btn btn-primary m-2 float-right">+ ADD Service</button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php include 'app/views/layouts/footer.php'; ?>