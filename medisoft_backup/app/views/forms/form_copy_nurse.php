<?php
// app/views/forms/form_copy_nurse.php
include 'form_copy_nurse_backend.php';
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