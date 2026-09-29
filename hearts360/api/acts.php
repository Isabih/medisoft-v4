<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../link.php';
require_once __DIR__ . '/../includes/ncd_orders_bridge.php';

safe_endpoint(function (): void {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $pdo = db();
        $insuranceLabel = static function (int $insuranceId): ?string {
            if ($insuranceId === 1) return 'CBHI/MUSA';
            if ($insuranceId === 2) return 'RSSB/RAMA';
            if ($insuranceId === 4) return 'MMI';
            if ($insuranceId === 3) return 'Private';
            if ($insuranceId > 0) return 'Other insurance';
            return null;
        };
        $search = trim(query_param('q', ''));
        $patientId = resolve_patient_id(['patient_id' => query_param('patient_id')]);
        $insuranceId = 0;
        $insuranceName = null;

        if ($patientId) {
            $patientStmt = $pdo->prepare("SELECT medisoft_patient_id FROM ncd_patients WHERE id = :pid LIMIT 1");
            $patientStmt->execute([':pid' => $patientId]);
            $medisoftPatientId = (int) $patientStmt->fetchColumn();

            if ($medisoftPatientId > 0) {
                $insStmt = $pdo->prepare(
                    "SELECT insurance_id
                     FROM " . MEDISOFT_DB . ".patients
                     WHERE patient_id = :client LIMIT 1"
                );
                $insStmt->execute([':client' => $medisoftPatientId]);
                $insRow = $insStmt->fetch(PDO::FETCH_ASSOC) ?: [];
                $insuranceId = (int) ($insRow['insurance_id'] ?? 0);
                $insuranceName = $insuranceLabel($insuranceId);
            }
        }

        /* Nursing acts (type soins) AND consultations (type consultation), both
           from Medisoft `acts` - the same rows the Medisoft consultation module
           (Controllers/Acts.php) and the nursing screens use. (2026-09-25) */
        $sql = "SELECT act_id, act, LOWER(TRIM(type)) AS type, ta, tb, tc, td, te, insured
                FROM " . MEDISOFT_DB . ".acts
                WHERE LOWER(TRIM(COALESCE(type, ''))) IN ('soins', 'consultation')";
        $params = [];
        if ($search !== '') {
            $sql .= " AND LOWER(COALESCE(act, '')) LIKE :search";
            $params[':search'] = '%' . strtolower($search) . '%';
        }
        /* consultations first, then nursing acts, each alphabetical */
        $sql .= " ORDER BY (LOWER(TRIM(type)) = 'consultation') DESC, act ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $acts = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $bill = ncd_act_billing($row, $insuranceId);
            $acts[] = [
                'act_id' => (int) $row['act_id'],
                'act' => (string) $row['act'],
                'type' => (string) $row['type'],
                'type_label' => $row['type'] === 'consultation' ? 'Consultation' : 'Nursing act',
                'insured' => (int) ($row['insured'] ?? 0),
                'price' => (float) $bill['unit'],
                'insurance_id' => $insuranceId,
                'insurance' => $insuranceName,
            ];
        }

        json_response(['ok' => true, 'data' => $acts]);
    }

    require_method(['GET']);
}, 'acts');
