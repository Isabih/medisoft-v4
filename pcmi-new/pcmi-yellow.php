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
              <div class="nav flex-column nav-pills bg-warning p-4 me-3 rounded" id="v-pills-tab" role="tablist" aria-orientation="vertical">
                <div class="nav-link mb-1">dddddddddddddd</div>
                <button class="nav-link mb-1 active" id="v-pills-home-tab" data-bs-toggle="pill" data-bs-target="#v-pills-home" type="button" role="tab" aria-controls="v-pills-home" aria-selected="true">Consultation (drugs,acts,diag,..)</button>
                <button class="nav-link mb-1" id="v-pills-profile-tab" data-bs-toggle="pill" data-bs-target="#v-pills-profile" type="button" role="tab" aria-controls="v-pills-profile" aria-selected="false">Rechercher une maladie grave,d'une petit poids</button>
                <button class="nav-link mb-1" id="v-pills-messages-tab" data-bs-toggle="pill" data-bs-target="#v-pills-messages" type="button" role="tab" aria-controls="v-pills-messages" aria-selected="false">rechercher d'une Infection oculaire,l'ictère néonatal</button>
                <button class="nav-link mb-1" id="v-pills-settings-tab" data-bs-toggle="pill" data-bs-target="#v-pills-sida" type="button" role="tab" aria-controls="v-pills-sida" aria-selected="false">VIH/SIDA,Diffucltès d'alimentation</button>
                <button class="nav-link mb-1" id="v-pills-settings-tab" data-bs-toggle="pill" data-bs-target="#v-pills-settings" type="button" role="tab" aria-controls="v-pills-settings" aria-selected="false">Evaluer l'allaitement</button>
                <button class="nav-link mb-1" id="v-pills-settings-tab" data-bs-toggle="pill" data-bs-target="#v-pills-settings" type="button" role="tab" aria-controls="v-pills-settings" aria-selected="false">Etat vaccinal à jour,Autres problèmes</button>
                <div class="nav-link mb-1">dddddddddddddd</div>
                <button class="nav-link mb-1" id="v-pills-settings-tab" data-bs-toggle="pill" data-bs-target="#v-pills-settings" type="button" role="tab" aria-controls="v-pills-settings" aria-selected="false">Conseilller la mère,Quand revenir Immédiatement</button>
                <div class="nav-link mb-1">dddddddddddddd</div>

                <button class="nav-link mb-1 bg-success" id="v-pills-settings-tab" data-bs-toggle="pill" data-bs-target="#v-pills-settings" type="button" role="tab" aria-controls="v-pills-settings" aria-selected="false">Réfère à,Rendez-vous de suivi,resultats</button>
              </div>
              <div class="tab-content ml-5" id="v-pills-tabContent">
                <div class="tab-pane fade show mr-4 active" id="v-pills-home" role="tabpanel" aria-labelledby="v-pills-home-tab">
                  <?php
                  require_once __DIR__ . '/sections/tabs-consult.php';
                  ?>
                </div>
                <div class="tab-pane fade" id="v-pills-profile" role="tabpanel" aria-labelledby="v-pills-profile-tab">
                <section class="questions">
							<details style="width:50%;float:left;">
							    <summary>Rechercher une maladie grave</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <input type="checkbox" id="pcm310" name="pcmi310" value="310" 
							                       onchange="toggleMaladieGraveCheckbox(310, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm310"> Convulsion</label><br>
							                <input type="checkbox" id="pcm311" name="pcmi311" value="311" 
							                       onchange="toggleMaladieGraveCheckbox(311, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm311"> Incapable de s'alimenter</label><br>
							                <input type="checkbox" id="pcm312" name="pcmi312" value="312" 
							                       onchange="toggleMaladieGraveCheckbox(312, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm312"> Respiration rapide (≥ 60 resp/min)</label><br>
							                <input type="checkbox" id="pcm313" name="pcmi313" value="313" 
							                       onchange="toggleMaladieGraveCheckbox(313, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm313"> Tirage sous-costal grave</label><br>
							                <input type="checkbox" id="pcm314" name="pcmi314" value="314" 
							                       onchange="toggleMaladieGraveCheckbox(314, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm314"> Geignement expiratoire</label><br>
							                <input type="checkbox" id="pcm315" name="pcmi315" value="315" 
							                       onchange="toggleMaladieGraveCheckbox(315, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm315"> Movement si stimulation </label><br>
							                <input type="checkbox" id="pcm316" name="pcmi316" value="316" 
							                       onchange="toggleMaladieGraveCheckbox(316, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm316"> Pas de mouvement même à la stimulation </label><br>
							                <input type="checkbox" id="pcm317" name="pcmi317" value="317" 
							                       onchange="toggleMaladieGraveCheckbox(317, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm317"> Température ≥ 37,5 °C</label><br>
							                <input type="checkbox" id="pcm318" name="pcmi318" value="318" 
							                       onchange="toggleMaladieGraveCheckbox(318, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm318"> Température < 35,5 °C</label><br>
							                <input type="checkbox" id="pcm319" name="pcmi319" value="319" 
							                       onchange="toggleMaladieGraveCheckbox(319, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm319"> Rougeur omblical s'étendants à la peau</label><br>
							                <input type="checkbox" id="pcm320" name="pcmi320" value="320" 
							                       onchange="toggleMaladieGraveCheckbox(320, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm320"> pustules cutanées</label><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							            <td scope="col">
							                <input type="checkbox" id="pcm321" name="pcmi321" value="321" 
							                       onchange="toggleMaladieGraveCheckbox(321, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm321"> Infection bactérienne grave ou maladie grave</label><br>
							                <input type="checkbox" id="pcm322" name="pcmi322" value="322" 
							                       onchange="toggleMaladieGraveCheckbox(322, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm322"> Infection bactérienne locale</label><br>
							                <input type="checkbox" id="pcm323" name="pcmi323" value="323" 
							                       onchange="toggleMaladieGraveCheckbox(323, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm323"> Hypothermie modérée</label><br>
							                <input type="checkbox" id="pcm324" name="pcmi324" value="324" 
							                       onchange="toggleMaladieGraveCheckbox(324, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm324"> Infection bactérienne peu probable et pas d'hypothérmie</label><br>
							                <br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
								// Function to update Maladie Grave checkboxes via API.
								function toggleMaladieGraveCheckbox(indicatorId, date, client, service, isChecked) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateMaladieGrave.php",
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
								            console.log("Maladie grave checkbox (" + indicatorId + ") update: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating Maladie grave checkbox: " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve all saved Maladie Grave records and pre-check the corresponding checkboxes.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateMaladieGrave.php",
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
								            console.log("Error retrieving Maladie grave selections: " + errorThrown);
								        }
								    });
								});
							</script>
							<details style="width:35%;float:left;">
							    <summary>Recherche d'une petit poids</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <input type="checkbox" id="pcm325" name="pcmi325" value="325"
							                       onchange="togglePetitPoidsCheckbox(325, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm325"> Poids actuel: < 1500g</label><br>
							                <input type="checkbox" id="pcm326" name="pcmi326" value="326"
							                       onchange="togglePetitPoidsCheckbox(326, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm326"> entre 1500g et 2500g</label><br>
							                <input type="checkbox" id="pcm327" name="pcmi327" value="327"
							                       onchange="togglePetitPoidsCheckbox(327, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm327"> ≥ 2500g</label><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							            <td scope="col">
							                <input type="checkbox" id="pcm328" name="pcmi328" value="328"
							                       onchange="togglePetitPoidsCheckbox(328, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm328"> Trés Petit Poids</label><br>
							                <input type="checkbox" id="pcm329" name="pcmi329" value="329"
							                       onchange="togglePetitPoidsCheckbox(329, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm329"> Petit Poids</label><br>
							                <input type="checkbox" id="pcm330" name="pcmi330" value="330"
							                       onchange="togglePetitPoidsCheckbox(330, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm330"> Pas de Petit Poids</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
								// Function to update "Recherche d'une petit poids" checkboxes via API.
								function togglePetitPoidsCheckbox(indicatorId, date, client, service, isChecked) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updatePetitPoids.php",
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
								            console.log("Petit Poids indicator " + indicatorId + " update: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating Petit Poids indicator " + indicatorId + ": " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve all saved Petit Poids records and pre-check corresponding checkboxes.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updatePetitPoids.php",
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
								            console.log("Error retrieving Petit Poids selections: " + errorThrown);
								        }
								    });
								});
							</script>
						</section>
                </div>
                <div class="tab-pane fade" id="v-pills-messages" role="tabpanel" aria-labelledby="v-pills-messages-tab">
                <section class="questions">
							<details style="width:35%;float:left;">
							    <summary>Recherche d'une Infection oculaire</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <input type="checkbox" id="pcm331" name="pcmi331" value="331"
							                       onchange="toggleInfectionOculaireCheckbox(331, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm331"> Yeux anflés</label><br>
							                <input type="checkbox" id="pcm332" name="pcmi332" value="332"
							                       onchange="toggleInfectionOculaireCheckbox(332, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm332"> Yeux pulerents</label><br>
							                <input type="checkbox" id="pcm333" name="pcmi333" value="333"
							                       onchange="toggleInfectionOculaireCheckbox(333, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm333">Pas d'Yeux enflés ni pulurents</label><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							            <td scope="col">
							                <input type="checkbox" id="pcm334" name="pcmi334" value="334"
							                       onchange="toggleInfectionOculaireCheckbox(334, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm334"> Gonococcie Oculaire Probable </label><br>
							                <input type="checkbox" id="pcm335" name="pcmi335" value="335"
							                       onchange="toggleInfectionOculaireCheckbox(335, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm335"> Conjoctivite</label><br>
							                <input type="checkbox" id="pcm336" name="pcmi336" value="336"
							                       onchange="toggleInfectionOculaireCheckbox(336, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm336"> Pas d'infection occulaire</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
								// Function to update Infection Oculaire checkboxes via API.
								function toggleInfectionOculaireCheckbox(indicatorId, date, client, service, isChecked) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateInfectionOculaire.php",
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
								            console.log("Infection Oculaire checkbox (" + indicatorId + ") update: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating Infection Oculaire checkbox: " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve all saved Infection Oculaire records and pre-check corresponding checkboxes.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateInfectionOculaire.php",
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
								            console.log("Error retrieving Infection Oculaire selections: " + errorThrown);
								        }
								    });
								});
							</script>
							<details style="width:35%;float:left;">
							    <summary>Rechercher l'ictère néonatal</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <input type="checkbox" id="pcm337" name="pcmi337" value="337" 
							                       onchange="toggleIctereNeonatalCheckbox(337, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm337"> Quand la jaunisse a-t-elle apparu? < 24h de vie</label><br>
							                <input type="checkbox" id="pcm338" name="pcmi338" value="338" 
							                       onchange="toggleIctereNeonatalCheckbox(338, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm338"> > 24 h de vie</label><br>
							                <input type="checkbox" id="pcm339" name="pcmi339" value="339" 
							                       onchange="toggleIctereNeonatalCheckbox(339, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm339"> mains & pieds</label><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							            <td scope="col">
							                <input type="checkbox" id="pcm340" name="pcmi340" value="340" 
							                       onchange="toggleIctereNeonatalCheckbox(340, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm340"> Ictère grave </label><br>
							                <input type="checkbox" id="pcm341" name="pcmi341" value="341" 
							                       onchange="toggleIctereNeonatalCheckbox(341, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm341"> Ictère</label><br>
							                <input type="checkbox" id="pcm342" name="pcmi342" value="342" 
							                       onchange="toggleIctereNeonatalCheckbox(342, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm342"> Pas d'Ictère</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
								// Function to update Ictère Néonatal checkboxes via API.
								function toggleIctereNeonatalCheckbox(indicatorId, date, client, service, isChecked) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateIctereNeonatal.php",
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
								            console.log("Ictère Néonatal indicator " + indicatorId + " update: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating Ictère Néonatal indicator " + indicatorId + ": " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve all saved Ictère Néonatal records and pre-check corresponding checkboxes.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateIctereNeonatal.php",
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
								            console.log("Error retrieving Ictère Néonatal selections: " + errorThrown);
								        }
								    });
								});
							</script>
						</section>
              </div>
                <div class="tab-pane fade" id="v-pills-sida" role="tabpanel" aria-labelledby="v-pills-sida-tab">
           <section class="questions">
							    <details style="width:40%;float:left;">
							    <summary>VIH/SIDA</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <input type="checkbox" id="pcm343" name="pcmi343" value="343" 
							                       onchange="toggleVIHSidaCheckbox(343, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm343"> Mère et/ou Père séropositif</label><br>
							                <input type="checkbox" id="pcm344" name="pcmi344" value="344" 
							                       onchange="toggleVIHSidaCheckbox(344, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm344"> Sérologie des 2 parents inconue</label><br>
							                <input type="checkbox" id="pcm345" name="pcmi345" value="345" 
							                       onchange="toggleVIHSidaCheckbox(345, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm345">Un parent séronégatif, l'autre Inconnu</label><br>
							                <input type="checkbox" id="pcm346" name="pcmi346" value="346" 
							                       onchange="toggleVIHSidaCheckbox(346, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm346">Sérologie des 2 parents négative</label><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							            <td scope="col">
							                <input type="checkbox" id="pcm347" name="pcmi347" value="347" 
							                       onchange="toggleVIHSidaCheckbox(347, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm347"> Transmission VIH Possible </label><br>
							                <input type="checkbox" id="pcm348" name="pcmi348" value="348" 
							                       onchange="toggleVIHSidaCheckbox(348, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm348"> Transmisssion VIH Probable</label><br>
							                <input type="checkbox" id="pcm349" name="pcmi349" value="349" 
							                       onchange="toggleVIHSidaCheckbox(349, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm349"> Transmission VIH Peu Probable</label><br>
							            </td>
							        </tr>
							      </table>
							      </details>

							     <script>
								  // Function to update VIH/SIDA checkboxes via API.
								  function toggleVIHSidaCheckbox(indicatorId, date, client, service, isChecked) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateVIH_SIDA.php",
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

								// On page load, retrieve all saved VIH/SIDA records and pre-check corresponding checkboxes.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateVIH_SIDA.php",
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
								            console.log("Error retrieving VIH/SIDA selections: " + errorThrown);
								        }
								    });
								});
							</script>
							<details style="width:35%;float:left;">
							    <summary>Diffucltès d'alimentation </summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col">
							                <input type="checkbox" id="pcm350" name="pcmi350" value="350" 
							                       onchange="toggleAlimentationCheckbox(350, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm350"> Incapable de se nourrir </label><br>
							                <input type="checkbox" id="pcm351" name="pcmi351" value="351" 
							                       onchange="toggleAlimentationCheckbox(351, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm351"> Incapable de têter</label><br>
							                <input type="checkbox" id="pcm352" name="pcmi352" value="352" 
							                       onchange="toggleAlimentationCheckbox(352, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm352">Mauvaise prise de sein</label><br>
							                <input type="checkbox" id="pcm353" name="pcmi353" value="353" 
							                       onchange="toggleAlimentationCheckbox(353, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm353">Pas de succion </label><br>
							                <input type="checkbox" id="pcm354" name="pcmi354" value="354" 
							                       onchange="toggleAlimentationCheckbox(354, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm354">Succion non efficace</label><br>
							                <input type="checkbox" id="pcm355" name="pcmi355" value="355" 
							                       onchange="toggleAlimentationCheckbox(355, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm355"> Reçoit d'autres aliments ou liquides Observer dans la bouche</label><br>
							                <input type="checkbox" id="pcm356" name="pcmi356" value="356" 
							                       onchange="toggleAlimentationCheckbox(356, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm356"> Muguet</label><br>
							                <input type="checkbox" id="pcm357" name="pcmi357" value="357" 
							                       onchange="toggleAlimentationCheckbox(357, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm357">Malformation au niveau dela bouche (bec de lièvre,...)</label><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							            <td scope="col">
							                <input type="checkbox" id="pcm358" name="pcmi358" value="358" 
							                       onchange="toggleAlimentationCheckbox(358, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm358"> Maladie ou infection bactérienne grave </label><br>
							                <input type="checkbox" id="pcm359" name="pcmi359" value="359" 
							                       onchange="toggleAlimentationCheckbox(359, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm359"> Problème d'alimentation </label><br>
							                <input type="checkbox" id="pcm360" name="pcmi360" value="360" 
							                       onchange="toggleAlimentationCheckbox(360, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm360"> Pas de problème d'alimentation </label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
								// Function to update "Difficultés d'alimentation" checkboxes via API.
								function toggleAlimentationCheckbox(indicatorId, date, client, service, isChecked) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateAlimentation.php",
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
								            console.log("Alimentation indicator " + indicatorId + " update: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating Alimentation indicator " + indicatorId + ": " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve all saved Alimentation records and pre-check corresponding checkboxes.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateAlimentation.php",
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
								            console.log("Error retrieving Alimentation selections: " + errorThrown);
								        }
								    });
								});
							</script>
						</section>
                </div>
                <div class="tab-pane fade" id="v-pills-settings" role="tabpanel" aria-labelledby="v-pills-settings-tab">
                <section class="questions">
							<details style="width:35%;float:left;">
							    <summary>Evaluer l'allaitement</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col" colspan="2">
							                <input type="checkbox" id="pcm361" name="pcmi361" value="361" 
							                       onchange="toggleAllaitementCheckbox(361, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm361"> Le menton touche le sein</label><br>
							                <input type="checkbox" id="pcm362" name="pcmi362" value="362" 
							                       onchange="toggleAllaitementCheckbox(362, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm362"> La bouche grandement ouverte </label><br>
							                <input type="checkbox" id="pcm363" name="pcmi363" value="363" 
							                       onchange="toggleAllaitementCheckbox(363, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm363"> lèvre inférieur éversée vers l'exterieur</label><br>
							                <input type="checkbox" id="pcm364" name="pcmi364" value="364" 
							                       onchange="toggleAllaitementCheckbox(364, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm364"> L'aréole plus visible au dessus qu'au dessous</label><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							            <td>
							                <div style="display: flex;">
							                	<label for="Signes2"> Prise de sein </label><br>
							                	<input type="checkbox" id="pcm365" name="pcmi365" value="365" 
							                       onchange="toggleAllaitementCheckbox(365, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                </div>
							                <div style="display: flex;">
							                	<label for="pcm365" style="float:left;margin-left:5px;"> Bonne </label>
							                	<input type="checkbox" id="pcm366" name="pcmi366" value="366" 
							                       onchange="toggleAllaitementCheckbox(366, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                </div>
							                <div style="display: flex;">
							                	<label for="pcm366" style="float:left;margin-left:5px;"> Mauvaise </label>
							                	<input type="checkbox" id="pcm367" name="pcmi367" value="367" 
							                       onchange="toggleAllaitementCheckbox(367, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                </div>
							                <label for="pcm367" style="float:left;margin-left:5px;"> Pas du tout</label> <br> <br>
							                <div style="display: flex;">
							                	<label for="Signes2">Succion </label><br>
							                	<input type="checkbox" id="pcm368" name="pcmi368" value="368" 
							                       onchange="toggleAllaitementCheckbox(368, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                </div>
							                <div style="display: flex;">
							                	<label for="pcm368" style="float:left;margin-left:5px;"> Efficace </label>
							                	<input type="checkbox" id="pcm369" name="pcmi369" value="369" 
							                       onchange="toggleAllaitementCheckbox(369, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                </div>
							                <div style="display: flex;">
							                	<label for="pcm369" style="float:left;margin-left:5px;"> Non-Efficace </label>
							                	<input type="checkbox" id="pcm370" name="pcmi370" value="370" 
							                       onchange="toggleAllaitementCheckbox(370, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                </div>
							                <label for="pcm370" style="float:left;margin-left:5px;"> Pas du tout</label> <br> <br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
								// Function to update Allaitement checkboxes via API.
								function toggleAllaitementCheckbox(indicatorId, date, client, service, isChecked) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateAllaitement.php",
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
								            console.log("Allaitement indicator " + indicatorId + " update: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating Allaitement indicator " + indicatorId + ": " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve all saved Allaitement records and pre-check the corresponding checkboxes.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateAllaitement.php",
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
								            console.log("Error retrieving Allaitement selections: " + errorThrown);
								        }
								    });
								});
							</script>
						</section>
                </div>
                <div class="tab-pane fade" id="v-pills-settings" role="tabpanel" aria-labelledby="v-pills-settings-tab">
                <section class="questions">
							<details style="width:35%;float:left;">
							    <summary>Etat vaccinal à jour </summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col" colspan="2">
							                <input type="checkbox" id="pcm371" name="pcmi371" value="371" 
							                       onchange="toggleEtatVaccinalCheckbox(371, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm371"> BCG</label><br>
							                <input type="checkbox" id="pcm372" name="pcmi372" value="372" 
							                       onchange="toggleEtatVaccinalCheckbox(372, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm372"> Polio 0 </label><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							            <td scope="col">
							                <input type="checkbox" id="pcm373" name="pcmi373" value="373" 
							                       onchange="toggleEtatVaccinalCheckbox(373, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm373"> Vaccination pas à jour</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
								// Function to update Etat Vaccinal checkboxes via API.
								function toggleEtatVaccinalCheckbox(indicatorId, date, client, service, isChecked) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateEtatVaccinal.php",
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
								            console.log("Etat Vaccinal indicator " + indicatorId + " update: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating Etat Vaccinal indicator " + indicatorId + ": " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve all saved Etat Vaccinal records and pre-check corresponding checkboxes.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateEtatVaccinal.php",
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
								            console.log("Error retrieving Etat Vaccinal selections: " + errorThrown);
								        }
								    });
								});
							</script>
							<details style="width:32%;float:left;">
								<summary>Autres problèmes</summary>
								<table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
									<tr bgcolor="#FFF">
										<?php yellow_input_box($date, $code, 374); ?>

									</tr>
									<tr bgcolor="#FEFEFE">

									</tr>
								</table>
							</details>
						</section>
                </div>
                <div class="tab-pane fade" id="v-pills-settings" role="tabpanel" aria-labelledby="v-pills-settings-tab">
                <section class="questions">
							<details style="width:35%;float:left;">
							    <summary>Conseils à la mère ou tuteur</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col" rowspan="2">
							                <input type="checkbox" id="pcm375" name="pcmi375" value="375"
							                       onchange="toggleConseilsCheckbox(375, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm375"> Allaitement</label><br>
							                <input type="checkbox" id="pcm376" name="pcmi376" value="376"
							                       onchange="toggleConseilsCheckbox(376, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm376"> Garde le nouveau-é à</label><br>
							                <input type="checkbox" id="pcm377" name="pcmi377" value="377"
							                       onchange="toggleConseilsCheckbox(377, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm377"> Espacement des naissances </label><br>
							                <input type="checkbox" id="pcm378" name="pcmi378" value="378"
							                       onchange="toggleConseilsCheckbox(378, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm378"> Soins du nouveau-né à domicile</label><br>
							                <input type="checkbox" id="pcm379" name="pcmi379" value="379"
							                       onchange="toggleConseilsCheckbox(379, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm379"> Quand revenir</label><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							        </tr>
							    </table>
							</details>

							<script>
								// Function to update Conseils à la mère ou tuteur checkboxes via API.
								function toggleConseilsCheckbox(indicatorId, date, client, service, isChecked) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateConseils.php",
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
								            console.log("Conseils checkbox (" + indicatorId + ") update: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating Conseils checkbox: " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve all saved Conseils records and pre-check corresponding checkboxes.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateConseils.php",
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
								            console.log("Error retrieving Conseils selections: " + errorThrown);
								        }
								    });
								});
							</script>
							<details style="width:35%;float:left;">
							    <summary>Quand revenir immédiatement</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col" rowspan="2">
							                <input type="checkbox" id="pcm380" name="pcmi380" value="380"
							                       onchange="toggleQuandRevenirCheckbox(380, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm380"> S'alimente difficilement </label><br>
							                <input type="checkbox" id="pcm381" name="pcmi381" value="381"
							                       onchange="toggleQuandRevenirCheckbox(381, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm381"> Devient plus malade</label><br>
							                <input type="checkbox" id="pcm382" name="pcmi382" value="382"
							                       onchange="toggleQuandRevenirCheckbox(382, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm382"> Dèveloppe de la fièvre</label><br>
							                <input type="checkbox" id="pcm383" name="pcmi383" value="383"
							                       onchange="toggleQuandRevenirCheckbox(383, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm383"> Respire rapidement</label><br>
							                <input type="checkbox" id="pcm384" name="pcmi384" value="384"
							                       onchange="toggleQuandRevenirCheckbox(384, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm384"> Respire Léthargique</label><br>
							                <input type="checkbox" id="pcm385" name="pcmi385" value="385"
							                       onchange="toggleQuandRevenirCheckbox(385, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm385"> Respiration difficile</label><br>
							                <input type="checkbox" id="pcm386" name="pcmi386" value="386"
							                       onchange="toggleQuandRevenirCheckbox(386, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm386"> L'abdomen semble froid</label><br>
							            </td>
							        </tr>
							    </table>
							</details>

							<script>
								// Function to update Quand Revenir checkbox via API.
								function toggleQuandRevenirCheckbox(indicatorId, date, client, service, isChecked) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateQuandRevenir.php",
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
								            console.log("Quand revenir checkbox (" + indicatorId + ") update: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating Quand revenir checkbox: " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve all saved Quand Revenir records and pre-check corresponding checkboxes.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateQuandRevenir.php",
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
								            console.log("Error retrieving Quand revenir selections: " + errorThrown);
								        }
								    });
								});
							</script>
						</section>
                </div>
                <div class="tab-pane fade" id="v-pills-settings" role="tabpanel" aria-labelledby="v-pills-settings-tab">
                <section class="questions">
							<details style="width:27%;float:left;">
								<summary>Référé à</summary>
								<table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
									<?= yellow_input_box($date, $code, 387); ?>
								</table>
							</details>
							<details style="width:30%;float:left;">
								<summary>Rendez-vous de suivi (date)</summary>
								<table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
									<tr bgcolor="#FFF">
										<?= yellow_input_box($date, $code, 388); ?>
									</tr>
									<tr bgcolor="#FEFEFE">

									</tr>
								</table>
							</details>
							<details style="width:40%;float:left;">
							    <summary>Fait le (date): <?= yellow_check_box($date, $code, 389, ''); ?> resultats</summary>
							    <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">
							        <tr bgcolor="#FFF">
							            <td scope="col" rowspan="2">
							                <input type="checkbox" id="pcm390" name="pcmi390" value="390"
							                       onchange="toggleFaitLeCheckbox(390, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm390"> Amélioré</label><br>
							                <input type="checkbox" id="pcm391" name="pcmi391" value="391"
							                       onchange="toggleFaitLeCheckbox(391, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm391"> Détélioré</label><br>
							                <input type="checkbox" id="pcm392" name="pcmi392" value="392"
							                       onchange="toggleFaitLeCheckbox(392, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm392"> Stationaire </label><br>
							                <input type="checkbox" id="pcm393" name="pcmi393" value="393"
							                       onchange="toggleFaitLeCheckbox(393, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm393"> Non documenté</label><br>
							                <input type="checkbox" id="pcm394" name="pcmi394" value="394"
							                       onchange="toggleFaitLeCheckbox(394, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>', this.checked)" />
							                <label for="pcm394"> Décédé</label><br>
							            </td>
							        </tr>
							        <tr bgcolor="#FEFEFE">
							        </tr>
							    </table>
							</details>

							<script>
								// Function to update Fait le (date) checkboxes via API.
								function toggleFaitLeCheckbox(indicatorId, date, client, service, isChecked) {
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateFaitLeDate.php",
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
								            console.log("Fait le checkbox (" + indicatorId + ") update: " + response.message);
								        },
								        error: function(jXHR, textStatus, errorThrown) {
								            alert("Error updating Fait le checkbox: " + errorThrown);
								        }
								    });
								}

								// On page load, retrieve all saved Fait le (date) records and pre-check corresponding checkboxes.
								$(document).ready(function(){
								    $.ajax({
								        url: "http://localhost/RHIE-medisoft/APIs/pcm/yellow/updateFaitLeDate.php",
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
								            console.log("Error retrieving Fait le selections: " + errorThrown);
								        }
								    });
								});
							</script>
						</section>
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