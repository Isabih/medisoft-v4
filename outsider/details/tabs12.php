  <?php
    error_reporting(1|0);
    include('../link.php');
    // ========Mustapha code================
    require('../consultation/consult.class.php');

    $cashFile ='../../verification/data'.DIRECTORY_SEPARATOR.'rugarama.json';
    $data = array(); 
    //======================================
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
      $a = mysqli_query($link, "INSERT INTO orders (client_id,item, type, quantity, unityp, service, period, date, status, insured, user) 
                                VALUES ($id,'$pid', 'consommable', 1, 0, $service, '$period', '$date', 'finished',0, '$uid')");
      if (!$a) {
        die('Could not Insert data: ' . mysqli_error($link));
      }
    }
    //======================client info===============================
    $qry = mysqli_query($link,"SELECT client_id,sex,age,CURDATE(),TIMESTAMPDIFF(YEAR,age,CURDATE()) 
    AS agee,insurance_code,categorie,beneficiary,insurance,department_aff,chef,famille
    FROM clients WHERE client_id='$id'");
    if(!$qry){ die('Error: '.mysqli_error($link)); }
    while($row = mysqli_fetch_array($qry,MYSQLI_ASSOC)){
      $id = $row['client_id'];
      $bene=$row['beneficiary'];
      $cat=$row['categorie'];
      $age=$row['agee'];
      $insurance_code=$row['insurance_code'];
      $sex=$row['sex'];
      $chef=$row['chef'];
      $famile=$row['famille'];
      $insurance=$row['insurance'];
      $dep=$row['department_aff'];
      $today=date('Y-m-d');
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
		$az = mysqli_query($link, "SELECT DISTINCT voucher_no FROM orders WHERE client_id='$id' AND period='$period' AND date='$date' AND insured=1 ORDER BY voucher_no DESC LIMIT 1");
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

		/////////////////////////////
    //=================================================================
    if($insurance=="MUSA"){
      $checkfirst =json_decode(file_get_contents('../..//verification/data/rugarama.json'));
      if(file_exists($cashFile)){
        if($cat == 1){
          $time = date('Y-m-d H:i:s');

          $tm_veri=[["item_veri_type"=>"TM","item_order_id"=>01,"item_u_p"=>0,"item_quantity"=>1,"item"=>"MUSA-TM","date"=>$date,"time"=>$time,"amounted"=>0,"comment"=>""]];
      
          $tm=[["tm_type"=>"TM","tm_order_id"=>01,"tm_u_p"=>0,"tm_quantity"=>1,"tm_item"=>"MUSA-TM","period"=>$period,"date"=>$date,"user"=>$uid]];
    
        }
        if($cat == 2 || $cat == 3 || $cat == 4){
          $time = date('Y-m-d H:i:s');

          $tm_veri=[["item_veri_type"=>"TM","item_order_id"=>01,"item_u_p"=>200,"item_quantity"=>1,"item"=>"MUSA-TM","date"=>$date,"time"=>$time,"amounted"=>0,"comment"=>""]];
      
          $tm=[["tm_type"=>"TM","tm_order_id"=>01,"tm_u_p"=>200,"tm_quantity"=>1,"tm_item"=>"MUSA-TM","period"=>$period,"date"=>$date,"user"=>$uid]];
        }
        
        $ve=['medicines'=>[],'consommables'=>[],'consultation'=>[],'laboratoire'=>[],'soins'=>[],'hospitalisation'=>[],'ambulance'=>[],'musa_tm'=>$tm_veri];
        $de=['medicines'=>[],'consommables'=>[],'consultation'=>[],'laboratoire'=>[],'soins'=>[],'hospitalisation'=>[],'ambulance'=>[],'musa_tm'=>$tm,'verification'=>$ve];
        
        $data=["client_id"=> $id,"day"=>$today,"voucher_no"=>$vn,"insurance"=>$insurance,"chef"=>$chef,"bene_insu_code"=>$famile,"bene"=>$bene,"insurance_code"=>$insurance_code,"sex"=>$sex,
            "age"=>$age,"cat"=>$cat,"dep"=>$dep,"period"=>$period,"checked"=>1,"verified"=>1,"done"=>0,"served"=>1,'items'=>$de];
  
            $consult = new Consult('../../verification/data/rugarama.json');
            $consult->insertNewClient($data);
        // foreach($checkfirst as $client): endforeach;
        // if($vn == 1 ){
        // }elseif($vn == $vn ){
        //   $consult->updatetm($id,'items',$tm,0,0,$period,$vn);
        //   $consult->updateVerif($id,'items','musa_tm',$tm_veri);
        // }else{
        //   $consult->updatetm($id,'items',$tm,0,0,$period,$vn);
        //   $consult->updateVerif($id,'items','musa_tm',$tm_veri);
        // }
        

      }else{
        // ['Consultation'=>[]]
        if($cat == 1){
          $time = date('Y-m-d H:i:s');

          $tm_veri=[["item_veri_type"=>"TM","item_order_id"=>01,"item_u_p"=>0,"item_quantity"=>1,"item"=>"MUSA-TM","date"=>$date,"time"=>$time,"amounted"=>0,"comment"=>""]];
      
          $tm=[["tm_type"=>"TM","tm_order_id"=>01,"tm_u_p"=>0,"tm_quantity"=>1,"tm_item"=>"MUSA-TM","service"=>$service,"period"=>$period,"date"=>$date,"user"=>$uid]];
    
        }
        if($cat == 2 || $cat == 3 || $cat == 4){
          $time = date('Y-m-d H:i:s');

          $tm_veri=[["item_veri_type"=>"TM","item_order_id"=>01,"item_u_p"=>200,"item_quantity"=>1,"item"=>"MUSA-TM","date"=>$date,"time"=>$time,"amounted"=>0,"comment"=>""]];
      
          $tm=[["tm_type"=>"TM","tm_order_id"=>01,"tm_u_p"=>200,"tm_quantity"=>1,"tm_item"=>"MUSA-TM","service"=>$service,"period"=>$period,"date"=>$date,"user"=>$uid]];
        }
        $ve=['medicines'=>[],'consommables'=>[],'consultation'=>[],'laboratoire'=>[],'soins'=>[],'hospitalisation'=>[],'ambulance'=>[],'musa_tm'=>$tm_veri];
        $de=['medicines'=>[],'consommables'=>[],'consultation'=>[],'laboratoire'=>[],'soins'=>[],'hospitalisation'=>[],'ambulance'=>[],'musa_tm'=>$tm,'verification'=>$ve];
        $data[]=["id"=>1,"client_id"=> $id,"day"=>$today,"voucher_no"=>$vn,"insurance"=>$insurance,"chef"=>$chef,"bene_insu_code"=>$famile,"bene"=>$bene,"insurance_code"=>$insurance_code,"sex"=>$sex,
        "age"=>$age,"cat"=>$cat,"dep"=>$dep,"period"=>$period,"checked"=>1,"verified"=>1,"done"=>0,"served"=>1,'items'=>$de];
        $json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
        $fh = fopen($cashFile, 'w');
        fwrite($fh,$json);
        fclose($fh);
        echo $json;
      }
  }
  ?>
  <html>

  <head>
    <title>EasyTabs Demo</title>
    <script src="../vendor/jquery-1.7.1.min.js" type="text/javascript"></script>
    <script src="../vendor/jquery.hashchange.min.js" type="text/javascript"></script>
    <script src="../lib/jquery.easytabs.min.js" type="text/javascript"></script>
      <?php
        // session_start();
        // if (!$_SESSION['valid_user']) {
        //   header("Location: login.php");
        //   exit;
        // }
      ?>
    <style>

      /* Example Styles  */
      .etabs {
        margin: 0;
        padding: 0;
      }

      .tab {
        display: inline-block;
        zoom: 1;
        text-decoration:none;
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
        <li class='tab'><a href="#conso"><strong>CONSOMABLES</strong></a></li>
        <li class='tab'><a href="#amb"><strong>AMBULANCE</strong></a></li>
        <li class='tab'><a href="#fac"><strong>FACTURE</strong></a></li>
      </ul>
      <div class='panel-container'>
        <div id="conso">
          <iframe style="position:absolute; border: 0px solid #F00; width: 549px; height: 216px;" src="../consultation/conso.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>&service=<?php echo $service; ?>"></iframe>
          <img src="../img/cons.jpg" style=" left:950px; position:absolute; height:150px; width:300px;">
        </div>

        <div id="amb">
          <iframe style="position: absolute; border: 0px solid #F00; width: 549px; height: 70px; " src="ambu.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>&service=<?php echo $service; ?>"></iframe>
          <img src="../img/amb.jpg" style=" left:1050px; position:absolute; height:150px; width:200px;">
        </div>

        <div id="fac">
          <iframe style="position: absolute; border: 0px solid #F00; width: 549px; height: 320px; " src="bill.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>&service=<?php echo $service; ?>"></iframe>
        </div>
      </div>
    </div>
  </body>

  </html>