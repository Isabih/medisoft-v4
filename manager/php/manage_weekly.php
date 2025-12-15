<?php

function hc($link)
{
	$address = mysqli_query($link, "SELECT *  FROM address ");
	if (!$address) {
		die('Could not get data: ' . mysqli_error($link));
	}
	while ($rowaddress = mysqli_fetch_array($address, MYSQLI_ASSOC)) {
		$hc = $rowaddress['hc'];
		return $hc;
	}
}

function select_diagnosis($from, $to, $age, $diagno)
{
	global $link;
	$sql = mysqli_query($link, "SELECT COUNT(diag_id) AS diag_id FROM diag_client,patients WHERE patients.patient_id=diag_client.client_id AND diag_id='$diagno' AND diag_client.date  BETWEEN '$from' AND '$to'");
	while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
		$q = $row['diag_id'];
		return $q;
	}
}
