<?php
require_once __DIR__ . '/../models/Orders.php';

class OrdersController
{
  private $ordersModel;

  public function __construct()
  {
    $this->ordersModel = new Orders();
  }

  public function handleRequest()
  {
    if ($_SERVER["REQUEST_METHOD"] == "POST") {

      $data = [
        "client_id" => $_POST['code'], //1
        "item" => $_POST['product'],  //2
        "type" => $_POST['type'], //3
        "quantity" => $_POST['quantity'], //4
        "unityp" => $_POST['unityp'], //5
        "service" => $_POST['service'], //6
        "period" => $_POST['period'], //7
        "time" => $_POST['time'], //8
        "date" => $_POST['date'], //9
        "status" => $_POST['status'], //10
        "insured" => $_POST['insured'], //11
        "user" => $_POST['user'], //12
        "entry_date" => $_POST['entry_date'], //13
        "exit_date" => $_POST['exit_date'], //14
        "diag_id" => $_POST['diag_id'], //15
        "diag_id_sec" => $_POST['diag_id_sec'], //16
        "ref" => $_POST['ref'], //17
      ];
      // Insert order data
      $orderResult = $this->ordersModel->insertOrder($data);
      // Check if order was inserted successfully
      if ($orderResult) {
        // Insert hospital data
        $hospitalResult = $this->ordersModel->insertHospital($data);
        // Check if hospital was inserted successfully
        if ($hospitalResult) {
          // Redirect to the details page
          header("Location: ../../details.php?code1=" . $data['client_id'] . "&date=" . $data['date']);
          exit();
        } else {
          echo "<div class='alert alert-danger'>Error inserting hospital data!</div>";
        }
      } else {
        echo "<div class='alert alert-danger'>Error inserting order data!</div>";
      }

    }
  }
}