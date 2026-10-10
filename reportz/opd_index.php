<?php
ini_set('memory_limit', '5000M');
ini_set('max_execution_time', 0);
error_reporting(1 | 0);

echo '<html><head>
<meta http-equiv="refresh" content="" ></head>
</html>';

include __DIR__ . '/../link.php';
$start = microtime(true);

$cashFile = '../cache' . DIRECTORY_SEPARATOR . 'opd.json';
$i = 0;
$k = 0;
$query1 = $link->query("SELECT DISTINCT ev.client_id,ev.date,ev.mensuel,ev.journalier 
FROM evaluations_old as ev 
ORDER BY ev.date ASC limit 4");
$data = array();
if (file_exists($cashFile)) {
    $fh = fopen($cashFile, 'r');
    $file_created_time = strtotime(date("H:i:s", filemtime($cashFile)));
    $current_time = strtotime(date("H:i:s"));
    $interval = abs($current_time - $file_created_time);
    $minutes = round($interval / 2);

    if ($minutes > 1) {
        fclose($fh);
        unlink($cashFile);
    } else {
        echo file_get_contents("../cache/opd.json");
    }
} else {
    if ($query1->num_rows > 0) {
        while ($row1 = $query1->fetch_assoc()) {
            $code = $row1['client_id'];
            $date = $row1['date'];
            $jour = $row1['journalier'];
            $mensuel = $row1['mensuel'];
            $query = $link->query("SELECT * FROM `patients` WHERE patient_id=$code");
            while ($row = $query->fetch_assoc()) {
                $i++;
                $k++;
                $agedate = $row['age'];
                $sex = $row['sex'];
                $chef = $row['chef'];
                $district = $row['district'];
                $sector = $row['section'];
                $cellule = $row['cellule'];
                $insur = $row['insurance'];
                $insur_code = $row['insurance_code'];
                $bene = $row['beneficiary'];
                $hd = $row['department_aff'];
                $today = date('Y-m-d');
                $age = strtotime($agedate);
                $per = date("F-Y", strtotime($date));
                $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
                $months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
                $days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);
                // $from="From DATABASE";

                $select = $link->query("SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=1");
                if ($select->num_rows > 0) {
                    $chw = '<span style="font-family:zapfdingbats;">3</span>';
                } else {
                    $chw = '';
                }
                $select = $link->query("SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id IN (2,3)");
                while ($qry_ret = $select->fetch_assoc()) {
                    $nc_ac = $qry_ret['indicator_id'];
                    if ($nc_ac == 2) {
                        $nc_ac = 'NC';
                    } else {
                        $nc_ac = 'AC';
                    }
                }
                $select = $link->query("SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=4");
                if ($select->num_rows > 0) {
                    while ($qry_ret = $select->fetch_assoc()) {
                        $cas = $qry_ret['indicator_id'];
                        $Statut = '1<br>';
                    }
                } else {
                    $Statut = '';
                }
                $select = $link->query("SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=5");
                if ($select->num_rows > 0) {
                    while ($qry_ret = $select->fetch_assoc()) {
                        $cas = $qry_ret['indicator_id'];
                        $Statut = '2<br>';
                    }
                } else {
                    if ($Statut != '') {
                        $Statut = $Statut;
                    } else {
                        $Statut = '';
                    }
                }
                $select = $link->query("SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=6");
                if ($select->num_rows > 0) {
                    while ($qry_ret = $select->fetch_assoc()) {
                        $cas = $qry_ret['indicator_id'];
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
                $select1 = $link->query("SELECT value FROM evaluations_old WHERE indicator_id=7 AND evaluations_old.date='$date' AND client_id=$code");
                if (!$select1) {
                    die('Could not get data: ' . mysqli_error($link));
                }
                while ($qry_ret1 = $select1->fetch_assoc()) {
                    $kg = $qry_ret1['value'];
                }
                //===================================================
                $select1 = $link->query("SELECT value FROM evaluations_old WHERE indicator_id=8 AND evaluations_old.date='$date' AND client_id=$code");
                if (!$select1) {
                    die('Could not get data: ' . mysqli_error($link));
                }
                while ($qry_ret1 = $select1->fetch_assoc()) {
                    $taille = $qry_ret1['value'];
                }
                //===================================================
                $select1 = $link->query("SELECT comment FROM evaluations_old WHERE indicator_id=9 AND evaluations_old.date='$date' AND client_id=$code");
                if (!$select1) {
                    die('Could not get data: ' . mysqli_error($link));
                }
                while ($qry_ret1 = $select1->fetch_assoc()) {
                    $plaintes = $qry_ret1['comment'];
                }
                $il = 0;
                if (!empty($code)) {
                    $exam = '';
                    $products = $link->query("SELECT act,act_id FROM orders,acts WHERE orders.client_id=$code AND orders.item=acts.act_id AND orders.type='laboratoire' AND orders.date='$date'");
                    if (!$products) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    if ($qry = mysqli_num_rows($products) > 0) {
                        while ($row = $products->fetch_assoc()) {
                            $il++;
                            $actid = $row['act_id'];
                            $exam .= ' ' . $il . ' - ' . $row['act'] . ' <br>';
                        }
                    } else {
                        $exam = '';
                    }
                }

                $il = 0;
                if (!empty($code)) {
                    $resultt = '';
                    $products = $link->query("SELECT act_id FROM orders,acts WHERE orders.client_id=$code AND orders.item=acts.act_id AND orders.type='laboratoire' AND orders.date='$date'");
                    if (!$products) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    if ($qry = mysqli_num_rows($products) > 0) {
                        while ($row = $products->fetch_assoc()) {
                            $actid = $row['act_id'];
                            $datex = date('Y-m-d');
                            $com = $link->query("SELECT pos_neg_result,comment FROM acts,lab_results 
                    WHERE acts.act_id=lab_results.exam_id AND lab_results.client_id=$code AND lab_results.date='$date' AND lab_results.exam_id=$actid");
                            if (!$com) {
                                die('Could not get data: ' . mysqli_error($link));
                            }
                            while ($rws = $com->fetch_assoc()) {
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
                        }
                    } else {
                        $resultt = '';
                    }
                }
                $select = $link->query("SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id IN (10,11,12)");
                if ($select->num_rows > 0) {
                    while ($rowfac1 = $select->fetch_assoc()) {
                        $cas = $rowfac1['indicator_id'];
                        if ($cas == 10) {
                            $etat = ' 1 ';
                        }
                        if ($cas == 11) {
                            $etat =  ' 2 ';
                        }
                        if ($cas == 12) {
                            $etat =  ' 3 ';
                        }
                    }
                } else {
                    $etat = '';
                }

                $i = 0;
                if (!empty($code)) {
                    $diag = '';
                    $diag .= ' <br> ';
                    $products = $link->query("SELECT * FROM diagnostic,diag_client WHERE diag_client.client_id=$code AND diag_client.diag_id=diagnostic.id AND diag_client.date='$date'");
                    if (!$products) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    if ($qry = mysqli_num_rows($products) > 0) {
                        while ($row = $products->fetch_assoc()) {
                            $i++;
                            $diag .= '  ' . $i . '-' . $row['diagnostic'] . ' <br> ';
                        }
                    } else {
                        $diag = '';
                    }
                }

                $i = 0;
                if (!empty($code)) {
                    $diag2 = '';
                    $diag2 .= ' <br> ';
                    $products = $link->query("SELECT * FROM diagnostic,diag_client WHERE diag_client.client_id=$code AND diag_client.diag_id_sec=diagnostic.id AND diag_client.date='$date'");
                    if (!$products) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    if ($qry = mysqli_num_rows($products) > 0) {
                        while ($row = $products->fetch_assoc()) {
                            $i++;
                            $diag2 .= '  ' . $i . '-' . $row['diagnostic'] . ' <br> ';
                        }
                    } else {
                        $diag2 = '';
                    }
                }

                $ii = 0;
                if (!empty($code)) {
                    $traitmnt = '';
                    $products = $link->query("SELECT description FROM orders,products WHERE orders.client_id=$code AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$date'");
                    if (!$products) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    if ($qry = mysqli_num_rows($products) > 0) {
                        while ($row = $products->fetch_assoc()) {
                            $itm = $row['description'];
                            $ii++;
                            $pos = $link->query("SELECT posologie FROM posologie WHERE item='$itm' AND client_id='$code' AND date='$date'");
                            if (!$pos) {
                                die('Could not get data: ' . mysqli_error($link));
                            }
                            if ($qry = mysqli_num_rows($pos) > 0) {
                                while ($rowp = $pos->fetch_assoc()) {
                                    $posol = $rowp['posologie'];
                                    $traitmnt .= '&nbsp;&nbsp;' . $ii . '-' . $itm . '<b>(<font color="red">' . $posol . '</font>)</b><br>';
                                }
                            }
                        }
                    } else {
                        $traitmnt = '';
                    }
                }
                //===================================================

                $select = $link->query("SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id IN (13,14,15,16)");
                if ($select->num_rows > 0) {
                    while ($rowfac1 = $select->fetch_assoc()) {
                        $cas = $rowfac1['indicator_id'];
                        if ($cas == 13) {
                            $dep = 'P <br> ';
                        }
                        if ($cas == 14) {
                            $dep = 'N ';
                        }
                        if ($cas == 15) {
                            $dep = 'PF ';
                        }
                        if ($cas == 16) {
                            $dep = 'PA  ';
                        }
                    }
                } else {
                    $dep = '';
                }
                //===================================================

                $select = $link->query("SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id IN (17,18,19,20)");
                if ($select->num_rows > 0) {
                    while ($rowfac1 = $select->fetch_assoc()) {
                        $cas = $rowfac1['indicator_id'];
                        if ($cas == 17) {
                            $dep_nutr = 'P ';
                        }
                        if ($cas == 18) {
                            $dep_nutr = 'N ';
                        }
                        if ($cas == 19) {
                            $dep_nutr = 'PF ';
                        }
                        if ($cas == 20) {
                            $dep_nutr = 'PA  ';
                        }
                    }
                } else {
                    $dep_nutr = '';
                }
                //===================================================

                $select = $link->query("SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id IN (31,32,33,34)");
                if ($select->num_rows > 0) {
                    while ($rowfac1 = $select->fetch_assoc()) {
                        $cas = $rowfac1['indicator_id'];
                        if ($cas == 31) {
                            $ncd = 'P ';
                        }
                        if ($cas == 32) {
                            $ncd = 'N ';
                        }
                        if ($cas == 33) {
                            $ncd = 'PF ';
                        }
                        if ($cas == 34) {
                            $ncd = 'PA  ';
                        }
                    }
                } else {
                    $ncd = '';
                }

                //===================================================

                $select = $link->query("SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id IN (28,29,30)");
                if ($select->num_rows > 0) {
                    while ($rowfac1 = $select->fetch_assoc()) {
                        $cas = $rowfac1['indicator_id'];
                        if ($cas == 28) {
                            $vih = 'P ';
                        }
                        if ($cas == 29) {
                            $vih = 'N ';
                        }
                        if ($cas == 30) {
                            $vih = 'PF ';
                        }
                    }
                } else {
                    $vih = '';
                }

                //===================================================

                $select = $link->query("SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id IN (35,36)");
                if ($select->num_rows > 0) {
                    while ($rowfac1 = $select->fetch_assoc()) {
                        $cas = $rowfac1['indicator_id'];
                        if ($cas == 35) {
                            $hours = 'O ';
                        }
                        if ($cas == 36) {
                            $hours = 'N ';
                        }
                    }
                } else {
                    $hours = '';
                }

                //===================================================

                $select = $link->query("SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id IN (26,27)");
                if ($select->num_rows > 0) {
                    while ($rowfac1 = $select->fetch_assoc()) {
                        $cas = $rowfac1['indicator_id'];
                        if ($cas == 26) {
                            $tb = 'Y ';
                        }
                        if ($cas == 27) {
                            $tb = 'N ';
                        }
                    }
                } else {
                    $tb = '';
                }
                //===================================================
                $res = '';
                $select = $link->query("SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id IN (21,22,23,24,25)");
                if ($select->num_rows > 0) {
                    while ($rowfac1 = $select->fetch_assoc()) {
                        $cas = $rowfac1['indicator_id'];
                        if ($cas == 21) {
                            $res = 'A ';
                        }
                        if ($cas == 22) {
                            $res = 'H ';
                        }
                        if ($cas == 23) {
                            $res = 'R ';
                        }
                        if ($cas == 24) {
                            $res = 'C ';
                        }
                        if ($cas == 25) {
                            $res = 'D ';
                        }
                    }
                }
                //-----------Temperature--------------
                $query3 = $link->query("SELECT value FROM evaluations_old WHERE indicator_id=37 AND date='$date' AND client_id=$code");
                while ($row3 = $query3->fetch_assoc()) {
                    $Temperature = $row3['value'];
                }
                // $howmany = count($code);

                $data[] = [
                    "no" => $k,
                    "mensuel" => $mensuel,
                    "jour" => $jour,
                    "date" => $date,
                    "period" => $per,
                    "code" => $code,
                    "bene" => $bene,
                    "chef" => $chef,
                    "district" => $district,
                    "sector" => $sector,
                    "cellule" => $cellule,
                    "cellule" => $cellule,
                    "chw" => $chw,
                    "hd" => $hd,
                    "nc_ac" => $nc_ac,
                    "Statut" => $Statut,
                    "mois11" => $mois11,
                    "years1_4" => $years1_4,
                    "years5_9" => $years5_9,
                    "years10_14" => $years10_14,
                    "years15_19" => $years15_19,
                    "years20_24" => $years20_24,
                    "years25_29" => $years25_29,
                    "years30_34" => $years30_34,
                    "years35_49" => $years35_49,
                    "years50_70" => $years50_70,
                    "years70" => $years70,
                    "sex" => $sex,
                    "kg" => $kg,
                    "taille" => $taille,
                    "plaintes" => $plaintes,
                    "tb" => $tb,
                    "vih" => $vih,
                    "dep" => $dep,
                    "dep_nutr" => $dep_nutr,
                    "ncd" => $ncd,
                    "hours" => $hours,
                    "Temperature" => $Temperature,
                    "exam" => $exam,
                    "resultt" => $resultt,
                    "etat" => $etat,
                    "etat" => $etat,
                    "diag" => $diag,
                    "diag2" => $diag2,
                    "traitmnt" => $traitmnt,
                    "res" => $res,
                    "insur" => $insur,
                    "insur_code" => $insur_code

                ];
            }
        }
    }
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    $fh = fopen($cashFile, 'w');
    fwrite($fh, $json);
    fclose($fh);
    // echo $json;
    $cache = $link->query("UPDATE `evaluations_old` SET `cache`=1 WHERE client_id=$code ");
}
$end = microtime(true);
echo '<b>' . round($end - $start, 4) . '----:Number of client got in JSON Now :</b>';
