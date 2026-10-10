<?php include(__DIR__ . '/head.php'); ?>
<title>.::MUSA::.</title>
<?php include(__DIR__ . '/navbar.php'); ?>
<script type="text/javascript" src="script.js"></script>

<script>
  function getVotep(int) {
    console.log(int);
    if (window.XMLHttpRequest) {
      // code for IE7+, Firefox, Chrome, Opera, Safari
      xmlhttp = new XMLHttpRequest();
    } else { // code for IE6, IE5
      xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }
    xmlhttp.onreadystatechange = function() {
      if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
        document.getElementById("pollz").innerHTML = xmlhttp.responseText;
      }
    }
    xmlhttp.open("GET", "sec.php?districtp=" + int, true);
    xmlhttp.send();
  }

  function getVotepa(int) {
    if (window.XMLHttpRequest) {
      // code for IE7+, Firefox, Chrome, Opera, Safari
      xmlhttp = new XMLHttpRequest();
    } else { // code for IE6, IE5
      xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }
    xmlhttp.onreadystatechange = function() {
      if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
        document.getElementById("pollza").innerHTML = xmlhttp.responseText;
      }
    }
    xmlhttp.open("GET", "sec.php?sectorp=" + int, true);
    xmlhttp.send();
  }

  // Call function on page load or based on an event
  window.onload = function() {
    getVotepa(1); // Example call with sectorp = 1
  };

  function getVotepad(int) {
    if (window.XMLHttpRequest) {
      // code for IE7+, Firefox, Chrome, Opera, Safari
      xmlhttp = new XMLHttpRequest();
    } else { // code for IE6, IE5
      xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }
    xmlhttp.onreadystatechange = function() {
      if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
        document.getElementById("pollzad").innerHTML = xmlhttp.responseText;
      }
    }
    xmlhttp.open("GET", "sec.php?cellp=" + int, true);
    xmlhttp.send();
  }

  function getVote(int) {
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
    xmlhttp.open("GET", "sec.php?district=" + int, true);
    xmlhttp.send();
  }

  function getVote1(int) {
    if (window.XMLHttpRequest) {
      // code for IE7+, Firefox, Chrome, Opera, Safari
      xmlhttp = new XMLHttpRequest();
    } else { // code for IE6, IE5
      xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }
    xmlhttp.onreadystatechange = function() {
      if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
        document.getElementById("poll1").innerHTML = xmlhttp.responseText;
      }
    }
    xmlhttp.open("GET", "datedetails.php?date=" + int, true);
    xmlhttp.send();
  }

  function getVote2(int) {
    if (window.XMLHttpRequest) {
      // code for IE7+, Firefox, Chrome, Opera, Safari
      xmlhttp = new XMLHttpRequest();
    } else { // code for IE6, IE5
      xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }
    xmlhttp.onreadystatechange = function() {
      if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
        document.getElementById("poll2").innerHTML = xmlhttp.responseText;
      }
    }
    xmlhttp.open("GET", "clid.php?codec=" + int, true);
    xmlhttp.send();
  }

  function getVote3(int) {
    if (window.XMLHttpRequest) {
      // code for IE7+, Firefox, Chrome, Opera, Safari
      xmlhttp = new XMLHttpRequest();
    } else { // code for IE6, IE5
      xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }
    xmlhttp.onreadystatechange = function() {
      if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
        document.getElementById("poll3").innerHTML = xmlhttp.responseText;
      }
    }
    xmlhttp.open("GET", "districs.php?codec=" + int, true);
    xmlhttp.send();
  }

  function getVote4(int) {
    if (window.XMLHttpRequest) {
      // code for IE7+, Firefox, Chrome, Opera, Safari
      xmlhttp = new XMLHttpRequest();
    } else { // code for IE6, IE5
      xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }
    xmlhttp.onreadystatechange = function() {
      if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
        document.getElementById("poll4").innerHTML = xmlhttp.responseText;
      }
    }
    xmlhttp.open("GET", "ages.php?age=" + int, true);
    xmlhttp.send();
  }

  function stringleng(inputtxt) {
    var field = inputtxt.value;
    if (isNaN(field)) {
      alert("Please Enter a valid date !");
      return false;
      document.form1.date.focus();
    }
  }

  function wipe(int) {
    var sector = document.getElementById("update_sector");
    var cell = document.getElementById("update_cell");
    var village = document.getElementById("update_village");
    // alert(sector.value);
    getVotep(int)
    sector.style.display = "none";
    cell.style.display = "none";
    village.style.display = "none";
    // alert(sector.value);
  }
</script>
</head>

<div class="container">
  <div class="row">
    <div class="col-lg-7 pt-4">
      <div class="row mob">
        <?php
        if (isset($_POST['update_client'])) {
          $sel = "SELECT * FROM patients WHERE patient_id = " . $_GET['client_id2'] . " ";
          $qry = mysqli_query($link, $sel);
          $rowkk = mysqli_fetch_array($qry);
          $code = $_GET['client_id2'];
          $beneficiary = $_POST['beneficiary'];
          $famille = $_POST['famille'];
          $categorie = $_POST['categorie'];
          $insurance_code = $_POST['insurance_code'];
          $insurance = $_POST['insurance'];
          $cellule = $_POST['cell'];
          $serie = $_POST['serie'];
          $user = $_SESSION['name'];
          $village = $_POST['village'];
          $police = $_POST['police'];
          $sex = $_POST['sex'];
          $chef = $_POST['chef'];
          //no change
          $district = $_POST['district'];
          $section = $rowkk['section'];
          if (isset($_POST['sector'])) {
            $sector = $_POST['sector'];
          } else {
            $sector = $rowkk['sector'];
          }

          $adherent = $_POST['adherent'];
          $department_aff = $_POST['department_aff'];

          $prison = $_POST['prisoner'];
          $disability = $_POST['disability'];
          $ageyear = $_POST['age'];

          $query = "UPDATE patients SET beneficiary='$beneficiary',famille='$famille',categorie='$categorie',
           insurance_code='$insurance_code',insurance='$insurance',cellule='$cellule',district='$district',age='$ageyear',
           serie='$serie',user='$user',village='$village',police='$police',sex='$sex',chef='$chef',section='$section',sector='$sector',prisoner='$prison',disability='$disability',adherent='$adherent',department_aff='$department_aff' WHERE patient_id=$code";
          $query_run = mysqli_query($link, $query);
          if (!$query_run) {

            echo '<script> alert("Data failed")' . mysqli_error($link) . '</script>';
          } else {
            echo '<script> alert("Data Updated")</script>';
            header("location:details.php");
          }
        }
        if (isset($_GET['client_id2'])) {

          $sel = "SELECT * FROM patients WHERE patient_id = " . $_GET['client_id2'] . " ";
          $qry = mysqli_query($link, $sel);
          $rowkk = mysqli_fetch_array($qry);

          $sectid = $rowkk['sector'];
          $distid = $rowkk['district'];
          $cellidd = $rowkk['cellule'];
          $villid = $rowkk['village'];
          $selokc = "SELECT cell,cell_id FROM cells_client WHERE cell_id='$cellidd'";
          $qryokc = mysqli_query($link, $selokc);
          $rowksc = mysqli_fetch_array($qryokc);
          $cellid = $rowksc['cell_id'];
          $cell = $rowksc['cell'];
          $selok = "SELECT sector,district_id FROM sectors_client WHERE sector_id = " . $rowkk['sector'] . " ";
          $qryok = mysqli_query($link, $selok);
          $rowks = mysqli_fetch_array($qryok);
          $districtt = $rowks['district_id'];
          $sect = $rowks['sector'];
          $selokk = "SELECT village,village_id FROM villages WHERE village_id='$villid'";
          $qryokk = mysqli_query($link, $selokk);
          $rowksk = mysqli_fetch_array($qryokk);
          $village = $rowksk['village'];
          $distokk = "SELECT district FROM districts_client WHERE district_id='$distid'";
          $qryokkd = mysqli_query($link, $distokk);
          $rowkskd = mysqli_fetch_array($qryokkd);
          $districtid = $rowkskd['district'];

          if ($rowkk['insurance'] == "MUSA") {
            include(__DIR__ . '/update_musa.php');
          } elseif ($rowkk['insurance'] == "RSSB") {
            include(__DIR__ . '/update_rssb.php');
          } elseif ($rowkk['insurance'] == "MMI") {
            include(__DIR__ . '/update_mmi.php');
          } elseif ($rowkk['insurance'] == "PRIME") {
            include(__DIR__ . '/update_prime.php');
          } elseif ($rowkk['insurance'] == "RADIANT") {
            include(__DIR__ . '/update_radiant.php');
          } elseif ($rowkk['insurance'] == "SANLAM") {
            include(__DIR__ . '/update_sanlam.php');
          } elseif ($rowkk['insurance'] == "INDIGENT") {
            include(__DIR__ . '/update_indigent.php');
          } else {
            // prive
            include(__DIR__ . '/update_prive.php');
          }
        }

        ?>

      </div>
    </div>
    <div class="col-lg-5">
      <div id="poll2"
        style="border:0px solid #069;height:92vh;width:715px;margin-top:60px;font-size:4px;color:#000;overflow:auto;">
      </div>
    </div>
  </div>
</div>
<?php include(__DIR__ . '/foot.php'); ?>