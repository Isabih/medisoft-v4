<?php
include('../link.php');
include('../lib/library-co.php');
error_reporting(E_ERROR | E_PARSE);
$id = $_GET['id'];
$insu = $_GET['insu'];
$date = $_GET['date'];
$date_invoice = $_GET['date'];
$uid = $_GET['uid'];
$categorie = $_GET['categorie'];
$service = $_GET['service'];
$period = date("F-Y", strtotime($date));
// echo $period.'=='.$uid.'--'.$service;
if (isset($_GET['diag'])) {
  echo '<span style="position:absolute;left:125px;top:170px;background-color:#f00;height:45px;border-radius:20px;color:#fff;padding-top:15px;padding-left:10px;padding-right:10px;">No Diagnosis added!</span>';
}
// echo $period.'=='.$uid.'--'.$service;
if (isset($_GET['diag'])) {
  echo '<span style="position:absolute;left:125px;top:170px;background-color:#f00;height:45px;border-radius:20px;color:#fff;padding-top:15px;padding-left:10px;padding-right:10px;">No Diagnosis added!</span>';
}

?>
<script>
  function scrape_rssb(id, age, name, date, nurse, med, diag, consu, lab, act, conso, ref, act, hosp, amb) {
    // const name = JSON.stringify(nam);
    // console.info(id,age,name,date,nurse,med,diag,consu,lab,act,conso,ref,hosp,amb);
    // console.info(name);
    // var vouch = document.getElementById('voucher').value;
    var xhttp = new XMLHttpRequest();
    xhttp.onreadystatechange = function () {
      if (xhttp.readyState = 4 && xhttp.status == 200)
        console.log(xhttp.responseText);
    };
    xhttp.open("GET", "../scraping_clients/index.php?id=" + id + "&age=" + age + "&name=" + name + "&date=" + date + "&nurse=" + nurse + "&med=" + med + "&diag=" + diag + "&consu=" + consu + "&lab=" + lab + "&act=" + act + "&conso=" + conso + "&ref=" + ref + "&hosp=" + hosp + "&amb=" + amb, true);
    xhttp.send();
  }
</script>
<html>

<head>
  <title>EasyTabs Demo</title>
  <script type="text/javascript" src="../highslide/highslide-with-html.js"></script>
  <link rel="stylesheet" type="text/css" href="../highslide/highslide.css" />
  <link href="../css/medisoft.css" rel="stylesheet" type="text/css" media="screen" />
  <script src="../vendor/jquery-1.7.1.min.js" type="text/javascript"></script>
  <script src="../vendor/jquery.hashchange.min.js" type="text/javascript"></script>
  <script src="../lib/jquery.easytabs.min.js" type="text/javascript"></script>
  <script>
    function getVote(id, date) {
      if (window.XMLHttpRequest) {
        // code for IE7+, Firefox, Chrome, Opera, Safari
        xmlhttp = new XMLHttpRequest();
      } else {  // code for IE6, IE5
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
      }
      xmlhttp.onreadystatechange = function () {
        if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
          // console.log(xmlhttp.responseText);
          document.getElementById("poll23").innerHTML = xmlhttp.responseText;
        }
      }
      xmlhttp.open("GET", "status.php?id=" + id + "&date=" + date, true);
      xmlhttp.send();
    }
  </script>
  <?php
  session_start();
  if (!$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;
  }
  ////////////////////////
  $idletime = 900;
  if (isset($_SESSION['timeout'])) {
    $session_life = time() - $_SESSION['timeout'];
    if ($session_life > $idletime) {
      header("Location: logout.php");
    }
  }
  $_SESSION['timeout'] = time();
  /////////////////////
  ?>
  <?php
  if (isset($_POST['clientid'])) {
    $n = 0;
    $id = $_POST['clientid'];
    $date = $_POST['date'];
    $insu = $_POST['insu'];
    $categorie = $_POST['categorie'];
    $service = $_POST['service'];
    $uid = $_POST['uid'];
    $status = 'finished';
    $period = date("F-Y", strtotime($date));
    $pid = 1;

    $price = "SELECT unit_price, insured,type,id FROM consommables WHERE id=$pid ";
    $retvalprice = mysqli_query($link, $price);
    if (!$retvalprice) {
      die('Could not get data: ' . mysqli_error($link));
    }
    while ($rowp = mysqli_fetch_array($retvalprice, MYSQLI_ASSOC)) {
      $tarif = $rowp['unit_price'];
      $insured = $rowp['insured'];
      $typ = $rowp['type'];
    }

    $retval_status = mysqli_query($link, "SELECT products.description,orders.quantity,products.prod_id,orders.service,orders.user FROM orders,products WHERE orders.item=products.prod_id AND client_id=$id AND orders.type='med' AND orders.date='$date' AND cache=0 AND orders.insured=1");
    if (!$retval_status) {
      die('Could not get data: 1' . mysqli_error($link));
    }
    if (mysqli_num_rows($retval_status) > 0) {
      while ($rowstatus = mysqli_fetch_array($retval_status, MYSQLI_ASSOC)) {
        $medi = $rowstatus['description'];
        $qty = $rowstatus['quantity'];
        $service = $rowstatus['service'];
        $uid = $rowstatus['user'];
        $word = "tablet";
        if (stripos($medi, $word) !== false && $qty > 1) {
          $n++;
        }
      }
      // $a = mysqli_query($link, "INSERT INTO orders (client_id,item, type, quantity, unityp, service, period, date, status, insured, user) 
      //                         VALUES ($id,'$pid', 'consommable', $n, $tarif, $service, '$period', '$date', '$status',$insured, '$uid')");
      // if (!$a) { die('Could not Insert data: ' . mysqli_error($link)); }
    } else {
    }

    $rtvalmed = mysqli_query($link, "SELECT * FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.client_id='$id' AND diag_client.date='$date'");
    if (!$rtvalmed) {
      die('Could not get data: ' . mysqli_error($link));
    }
    if (mysqli_num_rows($rtvalmed) > 0) {
      mysqli_query($link, "UPDATE orders SET cache=1 WHERE client_id ='$id' AND date='$date'");
      mysqli_query($link, "UPDATE orders SET done =1 WHERE client_id ='$id' AND date='$date' AND type!='med' AND type!='laboratoire'");
      mysqli_query($link, "UPDATE lab_results SET done =1  WHERE client_id ='$id' AND date='$date'");
    } else {
      // echo 'hello';
      header("location: tabs-new-consult.php?id=" . $id . "&date=" . $date . "&insu=" . $insu . "&uid=" . $uid . "&categorie=" . $categorie . "&period=" . $period . "&service=" . $service . "&diag=nodiag");
    }
  }

  // if (isset($_POST['clientid2'])) {
  //   $id = $_POST['clientid2'];
  //   $date = $_POST['date'];
  //   mysqli_query($link, "UPDATE orders SET cache=3 WHERE client_id ='$id' AND date='$date'");    
  // }
  
  if (isset($_POST['clientid3'])) {
    $id = $_POST['clientid3'];
    $date = $_POST['date'];
    $rtvalmed = mysqli_query($link, "SELECT * FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.client_id='$id' AND diag_client.date='$date'");
    if (!$rtvalmed) {
      die('Could not get data: ' . mysqli_error($link));
    }
    if (mysqli_num_rows($rtvalmed) > 0) {
      $reta1 = mysqli_query($link, "SELECT * FROM orders WHERE client_id=$id AND orders.date = '$date' AND orders.cache=2 AND orders.voucher_rssb!=0");
      if (!$reta1) {
        die('Could not get data: ' . mysqli_error($link));
      }
      // while ($roc1 = mysqli_fetch_array($reta1, MYSQLI_ASSOC)) { 
      if (mysqli_num_rows($reta1) > 0) {
        mysqli_query($link, "UPDATE orders SET cache=3 WHERE client_id ='$id' AND date='$date'");
      } else {
        mysqli_query($link, "UPDATE orders SET cache=1 WHERE client_id ='$id' AND date='$date'");
      }
      mysqli_query($link, "UPDATE orders SET done =1 WHERE client_id ='$id' AND date='$date' AND type!='med' AND type!='laboratoire'");
      mysqli_query($link, "UPDATE lab_results SET done =1  WHERE client_id ='$id' AND date='$date'");
    } else {
      // echo 'hello';
      header("location: tabs-new-consult.php?id=" . $id . "&date=" . $date . "&insu=" . $insu . "&uid=" . $uid . "&categorie=" . $categorie . "&period=" . $period . "&service=" . $service);
    }
  }
  ?>

  <script type="text/javascript">
    $(document).ready(function () {
      $('#tab-container').easytabs();
    });
  </script>
</head>

<body>
  <div id="tab-container" class='tab-container'>
    <ul class='etabs'>
      <?php //122,225 ------------145,496
      consult_li('#cons', 'CONSULTATION');
      consult_li('#lab', 'EXAMS');
      consult_li('#diag', 'DIAGNOSTICS');
      consult_li('#med', 'MEDICAMENTS');
      consult_li('#conso', 'CONSUMMABLES');
      consult_li('#act', 'ACTS MEDICAL ');
      consult_li('#hosp', 'HOSPITALISATION');
      consult_li('#ref', 'REFERENCE');
      consult_li('#sec', 'SECOND DIAG  FOUNDATION');
      // consult_li('#rendez-vous', 'RENDEZ-VOUS');
      ?>
    </ul>
    <div class='panel-container' style="background-color:#FFF; height: 555px;"
      onmouseover="getVote('<?= $id; ?>','<?= $date; ?>')">
      <?php
      consult_tab('cons', 'consult.php', $id, $insu, $date, $uid, $service);
      consult_tab('lab', 'location/examen.php', $id, $insu, $date, $uid, $service);
      consult_tab('diag', 'diag.php', $id, $insu, $date, $uid, $service);
      consult_tab('med', 'drugs.php', $id, $insu, $date, $uid, $service);
      consult_tab('conso', 'consum.php', $id, $insu, $date, $uid, $service);
      consult_tab('act', 'actes.php', $id, $insu, $date, $uid, $service);
      consult_tab('hosp', 'hosp.php', $id, $insu, $date, $uid, $service);
      consult_tab('ref', 'ref.php', $id, $insu, $date, $uid, $service);
      consult_tab('sec', 'diag-suggest.php', $id, $insu, $date, $uid, $service);
      // consult_tab('rendez-vous', '../lab-rendez-vous.php',$id, $insu, $date, $uid, $service);
      ?>

    </div>
  </div>
  <iframe
    style="position:absolute; overflow:hidden; box-shadow: 0px 0px 10px 0px #000; border: 2px solid #F00; background-color:#FFF; left: 10px; top: 338px; width: 98%; height: 275px;"
    src="invoice-co.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&categorie=<?php echo $categorie; ?>&date=<?php echo $date_invoice; ?>&period=<?php echo $period; ?>"></iframe>
  <!-----------------clear-consultation-waiting-list--------------------->


  <form action="tabs-new-consult.php" method="post">
    <input type="hidden" name="next" />
    <input type="hidden" name=" date" value="<?php echo $date ?>" />
    <input type="hidden" name="period" value="<?php echo $period ?>" />
    <input type="hidden" name="insu" value="<?php echo $insu ?>" />
    <input type="hidden" name="categorie" value="<?php echo $categorie ?>" />
    <input type="hidden" name="service" value="<?php echo $service ?>" />
    <input type="hidden" name="uid" value="<?php echo $uid ?>" />

    <!-- <button style="position:absolute; left: 740px; top: 220px; border:0px; background-color:transparent "><img src="../img/verified.png"></button> -->
    <div id="poll23"></div>
    <?php ?>
  </form>
  <?php
  if (isset($_GET['id'])) {
    $his_name = [];
    $sel = "SELECT * FROM clients WHERE client_id = $id";
    $qry = mysqli_query($link, $sel);
    $my_row = mysqli_fetch_array($qry);

    $his_phone_nbr = $my_row['police'];
    $his_nam = $my_row['beneficiary'];
    $his_id = $my_row['insurance_code'];
    $agedate = $my_row['age'];
    $hisDate = date("Y/d/m", strtotime($agedate));
    $today = date('Y-m-d');
    $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
    array_push($his_name, $his_nam);

    if (!empty($id)) {
      //line 522
      $diag = [];
      $nurse = [];
      $products = "SELECT * FROM diag_client,diags WHERE diag_client.diag_id=diags.id AND diag_client.client_id=$id AND diag_client.date='$date'";
      $retval = mysqli_query($link, $products);
      if (!$retval) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $nurs = $row['user'];
        $diag1 = $row['english'];
        array_push($diag, $diag1);
      }
      // array_push($nurse, $nurs);
      //545
  
      $ref = [];
      $products = "SELECT * FROM diag_client WHERE diag_client.client_id=$id AND diag_client.date='$date' AND ref <> ''";
      $retval = mysqli_query($link, $products);
      if (!$retval) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $refe = $row['ref'];
        array_push($ref, $refe);
      }

      $lab = [];
      $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='laboratoire' AND orders.date='$date' AND cache=0 AND orders.insured=1";
      $retval = mysqli_query($link, $products);
      if (!$retval) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $itm = $row['item'];
        $ab = $row['act'];
        $qttyl = $row['quantity'];
        // $lab.=' '.$ab;
        array_push($lab, $ab);
      }
      // print_r($lab);
  
      $act = [];
      $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='soins' AND orders.date='$date' AND cache=0 AND orders.insured=1";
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
      $products = "SELECT act,quantity FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='hospitalisation' AND orders.date='$date' AND cache=0 AND orders.insured=1";
      $retval = mysqli_query($link, $products);
      if (!$retval) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $hosp1 = $row['act'];
        $qttya = $row['quantity'];
        $res_prod = mysqli_query($link, "SELECT entry_date,exit_date FROM hospital WHERE client_id=$id AND date='$date' ");
        while ($prod_row = mysqli_fetch_array($res_prod)) {
          $entry = $prod_row['entry_date'];
          $exit = $prod_row['exit_date'];
          array_push($dats, $entry, $exit);
        }
        array_push($hosp, $row, $dats);
      }

      //924
      $conso_c1 = [];
      $products_c1 = "SELECT consommables.name_consommable,orders.quantity FROM orders,consommables WHERE orders.client_id=$id AND orders.item=consommables.id AND orders.date='$date' AND orders.type='consommable' AND cache=0 AND orders.insured=1";
      $retval_c1 = mysqli_query($link, $products_c1);
      if (!$retval_c1) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($row_c1 = mysqli_fetch_array($retval_c1, MYSQLI_ASSOC)) {
        array_push($conso_c1, $row_c1);
      }

      $consu = [];
      $res = mysqli_query($link, "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='consultation' AND orders.date='$date' AND cache=0 AND orders.insured=1");
      while ($row_med = mysqli_fetch_array($res)) {
        $consu1 = $row_med['act'];
        $qttycu = $row_med['quantity'];
        array_push($consu, $consu1);
        // $prod=$row_med['user'];      
        // $res_prod = mysqli_query($link, "SELECT fullname FROM users WHERE id = '$prod'");
        // while($prod_row = mysqli_fetch_array($res_prod)) {
        // $nurse = $prod_row['fullname'];
        // }
      }

      $amb_a1 = [];
      $products_a1 = "SELECT acts.act,orders.quantity FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='ambulance' AND orders.date='$date' AND cache=0 AND orders.insured=1";
      $retval_a1 = mysqli_query($link, $products_a1);
      if (!$retval_a1) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($row_a1 = mysqli_fetch_array($retval_a1, MYSQLI_ASSOC)) {
        array_push($amb_a1, $row_a1);
      }

      $med_m1 = [];
      $products_m1 = "SELECT products.description,orders.quantity FROM orders,products WHERE orders.item=products.prod_id AND client_id=$id AND orders.type='med' AND orders.date='$date' AND cache=0 AND orders.insured=1";
      $retval_m1 = mysqli_query($link, $products_m1);
      if (!$retval_m1) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($row_m1 = mysqli_fetch_array($retval_m1, MYSQLI_ASSOC)) {
        array_push($med_m1, $row_m1);
      }
    }

    ?>

    <!-- <button style="position:absolute; left: 540px; top: 270px; border:0px; background-color:#00f; " onclick="scrape_rssb('<?= htmlspecialchars($his_id) ?>','<?= $years ?>','<?= htmlspecialchars(json_encode($his_name)) ?>','<?= $date ?>','<?= htmlspecialchars(json_encode($nurse)) ?>','<?= htmlspecialchars(json_encode($med_m1)) ?>','<?= htmlspecialchars(addslashes(json_encode($diag))) ?>','<?= htmlspecialchars(json_encode($consu)) ?>','<?= htmlspecialchars(json_encode($lab)) ?>','<?= htmlspecialchars(json_encode($act)) ?>','<?= htmlspecialchars(json_encode($conso_c1)) ?>','<?= htmlspecialchars(json_encode($ref)) ?>','<?= htmlspecialchars(json_encode($hosp)) ?>','<?= htmlspecialchars(json_encode($amb_a1)) ?>');alert('RSSB Data clicked..!');"> <?php echo $_GET['id'] ?> RSSB DATA</button> -->

    <?php
  }

  ?>


  <!-----------------clear-consultation-waiting-list--------------------->

  <?php if ($insu == 'MUSA') { ?>
  <a href="../form_copy_nurse.php?client_id=<?php echo $id; ?>&date=<?php echo $date ?>" target="_blank"><button
      style="position:absolute;border-radius:0px 200px 10px 10px;width:150px;border:1px solid #09F;height:25px; background-color:#BFD;left:10px;top:310px;height:27px;z-index:1;"><b>FICHE
        MUSA</b></button></a>
  <?php } ?>
  <?php if ($service == 7) { ?>
  <!-- <a href="../reportz/pcmi_consult.php?client_id=<?php echo $id; ?>&date=<?php echo $date ?>" target="_blank"><button style="position:absolute;border-radius:0px 200px 10px 10px;width:150px;border:1px solid #09F;height:25px; background-color:#BFD;left:15%;top:310px;height:27px;z-index:1;"><b>REGISTER PCIME</b></button></a> -->
  <?php } ?>
  <?php if ($service == 7) { ?>
    <!-- <a href="../reportz/red_full_consult.php?client_id=<?php echo $id; ?>&date=<?php echo $date ?>" target="_blank"><button style="position:absolute;border-radius:0px 200px 10px 10px;width:180px;border:1px solid #09F;height:25px; background-color:#BFD;left:35%;top:310px;height:27px;z-index:1;"><b>REGISTER PCIME-RED</b></button></a> -->
  <?php } ?>
  <?php if ($service == 7) { ?>
    <!-- <a href="../reportz/yellow_full_consult.php?client_id=<?php echo $id; ?>&date=<?php echo $date ?>" target="_blank"><button style="position:absolute;border-radius:0px 200px 10px 10px;width:200px;border:1px solid #09F;height:25px; background-color:#BFD;left:65%;top:310px;height:27px;z-index:1;"><b>REGISTER PCIME-YELLOW</b></button></a> -->
  <?php } ?>
  <?php if ($service == 1) { ?>
    <!-- <a href="../reportz/opd_full_cons.php?client_id=<?php echo $id; ?>&date=<?php echo $date ?>" target="_blank"><button style="position:absolute;border-radius:0px 200px 10px 10px;width:150px;border:1px solid #09F;height:25px; background-color:#BFD;left:30%;top:310px;height:27px;z-index:1;"><b>REGISTER OPD</b></button></a> -->
  <?php } ?>
  <a href="../fiche_display2.php?client=<?php echo $id; ?>" target="_blank"><button
      style="position:absolute;border-radius:200px 0px 10px 10px;width:190px;border:1px solid #09F;height:25px; background-color:#BFD;right:10px;top:310px;height:27px;z-index:1;"><b>FICHE
        DU PATIENT</b></button></a>




</body>

</html>