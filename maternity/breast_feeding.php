<!-- Post-Delivery & Discharge Fields with Save Button -->
<h5 class="text-primary mb-3"> Post-Delivery & Discharge Info</h5>
<div class="row mb-3">
  <div class="col-md-4">
    <label for="malformations">Malformations congénitales / Congenital malformations (Y/N)</label>
    <select id="malformations" name="malformations" class="form-select" required>
      <option value="" disabled selected>-- Select --</option>
      <option value="Y">Yes</option>
      <option value="N">No</option>
    </select>
  </div>
  <div class="col-md-4">
    <label for="breastfed">Allaitement dans une heure / Breastfed within 1 hour after delivery (Y/N)</label>
    <select id="breastfed" name="breastfed" class="form-select" required>
      <option value="" disabled selected>-- Select --</option>
      <option value="Y">Yes</option>
      <option value="N">No</option>
    </select>
  </div>
  <div class="col-md-4">
    <label for="observation">Placée sous observation / Placed under observation for 24 hours (Y/N)</label>
    <select id="observation" name="observation" class="form-select" required>
      <option value="" disabled selected>-- Select --</option>
      <option value="Y">Yes</option>
      <option value="N">No</option>
    </select>
  </div>
</div>

<div class="row mb-3">
  <div class="col-md-6">
    <label for="discharge_newborn">Date de sortie du nouveau-né / Newborn Discharge Date</label>
    <input type="date" class="form-control" id="discharge_newborn" name="discharge_newborn">
  </div>
  <div class="col-md-6">
    <label for="discharge_mother">Date de sortie de la mère / Mother Discharge Date</label>
    <input type="date" class="form-control" id="discharge_mother" name="discharge_mother">
  </div>
</div>

<div class="text-end">
  <button type="submit" class="btn btn-danger">💾 Save Info</button>
</div>
