<?php
require_once __DIR__ . '/../../link2.php';
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
class EncounterModel
{
  private $db;

  public function __construct($db)
  {
    $this->db = $db;
  }

  public function insertMainEncounter($data)
  {
    require_once dirname(__DIR__, 2) . '/rhie-local/lib/RhiePipelineGuard.php';
    RhiePipelineGuard::assertLegacyWriteAllowed('app/models/EncounterModel::insertMainEncounter');

    $sql = "INSERT INTO encounter_main (encount_id, type, upid, client_id, date, time, rhie_status, rhie_uploaded_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE rhie_status=VALUES(rhie_status), rhie_uploaded_at=VALUES(rhie_uploaded_at)";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute($data);
  }

  public function insertEncounter($data)
  {
    require_once dirname(__DIR__, 2) . '/rhie-local/lib/RhiePipelineGuard.php';
    RhiePipelineGuard::assertLegacyWriteAllowed('app/models/EncounterModel::insertEncounter');

    $sql = "INSERT INTO encounter_patients (encount_id, type, upid, client_id, source_id,source_table, date, time, rhie_status, rhie_uploaded_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute($data);
  }

  public function markOrderAsUploaded($order_id)
  {
    $sql = "UPDATE orders SET rhie_status = 1 WHERE order_id = ?";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute([$order_id]);
  }

  public function markLabAsUploaded($test_id)
  {
    $sql = "UPDATE lab_results SET rhie_status = 1 WHERE test_id = ?";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute([$test_id]);
  }

  public function markDiagAsUploaded($client_id,$date)
  {
    $sql = "UPDATE diag_client SET rhie_status = 1 WHERE client_id = ? AND date = ?";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute([$client_id,$date]);
  }
  
  public function markPlaintEvalOldAsUploaded($client_id,$date)
  {
    $sql = "UPDATE evaluations_old SET rhie_status = 1 WHERE client_id = ? AND indicator_id = 9 AND date = ?";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute([$client_id,$date]);
  }
  
  public function markVitalEvalOldAsUploaded($client_id,$date)
  {
    $sql = "UPDATE evaluations_old SET rhie_status = 1 WHERE client_id = ? AND date = ?";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute([$client_id,$date]);
  }
  
  public function markVitalNCDsAsUploaded($client_id,$date)
  {
    $sql = "UPDATE ncds SET rhie_status = 1 WHERE client_id = ? AND date = ?";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute([$client_id,$date]);
  }
  
  public function markPlainteNCDsAsUploaded($client_id,$date)
  {
    $sql = "UPDATE ncds SET rhie_status = 1 WHERE client_id = ? AND date = ?";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute([$client_id,$date]);
  }
  
  public function markDiagnosticNCDsAsUploaded($client_id,$date)
  {
    $sql = "UPDATE ncds SET rhie_status = 1 WHERE client_id = ? AND date = ?";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute([$client_id,$date]);
  }

  public function checkMainEncounterExists($upid, $client_id, $date, $type)
  {
    $sql = "SELECT 1 FROM encounter_main WHERE upid = ? AND client_id = ? AND date = ? AND type = ?";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$upid, $client_id, $date, $type]);
    return $stmt->fetchColumn();
  }
}
