
<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
class PatientUPID
{
  private $db;

  public function __construct(PDO $connection)
  {
    $this->db = $connection;
  }

  public function getPatientsWithoutUPID()
  {
    $sql = "SELECT * FROM patients WHERE rhie_status = 0 AND DATE(created_at) BETWEEN DATE('2025-04-18') AND CURRENT_DATE()";
    return $this->db->query($sql);
  }

  public function upidExists($upid)
  {
    $sql = "SELECT COUNT(*) FROM upid_patients WHERE upid = :upid";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':upid' => $upid]);
    return $stmt->fetchColumn() > 0;
  }

  public function getClientIdByPatientId($patientId)
  {
    $sql = "SELECT client_id FROM patients WHERE patient_id = :patientId LIMIT 1";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':patientId' => $patientId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row ? $row['client_id'] : null;
  }

  public function saveUPID($upid, $documentType, $documentNumber, $patientId, $clientId = 0, $status = 1)
  {
    $sql = "INSERT INTO upid_patients (upid, document_type, document_number, patient_id, client_id, status) VALUES (:upid, :documentType, :documentNumber, :patientId, :clientId, :status)";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute([
      ':upid' => $upid,
      ':documentType' => $documentType,
      ':documentNumber' => $documentNumber,
      ':patientId' => $patientId,
      ':clientId' => $clientId,
      ':status' => $status
    ]);
  }

  public function markPatientAsGenerated($patientId, $status = 1)
  {
    $sql = "UPDATE patients SET rhie_status = :status WHERE patient_id = :patientId";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute([
      ':status' => $status,
      ':patientId' => $patientId
    ]);
  }

  public function getFosaid()
  {
    $sql = "SELECT fosaid FROM address WHERE address_id = 1";
    $stmt = $this->db->prepare($sql);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row && isset($row['fosaid'])) {
      return str_pad($row['fosaid'], 4, '0', STR_PAD_LEFT); // Pads to 4 digits (e.g., 5 → 0005)
    }

    return '0000'; // Fallback if not found
  }
}
