<?php

class MissingNamesModel
{
  private $db;

  public function __construct()
  {
    $database = new Database();
    $this->db = $database->connect();
  }

  public function getPatientsWithoutNames()
  {
    $sql = "SELECT 
                    p.patient_id,
                    p.beneficiary,
                    p.family_name,
                    p.given_name,
                    p.nida,
                    p.famille,
                    p.age,
                    i.insurance_code,
                    i.insurance AS insurance_name
                FROM patients p
                LEFT JOIN insurance_patients ip 
                    ON ip.patient_id = p.patient_id
                LEFT JOIN insurances i 
                    ON i.insu_id = ip.insurance_id
                WHERE 
                    (p.family_name IS NULL OR p.family_name = '')
                    OR
                    (p.given_name IS NULL OR p.given_name = '')
                ORDER BY p.patient_id DESC";

    $stmt = $this->db->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
}
