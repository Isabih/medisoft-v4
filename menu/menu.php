<?php include(__DIR__ . '/head.php'); ?>
<?php include(__DIR__ . '/../link.php') ?>
<title>.::APPLICATIONS::.</title>

<head>
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>
</head>

<body id="home" class="text-dark" onload="startTime()">
	<nav class="navbar navbar-expand-sm bg-primary navbar-dark fixed-top show">
		<font size="5" color="white" face="DigifaceWide">
			<div id="txt"></div>
		</font>
		<div class="container">
			<?php
			$service = $_GET['service'];

			if (isset($_POST["noted"])) {
				$client_id = mysqli_real_escape_string($link, $_POST['client_id']); // Sanitize input
				$doctor_id = mysqli_real_escape_string($link, $_POST['doctor_id']);
				$note = mysqli_real_escape_string($link, $_POST['note']);
				$date = mysqli_real_escape_string($link, $_POST['date']);
				$sql = "INSERT INTO doctors_notes (client_id, doctor_id, note, date) VALUES ('$client_id', '$doctor_id', '$note', '$date')";

				try {
					$result = mysqli_query($link, $sql);
					if (!$result) {
						throw new Exception(mysqli_error($link));
					}
				} catch (Exception $e) {
					echo "Error: " . $e->getMessage();
				}
			}
			if (isset($_POST['note_id'])) {
				$id = $_POST['note_id'];
				mysqli_query($link, "DELETE FROM doctors_notes WHERE id=$id ");
			}
			// End 
			$noon = date('12:00:00');
			$evening = date('17:30:00');
			$now = date('H:i:s');
			if ($now > $noon && $now < $evening) {
				echo '<a class="navbar-brand" href="userprofile.php?user=' . $_SESSION['name'] . '">Good Afternoon ' . ucwords($_SESSION['name']) . ' !</a>';
			} elseif ($now > $evening) {
				echo '<a class="navbar-brand" href="userprofile.php?user=' . $_SESSION['name'] . '">Good Evening ' . ucwords($_SESSION['name']) . ' !</a>';
			} else {
				echo '<a class="navbar-brand" href="userprofile.php?user=' . $_SESSION['name'] . '">Good Morning ' . ucwords($_SESSION['name']) . ' !</a>';
			}

			?>
			&nbsp;&nbsp;&nbsp;

			<button id="Button1" style="opacity: 0.8;" class="btn btn-secondary" onclick="insuranceSearch();">INSURANCE
				CODE,NAME,..</button>&nbsp;&nbsp;
			<button id="Button1" style="opacity: 0.8;" class="btn btn-danger" onclick="openLabo2();">
				<?php
				$date1 = date('Y-m-d');
				if (!$retal = mysqli_query($link, "SELECT COUNT(DISTINCT orders.client_id) AS tot FROM orders WHERE orders.cache IN (0,2) AND orders.service='$service' AND date='$date1'")) {
					die('Could not get data: ' . mysqli_error($link));
				}
				while ($ro = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
					echo $ro['tot'];
				}
				?>
				Patient(s) not completed
			</button>&nbsp;&nbsp;&nbsp;
			<button id="Button1" style="opacity: 0.8;" class="btn btn-secondary" onclick="openLabo();">
				<?php
				$date1 = date('Y-m-d');
				$prodcts = "SELECT COUNT(DISTINCT lab_results.client_id) AS tot FROM lab_results,orders,acts WHERE orders.type='laboratoire' AND orders.client_id=lab_results.client_id AND lab_results.date='$date1' AND orders.service='$service' AND lab_results.service=orders.service AND lab_results.done=0 AND lab_results.exam_id=acts.act_id AND orders.item=acts.act_id";
				$retal = mysqli_query($link, $prodcts);
				if (!$retal) {
					die('Could not get data: ' . mysqli_error($link));
				}
				while ($ro = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
					echo $ro['tot'];
				}
				?>
				Patient(s) got lab results
			</button>

			<!--  -->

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
					<li class="nav-item ml-auto d-flex align-items-center"><span data-ms-lang-slot></span></li>
					<li class="nav-item ml-auto">
						<?php
						if ($_SESSION['post'] != 'nurse' && $_SESSION['post'] != 'pharmacist' && $_SESSION['post'] != 'laboratin' && $_SESSION['post'] != 'babyl') {
							echo '<a href="../homex.php" class="nav-link text-dark"><span class="fas fa-home h3"></span> </a>';
						} elseif ($_SESSION['post'] == 'babyl') {
							echo '<a href="../homeb.php" class="nav-link text-dark"><span class="fas fa-home h3"></span> </a>';
						}
						?>
					</li>
					<li class="nav-item ml-auto">
						<a href="../applications1x.php" class="nav-link text-dark"><i class="fas fa-qrcode h3"></i> </a>
					</li>
					<li class="nav-item ml-auto">
						<a href="../logout.php" class="nav-link text-dark"><i class="fas fa-power-off h3"></i> </a>
					</li>
					<li class="nav-item ml-auto">
						<a href="../inbox.php"
							onclick="return hs.htmlExpand(this, { objectType:'iframe', width:1400,height:600} )"
							class="nav-link text-dark"><i class="far fa-comment-alt h3"></i>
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
	<div class="card" style="background: rgba(0%,50%,75%,0.4);box-shadow: 0px 0px 5px 0px #000;top: 62px;">
		<div class="form-popup" id="myForm" style="top:6%;left:13%; background-color:none;">
			<div id="overv2" style="width:73%; left:27px; top:2px; background-color:#FFF; background-image:none;">
				<iframe src="../menu/pcmi-search.php?service=<?= $service; ?>"
					style="width:100%;height:440px;border:0px solid #aaa;top:0px;"></iframe>
				<div id="form_output"></div>
			</div>
			<button type="button" style="top:126px; background-color:#f00;color:#fff;" onclick="closeForm()">X</button>
		</div>
		<div class="form-popup1" id="rec" style="top:6%;left:13%; background-color:none;">
			<div
				style="border: 1px solid #069; width:auto; height:300px; overflow:auto; border-radius:10px;background-color:#B7E1F7;">
				<button type="button" style="top:126px; background-color:#f00;color:#fff;"
					onclick="closeRec()">X</button>
				<center>
					<table width="100%" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0"
						cellpadding="0">
						<tr bgcolor="#CCCCCC">
							<th colspan="4" style="font-size:20px;">
								<center>Waiting List</center>
							</th>
						</tr>
						<tr bgcolor="skyblue">
							<th>
								<center>No</center>
							</th>
							<th>Names</th>
							<th>
								<center>Client Code</center>
							</th>
							<th>
								<center>Select</center>
							</th>
						</tr>
						<?php
						function fetchAPI1($url)
						{
							$ch = curl_init();
							curl_setopt($ch, CURLOPT_URL, $url);
							curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
							curl_setopt($ch, CURLOPT_TIMEOUT, 5); // Set timeout to 5 seconds
							$response = curl_exec($ch);
							curl_close($ch);
							return $response;
						}


						if ($code):
							$response = fetchAPI(BASE_URL . "../app/api/all_patients.php?code=" . $code);
							// $response = file_get_contents(BASE_URL ."..-API/APIs/all_patients.php?code=" . $code);
							$data = json_decode($response, true);

							$dobDateTime = new DateTime(htmlspecialchars($data['age']));
							$currentDate = new DateTime();
							$diff = $currentDate->diff($dobDateTime);
							$nowyear = date('Y');

							$day = $dobDateTime->format('d');
							$mon = $dobDateTime->format('F');
							$year = $dobDateTime->format('Y');
							$years = $diff->y;
							$mons = $diff->m;
							$gender = htmlspecialchars($data['sex']);
							$nida = htmlspecialchars($data['nida']);
							$upid = $data['upid'];
							$insu = $data['insurance'];
							$i++;
							$clie = $data['client_id'];
							// $agedate = $data['age'];
							$agedate = '2023-04-03';
							$age = strtotime($agedate);
							$today = date('Y-m-d');
							$period = date("F-Y", strtotime($today));
							$years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
							$months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
							$days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);

							if ($i % 2 == 0) {
								echo '<tr bgcolor="#D9FFD9">';
							} else {
								echo '<tr bgcolor="#FFF">';
							}

							if ($days <= 6) {
								echo '<form action="../pcmi/pcmi-yellow.php?service=' . $service . '" method="post" target="_parent" name="form1">';
							}

							if ($days >= 7 && $months < 2) {
								echo '<form action="../pcmi/pcmi-red.php?service=' . $service . '" method="post" target="_parent" name="form1">';
							}

							if ($months >= 2 && $years < 5) {
								echo '<form action="../pcmi/pcmi.php?service=' . $service . '" method="post" target="_parent" name="form1">';
							}

							if ($years >= 5) {
								echo '<form action="../opd/opd-adult.php?service=' . $service . '" method="post" target="_parent" name="form1">';
							}
						?>
							<!-- <form action="opd-adult.php?service=<?= $service ?>" method="post" target="_parent" name="form1"  >'; -->
							<td>
								<center><?= $i ?></center>
							</td>
							<td><?= ucfirst($data['beneficiary']) ?></td>
							<td>
								<center><?= $clie ?></center>
							</td>
							<input type="hidden" name="code" value="<?= $clie ?>">
							<input type="hidden" name="service" value="<?= $service ?>">
							<input type="hidden" name="date" size="8" value="<?= date('Y-m-d') ?>" autofocus="autofocus" />
							<td width="70">
								<center><button class="button1"
										onclick="run(<?= $service . ',' . $clie . ',' . date('Ymd') ?>)"><span>Ok
										</span></button></center>
							</td>
							</form>
						<?php endif; ?>
						</tr>
					</table>
				</center>
				<br><br>
			</div>
		</div>
		<div class="form-popup2" id="labo" style="top:6%;left:13%; background-color:none;">
			<div
				style="border: 1px solid #069; width:auto; height:300px; overflow:auto; border-radius:10px;background-color:#B7E1F7;">
				<button type="button" style="top:126px; background-color:#f00;color:#fff;"
					onclick="closeLabo()">X</button>
				<center>
					<table width="98%" border="1" style="font-size:15px; border-collapse: collapse;margin:13px;"
						cellspacing="0" cellpadding="0">
						<tr bgcolor="#CCCCCC">
							<th colspan="5" style="font-size:20px;">
								<center>Waiting List</center>
							</th>
						</tr>
						<tr bgcolor="skyblue">
							<th>
								<center>No</center>
							</th>
							<th>Names</th>
							<th>
								<center>Client Code</center>
							</th>
							<th>
								<center>Exams & Results</center>
							</th>
							<th>
								<center>Select</center>
							</th>
						</tr>
						<?php
						$user = $_SESSION['user_id'];
						$prducts1 = "SELECT DISTINCT client_id FROM lab_results WHERE date='$date1'";
						$reval1 = mysqli_query($link, $prducts1);
						if (!$reval1) {
							die('Could not get data: ' . mysqli_error($link));
						}
						while ($rw1 = mysqli_fetch_array($reval1, MYSQLI_ASSOC)) {
							$clen = $rw1['client_id'];
						}
						$i = 0;
						$cients = "SELECT DISTINCT beneficiary,age,lab_results.client_id,orders.type,orders.done FROM patients,lab_results,orders,acts WHERE  orders.type='laboratoire' AND patients.patient_id=lab_results.client_id AND lab_results.date='$date1' AND orders.service='$service' AND lab_results.service=orders.service AND lab_results.done=0 AND lab_results.exam_id=acts.act_id AND orders.item=acts.act_id AND orders.user=$user";
						$qry_run = mysqli_query($link, $cients);
						if (!$qry_run) {
							die('Could not get data:' . mysqli_error($link));
						}
						while ($rows = mysqli_fetch_array($qry_run, MYSQLI_ASSOC)) {
							$i++;
							$lien = $rows['client_id'];
							$benef = $rows['beneficiary'];
							echo $agedate = $rows['age'];
							$today = date('Y-m-d');
							$years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
							$months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
							$days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);
							if ($i % 2 == 0) {
								echo '<tr bgcolor="#D9FFD9">';
							} else
								echo '<tr bgcolor="#FFF">';

							if ($days <= 6) {
								echo '<form action="pcmi-yellow.php?service=' . $service . '" method="post" target="_parent" name="form1">';
							} elseif ($days >= 7 && $months < 2) {
								echo '<form action="pcmi-red.php?service=' . $service . '" method="post" target="_parent" name="form1">';
							} elseif ($months >= 2 && $years < 5) {
								echo '<form action="../pcmi/pcmi.php?service=' . $service . '" method="post" target="_parent" name="form1">';
							} elseif ($years >= 5) {
								echo '<form action="../opd/opd-adult.php?service=' . $service . '" method="post" target="_parent" name="form1">';
							} elseif ($service != 1 or $service != 7) {

								echo '<form action="consultation.php?service=' . $service . '" method="post" target="_parent" name="form1"  >';
							}
							echo '<td><center>' . $i . '</center></td>';
							echo '<td>' . ucfirst($benef) . '</td>';
							echo '<td><center>' . $lien . '</center></td>';
							echo '<td>';
							$j = 1;
							$com = "SELECT * FROM acts,lab_results WHERE acts.act_id=lab_results.exam_id AND lab_results.client_id='$lien' AND lab_results.date='$date1'";
							$com_run = mysqli_query($link, $com);
							if (!$com_run) {
								die('Could not get data:' . mysqli_error($link));
							}
							while ($rws = mysqli_fetch_array($com_run, MYSQLI_ASSOC)) {
								$act = $rws['act'];
								$result = $rws['pos_neg_result'];
								$comment = $rws['comment'];
								echo '&nbsp;' . $j++ . '- ' . $act . '&nbsp;' . '(';
								if ($result == '3') {
									echo '<font color="#006600">Negatif</font>';
								} elseif ($result == '1') {
									echo '<font color="#FF0000">Positif</font>';
								} elseif ($result == '2') {
									echo '<font color="#0033FF">' . $comment . '</font>';
								} else {
									echo '<font color="#FF00FF">' . $result . '</font>';
								}
								echo ')<br>';
							}
							echo '</td>';
							echo '<input type="hidden" name="code" value="' . $lien . '"> <input type="hidden" name="service" value="' . $service . '">';
							// $datex=date('Y-m-d',strtotime());
							$com = "SELECT orders.date FROM orders,acts WHERE client_id='$lien' AND acts.act_id=orders.item ";
							$com_run = mysqli_query($link, $com);
							if (!$com_run) {
								die('Could not get data:' . mysqli_error($link));
							}
							while ($rws = mysqli_fetch_array($com_run, MYSQLI_ASSOC)) {
								$date = $rws['date'];

								echo ' <input type="hidden" name="date" size="8" value="' . $date . '"  autofocus="autofocus"/>';
							}
							echo ' <td width="70"><center><button class="button1" onclick="run(' . $service . ',' . $lien . ',' . date('Ymd') . ')"><span>Okee </span></button></center></td>';
							echo '</form>';
							echo '</tr>';
						}
						$today = date('Y-m-d');
						$period = date("F-Y", strtotime($today));
						$time = date('Y-m-d H:i:s');

						?>
					</table>
				</center>
				<br><br>
			</div>
		</div>
		<div class="form-popup2" id="labo2" style="top:6%;left:13%; background-color:none;">
			<div
				style="border: 1px solid #069; width:auto; height:300px; overflow:auto; border-radius:10px;background-color:#B7E1F7;">
				<button type="button" style="top:126px; background-color:#f00;color:#fff;"
					onclick="closeLabo2()">X</button>
				<center>
					<table width="98%" border="1" style="font-size:15px; border-collapse: collapse;margin:13px;"
						cellspacing="0" cellpadding="0">
						<tr bgcolor="#CCCCCC">
							<th colspan="5" style="font-size:20px;">
								<center>Waiting Results <? //=$service
																				?></center>
							</th>
						</tr>
						<tr bgcolor="skyblue">
							<th>
								<center>No</center>
							</th>
							<th>Names</th>
							<th>
								<center>Client Code</center>
							</th>
							<th>
								<center>AGE</center>
							</th>
							<th>
								<center>Status</center>
							</th>
							<th>
								<center>Select</center>
							</th>
						</tr>
						<?php
						$i = 0;
						function fetchAPI($url)
						{
							$ch = curl_init();
							curl_setopt($ch, CURLOPT_URL, $url);
							curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
							curl_setopt($ch, CURLOPT_TIMEOUT, 5); // Set timeout to 5 seconds
							$response = curl_exec($ch);
							curl_close($ch);
							return $response;
						}


						if (1 == 1):
							$response = fetchAPI(BASE_URL . "../app/api/all_patients.php?code=" . $code);
							// $response = file_get_contents(BASE_URL ."..-API/APIs/all_patients.php?code=" . $code);
							$data = json_decode($response, true);

							$dobDateTime = new DateTime(htmlspecialchars($data['age']));
							$currentDate = new DateTime();
							$diff = $currentDate->diff($dobDateTime);
							$nowyear = date('Y');

							$day = $dobDateTime->format('d');
							$mon = $dobDateTime->format('F');
							$year = $dobDateTime->format('Y');
							$years = $diff->y;
							$mons = $diff->m;
							$gender = htmlspecialchars($data['sex']);
							$nida = htmlspecialchars($data['nida']);
							$upid = $data['upid'];
							$insu = $data['insurance'];
							$service = $data['service_id'];
							$i++;
							$liens = $data['client_id'];
							$benef = $data['beneficiary'];
							$cache = $data['cache'];
							$age = $data['age'];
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
								$ageInDays . ' Days';
							} else {
								$ageInMonths = ($interval->y * 12) + $interval->m;
								$ageInMonths . ' Months';
							}
							if ($i % 2 == 0) {
								echo '<tr bgcolor="#D9FFD9">';
							} else {
								echo '<tr bgcolor="#FFF">';
							}

							if ($ageInDays <= 7) {
								echo '<form action="../pcmi/pcmi-yellow.php?service=' . $service . '" method="post" target="_parent" name="form1">';
							} elseif ($ageInDays > 7 && $ageInMonths <= 2) {
								echo '<form action="../pcmi/pcmi-red.php?service=' . $service . '" method="post" target="_parent" name="form1">';
							} elseif ($ageInMonths > 2 && $ageInMonths <= 60) {
								echo '<form action="../pcmi/pcmi.php?service=' . $service . '" method="post" target="_parent" name="form1">';
							} elseif ($ageInMonths >= 60) {
								echo '<form action="../opd/opd-adult.php?service=' . $service . '" method="post" target="_parent" name="form1">';
							} elseif ($service != 1 && $service != 7) {
								echo '<form action="../opd/opd-adult.php?service=' . $service . '" method="post" target="_parent" name="form1">';
							}



							echo '<td><center>' . $service . '</center></td>';
							echo '<td>' . ucfirst($benef) . '</td>';
							echo '<td><center>' . $liens . '</center></td>';
							echo '<td><center>';
							if ($ageInDays <= 31) {
								echo $ageInDays . 'Days';
							} elseif ($ageInMonths <= 11) {
								echo $ageInMonths . 'Months';
							} elseif ($ageInMonths >= 12) {
								echo round(($ageInMonths / 12), 0) . 'Years';
							}
							echo '</center></td>';
							echo '<td>';
							if ($cache == 0) {
								echo '<center><span class="badge badge-danger">Uncompleted</span></center>';
							} elseif ($cache == 2) {
								echo '<center><span class="badge badge-danger">Under modification</span></center>';
							}
							echo '</td>';
							echo '<input type="hidden" name="code" value="' . $liens . '">';
							echo '<input type="hidden" name="service" value="' . $service . '">';
							echo ' <input type="hidden" name="date" value="' . $date12 . '"/>';
							echo ' <td width="70"><center><button class="button1" onclick="run(' . $service . ',' . $liens . ',' . date('Ymd') . ')"><span>Ok </span></button></center></td>';
							echo '</form>';
							echo '</tr>';
						endif;
						$today = date('Y-m-d');
						$period = date("F-Y", strtotime($today));
						$time = date('Y-m-d H:i:s');
						?>
					</table>
				</center>
				<br><br>
			</div>
		</div>

	</div>

	</div>
	<br><br>
	</div>
	</div>
	</div>
	<script>
		function insuranceSearch() {
			document.getElementById("myForm").style.display = "block";
		}

		function openLabo() {
			document.getElementById("labo").style.display = "block";
		}

		function openLabo2() {
			document.getElementById("labo2").style.display = "block";
		}

		function openNote() {
			document.getElementById("note").style.display = "block";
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

		function closeLabo2() {
			document.getElementById("labo2").style.display = "none";
		}

		function closeNote() {
			document.getElementById("note").style.display = "none";
		}

		function closeRec() {
			document.getElementById("rec").style.display = "none";
		}

		function closeInfo() {
			document.getElementById("info").style.display = "none";
		}
	</script>