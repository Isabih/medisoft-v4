<?php
require_once __DIR__ . '/../config/Database.php';

class Consult
{
  private $db;

  public function __construct()
  {
    $database = new Database(true);  // Ensure Database.php returns a valid PDO instance
    $this->db = $database->connect();
  }

  public function getActs($type, $insu, $search = '')
  {
    $priceColumn = $this->getPriceColumn($insu);
    $sql = "SELECT act_id, act, code, $priceColumn AS price FROM acts WHERE type = :type AND act LIKE :search";
    
    $stmt = $this->db->prepare($sql);
    
    $stmt->bindParam(':type', $type, PDO::PARAM_STR);
    
    // Always bind :search, even if empty
    $searchTerm = empty($search) ? '%' : "%$search%";
    $stmt->bindParam(':search', $searchTerm, PDO::PARAM_STR);
    
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  private function getPriceColumn($insu)
  {
    $validColumns = ['ta', 'tb', 'tc', 'td', 'te'];
    return $validColumns[$insu - 1] ?? 'te';  // Ensures valid column names
  }
}
