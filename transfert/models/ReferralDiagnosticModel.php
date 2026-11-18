<?php

class ReferralDiagnosticModel
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function isValidVisitDate($date): bool
    {
        if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }

        $parts = explode('-', $date);
        return checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
    }

    public function hasActiveDiagnostic($client_id, $date): bool
    {
        $client_id = (int) $client_id;
        if ($client_id <= 0 || !$this->isValidVisitDate((string) $date)) {
            return false;
        }

        $stmt = $this->conn->prepare(
            "SELECT id
             FROM diag_client
             WHERE client_id = :client_id
               AND date = :date
               AND deleted = 0
               AND diag_id > 0
             LIMIT 1"
        );
        $stmt->execute([
            ':client_id' => $client_id,
            ':date' => $date,
        ]);

        return (bool) $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * SQL for the diagnosis code column. `diags.code` exists on some centres only (here the table is id, english, french):
     * naming a missing column made every query of this class fail with a fatal error, so the e-transfer thought no diagnostic
     * had been recorded and could not search one either (16 Nov 2026). Where the column is missing the code is simply NULL.
     */
    private function codeColumn(string $alias = ''): string
    {
        static $has = null;
        if ($has === null) {
            try {
                $q = $this->conn->query("SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'diags' AND column_name = 'code' LIMIT 1");
                $has = (bool) ($q && $q->fetchColumn());
            } catch (Throwable $e) {
                $has = false;
            }
        }
        return $has ? ($alias !== '' ? $alias . '.code' : 'code') : 'NULL AS code';
    }

    public function getActiveDiagnostics($client_id, $date): array
    {
        $client_id = (int) $client_id;
        if ($client_id <= 0 || !$this->isValidVisitDate((string) $date)) {
            return [];
        }

        $stmt = $this->conn->prepare(
            "SELECT dc.id AS diag_client_id, dc.diag_id, " . $this->codeColumn('d') . ", d.english, d.french
             FROM diag_client dc
             LEFT JOIN diags d ON d.id = dc.diag_id
             WHERE dc.client_id = :client_id
               AND dc.date = :date
               AND dc.deleted = 0
               AND dc.diag_id > 0
             ORDER BY dc.id ASC"
        );
        $stmt->execute([
            ':client_id' => $client_id,
            ':date' => $date,
        ]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $result = [];
        foreach ($rows as $row) {
            $result[] = $this->formatDiagnosticRow($row);
        }

        return $result;
    }

    /**
     * @return array{ok:bool,message?:string,has_diagnostic?:bool,diagnostics?:array}
     */
    public function softDeleteReferralDiagnostic($client_id, $date, $diag_client_id): array
    {
        $client_id = (int) $client_id;
        $diag_client_id = (int) $diag_client_id;
        $date = trim((string) $date);

        if ($client_id <= 0 || $diag_client_id <= 0 || !$this->isValidVisitDate($date)) {
            return ['ok' => false, 'message' => 'Invalid diagnostic delete request.'];
        }

        $stmt = $this->conn->prepare(
            "UPDATE diag_client
             SET deleted = 1, deleted_at = NOW()
             WHERE id = :diag_client_id
               AND client_id = :client_id
               AND date = :date
               AND deleted = 0
               AND diag_id > 0"
        );
        $stmt->execute([
            ':diag_client_id' => $diag_client_id,
            ':client_id' => $client_id,
            ':date' => $date,
        ]);

        if ($stmt->rowCount() < 1) {
            return ['ok' => false, 'message' => 'The diagnostic was not found for this patient and date.'];
        }

        return [
            'ok' => true,
            'has_diagnostic' => $this->hasActiveDiagnostic($client_id, $date),
            'diagnostics' => $this->getActiveDiagnostics($client_id, $date),
        ];
    }

    private function formatDiagnosticRow(array $row): array
    {
        $english = trim((string) ($row['english'] ?? ''));
        $french = trim((string) ($row['french'] ?? ''));
        $code = trim((string) ($row['code'] ?? ''));
        if ($english === '' && $french === '') {
            $label = 'Unknown diagnostic';
        } else {
            $label = $english . ' / ' . $french;
            if ($code !== '') {
                $label = $code . ' — ' . $label;
            }
        }

        return [
            'diag_client_id' => (int) $row['diag_client_id'],
            'diag_id' => (int) $row['diag_id'],
            'code' => $code,
            'english' => $english,
            'french' => $french,
            'label' => $label,
        ];
    }

    public function searchDiagnostics($search): array
    {
        $term = trim((string) $search);
        if ($term === '') {
            return [];
        }

        $normalized = function_exists('mb_strtolower') ? mb_strtolower($term) : strtolower($term);
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $normalized);
        $like = '%' . $escaped . '%';

        $sql = "SELECT id, " . $this->codeColumn() . ", english, french
                FROM diags
                WHERE LOWER(english) LIKE :en ESCAPE '\\\\'
                   OR LOWER(french) LIKE :fr ESCAPE '\\\\'
                ORDER BY english ASC
                LIMIT 15";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':en' => $like,
            ':fr' => $like,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getDiagnosticById($id): ?array
    {
        $id = (int) $id;
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->conn->prepare(
            "SELECT id, " . $this->codeColumn() . ", english, french
             FROM diags
             WHERE id = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * @return array{ok:bool,message?:string,already_exists?:bool,diag_id?:int,diag_client_id?:int,has_diagnostic?:bool}
     */
    public function recordReferralDiagnostic(
        $client_id,
        $date,
        $diag_id,
        $user_id,
        $service = 0
    ): array {
        $client_id = (int) $client_id;
        $diag_id = (int) $diag_id;
        $user_id = (int) $user_id;
        $service = (int) $service;
        $date = trim((string) $date);

        if ($client_id <= 0) {
            return ['ok' => false, 'message' => 'Client ID is required.'];
        }

        if (!$this->isValidVisitDate($date)) {
            return ['ok' => false, 'message' => 'A valid consultation date is required.'];
        }

        if ($diag_id <= 0) {
            return ['ok' => false, 'message' => 'Please select a diagnostic.'];
        }

        if ($user_id <= 0) {
            return ['ok' => false, 'message' => 'You must be logged in to record a diagnostic.'];
        }

        $plainteCheck = $this->conn->prepare(
            "SELECT vital_sign_id
             FROM vital_sign
             WHERE patient_id = :client_id
               AND vital_id = 9
               AND date = :date
             LIMIT 1"
        );
        $plainteCheck->execute([
            ':client_id' => $client_id,
            ':date' => $date,
        ]);
        if (!$plainteCheck->fetch(PDO::FETCH_ASSOC)) {
            return ['ok' => false, 'message' => 'Complaint is required before referral.'];
        }

        if ($service < 0) {
            $service = 0;
        }

        $this->conn->beginTransaction();

        try {
            $existing = $this->conn->prepare(
                "SELECT id
                 FROM diag_client
                 WHERE client_id = :client_id
                   AND date = :date
                   AND diag_id = :diag_id
                   AND deleted = 0
                 LIMIT 1
                 FOR UPDATE"
            );
            $existing->execute([
                ':client_id' => $client_id,
                ':date' => $date,
                ':diag_id' => $diag_id,
            ]);

            if ($existing->fetch(PDO::FETCH_ASSOC)) {
                $this->conn->commit();
                return [
                    'ok' => true,
                    'already_exists' => true,
                    'diag_id' => $diag_id,
                    'has_diagnostic' => true,
                ];
            }

            $diag = $this->getDiagnosticById($diag_id);
            if (!$diag) {
                $this->conn->rollBack();
                return ['ok' => false, 'message' => 'The selected diagnostic was not found.'];
            }

            $time = date('Y-m-d H:i:s');
            $ref = 'none';
            $diagIdSec = 0;
            $rhieStatus = 0;
            $deleted = 0;
            $user = (string) $user_id;

            $sql = "INSERT INTO diag_client
                        (client_id, diag_id, diag_id_sec, date, ref, reference_reason, user, service, rhie_status, time, deleted)
                    VALUES
                        (:client_id, :diag_id, :diag_id_sec, :date, :ref, :reference_reason, :user, :service, :rhie_status, :time, :deleted)";
            $stmt = $this->conn->prepare($sql);
            $ok = $stmt->execute([
                ':client_id' => $client_id,
                ':diag_id' => $diag_id,
                ':diag_id_sec' => $diagIdSec,
                ':date' => $date,
                ':ref' => $ref,
                ':reference_reason' => null,
                ':user' => $user,
                ':service' => $service,
                ':rhie_status' => $rhieStatus,
                ':time' => $time,
                ':deleted' => $deleted,
            ]);

            if (!$ok) {
                $this->conn->rollBack();
                return ['ok' => false, 'message' => 'Failed to save the diagnostic. Please try again.'];
            }

            $diagClientId = (int) $this->conn->lastInsertId();

            if (!$this->hasActiveDiagnostic($client_id, $date)) {
                $this->conn->rollBack();
                return ['ok' => false, 'message' => 'Failed to save the diagnostic. Please try again.'];
            }

            $this->conn->commit();

            return [
                'ok' => true,
                'already_exists' => false,
                'diag_id' => $diag_id,
                'diag_client_id' => $diagClientId,
                'has_diagnostic' => true,
            ];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log('recordReferralDiagnostic: ' . $e->getMessage());
            return ['ok' => false, 'message' => 'Failed to save the diagnostic. Please try again.'];
        }
    }
}
