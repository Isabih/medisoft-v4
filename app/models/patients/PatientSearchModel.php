<?php
// app/models/patients/PatientSearchModel.php

class PatientSearchModel
{
  private PDO $db;

  public function __construct(PDO $db)
  {
    $this->db = $db;
  }

  public function liveSearch(string $insurance, string $keyword): array
  {
    $sql = "SELECT 
        p.patient_id,
        p.nida,
        TIMESTAMPDIFF(YEAR, p.age, CURDATE()) AS age,
        p.age AS birth_date,
        p.famille,
        p.beneficiary,
        u.upid,
        i.insurance,
        CASE 
          WHEN p.sex = 1 THEN 'M'
          WHEN p.sex = 2 THEN 'F'
          ELSE 'UNK'
        END AS sex,
        p.insurance_code
    FROM patients p
    INNER JOIN insurance_patients ip ON p.insurance_id = ip.id
    INNER JOIN insurances i ON ip.insu_id = i.id
    LEFT JOIN upid_patients u ON p.patient_id = u.patient_id
    WHERE i.insurance = :insurance
        ";

    /* ==========================
           SEARCH LOGIC PER INSURANCE
        ===========================*/

    if (in_array(strtolower($insurance), ['rssb', 'mmi'])) {
      // RSSB / MMI → search by insurance_code OR NID
      $sql .= " AND (
                p.insurance_code LIKE :keyword
                OR p.nida LIKE :keyword
            )";
    } elseif (strtolower($insurance) === 'prive') {
      // PRIVE → search by NID only
      $sql .= " AND p.nida LIKE :keyword";
    } else {
      // Others → search by UPID or NID
      $sql .= " AND (
      p.insurance_code LIKE :keyword
                OR u.upid LIKE :keyword
                OR p.nida LIKE :keyword
            )";
    }

    $sql .= " ORDER BY p.patient_id DESC LIMIT 10";

    $stmt = $this->db->prepare($sql);
    $stmt->bindValue(':insurance', $insurance);
    $stmt->bindValue(':keyword', "%{$keyword}%");
    $stmt->execute();

    return $stmt->fetchAll();
  }
}
