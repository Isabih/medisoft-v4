<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
?>
<?php
error_reporting(1|0);
// Include the main TCPDF library (search for installation path).
require_once('config/tcpdf_config_yellow.php');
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

// $pdf->Write(0, 'REGISTRE DES ENFANTS AGE DE 2 MOIS ET PLUS', '', 0, 'R', true, 0, true, false, 10);

$pdf->SetFont('helvetica', '', 5);

// -----------------------------------------------------------------------------

    // Load table data from database
    function LoadRecto() {
        $mon=$_POST['periode'];
        $output = '';
        $connect = mysqli_connect("localhost","root","raymond1","gatenga");
        $i=0;
        $c=0;
        $query14 = "SELECT DISTINCT evaluations_yellow.date FROM evaluations_yellow WHERE date LIKE '%$mon%' ORDER BY evaluations_yellow.date ASC ";
        $result14 = mysqli_query($connect,$query14);
        while ($row14 = mysqli_fetch_array($result14)) {    
            $date=$row14['date'];
            $query22 = "SELECT DISTINCT evaluations_yellow.client_id,beneficiary,chef,age,sex,sector,cellule,village,datediff(evaluations_yellow.date,age) AS old FROM clients,evaluations_yellow WHERE evaluations_yellow.client_id=clients.client_id AND evaluations_yellow.date='$date' ORDER BY evaluations_yellow.id ASC";             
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
                    $query3 = "SELECT value FROM evaluations_yellow WHERE pcmid=307 AND evaluations_yellow.date='$date' AND client_id=$code";
                    $result3 = mysqli_query($connect,$query3);
                    while ($row3 = mysqli_fetch_array($result3)) {
                        $Poids=$row3['value'];
                    }                    

                    //-----------Temperature--------------
                    $query3 = "SELECT value FROM evaluations_yellow WHERE pcmid=308 AND evaluations_yellow.date='$date' AND client_id=$code";
                    $result3 = mysqli_query($connect,$query3);
                    while ($row3 = mysqli_fetch_array($result3)) {
                        $Temperature=$row3['value'];
                    }

                    //------------------NC----------------
                    // $NC='';
                    // $query3 = "SELECT value FROM evaluations_yellow WHERE pcmid=214 AND evaluations_yellow.date='$date' AND client_id=$code";
                    // $result3 = mysqli_query($connect,$query3);
                    // // while ($row3 = mysqli_fetch_array($result3)) {
                    // if($qry_ret=mysqli_num_rows($result3)>0){ 
                    //     $NC='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                    // }                    
                    
                    //------------------AC----------------
                    // $AC='';
                    // $query3 = "SELECT pcmid FROM evaluations_yellow WHERE pcmid=213 AND evaluations_yellow.date='$date' AND client_id=$code";
                    // $result3 = mysqli_query($connect,$query3);
                    // if($qry_ret=mysqli_num_rows($result3)>0){ 
                    //     $AC='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                    // }

                    //-------------Plaintes---------------
                    $query3 = "SELECT comment FROM evaluations_yellow WHERE pcmid=309 AND evaluations_yellow.date='$date' AND client_id=$code";
                    $result3 = mysqli_query($connect,$query3);
                    while ($row3 = mysqli_fetch_array($result3)) {
                        $Plaintes=$row3['comment'];
                    }                    
                    
                    //-------RMGIGB-----
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=310";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rmgigb310='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rmgigb310='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }
                    //============================================
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=311";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rmgigb311='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rmgigb311='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }
                    //============================================
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=312";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rmgigb312='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rmgigb312='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }
                    //============================================
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=313";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rmgigb313='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rmgigb313='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }
                        
                    //============================================
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=314";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rmgigb314='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rmgigb314='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }    
                    //============================================
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=314";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rmgigb314='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rmgigb314='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }  
                    //-------------Toux et/ou Difficultés Respiratoirres-------------------
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=315";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rmgigb315='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rmgigb315='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }
                    //==================================================     
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=316";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rmgigb316='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rmgigb316='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }                       
                        
                    //==================================================     
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=317";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rmgigb317='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rmgigb317='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }                       
                        
                    //==================================================     
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=318";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rmgigb318='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rmgigb318='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==================================================     
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=319";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rmgigb319='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rmgigb319='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==================================================     
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=320";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rmgigb320='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rmgigb320='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }   
                        
                    //==================================================     
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=321";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rmgigb321='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rmgigb321='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }   
                        
                    //==================================================     
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=322";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rmgigb322='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rmgigb322='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }   
                        
                    //==================================================     
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=323";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rmgigb323='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rmgigb323='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }

                    //==================================================     
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=324";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rmgigb324='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rmgigb324='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }

                    //--------------------RPP-------------------------
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=325";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rpp325='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rpp325='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }  

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=326";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rpp326='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rpp326='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }       

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=327";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rpp327='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rpp327='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=328";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rpp328='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rpp328='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=329";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rpp329='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rpp329='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=330";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rpp330='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rpp330='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //=============================RIO=============================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=331";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rio331='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rio331='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=332";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rio332='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rio332='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=333";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rio333='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rio333='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=334";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rio334='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rio334='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=335";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rio335='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rio335='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=336";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rio336='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rio336='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==========================RIN================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=337";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rin337='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rin337='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=338";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rin338='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rin338='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=339";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rin339='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rin339='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=340";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rin340='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rin340='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=341";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rin341='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rin341='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=342";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rin342='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $rin342='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //--------------------VIH---------------------------------    

                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=343";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vih343='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $vih343='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=344";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vih344='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $vih344='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=345";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vih345='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $vih345='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=346";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vih346='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $vih346='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=347";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vih347='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $vih347='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=348";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vih348='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $vih348='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=349";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vih349='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $vih349='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }
                        
                    //==========================DA================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=350";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $da350='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $da350='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=351";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $da351='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $da351='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=352";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $da352='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $da352='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=353";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $da353='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $da353='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=354";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $da354='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $da354='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=355";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $da355='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $da355='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=356";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $da356='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $da356='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=357";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $da357='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $da357='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=358";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $da358='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $da358='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=359";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $da359='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $da359='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=360";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $da360='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $da360='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //=========================EA=================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=361";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $ea361='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $ea361='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=362";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $ea362='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $ea362='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }                         

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=363";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $ea363='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $ea363='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=364";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $ea364='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $ea364='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }  
                        
                     //==========================================================    
                     $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=365";
                     $retval_select = mysqli_query($connect,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $ea365='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                         }
                         else{
                             $ea365='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                         }                        

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=366";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $ea366='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $ea366='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=367";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $ea367='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $ea367='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=368";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $ea368='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $ea368='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=369";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $ea369='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $ea369='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=370";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $ea370='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $ea370='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 

                    //----------------BCG -----------------------
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=371";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $bcg371='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $bcg371='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 

                    //==========================Polio================================
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=372";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $polio372='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $polio372='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }

                    //==========================VPAJ================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=373";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vpaj373='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $vpaj373='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==========================AP================================    
                    $ap374='';
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=374";
                    $retval_select = mysqli_query($connect,$select);
                        while ($row3 = mysqli_fetch_array($retval_select)) {                        
                            $ap374=$row3['comment'];
                        } 
                        
                    //==========================CM================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=375";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $cm375='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $cm375='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=376";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $cm376='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $cm376='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=377";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $cm377='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $cm377='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=378";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $cm378='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $cm378='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=379";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $cm379='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $cm379='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //===========================QRI===============================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=380";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $qri380='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $qri380='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }                         


                    //-----------------------------------------------------------
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=381";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $qri381='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $qri381='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }       
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=382";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $qri382='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $qri382='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=383";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $qri383='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $qri383='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=384";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $qri384='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $qri384='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=385";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $qri385='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $qri385='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }                         
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=386";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $qri386='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $qri386='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 

                    //-------------------------REFERENCE------------------------
                    $ref387='';
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=387";
                    $retval_select = mysqli_query($connect,$select);
                        while ($row3 = mysqli_fetch_array($retval_select)) {                        
                            $ref387=$row3['comment'];
                        }    
                    
                    //=========================SUIVI================================= 
                    $suivi388='';   
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=388";
                    $retval_select = mysqli_query($connect,$select);
                        while ($row3 = mysqli_fetch_array($retval_select)) {                        
                            $suivi388=$row3['comment'];
                        } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=389";
                    $retval_select = mysqli_query($connect,$select);
                        while ($row3 = mysqli_fetch_array($retval_select)) {                        
                            $suivi389=$row3['comment'];
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=390";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $suivi390='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $suivi390='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }                         

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=391";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $suivi391='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $suivi391='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=392";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $suivi392='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $suivi392='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }   
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=393";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $suivi393='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $suivi393='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
                        }     
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=394";
                    $retval_select = mysqli_query($connect,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $suivi394='&nbsp;<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        }
                        else{
                            $suivi394='<img width="5px;" height="5px;" style="mix-blend-mode:multiply;" src="../img/screenshot53.png" />';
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
                    //-----------Autre-Problemes------------------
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
                    $output.='                        
                        <tr bgcolor="#E5E5E5">
                            <th rowspan="3" style="width: 2.2%;text-align: center;">
                                Date
                                <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                                No de serie<br><br>
                            </th>
                            <th colspan="1" rowspan="1" style="width: 5.2%;text-align: center;">Non</th>
                            <th colspan="1" rowspan="1" style="width: 2.9%;text-align: center;">Age en jours</th>
                            <th colspan="1" rowspan="1" style="width: 2.3%;text-align: center;">Poids</th>
                            <th rowspan="3" style="width: 4.4%;text-align: center;"> <center><br><br>Plaintes actuelles</center></th>
                            <th colspan="7" rowspan="" style="width: 46.9%;text-align: center;">EVALUATION (Cochez le signe présent, écriver si nécessaire) et CLASSIFICATION <br> Si le signe est présent, cochez la case!</th>
                            <th rowspan="3" style="width: 3.1%;text-align: center;">Etat vaccinal à jour</th>
                            <th rowspan="3" style="width: 5.8%;text-align: center;">Autres problèmes</th>
                            <th rowspan="2" style="width: 5.8%;text-align: center;">Traitement </th>
                            <th rowspan="3" style="width: 5.8%;text-align: center;">Conseilller la mère</th>
                            <th rowspan="3" style="width: 5.8%;text-align: center;">Quand revenir Immédiatement</th>
                            <th rowspan="3" style="width: 3.8%;text-align: center;">Réfère à</th>
                            <th rowspan="2" colspan="2" style="width: 8.8%;text-align: center;">SUIVI</th>
                        </tr>
                        <tr bgcolor="#E5E5E5">
                            <th rowspan="2" style="text-align: center;">Addresse </th>
                            <th rowspan="2">Sexe</th>
                            <th rowspan="2" style="text-align: center;">To</th>
                            <th colspan="" rowspan="2" style="width: 7.7%;text-align: center;height:0px;">Rechercher une maladie grave</th>
                            <th colspan="" rowspan="2" style="width: 6.4%;text-align: center;">Recherche d\'une petit poids</th>
                            <th colspan="" rowspan="2" style="width: 6.4%;text-align: center;">Recherche d\'une Infection oculaire</th>
                            <th colspan="" rowspan="2" style="width: 6.4%;text-align: center;">Rechercher l\'ictère néonatal</th>
                            <th colspan="" rowspan="2" style="width: 6.4%;text-align: center;">VIH/SIDA</th>
                            <th colspan="" rowspan="2" style="width: 6.8%;text-align: center;">Diffucltès d\'alimentation</th>
                            <th colspan="" rowspan="2" style="width: 6.8%;text-align: center;">Evaluer l\'allaitement</th>
                        </tr>
                        <tr bgcolor="#E5E5E5">
                        <td>&nbsp;Medicament reçu</td>
                        <td >&nbsp;Rendez-vous de suivi (date)</td>
                        <td >&nbsp;resultats</td>
                        </tr>';
                    $output .='
                    <tr>
                        <td style="text-align: center;"><br><br><br><br><br><br><br>'.$date.'<div style=" border-bottom:1px solid #000;text-align:center;"></div><br><br>'.$i.'</td>
                        <td style="text-align: center;"><br><br><br><br><br><br><br><br>'.$row2['beneficiary'].'<br><br><div style=" border-bottom:1px solid #000;text-align:center;"></div><br><br><br>'.$row2['chef'].'<br><br><br><div style=" border-bottom:1px solid #000;text-align:center;"></div><br><br><br>'.ucfirst(strtolower($sector)).'/'.ucfirst(strtolower($row2['cellule'])).'/'.ucfirst(strtolower($row2['village'])).'</td>
                        <td style="text-align: center;"><br><br><br><br><br><br><br><br><div style=" border-bottom:1px solid #000;text-align:center;">'.round($age).'<br><br></div><br><br><div style=" border-bottom:1px solid #000;text-align:center;">'.$sex.'<br><br><br><br></div><br><br><br>'.$row2['client_id'].'</td>
                        <td style="text-align: center;"><br><br><br><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;margin-bottom:1px;">'.$Poids.'&nbsp;Kg<br><br></div><br><br>
                            '.$Temperature.'&deg; C
                        </td>
                        <td style="text-align: center;"><br><br><br><br><br><br><br><br>'.$Plaintes.'</td>
                        <td>
                            '.$rmgigb310.' &nbsp;Convulsion<br>                            
                            '.$rmgigb311.' &nbsp;Incapable de s\'alimenter <br>
                            '.$rmgigb312.' &nbsp;Respiration rapide ( 60 resp/min)<br>
                            '.$rmgigb313.' &nbsp;Tirage sous-costal grave <br>
                            '.$rmgigb314.' &nbsp;Geignement expiratoire <br>
                            '.$rmgigb315.' &nbsp;Movement si stimulation <br>
                            '.$rmgigb316.' &nbsp;Pas de mouvement même à la stimulation <br>
                            '.$rmgigb317.' &nbsp;Température &gt; 37,5<sup>o</sup>C <br>
                            '.$rmgigb318.' &nbsp;Température &lt; 35,5<sup>o</sup>C <br>
                            '.$rmgigb319.' &nbsp;Rougeur omblical s\'étendants à la peau <br>
                            '.$rmgigb320.' &nbsp;pustules cutanées <br>

                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            '.$rmgigb321.' &nbsp;Infection bactérienne grave ou maladie grave <br>
                            '.$rmgigb322.' &nbsp;Infection bactérienne locale <br>
                            '.$rmgigb323.' &nbsp;Hypothermie modérée <br>
                            '.$rmgigb324.' &nbsp;Infection bactérienne peu probable et pas d\'hypothérmie <br><br><br><br>
                       
                        </td>
                        <td><br>
                            '.$rpp325.' &nbsp; &lt; 1500g <br>
                            '.$rpp326.' entre 1500g et 2500g<br>
                            '.$rpp327.' &nbsp; &gt; 2500g <br><br><br><br><br><br><br><br><br><br><br><br>

                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            '.$rpp328.' &nbsp;Trés Petit Poids <br>
                            '.$rpp329.' &nbsp; Petit Poids <br>
                            '.$rpp330.' &nbsp; Pas de Petit Poids
                        </td>
                        <td>
                            '.$rio331.' &nbsp;Yeux anflés <br>
                            '.$rio332.' &nbsp;Yeux pulerents <br>
                            '.$rio333.' &nbsp;Pas d\'Yeux enflés ni pulurents <br><br><br><br><br><br><br><br><br><br><br>

                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            '.$rio334.' &nbsp;Gonococcie Oculaire Probable <br>
                            '.$rio335.' &nbsp;Conjoctivite <br>
                            '.$rio336.' &nbsp;Pas d\'infection occulaire <br>
                        </td>
                        <td>
                            Quand la jaunisse a-t-elle apparu? <br>
                            '.$rin337.' &nbsp; &lt; 24h de vie <br>
                            '.$rin338.' &nbsp; &gt; 24h de vie <br>
                            '.$rin339.' &nbsp;mains & pieds <br><br><br><br><br><br><br><br><br><br>
                            
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            '.$rin340.' &nbsp;Ictère grave <br>
                            '.$rin341.' &nbsp;Ictère <br>
                            '.$rin342.' &nbsp;Pas d\'Ictère <br>
                        </td>
                        <td>
                            '.$vih343.' &nbsp;Mère et/ou Père séropositif <br>
                            '.$vih344.' &nbsp;Sérologie des 2 parents inconue <br>
                            '.$vih345.' &nbsp;Un parent séronégatif, l\'autre Inconnu <br>
                            '.$vih346.' &nbsp;Sérologie des 2 parents négative <br><br><br><br><br><br><br>

                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            '.$vih347.' &nbsp;Transmission VIH Possible <br>
                            '.$vih348.' &nbsp;Transmisssion VIH Probable <br>
                            '.$vih349.' &nbsp;Transmission VIH Peu Probable <br>
                        </td>
                        <td>
                            '.$da350.' &nbsp;Incapable de se nourrir <br>
                            '.$da351.' &nbsp;Incapable de têter <br>
                            '.$da352.' &nbsp;Mauvaise prise de sein <br>
                            '.$da353.' &nbsp;Pas de succion <br>
                            '.$da354.' &nbsp;Succion non efficace <br>
                            '.$da355.' &nbsp;Reçoit d\'autres aliments ou liquides Observer dans la bouche <br>
                            '.$da356.' &nbsp;Muguet <br>
                            '.$da357.' &nbsp;Malformation au niveau dela bouche (bec de lièvre,...) <br><br><br><br>
                            
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            '.$da358.' &nbsp;Maladie ou infection bactérienne grave <br>
                            '.$da359.' &nbsp;Problème d\'alimentation <br>
                            '.$da360.' &nbsp;Pas de problème d\'alimentation <br>
                        </td>
                        <td>
                            '.$ea361.' &nbsp;Le menton touche le sein<br>
                            '.$ea362.' &nbsp;La bouche grandement ouverte<br>
                            '.$ea363.' &nbsp;Lèvre inferieur éversé<br><br>
                            vers l\'exterieur<br>
                            '.$ea364.' &nbsp; L\'aréole plus visible au dessus<br><br><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            - Prise de sein:<br>
                            '.$ea365.' Bonne
                            '.$ea366.' Mauvaise
                            '.$ea367.' Pas du tout<br><br>
                            - Succion:<br>
                            '.$ea368.' Efficace 
                            '.$ea369.' Non-Efficace
                            '.$ea370.' Pas du tout<br><br>
                        </td>
                        <td>
                            '.$bcg371.'&nbsp;BCG<br>
                            * Polio:<br>
                            &nbsp;'.$polio372.'&nbsp;0 <br><br><br><br><br><br><br><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            '.$vpaj373.'Vaccination pas à jour
                        </td>
                        <td ><br><br><br>&nbsp;'.$ap374.'<br><div style=" border-bottom:1px solid #000;"></div><br>'.$act.'<br><div style=" border-bottom:1px solid #000;"></div><br>'.$lab.'<br><div style=" border-bottom:1px solid #000;"></div><br>'.$hosp.'</td>
                        <td ><br><br><br>&nbsp;'.$med.'</td>
                        <td >
                            '.$cm375.' &nbsp; Allaitement<br>
                            '.$cm376.' &nbsp; Garde le nouveau-é à <br>
                            '.$cm377.' &nbsp; Espacement des naissances <br>
                            '.$cm378.' &nbsp; Soins du nouveau-né à domicile<br>
                            '.$cm379.' &nbsp; Quand revenir<br> 
                        </td>
                        <td >                            
                            '.$qri380.' &nbsp; S\'alimente difficilement<br>
                            '.$qri381.' &nbsp; Devient plus malade<br>
                            '.$qri382.' &nbsp; Dèveloppe de la fièvre<br>
                            '.$qri383.' &nbsp; Respire rapidement<br> 
                            '.$qri384.' &nbsp; Respire Léthargique<br> 
                            '.$qri385.' &nbsp; Respiration difficile<br> 
                            '.$qri386.' &nbsp; L\'abdomen semble froid<br> 
                        </td>
                        <td ><br><br><br>&nbsp;'.$ref387.'</td>
                        <td ><br><br><br>&nbsp;'.$suivi388.'</td>
                        <td ><br>
                            Fait le <br>(date): <u><b>'.$suivi389.'</b></u><br><br><br>                         
                            '.$suivi390.' &nbsp; Amélioré<br>
                            '.$suivi391.' &nbsp; Détélioré <br>
                            '.$suivi392.' &nbsp; Stationaire<br>
                            '.$suivi393.' &nbsp; Non documenté<br> 
                            '.$suivi394.' &nbsp; Décédé<br> 
                        </td>
                    </tr>';
                    $c=1;
                }else{
                    $output .='
                    <tr>
                        <td style="text-align: center;"><br><br><br><br><br><br><br>'.$date.'<div style=" border-bottom:1px solid #000;text-align:center;"></div><br><br>'.$i.'</td>
                        <td style="text-align: center;"><br><br><br><br><br><br><br><br>'.$row2['beneficiary'].'<br><br><div style=" border-bottom:1px solid #000;text-align:center;"></div><br><br><br>'.$row2['chef'].'<br><br><br><div style=" border-bottom:1px solid #000;text-align:center;"></div><br><br><br>'.ucfirst(strtolower($sector)).'/'.ucfirst(strtolower($row2['cellule'])).'/'.ucfirst(strtolower($row2['village'])).'</td>
                        <td style="text-align: center;"><br><br><br><br><br><br><br><br><div style=" border-bottom:1px solid #000;text-align:center;">'.round($age).'<br><br></div><br><br><div style=" border-bottom:1px solid #000;text-align:center;">'.$sex.'<br><br><br><br></div><br><br><br>'.$row2['client_id'].'</td>
                        <td style="text-align: center;"><br><br><br><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;margin-bottom:1px;">'.$Poids.'&nbsp;Kg<br><br></div><br><br>
                            '.$Temperature.'&deg; C
                        </td>
                        <td style="text-align: center;"><br><br><br><br><br><br><br><br>'.$Plaintes.'</td>
                        <td>
                            '.$rmgigb310.' &nbsp;Convulsion<br>                            
                            '.$rmgigb311.' &nbsp;Incapable de s\'alimenter <br>
                            '.$rmgigb312.' &nbsp;Respiration rapide ( 60 resp/min)<br>
                            '.$rmgigb313.' &nbsp;Tirage sous-costal grave <br>
                            '.$rmgigb314.' &nbsp;Geignement expiratoire <br>
                            '.$rmgigb315.' &nbsp;Movement si stimulation <br>
                            '.$rmgigb316.' &nbsp;Pas de mouvement même à la stimulation <br>
                            '.$rmgigb317.' &nbsp;Température &gt; 37,5<sup>o</sup>C <br>
                            '.$rmgigb318.' &nbsp;Température &lt; 35,5<sup>o</sup>C <br>
                            '.$rmgigb319.' &nbsp;Rougeur omblical s\'étendants à la peau <br>
                            '.$rmgigb320.' &nbsp;pustules cutanées <br>

                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            '.$rmgigb321.' &nbsp;Infection bactérienne grave ou maladie grave <br>
                            '.$rmgigb322.' &nbsp;Infection bactérienne locale <br>
                            '.$rmgigb323.' &nbsp;Hypothermie modérée <br>
                            '.$rmgigb324.' &nbsp;Infection bactérienne peu probable et pas d\'hypothérmie <br><br><br><br>
                       
                        </td>
                        <td><br>
                            '.$rpp325.' &nbsp; &lt; 1500g <br>
                            '.$rpp326.' entre 1500g et 2500g<br>
                            '.$rpp327.' &nbsp; &gt; 2500g <br><br><br><br><br><br><br><br><br><br><br><br>

                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            '.$rpp328.' &nbsp;Trés Petit Poids <br>
                            '.$rpp329.' &nbsp; Petit Poids <br>
                            '.$rpp330.' &nbsp; Pas de Petit Poids
                        </td>
                        <td>
                            '.$rio331.' &nbsp;Yeux anflés <br>
                            '.$rio332.' &nbsp;Yeux pulerents <br>
                            '.$rio333.' &nbsp;Pas d\'Yeux enflés ni pulurents <br><br><br><br><br><br><br><br><br><br><br>

                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            '.$rio334.' &nbsp;Gonococcie Oculaire Probable <br>
                            '.$rio335.' &nbsp;Conjoctivite <br>
                            '.$rio336.' &nbsp;Pas d\'infection occulaire <br>
                        </td>
                        <td>
                            Quand la jaunisse a-t-elle apparu? <br>
                            '.$rin337.' &nbsp; &lt; 24h de vie <br>
                            '.$rin338.' &nbsp; &gt; 24h de vie <br>
                            '.$rin339.' &nbsp;mains & pieds <br><br><br><br><br><br><br><br><br><br>
                            
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            '.$rin340.' &nbsp;Ictère grave <br>
                            '.$rin341.' &nbsp;Ictère <br>
                            '.$rin342.' &nbsp;Pas d\'Ictère <br>
                        </td>
                        <td>
                            '.$vih343.' &nbsp;Mère et/ou Père séropositif <br>
                            '.$vih344.' &nbsp;Sérologie des 2 parents inconue <br>
                            '.$vih345.' &nbsp;Un parent séronégatif, l\'autre Inconnu <br>
                            '.$vih346.' &nbsp;Sérologie des 2 parents négative <br><br><br><br><br><br><br>

                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            '.$vih347.' &nbsp;Transmission VIH Possible <br>
                            '.$vih348.' &nbsp;Transmisssion VIH Probable <br>
                            '.$vih349.' &nbsp;Transmission VIH Peu Probable <br>
                        </td>
                        <td>
                            '.$da350.' &nbsp;Incapable de se nourrir <br>
                            '.$da351.' &nbsp;Incapable de têter <br>
                            '.$da352.' &nbsp;Mauvaise prise de sein <br>
                            '.$da353.' &nbsp;Pas de succion <br>
                            '.$da354.' &nbsp;Succion non efficace <br>
                            '.$da355.' &nbsp;Reçoit d\'autres aliments ou liquides Observer dans la bouche <br>
                            '.$da356.' &nbsp;Muguet <br>
                            '.$da357.' &nbsp;Malformation au niveau dela bouche (bec de lièvre,...) <br><br><br><br>
                            
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            '.$da358.' &nbsp;Maladie ou infection bactérienne grave <br>
                            '.$da359.' &nbsp;Problème d\'alimentation <br>
                            '.$da360.' &nbsp;Pas de problème d\'alimentation <br>
                        </td>
                        <td>
                            '.$ea361.' &nbsp;Le menton touche le sein<br>
                            '.$ea362.' &nbsp;La bouche grandement ouverte<br>
                            '.$ea363.' &nbsp;Lèvre inferieur éversé<br><br>
                            vers l\'exterieur<br>
                            '.$ea364.' &nbsp; L\'aréole plus visible au dessus<br><br><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            - Prise de sein:<br>
                            '.$ea365.' Bonne
                            '.$ea366.' Mauvaise
                            '.$ea367.' Pas du tout<br><br>
                            - Succion:<br>
                            '.$ea368.' Efficace 
                            '.$ea369.' Non-Efficace
                            '.$ea370.' Pas du tout<br><br>
                        </td>
                        <td>
                            '.$bcg371.'&nbsp;BCG<br>
                            * Polio:<br>
                            &nbsp;'.$polio372.'&nbsp;0 <br><br><br><br><br><br><br><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            '.$vpaj373.'Vaccination pas à jour
                        </td>
                        <td ><br><br><br>&nbsp;'.$ap374.'<br><div style=" border-bottom:1px solid #000;"></div><br>'.$act.'<br><div style=" border-bottom:1px solid #000;"></div><br>'.$lab.'<br><div style=" border-bottom:1px solid #000;"></div><br>'.$hosp.'</td>
                        <td ><br><br><br>&nbsp;'.$med.'</td>
                        <td >
                            '.$cm375.' &nbsp; Allaitement<br>
                            '.$cm376.' &nbsp; Garde le nouveau-é à <br>
                            '.$cm377.' &nbsp; Espacement des naissances <br>
                            '.$cm378.' &nbsp; Soins du nouveau-né à domicile<br>
                            '.$cm379.' &nbsp; Quand revenir<br> 
                        </td>
                        <td >                            
                            '.$qri380.' &nbsp; S\'alimente difficilement<br>
                            '.$qri381.' &nbsp; Devient plus malade<br>
                            '.$qri382.' &nbsp; Dèveloppe de la fièvre<br>
                            '.$qri383.' &nbsp; Respire rapidement<br> 
                            '.$qri384.' &nbsp; Respire Léthargique<br> 
                            '.$qri385.' &nbsp; Respiration difficile<br> 
                            '.$qri386.' &nbsp; L\'abdomen semble froid<br> 
                        </td>
                        <td ><br><br><br>&nbsp;'.$ref387.'</td>
                        <td ><br><br><br>&nbsp;'.$suivi388.'</td>
                        <td ><br>
                            Fait le <br>(date): <u><b>'.$suivi389.'</b></u><br><br><br>                         
                            '.$suivi390.' &nbsp; Amélioré<br>
                            '.$suivi391.' &nbsp; Détélioré <br>
                            '.$suivi392.' &nbsp; Stationaire<br>
                            '.$suivi393.' &nbsp; Non documenté<br> 
                            '.$suivi394.' &nbsp; Décédé<br> 
                        </td>
                    </tr>';
                }
            }
        }

        return $output;
    }


//------------------------------------------------------------------------------

    //   $connect = mysqli_connect("localhost","root","raymond1","rugarama");
    //     $query = "SELECT DISTINCT page FROM evaluations_yellow ORDER BY page ASC";
    //     $result = mysqli_query($connect,$query);
    //     while ($row = mysqli_fetch_array($result)) {            
    //         $page=$row['page'];
$content='';
$content='
<table border="1" width="100%" style="background-color:#ffb;">
<tr bgcolor="#E5E5E5">
    <th rowspan="3" style="width: 2.2%;text-align: center;">
        Date
        <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
        No de serie<br><br>
    </th>
    <th colspan="1" rowspan="1" style="width: 5.2%;text-align: center;">Nom</th>
    <th colspan="1" rowspan="1" style="width: 2.9%;text-align: center;">Age en jours</th>
    <th colspan="1" rowspan="1" style="width: 2.3%;text-align: center;">Poids</th>
    <th rowspan="3" style="width: 4.4%;text-align: center;"> <center><br><br>Plaintes actuelles</center></th>
    <th colspan="7" rowspan="" style="width: 46.9%;text-align: center;">EVALUATION (Cochez le signe présent, écriver si nécessaire) et CLASSIFICATION <br> Si le signe est présent, cochez la case!</th>
    <th rowspan="3" style="width: 3.1%;text-align: center;">Etat vaccinal à jour</th>
    <th rowspan="3" style="width: 5.8%;text-align: center;">Autres problèmes</th>
    <th rowspan="2" style="width: 5.8%;text-align: center;">Traitement </th>
    <th rowspan="3" style="width: 5.8%;text-align: center;">Conseiller la mère</th>
    <th rowspan="3" style="width: 5.8%;text-align: center;">Quand revenir Immédiatement</th>
    <th rowspan="3" style="width: 3.8%;text-align: center;">Réfère à</th>
    <th rowspan="2" colspan="2" style="width: 8.8%;text-align: center;">SUIVI</th>
</tr>
<tr bgcolor="#E5E5E5">
    <th rowspan="2" style="text-align: center;">Addresse </th>
    <th rowspan="2">Sexe</th>
    <th rowspan="2" style="text-align: center;">To</th>
    <th colspan="" rowspan="2" style="width: 7.7%;text-align: center;height:0px;">Rechercher une maladie grave</th>
    <th colspan="" rowspan="2" style="width: 6.4%;text-align: center;">Recherche d\'une petit poids</th>
    <th colspan="" rowspan="2" style="width: 6.4%;text-align: center;">Recherche d\'une Infection oculaire</th>
    <th colspan="" rowspan="2" style="width: 6.4%;text-align: center;">Rechercher l\'ictère néonatal</th>
    <th colspan="" rowspan="2" style="width: 6.4%;text-align: center;">VIH/SIDA</th>
    <th colspan="" rowspan="2" style="width: 6.8%;text-align: center;">Diffucltès d\'alimentation</th>
    <th colspan="" rowspan="2" style="width: 6.8%;text-align: center;">Evaluer l\'allaitement</th>
</tr>
<tr bgcolor="#E5E5E5">
<td>&nbsp;Medicament reçu</td>
<td >&nbsp;Rendez-vous de suivi (date)</td>
<td >&nbsp;resultats</td>
</tr>';
// </table>';
$content .=LoadRecto();
$content .='</table>';

$pdf->writeHTML($content);
// }
// $pdf->writeHTML($content, true, false, false, false, '');

// -----------------------------------------------------------------------------




//Close and output PDF document
$pdf->Output('Registre_yellow.pdf', 'I');

//============================================================+
// END OF FILE
//============================================================+