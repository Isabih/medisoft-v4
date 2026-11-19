<?php
error_reporting(1 | 0);
require('connect_pdo.php');
require_once('config/tcpdf_config.php');
require_once('tcpdf.php');

$date = $_GET['date'];
$id = $_GET['client_id'];
$vn = $_GET['vn'];

$connect = mysqli_connect("localhost", "root", "raymond1", "rugarama");
$section = "SELECT * FROM orders WHERE client_id='$id' AND date='$date' ORDER BY time ASC LIMIT 1"; // get the location 
$retval = mysqli_query($connect, $section);
if (! $retval) {
    die('Could not get data: hhhh ' . mysqli_error($connect));
}
while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
    $tim = $row['date'];
}

$section = "SELECT * FROM patients WHERE patient_id='$id'"; // get the location 
$retval = mysqli_query($connect, $section);
if (! $retval) {
    die('Could not get data: ' . mysqli_error($connect));
}
while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
    $client_id = $row['patient_id'];
    $insurance = $row['insurance'];
    $insurance_code = $row['insurance_code'];
    $cate = $row['categorie'];
    $famille = $row['famille'];
    $chef = $row['chef'];
    $beneficiary = $row['beneficiary'];
    $serie = $row['serie'];
    $adherent = $row['adherent'];
    $department_aff = $row['department_aff'];
    $age = $row['age'];
    $sex = $row['sex'];
    $police = $row['police'];
    $date1 = $row['date'];
    $mois = $row['mois'];
    $time = $row['time'];
}

// Health facility name//////////////////////////////////
$section = "SELECT * FROM address  LIMIT 1"; // get the location 
$retval = mysqli_query($connect, $section);
if (! $retval) {
    die('Could not get data: ' . mysqli_error($connect));
}
while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
    $district = $row['district'];
    $section1 = $row['hc'];
    $regi = strtoupper($row['hc']);
}
// Health facility name//////////////////////////////////

// PATIENT INFORMATION//////////////////////////
if ($department_aff == 'Z') {
    $zone = '<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
} else {
    $zone = '<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
}


if ($department_aff == 'HZ') {
    $hzone = '<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
} else {
    $hzone = '<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
}


if ($department_aff == 'HD') {
    $hd = '<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
} else {
    $hd = '<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
}

if ($sex == 'F') {
    $female = '<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
} else {
    $female = '<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
}

if ($sex == 'M') {
    $male = '<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
} else {
    $male = '<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
}
// PATIENT INFORMATION//////////////////////////

// DETAILS OF MEDICAL///////////////////////////
if (!empty($id)) {
    $products = "SELECT * FROM orders WHERE client_id=$id AND type='hospitalisation' AND date='$date'";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    if ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC) > 0) {
        $outpatient = '<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
    } else {
        $outpatient = '<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
    }

    if ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC) > 0) {
        $inpatient = '<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
    } else {
        $inpatient = '<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
    }
}


$pos = "SELECT cases FROM orders WHERE date='$date' AND client_id='$id' AND cases=1";
$retval1 = mysqli_query($connect, $pos);
if (! $retval1) {
    die('Could not get data: ' . mysqli_error($connect));
}

if (mysqli_num_rows($retval1) > 0) {
    while ($rowp = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
        $cas = $rowp['cases'];
    }
}

if ($cas == 0) {
    $newcase = '<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
} else {
    $newcase = '<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
}

if ($cas == 1) {
    $oldcase = '<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" />';
} else {
    $oldcase = '<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" />';
}
// DETAILS OF MEDICAL///////////////////////////

// DIAGNOSTIC//////////////////////////////////

if (!empty($id)) {
    $products = "SELECT * FROM diag_client,diagnostic WHERE diag_client.diag_id=diagnostic.id AND diag_client.client_id=$id AND diag_client.date='$date'";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $nurses = $row['user'];
        $diagnostic .= '<i><b>&nbsp;&nbsp;&nbsp;- <font color="blue">' . $row['diagnostic'] . '</font></b></i><br>';
    }
}

//-------- diagnostic-----------//

$cons = 0;
$tot = 0;
if (!empty($id)) {
    $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='consultation' AND orders.date='$date'";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $nurse_id = $row['user'];
        $cons += $row['unityp'];
        $act = '<b>&nbsp;' . $row['act'] . '</b><br>';
    }
}

if (!empty($id)) {
    $products = "SELECT * FROM orders WHERE client_id=$id AND type='consultation' AND date='$date'";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $con_qtte = '&nbsp;' . $row['quantity'] . '<br>';
    }
}

if (!empty($id)) {
    $products = "SELECT * FROM orders WHERE client_id=$id AND type='consultation' AND date='$date'";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $con_unityp = '&nbsp;' . $row['unityp'] . 'Frw<br>';
    }
}

if (!empty($id)) {
    $products = "SELECT * FROM orders WHERE client_id=$id AND type='consultation' AND date='$date'";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $con_tot = '<b>&nbsp;' . $row['unityp'] * $row['quantity'] . 'Frw</b><br>';
    }
}

$lab = 0;
$lab_not = 0; //lab not covered by the insurance 
$i = 0;
$total = 0;
if (!empty($id)) {
    $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='laboratoire' AND orders.date='$date'";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $i++;
        $unitpl = $row['unityp'];
        $itm = $row['item'];
        $qttyl = $row['quantity'];
        if ($row['insured'] == '1')
            $lab += $row['unityp']; //calculation for insured services 
        else
            $lab_not += $row['unityp']; //calculation for not insured services 
        $labo_act .= '<b>&nbsp;' . $i . '-' . $row['act'] . '</b>';

        $pos = "SELECT pos_neg_result,comment FROM lab_results WHERE exam_id='$itm' AND client_id='$id' AND date='$date' ";
        $retval1 = mysqli_query($connect, $pos);
        if (! $retval1) {
            die('Could not get data: ' . mysqli_error($connect));
        }
        while ($rowp = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
            // $azm=$rowp['pos_neg_result'];			 
            // $azc=$rowp['comment'];			 
            //   if($azm==1){
            //     $labo_act.='<b>(<font color="red">Positive</font>)</b>';
            //     '</b><br>';				 				  
            //   }elseif($azm==3){
            //     $labo_act.='<b>(<font color="green">Negative</font>)</b>';
            //     '</b><br>';	
            //   }else{
            //     $labo_act.='<b>(<font color="red">'.$azc.'</font>)</b>';
            //     '</b><br>';	
            //   }
        }
        $labo_act .= '<br>';
    }
    $total += $lab;
}


if (!empty($id)) {
    $products = "SELECT * FROM orders WHERE client_id=$id AND type='laboratoire' AND date='$date'";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $i++;
        $unitpl = $row['unityp'];
        $qttyl = $row['quantity'];
        if ($row['insured'] == '1')
            $lab += $row['unityp']; //calculation for insured services 
        else
            $lab_not += $row['unityp']; //calculation for not insured services 
        $labo_qtte .= '&nbsp;' . $row['quantity'] . '<br>';
    }
}

if (!empty($id)) {
    $products = "SELECT * FROM orders WHERE client_id=$id AND type='laboratoire' AND date='$date'";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $i++;
        $unitpl = $row['unityp'];
        $qttyl = $row['quantity'];
        if ($row['insured'] == '1')
            $lab += $row['unityp']; //calculation for insured services 
        else
            $lab_not += $row['unityp']; //calculation for not insured services 
        $labo_unityp .= '&nbsp;' . $row['unityp'] . 'Frw<br>';
    }
}

if (!empty($id)) {
    $products = "SELECT * FROM orders WHERE client_id=$id AND type='laboratoire' AND date='$date'";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $labo_tot .= '<b>&nbsp;' . $row['quantity'] * $row['unityp'] . 'Frw</b><br>';
    }
}

// --------------Hospitalization/Hospitalisation---------------

if (!empty($id)) {
    $products = "SELECT * FROM hospital WHERE client_id=$id ORDER BY id_hosp ASC LIMIT 1";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    if (mysqli_num_rows($retval) > 0) {
        while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $hosp_from = ':<b><u>&nbsp;' . $row['entry_date'] . '</u></b>';
        }
    } else {
        $hosp_from = ': ...................';
    }
}

if (!empty($id)) {
    $products = "SELECT * FROM hospital WHERE client_id=$id ORDER BY id_hosp DESC LIMIT 1";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    if (mysqli_num_rows($retval) > 0) {
        while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $hosp_to = ':<b><u>&nbsp;' . $row['exit_date'] . '</u></b>';
        }
    } else {
        $hosp_to = ': ...................';
    }
}

$i = 0;
$tot = 0;
$hosp = 0;
$hosp_not = 0;
$total3 = 0;
if (!empty($id)) {
    $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='hospitalisation' AND orders.date='$date'";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $unitph = $row['unityp'];
        $qttyh = $row['quantity'];
        $tot = $row['quantity'] * $row['unityp'];
        if ($row['insured'] == '1')
            $hosp += $tot;
        else
            $hosp_not += $tot;
        $i++;
        $hosp_echo = '<b>&nbsp;' . $i . '-' . $row['act'] . '</b><br>';
    }
    $total3 += $hosp;
}

if (!empty($id)) {
    $products = "SELECT * FROM orders WHERE client_id=$id AND type='hospitalisation' AND date='$date'";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $unitph = $row['unityp'];
        $qttyh = $row['quantity'];
        $tot = $row['quantity'] * $row['unityp'];
        if ($row['insured'] == '1')
            $hosp += $tot;
        else
            $hosp_not += $tot;
        $i++;
        $hosp_qtty = '&nbsp;' . $row['quantity'] . '<br>';
    }
}

if (!empty($id)) {
    $products = "SELECT * FROM orders WHERE client_id=$id AND type='hospitalisation' AND date='$date'";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $unitph = $row['unityp'];
        $qttyh = $row['quantity'];
        $tot = $row['quantity'] * $row['unityp'];
        if ($row['insured'] == '1')
            $hosp += $tot;
        else
            $hosp_not += $tot;
        $i++;
        $hosp_unityp = '&nbsp;' . $row['unityp'] . 'Frw<br>';
    }
}

if (!empty($id)) {
    $products = "SELECT * FROM orders WHERE client_id=$id AND type='hospitalisation' AND date='$date'";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $tot = $row['quantity'] * $row['unityp'];
        $hosp_tot = '<b>&nbsp;' . $tot . 'Frw</b><br>';
    }
}
// --------------Hospitalization/Hospitalisation---------------

// --------------Actes & consommables médicaux----------------

$i = 0;
$totc = 0;
$conso = 0;
$conso_not = 0;
$total1 = 0;
if (!empty($id)) {
    $products = "SELECT * FROM orders WHERE client_id=$id AND (type='consommable' OR type='soins') AND date='$date'";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $ity = $row['item'];
        $tp = $row['type'];
        $unitpc = $row['unityp'];
        $qttyc = $row['quantity'];
        $totc = $row['quantity'] * $row['unityp'];
        if ($row['insured'] == '1')
            $conso += $totc;
        else
            $conso_not += $totc;
        if ($row['insured'] == '1') {
            if ($tp == 'soins') {
                $pr = "SELECT * FROM acts WHERE act_id='$ity'";
                $re = mysqli_query($connect, $pr);
                if (! $re) {
                    die('Could not get data: ' . mysqli_error($connect));
                }
                while ($rxow = mysqli_fetch_array($re, MYSQLI_ASSOC)) {
                    $i++;
                    $proc_act .= '<b>&nbsp;' . $i . '-' . $rxow['act'] . '</b><br>';
                }
            }

            if ($tp == 'consommable') {
                $pr = "SELECT * FROM consommables WHERE id='$ity'";
                $re = mysqli_query($connect, $pr);
                if (! $re) {
                    die('Could not get data: ' . mysqli_error($connect));
                }
                while ($rxow = mysqli_fetch_array($re, MYSQLI_ASSOC)) {
                    $i++;
                    $proc_conso .= '<b>&nbsp;' . $i . '-' . $rxow['name_consommable'] . '</b><br>';
                }
            }
        }
    }
    $total1 += $conso;
}

if (!empty($id)) {
    $products = "SELECT * FROM orders WHERE client_id=$id AND (type='consommable' OR type='soins') AND date='$date'";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $unitpc = $row['unityp'];
        $qttyc = $row['quantity'];
        $totc = $row['quantity'] * $row['unityp'];
        if ($row['insured'] == '1')
            $conso += $totc;
        else
            $conso_not += $totc;
        $i++;
        if ($row['insured'] == '1')
            $proc_qtte .= '<b>&nbsp;' . $row['quantity'] . '</b><br>';
    }
}

if (!empty($id)) {
    $products = "SELECT * FROM orders WHERE client_id=$id AND (type='consommable' OR type='soins') AND date='$date'";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $unitpc = $row['unityp'];
        $qttyc = $row['quantity'];
        $totc = $row['quantity'] * $row['unityp'];
        if ($row['insured'] == '1')
            $conso += $totc;
        else
            $conso_not += $totc;
        $i++;
        if ($row['insured'] == '1')
            $proc_unityp .= '<b>&nbsp;' . $row['unityp'] . 'Frw</b><br>';
    }
}

if (!empty($id)) {
    $products = "SELECT * FROM orders WHERE client_id=$id AND (type='consommable' OR type='soins') AND date='$date'";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $unitpc = $row['unityp'];
        $qttyc = $row['quantity'];
        $totc = $row['quantity'] * $row['unityp'];
        if ($row['insured'] == '1') {
            $proc_tot .= '<b>&nbsp;' . $totc . 'Frw</b><br>';
        }
    }
}
// --------------Actes & consommables médicaux----------------

// --------------Medicines/Médicaments (Form/Forme & dosage)-------

$i = 0;
$tot = 0;
$med = 0;
$med_not = 0; //not insured medecines 
$total2 = 0;
$a = 0;
$b = 0;
if (!empty($id)) {
    $products = "SELECT * FROM orders,products WHERE orders.item=products.prod_id AND client_id=$id AND orders.type='med' AND orders.date='$date' AND orders.insured=1";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $unitpm = $row['unityp'];
        $itm = $row['description'];
        $qtty = $row['quantity'];
        $tot = $row['quantity'] * $row['unityp'];
        if ($row['insured'] == '1')
            $med += $tot;
        else
            $med_not += $tot;
        $i++;
        $desc .= '<b>&nbsp;' . $i . '-' . $row['description'] . '</b>';
        $pos = "SELECT posologie FROM posologie WHERE item='$itm' AND client_id='$id' ";
        $retval1 = mysqli_query($connect, $pos);
        if (! $retval1) {
            die('Could not get data: ' . mysqli_error($connect));
        }
        while ($rowp = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
            $posol = $rowp['posologie'];
        }
        $desc .= '<b>(<font color="red">' . $posol . '</font>)</b><br>';
        // }				
    }
    $total2 += $med;
}

if (!empty($id)) {
    $products = "SELECT * FROM orders WHERE client_id=$id AND type='med' AND date='$date' AND orders.insured=1";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $unitpm = $row['unityp'];
        $qtty = $row['quantity'];
        $tot = $row['quantity'] * $row['unityp'];
        if ($row['insured'] == '1')
            $med += $tot;
        else
            $med_not += $tot;
        $i++;
        $med_qtte .= '<b>&nbsp;' . $row['quantity'] . '</b><br>';
    }
}

if (!empty($id)) {
    $products = "SELECT * FROM orders WHERE client_id=$id AND type='med' AND date='$date' AND orders.insured=1";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $unitpm = $row['unityp'];
        $qtty = $row['quantity'];
        $tot = $row['quantity'] * $row['unityp'];
        if ($row['insured'] == '1')
            $med += $tot;
        else
            $med_not += $tot;
        $i++;
        $med_unityp .= '<b>&nbsp;' . $row['unityp'] . 'Frw</b><br>';
    }
}

if (!empty($id)) {
    $products = "SELECT * FROM orders WHERE client_id=$id AND type='med' AND date='$date' AND orders.insured=1";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $unitpm = $row['unityp'];
        $qtty = $row['quantity'];
        $tot = $row['quantity'] * $row['unityp'];
        $med_tot .= '<b>&nbsp;' . $tot . 'Frw</b><br>';
    }
}
// --------------Medicines/Médicaments (Form/Forme & dosage)-------

// --------------Ambulance----------------------------------------
$i = 0;
$tot = 0;
$amb = 0;
$amb_not = 0;
if (!empty($id)) {
    $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='ambulance' AND orders.date='$date'";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $qttya = $row['quantity'];
        $unitpa = $row['unityp'];
        $tot = $row['quantity'] * $row['unityp'];
        if ($row['insured'] == '1')
            $amb += $tot;
        else
            $amb_not += $tot;
        if ($row['insured'] == '1') {
            $i++;
            $ambu = '<b>&nbsp;' . $i . '-' . $row['act'] . '</b><br>';
        }
    }
}

if (!empty($id)) {
    $products = "SELECT * FROM orders WHERE client_id=$id AND type='ambulance' AND date='$date'";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $qttya = $row['quantity'];
        $unitpa = $row['unityp'];
        $tot = $row['quantity'] * $row['unityp'];
        if ($row['insured'] == '1')
            $amb += $tot;
        else
            $amb_not += $tot;
        if ($row['insured'] == '1') {
            $i++;
            $ambu_qtte = '&nbsp;' . $row['quantity'] . 'KM<br>';
        }
    }
}

if (!empty($id)) {
    $qttya = 0;
    $unitpa = 0;
    $products = "SELECT * FROM orders WHERE client_id=$id AND type='ambulance' AND date='$date'";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $qttya = $row['quantity'];
        $unitpa = $row['unityp'];
        $tot = $row['quantity'] * $row['unityp'];
        if ($row['insured'] == '1')
            $amb += $tot;
        else
            $amb_not += $tot;
        if ($row['insured'] == '1') {
            $i++;
            $ambu_unityp = '&nbsp;' . $row['unityp'] . 'Frw<br>';
        }
    }
}

$total4 = $qttya * $unitpa;
if (!empty($id)) {
    $qttya = 0;
    $unitpa = 0;
    $products = "SELECT * FROM orders WHERE client_id=$id AND type='ambulance' AND date='$date'";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        if ($row['insured'] == '1') {
            $ambu_tot = $total4 . 'Frw';
        }
    }
}
// --------------Ambulance----------------------------------------

// --------------Other/Autre--------------------------------------
if (!empty($id)) {
    $products = "SELECT ref FROM diag_client WHERE diag_client.client_id=$id AND diag_client.date='$date' AND ref <> ''";
    $retval = mysqli_query($connect, $products);
    if (! $retval) {
        die('Could not get data: ' . mysqli_error($connect));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $ref = '<i>&nbsp;- ' . $row['ref'] . '</i><br>';
    }
}
// --------------Other/Autre--------------------------------------

// --------------Total amount billed/Montant total facture (100%)------
$gt = $cons + $total + $total3 + $total1 + $total2 + $total4;
// --------------Total amount billed/Montant total facture (100%)------

// ---Patient contribution/Ticket modérateur (200 Rwf/0 Rwf)
$tm = 0;
$ttm = 0;
$products = "SELECT unityp FROM orders WHERE client_id='$id' AND type='TM' AND date='$date'";
$retval = mysqli_query($connect, $products);
if (! $retval) {
    die('Could not get data: ' . mysqli_error($connect));
}
while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
    $tm = $row['unityp'];
}
/////////////
$products = "SELECT unityp,quantity FROM orders WHERE client_id='$id' AND type='ambulance' AND date='$date'";
$retval = mysqli_query($connect, $products);
if (! $retval) {
    die('Could not get data: ' . mysqli_error($connect));
}
while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
    if ($cate != 1) {
        $tma = ($row['unityp'] * $row['quantity']) / 10;
    } else {
        $tma = 0;
    }
}
$ttm = $tma + $tm;

$amount = $gt - $ttm;
// ---Patient contribution/Ticket modérateur (200 Rwf/0 Rwf)

// ----------Beneficiary name & signature---------------------
$sig = "SELECT * FROM signatures WHERE client_id=$id";
$retval = mysqli_query($connect, $sig);
if (! $retval) {
    die('Could not get data: ' . mysqli_error($connect));
}
while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
    $sign = $row['signature'];
    $z = explode('=', $sign);
    $y = $z[1];
    $w = explode('&', $y);
    $t = $w[0];
    $signature_client = '<img style="width:120px; height:50px; border:0px solid #f00;" src="' . $t . '"/>';
}

$products = "SELECT * FROM users WHERE id='$nurse_id'";
$retval = mysqli_query($connect, $products);
if (! $retval) {
    die('Could not get data: ' . mysqli_error($connect));
}
while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
    $nurse = $row['fullname'];
}


$sig = "SELECT * FROM users WHERE fullname='$nurses'";
$retval = mysqli_query($connect, $sig);
if (! $retval) {
    die('Could not get data: ' . mysqli_error($connect));
}
while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
    $sign = $row['signature'];
    $z = explode('=', $sign);
    $y = $z[1];
    $w = explode('&', $y);
    $t = $w[0];
    $signature_nurse = '<img style="width:120px; height:49px;border:0px solid #f00;" src="' . $t . '"/>';
}
// ----------Beneficiary name & signature---------------------

// DIAGNOSTIC//////////////////////////////////



class PDF extends TCPDF
{
    public function Header()
    {

        $this->SetFont('helvetica', 'B', 6);
        $this->Cell(130, 3, 'RWANDA SOCIAL SECURITY BOARD (RSSB)', 0, 0);
        $this->Cell(59, 3, '', 0, 1);

        $this->SetFont('helvetica', '', 6);
        $this->Cell(130, 3, 'Community Based Health Insurance (CBHI)', 0, 0);
        $this->Cell(59, 3, '', 0, 1);

        $this->Cell(130, 2, 'Tel: 4044', 0, 0);
        $this->Cell(59, 2, '', 0, 1);
    }
}

// create new PDF document
$pdf = new PDF('p', 'mm', 'A4', true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Nkubito');
$pdf->SetTitle($hie_username);
$pdf->SetSubject('FORM MUSA');
$pdf->SetKeywords('TCPDF, PDF, example, test, guide');

// set default header data
// $pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, PDF_HEADER_TITLE, PDF_HEADER_STRING);


// $fpdf->Output();

// set header and footer fonts
$pdf->setHeaderFont(array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
$pdf->setFooterFont(array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

// set default monospaced font
$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

// set margins
$pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
// $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

// set auto page breaks
$pdf->SetAutoPageBreak(FALSE, PDF_MARGIN_BOTTOM);

// set image scale factor
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

// set some language-dependent strings (optional)
if (@file_exists(dirname(__FILE__) . '/lang/eng.php')) {
    require_once(dirname(__FILE__) . '/lang/eng.php');
    $pdf->setLanguageArray($l);
}

// ---------------------------------------------------------

// set font
$pdf->SetFont('helvetica', '', 6);




// add a page
$pdf->AddPage();

$pdf->Ln(15);
$pdf->Cell(40, 2, '', 0, 0);
$pdf->Cell(62, 7, 'HEALTH CARE INVOICE/FACTURE POUR SOINS DE SANTE', 0, 0);
$pdf->Cell(5, 7, 'No:', 0, 0);
$pdf->SetFont('helvetica', 'U', 6);
$pdf->Cell(5, 7, $vn . '', 0, 0);
$pdf->SetFont('helvetica', '', 6);
$pdf->SetTextColor(0, 0, 255);
$pdf->Cell(13, 7, 'CODE:' . $id . '', 0, 1);
$pdf->SetTextColor(0, 0, 0);

// function LoadRecto() {


$content = '';
$content .= '
        <table border="0" style="width:99.7%; border-bottom: 1px solid #000;" >
            <tr style="background-color:#ccc;">
                <td style="height: 15px;"  colspan="6">I. HEALTH FACILITY INFORMATION/INFORMATION SUR LA FORMATION SANITAIRE </td>
            </tr>
            <tr>
                <td style="height: 3px;" colspan="4">&nbsp;</td>
                <td style="height: 3px;" >&nbsp;</td>
                <td style="height: 3px;" >&nbsp;</td>
            </tr>
            <tr>
                <td style="height: 15px; width: 185px;"  >Health facility name/Nom de la formation sanitaire:</td>
                <td style="height: 15px; width: 285px;" >' . $regi . '</td>
                <td style="height: 15px; width: 233px;" colspan="4">&nbsp;</td>
            </tr>
            <tr>
                <td style="height: 15px; width: 111px;" >District name/Nom du District:	</td>
                <td style="height: 15px; width: 125px;" colspan="2" >' . strtoupper($district) . '</td>
                <td style="height: 15px; width: 145px;" >	</td>
                <td style="height: 15px; width: 65px;" >&nbsp;ID Number:	</td>
                <td style="height: 15px; width: 257px;" >&nbsp;</td>
            </tr>

            <tr>
                <td style="height: 15px;  width: 180px;" >Type of health facility/Type de formation sanitaire:</td>
                <td style="height: 15px; width: 40px;" >HC/CS</td>
                <td style="height: 15px; width: 25px;" ><img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot72.png" /></td>
                <td style="height: 15px; width: 40px;" >HP/PS</td>
                <td style="height: 15px;" >&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" /></td>
                <td style="height: 15px;" >&nbsp;</td>
                <td style="height: 15px;" >&nbsp;</td>
            </tr>
            <tr>
                <td style="height: 3px;" colspan="4" >&nbsp;</td>
                <td style="height: 3px;" >&nbsp;</td>
                <td style="height: 3px;" >&nbsp;</td>
            </tr>
        </table>

        <table border="1" >
            <tr>
                <td style="height: 56px;">
                    <table border="0" style="width:99.7%;" >
                        <tr style="background-color:#ccc; padding: 5px;">
                            <td style="height: 15px;"  colspan="2">II. PATIENT INFORMATION/INFORMATION SUR LE PATIENT</td>
                            <td style="height: 15px;" style="height: 0px;"></td>
                        </tr>
                        <tr>
                            <td style="height: 3px;" >&nbsp;</td>
                            <td style="height: 3px;" >&nbsp;</td>
                            <td style="height: 3px;" colspan="8">&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="height: 15px; width: 190px;" >Name Head of the Household/Nom du chef de ménage:</td>
                            <td style="height: 15px; width: 190px;" ><u>' . strtoupper($chef) . '</u></td>
                            <td style="height: 15px; width: 100px;" >ID Number:</td>
                            <td style="height: 15px; font-size: 9px; width: 90px; border-left: 1px solid #000;border-right: 1px solid #000;border-bottom: 1px solid #000;" > ' . $insurance_code . '</td>
                            <td style="height: 15px; width: 133px;" colspan="6" >&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="height: 3px;" >&nbsp;</td>
                            <td style="height: 3px;" >&nbsp;</td>
                            <td style="height: 3px;" colspan="8">&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="height: 15px;" >&nbsp;</td>
                            <td style="height: 15px;" >	</td>
                            <td style="height: 15px; width: 106px; " >Application Number (if no ID):</td>
                            <td style="height: 15px; width: 70px; border-left: 1px solid #000;border-right: 1px solid #000;border-bottom: 1px solid #000;" >&nbsp;</td>
                            <td style="height: 15px;" colspan="6" >&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="height: 3px;" >&nbsp;</td>
                            <td style="height: 3px;" >&nbsp;</td>
                            <td style="height: 3px;" colspan="8">&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="height: 15px; width: 140px;" >Beneficiary name/Nom du bénéficiaire:</td>
                            <td style="height: 15px; width: 240px;" ><u>' . strtoupper($beneficiary) . '</u></td>
                            <td style="height: 15px; width: 100px;" >ID Number (If exists):</td>
                            <td style="height: 15px; font-size: 9px; width: 90px; border-left: 1px solid #000;border-right: 1px solid #000;border-bottom: 1px solid #000;" > ' . $famille . '</td>
                            <td style="height: 15px; width: 130px;" colspan="5" >&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="height: 3px;" >&nbsp;</td>
                            <td style="height: 3px;" >&nbsp;</td>
                            <td style="height: 3px;" colspan="8">&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="height: 15px;" >Catchment area/Zone de rayonnement:</td>
                            <td style="height: 15px; width: 20px;" >Z</td>
                            <td style="height: 15px; width: 30px;" >' . $zone . '</td>
                            <td style="height: 15px; width: 20px;" >HZ</td>
                            <td style="height: 15px; width: 30px;" >' . $hzone . '</td>
                            <td style="height: 15px; width: 20px;" >HD</td>
                            <td style="height: 15px; width: 130px;" >' . $hd . '</td>
                            <td style="height: 15px; width: 140px;" >Telephone number/Numéro de téléphone:</td>
                            <td style="height: 15px; width: 90px; border-bottom: 1px solid #000;" >' . $police . '</td>
                            <td style="height: 15px; width: 90px;" >&nbsp;</td>
                        
                        </tr>
                        <tr>
                            <td style="height: 3px;" >&nbsp;</td>
                            <td style="height: 3px;" >&nbsp;</td>
                            <td style="height: 3px;" colspan="8">&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="height: 15px; width: 40px;" >Sex/Sexe:	</td>
                            <td style="height: 15px; width: 30px;" >Female</td>
                            <td style="height: 15px; width: 30px;" >' . $female . '</td>
                            <td style="height: 15px; width: 20px;" >Male</td>
                            <td style="height: 15px; width: 30px;" >' . $male . '</td>
                            <td style="height: 15px; width: 240px;" >&nbsp;</td>
                            <td style="height: 15px; width: 180px;" >Ubudehe category/Catégorie Ubudehe (1, 2, 3 or 4):</td>
                            <td style="height: 15px; width: 20px; border: 1px solid #000; font-size: 11px;" >&nbsp; ' . $cate . '</td>
                            <td style="height: 15px; width: 90px;" colspan="2">&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="height: 3px;" >&nbsp;</td>
                            <td style="height: 3px;" >&nbsp;</td>
                            <td style="height: 3px;" colspan="8">&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="height: 15px; width: 20px;" >Age:	</td>
                            <td style="height: 15px;width: 370px;" >&nbsp;' . $age . '</td>
                            <td style="height: 15px; width: 75px;" >Prisonner/Prisonnier:</td>
                            <td style="height: 15px; width: 30px;" >Yes</td>
                            <td style="height: 15px; width: 30px;" ><img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" /></td>
                            <td style="height: 15px; width: 20px;" >No</td>
                            <td style="height: 15px; width: 30px;" ><img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" /></td>
                            <td style="height: 15px; width: 40px;" colspan="2">&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="height: 3px;" >&nbsp;</td>
                            <td style="height: 3px;" >&nbsp;</td>
                            <td style="height: 3px;" colspan="8">&nbsp;</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <table border="1" >
            <tr>
                <td style="height: 56px;">
                    <table border="0" style="width:99.7%;" >
                        <tr style="background-color:#ccc; padding: 5px;">
                            <td style="height: 15px;"  colspan="6">III. DETAILS OF MEDICAL CARE RECEIVED/DETAILS DES SOINS RECUS </td>
                        </tr>
                        <tr>
                            <td style="height: 3px;" colspan="4">&nbsp;</td>
                            <td style="height: 3px;" >&nbsp;</td>
                            <td style="height: 3px;" >&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="height: 15px;" colspan="4" >Type of medical visit/Type de visite médicale:	</td>
                            <td style="height: 15px;" >&nbsp;</td>
                            <td style="height: 15px;" >&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="height: 15px; width: 165px;" >Outpatient/Ambulatoire	</td>
                            <td style="height: 15px; width: 25px;" >' . $outpatient . '</td>
                            <td style="height: 15px; width: 165px;" >Inpatient/Hospitalisation	</td>
                            <td style="height: 15px; width: 25px;" >' . $inpatient . '</td>
                            <td style="height: 15px; width: 65px;" >&nbsp;</td>
                            <td style="height: 15px; width: 257px;" >&nbsp;</td>
                        </tr>

                        <tr>
                            <td style="height: 15px;" colspan="4">Disease episode/Episode de la maladie:</td>
                            <td style="height: 15px;" >&nbsp;</td>
                            <td style="height: 15px;" >&nbsp;</td>
                        </tr>

                        <tr>
                            <td style="height: 15px; " >New case/Nouveaux cas	</td>
                            <td style="height: 15px;" >' . $newcase . '</td>
                            <td style="height: 15px;" >Old case/Ancien cas	</td>
                            <td style="height: 15px;" >&nbsp;' . $oldcase . '</td>
                            <td style="height: 15px;" >&nbsp;</td>
                            <td style="height: 15px;" >&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="height: 15px;" colspan="4">Purpose of the visit/Motif de la visite:	</td>
                            <td style="height: 15px;" ></td>
                            <td style="height: 15px;" >&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="height: 15px;" >Natural disease/Maladie naturelle	</td>
                            <td style="height: 15px;" ><img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" /></td>
                            <td style="height: 15px;" >Occupational disease/Maladie professionelle	</td>
                            <td style="height: 15px;" >&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" /></td>
                            <td style="height: 15px;" >&nbsp;</td>
                            <td style="height: 15px;" >&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="height: 15px;" >Road traffic accident/Accident de la circulation	</td>
                            <td style="height: 15px;" ><img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" /></td>
                            <td style="height: 15px;" >Work accident/Accident de travail	</td>
                            <td style="height: 15px;" >&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" /></td>
                            <td style="height: 15px;" >&nbsp;Other/Autre	</td>
                            <td style="height: 15px;" >&nbsp;<img width="12px;" height="12px;" style="mix-blend-mode:multiply;" src="../img/screenshot73.png" /></td>
                        </tr>
                        
                    </table>
                </td>
            </tr>
        </table>

        <table border="1" >
            <tr>
                <td>
                    <table border="1" style="width: 100%; left: -2px;" >
                        <tr style="background-color:#ccc; padding: 5px;">
                            <td style="height: 15px; border-bottom: 0px solid #000;"  colspan="3"> DIAGNOSIS/DIAGNOSTIC </td>
                        </tr>
                        <tr style="background-color:#FFF; padding: 5px;">
                            <td style="height: 15px; border-top: 0px solid #000;"  colspan="3"> ' . $diagnostic . '</td>
                        </tr>
                        <tr>
                            <td style="height: 30px; width: 564x;" colspan="2"> Description</td>
                            <td style="height: 30px; width: 56px;" >Quantity/Days<br> Quantité/Jour	</td>
                            <td style="height: 30px; width: 41px;" >Unit cost/<br> Coût unitaire	</td>
                            <td style="height: 30px; width: 43px;" >Total cost/<br> Coût total</td>
                        </tr>
                        <tr>
                            <td style="height: 15px; width: 120px;" >Consultation</td>
                            <td style="height: 15px; width: 444px;" >&nbsp;' . $act . '</td>
                            <td style="height: 15px;" >&nbsp;' . $con_qtte . '</td>
                            <td style="height: 15px;" >&nbsp;' . $con_unityp . '</td>
                            <td style="height: 15px;" >&nbsp;' . $con_tot . '<hr>' . $cons . 'Frw</td>
                        </tr>
                        <tr>
                            <td style="height: 15px;" >
                                Laboratory tests/Examens de laboratoire	
                            </td>
                            <td style="height: 15px;" >' . $labo_act . '</td>
                            <td style="height: 15px;" >' . $labo_qtte . '</td>
                            <td style="height: 15px;" >' . $labo_unityp . '</td>
                            <td style="height: 15px;" >' . $labo_tot . '<hr>' . $total . '</td>
                        </tr>

                        <tr>
                            <td style="height: 15px;" >
                                Hospitalization/Hospitalisation <br>
                                From/Du :' . $hosp_from . ' <br>
                                To/Au :' . $hosp_to . '<br>&nbsp;	
                            </td>
                            <td style="height: 15px;" >' . $hosp_echo . '</td>
                            <td style="height: 15px;" >' . $hosp_qtty . '</td>
                            <td style="height: 15px;" >' . $hosp_unityp . '</td>
                            <td style="height: 15px;" >' . $hosp_tot . '<hr>' . $total3 . 'Frw</td>
                        </tr>

                        <tr>
                            <td style="height: 15px;" > Medical procedures &<br> consumables/Actes &<br> consommables médicaux	</td>
                            <td style="height: 15px;" >' . $proc_act . '' . $proc_conso . '</td>
                            <td style="height: 15px;" >' . $proc_qtte . '</td>
                            <td style="height: 15px;" >' . $proc_unityp . '</td>
                            <td style="height: 15px;" >' . $proc_tot . '<hr>' . $total1 . 'Frw</td>
                        </tr>
                        <tr>
                            <td style="height: 15px;" > Medicines/Médicaments<br> (Form/Forme & dosage)		</td>
                            <td style="height: 15px;" >' . $desc . '</td>
                            <td style="height: 15px;" >' . $med_qtte . '</td>
                            <td style="height: 15px;" >' . $med_unityp . '</td>
                            <td style="height: 15px;" >' . $med_tot . '<hr>' . $total2 . 'Frw</td>
                        </tr>
                        <tr>
                            <td style="height: 15px;" >
                                Ambulance<br>
                                Date:.........................	
                            </td>
                            <td style="height: 15px;" >' . $ambu . '</td>
                            <td style="height: 15px;" >' . $ambu_qtte . '</td>
                            <td style="height: 15px;" >' . $ambu_unityp . '</td>
                            <td style="height: 15px;" >' . $ambu_tot . '</td>
                        </tr>
                        <tr>
                            <td style="height: 15px;" >
                                Other/Autre<br>
                                (to specify/à spécifier)	
                            </td>
                            <td style="height: 15px;" >' . $ref . '</td>
                            <td style="height: 15px;" >&nbsp;</td>
                            <td style="height: 15px;" >&nbsp;</td>
                            <td style="height: 15px;" >&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="height: 60px;" colspan="2" ><br>&nbsp;
                                <table border="1" style="width: 100%; left: -2px;" >
                                    <tr style="background-color:#FFF; padding: 5px;">
                                        <td style="height: 15px;"  colspan="3">Total amount billed/Montant total facture (100%)	</td>
                                        <td style="height: 15px; width:56px;"  colspan="3"> <b>' . $gt . '</b> Rwf</td>
                                    </tr>
                                    <tr style="background-color:#FFF; padding: 5px;">
                                        <td style="height: 15px;"  colspan="3">Patient contribution/Ticket modérateur (200 Rwf/0 Rwf)</td>
                                        <td style="height: 15px; width:56px;"  colspan="3"> <b>' . $ttm . '</b> Rwf </td>
                                    </tr>
                                    <tr style="background-color:#FFF; padding: 5px;">
                                        <td style="height: 15px;"  colspan="3">Amount to be paid by RSSB-CBHI/Montant à payer par RSSB-CBHI</td>
                                        <td style="height: 15px; width:56px;"  colspan="3"> <b>' . $amount . '</b> Rwf </td>
                                    </tr>
                                </table>
                            </td>
                            <td style="height: 15px; text-align: center; vertical-align: middle;" colspan="3"><b>' . date('d/m/Y', strtotime($date)) . '</b></td>
                        </tr>
                    </table><br><br><br>
                </td>
            </tr>
        </table>

        <table border="0" style="width:99.7%;" >
            <tr>
                <td style="height: 3px;" >&nbsp;</td>
                <td style="height: 3px;" >&nbsp;</td>
                <td style="height: 3px;" >&nbsp;</td>
                <td style="height: 3px;" >&nbsp;</td>
            </tr>
            <tr>
                <td style="height: 21px; width: 222px;" >Beneficiary name & signature/Nom et signature du bénéficiaire:	</td>
                <td style="height: 15px; width: 140px;" ><b>' . strtoupper($beneficiary) . '</b></td>
                <td style="height: 15px; width: 80px;" >' . $signature_client . '</td>
                <td style="height: 15px; width: 122px;" >&nbsp;</td>
            </tr>
            <tr>
                <td style="height: 15px; width: 52px;" >Nurse name:	</td>
                <td style="height: 15px;" ><b>' . strtoupper($nurses) . '</b></td>
                <td style="height: 15px;" >' . $signature_nurse . '</td>
                <td style="height: 15px; width: 282px;" >Approval of CBHI Verification agent/Approbation du Vérificateur CBHI<br>
                CBHI stamp/Cachet</td>
            </tr>

            <tr>
                <td style="height: 15px;" colspan="4">Health facility stamp/Cachet du CS/PS</td>

            </tr>
           
        </table>
';
// return $output;
// }

// $content .=LoadForm($page);

$pdf->writeHTML($content);
//Close and output PDF document
$pdf->Output('MUSA Form.pdf', 'I');

//============================================================+
// END OF FILE
//============================================================+