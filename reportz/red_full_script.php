<?php
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    require 'report.class.php';
    include '../link.php';
    $start=microtime(true);
    $cashFile = '../cache'.DIRECTORY_SEPARATOR.'red_full.json';
    $i=0;
    $query14 =$link -> query( "SELECT DISTINCT evaluations_red.date FROM evaluations_red ORDER BY evaluations_red.date ASC");
    if($query14->num_rows>0){
        while ($row14 = $query14->fetch_assoc()) {    
            $date=$row14['date'];
            $query22=$link -> query( "SELECT DISTINCT evaluations_red.client_id,beneficiary,chef,age,sex 
            FROM patients,evaluations_red 
            WHERE evaluations_red.client_id=patients.patient_id AND evaluations_red.date='$date'
            ORDER BY evaluations_red.id ASC ");             
            while ($row2 = $query22->fetch_assoc()) {
                $i++;                    
                $age=$row2['age'];
                $sex=$row2['sex'];
                $code=$row2['client_id']; 
                $bene=$row2['beneficiary']; 
                $chef=$row2['chef']; 
                $per = date("F-Y", strtotime($date));
                $year=strtotime(date('Y-m-d'));
                $agee=round(($year-strtotime($age))/60/60/24/30);
                //-----------Poids------------------
                $query3=$link -> query( "SELECT value FROM evaluations_red WHERE pcmid=218 AND evaluations_red.date='$date' AND client_id=$code");
                while ($row3 = $query3->fetch_assoc()) {
                    $Poids=$row3['value'];
                }
                //-----------Taille------------------
                $query3=$link -> query( "SELECT value FROM evaluations_red WHERE pcmid=211 AND evaluations_red.date='$date' AND client_id=$code");
                while ($row3 = $query3->fetch_assoc()) {
                    $Taille=$row3['value'];
                }
    
                //-----------Temperature--------------
                $query3=$link -> query( "SELECT value FROM evaluations_red WHERE pcmid=219 AND evaluations_red.date='$date' AND client_id=$code");
                
                while ($row3 = $query3->fetch_assoc()) {
                    $Temperature=$row3['value'];
                }
    
                //------------------NC----------------
                $NC='';
                $query3=$link -> query( "SELECT value FROM evaluations_red WHERE pcmid=220 AND evaluations_red.date='$date' AND client_id=$code");
                if($query3->num_rows>0){ 
                    $NC='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot64.png"/>';
                }                    
                
                //------------------AC----------------
                $AC='';
                $query3=$link -> query( "SELECT pcmid FROM evaluations_red WHERE pcmid=221 AND evaluations_red.date='$date' AND client_id=$code");
                if($query3->num_rows>0){ 
                    $AC='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot64.png"/>';
                }
    
                //-------------Plaintes---------------
                $query3=$link -> query( "SELECT comment FROM evaluations_red WHERE pcmid=222 AND evaluations_red.date='$date' AND client_id=$code");
                while ($row3 = $query3->fetch_assoc()) {
                    $Plaintes=$row3['comment'];
                }                    
                
                //-------Signes Generaux de danger-----
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=223");
                    if($select->num_rows>0){ 
                        $pibmg223='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $pibmg223='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                //============================================
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=224");
                    if($select->num_rows>0){ 
                        $pibmg224='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $pibmg224='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                //============================================
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=225");
                
                while ($row3 = $select->fetch_assoc()) {                        
                    $pibmg225=$row3['value'];
                }    
                //============================================
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=226");
                
                    if($select->num_rows>0){ 
                        $pibmg226='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $pibmg226='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    
                //============================================
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=227");
                
                    if($select->num_rows>0){ 
                        $pibmg227='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $pibmg227='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }    
                //============================================
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=228");
                
                    if($select->num_rows>0){ 
                        $pibmg228='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $pibmg228='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }    
                //==================================================
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=229");
                
                    if($select->num_rows>0){ 
                        $pibmg229='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $pibmg229='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }  
                //==================================================     
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=230");
                
                    if($select->num_rows>0){ 
                        $pibmg230='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $pibmg230='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }                         
                    
                //==================================================     
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=231");
                
                    if($select->num_rows>0){ 
                        $pibmg231='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $pibmg231='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }                     
                    
                //==================================================     
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=232");
                
                    if($select->num_rows>0){ 
                        $pibmg232='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $pibmg232='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }  
                    
                //==================================================     
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=233");
                
                    if($select->num_rows>0){ 
                        $pibmg233='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $pibmg233='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }  
                    
                //==================================================     
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=234");
                
                    if($select->num_rows>0){ 
                        $pibmg234='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $pibmg234='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }    
                    
                //==================================================     
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=235");
                
                    if($select->num_rows>0){ 
                        $pibmg235='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $pibmg235='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }     
                    
                //==================================================     
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=236");
                
                    if($select->num_rows>0){ 
                        $pibmg236='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $pibmg236='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }  
                    
                //==================================================     
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=237");
                
                    if($select->num_rows>0){ 
                        $pibmg237='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $pibmg237='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }  
    
                //==================================================     
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=238");
                
                    if($select->num_rows>0){ 
                        $pibmg238='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $pibmg238='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }  
    
                //==================================================     
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=239");
                
                    if($select->num_rows>0){ 
                        $pibmg239='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $pibmg239='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }  
    
                //--------------------Diarrhee-------------------------
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=240");
                
                if($select->num_rows>0){ 
                    $diarhe240='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>&nbsp;No';
                }
                else{
                    $diarhe240='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>&nbsp;No';
                }  
    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=241");
                
                while ($row3 = $select->fetch_assoc()) {                        
                    $diarhe241=$row3['value'];
                }       
    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=242");
                
                    if($select->num_rows>0){ 
                        $diarhe242='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $diarhe242='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=243");
                
                    if($select->num_rows>0){ 
                        $diarhe243='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $diarhe243='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=244");
                
                    if($select->num_rows>0){ 
                        $diarhe244='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $diarhe244='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=245");
                
                    if($select->num_rows>0){ 
                        $diarhe245='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $diarhe245='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=246");
                
                    if($select->num_rows>0){ 
                        $diarhe246='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $diarhe246='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=247");
                
                    if($select->num_rows>0){ 
                        $diarhe247='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $diarhe247='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=248");
                
                    if($select->num_rows>0){ 
                        $diarhe248='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $diarhe248='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=249");
                
                    if($select->num_rows>0){ 
                        $diarhe249='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $diarhe249='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=250");
                
                    if($select->num_rows>0){ 
                        $diarhe250='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $diarhe250='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=251");
                
                    if($select->num_rows>0){ 
                        $diarhe251='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $diarhe251='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=252");
                
                    if($select->num_rows>0){ 
                        $diarhe252='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $diarhe252='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=253");
                
                    if($select->num_rows>0){ 
                        $diarhe253='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $diarhe253='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=254");
                
                    if($select->num_rows>0){ 
                        $diarhe254='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $diarhe254='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }                                             
                    
                //--------------------PAIP---------------------------------    
    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=255");
                
                while ($row3 = $select->fetch_assoc()) {                        
                    $paip255=$row3['value'];
                } 
    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=256");
                
                if($select->num_rows>0){ 
                    $paip256='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                }
                else{
                    $paip256='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                } 
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=257");
                
                    if($select->num_rows>0){ 
                        $paip257='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $paip257='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=258");
                
                    if($select->num_rows>0){ 
                        $paip258='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $paip258='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=259");
                
                    if($select->num_rows>0){ 
                        $paip259='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $paip259='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=260");
                
                    if($select->num_rows>0){ 
                        $paip260='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $paip260='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                                        
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=261");
                
                    if($select->num_rows>0){ 
                        $paip261='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $paip261='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=262");
                
                    if($select->num_rows>0){ 
                        $paip262='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $paip262='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=263");
                
                    if($select->num_rows>0){ 
                        $paip263='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $paip263='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=264");
                
                    if($select->num_rows>0){ 
                        $paip264='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $paip264='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=265");
                
                    if($select->num_rows>0){ 
                        $paip265='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $paip265='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=266");
                
                    if($select->num_rows>0){ 
                        $paip266='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $paip266='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=267");
                
                    if($select->num_rows>0){ 
                        $paip267='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }else{
                        $paip267='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }                        
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=268");
                
                    if($select->num_rows>0){ 
                        $paip268='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }else{
                        $paip268='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=269");
                
                    if($select->num_rows>0){ 
                        $paip269='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }else{
                        $paip269='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=270");
                
                    if($select->num_rows>0){ 
                        $paip270='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }else{
                        $paip270='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }                         
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=271");
                
                    if($select->num_rows>0){ 
                        $paip271='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }else{
                        $paip271='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }  
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=272");
                
                    if($select->num_rows>0){ 
                        $paip272='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }else{
                        $paip272='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }   
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=273");
                
                    if($select->num_rows>0){ 
                        $vih273='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $vih273='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }                         
    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=274");
                
                    if($select->num_rows>0){ 
                        $vih274='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $vih274='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=275");
                
                    if($select->num_rows>0){ 
                        $vih275='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $vih275='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }  
                    
                    //==========================================================    
                    $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=276");
                    
                        if($select->num_rows>0){ 
                            $vih276='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                        }
                        else{
                            $vih276='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                        }                        
    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=277");
                
                    if($select->num_rows>0){ 
                        $vih277='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $vih277='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=278");
                
                    if($select->num_rows>0){ 
                        $vih278='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $vih278='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=279");
                
                    if($select->num_rows>0){ 
                        $vih279='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $vih279='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=280");
                
                    if($select->num_rows>0){ 
                        $vih280='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $vih280='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=281");
                
                    if($select->num_rows>0){ 
                        $vih281='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $vih281='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
    
                //---------------- EV -----------------------
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=282");
                
                    if($select->num_rows>0){ 
                        $bcg282='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $bcg282='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
    
                //==========================================================
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=283");
                
                    if($select->num_rows>0){ 
                        $po283='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $po283='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=284");
                
                    if($select->num_rows>0){ 
                        $po284='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $po284='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=285");
                
                    if($select->num_rows>0){ 
                        $ptv285='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $ptv285='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=286");
                
                    if($select->num_rows>0){ 
                        $pcv286='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $pcv286='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=287");
                
                    if($select->num_rows>0){ 
                        $rtv287='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $rtv287='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=288");
                
                    if($select->num_rows>0){ 
                        $vpaj288='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $vpaj288='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
                    
                //========================================================== 
                $ap289='';   
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=289");
                
                    while ($row3 = $select->fetch_assoc()) {                        
                        $ap289=$row3['comment'];
                    }                         
                    
                //===================== CM ===========================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=290");
                
                    if($select->num_rows>0){ 
                        $cm290='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $cm290='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=291");
                
                    if($select->num_rows>0){ 
                        $cm291='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $cm291='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }                         
    
    
                //------------------------------------------------------
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=292");
                
                    if($select->num_rows>0){ 
                        $cm292='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $cm292='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }       
                    
                //------------------------------------------------------
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=396");
                
                    if($select->num_rows>0){ 
                        $cm396='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $cm396='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }       
                    
                //========================== QRI =============================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=293");
                
                    if($select->num_rows>0){ 
                        $qri293='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $qri293='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=294");
                
                    if($select->num_rows>0){ 
                        $qri294='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $qri294='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=295");
                
                    if($select->num_rows>0){ 
                        $qri295='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $qri295='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=296");
                
                    if($select->num_rows>0){ 
                        $qri296='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $qri296='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }                         
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=297");
                
                    if($select->num_rows>0){ 
                        $qri297='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $qri297='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=298");
                
                    if($select->num_rows>0){ 
                        $qri298='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $qri298='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    } 
    
                //---------------Ref--------------------
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=299");
                
                    while ($row3 = $select->fetch_assoc()) {                        
                        $ref299=$row3['comment'];
                    }      
                
                //===================== SUIVI =====================================    
                
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=300");
                
                    while ($row3 = mysqli_fetch_array($select)) {                        
                        $suivi300=$row3['comment'];
                    }    
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=301");
                
                    while ($row3 = $select->fetch_assoc()) {                        
                        $suivi301=$row3['comment'];
                    }  
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=302");
                
                    if($select->num_rows>0){ 
                        $suivi302='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $suivi302='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }  
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=303");
                
                    if($select->num_rows>0){ 
                        $suivi303='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $suivi303='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=304");
                
                    if($select->num_rows>0){ 
                        $suivi304='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $suivi304='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=305");
                
                    if($select->num_rows>0){ 
                        $suivi305='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $suivi305='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }  
                    
                //==========================================================    
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=306");
                
                    if($select->num_rows>0){ 
                        $suivi306='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }
                    else{
                        $suivi306='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="http://localhost/rugarama/img/screenshot631.png"/>';
                    }                         
                
                //=======================MEDICINES============================    
                $ii=0; 
                if (!empty($code))
                {
                $med='';
                $products=$link -> query( "SELECT * FROM orders,products WHERE orders.client_id=$code AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$date'");
                if(! $products ){  die('Could not get data: ' . mysqli_error($link));  }                         
                while($row = $products->fetch_assoc())
                {
                $itm=$row['description'];				
                $ii++;
                // $med= '<span style=" border-bottom:0px solid #000;"><br><br>'.$ii.'-'.$row['description'];
                $pos=$link -> query( "SELECT posologie FROM posologie WHERE item='$itm' AND client_id='$code' AND date='$date'");
                if(! $pos ){ die('Could not get data: ' . mysqli_error($link)); }    
                while($rowp = $pos->fetch_assoc())
                { $posol=$rowp['posologie']; //}
                $med.= '<span style=" border-bottom:0px solid #000;">'.$ii.'-'.$row['description'];
                $med.='<b>(<font color="red">'.$posol.'</font>)</b><br>';				 
                $med.='</span>';
                }
                $os=$link -> query( "SELECT * FROM sugestion WHERE client_id='$code' AND date='$date'");
                if(! $os ){ die('Could not get data: ' . mysqli_error($link)); }    
                while($rwp = $os->fetch_assoc())
                { $ii++;$psol=$rwp['description']; //}
                $med.= '<span style=" border-bottom:0px solid #000;">'.$ii.'-';
                $med.='<b><font color="green">'.$psol.'</font></b><br>';				 
                $med.='</span>';
                }
                }
                }  
    
                //====================USERNAME & SIGNATURE===============================
                $select =$link -> query( "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date'");
                while($ro = $select->fetch_assoc())
                {	                           
                    $use_id=$ro['user_id'];
                    $sig=$link -> query( "SELECT * FROM users WHERE id='$use_id'");
                    while($row = $sig->fetch_assoc())
                    {	$fullname=$row['fullname'];  }
    
                        $sig=$link -> query( "SELECT * FROM signatures WHERE client_id='$use_id'");
                        while($row = $sig->fetch_assoc())
                        {	$sign=$row['signature'];
                            $z=explode('=', $sign);
                            $y=$z[1];
                            $w=explode('&', $y);	
                            $t=$w[0];
                            $signature= '<img style="width:95px; height:49px;border:0px solid #f00; mix-blend-mode:multiply;" src="@'.base64_encode(file_get_contents($t)).'"/>';
                        }                              
                    }
                    $new_client = [
                    "no"=>$i,"code"=>$code,"bene"=>$bene,"chef"=>$chef,"age"=>$agee,"sex"=>$sex,
                    'poids'=>$poids,"Taille"=>$Taille,"Temperature"=>$Temperature,
                    "Plaintes"=>$Plaintes,"period"=>$per,
                    "pibmg223"=>$pibmg223,"pibmg224"=>$pibmg224,"pibmg225"=>$pibmg225,"pibmg226"=>$pibmg226,
                    "pibmg226"=>$pibmg226,"pibmg227"=>$pibmg227,"pibmg228"=>$pibmg228,"pibmg229"=>$pibmg229,"pibmg230"=>$pibmg230,
                    "pibmg231"=>$pibmg231,"pibmg232"=>$pibmg232,"pibmg233"=>$pibmg233,"pibmg234"=>$pibmg234,"pibmg235"=>$pibmg235,
                    "pibmg236"=>$pibmg236,"pibmg237"=>$pibmg237,"pibmg238"=>$pibmg238,"pibmg239"=>$pibmg239,"diarhe240"=>$diarhe240,
                    "diarhe241"=>$diarhe241,"diarhe242"=>$diarhe242,"diarhe243"=>$diarhe243,"diarhe244"=>$diarhe244,"diarhe245"=>$diarhe245,
                    "diarhe246"=>$diarhe246,"diarhe247"=>$diarhe247,"diarhe248"=>$diarhe248,"diarhe249"=>$diarhe249,"diarhe250"=>$diarhe250,
                    "diarhe251"=>$diarhe251,"diarhe252"=>$diarhe252,"diarhe253"=>$diarhe253,"diarhe254"=>$diarhe254,"paip255"=>$paip255,
                    "paip256"=>$paip256,"paip257"=>$paip257,"paip258"=>$paip258,"paip259"=>$paip259,"paip263"=>$paip263,"paip264"=>$paip264,
                    "paip265"=>$paip265,"paip266"=>$paip266,"paip267"=>$paip267,"paip268"=>$paip268,"paip269"=>$paip269,"paip270"=>$paip270,
                    "paip271"=>$paip271,"paip272"=>$paip272,"vih273"=>$vih273,"vih274"=>$vih274,"vih275"=>$vih275,"vih276"=>$vih276,"vih277"=>$vih277,
                    "vih278"=>$vih278,"vih279"=>$vih279,"vih280"=>$vih280,"vih281"=>$vih281,"bcg282"=>$bcg282,"po283"=>$po283,"po284"=>$po284,
                    "ptv285"=>$ptv285,"pcv286"=>$pcv286,"rtv287"=>$rtv287,"vpaj288"=>$vpaj288,"ap289"=>$ap289,"med"=>$med,"cm290"=>$cm290,
                    "cm291"=>$cm291,"cm396"=>$cm396,"cm292"=>$cm292,"qri293"=>$qri293,"qri294"=>$qri294,"qri295"=>$qri295,"qri296"=>$qri296,
                    "qri297"=>$qri297,"qri298"=>$qri298,"ref299"=>$ref299,"suivi300"=>$suivi300,"suivi301"=>$suivi301,"suivi302"=>$suivi302,
                    "suivi303"=>$suivi303,"suivi304"=>$suivi304,"suivi305"=>$suivi305,"suivi306"=>$suivi306,"fullname"=>$fullname,"signature"=>$signature];
    
            }
            $client = new Reports('../cache/red_full.json');
            $client->insertNewClient($new_client);
    
            // $cache=$link -> query("UPDATE `evaluations_red` SET `cache`=1 WHERE client_id=$code ");
        }

        $end=microtime(true);
        echo round($end-$start,4);
    }
    // UPDATE `evaluations_red` SET `cache`=0 WHERE `cache`=1