<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="report.css">
    <title>.:: Yellow ::.</title>
</head>

<body>
    <?php
    error_reporting(1 | 0);
    include __DIR__ . '/periode.php'
    ?>
    <center>
        <h3>REGISTRE DES ENFANTS AGE DE 2 MOIS ET PLUS<?php echo '/mois- ' . $facmonth . '-' . $facyear ?></h3>
    </center>

    <div style="background-color:whitesmoke; width:max-content;">
        <hr>
        <form action="export_yellow.php" method="post">
            <input type="text" class="search-btn" id="myInput" onkeyup='tableSearch()' placeholder="search client by code">
            <button class="button" type="submit" name="export"><span>Export YELLOW</span></button>
        </form>
        <table border="1" width="" id="myTable" style="background-color:#ffb; border-collapse: collapse;">
            <tr bgcolor="#E5E5E5">
                <th rowspan="3" style="width: 2.2%;text-align: center;">
                    Date
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    No de serie<br><br>
                </th>
                <th colspan="1" rowspan="1" style="width: 5.2%;text-align: center;">Non</th>
                <th colspan="1" rowspan="1" style="width: 2.9%;text-align: center;">Age en jours</th>
                <th colspan="1" rowspan="1" style="width: 2.3%;text-align: center;">Poids</th>
                <th rowspan="3" style="width: 4.4%;text-align: center;">
                    <center><br><br>Plaintes actuelles</center>
                </th>
                <th colspan="7" rowspan="" style="width: 46.9%;text-align: center;">EVALUATION (Cochez le signe présent, écriver si nécessaire) et CLASSIFICATION <br> Si le signe est présent, cochez la case!</th>
                <th rowspan="3" style="width: 3.1%;text-align: center;">Etat vaccinal à jour</th>
                <th rowspan="3" style="width: 5.8%;text-align: center;">Autres problèmes</th>
                <th rowspan="2" style="width: 5.8%;text-align: center;">Traitement </th>
                <th rowspan="3" style="width: 5.8%;text-align: center;">Conseilller la mère</th>
                <th rowspan="3" style="width: 4.8%;text-align: center;">Quand revenir Immédiatement</th>
                <th rowspan="3" style="width: 3.8%;text-align: center;">Réfère à</th>
                <th rowspan="2" colspan="2" style="width: 23.8%;text-align: center;">SUIVI</th>
            </tr>
            <tr bgcolor="#E5E5E5">
                <th rowspan="2" style="text-align: center;">Addresse </th>
                <th rowspan="2">Sexe</th>
                <th rowspan="2" style="text-align: center;">To</th>
                <th colspan="" rowspan="2" style="width: 7.7%;text-align: center;height:0px;">Rechercher une maladie grave</th>
                <th colspan="" rowspan="2" style="width: 6.4%;text-align: center;">Recherche d\'une petit poids</th>
                <th colspan="" rowspan="2" style="width: 6.4%;text-align: center;">Recherche d\'une Infection oculaire</th>
                <th colspan="" rowspan="2" style="width: 6.4%;text-align: center;">Rechercher l\'ictère néonatal</th>
                <th colspan="" rowspan="2" style="width: 6.4%;text-align: center;">VIH/SIDA</th>
                <th colspan="" rowspan="2" style="width: 6.8%;text-align: center;">Diffucltès d\'alimentation</th>
                <th colspan="" rowspan="2" style="width: 6.8%;text-align: center;">Evaluer l\'allaitement</th>
            </tr>
            <tr bgcolor="#E5E5E5">
                <td>&nbsp;Medicament reçu</td>
                <td>&nbsp;Rendez-vous de suivi (date)</td>
                <td style="width: 20.8%;text-align: center;">&nbsp;resultats</td>
            </tr>
            <?php
            include __DIR__ . '/yellow_script.php';
            $clt = json_decode(file_get_contents('../cache/yellow.json'));
            $i = 0;
            foreach ($clt as $yellow) {
                $i++;
            ?>
                <tr>
                    <td style="text-align: center;"><br><br><br><br><br><br><br><br><br><?= $yellow->no ?></td>
                    <td style="text-align: center;"><br><br><br><br><br><br><br><br><?= $yellow->bene ?><br><br><br><br><?= $yellow->chef ?><br></td>
                    <td style="text-align: center;"><br><br><br><br><br><br><br><br><?= $yellow->age ?><br><br><br><br><?= $yellow->sex ?></td>
                    <td style="text-align: center;"><br><br><br><br><br>
                        <div style=" border-bottom:1px solid #000;margin-bottom:1px;"><?= $yellow->poids ?>&nbsp;grams<br><br></div><br><br>
                        <?= $yellow->Temperature ?>&deg; C
                    </td>
                    <td style="text-align: center;"><br><br><br><br><br><br><br><br><?= $yellow->Plaintes ?></td>
                    <td>
                        <?= $yellow->rmgigb310 ?> &nbsp;Convulsion<br>
                        <?= $yellow->rmgigb311 ?> &nbsp;Incapable de s\'alimenter <br>
                        <?= $yellow->rmgigb312 ?> &nbsp;Respiration rapide ( 60 resp/min)<br>
                        <?= $yellow->rmgigb313 ?> &nbsp;Tirage sous-costal grave <br>
                        <?= $yellow->rmgigb314 ?> &nbsp;Geignement expiratoire <br>
                        <?= $yellow->rmgigb315 ?> &nbsp;Movement si stimulation <br>
                        <?= $yellow->rmgigb316 ?> &nbsp;Pas de mouvement meme a la stimulation <br>
                        <?= $yellow->rmgigb317 ?> &nbsp;Temperature &gt; 37,5<sup>o</sup>C <br>
                        <?= $yellow->rmgigb318 ?> &nbsp;Temperature &lt; 35,5<sup>o</sup>C <br>
                        <?= $yellow->rmgigb319 ?> &nbsp;Rougeur omblical s\'etendants a la peau <br>
                        <?= $yellow->rmgigb320 ?> &nbsp;pustules cutanees <br>

                        <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                        <?= $yellow->rmgigb321 ?> &nbsp;Infection bacterienne grave ou maladie grave <br>
                        <?= $yellow->rmgigb322 ?> &nbsp;Infection bacterienne locale <br>
                        <?= $yellow->rmgigb323 ?> &nbsp;Hypothermie moderee <br>
                        <?= $yellow->rmgigb324 ?> &nbsp;Infection bacterienne peu probable et pas d\'hypothermie <br><br><br><br>

                    </td>
                    <td><br>
                        <?= $yellow->rpp325 ?> &nbsp; &lt; 1500g <br>
                        <?= $yellow->rpp326 ?> entre 1500g et 2500g<br>
                        <?= $yellow->rpp327 ?> &nbsp; &gt; 2500g <br><br><br><br><br><br><br><br><br><br><br><br>

                        <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                        <?= $yellow->rpp328 ?> &nbsp;Tres Petit Poids <br>
                        <?= $yellow->rpp329 ?> &nbsp; Petit Poids <br>
                        <?= $yellow->rpp330 ?> &nbsp; Pas de Petit Poids
                    </td>
                    <td>
                        <?= $yellow->rio331 ?> &nbsp;Yeux anfles <br>
                        <?= $yellow->rio332 ?> &nbsp;Yeux pulerents <br>
                        <?= $yellow->rio333 ?> &nbsp;Pas d\'Yeux enfles ni pulurents <br><br><br><br><br><br><br><br><br><br><br>

                        <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                        <?= $yellow->rio334 ?> &nbsp;Gonococcie Oculaire Probable <br>
                        <?= $yellow->rio335 ?> &nbsp;Conjoctivite <br>
                        <?= $yellow->rio336 ?> &nbsp;Pas d\'infection occulaire <br>
                    </td>
                    <td>
                        Quand la jaunisse a-t-elle apparu? <br>
                        <?= $yellow->rin337 ?> &nbsp; &lt; 24h de vie <br>
                        <?= $yellow->rin338 ?> &nbsp; &gt; 24h de vie <br>
                        <?= $yellow->rin339 ?> &nbsp;mains & pieds <br><br><br><br><br><br><br><br><br><br>

                        <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                        <?= $yellow->rin340 ?> &nbsp;Ictère grave <br>
                        <?= $yellow->rin341 ?> &nbsp;Ictère <br>
                        <?= $yellow->rin342 ?> &nbsp;Pas d\'Ictère <br>
                    </td>
                    <td>
                        <?= $yellow->vih343 ?> &nbsp;Mère et/ou Père seropositif <br>
                        <?= $yellow->vih344 ?> &nbsp;Serologie des 2 parents inconue <br>
                        <?= $yellow->vih345 ?> &nbsp;Un parent seronegatif, l\'autre Inconnu <br>
                        <?= $yellow->vih346 ?> &nbsp;Serologie des 2 parents negative <br><br><br><br><br><br><br>

                        <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                        <?= $yellow->vih347 ?> &nbsp;Transmission VIH Possible <br>
                        <?= $yellow->vih348 ?> &nbsp;Transmisssion VIH Probable <br>
                        <?= $yellow->vih349 ?> &nbsp;Transmission VIH Peu Probable <br>
                    </td>
                    <td>
                        <?= $yellow->da350 ?> &nbsp;Incapable de se nourrir <br>
                        <?= $yellow->da351 ?> &nbsp;Incapable de teter <br>
                        <?= $yellow->da352 ?> &nbsp;Mauvaise prise de sein <br>
                        <?= $yellow->da353 ?> &nbsp;Pas de succion <br>
                        <?= $yellow->da354 ?> &nbsp;Succion non efficace <br>
                        <?= $yellow->da355 ?> &nbsp;Reçoit d\'autres aliments ou liquides Observer dans la bouche <br>
                        <?= $yellow->da356 ?> &nbsp;Muguet <br>
                        <?= $yellow->da357 ?> &nbsp;Malformation au niveau dela bouche (bec de lièvre,...) <br><br><br><br>

                        <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                        <?= $yellow->da358 ?> &nbsp;Maladie ou infection bacterienne grave <br>
                        <?= $yellow->da359 ?> &nbsp;Problème d\'alimentation <br>
                        <?= $yellow->da360 ?> &nbsp;Pas de problème d\'alimentation <br>
                    </td>
                    <td>
                        <?= $yellow->ea361 ?> &nbsp;Le menton touche le sein<br>
                        <?= $yellow->ea362 ?> &nbsp;La bouche grandement ouverte<br>
                        <?= $yellow->ea363 ?> &nbsp;Lèvre inferieur everse<br><br>
                        vers l\'exterieur<br>
                        <?= $yellow->ea364 ?> &nbsp; L\'areole plus visible au dessus<br><br><br><br><br><br><br>
                        <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                        - Prise de sein:<br>
                        <?= $yellow->ea365 ?> Bonne
                        <?= $yellow->ea366 ?>Mauvaise
                        <?= $yellow->ea367 ?> Pas du tout<br><br>
                        - Succion:<br>
                        <?= $yellow->ea368 ?>Efficace
                        <?= $yellow->ea369 ?> Non-Efficace
                        <?= $yellow->ea370 ?> Pas du tout<br><br>
                    </td>
                    <td>
                        <?= $yellow->bcg371 ?>&nbsp;BCG<br>
                        * Polio:<br>
                        &nbsp;<?= $yellow->polio372 ?>&nbsp;0 <br><br><br><br><br><br><br><br><br><br><br><br>
                        <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                        <?= $yellow->vpaj373 ?>Vaccination pas a jour
                    </td>
                    <td><br><br><br><br>&nbsp;<?= $yellow->ap374 ?></td>
                    <td><br><br><br>&nbsp;<?= $yellow->med ?></td>
                    <td>
                        <?= $yellow->cm375 ?> &nbsp; Allaitement<br>
                        <?= $yellow->cm376 ?> &nbsp; Garde le nouveau-e a <br>
                        <?= $yellow->cm377 ?> &nbsp; Espacement des naissances <br>
                        <?= $yellow->cm378 ?> &nbsp; Soins du nouveau-ne a domicile<br>
                        <?= $yellow->cm379 ?> &nbsp; Quand revenir<br>
                    </td>
                    <td>
                        <?= $yellow->qri380 ?> &nbsp; S\'alimente difficilement<br>
                        <?= $yellow->qri381 ?> &nbsp; Devient plus malade<br>
                        <?= $yellow->qri382 ?> &nbsp; Dèveloppe de la fièvre<br>
                        <?= $yellow->qri383 ?> &nbsp; Respire rapidement<br>
                        <?= $yellow->qri384 ?> &nbsp; Respire Lethargique<br>
                        <?= $yellow->qri385 ?> &nbsp; Respiration difficile<br>
                        <?= $yellow->qri386 ?> &nbsp; L\'abdomen semble froid<br>
                    </td>
                    <td><br><br><br>&nbsp;<?= $yellow->ref387 ?></td>
                    <td><br><br><br>&nbsp;<?= $yellow->suivi388 ?></td>
                    <td><br>
                        Fait le <br>(date): <u><b><?= $yellow->suivi389 ?></b></u><br><br><br>
                        <?= $yellow->suivi390 ?> &nbsp; Ameliore<br>
                        <?= $yellow->suivi391 ?> &nbsp; Deteliore <br>
                        <?= $yellow->suivi392 ?> &nbsp; Stationaire<br>
                        <?= $yellow->suivi393 ?> &nbsp; Non documente<br>
                        <?= $yellow->suivi394 ?> &nbsp; Decede<br>
                    </td>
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
                td = tr[i].getElementsByTagName("td")[3];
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