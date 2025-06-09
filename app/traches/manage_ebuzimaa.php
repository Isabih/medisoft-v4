<?php require 'manage_adress.php' ?>

<form action="EbuzimaController.php" method="POST" class="row g-6 mx-1 rounded">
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
    <!-- <select style="font-size:13px;" class="form-control border border-secondary my-2 mr-2" name="identification_type">
      <option value="">ID Type</option>
      <option value="NID">NID</option>
      <option value="upi">UPID</option>
      <option value="Passport">Passport</option>
      <option value="Other">UNKNOWN</option>
    </select> -->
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
    <select style="font-size:13px;" class="form-control border border-secondary my-2 mr-2" name="priority">
      <option value="">Priority</option>
      <option value="Low">Low</option>
      <option value="High">High</option>
    </select>
    <td align="right" style="padding-right:10px;">Is patient main insurer?</td>
    <td style="padding-right:100px;">
      <input style="font-size:13px;" class="form-control form-control-sm" type="checkbox" size="50" placeholder="" name="is_main_insurer" />
    </td>
    <?php location(); ?>
    <input type="hidden" name="section" value="<?= $section['fosaid'] ?>" id="">
    <input type="hidden" name="user_id" value="<?= $user ?>" id="">
    <input type="hidden" name="service_id" value="1" id="">
    <!-- <input class="form-control border border-secondary mb-2" type="text" name="blood_group" placeholder="Blood Group" required> -->
  </div>
  <fieldset class="col-md-4 mx-1 rounded">
    <input class="form-control border border-secondary mb-2" type="text" name="first_name" placeholder="First Name" required>
    <input class="form-control border border-secondary mb-2" type="text" name="middle_name" placeholder="Middle Name">
    <input class="form-control border border-secondary mb-2" type="text" name="last_name" placeholder="Last Name">
    <div class="d-flex">
      <input type="text" id="d" name="d" class="form-control border border-secondary " placeholder="Day">
      <input type="text" id="m" name="m" class="form-control border border-secondary mx-2" placeholder="Month">
      <input type="text" id="y" name="y" class="form-control border border-secondary " placeholder="Year">
    </div>
    <input class="form-control border border-secondary my-2" type="text" name="upid" placeholder="UPID" required>
    <input class="form-control border border-secondary mb-2" type="text" name="gender" placeholder="Gender" required>
    <input class="form-control border border-secondary mb-2" type="text" name="insurance_provider" placeholder="Insurance Provider">
    <input class="form-control border border-secondary mb-2" type="text" name="insurance_number" placeholder="Insurance Number">
    <input class="form-control border border-secondary mb-2" type="text" name="primary_phone_number" placeholder="Primary Phone" required>
    <input class="form-control border border-secondary mb-2" type="text" name="secondary_phone_number" placeholder="Secondary Phone">
    <!-- <input class="form-control border border-secondary mb-2" type="email" name="email" placeholder="Email"> -->
    <!-- <input class="form-control border border-secondary mb-2" type="text" name="patient_occupation" placeholder="Occupation"> -->
    <!-- <input class="form-control border border-secondary mb-2" type="text" name="patient_religion" placeholder="Religion"> -->
  </fieldset>
  <div class="col-md-4">
    <button class="btn btn-success border border-secondary mb-2" type="submit">Submit</button>
  </div>
</form>