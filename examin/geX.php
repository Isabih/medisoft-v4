<!DOCTYPE html
    PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Untitled Document</title>
</head>
<?php 
  $product = "SELECT act_id,act FROM acts WHERE act='$choice'";   
        $retvalx = mysqli_query($link,$product);
        if(! $retvalx )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($rowx = mysqli_fetch_array($retvalx, MYSQLI_ASSOC))
                 {
					echo $exam_id = $rowx['act_id'];
					 $exam=$rowx['act'];
				 }
  ?>

<body>
    <h2><?php echo strtoupper($exam)?> REPORT OF THE <u><i><?php echo date('dS-m-Y',strtotime($date1))?></i></u> TO THE
        <u><i><?php echo date('dS-m-Y',strtotime($date2))?></i></u></h2>
    <table style="font-size:13px; border-collapse: collapse;" width="0" border="1" bordercolor="#999999" cellspacing="0"
        cellpadding="0">
        <tr bgcolor="#CCCCCC">
            <td></td>
            <td colspan="3"><strong>
                    <center>N<sup><u>o</u></sup></center>
                </strong></td>
            <td><strong>
                    <center>Names</center>
                </strong></td>
            <td><strong>Age</strong></td>
            <td><strong>Sex</strong></td>
            <td><strong>District</strong></td>
            <td><strong>Sector</strong></td>
            <td><strong>Reg N<sup><u>o</u></sup></strong></td>
            <td><strong>Time</strong></td>
            <td><strong>Init. Lab</strong></td>
            <td><strong>Clinician (consultant)</strong></td>
        </tr>
        <tr bgcolor="#EFEFEF">
            <td></td>
            <td><strong>Ann</strong></td>
            <td><strong>Mens</strong></td>
            <td><strong>Jr</strong></td>
            <td colspan="9"></td>
        </tr>
        <?php     	
	//$i=0;
	$ja=1;$fe=1;$ma=1;$ap=1;$may=1;$jun=1;$jul=1;$aug=1;$sep=1;$oct=1;$nov=1;$dec=1;
	$ja1=1;$fe1=1;$ma1=1;$ap1=1;$may1=1;$jun1=1;$jul1=1;$aug1=1;$sep1=1;$oct1=1;$nov1=1;$dec1=1;	
	$ja2=1;$fe2=1;$ma2=1;$ap2=1;$may2=1;$jun2=1;$jul2=1;$aug2=1;$sep2=1;$oct2=1;$nov2=1;$dec2=1;
	$ja3=1;$fe3=1;$ma3=1;$ap3=1;$may3=1;$jun3=1;$jul3=1;$aug3=1;$sep3=1;$oct3=1;$nov3=1;$dec3=1;
	
	$a=1;$b=1;$c=1;$d=1;$e=1;		
	
	$ya1=date('Y',strtotime($date1));
	$ya2=date('Y',strtotime($date2));
	
	 $prod="SELECT DISTINCT DATE_FORMAT(lab_results.date,'%Y') AS date FROM lab_results,patients WHERE patients.patient_id=lab_results.client_id AND lab_results.exam_id='$exam_id' AND DATE_FORMAT(lab_results.date,'%Y') BETWEEN '$ya1' AND '$ya2' ORDER BY lab_results.date ASC";     
        $ret = mysqli_query($link,$prod);
        if(! $ret )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($ro = mysqli_fetch_array($ret, MYSQLI_ASSOC))
                 {						
				 $datx=$ro['date'];
				 echo '<tr><td>'.$datx.'</td></tr>';		 
	$i=0;
$products="SELECT lab_results.exam_id,lab_results.client_id,lab_results.date,beneficiary,sex,age,lab_tech,test_id FROM lab_results,patients WHERE patients.patient_id=lab_results.client_id AND lab_results.exam_id='$exam_id' AND DATE_FORMAT(lab_results.date,'%Y') ='$datx' ORDER BY lab_results.date ASC";
        $retval = mysqli_query($link,$products);
        if(! $retval )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                       
         while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                 {					 
					$client_id=$row['patient_id'];
					$date=$row['date'];
					$age=$row['age'];
					$benef=$row['beneficiary'];
					$sex=$row['sex'];
					$lab_tech=$row['lab_tech'];
					$test_id=$row['test_id'];					
					$period=date('F',strtotime($date));
					$year=date('Y',strtotime($date));
					$day=date('d',strtotime($date));
						$i++;
						echo'<tr bgcolor="#FFF"> 
			   		        <td>&nbsp;</td>
							<td>'.$i.'</td>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
							<td>&nbsp;</td>
							</tr>';																					
				 }							
				 }   
				         						 
   ?>
    </table>
</body>

</html>