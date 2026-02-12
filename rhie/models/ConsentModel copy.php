<?php
class ConsentModel
{
  private $pdo;

  public function __construct($pdo)
  {
    $this->pdo = $pdo;
  }

  public function hasActiveConsent($patientId, $scope)
  {
    $sql = "SELECT id FROM patient_consents
                WHERE patient_id=? AND scope=? AND status='active'
                LIMIT 1";
    $stmt = $this->pdo->prepare($sql);
    $stmt->execute([$patientId, $scope]);
    return $stmt->fetch() !== false;
  }

  public function saveConsent($data)
  {
    $sql = "INSERT INTO patient_consents
                (patient_id, upid, fhir_consent_id, status, scope, consent_date)
                VALUES (?,?,?,?,?,?)";
    $stmt = $this->pdo->prepare($sql);
    return $stmt->execute([
      $data['patient_id'],
      $data['upid'],
      $data['fhir_id'],
      $data['status'],
      $data['scope'],
      $data['dateTime']
    ]);
  }
}
