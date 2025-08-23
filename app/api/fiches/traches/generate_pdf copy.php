<?php
require_once('../../../tcpdf/tcpdf.php');

// API Credentials
$username = 'your_username';
$password = 'your_password';
$api_url = 'https://devhie.moh.gov.rw:5000/shr/Encounter?searchSet=ANY&value=250221-0513-7058&page=1&size=1000000';

// Fetch API Data
$context = stream_context_create([
  "http" => [
    "header" => "Authorization: Basic " . base64_encode("$username:$password")
  ]
]);

$response = file_get_contents($api_url, false, $context);
$data = json_decode($response, true);

// Extract Encounter Data
$encounters = [];
if (isset($data['entry'])) {
  foreach ($data['entry'] as $entry) {
    if (isset($entry['resource']['type'][0]['coding'][0]['display'])) {
      $encounters[] = $entry['resource']['type'][0]['coding'][0]['display'];
    }
  }
}

// Create PDF
$pdf = new TCPDF();
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetTitle('Encounter Report');
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(TRUE, 10);

// Generate a page for each encounter
foreach ($encounters as $index => $display) {
  $pdf->AddPage();
  $pdf->SetFont('Helvetica', 'B', 14);
  $pdf->Cell(190, 10, "Encounter Report - Page " . ($index + 1), 0, 1, 'C');

  $pdf->SetFont('Helvetica', '', 12);
  $pdf->Ln(10);
  $pdf->MultiCell(190, 10, "Encounter Type: " . $display, 0, 'L');
}

// Display in Browser
$pdf->Output('Encounter_Report.pdf', 'I'); // 'I' displays in browser, 'D' forces download
