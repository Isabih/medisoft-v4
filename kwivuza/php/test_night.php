<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<meta http-equiv="refresh" content="">
	<script type="text/javascript" src="highslide/highslide-with-html.js"></script>
	<link rel="stylesheet" type="text/css" href="highslide/highslide.css" />
	<title>Untitled Document</title>
<?php
// function checkLatency($url) {
//   $start = microtime(true);
//   $response = @file_get_contents($url);
//   $end = microtime(true);

//   if ($response === false) {
//       return false; 
//   }

//   $latency = ($end - $start) * 1000;
//   return $latency;
// }

// $urlToCheck = "https://kwivuza.rssb.rw/rw/auth/login"; 
// $latency = checkLatency($urlToCheck);

// if ($latency !== false && $latency <= 60000) {
  // echo "Latency to $urlToCheck is approximately {$latency}ms."; 
  // error_reporting(1|0);
//  require "../../link.php";
 $file = './../scrape_login/.env_rssb_test';
 file_put_contents($file, '');
 $date1=date('Y-m-d', strtotime("-1 day"));
 // $date='2023-07-24';
 $i=0;
 $out = '';   // everything destined for the file, built here and written once at the end

 /* One query per kind of data for a whole day instead of one per patient and diagnosis row: with a database on
    another machine the old loop (about ten queries per row, plus re-reading and rewriting the growing output file
    every time) took minutes. $sql must select the patient id as `cid` first; rows come back grouped by it. */
 function rssb_rows_by_client($link, $sql) {
   $res = mysqli_query($link, $sql);
   if (!$res) { die('Could not get data: ' . mysqli_error($link)); }
   $map = [];
   while ($r = mysqli_fetch_assoc($res)) { $c = $r['cid']; unset($r['cid']); $map[$c][] = $r; }
   return $map;
 }
 $nurs = null;   // as before, a diagnosis row without a nurse keeps the previous nurse's name
//  $resultz = mysqli_query($link, "SELECT DISTINCT orders.date as dates FROM orders,clients WHERE clients.client_id=orders.client_id AND insurance='MUSA' AND voucher_rssb = 0 AND orders.date>='2023-10-01' ORDER BY orders.date");
 $resultz = mysqli_query($link, "SELECT DISTINCT orders.date as dates FROM orders,patients WHERE patients.patient_id=orders.client_id AND insurance_id IN (1,2,3) AND voucher_rssb = 0 AND orders.date BETWEEN '$p1' AND '$p2' AND deleted = 0 ORDER BY orders.date");
 /* 1 Dec 2026: progress for the page that runs this (fiche/rssb_test_night.php defines rssb_progress; other callers don't) */
 $rssbDays = $resultz ? max(1, mysqli_num_rows($resultz)) : 1;
 $rssbDay = 0;
 $rssbTick = function ($part, $label) use (&$rssbDay, $rssbDays) {
   if (function_exists('rssb_progress')) rssb_progress(min(99, (int) floor(100 * ($rssbDay - 1 + $part) / $rssbDays)), $label, $rssbDay, $rssbDays);
 };
 while ($row12 = mysqli_fetch_array($resultz)) {
   $date = $row12['dates'];
   $rssbDay++;
   $rssbTick(0, $date);
//  echo $date;
 if($date<=$date1){
 $resultc = mysqli_query($link, "SELECT DISTINCT orders.client_id as id FROM orders,patients WHERE patients.patient_id=orders.client_id AND insurance_id IN (1,2,3) AND orders.date = '$date' AND voucher_rssb = 0 AND deleted = 0");
 $dayClients = [];
 while ($row1 = mysqli_fetch_array($resultc)) { $dayClients[] = (int) $row1['id']; }
 if (!$dayClients) { continue; }
 $in = implode(',', $dayClients);

 /* only patients with a diagnosis that day produce an entry; the rest of the lookups are for those alone */
 $diagRows = rssb_rows_by_client($link, "SELECT diag_client.client_id AS cid FROM diag_client,diags WHERE diag_client.diag_id=diags.id AND diag_client.client_id IN ($in) AND diag_client.date='$date' AND deleted = 0 ORDER BY diag_client.id");
 $dayClients = array_values(array_filter($dayClients, function ($c) use ($diagRows) { return !empty($diagRows[$c]); }));
 if (!$dayClients) { continue; }
 $in = implode(',', $dayClients);

 $rssbTick(0.25, $date);
 /* everything those patients need, fetched once for the day */
 $patientRows = [];
 $resp = mysqli_query($link, "SELECT * FROM patients WHERE patient_id IN ($in)");
 while ($pr = mysqli_fetch_assoc($resp)) { $patientRows[$pr['patient_id']] = $pr; }
 $nurseDiag = rssb_rows_by_client($link, "SELECT diag_client.client_id AS cid, fullname, english FROM diag_client,diags,users WHERE diag_client.diag_id=diags.id AND diag_client.user=users.id AND diag_client.client_id IN ($in) AND diag_client.date='$date' AND deleted = 0 ORDER BY diag_client.id");
 $refRows = rssb_rows_by_client($link, "SELECT diag_client.client_id AS cid, diag_client.ref AS ref FROM diag_client WHERE diag_client.client_id IN ($in) AND diag_client.date='$date' AND ref <> '' AND ref <> 'none' AND deleted = 0 ORDER BY diag_client.id");
 $labRows = rssb_rows_by_client($link, "SELECT orders.client_id AS cid, acts.act,orders.quantity FROM orders,acts WHERE orders.item=acts.act_id AND client_id IN ($in) AND orders.type='laboratoire' AND orders.date='$date' AND cache=0 AND orders.insured=1 AND deleted = 0 AND rssb!=1 ORDER BY orders.order_id");
 $actRows = rssb_rows_by_client($link, "SELECT orders.client_id AS cid, acts.act,orders.quantity FROM orders,acts WHERE orders.item=acts.act_id AND client_id IN ($in) AND orders.type='soins' AND orders.date='$date' AND cache=0 AND orders.insured=1 AND deleted = 0 AND rssb!=1 ORDER BY orders.order_id");
 $hospRows = rssb_rows_by_client($link, "SELECT orders.client_id AS cid, act,quantity FROM orders,acts WHERE orders.item=acts.act_id AND client_id IN ($in) AND orders.type='hospitalisation' AND orders.date='$date' AND cache=0 AND orders.insured=1 AND deleted = 0 ORDER BY orders.order_id");
 $stayRows = rssb_rows_by_client($link, "SELECT client_id AS cid, entry_date,exit_date FROM hospitals WHERE client_id IN ($in) AND date='$date' AND deleted = 0 ORDER BY 1");
 $consoRows = rssb_rows_by_client($link, "SELECT orders.client_id AS cid, consommables.name_consommable,orders.quantity FROM orders,consommables WHERE orders.client_id IN ($in) AND orders.item=consommables.id AND orders.date='$date' AND orders.type='consommable' AND cache=0 AND orders.insured=1 AND deleted = 0 AND rssb!=1 ORDER BY orders.order_id");
 $consuRows = rssb_rows_by_client($link, "SELECT orders.client_id AS cid, acts.act,orders.quantity FROM orders,acts WHERE orders.item=acts.act_id AND client_id IN ($in) AND orders.type='consultation' AND orders.date='$date' AND cache=0 AND orders.insured=1 AND deleted = 0 ORDER BY orders.order_id");
 $ambRows = rssb_rows_by_client($link, "SELECT orders.client_id AS cid, acts.act,orders.quantity FROM orders,acts WHERE orders.item=acts.act_id AND client_id IN ($in) AND orders.type='ambulance' AND orders.date='$date' AND cache=0 AND orders.insured=1 AND deleted = 0 ORDER BY orders.order_id");
 $medRows = rssb_rows_by_client($link, "SELECT orders.client_id AS cid, products.description,orders.quantity FROM orders,products WHERE orders.item=products.prod_id AND client_id IN ($in) AND orders.type='med' AND orders.date='$date' AND cache=0 AND orders.insured=1 AND deleted = 0 AND rssb!=1 ORDER BY orders.order_id");

 $rssbTick(0.85, $date);
 foreach ($dayClients as $idd) {
   // One entry per patient that has a diagnosis that day. The old loop walked the diagnosis rows with $retval, but its
   // own inner queries reused $retval, so it always stopped after the first row; kept as it was so the data sent
   // to RSSB does not change (walking every diagnosis row would send the same patient several times).
   foreach (array_slice($diagRows[$idd] ?? [], 0, 1) as $unusedDiagRow) {
      $i++;
      $id = (string) $idd;   // a string, as it came from the database before (it ends up quoted in the JSON)

   // Web Scraping
   $his_name = [];
   $my_row = $patientRows[$id] ?? null;

   $his_phone_nbr = $my_row['tel'] ?? null;
   $his_nam = $my_row['beneficiary'] ?? null;
  //  $his_na = $my_row['beneficiary'];
  //  if(strpos(strtoupper($his_na),'BEBE ') !== false){$his_nam = substr($his_na,5);}else{$his_nam = $his_na;}
   $his_id = $my_row['insurance_code'] ?? null;
   $agedate = $my_row['age'] ?? null;
   $hisDate = date("Y/d/m", strtotime($agedate));
   $today = date('Y-m-d');
   $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
   array_push($his_name, $his_nam);
   if (!empty($id)) {
     //line 522
     $diag = [];
     $nurse = [];
     foreach (($nurseDiag[$id] ?? []) as $row) {
       $nurs = str_replace("'", "\\u0027",$row['fullname']);
       $diag1 = $row['english'];
       array_push($diag, $diag1);
     }
     array_push($nurse,$nurs);
     //545

     $ref = [];
     foreach (($refRows[$id] ?? []) as $row) {
       $refe = $row['ref'];
       array_push($ref, $refe);
     }

     $lab = [];
     foreach (($labRows[$id] ?? []) as $row) {
       array_push($lab, $row);
     }

     $act = [];
     foreach (($actRows[$id] ?? []) as $row) {
       array_push($act, $row);
     }


     $hosp = [];
     $dats = [];
     foreach (($hospRows[$id] ?? []) as $row) {
           foreach (($stayRows[$id] ?? []) as $prod_row) {
             array_push($dats, $prod_row['entry_date'], $prod_row['exit_date']);
           }
           array_push($hosp, $row, $dats);
     }

     //924
     $conso_c2 = [];
     foreach (($consoRows[$id] ?? []) as $row_c2) {
       array_push($conso_c2,$row_c2);
     }

     $consu = [];
     foreach (($consuRows[$id] ?? []) as $row_med) {
       array_push($consu, $row_med);
     }

     $amb_a2 = [];
     foreach (($ambRows[$id] ?? []) as $row_a2) {
       array_push($amb_a2,$row_a2);
     }

     $med_m2 = [];
     foreach (($medRows[$id] ?? []) as $row_m2) {
       array_push($med_m2,$row_m2);
     }
   }

 $entries = array();
 $client = array(
   'CLIENT_ID' => $id,
   'ID' => $his_id,
   'AGE' => $years,
   'CNAME' => $his_name,
   'TELEPHONE' => $his_phone_nbr,
   'DATE' => $date,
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

 array_push($entries,$client);
 $jsonData = "client".$i."=".json_encode($entries)."\n";
 $out .= "\n" . $jsonData;
 }
 }
 }
 }
 if (function_exists('rssb_progress')) rssb_progress(100, 'done', $rssbDays, $rssbDays);
 file_put_contents($file, $out);   // one write (it used to re-read and rewrite the whole file for every entry)
// } else {
//   echo "Unable to reach $urlToCheck.";
// }
