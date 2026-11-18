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
    error_reporting(1 | 0);
    include __DIR__ . '/periode.php';
    ?>
    <center>
        <h3>REGISTRE DES ENFANTS AGE DE 2 MOIS ET PLUS<?php echo ' / Mois: ' . strtoupper($facmonth) . '-' . $facyear ?></h3>
    </center>

    <div style="background-color:whitesmoke; width:max-content;">
        <hr>
        <form action="export_pcmi.php" method="post">
            <input type="text" class="search-btn" id="myInput" onkeyup='tableSearch()' placeholder="search client by code" style="border-color: indigo;">
            <!-- <button class="button" type="submit" name="export"><span>Export PCMI</span></button> -->
        </form>
        <table border="1" class="table" id="myTable" data-filter-control="true" data-show-search-clear-button="true">
            <tr bgcolor="#E5E5E5" style="width: 144px;">
                <th scope="col" rowspan="3">date <br><br><br><br> No d'ordre</th>
                <th rowspan="3">Code</th>
                <th scope="col" rowspan="1">Non Enfant</th>
                <th scope="col" rowspan="1">Age en mois</th>
                <th scope="col" rowspan="1">Poids</th>
                <th scope="col" rowspan="3">NC </th>
                <th scope="col" rowspan="3">AC</th>
                <th scope="col" rowspan="3">Plaintes actuelles</th>
                <th scope="col" rowspan="2" colspan="12">EVALUATION (Cochez le signe présent, écriver si nécessaire) et CLASSIFICATIO</th>
                <th scope="col" rowspan="3">Evaluer l'alimentation <br> (enfant moins de 2 ans ou si malnutrition)</th>
                <th scope="col" rowspan="3">Autres problemes</th>
                <th scope="col" rowspan="3">Traitement reçu <br> Médicaments reçus/dose <br> (Qté, #fois/jr et # de jrs) </th>
                <th scope="col" rowspan="3">Conseils à la mère <br> ou au tuteur</th>
                <th scope="col" rowspan="3">Quand revenir <br> immédiatement</th>
                <th scope="col" rowspan="3">Référé à</th>
                <th scope="col" rowspan="3">SUIVI</th>
                <th scope="col" rowspan="3">Nom, Prenom et Signature <br> du Prestataire</th>
            </tr>
            <tr bgcolor="#E5E5E5">
                <th scope="col" rowspan="">Non Parents</th>
                <th scope="col" rowspan="">&nbsp;</th>
                <th scope="col" rowspan="">Taille</th>

            </tr>
            <tr bgcolor="#E5E5E5">
                <th scope="col" rowspan="1">Addresse (Secteur/village)</th>
                <th scope="col" rowspan="1">Sexe</th>
                <th scope="col" rowspan="1">To</th>
                <th scope="col" rowspan="1">Signes Generaux de danger</th>
                <th scope="col" rowspan="1">Taux et/ou Difficultés Respiratoirres</th>
                <th scope="col" rowspan="1">Diarrhée</th>
                <th scope="col" rowspan="" colspan="2" style="width:200px;">Fievre</th>
                <th scope="col" rowspan="1">Problemes d'oreille</th>
                <th scope="col" rowspan="1">Anemie</th>
                <th scope="col" rowspan="1">Etat Nutritionnel</th>
                <th scope="col" rowspan="1">Infection à VIH</th>
                <th scope="col" rowspan="1">Risque de TB</th>
                <th scope="col" rowspan="1">Etat vaccinal </th>
                <th scope="col" rowspan="1">Vitamine A et Déparasitage</th>
            </tr>
            <?php

            // if (preg_match('/\b'.$date.'\b/', $pcmi->last_served)) :
            $date = $_GET['date'];
            $clien = $_GET['client_id'];

            $clt = json_decode(file_get_contents('../../database/pcmi.json'));
            $i = 0;
            foreach ($clt as $pcmi):
                if ($pcmi->client_id == $clien && $pcmi->day == $date):
                    $i++;
                    $d = $pcmi->last_served;
            ?>
                    <tr>
                        <td colspan="11" style="background: #EFEFEF;"></td>
                        <td colspan="2" style="text-align:center ;">
                            <?php
                            // if($pcmi->items->pcmi_white->jpcm32[0]->value == 32 && $pcmi->items->pcmi_white->jpcm32[0]->date == $d){echo '&#x2611;';}else{echo '&#x2610;';}                        
                            if ($pcmi->items->pcmi_white->pcmi32[0]->value == 32 && $pcmi->items->pcmi_white->pcmi32[0]->date == $d) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> YES
                            &nbsp;&nbsp;
                            <u><b>
                                    <?php
                                    // if($pcmi->items->pcmi_white->j33[0]->pcmid == 33 && $pcmi->items->pcmi_white->j33[0]->date == $d){echo $pcmi->items->pcmi_white->j33[0]->value;}
                                    foreach ($pcmi->items->pcmi_white as $y) :
                                        if ($y[0]->pcmid == 33 && $y[0]->date == $d) {
                                            echo $y[0]->value;
                                        }
                                    endforeach;
                                    ?>
                                </b></u> Jours &nbsp;&nbsp;
                            <?php
                            // if($pcmi->items->pcmi_white->jpcm32[0]->value == 32 && $pcmi->items->pcmi_white->jpcm32[0]->date == $d){echo '&#x2611;';}else{echo '&#x2610;';}
                            if ($pcmi->items->pcmi_white->pcmi32[0]->value == 32 && $pcmi->items->pcmi_white->pcmi32[0]->date == $d) {
                                echo '&#x2610;';
                            } else {
                                echo '&#x2611;';
                            }
                            ?> NO
                        </td>
                        <td colspan="15" style="background: #EFEFEF;"></td>
                    </tr>

                    <tr>
                        <td style="text-align: center;"><?= $pcmi->day . '<br><hr>' . $i ?></td>
                        <td style="text-align: center;"><?= $pcmi->client_id ?></td>
                        <td style="text-align: center;"><?= $pcmi->bene . '<br>&nbsp;<hr><br>' . $pcmi->chef ?></td>
                        <td style="text-align: center;"><?= $pcmi->age . '<br>&nbsp;<hr><br>' . $pcmi->sex ?></td>
                        <td style="text-align: center;">
                            <?php
                            // if($pcmi->items->pcmi_white->j210[0]->pcmid == 210 && $pcmi->items->pcmi_white->j210[0]->date == $d){echo $pcmi->items->pcmi_white->j210[0]->value;}else{echo '-';}
                            foreach ($pcmi->items->pcmi_white as $poids) :
                                if ($poids[0]->pcmid == 210 && $poids[0]->date == $d) {
                                    echo $poids[0]->value;
                                }
                            endforeach;
                            ?>
                            &nbsp;Kg<br>
                            <hr>
                            <?php
                            foreach ($pcmi->items->pcmi_white as $taille) :
                                if ($taille[0]->pcmid == 211 && $taille[0]->date == $d) {
                                    echo $taille[0]->value;
                                }
                            endforeach;
                            ?>
                            &nbsp;cm<br>
                            <hr>
                            <?php
                            foreach ($pcmi->items->pcmi_white as $Temperature) :
                                if ($Temperature[0]->pcmid == 212 && $Temperature[0]->date == $d) {
                                    echo $Temperature[0]->value;
                                }
                            endforeach;
                            ?>
                            &deg; C
                        </td>
                        <td style="text-align: center;">
                            <?php
                            if ($pcmi->items->pcmi_white->pcmi214[0]->value == 214 && $pcmi->items->pcmi_white->pcmi214[0]->date == $d) {
                                echo '&#x2714;';
                            }
                            ?>
                        </td>
                        <td style="text-align: center;">
                            <?php
                            if ($pcmi->items->pcmi_white->pcmi213[0]->value == 213 && $pcmi->items->pcmi_white->pcmi213[0]->date == $d) {
                                echo '&#x2714;';
                            }
                            ?>
                        </td>
                        <td style="text-align: center;">
                            <?php
                            foreach ($pcmi->items->pcmi_white as $Plaintes) :
                                if ($Plaintes[0]->pcmid == 215 && $Plaintes[0]->date == $d) {
                                    echo $Plaintes[0]->value;
                                }
                            endforeach;
                            ?>
                        </td>
                        <td>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi1[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi1[0]->value == 1
                                && $pcmi->items->pcmi_white->pcmi1[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            Incapable de boir<br> ou de prendre le sein <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi2[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi2[0]->value == 2 &&
                                $pcmi->items->pcmi_white->pcmi2[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;Vomit tout <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi3[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi3[0]->value == 3 &&
                                $pcmi->items->pcmi_white->pcmi3[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;Antécédents de convulsions au<br> cours de la maladie actuelle <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi4[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi4[0]->value == 4 &&
                                $pcmi->items->pcmi_white->pcmi4[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;Léthargique/ inconcient <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi5[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi5[0]->value == 5 &&
                                $pcmi->items->pcmi_white->pcmi5[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;Convulsions actuelles <br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            Signes de danger présent <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi6[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi6[0]->value == 6 &&
                                $pcmi->items->pcmi_white->pcmi6[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> YES
                            &nbsp;&nbsp;&nbsp;&nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi6[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi6[0]->value == 6 &&
                                $pcmi->items->pcmi_white->pcmi6[0]->date == $d
                            ) {
                                echo '&#x2610;';
                            } else {
                                echo '&#x2611;';
                            }
                            ?> NO
                        </td>
                        <td>
                            <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi7[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi7[0]->value == 7 &&
                                $pcmi->items->pcmi_white->pcmi7[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> YES
                            &nbsp;&nbsp;&nbsp;&nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi7[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi7[0]->value == 7 &&
                                $pcmi->items->pcmi_white->pcmi7[0]->date == $d
                            ) {
                                echo '&#x2610;';
                            } else {
                                echo '&#x2611;';
                            }
                            ?> NO
                            <br>
                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                            <u><b>
                                    <?php
                                    if (
                                        $pcmi->items->pcmi_white->pcmi8[0]->status != "deleted" &&
                                        $pcmi->items->pcmi_white->pcmi8[0]->pcmid == 8 &&
                                        $pcmi->items->pcmi_white->pcmi8[0]->date == $d
                                    ) {
                                        echo $pcmi->items->pcmi_white->pcmi8[0]->value;
                                    }
                                    ?>
                                </b></u> Jours &nbsp;&nbsp;
                            <br>
                            Respiration:
                            <u><b>
                                    <?php
                                    if (
                                        $pcmi->items->pcmi_white->pcmi9[0]->status != "deleted" &&
                                        $pcmi->items->pcmi_white->pcmi9[0]->pcmid == 9 &&
                                        $pcmi->items->pcmi_white->pcmi9[0]->date == $d
                                    ) {
                                        echo $pcmi->items->pcmi_white->pcmi9[0]->value;
                                    }
                                    ?>
                                </b></u> /minute<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi10[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi10[0]->value == 10 &&
                                $pcmi->items->pcmi_white->pcmi10[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Respiration rapide <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi11[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi11[0]->value == 11 &&
                                $pcmi->items->pcmi_white->pcmi11[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Tirage sous-costal <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi12[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi12[0]->value == 12 &&
                                $pcmi->items->pcmi_white->pcmi12[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Stridor <br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi13[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi13[0]->value == 13 &&
                                $pcmi->items->pcmi_white->pcmi13[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Pneumonie Grave<br> ou Maladie très grave <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi14[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi14[0]->value == 14 &&
                                $pcmi->items->pcmi_white->pcmi14[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Pneumonie <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi15[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi15[0]->value == 15 &&
                                $pcmi->items->pcmi_white->pcmi15[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Pas de pneumonie: Toux ou Rhume
                        </td>
                        <td>
                            <!--==========================  -->
                            <br>
                            <?php
                            if ($pcmi->items->pcmi_white->pcmi16[0]->value == 16 && $pcmi->items->pcmi_white->pcmi16[0]->date == $d) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> YES
                            &nbsp;&nbsp;&nbsp;&nbsp;
                            <?php
                            if ($pcmi->items->pcmi_white->pcmi16[0]->value == 16 && $pcmi->items->pcmi_white->pcmi16[0]->date == $d) {
                                echo '&#x2610;';
                            } else {
                                echo '&#x2611;';
                            }
                            ?> NO
                            <br>
                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                            <u><b>
                                    <?php
                                    if (
                                        $pcmi->items->pcmi_white->pcmi216[0]->status != "deleted" &&
                                        $pcmi->items->pcmi_white->pcmi216[0]->pcmid == 216 &&
                                        $pcmi->items->pcmi_white->pcmi216[0]->date == $d
                                    ) {
                                        echo $pcmi->items->pcmi_white->pcmi216[0]->value;
                                    }
                                    ?>
                                </b></u> Jours &nbsp;&nbsp;
                            <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi17[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi17[0]->value == 17 &&
                                $pcmi->items->pcmi_white->pcmi17[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Diarrhée durant 14 jours <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi18[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi18[0]->value == 18 &&
                                $pcmi->items->pcmi_white->pcmi18[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Sang dans les selles <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi19[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi19[0]->value == 19 &&
                                $pcmi->items->pcmi_white->pcmi19[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Léthargique/ inconscient<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi20[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi20[0]->value == 20 &&
                                $pcmi->items->pcmi_white->pcmi20[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Agité/ Irritable <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi21[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi21[0]->value == 21 &&
                                $pcmi->items->pcmi_white->pcmi21[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Yeux enfoncés <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi22[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi22[0]->value == 22 &&
                                $pcmi->items->pcmi_white->pcmi22[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Boit avidement<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi23[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi23[0]->value == 23 &&
                                $pcmi->items->pcmi_white->pcmi23[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Incapable de boire ou boit difficilement<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi24[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi24[0]->value == 24 &&
                                $pcmi->items->pcmi_white->pcmi24[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Pli cutanee s'efface lentement<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi25[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi25[0]->value == 25 &&
                                $pcmi->items->pcmi_white->pcmi25[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Pli cutanee s'efface tres lentement<br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi26[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi26[0]->value == 26 &&
                                $pcmi->items->pcmi_white->pcmi26[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Déshydratation sévère <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi27[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi27[0]->value == 27 &&
                                $pcmi->items->pcmi_white->pcmi27[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Signe evidents de Déshydratation <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi28[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi28[0]->value == 28 &&
                                $pcmi->items->pcmi_white->pcmi28[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Pas de déshydratation <br>
                            <hr>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi29[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi29[0]->value == 29 &&
                                $pcmi->items->pcmi_white->pcmi29[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Diarrhée persistante sévère <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi30[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi30[0]->value == 30 &&
                                $pcmi->items->pcmi_white->pcmi30[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Diarrhée persistante <br>
                            <hr>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi31[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi31[0]->value == 31 &&
                                $pcmi->items->pcmi_white->pcmi31[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Diarrhée sanglante <br>
                        </td>
                        <td rowspan="">
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi34[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi34[0]->value == 34 &&
                                $pcmi->items->pcmi_white->pcmi34[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Fièvre depuis 7 jours <br> et présente tous les jours<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi35[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi35[0]->value == 35 &&
                                $pcmi->items->pcmi_white->pcmi35[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Diarrhée modérée <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi36[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi36[0]->value == 36 &&
                                $pcmi->items->pcmi_white->pcmi36[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Vomissements mineurs <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi37[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi37[0]->value == 37 &&
                                $pcmi->items->pcmi_white->pcmi37[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Raideur de la nuque <br>
                            - Résultats de GE<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi38[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi38[0]->value == 38 &&
                                $pcmi->items->pcmi_white->pcmi38[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Positive
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi398[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi398[0]->value == 398 &&
                                $pcmi->items->pcmi_white->pcmi398[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Negative <br>
                            - Résultats de TDR<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi397[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi397[0]->value == 397 &&
                                $pcmi->items->pcmi_white->pcmi397[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Positive
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi399[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi399[0]->value == 399 &&
                                $pcmi->items->pcmi_white->pcmi399[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Negative
                            <br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi39[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi39[0]->value == 39 &&
                                $pcmi->items->pcmi_white->pcmi39[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Paludisme Grave <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi40[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi40[0]->value == 40 &&
                                $pcmi->items->pcmi_white->pcmi40[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Maladie fébrile très Grave <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi41[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi41[0]->value == 41 &&
                                $pcmi->items->pcmi_white->pcmi41[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Paludisme simple <br>Troubles digestifs mineurs <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi42[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi42[0]->value == 42 &&
                                $pcmi->items->pcmi_white->pcmi42[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Paludisme simple avec <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi43[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi43[0]->value == 43 &&
                                $pcmi->items->pcmi_white->pcmi43[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Paludisme peu probable <br><br>
                        </td>
                        <td>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi44[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi44[0]->value == 44 &&
                                $pcmi->items->pcmi_white->pcmi44[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Antécédents de rougeole au cours des 3 derniers mois <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi45[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi45[0]->value == 45 &&
                                $pcmi->items->pcmi_white->pcmi45[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Eruption géneralisée et un des signes suivats: <br>
                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi46[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi46[0]->value == 46 &&
                                $pcmi->items->pcmi_white->pcmi46[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; toux<br>
                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi47[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi47[0]->value == 47 &&
                                $pcmi->items->pcmi_white->pcmi47[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; yeux rouges <br>
                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi48[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi48[0]->value == 48 &&
                                $pcmi->items->pcmi_white->pcmi48[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; écoulement nasal <br>
                            -><i><b>Rougeole?
                                    <?php
                                    if (
                                        $pcmi->items->pcmi_white->pcmi49[0]->status != "deleted" &&
                                        $pcmi->items->pcmi_white->pcmi49[0]->value == 49 &&
                                        $pcmi->items->pcmi_white->pcmi49[0]->date == $d
                                    ) {
                                        echo '&#x2611;';
                                    } else {
                                        echo '&#x2610;';
                                    }
                                    ?>
                                    &nbsp;Yes
                                    <?php
                                    if (
                                        $pcmi->items->pcmi_white->pcmi49[0]->status != "deleted" &&
                                        $pcmi->items->pcmi_white->pcmi49[0]->value == 49 &&
                                        $pcmi->items->pcmi_white->pcmi49[0]->date == $d
                                    ) {
                                        echo '&#x2610;';
                                    } else {
                                        echo '&#x2611;';
                                    }
                                    ?> No
                                </b></i><br>
                            <!--<div style=" border-bottom:1px solid #000;">&nbsp;</div>-->
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi50[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi50[0]->value == 50 &&
                                $pcmi->items->pcmi_white->pcmi50[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Ulcerations dans la bouche<br>
                            &nbsp;&nbsp;&nbsp;&nbsp;-Si ulcérations:<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi51[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi51[0]->value == 51 && $pcmi->items->pcmi_white->pcmi51[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            profondes et/ou étendues? <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi52[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi52[0]->value == 52 &&
                                $pcmi->items->pcmi_white->pcmi52[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Opacités de la cornée<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi53[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi53[0]->value == 53 &&
                                $pcmi->items->pcmi_white->pcmi53[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Pus aux yeux
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi54[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi54[0]->value == 54 &&
                                $pcmi->items->pcmi_white->pcmi54[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Rougeole grave et compliquée<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi55[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi55[0]->value == 55 &&
                                $pcmi->items->pcmi_white->pcmi55[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Rougeole avec complications <br> aux yeux et/ou à la Bouche<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi56[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi56[0]->value == 56 &&
                                $pcmi->items->pcmi_white->pcmi56[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Rougeole<br>
                        </td>
                        <td>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi57[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi57[0]->value == 57 &&
                                $pcmi->items->pcmi_white->pcmi57[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;Yes
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi57[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi57[0]->value == 57 &&
                                $pcmi->items->pcmi_white->pcmi57[0]->date == $d
                            ) {
                                echo '&#x2610;';
                            } else {
                                echo '&#x2611;';
                            }
                            ?>
                            &nbsp;No
                            <br><br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi58[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcm58[0]->value == 58 &&
                                $pcmi->items->pcmi_white->pcm58[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Douleur d\'oreille<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi59[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi59[0]->value == 59 &&
                                $pcmi->items->pcmi_white->pcmi59[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Ecoulement d\'oreille depuis <u><b>
                                    <?php
                                    if (
                                        $pcmi->items->pcmi_white->pcmi60[0]->status != "deleted" &&
                                        $pcmi->items->pcmi_white->pcmi60[0]->pcmid == 60 &&
                                        $pcmi->items->pcmi_white->pcmi60[0]->date == $d
                                    ) {
                                        echo $pcmi->items->pcmi_white->pcmi60[0]->value;
                                    }
                                    ?>
                                </b></u>&nbsp;jours<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi61[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi61[0]->value == 61 &&
                                $pcmi->items->pcmi_white->pcmi61[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Douleur à la pression du tragus <br> <!--here-->
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi62[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi62[0]->value == 62 &&
                                $pcmi->items->pcmi_white->pcmi62[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Gonflement douloureux derrière l\'oreille <br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi63[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi63[0]->value == 63 &&
                                $pcmi->items->pcmi_white->pcmi63[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Mastoïdïte <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi64[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi64[0]->value == 64 &&
                                $pcmi->items->pcmi_white->pcmi64[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Infection Aigue de l\'oreille <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi65[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi65[0]->value == 65 &&
                                $pcmi->items->pcmi_white->pcmi65[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Infection chronique de l\'oreille <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi66[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi66[0]->value == 66 &&
                                $pcmi->items->pcmi_white->pcmi66[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Pas d\'infection d\'oreille <br>
                        </td>
                        <td>&nbsp;
                            Pâleur palmaire<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi50[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi67[0]->value == 67 &&
                                $pcmi->items->pcmi_white->pcmi67[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Sévère<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi68[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi68[0]->value == 68 &&
                                $pcmi->items->pcmi_white->pcmi68[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Légère <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi69[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi69[0]->value == 69 &&
                                $pcmi->items->pcmi_white->pcmi69[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Absente (Pas de pâleur) <br>
                            <br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi70[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi70[0]->value == 70 &&
                                $pcmi->items->pcmi_white->pcmi70[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Anémie sévère<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi71[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi71[0]->value == 71 &&
                                $pcmi->items->pcmi_white->pcmi71[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Anémie Légère<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi72[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi72[0]->value == 72 &&
                                $pcmi->items->pcmi_white->pcmi72[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Pas d\'anémie<br>
                        </td>
                        <td>
                            Œdème des deux pieds? <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi73[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi73[0]->value == 73 &&
                                $pcmi->items->pcmi_white->pcmi73[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;Yes
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi73[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi73[0]->value == 73 &&
                                $pcmi->items->pcmi_white->pcmi73[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;No

                            <br>
                            Signe de gravite? <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi74[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi74[0]->value == 74 &&
                                $pcmi->items->pcmi_white->pcmi74[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;Yes
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi74[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi74[0]->value == 74 &&
                                $pcmi->items->pcmi_white->pcmi74[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;No

                            <br>
                            MUAC (en mm) <u><b>
                                    <?php
                                    if (
                                        $pcmi->items->pcmi_white->pcmi75[0]->status != "deleted" &&
                                        $pcmi->items->pcmi_white->pcmi75[0]->pcmid == 75 &&
                                        $pcmi->items->pcmi_white->pcmi75[0]->date == $d
                                    ) {
                                        echo $pcmi->items->pcmi_white->pcmi75[0]->value;
                                    }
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
                                        if (
                                            $pcmi->items->pcmi_white->pcmi76[0]->status != "deleted" &&
                                            $pcmi->items->pcmi_white->pcmi76[0]->value == 76 &&
                                            $pcmi->items->pcmi_white->pcmi76[0]->date == $d
                                        ) {
                                            echo '&#x2611;';
                                        } else {
                                            echo '&#x2610;';
                                        }
                                        ?> &nbsp;
                                    </th>
                                    <th style="text-align: center;">
                                        <?php
                                        if (
                                            $pcmi->items->pcmi_white->pcmi77[0]->status != "deleted" &&
                                            $pcmi->items->pcmi_white->pcmi77[0]->value == 77 &&
                                            $pcmi->items->pcmi_white->pcmi77[0]->date == $d
                                        ) {
                                            echo '&#x2611;';
                                        } else {
                                            echo '&#x2610;';
                                        }
                                        ?> &nbsp;
                                    </th>
                                    <th style="text-align: center;">
                                        <?php
                                        if (
                                            $pcmi->items->pcmi_white->pcmi78[0]->status != "deleted" &&
                                            $pcmi->items->pcmi_white->pcmi78[0]->value == 78 &&
                                            $pcmi->items->pcmi_white->pcmi78[0]->date == $d
                                        ) {
                                            echo '&#x2611;';
                                        } else {
                                            echo '&#x2610;';
                                        }
                                        ?> &nbsp;
                                    </th>
                                </tr>
                                <tr>
                                    <th style="text-align: left;">&nbsp;Entre -2 et -3</th>
                                    <th style="text-align: center;">
                                        <?php
                                        if (
                                            $pcmi->items->pcmi_white->pcmi79[0]->status != "deleted" &&
                                            $pcmi->items->pcmi_white->pcmi79[0]->value == 79 &&
                                            $pcmi->items->pcmi_white->pcmi79[0]->date == $d
                                        ) {
                                            echo '&#x2611;';
                                        } else {
                                            echo '&#x2610;';
                                        }
                                        ?> &nbsp;
                                    </th>
                                    <th style="text-align: center;">
                                        <?php
                                        if (
                                            $pcmi->items->pcmi_white->pcmi80[0]->status != "deleted" &&
                                            $pcmi->items->pcmi_white->pcmi80[0]->value == 80 &&
                                            $pcmi->items->pcmi_white->pcmi80[0]->date == $d
                                        ) {
                                            echo '&#x2611;';
                                        } else {
                                            echo '&#x2610;';
                                        }
                                        ?> &nbsp;
                                    </th>
                                    <th style="text-align: center;">
                                        <?php
                                        if (
                                            $pcmi->items->pcmi_white->pcmi81[0]->status != "deleted" &&
                                            $pcmi->items->pcmi_white->pcmi81[0]->value == 81 &&
                                            $pcmi->items->pcmi_white->pcmi81[0]->date == $d
                                        ) {
                                            echo '&#x2611;';
                                        } else {
                                            echo '&#x2610;';
                                        }
                                        ?> &nbsp;
                                    </th>
                                </tr>
                                <tr>
                                    <th style="text-align: left;">&nbsp;> -2</th>
                                    <th style="text-align: center;">
                                        <?php
                                        if (
                                            $pcmi->items->pcmi_white->pcmi82[0]->status != "deleted" &&
                                            $pcmi->items->pcmi_white->pcmi82[0]->value == 82 &&
                                            $pcmi->items->pcmi_white->pcmi82[0]->date == $d
                                        ) {
                                            echo '&#x2611;';
                                        } else {
                                            echo '&#x2610;';
                                        }
                                        ?> &nbsp;
                                    </th>
                                    <th style="text-align: center;">
                                        <?php
                                        if (
                                            $pcmi->items->pcmi_white->pcmi83[0]->status != "deleted" &&
                                            $pcmi->items->pcmi_white->pcmi83[0]->value == 83 &&
                                            $pcmi->items->pcmi_white->pcmi83[0]->date == $d
                                        ) {
                                            echo '&#x2611;';
                                        } else {
                                            echo '&#x2610;';
                                        }
                                        ?> &nbsp;
                                    </th>
                                    <th style="text-align: center;">
                                        <?php
                                        if (
                                            $pcmi->items->pcmi_white->pcmi84[0]->status != "deleted" &&
                                            $pcmi->items->pcmi_white->pcmi84[0]->value == 84 &&
                                            $pcmi->items->pcmi_white->pcmi84[0]->date == $d
                                        ) {
                                            echo '&#x2611;';
                                        } else {
                                            echo '&#x2610;';
                                        }
                                        ?> &nbsp;
                                    </th>
                                </tr>
                            </table>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi85[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi85[0]->value == 85 &&
                                $pcmi->items->pcmi_white->pcmi85[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Malnutrition Aigue sévère avec complication<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi86[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi86[0]->value == 86 &&
                                $pcmi->items->pcmi_white->pcmi86[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Malnutrition Aigue modérée avec complication<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi87[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi87[0]->value == 87 &&
                                $pcmi->items->pcmi_white->pcmi87[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Malnutrition Aigue sévère sans complication<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi88[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi88[0]->value == 88 &&
                                $pcmi->items->pcmi_white->pcmi88[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Malnutrition Aigue modérée sans complication<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi89[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi89[0]->value == 89 &&
                                $pcmi->items->pcmi_white->pcmi89[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Malnutrition chronique sévère<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi90[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi90[0]->value == 90 &&
                                $pcmi->items->pcmi_white->pcmi90[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Malnutrition chronique modérée<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi91[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi91[0]->value == 91 &&
                                $pcmi->items->pcmi_white->pcmi91[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp; Pas de Malnutrition
                        </td>
                        <td>
                            &nbsp;- Sérologie de l'enfant:
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi92[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi92[0]->value == 92 &&
                                $pcmi->items->pcmi_white->pcmi92[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;(+), &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi93[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi93[0]->value == 93 &&
                                $pcmi->items->pcmi_white->pcmi93[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;(-), &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi94[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi94[0]->value == 94 &&
                                $pcmi->items->pcmi_white->pcmi94[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Non disponible <br>
                            Si positif, enfant à 9 mois?
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi96[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi96[0]->value == 96 &&
                                $pcmi->items->pcmi_white->pcmi96[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;Yes
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi96[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi96[0]->value == 96 &&
                                $pcmi->items->pcmi_white->pcmi96[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;No
                            <br>
                            Si positif, enfant à 24 mois?
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi96[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi96[0]->value == 96 &&
                                $pcmi->items->pcmi_white->pcmi96[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;Yes
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi96[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi96[0]->value == 96 &&
                                $pcmi->items->pcmi_white->pcmi96[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;No
                            <br>
                            - PCR à 6 semaines:
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi97[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi97[0]->value == 97 &&
                                $pcmi->items->pcmi_white->pcmi97[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;(+),&nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi98[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi98[0]->value == 98 &&
                                $pcmi->items->pcmi_white->pcmi98[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;(-),&nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi99[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi99[0]->value == 99 &&
                                $pcmi->items->pcmi_white->pcmi99[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Non disponible <br>- PCR de confirmation:
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi100[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi100[0]->value == 100 &&
                                $pcmi->items->pcmi_white->pcmi100[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;(+),&nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi101[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi101[0]->value == 101 &&
                                $pcmi->items->pcmi_white->pcmi101[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;(-),
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi102[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi102[0]->value == 102 &&
                                $pcmi->items->pcmi_white->pcmi102[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> Non disponible <br>
                            - Sérologie de la mère:
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi103[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi103[0]->value == 103 &&
                                $pcmi->items->pcmi_white->pcmi103[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;(+),&nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi104[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi104[0]->value == 104 &&
                                $pcmi->items->pcmi_white->pcmi104[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;(-), <?php
                                    if (
                                        $pcmi->items->pcmi_white->pcmi104[0]->status != "deleted" &&
                                        $pcmi->items->pcmi_white->pcmi105[0]->value == 105 &&
                                        $pcmi->items->pcmi_white->pcmi105[0]->date == $d
                                    ) {
                                        echo '&#x2611;';
                                    } else {
                                        echo '&#x2610;';
                                    }
                                    ?> Non disponible <br>
                            - Sérologie du père:
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi106[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi106[0]->value == 106 &&
                                $pcmi->items->pcmi_white->pcmi106[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;(+),&nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi107[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi107[0]->value == 107 &&
                                $pcmi->items->pcmi_white->pcmi107[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;(-),&nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi108[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi108[0]->value == 108 &&
                                $pcmi->items->pcmi_white->pcmi108[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Non disponible
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                            <br><br><br><br><br><br>
                            <!-- <b>Rechercher les signes du VIH symptomatique</b><br>
                    <?php
                    if (
                        $pcmi->items->pcmi_white->pcmi108[0]->status != "deleted" &&
                        $pcmi->items->pcmi_white->pcmi109[0]->value == 109 &&
                        $pcmi->items->pcmi_white->pcmi109[0]->date == $d
                    ) {
                        echo '&#x2611;';
                    } else {
                        echo '&#x2610;';
                    }
                    ?> 
                    &nbsp;Pneumonie actuelle<br>
                    <?php
                    if (
                        $pcmi->items->pcmi_white->pcmi110[0]->status != "deleted" &&
                        $pcmi->items->pcmi_white->pcmi110[0]->value == 110 &&
                        $pcmi->items->pcmi_white->pcmi110[0]->date == $d
                    ) {
                        echo '&#x2611;';
                    } else {
                        echo '&#x2610;';
                    }
                    ?> 
                    &nbsp;Diarrhée persistante actuelle ou dans les 3 deniers<br>
                    <?php
                    if (
                        $pcmi->items->pcmi_white->pcmi111[0]->status != "deleted" &&
                        $pcmi->items->pcmi_white->pcmi111[0]->value == 111 &&
                        $pcmi->items->pcmi_white->pcmi111[0]->date == $d
                    ) {
                        echo '&#x2611;';
                    } else {
                        echo '&#x2610;';
                    }
                    ?> 
                    &nbsp;Ecoulement d\'oreille actuel ou dans le passé<br>
                    <?php
                    if (
                        $pcmi->items->pcmi_white->pcmi112[0]->status != "deleted" &&
                        $pcmi->items->pcmi_white->pcmi112[0]->value == 112 &&
                        $pcmi->items->pcmi_white->pcmi112[0]->date == $d
                    ) {
                        echo '&#x2611;';
                    } else {
                        echo '&#x2610;';
                    }
                    ?> 
                    &nbsp;Malnutrition<br>
                    <?php
                    if (
                        $pcmi->items->pcmi_white->pcmi113[0]->status != "deleted" &&
                        $pcmi->items->pcmi_white->pcmi113[0]->value == 113 &&
                        $pcmi->items->pcmi_white->pcmi113[0]->date == $d
                    ) {
                        echo '&#x2611;';
                    } else {
                        echo '&#x2610;';
                    }
                    ?> 
                    &nbsp;Tuberculose<br>
                    <?php
                    if (
                        $pcmi->items->pcmi_white->pcmi114[0]->status != "deleted" &&
                        $pcmi->items->pcmi_white->pcmi114[0]->value == 114 &&
                        $pcmi->items->pcmi_white->pcmi114[0]->date == $d
                    ) {
                        echo '&#x2611;';
                    } else {
                        echo '&#x2610;';
                    }
                    ?> 
                    &nbsp;Ganglions sur deux aires ou plus<br>
                    <?php
                    if (
                        $pcmi->items->pcmi_white->pcmi115[0]->status != "deleted" &&
                        $pcmi->items->pcmi_white->pcmi115[0]->value == 115 &&
                        $pcmi->items->pcmi_white->pcmi115[0]->date == $d
                    ) {
                        echo '&#x2611;';
                    } else {
                        echo '&#x2610;';
                    }
                    ?> 
                    &nbsp;Muguet bucal<br>
                    <?php
                    if (
                        $pcmi->items->pcmi_white->pcmi116[0]->status != "deleted" &&
                        $pcmi->items->pcmi_white->pcmi116[0]->value == 116 &&
                        $pcmi->items->pcmi_white->pcmi116[0]->date == $d
                    ) {
                        echo '&#x2611;';
                    } else {
                        echo '&#x2610;';
                    }
                    ?> 
                    &nbsp;Gonflement des parotides -->
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi117[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi117[0]->value == 117 &&
                                $pcmi->items->pcmi_white->pcmi117[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;Infection VIH confirmée<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi118[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi118[0]->value == 118 &&
                                $pcmi->items->pcmi_white->pcmi118[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;Infection VIH Possible et/ou exposition au VIH<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi217[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi217[0]->value == 217 &&
                                $pcmi->items->pcmi_white->pcmi217[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;Infection VIH Probable<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi119[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi119[0]->value == 119 &&
                                $pcmi->items->pcmi_white->pcmi119[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;Pas d'infection à VIH
                        </td>
                        <td>
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi120[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi120[0]->value == 120 &&
                                $pcmi->items->pcmi_white->pcmi120[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Contact avec TPB+<br>
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi121[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi121[0]->value == 121 &&
                                $pcmi->items->pcmi_white->pcmi121[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;Toux depuis 14 jours ou plus<br>
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi122[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi122[0]->value == 122 &&
                                $pcmi->items->pcmi_white->pcmi122[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;Fièvre depuis 14 jours ou plus<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi123[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi123[0]->value == 123 &&
                                $pcmi->items->pcmi_white->pcmi123[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Perte de poids ou de gain ponderale<br>
                            <b>->Risque de TB:&nbsp;</b>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi124[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi124[0]->value == 124 &&
                                $pcmi->items->pcmi_white->pcmi124[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Haut
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi124[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi124[0]->value == 124 &&
                                $pcmi->items->pcmi_white->pcmi124[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Faible
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi125[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi125[0]->value == 125 &&
                                $pcmi->items->pcmi_white->pcmi125[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Toux depuis 14 jours ou plus malgré traitement<br>
                            Amoxicilline pdt 5 jrs<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi126[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi126[0]->value == 126 &&
                                $pcmi->items->pcmi_white->pcmi126[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;Fièvre depuis 14 jours ou plus malgré le traitement<br>
                            Amoxy pdt 5 jrs, GE(-) et absence d\'autres causes<br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                            - Microscopie, Culture ou Genexpert:
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi127[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi127[0]->value == 127 &&
                                $pcmi->items->pcmi_white->pcmi127[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> <br>
                            - RX Thorax Suggestive:
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi128[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi128[0]->value == 128 &&
                                $pcmi->items->pcmi_white->pcmi128[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;(+),&nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi129[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi129[0]->value == 129 &&
                                $pcmi->items->pcmi_white->pcmi129[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;(-),&nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi130[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi130[0]->value == 130 &&
                                $pcmi->items->pcmi_white->pcmi130[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Non dispo <br>
                            - IDR &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi131[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi131[0]->value == 131 &&
                                $pcmi->items->pcmi_white->pcmi131[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;(+),&nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi132[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi132[0]->value == 132 &&
                                $pcmi->items->pcmi_white->pcmi132[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;(-),&nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi133[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi133[0]->value == 133 &&
                                $pcmi->items->pcmi_white->pcmi133[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Non disponible <br>
                            - Sérologie VIH &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi135[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi135[0]->value == 135 &&
                                $pcmi->items->pcmi_white->pcmi135[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;(+),&nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi136[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi136[0]->value == 136 &&
                                $pcmi->items->pcmi_white->pcmi136[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;(-),&nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi134[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi134[0]->value == 134 &&
                                $pcmi->items->pcmi_white->pcmi134[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Non disponible
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi137[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi137[0]->value == 137 &&
                                $pcmi->items->pcmi_white->pcmi137[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;TB Pulmonaire Bactériologiquement confirmé<br>
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi138[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi138[0]->value == 138 &&
                                $pcmi->items->pcmi_white->pcmi138[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;TB Pulmonaire Cliniquement Diagnostiqué<br>
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi139[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi139[0]->value == 139 &&
                                $pcmi->items->pcmi_white->pcmi139[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Exposition à la TB<br>
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi140[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi140[0]->value == 140 &&
                                $pcmi->items->pcmi_white->pcmi140[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;TB Possible<br>
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi141[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi141[0]->value == 141 &&
                                $pcmi->items->pcmi_white->pcmi141[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;TB peu Probable
                        </td>
                        <td>
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi142[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi142[0]->value == 142 &&
                                $pcmi->items->pcmi_white->pcmi142[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;BCG<br>
                            - Polio:<br>
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi143[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi143[0]->value == 143 &&
                                $pcmi->items->pcmi_white->pcmi143[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;0 &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi144[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi144[0]->value == 144 &&
                                $pcmi->items->pcmi_white->pcmi144[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;1 &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi145[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi145[0]->value == 145 &&
                                $pcmi->items->pcmi_white->pcmi145[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;2 &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi146[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi146[0]->value == 146 &&
                                $pcmi->items->pcmi_white->pcmi146[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;3 +IPV<br>
                            - Pentavalent:<br>
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi147[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi147[0]->value == 147 &&
                                $pcmi->items->pcmi_white->pcmi147[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;1 &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi148[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi148[0]->value == 148 &&
                                $pcmi->items->pcmi_white->pcmi148[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;2 &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi149[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi149[0]->value == 149 &&
                                $pcmi->items->pcmi_white->pcmi149[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;3<br>
                            - Rotavirus:<br>
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi150[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi150[0]->value == 150 &&
                                $pcmi->items->pcmi_white->pcmi150[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; 1 &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi151[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi151[0]->value == 151 &&
                                $pcmi->items->pcmi_white->pcmi151[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;2<br>
                            - PCV:<br>
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi152[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi152[0]->value == 152 &&
                                $pcmi->items->pcmi_white->pcmi152[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; 1 &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi153[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi153[0]->value == 153 &&
                                $pcmi->items->pcmi_white->pcmi153[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;2 &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi154[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi154[0]->value == 154 &&
                                $pcmi->items->pcmi_white->pcmi154[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; 3<br>
                            - Anti Rougeole et Rubéole:<br>
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi155[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi155[0]->value == 155 &&
                                $pcmi->items->pcmi_white->pcmi155[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;9 mois &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi156[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi156[0]->value == 156 &&
                                $pcmi->items->pcmi_white->pcmi156[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;15 mois<br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi157[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi157[0]->value == 157 &&
                                $pcmi->items->pcmi_white->pcmi157[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Vaccins à administrer ce jour:<br>&nbsp;<u><b>
                                    <?php
                                    if (
                                        $pcmi->items->pcmi_white->pcmi158[0]->status != "deleted" &&
                                        $pcmi->items->pcmi_white->pcmi158[0]->pcmid == 158 &&
                                        $pcmi->items->pcmi_white->pcmi158[0]->date == $d
                                    ) {
                                        echo $pcmi->items->pcmi_white->pcmi158[0]->value;
                                    }
                                    ?>
                                </b></u>&nbsp;
                        </td>
                        <td>
                            -Enfant age de 6 derniers mois ou plus?<br><br>
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi161[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi161[0]->value == 161 &&
                                $pcmi->items->pcmi_white->pcmi161[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Oui &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi164[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi164[0]->value == 164 &&
                                $pcmi->items->pcmi_white->pcmi164[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;No &nbsp; <br><br>
                            -Vit A reçu au cours <br><br> des 6 derniers mois<br><br>
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi159[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi159[0]->value == 159 &&
                                $pcmi->items->pcmi_white->pcmi159[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Oui &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi160[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi160[0]->value == 160 &&
                                $pcmi->items->pcmi_white->pcmi160[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;No &nbsp;<br><br>
                            <!-- &nbsp;<?= $pcmi->infection161 ?>&nbsp;N/A<br><br> -->
                            - Mebendazole/ Albendazole<br> reçu au cours<br><br> des 6 derniers mois<br><br>
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi162[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi162[0]->value == 162 &&
                                $pcmi->items->pcmi_white->pcmi162[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Oui &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi163[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi163[0]->value == 163 &&
                                $pcmi->items->pcmi_white->pcmi163[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;No &nbsp;
                            <!-- &nbsp;<?= $pcmi->infection164 ?>&nbsp;N/A<br><br><br><br><br><br><br><br> -->
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi165[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi165[0]->value == 165 &&
                                $pcmi->items->pcmi_white->pcmi165[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;Vitamine A à administrer ce jour:<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi166[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi166[0]->pcmid == 166 &&
                                $pcmi->items->pcmi_white->pcmi166[0]->date == $d
                            ) {
                                echo $pcmi->items->pcmi_white->pcmi166[0]->value;
                            }
                            ?><br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi167[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi167[0]->value == 167 &&
                                $pcmi->items->pcmi_white->pcmi167[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Déparasitage à administrer <br>ce jour:&nbsp;<u><b><br>
                                    <?php
                                    if (
                                        $pcmi->items->pcmi_white->pcmi1168[0]->status != "deleted" &&
                                        $pcmi->items->pcmi_white->pcmi168[0]->pcmid == 168 &&
                                        $pcmi->items->pcmi_white->pcmi168[0]->date == $d
                                    ) {
                                        echo $pcmi->items->pcmi_white->pcmi168[0]->value;
                                    }
                                    ?>
                            </u></b>&nbsp;<br>
                        </td>

                        <td>
                            -Allaitement au sein:
                            <br>&nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi169[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi169[0]->value == 169 &&
                                $pcmi->items->pcmi_white->pcmi169[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>&nbsp; OUI&nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi169[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi169[0]->value == 169 &&
                                $pcmi->items->pcmi_white->pcmi169[0]->date == $d
                            ) {
                                echo '&#x2610;';
                            } else {
                                echo '&#x2611;';
                            }
                            ?>&nbsp; NON
                            <br>
                            Si oui, la nuit?
                            <br>&nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi170[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi170[0]->value == 170 &&
                                $pcmi->items->pcmi_white->pcmi170[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>&nbsp; OUI&nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi170[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi170[0]->value == 170 &&
                                $pcmi->items->pcmi_white->pcmi170[0]->date == $d
                            ) {
                                echo '&#x2610;';
                            } else {
                                echo '&#x2611;';
                            }
                            ?>&nbsp; NON
                            <br>
                            Nbre de fois en 24h:<u><b>&nbsp;
                                    <?php
                                    if (
                                        $pcmi->items->pcmi_white->pcmi171[0]->status != "deleted" &&
                                        $pcmi->items->pcmi_white->pcmi171[0]->pcmid == 171 &&
                                        $pcmi->items->pcmi_white->pcmi171[0]->date == $d
                                    ) {
                                        echo $pcmi->items->pcmi_white->pcmi171[0]->value;
                                    }
                                    ?>
                                </b></u><br>
                            - Autres aliments et liquides:<br>
                            &nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi172[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi172[0]->value == 172 &&
                                $pcmi->items->pcmi_white->pcmi172[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>&nbsp; OUI&nbsp;
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi172[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi172[0]->value == 172 &&
                                $pcmi->items->pcmi_white->pcmi172[0]->date == $d
                            ) {
                                echo '&#x2610;';
                            } else {
                                echo '&#x2611;';
                            }
                            ?>&nbsp; NON
                            <br> -Si oui lesquels?
                            <u><b>&nbsp;
                                    <?php
                                    if (
                                        $pcmi->items->pcmi_white->pcmi173[0]->status != "deleted" &&
                                        $pcmi->items->pcmi_white->pcmi173[0]->pcmid == 173 &&
                                        $pcmi->items->pcmi_white->pcmi173[0]->date == $d
                                    ) {
                                        echo $pcmi->items->pcmi_white->pcmi173[0]->value;
                                    }
                                    ?>
                                </b></u><br>
                            Nbre de fois en 24h:<u><b>&nbsp;
                                    <?php
                                    if (
                                        $pcmi->items->pcmi_white->pcmi174[0]->status != "deleted" &&
                                        $pcmi->items->pcmi_white->pcmi174[0]->pcmid == 174 &&
                                        $pcmi->items->pcmi_white->pcmi174[0]->date == $d
                                    ) {
                                        echo $pcmi->items->pcmi_white->pcmi174[0]->value;
                                    }
                                    ?>
                                </b></u><br>
                            - Si malnutrition, quantité<br> par repas<u><b>&nbsp;
                                    <?php
                                    if (
                                        $pcmi->items->pcmi_white->pcmi174[0]->status != "deleted" &&
                                        $pcmi->items->pcmi_white->pcmi175[0]->pcmid == 175 &&
                                        $pcmi->items->pcmi_white->pcmi175[0]->date == $d
                                    ) {
                                        echo $pcmi->items->pcmi_white->pcmi175[0]->value;
                                    }
                                    ?>
                                </b></u><br>
                            - Qui fait manger l'enfant?<u><b>&nbsp;
                                    <?php
                                    if (
                                        $pcmi->items->pcmi_white->pcmi176[0]->status != "deleted" &&
                                        $pcmi->items->pcmi_white->pcmi176[0]->pcmid == 176 &&
                                        $pcmi->items->pcmi_white->pcmi176[0]->date == $d
                                    ) {
                                        echo $pcmi->items->pcmi_white->pcmi176[0]->value;
                                    }
                                    ?>
                                </b></u><br>
                            -Comment?
                            <u><b>&nbsp;
                                    <?php
                                    if (
                                        $pcmi->items->pcmi_white->pcmi177[0]->status != "deleted" &&
                                        $pcmi->items->pcmi_white->pcmi177[0]->pcmid == 177 &&
                                        $pcmi->items->pcmi_white->pcmi177[0]->date == $d
                                    ) {
                                        echo $pcmi->items->pcmi_white->pcmi177[0]->value;
                                    }
                                    ?>
                                </b></u><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi178[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi178[0]->value == 178 &&
                                $pcmi->items->pcmi_white->pcmi178[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Problème d\'alimentation<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi179[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi179[0]->value == 179 &&
                                $pcmi->items->pcmi_white->pcmi179[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Pas de Problème d\'alimentation
                        </td>
                        <td>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi180[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi180[0]->value == 180 &&
                                $pcmi->items->pcmi_white->pcmi180[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Eruption cutanée<br> non spécifique<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi395[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi395[0]->value == 395 &&
                                $pcmi->items->pcmi_white->pcmi395[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Infection cutanée Gale<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi181[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi181[0]->value == 181 &&
                                $pcmi->items->pcmi_white->pcmi181[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Infections cutanées Mycoses<br> Superficielles<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi182[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi182[0]->value == 182 &&
                                $pcmi->items->pcmi_white->pcmi182[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Infections cutanées autres<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi183[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi183[0]->value == 183 &&
                                $pcmi->items->pcmi_white->pcmi183[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Parassitoses intestinales<br> Méningite presumee<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi184[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi184[0]->value == 184 &&
                                $pcmi->items->pcmi_white->pcmi184[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Infections des dents et des<br> gencives<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi185[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi185[0]->value == 185 &&
                                $pcmi->items->pcmi_white->pcmi185[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Infections des voies urinaires<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi186[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi186[0]->value == 186 &&
                                $pcmi->items->pcmi_white->pcmi186[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Intoxications alimentaires<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi1187[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi187[0]->value == 187 &&
                                $pcmi->items->pcmi_white->pcmi187[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Fractures<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi188[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi188[0]->value == 188 &&
                                $pcmi->items->pcmi_white->pcmi188[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Traumatismes physiques,<br>autres que les Fractures<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi189[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi189[0]->value == 189 &&
                                $pcmi->items->pcmi_white->pcmi189[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Autre problemes & préciser<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi189[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi189[0]->pcmid == 189 &&
                                $pcmi->items->pcmi_white->pcmi189[0]->date == $d
                            ) {
                                echo $pcmi->items->pcmi_white->pcmi189[0]->value;
                            }
                            ?>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            <?php
                            $t = 0;
                            foreach ($pcmi->items->laboratoire as $lab) {
                                $t++;
                                echo $t . '- ' . $lab->lab_item . '<hr style=" border:1px solid #EFEFEF;">&nbsp;';
                            }
                            ?>
                        </td>
                        <td>
                            <?php
                            $t = 0;
                            foreach ($pcmi->items->medicines as $med) {
                                if ($med->med_order_id != null) {
                                    $t++;
                                    echo $t . '- ' . $med->med_item . ' (<b style="color:red;">' . $med->posologie . '</b>)<hr style=" border:1px solid #EFEFEF;">&nbsp;';
                                }
                                // else {
                                //     $t++;
                                //     echo $t.'- '.$med->med_item.' (<b style="color:red;">Stock Out</b>)<hr>&nbsp;';
                                // }
                            }
                            ?>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            <?php
                            $t = 0;
                            foreach ($pcmi->items->laboratoire as $lab) {
                                $t++;
                                if ($lab->result == 1) {
                                    $result = 'Positive';
                                    echo $t . '- ' . '<b style="color:red;">' . $result . '</b>&nbsp;(<b style="color:#09F;">' . $lab->comment . '</b>)<hr  style=" border:1px solid #EFEFEF;">&nbsp;';
                                } elseif ($lab->result == 3) {
                                    $result = 'Negative';
                                    echo $t . '- ' . '<b style="color:green;">' . $result . '</b>&nbsp;(<b style="color:#09F;">' . $lab->comment . '</b>)<hr  style=" border:1px solid #EFEFEF;">&nbsp;';
                                } else {
                                    echo $t . '- ';
                                    if ($lab->lab_item == "GS Rhesus") {
                                        $result1 = $lab->result;
                                        echo '<b style="color:salmon;">';
                                    } else {
                                        $result1 = '';
                                        echo '<b style="color:salmon;">';
                                    }
                                    echo $result1 . '</b>&nbsp;(<b style="color:#09F;">' . $lab->comment . '</b>)<hr style=" border:1px solid #EFEFEF;">&nbsp;';
                                }
                            }
                            ?>
                        </td>
                        <td>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi190[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi190[0]->value == 190 &&
                                $pcmi->items->pcmi_white->pcmi190[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;Allaitement<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi191[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi191[0]->value == 191 &&
                                $pcmi->items->pcmi_white->pcmi191[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;Chauffer l'enfant<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi192[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi192[0]->value == 192 &&
                                $pcmi->items->pcmi_white->pcmi192[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;Espacement des naissances<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi193[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi193[0]->value == 193 &&
                                $pcmi->items->pcmi_white->pcmi193[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;Alimentation<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi194[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi194[0]->value == 194 &&
                                $pcmi->items->pcmi_white->pcmi194[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            &nbsp;Position au sein <br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi195[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi397[0]->value == 397 &&
                                $pcmi->items->pcmi_white->pcmi397[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>
                            Traitement à domicile
                            <br><br>
                            Quand revenir:
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi398[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi398[0]->pcmid == 398 &&
                                $pcmi->items->pcmi_white->pcmi398[0]->date == $d
                            ) {
                                echo $pcmi->items->pcmi_white->pcmi398[0]->value;
                            }
                            ?>
                            <br><br> <br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                        </td>
                        <td>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi195[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi195[0]->value == 195 &&
                                $pcmi->items->pcmi_white->pcmi195[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Est incapable de<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi196[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi196[0]->value == 196 &&
                                $pcmi->items->pcmi_white->pcmi196[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Devient plus malade<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi197[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi197[0]->value == 197 &&
                                $pcmi->items->pcmi_white->pcmi197[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Dèveloppe de la<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi198[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi198[0]->value == 198 &&
                                $pcmi->items->pcmi_white->pcmi198[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Respiration rapid<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi199[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi199[0]->value == 199 &&
                                $pcmi->items->pcmi_white->pcmi199[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Respiration difficile<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi200[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi200[0]->value == 200 &&
                                $pcmi->items->pcmi_white->pcmi200[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Sang dans les selles<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi201[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi201[0]->value == 201 &&
                                $pcmi->items->pcmi_white->pcmi201[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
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
                                    if (
                                        $pcmi->items->pcmi_white->pcmi203[0]->status != "deleted" &&
                                        $pcmi->items->pcmi_white->pcmi203[0]->pcmid == 203 &&
                                        $pcmi->items->pcmi_white->pcmi203[0]->date == $d
                                    ) {
                                        echo $pcmi->items->pcmi_white->pcmi203[0]->value;
                                    }
                                    ?> </b></u><br><br>
                            <b>-Résultat:<br>&nbsp;</b><br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi204[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi204[0]->value == 204 &&
                                $pcmi->items->pcmi_white->pcmi204[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Amélioré<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi205[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi205[0]->value == 205 &&
                                $pcmi->items->pcmi_white->pcmi205[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Détérioré<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi206[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi206[0]->value == 206 &&
                                $pcmi->items->pcmi_white->pcmi206[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Stationnaire<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi207[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi207[0]->value == 207 &&
                                $pcmi->items->pcmi_white->pcmi207[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Non documenté<br>
                            <?php
                            if (
                                $pcmi->items->pcmi_white->pcmi208[0]->status != "deleted" &&
                                $pcmi->items->pcmi_white->pcmi208[0]->value == 208 &&
                                $pcmi->items->pcmi_white->pcmi208[0]->date == $d
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Décédé<br>
                            <b>-Conduite à tenir:</b><br>
                            <u><b>&nbsp;
                                    <?php
                                    if (
                                        $pcmi->items->pcmi_white->pcmi209[0]->status != "deleted" &&
                                        $pcmi->items->pcmi_white->pcmi209[0]->pcmid == 209 &&
                                        $pcmi->items->pcmi_white->pcmi209[0]->date == $d
                                    ) {
                                        echo $pcmi->items->pcmi_white->pcmi209[0]->value;
                                    }
                                    ?> &nbsp;</b></u>
                        </td>
                        <td><?= $pcmi->fullname . '<br><br>' . $pcmi->signature ?></td>
                    </tr>
            <?php endif;
            endforeach; ?>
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