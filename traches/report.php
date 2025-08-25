<?php
require_once('../tcpdf/tcpdf.php');
require_once '../app/models/fiches/SingleFiche.php';

// Create Report Object and Fetch Data
$report = new Report();
$data = $report->getPatientReport();

// Create new PDF document
$pdf = new TCPDF();
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Your Name');
$pdf->SetTitle('Patient Report');
$pdf->SetSubject('Generated Report');
$pdf->SetKeywords('TCPDF, PDF, Report');

// Set margins
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(TRUE, 10);

// Add a page
$pdf->AddPage();

// Set Title
$pdf->SetFont('Helvetica', 'B', 14);
$pdf->Cell(190, 10, 'Patient Report', 1, 1, 'C');

// Table Header
$pdf->SetFont('Helvetica', 'B', 10);
$pdf->Cell(30, 10, 'ID', 1);
$pdf->Cell(50, 10, 'Name', 1);
$pdf->Cell(50, 10, 'Document Number', 1);
$pdf->Cell(50, 10, 'UPID', 1);
$pdf->Ln(); // Move to next line

// Table Data (Only 6 Rows)
$pdf->SetFont('Helvetica', '', 10);
$counter = 0;
foreach ($data as $row) {
    if ($counter == 6) break; // Limit to 6 rows

    $pdf->Cell(30, 10, $row['id'], 1);
    $pdf->Cell(50, 10, $row['name'], 1);
    $pdf->Cell(50, 10, $row['document_number'], 1);
    $pdf->Cell(50, 10, $row['upid'], 1);
    $pdf->Ln();
    $counter++;
}

// Output PDF
$pdf->Output('patient_report.pdf', 'D');
?>
