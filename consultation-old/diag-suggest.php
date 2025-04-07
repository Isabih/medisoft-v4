<?php
session_start();
if (!$_SESSION['valid_user']) {
	header("Location: login.php");
	exit;
}
include('../link.php');

if (isset($_GET['service'])) {
	$service = $_GET['service'];
}
$id = $_GET['id'];
$uid = $_GET['uid'];
$date1 = $_GET['date'];
$date = date('Ymd', strtotime($date1));
$insu1 = $_GET['insu'];
switch ($insu1) {
	case "MUSA":
		$insu = 1;
		break;
	case "MEDIPLAN":
		$insu = 2;
		break;
	case "SANLAM":
		$insu = 3;
		break;
	case "RADIANT":
		$insu = 4;
		break;
	case "RSSB":
		$insu = 5;
		break;
	case "MMI":
		$insu = 6;
		break;
	case "UR":
		$insu = 7;
		break;
	case "INDIGENT":
		$insu = 8;
		break;
	case "COMPASSION":
		$insu = 9;
		break;
	case "PRIVE":
		$insu = 10;
		break;
	case "PRIME":
		$insu = 11;
		break;
	case "UBF":
		$insu = 12;
		break;
		
	case "Save the Children":
		$insu = 13;
		break;
	case "PRISONER":
		$insu = 14;
		break;
		case "EDEN CARE":
			$insu = 15;
			break;
	default:
		//echo "No Insurance";
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<title>Untitled Document</title>
	<script src="../jquery.js" type="text/javascript"></script>
	<script>
		$(document).ready(function() {
			$("#search").keyup(function() {
				$.ajax({
					type: "POST",
					url: "find_diag_sugg.php",
					data: 'product=' + $(this).val() + '&id=' + <?php echo $id; ?> + '&date=' + <?php echo $date; ?> + '&insu=' + <?php echo $insu; ?> + '&uid=' + <?php echo $uid; ?>,
					beforeSend: function() {
						$("#search").css("background", "#FFF url(LoaderIcon.gif) no-repeat 165px");
					},
					success: function(data) {
						$("#poll").show();
						$("#poll").html(data);
						$("#search").css("background", "#FFF");
					}
				});
			});
		});

		function selectCountry(val) {
			$("#search").val(val);
			$("#poll").hide();
		}

		function scrape(event) {
			event.preventDefault();
			// if (window.XMLHttpRequest) {
			// 	// code for IE7+, Firefox, Chrome, Opera, Safari
			// 	xmlhttp=new XMLHttpRequest();
			// } else {  // code for IE6, IE5
			// 	xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
			// }
			xmlhttp = new XMLHttpRequest();
			xmlhttp.onreadystatechange = function() {
				if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
					// document.getElementById("poll2").innerHTML=xmlhttp.responseText;
					console.log(xmlhttp.responseText);
				}
			}
			xmlhttp.open("GET", "../scrap/index.php", true);
			xmlhttp.send();
		}
	</script>
	<link href="consult.css" rel="stylesheet" type="text/css" media="screen" />
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">

</head>

<body>
	<!-- <center> -->
        <!-- check if patient has primary diagnostics -->
         <?php
         if($id) {
            
            $sql = "SELECT client_id FROM diag_client WHERE client_id = '$id' AND date = '$date'";
$result = mysqli_query($link, $sql);

if (mysqli_num_rows($result) > 0) {
  // Client ID found
  $row = mysqli_fetch_assoc($result);
//   echo "Client ID: " . $row["client_id"];
  if ($service == 1 || $service == 2 || $service == 3 || $service == 4 || $service == 5|| $service == 6 || $service == 7 || $service == 8 || $service == 9 || $service == 10 || $service == 11 || $service == 12 | $service == 13 | $service == 14 | $service == 15) {
    if ($service != 7) {
        $select = "SELECT * FROM evaluations_old WHERE client_id='$id' AND date='$date1' AND indicator_id IN (2,3,37)";
    }

    if ($service == 7) {
        $clients = "SELECT age FROM clients WHERE client_id='$id'";
        $qry_run = mysqli_query($link, $clients);
        if (!$qry_run) {
            die('Could not get data:' . mysqli_error($link));
        }
        while ($rows = mysqli_fetch_array($qry_run, MYSQLI_ASSOC)) {
            $agedate = $rows['age'];
            $age = strtotime($agedate);
            $today = date('Y-m-d');
            $today = $date1;
            $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
            $months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
            $days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);

            if ($days <= 7) {
                $select = "SELECT * FROM evaluations_yellow WHERE client_id='$id' AND date='$date1' AND pcmid IN (307,308)";
            }

            if ($days >= 7 && $months < 2) {
                $select = "SELECT * FROM evaluations_red WHERE client_id='$id' AND date='$date1' AND pcmid IN (218,219,220,221)";
            }

            if ($months >= 2 && $years < 5) {
                $select = "SELECT * FROM evaluations WHERE client_id='$id' AND date='$date1' AND pcmid IN (210,212,213,214)";
            }
        }
    }

    $retval_select = mysqli_query($link, $select);
    if (!$retval_select) {
        die('Could not get data: n ' . mysqli_error($link));
    }
    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
?>
        <form action="diagadd_sugg.php" method="POST">
            <table>
                <tr>
                    <td>
                        <!---------------------------------------------------------------------------------------->
                        <form action="" method="post">
                            <input type="text" id="search" placeholder="Diagnosis name or ICD-10" class="form-control border border-success" autocomplete="off" name="product" size="30" required />
                        </form>
                        <!---------------------------------------------------------------------------------------->
                    </td>
                    <input type="hidden" value="<?php echo $id; ?>" name="id" />
                    <input type="hidden" value="<?php echo $insu; ?>" name="insu" />
                    <input type="hidden" value="<?php echo $date; ?>" name="date" />
                    <td><button class="btn btn-success"><span>+</span></button></td>
                </tr>

            </table>
        </form>
        <div id="poll"></div>
    <?php
    } 
    else {
        echo '
		 <form action="diagadd_sugg.php" method="POST">
            <table>
                <tr>
                    <td>
                        <!---------------------------------------------------------------------------------------->
                        <form action="" method="post">
                            <input type="text" id="search" placeholder="Diagnosis name or ICD-10" class="form-control border border-success" autocomplete="off" name="product" size="30" required />
                        </form>
                        <!---------------------------------------------------------------------------------------->
                    </td>
                    <input type="hidden" value="'.$id.'" name="id" />
                    <input type="hidden" value="'.$insu.'" name="insu" />
                    <input type="hidden" value="'.$date.'" name="date" />
                    <td><button class="btn btn-success"><span>+</span></button></td>
                </tr>

            </table>
        </form>
        <div id="poll"></div>
		';
    }
}

} else {
  // Client ID not found
//   echo '</h4 style="color:red;">Enter Principle Diagnostic First';
  echo '<font color="red" size="+2"><br><b>Enter Principle Diagnostic First,...) </b></font>';

}
         } else echo '<font color="Salmon" size="+2">Select a Patient</font>';
         ?>
        
</body>

</html>

