<?php

// I. Identification / Identification

function hc()
{
	global $link;
	$address = mysqli_query($link, "SELECT *  FROM address ");
	if (!$address) {
		die('Could not get data: ' . mysqli_error($link));
	}
	while ($rowaddress = mysqli_fetch_array($address, MYSQLI_ASSOC)) {
		$hc = $rowaddress['hc'];
		return $hc;
	}
}

function ds()
{
	global $link;
	$address = mysqli_query($link, "SELECT *  FROM address ");
	if (!$address) {
		die('Could not get data: ' . mysqli_error($link));
	}
	while ($rowaddress = mysqli_fetch_array($address, MYSQLI_ASSOC)) {
		$ds = $rowaddress['district'];
		return $ds;
	}
}

function titulaire($incharge)
{
	global $link;
	$select_query = "SELECT * FROM users WHERE post='$incharge'";
	$select_query_run = mysqli_query($link, $select_query);
	if (!$select_query_run) {
		die('Error in the SELECT query' . mysqli_error($link));
	}
	while ($row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC)) {
		$user_id = $row['id'];
		$fullname = $row['fullname'];
		$post = $row['post'];
		$username = $row['username'];
		$password = $row['password'];
		$levels = $row['levels'];

		return $fullname;
	}
}