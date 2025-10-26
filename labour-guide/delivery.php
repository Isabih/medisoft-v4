<?php
// Helper functions - define once
function renderInput($label, $name, $value, $type = 'text')
{
  echo '<div class="col-md-6 form-group">';
  echo "<label class='form-label'>{$label}</label>";
  echo "<input type='{$type}' class='form-control' name='{$name}' data-field='{$name}' value='" . htmlspecialchars($value ?? '') . "'>";
  echo '</div>';
}

function renderSelect($label, $name, $options, $value)
{
  echo '<div class="col-md-6 form-group">';
  echo "<label class='form-label'>{$label}</label>";
  echo "<select class='form-control' name='{$name}' data-field='{$name}'>";
  echo "<option value=''>-- Select --</option>";
  foreach ($options as $option) {
    $selected = ($option === ($value ?? '')) ? 'selected' : '';
    echo "<option value='{$option}' {$selected}>{$option}</option>";
  }
  echo '</select>';
  echo '</div>';
}

// Decode JSON data before rendering the forms
$laborData = json_decode($labor['labor_and_delivery_json'] ?? '{}', true) ?: [];
$deliveryOutcome = json_decode($labor['delivery_outcome_json'] ?? '{}', true) ?: [];
$pph = json_decode($labor['pph_json'] ?? '{}', true) ?: [];
$hypertensive = json_decode($labor['hypertensive_json'] ?? '{}', true) ?: [];
$hypertensiveDisorders = json_decode($labor['hypertensive_disorders_json'] ?? '{}', true) ?: [];




?>

<div class="container-fluid py-4">

  <!-- Hidden current entry id (set after first insert) -->
  <input type="hidden" id="entry_id" value="">

  <!-- Labor and Delivery Information -->
  <div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between">
      <span>Labor and Delivery Information</span>
    </div>
    <div class="card-body">
      <div class="row g-3" id="laborDeliveryForm">

        <!-- Hidden Fields -->
        <input type="hidden" id="patient_id" value="<?= htmlspecialchars($patient_id) ?>">

        <input type="hidden" class="autosave" data-field="labor_and_delivery_json" id="labor_and_delivery_json"
          value="<?= htmlspecialchars($labor['labor_and_delivery_json'] ?? '') ?>">

        <?php
        /**
         * Helper functions (should ideally go in a utilities file)
         */
        if (!function_exists('renderSelect')) {
          function renderSelect($label, $name, $options, $selectedValue = '')
          {
            ?>
            <div class="col-md-6">
              <label for="<?= htmlspecialchars($name) ?>" class="form-label"><?= htmlspecialchars($label) ?></label>
              <select class="form-control autosave" id="<?= htmlspecialchars($name) ?>"
                data-field="<?= htmlspecialchars($name) ?>">
                <option value="">-- Select --</option>
                <?php foreach ($options as $option): ?>
                  <option value="<?= htmlspecialchars($option) ?>" <?= ($selectedValue === $option) ? 'selected' : '' ?>>
                    <?= htmlspecialchars(ucfirst($option)) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <?php
          }
        }

        if (!function_exists('renderInput')) {
          function renderInput($label, $name, $value = '', $type = 'text')
          {
            ?>
            <div class="col-md-6">
              <label for="<?= htmlspecialchars($name) ?>" class="form-label"><?= htmlspecialchars($label) ?></label>
              <input type="<?= htmlspecialchars($type) ?>" class="form-control autosave" id="<?= htmlspecialchars($name) ?>"
                data-field="<?= htmlspecialchars($name) ?>" value="<?= htmlspecialchars($value) ?>">
            </div>
            <?php
          }
        }

        // ----------------------------------------------------
        //  SECTION 1: General Labor Information
        // ----------------------------------------------------
        renderSelect('Companion of choice during labor and delivery', 'labor', ['yes', 'no'], $laborData['labor'] ?? '');
        renderSelect('Onset of labor', 'onset_labour', ['spontaneous', 'induced'], $laborData['onset_labour'] ?? '');
        renderSelect('Prolonged or obstructed labor', 'prolonged_labour', ['yes', 'no'], $laborData['prolonged_labour'] ?? '');
        renderSelect('Use of Oxytocin for labor augmentation', 'oxytocin_labour', ['yes', 'no'], $laborData['oxytocin_labour'] ?? '');

        // ----------------------------------------------------
        //  SECTION 2: Delivery Details
        // ----------------------------------------------------
        // renderInput('Date and time of delivery', 'delivery_time', $laborData['delivery_time'] ?? '', 'datetime-local');
        // renderInput('Time Zone', 'time_zone', $laborData['time_zone'] ?? '');
        renderSelect('Received Intravenous Antibiotics for obstetrical infections', 'antibiotics', ['yes', 'no'], $laborData['antibiotics'] ?? '');
        renderSelect('Use of medical or mechanical induction of labor', 'induction', ['yes', 'no'], $laborData['induction'] ?? '');
        ?>
        <div id="induction_specify_container" class="col-md-6 mt-2" style="display:none;">
          <label class="form-label">Specify Induction Method</label>
          <input type="text" class="form-control autosave" name="induction_specify"
            value="<?= $laborData['induction_specify'] ?? '' ?>"
            placeholder="e.g. Oxytocin, Foley catheter, Misoprostol">
        </div>
        <?php
        renderSelect(
          'Qualification of the provider',
          'provider',
          ['Doctor', 'Nurse', 'Mid Wife', 'Other'],
          $laborData['provider'] ?? ''
        );
        ?>
        <div id="provider_other_container" class="col-md-6 mt-2" style="display:none;">
          <label class="form-label">Specify Provider</label>
          <input type="text" class="form-control autosave" name="provider_other"
            value="<?= $laborData['provider_other'] ?? '' ?>" placeholder="Please specify provider">
        </div>
        <?php

        // ----------------------------------------------------
        //  SECTION 3: Delivery Mode and Location
        // ----------------------------------------------------
        renderSelect(
          'Mode of delivery',
          'mode_delivery',
          ['SVD', 'DVD', 'C', 'Instrumental Delivery'],
          $laborData['mode_delivery'] ?? ''
        );
        renderInput(
          'Date and Time of Delivery',
          'delivery_time',
          $laborData['delivery_time'] ?? '',
          'datetime-local'
        );

        ?>
        <!-- Hidden datetime input (shows only after selecting mode) -->
        <!-- <div id="" class="col-md-6 mt-2" style="display:none;">
          <label class="form-label">Date and Time of Delivery</label>
          <input type="datetime-local" class="form-control autosave" name="delivery_time"
            value="<?= $laborData['delivery_time'] ?? '' ?>">
        </div> -->

        <?php

        renderSelect('Delivery location', 'location', [
          'Home',
          'Health Center',
          'District Hospital',
          'Referral Hospital'
        ], $laborData['location'] ?? '');

        // ----------------------------------------------------
        //  SECTION 4: Complications
        // ----------------------------------------------------
        renderSelect('Postpartum complications to the mother (within 24 hrs)', 'postpartum_mother', [
          'None',
          'Postpartum Hemorrhage (PPH)',
          'Retained Placenta / membranes',
          'Genital tract trauma (lacerations, rupture, hematoma)',
          'Infection / Sepsis',
          'Hypertensive Disorders (Preeclampsia, Eclampsia)',
          'Shock',
          'Other'
        ], $laborData['postpartum_mother'] ?? '');
        ?>
        <div class="col-md-6" id="specify_mother_complications_container" style="display: none;">
          <label class="form-label">Specify Mother Complications</label>
          <textarea class="form-control" name="specify_mother_complications" rows="3"></textarea>
        </div>
        
        <?php

        renderSelect('Complications to the newborn (within 24 hrs)', 'newborn_complications', [
          'None',
          'Birth Asphyxia',
          'Respiratory distress',
          'Neonatal sepsis / infection',
          'Low birth weight (<2500 g)',
          'Prematurity',
          'Hypothermia',
          'Congenital malformation',
          'Stillbirth',
          'Early neonatal death (<24 hrs)',
          'Other'
        ], $laborData['newborn_complications'] ?? '');
        ?>
        <div class="col-md-6" id="specify_newborn_complications_container" style="display: none;">
          <label class="form-label">Specify Newborn Complications</label>
          <textarea class="form-control" name="specify_newborn_complications" rows="3">
    <?= htmlspecialchars($laborData['specify_newborn_complications'] ?? '') ?>
  </textarea>
        </div>
        <?php

        // ----------------------------------------------------
        //  SECTION 5: Term Delivery (moved up before Post Abortion Care)
        // ----------------------------------------------------
        renderSelect(
          'Was it a term delivery?',
          'term_delivery',
          ['Yes', 'No', 'Unknown'],
          $laborData['term_delivery'] ?? ''
        );
        ?>
        <div class="col-md-6 mt-2" id="noTermReasonContainer"
          style="display: <?= (isset($laborData['term_delivery']) && $laborData['term_delivery'] === 'No') ? 'block' : 'none' ?>;">
          <label for="no_term" class="form-label">If not, age of pregnancy (weeks)</label>
          <input type="number" class="form-control autosave" id="no_term" data-field="no_term"
            value="<?= htmlspecialchars($laborData['no_term'] ?? '') ?>" placeholder="Enter age of pregnancy in weeks"
            min="0" max="45">
        </div>
        <?php
        // ----------------------------------------------------
        //  SECTION 6: Post-Delivery Care
        // ----------------------------------------------------
        renderSelect('Delivery with episiotomy', 'episiotomy', ['yes', 'no'], $laborData['episiotomy'] ?? '');
        renderSelect('Oxytocin immediately after birth', 'oxytocin_after', ['yes', 'no'], $laborData['oxytocin_after'] ?? '');
        renderSelect('Post Abortion Care', 'post_abortion', ['yes', 'no'], $laborData['post_abortion'] ?? '');
        ?>





      </div>
    </div>

  </div>

  <!-- Delivery Outcome -->
  <div id="deliveryOutcomeForm" class="card mb-4">
    <input type="hidden" class="autosave" data-field="delivery_outcome_json" id="delivery_outcome_json"
      value="<?= htmlspecialchars($labor['delivery_outcome_json'] ?? '') ?>">

    <div class="card-header d-flex align-items-center justify-content-between">
      <span>Delivery Outcome</span>
    </div>
    <div class="card-body">
      <div class="row g-3">
        <?php
        renderSelect('Maternal Outcome', 'maternal_outcome', ['Good', 'Bad', 'Death'], $deliveryOutcome['maternal_outcome'] ?? '');
        // renderInput('Maternal Outcome', 'maternal_outcome', $deliveryOutcome['maternal_outcome'] ?? '');
        // Add more fields as needed
        ?>
      </div>
    </div>
  </div>

  <!-- Postpartum Hemorrhage (PPH) -->
  <div id="pphForm" class="card mb-4">
    <input type="hidden" class="autosave" data-field="pph_json" id="pph_json"
      value="<?= htmlspecialchars($labor['pph_json'] ?? '') ?>">

    <div class="card-header d-flex align-items-center justify-content-between">
      <span>Postpartum Hemorrhage (PPH)</span>
    </div>
    <div class="card-body">
      <div class="row g-3">
        <?php
        // Sample data: replace $pph with your actual data source
        $pph = [
          'uterotonics_used' => 'Others',           // selected option
          'uterotonics_others' => ''   // textarea value if Others selected
        ];

        // Define options array
        $options = ['Oxytocin', 'Carbetocin', 'Cytotec (Misoprostol)', 'None', 'Others'];

        // Get selected value (string)
        $selected = $pph['uterotonics_used'] ?? '';
        ?>
        <div class="col-md-6">
          <label for="uterotonics_used" class="form-label">
            Uterotonics used in active management of the third stage of labor (1)
          </label>
          <select id="uterotonics_used" name="uterotonics_used" class="form-control">
            <option value="">-- Select --</option>
            <?php foreach ($options as $opt): ?>
              <option value="<?= htmlspecialchars($opt) ?>" <?= ($opt === $selected) ? 'selected' : '' ?>>
                <?= htmlspecialchars($opt) ?>
              </option>
            <?php endforeach; ?>
          </select>

          <!-- 'Others' field (appears below select) -->
          <div id="uterotonicsOthersContainer"
            style="display: <?= ($selected === 'Others') ? 'block' : 'none' ?>; margin-top: 10px;">
            <label for="uterotonics_others" class="form-label">Please specify others</label>
            <textarea id="uterotonics_others" name="uterotonics_others" class="form-control autosave"
              data-field="uterotonics_others"
              rows="2"><?= htmlspecialchars($pph['uterotonics_others'] ?? '') ?></textarea>
          </div>
        </div>


        <!-- JavaScript to toggle textarea -->
        <script>
          document.getElementById('uterotonics_used').addEventListener('change', function () {
            const showTextarea = this.value === 'Others';
            document.getElementById('uterotonicsOthersContainer').style.display = showTextarea ? 'block' : 'none';
          });
        </script>
        <?php

        // Placenta Delivery select
        renderSelect(
          'Placenta Delivery',
          'placenta_delivery',
          ['Spontaneous', 'Assisted', 'Manually removed'],
          $pph['placenta_delivery'] ?? ''
        );
        ?>




        <?php

        renderSelect(
          'Calibrated Drapes Used to Assess the bleeding after delivery',
          'calibrated_drapes',
          ['Yes', 'No'],
          $pph['calibrated_drapes'] ?? ''
        ); ?>
        <!-- Hidden input (shown only if 'Yes' is selected) -->
        <div id="blood_loss_container" class="col-md-6 mt-2" style="display:none;">
          <label class="form-label">Write the quantity of blood loss (mls)</label>
          <input type="number" class="form-control autosave" name="blood_loss_quantity"
            value="<?= $pph['blood_loss_quantity'] ?? '' ?>" placeholder="Enter quantity in mL" min="0" step="1">
        </div>
        <?php

        renderSelect(
          'Did the woman diagnosed as having Postpartum hemorrhage?',
          'pph_diagnosed',
          ['Yes', 'No'],
          $pph['pph_diagnosed'] ?? ''
        );
        ?>

        <?php
        renderSelect('Cause Of Cause of PPH (if known)', 'pph_cause', [
          'Utery Atony',
          'Retained Placenta / tissue',
          'Genital track Trauma (lacerations, rupture)',
          'Coagulopathy',
          'Other'
        ], $pph['pph_cause'] ?? '');
        ?>
        <!-- Hidden textarea for "Other" cause -->
        <div id="pph_cause_other_container" class="col-md-6 mt-2" style="display:none;">
          <label class="form-label">Specify Other Cause</label>
          <textarea class="form-control autosave" name="pph_cause_other" rows="3"
            placeholder="Describe the other cause of PPH"><?= htmlspecialchars($pph['pph_cause_other'] ?? '') ?></textarea>
        </div>
        <?php

        renderSelect(
          'Management given (Select all that apply)',
          'pph_management',
          [
            'Uterotonics – Oxytocin',
            'Uterotonics – Carbetocin',
            'Uterotonics – Cytotec',
            'Tranexamic Acid',
            'Uterine massage',
            'Uterine Revision',
            'Manual removal of placenta',
            'Intrauterine Ballon Tamponade',
            'Non-Pneumatic Anti-Shock Garment',
            'Repair of lacerations',
            'Blood transfusion',
            'Referral to higher facility'
          ],
          $pph['pph_management'] ?? ''
        );

        // renderInput(
        //   'Time of PPH data entry',
        //   'pph_time',
        //   $pph['pph_time'] ?? '',
        //   'datetime-local'
        // );
        ?>
      </div>
    </div>
  </div>

  <!-- Hypertensive Disorders in Pregnancy -->
  <div class="card mb-4" id="hypertensiveForm">
    <div class="card-header d-flex align-items-center justify-content-between">
      <span>Hypertensive Disorders in Pregnancy</span>
    </div>
    <div class="card-body">
      <div class="row g-3">
        <?php
        renderSelect('Type of Hypertensive Disorder', 'hypertensive_type', [' Chronic Hypertension (Pre-existing)', 'Gestational Hypertension (after 20 weeks, no proteinuria)', ' Pre-eclampsia(Hypertension + protenuria/organ involvement)', 'Eclampsia(hypertension + convulsions)', 'HELLP Syndrome', 'other'], $hypertensive['hypertensive_type'] ?? '');
        ?>
        <!-- Hidden input for "Other" specification -->
        <div id="hypertensive_other_container" class="col-md-6 mt-2" style="display:none;">
          <label class="form-label">Specify Other Hypertensive Disorder</label>
          <input type="text" class="form-control autosave" name="hypertensive_other"
            value="<?= htmlspecialchars($hypertensive['hypertensive_other'] ?? '') ?>" placeholder="Please specify">
        </div>
        <?php
       
        renderSelect('Proteinuria at Diagnosis (if tested)', 'proteinuria', ['None','+','++','+++', 'Not tested' ], $hypertensive['proteinuria'] ?? '');

        renderInput('Time of Diagnosis', 'diagnosis_time', $hypertensive['diagnosis_time'] ?? '','datetime-local' );
        renderSelect('Symptoms Present', 'symptoms_present', [' Headache', ' Blurred Vision / visual disturbances ', ' Epigastric pain ', ' Convulsions ', 'swelling (edema)', 'other'], $hypertensive['symptoms_present'] ?? '');
        renderSelect('Complications Noted', 'complications_noted', [' Eclampsia', ' HELLP syndrome ', ' Pulmonary edema ', ' stroke ', 'Renal Failure', 'other'], $hypertensive['complications_noted'] ?? '');
        renderSelect('Management Given (select all that apply)', 'managem_given_hyper', [' Eclampsia', ' HELLP syndrome ', ' Pulmonary edema ', ' stroke ', 'Renal Failure', 'other'], $hypertensive['managem_given_hyper'] ?? '');
         renderInput('Systolic', 'systolic', $hypertensiveDisorders['systolic'] ?? '');
        renderInput('Diastolic', 'diastolic', $hypertensiveDisorders['diastolic'] ?? '');
        //  renderSelect('Management given (Select all that apply)', 'management', ['IV Magnesium Sulfate', 'Hydralazine', ' Nifedipine','Calcium glauconate','Urine output monitoring','Others'], $hypertensiveDisorders['management'] ?? '');
        
        renderSelect('Outcome', 'outcome', [' Mother Stabilized ans discharged', ' Maternal death ', ' Neonatal death', 'other'], $hypertensive['outcome'] ?? '');


        
        ?>
      </div>
    </div>
  </div>

  <script>
  </script>


</div>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const providerSelect = document.querySelector('select[name="provider"]');
    const otherContainer = document.getElementById('provider_other_container');
    const otherInput = otherContainer?.querySelector('input[name="provider_other"]');

    function toggleOtherProvider() {
      if (providerSelect && providerSelect.value === 'Other') {
        otherContainer.style.display = 'block';
      } else {
        otherContainer.style.display = 'none';
        if (otherInput) otherInput.value = ''; // clear if hidden
      }
    }

    if (providerSelect && otherContainer) {
      providerSelect.addEventListener('change', toggleOtherProvider);
      toggleOtherProvider(); // run once on load (handles pre-filled data)
    }
  });
</script>
<!-- JSON Autosave Script -->
<script>
  function bindJsonAutosave(formSelector, hiddenInputId) {
    function updateJson() {
      const data = {};
      document.querySelectorAll(`${formSelector} [data-field]:not(.autosave)`).forEach(input => {
        const field = input.getAttribute('data-field');
        if (field) data[field] = input.value.trim();
      });

      const hiddenInput = document.getElementById(hiddenInputId);
      if (hiddenInput) {
        hiddenInput.value = JSON.stringify(data);
        hiddenInput.dispatchEvent(new Event('blur')); // Trigger autosave system
      }
    }

    // Attach event listeners for inputs and selects inside the form
    document.querySelectorAll(`${formSelector} [data-field]:not(.autosave)`).forEach(input => {
      input.addEventListener('input', updateJson);
      input.addEventListener('change', updateJson);
    });

    // Initialize once DOM content is loaded
    document.addEventListener('DOMContentLoaded', updateJson);
  }

  // Activate JSON autosave for each form
  bindJsonAutosave('#laborDeliveryForm', 'labor_and_delivery_json');
  bindJsonAutosave('#deliveryOutcomeForm', 'delivery_outcome_json');
  bindJsonAutosave('#pphForm', 'pph_json');
  bindJsonAutosave('#hypertensiveForm', 'hypertensive_json');
  bindJsonAutosave('#hypertensiveDisordersForm', 'hypertensive_disorders_json');
</script>
<script>
  document.addEventListener('DOMContentLoaded', () => {
    const termSelect = document.querySelector('select[name="term_delivery"]');
    const noTermContainer = document.getElementById('noTermReasonContainer');

    function toggleNoTermReason() {
      if (termSelect.value === 'No') {
        noTermContainer.style.display = 'block';
      } else {
        noTermContainer.style.display = 'none';
        // Optional: clear the input if hiding
        const input = noTermContainer.querySelector('input[name="no_term"]');
        if (input) input.value = '';
      }
    }

    termSelect.addEventListener('change', toggleNoTermReason);

    // Run on page load in case of pre-filled data
    toggleNoTermReason();
  });

</script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const typeSelect = document.querySelector('select[name="hypertensive_type"]');
    const otherContainer = document.getElementById('hypertensive_other_container');
    const otherInput = otherContainer?.querySelector('input[name="hypertensive_other"]');

    function toggleHypertensiveOther() {
      if (typeSelect && typeSelect.value.toLowerCase().trim() === 'other') {
        otherContainer.style.display = 'block';
      } else {
        otherContainer.style.display = 'none';
        if (otherInput) otherInput.value = ''; // clear if hidden
      }
    }

    if (typeSelect && otherContainer) {
      typeSelect.addEventListener('change', toggleHypertensiveOther);
      toggleHypertensiveOther(); // run once on load for prefilled data
    }
  });
</script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const causeSelect = document.querySelector('select[name="pph_cause"]');
    const otherContainer = document.getElementById('pph_cause_other_container');
    const otherTextarea = otherContainer?.querySelector('textarea[name="pph_cause_other"]');

    function toggleOtherCause() {
      if (causeSelect && causeSelect.value === 'Other') {
        otherContainer.style.display = 'block';
      } else {
        otherContainer.style.display = 'none';
        if (otherTextarea) otherTextarea.value = ''; // clear when hidden
      }
    }

    if (causeSelect && otherContainer) {
      causeSelect.addEventListener('change', toggleOtherCause);
      toggleOtherCause(); // run on page load (handles pre-filled data)
    }
  });
</script>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    const modeSelect = document.querySelector('select[name="mode_delivery"]');
    const deliveryTimeContainer = document.getElementById('delivery_time_container');
    const deliveryTimeInput = deliveryTimeContainer?.querySelector('input[name="delivery_time"]');

    function toggleDeliveryTime() {
      if (modeSelect && modeSelect.value) {
        deliveryTimeContainer.style.display = 'block';
        // Auto-fill with current datetime if empty
        if (deliveryTimeInput && !deliveryTimeInput.value) {
          const now = new Date();
          const localDatetime = new Date(now.getTime() - now.getTimezoneOffset() * 60000)
            .toISOString()
            .slice(0, 16);
          deliveryTimeInput.value = localDatetime;
        }
      } else {
        deliveryTimeContainer.style.display = 'none';
        if (deliveryTimeInput) deliveryTimeInput.value = '';
      }
    }

    if (modeSelect && deliveryTimeContainer) {
      modeSelect.addEventListener('change', toggleDeliveryTime);
      toggleDeliveryTime(); // run on load for pre-filled data
    }
  });
</script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const drapesSelect = document.querySelector('select[name="calibrated_drapes"]');
    const bloodLossContainer = document.getElementById('blood_loss_container');
    const bloodLossInput = bloodLossContainer?.querySelector('input[name="blood_loss_quantity"]');

    function toggleBloodLossInput() {
      if (drapesSelect && drapesSelect.value === 'Yes') {
        bloodLossContainer.style.display = 'block';
      } else {
        bloodLossContainer.style.display = 'none';
        if (bloodLossInput) bloodLossInput.value = ''; // clear if hidden
      }
    }

    if (drapesSelect && bloodLossContainer) {
      drapesSelect.addEventListener('change', toggleBloodLossInput);
      toggleBloodLossInput(); // run once on page load (handles pre-filled data)
    }
  });
</script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const config = [
      {
        selectName: 'postpartum_mother',
        containerId: 'specify_mother_complications_container'
      },
      {
        selectName: 'newborn_complications',
        containerId: 'specify_newborn_complications_container'
      }
    ];

    config.forEach(({ selectName, containerId }) => {
      const select = document.querySelector(`[name="${selectName}"]`);
      const container = document.getElementById(containerId);

      function toggleSpecify() {
        if (select && container) {
          container.style.display = select.value === 'Other' ? 'block' : 'none';
        }
      }

      // Initial check (for edit mode)
      toggleSpecify();

      // Listen for changes
      select?.addEventListener('change', toggleSpecify);
    });
  });
</script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const inductionSelect = document.querySelector('select[name="induction"]');
    const specifyContainer = document.getElementById('induction_specify_container');
    const specifyInput = specifyContainer?.querySelector('input[name="induction_specify"]');

    function toggleInductionSpecify() {
      if (inductionSelect && inductionSelect.value === 'yes') {
        specifyContainer.style.display = 'block';
      } else {
        specifyContainer.style.display = 'none';
        if (specifyInput) specifyInput.value = ''; // clear when hidden
      }
    }

    if (inductionSelect && specifyContainer) {
      inductionSelect.addEventListener('change', toggleInductionSpecify);
      toggleInductionSpecify(); // run once on load for prefilled data
    }
  });
</script>