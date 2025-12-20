<?php
// app/models/zakhealth/AncUploadModel.php

require_once __DIR__ . '/../../../link2.php';

class AncUploadModel
{
    private PDO $mysql;   // SOURCE (local)
    private PDO $online;  // TARGET (online)

    public function __construct()
    {
        // Local MySQL (source)
        $this->mysql  = (new Database())->connect();

        // Online MySQL (target)
        $this->online = (new OnlineDatabase())->connect();
    }

    /**
     * Fetch pending ANC records FROM LOCAL MYSQL
     */
    public function getPendingRecords(): array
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
     * Insert INTO ONLINE MYSQL (RHIE)
     */
    public function insertOnline(array $data): bool
    {
        $ms_patient_id = '0022' . $data['patient_id'];

        $sql = "
            INSERT INTO vital_sign_online
                (patient_id, ms_patient_id, beneficiary)
            VALUES
                (:patient_id, :ms_patient_id, :beneficiary)
        ";

        $stmt = $this->online->prepare($sql);

        return $stmt->execute([
            ':patient_id'   => $data['patient_id'],
            ':ms_patient_id'=> $ms_patient_id,
            ':beneficiary'  => $data['beneficiary'],
        ]);
    }

    /**
     * Mark record AS UPLOADED IN LOCAL MYSQL
     */
    public function markAsUploaded(int $patient_id): bool
    {
        $sql = "
            UPDATE anc_patient_details
            SET uploaded = 1
            WHERE patient_id = :id
               OR partner_name = :id
        ";

        $stmt = $this->mysql->prepare($sql);
        return $stmt->execute([':id' => $patient_id]);
    }
}
