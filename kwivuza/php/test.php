<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <meta http-equiv="refresh" content="">
  <script type="text/javascript" src="highslide/highslide-with-html.js"></script>
  <link rel="stylesheet" type="text/css" href="highslide/highslide.css" />
  <title>Untitled Document</title>
  <?php
  function checkLatency($url)
  {
    $start = microtime(true);
    $response = @file_get_contents($url);
    $end = microtime(true);

    if ($response === false) {
      return false;
    }

    $latency = ($end - $start) * 1000;
    return $latency;
  }

  $urlToCheck = "https://kwivuza.rssb.rw/rw/auth/login";
  $latency = checkLatency($urlToCheck);

  if ($latency !== false && $latency <= 60000) {
    // echo "Latency to $urlToCheck is approximately {$latency}ms."; 
    // error_reporting(1|0);
    //  require "C:xampp/htdocs/medisoft/link.php";

    define("DB_HOST", "192.168.8.123"); // set database host 
    define("DB_USER", "reception1"); // set database user
    define("DB_PASS", "raymond1"); // set database password
    define("DB_NAME", "kibungo_435"); // set database name

    $link = mysqli_connect(DB_HOST, DB_USER, DB_PASS) or die("Couldn't make connection." . mysqli_connect_error());
    $db = mysqli_select_db($link, DB_NAME) or die("Couldn't select database" . mysqli_error($link));
    $file = 'C:xampp/htdocs/hie/medisoft/scrape_login/.env_rssb_test1';
    file_put_contents($file, '');
    $date = date('Y-m-d');
    $i = 0;

    $resultc = mysqli_query($link, "SELECT DISTINCT orders.client_id as id FROM orders,clients WHERE clients.client_id=orders.client_id AND insurance IN (1,2,3) AND orders.date = '$date' AND orders.cache=1 AND voucher_rssb = 0 AND deleted = 0 LIMIT 10");
    while ($row1 = mysqli_fetch_array($resultc)) {
      $idd = $row1['id'];
      $products = "SELECT client_id FROM diag_client,diags WHERE diag_client.diag_id=diags.id AND diag_client.client_id=$idd AND diag_client.date='$date' AND deleted = 0";
      $retval = mysqli_query($link, $products);
      if (!$retval) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $i++;
        $id = $row['client_id'];


        // Web Scraping 
        $his_name = [];
        $sel = "SELECT * FROM patients WHERE patient_id = $id";
        $qry = mysqli_query($link, $sel);
        $my_row = mysqli_fetch_array($qry);

        $his_phone_nbr = $my_row['police'];
        $his_na = $my_row['beneficiary'];
        if (strpos(strtoupper($his_na), 'BEBE ') !== false) {
          $his_nam = substr($his_na, 5);
        } else {
          $his_nam = $his_na;
        }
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
          if (!$retval) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $nurs = str_replace("'", "\\u0027",$row['user']);
            $diag1 = $row['english'];
            array_push($diag, $diag1);
          }
          array_push($nurse, $nurs);
          //545

          $ref = [];
          $products = "SELECT * FROM diag_client WHERE diag_client.client_id=$id AND diag_client.date='$date' AND ref <> '' AND ref <> 'none'";
          $retval = mysqli_query($link, $products);
          if (!$retval) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $refe = $row['ref'];
            array_push($ref, $refe);
          }

          $lab = [];
          $products = "SELECT acts.act,orders.quantity FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='laboratoire' AND orders.date='$date' AND orders.insured=1 AND deleted = 0";
          $retval = mysqli_query($link, $products);
          if (!$retval) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $itm = $row['item'];
            $ab = $row['act'];
            $qttyl = $row['quantity'];
            // $lab.=' '.$ab;
            array_push($lab, $row);
          }
          // print_r($lab);

          $act = [];
          $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='soins' AND orders.date='$date' AND orders.insured=1 AND deleted = 0";
          $retval = mysqli_query($link, $products);
          if (!$retval) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $act1 = $row['act'];
            $qttya = $row['quantity'];
            array_push($act, $act1);
          }


          $hosp = [];
          $dats = [];
          $products = "SELECT act,quantity FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='hospitalisation' AND orders.date='$date' AND orders.insured=1 AND orders.deleted = 0";
          $retval = mysqli_query($link, $products);
          if (!$retval) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $hosp1 = $row['act'];
            $qttya = $row['quantity'];
            $res_prod = mysqli_query($link, "SELECT entry_date,exit_date FROM hospitals WHERE client_id=$id AND date='$date' AND deleted = 0");
            while ($prod_row = mysqli_fetch_array($res_prod)) {
              $entry = $prod_row['entry_date'];
              $exit = $prod_row['exit_date'];
              array_push($dats, $entry, $exit);
            }
            array_push($hosp, $row, $dats);
          }

          //924
          $conso_c2 = [];
          $products_c2 = "SELECT consommables.name_consommable,orders.quantity FROM orders,consommables WHERE orders.client_id=$id AND orders.item=consommables.id AND orders.date='$date' AND orders.type='consommable' AND orders.insured=1 AND deleted = 0";
          $retval_c2 = mysqli_query($link, $products_c2);
          if (!$retval_c2) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($row_c2 = mysqli_fetch_array($retval_c2, MYSQLI_ASSOC)) {
            array_push($conso_c2, $row_c2);
          }

          $consu = [];
          $res = mysqli_query($link, "SELECT acts.act,orders.quantity FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='consultation' AND orders.date='$date' AND orders.insured=1 AND deleted = 0");
          while ($row_med = mysqli_fetch_array($res, MYSQLI_ASSOC)) {
            $consu1 = $row_med['act'];
            $qttycu = $row_med['quantity'];
            array_push($consu, $row_med);
          }

          $amb_a2 = [];
          $products_a2 = "SELECT acts.act,orders.quantity FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='ambulance' AND orders.date='$date' AND orders.insured=1 AND deleted = 0";
          $retval_a2 = mysqli_query($link, $products_a2);
          if (!$retval_a2) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($row_a2 = mysqli_fetch_array($retval_a2, MYSQLI_ASSOC)) {
            array_push($amb_a2, $row_a2);
          }

          $med_m2 = [];
          $products_m2 = "SELECT products.description,orders.quantity FROM orders,products WHERE orders.item=products.prod_id AND client_id=$id AND orders.type='med' AND orders.date='$date' AND orders.insured=1 AND deleted = 0";
          $retval_m2 = mysqli_query($link, $products_m2);
          if (!$retval_m2) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($row_m2 = mysqli_fetch_array($retval_m2, MYSQLI_ASSOC)) {
            array_push($med_m2, $row_m2);
          }
        }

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

        //  $retval_m22 = mysqli_query($link, "INSERT INTO sms VALUE('123','hello','$date')");
        //  if (!$retval_m22) { die('Could not get data: ' . mysqli_error($link)); }

        array_push($entries, $client);
        $jsonData = "client" . $i . "=" . json_encode($entries) . "\n";
        $existingData = file_get_contents('C:xampp/htdocs/hie/medisoft/scrape_login/.env_rssb_test1');
        $updatedData = $existingData . "\n" . $jsonData;
        $file = 'C:xampp/htdocs/hie/medisoft/scrape_login/.env_rssb_test1';
        file_put_contents($file, $updatedData);
      }
    }

    $srcfile = 'C:xampp/htdocs/hie/medisoft/scrape_login/.env_rssb_test1';
    $destfile = 'C:xampp/htdocs/hie/medisoft/scrape_login/.env_rssb_test';
    if (copy($srcfile, $destfile)) {
      /**echo "File has been copied!";*/
    } else {
      echo "File cannot be copied! \n";
    }
  } else {
    echo "Unable to reach $urlToCheck.";
    $file = 'C:xampp/htdocs/hie/medisoft/scrape_login/.env_rssb_test1';
    file_put_contents($file, '');
  }
  ?>