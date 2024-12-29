<!doctype html>
<html lang="en">

<head>
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon"/>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>PCMI</title>
    
</head>

<body>
<?php
error_reporting(0|1);
ini_set('memory_limit', '5000M');
ini_set('max_execution_time', 0);
?>
    <h3 class="text-center">Registre des Consultations Externes(Register for out Patient Department)</h3>
    <!-- Table Data -->
    <div style="background-color:whitesmoke; width:max-content;">
        <hr>
        <input type="text" style=" padding: 12px 20px;  margin: 8px 0;  display: inline-block;  border: 1px solid #ccc;  border-radius: 4px;  box-sizing: border-box;" id="myInput" onkeyup='tableSearch()' placeholder="search client by code">

        <table border="1" class="table" id="myTable" data-filter-control="true" data-show-search-clear-button="true" cellspacing="0" cellpadding="0">
            <tr >
                <th rowspan="4" ><center><br><br>N<sup>o</sup>  <br>d'ordre</center></th>
                <th rowspan="4">CODE</th>
                <th colspan="1" rowspan="1">Nom Enfant</th>
                <th colspan="1" rowspan="1">Age en mois</th>
                <th colspan="1" rowspan="1">Poids</th>
                <th rowspan="4"><center><br><br>NC</center></th>
                <th rowspan="4"><center><br><br>AC</center></th>
                <th rowspan="4"><center><br><br>Plaintes actuelles</center></th>
                <th colspan="12" rowspan="2" >EVALUATION (Cochez le signe présent, écriver si nécessaire) et CLASSIFICATION</th>
                <th rowspan="4">Evaluer l'alimentation<br>(enfant moin de 2 ans ou si malnutrition)</th>
                <th rowspan="4">Autres problemes</th>
                <th rowspan="2">Traitement reçu </th>
                <th rowspan="4">Conseils à la mère ou au tuteur</th>
                <th rowspan="4">Quand revenir immédiatement</th>
                <th rowspan="4">Référé à</th>
                <th rowspan="4">SUIVI</th>
                <th rowspan="4">Nom, Prenom et Signature du Prestataire</th>

            </tr>
            <tr>
                <th colspan="1" rowspan="1">Nom Parents</th>
                <th colspan="1" rowspan="1"> </th>
                <th colspan="1" rowspan="1">Taille</th>
            </tr>
            <tr>
                <th rowspan="2">Addresse <br>(Secteur/village)</th>
                <th rowspan="2">Sexe</th>
                <th rowspan="2">To</th>
                <th rowspan="2">Signes Generaux de danger</th>
                <th rowspan="2">Toux et/ou Difficultés Respiratoirres</th>
                <th rowspan="2">Diarrhée</th>
                <th colspan="2">Fievre</th>
                <th rowspan="2">Problemes d'oreille</th>
                <th rowspan="2">Anemie</th>
                <th rowspan="2">Etat Nutritionnel</th>
                <th rowspan="2">Infection à VIH </th>
                <th rowspan="2">Risque de TB </th>
                <th rowspan="2">Etat vaccinal </th>
                <th rowspan="2">Vitamine A et Déparasitage </th>
                <th rowspan="2">Médicaments reçus/dose(Qté, #fois/jr et # de jrs) </th>
                
            </tr>
            <tr>
                <th>num</th>
                <th>num</th>
                <!-- <th>num</th>
                <th>num</th>
                <th>num</th>
                <th>num</th>
                <th>num</th> -->
            </tr>
            <?php 
                include('link.php');
                $image_check_ticked='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />';
                $image_check_box='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />';
                $i=0;
                $query1 = "SELECT DISTINCT evaluations.client_id,evaluations.date FROM evaluations ORDER BY evaluations.date ASC";
                $result1 = mysqli_query($link,$query1);
                while ($row1 = mysqli_fetch_array($result1)) {
                    $code=$row1['client_id'];
                    $date=$row1['date'];
                    $query2 = "SELECT beneficiary,chef,age,sex FROM clients WHERE client_id=$code";
                    $result2 = mysqli_query($link,$query2);
                    while ($row2 = mysqli_fetch_array($result2)) {
                        $i++;
                        $age=$row2['age'];
                        $sex=$row2['sex'];
                        $year=strtotime(date('Y-m-d'));
                        //-----------Poids------------------
                        $query3 = "SELECT value FROM evaluations WHERE pcmid=210 AND evaluations.date='$date' AND client_id=$code";
                        $result3 = mysqli_query($link,$query3);
                        while ($row3 = mysqli_fetch_array($result3)) {
                            $Poids=$row3['value'];
                        }
                        //-----------Taille------------------
                        $query3 = "SELECT value FROM evaluations WHERE pcmid=211 AND evaluations.date='$date' AND client_id=$code";
                        $result3 = mysqli_query($link,$query3);
                        while ($row3 = mysqli_fetch_array($result3)) {
                            $Taille=$row3['value'];
                        }

                        //-----------Temperature--------------
                        $query3 = "SELECT value FROM evaluations WHERE pcmid=212 AND evaluations.date='$date' AND client_id=$code";
                        $result3 = mysqli_query($link,$query3);
                        while ($row3 = mysqli_fetch_array($result3)) {
                            $Temperature=$row3['value'];
                        }

                        //------------------NC----------------
                        $NC='';
                        $query3 = "SELECT value FROM evaluations WHERE pcmid=214 AND evaluations.date='$date' AND client_id=$code";
                        $result3 = mysqli_query($link,$query3);
                        // while ($row3 = mysqli_fetch_array($result3)) {
                        if($qry_ret=mysqli_num_rows($result3)>0){ 
                            $NC='<span style="font-color:black; font-size:16px;">&#10003;</span>';
                        }                    
                        
                        //------------------AC----------------
                        $AC='';
                        $query3 = "SELECT pcmid FROM evaluations WHERE pcmid=213 AND evaluations.date='$date' AND client_id=$code";
                        $result3 = mysqli_query($link,$query3);
                        if($qry_ret=mysqli_num_rows($result3)>0){ 
                            $AC='<span style="font-color:black; font-size:16px;">&#10003;</span>';
                        }

                        //-------------Plaintes---------------
                        $query3 = "SELECT comment FROM evaluations WHERE pcmid=215 AND evaluations.date='$date' AND client_id=$code";
                        $result3 = mysqli_query($link,$query3);
                        while ($row3 = mysqli_fetch_array($result3)) {
                            $Plaintes=$row3['comment'];
                        }                    
                        
                        //-------Signes Generaux de danger-----
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=1";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $sg1=$image_check_ticked;
                            }
                            else{
                                $sg1=$image_check_box;
                            }
                        //============================================
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=2";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $sg2=$image_check_ticked;
                            }
                            else{
                                $sg2=$image_check_box;
                            }
                        //============================================
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=3";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $sg3=$image_check_ticked;
                            }
                            else{
                                $sg3=$image_check_box;
                            }
                        //============================================
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=4";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $sg4=$image_check_ticked;
                            }
                            else{
                                $sg4=$image_check_box;
                            }
                            
                        //============================================
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=5";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $sg5=$image_check_ticked;
                            }
                            else{
                                $sg5=$image_check_box;
                            }    
                        //============================================
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=6";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $sg6='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;No';
                            }
                            else{
                                $sg6='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;No';
                            }    
                        //-------------Toux et/ou Difficultés Respiratoirres-------------------
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=7";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $taux7='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;No';
                            }
                            else{
                                $taux7='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;No';
                            }  
                        //==================================================     
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=8";
                        $retval_select = mysqli_query($link,$select);
                        while ($row3 = mysqli_fetch_array($retval_select)) {                        
                                $taux8=$row3['value'];
                            }                        
                            
                        //==================================================     
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=9";
                        $retval_select = mysqli_query($link,$select);
                        while ($row3 = mysqli_fetch_array($retval_select)) {                        
                            $taux9=$row3['value'];
                        }                       
                            
                        //==================================================     
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=10";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $taux10=$image_check_ticked;
                            }
                            else{
                                $taux10=$image_check_box;
                            } 
                            
                        //==================================================     
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=11";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $taux11=$image_check_ticked;
                            }
                            else{
                                $taux11=$image_check_box;
                            } 
                            
                        //==================================================     
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=12";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $taux12=$image_check_ticked;
                            }
                            else{
                                $taux12=$image_check_box;
                            }   
                            
                        //==================================================     
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=13";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $taux13=$image_check_ticked;
                            }
                            else{
                                $taux13=$image_check_box;
                            }   
                            
                        //==================================================     
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=14";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $taux14=$image_check_ticked;
                            }
                            else{
                                $taux14=$image_check_box;
                            }   
                            
                        //==================================================     
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=15";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $taux15=$image_check_ticked;
                            }
                            else{
                                $taux15=$image_check_box;
                            }

                        //--------------------Diarrhée-------------------------
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=16";
                        $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe16='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;No';
                        }
                        else{
                            $diarhe16='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;No';
                        }  

                        //==========================================================
                        $diarhe216=0;
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=216";
                        $retval_select = mysqli_query($link,$select);
                        while ($row3 = mysqli_fetch_array($retval_select)) {                        
                            $diarhe216=$row3['value'];
                        }       

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=17";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $diarhe17=$image_check_ticked;
                            }
                            else{
                                $diarhe17=$image_check_box;
                            }

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=18";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $diarhe18=$image_check_ticked;
                            }
                            else{
                                $diarhe18=$image_check_box;
                            }

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=19";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $diarhe19=$image_check_ticked;
                            }
                            else{
                                $diarhe19=$image_check_box;
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=20";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $diarhe20=$image_check_ticked;
                            }
                            else{
                                $diarhe20=$image_check_box;
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=21";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $diarhe21=$image_check_ticked;
                            }
                            else{
                                $diarhe21=$image_check_box;
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=22";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $diarhe22=$image_check_ticked;
                            }
                            else{
                                $diarhe22=$image_check_box;
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=23";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $diarhe23=$image_check_ticked;
                            }
                            else{
                                $diarhe23=$image_check_box;
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=24";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $diarhe24=$image_check_ticked;
                            }
                            else{
                                $diarhe24=$image_check_box;
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=25";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $diarhe25=$image_check_ticked;
                            }
                            else{
                                $diarhe25=$image_check_box;
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=26";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $diarhe26=$image_check_ticked;
                            }
                            else{
                                $diarhe26=$image_check_box;
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=27";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $diarhe27=$image_check_ticked;
                            }
                            else{
                                $diarhe27=$image_check_box;
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=28";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $diarhe28=$image_check_ticked;
                            }
                            else{
                                $diarhe28=$image_check_box;
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=29";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $diarhe29=$image_check_ticked;
                            }
                            else{
                                $diarhe29=$image_check_box;
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=30";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $diarhe30=$image_check_ticked;
                            }
                            else{
                                $diarhe30=$image_check_box;
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=31";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $diarhe31=$image_check_ticked;
                            }
                            else{
                                $diarhe31=$image_check_box;
                            } 
                            
                        //--------------------Fievre---------------------------------    

                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=32";
                        $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $fievre32='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;No';
                        }
                        else{
                            $fievre32='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;No';
                        }  

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=33";
                        $retval_select = mysqli_query($link,$select);
                        while ($row3 = mysqli_fetch_array($retval_select)) {                        
                            $fievre33=$row3['value'];
                        }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=34";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $fievre34=$image_check_ticked;
                            }
                            else{
                                $fievre34=$image_check_box;
                            }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=35";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $fievre35=$image_check_ticked;
                            }
                            else{
                                $fievre35=$image_check_box;
                            }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=36";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $fievre36=$image_check_ticked;
                            }
                            else{
                                $fievre36=$image_check_box;
                            }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=37";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $fievre37=$image_check_ticked;
                            }
                            else{
                                $fievre37=$image_check_box;
                            }
                            
                        //==========================================================  
                        $fievre38='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;Positif(+)<br> &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp; Negatif(-)<br>';
                        $products = "SELECT act,act_id FROM orders,acts WHERE orders.client_id=$code AND orders.item=acts.act_id AND orders.type='laboratoire' AND orders.date='$date' AND item IN (8,107,117)";
                            $retval = mysqli_query($link,$products);                                             
                            if($ret=mysqli_num_rows($retval)>0){ 
                                while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                                    {				
                                        $actid=$row['act_id'];		 		                                      
                                        $com="SELECT pos_neg_result FROM acts,lab_results WHERE acts.act_id=lab_results.exam_id AND lab_results.client_id=$code AND lab_results.date='$date' AND lab_results.exam_id=$actid";
                                        $com_run=mysqli_query($link,$com);
                                        // if(!$com_run){ die('Could not get data:'.mysqli_error($link));	 }
                                        while($rws=mysqli_fetch_array($com_run,MYSQLI_ASSOC))
                                        {
                                            $resultx=$rws['pos_neg_result'];
                                            if($resultx=='1'){ $fievre38='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;Positif(+)<br> &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp; Negatif(-)<br>'; }
                                            else{
                                                // $fievre38='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;Positif(+)<br> &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp; Negatif(-)<br>';
                                            }                                       
                                        }
                                    }
                            }  

                        // $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=38";
                        // $retval_select = mysqli_query($link,$select);
                        //     if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                        //         $fievre38='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;Positif(+)<br> &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp; Negatif(-)<br>';
                        //     }
                        //     else{
                        //         $fievre38='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;Positif(+)<br> &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp; Negatif(-)<br>';
                        //     }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=39";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $fievre39=$image_check_ticked;
                            }
                            else{
                                $fievre39=$image_check_box;
                            }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=40";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $fievre40=$image_check_ticked;
                            }
                            else{
                                $fievre40=$image_check_box;
                            }

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=41";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $fievre41=$image_check_ticked;
                            }
                            else{
                                $fievre41=$image_check_box;
                            }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=42";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $fievre42=$image_check_ticked;
                            }
                            else{
                                $fievre42=$image_check_box;
                            }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=43";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $fievre43=$image_check_ticked;
                            }
                            else{
                                $fievre43=$image_check_box;
                            }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=44";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $fievre44=$image_check_ticked;
                            }
                            else{
                                $fievre44=$image_check_box;
                            }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=45";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $fievre45=$image_check_ticked;
                            }
                            else{
                                $fievre45=$image_check_box;
                            }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=46";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $fievre46=$image_check_ticked;
                            }
                            else{
                                $fievre46=$image_check_box;
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=47";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $fievre47=$image_check_ticked;
                            }
                            else{
                                $fievre47=$image_check_box;
                            } 

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=48";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $fievre48=$image_check_ticked;
                            }
                            else{
                                $fievre48=$image_check_box;
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=49";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $fievre49='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;No';
                            }
                            else{
                                $fievre49='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;No';
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=50";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $fievre50=$image_check_ticked;
                            }
                            else{
                                $fievre50=$image_check_box;
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=51";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $fievre51=$image_check_ticked;
                            }
                            else{
                                $fievre51=$image_check_box;
                            }                         

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=52";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $fievre52=$image_check_ticked;
                            }
                            else{
                                $fievre52=$image_check_box;
                            } 

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=53";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $fievre53=$image_check_ticked;
                            }
                            else{
                                $fievre53=$image_check_box;
                            }  
                            
                            //==========================================================    
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=54";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $fievre54=$image_check_ticked;
                                }
                                else{
                                    $fievre54=$image_check_box;
                                }                        

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=55";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $fievre55=$image_check_ticked;
                            }
                            else{
                                $fievre55=$image_check_box;
                            } 

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=56";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $fievre56=$image_check_ticked;
                            }
                            else{
                                $fievre56=$image_check_box;
                            } 

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=57";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $fievre57=$image_check_ticked;
                            }
                            else{
                                $fievre57=$image_check_box;
                            } 


                        //----------------Problemes d'oreille -----------------------
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=57";
                        $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $po57='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;No';
                        }
                        else{
                            $po57='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;No';
                        }  

                        //==========================================================
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=58";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $po58=$image_check_ticked;
                            }
                            else{
                                $po58=$image_check_box;
                            }

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=59";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $po59=$image_check_ticked;
                            }
                            else{
                                $po59=$image_check_box;
                            } 
                            
                        //========================================================== 
                        $po60=0;   
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=60";
                        $retval_select = mysqli_query($link,$select);
                        while ($row3 = mysqli_fetch_array($retval_select)) {                        
                            $po60=$row3['value'];
                        }                       
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=61";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $po61=$image_check_ticked;
                            }
                            else{
                                $po61=$image_check_box;
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=62";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $po62=$image_check_ticked;
                            }
                            else{
                                $po62=$image_check_box;
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=63";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $po63=$image_check_ticked;
                            }
                            else{
                                $po63=$image_check_box;
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=64";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $po64=$image_check_ticked;
                            }
                            else{
                                $po64=$image_check_box;
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=65";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $po65=$image_check_ticked;
                            }
                            else{
                                $po65=$image_check_box;
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=66";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $po66=$image_check_ticked;
                            }
                            else{
                                $po66=$image_check_box;
                            }                         


                        //-----------------Anemie------------------------------
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=67";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $anemie67=$image_check_ticked;
                            }
                            else{
                                $anemie67=$image_check_box;
                            }       
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=68";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $anemie68=$image_check_ticked;
                            }
                            else{
                                $anemie68=$image_check_box;
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=69";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $anemie69=$image_check_ticked;
                            }
                            else{
                                $anemie69=$image_check_box;
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=70";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $anemie70=$image_check_ticked;
                            }
                            else{
                                $anemie70=$image_check_box;
                            } 
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=71";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $anemie71=$image_check_ticked;
                            }
                            else{
                                $anemie71=$image_check_box;
                            }                         
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=72";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $anemie72=$image_check_ticked;
                            }
                            else{
                                $anemie72=$image_check_box;
                            } 

                        //---------------Etat Nutritionnel--------------------
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=73";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $en73='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;No';
                            }
                            else{
                                $en73='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;No';
                            }    
                        
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=74";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $en74='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;No';
                            }
                            else{
                                $en74='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;No';
                            } 

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=75";
                        $retval_select = mysqli_query($link,$select);
                        while ($row3 = mysqli_fetch_array($retval_select)) {                        
                                $en75=$row3['value'];
                        }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=76";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $en76='<span style="font-color:black; font-size:16px;">&#10003;</span>';
                            }
                            else{
                                // $en76=$image_check_box;
                                $en76='';
                            }                         

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=77";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $en77='<span style="font-color:black; font-size:16px;">&#10003;</span>';
                            }
                            else{
                                // $en77=$image_check_box;
                                $en77='';
                            } 

                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=78";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $en78='<span style="font-color:black; font-size:16px;">&#10003;</span>';
                            }
                            else{
                                // $en78=$image_check_box;
                                $en78='';
                            }   
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=79";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $en79='<span style="font-color:black; font-size:16px;">&#10003;</span>';
                            }
                            else{
                                // $en79=$image_check_box;
                                $en79='';
                            }     
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=80";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $en80='<span style="font-color:black; font-size:16px;">&#10003;</span>';
                            }
                            else{
                                // $en80=$image_check_box;
                                $en80='';
                            }   
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=81";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $en81='<span style="font-color:black; font-size:16px;">&#10003;</span>';
                            }
                            else{
                                // $en81=$image_check_box;
                                $en81='';
                            }    
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=82";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $en82='<span style="font-color:black; font-size:16px;">&#10003;</span>';
                            }
                            else{
                                // $en82=$image_check_box;
                                $en82='';
                            }   
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=83";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $en83='<span style="font-color:black; font-size:16px;">&#10003;</span>';
                            }
                            else{
                                // $en83=$image_check_box;
                                $en83='';
                            }    
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=84";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $en84='<span style="font-color:black; font-size:16px;">&#10003;</span>';
                            }
                            else{
                                // $en84=$image_check_box;
                                $en84='';
                            }  
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=85";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $en85=$image_check_ticked;
                            }
                            else{
                                $en85=$image_check_box;
                            }    
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=86";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $en86=$image_check_ticked;
                            }
                            else{
                                $en86=$image_check_box;
                            }  
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=87";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $en87=$image_check_ticked;
                            }
                            else{
                                $en87=$image_check_box;
                            }  
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=88";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $en88=$image_check_ticked;
                            }
                            else{
                                $en88=$image_check_box;
                            }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=89";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $en89=$image_check_ticked;
                            }
                            else{
                                $en89=$image_check_box;
                            }
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=90";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $en90=$image_check_ticked;
                            }
                            else{
                                $en90=$image_check_box;
                            }  
                            
                        //==========================================================    
                        $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=91";
                        $retval_select = mysqli_query($link,$select);
                            if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                $en91=$image_check_ticked;
                            }
                            else{
                                $en91=$image_check_box;
                            } 

                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=92";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection92=$image_check_ticked;
                                }
                                else{
                                    $infection92=$image_check_box;
                                }  
                                
                            //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=93";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection93=$image_check_ticked;
                                }
                                else{
                                    $infection93=$image_check_box;
                                }  
                            //====================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=94";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection94=$image_check_ticked;
                                }
                                else{
                                    $infection94=$image_check_box;
                                }  
                            //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=95";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection95='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;No';
                                }
                                else{
                                    $infection95='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;No';
                                }  
                            //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection96='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;No';
                                }
                                else{
                                    $infection96='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;No';
                                }  
        
                            //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=97";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection97=$image_check_ticked;
                                }
                                else{
                                    $infection97=$image_check_box;
                                }  
        
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=98";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection98=$image_check_ticked;
                                 }
                                 else{
                                     $infection98=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=99";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection99=$image_check_ticked;
                                 }
                                 else{
                                     $infection99=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=100";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection100=$image_check_ticked;
                                 }
                                 else{
                                     $infection100=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=101";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection101=$image_check_ticked;
                                 }
                                 else{
                                     $infection101=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=102";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection102=$image_check_ticked;
                                 }
                                 else{
                                     $infection102=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=103";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection103=$image_check_ticked;
                                 }
                                 else{
                                     $infection103=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=104";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection104=$image_check_ticked;
                                 }
                                 else{
                                     $infection104=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=105";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection105=$image_check_ticked;
                                 }
                                 else{
                                     $infection105=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=106";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection106=$image_check_ticked;
                                 }
                                 else{
                                     $infection106=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=107";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection107=$image_check_ticked;
                                 }
                                 else{
                                     $infection107=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=108";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection108=$image_check_ticked;
                                 }
                                 else{
                                     $infection108=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=109";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection109=$image_check_ticked;
                                 }
                                 else{
                                     $infection109=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=110";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection110=$image_check_ticked;
                                 }
                                 else{
                                     $infection110=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=111";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection111=$image_check_ticked;
                                 }
                                 else{
                                     $infection111=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=112";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection112=$image_check_ticked;
                                 }
                                 else{
                                     $infection112=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=113";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection113=$image_check_ticked;
                                 }
                                 else{
                                     $infection113=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=114";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection114=$image_check_ticked;
                                 }
                                 else{
                                     $infection114=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=115";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection115=$image_check_ticked;
                                 }
                                 else{
                                     $infection115=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=116";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection116=$image_check_ticked;
                                 }
                                 else{
                                     $infection116=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=117";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection117=$image_check_ticked;
                                 }
                                 else{
                                     $infection117=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=118";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection118=$image_check_ticked;
                                 }
                                 else{
                                     $infection118=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=119";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection119=$image_check_ticked;
                                 }
                                 else{
                                     $infection119=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=217";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection217=$image_check_ticked;
                                 }
                                 else{
                                     $infection217=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=120";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection120=$image_check_ticked;
                                 }
                                 else{
                                     $infection120=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=121";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection121=$image_check_ticked;
                                 }
                                 else{
                                     $infection121=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=122";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection122=$image_check_ticked;
                                 }
                                 else{
                                     $infection122=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=123";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection123=$image_check_ticked;
                                 }
                                 else{
                                     $infection123=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=124";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection124='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;Haut &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;Faible';
                                 }
                                 else{
                                     $infection124='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;Haut &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;Faible';
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=125";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection125=$image_check_ticked;
                                 }
                                 else{
                                     $infection125=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=126";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection126=$image_check_ticked;
                                 }
                                 else{
                                     $infection126=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=127";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection127='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;(+), &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;(-)';
                                 }
                                 else{
                                     $infection127='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;(+), &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;(-)';
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=128";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection128=$image_check_ticked;
                                 }
                                 else{
                                     $infection128=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=129";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection129=$image_check_ticked;
                                 }
                                 else{
                                     $infection129=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=130";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection130=$image_check_ticked;
                                 }
                                 else{
                                     $infection130=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=131";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection131=$image_check_ticked;
                                 }
                                 else{
                                     $infection131=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=132";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection132=$image_check_ticked;
                                 }
                                 else{
                                     $infection132=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=133";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection133=$image_check_ticked;
                                 }
                                 else{
                                     $infection133=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=134";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection134=$image_check_ticked;
                                 }
                                 else{
                                     $infection134=$image_check_box;
                                 }  
                            //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=135";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection135=$image_check_ticked;
                                }
                                else{
                                    $infection135=$image_check_box;
                                }  
        
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=136";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection136=$image_check_ticked;
                                 }
                                 else{
                                     $infection136=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=137";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection137=$image_check_ticked;
                                 }
                                 else{
                                     $infection137=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=138";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection138=$image_check_ticked;
                                 }
                                 else{
                                     $infection138=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=139";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection139=$image_check_ticked;
                                 }
                                 else{
                                     $infection139=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=140";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection140=$image_check_ticked;
                                 }
                                 else{
                                     $infection140=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=141";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection141=$image_check_ticked;
                                 }
                                 else{
                                     $infection141=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=142";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection142=$image_check_ticked;
                                 }
                                 else{
                                     $infection142=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=143";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection143=$image_check_ticked;
                                 }
                                 else{
                                     $infection143=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=144";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection144=$image_check_ticked;
                                 }
                                 else{
                                     $infection144=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=145";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection145=$image_check_ticked;
                                 }
                                 else{
                                     $infection145=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=146";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection146=$image_check_ticked;
                                 }
                                 else{
                                     $infection146=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=147";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection147=$image_check_ticked;
                                 }
                                 else{
                                     $infection147=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=148";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection148=$image_check_ticked;
                                 }
                                 else{
                                     $infection148=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=149";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection149=$image_check_ticked;
                                 }
                                 else{
                                     $infection149=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=150";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection150=$image_check_ticked;
                                 }
                                 else{
                                     $infection150=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=151";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection151=$image_check_ticked;
                                 }
                                 else{
                                     $infection151=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=152";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection152=$image_check_ticked;
                                 }
                                 else{
                                     $infection152=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=153";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection153=$image_check_ticked;
                                 }
                                 else{
                                     $infection153=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=154";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection154=$image_check_ticked;
                                 }
                                 else{
                                     $infection154=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=155";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection155=$image_check_ticked;
                                 }
                                 else{
                                     $infection155=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=156";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection156=$image_check_ticked;
                                 }
                                 else{
                                     $infection156=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=157";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection157=$image_check_ticked;
                                 }
                                 else{
                                     $infection157=$image_check_box;
                                 }  
         
                             //===================================================
                             $infection158=0;
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=158";
                             $retval_select = mysqli_query($link,$select);
                             while ($row3 = mysqli_fetch_array($retval_select)) {                        
                                $infection158=$row3['comment'];
                            }
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=159";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection159=$image_check_ticked;
                                 }
                                 else{
                                     $infection159=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=160";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection160=$image_check_ticked;
                                 }
                                 else{
                                     $infection160=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=161";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection161=$image_check_ticked;
                                 }
                                 else{
                                     $infection161=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=162";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection162=$image_check_ticked;
                                 }
                                 else{
                                     $infection162=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=163";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection163=$image_check_ticked;
                                 }
                                 else{
                                     $infection163=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=164";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection164=$image_check_ticked;
                                 }
                                 else{
                                     $infection164=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=165";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection165=$image_check_ticked;
                                 }
                                 else{
                                     $infection165=$image_check_box;
                                 }  
         
                             //===================================================
                             $infection166=0;
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=166";
                             $retval_select = mysqli_query($link,$select);
                             while ($row3 = mysqli_fetch_array($retval_select)) {                        
                                $infection166=$row3['comment'];
                            }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=167";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection167=$image_check_ticked;
                                 }
                                 else{
                                     $infection167=$image_check_box;
                                 }  
         
                             //===================================================
                             $infection168=0;
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=168";
                             $retval_select = mysqli_query($link,$select);
                             while ($row3 = mysqli_fetch_array($retval_select)) {                        
                                $infection168=$row3['comment'];
                            }
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=169";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection169='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;No';
                                 }
                                 else{
                                     $infection169='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;No';
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=170";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection170='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;No';
                                 }
                                 else{
                                     $infection170='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;No';
                                 }  
         
                             //===================================================
                             $infection171=0;
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=171";
                             $retval_select = mysqli_query($link,$select);
                             while ($row3 = mysqli_fetch_array($retval_select)) {                        
                                $infection171=$row3['value'];
                            }  
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=172";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection172='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;No';
                                 }
                                 else{
                                     $infection172='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot73.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot72.png" />&nbsp;No';
                                 }  
         
                             //===================================================
                             $infection173=0;
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=173";
                             $retval_select = mysqli_query($link,$select);
                             while ($row3 = mysqli_fetch_array($retval_select)) {                        
                                $infection173=$row3['comment'];
                            }  
         
                             //===================================================
                             $infection174=0;
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=174";
                             $retval_select = mysqli_query($link,$select);
                             while ($row3 = mysqli_fetch_array($retval_select)) {                        
                                $infection174=$row3['value'];
                            }  
         
                             //===================================================
                             $infection175=0;
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=175";
                             $retval_select = mysqli_query($link,$select);
                             while ($row3 = mysqli_fetch_array($retval_select)) {                        
                                $infection175=$row3['value'];
                            }
         
                             //===================================================
                             $infection176=0;
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=176";
                             $retval_select = mysqli_query($link,$select);
                             while ($row3 = mysqli_fetch_array($retval_select)) {                        
                                $infection176=$row3['comment'];
                            }
         
                             //===================================================
                             $infection177=0;
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=177";
                             $retval_select = mysqli_query($link,$select);
                             while ($row3 = mysqli_fetch_array($retval_select)) {                        
                                $infection177=$row3['comment'];
                            }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=178";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection178=$image_check_ticked;
                                 }
                                 else{
                                     $infection178=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=179";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection179=$image_check_ticked;
                                 }
                                 else{
                                     $infection179=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=180";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection180=$image_check_ticked;
                                 }
                                 else{
                                     $infection180=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=395";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection395=$image_check_ticked;
                                 }
                                 else{
                                     $infection395=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=181";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection181=$image_check_ticked;
                                 }
                                 else{
                                     $infection181=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=182";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection182=$image_check_ticked;
                                 }
                                 else{
                                     $infection182=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=183";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection183=$image_check_ticked;
                                 }
                                 else{
                                     $infection183=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=184";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection184=$image_check_ticked;
                                 }
                                 else{
                                     $infection184=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=185";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection185=$image_check_ticked;
                                 }
                                 else{
                                     $infection185=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=186";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection186=$image_check_ticked;
                                 }
                                 else{
                                     $infection186=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=187";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection187=$image_check_ticked;
                                 }
                                 else{
                                     $infection187=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=188";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection188=$image_check_ticked;
                                 }
                                 else{
                                     $infection188=$image_check_box;
                                 }  
         
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=189";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection189=$image_check_ticked;
                                }
                                else{
                                    $infection189=$image_check_box;
                                }  
        
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=190";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection190=$image_check_ticked;
                                }
                                else{
                                    $infection190=$image_check_box;
                                }  
        
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=191";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection191=$image_check_ticked;
                                }
                                else{
                                    $infection191=$image_check_box;
                                }  
        
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=192";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection192=$image_check_ticked;
                                }
                                else{
                                    $infection192=$image_check_box;
                                }  
        
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=193";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection193=$image_check_ticked;
                                }
                                else{
                                    $infection193=$image_check_box;
                                }  
        
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=194";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection194=$image_check_ticked;
                                }
                                else{
                                    $infection194=$image_check_box;
                                }  
        
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=195";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection195=$image_check_ticked;
                                }
                                else{
                                    $infection195=$image_check_box;
                                }  
        
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=196";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection196=$image_check_ticked;
                                }
                                else{
                                    $infection196=$image_check_box;
                                }  
        
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=197";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection197=$image_check_ticked;
                                }
                                else{
                                    $infection197=$image_check_box;
                                }  
        
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=198";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection198=$image_check_ticked;
                                 }
                                 else{
                                     $infection198=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=199";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection199=$image_check_ticked;
                                 }
                                 else{
                                     $infection199=$image_check_box;
                                 }  
         
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=200";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection200=$image_check_ticked;
                                }
                                else{
                                    $infection200=$image_check_box;
                                }  
        
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=201";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection201=$image_check_ticked;
                                 }
                                 else{
                                     $infection201=$image_check_box;
                                 }  
         
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=202";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection202=$image_check_ticked;
                                }
                                else{
                                    $infection202=$image_check_box;
                                }  
        
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=203";
                             $retval_select = mysqli_query($link,$select);
                             while ($row3 = mysqli_fetch_array($retval_select)) {                        
                                $infection203=$row3['comment'];
                            }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=204";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection204=$image_check_ticked;
                                 }
                                 else{
                                     $infection204=$image_check_box;
                                 }  
         
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=205";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection205=$image_check_ticked;
                                }
                                else{
                                    $infection205=$image_check_box;
                                }  
        
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=206";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection206=$image_check_ticked;
                                 }
                                 else{
                                     $infection206=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=207";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection207=$image_check_ticked;
                                 }
                                 else{
                                     $infection207=$image_check_box;
                                 }  
         
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=208";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection208=$image_check_ticked;
                                }
                                else{
                                    $infection208=$image_check_box;
                                }  
        
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=209";
                            $retval_select = mysqli_query($link,$select);
                            while ($row3 = mysqli_fetch_array($retval_select)) {                        
                                $infection209=$row3['comment'];
                            }  
        
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection96x=$image_check_ticked;
                                }
                                else{
                                    $infection96x=$image_check_box;
                                }  
        
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection96x=$image_check_ticked;
                                }
                                else{
                                    $infection96x=$image_check_box;
                                }  
        
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection96x=$image_check_ticked;
                                }
                                else{
                                    $infection96x=$image_check_box;
                                }  
        
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection96x=$image_check_ticked;
                                 }
                                 else{
                                     $infection96x=$image_check_box;
                                 }  
         
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection96x=$image_check_ticked;
                                }
                                else{
                                    $infection96x=$image_check_box;
                                }  
        
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection96x=$image_check_ticked;
                                 }
                                 else{
                                     $infection96x=$image_check_box;
                                 }  
         
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection96x=$image_check_ticked;
                                }
                                else{
                                    $infection96x=$image_check_box;
                                }  
        
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection96x=$image_check_ticked;
                                 }
                                 else{
                                     $infection96x=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection96x=$image_check_ticked;
                                 }
                                 else{
                                     $infection96x=$image_check_box;
                                 }  
         
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection96x=$image_check_ticked;
                                }
                                else{
                                    $infection96x=$image_check_box;
                                }  
        
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection96x=$image_check_ticked;
                                 }
                                 else{
                                     $infection96x=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection96x=$image_check_ticked;
                                 }
                                 else{
                                     $infection96x=$image_check_box;
                                 }  
         
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection96x=$image_check_ticked;
                                }
                                else{
                                    $infection96x=$image_check_box;
                                }  
        
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection96x=$image_check_ticked;
                                 }
                                 else{
                                     $infection96x=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection96x=$image_check_ticked;
                                 }
                                 else{
                                     $infection96x=$image_check_box;
                                 }  
         
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection96x=$image_check_ticked;
                                }
                                else{
                                    $infection96x=$image_check_box;
                                }  
        
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection96x=$image_check_ticked;
                                }
                                else{
                                    $infection96x=$image_check_box;
                                }  
        
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection96x=$image_check_ticked;
                                 }
                                 else{
                                     $infection96x=$image_check_box;
                                 }  
         
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection96x=$image_check_ticked;
                                }
                                else{
                                    $infection96x=$image_check_box;
                                }  
        
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection96x=$image_check_ticked;
                                 }
                                 else{
                                     $infection96x=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection96x=$image_check_ticked;
                                 }
                                 else{
                                     $infection96x=$image_check_box;
                                 }  
         
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection96x=$image_check_ticked;
                                }
                                else{
                                    $infection96x=$image_check_box;
                                }  
        
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection96x=$image_check_ticked;
                                 }
                                 else{
                                     $infection96x=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection96x=$image_check_ticked;
                                 }
                                 else{
                                     $infection96x=$image_check_box;
                                 }  
         
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection96x=$image_check_ticked;
                                }
                                else{
                                    $infection96x=$image_check_box;
                                }  
        
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection96x=$image_check_ticked;
                                 }
                                 else{
                                     $infection96x=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection96x=$image_check_ticked;
                                 }
                                 else{
                                     $infection96x=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection96x=$image_check_ticked;
                                 }
                                 else{
                                     $infection96x=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection96x=$image_check_ticked;
                                 }
                                 else{
                                     $infection96x=$image_check_box;
                                 }  
         
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection96x=$image_check_ticked;
                                 }
                                 else{
                                     $infection96x=$image_check_box;
                                 }  
         
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection96x=$image_check_ticked;
                                }
                                else{
                                    $infection96x=$image_check_box;
                                }  
        
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection96x=$image_check_ticked;
                                 }
                                 else{
                                     $infection96x=$image_check_box;
                                 }  
         
                             //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection96x=$image_check_ticked;
                                }
                                else{
                                    $infection96x=$image_check_box;
                                }  
        
                             //===================================================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                             $retval_select = mysqli_query($link,$select);
                                 if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                     $infection96x=$image_check_ticked;
                                 }
                                 else{
                                     $infection96x=$image_check_box;
                                 }  

                            //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=397";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection397=$image_check_ticked;
                                }
                                else{
                                    $infection397=$image_check_box;
                                }  

                            //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=398";
                            $retval_select = mysqli_query($link,$select);
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                                    $infection398=$image_check_ticked;
                                }
                                else{
                                    $infection398=$image_check_box;
                                } 

                            //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=398";
                            $retval_select = mysqli_query($link,$select);
                            while ($row3 = mysqli_fetch_array($retval_select)) {                        
                                $infections398=$row3['comment'];
                            }  

                            //===================================================
                            $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=189";
                            $retval_select = mysqli_query($link,$select);
                            while ($row3 = mysqli_fetch_array($retval_select)) {                        
                                $infections189=$row3['comment'];
                            } 
                             //====================USERNAME & SIGNATURE===============================
                             $select  = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date'";
                             $retval_select = mysqli_query($link,$select);
                             while($ro = mysqli_fetch_array($retval_select, MYSQLI_ASSOC))
                                {	                           
                                    $use_id=$ro['user_id'];
                            $sig = "SELECT * FROM users WHERE id='$use_id'";
                            $retval = mysqli_query($link,$sig);
                            // if(! $retval ){ die('Could not get data: ' . mysqli_error($link)); }              
                                    while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                                    {	$fullname=$row['fullname'];
                                    // echo '<span style="font-size:20px; margin:15px;">'.$fullname.'</span>';
                                    }
                                        $sig = "SELECT * FROM signatures WHERE client_id='$use_id'";
                                        $retval = mysqli_query($link,$sig);
                                        // if(! $retval ){ die('Could not get data: ' . mysqli_error($link)); }              
                                        while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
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
                                        $products = "SELECT * FROM orders,products WHERE orders.client_id=$code AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$date'";
                                        $retval = mysqli_query($link,$products);
                                        if(! $retval ){  die('Could not get data: ' . mysqli_error($link));  }                         
                                        while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                                        {
                                        $itm=$row['description'];				
                                        $ii++;
                                        // $med= '<span style=" border-bottom:0px solid #000;"><br><br>'.$ii.'-'.$row['description'];
                                        $pos = "SELECT posologie FROM posologie WHERE item='$itm' AND client_id='$code' AND date='$date'";
                                        $retval1 = mysqli_query($link,$pos);
                                        if(! $retval1 ){ die('Could not get data: ' . mysqli_error($link)); }    
                                        while($rowp = mysqli_fetch_array($retval1, MYSQLI_ASSOC))
                                        { $posol=$rowp['posologie']; //}
                                        $med.= '<span style=" border-bottom:0px solid #000;">'.$ii.'-'.$row['description'];
                                        $med.='<b>(<font color="red">'.$posol.'</font>)</b><br>';				 
                                        $med.='</span>';
                                        }
                                        }
                                        }  
            ?>
            <tr style="background-color: white;">
                <td style="text-align: center;" ><?= $date; ?><hr><?= $i; ?></td>
                <td style="text-align: center;" ><?= $code; ?></td>
                <td style="text-align: center;" ><?= $row2['beneficiary'] .'<br><br>'. $row2['chef']; ?></td>
                <td style="text-align: center;" ><?= round(($year-strtotime($age))/60/60/24/30).'<br><br>'.$sex; ?></td>
                <td style="text-align: center;" >
                    <div style=" border-bottom:1px solid #000;margin-bottom:1px;"><?= $Poids; ?>&nbsp;grams<br><br></div>
                    <div style=" border-bottom:1px solid #000;"><?= $Taille; ?>&nbsp;cm<br><br></div><br><br><?= $Temperature; ?>&deg; C
                </td>
                <td style="text-align: center;" ><?= $NC; ?></td>
                <td style="text-align: center;" ><?= $AC; ?></td>
                <td style="text-align: center;" ><?= $Plaintes; ?></td>
                <td>&nbsp;
                    <?= $sg1; ?> &nbsp;Incapable de boir<br>  ou de prendre le sein <br>
                    <?= $sg2; ?> &nbsp;Vomit tout <br>
                    <?= $sg3; ?> &nbsp;Antécédents de convulsions au<br> cours de la maladie actuelle <br>
                    <?= $sg4; ?> &nbsp;Léthargique/ inconcient <br>
                    <?= $sg5; ?> &nbsp;Convulsions actuelles <br><br><br><br><br><br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    Signes de danger présent <br>
                    &nbsp;&nbsp;&nbsp;&nbsp;<?= $sg6; ?>                          
                </td>
                <td><br>
                    <?= $taux7; ?><br>
                    &nbsp;&nbsp;<u><b><?= $taux8; ?></b></u> Jours<br>
                    Respiration: 
                    <u><b><?= $taux9; ?></b></u> /minute<br>
                    <?= $taux10; ?> &nbsp; Respiration rapide <br>
                    <?= $taux11; ?> &nbsp; Tirage sous-costal <br>
                    <?= $taux12; ?> &nbsp; Stridor <br><br><br><br><br><br><br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?= $taux13; ?> &nbsp; Pneumonie Grave<br> ou Maladie très grave <br>
                    <?= $taux14; ?> &nbsp; Pneumonie <br>
                    <?= $taux15; ?> &nbsp; Pas de pneumonie: Toux ou
                    </td>
                    <td>&nbsp;                        
                    <?= $diarhe16; ?><br>
                    &nbsp;&nbsp;<u><b><?= $diarhe216; ?></b></u> Jours<br>
                    <?= $diarhe17; ?> &nbsp; Diarrhée durant 14 jours <br>
                    <?= $diarhe18; ?> &nbsp; Sang dans les selles <br>
                    <?= $diarhe19; ?> &nbsp; Léthargique/ inconscient<br>
                    <?= $diarhe20; ?> &nbsp; Agité/ Irritable <br>
                    <?= $diarhe21; ?> &nbsp; Yeux enfoncés <br>
                    <?= $diarhe22; ?> &nbsp; Boit avidement<br>
                    <?= $diarhe23; ?> &nbsp; Incapable de boire ou boit difficilement<br>
                    <?= $diarhe24; ?> &nbsp; Pli cutanee s\'efface lentement<br>
                    <?= $diarhe25; ?> &nbsp; Pli cutanee s\'efface tres lentement<br><br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?= $diarhe26; ?> &nbsp; Déshydratation sévère <br>
                    <?= $diarhe27; ?> &nbsp; Signe evidents de Déshydratation <br>
                    <?= $diarhe28; ?> &nbsp; Pas de déshydratation <br>
                    <?= $diarhe29; ?> &nbsp; Diarrhée persistante sévère <br>
                    <?= $diarhe30; ?> &nbsp; Diarrhée persistante <br>
                    <?= $diarhe31; ?> &nbsp; Diarrhée sanglante <br>
                    </td>
                    <td>&nbsp;                        
                    <?= $fievre32; ?><br>
                    &nbsp;&nbsp;<u><b><?= $fievre33; ?></b></u> Jours<br>
                    <?= $fievre34; ?> &nbsp; Fièvre depuis 7 jours <br> et présente tous les jours<br>
                    <?= $fievre35; ?> &nbsp; Diarrhée modérée <br>
                    <?= $fievre36; ?> &nbsp; Vomissements mineurs <br>
                    <?= $fievre37; ?> &nbsp; Raideur de la nuque <br>
                    - Résultats de GE et/ou TDR<br>
                    <?= $fievre38; ?><br><br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?= $fievre39; ?> &nbsp; Paludisme Grave <br>
                    <?= $fievre40; ?> &nbsp; Maladie fébrile très Grave <br>
                    <?= $fievre41; ?> &nbsp; Paludisme simple avec <br> Troubles digestifs mineurs <br>
                    <?= $fievre42; ?> &nbsp; Paludisme simple <br>
                    <?= $fievre43; ?> &nbsp; Paludisme peu probable <br><br>
                    </td>
                    <td>&nbsp;
                    <?= $fievre44; ?> &nbsp; Antécédents de rougeole au cours des 3 derniers mois <br>
                    <?= $fievre45; ?> &nbsp; Eruption géneralisée et un des signes suivats: <br>
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<?= $fievre46; ?> &nbsp; toux<br>
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<?= $fievre47; ?> &nbsp; yeux rouges <br>
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<?= $fievre48; ?> &nbsp; écoulement nasal <br>
                    -><i><b>Rougeole?                        
                    <?= $fievre49; ?> </b></i><br>
                    <!--<div style=" border-bottom:1px solid #000;">&nbsp;</div>-->
                    <?= $fievre50; ?> &nbsp; Ulcerations dans la bouche<br>
                    &nbsp;&nbsp;&nbsp;&nbsp;-Si ulcérations:<br>
                    <?= $fievre51; ?>  profondes et/ou étendues? <br>
                    <?= $fievre52; ?> &nbsp; Opacités de la cornée<br>
                    <?= $fievre53; ?> &nbsp; Pus aux yeux<br><br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?= $fievre54; ?> &nbsp; Rougeole grave et compliquée<br>
                    <?= $fievre55; ?> &nbsp; Rougeole avec complications <br> aux yeux et/ou à la Bouche<br>
                    <?= $fievre56; ?> &nbsp; Rougeole<br>
                    </td>
                    <td>&nbsp;                        
                    <?= $po57; ?><br>
                    <?= $po58; ?> &nbsp; Douleur d\'oreille<br>
                    <?= $po59; ?> &nbsp; Ecoulement d\'oreille depuis <u><b><?= $po60; ?></b></u>&nbsp;jours<br>
                    <?= $po61; ?> &nbsp; Douleur à la pression du tragus <br>
                    <?= $po62; ?> &nbsp; Gonflement douloureux derrière l\'oreille <br><br><br><br><br><br><br><br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?= $po63; ?> &nbsp; Mastoïdïte <br>
                    <?= $po64; ?> &nbsp; Infection Aigue de l\'oreille <br>
                    <?= $po65; ?> &nbsp; Infection chronique de l\'oreille <br>
                    <?= $po66; ?> &nbsp; Pas d\'infection d\'oreille <br>
                    </td>
                    <td>&nbsp;
                    Pâleur palmaire<br>
                    <?= $anemie67; ?> &nbsp; Sévère<br>
                    <?= $anemie68; ?> &nbsp; Légère <br>
                    <?= $anemie69; ?> &nbsp; Absente<br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;(Pas de pâleur) <br>
                    <br><br><br><br><br><br><br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?= $anemie70; ?> &nbsp; Anémie sévère<br> 
                    <?= $anemie71; ?> &nbsp; Anémie Légère<br> 
                    <?= $anemie72; ?> &nbsp; Pas d\'anémie<br> 
                    </td>
                    <td>
                    Œdème des deux pieds? <br>
                    <?= $en73; ?>
                    <br>
                    Signe de gravite? <br>
                    <?= $en74; ?>
                    <br>
                    MUAC (en mm) <u><b><?= $en75; ?></b></u><br><br>   
                    <table border="1">
                        <tr>
                            <td style="width: 40%;text-align: left;">SD</td>
                            <td style="width: 20%;text-align: center;">P/T</td>
                            <td style="width: 20%;text-align: center;">T/A</td>
                            <td style="width: 20%;text-align: center;">P/A</td>
                        </tr>
                        <tr>
                            <td style="text-align: left;">&nbsp;< -3</td>
                            <td style="text-align: center;"><?= $en76; ?> &nbsp;</td>
                            <td style="text-align: center;"><?= $en77; ?> &nbsp;</td>
                            <td style="text-align: center;"><?= $en78; ?> &nbsp;</td>
                        </tr>
                        <tr>
                            <td style="text-align: left;">&nbsp;Entre -2 et -3</td>
                            <td style="text-align: center;"><?= $en79; ?> &nbsp;</td>
                            <td style="text-align: center;"><?= $en80; ?> &nbsp;</td>
                            <td style="text-align: center;"><?= $en81; ?> &nbsp;</td>
                        </tr>
                        <tr>
                            <td style="text-align: left;">&nbsp;> -2</td>
                            <td style="text-align: center;"><?= $en82; ?> &nbsp;</td>
                            <td style="text-align: center;"><?= $en83; ?> &nbsp;</td>
                            <td style="text-align: center;"><?= $en84; ?> &nbsp;</td>
                        </tr>
                    </table><br><br><br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?= $en85; ?> &nbsp;  Malnutrition Aigue sévère avec complication<br>
                    <?= $en86; ?> &nbsp;  Malnutrition Aigue modérée avec complication<br>
                    <?= $en87; ?> &nbsp;  Malnutrition Aigue sévère sans complication<br>
                    <?= $en88; ?> &nbsp;  Malnutrition Aigue modérée sans complication<br>
                    <?= $en89; ?> &nbsp;  Malnutrition chronique sévère<br>
                    <?= $en90; ?> &nbsp;  Malnutrition chronique modérée<br>
                    <?= $en91; ?> &nbsp;  Pas de Malnutrition
                    </td>
                    <td >
                            &nbsp;- Sérologie de l\'enfant:
                            &nbsp;<?= $infection92 ?>&nbsp;(+), &nbsp;<?= $infection93 ?>&nbsp;(-),  &nbsp;<?= $infection94 ?>&nbsp;Non disponible <br>
                            Si positif, enfant ≥ 18 mois?
                            &nbsp;<?= $infection95 ?><br>
                            Enfant sevré depuis au moins 6 sem.?
                            &nbsp;<?= $infection96 ?><br>
                            - PCR à 6 semaines:
                            &nbsp;<?= $infection97 ?>&nbsp;(+),&nbsp;<?= $infection98 ?>&nbsp;(-),&nbsp;<?= $infection99 ?>&nbsp; Non disponible <br>
                            - PCR de confirmation:
                            &nbsp;<?= $infection100 ?>&nbsp;(+),&nbsp;<?= $infection101 ?>&nbsp;(-),<?= $infection102 ?> Non disponible <br>
                            - Sérologie de la mère: 
                            &nbsp;<?= $infection103 ?>&nbsp;(+),&nbsp;<?= $infection104 ?>&nbsp;(-), <?= $infection105 ?> Non disponible <br>
                            - Sérologie du père:
                            &nbsp;<?= $infection106 ?>&nbsp;(+),&nbsp;<?= $infection107 ?>&nbsp;(-),&nbsp;<?= $infection108 ?>&nbsp; Non disponible
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                            <b>Rechercher les signes du VIH symptomatique</b><br>
                            <?= $infection109 ?>&nbsp;Pneumonie actuelle<br>
                            <?= $infection110 ?>&nbsp;Diarrhée persistante actuelle ou dans les 3 deniers<br>
                            <?= $infection111 ?>&nbsp;Ecoulement d\'oreille actuel ou dans le passé<br>
                            <?= $infection112 ?>&nbsp;Malnutrition<br>
                            <?= $infection113 ?>&nbsp;Tuberculose<br>
                            <?= $infection114 ?>&nbsp;Ganglions sur deux aires ou plus<br>
                            <?= $infection115 ?>&nbsp;Muguet bucal<br>
                            <?= $infection116 ?>&nbsp;Gonflement des parotides
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            <?= $infection117 ?>&nbsp;Infection VIH confirmée<br>
                            <?= $infection118 ?>&nbsp;Infection VIH Possible et/ou exposition au VIH<br>
                            <?= $infection217 ?>&nbsp;Infection VIH Probable<br>
                            <?= $infection119 ?>&nbsp;Pas d\'infection à VIH
                        </td>
                        <td>
                            &nbsp;<?= $infection120 ?>&nbsp;Contact avec TPB+<br>
                            &nbsp;<?= $infection121 ?>&nbsp;Toux depuis 14 jours ou plus<br>
                            &nbsp;<?= $infection122 ?>&nbsp;Fièvre depuis 14 jours ou plus<br>
                            &nbsp;<?= $infection123 ?>&nbsp;Perte de poids ou de gain ponderale<br>
                            <b>->Risque de TB:&nbsp;<?= $infection124 ?></b>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                            &nbsp;<?= $infection125 ?>&nbsp;Toux depuis 14 jours ou plus malgré traitement<br>
                            Amoxicilline pdt 5 jrs<br>
                            <?= $infection126 ?>&nbsp;Fièvre depuis 14 jours ou plus malgré le traitement<br>
                            Amoxy pdt 5 jrs, GE(-) et absence d\'autres causes<br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                            - Microscopie, Culture ou Genexpert:
                            &nbsp;<?= $infection127 ?><br>
                            - RX Thorax Suggestive:
                            &nbsp;<?= $infection128 ?>&nbsp;(+),&nbsp;<?= $infection129 ?>&nbsp;(-),&nbsp;<?= $infection130 ?>&nbsp;Non dispo <br>
                            - IDR &nbsp;<?= $infection131 ?>&nbsp;(+),&nbsp;<?= $infection132 ?>&nbsp;(-),&nbsp;<?= $infection133 ?>&nbsp;Non disponible <br>
                            - Sérologie VIH &nbsp;<?= $infection135 ?>&nbsp;(+),&nbsp;<?= $infection136 ?>&nbsp;(-),&nbsp;<?= $infection134 ?>&nbsp;Non disponible 
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            &nbsp;<?= $infection137 ?>&nbsp;TB Pulmonaire Bactériologiquement confirmé<br>
                            &nbsp;<?= $infection138 ?>&nbsp;TB Pulmonaire Cliniquement Diagnostiqué<br>
                            &nbsp;<?= $infection139 ?>&nbsp;Exposition à la TB<br>
                            &nbsp;<?= $infection140 ?>&nbsp;TB Possible<br>
                            &nbsp;<?= $infection141 ?>&nbsp;TB peu Probable
                        </td>
                        <td>
                            &nbsp;<?= $infection142 ?>&nbsp;BCG<br>
                            - Polio:<br>
                            &nbsp;<?= $infection143 ?>&nbsp;0 &nbsp;<?= $infection144 ?>&nbsp;1 &nbsp;<?= $infection145 ?>&nbsp;2 &nbsp;<?= $infection146 ?>&nbsp;3 <br>
                            - Pentavalent:<br>
                            &nbsp;<?= $infection147 ?>&nbsp;1 &nbsp;<?= $infection148 ?>&nbsp;2 &nbsp;<?= $infection149 ?>&nbsp;3<br>
                            - Rotavirus:<br>
                            &nbsp;<?= $infection150 ?>&nbsp; 1 &nbsp;<?= $infection151 ?>&nbsp;2<br>
                            - PCV:<br>
                            &nbsp;<?= $infection152 ?>&nbsp; 1 &nbsp;<?= $infection153 ?>&nbsp;2 &nbsp;<?= $infection154 ?>&nbsp; 3<br>
                            - Anti Rougeole et Rubéole:<br>
                            &nbsp;<?= $infection155 ?>&nbsp;9 mois &nbsp;<?= $infection156 ?>&nbsp;15 mois<br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                            &nbsp;<?= $infection157 ?>&nbsp;Vaccins à administrer ce jour:<br>&nbsp;<u><b><?= $infection158 ?></b></u>&nbsp;
                        </td>
                        <td>
                            -Vit A reçu au cours <br> des 6 derniers mois<br>
                            &nbsp;<?= $infection159 ?>&nbsp;Oui &nbsp;<?= $infection160 ?>&nbsp;No &nbsp;<?= $infection161 ?>&nbsp;N/A<br><br>
                            - Mebendazole/ Albendazole<br> reçu au cours<br>des 6 derniers mois<br>
                            &nbsp;<?= $infection162 ?>&nbsp;Oui &nbsp;<?= $infection163 ?>&nbsp;No &nbsp;<?= $infection164 ?>&nbsp;N/A<br><br><br><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                            &nbsp;<?= $infection165 ?>&nbsp;Vitamine A à administrer ce jour:<br>&nbsp;<u><b><?= $infection166 ?></u></b>&nbsp;<br>
                            &nbsp;<?= $infection167 ?>&nbsp;Déparasitage à administrer <br>ce jour:&nbsp;<u><b><?= $infection168 ?></u></b>&nbsp;<br>
                        </td>
                        <td>
                            -Allaitement au sein:
                            &nbsp;<?= $infection169 ?><br>
                            Si oui, la nuit?
                            &nbsp;<?= $infection170 ?><br>
                            Nbre de fois en 24h:<u><b>&nbsp;<?= $infection171 ?></b></u><br>
                            - Autres aliments et liquides:<br>
                            &nbsp;<?= $infection172 ?><br> -Si oui lesquels?
                            <u><b>&nbsp;<?= $infection173 ?></b></u><br>
                            Nbre de fois en 24h:<u><b>&nbsp;<?= $infection174 ?></b></u><br>
                            - Si malnutrition, quantité<br> par repas<u><b>&nbsp;<?= $infection175 ?></b></u><br>
                            - Qui fait manger l\'enfant?<u><b>&nbsp;<?= $infection176 ?></b></u><br>
                            -Comment?
                            <u><b>&nbsp;<?= $infection177 ?></b></u><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                            <?= $infection178 ?>&nbsp;Problème d\'alimentation<br>
                            <?= $infection179 ?>&nbsp;Pas de Problème d\'alimentation
                        </td>
                        <td>
                            <?= $infection180 ?>&nbsp;Eruption cutanée<br> non spécifique<br>
                            <?= $infection395 ?>&nbsp;Infection cutanée Gale<br>
                            <?= $infection181 ?>&nbsp;Infections cutanées Mycoses<br> Superficielles<br>
                            <?= $infection182 ?>&nbsp;Infections cutanées autres<br>
                            <?= $infection183 ?>&nbsp;Parassitoses intestinales<br> Méningite presumee<br>
                            <?= $infection184 ?>&nbsp;Infections des dents et des<br> gencives<br>
                            <?= $infection185 ?>&nbsp;Infections des voies urinaires<br>
                            <?= $infection186 ?>&nbsp;Intoxications alimentaires<br>
                            <?= $infection187 ?>&nbsp;Fractures<br>
                            <?= $infection188 ?>&nbsp;Traumatismes physiques,<br>autres que les Fractures<br>
                            <?= $infection189 ?>&nbsp;Autre problemes & préciser<br>
                            <u><b>&nbsp;<?= $infections189 ?>&nbsp;</b></u>

                        </td>
                        <td><?= $med ?></td>
                        <td>
                            <?= $infection190 ?>&nbsp;Allaitement<br>
                            <?= $infection191 ?>&nbsp;Chauffer l\'enfant<br>
                            <?= $infection192 ?>&nbsp;Espacement des naissances<br>
                            <?= $infection193 ?>&nbsp;Conseils sur l\'alimentation<br>
                            <?= $infection194 ?>&nbsp;Position au sein<br>
                            <?= $infection397 ?>&nbsp;traitement à domicile<br>
                            <?= $infection398 ?>&nbsp;Quand revenir:<br>
                            <u><b>&nbsp;<?= $infections398 ?>&nbsp;</b></u>
                        </td>
                        <td>
                            <?= $infection195 ?>&nbsp;Est incapable de<br>
                            <?= $infection196 ?>&nbsp;Devient plus malade<br>
                            <?= $infection197 ?>&nbsp;Dèveloppe de la<br>
                            <?= $infection198 ?>&nbsp;Respiration rapid<br>
                            <?= $infection199 ?>&nbsp;Respiration difficile<br>
                            <?= $infection200 ?>&nbsp;Sang dans les selles<br>
                            <?= $infection201 ?>&nbsp;Boit difficilement
                        </td>
                        <td></td>
                        <td> 
                        Fait le:<u><b>&nbsp;<?= $infection203 ?></b></u><br>
                        <b>-Résultat:<br>&nbsp;</b>
                        <?= $infection204 ?>&nbsp;Amélioré<br>
                        <?= $infection205 ?>&nbsp;Détérioré<br>
                        <?= $infection206 ?>&nbsp;Stationnaire<br>
                        <?= $infection207 ?>&nbsp;Non documenté<br>
                        <?= $infection208 ?>&nbsp;Décédé<br>
                        <b>-Conduite à tenir:</b><br>
                        <u><b>&nbsp;<?= $infection209 ?>&nbsp;</b></u>
                        </td>
                        <td style="text-align: center;font-size:18px;"><br><br><br><b><?= $fullname ?></b><br><br><?= $signature ?></td>

            </tr>
            <?php }} ?>
        </table>
    </div>

<script type="application/javascript">
    function tableSearch() {
        let input, filter, table, tr, td, txtValue;

        //Intialising Variables
        input = document.getElementById("myInput");
        filter = input.value.toUpperCase();
        table = document.getElementById("myTable");
        tr = table.getElementsByTagName("tr");

        for (let i = 0; i < tr.length; i++) {
            td = tr[i].getElementsByTagName("td")[1];
            if (td) {
                txtValue = td.textContent || td.innerText;
                if (txtValue.toUpperCase().indexOf(filter) > -1) {
                    tr[i].style.display = "";
                } else {
                    tr[i].style.display = "none";
                }
            }
        }

    }
</script>
</body>

<footer></footer>

</html>
