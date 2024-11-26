<?php
ini_set('memory_limit', '50M');
ini_set('max_execution_time', 3000);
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

function LoadVerso($page) {
    $i=0;
    $output = '';
    $connect = mysqli_connect("localhost","root","raymond1","rugarama");
    // $query = "SELECT DISTINCT page FROM evaluations ORDER BY page ASC";
    // $result = mysqli_query($connect,$query);
    // while ($row = mysqli_fetch_array($result)) {
        
    //     $page=$row['page'];
    $query22 = "SELECT DISTINCT evaluations.client_id,evaluations.date FROM evaluations,clients WHERE evaluations.client_id=clients.client_id ORDER BY evaluations.id ASC";
                    $result22 = mysqli_query($connect,$query22);
                    while ($row22 = mysqli_fetch_array($result22)) {
                            $i++;           
                            $code4=$row22['client_id'];     
        $query1 = "SELECT DISTINCT evaluations.client_id,evaluations.date FROM evaluations WHERE evaluations.page=$page AND client_id=$code4 ORDER BY evaluations.id ASC";
        $result1 = mysqli_query($connect,$query1);
        while ($row1 = mysqli_fetch_array($result1)) {
            $code=$row1['client_id'];
            $date=$row1['date'];
            $query2 = "SELECT beneficiary,chef,age,sex FROM clients WHERE client_id=$code";
            $result2 = mysqli_query($connect,$query2);
            while ($row2 = mysqli_fetch_array($result2)) {
                // $i++;
                    //----------------------Infection à VIH -------------    
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=92";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection92='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection92='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  
                        
                    //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=93";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection93='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection93='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  
                    //====================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=94";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection94='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection94='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  
                    //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=95";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection95='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;No';
                        }
                        else{
                            $infection95='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;No';
                        }  
                    //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection96='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;No';
                        }
                        else{
                            $infection96='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;No';
                        }  

                    //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=97";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection97='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection97='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=98";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection98='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection98='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=99";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection99='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection99='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=100";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection100='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection100='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=101";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection101='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection101='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=102";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection102='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection102='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=103";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection103='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection103='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=104";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection104='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection104='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=105";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection105='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection105='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=106";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection106='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection106='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=107";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection107='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection107='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=108";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection108='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection108='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=109";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection109='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection109='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=110";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection110='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection110='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=111";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection111='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection111='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=112";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection112='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection112='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=113";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection113='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection113='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=114";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection114='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection114='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=115";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection115='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection115='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=116";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection116='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection116='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=117";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection117='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection117='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=118";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection118='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection118='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=119";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection119='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection119='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=217";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection217='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection217='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=120";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection120='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection120='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=121";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection121='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection121='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=122";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection122='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection122='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=123";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection123='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection123='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=124";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection124='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;Haut &nbsp;&nbsp;<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;Faible';
                         }
                         else{
                             $infection124='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;Haut &nbsp;&nbsp;<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;Faible';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=125";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection125='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection125='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=126";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection126='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection126='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=127";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection127='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;(+), &nbsp;&nbsp;<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;(-)';
                         }
                         else{
                             $infection127='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;(+), &nbsp;&nbsp;<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;(-)';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=128";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection128='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection128='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=129";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection129='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection129='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=130";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection130='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection130='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=131";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection131='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection131='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=132";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection132='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection132='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=133";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection133='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection133='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=134";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection134='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection134='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
                    //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=135";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection135='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection135='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=136";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection136='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection136='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=137";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection137='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection137='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=138";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection138='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection138='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=139";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection139='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection139='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=140";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection140='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection140='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=141";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection141='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection141='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=142";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection142='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection142='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=143";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection143='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection143='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=144";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection144='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection144='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=145";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection145='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection145='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=146";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection146='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection146='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=147";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection147='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection147='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=148";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection148='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection148='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=149";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection149='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection149='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=150";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection150='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection150='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=151";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection151='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection151='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=152";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection152='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection152='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=153";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection153='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection153='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=154";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection154='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection154='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=155";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection155='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection155='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=156";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection156='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection156='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=157";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection157='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection157='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=158";
                     $retval_select = mysqli_query($connect,$select);
                     while ($row3 = mysqli_fetch_array($retval_select)) {                        
                        $infection158=$row3['comment'];
                    }
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=159";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection159='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection159='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=160";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection160='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection160='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=161";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection161='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection161='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=162";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection162='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection162='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=163";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection163='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection163='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=164";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection164='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection164='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=165";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection165='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection165='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=166";
                     $retval_select = mysqli_query($connect,$select);
                     while ($row3 = mysqli_fetch_array($retval_select)) {                        
                        $infection166=$row3['comment'];
                    }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=167";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection167='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection167='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=168";
                     $retval_select = mysqli_query($connect,$select);
                     while ($row3 = mysqli_fetch_array($retval_select)) {                        
                        $infection168=$row3['comment'];
                    }
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=169";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection169='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;No';
                         }
                         else{
                             $infection169='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;No';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=170";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection170='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;No';
                         }
                         else{
                             $infection170='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;No';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=171";
                     $retval_select = mysqli_query($connect,$select);
                     while ($row3 = mysqli_fetch_array($retval_select)) {                        
                        $infection171=$row3['value'];
                    }  
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=172";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection172='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;No';
                         }
                         else{
                             $infection172='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;No';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=173";
                     $retval_select = mysqli_query($connect,$select);
                     while ($row3 = mysqli_fetch_array($retval_select)) {                        
                        $infection173=$row3['comment'];
                    }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=174";
                     $retval_select = mysqli_query($connect,$select);
                     while ($row3 = mysqli_fetch_array($retval_select)) {                        
                        $infection174=$row3['value'];
                    }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=175";
                     $retval_select = mysqli_query($connect,$select);
                     while ($row3 = mysqli_fetch_array($retval_select)) {                        
                        $infection175=$row3['value'];
                    }
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=176";
                     $retval_select = mysqli_query($connect,$select);
                     while ($row3 = mysqli_fetch_array($retval_select)) {                        
                        $infection176=$row3['comment'];
                    }
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=177";
                     $retval_select = mysqli_query($connect,$select);
                     while ($row3 = mysqli_fetch_array($retval_select)) {                        
                        $infection177=$row3['comment'];
                    }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=178";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection178='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection178='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=179";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection179='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection179='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=180";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection180='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection180='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=395";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection395='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection395='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=181";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection181='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection181='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=182";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection182='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection182='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=183";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection183='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection183='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=184";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection184='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection184='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=185";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection185='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection185='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=186";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection186='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection186='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=187";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection187='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection187='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=188";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection188='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection188='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=189";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection189='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection189='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=190";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection190='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection190='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=191";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection191='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection191='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=192";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection192='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection192='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=193";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection193='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection193='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=194";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection194='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection194='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=195";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection195='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection195='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=196";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection196='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection196='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=197";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection197='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection197='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=198";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection198='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection198='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=199";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection199='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection199='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=200";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection200='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection200='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=201";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection201='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection201='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=202";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection202='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection202='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=203";
                     $retval_select = mysqli_query($connect,$select);
                     while ($row3 = mysqli_fetch_array($retval_select)) {                        
                        $infection203=$row3['comment'];
                    }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=204";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection204='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection204='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=205";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection205='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection205='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=206";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection206='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection206='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=207";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection207='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection207='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=208";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection208='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection208='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=209";
                    $retval_select = mysqli_query($connect,$select);
                    while ($row3 = mysqli_fetch_array($retval_select)) {                        
                        $infection209=$row3['comment'];
                    }  

                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
 
                     //===================================================
                    $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  

                     //===================================================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                         }
                         else{
                             $infection96x='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                         }  
                     //====================USERNAME & SIGNATURE===============================
                     $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date'";
                     $retval_select = mysqli_query($connect,$select);
                     while($ro = mysqli_fetch_array($retval_select, MYSQLI_ASSOC))
                        {	                           
                            $use_id=$ro['user_id'];
                    $sig = "SELECT * FROM users WHERE id='$use_id'";
                    $retval = mysqli_query($connect,$sig);
                    // if(! $retval ){ die('Could not get data: ' . mysqli_error($connect)); }              
                            while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                            {	$fullname=$row['fullname'];
                            // echo '<span style="font-size:20px; margin:15px;">'.$fullname.'</span>';
                            }
                                $sig = "SELECT * FROM signatures WHERE client_id='$use_id'";
                                $retval = mysqli_query($connect,$sig);
                                // if(! $retval ){ die('Could not get data: ' . mysqli_error($connect)); }              
                                while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                                {	$sign=$row['signature'];
                                    $z=explode('=', $sign);
                                    $y=$z[1];
                                    $w=explode('&', $y);	
                                    $t=$w[0];
                                    $signature= '<img style="width:95px; height:49px;border:0px solid #f00; background-color:#fff;" src="@'.base64_encode(file_get_contents($t)).'"/>';
                                }                              
                        }
                     //=======================MEDICINES============================    
                     $ii=0; 
                                if (!empty($code))
                                {
                                $med='';
                                $products = "SELECT * FROM orders,products WHERE orders.client_id=$code AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$date'";
                                $retval = mysqli_query($connect,$products);
                                if(! $retval ){  die('Could not get data: ' . mysqli_error($connect));  }                         
                                while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                                {
                                $itm=$row['description'];				
                                $ii++;
                                // $med= '<span style=" border-bottom:0px solid #000;"><br><br>'.$ii.'-'.$row['description'];
                                $pos = "SELECT posologie FROM posologie WHERE item='$itm' AND client_id='$code' AND date='$date'";
                                $retval1 = mysqli_query($connect,$pos);
                                if(! $retval1 ){ die('Could not get data: ' . mysqli_error($connect)); }    
                                while($rowp = mysqli_fetch_array($retval1, MYSQLI_ASSOC))
                                { $posol=$rowp['posologie']; //}
                                $med.= '<span style=" border-bottom:0px solid #000;">'.$ii.'-'.$row['description'];
                                $med.='<b>(<font color="red">'.$posol.'</font>)</b><br>';				 
                                $med.='</span>';
                                }
                                }
                                }  
                                      
                                                             
                $output .='
                    <tr>
                        <td >
                            &nbsp;- Sérologie de l\'enfant:
                            &nbsp;'.$infection92.'&nbsp;(+), &nbsp;'.$infection93.'&nbsp;(-),  &nbsp;'.$infection94.'&nbsp;Non disponible <br>
                            Si positif, enfant ≥ 18 mois?
                            &nbsp;'.$infection95.'<br>
                            Enfant sevré depuis au moins 6 sem.?
                            &nbsp;'.$infection96.'<br>
                            - PCR à 6 semaines:
                            &nbsp;'.$infection97.'&nbsp;(+),&nbsp;'.$infection98.'&nbsp;(-),&nbsp;'.$infection99.'&nbsp; Non disponible <br>
                            - PCR de confirmation:
                            &nbsp;'.$infection100.'&nbsp;(+),&nbsp;'.$infection101.'&nbsp;(-),'.$infection102.' Non disponible <br>
                            - Sérologie de la mère: 
                            &nbsp;'.$infection103.'&nbsp;(+),&nbsp;'.$infection104.'&nbsp;(-), '.$infection105.' Non disponible <br>
                            - Sérologie du père:
                            &nbsp;'.$infection106.'&nbsp;(+),&nbsp;'.$infection107.'&nbsp;(-),&nbsp;'.$infection108.'&nbsp; Non disponible
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                            <b>Rechercher les signes du VIH symptomatique</b><br>
                            '.$infection109.'&nbsp;Pneumonie actuelle<br>
                            '.$infection110.'&nbsp;Diarrhée persistante actuelle ou dans les 3 deniers<br>
                            '.$infection111.'&nbsp;Ecoulement d\'oreille actuel ou dans le passé<br>
                            '.$infection112.'&nbsp;Malnutrition<br>
                            '.$infection113.'&nbsp;Tuberculose<br>
                            '.$infection114.'&nbsp;Ganglions sur deux aires ou plus<br>
                            '.$infection115.'&nbsp;Muguet bucal<br>
                            '.$infection116.'&nbsp;Gonflement des parotides
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            '.$infection117.'&nbsp;Infection VIH confirmée<br>
                            '.$infection118.'&nbsp;Infection VIH Possible et/ou exposition au VIH<br>
                            '.$infection217.'&nbsp;Infection VIH Probable<br>
                            '.$infection119.'&nbsp;Pas d\'infection à VIH
                        </td>
                        <td>
                            &nbsp;'.$infection120.'&nbsp;Contact avec TPB+<br>
                            &nbsp;'.$infection121.'&nbsp;Toux depuis 14 jours ou plus<br>
                            &nbsp;'.$infection122.'&nbsp;Fièvre depuis 14 jours ou plus<br>
                            &nbsp;'.$infection123.'&nbsp;Perte de poids ou de gain ponderale<br>
                            <b>->Risque de TB:&nbsp;'.$infection124.'</b>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                            &nbsp;'.$infection125.'&nbsp;Toux depuis 14 jours ou plus malgré traitement<br>
                            Amoxicilline pdt 5 jrs<br>
                            '.$infection126.'&nbsp;Fièvre depuis 14 jours ou plus malgré le traitement<br>
                            Amoxy pdt 5 jrs, GE(-) et absence d\'autres causes<br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                            - Microscopie, Culture ou Genexpert:
                            &nbsp;'.$infection127.'<br>
                            - RX Thorax Suggestive:
                            &nbsp;'.$infection128.'&nbsp;(+),&nbsp;'.$infection129.'&nbsp;(-),&nbsp;'.$infection130.'&nbsp;Non dispo <br>
                            - IDR &nbsp;'.$infection131.'&nbsp;(+),&nbsp;'.$infection132.'&nbsp;(-),&nbsp;'.$infection133.'&nbsp;Non disponible <br>
                            - Sérologie VIH &nbsp;'.$infection135.'&nbsp;(+),&nbsp;'.$infection136.'&nbsp;(-),&nbsp;'.$infection134.'&nbsp;Non disponible 
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            &nbsp;'.$infection137.'&nbsp;TB Pulmonaire Bactériologiquement confirmé<br>
                            &nbsp;'.$infection138.'&nbsp;TB Pulmonaire Cliniquement Diagnostiqué<br>
                            &nbsp;'.$infection139.'&nbsp;Exposition à la TB<br>
                            &nbsp;'.$infection140.'&nbsp;TB Possible<br>
                            &nbsp;'.$infection141.'&nbsp;TB peu Probable
                        </td>
                        <td>
                            &nbsp;'.$infection142.'&nbsp;BCG<br>
                            - Polio:<br>
                            &nbsp;'.$infection143.'&nbsp;0 &nbsp;'.$infection144.'&nbsp;1 &nbsp;'.$infection145.'&nbsp;2 &nbsp;'.$infection146.'&nbsp;3 <br>
                            - Pentavalent:<br>
                            &nbsp;'.$infection147.'&nbsp;1 &nbsp;'.$infection148.'&nbsp;2 &nbsp;'.$infection149.'&nbsp;3<br>
                            - Rotavirus:<br>
                            &nbsp;'.$infection150.'&nbsp; 1 &nbsp;'.$infection151.'&nbsp;2<br>
                            - PCV:<br>
                            &nbsp;'.$infection152.'&nbsp; 1 &nbsp;'.$infection153.'&nbsp;2 &nbsp;'.$infection154.'&nbsp; 3<br>
                            - Anti Rougeole et Rubéole:<br>
                            &nbsp;'.$infection155.'&nbsp;9 mois &nbsp;'.$infection156.'&nbsp;15 mois<br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                            &nbsp;'.$infection157.'&nbsp;Vaccins à administrer ce jour:<br>&nbsp;<u><b>'.$infection158.'</b></u>&nbsp;
                        </td>
                        <td>
                            -Vit A reçu au cours <br> des 6 derniers mois<br>
                            &nbsp;'.$infection159.'&nbsp;Oui &nbsp;'.$infection160.'&nbsp;No &nbsp;'.$infection161.'&nbsp;N/A<br><br>
                            - Mebendazole/ Albendazole<br> reçu au cours<br>des 6 derniers mois<br>
                            &nbsp;'.$infection162.'&nbsp;Oui &nbsp;'.$infection163.'&nbsp;No &nbsp;'.$infection164.'&nbsp;N/A<br><br><br><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                            &nbsp;'.$infection165.'&nbsp;Vitamine A à administrer ce jour:<br>&nbsp;<u><b>'.$infection166.'</u></b>&nbsp;<br>
                            &nbsp;'.$infection167.'&nbsp;Déparasitage à administrer <br>ce jour:&nbsp;<u><b>'.$infection168.'</u></b>&nbsp;<br>
                        </td>
                        <td>
                            -Allaitement au sein:
                            &nbsp;'.$infection169.'<br>
                            Si oui, la nuit?
                            &nbsp;'.$infection170.'<br>
                            Nbre de fois en 24h:<u><b>&nbsp;'.$infection171.'</b></u><br>
                            - Autres aliments et liquides:<br>
                            &nbsp;'.$infection172.'<br> -Si oui lesquels?
                            <u><b>&nbsp;'.$infection173.'</b></u><br>
                            Nbre de fois en 24h:<u><b>&nbsp;'.$infection174.'</b></u><br>
                            - Si malnutrition, quantité<br> par repas<u><b>&nbsp;'.$infection175.'</b></u><br>
                            - Qui fait manger l\'enfant?<u><b>&nbsp;'.$infection176.'</b></u><br>
                            -Comment?
                            <u><b>&nbsp;'.$infection177.'</b></u><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                            '.$infection178.'&nbsp;Problème d\'alimentation<br>
                            '.$infection179.'&nbsp;Pas de Problème d\'alimentation
                        </td>
                        <td>
                            '.$infection180.'&nbsp;Eruption cutanée<br> non spécifique<br>
                            '.$infection395.'&nbsp;Infection cutanée Gale<br>
                            '.$infection181.'&nbsp;Infections cutanées Mycoses<br> Superficielles<br>
                            '.$infection182.'&nbsp;Infections cutanées autres<br>
                            '.$infection183.'&nbsp;Parassitoses intestinales<br> Méningite presumee<br>
                            '.$infection184.'&nbsp;Infections des dents et des<br> gencives<br>
                            '.$infection185.'&nbsp;Infections des voies urinaires<br>
                            '.$infection186.'&nbsp;Intoxications alimentaires<br>
                            '.$infection187.'&nbsp;Fractures<br>
                            '.$infection188.'&nbsp;Traumatismes physiques,<br>autres que les Fractures<br>
                            '.$infection189.'&nbsp;Autre problemes & préciser<br>

                        </td>
                        <td>'.$med.'</td>
                        <td>
                            '.$infection190.'&nbsp;Allaitement<br>
                            '.$infection191.'&nbsp;Chauffer l\'enfant<br>
                            '.$infection192.'&nbsp;Espacement des naissances<br>
                            '.$infection193.'&nbsp;Conseils sur l\'alimentation<br>
                            '.$infection194.'&nbsp;Position au sein traitement à <br>domicile
                        </td>
                        <td>
                            '.$infection195.'&nbsp;Est incapable de<br>
                            '.$infection196.'&nbsp;Devient plus malade<br>
                            '.$infection197.'&nbsp;Dèveloppe de la<br>
                            '.$infection198.'&nbsp;Respiration rapid<br>
                            '.$infection199.'&nbsp;Respiration difficile<br>
                            '.$infection200.'&nbsp;Sang dans les selles<br>
                            '.$infection201.'&nbsp;Boit difficilement
                        </td>
                        <td></td>
                        <td> 
                        Fait le:<u><b>&nbsp;'.$infection203.'</b></u><br>
                        <b>-Résultat:<br>&nbsp;</b>
                        '.$infection204.'&nbsp;Amélioré<br>
                        '.$infection205.'&nbsp;Détérioré<br>
                        '.$infection206.'&nbsp;Stationnaire<br>
                        '.$infection207.'&nbsp;Non documenté<br>
                        '.$infection208.'&nbsp;Décédé<br>
                        <b>-Conduite à tenir:</b><br>
                        <u><b>&nbsp;'.$infection209.'&nbsp;</b></u>
                        </td>
                        <td style="text-align: center;font-size:8px;"><br><br><br><b>'.$fullname.'</b><br><br>'.$signature.'</td>
                    </tr>
                ';

            }
        }
    }
    return $output;

}

$connect = mysqli_connect("localhost","root","raymond1","rugarama");
        $query = "SELECT DISTINCT page FROM evaluations ORDER BY page ASC";
        $result = mysqli_query($connect,$query);
        while ($row = mysqli_fetch_array($result)) {            
            $page=$row['page'];
$content='';
$content.='
<table border="1">
<tr bgcolor="#E5E5E5" >
    <th colspan="4" style="height:12px;width: 44.4%;text-align: left;">EVALUATION (Cochez le signe présent, écriver si nécessaire) et CLASSIFICATION</th>
    <th rowspan="2" style="width: 9.6%;text-align: center;">Evaluer l\'alimentation<br>(enfant moin de 2 ans ou si malnutrition)</th>
    <th rowspan="2">Autres problemes</th>
    <th style="width: 7%;text-align: center;">Traitement reçu </th>
    <th rowspan="2" style="width: 8%;text-align: center;">Conseils à la mère ou au tuteur</th>
    <th rowspan="2" style="width: 6.1%;text-align: center;">Quand revenir immédiatement</th>
    <th rowspan="2" style="width: 5.3%;text-align: center;">Référé à</th>
    <th rowspan="2" style="width: 5%;text-align: center;">SUIVI</th>
    <th rowspan="2" style="width: 7%;text-align: center;">Nom, Prenom et Signature du Prestataire</th>
</tr>
<tr bgcolor="#E5E5E5">
    <th style="height:10px;width: 14.4%;text-align: center;">Infection à VIH</th>
    <th style="width: 13.5%;text-align: center;">Risque de TB</th>
    <th style="width: 7.9%;text-align: center;">Etat vaccinal</th>
    <th style="width: 8.6%;text-align: center;">Vitamine A et Déparasitage</th>
    <th style="text-align: center;">Médicaments reçus/dose(Qté, #fois/jr et # de jrs)</th>
</tr>

';

$content .=LoadVerso($page);
$content .='</table>';

$pdf->writeHTML($content);}


//Close and output PDF document
$pdf->Output('Registre_verso.pdf', 'I');

//============================================================+
// END OF FILE
//============================================================+