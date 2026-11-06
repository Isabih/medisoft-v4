<?php

require_once __DIR__ . '/../lib/RhieStatus.php';

/**
 * Phase 10 — FULL_E_TRANSFER write model (status, hash, dirty flag, audit log).
 */
final class FullTransferEncounterUploadModel
{
    private PDO $db;
    private ?bool $hasSyncColumns = null;
    private ?bool $hasSyncLog = null;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function markUploaded(string $encountId, ?string $contentHash = null, string $syncAction = 'create', ?int $httpStatus = null): void
    {
        if ($this->hasSyncColumns()) {
            $sql = "UPDATE encounter_main
                    SET rhie_status = :status,
                        rhie_uploaded_at = NOW(),
                        rhie_content_hash = :hash,
                        rhie_needs_resync = 0,
                        rhie_last_error = NULL,
                        rhie_last_http_status = :http_status,
                        rhie_last_sync_action = :sync_action,
                        rhie_last_attempt_at = NOW()
                    WHERE encount_id = :encount_id AND type = 'FULL_E_TRANSFER'";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':status'      => RhieStatus::UPLOADED,
                ':hash'        => $contentHash,
                ':http_status' => $httpStatus,
                ':sync_action' => $syncAction,
                ':encount_id'  => $encountId,
            ]);
            return;
        }

        $sql = "UPDATE encounter_main
                SET rhie_status = :status, rhie_uploaded_at = NOW()
                WHERE encount_id = :encount_id AND type = 'FULL_E_TRANSFER'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':status'     => RhieStatus::UPLOADED,
            ':encount_id' => $encountId,
        ]);
    }

    public function markError(string $encountId, ?string $errorMessage = null, ?int $httpStatus = null, ?string $syncAction = null): void
    {
        if ($this->hasSyncColumns()) {
            $sql = "UPDATE encounter_main
                    SET rhie_status = :status,
                        rhie_needs_resync = 0,
                        rhie_last_error = :error,
                        rhie_last_http_status = :http_status,
                        rhie_last_sync_action = COALESCE(:sync_action, rhie_last_sync_action),
                        rhie_last_attempt_at = NOW()
                    WHERE encount_id = :encount_id AND type = 'FULL_E_TRANSFER'";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':status'      => RhieStatus::ERROR,
                ':error'       => $errorMessage !== null ? mb_substr($errorMessage, 0, 2000) : null,
                ':http_status' => $httpStatus,
                ':sync_action' => $syncAction,
                ':encount_id'  => $encountId,
            ]);
            return;
        }

        $sql = "UPDATE encounter_main
                SET rhie_status = :status
                WHERE encount_id = :encount_id AND type = 'FULL_E_TRANSFER'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':status'     => RhieStatus::ERROR,
            ':encount_id' => $encountId,
        ]);
    }

    /**
     * Reset to PENDING so create/update batch will resend (same Encounter UUID → update on HIE).
     */
    /**
     * Keep a marker that HIE already accepted this transfer.
     * Resync sets the row back to pending, and a later failed attempt
     * must still be allowed to POST the same transfer id.
     */
    public function rememberAcceptedForResync(string $encountId): void
    {
        if (!$this->hasSyncColumns()) {
            return;
        }

        $sql = "UPDATE encounter_main
                SET rhie_last_sync_action = 'update'
                WHERE encount_id = :encount_id
                  AND type = 'FULL_E_TRANSFER'
                  AND rhie_status = :uploaded
                  AND (
                        rhie_last_sync_action IS NULL
                        OR rhie_last_sync_action NOT IN ('create', 'update')
                  )";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':encount_id' => $encountId,
            ':uploaded'   => RhieStatus::UPLOADED,
        ]);
    }

    /**
     * True when this FULL_E_TRANSFER was already accepted on HIE.
     * A pending/error resync still counts if the last send was create/update,
     * or the sync log has a successful create/update.
     */
    public function wasAcceptedOnHie(string $encountId): bool
    {
        if ($this->hasSyncColumns()) {
            $stmt = $this->db->prepare(
                "SELECT rhie_status, rhie_last_sync_action, rhie_content_hash
                 FROM encounter_main
                 WHERE encount_id = :id AND type = 'FULL_E_TRANSFER'
                 LIMIT 1"
            );
            $stmt->execute([':id' => $encountId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (is_array($row)) {
                if ((int) ($row['rhie_status'] ?? 0) === RhieStatus::UPLOADED) {
                    return true;
                }
                $action = (string) ($row['rhie_last_sync_action'] ?? '');
                if ($action === 'create' || $action === 'update') {
                    return true;
                }
                // Successful upload always stores a content hash.
                if (trim((string) ($row['rhie_content_hash'] ?? '')) !== '') {
                    return true;
                }
            }
        }

        if (!$this->hasSyncLogTable()) {
            return false;
        }

        $stmt = $this->db->prepare(
            "SELECT 1
             FROM rhie_upload_sync_log
             WHERE encount_id = :id
               AND success = 1
               AND sync_action IN ('create', 'update')
             LIMIT 1"
        );
        $stmt->execute([':id' => $encountId]);

        return (bool) $stmt->fetchColumn();
    }

    public function markPendingForResync(string $encountId, string $reason = 'manual_resync'): void
    {
        if ($this->hasSyncColumns()) {
            $sql = "UPDATE encounter_main
                    SET rhie_last_sync_action = CASE
                            WHEN rhie_status = :uploaded
                             AND (rhie_last_sync_action IS NULL
                                  OR rhie_last_sync_action NOT IN ('create', 'update'))
                            THEN 'update'
                            ELSE rhie_last_sync_action
                        END,
                        rhie_status = :status,
                        rhie_needs_resync = 1,
                        rhie_content_hash = NULL,
                        rhie_last_error = :reason,
                        rhie_last_attempt_at = NOW()
                    WHERE encount_id = :encount_id AND type = 'FULL_E_TRANSFER'";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':uploaded'   => RhieStatus::UPLOADED,
                ':status'     => RhieStatus::PENDING,
                ':reason'     => mb_substr($reason, 0, 2000),
                ':encount_id' => $encountId,
            ]);
            return;
        }

        $sql = "UPDATE encounter_main
                SET rhie_status = :status
                WHERE encount_id = :encount_id AND type = 'FULL_E_TRANSFER'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':status'     => RhieStatus::PENDING,
            ':encount_id' => $encountId,
        ]);
    }

    /**
     * Automatically reset ERROR (+ dirty UPLOADED) transfers so the next upload cycle resends them.
     *
     * @return array{reset_count:int,ids:list<string>}
     */
    public function autoResetErrorsForRetry(int $limit = 100, ?string $onOrAfterDate = null): array
    {
        $limit = max(1, min(500, $limit));
        $dateFloor = '';
        if ($onOrAfterDate !== null && $onOrAfterDate !== '') {
            $safe = preg_replace('/[^0-9\-]/', '', $onOrAfterDate) ?: '';
            if ($safe !== '') {
                $dateFloor = " AND date >= '{$safe}'";
            }
        }

        $dirty = $this->hasSyncColumns() ? ' OR rhie_needs_resync = 1' : '';
        $sql = "SELECT encount_id
                FROM encounter_main
                WHERE type = 'FULL_E_TRANSFER'
                  AND (
                        rhie_status = " . RhieStatus::ERROR . "
                     {$dirty}
                  )
                  {$dateFloor}
                ORDER BY date DESC, client_id ASC
                LIMIT {$limit}";
        $ids = $this->db->query($sql)->fetchAll(PDO::FETCH_COLUMN) ?: [];
        $reset = [];
        foreach ($ids as $id) {
            $encountId = (string) $id;
            $this->rememberAcceptedForResync($encountId);
            $this->markPendingForResync($encountId, 'auto_reset_errors_for_retry');
            $this->logSyncAttempt($encountId, 'reset', true, null, null, 'auto_reset_errors_for_retry');
            $reset[] = $encountId;
        }

        return ['reset_count' => count($reset), 'ids' => $reset];
    }

    /**
     * Mark FULL_E_TRANSFER for a patient/day dirty after local referral/clinical update.
     */
    public function markDirtyForClientDate(int $clientId, string $date, string $reason = 'local_update'): int
    {
        if ($this->hasSyncColumns()) {
            // Keep create/update marker so a later Client Registry miss still allows resend.
            $sql = "UPDATE encounter_main
                    SET rhie_last_sync_action = CASE
                            WHEN rhie_status = :uploaded
                             AND (rhie_last_sync_action IS NULL
                                  OR rhie_last_sync_action NOT IN ('create', 'update'))
                            THEN 'update'
                            ELSE rhie_last_sync_action
                        END,
                        rhie_status = :status,
                        rhie_needs_resync = 1,
                        rhie_content_hash = NULL,
                        rhie_last_error = :reason,
                        rhie_last_attempt_at = NOW()
                    WHERE client_id = :client_id
                      AND date = :date
                      AND type = 'FULL_E_TRANSFER'";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':uploaded'  => RhieStatus::UPLOADED,
                ':status'    => RhieStatus::PENDING,
                ':reason'    => mb_substr($reason, 0, 2000),
                ':client_id' => $clientId,
                ':date'      => $date,
            ]);

            return $stmt->rowCount();
        }

        $sql = "UPDATE encounter_main
                SET rhie_status = :status
                WHERE client_id = :client_id
                  AND date = :date
                  AND type = 'FULL_E_TRANSFER'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':status'    => RhieStatus::PENDING,
            ':client_id' => $clientId,
            ':date'      => $date,
        ]);

        return $stmt->rowCount();
    }

    /**
     * @param array<string, mixed> $meta
     */
    public function logSyncAttempt(
        string $encountId,
        string $syncAction,
        bool $success,
        ?int $httpStatus = null,
        ?string $contentHash = null,
        ?string $errorMessage = null,
        ?int $clientId = null,
        ?string $transferId = null,
        ?array $payloadSummary = null
    ): void {
        if (!$this->hasSyncLogTable()) {
            return;
        }

        try {
            $sql = "INSERT INTO rhie_upload_sync_log
                    (encount_id, resource_type, sync_action, http_status, success, content_hash,
                     error_message, client_id, transfer_id, payload_summary)
                    VALUES
                    (:encount_id, 'FULL_E_TRANSFER', :sync_action, :http_status, :success, :content_hash,
                     :error_message, :client_id, :transfer_id, :payload_summary)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':encount_id'      => $encountId,
                ':sync_action'     => $syncAction,
                ':http_status'     => $httpStatus,
                ':success'         => $success ? 1 : 0,
                ':content_hash'    => $contentHash,
                ':error_message'   => $errorMessage !== null ? mb_substr($errorMessage, 0, 2000) : null,
                ':client_id'       => $clientId,
                ':transfer_id'     => $transferId,
                ':payload_summary' => $payloadSummary !== null
                    ? json_encode($payloadSummary, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
                    : null,
            ]);
        } catch (Throwable $e) {
            // Never abort a successful HIE upload because audit logging failed.
            error_log('rhie_upload_sync_log insert failed: ' . $e->getMessage());
        }
    }

    public function hasSyncColumns(): bool
    {
        if ($this->hasSyncColumns !== null) {
            return $this->hasSyncColumns;
        }

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'encounter_main'
               AND COLUMN_NAME = 'rhie_content_hash'"
        );
        $stmt->execute();
        $this->hasSyncColumns = ((int) $stmt->fetchColumn()) > 0;

        return $this->hasSyncColumns;
    }

    private function hasSyncLogTable(): bool
    {
        if ($this->hasSyncLog !== null) {
            return $this->hasSyncLog;
        }

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'rhie_upload_sync_log'"
        );
        $stmt->execute();
        $this->hasSyncLog = ((int) $stmt->fetchColumn()) > 0;

        return $this->hasSyncLog;
    }
}
