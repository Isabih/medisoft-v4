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

// echo $agedate.' & '.$poids.' & '.$taille.' & '.$temperature.' & '.$case.' & '.$plainte;

$age = strtotime($agedate);
$years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
$months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
$days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);

//////////////////////////////////////YELLOW//////////////////////////////
if ($days <= 7) {
  //--------Fait Le------//
  $qry = mysqli_query($link, "SELECT * FROM evaluations_yellow WHERE client_id=$code AND pcmid=389 AND date='$date' AND user_id=$use_id");
  if (!$qry) {
    die('Could Not Get Data:3 ' . mysqli_error($link));
  }
  if ($qry_ret = mysqli_num_rows($qry) > 0) {
  } else {
    $day = date('Y-m-d');
    $qrey = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_yellow");
    if (!$qrey) {
      die('Could Not Get Data:1 ' . mysqli_error($link));
    }
    while ($rowf = mysqli_fetch_array($qrey, MYSQLI_ASSOC)) {
      $mabx = $rowf['maxpage'];
      if ($mabx == NULL) {
        $mabx = 1;
      }
      $qeryb = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_yellow WHERE page=$mabx");
      if (!$qeryb) {
        die('Could Not Get Data:2 ' . mysqli_error($link));
      }
      while ($rowq = mysqli_fetch_array($qeryb, MYSQLI_ASSOC)) {
        $pagesb = $rowq['pages'];
        if ($pagesb <= 4) {
          $query = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabx,389,Null,'$day','$date',$use_id)");
          if (!$query) {
            die('Could Not Insert Data:A ' . mysqli_error($link));
          }
          if ($query) {
            echo 'Yeah Man !';
          }
        } else {
          $mabxa = $mabx + 1;
          $qury = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabxa,389,Null,'$day','$date',$use_id)");
          if (!$qury) {
            die('Could Not Insert Data:B ' . mysqli_error($link));
          }
          if ($qury) {
            echo 'Yeah Man !';
          }
        }
      }
    }
  }
  //--------Poids------//
  $qry = mysqli_query($link, "SELECT * FROM evaluations_yellow WHERE client_id=$code AND pcmid=307 AND date='$date' AND user_id=$use_id");
  if (!$qry) {
    die('Could Not Get Data:6 ' . mysqli_error($link));
  }
  if ($qry_ret = mysqli_num_rows($qry) > 0) {
  } else {
    $qrey = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_yellow");
    if (!$qrey) {
      die('Could Not Get Data:3 ' . mysqli_error($link));
    }
    while ($rowf = mysqli_fetch_array($qrey, MYSQLI_ASSOC)) {
      $mabx = $rowf['maxpage'];
      if ($mabx == NULL) {
        $mabx = 1;
      }
      $qeryb = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_yellow WHERE page=$mabx");
      if (!$qeryb) {
        die('Could Not Get Data:4 ' . mysqli_error($link));
      }
      while ($rowq = mysqli_fetch_array($qeryb, MYSQLI_ASSOC)) {
        $pagesb = $rowq['pages'];
        if ($pagesb <= 4) {
          $query = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabx,307,$poids,Null,'$date',$use_id)");
          if (!$query) {
            die('Could Not Insert Data:C ' . mysqli_error($link));
          }
          if ($query) {
            echo 'Yeah Man !';
          }
        } else {
          $mabxa = $mabx + 1;
          $qury = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabxa,307,$poids,NULL,'$date',$use_id)");
          if (!$qury) {
            die('Could Not Insert Data:6 ' . mysqli_error($link));
          }
          if ($qury) {
            echo 'Yeah Man !';
          }
        }
      }
    }
  }
  //--------Temperature------//
  $qry = mysqli_query($link, "SELECT * FROM evaluations_yellow WHERE client_id=$code AND pcmid=308 AND date='$date' AND user_id=$use_id");
  if (!$qry) {
    die('Could Not Get Data:3 ' . mysqli_error($link));
  }
  if ($qry_ret = mysqli_num_rows($qry) > 0) {
  } else {
    $qrey = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_yellow");
    if (!$qrey) {
      die('Could Not Get Data:5 ' . mysqli_error($link));
    }
    while ($rowf = mysqli_fetch_array($qrey, MYSQLI_ASSOC)) {
      $mabx = $rowf['maxpage'];
      if ($mabx == NULL) {
        $mabx = 1;
      }
      $qeryb = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_yellow WHERE page=$mabx");
      if (!$qeryb) {
        die('Could Not Get Data:6 ' . mysqli_error($link));
      }
      while ($rowq = mysqli_fetch_array($qeryb, MYSQLI_ASSOC)) {
        $pagesb = $rowq['pages'];
        if ($pagesb <= 4) {
          $query = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabx,308,$temperature,Null,'$date',$use_id)");
          if (!$query) {
            die('Could Not Insert Data:D ' . mysqli_error($link));
          }
          if ($query) {
            echo 'Yeah Man !';
          }
        } else {
          $mabxa = $mabx + 1;
          $qury = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabxa,308,$temperature,NULL,'$date',$use_id)");
          if (!$qury) {
            die('Could Not Insert Data:E ' . mysqli_error($link));
          }
          if ($qury) {
            echo 'Yeah Man !';
          }
        }
      }
    }
  }
  //--------Plainte------//
  $qry = mysqli_query($link, "SELECT * FROM evaluations_yellow WHERE client_id=$code AND pcmid=309 AND date='$date' AND user_id=$use_id");
  if (!$qry) {
    die('Could Not Get Data:3 ' . mysqli_error($link));
  }
  if ($qry_ret = mysqli_num_rows($qry) > 0) {
  } else {
    $qrey = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_yellow");
    if (!$qrey) {
      die('Could Not Get Data:7 ' . mysqli_error($link));
    }
    while ($rowf = mysqli_fetch_array($qrey, MYSQLI_ASSOC)) {
      $mabx = $rowf['maxpage'];
      if ($mabx == NULL) {
        $mabx = 1;
      }
      $qeryb = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_yellow WHERE page=$mabx");
      if (!$qeryb) {
        die('Could Not Get Data:8 ' . mysqli_error($link));
      }
      while ($rowq = mysqli_fetch_array($qeryb, MYSQLI_ASSOC)) {
        $pagesb = $rowq['pages'];
        if ($pagesb <= 4) {
          $query = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabx,309,Null,'$plainte','$date',$use_id)");
          if (!$query) {
            die('Could Not Insert Data:F ' . mysqli_error($link));
          }
          if ($query) {
            echo 'Yeah Man !';
          }
        } else {
          $mabxa = $mabx + 1;
          $qury = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabxa,309,Null,'$plainte','$date',$use_id)");
          if (!$qury) {
            die('Could Not Insert Data:G ' . mysqli_error($link));
          }
          if ($qury) {
            echo 'Yeah Man !';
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
    $queu = mysqli_query($link, "UPDATE evaluations_yellow SET page=$mabx  WHERE client_id=$code AND page!=$mabx AND pcmid=389 AND date='$date' AND user_id=$use_id");
    if (!$queu) {
      die('Could Not UPDATE Data: 3' . mysqli_error($link));
    }
  } else {
    $queu = mysqli_query($link, "UPDATE evaluations_yellow SET page=$mabxa  WHERE client_id=$code AND page!=$mabxa AND pcmid=389 AND date='$date' AND user_id=$use_id");
    if (!$queu) {
      die('Could Not UPDATE Data: 3' . mysqli_error($link));
    }
  }

  header("Location: pcmi-yellow.php?service=" . $service . "&code=" . $code . "&date=" . $date . "");
}
/////////////////////////////////////END-YELLOW///////////////////////////

/////////////////////////////////////RED//////////////////////////////////
if ($days >= 7 && $months <= 2) {
  if (!empty($code)) {
    if ($case == 'nc') {
      $qry = mysqli_query($link, "SELECT * FROM evaluations_yellow WHERE client_id=$code AND pcmid=220 AND date='$date' AND user_id=$use_id");
      if (!$qry) {
        die('Could Not Get Data:3 ' . mysqli_error($link));
      }
      if ($qry_ret = mysqli_num_rows($qry) > 0) {
      } else {
        $qrey = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_yellow");
        if (!$qrey) {
          die('Could Not Get Data:9 ' . mysqli_error($link));
        }
        while ($rowf = mysqli_fetch_array($qrey, MYSQLI_ASSOC)) {
          $mabx = $rowf['maxpage'];
          if ($mabx == NULL) {
            $mabx = 1;
          }
          $qeryb = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_yellow WHERE page=$mabx");
          if (!$qeryb) {
            die('Could Not Get Data:10 ' . mysqli_error($link));
          }
          while ($rowq = mysqli_fetch_array($qeryb, MYSQLI_ASSOC)) {
            $pagesb = $rowq['pages'];
            if ($pagesb <= 4) {
              $query = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabx,220,Null,'','$date',$use_id)");
              if (!$query) {
                die('Could Not Insert Data:H ' . mysqli_error($link));
              }
              if ($query) {
                echo 'Yeah Man !';
              }
            } else {
              $mabxa = $mabx + 1;
              $query = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabxa,220,Null,'','$date',$use_id)");
              if (!$query) {
                die('Could Not Insert Data:I ' . mysqli_error($link));
              }
              if ($qury) {
                echo 'Yeah Man !';
              }
            }
          }
        }
      }
    } else {
      $qry = mysqli_query($link, "SELECT * FROM evaluations_yellow WHERE client_id=$code AND pcmid=221 AND date='$date' AND user_id=$use_id");
      if (!$qry) {
        die('Could Not Get Data:3 ' . mysqli_error($link));
      }
      if ($qry_ret = mysqli_num_rows($qry) > 0) {
      } else {
        $qrey = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_yellow");
        if (!$qrey) {
          die('Could Not Get Data:11 ' . mysqli_error($link));
        }
        while ($rowf = mysqli_fetch_array($qrey, MYSQLI_ASSOC)) {
          $mabx = $rowf['maxpage'];
          if ($mabx == NULL) {
            $mabx = 1;
          }
          $qeryb = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_yellow WHERE page=$mabx");
          if (!$qeryb) {
            die('Could Not Get Data:12 ' . mysqli_error($link));
          }
          while ($rowq = mysqli_fetch_array($qeryb, MYSQLI_ASSOC)) {
            $pagesb = $rowq['pages'];
            if ($pagesb <= 4) {
              $query = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabx,221,Null,'','$date',$use_id)");
              if (!$query) {
                die('Could Not Insert Data:J ' . mysqli_error($link));
              }
              if ($query) {
                echo 'Yeah Man !';
              }
            } else {
              $mabxa = $mabx + 1;
              $query = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabxa,221,Null,'','$date',$use_id)");
              if (!$query) {
                die('Could Not Insert Data:K ' . mysqli_error($link));
              }
              if ($qury) {
                echo 'Yeah Man !';
              }
            }
          }
        }
      }
    }
    //--------Fait Le------//
    $qry = mysqli_query($link, "SELECT * FROM evaluations_yellow WHERE client_id=$code AND pcmid=301 AND date='$date' AND user_id=$use_id");
    if (!$qry) {
      die('Could Not Get Data:3 ' . mysqli_error($link));
    }
    if ($qry_ret = mysqli_num_rows($qry) > 0) {
    } else {
      $day = date('Y-m-d');
      $qrey = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_yellow");
      if (!$qrey) {
        die('Could Not Get Data:13 ' . mysqli_error($link));
      }
      while ($rowf = mysqli_fetch_array($qrey, MYSQLI_ASSOC)) {
        $mabx = $rowf['maxpage'];
        if ($mabx == NULL) {
          $mabx = 1;
        }
        $qeryb = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_yellow WHERE page=$mabx");
        if (!$qeryb) {
          die('Could Not Get Data:14 ' . mysqli_error($link));
        }
        while ($rowq = mysqli_fetch_array($qeryb, MYSQLI_ASSOC)) {
          $pagesb = $rowq['pages'];
          if ($pagesb <= 4) {
            $query = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabx,301,Null,$day,'$date',$use_id)");
            if (!$query) {
              die('Could Not Insert Data:L ' . mysqli_error($link));
            }
            if ($query) {
              echo 'Yeah Man !';
            }
          } else {
            $mabxa = $mabx + 1;
            $qury = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabxa,301,Null,'$day','$date',$use_id)");
            if (!$qury) {
              die('Could Not Insert Data:M ' . mysqli_error($link));
            }
            if ($qury) {
              echo 'Yeah Man !';
            }
          }
        }
      }
    }
    //--------Poids------//
    $qry = mysqli_query($link, "SELECT * FROM evaluations_yellow WHERE client_id=$code AND pcmid=218 AND date='$date' AND user_id=$use_id");
    if (!$qry) {
      die('Could Not Get Data:6 ' . mysqli_error($link));
    }
    if ($qry_ret = mysqli_num_rows($qry) > 0) {
    } else {
      $day = date('Y-m-d');
      $qrey = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_yellow");
      if (!$qrey) {
        die('Could Not Get Data:15 ' . mysqli_error($link));
      }
      while ($rowf = mysqli_fetch_array($qrey, MYSQLI_ASSOC)) {
        $mabx = $rowf['maxpage'];
        if ($mabx == NULL) {
          $mabx = 1;
        }
        $qeryb = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_yellow WHERE page=$mabx");
        if (!$qeryb) {
          die('Could Not Get Data:16 ' . mysqli_error($link));
        }
        while ($rowq = mysqli_fetch_array($qeryb, MYSQLI_ASSOC)) {
          $pagesb = $rowq['pages'];
          if ($pagesb <= 4) {
            $query = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabx,218,$poids,Null,'$date',$use_id)");
            if (!$query) {
              die('Could Not Insert Data:N ' . mysqli_error($link));
            }
            if ($query) {
              echo 'Yeah Man !';
            }
          } else {
            $mabxa = $mabx + 1;
            $qury = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabxa,218,$poids,NULL,'$date',$use_id)");
            if (!$qury) {
              die('Could Not Insert Data:6 ' . mysqli_error($link));
            }
            if ($qury) {
              echo 'Yeah Man !';
            }
          }
        }
      }
    }
    //--------Temperature------//
    $qry = mysqli_query($link, "SELECT * FROM evaluations_yellow WHERE client_id=$code AND pcmid=219 AND date='$date' AND user_id=$use_id");
    if (!$qry) {
      die('Could Not Get Data:3 ' . mysqli_error($link));
    }
    if ($qry_ret = mysqli_num_rows($qry) > 0) {
    } else {
      $day = date('Y-m-d');
      $qrey = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_yellow");
      if (!$qrey) {
        die('Could Not Get Data:17 ' . mysqli_error($link));
      }
      while ($rowf = mysqli_fetch_array($qrey, MYSQLI_ASSOC)) {
        $mabx = $rowf['maxpage'];
        if ($mabx == NULL) {
          $mabx = 1;
        }
        $qeryb = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_yellow WHERE page=$mabx");
        if (!$qeryb) {
          die('Could Not Get Data:18 ' . mysqli_error($link));
        }
        while ($rowq = mysqli_fetch_array($qeryb, MYSQLI_ASSOC)) {
          $pagesb = $rowq['pages'];
          if ($pagesb <= 4) {
            $query = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabx,219,$temperature,Null,'$date',$use_id)");
            if (!$query) {
              die('Could Not Insert Data:O ' . mysqli_error($link));
            }
            if ($query) {
              echo 'Yeah Man !';
            }
          } else {
            $mabxa = $mabx + 1;
            $qury = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabxa,219,$temperature,NULL,'$date',$use_id)");
            if (!$qury) {
              die('Could Not Insert Data:P ' . mysqli_error($link));
            }
            if ($qury) {
              echo 'Yeah Man !';
            }
          }
        }
      }
    }
    //--------Plainte------//
    $qry = mysqli_query($link, "SELECT * FROM evaluations_yellow WHERE client_id=$code AND pcmid=222 AND date='$date' AND user_id=$use_id");
    if (!$qry) {
      die('Could Not Get Data:3 ' . mysqli_error($link));
    }
    if ($qry_ret = mysqli_num_rows($qry) > 0) {
    } else {
      $day = date('Y-m-d');
      $qrey = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_yellow");
      if (!$qrey) {
        die('Could Not Get Data:19 ' . mysqli_error($link));
      }
      while ($rowf = mysqli_fetch_array($qrey, MYSQLI_ASSOC)) {
        $mabx = $rowf['maxpage'];
        if ($mabx == NULL) {
          $mabx = 1;
        }
        $qeryb = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_yellow WHERE page=$mabx");
        if (!$qeryb) {
          die('Could Not Get Data:20 ' . mysqli_error($link));
        }
        while ($rowq = mysqli_fetch_array($qeryb, MYSQLI_ASSOC)) {
          $pagesb = $rowq['pages'];
          if ($pagesb <= 4) {
            $query = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabx,222,Null,'$plainte','$date',$use_id)");
            if (!$query) {
              die('Could Not Insert Data:Q ' . mysqli_error($link));
            }
            if ($query) {
              echo 'Yeah Man !';
            }
          } else {
            $mabxa = $mabx + 1;
            $qury = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabxa,222,Null,'$plainte','$date',$use_id)");
            if (!$qury) {
              die('Could Not Insert Data:R ' . mysqli_error($link));
            }
            if ($qury) {
              echo 'Yeah Man !';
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
    $queu = mysqli_query($link, "UPDATE evaluations_yellow SET page=$mabx  WHERE client_id=$code AND page!=$mabx AND (pcmid=220 OR pcmid=221) AND date='$date' AND user_id=$use_id");
    if (!$queu) {
      die('Could Not UPDATE Data: 3' . mysqli_error($link));
    }
  } else {
    $queu = mysqli_query($link, "UPDATE evaluations_yellow SET page=$mabxa  WHERE client_id=$code AND page!=$mabxa AND (pcmid=220 OR pcmid=221) AND date='$date' AND user_id=$use_id");
    if (!$queu) {
      die('Could Not UPDATE Data: 3' . mysqli_error($link));
    }
  }

  header("Location: pcmi-red.php?service=" . $service . "&code=" . $code . "&date=" . $date . "");
}
/////////////////////////////////////END-RED//////////////////////////////////

/////////////////////////////////////WHITE//////////////////////////////////
if ($months >= 2 && $years <= 5) {
  if (!empty($code)) {
    if ($case == 'nc') {
      $qry = mysqli_query($link, "SELECT * FROM evaluations_yellow WHERE client_id=$code AND pcmid=214 AND date='$date' AND user_id=$use_id");
      if (!$qry) {
        die('Could Not Get Data:3 ' . mysqli_error($link));
      }
      if ($qry_ret = mysqli_num_rows($qry) > 0) {
      } else {
        $qrey = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_yellow");
        if (!$qrey) {
          die('Could Not Get Data:21 ' . mysqli_error($link));
        }
        while ($rowf = mysqli_fetch_array($qrey, MYSQLI_ASSOC)) {
          $mabx = $rowf['maxpage'];
          if ($mabx == NULL) {
            $mabx = 1;
          }
          $qeryb = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_yellow WHERE page=$mabx");
          if (!$qeryb) {
            die('Could Not Get Data:22 ' . mysqli_error($link));
          }
          while ($rowq = mysqli_fetch_array($qeryb, MYSQLI_ASSOC)) {
            $pagesb = $rowq['pages'];
            if ($pagesb <= 4) {
              $query = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabx,214,Null,'','$date',$use_id)");
              if (!$query) {
                die('Could Not Insert Data:S ' . mysqli_error($link));
              }
              if ($query) {
                echo 'Yeah Man !';
              }
            } else {
              $mabxa = $mabx + 1;
              $query = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabxa,214,Null,'','$date',$use_id)");
              if (!$query) {
                die('Could Not Insert Data:T ' . mysqli_error($link));
              }
              if ($qury) {
                echo 'Yeah Man !';
              }
            }
          }
        }
      }
    } else {
      $qry = mysqli_query($link, "SELECT * FROM evaluations_yellow WHERE client_id=$code AND pcmid=213 AND date='$date' AND user_id=$use_id");
      if (!$qry) {
        die('Could Not Get Data:3 ' . mysqli_error($link));
      }
      if ($qry_ret = mysqli_num_rows($qry) > 0) {
      } else {
        $qrey = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_yellow");
        if (!$qrey) {
          die('Could Not Get Data:23 ' . mysqli_error($link));
        }
        while ($rowf = mysqli_fetch_array($qrey, MYSQLI_ASSOC)) {
          $mabx = $rowf['maxpage'];
          if ($mabx == NULL) {
            $mabx = 1;
          }
          $qeryb = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_yellow WHERE page=$mabx");
          if (!$qeryb) {
            die('Could Not Get Data:24 ' . mysqli_error($link));
          }
          while ($rowq = mysqli_fetch_array($qeryb, MYSQLI_ASSOC)) {
            $pagesb = $rowq['pages'];
            if ($pagesb <= 4) {
              $query = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabx,213,Null,'','$date',$use_id)");
              if (!$query) {
                die('Could Not Insert Data:U ' . mysqli_error($link));
              }
              if ($query) {
                echo 'Yeah Man !';
              }
            } else {
              $mabxa = $mabx + 1;
              $query = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabxa,213,Null,'','$date',$use_id)");
              if (!$query) {
                die('Could Not Insert Data:V ' . mysqli_error($link));
              }
              if ($qury) {
                echo 'Yeah Man !';
              }
            }
          }
        }
      }
    }
    //--------Fait Le------//
    $qry = mysqli_query($link, "SELECT * FROM evaluations_yellow WHERE client_id=$code AND pcmid=203 AND date='$date' AND user_id=$use_id");
    if (!$qry) {
      die('Could Not Get Data:3 ' . mysqli_error($link));
    }
    if ($qry_ret = mysqli_num_rows($qry) > 0) {
    } else {
      $day = date('Y-m-d');
      $qrey = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_yellow");
      if (!$qrey) {
        die('Could Not Get Data:25 ' . mysqli_error($link));
      }
      while ($rowf = mysqli_fetch_array($qrey, MYSQLI_ASSOC)) {
        $mabx = $rowf['maxpage'];
        if ($mabx == NULL) {
          $mabx = 1;
        }
        $qeryb = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_yellow WHERE page=$mabx");
        if (!$qeryb) {
          die('Could Not Get Data:26 ' . mysqli_error($link));
        }
        while ($rowq = mysqli_fetch_array($qeryb, MYSQLI_ASSOC)) {
          $pagesb = $rowq['pages'];
          if ($pagesb <= 4) {
            $query = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabx,203,Null,'$day','$date',$use_id)");
            if (!$query) {
              die('Could Not Insert Data:W ' . mysqli_error($link));
            }
            if ($query) {
              echo 'Yeah Man !';
            }
          } else {
            $mabxa = $mabx + 1;
            $qury = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabxa,203,Null,'$day','$date',$use_id)");
            if (!$qury) {
              die('Could Not Insert Data:X ' . mysqli_error($link));
            }
            if ($qury) {
              echo 'Yeah Man !';
            }
          }
        }
      }
    }
    //--------Poids------//
    $qry = mysqli_query($link, "SELECT * FROM evaluations_yellow WHERE client_id=$code AND pcmid=210 AND date='$date' AND user_id=$use_id");
    if (!$qry) {
      die('Could Not Get Data:6 ' . mysqli_error($link));
    }
    if ($qry_ret = mysqli_num_rows($qry) > 0) {
    } else {
      $qrey = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_yellow");
      if (!$qrey) {
        die('Could Not Get Data:27 ' . mysqli_error($link));
      }
      while ($rowf = mysqli_fetch_array($qrey, MYSQLI_ASSOC)) {
        $mabx = $rowf['maxpage'];
        if ($mabx == NULL) {
          $mabx = 1;
        }
        $qeryb = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_yellow WHERE page=$mabx");
        if (!$qeryb) {
          die('Could Not Get Data:28 ' . mysqli_error($link));
        }
        while ($rowq = mysqli_fetch_array($qeryb, MYSQLI_ASSOC)) {
          $pagesb = $rowq['pages'];
          if ($pagesb <= 4) {
            $query = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabx,210,$poids,Null,'$date',$use_id)");
            if (!$query) {
              die('Could Not Insert Data:Y ' . mysqli_error($link));
            }
            if ($query) {
              echo 'Yeah Man !';
            }
          } else {
            $mabxa = $mabx + 1;
            $qury = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabxa,210,$poids,NULL,'$date',$use_id)");
            if (!$qury) {
              die('Could Not Insert Data:6 ' . mysqli_error($link));
            }
            if ($qury) {
              echo 'Yeah Man !';
            }
          }
        }
      }
    }
    //--------Temperature------//
    $qry = mysqli_query($link, "SELECT * FROM evaluations_yellow WHERE client_id=$code AND pcmid=212 AND date='$date' AND user_id=$use_id");
    if (!$qry) {
      die('Could Not Get Data:3 ' . mysqli_error($link));
    }
    if ($qry_ret = mysqli_num_rows($qry) > 0) {
    } else {
      $qrey = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_yellow");
      if (!$qrey) {
        die('Could Not Get Data:29 ' . mysqli_error($link));
      }
      while ($rowf = mysqli_fetch_array($qrey, MYSQLI_ASSOC)) {
        $mabx = $rowf['maxpage'];
        if ($mabx == NULL) {
          $mabx = 1;
        }
        $qeryb = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_yellow WHERE page=$mabx");
        if (!$qeryb) {
          die('Could Not Get Data:30 ' . mysqli_error($link));
        }
        while ($rowq = mysqli_fetch_array($qeryb, MYSQLI_ASSOC)) {
          $pagesb = $rowq['pages'];
          if ($pagesb <= 4) {
            $query = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabx,212,$temperature,Null,'$date',$use_id)");
            if (!$query) {
              die('Could Not Insert Data:Z ' . mysqli_error($link));
            }
            if ($query) {
              echo 'Yeah Man !';
            }
          } else {
            $mabxa = $mabx + 1;
            $qury = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabxa,212,$temperature,NULL,'$date',$use_id)");
            if (!$qury) {
              die('Could Not Insert Data:AA ' . mysqli_error($link));
            }
            if ($qury) {
              echo 'Yeah Man !';
            }
          }
        }
      }
    }
    //--------Plainte------//
    $qry = mysqli_query($link, "SELECT * FROM evaluations_yellow WHERE client_id=$code AND pcmid=215 AND date='$date' AND user_id=$use_id");
    if (!$qry) {
      die('Could Not Get Data:3 ' . mysqli_error($link));
    }
    if ($qry_ret = mysqli_num_rows($qry) > 0) {
    } else {
      $qrey = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_yellow");
      if (!$qrey) {
        die('Could Not Get Data:31 ' . mysqli_error($link));
      }
      while ($rowf = mysqli_fetch_array($qrey, MYSQLI_ASSOC)) {
        $mabx = $rowf['maxpage'];
        if ($mabx == NULL) {
          $mabx = 1;
        }
        $qeryb = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_yellow WHERE page=$mabx");
        if (!$qeryb) {
          die('Could Not Get Data:32 ' . mysqli_error($link));
        }
        while ($rowq = mysqli_fetch_array($qeryb, MYSQLI_ASSOC)) {
          $pagesb = $rowq['pages'];
          if ($pagesb <= 4) {
            $query = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabx,215,Null,'$plainte','$date',$use_id)");
            if (!$query) {
              die('Could Not Insert Data:BB ' . mysqli_error($link));
            }
            if ($query) {
              echo 'Yeah Man !';
            }
          } else {
            $mabxa = $mabx + 1;
            $qury = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabxa,215,Null,'$plainte','$date',$use_id)");
            if (!$qury) {
              die('Could Not Insert Data:CC ' . mysqli_error($link));
            }
            if ($qury) {
              echo 'Yeah Man !';
            }
          }
        }
      }
    }
    //--------Taille------//
    $qry = mysqli_query($link, "SELECT * FROM evaluations_yellow WHERE client_id=$code AND pcmid=211 AND date='$date' AND user_id=$use_id");
    if (!$qry) {
      die('Could Not Get Data:3 ' . mysqli_error($link));
    }
    if ($qry_ret = mysqli_num_rows($qry) > 0) {
    } else {
      $qrey = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_yellow");
      if (!$qrey) {
        die('Could Not Get Data:33 ' . mysqli_error($link));
      }
      while ($rowf = mysqli_fetch_array($qrey, MYSQLI_ASSOC)) {
        $mabx = $rowf['maxpage'];
        if ($mabx == NULL) {
          $mabx = 1;
        }
        $qeryb = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_yellow WHERE page=$mabx");
        if (!$qeryb) {
          die('Could Not Get Data:34 ' . mysqli_error($link));
        }
        while ($rowq = mysqli_fetch_array($qeryb, MYSQLI_ASSOC)) {
          $pagesb = $rowq['pages'];
          if ($pagesb <= 4) {
            $query = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabx,211,$taille,Null,'$date',$use_id)");
            if (!$query) {
              die('Could Not Insert Data:DD ' . mysqli_error($link));
            }
            if ($query) {
              echo 'Yeah Man !';
            }
          } else {
            $mabxa = $mabx + 1;
            $qury = mysqli_query($link, "INSERT INTO evaluations_yellow (client_id,page,pcmid,value,comment,date,user_id)VALUES($code,$mabxa,211,$taille,NULL,'$date',$use_id)");
            if (!$qury) {
              die('Could Not Insert Data:EE ' . mysqli_error($link));
            }
            if ($qury) {
              echo 'Yeah Man !';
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
    $queu = mysqli_query($link, "UPDATE evaluations_yellow SET page=$mabx  WHERE client_id=$code AND page!=$mabx AND (pcmid=213 OR pcmid=214) AND date='$date' AND user_id=$use_id");
    if (!$queu) {
      die('Could Not UPDATE Data: 3' . mysqli_error($link));
    }
  } else {
    $queu = mysqli_query($link, "UPDATE evaluations_yellow SET page=$mabxa  WHERE client_id=$code AND page!=$mabxa AND (pcmid=213 OR pcmid=214) AND date='$date' AND user_id=$use_id");
    if (!$queu) {
      die('Could Not UPDATE Data: 3' . mysqli_error($link));
    }
  }

  header("Location: pcmi.php?service=" . $service . "&code=" . $code . "&date=" . $date . "");
}
/////////////////////////////////////END-WHITE//////////////////////////////////

///////////////////////////////////////////////////////////////////////////////
if ($years > 5) {
  echo '<center><font size="+5" color="red"><br><br><br><br><br><br>Please, Enter the correct date of birth!</font></center>';
  echo '<center><br><br><br><form action="pcmi.php?service=7" method="POST"><input style="border:hidden;border-radius: 4px;background-color:#069;color: #FFFFFF;font-size: 26px;padding: 7px;width: 400px;" type="Submit" value="Go Back" /></form></center>';
}
///////////////////////////////////////////////////////////////////////////////
?>
