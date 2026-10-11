<?php
require __DIR__ . '/../includes/bootstrap.php';

safe_endpoint(function (): void {
    require_method(['GET']);
    $patientId = query_patient_id();

    $patients = run_select('SELECT * FROM ncd_patients WHERE id = :patient_id LIMIT 1', ['patient_id' => $patientId]);
    $encounters = run_select('SELECT * FROM ncd_encounters WHERE patient_id = :patient_id ORDER BY encounter_date DESC LIMIT 20', ['patient_id' => $patientId]);
    $vitals = run_select('SELECT * FROM ncd_vitals WHERE patient_id = :patient_id ORDER BY measured_at DESC LIMIT 20', ['patient_id' => $patientId]);
    $labs = run_select('SELECT lo.*, lt.name AS test_name, lr.result_value, COALESCE(lr.result_unit, lt.unit) AS result_unit, lr.result_flag
        FROM ncd_lab_orders lo
        LEFT JOIN ncd_lab_order_tests lot ON lot.lab_order_id = lo.id
        LEFT JOIN ncd_lab_test_catalog lt ON lt.id = lot.test_id
        LEFT JOIN (
            SELECT r1.*
            FROM ncd_lab_results r1
            JOIN (
                SELECT lab_order_test_id, MAX(id) AS max_id
                FROM ncd_lab_results
                GROUP BY lab_order_test_id
            ) latest ON latest.max_id = r1.id
        ) lr ON lr.lab_order_test_id = lot.id
        WHERE lo.patient_id = :patient_id ORDER BY lo.ordered_at DESC LIMIT 20', ['patient_id' => $patientId]);
    $medications = run_select('SELECT * FROM ncd_prescriptions WHERE patient_id = :patient_id ORDER BY ordered_at DESC LIMIT 20', ['patient_id' => $patientId]);
    $transfers = run_select('SELECT * FROM ncd_transfers WHERE patient_id = :patient_id ORDER BY transfer_date DESC LIMIT 20', ['patient_id' => $patientId]);

    json_response([
        'ok' => true,
        'data' => [
            'patient' => $patients[0] ?? null,
            'encounters' => $encounters,
            'vitals' => $vitals,
            'labs' => $labs,
            'medications' => $medications,
            'transfers' => $transfers,
        ],
    ]);
}, 'hie-records');
