<?php

require_once __DIR__ . '/../../link2.php';

/**
 * Referral feedback + counter-referral data for RHIE transfer-details.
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
     * @param list<array<string, mixed>> $treatments
     * @return array{success: bool, message?: string, feedback_id?: int}
     */
    public function save(array $data, array $treatments = []): array
    {
        if (!$this->tableExists('referral_feedback')) {
            return ['success' => false, 'message' => 'referral_feedback table missing — run db migration first.'];
        }

        $referralId = (int) ($data['referral_id'] ?? 0);
        if ($referralId <= 0) {
            return ['success' => false, 'message' => 'referral_id is required'];
        }

        $outcome = trim((string) ($data['outcome'] ?? ''));
        if ($outcome === '') {
            return ['success' => false, 'message' => 'outcome is required'];
        }

        $summary = trim((string) ($data['treatment_given'] ?? ''));
        if ($summary === '') {
            return ['success' => false, 'message' => 'Overall treatment summary is required'];
        }

        $existing = $this->findByReferralId($referralId);
        $fields = [
            'final_diagnosis'            => trim((string) ($data['final_diagnosis'] ?? '')) ?: null,
            'treatment_given'            => $summary,
            'outcome'                    => (int) $outcome,
            'recommendation'             => trim((string) ($data['recommendation'] ?? '')) ?: null,
            'comments'                   => trim((string) ($data['comments'] ?? '')) ?: null,
            'follow_up_date'             => $this->normalizeDate($data['follow_up_date'] ?? null),
            'referred_back_facility_id'  => ($data['referred_back_facility_id'] ?? '') !== ''
                ? (int) $data['referred_back_facility_id']
                : null,
            'admission_date'             => $this->normalizeDateTime($data['admission_date'] ?? null),
            'discharge_date'             => $this->normalizeDateTime($data['discharge_date'] ?? null),
            'recorded_at_facility_id'    => ($data['recorded_at_facility_id'] ?? '') !== ''
                ? (int) $data['recorded_at_facility_id']
                : null,
            'recorded_by'                => ($data['recorded_by'] ?? '') !== ''
                ? (int) $data['recorded_by']
                : null,
        ];

        try {
            $this->conn->beginTransaction();

            if ($existing !== null) {
                $feedbackId = (int) $existing['id'];
                $sql = 'UPDATE referral_feedback SET
                            final_diagnosis = :final_diagnosis,
                            treatment_given = :treatment_given,
                            outcome = :outcome,
                            recommendation = :recommendation,
                            comments = :comments,
                            follow_up_date = :follow_up_date,
                            referred_back_facility_id = :referred_back_facility_id,
                            admission_date = :admission_date,
                            discharge_date = :discharge_date,
                            recorded_at_facility_id = :recorded_at_facility_id,
                            recorded_by = :recorded_by
                        WHERE id = :id';
                $stmt = $this->conn->prepare($sql);
                $stmt->execute($fields + [':id' => $feedbackId]);
            } else {
                $sql = 'INSERT INTO referral_feedback (
                            referral_id, final_diagnosis, treatment_given, outcome, recommendation,
                            comments, follow_up_date, referred_back_facility_id,
                            admission_date, discharge_date, recorded_at_facility_id, recorded_by
                        ) VALUES (
                            :referral_id, :final_diagnosis, :treatment_given, :outcome, :recommendation,
                            :comments, :follow_up_date, :referred_back_facility_id,
                            :admission_date, :discharge_date, :recorded_at_facility_id, :recorded_by
                        )';
                $stmt = $this->conn->prepare($sql);
                $stmt->execute(['referral_id' => $referralId] + $fields);
                $feedbackId = (int) $this->conn->lastInsertId();
            }

            $this->replaceTreatments($feedbackId, $treatments);
            $this->conn->commit();

            $this->markFullETransferDirtyForReferral($referralId);

            return ['success' => true, 'feedback_id' => $feedbackId];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    private function markFullETransferDirtyForReferral(int $referralId): void
    {
        try {
            $stmt = $this->conn->prepare(
                'SELECT client_id, DATE(referral_date) AS referral_date
                 FROM referral WHERE id = :id AND deleted = 0 LIMIT 1'
            );
            $stmt->execute([':id' => $referralId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row === false) {
                return;
            }

            require_once __DIR__ . '/../../rhie-local/models/FullTransferEncounterUploadModel.php';
            $uploadModel = new FullTransferEncounterUploadModel($this->conn);
            $uploadModel->markDirtyForClientDate(
                (int) $row['client_id'],
                (string) $row['referral_date'],
                'referral_feedback_updated'
            );
        } catch (Throwable $e) {
            // Non-fatal — feedback already saved
        }
    }

    /**
     * @param list<array<string, mixed>> $treatments
     */
    private function replaceTreatments(int $feedbackId, array $treatments): void
    {
        if (!$this->tableExists('referral_feedback_treatment')) {
            return;
        }

        $del = $this->conn->prepare('DELETE FROM referral_feedback_treatment WHERE referral_feedback_id = :id');
        $del->execute([':id' => $feedbackId]);

        $insert = $this->conn->prepare(
            'INSERT INTO referral_feedback_treatment (referral_feedback_id, treatment_type, description, sort_order)
             VALUES (:feedback_id, :treatment_type, :description, :sort_order)'
        );

        $order = 0;
        foreach ($treatments as $line) {
            $type = (int) ($line['treatment_type'] ?? 0);
            $desc = trim((string) ($line['description'] ?? ''));
            if ($type <= 0 || $desc === '') {
                continue;
            }
            $insert->execute([
                ':feedback_id'    => $feedbackId,
                ':treatment_type' => $type,
                ':description'    => $desc,
                ':sort_order'     => $order++,
            ]);
        }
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

    private function normalizeDate(mixed $value): ?string
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            return null;
        }
        $ts = strtotime($raw);

        return $ts !== false ? date('Y-m-d', $ts) : null;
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
