<?php
$f = __DIR__ . '/medisoftWorkflows.js';
$src = file_get_contents($f);

// 1) lines still carrying the missing-comma variant: key: 'X' required: true
$src = preg_replace("/key: '([a-zA-Z0-9]+)' required: true/", "key: '$1', required: true", $src);

// 2) damaged openings: "{ <junk>', required: true, label:" -> rebuild with inferred key
$labelMap = [
  'Entry Point' => 'entryPoint', "d'entrée" => 'entryPoint',
  'Client Status' => 'clientStatus', 'Statut du client' => 'clientStatus',
  'Stade OMS' => 'whoStage', 'WHO Stage' => 'whoStage',
  'Enrollment Date' => 'enrollmentDate', "d'enrôlement" => 'enrollmentDate',
  'Regimen' => 'regimen', 'Schéma thérapeutique' => 'regimen',
  'Weight (kg)' => 'weight', 'Poids (kg)' => 'weight',
  'Visit Type' => 'visitType', 'Type de visite' => 'visitType',
  'rendez-vous' => 'nextAppointmentDate', 'Next appointment' => 'nextAppointmentDate', 'Next Appointment' => 'nextAppointmentDate',
  'Final HIV Result' => 'finalHivResult', 'Résultat VIH final' => 'finalHivResult',
  'T1 Result' => 't1Result', 'Résultat T1' => 't1Result',
];

$fixed = 0;
$src = preg_replace_callback(
  "/\{[^,{}]*,\s*required: true,\s*label:\s*'([^']*(?:\\\\'[^']*)*)'/",
  function ($m) use ($labelMap, &$fixed) {
    $key = null;
    foreach ($labelMap as $needle => $k) {
      if (stripos($m[1], $needle) !== false) { $key = $k; break; }
    }
    if (!$key) { fwrite(STDERR, "cannot infer: {$m[1]}\n"); return $m[0]; }
    $fixed++;
    return "{ key: '{$key}', required: true, label: '{$m[1]}'";
  },
  $src
);

file_put_contents($f, $src);
echo "fixed $fixed damaged lines\n";
