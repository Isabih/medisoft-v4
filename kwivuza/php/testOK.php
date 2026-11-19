
<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
// error_reporting(1|0);
 require "../../link.php";
$file = '../../scrape_login/.env_rssb_test';
file_put_contents($file, '');
$date1=date('Y-m-d', strtotime("-1 day"));
// $date='2023-07-24';
$i=0;
$resultz = mysqli_query($link, "SELECT DISTINCT orders.date as dates FROM orders,patients WHERE patients.patient_id=orders.client_id AND insurance IN (1,2,3) AND voucher_rssb = 0 AND orders.date>='2025-06-01' AND deleted = 0 ORDER BY orders.date");
while ($row12 = mysqli_fetch_array($resultz)) {  
  $date = $row12['dates'];

if($date<=$date1){
$resultc = mysqli_query($link, "SELECT DISTINCT orders.client_id as id FROM orders,patients WHERE patients.patient_id=orders.client_id AND insurance IN (1,2,3) AND orders.date = '$date' AND voucher_rssb = 0 AND deleted = 0");
while ($row1 = mysqli_fetch_array($resultc)) {
  $i++;
  $id = $row1['id'];
  // echo $cnt;

  // Web Scraping 
  $his_name = [];
  $sel = "SELECT * FROM patients WHERE patient_id = $id";
  $qry = mysqli_query($link, $sel);
  $my_row = mysqli_fetch_array($qry);

  $his_phone_nbr = $my_row['police'];
  $his_na = $my_row['beneficiary'];
  if(strpos(strtoupper($his_na),'BEBE ') !== false){$his_nam = substr($his_na,5);}else{$his_nam = $his_na;}
  $his_id = $my_row['insurance_code'];
  $agedate = $my_row['age'];
  $tel = $my_row['tel'];
  $hisDate = date("Y/d/m", strtotime($agedate));
  $today = date('Y-m-d');
  $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
  array_push($his_name, $his_nam);

  if (!empty($id)) {
    //line 522
    $diag = [];
    $nurse = [];
    $products = "SELECT * FROM diag_client,diags WHERE diag_client.diag_id=diags.id AND diag_client.client_id=$id AND diag_client.date='$date' AND deleted = 0";
    $retval = mysqli_query($link, $products);
    if (!$retval) { die('Could not get data: ' . mysqli_error($link)); }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
      $nurs = str_replace("'", "\\u0027",$row['user']);
      $diag1 = $row['english'];
      array_push($diag, $diag1);
    }
    array_push($nurse,$nurs);
    //545

    $ref = [];
    $products = "SELECT * FROM diag_client WHERE diag_client.client_id=$id AND diag_client.date='$date' AND ref <> '' AND ref <> 'none' AND deleted = 0";
    $retval = mysqli_query($link, $products);
    if (!$retval) { die('Could not get data: ' . mysqli_error($link)); }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
      $refe = $row['ref'];
      array_push($ref, $refe);
    }

    $lab = [];
    $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='laboratoire' AND orders.date='$date' AND orders.insured=1 AND deleted = 0";
    $retval = mysqli_query($link, $products);
    if (!$retval) { die('Could not get data: ' . mysqli_error($link)); }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
      $itm = $row['item'];
      $ab = $row['act'];
      $qttyl = $row['quantity'];
      // $lab.=' '.$ab;
      array_push($lab, $ab);
    }
    // print_r($lab);

    $act = [];
    $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='soins' AND orders.date='$date' AND orders.insured=1 AND deleted = 0";
    $retval = mysqli_query($link, $products);
    if (!$retval) { die('Could not get data: ' . mysqli_error($link)); }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
      $act1 = $row['act'];
      $qttya = $row['quantity'];
      array_push($act, $act1);
    }
  

    $hosp = [];
    $dats = [];
    $products = "SELECT act,quantity FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='hospitalisation' AND orders.date='$date'  AND orders.insured= AND deleted = 01";
    $retval = mysqli_query($link, $products);
    if (!$retval) { die('Could not get data: ' . mysqli_error($link)); }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
      $hosp1 = $row['act'];
      $qttya = $row['quantity'];
        $res_prod = mysqli_query($link, "SELECT entry_date,exit_date FROM hospitals WHERE client_id=$id AND date='$date' AND deleted = 0");
          while($prod_row = mysqli_fetch_array($res_prod)) {
            $entry = $prod_row['entry_date'];
            $exit = $prod_row['exit_date'];
            array_push($dats, $entry, $exit);
          }
          array_push($hosp, $row, $dats);
    }

    //924
    $conso_c2 = [];
    $products_c2 = "SELECT consommables.name_consommable,orders.quantity FROM orders,consommables WHERE orders.client_id=$id AND orders.item=consommables.id AND orders.date='$date' AND orders.type='consommable'  AND orders.insured=1 AND deleted = 0";
    $retval_c2 = mysqli_query($link, $products_c2);
    if (!$retval_c2) { die('Could not get data: ' . mysqli_error($link)); }
    while ($row_c2 = mysqli_fetch_array($retval_c2, MYSQLI_ASSOC)) {
      array_push($conso_c2,$row_c2);
    }

    $consu = [];
    $res = mysqli_query($link, "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='consultation' AND orders.date='$date' AND orders.insured=1 AND deleted = 0");
    while ($row_med = mysqli_fetch_array($res)) {
      $consu1 = $row_med['act'];
      $qttycu = $row_med['quantity'];
      array_push($consu, $consu1);
    }

    $amb_a2 = [];
    $products_a2 = "SELECT acts.act,orders.quantity FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='ambulance' AND orders.date='$date' AND orders.insured=1 AND deleted = 0";
    $retval_a2 = mysqli_query($link, $products_a2);
    if (!$retval_a2) { die('Could not get data: ' . mysqli_error($link)); }
    while ($row_a2 = mysqli_fetch_array($retval_a2, MYSQLI_ASSOC)) {
      array_push($amb_a2,$row_a2);
    }

    $med_m2 = [];
    $products_m2 = "SELECT products.description,orders.quantity FROM orders,products WHERE orders.item=products.prod_id AND client_id=$id AND orders.type='med' AND orders.date='$date' AND orders.insured=1 AND deleted = 0";
    $retval_m2 = mysqli_query($link, $products_m2);
    if (!$retval_m2) { die('Could not get data: ' . mysqli_error($link)); }
    while ($row_m2 = mysqli_fetch_array($retval_m2, MYSQLI_ASSOC)) {
      array_push($med_m2,$row_m2);
    }
  }
// }
$entries = array();
$client = array(
  'CLIENT_ID' => $id,
  'ID' => $his_id,
  'AGE' => $years,
  'CNAME' => $his_name,
  'DATE' => $date,
  'TELEPHONE' => $tel,
  'NURSE' => $nurse,
  'MED' => $med_m2,
  'DIAG' => $diag,
  'CONSU' => $consu,
  'LAB' => $lab,
  'ACT' => $act,
  'CONSO' => $conso_c2,
  'REF' => $ref,
  'HOSP' => $hosp,
  'AMB' => $amb_a2
);

// $entries[] = $client;
array_push($entries,$client);
// print_r($entries);
// // Convert the array to JSON
// $jsonData = "client".$i."=".json_encode($entries)."\n";

// // Save the JSON data to the file
// $file = '../../scrape_login/.env_rssb_test';
// // if (file_exists($file)) {
// //   // Add a comma to separate the objects
// //   $jsonData = ',' . $jsonData;
// // }
// file_put_contents($file, $jsonData, FILE_APPEND);
// Convert the array to JSON
$jsonData = "client".$i."=".json_encode($entries)."\n";

// Read the existing content of the .env file
$existingData = file_get_contents('../../scrape_login/.env_rssb_test');

// Append the new JSON data to the existing content
$updatedData = $existingData . "\n" . $jsonData;

// Save the updated data to the file
$file = '../../scrape_login/.env_rssb_test';
file_put_contents($file, $updatedData);
}
}
}
// $jsonData = json_encode($data);

// $file = '.env_rssb'.$i;
// file_put_contents($file, $jsonData);
// $env = "
// ID=" . $his_id . " 
// AGE=" . $years . " 
// CNAME=" . json_encode($his_name) . " 
// DATE=" . $date . " 
// NURSE=" . json_encode($nurse) . " 
// MED=" . json_encode($med_m2) . " 
// DIAG=" . json_encode($diag) . " 
// CONSU=" . json_encode($consu) . " 
// LAB=" . json_encode($lab) . " 
// ACT=" . json_encode($act) . " 
// CONSO=" . json_encode($conso_c2) . " 
// REF=" . json_encode($ref) . " 
// HOSP=" . json_encode($hosp) . " 
// AMB=" . json_encode($amb_a2). "";

// $file = '.env_rssb'.$i;
// file_put_contents($file, $env);
// }
?>
<script>
// function onPageLoad() {
//   scrape_rssb('<?= htmlspecialchars($his_id)?>','<?= $years ?>','<?= json_encode($his_name) ?>','<?= $date ?>','<?= json_encode($nurse) ?>','<?= json_encode($med_m2) ?>','<?= json_encode($diag) ?>','<?= json_encode($consu) ?>','<?= json_encode($lab) ?>','<?= json_encode($act) ?>','<?= json_encode($conso_c2) ?>','<?= json_encode($ref) ?>','<?= json_encode($hosp) ?>','<?= json_encode($amb_a2) ?>','<?= $i ?>');alert('RSSB Data clicked..!')
//   console.log('The page has loaded..');
// }

// window.onload = onPageLoad;


//   function scrape_rssb(id,age,name,date,nurse,med,diag,consu,lab,act,conso,ref,hosp,amb,num) {
//     // const name = JSON.stringify(nam);
//     // console.info(id,age,name,date,nurse,med,diag,consu,lab,act,conso,ref,hosp,amb);
//     // console.info(name);
//     // var vouch = document.getElementById('voucher').value;
//     var xhttp = new XMLHttpRequest();
//     xhttp.onreadystatechange = function() {
//       if (xhttp.readyState = 4 && xhttp.status == 200)
//         console.log(xhttp.responseText);
//     };
//     xhttp.open("GET", "../../scrape_login/sendingtest.php?id="+id+"&age="+age+"&name="+name+"&date="+date+"&nurse="+nurse+"&med="+med+"&diag="+diag+"&consu="+consu+"&lab="+lab+"&act="+act+"&conso="+conso+"&ref="+ref+"&hosp="+hosp+"&amb="+amb+"&num="+num, true);
//     xhttp.send();
//   }
</script>
<?php
// }
?>