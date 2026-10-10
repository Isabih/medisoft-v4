<?php
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    // include "link.php";
    $output ='';
    if (isset($_POST["export"])) {
        $output.='
        <table border="1" style="border-collapse: collapse;"> 
        <tr bgcolor="#E5E5E5">
            <th rowspan="2">N<sup><u>o</u> </sup> </th>
            <th rowspan="2" style="text-align:center;width:3%;">
                <center>N<sup>o</sup> <br> mensuel <br> Month <br> serial <br> number</center>
            </th>
            <th rowspan="2" style="text-align:center;width:5%;">N<sup>o</sup> JOURNALIER Day serial number </th>
            <th rowspan="2" style="text-align:center;">Date de visite <br><br> date of visit </th>
            <th rowspan="2" style="text-align:center;width:9%;">N<sup>o</sup> dossier <br> du malade <br><br> patient file number </th>
            <th rowspan="2" style="text-align:center;width:19%;">nom et prénom <br> name in full <br><br> En hout:Nom <br> upper space surname <br> En bas:prenom/ <br> lower space given name </th>
            <th style="text-align:center;width:20%;" colspan="3">Addresse </th>
            <th rowspan="2" style="text-align:center;" class="verticalTableHeader">transferé(e) par les <br> ASC refered CHW </th>
            <th rowspan="2" style="text-align:center;width:8%;" class="verticalTableHeader">Provenance/catchement <br> area(Z,HZ,HD) </th>
            <th rowspan="2" style="text-align:center;" class="verticalTableHeader">Nouveau cas (NC) <br> Ancien Cas(AC) </th>
            <th rowspan="2" style="text-align:center;width:16%;" class="verticalTableHeader">Statut <br> d\'enregistrement <br> 1.referé(e) <br> 2.patient habituel <br> 3.contre référe </th>
            <th style="text-align:center;width:20%;" colspan="11">
                <center>Age</center>
            </th>
            <th rowspan="2" style="text-align:center;width:4%;">Sexe<br>Sex<br>(M/F) </th>
            <th rowspan="2" style="text-align:center;width:4%;">Poids <br>Weight<br>(KG) </th>
            <th rowspan="2" style="text-align:center;width:4%;">Taille<br>(height)<br> cm </th>
            <th rowspan="2" style="text-align:center;width:23%;">Plaintes/smptomes et signes <br> cliniques <br><br> presentation/clinical signs And <br> symptoms </th>
            <th rowspan="2" style="text-align:center;">Dépistage br TB<br> TB Screening<br> Y = Presumptive TB<br> N = not presumptive </th>
            <th rowspan="2" style="text-align:center;">Dépistage VIH / <br> HIV Screening <br> p=positif<br> N=Négatif<br> PF=pas fait</th>
            <th rowspan="2" style="text-align:center;">Dépistage<br> IST/ <br> IST SCREENING <br> (PRESISE IST)<br> P=POSITIF<br> N=Negatif<br> PF=pas fait<br> PA=pas applicable </th>
            <th rowspan="2" style="text-align:center;">Dépistage Nutrition <br> nutrition screening<br> p=positif<br> N=Négatif<br> PF=pas fait<br> PA=Applicable</th>
            <th rowspan="2" style="text-align:center;">Depistage NCDs/ <br> Screening NCDs<br> p=positif<br>(préciser NCD)<br> N=Négatif<br> PF=pas fait<br> PA=Applicable</th>
            <th rowspan="2" style="width:6%;text-align:center;">History of fever within 48hours <br>O= Oui <br> N= Non </th>
            <th rowspan="2" style="width:3%;text-align:center;font-size:1%;">T<sup>O</sup> <br><br> Temperature </th>
            <th rowspan="2" style="text-align:center;width:12%;">Examen complémentaires/laboratoire </th>
            <th rowspan="2" style="text-align:center;">Resultat d\'Examens/ <br> Examination results </th>
            <th rowspan="2" style="text-align:center;">Resultat Ex <br> Parasitologique <br> (thR ou GE) <br> 1.Enceinte <br> 2.Non Enceinte <br> 3.Non applicable </th>
            <th rowspan="2" style="text-align:center;">Etat Gravidique <br> pregnancy status <br> 1.Enceinte <br> 2.Non Enceinte <br> 3.Non applicable </th>
            <th rowspan="2" style="width:18%;text-align:center;">Principale / Main </th>
            <th rowspan="2" style="width:6%;text-align:center;">ICD-10 (CODE) </th>
            <th rowspan="2" style="width:18%;text-align:center;">Secondaires /secondary </th>
            <th rowspan="2" style="width:6%;text-align:center;">ICD-10 </th>
            <th rowspan="2" style="text-align:center;width:42%;">Traitment/Measure prises <br> Traitment /Action taken </th>
            <th rowspan="2" style="width:5%;text-align:center;" class="verticalTableHeader">Résultats <br> outcome <br> [A,H,R,C,D] </th>
            <th rowspan="2" style="width:8%;text-align:center;" class="verticalTableHeader">Type d\'Assurence <br> maladies (Preciser) <br> Type of health <br> insurance SI/IF <br> Mutuelle Numero en <br> bas /Number below </th>
        </tr>
        <tr bgcolor="#E5E5E5">
            <th style="text-align:center;width:25%;">Chef de Famille (Nom et prénom) <br> Family head (full names) </th>
            <th style="text-align:center;width: 14%;">En hout :district <br> upper row:distrct <br><br> En bas :secteur <br> Lower low :sector </th>
            <th style="text-align:center;width: 14%;">En hout:cellule <br> upper row:cell <br><br> En bas :umudugudu <br> lower low:village </th>
            <th style="text-align:center;width:3%;" class="verticalTableHeader">0-11 mois </th>
            <th style="text-align:center;width:3%;" class="verticalTableHeader">1-4 ans </th>
            <th style="text-align:center;width:3%;" class="verticalTableHeader">5-9 ans </th>
            <th style="text-align:center;width:3%;" class="verticalTableHeader">10-14 ans </th>
            <th style="text-align:center;width:3%;" class="verticalTableHeader">15-19 ans </th>
            <th style="text-align:center;width:3%;" class="verticalTableHeader">20-24 ans </th>
            <th style="text-align:center;width:3%;" class="verticalTableHeader">25-29 ans </th>
            <th style="text-align:center;width:3%;" class="verticalTableHeader">30-34 ans </th>
            <th style="text-align:center;width:3%;" class="verticalTableHeader">35-49 ans </th>
            <th style="text-align:center;width:3%;" class="verticalTableHeader">50-70 ans </th>
            <th style="text-align:center;width:3%;" class="verticalTableHeader">70+..ans </th>
        </tr>
        ';
        $clt = json_decode(file_get_contents('../cache/opd.json'));
        $i=0;
        foreach($clt as $client){
        $output .='
            <tr bgcolor="#FFF">
                <td style="text-align:center;"><br><br><br><br><br>'.$client->mensuel.'</td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->jour.'</td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->date.'</td>
                <td style="text-align:center;"><br><br><br><br>'.$client->i.'<br><hr>'.$client->code.'</div></td>
                <td style="text-align:center;width:12%;"><br><br><br><br><br>'.$client->bene.'</td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->chef.'</td>
                <td style="text-align:center;">
                <br><br><br>'.$client->district.'&nbsp;<hr>'.$client->sector.'
                </td>
                <td style="text-align:center;"><br><br><br><br>'.$client->cellule.'&nbsp;<hr>'.$client->village.'</td>
                <td style="text-align:center;"><br><br><br><br><br>&nbsp;&nbsp;'.$client->chw.'</td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->hd.'</td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->nc_ac.'</td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->Statut.'</td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->mois11.'</td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->years1_4.'</td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->years5_9.'</td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->years10_14.'</td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->years15_19.'</td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->years20_24.'</td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->years25_29.'</td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->years30_34.'</td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->years35_49.'</td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->years50_70.'</td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->years70.'</td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->sex.'</td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->kg.'</td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->taille.'</td>
                <td style="text-align:center;width:12%;" height="105"><br><br>'.$client->plaintes.'</td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->tb.'<br><br></td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->vih.'<br><br></td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->dep.'<br><br></td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->dep_nutr.'<br><br></td>                            
                <td style="text-align:center;"><br><br><br><br><br>'.$client->ncd.'<br><br></td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->hours.'<br><br></td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->Temperature.'<br><br></td>
                <td style="text-align:left;"><br><br>'.$client->exam.'</td>
                <td style="text-align:center;"><br><br>'.$client->resultt.'</td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->etat.'<br><br></td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->etat.'<br><br></td>
                <td style="text-align:left;" height="103">'.$client->diag.'</td>
                <td style="text-align:center;">&nbsp;</td>
                <td style="text-align:left;"><br>'.$client->diag2.'</td>
                <td style="text-align:center;">&nbsp;</td>
                <td style="text-align:left;" height="103"><br><br>'.$client->traitmnt.'</td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->res.'<br><br></td>
                <td style="text-align:center;"><br><br><br><br><br>'.$client->insur.'<br><hr>'.$client->insur_code.'<br><br></td>

            </tr>';
        }
        
        $output.='</tble>';
        header('Content-Type: application/force-download');
        header('Content-Disposition: attachment; filename=OPD_Report_'.date('Y-m-d').'.xls');
        header("Content-Transfer-Encoding: BINARY");

        echo $output;
    }