<?php
require_once('../../../tcpdf/tcpdf.php');
require_once __DIR__ . '/../../../config/hie.php'; // Adjust as needed

// Fetch Encounter Data
$encounter_api_url = $hie_url.'/shr/Encounter?searchSet=ANY&value=250221-0513-7058&page=1&size=1000000';
$context = stream_context_create([
  "http" => [
    "header" => "Authorization: Basic " . base64_encode("$hie_username:$hie_password")
  ]
]);
$encounter_response = file_get_contents($encounter_api_url, false, $context);
$encounter_data = json_decode($encounter_response, true);

// Extract Encounter Data
$encounters = [];
if (isset($encounter_data['entry'])) {
  foreach ($encounter_data['entry'] as $entry) {
    if (isset($entry['resource']['id']) && isset($entry['resource']['type'][0]['coding'][0]['display'])) {
      $encounters[] = [
        'id' => $entry['resource']['id'],
        'type' => $entry['resource']['type'][0]['coding'][0]['display']
      ];
    }
  }
}

// Create PDF
$pdf = new TCPDF();
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetTitle('Encounter & Observation Report');
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(TRUE, 10);
$pdf->AddPage();
$pdf->SetFont('Helvetica', 'B', 14);
$pdf->Cell(190, 10, "Encounter & Observation Report", 0, 1, 'C');
$pdf->Ln(5);

// Generate Report
$pdf->SetFont('Helvetica', '', 12);
foreach ($encounters as $encounter) {
  $pdf->SetFont('Helvetica', 'B', 12);
  $pdf->Cell(180, 10, "Encounter Type: " . $encounter['type'], 1, 1, 'C');

  // Fetch Observations for the Encounter
  $observation_api_url = "https://devhie.moh.gov.rw:5000/shr/Observation?searchSet=Encounter&value=" . $encounter['id'] . "&page=1&size=10";
  $observation_response = file_get_contents($observation_api_url, false, $context);
  $observation_data = json_decode($observation_response, true);

  // Extract Observations
  $observations = [];
  if (isset($observation_data['entry'])) {
    foreach ($observation_data['entry'] as $entry) {
      if (
        isset($entry['resource']['code']['coding'][0]['display']) &&
        isset($entry['resource']['effectiveDateTime']) &&
        isset($entry['resource']['valueCodeableConcept']['coding'][0]['display'])
      ) {
        $observations[] = [
          'title' => $entry['resource']['code']['coding'][0]['display'],
          'date' => $entry['resource']['effectiveDateTime'],
          'result' => $entry['resource']['valueCodeableConcept']['coding'][0]['display']
        ];
      }
    }
  }

  // Create Table
  if (!empty($observations)) {
    $pdf->SetFont('Helvetica', 'B', 12);
    $pdf->Cell(60, 10, 'Title', 1, 0, 'C');
    $pdf->Cell(60, 10, 'Date', 1, 0, 'C');
    $pdf->Cell(60, 10, 'Result', 1, 1, 'C');

    $pdf->SetFont('Helvetica', '', 10);
    foreach ($observations as $obs) {
      $maxLines = max(
        ceil(strlen($obs['title']) / 25),
        ceil(strlen($obs['date']) / 25),
        ceil(strlen($obs['result']) / 25)
      );
      $cellHeight = 5 * $maxLines;

      $pdf->MultiCell(60, $cellHeight, wordwrap($obs['title'], 25, "\n", true), 1, 'L', false, 0);
      $pdf->MultiCell(60, $cellHeight, wordwrap($obs['date'], 25, "\n", true), 1, 'L', false, 0);
      $pdf->MultiCell(60, $cellHeight, wordwrap($obs['result'], 25, "\n", true), 1, 'L', false, 1);
    }
  } else {
    $pdf->MultiCell(190, 10, "No observations found for this encounter.", 1, 'C');
  }
  $pdf->Ln(5);
}

// Output PDF
$pdf->Output('Encounter_Observation_Report.pdf', 'I');
