<?php
require_once(__DIR__ . '/../../link2.php');

class CpnModel
{
  private $conn;

  public function __construct()
  {
    $database = new Database();
    $this->conn = $database->connect();
  }

  public function insert($client_id, $vitael_id, $value,   $date = null)
  {
    $sql = "INSERT INTO cpns_2 (client_id, vitael_id, value, date, created_at) VALUES (:client_id, :vitael_id, :value, :date, NOW())";

    $stmt = $this->conn->prepare($sql);
    return $stmt->execute([
      ':client_id' => $client_id,
      ':vitael_id' => $vitael_id,
      ':value' => $value,
      ':date' => $date
    ]);
  }
}
