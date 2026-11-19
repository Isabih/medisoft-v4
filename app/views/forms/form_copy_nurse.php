<?php
// app/views/forms/form_copy_nurse.php
// $date = $_GET['date'] ?? null;
include '../../../link.php';
include 'form_copy_nurse_backend.php';
$id = (string) (int) ($_GET['client_id'] ?? 0);   // 2 Nov 2026: a number only; the query below is prepared ($date is checked in form_copy_nurse_backend.php)
$result = null;
$stmt = @mysqli_prepare($link, "
    SELECT it.transfer_reason, s.service AS from_service, t.service AS to_service
    FROM internal_transfers it
    LEFT JOIN services s ON it.from_service_id = s.id
    LEFT JOIN services t ON it.to_service_id = t.id
    WHERE it.client_id = ? AND it.transfer_date = ?
    ORDER BY it.created_at DESC, it.id DESC LIMIT 1
");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'ss', $id, $date);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $result = $res ? mysqli_fetch_array($res, MYSQLI_ASSOC) : null;
    mysqli_stmt_close($stmt);
}
$transfer = $result['from_service'] ?? 'Unknown';
$reason = $result['transfer_reason'] ?? 'Unknown';
$to_service = $result['to_service'] ?? 'Unknown';
// mysqli_stmt_close($stmt);
?>
<!DOCTYPE html
	PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">


<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<link rel="shortcut icon" href="../../../img//favicon.ico" type="image/x-icon" />
	<link href="../../../dist/css/style.min.css" rel="stylesheet">
	<script type="text/javascript" src="../../../highslide/highslide-with-html.js"></script>
	<link rel="stylesheet" type="text/css" href="../../../highslide/highslide.css" />
	<link rel="stylesheet" href="../../../css/forms.css">
	<script type="text/javascript">
		hs.graphicsDir = '../../../highslide/graphics/';
		hs.outlineType = 'rounded-white';
		hs.wrapperClassName = 'draggable-header';
	</script>
</head>

<body style="background-color:#666;">
	<div class="container" style="background-color:#FFF;">
		<?php
		include 'title_form_copy.php';
		include 'patient_informations.php';
		include 'medical_care_received.php';
		include 'medical_orders.php';
		?>
	</div>
</body>

</html>

<script type="text/javascript">
	let a = document.getElementById('sign')
	let b = document.getElementById('nosign')
	let c = document.getElementById('signature')

	window.print();
	window.addEventListener('beforeprint', (event) => {
		if (a) {
			a.style.display = 'none'
			c.style.display = 'block'
		}
	});

	window.addEventListener('afterprint', (event) => {
		if (a) {
			a.style.display = 'block'
			c.style.display = 'none'
		}
	});
</script>