<?php
session_start();
if (!$_SESSION['valid_user']) {
	header("Location: ../login.php");
	exit;
}
include __DIR__ . '/../link_base_url.php';

?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="utf-8">
    <title>Laboratory - Result</title>
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <script src="../js/jquery.js"></script>
    <script src="../bootstrap/js/bootstrap.min.js"></script>
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link href="../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
    <link href="../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link rel="stylesheet" href="../css/home.css">
    <link rel="stylesheet" href="../css/sidenav.css">

    <style>
    body {
        margin: 0;
        padding: 0;
        background-image: url('../img/31.jpg');
        background-size: cover;
        background-attachment: fixed;
        font-family: 'Arial', sans-serif;
    }
    </style>
    <script>
    const base_url = "<?= BASE_URL ?>";
    </script>
</head>

<body>
    <script>window.LABORATORY_ANSWERS_LOCKED = false;</script>
    <?php //include "sections/sidenav.html"; 
	?>
    <div class="container-fluid ">
        <div class="container">

            <!-- header section -->
            <?php
			include __DIR__ . '/../link.php';
			include __DIR__ . '/../link1.php';
			include __DIR__ . '/../link2.php';
            require_once __DIR__ . '/php/laboratory_payment_guard.php';
			require "../php/header.php";
			require "sections/manage_laboratory.php";
			require "php/manage_laboratory.php";
			createHeaderlaboratory('home', $_SESSION['name'], $_SESSION['post']);
			?>
            <!-- header section end -->
            <!-- content section -->
            <div class="row">
                <div class="col-md-4 col-sm-12 sidebar">
                    <!-- side bar section -->
                    <?php include __DIR__ . '/../lib/section/inservice-labo.php'; ?>
                    <!-- side bar section end -->
                    <?php
					// Define two DateTime objects
					$dateTime1 = new DateTime('2024-04-22 1:07:55');
					$dateTime2 = new DateTime();

					// Calculate the difference
					$difference = $dateTime1->diff($dateTime2);

					// Output the difference
					// echo $difference->format('%H:%i');
					if (isset($_POST['submit'])) {
						$service = $_GET["service"];
						// $date = date('Y-m-d');
						$code = $_GET["code"];
						$date = $_GET["date"];
						$insu = $_GET["insu"];
						$pending = $_GET["pending"];
					} elseif (isset($_POST['search'])) {
						$service = $_POST["service"];
						$code = $_POST["code"];
						if (empty($date))
							$date = date('Y-m-d');
						else
							$date = $_POST["date"];
						$insu = $_POST["insu"];
						$pending = $_POST["pending"];
					} elseif (isset($_POST['date'])) {
						$service = $_POST["service"];
						// $date = date('Y-m-d');
						$code = $_POST["code"];
						$date = $_POST["date"];
						$insu = $_POST["insurance"];
						$pending = 0;
					} else {
						$date = date('Y-m-d');
						$service = 0;
						$code = 0;
						$pending = 0;
						$insu = "";
					}

                    // Always calculate the current state from the database.
                    // URL/session lock values are ignored because they become stale after payment.
                    $paymentState = getLaboratoryPaymentState(
                        $link,
                        (int) $code,
                        (string) $date
                    );

                    $laboratoryLocked = (
                        $paymentState['private'] === true &&
                        $paymentState['locked'] === true
                    );

                    $GLOBALS['laboratory_answers_locked'] = $laboratoryLocked;

                    if ((int) $code > 0 && !empty($date)) {
                        $lockKey = 'laboratory_lock_' . (int) $code . '_' . preg_replace('/[^0-9-]/', '', (string) $date);
                        $_SESSION[$lockKey] = $laboratoryLocked ? 1 : 0;
                    }
					?>
                    <script>window.LABORATORY_ANSWERS_LOCKED = <?= $laboratoryLocked ? 'true' : 'false' ?>;</script>
                </div>
                <div class="col-md-8 col-sm-12 mainContent">
                    <div class="row">
                        <div class="col-md-12 border border-primary rounded bg-white mt-0"
                            style="height: 570px;overflow:auto;">
                            <?php
							// identification($code, $link, $date); // sections manage laboratory
							require_once __DIR__ . '/sections/patient.php';

							card_laboratory($link, $insu, $code, $date, $service); // sections manage laboratory

							?>
                        </div>
                    </div>
                    <div class="col-md-12 bg-info rounded m-1">
                        <div class="row">
                            <div class="col-md-3 m-2 d-flex" id="sms_result">
                                <?php  ?>
                                <form
                                    action="?code=<?= $code ?>&service=<?= $service ?>&pending=<?= $pending ?>&insu=<?= urlencode((string)$insu) ?>&date=<?= urlencode((string)$date) ?>"
                                    method="post" class="d-flex">
                                    <?php
									discharge($link, $code, $date);
									?>
                                </form>
                                <form
                                    action="?code=<?= $code ?>&service=<?= $service ?>&pending=<?= $pending ?>&insu=<?= $insu ?>&date=<?= $date ?>"
                                    method="post" class="d-flex">
                                    <?php
									// sending_sms($link, $code, $date)
									?>
                                </form>

                            </div>
                            <div class="col-md-2 m-2">
                                <b>Pending</b>:
                                <font color="salmon" size=+1>
                                    <span style="background:indigo;padding:3px;border-radius: 4px; margin:3px;">
                                        <?= $pending; ?>
                                    </span>
                                </font>
                            </div>
                            <?php diag_nurse($link, $code);  // sections manage laboratory 
							?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    const searchInput = document.getElementById('searchInput');
    const tableBody = document.getElementById('tableBody');

    searchInput.addEventListener('input', function() {
        const searchValue = this.value.toLowerCase();

        // Loop through each row in the table body
        const rows = tableBody.getElementsByTagName('tr');
        for (let i = 0; i < rows.length; i++) {
            const row = rows[i];
            const cells = row.getElementsByTagName('td');

            // Check if any cell in the row contains the search value
            let found = false;
            for (let j = 0; j < cells.length; j++) {
                const cellValue = cells[j].textContent.toLowerCase();
                if (cellValue.includes(searchValue)) {
                    found = true;
                    break;
                }
            }

            // Show or hide the row based on search result
            if (found) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        }
    });
    </script>
    <script>
    function insertData(i) {
        if (window.LABORATORY_ANSWERS_LOCKED === true) {
            alert('Payment required: this private patient must pay before laboratory results can be entered.');
            return;
        }
        var inputResult = document.getElementById("dataResult" + i).value;
        // var inputComment = document.getElementById("dataComment" + i).value;
        var inputComment = encodeURIComponent(document.getElementById("dataComment" + i).value);
        var inputId = document.getElementById("dataId").value;
        var inputDate = document.getElementById("dataDate").value;
        var inputAct = document.getElementById("dataAct" + i).value;
        var inputService = document.getElementById("dataService").value;
        var inputUser = document.getElementById("dataUser").value;
        // alert(i + '--' + inputResult + '--' + inputComment + '--' + inputId + '--' + inputDate + '--' + inputAct + '--' + inputUser);
        var xhr = new XMLHttpRequest();
        xhr.open("POST", "process.php", true);
        xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");

        xhr.onreadystatechange = function() {
            if (xhr.readyState == 4 && xhr.status == 403) {
                alert(xhr.responseText || 'Payment required before entering laboratory results.');
                return;
            }
            if (xhr.readyState == 4 && xhr.status == 200) {
                // process.php echoes plain text; a save that actually failed
                // starts with "Error" (or, for the NCDS side-insert, "Prepare
                // for ncds failed"). Previously any HTTP 200 was treated as
                // success and this was never checked, so a failed save looked
                // identical to a working one - warn the nurse instead.
                var resp = xhr.responseText || '';
                if (resp.indexOf('Error') === 0 || resp.indexOf('Prepare for ncds failed') === 0) {
                    alert('This result was NOT saved. Please try again.\n\n' + resp.replace(/<br\s*\/?>/gi, '\n'));
                }
                refreshInputData(inputId, inputDate, inputAct, i, 'comment_result');
                refreshSmsresult(inputId, inputDate, inputAct, i, 'msg_result');
            }
        };
        
        var requestData = "dataResult=" + inputResult + "&dataComment=" + inputComment + "&dataId=" + inputId +
            "&dataDate=" + inputDate + "&dataAct=" + inputAct + "&dataUser=" + inputUser + "&dataService=" +
            inputService;

        // Send data to the server
        xhr.send(requestData);
    }

    function refreshInputData(id, date, item, i, type) {

        var xhr = new XMLHttpRequest();
        xhr.open("POST", "php/manage_card_refresh.php", true);
        xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
        // alert(id + '~~' +  date + '~~' + item + '~~' + type + '~~' + type);

        xhr.onreadystatechange = function() {
            if (xhr.readyState == 4 && xhr.status == 200) {
                document.getElementById("cmt_result" + i).innerHTML = xhr
                    .responseText; // Display the response from the server
                // console.log(xhr.responseText);
            }
        };
        var requestData = "type=" + type + "&code=" + id + "&date=" + date + "&item=" + item;
        // Send data to the server
        xhr.send(requestData);
    }

    function refreshSmsresult(id, date, item, i, type) {

        var xhr = new XMLHttpRequest();
        xhr.open("POST", "php/manage_card_refresh.php", true);
        xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
        // alert(id + '~~' +  date + '~~' + item + '~~' + type + '~~' + type);

        xhr.onreadystatechange = function() {
            if (xhr.readyState == 4 && xhr.status == 200) {
                document.getElementById("sms_result").innerHTML = xhr
                    .responseText; // Display the response from the server
                // console.log(xhr.responseText);
            }
        };
        var requestData = "type=" + type + "&code=" + id + "&date=" + date + "&item=" + item;
        // Send data to the server
        xhr.send(requestData);
    }

    function nodiag() {
        alert('No Diagnostics !');
    }

    function openModal() {
        document.getElementById('myModal').style.display = 'block';
    }

    function closeModal() {
        document.getElementById('myModal').style.display = 'none';
    }

    window.onclick = function(event) {
        if (event.target === document.getElementById('myModal')) {
            closeModal();
        }
    };
    </script>
    <script type="text/javascript" src="../js/jquery.js"></script>
    <script type="text/javascript" src="../bootstrap/js/bootstrap.js"></script>
</body>

</html>