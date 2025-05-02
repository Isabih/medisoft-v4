<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="report.css">
    <title>.::PCMI::.</title>
</head>
<body>
    <?php 
        error_reporting(1|0); 
        ini_set('memory_limit', '5000M');
        ini_set('max_execution_time', 0);
        include 'periode.php';         
    ?>
    <center><h3>REGISTRE DES ENFANTS AGE DE 2 MOIS ET PLUS<?php echo ' / Mois: '.$periode ?></h3></center>

    <div style="background-color:whitesmoke; width:max-content;">
        <hr>
        <form action="export_pcmi.php" method="post">
            <input type="text" class="search-btn" id="myInput" onkeyup='tableSearch()' placeholder="search client by code">
            <input type="text" class="search-btn" id="myName" onkeyup='tableSearch2()' placeholder="search client by Name">
        </form>
        <table border="1" class="table" id="myTable" data-filter-control="true" data-show-search-clear-button="true" >
            <tr bgcolor="#E5E5E5" style="width: 144px;">
                <th  scope="col" rowspan="3" >date <br><br><br><br> No d'ordre</th >
                <th rowspan="3">Code</th>
                <th  scope="col" rowspan="1">Non Enfant</th >
                <th  scope="col" rowspan="1">Age en mois</th >
                <th  scope="col" rowspan="1">Poids</th >
                <th  scope="col" rowspan="3">NC </th >
                <th  scope="col" rowspan="3">AC</th >
                <th  scope="col" rowspan="3" style="width:300px ;">Plaintes actuelles</th >
                <th  scope="col" rowspan="2" colspan="12">EVALUATION (Cochez le signe présent, écriver si nécessaire) et CLASSIFICATION</th >
                <th  scope="col" rowspan="3">Evaluer l'alimentation <br> (enfant moins de 2 ans ou si malnutrition)</th >
                <th  scope="col" rowspan="3">Autres problemes</th >
                <th  scope="col" rowspan="3">Traitement reçu <br> Médicaments reçus/dose <br> (Qté, #fois/jr et # de jrs) </th >
                <th  scope="col" rowspan="3">Conseils à la mère <br> ou au tuteur</th >
                <th  scope="col" rowspan="3">Quand revenir <br> immédiatement</th >
                <th  scope="col" rowspan="3">Référé à</th >
                <th  scope="col" rowspan="3">SUIVI</th >
                <th  scope="col" rowspan="3">Nom, Prenom et Signature <br> du Prestataire</th >
            </tr>
            <tr bgcolor="#E5E5E5">
                <th  scope="col" rowspan="">Non Parents</th >
                <th  scope="col" rowspan="">&nbsp;</th >
                <th  scope="col" rowspan="">Taille</th >

            </tr>
            <tr bgcolor="#E5E5E5">
                <th  scope="col" rowspan="1">Addresse (Secteur/village)</th >
                <th  scope="col" rowspan="1">Sexe</th >
                <th  scope="col" rowspan="1">To</th >
                <th  scope="col" rowspan="1">Signes Generaux de danger</th >
                <th  scope="col" rowspan="1">Taux et/ou Difficultés Respiratoirres</th >
                <th  scope="col" rowspan="1">Diarrhée</th >
                <th  scope="col" rowspan="" colspan="2"  style="width:200px;">Fievre</th >
                <th  scope="col" rowspan="1">Problemes d'oreille</th >
                <th  scope="col" rowspan="1">Anemie</th >
                <th  scope="col" rowspan="1">Etat Nutritionnel</th >
                <th  scope="col" rowspan="1">Infection à VIH</th >
                <th  scope="col" rowspan="1">Risque de TB</th >
                <th  scope="col" rowspan="1">Etat vaccinal </th >
                <th  scope="col" rowspan="1">Vitamine A et Déparasitage</th >
            </tr>
            <?php 
                function condition_tick($name,$key_name,$code,$pcmi){
                    foreach($name as $key_name ){
                        if( ($key_name->period == $pcmi->period && $key_name->date == $pcmi->date)
                        && $key_name->client_id == $pcmi->client_id){
                            
                            if($key_name->pcmid == $code){
                                // echo '&#x2611;';
                                $pid=$key_name->pcmid;$cid=$key_name->client_id;
                            }
                            
                        }
                    }
                    if($pid==$code && $cid== $pcmi->client_id){
                        echo '&#x2611;';
                    }else{
                        echo '&#x2610;';
                    }

                }
                function condition_tick_yes($name,$key_name,$code,$pcmi){
                    foreach($name as $key_name ){
                        if( ($key_name->period == $pcmi->period && $key_name->date == $pcmi->date)
                        && $key_name->client_id == $pcmi->client_id){
                            
                            if($key_name->pcmid == $code){
                                // echo '&#x2611;';
                                $pid=$key_name->pcmid;$cid=$key_name->client_id;
                            }
                            
                        }
                    }
                    if($pid==$code && $cid== $pcmi->client_id){
                        echo '&#x2611;';
                    }else{
                        echo '&#x2610;';
                    }

                }

                function condition_tick_no($name,$key_name,$code,$pcmi){
                    foreach($name as $key_name ){
                        if( ($key_name->period == $pcmi->period && $key_name->date == $pcmi->date)
                        && $key_name->client_id == $pcmi->client_id){
                            
                            if($key_name->pcmid == $code){
                                // echo '&#x2611;';
                                $pid=$key_name->pcmid;$cid=$key_name->client_id;
                            }
                            
                        }
                    }
                    if($pid==$code && $cid== $pcmi->client_id){
                        echo '&#x2610;';
                    }else{
                        echo '&#x2611;';
                    }

                }

                $pcmi_clt = json_decode(file_get_contents('../../database/pcmi/v_pcmi_clients.json'));
                $pcmi_med = json_decode(file_get_contents('../../database/pcmi/v_pcmi_med.json'));
                $pcmi_diag = json_decode(file_get_contents('../../database/pcmi/v_pcmi_diag.json'));
                $pcmi_eval = json_decode(file_get_contents('../../database/pcmi/v_pcmi.json'));
                $pcmi_labo = json_decode(file_get_contents('../../database/pcmi/v_pcmi_labo.json'));
                $ho = json_decode(file_get_contents('../../database/pcmi/v_opd_hosp.json'));
                $poso = json_decode(file_get_contents('../../database/v_posologie.json'));
                $so = json_decode(file_get_contents('../../database/pcmi/v_opd_soins.json'));
                $district = json_decode(file_get_contents('../../database/sector.json'));

                $i=0;
                foreach($pcmi_clt as $pcmi):

                $d=$pcmi->date;
                $i++;
            ?> 
                            
                            
            <tr>
                <td colspan="11" style="background: #EFEFEF;"></td>
                <td colspan="2" style="text-align:center ;">
                    <?php 
                        echo condition_tick_yes($pcmi_eval,$eval,32,$pcmi);                        
                        // echo '&#x2610;';
                        // if($pcmi->items->pcmi_white->jpcm32[0]->pcmid == 32 && $pcmi->items->pcmi_white->jpcm32[0]->date == $d){echo '&#x2611;';}else{echo '&#x2610;';}                                                
                            // if($pcmi->items->pcmi_white->pcmi32[0]->pcmid  == 32){echo '&#x2611;';}else{echo '&#x2610;';}                        
                    ?> Oui
                    &nbsp;&nbsp;
                    <u><b>
                    <?php 
                            foreach ($pcmi_eval as $jr) :     
                                if( $pcmi->date == $jr->date && $pcmi->client_id == $jr->client_id){
    
                                    if($jr->pcmid==33 ){echo $jr->value;}
                                }                                                
                            endforeach;
                        // if($pcmi->items->pcmi_white->j33[0]->pcmid == 33 && $pcmi->items->pcmi_white->j33[0]->date == $d){echo $pcmi->items->pcmi_white->j33[0]->value;}                        
                        // if($pcmi->items->pcmi_white->pcmi33[0]->pcmid==33 ){echo $pcmi->items->pcmi_white->pcmi33[0]->value;}                                                                                             
                    ?>
                    </b></u> Jours &nbsp;&nbsp;
                    <?php 
                        echo condition_tick_no($pcmi_eval,$eval,32,$pcmi);                        
                        // echo '&#x2610;';
                        // if($pcmi->items->pcmi_white->jpcm32[0]->pcmid == 32 && $pcmi->items->pcmi_white->jpcm32[0]->date == $d){echo '&#x2611;';}else{echo '&#x2610;';}                        
                        // if($pcmi->items->pcmi_white->pcmi32[0]->pcmid  == 32){echo '&#x2610;';}else{echo '&#x2611;';}                        
                    ?> NO
                </td>
                <td colspan="15" style="background: #EFEFEF;"></td>
            </tr>

            <tr>
                <td style="text-align: center;"><?= $pcmi->date.'<br><hr>'.$i?></td>
                <td style="text-align: center;"><?= $pcmi->client_id?></td>
                <td style="text-align: center;">
                    <?= '<div style=" border-bottom:1px solid #000;text-align:center;">'.strtoupper($pcmi->beneficiary).'<br><br></div><br><div style=" border-bottom:1px solid #000;text-align:center;"><br>'.strtoupper($pcmi->chef).'<br><br></div><br>'?>
                    <?php 
                        foreach($district as $dist ){
                            if($dist->sector_code == $pcmi->sector){
                                echo'
                                <br><br>'.strtoupper($dist->section).'&nbsp;/&nbsp;'.strtoupper($pcmi->village).'';
                            }
                        }
                    // .).' / '.strtoupper($pcmi->village)
                    ?>
                </td>
                <td style="text-align: center;"><?= $pcmi->age.'<br>&nbsp;<hr><br>'.$pcmi->sex?></td>
                <td style="text-align: center;">
                    <?php 
                        // if($pcmi->items->pcmi_white->j210[0]->pcmid == 210 && $pcmi->items->pcmi_white->j210[0]->date == $d){echo $pcmi->items->pcmi_white->j210[0]->value;}else{echo '-';}
                        foreach ($pcmi_eval as $poids) :  
                            if( $pcmi->date == $poids->date && $pcmi->client_id == $poids->client_id){
                                if($poids->pcmid==210){echo $poids->value;}
                            }                                                
                        endforeach;
                    ?> 
                    &nbsp;Kg<br><hr>
                    <?php 
                        foreach ($pcmi_eval as $taille) :
                            if( $pcmi->date == $taille->date && $pcmi->client_id == $taille->client_id){
                          
                            if($taille->pcmid==211 ){echo $taille->value;} }                                               
                        endforeach;
                    ?> 
                    &nbsp;cm<br><hr>
                    <?php 
                        foreach ($pcmi_eval as $Temperature) :     
                            if( $pcmi->date == $Temperature->date && $pcmi->client_id == $Temperature->client_id){

                            if($Temperature->pcmid==212 ){echo $Temperature->value;}}                                                
                        endforeach;
                    ?> 
                    &deg; C
                </td>
                <td style="text-align: center;">
                    <?php 


                        // foreach($pcmi_eval as $nc_ac ):
                        //     if( ($nc_ac->period == $pcmi->period && $nc_ac->date == $pcmi->date) && $nc_ac->client_id == $pcmi->client_id){

                        //         if($nc_ac->value == 214)
                        //         {echo '&#x2714;';}
                        //         elseif($nc_ac->value != 213)
                        //         {echo '&#x2714;';}
                        //     }
                        // endforeach;
                        foreach($pcmi_eval as $nc_ac ){
                            if( $nc_ac->date == $pcmi->date && $nc_ac->client_id == $pcmi->client_id){
                                if($pcmi->insurance !="MUSA")
                                {$ins=$nc_ac->client_id;}
                                elseif($nc_ac->value =="214")
                                {echo '&#x2714;';$pid=$nc_ac->value;$cid=$nc_ac->client_id;}
                                elseif($nc_ac->value =="213")
                                {echo '&#x2714;';$pidd=$nc_ac->value;$cidd=$nc_ac->client_id;}
                            }
                        }
                        if($pid==214 && $cid== $pcmi->client_id){
                            echo '';
                        }elseif($ins== $pcmi->client_id){
                            // echo 'ins';
                            echo '&#x2714;';
                        }else{
                            echo '&#x2714;';
                        }
                    ?> 
                </td>
                <td style="text-align: center;">
                    <?php
                        if($pidd==213 && $cidd== $pcmi->client_id){
                            echo '&#x2714;';
                        } 
                        // if($pcmi->items->pcmi_white->pcmi[0]->value == 213){echo '&#x2714;';}   
                    ?>               
                </td>
                <td style="text-align: center;">
                    <?php 
                        foreach ($pcmi_eval as $Plaintes) :     
                            if( $pcmi->date == $Plaintes->date && $pcmi->client_id == $Plaintes->client_id){
                                if($Plaintes->pcmid==215){echo strtoupper($Plaintes->comment);}  
                            }                                              
                        endforeach;
                    ?> 
                </td>
                <td>
                    <?php                         
                         
                            echo condition_tick($pcmi_eval,$eval,1,$pcmi);
                            // echo '&#x2610;';
                    ?> 
                    Incapable de boir<br>  ou de prendre le sein <br>
                    <?php
                        echo condition_tick($pcmi_eval,$eval,2,$pcmi);                        
                        // echo '&#x2610;';
                    ?> 
                     &nbsp;Vomit tout <br>
                    <?php
                        echo condition_tick($pcmi_eval,$eval,3,$pcmi);                        
                        // echo '&#x2610;';
                    ?> 
                    &nbsp;Antécédents de convulsions au<br> cours de la maladie actuelle <br>
                    <?php
                        echo condition_tick($pcmi_eval,$eval,4,$pcmi);                        
                        // echo '&#x2610;';
                    ?> 
                    &nbsp;Léthargique/ inconcient <br>
                    <?php
                        echo condition_tick($pcmi_eval,$eval,5,$pcmi);                        
                        // echo '&#x2610;';
                    ?> 
                    &nbsp;Convulsions actuelles <br><br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    Signes de danger présent <br>
                    <?php
                        
                        echo condition_tick_yes($pcmi_eval,$eval,6,$pcmi);                        
                        // echo '&#x2610;';
                        
                    ?>  Oui
                    &nbsp;&nbsp;&nbsp;&nbsp; 
                    <?php
                        
                        echo condition_tick_no($pcmi_eval,$eval,6,$pcmi);                        
                        // echo '&#x2610;';
                                          
                    ?> NO                   
                </td>
                <td>
                    <br>
                    <?php
                        
                        echo condition_tick_yes($pcmi_eval,$eval,7,$pcmi);                        
                        // echo '&#x2610;';
                    ?> Oui
                    &nbsp;&nbsp;&nbsp;&nbsp; 
                    <?php
                        
                        echo condition_tick_no($pcmi_eval,$eval,7,$pcmi);                        
                        // echo '&#x2610;';
                    ?> NO 
                    <br>
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                    <u><b>
                    <?php                                                 
                        foreach($pcmi_eval as $jour_taux):
                            if( $pcmi->date == $jour_taux->date && $pcmi->client_id == $jour_taux->client_id){
                                if($jour_taux->pcmid==8 ){echo $jour_taux->value;}  
                            }                                              
                        endforeach;
                    ?>
                    </b></u> Jours &nbsp;&nbsp;
                    <br>
                    Respiration: 
                    <u><b>
                        <?php                                                         
                        foreach($pcmi_eval as $min_taux):
                            if( $pcmi->date == $min_taux->date && $pcmi->client_id == $min_taux->client_id){
                                if($min_taux->pcmid==9 ){echo $min_taux->value;}  
                            }                                              
                        endforeach;
                        ?>                    
                    </b></u> /minute<br>
                    <?php    
                        
                        echo condition_tick($pcmi_eval,$eval,10,$pcmi);                        
                        // echo '&#x2610;';
                    ?> 
                    &nbsp; Respiration rapide <br>
                    <?php
                        
                        echo condition_tick($pcmi_eval,$eval,11,$pcmi);                        
                        // echo '&#x2610;';
                    ?> 
                    &nbsp; Tirage sous-costal <br>
                    <?php
                        
                        echo condition_tick($pcmi_eval,$eval,12,$pcmi);                        
                        // echo '&#x2610;';
                    ?> 
                    &nbsp; Stridor <br><br><br><br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?php
                        
                        echo condition_tick($pcmi_eval,$eval,13,$pcmi);                        
                        // echo '&#x2610;';
                    ?> 
                    &nbsp; Pneumonie Grave<br> ou Maladie très grave <br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,14,$pcmi);                        
                        // echo '&#x2610;';
                    ?> 
                    &nbsp; Pneumonie <br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,15,$pcmi);                        
                        // echo '&#x2610;';
                    ?> 
                     &nbsp; Pas de pneumonie: Toux ou Rhume
                </td>
                <td>
                    <!--==========================  -->
                    <br>
                    <?php

                        echo condition_tick_yes($pcmi_eval,$eval,16,$pcmi);                         
                        // echo '&#x2610;';
                    ?> Oui
                    &nbsp;&nbsp;&nbsp;&nbsp; 
                    <?php

                        echo condition_tick_no($pcmi_eval,$eval,16,$pcmi);                       
                        // echo '&#x2610;';
                    ?> NO 
                    <br>
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                    <u><b>
                    <?php                                                 
                            foreach($pcmi->items->pcmi_white as $p):
                                if($p->pcmid==216 ){echo $p->value;}                                                                                                   
                            endforeach;
                    ?>
                    </b></u> Jours &nbsp;&nbsp;
                    <br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,17,$pcmi);                        
                        // echo '&#x2610;';
                    ?> 
                    &nbsp; Diarrhée durant 14 jours <br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,18,$pcmi);                        
                        // echo '&#x2610;';
                    ?> 
                    &nbsp; Sang dans les selles <br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,19,$pcmi);                        
                        // echo '&#x2610;';
                    ?> 
                    &nbsp; Léthargique/ inconscient<br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,20,$pcmi);                        
                        // echo '&#x2610;';
                    ?> 
                    &nbsp; Agité/ Irritable <br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,21,$pcmi);                        
                        // echo '&#x2610;';
                    ?>
                    &nbsp; Yeux enfoncés <br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,22,$pcmi);                        
                        // echo '&#x2610;';
                    ?> 
                    &nbsp; Boit avidement<br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,23,$pcmi);                        
                        // echo '&#x2610;';
                    ?>
                    &nbsp; Incapable de boire ou boit difficilement<br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,24,$pcmi);                        
                        // echo '&#x2610;';
                    ?> 
                    &nbsp; Pli cutanee s'efface lentement<br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,25,$pcmi);                        
                        // echo '&#x2610;';
                    ?> 
                    &nbsp; Pli cutanee s'efface tres lentement<br><br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,26,$pcmi);                        
                        // echo '&#x2610;';
                    ?> 
                    &nbsp; Déshydratation sévère <br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,27,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                    &nbsp; Signe evidents de Déshydratation <br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,28,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                    &nbsp; Pas de déshydratation <br><hr>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,29,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                    &nbsp; Diarrhée persistante sévère <br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,30,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                    &nbsp; Diarrhée persistante <br><hr>                    
                    <?php

                        echo condition_tick($pcmi_eval,$eval,31,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                    &nbsp; Diarrhée sanglante <br>
                </td>
                <td rowspan="">                    
                    <?php

                        echo condition_tick($pcmi_eval,$eval,34,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                     &nbsp; Fièvre depuis 7 jours <br> et présente tous les jours<br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,35,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                     &nbsp; Diarrhée modérée <br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,36,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                    &nbsp; Vomissements mineurs <br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,37,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                     &nbsp; Raideur de la nuque <br>
                    - Résultats de GE<br>
                    <?php

                        // echo condition_tick($pcmi_eval,$eval,38,$pcmi);                        
                        // echo '&#x2610;';
                        // laboratwari;


                        foreach($pcmi_labo as $lab){
                            if( ($lab->date == $pcmi->date) && $lab->client_id == $pcmi->client_id && $lab->lab_order_item == "107"){
                                // echo '&#x2611;';
                                if($lab->result==1 ){
                                    $positif=$lab->result;$cid=$pcmi->client_id;

                                }elseif($lab->result==3){
                                    $negatif=$lab->result;$cid=$pcmi->client_id;

                                }
                            }else{
                                $no_ge=999;
                                // echo '&#x2611;';
                            }
                        }
                        if($positif==1 && $cid== $pcmi->client_id){
                            echo '&#x2611;';
                        }elseif($negatif==3 && $cid== $pcmi->client_id){
                            echo '&#x2610;';
                        }elseif($no_ge==999){
                            echo '&#x2610;';

                        }
   
                                               
                    ?> &nbsp;Positive
                    <?php                         

                        foreach($pcmi_labo as $lab){
                            if( ($lab->date == $pcmi->date) && $lab->client_id == $pcmi->client_id && $lab->lab_order_item == "107"){
                                // echo '&#x2611;';
                                if($lab->result==1 ){
                                    $positif=$lab->result;$cid=$pcmi->client_id;

                                }elseif($lab->result==3){
                                    $negatif=$lab->result;$cid=$pcmi->client_id;

                                }
                            }else{
                                $no_ge=999;
                                // echo '&#x2611;';
                            }

                        }
                        if($positif==1 && $cid== $pcmi->client_id){
                            echo '&#x2610;';
                        }elseif($negatif==3 && $cid== $pcmi->client_id){
                            echo '&#x2611;';
                        }elseif($no_ge==999){
                            echo '&#x2610;';

                        }                      
                    ?> &nbsp;Negative <br>
                    - Résultats de TDR<br>
                    <?php                         
                        foreach($pcmi_eval as $eval ){
                            if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                if($eval->pcmid ==397){
                                    $pid=$eval->pcmid;$cid=$eval->client_id;
                                }
                            }
                        }
                        if($pid==397 && $cid== $pcmi->client_id){
                            echo '&#x2611;';

                        }else{
                            echo '&#x2610;';

                        }                     
                    ?> &nbsp;Positive
                    <?php                         
                        foreach($pcmi_eval as $eval ){
                            if($pcmi->date == $eval->date && $pcmi->client_id == $eval->client_id){
                                if($eval->pcmid ==399){
                                    $pid=$eval->pcmid;$cid=$eval->client_id;
                                }
                            }
                        }
                        if($pid==399 && $cid== $pcmi->client_id){
                            echo '&#x2611;';

                        }else{
                            echo '&#x2610;';

                        }                         
                    ?> &nbsp;Negative
                    <br><br><br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,39,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                     &nbsp; Paludisme Grave <br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,40,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                    &nbsp; Maladie fébrile très Grave <br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,41,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                    &nbsp; Paludisme simple <br>Troubles digestifs mineurs <br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,42,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                    &nbsp; Paludisme simple avec <br> 
                    <?php

                        echo condition_tick($pcmi_eval,$eval,43,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                     &nbsp; Paludisme peu probable <br><br>
                </td>
                <td>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,44,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                     &nbsp; Antécédents de rougeole au cours des 3 derniers mois <br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,45,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                     &nbsp; Eruption géneralisée et un des signes suivats: <br>
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                    <?php

                        echo condition_tick($pcmi_eval,$eval,46,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                    &nbsp; toux<br>
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                    <?php

                        echo condition_tick($pcmi_eval,$eval,47,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                    &nbsp; yeux rouges <br>
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                    <?php

                        echo condition_tick($pcmi_eval,$eval,48,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                    &nbsp; écoulement nasal <br>
                    -><i><b>Rougeole?                        
                    <?php

                        echo condition_tick_yes($pcmi_eval,$eval,49,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?>
                    &nbsp;Oui
                    <?php

                        echo condition_tick_no($pcmi_eval,$eval,49,$pcmi);                             
                        // echo '&#x2610;';
                                                
                    ?> No
                     </b></i><br>
                    <!--<div style=" border-bottom:1px solid #000;">&nbsp;</div>-->
                    <?php

                        echo condition_tick($pcmi_eval,$eval,50,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                     &nbsp; Ulcerations dans la bouche<br>
                    &nbsp;&nbsp;&nbsp;&nbsp;-Si ulcérations:<br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,51,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                      profondes et/ou étendues? <br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,52,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?>  
                    &nbsp; Opacités de la cornée<br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,53,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                    &nbsp; Pus aux yeux
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,54,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                    &nbsp; Rougeole grave et compliquée<br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,55,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                    &nbsp; Rougeole avec complications <br> aux yeux et/ou à la Bouche<br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,56,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                    &nbsp; Rougeole<br>
                </td>
                <td>                        
                    <?php

                        echo condition_tick_yes($pcmi_eval,$eval,57,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                    &nbsp;Oui
                    <?php

                        echo condition_tick_no($pcmi_eval,$eval,57,$pcmi);                        
                        // echo '&#x2610;';
                                                
                    ?> 
                    &nbsp;No
                    <br><br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,58,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                     &nbsp; Douleur d\'oreille<br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,59,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                    &nbsp; Ecoulement d\'oreille depuis <u><b>
                    <?php 
                        // if($pcmi->items->pcmi_white->j60[0]->pcmid == 60 && $pcmi->items->pcmi_white->j60[0]->date == $d)
                        // {echo '<b>'.$pcmi->items->pcmi_white->j60[0]->value.'</b>';}                        
                            if($q[0]->pcmid==60 ){echo '<b>'.$q[0]->value.'</b>';}                                                                                                   
                    ?>
                    </b></u>&nbsp;jours<br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,61,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                     &nbsp; Douleur à la pression du tragus <br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,62,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                     &nbsp; Gonflement douloureux derrière l\'oreille <br><br><br><br><br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,63,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                     &nbsp; Mastoïdïte <br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,64,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                     &nbsp; Infection Aigue de l\'oreille <br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,65,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                     &nbsp; Infection chronique de l\'oreille <br>
                    <?php

                        echo condition_tick($pcmi_eval,$eval,66,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                     &nbsp; Pas d\'infection d\'oreille <br>
                </td>
                <td>&nbsp;
                    Pâleur palmaire<br>
                    <?php
                        echo condition_tick($pcmi_eval,$eval,67,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                     &nbsp; Sévère<br>
                    <?php
                        echo condition_tick($pcmi_eval,$eval,68,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                    &nbsp; Légère <br>
                    <?php
                        echo condition_tick($pcmi_eval,$eval,69,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?>  
                    &nbsp; Absente (Pas de pâleur) <br>
                    <br><br><br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?php
                        echo condition_tick($pcmi_eval,$eval,70,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                     &nbsp; Anémie sévère<br> 
                    <?php
                        echo condition_tick($pcmi_eval,$eval,71,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                     &nbsp; Anémie Légère<br> 
                    <?php
                        echo condition_tick($pcmi_eval,$eval,72,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                     &nbsp; Pas d\'anémie<br> 
                </td>
                <td>
                    Œdème des deux pieds? <br>
                    <?php
                        echo condition_tick_yes($pcmi_eval,$eval,73,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                    &nbsp;Oui
                    <?php
                        echo condition_tick_no($pcmi_eval,$eval,73,$pcmi);                        
                        // echo '&#x2610;';
                                                
                    ?> 
                    &nbsp;No

                    <br>
                    Signe de gravite? <br>
                    <?php
                        echo condition_tick_yes($pcmi_eval,$eval,74,$pcmi);                        
                        // echo '&#x2610;';
                    ?> 
                    &nbsp;Oui
                    <?php
                        echo condition_tick_no($pcmi_eval,$eval,74,$pcmi);                        
                        // echo '&#x2610;';
                                                
                    ?> 
                    &nbsp;No

                    <br>
                    MUAC (en mm) <u><b>
                    <?php 
                        // if($pcmi->items->pcmi_white->j75[0]->pcmid == 75 && $pcmi->items->pcmi_white->j75[0]->date == $d)
                        // {echo '<b>'.$pcmi->items->pcmi_white->j75[0]->value.'</b>';}                        
                        foreach($pcmi->items->pcmi_white as $it):
                            if($it->pcmid==75 ){echo '<b>'.$it->value.'</b>';}     
                        endforeach;                                  
                    ?>
                    </b></u><br><br>   
                    <table border="1" style="border-collapse: collapse;margin-left:15px;">
                        <tr>
                            <th style="width: 40%; height:45px; text-align: left;">SD</th>
                            <th style="width: 20%; height:45px; text-align: center;">P/T</th>
                            <th style="width: 20%; height:45px; text-align: center;">T/A</th>
                            <th style="width: 20%; height:45px; text-align: center;">P/A</th>
                        </tr>
                        <tr>
                            <th style="text-align: left;">&nbsp;< -3</td>
                            <th style="text-align: center;">
                                <?php
                                    echo condition_tick($pcmi_eval,$eval,76,$pcmi);                                    
                        // echo '&#x2610;';
                                                                      
                                ?> &nbsp;
                            </th>
                            <th style="text-align: center;">
                                <?php
                                    echo condition_tick($pcmi_eval,$eval,77,$pcmi);                                    
                        // echo '&#x2610;';
                                                                      
                                ?> &nbsp;
                            </th>
                            <th style="text-align: center;">
                                <?php
                                    echo condition_tick($pcmi_eval,$eval,78,$pcmi);                                    
                        // echo '&#x2610;';
                                                                   
                                ?> &nbsp;
                            </th>
                        </tr>
                        <tr>
                            <th style="text-align: left;">&nbsp;Entre -2 et -3</th>
                            <th style="text-align: center;">
                                <?php
                                    echo condition_tick($pcmi_eval,$eval,79,$pcmi);                                    
                        // echo '&#x2610;';
                                                                      
                                ?> &nbsp;
                            </th>
                            <th style="text-align: center;">
                                <?php
                                    echo condition_tick($pcmi_eval,$eval,80,$pcmi);                                    
                        // echo '&#x2610;';
                                                                     
                                ?> &nbsp;
                            </th>
                            <th style="text-align: center;">
                            <?php
                                echo condition_tick($pcmi_eval,$eval,81,$pcmi);                                
                        // echo '&#x2610;';
                                                              
                            ?>  &nbsp;
                            </th>
                        </tr>
                        <tr>
                            <th style="text-align: left;">&nbsp;> -2</th>
                            <th style="text-align: center;">
                                <?php
                                    echo condition_tick($pcmi_eval,$eval,82,$pcmi);                                    
                        // echo '&#x2610;';
                                                                   
                                ?> &nbsp;
                            </th>
                            <th style="text-align: center;">
                                <?php
                                    echo condition_tick($pcmi_eval,$eval,83,$pcmi);                                    
                        // echo '&#x2610;';
                                                                    
                                ?> &nbsp;
                            </th>
                            <th style="text-align: center;">
                                <?php
                                    echo condition_tick($pcmi_eval,$eval,84,$pcmi);                                    
                        // echo '&#x2610;';
                                                                      
                                ?> &nbsp;
                            </th>
                        </tr>
                    </table>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?php
                        echo condition_tick($pcmi_eval,$eval,85,$pcmi);                        
                        // echo '&#x2610;';
                                                
                    ?> 
                     &nbsp;  Malnutrition Aigue sévère avec complication<br>
                    <?php
                        echo condition_tick($pcmi_eval,$eval,86,$pcmi);                        
                        // echo '&#x2610;';
                                                
                    ?> 
                     &nbsp;  Malnutrition Aigue modérée avec complication<br>
                    <?php
                        echo condition_tick($pcmi_eval,$eval,87,$pcmi);                        
                        // echo '&#x2610;';
                                                
                    ?> 
                     &nbsp;  Malnutrition Aigue sévère sans complication<br>
                    <?php
                        echo condition_tick($pcmi_eval,$eval,88,$pcmi);                        
                        // echo '&#x2610;';
                                                
                    ?> 
                     &nbsp;  Malnutrition Aigue modérée sans complication<br>
                    <?php
                        echo condition_tick($pcmi_eval,$eval,89,$pcmi);                        
                        // echo '&#x2610;';
                                                
                    ?> 
                     &nbsp;  Malnutrition chronique sévère<br>
                    <?php
                        echo condition_tick($pcmi_eval,$eval,90,$pcmi);                        
                        // echo '&#x2610;';
                                                
                    ?> 
                     &nbsp;  Malnutrition chronique modérée<br>
                    <?php
                        echo condition_tick($pcmi_eval,$eval,91,$pcmi);                        
                        // echo '&#x2610;';
                                                
                    ?> 
                     &nbsp;  Pas de Malnutrition
                </td>


                <!-- ////////////////////////////////////////////////////// -->


                
                <td>
                    &nbsp;- Sérologie de l'enfant:
                    &nbsp;
                    <?php
                        echo condition_tick($pcmi_eval,$eval,92,$pcmi);                        
                        // echo '&#x2610;';
                                                
                    ?> &nbsp;(+), &nbsp;
                    <?php
                        echo condition_tick($pcmi_eval,$eval,93,$pcmi);                        
                        // echo '&#x2610;';
                                                
                    ?> &nbsp;(-),  &nbsp;
                    <?php
                        echo condition_tick($pcmi_eval,$eval,94,$pcmi);                        
                        // echo '&#x2610;';
                                                
                    ?> &nbsp;Non disponible <br>
                    Si positif, enfant à 9 mois?
                    <?php
                        echo condition_tick_yes($pcmi_eval,$eval,96,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                    &nbsp;Oui
                    <?php
                        echo condition_tick_no($pcmi_eval,$eval,96,$pcmi);                        
                        // echo '&#x2610;';
                                            
                    ?> 
                    &nbsp;No
                    <br>
                    Si positif, enfant à 24 mois?
                    <?php
                        echo condition_tick_yes($pcmi_eval,$eval,96,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> 
                    &nbsp;Oui
                    <?php
                        echo condition_tick_no($pcmi_eval,$eval,96,$pcmi);                        
                        // echo '&#x2610;';
                                            
                    ?> 
                    &nbsp;No
                    <br>
                    - PCR à 6 semaines:
                    &nbsp;
                    <?php
                        echo condition_tick($pcmi_eval,$eval,97,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> &nbsp;(+),&nbsp;
                    <?php
                        echo condition_tick($pcmi_eval,$eval,98,$pcmi);                        
                        // echo '&#x2610;';
                                               
                    ?> &nbsp;(-),&nbsp;
                    <?php
                        echo condition_tick($pcmi_eval,$eval,99,$pcmi);                        
                                               
                    ?> &nbsp; Non disponible <br>- PCR de confirmation:
                    &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,100,$pcmi);
                    ?> &nbsp;(+),&nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,101,$pcmi);
                    ?> &nbsp;(-),
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,102,$pcmi);
                    ?>  Non disponible <br>
                    - Sérologie de la mère: 
                    &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,103,$pcmi);
                    ?> &nbsp;(+),&nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,104,$pcmi);
                    ?> &nbsp;(-),                     
                    <?php                     
                        echo condition_tick($pcmi_eval,$eval,105,$pcmi);
                    ?> Non disponible <br>
                    - Sérologie du père:
                    &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,106,$pcmi);
                    ?> &nbsp;(+),&nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,107,$pcmi);
                    ?> &nbsp;(-),&nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,108,$pcmi);
                    ?> &nbsp; Non disponible
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                    <br><br><br><br><br><br>
                    <!-- <b>Rechercher les signes du VIH symptomatique</b><br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,109,$pcmi);
                    ?> 
                    &nbsp;Pneumonie actuelle<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,110,$pcmi);
                    ?> 
                    &nbsp;Diarrhée persistante actuelle ou dans les 3 deniers<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,111,$pcmi);
                    ?> 
                    &nbsp;Ecoulement d\'oreille actuel ou dans le passé<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,112,$pcmi);
                    ?> 
                    &nbsp;Malnutrition<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,113,$pcmi);
                    ?> 
                    &nbsp;Tuberculose<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,114,$pcmi);
                    ?> 
                    &nbsp;Ganglions sur deux aires ou plus<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,115,$pcmi);
                    ?> 
                    &nbsp;Muguet bucal<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,116,$pcmi);
                    ?> 
                    &nbsp;Gonflement des parotides -->
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,117,$pcmi);
                    ?> 
                    &nbsp;Infection VIH confirmée<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,118,$pcmi);
                    ?> 
                    &nbsp;Infection VIH Possible et/ou exposition au VIH<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,217,$pcmi);
                    ?> 
                    &nbsp;Infection VIH Probable<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,119,$pcmi);
                    ?> 
                    &nbsp;Pas d'infection à VIH
                </td>
                <td>
                    &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,120,$pcmi);
                    ?> &nbsp;Contact avec TPB+<br>
                    &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,121,$pcmi);
                    ?> 
                    &nbsp;Toux depuis 14 jours ou plus<br>
                    &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,122,$pcmi);
                    ?> 
                    &nbsp;Fièvre depuis 14 jours ou plus<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,123,$pcmi);
                    ?> &nbsp;Perte de poids ou de gain ponderale<br>
                    <b>->Risque de TB:&nbsp;</b>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,124,$pcmi);
                    ?> &nbsp;Haut
                    <?php                         
                    ?> &nbsp;Faible
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                    &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,125,$pcmi);
                    ?> &nbsp;Toux depuis 14 jours ou plus malgré traitement<br>
                    Amoxicilline pdt 5 jrs<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,126,$pcmi);
                    ?> 
                    &nbsp;Fièvre depuis 14 jours ou plus malgré le traitement<br>
                    Amoxy pdt 5 jrs, GE(-) et absence d\'autres causes<br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                    - Microscopie, Culture ou Genexpert:
                    &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,127,$pcmi);
                    ?> <br>
                    - RX Thorax Suggestive:
                    &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,128,$pcmi);
                    ?> &nbsp;(+),&nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,129,$pcmi);
                    ?> &nbsp;(-),&nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,130,$pcmi);
                    ?> &nbsp;Non dispo <br>
                    - IDR &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,131,$pcmi);
                    ?> &nbsp;(+),&nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,132,$pcmi);
                    ?> &nbsp;(-),&nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,133,$pcmi);
                    ?> &nbsp;Non disponible <br>
                    - Sérologie VIH &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,135,$pcmi);
                    ?> &nbsp;(+),&nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,136,$pcmi);
                    ?> &nbsp;(-),&nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,134,$pcmi);
                    ?> &nbsp;Non disponible 
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,137,$pcmi);
                    ?> &nbsp;TB Pulmonaire Bactériologiquement confirmé<br>
                    &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,138,$pcmi);
                    ?> &nbsp;TB Pulmonaire Cliniquement Diagnostiqué<br>
                    &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,139,$pcmi);
                    ?> &nbsp;Exposition à la TB<br>
                    &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,140,$pcmi);
                    ?> &nbsp;TB Possible<br>
                    &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,141,$pcmi);
                    ?> &nbsp;TB peu Probable
                </td>
                <td>
                    &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,142,$pcmi);
                        ?> &nbsp;BCG<br>
                    - Polio:<br>
                    &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,143,$pcmi);
                    ?> &nbsp;0 &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,144,$pcmi);
                    ?> 
                    &nbsp;1 &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,145,$pcmi);
                    ?> 
                    &nbsp;2 &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,146,$pcmi);
                    ?> 
                    &nbsp;3  +IPV<br>
                    - Pentavalent:<br>
                    &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,147,$pcmi);
                    ?> &nbsp;1 &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,148,$pcmi);
                    ?> 
                    &nbsp;2 &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,149,$pcmi);
                    ?> 
                    &nbsp;3<br>
                    - Rotavirus:<br>
                    &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,150,$pcmi);
                    ?> &nbsp; 1 &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,151,$pcmi);
                    ?> &nbsp;2<br>
                    - PCV:<br>
                    &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,152,$pcmi);
                    ?> &nbsp; 1 &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,153,$pcmi);
                    ?> &nbsp;2 &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,154,$pcmi);
                    ?> &nbsp; 3<br>
                    - Anti Rougeole et Rubéole:<br>
                    &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,155,$pcmi);
                    ?> &nbsp;9 mois &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,156,$pcmi);
                    ?> &nbsp;15 mois<br><br><br><br><br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                    &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,157,$pcmi);
                    ?> &nbsp;Vaccins à administrer ce jour:<br>&nbsp;<u><b>
                    <?php       
                        echo condition_tick($pcmi_eval,$eval,158,$pcmi);

                        // foreach($pcmi->items->pcmi_white as $it):
                        //     {echo '<b>'.$itpcmi->items->pcmi_white->pcmi8[0]->value.'</b>';}                                                  
                        // endforeach;
                    ?> 
                    </b></u>&nbsp;
                </td>
                <td>
                    -Enfant age de 6 derniers mois ou plus?<br><br>
                    &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,161,$pcmi);
                    ?> &nbsp;Oui &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,164,$pcmi);
                    ?> &nbsp;No &nbsp; <br><br>
                    -Vit A reçu au cours <br><br> des 6 derniers mois<br><br>
                    &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,159,$pcmi);
                    ?> &nbsp;Oui &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,160,$pcmi);
                    ?> &nbsp;No &nbsp;<br><br>
                    <!-- &nbsp;<?= $pcmi->infection161 ?>&nbsp;N/A<br><br> -->
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,161,$pcmi);
                    ?>
                    - Mebendazole/ Albendazole<br> reçu au cours<br><br> des 6 derniers mois<br><br> 
                    &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,162,$pcmi);
                    ?> &nbsp;Oui &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,163,$pcmi);
                    ?> &nbsp;No &nbsp;
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,164,$pcmi);
                    ?>
                    <!-- &nbsp;<?= $pcmi->infection164 ?>&nbsp;N/A<br><br><br><br><br><br><br><br> -->
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,165,$pcmi);
                    ?> 
                    &nbsp;Vitamine A à administrer ce jour:<br>
                    <?php                                            
                        // foreach($pcmi->items->pcmi_white as $it):
                            {echo '<b>'.$pcmi->items->pcmi_white->pcmi[0]->value.'</b>';}                                                                                                    
                        // endforeach;
                    ?><br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,167,$pcmi);
                    ?> &nbsp;Déparasitage à administrer <br>ce jour:&nbsp;<u><b><br>
                    <?php                                           
                        // foreach($pcmi->items->pcmi_white as $it) :
                            {echo '<b>'.$pcmi->items->pcmi_white->pcmi[0]->value.'</b>';}                                                                                                    
                        // endforeach;
                    ?> 
                    </u></b>&nbsp;<br>                
                </td>

                <td>
                    -Allaitement au sein:
                    <br>&nbsp;
                    <?php                         
                        echo condition_tick_yes($pcmi_eval,$eval,169,$pcmi);
                    ?>&nbsp; OUI&nbsp;
                    <?php 
                        echo condition_tick_no($pcmi_eval,$eval,169,$pcmi);                        
                    ?>&nbsp; NON 
                    <br>
                    Si oui, la nuit?
                    <br>&nbsp;
                    <?php                         
                        echo condition_tick_yes($pcmi_eval,$eval,170,$pcmi);
                    ?>&nbsp; OUI&nbsp;
                    <?php 
                        echo condition_tick_no($pcmi_eval,$eval,170,$pcmi);                       
                    ?>&nbsp; NON
                    <br>
                    Nbre de fois en 24h:<u><b>&nbsp;
                    <?php                                                
                        // foreach($pcmi->items->pcmi_white as $it):
                            {echo '<b>'.$pcmi->items->pcmi_white->pcmi[0]->value.'</b>';}                                        
                        // endforeach;
                    ?> 
                    </b></u><br>
                    - Autres aliments et liquides:<br>
                    &nbsp;
                    <?php                         
                        echo condition_tick_yes($pcmi_eval,$eval,172,$pcmi); 
                    ?>&nbsp; OUI&nbsp;
                    <?php
                        echo condition_tick_no($pcmi_eval,$eval,172,$pcmi);                         
                    ?>&nbsp; NON
                    <br> -Si oui lesquels?
                    <u><b>&nbsp;
                    <?php                                                
                        foreach ($pcmi_eval as $sioui) :
                            if( $pcmi->date == $sioui->date && $pcmi->client_id == $sioui->client_id){
                                if($sioui->pcmid==173 ){echo $sioui->comment;} 
                            }                                               
                        endforeach;
                    ?> 
                    </b></u><br>
                    Nbre de fois en 24h:<u><b>&nbsp;
                    <?php                                                
                        foreach ($pcmi_eval as $conduite) :
                            if( $pcmi->date == $conduite->date && $pcmi->client_id == $conduite->client_id){
                                if($conduite->pcmid==174 ){echo $conduite->value;} 
                            }                                               
                        endforeach;
                    ?> 
                    </b></u><br>
                    - Si malnutrition, quantité<br> par repas<u><b>&nbsp;
                    <?php                                                
                        foreach ($pcmi_eval as $malnut) :
                            if( $pcmi->date == $malnut->date && $pcmi->client_id == $malnut->client_id){
                                if($malnut->pcmid==175 ){echo $malnut->value;} 
                            }                                               
                        endforeach;
                    ?> 
                    </b></u><br>
                    - Qui fait manger l'enfant?<u><b>&nbsp;
                    <?php                                              
                        foreach ($pcmi_eval as $quifait) :
                            if( $pcmi->date == $quifait->date && $pcmi->client_id == $quifait->client_id){
                                if($quifait->pcmid==176 ){echo $quifait->comment;} 
                            }                                               
                        endforeach;
                    ?> 
                    </b></u><br>
                    -Comment?
                    <u><b>&nbsp;
                    <?php                                               
                        foreach ($pcmi_eval as $cmt) :
                            if( $pcmi->date == $cmt->date && $pcmi->client_id == $cmt->client_id){
                                if($cmt->pcmid==177 ){echo $cmt->comment;} 
                            }                                               
                        endforeach;
                    ?> 
                    </b></u><br><br><br><br><br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,178,$pcmi);
                    ?> &nbsp;Problème d\'alimentation<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,179,$pcmi);
                        // if($pcmi->items->pcmi_white->pcmi [0]->pcmid == 179){echo '&#x2611;';}else{echo '&#x2610;';}                        
                    ?> &nbsp;Pas de Problème d\'alimentation
                </td>
                <td>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,180,$pcmi);
                    ?> &nbsp;Eruption cutanée<br> non spécifique<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,395,$pcmi);
                    ?> &nbsp;Infection cutanée Gale<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,181,$pcmi);
                    ?> &nbsp;Infections cutanées Mycoses<br> Superficielles<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,182,$pcmi);
                    ?> &nbsp;Infections cutanées autres<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,183,$pcmi);
                    ?> &nbsp;Parassitoses intestinales<br> Méningite presumee<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,184,$pcmi);
                    ?> &nbsp;Infections des dents et des<br> gencives<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,185,$pcmi);
                    ?> &nbsp;Infections des voies urinaires<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,186,$pcmi);
                    ?> &nbsp;Intoxications alimentaires<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,187,$pcmi);
                    ?> &nbsp;Fractures<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,188,$pcmi);
                    ?> &nbsp;Traumatismes physiques,<br>autres que les Fractures<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,189,$pcmi);
                    ?> &nbsp;Autre problemes & préciser<br>
                    <?php                        
                        foreach($pcmi->items->pcmi_white as $it):
                            if($it->pcmid==189 ){echo '<center><b><u>'.$it->comment.'</u></b></center>';}                                                              
                        endforeach;
                    ?>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?php
                        $t=0;
                        foreach($pcmi_labo as $lab){
                            if( ($lab->period == $pcmi->period && $lab->date == $pcmi->date) && $lab->client_id == $pcmi->client_id){
                                $t++;
                                $nfs=$lab->lab_order_item ;

                                if($nfs != 10 && $nfs !=11 )
                                echo '<div  style=" border-bottom:1px solid #999;">&nbsp;'.$t.'- '.$lab->lab_item.'</div>';
                            }
                        }
                    ?>
                </td>
                <td>
                    <?php
                        $t=0;
                        foreach($pcmi_med as $med){
                            if($med->client_id == $pcmi->client_id && $med->period == $pcmi->period && $med->date == $pcmi->date){
                                $t++;

                                echo '<div  style=" border-bottom:1px solid #999;">&nbsp;'.$t.'- '.strtoupper($med->med_item).' [<b style="color:blue;">'.$med->med_quantity.'</b>]&nbsp;(<b style="color:red;">';

                                foreach($poso as $pos){
                                    if( $pos->date == $med->date && $pos->client_id == $med->client_id && $pos->item == $med->med_item)
                                    {
                                        echo $pos->posologie;

                                    }
                                }
                                echo '</b>)</div>';

                            }
                        }
                    ?>

                    <div  style=" border-bottom:1px solid #000;">&nbsp;</div><br>

                    <?php
                        $t=0;
                        foreach($ho as $hosp){
                            if($hosp->client_id == $pcmi->client_id && $hosp->period == $pcmi->period && $hosp->date == $pcmi->date){
                                $t++;

                                echo '<div  style=" border-bottom:1px solid #999;">&nbsp;'.$t.'- '.$hosp->hosp_item.'&nbsp;En:'.$hosp->entry_date.',&nbsp;EX:'.$hosp->exit_date.'</div>';
                            }
                        }
                    ?>
                    <div  style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?php
                        $t=0;
                        foreach($so as $soin){
                            if($soin->client_id == $pcmi->client_id && $soin->period == $pcmi->period && $soin->date == $pcmi->date){
                                $t++;

                                echo '<div  style=" border-bottom:1px solid #999;">&nbsp;'.$t.'- '.$soin->act_med_item.'</div>';
                            }
                        }
                    ?><br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    <?php
                        $t=0;
                        foreach($pcmi_labo as $lab){
                            if( ($lab->period == $pcmi->period && $lab->date == $pcmi->date) && $lab->client_id == $pcmi->client_id){
                                if($lab->result==1 ){
                                    $t++;

                                    $result='Positive';
                                    echo '<div  style=" border-bottom:1px solid #999;">&nbsp;'.$t.'- '.'<b style="color:red;">'.$result.'</b>&nbsp;</div>';
                                }elseif($lab->result==3){
                                    $result='Negative';
                                    $t++;

                                    echo '<div  style=" border-bottom:1px solid #999;">&nbsp;'.$t.'- '.'<b style="color:green;">'.$result.'</b>&nbsp;</div>';
                                }else{
                                    $t++;

                                    echo '<div  style=" border-bottom:1px solid #999;">&nbsp;'.$t.'- ';
                                    if($lab->lab_item=="GS Rhesus"){$result1=$lab->result; echo'<b style="color:salmon;">';}
                                    else{$result1=''; echo'<b style="color:#09F;">';}
                                    echo $lab->comment.'</b>&nbsp;</div>';
                                }
                            }
                        }
                    ?>
                </td>
                <td>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,190,$pcmi); 
                    ?>
                    &nbsp;Allaitement<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,191,$pcmi);
                    ?>
                    &nbsp;Chauffer l'enfant<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,192,$pcmi);
                    ?>
                    &nbsp;Espacement des naissances<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,193,$pcmi);
                    ?>
                    &nbsp;Alimentation<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,194,$pcmi);
                    ?>
                    &nbsp;Position au sein <br> 
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,397,$pcmi);
                    ?>
                    Traitement à domicile
                    <br><br>
                    Quand revenir:
                    <?php                              
                        foreach ($pcmi_eval as $quand) :
                            if( $pcmi->date == $quand->date && $pcmi->client_id == $quand->client_id){
                                if($quand->pcmid==209 ){echo $quand->comment;} 
                            }                                               
                        endforeach;
                    ?>
                    <br><br> <br><br><br><br>
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                </td>
                <td>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,195,$pcmi);
                    ?> &nbsp;Est incapable de<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,196,$pcmi);
                    ?> &nbsp;Devient plus malade<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,197,$pcmi);
                    ?> &nbsp;Dèveloppe de la<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,198,$pcmi);
                    ?> &nbsp;Respiration rapid<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,199,$pcmi);
                    ?> &nbsp;Respiration difficile<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,200,$pcmi);
                    ?> &nbsp;Sang dans les selles<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,201,$pcmi);
                    ?> &nbsp;Boit difficilement
                </td>
                <td>
                <label for="" style="margin: 5px;">
                        <?php
                            echo $pcmi->items->reference;
                        ?>
                    </label>
                </td>
                <td> 
                    Fait le:<u><b>&nbsp;
                    <?php                         
                       foreach ($pcmi_eval as $fait) :
                            if( $pcmi->date == $fait->date && $pcmi->client_id == $fait->client_id){
                                if($fait->pcmid==203 ){echo $fait->comment;} 
                            }                                               
                        endforeach;
                    ?> </b></u><br><br>
                    <b>-Résultat:<br>&nbsp;</b><br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,204,$pcmi);
                    ?> &nbsp;Amélioré<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,205,$pcmi);
                    ?> &nbsp;Détérioré<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,206,$pcmi);
                    ?> &nbsp;Stationnaire<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,207,$pcmi);
                    ?> &nbsp;Non documenté<br>
                    <?php                         
                        echo condition_tick($pcmi_eval,$eval,208,$pcmi);
                    ?> &nbsp;Décédé<br>
                    <b>-Conduite à tenir:</b><br>
                    <u><b>&nbsp;
                    <?php                         
                        foreach ($pcmi_eval as $conduite) :
                            if( $pcmi->date == $conduite->date && $pcmi->client_id == $conduite->client_id){
                                if($conduite->pcmid==209 ){echo $conduite->comment;} 
                            }                                               
                        endforeach;
                    ?> &nbsp;</b></u>
                </td>
                <td>
                    <!-- // foreach($pcmi->items->users as $nurse): endforeach;
                    // foreach($users as $user):
                    //     if($med->user == $user->user_id || $nurse->nuser_id == $user->user_id)
                    // endforeach; -->
                    <?php 
                        
                        echo $pcmi->user .'<br><br>';

                        $sign = $pcmi->signature;
                        $z = explode('=', $sign);
                        $y = $z[1];
                        $w = explode('&', $y);
                        $t = $w[0];
                        echo '<img style="width:150px; height:49px;border:0px solid #f00; background-color:#fff;" src="' . $t . '"/>';
                    ?>
                </td>
        </tr>   
        <?php  endforeach;?>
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

        function tableSearch2() {
            let input, filter, table, tr, td, txtValue;

            //Intialising Variables
            input = document.getElementById("myName");
            filter = input.value.toUpperCase();
            table = document.getElementById("myTable");
            tr = table.getElementsByTagName("tr");

            for (let i = 0; i < tr.length; i++) {
                td = tr[i].getElementsByTagName("td")[2];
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
</html>