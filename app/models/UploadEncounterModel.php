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
      'encountermed' => [],
      'medication' => []
    ];

    $sql = "SELECT * FROM encounter_main WHERE client_id = ? AND rhie_status IS NULL ORDER BY date DESC";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$clientID]);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
      if ($row['type'] === 'encountermed') {
        $result['encountermed'][] = $row;
      } elseif ($row['type'] === 'medication') {
        $result['medication'][] = $row;
      }
    }
    return $result;
  }

  public function updateRhieStatus($client_id, $date, $type, $encount_id = null)
  {
    $sql = "UPDATE encounter_main SET rhie_status = 'uploaded' WHERE client_id = ? AND date = ? AND type = ?";
    $params = [$client_id, $date, $type];

    if ($encount_id !== null) {
      $sql .= " AND encount_id = ?";
      $params[] = $encount_id;
    }

    $stmt = $this->db->prepare($sql);
    return $stmt->execute($params);
  }
}
