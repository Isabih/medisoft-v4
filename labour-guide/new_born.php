<?php
$entry = $entry ?? [];
?>

<!-- NEWBORN -->
 <div class="row m-3 p-3 border border-dark rounded shadow-sm">
<div class="row g-3">
  <div class="col-12">
    <h5 class="text-primary"><i class="bi bi-circle-fill"></i> Newborn</h5>
  </div>

  <div class="col-md-4">
    <label>LMP (date)</label>
    <input class="form-control autosave" type="date" data-field="lmp_date"
      value="<?= htmlspecialchars($entry['lmp_date'] ?? '') ?>">
  </div>

  <div class="col-md-2">
    <label>GA (weeks)</label>
    <input class="form-control autosave" type="number" min="0" data-field="ga_weeks"
      value="<?= htmlspecialchars($entry['ga_weeks'] ?? '') ?>">
  </div>

  <div class="col-md-6">
    <label>Outcome</label>
    <select class="form-control autosave" data-field="newborn_outcome">
      <option value="">— choose —</option>
      <option value="Born alive" <?= ($entry['newborn_outcome'] ?? '') === 'Born alive' ? 'selected' : '' ?>>Born alive</option>
      <option value="Stillbirth" <?= ($entry['newborn_outcome'] ?? '') === 'Stillbirth' ? 'selected' : '' ?>>Stillbirth</option>
      <option value="Dead <24h" <?= ($entry['newborn_outcome'] ?? '') === 'Dead <24h' ? 'selected' : '' ?>>Dead &lt;24h</option>
      <option value="Dead >24h" <?= ($entry['newborn_outcome'] ?? '') === 'Dead >24h' ? 'selected' : '' ?>>Dead &gt;24h</option>
    </select>
  </div>

  <div class="col-md-3">
    <label>Cord cut at (time)</label>
    <input class="form-control autosave" type="time" data-field="cord_cut_time"
      value="<?= htmlspecialchars($entry['cord_cut_time'] ?? '') ?>">
  </div>

  <div class="col-md-3">
    <label>APGAR 1 min</label>
    <input class="form-control autosave" type="number" min="0" max="10" data-field="apgar_1min"
      value="<?= htmlspecialchars($entry['apgar_1min'] ?? '') ?>">
  </div>

  <div class="col-md-3">
    <label>APGAR 5 min</label>
    <input class="form-control autosave" type="number" min="0" max="10" data-field="apgar_5min"
      value="<?= htmlspecialchars($entry['apgar_5min'] ?? '') ?>">
  </div>

  <div class="col-md-3">
    <label>Resuscitation</label>
    <select class="form-control autosave" data-field="resuscitation">
      <option value="">— choose —</option>
      <option <?= ($entry['resuscitation'] ?? '') === 'None' ? 'selected' : '' ?>>None</option>
      <option <?= ($entry['resuscitation'] ?? '') === 'Stimulation' ? 'selected' : '' ?>>Stimulation</option>
      <option <?= ($entry['resuscitation'] ?? '') === 'Bag & mask' ? 'selected' : '' ?>>Bag & mask</option>
    </select>
  </div>

  <div class="col-md-3">
    <label>Gender</label>
    <select class="form-control autosave" data-field="gender">
      <option value="">— choose —</option>
      <option <?= ($entry['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
      <option <?= ($entry['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
    </select>
  </div>

  <div class="col-md-3">
    <label>Weight (kg)</label>
    <input class="form-control autosave" type="number" min="0" step="0.01" data-field="weight_kg"
      value="<?= htmlspecialchars($entry['weight_kg'] ?? '') ?>">
  </div>

  <div class="col-md-3">
    <label>Skin-to-skin ≥1h</label>
    <select class="form-control autosave" data-field="skin_to_skin">
      <option value="">— choose —</option>
      <option <?= ($entry['skin_to_skin'] ?? '') === 'Yes' ? 'selected' : '' ?>>Yes</option>
      <option <?= ($entry['skin_to_skin'] ?? '') === 'No' ? 'selected' : '' ?>>No</option>
    </select>
  </div>

  <div class="col-md-3">
    <label>Breastfeeding within 1h</label>
    <select class="form-control autosave" data-field="bf_within_1h">
      <option value="">— choose —</option>
      <option <?= ($entry['bf_within_1h'] ?? '') === 'Yes' ? 'selected' : '' ?>>Yes</option>
      <option <?= ($entry['bf_within_1h'] ?? '') === 'No' ? 'selected' : '' ?>>No</option>
    </select>
  </div>

  <div class="col-12">
    <label>Congenital malformation(s)</label>
    <input class="form-control autosave" type="text" data-field="congenital_malformations"
      value="<?= htmlspecialchars($entry['congenital_malformations'] ?? '') ?>">
  </div>

  <!-- DISCHARGE -->
  <div class="col-12 mt-3">
    <h5 class="text-primary"><i class="bi bi-circle-fill"></i> Discharge</h5>
  </div>

  <div class="col-md-3">
    <label>Date</label>
    <input class="form-control autosave" type="date" data-field="discharge_date"
      value="<?= htmlspecialchars($entry['discharge_date'] ?? '') ?>">
  </div>

  <div class="col-md-3">
    <label>Time</label>
    <input class="form-control autosave" type="time" data-field="discharge_time"
      value="<?= htmlspecialchars($entry['discharge_time'] ?? '') ?>">
  </div>

  <div class="col-md-6">
    <label>Patient Name</label>
    <input class="form-control autosave" type="text" placeholder="Used for list context" data-field="patient_name"
      value="<?= htmlspecialchars($entry['patient_name'] ?? '') ?>">
  </div>
</div>
</div>