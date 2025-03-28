<!DOCTYPE html>
<html lang="en">
<?php
session_start();
$service = $_GET['service'];
$date = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
$code = isset($_GET['client_id']) ? trim($_GET['client_id']) : 2;
include '../link.php';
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
  <script src="js/opd.js"></script>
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
<?php include 'php/fun-opd.php'; ?>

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
            <div class="col-md-12 rounded" style="background-color: #6be3e9;">

              <label>
                Zone:
                <input type="radio" name="zone_selection" id="pcm39"
                  onclick="updateZoneSelection(39, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />

                HZ:
                <input type="radio" name="zone_selection" id="pcm40"
                  onclick="updateZoneSelection(40, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />

                HD:
                <input type="radio" name="zone_selection" id="pcm41"
                  onclick="updateZoneSelection(41, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" />

                <script>
                  // Function to update zone selection via API.
                  function updateZoneSelection(selectedValue, date, client, service) {
                    $.ajax({
                      url: "http://localhost/RHIE-medisoft/APIs/opd/updateZoneSelection.php",
                      type: "GET",
                      data: "value=" + selectedValue +
                        "&date=" + date +
                        "&client=" + client +
                        "&service=" + service +
                        "&type=radio",
                      success: function(response) {
                        console.log("Zone selection updated: " + response.message);
                      },
                      error: function(jXHR, textStatus, errorThrown) {
                        alert("Error updating zone selection: " + errorThrown);
                      }
                    });
                  }

                  // On page load, retrieve the existing zone selection and pre-check the radio button.
                  $(document).ready(function() {
                    $.ajax({
                      url: "http://localhost/RHIE-medisoft/APIs/opd/updateZoneSelection.php",
                      type: "GET",
                      data: "action=get" +
                        "&date=" + "<?= $date_opd ?>" +
                        "&client=" + "<?= $code ?>" +
                        "&service=" + "<?= $service ?>",
                      success: function(response) {
                        if (response.status === 'success' && response.selected !== null) {
                          $("input[name='zone_selection'][id='pcm" + response.selected + "']").prop("checked", true);
                        }
                      },
                      error: function(jXHR, textStatus, errorThrown) {
                        console.log("Error retrieving zone selection: " + errorThrown);
                      }
                    });
                  });
                </script>
                ,&nbsp;&nbsp;
                Poids:
                <?= input_box($link, 7, $code, $date, 45, $service); ?>, &nbsp;&nbsp;
                NC:
                <input type="radio" name="nac_selection" id="pcm2"
                  onclick="updateNACSelection(2, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>')" />

                AC:
                <input type="radio" name="nac_selection" id="pcm3"
                  onclick="updateNACSelection(3, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>')" />

                <script>
                  // Function to update NAC selection via API.
                  function updateNACSelection(selectedValue, date, client, service) {
                    $.ajax({
                      url: "http://localhost/RHIE-medisoft/APIs/opd/updateNACSelection.php",
                      type: "GET",
                      data: "value=" + selectedValue +
                        "&date=" + date +
                        "&client=" + client +
                        "&service=" + service +
                        "&type=radio",
                      success: function(response) {
                        console.log("NAC selection updated: " + response.message);
                      },
                      error: function(jXHR, textStatus, errorThrown) {
                        alert("Error updating NAC selection: " + errorThrown);
                      }
                    });
                  }

                  // On page load, retrieve the existing NAC selection and pre-check the radio button.
                  $(document).ready(function() {
                    $.ajax({
                      url: "http://localhost/RHIE-medisoft/APIs/opd/updateNACSelection.php",
                      type: "GET",
                      data: "action=get" +
                        "&date=" + "<?= $date_opd ?>" +
                        "&client=" + "<?= $code ?>" +
                        "&service=" + "<?= $service ?>",
                      success: function(response) {
                        if (response.status === 'success' && response.selected !== null) {
                          $("input[name='nac_selection'][id='pcm" + response.selected + "']").prop("checked", true);
                        }
                      },
                      error: function(jXHR, textStatus, errorThrown) {
                        console.log("Error retrieving NAC selection: " + errorThrown);
                      }
                    });
                  });
                </script>

                ,&nbsp;&nbsp;
                Taille:
                <?= input_box($link, 8, $code, $date, 45, $service); ?>,
                Temperature:
                <?= input_box($link, 37, $code, $date, 45, $service); ?> &deg;C,
                Tension:
                <?= input_box_depistage($link, 45, $code, $date, 45, $service); //input_box(403, $code, $date, 45, $service); 
                ?>&nbsp;,
                Oxygen:
                <?= input_box($link, 38, $code, $date, 45, $service); ?>&nbsp;,
                Transferée par CHW:
                Oui
                <?= check_box($link, 1, '', $code, $date, $service); ?>
                </form>
              </label>
              <?php echo 'Adrress( District: ' . $district . '; Sector: ' . $sector . '; Cellule: ' . $cell . '; Village: ' . $vill . ' )'; ?>

            </div>
            <div class="m-2" style="width:85% !important;">
              <?= plaintes($link, $date, $code, 9, $service); ?>
            </div>
          </div>
          <div class="modal fade" id="drsNoteModal" tabindex="-1" aria-labelledby="drsNoteModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
              <div class="modal-content">
                <div class="modal-header">
                  <h5 class="modal-title" id="drsNoteModalLabel">Doctor's Note</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                  <!-- Doctor's Note Form -->
                  <div class="card shadow-sm p-3">
                    <div class="card-body">
                      <h4 class="card-title text-center">Doctor's Note</h4>
                      <?php
                      if (isset($_GET['code']) || isset($_POST['code'])) {
                        $code = $_GET['code'] ?? $_POST['code'];
                      } else {
                        echo "<p class='text-danger text-center'>Choose Client First</p>";
                      }
                      ?>
                      <?php doctor($link); ?>
                      <?php if (isset($code) && !empty($code)): ?>
                        <form action="" method="post">
                          <div class="mb-3">
                            <label class="fw-bold">Client ID:</label>
                            <span class="text-primary"><?= htmlspecialchars($code); ?></span>
                          </div>
                          <div class="mb-3">
                            <label class="fw-bold">Doctor:</label>
                            <span class="text-primary"><?= isset($_SESSION['name']) ? htmlspecialchars($_SESSION['name']) : ''; ?></span>
                          </div>
                          <div class="mb-3">
                            <label for="note" class="fw-bold">Note:</label>
                            <textarea name="note" class="form-control" rows="4" placeholder="Enter doctor's note here..."></textarea>
                          </div>
                          <input type="hidden" name="client_id" value="<?= htmlspecialchars($code); ?>">
                          <input type="hidden" name="doctor_id" value="<?= isset($_SESSION['user_id']) ? htmlspecialchars($_SESSION['user_id']) : ''; ?>">
                          <input type="hidden" name="date" value="<?= htmlspecialchars($date); ?>">
                          <input type="hidden" name="code" value="<?= htmlspecialchars($code); ?>">
                          <input type="hidden" name="service" value="<?= htmlspecialchars($service); ?>">
                          <button class="btn btn-primary" type="submit" name="noted">Submit</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </div>

                  <!-- Client's Notes Section -->
                  <div class="card shadow-sm mt-4">
                    <div class="card-body">
                      <h4 class="card-title">Client's Notes</h4>
                      <?php
                      if (isset($code)) {
                        $sql = "SELECT id, note, date FROM doctors_notes WHERE client_id = '$code'";
                        $result = mysqli_query($link, $sql);

                        if ($result && mysqli_num_rows($result) > 0) {
                          echo "<table class='table table-striped table-bordered'>";
                          echo "<thead class='table-dark'><tr><th>ID</th><th>Note</th><th>Date</th><th>Action</th></tr></thead>";
                          echo "<tbody>";
                          while ($row = mysqli_fetch_assoc($result)) {
                            echo "<tr>";
                            echo "<td>" . htmlspecialchars($row['id']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['note']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['date']) . "</td>";
                            echo '<td>
                                        <form method="POST" action="">
                                            <input type="hidden" name="note_id" value="' . htmlspecialchars($row['id']) . '">  
                                            <input type="hidden" name="client_id" value="' . htmlspecialchars($code) . '">
                                            <input type="hidden" name="date" value="' . htmlspecialchars($date) . '">
                                            <button type="submit" class="btn btn-danger btn-sm">X</button>
                                        </form>
                                    </td>';
                            echo "</tr>";
                          }
                          echo "</tbody>";
                          echo "</table>";
                        } else {
                          echo "<p class='text-center text-muted'>No notes found for this client.</p>";
                        }
                      }
                      ?>
                    </div>
                  </div>
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
              </div>
            </div>
          </div>
          <!-- <div class="col-md-3 m-1 bg-white border border-dark "></div> -->
          <!-- <div class="col-md-9 mt-1 mx-2 bg-white shadow-sm"></div> -->
          <div class="col-md-11 m-2 bg-white  ">
            <div class="row">
              <div class="col-md-1 m-2 shadow pt-2 rounded border border-secondary" ><?php if ($service == 1) echo substr($service_name, 0, 12) . "..."; ?></div>
              <button class="col-md-2 btn btn-primary m-2">Patient History (RHIE)</button>
              <button class="col-md-2 btn btn-info m-2">Fiche MUSA</button>
              <button class="col-md-2 btn btn-info m-2">Fiche du Patient</button>
              <button class="col-md-1 btn btn-info m-2" data-bs-toggle="modal" data-bs-target="#drsNoteModal">Dr's Note</button>
              <button class="col-md-1 btn btn-info m-2">Edit</button>

              <button class="col-md-2 btn btn-warning m-2">Complete</button>
            </div>
          </div>
          <div class="col-md-12 mt-1 mx-1 bg-white shadow-sm">
            <div class="d-flex align-items-start">
              <div class="nav flex-column nav-pills me-3" id="v-pills-tab" role="tablist" aria-orientation="vertical">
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