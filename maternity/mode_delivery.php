<link rel="stylesheet" type="text/css" href="styles.css">

<div class="main-container">
  <div class="form-wrapper">
    <div class="header">
      <h1>Maternal Health Record</h1>
      <p>Delivery Information</p>
    </div>

    <div class="form-container">
      <form action="##" method="post">
        <div class="form-grid">
          
          <div class="form-group">
            <label for="delivery_mode">
              Mode d’accouchement / Mode of delivery:<br>
              <small>en haut 1er né, en bas 2ème né</small>
            </label>
            <input type="text" id="delivery_mode" name="delivery_mode" required>
          </div>

          <div class="form-group">
            <label class="radio-group-label">
              Lieu d’accouchement / Delivery location
              <br><small>H: Home; F: Fosa/Facility</small>
            </label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="delivery_place" value="H" required> Home</label>
              <label class="radio-option"><input type="radio" name="delivery_place" value="F" required> Facility</label>
            </div>
          </div>

          <div class="form-group">
            <label for="complications">
              Complications pendant le travail, l’accouchement ou 24 après l’accouchement /
              Complications to mother or to newborn during labor, delivery or 24 hours after delivery
            </label>
            <input type="text" id="complications" name="complications" required>
          </div>

          <div class="form-group">
            <label class="radio-group-label">
              Accouchement avec episiotomie (Y/N) / Delivery with episiotomy
            </label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="episiotomy" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="episiotomy" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label class="radio-group-label">
              Qualification du soignant qui a dirigé l’accouchement /
              Qualification of provider who conducted delivery
              <br><small>(D = Doctor, M = Midwife, N = Nurse)</small>
            </label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="provider" value="D" required> Doctor</label>
              <label class="radio-option"><input type="radio" name="provider" value="M" required> Midwife</label>
              <label class="radio-option"><input type="radio" name="provider" value="N" required> Nurse</label>
            </div>
          </div>

          <div class="form-group">
            <label class="radio-group-label">
              L’oxytocin administré après l’accouchement (Y/N) /
              Oxytocin immediately after birth
            </label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="oxytocin_post" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="oxytocin_post" value="N" required> No</label>
            </div>
          </div>

        </div>

        <div class="submit-container">
          <button type="submit" class="submit-btn">Proceed</button>
        </div>
      </form>
    </div>
  </div>
</div>
