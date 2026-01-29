<?php
// app/models/zakhealth/VitalSignOnlineModel.php

require_once __DIR__ . '/../../../link2.php';

class VitalSignOnlineModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = (new OnlineDatabase())->connect();
    }

    public function getByMsPatientId(string $msPatientId): array
    {
        $sql = "
            SELECT 
                id,
                patient_id,
                MS_patient_id,
                family_name,
                given_name,
                beneficiary,
                vital_name,
                vital_value,
                explanation,
                measurement_time,
                fosaid,
                status,
                created_at
            FROM vital_sign_online
            WHERE MS_patient_id = :ms_patient_id
            ORDER BY measurement_time DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':ms_patient_id' => $msPatientId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
