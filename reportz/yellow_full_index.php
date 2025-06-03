<?php 
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    include '../link.php';
    $start=microtime(true);

    $cashFile = '../cache'.DIRECTORY_SEPARATOR.'yellow_full.json';
    $i=0;
    $Taille ='0';
    $suivi389 ='0';
    $query14 =$link -> query( "SELECT DISTINCT evaluations_yellow.date 
    FROM evaluations_yellow  ORDER BY evaluations_yellow.date ASC ");
    $data = array(); 
    if(file_exists($cashFile))
    {
        $fh = fopen($cashFile, 'r');
        $file_created_time = strtotime(date("H:i:s",filemtime($cashFile)));
        $current_time = strtotime(date("H:i:s"));
        $interval = abs($current_time - $file_created_time);
        $minutes = round($interval / 2);

        if($minutes>1)
        {
            fclose($fh); 
            unlink($cashFile);
        }
        else
        {
            echo file_get_contents("../cache/yellow_full.json");
        }
    }else{
        while ($row14 = $query14->fetch_assoc()) {    
            $date=$row14['date'];
            $query22 =$link -> query( "SELECT DISTINCT evaluations_yellow.client_id,beneficiary,chef,age,sex 
            FROM patients,evaluations_yellow 
            WHERE evaluations_yellow.client_id=patients.patient_id AND evaluations_yellow.date='$date'
            ORDER BY evaluations_yellow.id ASC ");             
            while ($row2 =$query22->fetch_assoc()) {
                $i++;                    
                $age=$row2['age'];
                $sex=$row2['sex'];
                $code=$row2['client_id']; 
                $bene=$row2['beneficiary']; 
                $chef=$row2['chef']; 
                $per = date("F-Y", strtotime($date));
                $year=strtotime(date('Y-m-d'));
                $agee=round(($year-strtotime($age))/60/60/24);

                //-----------Poids------------------
                $query3 =$link -> query( "SELECT value FROM evaluations_yellow WHERE pcmid=307 AND evaluations_yellow.date='$date' AND client_id=$code");
                while ($row3 = $query3->fetch_assoc()) {
                    $poids=$row3['value'];
                }
                //-----------Taille------------------
                $query3 =$link -> query( "SELECT value FROM evaluations_yellow WHERE pcmid=211 AND evaluations_yellow.date='$date' AND client_id=$code");
                while ($row3 = $query3->fetch_assoc()) {
                    $Taille =$row3['value'];
                }

                //-----------Temperature--------------
                $query3 =$link -> query( "SELECT value FROM evaluations_yellow WHERE pcmid=308 AND evaluations_yellow.date='$date' AND client_id=$code");
                while ($row3 = $query3->fetch_assoc()) {
                    $Temperature=$row3['value'];
                }

                //-------------Plaintes---------------
                $query3 =$link -> query( "SELECT comment FROM evaluations_yellow WHERE pcmid=309 AND evaluations_yellow.date='$date' AND client_id=$code");
                while ($row3 = $query3->fetch_assoc()) {
                    $Plaintes=$row3['comment'];
                }                    
                
                //-------RMGIGB-----
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=310");
                    if($select->num_rows>0){ 
                        $pdf_rmgigb310='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        $rmgigb310='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot52.png" />';
                        $ex_rmgigb310='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rmgigb310='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }
                //============================================
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=311");
                    if($select->num_rows>0){ 
                        $rmgigb311='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rmgigb311='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }
                //============================================
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=312");
                    if($select->num_rows>0){ 
                        $rmgigb312='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rmgigb312='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }
                //============================================
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=313");
                
                    if($select->num_rows>0){ 
                        $rmgigb313='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rmgigb313='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }
                    
                //============================================
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=314");
                    if($select->num_rows>0){ 
                        $rmgigb314='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rmgigb314='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }    
                //============================================
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=314");
                    if($select->num_rows>0){ 
                        $rmgigb314='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rmgigb314='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }  
                //-------------Toux et/ou Difficultes Respiratoirres-------------------
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=315");
                    if($select->num_rows>0){ 
                        $rmgigb315='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rmgigb315='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }
                //==================================================     
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=316");
                    if($select->num_rows>0){ 
                        $rmgigb316='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rmgigb316='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }                       
                    
                //==================================================     
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=317");
                    if($select->num_rows>0){ 
                        $rmgigb317='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rmgigb317='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }                       
                    
                //==================================================     
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=318");
                    if($select->num_rows>0){ 
                        $rmgigb318='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rmgigb318='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==================================================     
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=319");
                    if($select->num_rows>0){ 
                        $rmgigb319='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rmgigb319='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==================================================     
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=320");
                    if($select->num_rows>0){ 
                        $rmgigb320='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rmgigb320='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }   
                    
                //==================================================     
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=321");
                    if($select->num_rows>0){ 
                        $rmgigb321='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rmgigb321='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }   
                    
                //==================================================     
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=322");
                    if($select->num_rows>0){ 
                        $rmgigb322='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rmgigb322='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }   
                    
                //==================================================     
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=323");
                    if($select->num_rows>0){ 
                        $rmgigb323='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rmgigb323='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }

                //==================================================     
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=324");
                    if($select->num_rows>0){ 
                        $rmgigb324='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rmgigb324='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }

                //--------------------RPP-------------------------
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=325");
                    if($select->num_rows>0){ 
                        $rpp325='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rpp325='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }  

                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=326");
                    if($select->num_rows>0){ 
                        $rpp326='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rpp326='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }       

                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=327");
                    if($select->num_rows>0){ 
                        $rpp327='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rpp327='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }

                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=328");
                    if($select->num_rows>0){ 
                        $rpp328='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rpp328='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }

                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=329");
                    if($select->num_rows>0){ 
                        $rpp329='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rpp329='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=330");
                    if($select->num_rows>0){ 
                        $rpp330='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rpp330='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //=============================RIO=============================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=331");
                    if($select->num_rows>0){ 
                        $rio331='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rio331='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=332");
                    if($select->num_rows>0){ 
                        $rio332='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rio332='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=333");
                    if($select->num_rows>0){ 
                        $rio333='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rio333='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=334");
                    if($select->num_rows>0){ 
                        $rio334='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rio334='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=335");
                
                    if($select->num_rows>0){ 
                        $rio335='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rio335='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=336");
                
                    if($select->num_rows>0){ 
                        $rio336='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rio336='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==========================RIN================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=337");
                
                    if($select->num_rows>0){ 
                        $rin337='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rin337='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=338");
                
                    if($select->num_rows>0){ 
                        $rin338='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rin338='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=339");
                
                    if($select->num_rows>0){ 
                        $rin339='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rin339='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=340");
                
                    if($select->num_rows>0){ 
                        $rin340='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rin340='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=341");
                
                    if($select->num_rows>0){ 
                        $rin341='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rin341='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=342");
                
                    if($select->num_rows>0){ 
                        $rin342='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $rin342='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //--------------------VIH---------------------------------    

                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=343");
                
                    if($select->num_rows>0){ 
                        $vih343='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $vih343='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 

                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=344");
                
                    if($select->num_rows>0){ 
                        $vih344='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $vih344='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=345");
                
                    if($select->num_rows>0){ 
                        $vih345='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $vih345='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=346");
                
                    if($select->num_rows>0){ 
                        $vih346='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $vih346='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=347");
                
                    if($select->num_rows>0){ 
                        $vih347='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $vih347='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=348");
                
                    if($select->num_rows>0){ 
                        $vih348='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $vih348='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=349");
                
                    if($select->num_rows>0){ 
                        $vih349='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $vih349='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }
                    
                //==========================DA================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=350");
                
                    if($select->num_rows>0){ 
                        $da350='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $da350='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=351");
                
                    if($select->num_rows>0){ 
                        $da351='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $da351='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }

                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=352");
                
                    if($select->num_rows>0){ 
                        $da352='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $da352='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=353");
                
                    if($select->num_rows>0){ 
                        $da353='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $da353='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=354");
                
                    if($select->num_rows>0){ 
                        $da354='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $da354='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=355");
                
                    if($select->num_rows>0){ 
                        $da355='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $da355='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=356");
                
                    if($select->num_rows>0){ 
                        $da356='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $da356='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=357");
                
                    if($select->num_rows>0){ 
                        $da357='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $da357='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=358");
                
                    if($select->num_rows>0){ 
                        $da358='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $da358='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 

                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=359");
                
                    if($select->num_rows>0){ 
                        $da359='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $da359='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=360");
                
                    if($select->num_rows>0){ 
                        $da360='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $da360='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //=========================EA=================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=361");
                
                    if($select->num_rows>0){ 
                        $ea361='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $ea361='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=362");
                
                    if($select->num_rows>0){ 
                        $ea362='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $ea362='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }                         

                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=363");
                
                    if($select->num_rows>0){ 
                        $ea363='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $ea363='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 

                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=364");
                
                    if($select->num_rows>0){ 
                        $ea364='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $ea364='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }  
                    
                    //==========================================================    
                    $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=365");
                    
                        if($select->num_rows>0){ 
                            $ea365='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                        }
                        else{
                            $ea365='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                        }                        

                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=366");
                
                    if($select->num_rows>0){ 
                        $ea366='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $ea366='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 

                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=367");
                
                    if($select->num_rows>0){ 
                        $ea367='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $ea367='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 

                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=368");
                
                    if($select->num_rows>0){ 
                        $ea368='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $ea368='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 

                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=369");
                
                    if($select->num_rows>0){ 
                        $ea369='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $ea369='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 

                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=370");
                
                    if($select->num_rows>0){ 
                        $ea370='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $ea370='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 

                //----------------BCG -----------------------
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=371");
                
                    if($select->num_rows>0){ 
                        $bcg371='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $bcg371='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 

                //==========================Polio================================
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=372");
                
                    if($select->num_rows>0){ 
                        $polio372='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $polio372='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }

                //==========================VPAJ================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=373");
                
                    if($select->num_rows>0){ 
                        $vpaj373='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $vpaj373='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==========================AP================================    
                $ap374='';
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=374");
                
                    while ($row3 =$select->fetch_assoc()) {                        
                        $ap374=$row3['comment'];
                    } 
                    
                //==========================CM================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=375");
                
                    if($select->num_rows>0){ 
                        $cm375='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $cm375='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=376");
                
                    if($select->num_rows>0){ 
                        $cm376='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $cm376='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=377");
                
                    if($select->num_rows>0){ 
                        $cm377='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $cm377='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=378");
                
                    if($select->num_rows>0){ 
                        $cm378='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $cm378='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=379");
                
                    if($select->num_rows>0){ 
                        $cm379='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $cm379='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //===========================QRI===============================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=380");
                
                    if($select->num_rows>0){ 
                        $qri380='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $qri380='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }                         


                //-----------------------------------------------------------
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=381");
                
                    if($select->num_rows>0){ 
                        $qri381='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $qri381='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }       
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=382");
                
                    if($select->num_rows>0){ 
                        $qri382='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $qri382='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=383");
                
                    if($select->num_rows>0){ 
                        $qri383='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $qri383='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=384");
                
                    if($select->num_rows>0){ 
                        $qri384='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $qri384='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=385");
                
                    if($select->num_rows>0){ 
                        $qri385='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $qri385='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }                         
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=386");
                
                    if($select->num_rows>0){ 
                        $qri386='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $qri386='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 

                //-------------------------REFERENCE------------------------
                $ref387='';
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=387");
                
                    while ($row3 =$select->fetch_assoc()) {                        
                        $ref387=$row3['comment'];
                    }    
                
                //=========================SUIVI================================= 
                $suivi388='';   
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=388");
                
                    while ($row3 =$select->fetch_assoc()) {                        
                        $suivi388=$row3['comment'];
                    } 

                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=389");
                
                    while ($row3 =$select->fetch_assoc()) {                        
                        $suivi389=$row3['comment'];
                    }
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=390");
                
                    if($select->num_rows>0){ 
                        $suivi390='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $suivi390='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }                         

                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=391");
                
                    if($select->num_rows>0){ 
                        $suivi391='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $suivi391='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    } 

                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=392");
                
                    if($select->num_rows>0){ 
                        $suivi392='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $suivi392='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }   
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=393");
                
                    if($select->num_rows>0){ 
                        $suivi393='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $suivi393='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }     
                    
                //==========================================================    
                $select  =$link -> query( "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=394");
                    if($select->num_rows>0){ 
                        $suivi394='&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot531.png" />';
                    }
                    else{
                        $suivi394='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rubungo/img/screenshot521.png" />';
                    }   
                
                //=======================MEDICINES============================    
                $ii=0; 
                if (!empty($code))
                {
                $med='';
                $products =$link -> query( "SELECT * FROM orders,products WHERE orders.client_id=$code AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$date'");
                if(! $products ){  die('Could not get data: ' . mysqli_error($link));  }                         
                while($row = $products->fetch_assoc())
                {
                $itm=$row['description'];				
                $ii++;
                // $med= '<span style=" border-bottom:0px solid #000;"><br><br>'.$ii.'-'.$row['description'];
                $pos =$link -> query( "SELECT posologie FROM posologie WHERE item='$itm' AND client_id='$code' AND date='$date'");
                
                if(! $pos ){ die('Could not get data: ' . mysqli_error($link)); }    
                while($rowp = $pos->fetch_assoc())
                { $posol=$rowp['posologie']; //}
                $med.= '<span style=" border-bottom:0px solid #000;">'.$ii.'-'.$row['description'];
                $med.='<b>(<font color="red">'.$posol.'</font>)</b><br>';				 
                $med.='</span>';
                }
                $os =$link -> query( "SELECT * FROM sugestion WHERE client_id='$code' AND date='$date'");
                if(! $os ){ die('Could not get data: ' . mysqli_error($link)); }    
                while($rwp = $os->fetch_assoc())
                { $ii++;$psol=$rwp['description']; //}
                $med.= '<span style=" border-bottom:0px solid #000;">'.$ii.'-';
                $med.='<b><font color="green">'.$psol.'</font></b><br>';				 
                $med.='</span>';
                }
                }
                }                                   

            }
            $data[]=[
            "no"=>$i,"code"=>$code,"bene"=>$bene,"chef"=>$chef,"age"=>$agee,"sex"=>$sex,"period"=>$per,
            'poids'=>$poids,"Taille"=>$Taille,"Temperature"=>$Temperature,"Plaintes"=>$Plaintes,
            "rmgigb310"=>$rmgigb310,"rmgigb311"=>$rmgigb311,"rmgigb312"=>$rmgigb312,
            "rmgigb313"=>$rmgigb313,"rmgigb314"=>$rmgigb314,"rmgigb315"=>$rmgigb315,
            "rmgigb316"=>$rmgigb316,"rmgigb317"=>$rmgigb317,"rmgigb318"=>$rmgigb318,
            "rmgigb319"=>$rmgigb319,"rmgigb320"=>$rmgigb320,"rmgigb321"=>$rmgigb321,
            "rmgigb322"=>$rmgigb322,"rmgigb323"=>$rmgigb323,"rmgigb324"=>$rmgigb324,
            "rpp325"=>$rpp325,"rpp326"=>$rpp326,"rpp327"=>$rpp327,"rpp328"=>$rpp328,
            "rpp329"=>$rpp329,"rpp330"=>$rpp330,"rio331"=>$rio331,"rio332"=>$rio332,
            "rio333"=>$rio333,"rio334"=>$rio334,"rio335"=>$rio335,"rio336"=>$rio336,
            "rin337"=>$rin337,"rin338"=>$rin338,"rin339"=>$rin339,"rin340"=>$rin340,
            "rin341"=>$rin341,"rin342"=>$rin342,"vih343"=>$vih343,"vih344"=>$vih344,
            "vih345"=>$vih345,"vih346"=>$vih346,"vih347"=>$vih347,"vih348"=>$vih348,
            "vih349"=>$vih349,"da350"=>$da350,"da351"=>$da351,"da352"=>$da352,"da353"=>$da353,
            "da354"=>$da354,"da355"=>$da355,"da356"=>$da356,"da357"=>$da357,"da358"=>$da358,
            "da359"=>$da359,"da360"=>$da360,"ea361"=>$ea361,"ea362"=>$ea362,
            "ea363"=>$ea363,"ea364"=>$ea364,"ea365"=>$ea365,"ea366"=>$ea366,
            "ea367"=>$ea367,"ea368"=>$ea368,"ea369"=>$ea369,"ea370"=>$ea370,"bcg371"=>$bcg371,
            "polio372"=>$polio372,"vpaj373"=>$vpaj373,"ap374"=>$ap374,"med"=>$med,"cm375"=>$cm375,
            "cm376"=>$cm376,"cm377"=>$cm377,"cm378"=>$cm378,"cm379"=>$cm379,
            "qri380"=>$qri380,"qri381"=>$qri381,"qri382"=>$qri382,"qri383"=>$qri383,"qri384"=>$qri384,
            "qri385"=>$qri385,"qri386"=>$qri386,"ref387"=>$ref387,"suivi388"=>$suivi388,
            "suivi389"=>$suivi389,"suivi390"=>$suivi390,"suivi391"=>$suivi391,"suivi392"=>$suivi392,
            "suivi393"=>$suivi393,"suivi394"=>$suivi394,];
        }
        $json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
        $fh = fopen($cashFile, 'w');
        fwrite($fh,$json);
        fclose($fh);
        // echo $json;
        // $cache=$link -> query("UPDATE `evaluations_yellow` SET `cache`=1 WHERE client_id=$code ");

}
$end=microtime(true);
echo '<b>'.round($end-$start,4).'</b>';
?>