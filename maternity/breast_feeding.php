
<link rel="stylesheet" type="text/css" href="styles.css">
<div class="main-container">
  <div class="form-wrapper">
    <div class="form-container">
      <form action="##" method="post">
        <h5 class="text-primary mb-3">Post-Delivery & Discharge Info</h5>
        
        <div class="form-grid">
          <div class="form-group">
            <label for="malformations">Malformations congénitales / Congenital malformations (Y/N)</label>
            <select id="malformations" name="malformations" class="form-select" required>
              <option value="" disabled selected>-- Select --</option>
              <option value="Y">Yes</option>
              <option value="N">No</option>
            </select>
          </div>

          <div class="form-group">
            <label for="breastfed">Allaitement dans une heure / Breastfed within 1 hour after delivery (Y/N)</label>
            <select id="breastfed" name="breastfed" class="form-select" required>
              <option value="" disabled selected>-- Select --</option>
              <option value="Y">Yes</option>
              <option value="N">No</option>
            </select>
          </div>

          <div class="form-group">
            <label for="observation">Placée sous observation / Placed under observation for 24 hours (Y/N)</label>
            <select id="observation" name="observation" class="form-select" required>
              <option value="" disabled selected>-- Select --</option>
              <option value="Y">Yes</option>
              <option value="N">No</option>
            </select>
          </div>

          <div class="form-group">
            <label for="discharge_newborn">Date de sortie du nouveau-né / Newborn Discharge Date</label>
            <input type="date" class="form-control" id="discharge_newborn" name="discharge_newborn">
          </div>

          <div class="form-group">
            <label for="discharge_mother">Date de sortie de la mère / Mother Discharge Date</label>
            <input type="date" class="form-control" id="discharge_mother" name="discharge_mother">
          </div>
        </div>

        <div class="submit-container">
          <button type="submit" class="submit-btn">💾 Save Info</button>
        </div>
      </form>
    </div>
  </div>
</div>
