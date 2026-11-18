<?php
error_reporting(1 | 0);
include(__DIR__ . '/../link.php');
session_start();
// Check if a group parameter is passed and if it is "zone"
if (isset($_REQUEST['group']) && $_REQUEST['group'] == 'zone') {
  // Retrieve required parameters from the request
  $selectedValue = $_REQUEST['value'];  // This is one of 39, 40, or 41
  $client = $_REQUEST['client'];
  $service = $_REQUEST['service'];
  $date = $_REQUEST['date'];
  $date = date('Y-m-d', strtotime($date));
  $user_id = $_SESSION['user_id'];

  // Query the evaluations_old table to see if there is an existing record for this client,
  // for the current date and user, in the zone group (indicator_id IN (39,40,41))
  $qry = mysqli_query($link, "SELECT * FROM evaluations_old 
                                   WHERE client_id = $client 
                                     AND date = '$date' 
                                     AND user_id = $user_id 
                                     AND indicator_id IN (39,40,41)");
  if (!$qry) {
    die('Could Not Get Data: ' . mysqli_error($link));
  }

  if (mysqli_num_rows($qry) > 0) {
    // A record already exists for this group; update the record with the new selection.
    $update = mysqli_query($link, "UPDATE evaluations_old 
                                          SET indicator_id = $selectedValue 
                                          WHERE client_id = $client 
                                            AND date = '$date' 
                                            AND user_id = $user_id 
                                            AND indicator_id IN (39,40,41)");
    if (!$update) {
      die('Could Not UPDATE Data: ' . mysqli_error($link));
    }
    echo "Updated zone selection to " . $selectedValue;
  } else {
    // No record exists for this client and date in the zone group; insert a new record.
    // For the 'page' column we use 1 (or use your own logic as needed)
    $insert = mysqli_query($link, "INSERT INTO evaluations_old 
                                          (client_id, page, indicator_id, value, comment, date, service, user_id)
                                          VALUES ($client, 1, $selectedValue, NULL, '', '$date', $service, $user_id)");
    if (!$insert) {
      die('Could Not Insert Data: ' . mysqli_error($link));
    }
    echo "Inserted new zone selection with " . $selectedValue;
  }
  // End processing for the zone group update
  exit;
}

// --- NC/AC Group Update Section ---
if (isset($_REQUEST['group']) && $_REQUEST['group'] == 'nac') {
  // Retrieve parameters from the request
  $selectedValue = $_REQUEST['value'];  // 2 for NC or 3 for AC
  $client = $_REQUEST['client'];
  $service = $_REQUEST['service'];
  $date = $_REQUEST['date'];
  $date = date('Y-m-d', strtotime($date));
  $user_id = $_SESSION['user_id'];

  // Check if an evaluation record for this client on the given date already exists
  // with indicator_id IN (2, 3) which belong to the NC/AC group.
  $qry = mysqli_query($link, "SELECT * FROM evaluations_old 
                                   WHERE client_id = $client 
                                     AND date = '$date' 
                                     AND user_id = $user_id 
                                     AND indicator_id IN (2,3)");
  if (!$qry) {
    die('Could Not Get Data: ' . mysqli_error($link));
  }

  if (mysqli_num_rows($qry) > 0) {
    // If a record exists, update its indicator_id with the new selection
    $update = mysqli_query($link, "UPDATE evaluations_old 
                                          SET indicator_id = $selectedValue 
                                          WHERE client_id = $client 
                                            AND date = '$date' 
                                            AND user_id = $user_id 
                                            AND indicator_id IN (2,3)");
    if (!$update) {
      die('Could Not UPDATE Data: ' . mysqli_error($link));
    }
    echo "Updated NAC selection to " . $selectedValue;
  } else {
    // No record exists; insert a new evaluation record for this NC/AC selection.
    // (Adjust the 'page' value as needed based on your logic.)
    $insert = mysqli_query($link, "INSERT INTO evaluations_old 
                                          (client_id, page, indicator_id, value, comment, date, service, user_id)
                                          VALUES ($client, 1, $selectedValue, NULL, '', '$date', $service, $user_id)");
    if (!$insert) {
      die('Could Not Insert Data: ' . mysqli_error($link));
    }
    echo "Inserted new NAC selection with " . $selectedValue;
  }
  // End processing for the NC/AC group update
  exit;
}

// --- TB Screening Group Update Section ---
if (isset($_REQUEST['group']) && $_REQUEST['group'] == 'tb') {
  // Retrieve parameters from the request
  $selectedValue = $_REQUEST['value'];  // Either 26 (Y) or 27 (N)
  $client = $_REQUEST['client'];
  $service = $_REQUEST['service'];
  $date = $_REQUEST['date'];
  $date = date('Y-m-d', strtotime($date));
  $user_id = $_SESSION['user_id'];

  // Check for an existing evaluation record for TB screening (indicator_id IN (26,27))
  $qry = mysqli_query($link, "SELECT * FROM evaluations_old 
                                   WHERE client_id = $client 
                                     AND date = '$date' 
                                     AND user_id = $user_id 
                                     AND indicator_id IN (26,27)");
  if (!$qry) {
    die('Could Not Get Data: ' . mysqli_error($link));
  }

  if (mysqli_num_rows($qry) > 0) {
    // Update the existing record with the new indicator id
    $update = mysqli_query($link, "UPDATE evaluations_old 
                                          SET indicator_id = $selectedValue 
                                          WHERE client_id = $client 
                                            AND date = '$date' 
                                            AND user_id = $user_id 
                                            AND indicator_id IN (26,27)");
    if (!$update) {
      die('Could Not UPDATE Data: ' . mysqli_error($link));
    }
    echo "Updated TB screening selection to " . $selectedValue;
  } else {
    // Insert a new evaluation record if none exists
    $insert = mysqli_query($link, "INSERT INTO evaluations_old 
                                          (client_id, page, indicator_id, value, comment, date, service, user_id)
                                          VALUES ($client, 1, $selectedValue, NULL, '', '$date', $service, $user_id)");
    if (!$insert) {
      die('Could Not Insert Data: ' . mysqli_error($link));
    }
    echo "Inserted new TB screening selection with " . $selectedValue;
  }
  // End processing for TB screening update
  exit;
}

if (isset($_REQUEST['value'])) {
  $value = $_REQUEST['value'];
  $client = $_REQUEST['client'];
  $name = $_REQUEST['name'];
  $comment = $_REQUEST['comment'];
  $service = $_REQUEST['service'];
  $type = $_REQUEST['type'];
  $action = $_REQUEST['action'];
  $date = $_REQUEST['date'];
  $date = date('Y-m-d', strtotime($date));
  $period = date('F-m', strtotime($date));
  $user_id = $_SESSION['user_id'];
  // echo $type .'pkpkpkpkp'.$comment;

  if ($type == 'text' || $type == 'textarea' || $type == 'date' || $type == 'select-one') {
    if ($comment == 'true') {
      $qry = mysqli_query($link, "SELECT * FROM evaluations_old WHERE client_id=$client AND indicator_id=$name AND date='$date' AND user_id=$user_id");
      if (!$qry) {
        die('Could Not Get Data:12 ' . mysqli_error($link));
      }
      if ($qry_ret = mysqli_num_rows($qry) > 0) {
        $que = mysqli_query($link, "UPDATE evaluations_old SET comment='$value' WHERE client_id=$client AND indicator_id=$name AND date='$date' AND user_id=$user_id");
        if (!$que) {
          die('Could Not UPDATE Data: ' . mysqli_error($link));
        }
      } else {
        $qry = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_old");
        if (!$qry) {
          die('Could Not Get Data:13 ' . mysqli_error($link));
        }
        while ($row = mysqli_fetch_array($qry, MYSQLI_ASSOC)) {
          $max = $row['maxpage'];
          $qery = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_old WHERE page=$max");
          if (!$qery) {
            die('Could Not Get Data:14 ' . mysqli_error($link));
          }
          while ($rowq = mysqli_fetch_array($qery, MYSQLI_ASSOC)) {
            $pages = 2;//$rowq['pages'];
            if ($pages <= 10) {
              $query = mysqli_query($link, "INSERT INTO evaluations_old (client_id,page,indicator_id,value,comment,date,service,user_id)VALUES($client,$max,$name,Null,'$value','$date',$service,$user_id)");
              if (!$query) {
                die('Could Not Insert Data:1 ' . mysqli_error($link));
              }
              if ($query) {
                echo 'Yeah Man line 39 !';
                echo $name;
                $upids = mysqli_query($link, "SELECT upid FROM upids WHERE client_id='$client'");
                $upid = mysqli_fetch_array($upids, MYSQLI_ASSOC);

                if ($upid == 0) {
                  // echo '<script>alert("This Patient has no UPID")</script>';
                } else if ($name == 7 || $name == 8 || $name == 37 || $name == 45 || $name == 38 || $name == 46 || $name == 47 || $name == 48) {
                  $type_encounter = "observationvital";
                  $id = $client;
                  $item_id = $name;
                  include "../encounters/create_encounters.php";
                } elseif ($name == 9) {
                  $type_encounter = "observationpaint";
                  $id = $client;
                  $item_id = $name;
                  include "../encounters/create_encounters.php";
                }
              }
            } else {
              $maxa = $max + 1;
              $query = mysqli_query($link, "INSERT INTO evaluations_old (client_id,page,indicator_id,value,comment,date,service,user_id)VALUES($client,$maxa,$value,Null,'','$date',$service,$user_id)");
              if (!$query) {
                die('Could Not Insert Data:3 ' . mysqli_error($link));
              }
              if ($query) {
                echo 'Yeah Man line 56 !';
                $upids = mysqli_query($link, "SELECT upid FROM upids WHERE client_id='$client'");
                $upid = mysqli_fetch_array($upids, MYSQLI_ASSOC);

                if ($upid == 0) {
                  // echo '<script>alert("This Patient has no UPID")</script>';
                } else if ($name == 39) {
                  $type_encounter = "requestvital";
                  $id = $client;
                  $item_id = $name;
                  include "../encounters/create_encounters.php";
                }
              }
            }
            ////////period.
            $qry = mysqli_query($link, "SELECT mensuel,client_id FROM evaluations_old WHERE date LIKE '%$period%' ORDER BY id DESC LIMIT 1");
            if (!$qry) {
              die('Could Not Get Data:2 ' . mysqli_error($link));
            }
            while ($rwf = mysqli_fetch_array($qry, MYSQLI_ASSOC)) {
              $men = $rwf['mensuel'];
              $client1 = $rwf['client_id'];
              $qrye = mysqli_query($link, "SELECT MAX(mensuel) AS mensuel FROM evaluations_old WHERE date LIKE '%$period%'");
              if (!$qrye) {
                die('Could Not Get Data:28 ' . mysqli_error($link));
              }
              while ($rwfe = mysqli_fetch_array($qrye, MYSQLI_ASSOC)) {
                $mens = $rwfe['mensuel'];
                $qre = mysqli_query($link, "SELECT client_id FROM evaluations_old WHERE date LIKE '%$period%' AND mensuel=$mens LIMIT 1");
                if (!$qre) {
                  die('Could Not Get Data:28 ' . mysqli_error($link));
                }
                while ($rfe = mysqli_fetch_array($qre, MYSQLI_ASSOC)) {
                  $client2 = $rfe['client_id'];
                  if ($client1 !== $client2) {
                    $mensuel = $mens + 1;
                    $que = mysqli_query($link, "UPDATE evaluations_old SET mensuel=$mensuel WHERE client_id=$client AND date='$date'");
                    if (!$que) {
                      die('Could Not UPDATE Data: 20' . mysqli_error($link));
                    }
                  } else {
                    $qrye = mysqli_query($link, "SELECT MAX(mensuel) AS mensuel FROM evaluations_old WHERE date='$date'");
                    if (!$qrye) {
                      die('Could Not Get Data:28 ' . mysqli_error($link));
                    }
                    while ($rwfe = mysqli_fetch_array($qrye, MYSQLI_ASSOC)) {
                      $mensuel = $rwfe['mensuel'];
                      if ($mensuel == 0) {
                        $mensuel = $mensuel + 1;
                        $que = mysqli_query($link, "UPDATE evaluations_old SET mensuel=$mensuel WHERE client_id=$client AND date='$date'");
                        if (!$que) {
                          die('Could Not UPDATE Data: 20' . mysqli_error($link));
                        }
                      }
                    }
                  }
                }
              }
            }
            /////end-period.
            ////////journalier
            $qry = mysqli_query($link, "SELECT journalier,client_id FROM evaluations_old WHERE date='$date' ORDER BY id DESC LIMIT 1");
            if (!$qry) {
              die('Could Not Get Data:2 ' . mysqli_error($link));
            }
            while ($rwf = mysqli_fetch_array($qry, MYSQLI_ASSOC)) {
              $jou = $rwf['journalier'];
              $client1 = $rwf['client_id'];
              $qrye = mysqli_query($link, "SELECT MAX(journalier) AS journ FROM evaluations_old WHERE date='$date'");
              if (!$qrye) {
                die('Could Not Get Data:28 ' . mysqli_error($link));
              }
              while ($rwfe = mysqli_fetch_array($qrye, MYSQLI_ASSOC)) {
                $journ = $rwfe['journ'];
                $qre = mysqli_query($link, "SELECT client_id FROM evaluations_old WHERE date='$date' AND journalier=$journ LIMIT 1");
                if (!$qre) {
                  die('Could Not Get Data:28 ' . mysqli_error($link));
                }
                while ($rfe = mysqli_fetch_array($qre, MYSQLI_ASSOC)) {
                  $client2 = $rfe['client_id'];
                  if ($client1 !== $client2) {
                    $jour = $journ + 1;
                    $que = mysqli_query($link, "UPDATE evaluations_old SET journalier=$jour WHERE client_id=$client AND date='$date'");
                    if (!$que) {
                      die('Could Not UPDATE Data: 20' . mysqli_error($link));
                    }
                  } else {
                    $qrye = mysqli_query($link, "SELECT MAX(journalier) AS journ FROM evaluations_old WHERE date='$date'");
                    if (!$qrye) {
                      die('Could Not Get Data:28 ' . mysqli_error($link));
                    }
                    while ($rwfe = mysqli_fetch_array($qrye, MYSQLI_ASSOC)) {
                      $jour = $rwfe['journ'];
                      if ($jour == 0) {
                        $jour = $jour + 1;
                        $que = mysqli_query($link, "UPDATE evaluations_old SET journalier=$jour WHERE client_id=$client AND date='$date'");
                        if (!$que) {
                          die('Could Not UPDATE Data: 20' . mysqli_error($link));
                        }
                      }
                    }
                  }
                }
              }
            }
            /////end-journalier
          }
        }
      }
    } else {
      // echo 'No comment'.$client.'--'.$name.'--'. $date.'--'.$user_id;
      $qry = mysqli_query($link, "SELECT * FROM evaluations_old WHERE client_id=$client AND indicator_id=$name AND date='$date'AND user_id=$user_id");
      if (!$qry) {
        die('Could Not Get Data:2 ' . mysqli_error($link));
      }
      // if ($qry_ret = mysqli_num_rows($qry) > 0) {
        if (mysqli_num_rows($qry) > 0) {

        // echo 'Here'.$value;
        // Validations
        if ($name == 7) { // Weight
          if ($value < 20 || $value > 300) {
            echo 'Error: Weight must be between 20 and 300 kg.';
            exit;
          }
        } else if ($name == 8) { // Height
          if ($value < 30 || $value > 250) {
            echo 'Error: Height must be between 30 and 250 cm.';
            exit;
          }
        } else if ($name == 37) {
          if ($value < 35 || $value > 42) {
            echo 'Error: Temperature must be between 35 and 42 °C.';
            exit;
          }
        } else if ($name == 38) {
          if ($value < 50 || $value > 100) {
            echo 'Error: Oxygen must be between 50 and 100%.';
            exit;
          }
        } else if ($name == 48) {
          if ($value < 1 || $value > 10) {
            echo 'Error: Pain scale must be between 1 and 10.';
            exit;
          }
        } else if ($name == 47) {
          if ($value < 5 || $value > 50) {
            echo 'Error: MUAC should be between 5 and 50 cm.';
            exit;
          }
        } else if ($name == 46) {
          echo 'Error: BMI should not be entered manually.';
          exit;
        } else if ($name == 45) {
          if (!preg_match('/^\d{2,3}\/\d{2,3}$/', $value)) {
            echo 'Error: Tension must be in format like 120/80.';
            exit;
          }
        }

        // ✅ Update the current value
         $que_upd = mysqli_query($link, "UPDATE evaluations_old 
          SET value = '$value'  
          WHERE client_id = $client AND indicator_id = $name AND date = '$date' AND user_id = $user_id");

        // ✅ If weight or height was updated, try to calculate BMI
        if ($name == 7 || $name == 8) {
          // Get the other value
          $weight = null;
          $height = null;

          if ($name == 7) {
            $weight = floatval($value); // current update
            $qry_height = mysqli_query($link, "SELECT value FROM evaluations_old WHERE client_id = $client AND indicator_id = 8 AND date = '$date' AND user_id = $user_id ORDER BY id DESC LIMIT 1");
            if ($qry_height && mysqli_num_rows($qry_height) > 0) {
              $height = floatval(mysqli_fetch_assoc($qry_height)['value']);
            }
          } else if ($name == 8) {
            $height = floatval($value); // current update
            $qry_weight = mysqli_query($link, "SELECT value FROM evaluations_old WHERE client_id = $client AND indicator_id = 7 AND date = '$date' AND user_id = $user_id ORDER BY id DESC LIMIT 1");
            if ($qry_weight && mysqli_num_rows($qry_weight) > 0) {
              $weight = floatval(mysqli_fetch_assoc($qry_weight)['value']);
            }
          }

          // ✅ If both values are available, calculate BMI
          if ($weight && $height) {
            $height_m = $height / 100; // convert cm to m
            $bmi = $weight / ($height_m * $height_m);
            $bmi = round($bmi, 2);

            // Check if BMI already exists for that date/client
            $qry_bmi = mysqli_query($link, "SELECT id FROM evaluations_old WHERE client_id = $client AND indicator_id = 46 AND date = '$date' AND user_id = $user_id LIMIT 1");

            if (mysqli_num_rows($qry_bmi) > 0) {
              // Update existing BMI
              mysqli_query($link, "UPDATE evaluations_old SET value = '$bmi' WHERE client_id = $client AND indicator_id = 46 AND date = '$date' AND user_id = $user_id");
            } else {
              // Insert new BMI
              mysqli_query($link, "INSERT INTO evaluations_old (client_id, page, indicator_id, value, comment, date, service, user_id)
                VALUES ($client, $mabx, 46, '$bmi', '', '$date', $service, $user_id)");
            }
          }
        }

        if (!$que_upd) {
          die('Could Not UPDATE Data: 336' . mysqli_error($link));
        }
      } else {
        $qrey = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_old");
        if (!$qrey) {
          die('Could Not Get Data:15 ' . mysqli_error($link));
        }
        while ($rowf = mysqli_fetch_array($qrey, MYSQLI_ASSOC)) {
          $mabx = $rowf['maxpage'];
          if ($mabx == NULL) {
            $mabx = 1;
          }
          $qeryb = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_old WHERE page=$mabx");
          if (!$qeryb) {
            die('Could Not Get Data:16 ' . mysqli_error($link));
          }
          while ($rowq = mysqli_fetch_array($qeryb, MYSQLI_ASSOC)) {
            $pagesb = $rowq['pages'];
            // Validations
            if ($name == 7) { // Weight
              if ($value < 20 || $value > 300) {
                echo 'Error: Weight must be between 20 and 300 kg.';
                exit;
              }
            } else if ($name == 8) { // Height
              if ($value < 30 || $value > 250) {
                echo 'Error: Height must be between 30 and 250 cm.';
                exit;
              }
            } else if ($name == 37) {
              if ($value < 35 || $value > 42) {
                echo 'Error: Temperature must be between 35 and 42 °C.';
                exit;
              }
            } else if ($name == 38) {
              if ($value < 50 || $value > 100) {
                echo 'Error: Oxygen must be between 50 and 100%.';
                exit;
              }
            } else if ($name == 48) {
              if ($value < 1 || $value > 10) {
                echo 'Error: Pain scale must be between 1 and 10.';
                exit;
              }
            } else if ($name == 47) {
              if ($value < 5 || $value > 50) {
                echo 'Error: MUAC should be between 5 and 50 cm.';
                exit;
              }
            } else if ($name == 46) {
              // This should never be manually input — handled automatically
              echo 'Error: BMI should not be entered manually.';
              exit;
            } else if ($name == 45) {
              // Tension Validation: Expect format like "120/80"
              if (!preg_match('/^\d{2,3}\/\d{2,3}$/', $value)) {
                echo 'Error: Tension must be in format like 120/80.';
                exit;
              }
            }

            // Insert normal value
            $query = mysqli_query($link, "INSERT INTO evaluations_old (client_id, page, indicator_id, value, comment, date, service, user_id)
              VALUES ($client, $mabx, $name, '$value', '', '$date', $service, $user_id)");

            if (!$query) {
              die('Could Not Insert Data: ' . mysqli_error($link));
            }

            echo "Inserted successfully: $value for indicator $name.";

            // --- Auto Calculate and Insert BMI ---
            if ($name == 7 || $name == 8) {
              // One of weight or height just got entered. Check if both exist.
              $qry_weight = mysqli_query($link, "SELECT value FROM evaluations_old WHERE client_id=$client AND indicator_id=7 AND date='$date' AND user_id=$user_id ORDER BY id DESC LIMIT 1");
              $qry_height = mysqli_query($link, "SELECT value FROM evaluations_old WHERE client_id=$client AND indicator_id=8 AND date='$date' AND user_id=$user_id ORDER BY id DESC LIMIT 1");

              if ($qry_weight && mysqli_num_rows($qry_weight) > 0 && $qry_height && mysqli_num_rows($qry_height) > 0) {
                $weight = floatval(mysqli_fetch_assoc($qry_weight)['value']);
                $height = floatval(mysqli_fetch_assoc($qry_height)['value']);

                if ($height > 0) {
                  $height_m = $height / 100;
                  $bmi = round($weight / ($height_m * $height_m), 2);

                  // Check if BMI already exists for this date
                  $check_bmi = mysqli_query($link, "SELECT id FROM evaluations_old WHERE client_id=$client AND indicator_id=46 AND date='$date' AND user_id=$user_id");
                  if (mysqli_num_rows($check_bmi) == 0) {
                    // Insert BMI
                    $bmi_insert = mysqli_query($link, "INSERT INTO evaluations_old (client_id, page, indicator_id, value, comment, date, service, user_id)
                            VALUES ($client, $mabx, 46, $bmi, 'auto-calculated', '$date', $service, $user_id)");

                    if (!$bmi_insert) {
                      echo "Error inserting BMI: " . mysqli_error($link);
                    } else {
                      echo "BMI calculated and inserted: $bmi";
                    }
                  }
                }
              }
            }


            if ($pagesb <= 10) {
              $query = mysqli_query($link, "INSERT INTO evaluations_old (client_id,page,indicator_id,value,comment,date,service,user_id)VALUES($client,$mabx,$name,$value,'','$date',$service,$user_id)");

              if (!$query) {
                die('Could Not Insert Data:2 ' . mysqli_error($link));
              }
              if ($query) {
                echo 'hano' . $value . '--' . $name;
                echo 'Yeah Man line qwerty 168!';
                $upids = mysqli_query($link, "SELECT upid FROM upids WHERE client_id='$client'");
                $upid = mysqli_fetch_array($upids, MYSQLI_ASSOC);

                if ($upid == 0) {
                  // echo '<script>alert("This Patient has no UPID")</script>';
                } else if ($name == 7 || $name == 8 || $name == 37 || $name == 38 || $name == 45 || $name == 46 || $name == 47 || $name == 48) {
                  $type_encounter = "observationvital";
                  $id = $client;
                  $item_id = $name;
                  include "../encounters/create_encounters.php";
                }
              }
            } else {
              $mabxa = $mabx + 1;
              $query = mysqli_query($link, "INSERT INTO evaluations_old (client_id,page,indicator_id,value,comment,date,service,user_id)VALUES($client,$mabxa,$value,Null,'','$date',$service,$user_id)");
              if (!$query) {
                die('Could Not Insert Data:3 ' . mysqli_error($link));
              }
              if ($query) {
                echo 'Yeah Man line 180!';
                $upids = mysqli_query($link, "SELECT upid FROM upids WHERE client_id='$client'");
                $upid = mysqli_fetch_array($upids, MYSQLI_ASSOC);

                if ($upid == 0) {
                  // echo '<script>alert("This Patient has no UPID")</script>';
                } else if ($name == 9) {
                  $type_encounter = "observationpaint";
                  $id = $client;
                  $item_id = $name;
                  include "../encounters/create_encounters.php";
                }
              }
            }
            ////////period.
            $qry = mysqli_query($link, "SELECT mensuel,client_id FROM evaluations_old WHERE date LIKE '%$period%' ORDER BY id DESC LIMIT 1");
            if (!$qry) {
              die('Could Not Get Data:2 ' . mysqli_error($link));
            }
            while ($rwf = mysqli_fetch_array($qry, MYSQLI_ASSOC)) {
              $men = $rwf['mensuel'];
              $client1 = $rwf['client_id'];
              $qrye = mysqli_query($link, "SELECT MAX(mensuel) AS mensuel FROM evaluations_old WHERE date LIKE '%$period%'");
              if (!$qrye) {
                die('Could Not Get Data:28 ' . mysqli_error($link));
              }
              while ($rwfe = mysqli_fetch_array($qrye, MYSQLI_ASSOC)) {
                $mens = $rwfe['mensuel'];
                $qre = mysqli_query($link, "SELECT client_id FROM evaluations_old WHERE date LIKE '%$period%' AND mensuel=$mens LIMIT 1");
                if (!$qre) {
                  die('Could Not Get Data:28 ' . mysqli_error($link));
                }
                while ($rfe = mysqli_fetch_array($qre, MYSQLI_ASSOC)) {
                  $client2 = $rfe['client_id'];
                  if ($client1 !== $client2) {
                    $mensuel = $mens + 1;
                    $que = mysqli_query($link, "UPDATE evaluations_old SET mensuel=$mensuel WHERE client_id=$client AND date='$date'");
                    if (!$que) {
                      die('Could Not UPDATE Data: 20' . mysqli_error($link));
                    }
                  } else {
                    $qrye = mysqli_query($link, "SELECT MAX(mensuel) AS mensuel FROM evaluations_old WHERE date='$date'");
                    if (!$qrye) {
                      die('Could Not Get Data:28 ' . mysqli_error($link));
                    }
                    while ($rwfe = mysqli_fetch_array($qrye, MYSQLI_ASSOC)) {
                      $mensuel = $rwfe['mensuel'];
                      if ($mensuel == 0) {
                        $mensuel = $mensuel + 1;
                        $que = mysqli_query($link, "UPDATE evaluations_old SET mensuel=$mensuel WHERE client_id=$client AND date='$date'");
                        if (!$que) {
                          die('Could Not UPDATE Data: 20' . mysqli_error($link));
                        }
                      }
                    }
                  }
                }
              }
            }
            /////end-period.
            ////////journalier
            $qry = mysqli_query($link, "SELECT journalier,client_id FROM evaluations_old WHERE date='$date' ORDER BY id DESC LIMIT 1");
            if (!$qry) {
              die('Could Not Get Data:2 ' . mysqli_error($link));
            }
            while ($rwf = mysqli_fetch_array($qry, MYSQLI_ASSOC)) {
              $jou = $rwf['journalier'];
              $client1 = $rwf['client_id'];
              $qrye = mysqli_query($link, "SELECT MAX(journalier) AS journ FROM evaluations_old WHERE date='$date'");
              if (!$qrye) {
                die('Could Not Get Data:28 ' . mysqli_error($link));
              }
              while ($rwfe = mysqli_fetch_array($qrye, MYSQLI_ASSOC)) {
                $journ = $rwfe['journ'];
                $qre = mysqli_query($link, "SELECT client_id FROM evaluations_old WHERE date='$date' AND journalier=$journ LIMIT 1");
                if (!$qre) {
                  die('Could Not Get Data:28 ' . mysqli_error($link));
                }
                while ($rfe = mysqli_fetch_array($qre, MYSQLI_ASSOC)) {
                  $client2 = $rfe['client_id'];
                  if ($client1 !== $client2) {
                    $jour = $journ + 1;
                    $que = mysqli_query($link, "UPDATE evaluations_old SET journalier=$jour WHERE client_id=$client AND date='$date'");
                    if (!$que) {
                      die('Could Not UPDATE Data: 20' . mysqli_error($link));
                    }
                  } else {
                    $qrye = mysqli_query($link, "SELECT MAX(journalier) AS journ FROM evaluations_old WHERE date='$date'");
                    if (!$qrye) {
                      die('Could Not Get Data:28 ' . mysqli_error($link));
                    }
                    while ($rwfe = mysqli_fetch_array($qrye, MYSQLI_ASSOC)) {
                      $jour = $rwfe['journ'];
                      if ($jour == 0) {
                        $jour = $jour + 1;
                        $que = mysqli_query($link, "UPDATE evaluations_old SET journalier=$jour WHERE client_id=$client AND date='$date'");
                        if (!$que) {
                          die('Could Not UPDATE Data: 20' . mysqli_error($link));
                        }
                      }
                    }
                  }
                }
              }
            }
            /////end-journalier
          }
        }
      }
    }
  } else {
    if ($action == 'true') {
      $qry = mysqli_query($link, "SELECT * FROM evaluations_old WHERE client_id=$client AND indicator_id=$value AND date='$date' AND user_id=$user_id");
      if (!$qry) {
        die('Could Not Get Data:3 ' . mysqli_error($link));
      }
      if ($qry_ret = mysqli_num_rows($qry) > 0) {
      } else {
        $qrey = mysqli_query($link, "SELECT MAX(page) AS maxpage FROM evaluations_old");
        if (!$qrey) {
          die('Could Not Get Data:17 ' . mysqli_error($link));
        }
        while ($rowf = mysqli_fetch_array($qrey, MYSQLI_ASSOC)) {
          $mabx = $rowf['maxpage'];
          if ($mabx == NULL) {
            $mabx = 1;
          }
          $qeryb = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_old WHERE page=$mabx");
          if (!$qeryb) {
            die('Could Not Get Data:18 ' . mysqli_error($link));
          }
          while ($rowq = mysqli_fetch_array($qeryb, MYSQLI_ASSOC)) {
            $pagesb = $rowq['pages'];
            if ($pagesb <= 10) {
              $query = mysqli_query($link, "INSERT INTO evaluations_old (client_id,page,indicator_id,value,comment,date,service,user_id)VALUES($client,$mabx,$value,Null,'','$date',$service,$user_id)");
              if (!$query) {
                die('Could Not Insert Data:3 ' . mysqli_error($link));
              }
              if ($query) {
                echo 'Yeah Man 295!' . $name;
                $upids = mysqli_query($link, "SELECT upid FROM upids WHERE client_id='$client'");
                $upid = mysqli_fetch_array($upids, MYSQLI_ASSOC);

                if ($upid == 0) {
                  // echo '<script>alert("This Patient has no UPID")</script>';
                } elseif ($name == "pcmi39") {
                  // $type_encounter = "observationvital";
                  // $id = $client;
                  // $item_id = 39;
                  // include "../encounters/create_encounters.php";
                }
              }
            } else {
              $mabxa = $mabx + 1;
              $query = mysqli_query($link, "INSERT INTO evaluations_old (client_id,page,indicator_id,value,comment,date,service,user_id)VALUES($client,$mabxa,$value,Null,'','$date',$service,$user_id)");
              if (!$query) {
                die('Could Not Insert Data:3 ' . mysqli_error($link));
              }
              if ($query) {
                echo 'Yeah Man line 312!';
              }
            }
            ////////period.
            $qry = mysqli_query($link, "SELECT mensuel,client_id FROM evaluations_old WHERE date LIKE '%$period%' ORDER BY id DESC LIMIT 1");
            if (!$qry) {
              die('Could Not Get Data:2 ' . mysqli_error($link));
            }
            while ($rwf = mysqli_fetch_array($qry, MYSQLI_ASSOC)) {
              $men = $rwf['mensuel'];
              $client1 = $rwf['client_id'];
              $qrye = mysqli_query($link, "SELECT MAX(mensuel) AS mensuel FROM evaluations_old WHERE date LIKE '%$period%'");
              if (!$qrye) {
                die('Could Not Get Data:28 ' . mysqli_error($link));
              }
              while ($rwfe = mysqli_fetch_array($qrye, MYSQLI_ASSOC)) {
                $mens = $rwfe['mensuel'];
                $qre = mysqli_query($link, "SELECT client_id FROM evaluations_old WHERE date LIKE '%$period%' AND mensuel=$mens LIMIT 1");
                if (!$qre) {
                  die('Could Not Get Data:28 ' . mysqli_error($link));
                }
                while ($rfe = mysqli_fetch_array($qre, MYSQLI_ASSOC)) {
                  $client2 = $rfe['client_id'];
                  if ($client1 !== $client2) {
                    $mensuel = $mens + 1;
                    $que = mysqli_query($link, "UPDATE evaluations_old SET mensuel=$mensuel WHERE client_id=$client AND date='$date'");
                    if (!$que) {
                      die('Could Not UPDATE Data: 20' . mysqli_error($link));
                    }
                  } else {
                    $qrye = mysqli_query($link, "SELECT MAX(mensuel) AS mensuel FROM evaluations_old WHERE date='$date'");
                    if (!$qrye) {
                      die('Could Not Get Data:28 ' . mysqli_error($link));
                    }
                    while ($rwfe = mysqli_fetch_array($qrye, MYSQLI_ASSOC)) {
                      $mensuel = $rwfe['mensuel'];
                      if ($mensuel == 0) {
                        $mensuel = $mensuel + 1;
                        $que = mysqli_query($link, "UPDATE evaluations_old SET mensuel=$mensuel WHERE client_id=$client AND date='$date'");
                        if (!$que) {
                          die('Could Not UPDATE Data: 20' . mysqli_error($link));
                        }
                      }
                    }
                  }
                }
              }
            }
            /////end-period.
            ////////journalier
            $qry = mysqli_query($link, "SELECT journalier,client_id FROM evaluations_old WHERE date='$date' ORDER BY id DESC LIMIT 1");
            if (!$qry) {
              die('Could Not Get Data:2 ' . mysqli_error($link));
            }
            while ($rwf = mysqli_fetch_array($qry, MYSQLI_ASSOC)) {
              $jou = $rwf['journalier'];
              $client1 = $rwf['client_id'];
              $qrye = mysqli_query($link, "SELECT MAX(journalier) AS journ FROM evaluations_old WHERE date='$date'");
              if (!$qrye) {
                die('Could Not Get Data:28 ' . mysqli_error($link));
              }
              while ($rwfe = mysqli_fetch_array($qrye, MYSQLI_ASSOC)) {
                $journ = $rwfe['journ'];
                $qre = mysqli_query($link, "SELECT client_id FROM evaluations_old WHERE date='$date' AND journalier=$journ LIMIT 1");
                if (!$qre) {
                  die('Could Not Get Data:28 ' . mysqli_error($link));
                }
                while ($rfe = mysqli_fetch_array($qre, MYSQLI_ASSOC)) {
                  $client2 = $rfe['client_id'];
                  if ($client1 !== $client2) {
                    $jour = $journ + 1;
                    $que = mysqli_query($link, "UPDATE evaluations_old SET journalier=$jour WHERE client_id=$client AND date='$date'");
                    if (!$que) {
                      die('Could Not UPDATE Data: 20' . mysqli_error($link));
                    }
                  } else {
                    $qrye = mysqli_query($link, "SELECT MAX(journalier) AS journ FROM evaluations_old WHERE date='$date'");
                    if (!$qrye) {
                      die('Could Not Get Data:28 ' . mysqli_error($link));
                    }
                    while ($rwfe = mysqli_fetch_array($qrye, MYSQLI_ASSOC)) {
                      $jour = $rwfe['journ'];
                      if ($jour == 0) {
                        $jour = $jour + 1;
                        $que = mysqli_query($link, "UPDATE evaluations_old SET journalier=$jour WHERE client_id=$client AND date='$date'");
                        if (!$que) {
                          die('Could Not UPDATE Data: 20' . mysqli_error($link));
                        }
                      }
                    }
                  }
                }
              }
            }
            /////end-journalier
          }
        }
      }
    } else {
      $que = mysqli_query($link, "DELETE FROM evaluations_old WHERE client_id=$client AND indicator_id=$value AND date='$date' AND user_id=$user_id");
      if (!$que) {
        die('Could Not Delete Data: ' . mysqli_error($link));
      }
    }
  }
}
