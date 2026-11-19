<?php include(__DIR__ . '/head.php'); ?>
<title>.::MUSA::.</title>
<style>
  .loader {
    border: 0px solid #f00;
    height: 30px;
    width: 30px;
    display: none;
    /* position: fixed; */
    /* top: 50%;
      left: 50%; */
    transform: translate(-50%, -50%);
    z-index: 9999;
  }

  .loaderimg {
    height: 30px;
    width: 30px;
    border: 0px;
    border-radius: 30px;
  }
</style>
<?php
include(__DIR__ . '/navbar.php');
// if(isset($_POST['pswd'])){
//   $username = $_POST['username'];
//   $password = $_POST['pswd'];
//   echo $username.'+'.$password;
// }
?>
<script type="text/javascript" src="script.js"></script>
<script src="scrape_login/suggestions.js"></script>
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

  function getVotep(int) {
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
        // document.getElementById("rssb2").style.display='none';
        // document.getElementById("rssb").style.display='none';
      }
      if (xmlhttp.readyState == 4 && xmlhttp.status == 200 && int.length == 16) {
        getVote5(int);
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

  function getVote5(int) {
    //     checkFileUpdated(function(result) {
    //   // console.log('Returned value:', result);
    //   if(result===1){
    //     document.getElementById('loader').style.display = 'block';
    //     var interval = setInterval(checkFileUpdated, 1000);
    //   }else{
    //     document.getElementById('loader').style.display = 'none';
    //     clearInterval(interval);
    //   }
    // });
    function startChecking() {
      var interval = setInterval(function() {
        checkFileUpdated(function(result) {
          if (result === '1') {
            document.getElementById('loader').style.display = 'block';
          } else {
            document.getElementById('loader').style.display = 'none';
            clearInterval(interval);
          }
        });
      }, 1000);
    }

    // Start the interval
    // startChecking();

    // code for IE7+, Firefox, Chrome, Opera, Safari
    if (window.XMLHttpRequest) {
      xmlhttp = new XMLHttpRequest();
    } else {
      xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }
    xmlhttp.onreadystatechange = function() {
      if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
        console.log(xmlhttp.responseText);
      }
    }
    xmlhttp.open("GET", "scrape_login/sending.php?idx=" + int, true);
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

  function tryit() {
    document.getElementById("rssb").style.display = 'block';
    document.getElementById("rssb2").style.display = 'block';
    document.getElementById("poll2").style.display = 'none';
  }

  function countId(id) {
    if (id.length == 16) {
      getVote5(id);
    }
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
    xhttp.open("GET", "scrape_login/sending.php?username=" + username + "&password=" + password, true);
    xhttp.send();
  }
</script>
<!-- <script type="text/javascript" src="scrape/index.js"></script> -->
<script>
  var filePath = 'scrape_login/assets/familyInfo.json';
  var previousModifiedTime = null;

  // Function to check if file is updated
  function checkFileUpdated(callback) {
    // console.log('first');
    // document.getElementById('loader').style.display = 'block';
    var xhr = new XMLHttpRequest();
    xhr.open('GET', filePath, true);
    xhr.onreadystatechange = function() {
      if (xhr.readyState === 4 && xhr.status === 200) {
        var modifiedTime = xhr.getResponseHeader('Last-Modified');
        // if (modifiedTime===previousModifiedTime){
        //   console.log('1 equal ',modifiedTime,previousModifiedTime);              
        // }else{
        //   console.log('0 Not Equal ',modifiedTime,previousModifiedTime);
        // }

        if (modifiedTime !== previousModifiedTime) {
          // document.getElementById('loader').style.display = 'none';
          // clearInterval(interval);
          callback('0');
        } else {
          // document.getElementById('loader').style.display = 'block';
          // doit();
          callback('1');
        }

        // Update the previous modified timestamp
        previousModifiedTime = modifiedTime;
      }
    };
    xhr.send();
  }

  // Show the loader
  // loader.style.display = 'block';
  // document.getElementById('loader').style.display = 'block';

  // Check for file update every second
  // function doit(){      
  //   var interval = setInterval(checkFileUpdated, 1000);
  // }
  // var interval = setInterval(checkFileUpdated, 1000);
</script>
</head>
<div class="container">
  <div class="row">
    <div class="col-lg-7 pt-4">
      <div class="row mob">
        <div class="d-flex d-none d-md-none d-sm-none d-lg-block" style="width:231px;height:24px;position:absolute;background-color:#F00;border-radius:10px 10px 0px 0px;left:435px;top:50px;color:#FFF;"> &nbsp;&nbsp;<b>MUTUELLE DE SANTE</b></div>
        <div class="clearfix"></div>
        <div class="d-flex d-none d-md-none d-sm-block d-lg-none" style="width:180px;height:24px;position:absolute;background-color:#F00;border-radius:10px 10px 0px 0px;left:360px;top:57px;z-index:1;color:#FFF;"> &nbsp;&nbsp;<b>MUTUELLE DE SANTE</b></div>
        <div class="clearfix"></div>
        <!-- <div id="overv" class="d-flex"> -->
        <div class="d-flex d-none d-md-block d-sm-none d-lg-none" style="width: 231px; height: 24px; position: absolute;background-color:#F00;border-radius: 10px 10px 0px 0px; left: 490px; top: 57px;color:#FFF;"> &nbsp;&nbsp;<b>MUTUELLE DE SANTE</b></div>
        <div class="clearfix"></div>
        <!-- <img src="img/warn.png" width="40" height="34" /> -->
        <!-- <h3><font color="#000">&nbsp;New client</font></h3>     -->
        <form method="POST" action="musax.php" onsubmit="senddata(event);alert('You are logged in..!')">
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
        </form>
        <a href="kwivuza.php" target="_blank" class="button" style="position: absolute; width: 160px; border: 1px solid #09F; height: 31px; left: 502px; top: 95;">
          RSSB Kwivuza
        </a>
        <!-- </div> -->
        <div class="ml-1 musadiv_musax">
          <center><br />
            <?php
            function sanitizeInput($data)
            {
              return htmlspecialchars(trim($data));
            }

            $file = 'scrape_login/assets/' . DIRECTORY_SEPARATOR . 'familyInfo.json';

            $musas = json_decode(file_get_contents('scrape_login/assets/familyMembers.json'));
            $familyInfo = json_decode(file_get_contents('scrape_login/assets/familyInfo.json'));
            function input_musa($name, $title, $value, $onKeyup)
            {
            ?>
              <tr>
                <td align="right"><?= $title ?></td>
                <td style="padding-right:100px;">
                  <input style="font-size:13px;" class="form-control form-control-sm" type="text" size="50" value="<?= $value ?>" name="<?= $name ?>" onKeyup="'.$onKeyup.'" required />
                </td>
              </tr>
            <?php
            }
            ?>
            <form method="POST" class="form-horizontal" role="form" action="details.php" name="form1" onsubmit="return stringlength(document.form1.insurance_code,16,16)">
              <table class="text-dark">
                <!-- ID chef de famille   -->
                <tr>
                  <?php

                  if (file_exists($file)) {
                  ?>
                    <td width="255" align="right">ID number/ Application Number(if no ID)</td>
                    <td style="padding-right:100px;">
                      <?php
                      $id = $familyInfo[0]->id;

                      if (empty($id))
                        echo '<input style="font-size:13px;" class="form-control form-control-sm" autocomplete="off" value="" type="text" size="50" name="insurance_code" onKeyup="getVote2(this.value)" required />';
                      else
                        echo '<input style="font-size:13px;" class="form-control form-control-sm" autocomplete="off" value="' . $id . '" type="text" size="50" name="insurance_code" onKeyup="getVote2(this.value)" required />';
                      ?>
                    </td>
                </tr>
              <?php
                  } else {
                    input_musa("insurance_code", "ID number/ Application Number(if no ID)", $insurance_code, '');
                  }
              ?>
              <!-- BENEFICIARY NAME -->
              <tr bgcolor="">
                <td align="right">BENEFICIARY</td>
                <td style="padding-right:100px;">
                  <input id="benes_name" type="text" class="form-control" placeholder="Select a Name" name="beneficiary" onclick="showSuggestions(this.value, 'bene');">
                  <div id="bene_suggestions" class="list-group position-fixed" style="z-index: 1; width: 14.80%; overflow: auto; max-height: 200px;background:#069;"></div>
                  <!-- <input id="benes_eligibility" type="text" class="form-control" style="background: none;border:none;color:green;" name="" placeholder="" disabled> -->
                  <div id="benes_eligibility" class="form-control" style="background: none;border:none;color:green;height:20px;"></div>
                  <div class="loader" id="loader">
                    <img class="loaderimg" src="img/giphy.gif" alt="Loading...">
                  </div>
                </td>
              </tr>
              <!-- date  -->
              <tr>
                <td width="255" align="right">Date</td>
                <td style="padding-right:100px;">
                  <input type="text" style="font-size:13px;" class="form-control form-control-sm" value="<?php echo date('Y-m-d') ?>" name="date" autofocus="autofocus" />
                </td>
                <div id="poll1"></div>
              </tr>
              <!-- MUSA district  -->
              <?php function district($link, $district, $vote, $name)
              { ?>
                <tr>
                  <td align="right">District(MUSA)</td>
                  <td style="padding-right:100px;">
                    <?php
                    $products = "SELECT distrcode, distrname FROM district";
                    echo '<select  style="font-size:13px;" class="form-control form-control-sm" name="' . $name . '" onchange="' . $vote . '">';
                    echo '<option  value="' . $district . '">' . $district . '</option>';
                    echo '<option  value=""></option>';
                    $retval = mysqli_query($link, $products);
                    if (!$retval) {
                      die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                      echo '<option  value="' . $row['distrname'] . '">' . $row['distrname'] . '</option>';
                    }
                    echo '</select>';
                    ?>
                  </td>
                </tr>
              <?php }
              district($link, $district, "getVote(this.value)", "district");
              ?>
              <!-- MUSA section  -->
              <tr>
                <td align="right">Section(MUSA)</td>
                <td style="padding-right:100px;">
                  <div id="poll"></div>
                </td>
              </tr>
              <!-- Hors Zone -->
              <tr bgcolor="">
                <td align="right">Location</td>
                <td style="padding-right:100px;">
                  <select style="font-size:13px;" class="form-control form-control-sm" name="department_aff">
                    <option value="<?= $department_aff ?>"><?= $department_aff ?></option>
                    <option value="Z">Zone</option>
                    <option value="HZ">Hors Zone</option>
                    <option value="HD">Hors District</option>
                  </select>
                </td>
              </tr>
              <!-- Patient district
                  <tr bgcolor="">
                    <td align="right">District(Patient)</td><td style="padding-right:100px;">  
                    <input id="benes_district" type="text" class="form-control" name="cell" placeholder="">
                    </td>
                  </tr> -->
              <!-- MUSA district  -->
              <?php function districtp($link, $district, $vote, $name)
              { ?>
                <tr>
                  <td align="right">District(Patient)</td>
                  <td style="padding-right:100px;">
                    <?php
                    $products = "SELECT district_id, district FROM districts_client";
                    echo '<select  style="font-size:13px;" class="form-control form-control-sm" name="' . $name . '" onchange="' . $vote . '">';
                    echo '<option  value="' . $district . '">' . $district . '</option>';
                    echo '<option  value=""></option>';
                    $retval = mysqli_query($link, $products);
                    if (!$retval) {
                      die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                      echo '<option  value="' . $row['district'] . '">' . $row['district'] . '</option>';
                    }
                    echo '</select>';
                    ?>
                  </td>
                </tr>
              <?php }
              districtp($link, $district, "getVotep(this.value)", "district");
              ?>

              <!-- Patient Sector -->
              <tr bgcolor="">
                <td align="right">Sector(Patient)</td>
                <!-- <td style="padding-right:100px;"></td>  -->
                <!-- <input id="benes_sector" type="text" class="form-control" name="sector" placeholder=""> -->
                <td style="padding-right:100px;">
                  <div id="pollz"></div>
                </td>
              </tr>
              <!-- Patient Cell -->
              <tr bgcolor="">
                <td align="right">Cell</td>
                <!-- <td style="padding-right:100px;"></td> 
                    <input id="benes_cell" type="text" class="form-control" name="cell" placeholder="">
                    </td> -->
                <td style="padding-right:100px;">
                  <div id="pollza"></div>
                </td>
              </tr>
              <!-- Patient Village -->
              <tr bgcolor="">
                <td align="right">Village</td>
                <!-- <td style="padding-right:100px;">  
                    <input id="benes_village" type="text" class="form-control" name="village" placeholder="">
                    </td> -->
                <td style="padding-right:100px;">
                  <div id="pollzad"></div>
                </td>
              </tr>
              <!-- NOM DU CHEF DE MENAGE -->
              <?php
              // if(file_exists($file)){
              //   foreach($musas as $musa){
              //     if($musa->insu_code==$insurance_code ){
              //       $chef =$musa->names;
              //       input_musa("chef","NOM DU CHEF DE MENAGE",$chef,'');
              //     }
              //   }
              // }else{
              //   input_musa("chef","NOM DU CHEF DE MENAGE",$chef,'');
              // }  
              ?>
              <tr bgcolor="">
                <td align="right">NOM DU CHEF DE MENAGE</td>
                <td style="padding-right:100px;">
                  <input id="benes_chef" type="text" class="form-control" name="chef" placeholder="">
                </td>
              </tr>

              <!-- ID number if exists -->
              <tr bgcolor="">
                <td align="right">ID number if exists</td>
                <td style="padding-right:100px;">
                  <input id="famille" type="text" class="form-control" name="famille" placeholder="BENEFICIARY ID">
                </td>
              </tr>

              <?php
              // foreach($musas as $musa){
              //   if($musa->insu_code==$insurance_code ){
              //     $chef =$musa->names;
              //     input_musa("police","Telephone",$police,'');
              //   }
              // }
              ?>
              <!-- Telephone -->
              <tr bgcolor="">
                <td align="right">Telephone</td>
                <td style="padding-right:100px;">
                  <input id="tel" type="text" class="form-control" name="tel" placeholder="">
                </td>
              </tr>

              <!-- Category -->
              <tr bgcolor="">
                <td align="right">Category</td>
                <td style="padding-right:100px;">
                  <input id="" type="text" class="form-control" name="categorie" placeholder="" required>
                </td>
              </tr>

              <!-- Happy birthday to you -->
              <tr>
                <td align="right">Age</td>
                <td style="padding-right:100px;">
                  <div style="display:flex;">
                    <?php include "medi_dob_musa.php"; ?>
                    <input id="benes_age" style="margin-left:6px; font-size:13px;border:0px solid #fff;width:97px;" class="form-control form-control-sm" type="text" size="20" name="age" required />
                  </div>

                </td>
              </tr>

              <!-- SEX -->
              <tr bgcolor="">
                <td align="right">SEX</td>
                <td style="padding-right:100px;">
                  <input id="benes_sex" type="text" class="form-control" name="sex" placeholder="Gender">
                </td>
              </tr>

              <!-- Prisoner -->
              <tr>
                <td align="right">Prisoner</td>
                <td align="center">
                  Yes<input type="checkbox" value="yes" name="prisoner">&emsp;&emsp;&emsp;
                  No<input type="checkbox" value="no" name="prisoner">
                </td>
              </tr>

              <!-- Disability -->
              <?php
              input_musa("disability", "Disability", $disability, '');
              ?>
              <!-- <tr style="background-color: none;"><td>&nbsp;</td><td></td></tr> -->
              <!-- <tr style="background-color: none;"><td>&nbsp;</td><td></td></tr>                   -->
              <tr style="background-color: none;">
                <td></td>
                <td>
                  <input type="hidden" name="insurance" value="MUSA" />
                  <button class="btn btn-primary mb-3 mt-2" onclick="return stringleng(document.form1.abc)"><span>Save</span></button>
                  <font color="#FF0000" size="+1"><?php echo $msg; ?></font>
                </td>
                <?php //} 
                ?>
              </tr>
              </table>
            </form>
          </center>
        </div>
      </div>
    </div>
    <div class="col-lg-5">
      <!-- <div class="d-flex d-none d-md-none d-sm-none d-lg-block" id="rssb2" style="width:231px;height:24px;position:absolute;background-color:#F00;border-radius:10px 10px 0px 0px;left:425px;top:57px;color:#FFF;"> &nbsp;&nbsp;<b>RSSB CHECKING</b></div> <div class="clearfix"></div> -->
      <!-- <iframe id="rssb" src="https://kwivuza.rssb.rw/rw/auth/login" style="position:absolute;top:80px;background-color: #FFF; font-size:22px; padding-left:10px; border: 1px solid #09C; border-radius: 6px; height: 86vh; width: 650px;"></iframe> -->
      <div id="poll2" style="z-index:99;border:0px solid #069;height:88vh;width:715px;margin-top:60px;font-size:4px;color:#000;overflow:auto;"></div>
    </div>
  </div>
</div>
<?php include(__DIR__ . '/foot.php'); ?>