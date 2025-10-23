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
        renderSelect('Postpartum complications to the mother', 'postpartum_mother', ['None', 'Hemorrhage', 'Infection', 'Other'], $laborData['postpartum_mother'] ?? '');
        renderSelect('Complications to the newborn', 'episiotomy', ['None', 'Asphyxia', 'Infection', 'Preterm', 'Other'], $laborData['episiotomy'] ?? '');
        renderSelect('Oxytocin immediately after birth', 'oxytocin_after', ['Yes', 'No'], $laborData['oxytocin_after'] ?? '');
        renderSelect('Was it a term delivery?', 'term_delivery', ['Yes', 'No', 'Unknown'], $laborData['term_delivery'] ?? '');
        renderSelect('Post Abortion Care', 'post_abortion', ['Yes', 'No'], $laborData['post_abortion'] ?? '');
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
        renderInput('Uterotonics used in active management of the third stage of labor', 'uterotonics_used', $pph['uterotonics_used'] ?? '');
        renderInput('Placenta Delivery', 'placenta_delivery', $pph['placenta_delivery'] ?? '');
        renderInput('Calibrated Drapes Used to Assess the bleeding after delivery', 'calibrated_drapes', $pph['calibrated_drapes'] ?? '');
        renderInput('Did the woman diagnosed as having Postpartum hemorrhage?', 'pph_diagnosed', $pph['pph_diagnosed'] ?? '');
        renderInput('Cause of PPH (if known)', 'pph_cause', $pph['pph_cause'] ?? '');
        renderInput('Management given (Select all that apply)', 'pph_management', $pph['pph_management'] ?? '');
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
        renderInput('Type of Hypertensive Disorder', 'hypertensive_type', $hypertensive['hypertensive_type'] ?? '');
        renderInput('Proteinuria at Diagnosis (if tested)', 'proteinuria', $hypertensive['proteinuria'] ?? '');
        renderInput('Time of Diagnosis', 'diagnosis_time', $hypertensive['diagnosis_time'] ?? '');
        renderInput('Symptoms Present', 'symptoms_present', $hypertensive['symptoms_present'] ?? '');
        renderInput('Complications Noted', 'complications_noted', $hypertensive['complications_noted'] ?? '');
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
      renderInput('Management Given (select all that apply)', 'management', $hypertensiveDisorders['management'] ?? '');
      renderInput('Outcome', 'outcome', $hypertensiveDisorders['outcome'] ?? '');
      ?>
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