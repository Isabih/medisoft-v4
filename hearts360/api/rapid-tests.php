<?php
require __DIR__ . '/../includes/bootstrap.php';

/**
 * Nurse rapid / point-of-care results (rapid_tests) — distinct from formal lab orders.
 *   GET    ?patient_id=|patient_code=[&encounter_id=]
 *   POST   { patient, [encounter_id], test_name, result_value, result_unit?, result_flag? }
 *   DELETE ?id=
 */
safe_endpoint(function (): void {
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $pid = resolve_patient_id(['patient_id' => query_param('patient_id'), 'patient_code' => query_param('patient_code')]);
        if (!$pid) { json_response(['ok' => true, 'data' => []]); }
        $sql = 'SELECT r.id, r.encounter_id, r.patient_id, r.test_id, t.name AS test_name, r.result_value, r.result_unit, r.result_flag, r.performed_at
                FROM ncd_rapid_tests r LEFT JOIN ncd_lab_test_catalog t ON t.id = r.test_id WHERE r.patient_id = :p';
        $params = ['p' => $pid];
        $enc = query_param('encounter_id');
        if ($enc && is_numeric($enc)) { $sql .= ' AND r.encounter_id = :e'; $params['e'] = (int) $enc; }
        // today=1 → only point-of-care results performed today (DB server CURDATE()).
        if (query_param('today')) { $sql .= ' AND DATE(r.performed_at) = CURDATE()'; }
        $sql .= ' ORDER BY r.performed_at DESC, r.id DESC';
        json_response(['ok' => true, 'data' => run_select($sql, $params)]);
    }

    if ($method === 'POST') {
        $body = request_json();
        $body['patient_id'] = resolve_patient_id($body);
        require_payload_fields($body, ['patient_id', 'test_name', 'result_value']);
        validate_enum($body, 'result_flag', ['normal', 'high', 'low', 'critical', 'abnormal', 'unknown']);

        $id = with_transaction(function (PDO $pdo) use ($body) {
            $eid = (!empty($body['encounter_id']) && is_numeric($body['encounter_id'])) ? (int) $body['encounter_id'] : null;
            if (!$eid) {
                $open = $pdo->prepare("SELECT id FROM ncd_encounters WHERE patient_id = :p AND voided_at IS NULL ORDER BY (status IN ('draft','open')) DESC, encounter_date DESC, id DESC LIMIT 1");
                $open->execute(['p' => $body['patient_id']]);
                $found = $open->fetchColumn();
                $eid = $found ? (int) $found : null;
                if (!$eid) {
                    $pdo->prepare("INSERT INTO ncd_encounters (patient_id, facility_id, clinician_id, encounter_type, status, encounter_date, created_at, updated_at)
                        VALUES (:p, :f, :c, 'ncd_followup', 'open', NOW(), NOW(), NOW())")
                        ->execute(['p' => $body['patient_id'], 'f' => current_facility_id(), 'c' => current_user_id()]);
                    $eid = (int) $pdo->lastInsertId();
                }
            }
            $look = $pdo->prepare('SELECT id FROM ncd_lab_test_catalog WHERE name = :n LIMIT 1');
            $look->execute(['n' => $body['test_name']]);
            $tid = $look->fetchColumn();
            if (!$tid) {
                // Auto-promote the POC test into the catalog so it always links.
                $slug = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $body['test_name']));
                if ($slug === '') { $slug = 'POC'; }
                $code = 'POC_' . substr($slug, 0, 30) . '_' . substr(md5($body['test_name']), 0, 6);
                $pdo->prepare('INSERT IGNORE INTO ncd_lab_test_catalog (code, name, is_active) VALUES (:c, :n, 1)')->execute(['c' => $code, 'n' => $body['test_name']]);
                $look->execute(['n' => $body['test_name']]);
                $tid = $look->fetchColumn();
            }
            $pdo->prepare('INSERT INTO ncd_rapid_tests (encounter_id, patient_id, test_id, result_value, result_unit, result_flag, performed_by, performed_at, created_at)
                VALUES (:e, :p, :t, :val, :unit, :flag, :by, NOW(), NOW())')
                ->execute(['e' => $eid, 'p' => $body['patient_id'], 't' => $tid ?: null,
                    'val' => $body['result_value'], 'unit' => $body['result_unit'] ?? null, 'flag' => $body['result_flag'] ?? 'unknown', 'by' => current_user_id()]);
            return ['encounter_id' => $eid, 'id' => (int) $pdo->lastInsertId()];
        });
        audit('record_rapid_test', 'rapid_test', $id['id'], (int) $body['patient_id']);
        json_response(['ok' => true] + $id, 201);
    }

    if ($method === 'DELETE') {
        $id = require_query_param('id');
        db()->prepare('DELETE FROM ncd_rapid_tests WHERE id = :id')->execute(['id' => $id]);
        audit('delete_rapid_test', 'rapid_test', (int) $id);
        json_response(['ok' => true]);
    }

    require_method(['GET', 'POST', 'DELETE']);
}, 'rapid-tests');
