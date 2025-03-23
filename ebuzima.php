<?php
$title = "Register Patient";
include 'app/views/layouts/header.php';
session_start();
include 'link.php';
include 'encounters/hie_credential.php';

$insurances = $link->query("SELECT id, insurance FROM insurances");
$services = $link->query("SELECT id, service FROM services");
$sections = $link->query("SELECT fosaid FROM address");
$section = $sections->fetch_assoc();
$users = $_SESSION['user_id'] ?? '';


// Handle AJAX request for suggestions
if (isset($_GET['action']) && $_GET['action'] === 'fetch_suggestions') {
  include 'link.php'; // Ensure database connection

  $query = trim(mysqli_real_escape_string($link, $_GET['q'] ?? ''));
  $sql = "SELECT nida, CONCAT(beneficiary, ' ', chef) AS name FROM clients WHERE nida LIKE '%$query%' LIMIT 10";

  $result = mysqli_query($link, $sql);
  $suggestions = [];
  if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
      $suggestions[] = ['nida' => $row['nida'], 'name' => $row['name']];
    }
  }
  echo json_encode($suggestions);
  exit;
}
?>

<body>
  <div class="container-fluid bg-info" style="overflow-y:auto;">
    <div class="container pb-3">
      <!-- header section -->
      <?php
      require "php/header.php";
      createHeaderHome('home', 'Home', 'Insurance & UPID generate');
      $file = 'scrape_login/assets/' . DIRECTORY_SEPARATOR . 'familyInfo.json';
			$familyInfo = json_decode(file_get_contents('scrape_login/assets/familyInfo.json'));
      ?>
      <!-- header section end -->
      <div class="card" style=" overflow:hidden;">
        <div class="card-header border border-primary">
          <div class="row">
            <div class="col-md-3">
              <h3 class="text-left mx-5 text-primary">Register Patient</h3>
            </div>
            <div class="col-md-7"></div>
            <div class="col-md-2">
              <button id="addPatientBtn" class="btn btn-primary float-right">+ ADD New Patient</button>
            </div>
          </div>
        </div>
        <div class="card-body border border-primary" style="height:850px;">
          <div class="row mt-3" id="patientList">
            <?php include 'app/views/list_patients.php'; ?>
          </div>
          <div class="mt-3 d-none" id="addPatientForm" style="height:850px;" onmousemove="compareInputs()">
            <?php include 'app/views/manage_ebuzima.php';?>
          </div>
        </div>
      </div>
    </div>
  </div>
  </div>
  <script src="app/views/js/manage_ebuzima.js"></script>
  <script src="app/views/js/locations.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  </body>

  </html>