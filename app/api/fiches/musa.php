<?php
require_once('../../../tcpdf/tcpdf.php');

function checkedCell($pdf, $width = 10, $height = 6, $checked = true) {
  $checkmark = $checked ? "✔" : ""; // Use Unicode checkmark (✔) or empty
  $pdf->Cell($width, $height, $checkmark, 1, 0, 'C'); // Add border and center align
}


// Create PDF
$pdf = new TCPDF();
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetTitle('Healthcare Invoice');
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(TRUE, 10);
$pdf->AddPage();

// Set a new font
$pdf->SetFont('dejavusans', 'B', 7);

// Header in the left corner
$pdf->Cell(0, 6, "RWANDA SOCIAL SECURITY BOARD (RSSB)", 0, 1, 'L');
$pdf->Cell(0, 6, "Community Based Health Insurance (CBHI)", 0, 1, 'L');
$pdf->Cell(0, 6, "Tel: 4044", 0, 1, 'L');
$pdf->Ln(5);

// Health Facility Information
$pdf->SetFont('dejavusans', 'B', 12);
$pdf->Cell(190, 8, "HEALTH CARE INVOICE/FACTURE POUR SOINS DE SANTE N", 1, 1, 'C');
$pdf->Ln(5);

$pdf->SetFont('dejavusans', 'B', 10);
$pdf->Cell(190, 6, "I. HEALTH FACILITY INFORMATION/INFORMATION SUR LA FORMATION SANITAIRE", 1, 1, 'L');
$pdf->SetFont('dejavusans', '', 10);
$pdf->Cell(95, 6, "Health Facility: GIHOGWE HC", 1, 0, 'L');
$pdf->Cell(95, 6, "District: GASABO", 1, 1, 'L');
$pdf->Ln(2);

// Patient Information
$pdf->SetFont('dejavusans', 'B', 10);
$pdf->Cell(190, 6, "II. PATIENT INFORMATION", 1, 1, 'L');
$pdf->SetFont('dejavusans', '', 10);
$pdf->Cell(95, 6, "Head of Household: JEAN DE DIEU RUTAGANDA", 1, 0, 'L');
$pdf->Cell(95, 6, "ID Number: 1197780004544064", 1, 1, 'L');
$pdf->Cell(95, 6, "Beneficiary: JEAN DE DIEU RUTAGANDA", 1, 0, 'L');
$pdf->Cell(95, 6, "Sex: Male", 1, 1, 'L');
$pdf->Cell(190, 6, "Ubudehe Category:", 1, 1, 'L');
$pdf->SetFont('dejavusans', '', 10);
$pdf->Cell(47.5, 6, "[ ] 1", 1, 0, 'C');
$pdf->Cell(47.5, 6, "[ ] 2", 1, 0, 'C');
$pdf->Cell(47.5, 6, "[✔] 3", 1, 0, 'C');
$pdf->Cell(47.5, 6, "[ ] 4", 1, 1, 'C');
$pdf->Ln(2);

// Medical Details
$pdf->SetFont('dejavusans', 'B', 10);
$pdf->Cell(190, 6, "III. DETAILS OF MEDICAL CARE RECEIVED", 1, 1, 'L');
$pdf->SetFont('dejavusans', '', 10);
$pdf->Cell(95, 6, "Medical Visit Type: Outpatient", 1, 0, 'L');
$pdf->Cell(95, 6, "Disease Episode: New Case", 1, 1, 'L');
$pdf->Ln(2);

// Diagnosis Table
$pdf->SetFont('dejavusans', 'B', 10);
$pdf->Cell(95, 6, "Description", 1, 0, 'C');
$pdf->Cell(32, 6, "Quantity/Days", 1, 0, 'C');
$pdf->Cell(32, 6, "Unit Cost", 1, 0, 'C');
$pdf->Cell(32, 6, "Total Cost", 1, 1, 'C');
$pdf->SetFont('dejavusans', '', 10);
$pdf->Cell(95, 6, "Consultation", 1, 0, 'L');
$pdf->Cell(32, 6, "-", 1, 0, 'C');
$pdf->Cell(32, 6, "0 Frw", 1, 0, 'C');
$pdf->Cell(32, 6, "0 Frw", 1, 1, 'C');
$pdf->Cell(95, 6, "Laboratory Tests", 1, 0, 'L');
$pdf->Cell(32, 6, "-", 1, 0, 'C');
$pdf->Cell(32, 6, "0 Frw", 1, 0, 'C');
$pdf->Cell(32, 6, "0 Frw", 1, 1, 'C');
$pdf->Cell(95, 6, "Medical Procedures", 1, 0, 'L');
$pdf->Cell(32, 6, "-", 1, 0, 'C');
$pdf->Cell(32, 6, "0 Frw", 1, 0, 'C');
$pdf->Cell(32, 6, "0 Frw", 1, 1, 'C');
$pdf->Ln(2);

// Billing Information
$pdf->SetFont('dejavusans', 'B', 10);
$pdf->Cell(190, 6, "IV. BILLING INFORMATION", 1, 1, 'L');
$pdf->SetFont('dejavusans', '', 10);
$pdf->Cell(95, 6, "Total Amount Billed: 0 Rwf", 1, 0, 'L');
$pdf->Cell(95, 6, "Patient Contribution: 0 Rwf", 1, 1, 'L');
$pdf->Cell(190, 6, "Amount Paid by RSSB-CBHI: 0 Rwf", 1, 1, 'L');
$pdf->Ln(2);

// Signatures
$pdf->SetFont('dejavusans', 'B', 10);
$pdf->Cell(95, 6, "Beneficiary Name & Signature:", 0, 0, 'L');
$pdf->Cell(95, 6, "Approval of CBHI Agent:", 0, 1, 'L');
$pdf->Cell(95, 10, "JEAN DE DIEU RUTAGANDA", 1, 0, 'L');
$pdf->Cell(95, 10, "CBHI Stamp", 1, 1, 'L');
$pdf->Ln(5);


$pdf->Cell(40, 10, "Option 1", 1, 0, 'L');
checkedCell($pdf, 20, 10, true); // Checked ✅
$pdf->Ln(2);

$pdf->Cell(40, 10, "Option 2", 1, 0, 'L');
checkedCell($pdf, 20, 10, false); // Unchecked ❌
$pdf->Ln(2);

// Output PDF
$pdf->Output('Healthcare_Invoice.pdf', 'I');
?>
