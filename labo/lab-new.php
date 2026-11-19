<center>
	<table width="100%" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0" class="text-dark">
		<tr bgcolor="#CCCCCC"><th colspan="6" style="font-size:20px;text-align:center">Results</th></tr>
		<tr bgcolor="skyblue">	  
			<th scope="col">No</th>
			<th scope="col">Examens</th>
			<th scope="col">Results</th>    
			<th scope="col">Comments</th>
			<th scope="col">Nurse</th>
			<th scope="col">Confirm</th>    
		</tr>  
		<?php
			error_reporting(1|0);
			$lab=0;
			$i=0;
			$lab_not=0;//lab not covered by the insurance 
			$total=0;
			if (!empty($id))
			{
				$products = "SELECT DISTINCT item,act_id,act,orders.insured,service,unityp,user FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='laboratoire' AND orders.date='$date' AND orders.done=0 ORDER BY item";
				$retval = mysqli_query($link,$products);
				if(! $retval )
				{  die('Could not get data: ' . mysqli_error($link));   }                         
				while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
				{				
					$i++;
					if ($row['insured']=='1')
					$lab+=$row['unityp'];//calculation for insured services 
					else
					$lab_not+=$row['unityp'];//calculation for not insured services 
					$type='laboratoire';
					$unitp=$row['unityp'];
					$items=$row['item'];
					$acts=$row['act_id'];
					$service=$row['service'];
					$nurse=$row['user'];
					
					echo'<form action="lab.php" method="post">';
					if ($i%2==0)
					echo '<tr style="font-size:15px;" bgcolor="#D9FFD9" id="confirm">';
					else
					echo '<tr style="font-size:15px;" bgcolor="#FFF" id="confirm">'; 
					echo '<td><center>'.$i.'</center></td>';
					echo '<td width="200">'.$row['act'].'</td>';								
					echo'<input type="hidden" name="service" value="'.$row['service'].'">';
					echo'<input type="hidden" name="item" value="'.$row['item'].'">';
					echo'<input type="hidden" name="exam_id" value="'.$row['act_id'].'">';
					echo'<input type="hidden" name="date" value="'.$date.'">';
					echo'<input type="hidden" name="id" value="'.$id.'">';		
					if($items=='14')
					{
						echo'<td><select name="pos_neg_result" class="form-control form-control-sm" required>
						<option value=""></option>
						<option value="A-">A-&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</option>
						<option value="A+">A+</option>
						<option value="B-">B-</option>				
						<option value="B+">B+</option>
						<option value="AB-">AB-</option>				
						<option value="AB+">AB+</option>
						<option value="O-">O-</option>				
						<option value="O+">O+</option>				
						<option value="2">Others</option>';				
					}
					else
					{
						echo'<td><select name="pos_neg_result" class="form-control form-control-sm" required>
						<option value=""></option>
						<option value="1">Positif</option>
						<option value="3">Negatif</option>
						<option value="2">Others</option>										
						<option value="4">Not Done</option>										
						</select></td>';
					}
					
					echo'<td><input type="text" name="comment" class="form-control form-control-sm"/></td>';
					$select_query = "SELECT * FROM users WHERE id=$nurse";
					$select_query_run = mysqli_query($link,$select_query);
					if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link)); }
					while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))
					{ $fullname=$row['fullname']; }		
					echo'<td><input style="border:0px;width:120px;padding:0px;background-color:#FFF;" type="text" name="exam" value="'.$fullname.'""/></td>';				
					echo'<td><input type="submit" name="confirm" value="Confirm" class="button"></td>';		
					echo'</form>';		
					echo	'</tr>';				
				}
				$total+=$lab;				  
			}	  
		?>
	</table>
</center>
<script src="../jquery.js" type="text/javascript"></script>
<script>
	$(document).ready(function(){
		$('.button').click(function(){
			$('#confirm').hide();			
		});
	});
</script>