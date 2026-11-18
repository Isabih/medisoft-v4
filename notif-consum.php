<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<meta http-equiv="refresh" content="3" />
	<title>Untitled Document</title>
	<style>
		.blink {
			animation: blinkingText 1.2s infinite;
		}

		@keyframes blinkingText {
			0% {
				background-color: #ff0;
			}

			49% {
				background-color: #ff0;
			}

			60% {
				background-color: transparent;
			}

			99% {
				background-color: transparent;
			}

			100% {
				background-color: #ff0;
			}
		}
	</style>
</head>

<body>
	<!--<center>
<img src="img/no.png" width="50" height="50" />
<h1 style="color:red;">Access denied</h1>
</center>-->
	<?php
	include(__DIR__ . '/link.php');
	$i = 0;
	$per = "SELECT DISTINCT req_number,comment, date, fullname  FROM req_code_consum, internal, users WHERE req_code_consum.facility_id=internal.Service_id AND req_code_consum.user_id=users.id AND req_code_consum.confirmed=0 ORDER BY req_code_consum.req_number DESC LIMIT 500";
	$retvalper = mysqli_query($link, $per);
	if (! $retvalper) {
		die('Could not get data: ' . mysqli_error($link));
	}
	if (mysqli_num_rows($retvalper) > 0) {
		echo '<span class="blink" style="position:absolute; left: 1px; top: 2px; border-radius:60%; ">';
		echo 'New';
		echo '</span>';
	}
	?>
</body>

</html>