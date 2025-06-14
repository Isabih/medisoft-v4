<?php
require_once __DIR__ . '/../models/Patient.php';

class ServiceController
{
  private $patientModel;

  public function __construct()
  {
    $this->patientModel = new Patient();
  }

  public function handleQuickService()
  {
    if ($_SERVER["REQUEST_METHOD"] === "GET") {
      $client_id = (int) ($_GET['client_id'] ?? 0);
      $service_id = (int) ($_GET['service'] ?? 1);
      $date = $_GET['date'] ?? date('Y-m-d');

      if ($client_id && $service_id && $date) {
try {
  $this->patientModel->insertService($client_id, $service_id, $date);
  header("Location: /hie/medisoft/detail/details.php?client_id=$client_id&service=$service_id&date=$date");
  exit();
} catch (Exception $e) {
  echo "Service insert failed: " . $e->getMessage();
}

      } else {
        echo "<div class='alert alert-danger'>Missing data to process service!</div>";
      }
    }
  }
}

// Execute handler
$controller = new ServiceController();
$controller->handleQuickService();
