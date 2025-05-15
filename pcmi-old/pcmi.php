<?php
include('../link.php');
include '../encounters/hie_credential.php';
error_reporting(E_ERROR | E_PARSE);
session_start();
if (!$_SESSION['valid_user']) {
	header("Location: ../login.php");
	exit;
}
if ($_SESSION['nurse'] == 'nurse' || $_SESSION['phar'] == 'pharmacist' || $_SESSION['acc'] == 'accountant' || $_SESSION['titu'] == 'titulaire' || $_SESSION['adm'] == 'admin' || $_SESSION['doc'] == 'doctor' || $_SESSION['post'] == 'midwife' || $_SESSION['post'] == 'dentist') {
	$service = $_GET['service'];
	switch ($service) {

		case "1":
			$service1 = 'OPD ADULTS';
			break;
		case "2":
			$service1 = 'CPN';
			break;
		case "3":
			$service1 = 'Dophthalmology';
			break;
		case "4":
			$service1 = 'PF';
			break;
		case "5":
			$service1 = 'Maternity';
			break;
		case "6":
			$service1 = 'ARV';
			break;
		case "7":
			$service1 = 'OPD KIDS';
			break;
		case "8":
			$service1 = 'SURGERY';
			break;
		case "9":
			$service1 = 'DENTISTRY';
			break;
		case "10":
			$service1 = 'NCDs';
			break;
		case "11":
			$service1 = 'MENTAL HEALTH';
			break;
		case "12":
			$service1 = 'CIRCONCISION';
			break;
		default:
			//echo "No Insurance";
	}
	$name = $_SESSION['name'];
	$usr = $_SESSION['name'];
	$select_query = "SELECT * FROM users WHERE fullname='$usr'";
	$select_query_run = mysqli_query($link, $select_query);
	if ($select_query_run) {
		if (mysqli_num_rows($select_query_run) > 0) {
			$row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC);
			$use_id = $row['id'];
			$fullname = $row['fullname'];
			$post = $row['post'];
			$username = $row['username'];
			$password = $row['password'];
			$levels = $row['levels'];
		} else {
			die('Error in the SELECT query' . mysqli_error($link));
		}
	}
?>
<?php
	if (isset($_POST['client'])) {
		$code = $_POST['client'];
		$defper = "SELECT * FROM clients WHERE insurance_code='$code' OR client_id='$code' OR beneficiary LIKE'%$code%'  LIMIT 1";
		$retvalper = mysqli_query($link, $defper);
		if (!$retvalper) {
			die('Could not get data: ' . mysqli_error($link));
		}
		while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
			$id = $defrowper['client_id'];
		}
	}
	?>
<!DOCTYPE html
    PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <script src="../auto/jquery.min.js"></script>
    <script src="../auto/bootstrap.min.js"></script>
    <meta http-equiv="refresh" content="">
    <!-- <link rel="icon" type="image/png" sizes="16x16" href="../img/favicon-16x16.png"> -->
    <link rel="icon" type="image/png" sizes="16x16" href="../img/favicon.ico">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link href="../css.css" rel="stylesheet" type="text/css" media="screen" />
    <link href="../accordion.css" rel="stylesheet" type="text/css" media="screen" />
    <script type="text/javascript" src="highslide/highslide-with-html.js"></script>
    <link rel="stylesheet" type="text/css" href="highslide/highslide.css" />
    <!-- Custom CSS -->
    <link href="../dist/css/style.min.css" rel="stylesheet">
    <title> .::CONSULTATION::. </title>
    <script type="text/javascript">
    hs.graphicsDir = 'highslide/graphics/';
    hs.outlineType = 'rounded-white';
    hs.wrapperClassName = 'draggable-header';

    function getVote(int, id, date, service) {
        if (window.XMLHttpRequest) {
            // code for IE7+, Firefox, Chrome, Opera, Safari
            xmlhttp = new XMLHttpRequest();
        } else { // code for IE6, IE5
            xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
        }
        xmlhttp.onreadystatechange = function() {
            if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
                document.getElementById("poll").innerHTML = xmlhttp.responseText;
            }
        }
        xmlhttp.open("GET", "test.php?product=" + int + "&id=" + id + "&date=" + date + "&service=" + service, true);
        xmlhttp.send();
    }
    </script>
    <script src="../js/jquery.js"></script>
    <script>
    function autoRefresh(service) {
        var x = 1;
        $.ajax({
            url: "co-waiting-list.php",
            type: "GET",
            data: "service=" + service,
            success: function(data) {
                $("#form_output").html(data);
                // console.log(data);
            },
            error: function(jXHR, textStatus, errorThrown) {
                alert(errorThrown);
            }
        }); // AJAX Get Jquery statment
        //},3600);
    }

    function run(service, id, date) {
        window.location = "pcmi.php?service=" + service + "&code=" + id + "&date=" + date;
    }

    function checkthis(type, date, value, name, client, comment) {
        if (type == 'text' || type == 'textarea' || type == 'date' || type == 'select-one') {
            $.ajax({
                url: "pcmdata.php",
                type: "GET",
                data: "value=" + value + "&date=" + date + "&name=" + name + "&client=" + client + "&type=" +
                    type + "&comment=" + comment,
                success: function(data) {
                    console.log(data);
                },
                error: function(jXHR, textStatus, errorThrown) {
                    alert(errorThrown);
                }
            });
        } else {
            var y = document.getElementById('pcm' + value).type;
            if (y == 'checkbox') {
                var x = document.getElementById('pcm' + value).checked;
                if (x) {
                    $.ajax({
                        url: "pcmdata.php",
                        type: "GET",
                        data: "value=" + value + "&date=" + date + "&name=" + name + "&client=" + client +
                            "&type=" + y + "&comment=" + comment + "&action=" + x,
                        success: function(data) {
                            console.log(data);
                        },
                        error: function(jXHR, textStatus, errorThrown) {
                            alert(errorThrown);
                        }
                    });
                }

                if (!x) {
                    $.ajax({
                        url: "pcmdata.php",
                        type: "GET",
                        data: "value=" + value + "&date=" + date + "&name=" + name + "&client=" + client +
                            "&type=" + y + "&comment=" + comment + "&action=" + x,
                        success: function(data) {
                            console.log(data);
                        },
                        error: function(jXHR, textStatus, errorThrown) {
                            alert(errorThrown);
                        }
                    });
                }
            }

            if (y == 'radio') {
                var x = document.getElementById('pcm' + value).checked;
                if (x) {
                    $.ajax({
                        url: "pcmdata.php",
                        type: "GET",
                        data: "value=" + value + "&date=" + date + "&name=" + name + "&client=" + client +
                            "&type=" + y + "&comment=" + comment + "&action=" + x,
                        success: function(data) {
                            console.log(data);
                        },
                        error: function(jXHR, textStatus, errorThrown) {
                            alert(errorThrown);
                        }
                    });
                }

                if (!x) {
                    $.ajax({
                        url: "pcmdata.php",
                        type: "GET",
                        data: "value=" + value + "&date=" + date + "&name=" + name + "&client=" + client +
                            "&type=" + y + "&comment=" + comment + "&action=" + x,
                        success: function(data) {
                            console.log(data);
                        },
                        error: function(jXHR, textStatus, errorThrown) {
                            alert(errorThrown);
                        }
                    });
                }
            }
        }
    }
    </script>

    <style>
    .overlay {
        position: fixed;
        top: 0;
        bottom: 0;
        left: 0;
        right: 0;
        background: rgba(0, 0, 0, 0.7);
        transition: opacity 500ms;
        visibility: hidden;
        opacity: 0;
    }

    .overlay:target {
        visibility: visible;
        opacity: 1;
    }

    .popup {
        margin: 70px auto;
        padding: 20px;
        background: #fff;
        border-radius: 5px;
        width: 80%;
        position: relative;
        transition: all 5s ease-in-out;
    }

    .popup h2 {
        margin-top: 0;
        color: #333;
        font-family: Tahoma, Arial, sans-serif;
    }

    .popup .close {
        position: absolute;
        top: 0px;
        right: 16px;
        transition: all 200ms;
        font-size: 30px;
        font-weight: bold;
        text-decoration: none;
        color: #333;
    }

    .popup .close:hover {
        color: #06D85F;
    }

    .popup .content {
        max-height: 80%;
        overflow: auto;
    }

    @media screen and (max-width: 700px) {
        .box {
            width: 70%;
        }

        .popup {
            width: 70%;
        }
    }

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

    #bg {
        position: fixed;
        top: 0;
        left: 0;
        min-width: 100%;
        min-height: 100%;
        max-width: 100%;
        max-height: 100%;
    }

    #lean_overlay {
        position: fixed;
        z-index: 100;
        top: 0px;
        left: 0px;
        height: 100%;
        width: 100%;
        background: #000;
        display: none;
    }

    /* Button used to open the contact form - fixed at the bottom of the page */
    .receipt-button {
        background-color: #555;
        color: white;
        padding: 6px 10px;
        border: none;
        cursor: pointer;
        opacity: 0.8;
        position: fixed;
        width: 18%;
    }

    .labo-button {
        background-color: #555;
        color: white;
        padding: 6px 10px;
        border: none;
        cursor: pointer;
        opacity: 0.8;
        position: fixed;
        left: 48%;
        width: 18%;
    }

    .info-button {
        background-color: #555;
        color: white;
        padding: 6px 10px;
        border: none;
        cursor: pointer;
        opacity: 0.8;
        position: fixed;
        left: 48%;
        width: 18%;
    }

    /* The popup form - hidden by default */
    .form-popup {
        display: none;
        position: absolute;
        width: 60%;
        bottom: 0;
        right: 15px;
        border: 0px solid #f1f1f1;
        z-index: 9;
    }

    .form-popup1 {
        display: none;
        position: absolute;
        width: 60%;
        bottom: 0;
        right: 15px;
        border: 0px solid #f1f1f1;
        z-index: 9;
    }

    .form-popup2 {
        display: none;
        position: absolute;
        width: 60%;
        bottom: 0;
        right: 15px;
        border: 0px solid #f1f1f1;
        z-index: 9;
    }

    .form-info {
        display: none;
        position: absolute;
        width: 60%;
        bottom: 0;
        right: 15px;
        border: 3px solid #f1f1f1;
        z-index: 9;
    }

    /* Add styles to the form container */
    .form-container {
        max-width: 300px;
        padding: 10px;
        background-color: white;
    }

    /* Full-width input fields */
    .form-container input[type=text],
    .form-container input[type=password] {
        width: 100%;
        padding: 15px;
        margin: 5px 0 22px 0;
        border: none;
        background: #f1f1f1;
    }

    /* When the inputs get focus, do something */
    .form-container input[type=text]:focus,
    .form-container input[type=password]:focus {
        background-color: #ddd;
        outline: none;
    }

    /* Set a style for the submit/login button */
    .form-container .btn {
        background-color: #04AA6D;
        color: white;
        padding: 16px 20px;
        border: none;
        cursor: pointer;
        width: 100%;
        margin-bottom: 10px;
        opacity: 0.8;
    }

    /* Add a red background color to the cancel button */
    .form-container .cancel {
        background-color: red;
    }

    .button1 {
        border: hidden;
        display: inline-block;
        border-radius: 4px;
        background-color: #069;
        color: #FFFFFF;
        text-align: center;
        font-size: 16px;
        padding: 0 7px;
        width: auto;
        transition: all 0.5s;
        cursor: pointer;
        margin: 2px;
    }

    .button1 span {
        cursor: pointer;
        display: inline-block;
        position: relative;
        transition: 0.5s;
    }

    .button1 span:after {
        content: 'Ok';
        position: absolute;
        opacity: 0;
        top: 0;
        right: -20px;
        transition: 0.5s;
    }

    .button1:hover span:after {
        opacity: 1;
        right: 0;
    }

    /* Add some hover effects to buttons */
    .form-container .btn:hover,
    .open-button:hover {
        opacity: 1;
    }

    table#DisplayData {
        border-spacing: 0;
        width: 100%;
        table-layout: absolute;
        border: 1px solid #ccc;
        word-wrap: break-word
    }

    table#DisplayData th,
    td {
        text-align: left;
        border: 1px solid #ddd;
        word-wrap: break-word;
        vertical-align: top;
        margin: auto;
    }

    .show {
        top: -2px;
        position: absolute;
        width: 100%;
        height: 50px;
        background: rgba(0%, 50%, 75%, 0.4);
        border-bottom: 0px solid #A6E2FF;
        box-shadow: 0px 0px 5px 0px #000;
        left: 0px;
    }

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
<?php
	function check_box($checked, $disabled, $code, $date)
	{
		if (isset($code)) {
			include('../link.php');
			echo '<input type="checkbox" id="pcm' . $checked . '" name="pcmi' . $checked . '" value="' . $checked . '"
                    onclick="checkthis(this.type,' . date('Ymd', strtotime($date)) . ',this.value,this.name,' . $code . ',false)"';
			$select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=$checked";
			$retval_select = mysqli_query($link, $select);
			if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
				echo 'checked';
			}
			echo '>';
		}
	}

	function input_box($pcmid, $code, $date)
	{
		if (isset($code)) {
			include('../link.php');
			echo ' <input type="text" style="width:45px;padding:2px;border-radius:5px;border:0px;" size="1" id="pcm' . $pcmid . '" name="' . $pcmid . '"
                    onchange="checkthis(this.type,' . date('Ymd', strtotime($date)) . ' ,this.value,this.name,' . $code . ',false)"';
			$select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=$pcmid";
			$retval_select = mysqli_query($link, $select);
			if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
				while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
					echo 'value="' . $rowselect['value'] . '"';
				}
			}
			echo '/>';
		}
	}
	?>

<body>
    <img src="../img/31.jpg" id="bg" alt="">
    <?php include('../menu/menu.php'); ?>
    <div class="form-group row" style="width: 98%; margin-top:39px;">
        <div class="col-md-12"
            style="top:3px;background-color:#EFEFEF;border:1px solid #000;left:1%;border-radius: 20px 20px 20px 20px;">
            <div class="form-group row" style="margin:5px; box-shadow:#999 0px 0px 0px 0px; width:98%;">
                <!---------------------------umwirondoro--------------------------------->
                <div class="card-header" style="box-shadow:#999 0px 2px 2px 0px;width:98%;left:54%;height:54px;">
                    <?php
						if (isset($_GET['code']) || isset($_POST['code'])) {

							$code = $_GET['code'] or $code = $_POST['code'];
							$date = $_GET['date'] or $date = $_POST['date'];
							$period = date("F-Y", strtotime($date));
							$_SESSION['period'] = $period;
							$service = $_POST['service'] or $service = $_GET['service'];
							$last = "SELECT DISTINCT client_id,sex,age,CURDATE(),TIMESTAMPDIFF(YEAR,age,CURDATE()) AS agee,insurance_code,categorie,beneficiary,tel,insurance,department_aff,chef,famille,village,cellule,sector FROM clients WHERE insurance_code='$code' OR client_id='$code'";
							$retval_last = mysqli_query($link, $last);
							if (!$retval_last) {
								die('Could not get data: ' . mysqli_error($link));
							}
							while ($rowlast = mysqli_fetch_array($retval_last, MYSQLI_ASSOC)) {
								$id = $rowlast['client_id'];
								$categorie = $rowlast['categorie'];
								$cname = $rowlast['beneficiary'];
								$sex = $rowlast['sex'];
								$agedatezz = $rowlast['age'];
								$bene = $rowlast['beneficiary'];
								$tel = $rowlast['tel'];
								$cat = $rowlast['categorie'];
								$age = $rowlast['age'];
								$agedate = $rowlast['age'];
								$insurance_code = $rowlast['insurance_code'];
								$chef = $rowlast['chef'];
								$sector2 = $rowlast['sector'];
								$defper7 = "SELECT section FROM sector WHERE sector_code=$sector2";
								$retvalper7 = mysqli_query($link, $defper7);
								if (!$retvalper7) {
									die('Could not get data: ' . mysqli_error($link));
								}
								while ($rowlast7 = mysqli_fetch_array($retvalper7, MYSQLI_ASSOC)) {
									$sector = $rowlast7['section'];
								}
								$cellule = $rowlast['cellule'];
								$village = $rowlast['village'];
								$famile = $rowlast['famille'];
								$insurance = $rowlast['insurance'];
								$dep = $rowlast['department_aff'];
								echo '<b>&nbsp;<font size="4">' . ucfirst($rowlast['beneficiary']) . '&nbsp;&nbsp;Code: <font color="red">' . $id . '</font>&nbsp;---&nbsp;' . $insurance . '&nbsp;---&nbsp;' . $insurance_code . '&nbsp;---&nbsp;' . $tel . '</b>';

								break;
							}
							if (empty($id)) {
								header("Location: ../home.php");
								exit;
							}
							$time = date('Y-m-d H:i:s');
						}
						?>
                    <!-- Address -->
                    <?php
						$last = "SELECT * FROM clients WHERE insurance_code='$id' OR client_id='$id' ORDER BY client_id DESC LIMIT 1 ";
						$retval_last = mysqli_query($link, $last);
						if (!$retval_last) {
							die('Could not get data: ' . mysqli_error($link));
						}
						while ($rowlast = mysqli_fetch_array($retval_last, MYSQLI_ASSOC)) {
							$id = $rowlast['client_id'];
							$categorie = $rowlast['categorie'];
							$insu = $rowlast['insurance'];
							$cname = $rowlast['beneficiary'];
							$sectionx = $rowlast['sector'];
							$cellx = $rowlast['cellule'];
							$villagex = $rowlast['village'];

							echo '&nbsp;&nbsp;&nbsp;&nbsp;<b>Address( District: ';
							$retval_las = mysqli_query($link, "SELECT sector,district  FROM sectors_client,districts_client WHERE sectors_client.district_id=districts_client.district_id AND sectors_client.sector_id=$sectionx");
							if (!$retval_las) {
								die('Could not get data: ' . mysqli_error($link));
							}
							while ($rowlas = mysqli_fetch_array($retval_las, MYSQLI_ASSOC)) {
								echo $rowlas['district'] . ' -- Sector: ' . $rowlas['sector'];
							}
							echo ' -- Cell: ';
							$query = $dbh->prepare("SELECT cell  FROM cells_client WHERE cell_id=$cellx");
							$query->execute();
							$results = $query->fetchAll(PDO::FETCH_OBJ);
							if ($query->rowCount() > 0) {
								foreach ($results as $result) {
									$cell = $result->cell;
									echo $cell . ')';
								}
							}
							break;
						}

						if (!empty($code)) {

							if (strlen($nida) >= 16)
								$upids = mysqli_query($link, "SELECT upid FROM upids WHERE document_number='$nida'");
							else
								$upids = mysqli_query($link, "SELECT upid FROM upids WHERE document_type='TEMPID' AND client_id = $code");
							$upid = mysqli_fetch_array($upids, MYSQLI_ASSOC);
							if ($upid == 0) {
								echo '<span color=salmon>This Patient has no UPID</span>';
							} else {
								$upid = $upid['upid'];
							}
						}
						?>
                    <!--------->
                    <!-------->
                    <?php
						if (empty($date)) {
							$date = date('Y-m-d');
						}
						if (isset($id)) {
							$zid = "SELECT orders.checked FROM orders WHERE orders.client_id='$id' AND orders.date='$date' LIMIT 1";
							$retvalid = mysqli_query($link, $zid);
							if (!$retvalid) {
								die('Error: ' . mysqli_error($link));
							}
							while ($rowid = mysqli_fetch_array($retvalid, MYSQLI_ASSOC)) {
								$checked = $rowid['checked'];
								if ($checked == 0) {
						?>
                    <a style="color:green; float:right;"
                        href="../orderdelete-co.php?id=<?php echo $id; ?>&date=<?php echo $date; ?>"
                        onmouseover="getVote(this.value,<?php echo $id; ?>,<?php echo date('Ymd', strtotime($date)); ?>,<?php echo $service; ?>)"
                        onclick="return hs.htmlExpand(this, { objectType:'iframe'} )">
                        <img src="../img/edit1.png" width="20" height="20" /><strong>Edit</strong></a>
                    <?php }
							}
						} ?>
                    <!-------->

                    <div id="poll-no-need"></div>
                </div>
                <!---------------------------umwirondoro--------------------------------->
            </div>
            <!---------------------------CONSULTATION-------------------------------->
            <!-- <iframe id="Div1" style="position:absolute; overflow:hidden;margin:5px; background-color:#FFF; top: 9%; width: 68%; height: 642px;" onmouseover="autoRefresh(<?php echo $service; ?>)" src="../tabs-new-consult.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>&categorie=<?php echo $categorie; ?>&service=<?php echo $service; ?>&uid=<?php echo $use_id; ?>"></iframe>                                         -->
            <!---------------------------REGISTRE D'ENFANT DIV Entry-------------------------------->
            <!-- <iframe id="Div2"style="position:absolute; overflow:hidden;margin:5px; background-color:#fff; top: 9%; width: 98%; height: 642px;" onmouseover="autoRefresh(<?php echo $service; ?>)" src="../registre/pcmi1.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>&categorie=<?php echo $categorie; ?>&service=<?php echo $service; ?>&uid=<?php echo $use_id; ?>"></iframe>                                         -->
            <div class="card"
                style="box-shadow:#999 0px 2px 2px 0px; width:25%;float:left;border-radius: 20px 20px 20px 20px;">
                <!---------------------------REGISTRE D'ENFANT DIV Entry-------------------------------->
                <div class="card-header text-center text-white">
                    <!-- Button -->
                    <button id="rhiHistoryBtn" class="btn btn-info btn-lg"
                        style="width: 80%; box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1); border-radius: 8px;"
                        onclick="openPopup()">
                        <i class="fas fa-eye"></i> Patient History (RHIE)
                    </button>
                </div>
                <FORM STYLE="padding-left:5px">
                    <!-- header section -->
                    <div class="row">

                        <div class="col-md-6 mx-2">
                            <?php
								require "../php/header.php";

								if ($service == 7)
									createHeader('PCMI');
								if (!empty($code)) {

									$days = mysqli_query($link, "SELECT * FROM diag_client WHERE client_id=$code");
									$day = mysqli_fetch_array($days);

									$startDate = new DateTime($day['date']);
									$endDate = new DateTime();
									$endDate->modify('+0 months');
									$interval = $startDate->diff($endDate);
									$dayts = $interval->days;
								} else
									$dayts = "...";
								?>

                            <span class="p-3 bg-info text-white" style="border-radius: 14px;">
                                was here in <font size=+1 color=salmon><?= $dayts ?></font> days
                            </span><br>
                        </div>

                    </div>
                    <!-- header section end -->
                    <div class="col-md-11"
                        style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px;background-color:#FFF;">
                        <br>
                        <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName1"
                            ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
                        <label for="GroupName1">Signes Generaux de danger, Toux, Diarrhée</label>
                    </div>
                    <div class="col-md-11"
                        style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#EFEFEF;">
                        <br>
                        <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName2"
                            ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
                        <label for="GroupName2">Fievre, Problemes d'oreille</label>
                    </div>
                    <div class="col-md-11"
                        style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#FFF;">
                        <br>
                        <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName3"
                            ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
                        <label for="GroupName3">Anemie, Etat Nutritionnel, Infection à VIH</label>
                    </div>
                    <div class="col-md-11"
                        style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#EFEFEF;">
                        <br>
                        <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName4"
                            ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
                        <label for="GroupName4">Risque de TB, Etat vaccinal, Vitamine A et Déparasitage</label>
                    </div>
                    <div class="col-md-11"
                        style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#FFF;">
                        <br>
                        <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName5"
                            ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
                        <label for="GroupName5">Evaluer l'alimentation, Autres problemes</label>
                    </div>
                    <div class="col-md-11"
                        style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;">
                        <br>
                        <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName6"
                            ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
                        <label for="GroupName6">Conseils à la mère, Quand revenir immédiatement </label>
                    </div>
                    <div class="col-md-11"
                        style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#FFF;">
                        <br>
                        <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName7"
                            ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
                        <label for="GroupName7">SUIVI, Nom, Prenom et Signature</label>
                    </div>
                    <div class="col-md-11"
                        style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#EFEFEF;">
                        <br>
                        <INPUT TYPE="radio" style="visibility:hidden;" NAME="RadioGroupName" ID="GroupName9"
                            ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
                        <label for="GroupName">Résultats outcome[A
                            <?= check_box(404, '', $code, $date, $service); ?>, H
                            <?= check_box(405, '', $code, $date, $service); ?>, R
                            <?= check_box(406, '', $code, $date, $service); ?>, C
                            <?= check_box(407, '', $code, $date, $service); ?>, D
                            <?= check_box(408, '', $code, $date, $service); ?>]
                        </label>
                    </div>
                    <div class="col-md-11"
                        style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;">
                        <br>
                        <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName8"
                            ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
                        <label for="GroupName8">Autre</label>
                    </div>
                    <div class="col-md-11"
                        style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#FFF;">
                        <br>
                        <?php
							echo '<td> <a href="../new.php?client=' . $code . '" target="_blank">';
							echo '<span class="badge badge-success" style="height:15px;padding:5%; width:50%; display:inline-block; font-size: 15px;">Historique</span>';
							echo '</a>';
							echo '</td>';
							?>
                    </div>
                    <br>&nbsp;
                </FORM>
                <!---------------------------REGISTRE D'ENFANT DIV Entry-------------------------------->
            </div>
            <?php include 'sections/modal.php' ?>

            <div class="card" style="box-shadow:#999 0px 2px 2px 0px; width:72%;left:2%; ">
                <div class="card-header" style="font-size:16px;background-color:#6be3e9;border:1px solid #a21c1c;">
                    <form>
                        <label>
                            Age en mois:
                            <?php
								if (empty($age)) {
									echo '....';
									exit;
								}

								if ($age instanceof DateTime) {
									$birthDate = $age;
								} elseif (is_string($age)) {
									$birthDate = new DateTime($age);
								} else {
									echo "Error: Age must be a valid date string or DateTime object.";
									exit;
								}

								$today = new DateTime();
								$interval = $birthDate->diff($today);

								$ageInDays = $interval->days;

								if ($ageInDays <= 31) {
									echo $ageInDays . ' Days';
								} else {
									$ageInMonths = ($interval->y * 12) + $interval->m;
									echo $ageInMonths . ' Months';
								}
								?>,
                            Sexe: <?php echo $sex; ?>,
                            Poids: <?= input_box(210, $code, $date) ?>,
                            NC:<?= check_box(214, 213, $code, $date); ?>,
                            AC: <?= check_box(213, 214, $code, $date); ?>,
                            Taille: <?= input_box(211, $code, $date) ?>,
                            Temperature: <?= input_box(212, $code, $date) ?>&deg;C ,
                            Tension:<?= input_box(403, $code, $date) ?>
                        </label>&nbsp;
                        <?php
							if (!empty($code)) {
							?>
                        <textarea style="position:relative;top:10px;" col="20" rows="1" id="pcm215" name="215"
                            placeholder="Plaintes....."
                            onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)">
										<?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=215";
										$retval_select = mysqli_query($link, $select);
										if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
											while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
												echo $rowselect['comment'];
											}
										}
										?>
										</textarea>
                        <?php } ?>
                    </form>

                </div>
                <DIV class="col-md-11" ID="GroupName1Div"
                    STYLE="display:none; background-color:#FFF; top: 9%; width: 98%; height: 642px;">
                    <section class="questions">
                        <details style="width:30%;float:left;">
                            <summary>Signes Generaux de danger</summary>
                            <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0"
                                cellpadding="0">
                                <tr bgcolor="#FFF">
                                    <td scope="col">
                                        <?= check_box(1, '', $code, $date); ?>
                                        <label for="Signes1"> Incapable de boir ou de prendre le sein</label><br>
                                        <input type="checkbox" id="pcm2" name="pcmi2" value=2
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=2";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												} ?>>
                                        <label for="Signes2"> Vomit tout</label><br>
                                        <input type="checkbox" id="pcm3" name="pcmi3" value="3"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=3";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												} ?>>
                                        <label for="Signes3"> Antécédents de convulsions au cours <br> de la maladie
                                            actuelle</label><br>
                                        <input type="checkbox" id="pcm4" name="pcmi4" value="4"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=4";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												} ?>>
                                        <label for="Signes4"> Léthargique/ inconcient</label><br>
                                        <input type="checkbox" id="pcm5" name="pcmi5" value="5"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=5";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												} ?>>
                                        <label for="Signes5"> Convulsions actuelles</label><br>
                                    </td>
                                </tr>
                                <tr bgcolor="#FEFEFE">
                                    <td scope="col">
                                        <label for="Signes2"> Signes de danger présent</label><br>
                                        <input type="radio" style="float:left;margin-left:5px;" id="pcm6" name="pcmi6"
                                            value="6"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=6";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												} ?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Oui&nbsp;</label>
                                        <input type="radio" style="float:left;margin-left:5px;" id="pcm6" name="pcmi6"
                                            value="6"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                        <label for="Signes3"> &nbsp;No</label> <br> <br>
                                    </td>
                                </tr>
                            </table>
                        </details>
                        <details style="width:35%;float:left;">
                            <summary>Toux et/ou Difficultés Respiratoires</summary>
                            <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0"
                                cellpadding="0">
                                <tr bgcolor="#FFF">
                                    <td scope="col">
                                        <input type="radio" style="float:left;margin-left:0px;" id="pcm7" name="pcmi7"
                                            value="7"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=7";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												} ?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Oui&nbsp;</label>
                                        <input type="radio" style="float:left;margin-left:0px;" id="pcm7" name="pcmi7"
                                            value="7"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                        <label for="Signes3"> &nbsp;No</label> <br>
                                        <input type="text" size="3" id="pcm8" name="8"
                                            onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=8";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
														echo 'value="' . $rowselect['value'] . '"';
													}
												} ?> />Jours <br>
                                        Respirations: &nbsp;<input type="text" size="3" id="pcm9" name="9"
                                            onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=9";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
														echo 'value="' . $rowselect['value'] . '"';
													}
												} ?> />/Minute <br>
                                        <input type="checkbox" id="pcm10" name="pcmi10" value="10"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=10";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												} ?>>
                                        <label for="Signes2"> Respiration rapide</label><br>
                                        <input type="checkbox" id="pcm11" name="pcmi11" value="11"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=11";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												} ?>>
                                        <label for="Signes3"> Tirage sous-costal</label><br>
                                        <input type="checkbox" id="pcm12" name="pcmi12" value="12"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=12";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												} ?>>
                                        <label for="Signes4"> Stridor</label><br>
                                    </td>
                                </tr>
                                <tr bgcolor="#FEFEFE">
                                    <td scope="col">
                                        <input type="checkbox" id="pcm13" name="pcmi13" value="13"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=13";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes1"> Pneumonie Grave <br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                            ou Maladie très grave</label><br>
                                        <input type="checkbox" id="pcm14" name="pcmi14" value="14"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=14";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2"> Pneumonie</label><br>
                                        <input type="checkbox" id="pcm15" name="pcmi15" value="15"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=15";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3"> Pas de pneumonie: Toux ou Rhume</label><br>
                                    </td>
                                </tr>
                            </table>
                        </details>
                        <details style="width:30%;float:left;">
                            <summary>Diarrhée</summary>
                            <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0"
                                cellpadding="0">
                                <tr bgcolor="#FFF">
                                    <td scope="col">
                                        <input type="radio" style="float:left;margin-left:0px;" id="pcm16" name="pcmi16"
                                            value=16
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=16";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Oui&nbsp;</label>
                                        <input type="radio" style="float:left;margin-left:5px;" id="pcm16" name="pcmi16"
                                            value=16
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                        <label for="Signes3"> &nbsp;No</label> <br>
                                        <input type="text" size="3" id="pcm216" name="216"
                                            onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=216";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
														echo 'value="' . $rowselect['value'] . '"';
													}
												}
												?> />Jours <br>
                                        <input type="checkbox" id="pcm17" name="pcmi17" value=17
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=17";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2"> Diarrhée durant 14 jours</label><br>
                                        <input type="checkbox" id="pcm18" name="pcmi18" value="18"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=18";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3"> Sang dans les selles</label><br>
                                        <input type="checkbox" id="pcm19" name="pcmi19" value="19"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=19";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes4"> Léthargique/ inconscient</label><br>
                                        <input type="checkbox" id="pcm20" name="pcmi20" value="20"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=20";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Agité/ Irritable</label><br>
                                        <input type="checkbox" id="pcm21" name="pcmi21" value="21"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=21";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Yeux enfoncés</label><br>
                                        <input type="checkbox" id="pcm22" name="pcmi22" value="22"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=22";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Boit avidement</label><br>
                                        <input type="checkbox" id="pcm23" name="pcmi23" value="23"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=23";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Incapable de boire ou boit
                                            <br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; difficilement</label><br>
                                        <input type="checkbox" id="pcm24" name="pcmi24" value="24"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=24";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Pli cutanee s'efface lentement</label><br>
                                        <input type="checkbox" id="pcm25" name="pcmi25" value="25"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=25";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2"> Pli cutanee s'efface tres lentement</label><br>
                                    </td>
                                </tr>
                                <tr bgcolor="#FEFEFE">
                                    <td scope="col">
                                        <input type="checkbox" id="pcm26" name="pcmi26" value="26"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=26";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes1"> Déshydratation sévère</label><br>
                                        <input type="checkbox" id="pcm27" name="pcmi27" value="27"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=27";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2"> Signe evdents de Déshydratation</label><br>
                                        <input type="checkbox" id="pcm28" name="pcmi28" value="28"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=28";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3"> Pas de déshydratation </label><br>
                                        <input type="checkbox" id="pcm29" name="pcmi29" value="29"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=29";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes4"> Diarrhée persistante sévère</label><br>
                                        <input type="checkbox" id="pcm30" name="pcmi30" value="30"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=30";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Diarrhée persistante </label><br>
                                        <input type="checkbox" id="pcm31" name="pcmi31" value="31"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=31";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Diarrhée sanglante</label><br>
                                    </td>
                                </tr>
                            </table>
                        </details>
                    </section>
                </DIV>
                <DIV class="col-md-11" ID="GroupName2Div"
                    STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
                    <section class="questions">
                        <details style="width:52%;float:left;">
                            <summary>Fievre</summary>
                            <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0"
                                cellpadding="0">
                                <tr bgcolor="#E5E5E5">
                                    <td scope="col" colspan="2">
                                        <input type="radio" style="float:left;margin-left:0px;" id="pcm32" name="pcm32"
                                            value="32"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=32";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Oui</label>
                                        <label for="Signes3" style="float:left;margin-left:5px; left:24px;">
                                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                            <input type="text" size="3" id="pcm33" name="33"
                                                onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=33";
													$retval_select = mysqli_query($link, $select);
													if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
														while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
															echo 'value="' . $rowselect['value'] . '"';
														}
													}
													?> />Jours
                                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                        </label>
                                        <input type="radio" style="float:left;margin-left:5px;" id="pcm32" name="pcm32"
                                            value="32"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                        <label for="Signes3" style="float:left;margin-left:5px;"> No</label>
                                    </td>
                                </tr>
                                <tr bgcolor="#FFF">
                                    <td scope="col">
                                        <input type="checkbox" id="pcm34" name="pcmi34" value="34"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=34";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes1"> Fièvre depuis 7 jours <br> et présente tous les
                                            jours</label><br>
                                        <input type="checkbox" id="pcm35" name="pcmi35" value="35"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=35";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2"> Diarrhée modérée</label><br>
                                        <input type="checkbox" id="pcm36" name="pcmi36" value="36"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=36";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3"> Vomissements mineurs</label><br>
                                        <input type="checkbox" id="pcm37" name="pcmi37" value="37"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=37";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes4"> Raideur de la nuque</label><br><br>
                                        <!-- =================GE et TDR ==========================-->
                                        <input type="checkbox" id="pcm38" name="pcmi38" value="38"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=38";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="pcmi38"> - Résultats de GE </label><br
                                            style="float:left;margin-left:5px;">
                                        <input type="radio" id="pcm398" name="pcmi398" value="398"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=398";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Positif(+)</label>&nbsp;&nbsp;
                                        <input type="radio" id="pcm398" name="pcmi398" value="398"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                        <label for="Signes5"> Negatif(-)</label><br>

                                        <!--============= GE yiyongereyemo ======================-->

                                        <input type="checkbox" id="pcm401" name="pcmi401" value="401"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=401";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="pcmi397"> - Résultats de TDR</label><br
                                            style="float:left;margin-left:5px;">
                                        <input type="radio" id="pcm399" name="pcmi399" value="399"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=399";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Positif(+)</label>&nbsp;&nbsp;
                                        <input type="radio" id="pcm399" name="pcmi399" value="399"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                        <label for="Signes5"> Negatif(-)</label><br>

                                        <!-- <b>Other Exams:</b><br>
												<input type="text" size="20" id="pcm402" name="402" onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=402";
																																																								$retval_select = mysqli_query($link, $select);
																																																								if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
																																																									while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
																																																										echo 'value="' . $rowselect['comment'] . '"';
																																																									}
																																																								}
																																																								?> /> -->
                                        <!-- ============================================================== -->
                                    </td>
                                    <td scope="col">
                                        <input type="checkbox" id="pcm44" name="pcmi44" value="44"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=44";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes1"> Antécédents de rougeole au <br> cours des 3 derniers
                                            mois</label><br>
                                        <input type="checkbox" id="pcm45" name="pcmi45" value="45"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=45";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2"> Eruption géneralisée <br> et un des signes
                                            suivats:</label><br>
                                        <div style="margin-left:30px;">
                                            <input type="checkbox" id="pcm46" name="pcmi46" value="46"
                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=46";
													$retval_select = mysqli_query($link, $select);
													if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
														echo 'checked';
													}
													?>>
                                            <label for="Signes3"> toux</label><br>
                                            <input type="checkbox" id="pcm47" name="pcmi47" value="47"
                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=47";
													$retval_select = mysqli_query($link, $select);
													if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
														echo 'checked';
													}
													?>>
                                            <label for="Signes4"> yeux rouges</label><br>
                                            <input type="checkbox" id="pcm48" name="pcmi48" value="48"
                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=48";
													$retval_select = mysqli_query($link, $select);
													if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
														echo 'checked';
													}
													?>>
                                            <label for="Signes5"> écoulement nasal</label><br>
                                        </div>
                                        <label for="Signes5"
                                            style="float:left;margin-left:5px;"><b>Rougeole?</b></label>
                                        <input type="radio" style="float:left;margin-left:5px;" id="pcm49" name="pcmi49"
                                            value="49"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=49";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:0px;"> Oui&nbsp;</label>
                                        <input type="radio" style="float:left;margin-left:5px;" id="pcm49" name="pcmi49"
                                            value="49"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                        <label for="Signes3"> No</label> <br>
                                        <input type="checkbox" id="pcm50" name="pcmi50" value="50"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=50";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Ulcerations dans la bouche </label><br>
                                        <label for="Signes5"> Si ulcérations: </label><br>
                                        <input type="checkbox" id="pcm51" name="pcmi51" value="51"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=51";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> profondes et/ou étendues?</label><br>
                                        <input type="checkbox" id="pcm52" name="pcmi52" value="52"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=52";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Opacités de la cornée</label><br>
                                        <input type="checkbox" id="pcm53" name="pcmi53" value="53"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=53";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Pus aux yeux</label><br>
                                    </td>
                                </tr>
                                <tr bgcolor="#FEFEFE">
                                    <td scope="col">
                                        <input type="checkbox" id="pcm39" name="pcmi39" value="39"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=39";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes1"> Paludisme Grave</label><br>
                                        <input type="checkbox" id="pcm40" name="pcmi40" value="40"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=40";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2"> Maladie fébrile très Grave</label><br>
                                        <input type="checkbox" id="pcm41" name="pcmi41" value="41"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=41";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3"> Paludisme simple avec <br>Troubles digestifs
                                            mineurs</label><br>
                                        <input type="checkbox" id="pcm42" name="pcmi42" value="42"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=42";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes4"> Paludisme simple</label><br>
                                        <input type="checkbox" id="pcm43" name="pcmi43" value="43"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=43";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Paludisme peu probable </label><br>
                                    </td>
                                    <td scope="col">
                                        <input type="checkbox" id="pcm54" name="pcmi54" value="54"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=54";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes1"> Rougeole grave et compliquée</label><br>
                                        <input type="checkbox" id="pcm55" name="pcmi55" value="55"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=55";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2"> Rougeole avec complications <br> aux yeux et/ou à la
                                            Bouche</label><br>
                                        <input type="checkbox" id="pcm56" name="pcmi56" value="56"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=56";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3"> Rougeole</label><br>
                                    </td>
                                </tr>
                            </table>
                        </details>
                        <details style="width:32%;float:left;">
                            <summary>Problemes d'oreille</summary>
                            <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0"
                                cellpadding="0">
                                <tr bgcolor="#FFF">
                                    <td scope="col">
                                        <input type="radio" style="float:left;margin-left:0px;" id="pcm57" name="pcmi57"
                                            value="57"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=57";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Oui&nbsp;</label>
                                        <input type="radio" style="float:left;margin-left:5px;" id="pcm57" name="pcmi57"
                                            value="57"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                        <label for="Signes3"> &nbsp;No</label> <br>
                                        <input type="checkbox" id="pcm58" name="pcm58" value="58"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=58";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2"> Douleur d'oreille</label><br>
                                        <input type="checkbox" id="pcm59" name="pcmi59" value="59"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=59";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3"> Ecoulement d'oreille depuis</label>
                                        <label for="Signes3"> <input type="text" size="3" id="pcm60" name="60"
                                                onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=60";
													$retval_select = mysqli_query($link, $select);
													if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
														while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
															echo 'value="' . $rowselect['value'] . '"';
														}
													}
													?> />&nbsp;jours</label><br>
                                        <input type="checkbox" id="pcm61" name="pcmi61" value="61"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=61";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes4"> Douleur à la pression du tragus</label><br>
                                        <input type="checkbox" id="pcm62" name="pcmi62" value="62"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=62";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Gonflement douloureux derrière l'oreille</label><br>
                                    </td>
                                </tr>
                                <tr bgcolor="#FEFEFE">
                                    <td scope="col">
                                        <input type="checkbox" id="pcm63" name="pcmi63" value="63"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=63";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes1"> Mastoïdïte</label><br>
                                        <input type="checkbox" id="pcm64" name="pcmi64" value="64"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=64";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2"> Infection Aigue de l'oreille</label><br>
                                        <input type="checkbox" id="pcm65" name="pcmi65" value="65"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=65";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3"> Infection chronique de l'oreille</label><br>
                                        <input type="checkbox" id="pcm66" name="pcmi66" value="66"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=66";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes4"> Pas d'infection d'oreille</label><br>
                                    </td>
                                </tr>
                            </table>
                        </details>
                    </section>
                </DIV>
                <DIV class="col-md-12" ID="GroupName3Div"
                    STYLE="display:none;background-color:#FFF; top: 9%; width: 100%; height: 642px; ">
                    <section class="questions">
                        <details style="width:21%;float:left;">
                            <summary>Anémie</summary>
                            <table style="font-size:13px; margin:5px;" width="94%" border="1" cellspacing="0"
                                cellpadding="0">
                                <tr bgcolor="#FFF">
                                    <td scope="col">
                                        <label for="Signes2"> Pâleur palmaire</label><br>
                                        <input type="checkbox" id="pcm67" name="pcmi67" value="67"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=67";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2"> Sévère</label><br>
                                        <input type="checkbox" id="pcm68" name="pcmi68" value="68"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=68";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3"> Légère</label><br>
                                        <input type="checkbox" id="pcm69" name="pcmi69" value="69"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=69";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes4"> Absente (Pas de pâleur)</label><br><br><br>
                                    </td>
                                </tr>
                                <tr bgcolor="#FEFEFE">
                                    <td scope="col">
                                        <input type="checkbox" id="pcm70" name="pcmi70" value="70"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=70";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes1"> Anémie sévère</label><br>
                                        <input type="checkbox" id="pcm71" name="pcmi71" value="71"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=71";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2"> Anémie Légère</label><br>
                                        <input type="checkbox" id="pcm72" name="pcmi72" value="72"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=72";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3"> Pas d'anémie </label><br>
                                    </td>
                                </tr>
                            </table>
                        </details>
                        <details style="width:20.5%;float:left;">
                            <summary>Etat Nutritionnel</summary>
                            <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0"
                                cellpadding="0">
                                <tr bgcolor="#FFF">
                                    <td scope="col">
                                        <label for="Signes2" style="float:left;margin-left:5px;"> Œdème des deux
                                            pieds?</label>
                                        <input type="radio" style="float:left;margin-left:0px;" id="pcm73" name="pcmi73"
                                            value="73"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=73";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Oui&nbsp;</label>
                                        <input type="radio" style="float:left;margin-left:5px;" id="pcm73" name="pcmi73"
                                            value="73"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                        <label for="Signes3"> &nbsp;No</label> <br>
                                        <label for="Signes2" style="float:left;margin-left:5px;"> Signe de
                                            gravite?</label>
                                        <input type="radio" style="float:left;margin-left:0px;" id="pcm74" name="pcmi74"
                                            value="74"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=74";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Oui&nbsp;</label>
                                        <input type="radio" style="float:left;margin-left:5px;" id="pcm74" name="pcmi74"
                                            value="74"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                        <label for="Signes3"> &nbsp;No</label> <br>
                                        <label for="Signes2"> MUAC (en mm) <input type="text" size="3" id="pcm75"
                                                name="75"
                                                onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=75";
													$retval_select = mysqli_query($link, $select);
													if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
														while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
															echo 'value="' . $rowselect['value'] . '"';
														}
													}
													?> /></label><br>
                                        <table style="font-size:13px;margin:5px;" widtd="0" border="1" cellspacing="0"
                                            cellpadding="0">
                                            <tr>
                                                <td>SD</td>
                                                <td>P/T</td>
                                                <td>T/A</td>
                                                <td>P/A</td>
                                            </tr>
                                            <tr>
                                                <td>≤ -3</td>
                                                <td> <input type="checkbox" id="pcm76" name="pcmi76" value="76"
                                                        onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=76";
															$retval_select = mysqli_query($link, $select);
															if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
																echo 'checked';
															}
															?>>
                                                <td> <input type="checkbox" id="pcm77" name="pcmi77" value="77"
                                                        onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=77";
															$retval_select = mysqli_query($link, $select);
															if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
																echo 'checked';
															}
															?>>
                                                <td> <input type="checkbox" id="pcm78" name="pcmi78" value="78"
                                                        onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=78";
															$retval_select = mysqli_query($link, $select);
															if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
																echo 'checked';
															}
															?>>
                                            </tr>
                                            <tr>
                                                <td>Entre -2 et -3</td>
                                                <td> <input type="checkbox" id="pcm79" name="pcmi79" value="79"
                                                        onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=79";
															$retval_select = mysqli_query($link, $select);
															if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
																echo 'checked';
															}
															?>>
                                                <td> <input type="checkbox" id="pcm80" name="pcmi80" value="80"
                                                        onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=80";
															$retval_select = mysqli_query($link, $select);
															if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
																echo 'checked';
															}
															?>>
                                                <td> <input type="checkbox" id="pcm81" name="pcmi81" value="81"
                                                        onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=81";
															$retval_select = mysqli_query($link, $select);
															if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
																echo 'checked';
															}
															?>>
                                            </tr>
                                            <tr>
                                                <td>≥-2</td>
                                                <td> <input type="checkbox" id="pcm82" name="pcmi82" value="82"
                                                        onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=82";
															$retval_select = mysqli_query($link, $select);
															if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
																echo 'checked';
															}
															?>>
                                                <td> <input type="checkbox" id="pcm83" name="pcmi83" value="83"
                                                        onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=83";
															$retval_select = mysqli_query($link, $select);
															if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
																echo 'checked';
															}
															?>>
                                                <td> <input type="checkbox" id="pcm84" name="pcmi84" value="84"
                                                        onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=84";
															$retval_select = mysqli_query($link, $select);
															if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
																echo 'checked';
															}
															?>>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                <tr bgcolor="#FEFEFE">
                                    <td scope="col">
                                        <input type="checkbox" id="pcm85" name="pcmi85" value="85"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=85";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes1">Malnutrition Aigue sévère avec complication</label><br>
                                        <input type="checkbox" id="pcm86" name="pcmi86" value="86"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=86";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2"> Malnutrition Aigue modérée avec complication</label><br>
                                        <input type="checkbox" id="pcm87" name="pcmi87" value="87"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=87";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3"> Malnutrition Aigue sévère sans complication</label><br>
                                        <input type="checkbox" id="pcm88" name="pcmi88" value="88"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=88";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes4"> Malnutrition Aigue modérée sans complication</label><br>
                                        <input type="checkbox" id="pcm89" name="pcmi89" value="89"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=89";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Malnutrition chronique sévère</label><br>
                                        <input type="checkbox" id="pcm90" name="pcmi90" value="90"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=90";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes6"> Malnutrition chronique modérée</label><br>
                                        <input type="checkbox" id="pcm91" name="pcmi91" value="91"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=91";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes7"> Pas de Malnutrition</label><br>
                                    </td>
                                </tr>
                            </table>
                        </details>
                        <details style="width:55%;float:left;">
                            <summary>Infection à VIH</summary>
                            <table style="font-size:13px; margin:5px;" width="98%" border="1" cellspacing="0"
                                cellpadding="0">
                                <tr bgcolor="#E5E5E5">
                                    <td scope="col">
                                        <label for="Signes2"> - Sérologie de l'enfant:</label><br>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm92"
                                            name="pcmi92" value="92"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=92";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> (+)&nbsp;</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm93"
                                            name="pcmi93" value="93"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=93";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> (-)</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm94"
                                            name="pcmi94" value="94"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=94";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Non disponible</label>
                                        <br> <br>
                                        <label for="Signes2"> Si positif, enfant à 9 mois?</label><br>
                                        <input type="radio" style="float:left;margin-left:5px;" id="pcm95" name="pcmi95"
                                            value="95"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=95";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:3px;"> Oui&nbsp;</label>
                                        <input type="radio" style="float:left;margin-left:5px;" id="pcm95" name="pcmi95"
                                            value="95"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                        <label for="Signes3" style="float:left;margin-left:3px;"> No</label> <br> <br>
                                        <label for="Signes2"> Si positif, enfant à 24 mois?</label><br>
                                        <input type="radio" style="float:left;margin-left:5px;" id="pcm96" name="pcmi96"
                                            value="96"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:3px;"> Oui&nbsp;</label>
                                        <input type="radio" style="float:left;margin-left:5px;" id="pcm96" name="pcmi96"
                                            value="96"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                        <label for="Signes3" style="float:left;margin-left:3px;"> No</label> <br> <br>
                                        <label for="Signes2"> - PCR à 6 semaines:</label><br>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm97"
                                            name="pcmi97" value="97"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=97";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> (+)&nbsp;</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm98"
                                            name="pcmi98" value="98"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=98";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> (-)</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm99"
                                            name="pcmi99" value="99"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=99";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Non disponible</label>
                                        <br> <br>
                                        <label for="Signes2"> - PCR de confirmation:</label><br>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm100"
                                            name="pcmi100" value="100"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=100";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> (+)&nbsp;</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm101"
                                            name="pcmi101" value="101"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=101";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> (-)</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm102"
                                            name="pcmi102" value="102"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=102";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Non disponible</label>
                                        <br> <br>



                                    </td>
                                    <td>
                                        <label for="Signes2">- Sérologie de la mère:</label><br>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm103"
                                            name="pcmi103" value="103"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=103";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> (+)&nbsp;</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm104"
                                            name="pcmi104" value="104"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=104";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> (-)</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm105"
                                            name="pcmi105" value="105"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=105";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Non disponible</label>
                                        <br> <br>
                                        <label for="Signes2"> - Sérologie du père:</label><br>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm106"
                                            name="pcmi106" value="106"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=106";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> (+)&nbsp;</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm107"
                                            name="pcmi107" value="107"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=107";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> (-)</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm108"
                                            name="pcmi108" value="108"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=108";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Non disponible</label>
                                        <br> <br>


                                        <!--
												<label for="Signes3"> <b>Rechercher les signes du VIH symptomatique</b></label> <br> <br>
												<input type="checkbox" id="pcm109" name="pcmi109" value="109" onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=109";
																																																											$retval_select = mysqli_query($link, $select);
																																																											if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
																																																												echo 'checked';
																																																											}
																																																											?>>
												<label for="Signes1"> Pneumonie actuelle</label><br>
												<input type="checkbox" id="pcm110" name="pcmi110" value="110" onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=110";
																																																											$retval_select = mysqli_query($link, $select);
																																																											if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
																																																												echo 'checked';
																																																											}
																																																											?>>
												<label for="Signes2"> Diarrhée persistante actuelle ou dans les 3 deniers</label><br>
												<input type="checkbox" id="pcm111" name="pcmi111" value="111" onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=111";
																																																											$retval_select = mysqli_query($link, $select);
																																																											if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
																																																												echo 'checked';
																																																											}
																																																											?>>
												<label for="Signes3"> Ecoulement d'oreille actuel ou dans le passé</label><br>
												<input type="checkbox" id="pcm112" name="pcmi112" value="112" onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=112";
																																																											$retval_select = mysqli_query($link, $select);
																																																											if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
																																																												echo 'checked';
																																																											}
																																																											?>>
												<label for="Signes4"> Malnutrition</label><br>
												<input type="checkbox" id="pcm113" name="pcmi113" value="113" onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=113";
																																																											$retval_select = mysqli_query($link, $select);
																																																											if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
																																																												echo 'checked';
																																																											}
																																																											?>>
												<label for="Signes5"> Tuberculose</label><br>
												<input type="checkbox" id="pcm114" name="pcmi114" value="114" onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=114";
																																																											$retval_select = mysqli_query($link, $select);
																																																											if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
																																																												echo 'checked';
																																																											}
																																																											?>>
												<label for="Signes5"> Ganglions sur deux aires ou plus</label><br>
												<input type="checkbox" id="pcm115" name="pcmi115" value="115" onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=115";
																																																											$retval_select = mysqli_query($link, $select);
																																																											if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
																																																												echo 'checked';
																																																											}
																																																											?>>
												<label for="Signes5"> Muguet bucal</label><br>
												<input type="checkbox" id="pcm116" name="pcmi116" value="116" onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=116";
																																																											$retval_select = mysqli_query($link, $select);
																																																											if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
																																																												echo 'checked';
																																																											}
																																																											?>>
												<label for="Signes5"> Gonflement des parotides</label><br> -->
                                    </td>

                                </tr>
                                <tr bgcolor="#FEFEFE">
                                    <td scope="col" colspan="2">
                                        <input type="checkbox" id="pcm117" name="pcmi117" value="117"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=117";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes1"> Infection VIH confirmée</label><br>
                                        <input type="checkbox" id="pcm118" name="pcmi118" value="118"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=118";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2"> Infection VIH Possible et/ou exposition au VIH</label><br>
                                        <input type="checkbox" id="pcm217" name="pcmi217" value="217"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=217";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2"> Infection VIH probable</label><br>
                                        <input type="checkbox" id="pcm119" name="pcmi119" value="119"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=119";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3"> Pas d'infection à VIH</label><br>
                                    </td>
                                </tr>
                            </table>
                        </details>
                    </section>
                </DIV>
                <DIV class="col-md-11" ID="GroupName4Div"
                    STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
                    <section class="questions">
                        <details style="width:72%;float:left;">
                            <summary>Risque de TB</summary>
                            <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0"
                                cellpadding="0">
                                <tr bgcolor="#FFF">
                                    <td scope="col">
                                        <input type="checkbox" id="pcm120" name="pcmi120" value="120"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=120";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes1"> Contact avec TPB+</label><br>
                                        <input type="checkbox" id="pcm121" name="pcmi121" value="121"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=121";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2"> Toux depuis 14 jours ou plus</label><br>
                                        <input type="checkbox" id="pcm122" name="pcmi122" value="122"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=122";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3"> Fièvre depuis 14 jours ou plus</label><br>
                                        <input type="checkbox" id="pcm123" name="pcmi123" value="123"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=123";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes4"> Perte de poids ou pas de gain ponderale</label><br>
                                        <label for="Signes2" style="float:left;margin-left:5px;"> <b>Risque de
                                                TB:</b></label><br>
                                        <input type="radio" style="float:left;margin-left:5px;" id="pcm124"
                                            name="pcmi124" value="124"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=124";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:3px;"> Haut&nbsp;</label>
                                        <input type="radio" style="float:left;margin-left:5px;" id="pcm124"
                                            name="pcmi124" value="124"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                        <label for="Signes3" style="float:left;margin-left:3px;"> Faible</label> <br>
                                        <br>
                                        <input type="checkbox" id="pcm125" name="pcmi125" value="125"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=125";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Toux depuis 14 jours ou plus malgré traitement <br>
                                            Amoxicilline pdt 5 jrs</label><br>
                                        <input type="checkbox" id="pcm126" name="pcmi126" value="126"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=126";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Fièvre depuis 14 jours ou plus malgré le traitement Amoxy
                                            pdt 5 jrs,<br>
                                            GE(-) et absence d'autres causes</label><br><br>
                                        <label for="Signes2" style="float:left;margin-left:5px;"> - Microscopie, Culture
                                            ou Genexpert:</label><br>
                                        <input type="radio" style="float:left;margin-left:5px;" id="pcm127"
                                            name="pcmi127" value="127"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=127";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> (+)</label>
                                        <input type="radio" style="float:left;margin-left:25px;" id="pcm127"
                                            name="pcmi127" value="127"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                        <label for="Signes3" style="float:left;margin-left:5px;"> (-)</label> <br> <br>
                                    </td>
                                    <td>
                                        <label for="Signes2"> - RX Thorax Suggestive:</label><br>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm128"
                                            name="pcmi128" value="128"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=128";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Oui&nbsp;</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm129"
                                            name="pcmi129" value="129"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=129";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Non</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm130"
                                            name="pcmi130" value="130"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=130";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Non disponible</label>
                                        <br> <br>
                                        <label for="Signes2">- IDR</label><br>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm131"
                                            name="pcmi131" value="131"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=131";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> (+)&nbsp;</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm132"
                                            name="pcmi132" value="132"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=132";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> (-)</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm133"
                                            name="pcmi133" value="133"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=133";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Non disponible</label>
                                        <br> <br>
                                        <label for="Signes2"> - Sérologie VIH</label><br>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm135"
                                            name="pcmi135" value="135"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=135";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> (+)&nbsp;</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm136"
                                            name="pcmi136" value="136"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=136";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> (-)</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm134"
                                            name="pcmi134" value="134"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=134";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Non disponible</label>
                                        <br> <br>
                                    </td>

                                </tr>
                                <tr bgcolor="#FEFEFE">
                                    <td scope="col" colspan="2">
                                        <input type="checkbox" id="pcm137" name="pcmi137" value="137"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=137";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes1"> TB Pulmonaire Bactériologiquement confirmé</label><br>
                                        <input type="checkbox" id="pcm138" name="pcmi138" value="138"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=138";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2"> TB Pulmonaire Cliniquement Diagnostiqué</label><br>
                                        <input type="checkbox" id="pcm139" name="pcmi139" value="139"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=139";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3"> Exposition à la TB</label><br>
                                        <input type="checkbox" id="pcm140" name="pcmi140" value="140"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=140";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes4"> TB Possible</label><br>
                                        <input type="checkbox" id="pcm141" name="pcmi141" value="141"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=141";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> TB peu Probable</label><br>
                                    </td>
                                </tr>
                            </table>
                        </details>
                        <details style="width:35.5%;float:left;">
                            <summary>Etat vaccinal</summary>
                            <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0"
                                cellpadding="0">
                                <tr bgcolor="#FFF">
                                    <td scope="col">
                                        <input type="checkbox" id="pcm142" name="pcmi142" value="142"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=142";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes1"> BCG</label><br>
                                        <label for="Signes1"> - Polio:</label><br>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm143"
                                            name="pcmi143" value="143"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=143";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2" style="float:left;margin-left:5px;"> 0</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm144"
                                            name="pcmi144" value="144"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=144";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2" style="float:left;margin-left:5px;"> 1</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm145"
                                            name="pcmi145" value="145"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=145";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2" style="float:left;margin-left:5px;"> 2</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm146"
                                            name="pcmi146" value="146"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=146";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2" style="float:left;margin-left:5px;"> 3 +IPV</label><br><br>
                                        <label for="Signes2"> - Pentavalent:</label><br>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm147"
                                            name="pcmi147" value="147"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=147";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> 1</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm148"
                                            name="pcmi148" value="148"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=148";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes4" style="float:left;margin-left:5px;"> 2</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm149"
                                            name="pcmi149" value="149"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=149";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes4"> 3</label><br>
                                        <label for="Signes2">- Rotavirus:</label><br>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm150"
                                            name="pcmi150" value="150"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=150";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> 1</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm151"
                                            name="pcmi151" value="151"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=151";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes4" style="margin-left:5px;"> 2</label><br>
                                        <label for="Signes2">- PCV:</label><br>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm152"
                                            name="pcmi152" value="152"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=152";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> 1</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm153"
                                            name="pcmi153" value="153"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=153";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes4" style="float:left;margin-left:5px;"> 2</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm154"
                                            name="pcmi154" value="154"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=154";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> 3</label><br><br>
                                        <label for="Signes2">- Anti Rougeole et Rubéole:</label><br>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm155"
                                            name="pcmi155" value="155"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=155";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;">9 mois</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm156"
                                            name="pcmi156" value="156"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=156";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes4"> 15 mois</label><br>
                                    </td>
                                </tr>
                                <tr bgcolor="#FEFEFE">
                                    <td scope="col">
                                        <input type="checkbox" id="pcm157" name="pcmi157" value="157"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=157";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes1"> Vaccins à administrer ce jour: <br> <input type="date"
                                                size="10" placeholder="Enter Date (YYYY-MM-DD)" id="pcm158" name="158"
                                                onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=158";
													$retval_select = mysqli_query($link, $select);
													if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
														while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
															echo 'value="' . $rowselect['comment'] . '"';
														}
													}
													?> /></label><br>
                                    </td>
                                </tr>
                            </table>
                        </details>
                        <details style="width:35.5%;float:left;">
                            <summary>Vitamine A et Déparasitage</summary>
                            <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0"
                                cellpadding="0">
                                <tr bgcolor="#FFF">
                                    <td>
                                        -Enfant age de 6 derniers mois ou plus?<br><br>
                                        &nbsp;
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm161"
                                            name="pcmi161" value="161"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=161";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Oui&nbsp;</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm164"
                                            name="pcmi164" value="164"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=164";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> No</label> <br><br>
                                        -Vit A reçu au cours <br> des 6 derniers mois<br><br>
                                        &nbsp;
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm159"
                                            name="pcmi159" value="159"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=159";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Oui&nbsp;</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm160"
                                            name="pcmi160" value="160"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=160";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> No</label> <br><br>
                                        <!-- &nbsp;<?= $pcmi->infection161 ?>&nbsp;N/A<br><br> -->
                                        - Mebendazole/ Albendazole<br> reçu au cours<br><br> des 6 derniers mois<br>
                                        &nbsp;
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm162"
                                            name="pcmi162" value="162"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=162";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Oui&nbsp;</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm163"
                                            name="pcmi163" value="163"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=163";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> No</label>
                                        <!-- &nbsp;<?= $pcmi->infection164 ?>&nbsp;N/A<br><br><br><br><br><br><br><br> -->
                                    </td>
                                </tr>
                                <tr bgcolor="#FEFEFE">
                                    <td scope="col">
                                        <input type="checkbox" id="pcm165" name="pcmi165" value="165"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=165";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes1"> Vitamine A à administrer ce jour. <br> <input type="date"
                                                size="6" placeholder="Enter Date" id="pcm166" name="166"
                                                onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=166";
													$retval_select = mysqli_query($link, $select);
													if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
														while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
															echo 'value="' . $rowselect['comment'] . '"';
														}
													}
													?> /></label><br>
                                        <input type="checkbox" id="pcm167" name="pcmi167" value="167"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=167";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2"> Déparasitage à administrer ce jour. <br> <input
                                                type="date" size="6" placeholder="Enter Date" id="pcm168" name="168"
                                                onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=168";
													$retval_select = mysqli_query($link, $select);
													if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
														while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
															echo 'value="' . $rowselect['comment'] . '"';
														}
													}
													?> /></label><br>
                                    </td>
                                </tr>
                            </table>
                        </details>
                    </section>
                </DIV>
                <DIV class="col-md-11" ID="GroupName5Div"
                    STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
                    <section class="questions">
                        <details style="width:32%;float:left;">
                            <summary>Evaluer l'alimentation</summary>
                            <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0"
                                cellpadding="0">
                                <tr bgcolor="#FFF">
                                    <td scope="col">
                                        <label for="Signes2"> - Allaitement au sein:</label><br>
                                        <input type="radio" style="float:left;margin-left:5px;" id="pcm169"
                                            name="pcmi169" value="169"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=169";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Oui&nbsp;</label>
                                        <input type="radio" style="float:left;margin-left:5px;" id="pcm169"
                                            name="pcmi169" value="169"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                        <label for="Signes3"> No</label> <br> <br>
                                        <label for="Signes2">Si oui, la nuit?</label><br>
                                        <input type="radio" style="float:left;margin-left:5px;" id="pcm170"
                                            name="pcmi170" value="170"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=170";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Oui&nbsp;</label>
                                        <input type="radio" style="float:left;margin-left:5px;" id="pcm170"
                                            name="pcmi170" value="170"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                        <label for="Signes3"> No</label> <br> <br>
                                        <label for="Signes2">Nbre de fois en 24h: <input type="text" size="3"
                                                id="pcm171" name="171"
                                                onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=171";
													$retval_select = mysqli_query($link, $select);
													if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
														while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
															echo 'value="' . $rowselect['value'] . '"';
														}
													}
													?> /></label><br>
                                        <label for="Signes2">- Autres aliments et liquides:</label><br>
                                        <input type="radio" style="float:left;margin-left:5px;" id="pcm172"
                                            name="pcmi172" value="172"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=172";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Oui&nbsp;</label>
                                        <input type="radio" style="float:left;margin-left:5px;" id="pcm172"
                                            name="pcmi172" value="172"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                        <label for="Signes3" style="float:left;margin-left:5px;"> No</label> <br> <br>
                                        <label for="Signes5"> -Si oui lesquels? <input type="text" size="3" id="pcm173"
                                                name="173"
                                                onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=173";
													$retval_select = mysqli_query($link, $select);
													if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
														while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
															echo 'value="' . $rowselect['comment'] . '"';
														}
													}
													?> /></label><br>
                                        <label for="Signes5"> Nbre de fois en 24h: <input type="text" size="3"
                                                id="pcm174" name="174"
                                                onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=174";
													$retval_select = mysqli_query($link, $select);
													if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
														while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
															echo 'value="' . $rowselect['value'] . '"';
														}
													}
													?> /></label><br>
                                        <label for="Signes5"> - Si malnutrition, quantité <br>par repas <input
                                                type="text" size="3" id="pcm175" name="175"
                                                onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=175";
													$retval_select = mysqli_query($link, $select);
													if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
														while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
															echo 'value="' . $rowselect['value'] . '"';
														}
													}
													?> /></label><br>
                                        <label for="Signes5"> - Qui fait manger l'enfant?
                                            <select id="pcm176" name="176"
                                                onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)">
                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=176";
													$retval_select = mysqli_query($link, $select);
													if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
														while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
															echo '<option value="' . $rowselect['comment'] . '">' . $rowselect['comment'] . '</option>';
														}
													}
													?>
                                                <option value="">--Select--</option>
                                                <option value="mere">Mère</option>
                                                <option value="autre">Autre</option>
                                            </select></label><br><br>
                                        <label for="Signes5"> Comment?
                                            <select id="pcm177" name="177"
                                                onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)">
                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=177";
													$retval_select = mysqli_query($link, $select);
													if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
														while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
															echo '<option value="' . $rowselect['comment'] . '">' . $rowselect['comment'] . '</option>';
														}
													}
													?>
                                                <option value="">--Select--</option>
                                                <option value="assiste">Assisté</option>
                                            </select></label><br><br>
                                    </td>
                                </tr>
                                <tr bgcolor="#FEFEFE">
                                    <td scope="col">
                                        <input type="checkbox" id="pcm178" name="pcmi178" value="178"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=178";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes1"> Problème d'alimentation</label><br>
                                        <input type="checkbox" id="pcm179" name="pcmi179" value="179"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=179";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2"> Pas de Problème d'alimentation</label><br>
                                    </td>
                                </tr>
                            </table>
                        </details>
                        <details style="width:32%;float:left;">
                            <summary>Autres problemes</summary>
                            <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0"
                                cellpadding="0">
                                <tr bgcolor="#FFF">
                                    <td scope="col" rowspan="2">
                                        <input type="checkbox" id="pcm180" name="pcmi180" value="180"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=180";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes1"> Eruption cutanée non spécifique</label><br>
                                        <input type="checkbox" id="pcm395" name="pcmi395" value="395"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=395";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2"> Infection cutanée Gale</label><br>
                                        <input type="checkbox" id="pcm181" name="pcmi181" value="181"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=181";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3"> Infections cutanées Mycoses Superficielles</label><br>
                                        <input type="checkbox" id="pcm182" name="pcmi182" value="182"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=182";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes4"> Infections cutanées autres</label><br>
                                        <input type="checkbox" id="pcm183" name="pcmi183" value="183"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=183";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Parassitoses intestinales Méningite presumee</label><br>
                                        <input type="checkbox" id="pcm184" name="pcmi184" value="184"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=184";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Infections des dents et des gencives</label><br>
                                        <input type="checkbox" id="pcm185" name="pcmi185" value="185"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=185";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Infections des voies urinaires</label><br>
                                        <input type="checkbox" id="pcm186" name="pcmi186" value="186"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=186";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Intoxications alimentaires</label><br>
                                        <input type="checkbox" id="pcm187" name="pcmi187" value="187"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=187";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Fractures</label><br>
                                        <input type="checkbox" id="pcm188" name="pcmi188" value="188"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=188";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Traumatismes physiques, autres que les
                                            Fractures</label><br>
                                        <input type="checkbox" id="pcm189" name="pcmi189" value="189"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=189";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Autre problemes & préciser</label><br>
                                        <input required type="text" size="3" id="pcm189" name="189"
                                            onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=189";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
														echo 'value="' . $rowselect['comment'] . '"';
													}
												}
												?> />
                                    </td>
                                </tr>

                            </table>
                        </details>
                    </section>
                </DIV>
                <DIV class="col-md-11" ID="GroupName6Div"
                    STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
                    <section class="questions">

                        <details style="width:32%;float:left;">
                            <summary>Conseils à la mère ou tuteur</summary>
                            <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0"
                                cellpadding="0">
                                <tr bgcolor="#FFF">
                                    <td scope="col" rowspan="2">
                                        <input type="checkbox" id="pcm190" name="pcmi190" value="190"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=190";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes1"> Allaitement</label><br>
                                        <input type="checkbox" id="pcm191" name="pcmi191" value="191"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=191";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2"> Chauffer l'enfant</label><br>
                                        <input type="checkbox" id="pcm192" name="pcmi192" value="192"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=192";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3"> Espacement des naissances</label><br>
                                        <input type="checkbox" id="pcm193" name="pcmi193" value="193"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=193";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes4"> Alimentation</label><br>
                                        <input type="checkbox" id="pcm194" name="pcmi194" value="194"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=194";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Position au sein </label><br>
                                        <input type="checkbox" id="pcm397" name="pcmi397" value="397"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=397";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												} else {
													echo '****';
												}
												?>>
                                        <label for="Signes5"> Traitement à domicile</label><br>

                                        <label for="Signes5">&nbsp; Quand revenir:<input type="date" size="6"
                                                placeholder="Enter Date" id="pcm398" name="398"
                                                onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=398";
													$retval_select = mysqli_query($link, $select);
													if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
														while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
															echo 'value="' . $rowselect['comment'] . '"';
														}
													}
													?> /></label><br>

                                    </td>
                                </tr>
                                <tr bgcolor="#FEFEFE">

                                </tr>
                            </table>
                        </details>
                        <details style="width:32%;float:left;">
                            <summary>Quand revenir immédiatement</summary>
                            <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0"
                                cellpadding="0">
                                <tr bgcolor="#FFF">
                                    <td scope="col" rowspan="2">
                                        <input type="checkbox" id="pcm195" name="pcmi195" value="195"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=195";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes1"> Est incapable de</label><br>
                                        <input type="checkbox" id="pcm196" name="pcmi196" value="196"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=196";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2"> Devient plus malade</label><br>
                                        <input type="checkbox" id="pcm197" name="pcmi197" value="197"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=197";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3"> Dèveloppe de la</label><br>
                                        <input type="checkbox" id="pcm198" name="pcmi198" value="198"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=198";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes4"> Respiration rapide</label><br>
                                        <input type="checkbox" id="pcm199" name="pcmi199" value="199"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=199";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Respiration difficile</label><br>
                                        <input type="checkbox" id="pcm200" name="pcmi200" value="200"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=200";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Sang dans les selles</label><br>
                                        <input type="checkbox" id="pcm201" name="pcmi201" value="201"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=201";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Boit difficilement</label><br>
                                    </td>
                                </tr>
                                <tr bgcolor="#FEFEFE">

                                </tr>
                            </table>
                        </details>
                    </section>
                </DIV>
                <DIV class="col-md-11" ID="GroupName7Div"
                    STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
                    <section class="questions">
                        <details style="width:42%;float:left;">
                            <summary>SUIVI</summary>
                            <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0"
                                cellpadding="0">
                                <tr bgcolor="#FFF">
                                    <td scope="col" rowspan="2">
                                        <label for="Signes2"> Fait le <input type="date" size="6"
                                                placeholder="Enter Date" id="pcm203" name="203"
                                                onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=203";
													$retval_select = mysqli_query($link, $select);
													if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
														while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
															echo 'value="' . $rowselect['comment'] . '"';
														}
													}
													?> /></label><br><br>
                                        <label for="Signes2"> <b>-Résultat:</b></label><br>
                                        <input type="checkbox" id="pcm204" name="pcmi204" value="204"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=204";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes1"> Amélioré</label><br>
                                        <input type="checkbox" id="pcm205" name="pcmi205" value="205"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=205";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes2"> Détérioré</label><br>
                                        <input type="checkbox" id="pcm206" name="pcmi206" value="206"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=206";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes3"> Stationnaire</label><br>
                                        <input type="checkbox" id="pcm207" name="pcmi207" value="207"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=207";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes4"> Non documenté</label><br>
                                        <input type="checkbox" id="pcm208" name="pcmi208" value="208"
                                            onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=208";
												$retval_select = mysqli_query($link, $select);
												if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
													echo 'checked';
												}
												?>>
                                        <label for="Signes5"> Décédé</label><br>
                                        <label for="Signes5"> Conduite à tenir:<input type="date" size="6"
                                                placeholder="Enter Date" id="pcm209" name="209"
                                                onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=209";
													$retval_select = mysqli_query($link, $select);
													if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
														while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
															echo 'value="' . $rowselect['comment'] . '"';
														}
													}
													?> /></label><br>
                                    </td>
                                </tr>
                                <tr bgcolor="#FEFEFE">

                                </tr>
                            </table>
                        </details>
                        <details style="width:42%;float:left;">
                            <summary>Nom, Prenom et Signature du Prestataire</summary>
                            <table width="94%" border="1" cellspacing="0" cellpadding="0">
                                <tr bgcolor="#FFF">
                                    <center>
                                        <?php
											echo '<span style="font-size:20px; margin:15px;">' . $fullname . '</span>';
											?>
                                    </center>
                                </tr>
                                <tr bgcolor="#FEFEFE">
                                    <center>
                                        <?php
											// $clt = json_decode(file_get_contents('../../database/users.json'));
											// foreach($clt as $user){
											//     if($user->fullname==$fullname){
											//         $sign = $user->signature;
											//         $z = explode('=', $sign);
											//         $y = $z[1];
											//         $w = explode('&', $y);
											//         $t = $w[0];
											//         echo '<img style="width:150px; height:49px;border:0px solid #f00; background-color:#fff;" src="' . $t . '"/>';
											//     }
											// }
											$sig = "SELECT * FROM signatures WHERE client_id='$use_id'";
											$retval = mysqli_query($link, $sig);
											if (!$retval) {
												die('Could not get data: ' . mysqli_error($link));
											}
											while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
												$sign = $row['signature'];
												$z = explode('=', $sign);
												$y = $z[1];
												$w = explode('&', $y);
												$t = $w[0];
												echo '<img style="width:150px; height:49px;border:0px solid #f00; background-color:#fff;" src="' . $t . '"/>';
											}
											?>
                                    </center>
                                </tr>
                            </table>
                        </details>
                    </section>
                </DIV>
                <!-- <IFRAME ID="GroupName1Div"
						STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px;"
						src="../consultation/tabs-new-suggest.php?id=<?php echo $id; ?>&insu=<?php echo $insurance; ?>&date=<?php echo $date; ?>&categorie=<?php echo $categorie; ?>&service=<?php echo $service; ?>&uid=<?php echo $use_id; ?>">
					</IFRAME> -->

                <IFRAME ID="GroupName8Div"
                    STYLE="display:block;background-color:#FFF; top: 9%; width: 98%; height: 642px;"
                    src="../consultation/tabs-new-consult.php?id=<?php echo $id; ?>&insu=<?php echo $insurance; ?>&date=<?php echo $date; ?>&categorie=<?php echo $categorie; ?>&service=<?php echo $service; ?>&uid=<?php echo $use_id; ?>"></IFRAME>
                <?php
					//////////////////////////////////////voucher-numbering//////////////////////////////////////////////////
					if (!empty($date)) {
						$az = mysqli_query($link, "SELECT DISTINCT voucher_no FROM orders WHERE client_id='$id' AND period='$period' AND date='$date' AND insured=1");
						if (!$az) {
							die('Could not Insert data: 8' . mysqli_error($link));
						}
						while ($rowv = mysqli_fetch_array($az, MYSQLI_ASSOC)) {
							$numb = $rowv['voucher_no'];
						}

						if ($insu == 'MUSA') {
							echo '<iframe style="position:absolute; border: 0px solid #F00; height: 0px; width: 0px; background-color: #FFF; top:292px; left:500px;" src="../numbering.php?id=' . $id . '&date=' . $date . '&insu=' . $insu . '"></iframe>';
						}
					}
					//////////////////////////////////////end-of-voucher-numbering//////////////////////////////////////////////////
					?>
                <DIV class="col-md-11" ID="GroupName10Div"
                    STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
                    <?php
						if (isset($_GET['code']) || isset($_POST['code'])) {
							$code = $_GET['code'] or $code = $_POST['code'];
							$defper = "SELECT DISTINCT client_id, insurance, insurance_code, beneficiary FROM clients WHERE insurance_code='$code' OR client_id='$code' ";
							$retvalper = mysqli_query($link, $defper);
							if (!$retvalper) {
								die('Could not get data: ' . mysqli_error($link));
							}
							while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
								$id = $defrowper['client_id'];
								echo '<b style="text-transform:uppercase;color:#000;"><center>' . $defrowper['beneficiary'] . ' - ' . $defrowper['insurance_code'] . ' - [' . $defrowper['insurance'] . '] - #' . $id . '</center></b>';
								echo '<hr>';
								echo '<center><table width="98%" class="table table-striped table-hover table-sm table-bordered text-dark" cellspacing="0" cellpadding="0">
                                                            <thead bgcolor="#09c" style="color:#fff;">
                                                            <th>MEDICAMENTS</th>
                                                            <th>Qty</th>
                                                            <th>Unit Price</th>
                                                            <th colspan="0">Total</th>
                                                            <th colspan="">Consummation Date</th>
                                                            <th colspan="2">Time</th>
                                                            </thead>';
								$defper = "SELECT * FROM orders WHERE client_id=$id AND type IN ('med','consommable') ORDER BY time DESC ";
								$retvalper = mysqli_query($link, $defper);
								if (!$retvalper) {
									die('Could not get data: ' . mysqli_error($link));
								}
								while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
									$typ = $defrowper['type'];
									$it = $defrowper['item'];
									$oid = $defrowper['order_id'];
									echo '<form action="clients.php" method="post">';
									if ($typ == 'consommable') {
										$defpe = "SELECT name_consommable,orders.quantity,orders.unityp,order_id,orders.date,orders.time FROM orders,consommables WHERE orders.client_id=$id AND orders.item=consommables.id AND orders.item='$it' AND orders.order_id='$oid' ORDER BY orders.time DESC ";
										$retvalpe = mysqli_query($link, $defpe);
										if (!$retvalpe) {
											die('Could not get data: ' . mysqli_error($link));
										}
										while ($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC)) {
											echo '<tr>';
											echo '<td>' . $defrowpe['name_consommable'] . '</td>';
											echo '<td class="cent">' . $defrowpe['quantity'] . '</td>';
											echo '<td class="cent">' . $defrowpe['unityp'] . '</td>';
											$t = $defrowpe['quantity'] * $defrowpe['unityp'];
											echo '<td class="cent">' . $t . '</td>';
											echo '<input type="hidden" name="order" value="' . $defrowpe['order_id'] . '">';
											echo '<input type="hidden" name="client2" value="' . $id . '">';
											echo '<td class="cent">' . $defrowpe['date'] . '</td>';
											echo '<td class="cent">' . $defrowpe['time'] . '</td>';
											echo '</form>';
											echo '</tr>';
										}
									}

									if ($typ == 'med') {
										$defpe = "SELECT description,orders.quantity,orders.unityp,order_id,orders.date,orders.time FROM orders,products WHERE orders.client_id=$id AND orders.item=products.prod_id AND orders.item='$it' AND orders.order_id='$oid' ORDER BY orders.time DESC ";
										$retvalpe = mysqli_query($link, $defpe);
										if (!$retvalpe) {
											die('Could not get data: ' . mysqli_error($link));
										}
										while ($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC)) {
											echo '<tr>';
											echo '<td>' . $defrowpe['description'] . '</td>';
											echo '<td class="cent">' . $defrowpe['quantity'] . '</td>';
											echo '<td class="cent">' . $defrowpe['unityp'] . '</td>';
											$t = $defrowpe['quantity'] * $defrowpe['unityp'];
											echo '<td class="cent">' . $t . '</td>';
											echo '<input type="hidden" name="order" value="' . $defrowpe['order_id'] . '">';
											echo '<input type="hidden" name="client2" value="' . $id . '">';
											echo '<td class="cent">' . $defrowpe['date'] . '</td>';
											echo '<td class="cent">' . $defrowpe['time'] . '</td>';
											echo '</form>';
											echo '</tr>';
										}
									}

									if ($typ == 'soins' || $typ == 'ambulance' || $typ == 'consultation' || $typ == 'laboratoire' || $typ == 'hospitalisation') {
										$defpe = "SELECT act,orders.quantity,orders.unityp,order_id,orders.date,orders.time FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.item='$it' AND orders.order_id='$oid' ORDER BY orders.time DESC ";
										$retvalpe = mysqli_query($link, $defpe);
										if (!$retvalpe) {
											die('Could not get data: ' . mysqli_error($link));
										}
										while ($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC)) {
											echo '<tr>';
											echo '<td>' . $defrowpe['act'] . '</td>';
											echo '<td class="cent">' . $defrowpe['quantity'] . '</td>';
											echo '<td class="cent">' . $defrowpe['unityp'] . '</td>';
											$t = $defrowpe['quantity'] * $defrowpe['unityp'];
											echo '<td class="cent">' . $t . '</td>';
											echo '<input type="hidden" name="order" value="' . $defrowpe['order_id'] . '">';
											echo '<input type="hidden" name="client2" value="' . $id . '">';
											echo '<td class="cent">' . $defrowpe['date'] . '</td>';
											echo '<td class="cent">' . $defrowpe['time'] . '</td>';
											echo '</form>';
											echo '</tr>';
										}
									}

									if ($typ == 'TM') {
										$defpe = "SELECT * FROM orders WHERE client_id=$id AND item='$it' AND order_id='$oid' ORDER BY time DESC ";
										$retvalpe = mysqli_query($link, $defpe);
										if (!$retvalpe) {
											die('Could not get data: ' . mysqli_error($link));
										}
										while ($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC)) {
											echo '<tr>';
											echo '<td>' . $defrowpe['item'] . '</td>';
											echo '<td class="cent">' . $defrowpe['quantity'] . '</td>';
											echo '<td class="cent">' . $defrowpe['unityp'] . '</td>';
											$t = $defrowpe['quantity'] * $defrowpe['unityp'];
											echo '<td class="cent">' . $t . '</td>';
											echo '<input type="hidden" name="order" value="' . $defrowpe['order_id'] . '">';
											echo '<input type="hidden" name="client2" value="' . $id . '">';
											echo '<td class="cent">' . $defrowpe['date'] . '</td>';
											echo '<td class="cent">' . $defrowpe['time'] . '</td>';
											echo '</form>';
											echo '</tr>';
										}
									}
								}
								echo '</table></center>';
							}
						}
						?>
                </DIV>
            </div>
            <!-- <div id="overv2" style="width:53%; left:3px; top:2px; background-color:#FFF; background-image:none;">
						<iframe src="../registre/consult-search.php?service=<?php echo $service; ?>" style="width:100%;height:440px;border:0px solid #aaa;top:0px;" onmouseover="autoRefresh(<?php echo $service; ?>)"></iframe>
						<div id="form_output"></div>
					</div>  -->
        </div>
    </div>
    <?php
} else {
	header("Location: no.php");
	exit;
}
	?>
    <script>
    function openCity(evt, cityName) {
        var i, tabcontent, tablinks;
        tabcontent = document.getElementsByClassName("tabcontent");
        for (i = 0; i < tabcontent.length; i++) {
            tabcontent[i].style.display = "none";
        }
        tablinks = document.getElementsByClassName("tablinks");
        for (i = 0; i < tablinks.length; i++) {
            tablinks[i].className = tablinks[i].className.replace(" active", "");
        }
        document.getElementById(cityName).style.display = "block";
        evt.currentTarget.className += " active";
    }

    function switchVisible() {
        if (document.getElementById('Div1')) {
            if (document.getElementById('Div1').style.display == 'none') {
                document.getElementById('Div1').style.display = 'block';
                document.getElementById('Div2').style.display = 'none';
                document.getElementById('Div3').style.display = 'none';
                document.getElementById('Div4').style.display = 'block';
                document.getElementById('Div5').style.display = 'none';
            } else {
                document.getElementById('Div5').style.display = 'block';
                document.getElementById('Div4').style.display = 'none';
                document.getElementById('Div3').style.display = 'none';
                document.getElementById('Div2').style.display = 'none';
                document.getElementById('Div1').style.display = 'none';
            }
        }
    }

    function switchVisible1() {
        if (document.getElementById('Div3')) {
            if (document.getElementById('Div3').style.display == 'none') {
                document.getElementById('Div3').style.display = 'block';
                document.getElementById('Div2').style.display = 'none';
                document.getElementById('Div1').style.display = 'block';
            } else {
                document.getElementById('Div1').style.display = 'none';
                document.getElementById('Div2').style.display = 'block';
                document.getElementById('Div3').style.display = 'none';
            }
        }
    }

    function ShowRadioButtonDiv(IdBaseName, NumberOfButtons) {
        for (x = 1; x <= NumberOfButtons; x++) {
            CheckThisButton = IdBaseName + x;
            ThisDiv = IdBaseName + x + 'Div';
            if (document.getElementById(CheckThisButton).checked) {
                document.getElementById(ThisDiv).style.display = "block";
            } else {
                document.getElementById(ThisDiv).style.display = "none";
            }
        }
        return false;
    }

    function openForm() {
        document.getElementById("myForm").style.display = "block";
    }

    function openLabo() {
        document.getElementById("labo").style.display = "block";
    }

    function openRec() {
        document.getElementById("rec").style.display = "block";
    }

    function openInfo() {
        document.getElementById("info").style.display = "block";
    }

    function closeForm() {
        document.getElementById("myForm").style.display = "none";
    }

    function closeLabo() {
        document.getElementById("labo").style.display = "none";
    }

    function closeRec() {
        document.getElementById("rec").style.display = "none";
    }

    function closeInfo() {
        document.getElementById("info").style.display = "none";
    }
    </script>
</body>

</html>


<script>
$(document).ready(function() {
    $('textarea').tokenfield({
        autocomplete: {
            source: function(request, response) {
                jQuery.get('fetch.php', {
                    query: request.term
                }, function(data) {
                    data = JSON.parse(data);
                    response(data);
                });
            },
            delay: 100
        }
    });

    $('#search').click(function() {
        $('#country_name').text($('#search_data').val());
    });

});
</script>
<link rel="stylesheet" type="text/css" href="../auto/jquery-ui.min.css">
<link rel="stylesheet" type="text/css" href="../auto/bootstrap-tokenfield.min.css">
<script src="../auto/jquery-ui.min.js"></script>
<script src="../auto/bootstrap-tokenfield.js"></script>

<link rel="stylesheet" href="../css/all.min.css">
