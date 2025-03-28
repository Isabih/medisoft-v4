<?php 
include('head.php'); 
function home_old_case_use_code()
{
?>
  <form action="details_ebuzima.php" method="post" onsubmit="ale(event)" id="formabc" class="form-inline d-none d-lg-block d-md-block d-sm-none">
    <div class="form-group">
      <p class="text-dark mt-4 mb-0 pb-0">
        <strong>OLD CASE: </strong>
        <input type="text" class="form-control" placeholder="Insurance Code (IC)" name="code" autofocus />------<input type="date" class="form-control" value="<?php echo date('Y-m-d') ?>" name="date">
        <button class="btn btn-primary btn-sm">
          <span>Ok </span>
        </button>
      </p>
    </div>
  </form>

<?php
}
?>
<script type="text/javascript" language="javascript">
  function getVote5(int) {
    if (int.length == 16) {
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
    xhttp.open("GET", "scraping_old_folders/scrape/sending.php?username=" + username + "&password=" + password, true);
    xhttp.send();
  }
</script>
<script src="scrape_login/suggestions.js"></script>
<script src="lib/address.js"></script>
<title>.::eBuzima::.</title>
<?php 
include('navbar.php'); 

$user = $_SESSION['user'];
	  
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
  
      $sql = "INSERT INTO clients1 (district,sector,cellule,village,date, identification_type, identification_number, first_name, middle_name, last_name, gender, blood_group, dob, insured, insurance_provider, insurance_number, main_insured, main_insured_id_number, primary_phone_number, secondary_phone_number, email, patient_occupation, patient_religion, is_main_insurer,user) VALUES ('$district',$sector,'$cell','$village','$date', '$identification_type', $identification_number, '$first_name', '$middle_name', '$last_name', '$gender', '$blood_group', '$dob', '$insured', '$insurance_provider', $insurance_number, $main_insured, $main_insured_id_number, $primary_phone_number, $secondary_phone_number, '$email', '$patient_occupation', '$patient_religion', '$is_main_insurer','$user')";

      $qry = mysqli_query($link, $sql);
      if (!$qry) { die('Could not insert data: ' . mysqli_error($link)); }
      if ($qry) { $msg = 'Client added successfully'; }

      $link->close();
  }

?>

<div class="container">
  <div class="row">
    <?php home_old_case_use_code() ?>
    <div class="col-lg-10 pt-0">
      <div class="row mob mt-2">
        <div class="d-flex d-none d-md-none d-sm-none d-lg-block" style="width:231px;height:24px;position:absolute;background-color:#F00;border-radius:10px 10px 0px 0px;left:570px;top:57px;text-align:center;color:#FFF;"> &nbsp;&nbsp;<b>eBuzima</b></div>
        <div class="clearfix"></div>
        <div class="d-flex d-none d-md-none d-sm-block d-lg-none" style="width:180px;height:24px;position:absolute;background-color:#F00;border-radius:10px 10px 0px 0px;left:360px;top:57px;z-index:1;text-align:center;color:#FFF;"> &nbsp;&nbsp;<b>eBuzima</b></div>
        <div class="clearfix"></div>
        <div class="d-flex d-none d-md-block d-sm-none d-lg-none" style="width: 231px; height: 24px; position: absolute; background-color: #F00; border-radius: 10px 10px 0px 0px; left: 490px; top: 57px;text-align:center;color:#FFF;"> &nbsp;&nbsp;<b>eBuzima</b></div>
        <div class="clearfix"></div>
        <!-- <div id="overv" class="d-flex">
          <img src="img/warn.png" width="40" height="34" />
          <h3>
            <font color="#000">&nbsp;New client</font>
          </h3>
        </div> -->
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
        </form><br><br>
        <div class="ml-1 musadiv_ebuzima">
          <center><br />
          <font color="#FF0000" size="+1"><?php echo $msg; ?></font>
            <form method="POST" class="form-horizontal" role="form" action="details_ebuzima.php" name="form1" onsubmit="return stringlength(document.form1.abc)">

              <table class="text-dark">
                <tr>
                  <td width="305" align="right" style="padding-right:10px;"><strong>Date</strong></td>
                  <td style="padding-right:100px;"><input type="text" style="font-size:13px;" style="font-size:13px;" class="form-control form-control-sm" value="<?php echo date('Y-m-d') ?>" name="date" autofocus="autofocus" /></td>
                  <div id="poll1"></div>
                </tr>
                <tr>
                  <td align="right" style="padding-right:10px;">Main Insured Insurance Number</td>
                  <td style="padding-right:100px;"><input style="font-size:13px;" class="form-control form-control-sm" type="text" size="50" placeholder="Main Insured Insurance Number" name="main_insured_id_number" onKeyup="getVote5(this.value)" required /></td>
                </tr>
                <tr>
                  <td align="right" style="padding-right:10px;">Identification Type</td>
                  <td style="padding-right:100px;">
                    <select style="font-size:13px;" class="form-control form-control-sm" name="identification_type" required>
                      <option value=""></option>
                      <option value="nid">NID</option>
                      <option value="upid">UPID</option>
                      <option value="nid_app_number">NID_APPLICATION_NUMBER</option>
                      <option value="passport">PASSPORT</option>
                      <option value="unknown">UNKNOWN</option>
                    </select>
                  </td>
                </tr>
                <tr>
                  <td align="right" style="padding-right:10px;">Identification Number (NIDA/NIN/Passport)</td>
                  <td style="padding-right:100px;"><input style="font-size:13px;" class="form-control form-control-sm" type="text" size="50" placeholder="Identification Number" name="identification_number" required /></td>
                </tr>
                <tr>
                  <td align="right" style="padding-right:10px;">First Name</td>
                  <td style="padding-right:100px;">
                    <!-- <input style="font-size:13px;" class="form-control form-control-sm" type="text" size="50" placeholder="First Name" name="first_name" required /> -->
                  <input id="benes_name" type="text" class="form-control" placeholder="Select a Name" name="first_name" onclick="showSuggestions(this.value, 'bene');">
                  <div id="bene_suggestions" class="list-group position-fixed" style="z-index: 1; width: 14.80%; overflow: auto; max-height: 200px;background:#069;"></div>
                  <!-- <input id="benes_eligibility" type="text" class="form-control" style="background: none;border:none;color:green;" name="" placeholder="" disabled> -->
                  <div id="benes_eligibility" class="form-control" style="background: none;border:none;color:green;height:20px;"></div>
                  </td>
                </tr>
                <tr>
                  <td align="right" style="padding-right:10px;">Middle Name (optional)</td>
                  <td style="padding-right:100px;"><input style="font-size:13px;" class="form-control form-control-sm" type="text" size="50" placeholder="Middle Name (optional)" name="middle_name" /></td>
                </tr>
                <tr>
                  <td align="right" style="padding-right:10px;">Last Name</td>
                  <td style="padding-right:100px;"><input style="font-size:13px;" class="form-control form-control-sm" type="text" size="50" placeholder="Last Name" name="last_name" /></td>
                </tr>
                <tr>
                  <td align="right" style="padding-right:10px;">Gender</td>
                  <td style="padding-right:100px;">
                    <select style="font-size:13px;" id="benes_sex" class="form-control form-control-sm" name="gender" required>
                      <option value=""></option>
                      <option value="Female">Female</option>
                      <option value="Male">Male</option>
                    </select>
                  </td>
                </tr>
                <tr>
                  <td align="right" style="padding-right:10px;">Blood Group</td>
                  <td style="padding-right:100px;">
                    <select style="font-size:13px;" class="form-control form-control-sm" name="blood_group">
                      <option value=""></option>
                      <option value="A Negative"> A Negative&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</option>
                      <option value="A Positive"> A Positive</option>
                      <option value="B Negative"> B Negative</option>
                      <option value="B Positive"> B Positive</option>
                      <option value="AB Negative"> AB Negative</option>
                      <option value="AB Positive"> AB Positive</option>
                      <option value="O Negative"> O Negative</option>
                      <option value="O Positive"> O Positive</option>
                    </select>
                  </td>
                </tr>
                <tr>
                  <td align="right" style="padding-right:10px;"><strong>Date Of Birth</strong></td>
                  <td style="padding-right:100px;">
                    <?php include "medi_dob.php"; ?>
                    <input id="benes_age" style="margin-left:6px; font-size:13px;border:0px solid #fff;width:97px;" class="form-control form-control-sm" type="text" size="20" name="age" required />
                  </td>
                </tr>
                <tr>
                  <td align="right" style="padding-right:10px;">Patient Insured?</td>
                  <td style="padding-right:100px;">
                    <select style="font-size:13px;" class="form-control form-control-sm" name="insured" required>
                      <option value=""></option>
                      <option value="Yes">Yes</option>
                      <option value="No">No</option>
                    </select>
                  </td>
                </tr>
                <tr>
                  <td align="right" style="padding-right:10px;">Insurance Provider</td>
                  <td style="padding-right:100px;">
                    <select style="font-size:13px;" class="form-control form-control-sm" name="insurance_provider" required>
                      <option value=""></option>
                      <option value="MUSA">CBHI (Mutuelle de sante)</option>
                      <option value="MUSA100">CBHI (Mutuelle de sante) 100%</option>
                      <option value="MMI">MMI</option>
                      <option value="UR">Mutuelle UR</option>
                      <option value="Private">Private</option>
                      <option value="RSSB">Rssb (RAMA)</option>
                      <option value="test_insurance">Test Insurance</option>
                      <option value="RADIANT">Radiant</option>
                      <option value="ubuzima_bwiza">UBUZIMA BWIZA MUTUAL INSURANCE FOUNDATION</option>
                    </select>
                  </td>
                </tr>
                <tr>
                  <td align="right" style="padding-right:10px;">Insurance Number</td>
                  <td style="padding-right:100px;"><input style="font-size:13px;" class="form-control form-control-sm" type="text" size="50" placeholder="Insurance Number" name="insurance_number" required /></td>
                </tr>
                <tr>
                  <td align="right" style="padding-right:10px;">Main insured</td>
                  <td style="padding-right:100px;"><input style="font-size:13px;"  id="benes_chef" class="form-control form-control-sm" type="text" size="50" placeholder="Main insured" name="main_insured" required /></td>
                </tr>
                <tr>
                  <td align="right" style="padding-right:10px;">Primary Phone Number</td>
                  <td style="padding-right:100px;"><input style="font-size:13px;" class="form-control form-control-sm" type="text" size="50" placeholder="Primary Phone Number" name="primary_phone_number" required /></td>
                </tr>
                <tr>
                  <td align="right" style="padding-right:10px;">Secondary Phone Number</td>
                  <td style="padding-right:100px;"><input style="font-size:13px;" class="form-control form-control-sm" type="text" size="50" placeholder="Secondary Phone Number" name="secondary_phone_number" /></td>
                </tr>
                <tr>
                  <td align="right" style="padding-right:10px;">Email</td>
                  <td style="padding-right:100px;"><input style="font-size:13px;" class="form-control form-control-sm" type="text" size="50" placeholder="Email" name="email" /></td>
                </tr>
                <tr>
                  <td align="right" style="padding-right:10px;">Patient Occupation</td>
                  <td style="padding-right:100px;"><input style="font-size:13px;" class="form-control form-control-sm" type="text" size="50" placeholder="Patient Occupation" name="patient_occupation" /></td>
                </tr>
                <tr>
                  <td align="right" style="padding-right:10px;">Patient Religion</td>
                  <td style="padding-right:100px;"><input style="font-size:13px;" class="form-control form-control-sm" type="text" size="50" placeholder="Patient Religion" name="patient_religion" /></td>
                </tr>
                <?php include 'lib/address.php'; ?>
                <tr>
                  <td align="right" style="padding-right:10px;">Is patient main insurer?</td>
                  <td style="padding-right:100px;">
                    <input style="font-size:13px;" class="form-control form-control-sm" type="checkbox" size="50" placeholder="" name="is_main_insurer" /></td>
                </tr>
                <tr>
                  <td align="right" style="padding-right:10px;">Orientation</td>
                  <td style="padding-right:100px;">
                    <select style="font-size:13px;" class="form-control form-control-sm" name="orientation" required>
                      <option value=""></option>
                      <option value="Antenatal Care">Antenatal Care</option>
                      <option value="Circumcision Procedure">Circumcision Procedure</option>
                      <option value="Community Health Workers">Community Health Workers</option>
                      <option value="Dental Care">Dental Care</option>
                      <option value="IMCI OPD Consultation">IMCI OPD Consultation</option>
                      <option value="Inpatient Consultation">Inpatient Consultation</option>
                      <option value="Materninty Consultation">Materninty Consultation</option>
                      <option value="Mental Health Care">Mental Health Care</option>
                      <option value="Minor Surgery">Minor Surgery</option>
                      <option value="NCD">NCD</option>
                      <option value="Nursing Station">Nursing Station</option>
                      <option value="OPD Consultation">OPD Consultation</option>
                      <option value="PF">PF</option>
                      <option value="Primary Eye Care">Primary Eye Care</option>
                      <option value="Immunisation">Immunisation</option>
                      <option value="Reception">Reception</option>
                    </select>
                  </td>
                </tr>
                <tr>
                  <td align="right" style="padding-right:10px;">Priority</td>
                  <td style="padding-right:100px;">
                    <select style="font-size:13px;" class="form-control form-control-sm" name="priority" required>
                      <option value=""></option>
                      <option value="Low">Low</option>
                      <option value="High">High</option>
                    </select>
                  </td>
                </tr>
                <tr>
                  <td>&nbsp;</td>
                  <td></td>
                </tr>
                <tr>
                  <td></td>
                  <td style="padding-right:100px;">
                    <input type="hidden" name="categorie" value="100" />
                    <input type="hidden" name="insurance" value="PRIVE" />
                    <button class="btn btn-primary btn-block"><span>Save</span></button>                    
                  </td>
                </tr>
              </table>
            </form>
          </center>
        </div>
      </div>
    </div>
    <div class="col-lg-4">
    </div>
  </div>
</div>

<?php include('foot.php'); ?>