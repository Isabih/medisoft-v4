<?php
require_once(__DIR__ . '/../../link2.php');

class NcdsModel
{
  private $conn;

  public function __construct()
  {
    $database = new Database();
    $this->conn = $database->connect();
  }

  public function insert($client_id, $mode = null, $vitael_id, $value, $comment = null, $raison = null, $mois = null)
  {
    $sql = "INSERT INTO ncds (client_id, mode_admission, date_admission, date_erollement, vitael_id,value, comment, raison, mois) VALUES (:client_id, :mode, CURDATE(), CURDATE(), :vitael_id,:value, :comment, :raison, :mois)";

    $stmt = $this->conn->prepare($sql);
    return $stmt->execute([
      ':client_id' => $client_id,
      ':mode' => $mode,
      ':vitael_id' => $vitael_id,
      ':value' => $value,
      ':comment' => $comment,
      ':raison' => $raison,
      ':mois' => $mois
    ]);
  }
}
