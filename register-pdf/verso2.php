<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
?>
<?php
error_reporting(1|0);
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
require_once('config/tcpdf_config.php');
require_once('tcpdf.php');

// create new PDF document
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Nkubito');
$pdf->SetTitle('Medisoft');
$pdf->SetSubject('Register');
$pdf->SetKeywords('TCPDF, PDF, example, test, guide');

// set default header data
$pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, PDF_HEADER_TITLE, PDF_HEADER_STRING);

// set header and footer fonts
$pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
$pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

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
if (@file_exists(dirname(__FILE__).'/lang/eng.php')) {
    require_once(dirname(__FILE__).'/lang/eng.php');
    $pdf->setLanguageArray($l);
}

// ---------------------------------------------------------

// set font
$pdf->SetFont('helvetica', '', 13);

// add a page
$pdf->AddPage();


$pdf->SetFont('helvetica', '', 6);


// -----------------------------------------------------------------------------
function check($name,$clt_name,$output,$code){
    foreach($name as $eval ){
        if($clt_name->date == $eval->date && $clt_name->client_id == $eval->client_id){
            if($eval->pcmid == $code ){
                $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
            }else{
                $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
            }
        }
    }
}
function LoadVerso($page) {
    $i=0;
    $c=0;
    $mon=$_POST['periode'];
    $output = '';
    $t=0;
    $pcmi_clt = json_decode(file_get_contents('../../database/pcmi/v_pcmi_clients.json'));
    $pcmi_med = json_decode(file_get_contents('../../database/pcmi/v_pcmi_med.json'));
    $pcmi_eval = json_decode(file_get_contents('../../database/pcmi/v_pcmi.json'));
    $pcmi_labo = json_decode(file_get_contents('../../database/pcmi/v_pcmi_labo.json'));
    $poso = json_decode(file_get_contents('../../database/v_posologie.json'));
    $ho = json_decode(file_get_contents('../../database/v_pcmi_hosp.json'));
    $so = json_decode(file_get_contents('../../database/v_pcmi_soins.json'));
    $usr = json_decode(file_get_contents('../../database/users.json'));

    foreach($pcmi_clt as $pcmi){
        if($pcmi->period == $mon){
            $c++; 
            $i++; 
                                      
            if($c==4){
                    $output.='
                        <tr bgcolor="#E5E5E5" >
                            <th colspan="4" style="height:12px;width: 44.4%;text-align: left;">EVALUATION (Cochez le signe présent, écriver si nécessaire) et CLASSIFICATION</th>
                            <th rowspan="2" style="width: 9.6%;text-align: center;">Evaluer l\'alimentation<br>(enfant moin de 2 ans ou si malnutrition)</th>
                            <th rowspan="2">Autres problemes</th>
                            <th style="width: 8%;text-align: center;">Traitement reçu </th>
                            <th rowspan="2" style="width: 7%;text-align: center;">Conseils à la mère ou au tuteur</th>
                            <th rowspan="2" style="width: 6.1%;text-align: center;">Quand revenir immédiatement</th>
                            <th rowspan="2" style="width: 5.3%;text-align: center;">Référé à</th>
                            <th rowspan="2" style="width: 5%;text-align: center;">SUIVI</th>
                            <th rowspan="2" style="width: 7%;text-align: center;">
                            <div style=" border-bottom:1px solid #000;">
                            Nom, Prenom et Signature du Prestataire <br>
                            </div><br>CODE<br>
                            
                            </th>
                        </tr>
                        <tr bgcolor="#E5E5E5">
                            <th style="height:10px;width: 14.4%;text-align: center;">Infection à VIH</th>
                            <th style="width: 13.5%;text-align: center;">Risque de TB</th>
                            <th style="width: 7.9%;text-align: center;">Etat vaccinal</th>
                            <th style="width: 8.6%;text-align: center;">Vitamine A et Déparasitage</th>
                            <th style="text-align: center;">Médicaments reçus/dose(Qté, #fois/jr et # de jrs)<br></th>
                        </tr>';
                    $output .='
                    <tr>
                        <td height="200px"><br><br><br>
                            &nbsp;- Sérologie de l\'enfant:
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==92){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==92 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            $output.='&nbsp;(+), &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==93){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==93 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";                            
                            $output.='&nbsp;(-),  &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==94){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==94 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            $output.='&nbsp;Non disponible <br>
                            Si positif, enfant à 9 mois?
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==95){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==95 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            $output.='<br>
                            Si positif, enfant à 24 mois?
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==96){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==96 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            $output.='<br>
                            - PCR à 6 semaines:
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==97){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==97 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            $output.='&nbsp;(+),&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==98){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==98 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            $output.='&nbsp;(-),&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==99){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==99 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";                           
                             $output.='&nbsp; Non disponible <br>
                            - PCR de confirmation:
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==100){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==100 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;(+),&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==101){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==101 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;(-),';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==102){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==102 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' Non disponible <br>
                            - Sérologie de la mère: 
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==103){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==103 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.='&nbsp;(+),&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==104){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==104 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;(-), ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==105){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==105 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' Non disponible <br>
                            - Sérologie du père:
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==106){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==106 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;(+),&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==107){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==107 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;(-),&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==108){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==108 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp; Non disponible
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                            <br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==117){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==117 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Infection VIH confirmée<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==118){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==118 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Infection VIH Possible et/ou exposition au VIH<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==217){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==217 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Infection VIH Probable<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==119){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==119 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Pas d\'infection à VIH<br><br>';
                            // $output.='<b style="color:red;">&nbsp;&nbsp;&nbsp;&nbsp;'.$pcmi->client_id.'</b>';
                            $output.='
                        </td>
                        <td><br><br><br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==120){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==120 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            } 
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Contact avec TPB+<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==121){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==121 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Toux depuis 14 jours ou plus<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==122){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==122 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Fièvre depuis 14 jours ou plus<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==123){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==123 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Perte de poids ou de gain ponderale<br>
                            <b>->Risque de TB:&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==124){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                     
                                    }
                                }
                            }
                            if($pid==124 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Haut';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==124){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;

                                    }
                                }
                            }
                            if($pid==124 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            $output.='&nbsp;Faible';
                            $output.='</b>
                            <hr style=" margin-bottom:1px">
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==125){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==125 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Toux depuis 14 jours ou plus malgré traitement<br>
                            Amoxicilline pdt 5 jrs<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==126){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==126 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Fièvre depuis 14 jours ou plus malgré le traitement<br>
                            Amoxy pdt 5 jrs, GE(-) et absence d\'autres causes
                            <hr>
                            - Microscopie, Culture ou Genexpert:
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==127){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==127 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='<br>
                            - RX Thorax Suggestive:
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==128){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==128 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;(+),&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==129){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==129 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;(-),&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==130){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==130 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Non dispo <br>
                            - IDR &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==131){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==131 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.='&nbsp;(+),&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==137){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==137 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;(-),&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==133){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==133 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Non disponible <br>
                            - Sérologie VIH &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==135){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==135 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;(+),&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==136){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==136 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;(-),&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==134){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==134 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Non disponible 
                            <hr>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==137){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==137 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;TB Pulmonaire Bactériologiquement confirmé<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==138){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==138 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;TB Pulmonaire Cliniquement Diagnostiqué<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==139){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==139 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Exposition à la TB<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==140){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==140 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.='&nbsp;TB Possible<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==141){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==141 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;TB peu Probable
                        </td>
                        <td><br><br><br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==142){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==142 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;BCG<br>
                            - Polio:<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==143){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==143 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;0 &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==144){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==144 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;1 &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==145){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==145 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;2 &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==146){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==146 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;3 +IPV<br>
                            - Pentavalent:<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==147){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==147 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;1 &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==148){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==148 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;2 &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==149){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==149 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;3<br>
                            - Rotavirus:<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==150){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==150 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.='&nbsp; 1 &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==92){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==92 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.='&nbsp;2<br>
                            - PCV:<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==152){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==152 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp; 1 &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==153){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==153 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;2 &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==154){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==154 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp; 3<br>
                            - Anti Rougeole et Rubéole:<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==155){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==155 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;9 mois &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==156){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==156 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;15 mois<br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                            <br>&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==157){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==157 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.='&nbsp;Vaccins à administrer <br>&nbsp;ce jour:&nbsp;<u><b>';

                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                            if($eval->pcmid==158 )
                            {$output.= '<b>'.$eval->value.'</b>';}   }}

                            $output.='</b></u>&nbsp;
                        </td>
                        <td><br><br><br>
                            -Enfant age de 6 mois<br> ou plus?<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==161){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                       
                                    }
                                }
                            }
                            if($pid==161 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Oui &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==164){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==164 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;No &nbsp;<br><br>
                            -Vit A reçu au cours <br> des 6 derniers mois<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==159){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==159 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Oui &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==160){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==160 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;No &nbsp;<br><br>
                            - Mebendazole/ Albendazole<br> reçu au cours<br> des 6 derniers mois<br> 
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==162){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==162 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Oui &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==163){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==163 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;No &nbsp;<br>
                            <hr>
                            <br>&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==165){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==165 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.='&nbsp;Vitamine A à administrer ce jour:<br>&nbsp;<u><b>';
                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                            if($eval->pcmid==166 )
                            {$output.= '<b>'.$eval->value.'</b>';}}}

                            $output.='</u></b>&nbsp;<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==167){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==167 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Déparasitage à administrer <br>ce jour:&nbsp;<u><b>';
                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                            if($eval->pcmid==168 )
                            {$output.= '<b>'.$eval->value.'</b>';}}}

                            $output.='</u></b>&nbsp;<br>
                        </td>
                        <td style="height:277px;"><br><br><br>
                            -Allaitement au sein: &nbsp;<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==169){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==169 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp;OUI&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==169){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==169 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.='&nbsp;NO<br>';
                            $output.='<br> Si oui, la nuit?&nbsp;<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==170){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==170 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.=' &nbsp;OUI&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==170){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==170 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;NO<br>';
                            $output.='<br>
                            Nbre de fois en 24h:<u><b>&nbsp;';
                            foreach($pcmi_eval as $eval ){

                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){

                                if($eval->pcmid==171 )
                                {$output.= '<b>'.$eval->value.'</b>';}
                                }
                            }
                            
                            $output.='</b></u><br>
                            - Autres aliments et liquides:<br>
                            &nbsp;';

                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==172){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==172 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.=' &nbsp;OUI&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==172){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==172 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;NO<br>';
                            $output.='<br> -Si oui lesquels?
                            <u><b>&nbsp;';
                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){

                            if($eval->pcmid==173 )
                            {$output.= '<b>'.$eval->comment.'</b>';} }}

                            $output.='</b></u><br>
                            Nbre de fois en 24h:<u><b>&nbsp;';
                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){

                            if($eval->pcmid==174 )
                            {$output.= '<b>'.$eval->value.'</b>';}}}

                            $output.='</b></u><br>
                            - Si malnutrition, quantité<br> par repas<u><b>&nbsp;';
                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){

                            if($eval->pcmid==175 )
                            {$output.= '<b>'.$eval->value.'</b>';}  }}

                            $output.='</b></u><br>
                            - Qui fait manger l\'enfant?<u><b>&nbsp;';
                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){

                            if($eval->pcmid==176 )
                            {$output.= '<b>'.$eval->comment.'</b>';}  }}

                            $output.='</b></u><br>
                            -Comment?
                            <u><b>&nbsp;';
                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){

                            if($eval->pcmid==177 )
                            {$output.= '<b>'.$eval->comment.'</b>';}}}

                            $output.='</b></u><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==178){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==178 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Problème d\'alimentation<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==179){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==179 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Pas de Problème d\'alimentation
                        </td>
                        <td><br><br><br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==180){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==180 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Eruption cutanée<br> non spécifique<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==395){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==395 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                        
                            $output.='&nbsp;Infection cutanée Gale<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==181){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==181 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Infections cutanées Mycoses<br> Superficielles<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==182){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==182 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Infections cutanées autres<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==183){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==183 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Parassitoses intestinales<br> Méningite presumee<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==184){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==184 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Infections des dents et des<br> gencives<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid == 185 ){
                                        $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }else{
                                        // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                                    }
                                }
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Infections des voies urinaires<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==186){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==186 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Intoxications alimentaires<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==187){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==187 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.='&nbsp;Fractures<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==188){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==188 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Traumatismes physiques,<br>autres que les Fractures<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==189){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==189 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Autre problemes & préciser
                            <div style=" border-bottom:1px solid #000;"></div>
                            <div style=" border-bottom:1px solid #000;">';
                            $l=0;
                            foreach($pcmi_labo as $lab){
                                if($lab->lab_order_id != null &&  $pcmi->date == $lab->date && $pcmi->client_id == $lab->client_id){
                                    $l++;
                                    $nfs=$lab->lab_order_item ;
                                    
                                    if($nfs != 10 && $nfs !=11 && $nfs !=12 && $nfs !=111 && $nfs !=110 && $nfs !=112 && $nfs !=113 && $nfs !=114 && $nfs !=124 && $nfs !=125 && $nfs !=126  && $nfs !=127  && $nfs !=130  && $nfs !=131  && $nfs !=132 && $nfs !=133)
                                    $output.= '&nbsp;'.$l.'- <b>'.$lab->lab_item.'</b>&nbsp;';
                                }
                            }
                            $output.='</div>
                        </td>
                        <td>&nbsp;&nbsp;';
                            $m=0;
                            foreach($pcmi_med as $med){
                                if( $med->date == $pcmi->date && $med->client_id == $pcmi->client_id)
                                {
                                    $t++;
                                    $output .= '<span  style=" border-bottom:1px solid #999;">&nbsp;'.$t.'- '.strtoupper($med->med_item).' (<b style="color:red;">';
                                    foreach($poso as $pos){
                                        if( $pos->date == $med->date && $pos->client_id == $med->client_id && $pos->item == $med->med_item)
                                        {
                                            $output .=$pos->posologie; 
                                        }
                                    }
                                    $output.='</b>)<br></span>';
                                }
                            }

                            $t=0;
                            foreach($ho as $hosp){
                                if($hosp->client_id == $pcmi->client_id && $hosp->period == $pcmi->period && $hosp->date == $pcmi->date){
                                    $t++;
        
                                    $output.='<div  style=" border-bottom:1px solid #999;">&nbsp;'.$t.'- '.$hosp->hosp_item.'&nbsp;En:'.$hosp->entry_date.',&nbsp;EX:'.$hosp->exit_date.'</div>';
                                }
                            }
                            $t=0;
                            foreach($so as $soin){
                                if($soin->client_id == $pcmi->client_id && $soin->period == $pcmi->period && $soin->date == $pcmi->date){
                                    $t++;
        
                                    $output.= '<div  style=" border-bottom:1px solid #999;">&nbsp;'.$t.'- '.$soin->act_med_item.'</div>';
                                }
                            }
                            $output.='<div style=" border-bottom:1px solid #000;">&nbsp;</div>';
                            $lr=0;
                            foreach($pcmi_labo as $lab){

                                if( $pcmi->date == $lab->date && $pcmi->client_id == $lab->client_id){
                                    $lr++;
                                    if($lab->result==1){
                                        $result='Positive';
                                        $output.= $lr.'- '.'<b style="color:red;">'.$result.'</b>&nbsp;(<b style="color:#09F;">'.$lab->comment.'</b>)';
                                        // <div style=" border-bottom:1px solid #EFEFEF;">&nbsp;</div>&nbsp;';
                                    }elseif($lab->result==3){
                                        $result='Negative';
                                        $output.= $lr.'- '.'<b style="color:green;">'.$result.'</b>&nbsp;(<b style="color:#09F;">'.$lab->comment.'</b>)';
                                        // <div style=" border-bottom:1px solid #EFEFEF;">&nbsp;</div>&nbsp;';
                                    }else{
                                        // $output.= $lr.'- ';$result1='Other';
                                        // // if($lab->lab_item=='GS\/Rhesus'){$result1=$lab->result; $output.='<b style="color:salmon;">';}
                                        // // else{$result1=''; $output.='<b style="color:salmon;">';}
                                        // $output.= $result1.'&nbsp;(<b style="color:#09F;">'.$lab->comment.'</b>)';
                                        // // <div style=" border-bottom:1px solid #EFEFEF;">&nbsp;</div>&nbsp;';

                                        if($nfs != 10 && $nfs !=11 && $nfs !=12 && $nfs !=111 && $nfs !=110 && $nfs !=112 && $nfs !=113 && $nfs !=114 && $nfs !=124 && $nfs !=125 && $nfs !=126  && $nfs !=127  && $nfs !=130  && $nfs !=131  && $nfs !=132 && $nfs !=133){
                                            $output .= '&nbsp;<b style="color:#09F;">'.$t.'- ';                                
                                            $output .= $lab->comment.'</b>&nbsp;';
                                        }else{
                                            $output .= '<span  style=" border-bottom:1px solid #999;">&nbsp;'.$t.'- ';
                                            if($lab->lab_item=="GS Rhesus"){$result1=$lab->result; $output .='<b style="color:salmon;">';}
                                            else{$result1=''; $output .='<b style="color:#09F;">';}
                                            $output .= $lab->comment.'</b>&nbsp;<br></span>';
                                        }
                                    }
                                }
                            }
                            $output.='
                        </td> 
                        <td><br><br><br> ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==190){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==190 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Allaitement<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==191){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==191 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Chauffer l\'enfant<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==192){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==192 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Espacement des naissances<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==193){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==193 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Alimentation<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==193){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==193 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.='&nbsp;Position au sein<br> ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==397){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==397 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            $output.='&nbsp;Traitement à domicile<br>';
                            $output.='&nbsp;Quand revenir:<br><b><u>';
                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                            if($eval->pcmid==398 )
                            {$output.= '<b>'.$eval->comment.'</b>';} }}
                            $output.='</b></u>
                        </td>
                        <td><br><br><br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==195){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==195 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Est incapable de<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==196){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==196 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Devient plus malade<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==196){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==196 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Dèveloppe de la<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==198){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==198 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Respiration rapid<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==199){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==199 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Respiration difficile<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==200){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==200 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Sang dans les selles<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==201){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==201 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Boit difficilement
                        </td>
                        <td></td>
                        <td><br><br><br> 
                            Fait le:<u><b>&nbsp;';
                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                            if($eval->pcmid==203 ){$output.= '<b>'.$eval->comment.'</b>';}  }}                                                            

                            $output.='</b></u><br>
                            <b>-Résultat:<br>&nbsp;</b>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==204){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==204 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Amélioré<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==205){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==205 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Détérioré<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==206){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==206 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/16img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Stationnaire<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==207){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==207 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Non documenté<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==208){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==208 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Décédé<br>
                            <b>-Conduite à tenir:</b><br>
                            <u><b>&nbsp;';
                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                            if($eval->pcmid==209 ){$output.= '<b>'.$eval->comment.'</b>';}   }}                                                           

                            $output.='&nbsp;</b></u>
                        </td>
                        <td style="text-align: center;font-size:8px;"><br><br><br><b>';
                            $output.='</b><br><br>';
                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid==215 ){
                                        foreach ($usr as $user) {  
                                            if($eval->user_id == $user->id){
                                                $output.= '<b>'.$user->fullname.'</b>';   
                                            }
                                        }
                                    }
                                }
                            } 
                            $output.= '<br><br><br><br><br><br><br><br><br><br><br><br>';
                            $output.= '<b style="color:red;">'.$pcmi->client_id.'</b>';   
                            
                            $output.= '
                        </td>
                    </tr>';
                    $c=1;
            }else{  
                    $output .='
                    <tr>
                        <td height="200px"><br><br><br>
                            &nbsp;- Sérologie de l\'enfant:
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==92){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==92 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            $output.='&nbsp;(+), &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==93){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==93 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";                            
                            $output.='&nbsp;(-),  &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==94){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==94 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            $output.='&nbsp;Non disponible <br>
                            Si positif, enfant à 9 mois?
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==95){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==95 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            $output.='<br>
                            Si positif, enfant à 24 mois?
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==96){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==96 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            $output.='<br>
                            - PCR à 6 semaines:
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==97){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==97 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            $output.='&nbsp;(+),&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==98){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==98 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            $output.='&nbsp;(-),&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==99){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==99 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";                           
                             $output.='&nbsp; Non disponible <br>
                            - PCR de confirmation:
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==100){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==100 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;(+),&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==101){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==101 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;(-),';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==102){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==102 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' Non disponible <br>
                            - Sérologie de la mère: 
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==103){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==103 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.='&nbsp;(+),&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==104){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==104 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;(-), ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==105){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==105 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' Non disponible <br>
                            - Sérologie du père:
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==106){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==106 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;(+),&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==107){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==107 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;(-),&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==108){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==108 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp; Non disponible
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                            <br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==117){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==117 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Infection VIH confirmée<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==118){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==118 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Infection VIH Possible et/ou exposition au VIH<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==217){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==217 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Infection VIH Probable<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==119){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==119 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Pas d\'infection à VIH<br><br>';
                            // $output.='<b style="color:red;">&nbsp;&nbsp;&nbsp;&nbsp;'.$pcmi->client_id.'</b>';
                            $output.='
                        </td>
                        <td><br><br><br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==120){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==120 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Contact avec TPB+<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==121){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==121 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Toux depuis 14 jours ou plus<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==122){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==122 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Fièvre depuis 14 jours ou plus<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==123){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==123 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Perte de poids ou de gain ponderale<br>
                            <b>->Risque de TB:&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==124){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                     
                                    }
                                }
                            }
                            if($pid==124 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Haut';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==124){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;

                                    }
                                }
                            }
                            if($pid==124 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            $output.='&nbsp;Faible';
                            $output.='</b>
                            <hr style=" margin-bottom:1px">
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==125){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==125 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Toux depuis 14 jours ou plus malgré traitement<br>
                            Amoxicilline pdt 5 jrs<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==126){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==126 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Fièvre depuis 14 jours ou plus malgré le traitement<br>
                            Amoxy pdt 5 jrs, GE(-) et absence d\'autres causes
                            <hr>
                            - Microscopie, Culture ou Genexpert:
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==127){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==127 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='<br>
                            - RX Thorax Suggestive:
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==128){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==128 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;(+),&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==129){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==129 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;(-),&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==130){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==130 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Non dispo <br>
                            - IDR &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==131){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==131 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.='&nbsp;(+),&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==137){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==137 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;(-),&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==133){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==133 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Non disponible <br>
                            - Sérologie VIH &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==135){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==135 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;(+),&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==136){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==136 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;(-),&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==134){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==134 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Non disponible 
                            <hr>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==137){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==137 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;TB Pulmonaire Bactériologiquement confirmé<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==138){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==138 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;TB Pulmonaire Cliniquement Diagnostiqué<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==139){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==139 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Exposition à la TB<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==140){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==140 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.='&nbsp;TB Possible<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==141){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==141 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;TB peu Probable
                        </td>
                        <td><br><br><br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==142){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==142 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;BCG<br>
                            - Polio:<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==143){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==143 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;0 &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==144){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==144 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;1 &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==145){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==145 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;2 &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==146){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==146 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;3 +IPV<br>
                            - Pentavalent:<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==147){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==147 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;1 &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==148){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==148 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;2 &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==149){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==149 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;3<br>
                            - Rotavirus:<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==150){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==150 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.='&nbsp; 1 &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==92){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==92 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.='&nbsp;2<br>
                            - PCV:<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==152){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==152 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp; 1 &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==153){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==153 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;2 &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==154){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==154 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp; 3<br>
                            - Anti Rougeole et Rubéole:<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==155){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==155 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;9 mois &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==156){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==156 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;15 mois<br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                            <br>&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==157){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==157 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.='&nbsp;Vaccins à administrer <br>&nbsp;ce jour:&nbsp;<u><b>';

                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid==158 )
                                    {$output.= '<b>'.$eval->value.'</b>';}   
                                }
                            }

                            $output.='</b></u>&nbsp;
                        </td>
                        <td><br><br><br>
                            -Enfant age de 6 mois<br> ou plus?<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==161){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                       
                                    }
                                }
                            }
                            if($pid==161 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }

                            $output.='&nbsp;Oui &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==164){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==164 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;No &nbsp;<br><br>
                            -Vit A reçu au cours <br> des 6 derniers mois<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==159){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==159 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Oui &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==160){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==160 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;No &nbsp;<br><br>
                            - Mebendazole/ Albendazole<br> reçu au cours<br> des 6 derniers mois<br> 
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==162){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==162 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Oui &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==163){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==163 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;No &nbsp;<br>
                            <hr>
                            <br>&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==165){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==165 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.='&nbsp;Vitamine A à administrer ce jour:<br>&nbsp;<u><b>';
                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                            if($eval->pcmid==166 )
                            {$output.= '<b>'.$eval->value.'</b>';}}}

                            $output.='</u></b>&nbsp;<br>
                            &nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==167){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==167 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Déparasitage à administrer <br>ce jour:&nbsp;<u><b>';
                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                            if($eval->pcmid==168 )
                            {$output.= '<b>'.$eval->value.'</b>';}}}

                            $output.='</u></b>&nbsp;<br>
                        </td>
                        <td style="height:277px;"><br><br><br>
                            -Allaitement au sein: &nbsp;<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==169){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==169 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.=' &nbsp;OUI&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==169){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==169 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.='&nbsp;NO<br>';
                            $output.='<br> Si oui, la nuit?&nbsp;<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==170){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==170 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.=' &nbsp;OUI&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==170){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==170 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;NO<br>';
                            $output.='<br>
                            Nbre de fois en 24h:<u><b>&nbsp;';
                            foreach($pcmi_eval as $eval ){

                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){

                                if($eval->pcmid==171 )
                                {$output.= '<b>'.$eval->value.'</b>';}
                                }
                            }
                            
                            $output.='</b></u><br>
                            - Autres aliments et liquides:<br>
                            &nbsp;';

                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==172){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==172 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.=' &nbsp;OUI&nbsp;';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==172){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                    }
                                }
                            }
                            if($pid==172 && $cid== $pcmi->client_id){
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;NO<br>';
                            $output.='<br> -Si oui lesquels?
                            <u><b>&nbsp;';
                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){

                            if($eval->pcmid==173 )
                            {$output.= '<b>'.$eval->comment.'</b>';} }}

                            $output.='</b></u><br>
                            Nbre de fois en 24h:<u><b>&nbsp;';
                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){

                            if($eval->pcmid==174 )
                            {$output.= '<b>'.$eval->value.'</b>';}}}

                            $output.='</b></u><br>
                            - Si malnutrition, quantité<br> par repas<u><b>&nbsp;';
                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){

                            if($eval->pcmid==175 )
                            {$output.= '<b>'.$eval->value.'</b>';}  }}

                            $output.='</b></u><br>
                            - Qui fait manger l\'enfant?<u><b>&nbsp;';
                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){

                            if($eval->pcmid==176 )
                            {$output.= '<b>'.$eval->comment.'</b>';}  }}

                            $output.='</b></u><br>
                            -Comment?
                            <u><b>&nbsp;';
                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){

                            if($eval->pcmid==177 )
                            {$output.= '<b>'.$eval->comment.'</b>';}}}

                            $output.='</b></u><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==178){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==178 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Problème d\'alimentation<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==179){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==179 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Pas de Problème d\'alimentation
                        </td>
                        <td><br><br><br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==180){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==180 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Eruption cutanée<br> non spécifique<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==395){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==395 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                        
                            $output.='&nbsp;Infection cutanée Gale<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==181){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==181 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Infections cutanées Mycoses<br> Superficielles<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==182){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==182 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Infections cutanées autres<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==183){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==183 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Parassitoses intestinales<br> Méningite presumee<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==184){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==184 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Infections des dents et des<br> gencives<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid == 185 ){
                                        $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }else{
                                        // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                                    }
                                }
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Infections des voies urinaires<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==186){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==186 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Intoxications alimentaires<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==187){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==187 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.='&nbsp;Fractures<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==188){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==188 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Traumatismes physiques,<br>autres que les Fractures<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==189){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==189 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Autre problemes & préciser
                            <div style=" border-bottom:1px solid #000;"></div>
                            <div style=" border-bottom:1px solid #000;">';
                            $l=0;
                            foreach($pcmi_labo as $lab){
                                if($lab->lab_order_id != null &&  $pcmi->date == $lab->date && $pcmi->client_id == $lab->client_id){
                                    $l++;
                                    $nfs=$lab->lab_order_item ;
                                    
                                    if($nfs != 10 && $nfs !=11 && $nfs !=12 && $nfs !=111 && $nfs !=110 && $nfs !=112 && $nfs !=113 && $nfs !=114 && $nfs !=124 && $nfs !=125 && $nfs !=126  && $nfs !=127  && $nfs !=130  && $nfs !=131  && $nfs !=132 && $nfs !=133)
                                    $output.= '&nbsp;'.$l.'- <b>'.$lab->lab_item.'</b>&nbsp;';
                                }
                            }
                            $output.='</div>
                        </td>
                        <td>&nbsp;&nbsp;';
                            $m=0;
                            foreach($pcmi_med as $med){
                                if( $med->date == $pcmi->date && $med->client_id == $pcmi->client_id)
                                {
                                    $t++;
                                    $output .= '<span  style=" border-bottom:1px solid #999;">&nbsp;'.$t.'- '.strtoupper($med->med_item).' (<b style="color:red;">';
                                    foreach($poso as $pos){
                                        if( $pos->date == $med->date && $pos->client_id == $med->client_id && $pos->item == $med->med_item)
                                        {
                                            $output .=$pos->posologie; 
                                        }
                                    }
                                    $output.='</b>)<br></span>';
                                }
                            }

                            $t=0;
                            foreach($ho as $hosp){
                                if($hosp->client_id == $pcmi->client_id && $hosp->period == $pcmi->period && $hosp->date == $pcmi->date){
                                    $t++;
        
                                    $output.='<div  style=" border-bottom:1px solid #999;">&nbsp;'.$t.'- '.$hosp->hosp_item.'&nbsp;En:'.$hosp->entry_date.',&nbsp;EX:'.$hosp->exit_date.'</div>';
                                }
                            }
                            $t=0;
                            foreach($so as $soin){
                                if($soin->client_id == $pcmi->client_id && $soin->period == $pcmi->period && $soin->date == $pcmi->date){
                                    $t++;
        
                                    $output.= '<div  style=" border-bottom:1px solid #999;">&nbsp;'.$t.'- '.$soin->act_med_item.'</div>';
                                }
                            }
                            $output.='<div style=" border-bottom:1px solid #000;">&nbsp;</div>';
                            $lr=0;
                            foreach($pcmi_labo as $lab){

                                if( $pcmi->date == $lab->date && $pcmi->client_id == $lab->client_id){
                                    $lr++;
                                    if($lab->result==1){
                                        $result='Positive';
                                        $output.= $lr.'- '.'<b style="color:red;">'.$result.'</b>&nbsp;(<b style="color:#09F;">'.$lab->comment.'</b>)';
                                        // <div style=" border-bottom:1px solid #EFEFEF;">&nbsp;</div>&nbsp;';
                                    }elseif($lab->result==3){
                                        $result='Negative';
                                        $output.= $lr.'- '.'<b style="color:green;">'.$result.'</b>&nbsp;(<b style="color:#09F;">'.$lab->comment.'</b>)';
                                        // <div style=" border-bottom:1px solid #EFEFEF;">&nbsp;</div>&nbsp;';
                                    }else{
                                        // $output.= $lr.'- ';$result1='Other';
                                        // // if($lab->lab_item=='GS\/Rhesus'){$result1=$lab->result; $output.='<b style="color:salmon;">';}
                                        // // else{$result1=''; $output.='<b style="color:salmon;">';}
                                        // $output.= $result1.'&nbsp;(<b style="color:#09F;">'.$lab->comment.'</b>)';
                                        // // <div style=" border-bottom:1px solid #EFEFEF;">&nbsp;</div>&nbsp;';

                                        if($nfs != 10 && $nfs !=11 && $nfs !=12 && $nfs !=111 && $nfs !=110 && $nfs !=112 && $nfs !=113 && $nfs !=114 && $nfs !=124 && $nfs !=125 && $nfs !=126  && $nfs !=127  && $nfs !=130  && $nfs !=131  && $nfs !=132 && $nfs !=133){
                                            $output .= '&nbsp;<b style="color:#09F;">'.$t.'- ';                                
                                            $output .= $lab->comment.'</b>&nbsp;';
                                        }else{
                                            $output .= '<span  style=" border-bottom:1px solid #999;">&nbsp;'.$t.'- ';
                                            if($lab->lab_item=="GS Rhesus"){$result1=$lab->result; $output .='<b style="color:salmon;">';}
                                            else{$result1=''; $output .='<b style="color:#09F;">';}
                                            $output .= $lab->comment.'</b>&nbsp;<br></span>';
                                        }
                                    }
                                }
                            }
                            $output.='
                        </td> 
                        <td><br><br><br> ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==190){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==190 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Allaitement<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==191){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==191 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Chauffer l\'enfant<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==192){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==192 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Espacement des naissances<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==193){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==193 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Alimentation<br>';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==193){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==193 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            
                            $output.='&nbsp;Position au sein<br> ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==397){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==397 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            $output.='&nbsp;Traitement à domicile<br>';
                            $output.='&nbsp;Quand revenir:<br><b><u>';
                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                            if($eval->pcmid==398 )
                            {$output.= '<b>'.$eval->comment.'</b>';} }}
                            $output.='</b></u>
                        </td>
                        <td><br><br><br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==195){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==195 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Est incapable de<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==196){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==196 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Devient plus malade<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==196){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==196 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Dèveloppe de la<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==198){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==198 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Respiration rapid<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==199){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==199 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Respiration difficile<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==200){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==200 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Sang dans les selles<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==201){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==201 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Boit difficilement
                        </td>
                        <td></td>
                        <td><br><br><br> 
                            Fait le:<u><b>&nbsp;';
                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                            if($eval->pcmid==203 ){$output.= '<b>'.$eval->comment.'</b>';}  }}                                                            

                            $output.='</b></u><br>
                            <b>-Résultat:<br>&nbsp;</b>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==204){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==204 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Amélioré<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==205){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==205 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Détérioré<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==206){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==206 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/16img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Stationnaire<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==207){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==207 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Non documenté<br>
                            ';
                            foreach($pcmi_eval as $eval ){
                                if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid ==208){
                                        $pid=$eval->pcmid;$cid=$eval->client_id;
                                        $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot72.png\" \/>";
                                    }
                                }
                            }
                            if($pid==208 && $cid== $pcmi->client_id){
                                $output.="";
                            }else{
                                $output.="&nbsp;<img width=\"8px;\" height=\"8px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";
                            }
                            // $output.=check($pcmi_clt,$pcmi_eval,$output);
                            // $output.="&nbsp;<img width=\"7px;\" height=\"7px;\" style=\"mix-blend-mode:multiply;\" src=\"..\/img\/screenshot73.png\" \/>";

                            $output.='&nbsp;Décédé<br>
                            <b>-Conduite à tenir:</b><br>
                            <u><b>&nbsp;';
                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                            if($eval->pcmid==209 ){$output.= '<b>'.$eval->comment.'</b>';}   }}                                                           

                            $output.='&nbsp;</b></u>
                        </td>
                        <td style="text-align: center;font-size:8px;"><br><br><br><b>';
                            $output.='</b><br><br>';
                            foreach ($pcmi_eval as $eval) {  
                                if( $pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                    if($eval->pcmid==215 ){
                                        foreach ($usr as $user) {  
                                            if($eval->user_id == $user->id){
                                                $output.= '<b>'.$user->fullname.'</b>';   
                                            }
                                        }
                                    }
                                }
                            } 
                            $output.= '<br><br><br><br><br><br><br><br><br><br><br><br>';
                            $output.= '<b style="color:red;">'.$pcmi->client_id.'</b>';   
                            
                            $output.= '
                        </td>
                    </tr>';
                }
            }
        }
    
    return $output; 

}

// $connect = mysqli_connect("localhost","root","raymond1","rubungo");
//         $query = "SELECT DISTINCT page FROM evaluations ORDER BY page ASC";
//         $result = mysqli_query($connect,$query);
//         while ($row = mysqli_fetch_array($result)) {            
//             $page=$row['page'];
$content='';
$content.='
<table border="1">
<tr bgcolor="#E5E5E5" >
    <th colspan="4" style="height:12px;width: 44.4%;text-align: left;">EVALUATION (Cochez le signe présent, écriver si nécessaire) et CLASSIFICATION</th>
    <th rowspan="2" style="width: 9.6%;text-align: center;">Evaluer l\'alimentation<br>(enfant moin de 2 ans ou si malnutrition)</th>
    <th rowspan="2">Autres problemes</th>
    <th style="width: 8%;text-align: center;">Traitement reçu </th>
    <th rowspan="2" style="width: 7%;text-align: center;">Conseils à la mère ou au tuteur</th>
    <th rowspan="2" style="width: 6.1%;text-align: center;">Quand revenir immédiatement</th>
    <th rowspan="2" style="width: 5.3%;text-align: center;">Référé à</th>
    <th rowspan="2" style="width: 5%;text-align: center;">SUIVI</th>
    <th rowspan="2" style="width: 7%;text-align: center;">
    <div style=" border-bottom:1px solid #000;">
    Nom, Prenom et Signature du Prestataire <br>
    </div><br>CODE<br>
    </th>
</tr>
<tr bgcolor="#E5E5E5">
    <th style="height:10px;width: 14.4%;text-align: center;">Infection à VIH</th>
    <th style="width: 13.5%;text-align: center;">Risque de TB</th>
    <th style="width: 7.9%;text-align: center;">Etat vaccinal</th>
    <th style="width: 8.6%;text-align: center;">Vitamine A et Déparasitage</th>
    <th style="text-align: center;">Médicaments reçus/dose(Qté, #fois/jr et # de jrs)<br></th>
</tr>';

$content .=LoadVerso($page);
$content .='</table>';

$pdf->writeHTML($content);
// }

//Close and output PDF document
$pdf->Output('Registre_PCMI_verso.pdf', 'I');

//============================================================+
// END OF FILE
//============================================================+