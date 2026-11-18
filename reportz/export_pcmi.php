<?php
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    // include "link.php";
    $output ='';
    if (isset($_POST["export"])) {
        $clt = json_decode(file_get_contents('../cache/pcmi.json'));
        $output.='
        <table border="1" class="table" id="myTable" data-filter-control="true" data-show-search-clear-button="true" >
            <tr bgcolor="#E5E5E5" style="width: 14%;">
                <td  scope="col" rowspan="4" >date <br><br><br><br> No d\'ordre</td >
                <td  scope="col" rowspan="1">Non Enfant</td >
                <td  scope="col" rowspan="1">Age en mois</td >
                <td  scope="col" rowspan="1">Poids</td >
                <td  scope="col" rowspan="4">NC </td >
                <td  scope="col" rowspan="4">AC</td >
                <td  scope="col" rowspan="4">Plaintes actuelles</td >
                <td  scope="col" rowspan="2" colspan="12">EVALUATION (Cochez le signe présent, écriver si nécessaire) et CLASSIFICATIO</td >
                <td  scope="col" rowspan="4">Evaluer l\'alimentation <br> (enfant moins de 2 ans ou si malnutrition)</td >
                <td  scope="col" rowspan="4">Autres problemes</td >
                <td  scope="col" rowspan="4">Traitement reçu <br> Médicaments reçus/dose <br> (Qté, #fois/jr et # de jrs) </td >
                <td  scope="col" rowspan="4">Conseils à la mère <br> ou au tuteur</td >
                <td  scope="col" rowspan="4">Quand revenir <br> immédiatement</td >
                <td  scope="col" rowspan="4">Référé à</td >
                <td  scope="col" rowspan="4">SUIVI</td >
                <td  scope="col" rowspan="4">Nom, Prenom et Signature <br> du Prestataire</td >
            </tr>
            <tr bgcolor="#E5E5E5">
                <td  scope="col" rowspan="">Non Parents</td >
                <td  scope="col" rowspan="">&nbsp;</td >
                <td  scope="col" rowspan="">Taille</td >

            </tr>
            <tr bgcolor="#E5E5E5">
                <td  scope="col" rowspan="2">Addresse (Secteur/village)</td >
                <td  scope="col" rowspan="2">Sexe</td >
                <td  scope="col" rowspan="2">To</td >
                <td  scope="col" rowspan="2">Signes Generaux de danger</td >
                <td  scope="col" rowspan="2">Taux et/ou Difficultés Respiratoirres</td >
                <td  scope="col" rowspan="2">Diarrhée</td >
                <td  scope="col" rowspan="" colspan="2" colspan="2" style="width:20%;">Fievre</td >
                <td  scope="col" rowspan="2">Problemes d\'oreille</td >
                <td  scope="col" rowspan="2">Anemie</td >
                <td  scope="col" rowspan="2">Etat Nutritionnel</td >
                <td  scope="col" rowspan="2">Infection à VIH</td >
                <td  scope="col" rowspan="2">Risque de TB</td >
                <td  scope="col" rowspan="2">Etat vaccinal </td >
                <td  scope="col" rowspan="2">Vitamine A et Déparasitage</td >
            </tr>
            <tr bgcolor="#E5E5E5">
                <td  scope="col" colspan="2" >
                    <table border="1" class=" mt-1 ml-1" style="float:left;margin-left:1%;">
                        <tr>
                            <th style="width:2%;"> <b>&nbsp;&#10004;</b></th>  
                        </tr> 
                    </table>
                    <label for="Signes3" style="float:left;margin-left:1%;"> Oui</label> 
                    <label for="Signes3" style="float:left;margin-left:1%;" > Jours</label> 
                    <table border="1" class=" mt-1 ml-1" style="float:left;margin-left:1%;">
                        <tr>
                            <th style="width:2%;"> <b>&nbsp;&#10004;</b></th>  
                        </tr> 
                    </table>
                    <label for="Signes3" style="float:left;margin-left:1%;"> No</label> 
                </td >
            </tr> '; 
        foreach($clt as $pcmi){
            $output.='

            <tr>
                <td style="text-align: center;"><br><br><br><br><br><br><div style="border-bottom:% solid #000;margin-bottom:%;text-align:center;">'.$pcmi->date.'</div><br>'.$pcmi->no.'</td>
                <td style="text-align: center;"><br><br><br><br><br><br><br><br>'.$pcmi->bene.'<br><br><br><br>'.$pcmi->chef.'<br></td>
                <td style="text-align: center;"><br><br><br><br><br><br><br><br>'.$pcmi->age.'<br><br><br><br>'.$pcmi->sex.'</td>
                <td style="text-align: center;"><br><br><br><br><br>
                    <div style=" border-bottom:% solid #000;margin-bottom:%;">'.$pcmi->poids.'&nbsp;Kg<br><br></div>
                    <div style=" border-bottom:% solid #000;">'.$pcmi->Taille.'&nbsp;cm<br><br></div><br><br>
                    '.$pcmi->Temperature.'&deg; C
                </td>
                <td style="text-align: center;"><br><br><br><br><br><br><br><br><br><br>'.$pcmi->NC_pdf.'</td>
                <td style="text-align: center;"><br><br><br><br><br><br><br><br><br><br>'.$pcmi->AC_pdf.'</td>
                <td style="text-align: center;"><br><br><br><br><br><br><br><br>'.$pcmi->Plaintes.'</td>
                <td>&nbsp;
                    '.$pcmi->sg1.' &nbsp;Incapable de boir<br>  ou de prendre le sein <br>
                    '.$pcmi->sg2.' &nbsp;Vomit tout <br>
                    '.$pcmi->sg3.' &nbsp;Antécédents de convulsions au<br> cours de la maladie actuelle <br>
                    '.$pcmi->sg4.' &nbsp;Léthargique/ inconcient <br>
                    '.$pcmi->sg5.' &nbsp;Convulsions actuelles <br><br><br><br><br><br>
                    <div style=" border-bottom:% solid #000;">&nbsp;</div><br>
                    Signes de danger présent <br>
                    &nbsp;&nbsp;&nbsp;&nbsp;'.$pcmi->sg6.'                          
                </td>
                <td><br>
                    '.$pcmi->taux7.'<br>
                    &nbsp;&nbsp;<u><b>'.$pcmi->taux8.'</b></u> Jours<br>
                    Respiration: 
                    <u><b>'.$pcmi->taux9.'</b></u> /minute<br>
                    '.$pcmi->taux10.' &nbsp; Respiration rapide <br>
                    '.$pcmi->taux11.' &nbsp; Tirage sous-costal <br>
                    '.$pcmi->taux12.' &nbsp; Stridor <br><br><br><br><br><br><br>
                    <div style=" border-bottom:% solid #000;">&nbsp;</div><br>
                    '.$pcmi->taux13.' &nbsp; Pneumonie Grave<br> ou Maladie très grave <br>
                    '.$pcmi->taux14.' &nbsp; Pneumonie <br>
                    '.$pcmi->taux15.' &nbsp; Pas de pneumonie: Toux ou
                </td>
                <td>&nbsp;                        
                    '.$pcmi->diarhe16.'<br>
                    &nbsp;&nbsp;<u><b>'.$pcmi->diarhe216.'</b></u> Jours<br>
                    '.$pcmi->diarhe17.' &nbsp; Diarrhée durant 14 jours <br>
                    '.$pcmi->diarhe18.' &nbsp; Sang dans les selles <br>
                    '.$pcmi->diarhe19.' &nbsp; Léthargique/ inconscient<br>
                    '.$pcmi->diarhe20.' &nbsp; Agité/ Irritable <br>
                    '.$pcmi->diarhe21.' &nbsp; Yeux enfoncés <br>
                    '.$pcmi->diarhe22.' &nbsp; Boit avidement<br>
                    '.$pcmi->diarhe23.' &nbsp; Incapable de boire ou boit difficilement<br>
                    '.$pcmi->diarhe24.' &nbsp; Pli cutanee s\'efface lentement<br>
                    '.$pcmi->diarhe25.' &nbsp; Pli cutanee s\'efface tres lentement<br><br>
                    <div style=" border-bottom:% solid #000;">&nbsp;</div><br>
                    '.$pcmi->diarhe26.' &nbsp; Déshydratation sévère <br>
                    '.$pcmi->diarhe27.' &nbsp; Signe evidents de Déshydratation <br>
                    '.$pcmi->diarhe28.' &nbsp; Pas de déshydratation <br>
                    '.$pcmi->diarhe29.' &nbsp; Diarrhée persistante sévère <br>
                    '.$pcmi->diarhe30.' &nbsp; Diarrhée persistante <br>
                    '.$pcmi->diarhe31.' &nbsp; Diarrhée sanglante <br>
                </td>
                <td>&nbsp;                        
                    '.$pcmi->fievre32.'<br>
                    &nbsp;&nbsp;<u><b>'.$pcmi->fievre33.'</b></u> Jours<br>
                    '.$pcmi->fievre34.' &nbsp; Fièvre depuis 7 jours <br> et présente tous les jours<br>
                    '.$pcmi->fievre35.' &nbsp; Diarrhée modérée <br>
                    '.$pcmi->fievre36.' &nbsp; Vomissements mineurs <br>
                    '.$pcmi->fievre37.' &nbsp; Raideur de la nuque <br>
                    - Résultats de GE et/ou TDR<br>
                    '.$pcmi->fievre38.'<br><br>
                    <div style=" border-bottom:% solid #000;">&nbsp;</div><br>
                    '.$pcmi->fievre39.' &nbsp; Paludisme Grave <br>
                    '.$pcmi->fievre40.' &nbsp; Maladie fébrile très Grave <br>
                    '.$pcmi->fievre41.' &nbsp; Paludisme simple avec <br> Troubles digestifs mineurs <br>
                    '.$pcmi->fievre42.' &nbsp; Paludisme simple <br>
                    '.$pcmi->fievre43.' &nbsp; Paludisme peu probable <br><br>
                </td>
                <td>&nbsp;
                    '.$pcmi->fievre44.' &nbsp; Antécédents de rougeole au cours des 3 derniers mois <br>
                    '.$pcmi->fievre45.' &nbsp; Eruption géneralisée et un des signes suivats: <br>
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;'.$pcmi->fievre46.' &nbsp; toux<br>
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;'.$pcmi->fievre47.' &nbsp; yeux rouges <br>
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;'.$pcmi->fievre48.' &nbsp; écoulement nasal <br>
                    -><i><b>Rougeole?                        
                    '.$pcmi->fievre49.' </b></i><br>
                    <!--<div style=" border-bottom:% solid #000;">&nbsp;</div>-->
                    '.$pcmi->fievre50.' &nbsp; Ulcerations dans la bouche<br>
                    &nbsp;&nbsp;&nbsp;&nbsp;-Si ulcérations:<br>
                    '.$pcmi->fievre51.'  profondes et/ou étendues? <br>
                    '.$pcmi->fievre52.' &nbsp; Opacités de la cornée<br>
                    '.$pcmi->fievre53.' &nbsp; Pus aux yeux<br><br>
                    <div style=" border-bottom:% solid #000;">&nbsp;</div><br>
                    '.$pcmi->fievre54.' &nbsp; Rougeole grave et compliquée<br>
                    '.$pcmi->fievre55.' &nbsp; Rougeole avec complications <br> aux yeux et/ou à la Bouche<br>
                    '.$pcmi->fievre56.' &nbsp; Rougeole<br>
                </td>
                <td>&nbsp;                        
                    '.$pcmi->po57.'<br>
                    '.$pcmi->po58.' &nbsp; Douleur d\'oreille<br>
                    '.$pcmi->po59.' &nbsp; Ecoulement d\'oreille depuis <u><b>'.$pcmi->po60.'</b></u>&nbsp;jours<br>
                    '.$pcmi->po61.' &nbsp; Douleur à la pression du tragus <br>
                    '.$pcmi->po62.' &nbsp; Gonflement douloureux derrière l\'oreille <br><br><br><br><br><br><br><br>
                    <div style=" border-bottom:% solid #000;">&nbsp;</div><br>
                    '.$pcmi->po63.' &nbsp; Mastoïdïte <br>
                    '.$pcmi->po64.' &nbsp; Infection Aigue de l\'oreille <br>
                    '.$pcmi->po65.' &nbsp; Infection chronique de l\'oreille <br>
                    '.$pcmi->po66.' &nbsp; Pas d\'infection d\'oreille <br>
                </td>
                <td>&nbsp;
                    Pâleur palmaire<br>
                    '.$pcmi->anemie67.' &nbsp; Sévère<br>
                    '.$pcmi->anemie68.' &nbsp; Légère <br>
                    '.$pcmi->anemie69.' &nbsp; Absente<br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;(Pas de pâleur) <br>
                    <br><br><br><br><br><br><br>
                    <div style=" border-bottom:% solid #000;">&nbsp;</div><br>
                    '.$pcmi->anemie70.' &nbsp; Anémie sévère<br> 
                    '.$pcmi->anemie71.' &nbsp; Anémie Légère<br> 
                    '.$pcmi->anemie72.' &nbsp; Pas d\'anémie<br> 
                </td>
                <td>
                    Œdème des deux pieds? <br>
                    '.$pcmi->en73.'
                    <br>
                    Signe de gravite? <br>
                    '.$pcmi->en74.'
                    <br>
                    MUAC (en mm) <u><b>'.$pcmi->en75.'</b></u><br><br>   
                    <table border="1">
                        <tr>
                            <td style="width: 40%;text-align: left;">SD</td>
                            <td style="width: 20%;text-align: center;">P/T</td>
                            <td style="width: 20%;text-align: center;">T/A</td>
                            <td style="width: 20%;text-align: center;">P/A</td>
                        </tr>
                        <tr>
                            <td style="text-align: left;">&nbsp;< -3</td>
                            <td style="text-align: center;">'.$pcmi->en76.' &nbsp;</td>
                            <td style="text-align: center;">'.$pcmi->en77.' &nbsp;</td>
                            <td style="text-align: center;">'.$pcmi->en78.' &nbsp;</td>
                        </tr>
                        <tr>
                            <td style="text-align: left;">&nbsp;Entre -2 et -3</td>
                            <td style="text-align: center;">'.$pcmi->en79.' &nbsp;</td>
                            <td style="text-align: center;">'.$pcmi->en80.' &nbsp;</td>
                            <td style="text-align: center;">'.$pcmi->en81.' &nbsp;</td>
                        </tr>
                        <tr>
                            <td style="text-align: left;">&nbsp;> -2</td>
                            <td style="text-align: center;">'.$pcmi->en82.' &nbsp;</td>
                            <td style="text-align: center;">'.$pcmi->en83.' &nbsp;</td>
                            <td style="text-align: center;"> &nbsp;</td>
                        </tr>
                    </table><br><br><br>
                    <div style=" border-bottom:% solid #000;">&nbsp;</div><br><br><br>
                    '.$pcmi->en85.' &nbsp;  Malnutrition Aigue sévère avec complication<br>
                    '.$pcmi->en86.' &nbsp;  Malnutrition Aigue modérée avec complication<br>
                    '.$pcmi->en87.' &nbsp;  Malnutrition Aigue sévère sans complication<br>
                    '.$pcmi->en88.' &nbsp;  Malnutrition Aigue modérée sans complication<br>
                    '.$pcmi->en89.' &nbsp;  Malnutrition chronique sévère<br>
                    '.$pcmi->en90.' &nbsp;  Malnutrition chronique modérée<br>
                    '.$pcmi->en91.' &nbsp;  Pas de Malnutrition
                </td><br><br>
                <td >
                    &nbsp;- Sérologie de l\'enfant:
                    &nbsp;'.$pcmi->infection92.'&nbsp;(+), &nbsp;'.$pcmi->infection93.'&nbsp;(-),  &nbsp$pcmi->;'.$pcmi->infection94.'&nbsp;Non disponible <br>
                    Si positif, enfant ≥ 18 mois?
                    &nbsp;'.$pcmi->infection95.'<br>
                    Enfant sevré depuis au moins 6 sem.?
                    &nbsp;'.$pcmi->infection96.'<br>
                    - PCR à 6 semaines:
                    &nbsp;'.$pcmi->infection97.'&nbsp;(+),&nbsp;'.$pcmi->infection98.'&nbsp;(-),&nbsp;'.$pcmi->infection99.'&nbsp; Non disponible <br>
                    - PCR de confirmation:
                    &nbsp;'.$pcmi->infection100.'&nbsp;(+),&nbsp;'.$pcmi->infection101.'&nbsp;(-),'.$pcmi->infection102.' Non disponible <br>
                    - Sérologie de la mère: 
                    &nbsp;'.$pcmi->infection103.'&nbsp;(+),&nbsp;'.$pcmi->infection104.'&nbsp;(-), '.$pcmi->infection105.' Non disponible <br>
                    - Sérologie du père:
                    &nbsp;'.$pcmi->infection106.'&nbsp;(+),&nbsp;'.$pcmi->infection107.'&nbsp;(-),&nbsp;'.$pcmi->infection108.'&nbsp; Non disponible
                    <div style=" border-bottom:% solid #000;">&nbsp;</div>
                    <b>Rechercher les signes du VIH symptomatique</b><br>
                    '.$pcmi->infection109.'&nbsp;Pneumonie actuelle<br>
                    '.$pcmi->infection110.'&nbsp;Diarrhée persistante actuelle ou dans les 3 deniers<br>
                    '.$pcmi->infection111.'&nbsp;Ecoulement d\'oreille actuel ou dans le passé<br>
                    '.$pcmi->infection112.'&nbsp;Malnutrition<br>
                    '.$pcmi->infection113.'&nbsp;Tuberculose<br>
                    '.$pcmi->infection114.'&nbsp;Ganglions sur deux aires ou plus<br>
                    '.$pcmi->infection115.'&nbsp;Muguet bucal<br>
                    '.$pcmi->infection116.'&nbsp;Gonflement des parotides
                    <div style=" border-bottom:% solid #000;">&nbsp;</div><br>
                    '.$pcmi->infection117.'&nbsp;Infection VIH confirmée<br>
                    '.$pcmi->infection118.'&nbsp;Infection VIH Possible et/ou exposition au VIH<br>
                    '.$pcmi->infection217.'&nbsp;Infection VIH Probable<br>
                    '.$pcmi->infection119.'&nbsp;Pas d\'infection à VIH
                </td>
                <td>
                    &nbsp;'.$pcmi->infection120.'&nbsp;Contact avec TPB+<br>
                    &nbsp;'.$pcmi->infection121.'&nbsp;Toux depuis 14 jours ou plus<br>
                    &nbsp;'.$pcmi->infection122.'&nbsp;Fièvre depuis 14 jours ou plus<br>
                    &nbsp;'.$pcmi->infection123.'&nbsp;Perte de poids ou de gain ponderale<br>
                    <b>->Risque de TB:&nbsp;'.$pcmi->infection124.'</b>
                    <div style=" border-bottom:% solid #000;">&nbsp;</div>
                    &nbsp;'.$pcmi->infection125.'&nbsp;Toux depuis 14 jours ou plus malgré traitement<br>
                    Amoxicilline pdt 5 jrs<br>
                    '.$pcmi->infection126.'&nbsp;Fièvre depuis 14 jours ou plus malgré le traitement<br>
                    Amoxy pdt 5 jrs, GE(-) et absence d\'autres causes<br>
                    <div style=" border-bottom:% solid #000;">&nbsp;</div>
                    - Microscopie, Culture ou Genexpert:
                    &nbsp;'.$pcmi->infection127.'<br>
                    - RX Thorax Suggestive:
                    &nbsp;'.$pcmi->infection128.'&nbsp;(+),&nbsp;'.$pcmi->infection129.'&nbsp;(-),&nbsp;'.$pcmi->infection130.'&nbsp;Non dispo <br>
                    - IDR &nbsp;'.$pcmi->infection131.'&nbsp;(+),&nbsp;'.$pcmi->infection132.'&nbsp;(-),&nbsp;'.$pcmi->infection133.'&nbsp;Non disponible <br>
                    - Sérologie VIH &nbsp;'.$pcmi->infection135.'&nbsp;(+),&nbsp;'.$pcmi->infection136.'&nbsp;(-),&nbsp;'.$pcmi->infection134.'&nbsp;Non disponible 
                    <div style=" border-bottom:% solid #000;">&nbsp;</div><br>
                    &nbsp;'.$pcmi->infection137.'&nbsp;TB Pulmonaire Bactériologiquement confirmé<br>
                    &nbsp;'.$pcmi->infection138.'&nbsp;TB Pulmonaire Cliniquement Diagnostiqué<br>
                    &nbsp;'.$pcmi->infection139.'&nbsp;Exposition à la TB<br>
                    &nbsp;'.$pcmi->infection140.'&nbsp;TB Possible<br>
                    &nbsp;'.$pcmi->infection141.'&nbsp;TB peu Probable
                </td>
                <td>
                    &nbsp;'.$pcmi->infection142.'&nbsp;BCG<br>
                    - Polio:<br>
                    &nbsp;'.$pcmi->infection143.'&nbsp;0 &nbsp;'.$pcmi->infection144.'&nbsp;1 &nbsp;'.$pcmi->infection145.'&nbsp;2 &nbsp;'.$pcmi->infection146.'&nbsp;3 <br>
                    - Pentavalent:<br>
                    &nbsp;'.$pcmi->infection147.'&nbsp;1 &nbsp;'.$pcmi->infection148.'&nbsp;2 &nbsp;'.$pcmi->infection149.'&nbsp;3<br>
                    - Rotavirus:<br>
                    &nbsp;'.$pcmi->infection150.'&nbsp; 1 &nbsp;'.$pcmi->infection151.'&nbsp;2<br>
                    - PCV:<br>
                    &nbsp;'.$pcmi->infection152.'&nbsp; 1 &nbsp;'.$pcmi->infection153.'&nbsp;2 &nbsp;'.$pcmi->infection154.'&nbsp; 3<br>
                    - Anti Rougeole et Rubéole:<br>
                    &nbsp;'.$pcmi->infection155.'&nbsp;9 mois &nbsp;'.$pcmi->infection156.'&nbsp;15 mois<br><br><br><br><br>
                    <div style=" border-bottom:% solid #000;">&nbsp;</div>
                    &nbsp;'.$pcmi->infection157.'&nbsp;Vaccins à administrer ce jour:<br>&nbsp;<u><b>'.$pcmi->infection158.'</b></u>&nbsp;
                </td>
                <td>
                    -Vit A reçu au cours <br> des 6 derniers mois<br>
                    &nbsp;'.$pcmi->infection159.'&nbsp;Oui &nbsp;'.$pcmi->infection160.'&nbsp;No &nbsp;'.$pcmi->infection161.'&nbsp;N/A<br><br>
                    - Mebendazole/ Albendazole<br> reçu au cours<br>des 6 derniers mois<br>
                    &nbsp;'.$pcmi->infection162.'&nbsp;Oui &nbsp;'.$pcmi->infection163.'&nbsp;No &nbsp;'.$pcmi->infection164.'&nbsp;N/A<br><br><br><br><br><br><br><br>
                    <div style=" border-bottom:% solid #000;">&nbsp;</div>
                    &nbsp;'.$pcmi->infection165.'&nbsp;Vitamine A à administrer ce jour:<br>&nbsp;<u><b>'.$pcmi->infection166.'</u></b>&nbsp;<br>
                    &nbsp;'.$pcmi->infection167.'&nbsp;Déparasitage à administrer <br>ce jour:&nbsp;<u><b>'.$pcmi->infection168.'</u></b>&nbsp;<br>
                </td>
                <td>
                    -Allaitement au sein:
                    &nbsp;'.$pcmi->infection169.'<br>
                    Si oui, la nuit?
                    &nbsp;'.$pcmi->infection170.'<br>
                    Nbre de fois en 24h:<u><b>&nbsp;'.$pcmi->infection171.'</b></u><br>
                    - Autres aliments et liquides:<br>
                    &nbsp;'.$pcmi->infection172.'<br> -Si oui lesquels?
                    <u><b>&nbsp;'.$pcmi->infection173.'</b></u><br>
                    Nbre de fois en 24h:<u><b>&nbsp;'.$pcmi->infection174.'</b></u><br>
                    - Si malnutrition, quantité<br> par repas<u><b>&nbsp;'.$pcmi->infection175.'</b></u><br>
                    - Qui fait manger l\'enfant?<u><b>&nbsp;'.$pcmi->infection176.'</b></u><br>
                    -Comment?
                    <u><b>&nbsp;'.$pcmi->infection177.'</b></u><br><br><br><br><br>
                    <div style=" border-bottom:% solid #000;">&nbsp;</div>
                    '.$pcmi->infection178.'&nbsp;Problème d\'alimentation<br>
                    '.$pcmi->infection179.'&nbsp;Pas de Problème d\'alimentation
                </td>
                <td>
                    '.$pcmi->infection180.'&nbsp;Eruption cutanée<br> non spécifique<br>
                    '.$pcmi->infection395.'&nbsp;Infection cutanée Gale<br>
                    '.$pcmi->infection181.'&nbsp;Infections cutanées Mycoses<br> Superficielles<br>
                    '.$pcmi->infection182.'&nbsp;Infections cutanées autres<br>
                    '.$pcmi->infection183.'&nbsp;Parassitoses intestinales<br> Méningite presumee<br>
                    '.$pcmi->infection184.'&nbsp;Infections des dents et des<br> gencives<br>
                    '.$pcmi->infection185.'&nbsp;Infections des voies urinaires<br>
                    '.$pcmi->infection186.'&nbsp;Intoxications alimentaires<br>
                    '.$pcmi->infection187.'&nbsp;Fractures<br>
                    '.$pcmi->infection188.'&nbsp;Traumatismes physiques,<br>autres que les Fractures<br>
                    '.$pcmi->infection189.'&nbsp;Autre problemes & préciser<br>
                    '.$pcmi->infections189.'
                </td>
                <td><br><br><br><br>'.$pcmi->med.'</td>
                <td>
                    '.$pcmi->infection190.'&nbsp;Allaitement<br>
                    '.$pcmi->infection191.'&nbsp;Chauffer l\'enfant<br>
                    '.$pcmi->infection192.'&nbsp;Espacement des naissances<br>
                    '.$pcmi->infection193.'&nbsp;Alimentation<br>
                    '.$pcmi->infection194.'&nbsp;Position au sein<br> 
                    '.$pcmi->infection397.'&nbsp;Traitement à domicile<br>
                    '.$pcmi->infection398.'&nbsp;Quand revenir:<br><b><u>
                    '.$pcmi->infections398.'</b></u>
                </td>
                <td>
                    '.$pcmi->infection195.'&nbsp;Est incapable de<br>
                    '.$pcmi->infection196.'&nbsp;Devient plus malade<br>
                    '.$pcmi->infection197.'&nbsp;Dèveloppe de la<br>
                    '.$pcmi->infection198.'&nbsp;Respiration rapid<br>
                    '.$pcmi->infection199.'&nbsp;Respiration difficile<br>
                    '.$pcmi->infection200.'&nbsp;Sang dans les selles<br>
                    '.$pcmi->infection201.'&nbsp;Boit difficilement
                </td>
                <td></td>
                <td> 
                    Fait le:<u><b>&nbsp;'.$pcmi->infection203.'</b></u><br>
                    <b>-Résultat:<br>&nbsp;</b>
                    '.$pcmi->infection204.'&nbsp;Amélioré<br>
                    '.$pcmi->infection205.'&nbsp;Détérioré<br>
                    '.$pcmi->infection206.'&nbsp;Stationnaire<br>
                    '.$pcmi->infection207.'&nbsp;Non documenté<br>
                    '.$pcmi->infection208.'&nbsp;Décédé<br>
                    <b>-Conduite à tenir:</b><br>
                    <u><b>&nbsp;'.$pcmi->infection209.'&nbsp;</b></u>
                </td>
                <td style="text-align: center;font-size:%;"><br><br><br><b>'.$pcmi->fullname.'</b><br><br>'.$pcmi->signature.'</td>

            </tr>';
        }
        
        $output.='</tble>';
        header('Content-Type: application/force-download');
        header('Content-Disposition: attachment; filename=PCMI_Report_'.date('Y-m-d').'.xls');
        header("Content-Transfer-Encoding: BINARY");

        echo $output;
    }