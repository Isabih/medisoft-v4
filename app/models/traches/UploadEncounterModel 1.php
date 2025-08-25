<?php
include '../../link2.php';

class UploadEncounterModel
{
  private $db;

  public function __construct($db)
  {
    $this->db = $db;
  }

  public function getEncountersForClient($clientID)
  {
    $result = [
      'encountermedicine' => [],
      'medication' => []
    ];

    // Get main encounter
    $sqlMain = "SELECT * FROM encounter_main WHERE client_id = ? AND rhie_status = 2 ORDER BY date DESC";
    $stmtMain = $this->db->prepare($sqlMain);
    $stmtMain->execute([$clientID]);
    $result['encountermedicine'] = $stmtMain->fetchAll(PDO::FETCH_ASSOC);

    // Get medications from encounter_patients
    $sqlMed = "SELECT * FROM encounter_patients WHERE client_id = ? AND rhie_status = 2 ORDER BY date DESC";
    $stmtMed = $this->db->prepare($sqlMed);
    $stmtMed->execute([$clientID]);
    $result['medication'] = $stmtMed->fetchAll(PDO::FETCH_ASSOC);

    return $result;
  }

  public function updateRhieStatus($client_id, $date, $type, $encount_id = null)
  {
    $table = $type === 'encountermedicine' ? 'encounter_main' : 'encounter_patients';
    $sql = "UPDATE $table SET rhie_status = 1, rhie_uploaded_at = NOW() WHERE client_id = ? AND date = ?";
    $params = [$client_id, $date];

    if ($encount_id !== null) {
      $sql .= " AND encount_id = ?";
      $params[] = $encount_id;
    }

    $stmt = $this->db->prepare($sql);
    return $stmt->execute($params);
  }
}
