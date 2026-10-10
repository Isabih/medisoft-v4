<?php

require_once __DIR__ . '/../lib/RhieTransferCodeMaps.php';

$config = require __DIR__ . '/../config/full_transfer.php';

$referral = [
    'rhie_transfer_type'      => 3,
    'transfer_id'             => 'TRF-2026-000045',
    'qr_code'                 => 'TRF:TRF-2026-000045|PATIENT:3536620887079119400',
    'transport_type'          => 1,
    'ambulance_source'        => 2,
    'provider_facility_name'  => 'Kibagabaga Hospital',
    'provider_facility_fosaid'=> '0041',
    'transport_required'      => 1,
    'vehicle_registration'    => 'RAB 123 C',
    'transport_comments'      => 'Borrowed ambulance',
];

$feedback = [
    'outcome'          => 1,
    'final_diagnosis'  => 'Acute ischemic stroke confirmed.',
    'treatment_given'  => 'Patient received symptomatic treatment and was monitored for six hours.',
    'comments'         => 'Patient is clinically stable.',
    'recommendation'   => 'Continue prescribed medication and physiotherapy.',
    'follow_up_date'   => '2026-09-15',
    'referred_back_facility_name' => 'Nyamata District Hospital',
    'referred_back_fosaid'        => '051',
];

$treatments = [
    ['treatment_type' => 1, 'description' => 'Paracetamol 1 g orally.'],
    ['treatment_type' => 2, 'description' => 'Neurological assessment and physiotherapy'],
];

$parentTransfer = [
    'transfer_id' => 'TRF-2026-000010',
    'encount_id'  => '604f5aa9-2fca-4bc1-ac2e-5d0ced8e6bf7',
];

$nested = RhieTransferCodeMaps::buildTransferDetailsNested(
    $referral,
    $feedback,
    $config,
    $parentTransfer,
    $treatments
);

$checks = [
    'has_transfer_id'        => false,
    'has_transfer_type'      => false,
    'has_qr'                 => false,
    'has_referral_link'      => false,
    'has_feedback'           => false,
    'has_counter_referral'   => false,
    'has_transport'          => false,
    'uses_valueCoding'       => false,
];

foreach ($nested as $item) {
    $url = (string) ($item['url'] ?? '');
    if ($url === 'transfer-id') {
        $checks['has_transfer_id'] = true;
    }
    if ($url === 'transfer-type' && isset($item['valueCoding'])) {
        $checks['has_transfer_type'] = true;
        $checks['uses_valueCoding'] = true;
    }
    if ($url === 'qr-code') {
        $checks['has_qr'] = true;
    }
    if ($url === 'referral') {
        $checks['has_referral_link'] = true;
    }
    if ($url === 'referral-feedback') {
        $checks['has_feedback'] = true;
    }
    if ($url === 'counter-referral') {
        $checks['has_counter_referral'] = true;
    }
    if ($url === 'transport') {
        $checks['has_transport'] = true;
    }
}

$ok = !in_array(false, $checks, true);

echo json_encode(['ok' => $ok, 'checks' => $checks, 'nested_count' => count($nested)], JSON_PRETTY_PRINT) . PHP_EOL;
exit($ok ? 0 : 1);
