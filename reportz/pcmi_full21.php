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
    // include __DIR__ . '/periode.php';   
    $periode = $_POST['periode'];
    // echo $periode;      
    ?>
    <center>
        <h3>REGISTRE DES ENFANTS AGE DE 2 MOIS ET PLUS<?php echo ' / Mois: ' . $periode ?></h3>
    </center>

    <div style="background-color:whitesmoke; width:max-content;">
        <hr>
        <form action="export_pcmi.php" method="post">
            <input type="text" class="search-btn" id="myInput" onkeyup='tableSearch()' placeholder="search client by code">
            <input type="text" class="search-btn" id="myName" onkeyup='tableSearch2()' placeholder="search client by Name">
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
                <th scope="col" rowspan="3" style="width:300px ;">Plaintes actuelles</th>
                <th scope="col" rowspan="2" colspan="12">EVALUATION (Cochez le signe présent, écriver si nécessaire) et CLASSIFICATION</th>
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
            // $date=$_GET['date'];  $periode=$_GET['period'];
            $clt = json_decode(file_get_contents('../../database/pcmi.json'));
            // $users = json_decode(file_get_contents('../../database/users.json'));
            $i = 0;
            foreach ($clt as $pcmi):
                foreach ($pcmi->items->informations as $info): endforeach;
                if ($info->From == "PCMI") {
                    if ($pcmi->period == $periode) {
                        $d = $pcmi->date;
                        $i++;
            ?>


                        <tr>
                            <td colspan="11" style="background: #EFEFEF;"></td>
                            <td colspan="2" style="text-align:center ;">
                                <?php
                                // if($pcmi->items->pcmi_white->jpcm32[0]->pcmid == 32 && $pcmi->items->pcmi_white->jpcm32[0]->date == $d){echo '&#x2611;';}else{echo '&#x2610;';}                                                
                                if ($pcmi->items->pcmi_white->pcmi32[0]->pcmid  == 32) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> YES
                                &nbsp;&nbsp;
                                <u><b>
                                        <?php
                                        // if($pcmi->items->pcmi_white->j33[0]->pcmid == 33 && $pcmi->items->pcmi_white->j33[0]->date == $d){echo $pcmi->items->pcmi_white->j33[0]->value;}                        
                                        if ($pcmi->items->pcmi_white->pcmi33[0]->pcmid == 33) {
                                            echo $pcmi->items->pcmi_white->pcmi33[0]->value;
                                        }
                                        ?>
                                    </b></u> Jours &nbsp;&nbsp;
                                <?php
                                // if($pcmi->items->pcmi_white->jpcm32[0]->pcmid == 32 && $pcmi->items->pcmi_white->jpcm32[0]->date == $d){echo '&#x2611;';}else{echo '&#x2610;';}                        
                                if ($pcmi->items->pcmi_white->pcmi32[0]->pcmid  == 32) {
                                    echo '&#x2610;';
                                } else {
                                    echo '&#x2611;';
                                }
                                ?> NO
                            </td>
                            <td colspan="15" style="background: #EFEFEF;"></td>
                        </tr>

                        <tr>
                            <td style="text-align: center;"><?= $pcmi->date . '<br><hr>' . $i ?></td>
                            <td style="text-align: center;"><?= $pcmi->client_id ?></td>
                            <td style="text-align: center;"><?= strtoupper($pcmi->bene) . '<br>&nbsp;<hr><br>' . strtoupper($pcmi->chef) . '<br>&nbsp;<hr><br>' . strtoupper($pcmi->sector) . ' / ' . strtoupper($pcmi->village) ?></td>
                            <td style="text-align: center;"><?= $pcmi->age . '<br>&nbsp;<hr><br>' . $pcmi->sex ?></td>
                            <td style="text-align: center;">
                                <?php
                                // if($pcmi->items->pcmi_white->j210[0]->pcmid == 210 && $pcmi->items->pcmi_white->j210[0]->date == $d){echo $pcmi->items->pcmi_white->j210[0]->value;}else{echo '-';}
                                foreach ($pcmi->items->pcmi_white as $poids) :
                                    if ($poids->pcmi210[0]->pcmid == 210) {
                                        echo $poids->pcmi210[0]->value;
                                    }
                                endforeach;
                                ?>
                                &nbsp;Kg<br>
                                <hr>
                                <?php
                                foreach ($pcmi->items->pcmi_white as $taille) :
                                    if ($taille[0]->pcmid == 211) {
                                        echo $taille[0]->value;
                                    }
                                endforeach;
                                ?>
                                &nbsp;cm<br>
                                <hr>
                                <?php
                                foreach ($pcmi->items->pcmi_white as $Temperature) :
                                    if ($Temperature[0]->pcmid == 212) {
                                        echo $Temperature[0]->value;
                                    }
                                endforeach;
                                ?>
                                &deg; C
                            </td>
                            <td style="text-align: center;">
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi214[0]->value == 214) {
                                    echo '&#x2714;';
                                } elseif ($pcmi->items->pcmi_white->pcmi214[0]->value != 213) {
                                    echo '&#x2714;';
                                }
                                ?>
                            </td>
                            <td style="text-align: center;">
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi213[0]->value == 213) {
                                    echo '&#x2714;';
                                }
                                ?>
                            </td>
                            <td style="text-align: center;">
                                <?php
                                foreach ($pcmi->items->pcmi_white as $Plaintes) :
                                    if ($Plaintes[0]->pcmid == 215) {
                                        echo strtoupper($Plaintes[0]->comment);
                                    }
                                endforeach;
                                ?>
                            </td>
                            <td>
                                <?php
                                //     if($item1[0]->pcmid == 1){echo '&#x2611;';}else{echo '&#x2610;';}                        
                                if ($pcmi->items->pcmi_white->pcmi1[0]->pcmid == 1) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                Incapable de boir<br> ou de prendre le sein <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi2[0]->pcmid == 2) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;Vomit tout <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi3[0]->pcmid == 3) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;Antécédents de convulsions au<br> cours de la maladie actuelle <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi4[0]->pcmid == 4) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;Léthargique/ inconcient <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi5[0]->pcmid == 5) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;Convulsions actuelles <br><br>
                                <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                                Signes de danger présent <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi6[0]->pcmid == 6) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> YES
                                &nbsp;&nbsp;&nbsp;&nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi6[0]->pcmid == 6) {
                                    echo '&#x2610;';
                                } else {
                                    echo '&#x2611;';
                                }
                                ?> NO
                            </td>
                            <td>
                                <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi7[0]->pcmid == 7) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> YES
                                &nbsp;&nbsp;&nbsp;&nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi7[0]->pcmid == 7) {
                                    echo '&#x2610;';
                                } else {
                                    echo '&#x2611;';
                                }
                                ?> NO
                                <br>
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                <u><b>
                                        <?php
                                        foreach ($pcmi->items->pcmi_white as $illk):
                                            if ($illk->pcmid == 8) {
                                                echo $illk->value;
                                            }
                                        endforeach;
                                        ?>
                                    </b></u> Jours &nbsp;&nbsp;
                                <br>
                                Respiration:
                                <u><b>
                                        <?php
                                        foreach ($pcmi->items->pcmi_white as $o):
                                            if ($o->pcmid == 9) {
                                                echo $o->value;
                                            }
                                        endforeach;
                                        ?>
                                    </b></u> /minute<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcm10i[0]->pcmid == 10) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Respiration rapide <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi11[0]->pcmid == 11) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Tirage sous-costal <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi12[0]->pcmid == 12) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Stridor <br><br><br><br>
                                <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi13[0]->pcmid == 13) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Pneumonie Grave<br> ou Maladie très grave <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi14[0]->pcmid == 14) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Pneumonie <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi15[0]->pcmid == 15) {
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
                                if ($pcmi->items->pcmi_white->pcmi16[0]->pcmid == 16) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> YES
                                &nbsp;&nbsp;&nbsp;&nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi16[0]->pcmid == 16) {
                                    echo '&#x2610;';
                                } else {
                                    echo '&#x2611;';
                                }
                                ?> NO
                                <br>
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                <u><b>
                                        <?php
                                        foreach ($pcmi->items->pcmi_white as $p):
                                            if ($p->pcmid == 216) {
                                                echo $p->value;
                                            }
                                        endforeach;
                                        ?>
                                    </b></u> Jours &nbsp;&nbsp;
                                <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi17[0]->pcmid == 17) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Diarrhée durant 14 jours <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi18[0]->pcmid == 18) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Sang dans les selles <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi19[0]->pcmid == 19) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Léthargique/ inconscient<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi20[0]->pcmid == 20) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Agité/ Irritable <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi21[0]->pcmid == 21) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Yeux enfoncés <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi22[0]->pcmid == 22) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Boit avidement<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi23[0]->pcmid == 23) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Incapable de boire ou boit difficilement<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi24[0]->pcmid == 24) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Pli cutanee s'efface lentement<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi25[0]->pcmid == 25) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Pli cutanee s'efface tres lentement<br><br>
                                <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi26[0]->pcmid == 26) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Déshydratation sévère <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi27[0]->pcmid == 27) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Signe evidents de Déshydratation <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi28[0]->pcmid == 28) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Pas de déshydratation <br>
                                <hr>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi29[0]->pcmid == 29) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Diarrhée persistante sévère <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi30[0]->pcmid == 30) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Diarrhée persistante <br>
                                <hr>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi31[0]->pcmid == 31) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Diarrhée sanglante <br>
                            </td>
                            <td rowspan="">
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi34[0]->pcmid == 34) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Fièvre depuis 7 jours <br> et présente tous les jours<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi35[0]->pcmid == 35) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Diarrhée modérée <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi36[0]->pcmid == 36) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Vomissements mineurs <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi37[0]->pcmid == 37) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Raideur de la nuque <br>
                                - Résultats de GE<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi38[0]->pcmid == 38) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Positive
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi398[0]->pcmid == 398) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Negative <br>
                                - Résultats de TDR<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi397[0]->pcmid == 397) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Positive
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi399[0]->pcmid == 399) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Negative
                                <br><br><br>
                                <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi39[0]->pcmid == 39) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Paludisme Grave <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi40[0]->pcmid == 40) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Maladie fébrile très Grave <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi41[0]->pcmid == 41) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Paludisme simple <br>Troubles digestifs mineurs <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi42[0]->pcmid == 42) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Paludisme simple avec <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi43[0]->pcmid == 43) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Paludisme peu probable <br><br>
                            </td>
                            <td>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi44[0]->pcmid == 44) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Antécédents de rougeole au cours des 3 derniers mois <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi45[0]->pcmid == 45) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Eruption géneralisée et un des signes suivats: <br>
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi46[0]->pcmid == 46) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; toux<br>
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi47[0]->pcmid == 47) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; yeux rouges <br>
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi48[0]->pcmid == 48) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; écoulement nasal <br>
                                -><i><b>Rougeole?
                                        <?php
                                        if ($pcmi->items->pcmi_white->pcmi49[0]->pcmid == 49) {
                                            echo '&#x2611;';
                                        } else {
                                            echo '&#x2610;';
                                        }
                                        ?>
                                        &nbsp;Yes
                                        <?php
                                        if ($pcmi->items->pcmi_white->pcmi49[0]->pcmid == 49) {
                                            echo '&#x2610;';
                                        } else {
                                            echo '&#x2611;';
                                        }
                                        ?> No
                                    </b></i><br>
                                <!--<div style=" border-bottom:1px solid #000;">&nbsp;</div>-->
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi50[0]->pcmid == 50) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Ulcerations dans la bouche<br>
                                &nbsp;&nbsp;&nbsp;&nbsp;-Si ulcérations:<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi51[0]->pcmid == 51) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                profondes et/ou étendues? <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi52[0]->pcmid == 52) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Opacités de la cornée<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi53[0]->pcmid == 53) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Pus aux yeux
                                <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi54[0]->pcmid == 54) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Rougeole grave et compliquée<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi55[0]->pcmid == 55) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Rougeole avec complications <br> aux yeux et/ou à la Bouche<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi56[0]->pcmid == 56) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Rougeole<br>
                            </td>
                            <td>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi57[0]->pcmid == 57) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;Yes
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi57[0]->pcmid == 57) {
                                    echo '&#x2610;';
                                } else {
                                    echo '&#x2611;';
                                }
                                ?>
                                &nbsp;No
                                <br><br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi58[0]->pcmid == 58) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Douleur d\'oreille<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi59[0]->pcmid == 59) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Ecoulement d\'oreille depuis <u><b>
                                        <?php
                                        // if($pcmi->items->pcmi_white->j60[0]->pcmid == 60 && $pcmi->items->pcmi_white->j60[0]->date == $d)
                                        // {echo '<b>'.$pcmi->items->pcmi_white->j60[0]->value.'</b>';}                        
                                        if ($q[0]->pcmid == 60) {
                                            echo '<b>' . $q[0]->value . '</b>';
                                        }
                                        ?>
                                    </b></u>&nbsp;jours<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi61[0]->pcmid == 61) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Douleur à la pression du tragus <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi62[0]->pcmid == 62) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Gonflement douloureux derrière l\'oreille <br><br><br><br><br>
                                <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi63[0]->pcmid == 63) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Mastoïdïte <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi64[0]->pcmid == 64) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Infection Aigue de l\'oreille <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi65[0]->pcmid == 65) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Infection chronique de l\'oreille <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi66[0]->pcmid == 66) {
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
                                if ($pcmi->items->pcmi_white->pcmi67[0]->pcmid == 67) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Sévère<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi68[0]->pcmid == 68) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Légère <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi69[0]->pcmid == 69) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Absente (Pas de pâleur) <br>
                                <br><br><br>
                                <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi70[0]->pcmid == 70) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Anémie sévère<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi71[0]->pcmid == 71) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Anémie Légère<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi72[0]->pcmid == 72) {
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
                                if ($pcmi->items->pcmi_white->pcmi73[0]->pcmid == 73) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;Yes
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi73[0]->pcmid == 73) {
                                    echo '&#x2610;';
                                } else {
                                    echo '&#x2611;';
                                }
                                ?>
                                &nbsp;No

                                <br>
                                Signe de gravite? <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi74[0]->pcmid == 74) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;Yes
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi74[0]->pcmid == 74) {
                                    echo '&#x2610;';
                                } else {
                                    echo '&#x2611;';
                                }
                                ?>
                                &nbsp;No

                                <br>
                                MUAC (en mm) <u><b>
                                        <?php
                                        // if($pcmi->items->pcmi_white->j75[0]->pcmid == 75 && $pcmi->items->pcmi_white->j75[0]->date == $d)
                                        // {echo '<b>'.$pcmi->items->pcmi_white->j75[0]->value.'</b>';}                        
                                        foreach ($pcmi->items->pcmi_white as $it):
                                            if ($it->pcmid == 75) {
                                                echo '<b>' . $it->value . '</b>';
                                            }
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
                                            if ($pcmi->items->pcmi_white->pcmi76[0]->pcmid == 76) {
                                                echo '&#x2611;';
                                            } else {
                                                echo '&#x2610;';
                                            }
                                            ?> &nbsp;
                                        </th>
                                        <th style="text-align: center;">
                                            <?php
                                            if ($pcmi->items->pcmi_white->pcmi77[0]->pcmid == 77) {
                                                echo '&#x2611;';
                                            } else {
                                                echo '&#x2610;';
                                            }
                                            ?> &nbsp;
                                        </th>
                                        <th style="text-align: center;">
                                            <?php
                                            if ($pcmi->items->pcmi_white->pcmi78[0]->pcmid == 78) {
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
                                            if ($pcmi->items->pcmi_white->pcmi79[0]->pcmid == 79) {
                                                echo '&#x2611;';
                                            } else {
                                                echo '&#x2610;';
                                            }
                                            ?> &nbsp;
                                        </th>
                                        <th style="text-align: center;">
                                            <?php
                                            if ($pcmi->items->pcmi_white->pcmi80[0]->pcmid == 80) {
                                                echo '&#x2611;';
                                            } else {
                                                echo '&#x2610;';
                                            }
                                            ?> &nbsp;
                                        </th>
                                        <th style="text-align: center;">
                                            <?php
                                            if ($pcmi->items->pcmi_white->pcmi81[0]->pcmid == 81) {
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
                                            if ($pcmi->items->pcmi_white->pcmi82[0]->pcmid == 82) {
                                                echo '&#x2611;';
                                            } else {
                                                echo '&#x2610;';
                                            }
                                            ?> &nbsp;
                                        </th>
                                        <th style="text-align: center;">
                                            <?php
                                            if ($pcmi->items->pcmi_white->pcmi83[0]->pcmid == 83) {
                                                echo '&#x2611;';
                                            } else {
                                                echo '&#x2610;';
                                            }
                                            ?> &nbsp;
                                        </th>
                                        <th style="text-align: center;">
                                            <?php
                                            if ($pcmi->items->pcmi_white->pcmi84[0]->pcmid == 84) {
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
                                if ($pcmi->items->pcmi_white->pcmi85[0]->pcmid == 85) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Malnutrition Aigue sévère avec complication<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi86[0]->pcmid == 86) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Malnutrition Aigue modérée avec complication<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi87[0]->pcmid == 87) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Malnutrition Aigue sévère sans complication<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi88[0]->pcmid == 88) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Malnutrition Aigue modérée sans complication<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi89[0]->pcmid == 89) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Malnutrition chronique sévère<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi90[0]->pcmid == 90) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Malnutrition chronique modérée<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi91[0]->pcmid == 91) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp; Pas de Malnutrition
                            </td>


                            <!-- ////////////////////////////////////////////////////// -->



                            <td>
                                &nbsp;- Sérologie de l'enfant:
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi92[0]->pcmid == 92) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;(+), &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi93[0]->pcmid == 93) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;(-), &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi94[0]->pcmid == 94) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Non disponible <br>
                                Si positif, enfant à 9 mois?
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi96[0]->pcmid == 96) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;Yes
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi96[0]->pcmid == 96) {
                                    echo '&#x2610;';
                                } else {
                                    echo '&#x2611;';
                                }
                                ?>
                                &nbsp;No
                                <br>
                                Si positif, enfant à 24 mois?
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi96[0]->pcmid == 96) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;Yes
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi96[0]->pcmid == 96) {
                                    echo '&#x2610;';
                                } else {
                                    echo '&#x2611;';
                                }
                                ?>
                                &nbsp;No
                                <br>
                                - PCR à 6 semaines:
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi97[0]->pcmid == 97) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;(+),&nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi98[0]->pcmid == 98) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;(-),&nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi99[0]->pcmid == 99) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp; Non disponible <br>- PCR de confirmation:
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi100[0]->pcmid == 100) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;(+),&nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi101[0]->pcmid == 101) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;(-),
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi102[0]->pcmid == 102) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> Non disponible <br>
                                - Sérologie de la mère:
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi103[0]->pcmid == 103) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;(+),&nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi104[0]->pcmid == 104) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;(-),
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi105[0]->pcmid == 105) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> Non disponible <br>
                                - Sérologie du père:
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi106[0]->pcmid == 106) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;(+),&nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi107[0]->pcmid == 107) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;(-),&nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi108[0]->pcmid == 108) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp; Non disponible
                                <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                                <br><br><br><br><br><br>
                                <!-- <b>Rechercher les signes du VIH symptomatique</b><br>
                    <?php
                        if ($pcmi->items->pcmi_white->pcmi109[0]->pcmid == 109) {
                            echo '&#x2611;';
                        } else {
                            echo '&#x2610;';
                        }
                    ?> 
                    &nbsp;Pneumonie actuelle<br>
                    <?php
                        if ($pcmi->items->pcmi_white->pcmi110[0]->pcmid == 110) {
                            echo '&#x2611;';
                        } else {
                            echo '&#x2610;';
                        }
                    ?> 
                    &nbsp;Diarrhée persistante actuelle ou dans les 3 deniers<br>
                    <?php
                        if ($pcmi->items->pcmi_white->pcmi111[0]->pcmid == 111) {
                            echo '&#x2611;';
                        } else {
                            echo '&#x2610;';
                        }
                    ?> 
                    &nbsp;Ecoulement d\'oreille actuel ou dans le passé<br>
                    <?php
                        if ($pcmi->items->pcmi_white->pcmi112[0]->pcmid == 112) {
                            echo '&#x2611;';
                        } else {
                            echo '&#x2610;';
                        }
                    ?> 
                    &nbsp;Malnutrition<br>
                    <?php
                        if ($pcmi->items->pcmi_white->pcmi113[0]->pcmid == 113) {
                            echo '&#x2611;';
                        } else {
                            echo '&#x2610;';
                        }
                    ?> 
                    &nbsp;Tuberculose<br>
                    <?php
                        if ($pcmi->items->pcmi_white->pcmi114[0]->pcmid == 114) {
                            echo '&#x2611;';
                        } else {
                            echo '&#x2610;';
                        }
                    ?> 
                    &nbsp;Ganglions sur deux aires ou plus<br>
                    <?php
                        if ($pcmi->items->pcmi_white->pcmi115[0]->pcmid == 115) {
                            echo '&#x2611;';
                        } else {
                            echo '&#x2610;';
                        }
                    ?> 
                    &nbsp;Muguet bucal<br>
                    <?php
                        if ($pcmi->items->pcmi_white->pcmi116[0]->pcmid == 116) {
                            echo '&#x2611;';
                        } else {
                            echo '&#x2610;';
                        }
                    ?> 
                    &nbsp;Gonflement des parotides -->
                                <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi117[0]->pcmid == 117) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;Infection VIH confirmée<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi118[0]->pcmid == 118) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;Infection VIH Possible et/ou exposition au VIH<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi217[0]->pcmid == 217) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;Infection VIH Probable<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi119[0]->pcmid == 119) {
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
                                if ($pcmi->items->pcmi_white->pcmi120[0]->pcmid == 120) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Contact avec TPB+<br>
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi121[0]->pcmid == 121) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;Toux depuis 14 jours ou plus<br>
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi122[0]->pcmid == 122) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;Fièvre depuis 14 jours ou plus<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi123[0]->pcmid == 123) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Perte de poids ou de gain ponderale<br>
                                <b>->Risque de TB:&nbsp;</b>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi124[0]->pcmid == 124) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Haut
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi124[0]->pcmid == 124) {
                                    echo '&#x2610;';
                                } else {
                                    echo '&#x2611;';
                                }
                                ?> &nbsp;Faible
                                <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi125[0]->pcmid == 125) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Toux depuis 14 jours ou plus malgré traitement<br>
                                Amoxicilline pdt 5 jrs<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi126[0]->pcmid == 126) {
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
                                if ($pcmi->items->pcmi_white->pcmi127[0]->pcmid == 127) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> <br>
                                - RX Thorax Suggestive:
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi128[0]->pcmid == 128) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;(+),&nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi129[0]->pcmid == 129) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;(-),&nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi130[0]->pcmid == 130) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Non dispo <br>
                                - IDR &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi131[0]->pcmid == 131) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;(+),&nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi132[0]->pcmid == 132) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;(-),&nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi133[0]->pcmid == 133) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Non disponible <br>
                                - Sérologie VIH &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi135[0]->pcmid == 135) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;(+),&nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi136[0]->pcmid == 136) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;(-),&nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi134[0]->pcmid == 134) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Non disponible
                                <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi137[0]->pcmid == 137) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;TB Pulmonaire Bactériologiquement confirmé<br>
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi138[0]->pcmid == 138) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;TB Pulmonaire Cliniquement Diagnostiqué<br>
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi139[0]->pcmid == 139) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Exposition à la TB<br>
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi140[0]->pcmid == 140) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;TB Possible<br>
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi141[0]->pcmid == 141) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;TB peu Probable
                            </td>
                            <td>
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi142[0]->pcmid == 142) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;BCG<br>
                                - Polio:<br>
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi143[0]->pcmid == 143) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;0 &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi144[0]->pcmid == 144) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;1 &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi145[0]->pcmid == 145) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;2 &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi146[0]->pcmid == 146) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;3 +IPV<br>
                                - Pentavalent:<br>
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi147[0]->pcmid == 147) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;1 &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi148[0]->pcmid == 148) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;2 &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi149[0]->pcmid == 149) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;3<br>
                                - Rotavirus:<br>
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi150[0]->pcmid == 150) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp; 1 &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi151[0]->pcmid == 151) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;2<br>
                                - PCV:<br>
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi152[0]->pcmid == 152) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp; 1 &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi153[0]->pcmid == 153) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;2 &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi154[0]->pcmid == 154) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp; 3<br>
                                - Anti Rougeole et Rubéole:<br>
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi155[0]->pcmid == 155) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;9 mois &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi156[0]->pcmid == 156) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;15 mois<br><br><br><br><br>
                                <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi157[0]->pcmid == 157) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Vaccins à administrer ce jour:<br>&nbsp;<u><b>
                                        <?php
                                        // foreach($pcmi->items->pcmi_white as $it):
                                        if ($pcmi->items->pcmi_white->pcmi158[0]->pcmid == 158) {
                                            echo '<b>' . $itpcmi->items->pcmi_white->pcmi158[0]->value . '</b>';
                                        }
                                        // endforeach;
                                        ?>
                                    </b></u>&nbsp;
                            </td>
                            <td>
                                -Enfant age de 6 derniers mois ou plus?<br><br>
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi161[0]->pcmid == 161) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Oui &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi164[0]->pcmid == 164) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;No &nbsp; <br><br>
                                -Vit A reçu au cours <br><br> des 6 derniers mois<br><br>
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi159[0]->pcmid == 159) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Oui &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi160[0]->pcmid == 160) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;No &nbsp;<br><br>
                                <!-- &nbsp;<?= $pcmi->infection161 ?>&nbsp;N/A<br><br> -->
                                - Mebendazole/ Albendazole<br> reçu au cours<br><br> des 6 derniers mois<br><br>
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi162[0]->pcmid == 162) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Oui &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi163[0]->pcmid == 163) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;No &nbsp;
                                <!-- &nbsp;<?= $pcmi->infection164 ?>&nbsp;N/A<br><br><br><br><br><br><br><br> -->
                                <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi165[0]->pcmid == 165) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;Vitamine A à administrer ce jour:<br>
                                <?php
                                // foreach($pcmi->items->pcmi_white as $it):
                                if ($pcmi->items->pcmi_white->pcmi166[0]->pcmid == 166) {
                                    echo '<b>' . $pcmi->items->pcmi_white->pcmi166[0]->value . '</b>';
                                }
                                // endforeach;
                                ?><br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi167[0]->pcmid == 167) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Déparasitage à administrer <br>ce jour:&nbsp;<u><b><br>
                                        <?php
                                        // foreach($pcmi->items->pcmi_white as $it) :
                                        if ($pcmi->items->pcmi_white->pcmi168[0]->pcmid == 168) {
                                            echo '<b>' . $pcmi->items->pcmi_white->pcmi168[0]->value . '</b>';
                                        }
                                        // endforeach;
                                        ?>
                                </u></b>&nbsp;<br>
                            </td>

                            <td>
                                -Allaitement au sein:
                                <br>&nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi169[0]->pcmid == 169) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>&nbsp; OUI&nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi169[0]->pcmid == 169) {
                                    echo '&#x2610;';
                                } else {
                                    echo '&#x2611;';
                                }
                                ?>&nbsp; NON
                                <br>
                                Si oui, la nuit?
                                <br>&nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi170[0]->pcmid == 170) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>&nbsp; OUI&nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi170[0]->pcmid == 170) {
                                    echo '&#x2610;';
                                } else {
                                    echo '&#x2611;';
                                }
                                ?>&nbsp; NON
                                <br>
                                Nbre de fois en 24h:<u><b>&nbsp;
                                        <?php
                                        // foreach($pcmi->items->pcmi_white as $it):
                                        if ($pcmi->items->pcmi_white->pcmi171[0]->pcmid == 171) {
                                            echo '<b>' . $pcmi->items->pcmi_white->pcmi171[0]->value . '</b>';
                                        }
                                        // endforeach;
                                        ?>
                                    </b></u><br>
                                - Autres aliments et liquides:<br>
                                &nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi172[0]->pcmid == 172) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>&nbsp; OUI&nbsp;
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi172[0]->pcmid == 172) {
                                    echo '&#x2610;';
                                } else {
                                    echo '&#x2611;';
                                }
                                ?>&nbsp; NON
                                <br> -Si oui lesquels?
                                <u><b>&nbsp;
                                        <?php
                                        // foreach($pcmi->items->pcmi_white as $Plaintes):
                                        if ($pcmi->items->pcmi_white->pcmi173[0]->pcmid == 173) {
                                            echo '<b>' . $pcmi->items->pcmi_white->pcmi173[0]->comment . '</b>';
                                        }
                                        // endforeach;
                                        ?>
                                    </b></u><br>
                                Nbre de fois en 24h:<u><b>&nbsp;
                                        <?php
                                        // foreach($pcmi->items->pcmi_white as $it):
                                        if ($pcmi->items->pcmi_white->pcmi174[0]->pcmid == 174) {
                                            echo '<b>' . $pcmi->items->pcmi_white->pcmi174[0]->value . '</b>';
                                        }
                                        // endforeach;
                                        ?>
                                    </b></u><br>
                                - Si malnutrition, quantité<br> par repas<u><b>&nbsp;
                                        <?php
                                        // foreach($pcmi->items->pcmi_white as $it):
                                        if ($pcmi->items->pcmi_white->pcmi175[0]->pcmid == 175) {
                                            echo '<b>' . $pcmi->items->pcmi_white->pcmi175[0]->value . '</b>';
                                        }
                                        // endforeach;
                                        ?>
                                    </b></u><br>
                                - Qui fait manger l'enfant?<u><b>&nbsp;
                                        <?php
                                        // foreach($pcmi->items->pcmi_white as $it):
                                        if ($pcmi->items->pcmi_white->pcmi176[0]->pcmid == 176) {
                                            echo '<b>' . $pcmi->items->pcmi_white->pcmi176[0]->comment . '</b>';
                                        }
                                        // endforeach;
                                        ?>
                                    </b></u><br>
                                -Comment?
                                <u><b>&nbsp;
                                        <?php
                                        // foreach($pcmi->items->pcmi_white as $it):
                                        if ($pcmi->items->pcmi_white->pcmi177[0]->pcmid == 177) {
                                            echo '<b>' . $pcmi->items->pcmi_white->pcmi177[0]->comment . '</b>';
                                        }
                                        // endforeach;
                                        ?>
                                    </b></u><br><br><br><br><br>
                                <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi178[0]->pcmid == 178) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Problème d\'alimentation<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi179[0]->pcmid == 179) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Pas de Problème d\'alimentation
                            </td>
                            <td>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi180[0]->pcmid == 180) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Eruption cutanée<br> non spécifique<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi395[0]->pcmid == 395) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Infection cutanée Gale<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi181[0]->pcmid == 181) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Infections cutanées Mycoses<br> Superficielles<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi182[0]->pcmid == 182) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Infections cutanées autres<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi183[0]->pcmid == 183) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Parassitoses intestinales<br> Méningite presumee<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi184[0]->pcmid == 184) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Infections des dents et des<br> gencives<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi185[0]->pcmid == 185) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Infections des voies urinaires<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi186[0]->pcmid == 186) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Intoxications alimentaires<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi187[0]->pcmid == 187) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Fractures<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi188[0]->pcmid == 188) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Traumatismes physiques,<br>autres que les Fractures<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi189[0]->pcmid == 189) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Autre problemes & préciser<br>
                                <?php
                                foreach ($pcmi->items->pcmi_white as $it):
                                    if ($it->pcmid == 189) {
                                        echo '<center><b><u>' . $it->comment . '</u></b></center>';
                                    }
                                endforeach;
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
                                        $result1 = 'Other';
                                        // if($lab->lab_item=='GS\/Rhesus'){$result1=$lab->result; echo'<b style="color:salmon;">';}
                                        // else{$result1=''; echo'<b style="color:salmon;">';}
                                        echo $result1 . '</b>&nbsp;(<b style="color:#09F;">' . $lab->comment . '</b>)<hr style=" border:1px solid #EFEFEF;">&nbsp;';
                                    }
                                }
                                ?>
                            </td>
                            <td>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi190[0]->pcmid == 190) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;Allaitement<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi191[0]->pcmid == 191) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;Chauffer l'enfant<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi192[0]->pcmid == 192) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;Espacement des naissances<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi193[0]->pcmid == 193) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;Alimentation<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi194[0]->pcmid == 194) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                &nbsp;Position au sein <br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi397[0]->pcmid == 397) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?>
                                Traitement à domicile
                                <br><br>
                                Quand revenir:
                                <?php
                                // foreach($pcmi->items->pcmi_white as $it):
                                if ($pcmi->items->pcmi_white->pcmi398[0]->pcmid == 398) {
                                    echo '<b>' . $pcmi->items->pcmi_white->pcmi398[0]->comment . '</b>';
                                }
                                // endforeach;
                                ?>
                                <br><br> <br><br><br><br>
                                <div style=" border-bottom:1px solid #000;">&nbsp;</div>
                            </td>
                            <td>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi195[0]->pcmid == 195) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Est incapable de<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi196[0]->pcmid == 196) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Devient plus malade<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi197[0]->pcmid == 197) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Dèveloppe de la<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi198[0]->pcmid == 198) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Respiration rapid<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi199[0]->pcmid == 199) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Respiration difficile<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi200[0]->pcmid == 200) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Sang dans les selles<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi201[0]->pcmid == 201) {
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
                                        // foreach($pcmi->items->pcmi_white as $it):
                                        if ($pcmi->items->pcmi_white->pcmi203[0]->pcmid == 203) {
                                            echo '<b>' . $pcmi->items->pcmi_white->pcmi203[0]->comment . '</b>';
                                        }
                                        // endforeach;
                                        ?> </b></u><br><br>
                                <b>-Résultat:<br>&nbsp;</b><br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi204[0]->pcmid == 204) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Amélioré<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi205[0]->pcmid == 205) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Détérioré<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi206[0]->pcmid == 206) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Stationnaire<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi207[0]->pcmid == 207) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Non documenté<br>
                                <?php
                                if ($pcmi->items->pcmi_white->pcmi208[0]->pcmid == 208) {
                                    echo '&#x2611;';
                                } else {
                                    echo '&#x2610;';
                                }
                                ?> &nbsp;Décédé<br>
                                <b>-Conduite à tenir:</b><br>
                                <u><b>&nbsp;
                                        <?php
                                        // foreach($pcmi->items->pcmi_white as $it):
                                        if ($pcmi->items->pcmi_white->pcmi209[0]->pcmid == 209) {
                                            echo '<b>' . $pcmi->items->pcmi_white->pcmi209[0]->comment . '</b>';
                                        }
                                        // endforeach;
                                        ?> &nbsp;</b></u>
                            </td>
                            <td>
                                <!-- // foreach($pcmi->items->users as $nurse): endforeach;
                    // foreach($users as $user):
                    //     if($med->user == $user->user_id || $nurse->nuser_id == $user->user_id)
                    // endforeach; -->
                                <?php

                                echo $pcmi->user . '<br><br>';

                                $sign = $pcmi->signature;
                                $z = explode('=', $sign);
                                $y = $z[1];
                                $w = explode('&', $y);
                                $t = $w[0];
                                echo '<img style="width:150px; height:49px;border:0px solid #f00; background-color:#fff;" src="' . $t . '"/>';
                                ?>
                            </td>
                        </tr>
            <?php }
                }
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