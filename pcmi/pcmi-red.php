<!DOCTYPE html>
<html lang="en">
<?php
session_start();
$service = $_GET['service'];
$date = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
$code = isset($_GET['client_id']) ? trim($_GET['client_id']) : 1;
include '../link.php';
include_once('../app/api/get_one_client_info.php');

$client = getClientInfo($code);
if ($client['age_group'] == 'White') {
  $service = $client['service_id'];
  $date = $client['date'];
  header("Location: ../pcmi/pcmi.php?service=$service&client_id=$code&date=$date");
  exit;
} elseif ($client['age_group'] == 'Yellow') {
  $service = $client['service_id'];
  $date = $client['date'];
  header("Location: ../pcmi/pcmi-yellow.php?service=$service&client_id=$code&date=$date");
  exit;
} elseif ($client['age_group'] == 'Adult') {
  $service = $client['service_id'];
  $date = $client['date'];
  header("Location: ../opd/opd-adult.php?service=$service&client_id=$code&date=$date");
  exit;
}

$service_name = htmlspecialchars($client['service']);
$service = $client['service_id'];
include 'php/fun-pcmi.php';
?>

<?php
function red_input_box($date, $code, $pcmid)
{

  if (isset($code)) {
    include('../link.php');
    echo ' <input type="text" style="width:45px;padding:2px;border-radius:5px;border:0px;" size="1" id="pcm' . $pcmid . '" name="' . $pcmid . '" 
                    onchange="checkthis(this.type,' . date('Ymd', strtotime($date)) . ' ,this.value,this.name,' . $code . ',false)"';
    $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=$pcmid";
    $retval_select = mysqli_query($link, $select);
    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
      while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
        echo 'value="' . $rowselect['value'] . '"';
      }
    }
    echo '/>';
  }
}

function red_check_box($date, $code, $checked, $disabled)
{
  if (isset($code)) {
    include('../link.php');
    echo '<input type="checkbox" id="pcm' . $checked . '" name="pcmi' . $checked . '" value="' . $checked . '" 
                    onclick="checkthis(this.type,' . date('Ymd', strtotime($date)) . ',this.value,this.name,' . $code . ',false)"';
    $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=$checked";
    $retval_select = mysqli_query($link, $select);
    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
      echo 'checked';
    }
    echo '>';
  }
}
?>

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
  <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <link rel="stylesheet" href="css/accordion.css">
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
    <div class="card-body" style="background-color: #EFEFEF;">
      <?php
      require_once __DIR__ . '/sections/navbar.php';
      ?>
      <div class="row">
        <div class="col-md-12 rounded" style="background-color: #6be3e9;">
          <div class="row h5 bg-light m-2 border border-light p-2 rounded">
            <!-- <div class="bg-white m-2 d-flex"> -->
            <?php
            require_once __DIR__ . '/sections/patient.php';
            $date_opd = $date;
            ?>
          </div>
          <div class="col-md-12 rounded" style="background-color: #6be3e9;">
            <label class="my-1 h6 bg-light border border-light p-2 rounded">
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
                    url: "http://localhost/hie/medisoft/APIs/opd/updateZoneSelection.php",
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
                    url: "http://localhost/hie/medisoft/APIs/opd/updateZoneSelection.php",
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
                    url: "http://localhost/hie/medisoft/APIs/opd/updateNACSelection.php",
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
                    url: "http://localhost/hie/medisoft/APIs/opd/updateNACSelection.php",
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
              <input type="number" id="tailleInput" value="" onchange="updateTailleAPI(this.value)" style="width: 60px; padding:2px;border-radius:5px;border:1px solid #92f;">
              <script>
                const clientId = <?= $code ?>;
                const serviceId = <?= $service ?>;
                const date = '<?= $date ?>';

                function updateTailleAPI(val) {
                  $.get(`http://localhost/hie/medisoft/APIs/pcm/updateTaille.php`, {
                    value: val,
                    client: clientId,
                    service: serviceId,
                    date: date
                  }, function(response) {
                    console.log("Updated:", response);
                  });
                }

                function fetchTaille() {
                  $.get(`http://localhost/hie/medisoft/APIs/pcm/updateTaille.php`, {
                    action: 'get',
                    client: clientId,
                    service: serviceId,
                    date: date
                  }, function(response) {
                    if (response.status === 'success' && response.taille !== null) {
                      document.getElementById('tailleInput').value = response.taille;
                    }
                  });
                }

                // Fetch Taille on page load
                $(document).ready(function() {
                  fetchTaille();
                });
              </script>
              Temperature:
              <input type="number" id="temperatureInput" value="" onchange="updateTemperatureAPI(this.value)" style="width: 60px; padding:2px;border-radius:5px;border:1px solid #92f;"> &deg;C
              <script>
                function updateTemperatureAPI(val) {
                  $.get(`http://localhost/hie/medisoft/APIs/pcm/updateTemperature.php`, {
                    value: val,
                    client: clientId,
                    service: serviceId,
                    date: date
                  }, function(response) {
                    console.log("Temperature updated:", response);
                  });
                }

                function fetchTemperature() {
                  $.get(`http://localhost/hie/medisoft/APIs/pcm/updateTemperature.php`, {
                    action: 'get',
                    client: clientId,
                    service: serviceId,
                    date: date
                  }, function(response) {
                    if (response.status === 'success' && response.temperature !== null) {
                      document.getElementById('temperatureInput').value = response.temperature;
                    }
                  });
                }

                // Fetch temperature on page load
                $(document).ready(function() {
                  fetchTemperature();
                });
              </script>
              <!-- Tension: -->
              Oxygen:
              <input type="number" id="oxygenInput" value="" onchange="updateOxygenAPI(this.value)" style="width: 60px; padding:2px;border-radius:5px;border:1px solid #92f;">&nbsp;
              <script>
                function updateOxygenAPI(val) {
                  $.get(`http://localhost/hie/medisoft/APIs/pcm/updateOxygen.php`, {
                    value: val,
                    client: clientId,
                    service: serviceId,
                    date: date
                  }, function(response) {
                    console.log("Oxygen updated:", response);
                  });
                }

                function fetchOxygen() {
                  $.get(`http://localhost/hie/medisoft/APIs/pcm/updateOxygen.php`, {
                    action: 'get',
                    client: clientId,
                    service: serviceId,
                    date: date
                  }, function(response) {
                    if (response.status === 'success' && response.oxygen !== null) {
                      document.getElementById('oxygenInput').value = response.oxygen;
                    }
                  });
                }

                $(document).ready(function() {
                  fetchOxygen();
                });
              </script>
              Transferée par CHW:
              Oui
              <input type="checkbox" id="chwCheckbox" onchange="updateChwTransfer(this.checked)" />
              <script>
                function updateChwTransfer(checked) {
                  $.get(`http://localhost/hie/medisoft/APIs/pcm/updateChwTransfer.php`, {
                    value: checked ? 1 : 0,
                    client: clientId,
                    service: serviceId,
                    date: date
                  }, function(response) {
                    console.log("CHW transfer updated:", response);
                  });
                }

                function fetchChwTransfer() {
                  $.get(`http://localhost/hie/medisoft/APIs/pcm/updateChwTransfer.php`, {
                    action: 'get',
                    client: clientId,
                    service: serviceId,
                    date: date
                  }, function(response) {
                    if (response.status === 'success') {
                      document.getElementById('chwCheckbox').checked = response.chwTransfer;
                    }
                  });
                }

                $(document).ready(function() {
                  fetchChwTransfer();
                });
              </script>
              </form>
            </label>
            <?php echo 'Adrress( District: ' . $district . '; Sector: ' . $sector . '; Cellule: ' . $cell . '; Village: ' . $vill . ' )'; ?>
          </div>
          <div class="m-2" style="width:85% !important;">
            <?= plaintes($link, $date, $code, 215); ?>
          </div>
        </div>
        <div class="modal fade" id="drsNoteModal" tabindex="-1" aria-labelledby="drsNoteModalLabel" aria-hidden="true">
          <!-- doctor's note -->
          <?php
          require_once __DIR__ . '/sections/doctor-notes.php';
          ?>
        </div>
        <?php
        require_once __DIR__ . '/../app/rhie/history_popup.php';
        ?>
        <div class="col-md-12 my-2 bg-white shadow-sm rounded border border-secondary">
          <div class="row">
            <div class="col-md-2">
              <?php
              echo '<span  class="p-2 h5 m-2 shadow-sm" style="background-color: salmon; border-radius: 0px 10px 0px 10px; ">';
              if ($client['service_id'] == $_GET['service']) {
                echo $service_name;
              } else {
                echo '<font size=2 color=white>Should be in </font>' . $service_name;
              }
              echo '</span>';
              ?>
            </div>
            <div class="col-md-9 d-flex justify-content-end flex-wrap">
              <button class="btn btn-primary position-relative m-2" onclick="openPopup()">Patient History (RHIE)</button>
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
              <div class="nav-link mb-1"><?php was_here(); ?></div>
              <button class="nav-link mb-1 active" id="v-pills-home-tab" data-bs-toggle="pill" data-bs-target="#v-pills-home" type="button" role="tab" aria-controls="v-pills-home" aria-selected="true">Consultation (drugs,acts,diag,..)</button>
              <button class="nav-link mb-1" id="GroupName1Div-tab" data-bs-toggle="pill" data-bs-target="#GroupName1Div" type="button" role="tab" aria-controls="GroupName1Div" aria-selected="false">Possibilité d'infection Bactérienne,Diarrhée</button>
              <button class="nav-link mb-1" id="GroupName2Div-tab" data-bs-toggle="pill" data-bs-target="#GroupName2Div" type="button" role="tab" aria-controls="GroupName2Div" aria-selected="false">Problème d'alimentation,VIH/SIDA</button>
              <button class="nav-link mb-1" id="GroupName3Div-tab" data-bs-toggle="pill" data-bs-target="#GroupName3Div" type="button" role="tab" aria-controls="GroupName3Div" aria-selected="false">Etat vaccinal à jour,Autres problèmes &tem;</button>
              <button class="nav-link mb-1" id="GroupName4Div-tab" data-bs-toggle="pill" data-bs-target="#GroupName4Div" type="button" role="tab" aria-controls="GroupName4Div" aria-selected="false">Conseilller la mère,Quand revenir Immédiatement</button>
              <button class="nav-link mb-1" id="GroupName5Div-tab" data-bs-toggle="pill" data-bs-target="#GroupName5Div" type="button" role="tab" aria-controls="GroupName5Div" aria-selected="false">Réfère à,Visite de suivi (date),Fait le (date):resultats</button>
              <!-- <div class="nav-link mb-1">dddddddddddddd</div> -->
              <button class="nav-link mb-1" id="GroupName6Div-tab" data-bs-toggle="pill" data-bs-target="#GroupName6Div" type="button" role="tab" aria-controls="GroupName6Div" aria-selected="false">
                NOM, PRENOM ET SIGNATURE DU PRESTATAIRE
              </button>

              <!-- <div class="nav-link mb-1">dddddddddddddd</div> -->

              <button class="nav-link mb-1 bg-success" id="GroupName7Div-tab" data-bs-toggle="pill" data-bs-target="#GroupName7Div" type="button" role="tab" aria-controls="GroupName7Div" aria-selected="false">Historique</button>
            </div>
            <div class="tab-content ml-5" id="v-pills-tabContent">
              <div class="tab-pane fade show mr-4 active" id="v-pills-home" role="tabpanel" aria-labelledby="v-pills-home-tab">
                <?php
                require_once __DIR__ . '/../app/views/manage_consult.php';
                ?>
              </div>
              <div class="tab-pane fade" id="GroupName1Div" role="tabpanel" aria-labelledby="GroupName1Div-tab">
                <section class="col-md-12 questions">
                  <div class="row">
<<<<<<< HEAD
                    <div class="col-md-6" style="width: 70vh !important;">
=======
                    <div class="col-md-6">
>>>>>>> 8cf2deeb5484ef5554aa1dfb83b19bf7d1130339
                      <details class="border rounded shadow-sm p-3 mb-4 bg-white">
                        <summary class="fw-bold text-primary fs-5">Possibilité d'infection Bactérienne ou maladie grave</summary>

                        <div class="row mt-3 g-3">
<<<<<<< HEAD
                            <div class="col-md-6">
                                <?php
                                $indicatorsCol1 = [
                                    223 => "Incapacité de se nourrir",
                                    224 => "Convulsion",
                                    225 => "Fréquence respiratoire: " . red_input_box($date, $code, 225) . " /Minute",
                                    226 => "Respiration rapide",
                                    228 => "Tirage sous-costal grave",
                                    229 => "Battements des ailes du nez",
                                    230 => "Geignements",
                                    231 => "Fontanelle bombée",
                                    232 => "Écoulement du pus de l'oreille",
                                    233 => "Rougeur ombilicale s'étendant à la peau",
                                    234 => "Pustules cutanées nombreuses ou sévères",
                                    235 => "Léthargique ou inconscient",
                                    236 => "Mouvements inférieurs à la normale"
                                ];

                                foreach ($indicatorsCol1 as $id => $label):
                                ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="pcm<?= $id ?>" name="pcm<?= $id ?>" value="<?= $id ?>"
                                        onchange="toggleBactCheckbox(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)">
                                    <label class="form-check-label" for="pcm<?= $id ?>"><?= $label ?></label>
                                </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="col-md-6">
                                <div class="mb-2 fw-bold">Classification :</div>
                                <?php
                                $classifications = [
                                    237 => "Possibilité d'infection bactérienne grave ou maladie grave",
                                    238 => "Infection bactérienne locale",
                                    239 => "Infection bactérienne peu probable"
                                ];
                                foreach ($classifications as $id => $label):
                                ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="pcm<?= $id ?>" name="pcm<?= $id ?>" value="<?= $id ?>"
                                        onchange="toggleBactCheckbox(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)">
                                    <label class="form-check-label" for="pcm<?= $id ?>"><?= $label ?></label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="mt-4 border-top pt-3 small text-muted">
                            NOM, PRÉNOM ET SIGNATURE DU PRESTATAIRE
                        </div>

                        <script>
                        function toggleBactCheckbox(indicatorId, date, client, service, isChecked) {
                            $.get("http://localhost/medisoft/APIs/pcm/updateBact.php", {
                                value: indicatorId,
                                date: date,
                                client: client,
                                service: service,
                                checked: isChecked ? "true" : "false",
                                type: "checkbox"
                            }, function (response) {
                                console.log("Checkbox update:", response.message);
                            });
                        }

                        $(document).ready(function () {
                            $.get("http://localhost/medisoft/APIs/pcm/updateBact.php", {
                                action: "get",
                                date: "<?= $date ?>",
                                client: "<?= $code ?>"
                            }, function (response) {
                                if (response.status === 'success' && response.selected) {
                                    response.selected.forEach(id => {
                                        $("#pcm" + id).prop("checked", true);
                                    });
                                }
                            });
                        });
                        </script>
                      </details>
                    </div>
                    <div class="col-md-6" style="width: 70vh !important;">
                      <details class="border rounded shadow-sm p-3 mb-4 bg-white">
                          <summary class="fw-bold text-info fs-5">Diarrhée</summary>

                          <div class="row mt-3 g-4">
                              <div class="col-md-6">
                                  <label class="form-label fw-semibold">Diarrhée?</label><br />
                                  <div class="form-check form-check-inline">
                                      <input type="radio" class="form-check-input" id="diarrhee_oui" name="diarrhee_group" value="oui"
                                          onclick="updateDiarrheeOuiNo('oui', '')" />
                                      <label class="form-check-label" for="diarrhee_oui">Oui</label>
                                  </div>
                                  <div class="form-check form-check-inline">
                                      <input type="radio" class="form-check-input" id="diarrhee_no" name="diarrhee_group" value="no"
                                          onclick="updateDiarrheeOuiNo('no', $('#diarrhee_days').val())" />
                                      <label class="form-check-label" for="diarrhee_no">Non</label>
                                  </div>

                                  <div class="mt-2">
                                      <input type="text" id="diarrhee_days" class="form-control form-control-sm w-50 d-inline-block"
                                          placeholder="Nombre de jours"
                                          onchange="if($('#diarrhee_no').is(':checked')) { updateDiarrheeOuiNo('no', this.value); }" />
                                  </div>

                                  <div class="form-check mt-3">
                                      <?= red_input_box($date, $code, 242, '') ?>
                                      <label for="Signes2" class="form-check-label ms-2">Diarrhée durant 14 jours ou plus</label>
                                  </div>

                                  <?php
                                  $diarrheeCol1 = [
                                      243 => "Sang dans les selles",
                                      244 => "Léthargique ou inconscient",
                                      245 => "Agité et irritable",
                                      246 => "Les yeux enfoncés",
                                      247 => "Boit avidement, pli cutané s'efface",
                                      248 => "Très lentement",
                                      249 => "Lentement"
                                  ];
                                  foreach ($diarrheeCol1 as $id => $label): ?>
                                      <div class="form-check">
                                          <input type="checkbox" class="form-check-input" id="pcm<?= $id ?>" name="pcm<?= $id ?>" value="<?= $id ?>"
                                              onchange="toggleDiarrheeCheckbox(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                          <label class="form-check-label" for="pcm<?= $id ?>"><?= $label ?></label>
                                      </div>
                                  <?php endforeach; ?>
                              </div>

                              <div class="col-md-6">
                                  <label class="fw-semibold d-block mb-2">Classification</label>
                                  <?php
                                  $diarrheeCol2 = [
                                      250 => "Déshydratation Sévère",
                                      251 => "Signes Évidents de Déshydratation",
                                      252 => "Pas de Déshydratation",
                                      253 => "Diarrhée Persistante Grave",
                                      254 => "Diarrhée Sanglante"
                                  ];
                                  foreach ($diarrheeCol2 as $id => $label): ?>
                                      <div class="form-check">
                                          <input type="checkbox" class="form-check-input" id="pcm<?= $id ?>" name="pcm<?= $id ?>" value="<?= $id ?>"
                                              onchange="toggleDiarrheeCheckbox(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                          <label class="form-check-label" for="pcm<?= $id ?>"><?= $label ?></label>
                                      </div>
                                  <?php endforeach; ?>
=======
                          <div class="col-md-6">
                            <?php
                            $indicatorsCol1 = [
                              223 => "Incapacité de se nourrir",
                              224 => "Convulsion",
                              225 => "Fréquence respiratoire: " . red_input_box($date, $code, 225) . " /Minute",
                              226 => "Respiration rapide",
                              228 => "Tirage sous-costal grave",
                              229 => "Battements des ailes du nez",
                              230 => "Geignements",
                              231 => "Fontanelle bombée",
                              232 => "Écoulement du pus de l'oreille",
                              233 => "Rougeur ombilicale s'étendant à la peau",
                              234 => "Pustules cutanées nombreuses ou sévères",
                              235 => "Léthargique ou inconscient",
                              236 => "Mouvements inférieurs à la normale"
                            ];

                            foreach ($indicatorsCol1 as $id => $label):
                            ?>
                              <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="pcm<?= $id ?>" name="pcm<?= $id ?>" value="<?= $id ?>"
                                  onchange="toggleBactCheckbox(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)">
                                <label class="form-check-label" for="pcm<?= $id ?>"><?= $label ?></label>
>>>>>>> 8cf2deeb5484ef5554aa1dfb83b19bf7d1130339
                              </div>
                            <?php endforeach; ?>
                          </div>

<<<<<<< HEAD
                          <script>
                              function updateDiarrheeOuiNo(option, days) {
                                  const daysVal = option === 'no' ? days : '';
                                  $.get("http://localhost/medisoft/APIs/pcm-red/updateDiarrhee.php", {
                                      value: 240,
                                      date: "<?= $date ?>",
                                      client: "<?= $code ?>",
                                      service: "<?= $service ?>",
                                      type: "radio_oui_no",
                                      days: daysVal
                                  }, function (res) {
                                      console.log("Diarrhée Oui/No update:", res.message);
                                  });
                              }

                              function toggleDiarrheeCheckbox(id, date, client, service, isChecked) {
                                  $.get("http://localhost/medisoft/APIs/pcm-red/updateDiarrhee.php", {
                                      value: id,
                                      date: date,
                                      client: client,
                                      service: service,
                                      checked: isChecked ? "true" : "false"
                                  }, function (res) {
                                      console.log("Checkbox", id, ":", res.message);
                                  });
                              }

                              $(document).ready(function () {
                                  $.get("http://localhost/medisoft/APIs/pcm-red/updateDiarrhee.php", {
                                      action: "get",
                                      date: "<?= $date ?>",
                                      client: "<?= $code ?>"
                                  }, function (res) {
                                      if (res.status === 'success' && res.selected) {
                                          res.selected.forEach(rec => {
                                              if (rec.pcmid == 240) {
                                                  if (rec.value && rec.value.trim() !== '') {
                                                      $("#diarrhee_no").prop("checked", true);
                                                      $("#diarrhee_days").val(rec.value);
                                                  } else {
                                                      $("#diarrhee_oui").prop("checked", true);
                                                  }
                                              } else {
                                                  $("#pcm" + rec.pcmid).prop("checked", true);
                                              }
                                          });
                                      }
                                  });
                              });
                          </script>
=======
                          <div class="col-md-6">
                            <div class="mb-2 fw-bold">Classification :</div>
                            <?php
                            $classifications = [
                              237 => "Possibilité d'infection bactérienne grave ou maladie grave",
                              238 => "Infection bactérienne locale",
                              239 => "Infection bactérienne peu probable"
                            ];
                            foreach ($classifications as $id => $label):
                            ?>
                              <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="pcm<?= $id ?>" name="pcm<?= $id ?>" value="<?= $id ?>"
                                  onchange="toggleBactCheckbox(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)">
                                <label class="form-check-label" for="pcm<?= $id ?>"><?= $label ?></label>
                              </div>
                            <?php endforeach; ?>
                          </div>
                        </div>

                        <div class="mt-4 border-top pt-3 small text-muted">
                          NOM, PRÉNOM ET SIGNATURE DU PRESTATAIRE
                        </div>

                        <script>
                          function toggleBactCheckbox(indicatorId, date, client, service, isChecked) {
                            $.get("http://localhost/hie/medisoft/APIs/pcm/updateBact.php", {
                              value: indicatorId,
                              date: date,
                              client: client,
                              service: service,
                              checked: isChecked ? "true" : "false",
                              type: "checkbox"
                            }, function(response) {
                              console.log("Checkbox update:", response.message);
                            });
                          }

                          $(document).ready(function() {
                            $.get("http://localhost/hie/medisoft/APIs/pcm/updateBact.php", {
                              action: "get",
                              date: "<?= $date ?>",
                              client: "<?= $code ?>"
                            }, function(response) {
                              if (response.status === 'success' && response.selected) {
                                response.selected.forEach(id => {
                                  $("#pcm" + id).prop("checked", true);
                                });
                              }
                            });
                          });
                        </script>
                      </details>
                    </div>
                    <div class="col-md-6">
                      <details class="border rounded shadow-sm p-3 mb-4 bg-white">
                        <summary class="fw-bold text-info fs-5">Diarrhée</summary>

                        <div class="row mt-3 g-4">
                          <div class="col-md-6">
                            <label class="form-label fw-semibold">Diarrhée?</label><br />
                            <div class="form-check form-check-inline">
                              <input type="radio" class="form-check-input" id="diarrhee_oui" name="diarrhee_group" value="oui"
                                onclick="updateDiarrheeOuiNo('oui', '')" />
                              <label class="form-check-label" for="diarrhee_oui">Oui</label>
                            </div>
                            <div class="form-check form-check-inline">
                              <input type="radio" class="form-check-input" id="diarrhee_no" name="diarrhee_group" value="no"
                                onclick="updateDiarrheeOuiNo('no', $('#diarrhee_days').val())" />
                              <label class="form-check-label" for="diarrhee_no">Non</label>
                            </div>

                            <div class="mt-2">
                              <input type="text" id="diarrhee_days" class="form-control form-control-sm w-50 d-inline-block"
                                placeholder="Nombre de jours"
                                onchange="if($('#diarrhee_no').is(':checked')) { updateDiarrheeOuiNo('no', this.value); }" />
                            </div>

                            <div class="form-check mt-3">
                              <?= red_input_box($date, $code, 242, '') ?>
                              <label for="Signes2" class="form-check-label ms-2">Diarrhée durant 14 jours ou plus</label>
                            </div>

                            <?php
                            $diarrheeCol1 = [
                              243 => "Sang dans les selles",
                              244 => "Léthargique ou inconscient",
                              245 => "Agité et irritable",
                              246 => "Les yeux enfoncés",
                              247 => "Boit avidement, pli cutané s'efface",
                              248 => "Très lentement",
                              249 => "Lentement"
                            ];
                            foreach ($diarrheeCol1 as $id => $label): ?>
                              <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="pcm<?= $id ?>" name="pcm<?= $id ?>" value="<?= $id ?>"
                                  onchange="toggleDiarrheeCheckbox(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                <label class="form-check-label" for="pcm<?= $id ?>"><?= $label ?></label>
                              </div>
                            <?php endforeach; ?>
                          </div>

                          <div class="col-md-6">
                            <label class="fw-semibold d-block mb-2">Classification</label>
                            <?php
                            $diarrheeCol2 = [
                              250 => "Déshydratation Sévère",
                              251 => "Signes Évidents de Déshydratation",
                              252 => "Pas de Déshydratation",
                              253 => "Diarrhée Persistante Grave",
                              254 => "Diarrhée Sanglante"
                            ];
                            foreach ($diarrheeCol2 as $id => $label): ?>
                              <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="pcm<?= $id ?>" name="pcm<?= $id ?>" value="<?= $id ?>"
                                  onchange="toggleDiarrheeCheckbox(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                <label class="form-check-label" for="pcm<?= $id ?>"><?= $label ?></label>
                              </div>
                            <?php endforeach; ?>
                          </div>
                        </div>

                        <script>
                          function updateDiarrheeOuiNo(option, days) {
                            const daysVal = option === 'no' ? days : '';
                            $.get("http://localhost/hie/medisoft/APIs/pcm-red/updateDiarrhee.php", {
                              value: 240,
                              date: "<?= $date ?>",
                              client: "<?= $code ?>",
                              service: "<?= $service ?>",
                              type: "radio_oui_no",
                              days: daysVal
                            }, function(res) {
                              console.log("Diarrhée Oui/No update:", res.message);
                            });
                          }

                          function toggleDiarrheeCheckbox(id, date, client, service, isChecked) {
                            $.get("http://localhost/hie/medisoft/APIs/pcm-red/updateDiarrhee.php", {
                              value: id,
                              date: date,
                              client: client,
                              service: service,
                              checked: isChecked ? "true" : "false"
                            }, function(res) {
                              console.log("Checkbox", id, ":", res.message);
                            });
                          }

                          $(document).ready(function() {
                            $.get("http://localhost/hie/medisoft/APIs/pcm-red/updateDiarrhee.php", {
                              action: "get",
                              date: "<?= $date ?>",
                              client: "<?= $code ?>"
                            }, function(res) {
                              if (res.status === 'success' && res.selected) {
                                res.selected.forEach(rec => {
                                  if (rec.pcmid == 240) {
                                    if (rec.value && rec.value.trim() !== '') {
                                      $("#diarrhee_no").prop("checked", true);
                                      $("#diarrhee_days").val(rec.value);
                                    } else {
                                      $("#diarrhee_oui").prop("checked", true);
                                    }
                                  } else {
                                    $("#pcm" + rec.pcmid).prop("checked", true);
                                  }
                                });
                              }
                            });
                          });
                        </script>
>>>>>>> 8cf2deeb5484ef5554aa1dfb83b19bf7d1130339
                      </details>
                    </div>
                  </div>
                </section>
<<<<<<< HEAD
              <br><br>
=======
                <br><br>
>>>>>>> 8cf2deeb5484ef5554aa1dfb83b19bf7d1130339
              </div>
              <div class="tab-pane fade" id="GroupName2Div" role="tabpanel" aria-labelledby="GroupName2Div-tab">
                <section class="questions">
                  <div class="row">
<<<<<<< HEAD
                      <div class="col-md-6" style="width: 70vh !important;">
                        <details class="border rounded shadow-sm p-4 bg-white mb-4">
                          <summary class="fw-bold text-primary fs-5">Problème d'alimentation et d'insuffisance pondérale</summary>
                          <div class="row mt-3 g-4">
                            <div class="col-md-6">
                              <label class="form-label fw-semibold">Recherchez les difficultés à se nourrir</label>
=======
                    <div class="col-md-6">
                      <details class="border rounded shadow-sm p-4 bg-white mb-4">
                        <summary class="fw-bold text-primary fs-5">Problème d'alimentation et d'insuffisance pondérale</summary>
                        <div class="row mt-3 g-4">
                          <div class="col-md-6">
                            <label class="form-label fw-semibold">Recherchez les difficultés à se nourrir</label>
>>>>>>> 8cf2deeb5484ef5554aa1dfb83b19bf7d1130339

                            <div class="mb-2">
                              <label>Combien de tétées en 24h:</label>
                              <input type="text" id="pcm255" name="255" class="form-control form-control-sm w-50 d-inline-block"
                                onchange="updateAlim(255, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'text', this.value)" />
                            </div>

                            <div class="mb-2">
                              <input type="text" id="pcm256" name="256" class="form-control form-control-sm w-50 d-inline-block"
                                onchange="updateAlim(256, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'text', this.value)" />
                              <label> Allaitement au sein moins de 8 fois/jour</label>
                            </div>

                            <?php $leftIndicators = [257 => "Reçoit d'autres aliments ou liquides", 258 => "Poids faible pour l'Âge", 259 => "Lésions buccales (Muguet)"]; ?>
                            <?php foreach ($leftIndicators as $id => $label): ?>
                              <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="pcm<?= $id ?>" value="<?= $id ?>"
                                  onchange="updateAlim(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
                                <label class="form-check-label" for="pcm<?= $id ?>"><?= $label ?></label>
                              </div>
                            <?php endforeach; ?>
                          </div>

                          <div class="col-md-6">
                            <?php $rightIndicators = [
                              263 => "Menton touche le sein",
                              264 => "Bouche grandement ouverte",
                              265 => "Lèvre inférieur éversé",
                              266 => "L'aréole plus visible au dessus"
                            ];
                            foreach ($rightIndicators as $id => $label): ?>
                              <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="pcm<?= $id ?>" value="<?= $id ?>"
                                  onchange="updateAlim(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
                                <label class="form-check-label" for="pcm<?= $id ?>"><?= $label ?></label>
                              </div>
                            <?php endforeach; ?>

<<<<<<< HEAD
                            // On page load, retrieve all saved alimentation records and pre-populate the controls.
                            $(document).ready(function(){
                                $.ajax({
                                    url: "http://localhost/medisoft/APIs/pcm-red/updateAlim.php",
                                    type: "GET",
                                    data: {
                                        action: "get",
                                        date: "<?= $date ?>",
                                        client: "<?= $code ?>",
                                        service: "<?= $service ?>"
                                    },
                                    success: function(response) {
                                        if(response.status === 'success' && response.records) {
                                            response.records.forEach(function(rec){
                                                var el = $("#pcm" + rec.pcmid);
                                                if(el.length) {
                                                    if(el.attr("type") === "text") {
                                                        el.val(rec.value);
                                                    } else if(el.attr("type") === "checkbox") {
                                                        el.prop("checked", true);
                                                    }
                                                }
                                            });
                                        }
                                    },
                                    error: function(jXHR, textStatus, errorThrown) {
                                        console.log("Error retrieving alimentation records: " + errorThrown);
                                    }
                                });
                            });
                          </script>
                        </details>
                      </div>
                      <div class="col-md-6" style="width: 70vh !important;">
                        <details class="border rounded shadow-sm p-4 bg-white mb-4" style="width: 100%;">
                          <summary class="fw-bold text-danger fs-5">VIH / SIDA</summary>
                          <div class="row mt-3 g-4">
                            <div class="col-md-6">
                              <?php $vihtop = [273 => "PCR de confirmation positive", 274 => "Sérologie VIH de la mere et/ou du pere positive", 275 => "PCR ou Serologie du nourrison positive", 276 => "Sérologie des parents inconnue", 277 => "Serologie VIH de la mere et du père negative pendant la grossesse ou l'allaitement"]; ?>
                              <?php foreach($vihtop as $id => $label): ?>
                                <div class="form-check">
                                  <input type="checkbox" class="form-check-input" id="pcm<?= $id ?>" name="pcmi<?= $id ?>" value="<?= $id ?>"
                                    onchange="toggleVIHSidaCheckbox(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                  <label class="form-check-label" for="pcm<?= $id ?>"><?= $label ?></label>
                                </div>
                              <?php endforeach; ?>
                            </div>
=======
                            <label class="fw-semibold mt-3">Prise de sein:</label><br />
                            <?php $prise = [267 => "Bonne", 268 => "Mauvaise", 269 => "Pas du tout"];
                            foreach ($prise as $id => $label): ?>
                              <div class="form-check form-check-inline">
                                <input type="checkbox" class="form-check-input" id="pcm<?= $id ?>" value="<?= $id ?>"
                                  onchange="updateAlim(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
                                <label class="form-check-label" for="pcm<?= $id ?>"><?= $label ?></label>
                              </div>
                            <?php endforeach; ?>
>>>>>>> 8cf2deeb5484ef5554aa1dfb83b19bf7d1130339

                            <label class="fw-semibold mt-3">Succion:</label><br />
                            <?php $succion = [270 => "Efficace", 271 => "Non-Efficace", 272 => "Pas du tout"];
                            foreach ($succion as $id => $label): ?>
                              <div class="form-check form-check-inline">
                                <input type="checkbox" class="form-check-input" id="pcm<?= $id ?>" value="<?= $id ?>"
                                  onchange="updateAlim(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
                                <label class="form-check-label" for="pcm<?= $id ?>"><?= $label ?></label>
                              </div>
                            <?php endforeach; ?>
                          </div>

                          <div class="col-12 mt-4">
                            <?php $finalClass = [260 => "Possibilité d'infection bactérienne grave ou maladie grave", 261 => "Problème d'alimentation et du poids faible pour l'Âge", 262 => "Pas de probléme d'alimentation et pas de poids faible pour l'Âge"];
                            foreach ($finalClass as $id => $label): ?>
                              <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="pcm<?= $id ?>" value="<?= $id ?>"
                                  onchange="updateAlim(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
                                <label class="form-check-label" for="pcm<?= $id ?>"><?= $label ?></label>
                              </div>
                            <?php endforeach; ?>
                          </div>
                        </div>

                        <script>
                          // Function to update alimentation section via API.
                          function updateAlim(indicatorId, date, client, service, type, data) {
                            var params = {
                              value: indicatorId,
                              date: date,
                              client: client,
                              service: service,
                              type: type
                            };
                            if (type === "text") {
                              params.data = data;
                            } else if (type === "checkbox") {
                              params.checked = data ? "true" : "false";
                            }
                            $.ajax({
                              url: "http://localhost/hie/medisoft/APIs/pcm-red/updateAlim.php",
                              type: "GET",
                              data: params,
                              success: function(response) {
                                console.log("Indicator " + indicatorId + " update: " + response.message);
                              },
                              error: function(jXHR, textStatus, errorThrown) {
                                alert("Error updating indicator " + indicatorId + ": " + errorThrown);
                              }
                            });
                          }

                          // On page load, retrieve all saved alimentation records and pre-populate the controls.
                          $(document).ready(function() {
                            $.ajax({
                              url: "http://localhost/hie/medisoft/APIs/pcm-red/updateAlim.php",
                              type: "GET",
                              data: {
                                action: "get",
                                date: "<?= $date ?>",
                                client: "<?= $code ?>",
                                service: "<?= $service ?>"
                              },
                              success: function(response) {
                                if (response.status === 'success' && response.records) {
                                  response.records.forEach(function(rec) {
                                    var el = $("#pcm" + rec.pcmid);
                                    if (el.length) {
                                      if (el.attr("type") === "text") {
                                        el.val(rec.value);
                                      } else if (el.attr("type") === "checkbox") {
                                        el.prop("checked", true);
                                      }
                                    }
                                  });
                                }
                              },
                              error: function(jXHR, textStatus, errorThrown) {
                                console.log("Error retrieving alimentation records: " + errorThrown);
                              }
                            });
                          });
                        </script>
                      </details>
                    </div>
                    <div class="col-md-6">
                      <details class="border rounded shadow-sm p-4 bg-white mb-4" style="width: 100%;">
                        <summary class="fw-bold text-danger fs-5">VIH / SIDA</summary>
                        <div class="row mt-3 g-4">
                          <div class="col-md-6">
                            <?php $vihtop = [273 => "PCR de confirmation positive", 274 => "Sérologie VIH de la mere et/ou du pere positive", 275 => "PCR ou Serologie du nourrison positive", 276 => "Sérologie des parents inconnue", 277 => "Serologie VIH de la mere et du père negative pendant la grossesse ou l'allaitement"]; ?>
                            <?php foreach ($vihtop as $id => $label): ?>
                              <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="pcm<?= $id ?>" name="pcmi<?= $id ?>" value="<?= $id ?>"
                                  onchange="toggleVIHSidaCheckbox(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                <label class="form-check-label" for="pcm<?= $id ?>"><?= $label ?></label>
                              </div>
                            <?php endforeach; ?>
                          </div>

                          <div class="col-md-6">
                            <?php $vihbottom = [278 => "Inféction VIH Confirmée", 279 => "Inféction VIH Possible", 280 => "Inféction VIH Probable", 281 => "Inféction VIH peu Probable"]; ?>
                            <?php foreach ($vihbottom as $id => $label): ?>
                              <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="pcm<?= $id ?>" name="pcmi<?= $id ?>" value="<?= $id ?>"
                                  onchange="toggleVIHSidaCheckbox(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                <label class="form-check-label" for="pcm<?= $id ?>"><?= $label ?></label>
                              </div>
                            <?php endforeach; ?>
                          </div>
                        </div>

                        <script>
                          function toggleVIHSidaCheckbox(indicatorId, date, client, service, isChecked) {
                            $.ajax({
                              url: "http://localhost/hie/medisoft/APIs/pcm-red/updateVIHSida.php",
                              type: "GET",
                              data: {
                                value: indicatorId,
                                date: date,
                                client: client,
                                service: service,
                                checked: isChecked ? "true" : "false",
                                type: "checkbox"
                              },
                              success: function(response) {
                                console.log("VIH/SIDA indicator " + indicatorId + " update: " + response.message);
                              },
                              error: function(jXHR, textStatus, errorThrown) {
                                alert("Error updating VIH/SIDA indicator " + indicatorId + ": " + errorThrown);
                              }
                            });
                          }

                          $(document).ready(function() {
                            $.ajax({
                              url: "http://localhost/hie/medisoft/APIs/pcm-red/updateVIHSida.php",
                              type: "GET",
                              data: {
                                action: "get",
                                date: "<?= $date ?>",
                                client: "<?= $code ?>"
                              },
                              success: function(response) {
                                if (response.status === 'success' && response.selected) {
                                  response.selected.forEach(function(indicatorId) {
                                    $("input[type='checkbox'][id='pcm" + indicatorId + "']").prop("checked", true);
                                  });
                                }
                              },
                              error: function(jXHR, textStatus, errorThrown) {
                                console.log("Error retrieving VIH/SIDA selections: " + errorThrown);
                              }
                            });
                          });
                        </script>
                      </details>
                    </div>
                  </div>
                </section>
                <br>
              </div>
              <div class="tab-pane fade" id="GroupName3Div" role="tabpanel" aria-labelledby="GroupName3Div-tab">
                <section class="questions">
                  <div class="row">
                    <div class="col-md-6" style="width: 70vh !important;">
                      <details class="border rounded shadow-sm p-4 bg-white mb-4">
                        <summary class="fw-bold text-success fs-5">État vaccinal à jour</summary>
                        <div class="row mt-3 g-4">
                          <div class="col-12">
                            <?php
                            $vaccinationIndicators = [
                              282 => 'BCG',
                              283 => 'Polio 0',
                              284 => 'Polio 1',
                              285 => 'Pentavalent 1',
                              286 => 'PCV 1',
                              287 => 'Rotavirus 1',
                              288 => 'Vaccination pas à jour'
                            ];
                            ?>

                            <?php foreach ($vaccinationIndicators as $id => $label): ?>
                              <div class="form-check mb-2">
                                <input type="checkbox" class="form-check-input" id="pcm<?= $id ?>" name="pcmi<?= $id ?>" value="<?= $id ?>"
                                  onchange="toggleVaccStatusCheckbox(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                <label class="form-check-label" for="pcm<?= $id ?>"><?= $label ?></label>
                              </div>
                            <?php endforeach; ?>
                          </div>
                        </div>

                        <script>
                          function toggleVaccStatusCheckbox(indicatorId, date, client, service, isChecked) {
                            $.ajax({
                              url: "http://localhost/hie/medisoft/APIs/pcm-red/updateVaccStatus.php",
                              type: "GET",
                              data: {
                                value: indicatorId,
                                date: date,
                                client: client,
                                service: service,
                                checked: isChecked ? "true" : "false",
                                type: "checkbox"
                              },
                              success: function(response) {
                                console.log("Vaccination indicator " + indicatorId + " update: " + response.message);
                              },
                              error: function(jXHR, textStatus, errorThrown) {
                                alert("Error updating vaccination indicator " + indicatorId + ": " + errorThrown);
                              }
                            });
                          }

                          $(document).ready(function() {
                            $.ajax({
                              url: "http://localhost/hie/medisoft/APIs/pcm-red/updateVaccStatus.php",
                              type: "GET",
                              data: {
                                action: "get",
                                date: "<?= $date ?>",
                                client: "<?= $code ?>",
                                service: "<?= $service ?>"
                              },
                              success: function(response) {
                                if (response.status === 'success' && response.selected) {
                                  response.selected.forEach(function(indicatorId) {
                                    $("#pcm" + indicatorId).prop("checked", true);
                                  });
                                }
                              },
                              error: function(jXHR, textStatus, errorThrown) {
                                console.log("Error retrieving vaccination status records: " + errorThrown);
                              }
                            });
                          });
                        </script>
                      </details>
                    </div>
                    <div class="col-md-6" style="width: 70vh !important;">
                      <details class="border rounded shadow-sm p-4 bg-light mb-4" style="width: 100%; max-width: 480px;">
                        <summary class="fw-bold text-dark fs-5">Autres problèmes</summary>
                        <div class="mt-3">
                          <label for="pcm289" class="form-label">Précisez d'autres problèmes de santé:</label>
                          <input type="text" id="pcm289" name="289" class="form-control border-secondary rounded" placeholder="Détaillez ici..."
                            onchange="updateAutresProblemes(289, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.value)" />
                        </div>

                        <script>
                          // Function to update "Autres problèmes" text input via API.
                          function updateAutresProblemes(indicatorId, date, client, service, text) {
                            $.ajax({
                              url: "http://localhost/hie/medisoft/APIs/pcm-red/updateAutresProblemes.php",
                              type: "GET",
                              data: {
                                value: indicatorId,
                                date: date,
                                client: client,
                                service: service,
                                type: "text",
                                data: text
                              },
                              success: function(response) {
                                console.log("Autres problèmes update: " + response.message);
                              },
                              error: function(jXHR, textStatus, errorThrown) {
                                alert("Error updating Autres problèmes: " + errorThrown);
                              }
                            });
                          }

                          // On page load, retrieve the saved "Autres problèmes" record and populate the input box.
                          $(document).ready(function() {
                            $.ajax({
                              url: "http://localhost/hie/medisoft/APIs/pcm-red/updateAutresProblemes.php",
                              type: "GET",
                              data: {
                                action: "get",
                                date: "<?= $date ?>",
                                client: "<?= $code ?>",
                                service: "<?= $service ?>"
                              },
                              success: function(response) {
                                if (response.status === 'success' && response.record !== null) {
                                  $("#pcm289").val(response.record.value);
                                }
                              },
                              error: function(jXHR, textStatus, errorThrown) {
                                console.log("Error retrieving Autres problèmes record: " + errorThrown);
                              }
                            });
                          });
                        </script>
                      </details>
                    </div>
                  </div>
                </section>
              </div>
              <div class="tab-pane fade" id="GroupName4Div" role="tabpanel" aria-labelledby="GroupName4Div-tab">
                <section class="questions">
                  <div class="row">
                    <div class="col-md-6" style="width: 70vh !important;">
                      <details class="border rounded shadow-sm p-4 bg-white mb-4">
                        <summary class="fw-bold text-primary fs-5">Conseiller la mère</summary>
                        <div class="row mt-3 g-3">
                          <?php
                          $conseilMereIndicators = [
                            290 => "Allaitement",
                            291 => "Chauffer l'enfant",
                            296 => "Espacement des naissances",
                            292 => "Conseil sur l'alimentation, position du sein et du traitement à domicile"
                          ];
                          ?>
                          <?php foreach ($conseilMereIndicators as $id => $label): ?>
                            <div class="col-12 form-check">
                              <input class="form-check-input" type="checkbox" id="pcm<?= $id ?>" name="pcmi<?= $id ?>" value="<?= $id ?>"
                                onchange="toggleConseilMereCheckbox(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                              <label class="form-check-label" for="pcm<?= $id ?>"><?= $label ?></label>
                            </div>
                          <?php endforeach; ?>
                        </div>

                        <script>
                          function toggleConseilMereCheckbox(indicatorId, date, client, service, isChecked) {
                            $.ajax({
                              url: "http://localhost/hie/medisoft/APIs/pcm-red/updateConseilMere.php",
                              type: "GET",
                              data: {
                                value: indicatorId,
                                date: date,
                                client: client,
                                service: service,
                                checked: isChecked ? "true" : "false",
                                type: "checkbox"
                              },
                              success: function(response) {
                                console.log("Conseiller la mère indicator " + indicatorId + " update: " + response.message);
                              },
                              error: function(jXHR, textStatus, errorThrown) {
                                alert("Error updating indicator " + indicatorId + ": " + errorThrown);
                              }
                            });
                          }

                          $(document).ready(function() {
                            $.ajax({
                              url: "http://localhost/hie/medisoft/APIs/pcm-red/updateConseilMere.php",
                              type: "GET",
                              data: {
                                action: "get",
                                date: "<?= $date ?>",
                                client: "<?= $code ?>",
                                service: "<?= $service ?>"
                              },
                              success: function(response) {
                                if (response.status === 'success' && response.selected) {
                                  response.selected.forEach(function(indicatorId) {
                                    $("#pcm" + indicatorId).prop("checked", true);
                                  });
                                }
                              },
                              error: function(jXHR, textStatus, errorThrown) {
                                console.log("Error retrieving 'Conseiller la mère' records: " + errorThrown);
                              }
                            });
                          });
                        </script>
                      </details>
                    </div>
                    <div class="col-md-6" style="width: 70vh !important;">
                      <details class="border rounded shadow-sm p-4 bg-light mb-4">
                        <summary class="fw-bold text-primary fs-5">Quand revenir Immédiatement</summary>
                        <div class="row mt-3">
                          <div class="col-12">
                            <?php
                            $revenirIndicators = [
                              293 => "Ne s'alimente pas bien",
                              294 => "Devient plus malade",
                              295 => "Développe de la fièvre",
                              296 => "Respire rapidement",
                              297 => "Respire difficilement",
                              298 => "Sang dans les selles"
                            ];
                            ?>

                            <?php foreach ($revenirIndicators as $id => $label): ?>
                              <div class="form-check mb-2">
                                <input
                                  type="checkbox"
                                  class="form-check-input"
                                  id="pcm<?= $id ?>"
                                  name="pcmi<?= $id ?>"
                                  value="<?= $id ?>"
                                  onchange="toggleRevenirCheckbox(<?= $id ?>, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                                <label class="form-check-label" for="pcm<?= $id ?>"><?= $label ?></label>
                              </div>
                            <?php endforeach; ?>
                          </div>
                        </div>

                        <script>
                          function toggleRevenirCheckbox(indicatorId, date, client, service, isChecked) {
                            $.ajax({
                              url: "http://localhost/hie/medisoft/APIs/pcm-red/updateRevenirImmediatement.php",
                              type: "GET",
                              data: {
                                value: indicatorId,
                                date: date,
                                client: client,
                                service: service,
                                checked: isChecked ? "true" : "false",
                                type: "checkbox"
                              },
                              success: function(response) {
                                console.log("✅ Indicator " + indicatorId + " updated: " + response.message);
                              },
                              error: function(jXHR, textStatus, errorThrown) {
                                alert("❌ Failed to update indicator " + indicatorId + ": " + errorThrown);
                              }
                            });
                          }

                          $(document).ready(function() {
                            $.ajax({
                              url: "http://localhost/hie/medisoft/APIs/pcm-red/updateRevenirImmediatement.php",
                              type: "GET",
                              data: {
                                action: "get",
                                date: "<?= $date ?>",
                                client: "<?= $code ?>",
                                service: "<?= $service ?>"
                              },
                              success: function(response) {
                                if (response.status === 'success' && Array.isArray(response.selected)) {
                                  response.selected.forEach(function(indicatorId) {
                                    $("#pcm" + indicatorId).prop("checked", true);
                                  });
                                }
                              },
                              error: function(jXHR, textStatus, errorThrown) {
                                console.log("❌ Failed to load existing indicators: " + errorThrown);
                              }
                            });
                          });
                        </script>
                      </details>
                    </div>
                  </div>
                </section>
              </div>
              <div class="tab-pane fade" id="GroupName5Div" role="tabpanel" aria-labelledby="GroupName5Div-tab">
                <section class="questions">
                  <div class="row">
                    <div class="col-md-4" style="width: 40vh !important;">
                      <details class="border rounded shadow-sm p-3 mb-4 bg-white" style="width: 100%; max-width: 400px;">
                        <summary class="fw-bold text-primary fs-5">Réfère à</summary>

                        <div class="mt-3">
                          <label for="pcm299" class="form-label">Entrez la structure ou destination :</label>
                          <input type="text" id="pcm299" name="299" class="form-control form-control-sm"
                            placeholder="Entrez le texte ici"
                            onchange="updateRefer('<?= $date ?>','<?= $code ?>','<?= $service ?>', this.value)" />
                        </div>

                        <script>
                          function updateRefer(date, client, service, value) {
                            $.ajax({
                              url: "http://localhost/hie/medisoft/APIs/pcm-red/updateRefer.php",
                              type: "GET",
                              data: {
                                value: 299,
                                date: date,
                                client: client,
                                service: service,
                                type: "text",
                                data: value
                              },
                              success: function(response) {
                                console.log("Réfère à updated:", response.message);
                              },
                              error: function(jXHR, textStatus, errorThrown) {
                                alert("Error updating Réfère à: " + errorThrown);
                              }
                            });
                          }

                          $(document).ready(function() {
                            $.ajax({
                              url: "http://localhost/hie/medisoft/APIs/pcm-red/updateRefer.php",
                              type: "GET",
                              data: {
                                action: "get",
                                date: "<?= $date ?>",
                                client: "<?= $code ?>",
                                service: "<?= $service ?>"
                              },
                              success: function(response) {
                                if (response.status === 'success' && response.value !== null) {
                                  $("#pcm299").val(response.value);
                                }
                              },
                              error: function(jXHR, textStatus, errorThrown) {
                                console.log("Error retrieving Réfère à:", errorThrown);
                              }
                            });
                          });
                        </script>
                      </details>
                    </div>
                    <div class="col-md-4" style="width: 40vh !important;">
                      <details class="border rounded shadow-sm p-3 bg-light w-100 mb-4">
                        <summary class="fw-bold text-primary fs-6">Visite de suivi (date)</summary>

                        <div class="mt-3">
                          <label for="pcm300" class="form-label fw-semibold">Date prévue de visite</label>
                          <input type="date"
                            class="form-control w-100"
                            id="pcm300"
                            name="300"
                            onchange="updateVisite(300, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.value)" />
                        </div>

                        <script>
                          function updateVisite(indicatorId, date, client, service, data) {
                            $.ajax({
                              url: "http://localhost/hie/medisoft/APIs/pcm-red/updateVisite.php",
                              type: "GET",
                              data: {
                                value: indicatorId,
                                date: date,
                                client: client,
                                service: service,
                                type: "text",
                                data: data
                              },
                              success: function(response) {
                                console.log("Visite de suivi update:", response.message);
                              },
                              error: function(jXHR, textStatus, errorThrown) {
                                alert("Error updating Visite de suivi: " + errorThrown);
                              }
                            });
                          }

                          $(document).ready(function() {
                            $.ajax({
                              url: "http://localhost/hie/medisoft/APIs/pcm-red/updateVisite.php",
                              type: "GET",
                              data: {
                                action: "get",
                                date: "<?= $date ?>",
                                client: "<?= $code ?>",
                                service: "<?= $service ?>"
                              },
                              success: function(response) {
                                if (response.status === 'success' && response.record) {
                                  $("#pcm300").val(response.record.value);
                                }
                              },
                              error: function(jXHR, textStatus, errorThrown) {
                                console.log("Error retrieving Visite de suivi:", errorThrown);
                              }
                            });
                          });
                        </script>
                      </details>
                    </div>
                    <div class="col-md-4" style="width: 40vh !important;">
                      <details class="card shadow-sm border rounded mb-4 p-3" style="width: 100%; float: left;">
                        <summary class="fw-bold d-flex align-items-center gap-2">
                          Fait le (date):
                          <input type="checkbox" id="pcm301" name="pcm301" value="301"
                            onchange="toggleFaitLeCheckbox(301, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
                          <span>Résultats</span>
                        </summary>

                        <div class="table-responsive mt-3">
                          <table class="table table-bordered table-sm">
                            <tbody>
                              <?php
                              $indicators = [
                                302 => 'Amélioré',
                                303 => 'Détérioré',
                                304 => 'Stationnaire',
                                305 => 'Non documenté',
                                306 => 'Décédé'
                              ];
                              foreach ($indicators as $id => $label) {
                                $isChecked = mysqli_num_rows(mysqli_query($link, "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=$id")) > 0 ? 'checked' : '';
                                echo '
                                            <tr>
                                                <td>
                                                    <input type="checkbox" id="pcm' . $id . '" name="pcmi' . $id . '" value="' . $id . '" ' . $isChecked . '
                                                        onchange="toggleFaitLeCheckbox(' . $id . ', \'' . $date . '\', \'' . $code . '\', \'' . $service . '\', this.checked)">
                                                    <label for="pcm' . $id . '"> ' . $label . '</label>
                                                </td>
                                            </tr>';
                              }
                              ?>
                            </tbody>
                          </table>
                        </div>

                        <script>
                          function toggleFaitLeCheckbox(indicatorId, date, client, service, isChecked) {
                            $.ajax({
                              url: "http://localhost/hie/medisoft/APIs/pcm-red/updateFaitLe.php",
                              type: "GET",
                              data: {
                                value: indicatorId,
                                date: date,
                                client: client,
                                service: service,
                                checked: isChecked ? "true" : "false",
                                type: "checkbox"
                              },
                              success: function(response) {
                                console.log("Fait le indicator " + indicatorId + " updated:", response.message);
                              },
                              error: function(xhr, status, error) {
                                alert("Error updating indicator " + indicatorId + ": " + error);
                              }
                            });
                          }

                          $(document).ready(function() {
                            $.ajax({
                              url: "http://localhost/hie/medisoft/APIs/pcm-red/updateFaitLe.php",
                              type: "GET",
                              data: {
                                action: "get",
                                date: "<?= $date ?>",
                                client: "<?= $code ?>",
                                service: "<?= $service ?>"
                              },
                              success: function(response) {
                                if (response.status === 'success' && response.selected) {
                                  response.selected.forEach(function(id) {
                                    $('#pcm' + id).prop('checked', true);
                                  });
                                }
                              },
                              error: function(xhr, status, error) {
                                console.log("Error fetching Fait le selections:", error);
                              }
                            });
                          });
                        </script>
                      </details>
                    </div>
                  </div>
                </section>
              </div>
              <div class="tab-pane fade" id="GroupName6Div" role="tabpanel" aria-labelledby="GroupName6Div-tab">
                <section class="questions">
                  <div class="row">
                    <div class="col-md-4">
                      NOM, PRENOM ET SIGNATURE DU PRESTATAIRE
                    </div>
                    <div class="col-md-4">
                      NOM, PRENOM ET SIGNATURE DU PRESTATAIRE
                    </div>
                  </div>
                </section>
              </div>
              <div class="tab-pane fade" id="GroupName7Div" role="tabpanel" aria-labelledby="GroupName7Div-tab">
                Historique
              </div>
              <div class="border border-danger mt-1 shadow rounded">
                <?php require_once __DIR__ . '/../app/views/manage_invoice.php'; ?>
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