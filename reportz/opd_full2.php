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
    // chosen period
    if (isset($_POST['periode'])) {
        $period = $_POST['periode'];
    }

    require __DIR__ . '/../registre/connect.php';
    $databaseName = $conn->query('SELECT DATABASE()')->fetchColumn();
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
                <th rowspan="2" style="text-align:center;width:198px;">
                    <div style=" border-bottom:1px solid #000;text-align:center;">
                        nom et prénom <br> name in full <br><br> En hout:Nom <br> upper space surname <br> En bas:prenom/ <br> lower space given name <br>&nbsp;
                    </div>
                    Service
                </th>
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
                <th rowspan="2" style="text-align:center;">Dépistage Nutrition <br> nutrition screening<br> p=positif<br> N=Négatif<br> PF=pas fait<br> PA=pas applicable</th>
                <th rowspan="2" style="text-align:center;">Depistage NCDs/ <br> Screening NCDs<br> p=positif<br>(préciser NCD)<br> N=Négatif<br> PF=pas fait<br> PA=pas applicable</th>
                <th rowspan="2" style="width:60px;text-align:center;">History of fever within 48hours <br>O= Oui <br> N= Non </th>
                <th rowspan="2" style="width:33px;text-align:center;font-size:13px;">T<sup>O</sup> <br><br> Temperature </th>
                <th rowspan="2" style="text-align:center;width:120px;">Examen complémentaires/laboratoire </th>
                <th rowspan="2" style="text-align:center;">Resultat d\'Examens/ <br> Examination results </th>
                <th rowspan="2" style="text-align:center;">Resultat Ex <br> Parasitologique <br> (TDR ou GE) <br> 1.Positif <br> 2.Negatif <br> 3.Non Applicable </th>
                <th rowspan="2" style="text-align:center;">Etat Gravidique <br> pregnancy status <br> 1.Enceinte <br> 2.Non Enceinte <br> 3.Non Applicable </th>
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
            // $period=$_GET['period']; // include __DIR__ . '/opd_script.php';tabs
            // $date=$_GET['date']; $clien=$_GET['client_id'];
            // foreach($opd->items->informations as $imfo):endforeach;
            $clt = json_decode(file_get_contents('../../database/opd/v_opd_clients.json'));
            $me = json_decode(file_get_contents('../../database/opd/v_opd_med.json'));
            $dia = json_decode(file_get_contents('../../database/opd/v_opd_diag.json'));
            $eva = json_decode(file_get_contents('../../database/opd/v_opd.json'));
            $la = json_decode(file_get_contents('../../database/opd/v_opd_labo.json'));
            $ho = json_decode(file_get_contents('../../database/opd/v_opd_hosp.json'));
            $poso = json_decode(file_get_contents('../../database/opd/v_posologie.json'));
            $so = json_decode(file_get_contents('../../database/opd/v_opd_soins.json'));
            // $district = json_decode(file_get_contents('../../database/sector.json'));
            $villages = json_decode(file_get_contents('../../database/villages.json'));
            $sec_client = json_decode(file_get_contents('../../database/sectors_client.json'));
            $dist_client = json_decode(file_get_contents('../../database/districts_client.json'));
            // $sec_client = json_decode(file_get_contents('../../database/sectors_client.json'));
            $cells_client = json_decode(file_get_contents('../../database/cells_client.json'));
            $district = json_decode(file_get_contents('../../database/sector.json'));

            $i = 0;
            $k = 0;
            $j = 0;
            $da = 0;
            // foreach($eva as $eval ):endforeach;
            foreach ($clt as $opd):

                if ($opd->age >= 4) {
                    echo "";

                    // foreach($opd->items->informations as $info):

                    // if( $info->period == $period ):
                    // $da=$opd->date; 
                    if ($da != $opd->date) {
                        $j = 0;
                    }
                    $da = $opd->date;
                    $k++;
                    $i++;
                    $j++;
            ?>
                    <tr>
                        <td>
                            <center><?= $k ?></center>
                        </td>
                        <td>
                            <center><?= $i ?></center>
                        </td>
                        <td>
                            <center><?= $j ?></center>
                        </td>
                        <td>
                            <center><?= $da; ?> </center>
                        </td>
                        <td>
                            <center><?= $opd->client_id ?></center>
                        </td>
                        <td>
                            <center>
                                <?php
                                $num = 0;

                                echo '<div  style=" border-bottom:1px solid #999;">';
                                echo $opd->beneficiary;
                                echo '</div><br>';

                                foreach ($me as $other_service) {
                                    if ($opd->client_id == $other_service->client_id) {
                                        $os = $other_service->service;
                                        $num++;
                                    }
                                }
                                if ($os == 10) {
                                    echo '<i style="color:red;">(NCDs)</i>';
                                } elseif ($os == 9) {
                                    echo '<i style="color:green;">(Dental)</i>';
                                } else
                                    echo '(OPD)';
                                ?>
                            </center>
                        </td>
                        <td>
                            <center><?= $opd->chef ?></center>
                        </td>
                        <td>
                            <center>
                                <?php
                                foreach ($dist_client as $dist) {
                                    if ($dist->district_id == substr($opd->sector, 0, 2)) {
                                        echo strtoupper($dist->district) . '<hr>';
                                    }
                                }
                                foreach ($sec_client as $sect) {
                                    if ($sect->sector_id == $opd->sector) {
                                        echo strtoupper($sect->sector);
                                    }
                                }
                                ?>
                            </center>
                        </td>

                        <td>
                            <center>
                                <?php
                                foreach ($cells_client as $cells) {
                                    if ($cells->cell_id == $opd->cellule) {
                                        echo strtoupper($cells->cell) . '<hr>';
                                    }
                                }
                                foreach ($villages as $village) {
                                    if ($village->village_id == $opd->village) {
                                        echo strtoupper($village->village);
                                    }
                                }
                                ?>
                            </center>
                        </td>


                        <td>
                            <center>
                                <?php
                                // foreach($eva as $eval ):
                                //     if($eval->indicator_id == 1 && $eval->period == $opd->period && $eval->date == $opd->date ){echo 'Yes';}
                                // endforeach;

                                foreach ($eva as $eval) {
                                    if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {
                                        if ($eval->indicator_id == 1) {
                                            $chw = $eval->indicator_id;
                                            $cid = $eval->client_id;
                                        }
                                    }
                                }
                                if ($chw == 1 && $cid == $opd->client_id)
                                    echo 'Yes';
                                else
                                    echo "No";
                                ?>
                            </center>
                        </td>
                        <td>
                            <center>
                                <?php
                                if ($opd->department_aff != '' && $opd->insurance == "MUSA") {
                                    echo $opd->department_aff;
                                } elseif ($opd->department_aff != "Z" || $opd->department_aff != "HZ" || $opd->department_aff != "HD") {
                                    echo 'Z';
                                } ?>
                            </center>
                        </td>
                        <td>
                            <center>
                                <?php
                                foreach ($eva as $nc_ac):
                                    if (($nc_ac->period == $opd->period && $nc_ac->date == $opd->date) && $nc_ac->client_id == $opd->client_id) {

                                        if ($nc_ac->indicator_id == "2") {
                                            echo 'NC';
                                        } elseif ($nc_ac->indicator_id == "3") {
                                            echo 'AC';
                                        }
                                    }
                                endforeach;

                                ?>
                        </td>
                        <td>
                            <center>
                                <?php
                                foreach ($eva as $eval):
                                    if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {
                                        if ($eval->indicator_id == "4") {
                                            echo '1';
                                        } elseif ($eval->indicator_id == "5") {
                                            echo '2';
                                        } elseif ($eval->indicator_id == "6") {
                                            echo '3';
                                        }
                                    }
                                endforeach;
                                ?>
                        </td>
                        <td>
                            <center><?php if ($opd->age < 1) {
                                        echo $opd->age;
                                    } ?></center>
                        </td>
                        <td>
                            <center><?php if ($opd->age >= 1 && $opd->age <= 4) {
                                        echo $opd->age;
                                    } ?></center>
                        </td>
                        <td>
                            <center><?php if ($opd->age >= 5 && $opd->age <= 9) {
                                        echo $opd->age;
                                    } ?></center>
                        </td>
                        <td>
                            <center><?php if ($opd->age >= 10 && $opd->age <= 14) {
                                        echo $opd->age;
                                    } ?></center>
                        </td>
                        <td>
                            <center><?php if ($opd->age >= 15 && $opd->age <= 19) {
                                        echo $opd->age;
                                    } ?></center>
                        </td>
                        <td>
                            <center><?php if ($opd->age >= 20 && $opd->age <= 24) {
                                        echo $opd->age;
                                    } ?></center>
                        </td>
                        <td>
                            <center><?php if ($opd->age >= 25 && $opd->age <= 29) {
                                        echo $opd->age;
                                    } ?></center>
                        </td>
                        <td>
                            <center><?php if ($opd->age >= 30 && $opd->age <= 34) {
                                        echo $opd->age;
                                    } ?></center>
                        </td>
                        <td>
                            <center><?php if ($opd->age >= 35 && $opd->age <= 49) {
                                        echo $opd->age;
                                    } ?></center>
                        </td>
                        <td>
                            <center><?php if ($opd->age >= 50 && $opd->age <= 70) {
                                        echo $opd->age;
                                    } ?></center>
                        </td>
                        <td>
                            <center><?php if ($opd->age > 70) {
                                        echo $opd->age;
                                    } ?></center>
                        </td>
                        <td>
                            <center><?php if ($opd->sex == "") {
                                        echo "F";
                                    } else {
                                        echo $opd->sex;
                                    } ?></center>
                        </td>


                        <td>
                            <center>
                                <?php
                                foreach ($eva as $eval):
                                    if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {
                                        if ($eval->indicator_id == 7) {
                                            echo $eval->value;
                                        }
                                    }
                                endforeach;
                                ?>
                            </center>
                        </td>
                        <td>
                            <center>
                                <?php
                                foreach ($eva as $eval):
                                    if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {
                                        if ($eval->indicator_id == 8) {
                                            echo $eval->value;
                                        }
                                    }
                                endforeach;
                                ?>
                            </center>
                        </td>
                        <td>
                            <center>
                                <?php
                                foreach ($eva as $plainte):
                                    if (($plainte->period == $opd->period && $plainte->date == $opd->date) && $plainte->client_id == $opd->client_id) {
                                        if ($plainte->indicator_id == 9) {
                                            echo $plainte->comment . '<br>';
                                        }
                                    }
                                endforeach;
                                ?>
                            </center>
                        </td>
                        <td>
                            <center>
                                <?php
                                foreach ($eva as $eval):
                                    if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {
                                        if ($eval->indicator_id == "26") {
                                            echo 'Y';
                                        } elseif ($eval->indicator_id == "27") {
                                            echo 'N';
                                        }
                                    }
                                endforeach;
                                ?></center>
                        </td>
                        <td>
                            <center>
                                <?php
                                foreach ($eva as $eval):
                                    if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {
                                        if ($eval->indicator_id == "28") {
                                            echo 'P';
                                        } elseif ($eval->indicator_id == "29") {
                                            echo 'N';
                                        } elseif ($eval->indicator_id == "30") {
                                            echo 'PF';
                                        }
                                    }
                                endforeach;
                                ?></center>
                        </td>
                        <td>
                            <center>
                                <?php
                                foreach ($eva as $eval):
                                    if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {
                                        if ($eval->indicator_id == "13") {
                                            echo 'P';
                                        } elseif ($eval->indicator_id == "14") {
                                            echo 'N';
                                        } elseif ($eval->indicator_id == "15") {
                                            echo 'PF';
                                        } elseif ($eval->indicator_id == "16") {
                                            echo 'PA';
                                        }
                                    }
                                endforeach;
                                ?></center>
                        </td>
                        <td>
                            <center>
                                <?php
                                foreach ($eva as $eval):
                                    if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {
                                        if ($eval->indicator_id == "17") {
                                            echo 'P';
                                        } elseif ($eval->indicator_id == "18") {
                                            echo 'N';
                                        } elseif ($eval->indicator_id == "19") {
                                            echo 'PF';
                                        } elseif ($eval->indicator_id == "20") {
                                            echo 'PA';
                                        }
                                    }
                                endforeach;
                                ?></center>
                        </td>
                        <td>
                            <center>
                                <?php
                                foreach ($eva as $eval):
                                    if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {
                                        if ($eval->indicator_id == "31") {
                                            echo 'P';
                                        } elseif ($eval->indicator_id == "32") {
                                            echo 'N';
                                        } elseif ($eval->indicator_id == "33") {
                                            echo 'PF';
                                        } elseif ($eval->indicator_id == "34") {
                                            echo 'PA';
                                        }
                                    }
                                endforeach;
                                ?></center>
                        </td>
                        <td>
                            <center>
                                <?php
                                foreach ($eva as $eval):
                                    if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {
                                        if ($eval->indicator_id == "35") {
                                            echo 'O';
                                        } elseif ($eval->indicator_id == "36") {
                                            echo 'N';
                                        }
                                    }
                                endforeach;
                                ?></center>
                        </td>
                        <td>
                            <center>
                                <?php
                                foreach ($eva as $eval):
                                    if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {
                                        if ($eval->indicator_id == 37) {
                                            echo $eval->value;
                                        }
                                    }
                                endforeach;
                                ?>
                            </center>
                        </td>
                        <td>
                            <?php
                            $t = 0;
                            foreach ($la as $lab) {
                                if (($lab->period == $opd->period && $lab->date == $opd->date) && $lab->client_id == $opd->client_id) {
                                    $t++;
                                    echo '<div  style=" border-bottom:1px solid #999;">&nbsp;' . $t . '- ' . $lab->lab_item . '</div>';
                                }
                            }
                            ?>
                        </td>
                        <td>
                            <?php
                            $t = 0;
                            foreach ($la as $lab) {
                                if (($lab->period == $opd->period && $lab->date == $opd->date) && $lab->client_id == $opd->client_id) {
                                    if ($lab->result == 1) {
                                        $t++;

                                        $result = 'Positive';
                                        echo '<div  style=" border-bottom:1px solid #999;">&nbsp;' . $t . '- ' . '<b style="color:red;">' . $result . '</b>&nbsp;</div>';
                                    } elseif ($lab->result == 3) {
                                        $result = 'Negative';
                                        $t++;

                                        echo '<div  style=" border-bottom:1px solid #999;">&nbsp;' . $t . '- ' . '<b style="color:green;">' . $result . '</b>&nbsp;</div>';
                                    } elseif ($lab->result == 2) {
                                        $result = $lab->comment;
                                        $t++;

                                        echo '<div  style=" border-bottom:1px solid #999;">&nbsp;' . $t . '- ' . '<b style="color:green;">' . $result . '</b>&nbsp;</div>';
                                    } else {
                                        $t++;
                                        echo '<div  style=" border-bottom:1px solid #999;">&nbsp;' . $t . '- ';
                                        if ($lab->lab_item == "GS Rhesus") {
                                            $result1 = $lab->result;
                                            echo '<b style="color:salmon;">';
                                        } else {
                                            $result1 = '';
                                            echo '<b style="color:#09F;">';
                                        }
                                        echo $result1 . '</b>&nbsp;</div>';
                                    }
                                }
                            }
                            ?>
                        </td>
                        <td>
                            <center>
                                <?php
                                foreach ($eva as $eval):
                                    if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {
                                        if ($eval->indicator_id == "38") {
                                            echo 'P';
                                        } elseif ($eval->indicator_id == "39") {
                                            echo 'N';
                                        } elseif ($eval->indicator_id == "40") {
                                            echo 'NA';
                                        }
                                    }
                                endforeach;
                                ?></center>
                        </td>
                        <td>
                            <center>
                                <?php
                                foreach ($eva as $eval):
                                    if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {
                                        if ($eval->indicator_id == "10") {
                                            echo '1';
                                        } elseif ($eval->indicator_id == "11") {
                                            echo '2';
                                        } elseif ($eval->indicator_id == "12") {
                                            echo '3';
                                        }
                                    }
                                endforeach;
                                ?></center>
                        </td>
                        <td>
                            <?php
                            $t = 0;
                            foreach ($dia as $diag) {
                                if ($diag->client_id == $opd->client_id && $diag->period == $opd->period && $diag->date == $opd->date) {
                                    if ($diag->main_diag_id != 0) {
                                        $t++;
                                        echo '<div  style=" border-bottom:1px solid #999;">&nbsp;' . $t . '- ' . $diag->diagnostic . '</div>';
                                    }
                                }
                            }
                            ?>
                        </td>
                        <td>&nbsp;</td>
                        <td>
                            <?php
                            $t = 0;
                            foreach ($dia as $diag) {
                                if ($diag->client_id == $opd->client_id && $diag->period == $opd->period && $diag->date == $opd->date) {
                                    if ($diag->main_diag_id == 0) {
                                        $t++;
                                        echo '<div  style=" border-bottom:1px solid #999;">&nbsp;' . $t . '- ' . $diag->diagnostic . '</div>';
                                    }
                                }
                            }
                            ?>
                        </td>
                        <td>&nbsp;</td>
                        <td>&nbsp;
                            <?php
                            $t = 0;
                            foreach ($me as $med) {
                                if ($med->client_id == $opd->client_id && $med->period == $opd->period && $med->date == $opd->date) {
                                    $t++;

                                    echo '<div  style=" border-bottom:1px solid #999;">&nbsp;' . $t . '- ' . strtoupper($med->med_item) . ' [<b style="color:blue;">' . $med->med_quantity . '</b>]&nbsp;(<b style="color:red;">';

                                    foreach ($poso as $pos) {
                                        if ($pos->date == $med->date && $pos->client_id == $med->client_id && $pos->item == $med->med_item) {
                                            echo $pos->posologie;
                                        }
                                    }
                                    echo '</b>)</div>';
                                }
                            }
                            ?>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>

                            <?php
                            $t = 0;
                            foreach ($ho as $hosp) {
                                if ($hosp->client_id == $opd->client_id && $hosp->period == $opd->period && $hosp->date == $opd->date) {
                                    $t++;

                                    echo '<div  style=" border-bottom:1px solid #999;">&nbsp;' . $t . '- ' . $hosp->hosp_item . '&nbsp;En:' . $hosp->entry_date . ',&nbsp;EX:' . $hosp->exit_date . '</div>';
                                }
                            }
                            ?>
                            <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                            <?php
                            $t = 0;
                            foreach ($so as $soin) {
                                if ($soin->client_id == $opd->client_id && $soin->period == $opd->period && $soin->date == $opd->date) {
                                    $t++;

                                    echo '<div  style=" border-bottom:1px solid #999;">&nbsp;' . $t . '- ' . $soin->act_med_item . '</div>';
                                }
                            }
                            ?><br>
                        </td>
                        <td>
                            <center>
                                <?php
                                foreach ($eva as $eval):
                                    if (($eval->period == $opd->period && $eval->date == $opd->date) && $eval->client_id == $opd->client_id) {
                                        if ($eval->indicator_id == 21) {
                                            echo 'A';
                                        } elseif ($eval->indicator_id == "22") {
                                            echo 'H';
                                        } elseif ($eval->indicator_id == "23") {
                                            echo 'R';
                                        } elseif ($eval->indicator_id == "24") {
                                            echo 'C';
                                        } elseif ($eval->indicator_id == "25") {
                                            echo 'D';
                                        }
                                    }
                                endforeach;

                                ?></center>
                        </td>
                        <td>
                            <center><?= '<br>' . $opd->insurance . '<br><br>' . $opd->insurance_code . '&nbsp;' ?></center>
                        </td>
                    </tr>
            <?php
                    // endif;
                }
            endforeach;
            // endforeach;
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
                td = tr[i].getElementsByTagName("td")[4];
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