<?php
session_start();
if (!$_SESSION['valid_user']) {
	header("Location: login.php");
	exit;
}
include('lib/library.php');

// include('./kwivuza/php/test.php');
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="refresh" content="">
	<link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<link href="css.css" rel="stylesheet" type="text/css" media="screen" />
	<!--popup iframe settings -->
	<script type="text/javascript" src="highslide/highslide-with-html.js"></script>
	<link rel="stylesheet" type="text/css" href="highslide/highslide.css" />
	<link rel="stylesheet" href="styles.css">
	<link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">

	<script src="http://code.jquery.com/jquery-latest.min.js" type="text/javascript"></script>
	<script src="script.js"></script>
	<script>
		function getVote(int, id, date) {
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
			console.log('hello');
			// xmlhttp.open("GET","details/orderdelete.php?product="+int+"&id="+id+"&date="+date,true);
			xmlhttp.send();
		}
		
		function senddata(event) {
			event.preventDefault();
			let username = event.target.username.value;
			let password = event.target.pswd.value;
			// let loginBtn = getElementById('login_btn');    
			var xhttp = new XMLHttpRequest();
			xhttp.onreadystatechange = function() {
			if (xhttp.readyState = 4 && xhttp.status == 200) {
				console.log(xhttp.responseText);
			}
			};
			xhttp.open("GET", "scraping_old_folders/scrape/sending.php?phone=" + username + "&code=" + password, true);
			xhttp.send();
		}

		function scrape_rssb(cid,id,age,name,date,nurse,med,diag,consu,lab,act,conso) {
			const diag1 = JSON.parse(diag);
			console.info(cid,id,age,name,date,nurse,med,diag,consu,lab,act,conso);	
			const data = JSON.parse(med);
			const modifiedData = data.map(item => ({
				description: item.drug,
				quantity: item.quantity
			}));
			const med1 = JSON.stringify(modifiedData);	

			const conso1 = JSON.parse(conso);
			const modifiedconso1 = conso1.map(item => ({
				name_consommable: item.description,
				quantity: item.quantity
			}));
			const conso2 = JSON.stringify(modifiedconso1);		

			const lab1 = JSON.parse(lab);			
			const modifiedlab1 = lab1.map(item => item.labTest ? item.labTest : item.rapidTest);
			const lab2 = JSON.stringify(modifiedlab1);		
			const diag2 = JSON.stringify([diag1[0]['title']]);

			// const nurse2 = [nurse];
			const nurse2 = JSON.stringify([JSON.parse(nurse)]);
			console.log(nurse2); 

			const consu2 = JSON.stringify([JSON.parse(consu)]);
			console.log(consu2);

			// var vouch = document.getElementById('voucher').value;
			var xhttp = new XMLHttpRequest();
			xhttp.onreadystatechange = function() {
				// console.info(xhttp.status, xhttp.readyState);
			if (xhttp.readyState = 4 && xhttp.status == 200)
				console.log(xhttp.responseText);
			// alert('RSSB Data clicked..!');
			};
			xhttp.open("GET", "./scraping_old_folders/scrape/sending.php?cl_id="+cid+"&id="+id+"&dob="+age+"&name="+name+"&date="+date+"&nurse="+nurse2+"&med="+med1+"&diag="+diag2+"&consu="+consu2+"&lab="+lab2+"&act="+act+"&conso="+conso2, true);
			xhttp.send();
		}
	</script>
	<title>.::DETAILS::.</title>
	<?php
	include("head.php");
	?>
	<?php
	////////////////////////
	$idletime = 900;
	if (isset($_SESSION['timeout'])) {
		$session_life = time() - $_SESSION['timeout'];
		if ($session_life > $idletime) {
			header("Location: logout.php");
		}
	}
	$_SESSION['timeout'] = time();
	/////////////////////
	include('link.php');
	if (!$_SESSION['name']) {
		header("Location: login.php");
		exit;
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
	error_reporting(E_ERROR | E_PARSE);
	$loss = 0;
	if (isset($_POST['loss'])) {
		$loss = $_POST['loss'];
	}
	$status = "SELECT COUNT(total) AS bkp  FROM orders WHERE total=0 ";
	$retval_status = mysqli_query($link, $status);
	if (!$retval_status) {
		die('Could not get data: 1' . mysqli_error($link));
	}
	while ($rowstatus = mysqli_fetch_array($retval_status, MYSQLI_ASSOC)) {
		$bkp = $rowstatus['bkp'];
	}
	// if ($bkp>=30)
	// { include('bkp.php'); }

	$user = $_SESSION['user'];
	// if (isset($_POST['insurance_code']) && ($_POST['beneficiary'])) {
	// 	$insurance = $_POST['insurance'];
	// 	$date = $_POST['date'];
	// 	$district = $_POST['district'];
	// 	$section = $_POST['section'];
	// 	if (empty($_POST['section'])) {
	// 		$section = $_POST['section2'];
	// 	}

	// 	$sector = $_POST['sector'];
	// 	$cell = $_POST['cell'];
	// 	$village = $_POST['village'];
	// 	$insurance_code1 = trim($_POST['insurance_code']);
	// 	$insurance_code = str_replace(' ', '', $insurance_code1);
	// 	$categorie = $_POST['categorie']; //new 
	// 	$famille = $_POST['famille']; //new       
	// 	$beneficiary = $link->real_escape_string($_POST['beneficiary']);
	// 	$ageday = $_POST['d'];
	// 	$prison = $_POST['prisoner'];
	// 	$disability = $_POST['disability'];
	// 	$agemonth = $_POST['m'];
	// 	$ageyear = $_POST['age'];
	// 	$age = $ageyear . '-' . $agemonth . '-' . $ageday;
	// 	$age = date('Y-m-d', strtotime($age));
	// 	$sex = $_POST['sex'];
	// 	$serie = $_POST['serie'];
	// 	$tel = $_POST['tel'];
	// 	$adherent = $_POST['adherent'];
	// 	$department_aff = $_POST['department_aff'];
	// 	$police = $_POST['police'];
	// 	$period = date("F-Y", strtotime($date));
	// 	$user = $_SESSION['name'];
	// 	$chef = $_POST['chef']; //new

	// 	if ($insurance == 'MUSA') {
	// 		$last = "SELECT * FROM clients WHERE beneficiary='$beneficiary' 
    //            AND insurance='$insurance' AND insurance_code='$insurance_code' AND sex='$sex'";
	// 		$retval_last = mysqli_query($link, $last);
	// 		if (!$retval_last) {
	// 			die('Could not get data: 2' . mysqli_error($link));
	// 		}
	// 		if ($rowlast = mysqli_num_rows($retval_last) > 0) {
	// 			$res = mysqli_fetch_assoc($retval_last);
	// 			$idc = $res['client_id'];
	// 			$sexx = $res['sex'];
	// 			if ($sexx == 'M') {
	// 				$msg = 'Client already exist! His id is: ' . $idc;
	// 			} else {
	// 				$msg = 'Client already exist! Her id is: ' . $idc;
	// 			}
	// 			header('location:musa.php?msg=' . $msg);
	// 		} else {
	// 			$z = mysqli_query($link, "INSERT INTO clients (district,section,sector,cellule,village, insurance, insurance_code, categorie, famille, chef, beneficiary, serie,adherent, department_aff, age, sex,tel, police,prisoner,disability, date, mois,user) VALUES ('$district','$section',$sector,'$cell','$village','$insurance','$insurance_code', '$categorie', '$famille', '$chef', '$beneficiary','$serie', '$adherent', '$department_aff', '$age', '$sex','$tel','$police','$prison','$disability','$date','$period','$user')");
	// 			if (!$z) {
	// 				die('ErRoR: ' . mysqli_error($link));
	// 			}
	// 		}
	// 	} else {
	// 		$last = "SELECT * FROM clients WHERE beneficiary='$beneficiary' 
    //            AND insurance='$insurance' AND insurance_code='$insurance_code' AND sex='$sex'";
	// 		$retval_last = mysqli_query($link, $last);
	// 		if (!$retval_last) {
	// 			die('Could not get data: 2' . mysqli_error($link));
	// 		}
	// 		if ($rowlast = mysqli_num_rows($retval_last) > 0) {
	// 			$res = mysqli_fetch_assoc($retval_last);
	// 			$idc = $res['client_id'];
	// 			$sexx = $res['sex'];
	// 			if ($sexx == 'M') {
	// 				$msg = 'Client already exist! His id is: ' . $idc;
	// 			} else {
	// 				$msg = 'Client already exist! Her id is: ' . $idc;
	// 			}
	// 			header('location:musa.php?msg=' . $msg);
	// 		} else {
	// 			$p = mysqli_query($link, "INSERT INTO clients (district,section,sector,cellule,village,insurance,insurance_code,categorie,famille,chef,beneficiary,serie,adherent, department_aff,age,sex,tel,police,prisoner,disability,date,mois,user)VALUES ('$district','$section',$sector,'$cell','$village','$insurance','$insurance_code','$categorie','$famille', '$chef', '$beneficiary','$serie', '$adherent', '$department_aff', '$age', '$sex', '$tel','$police','$disability','$prison','$date','$period','$user')");
	// 			if (!$p) {
	// 				die('Could not insert data: 3' . mysqli_error($link));
	// 			}
	// 		}
	// 	}
	// }
	// $_SESSION['period'] = $period;
	// $_SESSION['date'] = $date;

	if (($_SERVER['REQUEST_METHOD'] == 'POST') && (isset($_POST['insurance_number']) && ($_POST['identification_number']))) {
		$district = $_POST['district'];
		$sector = $_POST['sector'];
		$cell = $_POST['cell'];
		$village = $_POST['village'];
		$date = $_POST['date'];
		$identification_type = $_POST['identification_type'];
		$identification_number = $_POST['identification_number'];
		$first_name = $_POST['first_name'];
		$middle_name = $_POST['middle_name'];
		$last_name = $_POST['last_name'];
		$gender = $_POST['gender'];
		$blood_group = $_POST['blood_group'];
		$ageday = $_POST['d'];
		  $agemonth = $_POST['m'];
		  $ageyear = $_POST['age'];
		  $age = $ageyear . '-' . $agemonth . '-' . $ageday;
		  $dob = date('Y-m-d', strtotime($age));
		$insured = $_POST['insured'];
		$insurance_provider = $_POST['insurance_provider'];
		$insurance_number = $_POST['insurance_number'];
		$main_insured = $_POST['main_insured'];
		$main_insured_id_number = $_POST['main_insured_id_number'];
		$primary_phone_number = $_POST['primary_phone_number'];
		$secondary_phone_number = $_POST['secondary_phone_number'];
		$email = $_POST['email'];
		$patient_occupation = $_POST['patient_occupation'];
		$patient_religion = $_POST['patient_religion'];
		$is_main_insurer = isset($_POST['is_main_insurer']) ? 1 : 0;
		$orientation = $_POST['orientation'];
		$priority = $_POST['priority'];
	
		$sql = "INSERT INTO clients1 (district,sector,cellule,village,date, identification_type, identification_number, first_name, middle_name, last_name, gender, blood_group, dob, insured, insurance_provider, insurance_number, main_insured, main_insured_id_number, primary_phone_number, secondary_phone_number, email, patient_occupation, patient_religion, is_main_insurer,user) VALUES ('$district',$sector,'$cell','$village','$date', '$identification_type', $identification_number, '$first_name', '$middle_name', '$last_name', '$gender', '$blood_group', '$dob', '$insured', '$insurance_provider', $insurance_number, '$main_insured', $main_insured_id_number, $primary_phone_number, '$secondary_phone_number', '$email', '$patient_occupation', '$patient_religion', '$is_main_insurer','$user')";
  
		$qry = mysqli_query($link, $sql);
		if (!$qry) { die('Could not insert data: ' . mysqli_error($link)); }
		

				$last = "SELECT * FROM clients1 ORDER BY client_id DESC LIMIT 1";
				$retval_last = mysqli_query($link, $last);
				if (!$retval_last) { die('Could not get data: 2' . mysqli_error($link));}
				if ($rowlast = mysqli_num_rows($retval_last) > 0) {
					$res = mysqli_fetch_assoc($retval_last);
					$cid = $res['client_id'];

		$sql1 = "INSERT INTO orientations (client_id, patient_from, patient_to, priority, date, user) VALUES ('$cid','Reception','$orientation','$priority','$date','$user')";  
		$qry1 = mysqli_query($link, $sql1);
		if (!$qry1) { die('Could not insert data: ' . mysqli_error($link)); }
		if ($qry1) { $msg = 'Client added successfully'; }

				}
  
		// $link->close();
	}
	?>
</head>

<body id="home" class="text-dark">
	<nav class="navbar navbar-expand-sm bg-primary navbar-dark fixed-top show">
		<div class="container">

			<?php
			if (isset($_POST['code']) || ($_GET['code1'])) {
				if (isset($_POST['code'])) {
					$code = $_POST['code'];
					$date = $_POST['date'];
				} else {
					$code = $_GET['code1'];
					$date = $_GET['date'];
				}
			}
			if ($loss == 0) {
				if (isset($_POST['code']) || ($_GET['code1'])) {
					if (isset($_POST['code'])) {
						$code = $_POST['code'];
						$date = $_POST['date'];
						$zid = "SELECT orders.checked FROM orders WHERE orders.client_id='$code' AND orders.date='$date' LIMIT 1";
						$retvalid = mysqli_query($link, $zid);
						if (!$retvalid) {
							die('Error: ' . mysqli_error($link));
						}
						while ($rowid = mysqli_fetch_array($retvalid, MYSQLI_ASSOC)) {
							$checked = $rowid['checked'];
							if ($checked == 0) {
			?>
								<a style="color:white;font-size:18px;" href="details/orderdelete.php?id=<?php echo $code; ?>&date=<?php echo $date; ?>" onmouseover="getVote(this.value,<?php echo $code; ?>,<?php echo date('Ymd', strtotime($date)); ?>)" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )">
									<img src="img/edit1.png" width="20" height="20" />Modifier
								</a>

							<?php
							}
						}
					} else {

						$code = $_GET['code1'];
						$date = $_GET['date'];
						$zid = "SELECT orders.checked FROM orders WHERE orders.client_id='$code' AND orders.date='$date' LIMIT 1";
						$retvalid = mysqli_query($link, $zid);
						if (!$retvalid) {
							die('Error: ' . mysqli_error($link));
						}
						while ($rowid = mysqli_fetch_array($retvalid, MYSQLI_ASSOC)) {
							$checked = $rowid['checked'];
							if ($checked == 0) {
							?>
								<a style="color:white;font-size:18px;" href="details/orderdelete.php?id=<?php echo $code; ?>&date=<?php echo $date; ?>" onmouseover="getVote(this.value,<?php echo $code; ?>,<?php echo date('Ymd', strtotime($date)); ?>)" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )">
									<img src="img/edit1.png" width="20" height="20" />Modifier
								</a>
						<?php
							}
						}
					}
				} else {
					$lasti = "SELECT * FROM clients1 ORDER BY client_id DESC LIMIT 1";
					$retval_lasti = mysqli_query($link, $lasti);
					if (!$retval_lasti) {
						die('Could not get data: 2' . mysqli_error($link));
					}
					while ($rowlasti = mysqli_fetch_assoc($retval_lasti)) {
						$code = $rowlasti['client_id'];
						?>
						<a style="color:white;font-size:18px;" href="details/orderdelete.php?id=<?php echo $code; ?>&date=<?php echo $date; ?>" onmouseover="getVote(this.value,<?php echo $code; ?>,<?php echo date('Ymd', strtotime($date)); ?>)" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )">
							<img src="img/edit1.png" width="20" height="20" />Modifier
						</a>
			<?php
					}
				}
			}
			?>
			<!-- <font color="#FFFFFF" size="+1">
				&nbsp;&nbsp;&nbsp;
				<img src="img/pricing.png" width="20" height="20" /> TARIF RAPIDE[
				<a style="color:white;" href="tarif.php" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )">
					Medicaments
				</a>
				||
				<a style="color:white;" href="tarif-conso.php" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )">
					Consommables
				</a>
				||
				<a style="color:white;" href="tarif-acts.php" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )">
					Actes Medicales
				</a>
				]
			</font> -->
			<!-- </div>
                  <div class="menu1"><a href="homex.php"><img  style="position:absolute; left: 210px; top: -13px;" src="img/home.png"  alt="Saisie"  /></a></div>
                  <div class="menu1"><a href="applicationsx.php"><img  style="position:absolute; left: 250px; top: -13px; " src="img/app.png"  /></a></div>
                  <div class="menu1"><a href="logout.php"><img  style="position:absolute; left: 280px; top: -13px; " src="img/logout.png" /></a></div>
                  <div class="menu1"><a href="inbox.php" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )"><img  style="position:absolute; left: 310px; top: -13px; " src="img/coment2.png" /> -->
			<?php
			// $products="SELECT count(msg) AS msgs FROM messages,users WHERE users.id=messages.from_id AND messages.to_id='$use_id' AND ifread=0 ORDER BY msg_date DESC";
			// $retval = mysqli_query($link,$products);
			// if(! $retval )
			// { die('Could not get data: 4' . mysqli_error($link)); }    
			// while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
			// {								 			 
			//    $msgs=$row['msgs'];
			//    if($msgs>0)
			//    {
			//       echo'<span class="blink" style="position:absolute; left: 330px; top: -22px; background-color:#FF0; border-radius:60%; ">';
			//       echo $msgs;
			//       echo'</span>';
			//    }
			// }
			?>
			<!-- </a> -->
			<!-- </div> -->
			<!-- </div>  
         </div>
      </div> -->
			<button class="navbar-toggler" data-toggle="collapse" data-target="#navbarCollapse">
				<span class="navbar-toggler-icon">
					<?php
					$products = "SELECT count(msg) AS msgs FROM messages,users WHERE users.id=messages.from_id AND messages.to_id='$use_id' AND ifread=0 ORDER BY msg_date DESC";
					$retval = mysqli_query($link, $products);
					if (!$retval) {
						die('Could not get data: ' . mysqli_error($link));
					}
					while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
						$msgs = $row['msgs'];
						if ($msgs > 0) {
							echo '<span class="badge blink badge-warning" style="background-color:#FF0; border-radius:60%; ">';
							echo $msgs;
							echo '</span>';
						}
					}
					?>
				</span>
			</button>
			<div class="collapse navbar-collapse" id="navbarCollapse">
				<ul class="navbar-nav ml-auto">
					<li class="nav-item ml-auto">
						<?php
						if ($_SESSION['post'] != 'nurse' && $_SESSION['post'] != 'pharmacist' && $_SESSION['post'] != 'laboratin') {
							echo '<a href="ebuzima.php" class="nav-link text-dark"><span class="fas fa-home h3"></span> </a>';
						}
						?>
					</li>
					<li class="nav-item ml-auto">
						<a href="applicationsx.php" class="nav-link text-dark"><i class="fas fa-qrcode h3"></i> </a>
					</li>
					<li class="nav-item ml-auto">
						<a href="logout.php" class="nav-link text-dark"><i class="fas fa-power-off h3"></i> </a>
					</li>
					<li class="nav-item ml-auto">
						<a href="inbox.php" onclick="return hs.htmlExpand(this, { objectType:'iframe', width:1400,height:600} )" class="nav-link text-dark"><i class="far fa-comment-alt h3"></i>
							<?php
							$products = "SELECT count(msg) AS msgs FROM messages,users WHERE users.id=messages.from_id AND messages.to_id='$use_id' AND ifread=0 ORDER BY msg_date DESC";
							$retval = mysqli_query($link, $products);
							if (!$retval) {
								die('Could not get data: ' . mysqli_error($link));
							}
							while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
								$msgs = $row['msgs'];
								if ($msgs > 0) {
									echo '<span class="badge blink badge-warning" style="background-color:#FF0; border-radius:60%; ">';
									echo $msgs;
									echo '</span>';
								}
							}
							?>
						</a>
					</li>
				</ul>
			</div>
		</div>
	</nav>

	<div class="container-fluid m-4" style="display: flex;">
	<div style="width:77%; background-color:#FFF; padding: 2px; margin: 1px 0; border:1px solid #000;-webkit-border-radius: 5px;box-shadow: 0px 0px 20px #000; height: 88vh; overflow:auto;margin-top:45px;">
		<div style="width:77%;margin-top:10px;margin-left:10px;">
			<form method="POST" action="ebuzima.php" onsubmit="senddata(event);alert('You are logged in..!')">
			<div class="row">
				<div class="col-sm-4">
				<input type="text" class="form-control" placeholder="Tel" name="username" id="username" value="">
				</div>
				<div class="col-sm-4">
				<input type="password" class="form-control" placeholder="Enter password" name="pswd" id="pswd" value="">
				</div>
				<div class="col-sm-4">
				<button type="submit" id="login_btn" class="btn btn-primary">Login</button>
				</div>
			</div>
			</form><br>
			</div>
			<div style="border:2px solid #000;">
				<div style="background-color:#CAE4FF;border-radius:10px 10px 10px 10px;border:1px solid #000;font-size:20px;width:98%;height:36px;">
					<?php
					if (isset($_POST['code']) || ($_GET['code1'])) {
						if (isset($_POST['code'])) {
							$code = $_POST['code'];
							$date = $_POST['date'];
						} else {
							$code = $_GET['code1'];
							$date = $_GET['date'];
						}
						$period = date("F-Y", strtotime($date));
						$_SESSION['period'] = $period;
						/////////////////////////////////////check for debts////////////////////////////////////////////////
						$med = "SELECT * FROM dettes2,clients1 WHERE clients1.client_id=dettes2.client_id AND dettes2.client_id='$code'  AND reste>0 ";
						$rtvalmed = mysqli_query($link, $med);
						if (!$rtvalmed) {
							die('Could not get data: 5' . mysqli_error($link));
						}
						if (mysqli_num_rows($rtvalmed) > 0) {
							$res = mysqli_fetch_array($rtvalmed, MYSQLI_ASSOC);
							echo '<script>alert("This client has a debt of ' . abs($res['reste']) . 'Rwf")</script>';
							echo '<div class="blink2" style="position:absolute;background-color:#F00;box-shadow:0px 0px 7px 0px #F00;width:200px;border:1px solid #red; right:1%;top:7px;z-index:50;color:#FFF;">Client\'s debt: ' . abs($res['reste']) . 'Rwf</div>';
						}
						///////////////////////////////////////////////////////////////////////////////////////////////////
						$last = "SELECT DISTINCT *  FROM clients1 WHERE insurance_number='$code' OR client_id='$code'";
						$retval_last = mysqli_query($link, $last);
						if (!$retval_last) {
							die('Could not get data: 6' . mysqli_error($link));
						}
						while ($rowlast = mysqli_fetch_array($retval_last, MYSQLI_ASSOC)) {
							$id = $rowlast['client_id'];
							$categorie = $rowlast['categorie'];
							$insu = $rowlast['insurance_provider'];
							$cname = $rowlast['first_name'];
							$agez = $rowlast['age'];
							$insu_id = $rowlast['main_insured_id_number'];
							echo '<b>' . $rowlast['first_name'] . '</b>-';
							echo $rowlast['famille'];
							echo '(' . $insu . ')----->' . $date . '---&nbsp;<b><i>CODE:</i><font color="#FF0000">' . $id . ' </font>&nbsp;&nbsp;&nbsp;&nbsp;CAT: ' . $insu_id . '</b> ||| <a href="nu1.php?client_id2=' . $id . '" class="button2" style="text-decoration:none; left: 300px;" ><span>UPDATE</span></a></center></b>';
							break;
						}
						if (empty($id)) {
							header("Location: homex.php");
							exit;
						}
					} else {
						$last = "SELECT * FROM clients1 WHERE insurance_number='$insurance_number' AND user='$user' ORDER BY client_id DESC LIMIT 1 ";
						$retval_last = mysqli_query($link, $last);
						if (!$retval_last) {
							die('Could not get data: 7' . mysqli_error($link));
						}
						while ($rowlast = mysqli_fetch_array($retval_last, MYSQLI_ASSOC)) {
							$id = $rowlast['client_id'];
							$categorie = $rowlast['categorie'];
							$insu = $rowlast['insurance_provider'];
							$cname = $rowlast['first_name'];
							echo '<b>' . $rowlast['first_name'] . '</b>-';
							echo $rowlast['famille'];
							echo '(' . $rowlast['insurance_provider'] . ')----->' . $date . '---&nbsp;<b><i>CODE:</i><font color="#FF0000">' . $id . '</font>&nbsp;&nbsp;&nbsp;&nbsp;CAT:' . $categorie . ' </b>';
							break;
						}
					}
					?>
				</div> <br /><br /><br />
				<!-- <div style="width:1282px;height:390px;box-shadow:0px 0px 5px 0px #000;border:1px solid #09F;position:absolute;background-color:#EBEBEB;left:6px;top:105px;"> -->
				<!-- <div style="position:absolute; border-radius: 0px 0px 0px 0px;  width:120px; border: 1px solid #09F; height:25px; background-color:red; left:705px; top: 128px;"><img src="img/find.png" width="24" height="24" /><a style="color:white;" href="find.php" onclick="return hs.htmlExpand(this,{objectType:'iframe'})">Find a patient</a></div> -->
				<br />
				<?php
				// $today = date('Y-m-d');
				// $med = "SELECT * FROM signatures WHERE client_id=$id AND date='$date'";
				// $rtvalmed = mysqli_query($link, $med);
				// if (!$rtvalmed) {
				// 	die('Could not get data: 314' . mysqli_error($link));
				// }
				// if (mysqli_num_rows($rtvalmed) == 0) {
				?>
					<!-- <a href="docs/index.php?id=<?php echo $id; ?>&date=<?php echo $date; ?>" onclick="return hs.htmlExpand(this,{objectType:'iframe'})">
						<div class="blink2" style="z-index:1;position:absolute;background-color:#F00;box-shadow:0px 0px 7px 0px #F00;width:470px;text-align:center;left:800px;top:137px;">Click To Upload Clients Signature &nbsp;<font color=""><br>NB: NI ICYAHA GIHANWA N'AMATEGEKO GUSINYIRA UNDI MUNTU</font>&nbsp;&nbsp;&nbsp;&nbsp;</div>
					</a> -->
				<?php //} else { ?>
					<!-- <a href="docs/index_edit.php?id=<?php echo $id; ?>&date=<?php echo $date; ?>" onclick="return hs.htmlExpand(this,{objectType:'iframe',height:800})">
						<div style="z-index:1;position:absolute; background-color:#0F0;box-shadow:0px 0px 7px 0px #00F;width:470px;left:800px;top:137px;text-align:center;">Click To Update Clients Signature &nbsp;<font color=""><br>NB: NI ICYAHA GIHANWA N'AMATEGEKO GUSINYIRA UNDI MUNTU</font>&nbsp;&nbsp;&nbsp;&nbsp;</div>
					</a> -->
				<?php //} ?>
				<iframe style="overflow:hidden;background-color:#FFF;width:99.45%;height:350px;border:0;margin-top:-80px;" src="details/tabs_ebuzima.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>"></iframe>

				<!-- <div style="position:absolute;border-radius:0px 200px 10px 10px;width:266px;border:1px solid #09F;height:25px;background-color:#FFF;left: 100px; top: 309px;"><b>FACTURE</b></div> -->
				<!-- <iframe style="overflow:hidden;box-shadow: 0px 0px 10px 0px #000; border: 2px solid #F00; background-color:#FFF;width:99.45%; height: 390px;" src="details/invoice.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&categorie=<?php echo $categorie; ?>&date=<?php echo $date; ?>&period=<?php echo $period; ?>&uid=<?php echo $use_id; ?>"></iframe> -->
				<!-- </div> -->
			</div>
			<div style="position:absolute;background-color:#F00; box-shadow: 0px 0px 7px 0px #F00; width:auto; border: 1px solid #f00; left:840px; top: 95px;">
				<form method="" action="ebuzima.php">
					<button class="button" style="padding:0 5px;"><span>NEXT</span></button>
				</form>
			</div>
			<?php
				$sql = mysqli_query($link,"SELECT med,diag,lab,consu,conso,nurse,main_insured_id_number,dob,first_name,last_name FROM clients1,client_data WHERE clients1.client_id=client_data.id AND client_data.id = $id"); 
					while ($row = mysqli_fetch_assoc($sql)) {
					$consu = $row['consu'];
					$med = $row['med'];
					$diag = $row['diag'];
					$lab = $row['lab'];
					$ager = $row['dob'];
					$conso = $row['conso'];
					$nurse = $row['nurse'];
					$his_name = [$row['first_name'].' '.$row['last_name']];
					$insur_id = $row['main_insured_id_number'];
			?>
			<div style="position:absolute;background-color:#F00; box-shadow: 0px 0px 7px 0px #F00; width:auto; border: 1px solid #f00; left:910px; top: 95px;">
				<button class="button" onclick="scrape_rssb('<?= htmlspecialchars($id)?>','<?= htmlspecialchars($insur_id)?>','<?= $ager ?>','<?= htmlspecialchars(json_encode($his_name)) ?>','<?= $date ?>','<?= htmlspecialchars(json_encode($nurse)) ?>','<?= htmlspecialchars(addslashes($med)) ?>','<?= htmlspecialchars(addslashes($diag)) ?>','<?= htmlspecialchars(json_encode($consu)) ?>','<?= htmlspecialchars($lab) ?>','<?= htmlspecialchars(json_encode($act)) ?>','<?= htmlspecialchars($conso) ?>');alert('RSSB Data clicked..!');">RSSB DATA</button>
			</div>
			<?php } ?>
			<div style="position:absolute;background-color:#F00; box-shadow: 0px 0px 7px 0px #F00; width:auto; border: 1px solid #f00; left:1030px; top: 95px;">
				<a style="background-color:#fff;position:relative;right:0px;" onclick="customFunction(event,'<?= htmlspecialchars($id) ?>','<?= htmlspecialchars($his_id) ?>','<?= $years ?>','<?= htmlspecialchars(json_encode($his_name)) ?>','<?= $date ?>','<?= htmlspecialchars(json_encode($nurse)) ?>','<?= htmlspecialchars(json_encode($med_m1)) ?>','<?= htmlspecialchars(addslashes(json_encode($diag))) ?>','<?= htmlspecialchars(json_encode($consu)) ?>','<?= htmlspecialchars(json_encode($lab)) ?>','<?= htmlspecialchars(json_encode($act)) ?>','<?= htmlspecialchars(json_encode($conso_c1)) ?>','<?= htmlspecialchars(json_encode($ref)) ?>','<?= htmlspecialchars(json_encode($hosp)) ?>','<?= htmlspecialchars(json_encode($amb_a1)) ?>')" id="myLink" href="form_copy_ebuzima.php?client_id=<?= $id ?>&date=<?= $date ?>&vn=<?= $vn ?>" target="_blank"><span class="button">PRINT MUSA-FICHE</span></a>
			</div>
		</div>
		<div class="bg-white" style=" height: 88vh; overflow:auto;margin-top:45px;width:21%;-webkit-border-radius: 5px; margin-left:5px;">
			<div class="col-md-12 form-group d-flex mt-2">
				<input type="text" class="form-control border border-warning" placeholder="Search " id="searchInput">
			</div>
			<div class="m-1">
				<table width="100%" border="1" style="font-size:15px; border-collapse: collapse;">
					<?php
					echo '<tr bgcolor="#FFFFFF"><td colspan="7"> <font color="#FF0000"><strong><center>TODAY\'S NOT PAID ITEMS</center></strong></font></td></tr>';
					?>
					<tr bgcolor="#CCCCCC">
						<td><strong>No</strong></td>
						<td><strong>CODE</strong></td>
						<td><strong>BENEFICIARY</strong></td>
						<td><strong>INSURANCE</strong></td>
						<td><strong>Action</strong></td>

					</tr>
					<tbody id="tableBody">
						<?php
						$p1 = date('Y-m-d');
						$k=insured($link,$code,$date);

						$analy = "SELECT DISTINCT clients.client_id,clients.categorie, clients.beneficiary,clients.insurance, orders.date,orders.insured FROM clients, orders WHERE clients.client_id=orders.client_id AND orders.date='$p1' AND item NOT IN(288) AND orders.status!=1 ORDER BY orders.time DESC";

						$retvalanaly = mysqli_query($link, $analy);
						if (!$retvalanaly) {
							die('Could not get data: ' . mysqli_error($link));
						}
						while ($rowanaly = mysqli_fetch_array($retvalanaly, MYSQLI_ASSOC)) {
							$code = $rowanaly['client_id'];
							$insu = $rowanaly['insurance'];
							$insured = $rowanaly['insured'];
							$date = $rowanaly['date'];
							$cat = $rowanaly['categorie'];
							$i++;
							if($insu == 'MUSA' && $insured>0){
								waitinglist($i,$rowanaly,$code,$date);
							}elseif($insu != 'MUSA'){
								waitinglist($i,$rowanaly,$code,$date);
							}
						}

						function waitinglist($i,$rowanaly,$code,$date){
							
							if ($i % 2 == 0)
								echo '<tr bgcolor="#F1F1F1">';
							else
								echo '<tr bgcolor="">';
							echo '<td>' . $i . '</td>';
							echo ' <td>' . $rowanaly['client_id'] . '</td>';
							echo '<td>' . $rowanaly['beneficiary'] . '</td>';
							echo '<td>' . $rowanaly['insurance'] . '</td>';
							echo '<td>					  
							<form action="" method="post">
							<input type="hidden" name="code" value="' . $code . '" >
							<input type="hidden" name="date" value="' . $date . '" >
							<input type="hidden" name="loss" value="1" >
							<button style="submit" class="btn btn-info m-1" ><span>OK</span></button>
							</form>					  
							</td>';
							echo '</tr>';
						}

						function insured($link,$code,$date){
							$insure = mysqli_query($link, "SELECT orders.insured FROM orders,clients WHERE orders.client_id=$code AND orders.date='$date' AND insured=0 AND insurance='MUSA'");
              $avail_insu = mysqli_num_rows($insure);
							
							return $avail_insu;
						}
						?>
					</tbody>
				</table>
			</div><br />
		</div>
		<?php
			////////////////////////voucher-numbering///////////////////////////////////////   
			$az = mysqli_query($link, "SELECT DISTINCT voucher_no FROM orders WHERE client_id='$id' AND period='$period' AND date='$date' AND insured=1");
			if (!$az) {
				die('Could not Insert data: 8' . mysqli_error($link));
			}
			while ($rowv = mysqli_fetch_array($az, MYSQLI_ASSOC)) {
				$numb = $rowv['voucher_no'];
			}

			if ($insu == 'MUSA') {
				echo '<iframe style="position:absolute; border: 1px solid #F00; height: 50px; width: 178px; background-color: #FFF; top:292px; left:50%;" src="details/numbering.php?id=' . $id . '&date=' . $date . '&insu=' . $insu . '"></iframe>';
			}

		//////////////////////////end-of-voucher-numbering///////////////////////////////////////
		?>
	</div>
	<?php
	$_SESSION['id'] = $id;
	$_SESSION['date'] = $date;
	$_SESSION['cname'] = $cname;
	$_SESSION['insurance'] = $insu;
	?>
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
	<script type="text/javascript" src="../js/jquery.js"></script>
	<script type="text/javascript" src="../js/bootstrap.js"></script>
	<!-- <script type="text/javascript" src="../lib/search.js"></script> -->
</body>

</html>