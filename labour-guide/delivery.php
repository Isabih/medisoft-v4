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
        <input type="hidden" id="patient_id" value="<?= htmlspecialchars($patient_id) ?>">
        <input type="hidden" class="autosave" data-field="labor_and_delivery_json" id="labor_and_delivery_json"
          value="<?= htmlspecialchars($labor['labor_and_delivery_json'] ?? '') ?>">

        <?php
        // Regular inputs
        renderInput('Companion of choice during labor and delivery', 'labor', $laborData['labor'] ?? '');
        renderInput('On set of labour', 'onset_labour', $laborData['onset_labour'] ?? '');
        renderInput('Prolonged or obstructed labour', 'prolonged_labour', $laborData['prolonged_labour'] ?? '');
        renderInput('Use of Oxytocin for labour augmentation', 'oxytocin_labour', $laborData['oxytocin_labour'] ?? '');
        renderInput('Date and time of delivery', 'delivery_time', $laborData['delivery_time'] ?? '', 'datetime-local');
        renderInput('Time Zone', 'time_zone', $laborData['time_zone'] ?? '');
        renderInput('Received Intravenous Antibiotics', 'antibiotics', $laborData['antibiotics'] ?? '');
        renderInput('Use of medical or mechanical induction of labor', 'induction', $laborData['induction'] ?? '');
        renderInput('Qualification of the providers', 'provider', $laborData['provider'] ?? '');

        // Dropdowns
        renderSelect('Mode of delivery', 'mode_delivery', ['Vaginal birth', 'C-section', 'Assisted vaginal delivery'], $laborData['mode_delivery'] ?? '');
        renderSelect('Delivery location', 'location', ['Home', 'Health Center', 'District Hospital', 'Referral Hospital'], $laborData['location'] ?? '');
        renderSelect('Postpartum complications to the mother Within 24 hours after delivery', 'postpartum_mother', ['None', 'Postpartum Hemorrhage(PPH)', 'Retained Placenta / membranes', 'Genital tract trauma (lacerations, rupture, hematoma)', 'Infection / Sepsis', 'Hypertensive Disorders: Hypertension, seisures, Pre-eclampsia, Eclampsia', 'shock', 'Other'], $laborData['postpartum_mother'] ?? '');
        renderSelect('Complications to the newborn within 24 hours after delivery', 'episiotomy', ['None', 'Birth Asphyxia', 'Respiratory distress', 'Neonatal sepsis / infection', 'Low birth weight ( <2500 g)', 'Prematurity', 'Hypothermia', 'Congenital malformation', 'Stillbirth', 'Early neonatal death (<24 hrs)', 'Other'], $laborData['episiotomy'] ?? '');
        renderSelect('Oxytocin immediately after birth', 'oxytocin_after', ['Yes', 'No'], $laborData['oxytocin_after'] ?? '');
        // renderSelect('Was it a term delivery?', 'term_delivery', ['Yes', 'No', 'Unknown'], $laborData['term_delivery'] ?? '');
        // renderInput('If no, Why ?', 'no_term', $laborData['no_term'] ?? '');
        renderSelect('Post Abortion Care', 'post_abortion', ['Yes', 'No'], $laborData['post_abortion'] ?? '');

        ?>
        <?php
        // Define renderTextarea function (best place: before HTML output)
        function renderTextarea($label, $name, $value = '')
        {
          ?>
          <div class="mb-3">
            <label for="<?= htmlspecialchars($name) ?>" class="form-label"><?= htmlspecialchars($label) ?></label>
            <textarea class="form-control" id="<?= htmlspecialchars($name) ?>" name="<?= htmlspecialchars($name) ?>"
              rows="3"><?= htmlspecialchars($value) ?></textarea>
          </div>
          <?php
        }
        ?>

        <?php
        renderSelect('Was it a term delivery?', 'term_delivery', ['Yes', 'No', 'Unknown'], $laborData['term_delivery'] ?? '');
        ?>

        <div id="noTermReasonContainer"
          style="display: <?= (isset($laborData['term_delivery']) && $laborData['term_delivery'] === 'No') ? 'block' : 'none' ?>;">
          <?php renderTextarea('If no, Why ?', 'no_term', $laborData['no_term'] ?? ''); ?>
        </div>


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
        renderInput('Maternal Outcome', 'maternal_outcome', $deliveryOutcome['maternal_outcome'] ?? '');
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
        renderSelect('Uterotonics used in active management of the third stage of labor', 'uterotonics_used', ['Oxytocin', 'Carbetocin', 'Cytotec (Misoprostol)', 'None'], $pph['uterotonics_used'] ?? '');
        renderSelect('Placenta Delivery', 'placenta_delivery', ['Spontaneous', 'Assisted', ' Manually removed'], $pph['placenta_delivery'] ?? '');
        renderInput('Calibrated Drapes Used to Assess the bleeding after delivery', 'calibrated_drapes', $pph['calibrated_drapes'] ?? '');
        renderSelect('Did the woman diagnosed as having Postpartum hemorrhage?', 'pph_diagnosed', ['Yes', 'No'], $pph['pph_diagnosed'] ?? '');
        renderSelect('Cause of PPH (if known)', 'pph_cause', ['Uterine Atony', 'Retained placenta / tissue', ' Coagulopaty','other'], $pph['pph_cause'] ?? '');
         renderSelect('Management given (Select all that apply)', 'pph_management', ['Uterine Massage', 'Oxytocin administration', ' Tranexamic acid administration','Intravenous Fluids','Non-pneumatic anti shock garment','Uterine packing','Referral','B-Lynch suture','Hysterectomy','other'], $pph['pph_management'] ?? '');
      
        renderInput('Time of PPH data entry', 'pph_time', $pph['pph_time'] ?? '', 'datetime-local');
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
          renderSelect('Type of Hypertensive Disorder', 'hypertensive_type', [' Chronic Hypertension (Pre-existing)', 'Gestational Hypertension (after 20 weeks, no proteinuria)', ' Pre-eclampsia(Hypertension + protenuria/organ involvement)','Eclampsia(hypertension + convulsions)','HELLP Syndrome','other'], $hypertensive['hypertensive_type'] ?? '');
        renderSelect('Proteinuria at Diagnosis (if tested)', 'proteinuria', [' None', ' + ', ' ++ ',' +++ ','Not tested'], $hypertensive['proteinuria'] ?? '');
        
        renderInput('Time of Diagnosis', 'diagnosis_time', $hypertensive['diagnosis_time'] ?? '');
        renderSelect('Symptoms Present', 'symptoms_present', [' Headache', ' Blurred Vision / visual disturbances ', ' Epigastric pain ',' Convulsions ','swelling (edema)','other'], $hypertensive['symptoms_present'] ?? '');
        renderSelect('Complications Noted', 'complications_noted', [' Eclampsia', ' HELLP syndrome ', ' Pulmonary edema ',' stroke ','Renal Failure','other'], $hypertensive['complications_noted'] ?? '');
        
        renderInput('Time of Data Entry', 'hypertensive_time', $hypertensive['hypertensive_time'] ?? '', 'datetime-local');
        ?>
      </div>
    </div>
  </div>

  <!-- Blood Pressure at Diagnosis -->
  <input type="hidden" class="autosave" data-field="hypertensive_disorders_json" id="hypertensive_disorders_json"
    value="<?= htmlspecialchars(json_encode($hypertensiveDisorders ?? [])) ?>">

  <div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between">
      <span>Blood Pressure at Diagnosis (mmHg)</span>
    </div>
    <div class="card-body">
      <div class="row g-3" id="hypertensiveDisordersForm">
        <?php
        renderInput('Systolic', 'systolic', $hypertensiveDisorders['systolic'] ?? '');
        renderInput('Diastolic', 'diastolic', $hypertensiveDisorders['diastolic'] ?? '');
        //  renderSelect('Management given (Select all that apply)', 'management', ['IV Magnesium Sulfate', 'Hydralazine', ' Nifedipine','Calcium glauconate','Urine output monitoring','Others'], $hypertensiveDisorders['management'] ?? '');
        
        renderInput('Outcome', 'outcome', $hypertensiveDisorders['outcome'] ?? '');
         renderSelect('Outcome', 'outcome', [' Mother Stabilized ans discharged', ' Maternal death ', ' Neonatal death','other'], $hypertensive['outcome'] ?? '');
        
        ?>
       <?php
// Sample data: replace $pph with your actual data source
$pph = [
    'uterotonics_used' => 'Others',           // selected option
    'uterotonics_others' => 'Custom option'   // textarea value if Others selected
];

// Define options array
$options = ['Oxytocin', 'Carbetocin', 'Cytotec (Misoprostol)', 'None', 'Others'];

// Get selected value (string)
$selected = $pph['uterotonics_used'] ?? '';
?>

<!-- Select Box -->
<div>
  <label for="uterotonics_used" class="form-label">Uterotonics used in active management of the third stage of labor</label>
  <select id="uterotonics_used" name="uterotonics_used" class="form-control">
    <?php foreach ($options as $opt): ?>
      <option value="<?= htmlspecialchars($opt) ?>" <?= ($opt === $selected) ? 'selected' : '' ?>>
        <?= htmlspecialchars($opt) ?>
      </option>
    <?php endforeach; ?>
  </select>
</div>

<!-- Textarea for 'Others' reason -->
<div id="uterotonicsOthersContainer" style="display: <?= ($selected === 'Others') ? 'block' : 'none' ?>; margin-top: 10px;">
  <label for="uterotonics_others" class="form-label">Please specify others</label>
  <textarea id="uterotonics_others" name="uterotonics_others" class="form-control" rows="3"><?= htmlspecialchars($pph['uterotonics_others'] ?? '') ?></textarea>
</div>

<!-- JavaScript to toggle textarea -->
<script>
  document.getElementById('uterotonics_used').addEventListener('change', function() {
    const showTextarea = this.value === 'Others';
    document.getElementById('uterotonicsOthersContainer').style.display = showTextarea ? 'block' : 'none';
  });
</script>


      </div>

      <?php //var_dump($hypertensiveDisorders); ?>

    </div>
  </div>


  <script>
  </script>


</div>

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