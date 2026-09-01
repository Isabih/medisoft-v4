<?php

require_once __DIR__ . '/../lib/RhieTransferCodeMaps.php';

$config = require __DIR__ . '/../config/full_transfer.php';

$referral = [
    'rhie_transfer_type'      => 2,
    'transport_type'          => 1,
    'ambulance_source'        => 3,
    'private_provider_name'   => 'Example Rwanda Ambulance Services',
    'provider_phone'          => '+250788000000',
];

$feedback = [
    'outcome'          => 1,
    'final_diagnosis'  => 'Fracture of femur',
    'treatment_given'  => 'Splint applied',
    'recommendation'   => 'Follow up in 2 weeks',
];

$nested = RhieTransferCodeMaps::buildTransferDetailsNested($referral, $feedback, $config);

$checks = [
    'has_transfer_type' => false,
    'has_transport'     => false,
    'has_feedback'      => false,
    'transport_code'    => null,
    'outcome_code'      => null,
];

foreach ($nested as $item) {
    if (($item['url'] ?? '') === 'transfer-type') {
        $checks['has_transfer_type'] = true;
    }
    if (($item['url'] ?? '') === 'transport') {
        $checks['has_transport'] = true;
        foreach ($item['extension'] ?? [] as $t) {
            if (($t['url'] ?? '') === 'transport-type') {
                $checks['transport_code'] = $t['valueCodeableConcept']['coding'][0]['code'] ?? null;
            }
        }
    }
    if (($item['url'] ?? '') === 'referral-feedback') {
        $checks['has_feedback'] = true;
        foreach ($item['extension'] ?? [] as $f) {
            if (($f['url'] ?? '') === 'outcome') {
                $checks['outcome_code'] = $f['valueCodeableConcept']['coding'][0]['code'] ?? null;
            }
        }
    }
}

$ok = $checks['has_transfer_type']
    && $checks['has_transport']
    && $checks['has_feedback']
    && $checks['transport_code'] === 'AMBULANCE'
    && $checks['outcome_code'] === 'STABILIZED';

echo json_encode(['ok' => $ok, 'checks' => $checks, 'nested_count' => count($nested)], JSON_PRETTY_PRINT) . PHP_EOL;
exit($ok ? 0 : 1);
