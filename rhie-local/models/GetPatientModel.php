<?php

require_once __DIR__ . '/../lib/RhieReferralScope.php';
require_once __DIR__ . '/../lib/RhieProcessingBaseline.php';
require_once __DIR__ . '/../lib/RhieSyncPriority.php';
require_once __DIR__ . '/../config/upid_filter.php';

/**
 * Patient Registry read model — referred patients only (INNER JOIN referral).
 */
final class GetPatientModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Client IDs with at least one upload-eligible UPID (referred patients only).
     *
     * @return list<int>
     */
    public function getPendingClientIds(int $limit = 0): array
    {
        $sql = "SELECT DISTINCT up.patient_id
                FROM upid_patients up
                " . RhieReferralScope::joinReferral('up.patient_id') . "
                INNER JOIN patients p ON up.patient_id = p.patient_id
                WHERE up.status IN (0, 1, 3)
                  AND up.upid NOT LIKE 'UP%'
                  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                  AND up.document_number IS NOT NULL
                  AND up.document_number NOT LIKE 'TP-%'
                  AND p.age IS NOT NULL
                  AND p.age REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$'
                  " . RhieProcessingBaseline::andPatientHasBaselineActivity('up.patient_id') . "
                ORDER BY up.patient_id ASC";

        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }

        return array_map('intval', $this->db->query($sql)->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Pending UPIDs ready for upload (referred patients only), optionally capped.
     *
     * @return list<array{upid: string, patient_id: int}>
     */
    public function getPendingUpidsForUpload(int $limit = 0, bool $transferHotOnly = false): array
    {
        $hotFilter = '';
        if ($transferHotOnly) {
            $hot = "'" . RhieSyncPriority::hotSinceDate() . "'";
            $hotFilter = " AND EXISTS (
                SELECT 1 FROM referral rh
                WHERE rh.client_id = up.patient_id
                  AND rh.deleted = 0
                  AND DATE(rh.referral_date) >= {$hot}
            )";
        }

        $sql = "SELECT DISTINCT up.upid, up.patient_id
                FROM upid_patients up
                " . RhieReferralScope::joinReferral('up.patient_id') . "
                INNER JOIN patients p ON up.patient_id = p.patient_id
                INNER JOIN districts_client d ON p.district = d.district_id
                INNER JOIN provinces pr ON d.province_id = pr.province_id
                INNER JOIN sectors_client s ON s.sector_id = p.sector AND s.district_id = d.district_id
                INNER JOIN cells_client ce ON ce.cell_id = p.cellule AND ce.sector_id = s.sector_id
                WHERE up.status IN (0, 1, 3)
                  AND up.upid NOT LIKE 'UP%'
                  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                  AND up.document_number IS NOT NULL
                  AND up.document_number NOT LIKE 'TP-%'
                  AND p.age IS NOT NULL
                  AND p.age REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$'
                  " . RhieProcessingBaseline::andPatientHasBaselineActivity('up.patient_id') . "
                  {$hotFilter}
                " . RhieSyncPriority::sqlOrderByRecentReferral('up.patient_id', 'up.upid ASC');

        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }

        $rows = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static function (array $row): array {
            return [
                'upid'       => (string) $row['upid'],
                'patient_id' => (int) $row['patient_id'],
            ];
        }, $rows);
    }

    /**
     * Read current upid_patients.status for verification.
     */

    public function countPendingTransferPatients(?string $onOrAfterReferralDate = null): int
    {
        $dateFilter = '';
        if ($onOrAfterReferralDate !== null && $onOrAfterReferralDate !== '') {
            $safe = preg_replace('/[^0-9\-]/', '', $onOrAfterReferralDate) ?: '';
            if ($safe !== '') {
                $dateFilter = " AND r.referral_date >= '" . str_replace("'", "''", $safe) . " 00:00:00'";
            }
        }
        $sql = "SELECT COUNT(DISTINCT up.patient_id)
                FROM upid_patients up
                INNER JOIN referral r ON r.client_id = up.patient_id AND r.deleted = 0 {$dateFilter}
                WHERE up.status IN (0, 1, 3)
                  AND up.upid NOT LIKE 'UP%'
                  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'";
        return (int) $this->db->query($sql)->fetchColumn();
    }

    public function getUpidStatus(string $upid): ?int
    {
        $stmt = $this->db->prepare('SELECT status FROM upid_patients WHERE upid = :upid LIMIT 1');
        $stmt->execute([':upid' => $upid]);
        $status = $stmt->fetchColumn();

        return $status === false ? null : (int) $status;
    }

    /**
     * UPIDs for a client that are pending upload (referred patients only).
     *
     * @return list<string>
     */
    public function getPendingUpidsByClient(int $clientId): array
    {
        $sql = "SELECT DISTINCT up.upid
                FROM upid_patients up
                " . RhieReferralScope::joinReferral('up.patient_id') . "
                WHERE up.patient_id = :clientId
                  AND up.status IN (0, 1, 3)
                  AND up.upid NOT LIKE 'UP%'
                  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                  " . RhieProcessingBaseline::andPatientHasBaselineActivity('up.patient_id') . "
                ORDER BY up.upid ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':clientId' => $clientId]);

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Full patient row for payload building.
     *
     * @return array<string, mixed>|null
     */
    public function getPatientRowByUpid(string $upid): ?array
    {
        $upid = rhieSanitizeUpid($upid) ?? '';
        if ($upid === '') {
            return null;
        }

        // 2026-08-26 — La Paix: RHIE Patient.address needs province/sector/cell/village
        // as labeled line[] entries (not a single concatenated string).
        $sql = "SELECT
                    up.upid,
                    up.patient_id,
                    up.client_id,
                    up.document_number AS nida,
                    up.status AS upid_status,
                    p.beneficiary AS full_names,
                    p.family_name,
                    p.given_name,
                    p.sex AS gender,
                    p.marital_status,
                    p.tel AS phone,
                    p.age AS birthdate,
                    pr.province AS state,
                    pr.province AS province,
                    pr.province_id AS state_id,
                    d.district,
                    s.sector,
                    ce.cell,
                    v.village,
                    CONCAT(d.district, ', ', s.sector, ', ', ce.cell) AS line
                FROM upid_patients up
                " . RhieReferralScope::joinReferral('up.patient_id') . "
                INNER JOIN patients p ON up.patient_id = p.patient_id
                INNER JOIN districts_client d ON p.district = d.district_id
                INNER JOIN provinces pr ON d.province_id = pr.province_id
                INNER JOIN sectors_client s ON s.sector_id = p.sector AND s.district_id = d.district_id
                INNER JOIN cells_client ce ON ce.cell_id = p.cellule AND ce.sector_id = s.sector_id
                LEFT JOIN villages v ON v.village_id = p.village AND v.cell_id = ce.cell_id
                WHERE up.upid = :upid
                  AND up.status IN (0, 1, 3)
                  AND up.upid NOT LIKE 'UP%'
                  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                  " . RhieProcessingBaseline::andPatientHasBaselineActivity('up.patient_id') . "
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':upid' => $upid]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Database selection audit for Phase 2 validation reporting.
     *
     * @return array<string, mixed>
     */
    public function getSelectionAudit(): array
    {
        $sourceCount = (int) $this->db->query('SELECT COUNT(*) FROM upid_patients')->fetchColumn();

        $selectedSql = "SELECT COUNT(DISTINCT up.upid)
                        FROM upid_patients up
                        " . RhieReferralScope::joinReferral('up.patient_id') . "
                        INNER JOIN patients p ON up.patient_id = p.patient_id
                        INNER JOIN districts_client d ON p.district = d.district_id
                        INNER JOIN provinces pr ON d.province_id = pr.province_id
                        INNER JOIN sectors_client s ON s.sector_id = p.sector AND s.district_id = d.district_id
                        INNER JOIN cells_client ce ON ce.cell_id = p.cellule AND ce.sector_id = s.sector_id
                        WHERE up.status IN (0, 1, 3)
                          AND up.upid NOT LIKE 'UP%'
                          AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                          AND up.document_number IS NOT NULL
                          AND up.document_number NOT LIKE 'TP-%'
                          AND p.age IS NOT NULL
                          AND p.age REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$'
                          " . RhieProcessingBaseline::andPatientHasBaselineActivity('up.patient_id');

        $selectedCount = (int) $this->db->query($selectedSql)->fetchColumn();

        $exclusions = $this->classifyExclusions();

        return [
            'source_count'   => $sourceCount,
            'selected_count' => $selectedCount,
            'excluded_count' => $sourceCount - $selectedCount,
            'exclusions'     => $exclusions,
        ];
    }

    /**
     * @return list<array{reason: string, category: string, count: int}>
     */
    private function classifyExclusions(): array
    {
        $rules = [
            [
                'reason'   => 'No referral row (non-referred patient)',
                'category' => 'Business Rule',
                'sql'      => "SELECT COUNT(*) FROM upid_patients up
                               LEFT JOIN referral r ON " . RhieReferralScope::onReferral('up.patient_id') . "
                               WHERE r.id IS NULL",
            ],
            [
                'reason'   => 'Temporary UP% placeholder UPID',
                'category' => 'Business Rule',
                'sql'      => "SELECT COUNT(*) FROM upid_patients WHERE upid LIKE 'UP%'",
            ],
            [
                'reason'   => 'Already uploaded (status = 2)',
                'category' => 'Business Rule',
                'sql'      => "SELECT COUNT(*) FROM upid_patients WHERE status = 2",
            ],
            [
                'reason'   => 'Missing or temporary NID (document_number NULL or TP-%)',
                'category' => 'Data Quality',
                'sql'      => "SELECT COUNT(*) FROM upid_patients up
                               " . RhieReferralScope::joinReferral('up.patient_id') . "
                               WHERE up.document_number IS NULL OR up.document_number LIKE 'TP-%'",
            ],
            [
                'reason'   => 'Invalid UPID format (must match ^\\d{6}-\\d{4}-\\d{4})',
                'category' => 'Data Quality',
                'sql'      => "SELECT COUNT(*) FROM upid_patients up
                               " . RhieReferralScope::joinReferral('up.patient_id') . "
                               WHERE up.upid NOT REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'",
            ],
            [
                'reason'   => 'Invalid birth date (patients.age not YYYY-MM-DD)',
                'category' => 'Data Quality',
                'sql'      => "SELECT COUNT(*) FROM upid_patients up
                               " . RhieReferralScope::joinReferral('up.patient_id') . "
                               INNER JOIN patients p ON up.patient_id = p.patient_id
                               WHERE p.age IS NULL OR p.age NOT REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$'",
            ],
            [
                'reason'   => 'Incomplete geographic hierarchy (district/sector/cell join failure)',
                'category' => 'Data Quality',
                'sql'      => "SELECT COUNT(*) FROM upid_patients up
                               " . RhieReferralScope::joinReferral('up.patient_id') . "
                               INNER JOIN patients p ON up.patient_id = p.patient_id
                               LEFT JOIN districts_client d ON p.district = d.district_id
                               LEFT JOIN sectors_client s ON s.sector_id = p.sector AND s.district_id = d.district_id
                               LEFT JOIN cells_client ce ON ce.cell_id = p.cellule AND ce.sector_id = s.sector_id
                               WHERE d.district_id IS NULL OR s.sector_id IS NULL OR ce.cell_id IS NULL",
            ],
        ];

        $results = [];
        foreach ($rules as $rule) {
            $count = (int) $this->db->query($rule['sql'])->fetchColumn();
            if ($count > 0) {
                $results[] = [
                    'reason'   => $rule['reason'],
                    'category' => $rule['category'],
                    'count'    => $count,
                ];
            }
        }

        return $results;
    }

    /**
     * Count upload-eligible pending UPIDs (referred patients only).
     */
    public function countPendingEligible(): int
    {
        $sql = "SELECT COUNT(DISTINCT up.upid)
                FROM upid_patients up
                " . RhieReferralScope::joinReferral('up.patient_id') . "
                INNER JOIN patients p ON up.patient_id = p.patient_id
                INNER JOIN districts_client d ON p.district = d.district_id
                INNER JOIN provinces pr ON d.province_id = pr.province_id
                INNER JOIN sectors_client s ON s.sector_id = p.sector AND s.district_id = d.district_id
                INNER JOIN cells_client ce ON ce.cell_id = p.cellule AND ce.sector_id = s.sector_id
                WHERE up.status IN (0, 1, 3)
                  AND up.upid NOT LIKE 'UP%'
                  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                  AND up.document_number IS NOT NULL
                  AND up.document_number NOT LIKE 'TP-%'
                  AND p.age IS NOT NULL
                  AND p.age REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$'
                  " . RhieProcessingBaseline::andPatientHasBaselineActivity('up.patient_id');

        return (int) $this->db->query($sql)->fetchColumn();
    }

    /**
     * All UPIDs with status=2 for final reconciliation sampling.
     *
     * @return list<string>
     */
    public function getUploadedUpids(int $limit = 0): array
    {
        $sql = "SELECT upid FROM upid_patients WHERE status = 2 ORDER BY upid ASC";
        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }

        return $this->db->query($sql)->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Sample UPIDs for dry-run payload validation.
     *
     * @return list<string>
     */
    public function sampleUpids(int $limit = 5): array
    {
        $sql = "SELECT DISTINCT up.upid
                FROM upid_patients up
                " . RhieReferralScope::joinReferral('up.patient_id') . "
                INNER JOIN patients p ON up.patient_id = p.patient_id
                INNER JOIN districts_client d ON p.district = d.district_id
                INNER JOIN provinces pr ON d.province_id = pr.province_id
                INNER JOIN sectors_client s ON s.sector_id = p.sector AND s.district_id = d.district_id
                INNER JOIN cells_client ce ON ce.cell_id = p.cellule AND ce.sector_id = s.sector_id
                WHERE up.status IN (0, 1, 3)
                  AND up.upid NOT LIKE 'UP%'
                  AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
                  AND up.document_number IS NOT NULL
                  AND up.document_number NOT LIKE 'TP-%'
                  AND p.age IS NOT NULL
                  AND p.age REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$'
                  " . RhieProcessingBaseline::andPatientHasBaselineActivity('up.patient_id') . "
                ORDER BY up.upid ASC
                LIMIT " . (int) $limit;

        return $this->db->query($sql)->fetchAll(PDO::FETCH_COLUMN);
    }
}
