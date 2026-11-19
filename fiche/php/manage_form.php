<?php
if(isset($_POST['date'])){
    // echo 'Post'.$_POST['date'];
    $date = $_POST['date'];
}

if(isset($_GET['date'])){
    // echo 'Get'.$_GET['date'];
    $date = $_GET['date'];
}


$products1 = mysqli_query($link, "SELECT DISTINCT voucher_no,voucher_rssb, client_id,date FROM orders WHERE date='$date' AND voucher_rssb != 0");
if (!$products1) {
    die('Could not get data: ' . mysqli_error($link));
}
while ($row1 = mysqli_fetch_array($products1, MYSQLI_ASSOC)) {
    $id = $row1['client_id'];
    $vn = $row1['voucher_no'];
    $vrssb = $row1['voucher_rssb'];

    $section = "SELECT * FROM orders WHERE client_id='$id' AND date='$date'  and deleted=0 ORDER BY time ASC LIMIT 1"; // get the location 
    $retval = mysqli_query($link, $section);
    if (!$retval) {
        die('Could not get data: ' . mysqli_error($link));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $tim = $row['date'];
    }

    $qry = "UPDATE orders SET printed=1 WHERE client_id='$id' AND date='$date'";
    $qry_run = mysqli_query($link, $qry);
    if (!$qry_run) {
        die('Could not Update data :' . mysqli_error($link));
    }

    if (!empty($id)) {
        $c1 = '<u><b>&nbsp;' . $vn . '</b></u><i><font color="blue">&nbsp;&nbsp;CODE:' . $id . '</font></i><br>';
    }
}

$section = mysqli_query($link, "SELECT * FROM clients WHERE client_id='$id'"); // get the location 
if (!$section) {
    die('Could not get data: ' . mysqli_error($link));
}
while ($section_row = mysqli_fetch_array($section, MYSQLI_ASSOC)) {
    $client_id = $section_row['client_id'];
    $insurance = $section_row['insurance'];
    $insurance_code = $section_row['insurance_code'];
    $cate = $section_row['categorie'];
    $famille = $section_row['famille'];
    $chef = $section_row['chef'];
    $beneficiary = $section_row['beneficiary'];
    $serie = $section_row['serie'];
    $adherent = $section_row['adherent'];
    $department_aff = $section_row['department_aff'];
    $age = $section_row['age'];
    $sex = $section_row['sex'];
    $prisoner = $section_row['prisoner'];
    $police = $section_row['police'];
    $date1 = $section_row['date'];
    $mois = $section_row['mois'];
    $time = $section_row['time'];
}

// district
$distr = mysqli_query($link, "SELECT * FROM address  LIMIT 1"); // get the location 
if (!$distr) {
    die('Could not get data: ' . mysqli_error($link));
}
while ($district_row = mysqli_fetch_array($distr, MYSQLI_ASSOC)) {
    $district = $district_row['district'];
    $section1 = $district_row['hc'];
    $hc = strtoupper($district_row['hc']);
}

// consommables

// $cons = 0;
// $tot = 0;
// if (!empty($id)) {
//     $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id 
//     AND client_id=$id AND orders.type='consultation' AND orders.date='$date'";
//     $retval = mysqli_query($link, $products);
//     if (!$retval) {
//         die('Could not get data: ' . mysqli_error($link));
//     }
//     while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
//         $nurse_id = $row['user'];
//         $cons += $row['unityp'];
//     }
// }

// // Ambulance

// $i = 0;
// $tot = 0;
// $amb = 0;
// $amb_not = 0;
// if (!empty($id)) {
//     $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id 
//     AND client_id=$id AND orders.type='ambulance' AND orders.date='$date'";
//     $retval = mysqli_query($link, $products);
//     if (!$retval) {
//         die('Could not get data: ' . mysqli_error($link));
//     }
//     while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
//         $qttya = $row['quantity'];
//         $unitpa = $row['unityp'];
//         $tot = $row['quantity'] * $row['unityp'];
//         if ($row['insured'] == '1')
//             $amb += $tot;
//         else
//             $amb_not += $tot;
//         if ($row['insured'] == '1') {
//             $i++;
//             // $output.='<b>&nbsp;'.$i.'-'.$row['act'].'</b><br>';
//         }
//     }
// }

// if (!empty($id)) {
//     $products = "SELECT * FROM orders WHERE client_id=$id AND type='ambulance' AND date='$date'";
//     $retval = mysqli_query($link, $products);
//     if (!$retval) {
//         die('Could not get data: ' . mysqli_error($link));
//     }
//     while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
//         $qttya = $row['quantity'];
//         $unitpa = $row['unityp'];
//         $tot = $row['quantity'] * $row['unityp'];
//         if ($row['insured'] == '1')
//             $amb += $tot;
//         else
//             $amb_not += $tot;
//         $i++;
//         if ($row['insured'] == '1') {
//             // $output.='&nbsp;'.$row['quantity'].'KM<br>'; 
//         }
//     }
// }

// if (!empty($id)) {
//     $qttya = 0;
//     $unitpa = 0;
//     $products = "SELECT * FROM orders WHERE client_id=$id AND type='ambulance' AND date='$date'";
//     $retval = mysqli_query($link, $products);
//     if (!$retval) {
//         die('Could not get data: ' . mysqli_error($link));
//     }
//     while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
//         $qttya = $row['quantity'];
//         $unitpa = $row['unityp'];
//         $tot = $row['quantity'] * $row['unityp'];
//         if ($row['insured'] == '1')
//             $amb += $tot;
//         else
//             $amb_not += $tot;
//         if ($row['insured'] == '1') {
//             $i++;
//             // $output.='&nbsp;'.$row['unityp'].'Frw<br>';
//         }
//     }
// }

// $total4 = $qttya * $unitpa;
// if (!empty($id)) {
//     $qttya = 0;
//     $unitpa = 0;
//     $products = "SELECT * FROM orders WHERE client_id=$id AND type='ambulance' AND date='$date'";
//     $retval = mysqli_query($link, $products);
//     if (!$retval) {
//         die('Could not get data: ' . mysqli_error($link));
//     }
//     while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
//         if ($row['insured'] == '1') {
//             // $output.= $total4.'Frw'; 	
//         }
//     }
// }

// // Medicines/Médicaments

// $i = 0;
// $tot = 0;
// $med = 0;
// $med_not = 0; //not insured medecines 
// $total2 = 0;
// $a = 0;
// $b = 0;
// if (!empty($id)) {
//     $products = "SELECT * FROM orders,products WHERE orders.item=products.prod_id 
//     AND orders.client_id=$id AND orders.type='med' AND orders.date='$date' AND orders.insured=1";
//     $retval = mysqli_query($link, $products);
//     if (!$retval) {
//         die('Could not get data: ' . mysqli_error($link));
//     }
//     while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
//         $unitpm = $row['unityp'];
//         $itm = $row['description'];
//         $itx = $row['item'];
//         $qtty = $row['quantity'];
//         $tot = $row['quantity'] * $row['unityp'];
//         if ($row['insured'] == '1')
//             $med += $tot;
//         else
//             $med_not += $tot;
//         $i++;
//         $output .= '<b>&nbsp;' . $i . '-' . $row['description'] . '</b>';

//         $pducts = "SELECT * FROM posologie WHERE posologie.prod_id=$itx 
//         AND posologie.client_id=$id AND date='$date'";
//         $rval = mysqli_query($link, $pducts);
//         if (!$rval) {
//             die('Could not get data: ' . mysqli_error($link));
//         }
//         if (mysqli_num_rows($rval) > 0) {
//             while ($rowbv = mysqli_fetch_array($rval, MYSQLI_ASSOC)) {
//                 $posol = $rowbv['posologie'];
//                 $output .= '<b>(<font color="green">' . $posol . '</font>)</b><br>';
//             }
//         } else {
//             $output .= '<br>';
//         }
//     }
//     $total2 += $med;
// }

// if (!empty($id)) {
//     $products = "SELECT * FROM orders WHERE client_id=$id AND type='med' 
//     AND date='$date' AND orders.insured=1";
//     $retval = mysqli_query($link, $products);
//     if (!$retval) {
//         die('Could not get data: ' . mysqli_error($link));
//     }
//     while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
//         $unitpm = $row['unityp'];
//         $qtty = $row['quantity'];
//         $tot = $row['quantity'] * $row['unityp'];
//         if ($row['insured'] == '1')
//             $med += $tot;
//         else
//             $med_not += $tot;
//         $i++;
//         $output .= '<b>&nbsp;' . $row['quantity'] . '</b><br>';
//     }
// }

// if (!empty($id)) {
//     $products = "SELECT * FROM orders WHERE client_id=$id AND type='med' 
//     AND date='$date' AND orders.insured=1";
//     $retval = mysqli_query($link, $products);
//     if (!$retval) {
//         die('Could not get data: ' . mysqli_error($link));
//     }
//     while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
//         $unitpm = $row['unityp'];
//         $qtty = $row['quantity'];
//         $tot = $row['quantity'] * $row['unityp'];
//         if ($row['insured'] == '1')
//             $med += $tot;
//         else
//             $med_not += $tot;
//         $i++;
//         $output .= '<b>&nbsp;' . $row['unityp'] . 'Frw</b><br>';
//     }
// }

// if (!empty($id)) {
//     $products = "SELECT * FROM orders WHERE client_id=$id AND type='med' 
//     AND date='$date' AND orders.insured=1";
//     $retval = mysqli_query($link, $products);
//     if (!$retval) {
//         die('Could not get data: ' . mysqli_error($link));
//     }
//     while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
//         $unitpm = $row['unityp'];
//         $qtty = $row['quantity'];
//         $tot = $row['quantity'] * $row['unityp'];
//         $output .= '<b>&nbsp;' . $tot . 'Frw</b><br>';
//     }
// }

// // Medical procedures

// $i = 0;
// $totc = 0;
// $conso = 0;
// $conso_not = 0;
// $total1 = 0;
// if (!empty($id)) {
//     $products = "SELECT * FROM orders WHERE client_id=$id 
//     AND (type='consommable' OR type='soins') AND date='$date'";
//     $retval = mysqli_query($link, $products);
//     if (!$retval) {
//         die('Could not get data: ' . mysqli_error($link));
//     }
//     while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
//         $ity = $row['item'];
//         $tp = $row['type'];
//         $unitpc = $row['unityp'];
//         $qttyc = $row['quantity'];
//         $totc = $row['quantity'] * $row['unityp'];
//         if ($row['insured'] == '1')
//             $conso += $totc;
//         else
//             $conso_not += $totc;
//         if ($row['insured'] == '1') {
//             if ($tp == 'soins') {
//                 $pr = "SELECT * FROM acts WHERE act_id='$ity'";
//                 $re = mysqli_query($link, $pr);
//                 if (!$re) {
//                     die('Could not get data: ' . mysqli_error($link));
//                 }
//                 while ($rxow = mysqli_fetch_array($re, MYSQLI_ASSOC)) {
//                     $i++;
//                     $output .= '<b>&nbsp;' . $i . '-' . $rxow['act'] . '</b><br>';
//                 }
//             }

//             if ($tp == 'consommable') {
//                 $pr = "SELECT * FROM consommables WHERE id='$ity'";
//                 $re = mysqli_query($link, $pr);
//                 if (!$re) {
//                     die('Could not get data: ' . mysqli_error($link));
//                 }
//                 while ($rxow = mysqli_fetch_array($re, MYSQLI_ASSOC)) {
//                     $i++;
//                     $output .= '<b>&nbsp;' . $i . '-' . $rxow['name_consommable'] . '</b><br>';
//                 }
//             }
//         }
//     }
//     $total1 += $conso;
// }


// if (!empty($id)) {
//     $products = "SELECT * FROM orders WHERE client_id=$id 
//     AND (type='consommable' OR type='soins') AND date='$date'";
//     $retval = mysqli_query($link, $products);
//     if (!$retval) {
//         die('Could not get data: ' . mysqli_error($link));
//     }
//     while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
//         $unitpc = $row['unityp'];
//         $qttyc = $row['quantity'];
//         $totc = $row['quantity'] * $row['unityp'];
//         if ($row['insured'] == '1')
//             $conso += $totc;
//         else
//             $conso_not += $totc;
//         if ($row['insured'] == '1') {
//             $i++;
//             $output .= '<b>&nbsp;' . $row['quantity'] . '</b><br>';
//         }
//     }
// }

// if (!empty($id)) {
//     $products = "SELECT * FROM orders WHERE client_id=$id 
//     AND (type='consommable' OR type='soins') AND date='$date'";
//     $retval = mysqli_query($link, $products);
//     if (!$retval) {
//         die('Could not get data: ' . mysqli_error($link));
//     }
//     while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
//         $unitpc = $row['unityp'];
//         $qttyc = $row['quantity'];
//         $totc = $row['quantity'] * $row['unityp'];
//         if ($row['insured'] == '1')
//             $conso += $totc;
//         else
//             $conso_not += $totc;
//         if ($row['insured'] == '1') {
//             $i++;
//             $output .= '<b>&nbsp;' . $row['unityp'] . 'Frw</b><br>';
//         }
//     }
// }


// if (!empty($id)) {
//     $products = "SELECT * FROM orders WHERE client_id=$id 
//     AND (type='consommable' OR type='soins') AND date='$date'";
//     $retval = mysqli_query($link, $products);
//     if (!$retval) {
//         die('Could not get data: ' . mysqli_error($link));
//     }
//     while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
//         $unitpc = $row['unityp'];
//         $qttyc = $row['quantity'];
//         $totc = $row['quantity'] * $row['unityp'];
//         if ($row['insured'] == '1') {
//             $output .= '<b>&nbsp;' . $totc . 'Frw</b><br>';
//         }
//     }
// }

// Hospitalization/Hospitalisation

// if (!empty($id)) {
//     $products = "SELECT * FROM hospital WHERE client_id=$id AND date='$date'";
//     $retval = mysqli_query($link, $products);
//     if (!$retval) {
//         die('Could not get data: ' . mysqli_error($link));
//     }
//     if (mysqli_num_rows($retval) > 0) {
//         while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
//             $output .= ':<b><u>&nbsp;' . $row['entry_date'] . '</u></b>';
//         }
//     } else {
//         $output .= ': ...................';
//     }
// }
// $output .= ' 
//             <br> To/Au';
// if (!empty($id)) {
//     $products = "SELECT * FROM hospital WHERE client_id=$id AND date='$date'";
//     $retval = mysqli_query($link, $products);
//     if (!$retval) {
//         die('Could not get data: ' . mysqli_error($link));
//     }
//     if (mysqli_num_rows($retval) > 0) {
//         while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
//             $output .= ':<b><u>&nbsp;' . $row['exit_date'] . '</u></b>';
//         }
//     } else {
//         $output .= ': ...................';
//     }
// }

// $i = 0;
// $tot = 0;
// $hosp = 0;
// $hosp_not = 0;
// $total3 = 0;
// if (!empty($id)) {
//     $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id 
//     AND client_id=$id AND orders.type='hospitalisation' AND orders.date='$date'";
//     $retval = mysqli_query($link, $products);
//     if (!$retval) {
//         die('Could not get data: ' . mysqli_error($link));
//     }
//     while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
//         $unitph = $row['unityp'];
//         $qttyh = $row['quantity'];
//         $tot = $row['quantity'] * $row['unityp'];
//         if ($row['insured'] == '1')
//             $hosp += $tot;
//         else
//             $hosp_not += $tot;
//         $i++;
//         $output .= '<b>&nbsp;' . $i . '-' . $row['act'] . '</b><br>';
//     }
//     $total3 += $hosp;
// }

// if (!empty($id)) {
//     $products = "SELECT * FROM orders WHERE client_id=$id AND type='hospitalisation' AND date='$date'";
//     $retval = mysqli_query($link, $products);
//     if (!$retval) {
//         die('Could not get data: ' . mysqli_error($link));
//     }
//     while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
//         $unitph = $row['unityp'];
//         $qttyh = $row['quantity'];
//         $tot = $row['quantity'] * $row['unityp'];
//         if ($row['insured'] == '1')
//             $hosp += $tot;
//         else
//             $hosp_not += $tot;
//         $i++;
//         $output .= '&nbsp;' . $row['quantity'] . '<br>';
//     }
// }


// if (!empty($id)) {
//     $products = "SELECT * FROM orders WHERE client_id=$id AND type='hospitalisation' AND date='$date'";
//     $retval = mysqli_query($link, $products);
//     if (!$retval) {
//         die('Could not get data: ' . mysqli_error($link));
//     }
//     while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
//         $unitph = $row['unityp'];
//         $qttyh = $row['quantity'];
//         $tot = $row['quantity'] * $row['unityp'];
//         if ($row['insured'] == '1')
//             $hosp += $tot;
//         else
//             $hosp_not += $tot;
//         $i++;
//         $output .= '&nbsp;' . $row['unityp'] . 'Frw<br>';
//     }
// }

// Laboratory

// $lab = 0;
// $lab_not = 0; //lab not covered by the insurance 
// $i = 0;
// $total = 0;
// if (!empty($id)) {
//     $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id 
//     AND client_id=$id AND orders.type='laboratoire' AND orders.date='$date'";
//     $retval = mysqli_query($link, $products);
//     if (!$retval) {
//         die('Could not get data: ' . mysqli_error($link));
//     }
//     while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
//         $i++;
//         $unitpl = $row['unityp'];
//         $itm = $row['item'];
//         $qttyl = $row['quantity'];
//         if ($row['insured'] == '1') {
//             $retval1s = mysqli_query($link, "SELECT count(pos_neg_result) AS cn FROM lab_results WHERE 
//             exam_id='$itm' AND client_id='$id' AND date='$date'");
//             if (!$retval1s) {
//                 die('Could not get data: ' . mysqli_error($link));
//             }
//             while ($rowz = mysqli_fetch_array($retval1s, MYSQLI_ASSOC)) {
//                 $azjm = $rowz['cn'];
//                 if ($azjm < 1) {
//                     $lab += 0;
//                 } else {
//                     $lab += $row['unityp'];
//                 }
//             }
//         } //calculation for insured services 
//         else {
//             $lab_not += $row['unityp'];
//         } //calculation for not insured services 
//         $output .= '<b>&nbsp;' . $i . '-' . $row['act'] . '</b>';
//         $pducts = "SELECT * FROM lab_results WHERE lab_results.exam_id=$itm 
//         AND lab_results.client_id=$id AND date='$date'";
//         $rval = mysqli_query($link, $pducts);
//         if (!$rval) {
//             die('Could not get data: ' . mysqli_error($link));
//         }
//         if (mysqli_num_rows($rval) > 0) {
//             while ($rowbv = mysqli_fetch_array($rval, MYSQLI_ASSOC)) {
//                 $azm = $rowbv['pos_neg_result'];
//                 $azc = $rowbv['comment'];
//                 if ($azm == '1') {
//                     $output .= '<b>(<font color="red">Positive</font>)</b>';
//                     '</b><br>';
//                 } elseif ($azm == '3') {
//                     $output .= '<b>(<font color="green">Negative</font>)</b>';
//                     '</b><br>';
//                 } elseif ($azm == '4') {
//                     $output .= '<b>(<font color="red">Not Done</font>)</b>';
//                     '</b><br>';
//                 } elseif ($azm == '2') {
//                     $output .= '<b>(<font color="blue">' . $azc . '</font>)</b>';
//                     '</b><br>';
//                 } else {
//                     $output .= '<b>(<font color="violet">' . $azm . '</font>)</b>';
//                     '</b><br>';
//                 }
//                 $output .= '<br>';
//             }
//         } else {
//             $output .= '<br>';
//         }
//     }
//     $total += $lab;
// }

// if (!empty($id)) {
//     $products = "SELECT * FROM orders WHERE client_id=$id AND type='laboratoire' AND date='$date'";
//     $retval = mysqli_query($link, $products);
//     if (!$retval) {
//         die('Could not get data: ' . mysqli_error($link));
//     }
//     while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
//         $i++;
//         $actd = $row['item'];
//         $unitpl = $row['unityp'];
//         $qttyl = $row['quantity'];
//         if ($row['insured'] == '1') {
//             $retval1s = mysqli_query($link, "SELECT count(pos_neg_result) AS cn FROM lab_results 
//             WHERE exam_id='$actd' AND client_id='$id' AND date='$date'");
//             if (!$retval1s) {
//                 die('Could not get data: ' . mysqli_error($link));
//             }
//             while ($rowz = mysqli_fetch_array($retval1s, MYSQLI_ASSOC)) {
//                 $azjm = $rowz['cn'];
//                 if ($azjm < 1) {
//                     $lab += 0;
//                 } else {
//                     $lab += $row['unityp'];
//                 }
//             }
//         } //calculation for insured services
//         else
//             $lab_not += $row['unityp']; //calculation for not insured services 
//         $output .= '&nbsp;' . $row['quantity'] . '<br>';
//     }
// }

// if (!empty($id)) {
//     $products = "SELECT * FROM orders WHERE client_id=$id AND type='laboratoire' AND date='$date'";
//     $retval = mysqli_query($link, $products);
//     if (!$retval) {
//         die('Could not get data: ' . mysqli_error($link));
//     }
//     while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
//         $i++;
//         $acd = $row['item'];
//         $unitpl = $row['unityp'];
//         $qttyl = $row['quantity'];
//         if ($row['insured'] == '1') {
//             $retval1s = mysqli_query($link, "SELECT count(pos_neg_result) AS cn FROM lab_results 
//             WHERE exam_id='$acd' AND client_id='$id' AND date='$date'");
//             if (!$retval1s) {
//                 die('Could not get data: ' . mysqli_error($link));
//             }
//             while ($rowz = mysqli_fetch_array($retval1s, MYSQLI_ASSOC)) {
//                 $azjm = $rowz['cn'];
//                 if ($azjm < 1) {
//                     $lab += 0;
//                 } else {
//                     $lab += $row['unityp'];
//                 }
//             }
//         } //calculation for insured services
//         else {
//             $lab_not += $row['unityp'];
//         } //calculation for not insured services 
//         $retval1s = mysqli_query($link, "SELECT count(pos_neg_result) AS cn FROM lab_results 
//         WHERE exam_id='$acd' AND client_id='$id' AND date='$date'");
//         if (!$retval1s) {
//             die('Could not get data: ' . mysqli_error($link));
//         }
//         while ($rowz = mysqli_fetch_array($retval1s, MYSQLI_ASSOC)) {
//             $azjm = $rowz['cn'];
//             if ($azjm < 1) {
//                 $output .= '&nbsp;0Frw<br>';
//             } else {
//                 $output .= '&nbsp;' . $row['unityp'] . 'Frw<br>';
//             }
//         }
//     }
// }

// if (!empty($id)) {
//     $products = "SELECT * FROM orders WHERE client_id=$id AND type='laboratoire' AND date='$date'";
//     $retval = mysqli_query($link, $products);
//     if (!$retval) {
//         die('Could not get data: ' . mysqli_error($link));
//     }
//     while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
//         $ite = $row['item'];
//         $retval1s = mysqli_query($link, "SELECT count(pos_neg_result) AS cn FROM lab_results 
//         WHERE exam_id='$ite' AND client_id='$id' AND date='$date'");
//         if (!$retval1s) {
//             die('Could not get data: ' . mysqli_error($link));
//         }
//         while ($rowz = mysqli_fetch_array($retval1s, MYSQLI_ASSOC)) {
//             $azjm = $rowz['cn'];
//             if ($azjm < 1) {
//                 $output .= '&nbsp;0Frw<br>';
//             } else {
//                 $output .= '<b>&nbsp;' . $row['quantity'] * $row['unityp'] . 'Frw</b><br>';
//             }
//         }
//     }
// }
?>