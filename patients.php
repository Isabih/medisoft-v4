<?php
$title = "Register Patient";
include 'app/views/layouts/header.php';
include 'link.php';

$insurances = $link->query("SELECT id, insurance FROM insurances"); 
$services = $link->query("SELECT id, service FROM services");
?>

<body>
  <div class="container-fluid bg-info" style="overflow-y:auto;">
    <div class="container">
      <!-- header section -->
      <?php
      require "php/header.php";
      createHeaderHome('home', 'Home', 'Insurance & UPID generate');
      ?>
      <!-- header section end -->
      <div class="card" style=" overflow:hidden;">
        <div class="card-header border border-primary">
          <h3 class="text-left mx-5 text-primary">Register Patient</h3>
        </div>
        <div class="card-body border border-primary">
          <?php include 'app/views/register_patient.php'; ?>
        </div>
      </div>
    </div>
  </div>

  <?php include 'app/views/layouts/footer.php'; ?>


