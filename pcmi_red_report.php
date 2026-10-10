<?php
error_reporting(0|1);
ini_set('memory_limit', '5000M');
ini_set('max_execution_time', 0);
?>
<!doctype html>
<html lang="en">

<head>
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon"/>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>PCMI</title>
    <style>
        .button {
            border:hidden;
        display: inline-block;
        border-radius: 4px;
        background-color:#069;
        color: #FFFFFF;
        text-align: center;
        font-size: 16px;
        width: auto;
        transition: all 0.5s;
        cursor: pointer;
        margin: 12px;
        padding: 12px;
        }
        .button span {
        cursor: pointer;
        display: inline-block;
        position: relative;
        transition: 0.5s;
        }
        .button span:after {
        content: '»';
        position: absolute;
        opacity: 0;
        top: 0;
        right: -20px;
        transition: 0.5s;
        }
        .button:hover span {
        padding-right: 25px;
        }
        .button:hover span:after {
        opacity: 1;
        right: 0;
        }

    </style>
</head>

<body style="background-image:image('img/register.png');">
    <h3 class="text-center">Registre des Consultations Externes(Register for out Patient Department)</h3>
    <!-- Table Data -->
    <div style="background-color:#fbf; width:max-content;">
        <hr>
        <form action="export_red.php" method="post">
            <button class="button" type="submit" name="export"><span>export yellow</span></button>
        </form>
        <table border="1" class="table" id="myTable" data-filter-control="true" data-show-search-clear-button="true" cellspacing="0" cellpadding="0">
            <tr >
                <th rowspan="3" ><center><br><br>N<sup>o</sup>  <br>d'ordre</center></th>
                <th rowspan="3">CODE</th>
                <th rowspan="" >Non Enfant</th>
                <th rowspan="" >Age en mois</th>
                <th rowspan="" >Poids</th>
                <th rowspan="3"><center><br><br>NC</center></th>
                <th rowspan="3"><center><br><br>AC</center></th>
                <th rowspan="3" style="text-align: center;"> <center><br><br>Problèmes de l'enfant</center></th>
                <th rowspan="2" colspan="5" style="text-align: center;">EVALUATION (Cochez le signe présent, écriver si nécessaire) et CLASSIFICATION <br> Si le signe est présent, cochez la case!</th>
                <th rowspan="3" style="text-align: center;">Etat vaccinal à jour</th>
                <th rowspan="3" style="text-align: center;">Autres problèmes</th>
                <th rowspan="2" style="text-align: center;">Traitement </th>
                <th rowspan="3" style="text-align: center;">Conseiller la mère</th>
                <th rowspan="3" style="text-align: center;">Quand revenir Immédiatement</th>
                <th rowspan="3" style="text-align: center;">Réfère à</th>
                <th rowspan="3" colspan="2" style="text-align: center;">SUIVI</th>
                <th rowspan="3" style="text-align: center;">NOM, PRENOM ET SIGNATURE DU PRESTATAIRE</th>
            </tr>
            <tr >
                <th>Non Parents</th>
                <th> </th>
                <th></th>
            </tr>
            <tr >
                <th >Addresse <br>(Secteur/village)</th>
                <th >Sexe</th>
                <th style="text-align: center;">To</th>
                <th style="text-align: center;height:0px;">Possibilité d'infection Bactérienne ou maladie grave</th>
                <th style="text-align: center;">Diarrhée</th>
                <th colspan="2" style="text-align: center;">Problème d'alimentation et d'insuffisance pondérale</th>
                <th style="text-align: center;">VIH/SIDA</th>
                <th style="text-align: center;">Medicament reçu</th>    
            </tr>
            <?php 
            require('link.php');
            $i=0;
            $query1 = "SELECT DISTINCT evaluations_red.client_id,evaluations_red.date FROM evaluations_red ORDER BY evaluations_red.date ASC limit 3";
            $result1 = mysqli_query($link,$query1);
            while ($row1 = mysqli_fetch_array($result1)) {
                $code=$row1['client_id'];
                $date=$row1['date'];
                $query2 = "SELECT beneficiary,chef,age,sex FROM patients WHERE patient_id=$code";
                $result2 = mysqli_query($link,$query2);
                while ($row2 = mysqli_fetch_array($result2)) {
                    $i++;
                    $age=$row2['age'];
                    $sex=$row2['sex'];
                    $year=strtotime(date('Y-m-d'));
                    //-----------Poids------------------
                    $query3 = "SELECT value FROM evaluations_red WHERE pcmid=218 AND evaluations_red.date='$date' AND client_id=$code";
                    $result3 = mysqli_query($link,$query3);
                    while ($row3 = mysqli_fetch_array($result3)) {
                        $Poids=$row3['value'];
                    }
                    //-----------Taille------------------
                    $query3 = "SELECT value FROM evaluations_red WHERE pcmid=211 AND evaluations_red.date='$date' AND client_id=$code";
                    $result3 = mysqli_query($link,$query3);
                    while ($row3 = mysqli_fetch_array($result3)) {
                        $Taille=$row3['value'];
                    }

                    //-----------Temperature--------------
                    $query3 = "SELECT value FROM evaluations_red WHERE pcmid=219 AND evaluations_red.date='$date' AND client_id=$code";
                    $result3 = mysqli_query($link,$query3);
                    while ($row3 = mysqli_fetch_array($result3)) {
                        $Temperature=$row3['value'];
                    }

                    //------------------NC----------------
                    $NC='';
                    $query3 = "SELECT value FROM evaluations_red WHERE pcmid=220 AND evaluations_red.date='$date' AND client_id=$code";
                    $result3 = mysqli_query($link,$query3);
                    // while ($row3 = mysqli_fetch_array($result3)) {
                    if($qry_ret=mysqli_num_rows($result3)>0){ 
                        $NC='<span style="font-family:zapfdingbats;">3</span>';
                    }                    
                    
                    //------------------AC----------------
                    $AC='';
                    $query3 = "SELECT pcmid FROM evaluations_red WHERE pcmid=221 AND evaluations_red.date='$date' AND client_id=$code";
                    $result3 = mysqli_query($link,$query3);
                    if($qry_ret=mysqli_num_rows($result3)>0){ 
                        $AC='<span style="font-family:zapfdingbats;">3</span>';
                    }

                    //-------------Plaintes---------------
                    $query3 = "SELECT comment FROM evaluations_red WHERE pcmid=222 AND evaluations_red.date='$date' AND client_id=$code";
                    $result3 = mysqli_query($link,$query3);
                    while ($row3 = mysqli_fetch_array($result3)) {
                        $Plaintes=$row3['comment'];
                    }                    
                    
                    //-------Signes Generaux de danger-----
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=223";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg223='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $pibmg223='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }
                    //============================================
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=224";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg224='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $pibmg224='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }
                    //============================================
                    $pibmg225=0;
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=225";
                    $retval_select = mysqli_query($link,$select);
                    while ($row3 = mysqli_fetch_array($retval_select)) {                        
                        $pibmg225=$row3['value'];
                    }    
                    //============================================
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=226";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg226='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $pibmg226='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }
                        
                    //============================================
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=227";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg227='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $pibmg227='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }    
                    //============================================
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=228";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg228='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $pibmg228='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }    
                    //==================================================
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=229";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg229='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $pibmg229='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }  
                    //==================================================     
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=230";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg230='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $pibmg230='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }                         
                        
                    //==================================================     
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=231";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg231='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $pibmg231='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }                     
                        
                    //==================================================     
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=232";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg232='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $pibmg232='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }  
                        
                    //==================================================     
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=233";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg233='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $pibmg233='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }  
                        
                    //==================================================     
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=234";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg234='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $pibmg234='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }    
                        
                    //==================================================     
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=235";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg235='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $pibmg235='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }     
                        
                    //==================================================     
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=236";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg236='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $pibmg236='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }  
                        
                    //==================================================     
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=237";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg237='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $pibmg237='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }  

                    //==================================================     
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=238";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg238='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $pibmg238='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }  

                    //==================================================     
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=239";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pibmg239='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $pibmg239='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }  

                    //--------------------Diarrhée-------------------------
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=240";
                    $retval_select = mysqli_query($link,$select);
                    if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                        $diarhe240='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />&nbsp;No';
                    }
                    else{
                        $diarhe240='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />&nbsp;Oui &nbsp;&nbsp;<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />&nbsp;No';
                    }  

                    //==========================================================  
                    $diarhe241=0;  
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=241";
                    $retval_select = mysqli_query($link,$select);
                    while ($row3 = mysqli_fetch_array($retval_select)) {                        
                        $diarhe241=$row3['value'];
                    }       

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=242";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe242='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $diarhe242='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=243";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe243='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $diarhe243='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=244";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe244='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $diarhe244='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=245";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe245='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $diarhe245='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=246";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe246='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $diarhe246='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=247";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe247='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $diarhe247='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=248";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe248='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $diarhe248='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=249";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe249='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $diarhe249='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=250";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe250='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $diarhe250='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=251";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe251='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $diarhe251='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=252";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe252='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $diarhe252='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=253";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe253='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $diarhe253='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=254";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $diarhe254='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $diarhe254='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }                                             
                        
                    //--------------------PAIP---------------------------------    
                    $paip255=0;
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=255";
                    $retval_select = mysqli_query($link,$select);
                    while ($row3 = mysqli_fetch_array($retval_select)) {                        
                        $paip255=$row3['value'];
                    } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=256";
                    $retval_select = mysqli_query($link,$select);
                    if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                        $paip256='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                    }
                    else{
                        $paip256='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                    } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=257";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip257='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $paip257='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=258";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip258='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $paip258='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=259";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip259='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $paip259='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=260";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip260='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $paip260='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }
                                            
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=261";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip261='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $paip261='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=262";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip262='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $paip262='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=263";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip263='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $paip263='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=264";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip264='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $paip264='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=265";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip265='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $paip265='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=266";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip266='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $paip266='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=267";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip267='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }else{
                            $paip267='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }                        
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=268";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip268='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }else{
                            $paip268='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=269";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip269='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }else{
                            $paip269='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=270";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip270='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }else{
                            $paip270='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }                         
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=271";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip271='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }else{
                            $paip271='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }  
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=272";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $paip272='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }else{
                            $paip272='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }   
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=273";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vih273='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $vih273='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }                         

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=274";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vih274='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $vih274='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=275";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vih275='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $vih275='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }  
                        
                     //==========================================================    
                     $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=276";
                     $retval_select = mysqli_query($link,$select);
                         if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                             $vih276='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                         }
                         else{
                             $vih276='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                         }                        

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=277";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vih277='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $vih277='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=278";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vih278='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $vih278='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=279";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vih279='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $vih279='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=280";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vih280='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $vih280='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=281";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vih281='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $vih281='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 

                    //---------------- EV -----------------------
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=282";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $bcg282='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $bcg282='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 

                    //==========================================================
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=283";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $po283='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $po283='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=284";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $po284='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $po284='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=285";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $ptv285='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $ptv285='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=286";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $pcv286='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $pcv286='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=287";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $rtv287='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $rtv287='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=288";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $vpaj288='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $vpaj288='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 
                        
                    //========================================================== 
                    $ap289='';   
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=289";
                    $retval_select = mysqli_query($link,$select);
                        while ($row3 = mysqli_fetch_array($retval_select)) {                        
                            $ap289=$row3['comment'];
                        }                         
                        
                    //===================== CM ===========================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=290";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $cm290='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $cm290='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=291";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $cm291='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $cm291='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }                         


                    //------------------------------------------------------
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=292";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $cm292='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $cm292='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }       
                        
                    //------------------------------------------------------
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=396";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $cm396='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $cm396='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }       
                        
                    //========================== QRI =============================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=293";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $qri293='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $qri293='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=294";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $qri294='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $qri294='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=295";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $qri295='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $qri295='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=296";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $qri296='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $qri296='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }                         
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=297";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $qri297='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $qri297='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 

                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=298";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $qri298='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $qri298='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        } 

                    //---------------Ref--------------------
                    $ref299=0;
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=299";
                    $retval_select = mysqli_query($link,$select);
                        while ($row3 = mysqli_fetch_array($retval_select)) {                        
                            $ref299=$row3['comment'];
                        }      
                    
                    //===================== SUIVI =====================================    
                    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=300";
                    $retval_select = mysqli_query($link,$select);
                        while ($row3 = mysqli_fetch_array($retval_select)) {                        
                            $suivi300=$row3['comment'];
                        }    
                        
                    //==========================================================  
                    $suivi301=0;  
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=301";
                    $retval_select = mysqli_query($link,$select);
                        while ($row3 = mysqli_fetch_array($retval_select)) {                        
                            $suivi301=$row3['comment'];
                        }  
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=302";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $suivi302='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $suivi302='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }  
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=303";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $suivi303='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $suivi303='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=304";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $suivi304='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $suivi304='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=305";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $suivi305='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $suivi305='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
                        }  
                        
                    //==========================================================    
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=306";
                    $retval_select = mysqli_query($link,$select);
                        if($qry_ret=mysqli_num_rows($retval_select)>0){ 
                            $suivi306='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot62.png" />';
                        }
                        else{
                            $suivi306='<img width="15px;" height="15px;" style="mix-blend-mode:multiply;" src="img/screenshot63.png" />';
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

                    //====================USERNAME & SIGNATURE===============================
                    $select  = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date'";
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
                            //    $sig = "SELECT * FROM signatures WHERE client_id='$use_id'";
                            //    $retval = mysqli_query($link,$sig);
                            //    // if(! $retval ){ die('Could not get data: ' . mysqli_error($link)); }              
                            //    while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                            //    {	$sign=$row['signature'];
                            //        $z=explode('=', $sign);
                            //        $y=$z[1];
                            //        $w=explode('&', $y);	
                            //        $t=$w[0];
                            //        $signature= '<img style="width:95px; height:49px;border:0px solid #f00; mix-blend-mode:multiply;" src="'.$t.'"/>';
                            //    }                              
                       }

            
            ?>
            <tr >
                <td rowspan="2" style="text-align: center;" ><?php echo $i; ?></td>
                <td rowspan="2" style="text-align: center;" ><?php echo $code; ?></td>
                <td rowspan="2" style="text-align: center;" ><?php echo $row2['beneficiary'] .'<br><br>'. $row2['chef']; ?></td>
                <td rowspan="2" style="text-align: center;" ><?php echo round(($year-strtotime($age))/60/60/24/30).'<br><br>'.$sex; ?></td>
                <td rowspan="2" style="text-align: center;" >
                    <div style=" border-bottom:1px solid #000;"><?php echo $Poids; ?>&nbsp;kg<br><br></div><br><br><?php echo $Temperature; ?>&deg; C
                </td>
                <td rowspan="2" style="text-align: center;" ><?php echo $NC; ?></td>
                <td rowspan="2" style="text-align: center;" ><?php echo $AC; ?></td>
                <td rowspan="2" style="text-align: center;" ><?php echo $Plaintes; ?></td>
                <td rowspan="2">
                    <?php echo $pibmg223; ?> &nbsp;Incapacité de se nourrir <br>
                    <?php echo $pibmg224; ?> &nbsp;Convulsion<br>
                    *Fréquence respiratoire: <?php echo $pibmg225; ?> /Minute <br>
                    <?php echo $pibmg226; ?> &nbsp;Respiration rapide <br>
                    <?php echo $pibmg227; ?> &nbsp;Tirage sous-costal grave<br>
                    <?php echo $pibmg228; ?> &nbsp;Battements des ailles du nez<br>
                    <?php echo $pibmg229; ?> &nbsp;Geignements<br>
                    <?php echo $pibmg230; ?> &nbsp;Fontanelle bombée<br>
                    <?php echo $pibmg231; ?> &nbsp;Ecoulement du pus de l'oreille<br>
                    <?php echo $pibmg232; ?> &nbsp;Rougeur omblicale s'étendants a la peau<br>
                    <?php echo $pibmg233; ?> &nbsp;Temp  37,5oC ou  35,5oC<br>
                    <?php echo $pibmg234; ?> &nbsp;Pustule cutanees nombreuse ou severes<br>
                    <?php echo $pibmg235; ?> &nbsp;Léthargique ou inconsient<br>
                    <?php echo $pibmg236; ?> &nbsp;Movement Inferieurs à la normale<br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?php echo $pibmg237; ?> &nbsp;Possibilité d'infection bactérienne
                    grave ou maladie grave<br>
                    <?php echo $pibmg238; ?> &nbsp;Infection bactérienne locale<br>
                    <?php echo $pibmg239; ?> &nbsp;Infection bactérienne peu probable
                </td>
                <td rowspan="2">
                    <?php echo $diarhe240; ?><br>
                    &nbsp;&nbsp;<u><?php echo $diarhe241; ?></u> Jours<br>
                    <?php echo $diarhe242; ?> &nbsp; Diarhée durant 14 jours ou plus<br>
                    <?php echo $diarhe243; ?> &nbsp; Sang dans les selles <br>
                    <?php echo $diarhe244; ?> &nbsp; Léthargique ou inconsient <br>
                    <?php echo $diarhe245; ?> &nbsp; Agité et irritable <br>
                    <?php echo $diarhe246; ?> &nbsp; Les yeux enfoncés <br>
                    <?php echo $diarhe247; ?> &nbsp; Boit avidement <br>Pli cutane s'efface <br>
                    <?php echo $diarhe248; ?>&nbsp; Très lentement <br>
                    <?php echo $diarhe249; ?> &nbsp; Lentement <br><br><br><br><br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?php echo $diarhe250; ?> &nbsp; Déshydratation Sévère <br>
                    <?php echo $diarhe251; ?> &nbsp; Signes Evident de Déshydratation <br>
                    <?php echo $diarhe252; ?> &nbsp; Pas de Déshydratation <br>
                    <?php echo $diarhe253; ?> &nbsp; Diarhée Persistante Grave <br>
                    <?php echo $diarhe254; ?> &nbsp; Diarhée Sanglante<br>
                </td>
                <td >
                    &nbsp;<b>RECHERCHE LES DIFFUCULTES A SE <br> NOURRIR</b> <br>                                                   
                    *Combien de tetees en 24h:<?php echo $paip255; ?> <br>
                    <?php echo $paip256; ?> &nbsp; Allaitement au sein moins de 8 fois/ jours <br>
                    <?php echo $paip257; ?> &nbsp; Reçoit d'autres aliments ou liquides <br>
                    <?php echo $paip258; ?> &nbsp; Poids faible pour l'Âge <br>
                    <?php echo $paip259; ?> &nbsp; Lésions buccales (Muguet) <br><br><br><br><br><br><br>
                </td>
                <td >
                    <?php echo $paip263; ?> Menton touche le sein<br>
                    <?php echo $paip264; ?> &nbsp; Bouche gradement ouverte<br>
                    <?php echo $paip265; ?> &nbsp; Lèvre inferieur éversé<br><br>vers l'exterieur<br>
                    <?php echo $paip266; ?> &nbsp; L'aréole plus visible au dessus<br><br>
                    - Prise de sein:<br>
                    <?php echo $paip267; ?> Bonne
                    <?php echo $paip268; ?> Mauvaise
                    <?php echo $paip269; ?> Pas du tout<br><br>
                    - Succion:<br>
                    <?php echo $paip270; ?> Efficace 
                    <?php echo $paip271; ?> Non-Efficace
                    <?php echo $paip272; ?> Pas du tout<br><br><br>
                </td>
                <td rowspan="2">
                    <?php echo $vih273; ?> &nbsp; PCR de confirmation positive <br>
                    <?php echo $vih274; ?> &nbsp; Sérologie VIH de la mere et/ou du pere positive <br>
                    <?php echo $vih275; ?> &nbsp; PCR ou Serologie du nourrison positive<br>
                    <?php echo $vih276; ?> &nbsp; Sérologie des parents inconue<br>
                    <?php echo $vih277; ?> &nbsp; Serologie VIH de la mere et du<br> père negative pendant la <br>grossesse ou l'allaitement
                    <br><br><br><br><br><br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?php echo $vih278; ?> &nbsp; Inféction VIH Confirmée <br>
                    <?php echo $vih279; ?> &nbsp; Inféction VIH Possible<br>
                    <?php echo $vih280; ?> &nbsp; Inféction VIH Probable <br>
                    <?php echo $vih281; ?> &nbsp; Inféction VIH peu Probable <br>
                </td>
                <td rowspan="2">
                    <?php echo $bcg282; ?>&nbsp;BCG<br>
                    * Polio:<br>
                    &nbsp;<?php echo $po283; ?>&nbsp;0 &nbsp;<?php echo $po284; ?>&nbsp;1 <br>
                    - Pentavalent:<br>
                    &nbsp;<?php echo $ptv285; ?>&nbsp;1<br>                            
                    - PCV:<br>
                    &nbsp;<?php echo $pcv286; ?>&nbsp;1<br>
                    - Rotavirus:<br>
                    &nbsp;<?php echo $rtv287; ?>&nbsp; 1<br><br><br><br><br><br><br><br><br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?php echo $vpaj288; ?> Vaccination pas à jour
                </td>
                <td rowspan="2"><br><br><br><br>&nbsp;<?php echo $ap289; ?></td>
                <td rowspan="2"><br><br><br><br>&nbsp;<?php echo $med; ?></td>
                <td rowspan="2">
                    <?php echo $cm290; ?> &nbsp; Allaitement<br>
                    <?php echo $cm291; ?> &nbsp; Chauffer l'enfant <br>
                    <?php echo $cm396; ?> &nbsp; Espacement des naissances<br>
                    <?php echo $cm292; ?> &nbsp; Conseil sur l'alimentation, position du sein et du traitement à domicile<br> 
                </td>
                <td rowspan="2">
                    <?php echo $qri293; ?> &nbsp; Ne s'alimente pas bien<br>
                    <?php echo $qri294; ?> &nbsp; De vient plus malade <br>
                    <?php echo $qri295; ?> &nbsp; Développe de la fièvre<br>
                    <?php echo $qri296; ?> &nbsp; Respire rapidement<br> 
                    <?php echo $qri297; ?> &nbsp; Respire Difficilement<br> 
                    <?php echo $qri298; ?> &nbsp; Sang dans les selles<br> 
                </td>
                <td rowspan="2"><br><br><br><br>&nbsp;<?php echo $ref299; ?></td>
                <td rowspan="2">&nbsp;visite de suivi:<br><br> <b><u>&nbsp;<?php echo $suivi300; ?></u></b></td>
                <td rowspan="2">
                fait le: <br><br><b><u>&nbsp;<?php echo $suivi301; ?></u></b><br><br><br>
                    <?php echo $suivi302; ?> &nbsp; Amélioré<br>
                    <?php echo $suivi303; ?> &nbsp; Détélioré <br>
                    <?php echo $suivi304; ?> &nbsp; Stationaire<br>
                    <?php echo $suivi305; ?> &nbsp; Non documenté<br> 
                    <?php echo $suivi306; ?> &nbsp; Décédé<br> 
                </td>
                <td rowspan="2"><br><br><br><b><?php echo $fullname; ?></b><br><br><?php echo $signature; ?></td>
            </tr>
            <tr>
                
                <td colspan="2">
                    &nbsp;<br>
                    <?php echo $paip260; ?> &nbsp; Possibilité d'infection bactérienne grave ou maladie grave <br>
                    <?php echo $paip261; ?> &nbsp; Problème d'alimentation et du poids faible pour l'Âge <br>
                    <?php echo $paip262; ?> &nbsp; Pas de probléme d'alimentation et pas de pois faible pour l'Âge <br>
                </td>
            </tr>
            <?PHP }}?>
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
