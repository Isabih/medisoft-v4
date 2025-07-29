<link rel="stylesheet" type="text/css" href="styles.css">

<div class="main-container">
  <div class="form-wrapper">
    <div class="header">
      <h1> Newborn Information</h1>
      <p>Please fill out newborn details carefully</p>
    </div>

    <div class="form-container">
      <form action="##" method="post">
        <div class="form-grid">
          <div class="form-group">
            <label for="newborn_name">Nom du nouveau-né / Name of newborn</label>
            <input type="text" id="newborn_name" name="newborn_name" required>
          </div>
          <div class="form-group">
            <label for="sex">Sexe / Sex (M/F)</label>
            <select id="sex" name="sex" required>
              <option value="" disabled selected>-- Select Sex --</option>
              <option value="M">M</option>
              <option value="F">F</option>
            </select>
          </div>
          <div class="form-group">
            <label for="status">État du nouveau-né / Newborn status</label>
            <input type="text" id="status" name="status" required>
          </div>

          <div class="form-group">
            <label for="apgar1">APGAR M1</label>
            <input type="number" id="apgar1" name="apgar1" min="0" max="10" required>
          </div>
          <div class="form-group">
            <label for="apgar5">APGAR 5 M</label>
            <input type="number" id="apgar5" name="apgar5" min="0" max="10" required>
          </div>
          <div class="form-group">
            <label for="apgar10">APGAR 10 M</label>
            <input type="number" id="apgar10" name="apgar10" min="0" max="10" required>
          </div>

          <div class="form-group">
            <label for="live_outcome">Issue du bébé né vivant / Outcome of live newborn</label>
            <input type="text" id="live_outcome" name="live_outcome" required>
          </div>

          <div class="form-group">
            <label class="radio-group-label">Newborns placed to skin after birth</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="skin_contact" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="skin_contact" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label class="radio-group-label">Cri à la naissance / Cry at birth (Y/N)</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="cry_at_birth" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="cry_at_birth" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label class="radio-group-label">Réanimé / Resuscitation actions taken (Y/N)</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="resuscitated" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="resuscitated" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label class="radio-group-label">Réanimé et cri dans 5 min / Cried within 5 min (Y/N)</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="cry_5min" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="cry_5min" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label for="head_circumference">Périmètre crânien / Head circumference (cm)</label>
            <input type="number" id="head_circumference" name="head_circumference" min="10" max="50" required>
          </div>

          <div class="form-group">
            <label for="height">Height (cm)</label>
            <input type="number" id="height" name="height" min="20" max="70" required>
          </div>

          <div class="form-group">
            <label for="weight">Weight at birth (kg)</label>
            <input type="number" step="0.01" id="weight" name="weight" min="0.5" max="6" required>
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
