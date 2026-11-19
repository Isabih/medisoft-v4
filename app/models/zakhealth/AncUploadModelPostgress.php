<?php
// app/models/zakhealth/AncUploadModel.php
require_once __DIR__ . '/../../../link_postgres.php';
require_once __DIR__ . '/../../../link2.php';

class AncUploadModel
{
  private $mysql;
  private $pgsql;

  public function __construct()
  {
    $this->mysql = (new Database())->connect();   // SOURCE
    $this->pgsql = (new DatabasePgsql())->connect();   // TARGET
  }

  /**
   * Fetch pending records FROM MYSQL
   */
  public function getPendingRecords()
  {
    $sql = "
            SELECT 
                apd.patient_id,
                apd.partner_name,
                p.beneficiary,
                p.family_name,
                p.given_name
            FROM anc_patient_details apd
            JOIN patients p 
              ON (apd.patient_id = p.patient_id 
              OR apd.partner_name = p.patient_id)
            WHERE apd.uploaded = 0
        ";

    $stmt = $this->mysql->prepare($sql);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  /**
   * Insert INTO POSTGRESQL
   */
  public function insertOnline(array $data)
  {
    $ms_patient_id = '0022' . $data['patient_id'];

    $sql = "INSERT INTO vital_sign
            (patient_id, ms_patient_id, beneficiary)
            VALUES
            (:patient_id, :ms_patient_id, :beneficiary)
        ";

    $stmt = $this->pgsql->prepare($sql);
    return $stmt->execute([
      ':patient_id'   => $data['patient_id'],
      ':beneficiary'  => $data['beneficiary'],
      ':ms_patient_id'  => $ms_patient_id,
    ]);
  }

  /**
   * Update MYSQL uploaded flag
   */
  public function markAsUploaded($patient_id)
  {
    $sql = "UPDATE anc_patient_details
      SET uploaded = 1
      WHERE patient_id = :id OR partner_name = :id
    ";

    $stmt = $this->mysql->prepare($sql);
    return $stmt->execute([':id' => $patient_id]);
  }
}
