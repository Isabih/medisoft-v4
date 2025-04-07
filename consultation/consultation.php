<!DOCTYPE html>
<html lang="en">
<?php
session_start();
$service = $_GET['service'];
$date = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
$code = isset($_GET['client_id']) ? trim($_GET['client_id']) : '';
function generateUuid()
{
  return sprintf(
    '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0x0fff) | 0x4000,
    mt_rand(0, 0x3fff) | 0x8000,
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff)
  );
}
$encount_id = generateUuid();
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
  <link rel="stylesheet" href="css/accordion.css">
  <script src="../app/views/js/manage_consult.js"></script>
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
      <div class="card-body" style="background-color: #EFEFEF;">
        <div class="row">
          <div class="col-md-12 rounded" style="background-color: #6be3e9;">
            <div class="row h5 bg-light m-2 border border-light p-2 rounded">
              <!-- <div class="bg-white m-2 d-flex"> -->
              <?php
              require_once __DIR__ . '/sections/patient.php';
              $date_opd = $date;
              $period = date('F-Y', strtotime($date));
              ?>
            </div>
            <div class="col-md-12 rounded" style="background-color: #6be3e9;">
              <label class="my-1 h6 bg-light border border-light p-2 rounded">
                Zone:
                <input type="radio" name="zone_selection" id="pcm39"
                  onclick="updateZoneSelection(39, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>')" />
                HZ:
                <input type="radio" name="zone_selection" id="pcm40"
                  onclick="updateZoneSelection(40, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>')" />
                HD:
                <input type="radio" name="zone_selection" id="pcm41"
                  onclick="updateZoneSelection(41, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>')" />
                <script>
                  // Function to update zone selection via API.
                  function updateZoneSelection(selectedValue, date, client, service) {
                    $.ajax({
                      url: "http://localhost/medisoft/APIs/opd/updateZoneSelection.php",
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
                      url: "http://localhost/medisoft/APIs/opd/updateZoneSelection.php",
                      type: "GET",
                      data: "action=get" +
                        "&date=" + "<?= $date_opd ?>" +
                        "&client=" + "<?= $code ?>" +
                        "&service=" + "<?= $service ?>",
                      success: function(response) {
                        if (response.status === 'success' && response
                          .selected !== null) {
                          $("input[name='zone_selection'][id='pcm" + response
                            .selected + "']").prop("checked", true);
                        }
                      },
                      error: function(jXHR, textStatus, errorThrown) {
                        console.log("Error retrieving zone selection: " +
                          errorThrown);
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
                      url: "http://localhost/medisoft/APIs/opd/updateNACSelection.php",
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
                      url: "http://localhost/medisoft/APIs/opd/updateNACSelection.php",
                      type: "GET",
                      data: "action=get" +
                        "&date=" + "<?= $date_opd ?>" +
                        "&client=" + "<?= $code ?>" +
                        "&service=" + "<?= $service ?>",
                      success: function(response) {
                        if (response.status === 'success' && response
                          .selected !== null) {
                          $("input[name='nac_selection'][id='pcm" + response
                            .selected + "']").prop("checked", true);
                        }
                      },
                      error: function(jXHR, textStatus, errorThrown) {
                        console.log("Error retrieving NAC selection: " +
                          errorThrown);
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
          <div class="modal fade" id="drsNoteModal" tabindex="-1" aria-labelledby="drsNoteModalLabel"
            aria-hidden="true">
            <!-- doctor's note -->
            <?php
            require_once __DIR__ . '/sections/doctor-notes.php';
            ?>
          </div>
          <!-- <div class="col-md-3 m-1 bg-white border border-dark "></div> -->
          <!-- <div class="col-md-9 mt-1 mx-2 bg-white shadow-sm"></div> -->
          <div class="col-md-12 my-2 bg-white shadow-sm rounded border border-secondary">
            <div class="row">
              <div class="col-md-1 m-2 shadow p-2 text-center rounded h5">
                <?php
                if ($service == 5)
                  echo 'MATERNITY';
                if ($service == 2)
                  echo 'CPN';
                if ($service == 6)
                  echo 'ARV';
                if ($service == 4)
                  echo 'PF';
                if ($service == 8)
                  echo 'SURGERY';
                if ($service == 12)
                  echo 'BABYL';
                ?>
              </div>
              <button class="col-md-2 btn btn-primary m-2">Patient History (RHIE)</button>
              <a href="../form_copy_nurse.php?client_id=<?= $code ?>&date=<?= $date ?>" target="_blank"
                class="col-md-2 btn btn-info m-2">
                Fiche MUSA
              </a>
              <a href="../fiche_display2.php?client_id=<?= $code ?>" target=" _blank"
                class="col-md-2 btn btn-info m-2">
                Fiche du Patient
              </a>
              <button class="col-md-1 btn btn-info m-2" data-bs-toggle="modal"
                data-bs-target="#drsNoteModal">Dr's Note</button>
              <button class="col-md-1 btn btn-info m-2">Edit</button>

              <button class="col-md-2 btn btn-warning m-2">Complete</button>
            </div>
          </div>
          <div class="col-md-12 mt-1 mx-1 ">
            <div class="d-flex align-items-start">
              <div class="nav flex-column nav-pills me-3 bg-white p-3 rounded" id="v-pills-tab"
                role="tablist" aria-orientation="vertical" style="width: 20%;">
                <div class="nav-link mb-1 p-2 text-center"><?php was_here(); ?></div>
                <button class="nav-link mb-1 active" id="v-pills-home-tab" data-bs-toggle="pill"
                  data-bs-target="#v-pills-home" type="button" role="tab" aria-controls="v-pills-home"
                  aria-selected="true">Consultation (drugs,acts,diag,..)</button>

                <a href="../new.php?client_id=<?= $code ?>" target="_blank"
                  class="btn btn-success mb-1">Historique </a>
              </div>
              <div class="tab-content ml-5 bg-white p-3 rounded" id="v-pills-tabContent"
                style="width: 80%;">
                <div class="tab-pane fade show mr-4 active" id="v-pills-home" role="tabpanel"
                  aria-labelledby="v-pills-home-tab">
                  <?php
                  require_once __DIR__ . '/../app/views/manage_consult.php';
                  ?>
                </div>
                <div class="border border-danger mt-5 shadow rounded">
                  <?php require_once __DIR__ . '/../app/views/manage_invoice.php'; ?>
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
<script src="../app/views/js/manage_orders.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</html>