<?php include(__DIR__ . '/link.php') ?>

<!DOCTYPE html
  PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<title>.::Mutuelle de santé</title>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="refresh" content="">
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="style.css" type="text/css" media="screen" />
  <script type="text/javascript" src="highslide/highslide-with-html.js"></script>
  <link rel="stylesheet" type="text/css" href="highslide/highslide.css" />

  <script type="text/javascript">
    hs.graphicsDir = 'highslide/graphics/';
    hs.outlineType = 'rounded-white';
    hs.wrapperClassName = 'draggable-header';
  </script>
  <style>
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
  <script type="text/javascript" src="script.js"></script>

  <script>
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
  </script>
  <link href="css.css" rel="stylesheet" type="text/css" media="screen" />
  <?php
  error_reporting(E_PARSE | E_ERROR);
  // include(__DIR__ . '/link.php');
  session_start();
  if (!$_SESSION['name']) {
    header("Location: login.php");
    exit;
  }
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
  $name = $_SESSION['name'];
  $usr = $_SESSION['name'];
  $select_query = "SELECT * FROM users WHERE fullname='$usr'";
  $select_query_run = mysqli_query($link, $select_query);
  if (!$select_query_run) {
    die('Error in the SELECT query' . mysqli_error($link));
  }
  while ($rowx = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC)) {
    $use_id = $rowx['id'];
  }
  ?>
  <?php
  $msg = $_GET['msg'];
  $idc = $_GET['id'];
  if (isset($_POST['code'])) {
    $code = $_POST['code'];
    $fullname = $_POST['fullname'];
    $a = mysqli_query($link, "INSERT INTO patients (musa_code, noms) 
                               VALUES ('$code', '$fullname')");
    if (!$a) {
      die('Could not Insert data: ' . mysqli_error($link));
    }
  }
  ?>
  <style>
    .button {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      background-color: #069;
      color: #FFFFFF;
      text-align: center;
      font-size: 16px;
      padding: 7px;
      width: auto;
      transition: all 0.5s;
      cursor: pointer;
      margin: 2px;
    }

    .button span {
      cursor: pointer;
      display: inline-block;
      position: relative;
      transition: 0.5s;
    }

    .button span:after {
      content: '»';
      position: absolute;
      opacity: 0;
      top: 0;
      right: -20px;
      transition: 0.5s;
    }

    .button:hover span {
      padding-right: 25px;
    }

    .button:hover span:after {
      opacity: 1;
      right: 0;
    }

    .contentx {
      width: 785px;
      opacity: 1;
      background-image: url(images/content2.png);
      background-repeat: no-repeat;
      background-color: #FFF;
      position: absolute;
      left: 18px;
      top: 114px;
      box-shadow: 0px 0px 0px #888888;
      padding: 2px;
      margin: 1px 0;
      border: 0px solid #000;
      box-shadow: inset 5px 5px 5px rgba(0, 0, 0, .2);
      border-radius: 0px 0px 0px 0px;
      -webkit-box-shadow: inset 0 1px 4px rgba(0, 0, 0, .2);
      -webkit-border-radius: 10px;
      border-color: #000;
      box-shadow: 0px 0px 5px #000;
      height: 596px;
      overflow: auto;
    }

    input,
    select {
      border: 1px solid #069;
      height: 22px;
      padding-left: 30px;
      font-size: 16px;
    }

    input.xyz {
      border: 1px solid #069;
      height: 22px;
      padding-left: 2px;
      font-size: 16px;
    }

    /* ///////////////////////////POP UP/////////////////////////////////////////////////////// */
    /* Button used to open the contact form - fixed at the bottom of the page */
    .open-button {
      background-color: #555;
      color: white;
      padding: 16px 20px;
      border: none;
      cursor: pointer;
      opacity: 0.8;
      position: absolute;
      bottom: 23px;
      right: 28px;
      width: 280px;
    }

    /* The popup form - hidden by default */
    .form-popup {
      display: none;
      position: absolute;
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
      /* background-color:#C2E7FC; */
    }

    /* Full-width input fields */
    .form-container input[type=text],
    .form-container input[type=password] {
      width: 70%;
      padding: 5px;
      margin: 5px 0 12px 0;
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
      background-color: #069;
      color: white;
      padding: 16px 20px;
      border: none;
      cursor: pointer;
      width: 40%;
      margin-bottom: 10px;
      opacity: 0.8;
    }

    /* Add a red background color to the cancel button */
    .form-container .cancel {
      background-color: red;
    }

    /* Add some hover effects to buttons */
    .form-container .btn:hover,
    .open-button:hover {
      opacity: 1;
    }

    /* //////////////////////////////////////////////////////////////////////////////////////////// */
  </style>
</head>

<body>
  <div class="all_container">
    <div class="show"></div>
    <!--<div class="liguini">
<div class="img1"></div>-->
    <div class="show">
      <div style="position:absolute;">
        <div class="menu1"><a href="home.php"><img style="position:absolute; left: 210px; top: -13px;"
              src="img/home.png" alt="Saisie" /></a></div>
        <div class="menu1"><a href="applications.php"><img style="position:absolute; left: 250px; top: -13px; "
              src="img/app.png" /></a></div>
        <div class="menu1"><a href="logout.php"><img style="position:absolute; left: 280px; top: -13px; "
              src="img/logout.png" /></a></div>
        <div class="menu1"><a href="inbox.php"
            onclick="return hs.htmlExpand(this, { objectType:'iframe'} )"><img
              style="position:absolute; left: 310px; top: -13px; " src="img/coment2.png" />
            <?php
            $products = "SELECT count(msg) AS msgs FROM messages,users WHERE users.id=messages.from_id AND messages.to_id='$use_id' AND ifread=0 ORDER BY msg_date DESC";
            $retval = mysqli_query($link, $products);
            if (! $retval) {
              die('Could not get data: ' . mysqli_error($link));
            }
            while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
              $msgs = $row['msgs'];
              if ($msgs > 0) {
                echo '<span class="blink" style="position:absolute; left: 330px; top: -22px; background-color:#FF0; border-radius:60%; ">';
                echo $msgs;
                echo '</span>';
              }
            }
            ?>
          </a></div>
        <?php
        $noon = date('12:00:00');
        $evening = date('17:30:00');
        $now = date('H:i:s');
        if ($now > $noon && $now < $evening) {
          echo '<br>Bon Apres-midi ' . $_SESSION['name'] . '!';
        } elseif ($now > $evening) {
          echo '<br>Bonsoir ' . $_SESSION['name'] . '!';
        } else {
          echo '<br>Bonjour ' . $_SESSION['name'] . '!';
        }
        ?>
      </div>
    </div>
  </div>
  <div class="contentx">
    <div
      style="width: 231px; height: 24px; position: absolute; background-color: #F00; border-radius: 10px 10px 0px 0px; left: 546px; top: 27px;">
      &nbsp;&nbsp;<b>MUTUELLE DE SANTE</b>
      <div
        style="background-color: #C2E7FC; border: 1px solid #09F; box-shadow: 0px 0px 5px 0px #000; border-radius: 5px 5px 5px 5px; width: 766px; height: 530px; position: absolute; left: -534px; top: 25px;">
        <center><br />
          <form method="POST" action="details.php" name="form1"
            onsubmit="return stringlength(document.form1.insurance_code,16,16)">
            <table>
              <tr>
                <td align="right">Date</td>
                <td><input type="text" size="10" value="<?php echo date('Y-m-d') ?>" placeholder=""
                    name="date" autofocus="autofocus" /></td>
                <div id="poll1"></div>
              </tr>
              <tr>
                <td align="right">District(MUSA)</td>
                <td>
                  <?php
                  $products = "SELECT distrcode, distrname FROM district";
                  echo '<select  name="district" onchange="getVote(this.value)" required>';
                  echo '<option  value="">------------</option>';
                  echo '<option  value=""></option>';
                  $retval = mysqli_query($link, $products);
                  if (! $retval) {
                    die('Could not get data: ' . mysqli_error($link));
                  }
                  while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                    echo '<option  value="' . $row['distrname'] . '">' . $row['distrname'] . '</option>';
                  }
                  echo '</select>';
                  ?>
                </td>
              </tr>
              <tr>
                <td align="right">Section(MUSA)</td>
                <td>
                  <div id="poll"></div>
                </td>
              </tr>
              <tr bgcolor="">
                <td align="right">Location</td>
                <td>
                  <select style="width:150px;" name="department_aff" required>
                    <option value=""></option>
                    <option value="Z">Zone</option>
                    <option value="HZ">Hors Zone</option>
                    <option value="HD">Hors District</option>
                  </select>
                </td>
              </tr>
              <tr>
                <td align="right">District(Patient)</td>
                <td>
                  <?php
                  $products = "SELECT distrcode, distrname FROM district";
                  echo '<select  name="districtp" onchange="getVote3(this.value)" required>';
                  echo '<option  value="">------------</option>';
                  $retval = mysqli_query($link, $products);
                  if (! $retval) {
                    die('Could not get data: ' . mysqli_error($link));
                  }
                  while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                    echo '<option  value="' . $row['distrname'] . '">' . $row['distrname'] . '</option>';
                  }
                  echo '</select>';
                  ?>
                </td>
              </tr>
              <tr>
                <td align="right">Sector(Patient)</td>
                <td>
                  <div id="poll3"></div>
                </td>
              </tr>
              <tr>
                <td align="right">Cell</td>
                <td><input type="text" size="50" placeholder="" name="cell" required /></td>
              </tr>
              <tr>
                <td align="right">Village</td>
                <td><input type="text" size="50" placeholder="" name="village" required /></td>
              </tr>
              <tr>
                <td align="right"><strong>NOM DU CHEF DE MENAGE</strong></td>
                <td><input type="text" size="50" placeholder="" name="chef" required /></td>
              </tr>
              <tr>
                <td align="right">ID number/ Application Number(if no ID)</td>
                <td><input autocomplete="off" type="text" size="50" name="insurance_code"
                    onKeyup="getVote2(this.value)" required /></td>
              </tr>
              <tr>
                <td align="right"><strong>NOM DU BENEFICIAIRE</strong></td>
                <td><input type="text" size="50" placeholder="" name="beneficiary" required /></td>
              </tr>
              <tr>
                <td align="right">ID number if exists</td>
                <td id="poll4"><input autocomplete="off" type="text" size="50" placeholder=""
                    name="famille" /></td>
              </tr>
              <tr>
                <td align="right">Telephone</td>
                <td><input autocomplete="off" type="text" size="50" placeholder="" name="police" /></td>
              </tr>
              <tr>
                <td align="right">Categorie</td>
                <td>
                  <select style="font-size:16px;width:150px;" name="categorie" required>
                    <option></option>
                    <option value="3">3</option>
                    <option value="1">1</option>
                    <option value="2">2</option>
                    <option value="4">4</option>
                    <option value="5">5</option>
                    <option value="6">6</option>
                    <option value="Sp caise">Sp caise</option>
                  </select>
                </td>
              </tr>
              <tr>
                <td align="right">Age</td>
                <td>
                  <?php include "medi_dob.php"; ?>
                </td>
              </tr>
              <tr>
                <td align="right">Sexe</td>
                <td><select name="sex" required style="width:150px;">
                    <option value=""></option>
                    <option value="F">Female</option>
                    <option value="M">Male</option>
                  </select></td>
              </tr>
              <tr>
                <td></td>
                <td>
                  <input type="hidden" name="insurance" value="MUSA" />
                  <button class="button"
                    onclick="return stringleng(document.form1.abc)"><span>Ajouter</span></button>
                  <font color="#FF0000" size="+1"><?php echo $msg; ?></font>
                </td>
              </tr>
            </table>
          </form>
        </center>
        <!-- /////////////////////////POP UP//////////////////////////////////////////// -->

        <!-- <div class="form-popup" id="myForm" style="background-color:#C2E7FC; "> -->
        <iframe src="popop.php" class="form-popup" id="myForm" frameborder="0"
          style="background-color:#C2E7FC;position:absolute;top:60px;height:340px;"></iframe>
        <!-- </div> -->
        <!-- ////////////////////////////////////////////////////////////////////// -->
      </div>
    </div><br /><br /><br />
    <h3></h3>
    <iframe src="sync.php"
      style="position:100px; border: 0px solid #069;  left:500px;  height:100px; width:100px;"></iframe>
  </div>

  <!--<form action="details.php" method="post" target="_parent">-->
  <div id="poll2"
    style="position:absolute; border: 0px solid #069;  left:820px;  height:100px; width:120px; top:50px"></div>
  <!--</form>-->
  <div id="overv">
    <img id="icon" src="img/warn.png" width="40" height="34" />
    <h3 id="ov">
      <font color="#000">Nouveau client</font>
    </h3>
    <p>&nbsp;</p>
  </div>
  <div id="footer"></div>
  </div>
  <script>
    function openForm() {
      document.getElementById("myForm").style.display = "block";
    }

    function closeForm() {
      document.getElementById("myForm").style.display = "none";
    }
  </script>
  <script type="text/javascript" src="string-length.js"></script>
</body>

</html>