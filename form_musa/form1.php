<?php
require('fpdf184/fpdf.php');

$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetFont('Arial','B',6);
$pdf->Cell(130,3,'RWANDA SOCIAL SECURITY BOARD (RSSB)',0,0);
$pdf->Cell(59,3,'',0,1);

// $pdf->Cell(130,2,'',0,0);
// $pdf->Cell(59,2,'',0,1);

$pdf->Cell(130,3,'Community Based Health Insurance (CBHI)',0,0);
$pdf->Cell(59,3,'',0,1);

$pdf->Cell(130,2,'Tel: 4044	',0,0);
$pdf->Cell(59,2,'',0,1);

$pdf->Cell(59,2,'	',0,0);
$pdf->Cell(62,2,'HEALTH CARE INVOICE/FACTURE POUR SOINS DE SANTE',0,0);
$pdf->Cell(9,2,'No 1',0,0);
$pdf->Cell(13,2,'CODE: 32',0,1);

$pdf->Cell(130,2,'I. HEALTH FACILITY INFORMATION/INFORMATION SUR LA FORMATION SANITAIRE',0,0);
$pdf->Cell(59,2,'',0,1);

$pdf->Output();
?>