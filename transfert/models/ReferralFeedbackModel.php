<?php

require_once '../../link2.php';

/**
 * Upsert referral feedback (outcome, treatment, counter-referral data).
 */
final class ReferralFeedbackModel
{
    private PDO $conn;

    public function __construct(PDO $conn)
    {
        $this->conn = $conn;
    }

    /**
     * @param array<string, mixed> $data
     * @return array{success: bool, message?: string, feedback_id?: int}
     */
    public function save(array $data): array
    {
        if (!$this->tableExists('referral_feedback')) {
            return [
                'success' => false,
                'message' => 'referral_feedback table missing — run db migration first.',
            ];
        }

        $referralId = (int) ($data['referral_id'] ?? 0);
        if ($referralId <= 0) {
            return ['success' => false, 'message' => 'referral_id is required'];
        }

        $outcome = trim((string) ($data['outcome'] ?? ''));
        if ($outcome === '') {
            return ['success' => false, 'message' => 'outcome is required'];
        }

        $existing = $this->findByReferralId($referralId);
        $fields = [
            'final_diagnosis'         => trim((string) ($data['final_diagnosis'] ?? '')) ?: null,
            'treatment_given'         => trim((string) ($data['treatment_given'] ?? '')) ?: null,
            'outcome'                 => (int) $outcome,
            'recommendation'          => trim((string) ($data['recommendation'] ?? '')) ?: null,
            'admission_date'          => $this->normalizeDateTime($data['admission_date'] ?? null),
            'discharge_date'          => $this->normalizeDateTime($data['discharge_date'] ?? null),
            'recorded_at_facility_id' => ($data['recorded_at_facility_id'] ?? '') !== ''
                ? (int) $data['recorded_at_facility_id']
                : null,
            'recorded_by'             => ($data['recorded_by'] ?? '') !== ''
                ? (int) $data['recorded_by']
                : null,
        ];

        if ($existing !== null) {
            $sql = 'UPDATE referral_feedback SET
                        final_diagnosis = :final_diagnosis,
                        treatment_given = :treatment_given,
                        outcome = :outcome,
                        recommendation = :recommendation,
                        admission_date = :admission_date,
                        discharge_date = :discharge_date,
                        recorded_at_facility_id = :recorded_at_facility_id,
                        recorded_by = :recorded_by
                    WHERE id = :id';
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($fields + [':id' => (int) $existing['id']]);

            return ['success' => true, 'feedback_id' => (int) $existing['id']];
        }

        $sql = 'INSERT INTO referral_feedback (
                    referral_id, final_diagnosis, treatment_given, outcome, recommendation,
                    admission_date, discharge_date, recorded_at_facility_id, recorded_by
                ) VALUES (
                    :referral_id, :final_diagnosis, :treatment_given, :outcome, :recommendation,
                    :admission_date, :discharge_date, :recorded_at_facility_id, :recorded_by
                )';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['referral_id' => $referralId] + $fields);

        return ['success' => true, 'feedback_id' => (int) $this->conn->lastInsertId()];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findByReferralId(int $referralId): ?array
    {
        $stmt = $this->conn->prepare(
            'SELECT id FROM referral_feedback WHERE referral_id = :referral_id AND deleted = 0 LIMIT 1'
        );
        $stmt->execute([':referral_id' => $referralId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    private function normalizeDateTime(mixed $value): ?string
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            return null;
        }
        $ts = strtotime($raw);

        return $ts !== false ? date('Y-m-d H:i:s', $ts) : null;
    }

    private function tableExists(string $table): bool
    {
        $stmt = $this->conn->prepare(
            'SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = ?'
        );
        $stmt->execute([$table]);

        return (int) $stmt->fetchColumn() > 0;
    }
}
