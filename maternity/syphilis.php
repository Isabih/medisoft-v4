<link rel="stylesheet" type="text/css" href="styles.css">

<div class="main-container">
  <div class="form-wrapper">
    <div class="header">
      <h1>Syphilis and HIV Information</h1>
      <p>Maternal HIV & Syphilis Info Entry</p>
    </div>

    <div class="form-container">
      <form action="##" method="post">
        <div class="form-grid">

          <div class="form-group">
            <label for="rpr_result">Résultat RPR / RPR Result</label>
            <select id="rpr_result" name="rpr_result" required>
              <option value="" disabled selected>-- Select --</option>
              <option value="P">Positive</option>
              <option value="N">Negative</option>
              <option value="ND">Not done</option>
            </select>
          </div>

          <div class="form-group">
            <label for="hiv_status">Statut VIH à l'admission / HIV Status on Admission</label>
            <select id="hiv_status" name="hiv_status" required>
              <option value="" disabled selected>-- Select --</option>
              <option value="P">Positive</option>
              <option value="N">Negative</option>
            </select>
          </div>

          <div class="form-group">
            <label for="hiv_testing_labor">Test VIH pendant le travail / HIV Testing During Labor</label>
            <select id="hiv_testing_labor" name="hiv_testing_labor" required>
              <option value="" disabled selected>-- Select --</option>
              <option value="P">Positive</option>
              <option value="N">Negative</option>
              <option value="ND">Not done</option>
            </select>
          </div>

          <div class="form-group">
            <label for="tracnet">TRACNET de la mère / Mother's TracNet ID</label>
            <input type="text" id="tracnet" name="tracnet" placeholder="TracNet ID" required>
          </div>

          <div class="form-group">
            <label for="art_regimen">ARV Regimen (e.g., ABC+3TC/DTG)</label>
            <input type="text" id="art_regimen" name="art_regimen" placeholder="Regimen">
          </div>

          <div class="form-group">
            <label class="radio-group-label">ARV started during labor?</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="arv_started" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="arv_started" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label for="arv_date">Date ARV Started</label>
            <input type="date" id="arv_date" name="arv_date">
          </div>

          <div class="form-group">
            <label class="radio-group-label">DTG 3D given during labor?</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="dtg_given" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="dtg_given" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label for="azt_syrup_date">AZT+NVP syrup given</label>
            <input type="date" id="azt_syrup_date" name="azt_syrup_date">
            <input type="time" id="azt_syrup_time" name="azt_syrup_time" class="mt-2">
          </div>

          <div class="form-group">
            <label for="followup_location">Lieu de suivi postnatal / Infant follow-up location</label>
            <input type="text" id="followup_location" name="followup_location">
          </div>

          <div class="form-group">
            <label class="radio-group-label">Service de suivi notifié / Follow-up service notified?</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="notified" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="notified" value="N" required> No</label>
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
