<?php
       ini_set('memory_limit', '5000M');
       ini_set('max_execution_time', 0); 
       error_reporting(1|0);
    require 'report.class.php';
    include '../link.php';
    $start=microtime(true);

    $i=0;
    $query1 = $link -> query("SELECT DISTINCT evaluations.client_id,evaluations.date 
                                FROM evaluations WHERE date LIKE '%2022-08%' ORDER BY evaluations.id ASC ");
    if($query1->num_rows>0){
        while($row1=$query1->fetch_assoc()){
            $code=$row1['client_id'];
            $date = $row1['date'];
            $query = $link -> query("SELECT beneficiary,chef,age,sex,sector,cellule,village FROM patients WHERE patient_id=$code ");
            while($row=$query->fetch_assoc()){
                $i++;
                $age = $row['age'];
                $sex = $row['sex'];
                $bene = $row['beneficiary'];
                $chef = $row['chef'];
                $sector = $row['sector'];
                $cell = $row['cellule'];
                $village = $row['village'];
                $year=strtotime(date('Y-m-d'));
                $per = date("F-Y", strtotime($date));

                $agee=round(($year-strtotime($age))/60/60/24/30);
                $from="From DATABASE";

                $select = $link -> query("SELECT value FROM evaluations WHERE pcmid=210 AND evaluations.date='$date' AND client_id=$code");
                while($qry_ret=$select->fetch_assoc()){
                    $poids= $qry_ret['value'];
                }
            
                $select = $link -> query("SELECT value FROM evaluations WHERE pcmid=211 AND evaluations.date='$date' AND client_id=$code");
                while($qry_ret=$select->fetch_assoc()){
                    $Taille= $qry_ret['value'];
                }

                $select = $link -> query("SELECT value FROM evaluations WHERE pcmid=212 AND evaluations.date='$date' AND client_id=$code");
                while($qry_ret=$select->fetch_assoc()){
                    $Temperature= $qry_ret['value'];
                }

                //------------------NC----------------
                $NC='';
                $select = $link -> query("SELECT value FROM evaluations WHERE pcmid=214 AND evaluations.date='$date' AND client_id=$code");
                if($select->num_rows>0){ 
                    $NC='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot74.png" />';

                }                    
                
                //------------------AC----------------
                $AC='';
                $select = $link -> query("SELECT pcmid FROM evaluations WHERE pcmid=213 AND evaluations.date='$date' AND client_id=$code");
                if($select->num_rows>0){ 
                    $AC='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot74.png" />';
                }

                //-------------Plaintes---------------
                $select = $link -> query("SELECT comment FROM evaluations WHERE pcmid=215 AND evaluations.date='$date' AND client_id=$code");
                while($qry_ret=$select->fetch_assoc()) {
                    $Plaintes=$qry_ret['comment'];
                }                    
                
                //-------Signes Generaux de danger-----
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=1");
                    if($select->num_rows>0){ 
                        $sg1='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $sg1='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    }
                //============================================
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=2");
                    if($select->num_rows>0){ 
                        $sg2='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $sg2='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    }
                //============================================
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=3");
                    if($select->num_rows>0){ 
                        $sg3='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $sg3='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    }
                //============================================
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=4");
                    if($select->num_rows>0){ 
                        $sg4='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $sg4='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    }
                    
                //============================================
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=5");
                    if($select->num_rows>0){ 
                        $sg5='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $sg5='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    }    
                //============================================
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=6");
                    if($select->num_rows>0){ 
                        $sg6='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;No';
                    }
                    else{
                        $sg6='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;No';
                    }    
                //-------------Toux et/ou Difficultés Respiratoirres-------------------
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=7");
                    if($select->num_rows>0){ 
                        $taux7='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;No';
                    }
                    else{
                        $taux7='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;No';
                    }  
                //==================================================     
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=8");
                while($qry_ret=$select->fetch_assoc()) { 
                    if ($qry_ret['value']==null || $qry_ret['value']==0) {
                        $taux8="_";
                    }else                       
                    $taux8=$qry_ret['value'];
                }                        
                    
                //==================================================     
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=9");
                while($qry_ret=$select->fetch_assoc()) {  
                    if ($qry_ret['value']==null || $qry_ret['value']==0) {
                        $taux9="_";
                    }else                      
                    $taux9=$qry_ret['value'];
                }                       
                    
                //==================================================     
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=10");
                    if($select->num_rows>0){ 
                        $taux10='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $taux10='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    } 
                    
                //==================================================     
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=11");
                    if($select->num_rows>0){ 
                        $taux11='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $taux11='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    } 
                    
                //==================================================     
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=12");
                    if($select->num_rows>0){ 
                        $taux12='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $taux12='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    }   
                    
                //==================================================     
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=13");
                    if($select->num_rows>0){ 
                        $taux13='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $taux13='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    }   
                    
                //==================================================     
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=14");
                    if($select->num_rows>0){ 
                        $taux14='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $taux14='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    }   
                    
                //==================================================     
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=15");
                    if($select->num_rows>0){ 
                        $taux15='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $taux15='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    }

                //--------------------Diarrhée-------------------------
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=16");
                if($select->num_rows>0){ 
                    $diarhe16='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;No';
                }
                else{
                    $diarhe16='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;No';
                }  

                //==========================================================
                $diarhe216=0;
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=216");
                while($qry_ret=$select->fetch_assoc()) {                        
                    if ($qry_ret['value']==null || $qry_ret['value']==0) {
                        $diarhe216="_";
                    }else
                    $diarhe216=$qry_ret['value'];
                }       

                //==========================================================    
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=17");
                    if($select->num_rows>0){ 
                        $diarhe17='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $diarhe17='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    }

                //==========================================================    
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=18");
                    if($select->num_rows>0){ 
                        $diarhe18='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $diarhe18='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    }

                //==========================================================    
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=19");
                    if($select->num_rows>0){ 
                        $diarhe19='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $diarhe19='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    } 
                    
                //==========================================================    
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=20");
                    if($select->num_rows>0){ 
                        $diarhe20='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $diarhe20='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    } 
                    
                //==========================================================    
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=21");
                    if($select->num_rows>0){ 
                        $diarhe21='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $diarhe21='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    } 
                    
                //==========================================================    
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=22");
                    if($select->num_rows>0){ 
                        $diarhe22='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $diarhe22='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    } 
                    
                //==========================================================    
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=23");
                    if($select->num_rows>0){ 
                        $diarhe23='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $diarhe23='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    } 
                    
                //==========================================================    
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=24");
                    if($select->num_rows>0){ 
                        $diarhe24='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $diarhe24='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    } 
                    
                //==========================================================    
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=25");
                    if($select->num_rows>0){ 
                        $diarhe25='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $diarhe25='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    } 
                    
                //==========================================================    
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=26");
                    if($select->num_rows>0){ 
                        $diarhe26='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $diarhe26='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    } 
                    
                //==========================================================    
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=27");
                    if($select->num_rows>0){ 
                        $diarhe27='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $diarhe27='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    } 
                    
                //==========================================================    
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=28");
                    if($select->num_rows>0){ 
                        $diarhe28='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $diarhe28='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    } 
                    
                //==========================================================    
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=29");
                    if($select->num_rows>0){ 
                        $diarhe29='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $diarhe29='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    } 
                    
                //==========================================================    
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=30");
                    if($select->num_rows>0){ 
                        $diarhe30='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $diarhe30='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    } 
                    
                //==========================================================    
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=31");
                    if($select->num_rows>0){ 
                        $diarhe31='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $diarhe31='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    } 
                    
                //--------------------Fievre---------------------------------    

                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=32");
                if($select->num_rows>0){ 
                    $fievre32='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;No';
                }
                else{
                    $fievre32='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;No';
                }  

                //==========================================================    
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=33");
                while($qry_ret=$select->fetch_assoc()) {  
                    if ($qry_ret['value']==null || $qry_ret['value']==0) {
                        $fievre33="_";
                    }else
                    $fievre33=$qry_ret['value'];
                }
                    
                //==========================================================    
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=34");
                    if($select->num_rows>0){ 
                        $fievre34='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $fievre34='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    }
                    
                //==========================================================    
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=35");
                    if($select->num_rows>0){ 
                        $fievre35='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $fievre35='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    }
                    
                //==========================================================    
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=36");
                    if($select->num_rows>0){ 
                        $fievre36='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $fievre36='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    }
                    
                //==========================================================    
                $select = $link -> query("SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=37");
                    if($select->num_rows>0){ 
                        $fievre37='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $fievre37='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    }

                //==========================================================  
                $fievre38='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;Positif(+)<br> &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp; Negatif(-)<br>';
                $products =$link -> query( "SELECT act,act_id FROM orders,acts WHERE orders.client_id=$code AND orders.item=acts.act_id AND orders.type='laboratoire' AND orders.date='$date' AND item IN (8,107,117)");
                if($products->num_rows>0){ 
                    while($row=$products->fetch_assoc()) { 				
                        $actid=$row['act_id'];		 		                                      
                        $com=$link -> query( "SELECT pos_neg_result FROM acts,lab_results WHERE acts.act_id=lab_results.exam_id AND lab_results.client_id=$code AND lab_results.date='$date' AND lab_results.exam_id=$actid");
                        while($rws=$com->fetch_assoc())
                        {
                            $resultx=$rws['pos_neg_result'];
                            if($resultx=='1'){ $fievre38='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;Positif(+)<br> &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp; Negatif(-)<br>'; }
                            else{
                            }                                       
                        }
                    }
                }  
                    
                //==========================================================    
                $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=39");
                    if($select->num_rows>0){ 
                        $fievre39='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                    }
                    else{
                        $fievre39='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                    }
                                                
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=40");
                        if($select->num_rows>0){ 
                            $fievre40='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $fievre40='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }

                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=41");
                        if($select->num_rows>0){ 
                            $fievre41='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $fievre41='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }
                                                
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=42");
                        if($select->num_rows>0){ 
                            $fievre42='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $fievre42='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=43");
                        if($select->num_rows>0){ 
                            $fievre43='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $fievre43='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }
                                                
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=44");

                        if($select->num_rows>0){ 
                            $fievre44='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $fievre44='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=45");

                        if($select->num_rows>0){ 
                            $fievre45='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $fievre45='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=46");

                        if($select->num_rows>0){ 
                            $fievre46='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $fievre46='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        } 
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=47");

                        if($select->num_rows>0){ 
                            $fievre47='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $fievre47='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        } 

                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=48");

                        if($select->num_rows>0){ 
                            $fievre48='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $fievre48='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        } 
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=49");

                        if($select->num_rows>0){ 
                            $fievre49='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;No';
                        }
                        else{
                            $fievre49='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;No';
                        } 
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=50");

                        if($select->num_rows>0){ 
                            $fievre50='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $fievre50='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        } 
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=51");

                        if($select->num_rows>0){ 
                            $fievre51='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $fievre51='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }                         

                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=52");

                        if($select->num_rows>0){ 
                            $fievre52='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $fievre52='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        } 

                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=53");

                        if($select->num_rows>0){ 
                            $fievre53='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $fievre53='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  
                        
                        //==========================================================    
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=54");

                            if($select->num_rows>0){ 
                                $fievre54='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $fievre54='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }                        

                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=55");

                        if($select->num_rows>0){ 
                            $fievre55='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $fievre55='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        } 

                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=56");

                        if($select->num_rows>0){ 
                            $fievre56='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $fievre56='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        } 

                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=57");

                        if($select->num_rows>0){ 
                            $fievre57='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $fievre57='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        } 


                    //----------------Problemes d'oreille -----------------------
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=57");

                    if($select->num_rows>0){ 
                        $po57='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;No';
                    }
                    else{
                        $po57='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;No';
                    }  

                    //==========================================================
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=58");

                        if($select->num_rows>0){ 
                            $po58='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $po58='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }

                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=59");

                        if($select->num_rows>0){ 
                            $po59='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $po59='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        } 
                        
                    //========================================================== 
                    $po60=0;   
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=60");

                    while($qry_ret=$select->fetch_assoc()) {                        
                        if ($qry_ret['value']==null || $qry_ret['value']==0) {
                            $po60="_";
                        }else
                        $po60=$qry_ret['value'];
                    }                       
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=61");

                        if($select->num_rows>0){ 
                            $po61='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $po61='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        } 
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=62");

                        if($select->num_rows>0){ 
                            $po62='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $po62='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        } 
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=63");

                        if($select->num_rows>0){ 
                            $po63='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $po63='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        } 
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=64");

                        if($select->num_rows>0){ 
                            $po64='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $po64='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        } 
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=65");

                        if($select->num_rows>0){ 
                            $po65='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $po65='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        } 
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=66");

                        if($select->num_rows>0){ 
                            $po66='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $po66='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }                         


                    //-----------------Anemie------------------------------
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=67");

                        if($select->num_rows>0){ 
                            $anemie67='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $anemie67='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }       
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=68");

                        if($select->num_rows>0){ 
                            $anemie68='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $anemie68='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        } 
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=69");

                        if($select->num_rows>0){ 
                            $anemie69='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $anemie69='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        } 
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=70");

                        if($select->num_rows>0){ 
                            $anemie70='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $anemie70='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        } 
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=71");

                        if($select->num_rows>0){ 
                            $anemie71='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $anemie71='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }                         
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=72");

                        if($select->num_rows>0){ 
                            $anemie72='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $anemie72='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        } 

                    //---------------Etat Nutritionnel--------------------
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=73");

                        if($select->num_rows>0){ 
                            $en73='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;No';
                        }
                        else{
                            $en73='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;No';
                        }    
                    
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=74");

                        if($select->num_rows>0){ 
                            $en74='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;No';
                        }
                        else{
                            $en74='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;No';
                        } 

                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=75");
                    $en75=0;
                    while($qry_ret=$select->fetch_assoc()) { 
                        if ($qry_ret['value']==null || $qry_ret['value']==0) {
                            $en75="_";
                        }else
                        $en75=$qry_ret['value'];
                    }
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=76");

                        if($select->num_rows>0){ 
                            $en76='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot74.png" />';
                        }
                        else{
                            // $en76='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            $en76='';
                        }                         

                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=77");

                        if($select->num_rows>0){ 
                            $en77='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot74.png" />';
                        }
                        else{
                            // $en77='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            $en77='';
                        } 

                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=78");

                        if($select->num_rows>0){ 
                            $en78='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot74.png" />';
                        }
                        else{
                            // $en78='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            $en78='';
                        }   
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=79");

                        if($select->num_rows>0){ 
                            $en79='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot74.png" />';
                        }
                        else{
                            // $en79='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            $en79='';
                        }     
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=80");

                        if($select->num_rows>0){ 
                            $en80='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot74.png" />';
                        }
                        else{
                            // $en80='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            $en80='';
                        }   
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=81");

                        if($select->num_rows>0){ 
                            $en81='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot74.png" />';
                        }
                        else{
                            // $en81='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            $en81='';
                        }    
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=82");

                        if($select->num_rows>0){ 
                            $en82='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot74.png" />';
                        }
                        else{
                            // $en82='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            $en82='';
                        }   
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=83");

                        if($select->num_rows>0){ 
                            $en83='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot74.png" />';
                        }
                        else{
                            // $en83='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            $en83='';
                        }    
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=84");

                        if($select->num_rows>0){ 
                            $en84='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot74.png" />';
                        }
                        else{
                            // $en84='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            $en84='';
                        }  
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=85");

                        if($select->num_rows>0){ 
                            $en85='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $en85='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }    
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=86");

                        if($select->num_rows>0){ 
                            $en86='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $en86='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=87");

                        if($select->num_rows>0){ 
                            $en87='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $en87='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=88");

                        if($select->num_rows>0){ 
                            $en88='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $en88='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=89");

                        if($select->num_rows>0){ 
                            $en89='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $en89='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=90");

                        if($select->num_rows>0){ 
                            $en90='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $en90='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        }  
                        
                    //==========================================================    
                    $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=91");

                        if($select->num_rows>0){ 
                            $en91='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                        }
                        else{
                            $en91='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                        } 

                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=92");

                            if($select->num_rows>0){ 
                                $infection92='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection92='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
                            
                        //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=93");

                            if($select->num_rows>0){ 
                                $infection93='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection93='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
                        //====================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=94");

                            if($select->num_rows>0){ 
                                $infection94='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection94='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
                        //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=95");

                            if($select->num_rows>0){ 
                                $infection95='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;No';
                            }
                            else{
                                $infection95='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;No';
                            }  
                        //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                            if($select->num_rows>0){ 
                                $infection96='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;No';
                            }
                            else{
                                $infection96='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;No';
                            }  
    
                        //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=97");

                            if($select->num_rows>0){ 
                                $infection97='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection97='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=98");

                                if($select->num_rows>0){ 
                                    $infection98='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection98='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=99");

                                if($select->num_rows>0){ 
                                    $infection99='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection99='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=100");

                                if($select->num_rows>0){ 
                                    $infection100='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection100='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=101");

                                if($select->num_rows>0){ 
                                    $infection101='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection101='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=102");

                                if($select->num_rows>0){ 
                                    $infection102='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection102='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=103");

                                if($select->num_rows>0){ 
                                    $infection103='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection103='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=104");

                                if($select->num_rows>0){ 
                                    $infection104='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection104='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=105");

                                if($select->num_rows>0){ 
                                    $infection105='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection105='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=106");

                                if($select->num_rows>0){ 
                                    $infection106='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection106='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=107");

                                if($select->num_rows>0){ 
                                    $infection107='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection107='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=108");

                                if($select->num_rows>0){ 
                                    $infection108='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection108='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=109");

                                if($select->num_rows>0){ 
                                    $infection109='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection109='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=110");

                                if($select->num_rows>0){ 
                                    $infection110='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection110='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=111");

                                if($select->num_rows>0){ 
                                    $infection111='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection111='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=112");

                                if($select->num_rows>0){ 
                                    $infection112='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection112='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=113");

                                if($select->num_rows>0){ 
                                    $infection113='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection113='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=114");

                                if($select->num_rows>0){ 
                                    $infection114='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection114='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=115");

                                if($select->num_rows>0){ 
                                    $infection115='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection115='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=116");

                                if($select->num_rows>0){ 
                                    $infection116='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection116='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=117");

                                if($select->num_rows>0){ 
                                    $infection117='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection117='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=118");

                                if($select->num_rows>0){ 
                                    $infection118='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection118='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=119");

                                if($select->num_rows>0){ 
                                    $infection119='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection119='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=217");

                                if($select->num_rows>0){ 
                                    $infection217='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection217='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=120");

                                if($select->num_rows>0){ 
                                    $infection120='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection120='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=121");

                                if($select->num_rows>0){ 
                                    $infection121='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection121='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=122");

                                if($select->num_rows>0){ 
                                    $infection122='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection122='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=123");

                                if($select->num_rows>0){ 
                                    $infection123='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection123='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=124");

                                if($select->num_rows>0){ 
                                    $infection124='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;Haut &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;Faible';
                                }
                                else{
                                    $infection124='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;Haut &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;Faible';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=125");

                                if($select->num_rows>0){ 
                                    $infection125='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection125='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=126");

                                if($select->num_rows>0){ 
                                    $infection126='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection126='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=127");

                                if($select->num_rows>0){ 
                                    $infection127='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;(+), &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;(-)';
                                }
                                else{
                                    $infection127='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;(+), &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;(-)';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=128");

                                if($select->num_rows>0){ 
                                    $infection128='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection128='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=129");

                                if($select->num_rows>0){ 
                                    $infection129='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection129='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=130");

                                if($select->num_rows>0){ 
                                    $infection130='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection130='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=131");

                                if($select->num_rows>0){ 
                                    $infection131='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection131='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=132");

                                if($select->num_rows>0){ 
                                    $infection132='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection132='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=133");

                                if($select->num_rows>0){ 
                                    $infection133='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection133='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=134");

                                if($select->num_rows>0){ 
                                    $infection134='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection134='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
                        //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=135");

                            if($select->num_rows>0){ 
                                $infection135='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection135='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=136");

                                if($select->num_rows>0){ 
                                    $infection136='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection136='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=137");

                                if($select->num_rows>0){ 
                                    $infection137='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection137='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=138");

                                if($select->num_rows>0){ 
                                    $infection138='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection138='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=139");

                                if($select->num_rows>0){ 
                                    $infection139='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection139='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=140");

                                if($select->num_rows>0){ 
                                    $infection140='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection140='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=141");

                                if($select->num_rows>0){ 
                                    $infection141='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection141='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=142");

                                if($select->num_rows>0){ 
                                    $infection142='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection142='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=143");

                                if($select->num_rows>0){ 
                                    $infection143='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection143='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=144");

                                if($select->num_rows>0){ 
                                    $infection144='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection144='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=145");

                                if($select->num_rows>0){ 
                                    $infection145='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection145='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=146");

                                if($select->num_rows>0){ 
                                    $infection146='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection146='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=147");

                                if($select->num_rows>0){ 
                                    $infection147='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection147='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=148");

                                if($select->num_rows>0){ 
                                    $infection148='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection148='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=149");

                                if($select->num_rows>0){ 
                                    $infection149='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection149='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=150");

                                if($select->num_rows>0){ 
                                    $infection150='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection150='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=151");

                                if($select->num_rows>0){ 
                                    $infection151='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection151='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=152");

                                if($select->num_rows>0){ 
                                    $infection152='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection152='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=153");

                                if($select->num_rows>0){ 
                                    $infection153='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection153='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=154");

                                if($select->num_rows>0){ 
                                    $infection154='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection154='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=155");

                                if($select->num_rows>0){ 
                                    $infection155='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection155='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=156");

                                if($select->num_rows>0){ 
                                    $infection156='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection156='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=157");

                                if($select->num_rows>0){ 
                                    $infection157='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection157='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $infection158=0;
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=158");

                            while($qry_ret=$select->fetch_assoc()) {     
                                if ($qry_ret['comment']==null || $qry_ret['comment']==0) {
                                    $infection158="_";
                                }else                       
                                $infection158=$qry_ret['comment'];
                            }
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=159");

                                if($select->num_rows>0){ 
                                    $infection159='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection159='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=160");

                                if($select->num_rows>0){ 
                                    $infection160='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection160='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=161");

                                if($select->num_rows>0){ 
                                    $infection161='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection161='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=162");

                                if($select->num_rows>0){ 
                                    $infection162='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection162='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=163");

                                if($select->num_rows>0){ 
                                    $infection163='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection163='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=164");

                                if($select->num_rows>0){ 
                                    $infection164='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection164='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=165");

                                if($select->num_rows>0){ 
                                    $infection165='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection165='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $infection166=0;
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=166");

                            while($qry_ret=$select->fetch_assoc()) {    
                                if ($qry_ret['comment']==null || $qry_ret['comment']==0) {
                                    $infection166="_";
                                }else                        
                                $infection166=$qry_ret['comment'];
                            }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=167");

                                if($select->num_rows>0){ 
                                    $infection167='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection167='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $infection168=0;
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=168");

                            while($qry_ret=$select->fetch_assoc()) {   
                                if ($qry_ret['comment']==null || $qry_ret['comment']==0) {
                                    $infection168="_";
                                }else                         
                                $infection168=$qry_ret['comment'];
                            }
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=169");

                                if($select->num_rows>0){ 
                                    $infection169='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;No';
                                }
                                else{
                                    $infection169='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;No';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=170");

                                if($select->num_rows>0){ 
                                    $infection170='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;No';
                                }
                                else{
                                    $infection170='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;No';
                                }  
        
                            //===================================================
                            $infection171=0;
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=171");

                            while($qry_ret=$select->fetch_assoc()) {  
                                if ($qry_ret['value']==null || $qry_ret['value']==0) {
                                    $infection171="_";
                                }else                     
                                $infection171=$qry_ret['value'];
                            }  
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=172");

                                if($select->num_rows>0){ 
                                    $infection172='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;No';
                                }
                                else{
                                    $infection172='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />&nbsp;No';
                                }  
        
                            //===================================================
                            $infection173=0;
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=173");

                            while($qry_ret=$select->fetch_assoc()) { 
                                if ($qry_ret['comment']==null || $qry_ret['comment']==0) {
                                    $infection173="_";
                                }else                           
                                $infection173=$qry_ret['comment'];
                        }  
        
                            //===================================================
                            $infection174=0;
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=174");

                            while($qry_ret=$select->fetch_assoc()) { 
                                if ($qry_ret['value']==null || $qry_ret['value']==0) {
                                    $infection174="_";
                                }else                      
                                $infection174=$qry_ret['value'];
                            }  
        
                            //===================================================
                            $infection175=0;
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=175");

                            while($qry_ret=$select->fetch_assoc()) { 
                                if ($qry_ret['value']==null || $qry_ret['value']==0) {
                                    $infection175="_";
                                }else                       
                                $infection175=$qry_ret['value'];
                        }
        
                            //===================================================
                            $infection176=0;
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=176");

                            while($qry_ret=$select->fetch_assoc()) {  
                                if ($qry_ret['comment']==null || $qry_ret['comment']==0) {
                                    $infection176="_";
                                }else                      
                                $infection176=$qry_ret['comment'];
                            }
        
                            //===================================================
                            $infection177=0;
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=177");

                            while($qry_ret=$select->fetch_assoc()) {  
                                if ($qry_ret['comment']==null || $qry_ret['comment']==0) {
                                    $infection177="_";
                                }else                          
                                $infection177=$qry_ret['comment'];
                            }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=178");

                                if($select->num_rows>0){ 
                                    $infection178='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection178='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=179");

                                if($select->num_rows>0){ 
                                    $infection179='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection179='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=180");

                                if($select->num_rows>0){ 
                                    $infection180='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection180='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=395");

                                if($select->num_rows>0){ 
                                    $infection395='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection395='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=181");

                                if($select->num_rows>0){ 
                                    $infection181='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection181='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=182");

                                if($select->num_rows>0){ 
                                    $infection182='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection182='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=183");

                                if($select->num_rows>0){ 
                                    $infection183='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection183='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=184");

                                if($select->num_rows>0){ 
                                    $infection184='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection184='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=185");

                                if($select->num_rows>0){ 
                                    $infection185='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection185='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=186");

                                if($select->num_rows>0){ 
                                    $infection186='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection186='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=187");

                                if($select->num_rows>0){ 
                                    $infection187='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection187='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=188");

                                if($select->num_rows>0){ 
                                    $infection188='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection188='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=189");

                            if($select->num_rows>0){ 
                                $infection189='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection189='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=190");

                            if($select->num_rows>0){ 
                                $infection190='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection190='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=191");

                            if($select->num_rows>0){ 
                                $infection191='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection191='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=192");

                            if($select->num_rows>0){ 
                                $infection192='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection192='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=193");

                            if($select->num_rows>0){ 
                                $infection193='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection193='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=194");

                            if($select->num_rows>0){ 
                                $infection194='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection194='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=195");

                            if($select->num_rows>0){ 
                                $infection195='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection195='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=196");

                            if($select->num_rows>0){ 
                                $infection196='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection196='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=197");

                            if($select->num_rows>0){ 
                                $infection197='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection197='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=198");

                                if($select->num_rows>0){ 
                                    $infection198='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection198='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=199");

                                if($select->num_rows>0){ 
                                    $infection199='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection199='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=200");

                            if($select->num_rows>0){ 
                                $infection200='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection200='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=201");

                                if($select->num_rows>0){ 
                                    $infection201='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection201='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=202");

                            if($select->num_rows>0){ 
                                $infection202='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection202='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=203");

                            while($qry_ret=$select->fetch_assoc()) { 
                                if ($qry_ret['comment']==null || $qry_ret['comment']==0) {
                                    $infection203="_";
                                }else                           
                                $infection203=$qry_ret['comment'];
                        }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=204");

                                if($select->num_rows>0){ 
                                    $infection204='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection204='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=205");

                            if($select->num_rows>0){ 
                                $infection205='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection205='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=206");

                                if($select->num_rows>0){ 
                                    $infection206='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection206='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=207");

                                if($select->num_rows>0){ 
                                    $infection207='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection207='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=208");

                            if($select->num_rows>0){ 
                                $infection208='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection208='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=209");

                        while($qry_ret=$select->fetch_assoc()) {
                            if ($qry_ret['comment']==null || $qry_ret['comment']==0) {
                                $infection209="_";
                            }else                            
                            $infection209=$qry_ret['comment'];
                        }  
    
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                            if($select->num_rows>0){ 
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                            if($select->num_rows>0){ 
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                            if($select->num_rows>0){ 
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                                if($select->num_rows>0){ 
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                            if($select->num_rows>0){ 
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                                if($select->num_rows>0){ 
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                            if($select->num_rows>0){ 
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                                if($select->num_rows>0){ 
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                                if($select->num_rows>0){ 
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                            if($select->num_rows>0){ 
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                                if($select->num_rows>0){ 
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                                if($select->num_rows>0){ 
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                            if($select->num_rows>0){ 
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                                if($select->num_rows>0){ 
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                                if($select->num_rows>0){ 
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                            if($select->num_rows>0){ 
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                            if($select->num_rows>0){ 
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                                if($select->num_rows>0){ 
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                            if($select->num_rows>0){ 
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                                if($select->num_rows>0){ 
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                                if($select->num_rows>0){ 
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                            if($select->num_rows>0){ 
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                                if($select->num_rows>0){ 
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                                if($select->num_rows>0){ 
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                            if($select->num_rows>0){ 
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                                if($select->num_rows>0){ 
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                                if($select->num_rows>0){ 
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                                if($select->num_rows>0){ 
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                                if($select->num_rows>0){ 
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                                if($select->num_rows>0){ 
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                            if($select->num_rows>0){ 
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                                if($select->num_rows>0){ 
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
        
                            //===================================================
                        $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                            if($select->num_rows>0){ 
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                            }
                            else{
                                $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                            }  
    
                            //===================================================
                            $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96");

                                if($select->num_rows>0){ 
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
                                }
                                else{
                                    $infection96x='<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
                                }  
                                //====================USERNAME & SIGNATURE===============================
                                $select = $link -> query( "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date'");
                                while($ro=$select->fetch_assoc())
                                {	                           
                                    $use_id=$ro['user_id'];
                                    $sig =  $link -> query("SELECT * FROM users WHERE id='$use_id'");
                                    while($row = $sig->fetch_assoc())
                                    {	$fullname=$row['fullname'];
                                    }
                                        $sig =$link -> query( "SELECT * FROM signatures WHERE client_id='$use_id'");
                                        while($row = $sig->fetch_assoc())
                                        {	$sign=$row['signature'];
                                            $z=explode('=', $sign);
                                            $y=$z[1];
                                            $w=explode('&', $y);	
                                            $t=$w[0];
                                            $signature= '<img style="width:95px; height:49px;border:0px solid #f00; background-color:#fff;" src="'.$t.'"/>';
                                        } 
                             
                                }

                                //=======================MEDICINES============================    

                                $ii=0; 
                                if (!empty($code))
                                {
                                    $med='';
                                    $products = $link -> query("SELECT * FROM orders,products WHERE orders.client_id=$code AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$date'");
                                    if(! $products ){  die('Could not get data: ' . mysqli_error($link));  }                         
                                    while($row = $products->fetch_assoc())
                                    {
                                        $itm=$row['description'];				
                                        $ii++;
                                        $pos = $link -> query("SELECT posologie FROM posologie WHERE item='$itm' AND client_id='$code' AND date='$date'");
                                        if(! $pos ){ die('Could not get data: ' . mysqli_error($link)); }    
                                        while($rowp = $pos->fetch_assoc())
                                        {   
                                            $posol=$rowp['posologie']; //}
                                            $med.= '<span style=" border-bottom:0px solid #000;">'.$ii.'-'.$row['description'];
                                            $med.='<b>(<font color="red">'.$posol.'</font>)</b><br>';				 
                                            $med.='</span>';
                                        }
                                    }
                                }  
                    

                $new_client = [
                    "no"=>$i,"date"=>$date,"period"=>$per,"code"=>$code,"bene"=>$bene,"chef"=>$chef,"age"=>$agee,"sex"=>$sex,
                    "sector"=>$sector,"cell"=>$cell,"village"=>$village,'poids'=>$poids,"Taille"=>$Taille,"Temperature"=>$Temperature,"NC"=>$NC,"AC"=>$AC,
                    "Plaintes"=>$Plaintes,"sg1"=>$sg1,"sg2"=>$sg2,"sg3"=>$sg3,"sg4"=>$sg4,"sg5"=>$sg5,
                    "sg6"=>$sg6,"taux7"=>$taux7,"taux8"=>$taux8,"taux9"=>$taux9,"taux10"=>$taux10,"taux11"=>$taux11,
                    "taux12"=>$taux12,"taux13"=>$taux13,"taux14"=>$taux14,"taux15"=>$taux15,"diarhe16"=>$diarhe16,
                    "diarhe17"=>$diarhe17,"diarhe18"=>$diarhe18,"diarhe19"=>$diarhe19,"diarhe20"=>$diarhe20,
                    "diarhe21"=>$diarhe21,"diarhe22"=>$diarhe22,"diarhe23"=>$diarhe23,"diarhe24"=>$diarhe24,
                    "diarhe25"=>$diarhe25,"diarhe26"=>$diarhe26,"diarhe27"=>$diarhe27,"diarhe28"=>$diarhe28,
                    "diarhe29"=>$diarhe29,"diarhe30"=>$diarhe30,"diarhe31"=>$diarhe31,"fievre32"=>$fievre32,
                    "fievre33"=>$fievre33,"fievre34"=>$fievre34,"fievre35"=>$fievre35,"fievre36"=>$fievre36,
                    "fievre37"=>$fievre37,"fievre38"=>$fievre38,"fievre39"=>$fievre39,"fievre40"=>$fievre40,
                    "fievre41"=>$fievre41,"fievre42"=>$fievre42,"fievre43"=>$fievre43,"fievre44"=>$fievre44,
                    "fievre45"=>$fievre45,"fievre46"=>$fievre46,"fievre47"=>$fievre47,"fievre48"=>$fievre48,
                    "fievre49"=>$fievre49,"fievre50"=>$fievre50,"fievre51"=>$fievre51,"fievre52"=>$fievre52,
                    "fievre53"=>$fievre53,"fievre54"=>$fievre54,"fievre55"=>$fievre55,"fievre56"=>$fievre56,
                    "po57"=>$po57,"po58"=>$po58,"po59"=>$po59,"po60"=>$po60,"po61"=>$po61,"po62"=>$po62,
                    "po63"=>$po63,"po64"=>$po64,"po65"=>$po65,"po66"=>$po66,"anemie67"=>$anemie67,"anemie68"=>$anemie68,
                    "anemie69"=>$anemie69,"anemie70"=>$anemie70,"anemie71"=>$anemie71,"anemie72"=>$anemie72,
                    "en73"=>$en73,"en74"=>$en74,"en75"=>$en75,"en76"=>$en76,"en77"=>$en77,"en78"=>$en78,
                    "en79"=>$en79,"en80"=>$en80,"en81"=>$en81,"en82"=>$en82,"en83"=>$en83,"en84"=>$en84,
                    "en85"=>$en85,"en86"=>$en86,"en87"=>$en87,"en88"=>$en88,"en89"=>$en89,"en90"=>$en90,"en91"=>$en91,
                    "infection92"=>$infection92,"infection93"=>$infection93,"infection94"=>$infection94,
                    "infection95"=>$infection95,"infection96"=>$infection96,"infection97"=>$infection97,
                    "infection98"=>$infection98,"infection99"=>$infection99,"infection100"=>$infection100,
                    "infection101"=>$infection101,"infection102"=>$infection102,"infection103"=>$infection103,
                    "infection104"=>$infection104,"infection105"=>$infection105,"infection106"=>$infection106,
                    "infection107"=>$infection107,"infection108"=>$infection108,"infection109"=>$infection109,
                    "infection110"=>$infection110,"infection111"=>$infection111,"infection112"=>$infection112,
                    "infection113"=>$infection113,"infection114"=>$infection114,"infection115"=>$infection115,
                    "infection116"=>$infection116,"infection117"=>$infection117,"infection118"=>$infection118,
                    "infection217"=>$infection217,"infection119"=>$infection119,"infection120"=>$infection120,
                    "infection121"=>$infection121,"infection122"=>$infection122, "infection123"=>$infection123,
                    "infection124"=>$infection124,"infection125"=>$infection125,"infection126"=>$infection126,
                    "infection127"=>$infection127,"infection128"=>$infection128,"infection129"=>$infection129,
                    "infection130"=>$infection130,"infection130"=>$infection130,"infection131"=>$infection131,
                    "infection132"=>$infection132,"infection133"=>$infection133,"infection134"=>$infection134,
                    "infection135"=>$infection135,"infection136"=>$infection136,"infection137"=>$infection137,
                    "infection138"=>$infection138,"infection139"=>$infection139,"infection140"=>$infection140,
                    "infection141"=>$infection141,"infection142"=>$infection142,"infection143"=>$infection143,
                    "infection144"=>$infection144,"infection145"=>$infection145,"infection146"=>$infection146,
                    "infection147"=>$infection147,"infection148"=>$infection148,"infection149"=>$infection149,
                    "infection150"=>$infection150,"infection151"=>$infection151,"infection152"=>$infection152,
                    "infection153"=>$infection153,"infection154"=>$infection154,"infection155"=>$infection155,
                    "infection156"=>$infection156,"infection157"=>$infection157,"infection158"=>$infection158,
                    "infection159"=>$infection159,"infection160"=>$infection160,"infection161"=>$infection161,
                    "infection162"=>$infection162,"infection163"=>$infection163,"infection164"=>$infection164,
                    "infection165"=>$infection165,"infection166"=>$infection166,"infection167"=>$infection167,
                    "infection168"=>$infection168,"infection169"=>$infection169,"infection170"=>$infection170,
                    "infection171"=>$infection171,"infection172"=>$infection172,"infection173"=>$infection173,
                    "infection174"=>$infection174,"infection175"=>$infection175,"infection176"=>$infection176,
                    "infection177"=>$infection177,"infection178"=>$infection178,"infection179"=>$infection179,
                    "infection180"=>$infection180,"infection395"=>$infection395,"infection181"=>$infection181,
                    "infection182"=>$infection182,"infection183"=>$infection183,"infection184"=>$infection184,
                    "infection185"=>$infection185,"infection186"=>$infection186,"infection187"=>$infection187,
                    "infection188"=>$infection188,"infection189"=>$infection189,"infection190"=>$infection190,
                    "med"=>$med,
                    "infection191"=>$infection191,"infection192"=>$infection192,"infection193"=>$infection193,
                    "infection194"=>$infection194,"infection195"=>$infection195,"infection196"=>$infection196,
                    "infection197"=>$infection197,"infection198"=>$infection198,"infection199"=>$infection199,
                    "infection200"=>$infection200,"infection201"=>$infection201,"infection203"=>$infection203,
                    "infection204"=>$infection204,"infection205"=>$infection205,"infection206"=>$infection206,
                    "infection207"=>$infection207,"infection208"=>$infection208,"infection209"=>$infection209,
                    "fullname"=>$fullname,"signature"=>$signature
                ];
 
            }
            $client = new Reports('../cache/pcmi_full.json');
            $client->insertNewClient($new_client);

            // $cache=$link -> query("UPDATE `evaluations` SET `cache_full`=1 WHERE client_id=$code ");
        }
}

    $end=microtime(true);
    echo round($end-$start,4);