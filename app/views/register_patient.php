<?php require __DIR__ . '/register/manage_adress.php' ?>
<form method="POST" action="app/controllers/PatientController.php">
    <div class="row g-2 mx-1 p-1 rounded">
        <div class="col-md-12 d-flex rounded mb-2">
            <div id="documentNumberContainer" class="position-relative col-md-4">
                <!-- Identification Type select option -->
                <label for="documentType">Identification Type <font color=red>*</font><?= $online; ?></label>
                <select id="documentType" name="documentType" class="form-control mb-2"
                    onchange="handleDocumentTypeChange()">
                    <option value="">Select Identification Type</option>
                    <?php if ($online == 0): ?>
                    <option value="NID">NIDA</option>
                    <option value="UPI">UPID</option>
                    <option value="TEMPID">Unknown</option>
                    <?php else: ?>
                    <option value="TEMPID">Unknown</option>
                    <?php endif; ?>
                </select>
            </div>
            <div id="documentNumberContainer" class="position-relative col-md-4">
                <!-- select insurance option -->
                <label for="insurance_id">Insurance Type <font color=red>*</font></label>
                <select id="insurance_id" name="insurance_id" onchange="toggleInsurance()"
                    class="form-control border border-secondary mb-2" required disabled>
                    <option value="">Select Insurance</option>
                    <?php foreach ($insurances as $insurance): ?>
                    <option value="<?= $insurance['id']; ?>"><?= $insurance['insurance']; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="col-md-3">
            <input type="text" id="documentNumber" class="form-control mb-2" placeholder="Enter NIDA *"
                style=" display:none;">
            <input type="text" id="documentUPID" class="form-control mb-2" placeholder="Enter UPID *"
                style=" display:none;">
            <input type="hidden" id="tempid_value" value="<?= $temp ?>">
            <input type="hidden" id="generated_upid" value="<?= $generatedUPID ?>">
            <div id="musa" style="display: none;">
                <?php if (file_exists($file)): ?>
                <?php
					$id = $familyInfo[0]->id ?? null;
					if (empty($id))
						echo '<input disabled style="font-size:16px;" class="form-control border border-secondary mb-2" autocomplete="off" value="" type="text" size="50" minlength="16" maxlength="16" name="insurance_code_musa" onKeyup="getVote2(this.value)"/>';
					else
						echo '<input disabled style="font-size:16px;" class="form-control border border-secondary mb-2" autocomplete="off" value="' . $id . '" type="text" size="50" minlength="16" maxlength="16" name="insurance_code_musa" onKeyup="getVote2(this.value)" />';
					?>
                <?php else: ?>
                <input disabled style="font-size:16px;" class="form-control border border-secondary mb-2"
                    autocomplete="off" value="" type="text" size="50" minlength="16" maxlength="16"
                    name="insurance_code_musa" onKeyup="getVote2(this.value)"
                    placeholder="ID number/ Application Number(if no ID)" autofocus="autofocus" />
                <?php endif; ?>

                <input disabled id="benes_name" name="beneficiary" type="text" size="50"
                    class="form-control border border-secondary mb-2" placeholder="Select a Name"
                    onclick="showSuggestions(this.value, 'bene');" autocomplete="off">
                <div id="bene_suggestions" class="list-group position-fixed"
                    style="z-index: 1; width: 32%; overflow: auto; max-height: 200px;background:#069;"></div>
                <!-- hidden input for first and last name -->
                <div class="d-flex">
                    <input type="hidden" id="first_name" name="first_name" placeholder="First name"
                        class="form-control border border-secondary my-2 mr-2">
                    <input type="hidden" id="last_name" name="last_name" placeholder="Last name"
                        class="form-control border border-secondary my-2 mr-2">
                </div>

                <input disabled type="hidden" id="doctype" name="doctype"
                    class="form-control border border-secondary mb-2" placeholder="SELECT A NAME">
            </div>
            <!-- Generic beneficiary input for all insurances except MUSA
			<input type="text" id="bene" name="beneficiary" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY NAME"
			style="display: none;" required> -->


            <?php location(); ?>
            <input type="hidden" name="section" value="<?= $section['fosaid'] ?>" id="">
            <input type="hidden" name="user_id" value="<?= $user ?>" id="">
            <input type="hidden" name="service_id" value="1" id="">
            <div class="d-flex">
                <input type="text" id="telephone" name="tel" class="form-control border border-secondary my-2 mr-2"
                    placeholder="TELEPHONE" pattern="^07[2-9][0-9]{7}$" maxlength="10" minlength="10"
                    title="Enter a valid Rwandan phone number starting with 07 (e.g. 0781234567)" required>
                <!-- <input type="text" id="telephone" name="tel" class="form-control border border-secondary my-2 mr-2" placeholder="TELEPHONE" required> -->

                <select id="zone" name="zone" class="form-control border border-secondary my-2">
                    <option value="">Select a Zone</option>
                    <option value="Z">Zone</option>
                    <option value="HZ">Hors Zone</option>
                    <option value="HD">Hors District</option>
                </select>
            </div>
            <!-- insurance musa  -->
            <div class="d-flex">
                <?php $categorie = $link->query("SELECT id, categorie,percentage FROM insurance_patients WHERE insu_id = 1"); ?>
                <select id="categorie" name="insu_client_id" onchange="toggleInsurance()"
                    class="form-control border border-secondary my-2 mr-2" style="display: none;">
                    <option value="">Select categorie</option>
                    <?php foreach ($categorie as $categorie): ?>
                    <option value="<?= $categorie['id']; ?>"><?= $categorie['categorie']; ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="disability" id="disability" class="form-control border border-secondary my-2"
                    style="display: none;">
                    <option value="">Select a Disability</option>
                    <option value="1">YES</option>
                    <option value="0">NO</option>
                </select>
            </div>
            <!-- serie and affiliation rssb-->

            <div class="d-flex">
                <!-- <input id="serie_rssb" type="text" name="serie" class="form-control border border-secondary mr-2"
					placeholder="Serie" style="display: none;"> -->
                <input id="serie_rssb" name="serie_rssb" type="text" class="form-control border border-secondary mr-2"
                    style="display:none" placeholder="Serie ">

                <input id="affiliation_rssb" type="text" name="num_affiliation_rssb"
                    class="form-control border border-secondary ml-2" placeholder="No. d'affiliation"
                    style="display: none;">
            </div>
            <input type="text" id="rssb_adherent" name="rssb_adherent" class="form-control border border-secondary mt-2"
                placeholder="Noms de l'adherant" style="display: none;">
            <input type="text" id="departement_rssb" name="departement_rssb"
                class="form-control border border-secondary mt-2" placeholder="Departement affectaire"
                style="display: none;">

            <!-- insurance rssb  -->

            <?php $rssb_percentages = $link->query("SELECT id, categorie,percentage FROM insurance_patients WHERE insu_id = 2 AND percentage = 15"); ?>
            <select id="rssb_percentages" name="rssb_percentages" onchange="toggleInsurance()"
                class="form-control border border-secondary my-2 insurance-percentage" style="display: none;">
                <option value="">Select Insurance</option>
                <?php foreach ($rssb_percentages as $percentage): ?>
                <option value="<?= $percentage['id']; ?>"><?= $percentage['percentage']; ?></option>
                <?php endforeach; ?>
            </select>

            <!-- insurance prive  -->
            <input type="hidden" id="prive_percentages" name="prive_percentages" value="62" style="display: none;">

            <!-- serie and affiliation MMI-->
            <input type="hidden" name="insurance_id" id="insurance_id_post">


            <div class="d-flex">
                <input id="serie_mmi" type="text" name="serie_mmi" class="form-control border border-secondary mr-2"
                    placeholder="Serie" style="display: none;">
                <input id="affiliation_mmi" type="text" name="num_affiliation_mmi"
                    class="form-control border border-secondary ml-2" placeholder="No. d'affiliation"
                    style="display: none;">
            </div>
            <input type="text" id="mmi_adherent" name="mmi_adherent" class="form-control border border-secondary mt-2"
                placeholder="Noms de l'adherant" style="display: none;">

            <!-- insurance MMI  -->
            <?php $mmi_percentages = $link->query("SELECT id, categorie,percentage FROM insurance_patients WHERE insu_id = 4 AND percentage = 15"); ?>
            <select id="mmi_percentages" name="mmi_percentages" onchange="toggleInsurance()"
                class="form-control border border-secondary my-2 insurance-percentage" style="display: none;">
                <option value="">Select Percentage</option>
                <?php foreach ($mmi_percentages as $percentage): ?>
                <option value="<?= $percentage['id']; ?>"><?= $percentage['percentage']; ?></option>
                <?php endforeach; ?>
            </select>
            <!-- serie and affiliation PRIME-->

            <div class="d-flex">
                <input id="scheme_prime" type="text" name="serie" class="form-control border border-secondary mr-2"
                    placeholder="Scheme Name" style="display: none;">
                <input id="card_prime" type="text" name="insurance_code_prime"
                    class="form-control border border-secondary ml-2" placeholder="Card no" style="display: none;">
            </div>
            <!-- insurance PRIME  -->

            <?php $prime_percentages = $link->query("SELECT id, categorie,percentage FROM insurance_patients WHERE insu_id = 6"); ?>
            <select id="prime_percentages" name="prime_percentages" onchange="toggleInsurance()"
                class="form-control border border-secondary my-2 insurance-percentage" style="display: none;">
                <option value="">Select Percentage</option>
                <?php foreach ($prime_percentages as $percentage): ?>
                <option value="<?= $percentage['id']; ?>"><?= $percentage['percentage']; ?></option>
                <?php endforeach; ?>
            </select>
            <!-- card no UBF -->
            <input id="card_ubf" type="text" name="insurance_code_ubf" class="form-control border border-secondary ml-2"
                placeholder="Card no" style="display: none;">

            <!-- insurance UBF  -->

            <?php $ubf_percentages = $link->query("SELECT id, categorie,percentage FROM insurance_patients WHERE insu_id = 7"); ?>
            <select id="ubf_percentages" name="ubf_percentages" onchange="toggleInsurance()"
                class="form-control border border-secondary my-2 insurance-percentage" style="display: none;">
                <option value="">Select Percentage</option>
                <?php foreach ($ubf_percentages as $percentage): ?>
                <option value="<?= $percentage['id']; ?>"><?= $percentage['percentage']; ?></option>
                <?php endforeach; ?>
            </select>

            <!-- card no EDEN -->
            <input id="card_eden" type="text" name="insurance_code_eden"
                class="form-control border border-secondary ml-2" placeholder="Card no" style="display: none;">

            <!-- insurance EDEN  -->

            <?php $eden_percentages = $link->query("SELECT id, categorie,percentage FROM insurance_patients WHERE insu_id = 8"); ?>
            <select id="eden_percentages" name="eden_percentages" onchange="toggleInsurance()"
                class="form-control border border-secondary my-2 insurance-percentage" style="display: none;">
                <option value="">Select Percentage</option>
                <?php foreach ($eden_percentages as $percentage): ?>
                <option value="<?= $percentage['id']; ?>"><?= $percentage['percentage']; ?></option>
                <?php endforeach; ?>
            </select>
            <!-- card no UR -->
            <input id="card_ur" type="text" name="insurance_code_ur" class="form-control border border-secondary ml-2"
                placeholder="Card no" style="display: none;">

            <!-- insurance UR  -->
            <?php $ur_percentages = $link->query("SELECT id, categorie,percentage FROM insurance_patients WHERE insu_id = 9"); ?>
            <select id="ur_percentages" name="ur_percentages" onchange="toggleInsurance()"
                class="form-control border border-secondary my-2 mr-2 insurance-percentage" style="display: none;">
                <option value="">Select Percentage</option>
                <?php foreach ($ur_percentages as $percentage): ?>
                <option value="<?= $percentage['id']; ?>"><?= $percentage['percentage']; ?></option>
                <?php endforeach; ?>
            </select>
            <!-- serie and affiliation SANLAM-->

            <div class="d-flex">
                <input id="serie_san" type="text" name="serie" class="form-control border border-secondary mr-2"
                    placeholder="Serie" style="display: none;">
                <input id="affiliation_san" type="text" name="num_affiliation_sanlam"
                    class="form-control border border-secondary ml-2" placeholder="No. d'affiliation"
                    style="display: none;">
            </div>
            <!-- insurance SANLAM  -->
            <?php $ur_percentages = $link->query("SELECT id, categorie,percentage FROM insurance_patients WHERE insu_id = 16"); ?>
            <select id="san_percentages" name="san_percentages" onchange="toggleInsurance()"
                class="form-control border border-secondary my-2 mr-2 insurance-percentage" style="display: none;">
                <option value="">Select Percentage</option>
                <?php foreach ($ur_percentages as $percentage): ?>
                <option value="<?= $percentage['id']; ?>"><?= $percentage['percentage']; ?></option>
                <?php endforeach; ?>
            </select>
            <!-- serie and affiliation RADIANT-->

            <div class="d-flex">
                <input id="serie_rad" type="text" name="serie" class="form-control border border-secondary mr-2"
                    placeholder="Serie" style="display: none;">
                <input id="affiliation_rad" type="text" name="num_affiliation_radiant"
                    class="form-control border border-secondary ml-2" placeholder="No. d'affiliation"
                    style="display: none;">
            </div>
            <!-- insurance RADIANT  -->
            <?php $ur_percentages = $link->query("SELECT id, categorie,percentage FROM insurance_patients WHERE insu_id = 17"); ?>
            <select id="rad_percentages" name="rad_percentages" onchange="toggleInsurance()"
                class="form-control border border-secondary my-2 mr-2 insurance-percentage" style="display: none;">
                <option value="">Select Percentage</option>
                <?php foreach ($ur_percentages as $percentage): ?>
                <option value="<?= $percentage['id']; ?>"><?= $percentage['percentage']; ?></option>
                <?php endforeach; ?>
            </select>
            <!-- card no GBV -->
            <input id="card_gbv" type="text" name="insurance_code_gbv" class="form-control border border-secondary ml-2"
                placeholder="Card no" style="display: none;">

            <!-- insurance GBV -->
            <?php $gbv_percentages = $link->query("SELECT id, categorie,percentage FROM insurance_patients WHERE insu_id = 20"); ?>
            <select id="gbv_percentages" name="gbv_percentages" onchange="toggleInsurance()"
                class="form-control border border-secondary my-2 insurance-percentage" style="display: none;">
                <option value="">Select Percentage</option>
                <?php foreach ($gbv_percentages as $percentage): ?>
                <option value="<?= $percentage['id']; ?>"><?= $percentage['percentage']; ?></option>
                <?php endforeach; ?>
            </select>


            <div id="prisoner" style="display: none;">
                <span class="bg-light mr-5">Prisoner</span>
                Yes<input type="checkbox" value="yes" name="prisoner" class="mx-2">&emsp;&emsp;&emsp;
                No<input type="checkbox" value="no" name="prisoner" class="mx-2">
            </div>
            <div class="d-flex">
                <select id="gender" name="sex" class="form-control border border-secondary my-2 mr-2" required>
                    <option value="1">Male</option>
                    <option value="2">Female</option>
                </select>
                <select id="services" name="service_id" class="form-control border border-secondary my-2" required>
                    <option value="">Select a Service</option>
                </select>
            </div>
        </div>
        <fieldset class="col-md-3 mx-1 rounded">
            <legend id="leg_musa" style="display: none;">Mutuel de Sante (CBHI)</legend>
            <legend id="leg_rssb" style="display: none;">RSSB</legend>
            <legend id="prive" style="display: none;">PRIVE</legend>
            <legend id="mmi" style="display: none;">MMI</legend>
            <legend id="leg_indigent" style="display: none;">INDIGENTS</legend>
            <legend id="prime" style="display: none;">PRIME</legend>
            <legend id="ubf" style="display: none;">UBF</legend>
            <legend id="eden" style="display: none;">EDEN</legend>
            <legend id="ur" style="display: none;">UR</legend>
            <legend id="sanlam" style="display: none;">SANLAM</legend>
            <legend id="radiant" style="display: none;">RADIANT</legend>
            <legend id="prisoners" style="display: none;">PRISONER</legend>
            <legend id="save" style="display: none;">SAVE THE CHILDREN</legend>
            <legend id="gbv" style="display: none;">GBV</legend>

            <input type="date" name="date" class="form-control border border-secondary mb-2"
                value="<?php echo date('Y-m-d') ?>">
            <div id="benes_eligibility" class="form-control mb-4"
                style="background: none;border:none;color:green;height:20px;display:none;"></div>
            <!-- <input type="hidden" id="bene" class="form-control border border-secondary mb-2" placeholder="BENEFICIARY NAME" style="display: none;" required> -->
            <input type="text" id="bene" name="beneficiary" class="form-control border border-secondary mb-2"
                placeholder="BENEFICIARY NAME" style="display: none;" required>
            <div id="suggestions" class="suggestions"></div>
            <input type="text" id="benes_chef" name="chef" class="form-control border border-secondary mb-2"
                placeholder="NOM DU CHEF DE MENAGE" style="display: none;">
            <input type="text" id="nida" name="nida" class="form-control mb-2" placeholder="BENEFICIARY NIDA ID"
                required>
            <input id="famille" type="text" name="famille" class="form-control border border-secondary mb-2 "
                style="display: none;" value="0" placeholder="BENEFICIARY CBHI ID" onchange="compareInputs()" required>


            <input type="text" id="upid" name="upid" class="form-control mb-2" placeholder="BENEFICIARY UPID" required
                readonly>
            <div class="d-flex">
                <input type="text" id="d" name="d" class="form-control border border-secondary " placeholder="Day"
                    required>
                <input type="text" id="m" name="m" class="form-control border border-secondary mx-2" placeholder="Month"
                    required>
                <input type="text" id="y" name="y" class="form-control border border-secondary " placeholder="Year"
                    required>
            </div>
        </fieldset>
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
<script>
// Function to fetch services and populate the select dropdown
window.onload = function() {
    // API endpoint
    const apiUrl = base_url + 'app/api/get_services.php';

    // Fetch data from the API
    fetch(apiUrl)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                const serviceSelect = document.getElementById('services');
                // Loop through the services data and create an option for each
                data.data.forEach(service => {
                    const option = document.createElement('option');
                    option.value = service.id;
                    option.textContent = service.service;
                    serviceSelect.appendChild(option);
                });
            }
        })
        .catch(error => console.error('Error fetching services:', error));
};
</script>