<?php
require_once __DIR__ . '/../../../link2.php';

class NurseFormModel
{
  private $db;

  public function __construct()
  {
    $database = new Database();
    $this->db = $database->connect();
  }

  // Get order info
  public function getOrderInfo($client_id, $date)
  {
    $sql = "SELECT date, voucher_rssb, service 
                FROM orders 
                WHERE client_id = :client_id 
                AND date = :date
                ORDER BY time ASC 
                LIMIT 1";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      ':client_id' => $client_id,
      ':date' => $date
    ]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  // Mark as printed
  public function markAsPrinted($client_id, $date)
  {
    $sql = "UPDATE orders 
                SET printed = 1 
                WHERE client_id = :client_id 
                AND date = :date";

    $stmt = $this->db->prepare($sql);
    return $stmt->execute([
      ':client_id' => $client_id,
      ':date' => $date
    ]);
  }

  // Get patient info
  public function getPatientInfo($client_id)
  {
    $sql = "SELECT 
                    p.patient_id,
                    p.insurance_code,
                    i.insurance,
                    ip.categorie,
                    p.famille,
                    p.chef,
                    p.beneficiary,
                    p.serie,
                    p.adherent,
                    p.sex,
                    p.department_aff,
                    p.age,
                    p.prisoner,
                    p.tel
                FROM patients p
                LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                LEFT JOIN insurances i ON ip.insu_id = i.id
                WHERE p.patient_id = :client_id";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      ':client_id' => $client_id
    ]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  // Get address info
  public function getAddress()
  {
    $sql = "SELECT district, hc, fosaid 
            FROM address 
            LIMIT 1";

    $stmt = $this->db->prepare($sql);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  // Get receiver name
  public function getReceiverName($client_id, $date)
  {
    $sql = "SELECT u.fullname
            FROM orders o
            INNER JOIN users u ON o.user = u.id
            WHERE o.insured = 0
            AND o.client_id = :client_id
            AND o.date = :date
            LIMIT 1";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      ':client_id' => $client_id,
      ':date' => $date
    ]);

    return $stmt->fetchColumn(); // returns fullname only
  }
}
