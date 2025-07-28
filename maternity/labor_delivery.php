<link rel="stylesheet" type="text/css" href="styles.css">

<div class="main-container">
  <div class="form-wrapper">
    <div class="header">
      <h1>Pregnancy and Delivery Info</h1>
      <p>Labor and Delivery Details</p>
    </div>

    <div class="form-container">
      <form action="##" method="post">
        <div class="form-grid">

          <div class="form-group">
            <label class="radio-group-label">
              Un accompagnant au choix pendant le travail et d’accouchement (Y/N) /
              Companion of choice during labor and delivery (Y/N)
            </label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="accompany" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="accompany" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label for="onset_labour">
              Description du début du travail d’accouchement / Onset of labour
            </label>
            <input type="text" id="onset_labour" name="onset_labour" required>
          </div>

          <div class="form-group">
            <label class="radio-group-label">
              Travail prolongé (O/N) / Prolonged or obstructed labour (Y/N)
            </label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="prolonged_labour" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="prolonged_labour" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label class="radio-group-label">
              Utilisation de l’oxytocine pour l’augmentation des contractions utérines (Y/N) /
              Use of Oxytocin for labour augmentation (Y/N)
            </label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="oxytocin_use" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="oxytocin_use" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label for="delivery_date">
              Date et heure d’accouchement / Date and time of delivery
              <br><small>En haut date, En bas heure</small>
            </label>
            <input type="datetime-local" id="delivery_date" name="delivery_date" required>
          </div>

        </div>

        <div class="submit-container">
          <button type="submit" class="submit-btn">Proceed</button>
        </div>
      </form>
    </div>
  </div>
</div>
