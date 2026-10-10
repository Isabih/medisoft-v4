<?php
// app/models/reports/PcmiReportModel.php
declare(strict_types=1);

final class PcmiReportModel
{
    public function __construct(private PDO $db)
    {
    }

    private function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $rows ?: [];
    }

    private function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function getVisitKeys(?string $dateFrom = null, ?string $dateTo = null): array
    {
        $sql = "
            SELECT DISTINCT evaluations.client_id, evaluations.date
            FROM evaluations
            WHERE 1 = 1
        ";

        $params = [];

        if (!empty($dateFrom)) {
            $sql .= " AND evaluations.date >= :date_from";
            $params[':date_from'] = $dateFrom;
        }

        if (!empty($dateTo)) {
            $sql .= " AND evaluations.date <= :date_to";
            $params[':date_to'] = $dateTo;
        }

        $sql .= " ORDER BY evaluations.date ASC, evaluations.client_id ASC";

        return $this->fetchAll($sql, $params);
    }

    public function getPatient(int $clientId): ?array
    {
        $sql = "
            SELECT patient_id, beneficiary, chef, age, sex
            FROM patients
            WHERE patient_id = :client_id
            LIMIT 1
        ";

        return $this->fetchOne($sql, [
            ':client_id' => $clientId,
        ]);
    }

    public function getEvaluationsRaw(int $clientId, string $date): array
    {
        $sql = "
            SELECT id, client_id, pcmid, value, comment, user_id, date
            FROM evaluations
            WHERE client_id = :client_id
              AND date = :visit_date
            ORDER BY pcmid ASC, id ASC
        ";

        return $this->fetchAll($sql, [
            ':client_id' => $clientId,
            ':visit_date' => $date,
        ]);
    }

    public function groupEvaluationsByPcmid(array $rows): array
    {
        $grouped = [];

        foreach ($rows as $row) {
            $pcmid = (int) ($row['pcmid'] ?? 0);

            if (!isset($grouped[$pcmid])) {
                $grouped[$pcmid] = [];
            }

            $grouped[$pcmid][] = $row;
        }

        return $grouped;
    }

    public function getMedicines(int $clientId, string $date): array
    {
        $sql = "
            SELECT 
                orders.order_id,
                orders.item,
                orders.type,
                orders.client_id,
                orders.date,
                products.description,
                posologies.posologie
            FROM orders
            INNER JOIN products 
                ON orders.item = products.prod_id
            LEFT JOIN posologies
                ON posologies.item = products.description
               AND posologies.client_id = orders.client_id
               AND posologies.date = orders.date
            WHERE orders.client_id = :client_id
              AND orders.type = 'med'
              AND orders.date = :visit_date
            ORDER BY orders.order_id ASC
        ";

        return $this->fetchAll($sql, [
            ':client_id' => $clientId,
            ':visit_date' => $date,
        ]);
    }

    public function getLabOrdersForMalaria(int $clientId, string $date): array
    {
        $sql = "
            SELECT acts.act, acts.act_id
            FROM orders
            INNER JOIN acts ON orders.item = acts.act_id
            WHERE orders.client_id = :client_id
              AND orders.type = 'laboratoire'
              AND orders.date = :visit_date
              AND orders.item IN (8, 107, 117)
        ";

        return $this->fetchAll($sql, [
            ':client_id' => $clientId,
            ':visit_date' => $date,
        ]);
    }

    public function getLabResultForExam(int $clientId, string $date, int $examId): ?array
    {
        $sql = "
            SELECT exam_id, client_id, date, pos_neg_result
            FROM lab_results
            WHERE client_id = :client_id
              AND date = :visit_date
              AND exam_id = :exam_id
            LIMIT 1
        ";

        return $this->fetchOne($sql, [
            ':client_id' => $clientId,
            ':visit_date' => $date,
            ':exam_id' => $examId,
        ]);
    }

    public function getMalariaResult(int $clientId, string $date): ?string
    {
        $orders = $this->getLabOrdersForMalaria($clientId, $date);

        foreach ($orders as $order) {
            $examId = (int) ($order['act_id'] ?? 0);

            if ($examId <= 0) {
                continue;
            }

            $lab = $this->getLabResultForExam($clientId, $date, $examId);

            if ($lab && array_key_exists('pos_neg_result', $lab)) {
                return (string) $lab['pos_neg_result'];
            }
        }

        return null;
    }

    public function getProviderUserId(int $clientId, string $date): int
    {
        $sql = "
            SELECT user_id
            FROM evaluations
            WHERE client_id = :client_id
              AND date = :visit_date
            ORDER BY id ASC
            LIMIT 1
        ";

        $row = $this->fetchOne($sql, [
            ':client_id' => $clientId,
            ':visit_date' => $date,
        ]);

        return (int) ($row['user_id'] ?? 0);
    }

    public function getUserById(int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }

        $sql = "
            SELECT id, fullname
            FROM users
            WHERE id = :user_id
            LIMIT 1
        ";

        return $this->fetchOne($sql, [
            ':user_id' => $userId,
        ]);
    }

    public function getSignatureByUserId(int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }

        $sql = "
            SELECT client_id, signature
            FROM signatures
            WHERE client_id = :user_id
            LIMIT 1
        ";

        return $this->fetchOne($sql, [
            ':user_id' => $userId,
        ]);
    }

    public function getProviderData(int $clientId, string $date): array
    {
        $userId = $this->getProviderUserId($clientId, $date);
        $user = $this->getUserById($userId);
        $signatureRow = $this->getSignatureByUserId($userId);

        return [
            'user_id' => $userId,
            'fullname' => $user['fullname'] ?? '',
            'signature_raw' => $signatureRow['signature'] ?? '',
        ];
    }

    public function buildRow(int $clientId, string $date): ?array
    {
        $patient = $this->getPatient($clientId);

        if (!$patient) {
            return null;
        }

        $evaluationsRaw = $this->getEvaluationsRaw($clientId, $date);
        $evaluationsGrouped = $this->groupEvaluationsByPcmid($evaluationsRaw);
        $medicines = $this->getMedicines($clientId, $date);
        $provider = $this->getProviderData($clientId, $date);
        $malariaResult = $this->getMalariaResult($clientId, $date);

        return [
            'meta' => [
                'client_id' => $clientId,
                'date' => $date,
            ],
            'patient' => $patient,
            'provider' => $provider,
            'medicines' => $medicines,
            'malaria_result' => $malariaResult,
            'evaluations_raw' => $evaluationsRaw,
            'evaluations_grouped' => $evaluationsGrouped,
        ];
    }

    public function getAllRows(?string $dateFrom = null, ?string $dateTo = null): array
    {
        $keys = $this->getVisitKeys($dateFrom, $dateTo);
        $rows = [];

        foreach ($keys as $key) {
            $clientId = (int) $key['client_id'];
            $date = (string) $key['date'];

            $row = $this->buildRow($clientId, $date);

            if ($row !== null) {
                $rows[] = $row;
            }
        }

        return $rows;
    }
}