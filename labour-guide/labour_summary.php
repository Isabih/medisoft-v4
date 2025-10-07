<?php
// labour_summary.php

error_reporting(1 | 0);
ini_set('display_errors', '1');


$db = (new Database())->connect();
$rows = $db->query("SELECT * FROM labour_care_entries ORDER BY id DESC LIMIT 25")->fetchAll();

$entry = $db->prepare("SELECT * FROM labour_care_entries WHERE patient_id = :pid ORDER BY id DESC LIMIT 1");
$entry->execute([':pid' => $patient_id]);
$entry = $entry->fetch(PDO::FETCH_ASSOC);

?>

<div class="container-fluid py-4">
  <h1 class="h4 mb-3">Labour & Newborn Record – Auto-save (on blur)</h1>

  <!-- keeps the current row id once first field is saved -->
  <input type="hidden" id="entry_id" value="">

  <div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
      <span>Data Entry (auto-saves when a field loses focus)</span>
      <span id="saveBadge" class="badge text-bg-success save-badge">Saved</span>
    </div>
    <div class="card-body">
      <div class="row g-3">

        <!-- LABOUR SUMMARY (from your form) -->
        <div class="col-12 form-section-title">Labour Summary</div>
        <div class="col-md-3">
          <label class="form-label">Date</label>
          <input class="form-control autosave" data-field="labour_date" type="date"
            value="<?= htmlspecialchars($entry['labour_date'] ?? '') ?>">
          <input type="hidden" id="patient_id" value="<?= htmlspecialchars($patient_id) ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Time</label>
          <input class="form-control autosave" data-field="labour_time" type="time"
            value="<?= htmlspecialchars($entry['labour_time'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Mode of childbirth</label>
          <select class="form-control autosave" data-field="mode_childbirth">
            <option value="">— choose —</option>
            <option <?= ($entry['mode_childbirth'] ?? '') === 'Spontaneous vaginal birth' ? 'selected' : '' ?>>Spontaneous
              vaginal birth</option>
            <option <?= ($entry['mode_childbirth'] ?? '') === 'Cesarean birth' ? 'selected' : '' ?>>Cesarean birth</option>
            <option <?= ($entry['mode_childbirth'] ?? '') === 'Vacuum-assisted birth' ? 'selected' : '' ?>>Vacuum-assisted
              birth</option>
            <option <?= ($entry['mode_childbirth'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
          </select>
        </div>

        <div class="col-md-6">
          <label class="form-label">Conducted by</label>
          <input class="form-control autosave" data-field="conducted_by" type="text"
            placeholder="Obstetrician / Midwife / Nurse / Other"
            value="<?= htmlspecialchars($entry['conducted_by'] ?? '') ?>">
        </div>

        <div class="col-12">
          <label class="form-label">Uterotonics for AMTSL</label>
          <input class="form-control autosave" data-field="uterotonics" type="text"
            placeholder="oxytocin / misoprostol / carbetocin"
            value="<?= htmlspecialchars($entry['uterotonics'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Dose</label>
          <input class="form-control autosave" data-field="dose" type="text" placeholder="e.g., 10 IU"
            value="<?= htmlspecialchars($entry['dose'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Placenta delivery time</label>
          <input class="form-control autosave" data-field="placenta_time" type="time"
            value="<?= htmlspecialchars($entry['placenta_time'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Placenta delivery mode</label>
          <select class="form-control autosave" data-field="placenta_mode">
            <option value="">— choose —</option>
            <option <?= ($entry['placenta_mode'] ?? '') === 'Spontaneous' ? 'Selected' : '' ?>>Spontaneous</option>
            <option <?= ($entry['placenta_mode'] ?? '') === 'Manual removal' ? 'Selected' : '' ?>>Manual removal</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Time of administration</label>
          <input class="form-control autosave" data-field="administration_time" type="time"
            value="<?= htmlspecialchars($entry['administration_time'] ?? '') ?>">
        </div>

        <div class="col-md-3">
          <label class="form-label">Placenta completeness</label>
          <select class="form-control autosave" data-field="placenta_complete">
            <option value="">— choose —</option>
            <option <?= ($entry['placenta_complete'] ?? '') === 'Complete' ? 'Selected' : '' ?>>Complete</option>
            <option <?= ($entry['placents_complete'] ?? '') === 'Incomplete' ? 'Selected' : '' ?>>Incomplete</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Fundus firmly contracted</label>
          <select class="form-control autosave" data-field="fundus_contracted">
            <option value="">— choose —</option>
            <option <?= ($entry['fundus_contracted'] ?? '') === 'Yes' ? 'Selected' : '' ?>>Yes</option>
            <option <?= ($entry['fundus_contracted'] ?? '') === 'No' ? 'Selected' : '' ?>>No</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Blood loss (mL)</label>
          <input class="form-control autosave" data-field="blood_loss_ml" type="number" min="0"
            value="<?= htmlspecialchars($entry['blood_loss_ml'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Perineum</label>
          <select class="form-control autosave" data-field="perineum">
            <option value="">— choose —</option>
            <option <?= ($entry['perineum'] ?? '') === 'intact' ? 'Selected' : '' ?>>Intact</option>
            <option <?= ($entry['perineum'] ?? '') === '1st degree' ? 'Selected' : '' ?>>1st degree</option>
            <option <?= ($entry['perineum'] ?? '') === '2nd degree' ? 'Selected' : '' ?>>2nd degree</option>
            <option <?= ($entry['perineum'] ?? '') === '3rd degree' ? 'Selected' : '' ?>>3rd degree</option>
            <option <?= ($entry['perineum'] ?? '') === '4th degree' ? 'Selected' : '' ?>>4th degree</option>
            <option <?= ($entry['perineum'] ?? '') === 'Episiotomy' ? 'Selected' : '' ?>>Episiotomy</option>
          </select>
        </div>

        <div class="col-md-6">
          <label class="form-label">Repaired by</label>
          <input class="form-control autosave" data-field="repaired_by" type="text"
            value="<?= htmlspecialchars($entry['repaired_by'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Complications</label>
          <input class="form-control autosave" data-field="complications" type="text"
            placeholder="Tight cord / Nuchal cord / Shoulder dystocia / Other"
            value="<?= htmlspecialchars($entry['complications'] ?? '') ?>">
        </div>

        <!-- PPH -->
        <div class="col-12 form-section-title">PPH Diagnosis</div>
        <div class="col-md-4">
          <label class="form-label">PPH present?</label>
          <select class="form-control autosave" data-field="pph_present">
            <option value="">— choose —</option>
            <option <?= ($entry['pph_present'] ?? '') === 'No' ? 'Selected' : '' ?>>No</option>
            <option <?= ($entry['pph_present'] ?? '') === 'Yes' ? 'Selected' : '' ?>>Yes</option>
          </select>
        </div>
        <div class="col-md-8">
          <label class="form-label">PPH management</label>
          <input class="form-control autosave" data-field="pph_management" type="text"
            value="<?= htmlspecialchars($entry['pph_management'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">PPH blood loss (mL)</label>
          <input class="form-control autosave" data-field="pph_blood_loss_ml" type="number" min="0"
            value="<?= htmlspecialchars($entry['pph_blood_loss_ml'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">PPH Date</label>
          <input class="form-control autosave" data-field="pph_date" type="date"
            value="<?= htmlspecialchars($entry['pph_date'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">PPH Time</label>
          <input class="form-control autosave" data-field="pph_time" type="time"
            value="<?= htmlspecialchars($entry['pph_time'] ?? '') ?>">
        </div>

        <!-- NEWBORN (right column in your form) -->
        <div class="col-12 form-section-title">Newborn</div>
        <div class="col-md-4">
          <label class="form-label">LMP (date)</label>
          <input class="form-control autosave" data-field="lmp_date" type="date"
            value="<?= htmlspecialchars($entry['lmp_date'] ?? '') ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label">GA (weeks)</label>
          <input class="form-control autosave" data-field="ga_weeks" type="number"
       min="0" value="<?= htmlspecialchars($entry['ga_weeks'] ?? '') ?>">

        </div>
        <div class="col-md-6">
          <label class="form-label">Outcome</label>
          <select class="form-control autosave" data-field="newborn_outcome" name="newborn_outcome">
            <option value="">— choose —</option>
            <option value="Born alive" <?= ($entry['newborn_outcome'] ?? '') === 'Born alive' ? 'selected' : '' ?>>Born
              alive</option>
            <option value="Stillbirth" <?= ($entry['newborn_outcome'] ?? '') === 'Stillbirth' ? 'selected' : '' ?>>
              Stillbirth</option>
            <option value="Dead <24h" <?= ($entry['newborn_outcome'] ?? '') === 'Dead <24h' ? 'selected' : '' ?>>Dead
              &lt;24h</option>
            <option value="Dead >24h" <?= ($entry['newborn_outcome'] ?? '') === 'Dead >24h' ? 'selected' : '' ?>>Dead
              &gt;24h</option>
          </select>

        </div>
        <div class="col-md-3">
          <label class="form-label">Cord cut at (time)</label>
          <input class="form-control autosave" data-field="cord_cut_time" type="time"
            value="<?= htmlspecialchars($entry['cord_cut_time'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">APGAR 1 min</label>
          <input class="form-control autosave" data-field="apgar_1min" type="number" min="0" max="10"
            value="<?= htmlspecialchars($entry['apgar_1min'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">APGAR 5 min</label>
          <input class="form-control autosave" data-field="apgar_5min" type="number" min="0" max="10"
            value="<?= htmlspecialchars($entry['apgar_5min'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Resuscitation</label>
          <select class="form-control autosave" data-field="resuscitation">
            <option value="">— choose —</option>
            <option <?= ($entry['resuscitation'] ?? '') === 'None' ? 'Selected' : ''?>>None</option>
            <option <?= ($entry['resuscitation'] ?? '') === 'Stimulation' ? 'Selected' : ''?>>Stimulation</option>
            <option <?= ($entry['Bag &amp; mask'] ?? '') === 'Bag &amp; mask' ? 'Selected' : ''?>>Bag &amp; mask</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Gender</label>
          <select class="form-control autosave" data-field="gender">
            <option value="">— choose —</option>
            <option <?= ($entry['gender'] ?? '') === 'Male' ? 'Selected' : ''?>>Male</option>
            <option <?= ($entry['gender'] ?? '') === 'Female'? 'Selected' : ''?>>Female</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Weight (kg)</label>
          <input class="form-control autosave" data-field="weight_kg" type="number" min="0" step="0.01"
            value="<?= htmlspecialchars($entry['weight_kg'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Skin-to-skin ≥1h</label>
          <select class="form-control autosave" data-field="skin_to_skin">
            <option value="">— choose —</option>
            <option <?= ($entry['skin_to_skin'] ?? '') === 'Yes' ? 'Selected' : ''?>>Yes</option>
            <option <?= ($entry['skin_to_skin'] ?? '' ) === 'No' ? 'Selected' : ''?>>No</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Breastfeeding within 1h</label>
          <select class="form-control autosave" data-field="bf_within_1h">
            <option value="">— choose —</option>
            <option <?= ($entry['bf_within_1h'] ?? '') === 'Yes' ? 'Selected' : ''?>>Yes</option>
            <option <?= ($entry['bf_within_1h'] ?? '' ) === 'No' ? 'Selected' : ''?>>No</option>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label">Congenital malformation(s)</label>
          <input class="form-control autosave" data-field="congenital_malformations" type="text"
            value="<?= htmlspecialchars($entry['congenital_malformations'] ?? '') ?>">
        </div>

        <!-- DISCHARGE -->
        <div class="col-12 form-section-title">Discharge</div>
        <div class="col-md-3">
          <label class="form-label">Date</label>
          <input class="form-control autosave" data-field="discharge_date" type="date"
            value="<?= htmlspecialchars($entry['discharge_date'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Time</label>
          <input class="form-control autosave" data-field="discharge_time" type="time"
            value="<?= htmlspecialchars($entry['discharge_time'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Patient Name</label>
          <input class="form-control autosave" data-field="patient_name" type="text" placeholder="Used for list context"
            value="<?= htmlspecialchars($entry['patient_name'] ?? '') ?>">
        </div>
        <div class="col-12 form-section-title">Woman</div>

        <div class="row">
          <div class="col-md-3">
            <label class="form-label">HIV Status</label>
            <div>
              <label>
                <input class="autosave" type="radio" name="hiv_status_admission" data-field="hiv_status_admission"
                  value="P" <?= (isset($entry['hiv_status_admission']) && $entry['hiv_status_admission'] === 'P') ? 'checked' : '' ?>>
                Positive
              </label>
              <label class="ms-2">
                <input class="autosave" type="radio" name="hiv_status_admission" data-field="hiv_status_admission"
                  value="N" <?= (isset($entry['hiv_status_admission']) && $entry['hiv_status_admission'] === 'N') ? 'checked' : '' ?>>
                Negative
              </label>
            </div>
          </div>

          <div class="col-md-3">
            <label class="form-label">Date of HIV Test</label>
            <input class="form-control autosave" data-field="hiv_status_date" type="date"
              value="<?= htmlspecialchars($entry['hiv_status_date'] ?? '') ?>">
          </div>

          <div class="col-md-3">
            <label class="form-label autosave">Syphilis Status</label>
            <div>
              <label>
                <input class="autosave" type="radio" name="syphilis_status" data-field="syphilis_status" value="N"
                  <?= (isset($entry['syphilis_status']) && $entry['syphilis_status'] === 'N') ? 'checked' : '' ?>>
                Negative
              </label>

              <label>
                <input class="autosave" type="radio" name="syphilis_status" data-field="syphilis_status" value="P"
                  <?= (isset($entry['syphilis_status']) && $entry['syphilis_status'] === 'P') ? 'checked' : '' ?>>
                Positive
              </label>


            </div>
          </div>

          <div class="col-md-3">
            <label class="form-label">Date of Syphilis Test</label>
            <input class="form-control autosave" data-field="syphilis_status_date" type="date"
              value="<?= htmlspecialchars($entry['syphilis_status_date'] ?? '') ?>">
          </div>
        </div>


        <div class="col-md-3">
          <label class="form-label">Haemoglobin (g/dL)</label>
          <input class="form-control autosave" data-field="haemoglobin" name="hemoglobin" type="text"
            placeholder="e.g., 11.5" value="<?= htmlspecialchars($entry['haemoglobin'] ?? '') ?>">
        </div>

        <div class="col-md-3">
          <label class="form-label">Date of Haemoglobin Test</label>
          <input class="form-control autosave" data-field="haemoglobin_date" type="date"
            value="<?= htmlspecialchars($entry['haemoglobin_date'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Presence of Danger Signs?</label>
          <div>
            <label>
              <input class="autosave" type="radio" name="danger_signs" data-field="danger_signs" value="y"
                <?= (isset($entry['danger_signs']) && $entry['danger_signs'] === 'Y') ? 'checked' : '' ?>>
              Yes
            </label>

            <label class="ms-2">
              <input class="autosave" type="radio" name="danger_signs" data-field="danger_signs" value="n"
                <?= (isset($entry['danger_signs']) && $entry['danger_signs'] === 'N') ? 'checked' : '' ?>>
              No
            </label>

          </div>
        </div>
        <div class="col-md-9">
          <label class="form-label">If yes, list:</label>
          <input class="form-control autosave" data-field="danger_signs_list" type="text"
            value="<?= htmlspecialchars($entry['danger_signs_list'] ?? '') ?>">
        </div>

        <div class="col-md-3">
          <label class="form-label">Under treatment for a complication?</label>
          <div>
            <label>
              <input class="autosave" type="radio" name="under_treatment" data-field="under_treatment" value="y"
                <?= (isset($entry['under_treatment']) && $entry['under_treatment'] === 'Y') ? 'checked' : '' ?>>
              Yes
            </label>
            <label class="ms-2">
              <input class="autosave" type="radio" name="under_treatment" data-field="under_treatment" value="n"
                <?= (isset($entry['under_treatment']) && $entry['under_treatment'] === 'N') ? 'checked' : '' ?>>
              No
            </label>
          </div>
        </div>
        <div class="col-md-3">
          <label class="form-label">If yes, has her condition stabilized?</label>
          <div>
            <label>
              <input class="autosave" type="radio" name="condition_stabilized" data-field="condition_stabilized"
                value="y" <?= (isset($entry['condition_stabilized']) && $entry['condition_stabilized'] === 'Y') ? 'checked' : '' ?>>
              Yes
            </label>
            <label class="ms-2">
              <input class="autosave" type="radio" name="condition_stabilized" data-field="condition_stabilized"
                value="n" <?= (isset($entry['condition_stabilized']) && $entry['condition_stabilized'] === 'N') ? 'checked' : '' ?>>
              No
            </label>
          </div>
        </div>
        <div class="col-md-3">
          <label class="form-label">Temperature (°C)</label>
          <input class="form-control autosave" data-field="temperature" type="text" placeholder="e.g., 37.5"
            value="<?= htmlspecialchars($entry['temperature'] ?? '') ?>">
          <div class="form-text">Enter the temperature in degrees Celsius.</div>
        </div>
        <div class="col-md-3">
          <label class="form-label">Pulse (bpm)</label>
          <input class="form-control autosave" data-field="pulse" type="text" placeholder="e.g., 80"
            value="<?= htmlspecialchars($entry['pulse'] ?? '') ?>">
          <div class="form-text">Enter the pulse rate in beats per minute.</div>
        </div>
        <div class="col-md-3">
          <label class="form-label">Conjunctival / palmar pallor</label>
          <div>
            <label>
              <input class="autosave" type="radio" name="pallor" data-field="pallor" value="y"
                <?= (isset($entry['pallor']) && $entry['pallor'] === 'Y') ? 'checked' : '' ?>>
              Yes
            </label>
            <label class="ms-2">
              <input class="autosave" type="radio" name="pallor" data-field="pallor" value="n"
                <?= (isset($entry['pallor']) && $entry['pallor'] === 'N') ? 'checked' : '' ?>>
              No
            </label>
          </div>
        </div>
        <div class="col-md-3">
          <label class="form-label">Breasts</label>
          <div>
            <label>
              <input class="autosave" type="radio" name="breasts" data-field="breasts" value="y"
                <?= (isset($entry['breasts']) && $entry['breasts'] === 'Y') ? 'checked' : '' ?>>
              Yes
            </label>
            <label class="ms-2">
              <input class="autosave" type="radio" name="breasts" data-field="breasts" value="n"
                <?= (isset($entry['breasts']) && $entry['breasts'] === 'N') ? 'checked' : '' ?>>
              No
            </label>
          </div>
        </div>
        <div class="col-md-3">
          <label class="form-label">Uterine height</label>
          <input class="form-control autosave" data-field="uterine_height" type="text" placeholder="e.g., 20 cm"
            value="<?= htmlspecialchars($entry['uterine_height'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Uterine tone</label>
          <input class="form-control autosave" data-field="uterine_tone" type="text" placeholder="e.g., Firm"
            value="<?= htmlspecialchars($entry['uterine_tone'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Uterine tenderness</label>
          <div>
            <label>
              <input class="autosave" type="radio" name="uterine_tenderness" data-field="uterine_tenderness" value="y"
                <?= isset($entry['uterine_tenderness']) && $entry['uterine_tenderness'] === 'Y' ? 'checked' : '' ?>>
              Yes
            </label>
            <label class="ms-2">
              <input class="autosave" type="radio" name="uterine_tenderness" data-field="uterine_tenderness" value="n"
                <?= isset($entry['uterine_tenderness']) && $entry['uterine_tenderness'] === 'N' ? 'checked' : '' ?>>
              No
            </label>
          </div>
        </div>

        <div class="col-md-3">
          <input class="form-control autosave" data-field="caesarean_incision" type="text" placeholder="e.g., Clean"
            value="<?= htmlspecialchars($entry['caesarean_incision'] ?? '') ?>">
          <div class="form-text">Describe the condition of the caesarean incision or any genital tears.</div>

        </div>
        <div class="col-md-3">
          <label class="form-label">Lochia</label>
          <input class="form-control autosave" data-field="lochia_colour" type="text" placeholder="Colour"
            value="<?= htmlspecialchars($entry['lochia_colour'] ?? '') ?>">
          <input class="form-control autosave mt-1" data-field="lochia_odour" type="text" placeholder="Odour"
            value="<?= htmlspecialchars($entry['lochia_odour'] ?? '') ?>">
          <input class="form-control autosave mt-1" data-field="lochia_amount" type="text" placeholder="Amount"
            value="<?= htmlspecialchars($entry['lochia_amount'] ?? '') ?>">
          <div class="form-text">Enter the colour, odour, and amount of lochia.</div>
        </div>
        <div class="col-md-3">
          <label class="form-label">Voiding without difficulty?</label>
          <div>
            <label>
              <input class="autosave" type="radio" name="voiding_difficulty" data-field="voiding_difficulty" value="y"
                <?= (isset($entry['voiding_difficulty']) && $entry['voiding_difficulty'] === 'y') ? 'checked' : '' ?>>
              Yes
            </label>
            <label class="ms-2">
              <input class="autosave" type="radio" name="voiding_difficulty" data-field="voiding_difficulty" value="n"
                <?= (isset($entry['voiding_difficulty']) && $entry['voiding_difficulty'] === 'n') ? 'checked' : '' ?>>
              No
            </label>
          </div>
        </div>
        <div class="col-md-3">
          <label class="form-label">Urinary incontinence?</label>
          <div>
            <label>
              <input class="autosave" type="radio" name="urinary_incontinence" data-field="urinary_incontinence"
                value="y" <?= (isset($entry['urinary_incontinence']) && $entry['urinary_incontinence'] === 'y') ? 'checked' : '' ?>>
              Yes
            </label>
            <label class="ms-2">
              <input type="radio" name="urinary_incontinence" data-field="urinary_incontinence" value="n"
                <?= (isset($entry['urinary_incontinence']) && $entry['urinary_incontinence'] === 'n') ? 'checked' : '' ?>>
              No
            </label>
          </div>
        </div>
        <div class="col-md-3">
          <label class="form-label">Bowel function normal?</label>
          <div>
            <label>
              <input class="autosave" type="radio" name="bowel_function" data-field="bowel_function" value="y"
                <?= (isset($entry['bowel_function']) && $entry['bowel_function'] === 'y') ? 'checked' : '' ?>>
              Yes
            </label>
            <label class="ms-2">
              <input class="autosave" type="radio" name="bowel_function" data-field="bowel_function" value="n"
                <?= (isset($entry['bowel_function']) && $entry['bowel_function'] === 'n') ? 'checked' : '' ?>>
              No
            </label>
          </div>
        </div>
        <div class="col-md-3">
          <label class="form-label">Fecal incontinence?</label>
          <div>
            <label>
              <input class="autosave" type="radio" name="fecal_incontinence" data-field="fecal_incontinence" value="y"
                <?= (isset($entry['fecal_incontinence']) && $entry['fecal_incontinence'] === 'y') ? 'checked' : '' ?>>
              Yes
            </label>

            <label class="mx-2">
              <input class="autosave" type="radio" name="fecal_incontinence" data-field="fecal_incontinence" value="n"
                <?= (isset($entry['fecal_incontinence']) && $entry['fecal_incontinence'] === 'n') ? 'checked' : '' ?>>
              No
            </label>

          </div>
        </div>
        <div class="col-md-6">
          <input class="form-control autosave" data-field="perineum_condition" type="text" placeholder="e.g., Healed"
            value="<?= htmlspecialchars($entry['perineum_condition'] ?? '') ?>">
          <div class="form-text">Describe the condition of the perineum.</div>
        </div>
        <div class="col-md-6">
          <input class="form-control autosave" data-field="genital_tears" type="text" placeholder="e.g., None"
            value="<?= htmlspecialchars($entry['genital_tears'] ?? '') ?>">
          <div class="form-text">Describe any genital tears.</div>
        </div>
        <div class="col-12 form-section-title">Screening Tests</div>


        <div class="col-md-3">
          <label class="form-label">Screened for postpartum depression and anxiety?</label>
          <div>
            <label>
              <input class="autosave" type="checkbox" name="ppd_screening" data-field="ppd_screening" value="negative"
                <?= isset($entry['ppd_screening']) && $entry['ppd_screening'] === 'negative' ? 'checked' : '' ?>>
              Screened negative for postpartum depression and anxiety
            </label>
            <label class="ms-2">
              <input class="autosave" type="checkbox" name="ppd_screening" data-field="ppd_screening" value="positive"
                <?= isset($entry['ppd_screening']) && $entry['ppd_screening'] === 'positive' ? 'checked' : '' ?>>
              Screened positive for postpartum depression and anxiety
            </label>


            <div class="mt-2">
              <label>
                <input class="autosave" type="radio" name="bonding_with_baby" data-field="bonding_with_baby" value="y"
                  <?= isset($entry['bonding_with_baby']) && $entry['bonding_with_baby'] === 'y' ? 'checked' : '' ?>>
                Yes
              </label>
              <label class="ms-2">
                <input class="autosave" type="radio" name="bonding_with_baby" data-field="bonding_with_baby" value="n"
                  <?= isset($entry['bonding_with_baby']) && $entry['bonding_with_baby'] === 'n' ? 'checked' : '' ?>>
                No
              </label>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="mt-2">
            <label>
              <input class="autosave" type="radio" name="substance_use" data-field="substance_use" value="negative"
                <?= isset($entry['substance_use']) && $entry['substance_use'] === 'negative' ? 'checked' : '' ?>>
              Screened negative for substance use
            </label>
            <label class="ms-2">
              <input class="autosave" type="radio" name="substance_use" data-field="substance_use" value="positive"
                <?= isset($entry['substance_use']) && $entry['substance_use'] === 'positive' ? 'checked' : '' ?>>
              Screened positive for substance use
            </label>
          </div>
          <!-- Woman able and confident to care for herself? Yes ☐ No ☐ -->
          <div class="ms-2">
            Woman able and confident to care for herself?
            <label>
              <input class="autosave" type="radio" name="substance_use_confident" data-field="substance_use_confident"
                value="y" <?= isset($entry['substance_use_confident']) && $entry['substance_use_confident'] === 'y' ? 'checked' : '' ?>>
              Yes
            </label>
            <label class="ms-2">
              <input class="autosave" type="radio" name="substance_use_confident" data-field="substance_use_confident"
                value="n" <?= isset($entry['substance_use_confident']) && $entry['substance_use_confident'] === 'n' ? 'checked' : '' ?>>
              No
          </div>
          <!--  Woman has a social network able to assist her in the home? Yes ☐ No ☐ -->
          <div class="ms-2">
            <!-- checkbox -->
            <input class="autosave" type="checkbox" name="social_network" data-field="social_network" id="" value="yes"
              <?= isset($entry['social_network']) && $entry['social_network'] === 'yes' ? 'checked' : '' ?>>
            Woman has a social network able to assist her in the home?
            <label>
              <input class="autosave" type="radio" name="social_network" data-field="social_network" value="y"
                <?= isset($entry['social_network']) && $entry['social_network'] === 'y' ? 'checked' : '' ?>>
              Yes
            </label>
            <label class="ms-2">
              <input class="autosave" type="radio" name="social_network" data-field="social_network" value="n"
                <?= isset($entry['social_network']) && $entry['social_network'] === 'n' ? 'checked' : '' ?>>
              No
            </label>
          </div>
        </div>
        <!-- HIV catch-up negative / positive ☐ RPR catch-up negative/ positive -->
        <div class="col-md-3">
          <div class="ms-2">
            <input class="autosave" type="checkbox" name="hiv_catchup" data-field="hiv_catchup" id="" value="on"
              <?= isset($entry['hiv_catchup']) && $entry['hiv_catchup'] === 'on' ? 'checked' : '' ?>>
            HIV catch-up
            <label>
              <input class="autosave" type="radio" name="hiv_catchup" data-field="hiv_catchup" value="negative"
                <?= isset($entry['hiv_catchup']) && $entry['hiv_catchup'] === 'negative' ? 'checked' : '' ?>>
              Negative
            </label>
            <label class="ms-2">
              <input class="autosave" type="radio" name="hiv_catchup" data-field="hiv_catchup" value="positive"
                <?= isset($entry['hiv_catchup']) && $entry['hiv_catchup'] === 'positive' ? 'checked' : '' ?>>
              Positive
            </label><br>
            /
            RPR catch-up
            <label>
              <input class="autosave" type="radio" name="rpr_catchup" data-field="rpr_catchup" value="negative"
                <?= isset($entry['rpr_catchup']) && $entry['rpr_catchup'] === 'negative' ? 'checked' : '' ?>>
              Negative
            </label>
            <label class="ms-2">
              <input class="autosave" type="radio" name="rpr_catchup" data-field="rpr_catchup" value="positive"
                <?= isset($entry['rpr_catchup']) && $entry['rpr_catchup'] === 'positive' ? 'checked' : '' ?>>
              Positive
            </label>
          </div>
        </div>

        <div class="col-12 form-section-title">Prevention/Treatment/Referral:</div>
        <!-- ☐ FP method received: Yes ☐ No ☐ Method: ________________________ -->
        <div class="col-md-4">
          <label class="form-label">Family Planning Method Received?</label>
          <div>
            <label>
              <input class="autosave" type="radio" name="fp_method_received" data-field="fp_method_received" value="y"
                <?= isset($entry['fp_method_received']) && $entry['fp_method_received'] === 'y' ? 'checked' : '' ?>>
              Yes
            </label>
            <label class="ms-2">
              <input class="autosave" type="radio" name="fp_method_received" data-field="fp_method_received" value="n"
                <?= isset($entry['fp_method_received']) && $entry['fp_method_received'] === 'n' ? 'checked' : '' ?>>
              No
            </label>
            <input class="form-control autosave mt-1" name="fp_method" data-field="fp_method" type="text"
              placeholder="e.g., 30 tablets, 1x/day" value="<?= htmlspecialchars($entry['fp_method'] ?? '') ?>">
            <small class="form-text text-muted">Method</small>
          </div>
          <!-- ☐ Iron/Folate __ tablets __x/day -->
          <div class="mt-2">
            <label>
              <input class="autosave" type="checkbox" name="iron_folate" data-field="iron_folate" value="y"
                <?= isset($entry['iron_folate']) && $entry['iron_folate'] === 'y' ? 'checked' : '' ?>>
              Iron/Folate
            </label>
            <div class="mt-2">
              <label>
                <input class="autosave" type="radio" name="substance_use" data-field="substance_use" value="negative"
                  <?= isset($entry['substance_use']) && $entry['substance_use'] === 'negative' ? 'checked' : '' ?>>
                Screened negative for substance use
              </label>
              <label class="ms-2">
                <input class="autosave" type="radio" name="substance_use" data-field="substance_use" value="positive"
                  <?= isset($entry['substance_use']) && $entry['substance_use'] === 'positive' ? 'checked' : '' ?>>
                Screened positive for substance use
              </label>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="mt-2">
            <label>
              <input class="autosave" type="checkbox" name="advice_oral_analgesia" data-field="advice_oral_analgesia"
                value="y" <?= isset($entry['advice_oral_analgesia']) && $entry['advice_oral_analgesia'] === 'y' ? 'checked' : '' ?>>
              Oral analgesia for perineal pain relief
            </label>
          </div>
          <div>
            <label>
              <input class="autosave" type="checkbox" name="advice_pharmacological_relief"
                data-field="advice_pharmacological_relief" value="y" <?= isset($entry['advice_pharmacological_relief']) && $entry['advice_pharmacological_relief'] === 'y' ? 'checked' : '' ?>>
              Pharmacological relief of pain due to uterine cramping/involution
            </label>
          </div>
          <div>
            <label>
              <input class="autosave" type="checkbox" name="advice_non_pharmacological_engorgement"
                data-field="advice_non_pharmacological_engorgement" value="y"
                <?= isset($entry['advice_non_pharmacological_engorgement']) && $entry['advice_non_pharmacological_engorgement'] === 'y' ? 'checked' : '' ?>>
              Non-pharmacological interventions to treat postpartum breast engorgement
            </label>
          </div>
          <div>
            <label>
              <input class="autosave" type="checkbox" name="advice_non_pharmacological_mastitis"
                data-field="advice_non_pharmacological_mastitis" value="y"
                <?= isset($entry['advice_non_pharmacological_mastitis']) && $entry['advice_non_pharmacological_mastitis'] === 'y' ? 'checked' : '' ?>>
              Non-pharmacological interventions to prevent postpartum mastitis
            </label>
          </div>
        </div>
        <div class="col-md-4">
          <div>
            <label>
              <input class="autosave" type="checkbox" name="advice_prevention_constipation"
                data-field="advice_prevention_constipation" value="y" <?= isset($entry['advice_prevention_constipation']) && $entry['advice_prevention_constipation'] === 'y' ? 'checked' : '' ?>>
              Prevention of postpartum constipation
            </label>
          </div>
          <input class="form-control autosave mt-1" name="advice_other_1" data-field="advice_other_1" type="text"
            placeholder="" value="<?= htmlspecialchars($entry['advice_other_1'] ?? '') ?>">
          <input class="form-control autosave mt-1" name="advice_other_2" data-field="advice_other_2" type="text"
            placeholder="" value="<?= htmlspecialchars($entry['advice_other_2'] ?? '') ?>">
          <input class="form-control autosave mt-1" name="advice_other_3" data-field="advice_other_3" type="text"
            placeholder="" value="<?= htmlspecialchars($entry['advice_other_3'] ?? '') ?>">
        </div>
        <div class="col-md-12 form-section-title">Baby: </div>

        <div class="col-md-3">
          <label class="form-label">Presence of danger signs?</label>
          <div>
            <label>
              <input class="autosave" type="radio" name="baby_danger_signs" data-field="baby_danger_signs" value="y"
                <?= isset($entry['baby_danger_signs']) && $entry['baby_danger_signs'] === 'y' ? 'checked' : '' ?>>
              Yes
            </label>
            <label class="ms-2">
              <input class="autosave" type="radio" name="baby_danger_signs" data-field="baby_danger_signs" value="n">
              No
            </label>
            <div class="mt-2">
              <input class="form-control autosave" name="baby_danger_signs_list" data-field="baby_danger_signs_list"
                type="text" placeholder="If yes, list:">
            </div>

            <div class="mt-2">
              <label>
                <input class="autosave" type="radio" name="baby_under_treatment" data-field="baby_under_treatment"
                  value="y" <?= isset($entry['baby_under_treatment']) && $entry['baby_under_treatment'] === 'y' ? 'checked' : '' ?>>
                Under treatment for a complication?
              </label>
              <label class="ms-2">
                <input class="autosave" type="radio" name="baby_under_treatment" data-field="baby_under_treatment"
                  value="n" <?= isset($entry['baby_under_treatment']) && $entry['baby_under_treatment'] === 'n' ? 'checked' : '' ?>>
                No
              </label>
              <div class="mt-2">
                <label>
                  <input class="autosave" type="radio" name="baby_condition_stabilized"
                    data-field="baby_condition_stabilized" value="y" <?= isset($entry['baby_condition_stabilized']) && $entry['baby_condition_stabilized'] === 'y' ? 'checked' : '' ?>>
                  If yes, has the condition stabilized?
                </label>
                <label class="ms-2">
                  <input class="autosave" type="radio" name="baby_condition_stabilized"
                    data-field="baby_condition_stabilized" value="n" <?= isset($entry['baby_condition_stabilized']) && $entry['baby_condition_stabilized'] === 'n' ? 'checked' : '' ?>>
                  No
                </label>
              </div>

              <!-- <div class="col-md-3"> -->
              <div class="mt-2">
                <label>
                  <input class="autosave" type="radio" name="baby_medications" data-field="baby_medications" value="y"
                    <?= isset($entry['baby_medications']) && $entry['baby_medications'] === 'y' ? 'checked' : '' ?>>
                  Medications?
                </label>
                <label class="ms-2">
                  <input class="autosave" type="radio" name="baby_medications" data-field="baby_medications" value="n"
                    <?= isset($entry['baby_medications']) && $entry['baby_medications'] === 'n' ? 'checked' : '' ?>>
                  No
                </label>
                <div class="mt-2">
                  <label>
                    <input class="autosave" type="radio" name="baby_medications_home" data-field="baby_medications_home"
                      value="y" <?= isset($entry['baby_medications_home']) && $entry['baby_medications_home'] === 'y' ? 'checked' : '' ?>>
                    If yes, can medications be continued at home?
                  </label>
                  <label class="ms-2">
                    <input class="autosave" type="radio" name="baby_medications_home" data-field="baby_medications_home"
                      value="n" <?= isset($entry['baby_medications_home']) && $entry['baby_medications_home'] === 'n' ? 'checked' : '' ?>>
                    No
                  </label>
                </div>
              </div>
            </div>
          </div>
        </div>


        <!-- </div> -->
        <div class="col-md-3">
          <div class="mt-2">
            <input class="form-control autosave" name="baby_temperature" data-field="baby_temperature" type="text"
              placeholder="T° (°C)" value="<?= htmlspecialchars($entry['baby_temperature'] ?? '') ?>">
            <input class="form-control autosave mt-1" name="baby_heart_rate" data-field="baby_heart_rate" type="text"
              placeholder="HR (bpm)" value="<?= htmlspecialchars($entry['baby_heart_rate'] ?? '') ?>">
            <input class="form-control autosave mt-1" name="baby_respirations" data-field="baby_respirations"
              type="text" placeholder="Respirations (bpm)" value="<?= htmlspecialchars($entry['baby_respirations'] ?? '') ?>">
            <input class="form-control autosave mt-1" name="baby_weight" data-field="baby_weight" type="text"
              placeholder="Weight (kg)" value="<?= htmlspecialchars($entry['baby_weight'] ?? '') ?>">
          </div>

          <div class="mt-2">
            <input type="text" class="form-control autosave" name="baby_skin_colour" data-field="baby_skin_colour"
              placeholder="Skin colour" value="<?= htmlspecialchars($entry['baby_skin_colour'] ?? '') ?>">
            <input type="text" class="form-control autosave mt-1" name="baby_movement_tone"
              data-field="baby_movement_tone" placeholder="Movement and tone" value="<?= htmlspecialchars($entry['baby_movement_tone'] ?? '') ?>">
            <input type="text" class="form-control autosave mt-1" name="baby_cord_appearance"
              data-field="baby_cord_appearance" placeholder="Cord appearance" value="<?= htmlspecialchars($entry['baby_cord_appearance'] ?? '') ?>">
            <div class="mt-2">
              <label>
                <input class="autosave" type="radio" name="baby_abnormalities" data-field="baby_abnormalities" value="y"
                  <?= (isset($entry['baby_abnormalities']) && $entry['baby_abnormalities'] === 'y') ? 'checked' : '' ?>>
                Any abnormalities?
              </label>
              <label class="ms-2">
                <input class="autosave" type="radio" name="baby_abnormalities" data-field="baby_abnormalities" value="n"
                  <?= (isset($entry['baby_abnormalities']) && $entry['baby_abnormalities'] === 'n') ? 'checked' : '' ?>>
                No
              </label>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="mt-2">
            <input class="form-control autosave" name="baby_abnormalities_desc" data-field="baby_abnormalities_desc"
              type="text" placeholder="If yes, describe:" value="<?= htmlspecialchars($entry['baby_abnormalities_desc'] ?? '') ?>">
          </div>
          <div class="mt-2">
            <label>
              <input class="autosave" type="radio" name="baby_passing_urine" data-field="baby_passing_urine" value="y"
                <?= (isset($entry['baby_passing_urine']) && $entry['baby_passing_urine'] === 'y') ? 'checked' : '' ?>>
              Passing urine?
            </label>
            <label class="ms-2">
              <input class="autosave" type="radio" name="baby_passing_urine" data-field="baby_passing_urine" value="n"
                <?= (isset($entry['baby_passing_urine']) && $entry['baby_passing_urine'] === 'n') ? 'checked' : '' ?>>
              No
            </label>
            <label class="ms-4">
              <input class="autosave" type="radio" name="baby_passing_stool" data-field="baby_passing_stool" value="y"
                <?= (isset($entry['baby_passing_stool']) && $entry['baby_passing_stool'] === 'y') ? 'checked' : '' ?>>
              Passing stool?
            </label>
            <label class="ms-2">
              <input class="autosave" type="radio" name="baby_passing_stool" data-field="baby_passing_stool" value="n"
                <?= (isset($entry['baby_passing_stool']) && $entry['baby_passing_stool'] === 'n') ? 'checked' : '' ?>>
              No
            </label>
          </div>
        </div>
        <!-- baby screening -->
        <div class="col-md-12 form-section-title"> Baby screening:</div>
        <div class="col-md-6">
          <div class="ms-2">
            <input class="autosave" type="checkbox" name="baby_eye_abnormalities" data-field="baby_eye_abnormalities"
              id="">
            Screened for abnormalities of the eye
            <label>
              <input class="autosave" type="radio" name="baby_eye_abnormalities" data-field="baby_eye_abnormalities"
                value="negative" <?= (isset($entry['baby_eye_abnormalities']) && $entry['baby_eye_abnormalities'] === 'negative') ? 'checked' : '' ?>>
              Negative
            </label>
            <label class="ms-2">
              <input class="autosave" type="radio" name="baby_eye_abnormalities" data-field="baby_eye_abnormalities"
                value="positive" <?= (isset($entry['baby_eye_abnormalities']) && $entry['baby_eye_abnormalities'] === 'positive') ? 'checked' : '' ?>>
              Positive
            </label>
          </div>
        </div>
        <!-- </div>
         <div class="col-md-6"> -->
        <div class="ms-2 mt-2">
          <input type="checkbox" name="" data-field="" id="">
          Screened for hearing impairment
          <label>
            <input class="autosave" type="radio" name="baby_hearing_impairment" data-field="baby_hearing_impairment"
              value="negative" <?= (isset($entry['baby_hearing_impairment']) && $entry['baby_hearing_impairment'] === 'negative') ? 'checked' : '' ?>>
            Negative
          </label>
          <label class="ms-2">
            <input class="autosave" type="radio" name="baby_hearing_impairment" data-field="baby_hearing_impairment"
              value="positive" <?= (isset($entry['baby_hearing_impairment']) && $entry['baby_hearing_impairment'] === 'positive') ? 'checked' : '' ?>>
            Positive
          </label>

        </div>
        <!-- <div class="col-md-6"> -->
        <div class="ms-2 mt-2">
          <input class="autosave" type="checkbox" name="baby_hyperbilirubinaemia" data-field="baby_hyperbilirubinaemia"
            id="">
          Screened for hyperbilirubinaemia by transcutaneous bilirubinometer (TcB)
          <label>
            <input class="autosave" type="radio" name="baby_hyperbilirubinaemia" data-field="baby_hyperbilirubinaemia"
              value="negative" <?= (isset($entry['baby_hyperbilirubinaemia']) && $entry['baby_hyperbilirubinaemia'] === 'negative') ? 'checked' : '' ?>>
            Negative
          </label>
          <label class="ms-2">
            <input class="autosave" type="radio" name="baby_hyperbilirubinaemia" data-field="baby_hyperbilirubinaemia"
              value="positive" <?= (isset($entry['baby_hyperbilirubinaemia']) && $entry['baby_hyperbilirubinaemia'] === 'positive') ? 'checked' : '' ?>>
            Positive
          </label>
          <!-- </div> -->
        </div>
        <div class="col-md-6">
          <!-- <div class="ms-2 mt-2"> -->
          Mother/Parents able and confident to care for the baby?
          <label>
            <input class="autosave" type="radio" name="baby_care_confident" data-field="baby_care_confident" value="y"
              <?= (isset($entry['baby_care_confident']) && $entry['baby_care_confident'] === 'y') ? 'checked' : '' ?>>
            Yes
          </label>
          <label class="ms-2">
            <input class="autosave" type="radio" name="baby_care_confident" data-field="baby_care_confident" value="N"
              <?= (isset($entry['baby_care_confident']) && $entry['baby_care_confident'] === 'N') ? 'checked' : '' ?>>
            No
          </label>
          <!-- </div> -->
        </div>
        <div class="col-md-12 form-section-title">Prevention/Treatment/Referral:</div>
        <div class="col-md-3">
          <div class="ms-2">
            <input class="form-control autosave" name="baby_prevention_1" data-field="baby_prevention_1" type="text"
              placeholder="" value="<?= htmlspecialchars($entry['baby_prevention_1'] ?? '') ?>">
            <input class="form-control autosave mt-1" name="baby_prevention_2" data-field="baby_prevention_2"
              type="text" placeholder="" value="<?= htmlspecialchars($entry['baby_prevention_2'] ?? '') ?>">
            <input class="form-control autosave mt-1" name="baby_prevention_3" data-field="baby_prevention_3"
              type="text" placeholder="" value="<?= htmlspecialchars($entry['baby_prevention_3'] ?? '') ?>">
            <input class="form-control autosave mt-1" name="baby_prevention_4" data-field="baby_prevention_4"
              type="text" placeholder="" value="<?= htmlspecialchars($entry['baby_prevention_4'] ?? '') ?>">
          </div>
        </div>
        <div class="col-md-3">
          <div class="mt-2">
            <label class="form-label">Next postnatal care visit appointment date:</label>
            <input class="form-control autosave" name="baby_next_appointment_date"
              data-field="baby_next_appointment_date" type="date" value="<?= htmlspecialchars($entry['baby_next_appointment_date'] ?? '') ?>">
            <label class="form-label mt-2">Name of healthcare provider signing the discharge form:</label>
            <input class="form-control autosave" name="baby_healthcare_provider" data-field="baby_healthcare_provider"
              type="text" placeholder="" value="<?= htmlspecialchars($entry['baby_healthcare_provider'] ?? '') ?>">
            <input class="form-control autosave mt-1" name="baby_discharge_form_sign"
              data-field="baby_discharge_form_sign" type="text" placeholder="" value="<?= htmlspecialchars($entry['baby_discharge_form_sign'] ?? '') ?>">
          </div>
        </div>

      </div>
    </div>



    <!-- RECENT ENTRIES -->
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>Recent Entries</span>
        <a class="btn btn-sm btn-outline-secondary" href="../labour-guide/labour_summary.php">Refresh</a>
      </div>
      <div class="table-responsive">
        <table class="table table-sm table-striped table-hover align-middle mb-0">
          <thead>
            <tr>
              <th>#</th>
              <th>Patient</th>
              <th>Active Labour Date</th>
              <th>Gravida</th>
              <th>Para</th>
              <th>FHR</th>
              <th>Contractions</th>
              <th>Created</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$rows): ?>
              <tr>
                <td colspan="8" class="text-center text-muted">No data.</td>
              </tr>
            <?php else:
              foreach ($rows as $r): ?>
                <tr>
                  <td><?= htmlspecialchars($r['id']) ?></td>
                  <td>
                    <div class="fw-semibold"><?= htmlspecialchars($r['patient_name']) ?></div>
                    <div class="small text-muted"><?= htmlspecialchars($r['patient_id'] ?: '-') ?></div>
                  </td>
                  <td><?= htmlspecialchars($r['active_labour_date'] ?: '-') ?></td>
                  <td><?= htmlspecialchars($r['gravida'] ?: '-') ?></td>
                  <td><?= htmlspecialchars($r['para'] ?: '-') ?></td>
                  <td><?= htmlspecialchars($r['baseline_fhr'] ?: '-') ?></td>
                  <td><?= htmlspecialchars($r['contractions_10min'] ?: '-') ?></td>
                  <td><span class="small text-muted"><?= htmlspecialchars($r['created_at']) ?></span></td>
                </tr>
              <?php endforeach;
            endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Toasts -->
  <div class="toast-container" id="toastContainer"></div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    (function () {
      const entryIdEl = document.getElementById('entry_id');
      const saveBadge = document.getElementById('saveBadge');
      const toastsEl = document.getElementById('toastContainer');

      // Same-folder endpoint
      const ENDPOINT = new URL('../labour-guide/save_field.php', window.location.href).toString();

      const LABELS = {
        labour_date: 'Labour date',
        labour_time: 'Labour time',
        mode_childbirth: 'Mode of childbirth',
        conducted_by: 'Conducted by',
        uterotonics: 'Uterotonics',
        dose: 'Dose',
        placenta_time: 'Placenta time',
        placenta_mode: 'Placenta delivery',
        administration_time: 'Admin time',
        placenta_complete: 'Placenta completeness',
        fundus_contracted: 'Fundus contracted',
        blood_loss_ml: 'Blood loss (mL)',
        perineum: 'Perineum',
        repaired_by: 'Repaired by',
        complications: 'Complications',
        pph_present: 'PPH present',
        pph_management: 'PPH management',
        pph_blood_loss_ml: 'PPH blood loss (mL)',
        pph_date: 'PPH date',
        pph_time: 'PPH time',
        lmp_date: 'LMP',
        ga_weeks: 'GA (weeks)',
        newborn_outcome: 'Newborn outcome',
        cord_cut_time: 'Cord cut time',
        apgar_1min: 'APGAR 1 min',
        apgar_5min: 'APGAR 5 min',
        resuscitation: 'Resuscitation',
        gender: 'Gender',
        weight_kg: 'Weight (kg)',
        skin_to_skin: 'Skin-to-skin ≥1h',
        bf_within_1h: 'Breastfeeding within 1h',
        congenital_malformations: 'Congenital malformation(s)',
        discharge_date: 'Discharge date',
        discharge_time: 'Discharge time',
        hiv_status_admission: 'HIV Status',
        syphilis_status: 'Syphilis Status admission',
        syphilis_status_date: 'Syphilis status date',
        haemoglobin: 'Haemoglobin (g/dL)',
        haemoglobin_date: 'Haemoglobin test date',
        danger_signs: 'Danger signs',
        danger_signs_list: 'List of danger signs',
        under_treatment: 'Under treatment',
        condition_stabilized: 'Condition stabilized',
        temperature: 'Temperature (°C)',
        pulse: 'Pulse (bpm)',
        pallor: 'Pallor',
        breasts: 'Breasts',
        uterine_height: 'Uterine height',
        uterine_tone: 'Uterine tone',
        uterine_tenderness: 'Uterine tenderness',
        caesarean_incision: 'Caesarean incision',
        lochia_colour: 'Lochia colour',
        lochia_odour: 'Lochia odour',
        lochia_amount: 'Lochia amount',
        voiding_difficulty: 'Voiding difficulty',
        urinary_incontinence: 'Urinary incontinence',
        bowel_function: 'Bowel function',
        fecal_incontinence: 'Fecal incontinence',
        perineum_condition: 'Perineum condition',
        genital_tears: 'Genital tears',
        ppd_screening: 'PPD screening',
        bonding_with_baby: 'Bonding with baby',
        substance_use: 'Substance use',
        substance_use_confident: 'Substance use confident',
        social_network: 'Social network',
        hiv_catchup: 'HIV catch-up',
        rpr_catchup: 'RPR catch-up',
        fp_method_received: 'Family planning method received',
        fp_method: 'Family planning method',
        iron_folate: 'Iron/Folate',
        advice_local_cooling: 'Advice local cooling',
        advice_oral_analgesia: 'Advice oral analgesia',
        advice_pharmacological_relief: 'Advice pharmacological relief',
        advice_non_pharmacological_engorgement: 'Advice non-pharmacological engorgement',
        advice_non_pharmacological_mastitis: 'Advice non-pharmacological mastitis',
        advice_prevention_constipation: 'Advice prevention constipation',
        advice_other_1: 'Other advice 1',
        advice_other_2: 'Other advice 2',
        advice_other_3: 'Other advice 3',
        baby_danger_signs: 'Baby danger signs',
        baby_danger_signs_list: 'Baby danger signs list',
        baby_under_treatment: 'Baby under treatment',
        baby_condition_stabilized: 'Baby condition stabilized',
        baby_medications: 'Baby medications',
        baby_medications_home: 'Baby medications home',
        baby_temperature: 'Baby temperature',
        baby_heart_rate: 'Baby heart rate',
        baby_respirations: 'Baby respirations',
        baby_weight: 'Baby weight',
        baby_skin_colour: 'Baby skin colour',
        baby_movement_tone: 'Baby movement and tone',
        baby_cord_appearance: 'Baby cord appearance',
        baby_abnormalities: 'Baby abnormalities',
        baby_abnormalities_desc: 'Baby abnormalities description',
        baby_passing_urine: 'Baby passing urine',
        baby_passing_stool: 'Baby passing stool',
        baby_eye_abnormalities: 'Baby eye abnormalities',
        baby_hearing_impairment: 'Baby hearing impairment',
        baby_hyperbilirubinaemia: 'Baby hyperbilirubinaemia',
        baby_care_confident: 'Baby care confident',
        baby_prevention_1: 'Baby prevention 1',
        baby_prevention_2: 'Baby prevention 2',
        baby_prevention_3: 'Baby prevention 3',
        baby_prevention_4: 'Baby prevention 4',
        baby_next_appointment_date: 'Baby next appointment date',
        baby_healthcare_provider: 'Baby healthcare provider',
        baby_discharge_form_sign: 'Baby discharge form sign'
      };

      function showToast(msg, variant = 'success') {
        const color = variant === 'success' ? 'text-bg-success' : (variant === 'warning' ? 'text-bg-warning' : 'text-bg-danger');
        const wrap = document.createElement('div');
        wrap.className = `toast ${color}`;
        wrap.innerHTML = `
      <div class="d-flex">
        <div class="toast-body">${msg}</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
      </div>`;
        toastsEl.appendChild(wrap);
        const t = new bootstrap.Toast(wrap, {
          delay: 2200
        });
        t.show();
        wrap.addEventListener('hidden.bs.toast', () => wrap.remove());
      }

      const showSavedBadge = () => {
        saveBadge.classList.add('show');
        setTimeout(() => saveBadge.classList.remove('show'), 700);
      };

      async function saveField(field, value, prettyValue = null) {
        const form = new FormData();
        form.append('id', entryIdEl.value);
        form.append('patient_id', document.getElementById('patient_id').value); // 🔑 add this
        form.append('field', field);
        form.append('value', value);


        let res, text, data;
        try {
          res = await fetch(ENDPOINT, {
            method: 'POST',
            body: form
          });
          if (!res.ok) {
            text = await res.text();
            showToast(`Save failed (${res.status}): ${text.slice(0, 120)}…`, 'danger');
            return;
          }
          const ct = (res.headers.get('content-type') || '').toLowerCase();
          if (!ct.includes('application/json')) {
            text = await res.text();
            showToast(`Non-JSON response: ${text.slice(0, 120)}…`, 'danger');
            return;
          }
          data = await res.json();
        } catch (err) {
          showToast(`Network/parse error: ${err.message}`, 'danger');
          return;
        }

        if (data && data.ok) {
          if (data.id && !entryIdEl.value) entryIdEl.value = data.id;
          const label = LABELS[field] || field;
          const opText = data.op === 'insert' ? 'inserted' : 'updated';
          const vText = (prettyValue ?? value);
          const suffix = (vText !== '' && vText != null) ? ` → <strong>${vText}</strong>` : '';
          showToast(`${label} ${opText} for record #${data.id}${suffix ? ' ' + suffix : ''}`, 'success');
          showSavedBadge();
        } else {
          showToast(`Save failed: ${data && data.error ? data.error : 'Unknown error'}`, 'danger');
        }
      }

      // text/date/number/time/select → blur/change
      document.querySelectorAll('.autosave').forEach(el => {
        const handler = e => {
          const field = e.target.dataset.field;
          if (!field) return;
          saveField(field, e.target.value);
        };
        if (['SELECT', 'INPUT'].includes(el.tagName)) {
          el.addEventListener('change', handler);
        } else {
          el.addEventListener('blur', handler);
        }
      });

    })();
  </script>