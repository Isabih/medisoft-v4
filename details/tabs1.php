  <?php
  error_reporting(1 | 0);
  include('../link.php');
  include '../lib/tabs.php';

  session_start();
  $user = $_SESSION['name'];
  $select_query = "SELECT * FROM users WHERE fullname='$user'";
  $select_query_run = mysqli_query($link, $select_query);
  if ($select_query_run) {
    if (mysqli_num_rows($select_query_run) > 0) {
      $row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC);
      $uid = $row['id'];
    } else {
      die('Error in the SELECT query' . mysqli_error($link));
    }
  }

  if (isset($_POST['service'])) {
    $service = $_POST['service'];
    $id = $_POST['id'];
    $insu = $_POST['insu'];
    $date = $_POST['date'];
    $period = date("F-Y", strtotime($date));
    $pid = 288;
    if ($insu == 'MUSA') {
      $musa = 1;
    }
    $qryq = mysqli_query($link, "SELECT * FROM orders WHERE client_id='$id' and date='$date' and item='288'");
  if (!$qryq) { die('Error: ' . mysqli_error($link));  }
  if (mysqli_num_rows($qryq) > 0) {
    $ba = mysqli_query($link, "DELETE FROM orders WHERE client_id='$id' and date='$date' and item='288'");
    if (!$ba) { die('Could not Insert data: ' . mysqli_error($link)); }

    $a = mysqli_query($link, "INSERT INTO orders (client_id,item, type, quantity, unityp, service, period, date, status, insured, user) 
                                VALUES ($id,'$pid', 'consommable', 1, 0, $service, '$period', '$date', 'finished',0, '$uid')");
    if (!$a) { die('Could not Insert data: ' . mysqli_error($link)); }
  }else{
    $a = mysqli_query($link, "INSERT INTO orders (client_id,item, type, quantity, unityp, service, period, date, status, insured, user) 
                                VALUES ($id,'$pid', 'consommable', 1, 0, $service, '$period', '$date', 'finished',0, '$uid')");
    if (!$a) { die('Could not Insert data: ' . mysqli_error($link)); }
  }
  }

  // ========Mustapha code================
  // require('../consultation/consult.class.php');
  // $defper = "SELECT age	FROM clients WHERE client_id='$id'  ";
  // $retvalper = mysqli_query($link, $defper);
  // if (!$retvalper) {
  //   die('Could not get data: ' . mysqli_error($link));
  // }
  // while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
  //   $imyaka = $defrowper['age'];
  // }
  // $today=date('Y-m-d');
  // $amezi = round((strtotime($today) - strtotime($imyaka)) / 60 / 60 / 24 / 30, 0);
  // $iminsi = round((strtotime($today) - strtotime($imyaka)) / 60 / 60 / 24, 0);
  // $imyak = round((strtotime($today) - strtotime($imyaka)) / 60 / 60 / 24 / 30 / 12, 0);

  // if ($iminsi <= 7) 
  // $cashFile ='../../database'.DIRECTORY_SEPARATOR.'pcmi-yellow.json';
  // elseif ($iminsi >= 7 && $amezi < 2)
  // $cashFile ='../../database'.DIRECTORY_SEPARATOR.'pcmi-red.json';
  // elseif ($amezi >= 2 && $imyak < 5)
  // $cashFile ='../../database'.DIRECTORY_SEPARATOR.'pcmi.json';
  // elseif ($imyak >= 5 && $service == 1)
  // $cashFile ='../../database'.DIRECTORY_SEPARATOR.'opd.json';
  // else
  // $cashFile ='../../database'.DIRECTORY_SEPARATOR.'others.json';

  // $data = array(); 

  //======================================
  //======================client info===============================
  $qry = mysqli_query($link, "SELECT client_id,sex,age,CURDATE(),TIMESTAMPDIFF(YEAR,age,CURDATE()) AS agee,
    insurance_code,categorie,beneficiary,insurance,department_aff,chef,famille,village,cellule,sector    
    FROM clients WHERE client_id='$id'");
  if (!$qry) {
    die('Error: ' . mysqli_error($link));
  }
  while ($row = mysqli_fetch_array($qry, MYSQLI_ASSOC)) {
    $id = $row['client_id'];
    $bene = $row['beneficiary'];
    $cat = $row['categorie'];
    $age = $row['age'];
    $insurance_code = $row['insurance_code'];
    $sex = $row['sex'];
    $chef = $row['chef'];
    $sector2 = $row['sector'];
    $defper7 = "SELECT section FROM sector WHERE sector_code=$sector2";
    $retvalper7 = mysqli_query($link, $defper7);
    if (!$retvalper7) {
      die('Could not get data: ' . mysqli_error($link));
    }
    while ($row7 = mysqli_fetch_array($retvalper7, MYSQLI_ASSOC)) {
      $sector = $row7['section'];
    }
    $cellule = $row['cellule'];
    $village = $row['village'];
    $famile = $row['famille'];
    $insurance = $row['insurance'];
    $dep = $row['department_aff'];
    $today = date('Y-m-d');
    $period = date("F-Y", strtotime($today));
  }

  //generating the voucher number

  $no = 0;
  $number = "SELECT voucher_no  FROM orders WHERE period='$period' ORDER BY voucher_no DESC LIMIT 1";
  $retvalmed1 = mysqli_query($link, $number);
  if (!$retvalmed1) {
    die('Could not get data: ' . mysqli_error($link));
  }
  while ($row = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
    $no = $row['voucher_no'];
  }
  $az = mysqli_query($link, "SELECT DISTINCT voucher_no FROM orders 
    WHERE client_id='$id' AND period='$period' AND date='$date' AND insured=1 
    ORDER BY voucher_no DESC LIMIT 1");
  if (!$az) {
    die('Could not Insert data: ' . mysqli_error($link));
  }
  while ($rowv = mysqli_fetch_array($az, MYSQLI_ASSOC)) {
    $numb = $rowv['voucher_no'];
  }
  if ($numb == 0) {
    $vn = $no + 1;
  }
  if ($numb != 0) {
    $vn = $numb;
  }
  if ($insu == 'MUSA') {
    $musa = 1;
  }
  /////////////////////////////
  //=================================================================
  // if($insurance=="MUSA"){

  // $time = date('Y-m-d H:i:s');

  // if(file_exists($cashFile)){

  //   if ($iminsi <= 7) 
  //   $consult = new Consult('../../database/pcmi-yellow.json');
  //   elseif ($iminsi >= 7 && $amezi < 2)
  //   $consult = new Consult('../../database/pcmi-red.json');
  //   elseif ($amezi >= 2 && $imyak < 5)
  //   $consult = new Consult('../../database/pcmi.json');
  //   elseif ($imyak >= 5 && $service == 1)
  //   $consult = new Consult('../../database/opd.json');
  //   else
  //   $consult = new Consult('../../database/others.json');

  //   $info=[["time"=>$time,"day"=>$today,"period"=>$period,"checked"=>0,"verified"=>0,"done"=>0,"served"=>0,"voucher_no"=>0]];
  //   $ve=['medicines'=>[],'consommables'=>[],'consultation'=>[],'laboratoire'=>[],'soins'=>[],'hospitalisation'=>[],'ambulance'=>[],'musa_tm'=>[]];
  //   $de=['informations'=>$info,'medicines'=>[],'consommables'=>[],'consultation'=>[],'laboratoire'=>[],'soins'=>[],'hospitalisation'=>[],'ambulance'=>[],'musa_tm'=>[],'verification'=>$ve];
  //   $data=["client_id"=> $id,"day"=>$today,"insurance"=>$insurance,"chef"=>$chef,"bene_insu_code"=>$famile,"bene"=>$bene,"insurance_code"=>$insurance_code,"sex"=>$sex,
  //   "sector"=>$sector,"cellule"=>$cellule,"village"=>$village,"age"=>$age,"cat"=>$cat,"dep"=>$dep,'last_served'=>$today,'items'=>$de];

  //   $consult->insertNewClient($data);

  // }else{
  //   $info=[["time"=>$time,"day"=>$today,"period"=>$period,"checked"=>0,"verified"=>0,"done"=>0,"served"=>0]];
  //   $ve=['medicines'=>[],'consommables'=>[],'consultation'=>[],'laboratoire'=>[],'soins'=>[],'hospitalisation'=>[],'ambulance'=>[],'musa_tm'=>[]];
  //   $de=['informations'=>$info,'medicines'=>[],'consommables'=>[],'consultation'=>[],'laboratoire'=>[],'soins'=>[],'hospitalisation'=>[],'ambulance'=>[],'musa_tm'=>[],'verification'=>$ve];
  //   $data[]=["id"=>1,"client_id"=> $id,"day"=>$today,"insurance"=>$insurance,"chef"=>$chef,"bene_insu_code"=>$famile,"bene"=>$bene,"insurance_code"=>$insurance_code,"sex"=>$sex,
  //   "sector"=>$sector,"cellule"=>$cellule,"village"=>$village,"age"=>$age,"cat"=>$cat,"dep"=>$dep,'last_served'=>$today,'items'=>$de];
  //   $json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
  //   $fh = fopen($cashFile, 'w');
  //   fwrite($fh,$json);
  //   fclose($fh);
  //   // echo $json;
  // }

  // }

  ?>
  <html>

  <head>
    <title>EasyTabs Demo</title>
    <script src="../vendor/jquery-1.7.1.min.js" type="text/javascript"></script>
    <script src="../vendor/jquery.hashchange.min.js" type="text/javascript"></script>
    <script src="../lib/jquery.easytabs.min.js" type="text/javascript"></script>
    <style>
      /* Example Styles  */
      .etabs {
        margin: 0;
        padding: 0;
      }

      .tab {
        display: inline-block;
        zoom: 1;
        text-decoration: none;
        *display: inline;
        background: #eee;
        border: solid 1px #06F;
        color: #000;
        border-bottom: none;
        -moz-border-radius: 4px 4px 0 0;
        -webkit-border-radius: 4px 4px 0 0;
      }

      .tab a {
        font-size: 14px;
        text-decoration: none;
        color: #000;
        line-height: 2em;
        display: block;
        padding: 0 10px;
        outline: none;
      }

      .tab a:hover {
        text-decoration: none;
      }

      .tab:hover {
        background-color: #CAE4FF;
      }

      .tab.active {
        background: #fff;
        box-shadow: 0px 0px 5px 0px #000;
        padding-top: 6px;
        position: relative;
        top: 1px;
        border: 3px solid #F00;
      }

      .tab a.active {
        font-weight: bold;
      }

      .tab-container .panel-container {
        background: #fff;
        border: solid #666 1px;
        padding: 10px;
        -moz-border-radius: 0 4px 4px 4px;
        -webkit-border-radius: 0 4px 4px 4px;
      }

      .panel-container {
        margin-bottom: 10px;
        height: 220px;
      }
    </style>
    <script type="text/javascript">
      $(document).ready(function() {
        $('#tab-container').easytabs();
      });
    </script>
  </head>

  <body>
    <div id="tab-container" class='tab-container'>
      <ul class='etabs'>
        <?php
        details_li('#conso', '../img/icons/conso.png', 'CONSOMMABLES');
        details_li('#trait', '../img/icons/act.png', 'Acte Medical');
        details_li('#amb', '../img/icons/ambulance.png', 'AMBULANCE');
        details_li('#bill', '../img/icons/bill.png', 'Facture');
        ?>
      </ul>
      <div class='panel-container'>
        <?php
        details_tab('conso', 'consum.php', $id, $insu, $date, $service);
        details_tab('amb', 'ambu.php', $id, $insu, $date, $service);
        details_tab('trait', 'actes.php', $id, $insu, $date, $service);
        details_tab('bill', 'bill.php', $id, $insu, $date, $service);
        ?>
      </div>
    </div>
  </body>

  </html>