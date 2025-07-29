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
              Mode of delivery:<br>
              <small>en haut 1er né, en bas 2ème né</small>
            </label>
            <input type="text" id="delivery_mode" name="delivery_mode" required>
          </div>

          <div class="form-group">
            <label class="radio-group-label">
               Delivery location
              <br><small>H: Home; F: Fosa/Facility</small>
            </label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="delivery_place" value="H" required> Home</label>
              <label class="radio-option"><input type="radio" name="delivery_place" value="F" required> Facility</label>
            </div>
          </div>

          <div class="form-group">
            <label for="complications">
            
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
          
              Oxytocin immediately after birth
            </label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="oxytocin_post" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="oxytocin_post" value="N" required> No</label>
            </div>
          </div>

        </div>

       
      </form>
    </div>
     <?php
// Ensure these are set
$client_id = $_GET['client_id'] ?? null;
$service = $_GET['service'] ?? 5;
$date = $_GET['date'] ?? date('Y-m-d');
?>

<!-- Then include the invoice -->
<div class="border border-secondary mt-4 rounded p-3 bg-white shadow">
    
    <?php
    require __DIR__ . '/../app/views/manage_invoice.php';
    ?>
</div>
  </div>
</div>
