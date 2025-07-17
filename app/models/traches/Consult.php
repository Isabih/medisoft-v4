<?php
require_once __DIR__ . '/../config/Database.php';

class Consult
{
  private $db;

  public function __construct()
  {
    $database = new Database(true);  // Use PDO for the database connection
    $this->db = $database->connect();
  }

  public function getActs($type, $insu)
  {
    $priceColumn = $this->getPriceColumn($insu);
    $stmt = $this->db->prepare("SELECT act_id, act, code, $priceColumn AS price FROM acts WHERE type = ?");
    $stmt->execute([$type]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  private function getPriceColumn($insu)
  {
    switch ($insu) {
      case 1:
        return 'ta';
      case 2:
        return 'tb';
      case 3:
        return 'tc';
      case 4:
        return 'td';
      default:
        return 'te';
    }
  }


  public function insertAct($act_id, $act, $code, $price)
  {
    $stmt = $this->db->prepare("INSERT INTO selected_acts (act_id, act, code, price) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$act_id, $act, $code, $price]);
  }

}
