<?php

function tbl()
{
	?>
	<table style="font-size:13px; border-collapse: collapse;" width="0" border="1" cellspacing="0" cellpadding="0">
		<?php
}

function tr_head($colspan, $name)
{
	?>
		<tr bgcolor="#000000" style="color:white; font-size:x-large;">
			<th align="left" valign="middle" colspan="<?= $colspan ?>"> <?= $name ?> </th>
		</tr>
		<?php
}

function four_td_title($name)
{
	?>
		<tr bgcolor="#E5E5E5">
			<th scope="col" colspan="4" align="left" valign="middle"><?= $name; ?></th>
		</tr>
		<?php
}

function four_td($name, $hc, $year, $td4, $width, $mon, $did)
{

	?>
		<tr>
			<td><?= $name; ?></td>
			<td align='left' valign='middle' width="<?= $width; ?>"><?= '<b>' . strtoupper($hc) . '</b>'; ?></td>
			<td align='left' valign='middle' width="<?= $width; ?>"><?= $year; ?></td>
			<td align='center' valign='middle' width="120"><?= $td4 ?></td>
		</tr>
		<?php
}
function five_td_title($name)
{
	?>
		<tr bgcolor="#E5E5E5">
			<th scope="col" colspan="4" align="left" valign="middle"><?= $name; ?></th>
		</tr>
		<?php
}

function five_td($name, $td5,  $td6, $td7, $td8,$width, $mon, $did)
{

	?>
		<tr>
			<td><?= $name; ?></td>
			<td align='center' valign='middle' width="120"><?= $td5 ?></td>
			<td align='center' valign='middle' width="120"><?= $td6 ?></td>
			<td align='center' valign='middle' width="120"><?= $td7 ?></td>
			<td align='center' valign='middle' width="120"><?= $td8 ?></td>
		</tr>
		<?php
}

function td_Female_Male($male, $female)
{

	?>
		<td align='center' valign='middle'><?= $male ?></td>
		<td align='center' valign='middle'><?= $female ?></td>
		<?php
}

function td_Female_Male_newcases($mon, $sign, $age)
{
	$m2 = count_cases($mon, 'M', $sign, $age, 'evaluations_old', 'indicator_id', 2);
	$m214 = count_cases($mon, 'M', $sign, $age, 'evaluations', 'pcmid', 214);
	$mr220 = count_cases($mon, 'M', $sign, $age, 'evaluations_red', 'pcmid', 220);
	$my220 = count_cases($mon, 'M', $sign, $age, 'evaluations_yellow', 'pcmid', 220);
	$less_5_m = $m2 + $m214 + $mr220 + $my220;
	$f2 = count_cases($mon, 'F', $sign, $age, 'evaluations_old', 'indicator_id', 2);
	$f214 = count_cases($mon, 'F', $sign, $age, 'evaluations', 'pcmid', 214);
	$fr220 = count_cases($mon, 'F', $sign, $age, 'evaluations_red', 'pcmid', 220);
	$fy220 = count_cases($mon, 'F', $sign, $age, 'evaluations_yellow', 'pcmid', 220);
	$less_5_f = $f2 + $f214 + $fy220 + $fr220;

	?>
		<td align='center' valign='middle'><?= $less_5_m ?></td>
		<td align='center' valign='middle'><?= $less_5_f ?></td>
		<?php
}

function td_Female_Male_oldcases($mon, $sign, $age)
{
	$m3 = count_cases($mon, 'M', $sign, $age, 'evaluations_old', 'indicator_id', 3);
	$m213 = count_cases($mon, 'M', $sign, $age, 'evaluations', 'pcmid', 213);
	$mr221 = count_cases($mon, 'M', $sign, $age, 'evaluations_red', 'pcmid', 221);
	$my221 = count_cases($mon, 'M', $sign, $age, 'evaluations_yellow', 'pcmid', 221);
	$less_5_m = $m3 + $m213 + $mr221 + $my221;
	$f3 = count_cases($mon, 'F', $sign, $age, 'evaluations_old', 'indicator_id', 3);
	$f213 = count_cases($mon, 'F', $sign, $age, 'evaluations', 'pcmid', 213);
	$fr221 = count_cases($mon, 'F', $sign, $age, 'evaluations_red', 'pcmid', 221);
	$fy221 = count_cases($mon, 'F', $sign, $age, 'evaluations_yellow', 'pcmid', 221);
	$less_5_f = $f3 + $f213 + $fy221 + $fr221;

	?>
		<td align='center' valign='middle'><?= $less_5_m ?></td>
		<td align='center' valign='middle'><?= $less_5_f ?></td>
		<?php
}

function nine_td_title($name)
{
	?>
		<tr bgcolor="#E5E5E5">
			<th scope="col" colspan="12" align="left" valign="middle"><?= $name; ?></th>
		</tr>
		<?php
}

function nine_td($name, $td1, $td2, $td3, $td4, $td5, $td6, $td7, $mon, $did)
{

	?>
		<tr>
			<td><?= $name; ?></td>
			<td align='center' valign='middle' width="120"><?= $td1 ?></td>
			<td align='center' valign='middle' width="120"><?= $td2 ?></td>
			<td align='center' valign='middle' width="120"><?= $td3 ?></td>
			<td align='center' valign='middle' width="120"><?= $td4 ?></td>
			<td align='center' valign='middle' width="120"><?= $td5 ?></td>
			<td align='center' valign='middle' width="120"><?= $td6 ?></td>
			<td align='center' valign='middle' width="120"><?= $td7 ?></td>
			
		</tr>
		<?php
}

function four2_td($name, $td1, $td2, $td3, $td4, $mon, $did)
{

	?>
		<tr>
			<td><?= $name; ?></td>
			<td align='center' valign='middle' width="120"><?= $td1 ?></td>
			<td align='center' valign='middle' width="120"><?= $td2 ?></td>
			<td align='center' valign='middle' width="120"><?= $td3 ?></td>
			<td align='center' valign='middle' width="120"><?= $td4 ?></td>
			
		</tr>
		<?php
}

function thirteen_td_title($name)
{
	?>
		<tr bgcolor="#E5E5E5">
			<th scope="col" colspan="12" align="left" valign="middle"><?= $name; ?></th>
		</tr>
		<?php
}

function thirteen_td($name, $cbhi, $rama, $mmi, $ur, $radiant, $oldmutual, $sanlam, $britam, $edencare,$otherinsurance,$noninsured,$mon, $did)
{

	?>
		<tr>
			<td><?= $name; ?></td>
			<td align='center' valign='middle' width="120"><?= $cbhi ?></td>
			<td align='center' valign='middle' width="120"><?= $rama ?></td>
			<td align='center' valign='middle' width="120"><?= $mmi ?></td>
			<td align='center' valign='middle' width="120"><?= $ur ?></td>
			<td align='center' valign='middle' width="120"><?= $radiant ?></td>
			<td align='center' valign='middle' width="120"><?= $oldmutual ?></td>
			<td align='center' valign='middle' width="120"><?= $sanlam ?></td>
			<td align='center' valign='middle' width="120"><?= $britam ?></td>
			<td align='center' valign='middle' width="120"><?= $edencare ?></td>
			<td align='center' valign='middle' width="120"><?= $otherinsurance ?></td>
			<td align='center' valign='middle' width="120"><?= $noninsured ?></td>
			
		</tr>
		<?php
}

function xi_labo_head($result,$tot)
{
?>
	<tr>
		<td colspan="3">&nbsp;</td>
		<td colspan="4"><?= $result?></td>
		<td colspan="3"><?= $tot?></td>
	</tr>
<?php
}

function xi_labo_title($exam,$pos,$neg,$underage,$overfive,$tot)
{
?>
	<tr>
		<td colspan="3"><?= $exam?></td>
		<td colspan="3"><?= $pos?></td>
		<td colspan=""><?= $neg?></td>
		<td colspan=""><?= $underage?></td>
		<td colspan=""><?= $overfive?></td>
		<td colspan=""><?= $tot?></td>

	</tr>
<?php
}

function xi_labo_exam($name,$pos,$neg,$underage,$overfive,$tot, $mon, $did)
{
?>
	<tr>
		<td colspan="3"><?= $name?></td>
		<td colspan="3"><?= $pos?></td>
		<td colspan=""><?= $neg?></td>
		<td colspan=""><?= $underage?></td>
		<td colspan=""><?= $overfive?></td>
		<td colspan=""><?= $tot?></td>

	</tr>
<?php
}

function xi_labo_stool_title($name, $pos, $neg, $underage, $overfive, $tot, $mon, $did)
{
?>
	<tr>
		<td colspan="3"><?= $name ?></td>
		<td colspan="3"><?= $pos ?></td>
		<td colspan=""><?= $neg ?></td>
		<td colspan="3"><?= $underage ?></td>
	</tr>
<?php
}

function xi_labo_stool($name, $pos,$zefo, $fivefi, $above, $neg, $underage, $overfive, $tot, $mon, $did)
{
?>
	<tr>
		<?php if(!empty($name)){?>
		<td colspan="2" rowspan="7"><?= $name ?></td>
		<td colspan=""></td>
		<td colspan="3"><?= $pos ?></td>
		<td colspan=""><?= $neg ?></td>
		<td colspan="3"><?= $underage ?></td>

		<?php }elseif($zefo == 'no'){
			xi_labo_stool_nonage($name, $pos, $zefo, $fivefi, $above, $neg, $underage, $overfive, $tot, $mon, $did);
		}else{
			xi_labo_stool_age($name, $pos, $zefo, $fivefi, $above, $neg, $underage, $overfive, $tot, $mon, $did);
		}
		?>
	</tr>
<?php
}

function xi_labo_stool_nonage($name, $pos, $zefo, $fivefi, $above, $neg, $underage, $overfive, $tot, $mon, $did)
{
?>
	<!-- <tr> -->
		<td colspan="3"><?= $pos ?></td>
		<td colspan=""><?= $neg ?></td>
		<td colspan="3"><?= $underage ?></td>
	<!-- </tr> -->
<?php
}

function xi_labo_stool_age($name, $pos, $zefo, $fivefi, $above, $neg, $underage, $overfive, $tot, $mon, $did)
{
?>
	<!-- <tr> -->
		<td colspan=""><?= $pos ?></td>
		<td colspan=""><?= $zefo ?></td>
		<td colspan=""><?= $fivefi ?></td>
		<td colspan=""><?= $above ?></td>
		<td colspan=""><?= $neg ?></td>
		<td colspan="3"><?= $underage ?></td>
	<!-- </tr> -->
<?php
}