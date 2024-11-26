<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link rel="shortcut icon" href="../img//favicon.ico" type="image/x-icon"/>
    <title>.::MUSA FORM::.</title>
    <link href="../dist/css/style.min.css" rel="stylesheet">
    <style>
      @page{
        size:25cm 31.7cm;
        margin: 25mm 35mm 25mm 35mm;
      }
      body{
        font-family: verdana, sans-serif;
        font-size: 10px;
      } 
      p
      { font-size:1.5em;  }       
    </style>
  </head>
  <body style="background-image:url(../img/31.jpg);" >
    <?php
      //include('link.php');
      session_start();
      error_reporting(E_ERROR | E_PARSE);
      ini_set('memory_limit', '90000M');
      ini_set('max_execution_time', 0);      	
	    $id=$row1['client_id'];
	    $vn=$row1['voucher_no'];
	    $vrssb=$row1['voucher_rssb'];
      $section = "SELECT * FROM orders WHERE client_id='$id' AND date='$date' ORDER BY time ASC LIMIT 1";// get the location 
      $retval = mysqli_query($link,$section);
      if(! $retval )
      { die('Could not get data: ' . mysqli_error($link)); }    
      while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
      { $tim=$row['date']; }
      $qry="UPDATE orders SET printed=1 WHERE client_id='$id' AND date='$date'";							
      $qry_run=mysqli_query($link,$qry);
      if(!$qry_run){ die('Could not Update data :'.mysqli_error($link)); }					
      
    ?>
    <div class="container" style="background-color:#FFF;" >
      <!-- ===========================title============================================ -->
        <table border="0" class="ml-4 mb-1 " cellspacing="0" cellpadding="0" style="width:95%;">
          
          <col width="81" />
          <col width="100" />
          <col width="92" />
          <col width="107" />
          <col width="85" />
          <col width="102" />
          <col width="132" />
          <col width="95" />
          <tr >
            <th colspan="8" width="381">RWANDA SOCIAL SECURITY BOARD (RSSB) </th> <br>
          </tr>
          <tr>
            <th colspan="8" width="449">Community Based Health Insurance (CBHI)</th>
          </tr>
          <tr>
            <th colspan="2">Tel: 4044</th>
            <th colspan="6"></th>
          </tr>
          <tr>
            <th></th>
            <th></th>
            <th></th>
            <th>
              <?php 
                if (!empty($id)){ echo '&nbsp;RSSB Nº<u><b style="color:salmon;font-size:15px;">&nbsp;'.$vrssb.'</b></u>';}
              ?>
            </th>
            <th colspan="6" width="449">HEALTH CARE INVOICE/FACTURE POUR SOINS DE SANTE Nº <?php if (!empty($id)){ echo '<u><b>&nbsp;'.$vn.'</b></u>&nbsp;<i><font color="blue">&nbsp;&nbsp;CODE:'.$id.'</font></i><br>'; } ?>
            </th>
          </tr>
        </table>
      <!-- ==========================end title========================================= -->
      <!-- ====================HEALTH FACILITY INFORMATION============================= -->
        <table border="0" class="mt-1 ml-4" style="border:0px solid #000; width:95%">
          <thead>
            <tr class="table-secondary">
              <th scope="col" colspan="12">I. HEALTH FACILITY INFORMATION/INFORMATION SUR LA FORMATION SANITAIRE</th>
            </tr>
          </thead>
          <tbody>
            <!--<tr>
              <th scope="row" colspan="12"> <br> </th>
            </tr>-->
            <tr>
              <th scope="row" colspan="5">Health facility name/Nom de la formation sanitaire: </th>
              <th style="width:16%;" colspan="5">
                <?php 
                  $section = "SELECT * FROM address  LIMIT 1";// get the location 
                  $retval = mysqli_query($link,$section);
                  if(! $retval )
                  {    die('Could not get data: ' . mysqli_error($link));  }    
                  while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                  {
                    $district=$row['district'];
                    $section1=$row['hc'];
                    echo strtoupper($row['hc']);
                  }
                ?>
                HC
              </th>
              <th style="width:6%;"></th>
              <th style="width:30%;"></th>
            </tr>
            <tr>
              <th scope="row" colspan="4">District name/Nom du District: &nbsp; <?php echo strtoupper($district); ?></th>
              <th style="width:6%;" colspan=""> </th>
              <th style="width:6%;"></th>
              <th style="width:6%;"></th>
              <th style="width:6%;"></th>
              <th style="width:6%;"></th>
              <!--<th style="width:6%;"></th>-->
              <th colspan="2">ID Number:</th>
              <th style="width:6%;">
                <?php
                  $section = "SELECT * FROM clients WHERE client_id='$id'";// get the location 
                    $retval = mysqli_query($link,$section);
                    if(! $retval )
                    {  die('Could not get data: ' . mysqli_error($link)); }    
                    while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                    {                  
                      $client_id=$row['client_id'];
                      $insurance=$row['insurance'];
                      $insurance_code=$row['insurance_code'];
                      $cate=$row['categorie'];
                      $famille=$row['famille'];
                      $chef=$row['chef'];
                      $beneficiary=$row['beneficiary'];
                      $serie=$row['serie'];
                      $adherent=$row['adherent'];
                      $department_aff=$row['department_aff'];
                      $age=$row['age'];
                      $sex=$row['sex'];				  
                      $prisoner=$row['prisoner'];				  
                      $police=$row['police'];
                      $date1=$row['date'];
                      $mois=$row['mois'];
                      $time=$row['time'];
                    }               
                ?>
              </th>
            </tr>
            <tr>
              <th scope="row" colspan="5">Type of health facility/Type de formation sanitaire:</th>
              <th class="align-right">	HC/CS</th>
              <th>
                <table border="1" class=" mt-1 ml-1">
                  <tr>
                    <th style="width:20px;"> &nbsp;<?php echo '<b>&#10004;</b>';?></th>  
                  </tr> 
                </table>
              </th>
              <th>HC/CS</th>
              <th>
                <table border="1" class=" mt-1 ml-1">
                  <tr>
                    <th style="width:20px;"> &nbsp;&nbsp; </th>  
                  </tr> 
                </table>
              </th>
              <th  colspan="3"></th>
            </tr>
          </tbody>
        </table>    
      <!-- =======================END HEALTH FACILITY INFORMATION====================== -->
      <!-- ============================PATIENT INFORMATION================================ -->
        <table class="ml-4 mr-2 mt-1" style="border-collapse:collapse; border:2px solid #000; width:95%" cellpadding="0" cellspacing="0" border="1">
          <tr style="border:2px solid #000;">
            <th style="padding-left:1px;"  colspan="5">
              <div style="background-color:#CCC;"><strong>II. PATIENT INFORMATION/INFORMATION SUR LE PATIENT</strong></div>
              <table border="0" class="border border-white" style="width:100%;" cellspacing="0" cellpadding="0">
                <col width="81" />
                <col width="100" />
                <col width="92" />
                <col width="107" />
                <col width="85" />
                <col width="68" />
                <col width="102" />
                <col width="95" />
                <tr >
                  <th colspan="3" style="width:57%;">Name Head of the Household/Nom du chef de ménage:<u><b><?php echo strtoupper($chef);  ?></b></u></th>
                  <th >ID Number: </th>
                  <th colspan="3" width="449">
                    <table border="1" class=" mt-1 ml-1">
                      <tr class="border border-left-0 border-right-0 border-bottom-0">
                        <th style="width:280px;"> <?php echo $insurance_code;?> </th> 
                      </tr> 
                    </table>
                  </th>
                </tr>
                <tr>
                  <th></th>
                  <th></th>
                  <th></th>
                  <th></th>
                  <th></th>
                  <th></th>
                  <th></th>
                  <th></th>
                </tr>
                <tr>
                  <th colspan="3"></th>
                  <th colspan="2" >Application Number (if no ID):</th>
                  <th colspan="2">
                    <table border="1" class=" mt-1 ml-1">
                      <tr class="border border-left-0 border-right-0 border-bottom-0">
                        <th style="width:180px;"> &nbsp;&nbsp; </th>  
                      </tr> 
                    </table>
                  </th>
                </tr>
                <tr>
                  <th colspan="3">Beneficiary name/Nom du bénéficiaire:<b><u><?php echo '&nbsp;'.strtoupper($beneficiary);?></u></b></th>
                  <th  colspan="" style="width:14%;">ID Number : <br> (If exists)</th>
                  <th colspan="2">
                    <table border="1" class=" mt-1 ml-1">
                      <tr class="border border-left-0 border-right-0 border-bottom-0">
                        <th style="width:280px;"> <?php echo $famille;?> </th> 
                      </tr> 
                    </table>
                  </th>
                </tr>
                <tr>
                  <th></th>
                  <th></th>
                  <th></th>
                  <th></th>
                  <th></th>
                  <th></th>
                  <th></th>
                  <th></th>
                </tr>
              </table>
              <table border="0" class="border border-white mb-3" style="width:100%;">
                <tr>
                  <th colspan="1" style="width:33%;">Catchment area/Zone de rayonnement:&nbsp;&nbsp;&nbsp;&nbsp; Z</th>
                  <th colspan="">
                    <table border="1" class=" mt-1 ml-1">
                      <tr>
                        <th style="width:20px;"> <?php if ($department_aff=='Z') {echo '&nbsp;<b>&#10004;</b>';}else{echo '&nbsp;&nbsp;';}?> </th> 
                      </tr> 
                    </table>
                  </th>
                  <th colspan="">HZ</th>
                  <th colspan="" >
                    <table border="1" class=" mt-1 ml-1">
                      <tr>
                        <th style="width:20px;"> <?php if ($department_aff=='HZ') {echo '&nbsp;<b>&#10004;</b>';}else{echo '&nbsp;&nbsp;';}?> </th> 
                      </tr> 
                    </table>
                  </th>
                  <th colspan="">HD</th>
                  <th colspan="">
                    <table border="1" class=" mt-1 ml-1">
                      <tr>
                        <th style="width:20px;"><?php if ($department_aff=='HD') {echo '&nbsp;<b>&#10004;</b>';}else{echo '&nbsp;&nbsp;';}?> </th> 
                      </tr> 
                    </table>
                  </th>
                  <th colspan="7" style="width:40%;">
                    &nbsp;&nbsp;&nbsp;Telephone number/Numéro de téléphone:<?php if ($police!=='') {echo '&nbsp;<u><b>'.$police.'</b></u>';}else{echo '________________';}?>
                  </th>
                </tr>
                <tr>
                  <th colspan="">Sex/Sexe:</th>
                  <th colspan=""> Female</th>
                  <th colspan="">
                    <table border="1" class=" mt-1 ml-1">
                      <tr>
                        <th style="width:20px;"><?php if ($sex=='F') {echo '&nbsp;<b>&#10004;</b>';}else{echo '&nbsp;&nbsp;';}?> </th> 
                      </tr> 
                    </table>
                  </th>
                  <th colspan="">Male</th>
                  <th colspan="">
                    <table border="1" class=" mt-1 ml-1">
                      <tr>
                        <th style="width:20px;"> <?php if ($sex=='M') {echo '&nbsp;<b>&#10004;</b>';}else{echo '&nbsp;&nbsp;';}?> </th> 
                      </tr> 
                    </table>
                  </th>
                  <th></th>
                  <th colspan="6" style="width:34%;">
                  &nbsp;&nbsp;&nbsp;Ubudehe category/Catégorie Ubudehe (1, 2, 3 or 4):
                  </th>
                  <th colspan="">
                    <table border="1" class=" mt-1 ml-1">
                      <tr>
                        <th style="width:30px;"><center> <?php echo $cate;?> </center></th> 
                      </tr> 
                    </table>
                  </th>
                </tr>
                <tr>
                  <th colspan="6" style="width:47%;">Age:&nbsp;&nbsp;<b><?php echo $age;?></b></th>
                  <th colspan="">
                  &nbsp;&nbsp;&nbsp;&nbsp;Prisonner/Prisonnier:
                  </th>
                  <th colspan="">
                    Yes
                  </th>
                  <th colspan="">
                    <table border="1" class=" mt-1 ml-1">
                      <tr>
                        <th style="width:20px;"> <?php if ($prisoner=='Oui') {echo '&nbsp;<b>&#10004;</b>';}else{echo '&nbsp;&nbsp;';}?> </th> 
                      </tr> 
                    </table>
                  </th>
                  <th colspan="">
                    NO
                  </th>
                  <th colspan="">
                    <table border="1" class=" mt-1 ml-1">
                      <tr>
                        <th style="width:20px;"> <?php if ($prisoner=='Non') {echo '&nbsp;<b>&#10004;</b>';}else{echo '&nbsp;&nbsp;';}?> </th> 
                      </tr> 
                    </table>
                  </th>
                  <th colspan="" style="width:35px;">
                    
                  </th>
                  <th colspan="" style="width:20px;">
                    
                  </th>
                </tr>
              </table>
              <!--<br />-->
            </th>
          </tr>
        </table>
      <!-- ===========================END PATIENT INFORMATION ===========================  -->
      <!-- =========================== DETAILS OF MEDICAL ============================= -->
        <table class="ml-4 mr-2 mt-1" style="border-collapse:collapse; border:2px solid #000; width:95%" cellpadding="0" cellspacing="0" border="1">
          <tr style="border:2px solid #000;">
            <th style="padding-left:1px;"  colspan="5">
              <div style="background-color:#CCC;"><strong>III. DETAILS OF MEDICAL CARE RECEIVED/DETAILS DES SOINS RECUS</strong></div>
              <table border="0" class="mt-1 border border-white">
                <tr>
                  <th colspan="4">Type of medical visit/Type de visite médicale:</th>
                  <th colspan="15">
                  </th>
                </tr>              
                <tr>
                  <?php 
                    if (!empty($id))
                    {
                      $products = "SELECT * FROM orders WHERE client_id=$id AND type='hospitalisation' AND date='$date'";
                      $retval = mysqli_query($link,$products);
                      if(! $retval )
                      {  die('Could not get data: ' . mysqli_error($link));  }    
                      if($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)>0)
                      {              
                        echo '<th colspan="">Outpatient/Ambulatoire</th>
                        <th colspan="">
                        <table border="1" class=" mt-1 ml-1">
                        <tr>
                        <th style="width:20px;"> &nbsp;&nbsp; </th> 
                        </tr> 
                        </table>
                        </th>
                        <th colspan="">Inpatient/Hospitalisation</th>
                        <th colspan="">
                        <table border="1" class=" mt-1 ml-1">
                        <tr>
                        <th style="width:20px;">&nbsp;<b>&#10004;</b></th>  
                        </tr> 
                        </table>
                        </th>
                        <th colspan="15"></th>';
                      }
                      else
                      {
                        echo '<th colspan="">Outpatient/Ambulatoire</th>
                        <th colspan="">
                        <table border="1" class=" mt-1 ml-1">
                        <tr>
                        <th style="width:20px;">&nbsp;<b>&#10004;</b> </th> 
                        </tr> 
                        </table>
                        </th>
                        <th colspan="">Inpatient/Hospitalisation</th>
                        <th colspan="">
                        <table border="1" class=" mt-1 ml-1">
                        <tr>
                        <th style="width:20px;"> &nbsp;&nbsp; </th>  
                        </tr> 
                        </table>
                        </th>
                        <th colspan="15"></th>';
                      }
                    }
                  ?>
                </tr>
                <tr>
                  <th colspan="">Disease episode/Episode de la maladie:</th>
                  <th colspan=6>
                  </th>
                </tr>
                <tr>
                  <th colspan="">New case/Nouveaux cas</th>
                  <th colspan="">
                    <table border="1" class=" mt-1 ml-1">
                      <tr>                 
                      <?php 
                        if (!empty($id))
                        {
                          $products = "SELECT * FROM orders WHERE client_id=$id AND type='consultation' AND date='$date' LIMIT 1";
                          $retval = mysqli_query($link,$products);
                          if(! $retval )
                          {  die('Could not get data: ' . mysqli_error($link));  }  
                          if(mysqli_num_rows($retval)>0){   
                            while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                            {     $cas=$row['cases'];
                              if($cas==0){echo'<th style="width:20px;">&nbsp;<b>&#10004;</b></th>';}else{echo'<th style="width:20px;">&nbsp;&nbsp;</th>';}
                            }}else{echo'<th style="width:20px;">&nbsp;&nbsp;</th>';}
                        }
                      ?>
                      </tr> 
                    </table>
                  </th>
                  <th colspan="">Old case/Ancien cas</th>
                  <th colspan="">
                    <table border="1" class=" mt-1 ml-1">
                      <tr>
                        <?php 
                          if (!empty($id))
                          {
                            $products = "SELECT * FROM orders WHERE client_id=$id AND type='consultation' AND date='$date' LIMIT 1";
                            $retval = mysqli_query($link,$products);
                            if(! $retval )
                            {  die('Could not get data: ' . mysqli_error($link));  } 
                            if(mysqli_num_rows($retval)>0){   
                              while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                              {     $cas=$row['cases'];
                                if($cas==1){echo'<th style="width:20px;">&nbsp;<b>&#10004;</b></th>';}else{echo'<th style="width:20px;">&nbsp;&nbsp;</th>';}
                              }}else{echo'<th style="width:20px;">&nbsp;&nbsp;</th>';}
                          }
                        ?>
                      </tr> 
                    </table>
                  </th>
                  <th colspan="5">
                  </th>
                </tr>
                <tr>
                  <th colspan="">Purpose of the visit/Motif de la visite:</th>
                  <th colspan="6">
                  </th>
                </tr>
                <tr>
                  <th colspan=""> Natural disease/Maladie naturelle</th>
                  <th colspan="">
                    <table border="1" class=" mt-1 ml-1">
                      <tr>
                        <th style="width:20px;"> &nbsp;&nbsp; </th>  
                      </tr> 
                    </table>
                  </th>
                  <th colspan="">Occupational disease/Maladie professionelle</th>
                  <th colspan="">
                    <table border="1" class=" mt-1 ml-1">
                      <tr>
                        <th style="width:20px;"> &nbsp;&nbsp; </th>  
                      </tr> 
                    </table>
                  </th>
                  <th colspan="5">
                  </th>
                </tr>
                <tr>
                  <th colspan="">Road traffic accident/Accident de la circulation</th>
                  <th colspan="">
                    <table border="1" class=" mt-1 ml-1">
                      <tr>
                        <th style="width:20px;"> &nbsp;&nbsp; </th>  
                      </tr> 
                    </table>
                  </th>
                  <th colspan="">Work accident/Accident de travail</th>
                  <th colspan="">
                    <table border="1" class=" mt-1 ml-1">
                      <tr>
                        <th style="width:20px;"> &nbsp;&nbsp; </th>  
                      </tr> 
                    </table>
                  </th>
                  <th colspan="">Other/Autre</th>
                  <th colspan="">
                    <table border="1" class=" mt-1 ml-1">
                      <tr>
                        <th style="width:20px;"> &nbsp;&nbsp; </th>  
                      </tr> 
                    </table>
                  </th>
                  <th colspan="5">
                  </th>
                </tr>
              </table>
            <!-- <br />-->
            </th>
          </tr>
        </table>
        <?php
          $query="SELECT COUNT(*) AS cnt FROM orders WHERE client_id=$id AND insured=1 AND date='$date'";
          $retval = mysqli_query($link,$query);
          if(! $retval )
          { die('Could not get data: ' . mysqli_error($link)); }                         
          while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
          { $cnt=$row['cnt'];
            if($cnt>=20 && $cnt<=23){
              echo '<center><div style="background-color:#FFF;position:inherit;width:95%;height:535px;border:1px solid #000;margin-left:-5px;font-size:8.5px;">';
            }
            elseif($cnt>=24 && $cnt<=28){
              echo '<center><div style="background-color:#FFF;position:inherit;width:95%;height:535px;border:1px solid #000;margin-left:-5px;font-size:7.5px;">';
            }
            elseif($cnt>=29){
              echo '<center><div style="background-color:#FFF;position:inherit;width:95%;height:535px;border:1px solid #000;margin-left:-5px;font-size:7px;">';
            }else{
              echo '<center><div style="background-color:#FFF;position:inherit;width:95%;height:535px;border:1px solid #000;margin-left:-5px;">';		
            } 
          }             
        ?>
        <div style="background-color:#CCC;text-align:left;"><strong>DIAGNOSIS/DIAGNOSTIC</strong></div>
        <?php
            if (!empty($id))
              {
              $products = "SELECT * FROM diag_client,diags WHERE diag_client.diag_id=diags.id AND diag_client.client_id=$id AND diag_client.date='$date'";
              $retval = mysqli_query($link,$products);
              if(! $retval )
              { die('Could not get data: ' . mysqli_error($link)); }                         
              while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
              { $nurses=$row['user'];
              echo '<i><b>&nbsp;&nbsp;&nbsp;- <font color="blue">'.$row['english'].'</font></b></i><br>';  }
              }			  
              ?>
        <table border="1">
          <tr style="border:2px solid #000;">
            <th colspan="2" style="width:75%">Description</th>
            <th>Quantity/Days Quantité/Jour</th>
            <th style="width:10%">Unit cost/ Coût unitaire</th>
            <th style="width:10%">Total cost/ Coût total</th>
          </tr>
          <tr>
            <th style="width:8%">Consultation</th>
            <th>
              <?php 
                $cons=0;
                $tot=0;
                if (!empty($id))
                {
                  $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='consultation' AND orders.date='$date'";
                  $retval = mysqli_query($link,$products);
                  if(! $retval )
                  {  die('Could not get data: ' . mysqli_error($link));   }                         
                  while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                  {
                    $nurse_id=$row['user'];
                    $cons+=$row['unityp'];
                    echo '<b>&nbsp;'.$row['act'].'</b><br>';
                  }
                }
                //echo'<hr>';             
              ?>
            </th>
            <th>
              <center><b>
                <?php 
                  if (!empty($id))
                  {
                    $products = "SELECT * FROM orders WHERE client_id=$id AND type='consultation' AND date='$date'";
                    $retval = mysqli_query($link,$products);
                    if(! $retval )
                    { die('Could not get data: ' . mysqli_error($link)); }                         
                    while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                    {  echo '&nbsp;'.$row['quantity'].'<br>';  }
                  }
                ?>
              <b></center>
            </th>
            <th>
              <center><b>
                <?php 
                  if (!empty($id))
                  {
                    $products = "SELECT * FROM orders WHERE client_id=$id AND type='consultation' AND date='$date'";
                    $retval = mysqli_query($link,$products);
                    if(! $retval )
                    {  die('Could not get data: ' . mysqli_error($link));  }                         
                    while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                    {  echo '&nbsp;'.$row['unityp'].'Frw<br>';  }
                  }
                ?>
              <b></center>
            </th>
            <th><center><b><!--<br/>-->
              <?php 
                if (!empty($id))
                {
                  $products = "SELECT * FROM orders WHERE client_id=$id AND type='consultation' AND date='$date'";
                  $retval = mysqli_query($link,$products);
                  if(! $retval )
                  {
                    die('Could not get data: ' . mysqli_error($link));
                  }                         
                  while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                  {              
                    echo '<b>&nbsp;'.$row['unityp']*$row['quantity'].'Frw</b><br>';
                  }
                }		  
                echo '<div style=" border-top:1px solid #000;">'.$cons.'Frw'
              ?>
              <b></center></div>
            </th>
          </tr>
          <tr style="border:1px solid #000;">
            <th>Laboratory tests/Examens de laboratoire</th>
            <th>
              <?php 
                $lab=0;
                $lab_not=0;//lab not covered by the insurance 
                $i=0;
                $total=0;
                if (!empty($id))
                { 
                  $products ="SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='laboratoire' AND orders.date='$date'";
                  $retval = mysqli_query($link,$products);
                  if(! $retval )
                  {  die('Could not get data: ' . mysqli_error($link)); }    
                  while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                  {
                    $i++;
                    $unitpl=$row['unityp'];
                    $itm=$row['item'];
                    $qttyl=$row['quantity'];
                    if ($row['insured']=='1')
                    {
                      $retval1s = mysqli_query($link,"SELECT count(pos_neg_result) AS cn FROM lab_results WHERE exam_id='$itm' AND client_id='$id' AND date='$date'");
                      if(! $retval1s ){  die('Could not get data: ' . mysqli_error($link)); }    
                      while($rowz = mysqli_fetch_array($retval1s, MYSQLI_ASSOC))
                      {
                        $azjm=$rowz['cn'];			               	
                        if($azjm<1){
                          $lab+=0;                
                        }else{ 
                          $lab+=$row['unityp'];                			 				  
                        }
                      }
                    }//calculation for insured services 
                    else
                    {$lab_not+=$row['unityp'];}//calculation for not insured services 
                    echo '<b>&nbsp;'.$i.'-'.$row['act'].'</b>';	
                    $pducts = "SELECT * FROM lab_results WHERE lab_results.exam_id=$itm AND lab_results.client_id=$id AND date='$date'";
                    $rval = mysqli_query($link,$pducts);
                    if(! $rval )
                    {  die('Could not get data: ' . mysqli_error($link)); }    
                    if(mysqli_num_rows($rval)>0)
                    {
                      while($rowbv = mysqli_fetch_array($rval, MYSQLI_ASSOC))
                      {
                        $azm=$rowbv['pos_neg_result'];			 
                        $azc=$rowbv['comment'];	
                        if($azm=='1'){
                          echo'<b>(<font color="red">Positive</font>)</b>';
                          '</b><br>';				 				  
                        }elseif($azm=='3'){
                          echo'<b>(<font color="green">Negative</font>)</b>';
                          '</b><br>';	
                        }elseif($azm=='4'){
                          echo'<b>(<font color="red">Not Done</font>)</b>';
                          '</b><br>';	
                        }elseif($azm=='2'){
                          echo'<b>(<font color="blue">'.$azc.'</font>)</b>';
                          '</b><br>';	
                        }else{
                          echo'<b>(<font color="violet">'.$azm.'</font>)</b>';
                          '</b><br>';	
                        } 
                        echo '<br>';
                      }
                    }else{echo '<br>';}
                  }
                  $total+=$lab;
                }
              ?>
            </th>
            <th>
              <center><b>
                <?php 
                  if (!empty($id))
                  {
                    $products = "SELECT * FROM orders WHERE client_id=$id AND type='laboratoire' AND date='$date'";
                    $retval = mysqli_query($link,$products);
                    if(! $retval ){ die('Could not get data: ' . mysqli_error($link)); }    
                    while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                    {
                      $i++;
                      $actd=$row['item'];
                      $unitpl=$row['unityp'];
                      $qttyl=$row['quantity'];
                      if ($row['insured']=='1')
                      {                
                        $retval1s = mysqli_query($link,"SELECT count(pos_neg_result) AS cn FROM lab_results WHERE exam_id='$actd' AND client_id='$id' AND date='$date'");
                        if(! $retval1s ){  die('Could not get data: ' . mysqli_error($link)); }    
                        while($rowz = mysqli_fetch_array($retval1s, MYSQLI_ASSOC))
                        {
                          $azjm=$rowz['cn'];			               	
                          if($azjm<1){
                            $lab+=0;                
                          }else{ 
                            $lab+=$row['unityp'];                			 				  
                          }
                        }
                      }//calculation for insured services
                      else
                      $lab_not+=$row['unityp'];//calculation for not insured services 
                      echo '&nbsp;'.$row['quantity'].'<br>';				 				  
                    }			 
                  }
                ?>
              </b></center>
            </th>
            <th>
              <center><b>
                <?php 
                  if (!empty($id))
                  {
                  $products = "SELECT * FROM orders WHERE client_id=$id AND type='laboratoire' AND date='$date'";
                  $retval = mysqli_query($link,$products);
                  if(! $retval )
                  { die('Could not get data: ' . mysqli_error($link)); }    
                  while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                  {
                  $i++;
                  $acd=$row['item'];
                  $unitpl=$row['unityp'];
                  $qttyl=$row['quantity'];
                  if ($row['insured']=='1')
                  {                
                    $retval1s = mysqli_query($link,"SELECT count(pos_neg_result) AS cn FROM lab_results WHERE exam_id='$acd' AND client_id='$id' AND date='$date'");
                      if(! $retval1s ){  die('Could not get data: ' . mysqli_error($link)); }    
                      while($rowz = mysqli_fetch_array($retval1s, MYSQLI_ASSOC))
                      {
                        $azjm=$rowz['cn'];			               	
                          if($azjm<1){
                            $lab+=0;                
                          }else{ 
                            $lab+=$row['unityp'];                			 				  
                          }
                      }
                  }//calculation for insured services
                  else
                  {$lab_not+=$row['unityp'];}//calculation for not insured services 
                  $retval1s = mysqli_query($link,"SELECT count(pos_neg_result) AS cn FROM lab_results WHERE exam_id='$acd' AND client_id='$id' AND date='$date'");
                    if(! $retval1s ){  die('Could not get data: ' . mysqli_error($link)); }    
                    while($rowz = mysqli_fetch_array($retval1s, MYSQLI_ASSOC))
                    {
                      $azjm=$rowz['cn'];			               	
                        if($azjm<1){
                          echo '&nbsp;0Frw<br>';
                        }else{
                          echo '&nbsp;'.$row['unityp'].'Frw<br>';
                        }
                    }
                  }			 
                  }
                ?>
              </b></center>
            </th>
            <th><center><!--<br>-->
              <?php 		  
                if (!empty($id))
                {
                $products = "SELECT * FROM orders WHERE client_id=$id AND type='laboratoire' AND date='$date'";
                $retval = mysqli_query($link,$products);
                if(! $retval ){ die('Could not get data: ' . mysqli_error($link)); }    
                while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                {             
                  $ite=$row['item'];
                  $retval1s = mysqli_query($link,"SELECT count(pos_neg_result) AS cn FROM lab_results WHERE exam_id='$ite' AND client_id='$id' AND date='$date'");
                    if(! $retval1s ){  die('Could not get data: ' . mysqli_error($link)); }    
                    while($rowz = mysqli_fetch_array($retval1s, MYSQLI_ASSOC))
                    {
                      $azjm=$rowz['cn'];			               	
                        if($azjm<1){
                          echo '&nbsp;0Frw<br>';
                        }else{ 
                          echo '<b>&nbsp;'.$row['quantity']*$row['unityp'].'Frw</b><br>';				 				  
                        }
                    }
                }			  
                }
                echo'<div style=" border-top:1px solid #000;"><strong>'.$total.'Frw</strong>'; 
              ?></center></div>
            </th>
          </tr>
          <tr>
            <th>Hospitalization/Hospitalisation <br> From/Du
              <?php              
                if (!empty($id))
                {
                $products = "SELECT * FROM hospital WHERE client_id=$id AND date='$date'";
                $retval = mysqli_query($link,$products);
                if(! $retval )
                { die('Could not get data: ' . mysqli_error($link));}    
                if(mysqli_num_rows($retval)>0)
                {	
                while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                { echo ':<b><u>&nbsp;'.$row['entry_date'].'</u></b>'; }             		  
                }else{ echo ': ...................'; }			  
                }
              ?> 
              <br> To/Au
              <?php              
                if (!empty($id))
                {
                $products = "SELECT * FROM hospital WHERE client_id=$id AND date='$date'";
                $retval = mysqli_query($link,$products);
                if(! $retval )
                { die('Could not get data: ' . mysqli_error($link));}  
                if(mysqli_num_rows($retval)>0)
                {			    
                while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                { echo ':<b><u>&nbsp;'.$row['exit_date'].'</u></b>'; }             		  
                }else{ echo ': ...................'; }
                }
              ?> 
            </th>
            <th>
              <?php 
                $i=0;
                $tot=0;
                $hosp=0;
                $hosp_not=0;
                $total3=0;
                if (!empty($id))
                {
                $products="SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='hospitalisation' AND orders.date='$date'";
                $retval = mysqli_query($link,$products);
                if(! $retval )
                { die('Could not get data: ' . mysqli_error($link)); }    
                while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                {
                $unitph=$row['unityp'];
                $qttyh=$row['quantity'];
                $tot=$row['quantity']*$row['unityp'];
                if ($row['insured']=='1')
                $hosp+=$tot;
                else
                $hosp_not+=$tot;
                $i++;
                echo '<b>&nbsp;'.$i.'-'.$row['act'].'</b><br>';
                }
                $total3+=$hosp;				  
                }
              ?> 
            </th>
            <th>
              <center><b>
              <?php 
                if (!empty($id))
                {
                $products = "SELECT * FROM orders WHERE client_id=$id AND type='hospitalisation' AND date='$date'";
                $retval = mysqli_query($link,$products);
                if(! $retval )
                { die('Could not get data: ' . mysqli_error($link));  }    
                while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                {
                $unitph=$row['unityp'];
                $qttyh=$row['quantity'];
                $tot=$row['quantity']*$row['unityp'];
                if ($row['insured']=='1')
                $hosp+=$tot;
                else
                $hosp_not+=$tot;
                $i++;
                echo '&nbsp;'.$row['quantity'].'<br>';
                }		  
                }
              ?>
              </b></center>
            </th>
            <th>
              <center><b>
                <?php 
                  if (!empty($id))
                  {
                  $products = "SELECT * FROM orders WHERE client_id=$id AND type='hospitalisation' AND date='$date'";
                  $retval = mysqli_query($link,$products);
                  if(! $retval )
                  {  die('Could not get data: ' . mysqli_error($link));  }    
                  while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                  {
                  $unitph=$row['unityp'];
                  $qttyh=$row['quantity'];
                  $tot=$row['quantity']*$row['unityp'];
                  if ($row['insured']=='1')
                  $hosp+=$tot;
                  else
                  $hosp_not+=$tot;
                  $i++;
                  echo '&nbsp;'.$row['unityp'].'Frw<br>';
                  }		  
                  }
                ?>
              </b></center>
            </th>
            <th><center><b><!--<br>--><?php 		  
              if (!empty($id))
              {
              $products = "SELECT * FROM orders WHERE client_id=$id AND type='hospitalisation' AND date='$date'";
              $retval = mysqli_query($link,$products);
              if(! $retval )
              {
              die('Could not get data: ' . mysqli_error($link));
              }    
              while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
              {             
              $tot=$row['quantity']*$row['unityp'];
              echo '<b>&nbsp;'.$tot.'Frw</b><br>';
              }
              }
              echo '<div style=" border-top:1px solid #000;">'.$total3.'Frw'; ?></b></center></div>
            </th>
          </tr>
          <tr>
            <th>Medical procedures & consumables/Actes & consommables médicaux</th>
            <th>
              <?php 
                $i=0;
                $totc=0;
                $conso=0;
                $conso_not=0;
                $total1=0;
                if (!empty($id))
                {
                $products = "SELECT * FROM orders WHERE client_id=$id AND (type='consommable' OR type='soins') AND date='$date'";
                $retval = mysqli_query($link,$products);
                if(! $retval )
                { die('Could not get data: ' . mysqli_error($link)); }    
                while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                {
                $ity=$row['item'];
                $tp=$row['type'];
                $unitpc=$row['unityp'];
                $qttyc=$row['quantity'];
                $totc=$row['quantity']*$row['unityp'];
                if ($row['insured']=='1')
                $conso+=$totc;
                else
                $conso_not+=$totc;             
                if ($row['insured']=='1')
                {
                if($tp=='soins')
                {
                  $pr="SELECT * FROM acts WHERE act_id='$ity'";
                $re = mysqli_query($link,$pr);
                if(! $re )
                {  die('Could not get data: ' . mysqli_error($link));  }    
                while($rxow = mysqli_fetch_array($re, MYSQLI_ASSOC))
                {
                $i++;
                echo '<b>&nbsp;'.$i.'-'.$rxow['act'].'</b><br>';
                }
                }
            
                if($tp=='consommable')
                {
                $pr="SELECT * FROM consommables WHERE id='$ity'";
                $re = mysqli_query($link,$pr);
                if(! $re )
                {  die('Could not get data: ' . mysqli_error($link));  }    
                while($rxow = mysqli_fetch_array($re, MYSQLI_ASSOC))
                {
                $i++;
                echo '<b>&nbsp;'.$i.'-'.$rxow['name_consommable'].'</b><br>';
                }
                }
                }
                }
                $total1+=$conso;				  
                }								   
              ?>      
            </th>
            <th>
              <center>
                <?php 
                  if (!empty($id))
                  {
                  $products = "SELECT * FROM orders WHERE client_id=$id AND (type='consommable' OR type='soins') AND date='$date'";
                  $retval = mysqli_query($link,$products);
                  if(! $retval )
                  {  die('Could not get data: ' . mysqli_error($link));}    
                  while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                  {
                  $unitpc=$row['unityp'];
                  $qttyc=$row['quantity'];
                  $totc=$row['quantity']*$row['unityp'];
                  if ($row['insured']=='1')
                  $conso+=$totc;
                  else
                  $conso_not+=$totc;
                  if ($row['insured']=='1')
                  {
                  $i++;
                  echo '<b>&nbsp;'.$row['quantity'].'</b><br>';
                  }
                  }	
                  }
                ?>
              </center>
            </th>
            <th>
              <center>
                <?php 
                  if (!empty($id))
                  {
                  $products = "SELECT * FROM orders WHERE client_id=$id AND (type='consommable' OR type='soins') AND date='$date'";
                  $retval = mysqli_query($link,$products);
                  if(! $retval )
                  {  die('Could not get data: ' . mysqli_error($link)); }    
                  while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                  {
                  $unitpc=$row['unityp'];
                  $qttyc=$row['quantity'];
                  $totc=$row['quantity']*$row['unityp'];
                  if ($row['insured']=='1')
                  $conso+=$totc;
                  else
                  $conso_not+=$totc;
                  if ($row['insured']=='1')
                  {
                  $i++;
                  echo '<b>&nbsp;'.$row['unityp'].'Frw</b><br>';
                  }
                  }				  
                  }
                ?>
              </center>
            </th>
            <th><center><!--<br>--><?php 		  
                if (!empty($id))
                {
                $products = "SELECT * FROM orders WHERE client_id=$id AND (type='consommable' OR type='soins') AND date='$date'";
                $retval = mysqli_query($link,$products);
                if(! $retval )
                {
                die('Could not get data: ' . mysqli_error($link));
                }    
                while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                {
                $unitpc=$row['unityp'];
                $qttyc=$row['quantity'];
                $totc=$row['quantity']*$row['unityp'];           
                if ($row['insured']=='1')
                {
                echo '<b>&nbsp;'.$totc.'Frw</b><br>';
                }
                }			  
                }				
                echo'<div style=" border-top:1px solid #000;"><strong>'.$total1.'Frw</strong>'; ?></center></div>
            </th>
          </tr>
          <tr>
            <th>Medicines/Médicaments (Form/Forme & dosage)</th>
            <th>
              <?php 
                $i=0;
                $tot=0;
                $med=0;
                $med_not=0;//not insured medecines 
                $total2=0;
                $a=0;
                $b=0;
                if (!empty($id))
                { 
                $products="SELECT * FROM orders,products WHERE orders.item=products.prod_id AND orders.client_id=$id AND orders.type='med' AND orders.date='$date' AND orders.insured=1";
                $retval = mysqli_query($link,$products);
                if(! $retval )
                {  die('Could not get data: ' . mysqli_error($link)); }    
                while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                {
                $unitpm=$row['unityp'];
                $itm=$row['description'];
                $itx=$row['item'];
                $qtty=$row['quantity'];              
                $tot=$row['quantity']*$row['unityp'];
                if ($row['insured']=='1')
                $med+=$tot;
                else
                $med_not+=$tot;
                $i++;
                echo '<b>&nbsp;'.$i.'-'.$row['description'].'</b>';			                      

                $pducts = "SELECT * FROM posologie WHERE posologie.prod_id=$itx AND posologie.client_id=$id AND date='$date'";
                $rval = mysqli_query($link,$pducts);
                if(! $rval )
                {  die('Could not get data: ' . mysqli_error($link)); }    
                if(mysqli_num_rows($rval)>0)
                {
                while($rowbv = mysqli_fetch_array($rval, MYSQLI_ASSOC))
                {
                  $posol=$rowbv['posologie'];			                 
                    echo'<b>(<font color="green">'.$posol.'</font>)</b><br>';
                  } 
                }
                else{ echo '<br>';}
                }
                $total2+=$med;
                }			  						   
              ?>
            </th>
            <th>
              <center>
                <?php 
                  if (!empty($id))
                  {
                  $products = "SELECT * FROM orders WHERE client_id=$id AND type='med' AND date='$date' AND orders.insured=1";
                  $retval = mysqli_query($link,$products);
                  if(! $retval )
                  { die('Could not get data: ' . mysqli_error($link)); }    
                  while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                  {
                  $unitpm=$row['unityp'];
                  $qtty=$row['quantity'];
                  $tot=$row['quantity']*$row['unityp'];
                  if ($row['insured']=='1')
                  $med+=$tot;
                  else
                  $med_not+=$tot;
                  $i++;
                  echo '<b>&nbsp;'.$row['quantity'].'</b><br>';			 		
                  }				  
                  } 
                ?>
              </center>
            </th>
            <th>
              <center>
                <?php 
                  if (!empty($id))
                  {
                  $products = "SELECT * FROM orders WHERE client_id=$id AND type='med' AND date='$date' AND orders.insured=1";
                  $retval = mysqli_query($link,$products);
                  if(! $retval )
                  { die('Could not get data: ' . mysqli_error($link)); }    
                  while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                  {
                  $unitpm=$row['unityp'];
                  $qtty=$row['quantity'];
                  $tot=$row['quantity']*$row['unityp'];
                  if ($row['insured']=='1')
                  $med+=$tot;
                  else
                  $med_not+=$tot;
                  $i++;
                  echo '<b>&nbsp;'.$row['unityp'].'Frw</b><br>';			 		
                  }				  
                  }
                ?>
              </center>
            </th>
            <th><center><!--<br/>--><?php 
                if (!empty($id))
                {
                $products = "SELECT * FROM orders WHERE client_id=$id AND type='med' AND date='$date' AND orders.insured=1";
                $retval = mysqli_query($link,$products);
                if(! $retval )
                {
                die('Could not get data: ' . mysqli_error($link));
                }    
                while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                {
                $unitpm=$row['unityp'];
                $qtty=$row['quantity'];
                $tot=$row['quantity']*$row['unityp'];              
                echo '<b>&nbsp;'.$tot.'Frw</b><br>';			 
                }
                }			  
                echo'<div style=" border-top:1px solid #000;"><strong>'.$total2.'Frw</strong>'; ?></center></div>
            </th>
          </tr>
          <tr>
            <th>Ambulance <br> Date:……………………</th>
            <th>
              <?php 
                $i=0;
                $tot=0;
                $amb=0;
                $amb_not=0;
                if (!empty($id))
                {
                $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='ambulance' AND orders.date='$date'";
                $retval = mysqli_query($link,$products);
                if(! $retval )
                {  die('Could not get data: ' . mysqli_error($link));   }    
                while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                {
                $qttya=$row['quantity'];
                $unitpa=$row['unityp'];
                $tot=$row['quantity']*$row['unityp'];
                if ($row['insured']=='1')
                $amb+=$tot;
                else
                $amb_not+=$tot;
                if ($row['insured']=='1')
                {
                $i++;
                echo '<b>&nbsp;'.$i.'-'.$row['act'].'</b><br>';
                }
                }				 		
                }
              ?> 
            </th>
            <th>
              <center><b>
                <?php 
                  if (!empty($id))
                  {
                  $products = "SELECT * FROM orders WHERE client_id=$id AND type='ambulance' AND date='$date'";
                  $retval = mysqli_query($link,$products);
                  if(! $retval )
                  {  die('Could not get data: ' . mysqli_error($link)); }    
                  while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                  {
                  $qttya=$row['quantity'];
                  $unitpa=$row['unityp'];
                  $tot=$row['quantity']*$row['unityp'];
                  if ($row['insured']=='1')
                  $amb+=$tot;
                  else
                  $amb_not+=$tot;
                  $i++;
                  /*if ($row['item']=='TM Ambulance')
                  {
                  echo '&nbsp;'.$row['quantity'].'<br>';
                  }
                  else
                  {*/
                  if ($row['insured']=='1')
                  { echo '&nbsp;'.$row['quantity'].'KM<br>'; }
                  }				 		
                  }
                ?> 
              </b></center>
            </th>
            <th>
              <center><b>
                <?php 
                  if (!empty($id))
                  {
                  $qttya=0;
                  $unitpa=0;
                  $products = "SELECT * FROM orders WHERE client_id=$id AND type='ambulance' AND date='$date'";
                  $retval = mysqli_query($link,$products);
                  if(! $retval )
                  { die('Could not get data: ' . mysqli_error($link));  }    
                  while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                  {
                  $qttya=$row['quantity'];
                  $unitpa=$row['unityp'];
                  $tot=$row['quantity']*$row['unityp'];
                  if ($row['insured']=='1')
                  $amb+=$tot;
                  else
                  $amb_not+=$tot;
                  if ($row['insured']=='1')
                  {
                  $i++;
                  echo '&nbsp;'.$row['unityp'].'Frw<br>';
                  }
                  }				 		
                  }
                ?>
              </b></center>
            </th>
            <th>
              <center><b>
                <?php 
                  $total4=$qttya*$unitpa;
                  if (!empty($id))
                  {
                  $qttya=0;
                  $unitpa=0;
                  $products = "SELECT * FROM orders WHERE client_id=$id AND type='ambulance' AND date='$date'";
                  $retval = mysqli_query($link,$products);
                  if(! $retval )
                  { die('Could not get data: ' . mysqli_error($link)); }    
                  while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                  {
                  if ($row['insured']=='1')
                  {  echo $total4.'Frw'; 	}
                  }
                  }
                ?> 
              </b></center>
            </th>
          </tr>
          <tr>
            <th>Other/Autre <br>(to specify/à spécifier)</th>
            <th>
              <?php
                if (!empty($id)){
                $products = "SELECT ref FROM diag_client WHERE diag_client.client_id=$id AND diag_client.date='$date' AND ref <> ''";
                $retval = mysqli_query($link,$products);
                if(! $retval )
                { die('Could not get data: ' . mysqli_error($link)); }                         
                while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                {  echo '<i>&nbsp;- '.$row['ref'].'</i><br>'; }
                }
              ?>
            </th>
            <th></th>
            <th></th>
            <th></th>
          </tr>
          <tr>
            <th colspan="2" style="margin-top:2%"> <br>
              <table cellspacing="0" style="border-collapse:collapse; width:90%;" border="1" cellpadding="0">
                <tr>
                  <th colspan="15" >Total amount billed/Montant total facture (100%)</th>
                  <th>
                    <center><b>
                      <?php $gt=$cons+$total+$total3+$total1+$total2+$total4;
                      echo $gt; ?> Rwf</b>
                    </center>
                  </th>
                </tr>
                <tr>
                  <th colspan="15">Patient contribution/Ticket modérateur (200 Rwf/0 Rwf)</th>
                  <th>
                    <center><b>
                      <?php
                        $tm=0;
                        $ttm=0;
                        $tma=0;
                        $products = "SELECT unityp FROM orders WHERE client_id='$id' AND type='TM' AND date='$date'";
                        $retval = mysqli_query($link,$products);
                        if(! $retval )
                        {  die('Could not get data: ' . mysqli_error($link));  }              
                        while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                        {	$tm=$row['unityp'];	} 
                        /////////////
                        $products = "SELECT unityp,quantity FROM orders WHERE client_id='$id' AND type='ambulance' AND date='$date'";
                        $retval = mysqli_query($link,$products);
                        if(! $retval )
                        { die('Could not get data: ' . mysqli_error($link)); }              
                        while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                        {	if($cate==1){$tma=0;}else{$tma=($row['unityp']*$row['quantity'])/10; } } 
                        $ttm=$tma+$tm;
                        echo $ttm;
                      ?>
                      Rwf</b>
                    </center>
                  </th>
                </tr>
                <tr>
                  <th colspan="15">Amount to be paid by RSSB-CBHI/Montant à payer par RSSB-CBHI </th>
                  <th colspan="5"><center><b><?php echo $gt-$ttm;?> Rwf</b></center> </th>
                </tr>
              </table><br />
            </th>
            <th colspan="3"> <br>&nbsp;&nbsp; Date: <u><b><?php echo date('d/m/Y',strtotime($date));?></b></u></th>
          </tr>
        </table>
      </div>
        </center>       
      <!-- =============================END DETAILS OF MEDICAL============================ -->
      <div style="background-color:#FFF;position:inherit;width:95%;height:169px;border:0px solid #f00;margin-left:24px;">         
        <table border="0" class="ml-4 mb-3 border border-white" cellspacing="0" cellpadding="0" style="width:95%;">
          <col width="81" />
          <col width="100" />
          <col width="92" />
          <col width="107" />
          <col width="85" />
          <col width="102" />
          <col width="132" />
          <col width="95" />
          <tr >
            <th colspan="6" width="381">Beneficiary name & signature/Nom et signature du bénéficiaire: 
              <u><b><?php echo strtoupper($beneficiary) ?></b></u>
              <?php
                $sig = "SELECT * FROM signatures WHERE client_id=$id AND date='$date'";
                $retval = mysqli_query($link,$sig);
                if(! $retval )
                { die('Could not get data: ' . mysqli_error($link)); }              
                while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                {	$sign=$row['signature'];
                  $z=explode('=', $sign);
                  $y=$z[1];
                  $w=explode('&', $y);	
                  $t=$w[0];
                  echo '<img style="width:150px; height:30px; border:0px solid #f00;" src="'.$t.'"/>';
                } 
              ?>
                
            </th> <br>
          </tr>
          <tr>
            <?php 
              $products = "SELECT * FROM users WHERE fullname='$nurses'";
              $retval = mysqli_query($link,$products);
              if(! $retval )
              {  die('Could not get data: ' . mysqli_error($link)); }              
              while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
              {	$nurse=$row['fullname']; } 
            ?>
            <th colspan="3" width="449">
              Nurse name & signature: <u><b><?php echo strtoupper($nurse);?></b></u>
              <?php
                $sig = "SELECT * FROM users WHERE fullname='$nurse'";
                $retval = mysqli_query($link,$sig);
                if(! $retval )
                { die('Could not get data: ' . mysqli_error($link)); }              
                while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                {	$sign=$row['signature'];
                  $z=explode('=', $sign);
                  $y=$z[1];
                  $w=explode('&', $y);	
                  $t=$w[0];
                  echo '<img style="width:150px; height:49px;border:0px solid #f00; background-color:#f00;" src="'.$t.'"/>';} 
                  
              ?>
            </th>
            <th colspan="7" width="849">Approval of CBHI Verification agent/Approbation du Vérificateur CBHI<br />CBHI stamp/Cachet</th>
          </tr>
          <tr>
            <th colspan="3">Health facility stamp/Cachet du CS/PS</th>
          </tr>
          <tr>
            <th></th>
            <th></th>
            <th></th>
            <th></th>          
          </tr>
        </table> 
        <br>
      </div>
    </div>
  </body>
</html>
<script>
  window.print();
</script>