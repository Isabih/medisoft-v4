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
    $sql = "SELECT date, voucher_rssb, service, client_id 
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

  // Check if order has hospitalisation
  public function hasHospitalisation($client_id, $date)
  {
    $sql = "SELECT COUNT(*) 
            FROM orders
            WHERE client_id = :client_id
            AND type = 'hospitalisation'
            AND date = :date
            AND deleted = 0";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      ':client_id' => $client_id,
      ':date' => $date
    ]);

    return $stmt->fetchColumn() > 0;
  }

  // Check if order has new or old case
  public function hasNewOldCase($client_id, $date)
  {
    $sql = "SELECT COUNT(*) 
            FROM orders
            WHERE client_id = :client_id
            AND date = :date
            AND cases = 1";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      ':client_id' => $client_id,
      ':date' => $date
    ]);

    return $stmt->fetchColumn() > 0;
  }

  // Get count of insured orders for the client on the given date
  public function getInsuredOrderCount($client_id, $date)
  {
    $sql = "SELECT COUNT(*) 
            FROM orders
            WHERE client_id = :client_id
            AND insured = 1
            AND date = :date";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      ':client_id' => $client_id,
      ':date' => $date
    ]);

    return (int) $stmt->fetchColumn();
  }

  // Get primary diagnoses for the client on the given date
  public function getPrimaryDiagnoses($client_id, $date)
  {
    $sql = "SELECT d.english
            FROM diag_client dc
            INNER JOIN diags d ON dc.diag_id = d.id
            WHERE dc.client_id = :client_id
            AND DATE(dc.date) = :date
            AND dc.deleted = 0";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      ':client_id' => $client_id,
      ':date' => $date
    ]);

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
  }


  // Get secondary diagnoses for the client on the given date
  public function getSecondaryDiagnoses($client_id, $date)
  {
    $sql = "SELECT d.diagnostic
            FROM diag_client_s dc
            INNER JOIN diagnostic d ON dc.diag_id = d.id
            WHERE dc.client_id = :client_id
            AND DATE(dc.date) = :date";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
      ':client_id' => $client_id,
      ':date' => $date
    ]);

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
  }
}
