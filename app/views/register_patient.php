<?php
// app/views/register_patient.php
// Form only. Uses window.API + the eligibility handler defined in homex.php

require __DIR__ . '/register/manage_adress.php';
?>

<form method="POST" action="app/controllers/PatientController.php">
  <div class="row g-2 mx-1 p-1 rounded">

    <!-- ===== Line 1: Identification Type + (NIDA/UPID inputs on same row) ===== -->
    <div class="col-md-12 rounded mb-2">
      <div class="row align-items-end">
        <!-- Identification Type -->
        <div id="documentTypeContainer" class="position-relative col-md-4">
          <label for="documentType" class="form-label">
            Identification Type <font color="red">*</font><?= isset($online)? (int)$online : 0; ?>
          </label>
          <select id="documentType" name="documentType" class="form-control mb-2" onchange="handleDocumentTypeChange()">
            <option value="">Select Identification Type</option>
            <?php if ( (int)($online ?? 0) === 0 ): ?>
              <option value="NID">NIDA</option>
              <option value="UPI">UPID</option>
              <option value="TEMPID">Unknown</option>
            <?php else: ?>
              <option value="TEMPID">Unknown</option>
            <?php endif; ?>
          </select>
        </div>

        <!-- NIDA/UPID (shown per doc type) -->
        <div class="position-relative col-md-4">
          <label class="form-label">Identification Number <font color="red">*</font></label>

          <!-- NIDA -->
          <input type="text" id="documentNumber" class="form-control mb-2 uniform-field w-100"
                 placeholder="Enter NIDA *" style="display:none;" inputmode="numeric"
                 pattern="\d{16}" minlength="16" maxlength="16" autocomplete="on" list="nidaSuggestions" />

          <!-- UPID -->
          <input type="text" id="documentUPID" class="form-control mb-2 uniform-field w-100"
                 placeholder="Enter UPID *" style="display:none;" />

          <!-- datalist for NIDA suggestions -->
          <datalist id="nidaSuggestions">
            <?php
              $file = __DIR__ . '/../../scrape_login/assets/familyInfo.json';
              $familyInfo = file_exists($file) ? (json_decode(file_get_contents($file)) ?: []) : [];
              $seen = [];
              foreach ($familyInfo as $m) {
                $nidRaw = $m->nationalId ?? $m->NID ?? $m->id ?? '';
                $nid = preg_replace('/\D+/', '', (string)$nidRaw);
                if (preg_match('/^\d{16}$/', $nid) && empty($seen[$nid])) {
                  $name  = trim(($m->firstName ?? '').' '.($m->lastName ?? ''));
                  $label = $name ? "$name — $nid" : $nid;
                  echo '<option value="'.htmlspecialchars($nid).'">'.htmlspecialchars($label).'</option>';
                  $seen[$nid] = true;
                }
              }
            ?>
          </datalist>
        </div>
      </div>
    </div>

    <!-- ===== Line 2: Insurance Type + Affiliation + Check (same row) ===== -->
    <div class="col-md-12 rounded mb-2">
      <div class="row align-items-end">
        <!-- Insurance Type -->
        <div id="insuranceContainer" class="position-relative col-md-4">
          <label for="insurance_id" class="form-label">Insurance Type <font color="red">*</font></label>
          <select id="insurance_id" name="insurance_id"
                  class="form-control border border-secondary mb-2"
                  onchange="toggleInsurance();handleInsuranceFosaHint()"
                  required disabled>
            <option value="">Select Insurance</option>
            <?php foreach ($insurances as $insurance): ?>
              <option value="<?= (int)$insurance['id']; ?>"><?= htmlspecialchars($insurance['insurance']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Affiliation + (FOSA if MMI) + Check Eligibility -->
        <div class="position-relative col-md-4">
          <label class="form-label">No. d’affiliation / Insurance # <font color="red">*</font></label>

          <div class="elig-row d-flex align-items-stretch flex-nowrap" style="gap:4px;">
            <input type="text" id="affiliationInput" class="form-control" placeholder="Enter affiliation / CBHI / NID">
            <input type="text" id="mmiFosa" class="form-control" placeholder="FOSA ID"
                   value="<?= htmlspecialchars($section['fosaid'] ?? ''); ?>" style="display:none;">
            <button type="button" id="checkEligibilityBtn" class="btn btn-outline-primary">Check</button>
          </div>

          <!-- Tailwind status row (spinner + success tick) -->
          <div class="d-flex align-items-center" style="gap:.5rem; margin-top:.4rem;">
            <!-- Spinner while checking -->
            <div id="mmiLoading" style="display:none;" class="flex items-center gap-2">
              <svg class="animate-spin h-5 w-5 text-blue-600" viewBox="0 0 24 24" fill="none">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor"
                      d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
              </svg>
              <span class="text-sm text-blue-700">Checking MMI…</span>
            </div>

            <!-- Green tick after success -->
            <div id="mmiChecked" style="display:none;" class="flex items-center gap-2">
              <svg class="h-5 w-5 text-green-600" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd"
                      d="M16.707 5.293a1 1 0 010 1.414l-7.39 7.39a1 1 0 01-1.414 0L3.293 9.878a1 1 0 011.414-1.414l3.006 3.006 6.683-6.683a1 1 0 011.414 0z"
                      clip-rule="evenodd" />
              </svg>
            </div>
          </div>
        </div>
<?php
// app/views/register_patient.php
// Form only. Uses window.API + the eligibility handler defined in homex.php

require __DIR__ . '/register/manage_adress.php';
?>

<form method="POST" action="app/controllers/PatientController.php">
  <div class="row g-2 mx-1 p-1 rounded">

    <!-- ===== Line 1: Identification Type + (NIDA/UPID inputs on same row) ===== -->
    <div class="col-md-12 rounded mb-2">
      <div class="row align-items-end">
        <!-- Identification Type -->
        <div id="documentTypeContainer" class="position-relative col-md-4">
          <label for="documentType" class="form-label">
            Identification Type <font color="red">*</font><?= isset($online)? (int)$online : 0; ?>
          </label>
          <select id="documentType" name="documentType" class="form-control mb-2" onchange="handleDocumentTypeChange()">
            <option value="">Select Identification Type</option>
            <?php if ( (int)($online ?? 0) === 0 ): ?>
              <option value="NID">NIDA</option>
              <option value="UPI">UPID</option>
              <option value="TEMPID">Unknown</option>
            <?php else: ?>
              <option value="TEMPID">Unknown</option>
            <?php endif; ?>
          </select>
        </div>

        <!-- NIDA/UPID (shown per doc type) -->
        <div class="position-relative col-md-4">
          <label class="form-label">Identification Number <font color="red">*</font></label>

          <!-- NIDA -->
          <input type="text" id="documentNumber" class="form-control mb-2 uniform-field w-100"
                 placeholder="Enter NIDA *" style="display:none;" inputmode="numeric"
                 pattern="\d{16}" minlength="16" maxlength="16" autocomplete="on" list="nidaSuggestions" />

          <!-- UPID -->
          <input type="text" id="documentUPID" class="form-control mb-2 uniform-field w-100"
                 placeholder="Enter UPID *" style="display:none;" />

          <!-- datalist for NIDA suggestions -->
          <datalist id="nidaSuggestions">
            <?php
              $file = __DIR__ . '/../../scrape_login/assets/familyInfo.json';
              $familyInfo = file_exists($file) ? (json_decode(file_get_contents($file)) ?: []) : [];
              $seen = [];
              foreach ($familyInfo as $m) {
                $nidRaw = $m->nationalId ?? $m->NID ?? $m->id ?? '';
                $nid = preg_replace('/\D+/', '', (string)$nidRaw);
                if (preg_match('/^\d{16}$/', $nid) && empty($seen[$nid])) {
                  $name  = trim(($m->firstName ?? '').' '.($m->lastName ?? ''));
                  $label = $name ? "$name — $nid" : $nid;
                  echo '<option value="'.htmlspecialchars($nid).'">'.htmlspecialchars($label).'</option>';
                  $seen[$nid] = true;
                }
              }
            ?>
          </datalist>
        </div>
      </div>
    </div>

    <!-- ===== Line 2: Insurance Type + Affiliation + Check (same row) ===== -->
    <div class="col-md-12 rounded mb-2">
      <div class="row align-items-end">
        <!-- Insurance Type -->
        <div id="insuranceContainer" class="position-relative col-md-4">
          <label for="insurance_id" class="form-label">Insurance Type <font color="red">*</font></label>
          <select id="insurance_id" name="insurance_id"
                  class="form-control border border-secondary mb-2"
                  onchange="toggleInsurance();handleInsuranceFosaHint()"
                  required disabled>
            <option value="">Select Insurance</option>
            <?php foreach ($insurances as $insurance): ?>
              <option value="<?= (int)$insurance['id']; ?>"><?= htmlspecialchars($insurance['insurance']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Affiliation + (FOSA if MMI) + Check Eligibility -->
        <div class="position-relative col-md-4">
          <label class="form-label">No. d’affiliation / Insurance # <font color="red">*</font></label>

          <div class="elig-row d-flex align-items-stretch flex-nowrap" style="gap:4px;">
            <input type="text" id="affiliationInput" class="form-control" placeholder="Enter affiliation / CBHI / NID">
            <input type="text" id="mmiFosa" class="form-control" placeholder="FOSA ID"
                   value="<?= htmlspecialchars($section['fosaid'] ?? ''); ?>" style="display:none;">
            <button type="button" id="checkEligibilityBtn" class="btn btn-outline-primary">Check</button>
          </div>

          <!-- Tailwind status row (spinner + success tick) -->
          <div class="d-flex align-items-center" style="gap:.5rem; margin-top:.4rem;">
            <!-- Spinner while checking -->
            <div id="mmiLoading" style="display:none;" class="flex items-center gap-2">
              <svg class="animate-spin h-5 w-5 text-blue-600" viewBox="0 0 24 24" fill="none">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor"
                      d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
              </svg>
              <span class="text-sm text-blue-700">Checking MMI…</span>
            </div>

            <!-- Green tick after success -->
            <div id="mmiChecked" style="display:none;" class="flex items-center gap-2">
              <svg class="h-5 w-5 text-green-600" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd"
                      d="M16.707 5.293a1 1 0 010 1.414l-7.39 7.39a1 1 0 01-1.414 0L3.293 9.878a1 1 0 011.414-1.414l3.006 3.006 6.683-6.683a1 1 0 011.414 0z"
                      clip-rule="evenodd" />
              </svg>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ===== Left column (DB-driven fields) ===== -->
    <div class="col-md-3">
      <?php
        $temp           = $temp           ?? '';
        $generatedUPID  = $generatedUPID  ?? '';
        $users          = $users          ?? '';
        $sectionFosa    = $section['fosaid'] ?? '';
        $familyFirstId  = $familyInfo[0]->id ?? '';
      ?>
      <input type="hidden" id="tempid_value"   value="<?= htmlspecialchars($temp); ?>">
      <input type="hidden" id="generated_upid" value="<?= htmlspecialchars($generatedUPID); ?>">

    <!-- ===== Left column (DB-driven fields) ===== -->
    <div class="col-md-3">
      <?php
        $temp           = $temp           ?? '';
        $generatedUPID  = $generatedUPID  ?? '';
        $users          = $users          ?? '';
        $sectionFosa    = $section['fosaid'] ?? '';
        $familyFirstId  = $familyInfo[0]->id ?? '';
      ?>
      <input type="hidden" id="tempid_value"   value="<?= htmlspecialchars($temp); ?>">
      <input type="hidden" id="generated_upid" value="<?= htmlspecialchars($generatedUPID); ?>">

      <div id="musa" style="display: none;">
        <input disabled class="form-control border border-secondary mb-2 w-100" autocomplete="off"
               value="<?= htmlspecialchars($familyFirstId) ?>"
               type="text" minlength="16" maxlength="16" name="insurance_code_musa"
               onkeyup="getVote2(this.value)" placeholder="ID number/ Application Number(if no ID)" />

        <!-- Clicking this will open the modal (via global handler in homex.php) -->
        <input disabled id="benes_name" name="beneficiary" type="text"
               class="form-control border border-secondary mb-2 w-100"
               placeholder="Select a Name" autocomplete="off">

        <div id="bene_suggestions"
             class="list-group position-fixed"
             style="z-index: 1000; width:32%; overflow:auto; max-height:260px; display:none;"></div>

        <input disabled class="form-control border border-secondary mb-2 w-100" autocomplete="off"
               value="<?= htmlspecialchars($familyFirstId) ?>"
               type="text" minlength="16" maxlength="16" name="insurance_code_musa"
               onkeyup="getVote2(this.value)" placeholder="ID number/ Application Number(if no ID)" />

        <!-- Clicking this will open the modal (via global handler in homex.php) -->
        <input disabled id="benes_name" name="beneficiary" type="text"
               class="form-control border border-secondary mb-2 w-100"
               placeholder="Select a Name" autocomplete="off">

        <div id="bene_suggestions"
             class="list-group position-fixed"
             style="z-index: 1000; width:32%; overflow:auto; max-height:260px; display:none;"></div>

        <div class="d-flex">
          <input type="hidden" id="first_name" name="first_name" class="form-control border border-secondary my-2 me-2">
          <input type="hidden" id="last_name"  name="last_name"  class="form-control border border-secondary my-2">
          <input type="hidden" id="first_name" name="first_name" class="form-control border border-secondary my-2 me-2">
          <input type="hidden" id="last_name"  name="last_name"  class="form-control border border-secondary my-2">
        </div>
        <input disabled type="hidden" id="doctype" name="doctype"
               class="form-control border border-secondary mb-2" placeholder="SELECT A NAME">
               class="form-control border border-secondary mb-2" placeholder="SELECT A NAME">
      </div>

      <?php location(); ?>
      <input type="hidden" name="section"    value="<?= htmlspecialchars($sectionFosa); ?>">
      <input type="hidden" name="user_id"    value="<?= htmlspecialchars($users); ?>">
      <input type="hidden" name="service_id" value="1">

      <input type="hidden" name="section"    value="<?= htmlspecialchars($sectionFosa); ?>">
      <input type="hidden" name="user_id"    value="<?= htmlspecialchars($users); ?>">
      <input type="hidden" name="service_id" value="1">

      <div class="d-flex">
        <input type="text" id="telephone" name="tel" class="form-control border border-secondary my-2 me-2 flex-fill"
               placeholder="TELEPHONE" pattern="^07[2-9][0-9]{7}$" maxlength="10" minlength="10"
               title="Enter a valid Rwandan phone number starting with 07 (e.g. 0781234567)" required>
        <select id="zone" name="zone" class="form-control border border-secondary my-2 flex-fill">
        <input type="text" id="telephone" name="tel" class="form-control border border-secondary my-2 me-2 flex-fill"
               placeholder="TELEPHONE" pattern="^07[2-9][0-9]{7}$" maxlength="10" minlength="10"
               title="Enter a valid Rwandan phone number starting with 07 (e.g. 0781234567)" required>
        <select id="zone" name="zone" class="form-control border border-secondary my-2 flex-fill">
          <option value="">Select a Zone</option>
          <option value="Z">Zone</option>
          <option value="HZ">Hors Zone</option>
          <option value="HD">Hors District</option>
        </select>
      </div>

      <?php $categorie = $link->query("SELECT id, categorie, percentage FROM insurance_patients WHERE insu_id = 1"); ?>

      <?php $categorie = $link->query("SELECT id, categorie, percentage FROM insurance_patients WHERE insu_id = 1"); ?>
      <div class="d-flex">
        <select id="categorie" name="insu_client_id" class="form-control border border-secondary my-2 me-2 flex-fill" style="display: none;">
        <select id="categorie" name="insu_client_id" class="form-control border border-secondary my-2 me-2 flex-fill" style="display: none;">
          <option value="">Select categorie</option>
          <?php foreach ($categorie as $c): ?>
            <option value="<?= (int)$c['id']; ?>"><?= htmlspecialchars($c['categorie']); ?></option>
          <?php foreach ($categorie as $c): ?>
            <option value="<?= (int)$c['id']; ?>"><?= htmlspecialchars($c['categorie']); ?></option>
          <?php endforeach; ?>
        </select>
        <select name="disability" id="disability" class="form-control border border-secondary my-2 flex-fill" style="display: none;">
        <select name="disability" id="disability" class="form-control border border-secondary my-2 flex-fill" style="display: none;">
          <option value="">Select a Disability</option>
          <option value="1">YES</option>
          <option value="0">NO</option>
        </select>
      </div>

      <div class="d-flex">
        <input id="serie_rssb"       name="serie_rssb"        type="text" class="form-control border border-secondary me-2 flex-fill" style="display:none" placeholder="Serie">
        <input id="affiliation_rssb" name="num_affiliation_rssb" type="text" class="form-control border border-secondary flex-fill" placeholder="No. d'affiliation" style="display: none;">
        <input id="serie_rssb"       name="serie_rssb"        type="text" class="form-control border border-secondary me-2 flex-fill" style="display:none" placeholder="Serie">
        <input id="affiliation_rssb" name="num_affiliation_rssb" type="text" class="form-control border border-secondary flex-fill" placeholder="No. d'affiliation" style="display: none;">
      </div>
      <input type="text" id="rssb_adherent"    name="rssb_adherent"    class="form-control border border-secondary mt-2 w-100" placeholder="Noms de l'adherant" style="display: none;">
      <input type="text" id="departement_rssb" name="departement_rssb" class="form-control border border-secondary mt-2 w-100" placeholder="Departement affectaire" style="display: none;">
      <input type="text" id="rssb_adherent"    name="rssb_adherent"    class="form-control border border-secondary mt-2 w-100" placeholder="Noms de l'adherant" style="display: none;">
      <input type="text" id="departement_rssb" name="departement_rssb" class="form-control border border-secondary mt-2 w-100" placeholder="Departement affectaire" style="display: none;">

      <?php $rssb_percentages = $link->query("SELECT id, categorie, percentage FROM insurance_patients WHERE insu_id = 2 AND percentage = 15"); ?>
      <select id="rssb_percentages" name="rssb_percentages" class="form-control border border-secondary my-2 insurance-percentage w-100" style="display: none;">
      <?php $rssb_percentages = $link->query("SELECT id, categorie, percentage FROM insurance_patients WHERE insu_id = 2 AND percentage = 15"); ?>
      <select id="rssb_percentages" name="rssb_percentages" class="form-control border border-secondary my-2 insurance-percentage w-100" style="display: none;">
        <option value="">Select Insurance</option>
        <?php foreach ($rssb_percentages as $p): ?>
          <option value="<?= (int)$p['id']; ?>"><?= htmlspecialchars($p['percentage']); ?></option>
        <?php foreach ($rssb_percentages as $p): ?>
          <option value="<?= (int)$p['id']; ?>"><?= htmlspecialchars($p['percentage']); ?></option>
        <?php endforeach; ?>
      </select>

      <input type="hidden" id="prive_percentages" name="prive_percentages" value="62" style="display: none;">

      <div class="d-flex">
        <input id="serie_mmi" type="text" name="serie_mmi" class="form-control border border-secondary me-2 flex-fill" placeholder="Serie" style="display: none;">
        <input id="affiliation_mmi" type="text" name="num_affiliation_mmi" class="form-control border border-secondary flex-fill" placeholder="No. d'affiliation" style="display: none;">
        <input id="serie_mmi" type="text" name="serie_mmi" class="form-control border border-secondary me-2 flex-fill" placeholder="Serie" style="display: none;">
        <input id="affiliation_mmi" type="text" name="num_affiliation_mmi" class="form-control border border-secondary flex-fill" placeholder="No. d'affiliation" style="display: none;">
      </div>
      <input type="text" id="mmi_adherent" name="mmi_adherent" class="form-control border border-secondary mt-2 w-100" placeholder="Noms de l'adherant" style="display: none;">
      <?php $mmi_percentages = $link->query("SELECT id, categorie, percentage FROM insurance_patients WHERE insu_id = 4 AND percentage = 15"); ?>
      <select id="mmi_percentages" name="mmi_percentages" class="form-control border border-secondary my-2 insurance-percentage w-100" style="display: none;">
      <input type="text" id="mmi_adherent" name="mmi_adherent" class="form-control border border-secondary mt-2 w-100" placeholder="Noms de l'adherant" style="display: none;">
      <?php $mmi_percentages = $link->query("SELECT id, categorie, percentage FROM insurance_patients WHERE insu_id = 4 AND percentage = 15"); ?>
      <select id="mmi_percentages" name="mmi_percentages" class="form-control border border-secondary my-2 insurance-percentage w-100" style="display: none;">
        <option value="">Select Percentage</option>
        <?php foreach ($mmi_percentages as $p): ?>
          <option value="<?= (int)$p['id']; ?>"><?= htmlspecialchars($p['percentage']); ?></option>
        <?php foreach ($mmi_percentages as $p): ?>
          <option value="<?= (int)$p['id']; ?>"><?= htmlspecialchars($p['percentage']); ?></option>
        <?php endforeach; ?>
      </select>

      <div class="d-flex">
        <input id="scheme_prime" type="text" name="serie" class="form-control border border-secondary me-2 flex-fill" placeholder="Scheme Name" style="display: none;">
        <input id="card_prime"   type="text" name="insurance_code_prime" class="form-control border border-secondary flex-fill" placeholder="Card no" style="display: none;">
        <input id="scheme_prime" type="text" name="serie" class="form-control border border-secondary me-2 flex-fill" placeholder="Scheme Name" style="display: none;">
        <input id="card_prime"   type="text" name="insurance_code_prime" class="form-control border border-secondary flex-fill" placeholder="Card no" style="display: none;">
      </div>
      <?php $prime_percentages = $link->query("SELECT id, categorie, percentage FROM insurance_patients WHERE insu_id = 6"); ?>
      <select id="prime_percentages" name="prime_percentages" class="form-control border border-secondary my-2 insurance-percentage w-100" style="display: none;">
      <?php $prime_percentages = $link->query("SELECT id, categorie, percentage FROM insurance_patients WHERE insu_id = 6"); ?>
      <select id="prime_percentages" name="prime_percentages" class="form-control border border-secondary my-2 insurance-percentage w-100" style="display: none;">
        <option value="">Select Percentage</option>
        <?php foreach ($prime_percentages as $p): ?>
          <option value="<?= (int)$p['id']; ?>"><?= htmlspecialchars($p['percentage']); ?></option>
        <?php foreach ($prime_percentages as $p): ?>
          <option value="<?= (int)$p['id']; ?>"><?= htmlspecialchars($p['percentage']); ?></option>
        <?php endforeach; ?>
      </select>

      <input id="card_ubf" type="text" name="insurance_code_ubf" class="form-control border border-secondary mt-2 w-100" placeholder="Card no" style="display: none;">
      <?php $ubf_percentages = $link->query("SELECT id, categorie, percentage FROM insurance_patients WHERE insu_id = 7"); ?>
      <select id="ubf_percentages" name="ubf_percentages" class="form-control border border-secondary my-2 insurance-percentage w-100" style="display: none;">

      <input id="card_ubf" type="text" name="insurance_code_ubf" class="form-control border border-secondary mt-2 w-100" placeholder="Card no" style="display: none;">
      <?php $ubf_percentages = $link->query("SELECT id, categorie, percentage FROM insurance_patients WHERE insu_id = 7"); ?>
      <select id="ubf_percentages" name="ubf_percentages" class="form-control border border-secondary my-2 insurance-percentage w-100" style="display: none;">
        <option value="">Select Percentage</option>
        <?php foreach ($ubf_percentages as $p): ?>
          <option value="<?= (int)$p['id']; ?>"><?= htmlspecialchars($p['percentage']); ?></option>
        <?php foreach ($ubf_percentages as $p): ?>
          <option value="<?= (int)$p['id']; ?>"><?= htmlspecialchars($p['percentage']); ?></option>
        <?php endforeach; ?>
      </select>

      <input id="card_eden" type="text" name="insurance_code_eden" class="form-control border border-secondary mt-2 w-100" placeholder="Card no" style="display: none;">
      <?php $eden_percentages = $link->query("SELECT id, categorie, percentage FROM insurance_patients WHERE insu_id = 8"); ?>
      <select id="eden_percentages" name="eden_percentages" class="form-control border border-secondary my-2 insurance-percentage w-100" style="display: none;">
      <input id="card_eden" type="text" name="insurance_code_eden" class="form-control border border-secondary mt-2 w-100" placeholder="Card no" style="display: none;">
      <?php $eden_percentages = $link->query("SELECT id, categorie, percentage FROM insurance_patients WHERE insu_id = 8"); ?>
      <select id="eden_percentages" name="eden_percentages" class="form-control border border-secondary my-2 insurance-percentage w-100" style="display: none;">
        <option value="">Select Percentage</option>
        <?php foreach ($eden_percentages as $p): ?>
          <option value="<?= (int)$p['id']; ?>"><?= htmlspecialchars($p['percentage']); ?></option>
        <?php foreach ($eden_percentages as $p): ?>
          <option value="<?= (int)$p['id']; ?>"><?= htmlspecialchars($p['percentage']); ?></option>
        <?php endforeach; ?>
      </select>

      <input id="card_ur" type="text" name="insurance_code_ur" class="form-control border border-secondary mt-2 w-100" placeholder="Card no" style="display: none;">
      <?php $ur_percentages = $link->query("SELECT id, categorie, percentage FROM insurance_patients WHERE insu_id = 9"); ?>
      <select id="ur_percentages" name="ur_percentages" class="form-control border border-secondary my-2 insurance-percentage w-100" style="display: none;">

      <input id="card_ur" type="text" name="insurance_code_ur" class="form-control border border-secondary mt-2 w-100" placeholder="Card no" style="display: none;">
      <?php $ur_percentages = $link->query("SELECT id, categorie, percentage FROM insurance_patients WHERE insu_id = 9"); ?>
      <select id="ur_percentages" name="ur_percentages" class="form-control border border-secondary my-2 insurance-percentage w-100" style="display: none;">
        <option value="">Select Percentage</option>
        <?php foreach ($ur_percentages as $p): ?>
          <option value="<?= (int)$p['id']; ?>"><?= htmlspecialchars($p['percentage']); ?></option>
        <?php foreach ($ur_percentages as $p): ?>
          <option value="<?= (int)$p['id']; ?>"><?= htmlspecialchars($p['percentage']); ?></option>
        <?php endforeach; ?>
      </select>

      <div class="d-flex">
        <input id="serie_san" type="text" name="serie" class="form-control border border-secondary me-2 flex-fill" placeholder="Serie" style="display: none;">
        <input id="affiliation_san" type="text" name="num_affiliation_sanlam" class="form-control border border-secondary flex-fill" placeholder="No. d'affiliation" style="display: none;">
        <input id="serie_san" type="text" name="serie" class="form-control border border-secondary me-2 flex-fill" placeholder="Serie" style="display: none;">
        <input id="affiliation_san" type="text" name="num_affiliation_sanlam" class="form-control border border-secondary flex-fill" placeholder="No. d'affiliation" style="display: none;">
      </div>
      <?php $san_percentages = $link->query("SELECT id, categorie, percentage FROM insurance_patients WHERE insu_id = 16"); ?>
      <select id="san_percentages" name="san_percentages" class="form-control border border-secondary my-2 insurance-percentage w-100" style="display: none;">
      <?php $san_percentages = $link->query("SELECT id, categorie, percentage FROM insurance_patients WHERE insu_id = 16"); ?>
      <select id="san_percentages" name="san_percentages" class="form-control border border-secondary my-2 insurance-percentage w-100" style="display: none;">
        <option value="">Select Percentage</option>
        <?php foreach ($san_percentages as $p): ?>
          <option value="<?= (int)$p['id']; ?>"><?= htmlspecialchars($p['percentage']); ?></option>
        <?php foreach ($san_percentages as $p): ?>
          <option value="<?= (int)$p['id']; ?>"><?= htmlspecialchars($p['percentage']); ?></option>
        <?php endforeach; ?>
      </select>

      <div class="d-flex">
        <input id="serie_rad" type="text" name="serie" class="form-control border border-secondary me-2 flex-fill" placeholder="Serie" style="display: none;">
        <input id="affiliation_rad" type="text" name="num_affiliation_radiant" class="form-control border border-secondary flex-fill" placeholder="No. d'affiliation" style="display: none;">
        <input id="serie_rad" type="text" name="serie" class="form-control border border-secondary me-2 flex-fill" placeholder="Serie" style="display: none;">
        <input id="affiliation_rad" type="text" name="num_affiliation_radiant" class="form-control border border-secondary flex-fill" placeholder="No. d'affiliation" style="display: none;">
      </div>
      <?php $rad_percentages = $link->query("SELECT id, categorie, percentage FROM insurance_patients WHERE insu_id = 17"); ?>
      <select id="rad_percentages" name="rad_percentages" class="form-control border border-secondary my-2 insurance-percentage w-100" style="display: none;">
      <?php $rad_percentages = $link->query("SELECT id, categorie, percentage FROM insurance_patients WHERE insu_id = 17"); ?>
      <select id="rad_percentages" name="rad_percentages" class="form-control border border-secondary my-2 insurance-percentage w-100" style="display: none;">
        <option value="">Select Percentage</option>
        <?php foreach ($rad_percentages as $p): ?>
          <option value="<?= (int)$p['id']; ?>"><?= htmlspecialchars($p['percentage']); ?></option>
        <?php foreach ($rad_percentages as $p): ?>
          <option value="<?= (int)$p['id']; ?>"><?= htmlspecialchars($p['percentage']); ?></option>
        <?php endforeach; ?>
      </select>

      <div id="prisoner" style="display: none;">
        <span class="bg-light me-3">Prisoner</span>
        Yes<input type="checkbox" value="yes" name="prisoner" class="mx-2">
        <span class="bg-light me-3">Prisoner</span>
        Yes<input type="checkbox" value="yes" name="prisoner" class="mx-2">
        No<input type="checkbox" value="no" name="prisoner" class="mx-2">
      </div>


      <div class="d-flex">
        <select id="gender" name="sex" class="form-control border border-secondary my-2 me-2 flex-fill" required>
        <select id="gender" name="sex" class="form-control border border-secondary my-2 me-2 flex-fill" required>
          <option value="1">Male</option>
          <option value="2">Female</option>
        </select>
        <select id="services" name="service_id" class="form-control border border-secondary my-2 flex-fill" required>
        <select id="services" name="service_id" class="form-control border border-secondary my-2 flex-fill" required>
          <option value="">Select a Service</option>
        </select>
      </div>
    </div>

    <!-- ===== Middle column ===== -->
    <fieldset class="col-md-3 mx-1 rounded">

    <!-- ===== Middle column ===== -->
    <fieldset class="col-md-3 mx-1 rounded">
      <legend id="leg_musa" style="display: none;">Mutuel de Sante (CBHI)</legend>
      <legend id="leg_rssb" style="display: none;">RSSB</legend>

      <input type="date" name="date" class="form-control border border-secondary mb-2 w-100" value="<?php echo date('Y-m-d') ?>">
      <div id="benes_eligibility" class="form-control mb-4" style="background:none;border:none;color:green;height:20px;display:none;"></div>

      <input type="text" id="bene" name="beneficiary" class="form-control border border-secondary mb-2 w-100" placeholder="BENEFICIARY NAME" style="display: none;" required>

      <input type="date" name="date" class="form-control border border-secondary mb-2 w-100" value="<?php echo date('Y-m-d') ?>">
      <div id="benes_eligibility" class="form-control mb-4" style="background:none;border:none;color:green;height:20px;display:none;"></div>

      <input type="text" id="bene" name="beneficiary" class="form-control border border-secondary mb-2 w-100" placeholder="BENEFICIARY NAME" style="display: none;" required>
      <div id="suggestions" class="suggestions"></div>

      <!-- HEAD OF HOUSEHOLD (auto-filled on eligibility) -->
      <input type="text" id="benes_chef" name="chef" class="form-control border border-secondary mb-2 w-100" placeholder="NOM DU CHEF DE MENAGE" style="display: none;">

      <!-- Middle NIDA / UPID -->
      <input type="text" id="nida" name="nida" class="form-control mb-2 w-100" placeholder="BENEFICIARY NIDA ID" required>
      <input id="famille" type="text" name="famille" class="form-control border border-secondary mb-2 w-100" style="display: none;" value="0" placeholder="BENEFICIARY CBHI ID" onchange="compareInputs()" required>
      <input type="text" id="upid" name="upid" class="form-control mb-2 w-100" placeholder="BENEFICIARY UPID" style="display:none;" readonly>


      <!-- HEAD OF HOUSEHOLD (auto-filled on eligibility) -->
      <input type="text" id="benes_chef" name="chef" class="form-control border border-secondary mb-2 w-100" placeholder="NOM DU CHEF DE MENAGE" style="display: none;">

      <!-- Middle NIDA / UPID -->
      <input type="text" id="nida" name="nida" class="form-control mb-2 w-100" placeholder="BENEFICIARY NIDA ID" required>
      <input id="famille" type="text" name="famille" class="form-control border border-secondary mb-2 w-100" style="display: none;" value="0" placeholder="BENEFICIARY CBHI ID" onchange="compareInputs()" required>
      <input type="text" id="upid" name="upid" class="form-control mb-2 w-100" placeholder="BENEFICIARY UPID" style="display:none;" readonly>

      <div class="d-flex">
        <input type="text" id="d" name="d" class="form-control border border-secondary flex-fill" placeholder="Day" required>
        <input type="text" id="m" name="m" class="form-control border border-secondary mx-2 flex-fill" placeholder="Month" required>
        <input type="text" id="y" name="y" class="form-control border border-secondary flex-fill" placeholder="Year" required>
        <input type="text" id="d" name="d" class="form-control border border-secondary flex-fill" placeholder="Day" required>
        <input type="text" id="m" name="m" class="form-control border border-secondary mx-2 flex-fill" placeholder="Month" required>
        <input type="text" id="y" name="y" class="form-control border border-secondary flex-fill" placeholder="Year" required>
      </div>
    </fieldset>

    <!-- ===== Right column ===== -->
    <fieldset class="col-md-6 mx-1 rounded">

    <!-- ===== Right column ===== -->
    <fieldset class="col-md-6 mx-1 rounded">
      <legend>Existing family and Information from RHIE or NIDA</legend>
      <div id="poll2" class="mt-3 mx-1"></div>
      <div id="searchResult" class="mt-3"></div>
    </fieldset>


    <div class="col-md-12">
      <button type="submit" class="btn btn-success">Save</button>
      <button type="button" class="btn btn-secondary" id="cancelBtn">Cancel</button>
    </div>
  </div>
</form>

<style>
  :root { --UFH: 44px; }
  .uniform-field { height: var(--UFH) !important; min-height: var(--UFH) !important; }

  .chip{font-size:.78rem;padding:.15rem .55rem;border-radius:999px;border:1px solid transparent;display:inline-block}
  .chip.ok{background:#e6ffed;color:#065f46;border-color:#a7f3d0}
  .chip.no{background:#fde2e2;color:#991b1b;border-color:#fecaca}
  .chip.info{background:#eef2ff;color:#3730a3;border-color:#c7d2fe}
  .chip.head{background:#e0f2fe;color:#075985;border-color:#bae6fd}

  .hh-grid{display:grid;grid-template-columns:repeat(1,minmax(0,1fr));gap:16px}
  @media (min-width:576px){.hh-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
  @media (min-width:992px){.hh-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
  @media (min-width:1200px){.hh-grid{grid-template-columns:repeat(4,minmax(0,1fr))}}
  .hh-card{border:1px solid #e5e7eb;border-radius:12px;padding:14px;box-shadow:0 4px 10px rgba(0,0,0,.04);cursor:pointer;background:#fff;transition:transform .15s ease, box-shadow .15s ease}
  .hh-card:hover{box-shadow:0 12px 24px rgba(0,0,0,.08);transform:translateY(-2px)}

  .modal.d-block { display: block; }
  body.modal-open { overflow: hidden; }
</style>


<style>
  :root { --UFH: 44px; }
  .uniform-field { height: var(--UFH) !important; min-height: var(--UFH) !important; }

  .chip{font-size:.78rem;padding:.15rem .55rem;border-radius:999px;border:1px solid transparent;display:inline-block}
  .chip.ok{background:#e6ffed;color:#065f46;border-color:#a7f3d0}
  .chip.no{background:#fde2e2;color:#991b1b;border-color:#fecaca}
  .chip.info{background:#eef2ff;color:#3730a3;border-color:#c7d2fe}
  .chip.head{background:#e0f2fe;color:#075985;border-color:#bae6fd}

  .hh-grid{display:grid;grid-template-columns:repeat(1,minmax(0,1fr));gap:16px}
  @media (min-width:576px){.hh-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
  @media (min-width:992px){.hh-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
  @media (min-width:1200px){.hh-grid{grid-template-columns:repeat(4,minmax(0,1fr))}}
  .hh-card{border:1px solid #e5e7eb;border-radius:12px;padding:14px;box-shadow:0 4px 10px rgba(0,0,0,.04);cursor:pointer;background:#fff;transition:transform .15s ease, box-shadow .15s ease}
  .hh-card:hover{box-shadow:0 12px 24px rgba(0,0,0,.08);transform:translateY(-2px)}

  .modal.d-block { display: block; }
  body.modal-open { overflow: hidden; }
</style>

<script>
  // Small helpers mirrored from homex.php (safe if duplicated)
  function toBool(v){ if (typeof v==='boolean') return v; var s=String(v??'').trim().toUpperCase(); return ['1','TRUE','YES','Y','OK','ELIGIBLE','SUCCESS','VALID','ACTIVE'].includes(s); }
  function extractNID(s){ var d=String(s||'').replace(/\D+/g,''); return /^\d{16}$/.test(d)?d:''; }
  function extractUPID(s){ var t=String(s||'').trim(); return t.length?t:''; }
  function handleDocumentTypeChange(){
    var t=(document.getElementById('documentType')?.value||'').toUpperCase();
    var nidTop=document.getElementById('documentNumber');
    var upidTop=document.getElementById('documentUPID');
    var midNID=document.getElementById('nida');
    var midUPID=document.getElementById('upid');
    if (t==='NID'){ if(nidTop){nidTop.style.display=''; nidTop.required=true;} if(upidTop){upidTop.style.display='none'; upidTop.required=false;} if(midUPID){midUPID.style.display='none';} if(midNID){midNID.style.display='';} }
    else if (t==='UPI' || t==='UPID'){ if(nidTop){nidTop.style.display='none'; nidTop.required=false;} if(upidTop){upidTop.style.display=''; upidTop.required=true;} if(midNID){midNID.style.display='none';} if(midUPID){midUPID.style.display='';} }
    else { if(nidTop){nidTop.style.display='none'; nidTop.required=false;} if(upidTop){upidTop.style.display='none'; upidTop.required=false;} }
  }
  function handleInsuranceFosaHint(){
    var sel=document.getElementById('insurance_id');
    var txt= sel && sel.options[sel.selectedIndex] ? sel.options[sel.selectedIndex].text : '';
    var fosa=document.getElementById('mmiFosa');
    if(!fosa) return; fosa.style.display = /MMI/i.test(txt) ? '' : 'none';
  }
  function toggleInsurance(){}

  document.addEventListener('DOMContentLoaded', function(){
    var ins=document.getElementById('insurance_id');
    if (ins && ins.disabled) ins.disabled=false;
    handleDocumentTypeChange(); handleInsuranceFosaHint();

    var topNid=document.getElementById('documentNumber'), midNID=document.getElementById('nida');
    var topUpid=document.getElementById('documentUPID'), midUPID=document.getElementById('upid');
    if (topNid && midNID){ topNid.addEventListener('input', ()=>{ var v=extractNID(topNid.value); if(v&&midNID) midNID.value=v; }); }
    if (topUpid && midUPID){ topUpid.addEventListener('input', ()=>{ var v=extractUPID(topUpid.value); if(v&&midUPID) midUPID.value=v; }); }
  });

  // Optional: clicking "Select a Name" opens household modal (if eligibility already fetched)
  (function hookBeneClick(){
    const bene = document.getElementById('benes_name');
    if (!bene) return;
    bene.addEventListener('click', function(){
      if (window.__elig?.raw) {
        // Use existing JSON to open modal
        if (typeof openEligibilityModal === 'function') openEligibilityModal(window.__elig.raw);
        else {
          // fallback: trigger a small event any listener can catch
          try { window.dispatchEvent(new CustomEvent('eligibility:open', { detail: window.__elig.raw })); } catch(_){}
        }
      } else {
        alert('Run eligibility check first to list family members.');
      }
    });
  })();
  // Small helpers mirrored from homex.php (safe if duplicated)
  function toBool(v){ if (typeof v==='boolean') return v; var s=String(v??'').trim().toUpperCase(); return ['1','TRUE','YES','Y','OK','ELIGIBLE','SUCCESS','VALID','ACTIVE'].includes(s); }
  function extractNID(s){ var d=String(s||'').replace(/\D+/g,''); return /^\d{16}$/.test(d)?d:''; }
  function extractUPID(s){ var t=String(s||'').trim(); return t.length?t:''; }
  function handleDocumentTypeChange(){
    var t=(document.getElementById('documentType')?.value||'').toUpperCase();
    var nidTop=document.getElementById('documentNumber');
    var upidTop=document.getElementById('documentUPID');
    var midNID=document.getElementById('nida');
    var midUPID=document.getElementById('upid');
    if (t==='NID'){ if(nidTop){nidTop.style.display=''; nidTop.required=true;} if(upidTop){upidTop.style.display='none'; upidTop.required=false;} if(midUPID){midUPID.style.display='none';} if(midNID){midNID.style.display='';} }
    else if (t==='UPI' || t==='UPID'){ if(nidTop){nidTop.style.display='none'; nidTop.required=false;} if(upidTop){upidTop.style.display=''; upidTop.required=true;} if(midNID){midNID.style.display='none';} if(midUPID){midUPID.style.display='';} }
    else { if(nidTop){nidTop.style.display='none'; nidTop.required=false;} if(upidTop){upidTop.style.display='none'; upidTop.required=false;} }
  }
  function handleInsuranceFosaHint(){
    var sel=document.getElementById('insurance_id');
    var txt= sel && sel.options[sel.selectedIndex] ? sel.options[sel.selectedIndex].text : '';
    var fosa=document.getElementById('mmiFosa');
    if(!fosa) return; fosa.style.display = /MMI/i.test(txt) ? '' : 'none';
  }
  function toggleInsurance(){}

  document.addEventListener('DOMContentLoaded', function(){
    var ins=document.getElementById('insurance_id');
    if (ins && ins.disabled) ins.disabled=false;
    handleDocumentTypeChange(); handleInsuranceFosaHint();

    var topNid=document.getElementById('documentNumber'), midNID=document.getElementById('nida');
    var topUpid=document.getElementById('documentUPID'), midUPID=document.getElementById('upid');
    if (topNid && midNID){ topNid.addEventListener('input', ()=>{ var v=extractNID(topNid.value); if(v&&midNID) midNID.value=v; }); }
    if (topUpid && midUPID){ topUpid.addEventListener('input', ()=>{ var v=extractUPID(topUpid.value); if(v&&midUPID) midUPID.value=v; }); }
  });

  // Optional: clicking "Select a Name" opens household modal (if eligibility already fetched)
  (function hookBeneClick(){
    const bene = document.getElementById('benes_name');
    if (!bene) return;
    bene.addEventListener('click', function(){
      if (window.__elig?.raw) {
        // Use existing JSON to open modal
        if (typeof openEligibilityModal === 'function') openEligibilityModal(window.__elig.raw);
        else {
          // fallback: trigger a small event any listener can catch
          try { window.dispatchEvent(new CustomEvent('eligibility:open', { detail: window.__elig.raw })); } catch(_){}
        }
      } else {
        alert('Run eligibility check first to list family members.');
      }
    });
  })();
</script>

