<?php
/**
 * The patient's insurance as Medisoft records it (2026-09-28), for the care-modal
 * header and the Acts tab:
 *   patients.insurance_id -> insurances.insurance (e.g. PRIVE, MUSA, RSSB),
 *   the card number (patients.insurance_code), and the tariff that prices the
 *   patient's nursing acts and consultations.
 * GET ?patient_id=<ncd id>   (?id= still accepted)
 * The old version read ncd_patients.insurance_code, a column that does not exist.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/ncd_orders_bridge.php';

safe_endpoint(function (): void {
    require_method(['GET']);
    $pid = resolve_patient_id(['patient_id' => query_param('patient_id', (string) ($_GET['id'] ?? ''))]);
    if (!$pid) { json_error('patient_id is required', 422); }
    $st = db()->prepare('SELECT medisoft_patient_id FROM ncd_patients WHERE id = :p LIMIT 1');
    $st->execute([':p' => $pid]);
    $mid = (int) $st->fetchColumn();
    $ins = ncd_patient_insurance($mid);
    json_response(['ok' => true, 'success' => true, 'patient_id' => (int) $pid, 'medisoft_patient_id' => $mid ?: null,
                   'insurance' => $ins, 'insurance_code' => $ins['card']]);
}, 'patient-insurance');
