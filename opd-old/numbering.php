<?php
    include('link.php');
	error_reporting(E_ERROR | E_PARSE);
	session_start();
     $id=$_GET['id'];
    $insu=$_GET['insu'];
     $date=$_GET['date'];
	 $pro=$_SESSION['prod'];
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
      <meta http-equiv="refresh" content="3" >
      <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
      <title>Untitled Document</title>
     <!-- <link href="dist/css/style.min.css" rel="stylesheet">
      <link href="assets/libs/flot/css/float-chart.css" rel="stylesheet">
      <link href="css.css" rel="stylesheet" type="text/css" media="screen" />
      <!-- from App -->
      <!--<link href="assets/libs/datatables.net-bs4/css/dataTables.bootstrap4.css" rel="stylesheet">
      <link href="dist/css/style.min.css" rel="stylesheet">
      <link rel="stylesheet" type="text/css" href="assets/libs/select2/dist/css/select2.min.css">-->
      <!-- end from app -->

      <script>
        function returning() {
            var r=document.getElementById("ret");
            var displaytext=r.options[r.selectedIndex].value;
            document.getElementById("idret").value=displaytext;
        }
      </script>
    </head>
    <body style="background:none;">
    
    
    
    <?php
	$price = "SELECT  insured FROM consommables WHERE id='$pro' ";
        $retvalprice = mysqli_query($link,$price);
        if(! $retvalprice )
           {
               die('Could not get data: ' . mysqli_error($link));
            }    
          
           
         while($rowp = mysqli_fetch_array($retvalprice, MYSQLI_ASSOC))
                 {					 					
					 $insured=$rowp['insured'];					
				 }
				 
				////////////////////med///////////////////////////////////// 
				 $prices = "SELECT  insured FROM products WHERE description='$pro' ";
        $retvalprices = mysqli_query($link,$prices);
        if(! $retvalprices )
           {
               die('Could not get data: ' . mysqli_error($link));
            }    
          
           
         while($rowps = mysqli_fetch_array($retvalprices, MYSQLI_ASSOC))
                 {					 					
					 $insured1=$rowps['insured'];					
				 }
				///////////////////////////med//////////////////////////////
				
				////////////////////acts///////////////////////////////////// 
				 $prics = "SELECT  insured FROM acts WHERE act_id='$pro' ";
        $retvalprics = mysqli_query($link,$prics);
        if(! $retvalprics )
           {
               die('Could not get data: ' . mysqli_error($link));
            }    
          
           
         while($rows = mysqli_fetch_array($retvalprics, MYSQLI_ASSOC))
                 {					 					
					 $insured2=$rows['insured'];					
				 }
				///////////////////////////acts//////////////////////////////
				
if($insu=='MUSA' && $insured==1 || $insured1==1 || $insured2==1)
{
//$vn=0;
//$numb=0;
$period=date("F-Y", strtotime($date));
$az=mysqli_query ($link,"SELECT DISTINCT voucher_no FROM orders WHERE client_id='$id' AND period='$period' AND date='$date' AND (insured=1 OR item='MUSA-TM') ORDER BY voucher_no DESC LIMIT 1");
							   
							   if(!$az)
							   {
								die('Could not Insert data: '.mysqli_error($link));
							   }
							    while($rowv = mysqli_fetch_array($az, MYSQLI_ASSOC))
                                      {
					                     $numb=$rowv['voucher_no'];										 
									  }	

        if($numb==0)	
		{
			$number = "SELECT voucher_no  FROM orders WHERE period='$period' ORDER BY voucher_no DESC LIMIT 1";

                  $retvalmed1 = mysqli_query($link,$number);
                        if(! $retvalmed1 )
                               {
                                  die('Could not get data: ' . mysqli_error($link));
                               }                         
                              while($row = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC))
                                      {
					                     $no=$row['voucher_no'];										 
									  }
									 $vn=$no+1;	
									 
				$query = "UPDATE orders SET voucher_no='$vn' WHERE client_id='$id' AND period='$period' AND date='$date' AND (insured=1 OR item='MUSA-TM')"	;
				$qry_run=mysqli_query($link,$query);
				if(!$qry_run)
					{
						die('Could not Update data: ' . mysqli_error($link));
					}
		}
		
		
		if($numb>0)
		{
			$vn=$numb;
			$query = "UPDATE orders SET voucher_no='$vn' WHERE client_id='$id' AND period='$period' AND date='$date' AND (insured=1 OR item='MUSA-TM')"	;
				$qry_run=mysqli_query($link,$query);
				if(!$qry_run)
					{
						die('Could not Update data: ' . mysqli_error($link));
					}
	      	}
}
		
	?>
    
    
    
    
    

    <center><table  border="0"  >
                           <tr>
                              <?php 
                                 //$date=date("Y-m-d");
                                 //$i=0;                                 
								 $period=date("F-Y", strtotime($date));
                                 $defper3 = "SELECT DISTINCT orders.client_id,orders.voucher_no, orders.date, clients.beneficiary FROM orders,clients WHERE orders.client_id=clients.client_id AND orders.period='$period' AND clients.insurance='MUSA' AND clients.client_id='$id' AND (orders.insured=1 OR orders.item='MUSA-TM') ORDER BY orders.voucher_no ASC ";
                                 $retvalper3 = mysqli_query($link,$defper3);
                                 if(! $retvalper3 )
                                 {
                                    die('Could not get data: ' . mysqli_error($link));
                                 }    
                                 while($defrowper3 = mysqli_fetch_array($retvalper3, MYSQLI_ASSOC))
                                 {
                                    //$i++;
                                    $num=$defrowper3['voucher_no'];
                                    $cl=$defrowper3['client_id'];
                                    $name=$defrowper3['beneficiary'];
                                 }
                                // echo'<th><b>'.$name.' --- CODE:<font color="#FF0000">'.$cl.' </font></b></th>';
                                 ?>
                           </tr>
                           <tr>
                              <?php 
                                 echo'<th><b>Voucher No :'.$num.'</b></th>';                                                                
                              ?>
                           </tr>
      </table></center>
    </body>
</html>