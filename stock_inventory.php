<?php
error_reporting(1 | 0);
//////////////////////////////////////Inventory////////////////////////////////////////////////////
$user  = $use_id; // from your include(s)
$datei = date('Y-m-d');
$mf    = date('m', strtotime($datei));
$de    = (int)date('d', strtotime($datei));
$lastde = date('t', strtotime($datei));

// the day to execute the code or to insert
if ($de == 03) {

  $previous_date  = date("Y-m-d", strtotime('-1 month', strtotime($datei)));
  $previous_month = (int)date('m', strtotime($previous_date));
  $previous_year  = (int)date('Y', strtotime($previous_date));
  $previous_days  = (int)cal_days_in_month(CAL_GREGORIAN, $previous_month, $previous_year);

  // ✅ FIXED: build the date string correctly (YYYY-MM-DD)
  $my_desire_date = sprintf('%04d-%02d-%02d', $previous_year, $previous_month, $previous_days);

  // inserting here
  $qry = "SELECT DISTINCT prod_id FROM stock";
  $qry_run = mysqli_query($link, $qry);
  if (!$qry_run) {
    die("Could not Select data: " . mysqli_error($link));
  }

  while ($row = mysqli_fetch_assoc($qry_run)) {
    $prid = (int)$row['prod_id'];

    $qr = "SELECT * FROM stock WHERE prod_id=$prid ORDER BY stock_id DESC LIMIT 1";
    $qr_run = mysqli_query($link, $qr);
    if (!$qr_run) {
      die("Could not Select data: " . mysqli_error($link));
    }

    while ($rw = mysqli_fetch_assoc($qr_run)) {
      $bchn  = $rw['batchno'];
      $exdt  = $rw['expdate'];
      $balan = (float)$rw['balance'];
      $usr = $rw['user'];

      $q  = "SELECT * FROM stock WHERE prod_id=$prid AND date='$my_desire_date' AND from_to='Inventory' ORDER BY stock_id DESC";
      $qr2 = mysqli_query($link, $q);
      if (!$qr2) {
        die("Could not Select data: " . mysqli_error($link));
      }

      if (mysqli_num_rows($qr2) > 0) {
        // already inserted
      } else {
        // echo $prid."---".$my_desire_date."---".'Inventory'."---".$bchn."---".$exdt."---".$balan."***".$usr."<br>";
        $qry = "INSERT INTO stock(prod_id,date,from_to,batchno,expdate,balance,user) VALUES ($prid,'$my_desire_date','Inventory','$bchn','$exdt',$balan,$usr)";
        $iz = mysqli_query($link, $qry);
        if (!$iz) {
          die('Could not Insert data1: ' . mysqli_error($link));
        }
      }
    }
  }
}
/////////////////////////////////////End-Inventory/////////////////////////////////////////////////