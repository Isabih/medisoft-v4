<?php
include __DIR__ . '/../link.php';

$types = [
    'consultation' => 'Consultation',
    'observationpaint' => 'Plaint',
    'diagnostic' => 'Diagnostics',
    'encountermed' => 'Encounter Med',
    'medication' => 'Med',
    'encountervital' => 'Encounter Vital',
    'observationvital' => 'Vital',
    'encounterlabo' => 'Encounter Lab',
    'observationlabo' => 'Lab Test'
];

$data = [];

foreach ($types as $key => $label) {
    $total = tot($link, $key);
    $uploaded = uploaded($link, $key);
    $processing = processing($link, $key);
    $notUploaded = notuploaded($link, $key);
    $percentage = number_format(($total / array_sum(array_map(fn($t) => tot($link, $t), array_keys($types)))) * 100, 2);

    $data[] = [
        'label' => $label,
        'total' => $total,
        'uploaded' => $uploaded,
        'processing' => $processing,
        'notUploaded' => $notUploaded,
        'percentage' => $percentage
    ];
}

echo json_encode($data);

function tot($link, $ty)
{
    $query = "SELECT COUNT(*) as count FROM encounter_patients WHERE type ='$ty'";
    $result = mysqli_query($link, $query);
    $row = mysqli_fetch_assoc($result);
    return $row['count'] ?? 0;
}
function uploaded($link, $ty)
{
    $query = "SELECT COUNT(*) as count FROM encounter_patients WHERE type ='$ty' AND rhie_status = 1";
    $result = mysqli_query($link, $query);
    $row = mysqli_fetch_assoc($result);
    return $row['count'] ?? 0;
}
function notuploaded($link, $ty)
{
    $query = "SELECT COUNT(*) as count FROM encounter_patients WHERE type ='$ty' AND rhie_status = 2";
    $result = mysqli_query($link, $query);
    $row = mysqli_fetch_assoc($result);
    return $row['count'] ?? 0;
}
function processing($link, $ty)
{
    $query = "SELECT COUNT(*) as count FROM encounter_patients WHERE type ='$ty' AND rhie_status = 3";
    $result = mysqli_query($link, $query);
    $row = mysqli_fetch_assoc($result);
    return $row['count'] ?? 0;
}
