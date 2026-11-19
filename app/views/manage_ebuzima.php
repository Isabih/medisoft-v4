<?php require __DIR__ . '/manage_adress.php' ?>

<form method="POST" action="app/controllers/EbuzimaController.php" class="row g-6 mx-1 rounded">

  <div class="col-md-12 d-flex rounded mb-2">
    <div id="documentNumberContainer" class="position-relative col-md-3">
      <input type="text" id="documentNumber" name="identification_number" placeholder="search by NIDA" maxlength="16" class="form-control border border-secondary mb-2">
      <input type="hidden" id="doctype" name="identification_type" class="form-control border border-secondary mb-2" placeholder="SELECT A NAME">
    </div>
    <!-- select insurance  -->
    <div id="documentNumberContainer" class="position-relative col-md-3">
      <select id="insurance_id" name="insurance_id" onchange="toggleInsurance()" class="form-control border border-secondary mb-2">
        <option value="">Select Insurance</option>
        <?php foreach ($insurances as $insurance): ?>
          <option value="<?= $insurance['id']; ?>"><?= $insurance['insurance']; ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <div class="col-md-4">
    <input type="date" name="date" class="form-control border border-secondary mb-2" value="<?php echo date('Y-m-d') ?>">
    <div id="musa" style="display: none;">
      <?php
      if (file_exists($file)):
      ?>
      <?php
        $id = $familyInfo[0]->id;
        if (empty($id))
          echo '<input style="font-size:16px;" class="form-control border border-secondary mb-2" autocomplete="off" value="" type="text" size="50" name="insurance_code" onKeyup="getVote2(this.value)"/>';
        else
          echo '<input style="font-size:16px;" class="form-control border border-secondary mb-2" autocomplete="off" value="' . $id . '" type="text" size="50" name="insurance_code" onKeyup="getVote2(this.value)" />';
      else:
      ?>
        <input style="font-size:16px;" class="form-control border border-secondary mb-2" autocomplete="off" value="" type="text" size="50" name="insurance_code" onKeyup="getVote2(this.value)" placeholder="ID number/ Application Number(if no ID)" autofocus="autofocus" />
      <?php endif; ?>
      <input id="benes_name" type="text" size="50" class="form-control border border-secondary mb-2" placeholder="Select a Name" onclick="showSuggestions(this.value, 'bene');" autocomplete="off">
      <div id="bene_suggestions" class="list-group position-fixed" style="z-index: 1; width: 32%; overflow: auto; max-height: 200px;background:#069;"></div>
      <input id="famille" type="text" name="famille" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY CBHI ID" onchange="compareInputs()">
    </div>
    <input type="text" name="main_insured_id_number" class="form-control border border-secondary mb-2" placeholder="Main Insured Insurance Number">
    <input type="text" name="insurance_number" class="form-control border border-secondary mb-2" placeholder="Insurance Number">
    <input type="text" name="main_insured" class="form-control border border-secondary mb-2" placeholder="Main Insured">
    <select style="font-size:13px;" class="form-control border border-secondary my-2 mr-2" name="orientation">
      <option value="">Orientation</option>
      <option value="Antenatal Care">Antenatal Care</option>
      <option value="Circumcision Procedure">Circumcision Procedure</option>
      <option value="Community Health Workers">Community Health Workers</option>
      <option value="Dental Care">Dental Care</option>
      <option value="IMCI OPD Consultation">IMCI OPD Consultation</option>
      <option value="Inpatient Consultation">Inpatient Consultation</option>
      <option value="Materninty Consultation">Materninty Consultation</option>
      <option value="Mental Health Care">Mental Health Care</option>
      <option value="Minor Surgery">Minor Surgery</option>
      <option value="NCD">NCD</option>
      <option value="Nursing Station">Nursing Station</option>
      <option value="OPD Consultation">OPD Consultation</option>
      <option value="PF">PF</option>
      <option value="Primary Eye Care">Primary Eye Care</option>
      <option value="Immunisation">Immunisation</option>
      <option value="Reception">Reception</option>
    </select>
    <!-- <select id="orientations" name="orientation" class="form-control border border-secondary my-2" required>
      <option value="">Select a Orientation</option>
    </select> -->
    <select style="font-size:13px;" class="form-control border border-secondary my-2 mr-2" name="priority">
      <option value="">Priority</option>
      <option value="Low">Low</option>
      <option value="High">High</option>
    </select>
    <select style="font-size:13px;" class="form-control border border-secondary my-2 mr-2" name="insured">
      <option value="">Insured</option>
      <option value="Yes">Yes</option>
      <option value="No">No</option>
    </select>
    <td align="right" style="padding-right:10px;">Is patient main insurer?</td>
    <td style="padding-right:100px;">
      <input style="font-size:13px;" class="form-control form-control-sm" type="checkbox" size="50" placeholder="" name="is_main_insurer" />
    </td>
    <?php location(); ?>
    <input type="hidden" name="section" value="<?= $section['fosaid'] ?>" id="">
    <input type="hidden" name="user_id" value="<?= $users ?>" id="">
    <input type="hidden" name="service_id" value="1" id="">
    <!-- insurance musa  -->
    <div class="d-flex">

      <!-- <select name="disability" id="disability" class="form-control border border-secondary my-2">
        <option value="">Select a Disability</option>
        <option value="1">YES</option>
        <option value="0">NO</option>
      </select> -->
    </div>

    <!-- insurance rssb  -->

    <?php $rssb_percentages = $link->query("SELECT id, categorie,percentage FROM insurance_patients WHERE insu_id = 2"); ?>
    <select id="rssb_percentages" name="categorie" onchange="toggleInsurance()" class="form-control border border-secondary my-2" style="display: none;">
      <option value="">Select Insurance</option>
      <?php foreach ($rssb_percentages as $percentage): ?>
        <option value="<?= $percentage['id']; ?>"><?= $percentage['percentage']; ?></option>
      <?php endforeach; ?>
    </select>
    <!-- serie and affiliation MMI-->

    <div class="d-flex">
      <input id="serie_mmi" type="text" name="serie" class="form-control border border-secondary mr-2" placeholder="Serie" style="display: none;">
      <input id="affiliation_mmi" type="text" name="num_affiliation" class="form-control border border-secondary ml-2" placeholder="No. d'affiliation" style="display: none;">
    </div>
    <input type="text" id="mmi_adherent" name="adherent" class="form-control border border-secondary mt-2" placeholder="Noms de l'adherant" style="display: none;">

    <!-- insurance MMI  -->

    <?php $mmi_percentages = $link->query("SELECT id, categorie,percentage FROM insurance_patients WHERE insu_id = 4"); ?>
    <select id="mmi_percentages" name="categorie" onchange="toggleInsurance()" class="form-control border border-secondary my-2" style="display: none;">
      <option value="">Select Percentage</option>
      <?php foreach ($mmi_percentages as $percentage): ?>
        <option value="<?= $percentage['id']; ?>"><?= $percentage['percentage']; ?></option>
      <?php endforeach; ?>
    </select>
    <!-- serie and affiliation PRIME-->

    <div class="d-flex">
      <input id="scheme_prime" type="text" name="serie" class="form-control border border-secondary mr-2" placeholder="Scheme Name" style="display: none;">
      <input id="card_prime" type="text" name="insurance_code" class="form-control border border-secondary ml-2" placeholder="Card no" style="display: none;">
    </div>
    <!-- insurance PRIME  -->

    <?php $prime_percentages = $link->query("SELECT id, categorie,percentage FROM insurance_patients WHERE insu_id = 6"); ?>
    <select id="prime_percentages" name="categorie" onchange="toggleInsurance()" class="form-control border border-secondary my-2" style="display: none;">
      <option value="">Select Percentage</option>
      <?php foreach ($prime_percentages as $percentage): ?>
        <option value="<?= $percentage['id']; ?>"><?= $percentage['percentage']; ?></option>
      <?php endforeach; ?>
    </select>
    <!-- card no UBF -->
    <input id="card_ubf" type="text" name="insurance_code" class="form-control border border-secondary ml-2" placeholder="Card no" style="display: none;">

    <!-- insurance UBF  -->

    <?php $ubf_percentages = $link->query("SELECT id, categorie,percentage FROM insurance_patients WHERE insu_id = 7"); ?>
    <select id="ubf_percentages" name="categorie" onchange="toggleInsurance()" class="form-control border border-secondary my-2" style="display: none;">
      <option value="">Select Percentage</option>
      <?php foreach ($ubf_percentages as $percentage): ?>
        <option value="<?= $percentage['id']; ?>"><?= $percentage['percentage']; ?></option>
      <?php endforeach; ?>
    </select>
    <!-- card no EDEN -->
    <input id="card_eden" type="text" name="insurance_code" class="form-control border border-secondary ml-2" placeholder="Card no" style="display: none;">

    <!-- insurance EDEN  -->

    <?php $eden_percentages = $link->query("SELECT id, categorie,percentage FROM insurance_patients WHERE insu_id = 8"); ?>
    <select id="eden_percentages" name="categorie" onchange="toggleInsurance()" class="form-control border border-secondary my-2" style="display: none;">
      <option value="">Select Percentage</option>
      <?php foreach ($eden_percentages as $percentage): ?>
        <option value="<?= $percentage['id']; ?>"><?= $percentage['percentage']; ?></option>
      <?php endforeach; ?>
    </select>
    <!-- card no UR -->
    <input id="card_ur" type="text" name="insurance_code" class="form-control border border-secondary ml-2" placeholder="Card no" style="display: none;">

    <!-- insurance UR  -->
    <?php $ur_percentages = $link->query("SELECT id, categorie,percentage FROM insurance_patients WHERE insu_id = 9"); ?>
    <select id="ur_percentages" name="categorie" onchange="toggleInsurance()" class="form-control border border-secondary my-2 mr-2" style="display: none;">
      <option value="">Select Percentage</option>
      <?php foreach ($ur_percentages as $percentage): ?>
        <option value="<?= $percentage['id']; ?>"><?= $percentage['percentage']; ?></option>
      <?php endforeach; ?>
    </select>

    <div id="prisoner" style="display: none;">
      <span class="bg-light mr-5">Prisoner</span>
      Yes<input type="checkbox" value="yes" name="prisoner" class="mx-2">&emsp;&emsp;&emsp;
      No<input type="checkbox" value="no" name="prisoner" class="mx-2">
    </div>
  </div>
  <fieldset class="col-md-4 mx-1 rounded">
    <legend id="leg_musa" style="display: none;">Mutuel de Sante (CBHI)</legend>
    <legend id="leg_rssb" style="display: none;">&nbsp;</legend>
    <legend id="prive" style="display: none;">PRIVE</legend>
    <legend id="mmi" style="display: none;">MMI</legend>
    <legend id="leg_indigent" style="display: none;">INDIGENTS</legend>
    <legend id="prime" style="display: none;">PRIME</legend>
    <legend id="ubf" style="display: none;">UBF</legend>
    <legend id="eden" style="display: none;">EDEN</legend>
    <legend id="ur" style="display: none;">UR</legend>
    <div id="benes_eligibility" class="form-control mb-4" style="background: none;border:none;color:green;height:20px;display:none;"></div>

    <input type="text" id="fname" name="first_name" class="form-control border border-secondary mb-2" placeholder="FIRST NAME">
    <input type="text" id="lname" name="last_name" class="form-control border border-secondary mb-2" placeholder="LAST NAME">

    <div id="suggestions" class="suggestions"></div>

    <input type="text" id="benes_chef" name="chef" class="form-control border border-secondary mb-2" placeholder="NOM DU CHEF DE MENAGE">
    <input id="nida" type="text" name="nida" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY NIDA ID">
    <input id="upid" type="text" name="upid" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY UPID">
    <div class="d-flex">
      <input type="text" id="d" name="d" class="form-control border border-secondary " placeholder="Day">
      <input type="text" id="m" name="m" class="form-control border border-secondary mx-2" placeholder="Month">
      <input type="text" id="y" name="y" class="form-control border border-secondary " placeholder="Year">

    </div>
    <!-- <input type="text" id="gender" name="sex" class="form-control border border-secondary my-2" placeholder="GENDER"> -->
    <select id="gender" name="gender" class="form-control border border-secondary my-2">
      <option value="1">Male</option>
      <option value="2">Female</option>
    </select>
    <input type="text" name="primary_phone_number" class="form-control border border-secondary mb-2" placeholder="TELEPHONE">
    <?php $categorie = $link->query("SELECT id, categorie,percentage FROM insurance_patients WHERE insu_id = 1"); ?>
    <select id="categorie" name="insu_client_id" onchange="toggleInsurance()" class="form-control border border-secondary my-2 mr-2">
      <option value="">Select categorie</option>
      <?php foreach ($categorie as $categorie): ?>
        <option value="<?= $categorie['id']; ?>"><?= $categorie['categorie']; ?></option>
      <?php endforeach; ?>
    </select>
  </fieldset>
  <div class="col-md-12">
    <button type="submit" class="btn btn-success">Save</button>
    <button type="button" class="btn btn-secondary" id="cancelBtn">Cancel</button>
  </div>
</form>
<script>
  // Function to fetch orientations and populate the select dropdown
  window.onload = function() {
    // API endpoint
    const apiUrl = base_url + 'app/api/get_orientations.php';

    // Fetch data from the API
    fetch(apiUrl)
      .then(response => response.json())
      .then(data => {
        if (data.status === 'success') {
          const orientationSelect = document.getElementById('orientations');
          // Loop through the orientations data and create an option for each
          data.data.forEach(orientation => {
            const option = document.createElement('option');
            option.value = orientation.id;
            option.textContent = orientation.orientation;
            orientationSelect.appendChild(option);
          });
        }
      })
      .catch(error => console.error('Error fetching orientations:', error));
  };
</script>