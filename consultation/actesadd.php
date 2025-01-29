<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
   <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
   <title>Untitled Document</title>
</head>

<body>
   <?php
      error_reporting(E_PARSE | E_ERROR);
      session_start();
      if (!$_SESSION['valid_user']) {
         header("Location: login.php");
         exit;
      }
   ?>
   <?php
      include('../link.php');
      if (isset($_POST['product'])) {
         $qtty = $_POST['qtty'];
         $prod = $_POST['product'];
         $_SESSION['prod'] = $prod;
         $id = $_POST['id'];
         $insu = $_POST['insu'];
         $date = $_POST['date'];
         $entry = $_POST['entry'];
         $time = date('Y-m-d H:i:s');
         $exit = $_POST['exit'];
         $service = $_POST['service'];
         $price = "SELECT type,ta, tb, tc, td, te, insured FROM acts WHERE act_id='$prod' ";
         $retvalprice = mysqli_query($link, $price);
         if (!$retvalprice) {
            die('Could not get data: ' . mysqli_error($link));
         }
         while ($rowp = mysqli_fetch_array($retvalprice, MYSQLI_ASSOC)) {
            if ($insu == 'MUSA')
               $tarif = $rowp['ta'];
            elseif ($insu == 'PRIVE')
               $tarif = $rowp['te'];
            elseif ($insu == 'RSSB')
               $tarif = $rowp['tc'];
            elseif ($insu == 'MMI' or 'UR')
               $tarif = $rowp['tb'];
            else
               $tarif = $rowp['td'];
            $type = $rowp['type'];
            $insured = $rowp['insured'];
         }
         $status = 'finished';
         $period = date("F-Y", strtotime($date));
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
         //generating the voucher number
         if($insured == 1){
            $no = 0;
            $number = "SELECT voucher_no  FROM orders WHERE period='$period' ORDER BY voucher_no DESC LIMIT 1";
            $retvalmed1 = mysqli_query($link, $number);
            if (!$retvalmed1) { die('Could not get data: ' . mysqli_error($link)); }
            while ($row = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) { $no = $row['voucher_no']; }
      
            $az = mysqli_query($link, "SELECT DISTINCT voucher_no FROM orders WHERE client_id='$id' AND period='$period' AND date='$date' AND insured=1 ORDER BY voucher_no DESC LIMIT 1");
            if (!$az) { die('Could not Insert data: ' . mysqli_error($link)); }
            while ($rowv = mysqli_fetch_array($az, MYSQLI_ASSOC)) { $numb = $rowv['voucher_no']; }
            if ($numb == 0) {
               $vn = $no + 1;
            }
            if ($numb != 0) {
               $vn = $numb;
            }
         }else{$vn=0;}
         /////////////////////////////
         $zx = mysqli_query($link, "INSERT INTO orders (client_id,item, type, quantity, unityp, service, period, time,date, status, insured, user)VALUES ($id,'$prod', '$type', $qtty, $tarif, $service, '$period', '$time','$date', '$status','$insured', '$uid')");
         $upids = mysqli_query($link, "SELECT upid FROM upids WHERE client_id='$id'");
         $upid =  mysqli_fetch_array($upids, MYSQLI_ASSOC);
   
         if ($upid == 0) {
            // echo '<script>alert("This Patient has no UPID")</script>';
         } else if ($type == 'ambulance') {
            $type_encounter = "ambulance";
            $item_id = $item_id;
            include "../encounters/create_encounters.php";
         }
         if(!$zx){ die('Error: '.mysqli_error($link)); }

         $c = mysqli_query($link, "SELECT order_id FROM orders WHERE item='$prod' AND date='$date' AND type='$type' AND user='$uid'");
         if(!$c){ die('Error 74: '.mysqli_error($link));}
         while($rw=mysqli_fetch_array($c,MYSQLI_ASSOC)){
            $oid=$rw['order_id'];
         }

         if ($type == 'hospitalisation') {                     
            $select_query_run = mysqli_query($link, "SELECT * FROM hospital WHERE client_id='$id' AND date='$date'"); 
            if (!$select_query_run) { die('Error in the Insert QueryF:' . mysqli_error($link)); }                    
            if (mysqli_num_rows($select_query_run) > 0) {
               echo '<font color="red">Dates already entered!</font>';
            }else{
               $fd = mysqli_query($link, "INSERT INTO hospital (entry_date,exit_date,client_id,date,user) VALUES ('$entry', '$exit','$id','$date','$uid')");
               if (!$fd) { die('Error in the Insert QueryG:' . mysqli_error($link)); }
               $upids = mysqli_query($link, "SELECT upid FROM upids WHERE client_id='$id'");
               $upid =  mysqli_fetch_array($upids, MYSQLI_ASSOC);
         
               if ($upid == 0) {
               //   echo '<script>alert("This Patient has no UPID")</script>';
               } else if ($type == 'hospitalisation') {
               //   $type_encounter = "hospitalisation";
               // //   $item_id = $item_id;
               //   include "../encounters/create_encounters.php";
               }
            }
         }
         $_SESSION['prod'] = $prod;
      }
      if (isset($_POST['ref'])) {
         $ref = $_POST['ref'];
         $id = $_POST['id'];
         $insu = $_POST['insu'];
         $date = $_POST['date'];
         $user = $_SESSION['name'];
         $d = mysqli_query($link, "INSERT INTO diag_client (client_id,diag_id,diag_id_sec,date,ref,user) VALUES ($id,'0',0,'$date','$ref','$user')");
         $upids = mysqli_query($link, "SELECT upid FROM upids WHERE client_id='$id'");
         $upid =  mysqli_fetch_array($upids, MYSQLI_ASSOC);
   
         if ($upid == 0) {
         //   echo '<script>alert("This Patient has no UPID")</script>';
         } else {
         //   $type_encounter = "transfert";
         // //   $item_id = $item_id;
         //   include "../encounters/create_encounters.php";
         }
         if (!$d) {
            die('Could not Insert Data: ' . mysqli_error($link));
         }
         echo 'Reference ajouté';
         include('ref1.php'); 
      }
      if ($type == 'soins')
         include('actes1.php');
      elseif ($type == 'hospitalisation')
         include('hosp1.php');
      elseif ($type == 'ambulance')
         echo 'Ambulance ajouté';

         //=================================================
         // Mustapha code ibifasha JSON :
         //=================================================

            if($type=="soins")
            {
               $time = date('Y-m-d H:i:s');

               $qry = mysqli_query($link,"SELECT * FROM acts WHERE act_id = $prod");
               if(!$qry){ die('Error: '.mysqli_error($link)); }
               while($row = mysqli_fetch_array($qry,MYSQLI_ASSOC)){
                  $soins = $row['act'];					
               }

               // $data_veri=[["item_veri_type"=>$type,"item_order_id"=>$oid,"item_u_p"=>$tarif,"item_quantity"=>$qtty,"item"=>$soins,"date"=>$date,"time"=>$time,"amounted"=>0,"qtyde"=>0,"total"=>$tarif*$qtty,"comment"=>""]];
         
               // $data=[["act_med_type"=>$type,"act_med_order_id"=>$oid,"act_med_u_p"=>$tarif,"act_med_quantity"=>$qtty,"act_med_item"=>$soins,"service"=>$service,"period"=>$period,"date"=>$date,
               // "status"=>$status,"insured"=>$insured,"user"=>$uid]];

               // $consult->updatesoin($id,'items',$data,1,1,$period,$vn);
					// if ($insu == 'MUSA') {
               //    $consult->updateVerif($id,'items','soins',$data_veri,$prod);
               // }
            }
            if($type=="hospitalisation")
            {
               $time = date('Y-m-d H:m:s');

               $qry = mysqli_query($link,"SELECT * FROM acts WHERE act_id = $prod");
               if(!$qry){ die('Error: '.mysqli_error($link)); }
               while($row = mysqli_fetch_array($qry,MYSQLI_ASSOC)){
                  $hosp = $row['act'];					
               }

               // $data_veri=[["item_veri_type"=>$type,"item_order_id"=>$oid,"item_u_p"=>$tarif,"item_quantity"=>$qtty,"item"=>$hosp,"date"=>$date,"time"=>$time,"amounted"=>0,"qtyde"=>0,"total"=>$tarif*$qtty,"comment"=>""]];
         
               // $data=[["hosp_type"=>$type,"hosp_order_id"=>$oid,"hosp_u_p"=>$tarif,"hosp_quantity"=>$qtty,"hosp_item"=>$hosp,"entry_date"=>$entry,"exit_date"=>$exit,"time"=>$time,"service"=>$service,"status"=>$status,"period"=>$period,"date"=>$date,"insured"=>$insured,"user"=>$uid]];

               // $consult->updatehosp($id,'items',$data,1,1,$period,$vn); 

					// if ($insu == 'MUSA') {
               //    $consult->updateVerif($id,'items','hospitalisation',$data_veri,$hosp);
               // }
            }
            if($type=="ambulance")
            {

               $time = date('Y-m-d H:m:s');

               $qry = mysqli_query($link,"SELECT * FROM acts WHERE act_id = $prod");
               if(!$qry){ die('Error: '.mysqli_error($link)); }
               while($row = mysqli_fetch_array($qry,MYSQLI_ASSOC)){
                  $hosp = $row['act'];					
               }

               // $data_veri=[["item_veri_type"=>$type,"item_order_id"=>$prod,"item_u_p"=>$tarif,"item_quantity"=>$qtty,"item"=>$hosp,"date"=>$date,"time"=>$time,"amounted"=>0,"qtyde"=>0,"total"=>$tarif*$qtty,"comment"=>""]];
         
               // $data=[["ambu_type"=>$type,"ambu_order_id"=>$prod,"ambu_u_p"=>$tarif,"ambu_quantity"=>$qtty,"ambu_item"=>$hosp,"time"=>$time,"service"=>$service,"status"=>$status,"period"=>$period,"date"=>$date,"insured"=>$insured,"user"=>$uid]];

               // $consult->updateambu($id,'items',$data,1,1,$period,$vn);  

					// if ($insu == 'MUSA') {

               //    $consult->updateVerif($id,'items','ambulance',$data_veri,$hosp);  
                  
               // }
            }
            // if (isset($_POST['ref'])) {
            //    $ref = $_POST['ref'];

            //    $consult->updateref($id,'items',$ref,1,1,$period,$vn); 

            // }
         // }
         //=========================================
         // Mustapha code bigarukiraha
         //=========================================
         
   ?>
</body>

</html>