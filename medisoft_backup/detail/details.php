<!DOCTYPE html>
<html lang="en">
<?php
session_start();
if (!$_SESSION['name']) {
	header("Location: ../login.php");
	exit;
}
////////////////////////
$idletime = 900;
if (isset($_SESSION['timeout'])) {
	$session_life = time() - $_SESSION['timeout'];
	if ($session_life > $idletime) {
		header("Location: ../logout.php");
	}
}
$_SESSION['timeout'] = time();
/////////////////////
$service1 = $_GET['service'] ?? $_GET['service_id'] ?? 1;
$date = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
$code = isset($_GET['client_id']) ? trim($_GET['client_id']) : 1;
$cat = isset($_GET['categorie']) ? trim($_GET['categorie']) : 1;
include __DIR__ . '/../link.php';
include __DIR__ . '/../link_base_url.php';
include_once(__DIR__ . '/../app/api/get_one_client_info.php');

$client = getClientInfo($code);
$service_name = htmlspecialchars($client['service']);
$service2 = $client['service'] ?? $client['service_id'];

$services = getClientService($code, $date);
$service = $service1 ? $service1 : $service2;
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.5/dist/signature_pad.umd.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="css/style.css">
    <link href="css/bill.css" rel="stylesheet" type="text/css" />
    <script src="../docs/js/signature_pad.umd.js"></script>
    <script src="../app/views/js/manage_consult.js"></script>
    <title>Medisoft Reception</title>

    <style>
    body {
        margin: 0;
        padding: 0;
        background-image: url('../img/31.jpg');
        background-size: cover;
        background-attachment: fixed;
        font-family: 'Arial', sans-serif;
    }

    .blinking {
        animation: blinker 1s linear infinite;
    }

    @keyframes blinker {
        50% {
            opacity: 0;
        }
    }
    </style>

    <script>
    const base_url = "<?= BASE_URL ?>";
    </script>
</head>

<body>
    <div class="container-fluid">
        <div class="card-body" style="background-color: #EFEFEF;">
            <?php
			require_once __DIR__ . '/sections/navbar.php';

			$dette = patient_dette($date, $code);
			if ($dette > 0) {
				$dette_color = '#ff0000';
			} else {
				$dette_color = '#6be3e9';
			}
			?>
            <div class="row">
                <div class="col-md-12 rounded" style="background-color:<?= $dette_color ?> ;">
                    <div class="row h6 bg-light m-2 border border-light p-2 rounded">
                        <?php
						require_once __DIR__ . '/sections/patient.php';
						$period = date('F-Y', strtotime($date));
						include_once(__DIR__ . '/../app/logics/check_if_paid.php');
						if ($dette > 0) {
							echo '<span class="text-danger h2">This patient has debt not paid: <strong>' . $dette . ' Frw</strong></span>';
						} else {
							echo '';
						}
						?>
                    </div>
                </div>
                <div class="col-md-12 my-2 bg-white shadow-sm rounded border border-secondary">
                    <div class="row">
                        <div class="col-md-4">
                            <?php
							if (isset($services['error'])) {
								echo '<span class="error">' . $services['error'] . '</span>';
							} else {
								foreach ($services as $serviceRow) {
									echo '<span class="p-2 h5 m-2 shadow-sm" style="background-color: salmon; border-radius: 0px 10px 0px 10px;">' . strtoupper(htmlspecialchars($serviceRow['service'])) . '</span>';
								}
							}
							// echo '<span  class="p-2 h5 m-2 shadow-sm" style="background-color: salmon; border-radius: 0px 10px 0px 10px; ">' . strtoupper($service_list) . '</span>';
							?>
                        </div>
                        <div class="col-md-8 d-flex align-items-center justify-content-end gap-3 rounded">
                            <!-- <div id="result" class="mt-1"></div> -->
                            <?php if ($insu == "MUSA"): ?>

                            <!-- tm musa -->
                            <input type="text" name="code" value="<?= $code ?>" id="clientId" hidden>
                            <input type="text" name="insu" value="<?= $insu ?>" id="insu" hidden>
                            <input type="text" name="date" value="<?= $date ?>" id="clientDate" hidden>
                            <input type="text" name="service" value="<?= $_GET['service'] ?>" id="service" hidden>
                            <input type="text" name="cat" value="<?= $cat ?>" id="cat" hidden>
                            <input type="text" name="user" value="<?= $use_id ?>" id="userId" hidden>
                            <input type="text" name="type" value="TM" id="tm_type" hidden>
                            <input type="text" name="unityp" value="200" id="unityp" hidden>
                            <input type="text" name="period" value="<?= $period ?>" id="period" hidden>
                            <input type="text" name="status" value="finished" id="status" hidden>
                            <input type="text" name="insured" value="1" id="insured" hidden>
                            <input type="text" name="voucher_no" value="0" id="voucher_no" hidden>
                            <input type="text" name="quantity" value="1" id="quantity" hidden>
                            <input type="text" name="tm_item" value="TM-<?= $insu ?>" id="tm_item" hidden>

                            <?php
								if ($cat == 1) {
									echo '<button id="musaBtnTm" type="submit" name="tm-musa" class="btn btn-primary text-dark m-2" style="background: salmon;" disabled>TICKET MODERATEUR ( TM-MUSA )</button>';
								} else {
									echo '<button id="musaBtnTm" type="submit" name="tm-musa" class="btn btn-primary text-dark m-2" style="background: salmon;">TICKET MODERATEUR ( TM-MUSA )</button>';
									echo '<div id="resultDiv" class="mt-2"></div>';
									// echo'<button id="deleteTmBtn" type="button" name= "del-tm-musa" class="btn btn-danger m-2">Delete TM</button>';
								}
								?>

                            <a href="../app/views/forms/form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>&service=<?= $_GET['service'] ?>"
                                target="_blank" class="btn btn-info m-2">
                                Print Fiche MUSA
                            </a>
                            <?php elseif ($insu == "RSSB"): ?>
                            <a href="../fiche/fishe-rssb.php?client_id=<?= $code ?>&date=<?= $date ?>&service=<?= $_GET['service'] ?>"
                                target="_blank" class="btn btn-info m-2">
                                Print Fiche RSSB (RAMA)
                            </a>
                            <?php elseif ($insu == "MMI"): ?>
                            <a href="../fiche/fishe-mmi.php?client_id=<?= $code ?>&date=<?= $date ?>&service=<?= $_GET['service'] ?>"
                                target="_blank" class="btn btn-info m-2">
                                Print Fiche MMI
                            </a>
                            <?php endif; ?>

                            <!-- complete -->

                            <form onsubmit="turnGreen(this);">
                                <!-- prevent page reload -->
                                <button type="submit" name="completed" class="btn btn-warning position-relative m-2"
                                    id="completeBtn_static">
                                    Complete
                                </button>
                            </form>

                            <script>
                            document.addEventListener("DOMContentLoaded", function() {
                                const btnId = "completeBtn_static";
                                const button = document.getElementById(btnId);

                                // If previously marked completed in localStorage, restore state
                                if (localStorage.getItem(btnId) === "completed") {
                                    markButtonCompleted(button);
                                }
                            });

                            function turnGreen(form) {
                                const button = form.querySelector('button[name="completed"]');
                                const btnId = button.id;

                                markButtonCompleted(button);

                                // Save state in localStorage
                                localStorage.setItem(btnId, "completed");
                            }

                            function markButtonCompleted(button) {
                                button.classList.remove("btn-warning");
                                button.classList.add("btn-success");
                                button.textContent = "Completed";
                                button.disabled = true; // optional (remove if you want it clickable again)
                            }
                            </script>

                            <a href="../homex.php" class="btn btn-primary m-2"> Suivant / Next </a>
                        </div>
                    </div>
                </div>

                <div class="col-md-12 mt-1 mx-1 ">
                    <div class="d-flex">
                        <div class="mr-2 bg-white p-3 rounded" style="width: 80%;">
                            <div class="show mr-4">
                                <?php
								require_once __DIR__ . '/../app/views/manage_reception.php';
								?>
                            </div>
                        </div>
                        <div class=" row bg-white p-1 m-1 rounded border border-success"
                            style="width: 20%; overflow-x:hidden; overflow-y: auto; max-height: 310px; margin: auto;text-align: center;">
                            <?php
							require_once __DIR__ . '/sections/receipt_on_right.php';
							?>
                        </div>

                    </div>
                    <div class="col-md-12 mt-1 mx-1 bg-white">
                        <div class="row ">
                            <?php
							require_once __DIR__ . '/../app/views/manage_invoice_details.php';
							?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
<script src="js/navbar.js"></script>
<script src="../app/views/js/manage_orders_details.js"></script>
<script src="../app/views/js/manage_tot_insurance.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/detail_btns.js"></script>
<script>

</script>

========
<!DOCTYPE html>
<html lang="en">
<?php
session_start();
if (!$_SESSION['name']) {
	header("Location: ../login.php");
	exit;
}
$user_idd = $_SESSION['user_id'];
////////////////////////
$idletime = 900;
if (isset($_SESSION['timeout'])) {
	$session_life = time() - $_SESSION['timeout'];
	if ($session_life > $idletime) {
		header("Location: ../logout.php");
	}
}
$_SESSION['timeout'] = time();
/////////////////////
$service1 = $_GET['service'] ?? $_GET['service_id'] ?? 1;
$date = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
$code = isset($_GET['client_id']) ? trim($_GET['client_id']) : 1;
$cat = isset($_GET['categorie']) ? trim($_GET['categorie']) : 1;
include __DIR__ . '/../link.php';
include __DIR__ . '/../link_base_url.php';
include_once(__DIR__ . '/../app/api/get_one_client_info.php');

$client = getClientInfo($code);
$service_name = htmlspecialchars($client['service']);
$service2 = $client['service'] ?? $client['service_id'];

$services = getClientService($code, $date);
$service = $service1 ? $service1 : $service2;
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.5/dist/signature_pad.umd.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="css/style.css">
    <link href="css/bill.css" rel="stylesheet" type="text/css" />
    <script src="../docs/js/signature_pad.umd.js"></script>
    <script src="../app/views/js/manage_consult.js"></script>
    <title>Medisoft Reception</title>

    <style>
    body {
        margin: 0;
        padding: 0;
        background-image: url('../img/31.jpg');
        background-size: cover;
        background-attachment: fixed;
        font-family: 'Arial', sans-serif;
    }

    .blinking {
        animation: blinker 1s linear infinite;
    }

    @keyframes blinker {
        50% {
            opacity: 0;
        }
    }
    </style>

    <script>
    const base_url = "<?= BASE_URL ?>";
    </script>
</head>

<body>
    <div class="container-fluid">
        <div class="card-body" style="background-color: #EFEFEF;">
            <?php
			require_once __DIR__ . '/sections/navbar.php';

			$dette = patient_dette($date, $code);
			if ($dette > 0) {
				$dette_color = '#ff0000';
			} else {
				$dette_color = '#6be3e9';
			}
			?>
            <div class="row">
                <div class="col-md-12 rounded" style="background-color:<?= $dette_color ?> ;">
                    <div class="row h6 bg-light m-2 border border-light p-2 rounded">
                        <?php
						require_once __DIR__ . '/sections/patient.php';
						$period = date('F-Y', strtotime($date));
						include_once(__DIR__ . '/../app/logics/check_if_paid.php');
						if ($dette > 0) {
							echo '<span class="text-danger h2">This patient has debt not paid: <strong>' . $dette . ' Frw</strong></span>';
						} else {
							echo '';
						}
						?>
                    </div>
                </div>
                <div class="col-md-12 my-2 bg-white shadow-sm rounded border border-secondary">
                    <div class="row">
                        <div class="col-md-4">
                            <?php
							if (isset($services['error'])) {
								echo '<span class="error">' . $services['error'] . '</span>';
							} else {
								foreach ($services as $serviceRow) {
									echo '<span class="p-2 h5 m-2 shadow-sm" style="background-color: salmon; border-radius: 0px 10px 0px 10px;">' . strtoupper(htmlspecialchars($serviceRow['service'])) . '</span>';
								}
							}
							// echo '<span  class="p-2 h5 m-2 shadow-sm" style="background-color: salmon; border-radius: 0px 10px 0px 10px; ">' . strtoupper($service_list) . '</span>';
							?>
                        </div>
                        <div class="col-md-8 d-flex align-items-center justify-content-end gap-3 rounded">
                            <!-- <div id="result" class="mt-1"></div> -->
                            <?php if ($insu == "MUSA"): ?>

                            <!-- tm musa -->
                            <input type="text" name="code" value="<?= $code ?>" id="clientId" hidden>
                            <input type="text" name="insu" value="<?= $insu ?>" id="insu" hidden>
                            <input type="text" name="date" value="<?= $date ?>" id="clientDate" hidden>
                            <input type="text" name="service" value="<?= $_GET['service'] ?>" id="service" hidden>
                            <input type="text" name="cat" value="<?= $cat ?>" id="cat" hidden>
                            <input type="text" name="user" value="<?= $user_idd ?>" id="userId" hidden>
                            <input type="text" name="type" value="TM" id="tm_type" hidden>
                            <input type="text" name="unityp" value="200" id="unityp" hidden>
                            <input type="text" name="period" value="<?= $period ?>" id="period" hidden>
                            <input type="text" name="status" value="finished" id="status" hidden>
                            <input type="text" name="insured" value="1" id="insured" hidden>
                            <input type="text" name="voucher_no" value="0" id="voucher_no" hidden>
                            <input type="text" name="quantity" value="1" id="quantity" hidden>
                            <input type="text" name="tm_item" value="TM-<?= $insu ?>" id="tm_item" hidden>

                            <?php
								if ($cat == 1) {
									echo '<button id="musaBtnTm" type="submit" name="tm-musa" class="btn btn-primary text-dark m-2" style="background: salmon;" disabled>TICKET MODERATEUR ( TM-MUSA )</button>';
								} else {
									echo '<button id="musaBtnTm" type="submit" name="tm-musa" class="btn btn-primary text-dark m-2" style="background: salmon;">TICKET MODERATEUR ( TM-MUSA )</button>';
									echo '<div id="resultDiv" class="mt-2"></div>';
									// echo'<button id="deleteTmBtn" type="button" name= "del-tm-musa" class="btn btn-danger m-2">Delete TM</button>';
								}
								?>

                            <a href="../app/views/forms/form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>&service=<?= $_GET['service'] ?>"
                                target="_blank" class="btn btn-info m-2">
                                Print Fiche MUSA
                            </a>
                            <?php elseif ($insu == "RSSB"): ?>
                            <a href="../fiche/fishe-rssb.php?client_id=<?= $code ?>&date=<?= $date ?>&service=<?= $_GET['service'] ?>"
                                target="_blank" class="btn btn-info m-2">
                                Print Fiche RSSB (RAMA)
                            </a>
                            <?php elseif ($insu == "MMI"): ?>
                            <a href="../fiche/fishe-mmi.php?client_id=<?= $code ?>&date=<?= $date ?>&service=<?= $_GET['service'] ?>"
                                target="_blank" class="btn btn-info m-2">
                                Print Fiche MMI
                            </a>
                            <?php endif; ?>

                            <!-- complete -->

                            <form onsubmit="turnGreen(this);">
                                <!-- prevent page reload -->
                                <button type="submit" name="completed" class="btn btn-warning position-relative m-2"
                                    id="completeBtn_static">
                                    Complete
                                </button>
                            </form>

                            <script>
                            document.addEventListener("DOMContentLoaded", function() {
                                const btnId = "completeBtn_static";
                                const button = document.getElementById(btnId);

                                // If previously marked completed in localStorage, restore state
                                if (localStorage.getItem(btnId) === "completed") {
                                    markButtonCompleted(button);
                                }
                            });

                            function turnGreen(form) {
                                const button = form.querySelector('button[name="completed"]');
                                const btnId = button.id;

                                markButtonCompleted(button);

                                // Save state in localStorage
                                localStorage.setItem(btnId, "completed");
                            }

                            function markButtonCompleted(button) {
                                button.classList.remove("btn-warning");
                                button.classList.add("btn-success");
                                button.textContent = "Completed";
                                button.disabled = true; // optional (remove if you want it clickable again)
                            }
                            </script>

                            <a href="../homex.php" class="btn btn-primary m-2"> Suivant / Next </a>
                        </div>
                    </div>
                </div>

                <div class="col-md-12 mt-1 mx-1 ">
                    <div class="d-flex">
                        <div class="mr-2 bg-white p-3 rounded" style="width: 80%;">
                            <div class="show mr-4">
                                <?php
								require_once __DIR__ . '/../app/views/manage_reception.php';
								?>
                            </div>
                        </div>
                        <div class=" row bg-white p-1 m-1 rounded border border-success"
                            style="width: 20%; overflow-x:hidden; overflow-y: auto; max-height: 310px; margin: auto;text-align: center;">
                            <?php
							require_once __DIR__ . '/sections/receipt_on_right.php';
							?>
                        </div>

                    </div>
                    <div class="col-md-12 mt-1 mx-1 bg-white">
                        <div class="row ">
                            <?php
							require_once __DIR__ . '/../app/views/manage_invoice_details.php';
							?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
<script src="js/navbar.js"></script>
<script src="../app/views/js/manage_orders_details.js"></script>
<script src="../app/views/js/manage_tot_insurance.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/detail_btns.js"></script>
<script>

</script>

>>>>>>>> 1204419ac140e2acaa010fbd1ac817ac9ff0af72:detail/details.php

</html>