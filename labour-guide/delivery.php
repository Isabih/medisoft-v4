<div class="container-fluid py-4">

  <!-- Hidden current entry id (set after first insert) -->
  <input type="hidden" id="entry_id" value="">

  <div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between">
      <span>Labor and Delivery Information</span>
    </div>
    <div class="card-body">
      <div class="row g-3">
        <input type="hidden" id="patient_id" value="<?= htmlspecialchars($patient_id) ?>">
        <input type="hidden" class="autosave" data-field="labor_and_delivery_json" id="labor_and_delivery_json"
          value="<?= htmlspecialchars($labor['labor_and_delivery_json'] ?? '') ?>">

        <?php
        $laborData = json_decode($labor['labor_and_delivery_json'] ?? '{}', true);

        function renderInput($label, $name, $value, $type = 'text')
        {
          echo '<div class="col-md-6">';
          echo "<label class='form-label'>{$label}</label>";
          echo "<input type='{$type}' class='form-control' name='{$name}' data-field='{$name}' value='" . htmlspecialchars($value ?? '') . "'>";
          echo '</div>';
        }

        function renderSelect($label, $name, $options, $value)
        {
          echo '<div class="col-md-6">';
          echo "<label class='form-label'>{$label}</label>";
          echo "<select class='form-select' name='{$name}' data-field='{$name}'>";
          echo "<option value=''>-- Select --</option>";
          foreach ($options as $option) {
            $selected = ($option === ($value ?? '')) ? 'selected' : '';
            echo "<option value='{$option}' {$selected}>{$option}</option>";
          }
          echo '</select>';
          echo '</div>';
        }

        // Regular inputs
        renderInput('Companion of choice during labor and delivery', 'labor', $laborData['labor'] ?? '');
        renderInput('On set of labour', 'onset_labour', $laborData['onset_labour'] ?? '');
        renderInput('Prolonged or obstructed labour', 'prolonged_labour', $laborData['prolonged_labour'] ?? '');
        renderInput('Use of Oxytocin for labour augmentation', 'oxytocin_labour', $laborData['oxytocin_labour'] ?? '');
        renderInput('Date and time of delivery', 'delivery_time', $laborData['delivery_time'] ?? '', 'datetime-local');
        renderInput('Time Zone', 'time_zone', $laborData['time_zone'] ?? '');
        renderInput('Mode of delivery', 'mode_delivery', $laborData['mode_delivery'] ?? '');
        renderInput('Received Intravenous Antibiotics', 'antibiotics', $laborData['antibiotics'] ?? '');
        renderInput('Use of medical or mechanical induction of labor', 'induction', $laborData['induction'] ?? '');
        renderInput('Qualification of the providers', 'provider', $laborData['provider'] ?? '');

        // Dropdowns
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


  <input type="hidden" class="autosave" data-field="delivery_outcome_json" id="delivery_outcome_json"
    value="<?= htmlspecialchars($labor['delivery_outcome_json'] ?? '') ?>">

  <div id="deliveryOutcomeForm">
    <div class="card mb-4">
      <div class="card-header d-flex align-items-center justify-content-between">
        <span>Delivery Outcome</span>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Maternal Outcome</label>
            <input type="text" class="form-control" name="meternal_outcome" data-field="meternal_outcome"
              value="<?= htmlspecialchars($deliveryOutcome['meternal_outcome'] ?? '') ?>">
          </div>
        </div>
      </div>
    </div>
  </div>
  <input type="text" class="form-control" name="meternal_outcome" data-field="meternal_outcome"
    value="<?= htmlspecialchars($deliveryOutcome['meternal_outcome'] ?? '') ?>">


  <div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between">
      <span>Postpartum Hemorrhage (PPH)</span>
    </div>
    <!-- Hidden input to store the PPH section as JSON -->
    <input type="hidden" class="autosave" data-field="pph_json" id="pph_json"
      value="<?= htmlspecialchars($labor['pph_json'] ?? '') ?>">

    <!-- Postpartum Hemorrhage (PPH) Section -->
    <div class="card mb-4" id="pphForm">
      <div class="card-header d-flex align-items-center justify-content-between">
        <span>Postpartum Hemorrhage (PPH)</span>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Uterotonics used in active management of the third stage of labor</label>
            <input type="text" class="form-control" name="uterotonics_used" data-field="uterotonics_used"
              value="<?= htmlspecialchars($pph['uterotonics_used'] ?? '') ?>">
          </div>

          <div class="col-md-6">
            <label class="form-label">Placenta Delivery</label>
            <input type="text" class="form-control" name="placenta_delivery" data-field="placenta_delivery"
              value="<?= htmlspecialchars($pph['placenta_delivery'] ?? '') ?>">
          </div>

          <div class="col-md-6">
            <label class="form-label">Calibrated Drapes Used to Assess the bleeding after delivery</label>
            <input type="text" class="form-control" name="calibrated_drapes" data-field="calibrated_drapes"
              value="<?= htmlspecialchars($pph['calibrated_drapes'] ?? '') ?>">
          </div>

          <div class="col-md-6">
            <label class="form-label">Did the woman diagnosed as having Postpartum hemorrhage?</label>
            <input type="text" class="form-control" name="pph_diagnosed" data-field="pph_diagnosed"
              value="<?= htmlspecialchars($pph['pph_diagnosed'] ?? '') ?>">
          </div>

          <div class="col-md-6">
            <label class="form-label">Cause of PPH (if known)</label>
            <input type="text" class="form-control" name="pph_cause" data-field="pph_cause"
              value="<?= htmlspecialchars($pph['pph_cause'] ?? '') ?>">
          </div>

          <div class="col-md-6">
            <label class="form-label">Management given (Select all that apply)</label>
            <input type="text" class="form-control" name="pph_management" data-field="pph_management"
              value="<?= htmlspecialchars($pph['pph_management'] ?? '') ?>">
          </div>

          <!-- New Time Field -->
          <div class="col-md-6">
            <label class="form-label">Time of PPH data entry</label>
            <input type="datetime-local" class="form-control" name="pph_time" data-field="pph_time"
              value="<?= htmlspecialchars($pph['pph_time'] ?? '') ?>">
          </div>
        </div>
      </div>
    </div>

  </div>

  <input type="hidden" class="autosave" data-field="hypertensive_json" id="hypertensive_json"
    value="<?= htmlspecialchars($labor['hypertensive_json'] ?? '') ?>">


  <!-- Hypertensive Disorders in Pregnancy -->
  <div class="card mb-4" id="hypertensiveForm">
    <div class="card-header d-flex align-items-center justify-content-between">
      <span>Hypertensive Disorders in Pregnancy</span>
    </div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Type of Hypertensive Disorder</label>
          <input type="text" class="form-control" name="hypertensive_type" data-field="hypertensive_type"
            value="<?= htmlspecialchars($hypertensive['hypertensive_type'] ?? '') ?>">
        </div>

        <div class="col-md-6">
          <label class="form-label">Proteinuria at Diagnosis (if tested)</label>
          <input type="text" class="form-control" name="proteinuria" data-field="proteinuria"
            value="<?= htmlspecialchars($hypertensive['proteinuria'] ?? '') ?>">
        </div>

        <div class="col-md-6">
          <label class="form-label">Time of Diagnosis</label>
          <input type="text" class="form-control" name="diagnosis_time" data-field="diagnosis_time"
            value="<?= htmlspecialchars($hypertensive['diagnosis_time'] ?? '') ?>">
        </div>

        <div class="col-md-6">
          <label class="form-label">Symptoms Present</label>
          <input type="text" class="form-control" name="septoms_present" data-field="septoms_present"
            value="<?= htmlspecialchars($hypertensive['septoms_present'] ?? '') ?>">
        </div>

        <div class="col-md-6">
          <label class="form-label">Complications Noted</label>
          <input type="text" class="form-control" name="complications_noted" data-field="complications_noted"
            value="<?= htmlspecialchars($hypertensive['complications_noted'] ?? '') ?>">
        </div>

        <!-- Optional: Add timestamp -->
        <div class="col-md-6">
          <label class="form-label">Time of Data Entry</label>
          <input type="datetime-local" class="form-control" name="hypertensive_time" data-field="hypertensive_time"
            value="<?= htmlspecialchars($hypertensive['hypertensive_time'] ?? '') ?>">
        </div>
      </div>
    </div>
  </div>


  <!-- Blood Pressure at Diagnosis -->
  <div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between">
      <span>Blood Pressure at Diagnosis (mmHg)</span>
    </div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Systolic</label>
          <input type="text" class="form-control" name="systolic" data-field="systolic"
            value="<?= htmlspecialchars($hypertensive['systolic'] ?? '') ?>">
        </div>

        <div class="col-md-6">
          <label class="form-label">Diastolic</label>
          <input type="text" class="form-control" name="diastolic" data-field="diastolic"
            value="<?= htmlspecialchars($hypertensive['diastolic'] ?? '') ?>">
        </div>

        <div class="col-md-6">
          <label class="form-label">Management Given (select all that apply)</label>
          <input type="text" class="form-control" name="management" data-field="management"
            value="<?= htmlspecialchars($hypertensive['management'] ?? '') ?>">
        </div>

        <div class="col-md-6">
          <label class="form-label">Outcome</label>
          <input type="text" class="form-control" name="outcome" data-field="outcome"
            value="<?= htmlspecialchars($hypertensive['outcome'] ?? '') ?>">
        </div>
      </div>
    </div>
  </div>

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
          hiddenInput.dispatchEvent(new Event('blur')); // Triggers your autosave system
        }
      }

      // Hook into all changes
      document.querySelectorAll(`${formSelector} [data-field]:not(.autosave)`).forEach(input => {
        input.addEventListener('input', updateJson);
      });

      document.addEventListener('DOMContentLoaded', updateJson);
    }

    // Apply to each section
    bindJsonAutosave('#deliveryOutcomeForm', 'delivery_outcome_json');
    bindJsonAutosave('#pphForm', 'pph_json');
    bindJsonAutosave('#htnForm', 'hypertensive_disorders_json');
  </script>