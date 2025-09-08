
<?php
class PatientUPID
{
  private $db;
  private $fosaid = '0513';

  public function __construct(PDO $connection)
  {
    $this->db = $connection;
  }

  public function getPatientsWithoutUPID()
  {
    $sql = "SELECT * FROM patients WHERE rhie_status = 0";
    return $this->db->query($sql);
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
    return $this->fosaid;
  }
}
