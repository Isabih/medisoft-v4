<?php include('../link.php') ?>
<?php
//  error_reporting(E_ERROR | E_PARSE);
session_start();
if (!$_SESSION['valid_user']) {
   header("Location: ../login.php");
   exit;
}

$usr = $_SESSION['name'];
$select_query = "SELECT * FROM users WHERE fullname='$usr'";
$select_query_run = mysqli_query($link, $select_query);
if (!$select_query_run) {
   die('Could Not Select Data: ' . mysqli_error($link));
}
while ($row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC)) {
   $use_id = $row['id'];
}

$service = $_POST['service'];
$code = $_POST['code'];
$date = $_POST['date'];
?>
<!DOCTYPE html
   PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
   <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
   <link href="dist/css/style.min.css" rel="stylesheet">
   <title>Untitled Document</title>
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
   </style>
</head>

<body style="background-color:#999;">
   <center>
      <br /><br /><br />
      <!-- <button class="btn btn-lg btn-primary"><a href="pcmi.php?service=<?php echo $service; ?>&case=0&code=<?php echo $code; ?>&date=<?php echo $date; ?>" style="text-decolation:none;color:#fff;">NEW CASE</a></button>
    <button class="btn btn-lg btn-primary"><a href="pcmi.php?service=<?php echo $service; ?>&case=1&code=<?php echo $code; ?>&date=<?php echo $date; ?>" style="text-decolation:none;color:#fff;">OLD CASE</a></button> -->
      <br /><br />
      <?php
      // $qry=mysqli_query($link,"SELECT * FROM evaluations WHERE client_id=$code AND pcmid IN (220,221,214,213,389) AND date='$date' AND user_id=$use_id");
      // if(!$qry){ die('Could Not Get Data:3 '.mysqli_error($link)); }
      // if($qry_ret=mysqli_num_rows($qry)>0){
      $last = "SELECT * FROM clients WHERE client_id=$code";
      $retval_last = mysqli_query($link, $last);
      if (!$retval_last) {
         die('Could not get data: 2' . mysqli_error($link));
      }
      while ($res = mysqli_fetch_assoc($retval_last)) {
         $agedate = $res['age'];
         if ($agedate != '') {
            $age = strtotime($agedate);
            $today = date('Y-m-d');
            $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
            $months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
            $days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);
            $birthDate = new DateTime($agedate);
            $currentDate = new DateTime();
            $ageDifference = $currentDate->diff($birthDate);
            $years = $ageDifference->y;
            $months = $ageDifference->m;
            $ageInYears = $years + ($months / 12);
            $imyaka = number_format($ageInYears, 1);
            if ($days <= 7) {
               header("Location: ../pcmi/pcmi-yellow.php?service=7&code=" . $code . "&date=" . $date . "");
            }

            if ($days >= 7 && $months < 2) {
               header("Location: ../pcmi/pcmi-red.php?service=7&code=" . $code . "&date=" . $date . "");
            }

            if ($months >= 2 && $imyaka <= 5) {
               header("Location: ../pcmi/pcmi.php?service=7&code=" . $code . "&date=" . $date . "");
            }
            // opd 
            if ($imyaka > 5 && $service == 1) {
               header("Location: ../opd/opd-adult.php?service=1&code=" . $code . "&date=" . $date . "");
            }
            // OPHTHALMOLOGY
            if ($service == 3) {
               header("Location: ../opd/opd-adult.php?service=3&code=" . $code . "&date=" . $date . "");
            }
            // DENTISTRY
            if ($service == 9) {
               header("Location: ../opd/opd-adult.php?service=9&code=" . $code . "&date=" . $date . "");
            }
            // NCDs
            if ($imyaka > 5 && $service == 10) {
               header("Location: ../opd/opd-adult.php?service=10&code=" . $code . "&date=" . $date . "");
            }
            // MENTAL HEALTH
            if ($imyaka > 5 && $service == 11) {
               header("Location: ../opd/opd-adult.php?service=11&code=" . $code . "&date=" . $date . "");
            }
            // BABYL
            if ($imyaka >= 5 && $service == 12) {
               header("Location: ../opd/opd-adult.php?service=12&code=" . $code . "&date=" . $date . "");
            }
            if ($imyaka >= 5 && $service == 13) {
               header("Location: ../opd/opd-adult.php?service=13&code=" . $code . "&date=" . $date . "");
            }
            if ($service == 15) {
               header("Location: ../opd/opd-adult.php?service=15&code=" . $code . "&date=" . $date . "");
            }
            // }
         } else { ?>
            <div class="card-body" style="background-color:#999;">
               <div class="form-group row">
                  <div class="col-md-4"
                     style="top:33px;background-color:#EFEFEF;border:1px solid #ccc;left:34%; box-shadow: 0px 2px 2px 2px #333;">
                     <!-- <div class="card" style="box-shadow:#999 0px 2px 2px 0px; width:45%;left:54%"> -->
                     <form action="cases2.php" Method="Post">
                        <table style="font-size:13px; margin:5px;" width="94%" border="0" cellspacing="0" cellpadding="0">
                           <tr bgcolor="#EFEFEF">
                              <td scope="col" colspan="2">
                                 <!-- <label>Date of birth: </td><td  scope="col" colspan="2" ><input type="date" size="6" name="age" /><br><br> -->
                                 <?php
                                 $last = "SELECT * FROM clients WHERE client_id=$code";
                                 $retval_last = mysqli_query($link, $last);
                                 if (!$retval_last) {
                                    die('Could not get data: 2' . mysqli_error($link));
                                 }
                                 while ($res = mysqli_fetch_assoc($retval_last)) {
                                    $age = $res['age'];
                                    if ($age != NULL) {
                                       echo '<label>Date of birth: </td><td  scope="col" colspan="2" ><input type="text" size="6" name="age" value=' . $age . ' /><br><br>';
                                    } else {
                                       echo '<label>Date of birth: </td><td  scope="col" colspan="2" ><input type="date" size="6" name="age" required/><br><br>';
                                    }
                                 }
                                 ?>
                              </td>
                           </tr>
                           <tr bgcolor="#EFEFEF">
                              </td>
                              <td scope="col" colspan="2">

                                 Poids:</td>
                              <td scope="col" colspan="2"> <input type="text" size="1" id="pcm210" name="poids"
                                    required /><br><br></td>
                           </tr>
                           <tr bgcolor="#EFEFEF">
                              <td scope="col" colspan="2">

                                 Cases:</td>
                              <td scope="col" colspan="2">NC: <input type="radio" id="pcm214" name="case" value="nc"
                                    required />&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;AC:
                                 <input type="radio" id="pcm213" name="case" value="ac" required /><br><br>
                              </td>
                           </tr>
                           <tr bgcolor="#EFEFEF">
                              <td scope="col" colspan="2">

                                 Taille:</td>
                              <td scope="col" colspan="2"> <input type="text" size="1" id="pcm211" name="taille"
                                    required /><br><br></td>
                           </tr>
                           <tr bgcolor="#EFEFEF">
                              <td scope="col" colspan="2">

                                 Temperature: </td>
                              <td scope="col" colspan="2"><input type="text" size="1" id="pcm212" name="temperature"
                                    required /> &deg;C </label>&nbsp;<br><br></td>
                           </tr>
                           <tr bgcolor="#EFEFEF">
                              <td scope="col" colspan="2">

                                 Plaintes:
                              </td>
                              <td scope="col" colspan="2">
                                 <textarea style="position:relative;top:10px;" col="20" rows="1" id="pcm215" name="plainte"
                                    placeholder="Plainte" required></textarea><br><br>
                              </td>
                           </tr>
                           <tr bgcolor="#EFEFEF">
                              </td>
                              <td scope="col" colspan="2">
                              <td scope="col" colspan="2">

                                 <input type="hidden" name="service" value="<?php echo $service; ?>">
                                 <input type="hidden" name="code" value="<?php echo $code; ?>">
                                 <input type="hidden" name="date" value="<?php echo $date; ?>">
                                 <button class="button">Submit</button>
                              </td>
                           </tr>
                           <!-- <input type="submit" value="Submit"> -->
                     </form>
                  </div>
               </div>
            </div>
         <?php }
      } ?>
   </center>
</body>

</html>