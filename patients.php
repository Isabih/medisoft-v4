<?php
$title = "Register Patient";
include 'app/views/layouts/header.php';
include 'link.php';

$insurances = $link->query("SELECT id, insurance FROM insurances"); 
$services = $link->query("SELECT id, service FROM services");

// Handle AJAX request for suggestions
if (isset($_GET['action']) && $_GET['action'] === 'fetch_suggestions') {
	include 'link.php'; // Ensure database connection

	$query = trim(mysqli_real_escape_string($link, $_GET['q'] ?? ''));
	$sql = "SELECT nida, CONCAT(beneficiary, ' ', chef) AS name 
            FROM clients 
            WHERE nida LIKE '%$query%' LIMIT 10";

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
  <script src="app/views/js/register_patient.js"></script>
  <?php include 'app/views/layouts/footer.php'; ?>


