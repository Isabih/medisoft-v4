<?php
class ClientRegistryModel
{
  private $conn;

  public function __construct($db)
  {
    $this->conn = $db;
  }

  public function getUpidsByClient($clientID)
  {
    $sql = "SELECT DISTINCT u.upid FROM upid_patients u 
            WHERE u.status IN (0, 1, 3) AND u.client_id = :clientID 
            ORDER BY u.upid ASC";
    $stmt = $this->conn->prepare($sql);
    $stmt->bindParam(':clientID', $clientID, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
  }

  public function getClientDataByUpid($upid)
  {
    $sql = "SELECT
        u.upid AS UPID,
        STR_TO_DATE(c.age, '%d-%m-%Y') AS birthdate,
        TIMESTAMPDIFF(YEAR, STR_TO_DATE(c.age, '%d-%m-%Y'), CURDATE()) AS age,
        c.sex AS gender,
        c.tel AS phone,
        'Rwanda' AS country,
        p.province AS state,
        p.province_id AS state_id,
        d.district AS district,
        s.sector AS sector,
        ce.cell AS cell,
        CONCAT(d.district, ', ', s.sector, ', ', ce.cell) AS line,
        u.document_number AS nida,
        c.beneficiary AS full_names
      FROM upid_patients u
      INNER JOIN patients c ON u.patient_id = c.patient_id
      INNER JOIN districts_client d ON c.district = d.district_id
      INNER JOIN provinces p ON d.province_id = p.province_id
      INNER JOIN sectors_client s ON c.sector = s.sector_id AND d.district_id = s.district_id
      INNER JOIN cells_client ce ON s.sector_id = ce.sector_id AND c.cellule = ce.cell_id
      WHERE u.upid = :upid
      LIMIT 1
    ";

    $stmt = $this->conn->prepare($sql);
    $stmt->bindParam(':upid', $upid, PDO::PARAM_STR);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  public function updateUpidStatus($upid, $status)
  {
    $stmt = $this->conn->prepare("UPDATE upid_patients SET status = :status WHERE upid = :upid");
    $stmt->bindParam(':status', $status, PDO::PARAM_INT);
    $stmt->bindParam(':upid', $upid, PDO::PARAM_STR);
    $stmt->execute();
  }
}
