<?php require 'manage_adress.php' ?>
<form method="POST" action="app/controllers/PatientController.php" class="row g-6 mx-1 rounded">

  <div class="col-md-12 d-flex rounded mb-2">
    <div id="documentNumberContainer" class="position-relative col-md-3">
      <input type="text" id="documentNumber" name="documentNumber" placeholder="search by NIDA" maxlength="16" class="form-control border border-secondary mb-2" required>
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
          echo '<input style="font-size:16px;" class="form-control border border-secondary mb-2" autocomplete="off" value="" type="text" size="50" name="insurance_code" onKeyup="getVote2(this.value)" required />';
        else
          echo '<input style="font-size:16px;" class="form-control border border-secondary mb-2" autocomplete="off" value="' . $id . '" type="text" size="50" name="insurance_code" onKeyup="getVote2(this.value)" required />';
      else:
      ?>
        <input style="font-size:16px;" class="form-control border border-secondary mb-2" autocomplete="off" value="" type="text"
          size="50" name="insurance_code" onKeyup="getVote2(this.value)"
          placeholder="ID number/ Application Number(if no ID)" required autofocus="autofocus" />
      <?php endif; ?>
      <input id="benes_name" type="text" size="50" class="form-control m-1" placeholder="Select a Name" name="beneficiary" onclick="showSuggestions(this.value, 'bene');" autocomplete="off" required>
      <div id="bene_suggestions" class="list-group position-fixed" style="z-index: 1; width: 32%; overflow: auto; max-height: 200px;background:#069;"></div>
      <!-- <input type="text" id="" name="beneficiary" class="form-control border border-secondary mb-2" placeholder="SELECT A NAME"> -->
      <input type="hidden" id="doctype" name="doctype" class="form-control border border-secondary mb-2" placeholder="SELECT A NAME">
    </div>
    <?php location(); ?>
    <input type="hidden" name="section" value="<?= $section['fosaid'] ?>" id="">
    <input type="hidden" name="user_id" value="<?= $user ?>" id="">
    <input type="hidden" name="service_id" value="1" id="">
    <input type="text" name="tel" class="form-control border border-secondary mb-2" placeholder="TELEPHONE">
    <!-- insurance musa  -->

    <?php $categorie = $link->query("SELECT id, categorie,percentage FROM insurance_patients WHERE insu_id = 1"); ?>
    <select id="categorie" name="insu_client_id" onchange="toggleInsurance()" class="form-control border border-secondary mb-2" style="display: none;">
      <option value="">Select categorie</option>
      <?php foreach ($categorie as $categorie): ?>
        <option value="<?= $categorie['id']; ?>"><?= $categorie['categorie']; ?></option>
      <?php endforeach; ?>
    </select>

    <!-- serie and affiliation -->

    <div class="d-flex">
      <input id="serie_rssb" type="text" name="age" class="form-control border border-secondary mr-2" placeholder="Day">
      <input id="affiliation_rssb" type="text" name="age" class="form-control border border-secondary ml-2" placeholder="Day">
    </div>
    <input type="text" id="rssb_adherent" name="chef" class="form-control border border-secondary mt-2" placeholder="NOM DU CHEF DE MENAGE" style="display: none;">
    <input type="text" id="departement_rssb" name="chef" class="form-control border border-secondary mt-2" placeholder="NOM DU CHEF DE MENAGE" style="display: none;">

    <!-- insurance rssb  -->

    <?php $rssb_percentages = $link->query("SELECT id, categorie,percentage FROM insurance_patients WHERE insu_id = 2"); ?>
    <select id="rssb_percentages" name="percentage" onchange="toggleInsurance()" class="form-control border border-secondary my-2" style="display: none;">
      <option value="">Select Insurance</option>
      <?php foreach ($rssb_percentages as $percentage): ?>
        <option value="<?= $percentage['id']; ?>"><?= $percentage['percentage']; ?></option>
      <?php endforeach; ?>
    </select>
    <select name="disability" id="disability" class="form-control border border-secondary mb-2" style="display: none;" required>
      <option value="">Select a Disability</option>
      <option value="1">YES</option>
      <option value="0">NO</option>
    </select>
    <div id="prisoner" style="display: none;">
      <span class="bg-light mr-5">Prisoner</span>
      Yes<input type="checkbox" value="yes" name="prisoner" class="mx-2">&emsp;&emsp;&emsp;
      No<input type="checkbox" value="no" name="prisoner" class="mx-2">
    </div>
  </div>
  <fieldset class="col-md-4 mx-1 rounded">
    <legend id="leg_musa" style="display: none;">Mutuel de Sante (CBHI)</legend>
    <legend id="leg_rssb" style="display: none;">RSSB</legend>
    <input type="text" id="bene" name="beneficiary" class="form-control border border-secondary mb-2" placeholder="SELECT A NAME">
    <input type="text" id="chef" name="chef" class="form-control border border-secondary mb-2" placeholder="NOM DU CHEF DE MENAGE" style="display: none;">
    <input id="famille" type="text" name="famille" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY CBHI ID" style="display: none;">
    <input id="nida" type="text" name="nida" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY NIDA ID">
    <input id="upid" type="text" name="upid" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY UPID">
    <div class="d-flex">
      <input type="text" id="dob" name="age" class="form-control border border-secondary " placeholder="Day">
      <input type="text" id="m" name="m" class="form-control border border-secondary mx-2" placeholder="Month">
      <input type="text" id="y" name="y" class="form-control border border-secondary " placeholder="Year">

    </div>
    <input type="text" id="gender" name="sex" class="form-control border border-secondary my-2" placeholder="GENDER">

  </fieldset>
  <div class="col-md-12">
    <button type="submit" class="btn btn-success">Save</button>
    <button type="button" class="btn btn-secondary" id="cancelBtn">Cancel</button>
  </div>
</form>