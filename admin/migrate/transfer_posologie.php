<?php
require_once "../../link2.php";
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);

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
    $batchSize = 500;
    $offset = 0;
    $inserted = 0;

    // Prepare insert and update statements
    $insert = $this->conn->prepare("INSERT INTO posologies (order_id, client_id, prod_id, item, posologie, duration, date) 
      VALUES (:order_id, :client_id, :prod_id, :item, :posologie, :duration, :date)");

    $update = $this->conn->prepare("UPDATE posologie 
      SET transfered = 1 
      WHERE client_id = :client_id AND prod_id = :prod_id AND item = :item 
        AND posologie = :posologie AND duration = :duration AND date = :date");

    do {
      // Fetch posologie entries not yet transferred and not already in posologies table
      $sql = "SELECT o.order_id, o.client_id, p.prod_id, p.item, p.posologie, p.duration, o.date
              FROM orders o
              JOIN posologie p ON o.client_id = p.client_id AND p.transfered = 0
              WHERE o.type = 'med' AND  o.item = p.prod_id
                AND NOT EXISTS (
                    SELECT 1 FROM posologies ps 
                    WHERE ps.order_id = o.order_id 
                      AND ps.prod_id = p.prod_id 
                      AND ps.date = oPp.date
                )
              LIMIT $batchSize OFFSET $offset";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute();
      $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

      foreach ($rows as $row) {
        // Insert into new posologies table
        $insert->execute([
          ':order_id'   => $row['order_id'],
          ':client_id'  => $row['client_id'],
          ':prod_id'    => $row['prod_id'],
          ':item'       => $row['item'],
          ':posologie'  => $row['posologie'],
          ':duration'   => $row['duration'],
          ':date'       => $row['date']
        ]);

        // Mark original row as transferred
        $update->execute([
          ':client_id'  => $row['client_id'],
          ':prod_id'    => $row['prod_id'],
          ':item'       => $row['item'],
          ':posologie'  => $row['posologie'],
          ':duration'   => $row['duration'],
          ':date'       => $row['date']
        ]);

        $inserted++;
      }

      $offset += $batchSize;
    } while (count($rows) > 0);

    return "$inserted records transferred.";
  }
}
