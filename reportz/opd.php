<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="report.css">
    <title>.::OPD::.</title>
</head>

<body>
    <?php
    ini_set('memory_limit', '500M');
    ini_set('max_execution_time', 0);
    ?>
    <!-- Table Data -->
    <center>
        <h3>Registre des Consultations Externes(Register for out Patient Department)</h3>
    </center>
    <div style="background-color:whitesmoke; width:max-content;">
        <hr>
        <form action="export_opd.php" method="post">
            <input type="text" class="search-btn" id="myInput" onkeyup='tableSearch()' placeholder="search client by code">
            <button class="button" type="submit" name="export"><span>Export OPD</span></button>
        </form>
        <table border="1" class="table" id="myTable" data-filter-control="true" data-show-search-clear-button="true">
            <tr bgcolor="#E5E5E5">
                <th rowspan="2">N<sup><u>o</u> </sup> </th>
                <th rowspan="2" style="text-align:center;width:35px;">
                    <center>N<sup>o</sup> <br> mensuel <br> Month <br> serial <br> number</center>
                </th>
                <th rowspan="2" style="text-align:center;width:50px;">N<sup>o</sup> JOURNALIER Day serial number </th>
                <th rowspan="2" style="text-align:center;">Date de visite <br><br> date of visit </th>
                <th rowspan="2" style="text-align:center;width:95px;">N<sup>o</sup> dossier <br> du malade <br><br> patient file number </th>
                <th rowspan="2" style="text-align:center;width:198px;">nom et prénom <br> name in full <br><br> En hout:Nom <br> upper space surname <br> En bas:prenom/ <br> lower space given name </th>
                <th style="text-align:center;width:200px;" colspan="3">Addresse </th>
                <th rowspan="2" style="text-align:center;" class="verticalTableHeader">transferé(e) par les <br> ASC refered CHW </th>
                <th rowspan="2" style="text-align:center;width:83px;" class="verticalTableHeader">Provenance/catchement <br> area(Z,HZ,HD) </th>
                <th rowspan="2" style="text-align:center;" class="verticalTableHeader">Nouveau cas (NC) <br> Ancien Cas(AC) </th>
                <th rowspan="2" style="text-align:center;width:160px;" class="verticalTableHeader">Statut <br> d'enregistrement <br> 1.referé(e) <br> 2.patient habituel <br> 3.contre référe </th>
                <th style="text-align:center;width:200px;" colspan="11">
                    <center>Age</center>
                </th>
                <th rowspan="2" style="text-align:center;width:45px;">Sexe<br>Sex<br>(M/F) </th>
                <th rowspan="2" style="text-align:center;width:45px;">Poids <br>Weight<br>(KG) </th>
                <th rowspan="2" style="text-align:center;width:45px;">Taille<br>(height)<br> cm </th>
                <th rowspan="2" style="text-align:center;width:230px;">Plaintes/smptomes et signes <br> cliniques <br><br> presentation/clinical signs And <br> symptoms </th>
                <th rowspan="2" style="text-align:center;">Dépistage br TB<br> TB Screening<br> Y = Presumptive TB<br> N = not presumptive </th>
                <th rowspan="2" style="text-align:center;">Dépistage VIH / <br> HIV Screening <br> p=positif<br> N=Négatif<br> PF=pas fait</th>
                <th rowspan="2" style="text-align:center;">Dépistage<br> IST/ <br> IST SCREENING <br> (PRESISE IST)<br> P=POSITIF<br> N=Negatif<br> PF=pas fait<br> PA=pas applicable </th>
                <th rowspan="2" style="text-align:center;">Dépistage Nutrition <br> nutrition screening<br> p=positif<br> N=Négatif<br> PF=pas fait<br> PA=Applicable</th>
                <th rowspan="2" style="text-align:center;">Depistage NCDs/ <br> Screening NCDs<br> p=positif<br>(préciser NCD)<br> N=Négatif<br> PF=pas fait<br> PA=Applicable</th>
                <th rowspan="2" style="width:60px;text-align:center;">History of fever within 48hours <br>O= Oui <br> N= Non </th>
                <th rowspan="2" style="width:33px;text-align:center;font-size:13px;">T<sup>O</sup> <br><br> Temperature </th>
                <th rowspan="2" style="text-align:center;width:120px;">Examen complémentaires/laboratoire </th>
                <th rowspan="2" style="text-align:center;">Resultat d\'Examens/ <br> Examination results </th>
                <th rowspan="2" style="text-align:center;">Resultat Ex <br> Parasitologique <br> (thR ou GE) <br> 1.Enceinte <br> 2.Non Enceinte <br> 3.Non applicable </th>
                <th rowspan="2" style="text-align:center;">Etat Gravidique <br> pregnancy status <br> 1.Enceinte <br> 2.Non Enceinte <br> 3.Non applicable </th>
                <th rowspan="2" style="width:180px;text-align:center;">Principale / Main </th>
                <th rowspan="2" style="width:60px;text-align:center;">ICD-10 (CODE) </th>
                <th rowspan="2" style="width:180px;text-align:center;">Secondaires /secondary </th>
                <th rowspan="2" style="width:60px;text-align:center;">ICD-10 </th>
                <th rowspan="2" style="text-align:center;width:420px;">Traitment/Measure prises <br> Traitment /Action taken </th>
                <th rowspan="2" style="width:50px;text-align:center;" class="verticalTableHeader">Résultats <br> outcome <br> [A,H,R,C,D] </th>
                <th rowspan="2" style="width:80px;text-align:center;" class="verticalTableHeader">Type d\'Assurence <br> maladies (Preciser) <br> Type of health <br> insurance SI/IF <br> Mutuelle Numero en <br> bas /Number below </th>
            </tr>
            <tr bgcolor="#E5E5E5">
                <th style="text-align:center;width:250px;">Chef de Famille (Nom et prénom) <br> Family head (full names) </th>
                <th style="text-align:center;width: 140px;">En hout :district <br> upper row:distrct <br><br> En bas :secteur <br> Lower low :sector </th>
                <th style="text-align:center;width: 140px;">En hout:cellule <br> upper row:cell <br><br> En bas :umudugudu <br> lower low:village </th>
                <th style="text-align:center;width:39px;" class="verticalTableHeader">0-11 mois </th>
                <th style="text-align:center;width:39px;" class="verticalTableHeader">1-4 ans </th>
                <th style="text-align:center;width:39px;" class="verticalTableHeader">5-9 ans </th>
                <th style="text-align:center;width:39px;" class="verticalTableHeader">10-14 ans </th>
                <th style="text-align:center;width:39px;" class="verticalTableHeader">15-19 ans </th>
                <th style="text-align:center;width:39px;" class="verticalTableHeader">20-24 ans </th>
                <th style="text-align:center;width:39px;" class="verticalTableHeader">25-29 ans </th>
                <th style="text-align:center;width:39px;" class="verticalTableHeader">30-34 ans </th>
                <th style="text-align:center;width:39px;" class="verticalTableHeader">35-49 ans </th>
                <th style="text-align:center;width:39px;" class="verticalTableHeader">50-70 ans </th>
                <th style="text-align:center;width:39px;" class="verticalTableHeader">70+..ans </th>
            </tr>
            <?php
            // include __DIR__ . '/opd_script.php';
            $clt = json_decode(file_get_contents('../cache/opd.json'));
            $i = 0;
            foreach ($clt as $client) {
                $i++;
            ?>
                <tr>
                    <td><?= $client->no ?></td>
                    <td><?= $client->mensuel ?></td>
                    <td><?= $client->jour ?></td>
                    <td><?= $client->date ?></td>
                    <td><?= $client->code ?></td>
                    <td><?= $client->bene ?></td>
                    <td><?= $client->chef ?></td>
                    <td><?= $client->district . '<hr>' . $client->sector ?></td>
                    <td><?= $client->cellule . '<hr>' . $client->cellule ?></td>
                    <td><?= $client->chw ?></td>
                    <td><?= $client->hd ?></td>
                    <td><?= $client->nc_ac ?></td>
                    <td><?= $client->Statut ?></td>
                    <td><?= $client->mois11 ?></td>
                    <td><?= $client->years1_4 ?></td>
                    <td><?= $client->years5_9 ?></td>
                    <td><?= $client->years10_14 ?></td>
                    <td><?= $client->years15_19 ?></td>
                    <td><?= $client->years20_24 ?></td>
                    <td><?= $client->years25_29 ?></td>
                    <td><?= $client->years30_34 ?></td>
                    <td><?= $client->years35_49 ?></td>
                    <td><?= $client->years50_70 ?></td>
                    <td><?= $client->years70 ?></td>
                    <td><?= $client->sex ?></td>
                    <td><?= $client->kg ?></td>
                    <td><?= $client->taille ?></td>
                    <td><?= $client->plaintes ?></td>
                    <td><?= $client->tb ?></td>
                    <td><?= $client->vih ?></td>
                    <td><?= $client->dep ?></td>
                    <td><?= $client->dep_nutr ?></td>
                    <td><?= $client->ncd ?></td>
                    <td><?= $client->hours ?></td>
                    <td><?= $client->Temperature ?></td>
                    <td><?= $client->exam ?></td>
                    <td><?= $client->resultt ?></td>
                    <td><?= $client->etat ?></td>
                    <td><?= $client->etat ?></td>
                    <td><?= $client->diag ?></td>
                    <td>&nbsp;</td>
                    <td><?= $client->diag2 ?></td>
                    <td>&nbsp;</td>
                    <td><?= $client->traitmnt ?></td>
                    <td><?= $client->res ?></td>
                    <td><?= $client->insur . '<br>' . $client->insur_code ?></td>
                </tr>
            <?php } ?>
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
                td = tr[i].getElementsByTagName("td")[5];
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