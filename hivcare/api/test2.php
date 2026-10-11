<?php
require_once __DIR__ . '/common.php';
$client = [
    'id' => 'HIV-9999',
    'code' => 'CT-9999',
    'nationalId' => '',
    'patientId' => '',
    'fullName' => 'Test',
    'sex' => 'Female',
    'dob' => '1990-01-01',
    'phone' => '',
    'district' => 'Gasabo',
    'facility' => 'Kinyinya HC',
    'address' => '',
    'entryPoint' => 'HTS',
    'diagnosisDate' => hiv_today(),
    'enrollmentDate' => hiv_today(),
    'artStartDate' => hiv_today(),
    'whoStage' => 'WHO Stage I',
    'tbStatus' => 'No signs',
    'pregnancyStatus' => 'N/A',
    'dsdmGroup' => 'New ART / newly initiated',
    'regimenLine' => 'First line',
    'regimen' => 'TDF/3TC/DTG',
    'currentMedications' => ['TDF/3TC/DTG'],
    'adherence' => 'Not assessed',
    'status' => 'active',
    'nextAppointmentDate' => hiv_plus_days(hiv_today(), 30),
    'lastVisitDate' => '',
    'lastRefillDate' => '',
    'lastViralLoad' => '',
    'lastViralLoadDate' => '',
    'nextViralLoadDate' => hiv_plus_days(hiv_today(), 180),
    'exitReason' => '',
    'exitDate' => '',
    'chw' => '',
    'treatmentSupporter' => '',
    'notes' => ''
];
try {
    hiv_save_client($client);
    
    $event = [
        'id' => 'EV-9999',
        'clientId' => 'HIV-9999',
        'type' => 'enrollment',
        'date' => $client['enrollmentDate'],
        'summary' => 'Registered and enrolled in HIV Care and Treatment',
        'details' => [
            'entryPoint' => $client['entryPoint'],
            'regimenLine' => $client['regimenLine'],
            'regimen' => $client['regimen'],
            'dsdmGroup' => $client['dsdmGroup']
        ]
    ];
    
    hiv_save_event($event);
    
    echo "Saved OK\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
