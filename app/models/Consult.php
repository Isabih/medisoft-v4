<?php
require_once __DIR__ . '/../../link2.php';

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
    $sql = "SELECT act_id, act, code, $priceColumn AS price,insured FROM acts WHERE type = :type AND act LIKE :search LIMIT 15";

    $stmt = $this->db->prepare($sql);

    $stmt->bindParam(':type', $type, PDO::PARAM_STR);

    // Always bind :search, even if empty
    $searchTerm = empty($search) ? '%' : "%$search%";
    $stmt->bindParam(':search', $searchTerm, PDO::PARAM_STR);

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
  public function getRapidExams($type, $insu, $search = '')
  {
    $priceColumn = $this->getPriceColumn($insu);
    $sql = "SELECT act_id, act, code, $priceColumn AS price,insured FROM acts WHERE type = :type AND act LIKE :search AND rapid = 1 LIMIT 15";

    $stmt = $this->db->prepare($sql);

    $stmt->bindParam(':type', $type, PDO::PARAM_STR);

    // Always bind :search, even if empty
    $searchTerm = empty($search) ? '%' : "%$search%";
    $stmt->bindParam(':search', $searchTerm, PDO::PARAM_STR);

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
  public function getActsNoInsured($insu, $search = '')
  {
    $priceColumn = $this->getPriceColumn($insu);
    $sql = "SELECT act_id, act, code, $priceColumn AS price,insured FROM acts WHERE act LIKE :search AND insured = 0 LIMIT 15";

    $stmt = $this->db->prepare($sql);

    // $stmt->bindParam(':type', $type, PDO::PARAM_STR);

    // Always bind :search, even if empty
    $searchTerm = empty($search) ? '%' : "%$search%";
    $stmt->bindParam(':search', $searchTerm, PDO::PARAM_STR);

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
  public function getDiagnostics($search = '')
  {
    $sql = "SELECT id,english,french FROM diags WHERE english LIKE :search OR  french LIKE :search LIMIT 15";

    $stmt = $this->db->prepare($sql);

    // Always bind :search, even if empty
    $searchTerm = empty($search) ? '%' : "%$search%";
    $stmt->bindParam(':search', $searchTerm, PDO::PARAM_STR);

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
  public function getDiagnostic_sec($search = '')
  {
    $sql = "SELECT id,diagnostic FROM diagnostic WHERE diagnostic LIKE :search  LIMIT 15";

    $stmt = $this->db->prepare($sql);

    // Always bind :search, even if empty
    $searchTerm = empty($search) ? '%' : "%$search%";
    $stmt->bindParam(':search', $searchTerm, PDO::PARAM_STR);

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
  public function getDrugs($search = '')
  {
    $sql = "SELECT prod_id,description,full_desc,unit_price,qtty,insured FROM products WHERE description LIKE :search OR  full_desc LIKE :search LIMIT 15";

    $stmt = $this->db->prepare($sql);

    // Always bind :search, even if empty
    $searchTerm = empty($search) ? '%' : "%$search%";
    $stmt->bindParam(':search', $searchTerm, PDO::PARAM_STR);

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
  public function getConsummables($search = '', $insu = null)

  {
    $sql = "SELECT id,name_consommable,unit_price,qtty,insured,type FROM consommables WHERE name_consommable	 LIKE :search LIMIT 15";

    $stmt = $this->db->prepare($sql);

    // Always bind :search, even if empty
    $searchTerm = empty($search) ? '%' : "%$search%";
    $stmt->bindParam(':search', $searchTerm, PDO::PARAM_STR);

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
  public function getConsummablesNoMed($search = '')
  {
    $sql = "SELECT id,name_consommable,unit_price,qtty,insured,type FROM consommables WHERE name_consommable	 LIKE :search AND type='non-med' LIMIT 15";

    $stmt = $this->db->prepare($sql);

    // Always bind :search, even if empty
    $searchTerm = empty($search) ? '%' : "%$search%";
    $stmt->bindParam(':search', $searchTerm, PDO::PARAM_STR);

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  // private function getPriceColumn($insu)
  // {
  //   $validColumns = ['ta', 'tb', 'tc', 'td', 'te'];
  //   return $validColumns[$insu - 1] ?? 'te';  // Ensures valid column names
  // }

  private function getPriceColumn($insuranceName)
  {
    $map = [
      1  => 'ta',
      2  => 'tc',
      3  => 'te',
      4  => 'tb',
      5  => 'te',
      6  => 'td',
      7  => 'td',
      8  => 'td',
      9  => 'td',
      16 => 'td',
      17 => 'td',
      18 => 'td',
      19 => 'td',
    ];

    return $map[strtoupper(trim($insuranceName))] ?? 'td'; // default to 'te' safely
  }
}