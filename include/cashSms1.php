<?php
// $link=mysqli_connect('localhost','root','raymond1','rambura');
include('../link.php');
$today=date('Y-m-d');
$gtotal=0;
$products = "SELECT unitp, qtty FROM receipt WHERE  date='$today' AND active NOT IN(0,2)";
$retval = mysqli_query($link,$products);
if(! $retval )
{ die('Could not get data: ' . mysqli_error($link));  }    
while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
{ $total2= $row['unitp']*$row['qtty']; $gtotal+=$total2; }

$totamountsCash=$gtotal;
$tdue=0;
function gaby($insu, $code, $date,$cat)
{
	$con=mysqli_connect('localhost','root','raymond1','remerakgl');
	// include('../link1.php');
	$today=date('Y-m-d');
	
					  $tottm=0;
					  $tot_insured=0;
					  $tot_not_insured=0;
					  $tot=0;					  					  
					  global $due;
					  $due=0;
					 $histo = "SELECT * FROM orders WHERE client_id=$code AND date='$today' AND status=0";// get the date 
                                $retval1 = mysqli_query($con,$histo);
                                    if(! $retval1 )
                                        {
                                      die('Could not get data: ' . mysqli_error($con));
                                        }               
                              while($row1 = mysqli_fetch_array($retval1, MYSQLI_ASSOC))
                                       {										 
											   $verified=$row1['verified'];
											   $item=$row1['item'];
											   $type=$row1['type'];
											   $qtty=$row1['quantity'];
											   $order=$row1['order_id'];
											   $unitp=$row1['unityp'];											   
											   $tot+=$row1['unityp']*$qtty;											   																			
											
											  if ($row1['insured']==1 && $insu!=='MUSA' && $insu!=='PRIVE')
													   {   $tot_insured+=$row1['unityp']*$qtty;  }
													   
											  /*if ($row1['insured']==0)
													   {   $tot_not_insured+=$row1['unityp']*$qtty;  }											   
											   if ($type=='TM')
													   {   $tottm+=$row1['unityp']*$qtty;	}		*/		
													   
													   if ($row1['insured']==1 && $type=='ambulance' && $cat==1)
													   {											   
														$tot_insured=0;
													   }
											  elseif ($row1['insured']==1 && $type=='ambulance' && $cat>0 && $cat>1 && $insu=='MUSA')
													   {											   
												        $tot_insured+=($row1['unityp']*$qtty)/10;
													   }
											  elseif ($row1['insured']==1 && $type=='ambulance' )
													   {											   
												        $tot_insured+=$row1['unityp']*$qtty;
													   }													   
											  elseif ($row1['insured']==0)
													   {											   
												        $tot_not_insured+=$row1['unityp']*$qtty;
													   }											   
											   elseif ($type=='TM')
													   {
														   $tottm+=$row1['unityp']*$qtty;
													   }												   													   													  
			if($cat==1 && $insu=='MUSA' && $type=='ambulance')						
			{}
			elseif($cat!==1 && $insu=='MUSA' && $type=='ambulance')
			{
$produc="SELECT acts.act,orders.quantity,orders.unityp FROM orders,acts WHERE orders.item=acts.act_id AND orders.item='$item' AND orders.client_id='$code' AND orders.date='$date' AND orders.status=0";
        $retv = mysqli_query($con, $produc);
        // if(! $retv )
        //    {   die('Could not get data:' . mysqli_error($link));    }              
        //  while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
        //          {   echo '-TM Ambulance('.$rw['quantity'].'x'.$rw['unityp'].')x10%='.($rw['quantity']*$rw['unityp'])*0.1.'<br>'; }			
			}
			elseif($insu!=='MUSA' && $type=='ambulance')
			{
$produc="SELECT acts.act,orders.quantity,orders.unityp FROM orders,acts WHERE orders.item=acts.act_id AND orders.item='$item' AND orders.client_id='$code' AND orders.date='$date' AND orders.status=0";
        $retv = mysqli_query($con, $produc);
        if(! $retv )
           {   die('Could not get data:' . mysqli_error($con));    }              
         while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                 {   echo '-'.$rw['act'].'('.$rw['quantity'].'x'.$rw['unityp'].')='.$rw['quantity']*$rw['unityp'].'<br>'; }				
			}			
															   
// 		 if($type=='soins' || $type=='consultation' || $type=='laboratoire' || $type=='hospitalisation')
//             {
// $produc="SELECT acts.act,orders.quantity,orders.unityp FROM orders,acts WHERE orders.item=acts.act_id AND orders.item='$item' AND orders.client_id='$code' AND orders.date='$date' AND orders.status=0";
//         $retv = mysqli_query($link, $produc);
//         if(! $retv )
//            {   die('Could not get data:' . mysqli_error($link));    }              
//          while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
//                  {   echo '-'.$rw['act'].'('.$rw['quantity'].'x'.$rw['unityp'].')='.$rw['quantity']*$rw['unityp'].'<br>'; }
// 			}			
			
// 			 if($type=='med')
// //             {
// // $produc="SELECT products.description,orders.quantity,orders.unityp FROM orders,products WHERE orders.item=products.prod_id AND orders.item='$item' AND orders.client_id='$code' AND orders.date='$date' AND orders.status=0";
// //         $retv = mysqli_query($link, $produc);
// //         if(! $retv )
// //            {   die('Could not get data:' . mysqli_error($link));    }                         
// //          while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
// //                  {   echo '-'.$rw['description'].'('.$rw['quantity'].'x'.$rw['unityp'].')='.$rw['quantity']*$rw['unityp'].'<br>';	 }
// // 			}									
// 			if($type=='consommable')
//             {
// $produc="SELECT consommables.name_consommable,orders.quantity,orders.unityp FROM orders,consommables WHERE orders.item=consommables.id AND orders.item='$item' AND orders.client_id='$code' AND orders.date='$date' AND orders.status=0 AND orders.order_id='$order'";
//         $retv = mysqli_query($link, $produc);
//         if(! $retv )
//            {  die('Could not get data:' . mysqli_error($link));    }    
//          while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
//                  {   echo '-'.$rw['name_consommable'].'('.$rw['quantity'].'x'.$rw['unityp'].')='.$rw['quantity']*$rw['unityp'].'<br>';	 }
// // 			}									
// 			if($type=='TM')
//             {
// $produc="SELECT orders.item,orders.quantity,orders.unityp FROM orders WHERE orders.type='TM' AND orders.item='$item' AND orders.client_id='$code' AND orders.date='$date' AND orders.status=0";
//         $retv = mysqli_query($link, $produc);
//         if(! $retv )
//            {   die('Could not get data:' . mysqli_error($link));    }    
//          while($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC))
//                  {	   echo '-'.$rw['item'].'('.$rw['quantity'].'x'.$rw['unityp'].')='.$rw['quantity']*$rw['unityp'].'<br>';		 }
// 			}			
										} 						   											   											
									if ($insu=='MUSA')	
									  {
										$ticket=$tottm;
										if($cat==1)
										$due=$tot_not_insured;										
										else
										$due=$tot_not_insured+$tot_insured;
									  }
									  elseif ($insu=='PRIVE')									  
									  {
										$due=$tot;										
									  }	
									 else
									   {										   
										$ticket=$tot_insured*($cat/100); 
										$due=$ticket+$tot_not_insured;
									   }	
					}



					$i=0;
					// $link=mysqli_connect('localhost','root','raymond1','rambura');
					include('../link.php');
$analy = "SELECT  DISTINCT clients.client_id,clients.categorie, clients.beneficiary,clients.insurance, orders.date FROM clients, orders WHERE clients.client_id=orders.client_id AND orders.date='$today' AND orders.status=0 ORDER BY orders.time DESC";
        $retvalanaly = mysqli_query($link,$analy);
        if(! $retvalanaly )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($rowanaly = mysqli_fetch_array($retvalanaly, MYSQLI_ASSOC))
                 {					 
					 $code=$rowanaly['client_id'];
					 $insu=$rowanaly['insurance'];
					 $date=$rowanaly['date'];
					 $cat=$rowanaly['categorie'];
					 $i++;
					 if ($i%2==0)
					  echo'<tr bgcolor="#FCFCFC">';
					  else
					   echo'<tr bgcolor="">';
					
                      echo'<td>';//items				
					  gaby($insu,$code,$date,$cat);
					  echo'</td>';
                    //   echo'<td>'.$due.'</td>';

	 
			            {
                      echo'<td>					  
				  
					  </td>';
			           }					   
					     $tdue+=$due;
				 }					   
			 
					  echo'</tr>';	


		if ($tdue>=1) {
			?>
			<!-- <h4>MANQUANT(LOSS):<font color="#FF0000"><?php echo $tdue; ?> FRW</font></h4> -->
			<!-- <h4>Total(income):<font color="#FF0000"><?php echo $gtotal; ?> FRW</font></h4> -->
			<?php
		}
		$today=date('Y-m-d');
       $time_now=date('H:i');
       $time_appointment=date('23:00');
       // $originalDate = "2010-03-21";
       $newDate = date("d-m-Y", strtotime($today));

       // retrieve cashier 
            // $sql= "SELECT user FROM receipt where date='$today'";
            // $cashier=mysqli_query($link,$sql);
            // $cc=mysqli_fetch_array($cashier);
            // $user=$cc['user'];

$choose="SELECT * FROM financialmessage WHERE sentDate='$today'";
$datequery=mysqli_query($link,$choose);
$nbrrow=mysqli_num_rows($datequery);

if($nbrrow){
    
}
else{

    if($time_now>=$time_appointment && $today==$today){

    //----------------------------------	
	$retvalanalyc = mysqli_query($link,"SELECT  * FROM address");
	if(! $retvalanalyc ){ die('Could not get data: ' . mysqli_error($link)); }                         
	 while($rowanalyc = mysqli_fetch_array($retvalanalyc, MYSQLI_ASSOC))
			 {					 
				 $hc=$rowanalyc['hc'];
				 $tit=$rowanalyc['titulaire'];
				 $com=$rowanalyc['comptable'];
				 $sto=$rowanalyc['store_manager'];
	//----------------------------------
  
       $phone = "$tit,$com,$sto"; 
	   $sender = "Med_".$hc;
			 }
    
        $message = "AMAFRANGA YINJIYE kuya $newDate: Total= $totamountsCash Frw. From: Medisoft system";
        // $message = "AMAFRANGA YINJIYE kuya $newDate: Total= $totamountsCash Frw ABURA(MANQUANT):Total= $tdue Frw.From: Medisoft system";
    
    $data=array(
              "sender"=>$sender, //Sender
              "recipients"=>$phone, //Recipient
              "message"=>$message, //Message
            );
    
    $url="https://www.intouchsms.co.rw/api/sendsms/.json";
    $data=http_build_query($data);
    $username="dynasoft.ltd"; // Username
    $password="dynasoft.ltd"; 
    $ch=curl_init();
    curl_setopt($ch,CURLOPT_URL,$url);
    curl_setopt($ch,CURLOPT_USERPWD,$username.":".$password);
    curl_setopt($ch,CURLOPT_POST,true);
    curl_setopt($ch,CURLOPT_RETURNTRANSFER,1);
    curl_setopt($ch,CURLOPT_SSL_VERIFYPEER,0);
    curl_setopt($ch,CURLOPT_POSTFIELDS,$data);
    $result=curl_exec($ch);
    $httpcode=curl_getinfo($ch,CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $result; //Callback
    
    $httpcode; //Callback HTTP
    
    $add="INSERT INTO financialmessage (sentDate,receptient) VALUES('$today','$phone')";
    mysqli_query($link,$add);
    
    }
    
    
}



	   ?>

    