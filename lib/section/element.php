<?php
function plaintes($date, $code, $ind_id, $service)
{
	include(__DIR__ . '/../link.php');

	echo ' <textarea class="form-control" style="position:relative;top:10px;width:100%;height:2px;border-color:indigo;" col="3" rows="1" id="pcm' . $ind_id . '" name="' . $ind_id . '" value="' . $ind_id . '" placeholder="Plaintes....." onchange="checkthis(this.type,' . date('Ymd', strtotime($date)) . ',this.value,this.name,' . $code . ',true,' . $service . ')">';
	$select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=$ind_id AND service=$service";
	$retval_select = mysqli_query($link, $select);
	if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
		while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
			echo $rowselect['comment'];
		}
	}
	// echo'--' . $ind_id . '--' .$service;
	echo '</textarea>';
}
