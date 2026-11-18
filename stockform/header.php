<?php
$med1 = "SELECT *  FROM address ";
$retvalmed1 = mysqli_query($link, $med1);
if (!$retvalmed1) {
	die('Could not get data: ' . mysqli_error($link));
}
while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
	$ds = $rowmed1['district'];
	$hc = $rowmed1['hc'];
}
?>
REPUBLIC OF RWANDA <br />
<img src="../republic.PNG" /><br />
MINISTRY OF HEALTH<br />
<?php echo strtoupper($ds); ?> DISTRICT<br />
<?php echo strtoupper($hc); ?> HC<br />

<?php
function address()
{
	global $link;
?>
	<table cellspacing="0" style="border-collapse:collapse; width:100%;" border="1" cellpadding="0">
		<tr>
			<?php
			$med1 = "SELECT *  FROM address ";
			$retvalmed1 = mysqli_query($link, $med1);
			if (!$retvalmed1) {
				die('Could not get data: ' . mysqli_error($link));
			}
			while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
				$pv = $rowmed1['province'];
				$ds = $rowmed1['district'];
				$hc = $rowmed1['hc'];
			}
			?>
			<th colspan="15" style="height:24px;">Province</th>
			<th>&nbsp;<?php echo strtoupper($pv); ?></th>
		</tr>
		<tr>
			<th colspan="15" style="height:24px;">District</th>
			<th>&nbsp;<?php echo strtoupper($ds); ?></th>
		</tr>
		<tr>
			<th colspan="15" style="height:24px;">Facility name</th>
			<th colspan="5">&nbsp;<?php echo strtoupper($hc); ?> HC</th>
		</tr>
	</table>
<?php
}
?>