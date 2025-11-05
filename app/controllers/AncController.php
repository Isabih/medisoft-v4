<?php
require_once __DIR__ . '/../models/AncPatientsModel.php';

class AncController
{
  private $model;

  public function __construct($db)
  {
    $this->model = new AncPatientsModel($db); // ✅ Correct model instance
  }

  public function getPaymentStatusByDateRange($fromDate, $toDate)
  {
    $data = $this->model->getPaymentStatusByDateRange($fromDate, $toDate);

    header('Content-Type: application/json');
    echo json_encode($data);
  }
}

// Usage example:
// if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['from']) && isset($_GET['to'])) {
//   require_once __DIR__ . '/../config/database.php';
//   $database = new Database();
//   $db = $database->getConnection();

//   $controller = new AncController($db);
//   $controller->getStatusList($_GET['from'], $_GET['to']);
// }
