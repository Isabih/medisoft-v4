<?php
require_once "../../link2.php";

class PosologieTransfer
{
  private $conn;

  public function __construct()
  {
    $database = new Database();
    $this->conn = $database->connect();
  }

  public function transfer()
  {
    $sql = "SELECT o.order_id, o.client_id, p.prod_id, p.item, p.posologie, p.duration, p.date 
                FROM orders o
                JOIN posologie p ON o.client_id = p.client_id
                WHERE NOT EXISTS (
                    SELECT 1 FROM posologies ps 
                    WHERE ps.client_id = o.client_id AND ps.item = p.item AND ps.date = p.date
                )";

    $stmt = $this->conn->prepare($sql);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $inserted = 0;

    $insert = $this->conn->prepare("
            INSERT INTO posologies (order_id, client_id, prod_id, item, posologie, duration, date) 
            VALUES (:order_id, :client_id, :prod_id, :item, :posologie, :duration, :date)
        ");

    foreach ($rows as $row) {
      $insert->execute([
        ':order_id' => $row['order_id'],
        ':client_id' => $row['client_id'],
        ':prod_id' => $row['prod_id'],
        ':item' => $row['item'],
        ':posologie' => $row['posologie'],
        ':duration' => $row['duration'],
        ':date' => $row['date']
      ]);
      $inserted++;
    }

    return "$inserted records transferred.";
  }
}
