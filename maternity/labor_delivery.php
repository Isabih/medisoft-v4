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
              Companion of choice during labor and delivery (Y/N)
            </label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="accompany" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="accompany" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label for="onset_labour">
              Description du début du travail d’accouchement 
            </label>
            <input type="text" id="onset_labour" name="onset_labour" required>
          </div>

          <div class="form-group">
            <label class="radio-group-label">
              Prolonged or obstructed labour (Y/N)
            </label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="prolonged_labour" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="prolonged_labour" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label class="radio-group-label">
              Use of Oxytocin for labour augmentation (Y/N)
            </label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="oxytocin_use" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="oxytocin_use" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label for="delivery_date"> Date and time of delivery
              <br><small>En haut date, En bas heure</small>
            </label>
            <input type="datetime-local" id="delivery_date" name="delivery_date" required>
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
