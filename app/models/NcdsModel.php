<?php
require_once(__DIR__ . '/../config/Database.php');

class NcdsModel
{
  private $conn;

  public function __construct()
  {
    $database = new Database();
    $this->conn = $database->connect();
  }

  public function insert($client_id, $mode = null, $vitael_id, $value, $comment = null, $raison = null)
  {
    $sql = "INSERT INTO ncds (client_id, mode_admission, date_admission, date_erollement, vitael_id, value, comment,raison)
            VALUES (:client_id, :mode, CURDATE(), CURDATE(), :vitael_id, :value, :comment, :raison)";
    $stmt = $this->conn->prepare($sql);
    return $stmt->execute([
      ':client_id' => $client_id,
      ':mode' => $mode,
      ':vitael_id' => $vitael_id,
      ':value' => $value,
      ':comment' => $comment,
      ':raison' => $raison
    ]);
  }
}
