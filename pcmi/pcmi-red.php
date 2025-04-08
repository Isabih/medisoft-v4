<!DOCTYPE html>
<html lang="en">
<?php
session_start();
$service = $_GET['service'];
$date = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
$code = isset($_GET['client_id']) ? trim($_GET['client_id']) : 1;
include '../link.php';
if (!empty($code) && !empty($date)) {
  $services = $link->query("SELECT DISTINCT c.service_id,s.service FROM clientts c JOIN services s ON c.service_id=s.id WHERE client_id = $code AND date = '$date'");

  // if ($services->num_rows == 0) {
  //   header("Location: ../homex.php?code1=$code&date=$date");
  //   exit;
  // }
  $serv = $services->fetch_assoc();
  $service = $serv['service_id'];
  $service_name = $serv['service'];
}else {
  $service_name = 'none';
}
include 'php/fun-pcmi.php';
?>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
  <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <link rel="stylesheet" href="css/style.css">
  <title>Medisoft OPD</title>
  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url('../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
    }
  </style>
</head>

<body>
  <div class="container-fluid">
    <div class="card">
      <div class="card-header d-flex">
        <?php
        require_once __DIR__ . '/sections/navbar.php';
        ?>

      </div>
      <div class="card-body">
        <div class="row">
          <div class="col-md-12 rounded" style="background-color: #6be3e9;">
            <div class="row h5 bg-light m-2 border border-light p-2 rounded">
            <!-- <div class="bg-white m-2 d-flex"> -->
              <?php
              require_once __DIR__ . '/sections/patient.php';
              ?>
            </div>
            <div class="m-2"><br></div>
            <div class="m-2"><br></div>
          </div>
          <div class="modal fade" id="drsNoteModal" tabindex="-1" aria-labelledby="drsNoteModalLabel" aria-hidden="true">
            <!-- doctor's note -->
            <?php
              require_once __DIR__ . '/sections/doctor-notes.php';
            ?>
          </div>
          <!-- <div class="col-md-3 m-1 bg-white border border-dark "></div> -->
          <!-- <div class="col-md-9 mt-1 mx-2 bg-white shadow-sm"></div> -->
          <div class="col-md-12 my-2 bg-white shadow-sm rounded border border-secondary">
            <div class="row">
              <div class="col-md-2">
							<?php
							echo '<span  class="p-2 h5 m-2 shadow-sm" style="background-color: salmon; border-radius: 0px 10px 0px 10px; ">' . strtoupper($service_name) . '</span>';
							?>
              </div>
              <div class="col-md-9 d-flex justify-content-end flex-wrap">
                <button class="btn btn-primary position-relative m-2">Patient History (RHIE)</button>
                <a href="../form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>" target="_blank" class="btn btn-secondary position-relative m-2">
                  Fiche MUSA
                </a>
                <a href="../fiche_display2.php?client_id=<?= $code ?>" target="_blank" class="btn btn-secondary position-relative m-2">
                  Fiche du Patient
                </a>
                <button class="btn btn-info position-relative m-2" data-bs-toggle="modal" data-bs-target="#drsNoteModal">Dr's Note</button>
                <button class="btn btn-info position-relative m-2">Edit</button>
                <button class="btn btn-warning position-relative m-2">Complete</button>
              </div>

            </div>
          </div>
          <div class="col-md-12 mt-1 mx-1 bg-white shadow-sm">
            <div class="d-flex align-items-start">
              <div class="nav flex-column nav-pills p-4 bg-danger me-3 rounded" id="v-pills-tab" role="tablist" aria-orientation="vertical">
                <div class="nav-link mb-1">dddddddddddddd</div>
                <button class="nav-link mb-1 active" id="v-pills-home-tab" data-bs-toggle="pill" data-bs-target="#v-pills-home" type="button" role="tab" aria-controls="v-pills-home" aria-selected="true">Consultation (drugs,acts,diag,..)</button>
                <button class="nav-link mb-1" id="v-pills-profile-tab" data-bs-toggle="pill" data-bs-target="#v-pills-profile" type="button" role="tab" aria-controls="v-pills-profile" aria-selected="false">Dépistage TB, TB Screening</button>
                <button class="nav-link mb-1" id="v-pills-messages-tab" data-bs-toggle="pill" data-bs-target="#v-pills-messages" type="button" role="tab" aria-controls="v-pills-messages" aria-selected="false">Dépistage VIH /HIV Screening</button>
                <button class="nav-link mb-1" id="v-pills-settings-tab" data-bs-toggle="pill" data-bs-target="#v-pills-settings" type="button" role="tab" aria-controls="v-pills-settings" aria-selected="false">Dépistage OEIL /EYE Screening</button>
                <button class="nav-link mb-1" id="v-pills-settings-tab" data-bs-toggle="pill" data-bs-target="#v-pills-settings" type="button" role="tab" aria-controls="v-pills-settings" aria-selected="false">Dépistage IST,IST SCREENING</button>
                <button class="nav-link mb-1" id="v-pills-settings-tab" data-bs-toggle="pill" data-bs-target="#v-pills-settings" type="button" role="tab" aria-controls="v-pills-settings" aria-selected="false">Depistage NCDs/Screening NCDs</button>
                <div class="nav-link mb-1">dddddddddddddd</div>
                <button class="nav-link mb-1" id="v-pills-settings-tab" data-bs-toggle="pill" data-bs-target="#v-pills-settings" type="button" role="tab" aria-controls="v-pills-settings" aria-selected="false">
                  Statut d'enregistrement,Etat Gravidique <br>
                  Resultat Ex Parasitologique (TDR ou GE)
                </button>
                <div class="nav-link mb-1">dddddddddddddd</div>

                <button class="nav-link mb-1 bg-success" id="v-pills-settings-tab" data-bs-toggle="pill" data-bs-target="#v-pills-settings" type="button" role="tab" aria-controls="v-pills-settings" aria-selected="false">Historique</button>
              </div>
              <div class="tab-content ml-5" id="v-pills-tabContent">
                <div class="tab-pane fade show mr-4 active" id="v-pills-home" role="tabpanel" aria-labelledby="v-pills-home-tab">
                  <?php
                  require_once __DIR__ . '/sections/tabs-consult.php';
                  ?>
                </div>
                <div class="tab-pane fade" id="v-pills-profile" role="tabpanel" aria-labelledby="v-pills-profile-tab">
                  <br><br>
                </div>
                <div class="tab-pane fade" id="v-pills-messages" role="tabpanel" aria-labelledby="v-pills-messages-tab">hhhhhhhhhhbr <br></div>
                <div class="tab-pane fade" id="v-pills-settings" role="tabpanel" aria-labelledby="v-pills-settings-tab">...</div>
                <div class="tab-pane fade" id="v-pills-settings" role="tabpanel" aria-labelledby="v-pills-settings-tab">...</div>
                <div class="tab-pane fade" id="v-pills-settings" role="tabpanel" aria-labelledby="v-pills-settings-tab">...</div>
                <div class="tab-pane fade" id="v-pills-settings" role="tabpanel" aria-labelledby="v-pills-settings-tab">...</div>
                <div class="tab-pane fade" id="v-pills-settings" role="tabpanel" aria-labelledby="v-pills-settings-tab">...</div>
                <div class="border border-danger mt-1 shadow rounded">
                  <div class="row">
                    <div class="col-md-12 text-center text-danger">
                      <br><br>Invoice

                    </div>
                    <div class="col-md-4 text-center text-danger">
                      <br><br>1st diagnostics

                    </div>
                    <div class="col-md-4 text-center text-danger">
                      <br><br>2nd diagnostics

                    </div>
                    <div class="col-md-4 text-center text-danger">
                      <br><br>Referée

                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>
<script src="js/navbar.js"></script>
<script src="js/consultation.js"></script>

</html>