<!doctype html>
<html lang="en">

<head>
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>OPD</title>
    <style>
        .button {
            border: hidden;
            display: inline-block;
            border-radius: 4px;
            background-color: #069;
            color: #FFFFFF;
            text-align: center;
            font-size: 16px;
            width: auto;
            transition: all 0.5s;
            cursor: pointer;
            margin: 12px;
            padding: 12px;
        }

        .button span {
            cursor: pointer;
            display: inline-block;
            position: relative;
            transition: 0.5s;
        }

        .button span:after {
            content: '»';
            position: absolute;
            opacity: 0;
            top: 0;
            right: -20px;
            transition: 0.5s;
        }

        .button:hover span {
            padding-right: 25px;
        }

        .button:hover span:after {
            opacity: 1;
            right: 0;
        }
    </style>
</head>

<body style="background-image:image('img/register.png');">
    <?php
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0);
    error_reporting(1 | 0);
  $service = isset($_POST['service']) ? intval($_POST['service']) :
           (isset($_GET['service']) ? intval($_GET['service']) : 10);
$os = $service;

$today = date('Y-m-d');
$p1 = $_POST['p1'] ?? $today;
$p2 = $_POST['p2'] ?? $today;


// Only run report if submitted
$show_report = $_SERVER['REQUEST_METHOD'] === 'POST';

    ?>
    <h3 class="text-center">Registre des Consultations Externes(Register for out Patient Department)</h3>
    <!-- Table Data -->
    <div style="background-color:whitesmoke; width:max-content;">
        <hr>
        <input type="text"
            style=" padding: 12px 20px;  margin: 8px 0;  display: inline-block;  border: 1px solid #ccc;  border-radius: 4px;  box-sizing: border-box;"
            id="myInput" onkeyup='tableSearch()' placeholder="search client by code">
        <button class="button" style="background-color: green; "><span><a href="export.php"
                    style="text-decoration:none; color: #fff;">Report Excel</a></span></button>
                    <!--  -->
                    <h2>choose</h2>
       <?php

?>

<form method="POST" action="" style=" width: 10%; padding: 15px; border: 1px solid #ccc; border-radius: 8px; background-color: #f9f9f9;">
    <table style="width:45%;">
        <tr>
            <td>
                <label><strong>From Date:</strong></label><br />
                <input type="date" name="p1" value="<?= htmlspecialchars($p1) ?>" required />
            </td>
            <td>
                <label><strong>To Date:</strong></label><br />
                <input type="date" name="p2" value="<?= htmlspecialchars($p2) ?>" required />
            </td>
            <td style="vertical-align: bottom; padding-bottom: 5px;">
                <button type="submit" style="margin-top: 2px; padding: 8px 16px; background-color: #007BFF; color: white; border: none; border-radius: 4px;">Generate</button>
            </td>
        </tr>
    </table>
</form>


<?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($p1) && !empty($p2)): ?>
  

    <div style=" margin-top: 20px;">
        <strong>Showing report from:</strong>
        <?php echo htmlspecialchars($p1); ?> <strong>to</strong> <?php echo htmlspecialchars($p2) ; ?>
    </div>
<?php endif; ?>


       
        
        <table border="1" class="table" id="myTable" data-filter-control="true" data-show-search-clear-button="true"
            cellspacing="0" cellpadding="0">
            <tr>
                <th rowspan="2">N<sup><u>o</u> </sup> </th>
                <th rowspan="2" style="text-align:center;width:35px;">
                    <center>N<sup>o</sup> <br> mensuel <br> Month <br> serial <br> number</center>
                </th>
                <th rowspan="2" style="text-align:center;width:50px;">N<sup>o</sup> JOURNALIER Day serial number </th>
                <th rowspan="2" style="text-align:center;">Date de visite <br><br> date of visit </th>
                <th rowspan="2" style="text-align:center;width:95px;">N<sup>o</sup> dossier <br> du malade <br><br>
                    patient file number </th>

                <th rowspan="2" style="text-align:center;width:198px;">nom et prénom <br> name in full <br><br> En
                    hout:Nom <br> upper space surname <br> En bas:prenom/ <br> lower space given name <br>&nbsp;
                    <hr>Service
                </th>
                <th style="text-align:center;width:200px;" colspan="3">Addresse </th>
                <th rowspan="2" style="text-align:center;" class="verticalTableHeader">transferé(e) par les <br> ASC
                    refered CHW </th>
                <th rowspan="2" style="text-align:center;width:83px;" class="verticalTableHeader">Provenance/catchement
                    <br> area(Z,HZ,HD)
                </th>
                <th rowspan="2" style="text-align:center;" class="verticalTableHeader">Nouveau cas (NC) <br> Ancien
                    Cas(AC) </th>
                <th rowspan="2" style="text-align:center;width:160px;" class="verticalTableHeader">Statut <br>
                    d'enregistrement <br> 1.referé(e) <br> 2.patient habituel <br> 3.contre référe </th>
                <th style="text-align:center;width:200px;" colspan="11">
                    <center>Age</center>
                </th>
                <th rowspan="2" style="text-align:center;width:45px;">Sexe<br>Sex<br>(M/F) </th>
                <th rowspan="2" style="text-align:center;width:45px;">Poids <br>Weight<br>(KG) </th>
                <th rowspan="2" style="text-align:center;width:45px;">Taille<br>(height)<br> cm </th>
                <th rowspan="2" style="text-align:center;width:230px;">Plaintes/smptomes et signes <br> cliniques
                    <br><br> presentation/clinical signs And <br> symptoms
                </th>
                <th rowspan="2" style="text-align:center;">Dépistage br TB<br> TB Screening<br> Y = Presumptive TB<br> N
                    = not presumptive </th>
                <th rowspan="2" style="text-align:center;">Dépistage VIH / <br> HIV Screening <br> p=positif<br>
                    N=Négatif<br> PF=pas fait</th>
                <th rowspan="2" style="text-align:center;">Dépistage<br> IST/ <br> IST SCREENING <br> (PRESISE IST)<br>
                    P=POSITIF<br> N=Negatif<br> PF=pas fait<br> PA=pas applicable </th>
                <th rowspan="2" style="text-align:center;">Dépistage Nutrition <br> nutrition screening<br>
                    p=positif<br> N=Négatif<br> PF=pas fait<br> PA=Applicable</th>
                <th rowspan="2" style="text-align:center;">Depistage NCDs/ <br> Screening NCDs<br>
                    p=positif<br>(préciser NCD)<br> N=Négatif<br> PF=pas fait<br> PA=Applicable</th>
                <th rowspan="2" style="width:60px;text-align:center;">History of fever within 48hours <br>O= Oui <br> N=
                    Non </th>
                <th rowspan="2" style="width:33px;text-align:center;font-size:13px;">T<sup>O</sup> <br><br> Temperature
                </th>
                <th rowspan="2" style="text-align:center;width:120px;">Examen complémentaires/laboratoire </th>
                <th rowspan="2" style="text-align:center;">Resultat d\'Examens/ <br> Examination results </th>
                <th rowspan="2" style="text-align:center;">Resultat Ex <br> Parasitologique <br> (thR ou GE) <br>
                    1.Enceinte <br> 2.Non Enceinte <br> 3.Non applicable </th>
                <th rowspan="2" style="text-align:center;">Etat Gravidique <br> pregnancy status <br> 1.Enceinte <br>
                    2.Non Enceinte <br> 3.Non applicable </th>
                <th rowspan="2" style="width:180px;text-align:center;">Principale / Main </th>
                <th rowspan="2" style="width:60px;text-align:center;">ICD-10 (CODE) </th>
                <th rowspan="2" style="width:180px;text-align:center;">Secondaires /secondary </th>
                <th rowspan="2" style="width:60px;text-align:center;">ICD-10 </th>
                <th rowspan="2" style="text-align:center;width:420px;">Traitment/Measure prises <br> Traitment /Action
                    taken </th>
                <th rowspan="2" style="width:50px;text-align:center;" class="verticalTableHeader">Résultats <br> outcome
                    <br> [A,H,R,C,D]
                </th>
                <th rowspan="2" style="width:80px;text-align:center;" class="verticalTableHeader">Type d\'Assurence <br>
                    maladies (Preciser) <br> Type of health <br> insurance SI/IF <br> Mutuelle Numero en <br> bas
                    /Number below </th>
                <th rowspan="2">&nbsp;</th>
            </tr>
            <tr>
                <th style="text-align:center;width:250px;">Chef de Famille (Nom et prénom) <br> Family head (full names)
                </th>
                <th style="text-align:center;width: 140px;">En hout :district <br> upper row:distrct <br><br> En bas
                    :secteur <br> Lower low :sector </th>
                <th style="text-align:center;width: 140px;">En hout:cellule <br> upper row:cell <br><br> En bas
                    :umudugudu <br> lower low:village </th>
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
            include(__DIR__ . '/link.php');
            
            
            $i = 0;
            $k = 0;
            $a = 0;
            $p1 = $_POST['p1'] ?? date('Y-m-d');
            $p2 = $_POST['p2'] ?? date('Y-m-d');
           
            $service = $_POST['service'] ?? $_GET['service'] ?? 10;
            if ($service == 1) {
                $os = 1; //PCME
            } elseif ($service == 2) {
                $os = 2; //PCME-RED
            } elseif ($service == 3) {
                $os = 3; //PCME-YELLOW
            } elseif ($service == 4) {
                $os = 4; //OPD
            } elseif ($service == 10) {
                $os = 10; //NCDS
            } else {
                $os = '';
            }
            $query = "SELECT * FROM orders WHERE date BETWEEN '$p1' AND '$p2' AND service = $os ORDER BY date ASC";
                $result = mysqli_query($link, $query);

                if (!$result) {
                    die('Could not get data: ' . mysqli_error($link));
                }

                while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
                    $code = $row['client_id'];
                    $date = $row['date'];
                    $service = $row['service'];

                    // echo "Client ID: $code | Date: $date | Service: $service <br>";
                }

           




            $query1 = "SELECT DISTINCT client_id,date FROM ncds WHERE date BETWEEN '$p1' AND '$p2' ORDER BY date ASC";
            $result1 = mysqli_query($link, $query1);
            while ($row1 = mysqli_fetch_array($result1)) {
                $code = $row1['client_id'];
                $date = $row1['date'];
                $code = $row1['client_id'];
                // $date = $row1['date'];
                // $jour = $row1['journalier'];
                // $mensuel = $row1['mensuel'];
                $query2 = "SELECT * FROM patients WHERE patient_id=$code  ";
                $result2 = mysqli_query($link, $query2);
                $diagnostic = "SELECT vitael_id, value FROM ncds 
               WHERE client_id = $code 
               AND date BETWEEN '$p1' AND '$p2'";
                $results1 = mysqli_query($link, $diagnostic);

                if (!$results1) {
                    die('Could not get data: ' . mysqli_error($link));
                }

                $diagnostics = []; // store all matching diagnoses

                while ($rows1 = mysqli_fetch_assoc($results1)) {
                    $vitael_id = $rows1['vitael_id'];
                    $value = $rows1['value'];
                    if ($rows1['vitael_id'] == 19) {
                        switch ($rows1['value']) {
                            case 1:
                                $diagnostics[] = 'Asthma';
                                break;
                            case 2:
                                $diagnostics[] = 'Diabetes';
                                break;
                            case 3:
                                $diagnostics[] = 'Heart Failure';
                                break;
                            case 4:
                                $diagnostics[] = 'Hypertension';
                                break;
                        }
                    }
                    // add condition checking vitael_id 3 to get it's value
                    if ($vitael_id == 3) {
                        $poids = $value;
                    } 
                    if ($vitael_id == 2) {
                        $height = $value;
                    } 
                    if ($vitael_id == 18) {
                    $plainte_id = (int) $value; 
                    $get_plaintes = "SELECT plainte FROM plaintes WHERE id = $plainte_id";
                    $result_plaintes = mysqli_query($link, $get_plaintes);

                    if ($result_plaintes && mysqli_num_rows($result_plaintes) > 0) {
                        $row_plaintes = mysqli_fetch_assoc($result_plaintes);
                        $plaint = $row_plaintes['plainte'];

                    } else {
                        echo '<span style="color:gray;">Plainte not found (ID: ' . $plainte_id . ')</span><br>';
                    }
                }

                }

                while ($row2 = mysqli_fetch_array($result2)) {
                    $i++;
                    $k++;
                    $agedate = $row2['age'];
                    $sex = $row2['sex'];
                    $chef = $row2['chef'];
                    $district = $row2['district'];
                    $sector = $row2['section'];
                    $cellule = $row2['cellule'];
                    $village=$row2['village'];
                    $insur = $row2['insurance'];
                    $insur_code = $row2['insurance_code'];
                    $bene = $row2['beneficiary'];
                    $hd = $row2['department_aff'];
                    $today = date('Y-m-d');
                    $age = strtotime($agedate);
                    $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
                    $months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
                    $days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);

                    // i need to get 
                    //==============================
                    // recto
                    //==============================
                    $select  = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date BETWEEN '$p1' AND '$p2' AND indicator_id=1";

                    $retval_select = mysqli_query($link, $select);
                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                        $chw = '<span style="font-family:zapfdingbats;">3</span>';
                    } else {
                        $chw = '';
                    }

                    //====================NC/AC========================
                    $select  = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date BETWEEN '$p1' AND '$p2' AND indicator_id IN (2,3)";
                    $retval_select = mysqli_query($link, $select);
                    while ($qry_ret = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                        $nc_ac = $qry_ret['indicator_id'];
                        if ($nc_ac == 2) {
                            $nc_ac = 'NC';
                        } else {
                            $nc_ac = 'AC';
                        }
                    }

                    //=========Statut d'enregistrement=============
                    $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=4";
                    $retval_select = mysqli_query($link, $select);
                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                        while ($rowfac1 = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                            $cas = $rowfac1['indicator_id'];
                            $Statut = '1<br>';
                        }
                    } else {
                        $Statut = '';
                    }
                    $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=5";
                    $retval_select = mysqli_query($link, $select);
                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                        while ($rowfac1 = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                            $cas = $rowfac1['indicator_id'];
                            $Statut = '2<br>';
                        }
                    } else {
                        if ($Statut != '') {
                            $Statut = $Statut;
                        } else {
                            $Statut = '';
                        }
                    }

                    $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=6";
                    $retval_select = mysqli_query($link, $select);
                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                        while ($rowfac1 = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                            $cas = $rowfac1['indicator_id'];
                            $Statut = '3<br>';
                        }
                    } else {
                        if ($Statut != '') {
                            $Statut = $Statut;
                        } else {
                            $Statut = '';
                        }
                    }
                    //===================================================
                    if ($months >= 0  && $months <= 11) {
                        $mois11 = $years;
                    } else {
                        $mois11 = '';
                    }
                    //===================================================
                    if ($years >= 1  && $years <= 4) {
                        $years1_4 = $years;
                    } else {
                        $years1_4 = '';
                    }
                    //===================================================
                    if ($years >= 5  && $years <= 9) {
                        $years5_9 = $years;
                    } else {
                        $years5_9 = '';
                    }
                    //===================================================
                    if ($years >= 10  && $years <= 14) {
                        $years10_14 = $years;
                    } else {
                        $years10_14 = '';
                    }
                    //===================================================
                    if ($years >= 15  && $years <= 19) {
                        $years15_19 = $years;
                    } else {
                        $years15_19 = '';
                    }
                    //===================================================
                    if ($years >= 20  && $years <= 24) {
                        $years20_24 = $years;
                    } else {
                        $years20_24 = '';
                    }
                    //===================================================
                    if ($years >= 25  && $years <= 29) {
                        $years25_29 = $years;
                    } else {
                        $years25_29 = '';
                    }
                    //===================================================
                    if ($years >= 30  && $years <= 34) {
                        $years30_34 = $years;
                    } else {
                        $years30_34 = '';
                    }
                    //===================================================
                    if ($years >= 35  && $years <= 49) {
                        $years35_49 = $years;
                    } else {
                        $years35_49 = '';
                    }
                    //===================================================
                    if ($years >= 50  && $years <= 70) {
                        $years50_70 = $years;
                    } else {
                        $years50_70 = '';
                    }
                    //===================================================
                    if ($years >= 70) {
                        $years70 = $years;
                    } else {
                        $years70 = '';
                    }
                    //===================================================
                    $fact = "SELECT value FROM evaluations_old WHERE indicator_id=7 AND evaluations_old.date='$date' AND client_id=$code";  // Poids
                    $retfac1 = mysqli_query($link, $fact);
                    if (! $retfac1) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($roc1 = mysqli_fetch_array($retfac1, MYSQLI_ASSOC)) {
                        $kg = $roc1['value'];
                    }
                    //===================================================
                    $fact = "SELECT value FROM evaluations_old WHERE indicator_id=8 AND evaluations_old.date='$date' AND client_id=$code";  // Tailles
                    $retfac1 = mysqli_query($link, $fact);
                    if (! $retfac1) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($roc1 = mysqli_fetch_array($retfac1, MYSQLI_ASSOC)) {
                        $taille = $roc1['value'];
                    }
                    //----------------------Plaintes-------------  

                    $fact = "SELECT comment FROM evaluations_old WHERE indicator_id=9 AND evaluations_old.date='$date' AND client_id=$code";  // Poids
                    $retfac1 = mysqli_query($link, $fact);
                    if (! $retfac1) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($roc1 = mysqli_fetch_array($retfac1, MYSQLI_ASSOC)) {
                        $plaintes = $roc1['comment'];
                    }
                    //===================================================
                    // Verso
                    //===================================================
                    $il = 0;
                    if (!empty($code)) {
                        $formattedDate = date('Y-m-d', strtotime($date));
                        $exam = '';
                        $products = "SELECT act,act_id FROM orders,acts WHERE orders.client_id=$code AND orders.item=acts.act_id AND orders.type='laboratoire' AND orders.date='$formattedDate' AND orders.deleted=0";
                        $retval = mysqli_query($link, $products);
                        if (! $retval) {
                            die('Could not get data: ' . mysqli_error($link));
                        }
                        if ($ret = mysqli_num_rows($retval) > 0) {
                            while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                                $il++;
                                $actid = $row['act_id'];
                                $exam .= '&nbsp;&nbsp;' . $il . ' - ' . $row['act'] . '<br>';
                            }
                        } else {
                            $exam = '';
                        }
                    }
                    //====================Resultat d'Examens========================
                    $il = 0;
                    if (!empty($code)) {
                        $formattedDate = date('Y-m-d', strtotime($date));

                        $resultt = '';
                        $products = "SELECT act_id FROM orders,acts WHERE orders.client_id=$code AND orders.item=acts.act_id AND orders.type='laboratoire' AND orders.date='$formattedDate' AND orders.deleted=0";
                        $retval = mysqli_query($link, $products);
                        if (! $retval) {
                            die('Could not get data: ' . mysqli_error($link));
                        }
                        if ($ret = mysqli_num_rows($retval) > 0) {
                            while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                                // $il++;
                                $actid = $row['act_id'];
                                // echo '<div style=" border-bottom:1px solid #000;">'.$il.' - ';
                                $datex = date('Y-m-d');
                                $com = "SELECT pos_neg_result,comment 
                                        FROM acts,lab_results 
                                        WHERE acts.act_id=lab_results.exam_id AND lab_results.client_id=$code AND lab_results.date='$formattedDate' AND lab_results.exam_id=$actid";
                                $com_run = mysqli_query($link, $com);
                                if (!$com_run) {
                                    die('Could not get data:' . mysqli_error($link));
                                }
                                while ($rws = mysqli_fetch_array($com_run, MYSQLI_ASSOC)) {
                                    $il++;
                                    $result = $rws['pos_neg_result'];
                                    $comment = $rws['comment'];
                                    if ($result == '3') {
                                        $resultt .= $il . ' - <font color="#006600">Negatif</font><br>';
                                    } elseif ($result == '1') {
                                        $resultt .=  $il . ' - <font color="#FF0000">Positif</font><br>';
                                    } elseif ($result == '2') {
                                        $resultt .=  $il . ' - <font color="#0033FF">' . $comment . '</font><br>';
                                    } else {
                                        $resultt .=  $il . ' - <font color="#FF00FF">' . $result . '</font><br>';
                                    }
                                }
                                // echo'</b><br></div>';				 		 
                            }
                        } else {
                            $resultt = '';
                        }
                    }


                    //===================Etat Gravidique======================
                    $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id IN (10,11,12)";
                    $retval_select = mysqli_query($link, $select);
                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                        while ($rowfac1 = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                            $cas = $rowfac1['indicator_id'];
                            if ($cas == 10) {
                                $etat = '<center>1</center><br>';
                            }
                            if ($cas == 11) {
                                $etat =  '<center>2</center><br>';
                            }
                            if ($cas == 12) {
                                $etat =  '<center>3</center><br>';
                            }
                        }
                    } else {
                        $etat = '';
                    }

                    //=====================diagnostic principal==============================
                    $i = 0;
                    if (!empty($code)) {
                        $diag = '';
                        $diag .= '<br>';
                        $products = "SELECT * FROM diagnostic,diag_client WHERE diag_client.client_id=$code AND diag_client.diag_id=diagnostic.id AND diag_client.date='$date'";
                        $retval = mysqli_query($link, $products);
                        if (! $retval) {
                            die('Could not get data: ' . mysqli_error($link));
                        }
                        if ($qry_ret = mysqli_num_rows($retval) > 0) {
                            while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                                $i++;
                                $diag .= '&nbsp;&nbsp;' . $i . '-' . $row['diagnostic'] . '<br>';
                            }
                        } else {
                            $diag = '';
                        }
                    }

                    //=====================diagnostic secondaire==============================
                    $i = 0;
                    if (!empty($code)) {
                        $diag2 = '';
                        $diag2 .= '<br>';
                        $products = "SELECT * FROM diagnostic,diag_client WHERE diag_client.client_id=$code AND diag_client.diag_id_sec=diagnostic.id AND diag_client.date='$date'";
                        $retval = mysqli_query($link, $products);
                        if (! $retval) {
                            die('Could not get data: ' . mysqli_error($link));
                        }
                        if ($qry_ret = mysqli_num_rows($retval) > 0) {
                            while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                                $i++;
                                $diag2 .= '&nbsp;&nbsp;' . $i . '-' . $row['diagnostic'] . '<br>';
                            }
                        } else {
                            $diag2 = '';
                        }
                    }

                    //=====================products==============================
                    $ii = 0;
                    if (!empty($code)) {
                        // echo $date ;
                        $traitmnt = '';
                     $formattedDate = date('Y-m-d', strtotime($date));
                    $products = "SELECT description FROM orders, products 
                                WHERE orders.client_id = $code 
                                AND orders.item = products.prod_id 
                                AND orders.type = 'med' 
                                AND orders.date = DATE('$formattedDate') AND orders.deleted=0";

                        $retval = mysqli_query($link, $products);
                        if (! $retval) {
                            die('Could not get data: ' . mysqli_error($link));
                        }
                        if ($qry_ret = mysqli_num_rows($retval) > 0) {
                            while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                                // $traitmnt .= 'KKKKKK';
                                $itm = $row['description'];
                                $ii++;
                                $pos = "SELECT posologie FROM posologies WHERE item='$itm' AND client_id='$code' AND date='$formattedDate' ";
                                $retval1 = mysqli_query($link, $pos);
                                if (! $retval1) {
                                    die('Could not get data: ' . mysqli_error($link));
                                }
                                while ($rowp = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
                                    $posol = $rowp['posologie']; //}
                                    $traitmnt .= '&nbsp;&nbsp;' . $ii . '-' . $itm . '<b>(<font color="red">' . $posol . '</font>)</b><br>';
                                }
                            }
                        } else {
                            $traitmnt = '';
                        }
                    }

                    //===================================================
                    $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id IN (13,14,15,16)";
                    $retval_select = mysqli_query($link, $select);
                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                        while ($rowfac1 = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                            $cas = $rowfac1['indicator_id'];
                            if ($cas == 13) {
                                $dep = 'P<br>';
                            }
                            if ($cas == 14) {
                                $dep = 'N<br>';
                            }
                            if ($cas == 15) {
                                $dep = 'PF<br>';
                            }
                            if ($cas == 16) {
                                $dep = 'PA <br>';
                            }
                        }
                    } else {
                        $dep = '';
                    }
                    //===================================================
                    $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id IN (17,18,19,20)";
                    $retval_select = mysqli_query($link, $select);
                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                        while ($rowfac1 = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                            $cas = $rowfac1['indicator_id'];
                            if ($cas == 17) {
                                $dep_nutr = 'P<br>';
                            }
                            if ($cas == 18) {
                                $dep_nutr = 'N<br>';
                            }
                            if ($cas == 19) {
                                $dep_nutr = 'PF<br>';
                            }
                            if ($cas == 20) {
                                $dep_nutr = 'PA <br>';
                            }
                        }
                    } else {
                        $dep_nutr = '';
                    }
                    //===================================================
                    $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id IN (31,32,33,34)";
                    $retval_select = mysqli_query($link, $select);
                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                        while ($rowfac1 = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                            $cas = $rowfac1['indicator_id'];
                            if ($cas == 31) {
                                $ncd = 'P<br>';
                            }
                            if ($cas == 32) {
                                $ncd = 'N<br>';
                            }
                            if ($cas == 33) {
                                $ncd = 'PF<br>';
                            }
                            if ($cas == 34) {
                                $ncd = 'PA <br>';
                            }
                        }
                    } else {
                        $ncd = '';
                    }
                    //===================================================
                    $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id IN (28,29,30)";
                    $retval_select = mysqli_query($link, $select);
                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                        while ($rowfac1 = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                            $cas = $rowfac1['indicator_id'];
                            if ($cas == 28) {
                                $vih = 'P<br>';
                            }
                            if ($cas == 29) {
                                $vih = 'N<br>';
                            }
                            if ($cas == 30) {
                                $vih = 'PF<br>';
                            }
                        }
                    } else {
                        $vih = '';
                    }
                    //===================================================
                    $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id IN (35,36)";
                    $retval_select = mysqli_query($link, $select);
                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                        while ($rowfac1 = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                            $cas = $rowfac1['indicator_id'];
                            if ($cas == 35) {
                                $hours = 'O<br>';
                            }
                            if ($cas == 36) {
                                $hours = 'N<br>';
                            }
                        }
                    } else {
                        $hours = '';
                    }
                    //===================================================
                    $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id IN (26,27)";
                    $retval_select = mysqli_query($link, $select);
                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                        while ($rowfac1 = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                            $cas = $rowfac1['indicator_id'];
                            if ($cas == 26) {
                                $tb = 'Y<br>';
                            }
                            if ($cas == 27) {
                                $tb = 'N<br>';
                            }
                        }
                    } else {
                        $tb = '';
                    }
                    //===================================================
                    $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id IN (21,22,23,24,25)";
                    $retval_select = mysqli_query($link, $select);
                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                        while ($rowfac1 = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                            $cas = $rowfac1['indicator_id'];
                            if ($cas == 21) {
                                $res = 'A<br>';
                            }
                            if ($cas == 22) {
                                $res = 'H<br>';
                            }
                            if ($cas == 23) {
                                $res = 'R<br>';
                            }
                            if ($cas == 24) {
                                $res = 'C<br>';
                            }
                            if ($cas == 25) {
                                $res = 'D<br>';
                            }
                        }
                    }
                    //-----------Temperature--------------
                    $query3 = "SELECT value FROM evaluations_old WHERE indicator_id=37 AND date='$date' AND client_id=$code";
                    $result3 = mysqli_query($link, $query3);
                    $da = 0;
                    if ($da != $opd->date) {
                        $j = 0;
                    }
                    $da = $opd->date;
                    $h++;
                    $j++;

            ?>
                    <tr style="background-color: white;">
                        <td><?php echo $k; ?></td>
                        <td><?php echo $h; ?></td>
                        <td><?php echo $j; ?></td>
                        <td><?php echo $date; ?></td>
                        <td><?php echo $code; ?></td>
                        <td><?php echo $bene;
                            echo '<hr>';

                            foreach ($me as $other_service) {
                                if ($opd->client_id == $other_service->client_id) {
                                    $os = $other_service->service;
                                    $num++;
                                }
                            }
                            if ($os == 10) {
                                echo '<i style="color:red;">(NCDs)</i>';
                                echo '<hr>';
                                if (count($diagnostics) > 0) {
                                    echo '<span style="color:green;">( ' . implode(', ', $diagnostics) . ')</span><hr>';
                                } else {
                                    echo '<span style="color:red;">(No NCD diagnostic found)</span>';
                                }
                            } else
                                echo '(None)'; ?></td>
                        <td><?php echo $chef; ?></td>
                        <td>
                            <div style=" border-bottom:1px solid #000;text-align:center;">
                                <br><br><br><?php //echo $district
                                // 
                                $retval_las = mysqli_query($link, "SELECT sector, district FROM sectors_client, districts_client WHERE sectors_client.district_id = districts_client.district_id AND sectors_client.sector_id = $sector");

                                if (!$retval_las) {
                                    die('Could not get data: ' . mysqli_error($link));
                                }

                                while ($rowlas = mysqli_fetch_array($retval_las, MYSQLI_ASSOC)) {
                                    echo $rowlas['district'];
                                }
                                  ?>&nbsp;
                            </div><?php //echo $sector; 
                            $retval_las = mysqli_query($link, "SELECT sector, district FROM sectors_client, districts_client WHERE sectors_client.district_id = districts_client.district_id AND sectors_client.sector_id = $sector");

                            if (!$retval_las) {
                                die('Could not get data: ' . mysqli_error($link));
                            }

                            while ($rowlas = mysqli_fetch_array($retval_las, MYSQLI_ASSOC)) {
                                echo $rowlas['sector'];
                            }
                            ?>
                        </td>
                        <td>
                            <div style=" border-bottom:1px solid #000;text-align:center;">
                                <br><br><br><br><?php 
                                $retval_las = mysqli_query($link, "SELECT cell FROM cells_client WHERE cell_id = $cellule");
                                if (!$retval_las) {
                                    die('Could not get data: ' . mysqli_error($link));
                                }
                                while ($rowlas = mysqli_fetch_array($retval_las, MYSQLI_ASSOC)) {
                                    echo $rowlas['cell'];
                                }
                                ?>&nbsp;
                            </div><?php
                            //  echo $village; 
                             $retval_las = mysqli_query($link, "SELECT village FROM villages WHERE village_id = $village");
                            if (!$retval_las) {
                                die('Could not get data: ' . mysqli_error($link));
                            }
                            while ($rowlas = mysqli_fetch_array($retval_las, MYSQLI_ASSOC)) {
                                echo $rowlas['village'];
                            }
                             ?>
                        </td>
                        <!-- <td><?php //echo //$chw; 
                                    ?></td> -->
                        <td><?php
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
                            ?></td>
                        <td><?php echo $hd; ?></td>
                        <td><?php echo $nc_ac; ?></td>
                        <td><?php echo $Statut; ?></td>
                        <td><?php echo $mois11; ?></td>
                        <td><?php echo $years1_4; ?></td>
                        <td><?php echo $years5_9; ?></td>
                        <td><?php echo $years10_14; ?></td>
                        <td><?php echo $years15_19; ?></td>
                        <td><?php echo $years20_24; ?></td>
                        <td><?php echo $years25_29; ?></td>
                        <td><?php echo $years30_34; ?></td>
                        <td><?php echo $years35_49; ?></td>
                        <td><?php echo $years50_70; ?></td>
                        <td><?php echo $years70; ?></td>
                        <td><?php echo $sex == 1 ? 'M' : 'F';           ?></td>
                        <td><?php  echo $poids; ?></td>
                        <td><?php echo $height; ?></td>
                        <td><?php echo $plaint; ?></td>
                        <td><?php echo $tb; ?></td>
                        <td><?php echo $vih; ?></td>
                        <td><?php echo $dep; ?></td>
                        <td><?php echo $dep_nutr; ?></td>
                        <td><?php echo $ncd; ?></td>
                        <td><?php echo $hours; ?></td>
                        <td><?php while ($row3 = mysqli_fetch_array($result3)) {
                                $Temperature = $row3['value'];
                                echo $Temperature;
                            } ?>
                        </td>
                        <td><?php echo $exam; ?></td>
                        <td><?php echo $resultt; ?></td>
                        <td><?php echo $etat; ?></td>
                        <td><?php echo $etat; ?></td>
                        <td><?php echo $diag; ?></td>
                        <td>&nbsp;</td>
                        <td><?php echo $diag2; ?></td>
                        <td>&nbsp;</td>
                        <td><?php echo $traitmnt; ?></td>
                        <td><?php echo $res; ?></td>
                        <td><?php echo $insur . '<br>' . $insur_code; ?></td>
                        <td><?php }
                    } ?></td>

                    </tr>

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

<footer></footer>

</html>