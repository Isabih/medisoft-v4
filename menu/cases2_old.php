<?php include(__DIR__ . '/link.php') ?>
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

$agedate = $_POST['age'];
$poids = $_POST['poids']; // Red=218, White=210, Yellow=307
$taille = $_POST['taille']; // White=211
$temperature = $_POST['temperature']; // Red=219, White=212, Yellow=308
$case = $_POST['case'];   // Red(nc=220 & ac=221), White(nc=214 & ac=213)
$plainte = $_POST['plainte']; // Red=222, White=215, Yellow=309
$service = $_POST['service'];
$code = $_POST['code'];
$date = $_POST['date'];
$today = date('Y-m-d');
$mabxa = 0;

// echo $agedate.' & '.$poids.' & '.$taille.' & '.$temperature.' & '.$case.' & '.$plainte;

$age = strtotime($agedate);
$years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
$months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
$days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);

/////////////////////////////////////OPD//////////////////////////////////
if ($years > 5) {
  if (!empty($code)) {
    if ($case == 'nc') {
      $qry = mysqli_query($link, "SELECT * FROM evaluations_old WHERE client_id=$code AND indicator_id=2 AND date='$date' AND user_id=$use_id");
      if (!$qry) {
        die('Could Not Get Data:3 ' . mysqli_error($link));
      }
      if ($qry_ret = mysqli_num_rows($qry) > 0) {
      } else {
        $qrey = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_old");
        if (!$qrey) {
          die('Could Not Get Data:1 ' . mysqli_error($link));
        }
        while ($rowf = mysqli_fetch_array($qrey, MYSQLI_ASSOC)) {
          $mabx = $rowf['maxpage'];
          if ($mabx == NULL) {
            $mabx = 1;
          }
          $qeryb = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_old WHERE page=$mabx");
          if (!$qeryb) {
            die('Could Not Get Data:1 ' . mysqli_error($link));
          }
          while ($rowq = mysqli_fetch_array($qeryb, MYSQLI_ASSOC)) {
            $pagesb = $rowq['pages'];
            if ($pagesb <= 10) {
              $query = mysqli_query($link, "INSERT INTO evaluations_old (client_id,page,indicator_id,value,comment,date,user_id)VALUES($code,$mabx,2,Null,'','$date',$use_id)");
              if (!$query) {
                die('Could Not Insert Data:A ' . mysqli_error($link));
              }
              if ($query) {
                echo 'Yeah Man !1';
              }
            } else {
              $mabxa = $mabx + 1;
              $query = mysqli_query($link, "INSERT INTO evaluations_old (client_id,page,indicator_id,value,comment,date,user_id)VALUES($code,$mabx,2,Null,'','$date',$use_id)");
              if (!$query) {
                die('Could Not Insert Data:B ' . mysqli_error($link));
              }
            }
          }
        }
      }
    } else {
      $qry = mysqli_query($link, "SELECT * FROM evaluations_old WHERE client_id=$code AND indicator_id=3 AND date='$date' AND user_id=$use_id");
      if (!$qry) {
        die('Could Not Get Data:3 ' . mysqli_error($link));
      }
      if ($qry_ret = mysqli_num_rows($qry) > 0) {
      } else {
        $qrey = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_old");
        if (!$qrey) {
          die('Could Not Get Data:1 ' . mysqli_error($link));
        }
        while ($rowf = mysqli_fetch_array($qrey, MYSQLI_ASSOC)) {
          $mabx = $rowf['maxpage'];
          if ($mabx == NULL) {
            $mabx = 1;
          }
          $qeryb = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_old WHERE page=$mabx");
          if (!$qeryb) {
            die('Could Not Get Data:1 ' . mysqli_error($link));
          }
          while ($rowq = mysqli_fetch_array($qeryb, MYSQLI_ASSOC)) {
            $pagesb = $rowq['pages'];
            if ($pagesb <= 10) {
              $query = mysqli_query($link, "INSERT INTO evaluations_old (client_id,page,indicator_id,value,comment,date,user_id)VALUES($code,$mabx,3,Null,'','$date',$use_id)");
              if (!$query) {
                die('Could Not Insert Data:C ' . mysqli_error($link));
              }
              if ($query) {
                echo 'Yeah Man !2';
              }
            } else {
              $mabxa = $mabx + 1;
              $query = mysqli_query($link, "INSERT INTO evaluations_old (client_id,page,indicator_id,value,comment,date,user_id)VALUES($code,$mabxa,3,Null,'','$date',$use_id)");
              if (!$query) {
                die('Could Not Insert Data:D ' . mysqli_error($link));
              }
            }
          }
        }
      }
    }
    //--------Fait Le------//
    // $qry=mysqli_query($link,"SELECT * FROM evaluations_old WHERE client_id=$code AND indicator_id=203 AND date='$date' AND user_id=$use_id");
    // if(!$qry){ die('Could Not Get Data:3 '.mysqli_error($link)); }
    // if($qry_ret=mysqli_num_rows($qry)>0){}
    // else{
    // $day=date('Y-m-d');
    // $qury=mysqli_query($link,"INSERT INTO evaluations_old (client_id,indicator_id,value,comment,date,user_id)VALUES($code,203,Null,'$day','$date',$use_id)");
    // if(!$qury){ die('Could Not Insert Data: '.mysqli_error($link));}
    // }
    //--------Poids------//
    $qry = mysqli_query($link, "SELECT * FROM evaluations_old WHERE client_id=$code AND indicator_id=7 AND date='$date' AND user_id=$use_id");
    if (!$qry) {
      die('Could Not Get Data:6 ' . mysqli_error($link));
    }
    if ($qry_ret = mysqli_num_rows($qry) > 0) {
    } else {
      $qrey = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_old");
      if (!$qrey) {
        die('Could Not Get Data:1 ' . mysqli_error($link));
      }
      while ($rowf = mysqli_fetch_array($qrey, MYSQLI_ASSOC)) {
        $mabx = $rowf['maxpage'];
        if ($mabx == NULL) {
          $mabx = 1;
        }
        $qeryb = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_old WHERE page=$mabx");
        if (!$qeryb) {
          die('Could Not Get Data:1 ' . mysqli_error($link));
        }
        while ($rowq = mysqli_fetch_array($qeryb, MYSQLI_ASSOC)) {
          $pagesb = $rowq['pages'];
          if ($pagesb <= 10) {
            $query = mysqli_query($link, "INSERT INTO evaluations_old (client_id,page,indicator_id,value,comment,date,user_id)VALUES($code,$mabx,7,$poids,Null,'$date',$use_id)");
            if (!$query) {
              die('Could Not Insert Data:E ' . mysqli_error($link));
            }
            if ($query) {
              echo 'Yeah Man !3';
            }
          } else {
            $mabxa = $mabx + 1;
            $qury = mysqli_query($link, "INSERT INTO evaluations_old (client_id,page,indicator_id,value,comment,date,user_id)VALUES($code,$mabxa,7,$poids,NULL,'$date',$use_id)");
            if (!$qury) {
              die('Could Not Insert Data:6 ' . mysqli_error($link));
            }
          }
        }
      }
    }
    //--------Temperature------//
    // $qry=mysqli_query($link,"SELECT * FROM evaluations_old WHERE client_id=$code AND indicator_id=212 AND date='$date' AND user_id=$use_id");
    // if(!$qry){ die('Could Not Get Data:3 '.mysqli_error($link)); }
    // if($qry_ret=mysqli_num_rows($qry)>0){}
    // else{
    // $qury=mysqli_query($link,"INSERT INTO evaluations_old (client_id,indicator_id,value,comment,date,user_id)VALUES($code,212,$temperature,NULL,'$date',$use_id)");
    // if(!$qury){ die('Could Not Insert Data: '.mysqli_error($link));}
    // }
    //--------Plainte------//
    $qry = mysqli_query($link, "SELECT * FROM evaluations_old WHERE client_id=$code AND indicator_id=9 AND date='$date' AND user_id=$use_id");
    if (!$qry) {
      die('Could Not Get Data:3 ' . mysqli_error($link));
    }
    if ($qry_ret = mysqli_num_rows($qry) > 0) {
    } else {
      $qrey = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_old");
      if (!$qrey) {
        die('Could Not Get Data:1 ' . mysqli_error($link));
      }
      while ($rowf = mysqli_fetch_array($qrey, MYSQLI_ASSOC)) {
        $mabx = $rowf['maxpage'];
        if ($mabx == NULL) {
          $mabx = 1;
        }
        $qeryb = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_old WHERE page=$mabx");
        if (!$qeryb) {
          die('Could Not Get Data:1 ' . mysqli_error($link));
        }
        while ($rowq = mysqli_fetch_array($qeryb, MYSQLI_ASSOC)) {
          $pagesb = $rowq['pages'];
          if ($pagesb <= 10) {
            $query = mysqli_query($link, "INSERT INTO evaluations_old (client_id,page,indicator_id,value,comment,date,user_id)VALUES($code,$mabx,9,Null,'$plainte','$date',$use_id)");
            if (!$query) {
              die('Could Not Insert Data:F ' . mysqli_error($link));
            }
            if ($query) {
              echo 'Yeah Man !4';
            }
          } else {
            $mabxa = $mabx + 1;
            $qury = mysqli_query($link, "INSERT INTO evaluations_old (client_id,page,indicator_id,value,comment,date,user_id)VALUES($code,$mabxa,9,Null,'$plainte','$date',$use_id)");
            if (!$qury) {
              die('Could Not Insert Data:G ' . mysqli_error($link));
            }
            if ($qury) {
              echo 'Yeah Man !5';
            }
          }
        }
      }
    }
    //--------Taille------//
    $qry = mysqli_query($link, "SELECT * FROM evaluations_old WHERE client_id=$code AND indicator_id=8 AND date='$date' AND user_id=$use_id");
    if (!$qry) {
      die('Could Not Get Data:3 ' . mysqli_error($link));
    }
    if ($qry_ret = mysqli_num_rows($qry) > 0) {
    } else {
      $qrey = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_old");
      if (!$qrey) {
        die('Could Not Get Data:1 ' . mysqli_error($link));
      }
      while ($rowf = mysqli_fetch_array($qrey, MYSQLI_ASSOC)) {
        $mabx = $rowf['maxpage'];
        if ($mabx == NULL) {
          $mabx = 1;
        }
        $qeryb = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_old WHERE page=$mabx");
        if (!$qeryb) {
          die('Could Not Get Data:1 ' . mysqli_error($link));
        }
        while ($rowq = mysqli_fetch_array($qeryb, MYSQLI_ASSOC)) {
          $pagesb = $rowq['pages'];
          if ($pagesb <= 10) {
            $query = mysqli_query($link, "INSERT INTO evaluations_old (client_id,page,indicator_id,value,comment,date,user_id)VALUES($code,$mabx,8,$taille,Null,'$date',$use_id)");
            if (!$query) {
              die('Could Not Insert Data:H ' . mysqli_error($link));
            }
            if ($query) {
              echo 'Yeah Man !6';
            }
          } else {
            $mabxa = $mabx + 1;
            $qury = mysqli_query($link, "INSERT INTO evaluations_old (client_id,page,indicator_id,value,comment,date,user_id)VALUES($code,$mabxa,8,$taille,NULL,'$date',$use_id)");
            if (!$qury) {
              die('Could Not Insert Data:I ' . mysqli_error($link));
            }
            if ($qury) {
              echo 'Yeah Man !7';
            }
          }
        }
      }
    }
  }
  $que = mysqli_query($link, "UPDATE patients SET age='$agedate' WHERE patient_id=$code");
  if (!$que) {
    die('Could Not UPDATE Data: ' . mysqli_error($link));
  }

  if ($mabxa == 0) {
    $que = mysqli_query($link, "UPDATE evaluations_old SET page=$mabx  WHERE client_id=$code AND page!=$mabx AND (indicator_id=3 OR indicator_id=2) AND date='$date' AND user_id=$use_id");
    if (!$que) {
      die('Could Not UPDATE Data: 3' . $mabxa . mysqli_error($link));
    }
  } else {
    $que = mysqli_query($link, "UPDATE evaluations_old SET page=$mabxa  WHERE client_id=$code AND page!=$mabxa AND (indicator_id=3 OR indicator_id=2) AND date='$date' AND user_id=$use_id");
    if (!$que) {
      die('Could Not UPDATE Data: 3' . $mabxa . mysqli_error($link));
    }
  }

  header("Location: opd-adult.php?service=" . $service . "&code=" . $code . "&date=" . $date . "");
} else {
  echo '<center><font size="+5" color="red"><br><br><br><br><br><br>Please, Enter the correct date of birth!</font></center>';
  echo '<center><br><br><br><form action="opd-adult.php?service=1" method="POST"><input style="border:hidden;border-radius: 4px;background-color:#069;color: #FFFFFF;font-size: 26px;padding: 7px;width: 400px;" type="Submit" value="Go Back" /></form></center>';
}
/////////////////////////////////////END-OPD//////////////////////////////////
?>
