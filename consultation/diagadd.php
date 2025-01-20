<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Untitled Document</title>
    <style>
      .button {
        border:hidden;
        display: inline-block;
        border-radius: 4px;
        background-color:#069;
        color: #FFFFFF;
        text-align: center;
        font-size: 16px;
        width: auto;
        transition: all 0.5s;
        cursor: pointer;
        margin: 2px;
      }
      .button span {
        cursor: pointer;
        display: inline-block;
        position: relative;
        transition: 0.5s;
      }
      .button span:after {
        content: '»';
        position: absolute;
        opacity: 0;
        top: 0;
        right: -20px;
        transition: 0.5s;
      }
      .button:hover span {
        padding-right: 25px;
      }
      .button:hover span:after {
        opacity: 1;
        right: 0;
      }
      input, select{border: 1px solid #069;  height:22px; padding-left:30px;  font-size:16px;}
      tr:hover{ border:1px solid #F00;}
      
    </style>
</head>
<body>
<?php 
  session_start();
  error_reporting(E_ERROR | E_PARSE);
  
  if(!$_SESSION['valid_user']){
    header("Location: ../login.php");
    exit;
  } 
  ?>


<?php
  include('../link.php');
  //==============Mustapha====================
  // require('consult.class.php');

	// $opds = json_decode(file_get_contents('../../database/opd.json'));
	// $pcmis = json_decode(file_get_contents('../../database/pcmi.json'));
	// $reds = json_decode(file_get_contents('../../database/pcmi-red.json'));
	// $yellows = json_decode(file_get_contents('../../database/pcmi-yellow.json'));
	// $others = json_decode(file_get_contents('../../database/others.json'));
	// foreach($opds as $opd):endforeach;
	// foreach($pcmis as $pcmi):endforeach;
	// foreach($reds as $red):endforeach;
	// foreach($yellows as $yellow):endforeach;
	// foreach($others as $other):endforeach;
	// $opd_id=$opd->client_id;
	// $pcm_id=$pcmi->client_id;
	// $red_id=$red->client_id;
	// $yellow_id=$yellow->client_id;
	// $other_id=$other->client_id;
  
  // $data = array(); 
  //===============Mustapha====================
  ###########################################################PREVENTION-OF-DUPLICATION#####################################################
  if(isset($_POST['product']))
  {	
    $prod=$_POST['product']; 
    $id=$_POST['id'];
    $date=$_POST['date'];
    $insu=$_POST['insu'];
    $user=$_SESSION['name'];
    $typx=$_POST['type'];
    // $r=abs($prod);    
    if($prod[0] === '0' || $prod[0] === '1' || $prod[0] === '2' || $prod[0] === '3' || $prod[0] === '4' || $prod[0] === '5' || $prod[0] === '6' || $prod[0] === '7' || $prod[0] === '8' || $prod[0] === '9'){    
      $retvalprices = mysqli_query($link,"SELECT client_id,diag_id, date, user FROM diag_client WHERE client_id='$id' AND diag_id='$prod' AND date='$date' AND user='$user'");
      if(! $retvalprices ) {  die('Could not get data: ' . mysqli_error($link));   }              
      if(mysqli_num_rows($retvalprices)>0)
      {			
        echo'<font size=+1 color="#FF0000"><strong>Item already Added !!!</strong></font>';			
        $rowpd = mysqli_fetch_array($retvalprices, MYSQLI_ASSOC);
        $typ='diag';  
        include('diag1.php');          
      }
      else
      {
        ###########################################################-END-PREVENTION-OF-DUPLICATION-##############################################
        $user=$_SESSION['name'];
        $t=mysqli_query ($link,"INSERT INTO diag_client (client_id,diag_id, date, ref, user) VALUES ($id,'$prod', '$date','','$user')");			
        if(!$t){die('Error :82 '.mysqli_error($link));}
        $upids = mysqli_query($link, "SELECT upid FROM upids WHERE client_id='$id'");
        $upid =  mysqli_fetch_array($upids, MYSQLI_ASSOC);

        if ($upid == 0) {
          // echo '<script>alert("This Patient has no UPID")</script>';
        } else {
          $encountermain = 'encounterdiag';
          $type_encounter = "diagnostic";
          $item_id = $prod;
          include "../encounters/create_encounters.php";
        }
        include('diag1.php');				
      }
    }else{
      $retvalprices = mysqli_query($link,"SELECT id FROM diags ORDER BY id DESC LIMIT 1");
      if(! $retvalprices ){   die('Could not get data: ' . mysqli_error($link));  }              
      while($did=mysqli_fetch_array($retvalprices, MYSQLI_ASSOC))
      {		
        $idx=$did['id'];
        $idx++;	
          $retprices = mysqli_query($link,"SELECT id FROM diags WHERE french LIKE '$prod' ORDER BY id DESC LIMIT 1");
          if(! $retprices ){   die('Could not get data: ' . mysqli_error($link));  }              
          if(mysqli_num_rows($retprices)>0)
          {	
            // echo'<font size=+1 color="#FF0000"><strong>Item already Added !!!</strong></font>';			
          }else{
            $cv=mysqli_query ($link,"INSERT INTO diagnostic (id,type,diagnostic, icd) VALUES ($idx,'$typx','$prod','0')");	
            if(! $cv ){   die('Could not Insert data: ' . mysqli_error($link));  }   
          }            
      }

          $retprices = mysqli_query($link,"SELECT id FROM diags WHERE french LIKE '$prod' ORDER BY id DESC LIMIT 1");
          if(! $retprices ){   die('Could not get data: ' . mysqli_error($link));  }              
          while($dids=mysqli_fetch_array($retprices, MYSQLI_ASSOC))
          {		
              $prodz=$dids['id'];
              $retvalprices = mysqli_query($link,"SELECT client_id,diag_id, date, user FROM diag_client WHERE client_id='$id' AND diag_id='$prodz' AND date='$date' AND user='$user'");
              if(! $retvalprices ) {  die('Could not get data: ' . mysqli_error($link));   }              
              if(mysqli_num_rows($retvalprices)>0){			
                echo'<font size=+1 color="#FF0000"><strong>Item already Added !!!</strong></font>';	
              }else{
                $alprices = mysqli_query($link,"SELECT id FROM diags WHERE french='$prod' ORDER BY id DESC LIMIT 1");
                if(! $alprices ){   die('Could not get data: ' . mysqli_error($link));  }              
                while($did=mysqli_fetch_array($alprices, MYSQLI_ASSOC))
                {		
                  $idz=$did['id'];		
                  $t=mysqli_query ($link,"INSERT INTO diag_client (client_id,diag_id, date, ref, user) VALUES ($id,'$idz', '$date','','$user')");			
                  if(!$t){die('Error :71 '.mysqli_error($link));}
                  $upids = mysqli_query($link, "SELECT upid FROM upids WHERE client_id='$id'");
                  $upid =  mysqli_fetch_array($upids, MYSQLI_ASSOC);
          
                  if ($upid == 0) {
                    // echo '<script>alert("This Patient has no UPID")</script>';
                  } else {
                    $type_encounter = "diagnostic";
                    $item_id = $idz;
                    include "../encounters/create_encounters.php";
                  }
                }
              }            
          }
      
      include('diag1.php');      		   
    }
    //=================================================
		// Mustapha code ibifasha JSON :
		//=================================================
		// if(file_exists($cashFile))
		// {
      $products = "SELECT * FROM diags,diag_client 
      WHERE diag_client.client_id=$id 
      AND diag_client.diag_id=diags.id 
      AND diag_client.date='$date'";

      $retval = mysqli_query($link, $products);
      if (!$retval) { die('Could not get data: ' . mysqli_error($link)); }
      while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $diag_name=$row['diagnostic'];
      }

    //   if ($id == $opd_id)
		// 	$consult = new Consult('../../database/opd.json');
		// elseif ($id == $pcm_id)
		// 	$consult = new Consult('../../database/pcmi.json');
		// elseif ($id == $red_id)
		// 	$consult = new Consult('../../database/pcmi-red.json');
		// elseif ($id == $yellow_id)
		// 	$consult = new Consult('../../database/pcmi-yellow.json');
		// elseif ($id == $other_id)
		// 	$consult = new Consult('../../database/others.json');

			// $time = date('Y-m-d H:i:s');
			// $data=[["client_id"=>$id,"diag_id"=>$prod,"diagnostic"=>$diag_name, "date"=>$date, "ref"=>'', "user"=>$user]];
      // $consult->updatediag($id,'items',$data,1,1,$period,$vn);
		// }
		//=========================================
		// Mustapha code bigarukiraha
		//=========================================
  }
  ?>
</body>

</html>
