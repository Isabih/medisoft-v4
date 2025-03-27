<!DOCTYPE html>
<html lang="en">
<?php
session_start();
$service = $_GET['service'];
$date = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
$code = isset($_GET['client_id']) ? trim($_GET['client_id']) : 1;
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

          <!-- <div class="col-md-3 m-1 bg-white border border-dark "></div> -->
          <!-- <div class="col-md-9 mt-1 mx-2 bg-white shadow-sm"></div> -->
          <div class="col-md-11 m-2 bg-white  ">
            <div class="row">
              <div class="col-md-1 m-2 shadow pt-2 rounded border border-secondary"><?php if ($service == 7) echo substr('PCMI', 0, 8) . "..."; ?></div>
              <button class="col-md-2 btn btn-primary m-2">Patient History (RHIE)</button>
              <button class="col-md-2 btn btn-info m-2">Fiche MUSA</button>
              <button class="col-md-2 btn btn-info m-2">Fiche du Patient</button>
              <button class="col-md-1 btn btn-info m-2">Dr's Note</button>
              <button class="col-md-1 btn btn-info m-2">Edit</button>
              <button class="col-md-2 btn btn-warning m-2">Complete</button>
            </div>
          </div>
          <div class="col-md-12 mt-1 mx-1 bg-white shadow-sm">
            <div class="d-flex align-items-start">
              <div class="nav flex-column nav-pills p-4 bg-danger me-3 rounded" id="v-pills-tab" role="tablist" aria-orientation="vertical">
                <div class="nav-link mb-1">dddddddddddddd</div>
                <button class="nav-link mb-1 active" id="v-pills-home-tab" data-bs-toggle="pill"
                 data-bs-target="#v-pills-home" type="button" role="tab"
                 aria-controls="v-pills-home" aria-selected="true">Consultation (drugs,acts,diag,..)</button>
                <button class="nav-link mb-1" id="v-pills-profile-tab" data-bs-toggle="pill" 
                data-bs-target="#v-pills-profile" type="button" role="tab" 
                aria-controls="v-pills-profile" aria-selected="false">Possibilité d'infection Bactérienne,Diarrhée</button>
                <button class="nav-link mb-1" id="v-pills-messages-tab" data-bs-toggle="pill"
                 data-bs-target="#v-pills-messages" type="button" role="tab"
                 aria-controls="v-pills-messages" aria-selected="false">Problème d'alimentation,VIH/SIDA</button>
                <button class="nav-link mb-1" id="v-pills-settings-tab" data-bs-toggle="pill" 
                data-bs-target="#v-pills-settings" type="button" role="tab"
                 aria-controls="v-pills-settings" aria-selected="false">Etat vaccinal à jour,Autres problèmes &tem;</button>
                <button class="nav-link mb-1" id="v-pills-settings-tab" data-bs-toggle="pill" 
                data-bs-target="#v-pills-settings" type="button" role="tab" 
                aria-controls="v-pills-settings" aria-selected="false">Conseilller la mère,Quand revenir Immédiatement</button>
                <button class="nav-link mb-1" id="v-pills-settings-tab" data-bs-toggle="pill" 
                data-bs-target="#v-pills-settings" type="button" role="tab" 
                aria-controls="v-pills-settings" aria-selected="false">Réfère à,Visite de suivi (date),Fait le (date):resultats</button>
                <div class="nav-link mb-1">dddddddddddddd</div>
                <button class="nav-link mb-1" id="v-pills-settings-tab" data-bs-toggle="pill" 
                data-bs-target="#v-pills-settings" type="button" role="tab" 
                aria-controls="v-pills-settings" aria-selected="false">
                NOM, PRENOM ET SIGNATURE DU PRESTATAIRE</button>
                <div class="nav-link mb-1">dddddddddddddd</div>

                <button class="nav-link mb-1 bg-success" id="v-pills-settings-tab" data-bs-toggle="pill"
                 data-bs-target="#v-pills-settings" type="button" role="tab" 
                 aria-controls="v-pills-settings" aria-selected="false">Historique</button>
              </div>
              <div class="tab-content ml-5" id="v-pills-tabContent">
                <div class="tab-pane fade show mr-4 active" id="v-pills-home" role="tabpanel" aria-labelledby="v-pills-home-tab">
                  <?php
                  require_once __DIR__ . '/sections/tabs-consult.php';
                  ?>
                </div>
                <div class="tab-pane fade" id="v-pills-profile" role="tabpanel" aria-labelledby="v-pills-profile-tab">
                <section class="questions">
							<details style="width:60%;float:left;">
								<summary>Possibilité d'infection Bactérienne ou maladie grave</summary>
								<table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
								    <tr bgcolor="#FFF">
								        <td scope="col">
								            <!-- Checkbox for indicator 223 -->
								            <input type="checkbox" id="pcm223" name="pcm223" value="223" 
								                   onchange="toggleBactCheckbox(223, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm223"> Incapacité de se nourrir</label><br>
								            
								            <!-- Checkbox for indicator 224 -->
								            <input type="checkbox" id="pcm224" name="pcm224" value="224" 
								                   onchange="toggleBactCheckbox(224, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm224"> Convulsion</label><br>
								            
								            *Fréquence respiratoire: &nbsp;<?= red_input_box($date, $code, 225); ?>/Minute <br>
								            
								            <!-- Checkbox for indicator 226 -->
								            <input type="checkbox" id="pcm226" name="pcm226" value="226" 
								                   onchange="toggleBactCheckbox(226, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm226"> Respiration rapide</label><br>
								            
								            NOM, PRENOM ET SIGNATURE DU PRESTATAIRE
								            <label for="pcm228"> Tirage sous-costal grave</label><br>
								            <input type="checkbox" id="pcm228" name="pcm228" value="228" 
								                   onchange="toggleBactCheckbox(228, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm228"> Battements des ailles du nez</label><br>
								            
								            <input type="checkbox" id="pcm229" name="pcm229" value="229" 
								                   onchange="toggleBactCheckbox(229, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm229"> Geignements</label><br>
								            
								            <input type="checkbox" id="pcm230" name="pcm230" value="230" 
								                   onchange="toggleBactCheckbox(230, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm230"> Fontanelle bombée</label><br>
								            
								            <input type="checkbox" id="pcm231" name="pcm231" value="231" 
								                   onchange="toggleBactCheckbox(231, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm231"> Ecoulement du pus de l'oreille</label><br>
								            
								            <input type="checkbox" id="pcm232" name="pcm232" value="232" 
								                   onchange="toggleBactCheckbox(232, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm232"> Rougeur omblicale s'étendants a la peau</label><br>
								            
								            <input type="checkbox" id="pcm233" name="pcm233" value="233" 
								                   onchange="toggleBactCheckbox(233, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm233"> Temp ≥ 37,5°C ou < 35,5°C</label><br>
								            
								            <input type="checkbox" id="pcm234" name="pcm234" value="234" 
								                   onchange="toggleBactCheckbox(234, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm234"> Pustule cutanees nombreuse ou severes</label><br>
								            
								            <input type="checkbox" id="pcm235" name="pcm235" value="235" 
								                   onchange="toggleBactCheckbox(235, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm235"> Léthargique ou inconsient</label><br>
								            
								            <input type="checkbox" id="pcm236" name="pcm236" value="236" 
								                   onchange="toggleBactCheckbox(236, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm236"> Movement Inferieurs à la normale</label><br>
								        </td>
								    </tr>
								    <tr bgcolor="#FEFEFE">
								        <td scope="col">
								            <input type="checkbox" id="pcm237" name="pcm237" value="237" 
								                   onchange="toggleBactCheckbox(237, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm237"> Possibilité d'infection bactérienne <br> grave ou maladie grave</label><br>
								            
								            <input type="checkbox" id="pcm238" name="pcm238" value="238" 
								                   onchange="toggleBactCheckbox(238, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm238"> Infection bactérienne locale</label><br>
								            
								            <input type="checkbox" id="pcm239" name="pcm239" value="239" 
								                   onchange="toggleBactCheckbox(239, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
								            <label for="pcm239"> Infection bactérienne peu probable</label><br>
								        </td>
								    </tr>
								</table>

								<script>
								// Function to update bacterial infection checkboxes via API.
								function toggleBactCheckbox(indicatorId, date, client, service, isChecked) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateBact.php",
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
								            console.log("Bacterial infection checkbox (" + indicatorId + ") update: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating bacterial infection checkbox: " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve all checked bacterial infection indicator IDs and mark the corresponding checkboxes as checked.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateBact.php",
								        type: "GET",
								        data: {
								            action: "get",
								            date: "<?= $date ?>",
								            client: "<?= $code ?>"
								        },
								        success: function(response) {
								            if(response.status === 'success' && response.selected) {
								                response.selected.forEach(function(indicatorId) {
								                    $("input[type='checkbox'][id='pcm" + indicatorId + "']").prop("checked", true);
								                });
								            }
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            console.log("Error retrieving bacterial infection selections: " + errorThrown);
								        }
								    });
								});
								</script>
							</details>
							<details style="width:35%;float:left;">
							    <summary>Diarrhée</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <!-- Replace the old checkbox and input for indicator 240/241 with the following radio group -->
											<label for="diarrhee_oui" style="float:left;margin-left:5px;">Oui&nbsp;</label>
											<input type="radio" id="diarrhee_oui" name="diarrhee_group" value="oui" 
											       onclick="updateDiarrheeOuiNo('oui', '')" />
											<label for="diarrhee_no" style="float:left;margin-left:5px;">No&nbsp;</label>
											<input type="radio" id="diarrhee_no" name="diarrhee_group" value="no" 
											       onclick="updateDiarrheeOuiNo('no', $('#diarrhee_days').val())" />
											<br><br>
											<input type="text" id="diarrhee_days" style="width:45px;padding:2px;border-radius:5px;border:0px;" placeholder="Jours"
											       onchange="if($('#diarrhee_no').is(':checked')) { updateDiarrheeOuiNo('no', this.value); }" />
							                <?= red_input_box($date, $code, 242, '') ?>
							                <label for="Signes2"> Diarhée durant 14 jours ou plus</label><br>
							                <!-- Checkbox for indicator 243 -->
							                <input type="checkbox" id="pcm243" name="pcm243" value="243"
							                       onchange="toggleDiarrheeCheckbox(243, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes3"> Sang dans les selles</label><br>
							                <!-- Checkbox for indicator 244 -->
							                <input type="checkbox" id="pcm244" name="pcm244" value="244"
							                       onchange="toggleDiarrheeCheckbox(244, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes4"> Léthargique ou inconsient</label><br>
							                <!-- Checkbox for indicator 245 -->
							                <input type="checkbox" id="pcm245" name="pcm245" value="245"
							                       onchange="toggleDiarrheeCheckbox(245, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes4"> Agité et irritable</label><br>
							                <!-- Checkbox for indicator 246 -->
							                <input type="checkbox" id="pcm246" name="pcm246" value="246"
							                       onchange="toggleDiarrheeCheckbox(246, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes4"> Les yeux enfoncés</label><br>
							                <!-- Checkbox for indicator 247 -->
							                <input type="checkbox" id="pcm247" name="pcm247" value="247"
							                       onchange="toggleDiarrheeCheckbox(247, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes4"> Boit avidement Pli cutane s'efface</label><br>
							                <!-- Checkbox for indicator 248 -->
							                <input type="checkbox" id="pcm248" name="pcm248" value="248"
							                       onchange="toggleDiarrheeCheckbox(248, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes4"> Très lentement</label><br>
							                <!-- Checkbox for indicator 249 -->
							                <input type="checkbox" id="pcm249" name="pcm249" value="249"
							                       onchange="toggleDiarrheeCheckbox(249, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes4"> Lentement</label><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							            <td scope="col">
							                <!-- Checkbox for indicator 250 -->
							                <input type="checkbox" id="pcm250" name="pcm250" value="250"
							                       onchange="toggleDiarrheeCheckbox(250, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes4"> Déshydratation Sévère</label><br>
							                <!-- Checkbox for indicator 251 -->
							                <input type="checkbox" id="pcm251" name="pcm251" value="251"
							                       onchange="toggleDiarrheeCheckbox(251, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes4"> Signes Evident de Déshydratation </label><br>
							                <!-- Checkbox for indicator 252 -->
							                <input type="checkbox" id="pcm252" name="pcm252" value="252"
							                       onchange="toggleDiarrheeCheckbox(252, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes4"> Pas de Déshydratation</label><br>
							                <!-- Checkbox for indicator 253 -->
							                <input type="checkbox" id="pcm253" name="pcm253" value="253"
							                       onchange="toggleDiarrheeCheckbox(253, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes4"> Diarhée Persistante Grave</label><br>
							                <!-- Checkbox for indicator 254 -->
							                <input type="checkbox" id="pcm254" name="pcm254" value="254"
							                       onchange="toggleDiarrheeCheckbox(254, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="Signes4"> Diarhée Sanglante</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
								// Function to handle the Oui/No radio buttons for Diarrhée.
								// When "Oui" is selected, we call the API with type "radio_oui_no" and no days value.
								// When "No" is selected, we pass the value from the days input box.
								function updateDiarrheeOuiNo(option, days) {
								    var daysVal = (option === 'no') ? days : '';
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateDiarrhee.php",
								        type: "GET",
								        data: {
								            value: 240,  // Always use indicator 240 for this record.
								            date: "<?= $date ?>",
								            client: "<?= $code ?>",
								            service: "<?= $service ?>",
								            type: "radio_oui_no",
								            days: daysVal
								        },
								        success: function(response) {
								            console.log("Diarrhée Oui/No update: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating Diarrhée Oui/No: " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve the Diarrhée records and pre-check the radio buttons for indicator 240.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateDiarrhee.php",
								        type: "GET",
								        data: {
								            action: "get",
								            date: "<?= $date ?>",
								            client: "<?= $code ?>"
								        },
								        success: function(response) {
								            if(response.status === 'success' && response.selected) {
								                response.selected.forEach(function(rec) {
								                    if(rec.pcmid == 240) {
								                        // If a record exists for indicator 240.
								                        if(rec.value && rec.value.trim() != "") {
								                            // If the "value" is non-empty, then "No" was selected.
								                            $("#diarrhee_no").prop("checked", true);
								                            $("#diarrhee_days").val(rec.value);
								                        } else {
								                            // Otherwise, "Oui" was selected.
								                            $("#diarrhee_oui").prop("checked", true);
								                        }
								                    } else {
								                        // For all other indicators in Diarrhée, keep the existing logic.
								                        $("input[type='checkbox'][id='pcm" + rec.pcmid + "']").prop("checked", true);
								                    }
								                });
								            }
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            console.log("Error retrieving Diarrhée selections: " + errorThrown);
								        }
								    });
								});
							</script>

						</section>
                </div>
                <div class="tab-pane fade" id="v-pills-messages" role="tabpanel" aria-labelledby="v-pills-messages-tab">
                <section class="questions">
							<details style="width:65%;float:left;">
							    <summary>Problème d'alimentation et d'insuffisance pondérale</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <label><b>RECHERCHE LES DIFFUCULTES A SE NOURRIR</b></label><br>
							                <label>Combien de tetees en 24h: 
							                    <input type="text" style="width:45px;padding:2px;border-radius:5px;border:0px;" 
							                           id="pcm255" name="255" 
							                           onchange="updateAlim(255, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'text', this.value)" />
							                </label><br><br>
							                <input type="text" style="width:45px;padding:2px;border-radius:5px;border:0px;" 
							                       id="pcm256" name="256" 
							                       onchange="updateAlim(256, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'text', this.value)" />
							                <label> Allaitement au sein moins de 8 fois/ jours</label><br>
							                <input type="checkbox" id="pcm257" value="257" 
							                       onchange="updateAlim(257, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Reçoit d'autres aliments ou liquides</label><br>
							                <input type="checkbox" id="pcm258" value="258" 
							                       onchange="updateAlim(258, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Poids faible pour l'Âge</label><br><br>
							                <input type="checkbox" id="pcm259" value="259" 
							                       onchange="updateAlim(259, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Lésions buccales (Muguet)</label><br><br>
							            </td>
							            <td>
							                <input type="checkbox" id="pcm263" value="263" 
							                       onchange="updateAlim(263, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Menton touche le sein </label><br>
							                <input type="checkbox" id="pcm264" value="264" 
							                       onchange="updateAlim(264, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Bouche gradement ouverte</label><br>
							                <input type="checkbox" id="pcm265" value="265" 
							                       onchange="updateAlim(265, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Lèvre inferieur éversé</label><br><br>
							                <label> vers l'exterieur</label><br><br>
							                <input type="checkbox" id="pcm266" value="266" 
							                       onchange="updateAlim(266, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> L'aréole plus visible au dessus</label><br>
							                <label>- <b>Prise de sein:</b></label><br>
							                <input type="checkbox" id="pcm267" value="267" 
							                       onchange="updateAlim(267, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Bonne</label>
							                <input type="checkbox" id="pcm268" value="268" 
							                       onchange="updateAlim(268, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Mauvaise</label>
							                <input type="checkbox" id="pcm269" value="269" 
							                       onchange="updateAlim(269, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Pas du tout</label><br><br>
							                <label>- <b>Succion</b></label><br>
							                <input type="checkbox" id="pcm270" value="270" 
							                       onchange="updateAlim(270, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Efficace</label>
							                <input type="checkbox" id="pcm271" value="271" 
							                       onchange="updateAlim(271, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Non-Efficace</label>
							                <input type="checkbox" id="pcm272" value="272" 
							                       onchange="updateAlim(272, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Pas du tout</label><br><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							            <td scope="col" colspan="2">
							                <input type="checkbox" id="pcm260" value="260" 
							                       onchange="updateAlim(260, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Possibilité d'infection bactérienne grave ou maladie grave</label><br>
							                <input type="checkbox" id="pcm261" value="261" 
							                       onchange="updateAlim(261, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Problème d'alimentation et du poids faible pour l'Âge</label><br>
							                <input type="checkbox" id="pcm262" value="262" 
							                       onchange="updateAlim(262, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', 'checkbox', this.checked)" />
							                <label> Pas de probléme d'alimentation et pas de poids faible pour l'Âge</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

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
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateAlim.php",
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
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateAlim.php",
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
							<details style="width:32%;float:left;">
							    <summary>VIH/SIDA</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <input type="checkbox" id="pcm273" name="pcmi273" value="273" 
							                       onchange="toggleVIHSidaCheckbox(273, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm273">PCR de confirmation positive</label><br>
							                <input type="checkbox" id="pcm274" name="pcmi274" value="274" 
							                       onchange="toggleVIHSidaCheckbox(274, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm274">Sérologie VIH de la mere et/ou du pere positive</label><br>
							                <input type="checkbox" id="pcm275" name="pcmi275" value="275" 
							                       onchange="toggleVIHSidaCheckbox(275, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm275">PCR ou Serologie du nourrison positive</label><br>
							                <input type="checkbox" id="pcm276" name="pcmi276" value="276" 
							                       onchange="toggleVIHSidaCheckbox(276, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm276">Sérologie des parents inconue</label><br>
							                <input type="checkbox" id="pcm277" name="pcmi277" value="277" 
							                       onchange="toggleVIHSidaCheckbox(277, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm277">Serologie VIH de la mere et du père negative pendant la grossesse ou l'allaitement</label><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							            <td scope="col">
							                <input type="checkbox" id="pcm278" name="pcmi278" value="278" 
							                       onchange="toggleVIHSidaCheckbox(278, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm278">Inféction VIH Confirmée</label><br>
							                <input type="checkbox" id="pcm279" name="pcmi279" value="279" 
							                       onchange="toggleVIHSidaCheckbox(279, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm279">Inféction VIH Possible</label><br>
							                <input type="checkbox" id="pcm280" name="pcmi280" value="280" 
							                       onchange="toggleVIHSidaCheckbox(280, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm280">Inféction VIH Probable</label><br>
							                <input type="checkbox" id="pcm281" name="pcmi281" value="281" 
							                       onchange="toggleVIHSidaCheckbox(281, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm281">Inféction VIH peu Probable</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
							// Function to update VIH/SIDA checkbox via API.
							function toggleVIHSidaCheckbox(indicatorId, date, client, service, isChecked) {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateVIHSida.php",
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

							// On page load, retrieve all saved VIH/SIDA records and pre-check the corresponding checkboxes.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateVIHSida.php",
							        type: "GET",
							        data: {
							            action: "get",
							            date: "<?= $date ?>",
							            client: "<?= $code ?>"
							        },
							        success: function(response) {
							            if(response.status === 'success' && response.selected) {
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
						</section>
          </div>
                <div class="tab-pane fade" id="v-pills-settings" role="tabpanel" aria-labelledby="v-pills-settings-tab">
                 <section class="questions">
							<details style="width:40%;float:left;">
							    <summary>Etat vaccinal à jour</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <!-- BCG -->
							                <input type="checkbox" id="pcm282" name="pcmi282" value="282" 
							                       onchange="toggleVaccStatusCheckbox(282, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm282"> BCG</label><br>
							                <!-- Polio: 0 and 1 -->
							                <label>Polio:</label><br>
							                0 <input type="checkbox" id="pcm283" name="pcmi283" value="283" 
							                       onchange="toggleVaccStatusCheckbox(283, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                1 <input type="checkbox" id="pcm284" name="pcmi284" value="284" 
							                       onchange="toggleVaccStatusCheckbox(284, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" /><br><br>
							                <label>Pentavalent:</label><br>
							                <input type="checkbox" id="pcm285" name="pcmi285" value="285" 
							                       onchange="toggleVaccStatusCheckbox(285, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label style="float:left;margin-left:5px;"> 1</label><br><br>
							                <label>PCV:</label><br>
							                <input type="checkbox" id="pcm286" name="pcmi286" value="286" 
							                       onchange="toggleVaccStatusCheckbox(286, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label style="float:left;margin-left:5px;"> 1</label><br><br>
							                <label>Rotavirus:</label><br>
							                <input type="checkbox" id="pcm287" name="pcmi287" value="287" 
							                       onchange="toggleVaccStatusCheckbox(287, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label style="float:left;margin-left:5px;"> 1</label>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							            <td scope="col">
							                <input type="checkbox" id="pcm288" name="pcmi288" value="288" 
							                       onchange="toggleVaccStatusCheckbox(288, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm288"> Vaccination pas à jour</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
							// Function to update vaccination status checkbox via API.
							function toggleVaccStatusCheckbox(indicatorId, date, client, service, isChecked) {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateVaccStatus.php",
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

							// On page load, retrieve all saved vaccination status records and pre-check the corresponding checkboxes.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateVaccStatus.php",
							        type: "GET",
							        data: {
							            action: "get",
							            date: "<?= $date ?>",
							            client: "<?= $code ?>",
							            service: "<?= $service ?>"
							        },
							        success: function(response) {
							            if(response.status === 'success' && response.selected) {
							                response.selected.forEach(function(indicatorId) {
							                    $("input[type='checkbox'][id='pcm" + indicatorId + "']").prop("checked", true);
							                });
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving vaccination status records: " + errorThrown);
							        }
							    });
							});
							</script>
							<details style="width:40%;float:left;">
							    <summary>Autres problèmes</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <!-- Text input for "Autres problèmes" (indicator 289) -->
							                <input type="text" id="pcm289" name="289" style="width:95%; padding:2px; border-radius:5px; border:1px solid #ccc;" 
							                       onchange="updateAutresProblemes(289, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.value)" />
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
							// Function to update "Autres problèmes" text input via API.
							function updateAutresProblemes(indicatorId, date, client, service, text) {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateAutresProblemes.php",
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
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateAutresProblemes.php",
							        type: "GET",
							        data: {
							            action: "get",
							            date: "<?= $date ?>",
							            client: "<?= $code ?>",
							            service: "<?= $service ?>"
							        },
							        success: function(response) {
							            if(response.status === 'success' && response.record !== null) {
							                $("#pcm289").val(response.record.value);
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving Autres problèmes record: " + errorThrown);
							        }
							    });
							});
							</script>
						</section> 
                </div>
                <div class="tab-pane fade" id="v-pills-settings" role="tabpanel" aria-labelledby="v-pills-settings-tab">
                <section class="questions">
							<details style="width:30%;float:left;">
							    <summary>Conseiller la mère</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <input type="checkbox" id="pcm290" name="pcmi290" value="290" 
							                       onchange="toggleConseilMereCheckbox(290, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm290"> Allaitement</label><br>
							                <input type="checkbox" id="pcm291" name="pcmi291" value="291" 
							                       onchange="toggleConseilMereCheckbox(291, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm291"> Chauffer l'enfant</label><br>
							                <input type="checkbox" id="pcm296" name="pcmi296" value="296" 
							                       onchange="toggleConseilMereCheckbox(296, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm296"> Espacement des naissances</label><br>
							                <input type="checkbox" id="pcm292" name="pcmi292" value="292" 
							                       onchange="toggleConseilMereCheckbox(292, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm292"> Conseil sur l'alimentation, position du sein et du traitement à domicile</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
							// Function to update "Conseiller la mère" checkboxes via API.
							function toggleConseilMereCheckbox(indicatorId, date, client, service, isChecked) {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateConseilMere.php",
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

							// On page load, retrieve all saved "Conseiller la mère" records and pre-check the corresponding checkboxes.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateConseilMere.php",
							        type: "GET",
							        data: {
							            action: "get",
							            date: "<?= $date ?>",
							            client: "<?= $code ?>",
							            service: "<?= $service ?>"
							        },
							        success: function(response) {
							            if(response.status === 'success' && response.selected) {
							                response.selected.forEach(function(indicatorId) {
							                    $("input[type='checkbox'][id='pcm" + indicatorId + "']").prop("checked", true);
							                });
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving 'Conseiller la mère' records: " + errorThrown);
							        }
							    });
							});
							</script>
							<details style="width:35%;float:left;">
							    <summary>Quand revenir Immédiatement</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <input type="checkbox" id="pcm293" name="pcmi293" value="293" 
							                       onchange="toggleRevenirCheckbox(293, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm293"> Ne s'alimente pas bien</label><br>
							                <input type="checkbox" id="pcm294" name="pcmi294" value="294" 
							                       onchange="toggleRevenirCheckbox(294, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm294"> De vient plus malade</label><br>
							                <input type="checkbox" id="pcm295" name="pcmi295" value="295" 
							                       onchange="toggleRevenirCheckbox(295, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm295"> Développe de la fièvre</label><br>
							                <input type="checkbox" id="pcm296" name="pcmi296" value="296" 
							                       onchange="toggleRevenirCheckbox(296, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm296"> Respire rapidement</label><br>
							                <input type="checkbox" id="pcm297" name="pcmi297" value="297" 
							                       onchange="toggleRevenirCheckbox(297, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm297"> Respire difficilement</label><br>
							                <input type="checkbox" id="pcm298" name="pcmi298" value="298" 
							                       onchange="toggleRevenirCheckbox(298, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm298"> Sang dans les selles</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
							// Function to update "Quand revenir Immédiatement" checkbox via API.
							function toggleRevenirCheckbox(indicatorId, date, client, service, isChecked) {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateRevenirImmediatement.php",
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
							            console.log("Revenir Immédiatement indicator " + indicatorId + " update: " + response.message);
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            alert("Error updating indicator " + indicatorId + ": " + errorThrown);
							        }
							    });
							}

							// On page load, retrieve all saved "Quand revenir Immédiatement" records and pre-check the corresponding checkboxes.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateRevenirImmediatement.php",
							        type: "GET",
							        data: {
							            action: "get",
							            date: "<?= $date ?>",
							            client: "<?= $code ?>",
							            service: "<?= $service ?>"
							        },
							        success: function(response) {
							            if(response.status === 'success' && response.selected) {
							                response.selected.forEach(function(indicatorId) {
							                    $("input[type='checkbox'][id='pcm" + indicatorId + "']").prop("checked", true);
							                });
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving 'Quand revenir Immédiatement' records: " + errorThrown);
							        }
							    });
							});
							</script>
						</section>
                </div>
                <div class="tab-pane fade" id="v-pills-settings" role="tabpanel" aria-labelledby="v-pills-settings-tab">
                <section class="questions">
							<details style="width:27%;float:left;">
							    <summary>Réfère à</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr>
							            <td>
							                <input type="text" id="pcm299" name="299" 
							                       style="width:90%; padding:2px; border-radius:5px; border:1px solid #ccc;"
							                       placeholder="Entrez le texte ici"
							                       onchange="updateRefer('<?= $date ?>','<?= $code ?>','<?= $service ?>', this.value)" />
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
							function updateRefer(date, client, service, value) {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateRefer.php",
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
							            console.log("Réfère à updated: " + response.message);
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            alert("Error updating Réfère à: " + errorThrown);
							        }
							    });
							}

							// On page load, retrieve the saved value for "Réfère à" and populate the input box.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateRefer.php",
							        type: "GET",
							        data: {
							            action: "get",
							            date: "<?= $date ?>",
							            client: "<?= $code ?>",
							            service: "<?= $service ?>"
							        },
							        success: function(response) {
							            if(response.status === 'success' && response.value !== null) {
							                $("#pcm299").val(response.value);
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving Réfère à: " + errorThrown);
							        }
							    });
							});
							</script>
							<details style="width:30%;float:left;">
							    <summary>Visite de suivi (date)</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td>
							                <input type="text" id="pcm300" name="300" style="width:100px; padding:2px; border-radius:5px; border:1px solid #ccc;"
							                       onchange="updateVisite(300, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.value)" />
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
							// Function to update Visite de suivi via API.
							function updateVisite(indicatorId, date, client, service, data) {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateVisite.php",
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
							            console.log("Visite de suivi update: " + response.message);
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            alert("Error updating Visite de suivi: " + errorThrown);
							        }
							    });
							}

							// On page load, retrieve the saved Visite de suivi value and pre-populate the input.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateVisite.php",
							        type: "GET",
							        data: {
							            action: "get",
							            date: "<?= $date ?>",
							            client: "<?= $code ?>",
							            service: "<?= $service ?>"
							        },
							        success: function(response) {
							            if(response.status === 'success' && response.record) {
							                $("#pcm300").val(response.record.value);
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving Visite de suivi: " + errorThrown);
							        }
							    });
							});
							</script>
							<details style="width:40%;float:left;">
							    <summary>
							        Fait le (date): 
							        <input type="checkbox" id="pcm301" name="pcm301" value="301" 
							               onchange="toggleFaitLeCheckbox(301, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							        resultats
							    </summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <input type="checkbox" id="pcm302" name="pcm302" value="302" 
							                       onchange="toggleFaitLeCheckbox(302, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm302">Amélioré</label><br>
							                <input type="checkbox" id="pcm303" name="pcm303" value="303" 
							                       onchange="toggleFaitLeCheckbox(303, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm303">Détélioré</label><br>
							                <input type="checkbox" id="pcm304" name="pcm304" value="304" 
							                       onchange="toggleFaitLeCheckbox(304, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm304">Stationnaire</label><br>
							                <input type="checkbox" id="pcm305" name="pcm305" value="305" 
							                       onchange="toggleFaitLeCheckbox(305, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm305">Non documenté</label><br>
							                <input type="checkbox" id="pcm306" name="pcm306" value="306" 
							                       onchange="toggleFaitLeCheckbox(306, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm306">Décédé</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
							// Function to update "Fait le" checkboxes via API.
							function toggleFaitLeCheckbox(indicatorId, date, client, service, isChecked) {
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateFaitLe.php",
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
							            console.log("Fait le indicator " + indicatorId + " update: " + response.message);
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            alert("Error updating Fait le indicator " + indicatorId + ": " + errorThrown);
							        }
							    });
							}

							// On page load, retrieve all saved "Fait le" records and pre-check the corresponding checkboxes.
							$(document).ready(function(){
							    $.ajax({
							        url: "http://localhost/RHIE-medisoft/APIs/pcm/updateFaitLe.php",
							        type: "GET",
							        data: {
							            action: "get",
							            date: "<?= $date ?>",
							            client: "<?= $code ?>",
							            service: "<?= $service ?>"
							        },
							        success: function(response) {
							            if(response.status === 'success' && response.selected) {
							                response.selected.forEach(function(indicatorId) {
							                    $("input[type='checkbox'][id='pcm" + indicatorId + "']").prop("checked", true);
							                });
							            }
							        },
							        error: function(jXHR, textStatus, errorThrown) {
							            console.log("Error retrieving Fait le records: " + errorThrown);
							        }
							    });
							});
							</script>
						</section>
                </div>
                <div class="tab-pane fade" id="v-pills-settings" role="tabpanel" aria-labelledby="v-pills-settings-tab">
                <section class="questions">
							<details style="width:52%;float:left;">
								<summary>NOM, PRENOM ET SIGNATURE DU PRESTATAIRE</summary>
								<table width="94%" border="1" cellspacing="0" cellpadding="0">
									<tr bgcolor="#FFF">
										<center>
											<?php
											echo '<span style="font-size:20px; margin:15px;">' . $fullname . '</span>';
											?>
										</center>
									</tr>
									<tr bgcolor="#FEFEFE">
										<center>
											<?php
											$sig = "SELECT * FROM signatures WHERE client_id='$use_id'";
											$retval = mysqli_query($link, $sig);
											if (!$retval) {
												die('Could not get data: ' . mysqli_error($link));
											}
											while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
												$sign = $row['signature'];
												$z = explode('=', $sign);
												$y = $z[1];
												$w = explode('&', $y);
												$t = $w[0];
												echo '<img style="width:150px; height:49px;border:0px solid #f00; background-color:#fff;" src="../' . $t . '"/>';
											}
											?>
										</center>
									</tr>
								</table>
							</details>
					</section>
                </div>
                <div class="tab-pane fade" id="v-pills-settings" role="tabpanel" aria-labelledby="v-pills-settings-tab">
                  
                </div>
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