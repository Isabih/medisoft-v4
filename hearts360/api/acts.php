<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../link.php';
require_once __DIR__ . '/../includes/ncd_orders_bridge.php';

/* Nursing acts (acts.type = 'soins') and consultations (acts.type = 'consultation')
   from Medisoft `acts`, each priced for THIS patient's insurance with Medisoft's
   own rule (ncd_patient_insurance / ncd_act_billing: insurances.insurance picks the
   ta..te column, as laboratory/search/addLaboratory.php does). (2026-09-28) */
safe_endpoint(function (): void {
    require_method(['GET']);
    $pdo = db();
    $search = trim(query_param('q', ''));
    $patientId = resolve_patient_id(['patient_id' => query_param('patient_id')]);

    $ins = ncd_patient_insurance(0);
    if ($patientId) {
        $st = $pdo->prepare('SELECT medisoft_patient_id FROM ncd_patients WHERE id = :pid LIMIT 1');
        $st->execute([':pid' => $patientId]);
        $ins = ncd_patient_insurance((int) $st->fetchColumn());
    }

    $sql = "SELECT act_id, act, LOWER(TRIM(type)) AS type, ta, tb, tc, td, te, insured
              FROM " . MEDISOFT_DB . ".acts
             WHERE LOWER(TRIM(COALESCE(type, ''))) IN ('soins', 'consultation')";
    $params = [];
    if ($search !== '') {
        $sql .= " AND LOWER(COALESCE(act, '')) LIKE :search";
        $params[':search'] = '%' . strtolower($search) . '%';
    }
    $sql .= " ORDER BY (LOWER(TRIM(type)) = 'consultation') DESC, act ASC";   // consultations first
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $acts = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $bill = ncd_act_billing($row, $ins['id']);
        $acts[] = [
            'act_id' => (int) $row['act_id'],
            'act' => (string) $row['act'],
            'type' => (string) $row['type'],
            'type_label' => $row['type'] === 'consultation' ? 'Consultation' : 'Nursing act',
            'insured' => (int) ($row['insured'] ?? 0),
            'price' => (float) $bill['unit'],
            'tariff_column' => $bill['tariff_column'],
            'insurance_id' => $ins['id'],
            'insurance' => $ins['name'],
        ];
    }
    json_response(['ok' => true, 'insurance' => $ins, 'data' => $acts]);
}, 'acts');
