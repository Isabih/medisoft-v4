<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
?>
<?php
error_reporting(1|0);
// Include the main TCPDF library (search for installation path).
require_once('config/tcpdf_config_red.php');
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
$pdf->SetFont('helvetica', '', 10);

// add a page
$pdf->AddPage();

// $pdf->Write(0, 'REGISTRE DES ENFANTS AGE DE 2 MOIS ET PLUS', '', 0, 'R', true, 0, true, false, 10);

$pdf->SetFont('helvetica', '', 5);

// -----------------------------------------------------------------------------

    // Load table data from database
    function LoadRecto() {
        $mon=$_POST['periode'];
        $output = '';
        $connect = mysqli_connect("localhost","root","raymond1","remerakgl");
        $i=0;
        $c=0;
        // $query14 = "SELECT DISTINCT evaluations_red.date FROM evaluations_red WHERE EXTRACT(MONTH FROM date)=$mon ORDER BY evaluations_red.date ASC ";
        $query14 = "SELECT DISTINCT evaluations_red.date FROM evaluations_red WHERE date LIKE '%$mon%' ORDER BY evaluations_red.date ASC ";
        $result14 = mysqli_query($connect,$query14);
        while ($row14 = mysqli_fetch_array($result14)) {    
            $date=$row14['date'];
            $query22 = "SELECT DISTINCT evaluations_red.client_id,beneficiary,chef,age,sex,sector,cellule,village,datediff(evaluations_red.date,age) AS old FROM clients,evaluations_red WHERE evaluations_red.client_id=clients.client_id AND evaluations_red.date='$date' ORDER BY evaluations_red.id ASC";             
                $result22 = mysqli_query($connect,$query22);
                while ($row2 = mysqli_fetch_array($result22)) {
                        $i++;                    
                        $c++;
                        $agee=$row2['age'];
                        $age=$row2['old'];
                        $sex=$row2['sex'];
                        $sect=$row2['sector'];
                        $code=$row2['client_id']; 
                        $year=strtotime(date('Y-m-d'));
                        $que22 = "SELECT section FROM sector WHERE sector_code=$sect";             
                        $res22 = mysqli_query($connect,$que22);
                        while ($rw2 = mysqli_fetch_array($res22)) {                                
                                $sector=$rw2['section'];
                        }
                    //-----------Poids------------------
                    $query3 = "SELECT value FROM evaluations_red WHERE pcmid=218 AND evaluations_red.date='$date' AND client_id=$code";
                    $result3 = mysqli_query($connect,$query3);
                    while ($row3 = mysqli_fetch_array($result3)) {
                        $Poids=$row3['value'];
                    }
                    //-----------Taille------------------
                    $query3 = "SELECT value FROM evaluations_red WHERE pcmid=211 AND evaluations_red.date='$date' AND client_id=$code";
                    $result3 = mysqli_query($connect,$query3);
                    while ($row3 = mysqli_fetch_array($result3)) {
                        $Taille=$row3['value'];
                    }

                    //-----------Temperature--------------
                    $query3 = "SELECT value FROM evaluations_red WHERE pcmid=219 AND evaluations_red.date='$date' AND client_id=$code";
                    $result3 = mysqli_query($connect,$query3);
                    while ($row3 = mysqli_fetch_array($result3)) {
                        $Temperature=$row3['value'];
                    }

                    //------------------NC----------------
                    $NC='';
                    $query3 = "SELECT value FROM evaluations_red WHERE pcmid=220 AND evaluations_red.date='$date' AND client_id=$code";
                    $result3 = mysqli_query($connect,$query3);
                    // while ($row3 = mysqli_fetch_array($result3)) {
                    if($qry_ret=mysqli_num_rows($result3)>0){ 
                        $NC='<span style="font-family:zapfdingbats;">3</span>';
                    }                    
                    
                    //------------------AC----------------
                    $AC='';
                    $query3 = "SELECT pcmid FROM evaluations_red WHERE pcmid=221 AND evaluations_red.date='$date' AND client_id=$code";
                    $result3 = mysqli_query($connect,$query3);
                    if($qry_ret=mysqli_num_rows($result3)>0){ 
                        $AC='<span style="font-family:zapfdingbats;">3</span>';
                    }

                    //-------------Plaintes---------------
                    $query3 = "SELECT comment FROM evaluations_red WHERE pcmid=222 AND evaluations_red.date='$date' AND client_id=$code";
                    $result3 = mysqli_query($connect,$query3);
                    while ($row3 = mysqli_fetch_array($result3)) {
                        $Plaintes=$row3['comment'];
                    }                    
                    
                    //-------Signes Generaux de danger-----
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=223";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg223='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $pibmg223='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }
                    //============================================
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=224";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg224='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $pibmg224='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }
                    //============================================
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=225";
                    $retval_select = mysqli_query($connect,$select);
                    while ($row3 = mysqli_fetch_array($retval_select)) {                        
                        $pibmg225=$row3['value'];
                    }    
                    //============================================
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=226";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg226='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $pibmg226='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }
                        
                    //============================================
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=227";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg227='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $pibmg227='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }    
                    //============================================
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=228";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg228='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $pibmg228='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }    
                    //==================================================
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=229";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg229='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $pibmg229='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }  
                    //==================================================     
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=230";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg230='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $pibmg230='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }                         
                        
                    //==================================================     
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=231";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg231='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $pibmg231='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }                     
                        
                    //==================================================     
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=232";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg232='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $pibmg232='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }  
                        
                    //==================================================     
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=233";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg233='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $pibmg233='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }  
                        
                    //==================================================     
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=234";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg234='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $pibmg234='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }    
                        
                    //==================================================     
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=235";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg235='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $pibmg235='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }     
                        
                    //==================================================     
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=236";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg236='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $pibmg236='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }  
                        
                    //==================================================     
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=237";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg237='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $pibmg237='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }  

                    //==================================================     
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=238";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg238='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $pibmg238='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }  

                    //==================================================     
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=239";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg239='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $pibmg239='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }  

                    //--------------------Diarrhée-------------------------
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=240";
                    $retval_select = mysqli_query($connect,$select);
                    if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                        $diarhe240='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />&nbsp;Oui &nbsp;&nbsp;<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />&nbsp;No';
                    }
                    else{
                        $diarhe240='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />&nbsp;Oui &nbsp;&nbsp;<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />&nbsp;No';
                    }  

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=241";
                    $retval_select = mysqli_query($connect,$select);
                    while ($row3 = mysqli_fetch_array($retval_select)) {                        
                        $diarhe241=$row3['value'];
                    }       

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=242";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe242='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $diarhe242='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=243";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe243='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $diarhe243='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=244";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe244='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $diarhe244='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=245";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe245='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $diarhe245='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=246";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe246='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $diarhe246='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=247";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe247='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $diarhe247='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=248";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe248='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $diarhe248='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=249";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe249='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $diarhe249='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=250";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe250='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $diarhe250='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=251";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe251='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $diarhe251='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=252";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe252='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $diarhe252='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=253";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe253='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $diarhe253='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=254";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe254='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $diarhe254='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }                                             
                        
                    //--------------------PAIP---------------------------------    

                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=255";
                    $retval_select = mysqli_query($connect,$select);
                    while ($row3 = mysqli_fetch_array($retval_select)) {                        
                        $paip255=$row3['value'];
                    } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=256";
                    $retval_select = mysqli_query($connect,$select);
                    if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                        $paip256='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                    }
                    else{
                        $paip256='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                    } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=257";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip257='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $paip257='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=258";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip258='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $paip258='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=259";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip259='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $paip259='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=260";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip260='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $paip260='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }
                                            
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=261";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip261='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $paip261='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=262";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip262='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $paip262='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=263";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip263='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $paip263='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=264";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip264='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $paip264='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=265";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip265='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $paip265='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=266";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip266='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $paip266='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=267";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip267='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }else{
                            $paip267='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }                        
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=268";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip268='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }else{
                            $paip268='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=269";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip269='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }else{
                            $paip269='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=270";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip270='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }else{
                            $paip270='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }                         
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=271";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip271='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }else{
                            $paip271='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }  
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=272";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip272='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }else{
                            $paip272='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }   
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=273";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vih273='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $vih273='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }                         

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=274";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vih274='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $vih274='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=275";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vih275='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $vih275='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }  
                        
                     //==========================================================    
                     $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=276";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $vih276='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                         }
                         else{
                             $vih276='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                         }                        

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=277";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vih277='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $vih277='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=278";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vih278='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $vih278='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=279";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vih279='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $vih279='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=280";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vih280='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $vih280='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=281";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vih281='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $vih281='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 

                    //---------------- EV -----------------------
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=282";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $bcg282='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $bcg282='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 

                    //==========================================================
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=283";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $po283='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $po283='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=284";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $po284='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $po284='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=285";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $ptv285='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $ptv285='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=286";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pcv286='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $pcv286='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=287";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rtv287='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $rtv287='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=288";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vpaj288='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $vpaj288='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 
                        
                    //========================================================== 
                    $ap289='';   
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=289";
                    $retval_select = mysqli_query($connect,$select);
                        while ($row3 = mysqli_fetch_array($retval_select)) {                        
                            $ap289=$row3['comment'];
                        }                         
                        
                    //===================== CM ===========================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=290";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $cm290='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $cm290='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=291";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $cm291='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $cm291='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }                         


                    //------------------------------------------------------
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=292";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $cm292='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $cm292='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }       
                        
                    //------------------------------------------------------
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=396";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $cm396='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $cm396='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }       
                        
                    //========================== QRI =============================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=293";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $qri293='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $qri293='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=294";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $qri294='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $qri294='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=295";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $qri295='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $qri295='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=296";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $qri296='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $qri296='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }                         
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=297";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $qri297='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $qri297='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=298";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $qri298='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $qri298='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        } 

                    //---------------Ref--------------------
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=299";
                    $retval_select = mysqli_query($connect,$select);
                        while ($row3 = mysqli_fetch_array($retval_select)) {                        
                            $ref299=$row3['comment'];
                        }      
                    
                    //===================== SUIVI =====================================    
                    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=300";
                    $retval_select = mysqli_query($connect,$select);
                        while ($row3 = mysqli_fetch_array($retval_select)) {                        
                            $suivi300=$row3['comment'];
                        }    
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=301";
                    $retval_select = mysqli_query($connect,$select);
                        while ($row3 = mysqli_fetch_array($retval_select)) {                        
                            $suivi301=$row3['comment'];
                        }  
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=302";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $suivi302='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $suivi302='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }  
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=303";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $suivi303='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $suivi303='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=304";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $suivi304='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $suivi304='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=305";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $suivi305='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $suivi305='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
                        }  
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=306";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $suivi306='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot62.png" />';
                        }
                        else{
                            $suivi306='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot63.png" />';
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
                    $os = "SELECT * FROM sugestion WHERE client_id='$code' AND date='$date'";
                    $rtval1 = mysqli_query($connect,$os);
                    if(! $rtval1 ){ die('Could not get data: ' . mysqli_error($connect)); }    
                    while($rwp = mysqli_fetch_array($rtval1, MYSQLI_ASSOC))
                    { $ii++;$psol=$rwp['description']; //}
                    $med.= '<span style=" border-bottom:0px solid #000;">'.$ii.'-';
                    $med.='<b><font color="green">'.$psol.'</font></b><br>';				 
                    $med.='</span>';
                    }
                    }
                    }  

                    //====================USERNAME & SIGNATURE===============================
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date'";
                    $retval_select = mysqli_query($connect,$select);
                    while($ro = mysqli_fetch_array($retval_select, MYSQLI_ASSOC))
                       {	                           
                           $use_id=$ro['user_id'];
                   $sig = "SELECT * FROM users WHERE id='$use_id'";
                   $retval = mysqli_query($connect,$sig);
                   // if(! $retval ){ die('Could not get data: ' . mysqli_error($connect)); }              
                           while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                           {	$fullname=$row['fullname'];  }

                               $sig = "SELECT * FROM signatures WHERE client_id='$use_id'";
                               $retval = mysqli_query($connect,$sig);
                               // if(! $retval ){ die('Could not get data: ' . mysqli_error($connect)); }              
                               while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                               {	$sign=$row['signature'];
                                   $z=explode('=', $sign);
                                   $y=$z[1];
                                   $w=explode('&', $y);	
                                   $t=$w[0];
                                   $signature= '<img style="width:95px; height:49px;border:0px solid #f00; mix-blend-mode:multiply;" src="@'.base64_encode(file_get_contents($t)).'"/>';
                               }                              
                       }

                    //-----------Autre-Probleme------------------
                    $z=0;
                    $act='';
                    $query3 = "SELECT * FROM orders,acts WHERE orders.type = 'soins' AND client_id=$code AND orders.date='$date' AND acts.act_id=orders.item";
                    $result3 = mysqli_query($connect,$query3);
                    while ($row3 = mysqli_fetch_array($result3)) {
                        $acti=$row3['act'];
                        $z++;
                        $act.= '<span style=" border-bottom:0px solid #000;">'.$z.'-'.$acti.'<br></span>';                       
                    }

                        $h=0;
                        $hosp='';
                        $query31 = "SELECT * FROM orders,acts WHERE orders.type = 'hospitalisation' AND client_id=$code AND orders.date='$date' AND acts.act_id=orders.item";
                    $result31 = mysqli_query($connect,$query31);
                    while ($row31 = mysqli_fetch_array($result31)) {
                        $hospi=$row31['act'];
                        $h++;
                        $hosp.= '<span style=" border-bottom:0px solid #000;">'.$h.'-'.$hospi.'<br></span>';                       
                    }

                    $lab='';
                    $l=0;
                    $query31 = "SELECT * FROM orders,acts WHERE orders.type = 'laboratoire' AND client_id=$code AND orders.date='$date' AND acts.act_id=orders.item";
                    $result31 = mysqli_query($connect,$query31);
                    while ($row31 = mysqli_fetch_array($result31)) {
                        $labid=$row31['act_id'];
                        $labo=$row31['act'];
                        $qery31 = "SELECT * FROM lab_results WHERE lab_results.client_id=$code AND lab_results.date='$date' AND lab_results.exam_id=$labid";
                        $result1 = mysqli_query($connect,$qery31);
                        while ($row31 = mysqli_fetch_array($result1)) {
                            $res=$row31['pos_neg_result'];
                            $comment=$row31['comment'];
                            $l++;
                                if($res==1){$resu='<font color="red">Positive</font>';}
                                if($res==2){$resu='<font color="blue">'.$comment.'</font>';}                            
                                if($res==3){$resu='<font color="green">Negative</font>';}
                                if($res==4){$resu='<font color="black">Not Done</font>';}                                
                                    $lab.= '<span style=" border-bottom:0px solid #000;">'.$l.'-'.$labo.'<b>('.$resu.')</b><br></span>';
                                    // $lab.='<b>('.$resu.')</b><br>';				 
                                    // $lab.='</span>';
                            }
                    }                                   

                if($c==5){
                    $output.='<br><br>
                <tr bgcolor="#E5E5E5">
                    <th rowspan="4" style="width: 1.8%;text-align: center;"><center><div style="border-bottom:1px solid #000;margin-bottom:1px;text-align:center;">Date</div>No <br>d\'ordre</center></th>
                    <th colspan="1" rowspan="1" style="width: 6.7%;text-align: center;">Non Enfant</th>
                    <th colspan="1" rowspan="1" style="width: 2.1%;text-align: center;">Age en mois</th>
                    <th colspan="1" rowspan="1" style="width: 1.8%;text-align: center;">Poids</th>
                    <th rowspan="4" style="width: 1.3%;text-align: center;"> <center><br><br>NC</center></th>
                    <th rowspan="4" style="width: 1.3%;text-align: center;"> <center><br><br>AC</center></th>
                    <th rowspan="4" style="width: 5.4%;text-align: center;"> <center><br><br>Problèmes de l\'enfant</center></th>
                    <th colspan="5" rowspan="2" style="width: 34%;text-align: center;">EVALUATION (Cochez le signe présent, écriver si nécessaire) et CLASSIFICATION <br> Si le signe est présent, cochez la case!</th>
                    <th rowspan="4" style="width: 3.8%;text-align: center;">Etat vaccinal à jour</th>
                    <th rowspan="4" style="width: 5.8%;text-align: center;">Autres problèmes</th>
                    <th rowspan="2" style="width: 5.8%;text-align: center;">Traitement </th>
                    <th rowspan="4" style="width: 5.8%;text-align: center;">Conseiller la mère</th>
                    <th rowspan="4" style="width: 5.8%;text-align: center;">Quand revenir Immédiatement</th>
                    <th rowspan="4" style="width: 3.8%;text-align: center;">Réfère à</th>
                    <th rowspan="4" colspan="2" style="width: 8.8%;text-align: center;">SUIVI</th>
                    <th rowspan="4" style="width: 7.8%;text-align: center;">NOM, PRENOM ET SIGNATURE DU PRESTATAIRE</th>
                </tr>
                <tr bgcolor="#E5E5E5">
                    <th colspan="1" rowspan="1">Non Parents</th>
                    <th colspan="1" rowspan="1"> </th>
                    <th colspan="1" rowspan="1"></th>
                </tr>
                <tr bgcolor="#E5E5E5">
                    <th rowspan="2">Addresse <br>(Secteur/village)</th>
                    <th rowspan="2">Sexe</th>
                    <th rowspan="2" style="text-align: center;">To</th>
                    <th colspan="" rowspan="2" style="width: 7.7%;text-align: center;height:0px;">Possibilité d\'infection Bactérienne ou maladie grave</th>
                    <th colspan="" rowspan="2" style="width: 6.4%;text-align: center;">Diarrhée</th>
                    <th colspan="2" rowspan="2" style="width: 13.2%;text-align: center;">Problème d\'alimentation et d\'insuffisance pondérale</th>
                    <th colspan="" rowspan="2" style="width: 6.7%;text-align: center;">VIH/SIDA</th>
                    <th rowspan="2" style="width: 5.8%;text-align: center;">Medicament reçu</th>    
                </tr>
                <tr bgcolor="#E5E5E5">
                </tr>';
                    $output .='
                    <tr>
                        <td style="text-align: center;" rowspan="2"><br><br><br><br><br><br><br><div style="border-bottom:1px solid #000;margin-bottom:1px;text-align:center;">'.$date.'</div><br>'.$i.'</td>
                        <td style="text-align: center;" rowspan="2"><br><br><br><br><br><br><br><br>'.$row2['beneficiary'].'<br><br><div style=" border-bottom:1px solid #000;text-align:center;"></div><br><br><br>'.$row2['chef'].'<br><br><br><div style=" border-bottom:1px solid #000;text-align:center;"></div><br><br><br>'.ucfirst(strtolower($sector)).'/'.ucfirst(strtolower($row2['cellule'])).'/'.ucfirst(strtolower($row2['village'])).'</td>
                        <td style="text-align: center;" rowspan="2"><br><br><br><br><br><br><br><br><div style=" border-bottom:1px solid #000;text-align:center;">'.round($age/30).'<br><br></div><br><br><div style=" border-bottom:1px solid #000;text-align:center;">'.$sex.'<br><br><br><br></div><br><br><br>'.$row2['client_id'].'</td>
                        <td style="text-align: center;" rowspan="2"><br><br><br><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;margin-bottom:1px;">'.$Poids.'&nbsp;Kg<br><br></div><br><br>
                            '.$Temperature.'&deg; C
                        </td>
                        <td style="text-align: center;" rowspan="2"><br><br><br><br><br><br><br><br><br><br>'.$NC.'</td>
                        <td style="text-align: center;" rowspan="2"><br><br><br><br><br><br><br><br><br><br>'.$AC.'</td>
                        <td style="text-align: center;" rowspan="2"><br><br><br><br><br><br><br><br>'.$Plaintes.'</td>
                        <td rowspan="2">
                            '.$pibmg223.' &nbsp;Incapacité de se nourrir <br>
                            '.$pibmg224.' &nbsp;Convulsion<br>
                            *Fréquence respiratoire: '.$pibmg225.' /Minute <br>
                            '.$pibmg226.' &nbsp;Respiration rapide <br>
                            '.$pibmg227.' &nbsp;Tirage sous-costal grave<br>
                            '.$pibmg228.' &nbsp;Battements des ailles du nez<br>
                            '.$pibmg229.' &nbsp;Geignements<br>
                            '.$pibmg230.' &nbsp;Fontanelle bombée<br>
                            '.$pibmg231.' &nbsp;Ecoulement du pus de l\'oreille<br>
                            '.$pibmg232.' &nbsp;Rougeur omblicale s\'étendants a la peau<br>
                            '.$pibmg233.' &nbsp;Temp  37,5oC ou  35,5oC<br>
                            '.$pibmg234.' &nbsp;Pustule cutanees nombreuse ou severes<br>
                            '.$pibmg235.' &nbsp;Léthargique ou inconsient<br>
                            '.$pibmg236.' &nbsp;Movement Inferieurs à la normale<br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            '.$pibmg237.' &nbsp;Possibilité d\'infection bactérienne
                            grave ou maladie grave<br>
                            '.$pibmg238.' &nbsp;Infection bactérienne locale<br>
                            '.$pibmg239.' &nbsp;Infection bactérienne peu probable
                        </td>
                        <td rowspan="2">
                            '.$diarhe240.'<br>
                            &nbsp;&nbsp;<u>'.$diarhe241.'</u> Jours<br>
                            '.$diarhe242.' &nbsp; Diarhée durant 14 jours ou plus<br>
                            '.$diarhe243.' &nbsp; Sang dans les selles <br>
                            '.$diarhe244.' &nbsp; Léthargique ou inconsient <br>
                            '.$diarhe245.' &nbsp; Agité et irritable <br>
                            '.$diarhe246.' &nbsp; Les yeux enfoncés <br>
                            '.$diarhe247.' &nbsp; Boit avidement <br>Pli cutane s\'efface <br>
                            '.$diarhe248.'&nbsp; Très lentement <br>
                            '.$diarhe249.' &nbsp; Lentement <br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            '.$diarhe250.' &nbsp; Déshydratation Sévère <br>
                            '.$diarhe251.' &nbsp; Signes Evident de Déshydratation <br>
                            '.$diarhe252.' &nbsp; Pas de Déshydratation <br>
                            '.$diarhe253.' &nbsp; Diarhée Persistante Grave <br>
                            '.$diarhe254.' &nbsp; Diarhée Sanglante<br>
                        </td>
                        <td >
                            &nbsp;<b>RECHERCHE LES DIFFUCULTES A SE NOURRIR</b>                                                    
                            Combien de tetees en 24h:'.$paip255.' <br>
                            '.$paip256.' &nbsp; Allaitement au sein moins de 8 fois/ jours <br>
                            '.$paip257.' &nbsp; Reçoit d\'autres aliments ou liquides <br>
                            '.$paip258.' &nbsp; Poids faible pour l\'Âge <br>
                            '.$paip259.' &nbsp; Lésions buccales (Muguet) <br><br><br><br><br><br><br>
                        </td>
                        <td >
                            '.$paip263.' Menton touche le sein<br>
                            '.$paip264.' &nbsp; Bouche gradement ouverte<br>
                            '.$paip265.' &nbsp; Lèvre inferieur éversé<br><br>vers l\'exterieur<br>
                            '.$paip266.' &nbsp; L\'aréole plus visible au dessus<br><br>
                            - Prise de sein:<br>
                            '.$paip267.' Bonne
                            '.$paip268.' Mauvaise
                            '.$paip269.' Pas du tout<br><br>
                            - Succion:<br>
                            '.$paip270.' Efficace 
                            '.$paip271.' Non-Efficace
                            '.$paip272.' Pas du tout<br><br><br>
                        </td>
                        <td rowspan="2">
                            '.$vih273.' &nbsp; PCR de confirmation positive <br>
                            '.$vih274.' &nbsp; Sérologie VIH de la mere et/ou du pere positive <br>
                            '.$vih275.' &nbsp; PCR ou Serologie du nourrison positive<br>
                            '.$vih276.' &nbsp; Sérologie des parents inconue<br>
                            '.$vih277.' &nbsp; Serologie VIH de la mere et du<br> père negative pendant la <br>grossesse ou l\'allaitement
                            <br><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            '.$vih278.' &nbsp; Inféction VIH Confirmée <br>
                            '.$vih279.' &nbsp; Inféction VIH Possible<br>
                            '.$vih280.' &nbsp; Inféction VIH Probable <br>
                            '.$vih281.' &nbsp; Inféction VIH peu Probable <br>
                        </td>
                        <td rowspan="2">
                            '.$bcg282.'&nbsp;BCG<br>
                            * Polio:<br>
                            &nbsp;'.$po283.'&nbsp;0 &nbsp;'.$po284.'&nbsp;1 <br>
                            - Pentavalent:<br>
                            &nbsp;'.$ptv285.'&nbsp;1<br>                            
                            - PCV:<br>
                            &nbsp;'.$pcv286.'&nbsp;1<br>
                            - Rotavirus:<br>
                            &nbsp;'.$rtv287.'&nbsp; 1<br><br><br><br><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            '.$vpaj288.' Vaccination pas à jour
                        </td>
                        <td rowspan="2"><br><br><br>&nbsp;'.$ap289.'<br><div style=" border-bottom:1px solid #000;"></div><br>'.$act.'<br><div style=" border-bottom:1px solid #000;"></div><br>'.$lab.'<br><div style=" border-bottom:1px solid #000;"></div><br>'.$hosp.'</td>
                        <td rowspan="2"><br><br><br><br>&nbsp;'.$med.'</td>
                        <td rowspan="2">
                            '.$cm290.' &nbsp; Allaitement<br>
                            '.$cm291.' &nbsp; Chauffer l\'enfant <br>
                            '.$cm396.' &nbsp; Espacement des naissances<br>
                            '.$cm292.' &nbsp; Conseil sur l\'alimentation, position du sein et du traitement à domicile<br> 
                        </td>
                        <td rowspan="2">
                            '.$qri293.' &nbsp; Ne s\'alimente pas bien<br>
                            '.$qri294.' &nbsp; De vient plus malade <br>
                            '.$qri295.' &nbsp; Développe de la fièvre<br>
                            '.$qri296.' &nbsp; Respire rapidement<br> 
                            '.$qri297.' &nbsp; Respire Difficilement<br> 
                            '.$qri298.' &nbsp; Sang dans les selles<br> 
                        </td>
                        <td rowspan="2"><br><br><br><br>&nbsp;'.$ref299.'</td>
                        <td rowspan="2">&nbsp;visite de suivi:<br><br> <b><u>&nbsp;'.$suivi300.'</u></b></td>
                        <td rowspan="2">
                        fait le: <br><br><b><u>&nbsp;'.$suivi301.'</u></b><br><br><br>
                            '.$suivi302.' &nbsp; Amélioré<br>
                            '.$suivi303.' &nbsp; Détélioré <br>
                            '.$suivi304.' &nbsp; Stationaire<br>
                            '.$suivi305.' &nbsp; Non documenté<br> 
                            '.$suivi306.' &nbsp; Décédé<br> 
                        </td>
                        <td rowspan="2" style="text-align:center;"><br><br><br><b>'.$fullname.'</b><br><br><br><span style="color:#f00;text-align:center;"><b>'.$code.'</b></span><br>'.$signature.'</td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            &nbsp;<br>
                            '.$paip260.' &nbsp; Possibilité d\'infection bactérienne grave ou maladie grave <br>
                            '.$paip261.' &nbsp; Problème d\'alimentation et du poids faible pour l\'Âge <br>
                            '.$paip262.' &nbsp; Pas de probléme d\'alimentation et pas de pois faible pour l\'Âge <br>
                        </td>                        
                    </tr>';
                    $c=1;
                }else{
                    $output .='
                    <tr>
                        <td style="text-align: center;" rowspan="2"><br><br><br><br><br><br><br><div style="border-bottom:1px solid #000;margin-bottom:1px;text-align:center;">'.$date.'</div><br>'.$i.'</td>
                        <td style="text-align: center;" rowspan="2"><br><br><br><br><br><br><br><br>'.$row2['beneficiary'].'<br><br><div style=" border-bottom:1px solid #000;text-align:center;"></div><br><br><br>'.$row2['chef'].'<br><br><br><div style=" border-bottom:1px solid #000;text-align:center;"></div><br><br><br>'.ucfirst(strtolower($sector)).'/'.ucfirst(strtolower($row2['cellule'])).'/'.ucfirst(strtolower($row2['village'])).'</td>
                        <td style="text-align: center;" rowspan="2"><br><br><br><br><br><br><br><br><div style=" border-bottom:1px solid #000;text-align:center;">'.round($age/30).'<br><br></div><br><br><div style=" border-bottom:1px solid #000;text-align:center;">'.$sex.'<br><br><br><br></div><br><br><br>'.$row2['client_id'].'</td>
                        <td style="text-align: center;" rowspan="2"><br><br><br><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;margin-bottom:1px;">'.$Poids.'&nbsp;Kg<br><br></div><br><br>
                            '.$Temperature.'&deg; C
                        </td>
                        <td style="text-align: center;" rowspan="2"><br><br><br><br><br><br><br><br><br><br>'.$NC.'</td>
                        <td style="text-align: center;" rowspan="2"><br><br><br><br><br><br><br><br><br><br>'.$AC.'</td>
                        <td style="text-align: center;" rowspan="2"><br><br><br><br><br><br><br><br>'.$Plaintes.'</td>
                        <td rowspan="2">
                            '.$pibmg223.' &nbsp;Incapacité de se nourrir <br>
                            '.$pibmg224.' &nbsp;Convulsion<br>
                            *Fréquence respiratoire: '.$pibmg225.' /Minute <br>
                            '.$pibmg226.' &nbsp;Respiration rapide <br>
                            '.$pibmg227.' &nbsp;Tirage sous-costal grave<br>
                            '.$pibmg228.' &nbsp;Battements des ailles du nez<br>
                            '.$pibmg229.' &nbsp;Geignements<br>
                            '.$pibmg230.' &nbsp;Fontanelle bombée<br>
                            '.$pibmg231.' &nbsp;Ecoulement du pus de l\'oreille<br>
                            '.$pibmg232.' &nbsp;Rougeur omblicale s\'étendants a la peau<br>
                            '.$pibmg233.' &nbsp;Temp  37,5oC ou  35,5oC<br>
                            '.$pibmg234.' &nbsp;Pustule cutanees nombreuse ou severes<br>
                            '.$pibmg235.' &nbsp;Léthargique ou inconsient<br>
                            '.$pibmg236.' &nbsp;Movement Inferieurs à la normale
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            '.$pibmg237.' &nbsp;Possibilité d\'infection bactérienne
                            grave ou maladie grave<br>
                            '.$pibmg238.' &nbsp;Infection bactérienne locale<br>
                            '.$pibmg239.' &nbsp;Infection bactérienne peu probable
                        </td>
                        <td rowspan="2">
                            '.$diarhe240.'<br>
                            &nbsp;&nbsp;<u>'.$diarhe241.'</u> Jours<br>
                            '.$diarhe242.' &nbsp; Diarhée durant 14 jours ou plus<br>
                            '.$diarhe243.' &nbsp; Sang dans les selles <br>
                            '.$diarhe244.' &nbsp; Léthargique ou inconsient <br>
                            '.$diarhe245.' &nbsp; Agité et irritable <br>
                            '.$diarhe246.' &nbsp; Les yeux enfoncés <br>
                            '.$diarhe247.' &nbsp; Boit avidement <br>Pli cutane s\'efface <br>
                            '.$diarhe248.'&nbsp; Très lentement <br>
                            '.$diarhe249.' &nbsp; Lentement <br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            '.$diarhe250.' &nbsp; Déshydratation Sévère <br>
                            '.$diarhe251.' &nbsp; Signes Evident de Déshydratation <br>
                            '.$diarhe252.' &nbsp; Pas de Déshydratation <br>
                            '.$diarhe253.' &nbsp; Diarhée Persistante Grave <br>
                            '.$diarhe254.' &nbsp; Diarhée Sanglante
                        </td>
                        <td >
                            &nbsp;<b>RECHERCHE LES DIFFUCULTES A SE NOURRIR</b>                                                    
                            Combien de tetees en 24h:'.$paip255.' <br>
                            '.$paip256.' &nbsp; Allaitement au sein moins de 8 fois/ jours <br>
                            '.$paip257.' &nbsp; Reçoit d\'autres aliments ou liquides <br>
                            '.$paip258.' &nbsp; Poids faible pour l\'Âge <br>
                            '.$paip259.' &nbsp; Lésions buccales (Muguet) <br><br><br><br><br><br><br>
                        </td>
                        <td >
                            '.$paip263.' Menton touche le sein<br>
                            '.$paip264.' &nbsp; Bouche gradement ouverte<br>
                            '.$paip265.' &nbsp; Lèvre inferieur éversé<br><br>vers l\'exterieur<br>
                            '.$paip266.' &nbsp; L\'aréole plus visible au dessus<br><br>
                            - Prise de sein:<br>
                            '.$paip267.' Bonne
                            '.$paip268.' Mauvaise
                            '.$paip269.' Pas du tout<br><br>
                            - Succion:<br>
                            '.$paip270.' Efficace 
                            '.$paip271.' Non-Efficace
                            '.$paip272.' Pas du tout<br><br><br>
                        </td>
                        <td rowspan="2">
                            '.$vih273.' &nbsp; PCR de confirmation positive <br>
                            '.$vih274.' &nbsp; Sérologie VIH de la mere et/ou du pere positive <br>
                            '.$vih275.' &nbsp; PCR ou Serologie du nourrison positive<br>
                            '.$vih276.' &nbsp; Sérologie des parents inconue<br>
                            '.$vih277.' &nbsp; Serologie VIH de la mere et du<br> père negative pendant la <br>grossesse ou l\'allaitement
                            <br><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            '.$vih278.' &nbsp; Inféction VIH Confirmée <br>
                            '.$vih279.' &nbsp; Inféction VIH Possible<br>
                            '.$vih280.' &nbsp; Inféction VIH Probable <br>
                            '.$vih281.' &nbsp; Inféction VIH peu Probable <br>
                        </td>
                        <td rowspan="2">
                            '.$bcg282.'&nbsp;BCG<br>
                            * Polio:<br>
                            &nbsp;'.$po283.'&nbsp;0 &nbsp;'.$po284.'&nbsp;1 <br>
                            - Pentavalent:<br>
                            &nbsp;'.$ptv285.'&nbsp;1<br>                            
                            - PCV:<br>
                            &nbsp;'.$pcv286.'&nbsp;1<br>
                            - Rotavirus:<br>
                            &nbsp;'.$rtv287.'&nbsp; 1<br><br><br><br><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            '.$vpaj288.' Vaccination pas à jour
                        </td>
                        <td rowspan="2"><br><br><br>&nbsp;'.$ap289.'<br><div style=" border-bottom:1px solid #000;"></div><br>'.$act.'<br><div style=" border-bottom:1px solid #000;"></div><br>'.$lab.'<br><div style=" border-bottom:1px solid #000;"></div><br>'.$hosp.'</td>
                        <td rowspan="2"><br><br><br><br>&nbsp;'.$med.'</td>
                        <td rowspan="2">
                            '.$cm290.' &nbsp; Allaitement<br>
                            '.$cm291.' &nbsp; Chauffer l\'enfant <br>
                            '.$cm396.' &nbsp; Espacement des naissances<br>
                            '.$cm292.' &nbsp; Conseil sur l\'alimentation, position du sein et du traitement à domicile<br> 
                        </td>
                        <td rowspan="2">
                            '.$qri293.' &nbsp; Ne s\'alimente pas bien<br>
                            '.$qri294.' &nbsp; De vient plus malade <br>
                            '.$qri295.' &nbsp; Développe de la fièvre<br>
                            '.$qri296.' &nbsp; Respire rapidement<br> 
                            '.$qri297.' &nbsp; Respire Difficilement<br> 
                            '.$qri298.' &nbsp; Sang dans les selles<br> 
                        </td>
                        <td rowspan="2"><br><br><br><br>&nbsp;'.$ref299.'</td>
                        <td rowspan="2">&nbsp;visite de suivi:<br><br> <b><u>&nbsp;'.$suivi300.'</u></b></td>
                        <td rowspan="2">
                        fait le: <br><br><b><u>&nbsp;'.$suivi301.'</u></b><br><br><br>
                            '.$suivi302.' &nbsp; Amélioré<br>
                            '.$suivi303.' &nbsp; Détélioré <br>
                            '.$suivi304.' &nbsp; Stationaire<br>
                            '.$suivi305.' &nbsp; Non documenté<br> 
                            '.$suivi306.' &nbsp; Décédé<br> 
                        </td>
                        <td rowspan="2" style="text-align:center;"><br><br><br><b>'.$fullname.'</b><br><br><br><span style="color:#f00;text-align:center;"><b>'.$code.'</b></span><br>'.$signature.'</td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            &nbsp;<br>
                            '.$paip260.' &nbsp; Possibilité d\'infection bactérienne grave ou maladie grave <br>
                            '.$paip261.' &nbsp; Problème d\'alimentation et du poids faible pour l\'Âge <br>
                            '.$paip262.' &nbsp; Pas de probléme d\'alimentation et pas de pois faible pour l\'Âge <br>
                        </td>                        
                    </tr>';
                }
                }
            }
        
        return $output;
    }


//------------------------------------------------------------------------------

$content='';
$content='
<table border="1" width="100%" style="background-color:#fbf;">
<tr bgcolor="#E5E5E5">
    <th rowspan="4" style="width: 1.8%;text-align: center;"> <center><div style="border-bottom:1px solid #000;margin-bottom:1px;text-align:center;">Date</div><br>No <br>d\'ordre</center></th>
    <th colspan="1" rowspan="1" style="width: 6.7%;text-align: center;">Non Enfant</th>
    <th colspan="1" rowspan="1" style="width: 2.1%;text-align: center;">Age en mois</th>
    <th colspan="1" rowspan="1" style="width: 1.8%;text-align: center;">Poids</th>
    <th rowspan="4" style="width: 1.3%;text-align: center;"> <center><br><br>NC</center></th>
    <th rowspan="4" style="width: 1.3%;text-align: center;"> <center><br><br>AC</center></th>
    <th rowspan="4" style="width: 5.4%;text-align: center;"> <center><br><br>Problèmes de l\'enfant</center></th>
    <th colspan="5" rowspan="2" style="width: 34%;text-align: center;">EVALUATION (Cochez le signe présent, écriver si nécessaire) et CLASSIFICATION <br> Si le signe est présent, cochez la case!</th>
    <th rowspan="4" style="width: 3.8%;text-align: center;">Etat vaccinal à jour</th>
    <th rowspan="4" style="width: 5.8%;text-align: center;">Autres problèmes</th>
    <th rowspan="2" style="width: 5.8%;text-align: center;">Traitement </th>
    <th rowspan="4" style="width: 5.8%;text-align: center;">Conseiller la mère</th>
    <th rowspan="4" style="width: 5.8%;text-align: center;">Quand revenir Immédiatement</th>
    <th rowspan="4" style="width: 3.8%;text-align: center;">Réfère à</th>
    <th rowspan="4" colspan="2" style="width: 8.8%;text-align: center;">SUIVI</th>
    <th rowspan="4" style="width: 7.8%;text-align: center;">NOM, PRENOM ET SIGNATURE DU PRESTATAIRE</th>
</tr>
<tr bgcolor="#E5E5E5">
    <th colspan="1" rowspan="1">Non Parents</th>
    <th colspan="1" rowspan="1"> </th>
    <th colspan="1" rowspan="1"></th>
</tr>
<tr bgcolor="#E5E5E5">
    <th rowspan="2">Addresse <br>(Secteur/village)</th>
    <th rowspan="2">Sexe</th>
    <th rowspan="2" style="text-align: center;">To</th>
    <th colspan="" rowspan="2" style="width: 7.7%;text-align: center;height:0px;">Possibilité d\'infection Bactérienne ou maladie grave</th>
    <th colspan="" rowspan="2" style="width: 6.4%;text-align: center;">Diarrhée</th>
    <th colspan="2" rowspan="2" style="width: 13.2%;text-align: center;">Problème d\'alimentation et d\'insuffisance pondérale</th>
    <th colspan="" rowspan="2" style="width: 6.7%;text-align: center;">VIH/SIDA</th>
    <th rowspan="2" style="width: 5.8%;text-align: center;">Medicament reçu</th>    
</tr>
<tr bgcolor="#E5E5E5">
</tr>';
$content .=LoadRecto();
$content .='</table>';

$pdf->writeHTML($content);
// }

//Close and output PDF document
$pdf->Output('Registre_RED.pdf', 'I');

//============================================================+
// END OF FILE
//============================================================+