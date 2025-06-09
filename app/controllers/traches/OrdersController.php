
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
        "quantity" => $_POST['quantity']?? 1, //4
        "unityp" => $_POST['unityp'], //5
        "service" => $_POST['service'], //6
        "period" => $_POST['period']?? date('F-Y'), //7
        "date" => $_POST['date']?? date('Y-m-d'), //9
        "status" => $_POST['status']??'finished', //10
        "insured" => $_POST['insured']??'', //11
        "user" => $_POST['user'], //12
        // "entry_date" => $_POST['entry_date']?? date('Y-m-d'), //13
        // "exit_date" => $_POST['exit_date']?? date('Y-m-d'), //14
        // "diag_id" => $_POST['diag_id'], //15
        // "diag_id_sec" => $_POST['diag_id_sec']??'', //16
        // "ref" => $_POST['ref']??'', //17
      ];

      $orderResult = $this->ordersModel->insertOrder($data);
      // Check if order was inserted successfully
      if ($orderResult) {
        // $hospitalResult = $this->ordersModel->insertHospital($data);

        header("Location: " . $_SERVER['REQUEST_URI']);
        exit();
      } else {
        echo "<div class='alert alert-danger'>Error inserting order data!</div>";
      }

    }
  }
}