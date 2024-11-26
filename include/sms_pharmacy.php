<?php
include('link.php');
$today=date('Y-m-d');
$time_now=date('H:i');
$time_appointment=date('09:00');
$newDate = date("d-m-Y", strtotime($today));

$choose="SELECT * FROM msg WHERE date='$today'";
$datequery=mysqli_query($link,$choose);
$nbrrow=mysqli_num_rows($datequery);
if($nbrrow){
    
}
else{

if($time_now>=$time_appointment && $today==$today){

$retvalanalyc = mysqli_query($link,"SELECT  * FROM address");
	if(! $retvalanalyc ){ die('Could not get data: ' . mysqli_error($link)); }                         
	 while($rowanalyc = mysqli_fetch_array($retvalanalyc, MYSQLI_ASSOC))
			 {					 
				 $hc=$rowanalyc['hc'];
				 $tit=$rowanalyc['titulaire'];
				 $com=$rowanalyc['comptable'];
				 $sto=$rowanalyc['store_manager'];
       }
$i=0;
$message="Imiti igiye Gushira / Iyashize: \r\n";
$message.="----------------------------- \r\n";
$retvalper = mysqli_query($link,"SELECT DISTINCT stock.prod_id FROM stock,products WHERE stock.prod_id=products.prod_id AND balance < min_qty ORDER BY stock.prod_id LIMIT 18");
if(! $retvalper ){ die('Could not get data: ' . mysqli_error($link)); }                       
while($rowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC))
  {	
    $pi=$rowper['prod_id'];        
    $retvalpe = mysqli_query($link,"SELECT description,balance,min_qty,urg_qty FROM stock,products WHERE stock.prod_id=products.prod_id AND stock.prod_id=$pi ORDER BY stock_id DESC LIMIT 1");
    if(! $retvalpe ){ die('Could not get data: ' . mysqli_error($link)); }                       
      while($rowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC))
        {	                     
          $desc = $rowpe['description'];
          $bal = $rowpe['balance'];
          $min_bal = $rowpe['min_qty'];
          $urg_bal = $rowpe['urg_qty'];        
          $phone = "$tit,$sto"; 
					$sender = $hc. " HC";       
          $message1 = '';   									
          
          if($bal <= $min_bal){
            $i++;           
            $message1 .= $i.") ".$desc." : ".$bal."\r\n";                                     
          }      
        }               
        $message .= $message1;        
      }		
      $message.="6) ...\r\n";
      $message.="\r\n By MEDISOFT \r\n";
     
        // echo $message.'<br>';                
     
      $defper = "INSERT INTO msg (m,date) VALUES ('$message','$today')";
        $re = mysqli_query($link,$defper);
        if( !$re ){ die('Could not get data:6 ' . mysqli_error($link)); }        
      include("include/sms.php");
    }
  }