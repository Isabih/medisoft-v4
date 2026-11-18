<?php function period($link,$form_action){?>
<form action="<?=$form_action?>" method="POST" target="_blank">
		<table width="0" bgcolor="#CCCCCC" border="0" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
			<tr>
				<td>MONTH:&nbsp;&nbsp;&nbsp;</td>
				<td><select name='period'>
					<?php
						$med = "SELECT DISTINCT period FROM orders ORDER BY date DESC"; // get the date 
						$retval = mysqli_query($link, $med);
						if (!$retval) {
							die('Could not get data1: ' . mysqli_error($link));
						}
						while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
							echo '<option value="' . $row['period'] . '">' . $row['period'] . '</option>';
						}
					?>
				</select></td>
				<td><button class="button"><span>Go </span></button>&nbsp;&nbsp;</td>
			</tr>
		</table>
	</form>
	<hr />
  <?php } ?>
  
<!-- display results -->

