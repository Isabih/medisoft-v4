<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Untitled Document</title>
    <style>
      h4{
        color:red;
      }
    </style>
  </head>
<body>
<?php
$med1 = "SELECT *  FROM address ";
                        $retvalmed1 = mysqli_query($link,$med1);
                        if(! $retvalmed1 )
                               {
                                  die('Could not get data: ' . mysqli_error($link));
                               }    
                              while($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC))
                                      {
					                     $ds=$rowmed1['district'];
										 $hc=$rowmed1['hc'];
				                       }
?>

REPUBLIC OF RWANDA <br />
<img src="../img/header.JPG" /><br />
MINISTRY OF HEALTH<br />
<?php echo strtoupper($ds); ?>  DISTRICT<br />
<?php echo strtoupper($hc); ?>  HC<br />
  <h2> FBC/NFS REPORT OF THE <u><i><?php echo date('dS-m-Y',strtotime($date1))?></i></u> TO THE <u><i><?php echo date('dS-m-Y',strtotime($date2))?></i></u></h2>
  <table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" bordercolor="#999999" cellspacing="0" cellpadding="0">
    <tr bgcolor="#CCCCCC">
      <td colspan="3"><strong><center>N<sup><u>o</u></sup></center></strong></td>
      <td><strong><center>Names/Patient</center></strong></td>
	  <td><strong><center>Client ID</center></strong></td>
      <td><strong>D.O.B</strong></td>
      <td><strong>Age</strong></td>
      <td><strong>Sex</strong></td>
      <td><strong><h4>WBC</h4>10 <sup>3</sup>/ml</strong></td>
      <td><strong><h4>RBC</h4>10 <sup>6</sup>/ml</strong></td>
      <td><strong><h4>HGB</h4>g/dl</strong></td>
      <td><strong><h4>HCT</h4>%</strong></td>
      <td><strong><h4>MCV</h4>fl</strong></td>
      <td><strong><h4>MCH</h4>pg</strong></td>
      <td><strong><h4>MCHC</h4>g/dl</strong></td>
      <td><strong><h4>PLT</h4>10 <sup>3</sup>/ml</strong></td>
      <td><strong><h4>L</h4>%</strong></td>
      <td><strong><h4>MXD</h4>%</strong></td>
      <td><strong><h4>N</h4>%</strong></td>
      <td><strong>G.S</strong></td>
    </tr>
    <tr bgcolor="#EFEFEF">
      <td><strong>Ann</strong></td>
      <td><strong>Mens</strong></td>
      <td><strong>Jr</strong></td>
      <td colspan="16"></td>
    </tr>
     <?php     		
	$ja=1;$fe=1;$ma=1;$ap=1;$may=1;$jun=1;$jul=1;$aug=1;$sep=1;$oct=1;$nov=1;$dec=1;
	$ja1=1;$fe1=1;$ma1=1;$ap1=1;$may1=1;$jun1=1;$jul1=1;$aug1=1;$sep1=1;$oct1=1;$nov1=1;$dec1=1;	
	$ja2=1;$fe2=1;$ma2=1;$ap2=1;$may2=1;$jun2=1;$jul2=1;$aug2=1;$sep2=1;$oct2=1;$nov2=1;$dec2=1;
	$ja3=1;$fe3=1;$ma3=1;$ap3=1;$may3=1;$jun3=1;$jul3=1;$aug3=1;$sep3=1;$oct3=1;$nov3=1;$dec3=1;
	$ja4=1;$fe4=1;$ma4=1;$ap4=1;$may4=1;$jun4=1;$jul4=1;$aug4=1;$sep4=1;$oct4=1;$nov4=1;$dec4=1;
	$ja5=1;$fe5=1;$ma5=1;$ap5=1;$may5=1;$jun5=1;$jul5=1;$aug5=1;$sep5=1;$oct5=1;$nov5=1;$dec5=1;
	
	$a=1;$b=1;$c=1;$d=1;$e=1;$f=1;$g=1;	
	
	$prod="SELECT DISTINCT lab_results.date FROM lab_results,clients WHERE clients.client_id=lab_results.client_id AND lab_results.exam_id IN ('11','10','17','9','14','12','113','114','115','110','111','112') AND lab_results.date BETWEEN '$date1' AND '$date2' ORDER BY lab_results.date ASC";     
        $ret = mysqli_query($link,$prod);
        if(! $ret )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($ro = mysqli_fetch_array($ret, MYSQLI_ASSOC))
                 {		
				 $dat=$ro['date'];
			echo '<tr><td colspan="19" style="text-align:center;"><b><i><font size="+1">'.$dat.'</font></i></b></td></tr>';				 
			$i=0;	
$products="SELECT DISTINCT lab_results.client_id,lab_results.date,beneficiary,sex,age FROM lab_results,clients WHERE clients.client_id=lab_results.client_id AND lab_results.exam_id IN ('11','10','17','9','14','12','113','114','115','110','111','112') AND lab_results.date ='$dat' ORDER BY lab_results.date ASC";     
        $retval = mysqli_query($link,$products);
        if(! $retval )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                 {					 
					$client_id=$row['client_id'];
					$date=$row['date'];
					$agedate=$row['age'];
						   $age=strtotime($agedate);
                           $today=date('Y-m-d');
                           $years=round((strtotime($today)-strtotime($agedate))/60/60/24/30/12,0);
                           $months=round((strtotime($today)-strtotime($agedate))/60/60/24/30,0);
                           $days=round((strtotime($today)-strtotime($agedate))/60/60/24,0);
					$benef=$row['beneficiary'];
					$sex=$row['sex'];					
					$i++;
					$period=date('F',strtotime($date));
					$year=date('Y',strtotime($date));
					
					   echo'<tr bgcolor="#FFF"> 
			   		        <td>';
							
							if($year=='2018')							
							echo $a++;						
							elseif($year=='2019')
							echo $b++;	
							elseif($year=='2020')
							echo $c++;	
							elseif($year=='2021')
							echo $d++;
							elseif($year=='2022')
							echo $e++;		
							elseif($year=='2023')
							echo $f++;
							elseif($year=='2024')
							echo $g++;		
							
							echo'</td><td>';
							
							if($period=='January' && $year==2019)							
							echo $ja++;						
							elseif($period=='February' && $year==2019)
							echo $fe++;	
							elseif($period=='March' && $year==2019)
							echo $ma++;	
							elseif($period=='April' && $year==2019)
							echo $ap++;	
							elseif($period=='May' && $year==2019)
							echo $may++;	
							elseif($period=='June' && $year==2019)
							echo $jun++;	
							elseif($period=='July' && $year==2019)
							echo $jul++;	
							elseif($period=='August' && $year==2019)
							echo $aug++;	
							elseif($period=='September' && $year==2019)
							echo $sep++;	
							elseif($period=='October' && $year==2019)
							echo $oct++;	
							elseif($period=='November' && $year==2019)
							echo $nov++;	
							elseif($period=='December' && $year==2019)
							echo $dec++;	
							
							
							if($period=='January' && $year==2020)							
							echo $ja1++;						
							elseif($period=='February' && $year==2020)
							echo $fe1++;	
							elseif($period=='March' && $year==2020)
							echo $ma1++;	
							elseif($period=='April' && $year==2020)
							echo $ap1++;	
							elseif($period=='May' && $year==2020)
							echo $may1++;	
							elseif($period=='June' && $year==2020)
							echo $jun1++;	
							elseif($period=='July' && $year==2020)
							echo $jul1++;	
							elseif($period=='August' && $year==2020)
							echo $aug1++;	
							elseif($period=='September' && $year==2020)
							echo $sep1++;	
							elseif($period=='October' && $year==2020)
							echo $oct1++;	
							elseif($period=='November' && $year==2020)
							echo $nov1++;	
							elseif($period=='December' && $year==2020)
							echo $dec1++;	
							
							
							if($period=='January' && $year==2021)							
							echo $ja2++;						
							elseif($period=='February' && $year==2021)
							echo $fe2++;	
							elseif($period=='March' && $year==2021)
							echo $ma2++;	
							elseif($period=='April' && $year==2021)
							echo $ap2++;	
							elseif($period=='May' && $year==2021)
							echo $may2++;	
							elseif($period=='June' && $year==2021)
							echo $jun2++;	
							elseif($period=='July' && $year==2021)
							echo $jul2++;	
							elseif($period=='August' && $year==2021)
							echo $aug2++;	
							elseif($period=='September' && $year==2021)
							echo $sep2++;	
							elseif($period=='October' && $year==2021)
							echo $oct2++;	
							elseif($period=='November' && $year==2021)
							echo $nov2++;	
							elseif($period=='December' && $year==2021)
							echo $dec2++;	
							
							
							if($period=='January' && $year==2022)							
							echo $ja3++;						
							elseif($period=='February' && $year==2022)
							echo $fe3++;	
							elseif($period=='March' && $year==2022)
							echo $ma3++;	
							elseif($period=='April' && $year==2022)
							echo $ap3++;	
							elseif($period=='May' && $year==2022)
							echo $may3++;	
							elseif($period=='June' && $year==2022)
							echo $jun3++;	
							elseif($period=='July' && $year==2022)
							echo $jul3++;	
							elseif($period=='August' && $year==2022)
							echo $aug3++;	
							elseif($period=='September' && $year==2022)
							echo $sep3++;	
							elseif($period=='October' && $year==2022)
							echo $oct3++;	
							elseif($period=='November' && $year==2022)
							echo $nov3++;	
							elseif($period=='December' && $year==2022)
							echo $dec3++;							


							if($period=='January' && $year==2023)							
							echo $ja4++;						
							elseif($period=='February' && $year==2023)
							echo $fe4++;	
							elseif($period=='March' && $year==2023)
							echo $ma4++;	
							elseif($period=='April' && $year==2023)
							echo $ap4++;	
							elseif($period=='May' && $year==2023)
							echo $may4++;	
							elseif($period=='June' && $year==2023)
							echo $jun4++;	
							elseif($period=='July' && $year==2023)
							echo $jul4++;	
							elseif($period=='August' && $year==2023)
							echo $aug4++;	
							elseif($period=='September' && $year==2023)
							echo $sep4++;	
							elseif($period=='October' && $year==2023)
							echo $oct4++;	
							elseif($period=='November' && $year==2023)
							echo $nov4++;	
							elseif($period=='December' && $year==2023)
							echo $dec4++;	
						
							if($period=='January' && $year==2024)
							echo $ja5++;						
							elseif($period=='February' && $year==2024)
							echo $fe5++;	
							elseif($period=='March' && $year==2024)
							echo $ma5++;	
							elseif($period=='April' && $year==2024)
							echo $ap5++;	
							elseif($period=='May' && $year==2024)
							echo $may5++;	
							elseif($period=='June' && $year==2024)
							echo $jun5++;	
							elseif($period=='July' && $year==2024)
							echo $jul5++;	
							elseif($period=='August' && $year==2024)
							echo $aug5++;	
							elseif($period=='September' && $year==2024)
							echo $sep5++;	
							elseif($period=='October' && $year==2024)
							echo $oct5++;	
							elseif($period=='November' && $year==2024)
							echo $nov5++;	
							elseif($period=='December' && $year==2024)
							echo $dec5++;


							echo'</td>			
							<td>'.$i.'</td>				
							   <td>'.$benef.'</td>
							   <td style="text-align:center;">'.$client_id.'</td>
							<td>'.$agedate.'</td>
							<td style="text-align:center;">'.$years.'</td>
							<td style="text-align:center;">'.$sex.'</td>
							<td style="text-align:center;">';
							
							$pro="SELECT DISTINCT * FROM lab_results WHERE lab_results.client_id='$client_id' AND lab_results.exam_id='11' AND lab_results.date = '$date' ORDER BY lab_results.date ASC";     
        $reta = mysqli_query($link,$pro);
        if(! $reta )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($ro = mysqli_fetch_array($reta, MYSQLI_ASSOC))
                 {
					 $resul=$ro['pos_neg_result']; 
					 $commen=$ro['comment']; 
					
					if($resul=='3')
								{
								echo '<font color="#00CC00">Negatif</font>';	
								}
								elseif($resul=='1')
								{
									echo '<font color="#FF0000">Positif</font>';	
								}
								else
								{
								echo '<font color="#0033FF">'.$commen.'</font>';		
								}
				 }
							
							echo'</td><td style="text-align:center;">';
							
$pro="SELECT DISTINCT * FROM lab_results WHERE lab_results.client_id='$client_id' AND lab_results.exam_id='10' AND lab_results.date = '$date' ORDER BY lab_results.date ASC";     
        $reta = mysqli_query($link,$pro);
        if(! $reta )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($ro = mysqli_fetch_array($reta, MYSQLI_ASSOC))
                 {
					 $resul=$ro['pos_neg_result']; 
					 $commen=$ro['comment']; 
					
					if($resul=='3')
								{
								echo '<font color="#00CC00">Negatif</font>';	
								}
								elseif($resul=='1')
								{
									echo '<font color="#FF0000">Positif</font>';	
								}
								else
								{
								echo '<font color="#0033FF">'.$commen.'</font>';		
								}
				 }
							
							echo'</td><td style="text-align:center;">';
							
$prod="SELECT DISTINCT * FROM lab_results WHERE lab_results.client_id='$client_id' AND lab_results.exam_id='17' AND lab_results.date = '$date' ORDER BY lab_results.date ASC";     
        $retal = mysqli_query($link,$prod);
        if(! $retal )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($rod = mysqli_fetch_array($retal, MYSQLI_ASSOC))
                 {
					 $result=$rod['pos_neg_result']; 
					 $comment=$rod['comment']; 
					
					if($result=='3')
								{
								echo '<font color="#00CC00">Negatif</font>';	
								}
								elseif($result=='1')
								{
									echo '<font color="#FF0000">Positif</font>';	
								}
								else
								{
								echo '<font color="#0033FF">'.$comment.'</font>';		
								}
				 }				 			
							echo'</td><td style="text-align:center;">';
							
							$pro="SELECT DISTINCT * FROM lab_results WHERE lab_results.client_id='$client_id' AND lab_results.exam_id='9' AND lab_results.date = '$date' ORDER BY lab_results.date ASC";     
        $reta = mysqli_query($link,$pro);
        if(! $reta )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($ro = mysqli_fetch_array($reta, MYSQLI_ASSOC))
                 {
					 $resul=$ro['pos_neg_result']; 
					 $commen=$ro['comment']; 
					
					if($resul=='3')
								{
								echo '<font color="#00CC00">Negatif</font>';	
								}
								elseif($resul=='1')
								{
									echo '<font color="#FF0000">Positif</font>';	
								}
								else
								{
								echo '<font color="#0033FF">'.$commen.'</font>';		
								}
				 }							
							echo'</td>
							
							<td style="text-align:center;">';
							$pro="SELECT DISTINCT * FROM lab_results WHERE lab_results.client_id='$client_id' AND lab_results.exam_id='110' AND lab_results.date = '$date' ORDER BY lab_results.date ASC";     
        $reta = mysqli_query($link,$pro);
        if(! $reta )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($ro = mysqli_fetch_array($reta, MYSQLI_ASSOC))
                 {
					 $resul=$ro['pos_neg_result']; 
					 $commen=$ro['comment']; 
					
					if($resul=='3')
								{
								echo '<font color="#00CC00">Negatif</font>';	
								}
								elseif($resul=='1')
								{
									echo '<font color="#FF0000">Positif</font>';	
								}
								else
								{
								echo '<font color="#0033FF">'.$commen.'</font>';		
								}
				 }			
							
							echo'</td>
							<td style="text-align:center;">';
							
							$pro="SELECT DISTINCT * FROM lab_results WHERE lab_results.client_id='$client_id' AND lab_results.exam_id='111' AND lab_results.date = '$date' ORDER BY lab_results.date ASC";     
        $reta = mysqli_query($link,$pro);
        if(! $reta )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($ro = mysqli_fetch_array($reta, MYSQLI_ASSOC))
                 {
					 $resul=$ro['pos_neg_result']; 
					 $commen=$ro['comment']; 
					
					if($resul=='3')
								{
								echo '<font color="#00CC00">Negatif</font>';	
								}
								elseif($resul=='1')
								{
									echo '<font color="#FF0000">Positif</font>';	
								}
								else
								{
								echo '<font color="#0033FF">'.$commen.'</font>';		
								}
				 }			
							
							echo'</td><td style="text-align:center;">';
						$pro="SELECT DISTINCT * FROM lab_results WHERE lab_results.client_id='$client_id' AND lab_results.exam_id='112' AND lab_results.date = '$date' ORDER BY lab_results.date ASC";     
        $reta = mysqli_query($link,$pro);
        if(! $reta )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($ro = mysqli_fetch_array($reta, MYSQLI_ASSOC))
                 {
					 $resul=$ro['pos_neg_result']; 
					 $commen=$ro['comment']; 
					
					if($resul=='3')
								{
								echo '<font color="#00CC00">Negatif</font>';	
								}
								elseif($resul=='1')
								{
									echo '<font color="#FF0000">Positif</font>';	
								}
								else
								{
								echo '<font color="#0033FF">'.$commen.'</font>';		
								}
				 }			
							
							echo'</td><td style="text-align:center;">';
$pro="SELECT DISTINCT * FROM lab_results WHERE lab_results.client_id='$client_id' AND lab_results.exam_id='12' AND lab_results.date = '$date' ORDER BY lab_results.date ASC";     
        $reta = mysqli_query($link,$pro);
        if(! $reta )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($ro = mysqli_fetch_array($reta, MYSQLI_ASSOC))
                 {
					 $resul=$ro['pos_neg_result']; 
					 $commen=$ro['comment']; 
					
					if($resul=='3')
								{
								echo '<font color="#00CC00">Negatif</font>';	
								}
								elseif($resul=='1')
								{
									echo '<font color="#FF0000">Positif</font>';	
								}
								else
								{
								echo '<font color="#0033FF">'.$commen.'</font>';		
								}
				 }
							echo'</td>		
							<td style="text-align:center;">';
							$pro="SELECT DISTINCT * FROM lab_results WHERE lab_results.client_id='$client_id' AND lab_results.exam_id='113' AND lab_results.date = '$date' ORDER BY lab_results.date ASC";     
        $reta = mysqli_query($link,$pro);
        if(! $reta )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($ro = mysqli_fetch_array($reta, MYSQLI_ASSOC))
                 {
					 $resul=$ro['pos_neg_result']; 
					 $commen=$ro['comment']; 
					
					if($resul=='3')
								{
								echo '<font color="#00CC00">Negatif</font>';	
								}
								elseif($resul=='1')
								{
									echo '<font color="#FF0000">Positif</font>';	
								}
								elseif($resul=='2')
								{
								echo '<font color="#0033FF">'.$commen.'</font>';		
								}
								else
								{
								echo '<font color="#FF00FF">'.$resul.'</font>';		
								}
				 }
							echo'</td>
							<td style="text-align:center;">';
							$pro="SELECT DISTINCT * FROM lab_results WHERE lab_results.client_id='$client_id' AND lab_results.exam_id='114' AND lab_results.date = '$date' ORDER BY lab_results.date ASC";     
        $reta = mysqli_query($link,$pro);
        if(! $reta )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($ro = mysqli_fetch_array($reta, MYSQLI_ASSOC))
                 {
					 $resul=$ro['pos_neg_result']; 
					 $commen=$ro['comment']; 
					
					if($resul=='3')
								{
								echo '<font color="#00CC00">Negatif</font>';	
								}
								elseif($resul=='1')
								{
									echo '<font color="#FF0000">Positif</font>';	
								}
								elseif($resul=='2')
								{
								echo '<font color="#0033FF">'.$commen.'</font>';		
								}
								else
								{
								echo '<font color="#FF00FF">'.$resul.'</font>';		
								}
				 }
							echo'</td>
							<td style="text-align:center;">';
							$pro="SELECT DISTINCT * FROM lab_results WHERE lab_results.client_id='$client_id' AND lab_results.exam_id='115' AND lab_results.date = '$date' ORDER BY lab_results.date ASC";     
        $reta = mysqli_query($link,$pro);
        if(! $reta )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($ro = mysqli_fetch_array($reta, MYSQLI_ASSOC))
                 {
					 $resul=$ro['pos_neg_result']; 
					 $commen=$ro['comment']; 
					
					if($resul=='3')
								{
								echo '<font color="#00CC00">Negatif</font>';	
								}
								elseif($resul=='1')
								{
									echo '<font color="#FF0000">Positif</font>';	
								}
								elseif($resul=='2')
								{
								echo '<font color="#0033FF">'.$commen.'</font>';		
								}
								else
								{
								echo '<font color="#FF00FF">'.$resul.'</font>';		
								}
				 }
							echo'</td>';
							echo'<td style="text-align:center;">';
$pro="SELECT DISTINCT * FROM lab_results WHERE lab_results.client_id='$client_id' AND lab_results.exam_id='14' AND lab_results.date = '$date' ORDER BY lab_results.date ASC";     
        $reta = mysqli_query($link,$pro);
        if(! $reta )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($ro = mysqli_fetch_array($reta, MYSQLI_ASSOC))
                 {
					 $resul=$ro['pos_neg_result']; 
					 $commen=$ro['comment']; 
					
					if($resul=='3')
								{
								echo '<font color="#00CC00">Negatif</font>';	
								}
								elseif($resul=='1')
								{
									echo '<font color="#FF0000">Positif</font>';	
								}
								elseif($resul=='2')
								{
								echo '<font color="#0033FF">'.$commen.'</font>';		
								}
								else
								{
								echo '<font color="#FF00FF">'.$resul.'</font>';		
								}
				 }
							echo'</td>					
						  </tr>';
				 }           
				 }
   ?>   
  </table>
</body>
</html>