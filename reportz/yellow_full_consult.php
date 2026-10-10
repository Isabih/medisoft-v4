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
                    Code
                    <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                    No de serie<br><br>
                </th>
                <!-- <th rowspan="3">nnnn</th> -->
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
                <th rowspan="2" style="width: 7.7%;text-align: center;height:0px;">Rechercher une maladie grave</th>
                <th rowspan="2" style="width: 6.4%;text-align: center;">Recherche d\'une petit poids</th>
                <th rowspan="2" style="width: 6.4%;text-align: center;">Recherche d\'une Infection oculaire</th>
                <th rowspan="2" style="width: 6.4%;text-align: center;">Rechercher l\'ictère néonatal</th>
                <th rowspan="2" style="width: 6.4%;text-align: center;">VIH/SIDA</th>
                <th rowspan="2" style="width: 6.8%;text-align: center;">Diffucltès d\'alimentation</th>
                <th rowspan="2" style="width: 6.8%;text-align: center;">Evaluer l\'allaitement</th>
            </tr>
            <tr bgcolor="#E5E5E5">
                <td>&nbsp;Medicament reçu</td>
                <td>&nbsp;Rendez-vous de suivi (date)</td>
                <td style="width: 20.8%;text-align: center;">&nbsp;resultats</td>
            </tr>
            <?php
            // include __DIR__ . '/yellow_full_script.php';
            $date = $_GET['date'];
            $clien = $_GET['client_id'];

            $clt = json_decode(file_get_contents('../../database/pcmi-yellow.json'));
            $i = 0;
            foreach ($clt as $yellow):
                $k++;
                foreach ($yellow->items->pcmi_yellow as $data) :  endforeach;

                if ($yellow->client_id == $clien && $yellow->day == $date):
                    $i++;
            ?>
                    <tr>
                        <td style="text-align: center;"><?= $yellow->client_id ?>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br><?= $yellow->id ?>
                        </td>
                        <!-- <td><?= $yellow->no ?></td> -->
                        <td style="text-align: center;"><?= strtoupper($yellow->bene) . '<br>&nbsp;<hr><br>' . strtoupper($yellow->sector) . ' / ' . strtoupper($yellow->village) ?><br></td>
                        <td style="text-align: center;"><?= $yellow->age . '<br>&nbsp;<hr><br>' . $yellow->sex ?></td>
                        <td style="text-align: center;"><br>
                            <div style=" border-bottom:1px solid #000;margin-bottom:1px;"><?php if ($yellow->items->pcmi_yellow->yellow307[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow307[0]->pcmid == 307) {
                                                                                                echo $yellow->items->pcmi_yellow->yellow307[0]->value;
                                                                                            } ?>&nbsp;grams<br><br></div><br><br>
                            <?php if ($yellow->items->pcmi_yellow->yellow308[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow308[0]->pcmid == 308) {
                                echo $yellow->items->pcmi_yellow->yellow308[0]->value;
                            } ?>&deg; C
                        </td>
                        <td style="text-align: center;">
                            <?php if ($yellow->items->pcmi_yellow->yellow309[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow309[0]->pcmid == 309) {
                                echo strtoupper($yellow->items->pcmi_yellow->yellow309[0]->value);
                            } ?>
                        </td>
                        <td>
                            <?php
                            if (
                                $yellow->items->pcmi_yellow->yellow310[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow310[0]->status != "deleted" &&
                                $yellow->items->pcmi_yellow->yellow310[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow310[0]->pcmid == 310
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Convulsion<br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow311[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow311[0]->pcmid == 311) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Incapable de s'alimenter <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow312[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow312[0]->pcmid == 312) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Respiration rapide ( 60 resp/min)<br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow313[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow313[0]->pcmid == 313) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Tirage sous-costal grave <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow314[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow314[0]->pcmid == 314) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Geignement expiratoire <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow315[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow315[0]->pcmid == 315) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Movement si stimulation <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow316[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow316[0]->pcmid == 316) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Pas de mouvement meme a la stimulation <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow317[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow317[0]->pcmid == 317) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Temperature &gt; 37,5<sup>o</sup>C <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow318[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow318[0]->pcmid == 318) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Temperature &lt; 35,5<sup>o</sup>C <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow319[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow319[0]->pcmid == 319) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Rougeur omblical s'etendants a la peau <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow320[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow320[0]->pcmid == 320) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;pustules cutanees <br>

                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow321[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow321[0]->pcmid == 321) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Infection bacterienne grave ou maladie grave <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow322[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow322[0]->pcmid == 322) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Infection bacterienne locale <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow323[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow323[0]->pcmid == 323) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Hypothermie moderee <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow324[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow324[0]->pcmid == 324) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Infection bacterienne peu probable et pas d'hypothermie <br><br><br><br>

                        </td>
                        <td><br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow325[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow325[0]->pcmid == 325) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; &lt; 1500g <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow326[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow326[0]->pcmid == 326) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> entre 1500g et 2500g<br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow327[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow327[0]->pcmid == 327) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; &gt; 2500g <br><br><br><br><br>

                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow328[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow328[0]->pcmid == 328) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Tres Petit Poids <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow329[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow329[0]->pcmid == 329) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Petit Poids <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow330[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow330[0]->pcmid == 330) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Pas de Petit Poids
                        </td>
                        <td>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow331[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow331[0]->pcmid == 331) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Yeux anfles <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow332[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow332[0]->pcmid == 332) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Yeux pulerents <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow333[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow333[0]->pcmid == 333) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Pas d'Yeux enfles ni pulurents <br><br><br><br><br><br>

                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow334[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow334[0]->pcmid == 334) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Gonococcie Oculaire Probable <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow335[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow335[0]->pcmid == 335) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Conjoctivite <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow336[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow336[0]->pcmid == 336) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Pas d'infection occulaire <br>
                        </td>
                        <td>
                            Quand la jaunisse a-t-elle apparu? <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow337[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow337[0]->pcmid == 337) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; &lt; 24h de vie <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow338[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow338[0]->pcmid == 338) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; &gt; 24h de vie <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow339[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow339[0]->pcmid == 339) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;mains & pieds <br><br><br><br><br>

                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow340[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow340[0]->pcmid == 340) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Ictère grave <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow341[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow341[0]->pcmid == 341) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Ictère <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow342[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow342[0]->pcmid == 342) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Pas d'Ictère <br>
                        </td>
                        <td>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow343[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow343[0]->pcmid == 343) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Mère et/ou Père seropositif <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow344[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow344[0]->pcmid == 344) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Serologie des 2 parents inconue <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow345[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow345[0]->pcmid == 345) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Un parent seronegatif, l'autre Inconnu <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow346[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow346[0]->pcmid == 346) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Serologie des 2 parents negative <br><br><br><br><br>

                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow347[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow347[0]->pcmid == 347) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Transmission VIH Possible <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow348[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow348[0]->pcmid == 348) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Transmisssion VIH Probable <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow349[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow349[0]->pcmid == 349) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Transmission VIH Peu Probable <br>
                        </td>
                        <td>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow350[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow350[0]->pcmid == 350) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Incapable de se nourrir <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow351[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow351[0]->pcmid == 351) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Incapable de teter <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow352[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow352[0]->pcmid == 352) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Mauvaise prise de sein <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow353[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow353[0]->pcmid == 353) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Pas de succion <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow354[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow354[0]->pcmid == 354) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Succion non efficace <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow355[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow355[0]->pcmid == 355) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Reçoit d'autres aliments ou liquides Observer dans la bouche <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow356[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow356[0]->pcmid == 356) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Muguet <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow357[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow357[0]->pcmid == 357) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Malformation au niveau dela bouche (bec de lièvre,...) <br>

                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow358[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow358[0]->pcmid == 358) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Maladie ou infection bacterienne grave <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow359[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow359[0]->pcmid == 359) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Problème d'alimentation <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow360[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow360[0]->pcmid == 360) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Pas de problème d'alimentation <br>
                        </td>
                        <td>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow361[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow361[0]->pcmid == 361) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Le menton touche le sein<br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow362[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow362[0]->pcmid == 362) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;La bouche grandement ouverte<br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow363[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow363[0]->pcmid == 363) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Lèvre inferieur everse<br><br>
                            vers l'exterieur<br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow364[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow364[0]->pcmid == 364) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; L'areole plus visible au dessus<br><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            - Prise de sein:<br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow365[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow365[0]->pcmid == 365) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> Bonne
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow366[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow366[0]->pcmid == 366) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>Mauvaise
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow367[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow367[0]->pcmid == 367) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> Pas du tout<br><br>
                            - Succion:<br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow368[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow368[0]->pcmid == 368) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>Efficace
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow369[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow369[0]->pcmid == 369) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> Non-Efficace
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow370[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow370[0]->pcmid == 370) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> Pas du tout<br><br>
                        </td>
                        <td>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow371[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow371[0]->pcmid == 371) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>&nbsp;BCG<br>
                            * Polio:<br>
                            &nbsp;<?php
                                    if ($yellow->items->pcmi_yellow->yellow372[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow372[0]->pcmid == 372) {
                                        echo '&#x2611;';
                                    } else {
                                        echo '&#x2610;';
                                    }
                                    ?>&nbsp;0 <br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow373[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow373[0]->pcmid == 373) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>Vaccination pas a jour
                        </td>
                        <td>&nbsp;<?php
                                    if ($yellow->items->pcmi_yellow->yellow374[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow374[0]->pcmid == 374) {
                                        echo '<center><b>' . $yellow->items->pcmi_yellow->yellow374[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow374[0]->comment . '</b></center>';
                                    }
                                    ?></td>
                        <td>&nbsp;<?php
                                    $t = 0;
                                    foreach ($yellow->items->medicines as $med) {
                                        if ($med->med_order_id != null) {
                                            $t++;
                                            echo $t . '- ' . $med->med_item . ' (<b style="color:yellow;">' . $med->posologie . '</b>)<hr style=" border:1px solid #EFEFEF;">&nbsp;';
                                        }
                                    }
                                    ?></td>
                        <td>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow375[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow375[0]->pcmid == 375) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Allaitement<br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow376[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow376[0]->pcmid == 376) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Garde le nouveau-e a <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow377[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow377[0]->pcmid == 377) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Espacement des naissances <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow378[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow378[0]->pcmid == 378) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Soins du nouveau-ne a domicile<br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow379[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow379[0]->pcmid == 379) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Quand revenir&nbsp;&nbsp;
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow379[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow379[0]->pcmid == 379) {
                                echo '<b>' . $yellow->items->pcmi_yellow->yellow379[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow379[0]->comment . '</b>';
                            }
                            ?>
                        </td>
                        <td>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow380[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow380[0]->pcmid == 380) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; S'alimente difficilement<br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow381[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow381[0]->pcmid == 381) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Devient plus malade<br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow382[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow382[0]->pcmid == 382) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Dèveloppe de la fièvre<br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow383[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow383[0]->pcmid == 383) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Respire rapidement<br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow384[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow384[0]->pcmid == 384) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Respire Lethargique<br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow385[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow385[0]->pcmid == 385) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Respiration difficile<br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow386[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow386[0]->pcmid == 386) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; L'abdomen semble froid<br>
                        </td>
                        <td>&nbsp;<?php
                                    if ($yellow->items->pcmi_yellow->yellow387[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow387[0]->pcmid == 387) {
                                        echo '<center><b>' . $yellow->items->pcmi_yellow->yellow387[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow387[0]->value . '</b></center>';
                                    }
                                    ?></td>
                        <td><br><br><br>&nbsp;<?php
                                                if ($yellow->items->pcmi_yellow->yellow388[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow388[0]->pcmid == 388) {
                                                    echo '<center><b>' . $yellow->items->pcmi_yellow->yellow388[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow388[0]->value . '</b></center>';
                                                }
                                                ?></td>
                        <td><br>
                            Fait le <br>(date): <u><b><?php
                                                        if ($yellow->items->pcmi_yellow->yellow389[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow389[0]->pcmid == 389) {
                                                            echo '<center>' . $yellow->items->pcmi_yellow->yellow389[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow389[0]->value . '</center>';
                                                        }
                                                        ?></b></u><br><br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow390[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow390[0]->pcmid == 390) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Ameliore<br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow391[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow391[0]->pcmid == 391) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Deteliore <br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow392[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow392[0]->pcmid == 392) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Stationaire<br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow393[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow393[0]->pcmid == 393) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Non documente<br>
                            <?php
                            if ($yellow->items->pcmi_yellow->yellow394[0]->status != "deleted" && $yellow->items->pcmi_yellow->yellow394[0]->pcmid == 394) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Decede<br>
                        </td>
                    </tr>
            <?php
                endif;
            endforeach;
            ?>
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
                td = tr[i].getElementsByTagName("td")[0];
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