<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="report.css">
    <title>.:: RED ::.</title>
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
        <form action="export_red.php" method="post">
            <input type="text" class="search-btn" id="myInput" onkeyup='tableSearch()' placeholder="search client by code">
            <button class="button" type="submit" name="export"><span>Export RED</span></button>
        </form>
        <table border="1" width="" style="background-color:#fbf;border-collapse: collapse;">
            <tr bgcolor="#E5E5E5">
                <th rowspan="4" style="width: 1.8%;text-align: center;">
                    <center>
                        <div style="border-bottom:1px solid #000;margin-bottom:1px;text-align:center;">Date</div><br>No <br>d\'ordre
                    </center>
                </th>
                <th colspan="1" rowspan="1" style="width: 6.7%;text-align: center;">Non Enfant</th>
                <th colspan="1" rowspan="1" style="width: 2.1%;text-align: center;">Age en mois</th>
                <th colspan="1" rowspan="1" style="width: 1.8%;text-align: center;">Poids</th>
                <th rowspan="4" style="width: 1.3%;text-align: center;">
                    <center><br><br>NC</center>
                </th>
                <th rowspan="4" style="width: 1.3%;text-align: center;">
                    <center><br><br>AC</center>
                </th>
                <th rowspan="4" style="width: 5.4%;text-align: center;">
                    <center><br><br>Problèmes de l\'enfant</center>
                </th>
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
            </tr>
            <?php
            // include __DIR__ . '/red_full_script.php';
            error_reporting(1 | 0);

            $date = $_GET['date'];
            $clien = $_GET['client_id'];

            $clt = json_decode(file_get_contents('../../database/pcmi-red.json'));
            $i = 0;
            // foreach($clt as $red){
            //     $k++; 
            //     foreach ($red->items->pcmi_red as $data) :  endforeach; 

            //     if($red->client_id == $clien && $red->day == $date){

            foreach ($clt as $red):
                if ($red->client_id == $clien && $red->day == $date):
                    $i++;
                    $d = $red->last_served;

            ?>
                    <tr>
                        <td style="text-align: center;" rowspan="2"><br><br><br><br>
                            <div style="border-bottom:1px solid #000;margin-bottom:1px;text-align:center;"><?= $red->day ?><br>&nbsp;</div><br>&nbsp;<?= $i ?>
                        </td>
                        <td style="text-align: center;" rowspan="2"><?= strtoupper($red->bene) . '<br>&nbsp;<hr><br>' . strtoupper($red->chef) . '<br>&nbsp;<hr><br>' . strtoupper($red->sector) . ' / ' . strtoupper($red->village) ?><br></td>
                        <td style="text-align: center;" rowspan="2"><?= $red->age . '<br>&nbsp;<hr><br>' . $red->sex ?></td>
                        <td style="text-align: center;" rowspan="2">
                            <div style=" border-bottom:1px solid #000;margin-bottom:1px;">
                                <?php
                                if ($red->items->pcmi_red->red218[0]->pcmid == 218) {
                                    echo $red->items->pcmi_red->red218[0]->value;
                                }
                                ?>&nbsp;grams<br><br></div><br><br>
                            <?php
                            if ($red->items->pcmi_red->red219[0]->pcmid == 219) {
                                echo $red->items->pcmi_red->red219[0]->value;
                            }
                            ?>&deg; C
                        </td>
                        <td style="text-align: center;" rowspan="2"><br><br><br><br><br><br><br><br><br><br><?php if ($red->items->pcmi_red->red220[0]->pcmid == 220 || $red->items->pcmi_red->red221[0]->pcmid != 221) {
                                                                                                                echo '&#x2714;';
                                                                                                            } ?></td>
                        <td style="text-align: center;" rowspan="2"><br><br><br><br><br><br><br><br><br><br><?php if ($red->items->pcmi_red->red221[0]->pcmid == 221) {
                                                                                                                echo '&#x2714;';
                                                                                                            } ?></td>
                        <td style="text-align: center;" rowspan="2"><br><br><br><br><br><br><br><br><?php if ($red->items->pcmi_red->red222[0]->pcmid == 222) {
                                                                                                        echo strtoupper($red->items->pcmi_red->red222[0]->comment);
                                                                                                    } ?></td>
                        <td rowspan="2">
                            <?php
                            if (
                                $red->items->pcmi_red->red223[0]->status != "deleted" &&
                                $red->items->pcmi_red->red223[0]->pcmid == 223
                            ) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Incapacite de se nourrir <br>
                            <?= $red->pibmg224 ?> &nbsp;Convulsion<br>
                            *Frequence respiratoire: <?php
                                                        if ($red->items->pcmi_red->red225[0]->pcmid == 225) {
                                                            echo '<b><u>' . $red->items->pcmi_red->red225[0]->value . '</u></b>';
                                                        }
                                                        ?> /Minute <br>
                            <?php
                            if ($red->items->pcmi_red->red226[0]->pcmid == 226) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Respiration rapide <br>
                            <?php
                            if ($red->items->pcmi_red->red227[0]->pcmid == 227) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Tirage sous-costal grave<br>
                            <?php
                            if ($red->items->pcmi_red->red228[0]->pcmid == 228) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Battements des ailles du nez<br>
                            <?php
                            if ($red->items->pcmi_red->red229[0]->pcmid == 229) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Geignements<br>
                            <?php
                            if ($red->items->pcmi_red->red230[0]->pcmid == 230) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Fontanelle bombee<br>
                            <?php
                            if ($red->items->pcmi_red->red231[0]->pcmid == 231) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Ecoulement du pus de l\'oreille<br>
                            <?php
                            if ($red->items->pcmi_red->red232[0]->pcmid == 232) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Rougeur omblicale s\'etendants a la peau<br>
                            <?php
                            if ($red->items->pcmi_red->red233[0]->pcmid == 233) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Temp 37,5oC ou 35,5oC<br>
                            <?php
                            if ($red->items->pcmi_red->red234[0]->pcmid == 234) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Pustule cutanees nombreuse ou severes<br>
                            <?php
                            if ($red->items->pcmi_red->red235[0]->pcmid == 235) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Lethargique ou inconsient<br>
                            <?php
                            if ($red->items->pcmi_red->red236[0]->pcmid == 236) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Movement Inferieurs à la normale
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            <?php
                            if ($red->items->pcmi_red->red237[0]->pcmid == 237) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Possibilite d\'infection bacterienne
                            grave ou maladie grave<br>
                            <?php
                            if ($red->items->pcmi_red->red238[0]->pcmid == 238) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Infection bacterienne locale<br>
                            <?php
                            if ($red->items->pcmi_red->red239[0]->pcmid == 239) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp;Infection bacterienne peu probable
                        </td>
                        <td rowspan="2">
                            <?php
                            if ($red->items->pcmi_red->red240[0]->pcmid == 240) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?><br>
                            &nbsp;&nbsp;
                            <?php
                            if ($red->items->pcmi_red->red241[0]->pcmid == 241) {
                                echo '<b><u>' . $red->items->pcmi_red->red241[0]->value . '</u></b>';
                            }
                            ?> Jours<br>
                            <?php
                            if ($red->items->pcmi_red->red242[0]->pcmid == 242) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Diarhee durant 14 jours ou plus<br>
                            <?php
                            if ($red->items->pcmi_red->red243[0]->pcmid == 243) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Sang dans les selles <br>
                            <?php
                            if ($red->items->pcmi_red->red244[0]->pcmid == 244) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Lethargique ou inconsient <br>
                            <?php
                            if ($red->items->pcmi_red->red245[0]->pcmid == 245) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Agite et irritable <br>
                            <?php
                            if ($red->items->pcmi_red->red246[0]->pcmid == 246) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Les yeux enfonces <br>
                            <?php
                            if ($red->items->pcmi_red->red247[0]->pcmid == 247) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Boit avidement <br>Pli cutane s\'efface <br>
                            <?php
                            if ($red->items->pcmi_red->red248[0]->pcmid == 248) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>&nbsp; Très lentement <br>
                            <?php
                            if ($red->items->pcmi_red->red249[0]->pcmid == 249) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Lentement <br><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            <?php
                            if ($red->items->pcmi_red->red250[0]->pcmid == 250) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Deshydratation Sevère <br>
                            <?php
                            if ($red->items->pcmi_red->red251[0]->pcmid == 251) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Signes Evident de Deshydratation <br>
                            <?php
                            if ($red->items->pcmi_red->red252[0]->pcmid == 252) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Pas de Deshydratation <br>
                            <?php
                            if ($red->items->pcmi_red->red253[0]->pcmid == 253) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Diarhee Persistante Grave <br>
                            <?php
                            if ($red->items->pcmi_red->red254[0]->pcmid == 254) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Diarhee Sanglante
                        </td>
                        <td>
                            &nbsp;<b>RECHERCHE LES DIFFUCULTES A SE NOURRIR</b><br>
                            Combien de tetees en 24h:<?php
                                                        if ($red->items->pcmi_red->red255[0]->pcmid == 255) {
                                                            echo '<b><u>' . $red->items->pcmi_red->red255[0]->value . '</u></b>';
                                                        }
                                                        ?> <br>
                            <?php
                            if ($red->items->pcmi_red->red256[0]->pcmid == 256) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Allaitement au sein moins de 8 fois/ jours <br>
                            <?php
                            if ($red->items->pcmi_red->red257[0]->pcmid == 257) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Reçoit d\'autres aliments ou liquides <br>
                            <?php
                            if ($red->items->pcmi_red->red258[0]->pcmid == 258) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Poids faible pour l\'Âge <br>
                            <?php
                            if ($red->items->pcmi_red->red259[0]->pcmid == 259) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Lesions buccales (Muguet) <br><br><br>
                        </td>
                        <td>
                            <?php
                            if ($red->items->pcmi_red->red263[0]->pcmid == 263) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> Menton touche le sein<br>
                            <?php
                            if ($red->items->pcmi_red->red264[0]->pcmid == 264) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Bouche gradement ouverte<br>
                            <?php
                            if ($red->items->pcmi_red->red265[0]->pcmid == 265) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Lèvre inferieur everse<br><br>vers l\'exterieur<br>
                            <?php
                            if ($red->items->pcmi_red->red266[0]->pcmid == 266) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; L\'areole plus visible au dessus<br><br>
                            - Prise de sein:<br>
                            <?php
                            if ($red->items->pcmi_red->red267[0]->pcmid == 267) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> Bonne
                            <?php
                            if ($red->items->pcmi_red->red268[0]->pcmid == 268) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> Mauvaise
                            <?php
                            if ($red->items->pcmi_red->red269[0]->pcmid == 269) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> Pas du tout<br><br>
                            - Succion:<br>
                            <?php
                            if ($red->items->pcmi_red->red270[0]->pcmid == 270) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> Efficace
                            <?php
                            if ($red->items->pcmi_red->red271[0]->pcmid == 271) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> Non-Efficace
                            <?php
                            if ($red->items->pcmi_red->red272[0]->pcmid == 272) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> Pas du tout<br>
                        </td>
                        <td rowspan="2">
                            <?php
                            if ($red->items->pcmi_red->red273[0]->pcmid == 273) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; PCR de confirmation positive <br>
                            <?php
                            if ($red->items->pcmi_red->red274[0]->pcmid == 274) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Serologie VIH de la mere et/ou du pere positive <br>
                            <?php
                            if ($red->items->pcmi_red->red275[0]->pcmid == 275) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; PCR ou Serologie du nourrison positive<br>
                            <?php
                            if ($red->items->pcmi_red->red276[0]->pcmid == 276) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Serologie des parents inconue<br>
                            <?php
                            if ($red->items->pcmi_red->red277[0]->pcmid == 277) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Serologie VIH de la mere et du<br> père negative pendant la <br>grossesse ou l\'allaitement
                            <br><br><br><br><br><br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            <?php
                            if ($red->items->pcmi_red->red278[0]->pcmid == 278) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Infection VIH Confirmee <br>
                            <?php
                            if ($red->items->pcmi_red->red279[0]->pcmid == 279) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Infection VIH Possible<br>
                            <?php
                            if ($red->items->pcmi_red->red280[0]->pcmid == 280) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Infection VIH Probable <br>
                            <?php
                            if ($red->items->pcmi_red->red281[0]->pcmid == 281) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Infection VIH peu Probable <br>
                        </td>
                        <td rowspan="2">
                            <?php
                            if ($red->items->pcmi_red->red282[0]->pcmid == 282) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?>&nbsp;BCG<br>
                            * Polio:<br>
                            &nbsp;<?php
                                    if ($red->items->pcmi_red->red283[0]->pcmid == 283) {
                                        echo '&#x2611;';
                                    } else {
                                        echo '&#x2610;';
                                    }
                                    ?>&nbsp;0 &nbsp;<?php
                                        if ($red->items->pcmi_red->red284[0]->pcmid == 284) {
                                            echo '&#x2611;';
                                        } else {
                                            echo '&#x2610;';
                                        }
                                        ?>&nbsp;1 <br>
                            - Pentavalent:<br>
                            &nbsp;<?php
                                    if ($red->items->pcmi_red->red285[0]->pcmid == 285) {
                                        echo '&#x2611;';
                                    } else {
                                        echo '&#x2610;';
                                    }
                                    ?>&nbsp;1<br>
                            - PCV:<br>
                            &nbsp;<?php
                                    if ($red->items->pcmi_red->red286[0]->pcmid == 286) {
                                        echo '&#x2611;';
                                    } else {
                                        echo '&#x2610;';
                                    }
                                    ?>&nbsp;1<br>
                            - Rotavirus:<br>
                            &nbsp;<?php
                                    if ($red->items->pcmi_red->red287[0]->pcmid == 287) {
                                        echo '&#x2611;';
                                    } else {
                                        echo '&#x2610;';
                                    }
                                    ?>&nbsp; 1<br><br><br><br>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            <?php
                            if ($red->items->pcmi_red->red288[0]->pcmid == 288) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> Vaccination pas à jour
                        </td>
                        <td rowspan="2"><br><br><br><br>&nbsp;
                            <?php
                            if ($red->items->pcmi_red->red289[0]->pcmid == 289) {
                                echo '<center><b>' . $red->items->pcmi_red->red289[0]->comment . '</b></center>';
                            }
                            ?>
                        </td>
                        <td rowspan="2"><br><br><br><br>&nbsp;
                            <?php
                            $t = 0;
                            foreach ($red->items->medicines as $med) {
                                if ($med->med_order_id != null) {
                                    $t++;
                                    echo $t . '- ' . $med->med_item . ' (<b style="color:red;">' . $med->posologie . '</b>)<hr style=" border:1px solid #EFEFEF;">&nbsp;';
                                }
                            }
                            ?>
                        </td>
                        <td rowspan="2">
                            <?php
                            if ($red->items->pcmi_red->red290[0]->pcmid == 290) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Allaitement<br>
                            <?php
                            if ($red->items->pcmi_red->red291[0]->pcmid == 291) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Chauffer l\'enfant <br>
                            <?php
                            if ($red->items->pcmi_red->red396[0]->pcmid == 396) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Espacement des naissances<br>
                            <?php
                            if ($red->items->pcmi_red->red292[0]->pcmid == 292) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Conseil sur l\'alimentation, position du sein et du traitement à domicile<br>
                        </td>
                        <td rowspan="2">
                            <?php
                            if ($red->items->pcmi_red->red293[0]->pcmid == 293) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Ne s\'alimente pas bien<br>
                            <?php
                            if ($red->items->pcmi_red->red294[0]->pcmid == 294) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; De vient plus malade <br>
                            <?php
                            if ($red->items->pcmi_red->red295[0]->pcmid == 295) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Developpe de la fièvre<br>
                            <?php
                            if ($red->items->pcmi_red->red296[0]->pcmid == 296) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Respire rapidement<br>
                            <?php
                            if ($red->items->pcmi_red->red297[0]->pcmid == 297) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Respire Difficilement<br>
                            <?php
                            if ($red->items->pcmi_red->red298[0]->pcmid == 298) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Sang dans les selles<br>
                        </td>
                        <td rowspan="2"><br><br><br><br>&nbsp;<?= $red->ref299 ?></td>
                        <td rowspan="2">&nbsp;visite de suivi: <b><u>&nbsp;<?php
                                                                            if ($red->items->pcmi_red->red300[0]->pcmid == 300) {
                                                                                echo '<b><u>' . $red->items->pcmi_red->red300[0]->comment . '</u></b>';
                                                                            }
                                                                            ?></u></b></td>
                        <td rowspan="2">
                            fait le: <b><u>&nbsp;<?php
                                                    if ($red->items->pcmi_red->red301[0]->pcmid == 301) {
                                                        echo '<b><u>' . $red->items->pcmi_red->red301[0]->comment . '</u></b>';
                                                    }
                                                    ?></u></b><br><br><br>
                            <?php
                            if ($red->items->pcmi_red->red302[0]->pcmid == 302) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Ameliore<br>
                            <?php
                            if ($red->items->pcmi_red->red303[0]->pcmid == 303) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Deteliore <br>
                            <?php
                            if ($red->items->pcmi_red->red304[0]->pcmid == 304) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Stationaire<br>
                            <?php
                            if ($red->items->pcmi_red->red305[0]->pcmid == 305) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Non documente<br>
                            <?php
                            if ($red->items->pcmi_red->red306[0]->pcmid == 306) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Decede<br>
                        </td>
                        <td rowspan="2"><br><br><br><b><?= $red->user ?></b><br><br><?php
                                                                                    $sign = $red->signature;
                                                                                    $z = explode('=', $sign);
                                                                                    $y = $z[1];
                                                                                    $w = explode('&', $y);
                                                                                    $t = $w[0];
                                                                                    echo '<img style="width:150px; height:49px;border:0px solid #fbf; background-color:#fbf;" src="' . $t . '"/>';
                                                                                    ?>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            &nbsp;<br>
                            <?php
                            if ($red->items->pcmi_red->red260[0]->pcmid == 260) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Possibilite d\'infection bacterienne grave ou maladie grave <br>
                            <?php
                            if ($red->items->pcmi_red->red261[0]->pcmid == 261) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Problème d\'alimentation et du poids faible pour l\'Âge <br>
                            <?php
                            if ($red->items->pcmi_red->red262[0]->pcmid == 262) {
                                echo '&#x2611;';
                            } else {
                                echo '&#x2610;';
                            }
                            ?> &nbsp; Pas de probleme d\'alimentation et pas de pois faible pour l\'Âge <br>
                        </td>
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