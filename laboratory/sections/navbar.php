<head>
  <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.15.4/css/all.css" integrity="sha384-..." />
  <link href="../../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="../../dis/css/icons/font-awesome/css/fontawesome-all.css" rel="stylesheet">
  <style>
    .fa-home,
    .fa-qrcode,
    .fa-power-off {
      font-size: 24px;
    }
  </style>
</head>
<?php
include __DIR__ . '/../../menu/section/waitings.php';
function logo()
{
?>
  <div class="collapse mr-auto navbar-collapse">
    <a class="navbar-brand" href="#">
      <img src="../img/logo medi.png" alt="" srcset="">
    </a>
    <div class="container">
      <?php
      $noon = date('12:00:00');
      $evening = date('17:30:00');
      $now = date('H:i:s');
      if ($now > $noon && $now < $evening) {
        echo '<a class="navbar-brand" style="color:white" href="userprofile.php?user=' . $_SESSION['name'] . '">Good Afternoon ' . ucwords($_SESSION['name']) . ' !</a>';
      } elseif ($now > $evening) {
        echo '<a class="navbar-brand" href="userprofile.php?user=' . $_SESSION['name'] . '">Good Evening ' . ucwords($_SESSION['name']) . ' !</a>';
      } else {
        echo '<a class="navbar-brand" href="userprofile.php?user=' . $_SESSION['name'] . '">Good Morning ' . ucwords($_SESSION['name']) . ' !</a>';
      }
      ?>
    </div>

  </div>

<?php
}



function other()
{
?>
  <div class="collapse mr-auto navbar-collapse ">
    <ul class="navbar-nav mr-1 mt-2 mt-lg-0">
      <li class="nav-item">
        <?php
        if ($_SESSION['post'] != 'nurse' && $_SESSION['post'] != 'pharmacist' && $_SESSION['post'] != 'laboratin') {
          echo '<a href="../home.php" class="nav-link text-dark"><span class="fas fa-home"></span> </a>';
        }
        ?>

      </li>
      <li class="nav-item active">
        <a href="../applications1x.php" class="nav-link text-dark"><i class="fas fa-qrcode"></i> </a>
      </li>
      <li class="nav-item">
        <a href="../logout.php" class="nav-link text-dark"><i class="fas fa-power-off"></i> </a>
      </li>
    </ul>
    <form class="form-inline my-2 my-lg-0">
      <!-- <input class="form-control mr-sm-2" type="search" placeholder="Search CODE"> -->
      <!-- <button class="btn btn-outline-success my-2 my-sm-0" type="submit">Search</button> -->
    </form>
  </div>
<?php
}

function searching($service, $date)
{
?>
  <button id="Button1" style="opacity: 0.8;" class="btn btn-secondary" onclick="insuranceSearch();">
    INSURANCE CODE,NAME,..
  </button>
  <div class="form-popup" id="myForm" style=" top:16%;left:13%; background-color:none;">
    <button type="button" style="top:126px; background-color:#f00;color:#fff;" onclick="closeForm()">X</button>
    <div class="rounded border border-dark" id="overv2" style="width:78%; left:27px; top:2px; background-color:#FFF; background-image:none;">
      <iframe class="m-1" src="../labo-search.php?date=<?= $date; ?>" style="width:99%;height:440px;border:0px solid #aaa;top:0px;"></iframe>
      <div id="form_output"></div>
    </div>
  </div>
<?php
}

function reception($service)
{
  global $link;
?>
  <button id="Button1" style="opacity: 0.8;" class="btn btn-secondary" onclick="openRec();">
    <?php
    $service = $_GET['service'];
    $date1 = date('Y-m-d');
    $products = "SELECT COUNT(DISTINCT client_id) AS tot FROM orders WHERE orders.date='$date1' AND orders.done=0 AND orders.service=6 ";
    $retval = mysqli_query($link, $products);
    if (!$retval) {
      die('Could not get data: ' . mysqli_error($link));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
      echo $row['tot'];
    }
    ?>
    Patient(s) are waiting
  </button>
  <div class="form-popup1" id="rec" style="top:90%;left:13%; background-color:none;">
    <div style="border: 1px solid #069; width:auto; height:300px; overflow:auto; border-radius:10px;background-color:#B7E1F7;">
      <button type="button" style="top:6px; background-color:#f00;color:#fff;" onclick="closeRec()">X</button>
      <form action="" method="post">
        <?php
        if (isset($_POST['all'])) {
        ?>
          <input name="all" type="hidden"></input>
          <button type="submit" class="btn btn-primary m-1">Show ALL Patients</button>
        <?php } else { ?>
          <input name="me" type="hidden"></input>
          <button type="submit" class="btn btn-primary m-1">Show <?= $_SESSION['name'] ?>'s Patients only</button>
        <?php } ?>
      </form>
      <table class="m-1" width="98%" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
        <tr bgcolor="#CCCCCC">
          <th colspan="8" style="font-size:20px;">
            <center>Waiting List</center>
          </th>
        </tr>
        <tr bgcolor="skyblue">
          <th>
            <center>No</center>
          </th>
          <th>Names</th>
          <th>AGE</th>
          <th>INSURANCE</th>
          <th>Gender</th>
          <th>Client Code</th>
          <!-- <th>
            <center>Nurse / Doctor</center>
          </th> -->
          <th>
            <center>Select</center>
          </th>
        </tr>
        <?php
        $products1 = "SELECT DISTINCT client_id FROM orders WHERE date='$date1' AND service=6";
        $retval1 = mysqli_query($link, $products1);
        if (!$retval1) {
          die('Could not get data2: ' . mysqli_error($link));
        }
        while ($row1 = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
          $clien = $row1['client_id'];
        }
        $i = 0;
        $clients_info = "SELECT DISTINCT beneficiary,orders.client_id,sex,age,insurance_code,insurance FROM patients,orders WHERE patients.patient_id=orders.client_id AND orders.date='$date1' AND done=0 AND service=6";
        $qry_run = mysqli_query($link, $clients_info);
        if (!$qry_run) {
          die('Could not get data:' . mysqli_error($link));
        }
        while ($rows = mysqli_fetch_array($qry_run, MYSQLI_ASSOC)) {
          $i++;
          $clie = $rows['client_id'];
          $gender = $rows['sex'];
          $insu_code = $rows['insurance_code'];
          $insu = $rows['insurance'];
          $day = date('d', strtotime($rows['age']));
          $mon = date('F', strtotime($rows['age']));
          $year = date('Y', strtotime($rows['age']));
          $nowyear = date('Y');
          $dobDateTime = new DateTime($rows['age']);
          $currentDate = new DateTime();
          $diff = $currentDate->diff($dobDateTime);
          $mons = $diff->m;
          $years = $diff->y;
          if ($i % 2 == 0) {
            echo '<tr bgcolor="#D9FFD9">';
          } else
            echo '<tr bgcolor="#FFF">';
          echo '<form action="laboratory/laboratory.php" method="post" target="_parent" name="form1"  >';
          echo '<td><center>' . $i . '</center></td>';
          echo '<td>' . ucfirst($rows['beneficiary']) . '</td>';
          echo '<td>';
          if (($nowyear - $year) < 1) {
            echo $mons . ' mons';
          } else {
            echo $years . ' yrs';
          }
          echo ' (' . '' . $day . ' ' . $mon . ' ' . $year . ')';
          echo '</td>';
          echo '<td>' . $insu . ':' . $insu_code . '</td>';
          echo '<td>' . $gender . '</td>';
          echo '<td>' . $clie . '</td>';
          echo '<input type="hidden" name="code" value="' . $clie . '">
						<input type="hidden" name="service" value="' . $service . '">
						<input type="hidden" name="date" size="8" value="' . date('Y-m-d') . '"  autofocus="autofocus"/>';
          echo ' <td width="70">
            <center>
            <button class="m-1 button1" onclick="run(' . $service . ',' . $clie . ',' . date('Ymd') . ')">Ok </button>
            </center></td>';
          echo '</form>';
          echo '</tr>';
        }
        ?>
      </table>
      <?php
      // receiptions($date1, $service, $uid);
      ?>
      <br><br>
    </div>
  </div>
<?php
}

function laboratory($uid, $date)
{
  global $link;
?>
  <button id="Button1" style="opacity: 0.8;" class="btn btn-secondary" onclick="openLabo();">
    <?php
    $date1 = date('Y-m-d');
    $prodcts = "SELECT COUNT(DISTINCT orders.client_id) AS tot FROM orders,acts WHERE acts.type='laboratoire' AND orders.date='$date1' AND orders.item_id=acts.act_id ";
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
  <div class="form-popup2" id="labo" style="top:90%;left:13%; background-color:none;">
    <div style="border: 1px solid #069; width:auto; height:300px; overflow:auto; border-radius:10px;background-color:#B7E1F7;">
      <button type="button" style="top:126px; background-color:#f00;color:#fff;" onclick="closeLabo()">X</button>
      <form action="" method="post">
        <?php
        if (isset($_POST['all'])) {
        ?>
          <input name="all" type="hidden"></input>
          <button type="submit" class="btn btn-primary m-1">Show ALL Patients</button>
        <?php } else { ?>
          <input name="me" type="hidden"></input>
          <button type="submit" class="btn btn-primary m-1">Show <?= $_SESSION['name'] ?>'s Patients only</button>
        <?php } ?>
      </form>
      <table width="97%" border="1" style="font-size:15px; border-collapse: collapse;margin:13px;" cellspacing="0" cellpadding="0">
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
          <!-- <th>
            <center>Nurse / Doctor</center>
          </th> -->
          <th>
            <center>Select</center>
          </th>
        </tr>
        <?php
        $prducts1 = "SELECT DISTINCT orders.client_id FROM orders,acts WHERE acts.type='laboratoire' AND orders.date='$date1' AND orders.item_id=acts.act_id ";
        $reval1 = mysqli_query($link, $prducts1);
        if (!$reval1) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($rw1 = mysqli_fetch_array($reval1, MYSQLI_ASSOC)) {
          $clen = $rw1['client_id'];
        }
        $i = 0;
        $cients = "SELECT DISTINCT beneficiary,orders.client_id,acts.type FROM patients,orders,acts WHERE  acts.type='laboratoire' AND patients.patient_id=orders.client_id AND orders.date='$date1' AND orders.item_id=acts.act_id AND orders.date='$date1'";
        $qry_run = mysqli_query($link, $cients);
        if (!$qry_run) {
          die('Could not get data:' . mysqli_error($link));
        }
        while ($rows = mysqli_fetch_array($qry_run, MYSQLI_ASSOC)) {
          $i++;
          $lien = $rows['client_id'];
          $itemid = $rows['item_id'];
          $benef = $rows['beneficiary'];
          if ($i % 2 == 0) {
            echo '<tr bgcolor="#D9FFD9">';
          } else
            echo '<tr bgcolor="#FFF">';
          echo '<form action="laboratory/laboratory.php?date=' . $date . '" method="post" target="_parent" name="form1"  >';
          echo '<td><center>' . $i . '</center></td>';
          echo '<td>' . ucfirst($benef) . '</td>';
          echo '<td><center>' . $lien . '</center></td>';
          echo '<td>';
          $j = 1;
          $com = "SELECT acts.act_id,lab_results.act,result,less_unit,great_unit,unit_label FROM lab_results,acts WHERE lab_results.client_id='$lien' AND lab_results.date='$date1' AND acts.act=lab_results.act";
          $com_run = mysqli_query($link, $com);
          if (!$com_run) {
            die('Could not get data:' . mysqli_error($link));
          }
          while ($rws = mysqli_fetch_array($com_run, MYSQLI_ASSOC)) {
            $act_id = $rws['act_id'];
            $act = $rws['act'];
            $lb = ($rws['unit_label'] == '0.0-0.0 unit') ? '' : $rws['unit_label'];
            $lu = ($rws['less_unit'] == 0) ? '' : $rws['less_unit'];
            $lg = ($rws['great_unit'] == 0) ? '' : $rws['great_unit'];
            $result = $rws['result'];
            if ($act !== "PHYSICAL EXAM") {
              echo '&nbsp;' . $j++ . '- ' . $act . '&nbsp;' . '(';
              // if($result=='3')
              // 	{
              // 	echo '<font color="#006600">Negatif</font>';	
              // 	}
              // 	elseif($result=='1')
              // 	{
              // 		echo '<font color="#FF0000">Positif</font>';	
              // 	}
              // 	elseif($result=='2')
              // 	{
              // 	echo '<font color="#0033FF">'.$comment.'</font>';		
              // 	}
              // 	else
              // 	{
              if ($rws['act_id'] == 36)
                result($result);
              else
                echo '<font color="#0033FF">' . $result . '</font>';
              // }							
              echo ') ' . $lu . ' - ' . $lg . ' ' . $lb . '<br>';
            }
          }
          echo '</td>';
          echo '<input type="hidden" name="code" value="' . $lien . '">';
          // $datex=date('Y-m-d',strtotime());
          $com = "SELECT orders.date FROM orders,acts WHERE client_id='$lien' AND acts.act_id=orders.item_id";
          $com_run = mysqli_query($link, $com);
          if (!$com_run) {
            die('Could not get data:' . mysqli_error($link));
          }
          while ($rws = mysqli_fetch_array($com_run, MYSQLI_ASSOC)) {
            $date = $rws['date'];

            echo ' <input type="hidden" name="date" size="8" value="' . $date . '"  autofocus="autofocus"/>';
          }
          echo ' <td width="70">
          <center>
          <button class="m-1 button1" onclick="run(' . $lien . ',' . date('Ymd') . ')"> Ok </button>
          </center></td>';
          echo '</form>';
          echo '</tr>';
        }
        ?>
      </table>
      <?php
      // laboratory($date1, $service, $uid);
      ?>
      <br><br>
    </div>
  </div>
<?php
}

function result($result)
{
  if ($result == 1) {
    echo '<font color="#0033FF">A-</font>';
  }
  if ($result == 2) {
    echo '<font color="#0033FF">A+</font>';
  }
  if ($result == 3) {
    echo '<font color="#0033FF">B-</font>';
  }
  if ($result == 4) {
    echo '<font color="#0033FF">B+</font>';
  }
  if ($result == 5) {
    echo '<font color="#0033FF">AB-</font>';
  }
  if ($result == 6) {
    echo '<font color="#0033FF">AB+</font>';
  }
  if ($result == 7) {
    echo '<font color="#0033FF">O-</font>';
  }
  if ($result == 8) {
    echo '<font color="#0033FF">0+</font>';
  }
}
?>
<script>
  function insuranceSearch() {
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