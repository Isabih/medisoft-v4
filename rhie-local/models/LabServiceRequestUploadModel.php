<?php

require_once __DIR__ . '/../lib/RhieStatus.php';

/**
 * Phase 8 — Laboratory ServiceRequest write model (success-only status updates).
 */
final class LabServiceRequestUploadModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function markUploaded(string $encountId): void
    {
        $sql = "UPDATE encounter_patients
                SET rhie_status = :status, rhie_uploaded_at = NOW()
                WHERE encount_id = :encount_id AND type = 'lab_request'";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':status'     => RhieStatus::UPLOADED,
            ':encount_id' => $encountId,
        ]);
    }
}
