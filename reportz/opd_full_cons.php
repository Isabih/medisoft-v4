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
    error_reporting(E_ERROR | E_PARSE);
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
        <table border="1" class="table" id="myTable" data-filter-control="true" data-show-search-clear-button="true" style="margin: 5px;">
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
            // $period=$_GET['period']; // include __DIR__ . '/opd_script.php';
            $date = $_GET['date'];
            $clien = $_GET['client_id'];
            $clt = json_decode(file_get_contents('../../database/opd.json'));
            $i = 0;
            $k = 0;
            $j = 0;
            $da = 0;
            foreach ($clt as $opd) {
                if ($opd->client_id == $clien && $opd->day == $date) {
                    if ($da != $opd->day) {
                        $j = 0;
                    }
                    $da = $opd->day;
                    $k++;
                    $i++;
                    $j++;
            ?>
                    <tr>
                        <td><?= $k ?></td>
                        <td><?= $i ?></td>
                        <td><?= $j ?></td>
                        <td><?= $opd->day ?></td>
                        <td><?= $opd->client_id ?></td>
                        <td><?= $opd->bene ?></td>
                        <td><?= $opd->chef ?></td>
                        <td><?= $opd->sector . '<hr>' . $opd->sector ?></td>
                        <td><?= $opd->cellule . '<hr>' . $opd->cellule ?></td>
                        <td><?php if ($opd->items->opd->opd1[0]->status != "deleted" && $opd->items->opd->opd1[0]->indicator_id == "1") {
                                echo '<center>&#x2714;</center>';
                            } else {
                                echo "";
                            } ?></td>
                        <td><?= $opd->dep ?></td>
                        <td>
                            <?php
                            if ($opd->items->opd->opd2[0]->status != "deleted" && $opd->items->opd->opd2[0]->indicator_id == "2") {
                                echo 'NC';
                            } elseif ($opd->items->opd->opd3[0]->status != "deleted" && $opd->items->opd->opd3[0]->indicator_id == "3") {
                                echo 'AC';
                            }
                            ?>
                        </td>
                        <td>
                            <?php
                            if ($opd->items->opd->opd4[0]->status != "deleted" && $opd->items->opd->opd4[0]->indicator_id == "4") {
                                echo '1';
                            } elseif ($opd->items->opd->opd5[0]->status != "deleted" && $opd->items->opd->opd5[0]->indicator_id == "5") {
                                echo '2';
                            } elseif ($opd->items->opd->opd6[0]->status != "deleted" && $opd->items->opd->opd6[0]->indicator_id == "6") {
                                echo '3';
                            }
                            $age = $opd->age;
                            $year = strtotime(date('Y-m-d'));
                            $age_d = round(($year - strtotime($age)) / 60 / 60 / 24 / 30, 0);
                            $age_ = round(($year - strtotime($age)) / 60 / 60 / 24, 0);
                            if ($age_d <= 31) {
                                $agee = round(($year - strtotime($age)) / 60 / 60 / 24, 0);
                            } else {
                                $agee = round(($year - strtotime($age)) / 60 / 60 / 24 / 30 / 12, 0);
                            }
                            ?>
                        </td>
                        <td><?php if ($agee >= 1100) {
                                echo $agee;
                            } ?></td>
                        <td><?php if ($agee >= 1 && $agee <= 4) {
                                echo $agee;
                            } ?></td>
                        <td><?php if ($agee >= 5 && $agee <= 9) {
                                echo $agee;
                            } ?></td>
                        <td><?php if ($agee >= 10 && $agee <= 14) {
                                echo $agee;
                            } ?></td>
                        <td><?php if ($agee >= 15 && $agee <= 19) {
                                echo $agee;
                            } ?></td>
                        <td><?php if ($agee >= 20 && $agee <= 24) {
                                echo $agee;
                            } ?></td>
                        <td><?php if ($agee >= 25 && $agee <= 29) {
                                echo $agee;
                            } ?></td>
                        <td><?php if ($agee >= 30 && $agee <= 34) {
                                echo $agee;
                            } ?></td>
                        <td><?php if ($agee >= 35 && $agee <= 49) {
                                echo $agee;
                            } ?></td>
                        <td><?php if ($agee >= 50 && $agee <= 70) {
                                echo $agee;
                            } ?></td>
                        <td><?php if ($agee >= 70) {
                                echo $agee;
                            } ?></td>
                        <td><?= $opd->sex; ?></td>
                        <td><?php if ($opd->items->opd->opd7[0]->status != "deleted" && $opd->items->opd->opd7[0]->indicator_id == 7) {
                                echo $opd->items->opd->opd7[0]->value;
                            } ?></td>
                        <td><?php if ($opd->items->opd->opd8[0]->status != "deleted" && $opd->items->opd->opd8[0]->indicator_id == 8) {
                                echo $opd->items->opd->opd8[0]->value;
                            } ?></td>
                        <td>
                            <?php
                            if (
                                $opd->items->opd->opd9[0]->status != "deleted" &&
                                $opd->items->opd->opd9[0]->indicator_id == 9
                            ) {
                                $pnt = $opd->items->opd->opd9[0]->value;
                            }
                            echo $pnt;
                            ?>
                        </td>
                        <td>
                            <?php
                            if ($opd->items->opd->opd26[0]->status != "deleted" && $opd->items->opd->opd26[0]->indicator_id == "26") {
                                echo 'Y';
                            } elseif ($opd->items->opd->opd27[0]->status != "deleted" && $opd->items->opd->opd27[0]->indicator_id == "27") {
                                echo 'N';
                            }
                            ?>
                        </td>
                        <td>
                            <?php
                            if ($opd->items->opd->opd28[0]->status != "deleted" && $opd->items->opd->opd28[0]->indicator_id == "28") {
                                echo 'P';
                            } elseif ($opd->items->opd->opd29[0]->status != "deleted" && $opd->items->opd->opd29[0]->indicator_id == "29") {
                                echo 'N';
                            } elseif ($opd->items->opd->opd30[0]->status != "deleted" && $opd->items->opd->opd30[0]->indicator_id == "30") {
                                echo 'PF';
                            }
                            ?>
                        </td>
                        <td>
                            <?php
                            if ($opd->items->opd->opd13[0]->status != "deleted" && $opd->items->opd->opd13[0]->indicator_id == "13") {
                                echo 'P';
                            } elseif ($opd->items->opd->opd14[0]->status != "deleted" && $opd->items->opd->opd14[0]->indicator_id == "14") {
                                echo 'N';
                            } elseif ($opd->items->opd->opd15[0]->status != "deleted" && $opd->items->opd->opd15[0]->indicator_id == "15") {
                                echo 'PF';
                            } elseif ($opd->items->opd->opd16[0]->status != "deleted" && $opd->items->opd->opd16[0]->indicator_id == "16") {
                                echo 'PA';
                            }
                            ?>
                        </td>
                        <td>
                            <?php
                            if ($opd->items->opd->opd17[0]->status != "deleted" && $opd->items->opd->opd17[0]->indicator_id == "17") {
                                echo 'P';
                            } elseif ($opd->items->opd->opd18[0]->status != "deleted" && $opd->items->opd->opd18[0]->indicator_id == "18") {
                                echo 'N';
                            } elseif ($opd->items->opd->opd19[0]->status != "deleted" && $opd->items->opd->opd19[0]->indicator_id == "19") {
                                echo 'PF';
                            } elseif ($opd->items->opd->opd20[0]->status != "deleted" && $opd->items->opd->opd20[0]->indicator_id == "20") {
                                echo 'PA';
                            }
                            ?>
                        </td>
                        <td>
                            <?php
                            if ($opd->items->opd->opd31[0]->status != "deleted" && $opd->items->opd->opd31[0]->indicator_id == "31") {
                                echo 'P';
                            } elseif ($opd->items->opd->opd32[0]->status != "deleted" && $opd->items->opd->opd32[0]->indicator_id == "32") {
                                echo 'N';
                            } elseif ($opd->items->opd->opd33[0]->status != "deleted" && $opd->items->opd->opd33[0]->indicator_id == "33") {
                                echo 'PF';
                            } elseif ($opd->items->opd->opd34[0]->status != "deleted" && $opd->items->opd->opd34[0]->indicator_id == "34") {
                                echo 'PA';
                            }
                            ?>
                        </td>
                        <td>
                            <?php
                            if ($opd->items->opd->opd35[0]->status != "deleted" && $opd->items->opd->opd35[0]->indicator_id == "35") {
                                echo 'O';
                            } elseif ($opd->items->opd->opd36[0]->status != "deleted" && $opd->items->opd->opd36[0]->indicator_id == "36") {
                                echo 'N';
                            }
                            ?>
                        </td>
                        <td><?php if ($opd->items->opd->opd37[0]->status != "deleted" && $opd->items->opd->opd37[0]->indicator_id == 37) {
                                echo $opd->items->opd->opd37[0]->value;
                            } ?></td>
                        <td>&nbsp;
                            <?php
                            $t = 0;
                            foreach ($opd->items->laboratoire as $lab) {
                                $t++;
                                if ($lab->status != "deleted") {
                                    echo $t . '- ' . $lab->lab_item . '<hr  style=" border:1px solid #EFEFEF;">&nbsp;';
                                }
                            }
                            ?>
                        </td>
                        <td>
                            <?php
                            $t = 0;
                            foreach ($opd->items->laboratoire as $lab) {
                                $t++;
                                if ($lab->result == 1 && $lab->status != "deleted") {
                                    $result = 'Positive';
                                    echo $t . '- ' . '<b style="color:red;">' . $result . '</b>&nbsp;<hr  style=" border:1px solid #EFEFEF;">&nbsp;';
                                } elseif ($lab->result == 3 && $lab->status != "deleted") {
                                    $result = 'Negative';
                                    echo $t . '- ' . '<b style="color:green;">' . $result . '</b>&nbsp;<hr  style=" border:1px solid #EFEFEF;">&nbsp;';
                                } elseif (($lab->lab_item == "GS Rhesus" || $lab->result == 2) && $lab->status != "deleted") {
                                    echo $t . '- ';
                                    if ($lab->lab_item == "GS Rhesus") {
                                        $result1 = $lab->result;
                                        echo '<b style="color:salmon;">';
                                    } else {
                                        $result1 = '';
                                        echo '<b style="color:salmon;">';
                                    }
                                    echo $result1 . '</b>&nbsp;<hr style=" border:1px solid #EFEFEF;">&nbsp;';
                                } elseif ($lab->result == 4 && $lab->status != "deleted") {
                                    // if{
                                    $result1 = '';
                                    echo '<b style="color:salmon;">';
                                    echo $result1 . '</b>&nbsp;<hr style=" border:1px solid #EFEFEF;">&nbsp;';
                                }
                            }
                            ?>
                        </td>
                        <td>
                            <?php
                            if ($opd->items->opd->opd38[0]->status != "deleted" && $opd->items->opd->opd38[0]->indicator_id == "38") {
                                echo '1';
                            } elseif ($opd->items->opd->opd39[0]->status != "deleted" && $opd->items->opd->opd39[0]->indicator_id == "39") {
                                echo '2';
                            } elseif ($opd->items->opd->opd40[0]->status != "deleted" && $opd->items->opd->opd40[0]->indicator_id == "40") {
                                echo '3';
                            }
                            ?>
                        </td>
                        <td>
                            <?php
                            if ($opd->items->opd->opd10[0]->status != "deleted" && $opd->items->opd->opd10[0]->indicator_id == "10") {
                                echo '1';
                            } elseif ($opd->items->opd->opd11[0]->status != "deleted" && $opd->items->opd->opd11[0]->indicator_id == "11") {
                                echo '2';
                            } elseif ($opd->items->opd->opd12[0]->status != "deleted" && $opd->items->opd->opd12[0]->indicator_id == "12") {
                                echo '3';
                            }
                            ?>
                        </td>
                        <td>
                            <?php
                            $t = 0;
                            foreach ($opd->items->diagnostic as $diag) {
                                $t++;
                                echo $t . '- ' . $diag->diagnostic . '<hr style=" border:1px solid #EFEFEF;">&nbsp;';
                            }
                            ?>
                        </td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;
                            <?php
                            $t = 0;
                            foreach ($opd->items->medicines as $med) {
                                $t++;
                                if ($med->status != "deleted") {
                                    echo $t . '- ' . $med->med_item . ' (<b style="color:red;">' . $med->posologie . '</b>)<hr>&nbsp;';
                                }
                            }
                            ?>
                        </td>
                        <td>
                            <?php
                            if ($opd->items->opd->opd21[0]->status != "deleted" && $opd->items->opd->opd21[0]->indicator_id == "21") {
                                echo 'A';
                            } elseif ($opd->items->opd->opd22[0]->status != "deleted" && $opd->items->opd->opd22[0]->indicator_id == "22") {
                                echo 'H';
                            } elseif ($opd->items->opd->opd23[0]->status != "deleted" && $opd->items->opd->opd23[0]->indicator_id == "23") {
                                echo 'R';
                            } elseif ($opd->items->opd->opd24[0]->status != "deleted" && $opd->items->opd->opd24[0]->indicator_id == "24") {
                                echo 'C';
                            } elseif ($opd->items->opd->opd25[0]->status != "deleted" && $opd->items->opd->opd25[0]->indicator_id == "25") {
                                echo 'D';
                            }
                            ?>
                        </td>
                        <td><?= '<br>' . $opd->insurance . '<br><br>' . $opd->insurance_code ?></td>
                    </tr>
            <?php }
            } ?>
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