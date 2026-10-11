<?php

require_once __DIR__ . '/../lib/RhieStatus.php';

/**
 * Patient Registry write model — status updates only after confirmed HIE success.
 */
final class PatientRegistryModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function markUploaded(string $upid): void
    {
        $this->updateStatus($upid, RhieStatus::UPID_UPLOADED);
    }

    public function markError(string $upid): void
    {
        $this->updateStatus($upid, RhieStatus::UPID_ERROR);
    }

    private function updateStatus(string $upid, int $status): void
    {
        $sql = 'UPDATE upid_patients SET status = :status, updated_at = NOW() WHERE upid = :upid';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':status' => $status,
            ':upid'   => $upid,
        ]);
    }
}
