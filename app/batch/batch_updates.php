<?php
require_once __DIR__ . '/../../link2.php';

class BatchUpdater
{
  private $conn;

  public function __construct()
  {
    $database = new Database();
    $this->conn = $database->connect();
  }

  public function runUpdates()
  {
    $queries = [

      // 1. Update district in patients
      "UPDATE patients SET district = LEFT(CAST(sector AS CHAR), 2)",

      // 2. Update district in clients
      "UPDATE clients SET district = LEFT(CAST(sector AS CHAR), 2)",

      // 3. Update section in patients
      "UPDATE patients SET section = (SELECT fosaid FROM address LIMIT 1) WHERE section = 0",

      // 4. Update cellule in patients
      "UPDATE patients p 
             JOIN (
                SELECT c.sector_id, MIN(c.cell_id) AS min_cell_id 
                FROM cells_client c 
                GROUP BY c.sector_id
             ) AS cc ON cc.sector_id = p.sector 
             SET p.cellule = cc.min_cell_id 
             WHERE p.cellule = 0",

      // 5. Update village in patients
      "UPDATE patients p 
             JOIN (
                SELECT v.cell_id, MIN(v.village_id) AS min_village_id 
                FROM villages v 
                GROUP BY v.cell_id
             ) AS vv ON vv.cell_id = p.cellule 
             SET p.village = vv.min_village_id 
             WHERE p.village = 0",

      // 6. Remove underscore from patients.famille
      "UPDATE patients SET famille = REPLACE(famille, '_', '') WHERE famille LIKE '%_%'",

      // 7. Remove underscore from clients.famille
      "UPDATE clients SET famille = REPLACE(famille, '_', '') WHERE famille LIKE '%_%'",

      // 8. Transfer national ID to clients.nida
      "UPDATE clients c
             JOIN (
                 SELECT famille
                 FROM clients
                 WHERE LENGTH(famille) = 16
                 GROUP BY famille
                 HAVING COUNT(*) = 1
                   AND famille NOT IN (
                       SELECT nida FROM clients WHERE LENGTH(nida) = 16
                   )
             ) AS sub ON c.famille = sub.famille
             SET c.nida = c.famille",

      // 9. Transfer national ID to patients.nida
      "UPDATE patients c
             JOIN (
                 SELECT famille
                 FROM patients
                 WHERE LENGTH(famille) = 16
                 GROUP BY famille
                 HAVING COUNT(*) = 1
                   AND famille NOT IN (
                       SELECT nida FROM patients WHERE LENGTH(nida) = 16
                   )
             ) AS sub ON c.famille = sub.famille
             SET c.nida = c.famille",

      // 10. Update insurance_id in patients
      "UPDATE patients p
             JOIN (
                 SELECT 
                     ip.id AS insurance_patient_id,
                     c.client_id,
                     c.insurance AS client_insurance
                 FROM clients c
                 INNER JOIN insurances i ON c.insurance = i.insurance
                 INNER JOIN insurance_patients ip ON i.id = ip.insu_id
                 WHERE (
                     c.insurance = 'MUSA' AND c.categorie = ip.categorie
                 ) OR (
                     c.insurance <> 'MUSA' AND c.categorie = ip.percentage
                 )
             ) AS iip ON iip.client_id = p.client_id
             SET p.insurance_id = iip.insurance_patient_id
             WHERE p.insurance_id IS NOT NULL"
    ];

    foreach ($queries as $index => $sql) {
      try {
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        echo "Query " . ($index + 1) . " executed successfully.<br>";
      } catch (PDOException $e) {
        echo "Error in Query " . ($index + 1) . ": " . $e->getMessage() . "<br>";
      }
    }
  }
}

$batch = new BatchUpdater();
$batch->runUpdates();
