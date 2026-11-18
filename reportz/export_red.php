<?php
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    // include "link.php";
    $output ='';
    if (isset($_POST["export"])) {

        $clt = json_decode(file_get_contents('../cache/red.json'));
    
            $output.='
            <table border="1" width="" style="background-color:#fbf;border-collapse: collapse;">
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

            foreach($clt as $red){
                
            $output.='
                <tr>
                    <td style="text-align: center;" rowspan="2"><br><br><br><br><br><br><br><div style="border-bottom:1px solid #000;margin-bottom:1px;text-align:center;">'.$red->red->date.'</div><br>'.$red->red->no.'</td>
                    <td style="text-align: center;" rowspan="2"><br><br><br><br><br><br><br><br>'.$red->red->bene.'<br><br><br><br>'.$red->red->chef.'<br></td>
                    <td style="text-align: center;" rowspan="2"><br><br><br><br><br><br><br><br>'.$red->red->age.'<br><br><br><br>'.$red->red->sex.'</td>
                    <td style="text-align: center;" rowspan="2"><br><br><br><br><br>
                        <div style=" border-bottom:1px solid #000;margin-bottom:1px;">'.$red->red->Poids.'&nbsp;grams<br><br></div><br><br>
                        '.$red->red->Temperature.'&deg; C
                    </td>
                    <td style="text-align: center;" rowspan="2"><br><br><br><br><br><br><br><br><br><br>'.$red->red->NC.'</td>
                    <td style="text-align: center;" rowspan="2"><br><br><br><br><br><br><br><br><br><br>'.$red->red->AC.'</td>
                    <td style="text-align: center;" rowspan="2"><br><br><br><br><br><br><br><br>'.$red->red->Plaintes.'</td>
                    <td rowspan="2">
                        '.$red->red->pibmg223.' &nbsp;Incapacite de se nourrir <br>
                        '.$red->red->pibmg224.' &nbsp;Convulsion<br>
                        *Frequence respiratoire: '.$red->red->pibmg225.' /Minute <br>
                        '.$red->red->pibmg226.' &nbsp;Respiration rapide <br>
                        '.$red->red->pibmg227.' &nbsp;Tirage sous-costal grave<br>
                        '.$red->red->pibmg228.' &nbsp;Battements des ailles du nez<br>
                        '.$red->red->pibmg229.' &nbsp;Geignements<br>
                        '.$red->red->pibmg230.' &nbsp;Fontanelle bombee<br>
                        '.$red->red->pibmg231.' &nbsp;Ecoulement du pus de l\'oreille<br>
                        '.$red->red->pibmg232.' &nbsp;Rougeur omblicale s\'etendants a la peau<br>
                        '.$red->red->pibmg233.' &nbsp;Temp  37,5oC ou  35,5oC<br>
                        '.$red->red->pibmg234.' &nbsp;Pustule cutanees nombreuse ou severes<br>
                        '.$red->red->pibmg235.' &nbsp;Lethargique ou inconsient<br>
                        '.$red->red->pibmg236.' &nbsp;Movement Inferieurs à la normale
                        <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                        '.$red->red->pibmg237.' &nbsp;Possibilite d\'infection bacterienne
                        grave ou maladie grave<br>
                        '.$red->red->pibmg238.' &nbsp;Infection bacterienne locale<br>
                        '.$red->red->pibmg239.' &nbsp;Infection bacterienne peu probable
                    </td>
                    <td rowspan="2">
                        '.$red->red->diarhe240.'<br> 
                        &nbsp;&nbsp;<u>'.$red->red->diarhe241.'</u> Jours<br>
                        '.$red->red->diarhe242.' &nbsp; Diarhee durant 14 jours ou plus<br>
                        '.$red->red->diarhe243.' &nbsp; Sang dans les selles <br>
                        '.$red->red->diarhe244.' &nbsp; Lethargique ou inconsient <br>
                        '.$red->red->diarhe245.' &nbsp; Agite et irritable <br>
                        '.$red->red->diarhe246.' &nbsp; Les yeux enfonces <br>
                        '.$red->red->diarhe247.' &nbsp; Boit avidement <br>Pli cutane s\'efface <br>
                        '.$red->red->diarhe248.'&nbsp; Très lentement <br>
                        '.$red->red->diarhe249.' &nbsp; Lentement <br><br><br><br><br>
                        <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                        '.$red->red->diarhe250.' &nbsp; Deshydratation Sevère <br>
                        '.$red->red->diarhe251.' &nbsp; Signes Evident de Deshydratation <br>
                        '.$red->red->diarhe252.' &nbsp; Pas de Deshydratation <br>
                        '.$red->red->diarhe253.' &nbsp; Diarhee Persistante Grave <br>
                        '.$red->red->diarhe254.' &nbsp; Diarhee Sanglante
                    </td>
                    <td >
                        &nbsp;<b>RECHERCHE LES DIFFUCULTES A SE NOURRIR</b>                                                    
                        Combien de tetees en 24h:'.$red->red->paip255.' <br>
                        '.$red->red->paip256.' &nbsp; Allaitement au sein moins de 8 fois/ jours <br>
                        '.$red->red->paip257.' &nbsp; Reçoit d\'autres aliments ou liquides <br>
                        '.$red->red->paip258.' &nbsp; Poids faible pour l\'Âge <br>
                        '.$red->red->paip259.' &nbsp; Lesions buccales (Muguet) <br><br><br><br><br><br><br>
                    </td>
                    <td >
                        '.$red->red->paip263.' Menton touche le sein<br>
                        '.$red->red->paip264.' &nbsp; Bouche gradement ouverte<br>
                        '.$red->red->paip265.' &nbsp; Lèvre inferieur everse<br><br>vers l\'exterieur<br>
                        '.$red->red->paip266.' &nbsp; L\'areole plus visible au dessus<br><br>
                        - Prise de sein:<br>
                        '.$red->red->paip267.' Bonne
                        '.$red->red->paip268.' Mauvaise
                        '.$red->red->paip269.' Pas du tout<br><br>
                        - Succion:<br>
                        '.$red->red->paip270.' Efficace 
                        '.$red->red->paip271.' Non-Efficace
                        '.$red->red->paip272.' Pas du tout<br><br><br>
                    </td>
                    <td rowspan="2">
                        '.$red->red->vih273.' &nbsp; PCR de confirmation positive <br>
                        '.$red->red->vih274.' &nbsp; Serologie VIH de la mere et/ou du pere positive <br>
                        '.$red->red->vih275.' &nbsp; PCR ou Serologie du nourrison positive<br>
                        '.$red->red->vih276.' &nbsp; Serologie des parents inconue<br>
                        '.$red->red->vih277.' &nbsp; Serologie VIH de la mere et du<br> père negative pendant la <br>grossesse ou l\'allaitement
                        <br><br><br><br><br><br>
                        <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                        '.$red->red->vih278.' &nbsp; Infection VIH Confirmee <br>
                        '.$red->red->vih279.' &nbsp; Infection VIH Possible<br>
                        '.$red->red->vih280.' &nbsp; Infection VIH Probable <br>
                        '.$red->red->vih281.' &nbsp; Infection VIH peu Probable <br>
                    </td>
                    <td rowspan="2">
                        '.$red->red->bcg282.'&nbsp;BCG<br>
                        * Polio:<br>
                        &nbsp;'.$red->red->po283.'&nbsp;0 &nbsp;'.$red->red->po284.'&nbsp;1 <br>
                        - Pentavalent:<br>
                        &nbsp;'.$red->red->ptv285.'&nbsp;1<br>                            
                        - PCV:<br>
                        &nbsp;'.$red->red->pcv286.'&nbsp;1<br>
                        - Rotavirus:<br>
                        &nbsp;'.$red->red->rtv287.'&nbsp; 1<br><br><br><br><br><br><br><br><br>
                        <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                        '.$red->red->vpaj288.' Vaccination pas à jour
                    </td>
                    <td rowspan="2"><br><br><br><br>&nbsp;'.$red->red->ap289.'</td>
                    <td rowspan="2"><br><br><br><br>&nbsp;'.$red->red->med.'</td>
                    <td rowspan="2">
                        '.$red->red->cm290.' &nbsp; Allaitement<br>
                        '.$red->red->cm291.' &nbsp; Chauffer l\'enfant <br>
                        '.$red->red->cm396.' &nbsp; Espacement des naissances<br>
                        '.$red->red->cm292.' &nbsp; Conseil sur l\'alimentation, position du sein et du traitement à domicile<br> 
                    </td>
                    <td rowspan="2">
                        '.$red->red->qri293.' &nbsp; Ne s\'alimente pas bien<br>
                        '.$red->red->qri294.' &nbsp; De vient plus malade <br>
                        '.$red->red->qri295.' &nbsp; Developpe de la fièvre<br>
                        '.$red->red->qri296.' &nbsp; Respire rapidement<br> 
                        '.$red->red->qri297.' &nbsp; Respire Difficilement<br> 
                        '.$red->red->qri298.' &nbsp; Sang dans les selles<br> 
                    </td>
                    <td rowspan="2"><br><br><br><br>&nbsp;'.$red->red->ref299.'</td>
                    <td rowspan="2">&nbsp;visite de suivi:<br><br> <b><u>&nbsp;'.$red->red->suivi300.'</u></b></td>
                    <td rowspan="2">
                    fait le: <br><br><b><u>&nbsp;'.$red->red->suivi301.'</u></b><br><br><br>
                        '.$red->red->suivi302.' &nbsp; Ameliore<br>
                        '.$red->red->suivi303.' &nbsp; Deteliore <br>
                        '.$red->red->suivi304.' &nbsp; Stationaire<br>
                        '.$red->red->suivi305.' &nbsp; Non documente<br> 
                        '.$red->red->suivi306.' &nbsp; Decede<br> 
                    </td>
                    <td rowspan="2"><br><br><br><b>'.$red->red->fullname.'</b><br><br>'.$red->red->signature.'</td>
                </tr>
                <tr>
                    <td colspan="2">
                        &nbsp;<br>
                        '.$red->red->paip260.' &nbsp; Possibilite d\'infection bacterienne grave ou maladie grave <br>
                        '.$red->red->paip261.' &nbsp; Problème d\'alimentation et du poids faible pour l\'Âge <br>
                        '.$red->red->paip262.' &nbsp; Pas de probleme d\'alimentation et pas de pois faible pour l\'Âge <br>
                    </td>                        
                </tr> ';  
            }
            $output.='</tble>';
            header('Content-Type: application/force-download');
            header('Content-Disposition: attachment; filename=RED_Report_'.date('Y-m-d').'.xls');
            header("Content-Transfer-Encoding: BINARY");
    
            echo $output;
    }