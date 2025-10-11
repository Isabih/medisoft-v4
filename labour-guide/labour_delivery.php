<?php
// include __DIR__ . '/../../link2.php';
include '../../../link2.php';
?>
<div class="row m-3 p-3 border border-dark rounded shadow-sm">
<div class="col-12 form-section-title text-primary" style="font-weight:bold;"> Labour Summary</div>

<div class="row g-3">

  <div class="col-md-3">
    <label class="form-label">Date</label>
    <input class="form-control autosave" data-field="labour_date" type="date" value="<?= htmlspecialchars($entry['labour_date'] ?? '') ?>">
    <input type="hidden" id="patient_id" value="<?= htmlspecialchars($patient_id ?? '') ?>">
  </div>

  <div class="col-md-3">
    <label class="form-label">Time</label>
    <input class="form-control autosave" data-field="labour_time" type="time" value="<?= htmlspecialchars($entry['labour_time'] ?? '') ?>">
  </div>

  <div class="col-md-6">
    <label class="form-label">Mode of childbirth</label>
    <select class="form-control autosave" data-field="mode_childbirth">
      <option value="">— choose —</option>
      <?php
      $modes = ['Spontaneous vaginal birth','Cesarean birth','Vacuum-assisted birth','Other'];
      foreach($modes as $mode) {
          $sel = ($entry['mode_childbirth'] ?? '') === $mode ? 'selected' : '';
          echo "<option value=\"$mode\" $sel>$mode</option>";
      }
      ?>
    </select>
  </div>

  <div class="col-md-6">
    <label class="form-label">Conducted by</label>
    <input class="form-control autosave" data-field="conducted_by" type="text" placeholder="Obstetrician / Midwife / Nurse / Other" value="<?= htmlspecialchars($entry['conducted_by'] ?? '') ?>">
  </div>

  <div class="col-md-6">
    <label class="form-label">Uterotonics for AMTSL</label>
    <input class="form-control autosave" data-field="uterotonics" type="text" placeholder="oxytocin / misoprostol / carbetocin" value="<?= htmlspecialchars($entry['uterotonics'] ?? '') ?>">
  </div>

  <div class="col-md-3">
    <label class="form-label">Dose</label>
    <input class="form-control autosave" data-field="dose" type="text" placeholder="e.g., 10 IU" value="<?= htmlspecialchars($entry['dose'] ?? '') ?>">
  </div>

  <div class="col-md-3">
    <label class="form-label">Placenta delivery time</label>
    <input class="form-control autosave" data-field="placenta_time" type="time" value="<?= htmlspecialchars($entry['placenta_time'] ?? '') ?>">
  </div>

  <div class="col-md-3">
    <label class="form-label">Placenta delivery mode</label>
    <select class="form-control autosave" data-field="placenta_mode">
      <option value="">— choose —</option>
      <option <?= ($entry['placenta_mode'] ?? '') === 'Spontaneous' ? 'selected' : '' ?>>Spontaneous</option>
      <option <?= ($entry['placenta_mode'] ?? '') === 'Manual removal' ? 'selected' : '' ?>>Manual removal</option>
    </select>
  </div>

  <div class="col-md-3">
    <label class="form-label">Administration time</label>
    <input class="form-control autosave" data-field="administration_time" type="time" value="<?= htmlspecialchars($entry['administration_time'] ?? '') ?>">
  </div>

  <div class="col-md-3">
    <label class="form-label">Placenta completeness</label>
    <select class="form-control autosave" data-field="placenta_complete">
      <option value="">— choose —</option>
      <option <?= ($entry['placenta_complete'] ?? '') === 'Complete' ? 'selected' : '' ?>>Complete</option>
      <option <?= ($entry['placenta_complete'] ?? '') === 'Incomplete' ? 'selected' : '' ?>>Incomplete</option>
    </select>
  </div>

  <div class="col-md-3">
    <label class="form-label">Fundus firmly contracted</label>
    <select class="form-control autosave" data-field="fundus_contracted">
      <option value="">— choose —</option>
      <option <?= ($entry['fundus_contracted'] ?? '') === 'Yes' ? 'selected' : '' ?>>Yes</option>
      <option <?= ($entry['fundus_contracted'] ?? '') === 'No' ? 'selected' : '' ?>>No</option>
    </select>
  </div>

  <div class="col-md-3">
    <label class="form-label">Blood loss (mL)</label>
    <input class="form-control autosave" data-field="blood_loss_ml" type="number" min="0" value="<?= htmlspecialchars($entry['blood_loss_ml'] ?? '') ?>">
  </div>

  <div class="col-md-3">
    <label class="form-label">Perineum</label>
    <select class="form-control autosave" data-field="perineum">
      <option value="">— choose —</option>
      <?php
      $perineum_options = ['Intact','1st degree','2nd degree','3rd degree','4th degree','Episiotomy'];
      foreach($perineum_options as $opt) {
          $sel = ($entry['perineum'] ?? '') === strtolower($opt) ? 'selected' : '';
          echo "<option value=\"$opt\" $sel>$opt</option>";
      }
      ?>
    </select>
  </div>

  <div class="col-md-6">
    <label class="form-label">Repaired by</label>
    <input class="form-control autosave" data-field="repaired_by" type="text" value="<?= htmlspecialchars($entry['repaired_by'] ?? '') ?>">
  </div>

  <div class="col-md-6">
    <label class="form-label">Complications</label>
    <input class="form-control autosave" data-field="complications" type="text" placeholder="Tight cord / Nuchal cord / Shoulder dystocia / Other" value="<?= htmlspecialchars($entry['complications'] ?? '') ?>">
  </div>
</div>
</div>
