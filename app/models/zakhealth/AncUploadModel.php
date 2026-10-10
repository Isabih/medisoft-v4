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
    public function getPendingRecords($service_id): array
    {
        $sql = "SELECT DISTINCT p.patient_id 
        FROM patients p 
        JOIN clientts c ON p.patient_id = c.client_id
        WHERE p.uploaded = 0 AND c.service_id = ? AND CURDATE() = c.date
        ";

        $stmt = $this->mysql->prepare($sql);
        $stmt->execute([$service_id]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Insert INTO ONLINE MYSQL (RHIE)
     */
    public function insertOnline(array $data): bool
    {
        // Generate MS Patient ID and select fosaid in table address
        $fosa = $this->mysql->query("SELECT fosaid FROM address LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if (!$fosa || empty($fosa['fosaid'])) {
            throw new Exception('FOSAID not found in local address table');
        }

        $fosaid = $fosa['fosaid'];
        $ms_patient_id = $fosaid . '-' . $data['patient_id'];

        $sql = "INSERT INTO vital_sign_online (patient_id, ms_patient_id, beneficiary, fosaid) VALUES (:patient_id, :ms_patient_id, :beneficiary, :fosaid)";

        $stmt = $this->online->prepare($sql);

        return $stmt->execute([
            ':patient_id'   => $data['patient_id'],
            ':ms_patient_id'=> $ms_patient_id,
            ':beneficiary'  => $data['beneficiary'],
            ':fosaid'       => $fosaid
        ]);
    }

    /**
     * Mark record AS UPLOADED IN LOCAL MYSQL
     */
    public function markAsUploaded(int $patient_id): bool
    {
        $sql = "UPDATE patients
            SET uploaded = 1
            WHERE patient_id = :id
        ";

        $stmt = $this->mysql->prepare($sql);
        return $stmt->execute([':id' => $patient_id]);
    }
}
