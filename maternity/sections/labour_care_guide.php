<!DOCTYPE html>
<html lang="en">
<<<<<<< HEAD
<?php
error_reporting(1 | 0);
ini_set('display_errors', 1);

?>

<head>
  <meta charset="UTF-8">
  <title>Maternity</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      font-size: 0.85rem;
      background: #fff;
      color: #000;
    }

    .card {
      border: 1px solid #000;
      border-radius: 0;
      margin-bottom: 1rem;
    }

    .card-header {
      font-weight: bold;
      background: #fff;
      color: #000;
      border-bottom: 1px solid #000;
    }

    .line-field {
      border-bottom: 1px solid #000;
      min-height: 18px;
      margin-bottom: 6px;
=======

<head>
    <meta charset="UTF-8">
    <title>Maternity</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
    body {
        font-size: 0.85rem;
        background: #fff;
        color: #000;
    }

    .card {
        border: 1px solid #000;
        border-radius: 0;
        margin-bottom: 1rem;
    }

    .card-header {
        font-weight: bold;
        background: #fff;
        color: #000;
        border-bottom: 1px solid #000;
    }

    .line-field {
        border-bottom: 1px solid #000;
        min-height: 18px;
        margin-bottom: 6px;
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
    }

    .antenatal-table th,
    .antenatal-table td {
<<<<<<< HEAD
      vertical-align: middle;
      font-size: 12px;
=======
        vertical-align: middle;
        font-size: 12px;
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
    }

    .antenatal-table th,
    .antenatal-table td {
<<<<<<< HEAD
      vertical-align: middle;
      font-size: 12px;
    }

    .rotate-text {
      writing-mode: vertical-rl;
      transform: rotate(180deg);
      white-space: nowrap;
    }

    .black-cell {
      background-color: black;
=======
        vertical-align: middle;
        font-size: 12px;
    }

    .rotate-text {
        writing-mode: vertical-rl;
        transform: rotate(180deg);
        white-space: nowrap;
    }

    .black-cell {
        background-color: black;
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
    }

    .health-edu-table th,
    .health-edu-table td {
<<<<<<< HEAD
      vertical-align: middle;
      font-size: 12px;
=======
        vertical-align: middle;
        font-size: 12px;
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
    }

    /* Remove bottom border for tbody td in first col Hours */
    .antenatal-table tbody td {
<<<<<<< HEAD
      border-bottom: none !important;
      position: relative;
      /* needed for notification positioning */
=======
        border-bottom: none !important;
        position: relative;
        /* needed for notification positioning */
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
    }

    /* Add notification number in top-right corner */
    .antenatal-table tbody td::after {
<<<<<<< HEAD
      content: attr(data-badge);
      /* each cell can have a number */
      position: absolute;
      top: 12px;
      right: -16px;
      font-size: 16px;
      font-weight: bold;
      background: white;
      color: black;
      border-radius: 50%;
      width: 46px;
      height: 26px;
      text-align: center;
      line-height: 26px;
=======
        content: attr(data-badge);
        /* each cell can have a number */
        position: absolute;
        top: 12px;
        right: -16px;
        font-size: 16px;
        font-weight: bold;
        background: white;
        color: black;
        border-radius: 50%;
        width: 46px;
        height: 26px;
        text-align: center;
        line-height: 26px;
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
    }

    /* Remove badge if no number */
    .antenatal-table tbody td:not([data-badge])::after {
<<<<<<< HEAD
      content: none;
    }
  </style>
=======
        content: none;
    }
    </style>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b

</head>

<body>
  <div class="container-fluid p-5">
    <?php
<<<<<<< HEAD
    error_reporting(1 | 0);
    ini_set('display_errors', 1);

    require_once __DIR__ . '/../php/labour_care.php';        // make sure helper functions are loaded
    require_once __DIR__ . '/../../link2.php';        // your Database class

    $client_id = $_GET['client_id'] ?? '';
    $date = $_GET['created_ate'] ?? '';
    /**
     * If a specific date is provided via ?date=YYYY-MM-DD we use it.
     * Otherwise we auto-select the most recent DATE(created_at) for this patient.
     */
    $date = $_GET['date'] ?? '';
    if ($date === '' && $client_id !== '') {
      try {
        $db = (new Database())->connect();
        $stmt = $db->prepare("
            SELECT DATE(created_at)
            FROM labour_care_entries
            WHERE patient_id = ?
            ORDER BY created_at DESC
            LIMIT 1
        ");
        $stmt->execute([$client_id]);
        $date = $stmt->fetchColumn() ?: date('Y-m-d'); // fall back to today if none
      } catch (Throwable $e) {
        $date = date('Y-m-d');
      }
    }
    ?>

    <div class="card border-0">
      <div class="row">
        <div class="col-2 border border-dark ">
          <span class="h4">ID: <?php echo $_GET['client_id'] ?? 'N/A'; ?> </span>
=======
    include '../php/labour_care.php'
    ?>
    <div class="card border-0">
      <div class="row">
        <div class="col-2 border border-dark ">
          <span class="h4">ID:</span>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
        </div>
        <div class="col-8">
          <h4 class="text-center mb-3"> <b>WHO LABOUR CARE GUIDE - RWANDA ADAPTATION</b> </h4>
        </div>
      </div>
    </div>
    <div class="card border-0">
      <div class="row">
        <div class="col-5 border-0 ">
<<<<<<< HEAD
          <?php
          require_once "../../link2.php"; // adjust the path

          $database = new Database();
          $db = $database->connect();

          $patient_id = $_GET['patient_id'] ?? null;
          $patient_id = intval($patient_id); // force to integer for safety

          $name = "Unknown";

          if ($patient_id) {
            $query = "SELECT patient_name FROM labour_care_entries WHERE patient_id = :pid LIMIT 1";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":pid", $patient_id, PDO::PARAM_INT);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
              $name = $row['name'];
            }
          }
          ?>
          <span class="h5">Name: <?php getinput('patient_name', $client_id, $date) ?> </span>
        </div>
        <div class="col-3 border-0 ">
          <span class="h5">Labour onset:<?php getinput('labour_onset', $client_id, $date) ?> </span>
=======
          <span class="h5">Name:</span>
        </div>
        <div class="col-3 border-0 ">
          <span class="h5">Labour onset __________________</span>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
        </div>
        <div class="col-3 border-0 ">
          <span class="h5">Active labour diagnosis [Date : <?= date('Y-m-d') ?>]</span>
        </div>
      </div>
      <div class="row mt-3">
        <div class="col-3 border-0 ">
<<<<<<< HEAD
          <span class="h5">Ruptured membranes [Date <?= date('Y-m-d') ?>]</span>
        </div>
        <div class="col-2 border-0">
          <span class="h5">Time <?= date('H:i') ?> Risk factors</span>
        </div>

        <div class="col-1">
          <span class="h5">Gravida <?php getinput('gravida', $client_id, $date) ?> </span>
        </div>
        <div class="col-1">
          <span class="h5">Para<?php getinput('para', $client_id, $date) ?> </span>
        </div>
        <div class="col-2">
          <span class="h5">N<sup>o</sup> of live children <?php getinput('live_children', $client_id, $date) ?> </span>
        </div>
        <div class="col-1">
          <span class="h5">Abortions <?php getinput('abortions', $client_id, $date) ?></span>
        </div>
        <div class="col-2">
          <span class="h5">Stilbirths <?php getinput('stillbirths', $client_id, $date) ?></span>
=======
          <span class="h5">Ruptured membranes [Date______________</span>
        </div>
        <div class="col-2 border-0">
          <span class="h5">Time ___:___ ] Risk factors</span>
        </div>

        <div class="col-1">
          <span class="h5">Gravida______ </span>
        </div>
        <div class="col-1">
          <span class="h5">Para_______ </span>
        </div>
        <div class="col-2">
          <span class="h5">N<sup>o</sup> of live children___ </span>
        </div>
        <div class="col-1">
          <span class="h5">Abortions__ </span>
        </div>
        <div class="col-2">
          <span class="h5">Stilbirths__</span>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
        </div>
      </div>
    </div>

<<<<<<< HEAD
=======

>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
    <div class="card border-0">
      <div class="row">
        <div class="col-2"></div>
        <div class="col-7">
          <table class="table table-bordered border border-dark antenatal-table">
            <thead>
              <tr>
                <td>Time</td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td>Hours</td>
                <td data-badge="1"></td>
                <td data-badge="2"></td>
                <td data-badge="3"></td>
                <td data-badge="4"></td>
                <td data-badge="5"></td>
                <td data-badge="6"></td>
                <td data-badge="7"></td>
                <td data-badge="8"></td>
                <td data-badge="9"></td>
                <td data-badge="10"></td>
                <td data-badge="11"></td>
                <td data-badge="12"></td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="col-3">
          <table class="table table-bordered border border-dark antenatal-table">
            <thead>
              <tr>
                <td class="text-center">:</td>
                <td class="text-center">:</td>
                <td class="text-center">:</td>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td data-badge="1" class="text-center"> | </td>
                <td data-badge="2" class="text-center"> | </td>
                <td data-badge="3" class="text-center"> | </td>
              </tr>
            </tbody>
          </table>
        </div>

      </div>
      <div class="row">
        <div class="col-2"></div>
        <div class="col-1 border border-dark h3">Alert</div>
        <div class="col-6 border-0 h3 text-center ">
          <span class="display-6"><i class="bi bi-arrow-left"></i></span>
          ACTIVE FIRST STAGE
          <span class="display-6"><i class="bi bi-arrow-right"></i></span>
        </div>
        <div class="col-3 border-0 h3 text-center mr-3">
          <span class="display-6"><i class="bi bi-arrow-left"></i></span>
          SECOND STAGE
          <span class="display-6"><i class="bi bi-arrow-right"></i></span>
        </div>
      </div>
      <div class="row">
        <div class="col-9">
          <table class="table table-bordered border border-dark antenatal-table">
            <tbody>
            <tbody>
              <tr>
                <td rowspan="4" style="width: 56px;"><span class="rotate-text">Supportive Care</span></td>
                <td style="width: 139px;">Companion</td>
                <td style="width: 89px;">N</td>
<<<<<<< HEAD
                <td><?php echo getsupportivecare('companions', $client_id, $date) ?></td>
=======
                <td></td>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
              </tr>
              <?php
<<<<<<< HEAD

=======
              $client_id = $_GET['client_id'] ?? ''; // Example client ID
              $date = date('Y-m-d'); // Example date
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
              function supportive_care($name, $initial = '', $column, $client_id, $date)
              {


              ?>
<<<<<<< HEAD
                <tr>
                  <td><?= $name ?></td>
                  <td><?= $initial ?></td>
                  <td><?php echo getsupportivecare($column, $client_id, $date) ?></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                </tr>
              <?php
              }
              supportive_care('Pain relief', 'N', 'pain_relief', $client_id, $date);
              supportive_care('Oral fluid', 'N', 'oral_fluid', $client_id, $date);
              supportive_care('Posture', 'SP', 'posture', $client_id, $date);
              ?>
            </tbody>
          </table>
        </div>
        <div class="col-3">
          <table class="table table-bordered border border-dark antenatal-table">
            <tbody>
              <?php function supportive_care_sec()
              { ?>
                <tr>
                  <td class="text-center"> : </td>
                  <td class="text-center"> : </td>
                  <td class="text-center"> : </td>
                </tr>
              <?php
=======
                            <tr>
                                <td><?= $name ?></td>
                                <td><?= $initial ?></td>
                                <td><?php echo getsupportivecare($column, $client_id, $date) ?></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>
                            <?php
              }
              supportive_care('Pain relief', 'N', 'weight', $client_id, $date);
              supportive_care('Oral fluid', 'N', 'gestity', $client_id, $date);
              supportive_care('Posture', 'SP', 'parity', $client_id, $date);
              ?>
                        </tbody>
                    </table>
                </div>
                <div class="col-3">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>
                            <?php function supportive_care_sec()
              { ?>
                            <tr>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                            </tr>
                            <?php
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
              }
              supportive_care_sec();
              supportive_care_sec();
              supportive_care_sec();
              supportive_care_sec();
              ?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="row">
        <div class="col-9">
          <table class="table table-bordered border border-dark antenatal-table">
            <tbody>
            <tbody>
              <tr>
                <td rowspan="6" style="width: 56px;"><span class="rotate-text">Baby</span></td>
                <td style="width: 139px;">Baseline FHR</td>
                <td style="width: 89px;">
                  <=110, ≥160 </td>
<<<<<<< HEAD
                <td><?php echo getbaby('baseline_fhr', $client_id, $date) ?></td>
=======
                <td><?php echo getbaby('cs_count', $client_id, $date) ?></td>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
              </tr>
              <?php
              function baby($name, $initial = '', $column, $client_id, $date)
              {

              ?>
<<<<<<< HEAD
                <tr>
                  <td><?= $name ?></td>
                  <td><?= $initial ?></td>
                  <td><?php echo getbaby($column, $client_id, $date) ?></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                </tr>
              <?php
              }

              // Example usage
              baby('FHR deceleration', 'L', 'fhr_accdec', $client_id, $date);
              baby('Amniotic fluid', 'M+++, B', 'amniotic_fluid', $client_id, $date);
              baby('Fetal position', 'P, T', 'fetal_position', $client_id, $date);
              baby('Caput', '+++', 'caput', $client_id, $date);
              baby('Moulding', '+++', 'moulding', $client_id, $date);
              ?>
            </tbody>
          </table>
        </div>
        <div class="col-3">
          <table class="table table-bordered border border-dark antenatal-table">
            <tbody>
              <?php function baby_sec()
              { ?>
                <tr>
                  <td class="text-center"> : </td>
                  <td class="text-center"> : </td>
                  <td class="text-center"> : </td>

                </tr>
              <?php
=======
                            <tr>
                                <td><?= $name ?></td>
                                <td><?= $initial ?></td>
                                <td><?php echo getbaby($column, $client_id, $date) ?></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>
                            <?php
              }

              // Example usage
              baby('FHR deceleration', 'L', 'cs_count', $client_id, $date);
              baby('Amniotic fluid', 'M+++, B', 'prolonged_labour', $client_id, $date);
              baby('Fetal position', 'P, T', 'pregnancy_term', $client_id, $date);
              baby('Caput', '+++', 'provider', $client_id, $date);
              baby('Moulding', '+++', 'complications', $client_id, $date);
              ?>
                        </tbody>
                    </table>
                </div>
                <div class="col-3">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>
                            <?php function baby_sec()
              { ?>
                            <tr>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>

                            </tr>
                            <?php
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
              }
              baby_sec();
              baby_sec();
              baby_sec();
              baby_sec();
              baby_sec();
              baby_sec();
              ?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="row">
        <div class="col-9">
          <table class="table table-bordered border border-dark antenatal-table">
            <tbody>
            <tbody>
              <tr>
                <td rowspan="8" style="width: 56px;"><span class="rotate-text">Women</span></td>
                <td style="width: 139px;">Pulse</td>
                <td style="width: 89px;">
                  <60, ≥120 </td>
<<<<<<< HEAD
                <td><?php echo getwomen('pulse', $client_id, $date); ?></td>
=======
                <td></td>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
              </tr>
<<<<<<< HEAD
              <?php
              function women($name, $column, $client_id, $date, $initial = '')
=======
              <?php function women($name, $initial = '')
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
              { ?>
                <tr>
                  <td><?= $name ?></td>
                  <td><?= $initial ?></td>
<<<<<<< HEAD
                  <td><?php echo getwomen($column, $client_id, $date); ?></td>
=======
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
<<<<<<< HEAD
                </tr>
              <?php }

              women('Respirations', 'respirations', $client_id, $date);
              women('Oral fluid', 'oral_fluid', $client_id, $date);
              women('Systolic BP', 'systolic_bp', $client_id, $date);
              women('Diastolic BP', 'diastolic_bp', $client_id, $date);
              women('Temperature ºC', 'temperature', $client_id, $date);
              women('Urine', 'urine_findings', $client_id, $date);
              women('Urine volume', 'urine_volume', $client_id, $date);
              ?>
            </tbody>
          </table>
        </div>
        <div class="col-3">
          <table class="table table-bordered border border-dark antenatal-table">
            <tbody>
              <?php function women_sec()
              { ?>
                <tr>
                  <td class="text-center"> : </td>
                  <td class="text-center"> : </td>
                  <td class="text-center"> : </td>
                </tr>
              <?php
              }
=======
                  <td></td>
                </tr>
              <?php
              }
              women('Respirations', '<12, ≥20');
              women('Oral fluid', 'N');
              women('Systolic BP', '<80, ≥140');
              women('Diastolic BP', '≥90');
              women('Temperature ºC', '<35.0,≥ 37.5');
              women('Urine', 'P++, A++');
              women('Urine volume', '<30 mL/hr');
              ?>
                        </tbody>
                    </table>
                </div>
                <div class="col-3">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>
                            <?php function women_sec()
              { ?>
                            <tr>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                            </tr>
                            <?php
              }
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
              women_sec();
              women_sec();
              women_sec();
              women_sec();
              women_sec();
              women_sec();
              women_sec();
              women_sec();
              ?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="row">
        <div class="col-9">
          <table class="table table-bordered border border-dark antenatal-table">
            <tbody>
            <tbody>
              <tr>
<<<<<<< HEAD
                <td rowspan="4" style="width:56px;"><span class="rotate-text">LABOUR PROGRESS</span></td>
                <td style="width:139px;">Contractions per 10 min</td>
                <td style="width:89px;">≤2, >5</td>
                <td><?php echo getlabourprogress('contractions_10min', $client_id, $date); ?></td>
=======
                <td rowspan="4" style="width: 56px;"><span class="rotate-text">LABOUR PROGRESS </span></td>
                <td style="width: 139px;">Contractions per 10 min</td>
                <td style="width: 89px;">≤2, >5</td>
                <td></td>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
              </tr>
<<<<<<< HEAD

              <?php
              function labour_progress($name, $column, $client_id, $date, $initial = '')
=======
              <?php function labour_one($name, $initial = '')
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
              { ?>
                <tr>
                  <td><?= $name ?></td>
                  <td><?= $initial ?></td>
<<<<<<< HEAD
                  <td><?php echo getlabourprogress($column, $client_id, $date); ?></td>
=======
                  <td></td>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                </tr>
<<<<<<< HEAD
              <?php }

              // Usage:
              labour_progress('Duration of contractions', 'contraction_duration', $client_id, $date, '<20, >60');
              ?>

=======
              <?php
              }
              labour_one('Duration of contractions ', '<20, >60');
              ?>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
            </tbody>
          </table>
        </div>
        <div class="col-3">
          <table class="table table-bordered border border-dark antenatal-table">
            <tbody>
<<<<<<< HEAD
              <?php function labour_progress_one()
              { ?>
                <tr>
                  <td class="text-center"> : </td>
                  <td class="text-center"> : </td>
                  <td class="text-center"> : </td>
                </tr>
              <?php
              }
              // labour_progress();
              // labour_progress();
              ?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="row">
        <div class="col-9">
          <table class="table table-bordered border border-dark antenatal-table">
            <tbody>
            <tbody>
              <tr>
                <td rowspan="6" style="width: 56px;"><span class="rotate-text">LABOUR PROGRESS</span></td>
                <td rowspan="6" style="width: 139px;"> <br> Cervix <br> [Plot X]</td>
                <td style="width: 89px;">10</td>
                <td style="width: 79px; background-color:#ccc;"></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
              </tr>
              <?php function labour_two($name, $initial = '')
              { ?>
                <tr>
                  <td><?= $name ?></td>
                  <td><?= $initial ?></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                </tr>
              <?php
=======
              <?php function labour_one_sec()
              { ?>
                            <tr>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                            </tr>
                            <?php
              }
              labour_one_sec();
              labour_one_sec();
              ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="row">
                <div class="col-9">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>
                        <tbody>
                            <tr>
                                <td rowspan="6" style="width: 56px;"><span class="rotate-text">LABOUR PROGRESS</span>
                                </td>
                                <td rowspan="6" style="width: 139px;"> <br> Cervix <br> [Plot X]</td>
                                <td style="width: 89px;">10</td>
                                <td style="width: 79px; background-color:#ccc;"></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>
                            <?php function labour_two($name, $initial = '')
              { ?>
                            <tr>
                                <td><?= $name ?></td>
                                <td><?= $initial ?></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>
                            <?php
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
              }
              labour_two('9', '≥ 2h');
              labour_two('8', '≥ 2.5h');
              labour_two('7', '≥ 3h');
              labour_two('6', '≥ 5h');
              labour_two('5', '≥ 6h');
              ?>
<<<<<<< HEAD
            </tbody>
          </table>
        </div>
        <div class="col-3">
          <table class="table table-bordered border border-dark antenatal-table">
            <tbody>
              <?php function labour_two_sec()
              { ?>
                <tr>
                  <td class="text-center"> : </td>
                  <td class="text-center"> : </td>
                  <td class="text-center"> : </td>
                </tr>
              <?php
=======
                        </tbody>
                    </table>
                </div>
                <div class="col-3">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>
                            <?php function labour_two_sec()
              { ?>
                            <tr>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                            </tr>
                            <?php
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
              }
              labour_two_sec();

              ?>
<<<<<<< HEAD
            </tbody>
          </table>
          <p>In active first stage, plot ‘X’ to record cervical dilatation. Alert
            triggered when lag time for
            current cervical dilatation is
            exceeded with no progress. In
            second stage, insert ‘P’ to indicate
            when pushing begins.</p>
        </div>
      </div>
      <div class="row">
        <div class="col-9">
          <table class="table table-bordered border border-dark antenatal-table">
            <tbody>
            <tbody>
              <tr>
                <td rowspan="6" style="width: 56px;"><span class="rotate-text">LABOUR PROGRESS</span></td>
                <td rowspan="6" style="width: 139px;"> Descent <br> [Plot O]</td>
                <td style="width: 89px;">5</td>
                <td style="background-color: #ccc;"></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
              </tr>
              <?php function labour_third($name, $initial = '')
              { ?>
                <tr>
                  <td><?= $name ?></td>
                  <td style="background-color: #ccc;"><?= $initial ?></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                </tr>
              <?php
=======
                        </tbody>
                    </table>
                    <p>In active first stage, plot ‘X’ to record cervical dilatation. Alert
                        triggered when lag time for
                        current cervical dilatation is
                        exceeded with no progress. In
                        second stage, insert ‘P’ to indicate
                        when pushing begins.</p>
                </div>
            </div>
            <div class="row">
                <div class="col-9">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>
                        <tbody>
                            <tr>
                                <td rowspan="6" style="width: 56px;"><span class="rotate-text">LABOUR PROGRESS</span>
                                </td>
                                <td rowspan="6" style="width: 139px;"> Descent <br> [Plot O]</td>
                                <td style="width: 89px;">5</td>
                                <td style="background-color: #ccc;"></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>
                            <?php function labour_third($name, $initial = '')
              { ?>
                            <tr>
                                <td><?= $name ?></td>
                                <td style="background-color: #ccc;"><?= $initial ?></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>
                            <?php
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
              }
              labour_third('5', '');
              labour_third('4', '');
              labour_third('2', '');
              labour_third('1', '');
              labour_third('0', '');
              ?>
<<<<<<< HEAD
            </tbody>
          </table>
        </div>
        <div class="col-3">
          <table class="table table-bordered border border-dark antenatal-table">
            <tbody>
              <?php function labour_three_sec()
              { ?>
                <tr>
                  <td class="text-center"> : </td>
                  <td class="text-center"> : </td>
                  <td class="text-center"> : </td>
                  <td class="text-center"> : </td>
                </tr>
              <?php
=======
                        </tbody>
                    </table>
                </div>
                <div class="col-3">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>
                            <?php function labour_three_sec()
              { ?>
                            <tr>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                            </tr>
                            <?php
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
              }
              labour_three_sec();
              labour_three_sec();
              labour_three_sec();
              labour_three_sec();
              labour_three_sec();
              labour_three_sec();
              ?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="row">
        <div class="col-9">
          <table class="table table-bordered border border-dark antenatal-table">
            <tbody>
            <tbody>
              <tr>
                <td rowspan="4" style="width: 56px;"><span class="rotate-text">MEDICATION</span></td>
                <td style="width: 139px;">Oxytocin (U/L, drops/min)</td>
                <td style="width: 89px;"></td>
<<<<<<< HEAD
                <td><?php echo getmedication('oxytocin', $client_id, $date); ?></td>
=======
                <td></td>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
              </tr>
<<<<<<< HEAD
              <?php
              function medicament($name, $column, $client_id, $date, $initial = '')
=======
              <?php function medicament($name, $initial = '')
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
              { ?>
                <tr>
                  <td><?= $name ?></td>
                  <td><?= $initial ?></td>
<<<<<<< HEAD
                  <td><?php echo getmedication($column, $client_id, $date); ?></td>
=======
                  <td></td>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                </tr>
<<<<<<< HEAD
              <?php }
              // Example usage
              medicament('Medicine', 'medicine', $client_id, $date);
              medicament('IV Fluids', 'iv_fluids', $client_id, $date);
              ?>
            </tbody>
          </table>
        </div>
        <div class="col-3">
          <table class="table table-bordered border border-dark antenatal-table">
            <tbody>
              <?php function medicament_sec()
=======
              <?php
              }
              medicament('Medicine', '');
              medicament('IV fluids', '');

              ?>
                        </tbody>
                    </table>
                </div>
                <div class="col-3">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>
                            <?php function medicament_sec()
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
              { ?>
                <tr>
                  <td class="text-center"> : </td>
                  <td class="text-center"> : </td>
                  <td class="text-center"> : </td>
                </tr>
<<<<<<< HEAD
                <!-- <?php
                    }
                    // supportive_care_sec();
                    // supportive_care_sec();
                    // supportive_care_sec();

                      ?> -->
=======
              <?php
              }
              supportive_care_sec();
              supportive_care_sec();
              supportive_care_sec();

              ?>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
            </tbody>
          </table>
        </div>
      </div>
      <div class="row">
        <div class="col-9">
          <table class="table table-bordered border border-dark antenatal-table">
            <tbody>
            <tbody>
              <tr>
                <td rowspan="4" style="width: 56px;"><span class="rotate-text"> SHARED DECISION-MAKING</span></td>
                <td style="width: 139px;">ASSESSMENT</td>
                <td style="width: 89px;"></td>
<<<<<<< HEAD
                <td><?php echo getshareddecision('assessment', $client_id, $date); ?></td>
=======
                <td></td>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
              </tr>
<<<<<<< HEAD
              <?php
              function shared_decision($name, $column, $client_id, $date, $initial = '')
=======
              <?php function shared_decision($name, $initial = '')
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
              { ?>
                <tr>
                  <td><?= $name ?></td>
                  <td><?= $initial ?></td>
<<<<<<< HEAD
                  <td><?php echo getshareddecision($column, $client_id, $date); ?></td>
=======
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
<<<<<<< HEAD
                </tr>
              <?php }
              // Example usage
              shared_decision('Plan', 'plan', $client_id, $date);
              shared_decision('Notes', 'notes', $client_id, $date);

              ?>
            </tbody>
          </table>
        </div>
        <div class="col-3">
          <table class="table table-bordered border border-dark antenatal-table">
            <tbody>
              <?php function shared_decision_sec()
              { ?>
                <tr>
                  <td class="text-center"> : </td>
                  <td class="text-center"> : </td>
                  <td class="text-center"> : </td>
                </tr>
              <?php
              }
=======
                  <td></td>
                </tr>
              <?php
              }
              shared_decision('PLAN', '');
              shared_decision('INITIALS', '');

              ?>
                        </tbody>
                    </table>
                </div>
                <div class="col-3">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>
                            <?php function shared_decision_sec()
              { ?>
                            <tr>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                            </tr>
                            <?php
              }
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
              supportive_care_sec();
              supportive_care_sec();
              supportive_care_sec();
              ?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="row">
        <div class="col-12">
          <div class="d-flex">
            <div class="p-3" style="width: 65%; border:3px solid #000;">
              <div class="row ml-3">
                <div class="col-4 border-0 h5" style="border:3px solid #000;">Labour Summary</div>
<<<<<<< HEAD
                <div class="col-3 border-0" style="border:3px solid #000;"> Date: <?php getdates('labour_date', $client_id, $date) ?>
                  &nbsp; &nbsp;Time: <?php gettime('labour_time', $client_id, $date) ?> <br> </div>
=======
                <div class="col-3 border-0" style="border:3px solid #000;"> Date: __/___ /__ Time: <br> </div>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                <div class="col-4 border-0" style="border:3px solid #000;"></div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0 h6" style="border:3px solid #000;">Mode of childbirth:</div>
<<<<<<< HEAD
                <div class="col-3 border-0 " style="border:3px solid #000;">Spontaneous vaginal birth<?php getnewborn_option('mode_childbirth', '1', $client_id, $date); ?></div>
                <div class="col-2  border-0 " style="border:3px solid #000;">Cesarean birth <?php getnewborn_option('mode_childbirth', '2', $client_id, $date); ?></div>
                <div class="col-3 border-0 " style="border:3px solid #000;">Vacuum-assisted birth <?php getnewborn_option('mode_childbirth', '3', $client_id, $date); ?></div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0 h6" style="border:3px solid #000; ">Conducted by</div>
                <!-- <div class="col-3 border-0" style="border:3px solid #000;">_________________________________________
                </div> -->
                <div class="col-4 border-0" style="border:3px solid #000;">
                  Obstetrician <?php getnewborn_option('conducted_by', 'Obstetrician', $client_id, $date) ?>
                  / Midwife <?php getnewborn_option('conducted_by', 'Midwife', $client_id, $date) ?>
                  /Nurse <?php getnewborn_option('conducted_by', 'Nurse', $client_id, $date) ?>
                  /Other<?php getnewborn_option('conducted_by', 'Other', $client_id, $date) ?>
                </div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0 h6" style="border:3px solid #000;">Uterotonics for AMTSL:</div>
                <div class="col-3 border-0" style="border:3px solid #000;">
                  oxytocin <?php getnewborn_option('uterotonics', 'oxytocin', $client_id, $date) ?>
                  /misoprostol <?php getnewborn_option('uterotonics', 'misoprostol', $client_id, $date) ?>
                  /carbetocin <?php getnewborn_option('uterotonics', 'carbetocin', $client_id, $date) ?>
                </div>
                &nbsp;&nbsp;<div class="col-2 border-0" style="border:3px solid #000;">Dose:<?php getinput('dose', $client_id, $date) ?></div>
                <div class="col-3 border-0" style="border:3px solid #000;">Time of administration: <?php gettime('administration_time', $client_id, $date) ?></div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Placenta delivery:</div>
                <div class="col-2 border-0" style="border:3px solid #000;"> Time: <?php gettime('placenta_time', $client_id, $date) ?></div>
                <div class="col-3 border-0" style="border:3px solid #000;">
                  Spontaneous <?php getnewborn_option('placenta_mode', 'Spontaneous', $client_id, $date); ?>
                  Manual removal <?php getnewborn_option('placenta_mode', 'Manual_removal', $client_id, $date); ?>
                </div>
                <div class="col-3 border-0" style="border:3px solid #000;">
                  Complete <?php getnewborn_option('placenta_complete', 'complete', $client_id, $date); ?>
                  Incomplete <?php getnewborn_option('placenta_complete', 'incomplete', $client_id, $date); ?>
                </div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Fundus of uterus firmly contracted:</div>
                <div class="col-3 border-0" style="border:3px solid #000;"> Yes <?php getnewborn_option('fundus_contracted', 'Y', $client_id, $date); ?> </div>
                <div class="col-4 border-0" style="border:3px solid #000;">No <?php getnewborn_option('fundus_contracted', 'N', $client_id, $date); ?> </div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Blood loss:</div>
                <div class="col-3 border-0" style="border:3px solid #000;"> <?php getinput('blood_loss_ml', $client_id, $date) ?>mL</div>

              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Perineum:</div>
                <div class="col-3 border-0" style="border:3px solid #000;">
                  Intact <?php getnewborn_option('perineum', 'In', $client_id, $date); ?>
                  1st degree <?php getnewborn_option('perineum', '1st', $client_id, $date); ?>
                  2nd degree<?php getnewborn_option('perineum', '2nd', $client_id, $date); ?></div>
                <div class="col-4 border-0" style="border:3px solid #000;">
                  3rd degree <?php getnewborn_option('perineum', '3rd', $client_id, $date); ?>
                  4th degree <?php getnewborn_option('perineum', '4th', $client_id, $date); ?>
                  Episiotomy <?php getnewborn_option('perineum', 'Ep', $client_id, $date); ?>
                </div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Repaired by:
                  <?php getinput('repaired_by', $client_id, $date) ?></div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Complications:</div>
                <div class="col-3 border-0" style="border:3px solid #000;">
                  Tight cord <?php getnewborn_option('complications', '1', $client_id, $date); ?>
                  Nuchal cord<?php getnewborn_option('complications', '2', $client_id, $date); ?></div>
                <div class="col-4 border-0" style="border:3px solid #000;">
                  Shoulder dystocia <?php getnewborn_option('complications', '3', $client_id, $date); ?>
                  Other <?php getnewborn_option('complications', '4', $client_id, $date); ?></div>
                <br>


              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">PPH diagnosis:
                  <?php getinput('pph_present', $client_id, $date) ?>
                </div>
                <div class="col-3 border-0" style="border:3px solid #000;">
                  Date: <?php getdates('pph_date', $client_id, $date) ?> </div>
                <div class="col-4 border-0" style="border:3px solid #000;">
                  Time: <?php gettime('pph_time', $client_id, $date) ?></div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Diagnosis based on: Clinical judgement</div>
                <div class="col-3 border-0" style="border:3px solid #000;">
                  300 mL blood loss + warning signs <?php getnewborn_option('pph_blood_loss_ml', '300', $client_id, $date); ?></div>
                <div class="col-4 border-0" style="border:3px solid #000;">
                  500 mL blood loss <?php getnewborn_option('pph_blood_loss_ml', '500', $client_id, $date); ?></div>
=======
                <div class="col-3 border-0 " style="border:3px solid #000;">Spontaneous vaginal birth </div>
                <div class="col-2  border-0 " style="border:3px solid #000;">☐Cesarean birth</div>
                <div class="col-3 border-0 " style="border:3px solid #000;">☐Vacuum-assisted birth</div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0 h6" style="border:3px solid #000; ">Conducted by</div>
                <div class="col-3 border-0" style="border:3px solid #000;">_________________________________________</div>
                <div class="col-4 border-0" style="border:3px solid #000;">Obstetrician / Midwife/ Nurse /Other</div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0 h6" style="border:3px solid #000;">Uterotonics for AMTSL:</div>
                <div class="col-3 border-0" style="border:3px solid #000;">oxytocin / misoprostol / carbetocin</div>
                <div class="col-2 border-0" style="border:3px solid #000;">Dose: _______</div>
                <div class="col-3 border-0" style="border:3px solid #000;">Time of administration: ___:___ </div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Placenta delivery:</div>
                <div class="col-2 border-0" style="border:3px solid #000;"> Time:___:___</div>
                <div class="col-3 border-0" style="border:3px solid #000;">Spontaneous ☐ Manual removal ☐</div>
                <div class="col-3 border-0" style="border:3px solid #000;">Complete ☐ Incomplete ☐</div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Fundus of uterus firmly contracted:</div>
                <div class="col-3 border-0" style="border:3px solid #000;"> Yes ☐ </div>
                <div class="col-4 border-0" style="border:3px solid #000;">No ☐ </div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Blood loss:</div>
                <div class="col-3 border-0" style="border:3px solid #000;"> _______________</div>
                <div class="col-4 border-0" style="border:3px solid #000;">mL </div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Perineum:</div>
                <div class="col-3 border-0" style="border:3px solid #000;"> Intact ☐ 1st degree ☐ 2nd degree</div>
                <div class="col-4 border-0" style="border:3px solid #000;">☐ 3rd degree ☐ 4th degree ☐ Episiotomy ☐</div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Repaired by: _____________________</div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Complications:</div>
                <div class="col-3 border-0" style="border:3px solid #000;">Tight cord ☐ Nuchal cord</div>
                <div class="col-4 border-0" style="border:3px solid #000;"> ☐ Shoulder dystocia ☐ Other ☐</div>
                <div class="col-4 border-0" style="border:3px solid #000;">_____________________________________________________________________</div>
                <div class="col-4 border-0" style="border:3px solid #000;">_____________________________________________________________________</div>

              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">PPH diagnosis:</div>
                <div class="col-3 border-0" style="border:3px solid #000;">Date: __/___ </div>
                <div class="col-4 border-0" style="border:3px solid #000;">Time:___:___</div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Diagnosis based on: Clinical judgement</div>
                <div class="col-3 border-0" style="border:3px solid #000;">☐ 300 mL blood loss + warning signs </div>
                <div class="col-4 border-0" style="border:3px solid #000;"> ☐ 500 mL blood loss ☐</div>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
              </div>
            </div>
            <div class="p-3" style="width: 35%; border:3px solid #000;">
              <div class="row ml-3">
                <div class="col-4 border-0 h6" style="border:3px solid #000;">NEWBORN </div>
<<<<<<< HEAD
                <div class="col-3 border-0" style="border:3px solid #000;">LMP <?php getdates('lmp_date', $client_id, $date) ?></div>
                <div class="col-4 border-0" style="border:3px solid #000;">GA: <?php getinput('ga_weeks', $client_id, $date) ?></div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">
                  Born alive <?php getnewborn_option('newborn_outcome', '1', $client_id, $date); ?></div>
                <div class="col-3 border-0" style="border:3px solid #000;">
                  Stillbirth <?php getnewborn_option('newborn_outcome', '2', $client_id, $date); ?></div>
                <div class="col-4 border-0" style="border:3px solid #000;">
                  Died before 24 hrs <?php getnewborn_option('newborn_outcome', '3', $client_id, $date); ?></div>
              </div>
              <div class="row ml-3">
                <div class="col-6 border-0" style="border:3px solid #000;">
                  Time the umbilical cord was cut:
                  <?php gettime('cord_cut_time', $client_id, $date) ?></div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">APGAR: 1 min
                  <?php getnewborn_option('apgar_1min', '1', $client_id, $date); ?></div>
                <div class="col-3 border-0" style="border:3px solid #000;"> 5 min
                  <?php getnewborn_option('apgar_5min', '1', $client_id, $date); ?></div>
                <div class="col-4 border-0" style="border:3px solid #000;">10 min
                  <?php getnewborn_option('apgar_10min', '1', $client_id, $date); ?></div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Resuscitation:
                  None <?php getnewborn_option('resuscitation', 'none', $client_id, $date); ?>
                </div>
                <div class="col-3 border-0" style="border:3px solid #000;">
                  Stimulation <?php getnewborn_option('resuscitation', 'stimulation', $client_id, $date); ?>
                </div>
                <div class="col-4 border-0" style="border:3px solid #000;">
                  Bag&mask <?php getnewborn_option('resuscitation', 'bag&mask', $client_id, $date); ?>
                </div>
              </div>
              <div class="row ml-3 ">
                <div class="col-3 border-0" style="border:3px solid #000;">Gender</div>
                <div class="col-4 border-0" style="border:3px solid #000;">
                  Male <?php getnewborn_option('gender', 'Male', $client_id, $date); ?>
                  Female <?php getnewborn_option('gender', 'Female', $client_id, $date); ?>
                </div>
                <div class="col-4 border-0" style="border:3px solid #000;">Weight:
                  <?php getinput('weight_kg', $client_id, $date) ?></div>
              </div>
              <div class="row ml-3">
                <div class="col-7 border-0" style="border:3px solid #000;">Skin to skin initiated immediately for at least 1 hr</div>
                <div class="col-3 border-0" style="border:3px solid #000;">
                  Yes <?php getnewborn_option('skin_to_skin', 'Y', $client_id, $date); ?>
                  No <?php getnewborn_option('skin_to_skin', 'N', $client_id, $date); ?></div>
                <!-- <div class="col-2 border-0" style="border:3px solid #000;">
                </div> -->
              </div>
              <div class="row ml-3">
                <div class="col-7 border-0" style="border:3px solid #000;">Breastfeeding initiated within the first
                  hour:</div>
                <div class="col-3 border-0" style="border:3px solid #000;">
                  Yes <?php getnewborn_option('bf_within_1h', 'Y', $client_id, $date); ?>
                  No <?php getnewborn_option('bf_within_1h', 'N', $client_id, $date); ?>
                </div>
              </div>
              <div class="row ml-3">
                <div class="col-7 border-0" style="border:3px solid #000;">Congenital malformation(s):</div>
                <div class="col-3 border-0" style="border:3px solid #000;">
                  Yes <?php getnewborn_option('congenital_malformations', 'Y', $client_id, $date); ?>
                  No <?php getnewborn_option('congenital_malformations', 'N', $client_id, $date); ?>
                </div>
=======
                <div class="col-3 border-0" style="border:3px solid #000;">LMP</div>
                <div class="col-4 border-0" style="border:3px solid #000;">GA:</div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Born alive <?php getnewborn_option('newborn_status', 1, $client_id, $date); ?> </div>
                <div class="col-3 border-0" style="border:3px solid #000;">Stillbirth <?php getnewborn_option('newborn_status', 2, $client_id, $date); ?> </div>
                <div class="col-4 border-0" style="border:3px solid #000;"> Died before 24 hrs <?php getnewborn_option('newborn_status', 3, $client_id, $date); ?></div>
              </div>
              <div class="row ml-3">
                <div class="col-5 border-0" style="border:3px solid #000;">Time the umbilical cord was cut:</div>


              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">APGAR: 1 min <?php getinput('apgar1', $client_id, $date) ?></div>
                <div class="col-3 border-0" style="border:3px solid #000;"> 5 min <?php getinput('apgar5', $client_id, $date) ?></div>
                <div class="col-4 border-0" style="border:3px solid #000;">10 min <?php getinput('apgar10', $client_id, $date) ?> </div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Resuscitation: None <?php getnewborn_option('resuscitated', 'none', $client_id, $date); ?> </div>
                <div class="col-3 border-0" style="border:3px solid #000;"> Stimulation <?php getnewborn_option('resuscitated', 'stimulation', $client_id, $date); ?></div>
                <div class="col-4 border-0" style="border:3px solid #000;">Bag&mask <?php getnewborn_option('resuscitated', 'bag&mask', $client_id, $date); ?></div>
              </div>
              <div class="row ml-3 ">
                <div class="col-4 border-0" style="border:3px solid #000;">Gender</div>
                <div class="col-3 border-0" style="border:3px solid #000;">Male <?php getnewborn_option('newborn_sex', 'M', $client_id, $date); ?> Female <?php getnewborn_option('newborn_sex', 'F', $client_id, $date); ?></div>
                <div class="col-4 border-0" style="border:3px solid #000;">Weight: <?php getinput('birth_weight', $client_id, $date) ?></div>
              </div>
              <div class="row ml-3">
                <div class="col-6 border-0" style="border:3px solid #000;">Skin to skin initiated immediately for at least 1 hr</div>
                <div class="col-2 border-0" style="border:3px solid #000;">Yes <?php getnewborn_option('skin_to_skin', 'Y', $client_id, $date); ?></div>
                <div class="col-2 border-0" style="border:3px solid #000;">No <?php getnewborn_option('skin_to_skin', 'N', $client_id, $date); ?></div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Breastfeeding initiated within the first hour:</div>
                <div class="col-3 border-0" style="border:3px solid #000;">Yes <?php getnewborn_option('breastfed_within_hour', 'Y', $client_id, $date); ?></div>
                <div class="col-4 border-0" style="border:3px solid #000;">No <?php getnewborn_option('breastfed_within_hour', 'N', $client_id, $date); ?></div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Congenital malformation(s):</div>
                <div class="col-3 border-0" style="border:3px solid #000;"> Yes <?php getnewborn_option('congenital_malformations', 'Y', $client_id, $date); ?> </div>
                <div class="col-4 border-0" style="border:3px solid #000;"> No<?php getnewborn_option('congenital_malformations', 'N', $client_id, $date); ?></div>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">BCG : __/__ Polio: __/_</div>
                <div class="col-3 border-0" style="border:3px solid #000;"> Hep B: __/__ Eye care: __/__ </div>
                <div class="col-3 border-0" style="border:3px solid #000;">Vitamin K: __/__</div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Treatments:</div>
                <div class="col-4 border-0" style="border:3px solid #000;">____________________________</div>
                <div class="col-4 border-0" style="border:3px solid #000;">____________________________</div>
              </div>
            </div>
          </div>
          <div class="d-flex">
            <div style="width: 65%; border:3px solid #000;">
              <div class="p-3" style="width: 100%; border:1px solid #000;">
                <div class="row ml-3">
<<<<<<< HEAD
                  <div class="col-4 border-0 h6" style="border:3px solid #000;">PPH diagnosis:
                    <?php getinput('pph_management', $client_id, $date) ?> </div>
                  <div class="col-3 border-0" style="border:3px solid #000;">Date:
                    <?php getdates('pph_date', $client_id, $date) ?></div>
                  <div class="col-4 border-0" style="border:3px solid #000;">Time:
                    <?php gettime('pph_time', $client_id, $date) ?> </div>
=======
                  <div class="col-4 border-0 h6" style="border:3px solid #000;">PPH diagnosis: </div>
                  <div class="col-3 border-0" style="border:3px solid #000;">Date: __/__ </div>
                  <div class="col-4 border-0" style="border:3px solid #000;">Time: __/__ </div>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                </div>
                <div class="row ml-3">
                  <div class="row ml-3">
                    <div class="col-12 border-0 mt-2" style="border:3px solid #000;">
                      <table class="table table-bordered border border-dark antenatal-table">
                        <thead>
                          <tr>
                            <td class="text-center"> Bleeding and its causes </td>
                            <td class="text-center"> Uterine atony ☐ </td>
                            <td class="text-center"> Retained Placenta ☐ </td>
                            <td class="text-center"> Tear ☐ </td>
                            <td class="text-center"> Blood clotting disorder ☐ </td>
                          </tr>
                        </thead>
                        <tbody>
                          <tr>
                            <td>
                              <b>Interventions for all cases:</b><br>
<<<<<<< HEAD
                              Uterine massage <?php getnewborn_option('uterine_massage', '1', $client_id, $date); ?><br>
                              IV access <?php getnewborn_option('iv_access', '1', $client_id, $date); ?><br>
                              10 IU oxytocin/500 mL <?php getnewborn_option('oxytocin_10iu_500ml', '1', $client_id, $date); ?><br>
                              20 IU oxytocin/1L <?php getnewborn_option('oxytocin_20iu_1l', '1', $client_id, $date); ?><br>
                              TXA 1g IV (1st dose IF < 3h since childbirth) <?php getnewborn_option('txa_1g_iv', '1', $client_id, $date); ?><br></td>
                            <td>
                              1. Massage ☐<br>
                              2. Uterotonics <?php getnewborn_option('uterotonics_atony', '1', $client_id, $date); ?><br>
                              3. IV fluids <?php getnewborn_option('iv_fluids_atony', '1', $client_id, $date); ?><br>
                              4. Bimanual compression <?php getnewborn_option('bimanual_compression', '1', $client_id, $date); ?><br>
                              5. Aortic compression <?php getnewborn_option('aortic_compression', '1', $client_id, $date); ?><br>
                              6. UBT <?php getnewborn_option('ubt', '1', $client_id, $date); ?><br>
                              7. Others <?php getnewborn_option('others', '1', $client_id, $date); ?><br>
                              8. Surgery <?php getnewborn_option('surgery', '1', $client_id, $date); ?>
                            </td>
                            <td>
                              1. Manual removal <?php getnewborn_option('manual_removal', '1', $client_id, $date); ?><br>
                              2. Surgical removal <?php getnewborn_option('surgical_removal', '1', $client_id, $date); ?>
                            </td>
                            <td style="text-align:start;">
                              1. Repair <?php getnewborn_option('repair', '1', $client_id, $date); ?></td>
                            <td>Blood transfusion <?php getnewborn_option('blood_transfusion', '1', $client_id, $date); ?></td>
                          </tr>
                        </tbody>
                      </table>
                    </div>
                  </div>
=======
                              Uterine massage ☐<br>
                              IV access ☐<br>
                              10 IU oxytocin/500 mL ☐<br>
                              20 IU oxytocin/1L ☐<br>
                              TXA 1g IV (1st dose IF < 3h since childbirth) ☐
                                </td>
                            <td>
                              1. Massage ☐<br>
                              2. Uterotonics ☐<br>
                              3. IV fluids ☐<br>
                              4. Bimanual compression ☐<br>
                              5. Aortic compression ☐<br>
                              6. UBT ☐<br>
                              7. Others ☐<br>
                              8. Surgery ☐
                            </td>
                            <td>
                              1. Manual removal ☐<br>
                              2. Surgical removal ☐
                            </td>
                            <td style="text-align:start;">1. Repair ☐</td>
                            <td>Blood transfusion ☐</td>
                          </tr>
                        </tbody>
                    </table>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                </div>
              </div>
              <div class="p-3" style="width: 100%; border:1px solid #000;">
                <div class="row ml-3">
<<<<<<< HEAD
                  <div class="col-6 border-0 h6" style="border:3px solid #000;">POST-PARTUM FOLLOW-UP FOR WOMAN</div>
=======
                  <h5>POST-PARTUM FOLLOW-UP FOR WOMAN</h5>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                </div>
                <div class="row ml-3">
                  <div class="col-12 border-0 mt-2" style="border:3px solid #000;">
                    <table class="table table-bordered border border-dark antenatal-table">
                      <thead>
                        <tr>
<<<<<<< HEAD

=======
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                          <td class="text-center">Date & Time</td>
                          <td class="text-center">Pulse</td>
                          <td class="text-center">T°</td>
                          <td class="text-center">BP</td>
                          <td class="text-center">Vaginal bleeding</td>
                          <td class="text-center">Uterine height & tone</td>
                          <td class="text-center">Observation & Treatment</td>
                          <td class="text-center">Provider Name & Signature</td>
                        </tr>
                      </thead>
                      <tbody>
                        <?php function post_partum_followup()
                        { ?>
                          <tr>
<<<<<<< HEAD
                            <td style="height: 23px;"></td>
=======
                            <td style="height: 24px;"></td>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                          </tr>
                        <?php
                        }
                        post_partum_followup();
                        post_partum_followup();
                        post_partum_followup();
                        post_partum_followup();
                        post_partum_followup();
                        post_partum_followup();
                        post_partum_followup();
                        post_partum_followup();
                        post_partum_followup();
                        post_partum_followup();
                        post_partum_followup();
                        post_partum_followup();

                        ?>
                      </tbody>
                    </table>
                  </div>
                </div>
                <div class="row ml-3">
                  <div class="col-4 border-0 h6" style="border:3px solid #000;">Counselled on:</div>
<<<<<<< HEAD
                  <div class="col-4 border-0" style="border:3px solid #000;">☐ Return to fertility, birth spacing and
                    PPFP</div>
=======
                  <div class="col-4 border-0" style="border:3px solid #000;">☐ Return to fertility, birth spacing and PPFP</div>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                  <div class="col-4 border-0" style="border:3px solid #000;">☐ Follow-up visits</div>
                </div>
                <div class="row ml-3">
                  <div class="col-4 border-0" style="border:3px solid #000;">☐ Postpartum care and hygiene</div>
<<<<<<< HEAD
                  <div class="col-4 border-0" style="border:3px solid #000;">☐ Resumption of sexual activity, safer sex
                  </div>
=======
                  <div class="col-4 border-0" style="border:3px solid #000;">☐ Resumption of sexual activity, safer sex</div>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                  <div class="col-4 border-0" style="border:3px solid #000;">☐ __________________</div>
                </div>
                <div class="row ml-3">
                  <div class="col-4 border-0" style="border:3px solid #000;">☐ Nutrition</div>
                  <div class="col-4 border-0" style="border:3px solid #000;">☐ Lochia and involution</div>
                  <div class="col-4 border-0" style="border:3px solid #000;">☐ __________________</div>
                </div>
                <div class="row ml-3">
                  <div class="col-4 border-0" style="border:3px solid #000;">☐ Rest, help with care in the home</div>
<<<<<<< HEAD
                  <div class="col-4 border-0" style="border:3px solid #000;">☐ Danger signs, emergency preparedness
                  </div>
=======
                  <div class="col-4 border-0" style="border:3px solid #000;">☐ Danger signs, emergency preparedness</div>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                  <div class="col-4 border-0" style="border:3px solid #000;">☐ __________________</div>
                </div>
                <div class="row ml-3">
                  <div class="col-4 border-0 h6" style="border:3px solid #000;">First PNC within 24 hrs: </div>
                  <div class="col-4 border-0" style="border:3px solid #000;">Visit time (woman):__________________</div>
                  <div class="col-4 border-0" style="border:3px solid #000;">☐ __________________</div>
                </div>
              </div>
              <div class="p-3" style="width: 100%; border:1px solid #000;">
                <div class="row ml-3">
                  <div class="col-12 border-0 mt-2" style="border:3px solid #000;">
                    <h5>POST-NATAL FOLLOW-UP FOR NEWBORN</h5>
                    <table class="table table-bordered border border-dark antenatal-table">
                      <thead>
                        <tr>
<<<<<<< HEAD

=======
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                          <td class="text-center">Date & Time</td>
                          <td class="text-center">HR</td>
                          <td class="text-center">T°</td>
                          <td class="text-center">Respiration </td>
                          <td class="text-center">Umbilicus</td>
                          <td class="text-center">Breastfeeding</td>
                          <td class="text-center">Observation &Treatment</td>
                          <td class="text-center">Provider Name & Signature</td>
                        </tr>
                      </thead>
                      <tbody>
<<<<<<< HEAD
                        <?php function post_natal1()
                        { ?>
                          <tr>
                            <td style="height: 23px;"></td>
=======
                        <?php function post_natal()
                        { ?>
                          <tr>
                            <td style="height: 25px;"></td>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                          </tr>
                        <?php
                        }
<<<<<<< HEAD
                        post_natal1();
                        post_natal1();
                        post_natal1();
                        post_natal1();
                        post_natal1();
                        post_natal1();
                        post_natal1();
                        post_natal1();
                        post_natal1();
                        post_natal1();
                        post_natal1();
=======
                        post_natal();
                        post_natal();
                        post_natal();
                        post_natal();
                        post_natal();
                        post_natal();
                        post_natal();
                        post_natal();
                        post_natal();
                        post_natal();
                        post_natal();

>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                        ?>
                      </tbody>
                    </table>
                  </div>
                  <div class="row ml-3">
<<<<<<< HEAD
                    <div class="col-4 border-0" style="border:3px solid #000;">Counselled on:</div>
                    <div class="col-3 border-0" style="border:3px solid #000;">☐ Exclusive, responsive breastfeeding
                    </div>
                    <div class="col-4 border-0" style="border:3px solid #000;">☐ Prevention of hypo- and hyperthermia
                    </div>
                    <div class="col-4 border-0" style="border:3px solid #000;">☐ Danger signs, emergency
                      preparedness</div>
                  </div>
                  <div class="row ml-3">
                    <div class="col-4 border-0" style="border:3px solid #000;">☐ Hand washing, general hygiene </div>
                    <div class="col-3 border-0" style="border:3px solid #000;">☐ Supine sleeping</div>
                    <div class="col-4 border-0" style="border:3px solid #000;">☐ Follow-up visits</div>
                  </div>
                  <div class="row ml-3">
                    <div class="col-4 border-0" style="border:3px solid #000;">☐ Supine sleeping </div>

                    <div class="col-4 border-0" style="border:3px solid #000;">☐ Cord care </div>
                    <div class="col-3 border-0" style="border:3px solid #000;">☐ Whole body massage</div>
                    <div class="col-4 border-0" style="border:3px solid #000;">☐ __________________</div>
                  </div>
                  <div class="row ml-3">
                    <div class="col-4 border-0" style="border:3px solid #000;">☐ Rest, help with care in the home</div>
                    <div class="col-3 border-0" style="border:3px solid #000;">☐ Danger signs, emergency preparedness
                    </div>
=======
                    <div class="col-12 border-0 h6" style="border:3px solid #000;">Counselled on:</div>
                    <div class="col-4 border-0" style="border:3px solid #000;">☐ Exclusive, responsive breastfeeding</div>
                    <div class="col-4 border-0" style="border:3px solid #000;">☐ Prevention of hypo- and hyperthermia</div>
                    <div class="col-4 border-0" style="border:3px solid #000;">☐ Danger signs, emergency
                      preparedness</div>
                    </div>
                    <div class="row ml-3">
                      <div class="col-4 border-0" style="border:3px solid #000;">☐ Hand washing, general hygiene </div>
                      <div class="col-4 border-0" style="border:3px solid #000;">☐ Supine sleeping </div>
                      <div class="col-4 border-0" style="border:3px solid #000;">☐ Follow-up visits</div>
                    </div>
                    <div class="row ml-3">
                      <div class="col-4 border-0" style="border:3px solid #000;">☐ Cord care </div>                    
                      <div class="col-4 border-0" style="border:3px solid #000;">☐ Whole body massage</div>
                      <div class="col-4 border-0" style="border:3px solid #000;">☐ __________________</div>
                    </div>
                  <div class="row ml-3">
                    <div class="col-4 border-0" style="border:3px solid #000;">☐ Rest, help with care in the home</div>
                    <div class="col-4 border-0" style="border:3px solid #000;">☐ Danger signs, emergency preparedness</div>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
                    <div class="col-4 border-0" style="border:3px solid #000;">☐ __________________</div>
                  </div>
                  <div class="row ml-3">
                    <div class="col-4 border-0 h6" style="border:3px solid #000;">First PNC within 24 hrs: </div>
<<<<<<< HEAD
                    <div class="col-6 border-0" style="border:3px solid #000;">Visit time (baby):__________________
                    </div>
                  </div>
                </div>
              </div>
=======
                    <div class="col-4 border-0" style="border:3px solid #000;">Visit time (baby):__________________</div>
                    <div class="col-4 border-0" style="border:3px solid #000;">☐ __________________</div>
                  </div>
                </div>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
            </div>

            <div class="p-3" style="width: 35%; border:3px solid #000;">
              <div class="row ml-3">
                <div class="col-4 border-0 h6" style="border:3px solid #000; ">Discharge:</div>
<<<<<<< HEAD
                <div class="col-6 border-0" style="border:3px solid #000;">Date:
                  <?php getdates('discharge_date', $client_id, $date) ?> Time: <?php getdates('discharge_time', $client_id, $date) ?>
                </div>
              </div>
              < class="row ml-3">
                <div class="col-12 border-0 h6" style="border:3px solid #000;">Woman</div>
                <div class="col-12 border-0" style="border:3px solid #000;">HIV status: negative
                  <?php getnewborn_option('hiv_status_admission', 'N', $client_id, $date); ?>
                  / positive <?php getnewborn_option('hiv_status_admission', 'P', $client_id, $date); ?>
                  On <?php getdates('discharge_date', $client_id, $date) ?></div>

                <div class="col-12 border-0" style="border:3px solid #000;">Syphilis status: negative
                  <?php getnewborn_option('syphilis_status', 'N', $client_id, $date); ?>
                  / positive <?php getnewborn_option('syphilis_status', 'P', $client_id, $date); ?>
                  On <?php getdates('syphilis_status_date', $client_id, $date) ?></div>

                <div class="col-12 border-0" style="border:3px solid #000;">
                  Haemoglobin <?php getinput('hemoglobin', $client_id, $date) ?>g/dL
                  on <?php getdates('hemoglobin_date', $client_id, $date) ?></div>
                <div class="col-12 border-0" style="border:3px solid #000;">Presence of danger signs?
                  Yes <?php getnewborn_option('danger_signs', 'Y', $client_id, $date); ?>
                  ,No <?php getnewborn_option('danger_signs', 'N', $client_id, $date); ?>
                  If yes, list: <?php getinput('danger_signs_list', $client_id, $date) ?>
                </div>
                <div class="col-12 border-0" style="border:3px solid #000;">Under treatment for a complication?
                  Yes <?php getnewborn_option('under_treatment', 'Y', $client_id, $date); ?>
                  ,No <?php getnewborn_option('under_treatment', 'N', $client_id, $date); ?>
                  </div>
                  <div class="col-12 border-0" style="border:3px solid #000;">
                   If Yes ,Has her condition stabilized?
                  Yes <?php getnewborn_option('condition_stabilized', 'Y', $client_id, $date); ?>
                  ,No <?php getnewborn_option('condition_stabilized', 'N', $client_id, $date); ?>
                </div>
                <div class="col-12 border-0" style="border:3px solid #000;">
                  T°<?php getinput('temperature', $client_id, $date) ?>;
                  Pulse <?php getinput('pulse', $client_id, $date) ?>bpm;
                  Respirations <?php getinput('respirations', $client_id, $date) ?>bpm;
                  <div class="col-12 border-0" style="border:3px solid #000;">Conjunctival / palmar pallor:
                    Yes <?php getnewborn_option('pallor', 'Y', $client_id, $date); ?>
                    No <?php getnewborn_option('pallor', 'N', $client_id, $date); ?>
                  </div>
                  <div class="col-12 border-0" style="border:3px solid #000;">
                    Breasts:<?php getinput('breasts', $client_id, $date) ?>;</div>
                  <div class="col-12 border-0" style="border:3px solid #000;">Uterine
                    height:<?php getinput('uterine_height', $client_id, $date) ?>;</div>
                  <div class="col-12 border-0" style="border:3px solid #000;">Uterine tone:
                    <?php getinput('uterine_tone', $client_id, $date) ?>;</div>

                  <div class="col-12 border-0" style="border:3px solid #000;">Uterine tenderness?
                    Yes <?php getnewborn_option('uterine_tenderness', 'Y', $client_id, $date); ?>
                    No <?php getnewborn_option('uterine_tenderness', 'N', $client_id, $date); ?></div>
                  <div class="col-12 border-0" style="border:3px solid #000;">Voiding without difficulty?
                    Yes <?php getnewborn_option('voiding_difficulty', 'Y', $client_id, $date); ?>
                    No <?php getnewborn_option('voiding_difficulty', 'N', $client_id, $date); ?></div>
                  Urinary incontinence?
                  Yes <?php getnewborn_option('urinary_incontinence', 'Y', $client_id, $date); ?>
                  No <?php getnewborn_option('urinary_incontinence', 'N', $client_id, $date); ?>
                </div>
                <div class="col-12 border-0" style="border:3px solid #000;">Bowel function normal?
                  Yes <?php getnewborn_option('bowel_function', 'Y', $client_id, $date); ?>
                  No <?php getnewborn_option('bowel_function', 'N', $client_id, $date); ?>
                  &nbsp;.Fecal incontinence?
                  Yes <?php getnewborn_option('fecal_incontinence', 'Y', $client_id, $date); ?>
                  No <?php getnewborn_option('fecal_incontinence', 'N', $client_id, $date); ?>
                </div>

                <div class="col-12 border-0" style="border:3px solid #000;">
                  Perineum: <?php getinput('perineum_condition', $client_id, $date) ?>; </div>
                <div class="col-12 border-0" style="border:3px solid #000;">Lochia:
                  Colour <?php getinput('lochia_colour', $client_id, $date) ?>;
                  Odour <?php getinput('lochia_odour', $client_id, $date) ?>;
                  Amount <?php getinput('lochia_amount', $client_id, $date) ?></div>
                <div class="col-12 border-0" style="border:3px solid #000;">Caesarean incision/genital
                  tears: <?php getinput('genital_tears', $client_id, $date) ?></div>
                <div class="col-12 border-0 h6" style="border:3px solid #000;">Screening:</div>
                <div class="col-12 border-0" style="border:3px solid #000;">☐ Screened
                  negative <?php getnewborn_option('ppd_screening', 'N', $client_id, $date); ?> /
                  positive <?php getnewborn_option('ppd_screening', 'P', $client_id, $date); ?> for
                  postpartum depression and anxiety</div>
                <div class="col-12 border-0" style="border:3px solid #000;">☐ Woman bonding well with her baby?
                  Yes <?php getnewborn_option('bonding_with_baby', 'Y', $client_id, $date); ?>
                  No <?php getnewborn_option('bonding_with_baby', 'N', $client_id, $date); ?></div>

                <div class="col-12 border-0" style="border:3px solid #000;">☐ Screened
                  negative <?php getnewborn_option('substance_use', 'N', $client_id, $date); ?>/
                  positive <?php getnewborn_option('substance_use', 'P', $client_id, $date); ?> for
                  substance use</div>
                <div class="col-12 border-0" style="border:3px solid #000;">☐ Woman able and confident to care for
                  herself?
                  Yes <?php getnewborn_option('substance_use_confident', 'Y', $client_id, $date); ?>
                  No <?php getnewborn_option('substance_use_confident', 'N', $client_id, $date); ?></div>
                <div class="col-12 border-0" style="border:3px solid #000;">☐ Woman has a social network able to
                  assist her in the home?
                  Yes <?php getnewborn_option('social_network', 'Y', $client_id, $date); ?>
                  No <?php getnewborn_option('social_network', 'N', $client_id, $date); ?></div>
                <div class="col-12 border-0" style="border:3px solid #000;">☐ HIV catch-up
                  negative <?php getnewborn_option('hiv_catchup', 'negative', $client_id, $date); ?>/
                  positive <?php getnewborn_option('hiv_catchup', 'positive', $client_id, $date); ?></div>
                <div class="col-12 border-0" style="border:3px solid #000;">☐ RPR catch-up
                  negative <?php getnewborn_option('rpr_catchup', 'negative', $client_id, $date); ?>/
                  positive <?php getnewborn_option('rpr_catchup', 'positive', $client_id, $date); ?></div>
                <div class="col-12 border-0 h6" style="border:3px solid #000;">Prevention/Treatment/Referral:</div>
                <div class="col-12 border-0" style="border:3px solid #000;"> ☐ FP method received:
                  Yes <?php getnewborn_option('fp_method_received', 'Y', $client_id, $date); ?>
                  No <?php getnewborn_option('fp_method_received', 'N', $client_id, $date); ?>
                  Method: <?php getinput('fp_method', $client_id, $date) ?></div>

                <div class="col-12 border-0" style="border:3px solid #000;"> ☐ Iron/Folate <?php getinput('iron_folate', $client_id, $date) ?>
                  tablets <?php getinput('iron_folate', $client_id, $date) ?>x/day</div>
                <div class="col-11 border-0" style="border:3px solid #000;">Advice on:
                  <?php getnewborn_option('advice_local_cooling', 'Y', $client_id, $date); ?>Local cooling for perineal
                  <?php getnewborn_option('pain_relief', '1', $client_id, $date); ?>pain relief
                  <?php getnewborn_option('advice_oral_analgesia', 'Y', $client_id, $date); ?>Oral analgesia for </div>
                <div class="col-11 border-0" style="border:3px solid #000;">perineal pain relief
                  <?php getnewborn_option('advice_pharmacological_relief', 'Y', $client_id, $date); ?>Pharmacological
                  relief of pain due to uterine </div>
                <div class="col-11 border-0" style="border:3px solid #000;">cramping/involution
                  <?php getnewborn_option('advice_non_pharmacological_engorgement', 'Y', $client_id, $date); ?>Non-pharmacological
                  interventions to treat </div>
                <div class="col-11 border-0" style="border:3px solid #000;">postpartum breast engorgement
                  <?php getnewborn_option('advice_non_pharmacological_mastitis', 'Y', $client_id, $date); ?>Non-pharmacological interventions to </div>
                <div class="col-11 border-0" style="border:3px solid #000;">prevent postpartum mastitis
                  <?php getnewborn_option('advice_prevention_constipation', 'Y', $client_id, $date); ?>Prevention of postpartum constipation </div>
                <div class="col-11 border-0" style="border:3px solid #000;"> ☐
                  <?php getinput('advice_other_1', $client_id, $date) ?></div>
                <div class="col-11 border-0" style="border:3px solid #000;"> ☐
                  <?php getinput('advice_other_2', $client_id, $date) ?></div>
                <div class="col-11 border-0" style="border:3px solid #000;"> ☐
                  <?php getinput('advice_other_3', $client_id, $date) ?></div>
                <div class="col-12 border-0 h6" style="border:3px solid #000;">Baby</div>
                <div class="col-12 border-0" style="border:3px solid #000;">Presence of danger signs?
                  Yes <?php getnewborn_option('baby_danger_signs', 'Y', $client_id, $date); ?>
                  No <?php getnewborn_option('baby_danger_signs', 'N', $client_id, $date); ?>
                  If yes, list: <?php getinput('baby_danger_signs_list', $client_id, $date) ?>
                </div>
                <div class="col-12 border-0" style="border:3px solid #000;">
                  Under treatment for a complication?
                  Yes <?php getnewborn_option('baby_under_treatment', 'Y', $client_id, $date); ?>
                  No <?php getnewborn_option('baby_under_treatment', 'N', $client_id, $date); ?>
                  </div>
                  <div class="col-12 border-0" style="border:3px solid #000;">
                  If yes, has the condition stabilized?
                   Yes <?php getnewborn_option('baby_condition_stabilized', 'Y', $client_id, $date); ?>
                  No <?php getnewborn_option('baby_condition_stabilized', 'N', $client_id, $date); ?>
                </div>
                <div class="col-12 border-0" style="border:3px solid #000;">

                  medications? Yes <?php getnewborn_option('baby_medications', 'Y', $client_id, $date); ?>
                  No <?php getnewborn_option('baby_medications', 'N', $client_id, $date); ?>
                  </div>
                  <div class="col-12 border-0" style="border:3px solid #000;">
                  If yes, can medications be continued at home?
                  Yes <?php getnewborn_option('baby_medications_home', 'Y', $client_id, $date); ?>
                  No <?php getnewborn_option('baby_medications_home', 'N', $client_id, $date); ?>
                </div>
                <div class="col-12 border-0" style="border:3px solid #000;">T°<?php getinput('baby_temperature', $client_id, $date) ?></font>;
                  HR <?php getinput('baby_respirations', $client_id, $date) ?>bpm;
                  Respirations <?php getinput('baby_respirations', $client_id, $date) ?>bpm;
                  Weight:<?php getinput('baby_weight', $client_id, $date) ?>kg
                </div>

                <div class="col-12 border-0" style="border:3px solid #000;">Skin colour:
                  <?php getinput('baby_skin_colour', $client_id, $date) ?></div>
                <div class="col-12 border-0" style="border:3px solid #000;">Movement and tone:
                  <?php getinput('baby_movement_tone', $client_id, $date) ?></div>
                <div class="col-12 border-0" style="border:3px solid #000;">Cord appearance:
                  <?php getinput('baby_cord_appearance', $client_id, $date) ?></div>
                <div class="col-12 border-0" style="border:3px solid #000;">Any abnormalities?
                  Yes <?php getnewborn_option('baby_abnormalities', 'Y', $client_id, $date); ?>
                  No <?php getnewborn_option('baby_abnormalities', 'N', $client_id, $date); ?>
                  If yes, describe:<?php getinput('baby_abnormalities_desc', $client_id, $date) ?></div>
                <div class="col-12 border-0" style="border:3px solid #000;">Passing urine?
                  Yes <?php getnewborn_option('baby_passing_urine', 'Y', $client_id, $date); ?>
                  No <?php getnewborn_option('baby_passing_urine', 'N', $client_id, $date); ?>
                  / Passing stool?
                  Yes <?php getnewborn_option('baby_passing_stool', 'Y', $client_id, $date); ?>
                  No <?php getnewborn_option('baby_passing_stool', 'N', $client_id, $date); ?></div>
                <div class="col-12 border-0 h6" style="border:3px solid #000;">Screening:</div>
                <div class="col-12 border-0" style="border:3px solid #000;">☐ Screened
                  negative <?php getnewborn_option('baby_eye_abnormalities', 'N', $client_id, $date); ?>
                  / positive <?php getnewborn_option('baby_eye_abnormalities', 'P', $client_id, $date); ?>
                  for abnormalities of the eye</div>
                <div class="col-12 border-0" style="border:3px solid #000;"> ☐ Screened
                  negative <?php getnewborn_option('baby_hearing_impairment', 'N', $client_id, $date); ?>
                  / positive <?php getnewborn_option('baby_hearing_impairment', 'P', $client_id, $date); ?>
                  for hearing impairment,</div>
                <div class="col-12 border-0" style="border:3px solid #000;">☐ Screened
                  negative <?php getnewborn_option('baby_hyperbilirubinaemia', 'N', $client_id, $date); ?>
                  / positive <?php getnewborn_option('baby_hyperbilirubinaemia', 'P', $client_id, $date); ?>
                  for hyperbilirubinaemia by transcutaneous bilirubinometer (TcB)
                </div>
                <div class="col-13 border-0" style="border:3px solid #000;">☐ Mother/Parents able and confident to
                  care for the baby?
                  Yes <?php getnewborn_option('baby_care_confident', 'Y', $client_id, $date); ?>
                  No <?php getnewborn_option('baby_care_confident', 'N', $client_id, $date); ?></div>
                <div class="col-12 border-0 h6" style="border:3px solid #000;">Prevention/Treatment/Referral:
                </div>
                <div class="col-12 border-0" style="border:3px solid #000;">
                  ☐<?php getinput('baby_prevention_1', $client_id, $date) ?></div>
                <div class="col-12 border-0" style="border:3px solid #000;">☐
                  <?php getinput('baby_prevention_2', $client_id, $date) ?></div>
                <div class="col-12 border-0" style="border:3px solid #000;">☐
                  <?php getinput('baby_prevention_3', $client_id, $date) ?></div>
                <div class="col-12 border-0" style="border:3px solid #000;">☐
                  <?php getinput('baby_prevention_4', $client_id, $date) ?></div>

                <div class="col-12 border-0" style="border:3px solid #000;">Next postnatal care visit appointment
                  date:<?php getdates('baby_next_appointment_date', $client_id, $date) ?></div>
                <div class="col-12 border-0" style="border:3px solid #000;">Name of healthcare provider
                  <?php getinput('baby_healthcare_provider', $client_id, $date) ?>
                </div>
                <div class="col-12 border-0" style="border:3px solid #000;">signing the discharge form:
                  <?php getinput('baby_discharge_form_sign', $client_id, $date) ?>
                </div>
=======
                <div class="col-6 border-0" style="border:3px solid #000;">Date: <?php getdates('discharge_date_mother', $client_id, $date) ?> Time: ___/___/_____
                </div>
              </div>
              <div class="row ml-3">
                <div class="col-12 border-0 h6" style="border:3px solid #000;">Woman</div>
                <div class="col-12 border-0" style="border:3px solid #000;">HIV status: negative / positive On <?php getdates('arv_start_date', $client_id, $date) ?></div>
                <div class="col-12 border-0" style="border:3px solid #000;">Syphilis status: negative / positive on <?php getdates('arv_start_date', $client_id, $date) ?></div>
                <div class="col-12 border-0" style="border:3px solid #000;">Haemoglobin_____g/dL on___/___/_____</div>
                <div class="col-12 border-0" style="border:3px solid #000;">Presence of danger signs? Yes <?php getnewborn_option('complications', 'positif', $client_id, $date); ?> No <?php getnewborn_option('complications', 'negatif', $client_id, $date); ?> If yes, list:______________</div>
                <div class="col-12 border-0" style="border:3px solid #000;">Under treatment for a complication? Yes ☐ No ☐ If yes, has her condition stabilized? Yes ☐ No ☐ </div>
                <div class="col-12 border-0" style="border:3px solid #000;">T°____; Pulse _____bpm; Respirations_____bpm;BP _____/_____mmHg </div>
                <div class="col-12 border-0" style="border:3px solid #000;">Conjunctival / palmar pallor: Yes ☐ No ☐ </div>
                <div class="col-12 border-0" style="border:3px solid #000;">Breasts:__________________________________________</div>
                <div class="col-12 border-0" style="border:3px solid #000;">Uterine height:__________________________________________</div>
                <div class="col-12 border-0" style="border:3px solid #000;">Uterine tone: __________________________________________</div>
                <div class="col-12 border-0" style="border:3px solid #000;">Uterine tenderness? Yes ☐ No ☐</div>
                <div class="col-12 border-0" style="border:3px solid #000;">Voiding without difficulty? Yes ☐ No ☐ Urinary incontinence? Yes ☐ No ☐ </div>
                <div class="col-12 border-0" style="border:3px solid #000;">Bowel function normal? Yes ☐ No ☐ Fecal incontinence? Yes ☐ No ☐ </div>
                <div class="col-12 border-0" style="border:3px solid #000;">Perineum:_______________________________________ </div>
                <div class="col-12 border-0" style="border:3px solid #000;">Lochia: Colour__________; Odour __________; Amount __________</div>
                <div class="col-12 border-0" style="border:3px solid #000;">Caesarean incision/genital tears:______________________________</div>
                <div class="col-12 border-0 h6" style="border:3px solid #000;">Screening:</div>
                <div class="col-12 border-0" style="border:3px solid #000;">☐ Screened negative / positive for postpartum depression and anxiety</div>
                <div class="col-12 border-0" style="border:3px solid #000;">☐ Woman bonding well with her baby? Yes ☐ No ☐</div>

                <div class="col-12 border-0" style="border:3px solid #000;">☐ Screened negative / positive for substance use</div>
                <div class="col-12 border-0" style="border:3px solid #000;">☐ Woman able and confident to care for herself? Yes ☐ No ☐</div>
                <div class="col-12 border-0" style="border:3px solid #000;">☐ Woman has a social network able to assist her in the home? Yes ☐ No ☐</div>
                <div class="col-12 border-0" style="border:3px solid #000;">☐ HIV catch-up negative / positive ☐ RPR catch-up negative/ positive</div>
                <div class="col-12 border-0 h6" style="border:3px solid #000;">Prevention/Treatment/Referral:</div>
                <div class="col-12 border-0" style="border:3px solid #000;"> ☐ FP method received: Yes ☐ No ☐ Method: ________________________</div>
                <div class="col-12 border-0" style="border:3px solid #000;"> ☐ Iron/Folate __ tablets __x/day</div>
                <div class="col-11 border-0" style="border:3px solid #000;">Advice on: ☐Local cooling for perineal pain relief ☐Oral analgesia for </div>
                <div class="col-11 border-0" style="border:3px solid #000;">perineal pain relief ☐Pharmacological relief of pain due to uterine </div>
                <div class="col-11 border-0" style="border:3px solid #000;">cramping/involution ☐Non-pharmacological interventions to treat </div>
                <div class="col-11 border-0" style="border:3px solid #000;">postpartum breast engorgement ☐Non-pharmacological interventions to </div>
                <div class="col-11 border-0" style="border:3px solid #000;">prevent postpartum mastitis ☐Prevention of postpartum constipation </div>
                <div class="col-11 border-0" style="border:3px solid #000;"> ☐ ___________________________________________________________</div>
                <div class="col-11 border-0" style="border:3px solid #000;"> ☐ ___________________________________________________________</div>
                <div class="col-11 border-0" style="border:3px solid #000;"> ☐ ___________________________________________________________</div>
                <div class="col-12 border-0 h6" style="border:3px solid #000;">Baby</div>
                <div class="col-12 border-0" style="border:3px solid #000;">Presence of danger signs? Yes ☐ No ☐ If yes, list: ______________________________________________
                </div>
                <div class="col-12 border-0" style="border:3px solid #000;">
                  Under treatment for a complication? Yes ☐ No ☐ If yes, has the condition
                  stabilized? Yes ☐ No ☐
                </div>
                <div class="col-12 border-0" style="border:3px solid #000;">
                  medications? Yes No ☐ If yes, can medications be continued at home? Yes ☐ No ☐
                </div>
                <div class="col-12 border-0" style="border:3px solid #000;">T°____; HR _____bpm; Respirations _____bpm; Weight: _________kg</div>

                <div class="col-12 border-0" style="border:3px solid #000;">Skin colour: _________________________________________</div>
                <div class="col-12 border-0" style="border:3px solid #000;">Movement and tone: _________________________________________</div>
                <div class="col-12 border-0" style="border:3px solid #000;">Cord appearance: _________________________________________</div>
                <div class="col-12 border-0" style="border:3px solid #000;">Any abnormalities? Yes ☐ No ☐ If yes, describe:_________________________________________</div>
                <div class="col-12 border-0" style="border:3px solid #000;">Passing urine? Yes ☐ No ☐ / Passing stool? Yes ☐ No ☐</div>
                <div class="col-12 border-0 h6" style="border:3px solid #000;">Screening:</div>
                <div class="col-12 border-0" style="border:3px solid #000;">☐ Screened negative / positive for abnormalities of the eye</div>
                <div class="col-12 border-0" style="border:3px solid #000;"> ☐ Screened negative / positive for hearing impairment,</div>
                <div class="col-12 border-0" style="border:3px solid #000;">☐ Screened negative / positive for hyperbilirubinaemia by transcutaneous bilirubinometer (TcB)
                </div>
                <div class="col-13 border-0" style="border:3px solid #000;">☐ Mother/Parents able and confident to care for the baby? Yes ☐ No ☐</div>
                <div class="col-12 border-0 h6" style="border:3px solid #000;">Prevention/Treatment/Referral:
                </div>
                <div class="col-12 border-0" style="border:3px solid #000;">☐___________________________________________________</div>
                <div class="col-12 border-0" style="border:3px solid #000;">☐ ___________________________________________________</div>
                <div class="col-12 border-0" style="border:3px solid #000;">☐ __________________________________________________</div>
                <div class="col-12 border-0" style="border:3px solid #000;">☐ __________________________________________________</div>
                <div class="col-12 border-0" style="border:3px solid #000;">Next postnatal care visit appointment date:_____/_____ /</div>
                <div class="col-12 border-0" style="border:3px solid #000;">Name of healthcare provider </div>
                <div class="col-12 border-0" style="border:3px solid #000;">signing the discharge form: __________</div>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
              </div>
            </div>
          </div>
        </div>
<<<<<<< HEAD
      </div>
    </div>
  </div>
  </div>
=======
    </div>
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
</body>

</html>