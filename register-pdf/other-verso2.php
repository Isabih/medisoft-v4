<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
?>
<?php
error_reporting(1 | 0);
//============================================================+
// File name   : example_048.php
// Begin       : 2009-03-20
// Last Update : 2013-05-14
//
// Description : Example 048 for TCPDF class
//               HTML tables and table headers
//
// Author: Nicola Asuni
//
// (c) Copyright:
//               Nicola Asuni
//               Tecnick.com LTD
//               www.tecnick.com
//               info@tecnick.com
//============================================================+

/**
 * Creates an example PDF TEST document using TCPDF
 * @package com.tecnick.tcpdf
 * @abstract TCPDF - Example: HTML tables and table headers
 * @author Nicola Asuni
 * @since 2009-03-20 
 */

// Include the main TCPDF library (search for installation path).
require_once('config/tcpdf_config_opd.php');
require_once('tcpdf.php');

// create new PDF document
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Nkubito');
$pdf->SetTitle($hie_username);
$pdf->SetSubject('Register');
$pdf->SetKeywords('TCPDF, PDF, example, test, guide');

// set default header data
$pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, PDF_HEADER_TITLE, PDF_HEADER_STRING);

// set header and footer fonts
$pdf->setHeaderFont(array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
$pdf->setFooterFont(array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

// set default monospaced font
$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

// set margins
$pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

// set auto page breaks
$pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

// set image scale factor
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

// set some language-dependent strings (optional)
if (@file_exists(dirname(__FILE__) . '/lang/eng.php')) {
    require_once(dirname(__FILE__) . '/lang/eng.php');
    $pdf->setLanguageArray($l);
}

// ---------------------------------------------------------

// set font
$pdf->SetFont('helvetica', '', 13);

// add a page
$pdf->AddPage();


$pdf->SetFont('helvetica', '', 6);


// -----------------------------------------------------------------------------

function LoadVerso($page)
{
    $mon = $_POST['periode'];
    $output = '';
    $clt = json_decode(file_get_contents('../../database/opd/v_opd_clients.json'));
    $me = json_decode(file_get_contents('../../database/opd/v_opd_med.json'));
    $dia = json_decode(file_get_contents('../../database/opd/v_opd_diag.json'));
    $eva = json_decode(file_get_contents('../../database/opd/v_opd.json'));
    $la = json_decode(file_get_contents('../../database/opd/v_opd_labo.json'));
    $poso = json_decode(file_get_contents('../../database/opd/v_posologie.json'));
    $c = 0;
    $cc = 0;
    foreach ($clt as $opd) {
        // $i++;                    
        // if($opd->period == $mon){
        $c++;

        if ($c == 9) {
            $output .= '       <br>
                <tr bgcolor="#E5E5E5">
                    <td style="text-align:center;">Dépistage TB<br> TB Screening<br> Y = Presumptive TB<br> N = not presumptive </td>        
                    <td style="text-align:center;">Dépistage VIH /HIV Screening <br>  p=positif<br>  N=Négatif<br>  PF=pas fait</td>        
                    <td style="text-align:center;">Dépistage<br> IST/IST SCREENING (PRESISE IST)<br>  P=POSITIF<br>  N=Negatif<br>  PF=pas fait<br>  PA=pas applicable </td>
                    <td style="text-align:center;">Dépistage Nutrition nutrition screening<br>  p=positif<br>  N=Négatif<br>  PF=pas fait<br>  PA=Applicable</td>        
                    <td style="text-align:center;">Depistage NCDs/Screening NCDs<br>  p=positif<br>(préciser NCD)<br>  N=Négatif<br>  PF=pas fait<br>  PA=Applicable</td>        
                    <td style="width:60px;text-align:center;">History of fever within 48hours <br>O= Oui <br> N= Non </td>
                    <td style="width:33px;text-align:center;">T<sup>O</sup> <br> Temperature </td>
                    <td style="text-align:center;width:120px;">Examen complémentaires/laboratoire </td>
                    <td style="text-align:center;">Resultat d\'Examens/ Examination results  </td>
                    <td style="text-align:center;">Resultat Ex <br> Parasitologique <br> (TDR ou GE) <br>  P=Positif <br>  N=Negatif  <br>  NA=Non Applicable </td>
                    <td style="text-align:center;">Etat Gravidique pregnancy status <br>  1.Enceinte <br>  2.Non Enceinte  <br>  3.Non applicable </td>
                    <td style="width:80px;text-align:center;">Principale / Main    </td>
                    <td style="width:60px;text-align:center;">ICD-11   (CODE) </td>
                    <td style="width:80px;text-align:center;">Secondaires /secondary </td>
                    <td style="width:60px;text-align:center;">ICD-11 </td>
                    <td style="width:180px;text-align:center;">Traitment/Measure prises <br> Traitment /Action taken </td>
                    <td style="width:50px;text-align:center;" class="verticalTableHeader">Résultats <br> outcome <br> [A,H,R,C,D] </td>
                    <td style="width:80px;text-align:center;" class="verticalTableHeader">Type d\'Assurence <br> maladies (Preciser) <br> Type of health <br> insurance SI/IF <br> Mutuelle Numero en <br> bas /Number below </td>
                </tr>';
            $output .= ' <tr bgcolor="#FFF"> <td style="text-align:center;"><br><br><br><br><br>';

            foreach ($eva as $eval) {
                if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {

                    if ($eval->indicator_id == "26") {
                        $output .= 'Y';
                    } elseif ($eval->indicator_id == "27") {
                        $output .= 'N';
                    }
                }
            }
            $output .= '
                    </td> <td style="text-align:center;"><br><br><br><br><br>';

            foreach ($eva as $eval) {
                if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->opd_id == $opd->client_id) {

                    if ($eval->indicator_id == "28") {
                        $output .= 'P';
                    } elseif ($eval->indicator_id == "29") {
                        $output .= 'N';
                    } elseif ($eval->indicator_id == "30") {
                        $output .= 'PF';
                    }
                }
            }
            $output .= '<br><br> </td> <td style="text-align:center;"><br><br><br><br><br>';

            foreach ($eva as $eval) {
                if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {

                    if ($eval->indicator_id == "13") {
                        $output .= 'P';
                    } elseif ($eval->indicator_id == "14") {
                        $output .= 'N';
                    } elseif ($eval->indicator_id == "15") {
                        $output .= 'PF';
                    } elseif ($eval->indicator_id == "16") {
                        $output .= 'PA';
                    }
                }
            }
            $output .= '<br><br> </td> <td style="text-align:center;"><br><br><br><br><br>';

            foreach ($eva as $eval) {
                if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {

                    if ($eval->indicator_id == "17") {
                        $output .= 'P';
                    } elseif ($eval->indicator_id == "18") {
                        $output .= 'N';
                    } elseif ($eval->indicator_id == "19") {
                        $output .= 'PF';
                    } elseif ($eval->indicator_id == "20") {
                        $output .= 'PA';
                    }
                }
            }
            $output .= '<br><br> </td> <td style="text-align:center;"><br><br><br><br><br>';

            foreach ($eva as $eval) {
                if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {

                    if ($eval->indicator_id == "31") {
                        $output .= 'P';
                    } elseif ($eval->indicator_id == "32") {
                        $output .= 'N';
                    } elseif ($eval->indicator_id == "33") {
                        $output .= 'PF';
                    } elseif ($eval->indicator_id == "34") {
                        $output .= 'PA';
                    }
                }
            }
            $output .= '<br><br> </td> <td style="text-align:center;"><br><br><br><br><br>';

            foreach ($eva as $eval) {
                if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {

                    if ($eval->indicator_id == "35") {
                        $output .= 'O';
                    } elseif ($eval->indicator_id == "36") {
                        $output .= 'N';
                    }
                }
            }
            $output .= '<br><br> </td> <td style="text-align:center;"><br><br><br><br><br>';

            foreach ($eva as $eval) {
                if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {

                    if ($eval->indicator_id == 37) {
                        $output .= $eval->value;
                    }
                }
            }
            $output .= '</td> <td><br><br>';
            $t = 0;
            $t = 0;
            foreach ($la as $lab) {
                if ($lab->date == $opd->date && $lab->client_id == $opd->client_id) {
                    $t++;
                    if (strtoupper($lab->lab_item) == 'GR/RBC' || strtoupper($lab->lab_item) == 'GB/WBC' || strtoupper($lab->lab_item) == 'PLAQUETTES' || strtoupper($lab->lab_item) == 'MCV' || strtoupper($lab->lab_item) == 'MCH' || strtoupper($lab->lab_item) == 'MCHC' || strtoupper($lab->lab_item) == 'LYM' || strtoupper($lab->lab_item) == 'MXD' || strtoupper($lab->lab_item) == 'NEUT' || strtoupper($lab->lab_item) == 'HEPATITEB' || strtoupper($lab->lab_item) == 'HEPATITE C') {
                        $output .= '&nbsp;' . $t . '- ' . strtoupper($lab->lab_item);
                    } else {
                        $output .= '<span  style=" border-bottom:1px solid #999;">&nbsp;' . $t . '- ' . strtoupper($lab->lab_item) . '<br></span>';
                    }
                }
            }
            $output .= '</td> <td><br><br>';
            $t = 0;
            foreach ($la as $lab) {
                if ($lab->date == $opd->date && $lab->client_id == $opd->client_id) {
                    $t++;
                    if ($lab->result == 1) {
                        $result = 'Positive';
                        $output .= '<span  style=" border-bottom:1px solid #999;">&nbsp;' . $t . '- ' . '<b style="color:red;">' . $result . '</b>&nbsp;<br></span>';
                    } elseif ($lab->result == 3) {
                        $result = 'Negative';
                        $output .= '<span  style=" border-bottom:1px solid #999;">&nbsp;' . $t . '- ' . '<b style="color:green;">' . $result . '</b>&nbsp;<br></span>';
                    } else {
                        if (strtoupper($lab->lab_item) == 'GR/RBC' || strtoupper($lab->lab_item) == 'GB/WBC' || strtoupper($lab->lab_item) == 'PLAQUETTES' || strtoupper($lab->lab_item) == 'MCV' || strtoupper($lab->lab_item) == 'MCH' || strtoupper($lab->lab_item) == 'MCHC' || strtoupper($lab->lab_item) == 'LYM' || strtoupper($lab->lab_item) == 'MXD' || strtoupper($lab->lab_item) == 'NEUT' || strtoupper($lab->lab_item) == 'HEPATITEB' || strtoupper($lab->lab_item) == 'HEPATITE C') {
                            $output .= '&nbsp;<b style="color:#09F;">' . $t . '- ';
                            $output .= $lab->comment . '</b>&nbsp;';
                        } else {
                            $output .= '<span  style=" border-bottom:1px solid #999;">&nbsp;' . $t . '- ';
                            if ($lab->lab_item == "GS Rhesus") {
                                $result1 = $lab->result;
                                $output .= '<b style="color:salmon;">';
                            } else {
                                $result1 = '';
                                $output .= '<b style="color:#09F;">';
                            }
                            $output .= $lab->comment . '</b>&nbsp;<br></span>';
                        }
                    }
                }
            }
            $output .= '</td> <td><br><br>';

            foreach ($eva as $eval) {
                if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {

                    if ($eval->indicator_id == "38") {
                        $output .= 'P';
                    } elseif ($eval->indicator_id == "39") {
                        $output .= 'N';
                    } elseif ($eval->indicator_id == "40") {
                        $output .= 'NA';
                    }
                }
            }
            $output .= '</td> <td style="text-align:center;"><br><br>';

            foreach ($eva as $eval) {
                if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {

                    if ($eval->indicator_id == "10") {
                        $output .= '1';
                    } elseif ($eval->indicator_id == "11") {
                        $output .= '2';
                    } elseif ($eval->indicator_id == "12") {
                        $output .= '3';
                    }
                }
            }
            $output .= '</td> <td height="103"><br><br>';
            // $t=0;
            // foreach($client->items->diagnostic as $diag){
            //     $t++;
            //     if(strlen($client>comment)>150){
            //         $output .= $t.'<font size="4">- '.strtoupper($client>comment).'<br></font>'; 
            //     }else{
            //         $output .= $t.'- '.strtoupper($client>comment).'<br>'; 
            //     }
            // }
            $t = 0;
            foreach ($dia as $diag) {

                if ($diag->main_diag_id != 0 && $diag->date == $opd->date && $diag->client_id == $opd->client_id) {
                    $t++;
                    $output .= '<span  style=" border-bottom:1px solid #999;">&nbsp;' . $t . '- ' . $diag->diagnostic . '<br></span>';
                }
            }
            $output .= '</td> <td>&nbsp;</td> <td height="103"><br><br>';
            $t = 0;
            foreach ($dia as $diag) {
                if ($diag->main_diag_id == 0 && $diag->date == $opd->date && $diag->client_id == $opd->client_id) {
                    $t++;
                    $output .= '<span  style=" border-bottom:1px solid #999;">&nbsp;' . $t . '- ' . $diag->diagnostic . '<br></span>';
                }
            }
            $output .= '</td> <td>&nbsp;</td> <td height="103"><br><br><br>';
            $t = 0;
            foreach ($me as $med) {
                if ($med->date == $opd->date && $med->client_id == $opd->client_id) {
                    $t++;
                    $output .= '<span  style=" border-bottom:1px solid #999;">&nbsp;' . $t . '- ' . strtoupper($med->med_item) . ' (<b style="color:red;">';
                    foreach ($poso as $pos) {
                        if ($pos->date == $opd->date && $pos->client_id == $opd->client_id) {
                            $output .= $pos->posologie;
                        }
                    }

                    $output .= '</b>)<br></span>';
                }
            }
            $output .= '</td> <td style="text-align:center;"><br><br>';

            foreach ($eva as $eval) {
                if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {

                    if ($eval->indicator_id == "21") {
                        $output .= 'A';
                    } elseif ($eval->indicator_id == "22") {
                        $output .= 'H';
                    } elseif ($eval->indicator_id == "23") {
                        $output .= 'R';
                    } elseif ($eval->indicator_id == "24") {
                        $output .= 'C';
                    } elseif ($eval->indicator_id == "25") {
                        $output .= 'D';
                    }
                }
            }
            $output .= '</td> <td><br><br>';
            $output .= $opd->insurance;
            $output .= '<br><br>';
            $output .= $opd->insurance_code;
            $output .= '<br><br><b style="color:red;">&nbsp;&nbsp;&nbsp;&nbsp;' . $opd->client_id . '</b>';

            $output .= '<br></td>';
            $output .= '</tr>';

            $c = 1;
        } else {
            $output .= ' <tr bgcolor="#FFF"> <td style="text-align:center;"><br><br><br><br><br>';

            foreach ($eva as $eval) {
                if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {

                    if ($eval->indicator_id == "26") {
                        $output .= 'Y';
                    } elseif ($eval->indicator_id == "27") {
                        $output .= 'N';
                    }
                }
            }
            $output .= '
                    </td> <td style="text-align:center;"><br><br><br><br><br>';

            foreach ($eva as $eval) {
                if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->opd_id == $opd->client_id) {

                    if ($eval->indicator_id == "28") {
                        $output .= 'P';
                    } elseif ($eval->indicator_id == "29") {
                        $output .= 'N';
                    } elseif ($eval->indicator_id == "30") {
                        $output .= 'PF';
                    }
                }
            }
            $output .= '<br><br> </td> <td style="text-align:center;"><br><br><br><br><br>';

            foreach ($eva as $eval) {
                if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {

                    if ($eval->indicator_id == "13") {
                        $output .= 'P';
                    } elseif ($eval->indicator_id == "14") {
                        $output .= 'N';
                    } elseif ($eval->indicator_id == "15") {
                        $output .= 'PF';
                    } elseif ($eval->indicator_id == "16") {
                        $output .= 'PA';
                    }
                }
            }
            $output .= '<br><br> </td> <td style="text-align:center;"><br><br><br><br><br>';

            foreach ($eva as $eval) {
                if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {

                    if ($eval->indicator_id == "17") {
                        $output .= 'P';
                    } elseif ($eval->indicator_id == "18") {
                        $output .= 'N';
                    } elseif ($eval->indicator_id == "19") {
                        $output .= 'PF';
                    } elseif ($eval->indicator_id == "20") {
                        $output .= 'PA';
                    }
                }
            }
            $output .= '<br><br> </td> <td style="text-align:center;"><br><br><br><br><br>';

            foreach ($eva as $eval) {
                if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {

                    if ($eval->indicator_id == "31") {
                        $output .= 'P';
                    } elseif ($eval->indicator_id == "32") {
                        $output .= 'N';
                    } elseif ($eval->indicator_id == "33") {
                        $output .= 'PF';
                    } elseif ($eval->indicator_id == "34") {
                        $output .= 'PA';
                    }
                }
            }
            $output .= '<br><br> </td> <td style="text-align:center;"><br><br><br><br><br>';

            foreach ($eva as $eval) {
                if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {

                    if ($eval->indicator_id == "35") {
                        $output .= 'O';
                    } elseif ($eval->indicator_id == "36") {
                        $output .= 'N';
                    }
                }
            }
            $output .= '<br><br> </td> <td style="text-align:center;"><br><br><br><br><br>';

            foreach ($eva as $eval) {
                if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {

                    if ($eval->indicator_id == 37) {
                        $output .= $eval->value;
                    }
                }
            }
            $output .= '</td> <td><br><br>';
            $t = 0;
            $t = 0;
            foreach ($la as $lab) {
                if ($lab->date == $opd->date && $lab->client_id == $opd->client_id) {
                    $t++;
                    if (strtoupper($lab->lab_item) == 'GR/RBC' || strtoupper($lab->lab_item) == 'GB/WBC' || strtoupper($lab->lab_item) == 'PLAQUETTES' || strtoupper($lab->lab_item) == 'MCV' || strtoupper($lab->lab_item) == 'MCH' || strtoupper($lab->lab_item) == 'MCHC' || strtoupper($lab->lab_item) == 'LYM' || strtoupper($lab->lab_item) == 'MXD' || strtoupper($lab->lab_item) == 'NEUT' || strtoupper($lab->lab_item) == 'HEPATITEB' || strtoupper($lab->lab_item) == 'HEPATITE C') {
                        $output .= '&nbsp;' . $t . '- ' . strtoupper($lab->lab_item);
                    } else {
                        $output .= '<span  style=" border-bottom:1px solid #999;">&nbsp;' . $t . '- ' . strtoupper($lab->lab_item) . '<br></span>';
                    }
                }
            }
            $output .= '</td> <td><br><br>';
            $t = 0;
            foreach ($la as $lab) {
                if ($lab->date == $opd->date && $lab->client_id == $opd->client_id) {
                    $t++;
                    if ($lab->result == 1) {
                        $result = 'Positive';
                        $output .= '<span  style=" border-bottom:1px solid #999;">&nbsp;' . $t . '- ' . '<b style="color:red;">' . $result . '</b>&nbsp;<br></span>';
                    } elseif ($lab->result == 3) {
                        $result = 'Negative';
                        $output .= '<span  style=" border-bottom:1px solid #999;">&nbsp;' . $t . '- ' . '<b style="color:green;">' . $result . '</b>&nbsp;<br></span>';
                    } else {
                        if (strtoupper($lab->lab_item) == 'GR/RBC' || strtoupper($lab->lab_item) == 'GB/WBC' || strtoupper($lab->lab_item) == 'PLAQUETTES' || strtoupper($lab->lab_item) == 'MCV' || strtoupper($lab->lab_item) == 'MCH' || strtoupper($lab->lab_item) == 'MCHC' || strtoupper($lab->lab_item) == 'LYM' || strtoupper($lab->lab_item) == 'MXD' || strtoupper($lab->lab_item) == 'NEUT' || strtoupper($lab->lab_item) == 'HEPATITEB' || strtoupper($lab->lab_item) == 'HEPATITE C') {
                            $output .= '&nbsp;<b style="color:#09F;">' . $t . '- ';
                            $output .= $lab->comment . '</b>&nbsp;';
                        } else {
                            $output .= '<span  style=" border-bottom:1px solid #999;">&nbsp;' . $t . '- ';
                            if ($lab->lab_item == "GS Rhesus") {
                                $result1 = $lab->result;
                                $output .= '<b style="color:salmon;">';
                            } else {
                                $result1 = '';
                                $output .= '<b style="color:#09F;">';
                            }
                            $output .= $lab->comment . '</b>&nbsp;<br></span>';
                        }
                    }
                }
            }
            $output .= '</td> <td><br><br>';

            foreach ($eva as $eval) {
                if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {

                    if ($eval->indicator_id == "38") {
                        $output .= 'P';
                    } elseif ($eval->indicator_id == "39") {
                        $output .= 'N';
                    } elseif ($eval->indicator_id == "40") {
                        $output .= 'NA';
                    }
                }
            }
            $output .= '</td> <td style="text-align:center;"><br><br>';

            foreach ($eva as $eval) {
                if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {

                    if ($eval->indicator_id == "10") {
                        $output .= '1';
                    } elseif ($eval->indicator_id == "11") {
                        $output .= '2';
                    } elseif ($eval->indicator_id == "12") {
                        $output .= '3';
                    }
                }
            }
            $output .= '</td> <td height="103"><br><br>';
            // $t=0;
            // foreach($client->items->diagnostic as $diag){
            //     $t++;
            //     if(strlen($client>comment)>150){
            //         $output .= $t.'<font size="4">- '.strtoupper($client>comment).'<br></font>'; 
            //     }else{
            //         $output .= $t.'- '.strtoupper($client>comment).'<br>'; 
            //     }
            // }
            $t = 0;
            foreach ($dia as $diag) {

                if ($diag->main_diag_id != 0 && $diag->date == $opd->date && $diag->client_id == $opd->client_id) {
                    $t++;
                    $output .= '<span  style=" border-bottom:1px solid #999;">&nbsp;' . $t . '- ' . $diag->diagnostic . '<br></span>';
                }
            }
            $output .= '</td> <td>&nbsp;</td> <td height="103"><br><br>';
            $t = 0;
            foreach ($dia as $diag) {
                if ($diag->main_diag_id == 0 && $diag->date == $opd->date && $diag->client_id == $opd->client_id) {
                    $t++;
                    $output .= '<span  style=" border-bottom:1px solid #999;">&nbsp;' . $t . '- ' . $diag->diagnostic . '<br></span>';
                }
            }
            $output .= '</td> <td>&nbsp;</td> <td height="103"><br><br><br>';
            $t = 0;
            foreach ($me as $med) {
                if ($med->date == $opd->date && $med->client_id == $opd->client_id) {
                    $t++;
                    $output .= '<span  style=" border-bottom:1px solid #999;">&nbsp;' . $t . '- ' . strtoupper($med->med_item) . ' (<b style="color:red;">';
                    foreach ($poso as $pos) {
                        if ($pos->date == $opd->date && $pos->client_id == $opd->client_id) {
                            $output .= $pos->posologie;
                        }
                    }

                    $output .= '</b>)<br></span>';
                }
            }
            $output .= '</td> <td style="text-align:center;"><br><br>';

            foreach ($eva as $eval) {
                if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {

                    if ($eval->indicator_id == "21") {
                        $output .= 'A';
                    } elseif ($eval->indicator_id == "22") {
                        $output .= 'H';
                    } elseif ($eval->indicator_id == "23") {
                        $output .= 'R';
                    } elseif ($eval->indicator_id == "24") {
                        $output .= 'C';
                    } elseif ($eval->indicator_id == "25") {
                        $output .= 'D';
                    }
                }
            }
            $output .= '</td> <td><br><br>';
            $output .= $opd->insurance;
            $output .= '<br><br>';
            $output .= $opd->insurance_code;
            $output .= '<br><br><b style="color:red;">&nbsp;&nbsp;&nbsp;&nbsp;' . $opd->client_id . '</b>';

            $output .= '<br></td>';
            $output .= '</tr>';
        }
    }
    // }


    return $output;
}

// $connect = mysqli_connect("localhost","root","raymond1","rubungo");
//         $query = "SELECT DISTINCT page FROM evaluations_old ORDER BY page ASC";
//         $result = mysqli_query($connect,$query);
//         while ($row = mysqli_fetch_array($result)) {            
//             $page=$row['page'];
$content = '';
$content .= '
<table border="1">
    <tr bgcolor="#E5E5E5">
        <td style="text-align:center;">Dépistage TB<br> TB Screening<br> Y = Presumptive TB<br> N = not presumptive </td>        
        <td style="text-align:center;">Dépistage VIH /HIV Screening <br>  p=positif<br>  N=Négatif<br>  PF=pas fait</td>        
        <td style="text-align:center;">Dépistage<br> IST/IST SCREENING (PRESISE IST)<br>  P=POSITIF<br>  N=Negatif<br>  PF=pas fait<br>  PA=pas applicable </td>
        <td style="text-align:center;">Dépistage Nutrition nutrition screening<br>  p=positif<br>  N=Négatif<br>  PF=pas fait<br>  PA=Applicable</td>        
        <td style="text-align:center;">Dépistage NCDs/Screening NCDs<br>  p=positif<br>(préciser NCD)<br>  N=Négatif<br>  PF=pas fait<br>  PA=Applicable</td>        
        <td style="width:60px;text-align:center;">History of fever within 48hours <br>O= Oui <br> N= Non </td>
        <td style="width:33px;text-align:center;">T<sup>O</sup> <br> Temperature </td>
        <td style="text-align:center;width:120px;">Examen complémentaires/laboratoire </td>
        <td style="text-align:center;">Resultat d\'Examens/ Examination results  </td>
        <td style="text-align:center;">Resultat Ex <br> Parasitologique <br> (TDR ou GE) <br>  P=Positif <br>  N=Negatif  <br>  NA=Non Applicable </td>
        <td style="text-align:center;">Etat Gravidique pregnancy status <br>  1.Enceinte <br>  2.Non Enceinte  <br>  3.Non applicable </td>
        <td style="width:80px;text-align:center;">Principale / Main    </td>
        <td style="width:60px;text-align:center;">ICD-11   (CODE) </td>
        <td style="width:80px;text-align:center;">Secondaires /secondary </td>
        <td style="width:60px;text-align:center;">ICD-11 </td>
        <td style="width:180px;text-align:center;">Traitment/Measure prises <br> Traitment /Action taken </td>
        <td style="width:50px;text-align:center;" class="verticalTableHeader">Résultats <br> outcome <br> [A,H,R,C,D] </td>
        <td style="width:80px;text-align:center;" class="verticalTableHeader">Type d\'Assurence <br> maladies (Preciser) <br> Type of health <br> insurance SI/IF <br> Mutuelle Numero en <br> bas /Number below </td>
    </tr>';

$content .= LoadVerso($page);
$content .= '</table>';

$pdf->writeHTML($content);
// }


//Close and output PDF document
$pdf->Output('Registre_verso.pdf', 'I');

//============================================================+
// END OF FILE
//============================================================+