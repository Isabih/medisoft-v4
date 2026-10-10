<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
 <script type="text/javascript" language="javascript">
   function getVote1(int) {
  if (window.XMLHttpRequest) {
    // code for IE7+, Firefox, Chrome, Opera, Safari
    xmlhttp=new XMLHttpRequest();
  } else {  // code for IE6, IE5
    xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
  }
  xmlhttp.onreadystatechange=function() {
    if (xmlhttp.readyState==4 && xmlhttp.status==200) {
      document.getElementById("poll1").innerHTML=xmlhttp.responseText;
    }
  }
  xmlhttp.open("GET","datedetails.php?date="+int,true);
  xmlhttp.send();
}

function stringleng(inputtxt)
{ 
		var field = inputtxt.value; 

		if(isNaN(field))
			{ 
			alert("Please Enter a valid date !");

			return false;
			document.form1.date.focus() ;
			}
}

</script>
</head>

<body>
<?php

error_reporting(E_ERROR | E_PARSE);


					   
$code=$_REQUEST['client'];
echo'<table width="0" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
                            <tr bgcolor="#CCCCCC" >
                         <td>BENEFICARY</td>
						 				
                          <td>INSURANCE CODE </td>
                           <td colspan="">CAT</td>
						   <td colspan="">CHEF DE F.</td>
						   <td colspan="">AGE</td>
						   <td colspan="">SEXE</td>
						   <td colspan="">SECTION</td>
						   <td colspan="">DISTRICT</td>
						   
						   </tr>
						   
						   ';
$i=0;
$defper = "SELECT * FROM cbhi WHERE code='$code' OR nid='$code' ";
        $retvalper = mysqli_query($link,$defper);
        if(! $retvalper )
           {
               die('Could not get data: ' . mysqli_error($link));
            }    
          
           
         while($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC))
                 {
				    $id=$defrowper['musa_id'];
					$code=$defrowper['code'];
					$name=$defrowper['name'];
					$type=$defrowper['type'];
					$sex= $defrowper['sex'];
					$dob= $defrowper['dob'];
					$cat= $defrowper['cat'];
					$section= $defrowper['section'];
					$district= $defrowper['district'];
					
					 
					 
					  if ($type=='B')
					 
					    {
							$chef=$name;
							//$adherent="".$fname= $defrowper['fname']." ".$lname= $defrowper['lname']."";
						}
					 
									
						
					
				
        
					 $i++;
					 
					 
					 if ($i%2==0)
					   echo'<tr bgcolor="#D9FFD9">';
					
					 else
					  echo'<tr>';	   
				   echo'<td>'.$name.'</td>';
				   echo'<td>'.$code.'</td>';
				   echo'<td>'.$cat.'</td>';
				    if ($type=='B')
					 
					    {
				   echo'<td>Lui-meme</td>';
						}
					else
					 {
				   echo'<td>'.$chef.'</td>';
						}
					
				   echo'<td>'.$dob.'</td>';
				   echo'<td>'.$sex.'</td>';
				   echo'<td>'.$section.'</td>';	   
			       echo'<td>'.$district.'
				   <form action="consultation.php" method="post" target="_parent" name="form1" >
				   
				   
				   
				   
				   </td>';	   
					echo'<td><input type="text" name="date" size="8" value="'.date('Y-m-d').'"  autofocus="autofocus"/></td>
					<input type="hidden" name="district" value="'.$district.'">
					<input type="hidden" name="section" value="'.$section.'">
					<input type="hidden" name="insurance_code" value="'.$code.'">
					<input type="hidden" name="famille" value="'.$code.'">
					<input type="hidden" name="categorie" value="'.$cat.'">
					<input type="hidden" name="beneficiary" value="'.$name.'">
					<input type="hidden" name="age" value="'.$dob.'">
					<input type="hidden" name="sex" value="'.$sex.'">
					<input type="hidden" name="chef" value="'.$chef.'">
					<input type="hidden" name="insurance" value="MUSA" />
					
					
					';
				   echo' <td><button class="button" ><span>Ok </span></button><div id="poll1"></div> </form></td>';	   
						   
						   
						   
						   
						   
				 echo'</tr>';
   
				   
				        
						   
						
										  
	             }
		 echo'</table>';

echo'
		<form action="find-new.php" method="post">
		<input type="hidden" name="client2" value="'.$code.'">
		<button class="button" ><span>Other family members </span></button>
		</form>
		
		
		';	

?>
</body>
</html>