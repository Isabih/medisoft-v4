<?php

require_once __DIR__ . '/../lib/RhieStatus.php';

/**
 * Phase 10 — FULL_E_TRANSFER write model (success-only status updates).
 */
final class FullTransferEncounterUploadModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function markUploaded(string $encountId): void
    {
        $sql = "UPDATE encounter_main
                SET rhie_status = :status, rhie_uploaded_at = NOW()
                WHERE encount_id = :encount_id AND type = 'FULL_E_TRANSFER'";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':status'     => RhieStatus::UPLOADED,
            ':encount_id' => $encountId,
        ]);
    }

    public function markError(string $encountId): void
    {
        $sql = "UPDATE encounter_main
                SET rhie_status = :status, rhie_uploaded_at = NULL
                WHERE encount_id = :encount_id AND type = 'FULL_E_TRANSFER'";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':status'     => RhieStatus::ERROR,
            ':encount_id' => $encountId,
        ]);
    }
}
